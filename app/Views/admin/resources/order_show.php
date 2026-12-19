<?php
/**
 * Admin - Resource Order detail.
 *
 * @var array $order
 * @var array|null $resource
 * @var array|null $license
 * @var array|null $user
 * @var string $message
 * @var string $error
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$orderId       = (int) ($order['id'] ?? 0);
$payStatus     = strtolower((string) ($order['payment_status'] ?? 'pending'));
$ordStatus     = strtolower((string) ($order['order_status'] ?? 'pending'));
$createdTs     = ! empty($order['created_at']) ? strtotime((string) $order['created_at']) : false;
$updatedTs     = ! empty($order['updated_at']) ? strtotime((string) $order['updated_at']) : false;
$licenseOn     = (int) ($order['license_enabled'] ?? 0) === 1;
$resource      = is_array($resource ?? null) ? $resource : null;
$license       = is_array($license ?? null) ? $license : null;
$user          = is_array($user ?? null) ? $user : null;

$badgeClass = static function (string $status): string {
    $s = strtolower(trim($status));
    $allowed = ['pending', 'paid', 'failed', 'refunded', 'completed', 'confirmed', 'processing', 'cancelled', 'active', 'suspended', 'revoked', 'expired'];
    return in_array($s, $allowed, true) ? $s : 'pending';
};
$statusLabel = static function (string $status): string {
    $s = strtolower(trim($status));
    return $s !== '' ? ucwords(str_replace(['_', '-'], ' ', $s)) : 'Pending';
};

$paymentOptions = ['pending' => 'Pending', 'paid' => 'Paid', 'failed' => 'Failed', 'refunded' => 'Refunded'];
$orderOptions   = ['pending' => 'Pending', 'confirmed' => 'Confirmed', 'processing' => 'Processing', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
?>
<link rel="stylesheet" href="<?= asset_url('assets/css/admin-orders.css') ?>">

<div class="main-content ao-page">
    <div class="ao-topbar">
        <div class="ao-topbar-left">
            <a href="<?= $h(site_url('admin/resources/orders')) ?>" class="ao-btn ghost"><i class="fas fa-arrow-left"></i> Back to Resource Orders</a>
            <?php if ($resource): ?>
            <a href="<?= $h(site_url('admin/resources/edit/' . (int) $resource['id'])) ?>" class="ao-btn ghost"><i class="fas fa-pen"></i> Edit Resource</a>
            <?php endif; ?>
        </div>
        <div class="ao-topbar-meta">
            <span class="ao-order-chip">Order #<?= $orderId ?></span>
            <span class="ao-badge <?= $h($badgeClass($payStatus)) ?>"><?= $h($statusLabel($payStatus)) ?></span>
            <span class="ao-badge <?= $h($badgeClass($ordStatus)) ?>"><?= $h($statusLabel($ordStatus)) ?></span>
            <form method="POST" action="<?= $h(site_url('admin/resources/orders/' . $orderId . '/delete')) ?>" onsubmit="return confirm('Delete resource order #<?= $orderId ?> and its license key (if any)?');" style="display:inline;">
                <?= csrf_field() ?>
                <button type="submit" class="ao-btn danger"><i class="fas fa-trash"></i> Delete Order</button>
            </form>
        </div>
    </div>

    <?php if ($message !== ''): ?>
    <div class="ao-alert success"><i class="fas fa-circle-check"></i> <?= $h($message) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
    <div class="ao-alert error"><i class="fas fa-circle-exclamation"></i> <?= $h($error) ?></div>
    <?php endif; ?>

    <div class="ao-card ao-hero">
        <div class="ao-hero-top">
            <div class="ao-hero-main">
                <div class="ao-hero-icon"><i class="fas fa-cube"></i></div>
                <div>
                    <div class="ao-eyebrow">Resource Order #<?= $orderId ?></div>
                    <h1 class="ao-hero-title"><?= $h($order['resource_name'] ?: 'Resource') ?></h1>
                    <div class="ao-hero-tags">
                        <span class="ao-tag"><i class="far fa-calendar"></i> <?= $h($createdTs ? date('d M Y, h:i A', $createdTs) : '-') ?></span>
                        <span class="ao-tag"><i class="fas fa-<?= $licenseOn ? 'key' : 'lock-open' ?>"></i> <?= $licenseOn ? 'License Included' : 'No License' ?></span>
                        <span class="ao-tag"><i class="fas fa-credit-card"></i> <?= $h($order['payment_method'] ?: '—') ?></span>
                        <?php if (! empty($order['transaction_id'])): ?>
                        <span class="ao-tag"><i class="fas fa-receipt"></i> <?= $h($order['transaction_id']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="ao-hero-price">
                <span>Order Amount</span>
                <strong>৳<?= number_format((float) ($order['price'] ?? 0), 0) ?></strong>
                <small><?= $h($statusLabel($payStatus)) ?> &middot; <?= $h($statusLabel($ordStatus)) ?></small>
            </div>
        </div>
    </div>

    <div class="ao-grid">
        <div class="ao-main-col">
            <div class="ao-card">
                <div class="ao-card-head">
                    <h2><i class="fas fa-circle-info" style="color:#38bdf8;"></i> Order Information</h2>
                </div>
                <div class="ao-detail-grid">
                    <div class="ao-detail-item">
                        <span>Order ID</span>
                        <strong>#<?= $orderId ?></strong>
                    </div>
                    <div class="ao-detail-item">
                        <span>Payment Status</span>
                        <strong><?= $h($statusLabel($payStatus)) ?></strong>
                    </div>
                    <div class="ao-detail-item">
                        <span>Order Status</span>
                        <strong><?= $h($statusLabel($ordStatus)) ?></strong>
                    </div>
                    <div class="ao-detail-item">
                        <span>Created At</span>
                        <strong><?= $h($createdTs ? date('d M Y, h:i A', $createdTs) : '-') ?></strong>
                    </div>
                    <div class="ao-detail-item">
                        <span>Last Updated</span>
                        <strong><?= $h($updatedTs ? date('d M Y, h:i A', $updatedTs) : '-') ?></strong>
                    </div>
                    <div class="ao-detail-item">
                        <span>Payment Method</span>
                        <strong><?= $h($order['payment_method'] ?: '—') ?></strong>
                    </div>
                    <div class="ao-detail-item">
                        <span>Transaction ID</span>
                        <strong style="word-break:break-all;"><?= $h($order['transaction_id'] ?: '—') ?></strong>
                    </div>
                    <div class="ao-detail-item">
                        <span>License Included</span>
                        <strong><?= $licenseOn ? 'Yes' : 'No' ?></strong>
                    </div>
                    <div class="ao-detail-item">
                        <span>Resource ID</span>
                        <strong>#<?= (int) ($order['resource_id'] ?? 0) ?></strong>
                    </div>
                </div>
                <div class="ao-block">
                    <h3><i class="fas fa-note-sticky"></i> Order Details / Notes</h3>
                    <div class="ao-brief"><?= ! empty($order['order_details']) ? nl2br($h($order['order_details'])) : '<span class="ao-muted">No additional notes provided.</span>' ?></div>
                </div>
                <div class="ao-block">
                    <h3><i class="fas fa-cube"></i> Resource</h3>
                    <div class="ao-linked">
                        <div>
                            <span>Title</span>
                            <strong><?= $h($order['resource_name'] ?: '—') ?></strong>
                        </div>
                        <?php if ($resource): ?>
                        <div>
                            <span>Slug</span>
                            <strong>/<?= $h($resource['slug'] ?? '') ?></strong>
                        </div>
                        <div>
                            <span>Version</span>
                            <strong>v<?= $h($resource['version'] ?? '1.0.0') ?></strong>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php if ($resource): ?>
                    <ul class="ao-links" style="margin-top:10px;">
                        <li><a href="<?= $h(site_url('resource/' . ($resource['slug'] ?: (int) $resource['id']))) ?>" target="_blank" rel="noopener"><i class="fas fa-external-link-alt"></i> View resource on site</a></li>
                        <li><a href="<?= $h(site_url('admin/resources/edit/' . (int) $resource['id'])) ?>"><i class="fas fa-pen"></i> Edit resource</a></li>
                    </ul>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($license): ?>
            <div class="ao-card">
                <div class="ao-card-head">
                    <h2><i class="fas fa-key" style="color:#fbbf24;"></i> License Key</h2>
                    <span class="ao-badge <?= $h($badgeClass((string) ($license['status'] ?? 'active'))) ?>"><?= $h($statusLabel((string) ($license['status'] ?? 'active'))) ?></span>
                </div>
                <div class="ao-detail-grid">
                    <div class="ao-detail-item" style="grid-column: span 2;">
                        <span>License Key</span>
                        <strong style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                            <code class="rl-copy-key" style="font-family:monospace; font-size:0.82rem;"><?= $h($license['license_key']) ?></code>
                            <button type="button" class="ao-icon-btn rl-copy" data-copy="<?= $h($license['license_key']) ?>" title="Copy key" style="width:28px; height:28px;"><i class="fas fa-copy"></i></button>
                        </strong>
                    </div>
                    <div class="ao-detail-item">
                        <span>Expires</span>
                        <strong><?= ! empty($license['expires_at']) ? $h(date('d M Y', strtotime((string) $license['expires_at']))) : 'Lifetime' ?></strong>
                    </div>
                    <div class="ao-detail-item">
                        <span>Client Name</span>
                        <strong><?= $h($license['client_name'] ?: '—') ?></strong>
                    </div>
                    <div class="ao-detail-item">
                        <span>Client Email</span>
                        <strong><?= $h($license['client_email'] ?: '—') ?></strong>
                    </div>
                    <div class="ao-detail-item">
                        <span>Max Activations</span>
                        <strong><?= (int) ($license['max_activations'] ?? 1) > 0 ? (int) $license['max_activations'] : 'Unlimited' ?></strong>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <div class="ao-side-col">
            <div class="ao-card">
                <div class="ao-card-head">
                    <h2><i class="fas fa-sliders" style="color:#a5b4fc;"></i> Update Status</h2>
                </div>
                <div class="ao-block" style="border-top:none;">
                    <form method="POST" action="<?= $h(site_url('admin/resources/orders/' . $orderId . '/status')) ?>" class="ao-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="return" value="detail">
                        <div>
                            <label for="payment_status">Payment Status</label>
                            <select name="payment_status" id="payment_status">
                                <?php foreach ($paymentOptions as $val => $label): ?>
                                <option value="<?= $h($val) ?>" <?= $payStatus === $val ? 'selected' : '' ?>><?= $h($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="order_status">Order Status</label>
                            <select name="order_status" id="order_status">
                                <?php foreach ($orderOptions as $val => $label): ?>
                                <option value="<?= $h($val) ?>" <?= $ordStatus === $val ? 'selected' : '' ?>><?= $h($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="ao-btn primary"><i class="fas fa-floppy-disk"></i> Save Status</button>
                    </form>
                    <?php if ($licenseOn && $payStatus !== 'paid'): ?>
                    <div class="ao-admin-note" style="margin-top:12px;"><i class="fas fa-circle-info"></i> Marking payment as Paid will automatically generate a license key if one does not exist yet.</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="ao-card">
                <div class="ao-card-head">
                    <h2><i class="fas fa-user" style="color:#34d399;"></i> Customer</h2>
                </div>
                <div class="ao-detail-grid" style="grid-template-columns:1fr; padding-top:0;">
                    <div class="ao-detail-item">
                        <span>Name</span>
                        <strong><?= $h($order['customer_name'] ?: '—') ?></strong>
                    </div>
                    <div class="ao-detail-item">
                        <span>Email</span>
                        <strong><?= $h($order['customer_email'] ?: '—') ?></strong>
                    </div>
                    <div class="ao-detail-item">
                        <span>Phone</span>
                        <strong><?= $h($order['customer_phone'] ?: '—') ?></strong>
                    </div>
                    <div class="ao-detail-item">
                        <span>User Account</span>
                        <strong>
                            <?php if ($user): ?>
                                <?= $h($user['full_name'] ?: ($user['username'] ?? 'User')) ?> (#<?= (int) $user['id'] ?>)
                            <?php elseif (! empty($order['user_id'])): ?>
                                User #<?= (int) $order['user_id'] ?>
                            <?php else: ?>
                                Guest / No account
                            <?php endif; ?>
                        </strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    document.querySelectorAll('.rl-copy').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var val = btn.getAttribute('data-copy') || '';
            if (!val) return;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(val);
            }
            var orig = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check" style="color:#10b981;"></i>';
            setTimeout(function () { btn.innerHTML = orig; }, 1200);
        });
    });
})();
</script>
