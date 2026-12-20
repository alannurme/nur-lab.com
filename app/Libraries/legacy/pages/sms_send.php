<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/sms_manager.php';

$conn = sms_pdo();
sms_ensure_tables($conn);
sms_expire_clients($conn);

$page_title   = 'Send SMS';
$current_page = 'sms_send.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'send_sms') {
            $recipientsRaw = (string) ($_POST['recipients'] ?? '');
            $message       = trim((string) ($_POST['message'] ?? ''));
            $sender        = trim((string) ($_POST['sender_id'] ?? ''));
            $gatewayId     = (int) ($_POST['gateway_id'] ?? 0);
            $clientId      = (int) ($_POST['client_id'] ?? 0);

            $lines = preg_split('/[\r\n,;]+/', $recipientsRaw) ?: [];
            $recipients = [];
            foreach ($lines as $line) {
                $num = sms_normalize_phone((string) $line);
                if ($num !== '' && preg_match('/^\+?\d{6,15}$/', $num)) {
                    $recipients[$num] = true;
                }
            }
            $recipients = array_keys($recipients);

            if (empty($recipients)) {
                sms_flash_set('error', 'Enter at least one valid recipient number.');
            } elseif ($message === '') {
                sms_flash_set('error', 'Message is required.');
            } else {
                $parts = sms_calc_parts($message);
                $needed = count($recipients) * $parts;

                if ($clientId > 0) {
                    $cs = $conn->prepare('SELECT sms_credits FROM sms_clients WHERE id = ? LIMIT 1');
                    $cs->execute([$clientId]);
                    $credits = (int) $cs->fetchColumn();
                    if ($credits < $needed) {
                        sms_flash_set('error', 'Client has only ' . $credits . ' credits but ' . $needed . ' are required. Top up the client first.');
                        header('Location: ' . ADMIN_URL . '/pages/sms_send.php');
                        exit;
                    }
                }

                $okCount = 0;
                $failCount = 0;
                $lastError = '';
                foreach ($recipients as $to) {
                    $res = sms_dispatch($conn, [
                        'to'         => $to,
                        'message'    => $message,
                        'sender_id'  => $sender,
                        'gateway_id' => $gatewayId > 0 ? $gatewayId : null,
                        'client_id'  => $clientId > 0 ? $clientId : null,
                        'source'     => 'admin',
                        'charge'     => $clientId > 0,
                    ]);
                    if ($res['ok']) {
                        $okCount++;
                    } else {
                        $failCount++;
                        $lastError = $res['error'];
                    }
                }
                if ($okCount > 0) {
                    sms_flash_set('success', 'Sent ' . $okCount . ' SMS (' . $needed . ' parts total)' . ($failCount > 0 ? ', ' . $failCount . ' failed: ' . $lastError : '.'));
                } else {
                    sms_flash_set('error', 'All sends failed: ' . $lastError);
                }
            }
        }
    } catch (Throwable $e) {
        sms_flash_set('error', 'Action failed: ' . $e->getMessage());
    }
    header('Location: ' . ADMIN_URL . '/pages/sms_send.php');
    exit;
}

$flash = sms_flash_get();

$gateways = $conn->query('SELECT id, name, status, sender_id FROM sms_gateways ORDER BY priority ASC, id ASC')->fetchAll();
$clients  = $conn->query('SELECT id, name, sms_credits, status FROM sms_clients ORDER BY name ASC')->fetchAll();

require_once dirname(__DIR__) . '/includes/header.php';
?>
<link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/sms-manager.css?v=<?php echo @filemtime(LEGACY_PUBLIC . 'admin/css/sms-manager.css') ?: time(); ?>">

<div class="main-content">
<div class="sms-wrap">

    <div class="sms-header">
        <div>
            <p class="sms-eyebrow">SMS Manager // Send</p>
            <h1>Send SMS</h1>
            <p>Send a single SMS or bulk SMS to multiple recipients through your connected gateways.</p>
        </div>
        <div class="sms-header-actions">
            <a href="<?php echo ADMIN_URL; ?>/pages/sms_manager.php" class="sms-btn"><i class="fas fa-gauge-high"></i> Overview</a>
            <a href="<?php echo ADMIN_URL; ?>/pages/sms_logs.php" class="sms-btn"><i class="fas fa-list"></i> Logs</a>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="sms-alert <?php echo $flash['type'] === 'success' ? 'success' : 'error'; ?>">
            <i class="fas <?php echo $flash['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
            <span><?php echo sms_h($flash['msg']); ?></span>
        </div>
    <?php endif; ?>

    <?php if (empty($gateways)): ?>
        <div class="sms-alert error">
            <i class="fas fa-exclamation-triangle"></i>
            <span>No SMS gateway configured yet. <a href="<?php echo ADMIN_URL; ?>/pages/sms_gateways.php" style="color: inherit; text-decoration: underline;">Add an upstream gateway</a> before sending SMS.</span>
        </div>
    <?php endif; ?>

    <div class="sms-card">
        <h3><i class="fas fa-paper-plane"></i> Compose Message</h3>
        <form method="POST">
            <input type="hidden" name="action" value="send_sms">
            <input type="hidden" name="csrf_test_name" value="<?php echo sms_h(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">

            <div class="sms-form-grid" style="margin-bottom: 0.9rem;">
                <div>
                    <label class="sms-label">Sender ID</label>
                    <input type="text" name="sender_id" class="sms-input" placeholder="Optional (gateway default)">
                </div>
                <div>
                    <label class="sms-label">Gateway</label>
                    <select name="gateway_id" class="sms-select">
                        <option value="0">Auto (highest priority active)</option>
                        <?php foreach ($gateways as $g): ?>
                            <option value="<?php echo (int) $g['id']; ?>"><?php echo sms_h($g['name']); ?><?php echo $g['status'] !== 'active' ? ' (inactive)' : ''; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="sms-label">Charge to API Client</label>
                    <select name="client_id" class="sms-select">
                        <option value="0">None (admin send — no credit deduction)</option>
                        <?php foreach ($clients as $c): ?>
                            <option value="<?php echo (int) $c['id']; ?>"><?php echo sms_h($c['name']); ?> (<?php echo number_format((int) $c['sms_credits']); ?> credits<?php echo $c['status'] !== 'active' ? ', inactive' : ''; ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div style="margin-bottom: 0.9rem;">
                <label class="sms-label">Recipients * <span style="text-transform: none; font-weight: 500;">(one per line, or comma separated)</span></label>
                <textarea name="recipients" class="sms-textarea" style="min-height: 95px;" required placeholder="+8801712345678&#10;+8801812345678"></textarea>
                <div class="sms-help">Bulk send: each recipient gets one SMS. Duplicate numbers are removed automatically.</div>
            </div>

            <div>
                <label class="sms-label">Message *</label>
                <textarea name="message" class="sms-textarea" id="smsBulkMsg" maxlength="1600" required placeholder="Write your SMS text here..."></textarea>
                <div class="sms-counter">
                    <span>Characters: <b id="smsBulkChars">0</b></span>
                    <span>Parts per SMS: <b id="smsBulkParts">1</b></span>
                    <span>Encoding: <b id="smsBulkEnc">GSM-7</b></span>
                </div>
            </div>

            <div style="margin-top: 1rem; display: flex; gap: 8px; flex-wrap: wrap;">
                <button type="submit" class="sms-btn primary"><i class="fas fa-paper-plane"></i> Send SMS</button>
                <a href="<?php echo ADMIN_URL; ?>/pages/sms_logs.php" class="sms-btn"><i class="fas fa-list"></i> View Logs</a>
            </div>
        </form>
    </div>

</div>
</div>

<script>
(function () {
    var msg = document.getElementById('smsBulkMsg');
    var chars = document.getElementById('smsBulkChars');
    var parts = document.getElementById('smsBulkParts');
    var enc = document.getElementById('smsBulkEnc');
    if (!msg) return;
    var gsmSet = "@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà^{}\\[~]|€";
    function update() {
        var v = msg.value || '';
        var len = Array.from(v).length;
        var isGsm = true;
        for (var i = 0; i < v.length; i++) {
            if (gsmSet.indexOf(v[i]) === -1) { isGsm = false; break; }
        }
        var p = 1;
        if (len > 0) {
            if (isGsm) { p = len <= 160 ? 1 : Math.ceil(len / 153); }
            else { p = len <= 70 ? 1 : Math.ceil(len / 67); }
        }
        chars.textContent = len;
        parts.textContent = p;
        enc.textContent = isGsm ? 'GSM-7' : 'Unicode';
    }
    msg.addEventListener('input', update);
    update();
})();
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
