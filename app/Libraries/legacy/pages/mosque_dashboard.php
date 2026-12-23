<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/mosque_manager.php';

$conn = mosque_pdo();
mosque_ensure_tables($conn);
mosque_expire_clients($conn);

$page_title   = 'Mosque Dashboard';
$current_page = 'mosque_dashboard.php';

$flash   = mosque_flash_get();
$stats   = mosque_stats($conn);
$apkInfo = mosque_apk_info();

$recentOrders = [];
try {
    $recentOrders = $conn->query("SELECT o.*, c.mosque_name, c.phone
                                  FROM mosque_orders o
                                  LEFT JOIN mosque_clients c ON c.id = o.client_id
                                  ORDER BY o.id DESC LIMIT 10")->fetchAll();
} catch (Throwable $e) {
    $recentOrders = [];
}

require_once dirname(__DIR__) . '/includes/header.php';
?>
<link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/sms-manager.css?v=<?php echo @filemtime(LEGACY_PUBLIC . 'admin/css/sms-manager.css') ?: time(); ?>">

<div class="main-content">
<div class="sms-wrap">

    <div class="sms-header">
        <div>
            <p class="sms-eyebrow">Mosque Management // Dashboard</p>
            <h1>Dashboard</h1>
            <p>Overview of mosques, subscription packages, APK file connection, and recent orders.</p>
        </div>
        <div class="sms-header-actions">
            <a href="<?php echo ADMIN_URL; ?>/pages/mosque_list.php" class="sms-btn"><i class="fas fa-mosque"></i> Mosque List</a>
            <a href="<?php echo ADMIN_URL; ?>/pages/mosque_packages.php" class="sms-btn primary"><i class="fas fa-box-open"></i> Package</a>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="sms-alert <?php echo $flash['type'] === 'success' ? 'success' : 'error'; ?>">
            <i class="fas <?php echo $flash['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
            <span><?php echo mosque_h($flash['msg']); ?></span>
        </div>
    <?php endif; ?>

    <div class="sms-stats">
        <div class="sms-stat">
            <div class="sms-stat-icon green"><i class="fas fa-mosque"></i></div>
            <div>
                <div class="sms-stat-val"><?php echo number_format($stats['active_clients']); ?></div>
                <div class="sms-stat-lbl">Active Mosques</div>
            </div>
        </div>
        <div class="sms-stat">
            <div class="sms-stat-icon blue"><i class="fas fa-list"></i></div>
            <div>
                <div class="sms-stat-val"><?php echo number_format($stats['clients']); ?></div>
                <div class="sms-stat-lbl">Total Mosques</div>
            </div>
        </div>
        <div class="sms-stat">
            <div class="sms-stat-icon amber"><i class="fas fa-box-open"></i></div>
            <div>
                <div class="sms-stat-val"><?php echo number_format($stats['active_pkgs']); ?> / <?php echo number_format($stats['packages']); ?></div>
                <div class="sms-stat-lbl">Active Packages</div>
            </div>
        </div>
        <div class="sms-stat">
            <div class="sms-stat-icon green"><i class="fas fa-wallet"></i></div>
            <div>
                <div class="sms-stat-val"><?php echo number_format($stats['revenue'], 2); ?></div>
                <div class="sms-stat-lbl">Total Revenue</div>
            </div>
        </div>
    </div>

    <div class="sms-card">
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;">
            <div>
                <h3 style="margin: 0 0 6px 0;"><i class="fab fa-android"></i> Mosque Management APK</h3>
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <?php if ($apkInfo['available']): ?>
                        <span class="sms-badge active"><i class="fas fa-check-circle"></i> Ready (v<?php echo mosque_h($apkInfo['version']); ?>)</span>
                        <?php if ($apkInfo['size_label'] !== ''): ?>
                            <span class="sms-badge neutral"><?php echo mosque_h($apkInfo['size_label']); ?></span>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="sms-badge pending"><i class="fas fa-clock"></i> APK Not Available Yet</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($apkInfo['available']): ?>
                <a href="<?php echo mosque_h($apkInfo['url']); ?>" class="sms-btn primary" download="<?php echo mosque_h($apkInfo['filename'] ?? 'mosque-management.apk'); ?>">
                    <i class="fas fa-download"></i> Download APK
                </a>
            <?php else: ?>
                <button type="button" class="sms-btn" disabled><i class="fas fa-download"></i> Download APK</button>
            <?php endif; ?>
        </div>
    </div>

    <div class="sms-card">
        <h3><i class="fas fa-receipt"></i> Recent Subscription Orders</h3>
        <?php if (empty($recentOrders)): ?>
            <div class="sms-empty">
                <i class="fas fa-receipt"></i>
                No subscription orders yet.
            </div>
        <?php else: ?>
            <div class="sms-table-wrap">
                <table class="sms-table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Mosque</th>
                            <th>Package</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $ord): ?>
                            <tr>
                                <td class="sms-mono">#<?php echo (int) $ord['id']; ?></td>
                                <td>
                                    <div class="sms-strong"><?php echo mosque_h($ord['mosque_name'] ?? 'Unknown'); ?></div>
                                    <?php if (! empty($ord['phone'])): ?><div class="sms-sub"><?php echo mosque_h($ord['phone']); ?></div><?php endif; ?>
                                </td>
                                <td><?php echo mosque_h($ord['package_name']); ?></td>
                                <td class="sms-strong"><?php echo mosque_h($ord['currency']); ?> <?php echo number_format((float) $ord['amount'], 2); ?></td>
                                <td><span class="sms-badge <?php echo mosque_h($ord['status']); ?>"><?php echo mosque_h(ucfirst((string) $ord['status'])); ?></span></td>
                                <td class="sms-sub"><?php echo mosque_h(date('d M Y, h:i A', strtotime((string) $ord['created_at']))); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
