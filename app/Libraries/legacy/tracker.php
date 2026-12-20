<?php

/**
 * Mobile Tracker helpers: device registry, location history, remote command
 * queue, media uploads, events and the shared enrollment key.
 *
 * The Android app auto-registers with the baked-in enrollment key and then
 * authenticates every request with its per-device token (stored hashed).
 */

if (! function_exists('tracker_default_enroll_key')) {
    /**
     * Default enrollment key baked into the Android APK.
     * Keep this value in sync with TrackerConfig.ENROLL_KEY in the app.
     */
    function tracker_default_enroll_key(): string
    {
        return 'NURLAB-TRACKER-2026';
    }
}

if (! function_exists('tracker_pdo')) {
    function tracker_pdo(): PDO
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

if (! function_exists('tracker_ensure_tables')) {
    function tracker_ensure_tables(?PDO $conn = null): void
    {
        static $ensured = false;
        if ($ensured) {
            return;
        }
        $conn = $conn ?: tracker_pdo();

        try {
            $exists = $conn->query("SHOW TABLES LIKE 'tracker_devices'")->fetchColumn();
            if ($exists) {
                $conn->exec("CREATE TABLE IF NOT EXISTS tracker_snapshots (
                    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    device_id INT UNSIGNED NOT NULL,
                    kind VARCHAR(32) NOT NULL,
                    payload LONGTEXT DEFAULT NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    UNIQUE KEY uniq_tracker_snapshot_device_kind (device_id, kind),
                    CONSTRAINT fk_tracker_snapshot_device FOREIGN KEY (device_id) REFERENCES tracker_devices (id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                $ensured = true;
                return;
            }
        } catch (Throwable $e) {
            // Fall through and attempt creation.
        }

        $conn->exec("CREATE TABLE IF NOT EXISTS tracker_devices (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            device_uid VARCHAR(128) NOT NULL,
            name VARCHAR(120) DEFAULT NULL,
            model VARCHAR(120) DEFAULT NULL,
            manufacturer VARCHAR(120) DEFAULT NULL,
            android_version VARCHAR(32) DEFAULT NULL,
            sdk_int INT DEFAULT NULL,
            app_version VARCHAR(32) DEFAULT NULL,
            battery TINYINT UNSIGNED DEFAULT NULL,
            is_charging TINYINT(1) NOT NULL DEFAULT 0,
            is_device_owner TINYINT(1) NOT NULL DEFAULT 0,
            is_admin_active TINYINT(1) NOT NULL DEFAULT 0,
            online_status TINYINT(1) NOT NULL DEFAULT 0,
            last_seen_at DATETIME DEFAULT NULL,
            last_lat DECIMAL(10,7) DEFAULT NULL,
            last_lng DECIMAL(10,7) DEFAULT NULL,
            last_accuracy FLOAT DEFAULT NULL,
            last_location_at DATETIME DEFAULT NULL,
            device_token_hash VARCHAR(64) NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            notes TEXT DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_tracker_device_uid (device_uid),
            KEY idx_tracker_last_seen (last_seen_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $conn->exec("CREATE TABLE IF NOT EXISTS tracker_locations (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            device_id INT UNSIGNED NOT NULL,
            lat DECIMAL(10,7) NOT NULL,
            lng DECIMAL(10,7) NOT NULL,
            accuracy FLOAT DEFAULT NULL,
            altitude DOUBLE DEFAULT NULL,
            speed FLOAT DEFAULT NULL,
            bearing FLOAT DEFAULT NULL,
            provider VARCHAR(32) DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_tracker_loc_device_created (device_id, created_at),
            CONSTRAINT fk_tracker_loc_device FOREIGN KEY (device_id) REFERENCES tracker_devices (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $conn->exec("CREATE TABLE IF NOT EXISTS tracker_commands (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            device_id INT UNSIGNED NOT NULL,
            command VARCHAR(32) NOT NULL,
            params TEXT DEFAULT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            result TEXT DEFAULT NULL,
            created_by VARCHAR(120) DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            sent_at DATETIME DEFAULT NULL,
            completed_at DATETIME DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_tracker_cmd_device_status (device_id, status),
            CONSTRAINT fk_tracker_cmd_device FOREIGN KEY (device_id) REFERENCES tracker_devices (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $conn->exec("CREATE TABLE IF NOT EXISTS tracker_media (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            device_id INT UNSIGNED NOT NULL,
            command_id BIGINT UNSIGNED DEFAULT NULL,
            media_type VARCHAR(24) NOT NULL DEFAULT 'photo',
            file_path VARCHAR(255) NOT NULL,
            mime_type VARCHAR(100) DEFAULT NULL,
            file_size INT UNSIGNED DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_tracker_media_device_created (device_id, created_at),
            CONSTRAINT fk_tracker_media_device FOREIGN KEY (device_id) REFERENCES tracker_devices (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $conn->exec("CREATE TABLE IF NOT EXISTS tracker_events (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            device_id INT UNSIGNED DEFAULT NULL,
            event_type VARCHAR(50) NOT NULL,
            message TEXT DEFAULT NULL,
            ip_address VARCHAR(64) DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_tracker_event_device_created (device_id, created_at),
            CONSTRAINT fk_tracker_event_device FOREIGN KEY (device_id) REFERENCES tracker_devices (id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $conn->exec("CREATE TABLE IF NOT EXISTS tracker_snapshots (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            device_id INT UNSIGNED NOT NULL,
            kind VARCHAR(32) NOT NULL,
            payload LONGTEXT DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_tracker_snapshot_device_kind (device_id, kind),
            CONSTRAINT fk_tracker_snapshot_device FOREIGN KEY (device_id) REFERENCES tracker_devices (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $ensured = true;
    }
}

if (! function_exists('tracker_save_setting')) {
    function tracker_save_setting(PDO $conn, string $key, string $value): void
    {
        $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value, updated_at)
                                VALUES (?, ?, CURRENT_TIMESTAMP)
                                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = CURRENT_TIMESTAMP");
        $stmt->execute([$key, $value]);
    }
}

if (! function_exists('tracker_get_setting')) {
    function tracker_get_setting(PDO $conn, string $key, string $default = ''): string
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

if (! function_exists('tracker_enroll_key')) {
    function tracker_enroll_key(?PDO $conn = null): string
    {
        $conn = $conn ?: tracker_pdo();
        $key  = trim(tracker_get_setting($conn, 'tracker_enroll_key', ''));
        if ($key === '') {
            $key = tracker_default_enroll_key();
        }

        return $key;
    }
}

if (! function_exists('tracker_generate_enroll_key')) {
    function tracker_generate_enroll_key(PDO $conn): string
    {
        $key = 'NURLAB-' . strtoupper(bin2hex(random_bytes(6)));
        tracker_save_setting($conn, 'tracker_enroll_key', $key);

        return $key;
    }
}

if (! function_exists('tracker_online_window')) {
    function tracker_online_window(): int
    {
        return 90;
    }
}

if (! function_exists('tracker_command_catalog')) {
    function tracker_command_catalog(): array
    {
        return [
            'locate'            => ['label' => 'Locate Now',          'icon' => 'fa-location-crosshairs',    'danger' => false, 'confirm' => ''],
            'ring'              => ['label' => 'Ring Alarm',          'icon' => 'fa-bell',                   'danger' => false, 'confirm' => ''],
            'stop_ring'         => ['label' => 'Stop Ring',           'icon' => 'fa-bell-slash',             'danger' => false, 'confirm' => ''],
            'vibrate'           => ['label' => 'Vibrate',             'icon' => 'fa-mobile-screen',          'danger' => false, 'confirm' => ''],
            'camera_front'      => ['label' => 'Front Camera',        'icon' => 'fa-camera',                 'danger' => false, 'confirm' => ''],
            'camera_back'       => ['label' => 'Back Camera',         'icon' => 'fa-camera-retro',           'danger' => false, 'confirm' => ''],
            'screenshot'        => ['label' => 'Screenshot',          'icon' => 'fa-crop-simple',            'danger' => false, 'confirm' => ''],
            'live_screen_start' => ['label' => 'Start Live Screen',   'icon' => 'fa-tower-broadcast',        'danger' => false, 'confirm' => ''],
            'live_screen_stop'  => ['label' => 'Stop Live Screen',    'icon' => 'fa-stop',                   'danger' => false, 'confirm' => ''],
            'back'              => ['label' => 'Back Button',         'icon' => 'fa-arrow-left',             'danger' => false, 'confirm' => ''],
            'home'              => ['label' => 'Home Button',         'icon' => 'fa-house',                  'danger' => false, 'confirm' => ''],
            'recents'           => ['label' => 'Recent Apps',         'icon' => 'fa-layer-group',            'danger' => false, 'confirm' => ''],
            'gallery'           => ['label' => 'Fetch Gallery',       'icon' => 'fa-images',                 'danger' => false, 'confirm' => ''],
            'sms'               => ['label' => 'Read Messages',       'icon' => 'fa-comment-sms',            'danger' => false, 'confirm' => ''],
            'call_log'          => ['label' => 'Call Logs',           'icon' => 'fa-phone',                  'danger' => false, 'confirm' => ''],
            'apps'              => ['label' => 'Apps & Usage',        'icon' => 'fa-table-cells-large',      'danger' => false, 'confirm' => ''],
            'device_info'       => ['label' => 'Device Info',         'icon' => 'fa-circle-info',            'danger' => false, 'confirm' => ''],
            'refresh'           => ['label' => 'Refresh Now',         'icon' => 'fa-rotate',                 'danger' => false, 'confirm' => ''],
            'lock'              => ['label' => 'Lock Screen',         'icon' => 'fa-lock',                   'danger' => true,  'confirm' => 'Send LOCK command to this device? The screen will lock immediately.'],
            'uninstall'         => ['label' => 'Uninstall App',       'icon' => 'fa-trash-can',              'danger' => true,  'confirm' => 'Remove Device Care from this phone? Device Owner/Admin protection will be cleared and the system uninstall screen will appear on the phone.'],
            'wipe'              => ['label' => 'Factory Wipe',        'icon' => 'fa-triangle-exclamation',   'danger' => true,  'confirm' => 'WARNING: This will factory-reset the device and erase all data permanently. Continue?'],
            'tap'               => ['label' => 'Tap',                'icon' => 'fa-hand-pointer',           'danger' => false, 'confirm' => '', 'hidden' => true],
            'swipe'             => ['label' => 'Swipe',               'icon' => 'fa-arrows-up-down-left-right', 'danger' => false, 'confirm' => '', 'hidden' => true],
        ];
    }
}

if (! function_exists('tracker_command_label')) {
    function tracker_command_label(string $command): string
    {
        $catalog = tracker_command_catalog();

        return $catalog[$command]['label'] ?? ucwords(str_replace('_', ' ', $command));
    }
}

if (! function_exists('tracker_find_device_by_token')) {
    function tracker_find_device_by_token(PDO $conn, string $token): ?array
    {
        $token = trim($token);
        if ($token === '') {
            return null;
        }
        $hash = hash('sha256', $token);
        $stmt = $conn->prepare('SELECT * FROM tracker_devices WHERE device_token_hash = ? LIMIT 1');
        $stmt->execute([$hash]);
        $row = $stmt->fetch();

        return $row ?: null;
    }
}

if (! function_exists('tracker_is_online')) {
    function tracker_is_online(array $device): bool
    {
        if (empty($device['last_seen_at'])) {
            return false;
        }
        $ts = strtotime((string) $device['last_seen_at']);

        return $ts !== false && (time() - $ts) <= tracker_online_window();
    }
}

if (! function_exists('tracker_device_public')) {
    function tracker_device_public(array $d): array
    {
        return [
            'id'               => (int) $d['id'],
            'device_uid'       => (string) ($d['device_uid'] ?? ''),
            'name'             => (string) ($d['name'] ?? ''),
            'model'            => (string) ($d['model'] ?? ''),
            'manufacturer'     => (string) ($d['manufacturer'] ?? ''),
            'android_version'  => (string) ($d['android_version'] ?? ''),
            'sdk_int'          => isset($d['sdk_int']) ? (int) $d['sdk_int'] : null,
            'app_version'      => (string) ($d['app_version'] ?? ''),
            'battery'          => isset($d['battery']) && $d['battery'] !== null ? (int) $d['battery'] : null,
            'is_charging'      => ! empty($d['is_charging']),
            'is_device_owner'  => ! empty($d['is_device_owner']),
            'is_admin_active'  => ! empty($d['is_admin_active']),
            'online'           => tracker_is_online($d),
            'status'           => (string) ($d['status'] ?? 'active'),
            'notes'            => (string) ($d['notes'] ?? ''),
            'last_seen_at'     => $d['last_seen_at'] ?? null,
            'last_lat'         => isset($d['last_lat']) && $d['last_lat'] !== null ? (float) $d['last_lat'] : null,
            'last_lng'         => isset($d['last_lng']) && $d['last_lng'] !== null ? (float) $d['last_lng'] : null,
            'last_accuracy'    => isset($d['last_accuracy']) && $d['last_accuracy'] !== null ? (float) $d['last_accuracy'] : null,
            'last_location_at' => $d['last_location_at'] ?? null,
            'created_at'       => $d['created_at'] ?? null,
        ];
    }
}

if (! function_exists('tracker_log_event')) {
    function tracker_log_event(PDO $conn, ?int $deviceId, string $type, string $message = '', string $ip = ''): void
    {
        try {
            $stmt = $conn->prepare('INSERT INTO tracker_events (device_id, event_type, message, ip_address, created_at)
                                    VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)');
            $stmt->execute([$deviceId, $type, $message, $ip !== '' ? $ip : null]);
        } catch (Throwable $e) {
            // ignore logging failures
        }
    }
}

if (! function_exists('tracker_client_ip')) {
    function tracker_client_ip(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        if (! empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
            $ip = (string) $_SERVER['HTTP_CF_CONNECTING_IP'];
        } elseif (! empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $parts = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip    = trim($parts[0]);
        }

        return substr($ip, 0, 64);
    }
}

if (! function_exists('tracker_issue_command')) {
    function tracker_issue_command(PDO $conn, int $deviceId, string $command, array $params = [], string $createdBy = 'admin'): int
    {
        $catalog = tracker_command_catalog();
        if (! isset($catalog[$command])) {
            throw new InvalidArgumentException('Unsupported command: ' . $command);
        }

        $paramsJson = $params ? json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
        $stmt = $conn->prepare('INSERT INTO tracker_commands (device_id, command, params, status, created_by, created_at)
                                VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)');
        $stmt->execute([$deviceId, $command, $paramsJson, 'pending', mb_substr($createdBy, 0, 120)]);

        return (int) $conn->lastInsertId();
    }
}

if (! function_exists('tracker_poll_commands')) {
    function tracker_poll_commands(PDO $conn, int $deviceId, int $limit = 10): array
    {
        $stmt = $conn->prepare("SELECT id, command, params, created_at FROM tracker_commands
                                WHERE device_id = ? AND status = 'pending'
                                ORDER BY id ASC LIMIT " . max(1, min(50, $limit)));
        $stmt->execute([$deviceId]);
        $rows = $stmt->fetchAll();

        if (! $rows) {
            return [];
        }

        $ids = array_map(static fn ($r) => (int) $r['id'], $rows);
        $in  = implode(',', array_fill(0, count($ids), '?'));
        $upd = $conn->prepare("UPDATE tracker_commands SET status = 'sent', sent_at = CURRENT_TIMESTAMP
                               WHERE id IN ($in) AND status = 'pending'");
        $upd->execute($ids);

        $out = [];
        foreach ($rows as $row) {
            $params = null;
            if (! empty($row['params'])) {
                $decoded = json_decode((string) $row['params'], true);
                $params  = is_array($decoded) ? $decoded : null;
            }
            $out[] = [
                'id'         => (int) $row['id'],
                'command'    => (string) $row['command'],
                'params'     => $params ?: new stdClass(),
                'created_at' => (string) $row['created_at'],
            ];
        }

        return $out;
    }
}

if (! function_exists('tracker_complete_command')) {
    function tracker_complete_command(PDO $conn, int $deviceId, int $commandId, string $status, string $result = ''): bool
    {
        $status = in_array($status, ['completed', 'failed'], true) ? $status : 'completed';
        $stmt = $conn->prepare('UPDATE tracker_commands
                                SET status = ?, result = ?, completed_at = CURRENT_TIMESTAMP
                                WHERE id = ? AND device_id = ?');
        $stmt->execute([$status, mb_substr($result, 0, 60000), $commandId, $deviceId]);

        return $stmt->rowCount() > 0;
    }
}

if (! function_exists('tracker_media_url')) {
    function tracker_media_url(string $path): string
    {
        $path = ltrim($path, '/');
        $base = defined('SITE_URL') ? SITE_URL : rtrim((string) base_url(), '/');

        return $base . '/' . $path;
    }
}

if (! function_exists('tracker_save_snapshot')) {
    function tracker_save_snapshot(PDO $conn, int $deviceId, string $kind, string $payloadJson): bool
    {
        $stmt = $conn->prepare('INSERT INTO tracker_snapshots (device_id, kind, payload, created_at)
                                VALUES (?, ?, ?, CURRENT_TIMESTAMP)
                                ON DUPLICATE KEY UPDATE payload = VALUES(payload), created_at = CURRENT_TIMESTAMP');
        $stmt->execute([$deviceId, $kind, $payloadJson]);

        return true;
    }
}

if (! function_exists('tracker_get_snapshots')) {
    /**
     * Returns the latest snapshot for each kind, keyed by kind.
     */
    function tracker_get_snapshots(PDO $conn, int $deviceId): array
    {
        $out = [];
        try {
            $stmt = $conn->prepare('SELECT kind, payload, created_at FROM tracker_snapshots WHERE device_id = ? ORDER BY kind ASC');
            $stmt->execute([$deviceId]);
            foreach ($stmt->fetchAll() as $row) {
                $decoded = json_decode((string) ($row['payload'] ?? ''), true);
                $out[(string) $row['kind']] = [
                    'kind'       => (string) $row['kind'],
                    'data'       => is_array($decoded) ? $decoded : null,
                    'created_at' => (string) $row['created_at'],
                ];
            }
        } catch (Throwable $e) {
            // ignore
        }

        return $out;
    }
}

if (! function_exists('tracker_format_dt')) {
    function tracker_format_dt(?string $dt): string
    {
        if (! $dt) {
            return '—';
        }
        $ts = strtotime($dt);

        return $ts ? date('d M Y, h:i A', $ts) : (string) $dt;
    }
}

if (! function_exists('tracker_time_ago')) {
    function tracker_time_ago(?string $dt): string
    {
        if (! $dt) {
            return 'never';
        }
        $ts = strtotime($dt);
        if (! $ts) {
            return (string) $dt;
        }
        $diff = time() - $ts;
        if ($diff < 0) {
            $diff = 0;
        }
        if ($diff < 60) {
            return $diff . 's ago';
        }
        if ($diff < 3600) {
            return floor($diff / 60) . 'm ago';
        }
        if ($diff < 86400) {
            return floor($diff / 3600) . 'h ago';
        }

        return floor($diff / 86400) . 'd ago';
    }
}
