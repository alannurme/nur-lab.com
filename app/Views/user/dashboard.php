<?php
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$recent = array_slice($orders, 0, 5);
$displayName = trim((string) ($user['full_name'] ?? '')) ?: (string) ($user['username'] ?? 'User');
$email       = trim((string) ($user['email'] ?? ''));
$avatar      = trim((string) ($user['avatar'] ?? ''));
$avatarUrl   = $avatar !== '' ? media_url($avatar) : '';
$initial     = strtoupper(mb_substr($displayName, 0, 1));
$memberSince = ! empty($user['created_at']) ? date('d M Y', strtotime((string) $user['created_at'])) : '';
$badgeClass = static function (string $status): string {
    $s = strtolower(trim($status));
    return $s !== '' ? $s : 'pending';
};
$statusLabel = static function (string $status): string {
    $s = strtolower(trim($status));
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
$statusRows  = [
    ['label' => 'Pending',    'count' => (int) ($stats['pending'] ?? 0),    'class' => 'amber'],
    ['label' => 'Processing', 'count' => (int) ($stats['processing'] ?? 0), 'class' => 'blue'],
    ['label' => 'Completed',  'count' => (int) ($stats['completed'] ?? 0),  'class' => 'green'],
    ['label' => 'Cancelled',  'count' => (int) ($stats['cancelled'] ?? 0),  'class' => 'red'],
];

$services = is_array($services ?? null) ? $services : [];
$tools    = is_array($tools ?? null) ? $tools : [];
$servicePlaceholder = 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&q=80&w=800';
$supportEmail   = (string) setting('site_email', '');
$supportPhone   = (string) setting('site_phone', '');
$supportAddress = (string) setting('site_address', '');
?>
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
            <div class="up-stat-label">Pending</div>
            <div class="up-stat-value"><?= (int) ($stats['pending'] + $stats['processing']) ?></div>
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

<div class="up-dash-grid">
    <div class="up-dash-col">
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
                    ?>
                    <div class="up-recent-item">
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
                    </div>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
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
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="up-dash-col">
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

        <div class="up-card">
            <div class="up-card-head">
                <h2>Account Information</h2>
                <a href="<?= $h(site_url('user/profile')) ?>">Edit profile</a>
            </div>
            <div class="up-table-wrap">
                <table class="up-table" style="min-width: 260px;">
                    <tbody>
                        <tr><td style="width: 130px; color: #8b8f98;">Full Name</td><td class="up-strong"><?= $h($displayName) ?></td></tr>
                        <tr><td style="color: #8b8f98;">Username</td><td><?= $h($user['username'] ?? '-') ?></td></tr>
                        <tr><td style="color: #8b8f98;">Email</td><td><?= $h($user['email'] ?? '-') ?></td></tr>
                        <tr><td style="color: #8b8f98;">Member Since</td><td><?= $h($memberSince !== '' ? $memberSince : '-') ?></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="up-dash-bottom-grid">
    <div class="up-card" style="margin-top: 0;">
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

    <div class="up-card" style="margin-top: 0;">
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
</div>
