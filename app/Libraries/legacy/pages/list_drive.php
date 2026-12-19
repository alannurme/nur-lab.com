<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

// Never let the browser serve a stale drive list after add/edit/delete
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$page_title = "List Drive";
$current_page = "list_drive.php";

$db = new Database();
$conn = $db->getConnection();

// Fetch all configured drives
$stmt = $conn->query("SELECT * FROM configured_drives ORDER BY id DESC");
$drives = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
        .premium-btn {
            background: var(--primary) !important;
            border: 1px solid var(--primary) !important;
            color: #fff !important;
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.88rem;
            cursor: pointer;
        }
        .premium-btn:hover {
            background: var(--primary-dark) !important;
            border-color: var(--primary-dark) !important;
            transform: translateY(-2px);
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
        .status-inactive { background: rgba(var(--text-muted-rgb), 0.1); color: var(--text-muted); border: 1px solid rgba(var(--text-muted-rgb), 0.15); }

        .btn-circle {
            width: 28px;
            height: 28px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--bg-input);
            border: 1px solid var(--border-color);
            color: var(--text-muted);
            transition: all 0.2s ease;
            text-decoration: none;
            outline: none;
            font-size: 0.78rem;
            cursor: pointer;
        }
        .btn-circle:hover {
            transform: translateY(-2px);
            background: var(--primary);
            border-color: var(--primary);
            color: #fff;
        }
        .btn-circle.text-info:hover {
            background: var(--primary);
            border-color: var(--primary);
            color: #fff;
        }
        .btn-circle.text-danger:hover {
            background: var(--danger);
            border-color: var(--danger);
            color: #fff;
        }
    </style>

    <!-- Header -->
    <div class="page-header d-flex justify-content-between align-items-center">
        <div>
            <h6 class="text-uppercase text-danger fw-bold mb-2" style="letter-spacing: 4px; font-size: 0.75rem;">Mappings // Status Control</h6>
            <h1>Configured Drives List</h1>
        </div>
        <div>
            <a href="add_drive.php" class="premium-btn">
                <i class="fas fa-plus"></i> Add New Drive
            </a>
        </div>
    </div>

    <?php if (!empty($_GET['oauth_error'])): ?>
    <div style="background: rgba(var(--danger-rgb),0.1); color: var(--danger); padding: 0.85rem 1rem; border-radius: 10px; border: 1px solid rgba(var(--danger-rgb),0.2); font-size: 0.88rem; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 10px;">
        <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars((string) $_GET['oauth_error']); ?>
    </div>
    <?php endif; ?>

    <!-- Mapped Drives Table -->
    <div id="drive-delete-status" style="display:none; background: rgba(var(--warning-rgb, 245, 158, 11), 0.12); color: #fbbf24; padding: 0.75rem 1rem; border-radius: 10px; border: 1px solid rgba(245, 158, 11, 0.25); font-size: 0.88rem; margin-bottom: 1rem; align-items: center; gap: 10px;">
        <i class="fas fa-spinner fa-spin"></i> <span id="drive-delete-status-text">Removing drive and its indexed files, please wait...</span>
    </div>
    <div class="data-table-container reveal">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Drive Name</th>
                    <th>Type</th>
                    <th>Host / Path Details</th>
                    <th>Status</th>
                    <th>Mapped On</th>
                    <th style="width: 120px; text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($drives)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5">
                            <i class="fas fa-hard-drive fa-3x mb-3 opacity-20"></i>
                            <p class="opacity-50">No connections mapped yet. Click "Add New Drive" to configure!</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($drives as $d): 
                        $config = json_decode($d['config'], true) ?: [];
                        $details = '-';
                        if ($d['type'] === 'ftp' || $d['type'] === 'sftp') {
                            $details = htmlspecialchars($config['host'] ?? '') . ':' . htmlspecialchars($config['port'] ?? '');
                        } elseif ($d['type'] === 'network_map') {
                            $details = htmlspecialchars($config['path'] ?? '');
                        } else {
                            $email = $config['connected_email'] ?? '';
                            $isConnected = !empty($config['access_token']) || !empty($config['refresh_token']);
                            $details = $isConnected ? ('Connected' . ($email !== '' ? ': ' . htmlspecialchars($email) : '')) : 'Not connected';
                        }
                    ?>
                        <tr id="drive-row-<?php echo intval($d['id']); ?>" data-drive-id="<?php echo intval($d['id']); ?>">
                            <td style="font-weight: 700; font-size: 0.95rem;">
                                <i class="fas <?php 
                                    echo $d['type'] === 'google_drive' ? 'fa-brands fa-google-drive text-primary' : 
                                        ($d['type'] === 'dropbox' ? 'fa-brands fa-dropbox text-info' : 
                                        ($d['type'] === 'ftp' || $d['type'] === 'sftp' ? 'fa-server text-warning' : 'fa-network-wired text-muted')); 
                                ?> me-2"></i>
                                <?php echo htmlspecialchars($d['name']); ?>
                            </td>
                            <td>
                                <span class="status-badge status-draft" style="font-size: 0.68rem; padding: 2px 6px;">
                                    <?php echo str_replace('_', ' ', $d['type']); ?>
                                </span>
                            </td>
                            <td class="opacity-50 small"><?php echo $details; ?></td>
                            <td>
                                <span class="status-badge <?php echo strtolower($d['status']) === 'active' ? 'status-published' : 'status-draft'; ?>">
                                    <?php echo htmlspecialchars($d['status']); ?>
                                </span>
                            </td>
                            <td class="opacity-50 small"><?php echo date('M d, Y', strtotime($d['created_at'])); ?></td>
                            <td style="text-align: right;">
                                <div class="d-flex gap-2 justify-content-end">
                                    <?php if ($d['type'] === 'google_drive' || $d['type'] === 'dropbox'): ?>
                                    <a href="../../backend/api/drive.php?action=oauth_start&id=<?php echo $d['id']; ?>" class="btn-circle text-primary" title="<?php echo (!empty($config['access_token']) || !empty($config['refresh_token'])) ? 'Reconnect OAuth Account' : 'Connect OAuth Account'; ?>"><i class="fas fa-plug"></i></a>
                                    <?php endif; ?>
                                    <button onclick="syncDrive(<?php echo $d['id']; ?>, this)" class="btn-circle text-info" title="Sync/Reload Drive"><i class="fas fa-sync"></i></button>
                                    <a href="manage_drive.php?drive_id=<?php echo $d['id']; ?>" class="btn-circle" title="Explore Files"><i class="fas fa-folder-open"></i></a>
                                    <a href="edit_drive.php?id=<?php echo $d['id']; ?>" class="btn-circle" style="color: var(--primary-light);" title="Edit Connection"><i class="fas fa-pencil-alt"></i></a>
                                    <button onclick="deleteDrive(<?php echo $d['id']; ?>, this)" class="btn-circle text-danger" title="Remove Mapped Drive"><i class="fas fa-trash-alt"></i></button>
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
function syncDrive(id, btn) {
    const icon = btn.querySelector('i');
    btn.disabled = true;
    icon.classList.add('fa-spin');

    const finish = () => {
        btn.disabled = false;
        icon.classList.remove('fa-spin');
    };

    fetch('../../backend/api/drive.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=sync_drive&id=${id}`
    })
    .then(res => res.json())
    .then(data => {
        if (!data.success) {
            finish();
            alert('Failed to sync drive: ' + data.error);
            return;
        }
        pollDriveSync(id, (status) => {
            finish();
            alert(status.message || 'Drive indexed successfully.');
        }, (errMsg) => {
            finish();
            alert('Failed to sync drive: ' + errMsg);
        });
    })
    .catch(err => {
        finish();
        alert('An error occurred during drive sync.');
    });
}

function pollDriveSync(id, onDone, onError, attempts = 0) {
    if (attempts > 600) {
        onError('Sync timed out.');
        return;
    }
    fetch(`../../backend/api/drive.php?action=sync_status&id=${id}`)
    .then(res => res.json())
    .then(data => {
        const st = (data && data.status) ? data.status : { status: 'idle' };
        if (st.status === 'done') {
            onDone(st);
        } else if (st.status === 'error') {
            onError(st.message || 'Unknown error');
        } else if (st.status === 'running') {
            setTimeout(() => pollDriveSync(id, onDone, onError, attempts + 1), 1200);
        } else {
            onDone(st);
        }
    })
    .catch(() => {
        setTimeout(() => pollDriveSync(id, onDone, onError, attempts + 1), 2000);
    });
}

async function deleteDrive(id, btn) {
    if (!(await window.NurDialog.confirm('Are you sure you want to remove this mapped drive connection?', { danger: true, confirmLabel: 'Remove' }))) return;

    const icon = btn ? btn.querySelector('i') : null;
    const statusBox = document.getElementById('drive-delete-status');
    const statusText = document.getElementById('drive-delete-status-text');
    if (btn) {
        btn.disabled = true;
        if (icon) {
            icon.className = 'fas fa-spinner fa-spin';
        }
    }
    if (statusBox) {
        if (statusText) {
            statusText.textContent = 'Removing drive and its indexed files, please wait...';
        }
        statusBox.style.display = 'flex';
    }
    window.driveDeleteInProgress = true;

    const restore = () => {
        window.driveDeleteInProgress = false;
        if (btn) {
            btn.disabled = false;
            if (icon) {
                icon.className = 'fas fa-trash-alt';
            }
        }
        if (statusBox) {
            statusBox.style.display = 'none';
        }
    };

    fetch('../../backend/api/drive.php', {
        method: 'POST',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=delete_drive&id=${encodeURIComponent(id)}`
    })
    .then(res => res.text().then(text => {
        let data = null;
        try { data = JSON.parse(text); } catch (e) {}
        if (!data) {
            throw new Error('Unexpected server response (HTTP ' + res.status + ').');
        }
        return data;
    }))
    .then(data => {
        if (!data.success) {
            restore();
            alert('Failed to delete connection: ' + (data.error || 'Unknown error'));
            return;
        }
        // Remove the row immediately so the UI never looks stuck
        const row = document.getElementById('drive-row-' + id) || (btn ? btn.closest('tr') : null);
        if (row) {
            row.remove();
        }
        const tbody = document.querySelector('.admin-table tbody');
        if (tbody && !tbody.querySelector('tr')) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-5"><i class="fas fa-hard-drive fa-3x mb-3 opacity-20"></i><p class="opacity-50">No connections mapped yet. Click "Add New Drive" to configure!</p></td></tr>';
        }
        restore();
        alert('Drive connection removed successfully!');
    })
    .catch(err => {
        restore();
        alert('Failed to delete connection: ' + (err && err.message ? err.message : 'Network error. Please try again.'));
    });
}

window.addEventListener('beforeunload', function (e) {
    if (window.driveDeleteInProgress) {
        e.preventDefault();
        e.returnValue = '';
    }
});
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
