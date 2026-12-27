<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

$page_title = "File Manager";
$current_page = "file_manager.php";

$isPicker = isset($_GET['picker']) && $_GET['picker'] == 'true';
$isEmbed = $isPicker && isset($_GET['embed']) && $_GET['embed'] == '1';
$fieldIdRaw = isset($_GET['field_id']) ? (string) $_GET['field_id'] : '';
$fieldId = htmlspecialchars($fieldIdRaw, ENT_QUOTES, 'UTF-8');

$message = '';
$error = '';

if (isset($_GET['deleted'])) {
    if ($_GET['deleted'] === '1') {
        $message = 'File deleted successfully.';
    } else {
        $error = 'File not found or could not be deleted.';
    }
}

/**
 * Media roots scanned by the File Manager (relative prefix => absolute directory).
 */
$mediaRoots = [
    'uploads'       => LEGACY_PUBLIC . 'uploads/',
    'assets/images' => LEGACY_PUBLIC . 'assets/images/',
];

if (! function_exists('fm_format_size')) {
    function fm_format_size(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }
}

if (! function_exists('fm_file_kind')) {
    function fm_file_kind(string $ext): string
    {
        $ext = strtolower($ext);
        $images   = ['jpg', 'jpeg', 'jpe', 'jfif', 'png', 'gif', 'webp', 'bmp', 'ico', 'svg', 'avif', 'apng'];
        $videos   = ['mp4', 'm4v', 'webm', 'mov', 'ogv', 'ogg', 'avi', 'mkv', '3gp', 'flv', 'wmv', 'mpeg', 'mpg'];
        $archives = ['zip', 'rar', '7z', 'tar', 'gz', 'tgz', 'bz2', 'xz'];
        $audio    = ['mp3', 'wav', 'm4a', 'aac', 'flac', 'oga'];

        if (in_array($ext, $images, true)) {
            return 'image';
        }
        if (in_array($ext, $videos, true)) {
            return 'video';
        }
        if (in_array($ext, $archives, true)) {
            return 'archive';
        }
        if (in_array($ext, $audio, true)) {
            return 'audio';
        }

        return 'file';
    }
}

if (! function_exists('fm_is_browser_video')) {
    function fm_is_browser_video(string $ext): bool
    {
        return in_array(strtolower($ext), ['mp4', 'm4v', 'webm', 'mov', 'ogv', 'ogg'], true);
    }
}

if (! function_exists('fm_magic_matches')) {
    function fm_magic_matches(string $ext, string $path): bool
    {
        $fh = @fopen($path, 'rb');
        if (! $fh) {
            return false;
        }
        $head = (string) @fread($fh, 512);
        @fclose($fh);

        switch (strtolower($ext)) {
            case 'zip':
                return str_starts_with($head, "PK\x03\x04")
                    || str_starts_with($head, "PK\x05\x06")
                    || str_starts_with($head, "PK\x07\x08");
            case 'rar':
                return str_starts_with($head, "Rar!\x1A\x07");
            case '7z':
                return str_starts_with($head, "7z\xBC\xAF\x27\x1C");
            case 'gz':
            case 'tgz':
                return str_starts_with($head, "\x1F\x8B");
            case 'tar':
                return strlen($head) >= 262 && substr($head, 257, 5) === 'ustar';
            case 'mp4':
            case 'm4v':
            case 'mov':
            case '3gp':
                $probe = substr($head, 0, 64);
                foreach (['ftyp', 'moov', 'mdat', 'wide', 'free', 'skip', 'pnot'] as $marker) {
                    if (strpos($probe, $marker) !== false) {
                        return true;
                    }
                }

                return false;
            case 'webm':
                return str_starts_with($head, "\x1A\x45\xDF\xA3");
            case 'ogv':
                return str_starts_with($head, "OggS");
        }

        return false;
    }
}

if (! function_exists('fm_validate_media_upload')) {
    /**
     * Validate an uploaded image, video or archive file.
     *
     * @return array{ext: string, type: string}|null
     */
    function fm_validate_media_upload(string $tmpPath, string $originalName, int $maxBytes, ?string &$error = null): ?array
    {
        $error = null;

        if ($tmpPath === '' || ! is_file($tmpPath)) {
            $error = 'Uploaded file is missing.';

            return null;
        }

        $size = @filesize($tmpPath);
        if ($size === false || $size <= 0) {
            $error = 'Uploaded file is empty.';

            return null;
        }

        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($ext === '') {
            $error = 'File has no extension.';

            return null;
        }

        // Images: use the shared strict image validator.
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
            $imageMax = 5 * 1024 * 1024;
            if ($size > $imageMax) {
                $error = 'Image is too large (max 5 MB).';

                return null;
            }
            $imgError = null;
            $imgExt = security_validate_image_upload($tmpPath, $originalName, $imageMax, $imgError);
            if ($imgExt === null) {
                $error = $imgError ?: 'File is not a valid image.';

                return null;
            }

            return ['ext' => $imgExt, 'type' => 'image'];
        }

        $videoMimes = [
            'mp4'  => ['video/mp4', 'video/x-m4v', 'application/mp4', 'application/octet-stream'],
            'm4v'  => ['video/x-m4v', 'video/mp4', 'application/octet-stream'],
            'webm' => ['video/webm', 'audio/webm', 'application/octet-stream'],
            'mov'  => ['video/quicktime', 'application/octet-stream'],
            'ogv'  => ['video/ogg', 'application/ogg', 'application/octet-stream'],
        ];
        $archiveMimes = [
            'zip' => ['application/zip', 'application/x-zip-compressed', 'multipart/x-zip', 'application/octet-stream'],
            'rar' => ['application/x-rar', 'application/x-rar-compressed', 'application/vnd.rar', 'application/octet-stream'],
            '7z'  => ['application/x-7z-compressed', 'application/octet-stream'],
            'tar' => ['application/x-tar', 'application/octet-stream'],
            'gz'  => ['application/gzip', 'application/x-gzip', 'application/octet-stream'],
            'tgz' => ['application/gzip', 'application/x-gzip', 'application/x-compressed-tar', 'application/octet-stream'],
        ];

        $allowedMimes = null;
        $type = '';
        if (isset($videoMimes[$ext])) {
            $allowedMimes = $videoMimes[$ext];
            $type = 'video';
        } elseif (isset($archiveMimes[$ext])) {
            $allowedMimes = $archiveMimes[$ext];
            $type = 'archive';
        } else {
            $error = 'Invalid file type. Allowed: images (JPG, PNG, WEBP, GIF), videos (MP4, WEBM, MOV, M4V, OGV) and archives (ZIP, RAR, 7Z, TAR, GZ, TGZ).';

            return null;
        }

        if ($size > $maxBytes) {
            $error = 'File is too large (max ' . round($maxBytes / 1048576, 1) . ' MB).';

            return null;
        }

        $mime = '';
        if (function_exists('finfo_open')) {
            $fi = @finfo_open(FILEINFO_MIME_TYPE);
            if ($fi) {
                $mime = (string) @finfo_file($fi, $tmpPath);
                @finfo_close($fi);
            }
        }
        if ($mime === '' && function_exists('mime_content_type')) {
            $mime = (string) @mime_content_type($tmpPath);
        }
        $mime = strtolower(trim($mime));

        if ($mime !== '' && ! in_array($mime, $allowedMimes, true)) {
            $error = 'File content does not match its extension.';

            return null;
        }

        if (! fm_magic_matches($ext, $tmpPath)) {
            $error = 'File content does not match its extension.';

            return null;
        }

        return ['ext' => $ext, 'type' => $type];
    }
}

if (! function_exists('fm_resolve_media_path')) {
    /**
     * Resolve a posted relative path (or legacy bare filename) to a safe file inside the media roots.
     *
     * @return array{rel: string, full: string, root: string, url: string}|null
     */
    function fm_resolve_media_path(string $rel, array $roots): ?array
    {
        $rel = str_replace('\\', '/', trim($rel));
        $rel = ltrim($rel, '/');

        if ($rel === '' || strpos($rel, "\0") !== false) {
            return null;
        }

        $parts = explode('/', $rel);
        foreach ($parts as $part) {
            if ($part === '' || $part === '.' || $part === '..') {
                return null;
            }
        }

        // Backward compatibility: a bare filename belonged to assets/images/.
        if (count($parts) === 1) {
            $rel = 'assets/images/' . $parts[0];
        }

        foreach ($roots as $prefix => $rootDir) {
            if (! str_starts_with($rel, $prefix . '/')) {
                continue;
            }
            $full = LEGACY_PUBLIC . $rel;
            if (! is_file($full)) {
                return null;
            }
            if (! security_path_within_root($full, $rootDir)) {
                return null;
            }

            return [
                'rel'  => $rel,
                'full' => $full,
                'root' => $rootDir,
                'url'  => SITE_URL . '/' . $rel,
            ];
        }

        return null;
    }
}

// Handle Upload (images, videos, archives)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $file = $_FILES['file'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE   => 'File exceeds the server upload limit (' . ini_get('upload_max_filesize') . ').',
            UPLOAD_ERR_FORM_SIZE  => 'File exceeds the form upload limit.',
            UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION  => 'Upload stopped by a PHP extension.',
        ];
        $error = htmlspecialchars((string) ($uploadErrors[$file['error']] ?? 'Upload failed.'), ENT_QUOTES, 'UTF-8');
    } else {
        $maxMediaBytes = 100 * 1024 * 1024;
        $uploadError = null;
        $validated = fm_validate_media_upload(
            (string) $file['tmp_name'],
            (string) $file['name'],
            $maxMediaBytes,
            $uploadError
        );

        if ($validated !== null) {
            $ext = $validated['ext'];
            $kind = $validated['type'];

            if ($kind === 'image') {
                $targetDir = $mediaRoots['assets/images'];
                $prefix = 'img';
            } elseif ($kind === 'video') {
                $targetDir = LEGACY_PUBLIC . 'uploads/videos/';
                $prefix = 'video';
            } else {
                $targetDir = LEGACY_PUBLIC . 'uploads/files/';
                $prefix = 'file';
            }

            if (! is_dir($targetDir)) {
                @mkdir($targetDir, 0755, true);
            }

            $name = security_random_filename($prefix, $ext);
            $targetPath = $targetDir . $name;

            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $message = "File uploaded successfully: " . htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
            } else {
                $error = "Failed to move uploaded file.";
            }
        } else {
            $error = htmlspecialchars((string) ($uploadError ?: 'File is not valid.'), ENT_QUOTES, 'UTF-8');
        }
    }
}

// Handle Delete (POST only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $resolved = fm_resolve_media_path((string) $_POST['delete'], $mediaRoots);
    $deleted = false;
    if ($resolved !== null && is_file($resolved['full']) && security_path_within_root($resolved['full'], $resolved['root'])) {
        $deleted = @unlink($resolved['full']);
    }

    // Persist picker params
    $params = [];
    if (isset($_POST['picker'])) {
        $params['picker'] = 'true';
        $params['field_id'] = (string) ($_POST['field_id'] ?? '');
        if (! empty($_POST['embed'])) {
            $params['embed'] = '1';
        }
    }
    $params['deleted'] = $deleted ? '1' : '0';

    header('Location: file_manager.php?' . http_build_query($params));
    exit;
}

// Collect all files from uploads/ and assets/images/ recursively.
$files = [];
foreach ($mediaRoots as $prefix => $rootDir) {
    if (! is_dir($rootDir)) {
        continue;
    }

    try {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($rootDir, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $fileInfo) {
            if (! $fileInfo->isFile()) {
                continue;
            }

            $name = $fileInfo->getFilename();
            if ($name === '' || $name[0] === '.') {
                continue;
            }

            $full = $fileInfo->getPathname();
            $subPath = ltrim(str_replace('\\', '/', substr($full, strlen($rootDir))), '/');
            $rel = $prefix . '/' . $subPath;
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

            $files[] = [
                'name'   => $name,
                'rel'    => $rel,
                'url'    => SITE_URL . '/' . $rel,
                'type'   => fm_file_kind($ext),
                'ext'    => $ext,
                'size'   => (int) $fileInfo->getSize(),
                'mtime'  => (int) $fileInfo->getMTime(),
                'folder' => trim(dirname($rel), '/'),
            ];
        }
    } catch (Throwable $e) {
        // Skip unreadable directories.
    }
}

usort($files, static function (array $a, array $b): int {
    if ($a['mtime'] !== $b['mtime']) {
        return $b['mtime'] <=> $a['mtime'];
    }

    return strcasecmp($a['name'], $b['name']);
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars((string) (function_exists('csrf_hash') ? csrf_hash() : ''), ENT_QUOTES, 'UTF-8'); ?>">
    <title><?php echo $page_title; ?> - Admin Panel</title>
    
    <?php if ($favicon = getSetting('site_favicon')): ?>
    <link rel="icon" type="image/x-icon" href="<?php echo SITE_URL . '/' . $favicon; ?>">
    <?php endif; ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/admin-style.css">
    <script src="<?php echo SITE_URL; ?>/assets/js/csrf.js"></script>
    <style>
        /* CORONA Modern Dark Theme Realignment */
        .file-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(175px, 1fr));
            gap: 1rem;
            margin-top: 1.25rem;
            width: 100%;
        }
        .file-item {
            background: rgba(15, 23, 42, 0.72);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 12px;
            overflow: hidden;
            transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
            position: relative;
            cursor: pointer;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.35);
            min-width: 0;
        }
        .file-item:hover {
            transform: translateY(-2px);
            border-color: rgba(99, 102, 241, 0.7);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.5);
        }
        .file-item:hover > .file-select-overlay {
            opacity: 1;
        }
        .file-select-overlay {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(15, 23, 42, 0.52);
            opacity: 0;
            transition: opacity 0.18s ease;
            pointer-events: none;
            z-index: 2;
        }
        .file-select-overlay span {
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: #fff;
            padding: 6px 16px;
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 700;
            box-shadow: 0 8px 20px rgba(99, 102, 241, 0.4);
        }
        .file-preview {
            position: relative;
            height: 110px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--bg-darker);
            overflow: hidden;
        }
        .file-preview img,
        .file-preview video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .file-preview--archive,
        .file-preview--audio,
        .file-preview--file {
            flex-direction: column;
            gap: 6px;
        }
        .file-kind-icon {
            font-size: 2.2rem;
            color: var(--text-muted);
            opacity: 0.85;
        }
        .file-preview--archive .file-kind-icon { color: #f59e0b; }
        .file-preview--video .file-kind-icon { color: #60a5fa; }
        .file-preview--audio .file-kind-icon { color: #a78bfa; }
        .file-type-badge {
            position: absolute;
            bottom: 6px;
            right: 6px;
            background: rgba(0, 0, 0, 0.72);
            color: #fff;
            font-size: 0.6rem;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 6px;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            pointer-events: none;
        }
        .file-item-actions {
            position: absolute;
            top: 8px;
            right: 8px;
            z-index: 4;
            display: flex;
            gap: 0.35rem;
        }
        .file-item-actions .btn-sm-icon {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            background: rgba(15, 23, 42, 0.78) !important;
            color: #f8fafc !important;
            border: 1px solid rgba(255, 255, 255, 0.16) !important;
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            transition: background 0.15s ease, border-color 0.15s ease;
            padding: 0 !important;
        }
        .file-item-actions .btn-copy:hover {
            background: #6366f1 !important;
            border-color: #818cf8 !important;
        }
        .file-item-actions .btn-delete:hover {
            background: #ef4444 !important;
            border-color: #f87171 !important;
        }
        .file-actions {
            padding: 0.6rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 0.5rem;
            background: var(--bg-card);
            border-top: 1px solid rgba(255,255,255,0.02);
        }
        .file-meta {
            display: flex;
            flex-direction: column;
            min-width: 0;
            flex: 1;
        }
        .file-name {
            font-size: 0.75rem;
            color: var(--text-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }
        .file-sub {
            font-size: 0.62rem;
            color: var(--text-muted);
            opacity: 0.75;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .btn-sm-icon {
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-size: 0.72rem;
            cursor: pointer;
            border: none;
            z-index: 10;
        }
        .btn-copy { background: rgba(var(--primary-rgb), 0.1); color: var(--primary); }
        .btn-delete { background: rgba(var(--danger-rgb), 0.1); color: var(--danger); }
        .btn-select { background: rgba(var(--success-rgb), 0.1); color: var(--success); }

        <?php if($isPicker): ?>
        .file-item { border: 1px solid rgba(255,255,255,0.08); }
        .file-item:hover { border-color: #6366f1; }
        .main-content {
            margin-left: 0 !important;
            width: 100% !important;
            max-width: none !important;
            padding: 1.25rem 1.5rem 2rem !important;
            box-sizing: border-box !important;
        }
        <?php endif; ?>
        <?php if($isEmbed): ?>
        html, body.is-embed {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            min-height: 100% !important;
            background: #080d1a !important;
        }
        body.is-embed .header-flex {
            display: flex !important;
            justify-content: space-between !important;
            align-items: center !important;
            gap: 1rem !important;
            width: 100% !important;
            margin-bottom: 1.15rem !important;
            padding-bottom: 0.9rem !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
        }
        body.is-embed .header-flex h1 { display: none; }
        body.is-embed .header-flex p { margin: 0 !important; font-size: 0.82rem !important; color: #94a3b8 !important; }
        body.is-embed .header-flex form { margin: 0 !important; flex-shrink: 0; }
        body.is-embed .header-flex .btn-primary {
            padding: 0.55rem 1.05rem !important;
            font-size: 0.82rem !important;
            border-radius: 10px !important;
            margin: 0 !important;
            white-space: nowrap !important;
        }
        <?php endif; ?>

        /* Responsiveness Overrides */
        @media (max-width: 768px) {
            .header-flex {
                flex-direction: column !important;
                align-items: flex-start !important;
                gap: 15px !important;
            }
            .header-flex form {
                width: 100% !important;
            }
            .header-flex label {
                width: 100% !important;
                text-align: center !important;
                display: block !important;
            }
        }
    </style>
</head>
<body<?php echo $isEmbed ? ' class="is-embed"' : ''; ?>>
    <?php if(!$isPicker) include dirname(__DIR__) . '/includes/header.php'; ?>
    
    <div class="main-content">
        <div class="header-flex" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <div>
                <h1 style="font-size: 2rem; margin-bottom: 0.25rem;"><?php echo $isPicker ? 'Select File' : 'File Manager'; ?></h1>
                <p style="color: var(--text-muted); font-size: 0.85rem; margin: 0;">
                    Showing <?php echo count($files); ?> file<?php echo count($files) === 1 ? '' : 's'; ?> from <code>uploads/</code> and <code>assets/images/</code>
                </p>
            </div>
            
            <form method="POST" enctype="multipart/form-data" style="display: flex; gap: 1rem;">
                <input type="file" name="file" required accept="image/jpeg,image/png,image/gif,image/webp,video/mp4,video/webm,video/quicktime,video/ogg,.zip,.rar,.7z,.tar,.gz,.tgz" style="display: none;" id="fileInput" onchange="this.form.submit()">
                <label for="fileInput" class="btn btn-primary" style="cursor: pointer;">
                    <i class="fas fa-upload"></i> Upload File
                </label>
            </form>
        </div>

        <?php if ($message): ?>
            <div style="background: rgba(var(--success-rgb), 0.1); color: var(--success); padding: 1rem; border-radius: 12px; margin-bottom: 1rem;">
                <?php echo $message; ?>
            </div>
        <?php elseif ($error): ?>
            <div style="background: rgba(var(--danger-rgb), 0.1); color: var(--danger); padding: 1rem; border-radius: 12px; margin-bottom: 1rem;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if (empty($files)): ?>
            <div style="text-align: center; padding: 3rem 1rem; color: var(--text-muted);">
                <i class="fas fa-folder-open" style="font-size: 2.5rem; opacity: 0.5; margin-bottom: 0.75rem; display: block;"></i>
                No files found in <code>uploads/</code> or <code>assets/images/</code>.
            </div>
        <?php else: ?>
        <div class="file-grid">
            <?php foreach ($files as $file): 
                $fileSafe = htmlspecialchars($file['name'], ENT_QUOTES, 'UTF-8');
                $relSafe = htmlspecialchars($file['rel'], ENT_QUOTES, 'UTF-8');
                $urlSafe = htmlspecialchars($file['url'], ENT_QUOTES, 'UTF-8');
                $folderSafe = htmlspecialchars($file['folder'], ENT_QUOTES, 'UTF-8');
                $sizeText = fm_format_size($file['size']);
                $type = $file['type'];
                $extUpper = strtoupper($file['ext'] !== '' ? $file['ext'] : 'FILE');
                $clickAction = $isPicker
                    ? 'selectFile(' . htmlspecialchars(json_encode($file['rel']), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($file['url']), ENT_QUOTES, 'UTF-8') . ')'
                    : 'window.open(' . htmlspecialchars(json_encode($file['url']), ENT_QUOTES, 'UTF-8') . ', \'_blank\', \'noopener\')';
            ?>
            <div class="file-item" title="<?php echo $relSafe; ?> (<?php echo htmlspecialchars($sizeText, ENT_QUOTES, 'UTF-8'); ?>)" onclick="<?php echo $clickAction; ?>">
                <div class="file-preview file-preview--<?php echo htmlspecialchars($type, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php if ($type === 'image'): ?>
                        <img src="<?php echo $urlSafe; ?>" alt="<?php echo $fileSafe; ?>" loading="lazy">
                    <?php elseif ($type === 'video' && fm_is_browser_video($file['ext'])): ?>
                        <video src="<?php echo $urlSafe; ?>" muted preload="metadata" playsinline></video>
                        <span class="file-type-badge"><i class="fas fa-play"></i> <?php echo htmlspecialchars($extUpper, ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php elseif ($type === 'video'): ?>
                        <i class="fas fa-file-video file-kind-icon"></i>
                        <span class="file-type-badge"><?php echo htmlspecialchars($extUpper, ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php elseif ($type === 'archive'): ?>
                        <i class="fas fa-file-zipper file-kind-icon"></i>
                        <span class="file-type-badge"><?php echo htmlspecialchars($extUpper, ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php elseif ($type === 'audio'): ?>
                        <i class="fas fa-file-audio file-kind-icon"></i>
                        <span class="file-type-badge"><?php echo htmlspecialchars($extUpper, ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php else: ?>
                        <i class="fas fa-file file-kind-icon"></i>
                        <span class="file-type-badge"><?php echo htmlspecialchars($extUpper, ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php endif; ?>
                    <div class="file-item-actions" onclick="event.stopPropagation()">
                        <?php if(!$isPicker): ?>
                        <button class="btn-sm-icon btn-copy" onclick="copyUrl(<?php echo htmlspecialchars(json_encode($file['url']), ENT_QUOTES, 'UTF-8'); ?>)" title="Copy URL">
                            <i class="fas fa-link"></i>
                        </button>
                        <?php endif; ?>
                        <form method="post" style="display:inline;" onsubmit="return confirm('Delete this file?')">
                            <input type="hidden" name="delete" value="<?php echo $relSafe; ?>">
                            <?php if ($isPicker): ?>
                                <input type="hidden" name="picker" value="true">
                                <input type="hidden" name="field_id" value="<?php echo htmlspecialchars($fieldIdRaw, ENT_QUOTES, 'UTF-8'); ?>">
                                <?php if ($isEmbed): ?><input type="hidden" name="embed" value="1"><?php endif; ?>
                            <?php endif; ?>
                            <button type="submit" class="btn-sm-icon btn-delete" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <div class="file-actions">
                    <div class="file-meta">
                        <span class="file-name" title="<?php echo $relSafe; ?>"><?php echo $fileSafe; ?></span>
                        <span class="file-sub" title="<?php echo $folderSafe; ?>"><?php echo $folderSafe; ?> &middot; <?php echo htmlspecialchars($sizeText, ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                </div>
                <?php if($isPicker): ?>
                <div class="file-select-overlay">
                    <span><i class="fas fa-check"></i> Select</span>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <script>
    function copyUrl(url) {
        navigator.clipboard.writeText(url).then(() => {
            alert('URL copied to clipboard!');
        });
    }

    <?php if($isPicker): ?>
    function selectFile(relativePath, fullUrl) {
        var fieldId = <?php echo json_encode($fieldIdRaw, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
        var parentWin = null;
        try {
            if (window.parent && window.parent !== window && window.parent.updateFileField) {
                parentWin = window.parent;
            }
        } catch (e) {}
        if (parentWin) {
            parentWin.updateFileField(fieldId, relativePath, fullUrl);
            if (parentWin.svcCloseFilePicker) { parentWin.svcCloseFilePicker(); }
            return;
        }
        if (window.opener && window.opener.updateFileField) {
            window.opener.updateFileField(fieldId, relativePath, fullUrl);
            window.close();
        } else {
            alert('Parent window not found. Please select mostly manually.');
        }
    }
    <?php endif; ?>
    </script>
<?php $toastJsV = @filemtime(LEGACY_PUBLIC . 'assets/js/toast.js') ?: time(); ?>
<script src="<?php echo SITE_URL; ?>/assets/js/toast.js?v=<?php echo $toastJsV; ?>"></script>
</body>
</html>
