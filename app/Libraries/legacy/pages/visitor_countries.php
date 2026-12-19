<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/visitor_tracking.php';

$conn = visitor_tracking_pdo();
visitor_ensure_tables($conn);

$search   = trim((string) ($_GET['q'] ?? ''));
$dateFrom = trim((string) ($_GET['from'] ?? ''));
$dateTo   = trim((string) ($_GET['to'] ?? ''));
$page     = max(1, (int) ($_GET['page'] ?? 1));
$perPage  = 25;

$where  = [];
$params = [];

if ($search !== '') {
    $where[]  = "(COALESCE(country_name, '') LIKE ? OR COALESCE(country_code, '') LIKE ?)";
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}
if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $where[]  = 'visited_at >= ?';
    $params[] = $dateFrom . ' 00:00:00';
}
if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $where[]  = 'visited_at <= ?';
    $params[] = $dateTo . ' 23:59:59';
}

$whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

// Summary stats
$sumStmt = $conn->prepare("SELECT
    COUNT(DISTINCT COALESCE(NULLIF(country_code, ''), 'UNKNOWN')) AS total_countries,
    COUNT(*) AS total_hits,
    COUNT(DISTINCT ip_address) AS unique_ips
    FROM visitor_logs $whereSql");
$sumStmt->execute($params);
$sumRow = $sumStmt->fetch() ?: [];
$totalCountries = (int) ($sumRow['total_countries'] ?? 0);
$totalHits      = (int) ($sumRow['total_hits'] ?? 0);
$uniqueIps      = (int) ($sumRow['unique_ips'] ?? 0);

// Top country
$topStmt = $conn->prepare("SELECT COALESCE(NULLIF(country_code, ''), 'UNKNOWN') AS c_code,
        COALESCE(MAX(country_name), 'Unknown') AS c_name,
        COUNT(*) AS hits
    FROM visitor_logs $whereSql
    GROUP BY c_code
    ORDER BY hits DESC
    LIMIT 1");
$topStmt->execute($params);
$topCountry = $topStmt->fetch() ?: null;

// Count countries for pagination
$countStmt = $conn->prepare("SELECT COUNT(DISTINCT COALESCE(NULLIF(country_code, ''), 'UNKNOWN')) FROM visitor_logs $whereSql");
$countStmt->execute($params);
$totalRows  = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$sql = "SELECT
        COALESCE(NULLIF(country_code, ''), 'UNKNOWN') AS c_code,
        COALESCE(MAX(country_name), 'Unknown') AS c_name,
        COUNT(*) AS hits,
        COUNT(DISTINCT ip_address) AS unique_ips,
        COALESCE(SUM(CASE WHEN is_bot = 0 THEN 1 ELSE 0 END), 0) AS human_hits,
        COALESCE(SUM(CASE WHEN is_bot = 1 THEN 1 ELSE 0 END), 0) AS bot_hits,
        COALESCE(SUM(CASE WHEN status_code = 403 THEN 1 ELSE 0 END), 0) AS blocked_hits,
        MIN(visited_at) AS first_visit,
        MAX(visited_at) AS last_visit
    FROM visitor_logs
    $whereSql
    GROUP BY c_code
    ORDER BY hits DESC, unique_ips DESC
    LIMIT $perPage OFFSET $offset";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Top page per country
$topPageStmt = $conn->prepare("SELECT request_path, COUNT(*) AS hits
    FROM visitor_logs
    WHERE COALESCE(NULLIF(country_code, ''), 'UNKNOWN') = ?
    GROUP BY request_path
    ORDER BY hits DESC
    LIMIT 1");
$topPagesByCountry = [];
foreach ($rows as $row) {
    $topPageStmt->execute([(string) $row['c_code']]);
    $tp = $topPageStmt->fetch();
    $topPagesByCountry[(string) $row['c_code']] = $tp ?: null;
}

$page_title   = "Visitors by Country";
$current_page = "visitor_countries.php";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    <style>
        .page-header { text-align: left; margin-bottom: 1.75rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.25rem; }
        .page-header h1 { font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        @media (max-width: 992px) { .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 576px) { .stats-grid { grid-template-columns: 1fr; } }
        .stat-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; padding: 1.15rem 1.25rem; display: flex; align-items: center; justify-content: space-between; }
        .stat-label { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.6px; color: var(--text-muted); font-weight: 700; margin-bottom: 0.35rem; }
        .stat-value { font-size: 1.55rem; font-weight: 800; color: #fff; line-height: 1.1; }
        .stat-sub { font-size: 0.78rem; color: var(--text-muted); margin-top: 3px; }
        .stat-icon { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; background: var(--bg-input); border: 1px solid var(--border-color); color: var(--primary); }
        .admin-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3); padding: 1.5rem; margin-bottom: 1.25rem; }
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
        .country-cell { display: inline-flex; align-items: center; gap: 9px; }
        .country-flag { font-size: 1.35rem; line-height: 1; }
        .country-name { font-weight: 600; color: #fff; }
        .country-code { font-family: monospace; font-size: 0.72rem; color: var(--text-muted); background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 6px; padding: 2px 6px; margin-left: 4px; }
        .page-link { color: var(--primary); font-family: monospace; font-size: 0.8rem; text-decoration: none; }
        .page-link:hover { text-decoration: underline; color: #fff; }
        .btn-sm-action { padding: 5px 10px; border-radius: 7px; font-size: 0.74rem; font-weight: 600; border: 1px solid var(--border-color); background: var(--bg-input); color: #fff; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; white-space: nowrap; }
        .btn-sm-action:hover { border-color: var(--primary); color: #fff; }
        .filter-bar { display: flex; flex-wrap: wrap; gap: 0.6rem; align-items: center; justify-content: space-between; }
        .filter-group { display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center; }
        .pagination-bar { display: flex; justify-content: space-between; align-items: center; margin-top: 1rem; flex-wrap: wrap; gap: 0.75rem; font-size: 0.82rem; color: var(--text-muted); }
        .dt-muted { font-size: 0.78rem; color: var(--text-muted); white-space: nowrap; }
    </style>

    <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h6 class="text-uppercase text-danger fw-bold mb-2" style="letter-spacing: 4px; font-size: 0.75rem;">Visitor Tracking // Geo Analytics</h6>
            <h1>Visitors by Country</h1>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="visitor_ips.php" class="btn-ghost"><i class="fas fa-network-wired"></i> IP List</a>
            <a href="visitor_pages.php" class="btn-ghost"><i class="fas fa-file-lines"></i> Visited Pages</a>
            <a href="visitor_details.php" class="btn-ghost"><i class="fas fa-list-ul"></i> Visitor Details</a>
            <a href="visitor_report.php" class="btn-ghost"><i class="fas fa-chart-bar"></i> Visitor Report</a>
            <a href="ip_ban.php" class="premium-btn"><i class="fas fa-ban"></i> IP Ban Tracking</a>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div>
                <div class="stat-label">Countries</div>
                <div class="stat-value"><?php echo number_format($totalCountries); ?></div>
            </div>
            <div class="stat-icon"><i class="fas fa-earth-americas"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Visits</div>
                <div class="stat-value"><?php echo number_format($totalHits); ?></div>
            </div>
            <div class="stat-icon"><i class="fas fa-mouse-pointer"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Unique Visitor IPs</div>
                <div class="stat-value"><?php echo number_format($uniqueIps); ?></div>
            </div>
            <div class="stat-icon" style="color: var(--success);"><i class="fas fa-user-check"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Top Country</div>
                <div class="stat-value" style="font-size: 1.15rem;">
                    <?php if ($topCountry): ?>
                        <?php echo visitor_flag_emoji($topCountry['c_code']); ?>
                        <?php echo visitor_h($topCountry['c_name']); ?>
                    <?php else: ?>
                        &mdash;
                    <?php endif; ?>
                </div>
                <?php if ($topCountry): ?>
                    <div class="stat-sub"><?php echo number_format((int) $topCountry['hits']); ?> visits</div>
                <?php endif; ?>
            </div>
            <div class="stat-icon" style="color: #fbbf24;"><i class="fas fa-trophy"></i></div>
        </div>
    </div>

    <div class="admin-card">
        <form method="GET" class="filter-bar mb-3">
            <div class="filter-group">
                <input type="text" name="q" value="<?php echo visitor_h($search); ?>" placeholder="Search country or code..." class="form-control-dark" style="min-width: 210px;">
                <input type="date" name="from" value="<?php echo visitor_h($dateFrom); ?>" class="form-control-dark" title="From Date">
                <input type="date" name="to" value="<?php echo visitor_h($dateTo); ?>" class="form-control-dark" title="To Date">
                <button type="submit" class="premium-btn"><i class="fas fa-filter"></i> Filter</button>
                <a href="visitor_countries.php" class="btn-ghost">Reset</a>
            </div>
        </form>

        <div class="data-table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Country</th>
                        <th>Unique IPs</th>
                        <th>Total Visits</th>
                        <th>Human / Bot</th>
                        <th>Top Page</th>
                        <th>First / Last Visit</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5" style="color: var(--text-muted);">
                                <i class="fas fa-earth-americas fa-3x mb-3 opacity-25"></i>
                                <p class="mb-0">No country records match your filter.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rows as $row): ?>
                            <?php
                            $cCode = (string) $row['c_code'];
                            $cName = (string) $row['c_name'];
                            $tp    = $topPagesByCountry[$cCode] ?? null;
                            ?>
                            <tr>
                                <td>
                                    <span class="country-cell">
                                        <span class="country-flag"><?php echo visitor_flag_emoji($cCode); ?></span>
                                        <span class="country-name"><?php echo visitor_h($cName); ?></span>
                                        <span class="country-code"><?php echo visitor_h($cCode); ?></span>
                                    </span>
                                </td>
                                <td><strong><?php echo number_format((int) $row['unique_ips']); ?></strong></td>
                                <td><strong><?php echo number_format((int) $row['hits']); ?></strong></td>
                                <td style="font-size: 0.8rem;">
                                    <span style="color: var(--success);"><?php echo number_format((int) $row['human_hits']); ?> human</span>
                                    &middot;
                                    <span style="color: #fbbf24;"><?php echo number_format((int) $row['bot_hits']); ?> bot</span>
                                </td>
                                <td style="max-width: 230px;">
                                    <?php if ($tp): ?>
                                        <a href="visitor_details.php?<?php echo http_build_query(['country' => $cCode, 'path' => (string) $tp['request_path']]); ?>" class="page-link" title="<?php echo visitor_h((string) $tp['request_path']); ?>">
                                            <?php echo visitor_h((string) $tp['request_path']); ?>
                                        </a>
                                        <small style="color: var(--text-muted);">(&times;<?php echo number_format((int) $tp['hits']); ?>)</small>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted);">&mdash;</span>
                                    <?php endif; ?>
                                </td>
                                <td class="dt-muted">
                                    <div>Last: <span style="color: #fff;"><?php echo visitor_h(visitor_fmt_dt($row['last_visit'])); ?></span></div>
                                    <div>First: <?php echo visitor_h(visitor_fmt_date($row['first_visit'])); ?></div>
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <a href="visitor_ips.php?country=<?php echo urlencode($cCode); ?>" class="btn-sm-action" title="IPs from this country">
                                        <i class="fas fa-network-wired"></i> IPs
                                    </a>
                                    <a href="visitor_pages.php?country=<?php echo urlencode($cCode); ?>" class="btn-sm-action" title="Pages visited from this country">
                                        <i class="fas fa-file-lines"></i> Pages
                                    </a>
                                    <a href="visitor_details.php?country=<?php echo urlencode($cCode); ?>" class="btn-sm-action" title="Visit logs from this country">
                                        <i class="fas fa-clock-rotate-left"></i> Logs
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="pagination-bar">
            <div>Showing <?php echo count($rows); ?> of <?php echo number_format($totalRows); ?> countries (Page <?php echo $page; ?> of <?php echo $totalPages; ?>)</div>
            <div class="filter-group">
                <?php
                $baseParams = array_filter([
                    'q'    => $search,
                    'from' => $dateFrom,
                    'to'   => $dateTo,
                ], static fn ($v) => $v !== '');
                ?>
                <?php if ($page > 1): ?>
                    <a href="visitor_countries.php?<?php echo http_build_query(array_merge($baseParams, ['page' => $page - 1])); ?>" class="btn-ghost">&laquo; Prev</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="visitor_countries.php?<?php echo http_build_query(array_merge($baseParams, ['page' => $page + 1])); ?>" class="btn-ghost">Next &raquo;</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
