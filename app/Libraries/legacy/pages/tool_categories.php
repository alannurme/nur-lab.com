<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/models/Category.php';

$categoryModel = new Category();
$page_title = "Tool Categories";
$current_page = "tool_categories.php";

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$edit_id = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;
$success_msg = "";
$error_msg = "";

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'save_category') {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $_POST['name'])));
            $data = [
                'name' => $_POST['name'],
                'slug' => $slug,
                'icon' => $_POST['icon'],
                'display_order' => (int)$_POST['display_order'],
                'status' => isset($_POST['is_active']) ? 'active' : 'inactive'
            ];
            
            if ($edit_id > 0) {
                if ($categoryModel->updateCategory('tool', $edit_id, $data)) {
                    $success_msg = "Category updated successfully.";
                    $action = 'list';
                } else {
                    $error_msg = "Failed to update category.";
                }
            } else {
                if ($categoryModel->createCategory('tool', $data)) {
                    $success_msg = "Category created successfully.";
                    $action = 'list';
                } else {
                    $error_msg = "Failed to create category.";
                }
            }
        } elseif ($_POST['action'] === 'delete' && isset($_POST['id'])) {
            if ($categoryModel->deleteCategory('tool', $_POST['id'])) {
                $success_msg = "Category deleted successfully.";
            } else {
                $error_msg = "Failed to delete category.";
            }
        } elseif ($_POST['action'] === 'save_order' && isset($_POST['structure'])) {
            $structure = json_decode($_POST['structure'], true);
            $orderData = [];
            foreach ($structure as $index => $item) {
                $orderData[] = ['id' => $item['id'], 'order' => $index + 1];
            }
            if ($categoryModel->updateOrder('tool', $orderData)) {
                echo json_encode(['status' => 'success']);
                exit;
            } else {
                echo json_encode(['status' => 'error']);
                exit;
            }
        }
    }
}

$categories = $categoryModel->getAllCategories('tool');
$edit_cat = null;
if ($action === 'edit' && $edit_id > 0) {
    foreach ($categories as $c) {
        if ($c['id'] == $edit_id) {
            $edit_cat = $c;
            break;
        }
    }
}

$isEdit = ($action === 'edit' && !empty($edit_cat));
$normalizeIcon = static function ($icon) {
    $icon = trim((string)$icon);
    if ($icon === '') {
        return 'fas fa-tools';
    }
    if (!preg_match('/\b(fas|fa-solid|fab|fa-brands|far|fa-regular)\b/', $icon)) {
        return 'fas ' . $icon;
    }
    return $icon;
};
$currentIcon = $isEdit ? trim((string)($edit_cat['icon'] ?? '')) : 'fa-tools';
if ($currentIcon === '') {
    $currentIcon = 'fa-tools';
}
$iconPreviewClass = $normalizeIcon($currentIcon);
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
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/nestable2@1.6.0/jquery.nestable.min.css">
    <link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/admin-style.css?v=<?php echo time(); ?>">
<?php $toastCssV = @filemtime(LEGACY_PUBLIC . 'assets/css/toast.css') ?: time(); ?>
<link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/toast.css?v=<?php echo $toastCssV; ?>">
    <style>
        /* ===== Nestable base ===== */
        .dd { position: relative; display: block; margin: 0; padding: 0; max-width: 100%; list-style: none; line-height: 20px; }
        .dd-list { display: block; position: relative; margin: 0; padding: 0; list-style: none; }
        .dd-list .dd-list { padding-left: 20px; }
        .dd-collapsed .dd-list { display: none; }
        .dd-item, .dd-empty, .dd-placeholder { display: block; position: relative; margin: 0; padding: 0; min-height: 20px; line-height: 20px; }
        .dd-item > button { display: none; }
        .dd-placeholder, .dd-empty {
            margin: 0 0 10px;
            padding: 0;
            min-height: 62px;
            background: rgba(var(--primary-rgb), 0.06);
            border: 1px dashed var(--primary);
            border-radius: 14px;
        }

        /* ===== Shared Tools Manager page shell ===== */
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
        .tool-btn:disabled { opacity: 0.7; cursor: not-allowed; transform: none !important; }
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
        #saveOrderBtn.btn-success {
            background: linear-gradient(135deg, #10b981, #059669) !important;
            border-color: rgba(52, 211, 153, 0.3) !important;
            color: #fff !important;
            box-shadow: 0 10px 24px -10px rgba(16, 185, 129, 0.7), inset 0 1px 0 rgba(255, 255, 255, 0.18) !important;
        }

        /* ===== Category list ===== */
        .cat-list .dd-item { margin: 0 0 10px; }
        .cat-list .dd-item:last-child { margin-bottom: 0; }
        .cat-list .dd-item-inner {
            display: flex;
            align-items: center;
            background: var(--gradient-card);
            border: 1px solid rgba(148, 163, 184, 0.12);
            border-radius: 14px;
            margin: 0;
            position: relative;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
            overflow: hidden;
            box-shadow: 0 16px 34px -26px rgba(0, 0, 0, 0.85), inset 0 1px 0 rgba(255, 255, 255, 0.04);
        }
        .cat-list .dd-item-inner:hover {
            border-color: rgba(var(--primary-rgb), 0.45);
            box-shadow: 0 20px 38px -24px rgba(0, 0, 0, 0.9), 0 0 0 1px rgba(var(--primary-rgb), 0.1);
        }
        html[data-theme="light"] .cat-list .dd-item-inner {
            background: var(--gradient-card);
            border-color: rgba(15, 23, 42, 0.08);
            box-shadow: 0 16px 34px -26px rgba(15, 23, 42, 0.32), inset 0 1px 0 rgba(255, 255, 255, 0.9);
        }
        html[data-theme="light"] .cat-list .dd-item-inner:hover {
            border-color: rgba(99, 102, 241, 0.35);
            box-shadow: 0 20px 38px -24px rgba(15, 23, 42, 0.36), 0 0 0 1px rgba(99, 102, 241, 0.1);
        }

        .cat-list .dd-handle {
            width: 44px;
            min-height: 68px;
            padding: 0 !important;
            background: transparent !important;
            border: 0 !important;
            border-right: 1px solid rgba(148, 163, 184, 0.1) !important;
            border-radius: 0 !important;
            color: var(--text-muted) !important;
            font-weight: 400 !important;
            font-size: 0.85rem;
            cursor: grab;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: color 0.2s ease, background 0.2s ease;
        }
        .cat-list .dd-handle:hover {
            color: var(--primary) !important;
            background: rgba(var(--primary-rgb), 0.06) !important;
        }
        .cat-list .dd-handle:active { cursor: grabbing; }
        html[data-theme="light"] .cat-list .dd-handle {
            border-right-color: rgba(15, 23, 42, 0.07) !important;
        }

        .cat-list .dd-content {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 0.7rem 1rem 0.7rem 0.95rem;
            min-height: 68px;
            min-width: 0;
        }
        .cat-info {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            min-width: 0;
            flex: 1;
        }
        .cat-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: rgba(var(--primary-rgb), 0.12);
            border: 1px solid rgba(var(--primary-rgb), 0.2);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-size: 0.95rem;
            flex-shrink: 0;
        }
        html[data-theme="light"] .cat-icon { color: #4f46e5; }
        .cat-text {
            display: flex;
            flex-direction: column;
            gap: 2px;
            min-width: 0;
            flex: 1;
        }
        .cat-name {
            font-weight: 700;
            font-size: 0.92rem;
            color: var(--text-primary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.3;
        }
        .cat-meta {
            font-size: 0.73rem;
            color: var(--text-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.35;
        }
        .cat-meta .cat-dot { opacity: 0.55; margin: 0 4px; }

        .cat-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .cat-badge-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
        }
        .cat-badge.is-active {
            background: rgba(var(--success-rgb), 0.12);
            color: var(--success);
            border: 1px solid rgba(var(--success-rgb), 0.22);
        }
        .cat-badge.is-inactive {
            background: rgba(var(--text-muted-rgb), 0.12);
            color: var(--text-muted);
            border: 1px solid rgba(var(--text-muted-rgb), 0.22);
        }

        .cat-actions {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-shrink: 0;
        }
        .cat-act {
            width: 32px;
            height: 32px;
            padding: 0;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.76rem;
            cursor: pointer;
            text-decoration: none;
            border: 1px solid transparent;
            transition: transform 0.2s ease, background 0.2s ease, border-color 0.2s ease, color 0.2s ease, box-shadow 0.2s ease;
        }
        .cat-act-edit {
            background: rgba(var(--primary-rgb), 0.12);
            border-color: rgba(var(--primary-rgb), 0.22);
            color: var(--primary);
        }
        html[data-theme="light"] .cat-act-edit { color: #4f46e5; }
        .cat-act-edit:hover {
            background: var(--gradient-primary);
            border-color: transparent;
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 8px 18px -8px rgba(var(--primary-rgb), 0.75);
        }
        .cat-act-delete {
            background: rgba(var(--danger-rgb), 0.1);
            border-color: rgba(var(--danger-rgb), 0.22);
            color: var(--danger);
        }
        .cat-act-delete:hover {
            background: linear-gradient(135deg, #f43f5e, #e11d48);
            border-color: transparent;
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 8px 18px -8px rgba(244, 63, 94, 0.7);
        }

        /* Empty state */
        body .main-content .cat-empty {
            text-align: center;
            padding: 3rem 1.5rem !important;
        }
        .cat-empty-icon {
            width: 64px;
            height: 64px;
            margin: 0 auto 1rem;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: var(--primary);
            background: rgba(var(--primary-rgb), 0.12);
            border: 1px solid rgba(var(--primary-rgb), 0.22);
        }
        .cat-empty h3 {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0 0 0.4rem;
        }
        .cat-empty p {
            color: var(--text-muted);
            font-size: 0.88rem;
            margin: 0 auto 1.25rem;
            max-width: 420px;
        }

        /* ===== Add / Edit form ===== */
        .cat-form-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 300px;
            gap: 1.5rem;
            align-items: start;
            max-width: none;
        }
        .cat-form-main {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            min-width: 0;
        }
        .cat-form-side {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            position: sticky;
            top: 1rem;
        }
        body .main-content .cat-card {
            padding: 1.5rem !important;
            margin-bottom: 0 !important;
            min-width: 0;
        }
        .cat-card-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
            margin-bottom: 1.25rem;
            padding-bottom: 0.9rem;
            border-bottom: 1px solid var(--border-color);
        }
        .cat-card-head h2 {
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
        .cat-card-head h2 i { color: var(--primary); }

        .cat-field { margin-bottom: 1.15rem; }
        .cat-field:last-child { margin-bottom: 0; }
        body .main-content .cat-card .cat-field label.field-label {
            display: block;
            margin-bottom: 6px;
            font-size: 0.72rem !important;
            font-weight: 700 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.08em !important;
            color: var(--text-muted) !important;
        }
        html[data-theme="light"] body .main-content .cat-card .cat-field label.field-label { color: #475569 !important; }
        .cat-req { color: var(--danger); }
        .cat-hint {
            display: block;
            color: var(--text-muted);
            font-size: 0.76rem;
            margin-top: 6px;
            line-height: 1.4;
        }
        .cat-hint code {
            background: rgba(var(--primary-rgb), 0.12);
            color: #a5b4fc;
            padding: 1px 5px;
            border-radius: 5px;
            font-size: 0.72rem;
        }
        html[data-theme="light"] .cat-hint code { color: #4338ca; }

        .cat-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
            margin-bottom: 1.15rem;
        }
        .cat-grid-2:last-child { margin-bottom: 0; }
        .cat-grid-2 > .cat-field { margin-bottom: 0; }

        .cat-icon-row { display: flex; align-items: center; gap: 0.65rem; }
        .cat-icon-preview {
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
        html[data-theme="light"] .cat-icon-preview { color: #4f46e5; }
        .cat-icon-row .form-control { flex: 1; min-width: 0; }

        /* Active status switch */
        .cat-switch {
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
        .cat-switch:hover { border-color: rgba(var(--primary-rgb), 0.35); }
        .cat-switch-text {
            display: flex;
            flex-direction: column;
            gap: 2px;
            min-width: 0;
        }
        .cat-switch-text strong {
            font-size: 0.86rem;
            font-weight: 600;
            color: var(--text-primary);
        }
        .cat-switch-text small {
            font-size: 0.73rem;
            color: var(--text-muted);
            line-height: 1.35;
        }
        .cat-switch input[type="checkbox"] {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
            pointer-events: none;
        }
        .cat-switch-track {
            position: relative;
            width: 44px;
            height: 24px;
            flex-shrink: 0;
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.35);
            transition: background 0.2s ease;
        }
        .cat-switch-thumb {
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
        .cat-switch input[type="checkbox"]:checked ~ .cat-switch-track { background: var(--primary); }
        .cat-switch input[type="checkbox"]:checked ~ .cat-switch-track .cat-switch-thumb { transform: translateX(20px); }
        .cat-switch input[type="checkbox"]:focus-visible ~ .cat-switch-track {
            box-shadow: 0 0 0 3px rgba(var(--primary-rgb), 0.3);
        }
        html[data-theme="light"] .cat-switch {
            background: rgba(99, 102, 241, 0.06);
            border-color: rgba(99, 102, 241, 0.18);
        }
        html[data-theme="light"] .cat-switch-track { background: rgba(15, 23, 42, 0.2); }
        html[data-theme="light"] .cat-switch input[type="checkbox"]:checked ~ .cat-switch-track { background: var(--primary); }

        .cat-form-actions {
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
            margin-top: 1.25rem;
        }

        /* ===== Responsive ===== */
        @media (max-width: 1200px) {
            .cat-form-grid { grid-template-columns: minmax(0, 1fr); }
            .cat-form-side { position: static; }
        }
        @media (max-width: 768px) {
            form { max-width: 100% !important; }
            .admin-card { padding: 1rem !important; }
        }
        @media (max-width: 640px) {
            .tool-page-head { flex-direction: column; align-items: stretch; }
            .tool-head-actions .tool-btn { width: 100%; }
            .tool-page-title { font-size: 1.5rem; }
            body .main-content .cat-card { padding: 1.1rem !important; }
            .cat-grid-2 { grid-template-columns: minmax(0, 1fr); }

            .cat-list .dd-handle { width: 34px; min-height: 62px; font-size: 0.78rem; }
            .cat-list .dd-content { padding: 0.55rem 0.65rem; gap: 6px; min-height: 62px; }
            .cat-info { gap: 0.55rem; }
            .cat-icon { width: 34px; height: 34px; font-size: 0.82rem; border-radius: 10px; }
            .cat-name { font-size: 0.84rem; white-space: normal; line-height: 1.25; }
            .cat-meta { display: none; }
            .cat-badge { padding: 3px 8px; font-size: 0.64rem; gap: 4px; }
            .cat-actions { gap: 4px; }
            .cat-act { width: 30px; height: 30px; }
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
                        <div class="tool-eyebrow">Tools Manager <span>/</span> <?php echo $isEdit ? 'Edit Category' : 'New Category'; ?></div>
                        <h1 class="tool-page-title"><?php echo $isEdit ? 'Edit Tool Category' : 'Add Tool Category'; ?></h1>
                        <p class="tool-page-subtitle"><?php echo $isEdit
                            ? 'Update the category name, icon, display order and visibility settings.'
                            : 'Create a new category to group your free tools on the website.'; ?></p>
                    </div>
                    <div class="tool-head-actions">
                        <a href="tool_categories.php" class="tool-btn tool-btn-secondary"><i class="fas fa-arrow-left"></i> Back to List</a>
                    </div>
                </div>

                <form class="cat-form-grid" action="tool_categories.php" method="POST">
                    <input type="hidden" name="action" value="save_category">
                    <?php if ($edit_id): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_id; ?>">
                    <?php endif; ?>

                    <div class="cat-form-main">
                        <div class="admin-card cat-card">
                            <div class="cat-card-head">
                                <h2><i class="fas fa-folder-tree"></i> Category Details</h2>
                            </div>

                            <div class="cat-field">
                                <label for="cat-name" class="field-label">Category Name <span class="cat-req">*</span></label>
                                <input type="text" name="name" id="cat-name" class="form-control" value="<?php echo $isEdit ? htmlspecialchars($edit_cat['name']) : ''; ?>" placeholder="e.g. Graphic Tools" required>
                                <span class="cat-hint">This name appears as the category label on the website.</span>
                            </div>

                            <div class="cat-grid-2">
                                <div class="cat-field">
                                    <label for="cat-icon" class="field-label">Icon (FontAwesome Class)</label>
                                    <div class="cat-icon-row">
                                        <span class="cat-icon-preview" id="catIconPreview"><i class="<?php echo htmlspecialchars($iconPreviewClass); ?>"></i></span>
                                        <input type="text" name="icon" id="cat-icon" class="form-control" value="<?php echo htmlspecialchars($currentIcon); ?>" placeholder="e.g. fa-paint-brush">
                                    </div>
                                    <span class="cat-hint">Font Awesome class, e.g. <code>fa-paint-brush</code>, <code>fa-code</code>.</span>
                                </div>

                                <div class="cat-field">
                                    <label for="cat-order" class="field-label">Display Order</label>
                                    <input type="number" name="display_order" id="cat-order" class="form-control" value="<?php echo $isEdit ? htmlspecialchars($edit_cat['display_order']) : '0'; ?>" placeholder="0">
                                    <span class="cat-hint">Lower numbers appear first in the list.</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="cat-form-side">
                        <div class="admin-card cat-card">
                            <div class="cat-card-head">
                                <h2><i class="fas fa-sliders"></i> Publish</h2>
                            </div>

                            <label class="cat-switch" for="cat-is-active">
                                <span class="cat-switch-text">
                                    <strong>Active Status</strong>
                                    <small>Visible on the website immediately.</small>
                                </span>
                                <input type="checkbox" name="is_active" id="cat-is-active" <?php echo (!$isEdit || $edit_cat['status'] == 'active') ? 'checked' : ''; ?>>
                                <span class="cat-switch-track" aria-hidden="true"><span class="cat-switch-thumb"></span></span>
                            </label>

                            <div class="cat-form-actions">
                                <button type="submit" class="tool-btn tool-btn-primary tool-btn-block">
                                    <i class="fas fa-save"></i> <?php echo $isEdit ? 'Update Category' : 'Create Category'; ?>
                                </button>
                                <a href="tool_categories.php" class="tool-btn tool-btn-secondary tool-btn-block">
                                    <i class="fas fa-xmark"></i> Cancel
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="tool-page">
                <div class="tool-page-head">
                    <div>
                        <div class="tool-eyebrow">Tools Manager <span>/</span> Categories</div>
                        <h1 class="tool-page-title">Tool Categories</h1>
                        <p class="tool-page-subtitle">Organize your free tools into categories. Drag the grip handle to reorder, then click Save Order.</p>
                    </div>
                    <div class="tool-head-actions">
                        <button type="button" onclick="saveOrder()" class="tool-btn tool-btn-secondary" id="saveOrderBtn"><i class="fas fa-save"></i> Save Order</button>
                        <a href="?action=add" class="tool-btn tool-btn-primary"><i class="fas fa-plus"></i> Add Category</a>
                    </div>
                </div>

                <?php if (empty($categories)): ?>
                    <div class="admin-card cat-empty">
                        <span class="cat-empty-icon"><i class="fas fa-folder-open"></i></span>
                        <h3>No categories found</h3>
                        <p>Create your first tool category to start organizing your tools.</p>
                        <a href="?action=add" class="tool-btn tool-btn-primary"><i class="fas fa-plus"></i> Add Category</a>
                    </div>
                <?php else: ?>
                    <div class="dd cat-list" id="nestable">
                        <ol class="dd-list">
                            <?php foreach ($categories as $cat): ?>
                                <li class="dd-item" data-id="<?php echo $cat['id']; ?>">
                                    <div class="dd-item-inner">
                                        <div class="dd-handle" title="Drag to reorder">
                                            <i class="fas fa-grip-vertical"></i>
                                        </div>
                                        <div class="dd-content">
                                            <div class="cat-info">
                                                <div class="cat-icon">
                                                    <i class="<?php echo htmlspecialchars($normalizeIcon($cat['icon'])); ?>"></i>
                                                </div>
                                                <div class="cat-text">
                                                    <span class="cat-name"><?php echo htmlspecialchars($cat['name']); ?></span>
                                                    <span class="cat-meta"><?php echo !empty($cat['slug']) ? '/' . htmlspecialchars($cat['slug']) : 'No slug'; ?><span class="cat-dot">•</span>Order #<?php echo (int)$cat['display_order']; ?></span>
                                                </div>
                                                <span class="cat-badge <?php echo $cat['status'] == 'active' ? 'is-active' : 'is-inactive'; ?>">
                                                    <span class="cat-badge-dot"></span><?php echo $cat['status'] == 'active' ? 'Active' : 'Inactive'; ?>
                                                </span>
                                            </div>
                                            <div class="cat-actions">
                                                <a href="?action=edit&id=<?php echo $cat['id']; ?>" class="cat-act cat-act-edit" title="Edit">
                                                    <i class="fas fa-pen"></i>
                                                </a>
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this category?')">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                                                    <button type="submit" class="cat-act cat-act-delete" title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/nestable2@1.6.0/jquery.nestable.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#nestable').nestable({
                maxDepth: 1
            });
        });

        function saveOrder() {
            const data = $('#nestable').nestable('serialize');
            const btn = $('#saveOrderBtn');
            const originalHTML = btn.html();
            
            btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');
            
            $.post('tool_categories.php', {
                action: 'save_order',
                structure: JSON.stringify(data)
            }, function(res) {
                try {
                    const response = typeof res === 'string' ? JSON.parse(res) : res;
                    if (response.status === 'success') {
                        btn.removeClass('tool-btn-secondary').addClass('btn-success').html('<i class="fas fa-check"></i> Saved!');
                        setTimeout(() => {
                            btn.removeClass('btn-success').addClass('tool-btn-secondary').html(originalHTML).prop('disabled', false);
                        }, 2000);
                    } else {
                        alert('Error saving order');
                        btn.html(originalHTML).prop('disabled', false);
                    }
                } catch(e) {
                    console.error(e, res);
                    btn.html(originalHTML).prop('disabled', false);
                }
            });
        }

        (function() {
            var iconInput = document.getElementById('cat-icon');
            var iconPreview = document.getElementById('catIconPreview');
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
        })();
    </script>
<?php $toastJsV = @filemtime(LEGACY_PUBLIC . 'assets/js/toast.js') ?: time(); ?>
<script src="<?php echo SITE_URL; ?>/assets/js/toast.js?v=<?php echo $toastJsV; ?>"></script>
</body>
</html>
