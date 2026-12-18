<?php
/**
 * Admin - Service Orders list (synced with user panel My Orders).
 *
 * @var array $orders
 * @var array $stats
 * @var array $counts
 * @var string $filter
 * @var string $search
 * @var string $message
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$filter = $filter ?? 'all';
$search = $search ?? '';
$counts = is_array($counts ?? null) ? $counts : [];
$stats  = is_array($stats ?? null) ? $stats : [];

$tabs = [
    'all'        => ['label' => 'All Orders', 'count' => (int) ($stats['total'] ?? 0)],
    'pending'    => ['label' => 'Pending', 'count' => (int) ($stats['pending'] ?? 0)],
    'processing' => ['label' => 'In Progress', 'count' => (int) ($stats['processing'] ?? 0)],
    'completed'  => ['label' => 'Completed', 'count' => (int) ($stats['completed'] ?? 0)],
    'cancelled'  => ['label' => 'Cancelled', 'count' => (int) ($stats['cancelled'] ?? 0)],
];
$baseUrl = site_url('admin/orders');
?>
<link rel="stylesheet" href="<?= asset_url('assets/css/admin-orders.css') ?>">

<div class="main-content ao-page">
    <div class="ao-header">
        <div>
            <p class="ao-eyebrow">Transactions // Service Pipeline</p>
            <h1>Service Orders</h1>
            <p class="ao-subtitle">Manage customer orders, tasks, extras and project progress — synced live with the user panel.</p>
        </div>
        <a href="<?= $h(site_url('admin/dashboard')) ?>" class="ao-btn ghost"><i class="fas fa-arrow-left"></i> Dashboard</a>
    </div>

    <?php if ($message !== ''): ?>
    <div class="ao-alert success"><i class="fas fa-circle-check"></i> <?= $h($message) ?></div>
    <?php endif; ?>

    <div class="ao-stats">
        <div class="ao-stat">
            <div class="ao-stat-icon blue"><i class="fas fa-shopping-bag"></i></div>
            <div><span>Total Orders</span><strong><?= number_format((int) ($stats['total'] ?? 0)) ?></strong></div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat-icon amber"><i class="fas fa-hourglass-half"></i></div>
            <div><span>Pending</span><strong><?= number_format((int) ($stats['pending'] ?? 0)) ?></strong></div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat-icon sky"><i class="fas fa-spinner"></i></div>
            <div><span>In Progress</span><strong><?= number_format((int) ($stats['processing'] ?? 0)) ?></strong></div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat-icon green"><i class="fas fa-circle-check"></i></div>
            <div><span>Completed</span><strong><?= number_format((int) ($stats['completed'] ?? 0)) ?></strong></div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat-icon red"><i class="fas fa-wallet"></i></div>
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
            <input type="text" name="q" value="<?= $h($search) ?>" placeholder="Search order ID, service, customer, transaction...">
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
                        <th>Project / Service</th>
                        <th>Customer</th>
                        <th>Amount</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Work</th>
                        <th style="text-align:right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($orders === []): ?>
                    <tr>
                        <td colspan="8">
                            <div class="ao-empty">
                                <i class="fas fa-box-open"></i>
                                <strong>No orders found</strong>
                                <span><?= $search !== '' ? 'Try a different search keyword.' : 'No service orders match this filter yet.' ?></span>
                            </div>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($orders as $o):
                        $oid       = (int) $o['id'];
                        $oStatus   = (string) ($o['order_status'] ?? 'pending');
                        $oPay      = (string) ($o['payment_status'] ?? 'unpaid');
                        $oStatusKey = order_workspace_status_badge_class($oStatus);
                        $oPayKey    = order_workspace_status_badge_class($oPay);
                        $createdTs  = ! empty($o['created_at']) ? strtotime((string) $o['created_at']) : false;
                        $oc         = $counts[$oid] ?? ['tasks' => 0, 'tasks_done' => 0, 'extras' => 0, 'extras_pending' => 0, 'invoices' => 0];
                        $detailUrl  = site_url('admin/orders/' . $oid);
                    ?>
                    <tr>
                        <td>
                            <a href="<?= $h($detailUrl) ?>" class="ao-order-id">#<?= $oid ?></a>
                            <div class="ao-muted"><i class="far fa-clock"></i> <?= $h($createdTs ? date('d M Y, h:i A', $createdTs) : '-') ?></div>
                        </td>
                        <td>
                            <a href="<?= $h($detailUrl) ?>" class="ao-service-name"><?= $h($o['service_name'] ?? '-') ?></a>
                            <?php if (! empty($o['project_title'])): ?>
                            <div class="ao-muted"><i class="fas fa-diagram-project"></i> <?= $h($o['project_title']) ?></div>
                            <?php endif; ?>
                            <div class="ao-muted"><i class="fas fa-layer-group"></i> <?= $h(($o['package_name'] ?? '') !== '' ? $o['package_name'] : 'Custom') ?></div>
                        </td>
                        <td>
                            <div class="ao-customer-name"><?= $h($o['customer_name'] ?? '-') ?></div>
                            <div class="ao-muted"><?= $h($o['customer_email'] ?? '') ?></div>
                            <?php if (! empty($o['customer_phone'])): ?>
                            <div class="ao-muted"><?= $h($o['customer_phone']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><div class="ao-amount">৳<?= number_format((float) ($o['package_price'] ?? 0), 0) ?></div></td>
                        <td>
                            <div class="ao-pay-method"><?= $h(($o['payment_method'] ?? '') !== '' ? $o['payment_method'] : '—') ?></div>
                            <span class="ao-badge <?= $h($oPayKey) ?>"><?= $h(order_workspace_status_label($oPay)) ?></span>
                            <?php if (! empty($o['transaction_id'])): ?>
                            <div class="ao-muted" style="margin-top:4px;">TXN: <?= $h($o['transaction_id']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="ao-badge <?= $h($oStatusKey) ?>"><i class="fas fa-circle" style="font-size:5px;"></i> <?= $h(order_workspace_status_label($oStatus)) ?></span>
                        </td>
                        <td>
                            <div class="ao-work-meta">
                                <span class="<?= $oc['tasks'] > 0 && $oc['tasks_done'] === $oc['tasks'] ? 'done' : '' ?>"><i class="fas fa-list-check"></i> <?= (int) $oc['tasks_done'] ?>/<?= (int) $oc['tasks'] ?> tasks</span>
                                <span class="<?= $oc['extras_pending'] > 0 ? 'pending' : '' ?>"><i class="fas fa-circle-plus"></i> <?= (int) $oc['extras'] ?> extras<?= $oc['extras_pending'] > 0 ? ' (' . (int) $oc['extras_pending'] . ' new)' : '' ?></span>
                                <span><i class="fas fa-file-invoice"></i> <?= (int) ($oc['invoices'] ?? 0) ?> invoices</span>
                            </div>
                        </td>
                        <td style="text-align:right;">
                            <div class="ao-actions">
                                <a href="<?= $h($detailUrl) ?>" class="ao-btn primary"><i class="fas fa-sliders"></i> Manage</a>
                                <form method="POST" action="<?= $h(site_url('admin/orders/' . $oid . '/delete')) ?>" onsubmit="return confirm('Delete order #<?= $oid ?> and all its tasks, extras and activity?');">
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
