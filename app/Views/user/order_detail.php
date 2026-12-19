<?php
/**
 * User panel - Fiverr-style order workspace (14-tab workspace synced with Admin Service Orders).
 *
 * @var array $user
 * @var array $order
 * @var array|null $service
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

<div class="up-od-topbar">
    <div class="up-od-topbar-left">
        <a href="<?= $h(site_url('user/orders')) ?>" class="up-btn ghost up-od-back">
            <i class="fas fa-arrow-left"></i> Back to My Orders
        </a>
        <a href="?tab=invoices" class="up-btn ghost up-od-back">
            <i class="fas fa-file-invoice"></i> Invoices (<?= count($invoices) ?>)
        </a>
    </div>
    <div class="up-od-topbar-meta">
        <span class="up-od-order-chip">Order #<?= $orderId ?></span>
        <span class="up-badge <?= $h($orderStatusKey) ?>"><i class="fas fa-circle" style="font-size:6px;"></i> <?= $h(order_workspace_status_label($orderStatus)) ?></span>
        <span class="up-badge <?= $h($paymentStatusKey) ?>"><?= $h(order_workspace_status_label($paymentStatus)) ?></span>
    </div>
</div>

<?php if ($message !== ''): ?>
<div class="up-alert success" style="margin-bottom: 16px;"><i class="fas fa-circle-check"></i><span><?= $h($message) ?></span></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
<div class="up-alert error" style="margin-bottom: 16px;"><i class="fas fa-circle-exclamation"></i><span><?= $h($error) ?></span></div>
<?php endif; ?>

<?php ob_start(); ?>
<div class="up-card up-od-hero">
    <div class="up-od-hero-top">
        <div class="up-od-hero-main">
            <div class="up-od-hero-icon"><i class="fas fa-briefcase"></i></div>
            <div>
                <div class="up-od-hero-eyebrow"><?= $h(($order['project_title'] ?? '') !== '' ? $order['project_title'] : 'Project Order') ?></div>
                <h2 class="up-od-hero-title"><?= $h($order['service_name'] ?? 'Service') ?></h2>
                <div class="up-od-hero-tags">
                    <?php if (! empty($order['package_name'])): ?>
                    <span class="up-od-tag"><i class="fas fa-layer-group"></i> <?= $h($order['package_name']) ?></span>
                    <?php endif; ?>
                    <span class="up-od-tag"><i class="far fa-calendar"></i> <?= $h($createdTs ? date('d M Y', $createdTs) : '-') ?></span>
                    <?php if ($deadlineTs): ?>
                    <span class="up-od-tag"><i class="fas fa-flag-checkered"></i> Deadline: <?= $h(date('d M Y', $deadlineTs)) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="up-od-hero-price">
            <span>Order Value</span>
            <strong>৳<?= number_format($basePrice + $extrasTotal, 0) ?></strong>
            <?php if ($extrasTotal > 0): ?>
            <small>Base ৳<?= number_format($basePrice, 0) ?> + Extras ৳<?= number_format($extrasTotal, 0) ?></small>
            <?php endif; ?>
        </div>
    </div>

    <?php if (! empty($progress['cancelled'])): ?>
    <div class="up-od-cancelled"><i class="fas fa-circle-xmark"></i> This order has been cancelled. Contact support if you have any questions.</div>
    <?php else: ?>
    <div class="up-od-progress-wrap">
        <div class="up-od-progress-head">
            <span>Project Progress</span>
            <strong><?= (int) $progress['percent'] ?>%</strong>
        </div>
        <div class="up-od-progress-bar"><div class="up-od-progress-fill" style="width: <?= (int) $progress['percent'] ?>%;"></div></div>
        <div class="up-od-steps">
            <?php foreach ($progress['steps'] as $step): ?>
            <div class="up-od-step is-<?= $h($step['state']) ?>">
                <span class="up-od-step-dot">
                    <?php if ($step['state'] === 'done'): ?><i class="fas fa-check"></i><?php else: ?><i class="fas fa-circle"></i><?php endif; ?>
                </span>
                <span class="up-od-step-label"><?= $h($step['label']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php $overviewHero = ob_get_clean(); ?>

<?= view('shared/order_workspace_tabs', [
    'panel'        => 'user',
    'activeTab'    => $activeTab ?? 'overview',
    'overviewHero' => $overviewHero,
    'order'        => $order,
    'service'    => $service ?? null,
    'customer'   => null,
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
