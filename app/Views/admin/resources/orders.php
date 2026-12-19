<?php
/**
 * Admin - Resource Orders list.
 *
 * @var array $orders
 * @var array $stats
 * @var string $filter
 * @var string $search
 * @var string $message
 * @var string $error
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$filter = $filter ?? 'all';
$search = $search ?? '';
$stats  = is_array($stats ?? null) ? $stats : [];
$baseUrl = site_url('admin/resources/orders');

$tabs = [
    'all'       => ['label' => 'All Orders', 'count' => (int) ($stats['total'] ?? 0)],
    'paid'      => ['label' => 'Paid', 'count' => (int) ($stats['paid'] ?? 0)],
    'pending'   => ['label' => 'Pending', 'count' => (int) ($stats['pending'] ?? 0)],
    'failed'    => ['label' => 'Failed', 'count' => (int) ($stats['failed'] ?? 0)],
    'completed' => ['label' => 'Completed', 'count' => (int) ($stats['completed'] ?? 0)],
];

$badgeClass = static function (string $status): string {
    $s = strtolower(trim($status));
    $allowed = ['pending', 'paid', 'failed', 'refunded', 'completed', 'confirmed', 'processing', 'cancelled'];
    return in_array($s, $allowed, true) ? $s : 'pending';
};
$statusLabel = static function (string $status): string {
    $s = strtolower(trim($status));
    return $s !== '' ? ucwords(str_replace(['_', '-'], ' ', $s)) : 'Pending';
};
?>
<link rel="stylesheet" href="<?= asset_url('assets/css/admin-orders.css') ?>">

<div class="main-content ao-page">
    <div class="ao-header">
        <div>
            <p class="ao-eyebrow">Catalog // Resource Orders</p>
            <h1>Resource Orders</h1>
            <p class="ao-subtitle">View all resource purchases, customer details, payment status and generated license keys.</p>
        </div>
        <div class="ao-actions">
            <a href="<?= $h(site_url('admin/resources')) ?>" class="ao-btn ghost"><i class="fas fa-arrow-left"></i> All Resources</a>
            <a href="<?= $h(site_url('admin/resources/licenses')) ?>" class="ao-btn ghost"><i class="fas fa-key"></i> Licenses</a>
            <a href="<?= $h(site_url('admin/resources/create')) ?>" class="ao-btn primary"><i class="fas fa-plus"></i> Add Resource</a>
        </div>
    </div>

    <?php if ($message !== ''): ?>
    <div class="ao-alert success"><i class="fas fa-circle-check"></i> <?= $h($message) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
    <div class="ao-alert error"><i class="fas fa-circle-exclamation"></i> <?= $h($error) ?></div>
    <?php endif; ?>

    <div class="ao-stats">
        <div class="ao-stat">
            <div class="ao-stat-icon blue"><i class="fas fa-cart-shopping"></i></div>
            <div><span>Total Orders</span><strong><?= number_format((int) ($stats['total'] ?? 0)) ?></strong></div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat-icon green"><i class="fas fa-circle-check"></i></div>
            <div><span>Paid</span><strong><?= number_format((int) ($stats['paid'] ?? 0)) ?></strong></div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat-icon amber"><i class="fas fa-clock"></i></div>
            <div><span>Pending</span><strong><?= number_format((int) ($stats['pending'] ?? 0)) ?></strong></div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat-icon red"><i class="fas fa-circle-xmark"></i></div>
            <div><span>Failed</span><strong><?= number_format((int) ($stats['failed'] ?? 0)) ?></strong></div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat-icon sky"><i class="fas fa-wallet"></i></div>
            <div><span>Revenue</span><strong>৳<?= number_format((float) ($stats['revenue'] ?? 0), 0) ?></strong></div>
        </div>
    </div>

    <div class="ao-toolbar">
        <div class="ao-tabs">
            <?php foreach ($tabs as $key => $tab): ?>
            <a href="<?= $h($baseUrl . '?status=' . $key . ($search !== '' ? '&q=' . rawurlencode($search) : '')) ?>" class="ao-tab <?= $filter === $key || ($filter === '' && $key === 'all') ? 'active' : '' ?>">
                <?= $h($tab['label']) ?> <span><?= (int) $tab['count'] ?></span>
            </a>
            <?php endforeach; ?>
        </div>
        <form method="GET" action="<?= $h($baseUrl) ?>" class="ao-search">
            <input type="hidden" name="status" value="<?= $h($filter) ?>">
            <i class="fas fa-search"></i>
            <input type="text" name="q" value="<?= $h($search) ?>" placeholder="Search order #, customer, resource, txn, license...">
            <?php if ($search !== ''): ?>
            <a href="<?= $h($baseUrl . '?status=' . $filter) ?>" class="ao-search-clear" title="Clear search"><i class="fas fa-times"></i></a>
            <?php endif; ?>
        </form>
    </div>

    <div class="ao-card">
        <div class="ao-table-wrap">
            <table class="ao-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Resource</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Payment</th>
                        <th>Order Status</th>
                        <th>License</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($orders === []): ?>
                    <tr>
                        <td colspan="8">
                            <div class="ao-empty">
                                <i class="fas fa-cart-shopping"></i>
                                <strong>No resource orders found</strong>
                                <span><?= $search !== '' ? 'Try a different search keyword.' : 'Resource orders placed by customers will appear here with payment status and license keys.' ?></span>
                            </div>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($orders as $o):
                        $oid           = (int) $o['id'];
                        $payStatus     = strtolower((string) ($o['payment_status'] ?? 'pending'));
                        $ordStatus     = strtolower((string) ($o['order_status'] ?? 'pending'));
                        $createdTs     = ! empty($o['created_at']) ? strtotime((string) $o['created_at']) : false;
                        $license       = (! empty($o['license']) && is_array($o['license'])) ? $o['license'] : null;
                        $detailUrl     = site_url('admin/resources/orders/' . $oid);
                        $licOn         = (int) ($o['license_enabled'] ?? 0) === 1;
                    ?>
                    <tr>
                        <td>
                            <a href="<?= $h($detailUrl) ?>" class="ao-order-id">#<?= $oid ?></a>
                            <div class="ao-muted" style="font-size:12px;"><?= $h($createdTs ? date('d M Y, h:i A', $createdTs) : '-') ?></div>
                        </td>
                        <td>
                            <a href="<?= $h($detailUrl) ?>" class="ao-service-name"><?= $h($o['resource_name'] ?: '—') ?></a>
                            <div class="ao-muted" style="font-size:12px;">
                                <?php if (! empty($o['resource_slug'])): ?>/<?= $h($o['resource_slug']) ?> &middot; <?php endif; ?>
                                <?= $licOn ? 'License included' : 'No license' ?>
                            </div>
                        </td>
                        <td>
                            <div class="ao-customer-name"><?= $h($o['customer_name'] ?: '—') ?></div>
                            <?php if (! empty($o['customer_email'])): ?>
                            <div class="ao-muted"><?= $h($o['customer_email']) ?></div>
                            <?php endif; ?>
                            <?php if (! empty($o['customer_phone'])): ?>
                            <div class="ao-muted"><?= $h($o['customer_phone']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><div class="ao-amount">৳<?= number_format((float) ($o['price'] ?? 0), 0) ?></div></td>
                        <td>
                            <span class="ao-badge <?= $h($badgeClass($payStatus)) ?>"><?= $h($statusLabel($payStatus)) ?></span>
                            <div class="ao-muted" style="font-size:12px; margin-top:4px;"><?= $h($o['payment_method'] ?: '—') ?></div>
                            <?php if (! empty($o['transaction_id'])): ?>
                            <div class="ao-muted" style="font-size:12px; word-break:break-all;">TXN: <?= $h($o['transaction_id']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="ao-badge <?= $h($badgeClass($ordStatus)) ?>"><?= $h($statusLabel($ordStatus)) ?></span>
                        </td>
                        <td>
                            <?php if ($license): ?>
                            <code style="font-family:monospace; font-size:12px; color:var(--ao-text); background:rgba(255,255,255,0.05); padding:3px 7px; border-radius:6px; border:1px solid var(--ao-border); white-space:nowrap;"><?= $h($license['license_key']) ?></code>
                            <div style="margin-top:5px;">
                                <span class="ao-badge <?= $h($badgeClass((string) ($license['status'] ?? 'active'))) ?>"><?= $h($statusLabel((string) ($license['status'] ?? 'active'))) ?></span>
                            </div>
                            <?php else: ?>
                            <span class="ao-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:right;">
                            <div class="ao-actions" style="justify-content:flex-end;">
                                <a href="<?= $h($detailUrl) ?>" class="ao-icon-btn" title="View order details"><i class="fas fa-eye"></i></a>
                                <form method="POST" action="<?= $h(site_url('admin/resources/orders/' . $oid . '/delete')) ?>" onsubmit="return confirm('Delete resource order #<?= $oid ?> and its license key (if any)?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="ao-icon-btn danger" title="Delete order"><i class="fas fa-trash"></i></button>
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
