<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/visitor_tracking.php';

$conn = visitor_tracking_pdo();
visitor_ensure_tables($conn);

$days = (int) ($_GET['days'] ?? 30);
if (! in_array($days, [7, 14, 30, 90], true)) {
    $days = 30;
}

// Summary KPIs
$totalVisits   = (int) $conn->query("SELECT COUNT(*) FROM visitor_logs WHERE visited_at >= DATE_SUB(NOW(), INTERVAL $days DAY)")->fetchColumn();
$uniqueIps     = (int) $conn->query("SELECT COUNT(DISTINCT ip_address) FROM visitor_logs WHERE visited_at >= DATE_SUB(NOW(), INTERVAL $days DAY)")->fetchColumn();
$todayVisits   = (int) $conn->query("SELECT COUNT(*) FROM visitor_logs WHERE DATE(visited_at) = CURDATE()")->fetchColumn();
$todayUnique   = (int) $conn->query("SELECT COUNT(DISTINCT ip_address) FROM visitor_logs WHERE DATE(visited_at) = CURDATE()")->fetchColumn();
$botVisits     = (int) $conn->query("SELECT COUNT(*) FROM visitor_logs WHERE is_bot = 1 AND visited_at >= DATE_SUB(NOW(), INTERVAL $days DAY)")->fetchColumn();
$blockedHits   = (int) $conn->query("SELECT COUNT(*) FROM visitor_logs WHERE status_code = 403 AND visited_at >= DATE_SUB(NOW(), INTERVAL $days DAY)")->fetchColumn();

// Daily trend
$dailyRows = $conn->query("SELECT DATE(visited_at) AS day, COUNT(*) AS visits, COUNT(DISTINCT ip_address) AS unique_ips
    FROM visitor_logs
    WHERE visited_at >= DATE_SUB(CURDATE(), INTERVAL " . ($days - 1) . " DAY)
    GROUP BY DATE(visited_at)
    ORDER BY day ASC")->fetchAll();

$maxDaily = 1;
foreach ($dailyRows as $dr) {
    if ((int) $dr['visits'] > $maxDaily) {
        $maxDaily = (int) $dr['visits'];
    }
}

// Top pages
$topPages = $conn->query("SELECT request_path, COUNT(*) AS hits, COUNT(DISTINCT ip_address) AS uniq
    FROM visitor_logs
    WHERE visited_at >= DATE_SUB(NOW(), INTERVAL $days DAY)
    GROUP BY request_path
    ORDER BY hits DESC
    LIMIT 10")->fetchAll();

// Top referrers
$topReferrers = $conn->query("SELECT COALESCE(NULLIF(referrer, ''), 'Direct / None') AS ref, COUNT(*) AS hits
    FROM visitor_logs
    WHERE visited_at >= DATE_SUB(NOW(), INTERVAL $days DAY)
    GROUP BY ref
    ORDER BY hits DESC
    LIMIT 8")->fetchAll();

// Top countries
$topCountries = $conn->query("SELECT COALESCE(NULLIF(country_code, ''), 'UNKNOWN') AS c_code, COALESCE(MAX(country_name), 'Unknown') AS c_name, COUNT(*) AS hits, COUNT(DISTINCT ip_address) AS uniq
    FROM visitor_logs
    WHERE visited_at >= DATE_SUB(NOW(), INTERVAL $days DAY)
    GROUP BY c_code
    ORDER BY hits DESC
    LIMIT 10")->fetchAll();

// Browsers
$browsers = $conn->query("SELECT browser, COUNT(*) AS hits
    FROM visitor_logs
    WHERE visited_at >= DATE_SUB(NOW(), INTERVAL $days DAY)
    GROUP BY browser
    ORDER BY hits DESC
    LIMIT 8")->fetchAll();

// Devices
$devices = $conn->query("SELECT device_type, COUNT(*) AS hits
    FROM visitor_logs
    WHERE visited_at >= DATE_SUB(NOW(), INTERVAL $days DAY)
    GROUP BY device_type
    ORDER BY hits DESC")->fetchAll();

// ---------- Period Totals & Report Generator ----------
$dbToday = (string) $conn->query("SELECT CURDATE()")->fetchColumn();
if ($dbToday === '') {
    $dbToday = date('Y-m-d');
}

$periodDefs = [
    'today'     => ['label' => 'Today',                  'sub' => date('M d, Y', strtotime($dbToday)), 'where' => 'DATE(visited_at) = CURDATE()'],
    'yesterday' => ['label' => 'Yesterday',              'sub' => date('M d, Y', strtotime($dbToday . ' -1 day')), 'where' => 'DATE(visited_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)'],
    'week'      => ['label' => 'Last 7 Days (1 Week)',   'sub' => date('M d', strtotime($dbToday . ' -6 days')) . ' - ' . date('M d, Y', strtotime($dbToday)), 'where' => 'visited_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)'],
    'month'     => ['label' => 'Last 30 Days (1 Month)', 'sub' => date('M d', strtotime($dbToday . ' -29 days')) . ' - ' . date('M d, Y', strtotime($dbToday)), 'where' => 'visited_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)'],
    'year'      => ['label' => 'Last 1 Year',            'sub' => date('M d, Y', strtotime($dbToday . ' -364 days')) . ' - ' . date('M d, Y', strtotime($dbToday)), 'where' => 'visited_at >= DATE_SUB(CURDATE(), INTERVAL 364 DAY)'],
    'all'       => ['label' => 'All Time',               'sub' => 'All recorded visits', 'where' => '1=1'],
];

$periodTotals = [];
foreach ($periodDefs as $key => $def) {
    $row = $conn->query("SELECT
        COUNT(*) AS visits,
        COUNT(DISTINCT ip_address) AS unique_ips,
        COALESCE(SUM(CASE WHEN is_bot = 0 THEN 1 ELSE 0 END), 0) AS human_visits,
        COALESCE(SUM(CASE WHEN is_bot = 1 THEN 1 ELSE 0 END), 0) AS bot_visits,
        COALESCE(SUM(CASE WHEN status_code = 403 THEN 1 ELSE 0 END), 0) AS blocked_hits
        FROM visitor_logs WHERE {$def['where']}")->fetch();
    $periodTotals[$key] = $row ?: ['visits' => 0, 'unique_ips' => 0, 'human_visits' => 0, 'bot_visits' => 0, 'blocked_hits' => 0];
}

$reportPreset = strtolower(trim((string) ($_GET['preset'] ?? 'today')));
$validPresets = ['today', 'yesterday', 'week', 'month', 'year', 'all', 'custom'];
if (! in_array($reportPreset, $validPresets, true)) {
    $reportPreset = 'today';
}
$reportFromInput = trim((string) ($_GET['report_from'] ?? ''));
$reportToInput   = trim((string) ($_GET['report_to'] ?? ''));

$reportStart = $dbToday . ' 00:00:00';
$reportEnd   = $dbToday . ' 23:59:59';
$reportLabel = 'Today';
$reportRangeText = date('M d, Y', strtotime($dbToday));

switch ($reportPreset) {
    case 'yesterday':
        $yDate = date('Y-m-d', strtotime($dbToday . ' -1 day'));
        $reportStart = $yDate . ' 00:00:00';
        $reportEnd   = $yDate . ' 23:59:59';
        $reportLabel = 'Yesterday';
        $reportRangeText = date('M d, Y', strtotime($yDate));
        break;
    case 'week':
        $reportStart = date('Y-m-d', strtotime($dbToday . ' -6 days')) . ' 00:00:00';
        $reportEnd   = $dbToday . ' 23:59:59';
        $reportLabel = 'Last 7 Days (1 Week)';
        $reportRangeText = date('M d, Y', strtotime($dbToday . ' -6 days')) . ' - ' . date('M d, Y', strtotime($dbToday));
        break;
    case 'month':
        $reportStart = date('Y-m-d', strtotime($dbToday . ' -29 days')) . ' 00:00:00';
        $reportEnd   = $dbToday . ' 23:59:59';
        $reportLabel = 'Last 30 Days (1 Month)';
        $reportRangeText = date('M d, Y', strtotime($dbToday . ' -29 days')) . ' - ' . date('M d, Y', strtotime($dbToday));
        break;
    case 'year':
        $reportStart = date('Y-m-d', strtotime($dbToday . ' -364 days')) . ' 00:00:00';
        $reportEnd   = $dbToday . ' 23:59:59';
        $reportLabel = 'Last 1 Year';
        $reportRangeText = date('M d, Y', strtotime($dbToday . ' -364 days')) . ' - ' . date('M d, Y', strtotime($dbToday));
        break;
    case 'all':
        $reportStart = null;
        $reportEnd   = null;
        $reportLabel = 'All Time';
        $reportRangeText = 'All recorded visits';
        break;
    case 'custom':
        $fromValid = (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $reportFromInput);
        $toValid   = (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $reportToInput);
        if ($fromValid && $toValid && $reportFromInput > $reportToInput) {
            $tmp = $reportFromInput;
            $reportFromInput = $reportToInput;
            $reportToInput = $tmp;
        }
        $reportStart = $fromValid ? $reportFromInput . ' 00:00:00' : null;
        $reportEnd   = $toValid ? $reportToInput . ' 23:59:59' : null;
        $reportLabel = 'Custom Range';
        $reportRangeText = ($reportFromInput !== '' ? $reportFromInput : 'Beginning') . ' to ' . ($reportToInput !== '' ? $reportToInput : 'Now');
        break;
    default:
        $reportPreset = 'today';
        break;
}

$reportWhere  = [];
$reportParams = [];
if ($reportStart !== null) {
    $reportWhere[]  = 'visited_at >= ?';
    $reportParams[] = $reportStart;
}
if ($reportEnd !== null) {
    $reportWhere[]  = 'visited_at <= ?';
    $reportParams[] = $reportEnd;
}
$reportWhereSql = $reportWhere !== [] ? 'WHERE ' . implode(' AND ', $reportWhere) : '';

$reportStmt = $conn->prepare("SELECT
    COUNT(*) AS visits,
    COUNT(DISTINCT ip_address) AS unique_ips,
    COALESCE(SUM(CASE WHEN is_bot = 0 THEN 1 ELSE 0 END), 0) AS human_visits,
    COALESCE(SUM(CASE WHEN is_bot = 1 THEN 1 ELSE 0 END), 0) AS bot_visits,
    COALESCE(SUM(CASE WHEN status_code = 403 THEN 1 ELSE 0 END), 0) AS blocked_hits
    FROM visitor_logs $reportWhereSql");
$reportStmt->execute($reportParams);
$reportStats = $reportStmt->fetch() ?: ['visits' => 0, 'unique_ips' => 0, 'human_visits' => 0, 'bot_visits' => 0, 'blocked_hits' => 0];

$reportDailyStmt = $conn->prepare("SELECT DATE(visited_at) AS day, COUNT(*) AS visits, COUNT(DISTINCT ip_address) AS unique_ips,
    COALESCE(SUM(CASE WHEN is_bot = 0 THEN 1 ELSE 0 END), 0) AS human_visits,
    COALESCE(SUM(CASE WHEN is_bot = 1 THEN 1 ELSE 0 END), 0) AS bot_visits
    FROM visitor_logs $reportWhereSql
    GROUP BY DATE(visited_at)
    ORDER BY day DESC");
$reportDailyStmt->execute($reportParams);
$reportDailyRows = $reportDailyStmt->fetchAll();

$reportTopPagesStmt = $conn->prepare("SELECT request_path, COUNT(*) AS hits, COUNT(DISTINCT ip_address) AS uniq
    FROM visitor_logs $reportWhereSql
    GROUP BY request_path
    ORDER BY hits DESC
    LIMIT 10");
$reportTopPagesStmt->execute($reportParams);
$reportTopPages = $reportTopPagesStmt->fetchAll();

$reportTopCountriesStmt = $conn->prepare("SELECT COALESCE(NULLIF(country_code, ''), 'UNKNOWN') AS c_code, COALESCE(MAX(country_name), 'Unknown') AS c_name, COUNT(*) AS hits, COUNT(DISTINCT ip_address) AS uniq
    FROM visitor_logs $reportWhereSql
    GROUP BY c_code
    ORDER BY hits DESC
    LIMIT 10");
$reportTopCountriesStmt->execute($reportParams);
$reportTopCountries = $reportTopCountriesStmt->fetchAll();

// CSV export of generated report
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $filename = 'visitor-report-' . $reportPreset . '-' . date('Ymd-His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Visitor Report', $reportLabel]);
    fputcsv($out, ['Date Range', $reportRangeText]);
    fputcsv($out, ['Generated At', date('Y-m-d H:i:s')]);
    fputcsv($out, []);
    fputcsv($out, ['Summary', 'Value']);
    fputcsv($out, ['Total Visits', (int) $reportStats['visits']]);
    fputcsv($out, ['Unique Visitors', (int) $reportStats['unique_ips']]);
    fputcsv($out, ['Human Visits', (int) $reportStats['human_visits']]);
    fputcsv($out, ['Bot Visits', (int) $reportStats['bot_visits']]);
    fputcsv($out, ['Blocked Requests', (int) $reportStats['blocked_hits']]);
    fputcsv($out, []);
    fputcsv($out, ['Daily Breakdown']);
    fputcsv($out, ['Date', 'Total Visits', 'Unique IPs', 'Human Visits', 'Bot Visits']);
    foreach ($reportDailyRows as $dr) {
        fputcsv($out, [$dr['day'], (int) $dr['visits'], (int) $dr['unique_ips'], (int) $dr['human_visits'], (int) $dr['bot_visits']]);
    }
    fputcsv($out, []);
    fputcsv($out, ['Top Pages']);
    fputcsv($out, ['Path', 'Hits', 'Unique IPs']);
    foreach ($reportTopPages as $pg) {
        fputcsv($out, [$pg['request_path'], (int) $pg['hits'], (int) $pg['uniq']]);
    }
    fputcsv($out, []);
    fputcsv($out, ['Top Countries']);
    fputcsv($out, ['Country Code', 'Country', 'Hits', 'Unique IPs']);
    foreach ($reportTopCountries as $tc) {
        fputcsv($out, [$tc['c_code'], $tc['c_name'], (int) $tc['hits'], (int) $tc['uniq']]);
    }
    fclose($out);
    exit;
}

$page_title   = "Visitor Report";
$current_page = "visitor_report.php";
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
        .stat-sub { font-size: 0.76rem; color: var(--text-muted); margin-top: 4px; }
        .stat-icon { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; background: var(--bg-input); border: 1px solid var(--border-color); color: var(--primary); }
        .report-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; margin-bottom: 1.25rem; }
        @media (max-width: 992px) { .report-grid { grid-template-columns: 1fr; } }
        .admin-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3); padding: 1.4rem; margin-bottom: 1.25rem; }
        .card-title { font-size: 1rem; font-weight: 700; color: #fff; margin: 0 0 1rem; display: flex; align-items: center; gap: 0.6rem; }
        .btn-ghost { background: var(--bg-input); border: 1px solid var(--border-color); color: var(--text-muted); padding: 0.45rem 0.85rem; border-radius: 8px; font-size: 0.82rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
        .btn-ghost:hover, .btn-ghost.active { border-color: var(--primary); color: #fff; background: rgba(var(--primary-rgb), 0.12); }
        .premium-btn { background: var(--primary); border: 1px solid var(--primary); color: #fff; padding: 0.45rem 0.95rem; border-radius: 8px; font-weight: 600; font-size: 0.82rem; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
        .bar-row { margin-bottom: 0.75rem; }
        .bar-meta { display: flex; justify-content: space-between; font-size: 0.82rem; margin-bottom: 4px; color: #fff; gap: 10px; }
        .bar-track { width: 100%; height: 8px; background: var(--bg-input); border-radius: 999px; overflow: hidden; }
        .bar-fill { height: 100%; background: var(--primary); border-radius: 999px; }
        .admin-table { width: 100%; border-collapse: collapse; }
        .admin-table th { background: var(--bg-darker); padding: 10px 12px; color: var(--text-muted); font-size: 0.7rem; text-transform: uppercase; text-align: left; border-bottom: 1px solid var(--border-color); }
        .admin-table td { padding: 10px 12px; font-size: 0.84rem; color: #fff; border-bottom: 1px solid var(--border-color); }
        .period-grid { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 0.75rem; margin-bottom: 1.25rem; }
        @media (max-width: 1200px) { .period-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
        @media (max-width: 576px) { .period-grid { grid-template-columns: 1fr; } }
        .period-card { display: block; text-decoration: none; background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 10px; padding: 0.9rem 1rem; color: #fff; transition: border-color .2s ease, background .2s ease; }
        .period-card:hover { border-color: var(--primary); color: #fff; }
        .period-card.active { border-color: var(--primary); background: rgba(var(--primary-rgb), 0.12); }
        .period-head { display: flex; flex-direction: column; gap: 2px; margin-bottom: 0.45rem; }
        .period-label { font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); }
        .period-sub { font-size: 0.66rem; color: var(--text-muted); opacity: 0.8; }
        .period-value { font-size: 1.35rem; font-weight: 800; color: #fff; line-height: 1.1; }
        .period-value small { font-size: 0.68rem; font-weight: 600; color: var(--text-muted); }
        .period-meta { display: flex; flex-wrap: wrap; gap: 6px 10px; margin-top: 0.5rem; font-size: 0.68rem; color: var(--text-muted); }
        .report-generator-form { border-top: 1px solid var(--border-color); padding-top: 1rem; }
        .report-form-row { display: grid; grid-template-columns: 1.3fr 1fr 1fr auto; gap: 0.75rem; align-items: end; }
        @media (max-width: 992px) { .report-form-row { grid-template-columns: 1fr 1fr; } }
        @media (max-width: 576px) { .report-form-row { grid-template-columns: 1fr; } }
        .form-label-dark { display: block; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); margin-bottom: 4px; }
        .report-form-hint { font-size: 0.75rem; color: var(--text-muted); margin-top: 0.6rem; }
    </style>

    <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h6 class="text-uppercase text-danger fw-bold mb-2" style="letter-spacing: 4px; font-size: 0.75rem;">Visitor Tracking // Analytics</h6>
            <h1>Visitor Report (Last <?php echo $days; ?> Days)</h1>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <?php foreach ([7, 14, 30, 90] as $d): ?>
                <a href="visitor_report.php?days=<?php echo $d; ?>" class="btn-ghost <?php echo $days === $d ? 'active' : ''; ?>"><?php echo $d; ?>d</a>
            <?php endforeach; ?>
            <a href="visitor_ips.php" class="btn-ghost"><i class="fas fa-network-wired"></i> IP List</a>
            <a href="visitor_pages.php" class="btn-ghost"><i class="fas fa-file-lines"></i> Visited Pages</a>
            <a href="visitor_countries.php" class="btn-ghost"><i class="fas fa-earth-americas"></i> Countries</a>
            <a href="visitor_details.php" class="premium-btn"><i class="fas fa-list-ul"></i> Details</a>
        </div>
    </div>

    <!-- Period Totals Report -->
    <div class="admin-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h3 class="card-title" style="margin-bottom:0;"><i class="fas fa-calendar-days text-primary"></i> Total Visits Report (Today / Yesterday / Week / Month / Year)</h3>
            <a href="visitor_report.php?preset=<?php echo urlencode($reportPreset); ?>&report_from=<?php echo urlencode($reportFromInput); ?>&report_to=<?php echo urlencode($reportToInput); ?>&export=csv" class="btn-ghost"><i class="fas fa-file-csv"></i> Export CSV</a>
        </div>

        <div class="period-grid">
            <?php foreach ($periodTotals as $pKey => $pRow):
                $pDef = $periodDefs[$pKey];
            ?>
            <a href="visitor_report.php?preset=<?php echo urlencode($pKey); ?>#generated-report" class="period-card <?php echo $reportPreset === $pKey ? 'active' : ''; ?>">
                <div class="period-head">
                    <span class="period-label"><?php echo visitor_h($pDef['label']); ?></span>
                    <span class="period-sub"><?php echo visitor_h($pDef['sub']); ?></span>
                </div>
                <div class="period-value"><?php echo number_format((int) $pRow['visits']); ?> <small>visits</small></div>
                <div class="period-meta">
                    <span><i class="fas fa-users"></i> <?php echo number_format((int) $pRow['unique_ips']); ?> unique</span>
                    <span><i class="fas fa-user"></i> <?php echo number_format((int) $pRow['human_visits']); ?> human</span>
                    <span><i class="fas fa-robot"></i> <?php echo number_format((int) $pRow['bot_visits']); ?> bot</span>
                </div>
            </a>
            <?php endforeach ?>
        </div>

        <form method="GET" class="report-generator-form" action="visitor_report.php#generated-report">
            <div class="report-form-row">
                <div>
                    <label class="form-label-dark" for="reportPreset">Report Period</label>
                    <select name="preset" id="reportPreset" class="form-control-dark" style="width:100%;">
                        <option value="today" <?php echo $reportPreset === 'today' ? 'selected' : ''; ?>>Today</option>
                        <option value="yesterday" <?php echo $reportPreset === 'yesterday' ? 'selected' : ''; ?>>Yesterday</option>
                        <option value="week" <?php echo $reportPreset === 'week' ? 'selected' : ''; ?>>Last 7 Days (1 Week)</option>
                        <option value="month" <?php echo $reportPreset === 'month' ? 'selected' : ''; ?>>Last 30 Days (1 Month)</option>
                        <option value="year" <?php echo $reportPreset === 'year' ? 'selected' : ''; ?>>Last 1 Year</option>
                        <option value="all" <?php echo $reportPreset === 'all' ? 'selected' : ''; ?>>All Time</option>
                        <option value="custom" <?php echo $reportPreset === 'custom' ? 'selected' : ''; ?>>Custom Date Range</option>
                    </select>
                </div>
                <div>
                    <label class="form-label-dark" for="reportFrom">From Date</label>
                    <input type="date" id="reportFrom" name="report_from" value="<?php echo visitor_h($reportFromInput); ?>" class="form-control-dark" style="width:100%;">
                </div>
                <div>
                    <label class="form-label-dark" for="reportTo">To Date</label>
                    <input type="date" id="reportTo" name="report_to" value="<?php echo visitor_h($reportToInput); ?>" class="form-control-dark" style="width:100%;">
                </div>
                <div style="display:flex; align-items:flex-end; gap:8px; flex-wrap:wrap;">
                    <button type="submit" class="premium-btn"><i class="fas fa-chart-line"></i> Generate Report</button>
                    <button type="button" class="btn-ghost" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
                </div>
            </div>
            <div class="report-form-hint">Select a period or custom date range and click <strong>Generate Report</strong>. From/To dates are used for Custom Date Range.</div>
        </form>
    </div>

    <!-- Generated Report -->
    <div class="admin-card" id="generated-report">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <h3 class="card-title" style="margin-bottom:4px;"><i class="fas fa-file-invoice text-primary"></i> Generated Report: <?php echo visitor_h($reportLabel); ?></h3>
                <div style="font-size:0.8rem; color: var(--text-muted);"><i class="fas fa-calendar-alt me-1"></i> <?php echo visitor_h($reportRangeText); ?></div>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="visitor_report.php?preset=<?php echo urlencode($reportPreset); ?>&report_from=<?php echo urlencode($reportFromInput); ?>&report_to=<?php echo urlencode($reportToInput); ?>&export=csv" class="btn-ghost"><i class="fas fa-file-csv"></i> Export CSV</a>
                <button type="button" class="btn-ghost" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
            </div>
        </div>

        <div class="stats-grid" style="margin-bottom:1.25rem;">
            <div class="stat-card">
                <div>
                    <div class="stat-label">Total Visits</div>
                    <div class="stat-value"><?php echo number_format((int) $reportStats['visits']); ?></div>
                    <div class="stat-sub"><?php echo visitor_h($reportLabel); ?></div>
                </div>
                <div class="stat-icon"><i class="fas fa-eye"></i></div>
            </div>
            <div class="stat-card">
                <div>
                    <div class="stat-label">Unique Visitors</div>
                    <div class="stat-value"><?php echo number_format((int) $reportStats['unique_ips']); ?></div>
                    <div class="stat-sub">Distinct IP addresses</div>
                </div>
                <div class="stat-icon" style="color: var(--success);"><i class="fas fa-users"></i></div>
            </div>
            <div class="stat-card">
                <div>
                    <div class="stat-label">Human Visits</div>
                    <div class="stat-value"><?php echo number_format((int) $reportStats['human_visits']); ?></div>
                    <div class="stat-sub">Bots: <?php echo number_format((int) $reportStats['bot_visits']); ?></div>
                </div>
                <div class="stat-icon" style="color: #38bdf8;"><i class="fas fa-user-check"></i></div>
            </div>
            <div class="stat-card">
                <div>
                    <div class="stat-label">Blocked Requests</div>
                    <div class="stat-value"><?php echo number_format((int) $reportStats['blocked_hits']); ?></div>
                    <div class="stat-sub">HTTP 403 from banned IPs</div>
                </div>
                <div class="stat-icon" style="color: var(--danger);"><i class="fas fa-shield-halved"></i></div>
            </div>
        </div>

        <div class="report-grid" style="margin-bottom:0;">
            <div>
                <h4 style="font-size:0.9rem; color:#fff; font-weight:700; margin-bottom:0.75rem;"><i class="fas fa-calendar-day text-primary me-2"></i> Daily Breakdown</h4>
                <?php if (empty($reportDailyRows)): ?>
                    <p style="color: var(--text-muted); margin: 0;">No visits recorded in this period.</p>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Visits</th>
                                    <th>Unique IPs</th>
                                    <th>Human</th>
                                    <th>Bot</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reportDailyRows as $rdr): ?>
                                <tr>
                                    <td><?php echo visitor_h(date('M d, Y', strtotime($rdr['day']))); ?></td>
                                    <td><strong><?php echo number_format((int) $rdr['visits']); ?></strong></td>
                                    <td><?php echo number_format((int) $rdr['unique_ips']); ?></td>
                                    <td><?php echo number_format((int) $rdr['human_visits']); ?></td>
                                    <td><?php echo number_format((int) $rdr['bot_visits']); ?></td>
                                </tr>
                                <?php endforeach ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif ?>
            </div>
            <div>
                <h4 style="font-size:0.9rem; color:#fff; font-weight:700; margin-bottom:0.75rem;"><i class="fas fa-file-lines text-primary me-2"></i> Top Pages in This Report</h4>
                <?php if (empty($reportTopPages)): ?>
                    <p style="color: var(--text-muted); margin: 0;">No page data in this period.</p>
                <?php else: ?>
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Path</th>
                                <th>Hits</th>
                                <th>Unique IPs</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reportTopPages as $rpg): ?>
                            <tr>
                                <td style="max-width: 240px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="<?php echo visitor_h($rpg['request_path']); ?>">
                                    <?php echo visitor_h($rpg['request_path']); ?>
                                </td>
                                <td><strong><?php echo number_format((int) $rpg['hits']); ?></strong></td>
                                <td><?php echo number_format((int) $rpg['uniq']); ?></td>
                            </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                <?php endif ?>
            </div>
        </div>

        <div style="margin-top:1.25rem;">
            <h4 style="font-size:0.9rem; color:#fff; font-weight:700; margin-bottom:0.75rem;"><i class="fas fa-earth-americas text-primary me-2"></i> Top Countries in This Report</h4>
            <?php if (empty($reportTopCountries)): ?>
                <p style="color: var(--text-muted); margin: 0;">No country data in this period.</p>
            <?php else: ?>
                <div style="overflow-x:auto;">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Country</th>
                                <th>Hits</th>
                                <th>Unique IPs</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reportTopCountries as $rtc): ?>
                            <tr>
                                <td>
                                    <?php echo visitor_flag_emoji($rtc['c_code']); ?>
                                    <?php echo visitor_h($rtc['c_name']); ?>
                                    <span style="font-family:monospace; font-size:0.7rem; color:var(--text-muted);">(<?php echo visitor_h($rtc['c_code']); ?>)</span>
                                </td>
                                <td><strong><?php echo number_format((int) $rtc['hits']); ?></strong></td>
                                <td><?php echo number_format((int) $rtc['uniq']); ?></td>
                            </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            <?php endif ?>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Visits (<?php echo $days; ?>d)</div>
                <div class="stat-value"><?php echo number_format($totalVisits); ?></div>
                <div class="stat-sub">Bots: <?php echo number_format($botVisits); ?></div>
            </div>
            <div class="stat-icon"><i class="fas fa-eye"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Unique Visitors (<?php echo $days; ?>d)</div>
                <div class="stat-value"><?php echo number_format($uniqueIps); ?></div>
                <div class="stat-sub">Distinct IP addresses</div>
            </div>
            <div class="stat-icon" style="color: var(--success);"><i class="fas fa-users"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Today's Traffic</div>
                <div class="stat-value"><?php echo number_format($todayVisits); ?></div>
                <div class="stat-sub">Unique today: <?php echo number_format($todayUnique); ?></div>
            </div>
            <div class="stat-icon" style="color: #38bdf8;"><i class="fas fa-calendar-day"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Blocked Requests</div>
                <div class="stat-value"><?php echo number_format($blockedHits); ?></div>
                <div class="stat-sub">HTTP 403 from banned IPs</div>
            </div>
            <div class="stat-icon" style="color: var(--danger);"><i class="fas fa-shield-halved"></i></div>
        </div>
    </div>

    <div class="admin-card">
        <h3 class="card-title"><i class="fas fa-chart-area text-primary"></i> Daily Traffic Trend</h3>
        <?php if (empty($dailyRows)): ?>
            <p style="color: var(--text-muted); margin: 0;">No traffic recorded in this period yet.</p>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Visits</th>
                            <th>Unique IPs</th>
                            <th style="width: 55%;">Volume</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dailyRows as $dr):
                            $pct = round(((int) $dr['visits'] / $maxDaily) * 100);
                        ?>
                            <tr>
                                <td><?php echo visitor_h(date('M d, Y', strtotime($dr['day']))); ?></td>
                                <td><strong><?php echo number_format((int) $dr['visits']); ?></strong></td>
                                <td><?php echo number_format((int) $dr['unique_ips']); ?></td>
                                <td>
                                    <div class="bar-track">
                                        <div class="bar-fill" style="width: <?php echo $pct; ?>%;"></div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="report-grid">
        <div class="admin-card" style="margin-bottom:0;">
            <h3 class="card-title"><i class="fas fa-file-lines text-primary"></i> Top Visited Pages</h3>
            <?php if (empty($topPages)): ?>
                <p style="color: var(--text-muted); margin: 0;">No page data yet.</p>
            <?php else: ?>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Path</th>
                            <th>Hits</th>
                            <th>Unique IPs</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topPages as $pg): ?>
                            <tr>
                                <td style="max-width: 260px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="<?php echo visitor_h($pg['request_path']); ?>">
                                    <?php echo visitor_h($pg['request_path']); ?>
                                </td>
                                <td><strong><?php echo number_format((int) $pg['hits']); ?></strong></td>
                                <td><?php echo number_format((int) $pg['uniq']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="admin-card" style="margin-bottom:0;">
            <h3 class="card-title"><i class="fas fa-link text-primary"></i> Top Referrers</h3>
            <?php if (empty($topReferrers)): ?>
                <p style="color: var(--text-muted); margin: 0;">No referrer data yet.</p>
            <?php else:
                $maxRef = max(1, (int) $topReferrers[0]['hits']);
                foreach ($topReferrers as $rf):
                    $pct = round(((int) $rf['hits'] / $maxRef) * 100);
            ?>
                <div class="bar-row">
                    <div class="bar-meta">
                        <span style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?php echo visitor_h($rf['ref']); ?></span>
                        <strong><?php echo number_format((int) $rf['hits']); ?></strong>
                    </div>
                    <div class="bar-track"><div class="bar-fill" style="width: <?php echo $pct; ?>%;"></div></div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>

    <div class="admin-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h3 class="card-title" style="margin-bottom:0;"><i class="fas fa-earth-americas text-primary"></i> Visitors by Country (Last <?php echo $days; ?> Days)</h3>
            <a href="visitor_countries.php" class="btn-ghost"><i class="fas fa-earth-americas"></i> All Countries</a>
        </div>
        <?php if (empty($topCountries)): ?>
            <p style="color: var(--text-muted); margin: 0;">No country data yet.</p>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Country</th>
                            <th>Hits</th>
                            <th>Unique IPs</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topCountries as $tc): ?>
                            <tr>
                                <td>
                                    <a href="visitor_countries.php?q=<?php echo urlencode((string) $tc['c_code']); ?>" style="color:#fff; text-decoration:none;">
                                        <?php echo visitor_flag_emoji($tc['c_code']); ?>
                                        <?php echo visitor_h($tc['c_name']); ?>
                                        <span style="font-family:monospace; font-size:0.7rem; color:var(--text-muted);">(<?php echo visitor_h($tc['c_code']); ?>)</span>
                                    </a>
                                </td>
                                <td><strong><?php echo number_format((int) $tc['hits']); ?></strong></td>
                                <td><?php echo number_format((int) $tc['uniq']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="report-grid" style="margin-top: 1.25rem;">
        <div class="admin-card" style="margin-bottom:0;">
            <h3 class="card-title"><i class="fas fa-globe text-primary"></i> Browsers</h3>
            <?php if (empty($browsers)): ?>
                <p style="color: var(--text-muted); margin: 0;">No browser data yet.</p>
            <?php else:
                $maxBr = max(1, (int) $browsers[0]['hits']);
                foreach ($browsers as $br):
                    $pct = round(((int) $br['hits'] / $maxBr) * 100);
            ?>
                <div class="bar-row">
                    <div class="bar-meta">
                        <span><?php echo visitor_h($br['browser']); ?></span>
                        <strong><?php echo number_format((int) $br['hits']); ?></strong>
                    </div>
                    <div class="bar-track"><div class="bar-fill" style="width: <?php echo $pct; ?>%;"></div></div>
                </div>
            <?php endforeach; endif; ?>
        </div>

        <div class="admin-card" style="margin-bottom:0;">
            <h3 class="card-title"><i class="fas fa-laptop-mobile text-primary"></i> Device Breakdown</h3>
            <?php if (empty($devices)): ?>
                <p style="color: var(--text-muted); margin: 0;">No device data yet.</p>
            <?php else:
                $maxDev = max(1, (int) $devices[0]['hits']);
                foreach ($devices as $dv):
                    $pct = round(((int) $dv['hits'] / $maxDev) * 100);
            ?>
                <div class="bar-row">
                    <div class="bar-meta">
                        <span><?php echo visitor_h($dv['device_type']); ?></span>
                        <strong><?php echo number_format((int) $dv['hits']); ?></strong>
                    </div>
                    <div class="bar-track"><div class="bar-fill" style="width: <?php echo $pct; ?>%;"></div></div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
