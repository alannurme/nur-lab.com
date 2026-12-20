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
                try {
                    $col = $conn->query("SHOW COLUMNS FROM tracker_devices LIKE 'live_watch_until'")->fetch();
                    if (! $col) {
                        $conn->exec("ALTER TABLE tracker_devices ADD COLUMN live_watch_until DATETIME DEFAULT NULL");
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
                ['command' => 'camera_front', 'label' => 'Front Camera', 'icon' => 'fa-camera'],
                ['command' => 'camera_back', 'label' => 'Back Camera', 'icon' => 'fa-camera-retro'],
                ['command' => 'screenshot', 'label' => 'Screenshot', 'icon' => 'fa-crop-simple'],
            ]],
            'files' => ['label' => 'File Explorer', 'icon' => 'fa-folder-open', 'items' => [
                ['command' => 'files', 'label' => 'Sync Files', 'icon' => 'fa-rotate'],
                ['action' => 'tab', 'target' => 'files', 'label' => 'View Files', 'icon' => 'fa-eye'],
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
            'camera_front'      => ['label' => 'Front Camera',        'icon' => 'fa-camera',                 'danger' => false, 'confirm' => '', 'group' => 'pictures'],
            'camera_back'       => ['label' => 'Back Camera',         'icon' => 'fa-camera-retro',           'danger' => false, 'confirm' => '', 'group' => 'pictures'],
            'screenshot'        => ['label' => 'Screenshot',          'icon' => 'fa-crop-simple',            'danger' => false, 'confirm' => '', 'group' => 'screenshot'],
            'live_screen_start' => ['label' => 'Start Live Screen',   'icon' => 'fa-tower-broadcast',        'danger' => false, 'confirm' => '', 'group' => 'live', 'hidden' => true],
            'live_screen_stop'  => ['label' => 'Stop Live Screen',    'icon' => 'fa-stop',                   'danger' => false, 'confirm' => '', 'group' => 'live', 'hidden' => true],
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
