<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/sms_manager.php';

$conn = sms_pdo();
sms_ensure_tables($conn);

$page_title   = 'SMS Packages';
$current_page = 'sms_packages.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'save_package') {
            $id          = (int) ($_POST['package_id'] ?? 0);
            $name        = trim((string) ($_POST['name'] ?? ''));
            $smsCount    = max(0, (int) ($_POST['sms_count'] ?? 0));
            $price       = max(0, (float) ($_POST['price'] ?? 0));
            $currency    = strtoupper(trim((string) ($_POST['currency'] ?? 'BDT')));
            $description = trim((string) ($_POST['description'] ?? ''));
            $status      = (string) ($_POST['status'] ?? 'active');
            $status      = in_array($status, ['active', 'inactive'], true) ? $status : 'active';
            $order       = (int) ($_POST['display_order'] ?? 0);
            $validity    = max(0, (int) ($_POST['validity_days'] ?? 0));

            if ($name === '') {
                sms_flash_set('error', 'Package name is required.');
            } elseif ($smsCount <= 0) {
                sms_flash_set('error', 'SMS count must be greater than zero.');
            } else {
                $slug = sms_slugify($name);
                $chk  = $conn->prepare('SELECT id FROM sms_packages WHERE slug = ? AND id != ? LIMIT 1');
                $chk->execute([$slug, $id]);
                if ($chk->fetch()) {
                    $slug .= '-' . substr((string) time(), -4);
                }
                if ($currency === '' || strlen($currency) > 10) {
                    $currency = 'BDT';
                }

                if ($id > 0) {
                    $stmt = $conn->prepare('UPDATE sms_packages SET name = ?, slug = ?, sms_count = ?, price = ?, currency = ?, description = ?, status = ?, display_order = ?, validity_days = ? WHERE id = ?');
                    $stmt->execute([$name, $slug, $smsCount, $price, $currency, $description !== '' ? $description : null, $status, $order, $validity, $id]);
                    sms_flash_set('success', 'SMS package updated.');
                } else {
                    $stmt = $conn->prepare('INSERT INTO sms_packages (name, slug, sms_count, price, currency, description, status, display_order, validity_days) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $stmt->execute([$name, $slug, $smsCount, $price, $currency, $description !== '' ? $description : null, $status, $order, $validity]);
                    sms_flash_set('success', 'SMS package created.');
                }
            }
        } elseif ($action === 'toggle_package') {
            $id = (int) ($_POST['package_id'] ?? 0);
            if ($id > 0) {
                $conn->prepare("UPDATE sms_packages SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?")->execute([$id]);
                sms_flash_set('success', 'Package status updated.');
            }
        } elseif ($action === 'delete_package') {
            $id = (int) ($_POST['package_id'] ?? 0);
            if ($id > 0) {
                $conn->prepare('DELETE FROM sms_packages WHERE id = ?')->execute([$id]);
                sms_flash_set('success', 'SMS package deleted.');
            }
        }
    } catch (Throwable $e) {
        sms_flash_set('error', 'Action failed: ' . $e->getMessage());
    }
    header('Location: ' . ADMIN_URL . '/pages/sms_packages.php');
    exit;
}

$flash    = sms_flash_get();
$packages = $conn->query('SELECT * FROM sms_packages ORDER BY display_order ASC, id ASC')->fetchAll();

$editPkg = null;
$editId  = (int) ($_GET['edit'] ?? 0);
if ($editId > 0) {
    foreach ($packages as $p) {
        if ((int) $p['id'] === $editId) {
            $editPkg = $p;
            break;
        }
    }
}

require_once dirname(__DIR__) . '/includes/header.php';
?>
<link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/sms-manager.css?v=<?php echo @filemtime(LEGACY_PUBLIC . 'admin/css/sms-manager.css') ?: time(); ?>">

<div class="main-content">
<div class="sms-wrap">

    <div class="sms-header">
        <div>
            <p class="sms-eyebrow">SMS Manager // Packages</p>
            <h1>SMS Packages</h1>
            <p>Create SMS bundles that you sell to your customers.</p>
        </div>
        <div class="sms-header-actions">
            <a href="<?php echo ADMIN_URL; ?>/pages/sms_manager.php" class="sms-btn"><i class="fas fa-gauge-high"></i> Overview</a>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="sms-alert <?php echo $flash['type'] === 'success' ? 'success' : 'error'; ?>">
            <i class="fas <?php echo $flash['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
            <span><?php echo sms_h($flash['msg']); ?></span>
        </div>
    <?php endif; ?>

    <div class="sms-card">
        <h3><i class="fas <?php echo $editPkg ? 'fa-edit' : 'fa-plus-circle'; ?>"></i> <?php echo $editPkg ? 'Edit SMS Package' : 'Add New SMS Package'; ?></h3>
        <form method="POST">
            <input type="hidden" name="action" value="save_package">
            <input type="hidden" name="package_id" value="<?php echo (int) ($editPkg['id'] ?? 0); ?>">
            <input type="hidden" name="csrf_test_name" value="<?php echo sms_h(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
            <div class="sms-form-grid">
                <div>
                    <label class="sms-label">Package Name *</label>
                    <input type="text" name="name" class="sms-input" required placeholder="e.g. Starter 1000 SMS" value="<?php echo sms_h($editPkg['name'] ?? ''); ?>">
                </div>
                <div>
                    <label class="sms-label">SMS Count *</label>
                    <input type="number" name="sms_count" class="sms-input" min="1" required placeholder="1000" value="<?php echo (int) ($editPkg['sms_count'] ?? 1000); ?>">
                </div>
                <div>
                    <label class="sms-label">Price *</label>
                    <input type="number" name="price" class="sms-input" min="0" step="0.01" required placeholder="500.00" value="<?php echo sms_h($editPkg['price'] ?? '0.00'); ?>">
                </div>
                <div>
                    <label class="sms-label">Currency</label>
                    <input type="text" name="currency" class="sms-input" maxlength="10" placeholder="BDT" value="<?php echo sms_h($editPkg['currency'] ?? 'BDT'); ?>">
                </div>
                <div>
                    <label class="sms-label">Status</label>
                    <select name="status" class="sms-select">
                        <option value="active" <?php echo (($editPkg['status'] ?? 'active') === 'active') ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo (($editPkg['status'] ?? '') === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                <div>
                    <label class="sms-label">Display Order</label>
                    <input type="number" name="display_order" class="sms-input" value="<?php echo (int) ($editPkg['display_order'] ?? 0); ?>">
                </div>
                <div>
                    <label class="sms-label">Validity (Days)</label>
                    <input type="number" name="validity_days" class="sms-input" min="0" step="1" value="<?php echo max(0, (int) ($editPkg['validity_days'] ?? 0)); ?>">
                    <div class="sms-sub">0 = no expiry · 180 = 6 Months · 365 = 1 Year</div>
                </div>
            </div>
            <div style="margin-top: 0.9rem;">
                <label class="sms-label">Description</label>
                <textarea name="description" class="sms-textarea" style="min-height: 70px;" placeholder="Optional details shown to customers..."><?php echo sms_h($editPkg['description'] ?? ''); ?></textarea>
            </div>
            <div style="margin-top: 1rem; display: flex; gap: 8px; flex-wrap: wrap;">
                <button type="submit" class="sms-btn primary"><i class="fas fa-save"></i> <?php echo $editPkg ? 'Update Package' : 'Create Package'; ?></button>
                <?php if ($editPkg): ?>
                    <a href="<?php echo ADMIN_URL; ?>/pages/sms_packages.php" class="sms-btn">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="sms-card">
        <h3><i class="fas fa-box-open"></i> All Packages (<?php echo count($packages); ?>)</h3>
        <div class="sms-table-wrap">
            <table class="sms-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Package</th>
                        <th>SMS Count</th>
                        <th>Price</th>
                        <th>Per SMS</th>
                        <th>Validity</th>
                        <th>Status</th>
                        <th>Order</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($packages)): ?>
                        <tr>
                            <td colspan="9" class="sms-empty"><i class="fas fa-box-open"></i>No SMS packages yet. Create your first package above.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($packages as $p): ?>
                            <?php $perSms = (int) $p['sms_count'] > 0 ? ((float) $p['price'] / (int) $p['sms_count']) : 0; ?>
                            <tr>
                                <td class="sms-sub">#<?php echo (int) $p['id']; ?></td>
                                <td>
                                    <div class="sms-strong"><?php echo sms_h($p['name']); ?></div>
                                    <?php if (! empty($p['description'])): ?>
                                        <div class="sms-sub"><?php echo sms_h(mb_strimwidth((string) $p['description'], 0, 80, '…')); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="sms-strong"><?php echo number_format((int) $p['sms_count']); ?></td>
                                <td class="sms-strong"><?php echo sms_h($p['currency']); ?> <?php echo number_format((float) $p['price'], 2); ?></td>
                                <td class="sms-sub"><?php echo sms_h($p['currency']); ?> <?php echo number_format($perSms, 4); ?></td>
                                <td class="sms-sub"><?php echo sms_h(sms_format_validity((int) ($p['validity_days'] ?? 0))); ?></td>
                                <td><span class="sms-badge <?php echo sms_h($p['status']); ?>"><?php echo sms_h(ucfirst((string) $p['status'])); ?></span></td>
                                <td><?php echo (int) $p['display_order']; ?></td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <div class="sms-actions" style="justify-content: flex-end;">
                                        <a href="<?php echo ADMIN_URL; ?>/pages/sms_packages.php?edit=<?php echo (int) $p['id']; ?>" class="sms-btn sm"><i class="fas fa-edit"></i> Edit</a>
                                        <form method="POST" class="sms-inline-form">
                                            <input type="hidden" name="action" value="toggle_package">
                                            <input type="hidden" name="package_id" value="<?php echo (int) $p['id']; ?>">
                                            <input type="hidden" name="csrf_test_name" value="<?php echo sms_h(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                                            <button type="submit" class="sms-btn sm"><i class="fas fa-toggle-on"></i> <?php echo $p['status'] === 'active' ? 'Disable' : 'Enable'; ?></button>
                                        </form>
                                        <form method="POST" class="sms-inline-form" onsubmit="return confirm('Delete package <?php echo sms_h(addslashes((string) $p['name'])); ?>?');">
                                            <input type="hidden" name="action" value="delete_package">
                                            <input type="hidden" name="package_id" value="<?php echo (int) $p['id']; ?>">
                                            <input type="hidden" name="csrf_test_name" value="<?php echo sms_h(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                                            <button type="submit" class="sms-btn sm danger"><i class="fas fa-trash"></i> Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
