<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

$page_title = "Manage Drive";
$current_page = "manage_drive.php";

$db = new Database();
$conn = $db->getConnection();

// Fetch all configured drives
$stmt = $conn->query("SELECT * FROM configured_drives ORDER BY id DESC");
$drives = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Plyr Player CSS & JS -->
<link rel="stylesheet" href="https://cdn.plyr.io/3.7.8/plyr.css" />
<script src="https://cdn.plyr.io/3.7.8/plyr.polyfilled.js"></script>

<div class="main-content">
    <style>
        .explorer-grid {
            display: none;
            grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
            gap: 1.25rem;
        }
        @keyframes disc-spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .spin-animation {
            animation: disc-spin 12s linear infinite;
        }
        @keyframes fadeOutSkip {
            0% { opacity: 1; transform: translate(-50%, -50%) scale(1); }
            100% { opacity: 0; transform: translate(-50%, -50%) scale(1.3); }
        }
        @media (min-width: 992px) {
            .explorer-grid {
                grid-template-columns: repeat(6, 1fr) !important;
            }
        }
        .switch input:checked + .slider {
            background-color: var(--primary) !important;
        }
        .switch .slider:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        .switch input:checked + .slider:before {
            transform: translateX(22px);
        }
        
        /* Table overrides inside manage_drive.php */
        .data-table-container {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .data-table table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table th {
            background: var(--bg-darker) !important;
            padding: 12px 15px !important;
            color: var(--text-muted) !important;
            font-size: 0.72rem !important;
            text-transform: uppercase !important;
            letter-spacing: 0.5px !important;
            font-weight: 700 !important;
            border-bottom: 1px solid var(--border-color) !important;
        }
        .data-table tr {
            background: transparent !important;
            transition: all 0.2s ease;
            border-bottom: 1px solid var(--border-color) !important;
        }
        .data-table tr:hover td {
            background: rgba(0,0,0,0.15) !important;
        }
        .data-table td {
            padding: 12px 15px !important;
            vertical-align: middle !important;
            color: var(--text-primary) !important;
            font-size: 0.88rem !important;
        }
        
        .admin-card {
            background: var(--bg-card) !important;
            border: 1px solid var(--border-color) !important;
            border-radius: 10px !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3) !important;
        }
        
        .premium-btn {
            background: var(--primary) !important;
            border: 1px solid var(--primary) !important;
            color: #fff !important;
            padding: 8px 16px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.78rem;
            cursor: pointer;
            height: 34px;
        }
        .premium-btn:hover {
            background: var(--primary-dark) !important;
            border-color: var(--primary-dark) !important;
            transform: translateY(-2px);
        }
        .premium-btn-secondary {
            background: var(--bg-input) !important;
            border: 1px solid var(--border-color) !important;
            color: var(--text-primary) !important;
            padding: 8px 16px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.78rem;
            cursor: pointer;
            height: 34px;
        }
        .premium-btn-secondary:hover {
            background: rgba(255,255,255,0.05) !important;
            transform: translateY(-2px);
        }
        .view-btn {
            background: transparent;
            border: none;
            color: var(--text-muted);
            padding: 5px 8px;
            font-size: 0.75rem;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.2s;
            height: 26px;
            width: 30px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            outline: none;
        }
        .view-btn.active {
            background: var(--primary) !important;
            color: #fff !important;
        }
    </style>


    <!-- Main Workspace -->
    <div style="min-width: 0;">
        <div class="admin-card" style="padding: 1.5rem; min-height: 450px; display: flex; flex-direction: column;">
            <!-- Toolbar -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 15px; padding-bottom: 1rem; border-bottom: 1px solid var(--border-color);">
                <div style="display: flex; align-items: center; gap: 12px; font-size: 0.9rem;">
                    <div style="display: flex; align-items: center; gap: 8px; font-size: 0.9rem;" id="breadcrumb-container">
                        <span style="color: var(--text-muted);"><i class="fas fa-folder-open"></i> Select a drive...</span>
                    </div>
                </div>
                
                <div id="explorer-actions" style="display: none; gap: 8px; align-items: center;">
                    <!-- Mode Toggle (Manager vs Player) -->
                    <div style="display: inline-flex; background: var(--bg-darker); border: 1px solid var(--border-color); border-radius: 10px; padding: 2px; margin-right: 8px; height: 34px; align-items: center; box-sizing: border-box;">
                        <button onclick="setAppMode('manager')" id="btn-mode-manager" class="view-btn" style="width: auto; padding: 0 12px; gap: 6px; font-weight: 600;" title="File Manager Mode">
                            <i class="fas fa-folder"></i> Manager
                        </button>
                        <button onclick="setAppMode('player')" id="btn-mode-player" class="view-btn" style="width: auto; padding: 0 12px; gap: 6px; font-weight: 600;" title="Player Mode">
                            <i class="fas fa-play"></i> Player
                        </button>
                    </div>

                    <!-- View Toggle buttons -->
                    <div id="view-toggle-wrapper" style="display: inline-flex; background: var(--bg-darker); border: 1px solid var(--border-color); border-radius: 10px; padding: 2px; margin-right: 8px; height: 34px; align-items: center; box-sizing: border-box;">
                        <button onclick="setViewMode('list')" id="btn-view-list" class="view-btn">
                            <i class="fas fa-list"></i>
                        </button>
                        <button onclick="setViewMode('grid')" id="btn-view-grid" class="view-btn">
                            <i class="fas fa-th-large"></i>
                        </button>
                    </div>
                    <button onclick="syncDrive()" class="premium-btn-secondary" id="btn-sync-drive" style="color: var(--primary-light); border-color: rgba(96,165,250,0.2);">
                        <i class="fas fa-sync" id="sync-icon"></i> Sync Files
                    </button>
                    <button onclick="openNewFolderModal()" class="premium-btn">
                        <i class="fas fa-folder-plus"></i> New Folder
                    </button>
                </div>
            </div>

            <!-- Files Explorer Table -->
            <div style="flex: 1; display: flex; flex-direction: column;" id="explorer-main">
                <div id="explorer-placeholder" style="flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; color: var(--text-muted); padding: 50px 0;">
                    <i class="fas fa-hard-drive fa-4x mb-3 opacity-20" style="color: var(--text-muted);"></i>
                    <p style="font-size: 0.95rem; margin: 0;">Select a mapped drive from the left sidebar to browse files.</p>
                </div>
                
                <div id="explorer-table-wrapper" style="display: none;" class="data-table-container">
                    <div class="data-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Size</th>
                                    <th>Last Modified</th>
                                    <th style="width: 80px; text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody id="files-list">
                                <!-- Loaded dynamically via AJAX -->
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div id="explorer-grid-wrapper" style="display: none;" class="explorer-grid">
                    <!-- Loaded dynamically via AJAX -->
                </div>

                <!-- Player Mode Folders Grid -->
                <div id="explorer-player-folders-wrapper" style="display: none; margin-bottom: 1.5rem;" class="explorer-grid">
                    <!-- Folders rendered here -->
                </div>

                <!-- TikTok Feed Wrapper -->
                <div id="explorer-tiktok-wrapper" style="display: none; justify-content: center; background: #000; border-radius: 12px; overflow: hidden; height: 650px; max-height: 80vh; width: 100%; border: 1px solid var(--border-color); box-shadow: 0 20px 40px rgba(0,0,0,0.8); position: relative;">
                    <div id="tiktok-feed" style="height: 100%; width: 100%; overflow-y: scroll; scroll-snap-type: y mandatory; -webkit-overflow-scrolling: touch; scrollbar-width: none;">
                        <!-- Dynamic slides -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Create New Folder -->
<div class="modal-overlay" id="newFolderModal" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 1000; display: none; align-items: center; justify-content: center; backdrop-filter: blur(10px);">
    <div class="modal-content admin-card" style="width: 400px !important; max-width: 90% !important; padding: 1.5rem; border-radius: 10px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
            <h3 style="font-size: 1.1rem; font-weight: 700; color: #fff; margin: 0;">Create New Folder</h3>
            <button onclick="closeNewFolderModal()" style="background: transparent; border: none; color: var(--text-muted); font-size: 1.1rem; cursor: pointer;"><i class="fas fa-times"></i></button>
        </div>
        <form onsubmit="createNewFolder(event)">
            <div class="form-group mb-3">
                <label style="display: block; font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); margin-bottom: 6px;">Folder Name</label>
                <input type="text" id="new-folder-name-input" class="form-control master-input" placeholder="e.g. backup_files" required style="width: 100% !important; background: var(--bg-input) !important; color: var(--text-primary) !important; border: 1px solid var(--border-color) !important; padding: 0.6rem 1rem !important; border-radius: 10px !important; outline: none !important;">
            </div>
            <button type="submit" class="premium-btn w-100 justify-content-center" style="height: 42px; margin-top: 1rem;">
                Create Folder
            </button>
        </form>
    </div>
</div>
<!-- Modal: Share Link Settings -->
<div class="modal-overlay" id="shareModal" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 1000; display: none; align-items: center; justify-content: center; backdrop-filter: blur(10px);">
    <div class="modal-content admin-card" style="width: 480px !important; max-width: 90% !important; padding: 1.75rem; position: relative; border-radius: 10px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
            <h3 style="font-size: 1.1rem; font-weight: 700; color: #fff; margin: 0;"><i class="fas fa-share-nodes text-primary me-2"></i>Share Link Settings</h3>
            <button onclick="closeShareModal()" style="background: transparent; border: none; color: var(--text-muted); font-size: 1.1rem; cursor: pointer;"><i class="fas fa-times"></i></button>
        </div>
        
        <div style="margin-bottom: 15px;">
            <p id="share-item-name" style="font-size: 0.85rem; color: #fff; font-weight: 600; background: var(--bg-input); border: 1px solid var(--border-color); padding: 8px 12px; border-radius: 10px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin: 0;"></p>
        </div>

        <div style="background: var(--bg-darker); border: 1px solid var(--border-color); border-radius: 10px; padding: 15px; margin-bottom: 15px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                <span style="font-size: 0.88rem; font-weight: 600; color: #fff;">Enable Public Link</span>
                <label class="switch" style="position: relative; display: inline-block; width: 44px; height: 22px;">
                    <input type="checkbox" id="share-toggle" onchange="toggleShareState(this.checked)" style="opacity: 0; width: 0; height: 0;">
                    <span class="slider round" style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: var(--bg-input); border: 1px solid var(--border-color); transition: .4s; border-radius: 22px;"></span>
                </label>
            </div>
            
            <div id="share-settings-area" style="display: none; border-top: 1px solid var(--border-color); padding-top: 12px; margin-top: 12px;">
                <div class="form-group mb-3">
                    <label style="display: block; font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); margin-bottom: 6px;">Access Type</label>
                    <select id="share-type" class="master-input" onchange="togglePasscodeField(this.value)">
                        <option value="public">Anyone with link</option>
                        <option value="password">Password protected</option>
                    </select>
                </div>
                
                <div class="form-group mb-3" id="share-passcode-group" style="display: none;">
                    <label style="display: block; font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); margin-bottom: 6px;">Set Password</label>
                    <input type="text" id="share-passcode" class="master-input" placeholder="Enter share passcode">
                </div>

                <div class="form-group mb-3">
                    <button onclick="saveShareSettings()" class="premium-btn w-100 justify-content-center" style="height: 42px; margin-top: 0.5rem;">
                        Save & Generate Link
                    </button>
                </div>
            </div>
        </div>

        <div id="share-link-display" style="display: none;">
            <label style="display: block; font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); margin-bottom: 6px;">Share Link</label>
            <div style="display: flex; gap: 8px;">
                <input type="text" id="share-url-input" class="master-input" readonly style="flex: 1; color: var(--success); border-color: rgba(var(--success-rgb),0.3); font-size: 0.82rem;">
                <button onclick="copyShareUrl()" class="premium-btn" style="padding: 0 15px; height: 38px;">
                    <i class="far fa-copy"></i>
                </button>
            </div>
        </div>
    </div>
</div>

</div>

<!-- Modal: Inline Player/Viewer -->
<div class="modal-overlay" id="inlinePlayerModal" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(10,10,12,0.95); z-index: 2000; display: none; align-items: center; justify-content: center; backdrop-filter: blur(15px);">
    <div style="width: 90%; max-width: 1000px; height: 80vh; display: flex; flex-direction: column; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 12px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5); overflow: hidden; position: relative;">
        <!-- Modal Header -->
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 20px; background: #15181f; border-bottom: 1px solid var(--border-color);">
            <div style="min-width: 0; flex: 1;">
                <h3 id="inline-player-title" style="font-size: 0.95rem; font-weight: 700; color: #fff; margin: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">File Preview</h3>
                <p id="inline-player-meta" style="font-size: 0.72rem; color: var(--text-muted); margin: 4px 0 0 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"></p>
            </div>
            <div style="display: flex; align-items: center; gap: 10px; margin-left: 15px;">
                <button id="inline-player-prev" onclick="navigateInlineSibling(-1)" class="view-btn" style="width: auto; padding: 0 10px; height: 30px; background: var(--bg-input); border: 1px solid var(--border-color); color: #fff;" title="Previous File">
                    <i class="fas fa-chevron-left"></i> Prev
                </button>
                <button id="inline-player-next" onclick="navigateInlineSibling(1)" class="view-btn" style="width: auto; padding: 0 10px; height: 30px; background: var(--bg-input); border: 1px solid var(--border-color); color: #fff;" title="Next File">
                    Next <i class="fas fa-chevron-right"></i>
                </button>
                <a id="inline-player-download" href="#" class="premium-btn" style="height: 30px; font-size: 0.75rem; padding: 0 12px; display: inline-flex; align-items: center; gap: 5px; text-decoration: none;">
                    <i class="fas fa-download"></i> Download
                </a>
                <button onclick="closeInlinePlayer()" style="background: transparent; border: none; color: var(--text-muted); font-size: 1.25rem; cursor: pointer; padding: 5px; display: flex; align-items: center; justify-content: center;"><i class="fas fa-times"></i></button>
            </div>
        </div>
        
        <!-- Modal Content Area -->
        <div id="inline-player-content" style="flex: 1; display: flex; align-items: center; justify-content: center; background: var(--bg-dark); overflow: auto; position: relative;">
            <!-- Content loaded dynamically based on type -->
        </div>
    </div>
</div>

</div>

<script>
let currentDriveId = null;
let currentDriveName = '';
let currentPath = '/';
let currentFiles = [];
let currentDriveType = '';
const allDrives = <?php echo json_encode($drives); ?>;

let appMode = localStorage.getItem('explorer_app_mode') || 'manager';
let inlinePlayerInstance = null;
let currentInlinePath = '';
let tiktokObserver = null;
let isTiktokMuted = true;
let isTiktokLoopEnabled = false;
let currentTiktokSpeed = 1.0;

function setAppMode(mode) {
    appMode = mode;
    localStorage.setItem('explorer_app_mode', mode);
    updateAppModeButtons();
    
    // Hide or show view list/grid toggle wrapper
    const viewToggle = document.getElementById('view-toggle-wrapper');
    if (viewToggle) {
        viewToggle.style.display = (mode === 'manager') ? 'inline-flex' : 'none';
    }
    
    loadFiles();
}

function updateAppModeButtons() {
    document.querySelectorAll('[id^="btn-mode-"]').forEach(btn => {
        btn.classList.remove('active');
    });
    const activeBtn = document.getElementById(`btn-mode-${appMode}`);
    if (activeBtn) {
        activeBtn.classList.add('active');
    }
    
    // Sync view toggle wrapper visibility on change and page load
    const viewToggle = document.getElementById('view-toggle-wrapper');
    if (viewToggle) {
        viewToggle.style.display = (appMode === 'manager') ? 'inline-flex' : 'none';
    }
}

function getPreviewableSiblings() {
    return currentFiles.filter(f => !f.is_dir);
}

let pendingScrollToPath = null;

function openFile(path, name) {
    if (appMode === 'manager') {
        pendingScrollToPath = path;
        setAppMode('player');
    } else {
        scrollToTiktokSlide(path);
    }
}

function scrollToTiktokSlide(path) {
    const slide = document.querySelector(`.tiktok-slide[data-path="${CSS.escape(path)}"]`);
    if (slide) {
        slide.scrollIntoView({ behavior: 'auto', block: 'start' });
    }
}

function initTiktokFeedObserver() {
    if (tiktokObserver) {
        tiktokObserver.disconnect();
    }
    
    tiktokObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            const video = entry.target.querySelector('.tiktok-video');
            const audio = entry.target.querySelector('.tiktok-audio');
            const disc = entry.target.querySelector('.music-disc');
            
            if (entry.isIntersecting) {
                if (video) {
                    if (!video.src) {
                        video.src = video.dataset.src;
                        video.load();
                    }
                    video.muted = isTiktokMuted;
                    video.loop = isTiktokLoopEnabled;
                    video.playbackRate = currentTiktokSpeed;
                    video.play().catch(e => console.log('Autoplay blocked:', e));
                    
                    video.onvolumechange = () => {
                        isTiktokMuted = video.muted;
                    };
                    
                    video.onended = () => {
                        if (!video.loop) {
                            const currentSlide = video.closest('.tiktok-slide');
                            const nextSlide = currentSlide.nextElementSibling;
                            if (nextSlide) {
                                nextSlide.scrollIntoView({ behavior: 'smooth' });
                            }
                        }
                    };
                }
                if (audio) {
                    if (!audio.src) {
                        audio.src = audio.dataset.src;
                        audio.load();
                    }
                    audio.play().catch(e => console.log('Autoplay blocked:', e));
                    if (disc) disc.classList.add('spin-animation');
                }
            } else {
                if (video) {
                    video.pause();
                    video.removeAttribute('src');
                    video.load();
                }
                if (audio) {
                    audio.pause();
                    audio.removeAttribute('src');
                    audio.load();
                    if (disc) disc.classList.remove('spin-animation');
                }
            }
        });
    }, {
        root: document.getElementById('tiktok-feed'),
        threshold: 0.6
    });
    
    document.querySelectorAll('.tiktok-slide').forEach(slide => {
        tiktokObserver.observe(slide);
    });
}

function changeTiktokSpeed(selectEl) {
    currentTiktokSpeed = parseFloat(selectEl.value);
    document.querySelectorAll('.tiktok-video').forEach(video => {
        video.playbackRate = currentTiktokSpeed;
    });
    document.querySelectorAll('.tiktok-slide select').forEach(select => {
        select.value = currentTiktokSpeed;
    });
}

function toggleTiktokLoop(btn) {
    isTiktokLoopEnabled = !isTiktokLoopEnabled;
    document.querySelectorAll('.tiktok-video').forEach(video => {
        video.loop = isTiktokLoopEnabled;
    });
    document.querySelectorAll('.tiktok-slide button[onclick="toggleTiktokLoop(this)"]').forEach(loopBtn => {
        if (isTiktokLoopEnabled) {
            loopBtn.style.color = '#10b981';
            loopBtn.title = "Looping Enabled";
        } else {
            loopBtn.style.color = '#6c7293';
            loopBtn.title = "Looping Disabled";
        }
    });
}

function toggleTiktokPiP(btn) {
    const slide = btn.closest('.tiktok-slide');
    const video = slide.querySelector('.tiktok-video');
    if (video) {
        if (document.pictureInPictureElement) {
            document.exitPictureInPicture();
        } else {
            video.requestPictureInPicture().catch(err => {
                console.error("Failed to enter Picture-in-Picture mode", err);
            });
        }
    }
}

function scrollTiktokFeed(direction) {
    const feed = document.getElementById('tiktok-feed');
    if (feed) {
        const slideHeight = feed.clientHeight;
        feed.scrollBy({
            top: direction * slideHeight,
            behavior: 'smooth'
        });
    }
}





function openInlinePlayer(path, name) {
    currentInlinePath = path;
    const siblings = getPreviewableSiblings();
    const index = siblings.findIndex(f => f.path === path);
    
    document.getElementById('inline-player-title').innerText = name;
    document.getElementById('inline-player-meta').innerText = `Path: ${path}`;
    
    const streamUrl = `../../backend/api/drive.php?action=download_file&id=${currentDriveId}&path=${encodeURIComponent(path)}`;
    document.getElementById('inline-player-download').href = streamUrl + '&download=1';
    
    const prevBtn = document.getElementById('inline-player-prev');
    const nextBtn = document.getElementById('inline-player-next');
    
    if (index <= 0) {
        prevBtn.disabled = true;
        prevBtn.style.opacity = '0.3';
        prevBtn.style.cursor = 'not-allowed';
    } else {
        prevBtn.disabled = false;
        prevBtn.style.opacity = '1';
        prevBtn.style.cursor = 'pointer';
    }
    
    if (index === -1 || index >= siblings.length - 1) {
        nextBtn.disabled = true;
        nextBtn.style.opacity = '0.3';
        nextBtn.style.cursor = 'not-allowed';
    } else {
        nextBtn.disabled = false;
        nextBtn.style.opacity = '1';
        nextBtn.style.cursor = 'pointer';
    }
    
    const ext = name.split('.').pop().toLowerCase();
    const video_exts = ['mp4', 'webm', 'ogg', 'mkv', 'mov'];
    const audio_exts = ['mp3', 'wav', 'ogg', 'aac', 'm4a', 'flac'];
    const image_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'];
    const pdf_exts = ['pdf'];
    const text_exts = ['txt', 'log', 'json', 'js', 'css', 'html', 'php', 'py', 'sh', 'sql', 'xml', 'md'];
    
    let type = 'download';
    if (video_exts.includes(ext)) type = 'video';
    else if (audio_exts.includes(ext)) type = 'audio';
    else if (image_exts.includes(ext)) type = 'image';
    else if (pdf_exts.includes(ext)) type = 'pdf';
    else if (text_exts.includes(ext)) type = 'text';
    
    const contentArea = document.getElementById('inline-player-content');
    contentArea.innerHTML = '';
    
    if (inlinePlayerInstance) {
        try {
            inlinePlayerInstance.destroy();
        } catch(e) {}
        inlinePlayerInstance = null;
    }
    
    if (type === 'video') {
        contentArea.innerHTML = `
            <div style="width: 100%; height: 100%; display: flex; justify-content: center; align-items: center;">
                <video id="inline-plyr-player" class="js-player" playsinline controls autoplay style="width: 100%; height: 100%; max-height: 80vh;">
                    <source src="${streamUrl}" type="video/${(ext === 'mkv' || ext === 'mov') ? 'mp4' : ext}">
                </video>
            </div>
        `;
        setTimeout(() => {
            inlinePlayerInstance = new Plyr('#inline-plyr-player', {
                controls: ['play-large', 'play', 'progress', 'current-time', 'duration', 'mute', 'volume', 'settings', 'pip', 'fullscreen'],
                tooltips: { controls: true, seek: true }
            });
        }, 50);
        
    } else if (type === 'audio') {
        contentArea.innerHTML = `
            <div class="audio-wrapper" style="margin: auto; width: 400px; max-width: 90%; padding: 2rem; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; text-align: center; display: flex; flex-direction: column; align-items: center; box-shadow: 0 15px 35px rgba(0,0,0,0.5);">
                <div class="music-disc spin-animation" id="inline-music-disc" style="width: 100px; height: 100px; border-radius: 50%; background: radial-gradient(circle, var(--bg-input) 10%, var(--bg-card) 40%, var(--bg-darker) 100%); border: 4px solid rgba(255,255,255,0.04); display: flex; align-items: center; justify-content: center; margin-bottom: 1.5rem; position: relative;">
                    <i class="fas fa-music fa-2x" style="color: var(--primary);"></i>
                </div>
                <h3 style="font-size: 1rem; font-weight: 700; color: #fff; margin-bottom: 4px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; width: 100%;">${name}</h3>
                <p style="font-size: 0.75rem; color: var(--text-muted); margin-bottom: 1.5rem;">Audio Streaming Player</p>
                <audio id="inline-plyr-player" class="js-player" controls autoplay src="${streamUrl}"></audio>
            </div>
        `;
        setTimeout(() => {
            inlinePlayerInstance = new Plyr('#inline-plyr-player', {
                controls: ['play', 'progress', 'current-time', 'duration', 'mute', 'volume'],
                tooltips: { controls: true, seek: true }
            });
            const disc = document.getElementById('inline-music-disc');
            if (disc && inlinePlayerInstance) {
                inlinePlayerInstance.on('play', () => disc.classList.add('spin-animation'));
                inlinePlayerInstance.on('pause', () => disc.classList.remove('spin-animation'));
                inlinePlayerInstance.on('ended', () => disc.classList.remove('spin-animation'));
            }
        }, 50);
        
    } else if (type === 'image') {
        contentArea.innerHTML = `
            <div style="max-width: 95%; max-height: 95%; display: flex; justify-content: center; align-items: center; padding: 20px;">
                <img src="${streamUrl}" alt="${name}" style="max-width: 100%; max-height: 70vh; object-fit: contain; border-radius: 10px; box-shadow: 0 15px 35px rgba(0,0,0,0.5); border: 1px solid var(--border-color);">
            </div>
        `;
        
    } else if (type === 'pdf') {
        contentArea.innerHTML = `
            <div style="width: 100%; height: 100%;">
                <iframe src="${streamUrl}#toolbar=0" type="application/pdf" style="width: 100%; height: 100%; border: none;"></iframe>
            </div>
        `;
        
    } else if (type === 'text') {
        contentArea.innerHTML = `
            <div style="width: 95%; max-width: 900px; height: 90%; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; padding: 1.5rem; overflow: auto; box-shadow: 0 15px 35px rgba(0,0,0,0.5); margin: auto;">
                <pre id="inline-text-container" style="font-family: 'Consolas', 'Courier New', monospace; color: var(--text-secondary); font-size: 0.85rem; line-height: 1.6; white-space: pre-wrap; word-break: break-all; text-align: left;">Loading file contents...</pre>
            </div>
        `;
        fetch(streamUrl)
            .then(res => {
                if (!res.ok) throw new Error("Could not fetch text content.");
                return res.text();
            })
            .then(data => {
                const pre = document.getElementById('inline-text-container');
                if (pre) pre.innerText = data;
            })
            .catch(err => {
                const pre = document.getElementById('inline-text-container');
                if (pre) pre.innerText = "Error loading content: " + err.message;
            });
            
    } else {
        contentArea.innerHTML = `
            <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; padding: 3rem 2rem; width: 400px; max-width: 90%; text-align: center; box-shadow: 0 15px 35px rgba(0,0,0,0.5); margin: auto;">
                <div style="width: 70px; height: 70px; background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 10px; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem; color: var(--text-muted);">
                    <i class="fas fa-file-arrow-down fa-2.5x"></i>
                </div>
                <h3 style="font-size: 1.05rem; font-weight: 700; color: #fff; margin-bottom: 6px; word-break: break-all;">${name}</h3>
                <p style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 1.5rem;">This file type cannot be previewed directly.</p>
                <a href="${streamUrl}&download=1" class="premium-btn" style="justify-content: center; margin: 0 auto; width: fit-content; text-decoration: none;">
                    <i class="fas fa-cloud-arrow-down"></i> Download to View
                </a>
            </div>
        `;
    }
    
    document.getElementById('inlinePlayerModal').style.display = 'flex';
}

function closeInlinePlayer() {
    document.getElementById('inlinePlayerModal').style.display = 'none';
    if (inlinePlayerInstance) {
        try {
            inlinePlayerInstance.destroy();
        } catch(e) {}
        inlinePlayerInstance = null;
    }
    document.getElementById('inline-player-content').innerHTML = '';
}

function navigateInlineSibling(direction) {
    const siblings = getPreviewableSiblings();
    const index = siblings.findIndex(f => f.path === currentInlinePath);
    if (index === -1) return;
    
    const nextIdx = index + direction;
    if (nextIdx >= 0 && nextIdx < siblings.length) {
        const nextFile = siblings[nextIdx];
        openInlinePlayer(nextFile.path, nextFile.name);
    }
}

// Add global shortcut keys for inline player
document.addEventListener('keydown', (e) => {
    const modal = document.getElementById('inlinePlayerModal');
    if (modal && modal.style.display === 'flex') {
        if (e.key === 'Escape') {
            closeInlinePlayer();
        } else if (e.key === 'ArrowLeft') {
            navigateInlineSibling(-1);
        } else if (e.key === 'ArrowRight') {
            navigateInlineSibling(1);
        } else if (e.key === ' ') {
            e.preventDefault();
            if (inlinePlayerInstance) {
                inlinePlayerInstance.togglePlay();
            }
        }
    }
});

function getVideoThumbnail(path, driveId, imgElement, fallbackIcon) {
    const cacheKey = `thumb_v2_${driveId}_${path}`;
    const cached = sessionStorage.getItem(cacheKey);
    if (cached) {
        imgElement.src = cached;
        imgElement.style.display = 'block';
        fallbackIcon.style.display = 'none';
        return;
    }
    
    const video = document.createElement('video');
    video.src = `../../backend/api/drive.php?action=download_file&id=${driveId}&path=${encodeURIComponent(path)}`;
    video.crossOrigin = 'anonymous';
    video.preload = 'metadata';
    video.muted = true;
    video.playsInline = true;
    
    video.onloadedmetadata = () => {
        video.currentTime = Math.min(1, video.duration / 2);
    };
    
    video.onseeked = () => {
        try {
            const canvas = document.createElement('canvas');
            canvas.width = 160;
            canvas.height = 90;
            const ctx = canvas.getContext('2d');
            
            // Aspect-ratio cover crop calculations
            const videoWidth = video.videoWidth || 160;
            const videoHeight = video.videoHeight || 90;
            const targetRatio = canvas.width / canvas.height;
            const sourceRatio = videoWidth / videoHeight;
            
            let sx = 0, sy = 0, sw = videoWidth, sh = videoHeight;
            if (sourceRatio > targetRatio) {
                // Video is wider
                sw = videoHeight * targetRatio;
                sx = (videoWidth - sw) / 2;
            } else {
                // Video is taller
                sh = videoWidth / targetRatio;
                sy = (videoHeight - sh) / 2;
            }
            
            ctx.drawImage(video, sx, sy, sw, sh, 0, 0, canvas.width, canvas.height);
            const dataUrl = canvas.toDataURL('image/jpeg', 0.7);
            imgElement.src = dataUrl;
            imgElement.style.display = 'block';
            fallbackIcon.style.display = 'none';
            sessionStorage.setItem(cacheKey, dataUrl);
        } catch (e) {
            console.error("Failed to generate thumbnail for", path, e);
        }
        video.src = '';
        video.load();
    };
    
    video.onerror = () => {
        video.src = '';
        video.load();
    };
}

function openNewFolderModal() {
    document.getElementById('newFolderModal').style.display = 'flex';
}

function closeNewFolderModal() {
    document.getElementById('newFolderModal').style.display = 'none';
    document.getElementById('new-folder-name-input').value = '';
}

function selectDrive(id, name) {
    if (!id) {
        goBackToDrivesRoot();
        return;
    }
    currentDriveId = parseInt(id);
    currentDriveName = name;
    currentPath = '/';

    // Update URL params without reloading
    const newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname + `?drive_id=${id}&path=${encodeURIComponent(currentPath)}`;
    window.history.pushState({ path: newUrl }, '', newUrl);

    document.getElementById('explorer-actions').style.display = 'flex';
    loadFiles();
}

let viewMode = localStorage.getItem('explorer_view_mode') || 'list';

function setViewMode(mode) {
    viewMode = mode;
    localStorage.setItem('explorer_view_mode', mode);
    
    document.querySelectorAll('#view-toggle-wrapper .view-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    
    const activeBtn = document.getElementById(`btn-view-${mode}`);
    if (activeBtn) {
        activeBtn.classList.add('active');
    }
    
    loadFiles();
}

function syncDrive() {
    if (!currentDriveId) return;
    
    const syncBtn = document.getElementById('btn-sync-drive');
    const syncIcon = document.getElementById('sync-icon');
    
    syncBtn.disabled = true;
    syncIcon.classList.add('fa-spin');
    
    const list = document.getElementById('files-list');
    const grid = document.getElementById('explorer-grid-wrapper');
    const showSyncMessage = (msg) => {
        list.innerHTML = `<tr><td colspan="4" style="text-align: center; padding: 40px 0;"><i class="fas fa-spinner fa-spin fa-2x"></i><br>${msg}</td></tr>`;
        grid.innerHTML = `<div style="grid-column: 1/-1; text-align: center; padding: 40px 0;"><i class="fas fa-spinner fa-spin fa-2x"></i><br>${msg}</div>`;
    };
    const finish = () => {
        syncBtn.disabled = false;
        syncIcon.classList.remove('fa-spin');
    };
    const driveId = currentDriveId;
    showSyncMessage('Starting drive sync...');
    
    fetch('../../backend/api/drive.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=sync_drive&id=${driveId}`
    })
    .then(res => res.json())
    .then(data => {
        if (!data.success) {
            finish();
            alert('Sync failed: ' + data.error);
            loadFiles();
            return;
        }
        pollDriveSync(driveId, showSyncMessage, () => {
            finish();
            if (currentDriveId === driveId) loadFiles();
        }, (errMsg) => {
            finish();
            alert('Sync failed: ' + errMsg);
            if (currentDriveId === driveId) loadFiles();
        });
    })
    .catch(err => {
        finish();
        alert('An error occurred during sync.');
        loadFiles();
    });
}

function pollDriveSync(driveId, onProgress, onDone, onError, attempts = 0) {
    if (attempts > 600) {
        onError('Sync timed out.');
        return;
    }
    fetch(`../../backend/api/drive.php?action=sync_status&id=${driveId}`)
    .then(res => res.json())
    .then(data => {
        const st = (data && data.status) ? data.status : { status: 'idle' };
        if (st.status === 'done') {
            onDone(st);
        } else if (st.status === 'error') {
            onError(st.message || 'Unknown error');
        } else if (st.status === 'running') {
            const phase = st.phase === 'saving' ? 'Saving index' : 'Scanning files';
            const countText = st.count ? ` (${st.count} items)` : '';
            onProgress(`${phase}...${countText}`);
            setTimeout(() => pollDriveSync(driveId, onProgress, onDone, onError, attempts + 1), 1200);
        } else {
            onDone(st);
        }
    })
    .catch(() => {
        setTimeout(() => pollDriveSync(driveId, onProgress, onDone, onError, attempts + 1), 2000);
    });
}

function renderDrivesRoot() {
    const list = document.getElementById('files-list');
    const grid = document.getElementById('explorer-grid-wrapper');
    
    // Hide placeholder
    document.getElementById('explorer-placeholder').style.display = 'none';
    
    document.getElementById('explorer-tiktok-wrapper').style.display = 'none';
    
    // Set view modes
    if (viewMode === 'list') {
        document.getElementById('explorer-table-wrapper').style.display = 'block';
        document.getElementById('explorer-grid-wrapper').style.display = 'none';
    } else {
        document.getElementById('explorer-table-wrapper').style.display = 'none';
        document.getElementById('explorer-grid-wrapper').style.display = 'grid';
    }
    
    // Hide drive-specific actions at root
    document.getElementById('explorer-actions').style.display = 'flex';
    document.getElementById('btn-sync-drive').style.display = 'none';
    const newFolderBtn = document.querySelector('button[onclick="openNewFolderModal()"]');
    if (newFolderBtn) newFolderBtn.style.display = 'none';
    
    updateBreadcrumbs();
    
    if (viewMode === 'list') {
        list.innerHTML = '';
        if (allDrives.length === 0) {
            list.innerHTML = '<tr><td colspan="4" style="text-align: center; opacity: 0.5; padding: 40px 0;"><i class="fas fa-hard-drive fa-2x mb-2"></i><br>No mapped drives. Click "Add" above to configure!</td></tr>';
            return;
        }
        
        allDrives.forEach(d => {
            const tr = document.createElement('tr');
            tr.style.cursor = 'pointer';
            tr.onclick = () => selectDrive(d.id, d.name);
            
            const tdName = document.createElement('td');
            tdName.style.fontWeight = '700';
            tdName.style.color = '#fff';
            let driveIcon = 'fa-hard-drive';
            if (d.type === 'google_drive') driveIcon = 'fa-brands fa-google-drive text-primary';
            else if (d.type === 'dropbox') driveIcon = 'fa-brands fa-dropbox text-info';
            else if (d.type === 'ftp' || d.type === 'sftp') driveIcon = 'fa-server text-warning';
            tdName.innerHTML = `<i class="fas ${driveIcon} me-2"></i> ${d.name}`;
            
            const tdSize = document.createElement('td');
            tdSize.innerText = d.type.replace('_', ' ').toUpperCase();
            
            const tdMod = document.createElement('td');
            tdMod.innerText = d.status || 'Active';
            tdMod.style.color = '#10b981';
            
            const tdAction = document.createElement('td');
            tdAction.style.textAlign = 'right';
            tdAction.innerHTML = '<i class="fas fa-chevron-right opacity-50"></i>';
            
            tr.appendChild(tdName);
            tr.appendChild(tdSize);
            tr.appendChild(tdMod);
            tr.appendChild(tdAction);
            list.appendChild(tr);
        });
    } else {
        grid.innerHTML = '';
        if (allDrives.length === 0) {
            grid.innerHTML = '<div style="grid-column: 1/-1; text-align: center; opacity: 0.5; padding: 40px 0;"><i class="fas fa-hard-drive fa-2x mb-2"></i><br>No mapped drives. Click "Add" above to configure!</div>';
            return;
        }
        
        allDrives.forEach(d => {
            const card = document.createElement('div');
            card.style.cssText = `
                display: flex;
                flex-direction: column;
                align-items: center;
                padding: 1.5rem 1rem;
                background: #191c24;
                border: 1px solid #2c2e33;
                border-radius: 4px;
                cursor: pointer;
                transition: all 0.2s ease;
                position: relative;
                text-align: center;
                min-width: 0;
            `;
            card.onmouseover = () => {
                card.style.background = 'rgba(0,0,0,0.15)';
                card.style.borderColor = '#0090e7';
                card.style.transform = 'translateY(-3px)';
            };
            card.onmouseout = () => {
                card.style.background = '#191c24';
                card.style.borderColor = '#2c2e33';
                card.style.transform = 'translateY(0)';
            };
            card.onclick = () => selectDrive(d.id, d.name);
            
            const iconContainer = document.createElement('div');
            iconContainer.style.cssText = `
                width: 100%;
                height: 90px;
                display: flex;
                align-items: center;
                justify-content: center;
                background: #2a3038;
                border-radius: 4px;
                overflow: hidden;
                margin-bottom: 10px;
                border: 1px solid #2c2e33;
            `;
            let driveIcon = 'fa-hard-drive text-primary';
            if (d.type === 'google_drive') driveIcon = 'fa-brands fa-google-drive text-primary';
            else if (d.type === 'dropbox') driveIcon = 'fa-brands fa-dropbox text-info';
            else if (d.type === 'ftp' || d.type === 'sftp') driveIcon = 'fa-server text-warning';
            iconContainer.innerHTML = `<i class="fas ${driveIcon} fa-3x"></i>`;
            
            const label = document.createElement('div');
            label.style.cssText = `
                font-size: 0.85rem;
                font-weight: 700;
                color: #fff;
                width: 100%;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
                margin-top: 5px;
            `;
            label.innerText = d.name;
            
            const subLabel = document.createElement('div');
            subLabel.style.cssText = `
                font-size: 0.72rem;
                color: var(--text-muted);
                text-transform: uppercase;
                margin-top: 2px;
            `;
            subLabel.innerText = d.type.replace('_', ' ');
            
            card.appendChild(iconContainer);
            card.appendChild(label);
            card.appendChild(subLabel);
            grid.appendChild(card);
        });
    }
}

function loadFiles() {
    if (!currentDriveId) {
        renderDrivesRoot();
        return;
    }

    const list = document.getElementById('files-list');
    const grid = document.getElementById('explorer-grid-wrapper');
    const feed = document.getElementById('tiktok-feed');
    const playerFolders = document.getElementById('explorer-player-folders-wrapper');
    
    list.innerHTML = '<tr><td colspan="4" style="text-align: center; padding: 40px 0;"><i class="fas fa-spinner fa-spin fa-2x"></i><br>Connecting and loading files...</td></tr>';
    grid.innerHTML = '<div style="grid-column: 1/-1; text-align: center; padding: 40px 0;"><i class="fas fa-spinner fa-spin fa-2x"></i><br>Connecting and loading files...</div>';
    if (feed) {
        feed.innerHTML = '<div style="display:flex; flex-direction:column; align-items:center; justify-content:center; height:100%; color:var(--text-muted);"><i class="fas fa-spinner fa-spin fa-2x"></i><br>Loading Feed...</div>';
    }
    if (playerFolders) {
        playerFolders.innerHTML = '';
    }
    
    document.getElementById('explorer-placeholder').style.display = 'none';
    
    // Show drive-specific actions
    document.getElementById('explorer-actions').style.display = 'flex';
    document.getElementById('btn-sync-drive').style.display = 'inline-flex';
    const newFolderBtn = document.querySelector('button[onclick="openNewFolderModal()"]');
    if (newFolderBtn) newFolderBtn.style.display = 'inline-flex';

    if (appMode === 'player') {
        document.getElementById('explorer-table-wrapper').style.display = 'none';
        document.getElementById('explorer-grid-wrapper').style.display = 'none';
        document.getElementById('explorer-player-folders-wrapper').style.display = 'grid';
        document.getElementById('explorer-tiktok-wrapper').style.display = 'flex';
    } else {
        document.getElementById('explorer-player-folders-wrapper').style.display = 'none';
        document.getElementById('explorer-tiktok-wrapper').style.display = 'none';
        if (viewMode === 'list') {
            document.getElementById('explorer-table-wrapper').style.display = 'block';
            document.getElementById('explorer-grid-wrapper').style.display = 'none';
        } else {
            document.getElementById('explorer-table-wrapper').style.display = 'none';
            document.getElementById('explorer-grid-wrapper').style.display = 'grid';
        }
    }

    updateBreadcrumbs();

    fetch(`../../backend/api/drive.php?action=list_files&id=${currentDriveId}&path=${encodeURIComponent(currentPath)}`)
    .then(res => res.text())
    .then(raw => {
        let data;
        try {
            data = JSON.parse(raw);
        } catch(e) {
            const errMsg = `<tr><td colspan="4" style="text-align:center;padding:40px 0;color:var(--danger);">
                <i class="fas fa-exclamation-triangle fa-2x" style="display:block;margin-bottom:8px;"></i>
                <strong style="display:block;margin-bottom:6px;">API Response Error</strong>
                <code style="font-size:0.75rem;color:var(--text-muted);word-break:break-all;">${raw.substring(0,300)}</code>
            </td></tr>`;
            list.innerHTML = errMsg;
            grid.innerHTML = errMsg.replace('colspan="4"','').replace('<tr>','<div style="grid-column:1/-1">').replace('</tr>','</div>').replace('<td','<div').replace('</td>','</div>');
            return;
        }
        if (data.success) {
            currentDriveType = data.drive_type || '';
            currentFiles = data.files || [];
            
            // Sort: folders first
            data.files.sort((a, b) => b.is_dir - a.is_dir);

            if (appMode === 'player') {
                const feed = document.getElementById('tiktok-feed');
                const foldersContainer = document.getElementById('explorer-player-folders-wrapper');
                
                feed.innerHTML = '';
                foldersContainer.innerHTML = '';
                
                if (data.needs_sync) {
                    feed.innerHTML = `<div style="display:flex; flex-direction:column; align-items:center; justify-content:center; height:100%; color:var(--text-muted); padding:20px; text-align:center;">
                        <i class="fas fa-sync-alt fa-2x mb-3" style="color:var(--primary); display:block;"></i>
                        <strong style="color:#fff; display:block; margin-bottom:6px;">Drive not indexed yet</strong>
                        <span style="font-size:0.82rem; margin-bottom:15px;">Click Sync Files to scan this drive.</span>
                    </div>`;
                    return;
                }
                
                const folders = data.files.filter(f => f.is_dir);
                const files = data.files.filter(f => !f.is_dir);
                
                if (folders.length > 0) {
                    foldersContainer.style.display = 'grid';
                    folders.forEach(f => {
                        const card = document.createElement('div');
                        card.style.cssText = `
                            display: flex;
                            flex-direction: column;
                            align-items: center;
                            padding: 1.25rem 1rem;
                            background: #191c24;
                            border: 1px solid #2c2e33;
                            border-radius: 4px;
                            cursor: pointer;
                            transition: all 0.2s ease;
                            position: relative;
                            text-align: center;
                            min-width: 0;
                        `;
                        card.onmouseover = () => {
                            card.style.background = 'rgba(0,0,0,0.15)';
                            card.style.borderColor = '#0090e7';
                            card.style.transform = 'translateY(-3px)';
                        };
                        card.onmouseout = () => {
                            card.style.background = '#191c24';
                            card.style.borderColor = '#2c2e33';
                            card.style.transform = 'none';
                        };
                        card.onclick = () => {
                            navigatePath(f.path);
                        };
                        
                        const iconContainer = document.createElement('div');
                        iconContainer.style.cssText = `
                            width: 100%;
                            height: 100px;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            background: rgba(0,0,0,0.25);
                            border-radius: 8px;
                            overflow: hidden;
                            margin-bottom: 10px;
                            border: 1px solid rgba(255,255,255,0.03);
                        `;
                        iconContainer.innerHTML = '<i class="fas fa-folder fa-3x" style="color: var(--warning);"></i>';
                        
                        const label = document.createElement('div');
                        label.innerText = f.name;
                        label.style.cssText = `
                            font-size: 0.82rem;
                            font-weight: 600;
                            color: #fff;
                            width: 100%;
                            overflow: hidden;
                            text-overflow: ellipsis;
                            white-space: nowrap;
                            margin-top: 5px;
                        `;
                        
                        const meta = document.createElement('div');
                        meta.innerText = 'Folder';
                        meta.style.cssText = `
                            font-size: 0.7rem;
                            color: var(--text-muted);
                            margin-top: 3px;
                        `;
                        
                        card.appendChild(iconContainer);
                        card.appendChild(label);
                        card.appendChild(meta);
                        foldersContainer.appendChild(card);
                    });
                } else {
                    foldersContainer.style.display = 'none';
                }
                
                if (files.length > 0) {
                    document.getElementById('explorer-tiktok-wrapper').style.display = 'flex';
                    files.forEach(f => {
                        const slide = document.createElement('div');
                        slide.className = 'tiktok-slide';
                        slide.dataset.path = f.path;
                        slide.dataset.name = f.name;
                        slide.style.cssText = `
                            scroll-snap-align: start;
                            height: 100%;
                            width: 100%;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            position: relative;
                            background: #000;
                            flex-shrink: 0;
                        `;
                        
                        const streamUrl = `../../backend/api/drive.php?action=download_file&id=${currentDriveId}&path=${encodeURIComponent(f.path)}`;
                        const ext = f.name.split('.').pop().toLowerCase();
                        const video_exts = ['mp4', 'webm', 'ogg', 'mkv', 'mov'];
                        const audio_exts = ['mp3', 'wav', 'ogg', 'aac', 'm4a', 'flac'];
                        const image_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'];
                        const pdf_exts = ['pdf'];
                        
                        let mediaHtml = '';
                        if (video_exts.includes(ext)) {
                            mediaHtml = `
                                <video class="tiktok-video" loop playsinline muted style="width: 100%; height: 100%; object-fit: contain;" onmouseenter="this.controls = true" onmouseleave="this.controls = false" data-src="${streamUrl}" preload="none">
                                </video>
                            `;
                        } else if (audio_exts.includes(ext)) {
                            mediaHtml = `
                                <div class="audio-wrapper" style="padding: 2rem; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 50%; width: 180px; height: 180px; text-align: center; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                                    <div class="music-disc" style="width: 80px; height: 80px; border-radius: 50%; background: radial-gradient(circle, var(--bg-input) 10%, var(--bg-card) 40%, var(--bg-darker) 100%); border: 3px solid rgba(255,255,255,0.04); display: flex; align-items: center; justify-content: center; margin-bottom: 0.5rem; position: relative;">
                                        <i class="fas fa-music fa-2x" style="color: var(--primary);"></i>
                                    </div>
                                    <audio class="tiktok-audio" loop data-src="${streamUrl}" preload="none" style="display:none;"></audio>
                                </div>
                            `;
                        } else if (image_exts.includes(ext)) {
                            mediaHtml = `
                                <img src="${streamUrl}" style="width: 100%; height: 100%; object-fit: contain;">
                            `;
                        } else if (pdf_exts.includes(ext)) {
                            mediaHtml = `
                                <iframe src="${streamUrl}#toolbar=0" type="application/pdf" style="width: 100%; height: 100%; border: none;"></iframe>
                            `;
                        } else {
                            mediaHtml = `
                                <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; padding: 2.5rem 1.5rem; width: 280px; text-align: center; box-shadow: 0 15px 35px rgba(0,0,0,0.5);">
                                    <div style="width: 60px; height: 60px; background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 10px; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.25rem; color: var(--text-muted);">
                                        <i class="fas fa-file-arrow-down fa-2x"></i>
                                    </div>
                                    <h4 style="font-size: 0.95rem; font-weight: 700; color: #fff; margin-bottom: 6px; word-break: break-all; max-height: 40px; overflow: hidden;">${f.name}</h4>
                                    <p style="font-size: 0.75rem; color: var(--text-muted); margin-bottom: 1.25rem;">Preview not available.</p>
                                    <a href="${streamUrl}&download=1" class="premium-btn" style="justify-content: center; margin: 0 auto; width: 100%; text-decoration: none;">
                                        <i class="fas fa-cloud-arrow-down"></i> Download
                                    </a>
                                </div>
                            `;
                        }
                        
                        slide.innerHTML = `
                            ${mediaHtml}
                            
                            ${video_exts.includes(ext) ? `
                            <div style="position: absolute; top: 15px; left: 15px; display: flex; gap: 8px; z-index: 12;">
                                <div style="background: rgba(0,0,0,0.6); border-radius: 20px; padding: 2px 10px; display: flex; align-items: center; border: 1px solid rgba(255,255,255,0.1); height: 32px;">
                                    <i class="fas fa-gauge-high" style="color: var(--primary-light); font-size: 0.75rem; margin-right: 5px;"></i>
                                    <select onchange="changeTiktokSpeed(this)" style="background: transparent; border: none; color: #fff; font-size: 0.72rem; outline: none; cursor: pointer; font-weight: 600;">
                                        <option value="0.5" ${currentTiktokSpeed === 0.5 ? 'selected' : ''} style="background:var(--bg-card);">0.5x</option>
                                        <option value="1.0" ${currentTiktokSpeed === 1.0 ? 'selected' : ''} style="background:var(--bg-card);">1.0x</option>
                                        <option value="1.25" ${currentTiktokSpeed === 1.25 ? 'selected' : ''} style="background:var(--bg-card);">1.25x</option>
                                        <option value="1.5" ${currentTiktokSpeed === 1.5 ? 'selected' : ''} style="background:var(--bg-card);">1.5x</option>
                                        <option value="2.0" ${currentTiktokSpeed === 2.0 ? 'selected' : ''} style="background:var(--bg-card);">2.0x</option>
                                    </select>
                                </div>
                                <button onclick="toggleTiktokLoop(this)" style="background: rgba(0,0,0,0.6); border: 1px solid rgba(255,255,255,0.1); border-radius: 50%; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; color: ${isTiktokLoopEnabled ? 'var(--success)' : 'var(--text-muted)'}; cursor: pointer; transition: color 0.2s;" title="${isTiktokLoopEnabled ? 'Looping Enabled' : 'Looping Disabled'}">
                                    <i class="fas fa-arrows-spin"></i>
                                </button>
                                <button onclick="toggleTiktokPiP(this)" style="background: rgba(0,0,0,0.6); border: 1px solid rgba(255,255,255,0.1); border-radius: 50%; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; color: #fff; cursor: pointer;" title="Picture in Picture">
                                    <i class="fas fa-window-restore"></i>
                                </button>
                            </div>
                            ` : ''}

                            <!-- Sibling actions sidebar (right side overlay) -->
                            <div style="position: absolute; right: 15px; bottom: 70px; display: flex; flex-direction: column; gap: 15px; z-index: 10; align-items: center;">
                                <!-- Scroll Up Button -->
                                <button onclick="scrollTiktokFeed(-1)" style="background: rgba(255,255,255,0.1); border: none; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; cursor: pointer; backdrop-filter: blur(5px); margin-bottom: 5px; transition: background 0.2s;" onmouseover="this.style.background='rgba(0,144,231,0.8)'" onmouseout="this.style.background='rgba(255,255,255,0.1)'" title="Scroll Up">
                                    <i class="fas fa-chevron-up"></i>
                                </button>
                                
                                <button onclick="openShareModal('${f.path.replace(/'/g, "\\'")}', '${f.name.replace(/'/g, "\\'")}')" style="background: transparent; border: none; display: flex; flex-direction: column; align-items: center; cursor: pointer; padding: 0; outline: none;">
                                    <div style="width: 40px; height: 40px; border-radius: 50%; background: rgba(255,255,255,0.1); backdrop-filter: blur(5px); display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.1rem; transition: background 0.2s;" onmouseover="this.style.background='rgba(0,144,231,0.8)'" onmouseout="this.style.background='rgba(255,255,255,0.1)'">
                                        <i class="fas fa-share-alt"></i>
                                    </div>
                                    <span style="font-size: 0.65rem; color: #fff; margin-top: 4px; font-weight: 600;">Share</span>
                                </button>
                                <a href="${streamUrl}&download=1" style="text-decoration: none; display: flex; flex-direction: column; align-items: center;">
                                    <div style="width: 40px; height: 40px; border-radius: 50%; background: rgba(255,255,255,0.1); backdrop-filter: blur(5px); display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.1rem; transition: background 0.2s;" onmouseover="this.style.background='rgba(16,185,129,0.8)'" onmouseout="this.style.background='rgba(255,255,255,0.1)'">
                                        <i class="fas fa-download"></i>
                                    </div>
                                    <span style="font-size: 0.65rem; color: #fff; margin-top: 4px; font-weight: 600;">Get</span>
                                </a>
                                <button onclick="deleteItem('${f.path.replace(/'/g, "\\'")}')" style="background: transparent; border: none; display: flex; flex-direction: column; align-items: center; cursor: pointer; padding: 0; outline: none;">
                                    <div style="width: 40px; height: 40px; border-radius: 50%; background: rgba(255,255,255,0.1); backdrop-filter: blur(5px); display: flex; align-items: center; justify-content: center; color: var(--danger); font-size: 1.1rem; transition: background 0.2s;" onmouseover="this.style.background='rgba(252,75,108,0.8)'" onmouseout="this.style.background='rgba(255,255,255,0.1)'">
                                        <i class="fas fa-trash"></i>
                                    </div>
                                    <span style="font-size: 0.65rem; color: #fff; margin-top: 4px; font-weight: 600;">Delete</span>
                                </button>
                                
                                <!-- Scroll Down Button -->
                                <button onclick="scrollTiktokFeed(1)" style="background: rgba(255,255,255,0.1); border: none; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; cursor: pointer; backdrop-filter: blur(5px); margin-top: 5px; transition: background 0.2s;" onmouseover="this.style.background='rgba(0,144,231,0.8)'" onmouseout="this.style.background='rgba(255,255,255,0.1)'" title="Scroll Down">
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                            </div>
                            <div style="position: absolute; left: 15px; bottom: 15px; right: 75px; z-index: 10; text-align: left; text-shadow: 0 1px 3px rgba(0,0,0,0.8); pointer-events: none;">
                                <h4 style="color: #fff; margin: 0; font-size: 0.85rem; font-weight: 700; display: flex; align-items: center; gap: 6px;">
                                    <i class="fas fa-circle-check" style="color: var(--primary); font-size: 0.8rem;"></i> cloud_drive
                                </h4>
                                <p style="color: rgba(255,255,255,0.9); margin: 4px 0 0 0; font-size: 0.78rem; font-weight: 500; word-break: break-all; max-height: 40px; overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;">${f.name}</p>
                            </div>
                        `;
                        
                        feed.appendChild(slide);
                    });
                    initTiktokFeedObserver();
                    if (pendingScrollToPath) {
                        setTimeout(() => {
                            scrollToTiktokSlide(pendingScrollToPath);
                            pendingScrollToPath = null;
                        }, 100);
                    }
                } else {
                    document.getElementById('explorer-tiktok-wrapper').style.display = 'none';
                }
                
                return;
            }

            if (viewMode === 'list') {
                list.innerHTML = '';
                if (data.needs_sync) {
                    list.innerHTML = `<tr><td colspan="4" style="text-align: center; padding: 40px 0; color: var(--text-muted);">
                        <i class="fas fa-sync-alt fa-2x mb-3" style="color: var(--primary); display: block;"></i>
                        <strong style="color: #fff; display: block; margin-bottom: 6px;">Drive not indexed yet</strong>
                        <span style="font-size: 0.82rem;">Click <strong style="color:var(--primary);">Sync Files</strong> in the toolbar to scan and index this drive.</span>
                    </td></tr>`;
                    grid.innerHTML = `<div style="grid-column:1/-1; text-align:center; padding:40px 0; color:var(--text-muted);">
                        <i class="fas fa-sync-alt fa-2x mb-3" style="color:var(--primary); display:block;"></i>
                        <strong style="color:#fff; display:block; margin-bottom:6px;">Drive not indexed yet</strong>
                        <span style="font-size:0.82rem;">Click <strong style="color:var(--primary);">Sync Files</strong> to scan this drive.</span>
                    </div>`;
                    return;
                }
                if (data.files.length === 0) {
                    list.innerHTML = '<tr><td colspan="4" style="text-align: center; opacity: 0.5; padding: 40px 0;"><i class="fas fa-folder-open fa-2x mb-2"></i><br>This directory is empty.</td></tr>';
                    return;
                }

                data.files.forEach(f => {
                    const tr = document.createElement('tr');
                    
                    // Name column with link
                    const tdName = document.createElement('td');
                    const a = document.createElement('a');
                    a.href = '#';
                    a.style.textDecoration = 'none';
                    
                    const iconHtml = f.is_dir 
                        ? '<i class="fas fa-folder text-warning me-2"></i>' 
                        : '<i class="far fa-file-alt text-muted me-2"></i>';
                    
                    a.innerHTML = `${iconHtml}${f.name}`;
                    
                    a.style.cursor = 'pointer';
                    
                    if (f.is_dir) {
                        a.style.color = '#fff';
                        a.style.fontWeight = '700';
                        a.onclick = (e) => {
                            e.preventDefault();
                            navigatePath(f.path);
                        };
                    } else {
                        a.style.color = 'var(--text-primary)';
                        a.style.fontWeight = '600';
                        a.onmouseover = () => { a.style.color = '#ef4444'; };
                        a.onmouseout = () => { a.style.color = 'var(--text-primary)'; };
                        a.onclick = (e) => {
                            e.preventDefault();
                            openFile(f.path, f.name);
                        };
                    }
                    tdName.appendChild(a);
                    
                    // Size column
                    const tdSize = document.createElement('td');
                    tdSize.className = 'opacity-50 small';
                    tdSize.innerText = f.is_dir ? '—' : f.size;
                    
                    // Modified column
                    const tdMod = document.createElement('td');
                    tdMod.className = 'opacity-50 small';
                    tdMod.innerText = f.modified;
                    
                    // Action column with delete and share buttons
                    const tdAction = document.createElement('td');
                    tdAction.style.textAlign = 'right';
                    tdAction.style.display = 'inline-flex';
                    tdAction.style.gap = '6px';
                    tdAction.style.justifyContent = 'flex-end';
                    
                    const shareBtn = document.createElement('button');
                    shareBtn.style.width = '28px';
                    shareBtn.style.height = '28px';
                    shareBtn.style.borderRadius = '4px';
                    shareBtn.style.background = '#2a3038';
                    shareBtn.style.color = '#0090e7';
                    shareBtn.style.border = '1px solid #2c2e33';
                    shareBtn.style.cursor = 'pointer';
                    shareBtn.style.display = 'inline-flex';
                    shareBtn.style.alignItems = 'center';
                    shareBtn.style.justifyContent = 'center';
                    shareBtn.innerHTML = '<i class="fas fa-share-alt"></i>';
                    shareBtn.onclick = (e) => {
                        e.stopPropagation();
                        openShareModal(f.path, f.name);
                    };
                    tdAction.appendChild(shareBtn);
                    
                    const delBtn = document.createElement('button');
                    delBtn.style.width = '28px';
                    delBtn.style.height = '28px';
                    delBtn.style.borderRadius = '4px';
                    delBtn.style.background = '#2a3038';
                    delBtn.style.color = '#fc4b6c';
                    delBtn.style.border = '1px solid #2c2e33';
                    delBtn.style.cursor = 'pointer';
                    delBtn.style.display = 'inline-flex';
                    delBtn.style.alignItems = 'center';
                    delBtn.style.justifyContent = 'center';
                    delBtn.innerHTML = '<i class="fas fa-trash"></i>';
                    delBtn.onclick = (e) => {
                        e.stopPropagation();
                        deleteItem(f.path);
                    };
                    tdAction.appendChild(delBtn);
                    
                    tr.appendChild(tdName);
                    tr.appendChild(tdSize);
                    tr.appendChild(tdMod);
                    tr.appendChild(tdAction);
                    
                    list.appendChild(tr);
                });
                if (data.has_more) {
                    const moreTr = document.createElement('tr');
                    const moreTd = document.createElement('td');
                    moreTd.colSpan = 4;
                    moreTd.style.cssText = 'text-align:center;padding:14px 0;color:var(--text-muted);font-size:0.8rem;';
                    moreTd.innerText = `Showing first ${data.files.length} of ${data.total} items. Open a subfolder to narrow the list.`;
                    moreTr.appendChild(moreTd);
                    list.appendChild(moreTr);
                }
            } else {
                grid.innerHTML = '';
                if (data.needs_sync) {
                    grid.innerHTML = `<div style="grid-column:1/-1; text-align:center; padding:40px 0; color:var(--text-muted);">
                        <i class="fas fa-sync-alt fa-2x mb-3" style="color:var(--primary); display:block;"></i>
                        <strong style="color:#fff; display:block; margin-bottom:6px;">Drive not indexed yet</strong>
                        <span style="font-size:0.82rem;">Click <strong style="color:var(--primary);">Sync Files</strong> to scan this drive.</span>
                    </div>`;
                    return;
                }
                if (data.files.length === 0) {
                    grid.innerHTML = '<div style="grid-column: 1/-1; text-align: center; opacity: 0.5; padding: 40px 0;"><i class="fas fa-folder-open fa-2x mb-2"></i><br>This directory is empty.</div>';
                    return;
                }

                let videoThumbCount = 0;
                data.files.forEach(f => {
                    const card = document.createElement('div');
                    card.style.cssText = `
                        display: flex;
                        flex-direction: column;
                        align-items: center;
                        padding: 1.25rem 1rem;
                        background: #191c24;
                        border: 1px solid #2c2e33;
                        border-radius: 4px;
                        cursor: pointer;
                        transition: all 0.2s ease;
                        position: relative;
                        text-align: center;
                        min-width: 0;
                    `;
                    
                    // Hover effects
                    card.onmouseover = () => {
                        card.style.background = 'rgba(0,0,0,0.15)';
                        card.style.borderColor = '#0090e7';
                        card.style.transform = 'translateY(-3px)';
                    };
                    card.onmouseout = () => {
                        card.style.background = '#191c24';
                        card.style.borderColor = '#2c2e33';
                        card.style.transform = 'none';
                    };
                    
                    // Click handler
                    card.onclick = (e) => {
                        if (e.target.closest('.delete-card-btn') || e.target.closest('.share-card-btn')) return;
                        if (f.is_dir) {
                            navigatePath(f.path);
                        } else {
                            openFile(f.path, f.name);
                        }
                    };
                    
                    // Delete Button
                    const delBtn = document.createElement('button');
                    delBtn.className = 'delete-card-btn';
                    delBtn.innerHTML = '<i class="fas fa-trash"></i>';
                    delBtn.style.cssText = `
                        position: absolute;
                        top: 8px;
                        right: 8px;
                        background: transparent;
                        border: none;
                        color: #f87171;
                        cursor: pointer;
                        opacity: 0;
                        transition: opacity 0.2s;
                        font-size: 0.8rem;
                        padding: 4px;
                        z-index: 10;
                    `;
                    
                    // Share Button
                    const shareBtn = document.createElement('button');
                    shareBtn.className = 'share-card-btn';
                    shareBtn.innerHTML = '<i class="fas fa-share-alt"></i>';
                    shareBtn.style.cssText = `
                        position: absolute;
                        top: 8px;
                        right: 32px;
                        background: transparent;
                        border: none;
                        color: #38bdf8;
                        cursor: pointer;
                        opacity: 0;
                        transition: opacity 0.2s;
                        font-size: 0.8rem;
                        padding: 4px;
                        z-index: 10;
                    `;

                    card.onmouseenter = () => { delBtn.style.opacity = '1'; shareBtn.style.opacity = '1'; };
                    card.onmouseleave = () => { delBtn.style.opacity = '0'; shareBtn.style.opacity = '0'; };
                    
                    delBtn.onclick = (e) => {
                        e.stopPropagation();
                        deleteItem(f.path);
                    };
                    shareBtn.onclick = (e) => {
                        e.stopPropagation();
                        openShareModal(f.path, f.name);
                    };
                    card.appendChild(delBtn);
                    card.appendChild(shareBtn);
                    
                    // Icon
                    const iconContainer = document.createElement('div');
                    iconContainer.style.cssText = `
                        width: 100%;
                        height: 100px;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        background: rgba(0,0,0,0.25);
                        border-radius: 8px;
                        overflow: hidden;
                        margin-bottom: 10px;
                        border: 1px solid rgba(255,255,255,0.03);
                    `;
                    
                    const ext = f.name.split('.').pop().toLowerCase();
                    if (f.is_dir) {
                        iconContainer.innerHTML = '<i class="fas fa-folder fa-3x" style="color: var(--warning);"></i>';
                    } else if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'].includes(ext)) {
                        const img = document.createElement('img');
                        img.loading = 'lazy';
                        img.src = `../../backend/api/drive.php?action=download_file&id=${currentDriveId}&path=${encodeURIComponent(f.path)}`;
                        img.style.cssText = 'width: 100%; height: 100%; object-fit: cover; display: block;';
                        iconContainer.appendChild(img);
                    } else if (['mp4', 'webm', 'ogg', 'mkv', 'mov'].includes(ext)) {
                        const img = document.createElement('img');
                        img.style.cssText = 'width: 100%; height: 100%; object-fit: cover; display: none;';
                        
                        const fallbackIcon = document.createElement('div');
                        fallbackIcon.innerHTML = '<i class="fas fa-file-video fa-3x" style="color: var(--danger);"></i>';
                        
                        iconContainer.appendChild(img);
                        iconContainer.appendChild(fallbackIcon);
                        
                        if (currentDriveType !== 'ftp' && currentDriveType !== 'sftp' && videoThumbCount < 30) {
                            videoThumbCount++;
                            getVideoThumbnail(f.path, currentDriveId, img, fallbackIcon);
                        } else {
                            fallbackIcon.style.display = 'block';
                        }
                    } else {
                        let iconHtml = '';
                        if (['mp3', 'wav', 'ogg', 'aac', 'm4a', 'flac'].includes(ext)) {
                            iconHtml = '<i class="fas fa-file-audio fa-3x" style="color: var(--primary);"></i>';
                        } else if (ext === 'pdf') {
                            iconHtml = '<i class="fas fa-file-pdf fa-3x" style="color: #f43f5e;"></i>';
                        } else {
                            iconHtml = '<i class="far fa-file-alt fa-3x" style="color: var(--text-muted);"></i>';
                        }
                        iconContainer.innerHTML = iconHtml;
                    }
                    card.appendChild(iconContainer);
                    
                    // Label
                    const label = document.createElement('div');
                    label.innerText = f.name;
                    label.style.cssText = `
                        font-size: 0.82rem;
                        font-weight: 600;
                        color: #fff;
                        width: 100%;
                        overflow: hidden;
                        text-overflow: ellipsis;
                        white-space: nowrap;
                        margin-top: 5px;
                    `;
                    card.appendChild(label);
                    
                    // Meta
                    const meta = document.createElement('div');
                    meta.innerText = f.is_dir ? 'Folder' : f.size;
                    meta.style.cssText = `
                        font-size: 0.7rem;
                        color: var(--text-muted);
                        margin-top: 3px;
                    `;
                    card.appendChild(meta);
                    
                    grid.appendChild(card);
                });
                if (data.has_more) {
                    const moreDiv = document.createElement('div');
                    moreDiv.style.cssText = 'grid-column:1/-1;text-align:center;padding:14px 0;color:var(--text-muted);font-size:0.8rem;';
                    moreDiv.innerText = `Showing first ${data.files.length} of ${data.total} items. Open a subfolder to narrow the list.`;
                    grid.appendChild(moreDiv);
                }
            }
        } else {
            list.innerHTML = `<tr><td colspan="4" style="text-align: center; color: var(--danger); padding: 40px 0;"><i class="fas fa-exclamation-triangle fa-2x mb-2"></i><br>Error: ${data.error || 'Unknown error'}</td></tr>`;
            grid.innerHTML = `<div style="grid-column: 1/-1; text-align: center; color: var(--danger); padding: 40px 0;"><i class="fas fa-exclamation-triangle fa-2x mb-2"></i><br>Error: ${data.error || 'Unknown error'}</div>`;
        }
    })
    .catch(err => {
        list.innerHTML = `<tr><td colspan="4" style="text-align:center;padding:40px 0;color:var(--danger);"><i class="fas fa-wifi fa-2x" style="display:block;margin-bottom:8px;"></i><strong>Network Error</strong><br><small style="color:var(--text-muted);">${err.message}</small></td></tr>`;
        grid.innerHTML = `<div style="grid-column:1/-1;text-align:center;padding:40px 0;color:var(--danger);"><i class="fas fa-wifi fa-2x" style="display:block;margin-bottom:8px;"></i><strong>Network Error</strong><br><small style="color:var(--text-muted);">${err.message}</small></div>`;
    });
}

function navigatePath(path) {
    currentPath = path;
    
    // Update URL params without reloading
    const newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname + `?drive_id=${currentDriveId}&path=${encodeURIComponent(currentPath)}`;
    window.history.pushState({ path: newUrl }, '', newUrl);
    
    loadFiles();
}

function goBackToDrivesRoot(e) {
    if (e) e.preventDefault();
    currentDriveId = null;
    currentDriveName = '';
    currentPath = '/';
    currentDriveType = '';
    
    // Reset dropdown selector
    const driveSelect = document.getElementById('drive-select');
    if (driveSelect) driveSelect.value = '';
    
    // Update URL params
    const newUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
    window.history.pushState({ path: newUrl }, '', newUrl);
    
    loadFiles();
}

function updateBreadcrumbs() {
    const container = document.getElementById('breadcrumb-container');
    if (!currentDriveId) {
        container.innerHTML = `<span style="color:var(--text-muted);"><i class="fas fa-hard-drive"></i> Drives</span>`;
        return;
    }
    
    container.innerHTML = `<a href="#" onclick="goBackToDrivesRoot(event)" style="color:var(--text-muted); text-decoration:none;"><i class="fas fa-hard-drive"></i> Drives</a>`;
    container.innerHTML += ` <span style="opacity:0.3;"><i class="fas fa-chevron-right" style="font-size:10px;"></i></span> `;
    container.innerHTML += `<a href="#" onclick="navigatePath('/')" style="color:var(--text-muted); text-decoration:none;"> ${currentDriveName}</a>`;
    
    if (currentPath === '/') return;

    const parts = currentPath.split('/').filter(p => p);
    let buildPath = '';
    
    parts.forEach(p => {
        buildPath += '/' + p;
        const currentBuild = buildPath;
        container.innerHTML += ` <span style="opacity:0.3;"><i class="fas fa-chevron-right" style="font-size:10px;"></i></span> `;
        container.innerHTML += `<a href="#" onclick="navigatePath('${currentBuild}')" style="color:var(--info); text-decoration:none; font-weight:600;"><i class="fas fa-folder-open" style="color:var(--warning); font-size:11px;"></i> ${p}</a>`;
    });
}

function createNewFolder(e) {
    e.preventDefault();
    const folderName = document.getElementById('new-folder-name-input').value;

    fetch('../../backend/api/drive.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=create_folder&id=${currentDriveId}&path=${encodeURIComponent(currentPath)}&folder_name=${encodeURIComponent(folderName)}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            closeNewFolderModal();
            loadFiles();
        } else {
            alert('Failed to create folder: ' + data.error);
        }
    });
}

async function deleteItem(path) {
    if (!(await window.NurDialog.confirm('Are you sure you want to delete this item?', { danger: true, confirmLabel: 'Delete' }))) return;

    fetch('../../backend/api/drive.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=delete_file&id=${currentDriveId}&path=${encodeURIComponent(path)}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            loadFiles();
        } else {
            alert('Failed to delete item: ' + data.error);
        }
    });
}

let currentSharePath = '';
let currentShareName = '';

function openShareModal(path, name) {
    currentSharePath = path;
    currentShareName = name;
    document.getElementById('share-item-name').innerText = name;
    document.getElementById('shareModal').style.display = 'flex';
    document.getElementById('share-toggle').checked = false;
    document.getElementById('share-settings-area').style.display = 'none';
    document.getElementById('share-link-display').style.display = 'none';
    document.getElementById('share-type').value = 'public';
    document.getElementById('share-passcode-group').style.display = 'none';
    document.getElementById('share-passcode').value = '';

    // Fetch existing share state
    fetch(`../../backend/api/drive.php?action=get_share_info&id=${currentDriveId}&path=${encodeURIComponent(path)}`)
    .then(res => res.json())
    .then(data => {
        if (data.success && data.shared) {
            document.getElementById('share-toggle').checked = true;
            document.getElementById('share-settings-area').style.display = 'block';
            document.getElementById('share-type').value = data.share_type;
            if (data.share_type === 'password') {
                document.getElementById('share-passcode-group').style.display = 'block';
                if (data.has_passcode) {
                    document.getElementById('share-passcode').placeholder = '(Password is set - enter new to change)';
                }
            }
            document.getElementById('share-url-input').value = data.share_url;
            document.getElementById('share-link-display').style.display = 'block';
        }
    });
}

function closeShareModal() {
    document.getElementById('shareModal').style.display = 'none';
}

function toggleShareState(checked) {
    if (checked) {
        document.getElementById('share-settings-area').style.display = 'block';
    } else {
        // Revoke/Delete Share
        fetch('../../backend/api/drive.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=delete_share&id=${currentDriveId}&path=${encodeURIComponent(currentSharePath)}`
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                document.getElementById('share-settings-area').style.display = 'none';
                document.getElementById('share-link-display').style.display = 'none';
            } else {
                alert('Failed to disable share link: ' + data.error);
                document.getElementById('share-toggle').checked = true;
            }
        });
    }
}

function togglePasscodeField(type) {
    if (type === 'password') {
        document.getElementById('share-passcode-group').style.display = 'block';
    } else {
        document.getElementById('share-passcode-group').style.display = 'none';
    }
}

function saveShareSettings() {
    const shareType = document.getElementById('share-type').value;
    const passcode = document.getElementById('share-passcode').value;

    if (shareType === 'password' && !passcode && document.getElementById('share-passcode').placeholder.indexOf('set') === -1) {
        alert('Please enter a passcode.');
        return;
    }

    fetch('../../backend/api/drive.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=share_item&id=${currentDriveId}&path=${encodeURIComponent(currentSharePath)}&share_type=${shareType}&passcode=${encodeURIComponent(passcode)}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            document.getElementById('share-url-input').value = data.share_url;
            document.getElementById('share-link-display').style.display = 'block';
            alert('Share settings saved successfully.');
        } else {
            alert('Failed to save share settings: ' + data.error);
        }
    });
}

function copyShareUrl() {
    const input = document.getElementById('share-url-input');
    input.select();
    input.setSelectionRange(0, 99999);
    navigator.clipboard.writeText(input.value).then(() => {
        alert('Link copied to clipboard!');
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const urlParams = new URLSearchParams(window.location.search);
    const driveId = urlParams.get('drive_id');
    const path = urlParams.get('path');
    
    if (driveId) {
        currentDriveId = parseInt(driveId);
        currentPath = path || '/';
        
        const matchedDrive = allDrives.find(d => parseInt(d.id) === currentDriveId);
        if (matchedDrive) {
            currentDriveName = matchedDrive.name;
        } else {
            currentDriveName = 'Drive';
        }
        
        document.getElementById('explorer-actions').style.display = 'flex';
    }
    
    setViewMode(viewMode);
    updateAppModeButtons();
});
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
