<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/mosque_manager.php';

$conn = mosque_pdo();
mosque_ensure_tables($conn);
mosque_expire_clients($conn);

$page_title   = 'Mosque List';
$current_page = 'mosque_list.php';

$packages = $conn->query('SELECT * FROM mosque_packages ORDER BY display_order ASC, id ASC')->fetchAll();
$pkgById  = [];
foreach ($packages as $p) {
    $pkgById[(int) $p['id']] = $p;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'save_client') {
            $id          = (int) ($_POST['client_id'] ?? 0);
            $mosqueName  = trim((string) ($_POST['mosque_name'] ?? ''));
            $contactName = trim((string) ($_POST['contact_name'] ?? ''));
            $phone       = trim((string) ($_POST['phone'] ?? ''));
            $email       = trim((string) ($_POST['email'] ?? ''));
            $address     = trim((string) ($_POST['address'] ?? ''));
            $packageId   = (int) ($_POST['package_id'] ?? 0);
            $status      = (string) ($_POST['status'] ?? 'active');
            $status      = in_array($status, ['active', 'inactive', 'expired'], true) ? $status : 'inactive';
            $expiresRaw  = trim((string) ($_POST['expires_at'] ?? ''));
            $notes       = trim((string) ($_POST['notes'] ?? ''));
            $pkgName     = isset($pkgById[$packageId]) ? (string) $pkgById[$packageId]['name'] : '';
            $expiresAt   = $expiresRaw !== '' ? date('Y-m-d 23:59:59', strtotime($expiresRaw)) : null;

            if ($mosqueName === '') {
                mosque_flash_set('error', 'Mosque name is required.');
            } elseif ($id > 0) {
                $stmt = $conn->prepare('UPDATE mosque_clients SET mosque_name = ?, contact_name = ?, phone = ?, email = ?, address = ?, package_id = ?, package_name = ?, status = ?, expires_at = ?, notes = ? WHERE id = ?');
                $stmt->execute([
                    $mosqueName,
                    $contactName !== '' ? $contactName : null,
                    $phone !== '' ? $phone : null,
                    $email !== '' ? $email : null,
                    $address !== '' ? $address : null,
                    $packageId > 0 ? $packageId : null,
                    $pkgName !== '' ? $pkgName : null,
                    $status,
                    $expiresAt,
                    $notes !== '' ? $notes : null,
                    $id,
                ]);
                mosque_flash_set('success', 'Mosque updated.');
            } else {
                $apiKey = mosque_generate_key();
                $stmt   = $conn->prepare('INSERT INTO mosque_clients (mosque_name, contact_name, phone, email, address, api_key, package_id, package_name, status, expires_at, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([
                    $mosqueName,
                    $contactName !== '' ? $contactName : null,
                    $phone !== '' ? $phone : null,
                    $email !== '' ? $email : null,
                    $address !== '' ? $address : null,
                    $apiKey,
                    $packageId > 0 ? $packageId : null,
                    $pkgName !== '' ? $pkgName : null,
                    $status,
                    $expiresAt,
                    $notes !== '' ? $notes : null,
                ]);
                mosque_flash_set('success', 'Mosque added.');
            }
        } elseif ($action === 'delete_client') {
            $id = (int) ($_POST['client_id'] ?? 0);
            if ($id > 0) {
                $conn->prepare('DELETE FROM mosque_clients WHERE id = ?')->execute([$id]);
                mosque_flash_set('success', 'Mosque deleted.');
            }
        }
    } catch (Throwable $e) {
        mosque_flash_set('error', 'Action failed: ' . $e->getMessage());
    }
    header('Location: ' . ADMIN_URL . '/pages/mosque_list.php');
    exit;
}

$flash   = mosque_flash_get();
$clients = $conn->query('SELECT * FROM mosque_clients ORDER BY id DESC')->fetchAll();

$editClient = null;
$editId     = (int) ($_GET['edit'] ?? 0);
if ($editId > 0) {
    foreach ($clients as $c) {
        if ((int) $c['id'] === $editId) {
            $editClient = $c;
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
            <p class="sms-eyebrow">Mosque Management // Mosque List</p>
            <h1>Mosque List</h1>
            <p>View and manage registered mosques connected through the APK.</p>
        </div>
        <div class="sms-header-actions">
            <button type="button" class="sms-btn primary" id="openAddMosqueBtn"><i class="fas fa-plus"></i> Add Mosque</button>
            <a href="<?php echo ADMIN_URL; ?>/pages/mosque_dashboard.php" class="sms-btn"><i class="fas fa-gauge-high"></i> Dashboard</a>
            <a href="<?php echo ADMIN_URL; ?>/pages/mosque_packages.php" class="sms-btn"><i class="fas fa-box-open"></i> Package</a>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="sms-alert <?php echo $flash['type'] === 'success' ? 'success' : 'error'; ?>">
            <i class="fas <?php echo $flash['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
            <span><?php echo mosque_h($flash['msg']); ?></span>
        </div>
    <?php endif; ?>

    <div class="msq-modal-overlay <?php echo $editClient ? 'open' : ''; ?>" id="mosqueModal" role="dialog" aria-modal="true" aria-labelledby="mosqueModalTitle">
        <div class="sms-card msq-modal-dialog">
            <div class="msq-modal-head">
                <h3 id="mosqueModalTitle"><i class="fas <?php echo $editClient ? 'fa-edit' : 'fa-plus-circle'; ?>"></i> <?php echo $editClient ? 'Edit Mosque' : 'Add Mosque'; ?></h3>
                <button type="button" class="msq-modal-close" id="closeMosqueModalBtn" aria-label="Close"><i class="fas fa-xmark"></i></button>
            </div>
            <form method="POST" id="mosqueForm">
                <input type="hidden" name="action" value="save_client">
                <input type="hidden" name="client_id" id="msq_client_id" value="<?php echo (int) ($editClient['id'] ?? 0); ?>">
                <input type="hidden" name="csrf_test_name" value="<?php echo mosque_h(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                <div class="sms-form-grid cols-3">
                    <div class="sms-field">
                        <label class="sms-label">Mosque Name *</label>
                        <input type="text" name="mosque_name" id="msq_name" class="sms-input" required value="<?php echo mosque_h($editClient['mosque_name'] ?? ''); ?>" placeholder="e.g. Baitul Aman Jame Masjid">
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Contact Person</label>
                        <input type="text" name="contact_name" id="msq_contact" class="sms-input" value="<?php echo mosque_h($editClient['contact_name'] ?? ''); ?>">
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Phone</label>
                        <input type="text" name="phone" id="msq_phone" class="sms-input" value="<?php echo mosque_h($editClient['phone'] ?? ''); ?>">
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Email</label>
                        <input type="email" name="email" id="msq_email" class="sms-input" value="<?php echo mosque_h($editClient['email'] ?? ''); ?>">
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Package</label>
                        <select name="package_id" id="msq_package" class="sms-select">
                            <option value="0">— None —</option>
                            <?php foreach ($packages as $p): ?>
                                <option value="<?php echo (int) $p['id']; ?>" <?php echo (int) ($editClient['package_id'] ?? 0) === (int) $p['id'] ? 'selected' : ''; ?>>
                                    <?php echo mosque_h($p['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Status</label>
                        <select name="status" id="msq_status" class="sms-select">
                            <?php foreach (['active' => 'Active', 'inactive' => 'Inactive', 'expired' => 'Expired'] as $k => $lbl): ?>
                                <option value="<?php echo $k; ?>" <?php echo ($editClient['status'] ?? 'inactive') === $k ? 'selected' : ''; ?>><?php echo $lbl; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Expires At</label>
                        <input type="date" name="expires_at" id="msq_expires" class="sms-input" value="<?php echo ! empty($editClient['expires_at']) ? mosque_h(date('Y-m-d', strtotime((string) $editClient['expires_at']))) : ''; ?>">
                    </div>
                    <div class="sms-field span-2">
                        <label class="sms-label">Address</label>
                        <input type="text" name="address" id="msq_address" class="sms-input" value="<?php echo mosque_h($editClient['address'] ?? ''); ?>">
                    </div>
                    <div class="sms-field span-full">
                        <label class="sms-label">Notes</label>
                        <textarea name="notes" id="msq_notes" class="sms-textarea" style="min-height: 70px;"><?php echo mosque_h($editClient['notes'] ?? ''); ?></textarea>
                    </div>
                </div>
                <div class="sms-form-actions">
                    <button type="submit" class="sms-btn primary" id="msqSubmitBtn"><i class="fas fa-save"></i> <?php echo $editClient ? 'Update Mosque' : 'Add Mosque'; ?></button>
                    <button type="button" class="sms-btn" id="cancelMosqueModalBtn">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <div class="sms-card">
        <h3><i class="fas fa-mosque"></i> Registered Mosques (<?php echo count($clients); ?>)</h3>
        <?php if (empty($clients)): ?>
            <div class="sms-empty">
                <i class="fas fa-mosque"></i>
                No mosques registered yet.
            </div>
        <?php else: ?>
            <div class="sms-table-wrap">
                <table class="sms-table">
                    <thead>
                        <tr>
                            <th>Mosque</th>
                            <th>Package</th>
                            <th>Expiry</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clients as $c): ?>
                            <tr>
                                <td>
                                    <div class="sms-strong"><?php echo mosque_h($c['mosque_name']); ?></div>
                                    <div class="sms-sub"><?php echo mosque_h(trim(($c['contact_name'] ?? '') . ' ' . ($c['phone'] ?? ''))); ?></div>
                                </td>
                                <td><?php echo mosque_h($c['package_name'] ?: '—'); ?></td>
                                <td class="sms-sub"><?php echo ! empty($c['expires_at']) ? mosque_h(date('d M Y', strtotime((string) $c['expires_at']))) : 'Lifetime / None'; ?></td>
                                <td><span class="sms-badge <?php echo mosque_h($c['status']); ?>"><?php echo mosque_h(ucfirst((string) $c['status'])); ?></span></td>
                                <td>
                                    <div class="sms-actions">
                                        <a href="<?php echo ADMIN_URL; ?>/pages/mosque_list.php?edit=<?php echo (int) $c['id']; ?>" class="sms-btn sm"><i class="fas fa-edit"></i> Edit</a>
                                        <form method="POST" class="sms-inline-form" onsubmit="return confirm('Delete this mosque?');">
                                            <input type="hidden" name="action" value="delete_client">
                                            <input type="hidden" name="client_id" value="<?php echo (int) $c['id']; ?>">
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
    var modal = document.getElementById('mosqueModal');
    var openBtn = document.getElementById('openAddMosqueBtn');
    var closeBtn = document.getElementById('closeMosqueModalBtn');
    var cancelBtn = document.getElementById('cancelMosqueModalBtn');
    var titleEl = document.getElementById('mosqueModalTitle');
    var submitBtn = document.getElementById('msqSubmitBtn');
    var form = document.getElementById('mosqueForm');
    if (!modal || !openBtn) return;

    function openAddModal() {
        if (form) form.reset();
        document.getElementById('msq_client_id').value = '0';
        document.getElementById('msq_name').value = '';
        document.getElementById('msq_contact').value = '';
        document.getElementById('msq_phone').value = '';
        document.getElementById('msq_email').value = '';
        document.getElementById('msq_package').value = '0';
        document.getElementById('msq_status').value = 'inactive';
        document.getElementById('msq_expires').value = '';
        document.getElementById('msq_address').value = '';
        document.getElementById('msq_notes').value = '';
        if (titleEl) titleEl.innerHTML = '<i class="fas fa-plus-circle"></i> Add Mosque';
        if (submitBtn) submitBtn.innerHTML = '<i class="fas fa-save"></i> Add Mosque';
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
