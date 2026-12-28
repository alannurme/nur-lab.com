<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use Throwable;

class ChatController extends BaseController
{
    private function isExternalEndpoint(): bool
    {
        $path = strtolower($this->request->getUri()->getPath());

        return str_ends_with($path, '/api/chat/config')
            || str_ends_with($path, '/api/chat/send')
            || str_ends_with($path, '/api/chat/messages');
    }

    private function corsHeaders(): void
    {
        // Only the external widget API allows cross-origin requests.
        // Admin and internal widget endpoints are same-origin only.
        if (! $this->isExternalEndpoint()) {
            return;
        }

        $this->response->setHeader('Access-Control-Allow-Origin', '*');
        $this->response->setHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
        $this->response->setHeader('Access-Control-Allow-Headers', 'Content-Type, X-API-Key, Authorization');
        $this->response->setHeader('Access-Control-Max-Age', '86400');
    }

    private function jsonResponse(array $data, int $status = 200)
    {
        $this->corsHeaders();

        return $this->response->setStatusCode($status)->setJSON($data);
    }

    private function optionsResponse()
    {
        $this->corsHeaders();

        return $this->response->setStatusCode(204)->setBody('');
    }

    private function input(): array
    {
        $data = [];

        $get = $this->request->getGet();
        if (is_array($get)) {
            $data = array_merge($data, $get);
        }

        $post = $this->request->getPost();
        if (is_array($post)) {
            $data = array_merge($data, $post);
        }

        $raw = (string) $this->request->getBody();
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $data = array_merge($data, $decoded);
            }
        }

        return $data;
    }

    private function siteKeyFromInput(array $in): string
    {
        $key = trim((string) ($this->request->getHeaderLine('X-API-Key') ?: ''));

        if ($key === '') {
            $auth = trim((string) $this->request->getHeaderLine('Authorization'));
            if (stripos($auth, 'Bearer ') === 0) {
                $key = trim(substr($auth, 7));
            }
        }

        if ($key === '') {
            $key = trim((string) ($in['site_key'] ?? $in['api_key'] ?? ''));
        }

        return $key;
    }

    private function loadChatLib(): void
    {
        require_once APPPATH . 'Libraries/legacy/chat_system.php';
        chat_ensure_tables();
    }

    private function requireAdmin(): bool
    {
        if (function_exists('session')) {
            return (int) (session('user_id') ?? 0) > 0 && (string) (session('role') ?? '') === 'admin';
        }

        return isset($_SESSION['user_id']) && (string) ($_SESSION['role'] ?? '') === 'admin';
    }

    private function validateMessage(string $message): array
    {
        $message = trim($message);
        if ($message === '') {
            return ['ok' => false, 'error' => 'Message cannot be empty.'];
        }
        if (mb_strlen($message) > 2000) {
            return ['ok' => false, 'error' => 'Message is too long (maximum 2000 characters).'];
        }

        return ['ok' => true, 'message' => $message];
    }

    /**
     * Resolve which internal widget area a request belongs to.
     * The client may request "frontend" even when a user is logged in,
     * while "user" and "admin" require the matching session.
     */
    private function resolveWidgetArea(array $in): string
    {
        $requested = trim((string) ($in['area'] ?? ''));
        $detected  = chat_detect_area();

        if ($requested === 'frontend') {
            return 'frontend';
        }
        if ($requested === 'user' && $detected !== 'frontend') {
            return 'user';
        }
        if ($requested === 'admin' && $detected === 'admin') {
            return 'admin';
        }

        return $detected;
    }

    /* ------------------------------------------------------------------
     * External website API (authenticated with site_key / X-API-Key)
     * ------------------------------------------------------------------ */

    public function config()
    {
        if ($this->request->getMethod() === 'OPTIONS') {
            return $this->optionsResponse();
        }

        $this->loadChatLib();
        $in      = $this->input();
        $siteKey = $this->siteKeyFromInput($in);
        $site    = chat_site_by_key($siteKey);

        if (! $site) {
            return $this->jsonResponse(['success' => false, 'error' => 'Invalid or inactive site key.'], 401);
        }

        $enabled = chat_is_enabled('external');

        return $this->jsonResponse([
            'success'  => true,
            'enabled'  => $enabled,
            'site'     => ['id' => (int) $site['id'], 'name' => (string) $site['site_name']],
            'settings' => chat_public_settings(),
        ]);
    }

    public function send()
    {
        if ($this->request->getMethod() === 'OPTIONS') {
            return $this->optionsResponse();
        }

        $this->loadChatLib();
        $in      = $this->input();
        $siteKey = $this->siteKeyFromInput($in);
        $site    = chat_site_by_key($siteKey);

        if (! $site) {
            return $this->jsonResponse(['success' => false, 'error' => 'Invalid or inactive site key.'], 401);
        }

        if (! chat_is_enabled('external')) {
            return $this->jsonResponse(['success' => false, 'error' => 'Chat is currently disabled.'], 403);
        }

        if (! security_rate_limit('chat_send_' . security_client_ip(), 10, 60)) {
            return $this->jsonResponse(['success' => false, 'error' => 'Too many messages. Please wait a moment and try again.'], 429);
        }

        $check = $this->validateMessage((string) ($in['message'] ?? ''));
        if (! $check['ok']) {
            return $this->jsonResponse(['success' => false, 'error' => $check['error']], 422);
        }

        $visitorKey = chat_clean_visitor_key((string) ($in['visitor_key'] ?? ''));
        if ($visitorKey === '') {
            $visitorKey = 'ext_' . bin2hex(random_bytes(8));
        }

        $name    = trim((string) ($in['name'] ?? $in['visitor_name'] ?? ''));
        $email   = trim((string) ($in['email'] ?? $in['visitor_email'] ?? ''));
        $pageUrl = trim((string) ($in['page_url'] ?? ''));

        if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email = '';
        }

        $conn = chat_pdo();
        $conv = chat_get_or_create_conversation([
            'site_id'       => (int) $site['id'],
            'source'        => 'external',
            'visitor_key'   => $visitorKey,
            'visitor_name'  => $name !== '' ? $name : 'Visitor',
            'visitor_email' => $email,
            'ip_address'    => (string) $this->request->getIPAddress(),
            'user_agent'    => (string) $this->request->getUserAgent(),
            'page_url'      => $pageUrl,
        ], $conn);

        chat_add_message((int) $conv['id'], 'visitor', $check['message'], $name !== '' ? $name : 'Visitor', $conn);

        $extContext = '';
        if (array_key_exists('context', $in)) {
            if (is_array($in['context']) || is_object($in['context'])) {
                $extContext = (string) json_encode($in['context'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } else {
                $extContext = trim((string) $in['context']);
            }
        }

        try {
            $aiRes = chat_ai_auto_reply((int) $conv['id'], $conn, $extContext);
            if (empty($aiRes['ok']) && empty($aiRes['paused']) && chat_get_mode() === 'admin' && chat_message_requests_human($check['message'])) {
                chat_flag_human_request((int) $conv['id'], $check['message'], $conn);
            }
        } catch (Throwable $e) {
            log_message('error', 'Chat AI auto-reply failed: ' . $e->getMessage());
        }

        return $this->jsonResponse([
            'success'         => true,
            'conversation_id' => (int) $conv['id'],
            'visitor_key'     => $visitorKey,
            'messages'        => chat_get_messages((int) $conv['id'], 0, 300, $conn),
        ]);
    }

    public function messages()
    {
        if ($this->request->getMethod() === 'OPTIONS') {
            return $this->optionsResponse();
        }

        $this->loadChatLib();
        $in      = $this->input();
        $siteKey = $this->siteKeyFromInput($in);
        $site    = chat_site_by_key($siteKey);

        if (! $site) {
            return $this->jsonResponse(['success' => false, 'error' => 'Invalid or inactive site key.'], 401);
        }

        if (! chat_is_enabled('external')) {
            return $this->jsonResponse(['success' => false, 'error' => 'Chat is currently disabled.'], 403);
        }

        if (! security_rate_limit('chat_messages_' . security_client_ip(), 180, 60)) {
            return $this->jsonResponse(['success' => false, 'error' => 'Too many requests. Please slow down.'], 429);
        }

        $conn       = chat_pdo();
        $visitorKey = chat_clean_visitor_key((string) ($in['visitor_key'] ?? ''));
        $convId     = (int) ($in['conversation_id'] ?? 0);
        $afterId    = max(0, (int) ($in['after_id'] ?? 0));

        $conv = null;
        if ($visitorKey !== '' && $convId > 0) {
            $stmt = $conn->prepare("SELECT * FROM chat_conversations WHERE id = ? AND site_id = ? AND visitor_key = ? LIMIT 1");
            $stmt->execute([$convId, (int) $site['id'], $visitorKey]);
            $conv = $stmt->fetch() ?: null;
        } elseif ($visitorKey !== '') {
            $stmt = $conn->prepare("SELECT * FROM chat_conversations WHERE site_id = ? AND source = 'external' AND visitor_key = ? LIMIT 1");
            $stmt->execute([(int) $site['id'], $visitorKey]);
            $conv = $stmt->fetch() ?: null;
        }

        if (! $conv) {
            return $this->jsonResponse([
                'success'         => true,
                'conversation_id' => null,
                'status'          => 'open',
                'messages'        => [],
            ]);
        }

        chat_mark_read((int) $conv['id'], 'visitor', $conn);

        return $this->jsonResponse([
            'success'         => true,
            'conversation_id' => (int) $conv['id'],
            'status'          => (string) $conv['status'],
            'messages'        => chat_get_messages((int) $conv['id'], $afterId, 300, $conn),
        ]);
    }

    /* ------------------------------------------------------------------
     * Internal widget API (frontend / user panel / admin panel)
     * ------------------------------------------------------------------ */

    public function widgetConfig()
    {
        if ($this->request->getMethod() === 'OPTIONS') {
            return $this->optionsResponse();
        }

        $this->loadChatLib();
        $in       = $this->input();
        $area     = $this->resolveWidgetArea($in);
        $identity = chat_session_identity();

        $visitorKey  = '';
        $visitorName = '';

        if ($area === 'admin' && $identity['user_id'] > 0) {
            $visitorKey  = 'admin_' . $identity['user_id'];
            $visitorName = $identity['name'] !== '' ? $identity['name'] : 'Admin';
        } elseif ($area === 'user' && $identity['user_id'] > 0) {
            $visitorKey  = 'user_' . $identity['user_id'];
            $visitorName = $identity['name'] !== '' ? $identity['name'] : 'User';
        }

        return $this->jsonResponse([
            'success'      => true,
            'area'         => $area,
            'enabled'      => chat_is_enabled($area),
            'visitor_key'  => $visitorKey,
            'visitor_name' => $visitorName,
            'visitor_email' => $identity['email'],
            'settings'     => chat_public_settings(),
        ]);
    }

    public function widgetSend()
    {
        if ($this->request->getMethod() === 'OPTIONS') {
            return $this->optionsResponse();
        }

        $this->loadChatLib();
        $in    = $this->input();
        $area  = $this->resolveWidgetArea($in);

        if (! chat_is_enabled($area)) {
            return $this->jsonResponse(['success' => false, 'error' => 'Chat is currently disabled.'], 403);
        }

        if (! security_rate_limit('chat_widget_send_' . security_client_ip(), 10, 60)) {
            return $this->jsonResponse(['success' => false, 'error' => 'Too many messages. Please wait a moment and try again.'], 429);
        }

        $check = $this->validateMessage((string) ($in['message'] ?? ''));
        if (! $check['ok']) {
            return $this->jsonResponse(['success' => false, 'error' => $check['error']], 422);
        }

        $identity = chat_session_identity();
        $userId   = null;
        $name     = trim((string) ($in['name'] ?? ''));
        $email    = trim((string) ($in['email'] ?? ''));

        if ($area === 'admin' && $identity['user_id'] > 0) {
            $userId = $identity['user_id'];
            $visitorKey = 'admin_' . $identity['user_id'];
            $name = $identity['name'] !== '' ? $identity['name'] : 'Admin';
            $email = $identity['email'];
        } elseif ($area === 'user' && $identity['user_id'] > 0) {
            $userId = $identity['user_id'];
            $visitorKey = 'user_' . $identity['user_id'];
            $name = $identity['name'] !== '' ? $identity['name'] : 'User';
            $email = $identity['email'];
        } else {
            $visitorKey = chat_clean_visitor_key((string) ($in['visitor_key'] ?? ''));
            if ($visitorKey === '') {
                $visitorKey = 'web_' . bin2hex(random_bytes(8));
            }
            if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $email = '';
            }
        }

        $pageUrl = trim((string) ($in['page_url'] ?? ''));

        $conn = chat_pdo();
        $conv = chat_get_or_create_conversation([
            'site_id'       => 0,
            'source'        => $area,
            'visitor_key'   => $visitorKey,
            'visitor_name'  => $name !== '' ? $name : 'Visitor',
            'visitor_email' => $email,
            'user_id'       => $userId,
            'ip_address'    => (string) $this->request->getIPAddress(),
            'user_agent'    => (string) $this->request->getUserAgent(),
            'page_url'      => $pageUrl,
        ], $conn);

        chat_add_message((int) $conv['id'], 'visitor', $check['message'], $name !== '' ? $name : 'Visitor', $conn);

        $extContext = '';
        if (array_key_exists('context', $in)) {
            if (is_array($in['context']) || is_object($in['context'])) {
                $extContext = (string) json_encode($in['context'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } else {
                $extContext = trim((string) $in['context']);
            }
        }

        try {
            $aiRes = chat_ai_auto_reply((int) $conv['id'], $conn, $extContext);
            if (empty($aiRes['ok']) && empty($aiRes['paused']) && chat_get_mode() === 'admin' && chat_message_requests_human($check['message'])) {
                chat_flag_human_request((int) $conv['id'], $check['message'], $conn);
            }
        } catch (Throwable $e) {
            log_message('error', 'Chat AI auto-reply failed: ' . $e->getMessage());
        }

        return $this->jsonResponse([
            'success'         => true,
            'area'            => $area,
            'conversation_id' => (int) $conv['id'],
            'visitor_key'     => $visitorKey,
            'messages'        => chat_get_messages((int) $conv['id'], 0, 300, $conn),
        ]);
    }

    public function widgetMessages()
    {
        if ($this->request->getMethod() === 'OPTIONS') {
            return $this->optionsResponse();
        }

        $this->loadChatLib();
        $in       = $this->input();
        $area     = $this->resolveWidgetArea($in);

        if (! chat_is_enabled($area)) {
            return $this->jsonResponse(['success' => false, 'error' => 'Chat is currently disabled.'], 403);
        }

        if (! security_rate_limit('chat_widget_messages_' . security_client_ip(), 180, 60)) {
            return $this->jsonResponse(['success' => false, 'error' => 'Too many requests. Please slow down.'], 429);
        }

        $identity = chat_session_identity();

        if ($area === 'admin' && $identity['user_id'] > 0) {
            $visitorKey = 'admin_' . $identity['user_id'];
        } elseif ($area === 'user' && $identity['user_id'] > 0) {
            $visitorKey = 'user_' . $identity['user_id'];
        } else {
            $visitorKey = chat_clean_visitor_key((string) ($in['visitor_key'] ?? ''));
        }

        if ($visitorKey === '') {
            return $this->jsonResponse([
                'success'         => true,
                'conversation_id' => null,
                'status'          => 'open',
                'messages'        => [],
            ]);
        }

        $conn    = chat_pdo();
        $afterId = max(0, (int) ($in['after_id'] ?? 0));

        $stmt = $conn->prepare("SELECT * FROM chat_conversations WHERE site_id = 0 AND source = ? AND visitor_key = ? LIMIT 1");
        $stmt->execute([$area, $visitorKey]);
        $conv = $stmt->fetch() ?: null;

        if (! $conv) {
            return $this->jsonResponse([
                'success'         => true,
                'conversation_id' => null,
                'status'          => 'open',
                'messages'        => [],
            ]);
        }

        chat_mark_read((int) $conv['id'], 'visitor', $conn);

        return $this->jsonResponse([
            'success'         => true,
            'conversation_id' => (int) $conv['id'],
            'status'          => (string) $conv['status'],
            'messages'        => chat_get_messages((int) $conv['id'], $afterId, 300, $conn),
        ]);
    }

    /* ------------------------------------------------------------------
     * Admin inbox API (admin session required)
     * ------------------------------------------------------------------ */

    public function adminConversations()
    {
        if ($this->request->getMethod() === 'OPTIONS') {
            return $this->optionsResponse();
        }

        if (! $this->requireAdmin()) {
            return $this->jsonResponse(['success' => false, 'error' => 'Unauthorized'], 401);
        }

        $this->loadChatLib();
        $in = $this->input();

        $conversations = chat_conversations([
            'source'  => (string) ($in['source'] ?? ''),
            'site_id' => (int) ($in['site_id'] ?? 0),
            'status'  => (string) ($in['status'] ?? ''),
            'q'       => (string) ($in['q'] ?? ''),
            'limit'   => 100,
        ]);

        return $this->jsonResponse([
            'success'       => true,
            'conversations' => $conversations,
            'stats'         => chat_stats(),
        ]);
    }

    public function adminMessages()
    {
        if ($this->request->getMethod() === 'OPTIONS') {
            return $this->optionsResponse();
        }

        if (! $this->requireAdmin()) {
            return $this->jsonResponse(['success' => false, 'error' => 'Unauthorized'], 401);
        }

        $this->loadChatLib();
        $in    = $this->input();
        $convId = (int) ($in['conversation_id'] ?? 0);
        $afterId = max(0, (int) ($in['after_id'] ?? 0));

        $conv = chat_conversation($convId);
        if (! $conv) {
            return $this->jsonResponse(['success' => false, 'error' => 'Conversation not found.'], 404);
        }

        chat_mark_read($convId, 'admin');

        return $this->jsonResponse([
            'success'      => true,
            'conversation' => $conv,
            'messages'     => chat_get_messages($convId, $afterId, 300),
        ]);
    }

    public function adminReply()
    {
        if ($this->request->getMethod() === 'OPTIONS') {
            return $this->optionsResponse();
        }

        if (! $this->requireAdmin()) {
            return $this->jsonResponse(['success' => false, 'error' => 'Unauthorized'], 401);
        }

        $this->loadChatLib();
        $in     = $this->input();
        $convId = (int) ($in['conversation_id'] ?? 0);
        $conv   = chat_conversation($convId);

        if (! $conv) {
            return $this->jsonResponse(['success' => false, 'error' => 'Conversation not found.'], 404);
        }

        $check = $this->validateMessage((string) ($in['message'] ?? ''));
        if (! $check['ok']) {
            return $this->jsonResponse(['success' => false, 'error' => $check['error']], 422);
        }

        $identity = chat_session_identity();
        $adminName = $identity['name'] !== '' ? $identity['name'] : 'Admin';

        $conn = chat_pdo();
        chat_add_message($convId, 'admin', $check['message'], $adminName, $conn);
        chat_mark_read($convId, 'admin', $conn);
        chat_admin_mark_handled($convId, $conn);

        return $this->jsonResponse([
            'success'  => true,
            'messages' => chat_get_messages($convId, 0, 300, $conn),
        ]);
    }

    public function adminAiToggle()
    {
        if ($this->request->getMethod() === 'OPTIONS') {
            return $this->optionsResponse();
        }

        if (! $this->requireAdmin()) {
            return $this->jsonResponse(['success' => false, 'error' => 'Unauthorized'], 401);
        }

        $this->loadChatLib();
        $in     = $this->input();
        $convId = (int) ($in['conversation_id'] ?? 0);
        $paused = (int) ($in['ai_paused'] ?? 0) === 1;

        $conv = chat_conversation($convId);
        if (! $conv) {
            return $this->jsonResponse(['success' => false, 'error' => 'Conversation not found.'], 404);
        }

        chat_set_ai_paused($convId, $paused);

        return $this->jsonResponse([
            'success'   => true,
            'ai_paused' => $paused ? 1 : 0,
        ]);
    }

    public function adminStatus()
    {
        if ($this->request->getMethod() === 'OPTIONS') {
            return $this->optionsResponse();
        }

        if (! $this->requireAdmin()) {
            return $this->jsonResponse(['success' => false, 'error' => 'Unauthorized'], 401);
        }

        $this->loadChatLib();
        $in     = $this->input();
        $convId = (int) ($in['conversation_id'] ?? 0);
        $status = (string) ($in['status'] ?? '');

        if (! in_array($status, ['open', 'closed'], true)) {
            return $this->jsonResponse(['success' => false, 'error' => 'Invalid status.'], 422);
        }

        $conv = chat_conversation($convId);
        if (! $conv) {
            return $this->jsonResponse(['success' => false, 'error' => 'Conversation not found.'], 404);
        }

        chat_pdo()->prepare("UPDATE chat_conversations SET status = ?, updated_at = NOW() WHERE id = ?")->execute([$status, $convId]);

        return $this->jsonResponse(['success' => true, 'status' => $status]);
    }

    public function adminDelete()
    {
        if ($this->request->getMethod() === 'OPTIONS') {
            return $this->optionsResponse();
        }

        if (! $this->requireAdmin()) {
            return $this->jsonResponse(['success' => false, 'error' => 'Unauthorized'], 401);
        }

        $this->loadChatLib();
        $in     = $this->input();
        $convId = (int) ($in['conversation_id'] ?? 0);

        $conv = chat_conversation($convId);
        if (! $conv) {
            return $this->jsonResponse(['success' => false, 'error' => 'Conversation not found.'], 404);
        }

        chat_delete_conversation($convId);

        return $this->jsonResponse(['success' => true]);
    }

    public function adminAiModels()
    {
        if ($this->request->getMethod() === 'OPTIONS') {
            return $this->optionsResponse();
        }

        if (! $this->requireAdmin()) {
            return $this->jsonResponse(['success' => false, 'error' => 'Unauthorized'], 401);
        }

        $this->loadChatLib();
        $in       = $this->input();
        $provider = trim((string) ($in['provider'] ?? ''));
        $apiKey   = trim((string) ($in['api_key'] ?? ''));
        $baseUrl  = trim((string) ($in['base_url'] ?? ''));

        $res = chat_ai_fetch_models($provider, $apiKey, $baseUrl);
        if (empty($res['ok'])) {
            return $this->jsonResponse([
                'success' => false,
                'error'   => (string) ($res['error'] ?? 'Could not fetch models.'),
            ], 422);
        }

        return $this->jsonResponse([
            'success' => true,
            'models'  => $res['models'],
            'count'   => count($res['models']),
        ]);
    }

    public function adminAiChat()
    {
        if ($this->request->getMethod() === 'OPTIONS') {
            return $this->optionsResponse();
        }

        if (! $this->requireAdmin()) {
            return $this->jsonResponse(['success' => false, 'error' => 'Unauthorized'], 401);
        }

        $this->loadChatLib();
        $identity = chat_session_identity();
        $adminId  = (int) ($identity['user_id'] ?? 0);
        if ($adminId <= 0) {
            return $this->jsonResponse(['success' => false, 'error' => 'Unauthorized'], 401);
        }

        $conn   = chat_pdo();
        $in     = $this->input();
        $action = trim((string) ($in['action'] ?? ''));

        if ($action === 'clear') {
            $conv = chat_admin_ai_conversation($adminId, $conn, false);
            if ($conv) {
                $conn->prepare("DELETE FROM chat_messages WHERE conversation_id = ?")->execute([(int) $conv['id']]);
                $conn->prepare("UPDATE chat_conversations SET unread_admin = 0, unread_visitor = 0, last_message_at = NULL, updated_at = NOW() WHERE id = ?")->execute([(int) $conv['id']]);
            }

            return $this->jsonResponse([
                'success'         => true,
                'conversation_id' => $conv ? (int) $conv['id'] : null,
                'messages'        => [],
            ]);
        }

        $rawMessage = trim((string) ($in['message'] ?? ''));
        if ($rawMessage === '') {
            $conv     = chat_admin_ai_conversation($adminId, $conn, false);
            $messages = $conv ? chat_get_messages((int) $conv['id'], 0, 300, $conn) : [];
            if ($conv) {
                chat_mark_read((int) $conv['id'], 'admin', $conn);
            }

            return $this->jsonResponse([
                'success'         => true,
                'conversation_id' => $conv ? (int) $conv['id'] : null,
                'messages'        => $messages,
            ]);
        }

        $check = $this->validateMessage($rawMessage);
        if (! $check['ok']) {
            return $this->jsonResponse(['success' => false, 'error' => $check['error']], 422);
        }

        if (! chat_ai_is_enabled()) {
            return $this->jsonResponse([
                'success' => false,
                'error'   => 'AI API key is not configured. Please configure it in the AI Agent tab.',
            ], 422);
        }

        $conv = chat_admin_ai_conversation($adminId, $conn, true);
        if (! $conv) {
            return $this->jsonResponse(['success' => false, 'error' => 'Could not start AI chat.'], 500);
        }

        $convId    = (int) $conv['id'];
        $adminName = $identity['name'] !== '' ? $identity['name'] : 'Admin';
        chat_add_message($convId, 'visitor', $check['message'], $adminName, $conn);

        try {
            $aiRes = chat_ai_auto_reply($convId, $conn);
        } catch (Throwable $e) {
            log_message('error', 'Admin AI chat failed: ' . $e->getMessage());
            $aiRes = ['ok' => false, 'error' => 'AI error: ' . $e->getMessage()];
        }
        chat_mark_read($convId, 'admin', $conn);
        try {
            $conn->prepare("UPDATE chat_conversations SET unread_visitor = 0, unread_admin = 0 WHERE id = ?")->execute([$convId]);
        } catch (Throwable $e) {
            // ignore
        }

        if (empty($aiRes['ok'])) {
            return $this->jsonResponse([
                'success'         => false,
                'error'           => (string) ($aiRes['error'] ?? 'AI request failed.'),
                'conversation_id' => $convId,
                'messages'        => chat_get_messages($convId, 0, 300, $conn),
            ], 422);
        }

        return $this->jsonResponse([
            'success'         => true,
            'conversation_id' => $convId,
            'reply'           => (string) ($aiRes['reply'] ?? ''),
            'messages'        => chat_get_messages($convId, 0, 300, $conn),
        ]);
    }
}
