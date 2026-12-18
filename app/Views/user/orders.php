<?php
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$stats = is_array($stats ?? null) ? $stats : [];
$counts = is_array($counts ?? null) ? $counts : [];
$totalOrders     = (int) ($stats['total'] ?? count($orders));
$pendingCount    = (int) ($stats['pending'] ?? 0);
$processingCount = (int) ($stats['processing'] ?? 0);
$completedCount  = (int) ($stats['completed'] ?? 0);
$cancelledCount  = (int) ($stats['cancelled'] ?? 0);
$activeCount     = $pendingCount + $processingCount;
$totalSpent      = (float) ($stats['total_spent'] ?? 0);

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
        <div class="up-stat-icon blue"><i class="fas fa-box"></i></div>
        <div>
            <div class="up-stat-label">Total Orders</div>
            <div class="up-stat-value"><?= $totalOrders ?></div>
        </div>
    </div>
    <div class="up-stat">
        <div class="up-stat-icon amber"><i class="fas fa-hourglass-half"></i></div>
        <div>
            <div class="up-stat-label">In Progress</div>
            <div class="up-stat-value"><?= $activeCount ?></div>
        </div>
    </div>
    <div class="up-stat">
        <div class="up-stat-icon green"><i class="fas fa-circle-check"></i></div>
        <div>
            <div class="up-stat-label">Completed</div>
            <div class="up-stat-value"><?= $completedCount ?></div>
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
            <div class="up-orders-empty-icon"><i class="fas fa-box-open"></i></div>
            <h2>No orders yet</h2>
            <p>You haven't placed any service orders yet. Once you place an order, it will appear here with live status and payment updates.</p>
            <a href="<?= $h(site_url('user/services')) ?>" class="up-orders-empty-btn"><i class="fas fa-concierge-bell"></i> Browse Services</a>
        </div>
    </div>
<?php else: ?>
    <div class="up-orders-toolbar">
        <div class="up-orders-search">
            <i class="fas fa-search"></i>
            <input type="text" id="upOrdersSearch" placeholder="Search by order ID, service, package or transaction..." autocomplete="off">
        </div>
        <div class="up-orders-filters" id="upOrdersFilters">
            <button type="button" class="up-orders-pill active" data-filter="all">All <span><?= $totalOrders ?></span></button>
            <button type="button" class="up-orders-pill" data-filter="pending">Pending <span><?= $pendingCount ?></span></button>
            <button type="button" class="up-orders-pill" data-filter="processing">Processing <span><?= $processingCount ?></span></button>
            <button type="button" class="up-orders-pill" data-filter="completed">Completed <span><?= $completedCount ?></span></button>
            <button type="button" class="up-orders-pill" data-filter="cancelled">Cancelled <span><?= $cancelledCount ?></span></button>
        </div>
    </div>

    <div class="up-orders-results-bar">
        <span id="upOrdersCount">Showing <?= $totalOrders ?> <?= $totalOrders === 1 ? 'order' : 'orders' ?></span>
        <span class="up-orders-secure"><i class="fas fa-shield-halved"></i> All payments are securely processed</span>
    </div>

    <div class="up-card up-orders-card">
        <div class="up-card-head">
            <h2>Order History <span class="up-orders-count-badge"><?= $totalOrders ?></span></h2>
        </div>
        <div class="up-table-wrap">
            <table class="up-table up-orders-table" id="upOrdersTable">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Service</th>
                        <th>Payment</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o):
                        $orderStatus       = (string) ($o['order_status'] ?? 'pending');
                        $paymentStatus     = (string) ($o['payment_status'] ?? 'unpaid');
                        $orderStatusKey    = $badgeClass($orderStatus);
                        $paymentStatusKey  = $badgeClass($paymentStatus);
                        $filterStatusKey   = $orderStatusKey === 'confirmed' ? 'processing' : $orderStatusKey;
                        $createdTs         = ! empty($o['created_at']) ? strtotime((string) $o['created_at']) : false;
                        $orderCounts       = $counts[(int) $o['id']] ?? ['tasks' => 0, 'tasks_done' => 0, 'extras' => 0, 'extras_pending' => 0, 'invoices' => 0];
                        $searchText        = strtolower(trim(
                            '#' . (int) $o['id'] . ' ' .
                            ($o['project_title'] ?? '') . ' ' .
                            ($o['service_name'] ?? '') . ' ' .
                            ($o['package_name'] ?? '') . ' ' .
                            ($o['transaction_id'] ?? '') . ' ' .
                            ($o['payment_method'] ?? '') . ' ' .
                            ($o['order_status'] ?? '') . ' ' .
                            ($o['payment_status'] ?? '') . ' ' .
                            ($o['order_details'] ?? '')
                        ));
                    ?>
                    <tr class="up-order-row" data-status="<?= $h($filterStatusKey) ?>" data-search="<?= $h($searchText) ?>">
                        <td>
                            <a href="<?= $h(site_url('user/orders/' . (int) $o['id'])) ?>" class="up-order-id">#<?= (int) $o['id'] ?></a>
                            <div class="up-order-date"><i class="far fa-clock"></i> <?= $h($createdTs ? date('d M Y, h:i A', $createdTs) : '-') ?></div>
                        </td>
                        <td>
                            <div class="up-order-service">
                                <div class="up-order-service-icon"><i class="fas fa-briefcase"></i></div>
                                <div>
                                    <a href="<?= $h(site_url('user/orders/' . (int) $o['id'])) ?>" class="up-strong up-order-service-link"><?= $h($o['service_name'] ?? '-') ?></a>
                                    <?php if (! empty($o['project_title'])): ?>
                                    <div class="up-sub"><i class="fas fa-diagram-project"></i> <?= $h($o['project_title']) ?></div>
                                    <?php endif ?>
                                    <?php if (! empty($o['package_name'])): ?>
                                    <div class="up-sub"><i class="fas fa-layer-group"></i> <?= $h($o['package_name']) ?></div>
                                    <?php endif ?>
                                    <?php if (! empty($o['order_details'])): ?>
                                    <div class="up-order-details"><?= $h(mb_strimwidth((string) $o['order_details'], 0, 70, '...')) ?></div>
                                    <?php endif ?>
                                    <?php if ($orderCounts['tasks'] > 0 || $orderCounts['extras'] > 0 || ($orderCounts['invoices'] ?? 0) > 0): ?>
                                    <div class="up-order-work-meta">
                                        <?php if ($orderCounts['tasks'] > 0): ?>
                                        <span><i class="fas fa-list-check"></i> <?= (int) $orderCounts['tasks_done'] ?>/<?= (int) $orderCounts['tasks'] ?> tasks</span>
                                        <?php endif ?>
                                        <?php if ($orderCounts['extras'] > 0): ?>
                                        <span><i class="fas fa-circle-plus"></i> <?= (int) $orderCounts['extras'] ?> extras</span>
                                        <?php endif ?>
                                        <?php if (($orderCounts['invoices'] ?? 0) > 0): ?>
                                        <span><i class="fas fa-file-invoice"></i> <?= (int) $orderCounts['invoices'] ?> invoices</span>
                                        <?php endif ?>
                                    </div>
                                    <?php endif ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="up-order-pay">
                                <span class="up-order-pay-method"><?= $h(($o['payment_method'] ?? '') !== '' ? $o['payment_method'] : '—') ?></span>
                                <span class="up-badge <?= $h($paymentStatusKey) ?>"><?= $h($statusLabel($paymentStatus)) ?></span>
                                <?php if (! empty($o['transaction_id'])): ?>
                                <span class="up-sub">TXN: <?= $h($o['transaction_id']) ?></span>
                                <?php endif ?>
                            </div>
                        </td>
                        <td>
                            <div class="up-order-amount">৳<?= number_format((float) ($o['package_price'] ?? 0), 0) ?></div>
                        </td>
                        <td>
                            <span class="up-badge <?= $h($orderStatusKey) ?>"><i class="fas fa-circle" style="font-size:6px;"></i> <?= $h($statusLabel($orderStatus)) ?></span>
                        </td>
                        <td style="text-align: right;">
                            <a href="<?= $h(site_url('user/orders/' . (int) $o['id'])) ?>" class="up-order-open" title="Open order workspace">
                                Manage <i class="fas fa-arrow-right"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
            <div class="up-orders-no-results" id="upOrdersNoResults" hidden>
                <i class="fas fa-magnifying-glass"></i>
                <strong>No matching orders</strong>
                <span>Try a different search or filter.</span>
            </div>
        </div>
    </div>

    <script>
    (function() {
        var searchInput = document.getElementById('upOrdersSearch');
        var pills = Array.prototype.slice.call(document.querySelectorAll('#upOrdersFilters .up-orders-pill'));
        var rows = Array.prototype.slice.call(document.querySelectorAll('#upOrdersTable tbody tr.up-order-row'));
        var countEl = document.getElementById('upOrdersCount');
        var noResults = document.getElementById('upOrdersNoResults');
        if (!rows.length) return;

        var activeFilter = 'all';

        function applyFilters() {
            var query = searchInput ? searchInput.value.trim().toLowerCase() : '';
            var visible = 0;
            rows.forEach(function(row) {
                var status = row.getAttribute('data-status') || '';
                var search = row.getAttribute('data-search') || '';
                var matchesFilter = activeFilter === 'all' || status === activeFilter;
                var matchesQuery = query === '' || search.indexOf(query) !== -1;
                var show = matchesFilter && matchesQuery;
                row.style.display = show ? '' : 'none';
                if (show) visible++;
            });
            if (countEl) {
                countEl.textContent = 'Showing ' + visible + ' of ' + rows.length + ' ' + (rows.length === 1 ? 'order' : 'orders');
            }
            if (noResults) noResults.hidden = visible !== 0;
        }

        if (searchInput) searchInput.addEventListener('input', applyFilters);
        pills.forEach(function(pill) {
            pill.addEventListener('click', function() {
                pills.forEach(function(p) { p.classList.remove('active'); });
                pill.classList.add('active');
                activeFilter = pill.getAttribute('data-filter') || 'all';
                applyFilters();
            });
        });
    })();
    </script>
<?php endif ?>
