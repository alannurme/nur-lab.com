<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/visitor_tracking.php';

$conn = visitor_tracking_pdo();
visitor_ensure_tables($conn);

// Handle quick ban/unban from details page
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = (string) ($_POST['action'] ?? '');
    $ipPost  = trim((string) ($_POST['ip_address'] ?? ''));
    $adminBy = (string) ($_SESSION['username'] ?? 'Admin');

    if ($action === 'ban_ip') {
        $reason = trim((string) ($_POST['reason'] ?? 'Banned from Visitor Details'));
        $res    = visitor_ban_ip($ipPost, $reason, null, $adminBy, $conn);
        visitor_flash_set($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    } elseif ($action === 'unban_ip') {
        $res = visitor_unban_ip($ipPost, $adminBy, $conn);
        visitor_flash_set($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    }

    $qs = $_GET;
    header('Location: ' . ADMIN_URL . '/pages/visitor_details.php' . ($qs !== [] ? '?' . http_build_query($qs) : ''));
    exit;
}

$flash   = visitor_flash_get();
$ipFilter = trim((string) ($_GET['ip'] ?? ''));
$pathFilter = trim((string) ($_GET['path'] ?? ''));
$countryFilter = trim((string) ($_GET['country'] ?? ''));
$search   = trim((string) ($_GET['q'] ?? ''));
$type     = (string) ($_GET['type'] ?? 'all'); // all, human, bot, blocked
$dateFrom = trim((string) ($_GET['from'] ?? ''));
$dateTo   = trim((string) ($_GET['to'] ?? ''));
$page     = max(1, (int) ($_GET['page'] ?? 1));
$perPage  = 30;
$offset   = ($page - 1) * $perPage;

// Optional IP summary when ?ip= is passed
$ipSummary = null;
$ipBanInfo = null;
$ipPages   = [];
if ($ipFilter !== '') {
    $st = $conn->prepare("SELECT * FROM visitor_ips WHERE ip_address = ? LIMIT 1");
    $st->execute([$ipFilter]);
    $ipSummary = $st->fetch() ?: null;
    $ipBanInfo = visitor_is_banned($ipFilter, $conn);

    $pStmt = $conn->prepare("SELECT request_path, COUNT(*) AS hits, MIN(visited_at) AS first_visit, MAX(visited_at) AS last_visit,
            SUM(CASE WHEN status_code = 403 THEN 1 ELSE 0 END) AS blocked_hits
        FROM visitor_logs
        WHERE ip_address = ?
        GROUP BY request_path
        ORDER BY hits DESC, last_visit DESC");
    $pStmt->execute([$ipFilter]);
    $ipPages = $pStmt->fetchAll();
}

$where  = [];
$params = [];

if ($ipFilter !== '') {
    $where[]  = "vl.ip_address = ?";
    $params[] = $ipFilter;
}
if ($pathFilter !== '') {
    $where[]  = "vl.request_path = ?";
    $params[] = $pathFilter;
}
if ($countryFilter !== '') {
    $where[]  = "COALESCE(NULLIF(vl.country_code, ''), 'UNKNOWN') = ?";
    $params[] = $countryFilter;
}
if ($search !== '') {
    $where[]  = "(vl.ip_address LIKE ? OR vl.request_path LIKE ? OR vl.referrer LIKE ? OR vl.user_agent LIKE ? OR vl.country_name LIKE ? OR vl.country_code LIKE ?)";
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($type === 'human') {
    $where[] = "vl.is_bot = 0";
} elseif ($type === 'bot') {
    $where[] = "vl.is_bot = 1";
} elseif ($type === 'blocked') {
    $where[] = "vl.status_code = 403";
}
if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $where[]  = "vl.visited_at >= ?";
    $params[] = $dateFrom . ' 00:00:00';
}
if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $where[]  = "vl.visited_at <= ?";
    $params[] = $dateTo . ' 23:59:59';
}

$whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = $conn->prepare("SELECT COUNT(*) FROM visitor_logs vl $whereSql");
$countStmt->execute($params);
$totalRows  = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page   = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$sql = "SELECT vl.*, u.username AS user_username
    FROM visitor_logs vl
    LEFT JOIN users u ON u.id = vl.user_id
    $whereSql
    ORDER BY vl.visited_at DESC, vl.id DESC
    LIMIT $perPage OFFSET $offset";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$countryOptions = $conn->query("SELECT DISTINCT COALESCE(NULLIF(country_code, ''), 'UNKNOWN') AS code, COALESCE(MAX(country_name), 'Unknown') AS name FROM visitor_logs GROUP BY code ORDER BY name ASC")->fetchAll();

$page_title   = "Visitor Details";
$current_page = "visitor_details.php";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    <style>
        .page-header { text-align: left; margin-bottom: 1.75rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.25rem; }
        .page-header h1 { font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px; }
        .admin-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3); padding: 1.5rem; margin-bottom: 1.25rem; }
        .form-control-dark { background: var(--bg-input); border: 1px solid var(--border-color); color: #fff; border-radius: 8px; padding: 0.48rem 0.78rem; font-size: 0.84rem; outline: none; }
        .form-control-dark:focus { border-color: var(--primary); }
        .premium-btn { background: var(--primary); border: 1px solid var(--primary); color: #fff; padding: 0.48rem 0.95rem; border-radius: 8px; font-weight: 600; font-size: 0.84rem; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
        .btn-ghost { background: var(--bg-input); border: 1px solid var(--border-color); color: var(--text-muted); padding: 0.48rem 0.85rem; border-radius: 8px; font-size: 0.82rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
        .btn-ghost:hover, .btn-ghost.active { border-color: var(--primary); color: #fff; background: rgba(var(--primary-rgb), 0.12); }
        .data-table-container { overflow-x: auto; -webkit-overflow-scrolling: touch; width: 100%; }
        .admin-table { width: 100%; border-collapse: collapse; }
        .admin-table th { background: var(--bg-darker); padding: 12px 14px; color: var(--text-muted); font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; border-bottom: 1px solid var(--border-color); text-align: left; white-space: nowrap; }
        .admin-table td { padding: 11px 14px; vertical-align: middle; color: #fff; font-size: 0.84rem; border-bottom: 1px solid var(--border-color); }
        .admin-table tr:hover td { background: rgba(0,0,0,0.15); }
        .ip-badge { background: var(--bg-input); border: 1px solid var(--border-color); padding: 3px 8px; border-radius: 8px; color: #fff; font-family: monospace; font-size: 0.78rem; text-decoration: none; }
        .ip-badge:hover { border-color: var(--primary); color: #fff; }
        .status-badge { padding: 3px 8px; border-radius: 8px; font-size: 0.68rem; font-weight: 700; text-transform: uppercase; display: inline-flex; align-items: center; gap: 4px; }
        .status-200 { background: rgba(var(--success-rgb), 0.12); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.2); }
        .status-403 { background: rgba(var(--danger-rgb), 0.12); color: var(--danger); border: 1px solid rgba(var(--danger-rgb), 0.2); }
        .status-bot { background: rgba(245, 158, 11, 0.12); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.25); }
        .ip-summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 1rem; }
        @media (max-width: 768px) { .ip-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        .alert-box { padding: 0.85rem 1rem; border-radius: 10px; font-size: 0.86rem; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: rgba(var(--success-rgb), 0.12); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.25); }
        .alert-error { background: rgba(var(--danger-rgb), 0.12); color: var(--danger); border: 1px solid rgba(var(--danger-rgb), 0.25); }
    </style>

    <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h6 class="text-uppercase text-danger fw-bold mb-2" style="letter-spacing: 4px; font-size: 0.75rem;">Visitor Tracking // Activity Log</h6>
            <h1>Visitor Details<?php echo $ipFilter !== '' ? ' &mdash; ' . visitor_h($ipFilter) : ''; ?></h1>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="visitor_ips.php" class="btn-ghost"><i class="fas fa-network-wired"></i> IP List</a>
            <a href="visitor_pages.php" class="btn-ghost"><i class="fas fa-file-lines"></i> Visited Pages</a>
            <a href="visitor_countries.php" class="btn-ghost"><i class="fas fa-earth-americas"></i> Countries</a>
            <a href="visitor_report.php" class="btn-ghost"><i class="fas fa-chart-bar"></i> Visitor Report</a>
            <a href="ip_ban.php" class="premium-btn"><i class="fas fa-ban"></i> IP Ban Tracking</a>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="alert-box <?php echo $flash['type'] === 'success' ? 'alert-success' : 'alert-error'; ?>">
            <i class="fas <?php echo $flash['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
            <span><?php echo visitor_h($flash['text']); ?></span>
        </div>
    <?php endif; ?>

    <?php if ($ipFilter !== ''): ?>
        <div class="admin-card">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
                <div>
                    <h3 style="margin:0; font-size:1.05rem; color:#fff;">
                        <i class="fas fa-fingerprint text-primary me-2"></i> IP Profile: <code><?php echo visitor_h($ipFilter); ?></code>
                    </h3>
                </div>
                <div class="d-flex gap-2">
                    <?php if ($ipBanInfo): ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Unban this IP?');">
                            <input type="hidden" name="action" value="unban_ip">
                            <input type="hidden" name="ip_address" value="<?php echo visitor_h($ipFilter); ?>">
                            <button type="submit" class="btn-ghost" style="border-color: var(--success); color: var(--success);"><i class="fas fa-unlock"></i> Unban IP</button>
                        </form>
                    <?php else: ?>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Ban this IP from accessing the public website?');">
                            <input type="hidden" name="action" value="ban_ip">
                            <input type="hidden" name="ip_address" value="<?php echo visitor_h($ipFilter); ?>">
                            <input type="hidden" name="reason" value="Banned from Visitor Details">
                            <button type="submit" class="btn-ghost" style="border-color: var(--danger); color: var(--danger);"><i class="fas fa-ban"></i> Ban IP</button>
                        </form>
                    <?php endif; ?>
                    <a href="visitor_details.php" class="btn-ghost">Show All Visitors</a>
                </div>
            </div>
            <?php if ($ipSummary): ?>
                <div class="ip-summary-grid">
                    <div>
                        <small style="color:var(--text-muted); display:block;">Total Hits</small>
                        <strong style="font-size:1.2rem; color:#fff;"><?php echo number_format((int) $ipSummary['total_visits']); ?></strong>
                    </div>
                    <div>
                        <small style="color:var(--text-muted); display:block;">First Seen</small>
                        <span style="color:#fff;"><?php echo visitor_h(visitor_fmt_dt($ipSummary['first_seen'])); ?></span>
                    </div>
                    <div>
                        <small style="color:var(--text-muted); display:block;">Last Seen</small>
                        <span style="color:#fff;"><?php echo visitor_h(visitor_fmt_dt($ipSummary['last_seen'])); ?></span>
                    </div>
                    <div>
                        <small style="color:var(--text-muted); display:block;">Environment</small>
                        <span style="color:#fff;"><?php echo visitor_h($ipSummary['browser'] . ' / ' . $ipSummary['os'] . ' (' . $ipSummary['device_type'] . ')'); ?></span>
                    </div>
                    <div>
                        <small style="color:var(--text-muted); display:block;">Country</small>
                        <span style="color:#fff;">
                            <?php echo visitor_flag_emoji($ipSummary['country_code'] ?? 'UNKNOWN'); ?>
                            <?php echo visitor_h($ipSummary['country_name'] ?: 'Unknown'); ?>
                            <span style="font-family:monospace; font-size:0.72rem; color:var(--text-muted);">(<?php echo visitor_h($ipSummary['country_code'] ?: 'UNKNOWN'); ?>)</span>
                        </span>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (! empty($ipPages)): ?>
                <div style="margin-top: 1.25rem; border-top: 1px solid var(--border-color); padding-top: 1.1rem;">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <h4 style="margin:0; font-size:0.95rem; color:#fff;">
                            <i class="fas fa-file-lines text-primary me-2"></i>Pages Visited by This IP
                            <span style="color: var(--text-muted); font-size: 0.8rem; font-weight: 400;">
                                (<?php echo count($ipPages); ?> pages &middot; <?php echo number_format(array_sum(array_map(static fn ($p) => (int) $p['hits'], $ipPages))); ?> hits)
                            </span>
                        </h4>
                        <a href="visitor_pages.php?ip=<?php echo urlencode($ipFilter); ?>" class="btn-ghost"><i class="fas fa-up-right-from-square"></i> Open in Visited Pages</a>
                    </div>
                    <div class="data-table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Page</th>
                                    <th>Times Entered</th>
                                    <th>First Visit</th>
                                    <th>Last Visit</th>
                                    <th style="text-align: right;">Visit History</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ipPages as $ipPage): ?>
                                    <?php
                                    $pgHits = (int) $ipPage['hits'];
                                    $pgPath = (string) $ipPage['request_path'];
                                    $pgUrl  = 'visitor_details.php?' . http_build_query(['ip' => $ipFilter, 'path' => $pgPath]);
                                    ?>
                                    <tr <?php echo $pathFilter !== '' && $pathFilter === $pgPath ? 'style="background: rgba(var(--primary-rgb), 0.08);"' : ''; ?>>
                                        <td style="max-width: 300px;">
                                            <a href="<?php echo visitor_h($pgUrl); ?>" class="ip-badge" style="font-size: 0.78rem;" title="<?php echo visitor_h($pgPath); ?>">
                                                <?php echo visitor_h($pgPath); ?>
                                            </a>
                                        </td>
                                        <td style="white-space: nowrap;">
                                            <strong style="color: <?php echo $pgHits > 1 ? '#fbbf24' : '#fff'; ?>;">&times;<?php echo number_format($pgHits); ?></strong>
                                            <?php if ($pgHits > 1): ?>
                                                <span class="status-badge status-bot ms-1">Repeated</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="font-size: 0.78rem; color: var(--text-muted);"><?php echo visitor_h(visitor_fmt_dt($ipPage['first_visit'])); ?></td>
                                        <td style="font-size: 0.78rem; color: var(--text-muted);"><?php echo visitor_h(visitor_fmt_dt($ipPage['last_visit'])); ?></td>
                                        <td style="text-align: right; white-space: nowrap;">
                                            <a href="<?php echo visitor_h($pgUrl); ?>" class="btn-ghost" style="padding: 4px 9px; font-size: 0.75rem;">
                                                <i class="fas fa-clock-rotate-left"></i> View <?php echo number_format($pgHits); ?> Visits
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="admin-card">
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <input type="text" name="ip" value="<?php echo visitor_h($ipFilter); ?>" placeholder="Filter by IP..." class="form-control-dark" style="width: 150px;">
                <input type="text" name="path" value="<?php echo visitor_h($pathFilter); ?>" placeholder="Page path..." class="form-control-dark" style="width: 170px;">
                <input type="text" name="q" value="<?php echo visitor_h($search); ?>" placeholder="Search URL, referrer, UA..." class="form-control-dark" style="min-width: 210px;">
                <select name="type" class="form-control-dark">
                    <option value="all" <?php echo $type === 'all' ? 'selected' : ''; ?>>All Traffic</option>
                    <option value="human" <?php echo $type === 'human' ? 'selected' : ''; ?>>Humans Only</option>
                    <option value="bot" <?php echo $type === 'bot' ? 'selected' : ''; ?>>Bots Only</option>
                    <option value="blocked" <?php echo $type === 'blocked' ? 'selected' : ''; ?>>Blocked (403)</option>
                </select>
                <select name="country" class="form-control-dark">
                    <option value="">All Countries</option>
                    <?php foreach ($countryOptions as $co): ?>
                        <option value="<?php echo visitor_h($co['code']); ?>" <?php echo $countryFilter === (string) $co['code'] ? 'selected' : ''; ?>>
                            <?php echo visitor_flag_emoji($co['code']) . ' ' . visitor_h($co['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="date" name="from" value="<?php echo visitor_h($dateFrom); ?>" class="form-control-dark" title="From Date">
                <input type="date" name="to" value="<?php echo visitor_h($dateTo); ?>" class="form-control-dark" title="To Date">
                <button type="submit" class="premium-btn"><i class="fas fa-filter"></i> Filter</button>
                <a href="visitor_details.php" class="btn-ghost">Reset</a>
            </div>
        </form>

        <?php if ($pathFilter !== '' || $countryFilter !== ''): ?>
            <div class="mb-3 d-flex align-items-center gap-2 flex-wrap" style="font-size: 0.82rem;">
                <?php if ($pathFilter !== ''): ?>
                    <span style="color: var(--text-muted);">Filtered by page:</span>
                    <span class="ip-badge" style="font-size: 0.78rem;"><?php echo visitor_h($pathFilter); ?></span>
                <?php endif; ?>
                <?php if ($countryFilter !== ''): ?>
                    <span style="color: var(--text-muted);">Filtered by country:</span>
                    <span class="ip-badge" style="font-size: 0.78rem;"><?php echo visitor_flag_emoji($countryFilter) . ' ' . visitor_h(visitor_country_name_from_code($countryFilter)) . ' (' . visitor_h($countryFilter) . ')'; ?></span>
                <?php endif; ?>
                <?php $clearFilterParams = array_filter(['ip' => $ipFilter], static fn ($v) => $v !== ''); ?>
                <a href="visitor_details.php<?php echo $clearFilterParams !== [] ? '?' . http_build_query($clearFilterParams) : ''; ?>" class="btn-ghost" style="padding: 3px 9px; font-size: 0.75rem;">Clear filters</a>
            </div>
        <?php endif; ?>

        <div class="data-table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Visited At</th>
                        <th>IP Address</th>
                        <th>Page / Method</th>
                        <th>Referrer</th>
                        <th>Browser / OS / Device</th>
                        <th>User / Session</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5" style="color: var(--text-muted);">
                                <i class="fas fa-clock-rotate-left fa-3x mb-3 opacity-25"></i>
                                <p class="mb-0">No visitor activity records match your filter.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td style="white-space: nowrap; color: var(--text-muted);">
                                    <div style="color:#fff;"><?php echo visitor_h(date('M d, Y', strtotime($log['visited_at']))); ?></div>
                                    <small><?php echo visitor_h(date('h:i:s A', strtotime($log['visited_at']))); ?></small>
                                </td>
                                <td>
                                    <a href="visitor_details.php?ip=<?php echo urlencode((string) $log['ip_address']); ?>" class="ip-badge">
                                        <?php echo visitor_h($log['ip_address']); ?>
                                    </a>
                                    <div style="font-size:0.72rem; color:var(--text-muted); margin-top:4px; white-space:nowrap;">
                                        <?php echo visitor_flag_emoji($log['country_code'] ?? 'UNKNOWN'); ?>
                                        <?php echo visitor_h($log['country_name'] ?: 'Unknown'); ?>
                                    </div>
                                </td>
                                <td style="max-width: 260px;">
                                    <div style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="<?php echo visitor_h($log['page_url']); ?>">
                                        <span style="color:var(--primary); font-weight:700; font-size:0.75rem;"><?php echo visitor_h($log['method']); ?></span>
                                        <?php echo visitor_h($log['request_path']); ?>
                                    </div>
                                </td>
                                <td style="max-width: 190px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--text-muted);" title="<?php echo visitor_h($log['referrer'] ?? ''); ?>">
                                    <?php echo $log['referrer'] ? visitor_h($log['referrer']) : '<span style="opacity:0.5;">Direct</span>'; ?>
                                </td>
                                <td>
                                    <div><?php echo visitor_h($log['browser']); ?> &middot; <?php echo visitor_h($log['os']); ?></div>
                                    <small style="color:var(--text-muted);">
                                        <?php echo visitor_h($log['device_type']); ?>
                                        <?php if ((int) $log['is_bot'] === 1): ?>
                                            <span class="status-badge status-bot ms-1">Bot</span>
                                        <?php endif; ?>
                                    </small>
                                </td>
                                <td style="font-size: 0.78rem; color: var(--text-muted);">
                                    <?php if (! empty($log['user_username'])): ?>
                                        <div style="color:#fff;"><i class="fas fa-user me-1"></i><?php echo visitor_h($log['user_username']); ?></div>
                                    <?php else: ?>
                                        <div>Guest</div>
                                    <?php endif; ?>
                                    <?php if (! empty($log['session_key'])): ?>
                                        <small style="font-family:monospace; opacity:0.65;"><?php echo visitor_h(substr((string) $log['session_key'], 0, 10)); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ((int) $log['status_code'] === 403): ?>
                                        <span class="status-badge status-403">403 Blocked</span>
                                    <?php else: ?>
                                        <span class="status-badge status-200"><?php echo (int) $log['status_code']; ?> OK</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2" style="font-size: 0.82rem; color: var(--text-muted);">
            <div>Showing <?php echo count($logs); ?> of <?php echo number_format($totalRows); ?> visits (Page <?php echo $page; ?> of <?php echo $totalPages; ?>)</div>
            <div class="d-flex gap-2">
                <?php
                $baseParams = array_filter([
                    'ip'   => $ipFilter,
                    'path' => $pathFilter,
                    'country' => $countryFilter,
                    'q'    => $search,
                    'type' => $type !== 'all' ? $type : '',
                    'from' => $dateFrom,
                    'to'   => $dateTo,
                ], static fn ($v) => $v !== '');
                ?>
                <?php if ($page > 1): ?>
                    <a href="visitor_details.php?<?php echo http_build_query(array_merge($baseParams, ['page' => $page - 1])); ?>" class="btn-ghost">&laquo; Prev</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="visitor_details.php?<?php echo http_build_query(array_merge($baseParams, ['page' => $page + 1])); ?>" class="btn-ghost">Next &raquo;</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
