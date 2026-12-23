<?php

/**
 * Legacy compatibility bootstrap for migrated admin pages/models/APIs.
 * Provides the constants, Database wrapper and helper functions that the
 * legacy admin pages expect, backed by the CodeIgniter 4 application.
 */

require_once __DIR__ . '/currency.php';
require_once __DIR__ . '/tracker.php';
require_once __DIR__ . '/sms_manager.php';
require_once __DIR__ . '/mosque_manager.php';

if (! defined('LEGACY_BASE')) {
    define('LEGACY_BASE', __DIR__);
    define('LEGACY_PUBLIC', rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR);

    // Ensure shared security helpers are available in legacy pages/APIs.
    if (! function_exists('security_rate_limit') && is_file(APPPATH . 'Helpers/security_helper.php')) {
        require_once APPPATH . 'Helpers/security_helper.php';
    }

    $siteUrl = rtrim(base_url(), '/');
    define('SITE_URL', $siteUrl);
    define('FRONTEND_URL', $siteUrl);
    define('ADMIN_URL', $siteUrl . '/admin');

    $dbConfig = config('Database')->default;
    define('DB_TYPE', 'mysql');
    define('DB_HOST', $dbConfig['hostname'] ?? 'localhost');
    define('DB_NAME', $dbConfig['database'] ?? '');
    define('DB_USER', $dbConfig['username'] ?? 'root');
    define('DB_PASS', $dbConfig['password'] ?? '');
    define('DB_CHARSET', $dbConfig['charset'] ?? 'utf8mb4');

    // Make sure the CI4 session is started so $_SESSION is populated.
    if (session_status() === PHP_SESSION_NONE) {
        try {
            session();
        } catch (\Throwable $e) {
            // ignore
        }
    }

    if (! class_exists('Database', false)) {
        class Database
        {
            private $conn;

            public function __construct()
            {
                $this->connect();
            }

            private function connect()
            {
                $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
                $options = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ];

                $this->conn = new PDO($dsn, DB_USER, DB_PASS, $options);
            }

            public function getConnection()
            {
                return $this->conn;
            }
        }
    }

    if (! function_exists('getSetting')) {
        function getSetting($key, $default = '')
        {
            static $cache = null;

            if ($cache === null) {
                $cache = [];
                try {
                    $rows = db_connect()->table('settings')->select('setting_key, setting_value')->get()->getResultArray();
                    foreach ($rows as $row) {
                        $cache[$row['setting_key']] = $row['setting_value'];
                    }
                } catch (\Throwable $e) {
                    // ignore
                }
            }

            return array_key_exists($key, $cache) ? $cache[$key] : $default;
        }
    }

    if (! function_exists('sanitize')) {
        function sanitize($data)
        {
            return htmlspecialchars(strip_tags(trim((string) $data)));
        }
    }

    if (! function_exists('isLoggedIn')) {
        function isLoggedIn()
        {
            return isset($_SESSION['user_id'], $_SESSION['username']);
        }
    }

    if (! function_exists('requireLogin')) {
        function requireLogin()
        {
            if (! isLoggedIn()) {
                header('Location: ' . ADMIN_URL . '/login.php');
                exit();
            }
        }
    }

    if (! function_exists('requireAdmin')) {
        function requireAdmin()
        {
            requireLogin();
            if (! isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
                die('Access Denied. You must be an Administrator.');
            }
        }
    }

    if (! function_exists('redirect')) {
        function redirect($url)
        {
            header('Location: ' . $url);
            exit();
        }
    }
}
