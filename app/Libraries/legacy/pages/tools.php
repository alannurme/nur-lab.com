<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();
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
                $upload_dir = LEGACY_PUBLIC . '/uploads/tools/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $file_name = 'tool_' . time() . '.' . $file_extension;
                $target_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
                    $image = 'uploads/tools/' . $file_name;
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
    <link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/admin-style.css?v=<?php echo time(); ?>">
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

        /* Mobile responsive */
        @media (max-width: 768px) {
            .header-flex { flex-direction: column !important; align-items: flex-start !important; gap: 10px !important; }
            .header-flex > div { width: 100% !important; }
            .header-flex > div > a { width: 100% !important; display: block !important; text-align: center !important; }
            form { max-width: 100% !important; }
            .admin-card { padding: 1rem !important; }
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
            <h1 style="font-size: 1.6rem; margin: 0;"><?php 
                if ($action === 'add') echo 'Add New Tool';
                elseif ($action === 'edit') echo 'Edit Tool';
                else echo $page_title;
            ?></h1>
            <div style="display: flex; gap: 0.75rem;">
                <?php if ($action === 'list'): ?>
                    <a href="?action=add" class="btn btn-primary" style="border-radius: 10px; padding: 0.6rem 1.2rem; font-size: 0.85rem;"><i class="fas fa-plus"></i> Add New Tool</a>
                <?php else: ?>
                    <a href="tools.php" class="btn btn-secondary" style="border-radius: 10px; padding: 0.6rem 1.2rem; font-size: 0.85rem;"><i class="fas fa-arrow-left"></i> Back to List</a>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if ($action === 'add' || $action === 'edit'): ?>
            <div class="admin-card">
                <form action="tools.php<?php echo $edit_id ? "?id=$edit_id" : ""; ?>" method="POST" enctype="multipart/form-data" style="max-width: 800px;">
                    <input type="hidden" name="action" value="save_tool">
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label class="field-label">Tool Title</label>
                        <input type="text" name="title" id="tool-title" class="form-control" value="<?php echo $edit_tool ? htmlspecialchars($edit_tool['title']) : ''; ?>" placeholder="e.g., QR Code Generator" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label class="field-label">Category</label>
                        <select name="category_id" class="form-control" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat['id']); ?>" <?php echo ($edit_tool && $edit_tool['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label class="field-label">Price (৳)</label>
                        <input type="number" step="0.01" name="price" class="form-control" value="<?php echo $edit_tool ? htmlspecialchars($edit_tool['price']) : '0'; ?>" placeholder="0.00" style="max-width: 180px;">
                    </div>
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label class="field-label">Tool Image (Thumbnail)</label>
                        <?php if ($edit_tool && $edit_tool['image']): ?>
                            <div style="margin-bottom: 0.75rem;">
                                <img src="<?php echo SITE_URL . '/' . $edit_tool['image']; ?>" alt="Preview" style="height: 90px; border-radius: 12px; border: 1px solid rgba(255,255,255,0.06);">
                                <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($edit_tool['image']); ?>">
                            </div>
                        <?php endif; ?>
                        <input type="file" name="image" class="form-control" accept="image/*">
                        <small style="color: var(--text-muted); display: block; margin-top: 0.3rem; font-size: 0.78rem;">Recommended size: 800×600px</small>
                    </div>
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label class="field-label">Icon (FontAwesome Class)</label>
                        <input type="text" name="icon" id="tool-icon" class="form-control" value="<?php echo $edit_tool ? htmlspecialchars($edit_tool['icon']) : 'fa-tools'; ?>" placeholder="e.g. fa-qrcode" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label class="field-label">Direct URL / External URL</label>
                        <input type="url" name="external_url" class="form-control" value="<?php echo $edit_tool ? htmlspecialchars($edit_tool['external_url'] ?? '') : ''; ?>" placeholder="https://example.com/tool" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label style="display: flex; align-items: center; gap: 0.6rem; cursor: pointer; background: rgba(var(--primary-rgb),0.06); border: 1px solid rgba(var(--primary-rgb),0.12); border-radius: 10px; padding: 0.6rem 1rem;">
                            <input type="checkbox" name="is_active" <?php echo (!$edit_tool || $edit_tool['status'] == 'active') ? 'checked' : ''; ?>>
                            <span style="font-size: 0.9rem;">Active Status</span>
                        </label>
                    </div>
                    <div style="margin-top: 1.5rem;">
                        <button type="submit" class="btn btn-primary" style="padding: 0.6rem 1.5rem; border-radius: 10px; font-size: 0.85rem;">
                            <i class="fas fa-save"></i> <?php echo $action === 'add' ? 'Create Tool' : 'Update Tool'; ?>
                        </button>
                    </div>
                </form>
            </div>
        <?php else: ?>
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
    </script>
</body>
</html>
