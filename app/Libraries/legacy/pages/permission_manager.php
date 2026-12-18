<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

require_once dirname(__DIR__) . '/models/Role.php';
$roleModel = new Role();
$availablePermissions = Role::availablePermissions();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_permissions'])) {
    $posted = $_POST['permissions'] ?? [];
    $roles = $roleModel->getAllRoles();
    $saved = 0;
    foreach ($roles as $role) {
        $rid = (int) $role['id'];
        $selected = [];
        if (isset($posted[$rid]) && is_array($posted[$rid])) {
            $selected = array_values(array_intersect($availablePermissions, $posted[$rid]));
        }
        if ($roleModel->updateRole($rid, $role['name'], implode(',', $selected), null)) {
            $saved++;
        }
    }
    if ($saved > 0) {
        $message = 'Permissions saved successfully!';
    } else {
        $error = 'Failed to save permissions.';
    }
}

$roles = $roleModel->getAllRoles();
$rolePermissions = [];
foreach ($roles as $role) {
    $rolePermissions[(int) $role['id']] = array_map('trim', explode(',', (string) ($role['permissions'] ?? '')));
}

$page_title = 'Permission Manager';
$current_page = 'permission_manager.php';

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    <div class="v7-admin-header reveal" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; gap: 1.5rem; flex-wrap: wrap;">
        <div>
            <p style="font-size: 0.72rem; color: var(--primary); font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin: 0 0 4px 0;">Administration // Permissions</p>
            <h1 style="font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px;">Permission Manager</h1>
            <p style="color: var(--text-muted); margin: 4px 0 0 0; font-size: 0.85rem;">Choose what each role is allowed to access. Check the permissions for every role and save.</p>
        </div>
        <div style="display: flex; gap: 0.6rem; flex-wrap: wrap;">
            <a href="administration.php" class="btn btn-secondary" style="border-radius: 10px; padding: 0.6rem 1.2rem; font-size: 0.85rem;"><i class="fas fa-arrow-left me-2"></i> Administration Users</a>
            <a href="role_manager.php" class="btn btn-secondary" style="border-radius: 10px; padding: 0.6rem 1.2rem; font-size: 0.85rem;"><i class="fas fa-user-tag me-2"></i> Role Manager</a>
        </div>
    </div>

    <?php if ($message): ?>
    <div style="background: rgba(var(--success-rgb), 0.1); border: 1px solid rgba(var(--success-rgb), 0.15); color: var(--success); padding: 1rem; border-radius: 10px; margin-bottom: 2rem;">
        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
    </div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div style="background: rgba(var(--danger-rgb), 0.1); border: 1px solid rgba(var(--danger-rgb), 0.15); color: var(--danger); padding: 1rem; border-radius: 10px; margin-bottom: 2rem;">
        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
    </div>
    <?php endif; ?>

    <style>
        .perm-matrix { width: 100%; border-collapse: collapse; min-width: 900px; }
        .perm-matrix th, .perm-matrix td { padding: 12px 10px; border-bottom: 1px solid rgba(255, 255, 255, 0.05); }
        .perm-matrix thead th {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--text-muted);
            border-bottom: 1px solid var(--border-color);
            white-space: nowrap;
        }
        .perm-matrix .perm-head-vertical {
            writing-mode: vertical-rl;
            transform: rotate(180deg);
            height: 130px;
            text-align: left;
            padding: 10px 6px;
            vertical-align: bottom;
        }
        .perm-matrix tbody tr:hover { background: rgba(255, 255, 255, 0.015); }
        .perm-matrix .perm-role-col {
            position: sticky;
            left: 0;
            background: var(--bg-card);
            z-index: 2;
            min-width: 170px;
            border-right: 1px solid var(--border-color);
        }
        .perm-matrix thead .perm-role-col { z-index: 3; }
        .perm-check-cell { text-align: center; }
        .perm-check {
            appearance: none;
            -webkit-appearance: none;
            width: 18px;
            height: 18px;
            border-radius: 10px;
            border: 1px solid #3a3f51;
            background: var(--bg-input);
            cursor: pointer;
            position: relative;
            vertical-align: middle;
            transition: all 0.15s ease;
        }
        .perm-check:hover { border-color: var(--primary); }
        .perm-check:checked { background: var(--primary); border-color: var(--primary); }
        .perm-check:checked::after {
            content: '';
            position: absolute;
            left: 5px;
            top: 1px;
            width: 5px;
            height: 10px;
            border: solid #fff;
            border-width: 0 2px 2px 0;
            transform: rotate(45deg);
        }
        .perm-role-desc { font-size: 0.75rem; color: var(--text-muted); margin-top: 2px; }
    </style>

    <div class="admin-card" style="background: var(--bg-card) !important; border: 1px solid var(--border-color) !important; border-radius: 10px !important; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3) !important; padding: 2rem !important; margin-bottom: 2rem;">
        <h2 style="font-size: 1.15rem; margin-bottom: 0.5rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-color); font-weight: 700;">
            <i class="fas fa-key me-2"></i>Permissions Matrix
        </h2>
        <p style="color: var(--text-muted); font-size: 0.85rem; margin: 0.75rem 0 1.5rem 0;">Tick the permissions each role should have, then click Save Permissions. To add or remove a role, use the <a href="role_manager.php" style="color: var(--primary);">Role Manager</a>.</p>

        <form method="POST">
            <div class="table-responsive" style="overflow-x: auto;">
                <table class="perm-matrix">
                    <thead>
                        <tr>
                            <th class="perm-role-col" style="text-align: left;">Role</th>
                            <?php foreach ($availablePermissions as $perm): ?>
                            <th class="perm-head-vertical" title="<?php echo htmlspecialchars($perm); ?>"><?php echo htmlspecialchars($perm); ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($roles)): ?>
                        <tr>
                            <td colspan="<?php echo count($availablePermissions) + 1; ?>" style="padding: 2rem 10px; text-align: center; color: var(--text-muted);">No roles found. Create a role in the Role Manager first.</td>
                        </tr>
                        <?php endif; ?>
                        <?php foreach ($roles as $role): ?>
                        <?php $rid = (int) $role['id']; $assignedPerms = $rolePermissions[$rid] ?? []; ?>
                        <tr>
                            <td class="perm-role-col">
                                <div style="font-weight: 600; color: #fff;"><?php echo htmlspecialchars($role['name']); ?></div>
                                <?php if (!empty($role['description'])): ?>
                                <div class="perm-role-desc"><?php echo htmlspecialchars($role['description']); ?></div>
                                <?php endif; ?>
                            </td>
                            <?php foreach ($availablePermissions as $perm): ?>
                            <td class="perm-check-cell">
                                <input type="checkbox" class="perm-check" name="permissions[<?php echo $rid; ?>][]" value="<?php echo htmlspecialchars($perm); ?>" <?php echo in_array($perm, $assignedPerms, true) ? 'checked' : ''; ?> aria-label="<?php echo htmlspecialchars($role['name'] . ' - ' . $perm); ?>">
                            </td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 1.5rem;">
                <button type="submit" name="save_permissions" value="1" style="background: var(--primary); border: 1px solid var(--primary); color: #fff; padding: 10px 20px; border-radius: 10px; font-weight: 600; font-size: 0.88rem; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fas fa-save"></i> Save Permissions
                </button>
            </div>
        </form>
    </div>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
</body>
</html>
