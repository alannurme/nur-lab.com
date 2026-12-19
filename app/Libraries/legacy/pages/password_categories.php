<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/password_manager.php';

$conn = pm_pdo();
pm_ensure_tables($conn);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_category') {
        $id          = (int) ($_POST['cat_id'] ?? 0);
        $name        = trim((string) ($_POST['name'] ?? ''));
        $icon        = trim((string) ($_POST['icon'] ?? 'fas fa-folder-closed'));
        $color       = trim((string) ($_POST['color'] ?? '#6366f1'));
        $description = trim((string) ($_POST['description'] ?? ''));
        $sortOrder   = (int) ($_POST['sort_order'] ?? 0);

        if ($name === '') {
            pm_flash_set('error', 'Category name is required.');
            header('Location: ' . ADMIN_URL . '/pages/password_categories.php');
            exit;
        }
        if (! preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $color = '#6366f1';
        }
        if ($icon === '') {
            $icon = 'fas fa-folder-closed';
        }

        $slug = pm_slugify($name);
        $chk  = $conn->prepare("SELECT id FROM password_categories WHERE slug = ? AND id != ? LIMIT 1");
        $chk->execute([$slug, $id]);
        if ($chk->fetch()) {
            $slug .= '-' . substr((string) time(), -4);
        }

        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE password_categories SET name = ?, slug = ?, icon = ?, color = ?, description = ?, sort_order = ? WHERE id = ?");
            $stmt->execute([$name, $slug, $icon, $color, $description !== '' ? $description : null, $sortOrder, $id]);
            pm_flash_set('success', 'Password category updated.');
        } else {
            $stmt = $conn->prepare("INSERT INTO password_categories (name, slug, icon, color, description, sort_order) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $slug, $icon, $color, $description !== '' ? $description : null, $sortOrder]);
            pm_flash_set('success', 'Password category created.');
        }
    } elseif ($action === 'delete_category') {
        $id = (int) ($_POST['cat_id'] ?? 0);
        if ($id > 0) {
            $conn->prepare("UPDATE password_entries SET category_id = NULL WHERE category_id = ?")->execute([$id]);
            $conn->prepare("DELETE FROM password_categories WHERE id = ?")->execute([$id]);
            pm_flash_set('success', 'Category deleted (passwords kept as Uncategorized).');
        }
    }

    header('Location: ' . ADMIN_URL . '/pages/password_categories.php');
    exit;
}

$flash      = pm_flash_get();
$categories = pm_all_categories($conn);
$editCat    = null;
$editId     = (int) ($_GET['edit'] ?? 0);
if ($editId > 0) {
    foreach ($categories as $c) {
        if ((int) $c['id'] === $editId) {
            $editCat = $c;
            break;
        }
    }
}

$page_title   = "Password Categories";
$current_page = "password_categories.php";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    <style>
        .page-header { text-align: left; margin-bottom: 1.75rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.25rem; }
        .page-header h1 { font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px; }
        .admin-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3); padding: 1.5rem; margin-bottom: 1.25rem; }
        .form-label-dark { display: block; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); font-weight: 700; margin-bottom: 0.38rem; }
        .form-control-dark { width: 100%; background: var(--bg-input); border: 1px solid var(--border-color); color: #fff; border-radius: 8px; padding: 0.52rem 0.85rem; font-size: 0.86rem; outline: none; }
        .cat-form-grid { display: grid; grid-template-columns: 1.3fr 1fr 0.6fr 0.6fr 1.6fr auto; gap: 0.85rem; align-items: end; }
        @media (max-width: 992px) { .cat-form-grid { grid-template-columns: 1fr 1fr; } }
        @media (max-width: 576px) { .cat-form-grid { grid-template-columns: 1fr; } }
        .premium-btn { background: var(--primary); border: 1px solid var(--primary); color: #fff; padding: 0.52rem 1rem; border-radius: 8px; font-weight: 600; font-size: 0.84rem; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
        .btn-ghost { background: var(--bg-input); border: 1px solid var(--border-color); color: var(--text-muted); padding: 0.48rem 0.85rem; border-radius: 8px; font-size: 0.82rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
        .data-table-container { overflow-x: auto; -webkit-overflow-scrolling: touch; width: 100%; }
        .admin-table { width: 100%; border-collapse: collapse; }
        .admin-table th { background: var(--bg-darker); padding: 12px 14px; color: var(--text-muted); font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; border-bottom: 1px solid var(--border-color); text-align: left; }
        .admin-table td { padding: 12px 14px; vertical-align: middle; color: #fff; font-size: 0.86rem; border-bottom: 1px solid var(--border-color); }
        .btn-sm-action { padding: 5px 10px; border-radius: 7px; font-size: 0.76rem; font-weight: 600; border: 1px solid var(--border-color); background: var(--bg-input); color: #fff; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; }
        .alert-box { padding: 0.85rem 1rem; border-radius: 10px; font-size: 0.86rem; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: rgba(var(--success-rgb), 0.12); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.25); }
        .alert-error { background: rgba(var(--danger-rgb), 0.12); color: var(--danger); border: 1px solid rgba(var(--danger-rgb), 0.25); }
    </style>

    <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h6 class="text-uppercase text-danger fw-bold mb-2" style="letter-spacing: 4px; font-size: 0.75rem;">Password Manager // Categories</h6>
            <h1>Password Categories</h1>
        </div>
        <div>
            <a href="password_manager.php" class="premium-btn"><i class="fas fa-key"></i> All Passwords</a>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="alert-box <?php echo $flash['type'] === 'success' ? 'alert-success' : 'alert-error'; ?>">
            <i class="fas <?php echo $flash['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
            <span><?php echo pm_h($flash['text']); ?></span>
        </div>
    <?php endif; ?>

    <div class="admin-card">
        <h3 style="margin:0 0 1rem; font-size:1rem; color:#fff;">
            <i class="fas <?php echo $editCat ? 'fa-edit' : 'fa-folder-plus'; ?> text-primary me-2"></i>
            <?php echo $editCat ? 'Edit Category' : 'Add Password Category'; ?>
        </h3>
        <form method="POST" class="cat-form-grid">
            <input type="hidden" name="action" value="save_category">
            <input type="hidden" name="cat_id" value="<?php echo (int) ($editCat['id'] ?? 0); ?>">
            <div>
                <label class="form-label-dark">Category Name *</label>
                <input type="text" name="name" class="form-control-dark" required placeholder="e.g. Payment Gateways" value="<?php echo pm_h($editCat['name'] ?? ''); ?>">
            </div>
            <div>
                <label class="form-label-dark">Icon Class</label>
                <input type="text" name="icon" class="form-control-dark" placeholder="fas fa-key" value="<?php echo pm_h($editCat['icon'] ?? 'fas fa-folder-closed'); ?>">
            </div>
            <div>
                <label class="form-label-dark">Color</label>
                <input type="color" name="color" class="form-control-dark" style="height: 38px; padding: 3px;" value="<?php echo pm_h($editCat['color'] ?? '#6366f1'); ?>">
            </div>
            <div>
                <label class="form-label-dark">Order</label>
                <input type="number" name="sort_order" class="form-control-dark" value="<?php echo (int) ($editCat['sort_order'] ?? 0); ?>">
            </div>
            <div>
                <label class="form-label-dark">Description</label>
                <input type="text" name="description" class="form-control-dark" placeholder="Optional description..." value="<?php echo pm_h($editCat['description'] ?? ''); ?>">
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="premium-btn"><i class="fas fa-save"></i> <?php echo $editCat ? 'Update' : 'Add'; ?></button>
                <?php if ($editCat): ?>
                    <a href="password_categories.php" class="btn-ghost">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="admin-card">
        <div class="data-table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Description</th>
                        <th>Passwords</th>
                        <th>Order</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categories)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-4" style="color: var(--text-muted);">No categories found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td>
                                    <span style="display:inline-flex; align-items:center; gap:8px; font-weight:600;">
                                        <span style="width:28px; height:28px; border-radius:8px; background:<?php echo pm_h($cat['color']); ?>22; color:<?php echo pm_h($cat['color']); ?>; display:inline-flex; align-items:center; justify-content:center;">
                                            <i class="<?php echo pm_h($cat['icon']); ?>"></i>
                                        </span>
                                        <?php echo pm_h($cat['name']); ?>
                                    </span>
                                </td>
                                <td style="color: var(--text-muted);"><?php echo pm_h($cat['description'] ?: '—'); ?></td>
                                <td><strong><?php echo number_format((int) $cat['entry_count']); ?></strong></td>
                                <td><?php echo (int) $cat['sort_order']; ?></td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <a href="password_categories.php?edit=<?php echo (int) $cat['id']; ?>" class="btn-sm-action"><i class="fas fa-edit"></i> Edit</a>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete category <?php echo pm_h($cat['name']); ?>? Passwords in it will become Uncategorized.');">
                                        <input type="hidden" name="action" value="delete_category">
                                        <input type="hidden" name="cat_id" value="<?php echo (int) $cat['id']; ?>">
                                        <button type="submit" class="btn-sm-action" style="color: var(--danger);"><i class="fas fa-trash"></i> Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
