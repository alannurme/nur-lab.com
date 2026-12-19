<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

$page_title = "Add New Drive";
$current_page = "add_drive.php";

$googleRedirectUri = SITE_URL . '/backend/api/drive.php?action=oauth_callback&type=google_drive';
$dropboxRedirectUri = SITE_URL . '/backend/api/drive.php?action=oauth_callback&type=dropbox';

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    <style>
        .admin-card {
            background: var(--bg-card) !important;
            border: 1px solid var(--border-color) !important;
            border-radius: 10px !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3) !important;
            padding: 2rem !important;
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
        .master-input[readonly] {
            color: var(--text-muted) !important;
            font-size: 0.78rem !important;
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
        .secondary-btn {
            background: transparent !important;
            border: 1px solid var(--border-color) !important;
            color: var(--text-muted) !important;
            padding: 10px 20px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 0.86rem;
            cursor: pointer;
        }
        .secondary-btn:hover {
            border-color: var(--primary) !important;
            color: #fff !important;
        }
        .type-quick-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 1.25rem;
        }
        .type-quick-btn {
            background: var(--bg-input);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 12px 6px;
            color: var(--text-muted);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            font-size: 0.74rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            line-height: 1.25;
            text-align: center;
        }
        .type-quick-btn i {
            font-size: 1.25rem;
        }
        .type-quick-btn:hover {
            border-color: var(--primary);
            color: #fff;
            transform: translateY(-2px);
        }
        .type-quick-btn.active {
            border-color: var(--primary);
            background: rgba(var(--primary-rgb), 0.14);
            color: #fff;
            box-shadow: 0 0 0 2px rgba(var(--primary-rgb), 0.18);
        }
        .field-section {
            display: none;
        }
        .field-section.active {
            display: block;
        }
        .form-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0 14px;
        }
        .hint {
            font-size: 0.76rem;
            color: var(--text-muted);
            margin: 6px 0 0 0;
            line-height: 1.5;
        }
        .hint a, .oauth-box a {
            color: var(--primary);
            text-decoration: underline;
            text-underline-offset: 2px;
        }
        .oauth-box {
            background: rgba(var(--primary-rgb), 0.05);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 14px 16px;
            font-size: 0.82rem;
            color: var(--text-muted);
            line-height: 1.55;
            margin-bottom: 1.25rem;
        }
        .oauth-box strong {
            color: #fff;
        }
        .oauth-box ol {
            margin: 8px 0 0 0;
            padding-left: 1.15rem;
        }
        .oauth-box li {
            margin-bottom: 4px;
        }
        .oauth-links {
            margin-top: 10px;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            font-weight: 600;
        }
        .copy-input-wrap {
            display: flex;
            gap: 8px;
        }
        .copy-btn {
            background: var(--bg-input);
            border: 1px solid var(--border-color);
            color: var(--text-muted);
            border-radius: 10px;
            padding: 0 14px;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.2s ease;
        }
        .copy-btn:hover {
            border-color: var(--primary);
            color: #fff;
        }
        .oauth-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            height: 44px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 0.9rem;
            cursor: pointer;
            border: 1px solid transparent;
            transition: all 0.2s ease;
            text-decoration: none;
        }
        .oauth-btn.google {
            background: #fff;
            color: #1f1f1f;
            border-color: #dadce0;
        }
        .oauth-btn.google:hover {
            box-shadow: 0 4px 14px rgba(66, 133, 244, 0.35);
            transform: translateY(-1px);
        }
        .oauth-btn.google i {
            color: #4285F4;
            font-size: 1.15rem;
        }
        .oauth-btn.dropbox {
            background: #0061FF;
            color: #fff;
            border-color: #0061FF;
        }
        .oauth-btn.dropbox:hover {
            background: #0052d6;
            transform: translateY(-1px);
        }
        .btn-row {
            display: flex;
            gap: 10px;
            margin-top: 1.25rem;
            flex-wrap: wrap;
        }
        .btn-row > * {
            flex: 1 1 200px;
        }
        @media (max-width: 576px) {
            .type-quick-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .form-grid-2 {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <!-- Header -->
    <div class="v7-admin-header reveal" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; gap: 1.5rem; flex-wrap: wrap;">
        <div>
            <p style="font-size: 0.72rem; color: var(--primary); font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin: 0 0 4px 0;">Setup // Configuration</p>
            <h1 style="font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px;">Add New Drive Connection</h1>
            <p style="color: var(--text-muted); margin: 4px 0 0 0; font-size: 0.85rem;">Connect Local / Network folder, FTP, SFTP, Google Drive or Dropbox in one click.</p>
        </div>
    </div>

    <!-- Mapped Connection Setup Card -->
    <div class="admin-card" style="max-width: 720px; margin: 0 auto;">
        <form id="add-drive-form" onsubmit="saveDriveConnection(event)">
            <div class="form-group mb-4">
                <label>Connection Name</label>
                <input type="text" name="name" class="master-input" placeholder="e.g. My FTP Server, Google Drive Backup" required>
            </div>

            <div class="form-group mb-3">
                <label>Drive Type — Click to Select</label>
                <div class="type-quick-grid">
                    <button type="button" class="type-quick-btn" data-type="network_map" onclick="selectDriveType('network_map')">
                        <i class="fas fa-network-wired"></i> Local / Network
                    </button>
                    <button type="button" class="type-quick-btn" data-type="ftp" onclick="selectDriveType('ftp')">
                        <i class="fas fa-server"></i> FTP Server
                    </button>
                    <button type="button" class="type-quick-btn" data-type="sftp" onclick="selectDriveType('sftp')">
                        <i class="fas fa-lock"></i> SFTP Server
                    </button>
                    <button type="button" class="type-quick-btn" data-type="google_drive" onclick="selectDriveType('google_drive')">
                        <i class="fab fa-google-drive"></i> Google Drive
                    </button>
                    <button type="button" class="type-quick-btn" data-type="dropbox" onclick="selectDriveType('dropbox')">
                        <i class="fab fa-dropbox"></i> Dropbox
                    </button>
                </div>
                <select name="type" id="drive-type-selector" class="master-input" onchange="toggleFormFields(this.value)" required>
                    <option value="">Select Connection Type</option>
                    <option value="network_map">Local / Network Mapped Directory</option>
                    <option value="ftp">FTP Server</option>
                    <option value="sftp">SFTP Server</option>
                    <option value="google_drive">Google Drive (OAuth API)</option>
                    <option value="dropbox">Dropbox (OAuth API)</option>
                </select>
            </div>

            <!-- Local / Network Mapped Directory -->
            <div id="fields-network_map" class="field-section">
                <div class="form-group mb-3">
                    <label>Folder Absolute Path (or Mapped Drive Letter) *</label>
                    <input type="text" name="config[path]" class="master-input" placeholder="e.g. C:\xampp\htdocs\shared or Z:\drive" required>
                    <p class="hint">Enter the full local folder path or a mapped network drive letter.</p>
                </div>
                <div class="form-grid-2">
                    <div class="form-group mb-3">
                        <label>Network Username (Optional)</label>
                        <input type="text" name="config[user]" class="master-input" placeholder="username">
                    </div>
                    <div class="form-group mb-3">
                        <label>Network Password (Optional)</label>
                        <input type="password" name="config[pass]" class="master-input" placeholder="password">
                    </div>
                </div>
            </div>

            <!-- FTP Server -->
            <div id="fields-ftp" class="field-section">
                <div class="form-grid-2">
                    <div class="form-group mb-3">
                        <label>Server Hostname / IP *</label>
                        <input type="text" name="config[host]" class="master-input" placeholder="ftp.example.com" required>
                    </div>
                    <div class="form-group mb-3">
                        <label>Port</label>
                        <input type="number" name="config[port]" class="master-input" placeholder="21" value="21">
                    </div>
                </div>
                <div class="form-grid-2">
                    <div class="form-group mb-3">
                        <label>Username *</label>
                        <input type="text" name="config[user]" class="master-input" placeholder="username" required>
                    </div>
                    <div class="form-group mb-3">
                        <label>Password</label>
                        <input type="password" name="config[pass]" class="master-input" placeholder="password">
                    </div>
                </div>
                <div class="form-group mb-3">
                    <label>Remote Path (Optional)</label>
                    <input type="text" name="config[path]" class="master-input" placeholder="/">
                    <p class="hint">Leave as <code>/</code> to use the FTP account's root folder.</p>
                </div>
            </div>

            <!-- SFTP Server -->
            <div id="fields-sftp" class="field-section">
                <div class="form-grid-2">
                    <div class="form-group mb-3">
                        <label>Server Hostname / IP *</label>
                        <input type="text" name="config[host]" class="master-input" placeholder="sftp.example.com" required>
                    </div>
                    <div class="form-group mb-3">
                        <label>Port</label>
                        <input type="number" name="config[port]" class="master-input" placeholder="22" value="22">
                    </div>
                </div>
                <div class="form-grid-2">
                    <div class="form-group mb-3">
                        <label>Username *</label>
                        <input type="text" name="config[user]" class="master-input" placeholder="username" required>
                    </div>
                    <div class="form-group mb-3">
                        <label>Password</label>
                        <input type="password" name="config[pass]" class="master-input" placeholder="password">
                    </div>
                </div>
                <div class="form-group mb-3">
                    <label>Remote Path (Optional)</label>
                    <input type="text" name="config[path]" class="master-input" placeholder="/">
                    <p class="hint">SFTP runs over SSH (default port 22). Leave path as <code>/</code> for the login folder.</p>
                </div>
            </div>

            <!-- Google Drive (OAuth) -->
            <div id="fields-google_drive" class="field-section">
                <div class="oauth-box">
                    <strong><i class="fab fa-google-drive me-1"></i> How to connect Google Drive (1-click OAuth):</strong>
                    <ol>
                        <li>Open <a href="https://console.cloud.google.com/apis/credentials" target="_blank" rel="noopener">Google Cloud Console → Credentials</a> and select/create a project.</li>
                        <li>Enable the <a href="https://console.cloud.google.com/apis/library/drive.googleapis.com" target="_blank" rel="noopener">Google Drive API</a> for that project.</li>
                        <li>Click <strong>Create Credentials → OAuth client ID → Web application</strong>.</li>
                        <li>Add the <strong>Redirect URI</strong> shown below to <strong>Authorized redirect URIs</strong> and save.</li>
                        <li>Copy the <strong>Client ID</strong> and <strong>Client Secret</strong> below, then click <strong>Connect with Google Drive</strong>.</li>
                    </ol>
                </div>
                <div class="form-grid-2">
                    <div class="form-group mb-3">
                        <label>Google Client ID *</label>
                        <input type="text" name="config[client_id]" class="master-input" placeholder="xxxxx.apps.googleusercontent.com" required>
                    </div>
                    <div class="form-group mb-3">
                        <label>Google Client Secret *</label>
                        <input type="text" name="config[client_secret]" class="master-input" placeholder="GOCSPX-xxxxxxxxxxxx" required>
                    </div>
                </div>
                <div class="form-group mb-3">
                    <label>Authorized Redirect URI (copy this to Google Cloud)</label>
                    <div class="copy-input-wrap">
                        <input type="text" id="google-redirect-uri" class="master-input" value="<?php echo htmlspecialchars($googleRedirectUri); ?>" readonly>
                        <button type="button" class="copy-btn" onclick="copyText('google-redirect-uri', this)">Copy</button>
                    </div>
                </div>
                <div class="form-group mb-3">
                    <label>Root Folder ID (Optional)</label>
                    <input type="text" name="config[root_folder_id]" class="master-input" placeholder="Leave blank to access the entire Google Drive">
                    <p class="hint">To limit access to one folder, paste its folder ID from the Google Drive URL (<code>drive.google.com/drive/folders/FOLDER_ID</code>).</p>
                </div>
            </div>

            <!-- Dropbox (OAuth) -->
            <div id="fields-dropbox" class="field-section">
                <div class="oauth-box">
                    <strong><i class="fab fa-dropbox me-1"></i> How to connect Dropbox (1-click OAuth):</strong>
                    <ol>
                        <li>Open the <a href="https://www.dropbox.com/developers/apps" target="_blank" rel="noopener">Dropbox App Console</a> and click <strong>Create app</strong>.</li>
                        <li>Choose <strong>Scoped access</strong> and the access type you need (App folder or Full Dropbox).</li>
                        <li>In the <strong>Permissions</strong> tab enable <code>files.metadata.read</code>, <code>files.content.read</code> and <code>files.content.write</code>.</li>
                        <li>In the <strong>Settings</strong> tab add the <strong>Redirect URI</strong> shown below to <strong>Redirect URIs</strong> and save.</li>
                        <li>Copy the <strong>App Key</strong> and <strong>App Secret</strong> below, then click <strong>Connect with Dropbox</strong>.</li>
                    </ol>
                </div>
                <div class="form-grid-2">
                    <div class="form-group mb-3">
                        <label>Dropbox App Key *</label>
                        <input type="text" name="config[app_key]" class="master-input" placeholder="xxxxxxxxxxxxxxx" required>
                    </div>
                    <div class="form-group mb-3">
                        <label>Dropbox App Secret *</label>
                        <input type="text" name="config[app_secret]" class="master-input" placeholder="xxxxxxxxxxxxxxx" required>
                    </div>
                </div>
                <div class="form-group mb-3">
                    <label>Redirect URI (copy this to Dropbox App Settings)</label>
                    <div class="copy-input-wrap">
                        <input type="text" id="dropbox-redirect-uri" class="master-input" value="<?php echo htmlspecialchars($dropboxRedirectUri); ?>" readonly>
                        <button type="button" class="copy-btn" onclick="copyText('dropbox-redirect-uri', this)">Copy</button>
                    </div>
                </div>
                <div class="form-group mb-3">
                    <label>Root Folder Path (Optional)</label>
                    <input type="text" name="config[root_path]" class="master-input" placeholder="/Backups (leave blank for root)">
                    <p class="hint">Optional subfolder path inside your Dropbox app (e.g. <code>/Backups</code>).</p>
                </div>
            </div>

            <div class="btn-row">
                <button type="submit" id="btn-connect-google" class="oauth-btn google" style="display: none;" onclick="setFormMode('connect')">
                    <i class="fab fa-google-drive"></i> Connect with Google Drive
                </button>
                <button type="submit" id="btn-connect-dropbox" class="oauth-btn dropbox" style="display: none;" onclick="setFormMode('connect')">
                    <i class="fab fa-dropbox"></i> Connect with Dropbox
                </button>
                <button type="submit" id="btn-save-generic" class="premium-btn justify-content-center" style="height: 44px;" onclick="setFormMode('save')">
                    <i class="fas fa-circle-check"></i> <span id="generic-btn-label">Map &amp; Connect Drive</span>
                </button>
                <button type="submit" id="btn-save-only" class="secondary-btn" style="display: none;" onclick="setFormMode('save')">
                    <i class="fas fa-save"></i> Save Without Connecting
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let formMode = 'save';

function setFormMode(mode) {
    formMode = mode;
}

function selectDriveType(value) {
    const sel = document.getElementById('drive-type-selector');
    sel.value = value;
    toggleFormFields(value);
}

function toggleFormFields(value) {
    const types = ['network_map', 'ftp', 'sftp', 'google_drive', 'dropbox'];
    types.forEach(function (t) {
        const el = document.getElementById('fields-' + t);
        if (!el) return;
        const active = (t === value);
        el.classList.toggle('active', active);
        el.style.display = active ? 'block' : 'none';
        el.querySelectorAll('input, select, textarea').forEach(function (inp) {
            inp.disabled = !active;
        });
    });

    document.querySelectorAll('.type-quick-btn').forEach(function (btn) {
        btn.classList.toggle('active', btn.dataset.type === value);
    });

    const isGoogle = value === 'google_drive';
    const isDropbox = value === 'dropbox';
    const isOAuth = isGoogle || isDropbox;

    document.getElementById('btn-connect-google').style.display = isGoogle ? 'inline-flex' : 'none';
    document.getElementById('btn-connect-dropbox').style.display = isDropbox ? 'inline-flex' : 'none';
    document.getElementById('btn-save-generic').style.display = isOAuth ? 'none' : 'inline-flex';
    document.getElementById('btn-save-only').style.display = isOAuth ? 'inline-flex' : 'none';

    const label = document.getElementById('generic-btn-label');
    if (value === 'ftp') label.textContent = 'Connect FTP Server';
    else if (value === 'sftp') label.textContent = 'Connect SFTP Server';
    else if (value === 'network_map') label.textContent = 'Map & Connect Drive';
    else label.textContent = 'Map & Connect Drive';
}

function copyText(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const done = function () {
        const old = btn.textContent;
        btn.textContent = 'Copied!';
        setTimeout(function () { btn.textContent = old; }, 1500);
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(input.value).then(done).catch(function () {
            input.select();
            document.execCommand('copy');
            done();
        });
    } else {
        input.select();
        document.execCommand('copy');
        done();
    }
}

function saveDriveConnection(e) {
    e.preventDefault();
    const form = e.target;
    const type = form.querySelector('[name="type"]').value;
    if (!type) {
        alert('Please select a drive type.');
        return;
    }

    if (formMode === 'connect') {
        if (type === 'google_drive') {
            const cid = form.querySelector('[name="config[client_id]"]');
            const csec = form.querySelector('[name="config[client_secret]"]');
            if (!cid.value.trim() || !csec.value.trim()) {
                alert('Please enter Google Client ID and Client Secret first.');
                return;
            }
        } else if (type === 'dropbox') {
            const key = form.querySelector('[name="config[app_key]"]');
            const secret = form.querySelector('[name="config[app_secret]"]');
            if (!key.value.trim() || !secret.value.trim()) {
                alert('Please enter Dropbox App Key and App Secret first.');
                return;
            }
        }
    }

    const formData = new FormData(form);
    formData.append('action', 'add_drive');

    fetch('../../backend/api/drive.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (!data.success) {
            alert('Failed to save drive: ' + (data.error || 'Unknown error'));
            return;
        }
        if (formMode === 'connect' && (type === 'google_drive' || type === 'dropbox')) {
            window.location.href = '../../backend/api/drive.php?action=oauth_start&id=' + encodeURIComponent(data.id);
        } else {
            alert('Drive connection saved successfully!');
            window.location.href = 'list_drive.php';
        }
    })
    .catch(function () {
        alert('An error occurred while saving the drive connection.');
    });
}

toggleFormFields(document.getElementById('drive-type-selector').value);
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
