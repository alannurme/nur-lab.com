<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

$page_title = "Edit Drive Connection";
$current_page = "list_drive.php"; // Keeps sidebar highlighting list_drive

$db = new Database();
$conn = $db->getConnection();

$id = $_GET['id'] ?? 0;
$stmt = $conn->prepare("SELECT * FROM configured_drives WHERE id = ?");
$stmt->execute([$id]);
$drive = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$drive) {
    die("Drive connection not found.");
}

$config = json_decode($drive['config'], true);

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    <!-- Header -->
    <div class="v7-admin-header reveal" style="margin-bottom: 2.5rem; padding-bottom: 1.5rem; border-bottom: 1px solid var(--glass-border);">
        <h6 style="text-transform: uppercase; letter-spacing: 4px; color: var(--primary); font-weight: 700; font-size: 0.75rem; margin-bottom: 10px;">Setup // Configuration</h6>
        <h1 class="text-premium-glow" style="font-size: 2.2rem; font-weight: 900; margin: 0; letter-spacing: -1px;">Edit Connection Settings</h1>
        <p style="color: var(--text-muted); font-size: 0.95rem; margin-top: 5px;">Update credentials, path mapping configuration, or rename drive connection attributes.</p>
    </div>

    <!-- Mapped Connection Setup Card -->
    <div class="admin-card" style="max-width: 650px; margin: 0 auto;">
        <form id="edit-drive-form" onsubmit="saveDriveConnection(event)">
            <input type="hidden" name="id" value="<?php echo $drive['id']; ?>">
            
            <div class="form-group mb-4">
                <label>Connection Name</label>
                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($drive['name']); ?>" required>
            </div>
            
            <div class="form-group mb-4">
                <label>Drive Type</label>
                <select name="type" id="drive-type-selector" class="form-control" onchange="toggleFormFields(this.value)" required>
                    <option value="ftp" <?php echo $drive['type'] === 'ftp' ? 'selected' : ''; ?>>FTP Server</option>
                    <option value="sftp" <?php echo $drive['type'] === 'sftp' ? 'selected' : ''; ?>>SFTP Server</option>
                    <option value="network_map" <?php echo $drive['type'] === 'network_map' ? 'selected' : ''; ?>>Local / Network Mapped Directory</option>
                    <option value="google_drive" <?php echo $drive['type'] === 'google_drive' ? 'selected' : ''; ?>>Google Drive (OAuth API)</option>
                    <option value="dropbox" <?php echo $drive['type'] === 'dropbox' ? 'selected' : ''; ?>>Dropbox (OAuth API)</option>
                </select>
            </div>

            <!-- Dynamic field sections -->
            <div id="fields-ftp-sftp" style="<?php echo ($drive['type'] === 'ftp' || $drive['type'] === 'sftp') ? 'display: block;' : 'display: none;'; ?>">
                <div class="form-group mb-3">
                    <label>Server Hostname / IP</label>
                    <input type="text" name="config[host]" class="form-control" value="<?php echo htmlspecialchars($config['host'] ?? ''); ?>" placeholder="ftp.example.com">
                </div>
                <div class="form-group mb-3">
                    <label>Port</label>
                    <input type="number" name="config[port]" class="form-control" value="<?php echo htmlspecialchars($config['port'] ?? ''); ?>" placeholder="21 or 22">
                </div>
                <div class="form-group mb-3">
                    <label>Username</label>
                    <input type="text" name="config[user]" class="form-control" value="<?php echo htmlspecialchars($config['user'] ?? ''); ?>" placeholder="username">
                </div>
                <div class="form-group mb-3">
                    <label>Password</label>
                    <input type="password" name="config[pass]" class="form-control" value="<?php echo htmlspecialchars($config['pass'] ?? ''); ?>" placeholder="password">
                </div>
            </div>

            <div id="fields-network" style="<?php echo $drive['type'] === 'network_map' ? 'display: block;' : 'display: none;'; ?>">
                <div class="form-group mb-3">
                    <label>Folder Absolute Path (or Mapped Drive Letter)</label>
                    <input type="text" name="config[path]" class="form-control" value="<?php echo htmlspecialchars($config['path'] ?? ''); ?>" placeholder="e.g. C:\xampp\htdocs\shared or Z:\drive">
                </div>
                <div class="form-group mb-3">
                    <label>Network Username (Optional)</label>
                    <input type="text" name="config[user]" class="form-control" value="<?php echo htmlspecialchars($config['user'] ?? ''); ?>" placeholder="username">
                </div>
                <div class="form-group mb-3">
                    <label>Network Password (Optional)</label>
                    <input type="password" name="config[pass]" class="form-control" value="<?php echo htmlspecialchars($config['pass'] ?? ''); ?>" placeholder="password">
                </div>
            </div>

            <div id="fields-oauth" style="<?php echo ($drive['type'] === 'google_drive' || $drive['type'] === 'dropbox') ? 'display: block;' : 'display: none;'; ?>">
                <div style="background: rgba(var(--primary-rgb),0.06); border: 1px solid rgba(var(--primary-rgb),0.15); border-radius: 12px; padding: 15px; font-size: 0.85rem; color: var(--text-secondary); line-height: 1.4; margin-bottom: 1.5rem;">
                    <i class="fas fa-info-circle text-primary me-1"></i> OAuth tokens and keys will be fetched dynamically via browser authorization. Press the save button below to update link.
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-3 mt-4 justify-content-center">
                <i class="fas fa-save"></i> Save Settings Changes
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
    formData.append('action', 'edit_drive');

    fetch('../../backend/api/drive.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert('Drive connection settings updated successfully!');
            window.location.href = 'list_drive.php';
        } else {
            alert('Failed to update drive: ' + data.error);
        }
    });
}
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
