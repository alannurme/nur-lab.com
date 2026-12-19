<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/visitor_tracking.php';

$conn = visitor_tracking_pdo();
visitor_ensure_tables($conn);

$ipFilter   = trim((string) ($_GET['ip'] ?? ''));
$pathFilter = trim((string) ($_GET['path'] ?? ''));
$countryFilter = trim((string) ($_GET['country'] ?? ''));
$search     = trim((string) ($_GET['q'] ?? ''));
$dateFrom   = trim((string) ($_GET['from'] ?? ''));
$dateTo     = trim((string) ($_GET['to'] ?? ''));
$page       = max(1, (int) ($_GET['page'] ?? 1));
$perPage    = 10;

$where  = [];
$params = [];

if ($ipFilter !== '') {
    $where[]  = 'ip_address = ?';
    $params[] = $ipFilter;
}
if ($pathFilter !== '') {
    $where[]  = 'request_path = ?';
    $params[] = $pathFilter;
}
if ($countryFilter !== '') {
    $where[]  = "ip_address IN (SELECT ip_address FROM visitor_ips WHERE COALESCE(NULLIF(country_code, ''), 'UNKNOWN') = ?)";
    $params[] = $countryFilter;
}
if ($search !== '') {
    $where[]  = '(ip_address LIKE ? OR request_path LIKE ? OR referrer LIKE ?)';
    $like     = '%' . $search . '%';
    $params[] = $like;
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

// Summary stats for the active filter
$sumStmt = $conn->prepare("SELECT
    COUNT(*) AS total_hits,
    COUNT(DISTINCT ip_address) AS unique_ips,
    COUNT(DISTINCT request_path) AS unique_pages,
    COUNT(DISTINCT ip_address, request_path) AS ip_page_pairs
    FROM visitor_logs $whereSql");
$sumStmt->execute($params);
$sumRow = $sumStmt->fetch() ?: [];
$totalHits    = (int) ($sumRow['total_hits'] ?? 0);
$uniqueIps    = (int) ($sumRow['unique_ips'] ?? 0);
$uniquePages  = (int) ($sumRow['unique_pages'] ?? 0);
$ipPagePairs  = (int) ($sumRow['ip_page_pairs'] ?? 0);
$repeatVisits = max(0, $totalHits - $ipPagePairs);

// Paginate visitor IPs
$ipCountStmt = $conn->prepare("SELECT COUNT(DISTINCT ip_address) FROM visitor_logs $whereSql");
$ipCountStmt->execute($params);
$totalIps   = (int) $ipCountStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalIps / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$ipStmt = $conn->prepare("SELECT ip_address,
        COUNT(*) AS total_hits,
        COUNT(DISTINCT request_path) AS pages_count,
        MIN(visited_at) AS first_seen,
        MAX(visited_at) AS last_seen
    FROM visitor_logs
    $whereSql
    GROUP BY ip_address
    ORDER BY last_seen DESC
    LIMIT $perPage OFFSET $offset");
$ipStmt->execute($params);
$ipRows = $ipStmt->fetchAll();

$countryByIp = [];
if ($ipRows !== []) {
    $geoIps         = array_map(static fn ($r) => (string) $r['ip_address'], $ipRows);
    $geoPlaceholders = implode(',', array_fill(0, count($geoIps), '?'));
    $geoStmt = $conn->prepare("SELECT ip_address, country_code, country_name FROM visitor_ips WHERE ip_address IN ($geoPlaceholders)");
    $geoStmt->execute($geoIps);
    foreach ($geoStmt->fetchAll() as $geoRow) {
        $countryByIp[(string) $geoRow['ip_address']] = $geoRow;
    }
}

$countryOptions = $conn->query("SELECT DISTINCT COALESCE(NULLIF(country_code, ''), 'UNKNOWN') AS code, COALESCE(MAX(country_name), 'Unknown') AS name FROM visitor_ips GROUP BY code ORDER BY name ASC")->fetchAll();

// Pages visited by each IP on this page (with repeat count + last visit details)
$pagesByIp = [];
if ($ipRows !== []) {
    $ips            = array_map(static fn ($r) => (string) $r['ip_address'], $ipRows);
    $inPlaceholders = implode(',', array_fill(0, count($ips), '?'));
    $pageWhere      = $where;
    $pageWhere[]    = "ip_address IN ($inPlaceholders)";
    $pageParams     = array_merge($params, $ips);
    $pageWhereSql   = 'WHERE ' . implode(' AND ', $pageWhere);

    $pStmt = $conn->prepare("SELECT
            g.ip_address,
            g.request_path,
            g.hits,
            g.first_visit,
            g.last_visit,
            l.referrer AS last_referrer,
            l.method AS last_method,
            l.status_code AS last_status,
            l.browser AS last_browser,
            l.os AS last_os,
            l.device_type AS last_device
        FROM (
            SELECT ip_address, request_path,
                COUNT(*) AS hits,
                MIN(visited_at) AS first_visit,
                MAX(visited_at) AS last_visit,
                MAX(id) AS last_id
            FROM visitor_logs
            $pageWhereSql
            GROUP BY ip_address, request_path
        ) g
        INNER JOIN visitor_logs l ON l.id = g.last_id
        ORDER BY g.ip_address ASC, g.hits DESC, g.last_visit DESC");
    $pStmt->execute($pageParams);
    foreach ($pStmt->fetchAll() as $pRow) {
        $pagesByIp[(string) $pRow['ip_address']][] = $pRow;
    }
}

$page_title   = "Visited Pages by IP";
$current_page = "visitor_pages.php";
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
        .admin-table th { background: var(--bg-darker); padding: 11px 13px; color: var(--text-muted); font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; border-bottom: 1px solid var(--border-color); text-align: left; white-space: nowrap; }
        .admin-table td { padding: 11px 13px; vertical-align: middle; color: #fff; font-size: 0.84rem; border-bottom: 1px solid var(--border-color); }
        .admin-table tr:hover td { background: rgba(0,0,0,0.15); }
        .admin-table tr.row-highlight td { background: rgba(var(--primary-rgb), 0.08); }
        .ip-card { padding: 1.25rem 1.35rem; }
        .ip-card-head { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 0.9rem; }
        .ip-badge { background: var(--bg-input); border: 1px solid var(--border-color); padding: 5px 10px; border-radius: 8px; color: #fff; font-family: monospace; font-size: 0.86rem; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
        .ip-badge:hover { border-color: var(--primary); color: #fff; }
        .ip-mini-stats { display: flex; flex-wrap: wrap; gap: 1.25rem; margin-bottom: 1rem; padding: 0.75rem 0.9rem; background: var(--bg-darker); border: 1px solid var(--border-color); border-radius: 8px; }
        .ip-mini-stats .mini-item small { display: block; color: var(--text-muted); font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; }
        .ip-mini-stats .mini-item span { color: #fff; font-size: 0.86rem; font-weight: 600; }
        .page-link { color: var(--primary); font-family: monospace; font-size: 0.82rem; text-decoration: none; word-break: break-all; }
        .page-link:hover { text-decoration: underline; color: #fff; }
        .hit-badge { display: inline-flex; align-items: center; justify-content: center; min-width: 34px; padding: 3px 8px; border-radius: 8px; background: var(--bg-input); border: 1px solid var(--border-color); color: #fff; font-weight: 700; font-size: 0.8rem; }
        .hit-badge.hit-repeat { background: rgba(245, 158, 11, 0.12); border-color: rgba(245, 158, 11, 0.3); color: #fbbf24; }
        .status-badge { padding: 3px 8px; border-radius: 8px; font-size: 0.66rem; font-weight: 700; letter-spacing: 0.4px; text-transform: uppercase; display: inline-flex; align-items: center; gap: 4px; }
        .status-repeat { background: rgba(245, 158, 11, 0.12); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.25); margin-left: 4px; }
        .status-200 { background: rgba(var(--success-rgb), 0.12); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.2); }
        .status-403 { background: rgba(var(--danger-rgb), 0.12); color: var(--danger); border: 1px solid rgba(var(--danger-rgb), 0.2); }
        .dt-muted { font-size: 0.78rem; color: var(--text-muted); white-space: nowrap; }
        .ref-cell { max-width: 190px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--text-muted); font-size: 0.78rem; }
        .btn-sm-action { padding: 5px 10px; border-radius: 7px; font-size: 0.74rem; font-weight: 600; border: 1px solid var(--border-color); background: var(--bg-input); color: #fff; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; white-space: nowrap; }
        .btn-sm-action:hover { border-color: var(--primary); color: #fff; }
        .filter-bar { display: flex; flex-wrap: wrap; gap: 0.6rem; align-items: center; justify-content: space-between; }
        .filter-group { display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center; }
        .pagination-bar { display: flex; justify-content: space-between; align-items: center; margin-top: 1rem; flex-wrap: wrap; gap: 0.75rem; font-size: 0.82rem; color: var(--text-muted); }
        .active-filter-chip { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; background: rgba(var(--primary-rgb), 0.12); border: 1px solid rgba(var(--primary-rgb), 0.35); color: #fff; font-size: 0.78rem; text-decoration: none; }
        .active-filter-chip:hover { color: #fff; border-color: var(--primary); }
    </style>

    <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h6 class="text-uppercase text-danger fw-bold mb-2" style="letter-spacing: 4px; font-size: 0.75rem;">Visitor Tracking // Page Visits</h6>
            <h1>Visited Pages by IP</h1>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="visitor_ips.php" class="btn-ghost"><i class="fas fa-network-wired"></i> IP List</a>
            <a href="visitor_countries.php" class="btn-ghost"><i class="fas fa-earth-americas"></i> Countries</a>
            <a href="visitor_details.php" class="btn-ghost"><i class="fas fa-list-ul"></i> Visitor Details</a>
            <a href="visitor_report.php" class="btn-ghost"><i class="fas fa-chart-bar"></i> Visitor Report</a>
            <a href="ip_ban.php" class="premium-btn"><i class="fas fa-ban"></i> IP Ban Tracking</a>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Page Visits</div>
                <div class="stat-value"><?php echo number_format($totalHits); ?></div>
            </div>
            <div class="stat-icon"><i class="fas fa-mouse-pointer"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Unique Pages</div>
                <div class="stat-value"><?php echo number_format($uniquePages); ?></div>
            </div>
            <div class="stat-icon"><i class="fas fa-file-lines"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Visitor IPs</div>
                <div class="stat-value"><?php echo number_format($uniqueIps); ?></div>
            </div>
            <div class="stat-icon" style="color: var(--success);"><i class="fas fa-user-check"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Repeat Visits</div>
                <div class="stat-value"><?php echo number_format($repeatVisits); ?></div>
            </div>
            <div class="stat-icon" style="color: #fbbf24;"><i class="fas fa-rotate"></i></div>
        </div>
    </div>

    <div class="admin-card">
        <form method="GET" class="filter-bar">
            <div class="filter-group">
                <input type="text" name="ip" value="<?php echo visitor_h($ipFilter); ?>" placeholder="Filter by IP..." class="form-control-dark" style="width: 150px;">
                <input type="text" name="path" value="<?php echo visitor_h($pathFilter); ?>" placeholder="Page path e.g. /services" class="form-control-dark" style="width: 190px;">
                <select name="country" class="form-control-dark">
                    <option value="">All Countries</option>
                    <?php foreach ($countryOptions as $co): ?>
                        <option value="<?php echo visitor_h($co['code']); ?>" <?php echo $countryFilter === (string) $co['code'] ? 'selected' : ''; ?>>
                            <?php echo visitor_flag_emoji($co['code']) . ' ' . visitor_h($co['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="text" name="q" value="<?php echo visitor_h($search); ?>" placeholder="Search IP, page, referrer..." class="form-control-dark" style="min-width: 190px;">
                <input type="date" name="from" value="<?php echo visitor_h($dateFrom); ?>" class="form-control-dark" title="From Date">
                <input type="date" name="to" value="<?php echo visitor_h($dateTo); ?>" class="form-control-dark" title="To Date">
                <button type="submit" class="premium-btn"><i class="fas fa-filter"></i> Filter</button>
                <a href="visitor_pages.php" class="btn-ghost">Reset</a>
            </div>
            <?php if ($ipFilter !== '' || $pathFilter !== '' || $countryFilter !== ''): ?>
                <div class="filter-group">
                    <?php if ($ipFilter !== ''): ?>
                        <span class="active-filter-chip"><i class="fas fa-location-dot"></i> IP: <?php echo visitor_h($ipFilter); ?></span>
                    <?php endif; ?>
                    <?php if ($pathFilter !== ''): ?>
                        <span class="active-filter-chip"><i class="fas fa-file-lines"></i> Page: <?php echo visitor_h($pathFilter); ?></span>
                    <?php endif; ?>
                    <?php if ($countryFilter !== ''): ?>
                        <span class="active-filter-chip"><i class="fas fa-earth-americas"></i> Country: <?php echo visitor_flag_emoji($countryFilter) . ' ' . visitor_h(visitor_country_name_from_code($countryFilter)); ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($ipRows)): ?>
        <div class="admin-card text-center py-5" style="color: var(--text-muted);">
            <i class="fas fa-file-circle-question fa-3x mb-3 opacity-25"></i>
            <p class="mb-0">No page visit records match your filter.</p>
        </div>
    <?php else: ?>
        <?php foreach ($ipRows as $ipRow): ?>
            <?php
            $ip       = (string) $ipRow['ip_address'];
            $ipPages  = $pagesByIp[$ip] ?? [];
            $ipHits   = (int) $ipRow['total_hits'];
            $ipRepeat = max(0, $ipHits - count($ipPages));
            $ipGeo    = $countryByIp[$ip] ?? null;
            ?>
            <div class="admin-card ip-card">
                <div class="ip-card-head">
                    <div class="d-flex align-items-center flex-wrap gap-2">
                        <a href="visitor_details.php?ip=<?php echo urlencode($ip); ?>" class="ip-badge" title="Open full visit log for this IP">
                            <i class="fas fa-location-dot" style="color: var(--primary);"></i>
                            <?php echo visitor_h($ip); ?>
                        </a>
                        <?php if ($ipGeo): ?>
                            <span style="display:inline-flex; align-items:center; gap:5px; font-size:0.8rem; color:#fff; background:var(--bg-input); border:1px solid var(--border-color); border-radius:8px; padding:4px 9px;">
                                <span><?php echo visitor_flag_emoji($ipGeo['country_code'] ?? 'UNKNOWN'); ?></span>
                                <?php echo visitor_h($ipGeo['country_name'] ?: 'Unknown'); ?>
                                <span style="font-family:monospace; font-size:0.68rem; color:var(--text-muted);"><?php echo visitor_h($ipGeo['country_code'] ?: 'UNKNOWN'); ?></span>
                            </span>
                        <?php endif; ?>
                        <span style="color: var(--text-muted); font-size: 0.8rem;">
                            <?php echo number_format(count($ipPages)); ?> pages visited &middot; <?php echo number_format($ipHits); ?> total hits
                        </span>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="visitor_pages.php?ip=<?php echo urlencode($ip); ?>" class="btn-ghost"><i class="fas fa-filter"></i> Only This IP</a>
                        <a href="visitor_details.php?ip=<?php echo urlencode($ip); ?>" class="btn-ghost"><i class="fas fa-clock-rotate-left"></i> Full Visit Log</a>
                    </div>
                </div>

                <div class="ip-mini-stats">
                    <div class="mini-item">
                        <small>Total Hits</small>
                        <span><?php echo number_format($ipHits); ?></span>
                    </div>
                    <div class="mini-item">
                        <small>Pages Visited</small>
                        <span><?php echo number_format(count($ipPages)); ?></span>
                    </div>
                    <div class="mini-item">
                        <small>Repeat Visits</small>
                        <span style="color: <?php echo $ipRepeat > 0 ? '#fbbf24' : '#fff'; ?>;"><?php echo number_format($ipRepeat); ?></span>
                    </div>
                    <div class="mini-item">
                        <small>First Seen</small>
                        <span><?php echo visitor_h(visitor_fmt_dt($ipRow['first_seen'])); ?></span>
                    </div>
                    <div class="mini-item">
                        <small>Last Seen</small>
                        <span><?php echo visitor_h(visitor_fmt_dt($ipRow['last_seen'])); ?></span>
                    </div>
                </div>

                <div class="data-table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Visited Page</th>
                                <th>Times Entered</th>
                                <th>First Visit</th>
                                <th>Last Visit</th>
                                <th>Last Referrer</th>
                                <th>Last Visit Details</th>
                                <th style="text-align: right;">Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($ipPages)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-3" style="color: var(--text-muted);">No page records for this IP.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($ipPages as $p): ?>
                                    <?php
                                    $pHits    = (int) $p['hits'];
                                    $pPath    = (string) $p['request_path'];
                                    $detailUrl = 'visitor_details.php?' . http_build_query(['ip' => $ip, 'path' => $pPath]);
                                    ?>
                                    <tr class="<?php echo ($pathFilter !== '' && $pathFilter === $pPath) ? 'row-highlight' : ''; ?>">
                                        <td style="max-width: 280px;">
                                            <a href="<?php echo visitor_h($detailUrl); ?>" class="page-link" title="<?php echo visitor_h($pPath); ?>">
                                                <?php echo visitor_h($pPath); ?>
                                            </a>
                                        </td>
                                        <td style="white-space: nowrap;">
                                            <span class="hit-badge <?php echo $pHits > 1 ? 'hit-repeat' : ''; ?>">&times;<?php echo number_format($pHits); ?></span>
                                            <?php if ($pHits > 1): ?>
                                                <span class="status-badge status-repeat">Repeated</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="dt-muted"><?php echo visitor_h(visitor_fmt_dt($p['first_visit'])); ?></td>
                                        <td class="dt-muted"><?php echo visitor_h(visitor_fmt_dt($p['last_visit'])); ?></td>
                                        <td class="ref-cell" title="<?php echo visitor_h((string) ($p['last_referrer'] ?? '')); ?>">
                                            <?php echo ! empty($p['last_referrer']) ? visitor_h($p['last_referrer']) : '<span style="opacity:0.5;">Direct</span>'; ?>
                                        </td>
                                        <td style="font-size: 0.78rem;">
                                            <div>
                                                <span style="color: var(--primary); font-weight: 700;"><?php echo visitor_h($p['last_method']); ?></span>
                                                <?php if ((int) $p['last_status'] === 403): ?>
                                                    <span class="status-badge status-403">403 Blocked</span>
                                                <?php else: ?>
                                                    <span class="status-badge status-200"><?php echo (int) $p['last_status']; ?> OK</span>
                                                <?php endif; ?>
                                            </div>
                                            <small style="color: var(--text-muted);">
                                                <?php echo visitor_h($p['last_browser'] . ' / ' . $p['last_os'] . ' (' . $p['last_device'] . ')'); ?>
                                            </small>
                                        </td>
                                        <td style="text-align: right; white-space: nowrap;">
                                            <a href="<?php echo visitor_h($detailUrl); ?>" class="btn-sm-action" title="View every visit to this page by this IP">
                                                <i class="fas fa-clock-rotate-left"></i> All <?php echo number_format($pHits); ?> Visits
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="pagination-bar">
            <div>Showing <?php echo count($ipRows); ?> of <?php echo number_format($totalIps); ?> visitor IPs (Page <?php echo $page; ?> of <?php echo $totalPages; ?>)</div>
            <div class="filter-group">
                <?php
                $baseParams = array_filter([
                    'ip'   => $ipFilter,
                    'path' => $pathFilter,
                    'country' => $countryFilter,
                    'q'    => $search,
                    'from' => $dateFrom,
                    'to'   => $dateTo,
                ], static fn ($v) => $v !== '');
                ?>
                <?php if ($page > 1): ?>
                    <a href="visitor_pages.php?<?php echo http_build_query(array_merge($baseParams, ['page' => $page - 1])); ?>" class="btn-ghost">&laquo; Prev</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="visitor_pages.php?<?php echo http_build_query(array_merge($baseParams, ['page' => $page + 1])); ?>" class="btn-ghost">Next &raquo;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
