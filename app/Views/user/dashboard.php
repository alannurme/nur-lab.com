<?php
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$recent = array_slice($orders, 0, 5);
$displayName = trim((string) ($user['full_name'] ?? '')) ?: (string) ($user['username'] ?? 'User');
$username    = trim((string) ($user['username'] ?? ''));
$email       = trim((string) ($user['email'] ?? ''));
$avatar      = trim((string) ($user['avatar'] ?? ''));
$avatarUrl   = $avatar !== '' ? media_url($avatar) : '';
$initial     = strtoupper(mb_substr($displayName, 0, 1));
$memberSince = ! empty($user['created_at']) ? date('d M Y', strtotime((string) $user['created_at'])) : '';
$badgeClass = static function (string $status): string {
    $s = strtolower(trim($status));
    if ($s === 'confirmed') {
        $s = 'processing';
    }
    return $s !== '' ? $s : 'pending';
};
$statusLabel = static function (string $status): string {
    $s = strtolower(trim($status));
    if ($s === 'confirmed') {
        $s = 'processing';
    }
    return $s !== '' ? ucwords(str_replace(['_', '-'], ' ', $s)) : 'Pending';
};

$completionFields = [
    'avatar', 'full_name', 'phone', 'country', 'city', 'present_address',
    'billing_country', 'billing_city', 'billing_address',
];
$filledCount = 0;
foreach ($completionFields as $completionField) {
    if (trim((string) ($user[$completionField] ?? '')) !== '') {
        $filledCount++;
    }
}
$completion = (int) round(($filledCount / max(1, count($completionFields))) * 100);

$totalOrders = (int) ($stats['total'] ?? count($orders));
$activeOrders = (int) ($stats['pending'] ?? 0) + (int) ($stats['processing'] ?? 0);
$statusRows  = [
    ['label' => 'Pending',    'count' => (int) ($stats['pending'] ?? 0),    'class' => 'amber'],
    ['label' => 'Processing', 'count' => (int) ($stats['processing'] ?? 0), 'class' => 'blue'],
    ['label' => 'Completed',  'count' => (int) ($stats['completed'] ?? 0),  'class' => 'green'],
    ['label' => 'Cancelled',  'count' => (int) ($stats['cancelled'] ?? 0),  'class' => 'red'],
];

$services = is_array($services ?? null) ? $services : [];
$tools    = is_array($tools ?? null) ? $tools : [];
$saasServices = is_array($saasServices ?? null) ? $saasServices : [];
$servicePlaceholder = 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&q=80&w=800';

$resourceOrders       = is_array($resourceOrders ?? null) ? $resourceOrders : [];
$resourceStats        = is_array($resourceStats ?? null) ? $resourceStats : [];
$resources            = is_array($resources ?? null) ? $resources : [];
$recentResourceOrders = array_slice($resourceOrders, 0, 5);
$resTotal             = (int) ($resourceStats['total'] ?? count($resourceOrders));
$resPaid              = (int) ($resourceStats['paid'] ?? 0);
$resPending           = (int) ($resourceStats['pending'] ?? 0);
$resCancelled         = (int) ($resourceStats['cancelled'] ?? 0);
$resSpent             = (float) ($resourceStats['spent'] ?? 0);
$resLicenses          = (int) ($resourceStats['licenses'] ?? 0);
$resActiveLicenses    = (int) ($resourceStats['active_licenses'] ?? 0);
$resStatusRows = [
    ['label' => 'Paid / Completed', 'count' => $resPaid,      'class' => 'green'],
    ['label' => 'Pending',          'count' => $resPending,   'class' => 'amber'],
    ['label' => 'Cancelled',        'count' => $resCancelled, 'class' => 'red'],
];

$supportEmail   = (string) setting('site_email', '');
$supportPhone   = (string) setting('site_phone', '');
$supportAddress = (string) setting('site_address', '');
$normalizeIcon = static function (string $icon): string {
    $icon = trim($icon);
    if ($icon === '') {
        return 'fas fa-rocket';
    }
    if (! str_contains($icon, 'fas ') && ! str_contains($icon, 'fab ') && ! str_contains($icon, 'far ')) {
        return 'fas ' . $icon;
    }
    return $icon;
};
$quickLinks = [
    ['My Orders', 'user/orders', 'fa-box', 'Track your service orders', false],
    ['Resources', 'user/resources', 'fa-cubes', 'Premium digital resources', false],
    ['My Resource Orders', 'user/resource-orders', 'fa-key', 'Purchases & license keys', false],
    ['Browse Services', 'user/services', 'fa-concierge-bell', 'Explore all services', false],
    ['Free Tools', 'user/tools', 'fa-tools', 'Utilities & resources', false],
    ['SaaS Service', 'user/saas-service', 'fa-rocket', 'Open our SaaS products', false],
    ['Password Manager', 'user/passwords', 'fa-key', 'Credentials assigned to you', false],
    ['Live Meetings', 'user/meetings', 'fa-video', 'Your scheduled sessions', false],
    ['Profile Settings', 'user/profile', 'fa-user-gear', 'Update your details', false],
    ['Visit Website', '/', 'fa-globe', 'Back to NUR LAB', true],
];
?>
<style>
.up-recent-item { text-decoration: none; color: inherit; }
.up-recent-open { width: 26px; height: 26px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; background: rgba(255,255,255,0.05); color: #8b8f98; font-size: 10px; flex-shrink: 0; transition: background 0.16s ease, color 0.16s ease; }
.up-recent-item:hover .up-recent-open { background: rgba(220,38,38,0.14); color: #f87171; }
.up-quick-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: 8px; }
.up-quick-item { display: flex; align-items: center; gap: 10px; padding: 8px 12px; border-radius: 11px; background: #0f1013; border: 1px solid var(--up-border); text-decoration: none; transition: border-color 0.16s ease, transform 0.16s ease; }
.up-quick-item:hover { border-color: rgba(220, 38, 38, 0.35); transform: translateY(-1px); }
.up-quick-icon { width: 32px; height: 32px; border-radius: 9px; display: flex; align-items: center; justify-content: center; background: rgba(220, 38, 38, 0.12); color: #f87171; font-size: 13px; flex-shrink: 0; }
.up-quick-body { min-width: 0; }
.up-quick-label { display: block; font-size: 12.5px; font-weight: 600; color: #fff; line-height: 1.3; }
.up-quick-sub { display: block; font-size: 10.5px; color: var(--up-muted); margin-top: 1px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.up-dash-saas-list { display: flex; flex-direction: column; gap: 10px; }
.up-dash-saas-item { display: flex; align-items: center; gap: 12px; padding: 12px 13px; border-radius: 12px; background: #0f1013; border: 1px solid var(--up-border); text-decoration: none; transition: border-color 0.16s ease, transform 0.16s ease; }
.up-dash-saas-item:hover { border-color: rgba(139, 92, 246, 0.4); transform: translateY(-1px); }
.up-dash-saas-icon { width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; background: rgba(139, 92, 246, 0.14); color: #a78bfa; font-size: 15px; flex-shrink: 0; }
.up-dash-saas-body { min-width: 0; flex: 1; }
.up-dash-saas-title { display: block; font-size: 13px; font-weight: 600; color: #fff; line-height: 1.35; }
.up-dash-saas-desc { display: block; font-size: 11px; color: var(--up-muted); margin-top: 2px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.up-dash-saas-arrow { font-size: 11px; color: #8b8f98; flex-shrink: 0; }
@media (max-width: 1100px) {
    .up-quick-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 768px) {
    .up-quick-grid { grid-template-columns: 1fr; }
}
html[data-theme="light"] .up-quick-item,
html[data-theme="light"] .up-dash-saas-item { background: #ffffff; border-color: #e2e8f0; box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04); }
html[data-theme="light"] .up-quick-item:hover,
html[data-theme="light"] .up-dash-saas-item:hover { background: #f8fafc; border-color: #cbd5e1; }
html[data-theme="light"] .up-quick-label,
html[data-theme="light"] .up-dash-saas-title { color: #0f172a; }
html[data-theme="light"] .up-recent-open { background: #f1f5f9; color: #64748b; }
.up-stats-secondary { margin-top: 14px; }
.up-res-icon { background: rgba(139, 92, 246, 0.14); color: #a78bfa; }
.up-res-card .up-card-head { margin-bottom: 12px; }
.up-res-order-item:hover { border-color: rgba(139, 92, 246, 0.35); }
.up-res-license-note { display: flex; align-items: center; gap: 7px; flex-wrap: wrap; margin-top: 8px; font-size: 11px; color: var(--up-muted); }
.up-res-license-note i { color: #fbbf24; font-size: 10px; }
.up-res-license-note code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 11px; color: #e5e7eb; background: rgba(255,255,255,0.05); border: 1px solid var(--up-border); padding: 3px 7px; border-radius: 6px; }
.up-res-download { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 600; text-decoration: none; color: #4ade80; background: rgba(74, 222, 128, 0.12); border: 1px solid rgba(74, 222, 128, 0.25); transition: background 0.16s ease; }
.up-res-download:hover { background: rgba(74, 222, 128, 0.2); color: #86efac; }
.up-res-license-box { margin-top: 2px; padding: 11px 12px; border-radius: 11px; background: #0f1013; border: 1px solid var(--up-border); display: flex; flex-direction: column; gap: 8px; }
.up-res-license-box > div { display: flex; align-items: center; justify-content: space-between; gap: 10px; font-size: 12px; color: var(--up-muted); }
.up-res-license-box span { display: inline-flex; align-items: center; gap: 7px; }
.up-res-license-box strong { color: #fff; font-weight: 700; }
.up-dash-resource-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
.up-dash-res-license { display: inline-flex; align-items: center; gap: 5px; padding: 4px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 600; white-space: nowrap; }
.up-dash-res-license.on { color: #4ade80; background: rgba(74, 222, 128, 0.12); border: 1px solid rgba(74, 222, 128, 0.25); }
.up-dash-res-license.off { color: #9ca3af; background: rgba(255, 255, 255, 0.05); border: 1px solid var(--up-border); }
@media (max-width: 1100px) {
    .up-dash-resource-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 600px) {
    .up-dash-resource-grid { grid-template-columns: 1fr; }
}
html[data-theme="light"] .up-res-license-note code { color: #0f172a; background: #f1f5f9; border-color: #e2e8f0; }
html[data-theme="light"] .up-res-license-box { background: #f8fafc; border-color: #e2e8f0; }
html[data-theme="light"] .up-res-license-box strong { color: #0f172a; }
html[data-theme="light"] .up-dash-res-license.off { color: #475569; background: #f1f5f9; border-color: #cbd5e1; }
html[data-theme="light"] .up-res-download { color: #15803d; background: #dcfce7; border-color: #86efac; }
</style>

<div class="up-dash-hero">
    <div class="up-dash-hero-main">
        <div class="up-dash-avatar">
            <?php if ($avatarUrl !== ''): ?>
                <img src="<?= $h($avatarUrl) ?>" alt="Profile photo">
            <?php else: ?>
                <span><?= $h($initial) ?></span>
            <?php endif; ?>
        </div>
        <div class="up-dash-hero-info">
            <h2>Welcome back, <?= $h($displayName) ?></h2>
            <p>
                <?php if ($username !== ''): ?>
                <span><i class="fas fa-at"></i> <?= $h($username) ?></span>
                <span>&middot;</span>
                <?php endif; ?>
                <span><i class="fas fa-envelope"></i> <?= $h($email) ?></span>
                <?php if ($memberSince !== ''): ?>
                <span>&middot;</span>
                <span><i class="fas fa-calendar-days"></i> Member since <?= $h($memberSince) ?></span>
                <?php endif; ?>
            </p>
            <div class="up-dash-progress">
                <div class="up-dash-progress-head">
                    <span>Profile completeness</span>
                    <strong><?= $completion ?>%</strong>
                </div>
                <div class="up-dash-progress-bar"><span style="width: <?= $completion ?>%;"></span></div>
            </div>
        </div>
    </div>
    <div class="up-dash-hero-actions">
        <a href="<?= $h(site_url('user/profile')) ?>" class="up-dash-btn"><i class="fas fa-user-pen"></i> Edit Profile</a>
        <a href="<?= $h(site_url('user/orders')) ?>" class="up-dash-btn"><i class="fas fa-box"></i> My Orders</a>
        <a href="<?= $h(site_url('user/resources')) ?>" class="up-dash-btn"><i class="fas fa-cubes"></i> Resources</a>
        <a href="<?= $h(site_url('user/services')) ?>" class="up-dash-btn primary"><i class="fas fa-concierge-bell"></i> Browse Services</a>
    </div>
</div>

<div class="up-stats">
    <div class="up-stat">
        <div class="up-stat-icon blue"><i class="fas fa-box"></i></div>
        <div>
            <div class="up-stat-label">Total Orders</div>
            <div class="up-stat-value"><?= (int) $stats['total'] ?></div>
        </div>
    </div>
    <div class="up-stat">
        <div class="up-stat-icon amber"><i class="fas fa-clock"></i></div>
        <div>
            <div class="up-stat-label">Active Orders</div>
            <div class="up-stat-value" title="Pending &amp; processing orders"><?= $activeOrders ?></div>
        </div>
    </div>
    <div class="up-stat">
        <div class="up-stat-icon green"><i class="fas fa-circle-check"></i></div>
        <div>
            <div class="up-stat-label">Completed</div>
            <div class="up-stat-value"><?= (int) $stats['completed'] ?></div>
        </div>
    </div>
    <div class="up-stat">
        <div class="up-stat-icon red"><i class="fas fa-wallet"></i></div>
        <div>
            <div class="up-stat-label">Total Spent</div>
            <div class="up-stat-value">৳<?= number_format((float) $stats['total_spent'], 0) ?></div>
        </div>
    </div>
</div>

<div class="up-stats up-stats-secondary">
    <div class="up-stat">
        <div class="up-stat-icon blue"><i class="fas fa-cubes"></i></div>
        <div>
            <div class="up-stat-label">Resource Orders</div>
            <div class="up-stat-value"><?= $resTotal ?></div>
        </div>
    </div>
    <div class="up-stat">
        <div class="up-stat-icon green"><i class="fas fa-circle-check"></i></div>
        <div>
            <div class="up-stat-label">Purchased Resources</div>
            <div class="up-stat-value" title="Paid or completed resource orders"><?= $resPaid ?></div>
        </div>
    </div>
    <div class="up-stat">
        <div class="up-stat-icon amber"><i class="fas fa-key"></i></div>
        <div>
            <div class="up-stat-label">Active Licenses</div>
            <div class="up-stat-value" title="<?= $resLicenses ?> license(s) issued"><?= $resActiveLicenses ?></div>
        </div>
    </div>
    <div class="up-stat">
        <div class="up-stat-icon red"><i class="fas fa-wallet"></i></div>
        <div>
            <div class="up-stat-label">Resource Spend</div>
            <div class="up-stat-value">৳<?= number_format($resSpent, 0) ?></div>
        </div>
    </div>
</div>

<div class="up-dash-grid">
        <div class="up-card up-recent-card">
            <div class="up-card-head">
                <h2><i class="fas fa-clock-rotate-left" style="color:#38bdf8;margin-right:6px;"></i>Recent Orders</h2>
                <a href="<?= $h(site_url('user/orders')) ?>" class="up-recent-viewall">View all <i class="fas fa-arrow-right"></i></a>
            </div>
            <?php if (empty($recent)): ?>
                <div class="up-recent-empty">
                    <div class="up-recent-empty-icon"><i class="fas fa-box-open"></i></div>
                    <strong>No recent orders</strong>
                    <span>You haven't placed any orders yet. <a href="<?= $h(site_url('user/services')) ?>">Browse our services</a> to get started.</span>
                </div>
            <?php else: ?>
                <div class="up-recent-list">
                    <?php foreach ($recent as $o):
                        $orderStatus   = (string) ($o['order_status'] ?? 'pending');
                        $paymentStatus = (string) ($o['payment_status'] ?? 'unpaid');
                        $createdTs     = ! empty($o['created_at']) ? strtotime((string) $o['created_at']) : false;
                        $details       = trim((string) ($o['order_details'] ?? ''));
                        $orderUrl      = site_url('user/orders/' . (int) $o['id']);
                    ?>
                    <a href="<?= $h($orderUrl) ?>" class="up-recent-item">
                        <div class="up-recent-icon"><i class="fas fa-receipt"></i></div>
                        <div class="up-recent-main">
                            <div class="up-recent-top">
                                <div class="up-recent-title-wrap">
                                    <span class="up-recent-service"><?= $h($o['service_name'] ?? '-') ?></span>
                                    <span class="up-recent-id">#<?= (int) $o['id'] ?></span>
                                </div>
                                <span class="up-recent-price">৳<?= number_format((float) ($o['package_price'] ?? 0), 0) ?></span>
                            </div>
                            <div class="up-recent-meta">
                                <?php if (! empty($o['package_name'])): ?>
                                <span><i class="fas fa-layer-group"></i> <?= $h($o['package_name']) ?></span>
                                <?php endif ?>
                                <span><i class="far fa-clock"></i> <?= $h($createdTs ? date('d M Y, h:i A', $createdTs) : '-') ?></span>
                                <?php if (! empty($o['payment_method'])): ?>
                                <span><i class="fas fa-credit-card"></i> <?= $h($o['payment_method']) ?></span>
                                <?php endif ?>
                            </div>
                            <?php if ($details !== ''): ?>
                            <p class="up-recent-desc"><?= $h(mb_strimwidth($details, 0, 90, '...')) ?></p>
                            <?php endif ?>
                            <div class="up-recent-badges">
                                <span class="up-badge <?= $h($badgeClass($orderStatus)) ?>"><i class="fas fa-circle" style="font-size:6px;"></i> <?= $h($statusLabel($orderStatus)) ?></span>
                                <span class="up-badge <?= $h($badgeClass($paymentStatus)) ?>"><?= $h($statusLabel($paymentStatus)) ?></span>
                            </div>
                        </div>
                        <span class="up-recent-open" title="Open order workspace"><i class="fas fa-arrow-right"></i></span>
                    </a>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>

        <div class="up-card">
            <div class="up-card-head">
                <h2><i class="fas fa-chart-simple" style="color:#38bdf8;margin-right:6px;"></i>Order Status Overview</h2>
                <a href="<?= $h(site_url('user/orders')) ?>">Details</a>
            </div>
            <div class="up-dash-status-list">
                <?php foreach ($statusRows as $row):
                    $pct = $totalOrders > 0 ? (int) round(($row['count'] / $totalOrders) * 100) : 0;
                ?>
                <div class="up-dash-status-row">
                    <div class="up-dash-status-head">
                        <span><i class="up-dash-status-dot <?= $h($row['class']) ?>"></i><?= $h($row['label']) ?></span>
                        <strong><?= (int) $row['count'] ?></strong>
                    </div>
                    <div class="up-dash-status-bar"><span class="<?= $h($row['class']) ?>" style="width: <?= $pct ?>%;"></span></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="up-card up-res-card">
            <div class="up-card-head">
                <h2><i class="fas fa-cubes" style="color:#a78bfa;margin-right:6px;"></i>Recent Resource Orders</h2>
                <a href="<?= $h(site_url('user/resource-orders')) ?>" class="up-recent-viewall">View all <i class="fas fa-arrow-right"></i></a>
            </div>
            <?php if (empty($recentResourceOrders)): ?>
                <div class="up-recent-empty">
                    <div class="up-recent-empty-icon"><i class="fas fa-cubes"></i></div>
                    <strong>No resource orders yet</strong>
                    <span>You haven't purchased any digital resources yet. <a href="<?= $h(site_url('user/resources')) ?>">Browse resources</a> to get started.</span>
                </div>
            <?php else: ?>
                <div class="up-recent-list">
                    <?php foreach ($recentResourceOrders as $ro):
                        $roOrderStatus   = (string) ($ro['order_status'] ?? 'pending');
                        $roPaymentStatus = (string) ($ro['payment_status'] ?? 'pending');
                        $roCreatedTs     = ! empty($ro['created_at']) ? strtotime((string) $ro['created_at']) : false;
                        $roLicense       = (! empty($ro['license']) && is_array($ro['license'])) ? $ro['license'] : null;
                        $roPaid          = strtolower($roPaymentStatus) === 'paid';
                        $roDownloadUrl   = (string) ($ro['download_url'] ?? '');
                        if ($roDownloadUrl === '' && $roPaid) {
                            $roDownloadUrl = function_exists('resource_order_download_url')
                                ? resource_order_download_url($ro)
                                : resource_download_url((string) ($ro['resource_url'] ?? ''));
                        }
                        $roResourceUrl   = site_url('user/resource/' . (int) ($ro['resource_id'] ?? 0));
                    ?>
                    <div class="up-recent-item up-res-order-item">
                        <div class="up-recent-icon up-res-icon"><i class="fas fa-cube"></i></div>
                        <div class="up-recent-main">
                            <div class="up-recent-top">
                                <div class="up-recent-title-wrap">
                                    <a href="<?= $h($roResourceUrl) ?>" class="up-recent-service"><?= $h($ro['resource_name'] ?? '-') ?></a>
                                    <span class="up-recent-id">#<?= (int) ($ro['id'] ?? 0) ?></span>
                                </div>
                                <span class="up-recent-price">৳<?= number_format((float) ($ro['price'] ?? 0), 0) ?></span>
                            </div>
                            <div class="up-recent-meta">
                                <span><i class="far fa-clock"></i> <?= $h($roCreatedTs ? date('d M Y, h:i A', $roCreatedTs) : '-') ?></span>
                                <span><i class="fas fa-<?= (int) ($ro['license_enabled'] ?? 0) === 1 ? 'key' : 'lock-open' ?>"></i> <?= (int) ($ro['license_enabled'] ?? 0) === 1 ? 'License included' : 'No license' ?></span>
                                <?php if (! empty($ro['payment_method'])): ?>
                                <span><i class="fas fa-credit-card"></i> <?= $h($ro['payment_method']) ?></span>
                                <?php endif ?>
                            </div>
                            <?php if ($roLicense && ! empty($roLicense['license_key'])): ?>
                            <div class="up-res-license-note">
                                <i class="fas fa-key"></i>
                                <code><?= $h($roLicense['license_key']) ?></code>
                                <span class="up-badge <?= $h($badgeClass((string) ($roLicense['status'] ?? 'active'))) ?>"><?= $h($statusLabel((string) ($roLicense['status'] ?? 'active'))) ?></span>
                            </div>
                            <?php endif ?>
                            <div class="up-recent-badges">
                                <span class="up-badge <?= $h($badgeClass($roOrderStatus)) ?>"><i class="fas fa-circle" style="font-size:6px;"></i> <?= $h($statusLabel($roOrderStatus)) ?></span>
                                <span class="up-badge <?= $h($badgeClass($roPaymentStatus)) ?>"><?= $h($statusLabel($roPaymentStatus)) ?></span>
                                <?php if ($roDownloadUrl !== ''): ?>
                                <a href="<?= $h($roDownloadUrl) ?>" target="_blank" rel="noopener" class="up-res-download"><i class="fas fa-download"></i> Download</a>
                                <?php endif ?>
                            </div>
                        </div>
                        <a href="<?= $h($roResourceUrl) ?>" class="up-recent-open" title="View resource"><i class="fas fa-arrow-right"></i></a>
                    </div>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>

        <div class="up-card">
            <div class="up-card-head">
                <h2><i class="fas fa-key" style="color:#fbbf24;margin-right:6px;"></i>Resource Order Status</h2>
                <a href="<?= $h(site_url('user/resource-orders')) ?>">Details</a>
            </div>
            <div class="up-dash-status-list">
                <?php foreach ($resStatusRows as $row):
                    $pct = $resTotal > 0 ? (int) round(($row['count'] / $resTotal) * 100) : 0;
                ?>
                <div class="up-dash-status-row">
                    <div class="up-dash-status-head">
                        <span><i class="up-dash-status-dot <?= $h($row['class']) ?>"></i><?= $h($row['label']) ?></span>
                        <strong><?= (int) $row['count'] ?></strong>
                    </div>
                    <div class="up-dash-status-bar"><span class="<?= $h($row['class']) ?>" style="width: <?= $pct ?>%;"></span></div>
                </div>
                <?php endforeach ?>
                <div class="up-res-license-box">
                    <div><span><i class="fas fa-key"></i> Licenses issued</span><strong><?= $resLicenses ?></strong></div>
                    <div><span><i class="fas fa-circle-check"></i> Active licenses</span><strong><?= $resActiveLicenses ?></strong></div>
                </div>
            </div>
        </div>

        <div class="up-card">
            <div class="up-card-head">
                <h2><i class="fas fa-star" style="color:#fbbf24;margin-right:6px;"></i>Recommended Services</h2>
                <a href="<?= $h(site_url('user/services')) ?>">View all <i class="fas fa-arrow-right"></i></a>
            </div>
            <?php if (empty($services)): ?>
                <div class="up-empty">
                    <i class="fas fa-concierge-bell"></i>
                    No services are available right now.
                </div>
            <?php else: ?>
                <div class="up-dash-service-grid">
                    <?php foreach ($services as $service):
                        $isExt = ! empty($service['external_url']);
                        $link  = $isExt ? (string) $service['external_url'] : site_url('user/service/' . ($service['slug'] ?: $service['id']));
                        $target = $isExt ? ' target="_blank" rel="noopener"' : '';
                        $img   = ! empty($service['image']) ? media_url($service['image']) : $servicePlaceholder;
                        $price = (float) ($service['price'] ?? 0);
                        $priceDisplay = $isExt ? 'Visit Site' : ($price > 0 ? '৳' . number_format($price, 0) : 'Free');
                    ?>
                    <a href="<?= $h($link) ?>"<?= $target ?> class="up-dash-service">
                        <div class="up-dash-service-thumb">
                            <img src="<?= $h($img) ?>" alt="<?= $h($service['title'] ?? '') ?>" loading="lazy">
                            <span class="up-dash-service-cat"><?= $h($service['category'] ?: 'Service') ?></span>
                        </div>
                        <div class="up-dash-service-body">
                            <span class="up-dash-service-title"><?= $h($service['title'] ?? '') ?></span>
                            <div class="up-dash-service-foot">
                                <span class="up-dash-service-price"><?= $isExt ? 'External' : 'From' ?><strong><?= $h($priceDisplay) ?></strong></span>
                                <span class="up-dash-service-arrow"><i class="fas <?= $isExt ? 'fa-external-link-alt' : 'fa-arrow-right' ?>"></i></span>
                            </div>
                        </div>
                    </a>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>

        <div class="up-card">
            <div class="up-card-head">
                <h2><i class="fas fa-bolt" style="color:#fbbf24;margin-right:6px;"></i>Quick Access</h2>
            </div>
            <div class="up-quick-grid">
                <?php foreach ($quickLinks as [$label, $path, $icon, $sub, $external]): ?>
                <a href="<?= $h(site_url($path)) ?>" class="up-quick-item"<?= $external ? ' target="_blank" rel="noopener"' : '' ?>>
                    <span class="up-quick-icon"><i class="fas <?= $h($icon) ?>"></i></span>
                    <span class="up-quick-body">
                        <span class="up-quick-label"><?= $h($label) ?></span>
                        <span class="up-quick-sub"><?= $h($sub) ?></span>
                    </span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="up-card">
            <div class="up-card-head">
                <h2><i class="fas fa-rocket" style="color:#a78bfa;margin-right:6px;"></i>SaaS Services</h2>
                <a href="<?= $h(site_url('user/saas-service')) ?>">View all <i class="fas fa-arrow-right"></i></a>
            </div>
            <?php if (empty($saasServices)): ?>
                <div class="up-empty">
                    <i class="fas fa-rocket"></i>
                    No SaaS Service available right now.
                </div>
            <?php else: ?>
                <div class="up-dash-saas-list">
                    <?php foreach ($saasServices as $saas):
                        $saasUrl = trim((string) ($saas['website_url'] ?? ''));
                        if ($saasUrl === '') {
                            continue;
                        }
                        $saasIcon = $normalizeIcon((string) ($saas['icon'] ?? ''));
                        $saasDesc = trim((string) ($saas['short_description'] ?? ''));
                        if ($saasDesc === '') {
                            $saasDesc = 'External SaaS service. Click to open the website.';
                        }
                    ?>
                    <a href="<?= $h($saasUrl) ?>" target="_blank" rel="noopener" class="up-dash-saas-item">
                        <span class="up-dash-saas-icon"><i class="<?= $h($saasIcon) ?>"></i></span>
                        <span class="up-dash-saas-body">
                            <span class="up-dash-saas-title"><?= $h($saas['title'] ?? '') ?></span>
                            <span class="up-dash-saas-desc"><?= $h($saasDesc) ?></span>
                        </span>
                        <i class="fas fa-external-link-alt up-dash-saas-arrow"></i>
                    </a>
                    <?php endforeach; ?>
                </div>
            <?php endif ?>
        </div>

        <div class="up-card">
            <div class="up-card-head">
                <h2><i class="fas fa-headset" style="color:#4ade80;margin-right:6px;"></i>Need Help?</h2>
            </div>
            <div class="up-dash-support-list">
                <?php if ($supportEmail !== ''): ?>
                <a href="mailto:<?= $h($supportEmail) ?>" class="up-dash-support-item">
                    <span class="up-dash-support-icon"><i class="fas fa-envelope"></i></span>
                    <span class="up-dash-support-text"><span>Email Support</span><strong><?= $h($supportEmail) ?></strong></span>
                </a>
                <?php endif; ?>
                <?php if ($supportPhone !== ''): ?>
                <a href="tel:<?= $h(preg_replace('/[^0-9+]/', '', $supportPhone)) ?>" class="up-dash-support-item">
                    <span class="up-dash-support-icon"><i class="fas fa-phone"></i></span>
                    <span class="up-dash-support-text"><span>Call Us</span><strong><?= $h($supportPhone) ?></strong></span>
                </a>
                <?php endif; ?>
                <?php if ($supportAddress !== ''): ?>
                <div class="up-dash-support-item" style="cursor: default;">
                    <span class="up-dash-support-icon"><i class="fas fa-location-dot"></i></span>
                    <span class="up-dash-support-text"><span>Office</span><strong><?= $h($supportAddress) ?></strong></span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="up-card up-dash-wide">
            <div class="up-card-head">
                <h2><i class="fas fa-cubes" style="color:#a78bfa;margin-right:6px;"></i>Premium Resources</h2>
                <a href="<?= $h(site_url('user/resources')) ?>">View all <i class="fas fa-arrow-right"></i></a>
            </div>
            <?php if (empty($resources)): ?>
                <div class="up-empty">
                    <i class="fas fa-cubes"></i>
                    No resources are available right now.
                </div>
            <?php else: ?>
                <div class="up-dash-resource-grid">
                    <?php foreach ($resources as $res):
                        $resLink         = site_url('user/resource/' . ($res['slug'] ?: $res['id']));
                        $resImg          = ! empty($res['image']) ? media_url($res['image']) : $servicePlaceholder;
                        $resPrice        = (float) ($res['price'] ?? 0);
                        $resPriceDisplay = $resPrice > 0 ? '৳' . number_format($resPrice, 0) : 'Free';
                        $resLicenseOn    = (int) ($res['license_enabled'] ?? 0) === 1;
                    ?>
                    <a href="<?= $h($resLink) ?>" class="up-dash-service up-dash-resource">
                        <div class="up-dash-service-thumb">
                            <img src="<?= $h($resImg) ?>" alt="<?= $h($res['title'] ?? '') ?>" loading="lazy">
                            <span class="up-dash-service-cat"><?= $h(($res['category'] ?? '') ?: 'Resource') ?></span>
                        </div>
                        <div class="up-dash-service-body">
                            <span class="up-dash-service-title"><?= $h($res['title'] ?? '') ?></span>
                            <div class="up-dash-service-foot">
                                <span class="up-dash-service-price">Price<strong><?= $h($resPriceDisplay) ?></strong></span>
                                <span class="up-dash-res-license <?= $resLicenseOn ? 'on' : 'off' ?>"><i class="fas fa-<?= $resLicenseOn ? 'key' : 'lock-open' ?>"></i> <?= $resLicenseOn ? 'License' : 'No License' ?></span>
                            </div>
                        </div>
                    </a>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>

        <div class="up-card up-dash-wide">
            <div class="up-card-head">
                <h2><i class="fas fa-tools" style="color:#f87171;margin-right:6px;"></i>Free Tools</h2>
                <a href="<?= $h(site_url('user/tools')) ?>">View all <i class="fas fa-arrow-right"></i></a>
            </div>
            <?php if (empty($tools)): ?>
                <div class="up-empty">
                    <i class="fas fa-toolbox"></i>
                    No tools are available right now.
                </div>
            <?php else: ?>
                <div class="up-dash-tools-grid">
                    <?php foreach ($tools as $tool):
                        $isExt  = ! empty($tool['external_url']);
                        $toolUrl = $isExt ? (string) $tool['external_url'] : site_url('user/tool/' . ($tool['slug'] ?: $tool['id']));
                        $target = $isExt ? ' target="_blank" rel="noopener"' : '';
                        $icon   = function_exists('fa_icon') ? fa_icon((string) ($tool['icon'] ?? ''), 'fas fa-tools') : 'fas fa-tools';
                    ?>
                    <a href="<?= $h($toolUrl) ?>"<?= $target ?> class="up-dash-tool">
                        <span class="up-dash-tool-icon"><i class="<?= $h($icon) ?>"></i></span>
                        <span class="up-dash-tool-body">
                            <span class="up-dash-tool-cat"><?= $h($tool['category'] ?: 'Tool') ?></span>
                            <span class="up-dash-tool-title"><?= $h($tool['title'] ?? '') ?></span>
                        </span>
                    </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
</div>
