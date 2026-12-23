<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\PipraPay;
use PDO;

require_once APPPATH . 'Libraries/legacy/mosque_manager.php';

class MosqueController extends BaseController
{
    private function pdo(): PDO
    {
        $conn = mosque_pdo();
        mosque_ensure_tables($conn);
        mosque_expire_clients($conn);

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
            $key = trim((string) ($input['api_key'] ?? $this->request->getGet('api_key') ?? ''));
        }

        return $key;
    }

    /**
     * @return array{0: ?array, 1: ?\CodeIgniter\HTTP\ResponseInterface}
     */
    private function authenticate(PDO $conn, array $input): array
    {
        $key    = $this->apiKeyFromRequest($input);
        $client = mosque_client_by_key($conn, $key);
        if (! $client) {
            return [null, $this->out(['success' => false, 'message' => 'Invalid or missing API key.'], 401)];
        }

        return [$client, null];
    }

    /**
     * GET/POST /api/mosque/packages
     */
    public function packages()
    {
        if (strtoupper($this->request->getMethod()) === 'OPTIONS') {
            return $this->options();
        }

        $conn     = $this->pdo();
        $rows     = mosque_active_packages($conn);
        $packages = [];
        foreach ($rows as $row) {
            $packages[] = [
                'id'             => (int) $row['id'],
                'name'           => (string) $row['name'],
                'slug'           => (string) $row['slug'],
                'price'          => (float) $row['price'],
                'currency'       => (string) ($row['currency'] ?? 'BDT'),
                'validity_days'  => (int) ($row['validity_days'] ?? 30),
                'validity_label' => mosque_format_validity((int) ($row['validity_days'] ?? 30)),
                'max_members'    => (int) ($row['max_members'] ?? 0),
                'max_admins'     => (int) ($row['max_admins'] ?? 1),
                'description'    => (string) ($row['description'] ?? ''),
                'features'       => mosque_parse_features($row['features'] ?? ''),
            ];
        }

        return $this->out([
            'success'  => true,
            'apk'      => mosque_apk_info(),
            'packages' => $packages,
        ]);
    }

    /**
     * POST /api/mosque/register
     */
    public function register()
    {
        if (strtoupper($this->request->getMethod()) === 'OPTIONS') {
            return $this->options();
        }
        if (strtoupper($this->request->getMethod()) !== 'POST') {
            return $this->out(['success' => false, 'message' => 'Method not allowed. Use POST.'], 405);
        }

        $input       = $this->input();
        $mosqueName  = trim((string) ($input['mosque_name'] ?? ''));
        $contactName = trim((string) ($input['contact_name'] ?? ''));
        $phone       = trim((string) ($input['phone'] ?? ''));
        $email       = trim((string) ($input['email'] ?? ''));
        $address     = trim((string) ($input['address'] ?? ''));
        $deviceId    = trim((string) ($input['device_id'] ?? ''));

        if ($mosqueName === '') {
            return $this->out(['success' => false, 'message' => 'mosque_name is required.'], 422);
        }

        $conn = $this->pdo();

        // Reuse existing client if the same device_id registers again.
        if ($deviceId !== '') {
            $stmt = $conn->prepare('SELECT * FROM mosque_clients WHERE device_id = ? LIMIT 1');
            $stmt->execute([$deviceId]);
            $existing = $stmt->fetch();
            if ($existing) {
                return $this->out([
                    'success'      => true,
                    'existing'     => true,
                    'client_id'    => (int) $existing['id'],
                    'mosque_name'  => (string) $existing['mosque_name'],
                    'api_key'      => (string) $existing['api_key'],
                    'status'       => (string) $existing['status'],
                    'package_name' => $existing['package_name'],
                    'expires_at'   => $existing['expires_at'],
                ]);
            }
        }

        $apiKey = mosque_generate_key();
        $stmt   = $conn->prepare('INSERT INTO mosque_clients (mosque_name, contact_name, phone, email, address, device_id, api_key, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $mosqueName,
            $contactName !== '' ? $contactName : null,
            $phone !== '' ? $phone : null,
            $email !== '' ? $email : null,
            $address !== '' ? $address : null,
            $deviceId !== '' ? $deviceId : null,
            $apiKey,
            'inactive',
        ]);

        return $this->out([
            'success'     => true,
            'existing'    => false,
            'client_id'   => (int) $conn->lastInsertId(),
            'mosque_name' => $mosqueName,
            'api_key'     => $apiKey,
            'status'      => 'inactive',
            'expires_at'  => null,
        ], 201);
    }

    /**
     * GET/POST /api/mosque/status
     */
    public function status()
    {
        if (strtoupper($this->request->getMethod()) === 'OPTIONS') {
            return $this->options();
        }

        $conn  = $this->pdo();
        $input = $this->input();
        [$client, $error] = $this->authenticate($conn, $input);
        if ($error !== null) {
            return $error;
        }

        $pkg = null;
        if (! empty($client['package_id'])) {
            $pStmt = $conn->prepare('SELECT * FROM mosque_packages WHERE id = ? LIMIT 1');
            $pStmt->execute([(int) $client['package_id']]);
            $row = $pStmt->fetch();
            if ($row) {
                $pkg = [
                    'id'            => (int) $row['id'],
                    'name'          => (string) $row['name'],
                    'price'         => (float) $row['price'],
                    'currency'      => (string) ($row['currency'] ?? 'BDT'),
                    'validity_days' => (int) ($row['validity_days'] ?? 30),
                    'max_members'   => (int) ($row['max_members'] ?? 0),
                    'max_admins'    => (int) ($row['max_admins'] ?? 1),
                    'features'      => mosque_parse_features($row['features'] ?? ''),
                ];
            }
        }

        $isActive = ($client['status'] ?? '') === 'active'
            && (empty($client['expires_at']) || strtotime((string) $client['expires_at']) >= time());

        return $this->out([
            'success'     => true,
            'client_id'   => (int) $client['id'],
            'mosque_name' => (string) $client['mosque_name'],
            'status'      => (string) $client['status'],
            'is_active'   => $isActive,
            'expires_at'  => $client['expires_at'],
            'package'     => $pkg,
            'apk'         => mosque_apk_info(),
        ]);
    }

    /**
     * POST /api/mosque/subscribe
     */
    public function subscribe()
    {
        if (strtoupper($this->request->getMethod()) === 'OPTIONS') {
            return $this->options();
        }
        if (strtoupper($this->request->getMethod()) !== 'POST') {
            return $this->out(['success' => false, 'message' => 'Method not allowed. Use POST.'], 405);
        }

        $conn  = $this->pdo();
        $input = $this->input();
        [$client, $error] = $this->authenticate($conn, $input);
        if ($error !== null) {
            return $error;
        }

        $packageId = (int) ($input['package_id'] ?? 0);
        if ($packageId <= 0) {
            return $this->out(['success' => false, 'message' => 'package_id is required.'], 422);
        }

        $pStmt = $conn->prepare("SELECT * FROM mosque_packages WHERE id = ? AND status = 'active' LIMIT 1");
        $pStmt->execute([$packageId]);
        $pkg = $pStmt->fetch();
        if (! $pkg) {
            return $this->out(['success' => false, 'message' => 'Active package not found.'], 404);
        }

        $amount   = (float) ($pkg['price'] ?? 0);
        $currency = strtoupper(trim((string) ($pkg['currency'] ?? 'BDT'))) ?: 'BDT';
        $days     = max(0, (int) ($pkg['validity_days'] ?? 30));
        $extRef   = trim((string) ($input['payment_ref'] ?? ''));

        $stmt = $conn->prepare("INSERT INTO mosque_orders (client_id, package_id, package_name, amount, currency, validity_days, payment_ref, payment_method, source, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'apk', 'pending')");
        $stmt->execute([
            (int) $client['id'],
            (int) $pkg['id'],
            (string) $pkg['name'],
            $amount,
            $currency,
            $days,
            $extRef !== '' ? $extRef : null,
            $amount <= 0 ? 'free' : 'piprapay',
        ]);
        $orderId = (int) $conn->lastInsertId();

        // Free tier / free trial activates immediately.
        if ($amount <= 0) {
            mosque_complete_order($conn, $orderId, 'FREE-' . $orderId);
            $updated = mosque_client_by_key($conn, (string) $client['api_key']);

            return $this->out([
                'success'     => true,
                'order_id'    => $orderId,
                'status'      => 'paid',
                'is_active'   => true,
                'expires_at'  => $updated['expires_at'] ?? null,
                'package_name'=> (string) $pkg['name'],
                'message'     => 'Subscription activated immediately.',
            ]);
        }

        // Initiate PipraPay checkout for paid packages when enabled.
        if (PipraPay::isEnabled()) {
            $pp  = new PipraPay();
            $res = $pp->createPayment([
                'full_name'   => (string) ($client['contact_name'] ?: $client['mosque_name']),
                'email'       => (string) ($client['email'] ?? ''),
                'mobile'      => (string) ($client['phone'] ?? ''),
                'amount'      => $amount,
                'currency'    => $currency,
                'return_url'  => site_url('pages/payment_return.php?mosque_order_id=' . $orderId),
                'webhook_url' => site_url('pages/payment_webhook.php'),
                'metadata'    => [
                    'type'            => 'mosque',
                    'mosque_order_id' => $orderId,
                    'client_id'       => (int) $client['id'],
                    'package_id'      => (int) $pkg['id'],
                ],
            ]);

            if (! empty($res['ok'])) {
                $data       = $res['data'] ?? [];
                $paymentUrl = (string) ($data['pp_url'] ?? $data['payment_url'] ?? $data['url'] ?? '');
                $ppId       = trim((string) ($data['pp_id'] ?? $data['ref'] ?? ''));
                if ($ppId !== '') {
                    $conn->prepare('UPDATE mosque_orders SET payment_ref = ? WHERE id = ?')->execute([$ppId, $orderId]);
                }
                if ($paymentUrl !== '') {
                    return $this->out([
                        'success'     => true,
                        'order_id'    => $orderId,
                        'status'      => 'pending',
                        'payment_url' => $paymentUrl,
                        'payment_ref' => $ppId,
                        'amount'      => $amount,
                        'currency'    => $currency,
                        'message'     => 'Open payment_url inside the app to complete payment.',
                    ]);
                }
            }
        }

        return $this->out([
            'success'  => true,
            'order_id' => $orderId,
            'status'   => 'pending',
            'amount'   => $amount,
            'currency' => $currency,
            'message'  => 'Order created and awaiting payment confirmation.',
        ]);
    }

    /**
     * GET/POST /api/mosque/orders
     */
    public function orders()
    {
        if (strtoupper($this->request->getMethod()) === 'OPTIONS') {
            return $this->options();
        }

        $conn  = $this->pdo();
        $input = $this->input();
        [$client, $error] = $this->authenticate($conn, $input);
        if ($error !== null) {
            return $error;
        }

        $stmt = $conn->prepare('SELECT id, package_id, package_name, amount, currency, validity_days, payment_ref, payment_method, status, paid_at, created_at FROM mosque_orders WHERE client_id = ? ORDER BY id DESC LIMIT 50');
        $stmt->execute([(int) $client['id']]);
        $rows = $stmt->fetchAll();

        return $this->out([
            'success' => true,
            'orders'  => $rows,
        ]);
    }
}
