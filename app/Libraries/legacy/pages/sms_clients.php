<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/sms_manager.php';

$conn = sms_pdo();
sms_ensure_tables($conn);
sms_expire_clients($conn);

$page_title   = 'SMS API Clients';
$current_page = 'sms_clients.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'save_client') {
            $id      = (int) ($_POST['client_id'] ?? 0);
            $name    = trim((string) ($_POST['name'] ?? ''));
            $email   = trim((string) ($_POST['email'] ?? ''));
            $company = trim((string) ($_POST['company'] ?? ''));
            $credits = (int) ($_POST['sms_credits'] ?? 0);
            $status  = (string) ($_POST['status'] ?? 'active');
            $status  = in_array($status, ['active', 'inactive'], true) ? $status : 'active';
            $notes   = trim((string) ($_POST['notes'] ?? ''));

            if ($name === '') {
                sms_flash_set('error', 'Client name is required.');
            } else {
                if ($id > 0) {
                    $conn->prepare('UPDATE sms_clients SET name = ?, email = ?, company = ?, sms_credits = ?, status = ?, notes = ? WHERE id = ?')
                        ->execute([$name, $email !== '' ? $email : null, $company !== '' ? $company : null, $credits, $status, $notes !== '' ? $notes : null, $id]);
                    sms_flash_set('success', 'Client updated.');
                } else {
                    $apiKey = sms_generate_api_key();
                    $secret = sms_generate_secret();
                    $conn->prepare('INSERT INTO sms_clients (name, email, company, api_key, api_secret, sms_credits, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                        ->execute([$name, $email !== '' ? $email : null, $company !== '' ? $company : null, $apiKey, $secret, $credits, $status, $notes !== '' ? $notes : null]);
                    sms_flash_set('success', 'Client created. API key: ' . $apiKey);
                }
            }
        } elseif ($action === 'regenerate_key') {
            $id = (int) ($_POST['client_id'] ?? 0);
            if ($id > 0) {
                $apiKey = sms_generate_api_key();
                $secret = sms_generate_secret();
                $conn->prepare('UPDATE sms_clients SET api_key = ?, api_secret = ? WHERE id = ?')->execute([$apiKey, $secret, $id]);
                sms_flash_set('success', 'New API key generated: ' . $apiKey . ' (copy it now — shown only here).');
            }
        } elseif ($action === 'add_credits') {
            $id     = (int) ($_POST['client_id'] ?? 0);
            $amount = (int) ($_POST['amount'] ?? 0);
            if ($id > 0 && $amount !== 0) {
                $conn->prepare('UPDATE sms_clients SET sms_credits = GREATEST(sms_credits + ?, 0) WHERE id = ?')->execute([$amount, $id]);
                sms_flash_set('success', ($amount > 0 ? 'Added ' : 'Removed ') . abs($amount) . ' SMS credits.');
            }
        } elseif ($action === 'toggle_client') {
            $id = (int) ($_POST['client_id'] ?? 0);
            if ($id > 0) {
                $conn->prepare("UPDATE sms_clients SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?")->execute([$id]);
                sms_flash_set('success', 'Client status updated.');
            }
        } elseif ($action === 'delete_client') {
            $id = (int) ($_POST['client_id'] ?? 0);
            if ($id > 0) {
                $conn->prepare('DELETE FROM sms_clients WHERE id = ?')->execute([$id]);
                sms_flash_set('success', 'Client deleted.');
            }
        }
    } catch (Throwable $e) {
        sms_flash_set('error', 'Action failed: ' . $e->getMessage());
    }
    header('Location: ' . ADMIN_URL . '/pages/sms_clients.php');
    exit;
}

$flash   = sms_flash_get();
$clients = $conn->query('SELECT * FROM sms_clients ORDER BY id DESC')->fetchAll();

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

<div class="main-content">
<div class="sms-wrap">

    <div class="sms-header">
        <div>
            <p class="sms-eyebrow">SMS Manager // API Clients</p>
            <h1>SMS API Clients</h1>
            <p>Create API keys for resellers/customers so they can send SMS through <span class="sms-code">/api/sms/*</span> using their credits.</p>
        </div>
        <div class="sms-header-actions">
            <a href="<?php echo ADMIN_URL; ?>/pages/sms_api_docs.php" class="sms-btn"><i class="fas fa-book"></i> API Docs</a>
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
        <h3><i class="fas <?php echo $editClient ? 'fa-edit' : 'fa-user-plus'; ?>"></i> <?php echo $editClient ? 'Edit Client' : 'Add API Client'; ?></h3>
        <form method="POST">
            <input type="hidden" name="action" value="save_client">
            <input type="hidden" name="client_id" value="<?php echo (int) ($editClient['id'] ?? 0); ?>">
            <input type="hidden" name="csrf_test_name" value="<?php echo sms_h(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
            <div class="sms-form-grid">
                <div>
                    <label class="sms-label">Client Name *</label>
                    <input type="text" name="name" class="sms-input" required placeholder="e.g. ABC Traders" value="<?php echo sms_h($editClient['name'] ?? ''); ?>">
                </div>
                <div>
                    <label class="sms-label">Email</label>
                    <input type="email" name="email" class="sms-input" placeholder="client@example.com" value="<?php echo sms_h($editClient['email'] ?? ''); ?>">
                </div>
                <div>
                    <label class="sms-label">Company</label>
                    <input type="text" name="company" class="sms-input" placeholder="Optional" value="<?php echo sms_h($editClient['company'] ?? ''); ?>">
                </div>
                <div>
                    <label class="sms-label">SMS Credits</label>
                    <input type="number" name="sms_credits" class="sms-input" value="<?php echo (int) ($editClient['sms_credits'] ?? 0); ?>">
                </div>
                <div>
                    <label class="sms-label">Status</label>
                    <select name="status" class="sms-select">
                        <option value="active" <?php echo (($editClient['status'] ?? 'active') === 'active') ? 'selected' : ''; ?>>Active</option>
                        <option value="inactive" <?php echo (($editClient['status'] ?? '') === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
            </div>
            <div style="margin-top: 0.9rem;">
                <label class="sms-label">Notes</label>
                <textarea name="notes" class="sms-textarea" style="min-height: 60px;" placeholder="Optional notes..."><?php echo sms_h($editClient['notes'] ?? ''); ?></textarea>
            </div>
            <div style="margin-top: 1rem; display: flex; gap: 8px; flex-wrap: wrap;">
                <button type="submit" class="sms-btn primary"><i class="fas fa-save"></i> <?php echo $editClient ? 'Update Client' : 'Create Client & Generate Key'; ?></button>
                <?php if ($editClient): ?>
                    <a href="<?php echo ADMIN_URL; ?>/pages/sms_clients.php" class="sms-btn">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="sms-card">
        <h3><i class="fas fa-users"></i> API Clients (<?php echo count($clients); ?>)</h3>
        <div class="sms-table-wrap">
            <table class="sms-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Client</th>
                        <th>API Key</th>
                        <th>Credits</th>
                        <th>Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($clients)): ?>
                        <tr>
                            <td colspan="6" class="sms-empty"><i class="fas fa-users"></i>No API clients yet. Create one to issue an API key.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($clients as $c): ?>
                            <tr>
                                <td class="sms-sub">#<?php echo (int) $c['id']; ?></td>
                                <td>
                                    <div class="sms-strong"><?php echo sms_h($c['name']); ?></div>
                                    <div class="sms-sub">
                                        <?php echo sms_h($c['email'] ?: '—'); ?><?php echo ! empty($c['company']) ? ' · ' . sms_h($c['company']) : ''; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="sms-key-box">
                                        <span class="sms-key" id="smsKey<?php echo (int) $c['id']; ?>"><?php echo sms_h($c['api_key']); ?></span>
                                        <button type="button" class="sms-btn sm" data-copy="<?php echo sms_h($c['api_key']); ?>"><i class="fas fa-copy"></i> Copy</button>
                                    </div>
                                </td>
                                <td>
                                    <div class="sms-strong"><?php echo number_format((int) $c['sms_credits']); ?></div>
                                    <?php
                                    $expTs = ! empty($c['sms_expires_at']) ? strtotime((string) $c['sms_expires_at']) : false;
                                    if ($expTs):
                                    ?>
                                        <div class="sms-sub"><?php echo $expTs < time() ? 'Expired ' : 'Expires '; ?><?php echo sms_h(date('d M Y', $expTs)); ?></div>
                                    <?php else: ?>
                                        <div class="sms-sub">No expiry</div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="sms-badge <?php echo sms_h($c['status']); ?>"><?php echo sms_h(ucfirst((string) $c['status'])); ?></span></td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <div class="sms-actions" style="justify-content: flex-end;">
                                        <form method="POST" class="sms-inline-form" style="display: inline-flex; gap: 5px; align-items: center;">
                                            <input type="hidden" name="action" value="add_credits">
                                            <input type="hidden" name="client_id" value="<?php echo (int) $c['id']; ?>">
                                            <input type="hidden" name="csrf_test_name" value="<?php echo sms_h(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                                            <input type="number" name="amount" class="sms-input" style="width: 92px; padding: 6px 8px;" placeholder="+credits" required>
                                            <button type="submit" class="sms-btn sm"><i class="fas fa-plus"></i> Credits</button>
                                        </form>
                                        <a href="<?php echo ADMIN_URL; ?>/pages/sms_clients.php?edit=<?php echo (int) $c['id']; ?>" class="sms-btn sm"><i class="fas fa-edit"></i> Edit</a>
                                        <form method="POST" class="sms-inline-form" onsubmit="return confirm('Regenerate API key for <?php echo sms_h(addslashes((string) $c['name'])); ?>? The old key will stop working.');">
                                            <input type="hidden" name="action" value="regenerate_key">
                                            <input type="hidden" name="client_id" value="<?php echo (int) $c['id']; ?>">
                                            <input type="hidden" name="csrf_test_name" value="<?php echo sms_h(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                                            <button type="submit" class="sms-btn sm"><i class="fas fa-rotate"></i> New Key</button>
                                        </form>
                                        <form method="POST" class="sms-inline-form">
                                            <input type="hidden" name="action" value="toggle_client">
                                            <input type="hidden" name="client_id" value="<?php echo (int) $c['id']; ?>">
                                            <input type="hidden" name="csrf_test_name" value="<?php echo sms_h(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                                            <button type="submit" class="sms-btn sm"><i class="fas fa-toggle-on"></i> <?php echo $c['status'] === 'active' ? 'Disable' : 'Enable'; ?></button>
                                        </form>
                                        <form method="POST" class="sms-inline-form" onsubmit="return confirm('Delete client <?php echo sms_h(addslashes((string) $c['name'])); ?>?');">
                                            <input type="hidden" name="action" value="delete_client">
                                            <input type="hidden" name="client_id" value="<?php echo (int) $c['id']; ?>">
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

<div class="sms-toast-inline" id="smsToast"></div>

<script>
(function () {
    var toast = document.getElementById('smsToast');
    function showToast(msg, ok) {
        if (!toast) return;
        toast.textContent = msg;
        toast.className = 'sms-toast-inline ' + (ok ? 'ok' : 'err');
        toast.style.display = 'flex';
        setTimeout(function () { toast.style.display = 'none'; }, 2200);
    }
    document.querySelectorAll('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var val = btn.getAttribute('data-copy') || '';
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(val).then(function () { showToast('API key copied.', true); }, function () { fallback(val); });
            } else {
                fallback(val);
            }
        });
    });
    function fallback(val) {
        var ta = document.createElement('textarea');
        ta.value = val;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try {
            document.execCommand('copy');
            showToast('API key copied.', true);
        } catch (e) {
            showToast('Copy failed.', false);
        }
        document.body.removeChild(ta);
    }
})();
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
