<?php

/**
 * Google Meet integration & live meeting scheduling helper library.
 *
 * Shared by legacy admin pages (google_meet.php, meetings.php) and the CI4
 * user panel (App\Controllers\User\DashboardController::meetings).
 */

if (! function_exists('gmeet_pdo')) {
    function gmeet_pdo(): PDO
    {
        static $pdo = null;

        if ($pdo instanceof PDO) {
            return $pdo;
        }

        $cfg = [];
        try {
            $cfg = config('Database')->default;
        } catch (Throwable $e) {
            $cfg = [];
        }

        $host    = $cfg['hostname'] ?? 'localhost';
        $port    = $cfg['port'] ?? 3306;
        $db      = $cfg['database'] ?? 'home';
        $user    = $cfg['username'] ?? 'root';
        $pass    = $cfg['password'] ?? '';
        $charset = $cfg['charset'] ?? 'utf8mb4';

        $dsn = 'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $db . ';charset=' . $charset;

        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        return $pdo;
    }
}

if (! function_exists('gmeet_h')) {
    function gmeet_h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (! function_exists('gmeet_flash_set')) {
    function gmeet_flash_set(string $type, string $text): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            try {
                session();
            } catch (Throwable $e) {
                // ignore
            }
        }
        $_SESSION['gmeet_flash'] = ['type' => $type, 'text' => $text];
    }
}

if (! function_exists('gmeet_flash_get')) {
    function gmeet_flash_get(): ?array
    {
        if (session_status() === PHP_SESSION_NONE) {
            try {
                session();
            } catch (Throwable $e) {
                // ignore
            }
        }
        $flash = $_SESSION['gmeet_flash'] ?? null;
        unset($_SESSION['gmeet_flash']);

        return is_array($flash) ? $flash : null;
    }
}

if (! function_exists('gmeet_default_redirect_uri')) {
    function gmeet_default_redirect_uri(): string
    {
        $base = defined('SITE_URL') ? (string) SITE_URL : rtrim((string) site_url('/'), '/');

        return rtrim($base, '/') . '/admin/pages/google_meet.php?oauth_callback=1';
    }
}

if (! function_exists('gmeet_setting_defaults')) {
    function gmeet_setting_defaults(): array
    {
        return [
            'google_meet_enabled'           => '0',
            'google_meet_client_id'         => '',
            'google_meet_client_secret'     => '',
            'google_meet_redirect_uri'      => gmeet_default_redirect_uri(),
            'google_meet_calendar_id'       => 'primary',
            'google_meet_timezone'          => 'Asia/Dhaka',
            'google_meet_default_duration'  => '30',
            'google_meet_access_token'      => '',
            'google_meet_refresh_token'     => '',
            'google_meet_token_expires_at'  => '0',
            'google_meet_account_email'     => '',
            'google_meet_connected_at'      => '',
            'google_meet_last_error'        => '',
        ];
    }
}

if (! function_exists('gmeet_ensure_tables')) {
    function gmeet_ensure_tables(?PDO $conn = null): void
    {
        $conn = $conn ?: gmeet_pdo();

        $conn->exec("CREATE TABLE IF NOT EXISTS google_meet_meetings (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            title VARCHAR(255) NOT NULL,
            description TEXT NULL,
            client_user_id INT NULL,
            client_name VARCHAR(255) NULL,
            client_email VARCHAR(255) NULL,
            order_id INT NULL,
            meet_link VARCHAR(500) NULL,
            meeting_code VARCHAR(120) NULL,
            calendar_event_id VARCHAR(255) NULL,
            scheduled_start DATETIME NOT NULL,
            duration_minutes INT NOT NULL DEFAULT 30,
            timezone VARCHAR(100) NOT NULL DEFAULT 'Asia/Dhaka',
            status VARCHAR(30) NOT NULL DEFAULT 'scheduled',
            created_by INT NULL,
            started_at DATETIME NULL,
            ended_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_gmm_start (scheduled_start),
            KEY idx_gmm_client (client_user_id),
            KEY idx_gmm_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $cols = [
            'description'       => 'TEXT NULL',
            'client_user_id'    => 'INT NULL',
            'client_name'       => 'VARCHAR(255) NULL',
            'client_email'      => 'VARCHAR(255) NULL',
            'order_id'          => 'INT NULL',
            'meet_link'         => 'VARCHAR(500) NULL',
            'meeting_code'      => 'VARCHAR(120) NULL',
            'calendar_event_id' => 'VARCHAR(255) NULL',
            'duration_minutes'  => 'INT NOT NULL DEFAULT 30',
            'timezone'          => "VARCHAR(100) NOT NULL DEFAULT 'Asia/Dhaka'",
            'status'            => "VARCHAR(30) NOT NULL DEFAULT 'scheduled'",
            'created_by'        => 'INT NULL',
            'started_at'        => 'DATETIME NULL',
            'ended_at'          => 'DATETIME NULL',
        ];
        foreach ($cols as $col => $def) {
            if (! $conn->query("SHOW COLUMNS FROM google_meet_meetings LIKE '$col'")->fetch()) {
                $conn->exec("ALTER TABLE google_meet_meetings ADD COLUMN $col $def");
            }
        }

        // Seed default setting keys if missing (never overwrite existing values).
        // The redirect URI is derived dynamically from the current request, so it is
        // intentionally not persisted as a fixed database value.
        $ins = $conn->prepare("INSERT IGNORE INTO settings (setting_key, setting_value, setting_type, created_at) VALUES (?, ?, 'text', NOW())");
        foreach (gmeet_setting_defaults() as $key => $default) {
            if ($key === 'google_meet_redirect_uri') {
                continue;
            }
            $ins->execute([$key, $default]);
        }
    }
}

if (! function_exists('gmeet_get_settings')) {
    function gmeet_get_settings(?PDO $conn = null): array
    {
        $conn     = $conn ?: gmeet_pdo();
        $defaults = gmeet_setting_defaults();
        $keys     = array_keys($defaults);
        $in       = implode(',', array_fill(0, count($keys), '?'));

        $stmt = $conn->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ($in)");
        $stmt->execute($keys);

        $out = $defaults;
        foreach ($stmt->fetchAll() as $row) {
            $out[$row['setting_key']] = (string) ($row['setting_value'] ?? '');
        }

        // Keep the OAuth callback URL dynamic instead of reusing a stale localhost
        // value that may have been saved from another environment.
        $storedRedirect = trim((string) ($out['google_meet_redirect_uri'] ?? ''));
        if ($storedRedirect === '' || preg_match('#^https?://(?:localhost|127\.0\.0\.1)(?::\d+)?(?:/[^/]+)*/admin/pages/google_meet\.php\?oauth_callback=1$#i', $storedRedirect)) {
            $out['google_meet_redirect_uri'] = gmeet_default_redirect_uri();
        }

        return $out;
    }
}

if (! function_exists('gmeet_save_setting')) {
    function gmeet_save_setting(string $key, string $value, string $type = 'text', ?PDO $conn = null): void
    {
        $conn = $conn ?: gmeet_pdo();
        $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value, setting_type, created_at, updated_at)
            VALUES (?, ?, ?, NOW(), NOW())
            ON DUPLICATE KEY UPDATE setting_value = ?, updated_at = NOW()");
        $stmt->execute([$key, $value, $type, $value]);
    }
}

if (! function_exists('gmeet_is_configured')) {
    function gmeet_is_configured(array $settings): bool
    {
        return trim((string) ($settings['google_meet_client_id'] ?? '')) !== ''
            && trim((string) ($settings['google_meet_client_secret'] ?? '')) !== ''
            && trim((string) ($settings['google_meet_redirect_uri'] ?? '')) !== '';
    }
}

if (! function_exists('gmeet_is_connected')) {
    function gmeet_is_connected(array $settings): bool
    {
        return trim((string) ($settings['google_meet_refresh_token'] ?? '')) !== ''
            || trim((string) ($settings['google_meet_access_token'] ?? '')) !== '';
    }
}

if (! function_exists('gmeet_is_enabled')) {
    function gmeet_is_enabled(array $settings): bool
    {
        return (string) ($settings['google_meet_enabled'] ?? '0') === '1';
    }
}

if (! function_exists('gmeet_api_ready')) {
    function gmeet_api_ready(array $settings): bool
    {
        return gmeet_is_enabled($settings) && gmeet_is_configured($settings) && gmeet_is_connected($settings);
    }
}

if (! function_exists('gmeet_oauth_secret')) {
    function gmeet_oauth_secret(): string
    {
        $key = '';
        try {
            if (function_exists('env')) {
                $key = (string) env('encryption.key', '');
            }
            if ($key === '' && function_exists('config')) {
                $enc = config('Encryption');
                $key = (string) ($enc->key ?? '');
            }
        } catch (Throwable $e) {
            // ignore
        }
        if ($key === '') {
            $key = hash('sha256', (defined('DB_PASS') ? DB_PASS : '') . '|' . (defined('DB_NAME') ? DB_NAME : '') . '|nurlab-google-meet-oauth');
        }

        return $key;
    }
}

if (! function_exists('gmeet_oauth_state')) {
    function gmeet_oauth_state(): string
    {
        $payload = rtrim(strtr(base64_encode(json_encode([
            'ts' => time(),
            'n'  => bin2hex(random_bytes(8)),
        ])), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $payload, gmeet_oauth_secret());

        return $payload . '.' . $sig;
    }
}

if (! function_exists('gmeet_verify_oauth_state')) {
    function gmeet_verify_oauth_state(string $state): bool
    {
        $parts = explode('.', $state);
        if (count($parts) !== 2) {
            return false;
        }
        [$payload, $sig] = $parts;
        $expected        = hash_hmac('sha256', $payload, gmeet_oauth_secret());
        if (! hash_equals($expected, $sig)) {
            return false;
        }
        $json = base64_decode(strtr($payload, '-_', '+/'), true);
        $data = json_decode((string) $json, true);
        if (! is_array($data) || empty($data['ts'])) {
            return false;
        }
        if ((time() - (int) $data['ts']) > 1800) {
            return false;
        }

        return true;
    }
}

if (! function_exists('gmeet_oauth_url')) {
    function gmeet_oauth_url(array $settings): string
    {
        $redirect = trim((string) ($settings['google_meet_redirect_uri'] ?? ''));
        if ($redirect === '') {
            $redirect = gmeet_default_redirect_uri();
        }

        $params = [
            'client_id'              => trim((string) ($settings['google_meet_client_id'] ?? '')),
            'redirect_uri'           => $redirect,
            'response_type'          => 'code',
            'scope'                  => 'https://www.googleapis.com/auth/calendar.events https://www.googleapis.com/auth/userinfo.email',
            'access_type'            => 'offline',
            'include_granted_scopes' => 'true',
            'prompt'                 => 'consent',
            'state'                  => gmeet_oauth_state(),
        ];

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
    }
}

if (! function_exists('gmeet_http')) {
    function gmeet_http(string $url, array $opts = []): array
    {
        $ch = curl_init($url);
        $defaults = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT        => 45,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
        ];
        curl_setopt_array($ch, $opts + $defaults);
        $body  = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $code  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'ok'    => $errno === 0 && $code >= 200 && $code < 300,
            'code'  => $code,
            'body'  => (string) $body,
            'error' => $errno !== 0 ? $error : '',
        ];
    }
}

if (! function_exists('gmeet_exchange_code')) {
    function gmeet_exchange_code(string $code, array $settings, ?PDO $conn = null): array
    {
        $conn     = $conn ?: gmeet_pdo();
        $redirect = trim((string) ($settings['google_meet_redirect_uri'] ?? ''));
        if ($redirect === '') {
            $redirect = gmeet_default_redirect_uri();
        }

        $res = gmeet_http('https://oauth2.googleapis.com/token', [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'code'          => $code,
                'client_id'     => trim((string) ($settings['google_meet_client_id'] ?? '')),
                'client_secret' => trim((string) ($settings['google_meet_client_secret'] ?? '')),
                'redirect_uri'  => $redirect,
                'grant_type'    => 'authorization_code',
            ]),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
        ]);

        $data = json_decode($res['body'], true);
        if (! $res['ok'] || empty($data['access_token'])) {
            $msg = $data['error_description'] ?? ($data['error'] ?? ($res['error'] ?: ('HTTP ' . $res['code'])));
            gmeet_save_setting('google_meet_last_error', (string) $msg, 'text', $conn);

            return ['ok' => false, 'error' => 'Google authorization failed: ' . $msg];
        }

        $accessToken  = (string) $data['access_token'];
        $refreshToken = (string) ($data['refresh_token'] ?? '');
        $expiresAt    = time() + (int) ($data['expires_in'] ?? 3600);

        gmeet_save_setting('google_meet_access_token', $accessToken, 'text', $conn);
        gmeet_save_setting('google_meet_token_expires_at', (string) $expiresAt, 'text', $conn);
        if ($refreshToken !== '') {
            gmeet_save_setting('google_meet_refresh_token', $refreshToken, 'text', $conn);
        }
        gmeet_save_setting('google_meet_connected_at', date('Y-m-d H:i:s'), 'text', $conn);
        gmeet_save_setting('google_meet_last_error', '', 'text', $conn);

        $email = '';
        $info  = gmeet_http('https://www.googleapis.com/oauth2/v2/userinfo', [
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $accessToken],
        ]);
        if ($info['ok']) {
            $infoData = json_decode($info['body'], true);
            if (is_array($infoData) && ! empty($infoData['email'])) {
                $email = (string) $infoData['email'];
            }
        }
        if ($email !== '') {
            gmeet_save_setting('google_meet_account_email', $email, 'text', $conn);
        }

        return ['ok' => true, 'email' => $email];
    }
}

if (! function_exists('gmeet_refresh_access_token')) {
    /**
     * @throws Exception
     */
    function gmeet_refresh_access_token(array &$settings, ?PDO $conn = null): string
    {
        $conn    = $conn ?: gmeet_pdo();
        $access  = trim((string) ($settings['google_meet_access_token'] ?? ''));
        $expires = (int) ($settings['google_meet_token_expires_at'] ?? 0);

        if ($access !== '' && $expires > time() + 60) {
            return $access;
        }

        $refresh = trim((string) ($settings['google_meet_refresh_token'] ?? ''));
        if ($refresh === '') {
            throw new Exception('Google account is not connected. Open Settings → Google Meet and click "Connect Google Account".');
        }

        $res = gmeet_http('https://oauth2.googleapis.com/token', [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'client_id'     => trim((string) ($settings['google_meet_client_id'] ?? '')),
                'client_secret' => trim((string) ($settings['google_meet_client_secret'] ?? '')),
                'refresh_token' => $refresh,
                'grant_type'    => 'refresh_token',
            ]),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
        ]);

        $data = json_decode($res['body'], true);
        if (! $res['ok'] || empty($data['access_token'])) {
            $msg = $data['error_description'] ?? ($data['error'] ?? ($res['error'] ?: 'Failed to refresh Google access token.'));
            gmeet_save_setting('google_meet_last_error', (string) $msg, 'text', $conn);
            throw new Exception('Google token error: ' . $msg);
        }

        $settings['google_meet_access_token']     = (string) $data['access_token'];
        $settings['google_meet_token_expires_at'] = (string) (time() + (int) ($data['expires_in'] ?? 3600));
        gmeet_save_setting('google_meet_access_token', $settings['google_meet_access_token'], 'text', $conn);
        gmeet_save_setting('google_meet_token_expires_at', $settings['google_meet_token_expires_at'], 'text', $conn);

        return $settings['google_meet_access_token'];
    }
}

if (! function_exists('gmeet_api_request')) {
    /**
     * @throws Exception
     */
    function gmeet_api_request(string $method, string $url, ?array $body, array &$settings, ?PDO $conn = null): array
    {
        $token   = gmeet_refresh_access_token($settings, $conn);
        $headers = ['Authorization: Bearer ' . $token];
        $opts    = [
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_HTTPHEADER    => $headers,
        ];
        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
            $opts[CURLOPT_HTTPHEADER] = $headers;
            $opts[CURLOPT_POSTFIELDS] = json_encode($body);
        }

        $res  = gmeet_http($url, $opts);
        $data = json_decode($res['body'], true);
        if (! $res['ok']) {
            $msg = $data['error']['message'] ?? ($data['error_description'] ?? ($res['error'] ?: ('HTTP ' . $res['code'])));
            throw new Exception('Google API error: ' . $msg);
        }

        return is_array($data) ? $data : [];
    }
}

if (! function_exists('gmeet_calendar_id')) {
    function gmeet_calendar_id(array $settings): string
    {
        $id = trim((string) ($settings['google_meet_calendar_id'] ?? ''));

        return $id !== '' ? $id : 'primary';
    }
}

if (! function_exists('gmeet_create_calendar_event')) {
    function gmeet_create_calendar_event(array $meeting, array &$settings, ?PDO $conn = null): array
    {
        $tz = trim((string) ($meeting['timezone'] ?? '')) ?: (trim((string) ($settings['google_meet_timezone'] ?? '')) ?: 'Asia/Dhaka');
        try {
            $zone  = new DateTimeZone($tz);
            $start = new DateTime((string) $meeting['scheduled_start'], $zone);
            $end   = clone $start;
            $end->modify('+' . max(5, (int) ($meeting['duration_minutes'] ?? 30)) . ' minutes');
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => 'Invalid meeting date/time or timezone.'];
        }

        $calId = gmeet_calendar_id($settings);
        $url   = 'https://www.googleapis.com/calendar/v3/calendars/' . rawurlencode($calId) . '/events?conferenceDataVersion=1&sendUpdates=all';

        $payload = [
            'summary'        => (string) ($meeting['title'] ?? 'Live Meeting'),
            'description'    => (string) ($meeting['description'] ?? ''),
            'start'          => ['dateTime' => $start->format('Y-m-d\TH:i:s'), 'timeZone' => $tz],
            'end'            => ['dateTime' => $end->format('Y-m-d\TH:i:s'), 'timeZone' => $tz],
            'conferenceData' => [
                'createRequest' => [
                    'requestId'              => 'nurlab-meet-' . bin2hex(random_bytes(8)),
                    'conferenceSolutionKey'  => ['type' => 'hangoutMeet'],
                ],
            ],
        ];

        if (! empty($meeting['client_email']) && filter_var((string) $meeting['client_email'], FILTER_VALIDATE_EMAIL)) {
            $payload['attendees'] = [['email' => (string) $meeting['client_email']]];
        }

        try {
            $data = gmeet_api_request('POST', $url, $payload, $settings, $conn);
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }

        $link = (string) ($data['hangoutLink'] ?? '');
        $code = (string) ($data['conferenceData']['conferenceId'] ?? '');
        if ($link === '' && ! empty($data['conferenceData']['entryPoints']) && is_array($data['conferenceData']['entryPoints'])) {
            foreach ($data['conferenceData']['entryPoints'] as $ep) {
                if (($ep['entryPointType'] ?? '') === 'video' && ! empty($ep['uri'])) {
                    $link = (string) $ep['uri'];
                    break;
                }
            }
        }
        if ($link === '' && $code !== '') {
            $link = 'https://meet.google.com/' . $code;
        }
        if ($link === '') {
            return ['ok' => false, 'error' => 'Google Calendar did not return a Google Meet link.'];
        }

        return [
            'ok'                => true,
            'meet_link'         => $link,
            'meeting_code'      => $code,
            'calendar_event_id' => (string) ($data['id'] ?? ''),
        ];
    }
}

if (! function_exists('gmeet_update_calendar_event')) {
    function gmeet_update_calendar_event(string $eventId, array $meeting, array &$settings, ?PDO $conn = null): array
    {
        if ($eventId === '') {
            return ['ok' => false, 'error' => 'No Google Calendar event linked.'];
        }
        $tz = trim((string) ($meeting['timezone'] ?? '')) ?: (trim((string) ($settings['google_meet_timezone'] ?? '')) ?: 'Asia/Dhaka');
        try {
            $zone  = new DateTimeZone($tz);
            $start = new DateTime((string) $meeting['scheduled_start'], $zone);
            $end   = clone $start;
            $end->modify('+' . max(5, (int) ($meeting['duration_minutes'] ?? 30)) . ' minutes');
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => 'Invalid meeting date/time or timezone.'];
        }

        $calId = gmeet_calendar_id($settings);
        $url   = 'https://www.googleapis.com/calendar/v3/calendars/' . rawurlencode($calId) . '/events/' . rawurlencode($eventId) . '?sendUpdates=all';

        $payload = [
            'summary'     => (string) ($meeting['title'] ?? 'Live Meeting'),
            'description' => (string) ($meeting['description'] ?? ''),
            'start'       => ['dateTime' => $start->format('Y-m-d\TH:i:s'), 'timeZone' => $tz],
            'end'         => ['dateTime' => $end->format('Y-m-d\TH:i:s'), 'timeZone' => $tz],
            'attendees'   => (! empty($meeting['client_email']) && filter_var((string) $meeting['client_email'], FILTER_VALIDATE_EMAIL))
                ? [['email' => (string) $meeting['client_email']]]
                : [],
        ];

        try {
            gmeet_api_request('PATCH', $url, $payload, $settings, $conn);

            return ['ok' => true];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }
}

if (! function_exists('gmeet_delete_calendar_event')) {
    function gmeet_delete_calendar_event(string $eventId, array &$settings, ?PDO $conn = null): array
    {
        if ($eventId === '') {
            return ['ok' => true];
        }
        $calId = gmeet_calendar_id($settings);
        $url   = 'https://www.googleapis.com/calendar/v3/calendars/' . rawurlencode($calId) . '/events/' . rawurlencode($eventId);

        try {
            gmeet_api_request('DELETE', $url, null, $settings, $conn);

            return ['ok' => true];
        } catch (Throwable $e) {
            $msg = $e->getMessage();
            if (str_contains($msg, '410') || str_contains($msg, '404') || stripos($msg, 'not found') !== false || stripos($msg, 'deleted') !== false) {
                return ['ok' => true];
            }

            return ['ok' => false, 'error' => $msg];
        }
    }
}

if (! function_exists('gmeet_timezones')) {
    function gmeet_timezones(): array
    {
        return [
            'Asia/Dhaka'          => 'Asia/Dhaka (GMT+6)',
            'Asia/Kolkata'        => 'Asia/Kolkata (GMT+5:30)',
            'Asia/Karachi'        => 'Asia/Karachi (GMT+5)',
            'Asia/Dubai'          => 'Asia/Dubai (GMT+4)',
            'Asia/Singapore'      => 'Asia/Singapore (GMT+8)',
            'Asia/Tokyo'          => 'Asia/Tokyo (GMT+9)',
            'Europe/London'       => 'Europe/London',
            'Europe/Berlin'       => 'Europe/Berlin',
            'America/New_York'    => 'America/New_York',
            'America/Chicago'     => 'America/Chicago',
            'America/Los_Angeles' => 'America/Los_Angeles',
            'Australia/Sydney'    => 'Australia/Sydney',
            'UTC'                 => 'UTC',
        ];
    }
}

if (! function_exists('gmeet_parse_schedule')) {
    /**
     * Returns [DateTime start, DateTime end, DateTime now] in the meeting timezone.
     */
    function gmeet_parse_schedule(array $meeting): ?array
    {
        $tzName = trim((string) ($meeting['timezone'] ?? '')) ?: 'Asia/Dhaka';
        try {
            $tz = new DateTimeZone($tzName);
        } catch (Throwable $e) {
            $tz = new DateTimeZone('Asia/Dhaka');
        }
        $raw = trim((string) ($meeting['scheduled_start'] ?? ''));
        if ($raw === '') {
            return null;
        }
        try {
            $start = new DateTime($raw, $tz);
        } catch (Throwable $e) {
            return null;
        }
        $end = clone $start;
        $end->modify('+' . max(5, (int) ($meeting['duration_minutes'] ?? 30)) . ' minutes');

        return [$start, $end, new DateTime('now', $tz), $tz];
    }
}

if (! function_exists('gmeet_meeting_state')) {
    function gmeet_meeting_state(array $meeting): string
    {
        $status = strtolower(trim((string) ($meeting['status'] ?? 'scheduled')));
        if ($status === 'cancelled') {
            return 'cancelled';
        }
        if ($status === 'completed') {
            return 'completed';
        }

        $parsed = gmeet_parse_schedule($meeting);
        if ($parsed === null) {
            return $status === 'live' ? 'live' : 'scheduled';
        }
        [$start, $end, $now] = $parsed;

        if ($status === 'live') {
            return $now <= $end ? 'live' : 'ended';
        }
        if ($now < $start) {
            return 'scheduled';
        }
        if ($now <= $end) {
            return 'live';
        }

        return 'ended';
    }
}

if (! function_exists('gmeet_join_window')) {
    /**
     * Join opens 10 minutes before scheduled start and closes 15 minutes after end.
     */
    function gmeet_join_window(array $meeting): array
    {
        $parsed = gmeet_parse_schedule($meeting);
        if ($parsed === null) {
            return [
                'open'          => false,
                'start_ts'      => 0,
                'end_ts'        => 0,
                'early_open_ts' => 0,
                'late_close_ts' => 0,
                'now_ts'        => time(),
            ];
        }
        [$start, $end, $now] = $parsed;
        $startTs     = $start->getTimestamp();
        $endTs       = $end->getTimestamp();
        $nowTs       = $now->getTimestamp();
        $earlyOpenTs = $startTs - 600;
        $lateCloseTs = $endTs + 900;
        $state       = gmeet_meeting_state($meeting);
        $explicitLive = strtolower(trim((string) ($meeting['status'] ?? ''))) === 'live';
        $open        = ! in_array($state, ['cancelled', 'completed', 'ended'], true)
            && trim((string) ($meeting['meet_link'] ?? '')) !== ''
            && (($explicitLive && $state === 'live') || ($nowTs >= $earlyOpenTs && $nowTs <= $lateCloseTs));

        return [
            'open'          => $open,
            'start_ts'      => $startTs,
            'end_ts'        => $endTs,
            'early_open_ts' => $earlyOpenTs,
            'late_close_ts' => $lateCloseTs,
            'now_ts'        => $nowTs,
        ];
    }
}

if (! function_exists('gmeet_state_meta')) {
    function gmeet_state_meta(string $state): array
    {
        $map = [
            'scheduled' => ['label' => 'Upcoming', 'class' => 'scheduled'],
            'live'      => ['label' => 'Live Now', 'class' => 'live'],
            'ended'     => ['label' => 'Ended', 'class' => 'ended'],
            'completed' => ['label' => 'Completed', 'class' => 'completed'],
            'cancelled' => ['label' => 'Cancelled', 'class' => 'cancelled'],
        ];

        return $map[$state] ?? ['label' => ucfirst($state), 'class' => 'scheduled'];
    }
}

if (! function_exists('gmeet_clients')) {
    function gmeet_clients(?PDO $conn = null): array
    {
        $conn = $conn ?: gmeet_pdo();
        $stmt = $conn->query("SELECT id, username, full_name, email, role, status FROM users ORDER BY (role = 'admin') DESC, full_name ASC, username ASC");

        return $stmt->fetchAll();
    }
}

if (! function_exists('gmeet_orders')) {
    function gmeet_orders(?PDO $conn = null): array
    {
        $conn = $conn ?: gmeet_pdo();
        $stmt = $conn->query("SELECT id, service_name, project_title, customer_name, customer_email FROM service_orders ORDER BY id DESC LIMIT 200");

        return $stmt->fetchAll();
    }
}

if (! function_exists('gmeet_get_meeting')) {
    function gmeet_get_meeting(int $id, ?PDO $conn = null): ?array
    {
        $conn = $conn ?: gmeet_pdo();
        $stmt = $conn->prepare("SELECT * FROM google_meet_meetings WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }
}

if (! function_exists('gmeet_list_meetings')) {
    function gmeet_list_meetings(?PDO $conn = null, array $filters = []): array
    {
        $conn   = $conn ?: gmeet_pdo();
        $where  = [];
        $params = [];

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $where[]  = "(m.title LIKE ? OR m.description LIKE ? OR m.client_name LIKE ? OR m.client_email LIKE ? OR m.meet_link LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)";
            $like     = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $clientId = (int) ($filters['client_user_id'] ?? 0);
        if ($clientId > 0) {
            $where[]  = 'm.client_user_id = ?';
            $params[] = $clientId;
        }

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';
        $stmt     = $conn->prepare("SELECT m.*,
                u.username AS user_username, u.full_name AS user_full_name, u.email AS user_email,
                o.service_name AS order_service, o.project_title AS order_project
            FROM google_meet_meetings m
            LEFT JOIN users u ON u.id = m.client_user_id
            LEFT JOIN service_orders o ON o.id = m.order_id
            $whereSql
            ORDER BY m.scheduled_start DESC, m.id DESC");
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['_state'] = gmeet_meeting_state($row);
            $row['_join']  = gmeet_join_window($row);
        }
        unset($row);

        $stateFilter = strtolower(trim((string) ($filters['state'] ?? '')));
        if ($stateFilter !== '' && $stateFilter !== 'all') {
            $rows = array_values(array_filter($rows, static fn ($r) => $r['_state'] === $stateFilter));
        }

        $rank = ['live' => 0, 'scheduled' => 1, 'ended' => 2, 'completed' => 3, 'cancelled' => 4];
        usort($rows, static function ($a, $b) use ($rank) {
            $ra = $rank[$a['_state']] ?? 5;
            $rb = $rank[$b['_state']] ?? 5;
            if ($ra !== $rb) {
                return $ra <=> $rb;
            }
            if ($ra <= 1) {
                return strcmp((string) $a['scheduled_start'], (string) $b['scheduled_start']);
            }

            return strcmp((string) $b['scheduled_start'], (string) $a['scheduled_start']);
        });

        return $rows;
    }
}

if (! function_exists('gmeet_user_meetings')) {
    function gmeet_user_meetings(array $user, ?PDO $conn = null): array
    {
        $conn  = $conn ?: gmeet_pdo();
        $uid   = (int) ($user['id'] ?? 0);
        $email = trim((string) ($user['email'] ?? ''));

        $stmt = $conn->prepare("SELECT m.*,
                o.service_name AS order_service, o.project_title AS order_project
            FROM google_meet_meetings m
            LEFT JOIN service_orders o ON o.id = m.order_id
            WHERE m.client_user_id = ?
               OR (m.client_email <> '' AND m.client_email = ?)
               OR m.order_id IN (
                    SELECT id FROM service_orders
                    WHERE user_id = ? OR (customer_email <> '' AND customer_email = ?)
               )
            ORDER BY m.scheduled_start DESC, m.id DESC");
        $stmt->execute([$uid, $email, $uid, $email]);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['_state'] = gmeet_meeting_state($row);
            $row['_join']  = gmeet_join_window($row);
        }
        unset($row);

        $rank = ['live' => 0, 'scheduled' => 1, 'ended' => 2, 'completed' => 3, 'cancelled' => 4];
        usort($rows, static function ($a, $b) use ($rank) {
            $ra = $rank[$a['_state']] ?? 5;
            $rb = $rank[$b['_state']] ?? 5;
            if ($ra !== $rb) {
                return $ra <=> $rb;
            }
            if ($ra <= 1) {
                return strcmp((string) $a['scheduled_start'], (string) $b['scheduled_start']);
            }

            return strcmp((string) $b['scheduled_start'], (string) $a['scheduled_start']);
        });

        return $rows;
    }
}
