<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/visitor_tracking.php';

$conn = visitor_tracking_pdo();
visitor_ensure_tables($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = (string) ($_POST['action'] ?? '');
    $adminBy = (string) ($_SESSION['username'] ?? 'Admin');

    if ($action === 'add_ban') {
        $ip       = trim((string) ($_POST['ip_address'] ?? ''));
        $reason   = trim((string) ($_POST['reason'] ?? ''));
        $duration = trim((string) ($_POST['duration'] ?? 'permanent'));
        $custom   = trim((string) ($_POST['custom_expires'] ?? ''));

        $exp = visitor_compute_expiry($duration, $custom, $conn);
        if (! $exp['ok']) {
            visitor_flash_set('error', $exp['error']);
        } else {
            $res = visitor_ban_ip($ip, $reason, $exp['expires_at'], $adminBy, $conn);
            visitor_flash_set($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
        }
    } elseif ($action === 'unban') {
        $ip  = trim((string) ($_POST['ip_address'] ?? ''));
        $res = visitor_unban_ip($ip, $adminBy, $conn);
        visitor_flash_set($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    } elseif ($action === 'delete_ban') {
        $id  = (int) ($_POST['ban_id'] ?? 0);
        $res = visitor_delete_ban($id, $conn);
        visitor_flash_set($res['ok'] ? 'success' : 'error', $res['ok'] ? $res['message'] : $res['error']);
    }

    header('Location: ' . ADMIN_URL . '/pages/ip_ban.php');
    exit;
}

$flash  = visitor_flash_get();
$filter = (string) ($_GET['filter'] ?? 'all'); // all, active, inactive
$search = trim((string) ($_GET['q'] ?? ''));

$where  = [];
$params = [];
if ($filter === 'active') {
    $where[] = "is_active = 1 AND (expires_at IS NULL OR expires_at > NOW())";
} elseif ($filter === 'inactive') {
    $where[] = "(is_active = 0 OR (expires_at IS NOT NULL AND expires_at <= NOW()))";
}
if ($search !== '') {
    $where[]  = "(ip_address LIKE ? OR reason LIKE ? OR banned_by LIKE ?)";
    $like     = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $conn->prepare("SELECT * FROM banned_ips $whereSql ORDER BY is_active DESC, banned_at DESC, id DESC");
$stmt->execute($params);
$bans = $stmt->fetchAll();

$totalBans    = (int) $conn->query("SELECT COUNT(*) FROM banned_ips")->fetchColumn();
$activeBans   = (int) $conn->query("SELECT COUNT(*) FROM banned_ips WHERE is_active = 1 AND (expires_at IS NULL OR expires_at > NOW())")->fetchColumn();
$totalBlocked = (int) $conn->query("SELECT COALESCE(SUM(blocked_attempts), 0) FROM banned_ips")->fetchColumn();

$page_title   = "IP Ban Tracking";
$current_page = "ip_ban.php";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    <style>
        .page-header { text-align: left; margin-bottom: 1.75rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.25rem; }
        .page-header h1 { font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px; }
        .stats-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        @media (max-width: 768px) { .stats-grid { grid-template-columns: 1fr; } }
        .stat-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; padding: 1.15rem 1.25rem; display: flex; align-items: center; justify-content: space-between; }
        .stat-label { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.6px; color: var(--text-muted); font-weight: 700; margin-bottom: 0.35rem; }
        .stat-value { font-size: 1.55rem; font-weight: 800; color: #fff; line-height: 1.1; }
        .stat-icon { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; background: var(--bg-input); border: 1px solid var(--border-color); color: var(--danger); }
        .admin-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3); padding: 1.5rem; margin-bottom: 1.25rem; }
        .form-label-dark { display: block; font-size: 0.76rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); font-weight: 700; margin-bottom: 0.4rem; }
        .form-control-dark { width: 100%; background: var(--bg-input); border: 1px solid var(--border-color); color: #fff; border-radius: 8px; padding: 0.55rem 0.85rem; font-size: 0.86rem; outline: none; }
        .form-control-dark:focus { border-color: var(--primary); }
        .ban-form-grid { display: grid; grid-template-columns: 1.2fr 1.6fr 1fr 1fr auto; gap: 0.85rem; align-items: end; }
        @media (max-width: 992px) { .ban-form-grid { grid-template-columns: 1fr 1fr; } }
        @media (max-width: 576px) { .ban-form-grid { grid-template-columns: 1fr; } }
        .premium-btn { background: var(--primary); border: 1px solid var(--primary); color: #fff; padding: 0.56rem 1.05rem; border-radius: 8px; font-weight: 600; font-size: 0.84rem; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
        .btn-ghost { background: var(--bg-input); border: 1px solid var(--border-color); color: var(--text-muted); padding: 0.48rem 0.85rem; border-radius: 8px; font-size: 0.82rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
        .btn-ghost:hover, .btn-ghost.active { border-color: var(--primary); color: #fff; background: rgba(var(--primary-rgb), 0.12); }
        .data-table-container { overflow-x: auto; -webkit-overflow-scrolling: touch; width: 100%; }
        .admin-table { width: 100%; border-collapse: collapse; }
        .admin-table th { background: var(--bg-darker); padding: 12px 14px; color: var(--text-muted); font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; border-bottom: 1px solid var(--border-color); text-align: left; white-space: nowrap; }
        .admin-table td { padding: 12px 14px; vertical-align: middle; color: #fff; font-size: 0.85rem; border-bottom: 1px solid var(--border-color); }
        .ip-badge { background: var(--bg-input); border: 1px solid var(--border-color); padding: 3px 8px; border-radius: 8px; color: #fff; font-family: monospace; font-size: 0.8rem; text-decoration: none; }
        .status-badge { padding: 3px 8px; border-radius: 8px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; display: inline-flex; align-items: center; gap: 4px; }
        .status-banned { background: rgba(var(--danger-rgb), 0.12); color: var(--danger); border: 1px solid rgba(var(--danger-rgb), 0.2); }
        .status-unbanned { background: rgba(var(--success-rgb), 0.12); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.2); }
        .status-expired { background: rgba(245, 158, 11, 0.12); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.25); }
        .btn-sm-action { padding: 5px 10px; border-radius: 7px; font-size: 0.76rem; font-weight: 600; border: 1px solid var(--border-color); background: var(--bg-input); color: #fff; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; }
        .alert-box { padding: 0.85rem 1rem; border-radius: 10px; font-size: 0.86rem; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: rgba(var(--success-rgb), 0.12); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.25); }
        .alert-error { background: rgba(var(--danger-rgb), 0.12); color: var(--danger); border: 1px solid rgba(var(--danger-rgb), 0.25); }
    </style>

    <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h6 class="text-uppercase text-danger fw-bold mb-2" style="letter-spacing: 4px; font-size: 0.75rem;">Visitor Tracking // Access Control</h6>
            <h1>IP Ban Tracking</h1>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="visitor_ips.php" class="btn-ghost"><i class="fas fa-network-wired"></i> IP List</a>
            <a href="visitor_pages.php" class="btn-ghost"><i class="fas fa-file-lines"></i> Visited Pages</a>
            <a href="visitor_countries.php" class="btn-ghost"><i class="fas fa-earth-americas"></i> Countries</a>
            <a href="visitor_details.php" class="btn-ghost"><i class="fas fa-list-ul"></i> Visitor Details</a>
            <a href="visitor_report.php" class="btn-ghost"><i class="fas fa-chart-bar"></i> Visitor Report</a>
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
                <div class="stat-label">Active Banned IPs</div>
                <div class="stat-value"><?php echo number_format($activeBans); ?></div>
            </div>
            <div class="stat-icon"><i class="fas fa-ban"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Ban Records</div>
                <div class="stat-value"><?php echo number_format($totalBans); ?></div>
            </div>
            <div class="stat-icon" style="color: var(--primary);"><i class="fas fa-database"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Blocked Attempts</div>
                <div class="stat-value"><?php echo number_format($totalBlocked); ?></div>
            </div>
            <div class="stat-icon" style="color: #fbbf24;"><i class="fas fa-shield-halved"></i></div>
        </div>
    </div>

    <div class="admin-card">
        <h3 style="margin: 0 0 1rem; font-size: 1rem; color: #fff;"><i class="fas fa-plus-circle text-danger me-2"></i> Ban an IP Address</h3>
        <form method="POST" class="ban-form-grid">
            <input type="hidden" name="action" value="add_ban">
            <div>
                <label class="form-label-dark">IP Address *</label>
                <input type="text" name="ip_address" class="form-control-dark" placeholder="e.g. 192.168.1.50" required>
            </div>
            <div>
                <label class="form-label-dark">Reason</label>
                <input type="text" name="reason" class="form-control-dark" placeholder="Spam, brute force, suspicious activity...">
            </div>
            <div>
                <label class="form-label-dark">Duration</label>
                <select name="duration" id="banDurationSelect" class="form-control-dark">
                    <option value="permanent">Permanent</option>
                    <option value="1h">1 Hour</option>
                    <option value="1d">24 Hours</option>
                    <option value="7d">7 Days</option>
                    <option value="30d">30 Days</option>
                    <option value="custom">Custom Date/Time</option>
                </select>
            </div>
            <div id="customExpiresWrap" style="display:none;">
                <label class="form-label-dark">Expires At</label>
                <input type="datetime-local" name="custom_expires" id="customExpiresInput" class="form-control-dark">
            </div>
            <div>
                <button type="submit" class="premium-btn"><i class="fas fa-ban"></i> Ban IP</button>
            </div>
        </form>
    </div>

    <div class="admin-card">
        <form method="GET" class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="d-flex gap-2">
                <a href="ip_ban.php?filter=all<?php echo $search !== '' ? '&q=' . urlencode($search) : ''; ?>" class="btn-ghost <?php echo $filter === 'all' ? 'active' : ''; ?>">All</a>
                <a href="ip_ban.php?filter=active<?php echo $search !== '' ? '&q=' . urlencode($search) : ''; ?>" class="btn-ghost <?php echo $filter === 'active' ? 'active' : ''; ?>">Active Bans</a>
                <a href="ip_ban.php?filter=inactive<?php echo $search !== '' ? '&q=' . urlencode($search) : ''; ?>" class="btn-ghost <?php echo $filter === 'inactive' ? 'active' : ''; ?>">Unbanned / Expired</a>
            </div>
            <div class="d-flex gap-2">
                <input type="hidden" name="filter" value="<?php echo visitor_h($filter); ?>">
                <input type="text" name="q" value="<?php echo visitor_h($search); ?>" placeholder="Search IP or reason..." class="form-control-dark" style="width: 220px;">
                <button type="submit" class="premium-btn"><i class="fas fa-search"></i> Search</button>
            </div>
        </form>

        <div class="data-table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>IP Address</th>
                        <th>Reason</th>
                        <th>Banned By / When</th>
                        <th>Expires</th>
                        <th>Blocked Hits</th>
                        <th>Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($bans)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5" style="color: var(--text-muted);">
                                <i class="fas fa-shield-check fa-3x mb-3 opacity-25"></i>
                                <p class="mb-0">No IP ban records found.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($bans as $b):
                            $isExpired = ! empty($b['expires_at']) && strtotime((string) $b['expires_at']) <= time();
                            $isActive  = ((int) $b['is_active'] === 1) && ! $isExpired;
                        ?>
                            <tr>
                                <td>
                                    <a href="visitor_details.php?ip=<?php echo urlencode((string) $b['ip_address']); ?>" class="ip-badge">
                                        <?php echo visitor_h($b['ip_address']); ?>
                                    </a>
                                </td>
                                <td style="max-width: 240px;"><?php echo visitor_h($b['reason'] ?: '—'); ?></td>
                                <td style="font-size: 0.8rem; color: var(--text-muted);">
                                    <div style="color:#fff;"><?php echo visitor_h($b['banned_by'] ?: 'Admin'); ?></div>
                                    <div><?php echo visitor_h(visitor_fmt_dt($b['banned_at'])); ?></div>
                                </td>
                                <td style="font-size: 0.8rem; color: var(--text-muted);">
                                    <?php echo ! empty($b['expires_at']) ? visitor_h(visitor_fmt_dt($b['expires_at'])) : 'Never'; ?>
                                </td>
                                <td>
                                    <strong><?php echo number_format((int) $b['blocked_attempts']); ?></strong>
                                    <?php if (! empty($b['last_blocked_at'])): ?>
                                        <small style="display:block; color:var(--text-muted);"><?php echo visitor_h(visitor_fmt_dt($b['last_blocked_at'])); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($isActive): ?>
                                        <span class="status-badge status-banned"><i class="fas fa-ban"></i> Active Ban</span>
                                    <?php elseif ($isExpired && (int) $b['is_active'] === 1): ?>
                                        <span class="status-badge status-expired"><i class="fas fa-clock"></i> Expired</span>
                                    <?php else: ?>
                                        <span class="status-badge status-unbanned"><i class="fas fa-unlock"></i> Unbanned</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <?php if ($isActive): ?>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Unban IP <?php echo visitor_h($b['ip_address']); ?>?');">
                                            <input type="hidden" name="action" value="unban">
                                            <input type="hidden" name="ip_address" value="<?php echo visitor_h($b['ip_address']); ?>">
                                            <button type="submit" class="btn-sm-action" style="color: var(--success);"><i class="fas fa-unlock"></i> Unban</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this ban record permanently?');">
                                        <input type="hidden" name="action" value="delete_ban">
                                        <input type="hidden" name="ban_id" value="<?php echo (int) $b['id']; ?>">
                                        <button type="submit" class="btn-sm-action" style="color: var(--danger);"><i class="fas fa-trash"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function() {
    var sel = document.getElementById('banDurationSelect');
    var wrap = document.getElementById('customExpiresWrap');
    var inp = document.getElementById('customExpiresInput');
    if (!sel || !wrap) return;
    function sync() {
        var isCustom = sel.value === 'custom';
        wrap.style.display = isCustom ? 'block' : 'none';
        if (inp) inp.required = isCustom;
    }
    sel.addEventListener('change', sync);
    sync();
})();
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
