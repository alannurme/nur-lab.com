<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/sms_manager.php';

$conn = sms_pdo();
sms_ensure_tables($conn);
sms_expire_clients($conn);

$page_title   = 'SMS Manager';
$current_page = 'sms_manager.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'quick_send') {
            $to       = trim((string) ($_POST['to'] ?? ''));
            $message  = trim((string) ($_POST['message'] ?? ''));
            $sender   = trim((string) ($_POST['sender_id'] ?? ''));
            $gateway  = (int) ($_POST['gateway_id'] ?? 0);
            if ($to === '' || $message === '') {
                sms_flash_set('error', 'Recipient number and message are required.');
            } else {
                $res = sms_dispatch($conn, [
                    'to'         => $to,
                    'message'    => $message,
                    'sender_id'  => $sender,
                    'gateway_id' => $gateway,
                    'source'     => 'admin',
                    'charge'     => false,
                ]);
                if ($res['ok']) {
                    sms_flash_set('success', 'SMS sent to ' . $to . ' (' . $res['parts'] . ' part' . ($res['parts'] > 1 ? 's' : '') . ').');
                } else {
                    sms_flash_set('error', 'Send failed: ' . $res['error']);
                }
            }
        }
    } catch (Throwable $e) {
        sms_flash_set('error', 'Action failed: ' . $e->getMessage());
    }
    header('Location: ' . ADMIN_URL . '/pages/sms_manager.php');
    exit;
}

$flash = sms_flash_get();
$stats = sms_stats($conn);

$recentLogs = [];
try {
    $recentLogs = $conn->query("SELECT l.*, c.name AS client_name, g.name AS gateway_name
                                FROM sms_logs l
                                LEFT JOIN sms_clients c ON c.id = l.client_id
                                LEFT JOIN sms_gateways g ON g.id = l.gateway_id
                                ORDER BY l.id DESC LIMIT 10")->fetchAll();
} catch (Throwable $e) {
    $recentLogs = [];
}

$gateways = [];
try {
    $gateways = $conn->query("SELECT id, name, status FROM sms_gateways ORDER BY priority ASC, id ASC")->fetchAll();
} catch (Throwable $e) {
    $gateways = [];
}

require_once dirname(__DIR__) . '/includes/header.php';
?>
<link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/sms-manager.css?v=<?php echo @filemtime(LEGACY_PUBLIC . 'admin/css/sms-manager.css') ?: time(); ?>">

<div class="main-content">
<div class="sms-wrap">

    <div class="sms-header">
        <div>
            <p class="sms-eyebrow">SMS Manager // Overview</p>
            <h1>SMS Manager</h1>
            <p>Manage SMS packages, upstream provider APIs, API clients and delivery logs.</p>
        </div>
        <div class="sms-header-actions">
            <a href="<?php echo ADMIN_URL; ?>/pages/sms_send.php" class="sms-btn primary"><i class="fas fa-paper-plane"></i> Send SMS</a>
            <a href="<?php echo ADMIN_URL; ?>/pages/sms_packages.php" class="sms-btn"><i class="fas fa-box-open"></i> Packages</a>
            <a href="<?php echo ADMIN_URL; ?>/pages/sms_gateways.php" class="sms-btn"><i class="fas fa-plug"></i> Gateways</a>
            <a href="<?php echo ADMIN_URL; ?>/pages/sms_api_docs.php" class="sms-btn"><i class="fas fa-book"></i> API Docs</a>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="sms-alert <?php echo $flash['type'] === 'success' ? 'success' : 'error'; ?>">
            <i class="fas <?php echo $flash['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
            <span><?php echo sms_h($flash['msg']); ?></span>
        </div>
    <?php endif; ?>

    <div class="sms-stats">
        <div class="sms-stat">
            <div class="sms-stat-icon blue"><i class="fas fa-paper-plane"></i></div>
            <div>
                <div class="sms-stat-val"><?php echo number_format($stats['total']); ?></div>
                <div class="sms-stat-lbl">Total SMS</div>
            </div>
        </div>
        <div class="sms-stat">
            <div class="sms-stat-icon green"><i class="fas fa-check-double"></i></div>
            <div>
                <div class="sms-stat-val"><?php echo number_format($stats['sent'] + $stats['delivered']); ?></div>
                <div class="sms-stat-lbl">Sent / Delivered</div>
            </div>
        </div>
        <div class="sms-stat">
            <div class="sms-stat-icon red"><i class="fas fa-circle-xmark"></i></div>
            <div>
                <div class="sms-stat-val"><?php echo number_format($stats['failed']); ?></div>
                <div class="sms-stat-lbl">Failed</div>
            </div>
        </div>
        <div class="sms-stat">
            <div class="sms-stat-icon amber"><i class="fas fa-hourglass-half"></i></div>
            <div>
                <div class="sms-stat-val"><?php echo number_format($stats['pending']); ?></div>
                <div class="sms-stat-lbl">Pending</div>
            </div>
        </div>
    </div>

    <div class="sms-stats">
        <div class="sms-stat">
            <div class="sms-stat-icon blue"><i class="fas fa-plug"></i></div>
            <div>
                <div class="sms-stat-val"><?php echo (int) $stats['gateways_active']; ?> / <?php echo (int) $stats['gateways']; ?></div>
                <div class="sms-stat-lbl">Active Gateways</div>
            </div>
        </div>
        <div class="sms-stat">
            <div class="sms-stat-icon green"><i class="fas fa-box-open"></i></div>
            <div>
                <div class="sms-stat-val"><?php echo (int) $stats['packages_active']; ?> / <?php echo (int) $stats['packages']; ?></div>
                <div class="sms-stat-lbl">Active Packages</div>
            </div>
        </div>
        <div class="sms-stat">
            <div class="sms-stat-icon gray"><i class="fas fa-users"></i></div>
            <div>
                <div class="sms-stat-val"><?php echo number_format($stats['clients']); ?></div>
                <div class="sms-stat-lbl">API Clients</div>
            </div>
        </div>
        <div class="sms-stat">
            <div class="sms-stat-icon amber"><i class="fas fa-coins"></i></div>
            <div>
                <div class="sms-stat-val"><?php echo number_format($stats['total_credits']); ?></div>
                <div class="sms-stat-lbl">Client SMS Credits</div>
            </div>
        </div>
    </div>

    <div class="sms-grid-2">
        <div class="sms-card">
            <h3><i class="fas fa-bolt"></i> Quick Send</h3>
            <form method="POST">
                <input type="hidden" name="action" value="quick_send">
                <input type="hidden" name="csrf_test_name" value="<?php echo sms_h(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                <div class="sms-form-grid" style="margin-bottom: 0.9rem;">
                    <div>
                        <label class="sms-label">Recipient *</label>
                        <input type="text" name="to" class="sms-input" placeholder="+8801XXXXXXXXX" required>
                    </div>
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
                </div>
                <div>
                    <label class="sms-label">Message *</label>
                    <textarea name="message" class="sms-textarea" id="smsQuickMsg" maxlength="1600" placeholder="Type your message..." required></textarea>
                    <div class="sms-counter">
                        <span>Characters: <b id="smsQuickChars">0</b></span>
                        <span>Parts: <b id="smsQuickParts">1</b></span>
                    </div>
                </div>
                <div style="margin-top: 1rem; display: flex; gap: 8px; flex-wrap: wrap;">
                    <button type="submit" class="sms-btn primary"><i class="fas fa-paper-plane"></i> Send SMS</button>
                    <a href="<?php echo ADMIN_URL; ?>/pages/sms_send.php" class="sms-btn"><i class="fas fa-layer-group"></i> Bulk Send</a>
                </div>
            </form>
        </div>

        <div class="sms-card">
            <h3><i class="fas fa-link"></i> Quick Links</h3>
            <div style="display: flex; flex-direction: column; gap: 0.65rem;">
                <a href="<?php echo ADMIN_URL; ?>/pages/sms_packages.php" class="sms-btn" style="justify-content: flex-start;"><i class="fas fa-box-open"></i> Manage SMS Packages</a>
                <a href="<?php echo ADMIN_URL; ?>/pages/sms_gateways.php" class="sms-btn" style="justify-content: flex-start;"><i class="fas fa-plug"></i> Upstream Provider Gateways</a>
                <a href="<?php echo ADMIN_URL; ?>/pages/sms_clients.php" class="sms-btn" style="justify-content: flex-start;"><i class="fas fa-key"></i> API Clients &amp; Keys</a>
                <a href="<?php echo ADMIN_URL; ?>/pages/sms_logs.php" class="sms-btn" style="justify-content: flex-start;"><i class="fas fa-list"></i> SMS Logs &amp; Reports</a>
                <a href="<?php echo ADMIN_URL; ?>/pages/sms_api_docs.php" class="sms-btn" style="justify-content: flex-start;"><i class="fas fa-book"></i> SMS API Documentation</a>
            </div>
            <div class="sms-help" style="margin-top: 1rem; line-height: 1.7;">
                API base URL: <span class="sms-code"><?php echo sms_h(SITE_URL . '/api/sms'); ?></span><br>
                Clients authenticate with <span class="sms-code">X-API-Key</span> or <span class="sms-code">Authorization: Bearer &lt;key&gt;</span>.
            </div>
        </div>
    </div>

    <div class="sms-card">
        <h3><i class="fas fa-clock-rotate-left"></i> Recent SMS Logs</h3>
        <div class="sms-table-wrap">
            <table class="sms-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Recipient</th>
                        <th>Message</th>
                        <th>Parts</th>
                        <th>Status</th>
                        <th>Gateway</th>
                        <th>Client</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentLogs)): ?>
                        <tr>
                            <td colspan="8" class="sms-empty"><i class="fas fa-inbox"></i>No SMS logs yet. Send a test SMS or connect an API client.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentLogs as $log): ?>
                            <tr>
                                <td class="sms-sub">#<?php echo (int) $log['id']; ?></td>
                                <td class="sms-strong"><?php echo sms_h($log['recipient']); ?></td>
                                <td style="max-width: 280px;"><?php echo sms_h(mb_strimwidth((string) $log['message'], 0, 70, '…')); ?></td>
                                <td><?php echo (int) $log['sms_parts']; ?></td>
                                <td><span class="sms-badge <?php echo sms_h($log['status']); ?>"><?php echo sms_h(ucfirst((string) $log['status'])); ?></span></td>
                                <td><?php echo sms_h($log['gateway_name'] ?: '—'); ?></td>
                                <td><?php echo sms_h($log['client_name'] ?: 'Admin'); ?></td>
                                <td class="sms-sub"><?php echo sms_h(date('d M Y, h:i A', strtotime((string) $log['created_at']))); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div style="margin-top: 1rem;">
            <a href="<?php echo ADMIN_URL; ?>/pages/sms_logs.php" class="sms-btn sm"><i class="fas fa-list"></i> View All Logs</a>
        </div>
    </div>

</div>
</div>

<script>
(function () {
    var msg = document.getElementById('smsQuickMsg');
    var chars = document.getElementById('smsQuickChars');
    var parts = document.getElementById('smsQuickParts');
    if (!msg) return;
    function gsm() {
        return "@£$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà^{}\\[~]|€";
    }
    function update() {
        var v = msg.value || '';
        var len = Array.from(v).length;
        var isGsm = true;
        var set = gsm();
        for (var i = 0; i < v.length; i++) {
            if (set.indexOf(v[i]) === -1) { isGsm = false; break; }
        }
        var p = 1;
        if (len > 0) {
            if (isGsm) { p = len <= 160 ? 1 : Math.ceil(len / 153); }
            else { p = len <= 70 ? 1 : Math.ceil(len / 67); }
        }
        chars.textContent = len;
        parts.textContent = p;
    }
    msg.addEventListener('input', update);
    update();
})();
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
