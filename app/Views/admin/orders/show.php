<?php
/**
 * Admin - Service Order workspace (14-tab workspace synced with user panel My Orders).
 *
 * @var array $order
 * @var array|null $service
 * @var array|null $customer
 * @var array $tasks
 * @var array $extras
 * @var array $invoices
 * @var array $activities
 * @var array $milestones
 * @var array $notes
 * @var array $files
 * @var array $feedback
 * @var array $timesheets
 * @var array $payments
 * @var array $expenses
 * @var array $contracts
 * @var array $progress
 * @var string $message
 * @var string $error
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$orderId       = (int) ($order['id'] ?? 0);
$orderStatus   = (string) ($order['order_status'] ?? 'pending');
$paymentStatus = (string) ($order['payment_status'] ?? 'unpaid');
$orderStatusKey   = order_workspace_status_badge_class($orderStatus);
$paymentStatusKey = order_workspace_status_badge_class($paymentStatus);
$orderAction   = site_url('admin/orders/' . $orderId);

$createdTs  = ! empty($order['created_at']) ? strtotime((string) $order['created_at']) : false;
$deadlineTs = ! empty($order['project_deadline']) ? strtotime((string) $order['project_deadline']) : false;

$tasks      = is_array($tasks ?? null) ? $tasks : [];
$extras     = is_array($extras ?? null) ? $extras : [];
$invoices   = is_array($invoices ?? null) ? $invoices : [];
$activities = is_array($activities ?? null) ? $activities : [];
$progress   = is_array($progress ?? null) ? $progress : order_workspace_progress($order, $tasks);

$extrasTotal = 0.0;
foreach ($extras as $ex) {
    $exStatus = order_workspace_status_key((string) ($ex['status'] ?? ''));
    if (in_array($exStatus, ['approved', 'completed'], true)) {
        $extrasTotal += (float) ($ex['price'] ?? 0);
    }
}
$basePrice = (float) ($order['package_price'] ?? 0);
?>
<link rel="stylesheet" href="<?= asset_url('assets/css/admin-orders.css') ?>">

<div class="main-content ao-page">
    <div class="ao-topbar">
        <div class="ao-topbar-left">
            <a href="<?= $h(site_url('admin/orders')) ?>" class="ao-btn ghost"><i class="fas fa-arrow-left"></i> Back to Service Orders</a>
            <a href="?tab=invoices" class="ao-btn ghost"><i class="fas fa-file-invoice"></i> Invoices (<?= count($invoices) ?>)</a>
        </div>
        <div class="ao-topbar-meta">
            <span class="ao-order-chip">Order #<?= $orderId ?></span>
            <span class="ao-badge <?= $h($orderStatusKey) ?>"><i class="fas fa-circle" style="font-size:5px;"></i> <?= $h(order_workspace_status_label($orderStatus)) ?></span>
            <span class="ao-badge <?= $h($paymentStatusKey) ?>"><?= $h(order_workspace_status_label($paymentStatus)) ?></span>
            <form method="POST" action="<?= $h($orderAction) ?>" onsubmit="return confirm('Delete order #<?= $orderId ?> and all its tasks, extras, files and activity?');" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_order">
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

    <?php ob_start(); ?>
    <div class="ao-card ao-hero">
        <div class="ao-hero-top">
            <div class="ao-hero-main">
                <div class="ao-hero-icon"><i class="fas fa-briefcase"></i></div>
                <div>
                    <div class="ao-eyebrow"><?= $h(($order['project_title'] ?? '') !== '' ? $order['project_title'] : 'Project Order') ?></div>
                    <h1 class="ao-hero-title"><?= $h($order['service_name'] ?? 'Service') ?></h1>
                    <div class="ao-hero-tags">
                        <?php if (! empty($order['package_name'])): ?>
                        <span class="ao-tag"><i class="fas fa-layer-group"></i> <?= $h($order['package_name']) ?></span>
                        <?php endif; ?>
                        <span class="ao-tag"><i class="far fa-calendar"></i> <?= $h($createdTs ? date('d M Y', $createdTs) : '-') ?></span>
                        <?php if ($deadlineTs): ?>
                        <span class="ao-tag"><i class="fas fa-flag-checkered"></i> Deadline: <?= $h(date('d M Y', $deadlineTs)) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="ao-hero-price">
                <span>Order Value</span>
                <strong>৳<?= number_format($basePrice + $extrasTotal, 0) ?></strong>
                <?php if ($extrasTotal > 0): ?>
                <small>Base ৳<?= number_format($basePrice, 0) ?> + Extras ৳<?= number_format($extrasTotal, 0) ?></small>
                <?php endif; ?>
            </div>
        </div>

        <?php if (! empty($progress['cancelled'])): ?>
        <div class="ao-cancelled"><i class="fas fa-circle-xmark"></i> This order is cancelled.</div>
        <?php else: ?>
        <div class="ao-progress-wrap">
            <div class="ao-progress-head">
                <span>Project Progress</span>
                <strong><?= (int) $progress['percent'] ?>%</strong>
            </div>
            <div class="ao-progress-bar"><div class="ao-progress-fill" style="width: <?= (int) $progress['percent'] ?>%;"></div></div>
            <div class="ao-steps">
                <?php foreach ($progress['steps'] as $step): ?>
                <div class="ao-step is-<?= $h($step['state']) ?>">
                    <span class="ao-step-dot"><?php if ($step['state'] === 'done'): ?><i class="fas fa-check"></i><?php else: ?><i class="fas fa-circle"></i><?php endif; ?></span>
                    <span class="ao-step-label"><?= $h($step['label']) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php $overviewHero = ob_get_clean(); ?>

    <?= view('shared/order_workspace_tabs', [
        'panel'        => 'admin',
        'activeTab'    => $activeTab ?? 'overview',
        'overviewHero' => $overviewHero,
        'order'        => $order,
        'service'    => $service ?? null,
        'customer'   => $customer ?? null,
        'tasks'      => $tasks,
        'extras'     => $extras,
        'invoices'   => $invoices,
        'activities' => $activities,
        'milestones' => $milestones ?? [],
        'notes'      => $notes ?? [],
        'files'      => $files ?? [],
        'feedback'   => $feedback ?? [],
        'timesheets' => $timesheets ?? [],
        'payments'   => $payments ?? [],
        'expenses'          => $expenses ?? [],
        'contracts'         => $contracts ?? [],
        'progress'          => $progress,
    ]) ?>
</div>
