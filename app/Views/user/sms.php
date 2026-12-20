<?php
/**
 * User panel - SMS Subscription packages & account overview.
 *
 * @var array      $packages
 * @var array|null $smsClient
 * @var array      $recentOrders
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$credits = $smsClient ? (int) ($smsClient['sms_credits'] ?? 0) : 0;
$clientStatus = $smsClient ? (string) ($smsClient['status'] ?? 'inactive') : '';
?>
<?php if ($smsClient): ?>
    <div class="up-stats">
        <div class="up-stat">
            <div class="up-stat-icon green"><i class="fas fa-comment-sms"></i></div>
            <div>
                <div class="up-stat-label">SMS Credits</div>
                <div class="up-stat-value"><?= number_format($credits) ?></div>
            </div>
        </div>
        <div class="up-stat">
            <div class="up-stat-icon blue"><i class="fas fa-user-check"></i></div>
            <div>
                <div class="up-stat-label">Account Status</div>
                <div class="up-stat-value" style="font-size: 16px; text-transform: capitalize;"><?= $h($clientStatus) ?></div>
            </div>
        </div>
    </div>

    <div class="up-card">
        <div class="up-card-head">
            <h2><i class="fas fa-key" style="color: #38bdf8; margin-right: 8px;"></i> API Credentials</h2>
            <span class="up-badge <?= $clientStatus === 'active' ? 'active' : 'cancelled' ?>"><?= $h(ucfirst($clientStatus)) ?></span>
        </div>
        <div class="up-field">
            <label>API Key</label>
            <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                <input type="text" readonly value="<?= $h($smsClient['api_key'] ?? '') ?>" style="flex: 1; min-width: 220px; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px;">
                <button type="button" class="up-btn ghost up-sms-copy" data-copy="<?= $h($smsClient['api_key'] ?? '') ?>"><i class="fas fa-copy"></i> Copy</button>
            </div>
            <div class="up-hint">Use this key with the SMS API. Keep it private — do not share it publicly.</div>
        </div>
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
            ?>
                <div class="up-pkg-card">
                    <div class="up-pkg-name"><?= $h($name) ?></div>
                    <div class="up-pkg-price"><?= $h($currency) ?> <?= number_format($price, 2) ?></div>
                    <div class="up-pkg-desc"><?= $h($desc) ?></div>
                    <div class="up-pkg-meta">
                        <span><i class="fas fa-comment-sms"></i> <?= number_format($smsCount) ?> SMS</span>
                        <span><i class="fas fa-tag"></i> <?= $h($currency) ?> <?= number_format($perSms, 4) ?> / SMS</span>
                    </div>
                    <a href="<?= $h(site_url('pages/contact')) ?>" class="up-btn" style="margin-top: auto;">
                        <i class="fas fa-arrow-right"></i> Subscribe
                    </a>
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
