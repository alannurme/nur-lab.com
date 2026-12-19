<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

require_once dirname(__DIR__) . '/models/User.php';
$userModel = new User();

$page_title = "Admin Management";
$current_page = "admins.php";

$action = $_GET['action'] ?? 'list';
$edit_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = '';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'username' => $_POST['username'],
        'email' => $_POST['email'],
        'full_name' => $_POST['full_name'],
        'role' => $_POST['role'],
        'password' => $_POST['password'] ?? ''
    ];

    if ($action === 'add') {
        if ($userModel->createUser($data)) {
            $message = '<div class="alert alert-success">Admin created successfully!</div>';
            $action = 'list';
        } else {
            $message = '<div class="alert alert-danger">Failed to create admin.</div>';
        }
    } elseif ($action === 'edit' && $edit_id > 0) {
        if ($userModel->updateUser($edit_id, $data)) {
            $message = '<div class="alert alert-success">Admin updated successfully!</div>';
            $action = 'list';
        } else {
            $message = '<div class="alert alert-danger">Failed to update admin.</div>';
        }
    }
}

// Handle Delete
if ($action === 'delete' && $edit_id > 0) {
    if ($userModel->deleteUser($edit_id)) {
        header("Location: admins.php?msg=deleted");
        exit;
    }
}

if (isset($_GET['msg']) && $_GET['msg'] === 'deleted') {
    $message = '<div class="alert alert-success">Admin removed successfully!</div>';
}

// Fetch Data
$edit_admin = ($action === 'edit' && $edit_id > 0) ? $userModel->getUserById($edit_id) : null;
$admins = $userModel->getAllUsers();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
<meta name="csrf-token" content="<?php echo htmlspecialchars((string) (function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>">
<script src="<?php echo defined('SITE_URL') ? SITE_URL : ''; ?>/assets/js/csrf.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/admin-style.css">
<?php $toastCssV = @filemtime(LEGACY_PUBLIC . 'assets/css/toast.css') ?: time(); ?>
<link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/toast.css?v=<?php echo $toastCssV; ?>">
</head>
<body>
    <?php include dirname(__DIR__) . '/includes/sidebar.php'; ?>
    
    <div class="main-content">
        <?php echo $message; ?>
        
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <h1 style="font-size: 2rem;"><?php echo ($action === 'add' ? 'Add New Admin' : ($action === 'edit' ? 'Edit Admin' : $page_title)); ?></h1>
            <?php if ($action !== 'list'): ?>
                <a href="admins.php" class="btn btn-secondary" style="background: #334155; color: #fff; padding: 0.5rem 1rem; border-radius: 12px;"><i class="fas fa-arrow-left"></i> Back to List</a>
            <?php else: ?>
                <a href="?action=add" class="btn btn-primary"><i class="fas fa-plus"></i> Add New Admin</a>
            <?php endif; ?>
        </div>
        
        <?php if ($action === 'add' || $action === 'edit'): ?>
            <div class="admin-card glass">
                <form action="?action=<?php echo $action; ?><?php echo $edit_id ? '&id='.$edit_id : ''; ?>" method="POST" style="max-width: 600px; padding: 2rem;">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" class="form-control" value="<?php echo $edit_admin ? htmlspecialchars($edit_admin['full_name']) : ''; ?>" placeholder="Enter full name" required>
                    </div>
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" class="form-control" value="<?php echo $edit_admin ? htmlspecialchars($edit_admin['username']) : ''; ?>" placeholder="Enter username" required>
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" class="form-control" value="<?php echo $edit_admin ? htmlspecialchars($edit_admin['email']) : ''; ?>" placeholder="Enter email" required>
                    </div>
                    
                    <div class="form-group">
                        <label><?php echo $action === 'add' ? 'Password' : 'New Password (leave blank to keep current)'; ?></label>
                        <input type="password" name="password" class="form-control" placeholder="Enter password" <?php echo $action === 'add' ? 'required' : ''; ?>>
                    </div>

                    <div class="form-group">
                        <label>Role</label>
                        <select name="role" class="form-control" required>
                            <option value="admin" <?php echo ($edit_admin && $edit_admin['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                            <option value="editor" <?php echo ($edit_admin && $edit_admin['role'] === 'editor') ? 'selected' : ''; ?>>Editor</option>
                            <option value="user" <?php echo ($edit_admin && $edit_admin['role'] === 'user') ? 'selected' : ''; ?>>Standard User</option>
                        </select>
                    </div>
                    <div style="margin-top: 2rem;">
                        <button type="submit" class="btn btn-primary" style="padding: 0.75rem 2rem;">
                            <i class="fas fa-save me-2"></i> <?php echo $action === 'add' ? 'Create Admin' : 'Update Admin'; ?>
                        </button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="admin-card glass">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($admins as $admin): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($admin['full_name']); ?></td>
                                <td style="font-weight: 600;"><?php echo htmlspecialchars($admin['username']); ?></td>
                                <td><?php echo htmlspecialchars($admin['email']); ?></td>
                                <td><span class="badge-lite <?php echo $admin['role'] === 'admin' ? 'badge-red' : 'badge-blue'; ?>"><?php echo ucfirst($admin['role']); ?></span></td>
                                <td class="text-muted small"><?php echo date('M j, Y', strtotime($admin['created_at'])); ?></td>
                                <td>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <a href="?action=edit&id=<?php echo $admin['id']; ?>" class="btn-icon btn-primary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?action=delete&id=<?php echo $admin['id']; ?>" class="btn-icon btn-danger-soft" title="Delete" onclick="return confirm('Are you sure?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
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
<?php $toastJsV = @filemtime(LEGACY_PUBLIC . 'assets/js/toast.js') ?: time(); ?>
<script src="<?php echo SITE_URL; ?>/assets/js/toast.js?v=<?php echo $toastJsV; ?>"></script>
</body>
</html>
