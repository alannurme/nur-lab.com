<?php

/**
 * Mosque Management subscription helpers: packages, mosque clients,
 * subscription orders, APK download metadata, and fulfillment engine.
 *
 * Tables are created automatically (mosque_packages, mosque_clients,
 * mosque_orders) the first time this library is used.
 */

if (! function_exists('mosque_pdo')) {
    function mosque_pdo(): PDO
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

if (! function_exists('mosque_ensure_tables')) {
    function mosque_ensure_tables(?PDO $conn = null): void
    {
        static $ensured = false;
        if ($ensured) {
            return;
        }
        $conn = $conn ?: mosque_pdo();

        $conn->exec("CREATE TABLE IF NOT EXISTS mosque_packages (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(120) NOT NULL,
            slug VARCHAR(140) NOT NULL,
            price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            currency VARCHAR(10) NOT NULL DEFAULT 'BDT',
            validity_days INT UNSIGNED NOT NULL DEFAULT 30,
            max_members INT UNSIGNED NOT NULL DEFAULT 0,
            max_admins INT UNSIGNED NOT NULL DEFAULT 1,
            features TEXT DEFAULT NULL,
            description TEXT DEFAULT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            display_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_mosque_package_slug (slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $conn->exec("CREATE TABLE IF NOT EXISTS mosque_clients (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED DEFAULT NULL,
            mosque_name VARCHAR(160) NOT NULL,
            contact_name VARCHAR(120) DEFAULT NULL,
            phone VARCHAR(40) DEFAULT NULL,
            email VARCHAR(160) DEFAULT NULL,
            address TEXT DEFAULT NULL,
            device_id VARCHAR(120) DEFAULT NULL,
            api_key VARCHAR(100) NOT NULL,
            package_id INT UNSIGNED DEFAULT NULL,
            package_name VARCHAR(120) DEFAULT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'inactive',
            expires_at DATETIME DEFAULT NULL,
            notes TEXT DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_mosque_client_key (api_key),
            KEY idx_mosque_clients_status (status),
            KEY idx_mosque_clients_expires (expires_at),
            KEY idx_mosque_clients_device (device_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $conn->exec("CREATE TABLE IF NOT EXISTS mosque_orders (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            client_id INT UNSIGNED DEFAULT NULL,
            package_id INT UNSIGNED DEFAULT NULL,
            package_name VARCHAR(120) NOT NULL DEFAULT '',
            amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            currency VARCHAR(10) NOT NULL DEFAULT 'BDT',
            validity_days INT UNSIGNED NOT NULL DEFAULT 30,
            payment_ref VARCHAR(120) DEFAULT NULL,
            payment_method VARCHAR(40) NOT NULL DEFAULT 'piprapay',
            source VARCHAR(20) NOT NULL DEFAULT 'apk',
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            notes TEXT DEFAULT NULL,
            paid_at DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_mosque_orders_client (client_id),
            KEY idx_mosque_orders_status (status),
            KEY idx_mosque_orders_ref (payment_ref)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $conn->exec("CREATE TABLE IF NOT EXISTS mosque_roles (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            slug VARCHAR(120) NOT NULL,
            description VARCHAR(255) DEFAULT NULL,
            permissions TEXT DEFAULT NULL,
            is_system TINYINT(1) NOT NULL DEFAULT 0,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            display_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_mosque_role_slug (slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Seed default mosque roles once when table is empty.
        try {
            $roleCount = (int) $conn->query('SELECT COUNT(*) FROM mosque_roles')->fetchColumn();
            if ($roleCount === 0) {
                $defaults = [
                    [
                        'Mosque Admin',
                        'mosque-admin',
                        'Full access to manage the mosque, users, finances, and settings.',
                        array_keys(mosque_available_permissions()),
                        1,
                        1,
                    ],
                    [
                        'Treasurer',
                        'treasurer',
                        'Manage donations, expenses, staff salaries, and view financial reports.',
                        ['dashboard_view', 'donations_manage', 'expenses_manage', 'salary_manage', 'reports_view'],
                        1,
                        2,
                    ],
                    [
                        'Committee Member',
                        'committee-member',
                        'View dashboard, reports, and manage notices and member info.',
                        ['dashboard_view', 'members_manage', 'reports_view', 'notices_manage'],
                        1,
                        3,
                    ],
                    [
                        'Viewer',
                        'viewer',
                        'Read-only access to dashboard and summary reports.',
                        ['dashboard_view', 'reports_view'],
                        1,
                        4,
                    ],
                ];
                $ins = $conn->prepare('INSERT INTO mosque_roles (name, slug, description, permissions, is_system, status, display_order) VALUES (?, ?, ?, ?, ?, ?, ?)');
                foreach ($defaults as $d) {
                    $ins->execute([$d[0], $d[1], $d[2], json_encode($d[3]), $d[4], 'active', $d[5]]);
                }
            }
        } catch (Throwable $e) {
            // ignore
        }

        $ensured = true;
    }
}

if (! function_exists('mosque_available_permissions')) {
    /**
     * Master list of permissions for roles inside the Mosque Management APK.
     *
     * @return array<string, string>
     */
    function mosque_available_permissions(): array
    {
        return [
            'dashboard_view'   => 'View Dashboard',
            'members_manage'   => 'Manage Members & Families',
            'donations_manage' => 'Record Donations / Chanda',
            'expenses_manage'  => 'Record Expenses & Bills',
            'salary_manage'    => 'Manage Imam & Staff Salaries',
            'reports_view'     => 'View Financial Reports',
            'notices_manage'   => 'Post Notices & Announcements',
            'users_manage'     => 'Create & Manage Mosque Users',
            'roles_manage'     => 'Assign User Roles',
            'settings_manage'  => 'Mosque Profile & Settings',
        ];
    }
}

if (! function_exists('mosque_decode_permissions')) {
    function mosque_decode_permissions(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return [];
        }
        $valid = mosque_available_permissions();

        return array_values(array_filter(array_map('strval', $decoded), static fn ($k) => isset($valid[$k])));
    }
}

if (! function_exists('mosque_h')) {
    function mosque_h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (! function_exists('mosque_slugify')) {
    function mosque_slugify(string $text): string
    {
        $slug = strtolower(trim($text));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim((string) $slug, '-');

        return $slug !== '' ? $slug : 'mosque-package-' . time();
    }
}

if (! function_exists('mosque_generate_key')) {
    function mosque_generate_key(): string
    {
        try {
            return 'MSQ-' . strtoupper(bin2hex(random_bytes(16)));
        } catch (Throwable $e) {
            return 'MSQ-' . strtoupper(md5(uniqid('msq', true)));
        }
    }
}

if (! function_exists('mosque_format_validity')) {
    function mosque_format_validity(int $days): string
    {
        if ($days <= 0) {
            return 'Lifetime';
        }
        if ($days === 365) {
            return '1 Year';
        }
        if ($days === 30) {
            return '1 Month (30 Days)';
        }
        if ($days % 365 === 0) {
            $years = (int) ($days / 365);

            return $years . ' ' . ($years === 1 ? 'Year' : 'Years');
        }
        if ($days % 30 === 0 && $days < 365) {
            $months = (int) ($days / 30);

            return $months . ' ' . ($months === 1 ? 'Month' : 'Months') . ' (' . $days . ' Days)';
        }

        return $days . ' ' . ($days === 1 ? 'Day' : 'Days');
    }
}

if (! function_exists('mosque_parse_features')) {
    function mosque_parse_features(?string $raw): array
    {
        $lines = preg_split('/\r\n|\r|\n/', (string) $raw) ?: [];
        $out   = [];
        foreach ($lines as $line) {
            $item = trim($line);
            if ($item !== '') {
                $out[] = $item;
            }
        }

        return $out;
    }
}

if (! function_exists('mosque_flash_set')) {
    function mosque_flash_set(string $type, string $msg): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION['mosque_flash'] = ['type' => $type, 'msg' => $msg];
    }
}

if (! function_exists('mosque_flash_get')) {
    function mosque_flash_get(): ?array
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $flash = $_SESSION['mosque_flash'] ?? null;
        unset($_SESSION['mosque_flash']);

        return is_array($flash) ? $flash : null;
    }
}

if (! function_exists('mosque_expire_clients')) {
    function mosque_expire_clients(?PDO $conn = null): int
    {
        $conn = $conn ?: mosque_pdo();
        try {
            $stmt = $conn->prepare("UPDATE mosque_clients SET status = 'expired' WHERE status = 'active' AND expires_at IS NOT NULL AND expires_at < NOW()");
            $stmt->execute();

            return $stmt->rowCount();
        } catch (Throwable $e) {
            return 0;
        }
    }
}

if (! function_exists('mosque_client_by_key')) {
    function mosque_client_by_key(PDO $conn, string $apiKey): ?array
    {
        $apiKey = trim($apiKey);
        if ($apiKey === '') {
            return null;
        }
        mosque_expire_clients($conn);
        $stmt = $conn->prepare('SELECT * FROM mosque_clients WHERE api_key = ? LIMIT 1');
        $stmt->execute([$apiKey]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }
}

if (! function_exists('mosque_active_packages')) {
    function mosque_active_packages(?PDO $conn = null): array
    {
        $conn = $conn ?: mosque_pdo();
        mosque_ensure_tables($conn);
        try {
            return $conn->query("SELECT * FROM mosque_packages WHERE status = 'active' ORDER BY display_order ASC, id ASC")->fetchAll();
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (! function_exists('mosque_apk_info')) {
    /**
     * Resolve Mosque Management APK download availability & metadata.
     *
     * @return array{available: bool, url: string, version: string, size_bytes: int, size_label: string, is_external: bool, filename: string}
     */
    function mosque_apk_info(): array
    {
        $filename  = 'mosque-management.apk';
        $localPath = (defined('LEGACY_PUBLIC') ? LEGACY_PUBLIC : rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR) . 'downloads' . DIRECTORY_SEPARATOR . $filename;
        $customUrl = '';
        $version   = '1.0.0';

        try {
            if (function_exists('getSetting')) {
                $customUrl = trim((string) getSetting('mosque_apk_url', ''));
                $v         = trim((string) getSetting('mosque_apk_version', ''));
                if ($v !== '') {
                    $version = $v;
                }
            } elseif (function_exists('setting')) {
                $customUrl = trim((string) setting('mosque_apk_url', ''));
                $v         = trim((string) setting('mosque_apk_version', ''));
                if ($v !== '') {
                    $version = $v;
                }
            }
        } catch (Throwable $e) {
            // ignore
        }

        $formatSize = static function (int $bytes): string {
            if ($bytes <= 0) {
                return '';
            }
            if ($bytes >= 1048576) {
                return number_format($bytes / 1048576, 1) . ' MB';
            }

            return number_format($bytes / 1024, 0) . ' KB';
        };

        if ($customUrl !== '') {
            return [
                'available'   => true,
                'url'         => $customUrl,
                'version'     => $version,
                'size_bytes'  => 0,
                'size_label'  => '',
                'is_external' => (bool) preg_match('#^https?://#i', $customUrl),
                'filename'    => $filename,
            ];
        }

        if (is_file($localPath)) {
            $size    = (int) @filesize($localPath);
            $baseUrl = defined('SITE_URL') ? rtrim(SITE_URL, '/') : rtrim(base_url(), '/');

            return [
                'available'   => true,
                'url'         => $baseUrl . '/downloads/' . $filename,
                'version'     => $version,
                'size_bytes'  => $size,
                'size_label'  => $formatSize($size),
                'is_external' => false,
                'filename'    => $filename,
            ];
        }

        return [
            'available'   => false,
            'url'         => '',
            'version'     => $version,
            'size_bytes'  => 0,
            'size_label'  => '',
            'is_external' => false,
            'filename'    => $filename,
        ];
    }
}

if (! function_exists('mosque_save_setting')) {
    function mosque_save_setting(PDO $conn, string $key, string $value): void
    {
        $stmt = $conn->prepare('SELECT id FROM settings WHERE setting_key = ? LIMIT 1');
        $stmt->execute([$key]);
        if ($stmt->fetch()) {
            $conn->prepare('UPDATE settings SET setting_value = ? WHERE setting_key = ?')->execute([$value, $key]);
        } else {
            $conn->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)')->execute([$key, $value]);
        }
        if (function_exists('site_cache_bump')) {
            site_cache_bump();
        }
    }
}

if (! function_exists('mosque_stats')) {
    function mosque_stats(PDO $conn): array
    {
        $stats = [
            'packages'       => 0,
            'active_pkgs'    => 0,
            'clients'        => 0,
            'active_clients' => 0,
            'expired_clients'=> 0,
            'orders'         => 0,
            'paid_orders'    => 0,
            'pending_orders' => 0,
            'revenue'        => 0.0,
        ];

        try {
            $stats['packages']        = (int) $conn->query('SELECT COUNT(*) FROM mosque_packages')->fetchColumn();
            $stats['active_pkgs']     = (int) $conn->query("SELECT COUNT(*) FROM mosque_packages WHERE status = 'active'")->fetchColumn();
            $stats['clients']         = (int) $conn->query('SELECT COUNT(*) FROM mosque_clients')->fetchColumn();
            $stats['active_clients']  = (int) $conn->query("SELECT COUNT(*) FROM mosque_clients WHERE status = 'active'")->fetchColumn();
            $stats['expired_clients'] = (int) $conn->query("SELECT COUNT(*) FROM mosque_clients WHERE status = 'expired'")->fetchColumn();
            $stats['orders']          = (int) $conn->query('SELECT COUNT(*) FROM mosque_orders')->fetchColumn();
            $stats['paid_orders']     = (int) $conn->query("SELECT COUNT(*) FROM mosque_orders WHERE status = 'paid'")->fetchColumn();
            $stats['pending_orders']  = (int) $conn->query("SELECT COUNT(*) FROM mosque_orders WHERE status = 'pending'")->fetchColumn();
            $stats['revenue']         = (float) $conn->query("SELECT COALESCE(SUM(amount), 0) FROM mosque_orders WHERE status = 'paid'")->fetchColumn();
        } catch (Throwable $e) {
            // ignore
        }

        return $stats;
    }
}

if (! function_exists('mosque_complete_order')) {
    /**
     * Mark a mosque_orders record as paid and activate/extend the linked mosque client.
     */
    function mosque_complete_order(PDO $conn, int $orderId, string $paymentRef = ''): bool
    {
        mosque_ensure_tables($conn);

        $stmt = $conn->prepare('SELECT * FROM mosque_orders WHERE id = ? LIMIT 1');
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        if (! $order) {
            return false;
        }

        if (($order['status'] ?? '') === 'paid') {
            return true;
        }

        $conn->beginTransaction();
        try {
            $ref = trim($paymentRef) !== '' ? trim($paymentRef) : (string) ($order['payment_ref'] ?? '');
            $upd = $conn->prepare("UPDATE mosque_orders SET status = 'paid', payment_ref = ?, paid_at = NOW() WHERE id = ? AND status != 'paid'");
            $upd->execute([$ref !== '' ? $ref : null, $orderId]);

            $clientId = (int) ($order['client_id'] ?? 0);
            if ($clientId > 0) {
                $cStmt = $conn->prepare('SELECT * FROM mosque_clients WHERE id = ? LIMIT 1');
                $cStmt->execute([$clientId]);
                $client = $cStmt->fetch();
                if ($client) {
                    $days = max(0, (int) ($order['validity_days'] ?? 0));
                    if ($days === 0) {
                        $newExpiry = null;
                    } else {
                        $baseTs = time();
                        if (! empty($client['expires_at'])) {
                            $curTs = strtotime((string) $client['expires_at']);
                            if ($curTs !== false && $curTs > $baseTs) {
                                $baseTs = $curTs;
                            }
                        }
                        $newExpiry = date('Y-m-d H:i:s', $baseTs + ($days * 86400));
                    }

                    $conn->prepare("UPDATE mosque_clients SET package_id = ?, package_name = ?, status = 'active', expires_at = ? WHERE id = ?")
                        ->execute([
                            $order['package_id'] !== null ? (int) $order['package_id'] : null,
                            (string) ($order['package_name'] ?? ''),
                            $newExpiry,
                            $clientId,
                        ]);
                }
            }

            $conn->commit();

            return true;
        } catch (Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            return false;
        }
    }
}
