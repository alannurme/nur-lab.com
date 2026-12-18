<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

$page_title = "Add New Drive";
$current_page = "add_drive.php";

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    <style>
        .admin-card {
            background: var(--bg-card) !important;
            border: 1px solid var(--border-color) !important;
            border-radius: 10px !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3) !important;
            padding: 2.5rem !important;
        }
        .form-group label {
            display: block;
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--text-muted);
            margin-bottom: 6px;
        }
        .master-input {
            background: var(--bg-input) !important;
            border: 1px solid var(--border-color) !important;
            border-radius: 10px !important;
            padding: 8px 12px !important;
            color: #fff !important;
            width: 100%;
            outline: none;
            transition: all 0.2s ease;
            height: 38px;
            font-size: 0.88rem !important;
        }
        .master-input:focus {
            border-color: var(--primary) !important;
            box-shadow: 0 0 0 2px rgba(var(--primary-rgb), 0.2) !important;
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
    </style>

    <!-- Header -->
    <div class="v7-admin-header reveal" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; gap: 1.5rem; flex-wrap: wrap;">
        <div>
            <p style="font-size: 0.72rem; color: var(--primary); font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin: 0 0 4px 0;">Setup // Configuration</p>
            <h1 style="font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px;">Add New Drive Connection</h1>
            <p style="color: var(--text-muted); margin: 4px 0 0 0; font-size: 0.85rem;">Map a new cloud server, FTP host, or local mapped drive to access its filesystem instantly.</p>
        </div>
    </div>

    <!-- Mapped Connection Setup Card -->
    <div class="admin-card" style="max-width: 650px; margin: 0 auto;">
        <form id="add-drive-form" onsubmit="saveDriveConnection(event)">
            <div class="form-group mb-4">
                <label>Connection Name</label>
                <input type="text" name="name" class="master-input" placeholder="e.g. My FTP Server, Google Drive Backup" required>
            </div>
            
            <div class="form-group mb-4">
                <label>Drive Type</label>
                <select name="type" id="drive-type-selector" class="master-input" onchange="toggleFormFields(this.value)" required>
                    <option value="">Select Connection Type</option>
                    <option value="ftp">FTP Server</option>
                    <option value="sftp">SFTP Server</option>
                    <option value="network_map">Local / Network Mapped Directory</option>
                    <option value="google_drive">Google Drive (OAuth API)</option>
                    <option value="dropbox">Dropbox (OAuth API)</option>
                </select>
            </div>

            <!-- Dynamic field sections -->
            <div id="fields-ftp-sftp" style="display: none;">
                <div class="form-group mb-3">
                    <label>Server Hostname / IP</label>
                    <input type="text" name="config[host]" class="master-input" placeholder="ftp.example.com">
                </div>
                <div class="form-group mb-3">
                    <label>Port</label>
                    <input type="number" name="config[port]" class="master-input" placeholder="21 or 22">
                </div>
                <div class="form-group mb-3">
                    <label>Username</label>
                    <input type="text" name="config[user]" class="master-input" placeholder="username">
                </div>
                <div class="form-group mb-3">
                    <label>Password</label>
                    <input type="password" name="config[pass]" class="master-input" placeholder="password">
                </div>
            </div>

            <div id="fields-network" style="display: none;">
                <div class="form-group mb-3">
                    <label>Folder Absolute Path (or Mapped Drive Letter)</label>
                    <input type="text" name="config[path]" class="master-input" placeholder="e.g. C:\xampp\htdocs\shared or Z:\drive">
                </div>
                <div class="form-group mb-3">
                    <label>Network Username (Optional)</label>
                    <input type="text" name="config[user]" class="master-input" placeholder="username">
                </div>
                <div class="form-group mb-3">
                    <label>Network Password (Optional)</label>
                    <input type="password" name="config[pass]" class="master-input" placeholder="password">
                </div>
            </div>

            <div id="fields-oauth" style="display: none;">
                <div style="background: rgba(var(--primary-rgb), 0.05); border: 1px solid var(--border-color); border-radius: 10px; padding: 15px; font-size: 0.85rem; color: var(--text-muted); line-height: 1.4; margin-bottom: 1.5rem;">
                    <i class="fas fa-info-circle text-primary me-1"></i> OAuth tokens and keys will be fetched dynamically via browser authorization. Press the save button below to link your cloud storage account.
                </div>
            </div>

            <button type="submit" class="premium-btn w-100 justify-content-center" style="height: 42px; margin-top: 1rem;">
                <i class="fas fa-circle-check"></i> Map & Connect Drive
            </button>
        </form>
    </div>
</div>

<script>
function toggleFormFields(value) {
    document.getElementById('fields-ftp-sftp').style.display = 'none';
    document.getElementById('fields-network').style.display = 'none';
    document.getElementById('fields-oauth').style.display = 'none';

    if (value === 'ftp' || value === 'sftp') {
        document.getElementById('fields-ftp-sftp').style.display = 'block';
    } else if (value === 'network_map') {
        document.getElementById('fields-network').style.display = 'block';
    } else if (value === 'google_drive' || value === 'dropbox') {
        document.getElementById('fields-oauth').style.display = 'block';
    }
}

function saveDriveConnection(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    formData.append('action', 'add_drive');

    fetch('../../backend/api/drive.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert('Drive connection mapped successfully!');
            window.location.href = 'list_drive.php';
        } else {
            alert('Failed to connect drive: ' + data.error);
        }
    });
}
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
