<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/mosque_manager.php';

$conn = mosque_pdo();
mosque_ensure_tables($conn);

$page_title   = 'Mosque Package';
$current_page = 'mosque_packages.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'save_package') {
            $id          = (int) ($_POST['package_id'] ?? 0);
            $name        = trim((string) ($_POST['name'] ?? ''));
            $price       = max(0, (float) ($_POST['price'] ?? 0));
            $currency    = strtoupper(trim((string) ($_POST['currency'] ?? 'BDT')));
            $validity    = max(0, (int) ($_POST['validity_days'] ?? 30));
            $maxMembers  = max(0, (int) ($_POST['max_members'] ?? 0));
            $maxAdmins   = max(1, (int) ($_POST['max_admins'] ?? 1));
            $features    = trim((string) ($_POST['features'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $status      = (string) ($_POST['status'] ?? 'active');
            $status      = in_array($status, ['active', 'inactive'], true) ? $status : 'active';
            $order       = (int) ($_POST['display_order'] ?? 0);

            if ($name === '') {
                mosque_flash_set('error', 'Package name is required.');
            } else {
                $slug = mosque_slugify($name);
                $chk  = $conn->prepare('SELECT id FROM mosque_packages WHERE slug = ? AND id != ? LIMIT 1');
                $chk->execute([$slug, $id]);
                if ($chk->fetch()) {
                    $slug .= '-' . substr((string) time(), -4);
                }
                if ($currency === '' || strlen($currency) > 10) {
                    $currency = 'BDT';
                }

                if ($id > 0) {
                    $stmt = $conn->prepare('UPDATE mosque_packages SET name = ?, slug = ?, price = ?, currency = ?, validity_days = ?, max_members = ?, max_admins = ?, features = ?, description = ?, status = ?, display_order = ? WHERE id = ?');
                    $stmt->execute([
                        $name,
                        $slug,
                        $price,
                        $currency,
                        $validity,
                        $maxMembers,
                        $maxAdmins,
                        $features !== '' ? $features : null,
                        $description !== '' ? $description : null,
                        $status,
                        $order,
                        $id,
                    ]);
                    mosque_flash_set('success', 'Package updated.');
                } else {
                    $stmt = $conn->prepare('INSERT INTO mosque_packages (name, slug, price, currency, validity_days, max_members, max_admins, features, description, status, display_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $stmt->execute([
                        $name,
                        $slug,
                        $price,
                        $currency,
                        $validity,
                        $maxMembers,
                        $maxAdmins,
                        $features !== '' ? $features : null,
                        $description !== '' ? $description : null,
                        $status,
                        $order,
                    ]);
                    mosque_flash_set('success', 'Package created.');
                }
            }
        } elseif ($action === 'toggle_package') {
            $id = (int) ($_POST['package_id'] ?? 0);
            if ($id > 0) {
                $conn->prepare("UPDATE mosque_packages SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?")->execute([$id]);
                mosque_flash_set('success', 'Package status updated.');
            }
        } elseif ($action === 'delete_package') {
            $id = (int) ($_POST['package_id'] ?? 0);
            if ($id > 0) {
                $conn->prepare('DELETE FROM mosque_packages WHERE id = ?')->execute([$id]);
                mosque_flash_set('success', 'Package deleted.');
            }
        }
    } catch (Throwable $e) {
        mosque_flash_set('error', 'Action failed: ' . $e->getMessage());
    }
    header('Location: ' . ADMIN_URL . '/pages/mosque_packages.php');
    exit;
}

$flash    = mosque_flash_get();
$packages = $conn->query('SELECT * FROM mosque_packages ORDER BY display_order ASC, id ASC')->fetchAll();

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
</style>

<div class="main-content">
<div class="sms-wrap">

    <div class="sms-header">
        <div>
            <p class="sms-eyebrow">Mosque Management // Package</p>
            <h1>Package</h1>
            <p>Create and manage subscription packages for the Mosque Management APK.</p>
        </div>
        <div class="sms-header-actions">
            <button type="button" class="sms-btn primary" id="openAddPackageBtn"><i class="fas fa-plus"></i> Add Package</button>
            <a href="<?php echo ADMIN_URL; ?>/pages/mosque_dashboard.php" class="sms-btn"><i class="fas fa-gauge-high"></i> Dashboard</a>
            <a href="<?php echo ADMIN_URL; ?>/pages/mosque_list.php" class="sms-btn"><i class="fas fa-mosque"></i> Mosque List</a>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="sms-alert <?php echo $flash['type'] === 'success' ? 'success' : 'error'; ?>">
            <i class="fas <?php echo $flash['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
            <span><?php echo mosque_h($flash['msg']); ?></span>
        </div>
    <?php endif; ?>

    <div class="msq-modal-overlay <?php echo $editPkg ? 'open' : ''; ?>" id="packageModal" role="dialog" aria-modal="true" aria-labelledby="packageModalTitle">
        <div class="sms-card msq-modal-dialog">
            <div class="msq-modal-head">
                <h3 id="packageModalTitle"><i class="fas <?php echo $editPkg ? 'fa-edit' : 'fa-plus-circle'; ?>"></i> <?php echo $editPkg ? 'Edit Package' : 'Add Package'; ?></h3>
                <button type="button" class="msq-modal-close" id="closePackageModalBtn" aria-label="Close"><i class="fas fa-xmark"></i></button>
            </div>
            <form method="POST" id="packageForm">
                <input type="hidden" name="action" value="save_package">
                <input type="hidden" name="package_id" id="pkg_id" value="<?php echo (int) ($editPkg['id'] ?? 0); ?>">
                <input type="hidden" name="csrf_test_name" value="<?php echo mosque_h(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                <div class="sms-form-grid cols-3">
                    <div class="sms-field">
                        <label class="sms-label">Package Name *</label>
                        <input type="text" name="name" id="pkg_name" class="sms-input" required placeholder="e.g. Monthly Standard" value="<?php echo mosque_h($editPkg['name'] ?? ''); ?>">
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Price *</label>
                        <input type="number" name="price" id="pkg_price" class="sms-input" step="0.01" min="0" required value="<?php echo mosque_h($editPkg['price'] ?? '0'); ?>">
                        <span class="sms-help">Set 0 for free trial / free tier.</span>
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Currency</label>
                        <input type="text" name="currency" id="pkg_currency" class="sms-input" maxlength="10" value="<?php echo mosque_h($editPkg['currency'] ?? 'BDT'); ?>">
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Validity (Days)</label>
                        <input type="number" name="validity_days" id="pkg_validity" class="sms-input" min="0" value="<?php echo mosque_h($editPkg['validity_days'] ?? '30'); ?>">
                        <span class="sms-help">0 = Lifetime, 30 = Monthly, 365 = Yearly.</span>
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Max Members</label>
                        <input type="number" name="max_members" id="pkg_members" class="sms-input" min="0" value="<?php echo mosque_h($editPkg['max_members'] ?? '0'); ?>">
                        <span class="sms-help">0 = Unlimited members.</span>
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Max Admins / Committee</label>
                        <input type="number" name="max_admins" id="pkg_admins" class="sms-input" min="1" value="<?php echo mosque_h($editPkg['max_admins'] ?? '1'); ?>">
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Display Order</label>
                        <input type="number" name="display_order" id="pkg_order" class="sms-input" value="<?php echo mosque_h($editPkg['display_order'] ?? '0'); ?>">
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Status</label>
                        <select name="status" id="pkg_status" class="sms-select">
                            <option value="active" <?php echo ($editPkg['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($editPkg['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="sms-field span-full">
                        <label class="sms-label">Short Description</label>
                        <input type="text" name="description" id="pkg_desc" class="sms-input" placeholder="Brief summary for the APK" value="<?php echo mosque_h($editPkg['description'] ?? ''); ?>">
                    </div>
                    <div class="sms-field span-full">
                        <label class="sms-label">Features (one per line)</label>
                        <textarea name="features" id="pkg_features" class="sms-textarea" placeholder="Donation &amp; Chanda tracking&#10;Monthly income/expense report&#10;Imam &amp; staff salary sheet&#10;Cloud backup"><?php echo mosque_h($editPkg['features'] ?? ''); ?></textarea>
                    </div>
                </div>
                <div class="sms-form-actions">
                    <button type="submit" class="sms-btn primary" id="pkgSubmitBtn"><i class="fas fa-save"></i> <?php echo $editPkg ? 'Update Package' : 'Add Package'; ?></button>
                    <button type="button" class="sms-btn" id="cancelPackageModalBtn">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <div class="sms-card">
        <h3><i class="fas fa-box-open"></i> All Packages (<?php echo count($packages); ?>)</h3>
        <?php if (empty($packages)): ?>
            <div class="sms-empty">
                <i class="fas fa-box-open"></i>
                No packages created yet. Add your first package above.
            </div>
        <?php else: ?>
            <div class="sms-table-wrap">
                <table class="sms-table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Package</th>
                            <th>Price</th>
                            <th>Validity</th>
                            <th>Limits</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($packages as $pkg): ?>
                            <tr>
                                <td><?php echo (int) $pkg['display_order']; ?></td>
                                <td>
                                    <div class="sms-strong"><?php echo mosque_h($pkg['name']); ?></div>
                                    <div class="sms-sub"><?php echo mosque_h($pkg['description'] ?? ''); ?></div>
                                </td>
                                <td class="sms-strong">
                                    <?php if ((float) $pkg['price'] <= 0): ?>
                                        Free
                                    <?php else: ?>
                                        <?php echo mosque_h($pkg['currency']); ?> <?php echo number_format((float) $pkg['price'], 2); ?>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo mosque_h(mosque_format_validity((int) $pkg['validity_days'])); ?></td>
                                <td class="sms-sub">
                                    Members: <?php echo (int) $pkg['max_members'] > 0 ? number_format((int) $pkg['max_members']) : 'Unlimited'; ?><br>
                                    Admins: <?php echo (int) $pkg['max_admins']; ?>
                                </td>
                                <td><span class="sms-badge <?php echo mosque_h($pkg['status']); ?>"><?php echo mosque_h(ucfirst((string) $pkg['status'])); ?></span></td>
                                <td>
                                    <div class="sms-actions">
                                        <a href="<?php echo ADMIN_URL; ?>/pages/mosque_packages.php?edit=<?php echo (int) $pkg['id']; ?>" class="sms-btn sm"><i class="fas fa-edit"></i> Edit</a>
                                        <form method="POST" class="sms-inline-form">
                                            <input type="hidden" name="action" value="toggle_package">
                                            <input type="hidden" name="package_id" value="<?php echo (int) $pkg['id']; ?>">
                                            <input type="hidden" name="csrf_test_name" value="<?php echo mosque_h(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                                            <button type="submit" class="sms-btn sm"><i class="fas fa-power-off"></i> Toggle</button>
                                        </form>
                                        <form method="POST" class="sms-inline-form" onsubmit="return confirm('Delete this package?');">
                                            <input type="hidden" name="action" value="delete_package">
                                            <input type="hidden" name="package_id" value="<?php echo (int) $pkg['id']; ?>">
                                            <input type="hidden" name="csrf_test_name" value="<?php echo mosque_h(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                                            <button type="submit" class="sms-btn sm danger"><i class="fas fa-trash"></i></button>
                                        </form>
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
    var modal = document.getElementById('packageModal');
    var openBtn = document.getElementById('openAddPackageBtn');
    var closeBtn = document.getElementById('closePackageModalBtn');
    var cancelBtn = document.getElementById('cancelPackageModalBtn');
    var titleEl = document.getElementById('packageModalTitle');
    var submitBtn = document.getElementById('pkgSubmitBtn');
    var form = document.getElementById('packageForm');
    if (!modal || !openBtn) return;

    function openAddModal() {
        if (form) form.reset();
        document.getElementById('pkg_id').value = '0';
        document.getElementById('pkg_name').value = '';
        document.getElementById('pkg_price').value = '0';
        document.getElementById('pkg_currency').value = 'BDT';
        document.getElementById('pkg_validity').value = '30';
        document.getElementById('pkg_members').value = '0';
        document.getElementById('pkg_admins').value = '1';
        document.getElementById('pkg_order').value = '0';
        document.getElementById('pkg_status').value = 'active';
        document.getElementById('pkg_desc').value = '';
        document.getElementById('pkg_features').value = '';
        if (titleEl) titleEl.innerHTML = '<i class="fas fa-plus-circle"></i> Add Package';
        if (submitBtn) submitBtn.innerHTML = '<i class="fas fa-save"></i> Add Package';
        modal.classList.add('open');
        document.body.style.overflow = 'hidden';
    }
    function closeModal() {
        modal.classList.remove('open');
        document.body.style.overflow = '';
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
