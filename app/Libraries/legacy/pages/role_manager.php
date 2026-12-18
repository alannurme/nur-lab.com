<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

require_once dirname(__DIR__) . '/models/Role.php';
$roleModel = new Role();

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$edit_role = ($action === 'edit' && $id > 0) ? $roleModel->getRoleById($id) : null;
if ($action === 'edit' && !$edit_role) {
    header('Location: role_manager.php');
    exit;
}

$formData = [
    'name'        => $edit_role['name'] ?? '',
    'description' => $edit_role['description'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $formData = ['name' => $name, 'description' => $description];

    if ($name === '') {
        $error = 'Role name is required.';
    } elseif ($action === 'add') {
        if ($roleModel->createRole($name, '', $description)) {
            header('Location: role_manager.php?msg=created');
            exit;
        }
        $error = 'Failed to create role.';
    } elseif ($action === 'edit' && $id > 0) {
        $existingPermissions = (string) ($edit_role['permissions'] ?? '');
        if ($roleModel->updateRole($id, $name, $existingPermissions, $description)) {
            header('Location: role_manager.php?msg=updated');
            exit;
        }
        $error = 'Failed to update role.';
    }
}

if ($action === 'delete' && $id > 0) {
    if ($roleModel->deleteRole($id)) {
        header('Location: role_manager.php?msg=deleted');
        exit;
    }
    header('Location: role_manager.php');
    exit;
}

$page_title = 'Role Manager';
$current_page = 'role_manager.php';

require_once dirname(__DIR__) . '/includes/header.php';

$message = '';
$msg_type = $_GET['msg'] ?? '';
if ($msg_type === 'created') $message = 'Role created successfully!';
if ($msg_type === 'updated') $message = 'Role updated successfully!';
if ($msg_type === 'deleted') $message = 'Role deleted successfully!';

$roles = $roleModel->getAllRoles();
$userCounts = [];
try {
    $db = new Database();
    $conn = $db->getConnection();
    $rows = $conn->query("SELECT role, COUNT(*) AS total FROM users GROUP BY role")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $userCounts[$row['role']] = (int) $row['total'];
    }
} catch (Exception $e) {
    // ignore
}
?>

<div class="main-content">
    <div class="v7-admin-header reveal" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; gap: 1.5rem; flex-wrap: wrap;">
        <div>
            <p style="font-size: 0.72rem; color: var(--primary); font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin: 0 0 4px 0;">Administration // Roles</p>
            <h1 style="font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px;">Role Manager</h1>
            <p style="color: var(--text-muted); margin: 4px 0 0 0; font-size: 0.85rem;">Create and manage roles. Assign what each role can access from the Permission Manager.</p>
        </div>
        <div style="display: flex; gap: 0.6rem; flex-wrap: wrap;">
            <a href="administration.php" class="btn btn-secondary" style="border-radius: 10px; padding: 0.6rem 1.2rem; font-size: 0.85rem;"><i class="fas fa-arrow-left me-2"></i> Administration Users</a>
            <a href="permission_manager.php" class="btn btn-secondary" style="border-radius: 10px; padding: 0.6rem 1.2rem; font-size: 0.85rem;"><i class="fas fa-key me-2"></i> Permission Manager</a>
            <?php if ($action === 'list'): ?>
            <a href="?action=add" class="btn btn-primary" style="border-radius: 10px; padding: 0.6rem 1.2rem; font-size: 0.85rem; box-shadow: none;"><i class="fas fa-plus me-2"></i> Add New Role</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($message): ?>
    <div style="background: rgba(var(--success-rgb), 0.1); border: 1px solid rgba(var(--success-rgb), 0.15); color: var(--success); padding: 1rem; border-radius: 10px; margin-bottom: 2rem;">
        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
    </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
    <div style="background: rgba(var(--danger-rgb), 0.1); border: 1px solid rgba(var(--danger-rgb), 0.15); color: var(--danger); padding: 1rem; border-radius: 10px; margin-bottom: 2rem;">
        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
    </div>
    <?php endif; ?>

    <?php if ($action === 'add' || $action === 'edit'): ?>
    <div class="admin-card" style="background: var(--bg-card) !important; border: 1px solid var(--border-color) !important; border-radius: 10px !important; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3) !important; padding: 2rem !important; margin-bottom: 2rem; max-width: 720px;">
        <h2 style="font-size: 1.15rem; margin-bottom: 1.5rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-color); font-weight: 700;">
            <i class="fas fa-user-tag me-2"></i><?php echo $action === 'add' ? 'Add New Role' : 'Edit Role'; ?>
        </h2>
        <form method="POST" action="?action=<?php echo $action; ?><?php echo $id ? '&id=' . $id : ''; ?>">
            <div class="form-group" style="margin-bottom: 1.25rem;">
                <label style="display: block; font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); margin-bottom: 6px;">Role Name</label>
                <input type="text" name="name" value="<?php echo htmlspecialchars($formData['name']); ?>" required style="background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 10px; padding: 8px 12px; color: #fff; width: 100%; height: 38px; font-size: 0.88rem; outline: none;" placeholder="e.g. Content Manager">
            </div>
            <div class="form-group" style="margin-bottom: 1.25rem;">
                <label style="display: block; font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); margin-bottom: 6px;">Description</label>
                <textarea name="description" rows="3" style="background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 10px; padding: 8px 12px; color: #fff; width: 100%; font-size: 0.88rem; outline: none; resize: vertical;" placeholder="Short description of this role..."><?php echo htmlspecialchars($formData['description']); ?></textarea>
            </div>
            <p style="color: var(--text-muted); font-size: 0.82rem; margin: 0 0 1.5rem 0;">
                <i class="fas fa-circle-info me-1"></i> Permissions for this role are assigned in the <a href="permission_manager.php" style="color: var(--primary);">Permission Manager</a>.
            </p>
            <div style="display: flex; gap: 0.6rem; flex-wrap: wrap;">
                <button type="submit" style="background: var(--primary); border: 1px solid var(--primary); color: #fff; padding: 10px 20px; border-radius: 10px; font-weight: 600; font-size: 0.88rem; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fas fa-save"></i> <?php echo $action === 'add' ? 'Create Role' : 'Save Changes'; ?>
                </button>
                <a href="role_manager.php" style="background: transparent; border: 1px solid var(--border-color); color: var(--text-secondary); padding: 10px 20px; border-radius: 10px; font-weight: 600; font-size: 0.88rem; text-decoration: none; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fas fa-xmark"></i> Cancel
                </a>
            </div>
        </form>
    </div>
    <?php else: ?>
    <div class="admin-card" style="background: var(--bg-card) !important; border: 1px solid var(--border-color) !important; border-radius: 10px !important; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3) !important; padding: 2rem !important; margin-bottom: 2rem;">
        <h2 style="font-size: 1.15rem; margin-bottom: 1.5rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-color); font-weight: 700;">
            <i class="fas fa-list me-2"></i>All Roles
        </h2>
        <div class="table-responsive">
            <table class="data-table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th style="text-align: left; padding: 12px 10px; color: var(--text-muted); font-size: 0.72rem; text-transform: uppercase; letter-spacing: 1px; border-bottom: 1px solid var(--border-color);">ID</th>
                        <th style="text-align: left; padding: 12px 10px; color: var(--text-muted); font-size: 0.72rem; text-transform: uppercase; letter-spacing: 1px; border-bottom: 1px solid var(--border-color);">Role Name</th>
                        <th style="text-align: left; padding: 12px 10px; color: var(--text-muted); font-size: 0.72rem; text-transform: uppercase; letter-spacing: 1px; border-bottom: 1px solid var(--border-color);">Description</th>
                        <th style="text-align: left; padding: 12px 10px; color: var(--text-muted); font-size: 0.72rem; text-transform: uppercase; letter-spacing: 1px; border-bottom: 1px solid var(--border-color);">Permissions</th>
                        <th style="text-align: right; padding: 12px 10px; color: var(--text-muted); font-size: 0.72rem; text-transform: uppercase; letter-spacing: 1px; border-bottom: 1px solid var(--border-color);">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($roles)): ?>
                    <tr>
                        <td colspan="5" style="padding: 2rem 10px; text-align: center; color: var(--text-muted);">No roles found. Click "Add New Role" to create one.</td>
                    </tr>
                    <?php endif; ?>
                    <?php foreach ($roles as $role): ?>
                    <?php
                        $perms = array_filter(array_map('trim', explode(',', (string) ($role['permissions'] ?? ''))));
                        $roleKey = strtolower((string) $role['name']);
                        $assigned = $userCounts[$roleKey] ?? 0;
                    ?>
                    <tr>
                        <td style="padding: 14px 10px; border-bottom: 1px solid rgba(255,255,255,0.04); color: var(--text-secondary);">#<?php echo (int) $role['id']; ?></td>
                        <td style="padding: 14px 10px; border-bottom: 1px solid rgba(255,255,255,0.04);">
                            <div style="font-weight: 600; color: #fff;"><?php echo htmlspecialchars($role['name']); ?></div>
                            <div style="font-size: 0.75rem; color: var(--text-muted);"><?php echo $assigned; ?> user(s) assigned</div>
                        </td>
                        <td style="padding: 14px 10px; border-bottom: 1px solid rgba(255,255,255,0.04); color: var(--text-secondary);"><?php echo htmlspecialchars($role['description'] ?? ''); ?></td>
                        <td style="padding: 14px 10px; border-bottom: 1px solid rgba(255,255,255,0.04);">
                            <?php if (empty($perms)): ?>
                                <span style="color: var(--text-muted); font-size: 0.82rem;">No permissions</span>
                            <?php else: ?>
                                <div style="display: flex; flex-wrap: wrap; gap: 5px;">
                                    <?php foreach ($perms as $perm): ?>
                                    <span style="display: inline-block; padding: 3px 8px; border-radius: 10px; font-size: 0.7rem; font-weight: 600; background: rgba(var(--primary-rgb), 0.1); color: var(--primary); border: 1px solid rgba(var(--primary-rgb), 0.15);"><?php echo htmlspecialchars($perm); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td style="padding: 14px 10px; border-bottom: 1px solid rgba(255,255,255,0.04); text-align: right; white-space: nowrap;">
                            <a href="?action=edit&id=<?php echo (int) $role['id']; ?>" title="Edit Role" style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 10px; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); color: var(--text-secondary); text-decoration: none; margin-right: 4px;">
                                <i class="fas fa-pen"></i>
                            </a>
                            <a href="?action=delete&id=<?php echo (int) $role['id']; ?>" title="Delete Role" onclick="return confirm('Delete this role permanently?')" style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 10px; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); color: var(--danger); text-decoration: none;">
                                <i class="fas fa-trash-alt"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
</body>
</html>
