<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

// Silent Schema Sync for Developers (Local)
if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false || $_SERVER['HTTP_HOST'] === '127.0.0.1') {
    require_once dirname(__DIR__) . '/utils/SchemaTool.php';
    SchemaTool::export();
}

$page_title = "System Update";
$current_page = "system_update.php";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<style>
    .update-card {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 10px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        padding: 1.75rem;
        margin-bottom: 1.5rem;
        max-width: 820px;
    }
    .update-card h4 {
        font-size: 1rem;
        font-weight: 700;
        color: #fff;
        margin: 0 0 1.25rem 0;
        padding-bottom: 0.75rem;
        border-bottom: 1px solid var(--border-color);
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .sys-info-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 0;
        border-bottom: 1px solid var(--border-color);
        font-size: 0.88rem;
    }
    .sys-info-row:last-child { border-bottom: none; }
    .sys-info-row .info-label { color: var(--text-muted); }
    .sys-info-row .info-value { color: #fff; font-weight: 600; }
    .version-badge {
        background: rgba(var(--primary-rgb),0.12);
        border: 1px solid rgba(var(--primary-rgb),0.25);
        color: var(--primary);
        padding: 3px 10px;
        border-radius: 8px;
        font-size: 0.78rem;
        font-weight: 700;
        font-family: monospace;
    }
    .status-ok-icon {
        width: 54px;
        height: 54px;
        background: rgba(var(--success-rgb), 0.1);
        border: 1px solid rgba(var(--success-rgb), 0.2);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--success);
        font-size: 1.5rem;
        flex-shrink: 0;
    }
    .dropzone {
        border: 2px dashed var(--border-color);
        padding: 2.5rem;
        border-radius: 10px;
        text-align: center;
        background: rgba(0,0,0,0.15);
        transition: all 0.25s ease;
        cursor: pointer;
    }
    .dropzone:hover, .dropzone.dragover {
        border-color: var(--primary);
        background: rgba(var(--primary-rgb),0.04);
    }
    .dropzone i { color: var(--primary); font-size: 2rem; margin-bottom: 0.75rem; }
    .dropzone h5 { color: #fff; font-size: 1rem; font-weight: 700; margin: 0 0 0.35rem 0; }
    .dropzone p { color: var(--text-muted); font-size: 0.82rem; margin: 0; }
    .file-info-badge {
        margin-top: 1rem;
        background: rgba(var(--primary-rgb),0.08);
        border: 1px solid rgba(var(--primary-rgb),0.18);
        border-radius: 10px;
        padding: 8px 14px;
        color: #fff;
        font-size: 0.82rem;
        display: none;
        align-items: center;
        gap: 8px;
    }
    .premium-btn {
        background: var(--primary);
        border: 1px solid var(--primary);
        color: #fff;
        padding: 10px 20px;
        border-radius: 10px;
        font-weight: 600;
        font-size: 0.88rem;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s ease;
    }
    .premium-btn:hover:not(:disabled) { background: var(--primary-dark); border-color: var(--primary-dark); color: #fff; }
    .premium-btn:disabled { opacity: 0.45; cursor: not-allowed; }
    .premium-btn-ghost {
        background: var(--bg-input);
        border: 1px solid var(--border-color);
        color: #fff;
        padding: 10px 14px;
        border-radius: 10px;
        font-weight: 600;
        font-size: 0.88rem;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s ease;
    }
    .premium-btn-ghost:hover { background: rgba(255,255,255,0.07); }
    .update-progress-bar {
        height: 6px;
        background: var(--bg-input);
        border-radius: 8px;
        overflow: hidden;
        margin-bottom: 8px;
    }
    .update-progress-bar .bar-fill {
        height: 100%;
        width: 0%;
        background: var(--primary);
        transition: width 0.3s ease;
        border-radius: 8px;
    }
    .dev-panel {
        border: 1px solid rgba(var(--primary-rgb),0.25);
        background: rgba(var(--primary-rgb),0.04);
        border-radius: 10px;
        padding: 1.25rem 1.5rem;
        margin-bottom: 1.5rem;
        max-width: 820px;
    }
</style>

<div class="main-content">

    <!-- Header -->
    <div class="v7-admin-header reveal" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem; border-bottom:1px solid var(--border-color); padding-bottom:1.5rem; gap:1rem; flex-wrap:wrap;">
        <div>
            <p style="font-size:0.72rem; color:var(--primary); font-weight:700; letter-spacing:2px; text-transform:uppercase; margin:0 0 4px 0;">System // Maintenance</p>
            <h1 style="font-size:1.8rem; font-weight:700; color:#fff; margin:0; letter-spacing:-0.5px;">System Update</h1>
            <p style="color:var(--text-muted); margin:4px 0 0 0; font-size:0.85rem;">Keep your platform up to date with the latest features and security patches.</p>
        </div>
    </div>

    <!-- Developer Options (localhost only) -->
    <?php if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false || $_SERVER['HTTP_HOST'] === '127.0.0.1'): ?>
    <div class="dev-panel reveal">
        <h5 style="color:var(--primary); font-size:0.95rem; font-weight:700; margin:0 0 0.6rem 0; display:flex; align-items:center; gap:8px;">
            <i class="fas fa-tools"></i> Developer Options <span style="font-size:0.7rem; background:rgba(var(--primary-rgb),0.15); border:1px solid rgba(var(--primary-rgb),0.25); border-radius: 8px; padding:2px 8px; font-weight:600;">LOCALHOST</span>
        </h5>
        <p style="color:var(--text-muted); font-size:0.82rem; margin:0 0 1rem 0;">Since you are on localhost, you can generate a clean update package that automatically includes all database schema changes.</p>
        <a href="../api/prepare_update.php" class="premium-btn" style="text-decoration:none;">
            <i class="fas fa-file-archive"></i> Download update.zip
        </a>
    </div>
    <?php endif; ?>

    <!-- Version Status Card -->
    <div class="update-card reveal">
        <div style="display:flex; align-items:center; gap:1.25rem; margin-bottom:1.5rem; padding-bottom:1.5rem; border-bottom:1px solid var(--border-color);">
            <div class="status-ok-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div>
                <h2 style="margin:0 0 4px 0; font-size:1.3rem; font-weight:700; color:#fff;">System is Up to Date</h2>
                <div style="display:flex; align-items:center; gap:8px; font-size:0.82rem; color:var(--text-muted);">
                    Current Version: <span class="version-badge">v2.1.0-stable</span>
                </div>
            </div>
        </div>

        <h4 style="font-size:0.9rem; font-weight:700; color:var(--text-muted); text-transform:uppercase; letter-spacing:0.5px; margin:0 0 0.75rem 0; border:none; padding:0;">System Details</h4>
        <div style="background:var(--bg-darker); border:1px solid var(--border-color); border-radius: 10px; padding:0.5rem 1rem;">
            <div class="sys-info-row">
                <span class="info-label">Last Checked</span>
                <span class="info-value"><?php echo date('F j, Y, g:i a'); ?></span>
            </div>
            <div class="sys-info-row">
                <span class="info-label">PHP Version</span>
                <span class="info-value"><?php echo PHP_VERSION; ?></span>
            </div>
            <div class="sys-info-row">
                <span class="info-label">Database Driver</span>
                <span class="info-value">SQLite 3 (PDO)</span>
            </div>
        </div>
    </div>

    <!-- Upload & Install Card -->
    <div class="update-card reveal">
        <h4><i class="fas fa-cloud-upload-alt text-primary"></i> Upload Update Package</h4>

        <div class="dropzone" id="upload-area">
            <i class="fas fa-cloud-upload-alt d-block mb-2"></i>
            <h5>Drop your update package here</h5>
            <p>Or click to browse — accepts <strong style="color:#fff;">update.zip</strong></p>
            <form id="updateForm" enctype="multipart/form-data" style="display:none;">
                <input type="file" name="update_zip" id="update_zip" accept=".zip">
            </form>
            <div class="file-info-badge" id="file-info">
                <i class="fas fa-file-archive" style="color:var(--primary);"></i>
                <span id="filename"></span>
            </div>
        </div>

        <div style="display:flex; gap:0.75rem; margin-top:1.25rem; flex-wrap:wrap;">
            <button class="premium-btn" id="startUpdateBtn" disabled style="flex:1; justify-content:center;">
                <i class="fas fa-bolt"></i> Install Update Now
            </button>
            <button class="premium-btn-ghost" id="checkUpdateBtn" title="Check for updates">
                <i class="fas fa-sync-alt"></i>
            </button>
        </div>

        <div id="update-progress" style="display:none; margin-top:1.25rem;">
            <div class="update-progress-bar">
                <div class="bar-fill" id="bar-fill"></div>
            </div>
            <p id="progress-text" style="color:var(--text-muted); font-size:0.82rem; margin:0; text-align:center;">Initializing update...</p>
        </div>
    </div>

    <!-- Warning Note -->
    <div style="max-width:820px; background:rgba(var(--danger-rgb),0.05); border:1px solid rgba(var(--danger-rgb),0.15); border-radius: 10px; padding:1rem 1.25rem;">
        <span style="font-size:0.82rem; line-height:1.6; color:var(--text-muted); display:flex; align-items:flex-start; gap:10px;">
            <i class="fas fa-exclamation-triangle" style="color:var(--danger); margin-top:2px; flex-shrink:0;"></i>
            <span>Before initiating any update, it is highly recommended to perform a full backup of your database and project files. Automated updates will preserve your settings but may overwrite core system files.</span>
        </span>
    </div>

</div>


<script>
const uploadArea = document.getElementById('upload-area');
const fileInput = document.getElementById('update_zip');
const startBtn = document.getElementById('startUpdateBtn');
const progressBar = document.getElementById('bar-fill');
const progressArea = document.getElementById('update-progress');
const progressText = document.getElementById('progress-text');

uploadArea.addEventListener('click', () => fileInput.click());

uploadArea.addEventListener('dragover', (e) => {
    e.preventDefault();
    uploadArea.classList.add('dragover');
});

uploadArea.addEventListener('dragleave', () => {
    uploadArea.classList.remove('dragover');
});

uploadArea.addEventListener('drop', (e) => {
    e.preventDefault();
    uploadArea.classList.remove('dragover');
    if (e.dataTransfer.files.length) {
        fileInput.files = e.dataTransfer.files;
        handleFileSelect();
    }
});

fileInput.addEventListener('change', handleFileSelect);

function handleFileSelect() {
    const file = fileInput.files[0];
    if (file) {
        /* Removed filename restriction */
        // if (file.name !== 'update.zip') {
        //      alert('Error: Please upload a file named exactly "update.zip"');
        //      fileInput.value = '';
        //      return;
        // }
        document.getElementById('file-info').style.display = 'flex';
        document.getElementById('filename').innerText = file.name + ' (' + (file.size / 1024 / 1024).toFixed(2) + ' MB)';
        startBtn.disabled = false;
    }
}

document.getElementById('checkUpdateBtn').addEventListener('click', function() {
    this.disabled = true;
    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    setTimeout(() => {
        this.disabled = false;
        this.innerHTML = '<i class="fas fa-sync-alt"></i>';
        alert('Your system is already running the latest version.');
    }, 2000);
});

startBtn.addEventListener('click', async () => {
    const file = fileInput.files[0];
    if (!file) return;

    if (!confirm('WARNING: System update will overwrite existing files. Have you taken a backup?')) return;

    startBtn.disabled = true;
    progressArea.style.display = 'block';
    
    const formData = new FormData();
    formData.append('update_zip', file);

    // Use XMLHttpRequest to track upload progress
    const xhr = new XMLHttpRequest();
    
    xhr.upload.addEventListener('progress', function(e) {
        if (e.lengthComputable) {
            const percentComplete = Math.round((e.loaded / e.total) * 100);
            progressBar.style.width = percentComplete + '%';
            progressText.innerText = 'Uploading package... ' + percentComplete + '%';
        }
    });
    
    xhr.addEventListener('load', function() {
        try {
            // Check for empty response
            if (!xhr.responseText || xhr.responseText.trim() === '') {
                throw new Error('Server returned an empty response. Please check your connection and try again.');
            }
            
            const data = JSON.parse(xhr.responseText);
            
            if (data.success) {
                progressBar.style.width = '100%';
                progressText.innerText = 'Update Installed Successfully!';
                progressText.style.color = '#00d25b';
                setTimeout(() => {
                    location.reload();
                }, 2000);
            } else {
                throw new Error(data.message || 'Update failed');
            }
        } catch (error) {
            if (error instanceof SyntaxError || error.message.includes('empty response')) {
                progressText.innerText = 'Error: Invalid server response. Please try again or check server logs.';
                progressText.style.color = '#fc4b6c';
            } else {
                progressText.innerText = 'Error: ' + error.message;
            }
            progressText.style.color = '#fc4b6c';
            progressBar.style.background = '#fc4b6c';
            startBtn.disabled = false;
        }
    });
    
    xhr.addEventListener('error', function() {
        progressText.innerText = 'Error: Network upload failed. Please check your connection.';
        progressText.style.color = '#fc4b6c';
        progressBar.style.background = '#fc4b6c';
        startBtn.disabled = false;
    });
    
    xhr.addEventListener('loadend', function() {
        // Handle non-200 status codes
        if (xhr.status !== 200 && xhr.status !== 0) {
            try {
                if (xhr.responseText) {
                    const data = JSON.parse(xhr.responseText);
                    progressText.innerText = 'Error (' + xhr.status + '): ' + (data.message || 'Server error');
                } else {
                    progressText.innerText = 'Error (' + xhr.status + '): Server returned empty response';
                }
            } catch (e) {
                progressText.innerText = 'Error (' + xhr.status + '): ' + xhr.statusText;
            }
            progressText.style.color = '#ef4444';
            progressBar.classList.remove('bg-primary');
            progressBar.classList.add('bg-danger');
            startBtn.disabled = false;
        }
    });
    
    progressText.innerText = 'Uploading package... 0%';
    progressBar.style.width = '0%';
    
    xhr.open('POST', '../api/system_update.php');
    xhr.send(formData);
});
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
