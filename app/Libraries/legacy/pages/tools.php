<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/models/Tool.php';
require_once dirname(__DIR__) . '/models/Category.php';

$toolModel = new Tool();
$categoryModel = new Category();
$page_title = "Tools Management";
$current_page = "tools.php";

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$edit_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$success_msg = "";
$error_msg = "";

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'toggle' && isset($_POST['id'])) {
            $toolModel->toggleActive($_POST['id']);
            $success_msg = "Tool status updated successfully.";
        } elseif ($_POST['action'] === 'delete' && isset($_POST['id'])) {
            $toolModel->deleteTool($_POST['id']);
            $success_msg = "Tool deleted successfully.";
        } elseif ($_POST['action'] === 'save_tool') {
            $image = $_POST['existing_image'] ?? '';
            
            // Handle image upload
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = LEGACY_PUBLIC . 'uploads/tools/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                $uploadError = null;
                $file_extension = security_validate_image_upload(
                    (string) $_FILES['image']['tmp_name'],
                    (string) $_FILES['image']['name'],
                    5 * 1024 * 1024,
                    $uploadError
                );
                if ($file_extension !== null) {
                    $file_name = security_random_filename('tool', $file_extension);
                    $target_path = $upload_dir . $file_name;
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
                        $image = 'uploads/tools/' . $file_name;
                    }
                } else {
                    $error_msg = (string) ($uploadError ?: 'Invalid image file.');
                }
            }

            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $_POST['title']))) . '-' . time();
            $data = [
                'title' => $_POST['title'],
                'slug' => $slug,
                'description' => '', 
                'short_description' => '',
                'icon' => $_POST['icon'],
                'image' => $image,
                'price' => $_POST['price'] ?? 0,
                'category_id' => $_POST['category_id'] ?? null,
                'external_url' => $_POST['external_url'] ?? '',
                'status' => isset($_POST['is_active']) ? 'active' : 'inactive',
                'display_order' => (int)($_POST['display_order'] ?? 0)
            ];
            
            if ($edit_id > 0) {
                if ($toolModel->updateTool($edit_id, $data)) {
                    $success_msg = "Tool updated successfully.";
                    $action = 'list';
                } else {
                    $error_msg = "Failed to update tool.";
                }
            } else {
                if ($toolModel->createTool($data)) {
                    $success_msg = "Tool created successfully.";
                    $action = 'list';
                } else {
                    $error_msg = "Failed to create tool. (Note: Slug must be unique)";
                }
            }
        } elseif ($_POST['action'] === 'update_order' && isset($_POST['order'])) {
            $order = $_POST['order'];
            if ($toolModel->updateToolOrder($order)) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false]);
            }
            exit;
        }
    }
}

$tools = $toolModel->getAllTools();
$categories = $categoryModel->getAllCategories('tool', true);
$edit_tool = null;
if ($action === 'edit' && $edit_id > 0) {
    foreach ($tools as $t) {
        if ($t['id'] == $edit_id) {
            $edit_tool = $t;
            break;
        }
    }
}

$isEdit = ($action === 'edit' && !empty($edit_tool));
$currentIcon = $isEdit ? trim((string)($edit_tool['icon'] ?? '')) : 'fa-tools';
if ($currentIcon === '') {
    $currentIcon = 'fa-tools';
}
$iconPreviewClass = $currentIcon;
if (!preg_match('/\b(fas|fa-solid|fab|fa-brands|far|fa-regular)\b/', $iconPreviewClass)) {
    $iconPreviewClass = 'fas ' . $iconPreviewClass;
}
$existingImage = ($isEdit && !empty($edit_tool['image'])) ? $edit_tool['image'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
<meta name="csrf-token" content="<?php echo htmlspecialchars((string) (function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>">
<script src="<?php echo defined('SITE_URL') ? SITE_URL : ''; ?>/assets/js/csrf.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Admin Panel</title>
    
    <?php if ($favicon = getSetting('site_favicon')): ?>
    <link rel="icon" type="image/x-icon" href="<?php echo SITE_URL . '/' . $favicon; ?>">
    <?php endif; ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/admin-style.css?v=<?php echo time(); ?>">
<?php $toastCssV = @filemtime(LEGACY_PUBLIC . 'assets/css/toast.css') ?: time(); ?>
<link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/toast.css?v=<?php echo $toastCssV; ?>">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    <style>
        .ui-sortable-helper {
            display: table;
            background: var(--bg-card);
            box-shadow: 0 5px 20px rgba(0,0,0,0.5);
            border: 1px solid var(--primary);
        }
        .drag-handle {
            cursor: move;
            color: var(--text-muted);
            padding: 0.4rem 0.6rem;
            transition: color 0.2s;
        }
        .drag-handle:hover { color: var(--primary); }

        /* Form label style */
        .field-label {
            display: block;
            margin-bottom: 0.4rem;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
        }

        /* Table action buttons */
        .tbl-actions { display: flex; gap: 6px; }
        .btn-icon-sm {
            width: 30px; height: 30px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-size: 0.75rem;
            border: none;
            cursor: pointer;
        }

        /* CORONA status badge */
        .badge-active   { background: rgba(var(--success-rgb),0.1);  color: var(--success); padding: 2px 8px; border-radius: 10px; font-size: 0.75rem; }
        .badge-inactive { background: rgba(var(--text-muted-rgb),0.1); color: var(--text-muted); padding: 2px 8px; border-radius: 10px; font-size: 0.75rem; }
        .badge-category { background: rgba(var(--primary-rgb),0.1); color: var(--primary); padding: 2px 8px; border-radius: 10px; font-size: 0.75rem; }

        /* ===== Tools Add / Edit Page ===== */
        .tool-page {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            color: var(--text-primary);
            width: 100%;
        }
        .tool-page *,
        .tool-page *::before,
        .tool-page *::after { box-sizing: border-box; }

        .tool-page-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 1.25rem;
            flex-wrap: wrap;
            margin-bottom: 1.6rem;
        }
        .tool-eyebrow {
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--primary);
            margin-bottom: 6px;
        }
        .tool-eyebrow span { opacity: 0.5; margin: 0 4px; }
        .tool-page-title {
            font-size: 1.8rem;
            font-weight: 800;
            color: var(--text-primary);
            margin: 0;
            letter-spacing: -0.5px;
            line-height: 1.2;
        }
        .tool-page-subtitle {
            color: var(--text-muted);
            margin: 6px 0 0;
            font-size: 0.88rem;
            max-width: 640px;
            line-height: 1.55;
        }
        .tool-head-actions {
            display: flex;
            gap: 0.6rem;
            flex-wrap: wrap;
            align-items: center;
        }

        .tool-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 0.65rem 1.15rem;
            border-radius: 12px;
            border: 1px solid transparent;
            font-family: inherit;
            font-size: 0.85rem;
            font-weight: 600;
            line-height: 1.2;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
            transition: transform 0.2s ease, background 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease, color 0.2s ease;
        }
        .tool-btn i { font-size: 0.85em; }
        .tool-btn-primary {
            background: var(--gradient-primary);
            border-color: rgba(165, 180, 252, 0.25);
            color: #fff !important;
            box-shadow: 0 10px 24px -10px rgba(var(--primary-rgb), 0.75), inset 0 1px 0 rgba(255, 255, 255, 0.18);
        }
        .tool-btn-primary:hover {
            transform: translateY(-2px);
            filter: brightness(1.08);
            color: #fff !important;
            box-shadow: 0 16px 32px -12px rgba(var(--primary-rgb), 0.85), inset 0 1px 0 rgba(255, 255, 255, 0.22);
        }
        .tool-btn-secondary {
            background: rgba(148, 163, 184, 0.08);
            border-color: rgba(148, 163, 184, 0.18);
            color: var(--text-secondary) !important;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.05);
        }
        .tool-btn-secondary:hover {
            background: rgba(148, 163, 184, 0.16);
            border-color: rgba(165, 180, 252, 0.35);
            color: var(--text-primary) !important;
            transform: translateY(-2px);
        }
        .tool-btn-block { width: 100%; }
        html[data-theme="light"] .tool-btn-secondary {
            background: rgba(15, 23, 42, 0.05);
            border-color: rgba(15, 23, 42, 0.14);
            color: #334155 !important;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.8);
        }
        html[data-theme="light"] .tool-btn-secondary:hover {
            background: rgba(99, 102, 241, 0.10);
            border-color: rgba(99, 102, 241, 0.35);
            color: #0f172a !important;
        }

        .tool-form-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 300px;
            gap: 1.5rem;
            align-items: start;
            max-width: none;
        }
        .tool-form-main {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            min-width: 0;
        }
        .tool-form-side {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            position: sticky;
            top: 1rem;
        }

        body .main-content .tool-card {
            padding: 1.5rem !important;
            margin-bottom: 0 !important;
            min-width: 0;
        }
        .tool-card-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 1.25rem;
            padding-bottom: 0.9rem;
            border-bottom: 1px solid var(--border-color);
        }
        .tool-card-head h2 {
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .tool-card-head h2 i { color: var(--primary); }
        html[data-theme="light"] .tool-card-head { border-bottom-color: rgba(15, 23, 42, 0.08); }

        .tool-field { margin-bottom: 1.15rem; }
        .tool-field:last-child { margin-bottom: 0; }
        .tool-field label.field-label {
            display: block;
            margin-bottom: 6px;
            font-size: 0.72rem !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.08em !important;
            color: var(--text-muted) !important;
        }
        html[data-theme="light"] .tool-field label.field-label { color: #475569 !important; }
        .tool-req { color: var(--danger); }
        .tool-hint {
            display: block;
            color: var(--text-muted);
            font-size: 0.76rem;
            margin-top: 6px;
            line-height: 1.4;
        }
        .tool-hint code {
            background: rgba(var(--primary-rgb), 0.12);
            color: #a5b4fc;
            padding: 1px 5px;
            border-radius: 5px;
            font-size: 0.72rem;
        }
        html[data-theme="light"] .tool-hint code { color: #4338ca; }

        .tool-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
            margin-bottom: 1.15rem;
        }
        .tool-grid-2:last-child { margin-bottom: 0; }
        .tool-grid-2 > .tool-field { margin-bottom: 0; }

        /* Select with custom arrow */
        .tool-select-wrap { position: relative; }
        body .main-content .tool-select-wrap select.form-control {
            appearance: none !important;
            -webkit-appearance: none !important;
            padding-right: 2.6rem !important;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2393a0bd' stroke-width='2'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19 9l-7 7-7-7'/%3E%3C/svg%3E") !important;
            background-repeat: no-repeat !important;
            background-position: right 1rem center !important;
            background-size: 1rem !important;
            cursor: pointer;
        }
        html[data-theme="light"] body .main-content .tool-select-wrap select.form-control {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%23475569' stroke-width='2'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19 9l-7 7-7-7'/%3E%3C/svg%3E") !important;
        }

        /* Inputs with prefix icon / currency */
        .tool-input-affix { position: relative; }
        .tool-input-affix .tool-affix,
        .tool-input-affix > i {
            position: absolute;
            left: 0.95rem;
            top: 50%;
            transform: translateY(-50%);
            font-size: 0.85rem;
            color: var(--text-muted);
            pointer-events: none;
            z-index: 1;
        }
        .tool-input-affix .tool-affix { font-weight: 700; font-size: 1.05rem; line-height: 1; }
        body .main-content .tool-input-affix .form-control { padding-left: 2.35rem !important; }

        /* Icon field with live preview */
        .tool-icon-row { display: flex; align-items: center; gap: 0.65rem; }
        .tool-icon-preview {
            width: 42px;
            height: 42px;
            flex-shrink: 0;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(var(--primary-rgb), 0.12);
            border: 1px solid rgba(var(--primary-rgb), 0.22);
            color: var(--primary);
            font-size: 1.05rem;
        }
        html[data-theme="light"] .tool-icon-preview { color: #4f46e5; }
        .tool-icon-row .form-control { flex: 1; min-width: 0; }

        /* Thumbnail upload dropzone */
        .tool-upload {
            position: relative;
            border: 1.5px dashed rgba(148, 163, 184, 0.35);
            border-radius: 12px;
            background: rgba(148, 163, 184, 0.04);
            transition: border-color 0.2s ease, background 0.2s ease;
            overflow: hidden;
        }
        .tool-upload:hover,
        .tool-upload.is-dragover {
            border-color: var(--primary);
            background: rgba(var(--primary-rgb), 0.08);
        }
        .tool-file-input {
            position: absolute !important;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
            z-index: 2;
            margin: 0;
            padding: 0;
            border: 0;
        }
        .tool-upload-body {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.8rem 0.9rem;
            min-height: 68px;
        }
        .tool-upload-icon {
            width: 38px;
            height: 38px;
            flex-shrink: 0;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(var(--primary-rgb), 0.12);
            color: var(--primary);
            font-size: 0.95rem;
        }
        .tool-upload-copy {
            display: flex;
            flex-direction: column;
            gap: 2px;
            min-width: 0;
        }
        .tool-upload-copy strong {
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--text-primary);
        }
        .tool-upload-copy span {
            font-size: 0.72rem;
            color: var(--text-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        html[data-theme="light"] .tool-upload {
            border-color: rgba(15, 23, 42, 0.18);
            background: rgba(15, 23, 42, 0.02);
        }
        html[data-theme="light"] .tool-upload:hover,
        html[data-theme="light"] .tool-upload.is-dragover {
            border-color: var(--primary);
            background: rgba(99, 102, 241, 0.06);
        }

        .tool-thumb-preview {
            margin-top: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.5rem;
            border-radius: 12px;
            border: 1px solid var(--border-color);
            background: rgba(var(--text-muted-rgb), 0.05);
        }
        .tool-thumb-preview.is-empty { display: none; }
        .tool-thumb-preview img {
            width: 92px;
            height: 64px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            display: block;
            background: rgba(var(--text-muted-rgb), 0.08);
        }
        .tool-thumb-preview span {
            font-size: 0.74rem;
            color: var(--text-muted);
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        html[data-theme="light"] .tool-thumb-preview {
            border-color: rgba(15, 23, 42, 0.1);
            background: rgba(15, 23, 42, 0.02);
        }
        html[data-theme="light"] .tool-thumb-preview img { border-color: rgba(15, 23, 42, 0.1); }

        /* Active status switch */
        .tool-switch {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 0.85rem 0.95rem;
            border-radius: 12px;
            border: 1px solid rgba(var(--primary-rgb), 0.16);
            background: rgba(var(--primary-rgb), 0.06);
            cursor: pointer;
            user-select: none;
            margin-bottom: 1.25rem;
            transition: border-color 0.2s ease, background 0.2s ease;
        }
        .tool-switch:hover { border-color: rgba(var(--primary-rgb), 0.35); }
        .tool-switch-text {
            display: flex;
            flex-direction: column;
            gap: 2px;
            min-width: 0;
        }
        .tool-switch-text strong {
            font-size: 0.86rem;
            font-weight: 600;
            color: var(--text-primary);
        }
        .tool-switch-text small {
            font-size: 0.73rem;
            color: var(--text-muted);
            line-height: 1.35;
        }
        .tool-switch input[type="checkbox"] {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
            pointer-events: none;
        }
        .tool-switch-track {
            position: relative;
            width: 44px;
            height: 24px;
            flex-shrink: 0;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.35);
            transition: background 0.2s ease;
        }
        .tool-switch-thumb {
            position: absolute;
            top: 3px;
            left: 3px;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: #fff;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.3);
            transition: transform 0.2s ease;
        }
        .tool-switch input[type="checkbox"]:checked ~ .tool-switch-track { background: var(--primary); }
        .tool-switch input[type="checkbox"]:checked ~ .tool-switch-track .tool-switch-thumb { transform: translateX(20px); }
        .tool-switch input[type="checkbox"]:focus-visible ~ .tool-switch-track {
            box-shadow: 0 0 0 3px rgba(var(--primary-rgb), 0.3);
        }
        html[data-theme="light"] .tool-switch {
            background: rgba(99, 102, 241, 0.06);
            border-color: rgba(99, 102, 241, 0.18);
        }
        html[data-theme="light"] .tool-switch-track { background: rgba(15, 23, 42, 0.2); }
        html[data-theme="light"] .tool-switch input[type="checkbox"]:checked ~ .tool-switch-track { background: var(--primary); }

        .tool-form-actions {
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
            margin-top: 1.25rem;
        }

        /* Mobile responsive */
        @media (max-width: 1200px) {
            .tool-form-grid { grid-template-columns: minmax(0, 1fr); }
            .tool-form-side { position: static; }
        }
        @media (max-width: 768px) {
            .header-flex { flex-direction: column !important; align-items: flex-start !important; gap: 10px !important; }
            .header-flex > div { width: 100% !important; }
            .header-flex > div > a { width: 100% !important; display: block !important; text-align: center !important; }
            form { max-width: 100% !important; }
            .admin-card { padding: 1rem !important; }
        }
        @media (max-width: 640px) {
            .tool-grid-2 { grid-template-columns: minmax(0, 1fr); }
            .tool-page-head { flex-direction: column; align-items: stretch; }
            .tool-head-actions .tool-btn { width: 100%; }
            .tool-page-title { font-size: 1.5rem; }
            body .main-content .tool-card { padding: 1.1rem !important; }
        }
    </style>
</head>
<body>
    <?php include dirname(__DIR__) . '/includes/sidebar.php'; ?>
    
    <div class="main-content">
        <?php if ($success_msg): ?>
            <div style="background: rgba(var(--success-rgb),0.1); color: var(--success); padding: 0.85rem 1rem; border-radius: 12px; margin-bottom: 1.5rem; border: 1px solid rgba(var(--success-rgb),0.15); font-size: 0.9rem;">
                <i class="fas fa-check-circle"></i> <?php echo $success_msg; ?>
            </div>
        <?php endif; ?>

        <?php if ($error_msg): ?>
            <div style="background: rgba(var(--danger-rgb),0.1); color: var(--danger); padding: 0.85rem 1rem; border-radius: 12px; margin-bottom: 1.5rem; border: 1px solid rgba(var(--danger-rgb),0.15); font-size: 0.9rem;">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error_msg; ?>
            </div>
        <?php endif; ?>

        <?php if ($action === 'add' || $action === 'edit'): ?>
            <div class="tool-page">
                <div class="tool-page-head">
                    <div>
                        <div class="tool-eyebrow">Tools Manager <span>/</span> <?php echo $isEdit ? 'Edit Tool' : 'New Tool'; ?></div>
                        <h1 class="tool-page-title"><?php echo $isEdit ? 'Edit Tool' : 'Add New Tool'; ?></h1>
                        <p class="tool-page-subtitle"><?php echo $isEdit
                            ? 'Update the tool details, icon, thumbnail and visibility settings.'
                            : 'Create a new free tool card with title, category, icon, thumbnail and a direct link.'; ?></p>
                    </div>
                    <div class="tool-head-actions">
                        <a href="tools.php" class="tool-btn tool-btn-secondary"><i class="fas fa-arrow-left"></i> Back to List</a>
                    </div>
                </div>

                <form class="tool-form-grid" action="tools.php<?php echo $edit_id ? '?id=' . $edit_id : ''; ?>" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="save_tool">

                    <div class="tool-form-main">
                        <div class="admin-card tool-card">
                            <div class="tool-card-head">
                                <h2><i class="fas fa-circle-info"></i> Tool Details</h2>
                            </div>

                            <div class="tool-field">
                                <label for="tool-title" class="field-label">Tool Title <span class="tool-req">*</span></label>
                                <input type="text" name="title" id="tool-title" class="form-control" value="<?php echo $isEdit ? htmlspecialchars($edit_tool['title']) : ''; ?>" placeholder="e.g., QR Code Generator" required>
                                <span class="tool-hint">This name appears on the tool card and listing page.</span>
                            </div>

                            <div class="tool-grid-2">
                                <div class="tool-field">
                                    <label for="tool-category" class="field-label">Category <span class="tool-req">*</span></label>
                                    <div class="tool-select-wrap">
                                        <select name="category_id" id="tool-category" class="form-control" required>
                                            <option value="">Select Category</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?php echo htmlspecialchars($cat['id']); ?>" <?php echo ($isEdit && $edit_tool['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($cat['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="tool-field">
                                    <label for="tool-price" class="field-label">Price (৳)</label>
                                    <div class="tool-input-affix">
                                        <span class="tool-affix">৳</span>
                                        <input type="number" step="0.01" min="0" name="price" id="tool-price" class="form-control" value="<?php echo $isEdit ? htmlspecialchars($edit_tool['price']) : '0'; ?>" placeholder="0.00">
                                    </div>
                                    <span class="tool-hint">Use 0 for a free tool.</span>
                                </div>
                            </div>

                            <div class="tool-field">
                                <label for="tool-url" class="field-label">Direct URL / External URL <span class="tool-req">*</span></label>
                                <div class="tool-input-affix">
                                    <i class="fas fa-link"></i>
                                    <input type="url" name="external_url" id="tool-url" class="form-control" value="<?php echo $isEdit ? htmlspecialchars($edit_tool['external_url'] ?? '') : ''; ?>" placeholder="https://example.com/tool" required>
                                </div>
                                <span class="tool-hint">Visitors will be redirected to this link when they open the tool.</span>
                            </div>
                        </div>

                        <div class="admin-card tool-card">
                            <div class="tool-card-head">
                                <h2><i class="fas fa-icons"></i> Icon &amp; Thumbnail</h2>
                            </div>

                            <div class="tool-grid-2">
                                <div class="tool-field">
                                    <label for="tool-icon" class="field-label">Icon (FontAwesome Class) <span class="tool-req">*</span></label>
                                    <div class="tool-icon-row">
                                        <span class="tool-icon-preview" id="toolIconPreview"><i class="<?php echo htmlspecialchars($iconPreviewClass); ?>"></i></span>
                                        <input type="text" name="icon" id="tool-icon" class="form-control" value="<?php echo htmlspecialchars($currentIcon); ?>" placeholder="e.g. fa-qrcode" required>
                                    </div>
                                    <span class="tool-hint">Font Awesome class, e.g. <code>fa-qrcode</code>, <code>fa-calculator</code>.</span>
                                </div>

                                <div class="tool-field">
                                    <label for="tool-image" class="field-label">Tool Image (Thumbnail)</label>
                                    <div class="tool-upload" id="toolUploadBox">
                                        <input type="file" name="image" id="tool-image" class="tool-file-input" accept="image/*">
                                        <div class="tool-upload-body">
                                            <span class="tool-upload-icon"><i class="fas fa-cloud-arrow-up"></i></span>
                                            <div class="tool-upload-copy">
                                                <strong id="toolUploadTitle"><?php echo $existingImage ? 'Replace image' : 'Click to upload'; ?></strong>
                                                <span id="toolUploadName"><?php echo $existingImage ? htmlspecialchars(basename($existingImage)) : 'PNG, JPG or WEBP — 800×600px'; ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <?php if ($existingImage): ?>
                                        <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($existingImage); ?>">
                                    <?php endif; ?>
                                    <div class="tool-thumb-preview<?php echo $existingImage ? '' : ' is-empty'; ?>" id="toolThumbPreview">
                                        <img src="<?php echo $existingImage ? htmlspecialchars(SITE_URL . '/' . ltrim($existingImage, '/')) : ''; ?>" alt="Thumbnail preview" id="toolThumbImg">
                                        <span><i class="fas fa-image"></i> Image preview</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tool-form-side">
                        <div class="admin-card tool-card">
                            <div class="tool-card-head">
                                <h2><i class="fas fa-sliders"></i> Publish</h2>
                            </div>

                            <label class="tool-switch" for="tool-is-active">
                                <span class="tool-switch-text">
                                    <strong>Active Status</strong>
                                    <small>Visible on the website immediately.</small>
                                </span>
                                <input type="checkbox" name="is_active" id="tool-is-active" <?php echo (!$isEdit || $edit_tool['status'] == 'active') ? 'checked' : ''; ?>>
                                <span class="tool-switch-track" aria-hidden="true"><span class="tool-switch-thumb"></span></span>
                            </label>

                            <div class="tool-form-actions">
                                <button type="submit" class="tool-btn tool-btn-primary tool-btn-block">
                                    <i class="fas fa-save"></i> <?php echo $isEdit ? 'Update Tool' : 'Create Tool'; ?>
                                </button>
                                <a href="tools.php" class="tool-btn tool-btn-secondary tool-btn-block">
                                    <i class="fas fa-xmark"></i> Cancel
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="header-flex" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                <h1 style="font-size: 1.6rem; margin: 0;"><?php echo $page_title; ?></h1>
                <div style="display: flex; gap: 0.75rem;">
                    <a href="?action=add" class="btn btn-primary" style="border-radius: 10px; padding: 0.6rem 1.2rem; font-size: 0.85rem;"><i class="fas fa-plus"></i> Add New Tool</a>
                </div>
            </div>

            <div class="admin-card">
                <div class="data-table">
                    <table>
                        <thead>
                            <tr>
                                <th style="width: 50px;"></th>
                                <th>Icon</th>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="sortable-tools">
                            <?php foreach ($tools as $tool): ?>
                            <tr data-id="<?php echo $tool['id']; ?>">
                                <td><i class="fas fa-bars drag-handle"></i></td>
                                <td><i class="fas <?php echo htmlspecialchars($tool['icon']); ?>" style="font-size: 1.1rem; color: var(--primary);"></i></td>
                                <td style="font-weight: 600; font-size: 0.9rem;"><?php echo htmlspecialchars($tool['title']); ?></td>
                                <td><span class="badge-category"><?php echo htmlspecialchars(($tool['category'] ?? '') ?: 'Uncategorized'); ?></span></td>
                                <td>
                                    <span class="<?php echo $tool['status'] == 'active' ? 'badge-active' : 'badge-inactive'; ?>">
                                        <?php echo $tool['status'] == 'active' ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="tbl-actions">
                                        <a href="?action=edit&id=<?php echo $tool['id']; ?>" class="btn btn-primary btn-icon-sm" title="Edit" style="text-decoration: none;">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="toggle">
                                            <input type="hidden" name="id" value="<?php echo $tool['id']; ?>">
                                            <button type="submit" class="btn btn-secondary btn-icon-sm" title="Toggle Status">
                                                <i class="fas fa-toggle-<?php echo $tool['status'] == 'active' ? 'on' : 'off'; ?>"></i>
                                            </button>
                                        </form>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this tool?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $tool['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-icon-sm" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($tools)): ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 2rem; color: var(--text-muted);">No tools found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
    $(document).ready(function() {
        // Auto slug logic removed as slug field is hidden/auto


        $("#sortable-tools").sortable({
            handle: ".drag-handle",
            axis: "y",
            placeholder: "ui-state-highlight",
            update: function(event, ui) {
                var order = [];
                $('#sortable-tools tr').each(function() {
                    let id = $(this).data('id');
                    if (id) order.push(id);
                });

                $.ajax({
                    url: 'tools.php',
                    method: 'POST',
                    data: {
                        action: 'update_order',
                        order: order
                    },
                    success: function(response) {
                        console.log('Order updated');
                    },
                    error: function() {
                        alert('Failed to update order');
                    }
                });
            }
        });
    });

    (function() {
        // Icon live preview
        var iconInput = document.getElementById('tool-icon');
        var iconPreview = document.getElementById('toolIconPreview');
        function normalizeIcon(val) {
            val = (val || '').trim();
            if (!val) return 'fas fa-tools';
            if (/\b(fas|fa-solid|fab|fa-brands|far|fa-regular)\b/.test(val)) return val;
            return 'fas ' + val;
        }
        function updateIconPreview() {
            if (!iconInput || !iconPreview) return;
            var cls = normalizeIcon(iconInput.value).replace(/["<>]/g, '');
            iconPreview.innerHTML = '<i class="' + cls + '"></i>';
        }
        if (iconInput) {
            iconInput.addEventListener('input', updateIconPreview);
            updateIconPreview();
        }

        // Image upload preview
        var fileInput = document.getElementById('tool-image');
        var uploadBox = document.getElementById('toolUploadBox');
        var uploadTitle = document.getElementById('toolUploadTitle');
        var uploadName = document.getElementById('toolUploadName');
        var thumbBox = document.getElementById('toolThumbPreview');
        var thumbImg = document.getElementById('toolThumbImg');
        if (fileInput) {
            fileInput.addEventListener('change', function() {
                var file = fileInput.files && fileInput.files[0];
                if (!file) return;
                if (uploadTitle) uploadTitle.textContent = 'Selected image';
                if (uploadName) uploadName.textContent = file.name;
                if (file.type && file.type.indexOf('image/') === 0 && thumbImg && thumbBox) {
                    var reader = new FileReader();
                    reader.onload = function(e) {
                        thumbImg.src = e.target.result;
                        thumbBox.classList.remove('is-empty');
                    };
                    reader.readAsDataURL(file);
                }
            });
            if (uploadBox) {
                ['dragenter', 'dragover'].forEach(function(evt) {
                    uploadBox.addEventListener(evt, function() { uploadBox.classList.add('is-dragover'); });
                });
                ['dragleave', 'drop'].forEach(function(evt) {
                    uploadBox.addEventListener(evt, function() { uploadBox.classList.remove('is-dragover'); });
                });
            }
        }
    })();
    </script>
<?php $toastJsV = @filemtime(LEGACY_PUBLIC . 'assets/js/toast.js') ?: time(); ?>
<script src="<?php echo SITE_URL; ?>/assets/js/toast.js?v=<?php echo $toastJsV; ?>"></script>
</body>
</html>
