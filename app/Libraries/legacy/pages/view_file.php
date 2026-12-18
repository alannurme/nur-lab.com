<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

$drive_id = isset($_GET['drive_id']) ? intval($_GET['drive_id']) : 0;
$path = isset($_GET['path']) ? $_GET['path'] : '';
$filename = basename($path);
$ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

if (!$drive_id || !$path) {
    die("Invalid request parameters.");
}

// Calculate the parent directory path
$parent_dir = str_replace('\\', '/', dirname($path));
if ($parent_dir === '.') {
    $parent_dir = '/';
}

// Generate the stream URL
$stream_url = '../../backend/api/drive.php?action=download_file&id=' . $drive_id . '&path=' . urlencode($path);

// Group file categories
$video_exts = ['mp4', 'webm', 'ogg', 'mkv', 'mov'];
$audio_exts = ['mp3', 'wav', 'ogg', 'aac', 'm4a', 'flac'];
$image_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'];
$pdf_exts = ['pdf'];
$text_exts = ['txt', 'log', 'json', 'js', 'css', 'html', 'php', 'py', 'sh', 'sql', 'xml', 'md'];

$type = 'download';
if (in_array($ext, $video_exts)) {
    $type = 'video';
} elseif (in_array($ext, $audio_exts)) {
    $type = 'audio';
} elseif (in_array($ext, $image_exts)) {
    $type = 'image';
} elseif (in_array($ext, $pdf_exts)) {
    $type = 'pdf';
} elseif (in_array($ext, $text_exts)) {
    $type = 'text';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($filename); ?> - Media File Viewer</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800;900&display=swap" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Plyr Player CSS -->
    <?php if ($type === 'video' || $type === 'audio'): ?>
        <link rel="stylesheet" href="https://cdn.plyr.io/3.7.8/plyr.css" />
    <?php endif; ?>
    <style>
        :root {
            --bg-dark: var(--bg-darker);
            --card-dark: var(--bg-card);
            --border: var(--border-color);
            --primary: var(--primary);
            --primary-glow: rgba(var(--primary-rgb), 0.25);
            --text-main: #fff;
            --text-muted: var(--text-muted);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Outfit', sans-serif;
            background: var(--bg-dark);
            color: var(--text-main);
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        /* ─── Top Header ─── */
        .viewer-header {
            height: 60px;
            background: var(--bg-card);
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 1.5rem;
            z-index: 100;
            flex-shrink: 0;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
            flex: 1;
        }

        .btn-back {
            background: var(--bg-input);
            border: 1px solid var(--border);
            color: var(--text-main);
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            flex-shrink: 0;
        }

        .btn-back:hover {
            background: var(--primary);
            border-color: var(--primary);
            color: #fff;
        }

        .file-title-wrapper { min-width: 0; overflow: hidden; }

        .file-title {
            font-size: 0.95rem;
            font-weight: 700;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            color: #fff;
        }

        .file-meta {
            font-size: 0.72rem;
            color: var(--text-muted);
            margin-top: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        .btn-action {
            padding: 8px 14px;
            background: var(--bg-input);
            border: 1px solid var(--border);
            border-radius: 10px;
            color: var(--text-main);
            font-size: 0.82rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            white-space: nowrap;
        }

        .btn-action:hover {
            background: rgba(255,255,255,0.07);
            color: #fff;
        }

        .btn-action.btn-primary-action {
            background: var(--primary);
            border-color: var(--primary);
            color: #fff;
        }

        .btn-action.btn-primary-action:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
        }

        .btn-action:disabled {
            opacity: 0.3;
            cursor: not-allowed;
        }

        /* ─── Main Workspace ─── */
        .viewer-container {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            background: var(--bg-dark);
            overflow: auto;
        }

        /* ─── Video ─── */
        .video-wrapper {
            width: 100%;
            height: 100%;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .plyr {
            width: 100% !important;
            height: 100% !important;
            max-height: calc(100vh - 60px) !important;
        }

        .plyr--full-ui.plyr--video .plyr__control--overlaid { background: rgba(var(--primary-rgb),0.95); }
        .plyr--video .plyr__control:hover { background: var(--primary) !important; }
        .plyr__control--overlaid:focus, .plyr__control--overlaid:hover { background: var(--primary) !important; }
        .plyr__menu__container [role=menuitemradio][aria-checked=true]::before { background: var(--primary); }
        .plyr--full-ui input[type=range] { color: var(--primary); }
        .plyr__control--pressed { color: var(--primary); }

        .plyr--fullscreen-active video {
            max-height: none !important;
            height: 100% !important;
            width: 100% !important;
            object-fit: contain !important;
            aspect-ratio: auto !important;
        }
        .plyr--fullscreen-active .plyr__video-wrapper {
            height: 100% !important;
            padding-bottom: 0 !important;
            aspect-ratio: auto !important;
        }

        /* ─── Audio ─── */
        .audio-wrapper {
            width: 460px;
            max-width: 90%;
            padding: 2.5rem;
            background: var(--card-dark);
            border: 1px solid var(--border);
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 20px 50px rgba(0,0,0,0.6);
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .music-disc {
            width: 140px;
            height: 140px;
            border-radius: 50%;
            background: radial-gradient(circle, var(--bg-input) 10%, var(--bg-card) 40%, var(--bg-darker) 100%);
            border: 6px solid rgba(255,255,255,0.04);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.6), 0 0 0 8px rgba(var(--primary-rgb),0.05);
            position: relative;
        }

        .music-disc i { color: var(--primary); }

        .music-disc::after {
            content: '';
            position: absolute;
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: var(--bg-dark);
            border: 3px solid var(--bg-input);
        }

        .music-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 4px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            width: 100%;
        }

        .music-artist {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-bottom: 1.5rem;
        }

        /* ─── Image ─── */
        .image-wrapper {
            max-width: 90%;
            max-height: calc(100vh - 100px);
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .image-wrapper img {
            max-width: 100%;
            max-height: calc(100vh - 100px);
            object-fit: contain;
            border-radius: 10px;
            box-shadow: 0 30px 60px rgba(0,0,0,0.8);
            border: 1px solid var(--border);
        }

        /* ─── PDF ─── */
        .pdf-wrapper { width: 100%; height: 100%; }
        .pdf-frame { width: 100%; height: 100%; border: none; }

        /* ─── Text / Code ─── */
        .text-wrapper {
            width: 90%;
            max-width: 960px;
            height: calc(100vh - 100px);
            background: var(--card-dark);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 1.5rem;
            overflow: auto;
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
        }

        .code-pre {
            font-family: 'Consolas', 'Courier New', monospace;
            color: var(--text-secondary);
            font-size: 0.88rem;
            line-height: 1.7;
            white-space: pre-wrap;
            word-break: break-all;
        }

        /* ─── Download Card ─── */
        .download-card {
            background: var(--card-dark);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 3rem 2.5rem;
            width: 420px;
            max-width: 90%;
            text-align: center;
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
        }

        .file-icon-box {
            width: 80px;
            height: 80px;
            background: var(--bg-input);
            border: 1px solid var(--border);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: var(--text-muted);
        }

        .download-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: #fff;
            margin-bottom: 6px;
            word-break: break-all;
        }

        .download-subtitle {
            font-size: 0.82rem;
            color: var(--text-muted);
            margin-bottom: 2rem;
        }

        /* ─── Animations ─── */
        @keyframes disc-spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .spin-animation { animation: disc-spin 12s linear infinite; }

        @keyframes pulse-glow {
            0%  { box-shadow: 0 10px 30px rgba(0,0,0,0.6), 0 0 0 0px rgba(var(--primary-rgb),0.12); }
            70% { box-shadow: 0 10px 30px rgba(0,0,0,0.6), 0 0 0 12px rgba(var(--primary-rgb),0); }
            100%{ box-shadow: 0 10px 30px rgba(0,0,0,0.6), 0 0 0 0px rgba(var(--primary-rgb),0); }
        }

        .pulse-shadow { animation: pulse-glow 2s infinite; }

        /* ─── Nav control buttons ─── */
        #nav-controls { gap: 8px; }
    </style>

</head>
<body>

    <!-- Header Section -->
    <header class="viewer-header">
        <div class="header-left">
            <a href="javascript:window.close();" class="btn-back" title="Close tab">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div class="file-title-wrapper">
                <div class="file-title"><?php echo htmlspecialchars($filename); ?></div>
                <div class="file-meta">Storage: Connection ID #<?php echo $drive_id; ?> &bull; Path: <?php echo htmlspecialchars($path); ?></div>
            </div>
        </div>
        <!-- Sibling Navigation Controls -->
        <div class="header-center" id="nav-controls" style="display: none; align-items: center; gap: 10px;">
            <button class="btn-action" id="btn-prev" onclick="navigateSibling(-1)">
                <i class="fas fa-chevron-left"></i> Prev
            </button>
            <button class="btn-action" id="btn-next" onclick="navigateSibling(1)">
                Next <i class="fas fa-chevron-right"></i>
            </button>
        </div>
        <div class="header-right">
            <a href="<?php echo $stream_url; ?>&download=1" class="btn-action btn-primary-action">
                <i class="fas fa-download"></i> Download File
            </a>
        </div>
    </header>

    <!-- Main Workspace Container -->
    <main class="viewer-container">

        <?php if ($type === 'video'): ?>
            <!-- Video Player -->
            <div class="video-wrapper">
                <video id="player" class="js-player" playsinline controls autoplay>
                    <source src="<?php echo $stream_url; ?>" type="video/<?php echo ($ext === 'mkv' || $ext === 'mov') ? 'mp4' : $ext; ?>">
                </video>
            </div>

        <?php elseif ($type === 'audio'): ?>
            <!-- Audio Player -->
            <div class="audio-wrapper">
                <div class="music-disc spin-animation" id="music-disc">
                    <i class="fas fa-music fa-3x"></i>
                </div>
                <h3 class="music-title"><?php echo htmlspecialchars($filename); ?></h3>
                <p class="music-artist">Audio Streaming Player</p>
                <audio id="player" class="js-player" controls autoplay src="<?php echo $stream_url; ?>"></audio>
            </div>

        <?php elseif ($type === 'image'): ?>
            <!-- Image Previewer -->
            <div class="image-wrapper">
                <img src="<?php echo $stream_url; ?>" alt="<?php echo htmlspecialchars($filename); ?>">
            </div>

        <?php elseif ($type === 'pdf'): ?>
            <!-- PDF Viewer -->
            <div class="pdf-wrapper">
                <iframe class="pdf-frame" src="<?php echo $stream_url; ?>#toolbar=0" type="application/pdf"></iframe>
            </div>

        <?php elseif ($type === 'text'): ?>
            <!-- Code/Text Viewer -->
            <div class="text-wrapper">
                <pre class="code-pre" id="text-code-container">Loading file contents...</pre>
            </div>
            <script>
                fetch('<?php echo $stream_url; ?>')
                    .then(response => {
                        if (!response.ok) throw new Error("Could not fetch text content.");
                        return response.text();
                    })
                    .then(data => {
                        document.getElementById('text-code-container').innerText = data;
                    })
                    .catch(err => {
                        document.getElementById('text-code-container').innerText = "Error loading content: " + err.message;
                    });
            </script>

        <?php else: ?>
            <!-- Default Download Card -->
            <div class="download-card">
                <div class="file-icon-box">
                    <i class="fas fa-file-arrow-down fa-3x"></i>
                </div>
                <h3 class="download-title"><?php echo htmlspecialchars($filename); ?></h3>
                <p class="download-subtitle">This file type (.<?php echo htmlspecialchars($ext); ?>) cannot be previewed directly in the browser.</p>
                <a href="<?php echo $stream_url; ?>&download=1" class="btn-action btn-primary-action" style="justify-content: center; margin: 0 auto; width: fit-content;">
                    <i class="fas fa-cloud-arrow-down"></i> Download to View Locally
                </a>
            </div>
        <?php endif; ?>

    </main>

    <!-- Plyr Library JS -->
    <?php if ($type === 'video' || $type === 'audio'): ?>
        <script src="https://cdn.plyr.io/3.7.8/plyr.polyfilled.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const player = new Plyr('#player', {
                    controls: [
                        'play-large', 'play', 'progress', 'current-time', 'duration',
                        'mute', 'volume', 'settings', 'pip', 'fullscreen'
                    ],
                    tooltips: { controls: true, seek: true }
                });

                // Control disc spin state based on audio playback state
                const disc = document.getElementById('music-disc');
                if (disc) {
                    player.on('play', () => disc.classList.add('spin-animation'));
                    player.on('pause', () => disc.classList.remove('spin-animation'));
                    player.on('ended', () => disc.classList.remove('spin-animation'));
                }
            });
        </script>
    <?php endif; ?>

    <script>
        let siblingFiles = [];
        let currentIndex = -1;
        const currentPath = <?php echo json_encode($path); ?>;
        const parentPath = <?php echo json_encode($parent_dir); ?>;
        const driveId = <?php echo $drive_id; ?>;

        document.addEventListener('DOMContentLoaded', () => {
            fetch(`../../backend/api/drive.php?action=list_files&id=${driveId}&path=${encodeURIComponent(parentPath)}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.files) {
                        // Filter sibling files to keep only files (no directories)
                        siblingFiles = data.files.filter(f => !f.is_dir);
                        
                        // Sort files matching parent list order
                        siblingFiles.sort((a, b) => a.name.localeCompare(b.name, undefined, {numeric: true, sensitivity: 'base'}));
                        
                        currentIndex = siblingFiles.findIndex(f => f.path === currentPath);
                        
                        if (siblingFiles.length > 1) {
                            document.getElementById('nav-controls').style.display = 'flex';
                            
                            const prevBtn = document.getElementById('btn-prev');
                            const nextBtn = document.getElementById('btn-next');
                            
                            if (currentIndex <= 0) {
                                prevBtn.disabled = true;
                                prevBtn.style.opacity = '0.3';
                                prevBtn.style.cursor = 'not-allowed';
                            } else {
                                prevBtn.disabled = false;
                                prevBtn.style.opacity = '1';
                                prevBtn.style.cursor = 'pointer';
                            }
                            
                            if (currentIndex >= siblingFiles.length - 1 || currentIndex === -1) {
                                nextBtn.disabled = true;
                                nextBtn.style.opacity = '0.3';
                                nextBtn.style.cursor = 'not-allowed';
                            } else {
                                nextBtn.disabled = false;
                                nextBtn.style.opacity = '1';
                                nextBtn.style.cursor = 'pointer';
                            }
                        }
                    }
                })
                .catch(err => console.error("Error loading sibling files:", err));
        });

        function navigateSibling(direction) {
            if (currentIndex === -1 || siblingFiles.length === 0) return;
            const nextIdx = currentIndex + direction;
            if (nextIdx >= 0 && nextIdx < siblingFiles.length) {
                const nextFile = siblingFiles[nextIdx];
                window.location.href = `view_file.php?drive_id=${driveId}&path=${encodeURIComponent(nextFile.path)}`;
            }
        }
    </script>
</body>
</html>
