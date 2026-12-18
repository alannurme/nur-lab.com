<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

$page_title = "Case Study Categories";
$current_page = "case_study_categories.php";

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$edit_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Placeholder data
$categories = [
    ['id' => 1, 'name' => 'Web Development', 'status' => 'Active'],
    ['id' => 2, 'name' => 'Digital Marketing', 'status' => 'Active'],
    ['id' => 3, 'name' => 'Mobile Apps', 'status' => 'Active']
];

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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/admin-style.css">
</head>
<body>
    <?php include dirname(__DIR__) . '/includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <h1 style="font-size: 2rem;"><?php echo ($action === 'add' ? 'Add Category' : ($action === 'edit' ? 'Edit Category' : $page_title)); ?></h1>
            <?php if ($action !== 'list'): ?>
                <a href="case_study_categories.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to List</a>
            <?php else: ?>
                <a href="?action=add" class="btn btn-primary"><i class="fas fa-plus"></i> Add Category</a>
            <?php endif; ?>
        </div>
        
        <?php if ($action === 'add' || $action === 'edit'): ?>
            <div class="admin-card">
                <form action="#" method="POST" style="max-width: 600px;">
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Category Name</label>
                        <input type="text" class="form-control" value="<?php echo $edit_cat ? htmlspecialchars($edit_cat['name']) : ''; ?>" placeholder="Enter category name" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Status</label>
                        <select class="form-control" required>
                            <option value="Active" <?php echo ($edit_cat && $edit_cat['status'] === 'Active') ? 'selected' : ''; ?>>Active</option>
                            <option value="Inactive" <?php echo ($edit_cat && $edit_cat['status'] === 'Inactive') ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div style="margin-top: 2rem;">
                        <button type="submit" class="btn btn-primary" style="padding: 0.75rem 2rem;">
                            <i class="fas fa-save"></i> <?php echo $action === 'add' ? 'Create Category' : 'Update Category'; ?>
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
                                <th>ID</th>
                                <th>Name</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td>#<?php echo $cat['id']; ?></td>
                                <td style="font-weight: 600;"><?php echo htmlspecialchars($cat['name']); ?></td>
                                <td>
                                    <span class="status-badge" style="background: <?php echo $cat['status'] == 'Active' ? 'rgba(var(--success-rgb), 0.1)' : 'rgba(100, 116, 139, 0.1)'; ?>; color: <?php echo $cat['status'] == 'Active' ? 'var(--success)' : 'var(--text-muted)'; ?>; padding: 0.25rem 0.6rem; border-radius: 10px; font-size: 0.8rem;">
                                        <?php echo $cat['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <a href="?action=edit&id=<?php echo $cat['id']; ?>" class="btn btn-primary" title="Edit" style="text-decoration: none; display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px;">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button class="btn btn-danger" title="Delete" style="width: 32px; height: 32px; padding: 0;"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
