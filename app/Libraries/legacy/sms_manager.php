<?php

/**
 * SMS Manager helpers: packages, upstream gateways, API clients, SMS logs,
 * orders and the gateway dispatch engine.
 *
 * Tables are created automatically (sms_packages, sms_gateways, sms_clients,
 * sms_logs, sms_orders) the first time this library is used.
 */

if (! function_exists('sms_pdo')) {
    function sms_pdo(): PDO
    {
        if (function_exists('currency_pdo')) {
            return currency_pdo();
        }

        $cfg = [];
        try {
            if (function_exists('config')) {
                $cfg = config('Database')->default;
            }
        } catch (Throwable $e) {
            $cfg = [];
        }

        $host    = $cfg['hostname'] ?? (defined('DB_HOST') ? DB_HOST : 'localhost');
        $port    = $cfg['port'] ?? 3306;
        $db      = $cfg['database'] ?? (defined('DB_NAME') ? DB_NAME : 'home');
        $user    = $cfg['username'] ?? (defined('DB_USER') ? DB_USER : 'root');
        $pass    = $cfg['password'] ?? (defined('DB_PASS') ? DB_PASS : '');
        $charset = $cfg['charset'] ?? 'utf8mb4';

        $dsn = 'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $db . ';charset=' . $charset;

        return new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
}

if (! function_exists('sms_ensure_tables')) {
    function sms_ensure_tables(?PDO $conn = null): void
    {
        static $ensured = false;
        if ($ensured) {
            return;
        }
        $conn = $conn ?: sms_pdo();

        $conn->exec("CREATE TABLE IF NOT EXISTS sms_packages (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(120) NOT NULL,
            slug VARCHAR(140) NOT NULL,
            sms_count INT UNSIGNED NOT NULL DEFAULT 0,
            price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            currency VARCHAR(10) NOT NULL DEFAULT 'BDT',
            description TEXT DEFAULT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            display_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_sms_package_slug (slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $conn->exec("CREATE TABLE IF NOT EXISTS sms_gateways (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(120) NOT NULL,
            provider VARCHAR(60) NOT NULL DEFAULT 'custom',
            api_url VARCHAR(255) NOT NULL DEFAULT '',
            auth_type VARCHAR(20) NOT NULL DEFAULT 'bearer',
            request_format VARCHAR(20) NOT NULL DEFAULT 'json',
            auth_header VARCHAR(64) NOT NULL DEFAULT 'Authorization',
            user_name VARCHAR(160) DEFAULT NULL,
            api_key VARCHAR(255) DEFAULT NULL,
            api_secret VARCHAR(255) DEFAULT NULL,
            sender_id VARCHAR(64) DEFAULT NULL,
            to_field VARCHAR(60) NOT NULL DEFAULT 'to',
            message_field VARCHAR(60) NOT NULL DEFAULT 'message',
            sender_field VARCHAR(60) NOT NULL DEFAULT 'sender_id',
            api_key_field VARCHAR(60) NOT NULL DEFAULT 'api_key',
            user_name_field VARCHAR(60) NOT NULL DEFAULT 'userName',
            extra_params TEXT DEFAULT NULL,
            success_field VARCHAR(60) DEFAULT NULL,
            success_value VARCHAR(120) DEFAULT NULL,
            balance DECIMAL(12,2) DEFAULT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            priority INT NOT NULL DEFAULT 10,
            last_tested_at DATETIME DEFAULT NULL,
            last_test_status VARCHAR(255) DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $conn->exec("CREATE TABLE IF NOT EXISTS sms_clients (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(160) DEFAULT NULL,
            company VARCHAR(160) DEFAULT NULL,
            api_key VARCHAR(100) NOT NULL,
            api_secret VARCHAR(100) DEFAULT NULL,
            sms_credits INT NOT NULL DEFAULT 0,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            notes TEXT DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_sms_client_key (api_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $conn->exec("CREATE TABLE IF NOT EXISTS sms_logs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            client_id INT UNSIGNED DEFAULT NULL,
            gateway_id INT UNSIGNED DEFAULT NULL,
            recipient VARCHAR(40) NOT NULL,
            sender_id VARCHAR(64) DEFAULT NULL,
            message TEXT NOT NULL,
            sms_parts TINYINT UNSIGNED NOT NULL DEFAULT 1,
            cost DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            source VARCHAR(20) NOT NULL DEFAULT 'api',
            provider_response TEXT DEFAULT NULL,
            error TEXT DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            sent_at DATETIME DEFAULT NULL,
            delivered_at DATETIME DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_sms_logs_client (client_id),
            KEY idx_sms_logs_status (status),
            KEY idx_sms_logs_created (created_at),
            KEY idx_sms_logs_recipient (recipient)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $conn->exec("CREATE TABLE IF NOT EXISTS sms_orders (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED DEFAULT NULL,
            client_id INT UNSIGNED DEFAULT NULL,
            package_id INT UNSIGNED DEFAULT NULL,
            package_name VARCHAR(120) NOT NULL DEFAULT '',
            sms_count INT UNSIGNED NOT NULL DEFAULT 0,
            amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            currency VARCHAR(10) NOT NULL DEFAULT 'BDT',
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            payment_ref VARCHAR(120) DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_sms_orders_client (client_id),
            KEY idx_sms_orders_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Lightweight schema upgrades for existing installs.
        $smsAddColumn = static function (PDO $conn, string $table, string $column, string $definition): void {
            try {
                $chk = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE " . $conn->quote($column));
                if ($chk && $chk->fetch()) {
                    return;
                }
                $conn->exec("ALTER TABLE `{$table}` ADD COLUMN {$definition}");
            } catch (Throwable $e) {
                // ignore upgrade errors
            }
        };
        $smsAddColumn($conn, 'sms_packages', 'validity_days', '`validity_days` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `display_order`');
        $smsAddColumn($conn, 'sms_clients', 'sms_expires_at', '`sms_expires_at` DATETIME NULL DEFAULT NULL AFTER `sms_credits`');
        $smsAddColumn($conn, 'sms_orders', 'expires_at', '`expires_at` DATETIME NULL DEFAULT NULL AFTER `payment_ref`');
        $smsAddColumn($conn, 'sms_gateways', 'user_name', '`user_name` VARCHAR(160) NULL DEFAULT NULL AFTER `auth_header`');
        $smsAddColumn($conn, 'sms_gateways', 'user_name_field', "`user_name_field` VARCHAR(60) NOT NULL DEFAULT 'userName' AFTER `api_key_field`");
        $smsAddColumn($conn, 'sms_gateways', 'request_format', "`request_format` VARCHAR(20) NOT NULL DEFAULT 'json' AFTER `auth_type`");
        $ensured = true;
    }
}

if (! function_exists('sms_h')) {
    function sms_h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (! function_exists('sms_flash_set')) {
    function sms_flash_set(string $type, string $message): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            try {
                session();
            } catch (Throwable $e) {
                // ignore
            }
        }
        $_SESSION['sms_flash'] = ['type' => $type, 'msg' => $message];
    }
}

if (! function_exists('sms_flash_get')) {
    function sms_flash_get(): ?array
    {
        if (session_status() === PHP_SESSION_NONE) {
            try {
                session();
            } catch (Throwable $e) {
                return null;
            }
        }
        $flash = $_SESSION['sms_flash'] ?? null;
        unset($_SESSION['sms_flash']);

        return is_array($flash) ? $flash : null;
    }
}

if (! function_exists('sms_get_setting')) {
    function sms_get_setting(PDO $conn, string $key, string $default = ''): string
    {
        try {
            $stmt = $conn->prepare('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
            $stmt->execute([$key]);
            $val = $stmt->fetchColumn();
            if ($val !== false && $val !== null) {
                return (string) $val;
            }
        } catch (Throwable $e) {
            // ignore
        }

        return $default;
    }
}

if (! function_exists('sms_save_setting')) {
    function sms_save_setting(PDO $conn, string $key, string $value): void
    {
        $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value, updated_at)
                                VALUES (?, ?, CURRENT_TIMESTAMP)
                                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = CURRENT_TIMESTAMP");
        $stmt->execute([$key, $value]);
    }
}

if (! function_exists('sms_generate_api_key')) {
    function sms_generate_api_key(): string
    {
        return 'sms_' . bin2hex(random_bytes(16));
    }
}

if (! function_exists('sms_generate_secret')) {
    function sms_generate_secret(): string
    {
        return bin2hex(random_bytes(16));
    }
}

if (! function_exists('sms_slugify')) {
    function sms_slugify(string $text): string
    {
        $slug = strtolower(trim($text));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');

        return $slug !== '' ? $slug : 'package-' . substr((string) time(), -5);
    }
}

if (! function_exists('sms_normalize_phone')) {
    function sms_normalize_phone(string $to): string
    {
        $to = trim($to);
        $plus = str_starts_with($to, '+');
        $digits = preg_replace('/\D+/', '', $to) ?? '';
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
            $plus = true;
        }

        return ($plus ? '+' : '') . $digits;
    }
}

if (! function_exists('sms_calc_parts')) {
    /**
     * Calculate how many SMS parts a message needs.
     * GSM-7: 160 chars single / 153 per part. Unicode: 70 / 67.
     */
    function sms_calc_parts(string $message): int
    {
        $len = mb_strlen($message, 'UTF-8');
        if ($len === 0) {
            return 1;
        }

        $gsm = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà^{}\\[~]|€";
        $isGsm = true;
        $chars = preg_split('//u', $message, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        foreach ($chars as $ch) {
            if (mb_strpos($gsm, $ch, 0, 'UTF-8') === false) {
                $isGsm = false;
                break;
            }
        }

        if ($isGsm) {
            return $len <= 160 ? 1 : (int) ceil($len / 153);
        }

        return $len <= 70 ? 1 : (int) ceil($len / 67);
    }
}

if (! function_exists('sms_gateway_public')) {
    function sms_gateway_public(array $gateway): array
    {
        $key    = (string) ($gateway['api_key'] ?? '');
        $secret = (string) ($gateway['api_secret'] ?? '');
        $gateway['api_key_masked']    = $key !== '' ? substr($key, 0, 4) . str_repeat('•', max(4, min(12, strlen($key) - 4))) : '';
        $gateway['api_secret_masked'] = $secret !== '' ? str_repeat('•', 8) : '';
        unset($gateway['api_key'], $gateway['api_secret']);

        return $gateway;
    }
}

if (! function_exists('sms_gateway_payload')) {
    /**
     * Build the request payload for a gateway (without sending).
     *
     * @return array{url:string, headers:array<int,string>, body:array<string,mixed>, method:string}
     */
    function sms_gateway_payload(array $gateway, string $to, string $message, ?string $senderId = null): array
    {
        $url        = trim((string) ($gateway['api_url'] ?? ''));
        $provider   = strtolower(trim((string) ($gateway['provider'] ?? 'custom')));
        $authType   = (string) ($gateway['auth_type'] ?? 'bearer');
        $reqFormat  = strtolower(trim((string) ($gateway['request_format'] ?? 'json')));
        if ($reqFormat !== 'form') {
            $reqFormat = ($provider === 'nurlab' || str_contains(strtolower($url), '/services/send.php')) ? 'form' : 'json';
        }
        $authHeader = trim((string) ($gateway['auth_header'] ?? 'Authorization')) ?: 'Authorization';
        $userName   = trim((string) ($gateway['user_name'] ?? ''));
        $apiKey     = (string) ($gateway['api_key'] ?? '');
        $apiSecret  = (string) ($gateway['api_secret'] ?? '');
        $sender     = $senderId !== null && $senderId !== '' ? $senderId : (string) ($gateway['sender_id'] ?? '');

        $toField       = trim((string) ($gateway['to_field'] ?? 'to')) ?: 'to';
        $messageField  = trim((string) ($gateway['message_field'] ?? 'message')) ?: 'message';
        $senderField   = array_key_exists('sender_field', $gateway) ? trim((string) $gateway['sender_field']) : 'sender_id';
        $keyField      = trim((string) ($gateway['api_key_field'] ?? 'api_key')) ?: 'api_key';
        $userNameField = array_key_exists('user_name_field', $gateway) ? trim((string) $gateway['user_name_field']) : 'userName';

        if ($provider === 'mimsms' || str_contains(strtolower($url), 'mimsms.com')) {
            $to = ltrim($to, '+');
        }

        $body = [];
        $body[$toField]      = $to;
        $body[$messageField] = $message;
        if ($sender !== '' && $senderField !== '') {
            $body[$senderField] = $sender;
        }
        if ($userName !== '' && $userNameField !== '' && $authType !== 'query') {
            $body[$userNameField] = $userName;
        }

        $extra = json_decode((string) ($gateway['extra_params'] ?? ''), true);
        if (is_array($extra)) {
            $replace = [
                '{unique}'    => uniqid(),
                '{to}'        => $to,
                '{sender}'    => $sender,
                '{timestamp}' => (string) time(),
                '{api_key}'   => $apiKey,
                '{user_name}' => $userName,
            ];
            foreach ($extra as $k => $v) {
                if (is_string($k) && $k !== '') {
                    $body[$k] = is_string($v) ? strtr($v, $replace) : $v;
                }
            }
        }

        $headers = [
            $reqFormat === 'form' ? 'Content-Type: application/x-www-form-urlencoded' : 'Content-Type: application/json',
            'Accept: application/json',
        ];

        if ($authType === 'bearer') {
            if ($apiKey !== '') {
                $headers[] = 'Authorization: Bearer ' . $apiKey;
            }
        } elseif ($authType === 'header') {
            $headers[] = $authHeader . ': ' . $apiKey;
            if ($apiSecret !== '') {
                $headers[] = 'X-API-Secret: ' . $apiSecret;
            }
        } elseif ($authType === 'query') {
            $sep = str_contains($url, '?') ? '&' : '?';
            if ($apiKey !== '') {
                $url .= $sep . rawurlencode($authHeader !== '' ? $authHeader : 'api_key') . '=' . rawurlencode($apiKey);
                $sep = '&';
            }
            if ($userName !== '' && $userNameField !== '') {
                $url .= $sep . rawurlencode($userNameField) . '=' . rawurlencode($userName);
                $sep = '&';
            }
            if ($apiSecret !== '') {
                $url .= $sep . 'api_secret=' . rawurlencode($apiSecret);
            }
        } else {
            // 'body' (default fallback): key in JSON body
            if ($apiKey !== '' && $keyField !== '') {
                $body[$keyField] = $apiKey;
            }
            if ($apiSecret !== '') {
                $body['api_secret'] = $apiSecret;
            }
        }

        return [
            'url'            => $url,
            'headers'        => $headers,
            'body'           => $body,
            'method'         => 'POST',
            'content_type'   => $reqFormat,
        ];
    }
}

if (! function_exists('sms_send_via_gateway')) {
    /**
     * Send one SMS through an upstream gateway via cURL.
     *
     * @return array{ok:bool, http_code:int, response:string, error:string}
     */
    function sms_send_via_gateway(array $gateway, string $to, string $message, ?string $senderId = null): array
    {
        $payload = sms_gateway_payload($gateway, $to, $message, $senderId);
        $url     = $payload['url'];

        if ($url === '') {
            return ['ok' => false, 'http_code' => 0, 'response' => '', 'error' => 'Gateway API URL is not configured.'];
        }

        $postBody = ($payload['content_type'] ?? 'json') === 'form'
            ? http_build_query($payload['body'])
            : json_encode($payload['body'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postBody,
            CURLOPT_HTTPHEADER     => $payload['headers'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $response = curl_exec($ch);
        $errno    = curl_errno($ch);
        $error    = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0 || $response === false) {
            return ['ok' => false, 'http_code' => $httpCode, 'response' => '', 'error' => $error !== '' ? $error : 'Gateway request failed.'];
        }

        $response = (string) $response;
        $ok = $httpCode >= 200 && $httpCode < 300;

        $decoded = json_decode($response, true);
        if (is_array($decoded)) {
            $successField = trim((string) ($gateway['success_field'] ?? ''));
            $successValue = trim((string) ($gateway['success_value'] ?? ''));
            if ($successField !== '') {
                $actual = $decoded[$successField] ?? null;
                if (is_bool($actual)) {
                    $actual = $actual ? 'true' : 'false';
                }
                $ok = $ok && ((string) $actual === $successValue || ($successValue === '' && (bool) $actual));
            } elseif (array_key_exists('status', $decoded) && is_bool($decoded['status'])) {
                $ok = $ok && $decoded['status'];
            } elseif (array_key_exists('success', $decoded) && is_bool($decoded['success'])) {
                $ok = $ok && $decoded['success'];
            } elseif (array_key_exists('error', $decoded) && ! empty($decoded['error'])) {
                $ok = false;
            }
        }

        $snippet = mb_substr($response, 0, 2000);
        $errMsg  = '';
        if (! $ok) {
            if (is_array($decoded)) {
                if (isset($decoded['error']) && is_array($decoded['error']) && ! empty($decoded['error']['message'])) {
                    $errMsg = (string) $decoded['error']['message'];
                } elseif (isset($decoded['error']) && is_string($decoded['error']) && $decoded['error'] !== '') {
                    $errMsg = $decoded['error'];
                } elseif (isset($decoded['message']) && is_string($decoded['message']) && $decoded['message'] !== '') {
                    $errMsg = $decoded['message'];
                } elseif (isset($decoded['responseResult']) && is_string($decoded['responseResult']) && $decoded['responseResult'] !== '') {
                    $errMsg = $decoded['responseResult'];
                }
            }
            if ($errMsg === '') {
                $errMsg = $httpCode >= 400 ? 'HTTP ' . $httpCode : 'Gateway rejected the request.';
            }
        }

        return ['ok' => $ok, 'http_code' => $httpCode, 'response' => $snippet, 'error' => $errMsg];
    }
}

if (! function_exists('sms_pick_gateway')) {
    function sms_pick_gateway(PDO $conn, ?int $gatewayId = null): ?array
    {
        try {
            if ($gatewayId !== null && $gatewayId > 0) {
                $stmt = $conn->prepare("SELECT * FROM sms_gateways WHERE id = ? AND status = 'active' LIMIT 1");
                $stmt->execute([$gatewayId]);
            } else {
                $stmt = $conn->query("SELECT * FROM sms_gateways WHERE status = 'active' ORDER BY priority ASC, id ASC LIMIT 1");
            }
            $row = $stmt->fetch();

            return is_array($row) ? $row : null;
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (! function_exists('sms_dispatch')) {
    /**
     * Dispatch one SMS: pick gateway, send, log and charge the client.
     *
     * Options: to, message, sender_id, client_id, gateway_id, source, charge (bool, default true).
     *
     * @return array{ok:bool, log_id:int, status:string, error:string, parts:int, gateway_id:int}
     */
    function sms_dispatch(PDO $conn, array $opts): array
    {
        sms_ensure_tables($conn);
        sms_expire_clients($conn);

        $to       = sms_normalize_phone((string) ($opts['to'] ?? ''));
        $message  = (string) ($opts['message'] ?? '');
        $senderId = isset($opts['sender_id']) && trim((string) $opts['sender_id']) !== '' ? trim((string) $opts['sender_id']) : null;
        $clientId = isset($opts['client_id']) && (int) $opts['client_id'] > 0 ? (int) $opts['client_id'] : null;
        $gatewayId = isset($opts['gateway_id']) && (int) $opts['gateway_id'] > 0 ? (int) $opts['gateway_id'] : null;
        $source   = (string) ($opts['source'] ?? 'api');
        $charge   = array_key_exists('charge', $opts) ? (bool) $opts['charge'] : true;

        if ($to === '' || $message === '') {
            return ['ok' => false, 'log_id' => 0, 'status' => 'failed', 'error' => 'Recipient and message are required.', 'parts' => 0, 'gateway_id' => 0];
        }

        $parts = sms_calc_parts($message);
        $cost  = $clientId !== null && $charge ? $parts : 0;

        $gateway = sms_pick_gateway($conn, $gatewayId);

        $ins = $conn->prepare("INSERT INTO sms_logs (client_id, gateway_id, recipient, sender_id, message, sms_parts, cost, status, source, created_at)
                               VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?, CURRENT_TIMESTAMP)");
        $ins->execute([$clientId, $gateway ? (int) $gateway['id'] : null, $to, $senderId, $message, $parts, $cost, $source]);
        $logId = (int) $conn->lastInsertId();

        if (! $gateway) {
            $err = 'No active SMS gateway configured.';
            $conn->prepare("UPDATE sms_logs SET status = 'failed', error = ? WHERE id = ?")->execute([$err, $logId]);

            return ['ok' => false, 'log_id' => $logId, 'status' => 'failed', 'error' => $err, 'parts' => $parts, 'gateway_id' => 0];
        }

        $result = sms_send_via_gateway($gateway, $to, $message, $senderId);

        if ($result['ok']) {
            $conn->prepare("UPDATE sms_logs SET status = 'sent', sent_at = CURRENT_TIMESTAMP, provider_response = ? WHERE id = ?")
                ->execute([$result['response'], $logId]);

            if ($clientId !== null && $charge && $parts > 0) {
                $conn->prepare('UPDATE sms_clients SET sms_credits = GREATEST(sms_credits - ?, 0) WHERE id = ?')
                    ->execute([$parts, $clientId]);
            }

            $conn->prepare('UPDATE sms_gateways SET last_tested_at = CURRENT_TIMESTAMP, last_test_status = ? WHERE id = ?')
                ->execute(['OK (HTTP ' . $result['http_code'] . ')', (int) $gateway['id']]);

            return ['ok' => true, 'log_id' => $logId, 'status' => 'sent', 'error' => '', 'parts' => $parts, 'gateway_id' => (int) $gateway['id']];
        }

        $err = $result['error'] !== '' ? $result['error'] : 'Gateway send failed.';
        $conn->prepare("UPDATE sms_logs SET status = 'failed', error = ?, provider_response = ? WHERE id = ?")
            ->execute([$err, $result['response'], $logId]);
        $conn->prepare('UPDATE sms_gateways SET last_tested_at = CURRENT_TIMESTAMP, last_test_status = ? WHERE id = ?')
            ->execute(['FAIL: ' . mb_substr($err, 0, 200), (int) $gateway['id']]);

        return ['ok' => false, 'log_id' => $logId, 'status' => 'failed', 'error' => $err, 'parts' => $parts, 'gateway_id' => (int) $gateway['id']];
    }
}

if (! function_exists('sms_gateway_test')) {
    /**
     * Test a gateway connection. If $testTo is given, sends a real test SMS;
     * otherwise performs a lightweight connectivity check against api_url.
     *
     * @return array{ok:bool, http_code:int, message:string, response:string}
     */
    function sms_gateway_test(array $gateway, string $testTo = ''): array
    {
        $testTo = sms_normalize_phone($testTo);
        if ($testTo !== '') {
            $res = sms_send_via_gateway($gateway, $testTo, 'NUR LAB SMS gateway test message.', null);

            return [
                'ok'        => $res['ok'],
                'http_code' => $res['http_code'],
                'message'   => $res['ok'] ? 'Test SMS sent successfully (HTTP ' . $res['http_code'] . ').' : ($res['error'] ?: 'Test SMS failed.'),
                'response'  => $res['response'],
            ];
        }

        $url = trim((string) ($gateway['api_url'] ?? ''));
        if ($url === '') {
            return ['ok' => false, 'http_code' => 0, 'message' => 'API URL is empty.', 'response' => ''];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);
        $response = curl_exec($ch);
        $errno    = curl_errno($ch);
        $error    = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0 || $response === false) {
            return ['ok' => false, 'http_code' => $httpCode, 'message' => 'Connection failed: ' . ($error ?: 'unknown error'), 'response' => ''];
        }

        $ok = $httpCode > 0 && $httpCode < 500;

        return [
            'ok'        => $ok,
            'http_code' => $httpCode,
            'message'   => $ok
                ? 'Endpoint reachable (HTTP ' . $httpCode . '). Enter a test number to send a real test SMS.'
                : 'Endpoint returned HTTP ' . $httpCode . '.',
            'response'  => mb_substr((string) $response, 0, 500),
        ];
    }
}

if (! function_exists('sms_client_by_key')) {
    function sms_client_by_key(PDO $conn, string $apiKey): ?array
    {
        $apiKey = trim($apiKey);
        if ($apiKey === '') {
            return null;
        }
        $stmt = $conn->prepare("SELECT * FROM sms_clients WHERE api_key = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$apiKey]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }
}

if (! function_exists('sms_stats')) {
    function sms_stats(PDO $conn): array
    {
        sms_ensure_tables($conn);
        sms_expire_clients($conn);

        $stats = [
            'total'          => 0,
            'sent'           => 0,
            'delivered'      => 0,
            'failed'         => 0,
            'pending'        => 0,
            'gateways'       => 0,
            'gateways_active' => 0,
            'packages'       => 0,
            'packages_active' => 0,
            'clients'        => 0,
            'clients_active' => 0,
            'total_credits'  => 0,
            'revenue'        => 0.0,
        ];

        try {
            $row = $conn->query("SELECT COUNT(*) AS total,
                                        SUM(status = 'sent') AS sent,
                                        SUM(status = 'delivered') AS delivered,
                                        SUM(status = 'failed') AS failed,
                                        SUM(status = 'pending') AS pending
                                 FROM sms_logs")->fetch();
            if ($row) {
                $stats['total']     = (int) $row['total'];
                $stats['sent']      = (int) $row['sent'];
                $stats['delivered'] = (int) $row['delivered'];
                $stats['failed']    = (int) $row['failed'];
                $stats['pending']   = (int) $row['pending'];
            }

            $stats['gateways']        = (int) $conn->query('SELECT COUNT(*) FROM sms_gateways')->fetchColumn();
            $stats['gateways_active'] = (int) $conn->query("SELECT COUNT(*) FROM sms_gateways WHERE status = 'active'")->fetchColumn();
            $stats['packages']        = (int) $conn->query('SELECT COUNT(*) FROM sms_packages')->fetchColumn();
            $stats['packages_active'] = (int) $conn->query("SELECT COUNT(*) FROM sms_packages WHERE status = 'active'")->fetchColumn();
            $stats['clients']         = (int) $conn->query('SELECT COUNT(*) FROM sms_clients')->fetchColumn();
            $stats['clients_active']  = (int) $conn->query("SELECT COUNT(*) FROM sms_clients WHERE status = 'active'")->fetchColumn();
            $stats['total_credits']   = (int) $conn->query('SELECT COALESCE(SUM(sms_credits), 0) FROM sms_clients')->fetchColumn();
            $stats['revenue']         = (float) $conn->query("SELECT COALESCE(SUM(amount), 0) FROM sms_orders WHERE status = 'paid'")->fetchColumn();
        } catch (Throwable $e) {
            // keep defaults
        }

        return $stats;
    }
}

if (! function_exists('sms_format_validity')) {
    /**
     * Human readable label for a package validity in days (0 = no expiry).
     */
    function sms_format_validity(int $days): string
    {
        $days = max(0, $days);
        if ($days === 0) {
            return 'No expiry';
        }
        if ($days === 1) {
            return '1 Day';
        }
        if ($days === 7) {
            return '1 Week';
        }
        if ($days === 14) {
            return '2 Weeks';
        }
        if ($days === 30 || $days === 31) {
            return '1 Month';
        }
        if (in_array($days, [90, 91, 92], true)) {
            return '3 Months';
        }
        if (in_array($days, [180, 182, 183], true)) {
            return '6 Months';
        }
        if ($days === 365 || $days === 366) {
            return '1 Year';
        }
        if ($days % 365 === 0) {
            return (string) ($days / 365) . ' Years';
        }
        if ($days % 30 === 0) {
            return (string) ($days / 30) . ' Months';
        }

        return $days . ' Days';
    }
}

if (! function_exists('sms_expire_clients')) {
    /**
     * Zero out SMS credits for clients whose package validity has ended.
     */
    function sms_expire_clients(?PDO $conn = null): int
    {
        $conn = $conn ?: sms_pdo();
        sms_ensure_tables($conn);
        try {
            $affected = $conn->exec('UPDATE sms_clients SET sms_credits = 0 WHERE sms_credits > 0 AND sms_expires_at IS NOT NULL AND sms_expires_at < NOW()');

            return (int) $affected;
        } catch (Throwable $e) {
            return 0;
        }
    }
}

if (! function_exists('sms_client_find_or_create')) {
    /**
     * Find the SMS client linked to a user's email, or create a new one.
     */
    function sms_client_find_or_create(PDO $conn, array $user): array
    {
        sms_ensure_tables($conn);

        $email = trim((string) ($user['email'] ?? ''));
        $name  = trim((string) ($user['full_name'] ?? ''));
        if ($name === '') {
            $name = trim((string) ($user['username'] ?? ''));
        }
        if ($name === '') {
            $name = 'SMS User';
        }

        if ($email !== '') {
            $stmt = $conn->prepare('SELECT * FROM sms_clients WHERE email = ? ORDER BY id DESC LIMIT 1');
            $stmt->execute([$email]);
            $row = $stmt->fetch();
            if ($row) {
                return $row;
            }
        }

        $apiKey = sms_generate_api_key();
        $secret = sms_generate_secret();
        $conn->prepare('INSERT INTO sms_clients (name, email, api_key, api_secret, sms_credits, status, notes) VALUES (?, ?, ?, ?, 0, ?, ?)')
            ->execute([$name, $email !== '' ? $email : null, $apiKey, $secret, 'active', 'Auto-created for SMS package purchase']);

        $id = (int) $conn->lastInsertId();
        $stmt = $conn->prepare('SELECT * FROM sms_clients WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : ['id' => $id, 'name' => $name, 'email' => $email, 'sms_credits' => 0, 'sms_expires_at' => null];
    }
}

if (! function_exists('sms_complete_order')) {
    /**
     * Mark an SMS order as paid and add its SMS credits to the client balance.
     * Idempotent: calling it twice never adds credits twice.
     *
     * @return array{ok:bool, already:bool, client_id?:int, sms_count?:int, expires_at?:?string, error?:string}
     */
    function sms_complete_order(PDO $conn, int $orderId, string $paymentRef = ''): array
    {
        sms_ensure_tables($conn);
        sms_expire_clients($conn);

        $startedTx = false;
        try {
            if (! $conn->inTransaction()) {
                $conn->beginTransaction();
                $startedTx = true;
            }

            $stmt = $conn->prepare('SELECT * FROM sms_orders WHERE id = ? LIMIT 1 FOR UPDATE');
            $stmt->execute([$orderId]);
            $order = $stmt->fetch();

            if (! $order) {
                if ($startedTx) {
                    $conn->rollBack();
                }

                return ['ok' => false, 'already' => false, 'error' => 'SMS order not found.'];
            }

            if (($order['status'] ?? '') === 'paid') {
                if ($startedTx) {
                    $conn->commit();
                }

                return [
                    'ok'         => true,
                    'already'    => true,
                    'client_id'  => (int) ($order['client_id'] ?? 0),
                    'sms_count'  => (int) ($order['sms_count'] ?? 0),
                    'expires_at' => $order['expires_at'] ?? null,
                ];
            }

            $pkg = null;
            if (! empty($order['package_id'])) {
                $ps = $conn->prepare('SELECT * FROM sms_packages WHERE id = ? LIMIT 1');
                $ps->execute([(int) $order['package_id']]);
                $pkg = $ps->fetch() ?: null;
            }

            $credits = (int) ($order['sms_count'] ?? 0);
            if ($credits <= 0 && $pkg) {
                $credits = (int) ($pkg['sms_count'] ?? 0);
            }
            $validityDays = $pkg ? max(0, (int) ($pkg['validity_days'] ?? 0)) : 0;

            // Locate the client that should receive the credits.
            $client   = null;
            $clientId = (int) ($order['client_id'] ?? 0);
            if ($clientId > 0) {
                $cs = $conn->prepare('SELECT * FROM sms_clients WHERE id = ? LIMIT 1 FOR UPDATE');
                $cs->execute([$clientId]);
                $client = $cs->fetch() ?: null;
            }
            if (! $client) {
                $user = null;
                if (! empty($order['user_id'])) {
                    $us = $conn->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
                    $us->execute([(int) $order['user_id']]);
                    $user = $us->fetch() ?: null;
                }
                $email = trim((string) ($user['email'] ?? ''));
                $name  = trim((string) ($user['full_name'] ?? ''));
                if ($name === '') {
                    $name = trim((string) ($user['username'] ?? ''));
                }
                if ($name === '') {
                    $name = 'SMS User';
                }
                if ($email !== '') {
                    $cs = $conn->prepare('SELECT * FROM sms_clients WHERE email = ? ORDER BY id DESC LIMIT 1 FOR UPDATE');
                    $cs->execute([$email]);
                    $client = $cs->fetch() ?: null;
                }
                if (! $client) {
                    $apiKey = sms_generate_api_key();
                    $secret = sms_generate_secret();
                    $conn->prepare('INSERT INTO sms_clients (name, email, api_key, api_secret, sms_credits, status, notes) VALUES (?, ?, ?, ?, 0, ?, ?)')
                        ->execute([$name, $email !== '' ? $email : null, $apiKey, $secret, 'active', 'Auto-created from SMS order #' . $orderId]);
                    $clientId = (int) $conn->lastInsertId();
                    $cs = $conn->prepare('SELECT * FROM sms_clients WHERE id = ? LIMIT 1 FOR UPDATE');
                    $cs->execute([$clientId]);
                    $client = $cs->fetch() ?: null;
                }
                if ($client) {
                    $clientId = (int) $client['id'];
                }
            }
            if (! $client || $clientId <= 0) {
                if ($startedTx) {
                    $conn->rollBack();
                }

                return ['ok' => false, 'already' => false, 'error' => 'Could not resolve SMS client for this order.'];
            }

            // Expiry: extend from the current unexpired expiry, otherwise start from now.
            $newExpiresAt = null;
            if ($validityDays > 0) {
                $base   = time();
                $curExp = trim((string) ($client['sms_expires_at'] ?? ''));
                if ($curExp !== '') {
                    $ts = strtotime($curExp);
                    if ($ts !== false && $ts > $base) {
                        $base = $ts;
                    }
                }
                $newExpiresAt = date('Y-m-d H:i:s', $base + ($validityDays * 86400));
            }

            if ($newExpiresAt !== null) {
                $conn->prepare('UPDATE sms_clients SET sms_credits = sms_credits + ?, sms_expires_at = ? WHERE id = ?')
                    ->execute([$credits, $newExpiresAt, $clientId]);
            } else {
                $conn->prepare('UPDATE sms_clients SET sms_credits = sms_credits + ? WHERE id = ?')
                    ->execute([$credits, $clientId]);
            }

            $ref = trim($paymentRef);
            if ($ref === '') {
                $ref = trim((string) ($order['payment_ref'] ?? ''));
            }
            $orderExpires = $newExpiresAt !== null ? $newExpiresAt : ($order['expires_at'] ?? null);

            $conn->prepare("UPDATE sms_orders SET status = 'paid', payment_ref = ?, client_id = ?, expires_at = ? WHERE id = ?")
                ->execute([$ref !== '' ? $ref : null, $clientId, $orderExpires, $orderId]);

            if ($startedTx) {
                $conn->commit();
            }

            $finalExpires = $newExpiresAt !== null ? $newExpiresAt : ($client['sms_expires_at'] ?? null);

            return [
                'ok'         => true,
                'already'    => false,
                'client_id'  => $clientId,
                'sms_count'  => $credits,
                'expires_at' => $finalExpires,
            ];
        } catch (Throwable $e) {
            if ($startedTx && $conn->inTransaction()) {
                $conn->rollBack();
            }

            return ['ok' => false, 'already' => false, 'error' => $e->getMessage()];
        }
    }
}
