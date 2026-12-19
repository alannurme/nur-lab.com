<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/chat_system.php';
require_once dirname(__DIR__) . '/visitor_tracking.php';

// Handle Chat Mode switch
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_chat_mode') {
    $mode = (string) ($_POST['chat_mode'] ?? 'admin');
    if (! in_array($mode, ['ai', 'admin'], true)) {
        $mode = 'admin';
    }
    chat_save_settings(['chat_mode' => $mode]);
    $_SESSION['dashboard_message'] = $mode === 'ai'
        ? 'Chat mode set to AI Mode. AI now handles all conversations, including human support requests.'
        : 'Chat mode set to Admin Mode. AI replies normally and notifies admin when human support is requested.';
    header("Location: " . ADMIN_URL . "/dashboard.php");
    exit;
}

$db = new Database();
$conn = $db->getConnection();

if (! function_exists('dash_recent_activities')) {
    function dash_recent_activities(PDO $conn, int $limit = 10): array
    {
        $events = [];

        // Order workspace activities
        try {
            $rows = $conn->query("
                SELECT order_id, actor_type, actor_name, action, message,
                       UNIX_TIMESTAMP(created_at) AS ts,
                       DATE_FORMAT(created_at, '%d %b, %H:%i') AS time_label
                FROM order_activities
                ORDER BY created_at DESC, id DESC
                LIMIT 6
            ")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $action = strtolower((string) ($r['action'] ?? ''));
                $icon = 'fa-circle-info';
                $color = 'blue';
                if (str_contains($action, 'payment')) { $icon = 'fa-credit-card'; $color = 'green'; }
                elseif (str_contains($action, 'contract')) { $icon = 'fa-file-signature'; $color = 'purple'; }
                elseif (str_contains($action, 'file')) { $icon = 'fa-paperclip'; $color = 'blue'; }
                elseif (str_contains($action, 'milestone')) { $icon = 'fa-flag-checkered'; $color = 'amber'; }
                elseif (str_contains($action, 'timesheet')) { $icon = 'fa-clock'; $color = 'blue'; }
                elseif (str_contains($action, 'note')) { $icon = 'fa-note-sticky'; $color = 'amber'; }
                elseif (str_contains($action, 'task')) { $icon = 'fa-list-check'; $color = 'blue'; }
                elseif (str_contains($action, 'expense')) { $icon = 'fa-receipt'; $color = 'amber'; }

                $msg = trim((string) ($r['message'] ?? ''));
                if ($msg === '') {
                    $msg = ucwords(str_replace('_', ' ', $action));
                }
                $actor = trim((string) ($r['actor_name'] ?? ''));
                $events[] = [
                    'icon'  => $icon,
                    'color' => $color,
                    'title' => $msg,
                    'sub'   => 'Order #' . (int) $r['order_id'] . ($actor !== '' ? ' · ' . $actor : ''),
                    'url'   => ADMIN_URL . '/orders/' . (int) $r['order_id'],
                    'ts'    => (int) ($r['ts'] ?? 0),
                    'time'  => (string) ($r['time_label'] ?? ''),
                ];
            }
        } catch (Throwable $e) {
        }

        // New service orders
        try {
            $rows = $conn->query("
                SELECT id, customer_name, service_name,
                       UNIX_TIMESTAMP(created_at) AS ts,
                       DATE_FORMAT(created_at, '%d %b, %H:%i') AS time_label
                FROM service_orders
                ORDER BY created_at DESC, id DESC
                LIMIT 4
            ")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $customer = trim((string) ($r['customer_name'] ?? '')) ?: 'Customer';
                $events[] = [
                    'icon'  => 'fa-cart-shopping',
                    'color' => 'amber',
                    'title' => 'New order #' . (int) $r['id'] . ' from ' . $customer,
                    'sub'   => trim((string) ($r['service_name'] ?? '')) ?: 'Service order',
                    'url'   => ADMIN_URL . '/orders/' . (int) $r['id'],
                    'ts'    => (int) ($r['ts'] ?? 0),
                    'time'  => (string) ($r['time_label'] ?? ''),
                ];
            }
        } catch (Throwable $e) {
        }

        // New resource orders
        try {
            $rows = $conn->query("
                SELECT id, customer_name, resource_name, price,
                       UNIX_TIMESTAMP(created_at) AS ts,
                       DATE_FORMAT(created_at, '%d %b, %H:%i') AS time_label
                FROM resource_orders
                ORDER BY created_at DESC, id DESC
                LIMIT 4
            ")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $customer = trim((string) ($r['customer_name'] ?? '')) ?: 'Customer';
                $events[] = [
                    'icon'  => 'fa-cubes',
                    'color' => 'purple',
                    'title' => 'New resource order #' . (int) $r['id'] . ' from ' . $customer,
                    'sub'   => (trim((string) ($r['resource_name'] ?? '')) ?: 'Digital resource') . ' · ৳' . number_format((float) ($r['price'] ?? 0), 0),
                    'url'   => ADMIN_URL . '/resources/orders/' . (int) $r['id'],
                    'ts'    => (int) ($r['ts'] ?? 0),
                    'time'  => (string) ($r['time_label'] ?? ''),
                ];
            }
        } catch (Throwable $e) {
        }

        // New users
        try {
            $rows = $conn->query("
                SELECT id, username, full_name, email, role,
                       UNIX_TIMESTAMP(created_at) AS ts,
                       DATE_FORMAT(created_at, '%d %b, %H:%i') AS time_label
                FROM users
                ORDER BY id DESC
                LIMIT 4
            ")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $name = trim((string) ($r['full_name'] ?? ''));
                if ($name === '') {
                    $name = trim((string) ($r['username'] ?? 'User'));
                }
                $role = strtolower((string) ($r['role'] ?? 'user'));
                $events[] = [
                    'icon'  => 'fa-user-plus',
                    'color' => 'blue',
                    'title' => 'New user registered: ' . $name,
                    'sub'   => trim((string) ($r['email'] ?? '')) . ' · ' . ucfirst($role),
                    'url'   => ADMIN_URL . ($role === 'user' ? '/pages/users.php' : '/pages/administration.php'),
                    'ts'    => (int) ($r['ts'] ?? 0),
                    'time'  => (string) ($r['time_label'] ?? ''),
                ];
            }
        } catch (Throwable $e) {
        }

        // Chats
        try {
            $rows = $conn->query("
                SELECT id, visitor_name, visitor_email, source, status, created_at, last_message_at,
                       UNIX_TIMESTAMP(COALESCE(last_message_at, created_at)) AS ts,
                       DATE_FORMAT(COALESCE(last_message_at, created_at), '%d %b, %H:%i') AS time_label
                FROM chat_conversations
                WHERE source <> 'admin_ai'
                ORDER BY COALESCE(last_message_at, created_at) DESC, id DESC
                LIMIT 4
            ")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $name = trim((string) ($r['visitor_name'] ?? ''));
                if ($name === '') {
                    $name = trim((string) ($r['visitor_email'] ?? ''));
                }
                if ($name === '') {
                    $name = 'Visitor #' . (int) $r['id'];
                }
                $isNew = empty($r['last_message_at']) || ((string) $r['last_message_at'] === (string) $r['created_at']);
                $events[] = [
                    'icon'  => 'fa-comment-dots',
                    'color' => 'purple',
                    'title' => ($isNew ? 'New chat started by ' : 'New chat message from ') . $name,
                    'sub'   => ucfirst(str_replace('_', ' ', (string) ($r['source'] ?? 'frontend'))) . ' · ' . ucfirst((string) ($r['status'] ?? 'open')),
                    'url'   => ADMIN_URL . '/pages/chat_manager.php?conversation=' . (int) $r['id'],
                    'ts'    => (int) ($r['ts'] ?? 0),
                    'time'  => (string) ($r['time_label'] ?? ''),
                ];
            }
        } catch (Throwable $e) {
        }

        // Login activity
        try {
            $rows = $conn->query("
                SELECT username, status, ip_address,
                       UNIX_TIMESTAMP(attempt_time) AS ts,
                       DATE_FORMAT(attempt_time, '%d %b, %H:%i') AS time_label
                FROM login_logs
                ORDER BY id DESC
                LIMIT 4
            ")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $ok = strtolower((string) ($r['status'] ?? '')) === 'success';
                $user = trim((string) ($r['username'] ?? '')) ?: 'Unknown';
                $events[] = [
                    'icon'  => $ok ? 'fa-right-to-bracket' : 'fa-shield-halved',
                    'color' => $ok ? 'green' : 'red',
                    'title' => ($ok ? 'Login: ' : 'Failed login attempt: ') . $user,
                    'sub'   => trim((string) ($r['ip_address'] ?? '')) ?: 'Unknown IP',
                    'url'   => ADMIN_URL . '/pages/login_logs.php',
                    'ts'    => (int) ($r['ts'] ?? 0),
                    'time'  => (string) ($r['time_label'] ?? ''),
                ];
            }
        } catch (Throwable $e) {
        }

        usort($events, static fn ($a, $b) => ($b['ts'] <=> $a['ts']));

        return array_slice($events, 0, $limit);
    }
}

if (! function_exists('dash_live_payload')) {
    function dash_live_payload(PDO $conn): array
    {
        $payload = [
            'ok'           => true,
            'now_ts'       => time(),
            'server_time'  => date('H:i:s'),
            'online'       => 0,
            'online_bots'  => 0,
            'today_visits' => 0,
            'today_unique' => 0,
            'devices'      => [],
            'countries'    => [],
            'live'         => [],
            'chart'        => ['labels' => [], 'human' => [], 'bot' => []],
            'activities'   => [],
        ];

        $dbNow = '';
        try {
            $dbNow = (string) $conn->query('SELECT NOW()')->fetchColumn();
            if ($dbNow !== '') {
                $payload['server_time'] = substr($dbNow, 11, 8);
            }
        } catch (Throwable $e) {
        }

        // Live visitors: active in the last 5 minutes (human only)
        try {
            $rows = $conn->query("
                SELECT ip_address, browser, os, device_type, country_code, country_name, request_path, session_key,
                       UNIX_TIMESTAMP(visited_at) AS ts,
                       TIMESTAMPDIFF(SECOND, visited_at, NOW()) AS seconds_ago
                FROM visitor_logs
                WHERE is_bot = 0 AND visited_at >= (NOW() - INTERVAL 5 MINUTE)
                ORDER BY visited_at DESC, id DESC
                LIMIT 500
            ")->fetchAll(PDO::FETCH_ASSOC);

            $seen = [];
            $deduped = [];
            $devices = [];
            $countries = [];
            foreach ($rows as $r) {
                $key = trim((string) ($r['session_key'] ?? '')) !== ''
                    ? 's:' . $r['session_key']
                    : 'i:' . $r['ip_address'];
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;

                $dev = trim((string) ($r['device_type'] ?? 'Desktop')) ?: 'Desktop';
                $devices[$dev] = ($devices[$dev] ?? 0) + 1;

                $cc = strtoupper(trim((string) ($r['country_code'] ?? ''))) ?: 'UNKNOWN';
                $cn = trim((string) ($r['country_name'] ?? '')) ?: 'Unknown';
                if (! isset($countries[$cc])) {
                    $countries[$cc] = ['code' => $cc, 'name' => $cn, 'count' => 0];
                }
                $countries[$cc]['count']++;

                $deduped[] = [
                    'ip'           => (string) ($r['ip_address'] ?? ''),
                    'browser'      => (string) ($r['browser'] ?? 'Unknown'),
                    'os'           => (string) ($r['os'] ?? 'Unknown'),
                    'device'       => $dev,
                    'country_code' => $cc,
                    'country_name' => $cn,
                    'flag'         => function_exists('visitor_flag_emoji') ? visitor_flag_emoji($cc) : '',
                    'path'         => (string) ($r['request_path'] ?? '/'),
                    'ts'           => (int) ($r['ts'] ?? 0),
                    'seconds_ago'  => max(0, (int) ($r['seconds_ago'] ?? 0)),
                ];
            }

            $payload['online'] = count($deduped);
            $payload['devices'] = $devices;
            usort($countries, static fn ($a, $b) => $b['count'] <=> $a['count']);
            $payload['countries'] = array_slice(array_values($countries), 0, 4);
            $payload['live'] = array_slice($deduped, 0, 10);
        } catch (Throwable $e) {
        }

        // Active bots in last 5 minutes
        try {
            $payload['online_bots'] = (int) $conn->query("
                SELECT COUNT(DISTINCT COALESCE(NULLIF(session_key, ''), ip_address))
                FROM visitor_logs
                WHERE is_bot = 1 AND visited_at >= (NOW() - INTERVAL 5 MINUTE)
            ")->fetchColumn();
        } catch (Throwable $e) {
        }

        // Today's totals
        try {
            $today = $conn->query("
                SELECT COUNT(*) AS visits, COUNT(DISTINCT ip_address) AS uniq
                FROM visitor_logs
                WHERE DATE(visited_at) = CURDATE()
            ")->fetch(PDO::FETCH_ASSOC);
            $payload['today_visits'] = (int) ($today['visits'] ?? 0);
            $payload['today_unique'] = (int) ($today['uniq'] ?? 0);
        } catch (Throwable $e) {
        }

        // 24-hour hourly traffic chart
        try {
            if ($dbNow === '') {
                $dbNow = (string) $conn->query('SELECT NOW()')->fetchColumn();
            }
            $base = new DateTimeImmutable(substr($dbNow, 0, 13) . ':00:00');
            $keys = [];
            $labels = [];
            for ($i = 23; $i >= 0; $i--) {
                $slot = $base->modify('-' . $i . ' hours');
                $keys[] = $slot->format('Y-m-d H');
                $labels[] = $slot->format('H:00');
            }
            $humanMap = [];
            $botMap = [];
            $res = $conn->query("
                SELECT DATE_FORMAT(visited_at, '%Y-%m-%d %H') AS hr,
                       SUM(is_bot = 0) AS human,
                       SUM(is_bot = 1) AS bot
                FROM visitor_logs
                WHERE visited_at >= (NOW() - INTERVAL 24 HOUR)
                GROUP BY hr
            ");
            foreach ($res->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $hr = (string) ($row['hr'] ?? '');
                $humanMap[$hr] = (int) ($row['human'] ?? 0);
                $botMap[$hr] = (int) ($row['bot'] ?? 0);
            }
            $human = [];
            $bot = [];
            foreach ($keys as $k) {
                $human[] = $humanMap[$k] ?? 0;
                $bot[] = $botMap[$k] ?? 0;
            }
            $payload['chart'] = ['labels' => $labels, 'human' => $human, 'bot' => $bot];
        } catch (Throwable $e) {
        }

        $payload['activities'] = dash_recent_activities($conn, 10);
        $payload['now_ts'] = time();

        return $payload;
    }
}

// Real-time live dashboard endpoint (AJAX polling)
if (isset($_GET['ajax']) && $_GET['ajax'] === 'live') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    echo json_encode(dash_live_payload($conn), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$liveData = dash_live_payload($conn);

$page = 'dashboard';
$page_title = 'Command Console';
require_once dirname(__DIR__) . '/includes/header.php';

$dashboard_message = $_SESSION['dashboard_message'] ?? '';
$dashboard_error = $_SESSION['dashboard_error'] ?? '';
unset($_SESSION['dashboard_message'], $_SESSION['dashboard_error']);

$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$scalar = static function (PDO $conn, string $sql, array $params = []) {
    try {
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $val = $stmt->fetchColumn();
        return $val === false ? 0 : $val;
    } catch (Throwable $e) {
        return 0;
    }
};

$adminName = trim((string) ($_SESSION['full_name'] ?? ''));
if ($adminName === '') {
    $adminName = trim((string) ($_SESSION['username'] ?? ''));
}
if ($adminName === '') {
    $adminName = 'Administrator';
}

$currencySymbol = '৳';
try {
    $sym = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'currency_symbol'")->fetchColumn();
    if ($sym !== false && trim((string) $sym) !== '') {
        $currencySymbol = trim((string) $sym);
    }
} catch (Throwable $e) {
}

// Core content counts
$totalServices      = (int) $scalar($conn, "SELECT COUNT(*) FROM services");
$totalTools         = (int) $scalar($conn, "SELECT COUNT(*) FROM tools");
$totalSaas          = (int) $scalar($conn, "SELECT COUNT(*) FROM saas_services");
$totalBlogs         = (int) $scalar($conn, "SELECT COUNT(*) FROM blogs");
$totalTestimonials  = (int) $scalar($conn, "SELECT COUNT(*) FROM testimonials");
$totalSitePages     = (int) $scalar($conn, "SELECT COUNT(*) FROM site_pages");
$totalEnabledPages  = (int) $scalar($conn, "SELECT COUNT(*) FROM site_pages WHERE status = 'enabled'");
$totalUsers         = (int) $scalar($conn, "SELECT COUNT(*) FROM users WHERE role = 'user'");
$totalAdmins        = (int) $scalar($conn, "SELECT COUNT(*) FROM users WHERE role IN ('admin','manager','editor','moderator','support')");

// Order statistics
$orderStats = [
    'total'      => 0,
    'pending'    => 0,
    'processing' => 0,
    'completed'  => 0,
    'cancelled'  => 0,
    'revenue'    => 0.0,
];
$recentOrders = [];
try {
    $allOrders = $conn->query("SELECT id, customer_name, customer_email, service_name, package_name, package_price, order_status, payment_status, created_at FROM service_orders ORDER BY created_at DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
    $orderStats['total'] = count($allOrders);
    foreach ($allOrders as $o) {
        $st = strtolower(trim((string) ($o['order_status'] ?? 'pending')));
        if ($st === '') {
            $st = 'pending';
        }
        if ($st === 'confirmed') {
            $st = 'processing';
        }
        if (in_array($st, ['pending', 'processing', 'completed', 'cancelled'], true)) {
            $orderStats[$st]++;
        }
        $pay = strtolower(trim((string) ($o['payment_status'] ?? '')));
        if ($pay === 'paid' || $st === 'completed') {
            $orderStats['revenue'] += (float) ($o['package_price'] ?? 0);
        }
    }
    $recentOrders = array_slice($allOrders, 0, 5);
} catch (Throwable $e) {
}

// Resource store statistics and recent orders
$resourceStats = [
    'total'           => 0,
    'active'          => 0,
    'orders'          => 0,
    'pending_orders'  => 0,
    'paid_orders'     => 0,
    'revenue'         => 0.0,
    'licenses'        => 0,
    'active_licenses' => 0,
];
$recentResourceOrders = [];
try {
    $allResources = $conn->query("SELECT id, status FROM resources")->fetchAll(PDO::FETCH_ASSOC);
    $resourceStats['total'] = count($allResources);
    foreach ($allResources as $r) {
        if (($r['status'] ?? '') === 'active') {
            $resourceStats['active']++;
        }
    }
} catch (Throwable $e) {
}
try {
    $allResourceOrders = $conn->query("SELECT id, resource_id, customer_name, customer_email, resource_name, price, payment_status, order_status, created_at FROM resource_orders ORDER BY created_at DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
    $resourceStats['orders'] = count($allResourceOrders);
    foreach ($allResourceOrders as $ro) {
        $pay = strtolower(trim((string) ($ro['payment_status'] ?? '')));
        $st  = strtolower(trim((string) ($ro['order_status'] ?? '')));
        if ($pay === 'paid' || $st === 'completed') {
            $resourceStats['paid_orders']++;
            $resourceStats['revenue'] += (float) ($ro['price'] ?? 0);
        } else {
            $resourceStats['pending_orders']++;
        }
    }
    $recentResourceOrders = array_slice($allResourceOrders, 0, 5);
} catch (Throwable $e) {
}
try {
    $licenseRows = $conn->query("SELECT status, COUNT(*) AS c FROM resource_licenses GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($licenseRows as $lr) {
        $resourceStats['licenses'] += (int) ($lr['c'] ?? 0);
        if (strtolower((string) ($lr['status'] ?? '')) === 'active') {
            $resourceStats['active_licenses'] += (int) ($lr['c'] ?? 0);
        }
    }
} catch (Throwable $e) {
}

// Chat statistics and recent conversations
$chatStats = ['total' => 0, 'open' => 0, 'unread' => 0, 'needs_human' => 0];
try {
    $chatStats = chat_stats($conn);
} catch (Throwable $e) {
}

$recentChats = [];
try {
    $recentChats = $conn->query("
        SELECT c.*,
               (SELECT m.message FROM chat_messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_message
        FROM chat_conversations c
        WHERE c.source <> 'admin_ai'
        ORDER BY COALESCE(c.last_message_at, c.created_at) DESC, c.id DESC
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
}

// Recent users
$recentUsers = [];
try {
    $recentUsers = $conn->query("SELECT id, username, full_name, email, role, status, created_at FROM users ORDER BY id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
}

// Recent security logs
$recentLogins = [];
try {
    $recentLogins = $conn->query("SELECT * FROM login_logs ORDER BY id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
}

// Visitor snapshot
$visitorStats = [
    'total'  => (int) $scalar($conn, "SELECT COUNT(*) FROM visitor_logs"),
    'today'  => (int) $scalar($conn, "SELECT COUNT(*) FROM visitor_logs WHERE DATE(visited_at) = CURDATE()"),
    'unique' => (int) $scalar($conn, "SELECT COUNT(DISTINCT ip_address) FROM visitor_logs"),
    'human'  => (int) $scalar($conn, "SELECT COUNT(*) FROM visitor_logs WHERE is_bot = 0"),
];

// System health & pending alerts
$fmtBytes = static function (float $bytes): string {
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 1) . ' GB';
    }
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . ' MB';
    }
    return number_format($bytes / 1024, 1) . ' KB';
};
$relSec = static function (int $seconds): string {
    $seconds = max(0, $seconds);
    if ($seconds < 5) {
        return 'just now';
    }
    if ($seconds < 60) {
        return $seconds . 's ago';
    }
    if ($seconds < 3600) {
        return intdiv($seconds, 60) . 'm ago';
    }
    if ($seconds < 86400) {
        return intdiv($seconds, 3600) . 'h ago';
    }
    return intdiv($seconds, 86400) . 'd ago';
};

$health = [
    'db_ok'         => false,
    'db_ms'         => 0.0,
    'mysql_version' => '',
    'php_version'   => PHP_VERSION,
    'disk_free'     => null,
    'disk_total'    => null,
    'disk_pct'      => null,
    'writable'      => false,
    'alerts'        => [],
];
try {
    $t0 = microtime(true);
    $conn->query('SELECT 1');
    $health['db_ms'] = round((microtime(true) - $t0) * 1000, 2);
    $health['db_ok'] = true;
    $health['mysql_version'] = (string) $conn->query('SELECT VERSION()')->fetchColumn();
} catch (Throwable $e) {
}
$health['writable'] = defined('WRITEPATH') ? is_writable(WRITEPATH) : is_writable(dirname(__DIR__, 3) . '/writable');
$freeSpace = @disk_free_space(FCPATH);
$totalSpace = @disk_total_space(FCPATH);
if ($freeSpace !== false && $totalSpace !== false && $totalSpace > 0) {
    $health['disk_free'] = $freeSpace;
    $health['disk_total'] = $totalSpace;
    $health['disk_pct'] = round(($freeSpace / $totalSpace) * 100, 1);
}
$failedLogins24 = (int) $scalar($conn, "SELECT COUNT(*) FROM login_logs WHERE LOWER(status) = 'failed' AND attempt_time >= (NOW() - INTERVAL 24 HOUR)");
$activeOrders = (int) ($orderStats['pending'] + $orderStats['processing']);
if (! $health['db_ok']) {
    $health['alerts'][] = ['type' => 'danger', 'icon' => 'fa-database', 'text' => 'Database connection failed', 'url' => ADMIN_URL . '/dashboard.php'];
}
if (! $health['writable']) {
    $health['alerts'][] = ['type' => 'danger', 'icon' => 'fa-folder-open', 'text' => 'Writable folder is not writable', 'url' => ADMIN_URL . '/dashboard.php'];
}
if ($activeOrders > 0) {
    $health['alerts'][] = ['type' => 'warning', 'icon' => 'fa-hourglass-half', 'text' => $activeOrders . ' active order' . ($activeOrders === 1 ? '' : 's') . ' awaiting action', 'url' => ADMIN_URL . '/orders'];
}
if ((int) ($resourceStats['pending_orders'] ?? 0) > 0) {
    $health['alerts'][] = ['type' => 'warning', 'icon' => 'fa-cubes', 'text' => (int) $resourceStats['pending_orders'] . ' resource order' . ((int) $resourceStats['pending_orders'] === 1 ? '' : 's') . ' pending', 'url' => ADMIN_URL . '/resources/orders?status=pending'];
}
if ((int) ($chatStats['needs_human'] ?? 0) > 0) {
    $health['alerts'][] = ['type' => 'danger', 'icon' => 'fa-headset', 'text' => (int) $chatStats['needs_human'] . ' conversation' . ((int) $chatStats['needs_human'] === 1 ? '' : 's') . ' need human support', 'url' => ADMIN_URL . '/pages/chat_manager.php?tab=inbox'];
}
if ((int) ($chatStats['unread'] ?? 0) > 0) {
    $health['alerts'][] = ['type' => 'info', 'icon' => 'fa-envelope', 'text' => (int) $chatStats['unread'] . ' unread chat message' . ((int) $chatStats['unread'] === 1 ? '' : 's'), 'url' => ADMIN_URL . '/pages/chat_manager.php'];
}
if ($failedLogins24 > 0) {
    $health['alerts'][] = ['type' => 'warning', 'icon' => 'fa-shield-halved', 'text' => $failedLogins24 . ' failed login attempt' . ($failedLogins24 === 1 ? '' : 's') . ' in last 24h', 'url' => ADMIN_URL . '/pages/login_logs.php'];
}
$disabledPages = max(0, $totalSitePages - $totalEnabledPages);
if ($disabledPages > 0) {
    $health['alerts'][] = ['type' => 'info', 'icon' => 'fa-file-circle-xmark', 'text' => $disabledPages . ' site page' . ($disabledPages === 1 ? '' : 's') . ' disabled', 'url' => ADMIN_URL . '/pages/page_manager.php'];
}

$statusClass = static function (string $status): string {
    $s = strtolower(trim($status));
    if ($s === 'confirmed') {
        $s = 'processing';
    }
    if (in_array($s, ['completed', 'paid', 'active', 'success', 'enabled', 'open'], true)) {
        return 'is-success';
    }
    if (in_array($s, ['processing', 'pending', 'unpaid', 'warning'], true)) {
        return 'is-warning';
    }
    if (in_array($s, ['cancelled', 'failed', 'inactive', 'suspended', 'closed', 'danger'], true)) {
        return 'is-danger';
    }
    return 'is-neutral';
};
$statusLabel = static function (string $status): string {
    $s = strtolower(trim($status));
    if ($s === '') {
        return 'Pending';
    }
    if ($s === 'confirmed') {
        return 'Processing';
    }
    return ucwords(str_replace(['_', '-'], ' ', $s));
};
?>

<div class="main-content">

    <!-- Header -->
    <div class="admin-header reveal" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 1px solid var(--glass-border); flex-wrap: wrap; gap: 15px;">
        <div>
            <h6 style="text-transform: uppercase; letter-spacing: 4px; color: var(--primary); font-weight: 700; font-size: 0.72rem; margin-bottom: 5px;">Control Console</h6>
            <h1 class="text-premium-glow" style="font-size: 2.2rem; font-weight: 900; margin: 0; letter-spacing: -1px;">Dashboard</h1>
            <p style="color: var(--text-muted); font-size: 0.95rem; margin-top: 5px;">Welcome back, <?php echo $h($adminName); ?>. Here is what is happening across NUR LAB.</p>
        </div>

        <div style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
            <div style="background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border); padding: 10px 15px; border-radius: 14px; backdrop-filter: blur(10px); display: flex; align-items: center; gap: 10px;">
                <span id="maintenance-dot" style="width: 8px; height: 8px; border-radius: 50%; background: var(--success); display: inline-block; animation: pulse-green 1.5s infinite;"></span>
                <span id="maintenance-text" style="font-size: 0.78rem; font-weight: 700; color: #fff; text-transform: uppercase;">System Online</span>
            </div>

            <div style="background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border); padding: 10px 20px; border-radius: 14px; text-align: right; backdrop-filter: blur(10px);">
                <div id="live-time" style="font-family: monospace; font-size: 1.2rem; font-weight: 700; color: #fff; letter-spacing: 1px;">00:00:00</div>
                <div id="live-date" style="font-size: 0.7rem; color: var(--text-muted); text-transform: uppercase; margin-top: 2px; font-weight: 600; letter-spacing: 0.5px;"></div>
            </div>
        </div>
    </div>

    <?php if ($dashboard_message): ?>
    <div style="background: rgba(var(--success-rgb), 0.1); border: 1px solid var(--success); color: var(--success); padding: 1rem; border-radius: 12px; margin-bottom: 2rem;">
        <i class="fas fa-check-circle"></i> <?php echo $h($dashboard_message); ?>
    </div>
    <?php elseif ($dashboard_error): ?>
    <div style="background: rgba(var(--danger-rgb), 0.1); border: 1px solid var(--danger); color: var(--danger); padding: 1rem; border-radius: 12px; margin-bottom: 2rem;">
        <i class="fas fa-exclamation-circle"></i> <?php echo $h($dashboard_error); ?>
    </div>
    <?php endif; ?>

    <?php $chatMode = chat_get_mode(); ?>
    <!-- Chat Mode Switcher -->
    <div class="glass-card dash-chat-mode">
        <div class="dash-chat-mode-row">
            <div class="dash-chat-mode-info">
                <h3><i class="fas fa-toggle-on me-2 text-primary"></i> Chat Mode</h3>
                <p>Current mode: <strong><?php echo $chatMode === 'ai' ? 'AI Mode' : 'Admin Mode'; ?></strong> — <?php echo $chatMode === 'ai' ? 'AI handles all conversations.' : 'AI + Admin both active.'; ?></p>
            </div>
            <form method="post" action="<?php echo ADMIN_URL; ?>/dashboard.php" class="dash-chat-mode-form">
                <input type="hidden" name="action" value="save_chat_mode">
                <button type="submit" name="chat_mode" value="ai" class="dash-mode-btn <?php echo $chatMode === 'ai' ? 'is-active' : ''; ?>" title="AI handles all conversations, including human support requests">
                    <i class="fas fa-robot"></i> AI Mode
                </button>
                <button type="submit" name="chat_mode" value="admin" class="dash-mode-btn <?php echo $chatMode === 'admin' ? 'is-active' : ''; ?>" title="AI + Admin both active; human support requests notify admin">
                    <i class="fas fa-user-shield"></i> Admin Mode
                </button>
            </form>
            <a href="<?php echo ADMIN_URL; ?>/pages/chat_manager.php" class="dash-chat-mode-link">Open Chat Manager <i class="fas fa-arrow-right"></i></a>
        </div>
    </div>

    <!-- Order KPI Cards -->
    <div class="dash-kpi-grid">
        <a href="<?php echo $h(ADMIN_URL . '/orders'); ?>" class="glass-card dash-kpi">
            <span class="dash-icon blue"><i class="fas fa-shopping-basket"></i></span>
            <span class="dash-kpi-body">
                <span class="dash-kpi-label">Total Orders</span>
                <span class="dash-kpi-value"><?php echo (int) $orderStats['total']; ?></span>
                <span class="dash-kpi-sub">All service orders</span>
            </span>
        </a>
        <a href="<?php echo $h(ADMIN_URL . '/orders?status=processing'); ?>" class="glass-card dash-kpi">
            <span class="dash-icon amber"><i class="fas fa-hourglass-half"></i></span>
            <span class="dash-kpi-body">
                <span class="dash-kpi-label">Active Orders</span>
                <span class="dash-kpi-value"><?php echo (int) ($orderStats['pending'] + $orderStats['processing']); ?></span>
                <span class="dash-kpi-sub"><?php echo (int) $orderStats['pending']; ?> pending &middot; <?php echo (int) $orderStats['processing']; ?> processing</span>
            </span>
        </a>
        <a href="<?php echo $h(ADMIN_URL . '/orders?status=completed'); ?>" class="glass-card dash-kpi">
            <span class="dash-icon green"><i class="fas fa-circle-check"></i></span>
            <span class="dash-kpi-body">
                <span class="dash-kpi-label">Completed Orders</span>
                <span class="dash-kpi-value"><?php echo (int) $orderStats['completed']; ?></span>
                <span class="dash-kpi-sub">Delivered orders</span>
            </span>
        </a>
        <a href="<?php echo $h(ADMIN_URL . '/orders'); ?>" class="glass-card dash-kpi">
            <span class="dash-icon red"><i class="fas fa-wallet"></i></span>
            <span class="dash-kpi-body">
                <span class="dash-kpi-label">Revenue</span>
                <span class="dash-kpi-value"><?php echo $h($currencySymbol . number_format((float) $orderStats['revenue'] + (float) $resourceStats['revenue'], 0)); ?></span>
                <span class="dash-kpi-sub"><?php echo (float) $resourceStats['revenue'] > 0 ? 'Services ' . $h($currencySymbol . number_format((float) $orderStats['revenue'], 0)) . ' · Resources ' . $h($currencySymbol . number_format((float) $resourceStats['revenue'], 0)) : 'Paid & completed orders'; ?></span>
            </span>
        </a>
    </div>

    <!-- Resource Store KPIs -->
    <div class="dash-subhead">
        <h2><i class="fas fa-cubes me-2 text-primary"></i> Resource Store</h2>
        <a href="<?php echo $h(ADMIN_URL . '/resources'); ?>">Manage Resources <i class="fas fa-arrow-right"></i></a>
    </div>
    <div class="dash-kpi-grid">
        <a href="<?php echo $h(ADMIN_URL . '/resources'); ?>" class="glass-card dash-kpi">
            <span class="dash-icon purple"><i class="fas fa-cubes"></i></span>
            <span class="dash-kpi-body">
                <span class="dash-kpi-label">Total Resources</span>
                <span class="dash-kpi-value"><?php echo (int) $resourceStats['total']; ?></span>
                <span class="dash-kpi-sub"><?php echo (int) $resourceStats['active']; ?> active &middot; <?php echo max(0, (int) $resourceStats['total'] - (int) $resourceStats['active']); ?> inactive</span>
            </span>
        </a>
        <a href="<?php echo $h(ADMIN_URL . '/resources/orders'); ?>" class="glass-card dash-kpi">
            <span class="dash-icon blue"><i class="fas fa-cart-shopping"></i></span>
            <span class="dash-kpi-body">
                <span class="dash-kpi-label">Resource Orders</span>
                <span class="dash-kpi-value"><?php echo (int) $resourceStats['orders']; ?></span>
                <span class="dash-kpi-sub"><?php echo (int) $resourceStats['pending_orders']; ?> pending &middot; <?php echo (int) $resourceStats['paid_orders']; ?> paid</span>
            </span>
        </a>
        <a href="<?php echo $h(ADMIN_URL . '/resources/licenses'); ?>" class="glass-card dash-kpi">
            <span class="dash-icon amber"><i class="fas fa-key"></i></span>
            <span class="dash-kpi-body">
                <span class="dash-kpi-label">Licenses Issued</span>
                <span class="dash-kpi-value"><?php echo (int) $resourceStats['licenses']; ?></span>
                <span class="dash-kpi-sub"><?php echo (int) $resourceStats['active_licenses']; ?> active license keys</span>
            </span>
        </a>
        <a href="<?php echo $h(ADMIN_URL . '/resources/orders?status=paid'); ?>" class="glass-card dash-kpi">
            <span class="dash-icon green"><i class="fas fa-sack-dollar"></i></span>
            <span class="dash-kpi-body">
                <span class="dash-kpi-label">Resource Revenue</span>
                <span class="dash-kpi-value"><?php echo $h($currencySymbol . number_format((float) $resourceStats['revenue'], 0)); ?></span>
                <span class="dash-kpi-sub">Paid resource orders</span>
            </span>
        </a>
    </div>

    <!-- Content & Activity Counts -->
    <?php
    $statCards = [
        ['Users', $totalUsers, 'fa-user-group', 'blue', ADMIN_URL . '/pages/users.php', 'Registered customers'],
        ['Admins', $totalAdmins, 'fa-user-shield', 'amber', ADMIN_URL . '/pages/administration.php', 'Admin accounts'],
        ['Services', $totalServices, 'fa-cubes', 'blue', ADMIN_URL . '/pages/services.php', 'Listed services'],
        ['Tools', $totalTools, 'fa-toolbox', 'purple', ADMIN_URL . '/pages/tools.php', 'Free tools'],
        ['SaaS Services', $totalSaas, 'fa-rocket', 'purple', ADMIN_URL . '/pages/saas-service.php', 'External products'],
        ['Site Pages', $totalEnabledPages . ' / ' . $totalSitePages, 'fa-file-lines', 'green', ADMIN_URL . '/pages/page_manager.php', 'Enabled pages'],
        ['Blogs', $totalBlogs, 'fa-feather-pointed', 'green', ADMIN_URL . '/pages/blogs.php', 'Posts & drafts'],
        ['Testimonials', $totalTestimonials, 'fa-quote-left', 'pink', ADMIN_URL . '/pages/testimonials.php', 'Client feedback'],
        ['Chats', (int) ($chatStats['total'] ?? 0), 'fa-comments', 'blue', ADMIN_URL . '/pages/chat_manager.php', ((int) ($chatStats['unread'] ?? 0)) > 0 ? (int) $chatStats['unread'] . ' unread' : 'No unread messages'],
        ['Visitors', $visitorStats['total'], 'fa-chart-line', 'green', ADMIN_URL . '/pages/visitor_ips.php', $visitorStats['today'] . ' visits today'],
    ];
    ?>
    <div class="dash-content-grid">
        <?php foreach ($statCards as [$label, $value, $icon, $color, $url, $sub]): ?>
        <a href="<?php echo $h($url); ?>" class="glass-card dash-stat-card">
            <span class="dash-icon <?php echo $h($color); ?>"><i class="fas <?php echo $h($icon); ?>"></i></span>
            <span class="dash-stat-body">
                <span class="dash-stat-label"><?php echo $h($label); ?></span>
                <span class="dash-stat-value"><?php echo $h($value); ?></span>
                <span class="dash-stat-sub"><?php echo $h($sub); ?></span>
            </span>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Live Visitors + System Health -->
    <div class="dash-live-grid">
        <div class="glass-card dash-card dash-live-card" id="liveVisitorsCard">
            <div class="dash-card-head">
                <h3><span class="dash-live-dot"></span> Live Visitors <span class="dash-live-tag">Live</span></h3>
                <a href="<?php echo $h(ADMIN_URL . '/pages/visitor_ips.php'); ?>">Visitor Tracking <i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="dash-live-top">
                <div class="dash-live-count-wrap">
                    <div class="dash-live-count" id="dashLiveCount"><?php echo (int) $liveData['online']; ?></div>
                    <div class="dash-live-count-label">
                        <strong>visitors online right now</strong>
                        <span>Active in the last 5 minutes &middot; updated <span id="dashLiveUpdated"><?php echo $h($liveData['server_time']); ?></span></span>
                    </div>
                </div>
                <div class="dash-live-chips" id="dashLiveChips">
                    <?php foreach ($liveData['devices'] as $devName => $devCount): ?>
                    <span class="dash-live-chip"><i class="fas <?php echo strtolower((string) $devName) === 'mobile' ? 'fa-mobile-screen' : (strtolower((string) $devName) === 'tablet' ? 'fa-tablet-screen-button' : 'fa-desktop'); ?>"></i><?php echo $h($devName); ?> <?php echo (int) $devCount; ?></span>
                    <?php endforeach; ?>
                    <?php foreach ($liveData['countries'] as $ct): ?>
                    <span class="dash-live-chip"><span><?php echo $h($ct['flag'] ?? '🌐'); ?></span><?php echo $h($ct['name']); ?> <?php echo (int) $ct['count']; ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="dash-live-list" id="dashLiveList">
                <?php if (empty($liveData['live'])): ?>
                <div class="dash-empty">No visitors online right now. Live data refreshes automatically.</div>
                <?php else: ?>
                    <?php foreach ($liveData['live'] as $lv): ?>
                    <div class="dash-live-row">
                        <span class="dash-live-flag"><?php echo $h($lv['flag'] ?: '🌐'); ?></span>
                        <div class="dash-live-row-main">
                            <div class="dash-live-row-title"><?php echo $h($lv['path']); ?></div>
                            <div class="dash-live-row-sub"><?php echo $h($lv['country_name']); ?> &middot; <?php echo $h($lv['browser'] . ' · ' . $lv['device']); ?></div>
                        </div>
                        <span class="dash-live-ago" data-rel-ts="<?php echo (int) $lv['ts']; ?>"><?php echo $h($relSec((int) $lv['seconds_ago'])); ?></span>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="dash-live-foot">
                <span>Today: <strong id="dashLiveToday"><?php echo (int) $liveData['today_visits']; ?></strong> visits &middot; <strong id="dashLiveTodayUnique"><?php echo (int) $liveData['today_unique']; ?></strong> unique</span>
                <span id="dashLiveBots"><?php echo (int) $liveData['online_bots']; ?> bot(s) active now</span>
            </div>
        </div>

        <div class="glass-card dash-card dash-health-card">
            <div class="dash-card-head">
                <h3><i class="fas fa-heart-pulse me-2 text-primary"></i> System Health</h3>
                <?php $healthOk = $health['db_ok'] && $health['writable'] && empty($health['alerts']); ?>
                <span class="dash-badge <?php echo $healthOk ? 'is-success' : (($health['db_ok'] && $health['writable']) ? 'is-warning' : 'is-danger'); ?>">
                    <?php echo $healthOk ? 'Operational' : count($health['alerts']) . ' alert' . (count($health['alerts']) === 1 ? '' : 's'); ?>
                </span>
            </div>
            <div class="dash-health-grid">
                <div class="dash-health-item <?php echo $health['db_ok'] ? 'is-ok' : 'is-bad'; ?>">
                    <i class="fas fa-database"></i>
                    <div class="dash-health-meta">
                        <div class="dash-health-label">Database</div>
                        <div class="dash-health-value"><?php echo $health['db_ok'] ? 'Connected · ' . $h(number_format((float) $health['db_ms'], 1)) . ' ms' : 'Disconnected'; ?></div>
                    </div>
                </div>
                <div class="dash-health-item is-ok">
                    <i class="fas fa-code"></i>
                    <div class="dash-health-meta">
                        <div class="dash-health-label">PHP Version</div>
                        <div class="dash-health-value"><?php echo $h($health['php_version']); ?></div>
                    </div>
                </div>
                <div class="dash-health-item <?php echo $health['db_ok'] ? 'is-ok' : 'is-bad'; ?>">
                    <i class="fas fa-server"></i>
                    <div class="dash-health-meta">
                        <div class="dash-health-label">MySQL</div>
                        <div class="dash-health-value"><?php echo $h($health['mysql_version'] !== '' ? preg_replace('/-.*$/', '', $health['mysql_version']) : '—'); ?></div>
                    </div>
                </div>
                <div class="dash-health-item <?php echo $health['writable'] ? 'is-ok' : 'is-bad'; ?>">
                    <i class="fas fa-folder-open"></i>
                    <div class="dash-health-meta">
                        <div class="dash-health-label">Writable Folder</div>
                        <div class="dash-health-value"><?php echo $health['writable'] ? 'Writable' : 'Not writable'; ?></div>
                    </div>
                </div>
                <div class="dash-health-item <?php echo ($health['disk_pct'] !== null && $health['disk_pct'] < 10) ? 'is-bad' : 'is-ok'; ?>">
                    <i class="fas fa-hard-drive"></i>
                    <div class="dash-health-meta">
                        <div class="dash-health-label">Disk Free</div>
                        <div class="dash-health-value"><?php echo $health['disk_free'] !== null ? $h($fmtBytes((float) $health['disk_free'])) . ' free' : 'Unavailable'; ?></div>
                    </div>
                </div>
                <div class="dash-health-item is-ok">
                    <i class="fas fa-robot"></i>
                    <div class="dash-health-meta">
                        <div class="dash-health-label">Chat Mode</div>
                        <div class="dash-health-value"><?php echo $chatMode === 'ai' ? 'AI Mode' : 'Admin Mode'; ?></div>
                    </div>
                </div>
                <div class="dash-health-item is-ok">
                    <i class="fas fa-bolt"></i>
                    <div class="dash-health-meta">
                        <div class="dash-health-label">Cache Engine</div>
                        <div class="dash-health-value"><?php
                        $cacheEngineLabel = 'File Cache';
                        try {
                            $cacheConfig = function_exists('config') ? config(\Config\Cache::class) : null;
                            $cacheHandler = strtolower((string) ($cacheConfig->handler ?? 'file'));
                            if ($cacheHandler === 'redis') {
                                $cacheEngineLabel = 'Redis';
                            } elseif ($cacheHandler === 'predis') {
                                $cacheEngineLabel = 'Predis';
                            }
                        } catch (Throwable $e) {
                        }
                        echo $h($cacheEngineLabel);
                        ?></div>
                    </div>
                </div>
                <div class="dash-health-item <?php echo (int) $resourceStats['total'] > 0 ? 'is-ok' : ''; ?>">
                    <i class="fas fa-cubes"></i>
                    <div class="dash-health-meta">
                        <div class="dash-health-label">Resource Store</div>
                        <div class="dash-health-value"><?php echo (int) $resourceStats['active']; ?> active / <?php echo (int) $resourceStats['total']; ?> total</div>
                    </div>
                </div>
            </div>
            <div class="dash-alerts">
                <?php if (empty($health['alerts'])): ?>
                <div class="dash-alert-item is-ok"><i class="fas fa-circle-check"></i> <span>No pending alerts — everything looks good.</span></div>
                <?php else: ?>
                    <?php foreach ($health['alerts'] as $alert): ?>
                    <a href="<?php echo $h($alert['url']); ?>" class="dash-alert-item is-<?php echo $h($alert['type']); ?>">
                        <i class="fas <?php echo $h($alert['icon']); ?>"></i>
                        <span><?php echo $h($alert['text']); ?></span>
                        <i class="fas fa-chevron-right"></i>
                    </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Visitor Traffic Chart -->
    <div class="glass-card dash-card dash-chart-card">
        <div class="dash-card-head">
            <h3><i class="fas fa-chart-area me-2 text-primary"></i> Visitor Traffic <span class="dash-live-tag">Last 24 Hours</span></h3>
            <div class="dash-chart-legend">
                <span><i class="dot human"></i>Human</span>
                <span><i class="dot bot"></i>Bot</span>
                <a href="<?php echo $h(ADMIN_URL . '/pages/visitor_report.php'); ?>">Visitor Report <i class="fas fa-arrow-right"></i></a>
            </div>
        </div>
        <div class="dash-chart-wrap" id="dashTrafficChartWrap">
            <canvas id="dashTrafficChart"></canvas>
        </div>
    </div>

    <!-- Main Dashboard Columns -->
    <div class="dash-main-grid">
        <div class="dash-col">

            <!-- Live Activity -->
            <div class="glass-card dash-card">
                <div class="dash-card-head">
                    <h3><i class="fas fa-wave-square me-2 text-primary"></i> Live Activity <span class="dash-live-tag">Live</span></h3>
                    <a href="<?php echo $h(ADMIN_URL . '/pages/login_logs.php'); ?>">View Logs <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="dash-list" id="dashActivityList">
                    <?php if (empty($liveData['activities'])): ?>
                    <div class="dash-empty">No recent activity yet.</div>
                    <?php else: ?>
                        <?php foreach ($liveData['activities'] as $act): ?>
                        <a href="<?php echo $h($act['url']); ?>" class="dash-row dash-activity-row">
                            <span class="dash-activity-icon is-<?php echo $h($act['color']); ?>"><i class="fas <?php echo $h($act['icon']); ?>"></i></span>
                            <div class="dash-row-main">
                                <div class="dash-row-title"><?php echo $h($act['title']); ?></div>
                                <div class="dash-row-sub"><?php echo $h($act['sub']); ?></div>
                            </div>
                            <div class="dash-row-right">
                                <span class="dash-activity-time" data-rel-ts="<?php echo (int) $act['ts']; ?>" title="<?php echo $h($act['time']); ?>"><?php echo $h($relSec(max(0, (int) $liveData['now_ts'] - (int) $act['ts']))); ?></span>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Service Orders -->
            <div class="glass-card dash-card">
                <div class="dash-card-head">
                    <h3><i class="fas fa-shopping-bag me-2 text-primary"></i> Recent Service Orders</h3>
                    <a href="<?php echo $h(ADMIN_URL . '/orders'); ?>">View All <i class="fas fa-arrow-right"></i></a>
                </div>
                <?php if (empty($recentOrders)): ?>
                <div class="dash-empty">No service orders yet.</div>
                <?php else: ?>
                <div class="dash-list">
                    <?php foreach ($recentOrders as $order):
                        $orderId       = (int) $order['id'];
                        $orderStatus   = (string) ($order['order_status'] ?? 'pending');
                        $paymentStatus = (string) ($order['payment_status'] ?? 'unpaid');
                        $created       = ! empty($order['created_at']) ? date('d M Y, h:i A', strtotime((string) $order['created_at'])) : '-';
                    ?>
                    <a href="<?php echo $h(ADMIN_URL . '/orders/' . $orderId); ?>" class="dash-row">
                        <div class="dash-row-main">
                            <div class="dash-row-title">#<?php echo $orderId; ?> &middot; <?php echo $h($order['customer_name'] ?? 'Customer'); ?></div>
                            <div class="dash-row-sub">
                                <?php echo $h($order['service_name'] ?? '-'); ?>
                                <?php if (! empty($order['package_name'])): ?>&middot; <?php echo $h($order['package_name']); ?><?php endif; ?>
                                &middot; <?php echo $h($created); ?>
                            </div>
                        </div>
                        <div class="dash-row-right">
                            <div class="dash-row-title"><?php echo $h($currencySymbol . number_format((float) ($order['package_price'] ?? 0), 0)); ?></div>
                            <div class="dash-badge-row">
                                <span class="dash-badge <?php echo $statusClass($orderStatus); ?>"><?php echo $h($statusLabel($orderStatus)); ?></span>
                                <span class="dash-badge <?php echo $statusClass($paymentStatus); ?>"><?php echo $h($statusLabel($paymentStatus)); ?></span>
                            </div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Recent Resource Orders -->
            <div class="glass-card dash-card">
                <div class="dash-card-head">
                    <h3><i class="fas fa-cubes me-2 text-primary"></i> Recent Resource Orders</h3>
                    <a href="<?php echo $h(ADMIN_URL . '/resources/orders'); ?>">View all orders <i class="fas fa-arrow-right"></i></a>
                </div>
                <?php if (empty($recentResourceOrders)): ?>
                <div class="dash-empty">No resource orders yet.</div>
                <?php else: ?>
                <div class="dash-list">
                    <?php foreach ($recentResourceOrders as $ro):
                        $roId          = (int) $ro['id'];
                        $roResourceId  = (int) ($ro['resource_id'] ?? 0);
                        $roPayStatus   = (string) ($ro['payment_status'] ?? 'pending');
                        $roOrderStatus = (string) ($ro['order_status'] ?? 'pending');
                        $roCreated     = ! empty($ro['created_at']) ? date('d M Y, h:i A', strtotime((string) $ro['created_at'])) : '-';
                        $roUrl         = ADMIN_URL . '/resources/orders/' . $roId;
                    ?>
                    <a href="<?php echo $h($roUrl); ?>" class="dash-row">
                        <span class="dash-activity-icon is-purple"><i class="fas fa-cube"></i></span>
                        <div class="dash-row-main">
                            <div class="dash-row-title">#<?php echo $roId; ?> &middot; <?php echo $h($ro['resource_name'] ?? 'Resource'); ?></div>
                            <div class="dash-row-sub">
                                <?php echo $h(trim((string) ($ro['customer_name'] ?? '')) ?: 'Customer'); ?>
                                &middot; <?php echo $h($roCreated); ?>
                            </div>
                        </div>
                        <div class="dash-row-right">
                            <div class="dash-row-title"><?php echo $h($currencySymbol . number_format((float) ($ro['price'] ?? 0), 0)); ?></div>
                            <div class="dash-badge-row">
                                <span class="dash-badge <?php echo $statusClass($roOrderStatus); ?>"><?php echo $h($statusLabel($roOrderStatus)); ?></span>
                                <span class="dash-badge <?php echo $statusClass($roPayStatus); ?>"><?php echo $h($statusLabel($roPayStatus)); ?></span>
                            </div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Recent Chats -->
            <div class="glass-card dash-card">
                <div class="dash-card-head">
                    <h3>
                        <i class="fas fa-comments me-2 text-primary"></i> Recent Chats
                        <?php if ((int) ($chatStats['unread'] ?? 0) > 0): ?>
                        <span class="dash-badge is-danger" style="margin-left:6px;"><?php echo (int) $chatStats['unread']; ?> unread</span>
                        <?php endif; ?>
                    </h3>
                    <a href="<?php echo $h(ADMIN_URL . '/pages/chat_manager.php'); ?>">Open Chat Manager <i class="fas fa-arrow-right"></i></a>
                </div>
                <?php if (empty($recentChats)): ?>
                <div class="dash-empty">No conversations yet.</div>
                <?php else: ?>
                <div class="dash-list">
                    <?php foreach ($recentChats as $chat):
                        $chatId      = (int) $chat['id'];
                        $visitorName = trim((string) ($chat['visitor_name'] ?? ''));
                        if ($visitorName === '') { $visitorName = trim((string) ($chat['visitor_email'] ?? '')); }
                        if ($visitorName === '') { $visitorName = 'Visitor #' . $chatId; }
                        $sourceLabel = function_exists('chat_source_label') ? chat_source_label((string) ($chat['source'] ?? 'frontend')) : ucfirst((string) ($chat['source'] ?? 'frontend'));
                        $lastMsg     = trim((string) ($chat['last_message'] ?? ''));
                        $lastAtRaw   = ! empty($chat['last_message_at']) ? $chat['last_message_at'] : ($chat['created_at'] ?? '');
                        $lastAt      = $lastAtRaw ? date('d M, H:i', strtotime((string) $lastAtRaw)) : '-';
                        $unread      = (int) ($chat['unread_admin'] ?? 0);
                        $needsHuman  = (int) ($chat['needs_human'] ?? 0) === 1;
                        $chatStatus  = (string) ($chat['status'] ?? 'open');
                    ?>
                    <a href="<?php echo $h(ADMIN_URL . '/pages/chat_manager.php?conversation=' . $chatId); ?>" class="dash-row">
                        <div class="dash-row-main">
                            <div class="dash-row-title">
                                <?php echo $h($visitorName); ?>
                                <span class="dash-badge is-neutral" style="margin-left:4px;"><?php echo $h($sourceLabel); ?></span>
                            </div>
                            <div class="dash-row-sub"><?php echo $h($lastMsg !== '' ? mb_strimwidth($lastMsg, 0, 90, '...') : 'No messages yet'); ?></div>
                        </div>
                        <div class="dash-row-right">
                            <div class="dash-row-sub" style="margin-top:0;"><?php echo $h($lastAt); ?></div>
                            <div class="dash-badge-row">
                                <?php if ($unread > 0): ?><span class="dash-badge is-danger"><?php echo $unread; ?> unread</span><?php endif; ?>
                                <?php if ($needsHuman): ?><span class="dash-badge is-warning">Human support</span><?php endif; ?>
                                <span class="dash-badge <?php echo $statusClass($chatStatus); ?>"><?php echo $h($statusLabel($chatStatus)); ?></span>
                            </div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Recent Users -->
            <div class="glass-card dash-card">
                <div class="dash-card-head">
                    <h3><i class="fas fa-user-group me-2 text-primary"></i> Recent Users</h3>
                    <a href="<?php echo $h(ADMIN_URL . '/pages/users.php'); ?>">Manage Users <i class="fas fa-arrow-right"></i></a>
                </div>
                <?php if (empty($recentUsers)): ?>
                <div class="dash-empty">No users found.</div>
                <?php else: ?>
                <div class="dash-list">
                    <?php foreach ($recentUsers as $u):
                        $role       = strtolower((string) ($u['role'] ?? 'user'));
                        $isCustomer = $role === 'user';
                        $userUrl    = ADMIN_URL . ($isCustomer ? '/pages/users.php' : '/pages/administration.php');
                        $name       = trim((string) ($u['full_name'] ?? ''));
                        if ($name === '') { $name = trim((string) ($u['username'] ?? 'User')); }
                        $initial    = strtoupper(mb_substr($name, 0, 1));
                        $joined     = ! empty($u['created_at']) ? date('d M Y', strtotime((string) $u['created_at'])) : '-';
                        $userStatus = (string) ($u['status'] ?? 'active');
                    ?>
                    <a href="<?php echo $h($userUrl); ?>" class="dash-row">
                        <span class="dash-avatar"><?php echo $h($initial); ?></span>
                        <div class="dash-row-main">
                            <div class="dash-row-title"><?php echo $h($name); ?> <span style="color:var(--text-muted); font-weight:500;">@<?php echo $h($u['username'] ?? ''); ?></span></div>
                            <div class="dash-row-sub"><?php echo $h($u['email'] ?? '-'); ?> &middot; Joined <?php echo $h($joined); ?></div>
                        </div>
                        <div class="dash-row-right">
                            <div class="dash-badge-row">
                                <span class="dash-badge is-neutral"><?php echo $h($statusLabel($role)); ?></span>
                                <span class="dash-badge <?php echo $statusClass($userStatus); ?>"><?php echo $h($statusLabel($userStatus)); ?></span>
                            </div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="dash-col">

            <!-- Quick Actions -->
            <div class="glass-card dash-card">
                <div class="dash-card-head">
                    <h3><i class="fas fa-bolt me-2 text-primary"></i> Quick Actions</h3>
                </div>
                <?php
                $quickActions = [
                    ['Service Orders', ADMIN_URL . '/orders', 'fa-shopping-basket', false],
                    ['Resources', ADMIN_URL . '/resources', 'fa-cubes', false],
                    ['Resource Orders', ADMIN_URL . '/resources/orders', 'fa-cart-shopping', false],
                    ['Add Resource', ADMIN_URL . '/resources/create', 'fa-square-plus', false],
                    ['Licenses', ADMIN_URL . '/resources/licenses', 'fa-key', false],
                    ['Chat Manager', ADMIN_URL . '/pages/chat_manager.php', 'fa-comments', false],
                    ['Users Manage', ADMIN_URL . '/pages/users.php', 'fa-user-group', false],
                    ['Services', ADMIN_URL . '/pages/services.php', 'fa-cubes', false],
                    ['Tools Manager', ADMIN_URL . '/pages/tools.php', 'fa-toolbox', false],
                    ['Page Manager', ADMIN_URL . '/pages/page_manager.php', 'fa-file-lines', false],
                    ['Blogs', ADMIN_URL . '/pages/blogs.php', 'fa-feather-pointed', false],
                    ['SaaS Service', ADMIN_URL . '/pages/saas-service.php', 'fa-rocket', false],
                    ['Visitor Tracking', ADMIN_URL . '/pages/visitor_ips.php', 'fa-chart-line', false],
                    ['Email Automation', ADMIN_URL . '/pages/automation.php', 'fa-envelope-open-text', false],
                    ['New Service', ADMIN_URL . '/pages/services.php?action=add', 'fa-plus', false],
                    ['New Blog', ADMIN_URL . '/pages/blogs.php?action=add', 'fa-pen-nib', false],
                    ['Settings', ADMIN_URL . '/pages/settings.php', 'fa-gears', false],
                    ['Live Meetings', ADMIN_URL . '/pages/meetings.php', 'fa-video', false],
                    ['Visit Website', SITE_URL, 'fa-globe', true],
                ];
                ?>
                <div class="dash-quick-grid">
                    <?php foreach ($quickActions as [$label, $url, $icon, $external]): ?>
                    <a href="<?php echo $h($url); ?>" class="dash-quick-link"<?php echo $external ? ' target="_blank" rel="noopener"' : ''; ?>>
                        <i class="fas <?php echo $h($icon); ?>"></i>
                        <span><?php echo $h($label); ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Traffic Snapshot -->
            <div class="glass-card dash-card">
                <div class="dash-card-head">
                    <h3><i class="fas fa-chart-line me-2 text-primary"></i> Traffic Snapshot</h3>
                    <a href="<?php echo $h(ADMIN_URL . '/pages/visitor_ips.php'); ?>">Visitor Tracking <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="dash-traffic-grid">
                    <div class="dash-traffic-item">
                        <div class="dash-traffic-label">Today</div>
                        <div class="dash-traffic-value"><?php echo (int) $visitorStats['today']; ?></div>
                    </div>
                    <div class="dash-traffic-item">
                        <div class="dash-traffic-label">Total Visits</div>
                        <div class="dash-traffic-value"><?php echo (int) $visitorStats['total']; ?></div>
                    </div>
                    <div class="dash-traffic-item">
                        <div class="dash-traffic-label">Unique IPs</div>
                        <div class="dash-traffic-value"><?php echo (int) $visitorStats['unique']; ?></div>
                    </div>
                    <div class="dash-traffic-item">
                        <div class="dash-traffic-label">Human Visits</div>
                        <div class="dash-traffic-value"><?php echo (int) $visitorStats['human']; ?></div>
                    </div>
                </div>
            </div>

            <!-- Security Monitor -->
            <div class="glass-card dash-card">
                <div class="dash-card-head">
                    <h3><i class="fas fa-shield-halved me-2 text-primary"></i> Security Monitor</h3>
                    <a href="<?php echo $h(ADMIN_URL . '/pages/login_logs.php'); ?>">View All <i class="fas fa-arrow-right"></i></a>
                </div>
                <?php if (empty($recentLogins)): ?>
                <div class="dash-empty">No login activity yet.</div>
                <?php else: ?>
                <div class="dash-list">
                    <?php foreach ($recentLogins as $login):
                        $loginStatus = (string) ($login['status'] ?? '');
                        $loginTime   = ! empty($login['attempt_time']) ? $login['attempt_time'] : ($login['created_at'] ?? '');
                        $timeLabel   = $loginTime ? date('d M, H:i', strtotime((string) $loginTime)) : '-';
                    ?>
                    <div class="dash-row" style="cursor: default;">
                        <div class="dash-row-main">
                            <div class="dash-row-title"><?php echo $h($login['username'] ?? '-'); ?></div>
                            <div class="dash-row-sub"><?php echo $h($login['ip_address'] ?? '-'); ?> &middot; <?php echo $h($timeLabel); ?></div>
                        </div>
                        <span class="dash-badge <?php echo strtolower($loginStatus) === 'success' ? 'is-success' : 'is-danger'; ?>"><?php echo $h($statusLabel($loginStatus)); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// Live Clock
function updateDashboardTime() {
    const clock = document.getElementById('live-time');
    const calendar = document.getElementById('live-date');
    if (!clock || !calendar) return;

    const now = new Date();

    let hours = now.getHours();
    const ampm = hours >= 12 ? 'PM' : 'AM';
    hours = hours % 12;
    hours = hours ? hours : 12;
    let minutes = now.getMinutes();
    let seconds = now.getSeconds();
    hours = hours < 10 ? '0' + hours : hours;
    minutes = minutes < 10 ? '0' + minutes : minutes;
    seconds = seconds < 10 ? '0' + seconds : seconds;
    clock.innerText = `${hours}:${minutes}:${seconds} ${ampm}`;

    const days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    calendar.innerText = `${days[now.getDay()]}, ${months[now.getMonth()]} ${now.getDate()}, ${now.getFullYear()}`;
}
setInterval(updateDashboardTime, 1000);
updateDashboardTime();

// Live Dashboard: real-time visitors, traffic chart & activity feed
(function () {
    const LIVE_URL = <?php echo json_encode(ADMIN_URL . '/dashboard.php?ajax=live'); ?>;
    const INITIAL = <?php echo json_encode($liveData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const POLL_MS = 5000;
    let liveData = INITIAL || {};
    let trafficChart = null;
    let lastOnline = Number(liveData.online || 0);
    let polling = false;

    const $ = (sel) => document.querySelector(sel);

    function esc(v) {
        return String(v == null ? '' : v)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function flagEmoji(code) {
        code = String(code || '').toUpperCase();
        if (code === 'LOCAL') return '🏠';
        if (!/^[A-Z]{2}$/.test(code)) return '🌐';
        try {
            return String.fromCodePoint(0x1F1E6 + code.charCodeAt(0) - 65, 0x1F1E6 + code.charCodeAt(1) - 65);
        } catch (e) {
            return '🌐';
        }
    }

    function relFromTs(ts) {
        const diff = Math.max(0, Math.floor(Date.now() / 1000) - Number(ts || 0));
        if (diff < 5) return 'just now';
        if (diff < 60) return diff + 's ago';
        if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
        if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
        return Math.floor(diff / 86400) + 'd ago';
    }

    function updateRelativeTimes() {
        document.querySelectorAll('[data-rel-ts]').forEach(function (el) {
            const ts = Number(el.getAttribute('data-rel-ts') || 0);
            if (ts > 0) el.textContent = relFromTs(ts);
        });
    }

    function deviceIcon(dev) {
        const d = String(dev || '').toLowerCase();
        if (d === 'mobile') return 'fa-mobile-screen';
        if (d === 'tablet') return 'fa-tablet-screen-button';
        return 'fa-desktop';
    }

    function renderLiveVisitors(data) {
        const countEl = $('#dashLiveCount');
        if (countEl) {
            const online = Number(data.online || 0);
            countEl.textContent = online;
            if (online !== lastOnline) {
                countEl.classList.remove('is-bump');
                void countEl.offsetWidth;
                countEl.classList.add('is-bump');
                setTimeout(function () { countEl.classList.remove('is-bump'); }, 260);
                lastOnline = online;
            }
        }
        const upd = $('#dashLiveUpdated');
        if (upd) upd.textContent = data.server_time || '';

        const chips = $('#dashLiveChips');
        if (chips) {
            let html = '';
            const devices = data.devices || {};
            Object.keys(devices).forEach(function (dev) {
                html += '<span class="dash-live-chip"><i class="fas ' + deviceIcon(dev) + '"></i>' + esc(dev) + ' ' + Number(devices[dev] || 0) + '</span>';
            });
            (data.countries || []).forEach(function (c) {
                html += '<span class="dash-live-chip"><span>' + esc(c.flag || flagEmoji(c.code)) + '</span>' + esc(c.name || c.code || 'Unknown') + ' ' + Number(c.count || 0) + '</span>';
            });
            chips.innerHTML = html;
        }

        const list = $('#dashLiveList');
        if (list) {
            const live = data.live || [];
            if (!live.length) {
                list.innerHTML = '<div class="dash-empty">No visitors online right now. Live data refreshes automatically.</div>';
            } else {
                list.innerHTML = live.map(function (v) {
                    const flag = v.flag || flagEmoji(v.country_code);
                    const sub = esc(v.country_name || 'Unknown') + ' · ' + esc((v.browser || 'Unknown') + ' · ' + (v.device || 'Desktop'));
                    return '<div class="dash-live-row">' +
                        '<span class="dash-live-flag">' + esc(flag) + '</span>' +
                        '<div class="dash-live-row-main">' +
                            '<div class="dash-live-row-title">' + esc(v.path || '/') + '</div>' +
                            '<div class="dash-live-row-sub">' + sub + '</div>' +
                        '</div>' +
                        '<span class="dash-live-ago" data-rel-ts="' + Number(v.ts || 0) + '">' + esc(relFromTs(v.ts)) + '</span>' +
                    '</div>';
                }).join('');
            }
        }

        const today = $('#dashLiveToday');
        if (today) today.textContent = Number(data.today_visits || 0);
        const uniq = $('#dashLiveTodayUnique');
        if (uniq) uniq.textContent = Number(data.today_unique || 0);
        const bots = $('#dashLiveBots');
        if (bots) bots.textContent = Number(data.online_bots || 0) + ' bot(s) active now';
    }

    function renderActivities(activities) {
        const list = $('#dashActivityList');
        if (!list) return;
        activities = activities || [];
        if (!activities.length) {
            list.innerHTML = '<div class="dash-empty">No recent activity yet.</div>';
            return;
        }
        list.innerHTML = activities.map(function (a) {
            return '<a href="' + esc(a.url || '#') + '" class="dash-row dash-activity-row">' +
                '<span class="dash-activity-icon is-' + esc(a.color || 'blue') + '"><i class="fas ' + esc(a.icon || 'fa-circle-info') + '"></i></span>' +
                '<div class="dash-row-main">' +
                    '<div class="dash-row-title">' + esc(a.title || '') + '</div>' +
                    '<div class="dash-row-sub">' + esc(a.sub || '') + '</div>' +
                '</div>' +
                '<div class="dash-row-right">' +
                    '<span class="dash-activity-time" data-rel-ts="' + Number(a.ts || 0) + '" title="' + esc(a.time || '') + '">' + esc(relFromTs(a.ts)) + '</span>' +
                '</div>' +
            '</a>';
        }).join('');
    }

    function chartTheme() {
        const light = document.documentElement.getAttribute('data-theme') === 'light';
        return {
            light: light,
            text: light ? '#64748b' : '#8b95b0',
            grid: light ? 'rgba(15, 23, 42, 0.08)' : 'rgba(148, 163, 184, 0.10)',
            human: '#6366f1',
            humanFill: light ? 'rgba(99, 102, 241, 0.18)' : 'rgba(99, 102, 241, 0.30)',
            bot: light ? '#94a3b8' : '#64748b',
            tooltipBg: light ? '#ffffff' : '#0f1629',
            tooltipText: light ? '#0f172a' : '#f8fafc',
            tooltipBorder: light ? 'rgba(15, 23, 42, 0.12)' : 'rgba(148, 163, 184, 0.2)'
        };
    }

    function buildChartConfig(chartData) {
        const th = chartTheme();
        return {
            type: 'line',
            data: {
                labels: chartData.labels || [],
                datasets: [
                    {
                        label: 'Human',
                        data: chartData.human || [],
                        borderColor: th.human,
                        backgroundColor: th.humanFill,
                        fill: true,
                        tension: 0.38,
                        borderWidth: 2.5,
                        pointRadius: 0,
                        pointHoverRadius: 4,
                        pointHoverBackgroundColor: th.human,
                        pointHoverBorderColor: '#fff',
                        pointHoverBorderWidth: 2
                    },
                    {
                        label: 'Bot',
                        data: chartData.bot || [],
                        borderColor: th.bot,
                        backgroundColor: 'transparent',
                        fill: false,
                        tension: 0.38,
                        borderWidth: 1.5,
                        borderDash: [5, 4],
                        pointRadius: 0,
                        pointHoverRadius: 3
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: { duration: 450 },
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: th.tooltipBg,
                        titleColor: th.tooltipText,
                        bodyColor: th.tooltipText,
                        borderColor: th.tooltipBorder,
                        borderWidth: 1,
                        padding: 10,
                        cornerRadius: 8,
                        displayColors: true,
                        boxWidth: 8,
                        boxHeight: 8,
                        usePointStyle: true
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { color: th.text, font: { size: 10 }, maxTicksLimit: 12, maxRotation: 0, autoSkip: true }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: th.grid, drawBorder: false },
                        border: { display: false },
                        ticks: { color: th.text, font: { size: 10 }, precision: 0, maxTicksLimit: 5 }
                    }
                }
            }
        };
    }

    function renderFallbackChart(chartData) {
        const wrap = $('#dashTrafficChartWrap');
        if (!wrap) return;
        const labels = chartData.labels || [];
        const human = chartData.human || [];
        const bot = chartData.bot || [];
        const max = Math.max(1, ...human, ...bot);
        const W = 800, H = 250, padL = 34, padR = 12, padT = 14, padB = 26;
        const plotW = W - padL - padR, plotH = H - padT - padB;
        const x = (i) => labels.length > 1 ? padL + (plotW * i / (labels.length - 1)) : padL + plotW / 2;
        const y = (v) => padT + plotH - (plotH * Number(v || 0) / max);
        const line = (arr) => arr.map((v, i) => (i ? 'L' : 'M') + x(i).toFixed(1) + ' ' + y(v).toFixed(1)).join(' ');
        const area = human.length ? line(human) + ' L' + x(human.length - 1).toFixed(1) + ' ' + (padT + plotH) + ' L' + x(0).toFixed(1) + ' ' + (padT + plotH) + ' Z' : '';
        let grid = '';
        for (let g = 0; g <= 4; g++) {
            const gy = padT + (plotH * g / 4);
            const val = Math.round(max * (4 - g) / 4);
            grid += '<line x1="' + padL + '" y1="' + gy + '" x2="' + (W - padR) + '" y2="' + gy + '" stroke="rgba(148,163,184,0.14)" stroke-width="1"/>';
            grid += '<text x="' + (padL - 6) + '" y="' + (gy + 3) + '" text-anchor="end" font-size="10" fill="#8b95b0">' + val + '</text>';
        }
        let xLabels = '';
        labels.forEach(function (lb, i) {
            if (i % 4 === 0 || i === labels.length - 1) {
                xLabels += '<text x="' + x(i).toFixed(1) + '" y="' + (H - 8) + '" text-anchor="middle" font-size="10" fill="#8b95b0">' + esc(lb) + '</text>';
            }
        });
        wrap.innerHTML = '<svg viewBox="0 0 ' + W + ' ' + H + '" preserveAspectRatio="none" style="width:100%;height:100%;display:block">' +
            '<defs><linearGradient id="dashAreaGrad" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#6366f1" stop-opacity="0.35"/><stop offset="100%" stop-color="#6366f1" stop-opacity="0"/></linearGradient></defs>' +
            grid +
            (area ? '<path d="' + area + '" fill="url(#dashAreaGrad)"/>' : '') +
            '<path d="' + line(human) + '" fill="none" stroke="#6366f1" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>' +
            '<path d="' + line(bot) + '" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-dasharray="5 4" stroke-linejoin="round"/>' +
            xLabels +
        '</svg>';
    }

    function initTrafficChart(chartData) {
        const canvas = $('#dashTrafficChart');
        if (!canvas) return;
        if (typeof window.Chart === 'undefined') {
            renderFallbackChart(chartData);
            return;
        }
        const ctx = canvas.getContext('2d');
        const th = chartTheme();
        const cfg = buildChartConfig(chartData);
        const grad = ctx.createLinearGradient(0, 0, 0, 250);
        grad.addColorStop(0, th.humanFill);
        grad.addColorStop(1, 'rgba(99, 102, 241, 0)');
        cfg.data.datasets[0].backgroundColor = grad;
        trafficChart = new window.Chart(ctx, cfg);
    }

    function updateTrafficChart(chartData) {
        if (!chartData) return;
        if (trafficChart) {
            trafficChart.data.labels = chartData.labels || [];
            trafficChart.data.datasets[0].data = chartData.human || [];
            trafficChart.data.datasets[1].data = chartData.bot || [];
            trafficChart.update();
        } else if (typeof window.Chart === 'undefined') {
            renderFallbackChart(chartData);
        }
    }

    function refreshChartTheme() {
        if (!trafficChart) return;
        const th = chartTheme();
        const ctx = trafficChart.ctx;
        const grad = ctx.createLinearGradient(0, 0, 0, 250);
        grad.addColorStop(0, th.humanFill);
        grad.addColorStop(1, 'rgba(99, 102, 241, 0)');
        trafficChart.data.datasets[0].borderColor = th.human;
        trafficChart.data.datasets[0].backgroundColor = grad;
        trafficChart.data.datasets[1].borderColor = th.bot;
        trafficChart.options.scales.x.ticks.color = th.text;
        trafficChart.options.scales.y.ticks.color = th.text;
        trafficChart.options.scales.y.grid.color = th.grid;
        trafficChart.options.plugins.tooltip.backgroundColor = th.tooltipBg;
        trafficChart.options.plugins.tooltip.titleColor = th.tooltipText;
        trafficChart.options.plugins.tooltip.bodyColor = th.tooltipText;
        trafficChart.options.plugins.tooltip.borderColor = th.tooltipBorder;
        trafficChart.update('none');
    }

    function refreshLive() {
        if (polling || document.hidden) return;
        polling = true;
        fetch(LIVE_URL, {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (!data || !data.ok) return;
                liveData = data;
                renderLiveVisitors(data);
                renderActivities(data.activities || []);
                updateTrafficChart(data.chart || {});
            })
            .catch(function () {})
            .finally(function () { polling = false; });
    }

    // Boot
    if (liveData && liveData.chart) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function () { initTrafficChart(liveData.chart); });
        } else {
            initTrafficChart(liveData.chart);
        }
    }
    setInterval(updateRelativeTimes, 1000);
    updateRelativeTimes();
    setInterval(refreshLive, POLL_MS);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) refreshLive();
    });

    if (window.MutationObserver) {
        new MutationObserver(refreshChartTheme).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });
    }
})();
</script>

<style>
@keyframes pulse-green {
    0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(var(--success-rgb), 0.4); }
    70% { transform: scale(1.1); box-shadow: 0 0 0 8px rgba(var(--success-rgb), 0); }
    100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(var(--success-rgb), 0); }
}

/* Chat Mode Switcher */
.dash-chat-mode { padding: 0.85rem 1.1rem; margin-bottom: 1.5rem; }
.dash-chat-mode-row { display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; }
.dash-chat-mode-info { flex: 1 1 220px; min-width: 0; }
.dash-chat-mode-info h3 { font-size: 0.92rem; margin: 0 0 2px; color: var(--text-primary); font-weight: 700; }
.dash-chat-mode-info p { margin: 0; color: var(--text-muted); font-size: 0.76rem; }
.dash-chat-mode-form { display: inline-flex; gap: 8px; align-items: center; flex-wrap: wrap; }
.dash-mode-btn { display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 9px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.03); color: var(--text-muted); font-size: 0.78rem; font-weight: 600; cursor: pointer; transition: all 0.15s ease; }
.dash-mode-btn:hover { border-color: rgba(var(--primary-rgb), 0.4); color: #fff; }
.dash-mode-btn.is-active { background: rgba(var(--primary-rgb), 0.16); border-color: var(--primary); color: #fff; box-shadow: 0 0 0 2px rgba(var(--primary-rgb), 0.12); }
.dash-chat-mode-link { font-size: 0.75rem; color: var(--info); text-decoration: none; white-space: nowrap; margin-left: auto; }
.dash-chat-mode-link:hover { text-decoration: underline; }

/* KPI + stat cards */
.dash-kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
.dash-subhead { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin: 0.25rem 0 0.75rem; flex-wrap: wrap; }
.dash-subhead h2 { font-size: 1rem; font-weight: 700; color: #fff; margin: 0; }
.dash-subhead a { font-size: 0.72rem; color: var(--info); text-decoration: none; white-space: nowrap; }
.dash-subhead a:hover { text-decoration: underline; }
html[data-theme="light"] .dash-subhead h2 { color: #0f172a; }
.dash-kpi { padding: 1rem; display: flex; align-items: center; gap: 0.85rem; text-decoration: none; transition: transform 0.16s ease, border-color 0.16s ease; }
.dash-kpi:hover, .dash-stat-card:hover { transform: translateY(-2px); border-color: rgba(var(--primary-rgb), 0.35); }
.dash-kpi-body, .dash-stat-body { min-width: 0; display: flex; flex-direction: column; }
.dash-kpi-label, .dash-stat-label { font-size: 0.65rem; color: var(--text-muted); margin: 0; text-transform: uppercase; letter-spacing: 0.04em; }
.dash-kpi-value { font-size: 1.3rem; font-weight: 800; color: #fff; margin-top: 2px; line-height: 1.15; }
.dash-kpi-sub, .dash-stat-sub { font-size: 0.68rem; color: var(--text-muted); margin-top: 3px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

.dash-content-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
.dash-stat-card { padding: 1rem; display: flex; align-items: center; gap: 0.8rem; text-decoration: none; transition: transform 0.16s ease, border-color 0.16s ease; }
.dash-stat-value { font-size: 1.05rem; font-weight: 800; color: #fff; margin-top: 2px; line-height: 1.2; }

.dash-icon { width: 36px; height: 36px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; flex: 0 0 auto; font-size: 0.9rem; border: 1px solid rgba(255,255,255,0.08); }
.dash-icon.blue { background: rgba(56, 189, 248, 0.12); color: #38bdf8; }
.dash-icon.amber { background: rgba(245, 158, 11, 0.12); color: #fbbf24; }
.dash-icon.green { background: rgba(34, 197, 94, 0.12); color: #4ade80; }
.dash-icon.red { background: rgba(239, 68, 68, 0.12); color: #f87171; }
.dash-icon.purple { background: rgba(139, 92, 246, 0.14); color: #a78bfa; }
.dash-icon.pink { background: rgba(244, 63, 94, 0.12); color: #fb7185; }

/* Main columns */
.dash-main-grid { display: grid; grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr); gap: 1.5rem; align-items: start; }
.dash-col { display: flex; flex-direction: column; gap: 1.5rem; min-width: 0; }
.dash-card { padding: 1.25rem; }
.dash-card-head { display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-bottom: 1rem; flex-wrap: wrap; }
.dash-card-head h3 { font-size: 1rem; margin: 0; color: #fff; font-weight: 700; }
.dash-card-head a { font-size: 0.72rem; color: var(--info); text-decoration: none; white-space: nowrap; }
.dash-card-head a:hover { text-decoration: underline; }

.dash-list { display: flex; flex-direction: column; gap: 10px; }
.dash-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 12px; border-radius: 12px; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); text-decoration: none; color: inherit; transition: border-color 0.15s ease, background 0.15s ease; }
a.dash-row:hover { border-color: rgba(var(--primary-rgb), 0.3); background: rgba(255,255,255,0.035); }
.dash-row-main { min-width: 0; flex: 1; }
.dash-row-title { color: #fff; font-weight: 600; font-size: 0.82rem; line-height: 1.35; }
.dash-row-sub { color: var(--text-muted); font-size: 0.72rem; margin-top: 2px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.dash-row-right { text-align: right; flex-shrink: 0; }
.dash-badge-row { display: flex; gap: 5px; justify-content: flex-end; margin-top: 4px; flex-wrap: wrap; }
.dash-avatar { width: 34px; height: 34px; border-radius: 50%; background: rgba(var(--primary-rgb), 0.12); color: var(--primary); display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.8rem; flex: 0 0 auto; }

.dash-badge { display: inline-flex; align-items: center; gap: 4px; padding: 2px 7px; border-radius: 999px; font-size: 0.65rem; font-weight: 700; text-transform: capitalize; line-height: 1.4; }
.dash-badge.is-success { background: rgba(var(--success-rgb), 0.12); color: var(--success); }
.dash-badge.is-warning { background: rgba(var(--warning-rgb), 0.12); color: var(--warning); }
.dash-badge.is-danger { background: rgba(var(--danger-rgb), 0.12); color: var(--danger); }
.dash-badge.is-neutral { background: rgba(255,255,255,0.07); color: var(--text-muted); }

.dash-empty { text-align: center; padding: 1.25rem 0.5rem; color: var(--text-muted); font-size: 0.8rem; }

/* Quick actions */
.dash-quick-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
.dash-quick-link { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 11px; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); text-decoration: none; color: #fff; font-size: 0.78rem; font-weight: 600; transition: border-color 0.15s ease, background 0.15s ease; }
.dash-quick-link:hover { border-color: rgba(var(--primary-rgb), 0.3); background: rgba(255,255,255,0.035); }
.dash-quick-link i { width: 28px; height: 28px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; background: rgba(var(--primary-rgb), 0.1); color: var(--primary); font-size: 0.75rem; flex: 0 0 auto; }

/* Traffic snapshot */
.dash-traffic-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
.dash-traffic-item { padding: 10px 12px; border-radius: 11px; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); }
.dash-traffic-label { font-size: 0.65rem; text-transform: uppercase; letter-spacing: 0.04em; color: var(--text-muted); }
.dash-traffic-value { font-size: 1.1rem; font-weight: 800; color: #fff; margin-top: 2px; }

/* Live Visitors + System Health */
@keyframes pulse-live {
    0% { box-shadow: 0 0 0 0 rgba(var(--success-rgb), 0.5); }
    70% { box-shadow: 0 0 0 8px rgba(var(--success-rgb), 0); }
    100% { box-shadow: 0 0 0 0 rgba(var(--success-rgb), 0); }
}
.dash-live-grid { display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr); gap: 1.5rem; margin-bottom: 1.5rem; align-items: stretch; }
.dash-live-card, .dash-health-card { display: flex; flex-direction: column; }
.dash-live-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--success); display: inline-block; margin-right: 6px; vertical-align: middle; animation: pulse-live 1.6s infinite; }
.dash-live-tag { display: inline-flex; align-items: center; padding: 2px 7px; border-radius: 999px; font-size: 0.58rem; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; background: rgba(var(--success-rgb), 0.14); color: var(--success); margin-left: 6px; vertical-align: middle; }
.dash-live-top { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; margin-bottom: 0.85rem; }
.dash-live-count-wrap { display: flex; align-items: center; gap: 0.85rem; }
.dash-live-count { font-size: 2.4rem; font-weight: 900; line-height: 1; color: var(--text-primary); letter-spacing: -1px; font-variant-numeric: tabular-nums; transition: transform 0.2s ease; }
.dash-live-count.is-bump { transform: scale(1.12); }
.dash-live-count-label { display: flex; flex-direction: column; gap: 2px; }
.dash-live-count-label strong { font-size: 0.82rem; color: var(--text-primary); font-weight: 700; }
.dash-live-count-label span { font-size: 0.68rem; color: var(--text-muted); }
.dash-live-chips { display: flex; flex-wrap: wrap; gap: 6px; justify-content: flex-end; }
.dash-live-chip { display: inline-flex; align-items: center; gap: 5px; padding: 4px 9px; border-radius: 999px; background: rgba(255,255,255,0.04); border: 1px solid var(--glass-border); font-size: 0.68rem; color: var(--text-muted); font-weight: 600; }
.dash-live-chip i { color: var(--primary); font-size: 0.65rem; }
.dash-live-list { display: flex; flex-direction: column; gap: 8px; flex: 1; }
.dash-live-row { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 10px; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); }
.dash-live-flag { font-size: 1.05rem; line-height: 1; flex: 0 0 auto; }
.dash-live-row-main { min-width: 0; flex: 1; }
.dash-live-row-title { font-size: 0.78rem; font-weight: 600; color: var(--text-primary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.dash-live-row-sub { font-size: 0.67rem; color: var(--text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 1px; }
.dash-live-ago { font-size: 0.67rem; color: var(--success); font-weight: 700; white-space: nowrap; flex: 0 0 auto; }
.dash-live-foot { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-top: 0.85rem; padding-top: 0.75rem; border-top: 1px solid var(--glass-border); font-size: 0.7rem; color: var(--text-muted); }
.dash-live-foot strong { color: var(--text-primary); }

/* System Health */
.dash-health-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin-bottom: 0.85rem; }
.dash-health-item { display: flex; align-items: center; gap: 8px; padding: 8px 10px; border-radius: 10px; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); min-width: 0; }
.dash-health-item > i { width: 26px; height: 26px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; font-size: 0.7rem; flex: 0 0 auto; background: rgba(var(--primary-rgb), 0.12); color: var(--primary); }
.dash-health-item.is-ok > i { background: rgba(var(--success-rgb), 0.12); color: var(--success); }
.dash-health-item.is-bad > i { background: rgba(var(--danger-rgb), 0.12); color: var(--danger); }
.dash-health-meta { min-width: 0; }
.dash-health-label { font-size: 0.62rem; text-transform: uppercase; letter-spacing: 0.04em; color: var(--text-muted); }
.dash-health-value { font-size: 0.76rem; font-weight: 700; color: var(--text-primary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.dash-alerts { display: flex; flex-direction: column; gap: 7px; margin-top: auto; }
.dash-alert-item { display: flex; align-items: center; gap: 8px; padding: 8px 10px; border-radius: 10px; text-decoration: none; font-size: 0.74rem; font-weight: 600; border: 1px solid transparent; transition: filter 0.15s ease; }
.dash-alert-item span { flex: 1; min-width: 0; }
.dash-alert-item .fa-chevron-right { font-size: 0.6rem; opacity: 0.6; }
.dash-alert-item.is-ok { background: rgba(var(--success-rgb), 0.09); border-color: rgba(var(--success-rgb), 0.2); color: var(--success); }
.dash-alert-item.is-warning { background: rgba(var(--warning-rgb), 0.09); border-color: rgba(var(--warning-rgb), 0.22); color: var(--warning); }
.dash-alert-item.is-danger { background: rgba(var(--danger-rgb), 0.09); border-color: rgba(var(--danger-rgb), 0.22); color: var(--danger); }
.dash-alert-item.is-info { background: rgba(var(--info-rgb), 0.09); border-color: rgba(var(--info-rgb), 0.22); color: var(--info); }
a.dash-alert-item:hover { filter: brightness(1.12); }

/* Visitor Traffic Chart */
.dash-chart-card { margin-bottom: 1.5rem; }
.dash-chart-wrap { position: relative; height: 250px; width: 100%; }
.dash-chart-legend { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; font-size: 0.7rem; color: var(--text-muted); }
.dash-chart-legend .dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: 4px; }
.dash-chart-legend .dot.human { background: var(--primary); }
.dash-chart-legend .dot.bot { background: var(--text-muted); }
.dash-chart-legend a { font-size: 0.72rem; color: var(--info); text-decoration: none; }
.dash-chart-legend a:hover { text-decoration: underline; }

/* Live Activity */
.dash-activity-icon { width: 30px; height: 30px; border-radius: 9px; display: inline-flex; align-items: center; justify-content: center; font-size: 0.72rem; flex: 0 0 auto; background: rgba(var(--primary-rgb), 0.12); color: var(--primary); }
.dash-activity-icon.is-green { background: rgba(var(--success-rgb), 0.12); color: var(--success); }
.dash-activity-icon.is-amber { background: rgba(var(--warning-rgb), 0.12); color: var(--warning); }
.dash-activity-icon.is-red { background: rgba(var(--danger-rgb), 0.12); color: var(--danger); }
.dash-activity-icon.is-purple { background: rgba(139, 92, 246, 0.14); color: #a78bfa; }
.dash-activity-icon.is-blue { background: rgba(var(--info-rgb), 0.12); color: var(--info); }
.dash-activity-icon.is-pink { background: rgba(244, 63, 94, 0.12); color: #fb7185; }
.dash-activity-time { font-size: 0.66rem; color: var(--text-muted); font-weight: 600; white-space: nowrap; }
.dash-activity-row .dash-row-main { min-width: 0; }

html[data-theme="light"] .dash-live-row,
html[data-theme="light"] .dash-health-item,
html[data-theme="light"] .dash-live-chip { background: rgba(15, 23, 42, 0.03); border-color: rgba(15, 23, 42, 0.08); }
html[data-theme="light"] .dash-live-count,
html[data-theme="light"] .dash-live-row-title,
html[data-theme="light"] .dash-health-value,
html[data-theme="light"] .dash-live-foot strong { color: #0f172a; }
html[data-theme="light"] .dash-card-head h3,
html[data-theme="light"] .dash-row-title,
html[data-theme="light"] .dash-kpi-value,
html[data-theme="light"] .dash-stat-value,
html[data-theme="light"] .dash-traffic-value,
html[data-theme="light"] .dash-quick-link { color: #0f172a; }
html[data-theme="light"] .dash-row,
html[data-theme="light"] .dash-quick-link,
html[data-theme="light"] .dash-traffic-item { background: rgba(15, 23, 42, 0.025); border-color: rgba(15, 23, 42, 0.08); }
html[data-theme="light"] .dash-mode-btn:hover,
html[data-theme="light"] .dash-mode-btn.is-active { color: #0f172a; }

@media (max-width: 1200px) {
    .dash-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .dash-content-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (max-width: 992px) {
    .dash-main-grid { grid-template-columns: 1fr; }
    .dash-live-grid { grid-template-columns: 1fr; }
}
@media (max-width: 768px) {
    .dash-kpi-grid { grid-template-columns: 1fr; }
    .dash-content-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .dash-quick-grid { grid-template-columns: 1fr; }
    .admin-header { flex-direction: column !important; align-items: flex-start !important; gap: 12px !important; }
    .admin-header > div:last-child { text-align: left !important; width: 100% !important; }
}
@media (max-width: 600px) {
    .dash-health-grid { grid-template-columns: 1fr; }
    .dash-live-chips { justify-content: flex-start; }
    .dash-live-count { font-size: 2rem; }
}
</style>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
