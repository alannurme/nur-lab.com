<?php
/**
 * Shared Order Workspace tabs (used by both User My Orders and Admin Service Orders).
 *
 * @var string $panel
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
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$panel       = ($panel ?? 'user') === 'admin' ? 'admin' : 'user';
$isAdmin     = $panel === 'admin';

$activeTab = strtolower(trim((string) ($activeTab ?? 'overview')));
$allowedTabs = ['overview', 'tasks-list', 'tasks-kanban', 'milestones', 'gantt', 'notes', 'files', 'comments', 'feedback', 'timesheets', 'invoices', 'payments', 'expenses', 'contracts'];
if (! in_array($activeTab, $allowedTabs, true)) {
    $activeTab = 'overview';
}
$overviewHero = (string) ($overviewHero ?? '');
$orderId     = (int) ($order['id'] ?? 0);
$orderAction = site_url(($isAdmin ? 'admin' : 'user') . '/orders/' . $orderId);
$basePath    = ($isAdmin ? 'admin' : 'user') . '/orders/' . $orderId;

$tasks      = is_array($tasks ?? null) ? $tasks : [];
$extras     = is_array($extras ?? null) ? $extras : [];
$invoices   = is_array($invoices ?? null) ? $invoices : [];
$activities = is_array($activities ?? null) ? $activities : [];
$milestones = is_array($milestones ?? null) ? $milestones : [];
$notes      = is_array($notes ?? null) ? $notes : [];
$files      = is_array($files ?? null) ? $files : [];
$feedback   = is_array($feedback ?? null) ? $feedback : [];
$timesheets = is_array($timesheets ?? null) ? $timesheets : [];
$payments   = is_array($payments ?? null) ? $payments : [];
$expenses          = is_array($expenses ?? null) ? $expenses : [];
$contracts         = is_array($contracts ?? null) ? $contracts : [];
$progress          = is_array($progress ?? null) ? $progress : order_workspace_progress($order, $tasks);

$orderStatus      = (string) ($order['order_status'] ?? 'pending');
$paymentStatus    = (string) ($order['payment_status'] ?? 'unpaid');
$orderStatusKey   = order_workspace_status_badge_class($orderStatus);
$paymentStatusKey = order_workspace_status_badge_class($paymentStatus);

$createdTs  = ! empty($order['created_at']) ? strtotime((string) $order['created_at']) : false;
$updatedTs  = ! empty($order['updated_at']) ? strtotime((string) $order['updated_at']) : false;
$deadlineTs = ! empty($order['project_deadline']) ? strtotime((string) $order['project_deadline']) : false;

$taskTotal = count($tasks);
$taskDone  = 0;
foreach ($tasks as $t) {
    if (order_workspace_status_key((string) ($t['status'] ?? '')) === 'completed') {
        $taskDone++;
    }
}
$taskPercent = $taskTotal > 0 ? (int) round(($taskDone / $taskTotal) * 100) : 0;

$extrasTotal = 0.0;
foreach ($extras as $ex) {
    $exStatus = order_workspace_status_key((string) ($ex['status'] ?? ''));
    if (in_array($exStatus, ['approved', 'completed'], true)) {
        $extrasTotal += (float) ($ex['price'] ?? 0);
    }
}
$basePrice = (float) ($order['package_price'] ?? 0);

$referenceLinks = [];
$rawLinks = trim((string) ($order['reference_links'] ?? ''));
if ($rawLinks !== '') {
    foreach (preg_split('/[\r\n,]+/', $rawLinks) as $line) {
        $line = trim($line);
        if ($line !== '') {
            $referenceLinks[] = $line;
        }
    }
}

$comments = [];
foreach ($activities as $act) {
    if (($act['action'] ?? '') === 'comment') {
        $comments[] = $act;
    }
}

$feedbackCount = count($feedback);
$feedbackSum   = 0;
foreach ($feedback as $fb) {
    $feedbackSum += max(1, min(5, (int) ($fb['rating'] ?? 5)));
}
$feedbackAvg = $feedbackCount > 0 ? round($feedbackSum / $feedbackCount, 1) : 0.0;

$tsTotalHours    = 0.0;
$tsBillableHours = 0.0;
$tsBillableAmt   = 0.0;
foreach ($timesheets as $ts) {
    $hrs = (float) ($ts['hours'] ?? 0);
    $tsTotalHours += $hrs;
    if ((int) ($ts['billable'] ?? 0) === 1) {
        $tsBillableHours += $hrs;
        $tsBillableAmt += $hrs * (float) ($ts['hourly_rate'] ?? 0);
    }
}

$payCompleted = 0.0;
$payPending   = 0.0;
$payRefunded  = 0.0;
foreach ($payments as $pay) {
    $amt  = (float) ($pay['amount'] ?? 0);
    $pSt  = order_workspace_status_key((string) ($pay['status'] ?? 'pending'));
    if ($pSt === 'completed') {
        $payCompleted += $amt;
    } elseif ($pSt === 'refunded') {
        $payRefunded += $amt;
    } else {
        $payPending += $amt;
    }
}

$expensesTotal = 0.0;
foreach ($expenses as $exp) {
    $expensesTotal += (float) ($exp['amount'] ?? 0);
}

$milestoneDone  = 0;
$milestoneTotal = count($milestones);
foreach ($milestones as $ms) {
    if (order_workspace_status_key((string) ($ms['status'] ?? '')) === 'completed') {
        $milestoneDone++;
    }
}

$actorIcon = static function (string $type): string {
    if ($type === 'admin') {
        return 'fa-user-shield';
    }
    if ($type === 'user') {
        return 'fa-user';
    }
    return 'fa-gear';
};
$activityLabel = static function (string $action): string {
    $map = [
        'order_placed'      => 'Order Placed',
        'status_update'     => 'Status Updated',
        'payment_update'    => 'Payment Updated',
        'task_added'        => 'Task Added',
        'task_updated'      => 'Task Updated',
        'task_deleted'      => 'Task Deleted',
        'extra_requested'   => 'Extra Requested',
        'extra_approved'    => 'Extra Approved',
        'extra_rejected'    => 'Extra Rejected',
        'extra_completed'   => 'Extra Completed',
        'extra_updated'     => 'Extra Updated',
        'extra_deleted'     => 'Extra Removed',
        'invoice_created'   => 'Invoice Created',
        'invoice_updated'   => 'Invoice Updated',
        'invoice_deleted'   => 'Invoice Deleted',
        'milestone_added'   => 'Milestone Added',
        'milestone_updated' => 'Milestone Updated',
        'milestone_deleted' => 'Milestone Deleted',
        'note_added'        => 'Note Added',
        'note_updated'      => 'Note Updated',
        'note_deleted'      => 'Note Deleted',
        'file_uploaded'     => 'File Uploaded',
        'file_link_added'   => 'File Link Added',
        'file_deleted'      => 'File Deleted',
        'feedback_added'    => 'Feedback Added',
        'feedback_deleted'  => 'Feedback Deleted',
        'timesheet_added'   => 'Timesheet Added',
        'timesheet_updated' => 'Timesheet Updated',
        'timesheet_deleted' => 'Timesheet Deleted',
        'payment_added'     => 'Payment Added',
        'payment_initiated' => 'Payment Initiated',
        'payment_updated'   => 'Payment Updated',
        'payment_deleted'   => 'Payment Deleted',
        'expense_added'     => 'Expense Added',
        'expense_updated'   => 'Expense Updated',
        'expense_deleted'   => 'Expense Deleted',
        'contract_created'  => 'Contract Created',
        'contract_updated'  => 'Contract Updated',
        'contract_signed'   => 'Contract Signed',
        'contract_deleted'  => 'Contract Deleted',
        'comment'           => 'Update',
    ];
    return $map[$action] ?? ucwords(str_replace('_', ' ', $action));
};

$formatBytes = static function (int $bytes): string {
    if ($bytes <= 0) {
        return '0 B';
    }
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1048576) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return number_format($bytes / 1048576, 2) . ' MB';
};

$fileIcon = static function (string $name): string {
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'psd', 'ai', 'fig'], true)) {
        return 'fa-file-image';
    }
    if (in_array($ext, ['zip', 'rar', '7z'], true)) {
        return 'fa-file-zipper';
    }
    if (in_array($ext, ['xls', 'xlsx', 'csv'], true)) {
        return 'fa-file-excel';
    }
    if (in_array($ext, ['doc', 'docx', 'txt', 'rtf'], true)) {
        return 'fa-file-word';
    }
    if (in_array($ext, ['ppt', 'pptx'], true)) {
        return 'fa-file-powerpoint';
    }
    if (in_array($ext, ['mp3', 'wav'], true)) {
        return 'fa-file-audio';
    }
    if (in_array($ext, ['mp4', 'mov'], true)) {
        return 'fa-file-video';
    }
    if ($ext === 'pdf') {
        return 'fa-file-pdf';
    }
    return 'fa-file';
};

$tabs = [
    'overview'      => ['label' => 'Overview', 'icon' => 'fa-house'],
    'tasks-list'    => ['label' => 'Tasks List', 'icon' => 'fa-list-check', 'count' => $taskTotal],
    'tasks-kanban'  => ['label' => 'Tasks Kanban', 'icon' => 'fa-table-columns', 'count' => $taskTotal],
    'milestones'    => ['label' => 'Milestones', 'icon' => 'fa-flag-checkered', 'count' => $milestoneTotal],
    'gantt'         => ['label' => 'Gantt', 'icon' => 'fa-chart-gantt', 'count' => $taskTotal + $milestoneTotal],
    'notes'         => ['label' => 'Notes', 'icon' => 'fa-note-sticky', 'count' => count($notes)],
    'files'         => ['label' => 'Files', 'icon' => 'fa-paperclip', 'count' => count($files)],
    'comments'      => ['label' => 'Comments', 'icon' => 'fa-comments', 'count' => count($comments)],
    'feedback'      => ['label' => 'Customer feedback', 'icon' => 'fa-star', 'count' => $feedbackCount],
    'timesheets'    => ['label' => 'Timesheets', 'icon' => 'fa-clock', 'count' => count($timesheets)],
    'invoices'      => ['label' => 'Invoices', 'icon' => 'fa-file-invoice', 'count' => count($invoices)],
    'payments'      => ['label' => 'Payments', 'icon' => 'fa-credit-card', 'count' => count($payments)],
    'expenses'      => ['label' => 'Expenses', 'icon' => 'fa-receipt', 'count' => count($expenses)],
    'contracts'     => ['label' => 'Contracts', 'icon' => 'fa-file-signature', 'count' => count($contracts)],
];

/* Kanban buckets */
$kanbanCols = ['pending' => [], 'in_progress' => [], 'completed' => []];
foreach ($tasks as $t) {
    $k = order_workspace_status_key((string) ($t['status'] ?? 'pending'));
    if (! isset($kanbanCols[$k])) {
        $k = 'pending';
    }
    $kanbanCols[$k][] = $t;
}

/* Gantt items */
$orderStartTs = $createdTs ?: strtotime(date('Y-m-d'));
$ganttItems   = [];
$minTs        = $orderStartTs;
$maxTs        = $deadlineTs ?: $orderStartTs;

foreach ($tasks as $t) {
    $start = ! empty($t['created_at']) ? strtotime((string) $t['created_at']) : $orderStartTs;
    if ($start < $orderStartTs) {
        $start = $orderStartTs;
    }
    $end = ! empty($t['due_date']) ? strtotime((string) $t['due_date']) : ($start + 3 * 86400);
    if ($end <= $start) {
        $end = $start + 86400;
    }
    $ganttItems[] = [
        'type'   => 'task',
        'label'  => (string) ($t['title'] ?? 'Task'),
        'start'  => $start,
        'end'    => $end,
        'status' => order_workspace_status_key((string) ($t['status'] ?? 'pending')),
    ];
    $minTs = min($minTs, $start);
    $maxTs = max($maxTs, $end);
}

foreach ($milestones as $m) {
    $start = ! empty($m['created_at']) ? strtotime((string) $m['created_at']) : $orderStartTs;
    if ($start < $orderStartTs) {
        $start = $orderStartTs;
    }
    $end = ! empty($m['due_date']) ? strtotime((string) $m['due_date']) : ($start + 7 * 86400);
    if ($end <= $start) {
        $end = $start + 86400;
    }
    $ganttItems[] = [
        'type'   => 'milestone',
        'label'  => (string) ($m['title'] ?? 'Milestone'),
        'start'  => $start,
        'end'    => $end,
        'status' => order_workspace_status_key((string) ($m['status'] ?? 'pending')),
    ];
    $minTs = min($minTs, $start);
    $maxTs = max($maxTs, $end);
}

$orderEndTs = $deadlineTs ?: max($maxTs, $orderStartTs + 14 * 86400);
if ($orderEndTs <= $orderStartTs) {
    $orderEndTs = $orderStartTs + 14 * 86400;
}
$maxTs = max($maxTs, $orderEndTs);
array_unshift($ganttItems, [
    'type'   => 'order',
    'label'  => (string) (($order['project_title'] ?? '') !== '' ? $order['project_title'] : ($order['service_name'] ?? 'Order')),
    'start'  => $orderStartTs,
    'end'    => $orderEndTs,
    'status' => $orderStatusKey,
]);
$ganttSpan = max(86400, $maxTs - $minTs);
$ganttTicks = [];
$tickCount = 6;
for ($i = 0; $i < $tickCount; $i++) {
    $ts = $minTs + (int) round($ganttSpan * $i / ($tickCount - 1));
    $ganttTicks[] = date('d M', $ts);
}
?>
<?php $owCssVer = @filemtime(FCPATH . 'assets/css/order-workspace.css') ?: time(); ?>
<link rel="stylesheet" href="<?= asset_url('assets/css/order-workspace.css') ?>?v=<?= $owCssVer ?>">

<div class="ow-workspace <?= $isAdmin ? 'ow-admin' : '' ?>" id="owWorkspace" data-panel="<?= $h($panel) ?>">

    <!-- Tab bar (top, sticky; each tab is its own page via ?tab=) -->
    <div class="ow-tabbar-wrap">
        <button type="button" class="ow-tab-nav" id="owTabPrev" aria-label="Scroll tabs left" title="Scroll Left">
            <i class="fas fa-chevron-left"></i>
        </button>
        <nav class="ow-tabbar" id="owTabBar" aria-label="Order workspace sections">
            <?php foreach ($tabs as $key => $tab): ?>
            <a class="ow-tab <?= $key === $activeTab ? 'is-active' : '' ?>" href="<?= $h(site_url($basePath) . '?tab=' . $key) ?>"><?= $h($tab['label']) ?><?php if (isset($tab['count'])): ?><span class="ow-tab-count"><?= (int) $tab['count'] ?></span><?php endif; ?></a>
            <?php endforeach; ?>
        </nav>
        <button type="button" class="ow-tab-nav" id="owTabNext" aria-label="Scroll tabs right" title="Scroll Right">
            <i class="fas fa-chevron-right"></i>
        </button>
    </div>

    <!-- ================= OVERVIEW ================= -->
    <?php if ($activeTab === 'overview'): ?>
    <div class="ow-panel is-active" id="tab-overview" data-ow-panel="overview">
        <?= $overviewHero ?? '' ?>
        <div class="ow-grid">
            <div class="ow-main-col">

                <!-- Project Details -->
                <div class="ow-card">
                    <div class="ow-card-head">
                        <h2><i class="fas fa-clipboard-list" style="color:#38bdf8;"></i> Project Details</h2>
                    </div>
                    <div class="ow-detail-grid">
                        <div class="ow-detail-item"><span>Project Title</span><strong><?= $h(($order['project_title'] ?? '') !== '' ? $order['project_title'] : '—') ?></strong></div>
                        <div class="ow-detail-item"><span>Service</span><strong><?= $h($order['service_name'] ?? '—') ?></strong></div>
                        <div class="ow-detail-item"><span>Package</span><strong><?= $h(($order['package_name'] ?? '') !== '' ? $order['package_name'] : '—') ?></strong></div>
                        <div class="ow-detail-item"><span>Package Price</span><strong>৳<?= number_format($basePrice, 0) ?></strong></div>
                        <div class="ow-detail-item"><span>Order Date</span><strong><?= $h($createdTs ? date('d M Y, h:i A', $createdTs) : '—') ?></strong></div>
                        <div class="ow-detail-item"><span>Expected Deadline</span><strong><?= $h($deadlineTs ? date('d M Y', $deadlineTs) : 'Not specified') ?></strong></div>
                        <div class="ow-detail-item"><span>Payment Method</span><strong><?= $h(($order['payment_method'] ?? '') !== '' ? $order['payment_method'] : '—') ?></strong></div>
                        <div class="ow-detail-item"><span>Transaction ID</span><strong><?= $h(($order['transaction_id'] ?? '') !== '' ? $order['transaction_id'] : '—') ?></strong></div>
                        <div class="ow-detail-item"><span>Customer</span><strong><?= $h($order['customer_name'] ?? '—') ?></strong></div>
                        <div class="ow-detail-item"><span>Email</span><strong><?= $h($order['customer_email'] ?? '—') ?></strong></div>
                        <div class="ow-detail-item"><span>Phone</span><strong><?= $h(($order['customer_phone'] ?? '') !== '' ? $order['customer_phone'] : '—') ?></strong></div>
                        <div class="ow-detail-item"><span>Billing / Shipping Address</span><strong><?= $h(($order['customer_address'] ?? '') !== '' ? $order['customer_address'] : '—') ?></strong></div>
                    </div>

                    <div class="ow-block">
                        <h3><i class="fas fa-file-lines"></i> Project Requirements / Brief</h3>
                        <?php if (trim((string) ($order['order_details'] ?? '')) !== ''): ?>
                        <div class="ow-brief"><?= nl2br($h($order['order_details'])) ?></div>
                        <?php else: ?>
                        <p class="ow-muted">No project brief was provided with this order.</p>
                        <?php endif; ?>
                    </div>

                    <?php if ($referenceLinks !== []): ?>
                    <div class="ow-block">
                        <h3><i class="fas fa-link"></i> Reference Links</h3>
                        <ul class="ow-links">
                            <?php foreach ($referenceLinks as $link): ?>
                            <?php $href = preg_match('~^https?://~i', $link) ? $link : 'https://' . $link; ?>
                            <li><a href="<?= $h($href) ?>" target="_blank" rel="noopener"><i class="fas fa-arrow-up-right-from-square"></i> <?= $h($link) ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php endif; ?>

                    <?php if (is_array($service) && (! empty($service['category']) || ! empty($service['description']))): ?>
                    <div class="ow-block">
                        <h3><i class="fas fa-circle-info"></i> About This Service</h3>
                        <?php if (! empty($service['category'])): ?>
                        <span class="ow-badge confirmed" style="margin-bottom:8px;"><?= $h($service['category']) ?></span>
                        <?php endif; ?>
                        <?php if (! empty($service['description'])): ?>
                        <p class="ow-muted" style="margin-top:8px;"><?= nl2br($h(mb_strimwidth((string) $service['description'], 0, 600, '...'))) ?></p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($isAdmin && (is_array($customer) || is_array($service))): ?>
                    <div class="ow-block">
                        <h3><i class="fas fa-link"></i> Linked Records</h3>
                        <div class="ow-detail-grid" style="grid-template-columns:1fr;">
                            <?php if (is_array($customer)): ?>
                            <div class="ow-detail-item"><span>Customer Account</span><strong>#<?= (int) $customer['id'] ?> — <?= $h(($customer['full_name'] ?? '') !== '' ? $customer['full_name'] : ($customer['username'] ?? 'User')) ?> (<?= $h($customer['email'] ?? '') ?>)</strong></div>
                            <?php endif; ?>
                            <?php if (is_array($service)): ?>
                            <div class="ow-detail-item"><span>Service</span><strong>#<?= (int) $service['id'] ?> — <?= $h($service['title'] ?? '') ?><?= ! empty($service['category']) ? ' • ' . $h($service['category']) : '' ?></strong></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if ($isAdmin): ?>
                <!-- Workflow Controller -->
                <div class="ow-card">
                    <div class="ow-card-head">
                        <h2><i class="fas fa-sliders" style="color:#818cf8;"></i> Workflow Controller</h2>
                    </div>
                    <div class="ow-workflow-grid">
                        <form method="POST" action="<?= $h($orderAction) ?>" class="ow-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="return_tab" value="overview">
                            <div class="ow-field">
                                <label>Order Progress</label>
                                <select name="order_status">
                                    <?php foreach (order_workspace_order_statuses() as $sk => $sl): ?>
                                    <option value="<?= $h($sk) ?>" <?= order_workspace_status_key($orderStatus) === $sk ? 'selected' : '' ?>><?= $h($sl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="ow-field">
                                <input type="text" name="status_note" placeholder="Optional note for the customer...">
                            </div>
                            <div class="ow-form-actions">
                                <button type="submit" class="ow-btn primary"><i class="fas fa-floppy-disk"></i> Update Status</button>
                            </div>
                        </form>

                        <form method="POST" action="<?= $h($orderAction) ?>" class="ow-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update_payment">
                            <input type="hidden" name="return_tab" value="overview">
                            <div class="ow-field">
                                <label>Payment State</label>
                                <select name="payment_status">
                                    <?php foreach (order_workspace_payment_statuses() as $pk => $pl): ?>
                                    <option value="<?= $h($pk) ?>" <?= order_workspace_status_key($paymentStatus) === $pk ? 'selected' : '' ?>><?= $h($pl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="ow-field">
                                <input type="text" name="transaction_id" value="<?= $h($order['transaction_id'] ?? '') ?>" placeholder="Transaction ID">
                            </div>
                            <div class="ow-form-actions">
                                <button type="submit" class="ow-btn success"><i class="fas fa-floppy-disk"></i> Save Payment</button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Extras -->
                <div class="ow-card" id="extras">
                    <div class="ow-card-head">
                        <h2><i class="fas fa-circle-plus" style="color:#fbbf24;"></i> Extra Requests <span class="ow-count"><?= count($extras) ?></span></h2>
                    </div>

                    <details class="ow-add" <?= $extras === [] ? 'open' : '' ?>>
                        <summary><i class="fas fa-plus"></i> <?= $isAdmin ? 'Add an extra offer' : 'Request an extra' ?></summary>
                        <div class="ow-add-body">
                            <form method="POST" action="<?= $h($orderAction) ?>" class="ow-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="add_extra">
                                <input type="hidden" name="return_tab" value="overview">
                                <div class="ow-form-row">
                                    <div class="ow-field">
                                        <label>Extra Title <span style="color:#f87171;">*</span></label>
                                        <input type="text" name="title" placeholder="e.g. Extra landing page" required>
                                    </div>
                                    <div class="ow-field">
                                        <label><?= $isAdmin ? 'Price (৳)' : 'Your Proposed Budget (৳)' ?></label>
                                        <input type="number" name="price" min="0" step="1" placeholder="Optional">
                                    </div>
                                </div>
                                <div class="ow-field">
                                    <label>Details</label>
                                    <textarea name="description" rows="2" placeholder="Describe the extra work..."></textarea>
                                </div>
                                <div class="ow-form-actions">
                                    <button type="submit" class="ow-btn"><i class="fas fa-paper-plane"></i> <?= $isAdmin ? 'Add Extra' : 'Submit Extra Request' ?></button>
                                </div>
                            </form>
                        </div>
                    </details>

                    <?php if ($extras === []): ?>
                    <div class="ow-empty">
                        <i class="fas fa-circle-plus"></i>
                        <strong>No extra requests</strong>
                        <span><?= $isAdmin ? 'Customer extra requests will appear here for review and approval.' : 'Need something beyond your package? Request an extra and our team will review it.' ?></span>
                    </div>
                    <?php else: ?>
                    <div class="ow-extra-list">
                        <?php foreach ($extras as $ex):
                            $exId     = (int) $ex['id'];
                            $exStatus = order_workspace_status_key((string) ($ex['status'] ?? 'pending'));
                            $exKey    = order_workspace_status_badge_class($exStatus);
                            $exPrice  = (float) ($ex['price'] ?? 0);
                            $exTs     = ! empty($ex['created_at']) ? strtotime((string) $ex['created_at']) : false;
                            $canDelete = $isAdmin || in_array($exStatus, ['pending', 'rejected'], true);
                        ?>
                        <div class="ow-extra">
                            <div class="ow-extra-head">
                                <div>
                                    <strong><?= $h($ex['title'] ?? 'Extra Request') ?></strong>
                                    <div class="ow-extra-meta">
                                        <span><i class="far fa-clock"></i> <?= $h($exTs ? date('d M Y, h:i A', $exTs) : '-') ?></span>
                                        <?php if ($exPrice > 0): ?><span><i class="fas fa-tag"></i> ৳<?= number_format($exPrice, 0) ?></span><?php endif; ?>
                                    </div>
                                </div>
                                <span class="ow-badge <?= $h($exKey) ?>"><?= $h(order_workspace_status_label($exStatus)) ?></span>
                            </div>
                            <?php if (! empty($ex['description'])): ?>
                            <p class="ow-extra-desc"><?= nl2br($h($ex['description'])) ?></p>
                            <?php endif; ?>
                            <?php if (! empty($ex['admin_note'])): ?>
                            <div class="ow-admin-note"><i class="fas fa-user-shield"></i> <strong>Admin note:</strong> <?= nl2br($h($ex['admin_note'])) ?></div>
                            <?php endif; ?>

                            <?php if ($isAdmin): ?>
                            <details class="ow-extra-review" <?= $exStatus === 'pending' ? 'open' : '' ?>>
                                <summary><i class="fas fa-gavel"></i> Review / Update Request</summary>
                                <form method="POST" action="<?= $h($orderAction) ?>" class="ow-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update_extra">
                                    <input type="hidden" name="return_tab" value="overview">
                                    <input type="hidden" name="extra_id" value="<?= $exId ?>">
                                    <div class="ow-form-row">
                                        <div class="ow-field">
                                            <label>Status</label>
                                            <select name="status">
                                                <?php foreach (order_workspace_extra_statuses() as $sk => $sl): ?>
                                                <option value="<?= $h($sk) ?>" <?= $exStatus === $sk ? 'selected' : '' ?>><?= $h($sl) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="ow-field">
                                            <label>Final Price (৳)</label>
                                            <input type="number" name="price" min="0" step="1" value="<?= $h(number_format($exPrice, 0, '.', '')) ?>">
                                        </div>
                                    </div>
                                    <div class="ow-field">
                                        <label>Admin Note (visible to customer)</label>
                                        <textarea name="admin_note" rows="2" placeholder="Explain the price or reason..."><?= $h($ex['admin_note'] ?? '') ?></textarea>
                                    </div>
                                    <div class="ow-form-actions">
                                        <button type="submit" class="ow-btn"><i class="fas fa-floppy-disk"></i> Save Review</button>
                                    </div>
                                </form>
                            </details>
                            <?php endif; ?>

                            <?php if ($canDelete): ?>
                            <div class="ow-row-actions" style="border-top:none;padding-top:4px;margin-top:8px;">
                                <form method="POST" action="<?= $h($orderAction) ?>" onsubmit="return confirm('Delete this extra request?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_extra">
                                    <input type="hidden" name="return_tab" value="overview">
                                    <input type="hidden" name="extra_id" value="<?= $exId ?>">
                                    <button type="submit" class="ow-link-danger"><i class="fas fa-trash"></i> <?= $isAdmin ? 'Delete Extra' : 'Remove Request' ?></button>
                                </form>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

            </div>

            <aside class="ow-side-col">
                <!-- Order Summary -->
                <div class="ow-card">
                    <div class="ow-card-head">
                        <h2><i class="fas fa-wallet" style="color:#f87171;"></i> Order Summary</h2>
                    </div>
                    <div class="ow-summary">
                        <div><span>Package (<?= $h(($order['package_name'] ?? '') !== '' ? $order['package_name'] : 'Custom') ?>)</span><strong>৳<?= number_format($basePrice, 0) ?></strong></div>
                        <div><span>Approved Extras</span><strong>৳<?= number_format($extrasTotal, 0) ?></strong></div>
                        <div class="ow-summary-total"><span>Total</span><strong>৳<?= number_format($basePrice + $extrasTotal, 0) ?></strong></div>
                    </div>
                    <div class="ow-summary-meta">
                        <div><span>Payment Status</span><span class="ow-badge <?= $h($paymentStatusKey) ?>"><?= $h(order_workspace_status_label($paymentStatus)) ?></span></div>
                        <div><span>Payment Method</span><strong><?= $h(($order['payment_method'] ?? '') !== '' ? $order['payment_method'] : '—') ?></strong></div>
                        <div><span>Transaction ID</span><strong><?= $h(($order['transaction_id'] ?? '') !== '' ? $order['transaction_id'] : '—') ?></strong></div>
                        <?php if ($updatedTs): ?>
                        <div><span>Last Updated</span><strong><?= $h(date('d M Y, h:i A', $updatedTs)) ?></strong></div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Work Updates -->
                <div class="ow-card" id="activity">
                    <div class="ow-card-head">
                        <h2><i class="fas fa-clock-rotate-left" style="color:#a78bfa;"></i> Work Updates</h2>
                    </div>
                    <form method="POST" action="<?= $h($orderAction) ?>" class="ow-comment-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_comment">
                        <input type="hidden" name="return_tab" value="overview">
                        <textarea name="message" rows="3" placeholder="<?= $isAdmin ? 'Share progress, ask for feedback or send instructions...' : 'Share instructions, feedback or ask a question...' ?>" required></textarea>
                        <button type="submit" class="ow-btn" style="width:100%;"><i class="fas fa-paper-plane"></i> Post Update</button>
                    </form>
                    <?php if ($activities === []): ?>
                    <div class="ow-empty" style="padding:22px 10px;">
                        <i class="fas fa-clock-rotate-left"></i>
                        <span>No activity yet.</span>
                    </div>
                    <?php else: ?>
                    <div class="ow-timeline">
                        <?php foreach ($activities as $act):
                            $actType = (string) ($act['actor_type'] ?? 'system');
                            $actTs   = ! empty($act['created_at']) ? strtotime((string) $act['created_at']) : false;
                        ?>
                        <div class="ow-activity is-<?= $h($actType) ?>">
                            <div class="ow-activity-icon"><i class="fas <?= $actorIcon($actType) ?>"></i></div>
                            <div class="ow-activity-body">
                                <div class="ow-activity-head">
                                    <span class="ow-activity-actor"><?= $h(($act['actor_name'] ?? '') !== '' ? $act['actor_name'] : ucfirst($actType)) ?></span>
                                    <span class="ow-activity-action"><?= $h($activityLabel((string) ($act['action'] ?? ''))) ?></span>
                                </div>
                                <?php if (! empty($act['message'])): ?>
                                <p><?= nl2br($h($act['message'])) ?></p>
                                <?php endif; ?>
                                <time><?= $h($actTs ? date('d M Y, h:i A', $actTs) : '') ?></time>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </aside>
        </div>
    </div>
    <?php endif; ?>

    <!-- ================= TASKS LIST ================= -->
    <?php if ($activeTab === 'tasks-list'): ?>
    <div class="ow-panel is-active" id="tab-tasks-list" data-ow-panel="tasks-list">
        <div class="ow-card" id="tasks">
            <div class="ow-card-head">
                <h2><i class="fas fa-list-check" style="color:#4ade80;"></i> Tasks List <span class="ow-count"><?= $taskTotal ?></span></h2>
                <span class="ow-head-note"><?= $taskDone ?> of <?= $taskTotal ?> completed</span>
            </div>

            <div class="ow-task-progress">
                <div class="ow-progress-bar"><div class="ow-progress-fill green" style="width: <?= $taskPercent ?>%;"></div></div>
                <span><?= $taskPercent ?>%</span>
            </div>

            <details class="ow-add" <?= $taskTotal === 0 ? 'open' : '' ?>>
                <summary><i class="fas fa-plus"></i> <?= $isAdmin ? 'Add a task for this order' : 'Add a new task' ?></summary>
                <div class="ow-add-body">
                    <form method="POST" action="<?= $h($orderAction) ?>" class="ow-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_task">
                        <input type="hidden" name="return_tab" value="tasks-list">
                        <div class="ow-form-row <?= $isAdmin ? 'three' : '' ?>">
                            <div class="ow-field">
                                <label>Task Title <span style="color:#f87171;">*</span></label>
                                <input type="text" name="title" placeholder="e.g. Design homepage hero section" required>
                            </div>
                            <div class="ow-field">
                                <label>Due Date</label>
                                <input type="date" name="due_date">
                            </div>
                            <?php if ($isAdmin): ?>
                            <div class="ow-field">
                                <label>Status</label>
                                <select name="status">
                                    <?php foreach (order_workspace_task_statuses() as $sk => $sl): ?>
                                    <option value="<?= $h($sk) ?>"><?= $h($sl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="ow-field">
                            <label>Details</label>
                            <textarea name="description" rows="2" placeholder="Task notes or instructions..."></textarea>
                        </div>
                        <div class="ow-form-actions">
                            <button type="submit" class="ow-btn"><i class="fas fa-plus"></i> Add Task</button>
                        </div>
                    </form>
                </div>
            </details>

            <?php if ($tasks === []): ?>
            <div class="ow-empty">
                <i class="fas fa-list-check"></i>
                <strong>No tasks yet</strong>
                <span><?= $isAdmin ? 'Add tasks so the customer can track progress in their My Orders workspace.' : 'Break your project into tasks so you and our team can track progress together.' ?></span>
            </div>
            <?php else: ?>
            <div class="ow-task-list">
                <?php foreach ($tasks as $task):
                    $taskId     = (int) $task['id'];
                    $taskStatus = order_workspace_status_key((string) ($task['status'] ?? 'pending'));
                    $taskKey    = order_workspace_status_badge_class($taskStatus);
                    $taskDueTs  = ! empty($task['due_date']) ? strtotime((string) $task['due_date']) : false;
                    $isDone     = $taskStatus === 'completed';
                    $byAdmin    = ($task['created_by'] ?? 'user') === 'admin';
                ?>
                <div class="ow-task <?= $isDone ? 'is-done' : '' ?>">
                    <form method="POST" action="<?= $h($orderAction) ?>" class="ow-task-toggle-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle_task">
                        <input type="hidden" name="return_tab" value="tasks-list">
                        <input type="hidden" name="task_id" value="<?= $taskId ?>">
                        <input type="hidden" name="status" value="<?= $isDone ? 'pending' : 'completed' ?>">
                        <button type="submit" class="ow-check <?= $isDone ? 'checked' : '' ?>" title="<?= $isDone ? 'Mark as pending' : 'Mark as completed' ?>">
                            <i class="fas fa-check"></i>
                        </button>
                    </form>
                    <div class="ow-task-body">
                        <div class="ow-task-head">
                            <strong class="ow-task-title"><?= $h($task['title'] ?? 'Task') ?></strong>
                            <span class="ow-badge <?= $h($taskKey) ?>"><?= $h(order_workspace_status_label($taskStatus)) ?></span>
                        </div>
                        <?php if (! empty($task['description'])): ?>
                        <p class="ow-task-desc"><?= nl2br($h($task['description'])) ?></p>
                        <?php endif; ?>
                        <div class="ow-task-meta">
                            <span><i class="fas <?= $byAdmin ? 'fa-user-shield' : 'fa-user' ?>"></i> Added by <?= $byAdmin ? 'Admin' : ($isAdmin ? 'Customer' : 'You') ?></span>
                            <?php if ($taskDueTs): ?>
                            <span><i class="far fa-calendar"></i> Due <?= $h(date('d M Y', $taskDueTs)) ?></span>
                            <?php endif; ?>
                            <?php if (! empty($task['updated_at'])): ?>
                            <span><i class="far fa-clock"></i> Updated <?= $h(date('d M Y, h:i A', strtotime((string) $task['updated_at']))) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="ow-task-actions">
                            <details class="ow-task-edit">
                                <summary><i class="fas fa-pen"></i> Edit</summary>
                                <form method="POST" action="<?= $h($orderAction) ?>" class="ow-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update_task">
                                    <input type="hidden" name="return_tab" value="tasks-list">
                                    <input type="hidden" name="task_id" value="<?= $taskId ?>">
                                    <div class="ow-form-row">
                                        <div class="ow-field">
                                            <label>Title</label>
                                            <input type="text" name="title" value="<?= $h($task['title'] ?? '') ?>" required>
                                        </div>
                                        <div class="ow-field">
                                            <label>Due Date</label>
                                            <input type="date" name="due_date" value="<?= $h($task['due_date'] ?? '') ?>">
                                        </div>
                                    </div>
                                    <div class="ow-form-row">
                                        <div class="ow-field">
                                            <label>Status</label>
                                            <select name="status">
                                                <?php foreach (order_workspace_task_statuses() as $sk => $sl): ?>
                                                <option value="<?= $h($sk) ?>" <?= $taskStatus === $sk ? 'selected' : '' ?>><?= $h($sl) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="ow-field">
                                            <label>Description</label>
                                            <input type="text" name="description" value="<?= $h($task['description'] ?? '') ?>" placeholder="Task details">
                                        </div>
                                    </div>
                                    <div class="ow-form-actions">
                                        <button type="submit" class="ow-btn sm"><i class="fas fa-floppy-disk"></i> Save Changes</button>
                                    </div>
                                </form>
                            </details>
                            <form method="POST" action="<?= $h($orderAction) ?>" onsubmit="return confirm('Delete this task?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_task">
                                <input type="hidden" name="return_tab" value="tasks-list">
                                <input type="hidden" name="task_id" value="<?= $taskId ?>">
                                <button type="submit" class="ow-link-danger"><i class="fas fa-trash"></i> Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ================= TASKS KANBAN ================= -->
    <?php if ($activeTab === 'tasks-kanban'): ?>
    <div class="ow-panel is-active" id="tab-tasks-kanban" data-ow-panel="tasks-kanban">
        <div class="ow-card">
            <div class="ow-card-head">
                <h2><i class="fas fa-table-columns" style="color:#38bdf8;"></i> Tasks Kanban</h2>
                <div class="ow-form-actions">
                    <span class="ow-head-note">Drag cards between columns or use the move buttons</span>
                    <a href="<?= $h(site_url($basePath) . '?tab=tasks-list') ?>" class="ow-btn ghost sm"><i class="fas fa-plus"></i> Add Task</a>
                </div>
            </div>
            <div class="ow-kanban">
                <?php
                $kanbanMeta = [
                    'pending'     => ['label' => 'Pending', 'icon' => 'fa-hourglass-half'],
                    'in_progress' => ['label' => 'In Progress', 'icon' => 'fa-spinner'],
                    'completed'   => ['label' => 'Completed', 'icon' => 'fa-circle-check'],
                ];
                foreach ($kanbanMeta as $colKey => $colMeta):
                    $colTasks = $kanbanCols[$colKey] ?? [];
                ?>
                <div class="ow-kanban-col" data-status="<?= $h($colKey) ?>">
                    <div class="ow-kanban-col-head">
                        <span class="ow-kanban-col-title"><span class="ow-kanban-dot"></span> <?= $h($colMeta['label']) ?></span>
                        <span class="ow-count"><?= count($colTasks) ?></span>
                    </div>
                    <div class="ow-kanban-cards">
                        <?php if ($colTasks === []): ?>
                        <div class="ow-kanban-empty">No tasks in this column</div>
                        <?php else: ?>
                            <?php foreach ($colTasks as $task):
                                $taskId    = (int) $task['id'];
                                $taskDueTs = ! empty($task['due_date']) ? strtotime((string) $task['due_date']) : false;
                            ?>
                            <div class="ow-kanban-card" draggable="true" data-task-id="<?= $taskId ?>">
                                <div class="ow-kanban-card-title"><?= $h($task['title'] ?? 'Task') ?></div>
                                <?php if (! empty($task['description'])): ?>
                                <p class="ow-kanban-card-desc"><?= $h($task['description']) ?></p>
                                <?php endif; ?>
                                <div class="ow-kanban-card-meta">
                                    <span><i class="far fa-calendar"></i> <?= $h($taskDueTs ? date('d M Y', $taskDueTs) : 'No due date') ?></span>
                                </div>
                                <div class="ow-kanban-move">
                                    <?php if ($colKey !== 'pending'): ?>
                                    <form method="POST" action="<?= $h($orderAction) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_task">
                                        <input type="hidden" name="return_tab" value="tasks-kanban">
                                        <input type="hidden" name="task_id" value="<?= $taskId ?>">
                                        <input type="hidden" name="status" value="pending">
                                        <button type="submit"><i class="fas fa-arrow-left"></i> Pending</button>
                                    </form>
                                    <?php endif; ?>
                                    <?php if ($colKey !== 'in_progress'): ?>
                                    <form method="POST" action="<?= $h($orderAction) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_task">
                                        <input type="hidden" name="return_tab" value="tasks-kanban">
                                        <input type="hidden" name="task_id" value="<?= $taskId ?>">
                                        <input type="hidden" name="status" value="in_progress">
                                        <button type="submit"><i class="fas fa-spinner"></i> In Progress</button>
                                    </form>
                                    <?php endif; ?>
                                    <?php if ($colKey !== 'completed'): ?>
                                    <form method="POST" action="<?= $h($orderAction) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_task">
                                        <input type="hidden" name="return_tab" value="tasks-kanban">
                                        <input type="hidden" name="task_id" value="<?= $taskId ?>">
                                        <input type="hidden" name="status" value="completed">
                                        <button type="submit"><i class="fas fa-check"></i> Completed</button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <form id="owKanbanMoveForm" method="POST" action="<?= $h($orderAction) ?>" style="display:none;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle_task">
                <input type="hidden" name="return_tab" value="tasks-kanban">
                <input type="hidden" name="task_id" value="">
                <input type="hidden" name="status" value="">
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- ================= MILESTONES ================= -->
    <?php if ($activeTab === 'milestones'): ?>
    <div class="ow-panel is-active" id="tab-milestones" data-ow-panel="milestones">
        <div class="ow-card">
            <div class="ow-card-head">
                <h2><i class="fas fa-flag-checkered" style="color:#fbbf24;"></i> Milestones <span class="ow-count"><?= $milestoneTotal ?></span></h2>
                <span class="ow-head-note"><?= $milestoneDone ?> of <?= $milestoneTotal ?> completed</span>
            </div>

            <details class="ow-add" <?= $milestoneTotal === 0 ? 'open' : '' ?>>
                <summary><i class="fas fa-plus"></i> Add a milestone</summary>
                <div class="ow-add-body">
                    <form method="POST" action="<?= $h($orderAction) ?>" class="ow-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_milestone">
                        <input type="hidden" name="return_tab" value="milestones">
                        <div class="ow-form-row <?= $isAdmin ? 'three' : '' ?>">
                            <div class="ow-field">
                                <label>Milestone Title <span style="color:#f87171;">*</span></label>
                                <input type="text" name="title" placeholder="e.g. Design phase delivery" required>
                            </div>
                            <div class="ow-field">
                                <label>Due Date</label>
                                <input type="date" name="due_date">
                            </div>
                            <?php if ($isAdmin): ?>
                            <div class="ow-field">
                                <label>Status</label>
                                <select name="status">
                                    <?php foreach (order_workspace_milestone_statuses() as $sk => $sl): ?>
                                    <option value="<?= $h($sk) ?>"><?= $h($sl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="ow-field">
                            <label>Description</label>
                            <textarea name="description" rows="2" placeholder="What will be delivered at this milestone?"></textarea>
                        </div>
                        <div class="ow-form-actions">
                            <button type="submit" class="ow-btn"><i class="fas fa-plus"></i> Add Milestone</button>
                        </div>
                    </form>
                </div>
            </details>

            <?php if ($milestones === []): ?>
            <div class="ow-empty">
                <i class="fas fa-flag-checkered"></i>
                <strong>No milestones yet</strong>
                <span>Break the project into major milestones and track their due dates on the Gantt timeline.</span>
            </div>
            <?php else: ?>
            <div class="ow-milestone-list">
                <?php foreach ($milestones as $ms):
                    $msId     = (int) $ms['id'];
                    $msStatus = order_workspace_status_key((string) ($ms['status'] ?? 'pending'));
                    $msKey    = order_workspace_status_badge_class($msStatus);
                    $msDueTs  = ! empty($ms['due_date']) ? strtotime((string) $ms['due_date']) : false;
                ?>
                <div class="ow-milestone is-<?= $h($msStatus) ?>">
                    <div class="ow-milestone-icon"><i class="fas fa-flag-checkered"></i></div>
                    <div class="ow-milestone-body">
                        <div class="ow-milestone-head">
                            <strong><?= $h($ms['title'] ?? 'Milestone') ?></strong>
                            <span class="ow-badge <?= $h($msKey) ?>"><?= $h(order_workspace_status_label($msStatus)) ?></span>
                        </div>
                        <?php if (! empty($ms['description'])): ?>
                        <p class="ow-milestone-desc"><?= nl2br($h($ms['description'])) ?></p>
                        <?php endif; ?>
                        <div class="ow-milestone-meta">
                            <?php if ($msDueTs): ?><span><i class="far fa-calendar"></i> Due <?= $h(date('d M Y', $msDueTs)) ?></span><?php endif; ?>
                            <?php if (! empty($ms['created_at'])): ?><span><i class="far fa-clock"></i> Added <?= $h(date('d M Y', strtotime((string) $ms['created_at']))) ?></span><?php endif; ?>
                        </div>
                        <div class="ow-milestone-actions">
                            <form method="POST" action="<?= $h($orderAction) ?>" class="ow-inline-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle_milestone">
                                <input type="hidden" name="return_tab" value="milestones">
                                <input type="hidden" name="milestone_id" value="<?= $msId ?>">
                                <select name="status">
                                    <?php foreach (order_workspace_milestone_statuses() as $sk => $sl): ?>
                                    <option value="<?= $h($sk) ?>" <?= $msStatus === $sk ? 'selected' : '' ?>><?= $h($sl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="ow-btn sm ghost"><i class="fas fa-rotate"></i> Update</button>
                            </form>
                            <details class="ow-task-edit">
                                <summary><i class="fas fa-pen"></i> Edit</summary>
                                <form method="POST" action="<?= $h($orderAction) ?>" class="ow-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update_milestone">
                                    <input type="hidden" name="return_tab" value="milestones">
                                    <input type="hidden" name="milestone_id" value="<?= $msId ?>">
                                    <div class="ow-form-row three">
                                        <div class="ow-field">
                                            <label>Title</label>
                                            <input type="text" name="title" value="<?= $h($ms['title'] ?? '') ?>" required>
                                        </div>
                                        <div class="ow-field">
                                            <label>Due Date</label>
                                            <input type="date" name="due_date" value="<?= $h($ms['due_date'] ?? '') ?>">
                                        </div>
                                        <div class="ow-field">
                                            <label>Status</label>
                                            <select name="status">
                                                <?php foreach (order_workspace_milestone_statuses() as $sk => $sl): ?>
                                                <option value="<?= $h($sk) ?>" <?= $msStatus === $sk ? 'selected' : '' ?>><?= $h($sl) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="ow-field">
                                        <label>Description</label>
                                        <textarea name="description" rows="2"><?= $h($ms['description'] ?? '') ?></textarea>
                                    </div>
                                    <div class="ow-form-actions">
                                        <button type="submit" class="ow-btn sm"><i class="fas fa-floppy-disk"></i> Save Changes</button>
                                    </div>
                                </form>
                            </details>
                            <form method="POST" action="<?= $h($orderAction) ?>" onsubmit="return confirm('Delete this milestone?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_milestone">
                                <input type="hidden" name="return_tab" value="milestones">
                                <input type="hidden" name="milestone_id" value="<?= $msId ?>">
                                <button type="submit" class="ow-link-danger"><i class="fas fa-trash"></i> Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ================= GANTT ================= -->
    <?php if ($activeTab === 'gantt'): ?>
    <div class="ow-panel is-active" id="tab-gantt" data-ow-panel="gantt">
        <div class="ow-card">
            <div class="ow-card-head">
                <h2><i class="fas fa-chart-gantt" style="color:#38bdf8;"></i> Gantt Timeline</h2>
                <span class="ow-head-note">Project schedule based on task &amp; milestone due dates</span>
            </div>
            <div class="ow-gantt-wrap">
                <div class="ow-gantt">
                    <div class="ow-gantt-head">
                        <div class="ow-gantt-head-label">Item</div>
                        <div class="ow-gantt-ticks">
                            <?php foreach ($ganttTicks as $tick): ?>
                            <span><?= $h($tick) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php foreach ($ganttItems as $gi):
                        $left  = (($gi['start'] - $minTs) / $ganttSpan) * 100;
                        $width = (($gi['end'] - $gi['start']) / $ganttSpan) * 100;
                        $left  = max(0, min(100, $left));
                        $width = max(2.5, $width);
                        if ($left + $width > 100) {
                            $width = max(2, 100 - $left);
                        }
                        $cls = 'is-' . $gi['type'];
                        if (in_array($gi['status'], ['completed', 'cancelled'], true)) {
                            $cls .= ' is-' . $gi['status'];
                        }
                        $iconMap = ['order' => 'fa-briefcase', 'task' => 'fa-list-check', 'milestone' => 'fa-flag-checkered'];
                        $dateRange = date('d M', $gi['start']) . ' – ' . date('d M', $gi['end']);
                    ?>
                    <div class="ow-gantt-row">
                        <div class="ow-gantt-label">
                            <i class="fas <?= $iconMap[$gi['type']] ?? 'fa-circle' ?>"></i>
                            <span title="<?= $h($gi['label']) ?>"><?= $h($gi['label']) ?></span>
                        </div>
                        <div class="ow-gantt-track">
                            <div class="ow-gantt-bar <?= $h($cls) ?>" style="left: <?= number_format($left, 2, '.', '') ?>%; width: <?= number_format($width, 2, '.', '') ?>%;" title="<?= $h($gi['label'] . ' (' . $dateRange . ')') ?>">
                                <?= $h($gi['type'] === 'order' ? $dateRange : '') ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="ow-gantt-legend">
                <span><i style="background:linear-gradient(90deg,#6366f1,#818cf8);"></i> Order</span>
                <span><i style="background:linear-gradient(90deg,#0ea5e9,#38bdf8);"></i> Task</span>
                <span><i style="background:linear-gradient(90deg,#d97706,#fbbf24);"></i> Milestone</span>
                <span><i style="background:linear-gradient(90deg,#16a34a,#4ade80);"></i> Completed</span>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ================= NOTES ================= -->
    <?php if ($activeTab === 'notes'): ?>
    <div class="ow-panel is-active" id="tab-notes" data-ow-panel="notes">
        <div class="ow-card">
            <div class="ow-card-head">
                <h2><i class="fas fa-note-sticky" style="color:#fbbf24;"></i> Notes <span class="ow-count"><?= count($notes) ?></span></h2>
                <span class="ow-head-note">Shared notes for this order</span>
            </div>

            <details class="ow-add" <?= $notes === [] ? 'open' : '' ?>>
                <summary><i class="fas fa-plus"></i> Add a note</summary>
                <div class="ow-add-body">
                    <form method="POST" action="<?= $h($orderAction) ?>" class="ow-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_note">
                        <input type="hidden" name="return_tab" value="notes">
                        <div class="ow-field">
                            <label>Note Title <span style="color:#f87171;">*</span></label>
                            <input type="text" name="title" placeholder="e.g. Brand color preferences" required>
                        </div>
                        <div class="ow-field">
                            <label>Note</label>
                            <textarea name="body" rows="3" placeholder="Write your note..."></textarea>
                        </div>
                        <div class="ow-form-actions">
                            <button type="submit" class="ow-btn"><i class="fas fa-plus"></i> Save Note</button>
                        </div>
                    </form>
                </div>
            </details>

            <?php if ($notes === []): ?>
            <div class="ow-empty">
                <i class="fas fa-note-sticky"></i>
                <strong>No notes yet</strong>
                <span>Keep important instructions, credentials or decisions in one place.</span>
            </div>
            <?php else: ?>
            <div class="ow-note-list">
                <?php foreach ($notes as $note):
                    $noteId  = (int) $note['id'];
                    $noteTs  = ! empty($note['created_at']) ? strtotime((string) $note['created_at']) : false;
                    $noteBy  = ($note['created_by'] ?? 'admin') === 'admin' ? 'Admin' : 'Customer';
                ?>
                <div class="ow-note">
                    <div class="ow-note-head">
                        <strong><?= $h($note['title'] ?? 'Note') ?></strong>
                        <span class="ow-badge <?= $noteBy === 'Admin' ? 'confirmed' : 'in_progress' ?>"><?= $h($noteBy) ?></span>
                    </div>
                    <?php if (! empty($note['body'])): ?>
                    <p class="ow-note-body"><?= $h($note['body']) ?></p>
                    <?php endif; ?>
                    <div class="ow-note-meta">
                        <span><i class="far fa-clock"></i> <?= $h($noteTs ? date('d M Y, h:i A', $noteTs) : '-') ?></span>
                    </div>
                    <div class="ow-note-actions">
                        <details class="ow-task-edit">
                            <summary><i class="fas fa-pen"></i> Edit</summary>
                            <form method="POST" action="<?= $h($orderAction) ?>" class="ow-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update_note">
                                <input type="hidden" name="return_tab" value="notes">
                                <input type="hidden" name="note_id" value="<?= $noteId ?>">
                                <div class="ow-field">
                                    <label>Title</label>
                                    <input type="text" name="title" value="<?= $h($note['title'] ?? '') ?>" required>
                                </div>
                                <div class="ow-field">
                                    <label>Note</label>
                                    <textarea name="body" rows="3"><?= $h($note['body'] ?? '') ?></textarea>
                                </div>
                                <div class="ow-form-actions">
                                    <button type="submit" class="ow-btn sm"><i class="fas fa-floppy-disk"></i> Save Changes</button>
                                </div>
                            </form>
                        </details>
                        <form method="POST" action="<?= $h($orderAction) ?>" onsubmit="return confirm('Delete this note?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete_note">
                            <input type="hidden" name="return_tab" value="notes">
                            <input type="hidden" name="note_id" value="<?= $noteId ?>">
                            <button type="submit" class="ow-link-danger"><i class="fas fa-trash"></i> Delete</button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ================= FILES ================= -->
    <?php if ($activeTab === 'files'): ?>
    <div class="ow-panel is-active" id="tab-files" data-ow-panel="files">
        <div class="ow-card">
            <div class="ow-card-head">
                <h2><i class="fas fa-paperclip" style="color:#38bdf8;"></i> Files <span class="ow-count"><?= count($files) ?></span></h2>
                <span class="ow-head-note">Share deliverables, briefs and references via link (Google Drive, Dropbox, etc.)</span>
            </div>

            <details class="ow-add" <?= $files === [] ? 'open' : '' ?>>
                <summary><i class="fas fa-link"></i> Add a file by URL</summary>
                <div class="ow-add-body">
                    <form method="POST" action="<?= $h($orderAction) ?>" class="ow-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_file_url">
                        <input type="hidden" name="return_tab" value="files">
                        <div class="ow-form-row">
                            <div class="ow-field">
                                <label>File Title (optional)</label>
                                <input type="text" name="title" placeholder="e.g. Homepage mockup v2">
                            </div>
                            <div class="ow-field">
                                <label>File URL <span style="color:#f87171;">*</span></label>
                                <input type="url" name="file_url" placeholder="https://drive.google.com/..." required>
                            </div>
                        </div>
                        <div class="ow-form-actions">
                            <button type="submit" class="ow-btn"><i class="fas fa-link"></i> Add File</button>
                        </div>
                    </form>
                </div>
            </details>

            <?php if ($files === []): ?>
            <div class="ow-empty">
                <i class="fas fa-paperclip"></i>
                <strong>No files yet</strong>
                <span>Add project briefs, designs, documents or deliverables using a URL.</span>
            </div>
            <?php else: ?>
            <div class="ow-file-list">
                <?php foreach ($files as $file):
                    $fileId   = (int) $file['id'];
                    $fileName = (string) ($file['file_name'] ?? '');
                    $filePath = (string) ($file['file_path'] ?? '');
                    $isUrl    = (bool) preg_match('~^https?://~i', $filePath);
                    $fileTs   = ! empty($file['created_at']) ? strtotime((string) $file['created_at']) : false;
                    $fileBy   = ($file['uploaded_by'] ?? 'admin') === 'admin' ? 'Admin' : 'Customer';
                    $dlUrl    = site_url($basePath . '/files/' . $fileId . '/download');
                ?>
                <div class="ow-file">
                    <div class="ow-file-icon"><i class="fas <?= $isUrl ? 'fa-link' : $fileIcon($fileName) ?>"></i></div>
                    <div class="ow-file-body">
                        <strong><?= $h($file['title'] ?: $fileName) ?></strong>
                        <div class="ow-file-meta">
                            <?php if ($isUrl): ?>
                            <span><i class="fas fa-link"></i> <?= $h(mb_strimwidth($filePath, 0, 70, '...')) ?></span>
                            <?php else: ?>
                            <span><i class="fas fa-file"></i> <?= $h($fileName) ?></span>
                            <span><i class="fas fa-database"></i> <?= $h($formatBytes((int) ($file['file_size'] ?? 0))) ?></span>
                            <?php endif; ?>
                            <span><i class="fas <?= $fileBy === 'Admin' ? 'fa-user-shield' : 'fa-user' ?>"></i> <?= $h($fileBy) ?></span>
                            <?php if ($fileTs): ?><span><i class="far fa-clock"></i> <?= $h(date('d M Y, h:i A', $fileTs)) ?></span><?php endif; ?>
                        </div>
                    </div>
                    <div class="ow-file-actions">
                        <?php if ($isUrl): ?>
                        <a href="<?= $h($filePath) ?>" target="_blank" rel="noopener" class="ow-btn sm success"><i class="fas fa-arrow-up-right-from-square"></i> Open Link</a>
                        <?php else: ?>
                        <a href="<?= $h($dlUrl) ?>" class="ow-btn sm success"><i class="fas fa-download"></i> Download</a>
                        <?php endif; ?>
                        <form method="POST" action="<?= $h($orderAction) ?>" onsubmit="return confirm('Delete this file?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete_file">
                            <input type="hidden" name="return_tab" value="files">
                            <input type="hidden" name="file_id" value="<?= $fileId ?>">
                            <button type="submit" class="ow-link-danger"><i class="fas fa-trash"></i> Delete</button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ================= COMMENTS ================= -->
    <?php if ($activeTab === 'comments'): ?>
    <div class="ow-panel is-active" id="tab-comments" data-ow-panel="comments">
        <div class="ow-card">
            <div class="ow-card-head">
                <h2><i class="fas fa-comments" style="color:#a78bfa;"></i> Comments <span class="ow-count"><?= count($comments) ?></span></h2>
                <span class="ow-head-note">Conversation between you and the team</span>
            </div>
            <form method="POST" action="<?= $h($orderAction) ?>" class="ow-comment-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_comment">
                <input type="hidden" name="return_tab" value="comments">
                <textarea name="message" rows="3" placeholder="Write a comment..." required></textarea>
                <div class="ow-form-actions">
                    <button type="submit" class="ow-btn"><i class="fas fa-paper-plane"></i> Post Comment</button>
                </div>
            </form>
            <?php if ($comments === []): ?>
            <div class="ow-empty">
                <i class="fas fa-comments"></i>
                <strong>No comments yet</strong>
                <span>Start the conversation by posting a comment above.</span>
            </div>
            <?php else: ?>
            <div class="ow-comment-list">
                <?php foreach ($comments as $cm):
                    $cmType = (string) ($cm['actor_type'] ?? 'system');
                    $cmTs   = ! empty($cm['created_at']) ? strtotime((string) $cm['created_at']) : false;
                    $cmName = ($cm['actor_name'] ?? '') !== '' ? $cm['actor_name'] : ucfirst($cmType);
                ?>
                <div class="ow-comment">
                    <div class="ow-avatar is-<?= $h($cmType) ?>"><i class="fas <?= $actorIcon($cmType) ?>"></i></div>
                    <div class="ow-comment-body">
                        <div class="ow-comment-head">
                            <span class="ow-comment-actor"><?= $h($cmName) ?></span>
                            <span class="ow-comment-role"><?= $h($cmType === 'admin' ? 'Admin' : ($cmType === 'user' ? 'Customer' : 'System')) ?></span>
                        </div>
                        <p><?= nl2br($h($cm['message'] ?? '')) ?></p>
                        <time><?= $h($cmTs ? date('d M Y, h:i A', $cmTs) : '') ?></time>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ================= CUSTOMER FEEDBACK ================= -->
    <?php if ($activeTab === 'feedback'): ?>
    <div class="ow-panel is-active" id="tab-feedback" data-ow-panel="feedback">
        <div class="ow-card">
            <div class="ow-card-head">
                <h2><i class="fas fa-star" style="color:#fbbf24;"></i> Customer Feedback <span class="ow-count"><?= $feedbackCount ?></span></h2>
                <span class="ow-head-note">Rating and feedback for this order</span>
            </div>

            <?php if ($feedbackCount > 0): ?>
            <div class="ow-feedback-summary">
                <div class="ow-feedback-score">
                    <strong><?= $h(number_format($feedbackAvg, 1)) ?></strong>
                    <span>/ 5 (<?= $feedbackCount ?> <?= $feedbackCount === 1 ? 'review' : 'reviews' ?>)</span>
                </div>
                <div class="ow-stars">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                    <i class="fas fa-star <?= $i <= round($feedbackAvg) ? '' : 'is-off' ?>"></i>
                    <?php endfor; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if (! $isAdmin): ?>
            <details class="ow-add" <?= $feedbackCount === 0 ? 'open' : '' ?>>
                <summary><i class="fas fa-star"></i> Share your feedback</summary>
                <div class="ow-add-body">
                    <form method="POST" action="<?= $h($orderAction) ?>" class="ow-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_feedback">
                        <input type="hidden" name="return_tab" value="feedback">
                        <div class="ow-field">
                            <label>Your Rating</label>
                            <div class="ow-rating-picker">
                                <?php for ($r = 5; $r >= 1; $r--): ?>
                                <input type="radio" id="owRate<?= $r ?>" name="rating" value="<?= $r ?>" <?= $r === 5 ? 'checked' : '' ?>>
                                <label for="owRate<?= $r ?>" title="<?= $r ?> star<?= $r > 1 ? 's' : '' ?>"><?= $r ?></label>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <div class="ow-field">
                            <label>Your Feedback <span style="color:#f87171;">*</span></label>
                            <textarea name="feedback" rows="3" placeholder="Tell us about your experience with this order..." required></textarea>
                        </div>
                        <div class="ow-form-actions">
                            <button type="submit" class="ow-btn"><i class="fas fa-paper-plane"></i> Submit Feedback</button>
                        </div>
                    </form>
                </div>
            </details>
            <?php endif; ?>

            <?php if ($feedback === []): ?>
            <div class="ow-empty">
                <i class="fas fa-star"></i>
                <strong>No feedback yet</strong>
                <span><?= $isAdmin ? 'Customer feedback for this order will appear here.' : 'Share your rating and feedback once you review the work.' ?></span>
            </div>
            <?php else: ?>
            <div class="ow-feedback-list">
                <?php foreach ($feedback as $fb):
                    $fbId     = (int) $fb['id'];
                    $fbRating = max(1, min(5, (int) ($fb['rating'] ?? 5)));
                    $fbTs     = ! empty($fb['created_at']) ? strtotime((string) $fb['created_at']) : false;
                    $fbAuthor = ($fb['created_by_name'] ?? '') !== '' ? $fb['created_by_name'] : 'Customer';
                ?>
                <div class="ow-feedback-item">
                    <div class="ow-feedback-item-head">
                        <div class="ow-stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star <?= $i <= $fbRating ? '' : 'is-off' ?>"></i>
                            <?php endfor; ?>
                        </div>
                        <span class="ow-badge confirmed"><?= $fbRating ?> / 5</span>
                    </div>
                    <p class="ow-feedback-item-body"><?= $h($fb['feedback'] ?? '') ?></p>
                    <div class="ow-feedback-item-meta">
                        <span><i class="fas fa-user"></i> <?= $h($fbAuthor) ?></span>
                        <?php if ($fbTs): ?><span><i class="far fa-clock"></i> <?= $h(date('d M Y, h:i A', $fbTs)) ?></span><?php endif; ?>
                    </div>
                    <div class="ow-row-actions" style="border-top:none;padding-top:4px;margin-top:8px;">
                        <form method="POST" action="<?= $h($orderAction) ?>" onsubmit="return confirm('Delete this feedback?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete_feedback">
                            <input type="hidden" name="return_tab" value="feedback">
                            <input type="hidden" name="feedback_id" value="<?= $fbId ?>">
                            <button type="submit" class="ow-link-danger"><i class="fas fa-trash"></i> Delete</button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ================= TIMESHEETS ================= -->
    <?php if ($activeTab === 'timesheets'): ?>
    <div class="ow-panel is-active" id="tab-timesheets" data-ow-panel="timesheets">
        <div class="ow-card">
            <div class="ow-card-head">
                <h2><i class="fas fa-clock" style="color:#38bdf8;"></i> Timesheets <span class="ow-count"><?= count($timesheets) ?></span></h2>
                <span class="ow-head-note"><?= $isAdmin ? 'Log work hours for this order' : 'Work hours logged by the team' ?></span>
            </div>

            <div class="ow-stats">
                <div class="ow-stat"><span>Total Hours</span><strong><?= $h(number_format($tsTotalHours, 2)) ?>h</strong></div>
                <div class="ow-stat"><span>Billable Hours</span><strong><?= $h(number_format($tsBillableHours, 2)) ?>h</strong></div>
                <div class="ow-stat"><span>Billable Amount</span><strong>৳<?= number_format($tsBillableAmt, 0) ?></strong></div>
                <div class="ow-stat"><span>Entries</span><strong><?= count($timesheets) ?></strong></div>
            </div>

            <?php if ($isAdmin): ?>
            <details class="ow-add" <?= $timesheets === [] ? 'open' : '' ?>>
                <summary><i class="fas fa-plus"></i> Log time</summary>
                <div class="ow-add-body">
                    <form method="POST" action="<?= $h($orderAction) ?>" class="ow-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_timesheet">
                        <input type="hidden" name="return_tab" value="timesheets">
                        <div class="ow-form-row three">
                            <div class="ow-field">
                                <label>Work Date</label>
                                <input type="date" name="work_date" value="<?= date('Y-m-d') ?>">
                            </div>
                            <div class="ow-field">
                                <label>Hours <span style="color:#f87171;">*</span></label>
                                <input type="number" name="hours" min="0.25" step="0.25" placeholder="e.g. 2.5" required>
                            </div>
                            <div class="ow-field">
                                <label>Hourly Rate (৳)</label>
                                <input type="number" name="hourly_rate" min="0" step="1" placeholder="0">
                            </div>
                        </div>
                        <div class="ow-form-row">
                            <div class="ow-field">
                                <label>Billable</label>
                                <select name="billable">
                                    <option value="1" selected>Yes</option>
                                    <option value="0">No</option>
                                </select>
                            </div>
                            <div class="ow-field">
                                <label>Description</label>
                                <input type="text" name="description" placeholder="What did you work on?">
                            </div>
                        </div>
                        <div class="ow-form-actions">
                            <button type="submit" class="ow-btn"><i class="fas fa-plus"></i> Add Entry</button>
                        </div>
                    </form>
                </div>
            </details>
            <?php endif; ?>

            <?php if ($timesheets === []): ?>
            <div class="ow-empty">
                <i class="fas fa-clock"></i>
                <strong>No timesheet entries yet</strong>
                <span><?= $isAdmin ? 'Log the hours spent on this order.' : 'Timesheet entries logged by the team will appear here.' ?></span>
            </div>
            <?php else: ?>
            <div class="ow-row-list">
                <?php foreach ($timesheets as $ts):
                    $tsId   = (int) $ts['id'];
                    $tsHrs  = (float) ($ts['hours'] ?? 0);
                    $tsRate = (float) ($ts['hourly_rate'] ?? 0);
                    $tsBill = (int) ($ts['billable'] ?? 0) === 1;
                    $tsDate = ! empty($ts['work_date']) ? strtotime((string) $ts['work_date']) : false;
                ?>
                <div class="ow-row">
                    <div class="ow-row-head">
                        <div>
                            <div class="ow-row-title"><?= $h($ts['description'] ?: 'Work logged') ?></div>
                            <div class="ow-row-meta">
                                <span><i class="far fa-calendar"></i> <?= $h($tsDate ? date('d M Y', $tsDate) : '-') ?></span>
                                <span><i class="fas fa-clock"></i> <?= $h(number_format($tsHrs, 2)) ?>h</span>
                                <?php if ($tsRate > 0): ?><span><i class="fas fa-tag"></i> ৳<?= number_format($tsRate, 0) ?>/hr</span><?php endif; ?>
                                <span class="ow-badge <?= $tsBill ? 'completed' : 'pending' ?>"><?= $tsBill ? 'Billable' : 'Non-billable' ?></span>
                            </div>
                        </div>
                        <div class="ow-row-amount">৳<?= number_format($tsBill ? $tsHrs * $tsRate : 0, 0) ?></div>
                    </div>
                    <?php if ($isAdmin): ?>
                    <div class="ow-row-actions">
                        <details class="ow-row-edit" style="flex:1;margin-top:0;">
                            <summary><i class="fas fa-pen"></i> Edit Entry</summary>
                            <form method="POST" action="<?= $h($orderAction) ?>" class="ow-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update_timesheet">
                                <input type="hidden" name="return_tab" value="timesheets">
                                <input type="hidden" name="timesheet_id" value="<?= $tsId ?>">
                                <div class="ow-form-row three">
                                    <div class="ow-field">
                                        <label>Work Date</label>
                                        <input type="date" name="work_date" value="<?= $h($ts['work_date'] ?? '') ?>">
                                    </div>
                                    <div class="ow-field">
                                        <label>Hours</label>
                                        <input type="number" name="hours" min="0.25" step="0.25" value="<?= $h(number_format($tsHrs, 2, '.', '')) ?>" required>
                                    </div>
                                    <div class="ow-field">
                                        <label>Hourly Rate (৳)</label>
                                        <input type="number" name="hourly_rate" min="0" step="1" value="<?= $h(number_format($tsRate, 0, '.', '')) ?>">
                                    </div>
                                </div>
                                <div class="ow-form-row">
                                    <div class="ow-field">
                                        <label>Billable</label>
                                        <select name="billable">
                                            <option value="1" <?= $tsBill ? 'selected' : '' ?>>Yes</option>
                                            <option value="0" <?= ! $tsBill ? 'selected' : '' ?>>No</option>
                                        </select>
                                    </div>
                                    <div class="ow-field">
                                        <label>Description</label>
                                        <input type="text" name="description" value="<?= $h($ts['description'] ?? '') ?>">
                                    </div>
                                </div>
                                <div class="ow-form-actions">
                                    <button type="submit" class="ow-btn sm"><i class="fas fa-floppy-disk"></i> Save Changes</button>
                                </div>
                            </form>
                        </details>
                        <form method="POST" action="<?= $h($orderAction) ?>" onsubmit="return confirm('Delete this timesheet entry?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete_timesheet">
                            <input type="hidden" name="return_tab" value="timesheets">
                            <input type="hidden" name="timesheet_id" value="<?= $tsId ?>">
                            <button type="submit" class="ow-link-danger"><i class="fas fa-trash"></i> Delete</button>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ================= INVOICES ================= -->
    <?php if ($activeTab === 'invoices'): ?>
    <div class="ow-panel is-active" id="tab-invoices" data-ow-panel="invoices">
        <div class="ow-card" id="invoices">
            <div class="ow-card-head">
                <h2><i class="fas fa-file-invoice" style="color:#fbbf24;"></i> Invoices &amp; Bills <span class="ow-count"><?= count($invoices) ?></span></h2>
                <span class="ow-head-note"><?= $isAdmin ? 'Create new bills and manage previous invoices' : 'View or download every bill' ?></span>
            </div>

            <?php if ($isAdmin): ?>
            <details class="ow-add" <?= $invoices === [] ? 'open' : '' ?>>
                <summary><i class="fas fa-plus"></i> Create a new bill / invoice</summary>
                <div class="ow-add-body">
                    <form method="POST" action="<?= $h($orderAction) ?>" class="ow-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_invoice">
                        <input type="hidden" name="return_tab" value="invoices">
                        <div class="ow-form-row three">
                            <div class="ow-field">
                                <label>Invoice Title <span style="color:#f87171;">*</span></label>
                                <input type="text" name="title" placeholder="e.g. Extra landing page bill" required>
                            </div>
                            <div class="ow-field">
                                <label>Amount (৳) <span style="color:#f87171;">*</span></label>
                                <input type="number" name="amount" min="1" step="1" placeholder="0" required>
                            </div>
                            <div class="ow-field">
                                <label>Status</label>
                                <select name="status">
                                    <?php foreach (order_workspace_invoice_statuses() as $sk => $sl): ?>
                                    <option value="<?= $h($sk) ?>" <?= $sk === 'unpaid' ? 'selected' : '' ?>><?= $h($sl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="ow-form-row">
                            <div class="ow-field">
                                <label>Issue Date</label>
                                <input type="date" name="issue_date" value="<?= date('Y-m-d') ?>">
                            </div>
                            <div class="ow-field">
                                <label>Due Date</label>
                                <input type="date" name="due_date">
                            </div>
                        </div>
                        <div class="ow-field">
                            <label>Notes / Billing Details</label>
                            <textarea name="notes" rows="2" placeholder="Describe what this bill covers..."></textarea>
                        </div>
                        <div class="ow-form-actions">
                            <button type="submit" class="ow-btn"><i class="fas fa-plus"></i> Create Invoice</button>
                        </div>
                    </form>
                </div>
            </details>
            <?php endif; ?>

            <?php if ($invoices === []): ?>
            <div class="ow-empty">
                <i class="fas fa-file-invoice"></i>
                <strong>No invoices yet</strong>
                <span><?= $isAdmin ? 'Create a bill so the customer can view and download it from their My Orders workspace.' : 'Invoices and bills for this order will appear here.' ?></span>
            </div>
            <?php else: ?>
            <div class="ow-invoice-list">
                <?php foreach ($invoices as $inv):
                    $invId      = (int) $inv['id'];
                    $invStatus  = order_workspace_status_key((string) ($inv['status'] ?? 'unpaid'));
                    $invKey     = order_workspace_status_badge_class($invStatus);
                    $invAmount  = (float) ($inv['amount'] ?? 0);
                    $invIssueTs = ! empty($inv['issue_date']) ? strtotime((string) $inv['issue_date']) : false;
                    $invDueTs   = ! empty($inv['due_date']) ? strtotime((string) $inv['due_date']) : false;
                    $invUrl     = site_url($basePath . '/invoices/' . $invId);
                    $nextStatus = $invStatus === 'paid' ? 'unpaid' : 'paid';
                ?>
                <div class="ow-invoice">
                    <div class="ow-invoice-icon"><i class="fas fa-file-invoice-dollar"></i></div>
                    <div class="ow-invoice-body">
                        <div class="ow-invoice-head">
                            <strong><?= $h($inv['title'] ?? 'Invoice') ?></strong>
                            <span class="ow-badge <?= $h($invKey) ?>"><?= $h(order_workspace_status_label($invStatus)) ?></span>
                        </div>
                        <div class="ow-invoice-meta">
                            <span><i class="fas fa-hashtag"></i> <?= $h($inv['invoice_number'] ?? '') ?></span>
                            <?php if ($invIssueTs): ?><span><i class="far fa-calendar"></i> Issued <?= $h(date('d M Y', $invIssueTs)) ?></span><?php endif; ?>
                            <?php if ($invDueTs): ?><span><i class="fas fa-hourglass-half"></i> Due <?= $h(date('d M Y', $invDueTs)) ?></span><?php endif; ?>
                        </div>
                        <?php if (! empty($inv['notes'])): ?>
                        <p class="ow-invoice-note"><?= nl2br($h($inv['notes'])) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="ow-invoice-side">
                        <div class="ow-invoice-amount">৳<?= number_format($invAmount, 0) ?></div>
                        <div class="ow-invoice-actions">
                            <a href="<?= $h($invUrl) ?>" class="ow-invoice-btn" target="_blank" rel="noopener"><i class="fas fa-eye"></i> View</a>
                            <a href="<?= $h($invUrl . '?download=1') ?>" class="ow-invoice-btn download"><i class="fas fa-download"></i> Download</a>
                            <?php if ($isAdmin): ?>
                            <form method="POST" action="<?= $h($orderAction) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update_invoice_status">
                                <input type="hidden" name="return_tab" value="invoices">
                                <input type="hidden" name="invoice_id" value="<?= $invId ?>">
                                <input type="hidden" name="status" value="<?= $h($nextStatus) ?>">
                                <button type="submit" class="ow-invoice-btn toggle"><i class="fas fa-<?= $invStatus === 'paid' ? 'rotate-left' : 'check' ?>"></i> <?= $invStatus === 'paid' ? 'Mark Unpaid' : 'Mark Paid' ?></button>
                            </form>
                            <form method="POST" action="<?= $h($orderAction) ?>" onsubmit="return confirm('Delete this invoice?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_invoice">
                                <input type="hidden" name="return_tab" value="invoices">
                                <input type="hidden" name="invoice_id" value="<?= $invId ?>">
                                <button type="submit" class="ow-link-danger"><i class="fas fa-trash"></i> Delete</button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ================= PAYMENTS ================= -->
    <?php if ($activeTab === 'payments'):
        $dueSummary  = order_workspace_due_summary((int) $order['id']);
        $dueAmount   = (float) ($dueSummary['due'] ?? 0);
        $dueInvoices = $dueSummary['unpaid_invoices'] ?? [];
        $ppEnabled   = \App\Libraries\PipraPay::isEnabled();
    ?>
    <div class="ow-panel is-active" id="tab-payments" data-ow-panel="payments">
        <div class="ow-card">
            <div class="ow-card-head">
                <h2><i class="fas fa-credit-card" style="color:#4ade80;"></i> Payments <span class="ow-count"><?= count($payments) ?></span></h2>
                <span class="ow-head-note"><?= $isAdmin ? 'Record and manage payments for this order' : 'Payment history & due bills for this order' ?></span>
            </div>

            <div class="ow-stats">
                <div class="ow-stat"><span>Paid</span><strong>৳<?= number_format($payCompleted, 0) ?></strong></div>
                <div class="ow-stat"><span>Due</span><strong style="<?= $dueAmount > 0 ? 'color:#fbbf24;' : 'color:#4ade80;' ?>">৳<?= number_format($dueAmount, 0) ?></strong></div>
                <div class="ow-stat"><span>Pending</span><strong>৳<?= number_format($payPending, 0) ?></strong></div>
                <div class="ow-stat"><span>Refunded</span><strong>৳<?= number_format($payRefunded, 0) ?></strong></div>
                <div class="ow-stat"><span>Order Payment</span><strong><?= $h(order_workspace_status_label($paymentStatus)) ?></strong></div>
            </div>

            <?php if (! $isAdmin && $dueAmount > 0): ?>
            <div class="ow-due-card">
                <div class="ow-due-info">
                    <span class="ow-due-label"><i class="fas fa-file-invoice-dollar"></i> Due Bill</span>
                    <strong class="ow-due-amount">৳<?= number_format($dueAmount, 0) ?></strong>
                    <?php if ($dueInvoices !== []): ?>
                    <div class="ow-due-meta">
                        <?php foreach ($dueInvoices as $inv):
                            $invDueTs = ! empty($inv['due_date']) ? strtotime((string) $inv['due_date']) : false;
                        ?>
                        <span>
                            <i class="fas fa-file-invoice"></i>
                            <?= $h($inv['invoice_number'] ?? 'Invoice') ?> — <?= $h($inv['title'] ?? '') ?><?php if ($invDueTs): ?> · Due <?= $h(date('d M Y', $invDueTs)) ?><?php endif; ?>
                        </span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="ow-due-action">
                    <?php if ($ppEnabled): ?>
                    <form method="POST" action="<?= $h($orderAction) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="pay_due">
                        <input type="hidden" name="return_tab" value="payments">
                        <button type="submit" class="ow-btn success lg"><i class="fas fa-credit-card"></i> Pay ৳<?= number_format($dueAmount, 0) ?> Now</button>
                    </form>
                    <small><i class="fas fa-lock"></i> Secure payment via bKash, Nagad, Rocket or Card (PipraPay)</small>
                    <?php else: ?>
                    <span class="ow-due-offline"><i class="fas fa-circle-info"></i> Online payment is currently unavailable. Please contact support.</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php elseif (! $isAdmin && $payments !== []): ?>
            <div class="ow-due-paid"><i class="fas fa-circle-check"></i> All bills for this order are paid.</div>
            <?php endif; ?>

            <?php if ($isAdmin): ?>
            <details class="ow-add" <?= $payments === [] ? 'open' : '' ?>>
                <summary><i class="fas fa-plus"></i> Record a payment</summary>
                <div class="ow-add-body">
                    <form method="POST" action="<?= $h($orderAction) ?>" class="ow-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_payment">
                        <input type="hidden" name="return_tab" value="payments">
                        <div class="ow-form-row three">
                            <div class="ow-field">
                                <label>Amount (৳) <span style="color:#f87171;">*</span></label>
                                <input type="number" name="amount" min="1" step="0.01" placeholder="0" required>
                            </div>
                            <div class="ow-field">
                                <label>Method</label>
                                <select name="method">
                                    <?php foreach (['PipraPay', 'bKash', 'Nagad', 'Bank Transfer', 'Cash', 'Manual', 'Other'] as $m): ?>
                                    <option value="<?= $h($m) ?>"><?= $h($m) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="ow-field">
                                <label>Status</label>
                                <select name="status">
                                    <?php foreach (order_workspace_payment_record_statuses() as $sk => $sl): ?>
                                    <option value="<?= $h($sk) ?>" <?= $sk === 'completed' ? 'selected' : '' ?>><?= $h($sl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="ow-form-row">
                            <div class="ow-field">
                                <label>Transaction ID</label>
                                <input type="text" name="transaction_id" placeholder="e.g. TXN-12345">
                            </div>
                            <div class="ow-field">
                                <label>Payment Date</label>
                                <input type="date" name="payment_date" value="<?= date('Y-m-d') ?>">
                            </div>
                        </div>
                        <div class="ow-field">
                            <label>Notes</label>
                            <textarea name="notes" rows="2" placeholder="Optional payment notes..."></textarea>
                        </div>
                        <div class="ow-form-actions">
                            <button type="submit" class="ow-btn"><i class="fas fa-plus"></i> Add Payment</button>
                        </div>
                    </form>
                </div>
            </details>
            <?php endif; ?>

            <?php if ($payments === []): ?>
            <div class="ow-empty">
                <i class="fas fa-credit-card"></i>
                <strong>No payment records yet</strong>
                <span><?= $isAdmin ? 'Record payments received for this order.' : 'Payment records for this order will appear here.' ?></span>
            </div>
            <?php else: ?>
            <div class="ow-row-list">
                <?php foreach ($payments as $pay):
                    $payId     = (int) $pay['id'];
                    $payAmt    = (float) ($pay['amount'] ?? 0);
                    $payStatus = order_workspace_status_key((string) ($pay['status'] ?? 'pending'));
                    $payKey    = order_workspace_status_badge_class($payStatus);
                    $payDateTs = ! empty($pay['payment_date']) ? strtotime((string) $pay['payment_date']) : false;
                ?>
                <div class="ow-row">
                    <div class="ow-row-head">
                        <div>
                            <div class="ow-row-title"><?= $h($pay['method'] ?: 'Payment') ?> — ৳<?= number_format($payAmt, 0) ?></div>
                            <div class="ow-row-meta">
                                <span class="ow-badge <?= $h($payKey) ?>"><?= $h(order_workspace_status_label($payStatus)) ?></span>
                                <?php if ($payDateTs): ?><span><i class="far fa-calendar"></i> <?= $h(date('d M Y', $payDateTs)) ?></span><?php endif; ?>
                                <?php if (! empty($pay['transaction_id'])): ?><span><i class="fas fa-hashtag"></i> <?= $h($pay['transaction_id']) ?></span><?php endif; ?>
                            </div>
                        </div>
                        <div class="ow-row-amount">৳<?= number_format($payAmt, 0) ?></div>
                    </div>
                    <?php if (! empty($pay['notes'])): ?>
                    <p class="ow-row-desc"><?= nl2br($h($pay['notes'])) ?></p>
                    <?php endif; ?>
                    <?php if ($isAdmin): ?>
                    <div class="ow-row-actions">
                        <form method="POST" action="<?= $h($orderAction) ?>" class="ow-inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update_payment_status">
                            <input type="hidden" name="return_tab" value="payments">
                            <input type="hidden" name="payment_id" value="<?= $payId ?>">
                            <select name="status">
                                <?php foreach (order_workspace_payment_record_statuses() as $sk => $sl): ?>
                                <option value="<?= $h($sk) ?>" <?= $payStatus === $sk ? 'selected' : '' ?>><?= $h($sl) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="ow-btn sm ghost"><i class="fas fa-rotate"></i> Update</button>
                        </form>
                        <details class="ow-row-edit" style="flex:1;margin-top:0;">
                            <summary><i class="fas fa-pen"></i> Edit Payment</summary>
                            <form method="POST" action="<?= $h($orderAction) ?>" class="ow-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update_payment_record">
                                <input type="hidden" name="return_tab" value="payments">
                                <input type="hidden" name="payment_id" value="<?= $payId ?>">
                                <div class="ow-form-row three">
                                    <div class="ow-field">
                                        <label>Amount (৳)</label>
                                        <input type="number" name="amount" min="1" step="0.01" value="<?= $h(number_format($payAmt, 2, '.', '')) ?>" required>
                                    </div>
                                    <div class="ow-field">
                                        <label>Method</label>
                                        <input type="text" name="method" value="<?= $h($pay['method'] ?? '') ?>">
                                    </div>
                                    <div class="ow-field">
                                        <label>Status</label>
                                        <select name="status">
                                            <?php foreach (order_workspace_payment_record_statuses() as $sk => $sl): ?>
                                            <option value="<?= $h($sk) ?>" <?= $payStatus === $sk ? 'selected' : '' ?>><?= $h($sl) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="ow-form-row">
                                    <div class="ow-field">
                                        <label>Transaction ID</label>
                                        <input type="text" name="transaction_id" value="<?= $h($pay['transaction_id'] ?? '') ?>">
                                    </div>
                                    <div class="ow-field">
                                        <label>Payment Date</label>
                                        <input type="date" name="payment_date" value="<?= $h($pay['payment_date'] ?? '') ?>">
                                    </div>
                                </div>
                                <div class="ow-field">
                                    <label>Notes</label>
                                    <textarea name="notes" rows="2"><?= $h($pay['notes'] ?? '') ?></textarea>
                                </div>
                                <div class="ow-form-actions">
                                    <button type="submit" class="ow-btn sm"><i class="fas fa-floppy-disk"></i> Save Changes</button>
                                </div>
                            </form>
                        </details>
                        <form method="POST" action="<?= $h($orderAction) ?>" onsubmit="return confirm('Delete this payment record?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete_payment">
                            <input type="hidden" name="return_tab" value="payments">
                            <input type="hidden" name="payment_id" value="<?= $payId ?>">
                            <button type="submit" class="ow-link-danger"><i class="fas fa-trash"></i> Delete</button>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ================= EXPENSES ================= -->
    <?php if ($activeTab === 'expenses'): ?>
    <div class="ow-panel is-active" id="tab-expenses" data-ow-panel="expenses">
        <div class="ow-card">
            <div class="ow-card-head">
                <h2><i class="fas fa-receipt" style="color:#f87171;"></i> Expenses <span class="ow-count"><?= count($expenses) ?></span></h2>
                <span class="ow-head-note"><?= $isAdmin ? 'Track project-related expenses' : 'Project expenses recorded by the team' ?></span>
            </div>

            <div class="ow-stats">
                <div class="ow-stat"><span>Total Expenses</span><strong>৳<?= number_format($expensesTotal, 0) ?></strong></div>
                <div class="ow-stat"><span>Entries</span><strong><?= count($expenses) ?></strong></div>
            </div>

            <?php if ($isAdmin): ?>
            <details class="ow-add" <?= $expenses === [] ? 'open' : '' ?>>
                <summary><i class="fas fa-plus"></i> Add an expense</summary>
                <div class="ow-add-body">
                    <form method="POST" action="<?= $h($orderAction) ?>" class="ow-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_expense">
                        <input type="hidden" name="return_tab" value="expenses">
                        <div class="ow-form-row three">
                            <div class="ow-field">
                                <label>Expense Title <span style="color:#f87171;">*</span></label>
                                <input type="text" name="title" placeholder="e.g. Premium stock assets" required>
                            </div>
                            <div class="ow-field">
                                <label>Category</label>
                                <input type="text" name="category" list="owExpenseCats" placeholder="e.g. Design Assets">
                                <datalist id="owExpenseCats">
                                    <option value="Software"></option>
                                    <option value="Hosting"></option>
                                    <option value="Domain"></option>
                                    <option value="Design Assets"></option>
                                    <option value="Marketing"></option>
                                    <option value="Subcontractor"></option>
                                    <option value="Other"></option>
                                </datalist>
                            </div>
                            <div class="ow-field">
                                <label>Amount (৳) <span style="color:#f87171;">*</span></label>
                                <input type="number" name="amount" min="0.01" step="0.01" placeholder="0" required>
                            </div>
                        </div>
                        <div class="ow-form-row">
                            <div class="ow-field">
                                <label>Expense Date</label>
                                <input type="date" name="expense_date" value="<?= date('Y-m-d') ?>">
                            </div>
                            <div class="ow-field">
                                <label>Notes</label>
                                <input type="text" name="notes" placeholder="Optional notes...">
                            </div>
                        </div>
                        <div class="ow-form-actions">
                            <button type="submit" class="ow-btn"><i class="fas fa-plus"></i> Add Expense</button>
                        </div>
                    </form>
                </div>
            </details>
            <?php endif; ?>

            <?php if ($expenses === []): ?>
            <div class="ow-empty">
                <i class="fas fa-receipt"></i>
                <strong>No expenses yet</strong>
                <span><?= $isAdmin ? 'Add expenses incurred while working on this order.' : 'Expenses recorded for this order will appear here.' ?></span>
            </div>
            <?php else: ?>
            <div class="ow-row-list">
                <?php foreach ($expenses as $exp):
                    $expId     = (int) $exp['id'];
                    $expAmt    = (float) ($exp['amount'] ?? 0);
                    $expDateTs = ! empty($exp['expense_date']) ? strtotime((string) $exp['expense_date']) : false;
                ?>
                <div class="ow-row">
                    <div class="ow-row-head">
                        <div>
                            <div class="ow-row-title"><?= $h($exp['title'] ?? 'Expense') ?></div>
                            <div class="ow-row-meta">
                                <?php if (! empty($exp['category'])): ?><span class="ow-badge confirmed"><?= $h($exp['category']) ?></span><?php endif; ?>
                                <?php if ($expDateTs): ?><span><i class="far fa-calendar"></i> <?= $h(date('d M Y', $expDateTs)) ?></span><?php endif; ?>
                            </div>
                        </div>
                        <div class="ow-row-amount">৳<?= number_format($expAmt, 0) ?></div>
                    </div>
                    <?php if (! empty($exp['notes'])): ?>
                    <p class="ow-row-desc"><?= nl2br($h($exp['notes'])) ?></p>
                    <?php endif; ?>
                    <?php if ($isAdmin): ?>
                    <div class="ow-row-actions">
                        <details class="ow-row-edit" style="flex:1;margin-top:0;">
                            <summary><i class="fas fa-pen"></i> Edit Expense</summary>
                            <form method="POST" action="<?= $h($orderAction) ?>" class="ow-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update_expense">
                                <input type="hidden" name="return_tab" value="expenses">
                                <input type="hidden" name="expense_id" value="<?= $expId ?>">
                                <div class="ow-form-row three">
                                    <div class="ow-field">
                                        <label>Title</label>
                                        <input type="text" name="title" value="<?= $h($exp['title'] ?? '') ?>" required>
                                    </div>
                                    <div class="ow-field">
                                        <label>Category</label>
                                        <input type="text" name="category" value="<?= $h($exp['category'] ?? '') ?>">
                                    </div>
                                    <div class="ow-field">
                                        <label>Amount (৳)</label>
                                        <input type="number" name="amount" min="0.01" step="0.01" value="<?= $h(number_format($expAmt, 2, '.', '')) ?>" required>
                                    </div>
                                </div>
                                <div class="ow-form-row">
                                    <div class="ow-field">
                                        <label>Expense Date</label>
                                        <input type="date" name="expense_date" value="<?= $h($exp['expense_date'] ?? '') ?>">
                                    </div>
                                    <div class="ow-field">
                                        <label>Notes</label>
                                        <input type="text" name="notes" value="<?= $h($exp['notes'] ?? '') ?>">
                                    </div>
                                </div>
                                <div class="ow-form-actions">
                                    <button type="submit" class="ow-btn sm"><i class="fas fa-floppy-disk"></i> Save Changes</button>
                                </div>
                            </form>
                        </details>
                        <form method="POST" action="<?= $h($orderAction) ?>" onsubmit="return confirm('Delete this expense?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete_expense">
                            <input type="hidden" name="return_tab" value="expenses">
                            <input type="hidden" name="expense_id" value="<?= $expId ?>">
                            <button type="submit" class="ow-link-danger"><i class="fas fa-trash"></i> Delete</button>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ================= CONTRACTS ================= -->
    <?php if ($activeTab === 'contracts'): ?>
    <div class="ow-panel is-active" id="tab-contracts" data-ow-panel="contracts">
        <div class="ow-card">
            <div class="ow-card-head">
                <h2><i class="fas fa-file-signature" style="color:#a78bfa;"></i> Contracts <span class="ow-count"><?= count($contracts) ?></span></h2>
                <span class="ow-head-note"><?= $isAdmin ? 'Create and manage agreements for this order' : 'Review and sign your contract' ?></span>
            </div>

            <?php if ($isAdmin): ?>
            <details class="ow-add" <?= $contracts === [] ? 'open' : '' ?>>
                <summary><i class="fas fa-plus"></i> Create a contract</summary>
                <div class="ow-add-body">
                    <form method="POST" action="<?= $h($orderAction) ?>" class="ow-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add_contract">
                        <input type="hidden" name="return_tab" value="contracts">
                        <div class="ow-form-row three">
                            <div class="ow-field">
                                <label>Contract Title <span style="color:#f87171;">*</span></label>
                                <input type="text" name="title" placeholder="e.g. Website Development Agreement" required>
                            </div>
                            <div class="ow-field">
                                <label>Amount (৳)</label>
                                <input type="number" name="amount" min="0" step="1" placeholder="0">
                            </div>
                            <div class="ow-field">
                                <label>Status</label>
                                <select name="status">
                                    <?php foreach (order_workspace_contract_statuses() as $sk => $sl): ?>
                                    <option value="<?= $h($sk) ?>" <?= $sk === 'draft' ? 'selected' : '' ?>><?= $h($sl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="ow-field">
                            <label>Contract Terms / Content</label>
                            <textarea name="content" rows="5" placeholder="Write the scope, deliverables, payment terms and conditions..."></textarea>
                        </div>
                        <div class="ow-form-actions">
                            <button type="submit" class="ow-btn"><i class="fas fa-plus"></i> Create Contract</button>
                        </div>
                    </form>
                </div>
            </details>
            <?php endif; ?>

            <?php if ($contracts === []): ?>
            <div class="ow-empty">
                <i class="fas fa-file-signature"></i>
                <strong>No contracts yet</strong>
                <span><?= $isAdmin ? 'Create a contract so the customer can review and sign it.' : 'Contracts shared by the team will appear here for review and signing.' ?></span>
            </div>
            <?php else: ?>
            <div class="ow-row-list">
                <?php foreach ($contracts as $ct):
                    $ctId     = (int) $ct['id'];
                    $ctStatus = order_workspace_status_key((string) ($ct['status'] ?? 'draft'));
                    $ctKey    = order_workspace_status_badge_class($ctStatus);
                    $ctAmt    = (float) ($ct['amount'] ?? 0);
                    $ctTs     = ! empty($ct['created_at']) ? strtotime((string) $ct['created_at']) : false;
                    $ctSignedTs = ! empty($ct['signed_at']) ? strtotime((string) $ct['signed_at']) : false;
                    $canSign  = ! $isAdmin && ! in_array($ctStatus, ['signed', 'cancelled'], true);
                ?>
                <div class="ow-row">
                    <div class="ow-row-head">
                        <div>
                            <div class="ow-row-title"><?= $h($ct['title'] ?? 'Contract') ?></div>
                            <div class="ow-row-meta">
                                <span class="ow-badge <?= $h($ctKey) ?>"><?= $h(order_workspace_status_label($ctStatus)) ?></span>
                                <?php if ($ctAmt > 0): ?><span><i class="fas fa-tag"></i> ৳<?= number_format($ctAmt, 0) ?></span><?php endif; ?>
                                <?php if ($ctTs): ?><span><i class="far fa-calendar"></i> <?= $h(date('d M Y', $ctTs)) ?></span><?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php if (! empty($ct['content'])): ?>
                    <div class="ow-contract-content"><?= $h($ct['content']) ?></div>
                    <?php endif; ?>
                    <?php if ($ctStatus === 'signed'): ?>
                    <div class="ow-contract-signed">
                        <i class="fas fa-circle-check"></i> Signed by <?= $h(($ct['signed_by'] ?? '') !== '' ? $ct['signed_by'] : 'Customer') ?><?= $ctSignedTs ? ' on ' . $h(date('d M Y, h:i A', $ctSignedTs)) : '' ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($canSign): ?>
                    <div class="ow-row-actions">
                        <form method="POST" action="<?= $h($orderAction) ?>" onsubmit="return confirm('Accept and sign this contract?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="sign_contract">
                            <input type="hidden" name="return_tab" value="contracts">
                            <input type="hidden" name="contract_id" value="<?= $ctId ?>">
                            <button type="submit" class="ow-btn success sm"><i class="fas fa-signature"></i> Accept &amp; Sign Contract</button>
                        </form>
                    </div>
                    <?php endif; ?>

                    <?php if ($isAdmin): ?>
                    <div class="ow-row-actions">
                        <form method="POST" action="<?= $h($orderAction) ?>" class="ow-inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update_contract_status">
                            <input type="hidden" name="return_tab" value="contracts">
                            <input type="hidden" name="contract_id" value="<?= $ctId ?>">
                            <select name="status">
                                <?php foreach (order_workspace_contract_statuses() as $sk => $sl): ?>
                                <option value="<?= $h($sk) ?>" <?= $ctStatus === $sk ? 'selected' : '' ?>><?= $h($sl) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="ow-btn sm ghost"><i class="fas fa-rotate"></i> Update</button>
                        </form>
                        <details class="ow-row-edit" style="flex:1;margin-top:0;">
                            <summary><i class="fas fa-pen"></i> Edit Contract</summary>
                            <form method="POST" action="<?= $h($orderAction) ?>" class="ow-form">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update_contract">
                                <input type="hidden" name="return_tab" value="contracts">
                                <input type="hidden" name="contract_id" value="<?= $ctId ?>">
                                <div class="ow-form-row three">
                                    <div class="ow-field">
                                        <label>Title</label>
                                        <input type="text" name="title" value="<?= $h($ct['title'] ?? '') ?>" required>
                                    </div>
                                    <div class="ow-field">
                                        <label>Amount (৳)</label>
                                        <input type="number" name="amount" min="0" step="1" value="<?= $h(number_format($ctAmt, 0, '.', '')) ?>">
                                    </div>
                                    <div class="ow-field">
                                        <label>Status</label>
                                        <select name="status">
                                            <?php foreach (order_workspace_contract_statuses() as $sk => $sl): ?>
                                            <option value="<?= $h($sk) ?>" <?= $ctStatus === $sk ? 'selected' : '' ?>><?= $h($sl) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="ow-field">
                                    <label>Contract Terms / Content</label>
                                    <textarea name="content" rows="5"><?= $h($ct['content'] ?? '') ?></textarea>
                                </div>
                                <div class="ow-form-actions">
                                    <button type="submit" class="ow-btn sm"><i class="fas fa-floppy-disk"></i> Save Changes</button>
                                </div>
                            </form>
                        </details>
                        <form method="POST" action="<?= $h($orderAction) ?>" onsubmit="return confirm('Delete this contract?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete_contract">
                            <input type="hidden" name="return_tab" value="contracts">
                            <input type="hidden" name="contract_id" value="<?= $ctId ?>">
                            <button type="submit" class="ow-link-danger"><i class="fas fa-trash"></i> Delete</button>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<script>
(function () {
    /* Legacy hash links (#tab-payments) -> server-side tab URL (?tab=payments) */
    var hash = window.location.hash || '';
    if (/^#tab-[a-z0-9-]+$/i.test(hash)) {
        var hashKey = hash.slice(5).toLowerCase();
        var allowedTabs = <?= json_encode(array_keys($tabs)) ?>;
        var currentTab = <?= json_encode($activeTab) ?>;
        if (allowedTabs.indexOf(hashKey) !== -1 && currentTab !== hashKey) {
            window.location.replace('<?= $h(site_url($basePath)) ?>?tab=' + encodeURIComponent(hashKey));
            return;
        }
    }

    var root = document.getElementById('owWorkspace');
    if (!root) return;

    var tabBar  = document.getElementById('owTabBar');
    var tabPrev = document.getElementById('owTabPrev');
    var tabNext = document.getElementById('owTabNext');
    if (tabBar && tabPrev && tabNext) {
        var updateTabNav = function () {
            var maxScroll = Math.max(0, tabBar.scrollWidth - tabBar.clientWidth);
            tabPrev.disabled = tabBar.scrollLeft <= 2;
            tabNext.disabled = tabBar.scrollLeft >= maxScroll - 2;
            var needsScroll = maxScroll > 4;
            tabPrev.style.display = needsScroll ? 'inline-flex' : 'none';
            tabNext.style.display = needsScroll ? 'inline-flex' : 'none';
        };
        tabPrev.addEventListener('click', function () {
            tabBar.scrollBy({ left: -240, behavior: 'smooth' });
        });
        tabNext.addEventListener('click', function () {
            tabBar.scrollBy({ left: 240, behavior: 'smooth' });
        });
        tabBar.addEventListener('scroll', updateTabNav, { passive: true });
        window.addEventListener('resize', updateTabNav);
        var activeEl = tabBar.querySelector('.ow-tab.is-active');
        if (activeEl && activeEl.scrollIntoView) {
            activeEl.scrollIntoView({ behavior: 'auto', block: 'nearest', inline: 'center' });
        }
        updateTabNav();
    }

    /* Kanban drag & drop */
    var dragId = null;
    root.querySelectorAll('.ow-kanban-card').forEach(function (card) {
        card.addEventListener('dragstart', function (e) {
            dragId = card.getAttribute('data-task-id');
            card.classList.add('is-dragging');
            if (e.dataTransfer) {
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', dragId || '');
            }
        });
        card.addEventListener('dragend', function () {
            card.classList.remove('is-dragging');
        });
    });
    root.querySelectorAll('.ow-kanban-col').forEach(function (col) {
        col.addEventListener('dragover', function (e) {
            e.preventDefault();
            col.classList.add('is-dragover');
        });
        col.addEventListener('dragleave', function () {
            col.classList.remove('is-dragover');
        });
        col.addEventListener('drop', function (e) {
            e.preventDefault();
            col.classList.remove('is-dragover');
            var id = dragId || (e.dataTransfer ? e.dataTransfer.getData('text/plain') : '');
            var status = col.getAttribute('data-status');
            var form = document.getElementById('owKanbanMoveForm');
            if (!id || !status || !form) return;
            form.querySelector('input[name="task_id"]').value = id;
            form.querySelector('input[name="status"]').value = status;
            form.submit();
        });
    });
})();
</script>