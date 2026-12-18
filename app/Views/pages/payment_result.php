<?php
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$order = $order ?? null;
?>
<section style="padding: 160px 0 90px; background: #02040a; min-height: 100vh;">
    <div class="container" style="max-width: 640px;">
        <div style="background: #0a0f1d; border: 1px solid rgba(255,255,255,0.08); border-radius: 24px; padding: 44px 32px; text-align: center;">
            <div style="width: 72px; height: 72px; margin: 0 auto 22px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 30px; <?= $success ? 'background: rgba(16,185,129,0.12); color: #10b981; border: 1px solid rgba(16,185,129,0.3);' : 'background: rgba(245,158,11,0.12); color: #fbbf24; border: 1px solid rgba(245,158,11,0.3);' ?>">
                <i class="fas <?= $success ? 'fa-circle-check' : 'fa-clock' ?>"></i>
            </div>
            <h1 style="font-size: 1.8rem; font-weight: 800; color: #fff; margin-bottom: 12px;"><?= $h($title) ?></h1>
            <p style="color: rgba(255,255,255,0.55); font-size: 0.98rem; line-height: 1.7; margin-bottom: 24px;"><?= $h($message) ?></p>

            <?php if ($order): ?>
            <div style="text-align: left; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06); border-radius: 14px; padding: 18px 20px; margin-bottom: 26px; font-size: 0.9rem; color: rgba(255,255,255,0.75);">
                <div style="display: flex; justify-content: space-between; padding: 5px 0;"><span style="color: rgba(255,255,255,0.45);">Order ID</span><span style="color: #fff; font-weight: 600;"><?= is_numeric($order['id']) ? '#' . (int) $order['id'] : $h($order['id']) ?></span></div>
                <div style="display: flex; justify-content: space-between; padding: 5px 0;"><span style="color: rgba(255,255,255,0.45);">Service</span><span style="color: #fff;"><?= $h($order['service_name'] ?? '-') ?></span></div>
                <div style="display: flex; justify-content: space-between; padding: 5px 0;"><span style="color: rgba(255,255,255,0.45);">Package</span><span style="color: #fff;"><?= $h($order['package_name'] ?? '-') ?></span></div>
                <div style="display: flex; justify-content: space-between; padding: 5px 0;"><span style="color: rgba(255,255,255,0.45);">Amount</span><span style="color: #fff; font-weight: 600;">৳<?= number_format((float) ($order['package_price'] ?? 0), 0) ?></span></div>
                <div style="display: flex; justify-content: space-between; padding: 5px 0;"><span style="color: rgba(255,255,255,0.45);">Payment Status</span><span style="color: <?= ($order['payment_status'] ?? '') === 'paid' ? '#10b981' : '#fbbf24' ?>; font-weight: 600; text-transform: capitalize;"><?= $h($order['payment_status'] ?? 'pending') ?></span></div>
            </div>
            <?php endif; ?>

            <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
                <a href="<?= $h(site_url('user/orders')) ?>" class="btn btn-primary" style="padding: 12px 26px; border-radius: 12px; font-weight: 700;">
                    <i class="fas fa-box me-1"></i> My Orders
                </a>
                <a href="<?= $h(site_url('services')) ?>" class="btn btn-outline-light" style="padding: 12px 26px; border-radius: 12px; font-weight: 600;">
                    Browse Services
                </a>
            </div>
        </div>
    </div>
</section>