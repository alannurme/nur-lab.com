<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Admin Panel</title>
    <?php if ($favicon = getSetting('site_favicon')): ?>
    <link rel="icon" type="image/x-icon" href="<?php echo SITE_URL . '/' . $favicon; ?>">
    <?php endif; ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/nestable2@1.6.0/jquery.nestable.min.css">
    <link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/admin-style.css?v=<?php echo time(); ?>">
    <style>
        .dd { position: relative; display: block; margin: 0; padding: 0; max-width: 100%; list-style: none; line-height: 20px; }
        .dd-list { display: block; position: relative; margin: 0; padding: 0; list-style: none; }
        .dd-list .dd-list { padding-left: 20px; }
        .dd-collapsed .dd-list { display: none; }
        .dd-item, .dd-empty, .dd-placeholder { display: block; position: relative; margin: 0; padding: 0; min-height: 20px; line-height: 20px; }
        .dd-item-inner {
            display: flex;
            align-items: center;
            background: var(--bg-card);
            border: 1px solid rgba(255,255,255,0.02);
            border-radius: 12px;
            margin: 6px 0;
            position: relative;
            transition: all 0.2s;
            overflow: hidden;
        }
        .dd-item-inner:hover { border-color: var(--primary); background: var(--bg-card-hover); }
        .dd-handle {
            padding: 0 12px;
            cursor: move;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 52px;
            border-right: 1px solid rgba(255,255,255,0.03);
            flex-shrink: 0;
        }
        .dd-handle:hover { color: var(--primary); }
        .dd-item > button { display: none; }
        .dd-placeholder, .dd-empty { margin: 5px 0; padding: 0; min-height: 50px; background: rgba(var(--primary-rgb),0.05); border: 1px dashed var(--primary); border-radius: 12px; }
        .dd-content {
            flex: 1; display: flex; align-items: center;
            justify-content: space-between;
            padding: 0 12px;
            min-height: 52px;
            gap: 8px;
            overflow: hidden;
        }
        .cat-info { display: flex; align-items: center; gap: 10px; min-width: 0; flex: 1; }
        .cat-icon {
            width: 30px; height: 30px;
            background: rgba(var(--primary-rgb),0.1);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            color: var(--primary); flex-shrink: 0;
        }
        .cat-name { font-weight: 600; font-size: 0.9rem; color: #fff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .badge-active   { background: rgba(var(--success-rgb),0.1);  color: var(--success); padding: 2px 8px; border-radius: 10px; font-size: 0.72rem; white-space: nowrap; flex-shrink: 0; }
        .badge-inactive { background: rgba(var(--text-muted-rgb),0.1); color: var(--text-muted); padding: 2px 8px; border-radius: 10px; font-size: 0.72rem; white-space: nowrap; flex-shrink: 0; }
        .cat-actions { display: flex; gap: 6px; flex-shrink: 0; }
        .cat-actions .btn {
            width: 30px !important; height: 30px !important;
            padding: 0 !important;
            display: flex !important; align-items: center !important; justify-content: center !important;
            border-radius: 10px !important; font-size: 0.75rem !important;
        }
        /* Save Order button — CORONA dark */
        #saveOrderBtn {
            background: var(--bg-card) !important;
            border: 1px solid rgba(255,255,255,0.1) !important;
            color: #fff !important;
            border-radius: 10px !important;
            padding: 0.6rem 1.2rem !important;
            font-size: 0.85rem !important;
            cursor: pointer !important;
        }
        #saveOrderBtn:hover { background: var(--bg-card-hover) !important; border-color: var(--primary) !important; }
        .field-label { display: block; margin-bottom: 0.4rem; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); }
        /* Mobile */
        @media (max-width: 768px) {
            .header-flex { flex-direction: column !important; align-items: stretch !important; gap: 8px !important; }
            .header-flex > div { display: flex !important; flex-direction: column !important; gap: 8px !important; width: 100% !important; }
            .header-flex > div > a, .header-flex > div > button, .header-flex > a {
                width: 100% !important; text-align: center !important; display: block !important;
            }
            .dd-content { padding: 0 8px !important; }
            .dd-handle { padding: 0 8px !important; }
            .cat-name { font-size: 0.82rem; max-width: 110px; }
            form { max-width: 100% !important; }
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

        <div class="header-flex" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <h1 style="font-size: 1.6rem; margin: 0;"><?php echo ($action === 'add' ? 'Add Tool Category' : ($action === 'edit' ? 'Edit Tool Category' : $page_title)); ?></h1>
            <?php if ($action !== 'list'): ?>
                <a href="tool_categories.php" class="btn btn-secondary" style="border-radius: 10px; padding: 0.6rem 1.2rem; font-size: 0.85rem;"><i class="fas fa-arrow-left"></i> Back to List</a>
            <?php else: ?>
                <div style="display: flex; gap: 0.75rem;">
                    <button type="button" onclick="saveOrder()" class="btn" id="saveOrderBtn"><i class="fas fa-save"></i> Save Order</button>
                    <a href="?action=add" class="btn btn-primary" style="border-radius: 10px; padding: 0.6rem 1.2rem; font-size: 0.85rem;"><i class="fas fa-plus"></i> Add Category</a>
                </div>
            <?php endif; ?>
        </div>
        
        <?php if ($action === 'add' || $action === 'edit'): ?>
            <div class="admin-card">
                <form action="tool_categories.php" method="POST" style="max-width: 600px;">
                    <input type="hidden" name="action" value="save_category">
                    <?php if ($edit_id): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_id; ?>">
                    <?php endif; ?>
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label class="field-label">Category Name</label>
                        <input type="text" name="name" class="form-control" value="<?php echo $edit_cat ? htmlspecialchars($edit_cat['name']) : ''; ?>" placeholder="e.g. Graphic Tools" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label class="field-label">Icon (FontAwesome Class)</label>
                        <input type="text" name="icon" class="form-control" value="<?php echo $edit_cat ? htmlspecialchars($edit_cat['icon']) : 'fa-tools'; ?>" placeholder="e.g. fa-paint-brush">
                    </div>
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label class="field-label">Display Order</label>
                        <input type="number" name="display_order" class="form-control" value="<?php echo $edit_cat ? $edit_cat['display_order'] : '0'; ?>" style="max-width: 160px;">
                    </div>
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label style="display: flex; align-items: center; gap: 0.6rem; cursor: pointer; background: rgba(var(--primary-rgb),0.06); border: 1px solid rgba(var(--primary-rgb),0.12); border-radius: 10px; padding: 0.6rem 1rem;">
                            <input type="checkbox" name="is_active" <?php echo (!$edit_cat || $edit_cat['status'] == 'active') ? 'checked' : ''; ?>>
                            <span style="font-size: 0.9rem;">Active Status</span>
                        </label>
                    </div>
                    <div style="margin-top: 1.5rem;">
                        <button type="submit" class="btn btn-primary" style="padding: 0.6rem 1.5rem; border-radius: 10px; font-size: 0.85rem;">
                            <i class="fas fa-save"></i> <?php echo $action === 'add' ? 'Create Category' : 'Update Category'; ?>
                        </button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="dd" id="nestable">
                <ol class="dd-list">
                    <?php if (empty($categories)): ?>
                        <div class="admin-card" style="text-align: center; padding: 3rem;">
                            <i class="fas fa-folder-open" style="font-size: 3rem; color: var(--text-muted); margin-bottom: 1rem;"></i>
                            <p style="color: var(--text-muted);">No categories found.</p>
                        </div>
                    <?php else: foreach ($categories as $cat): ?>
                        <li class="dd-item" data-id="<?php echo $cat['id']; ?>">
                            <div class="dd-item-inner">
                                <div class="dd-handle">
                                    <i class="fas fa-grip-vertical"></i>
                                </div>
                                <div class="dd-content">
                                    <div class="cat-info">
                                        <div class="cat-icon">
                                            <i class="<?php echo htmlspecialchars($cat['icon'] ?: 'fas fa-tools'); ?>"></i>
                                        </div>
                                        <span class="cat-name"><?php echo htmlspecialchars($cat['name']); ?></span>
                                        <span class="<?php echo $cat['status'] == 'active' ? 'badge-active' : 'badge-inactive'; ?>">
                                            <?php echo $cat['status'] == 'active' ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </div>
                                    <div class="cat-actions">
                                        <a href="?action=edit&id=<?php echo $cat['id']; ?>" class="btn btn-primary" title="Edit" style="text-decoration: none;">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this category?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                                            <button type="submit" class="btn btn-danger" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </li>
                    <?php endforeach; endif; ?>
                </ol>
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
                        btn.removeClass('btn-success').addClass('btn-primary').html('<i class="fas fa-check"></i> Saved!');
                        setTimeout(() => {
                            btn.removeClass('btn-primary').addClass('btn-success').html(originalHTML).prop('disabled', false);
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
    </script>
</body>
</html>
