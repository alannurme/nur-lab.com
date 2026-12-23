<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/mosque_manager.php';

$conn = mosque_pdo();
mosque_ensure_tables($conn);

$page_title   = 'Roles & Permissions';
$current_page = 'mosque_roles.php';
$allPerms     = mosque_available_permissions();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'save_role') {
            $id          = (int) ($_POST['role_id'] ?? 0);
            $name        = trim((string) ($_POST['name'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $status      = (string) ($_POST['status'] ?? 'active');
            $status      = in_array($status, ['active', 'inactive'], true) ? $status : 'active';
            $order       = (int) ($_POST['display_order'] ?? 0);
            $postedPerms = is_array($_POST['permissions'] ?? null) ? $_POST['permissions'] : [];
            $cleanPerms  = array_values(array_filter(array_map('strval', $postedPerms), static fn ($k) => isset($allPerms[$k])));
            $permsJson   = json_encode($cleanPerms);

            if ($name === '') {
                mosque_flash_set('error', 'Role name is required.');
            } else {
                $slug = mosque_slugify($name);
                $chk  = $conn->prepare('SELECT id FROM mosque_roles WHERE slug = ? AND id != ? LIMIT 1');
                $chk->execute([$slug, $id]);
                if ($chk->fetch()) {
                    $slug .= '-' . substr((string) time(), -4);
                }

                if ($id > 0) {
                    $stmt = $conn->prepare('UPDATE mosque_roles SET name = ?, slug = ?, description = ?, permissions = ?, status = ?, display_order = ? WHERE id = ?');
                    $stmt->execute([$name, $slug, $description !== '' ? $description : null, $permsJson, $status, $order, $id]);
                    mosque_flash_set('success', 'Role updated.');
                } else {
                    $stmt = $conn->prepare('INSERT INTO mosque_roles (name, slug, description, permissions, is_system, status, display_order) VALUES (?, ?, ?, ?, 0, ?, ?)');
                    $stmt->execute([$name, $slug, $description !== '' ? $description : null, $permsJson, $status, $order]);
                    mosque_flash_set('success', 'Role created.');
                }
            }
        } elseif ($action === 'toggle_role') {
            $id = (int) ($_POST['role_id'] ?? 0);
            if ($id > 0) {
                $conn->prepare("UPDATE mosque_roles SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?")->execute([$id]);
                mosque_flash_set('success', 'Role status updated.');
            }
        } elseif ($action === 'delete_role') {
            $id = (int) ($_POST['role_id'] ?? 0);
            if ($id > 0) {
                $chk = $conn->prepare('SELECT is_system FROM mosque_roles WHERE id = ? LIMIT 1');
                $chk->execute([$id]);
                $row = $chk->fetch();
                if ($row && (int) $row['is_system'] === 1) {
                    mosque_flash_set('error', 'Default system roles cannot be deleted. You can edit or disable them instead.');
                } else {
                    $conn->prepare('DELETE FROM mosque_roles WHERE id = ?')->execute([$id]);
                    mosque_flash_set('success', 'Role deleted.');
                }
            }
        }
    } catch (Throwable $e) {
        mosque_flash_set('error', 'Action failed: ' . $e->getMessage());
    }
    header('Location: ' . ADMIN_URL . '/pages/mosque_roles.php');
    exit;
}

$flash = mosque_flash_get();
$roles = $conn->query('SELECT * FROM mosque_roles ORDER BY display_order ASC, id ASC')->fetchAll();

$editRole      = null;
$editRolePerms = [];
$editId        = (int) ($_GET['edit'] ?? 0);
if ($editId > 0) {
    foreach ($roles as $r) {
        if ((int) $r['id'] === $editId) {
            $editRole      = $r;
            $editRolePerms = mosque_decode_permissions($r['permissions'] ?? '');
            break;
        }
    }
}

require_once dirname(__DIR__) . '/includes/header.php';
?>
<link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/sms-manager.css?v=<?php echo @filemtime(LEGACY_PUBLIC . 'admin/css/sms-manager.css') ?: time(); ?>">

<style>
.msq-modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(2, 6, 23, 0.72);
    backdrop-filter: blur(4px);
    z-index: 9999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 1.25rem;
    overflow-y: auto;
}
.msq-modal-overlay.open { display: flex; }
.msq-modal-dialog {
    width: 100%;
    max-width: 780px;
    max-height: calc(100vh - 2.5rem);
    overflow-y: auto;
    position: relative;
}
.msq-modal-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    margin-bottom: 1rem;
    padding-bottom: 0.75rem;
    border-bottom: 1px solid var(--border-color);
}
.msq-modal-head h3 { margin: 0; }
.msq-modal-close {
    width: 34px;
    height: 34px;
    border-radius: 9px;
    border: 1px solid var(--border-color);
    background: var(--bg-input);
    color: var(--text-primary);
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
}
.msq-modal-close:hover { border-color: var(--danger); color: var(--danger); }
.msq-perm-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
    gap: 0.6rem;
    margin-top: 0.45rem;
}
.msq-perm-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0.6rem 0.75rem;
    border-radius: 9px;
    border: 1px solid var(--border-color);
    background: var(--bg-input);
    color: var(--text-primary);
    font-size: 0.83rem;
    cursor: pointer;
    user-select: none;
}
.msq-perm-item input[type="checkbox"] {
    width: 15px;
    height: 15px;
    accent-color: var(--primary);
    flex-shrink: 0;
}
.msq-perm-badges {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
}
</style>

<div class="main-content">
<div class="sms-wrap">

    <div class="sms-header">
        <div>
            <p class="sms-eyebrow">Mosque Management // Roles &amp; Permissions</p>
            <h1>Roles &amp; Permissions</h1>
            <p>Define user roles and access permissions available inside each mosque account.</p>
        </div>
        <div class="sms-header-actions">
            <button type="button" class="sms-btn primary" id="openAddRoleBtn"><i class="fas fa-plus"></i> Add Role</button>
            <a href="<?php echo ADMIN_URL; ?>/pages/mosque_dashboard.php" class="sms-btn"><i class="fas fa-gauge-high"></i> Dashboard</a>
            <a href="<?php echo ADMIN_URL; ?>/pages/mosque_list.php" class="sms-btn"><i class="fas fa-mosque"></i> Mosque List</a>
            <a href="<?php echo ADMIN_URL; ?>/pages/mosque_packages.php" class="sms-btn"><i class="fas fa-box-open"></i> Package</a>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="sms-alert <?php echo $flash['type'] === 'success' ? 'success' : 'error'; ?>">
            <i class="fas <?php echo $flash['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
            <span><?php echo mosque_h($flash['msg']); ?></span>
        </div>
    <?php endif; ?>

    <div class="msq-modal-overlay <?php echo $editRole ? 'open' : ''; ?>" id="roleModal" role="dialog" aria-modal="true" aria-labelledby="roleModalTitle">
        <div class="sms-card msq-modal-dialog">
            <div class="msq-modal-head">
                <h3 id="roleModalTitle"><i class="fas <?php echo $editRole ? 'fa-edit' : 'fa-user-shield'; ?>"></i> <?php echo $editRole ? 'Edit Role' : 'Add Role'; ?></h3>
                <button type="button" class="msq-modal-close" id="closeRoleModalBtn" aria-label="Close"><i class="fas fa-xmark"></i></button>
            </div>
            <form method="POST" id="roleForm">
                <input type="hidden" name="action" value="save_role">
                <input type="hidden" name="role_id" id="role_id" value="<?php echo (int) ($editRole['id'] ?? 0); ?>">
                <input type="hidden" name="csrf_test_name" value="<?php echo mosque_h(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                <div class="sms-form-grid cols-3">
                    <div class="sms-field">
                        <label class="sms-label">Role Name *</label>
                        <input type="text" name="name" id="role_name" class="sms-input" required placeholder="e.g. Accountant" value="<?php echo mosque_h($editRole['name'] ?? ''); ?>">
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Display Order</label>
                        <input type="number" name="display_order" id="role_order" class="sms-input" value="<?php echo mosque_h($editRole['display_order'] ?? '0'); ?>">
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Status</label>
                        <select name="status" id="role_status" class="sms-select">
                            <option value="active" <?php echo ($editRole['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($editRole['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="sms-field span-full">
                        <label class="sms-label">Description</label>
                        <input type="text" name="description" id="role_desc" class="sms-input" placeholder="Short summary of what this role can do" value="<?php echo mosque_h($editRole['description'] ?? ''); ?>">
                    </div>
                    <div class="sms-field span-full">
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                            <label class="sms-label" style="margin:0;">Permissions</label>
                            <div style="display:flex; gap:6px;">
                                <button type="button" class="sms-btn sm" id="permSelectAllBtn">Select All</button>
                                <button type="button" class="sms-btn sm" id="permClearAllBtn">Clear</button>
                            </div>
                        </div>
                        <div class="msq-perm-grid">
                            <?php foreach ($allPerms as $permKey => $permLabel): ?>
                                <label class="msq-perm-item">
                                    <input type="checkbox" name="permissions[]" class="msq-perm-check" value="<?php echo mosque_h($permKey); ?>" <?php echo in_array($permKey, $editRolePerms, true) ? 'checked' : ''; ?>>
                                    <span><?php echo mosque_h($permLabel); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="sms-form-actions">
                    <button type="submit" class="sms-btn primary" id="roleSubmitBtn"><i class="fas fa-save"></i> <?php echo $editRole ? 'Update Role' : 'Add Role'; ?></button>
                    <button type="button" class="sms-btn" id="cancelRoleModalBtn">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <div class="sms-card">
        <h3><i class="fas fa-user-shield"></i> All Roles (<?php echo count($roles); ?>)</h3>
        <?php if (empty($roles)): ?>
            <div class="sms-empty">
                <i class="fas fa-user-shield"></i>
                No roles found. Click <strong>Add Role</strong> to create one.
            </div>
        <?php else: ?>
            <div class="sms-table-wrap">
                <table class="sms-table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Role</th>
                            <th>Permissions</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($roles as $r):
                            $rPerms = mosque_decode_permissions($r['permissions'] ?? '');
                            $isSys  = (int) ($r['is_system'] ?? 0) === 1;
                        ?>
                            <tr>
                                <td><?php echo (int) $r['display_order']; ?></td>
                                <td>
                                    <div class="sms-strong">
                                        <?php echo mosque_h($r['name']); ?>
                                        <?php if ($isSys): ?>
                                            <span class="sms-badge neutral" style="margin-left: 6px; font-size: 0.65rem;">Default</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (! empty($r['description'])): ?>
                                        <div class="sms-sub"><?php echo mosque_h($r['description']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (empty($rPerms)): ?>
                                        <span class="sms-sub">No permissions assigned</span>
                                    <?php else: ?>
                                        <div class="msq-perm-badges">
                                            <?php foreach ($rPerms as $pk): ?>
                                                <span class="sms-badge neutral"><?php echo mosque_h($allPerms[$pk] ?? $pk); ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="sms-badge <?php echo mosque_h($r['status']); ?>"><?php echo mosque_h(ucfirst((string) $r['status'])); ?></span></td>
                                <td>
                                    <div class="sms-actions">
                                        <a href="<?php echo ADMIN_URL; ?>/pages/mosque_roles.php?edit=<?php echo (int) $r['id']; ?>" class="sms-btn sm"><i class="fas fa-edit"></i> Edit</a>
                                        <form method="POST" class="sms-inline-form">
                                            <input type="hidden" name="action" value="toggle_role">
                                            <input type="hidden" name="role_id" value="<?php echo (int) $r['id']; ?>">
                                            <input type="hidden" name="csrf_test_name" value="<?php echo mosque_h(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                                            <button type="submit" class="sms-btn sm"><i class="fas fa-power-off"></i> Toggle</button>
                                        </form>
                                        <?php if (! $isSys): ?>
                                            <form method="POST" class="sms-inline-form" onsubmit="return confirm('Delete this role?');">
                                                <input type="hidden" name="action" value="delete_role">
                                                <input type="hidden" name="role_id" value="<?php echo (int) $r['id']; ?>">
                                                <input type="hidden" name="csrf_test_name" value="<?php echo mosque_h(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                                                <button type="submit" class="sms-btn sm danger"><i class="fas fa-trash"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</div>
</div>

<script>
(function() {
    var modal = document.getElementById('roleModal');
    var openBtn = document.getElementById('openAddRoleBtn');
    var closeBtn = document.getElementById('closeRoleModalBtn');
    var cancelBtn = document.getElementById('cancelRoleModalBtn');
    var titleEl = document.getElementById('roleModalTitle');
    var submitBtn = document.getElementById('roleSubmitBtn');
    var form = document.getElementById('roleForm');
    var selectAllBtn = document.getElementById('permSelectAllBtn');
    var clearAllBtn = document.getElementById('permClearAllBtn');
    if (!modal || !openBtn) return;

    function openAddModal() {
        if (form) form.reset();
        document.getElementById('role_id').value = '0';
        document.getElementById('role_name').value = '';
        document.getElementById('role_order').value = '0';
        document.getElementById('role_status').value = 'active';
        document.getElementById('role_desc').value = '';
        modal.querySelectorAll('.msq-perm-check').forEach(function(cb) { cb.checked = false; });
        if (titleEl) titleEl.innerHTML = '<i class="fas fa-user-shield"></i> Add Role';
        if (submitBtn) submitBtn.innerHTML = '<i class="fas fa-save"></i> Add Role';
        modal.classList.add('open');
        document.body.style.overflow = 'hidden';
    }
    function closeModal() {
        modal.classList.remove('open');
        document.body.style.overflow = '';
    }
    if (selectAllBtn) {
        selectAllBtn.addEventListener('click', function() {
            modal.querySelectorAll('.msq-perm-check').forEach(function(cb) { cb.checked = true; });
        });
    }
    if (clearAllBtn) {
        clearAllBtn.addEventListener('click', function() {
            modal.querySelectorAll('.msq-perm-check').forEach(function(cb) { cb.checked = false; });
        });
    }
    openBtn.addEventListener('click', openAddModal);
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', function(e) { if (e.target === modal) closeModal(); });
    document.addEventListener('keydown', function(e) { if (e.key === 'Escape' && modal.classList.contains('open')) closeModal(); });
    if (modal.classList.contains('open')) document.body.style.overflow = 'hidden';
})();
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
