<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

$page_title = "Shared Links";
$current_page = "shared_links.php";

$db = new Database();
$conn = $db->getConnection();

// Fetch all active shares
$stmt = $conn->query("
    SELECT s.*, d.name as drive_name, d.type as drive_type 
    FROM shared_items s 
    JOIN configured_drives d ON s.drive_id = d.id 
    ORDER BY s.id DESC
");
$shares = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once dirname(__DIR__) . '/includes/header.php';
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
        .data-table-container {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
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
        .status-active { background: rgba(var(--success-rgb), 0.1); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.15); }
        .status-password { background: rgba(255, 171, 0, 0.1); color: var(--warning); border: 1px solid rgba(255, 171, 0, 0.15); }
        .status-draft { background: rgba(var(--text-muted-rgb), 0.1); color: var(--text-muted); border: 1px solid rgba(var(--text-muted-rgb), 0.15); }

        .premium-btn {
            background: var(--primary) !important;
            border: 1px solid var(--primary) !important;
            color: #fff !important;
            padding: 6px 12px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.78rem;
            cursor: pointer;
            height: 30px;
        }
        .premium-btn:hover {
            background: var(--primary-dark) !important;
            border-color: var(--primary-dark) !important;
            transform: translateY(-2px);
        }
        .premium-btn-danger {
            background: var(--danger) !important;
            border: 1px solid var(--danger) !important;
            color: #fff !important;
            padding: 6px 12px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.78rem;
            cursor: pointer;
            height: 30px;
        }
        .premium-btn-danger:hover {
            background: #d82a4c !important;
            border-color: #d82a4c !important;
            transform: translateY(-2px);
        }
    </style>

    <!-- Header -->
    <div class="page-header">
        <h6 class="text-uppercase text-danger fw-bold mb-2" style="letter-spacing: 4px; font-size: 0.75rem;">Security // Access Control</h6>
        <h1>Shared Links Manager</h1>
    </div>

    <!-- Shared Links Table -->
    <div class="data-table-container reveal">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Item Path / Name</th>
                    <th>Drive Source</th>
                    <th>Access Type</th>
                    <th style="text-align: center;">Downloads</th>
                    <th>Shared On</th>
                    <th style="width: 140px; text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($shares)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5">
                            <i class="fas fa-share-alt fa-3x mb-3 opacity-20" style="color: var(--text-muted);"></i>
                            <p class="opacity-50">No files or folders are currently shared. Go to your File Manager to share items!</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($shares as $s): 
                        $share_url = SITE_URL . '/share.php?t=' . $s['share_token'];
                        $file_name = basename($s['file_path']);
                    ?>
                        <tr id="row-<?php echo $s['id']; ?>">
                            <td>
                                <div style="font-weight: 700; font-size: 0.95rem; color: #fff;">
                                    <i class="far fa-file-alt text-muted me-2"></i>
                                    <?php echo htmlspecialchars($file_name); ?>
                                </div>
                                <div style="font-size: 0.75rem; color: var(--text-muted); font-family: monospace; opacity: 0.7; margin-top: 2px;">
                                    <?php echo htmlspecialchars($s['file_path']); ?>
                                </div>
                            </td>
                            <td>
                                <span class="status-badge status-draft" style="font-size: 0.68rem; padding: 2px 6px;">
                                    <i class="fas fa-hard-drive me-1"></i> <?php echo htmlspecialchars($s['drive_name']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($s['share_type'] === 'password'): ?>
                                    <span class="status-badge status-password"><i class="fas fa-lock me-1"></i> Password</span>
                                <?php else: ?>
                                    <span class="status-badge status-active"><i class="fas fa-globe me-1"></i> Anyone with link</span>
                                <?php endif; ?>
                            </td>
                            <td style="text-align: center; font-weight: 700; color: #fff;">
                                <?php echo intval($s['downloads_count']); ?>
                            </td>
                            <td class="opacity-50 small"><?php echo date('M d, Y H:i', strtotime($s['created_at'])); ?></td>
                            <td style="text-align: right;">
                                <div style="display: flex; gap: 8px; justify-content: flex-end;">
                                    <button onclick="copyLink('<?php echo $share_url; ?>')" class="premium-btn" title="Copy Link">
                                        <i class="far fa-copy"></i> Copy
                                    </button>
                                    <button onclick="revokeShare(<?php echo $s['id']; ?>, <?php echo $s['drive_id']; ?>, '<?php echo addslashes($s['file_path']); ?>')" class="premium-btn-danger" title="Revoke Link">
                                        <i class="fas fa-ban"></i> Revoke
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function copyLink(url) {
    navigator.clipboard.writeText(url).then(() => {
        alert('Share link copied to clipboard!');
    });
}

async function revokeShare(id, driveId, filePath) {
    if (!(await window.NurDialog.confirm('Are you sure you want to revoke this sharing link? Access will be immediately disabled.', { danger: true, confirmLabel: 'Revoke' }))) return;

    fetch('../../backend/api/drive.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=delete_share&id=${driveId}&path=${encodeURIComponent(filePath)}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            const row = document.getElementById(`row-${id}`);
            if (row) {
                row.remove();
            }
            alert('Share link revoked successfully.');
            // Reload page if no items left
            const rows = document.querySelectorAll('tbody tr');
            if (rows.length === 0) {
                window.location.reload();
            }
        } else {
            alert('Failed to revoke link: ' + data.error);
        }
    });
}
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
