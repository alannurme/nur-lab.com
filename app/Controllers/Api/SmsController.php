<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use PDO;

require_once APPPATH . 'Libraries/legacy/sms_manager.php';

class SmsController extends BaseController
{
    private const MAX_BULK = 500;
    private const MAX_MESSAGE_LENGTH = 1600;

    private function pdo(): PDO
    {
        $conn = sms_pdo();
        sms_ensure_tables($conn);
        sms_expire_clients($conn);

        return $conn;
    }

    private function out(array $payload, int $status = 200)
    {
        return $this->response
            ->setStatusCode($status)
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('Pragma', 'no-cache')
            ->setHeader('Access-Control-Allow-Origin', '*')
            ->setHeader('Access-Control-Allow-Headers', 'Content-Type, X-API-Key, Authorization')
            ->setHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS')
            ->setJSON($payload);
    }

    private function options()
    {
        return $this->response
            ->setStatusCode(204)
            ->setHeader('Access-Control-Allow-Origin', '*')
            ->setHeader('Access-Control-Allow-Headers', 'Content-Type, X-API-Key, Authorization')
            ->setHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
    }

    private function input(): array
    {
        $ct   = strtolower((string) $this->request->getHeaderLine('Content-Type'));
        $data = [];

        if (str_contains($ct, 'application/json')) {
            $decoded = json_decode((string) $this->request->getBody(), true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        } else {
            $post = $this->request->getPost();
            if (is_array($post) && $post !== []) {
                $data = $post;
            } else {
                $decoded = json_decode((string) $this->request->getBody(), true);
                if (is_array($decoded)) {
                    $data = $decoded;
                }
            }
        }

        return $data;
    }

    private function apiKeyFromRequest(array $input): string
    {
        $key = trim((string) $this->request->getHeaderLine('X-API-Key'));
        if ($key === '') {
            $auth = trim((string) $this->request->getHeaderLine('Authorization'));
            if (preg_match('/^Bearer\s+(.+)$/i', $auth, $m)) {
                $key = trim($m[1]);
            }
        }
        if ($key === '') {
            $key = trim((string) ($input['api_key'] ?? ''));
        }

        return $key;
    }

    /**
     * @return array{0: ?array, 1: ?\CodeIgniter\HTTP\Response}
     */
    private function authenticate(PDO $conn, array $input): array
    {
        $key    = $this->apiKeyFromRequest($input);
        $client = sms_client_by_key($conn, $key);
        if (! $client) {
            return [null, $this->out(['success' => false, 'message' => 'Invalid or missing API key.'], 401)];
        }

        return [$client, null];
    }

    private function freshCredits(PDO $conn, int $clientId): int
    {
        sms_expire_clients($conn);

        $stmt = $conn->prepare('SELECT sms_credits FROM sms_clients WHERE id = ? LIMIT 1');
        $stmt->execute([$clientId]);
        $val = $stmt->fetchColumn();

        return $val === false ? 0 : (int) $val;
    }

    /**
     * POST /api/sms/send
     */
    public function send()
    {
        if (strtoupper($this->request->getMethod()) === 'OPTIONS') {
            return $this->options();
        }
        if (strtoupper($this->request->getMethod()) !== 'POST') {
            return $this->out(['success' => false, 'message' => 'Method not allowed. Use POST.'], 405);
        }

        $conn  = $this->pdo();
        $input = $this->input();
        [$client, $err] = $this->authenticate($conn, $input);
        if ($err) {
            return $err;
        }

        $to      = sms_normalize_phone((string) ($input['to'] ?? $input['recipient'] ?? $input['number'] ?? ''));
        $message = trim((string) ($input['message'] ?? $input['msg'] ?? ''));
        $sender  = trim((string) ($input['sender_id'] ?? $input['sender'] ?? ''));

        if ($to === '' || ! preg_match('/^\+?\d{6,15}$/', $to)) {
            return $this->out(['success' => false, 'message' => 'A valid "to" phone number is required.'], 400);
        }
        if ($message === '') {
            return $this->out(['success' => false, 'message' => 'The "message" field is required.'], 400);
        }
        if (mb_strlen($message, 'UTF-8') > self::MAX_MESSAGE_LENGTH) {
            return $this->out(['success' => false, 'message' => 'Message is too long (max ' . self::MAX_MESSAGE_LENGTH . ' characters).'], 400);
        }

        $parts    = sms_calc_parts($message);
        $clientId = (int) $client['id'];
        $credits  = $this->freshCredits($conn, $clientId);
        if ($credits < $parts) {
            return $this->out([
                'success' => false,
                'message' => 'Insufficient SMS credits.',
                'data'    => ['required' => $parts, 'credits_remaining' => $credits],
            ], 402);
        }

        $res = sms_dispatch($conn, [
            'to'         => $to,
            'message'    => $message,
            'sender_id'  => $sender,
            'client_id'  => $clientId,
            'source'     => 'api',
            'charge'     => true,
        ]);

        $remaining = $this->freshCredits($conn, $clientId);

        if ($res['ok']) {
            return $this->out([
                'success' => true,
                'message' => 'SMS sent successfully.',
                'data'    => [
                    'log_id'            => $res['log_id'],
                    'recipient'         => $to,
                    'status'            => $res['status'],
                    'parts'             => $res['parts'],
                    'credits_remaining' => $remaining,
                ],
            ]);
        }

        return $this->out([
            'success' => false,
            'message' => $res['error'] !== '' ? $res['error'] : 'Failed to send SMS.',
            'data'    => [
                'log_id'            => $res['log_id'],
                'recipient'         => $to,
                'status'            => $res['status'],
                'parts'             => $res['parts'],
                'credits_remaining' => $remaining,
            ],
        ], 502);
    }

    /**
     * POST /api/sms/send-bulk
     */
    public function sendBulk()
    {
        if (strtoupper($this->request->getMethod()) === 'OPTIONS') {
            return $this->options();
        }
        if (strtoupper($this->request->getMethod()) !== 'POST') {
            return $this->out(['success' => false, 'message' => 'Method not allowed. Use POST.'], 405);
        }

        $conn  = $this->pdo();
        $input = $this->input();
        [$client, $err] = $this->authenticate($conn, $input);
        if ($err) {
            return $err;
        }

        $defaultSender = trim((string) ($input['sender_id'] ?? $input['sender'] ?? ''));
        $items         = [];

        if (isset($input['messages']) && is_array($input['messages'])) {
            foreach ($input['messages'] as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $items[] = [
                    'to'        => (string) ($row['to'] ?? $row['recipient'] ?? $row['number'] ?? ''),
                    'message'   => (string) ($row['message'] ?? $row['msg'] ?? ''),
                    'sender_id' => trim((string) ($row['sender_id'] ?? $row['sender'] ?? $defaultSender)),
                ];
            }
        } elseif (isset($input['recipients']) && is_array($input['recipients'])) {
            $sharedMessage = (string) ($input['message'] ?? $input['msg'] ?? '');
            foreach ($input['recipients'] as $rcpt) {
                if (is_array($rcpt)) {
                    $items[] = [
                        'to'        => (string) ($rcpt['to'] ?? $rcpt['recipient'] ?? $rcpt['number'] ?? ''),
                        'message'   => (string) ($rcpt['message'] ?? $rcpt['msg'] ?? $sharedMessage),
                        'sender_id' => trim((string) ($rcpt['sender_id'] ?? $rcpt['sender'] ?? $defaultSender)),
                    ];
                } else {
                    $items[] = [
                        'to'        => (string) $rcpt,
                        'message'   => $sharedMessage,
                        'sender_id' => $defaultSender,
                    ];
                }
            }
        }

        if (count($items) === 0) {
            return $this->out(['success' => false, 'message' => 'Provide a non-empty "messages" or "recipients" array.'], 400);
        }
        if (count($items) > self::MAX_BULK) {
            return $this->out(['success' => false, 'message' => 'Too many recipients in one request (max ' . self::MAX_BULK . ').'], 400);
        }

        $clientId = (int) $client['id'];
        $sent     = 0;
        $failed   = 0;
        $results  = [];
        $remaining = $this->freshCredits($conn, $clientId);

        foreach ($items as $item) {
            $to      = sms_normalize_phone($item['to']);
            $message = trim($item['message']);
            $sender  = $item['sender_id'];

            if ($to === '' || ! preg_match('/^\+?\d{6,15}$/', $to)) {
                $failed++;
                $results[] = ['to' => $item['to'], 'success' => false, 'log_id' => 0, 'status' => 'failed', 'parts' => 0, 'error' => 'Invalid recipient number.'];
                continue;
            }
            if ($message === '') {
                $failed++;
                $results[] = ['to' => $to, 'success' => false, 'log_id' => 0, 'status' => 'failed', 'parts' => 0, 'error' => 'Message is required.'];
                continue;
            }
            if (mb_strlen($message, 'UTF-8') > self::MAX_MESSAGE_LENGTH) {
                $failed++;
                $results[] = ['to' => $to, 'success' => false, 'log_id' => 0, 'status' => 'failed', 'parts' => 0, 'error' => 'Message is too long.'];
                continue;
            }

            $parts = sms_calc_parts($message);
            if ($remaining < $parts) {
                $failed++;
                $results[] = ['to' => $to, 'success' => false, 'log_id' => 0, 'status' => 'failed', 'parts' => $parts, 'error' => 'Insufficient SMS credits.'];
                continue;
            }

            $res = sms_dispatch($conn, [
                'to'        => $to,
                'message'   => $message,
                'sender_id' => $sender,
                'client_id' => $clientId,
                'source'    => 'api',
                'charge'    => true,
            ]);
            $remaining = $this->freshCredits($conn, $clientId);

            if ($res['ok']) {
                $sent++;
                $results[] = [
                    'to'      => $to,
                    'success' => true,
                    'log_id'  => $res['log_id'],
                    'status'  => $res['status'],
                    'parts'   => $res['parts'],
                ];
            } else {
                $failed++;
                $results[] = [
                    'to'      => $to,
                    'success' => false,
                    'log_id'  => $res['log_id'],
                    'status'  => $res['status'],
                    'parts'   => $res['parts'],
                    'error'   => $res['error'],
                ];
            }
        }

        return $this->out([
            'success' => true,
            'message' => 'Bulk request processed.',
            'data'    => [
                'total'             => count($items),
                'sent'              => $sent,
                'failed'            => $failed,
                'credits_remaining' => $remaining,
                'results'           => $results,
            ],
        ]);
    }

    /**
     * GET /api/sms/balance
     */
    public function balance()
    {
        if (strtoupper($this->request->getMethod()) === 'OPTIONS') {
            return $this->options();
        }

        $conn  = $this->pdo();
        $input = $this->input();
        [$client, $err] = $this->authenticate($conn, $input);
        if ($err) {
            return $err;
        }

        return $this->out([
            'success' => true,
            'data'    => [
                'client'      => (string) $client['name'],
                'sms_credits' => $this->freshCredits($conn, (int) $client['id']),
                'status'      => (string) $client['status'],
                'expires_at'  => ! empty($client['sms_expires_at']) ? (string) $client['sms_expires_at'] : null,
            ],
        ]);
    }

    /**
     * GET /api/sms/packages
     */
    public function packages()
    {
        if (strtoupper($this->request->getMethod()) === 'OPTIONS') {
            return $this->options();
        }

        $conn = $this->pdo();
        $rows = [];
        try {
            $rows = $conn->query("SELECT id, name, slug, sms_count, price, currency, description, validity_days
                                  FROM sms_packages
                                  WHERE status = 'active'
                                  ORDER BY display_order ASC, id ASC")->fetchAll();
        } catch (\Throwable $e) {
            $rows = [];
        }

        $data = [];
        foreach ($rows as $row) {
            $data[] = [
                'id'          => (int) $row['id'],
                'name'        => (string) $row['name'],
                'slug'        => (string) $row['slug'],
                'sms_count'   => (int) $row['sms_count'],
                'price'       => (float) $row['price'],
                'currency'    => (string) $row['currency'],
                'description' => $row['description'] !== null ? (string) $row['description'] : null,
                'validity_days'  => max(0, (int) ($row['validity_days'] ?? 0)),
                'validity_label' => sms_format_validity(max(0, (int) ($row['validity_days'] ?? 0))),
            ];
        }

        return $this->out([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * GET /api/sms/status/{log_id}
     */
    public function status($id = null)
    {
        if (strtoupper($this->request->getMethod()) === 'OPTIONS') {
            return $this->options();
        }

        $conn  = $this->pdo();
        $input = $this->input();
        [$client, $err] = $this->authenticate($conn, $input);
        if ($err) {
            return $err;
        }

        $logId = (int) $id;
        if ($logId <= 0) {
            return $this->out(['success' => false, 'message' => 'Invalid log id.'], 400);
        }

        $stmt = $conn->prepare('SELECT * FROM sms_logs WHERE id = ? AND client_id = ? LIMIT 1');
        $stmt->execute([$logId, (int) $client['id']]);
        $log = $stmt->fetch();

        if (! $log) {
            return $this->out(['success' => false, 'message' => 'SMS log not found.'], 404);
        }

        return $this->out([
            'success' => true,
            'data'    => [
                'id'         => (int) $log['id'],
                'recipient'  => (string) $log['recipient'],
                'sender_id'  => $log['sender_id'] !== null ? (string) $log['sender_id'] : null,
                'message'    => (string) $log['message'],
                'sms_parts'  => (int) $log['sms_parts'],
                'status'     => (string) $log['status'],
                'error'      => $log['error'] !== null ? (string) $log['error'] : null,
                'created_at' => (string) $log['created_at'],
                'sent_at'    => $log['sent_at'] !== null ? (string) $log['sent_at'] : null,
            ],
        ]);
    }

    /**
     * GET /api/sms/logs?limit=50&status=sent
     */
    public function logs()
    {
        if (strtoupper($this->request->getMethod()) === 'OPTIONS') {
            return $this->options();
        }

        $conn  = $this->pdo();
        $input = $this->input();
        [$client, $err] = $this->authenticate($conn, $input);
        if ($err) {
            return $err;
        }

        $limit = (int) ($this->request->getGet('limit') ?? ($input['limit'] ?? 50));
        $limit = max(1, min(200, $limit));
        $status = strtolower(trim((string) ($this->request->getGet('status') ?? ($input['status'] ?? ''))));
        if (! in_array($status, ['pending', 'sent', 'delivered', 'failed'], true)) {
            $status = '';
        }

        $clientId = (int) $client['id'];
        $where    = 'client_id = ?';
        $params   = [$clientId];
        if ($status !== '') {
            $where   .= ' AND status = ?';
            $params[] = $status;
        }

        $cnt = $conn->prepare('SELECT COUNT(*) FROM sms_logs WHERE ' . $where);
        $cnt->execute($params);
        $total = (int) $cnt->fetchColumn();

        $stmt = $conn->prepare('SELECT id, recipient, sender_id, message, sms_parts, status, error, created_at, sent_at
                                FROM sms_logs WHERE ' . $where . ' ORDER BY id DESC LIMIT ' . $limit);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $items = [];
        foreach ($rows as $log) {
            $items[] = [
                'id'         => (int) $log['id'],
                'recipient'  => (string) $log['recipient'],
                'sender_id'  => $log['sender_id'] !== null ? (string) $log['sender_id'] : null,
                'message'    => (string) $log['message'],
                'sms_parts'  => (int) $log['sms_parts'],
                'status'     => (string) $log['status'],
                'error'      => $log['error'] !== null ? (string) $log['error'] : null,
                'created_at' => (string) $log['created_at'],
                'sent_at'    => $log['sent_at'] !== null ? (string) $log['sent_at'] : null,
            ];
        }

        return $this->out([
            'success' => true,
            'data'    => [
                'total' => $total,
                'limit' => $limit,
                'items' => $items,
            ],
        ]);
    }
}
