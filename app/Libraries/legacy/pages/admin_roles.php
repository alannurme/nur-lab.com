<?php
require_once dirname(__DIR__) . '/bootstrap.php';
require_once dirname(__DIR__) . '/models/Role.php';
requireAdmin();

$roleModel = new Role();
$page_title = "Admin Roles";
$current_page = "admin_roles.php";

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$role_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$role_data = null;
$error = '';
$success = '';

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    // Process permissions
    $permissions_array = [];
    if (isset($_POST['permissions']) && is_array($_POST['permissions'])) {
        $permissions_array = $_POST['permissions'];
    }
    $permissions_str = implode(',', $permissions_array);

    if ($action === 'add') {
        if ($roleModel->createRole($name, $permissions_str)) {
            echo "<script>window.location.href='admin_roles.php';</script>";
            exit;
        } else {
            $error = "Failed to create role.";
        }
    } elseif ($action === 'edit' && $role_id) {
        if ($roleModel->updateRole($role_id, $name, $permissions_str)) {
             echo "<script>window.location.href='admin_roles.php';</script>";
             exit;
        } else {
             $error = "Failed to update role.";
        }
    }
}

// Handle Delete
if ($action === 'delete' && $role_id) {
    if ($roleModel->deleteRole($role_id)) {
        header("Location: admin_roles.php");
        exit;
    }
}

// Fetch Data for Edit
if ($action === 'edit' && $role_id) {
    $role_data = $roleModel->getRoleById($role_id);
    if (!$role_data) {
        header("Location: admin_roles.php");
        exit;
    }
}

// Available Permissions List
$available_permissions = [
    'Dashboard', 'Admins', 'Roles', 'Users', 'Blogs', 
    'Services', 'Settings', 'Payments', 'Gallery', 'Videos'
];

$roles = $roleModel->getAllRoles();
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
</head>
<body>
    <?php include dirname(__DIR__) . '/includes/header.php'; ?>
    
    <div class="main-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <h1 style="font-size: 2rem;"><?php echo ($action === 'add' || $action === 'edit' ? ucfirst($action) . ' Role' : $page_title); ?></h1>
            <?php if ($action !== 'list'): ?>
                <a href="admin_roles.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to List</a>
            <?php else: ?>
                <a href="?action=add" class="btn btn-primary"><i class="fas fa-plus"></i> Add New Role</a>
            <?php endif; ?>
        </div>

        <?php if ($error): ?>
            <div style="background: rgba(var(--danger-rgb), 0.1); color: var(--danger); padding: 1rem; border-radius: 12px; margin-bottom: 1rem;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($action === 'add' || $action === 'edit'): 
            $current_perms = ($action === 'edit' && $role_data) ? explode(',', $role_data['permissions']) : [];
        ?>
            <div class="admin-card">
                <form action="?action=<?php echo $action; ?><?php echo $role_id ? '&id='.$role_id : ''; ?>" method="POST" style="max-width: 600px;">
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Role Name</label>
                        <input type="text" name="name" class="form-control" placeholder="Enter role name" value="<?php echo $role_data['name'] ?? ''; ?>" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Permissions</label>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; background: rgba(255,255,255,0.02); padding: 1rem; border-radius: 12px;">
                            <?php foreach ($available_permissions as $perm): ?>
                                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                                    <input type="checkbox" name="permissions[]" value="<?php echo $perm; ?>" <?php echo in_array($perm, $current_perms) ? 'checked' : ''; ?>> 
                                    <?php echo $perm; ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div style="margin-top: 2rem;">
                        <button type="submit" class="btn btn-primary" style="padding: 0.75rem 2rem;">
                            <i class="fas fa-save"></i> <?php echo $action === 'edit' ? 'Update' : 'Create'; ?> Role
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
                                <th>Role Name</th>
                                <th>Permissions</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($roles)): ?>
                                <tr><td colspan="4" style="text-align: center; padding: 2rem;">No roles found.</td></tr>
                            <?php else: foreach ($roles as $role): ?>
                            <tr>
                                <td>#<?php echo $role['id']; ?></td>
                                <td style="font-weight: 600;"><?php echo htmlspecialchars($role['name']); ?></td>
                                <td style="font-size: 0.9rem; color: var(--text-muted);"><?php echo htmlspecialchars($role['permissions']); ?></td>
                                <td>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <a href="?action=edit&id=<?php echo $role['id']; ?>" class="btn btn-primary" title="Edit" style="width: 32px; height: 32px; padding: 0; display: flex; align-items: center; justify-content: center;"><i class="fas fa-edit"></i></a>
                                        <a href="?action=delete&id=<?php echo $role['id']; ?>" class="btn btn-danger" title="Delete" onclick="return confirm('Are you sure?')" style="width: 32px; height: 32px; padding: 0; display: flex; align-items: center; justify-content: center;"><i class="fas fa-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; endif; ?>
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
