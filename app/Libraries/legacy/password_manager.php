<?php

/**
 * Password Manager helper library.
 *
 * Shared by legacy admin pages (password_manager.php, password_categories.php)
 * and CI4 User Panel (User\DashboardController::passwords).
 */

if (! function_exists('pm_pdo')) {
    function pm_pdo(): PDO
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

if (! function_exists('pm_h')) {
    function pm_h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (! function_exists('pm_crypto_key_legacy')) {
    /**
     * Legacy v1 key (kept only to decrypt existing v1: records).
     */
    function pm_crypto_key_legacy(): string
    {
        $cfg = [];
        try {
            $cfg = config('Database')->default;
        } catch (Throwable $e) {
            $cfg = [];
        }

        $seed = ($cfg['hostname'] ?? 'localhost') . '|' . ($cfg['database'] ?? 'home') . '|nur-lab-pm-secret-v1';

        return hash('sha256', $seed, true);
    }
}

if (! function_exists('pm_crypto_key')) {
    /**
     * v2 encryption key derived from a secret stored outside the database
     * (env PM_ENCRYPTION_KEY or writable/pm.key, auto-generated on first use).
     */
    function pm_crypto_key(): string
    {
        static $key = null;
        if ($key !== null) {
            return $key;
        }

        $secret = '';
        if (function_exists('env')) {
            $secret = (string) env('PM_ENCRYPTION_KEY', '');
        }
        if ($secret === '') {
            $keyFile = (defined('WRITEPATH') ? WRITEPATH : sys_get_temp_dir() . DIRECTORY_SEPARATOR) . 'pm.key';
            if (! is_file($keyFile)) {
                $generated = bin2hex(random_bytes(32));
                @file_put_contents($keyFile, $generated, LOCK_EX);
                @chmod($keyFile, 0600);
            }
            $secret = (string) @file_get_contents($keyFile);
            $secret = trim($secret);
        }
        if ($secret === '') {
            // Last-resort fallback so the app does not crash if writable is unavailable.
            $secret = 'nur-lab-pm-fallback-' . (defined('DB_NAME') ? DB_NAME : 'home');
        }

        $key = hash('sha256', 'nur-lab-pm-v2|' . $secret, true);

        return $key;
    }
}

if (! function_exists('pm_encrypt')) {
    function pm_encrypt(string $plain): string
    {
        if ($plain === '') {
            return '';
        }
        if (! function_exists('openssl_encrypt')) {
            return '';
        }

        $key = pm_crypto_key();

        // Prefer AES-256-GCM (authenticated encryption).
        if (in_array('aes-256-gcm', array_map('strtolower', openssl_get_cipher_methods()), true)) {
            $iv  = random_bytes(12);
            $tag = '';
            $cipher = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
            if ($cipher !== false && strlen($tag) === 16) {
                return 'v2:' . base64_encode($iv . $tag . $cipher);
            }
        }

        // Fallback: AES-256-CBC with encrypt-then-MAC (HMAC-SHA256).
        $encKey = hash_hmac('sha256', 'enc', $key, true);
        $macKey = hash_hmac('sha256', 'mac', $key, true);
        $iv     = random_bytes(16);
        $cipher = openssl_encrypt($plain, 'AES-256-CBC', $encKey, OPENSSL_RAW_DATA, $iv);
        if ($cipher === false) {
            return '';
        }
        $mac = hash_hmac('sha256', $iv . $cipher, $macKey, true);

        return 'v2c:' . base64_encode($iv . $mac . $cipher);
    }
}

if (! function_exists('pm_decrypt')) {
    function pm_decrypt(?string $stored): string
    {
        $stored = (string) $stored;
        if ($stored === '') {
            return '';
        }

        if (str_starts_with($stored, 'v2:')) {
            $raw = base64_decode(substr($stored, 3), true);
            if ($raw !== false && strlen($raw) > 28 && function_exists('openssl_decrypt')) {
                $iv     = substr($raw, 0, 12);
                $tag    = substr($raw, 12, 16);
                $cipher = substr($raw, 28);
                $plain  = openssl_decrypt($cipher, 'aes-256-gcm', pm_crypto_key(), OPENSSL_RAW_DATA, $iv, $tag);
                if ($plain !== false) {
                    return $plain;
                }
            }

            return '';
        }

        if (str_starts_with($stored, 'v2c:')) {
            $raw = base64_decode(substr($stored, 4), true);
            if ($raw !== false && strlen($raw) > 48 && function_exists('openssl_decrypt')) {
                $key    = pm_crypto_key();
                $encKey = hash_hmac('sha256', 'enc', $key, true);
                $macKey = hash_hmac('sha256', 'mac', $key, true);
                $iv     = substr($raw, 0, 16);
                $mac    = substr($raw, 16, 32);
                $cipher = substr($raw, 48);
                $calc   = hash_hmac('sha256', $iv . $cipher, $macKey, true);
                if (hash_equals($calc, $mac)) {
                    $plain = openssl_decrypt($cipher, 'AES-256-CBC', $encKey, OPENSSL_RAW_DATA, $iv);
                    if ($plain !== false) {
                        return $plain;
                    }
                }
            }

            return '';
        }

        if (str_starts_with($stored, 'v1:')) {
            $raw = base64_decode(substr($stored, 3), true);
            if ($raw !== false && strlen($raw) > 16 && function_exists('openssl_decrypt')) {
                $iv     = substr($raw, 0, 16);
                $cipher = substr($raw, 16);
                $plain  = openssl_decrypt($cipher, 'AES-256-CBC', pm_crypto_key_legacy(), OPENSSL_RAW_DATA, $iv);
                if ($plain !== false) {
                    return $plain;
                }
            }
        }

        if (str_starts_with($stored, 'b64:')) {
            $raw = base64_decode(substr($stored, 4), true);

            return $raw !== false ? $raw : '';
        }

        return $stored;
    }
}

if (! function_exists('pm_slugify')) {
    function pm_slugify(string $text): string
    {
        $slug = strtolower(trim($text));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim((string) $slug, '-');

        return $slug !== '' ? $slug : 'category-' . time();
    }
}

if (! function_exists('pm_ensure_tables')) {
    function pm_ensure_tables(?PDO $conn = null): void
    {
        $conn = $conn ?: pm_pdo();

        $conn->exec("CREATE TABLE IF NOT EXISTS password_categories (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(150) NOT NULL,
            slug VARCHAR(180) NOT NULL,
            icon VARCHAR(80) NOT NULL DEFAULT 'fas fa-folder-closed',
            color VARCHAR(20) NOT NULL DEFAULT '#6366f1',
            description VARCHAR(500) NULL,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_pc_slug (slug),
            KEY idx_pc_sort (sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $conn->exec("CREATE TABLE IF NOT EXISTS password_entries (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            category_id INT UNSIGNED NULL,
            title VARCHAR(200) NOT NULL,
            username VARCHAR(255) NULL,
            password_enc TEXT NOT NULL,
            url VARCHAR(500) NULL,
            notes TEXT NULL,
            access_scope ENUM('admin_only','role','specific_user') NOT NULL DEFAULT 'admin_only',
            assigned_role VARCHAR(50) NULL,
            assigned_user_id INT NULL,
            created_by INT NULL,
            updated_by INT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_pe_cat (category_id),
            KEY idx_pe_scope (access_scope),
            KEY idx_pe_role (assigned_role),
            KEY idx_pe_user (assigned_user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $count = (int) $conn->query("SELECT COUNT(*) FROM password_categories")->fetchColumn();
        if ($count === 0) {
            $defaults = [
                ['General', 'general', 'fas fa-key', '#6366f1', 'General accounts and credentials', 1],
                ['Hosting & Server', 'hosting-server', 'fas fa-server', '#0ea5e9', 'cPanel, VPS, SSH, and cloud hosting', 2],
                ['Social & Media', 'social-media', 'fas fa-share-nodes', '#ec4899', 'Social media and marketing accounts', 3],
                ['Email & Work', 'email-work', 'fas fa-envelope', '#10b981', 'Work email and productivity tools', 4],
            ];
            $ins = $conn->prepare("INSERT INTO password_categories (name, slug, icon, color, description, sort_order) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($defaults as $d) {
                $ins->execute($d);
            }
        }
    }
}

if (! function_exists('pm_available_roles')) {
    function pm_available_roles(?PDO $conn = null): array
    {
        $conn  = $conn ?: pm_pdo();
        $roles = ['manager', 'editor', 'moderator', 'support', 'user'];

        try {
            $rows = $conn->query("SELECT name FROM roles ORDER BY id ASC")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($rows as $r) {
                $r = strtolower(trim((string) $r));
                if ($r !== '' && $r !== 'admin' && $r !== 'administration' && ! in_array($r, $roles, true)) {
                    $roles[] = $r;
                }
            }
        } catch (Throwable $e) {
            // ignore
        }

        try {
            $uRoles = $conn->query("SELECT DISTINCT role FROM users WHERE role IS NOT NULL AND role != ''")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($uRoles as $r) {
                $r = strtolower(trim((string) $r));
                if ($r !== '' && $r !== 'admin' && ! in_array($r, $roles, true)) {
                    $roles[] = $r;
                }
            }
        } catch (Throwable $e) {
            // ignore
        }

        return $roles;
    }
}

if (! function_exists('pm_all_categories')) {
    function pm_all_categories(?PDO $conn = null): array
    {
        $conn = $conn ?: pm_pdo();
        pm_ensure_tables($conn);

        return $conn->query("SELECT c.*, (SELECT COUNT(*) FROM password_entries p WHERE p.category_id = c.id) AS entry_count
            FROM password_categories c
            ORDER BY c.sort_order ASC, c.name ASC")->fetchAll();
    }
}

if (! function_exists('pm_all_users')) {
    function pm_all_users(?PDO $conn = null): array
    {
        $conn = $conn ?: pm_pdo();

        return $conn->query("SELECT id, username, full_name, email, role, status
            FROM users
            ORDER BY FIELD(LOWER(role), 'admin', 'manager', 'editor', 'moderator', 'support', 'user'), username ASC")->fetchAll();
    }
}

if (! function_exists('pm_visible_passwords')) {
    function pm_visible_passwords(array $viewer, array $filters = [], ?PDO $conn = null): array
    {
        $conn = $conn ?: pm_pdo();
        pm_ensure_tables($conn);

        $viewerId   = (int) ($viewer['id'] ?? $viewer['user_id'] ?? 0);
        $viewerRole = strtolower(trim((string) ($viewer['role'] ?? 'user')));
        $isAdmin    = ($viewerRole === 'admin');

        $where  = [];
        $params = [];

        if (! $isAdmin) {
            $where[]  = "((p.access_scope = 'role' AND LOWER(p.assigned_role) = ?) OR (p.access_scope = 'specific_user' AND p.assigned_user_id = ?))";
            $params[] = $viewerRole;
            $params[] = $viewerId;
        }

        $categoryId = (int) ($filters['category_id'] ?? 0);
        if ($categoryId > 0) {
            $where[]  = "p.category_id = ?";
            $params[] = $categoryId;
        }

        $scope = trim((string) ($filters['scope'] ?? ''));
        if ($isAdmin && in_array($scope, ['admin_only', 'role', 'specific_user'], true)) {
            $where[]  = "p.access_scope = ?";
            $params[] = $scope;
        }

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $where[]  = "(p.title LIKE ? OR p.username LIKE ? OR p.url LIKE ? OR p.notes LIKE ?)";
            $like     = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT p.*,
                c.name AS category_name,
                c.icon AS category_icon,
                c.color AS category_color,
                u.username AS assigned_username,
                u.full_name AS assigned_full_name,
                u.role AS assigned_user_role,
                cu.username AS creator_username
            FROM password_entries p
            LEFT JOIN password_categories c ON c.id = p.category_id
            LEFT JOIN users u ON u.id = p.assigned_user_id
            LEFT JOIN users cu ON cu.id = p.created_by
            $whereSql
            ORDER BY p.updated_at DESC, p.id DESC";

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['password_plain'] = pm_decrypt($row['password_enc'] ?? '');
        }
        unset($row);

        return $rows;
    }
}

if (! function_exists('pm_access_badge_label')) {
    function pm_access_badge_label(array $entry): string
    {
        $scope = (string) ($entry['access_scope'] ?? 'admin_only');
        if ($scope === 'role') {
            $role = ucfirst((string) ($entry['assigned_role'] ?? 'Role'));

            return 'Role: ' . $role;
        }
        if ($scope === 'specific_user') {
            $name = trim((string) ($entry['assigned_full_name'] ?? ''));
            if ($name === '') {
                $name = trim((string) ($entry['assigned_username'] ?? ''));
            }
            if ($name === '') {
                $name = 'User #' . (int) ($entry['assigned_user_id'] ?? 0);
            }

            return 'User: ' . $name;
        }

        return 'Only Admin';
    }
}

if (! function_exists('pm_flash_set')) {
    function pm_flash_set(string $type, string $text): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            try {
                session();
            } catch (Throwable $e) {
                // ignore
            }
        }
        $_SESSION['pm_flash'] = ['type' => $type, 'text' => $text];
    }
}

if (! function_exists('pm_flash_get')) {
    function pm_flash_get(): ?array
    {
        if (isset($_SESSION['pm_flash'])) {
            $flash = $_SESSION['pm_flash'];
            unset($_SESSION['pm_flash']);

            return is_array($flash) ? $flash : null;
        }

        return null;
    }
}
