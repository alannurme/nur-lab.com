<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/visitor_tracking.php';

$conn = visitor_tracking_pdo();
visitor_ensure_tables($conn);

// Handle quick Ban / Unban actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = (string) ($_POST['action'] ?? '');
    $ip      = trim((string) ($_POST['ip_address'] ?? ''));
    $adminBy = (string) ($_SESSION['username'] ?? 'Admin');

    if ($action === 'ban_ip') {
        $reason = trim((string) ($_POST['reason'] ?? 'Banned from IP List'));
        $res    = visitor_ban_ip($ip, $reason, null, $adminBy, $conn);
        visitor_flash_set($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    } elseif ($action === 'unban_ip') {
        $res = visitor_unban_ip($ip, $adminBy, $conn);
        visitor_flash_set($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    }

    $qs = $_GET;
    $redir = ADMIN_URL . '/pages/visitor_ips.php' . ($qs !== [] ? '?' . http_build_query($qs) : '');
    header('Location: ' . $redir);
    exit;
}

$flash   = visitor_flash_get();
$search  = trim((string) ($_GET['q'] ?? ''));
$filter  = (string) ($_GET['filter'] ?? 'all'); // all, human, bot, banned
$countryFilter = trim((string) ($_GET['country'] ?? ''));
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;
$offset  = ($page - 1) * $perPage;

// Summary stats
$stats = [
    'total_ips'    => (int) $conn->query("SELECT COUNT(*) FROM visitor_ips")->fetchColumn(),
    'human_ips'    => (int) $conn->query("SELECT COUNT(*) FROM visitor_ips WHERE is_bot = 0")->fetchColumn(),
    'bot_ips'      => (int) $conn->query("SELECT COUNT(*) FROM visitor_ips WHERE is_bot = 1")->fetchColumn(),
    'banned_active'=> (int) $conn->query("SELECT COUNT(*) FROM banned_ips WHERE is_active = 1 AND (expires_at IS NULL OR expires_at > NOW())")->fetchColumn(),
    'countries'    => (int) $conn->query("SELECT COUNT(DISTINCT COALESCE(NULLIF(country_code, ''), 'UNKNOWN')) FROM visitor_ips")->fetchColumn(),
];

$where  = [];
$params = [];

if ($search !== '') {
    $where[]  = "(vi.ip_address LIKE ? OR vi.last_page LIKE ? OR vi.browser LIKE ? OR vi.os LIKE ? OR vi.country_name LIKE ? OR vi.country_code LIKE ?)";
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($countryFilter !== '') {
    $where[]  = "COALESCE(NULLIF(vi.country_code, ''), 'UNKNOWN') = ?";
    $params[] = $countryFilter;
}

if ($filter === 'human') {
    $where[] = "vi.is_bot = 0";
} elseif ($filter === 'bot') {
    $where[] = "vi.is_bot = 1";
} elseif ($filter === 'banned') {
    $where[] = "bi.id IS NOT NULL";
}

$whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

$joinSql = "FROM visitor_ips vi
    LEFT JOIN banned_ips bi
        ON bi.ip_address = vi.ip_address
        AND bi.is_active = 1
        AND (bi.expires_at IS NULL OR bi.expires_at > NOW())";

$countStmt = $conn->prepare("SELECT COUNT(*) $joinSql $whereSql");
$countStmt->execute($params);
$totalRows  = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page   = $totalPages;
    $offset = ($page - 1) * $perPage;
}

$sql = "SELECT vi.*,
        bi.id AS ban_id,
        bi.reason AS ban_reason,
        bi.expires_at AS ban_expires_at,
        bi.blocked_attempts AS ban_blocked_attempts,
        (SELECT COUNT(DISTINCT vl.request_path) FROM visitor_logs vl WHERE vl.ip_address = vi.ip_address) AS pages_visited
    $joinSql
    $whereSql
    ORDER BY vi.last_seen DESC
    LIMIT $perPage OFFSET $offset";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$countryOptions = $conn->query("SELECT DISTINCT COALESCE(NULLIF(country_code, ''), 'UNKNOWN') AS code, COALESCE(MAX(country_name), 'Unknown') AS name FROM visitor_ips GROUP BY code ORDER BY name ASC")->fetchAll();
$filterQs = http_build_query(array_filter(['q' => $search, 'country' => $countryFilter], static fn ($v) => $v !== ''));

$page_title   = "Visitor IP List";
$current_page = "visitor_ips.php";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    <style>
        .page-header { text-align: left; margin-bottom: 1.75rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.25rem; }
        .page-header h1 { font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        @media (max-width: 576px) { .stats-grid { grid-template-columns: 1fr; } }
        .stat-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; padding: 1.15rem 1.25rem; display: flex; align-items: center; justify-content: space-between; }
        .stat-label { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.6px; color: var(--text-muted); font-weight: 700; margin-bottom: 0.35rem; }
        .stat-value { font-size: 1.55rem; font-weight: 800; color: #fff; line-height: 1.1; }
        .stat-icon { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; background: var(--bg-input); border: 1px solid var(--border-color); color: var(--primary); }
        .admin-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3); padding: 1.5rem; }
        .filter-bar { display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: center; justify-content: space-between; margin-bottom: 1.25rem; }
        .filter-group { display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center; }
        .form-control-dark { background: var(--bg-input); border: 1px solid var(--border-color); color: #fff; border-radius: 8px; padding: 0.5rem 0.85rem; font-size: 0.86rem; outline: none; }
        .form-control-dark:focus { border-color: var(--primary); }
        .premium-btn { background: var(--primary); border: 1px solid var(--primary); color: #fff; padding: 0.5rem 1rem; border-radius: 8px; font-weight: 600; font-size: 0.84rem; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
        .premium-btn:hover { opacity: 0.92; color: #fff; }
        .btn-ghost { background: var(--bg-input); border: 1px solid var(--border-color); color: var(--text-muted); padding: 0.48rem 0.85rem; border-radius: 8px; font-size: 0.82rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
        .btn-ghost:hover, .btn-ghost.active { border-color: var(--primary); color: #fff; background: rgba(var(--primary-rgb), 0.12); }
        .data-table-container { overflow-x: auto; -webkit-overflow-scrolling: touch; width: 100%; }
        .admin-table { width: 100%; border-collapse: collapse; }
        .admin-table th { background: var(--bg-darker); padding: 12px 14px; color: var(--text-muted); font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; border-bottom: 1px solid var(--border-color); text-align: left; white-space: nowrap; }
        .admin-table td { padding: 12px 14px; vertical-align: middle; color: #fff; font-size: 0.86rem; border-bottom: 1px solid var(--border-color); }
        .admin-table tr:hover td { background: rgba(0,0,0,0.15); }
        .ip-badge { background: var(--bg-input); border: 1px solid var(--border-color); padding: 4px 9px; border-radius: 8px; color: #fff; font-family: monospace; font-size: 0.8rem; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
        .ip-badge:hover { border-color: var(--primary); color: #fff; }
        .status-badge { padding: 3px 8px; border-radius: 8px; font-size: 0.7rem; font-weight: 700; letter-spacing: 0.4px; text-transform: uppercase; display: inline-flex; align-items: center; gap: 4px; }
        .status-active { background: rgba(var(--success-rgb), 0.12); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.2); }
        .status-banned { background: rgba(var(--danger-rgb), 0.12); color: var(--danger); border: 1px solid rgba(var(--danger-rgb), 0.2); }
        .status-bot { background: rgba(245, 158, 11, 0.12); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.25); }
        .btn-sm-action { padding: 5px 10px; border-radius: 7px; font-size: 0.76rem; font-weight: 600; border: 1px solid var(--border-color); background: var(--bg-input); color: #fff; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; }
        .btn-sm-action:hover { border-color: var(--primary); color: #fff; }
        .btn-sm-danger:hover { background: var(--danger); border-color: var(--danger); color: #fff; }
        .btn-sm-success:hover { background: var(--success); border-color: var(--success); color: #fff; }
        .alert-box { padding: 0.85rem 1rem; border-radius: 10px; font-size: 0.86rem; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: rgba(var(--success-rgb), 0.12); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.25); }
        .alert-error { background: rgba(var(--danger-rgb), 0.12); color: var(--danger); border: 1px solid rgba(var(--danger-rgb), 0.25); }
        .pagination-bar { display: flex; justify-content: space-between; align-items: center; margin-top: 1.25rem; flex-wrap: wrap; gap: 0.75rem; font-size: 0.82rem; color: var(--text-muted); }
        .country-cell { display: inline-flex; align-items: center; gap: 7px; }
        .country-flag { font-size: 1.2rem; line-height: 1; }
        .country-code { font-family: monospace; font-size: 0.68rem; color: var(--text-muted); background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 6px; padding: 1px 5px; }
    </style>

    <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h6 class="text-uppercase text-danger fw-bold mb-2" style="letter-spacing: 4px; font-size: 0.75rem;">Visitor Tracking // IP Registry</h6>
            <h1>Visitor IP List</h1>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="visitor_pages.php" class="btn-ghost"><i class="fas fa-file-lines"></i> Visited Pages</a>
            <a href="visitor_countries.php" class="btn-ghost"><i class="fas fa-earth-americas"></i> Countries</a>
            <a href="visitor_details.php" class="btn-ghost"><i class="fas fa-list-ul"></i> Visitor Details</a>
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

    <div class="stats-grid">
        <div class="stat-card">
            <div>
                <div class="stat-label">Unique IPs</div>
                <div class="stat-value"><?php echo number_format($stats['total_ips']); ?></div>
            </div>
            <div class="stat-icon"><i class="fas fa-network-wired"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Human Visitors</div>
                <div class="stat-value"><?php echo number_format($stats['human_ips']); ?></div>
            </div>
            <div class="stat-icon" style="color: var(--success);"><i class="fas fa-user-check"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Bot / Crawler IPs</div>
                <div class="stat-value"><?php echo number_format($stats['bot_ips']); ?></div>
            </div>
            <div class="stat-icon" style="color: #fbbf24;"><i class="fas fa-robot"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Active Banned IPs</div>
                <div class="stat-value"><?php echo number_format($stats['banned_active']); ?></div>
            </div>
            <div class="stat-icon" style="color: var(--danger);"><i class="fas fa-shield-halved"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Countries</div>
                <div class="stat-value"><?php echo number_format($stats['countries']); ?></div>
            </div>
            <div class="stat-icon" style="color: #60a5fa;"><i class="fas fa-earth-americas"></i></div>
        </div>
    </div>

    <div class="admin-card">
        <form method="GET" class="filter-bar">
            <div class="filter-group">
                <a href="visitor_ips.php?filter=all<?php echo $filterQs !== '' ? '&' . visitor_h($filterQs) : ''; ?>" class="btn-ghost <?php echo $filter === 'all' ? 'active' : ''; ?>">All</a>
                <a href="visitor_ips.php?filter=human<?php echo $filterQs !== '' ? '&' . visitor_h($filterQs) : ''; ?>" class="btn-ghost <?php echo $filter === 'human' ? 'active' : ''; ?>">Humans</a>
                <a href="visitor_ips.php?filter=bot<?php echo $filterQs !== '' ? '&' . visitor_h($filterQs) : ''; ?>" class="btn-ghost <?php echo $filter === 'bot' ? 'active' : ''; ?>">Bots</a>
                <a href="visitor_ips.php?filter=banned<?php echo $filterQs !== '' ? '&' . visitor_h($filterQs) : ''; ?>" class="btn-ghost <?php echo $filter === 'banned' ? 'active' : ''; ?>">Banned</a>
            </div>
            <div class="filter-group">
                <input type="hidden" name="filter" value="<?php echo visitor_h($filter); ?>">
                <select name="country" class="form-control-dark">
                    <option value="">All Countries</option>
                    <?php foreach ($countryOptions as $co): ?>
                        <option value="<?php echo visitor_h($co['code']); ?>" <?php echo $countryFilter === (string) $co['code'] ? 'selected' : ''; ?>>
                            <?php echo visitor_flag_emoji($co['code']) . ' ' . visitor_h($co['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="q" value="<?php echo visitor_h($search); ?>" placeholder="Search IP, page, country..." class="form-control-dark" style="min-width: 230px;">
                <button type="submit" class="premium-btn"><i class="fas fa-search"></i> Search</button>
                <?php if ($search !== '' || $filter !== 'all' || $countryFilter !== ''): ?>
                    <a href="visitor_ips.php" class="btn-ghost">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <div class="data-table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>IP Address</th>
                        <th>Country</th>
                        <th>Visits</th>
                        <th>Device / Browser</th>
                        <th>Last Visited Page</th>
                        <th>First / Last Seen</th>
                        <th>Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5" style="color: var(--text-muted);">
                                <i class="fas fa-globe fa-3x mb-3 opacity-25"></i>
                                <p class="mb-0">No visitor IP records found yet.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rows as $row): ?>
                            <?php $isBanned = ! empty($row['ban_id']); ?>
                            <tr>
                                <td>
                                    <a href="visitor_details.php?ip=<?php echo urlencode((string) $row['ip_address']); ?>" class="ip-badge" title="View all visits from this IP">
                                        <i class="fas fa-location-dot" style="color: var(--primary);"></i>
                                        <?php echo visitor_h($row['ip_address']); ?>
                                    </a>
                                </td>
                                <td>
                                    <span class="country-cell" title="<?php echo visitor_h(($row['country_name'] ?? 'Unknown') . ' (' . ($row['country_code'] ?? 'UNKNOWN') . ')'); ?>">
                                        <span class="country-flag"><?php echo visitor_flag_emoji($row['country_code'] ?? 'UNKNOWN'); ?></span>
                                        <span><?php echo visitor_h($row['country_name'] ?: 'Unknown'); ?></span>
                                        <span class="country-code"><?php echo visitor_h($row['country_code'] ?: 'UNKNOWN'); ?></span>
                                    </span>
                                </td>
                                <td>
                                    <strong><?php echo number_format((int) $row['total_visits']); ?></strong>
                                    <div><small style="color: var(--text-muted);"><?php echo number_format((int) ($row['pages_visited'] ?? 0)); ?> pages</small></div>
                                </td>
                                <td>
                                    <div><?php echo visitor_h($row['browser']); ?> &middot; <?php echo visitor_h($row['os']); ?></div>
                                    <small style="color: var(--text-muted);">
                                        <?php echo visitor_h($row['device_type']); ?>
                                        <?php if ((int) $row['is_bot'] === 1): ?>
                                            <span class="status-badge status-bot ms-1">Bot</span>
                                        <?php endif; ?>
                                    </small>
                                </td>
                                <td style="max-width: 260px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo visitor_h($row['last_page']); ?>">
                                    <?php echo visitor_h($row['last_page'] ?: '/'); ?>
                                </td>
                                <td style="font-size: 0.8rem; color: var(--text-muted);">
                                    <div>Last: <span style="color: #fff;"><?php echo visitor_h(visitor_fmt_dt($row['last_seen'])); ?></span></div>
                                    <div>First: <?php echo visitor_h(visitor_fmt_date($row['first_seen'])); ?></div>
                                </td>
                                <td>
                                    <?php if ($isBanned): ?>
                                        <span class="status-badge status-banned" title="<?php echo visitor_h($row['ban_reason'] ?? ''); ?>">
                                            <i class="fas fa-ban"></i> Banned
                                        </span>
                                    <?php else: ?>
                                        <span class="status-badge status-active">
                                            <i class="fas fa-check-circle"></i> Active
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <a href="visitor_pages.php?ip=<?php echo urlencode((string) $row['ip_address']); ?>" class="btn-sm-action" title="Visited Pages by this IP">
                                        <i class="fas fa-file-lines"></i> Pages
                                    </a>
                                    <a href="visitor_details.php?ip=<?php echo urlencode((string) $row['ip_address']); ?>" class="btn-sm-action" title="Visitor Details">
                                        <i class="fas fa-eye"></i> Details
                                    </a>
                                    <?php if ($isBanned): ?>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Unban IP <?php echo visitor_h($row['ip_address']); ?>?');">
                                            <input type="hidden" name="action" value="unban_ip">
                                            <input type="hidden" name="ip_address" value="<?php echo visitor_h($row['ip_address']); ?>">
                                            <button type="submit" class="btn-sm-action btn-sm-success"><i class="fas fa-unlock"></i> Unban</button>
                                        </form>
                                    <?php else: ?>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Ban IP <?php echo visitor_h($row['ip_address']); ?> from accessing the public website?');">
                                            <input type="hidden" name="action" value="ban_ip">
                                            <input type="hidden" name="ip_address" value="<?php echo visitor_h($row['ip_address']); ?>">
                                            <input type="hidden" name="reason" value="Banned from Visitor IP List">
                                            <button type="submit" class="btn-sm-action btn-sm-danger"><i class="fas fa-ban"></i> Ban</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="pagination-bar">
            <div>Showing <?php echo count($rows); ?> of <?php echo number_format($totalRows); ?> IPs (Page <?php echo $page; ?> of <?php echo $totalPages; ?>)</div>
            <div class="filter-group">
                <?php
                $baseParams = ['filter' => $filter];
                if ($search !== '') {
                    $baseParams['q'] = $search;
                }
                if ($countryFilter !== '') {
                    $baseParams['country'] = $countryFilter;
                }
                ?>
                <?php if ($page > 1): ?>
                    <a href="visitor_ips.php?<?php echo http_build_query(array_merge($baseParams, ['page' => $page - 1])); ?>" class="btn-ghost">&laquo; Prev</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="visitor_ips.php?<?php echo http_build_query(array_merge($baseParams, ['page' => $page + 1])); ?>" class="btn-ghost">Next &raquo;</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
