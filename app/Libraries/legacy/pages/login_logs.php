<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

$db = new Database();
$conn = $db->getConnection();

// --- LOGGING ENGINE INTEGRATION ---
// This part will be called from User.php eventually.
// Function to fetch logs
function getLoginLogs($limit = 50) {
    $db = new Database();
    $conn = $db->getConnection();
    // Try created_at first, fallback to id for ordering
    $stmt = $conn->prepare("SELECT * FROM login_logs ORDER BY COALESCE(created_at, id) DESC LIMIT ?");
    $stmt->execute([$limit]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$page_title = "Security & Login Logs";
$current_page = "login_logs.php";
require_once dirname(__DIR__) . '/includes/header.php';

$logs = getLoginLogs();
?>

<div class="main-content">
    <style>
        .page-header {
            text-align: left;
            margin-bottom: 2rem;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 1.5rem;
        }
        .page-header h1 {
            font-size: 1.8rem;
            font-weight: 700;
            color: #fff;
            margin: 0;
            letter-spacing: -0.5px;
        }
        .firewall-badge {
            background: rgba(var(--danger-rgb), 0.1);
            color: var(--danger);
            border: 1px solid rgba(var(--danger-rgb), 0.15);
            padding: 8px 16px;
            border-radius: 10px;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .admin-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            padding: 1.5rem;
        }
        .card-header {
            border-bottom: 1px solid var(--border-color) !important;
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
        }
        .data-table-container {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            width: 100%;
        }
        .admin-table {
            width: 100%;
            border-collapse: collapse;
        }
        .admin-table th {
            background: var(--bg-darker);
            padding: 12px 15px;
            color: var(--text-muted);
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 700;
            border-bottom: 1px solid var(--border-color);
        }
        .admin-table tr {
            background: transparent;
            transition: all 0.25s ease;
            border-bottom: 1px solid var(--border-color);
        }
        .admin-table tr:hover td {
            background: rgba(0,0,0,0.15) !important;
        }
        .admin-table td {
            padding: 12px 15px;
            vertical-align: middle;
            color: #fff;
            font-size: 0.88rem;
        }
        .status-badge {
            padding: 3px 8px;
            border-radius: 8px;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }
        .status-success { background: rgba(var(--success-rgb), 0.1); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.15); }
        .status-failed { background: rgba(var(--danger-rgb), 0.1); color: var(--danger); border: 1px solid rgba(var(--danger-rgb), 0.15); }
        
        .ip-badge {
            background: var(--bg-input);
            border: 1px solid var(--border-color);
            padding: 3px 8px;
            border-radius: 10px;
            color: #fff;
            font-family: monospace;
            font-size: 0.78rem;
        }
    </style>

    <!-- Header -->
    <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h6 class="text-uppercase text-danger fw-bold mb-2" style="letter-spacing: 4px; font-size: 0.75rem;">Security // System Monitor</h6>
            <h1>Security Monitor</h1>
        </div>
        <div class="firewall-badge">
            <i class="fas fa-shield-alt"></i> Firewall Active
        </div>
    </div>

    <!-- Logs Card -->
    <div class="admin-card reveal-node active">
        <div class="card-header">
            <h3 style="margin: 0; font-size: 1.1rem; display: flex; align-items: center; gap: 0.75rem; color: #fff; font-weight: 600;">
                <i class="fas fa-history text-primary"></i> Recent Login Activity
            </h3>
        </div>

        <div class="data-table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>User / Username</th>
                        <th>IP Address</th>
                        <th>Status</th>
                        <th>Device / Browser</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="5" class="text-center py-5" style="color: var(--text-muted);">
                            <i class="fas fa-search-minus fa-3x mb-3 opacity-20"></i>
                            <p class="mb-0">No login logs found. The tracking system is now active.</p>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                        <tr>
                            <td style="color: var(--text-muted); font-size: 0.88rem;">
                                <?php $logTime = $log['created_at'] ?? date('Y-m-d H:i:s'); ?>
                                <span class="text-white"><?php echo date('M d, Y', strtotime($logTime)); ?></span>
                                <small style="display: block; opacity: 0.6; margin-top: 2px;"><?php echo date('h:i:s A', strtotime($logTime)); ?></small>
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div style="width: 28px; height: 28px; border-radius: 10px; background: var(--bg-input); display: flex; align-items: center; justify-content: center; border: 1px solid var(--border-color); color: var(--text-muted);">
                                        <i class="fas fa-user-circle" style="font-size: 0.88rem;"></i>
                                    </div>
                                    <span style="font-weight: 600; color: #fff; font-size: 0.88rem;"><?php echo htmlspecialchars($log['username']); ?></span>
                                </div>
                            </td>
                            <td>
                                <span class="ip-badge"><?php echo $log['ip_address']; ?></span>
                            </td>
                            <td>
                                <?php if ($log['status'] === 'success'): ?>
                                    <span class="status-badge status-success">
                                        <i class="fas fa-check-circle me-1"></i> Success
                                    </span>
                                <?php else: ?>
                                    <span class="status-badge status-failed">
                                        <i class="fas fa-times-circle me-1"></i> Failed
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td style="max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--text-muted); font-size: 0.82rem;" title="<?php echo htmlspecialchars($log['user_agent']); ?>">
                                <?php echo htmlspecialchars($log['user_agent']); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
