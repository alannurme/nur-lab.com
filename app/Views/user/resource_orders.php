<?php
/**
 * User panel - My Resource Orders & Licenses.
 *
 * @var array $user
 * @var array $orders
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$orders = is_array($orders ?? null) ? $orders : [];

$totalOrders   = count($orders);
$totalSpent    = 0.0;
$licenseCount  = 0;
$activeCount   = 0;
foreach ($orders as $o) {
    if (strtolower((string) ($o['payment_status'] ?? '')) === 'paid') {
        $totalSpent += (float) ($o['price'] ?? 0);
    }
    if (! empty($o['license']) && is_array($o['license'])) {
        $licenseCount++;
        if (strtolower((string) ($o['license']['status'] ?? '')) === 'active') {
            $activeCount++;
        }
    }
}

$badgeClass = static function (string $status): string {
    $s = strtolower(trim($status));
    return $s !== '' ? $s : 'pending';
};
$statusLabel = static function (string $status): string {
    $s = strtolower(trim($status));
    return $s !== '' ? ucwords(str_replace(['_', '-'], ' ', $s)) : 'Pending';
};
?>
<div class="up-stats up-orders-stats">
    <div class="up-stat">
        <div class="up-stat-icon blue"><i class="fas fa-cubes"></i></div>
        <div>
            <div class="up-stat-label">Total Orders</div>
            <div class="up-stat-value"><?= $totalOrders ?></div>
        </div>
    </div>
    <div class="up-stat">
        <div class="up-stat-icon amber"><i class="fas fa-key"></i></div>
        <div>
            <div class="up-stat-label">Licenses</div>
            <div class="up-stat-value"><?= $licenseCount ?></div>
        </div>
    </div>
    <div class="up-stat">
        <div class="up-stat-icon green"><i class="fas fa-circle-check"></i></div>
        <div>
            <div class="up-stat-label">Active Licenses</div>
            <div class="up-stat-value"><?= $activeCount ?></div>
        </div>
    </div>
    <div class="up-stat">
        <div class="up-stat-icon red"><i class="fas fa-wallet"></i></div>
        <div>
            <div class="up-stat-label">Total Spent</div>
            <div class="up-stat-value">৳<?= number_format($totalSpent, 0) ?></div>
        </div>
    </div>
</div>

<?php if (empty($orders)): ?>
    <div class="up-card up-orders-empty-card">
        <div class="up-orders-empty">
            <div class="up-orders-empty-icon"><i class="fas fa-cubes"></i></div>
            <h2>No resource orders yet</h2>
            <p>You haven't purchased any resources yet. Once you place an order, it will appear here with your license keys and payment updates.</p>
            <a href="<?= $h(site_url('user/resources')) ?>" class="up-orders-empty-btn"><i class="fas fa-cubes"></i> Browse Resources</a>
        </div>
    </div>
<?php else: ?>
    <div class="up-card up-orders-card">
        <div class="up-card-head">
            <h2>Resource Orders <span class="up-orders-count-badge"><?= $totalOrders ?></span></h2>
            <a href="<?= $h(site_url('user/resources')) ?>" class="up-btn ghost"><i class="fas fa-cubes"></i> Browse Resources</a>
        </div>
        <div class="up-table-wrap">
            <table class="up-table up-orders-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Resource</th>
                        <th>Amount</th>
                        <th>Payment</th>
                        <th>License Key</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o):
                        $orderStatus   = (string) ($o['order_status'] ?? 'pending');
                        $paymentStatus = (string) ($o['payment_status'] ?? 'pending');
                        $createdTs     = ! empty($o['created_at']) ? strtotime((string) $o['created_at']) : false;
                        $license       = (! empty($o['license']) && is_array($o['license'])) ? $o['license'] : null;
                    ?>
                    <tr class="up-order-row">
                        <td>
                            <span class="up-order-id">#<?= (int) $o['id'] ?></span>
                            <div class="up-order-date"><i class="far fa-clock"></i> <?= $h($createdTs ? date('d M Y, h:i A', $createdTs) : '-') ?></div>
                        </td>
                        <td>
                            <div class="up-order-service">
                                <div class="up-order-service-icon"><i class="fas fa-cube"></i></div>
                                <div>
                                    <a href="<?= $h(site_url('user/resource/' . (int) $o['resource_id'])) ?>" class="up-strong up-order-service-link"><?= $h($o['resource_name'] ?? '-') ?></a>
                                    <div class="up-sub">
                                        <i class="fas fa-<?= (int) ($o['license_enabled'] ?? 0) === 1 ? 'key' : 'lock-open' ?>"></i>
                                        <?= (int) ($o['license_enabled'] ?? 0) === 1 ? 'License Included' : 'No License' ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="up-order-amount">৳<?= number_format((float) ($o['price'] ?? 0), 0) ?></div>
                        </td>
                        <td>
                            <div class="up-order-pay">
                                <span class="up-badge <?= $h($badgeClass($paymentStatus)) ?>"><?= $h($statusLabel($paymentStatus)) ?></span>
                                <span class="up-badge <?= $h($badgeClass($orderStatus)) ?>"><?= $h($statusLabel($orderStatus)) ?></span>
                                <?php if (! empty($o['transaction_id'])): ?>
                                <span class="up-sub">TXN: <?= $h($o['transaction_id']) ?></span>
                                <?php endif ?>
                            </div>
                        </td>
                        <td>
                            <?php if ($license): ?>
                                <div style="display: flex; flex-direction: column; gap: 6px; align-items: flex-start;">
                                    <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                        <code class="rl-key" style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12px; color: var(--up-text); background: rgba(255,255,255,0.05); padding: 4px 8px; border-radius: 6px; border: 1px solid var(--up-border);"><?= $h($license['license_key']) ?></code>
                                        <button type="button" class="up-btn ghost rl-copy" data-key="<?= $h($license['license_key']) ?>" style="padding: 4px 8px; font-size: 11px;" title="Copy license key">
                                            <i class="far fa-copy"></i>
                                        </button>
                                    </div>
                                    <span class="up-badge <?= $h($badgeClass((string) ($license['status'] ?? 'active'))) ?>"><?= $h($statusLabel((string) ($license['status'] ?? 'active'))) ?></span>
                                    <span class="up-sub">
                                        <?php if (! empty($license['expires_at'])): ?>
                                            Expires: <?= $h(date('d M Y', strtotime((string) $license['expires_at']))) ?>
                                        <?php else: ?>
                                            Lifetime license
                                        <?php endif ?>
                                    </span>
                                    <?php
                                    $activeDomains = json_decode((string) ($license['active_domains_json'] ?? '[]'), true);
                                    if (! is_array($activeDomains)) {
                                        $activeDomains = [];
                                    }
                                    $activeDomains = array_values(array_filter(array_map('strval', $activeDomains)));
                                    ?>
                                    <?php if ($activeDomains !== []): ?>
                                        <span class="up-sub"><i class="fas fa-globe"></i> <?= $h(implode(', ', $activeDomains)) ?></span>
                                    <?php endif ?>
                                </div>
                            <?php else: ?>
                                <span class="up-sub">—</span>
                            <?php endif ?>
                        </td>
                        <td style="text-align: right;">
                            <?php
                            $orderPaid        = strtolower((string) ($o['payment_status'] ?? '')) === 'paid';
                            $orderDownloadUrl = (string) ($o['download_url'] ?? '');
                            if ($orderDownloadUrl === '' && $orderPaid) {
                                $orderDownloadUrl = function_exists('resource_order_download_url')
                                    ? resource_order_download_url($o)
                                    : resource_download_url((string) ($o['resource_url'] ?? ''));
                            }
                            ?>
                            <div style="display: inline-flex; align-items: center; justify-content: flex-end; gap: 8px; flex-wrap: wrap;">
                                <?php if ($orderDownloadUrl !== ''): ?>
                                    <a href="<?= $h($orderDownloadUrl) ?>" target="_blank" rel="noopener" class="up-btn" style="padding: 6px 12px; font-size: 12px;" title="Download resource">
                                        <i class="fas fa-download"></i> Download
                                    </a>
                                <?php endif; ?>
                                <a href="<?= $h(site_url('user/resource/' . (int) $o['resource_id'])) ?>" class="up-order-open" title="View resource">
                                    View <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    (function() {
        document.querySelectorAll('.rl-copy').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var key = btn.getAttribute('data-key') || '';
                if (!key) return;
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(key).then(function() {
                        var icon = btn.querySelector('i');
                        if (icon) {
                            icon.className = 'fas fa-check';
                            setTimeout(function() { icon.className = 'far fa-copy'; }, 1500);
                        }
                    });
                }
            });
        });
    })();
    </script>
<?php endif ?>
