<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

$page_title = "File Manager";
$current_page = "file_manager.php";
$uploadDir = LEGACY_PUBLIC . '/assets/images/';
$webPath = SITE_URL . '/assets/images/';

$message = '';
$error = '';
$isPicker = isset($_GET['picker']) && $_GET['picker'] == 'true';
$isEmbed = $isPicker && isset($_GET['embed']) && $_GET['embed'] == '1';
$fieldId = isset($_GET['field_id']) ? htmlspecialchars($_GET['field_id']) : '';

// Handle Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $file = $_FILES['file'];
    if ($file['error'] === UPLOAD_ERR_OK) {
        $uploadError = null;
        $ext = security_validate_image_upload(
            (string) $file['tmp_name'],
            (string) $file['name'],
            5 * 1024 * 1024,
            $uploadError
        );
        if ($ext !== null) {
            $name = security_random_filename('img', $ext);
            $targetPath = $uploadDir . $name;
            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $message = "File uploaded successfully: " . htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
            } else {
                $error = "Failed to move uploaded file.";
            }
        } else {
            $error = htmlspecialchars((string) ($uploadError ?: 'File is not a valid image.'), ENT_QUOTES, 'UTF-8');
        }
    }
}

// Handle Delete (POST only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $fileToDelete = basename((string) $_POST['delete']);
    $fullPath = $uploadDir . $fileToDelete;
    if ($fileToDelete !== '' && file_exists($fullPath) && is_file($fullPath) && security_path_within_root($fullPath, $uploadDir)) {
        unlink($fullPath);
        $message = "File deleted successfully.";
        // Persist picker params
        $redirectUrl = 'file_manager.php';
        if (isset($_POST['picker'])) {
            $redirectUrl .= '?picker=true&field_id=' . urlencode((string) ($_POST['field_id'] ?? ''));
            if ($isEmbed) {
                $redirectUrl .= '&embed=1';
            }
        }
        echo "<script>window.location.href=" . json_encode($redirectUrl) . ";</script>";
        exit;
    }
}

// Get Files
$files = [];
if (file_exists($uploadDir)) {
    $scanned_files = scandir($uploadDir);
    foreach ($scanned_files as $file) {
        if ($file !== '.' && $file !== '..') {
            $files[] = $file;
        }
    }
}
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
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 1.25rem;
            margin-top: 1.5rem;
        }
        .file-item {
            background: var(--bg-card);
            border: 1px solid rgba(255,255,255,0.02);
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.2s ease;
            position: relative;
            cursor: pointer;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.4);
        }
        .file-item:hover {
            transform: translateY(-3px);
            border-color: var(--primary);
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.55);
        }
        .file-preview {
            height: 110px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--bg-darker);
            overflow: hidden;
        }
        .file-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .file-actions {
            padding: 0.6rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--bg-card);
            border-top: 1px solid rgba(255,255,255,0.02);
        }
        .file-name {
            font-size: 0.75rem;
            color: var(--text-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 80px;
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
        .file-item { border: 2px solid transparent; }
        .file-item:hover { border-color: var(--success); }
        .main-content { margin-left: 0 !important; padding: 1.25rem !important; }
        <?php endif; ?>
        <?php if($isEmbed): ?>
        body.is-embed .header-flex { justify-content: flex-end !important; margin-bottom: 1rem !important; }
        body.is-embed .header-flex h1 { display: none; }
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
            <h1 style="font-size: 2rem;"><?php echo $isPicker ? 'Select Image' : 'File Manager'; ?></h1>
            
            <form method="POST" enctype="multipart/form-data" style="display: flex; gap: 1rem;">
                <input type="file" name="file" required style="display: none;" id="fileInput" onchange="this.form.submit()">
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
        
        <div class="file-grid">
            <?php foreach ($files as $file): 
                $fileUrl = $webPath . $file;
                $relativePath = 'assets/images/' . $file;
                $fileSafe = htmlspecialchars($file, ENT_QUOTES, 'UTF-8');
            ?>
            <div class="file-item" onclick="<?php echo $isPicker ? 'selectFile(' . htmlspecialchars(json_encode($relativePath), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($fileUrl), ENT_QUOTES, 'UTF-8') . ')' : ''; ?>">
                <div class="file-preview">
                    <img src="<?php echo htmlspecialchars($fileUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo $fileSafe; ?>">
                </div>
                <div class="file-actions">
                    <span class="file-name" title="<?php echo $fileSafe; ?>"><?php echo $fileSafe; ?></span>
                    <div style="display: flex; gap: 0.5rem;" onclick="event.stopPropagation()">
                        <?php if(!$isPicker): ?>
                        <button class="btn-sm-icon btn-copy" onclick="copyUrl(<?php echo htmlspecialchars(json_encode($fileUrl), ENT_QUOTES, 'UTF-8'); ?>)" title="Copy URL">
                            <i class="fas fa-link"></i>
                        </button>
                        <?php endif; ?>
                        
                        <form method="post" style="display:inline;" onsubmit="return confirm('Delete this file?')">
                            <input type="hidden" name="delete" value="<?php echo $fileSafe; ?>">
                            <?php if ($isPicker): ?>
                                <input type="hidden" name="picker" value="true">
                                <input type="hidden" name="field_id" value="<?php echo htmlspecialchars($fieldId, ENT_QUOTES, 'UTF-8'); ?>">
                                <?php if ($isEmbed): ?><input type="hidden" name="embed" value="1"><?php endif; ?>
                            <?php endif; ?>
                            <button type="submit" class="btn-sm-icon btn-delete" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <?php if($isPicker): ?>
                <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,0.5); opacity: 0; transition: opacity 0.2s;">
                    <span class="btn btn-primary btn-sm">Select</span>
                </div>
                <style>.file-item:hover > div:last-child { opacity: 1; }</style>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
    function copyUrl(url) {
        navigator.clipboard.writeText(url).then(() => {
            alert('URL copied to clipboard!');
        });
    }

    <?php if($isPicker): ?>
    function selectFile(relativePath, fullUrl) {
        var fieldId = '<?php echo $fieldId; ?>';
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
