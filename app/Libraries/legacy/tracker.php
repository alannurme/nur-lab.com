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
        return 'DCARE-2026-K7M4X9';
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
                $conn->exec("CREATE TABLE IF NOT EXISTS tracker_schedules (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    device_id INT UNSIGNED NOT NULL,
                    label VARCHAR(120) NOT NULL,
                    action VARCHAR(32) NOT NULL DEFAULT 'lock',
                    days VARCHAR(32) NOT NULL DEFAULT '1,2,3,4,5,6,7',
                    start_time VARCHAR(5) NOT NULL DEFAULT '22:00',
                    end_time VARCHAR(5) NOT NULL DEFAULT '06:00',
                    enabled TINYINT(1) NOT NULL DEFAULT 1,
                    last_triggered_at DATETIME DEFAULT NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    KEY idx_tracker_sched_device (device_id),
                    CONSTRAINT fk_tracker_sched_device FOREIGN KEY (device_id) REFERENCES tracker_devices (id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                $conn->exec("CREATE TABLE IF NOT EXISTS tracker_sms_cmd_config (
                    device_id INT UNSIGNED NOT NULL,
                    enabled TINYINT(1) NOT NULL DEFAULT 0,
                    pin VARCHAR(32) NOT NULL DEFAULT '',
                    allowed_numbers TEXT DEFAULT NULL,
                    reply_sms TINYINT(1) NOT NULL DEFAULT 1,
                    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (device_id),
                    CONSTRAINT fk_tracker_smscmd_device FOREIGN KEY (device_id) REFERENCES tracker_devices (id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                $conn->exec("CREATE TABLE IF NOT EXISTS tracker_geofences (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    device_id INT UNSIGNED NOT NULL,
                    label VARCHAR(120) NOT NULL,
                    lat DECIMAL(10,7) NOT NULL,
                    lng DECIMAL(10,7) NOT NULL,
                    radius_m INT UNSIGNED NOT NULL DEFAULT 200,
                    zone_type VARCHAR(16) NOT NULL DEFAULT 'safe',
                    alert_on_enter TINYINT(1) NOT NULL DEFAULT 1,
                    alert_on_exit TINYINT(1) NOT NULL DEFAULT 1,
                    action VARCHAR(32) NOT NULL DEFAULT 'none',
                    enabled TINYINT(1) NOT NULL DEFAULT 1,
                    last_state VARCHAR(16) DEFAULT NULL,
                    last_triggered_at DATETIME DEFAULT NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    KEY idx_tracker_geo_device (device_id),
                    CONSTRAINT fk_tracker_geo_device FOREIGN KEY (device_id) REFERENCES tracker_devices (id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                $conn->exec("CREATE TABLE IF NOT EXISTS tracker_webrtc_signals (
                    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    device_id INT UNSIGNED NOT NULL,
                    role VARCHAR(16) NOT NULL DEFAULT 'admin',
                    signal_type VARCHAR(16) NOT NULL,
                    payload LONGTEXT DEFAULT NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    KEY idx_tracker_rtc_device_role (device_id, role, id),
                    CONSTRAINT fk_tracker_rtc_device FOREIGN KEY (device_id) REFERENCES tracker_devices (id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                try {
                    $col = $conn->query("SHOW COLUMNS FROM tracker_devices LIKE 'live_watch_until'")->fetch();
                    if (! $col) {
                        $conn->exec("ALTER TABLE tracker_devices ADD COLUMN live_watch_until DATETIME DEFAULT NULL");
                    }
                    $fcmCol = $conn->query("SHOW COLUMNS FROM tracker_devices LIKE 'fcm_token'")->fetch();
                    if (! $fcmCol) {
                        $conn->exec("ALTER TABLE tracker_devices ADD COLUMN fcm_token VARCHAR(255) DEFAULT NULL");
                    }
                } catch (Throwable $e) {
                    // ignore migration failures
                }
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
            live_watch_until DATETIME DEFAULT NULL,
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

        $conn->exec("CREATE TABLE IF NOT EXISTS tracker_schedules (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            device_id INT UNSIGNED NOT NULL,
            label VARCHAR(120) NOT NULL,
            action VARCHAR(32) NOT NULL DEFAULT 'lock',
            days VARCHAR(32) NOT NULL DEFAULT '1,2,3,4,5,6,7',
            start_time VARCHAR(5) NOT NULL DEFAULT '22:00',
            end_time VARCHAR(5) NOT NULL DEFAULT '06:00',
            enabled TINYINT(1) NOT NULL DEFAULT 1,
            last_triggered_at DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_tracker_sched_device (device_id),
            CONSTRAINT fk_tracker_sched_device FOREIGN KEY (device_id) REFERENCES tracker_devices (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $conn->exec("CREATE TABLE IF NOT EXISTS tracker_sms_cmd_config (
            device_id INT UNSIGNED NOT NULL,
            enabled TINYINT(1) NOT NULL DEFAULT 0,
            pin VARCHAR(32) NOT NULL DEFAULT '',
            allowed_numbers TEXT DEFAULT NULL,
            reply_sms TINYINT(1) NOT NULL DEFAULT 1,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (device_id),
            CONSTRAINT fk_tracker_smscmd_device FOREIGN KEY (device_id) REFERENCES tracker_devices (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $conn->exec("CREATE TABLE IF NOT EXISTS tracker_geofences (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            device_id INT UNSIGNED NOT NULL,
            label VARCHAR(120) NOT NULL,
            lat DECIMAL(10,7) NOT NULL,
            lng DECIMAL(10,7) NOT NULL,
            radius_m INT UNSIGNED NOT NULL DEFAULT 200,
            zone_type VARCHAR(16) NOT NULL DEFAULT 'safe',
            alert_on_enter TINYINT(1) NOT NULL DEFAULT 1,
            alert_on_exit TINYINT(1) NOT NULL DEFAULT 1,
            action VARCHAR(32) NOT NULL DEFAULT 'none',
            enabled TINYINT(1) NOT NULL DEFAULT 1,
            last_state VARCHAR(16) DEFAULT NULL,
            last_triggered_at DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_tracker_geo_device (device_id),
            CONSTRAINT fk_tracker_geo_device FOREIGN KEY (device_id) REFERENCES tracker_devices (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $conn->exec("CREATE TABLE IF NOT EXISTS tracker_webrtc_signals (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            device_id INT UNSIGNED NOT NULL,
            role VARCHAR(16) NOT NULL DEFAULT 'admin',
            signal_type VARCHAR(16) NOT NULL,
            payload LONGTEXT DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_tracker_rtc_device_role (device_id, role, id),
            CONSTRAINT fk_tracker_rtc_device FOREIGN KEY (device_id) REFERENCES tracker_devices (id) ON DELETE CASCADE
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
        if ($key === '' || $key === 'NURLAB-TRACKER-2026') {
            $key = tracker_default_enroll_key();
        }

        return $key;
    }
}

if (! function_exists('tracker_generate_enroll_key')) {
    function tracker_generate_enroll_key(PDO $conn): string
    {
        $key = 'DCARE-' . strtoupper(bin2hex(random_bytes(6)));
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

if (! function_exists('tracker_command_groups')) {
    /**
     * Sidebar menus (with sub-menus) shown in the Manage Device view.
     * Each item is either a real remote command (`command`) or a panel
     * action (`action`: tab / scroll / chat / info).
     */
    function tracker_command_groups(): array
    {
        return [
            'sms' => ['label' => 'SMS', 'icon' => 'fa-comment-sms', 'items' => [
                ['command' => 'sms', 'label' => 'Sync Messages Now', 'icon' => 'fa-rotate'],
                ['action' => 'tab', 'target' => 'sms', 'label' => 'View Messages', 'icon' => 'fa-eye'],
            ]],
            'mms' => ['label' => 'MMS', 'icon' => 'fa-comment-dots', 'items' => [
                ['command' => 'mms', 'label' => 'Sync MMS Now', 'icon' => 'fa-rotate'],
                ['action' => 'tab', 'target' => 'mms', 'label' => 'View MMS', 'icon' => 'fa-eye'],
            ]],
            'calls' => ['label' => 'Calls', 'icon' => 'fa-phone', 'items' => [
                ['command' => 'call_log', 'label' => 'Sync Call Logs Now', 'icon' => 'fa-rotate'],
                ['action' => 'tab', 'target' => 'call_log', 'label' => 'View Call Logs', 'icon' => 'fa-eye'],
            ]],
            'alert' => ['label' => 'Alert & Sound', 'icon' => 'fa-bell', 'items' => [
                ['command' => 'ring', 'label' => 'Ring Alarm', 'icon' => 'fa-bell'],
                ['command' => 'stop_ring', 'label' => 'Stop Ring', 'icon' => 'fa-bell-slash'],
                ['command' => 'vibrate', 'label' => 'Vibrate', 'icon' => 'fa-mobile-screen'],
            ]],
            'locations' => ['label' => 'Locations', 'icon' => 'fa-map-location-dot', 'items' => [
                ['command' => 'locate', 'label' => 'Locate Now', 'icon' => 'fa-location-crosshairs'],
                ['command' => 'refresh', 'label' => 'Refresh Now', 'icon' => 'fa-rotate'],
                ['action' => 'scroll', 'target' => 'trkMapCard', 'label' => 'Live Map', 'icon' => 'fa-map'],
                ['action' => 'scroll', 'target' => 'trkLocHistoryCard', 'label' => 'Location History', 'icon' => 'fa-clock-rotate-left'],
            ]],
            'pictures' => ['label' => 'Pictures & Videos', 'icon' => 'fa-images', 'items' => [
                ['command' => 'gallery', 'label' => 'Sync Full Gallery', 'icon' => 'fa-images'],
                ['command' => 'gallery_pause', 'label' => 'Pause Gallery Sync', 'icon' => 'fa-pause'],
                ['command' => 'gallery_resume', 'label' => 'Resume Gallery Sync', 'icon' => 'fa-play'],
                ['command' => 'camera_front', 'label' => 'Front Camera', 'icon' => 'fa-camera'],
                ['command' => 'camera_back', 'label' => 'Back Camera', 'icon' => 'fa-camera-retro'],
                ['action' => 'scroll', 'target' => 'trkMediaCard', 'label' => 'View Gallery', 'icon' => 'fa-eye'],
            ]],
            'apps' => ['label' => 'Apps', 'icon' => 'fa-table-cells-large', 'items' => [
                ['command' => 'apps', 'label' => 'Sync Apps & Usage', 'icon' => 'fa-rotate'],
                ['action' => 'tab', 'target' => 'apps', 'label' => 'View Apps & Usage', 'icon' => 'fa-eye'],
            ]],
            'calendar' => ['label' => 'Calendar', 'icon' => 'fa-calendar-days', 'items' => [
                ['command' => 'calendar', 'label' => 'Sync Calendar', 'icon' => 'fa-rotate'],
                ['action' => 'tab', 'target' => 'calendar', 'label' => 'View Calendar', 'icon' => 'fa-eye'],
            ]],
            'contacts' => ['label' => 'Contacts', 'icon' => 'fa-address-book', 'items' => [
                ['command' => 'contacts', 'label' => 'Sync Contacts', 'icon' => 'fa-rotate'],
                ['action' => 'tab', 'target' => 'contacts', 'label' => 'View Contacts', 'icon' => 'fa-eye'],
            ]],
            'site_web' => ['label' => 'Site Web', 'icon' => 'fa-globe', 'items' => [
                ['command' => 'site_web', 'label' => 'Sync Browser Now', 'icon' => 'fa-rotate'],
                ['action' => 'tab', 'target' => 'site_web', 'label' => 'View Browsing Activity', 'icon' => 'fa-eye'],
            ]],
            'clipboard' => ['label' => 'Clipboard', 'icon' => 'fa-clipboard', 'items' => [
                ['command' => 'clipboard', 'label' => 'Read Clipboard Now', 'icon' => 'fa-paste'],
            ]],
            'screenshot' => ['label' => 'Screenshot', 'icon' => 'fa-crop-simple', 'items' => [
                ['command' => 'screenshot', 'label' => 'Take Screenshot', 'icon' => 'fa-camera'],
                ['action' => 'scroll', 'target' => 'trkMediaCard', 'label' => 'View Screenshots', 'icon' => 'fa-eye'],
            ]],
            'im' => ['label' => 'Instant messaging', 'icon' => 'fa-comments', 'items' => [
                ['action' => 'chat', 'target' => 'facebook', 'label' => 'Facebook', 'icon' => 'fa-brands fa-facebook'],
                ['action' => 'chat', 'target' => 'whatsapp', 'label' => 'WhatsApp', 'icon' => 'fa-brands fa-whatsapp'],
                ['action' => 'chat', 'target' => 'messenger', 'label' => 'Messenger', 'icon' => 'fa-brands fa-facebook-messenger'],
                ['action' => 'chat', 'target' => 'hangouts', 'label' => 'Hangouts', 'icon' => 'fa-comment-dots'],
                ['action' => 'chat', 'target' => 'skype', 'label' => 'Skype', 'icon' => 'fa-brands fa-skype'],
                ['action' => 'chat', 'target' => 'line', 'label' => 'LINE', 'icon' => 'fa-comment'],
                ['action' => 'chat', 'target' => 'kik', 'label' => 'Kik', 'icon' => 'fa-comment'],
                ['action' => 'chat', 'target' => 'viber', 'label' => 'Viber', 'icon' => 'fa-brands fa-viber'],
                ['action' => 'chat', 'target' => 'tinder', 'label' => 'Tinder', 'icon' => 'fa-fire'],
                ['action' => 'chat', 'target' => 'snapchat', 'label' => 'Snapchat', 'icon' => 'fa-brands fa-snapchat'],
                ['action' => 'chat', 'target' => 'telegram', 'label' => 'Telegram', 'icon' => 'fa-brands fa-telegram'],
                ['action' => 'chat', 'target' => 'hike', 'label' => 'Hike', 'icon' => 'fa-comment'],
                ['action' => 'chat', 'target' => 'gmail', 'label' => 'Gmail', 'icon' => 'fa-envelope'],
                ['action' => 'chat', 'target' => 'twitter', 'label' => 'Twitter', 'icon' => 'fa-brands fa-twitter'],
                ['action' => 'chat', 'target' => 'instagram', 'label' => 'Instagram', 'icon' => 'fa-brands fa-instagram'],
                ['action' => 'chat', 'target' => 'imo', 'label' => 'imo', 'icon' => 'fa-comment'],
                ['action' => 'chat', 'target' => 'wechat', 'label' => 'WeChat', 'icon' => 'fa-brands fa-weixin'],
                ['action' => 'chat', 'target' => 'tango', 'label' => 'Tango', 'icon' => 'fa-comment'],
                ['action' => 'chat', 'target' => 'youtube', 'label' => 'YouTube', 'icon' => 'fa-brands fa-youtube'],
                ['action' => 'chat', 'target' => 'signal', 'label' => 'Signal', 'icon' => 'fa-comment'],
            ]],
            'remote' => ['label' => 'Remote control', 'icon' => 'fa-gamepad', 'items' => [
                ['command' => 'back', 'label' => 'Back', 'icon' => 'fa-arrow-left'],
                ['command' => 'home', 'label' => 'Home', 'icon' => 'fa-house'],
                ['command' => 'recents', 'label' => 'Recent Apps', 'icon' => 'fa-layer-group'],
                ['command' => 'lock', 'label' => 'Lock Screen', 'icon' => 'fa-lock', 'danger' => true, 'confirm' => 'Send LOCK command to this device? The screen will lock immediately.'],
                ['action' => 'scroll', 'target' => 'trkLiveCard', 'label' => 'Tap / Swipe (Live Screen)', 'icon' => 'fa-hand-pointer'],
            ]],
            'live' => ['label' => 'Live viewing', 'icon' => 'fa-tower-broadcast', 'items' => [
                ['action' => 'scroll', 'target' => 'trkLiveCard', 'label' => 'Live Screen (Auto)', 'icon' => 'fa-tower-broadcast'],
                ['action' => 'scroll', 'target' => 'trkWebRtcCard', 'label' => 'WebRTC Stream (Low-Latency)', 'icon' => 'fa-video'],
                ['command' => 'camera_front', 'label' => 'Front Camera', 'icon' => 'fa-camera'],
                ['command' => 'camera_back', 'label' => 'Back Camera', 'icon' => 'fa-camera-retro'],
                ['command' => 'screenshot', 'label' => 'Screenshot', 'icon' => 'fa-crop-simple'],
            ]],
            'files' => ['label' => 'File Manager', 'icon' => 'fa-folder-tree', 'items' => [
                ['action' => 'scroll', 'target' => 'trkFileManagerCard', 'label' => 'Open File Manager', 'icon' => 'fa-folder-tree'],
            ]],
            'device' => ['label' => 'Device Control', 'icon' => 'fa-shield-halved', 'items' => [
                ['command' => 'uninstall', 'label' => 'Uninstall App', 'icon' => 'fa-trash-can', 'danger' => true, 'confirm' => 'Remove Device Care from this phone? Device Owner/Admin protection will be cleared and the system uninstall screen will appear on the phone.'],
                ['command' => 'wipe', 'label' => 'Factory Wipe', 'icon' => 'fa-triangle-exclamation', 'danger' => true, 'confirm' => 'WARNING: This will factory-reset the device and erase all data permanently. Continue?'],
            ]],
            'schedule' => ['label' => 'Schedule restriction', 'icon' => 'fa-calendar-check', 'items' => [
                ['command' => 'lock', 'label' => 'Lock Screen Now', 'icon' => 'fa-lock', 'danger' => true, 'confirm' => 'Send LOCK command to this device? The screen will lock immediately.'],
                ['action' => 'scroll', 'target' => 'trkScheduleCard', 'label' => 'Manage Schedules', 'icon' => 'fa-clock'],
            ]],
            'sms_cmds' => ['label' => 'SMS Commands', 'icon' => 'fa-paper-plane', 'items' => [
                ['action' => 'scroll', 'target' => 'trkSmsCmdCard', 'label' => 'Configure SMS Commands', 'icon' => 'fa-sliders'],
                ['action' => 'scroll', 'target' => 'trkSmsCmdTest', 'label' => 'Run SMS Command', 'icon' => 'fa-play'],
            ]],
        ];
    }
}

if (! function_exists('tracker_command_catalog')) {
    function tracker_command_catalog(): array
    {
        return [
            'locate'            => ['label' => 'Locate Now',          'icon' => 'fa-location-crosshairs',    'danger' => false, 'confirm' => '', 'group' => 'locations'],
            'ring'              => ['label' => 'Ring Alarm',          'icon' => 'fa-bell',                   'danger' => false, 'confirm' => '', 'group' => 'alert'],
            'stop_ring'         => ['label' => 'Stop Ring',           'icon' => 'fa-bell-slash',             'danger' => false, 'confirm' => '', 'group' => 'alert'],
            'vibrate'           => ['label' => 'Vibrate',             'icon' => 'fa-mobile-screen',          'danger' => false, 'confirm' => '', 'group' => 'alert'],
            'lost_message'      => ['label' => 'Lost Mode Message',   'icon' => 'fa-message',                'danger' => false, 'confirm' => '', 'group' => 'alert'],
            'speak_tts'         => ['label' => 'Speak (TTS)',         'icon' => 'fa-volume-high',            'danger' => false, 'confirm' => '', 'group' => 'alert'],
            'record_audio'      => ['label' => 'Record Audio',        'icon' => 'fa-microphone',             'danger' => false, 'confirm' => '', 'group' => 'alert'],
            'camera_front'      => ['label' => 'Front Camera',        'icon' => 'fa-camera',                 'danger' => false, 'confirm' => '', 'group' => 'pictures'],
            'camera_back'       => ['label' => 'Back Camera',         'icon' => 'fa-camera-retro',           'danger' => false, 'confirm' => '', 'group' => 'pictures'],
            'screenshot'        => ['label' => 'Screenshot',          'icon' => 'fa-crop-simple',            'danger' => false, 'confirm' => '', 'group' => 'screenshot'],
            'live_screen_start' => ['label' => 'Start Live Screen',   'icon' => 'fa-tower-broadcast',        'danger' => false, 'confirm' => '', 'group' => 'live', 'hidden' => true],
            'live_screen_stop'  => ['label' => 'Stop Live Screen',    'icon' => 'fa-stop',                   'danger' => false, 'confirm' => '', 'group' => 'live', 'hidden' => true],
            'webrtc_start'      => ['label' => 'Start WebRTC Stream', 'icon' => 'fa-video',                  'danger' => false, 'confirm' => '', 'group' => 'live', 'hidden' => true],
            'webrtc_stop'       => ['label' => 'Stop WebRTC Stream',  'icon' => 'fa-video-slash',            'danger' => false, 'confirm' => '', 'group' => 'live', 'hidden' => true],
            'back'              => ['label' => 'Back Button',         'icon' => 'fa-arrow-left',             'danger' => false, 'confirm' => '', 'group' => 'remote'],
            'home'              => ['label' => 'Home Button',         'icon' => 'fa-house',                  'danger' => false, 'confirm' => '', 'group' => 'remote'],
            'recents'           => ['label' => 'Recent Apps',         'icon' => 'fa-layer-group',            'danger' => false, 'confirm' => '', 'group' => 'remote'],
            'gallery'           => ['label' => 'Sync Full Gallery',   'icon' => 'fa-images',                 'danger' => false, 'confirm' => '', 'group' => 'pictures'],
            'gallery_pause'     => ['label' => 'Pause Gallery Sync',  'icon' => 'fa-pause',                  'danger' => false, 'confirm' => '', 'group' => 'pictures'],
            'gallery_resume'    => ['label' => 'Resume Gallery Sync', 'icon' => 'fa-play',                   'danger' => false, 'confirm' => '', 'group' => 'pictures'],
            'sms'               => ['label' => 'Read Messages',       'icon' => 'fa-comment-sms',            'danger' => false, 'confirm' => '', 'group' => 'sms'],
            'mms'               => ['label' => 'Read MMS',            'icon' => 'fa-comment-dots',           'danger' => false, 'confirm' => '', 'group' => 'mms'],
            'call_log'          => ['label' => 'Call Logs',           'icon' => 'fa-phone',                  'danger' => false, 'confirm' => '', 'group' => 'calls'],
            'contacts'          => ['label' => 'Read Contacts',       'icon' => 'fa-address-book',           'danger' => false, 'confirm' => '', 'group' => 'contacts'],
            'calendar'          => ['label' => 'Read Calendar',       'icon' => 'fa-calendar-days',          'danger' => false, 'confirm' => '', 'group' => 'calendar'],
            'files'             => ['label' => 'List Files',          'icon' => 'fa-folder-open',            'danger' => false, 'confirm' => '', 'group' => 'files'],
            'file_download'     => ['label' => 'Download File',       'icon' => 'fa-download',               'danger' => false, 'confirm' => '', 'group' => 'files', 'hidden' => true],
            'file_delete'       => ['label' => 'Delete File',         'icon' => 'fa-trash',                  'danger' => true,  'confirm' => 'Delete this file from the device?', 'group' => 'files', 'hidden' => true],
            'fs_list'           => ['label' => 'Browse Folder',       'icon' => 'fa-folder-tree',            'danger' => false, 'confirm' => '', 'group' => 'files', 'hidden' => true],
            'fs_read'           => ['label' => 'Read File',           'icon' => 'fa-file-lines',             'danger' => false, 'confirm' => '', 'group' => 'files', 'hidden' => true],
            'fs_write'          => ['label' => 'Save File',           'icon' => 'fa-floppy-disk',            'danger' => false, 'confirm' => '', 'group' => 'files', 'hidden' => true],
            'fs_mkdir'          => ['label' => 'New Folder',          'icon' => 'fa-folder-plus',            'danger' => false, 'confirm' => '', 'group' => 'files', 'hidden' => true],
            'fs_rename'         => ['label' => 'Rename Item',         'icon' => 'fa-i-cursor',               'danger' => false, 'confirm' => '', 'group' => 'files', 'hidden' => true],
            'fs_delete'         => ['label' => 'Delete Item',         'icon' => 'fa-trash-can',              'danger' => true,  'confirm' => 'Delete this item from the device?', 'group' => 'files', 'hidden' => true],
            'site_web'          => ['label' => 'Browser Activity',    'icon' => 'fa-globe',                  'danger' => false, 'confirm' => '', 'group' => 'site_web'],
            'clipboard'         => ['label' => 'Read Clipboard',      'icon' => 'fa-clipboard',              'danger' => false, 'confirm' => '', 'group' => 'clipboard'],
            'apps'              => ['label' => 'Apps & Usage',        'icon' => 'fa-table-cells-large',      'danger' => false, 'confirm' => '', 'group' => 'apps'],
            'device_info'       => ['label' => 'Device Info',         'icon' => 'fa-circle-info',            'danger' => false, 'confirm' => '', 'group' => 'locations'],
            'refresh'           => ['label' => 'Refresh Now',         'icon' => 'fa-rotate',                 'danger' => false, 'confirm' => '', 'group' => 'locations'],
            'lock'              => ['label' => 'Lock Screen',         'icon' => 'fa-lock',                   'danger' => true,  'confirm' => 'Send LOCK command to this device? The screen will lock immediately.', 'group' => 'remote'],
            'uninstall'         => ['label' => 'Uninstall App',       'icon' => 'fa-trash-can',              'danger' => true,  'confirm' => 'Remove Device Care from this phone? Device Owner/Admin protection will be cleared and the system uninstall screen will appear on the phone.', 'group' => 'device'],
            'wipe'              => ['label' => 'Factory Wipe',        'icon' => 'fa-triangle-exclamation',   'danger' => true,  'confirm' => 'WARNING: This will factory-reset the device and erase all data permanently. Continue?', 'group' => 'device'],
            'tap'               => ['label' => 'Tap',                'icon' => 'fa-hand-pointer',           'danger' => false, 'confirm' => '', 'group' => 'live', 'hidden' => true],
            'swipe'             => ['label' => 'Swipe',               'icon' => 'fa-arrows-up-down-left-right', 'danger' => false, 'confirm' => '', 'group' => 'live', 'hidden' => true],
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

if (! function_exists('tracker_device_is_watched')) {
    function tracker_device_is_watched(array $device): bool
    {
        if (empty($device['live_watch_until'])) {
            return false;
        }
        $ts = strtotime((string) $device['live_watch_until']);

        return $ts !== false && $ts > time();
    }
}

if (! function_exists('tracker_set_device_watch')) {
    function tracker_set_device_watch(PDO $conn, int $deviceId, bool $active, int $seconds = 12): void
    {
        if ($active) {
            $stmt = $conn->prepare('UPDATE tracker_devices SET live_watch_until = DATE_ADD(NOW(), INTERVAL ? SECOND) WHERE id = ?');
            $stmt->execute([max(3, min(60, $seconds)), $deviceId]);
        } else {
            $stmt = $conn->prepare('UPDATE tracker_devices SET live_watch_until = NULL WHERE id = ?');
            $stmt->execute([$deviceId]);
        }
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
        $commandId = (int) $conn->lastInsertId();

        // Fire instant FCM HTTP v1 push command when Firebase is configured & device has an fcm_token.
        if (function_exists('tracker_fcm_send_command')) {
            try {
                tracker_fcm_send_command($conn, $deviceId, $commandId, $command);
            } catch (Throwable $e) {
                // never block command queueing on push errors
            }
        }

        return $commandId;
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

if (! function_exists('tracker_gallery_sync_paused')) {
    function tracker_gallery_sync_paused(PDO $conn, int $deviceId): bool
    {
        return tracker_get_setting($conn, 'tracker_gallery_paused_' . $deviceId, '0') === '1';
    }
}

if (! function_exists('tracker_set_gallery_sync_paused')) {
    function tracker_set_gallery_sync_paused(PDO $conn, int $deviceId, bool $paused): void
    {
        tracker_save_setting($conn, 'tracker_gallery_paused_' . $deviceId, $paused ? '1' : '0');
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

if (! function_exists('tracker_get_schedules')) {
    function tracker_get_schedules(PDO $conn, int $deviceId): array
    {
        try {
            $stmt = $conn->prepare('SELECT * FROM tracker_schedules WHERE device_id = ? ORDER BY id DESC');
            $stmt->execute([$deviceId]);

            return $stmt->fetchAll() ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (! function_exists('tracker_schedule_matches_now')) {
    function tracker_schedule_matches_now(array $sched, ?int $nowTs = null): bool
    {
        if (empty($sched['enabled'])) {
            return false;
        }
        $nowTs = $nowTs ?? time();
        $day   = (string) date('N', $nowTs); // 1 (Mon) .. 7 (Sun)
        $days  = array_filter(array_map('trim', explode(',', (string) ($sched['days'] ?? ''))));
        if (! in_array($day, $days, true)) {
            return false;
        }
        $cur   = date('H:i', $nowTs);
        $start = trim((string) ($sched['start_time'] ?? ''));
        $end   = trim((string) ($sched['end_time'] ?? ''));
        if (! preg_match('/^\d{2}:\d{2}$/', $start) || ! preg_match('/^\d{2}:\d{2}$/', $end)) {
            return false;
        }
        if ($start === $end) {
            return true;
        }
        if ($start < $end) {
            return $cur >= $start && $cur < $end;
        }

        // Overnight window (e.g. 22:00 - 06:00)
        return $cur >= $start || $cur < $end;
    }
}

if (! function_exists('tracker_evaluate_schedules')) {
    /**
     * Evaluate active restriction schedules for a device and queue commands
     * when a window is active (throttled to once per 10 minutes per rule).
     */
    function tracker_evaluate_schedules(PDO $conn, int $deviceId, ?int $nowTs = null): int
    {
        $nowTs    = $nowTs ?? time();
        $rules    = tracker_get_schedules($conn, $deviceId);
        $queued   = 0;
        $allowed  = ['lock', 'ring', 'vibrate'];
        foreach ($rules as $rule) {
            if (! tracker_schedule_matches_now($rule, $nowTs)) {
                continue;
            }
            $last = ! empty($rule['last_triggered_at']) ? strtotime((string) $rule['last_triggered_at']) : 0;
            if ($last && ($nowTs - $last) < 600) {
                continue;
            }
            $action = in_array((string) ($rule['action'] ?? 'lock'), $allowed, true) ? (string) $rule['action'] : 'lock';
            try {
                tracker_issue_command($conn, $deviceId, $action, ['schedule_id' => (int) $rule['id'], 'label' => (string) $rule['label']], 'schedule');
                $conn->prepare('UPDATE tracker_schedules SET last_triggered_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([(int) $rule['id']]);
                tracker_log_event($conn, $deviceId, 'schedule_triggered', 'Schedule "' . $rule['label'] . '" triggered: ' . strtoupper($action));
                $queued++;
            } catch (Throwable $e) {
                // ignore
            }
        }

        return $queued;
    }
}

if (! function_exists('tracker_get_sms_cmd_config')) {
    function tracker_get_sms_cmd_config(PDO $conn, int $deviceId): array
    {
        $defaults = [
            'device_id'       => $deviceId,
            'enabled'         => 0,
            'pin'             => '',
            'allowed_numbers' => '',
            'reply_sms'       => 1,
            'updated_at'      => null,
        ];
        try {
            $stmt = $conn->prepare('SELECT * FROM tracker_sms_cmd_config WHERE device_id = ? LIMIT 1');
            $stmt->execute([$deviceId]);
            $row = $stmt->fetch();
            if (is_array($row)) {
                return array_merge($defaults, $row);
            }
        } catch (Throwable $e) {
            // ignore
        }

        return $defaults;
    }
}

if (! function_exists('tracker_save_sms_cmd_config')) {
    function tracker_save_sms_cmd_config(PDO $conn, int $deviceId, array $cfg): void
    {
        $enabled = ! empty($cfg['enabled']) ? 1 : 0;
        $pin     = mb_substr(trim((string) ($cfg['pin'] ?? '')), 0, 32);
        $allowed = mb_substr(trim((string) ($cfg['allowed_numbers'] ?? '')), 0, 1000);
        $reply   = ! empty($cfg['reply_sms']) ? 1 : 0;

        $stmt = $conn->prepare('INSERT INTO tracker_sms_cmd_config (device_id, enabled, pin, allowed_numbers, reply_sms, updated_at)
                                VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
                                ON DUPLICATE KEY UPDATE enabled = VALUES(enabled), pin = VALUES(pin), allowed_numbers = VALUES(allowed_numbers), reply_sms = VALUES(reply_sms), updated_at = CURRENT_TIMESTAMP');
        $stmt->execute([$deviceId, $enabled, $pin, $allowed !== '' ? $allowed : null, $reply]);
    }
}

if (! function_exists('tracker_sms_cmd_map')) {
    function tracker_sms_cmd_map(): array
    {
        return [
            'LOCATE'  => 'locate',
            'LOCK'    => 'lock',
            'RING'    => 'ring',
            'STOP'    => 'stop_ring',
            'VIBRATE' => 'vibrate',
            'INFO'    => 'device_info',
            'REFRESH' => 'refresh',
        ];
    }
}

if (! function_exists('tracker_process_sms_command')) {
    /**
     * Parse and execute an SMS command formatted as "<CMD> <PIN>" (or "<PIN> <CMD>").
     *
     * @return array{ok:bool, command?:string, command_id?:int, message:string}
     */
    function tracker_process_sms_command(PDO $conn, int $deviceId, string $sender, string $body): array
    {
        $cfg = tracker_get_sms_cmd_config($conn, $deviceId);
        if (empty($cfg['enabled'])) {
            return ['ok' => false, 'message' => 'SMS commands are disabled for this device.'];
        }

        $senderNorm = preg_replace('/\D+/', '', $sender) ?? '';
        $allowedRaw = trim((string) ($cfg['allowed_numbers'] ?? ''));
        if ($allowedRaw !== '') {
            $allowed = array_filter(array_map(static fn ($n) => preg_replace('/\D+/', '', trim($n)) ?? '', preg_split('/[\s,;]+/', $allowedRaw) ?: []));
            $matched = false;
            foreach ($allowed as $a) {
                if ($a !== '' && ($senderNorm === $a || (strlen($senderNorm) >= 10 && strlen($a) >= 10 && substr($senderNorm, -10) === substr($a, -10)))) {
                    $matched = true;
                    break;
                }
            }
            if (! $matched) {
                return ['ok' => false, 'message' => 'Sender number is not in the allowed list.'];
            }
        }

        $tokens = preg_split('/\s+/', strtoupper(trim($body))) ?: [];
        if (count($tokens) < 1 || $tokens[0] === '') {
            return ['ok' => false, 'message' => 'SMS command text is empty.'];
        }

        $map = tracker_sms_cmd_map();
        $cmdKey = '';
        $givenPin = '';
        if (isset($map[$tokens[0]])) {
            $cmdKey = $tokens[0];
            $givenPin = (string) ($tokens[1] ?? '');
        } elseif (isset($tokens[1], $map[$tokens[1]])) {
            $givenPin = $tokens[0];
            $cmdKey = $tokens[1];
        } else {
            return ['ok' => false, 'message' => 'Unknown SMS command. Supported: ' . implode(', ', array_keys($map))];
        }

        $expectedPin = strtoupper(trim((string) ($cfg['pin'] ?? '')));
        if ($expectedPin !== '' && ! hash_equals($expectedPin, $givenPin)) {
            return ['ok' => false, 'message' => 'Invalid SMS command PIN.'];
        }

        $cmd   = $map[$cmdKey];
        $cmdId = tracker_issue_command($conn, $deviceId, $cmd, ['source' => 'sms', 'sender' => $sender], 'sms:' . ($sender ?: 'panel'));
        tracker_log_event($conn, $deviceId, 'sms_command', 'SMS command ' . $cmdKey . ' queued from ' . ($sender ?: 'panel'));

        return ['ok' => true, 'command' => $cmd, 'command_id' => $cmdId, 'message' => 'SMS command ' . $cmdKey . ' queued (#' . $cmdId . ').'];
    }
}

if (! function_exists('tracker_call_log_sync_interval')) {
    function tracker_call_log_sync_interval(PDO $conn, int $deviceId): int
    {
        $val = (int) tracker_get_setting($conn, 'tracker_call_sync_min_' . $deviceId, '0');
        $allowed = [0, 5, 15, 30, 60];

        return in_array($val, $allowed, true) ? $val : 0;
    }
}

if (! function_exists('tracker_save_call_log_sync_interval')) {
    function tracker_save_call_log_sync_interval(PDO $conn, int $deviceId, int $minutes): int
    {
        $allowed = [0, 5, 15, 30, 60];
        $minutes = in_array($minutes, $allowed, true) ? $minutes : 0;
        tracker_save_setting($conn, 'tracker_call_sync_min_' . $deviceId, (string) $minutes);

        return $minutes;
    }
}

if (! function_exists('tracker_maybe_auto_sync_calls')) {
    /**
     * Queue a `call_log` sync command when the configured per-device interval has elapsed.
     */
    function tracker_maybe_auto_sync_calls(PDO $conn, int $deviceId, ?int $nowTs = null): bool
    {
        $mins = tracker_call_log_sync_interval($conn, $deviceId);
        if ($mins <= 0) {
            return false;
        }
        $nowTs = $nowTs ?? time();
        $last  = (int) tracker_get_setting($conn, 'tracker_call_sync_last_' . $deviceId, '0');
        if ($last > 0 && ($nowTs - $last) < ($mins * 60)) {
            return false;
        }
        try {
            tracker_issue_command($conn, $deviceId, 'call_log', ['auto' => true, 'interval_min' => $mins], 'auto-sync');
            tracker_save_setting($conn, 'tracker_call_sync_last_' . $deviceId, (string) $nowTs);

            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (! function_exists('tracker_call_log_summary')) {
    function tracker_call_log_summary(?array $snap): array
    {
        $items = is_array($snap['data']['items'] ?? null) ? $snap['data']['items'] : [];
        $out   = ['total' => count($items), 'incoming' => 0, 'outgoing' => 0, 'missed' => 0, 'duration_sec' => 0];
        foreach ($items as $it) {
            $type = strtolower((string) ($it['type'] ?? ''));
            if (isset($out[$type])) {
                $out[$type]++;
            }
            $out['duration_sec'] += max(0, (int) ($it['duration'] ?? 0));
        }

        return $out;
    }
}

if (! function_exists('tracker_haversine_meters')) {
    function tracker_haversine_meters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) * sin($dLng / 2);
        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));

        return $earthRadius * $c;
    }
}

if (! function_exists('tracker_get_geofences')) {
    function tracker_get_geofences(PDO $conn, int $deviceId): array
    {
        try {
            $stmt = $conn->prepare('SELECT * FROM tracker_geofences WHERE device_id = ? ORDER BY id DESC');
            $stmt->execute([$deviceId]);

            return $stmt->fetchAll();
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (! function_exists('tracker_evaluate_geofences')) {
    function tracker_evaluate_geofences(PDO $conn, int $deviceId, float $lat, float $lng): array
    {
        $triggered = [];
        $zones = tracker_get_geofences($conn, $deviceId);
        if (! $zones) {
            return $triggered;
        }

        foreach ($zones as $z) {
            if (empty($z['enabled'])) {
                continue;
            }
            $gid = (int) $z['id'];
            $radius = max(25, (int) ($z['radius_m'] ?? 200));
            $dist = tracker_haversine_meters($lat, $lng, (float) $z['lat'], (float) $z['lng']);
            $newState = $dist <= $radius ? 'inside' : 'outside';
            $prevState = isset($z['last_state']) && $z['last_state'] !== '' ? (string) $z['last_state'] : null;

            if ($prevState === null) {
                $conn->prepare('UPDATE tracker_geofences SET last_state = ? WHERE id = ?')
                    ->execute([$newState, $gid]);
                continue;
            }

            if ($prevState === $newState) {
                continue;
            }

            $isEnter = ($newState === 'inside');
            $shouldAlert = $isEnter ? ! empty($z['alert_on_enter']) : ! empty($z['alert_on_exit']);

            $conn->prepare('UPDATE tracker_geofences SET last_state = ?, last_triggered_at = IF(?, CURRENT_TIMESTAMP, last_triggered_at) WHERE id = ?')
                ->execute([$newState, $shouldAlert ? 1 : 0, $gid]);

            if (! $shouldAlert) {
                continue;
            }

            $label = (string) ($z['label'] ?? 'Zone');
            $zoneType = strtolower((string) ($z['zone_type'] ?? 'safe'));
            $distStr = round($dist) . 'm';
            $eventType = $isEnter ? 'geofence_enter' : 'geofence_exit';
            $msg = sprintf(
                'Geofence %s: %s (%s zone, %s from center)',
                $isEnter ? 'ENTERED' : 'EXITED',
                $label,
                strtoupper($zoneType),
                $distStr
            );

            tracker_log_event($conn, $deviceId, $eventType, $msg);

            $action = strtolower((string) ($z['action'] ?? 'none'));
            $queuedCmd = null;
            if (in_array($action, ['lock', 'ring', 'vibrate'], true)) {
                try {
                    $queuedCmd = tracker_issue_command($conn, $deviceId, $action, ['geofence_id' => $gid, 'geofence_event' => $eventType], 'geofence');
                    tracker_log_event($conn, $deviceId, 'command_queued', $action . ' triggered by geofence "' . $label . '"');
                } catch (Throwable $e) {
                    // ignore command queueing errors during location ingestion
                }
            }

            $triggered[] = [
                'id'         => $gid,
                'label'      => $label,
                'event'      => $eventType,
                'distance_m' => round($dist),
                'command_id' => $queuedCmd,
            ];
        }

        return $triggered;
    }
}

if (! function_exists('tracker_get_app_rules')) {
    function tracker_get_app_rules(PDO $conn, int $deviceId): array
    {
        $raw = tracker_get_setting($conn, 'tracker_app_rules_' . $deviceId, '');
        $decoded = $raw !== '' ? json_decode($raw, true) : null;
        if (! is_array($decoded)) {
            return [
                'enabled'             => false,
                'blocked_packages'    => [],
                'daily_limit_minutes' => 0,
                'limit_action'        => 'home',
            ];
        }
        $pkgs = [];
        foreach ((array) ($decoded['blocked_packages'] ?? []) as $p) {
            $p = strtolower(trim((string) $p));
            if ($p !== '' && preg_match('/^[a-z0-9_.]+$/', $p)) {
                $pkgs[$p] = $p;
            }
        }
        $act = strtolower((string) ($decoded['limit_action'] ?? 'home'));

        return [
            'enabled'             => ! empty($decoded['enabled']),
            'blocked_packages'    => array_values($pkgs),
            'daily_limit_minutes' => max(0, min(1440, (int) ($decoded['daily_limit_minutes'] ?? 0))),
            'limit_action'        => in_array($act, ['home', 'lock'], true) ? $act : 'home',
        ];
    }
}

if (! function_exists('tracker_save_app_rules')) {
    function tracker_save_app_rules(PDO $conn, int $deviceId, array $rules): array
    {
        $pkgs = [];
        $rawList = $rules['blocked_packages'] ?? [];
        if (is_string($rawList)) {
            $rawList = preg_split('/[\s,;]+/', $rawList) ?: [];
        }
        foreach ((array) $rawList as $p) {
            $p = strtolower(trim((string) $p));
            if ($p !== '' && preg_match('/^[a-z0-9_.]+$/', $p)) {
                $pkgs[$p] = $p;
            }
        }
        $act = strtolower((string) ($rules['limit_action'] ?? 'home'));
        $clean = [
            'enabled'             => ! empty($rules['enabled']),
            'blocked_packages'    => array_values($pkgs),
            'daily_limit_minutes' => max(0, min(1440, (int) ($rules['daily_limit_minutes'] ?? 0))),
            'limit_action'        => in_array($act, ['home', 'lock'], true) ? $act : 'home',
        ];
        tracker_save_setting($conn, 'tracker_app_rules_' . $deviceId, json_encode($clean));

        return $clean;
    }
}

if (! function_exists('tracker_get_alert_config')) {
    function tracker_get_alert_config(PDO $conn, int $deviceId): array
    {
        $raw = tracker_get_setting($conn, 'tracker_alert_cfg_' . $deviceId, '');
        $decoded = $raw !== '' ? json_decode($raw, true) : null;
        if (! is_array($decoded)) {
            return [
                'sim_alert_enabled' => true,
                'keywords'          => [],
            ];
        }
        $kws = [];
        foreach ((array) ($decoded['keywords'] ?? []) as $kw) {
            $kw = mb_strtolower(trim((string) $kw));
            if ($kw !== '') {
                $kws[$kw] = $kw;
            }
        }

        return [
            'sim_alert_enabled' => ! array_key_exists('sim_alert_enabled', $decoded) || ! empty($decoded['sim_alert_enabled']),
            'keywords'          => array_values($kws),
        ];
    }
}

if (! function_exists('tracker_save_alert_config')) {
    function tracker_save_alert_config(PDO $conn, int $deviceId, array $cfg): array
    {
        $rawKws = $cfg['keywords'] ?? [];
        if (is_string($rawKws)) {
            $rawKws = preg_split('/[\r\n,;]+/', $rawKws) ?: [];
        }
        $kws = [];
        foreach ((array) $rawKws as $kw) {
            $kw = mb_strtolower(trim((string) $kw));
            if ($kw !== '' && mb_strlen($kw) <= 80) {
                $kws[$kw] = $kw;
            }
        }
        $clean = [
            'sim_alert_enabled' => ! empty($cfg['sim_alert_enabled']),
            'keywords'          => array_values($kws),
        ];
        tracker_save_setting($conn, 'tracker_alert_cfg_' . $deviceId, json_encode($clean, JSON_UNESCAPED_UNICODE));

        return $clean;
    }
}

if (! function_exists('tracker_check_sim_change')) {
    function tracker_check_sim_change(PDO $conn, int $deviceId, string $simInfo): bool
    {
        $simInfo = trim(mb_substr($simInfo, 0, 120));
        if ($simInfo === '') {
            return false;
        }
        $prev = tracker_get_setting($conn, 'tracker_last_sim_' . $deviceId, '');
        if ($prev === '') {
            tracker_save_setting($conn, 'tracker_last_sim_' . $deviceId, $simInfo);

            return false;
        }
        if ($prev === $simInfo) {
            return false;
        }
        tracker_save_setting($conn, 'tracker_last_sim_' . $deviceId, $simInfo);
        $cfg = tracker_get_alert_config($conn, $deviceId);
        if (! empty($cfg['sim_alert_enabled'])) {
            tracker_log_event($conn, $deviceId, 'sim_changed', 'SIM changed from "' . $prev . '" to "' . $simInfo . '"');

            return true;
        }

        return false;
    }
}

if (! function_exists('tracker_check_keyword_alerts')) {
    function tracker_check_keyword_alerts(PDO $conn, int $deviceId, string $kind, string $jsonText): int
    {
        if (! in_array($kind, ['sms', 'notifications', 'chat_screen', 'site_web', 'clipboard'], true)) {
            return 0;
        }
        $cfg = tracker_get_alert_config($conn, $deviceId);
        $keywords = $cfg['keywords'] ?? [];
        if (! $keywords) {
            return 0;
        }
        $haystack = mb_strtolower($jsonText);
        $matched = [];
        foreach ($keywords as $kw) {
            if ($kw !== '' && mb_strpos($haystack, $kw) !== false) {
                $matched[] = $kw;
            }
        }
        if (! $matched) {
            return 0;
        }
        $hash = sha1($kind . '|' . implode(',', $matched) . '|' . mb_substr($jsonText, 0, 1024));
        $lastKey = 'tracker_last_kw_hash_' . $deviceId . '_' . $kind;
        if (tracker_get_setting($conn, $lastKey, '') === $hash) {
            return 0;
        }
        tracker_save_setting($conn, $lastKey, $hash);
        tracker_log_event($conn, $deviceId, 'keyword_alert', 'Keyword match in ' . $kind . ': ' . implode(', ', $matched));

        return count($matched);
    }
}

if (! function_exists('tracker_push_webrtc_signal')) {
    function tracker_push_webrtc_signal(PDO $conn, int $deviceId, string $role, string $type, $payload): int
    {
        $role = $role === 'device' ? 'device' : 'admin';
        $type = strtolower(trim($type));
        if (! in_array($type, ['offer', 'answer', 'ice', 'stop'], true)) {
            return 0;
        }
        // Keep only recent signaling rows to prevent table growth.
        try {
            if ($role === 'admin' && $type === 'offer') {
                // Fresh offer starts a clean signaling session so stale offers/ICE are never replayed.
                $conn->prepare('DELETE FROM tracker_webrtc_signals WHERE device_id = ?')
                    ->execute([$deviceId]);
            } else {
                $conn->prepare('DELETE FROM tracker_webrtc_signals WHERE device_id = ? AND created_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE)')
                    ->execute([$deviceId]);
            }
        } catch (Throwable $e) {
            // ignore cleanup errors
        }
        $encoded = is_string($payload) ? $payload : json_encode($payload);
        $stmt = $conn->prepare('INSERT INTO tracker_webrtc_signals (device_id, role, signal_type, payload, created_at) VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)');
        $stmt->execute([$deviceId, $role, $type, $encoded]);
        $sigId = (int) $conn->lastInsertId();

        // Optional: mirror WebRTC signal to Firebase Realtime Database for ultra-low-latency signaling.
        if ($sigId > 0 && function_exists('tracker_rtdb_put')) {
            try {
                $fbCfg = tracker_get_firebase_config($conn);
                if (! empty($fbCfg['enabled']) && ! empty($fbCfg['database_url'])) {
                    if ($role === 'admin' && $type === 'offer') {
                        tracker_rtdb_put($conn, 'webrtc/' . $deviceId, [
                            'admin'  => [(string) $sigId => ['id' => $sigId, 'role' => $role, 'signal_type' => $type, 'payload' => json_decode($encoded, true) ?? $payload, 'ts' => time()]],
                            'device' => new stdClass(),
                        ]);
                    } else {
                        tracker_rtdb_put($conn, 'webrtc/' . $deviceId . '/' . $role . '/' . $sigId, [
                            'id'          => $sigId,
                            'role'        => $role,
                            'signal_type' => $type,
                            'payload'     => json_decode($encoded, true) ?? $payload,
                            'ts'          => time(),
                        ]);
                    }
                }
            } catch (Throwable $e) {
                // never block SQL signaling
            }
        }

        return $sigId;
    }
}

if (! function_exists('tracker_fetch_webrtc_signals')) {
    function tracker_fetch_webrtc_signals(PDO $conn, int $deviceId, string $fromRole, int $afterId = 0): array
    {
        $fromRole = $fromRole === 'device' ? 'device' : 'admin';
        $stmt = $conn->prepare('SELECT id, role, signal_type, payload, created_at
                                FROM tracker_webrtc_signals
                                WHERE device_id = ? AND role = ? AND id > ?
                                ORDER BY id ASC LIMIT 50');
        $stmt->execute([$deviceId, $fromRole, $afterId]);
        $rows = [];
        foreach ($stmt->fetchAll() as $r) {
            $decoded = json_decode((string) ($r['payload'] ?? ''), true);
            $rows[] = [
                'id'          => (int) $r['id'],
                'role'        => (string) $r['role'],
                'signal_type' => (string) $r['signal_type'],
                'payload'     => $decoded !== null ? $decoded : (string) ($r['payload'] ?? ''),
                'created_at'  => (string) $r['created_at'],
            ];
        }

        return $rows;
    }
}

if (! function_exists('tracker_get_telemetry')) {
    function tracker_get_telemetry(PDO $conn, int $deviceId): array
    {
        $raw = tracker_get_setting($conn, 'tracker_telemetry_' . $deviceId, '');
        $decoded = $raw !== '' ? json_decode($raw, true) : null;

        return is_array($decoded) ? $decoded : [];
    }
}

if (! function_exists('tracker_record_telemetry')) {
    function tracker_record_telemetry(PDO $conn, int $deviceId, array $sample): void
    {
        $history = tracker_get_telemetry($conn, $deviceId);
        $now = time();
        $last = $history ? $history[count($history) - 1] : null;

        $battery = isset($sample['battery']) && $sample['battery'] !== null ? max(0, min(100, (int) $sample['battery'])) : ($last['battery'] ?? null);
        $charging = ! empty($sample['is_charging']);
        $network = mb_substr(trim((string) ($sample['network_type'] ?? ($last['network'] ?? 'Unknown'))), 0, 32);
        $ip = mb_substr(trim((string) ($sample['ip'] ?? '')), 0, 64);
        $freeMb = isset($sample['storage_free_mb']) ? max(0, (int) $sample['storage_free_mb']) : (int) ($last['storage_free_mb'] ?? 0);
        $totalMb = isset($sample['storage_total_mb']) ? max(0, (int) $sample['storage_total_mb']) : (int) ($last['storage_total_mb'] ?? 0);
        $usedPct = $totalMb > 0 ? round((($totalMb - $freeMb) / $totalMb) * 100, 1) : null;

        if ($last) {
            if ($network !== '' && $network !== 'Unknown' && ! empty($last['network']) && $last['network'] !== 'Unknown' && $last['network'] !== $network) {
                tracker_log_event($conn, $deviceId, 'network_changed', 'Network changed: ' . $last['network'] . ' → ' . $network . ($ip ? ' (IP ' . $ip . ')' : ''));
            }
            if ($ip !== '' && ! empty($last['ip']) && $last['ip'] !== $ip) {
                tracker_log_event($conn, $deviceId, 'ip_changed', 'IP changed: ' . $last['ip'] . ' → ' . $ip);
            }
            if ($battery !== null && $battery <= 20 && ! $charging && (int) ($last['battery'] ?? 100) > 20) {
                tracker_log_event($conn, $deviceId, 'low_battery', 'Low battery warning: ' . $battery . '%');
            }
            $changed = ($last['battery'] ?? null) !== $battery
                || ($last['network'] ?? '') !== $network
                || ($last['ip'] ?? '') !== $ip;
            if (! $changed && ($now - (int) ($last['ts'] ?? 0)) < 60) {
                return;
            }
        }

        $history[] = [
            'ts'               => $now,
            'at'               => date('c', $now),
            'battery'          => $battery,
            'charging'         => $charging,
            'network'          => $network,
            'ip'               => $ip,
            'storage_free_mb'  => $freeMb,
            'storage_total_mb' => $totalMb,
            'storage_used_pct' => $usedPct,
        ];
        if (count($history) > 48) {
            $history = array_slice($history, -48);
        }
        tracker_save_setting($conn, 'tracker_telemetry_' . $deviceId, json_encode($history));
    }
}

/* ==================== Firebase (FCM HTTP v1 + Realtime Database) ==================== */

if (! function_exists('tracker_firebase_sa_path')) {
    function tracker_firebase_sa_path(): string
    {
        $base = defined('WRITEPATH') ? rtrim(WRITEPATH, '/\\') : (dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'writable');
        return $base . DIRECTORY_SEPARATOR . 'firebase-service-account.json';
    }
}

if (! function_exists('tracker_read_firebase_sa')) {
    function tracker_read_firebase_sa(PDO $conn): ?array
    {
        $raw = '';
        $path = tracker_firebase_sa_path();
        if (is_file($path) && is_readable($path)) {
            $raw = (string) @file_get_contents($path);
        }
        if ($raw === '') {
            $raw = tracker_get_setting($conn, 'tracker_firebase_sa_json', '');
        }
        if ($raw === '') {
            return null;
        }
        $sa = json_decode($raw, true);
        if (! is_array($sa) || empty($sa['client_email']) || empty($sa['private_key'])) {
            return null;
        }

        return $sa;
    }
}

if (! function_exists('tracker_get_firebase_config')) {
    function tracker_get_firebase_config(PDO $conn): array
    {
        $raw = tracker_get_setting($conn, 'tracker_firebase_config', '');
        $cfg = $raw !== '' ? json_decode($raw, true) : [];
        if (! is_array($cfg)) {
            $cfg = [];
        }
        $sa = tracker_read_firebase_sa($conn);

        return [
            'enabled'             => ! empty($cfg['enabled']),
            'project_id'          => (string) ($cfg['project_id'] ?? ($sa['project_id'] ?? 'nur-device-care')),
            'database_url'        => rtrim((string) ($cfg['database_url'] ?? 'https://nur-device-care-default-rtdb.asia-southeast1.firebasedatabase.app'), '/'),
            'has_service_account' => $sa !== null,
            'client_email'        => $sa ? (string) $sa['client_email'] : '',
            'sa_path'             => tracker_firebase_sa_path(),
        ];
    }
}

if (! function_exists('tracker_save_firebase_config')) {
    function tracker_save_firebase_config(PDO $conn, array $input, string $saJsonRaw = ''): array
    {
        $projectId   = preg_replace('/[^a-z0-9\-]/i', '', trim((string) ($input['project_id'] ?? 'nur-device-care')));
        $databaseUrl = rtrim(trim((string) ($input['database_url'] ?? '')), '/');
        if ($databaseUrl !== '' && ! preg_match('#^https://[a-z0-9\-\.]+$#i', $databaseUrl)) {
            return ['ok' => false, 'message' => 'Realtime Database URL must start with https:// and contain no path.'];
        }

        $saJsonRaw = trim($saJsonRaw);
        if ($saJsonRaw !== '') {
            $sa = json_decode($saJsonRaw, true);
            if (! is_array($sa) || empty($sa['client_email']) || empty($sa['private_key']) || empty($sa['project_id'])) {
                return ['ok' => false, 'message' => 'Invalid Service Account JSON (must include project_id, client_email, and private_key).'];
            }
            if ($projectId === '') {
                $projectId = (string) $sa['project_id'];
            }
            $path = tracker_firebase_sa_path();
            $dir  = dirname($path);
            if (! is_dir($dir)) {
                @mkdir($dir, 0750, true);
            }
            @file_put_contents($path, $saJsonRaw);
            @chmod($path, 0600);
            tracker_save_setting($conn, 'tracker_firebase_sa_json', $saJsonRaw);
            // Invalidate cached OAuth token when service account changes.
            tracker_save_setting($conn, 'tracker_firebase_token_cache', '');
        }

        $save = [
            'enabled'      => ! empty($input['enabled']),
            'project_id'   => $projectId ?: 'nur-device-care',
            'database_url' => $databaseUrl,
        ];
        tracker_save_setting($conn, 'tracker_firebase_config', json_encode($save));

        return ['ok' => true, 'message' => 'Firebase configuration saved successfully.'];
    }
}

if (! function_exists('tracker_clear_firebase_sa')) {
    function tracker_clear_firebase_sa(PDO $conn): void
    {
        $path = tracker_firebase_sa_path();
        if (is_file($path)) {
            @unlink($path);
        }
        tracker_save_setting($conn, 'tracker_firebase_sa_json', '');
        tracker_save_setting($conn, 'tracker_firebase_token_cache', '');
    }
}

if (! function_exists('tracker_b64url')) {
    function tracker_b64url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}

if (! function_exists('tracker_firebase_access_token')) {
    function tracker_firebase_access_token(PDO $conn): ?string
    {
        $cacheRaw = tracker_get_setting($conn, 'tracker_firebase_token_cache', '');
        if ($cacheRaw !== '') {
            $cache = json_decode($cacheRaw, true);
            if (is_array($cache) && ! empty($cache['token']) && (int) ($cache['exp'] ?? 0) > time() + 60) {
                return (string) $cache['token'];
            }
        }

        $sa = tracker_read_firebase_sa($conn);
        if (! $sa || ! function_exists('openssl_sign') || ! function_exists('curl_init')) {
            return null;
        }

        $now    = time();
        $header = tracker_b64url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = tracker_b64url(json_encode([
            'iss'   => $sa['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging https://www.googleapis.com/auth/firebase.database https://www.googleapis.com/auth/drive https://www.googleapis.com/auth/userinfo.email',
            'aud'   => 'https://oauth2.googleapis.com/token',
            'iat'   => $now,
            'exp'   => $now + 3600,
        ]));
        $sigInput = $header . '.' . $claims;
        $sig      = '';
        if (! @openssl_sign($sigInput, $sig, (string) $sa['private_key'], OPENSSL_ALGO_SHA256)) {
            return null;
        }
        $jwt = $sigInput . '.' . tracker_b64url($sig);

        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_POSTFIELDS     => http_build_query([
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion'  => $jwt,
            ]),
        ]);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code !== 200 || ! $resp) {
            return null;
        }
        $json = json_decode((string) $resp, true);
        if (! is_array($json) || empty($json['access_token'])) {
            return null;
        }
        $token = (string) $json['access_token'];
        $exp   = $now + max(300, (int) ($json['expires_in'] ?? 3600) - 60);
        tracker_save_setting($conn, 'tracker_firebase_token_cache', json_encode(['token' => $token, 'exp' => $exp]));

        return $token;
    }
}

if (! function_exists('tracker_fcm_send_command')) {
    function tracker_fcm_send_command(PDO $conn, int $deviceId, int $commandId, string $command): bool
    {
        $cfg = tracker_get_firebase_config($conn);
        if (empty($cfg['enabled']) || empty($cfg['has_service_account']) || empty($cfg['project_id'])) {
            return false;
        }
        $stmt = $conn->prepare('SELECT fcm_token FROM tracker_devices WHERE id = ? LIMIT 1');
        $stmt->execute([$deviceId]);
        $fcmToken = trim((string) ($stmt->fetchColumn() ?: ''));
        if ($fcmToken === '') {
            return false;
        }
        $accessToken = tracker_firebase_access_token($conn);
        if (! $accessToken) {
            return false;
        }

        $url = 'https://fcm.googleapis.com/v1/projects/' . rawurlencode($cfg['project_id']) . '/messages:send';
        $payload = [
            'message' => [
                'token'   => $fcmToken,
                'android' => ['priority' => 'HIGH'],
                'data'    => [
                    'type'       => 'cmd',
                    'command_id' => (string) $commandId,
                    'command'    => (string) $command,
                ],
            ],
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 4,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS     => json_encode($payload),
        ]);
        curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $code >= 200 && $code < 300;
    }
}

if (! function_exists('tracker_rtdb_put')) {
    function tracker_rtdb_put(PDO $conn, string $path, $data): bool
    {
        $cfg = tracker_get_firebase_config($conn);
        if (empty($cfg['enabled']) || empty($cfg['database_url']) || empty($cfg['has_service_account'])) {
            return false;
        }
        $accessToken = tracker_firebase_access_token($conn);
        if (! $accessToken) {
            return false;
        }
        $cleanPath = trim($path, '/');
        $url = $cfg['database_url'] . '/' . $cleanPath . '.json?access_token=' . rawurlencode($accessToken);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => 'PUT',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 3,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($data),
        ]);
        curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $code >= 200 && $code < 300;
    }
}

/* ==================== Google Drive (direct phone → Drive uploads) ==================== */

if (! function_exists('tracker_get_drive_config')) {
    function tracker_get_drive_config(PDO $conn): array
    {
        $raw = tracker_get_setting($conn, 'tracker_drive_config', '');
        $cfg = $raw !== '' ? json_decode($raw, true) : [];
        if (! is_array($cfg)) {
            $cfg = [];
        }
        $sa = tracker_read_firebase_sa($conn);

        return [
            'enabled'     => ! empty($cfg['enabled']),
            'folder_id'   => trim((string) ($cfg['folder_id'] ?? '')),
            'folder_name' => trim((string) ($cfg['folder_name'] ?? '')),
            'account'     => trim((string) ($cfg['account'] ?? '')),
            'has_key'     => $sa !== null,
            'client_email' => $sa ? (string) $sa['client_email'] : '',
            'updated_at'  => trim((string) ($cfg['updated_at'] ?? '')),
        ];
    }
}

if (! function_exists('tracker_drive_extract_folder_id')) {
    function tracker_drive_extract_folder_id(string $input): string
    {
        $input = trim($input);
        if ($input === '') {
            return '';
        }
        if (preg_match('#/folders/([A-Za-z0-9_\-]{10,})#', $input, $m)) {
            return $m[1];
        }
        if (preg_match('#[?&]id=([A-Za-z0-9_\-]{10,})#', $input, $m)) {
            return $m[1];
        }
        if (preg_match('/^[A-Za-z0-9_\-]{10,}$/', $input)) {
            return $input;
        }

        return '';
    }
}

if (! function_exists('tracker_save_drive_config')) {
    function tracker_save_drive_config(PDO $conn, array $input): array
    {
        $folderId = tracker_drive_extract_folder_id((string) ($input['folder_id'] ?? ''));
        $enabled  = ! empty($input['enabled']);
        if ($enabled && $folderId === '') {
            return ['ok' => false, 'message' => 'Enter a valid Google Drive folder link or folder ID before enabling Drive uploads.'];
        }

        $cfg = [
            'enabled'     => $enabled,
            'folder_id'   => $folderId,
            'folder_name' => trim((string) ($input['folder_name'] ?? '')),
            'account'     => trim((string) ($input['account'] ?? '')),
            'updated_at'  => date('Y-m-d H:i:s'),
        ];
        tracker_save_setting($conn, 'tracker_drive_config', json_encode($cfg));

        return ['ok' => true, 'message' => $enabled
            ? 'Google Drive connected. The tracker app will upload media straight to folder ' . $folderId . '.'
            : 'Google Drive settings saved (uploads disabled).'];
    }
}

if (! function_exists('tracker_drive_request')) {
    function tracker_drive_request(PDO $conn, string $method, string $url, array $headers = [], ?string $body = null, int $timeout = 20): array
    {
        $token = tracker_firebase_access_token($conn);
        if (! $token) {
            return ['ok' => false, 'code' => 0, 'body' => '', 'error' => 'No valid Google service account token. Save the service account key first.'];
        }
        $hdrs = array_merge(['Authorization: Bearer ' . $token], $headers);

        $ch = curl_init($url);
        $opts = [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_HTTPHEADER     => $hdrs,
        ];
        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = $body;
        }
        curl_setopt_array($ch, $opts);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        return [
            'ok'    => $code >= 200 && $code < 300,
            'code'  => $code,
            'body'  => (string) $resp,
            'error' => $err,
        ];
    }
}

if (! function_exists('tracker_firebase_test')) {
    function tracker_firebase_test(PDO $conn): array
    {
        $cfg = tracker_get_firebase_config($conn);
        if (! $cfg['has_service_account']) {
            return ['ok' => false, 'message' => 'No service account key saved. Upload the JSON in Setup first.'];
        }
        $token = tracker_firebase_access_token($conn);
        if (! $token) {
            return ['ok' => false, 'message' => 'Google rejected the service account key — check that the key is active and the system clock is correct.'];
        }

        $lines = ['Service account: ' . $cfg['client_email'], 'OAuth token: OK'];

        // Realtime Database check.
        if ($cfg['database_url'] !== '') {
            $ch = curl_init($cfg['database_url'] . '/.json?shallow=true&access_token=' . rawurlencode($token));
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8]);
            $resp = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code === 200) {
                $lines[] = 'Realtime Database: OK (' . $cfg['database_url'] . ')';
            } else {
                $json = json_decode((string) $resp, true);
                $msg  = is_array($json) && isset($json['error']) ? (string) $json['error'] : ('HTTP ' . $code);
                $lines[] = 'Realtime Database: FAILED — ' . $msg;
            }
        } else {
            $lines[] = 'Realtime Database: not configured (no URL).';
        }

        // FCM check — list devices with a token.
        $stmt = $conn->query("SELECT COUNT(*) FROM tracker_devices WHERE fcm_token IS NOT NULL AND fcm_token <> ''");
        $withToken = (int) ($stmt ? $stmt->fetchColumn() : 0);
        $lines[] = 'FCM: service ready, ' . $withToken . ' device(s) with push token';

        $ok = strpos(implode("\n", $lines), 'FAILED') === false;

        return ['ok' => $ok, 'message' => implode("\n", $lines)];
    }
}

if (! function_exists('tracker_drive_upload_file')) {
    /**
     * Uploads a local file to the configured Drive folder using the service
     * account (multipart upload, Drive v3). Returns the Drive file metadata.
     */
    function tracker_drive_upload_file(PDO $conn, string $absPath, string $name, string $mime): array
    {
        $cfg = tracker_get_drive_config($conn);
        if (! $cfg['enabled'] || ! $cfg['has_key'] || $cfg['folder_id'] === '') {
            return ['ok' => false, 'message' => 'Google Drive is not configured.'];
        }
        if (! is_file($absPath) || ! is_readable($absPath)) {
            return ['ok' => false, 'message' => 'Local file not readable.'];
        }
        $token = tracker_firebase_access_token($conn);
        if (! $token) {
            return ['ok' => false, 'message' => 'No valid Google token.'];
        }

        $boundary = '----scope' . bin2hex(random_bytes(12));
        $meta = json_encode(['name' => $name, 'parents' => [$cfg['folder_id']]]);
        $body  = "--{$boundary}\r\nContent-Type: application/json; charset=UTF-8\r\n\r\n{$meta}\r\n";
        $body .= "--{$boundary}\r\nContent-Type: {$mime}\r\n\r\n";
        $body .= (string) file_get_contents($absPath);
        $body .= "\r\n--{$boundary}--\r\n";

        $url = 'https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart'
            . '&fields=' . rawurlencode('id,name,size,mimeType,webViewLink,webContentLink,thumbnailLink')
            . '&supportsAllDrives=true';

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 120,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $token,
                'Content-Type: multipart/related; boundary=' . $boundary,
            ],
            CURLOPT_POSTFIELDS     => $body,
        ]);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code < 200 || $code >= 300) {
            $json = json_decode((string) $resp, true);
            $msg  = is_array($json) && isset($json['error']['message']) ? (string) $json['error']['message'] : ('HTTP ' . $code);

            return ['ok' => false, 'message' => 'Drive upload failed: ' . $msg];
        }
        $json = json_decode((string) $resp, true);
        if (! is_array($json) || empty($json['id'])) {
            return ['ok' => false, 'message' => 'Drive upload returned no file ID.'];
        }

        return ['ok' => true, 'message' => 'Uploaded to Google Drive.', 'file' => $json];
    }
}

if (! function_exists('tracker_drive_token_endpoint')) {
    /**
     * Handles POST /api/tracker/drive-token — gives the phone a short-lived
     * token so it can upload media straight to Drive.
     */
    function tracker_drive_token_endpoint(PDO $conn, array $device): array
    {
        $cfg = tracker_get_drive_config($conn);
        if (! $cfg['enabled'] || ! $cfg['has_key'] || $cfg['folder_id'] === '') {
            return ['success' => false, 'drive_enabled' => false, 'message' => 'Google Drive is not configured on the server.'];
        }
        $t = tracker_drive_short_lived_token($conn);
        if ($t === null) {
            return ['success' => false, 'drive_enabled' => false, 'message' => 'Unable to issue a Drive token.'];
        }

        return [
            'success'       => true,
            'drive_enabled' => true,
            'access_token'  => $t['access_token'],
            'expires_at'    => $t['expires_at'],
            'folder_id'     => $t['folder_id'],
            'upload_url'    => $t['upload_url'],
            'device_id'     => (int) ($device['id'] ?? 0),
        ];
    }
}

if (! function_exists('tracker_drive_test')) {
    function tracker_drive_test(PDO $conn): array
    {
        $cfg = tracker_get_drive_config($conn);
        if (! $cfg['has_key']) {
            return ['ok' => false, 'message' => 'No Google service account key saved. Add it in the Firebase settings first.'];
        }
        if ($cfg['folder_id'] === '') {
            return ['ok' => false, 'message' => 'No Drive folder ID saved.'];
        }

        $url = 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($cfg['folder_id'])
            . '?fields=id,name,mimeType,webViewLink&supportsAllDrives=true';
        $res = tracker_drive_request($conn, 'GET', $url, [], null, 10);
        if (! $res['ok']) {
            $json = json_decode($res['body'], true);
            $msg  = is_array($json) && isset($json['error']['message']) ? (string) $json['error']['message'] : ('HTTP ' . $res['code'] . ' ' . $res['error']);

            return ['ok' => false, 'message' => 'Drive check failed: ' . $msg . ' — share the folder with ' . $cfg['client_email'] . ' as Editor.'];
        }
        $json = json_decode($res['body'], true);
        if (! is_array($json) || ($json['mimeType'] ?? '') !== 'application/vnd.google-apps.folder') {
            return ['ok' => false, 'message' => 'That Drive ID is not a folder.'];
        }

        return [
            'ok'      => true,
            'message' => 'Drive connected: folder "' . (string) ($json['name'] ?? '') . '" is reachable.',
            'folder'  => $json,
        ];
    }
}

if (! function_exists('tracker_drive_short_lived_token')) {
    /**
     * Issues a short-lived access token (1 hour) that the Android app uses to
     * upload files straight to Google Drive — no Google sign-in on the phone.
     */
    function tracker_drive_short_lived_token(PDO $conn): ?array
    {
        $cfg = tracker_get_drive_config($conn);
        if (! $cfg['enabled'] || ! $cfg['has_key'] || $cfg['folder_id'] === '') {
            return null;
        }
        $token = tracker_firebase_access_token($conn);
        if (! $token) {
            return null;
        }
        $cacheRaw = tracker_get_setting($conn, 'tracker_firebase_token_cache', '');
        $cache    = $cacheRaw !== '' ? json_decode($cacheRaw, true) : null;
        $expires  = is_array($cache) && ! empty($cache['exp']) ? (int) $cache['exp'] : (time() + 3300);

        return [
            'access_token' => $token,
            'expires_at'   => $expires,
            'folder_id'    => $cfg['folder_id'],
            'upload_url'   => 'https://www.googleapis.com/upload/drive/v3/files',
        ];
    }
}

if (! function_exists('tracker_drive_list')) {
    function tracker_drive_list(PDO $conn, int $limit = 60): array
    {
        $cfg = tracker_get_drive_config($conn);
        if (! $cfg['has_key'] || $cfg['folder_id'] === '') {
            return ['ok' => false, 'message' => 'Google Drive is not configured.', 'files' => []];
        }
        $q   = "'" . $cfg['folder_id'] . "' in parents and trashed = false";
        $url = 'https://www.googleapis.com/drive/v3/files?q=' . rawurlencode($q)
            . '&fields=' . rawurlencode('files(id,name,mimeType,size,createdTime,thumbnailLink,webViewLink,webContentLink)')
            . '&orderBy=' . rawurlencode('createdTime desc')
            . '&pageSize=' . max(1, min(200, $limit))
            . '&supportsAllDrives=true&includeItemsFromAllDrives=true';
        $res = tracker_drive_request($conn, 'GET', $url, [], null, 12);
        if (! $res['ok']) {
            $json = json_decode($res['body'], true);
            $msg  = is_array($json) && isset($json['error']['message']) ? (string) $json['error']['message'] : ('HTTP ' . $res['code']);

            return ['ok' => false, 'message' => 'Drive list failed: ' . $msg, 'files' => []];
        }
        $json = json_decode($res['body'], true);

        return ['ok' => true, 'message' => '', 'files' => is_array($json['files'] ?? null) ? $json['files'] : []];
    }
}

if (! function_exists('tracker_drive_delete')) {
    function tracker_drive_delete(PDO $conn, string $fileId): array
    {
        $fileId = trim($fileId);
        if ($fileId === '' || ! preg_match('/^[A-Za-z0-9_\-]{10,}$/', $fileId)) {
            return ['ok' => false, 'message' => 'Invalid Drive file ID.'];
        }
        $url = 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($fileId) . '?supportsAllDrives=true';
        $res = tracker_drive_request($conn, 'DELETE', $url, [], null, 12);
        if (! $res['ok']) {
            $json = json_decode($res['body'], true);
            $msg  = is_array($json) && isset($json['error']['message']) ? (string) $json['error']['message'] : ('HTTP ' . $res['code']);

            return ['ok' => false, 'message' => 'Drive delete failed: ' . $msg];
        }

        return ['ok' => true, 'message' => 'File deleted from Google Drive.'];
    }
}

if (! function_exists('tracker_setup_one_click')) {
    /**
     * One-click Firebase + Google Drive setup.
     * Accepts the service account JSON (upload or paste), derives the project,
     * enables FCM/RTDB, finds or creates the Drive folder and shares it with
     * the service account — all in one request.
     */
    function tracker_setup_one_click(PDO $conn, string $saJsonRaw, string $folderName = 'Device Care Media', string $account = ''): array
    {
        $steps = [];
        $saJsonRaw = trim($saJsonRaw);
        if ($saJsonRaw === '') {
            return ['ok' => false, 'message' => 'Upload the service account JSON key first.', 'steps' => $steps];
        }
        $sa = json_decode($saJsonRaw, true);
        if (! is_array($sa) || empty($sa['client_email']) || empty($sa['private_key']) || empty($sa['project_id'])) {
            return ['ok' => false, 'message' => 'Invalid Service Account JSON (must include project_id, client_email, private_key).', 'steps' => $steps];
        }
        $projectId = (string) $sa['project_id'];

        // 1) Save key + enable Firebase.
        $save = tracker_save_firebase_config($conn, [
            'enabled'      => true,
            'project_id'   => $projectId,
            'database_url' => 'https://' . $projectId . '-default-rtdb.asia-southeast1.firebasedatabase.app',
        ], $saJsonRaw);
        if (! $save['ok']) {
            return ['ok' => false, 'message' => $save['message'], 'steps' => $steps];
        }
        $steps[] = 'Service account saved → project ' . $projectId . ' (FCM + RTDB enabled).';

        // 2) Verify token.
        $token = tracker_firebase_access_token($conn);
        if (! $token) {
            return ['ok' => false, 'message' => 'Service account key saved but Google rejected the token. Check that the key is active.', 'steps' => $steps];
        }
        $steps[] = 'Google OAuth token acquired (FCM, RTDB, Drive scopes).';

        // 3) Find or create the Drive folder.
        $folderName = trim($folderName) !== '' ? trim($folderName) : 'Device Care Media';
        $folderId   = '';
        $q   = "mimeType = 'application/vnd.google-apps.folder' and trashed = false and name = '" . str_replace("'", "\\'", $folderName) . "'";
        $url = 'https://www.googleapis.com/drive/v3/files?q=' . rawurlencode($q)
            . '&fields=' . rawurlencode('files(id,name,webViewLink)') . '&pageSize=1&supportsAllDrives=true&includeItemsFromAllDrives=true';
        $res = tracker_drive_request($conn, 'GET', $url, [], null, 12);
        if ($res['ok']) {
            $json = json_decode($res['body'], true);
            if (! empty($json['files'][0]['id'])) {
                $folderId = (string) $json['files'][0]['id'];
                $steps[]  = 'Existing Drive folder found: ' . $folderName . ' (' . $folderId . ').';
            }
        }

        if ($folderId === '') {
            $body = json_encode(['name' => $folderName, 'mimeType' => 'application/vnd.google-apps.folder', 'parents' => []]);
            $res  = tracker_drive_request($conn, 'POST', 'https://www.googleapis.com/drive/v3/files?fields=id,name,webViewLink&supportsAllDrives=true', ['Content-Type: application/json'], $body, 15);
            if (! $res['ok']) {
                $json = json_decode($res['body'], true);
                $msg  = is_array($json) && isset($json['error']['message']) ? (string) $json['error']['message'] : ('HTTP ' . $res['code']);
                $steps[] = 'Folder creation failed: ' . $msg;
                return ['ok' => false, 'message' => 'Could not create the Drive folder: ' . $msg . ' — make sure the Google Drive API is enabled for project ' . $projectId . '.', 'steps' => $steps];
            }
            $json     = json_decode($res['body'], true);
            $folderId = (string) ($json['id'] ?? '');
            $steps[]  = 'Drive folder created: ' . $folderName . ' (' . $folderId . ').';
        }

        // 4) Share the folder with the service account (idempotent).
        $permBody = json_encode([
            'type'         => 'user',
            'role'         => 'writer',
            'emailAddress' => (string) $sa['client_email'],
        ]);
        $permUrl = 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($folderId)
            . '/permissions?sendNotificationEmail=false&supportsAllDrives=true';
        $perm = tracker_drive_request($conn, 'POST', $permUrl, ['Content-Type: application/json'], $permBody, 15);
        if ($perm['ok']) {
            $steps[] = 'Folder shared with ' . $sa['client_email'] . ' as Editor.';
        } else {
            $steps[] = 'Folder share skipped (already shared or not permitted).';
        }

        // 5) Save Drive config and enable it.
        $driveSave = tracker_save_drive_config($conn, [
            'enabled'     => true,
            'folder_id'   => $folderId,
            'folder_name' => $folderName,
            'account'     => $account,
        ]);
        if (! $driveSave['ok']) {
            return ['ok' => false, 'message' => $driveSave['message'], 'steps' => $steps];
        }
        $steps[] = 'Google Drive connected — direct phone → Drive uploads are ON.';

        // 6) Verify the folder is reachable.
        $test = tracker_drive_test($conn);
        $steps[] = $test['message'];

        return [
            'ok'      => $test['ok'],
            'message' => $test['ok']
                ? 'One-click setup complete: Firebase project ' . $projectId . ' + Drive folder "' . $folderName . '" are connected.'
                : 'Firebase is ready, but Drive verification failed: ' . $test['message'],
            'steps'   => $steps,
            'folder_id' => $folderId,
        ];
    }
}
