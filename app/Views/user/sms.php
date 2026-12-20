<?php
/**
 * User panel - SMS Subscription packages & account overview.
 *
 * @var array      $packages
 * @var array|null $smsClient
 * @var array      $recentOrders
 * @var array      $recentLogs
 * @var array      $smsUsage
 * @var array|null $smsWarning
 * @var string     $error_msg
 * @var string     $success_msg
 * @var bool       $paymentEnabled
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$credits = $smsClient ? (int) ($smsClient['sms_credits'] ?? 0) : 0;
$clientStatus = $smsClient ? (string) ($smsClient['status'] ?? 'inactive') : '';
$usage = array_merge(
    ['remaining' => 0, 'used' => 0, 'total' => 0, 'percent' => 0, 'expires_at' => null, 'expired' => false],
    is_array($smsUsage ?? null) ? $smsUsage : []
);
$errorMsg   = (string) ($error_msg ?? '');
$successMsg = (string) ($success_msg ?? '');
$smsWarning = is_array($smsWarning ?? null) ? $smsWarning : null;
$paymentEnabled = ! empty($paymentEnabled);
$expiresAt = ! empty($usage['expires_at']) ? (string) $usage['expires_at'] : null;
$expiresTs = $expiresAt ? strtotime($expiresAt) : false;
$expired   = ! empty($usage['expired']);
?>
<?php if ($successMsg !== ''): ?>
    <div class="up-alert success"><i class="fas fa-circle-check"></i><span><?= $h($successMsg) ?></span></div>
<?php endif; ?>
<?php if ($errorMsg !== ''): ?>
    <div class="up-alert error"><i class="fas fa-circle-exclamation"></i><span><?= $h($errorMsg) ?></span></div>
<?php endif; ?>

<?php if ($smsWarning): ?>
    <div class="up-sms-alert <?= $h($smsWarning['type'] ?? 'warning') ?>">
        <i class="fas <?= $h($smsWarning['icon'] ?? 'fa-triangle-exclamation') ?>"></i>
        <div>
            <strong><?= ($smsWarning['type'] ?? '') === 'danger' ? 'SMS Credit Alert' : 'SMS Credit Warning' ?></strong>
            <span><?= $h($smsWarning['text'] ?? '') ?></span>
        </div>
    </div>
<?php endif; ?>

<?php if ($smsClient): ?>
    <div class="up-stats">
        <div class="up-stat">
            <div class="up-stat-icon green"><i class="fas fa-comment-sms"></i></div>
            <div>
                <div class="up-stat-label">SMS Balance</div>
                <div class="up-stat-value"><?= number_format($credits) ?></div>
            </div>
        </div>
        <div class="up-stat">
            <div class="up-stat-icon blue"><i class="fas fa-box-open"></i></div>
            <div>
                <div class="up-stat-label">Total SMS</div>
                <div class="up-stat-value"><?= number_format((int) $usage['total']) ?></div>
            </div>
        </div>
        <div class="up-stat">
            <div class="up-stat-icon amber"><i class="fas fa-paper-plane"></i></div>
            <div>
                <div class="up-stat-label">Used SMS</div>
                <div class="up-stat-value"><?= number_format((int) $usage['used']) ?></div>
            </div>
        </div>
        <div class="up-stat">
            <div class="up-stat-icon red"><i class="fas fa-user-check"></i></div>
            <div>
                <div class="up-stat-label">Account Status</div>
                <div class="up-stat-value" style="font-size: 16px; text-transform: capitalize;"><?= $h($clientStatus) ?></div>
            </div>
        </div>
    </div>

    <div class="up-card">
        <div class="up-card-head">
            <h2><i class="fas fa-chart-simple" style="color: #4ade80; margin-right: 8px;"></i> SMS Usage</h2>
            <span class="up-badge <?= $clientStatus === 'active' ? 'active' : 'cancelled' ?>"><?= $h(ucfirst($clientStatus)) ?></span>
        </div>
        <div class="up-sms-usage">
            <div class="up-sms-usage-row">
                <div>
                    <span class="up-sms-usage-label">Remaining</span>
                    <strong><?= number_format((int) $usage['remaining']) ?></strong>
                </div>
                <div>
                    <span class="up-sms-usage-label">Used</span>
                    <strong><?= number_format((int) $usage['used']) ?></strong>
                </div>
                <div>
                    <span class="up-sms-usage-label">Total</span>
                    <strong><?= number_format((int) $usage['total']) ?></strong>
                </div>
                <div>
                    <span class="up-sms-usage-label">Valid Until</span>
                    <strong style="font-size: 15px;">
                        <?php if ($expiresTs): ?>
                            <?= $h(date('d M Y', $expiresTs)) ?>
                            <?php if ($expired): ?>
                                <span class="up-badge failed" style="margin-left: 4px;">Expired</span>
                            <?php endif; ?>
                        <?php else: ?>
                            No expiry
                        <?php endif; ?>
                    </strong>
                </div>
            </div>
            <div class="up-sms-usage-bar">
                <span style="width: <?= max(0, min(100, (int) $usage['percent'])) ?>%;"></span>
            </div>
            <div class="up-sms-usage-foot">
                <span><?= max(0, min(100, (int) $usage['percent'])) ?>% used</span>
                <span><?= number_format((int) $usage['remaining']) ?> SMS left</span>
            </div>
        </div>
    </div>

    <div class="up-card">
        <div class="up-card-head">
            <h2><i class="fas fa-key" style="color: #38bdf8; margin-right: 8px;"></i> API Credentials</h2>
            <a href="<?= $h(site_url('user/sms/api-docs')) ?>">API Docs <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="up-field">
            <label>API Key</label>
            <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                <input type="text" readonly value="<?= $h($smsClient['api_key'] ?? '') ?>" style="flex: 1; min-width: 220px; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px;">
                <button type="button" class="up-btn ghost up-sms-copy" data-copy="<?= $h($smsClient['api_key'] ?? '') ?>"><i class="fas fa-copy"></i> Copy</button>
            </div>
            <div class="up-hint">Use this key with the SMS API. Keep it private — do not share it publicly. <a href="<?= $h(site_url('user/sms/api-docs')) ?>" style="color: #38bdf8;">View API documentation</a></div>
        </div>
    </div>

    <div class="up-card">
        <div class="up-card-head">
            <h2><i class="fas fa-clock-rotate-left" style="color: #fbbf24; margin-right: 8px;"></i> Recent SMS Activity</h2>
        </div>
        <?php if (empty($recentLogs)): ?>
            <div class="up-empty">
                <i class="fas fa-comment-sms"></i>
                No SMS sent yet.<br>
                Your sent SMS and usage will appear here.
            </div>
        <?php else: ?>
            <div class="up-table-wrap">
                <table class="up-table">
                    <thead>
                        <tr>
                            <th>Recipient</th>
                            <th>Message</th>
                            <th>SMS</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentLogs as $log): ?>
                            <tr>
                                <td class="up-strong"><?= $h($log['recipient'] ?? '') ?></td>
                                <td><?= $h(mb_strimwidth((string) ($log['message'] ?? ''), 0, 60, '…')) ?></td>
                                <td><?= (int) ($log['sms_parts'] ?? 1) ?></td>
                                <td><span class="up-badge <?= $h($log['status'] ?? 'pending') ?>"><?= $h(ucfirst((string) ($log['status'] ?? 'pending'))) ?></span></td>
                                <td><?= $h(date('d M Y, h:i A', strtotime((string) ($log['created_at'] ?? 'now')))) ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </div>
<?php endif; ?>

<div class="up-card">
    <div class="up-card-head">
        <h2><i class="fas fa-box-open" style="color: #1dbf73; margin-right: 8px;"></i> Available SMS Packages (<?= count($packages) ?>)</h2>
        <a href="<?= $h(site_url('sms-subscription')) ?>" target="_blank" rel="noopener">View public page <i class="fas fa-external-link-alt"></i></a>
    </div>

    <?php if (empty($packages)): ?>
        <div class="up-empty">
            <i class="fas fa-comment-sms"></i>
            No SMS packages are available right now.<br>
            Please check back later.
        </div>
    <?php else: ?>
        <div class="up-pkg-grid">
            <?php foreach ($packages as $pkg):
                $name     = (string) ($pkg['name'] ?? 'SMS Package');
                $smsCount = (int) ($pkg['sms_count'] ?? 0);
                $price    = (float) ($pkg['price'] ?? 0);
                $currency = strtoupper(trim((string) ($pkg['currency'] ?? 'BDT')));
                if ($currency === '') {
                    $currency = 'BDT';
                }
                $perSms   = $smsCount > 0 ? ($price / $smsCount) : 0;
                $desc     = trim((string) ($pkg['description'] ?? ''));
                if ($desc === '') {
                    $desc = 'Reliable SMS delivery with our SMS gateway.';
                }
                $validityDays = max(0, (int) ($pkg['validity_days'] ?? 0));
                $validityLabel = function_exists('sms_format_validity') ? sms_format_validity($validityDays) : ($validityDays > 0 ? $validityDays . ' Days' : 'No expiry');
            ?>
                <div class="up-pkg-card">
                    <div class="up-pkg-name"><?= $h($name) ?></div>
                    <div class="up-pkg-price"><?= $h($currency) ?> <?= number_format($price, 2) ?></div>
                    <div class="up-pkg-desc"><?= $h($desc) ?></div>
                    <div class="up-pkg-meta">
                        <span><i class="fas fa-comment-sms"></i> <?= number_format($smsCount) ?> SMS</span>
                        <span><i class="fas fa-tag"></i> <?= $h($currency) ?> <?= number_format($perSms, 4) ?> / SMS</span>
                        <span><i class="fas fa-calendar-check"></i> Validity: <?= $h($validityLabel) ?></span>
                    </div>
                    <?php if ($paymentEnabled): ?>
                        <form method="POST" action="<?= $h(site_url('user/sms/checkout/' . (int) $pkg['id'])) ?>" style="margin-top: auto;">
                            <?= csrf_field() ?>
                            <button type="submit" class="up-btn" style="width: 100%;">
                                <i class="fas fa-credit-card"></i> Buy Now
                            </button>
                        </form>
                    <?php else: ?>
                        <button type="button" class="up-btn" style="margin-top: auto; width: 100%; opacity: 0.55; cursor: not-allowed;" disabled title="Online payment is currently unavailable">
                            <i class="fas fa-credit-card"></i> Payment Unavailable
                        </button>
                    <?php endif; ?>
                </div>
            <?php endforeach ?>
        </div>
    <?php endif; ?>
</div>

<?php if (! empty($recentOrders)): ?>
    <div class="up-card">
        <div class="up-card-head">
            <h2><i class="fas fa-receipt" style="color: #fbbf24; margin-right: 8px;"></i> Recent SMS Orders</h2>
        </div>
        <div class="up-table-wrap">
            <table class="up-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Package</th>
                        <th>SMS</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentOrders as $ord): ?>
                        <tr>
                            <td class="up-strong">#<?= (int) $ord['id'] ?></td>
                            <td><?= $h($ord['package_name'] ?? '') ?></td>
                            <td><?= number_format((int) ($ord['sms_count'] ?? 0)) ?></td>
                            <td class="up-strong"><?= $h($ord['currency'] ?? 'BDT') ?> <?= number_format((float) ($ord['amount'] ?? 0), 2) ?></td>
                            <td><span class="up-badge <?= $h($ord['status'] ?? 'pending') ?>"><?= $h(ucfirst((string) ($ord['status'] ?? 'pending'))) ?></span></td>
                            <td><?= $h(date('d M Y', strtotime((string) ($ord['created_at'] ?? 'now')))) ?></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<script>
(function() {
    document.querySelectorAll('.up-sms-copy').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var text = btn.getAttribute('data-copy') || '';
            function done() {
                var old = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check"></i> Copied';
                setTimeout(function() { btn.innerHTML = old; }, 1500);
            }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(done).catch(function() {
                    var ta = document.createElement('textarea');
                    ta.value = text; document.body.appendChild(ta); ta.select();
                    try { document.execCommand('copy'); } catch (e) {}
                    document.body.removeChild(ta); done();
                });
            } else {
                var ta = document.createElement('textarea');
                ta.value = text; document.body.appendChild(ta); ta.select();
                try { document.execCommand('copy'); } catch (e) {}
                document.body.removeChild(ta); done();
            }
        });
    });
})();
</script>
