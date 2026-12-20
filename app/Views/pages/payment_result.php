<?php
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$order = $order ?? null;
$isResource = ! empty($order['is_resource']);
$isSms = ! empty($order['is_sms']);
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
                <div style="display: flex; justify-content: space-between; padding: 5px 0;"><span style="color: rgba(255,255,255,0.45);"><?= $isResource ? 'Resource' : 'Service' ?></span><span style="color: #fff;"><?= $h($order['service_name'] ?? '-') ?></span></div>
                <div style="display: flex; justify-content: space-between; padding: 5px 0;"><span style="color: rgba(255,255,255,0.45);"><?= $isResource ? 'Type' : 'Package' ?></span><span style="color: #fff;"><?= $h($order['package_name'] ?? '-') ?></span></div>
                <div style="display: flex; justify-content: space-between; padding: 5px 0;"><span style="color: rgba(255,255,255,0.45);">Amount</span><span style="color: #fff; font-weight: 600;">৳<?= number_format((float) ($order['package_price'] ?? 0), 0) ?></span></div>
                <div style="display: flex; justify-content: space-between; padding: 5px 0;"><span style="color: rgba(255,255,255,0.45);">Payment Status</span><span style="color: <?= ($order['payment_status'] ?? '') === 'paid' ? '#10b981' : '#fbbf24' ?>; font-weight: 600; text-transform: capitalize;"><?= $h($order['payment_status'] ?? 'pending') ?></span></div>
                <?php if (! empty($order['license_key'])): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 10px 0 5px; border-top: 1px solid rgba(255,255,255,0.06); margin-top: 6px;">
                    <span style="color: rgba(255,255,255,0.45);">License Key</span>
                    <span style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; justify-content: flex-end;">
                        <code id="prLicenseKey" style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 0.85rem; color: #fff; font-weight: 600; background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1); padding: 4px 8px; border-radius: 6px;"><?= $h($order['license_key']) ?></code>
                        <button type="button" id="prCopyKey" style="background: rgba(16,185,129,0.15); color: #10b981; border: 1px solid rgba(16,185,129,0.35); border-radius: 8px; padding: 4px 9px; font-size: 0.78rem; font-weight: 600; cursor: pointer;" title="Copy license key">
                            <i class="far fa-copy"></i> Copy
                        </button>
                    </span>
                </div>
                <?php endif ?>
            </div>
            <?php endif; ?>

            <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
                <?php if ($isResource): ?>
                    <?php $hasDownload = ($order['payment_status'] ?? '') === 'paid' && ! empty($order['download_url']); ?>
                    <?php if ($hasDownload): ?>
                        <a href="<?= $h($order['download_url']) ?>" target="_blank" rel="noopener" class="btn btn-primary" style="padding: 12px 26px; border-radius: 12px; font-weight: 700;">
                            <i class="fas fa-download me-1"></i> Download Resource
                        </a>
                    <?php endif; ?>
                    <a href="<?= $h(site_url('user/resource-orders')) ?>" class="btn <?= $hasDownload ? 'btn-outline-light' : 'btn-primary' ?>" style="padding: 12px 26px; border-radius: 12px; font-weight: 600;">
                        <i class="fas fa-key me-1"></i> My Resource Orders
                    </a>
                    <a href="<?= $h(site_url('resources')) ?>" class="btn btn-outline-light" style="padding: 12px 26px; border-radius: 12px; font-weight: 600;">
                        Browse Resources
                    </a>
                <?php elseif ($isSms): ?>
                    <a href="<?= $h(site_url('user/sms')) ?>" class="btn btn-primary" style="padding: 12px 26px; border-radius: 12px; font-weight: 700;">
                        <i class="fas fa-comment-sms me-1"></i> My SMS Account
                    </a>
                    <a href="<?= $h(site_url('user/sms/api-docs')) ?>" class="btn btn-outline-light" style="padding: 12px 26px; border-radius: 12px; font-weight: 600;">
                        <i class="fas fa-book me-1"></i> SMS API Docs
                    </a>
                <?php else: ?>
                    <a href="<?= $h(site_url('user/orders')) ?>" class="btn btn-primary" style="padding: 12px 26px; border-radius: 12px; font-weight: 700;">
                        <i class="fas fa-box me-1"></i> My Orders
                    </a>
                    <a href="<?= $h(site_url('services')) ?>" class="btn btn-outline-light" style="padding: 12px 26px; border-radius: 12px; font-weight: 600;">
                        Browse Services
                    </a>
                <?php endif ?>
            </div>
        </div>
    </div>
</section>
<?php if (! empty($order['license_key'])): ?>
<script>
(function() {
    var btn = document.getElementById('prCopyKey');
    var keyEl = document.getElementById('prLicenseKey');
    if (!btn || !keyEl) return;
    btn.addEventListener('click', function() {
        var key = keyEl.textContent.trim();
        if (!key) return;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(key).then(function() {
                var old = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check"></i> Copied';
                setTimeout(function() { btn.innerHTML = old; }, 1500);
            });
        }
    });
})();
</script>
<?php endif ?>
