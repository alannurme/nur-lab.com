<?php
/**
 * User panel - Mosque Management subscription detail page (opened from Subscriptions hub).
 *
 * @var array $packages
 * @var array $apkInfo
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$apkAvailable = ! empty($apkInfo['available']);
$apkUrl       = (string) ($apkInfo['url'] ?? '');
$apkVersion   = (string) ($apkInfo['version'] ?? '1.0.0');
$apkSizeLabel = (string) ($apkInfo['size_label'] ?? '');
?>

<div style="margin-bottom: 1rem;">
    <a href="<?= $h(site_url('user/subscriptions')) ?>" class="up-btn ghost" style="display: inline-flex; align-items: center; gap: 6px;">
        <i class="fas fa-arrow-left"></i> Back to Subscriptions
    </a>
</div>

<div class="up-card">
    <div class="up-card-head">
        <h2><i class="fab fa-android" style="color: #4ade80; margin-right: 8px;"></i> Mosque Management Android App (APK)</h2>
        <?php if ($apkAvailable): ?>
            <span class="up-badge active">Free Download • v<?= $h($apkVersion) ?></span>
        <?php else: ?>
            <span class="up-badge pending">Coming Soon</span>
        <?php endif; ?>
    </div>

    <div style="display: flex; align-items: center; justify-content: space-between; gap: 1.25rem; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 240px;">
            <p style="margin: 0 0 0.65rem 0; color: var(--up-text); font-size: 0.96rem; line-height: 1.65;">
                Download the <strong>Mosque Management</strong> Android APK for free. Manage mosque committees, donations, income/expense ledgers, and staff records from your phone.
            </p>
            <p style="margin: 0; color: var(--up-muted); font-size: 0.85rem; line-height: 1.6;">
                <i class="fas fa-circle-info" style="color: #60a5fa; margin-right: 4px;"></i>
                Subscription packages listed below are for reference — purchases and renewals are completed inside the Android app (APK).
            </p>
        </div>

        <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.5rem;">
            <?php if ($apkAvailable): ?>
                <a href="<?= $h($apkUrl) ?>" class="up-btn" download="<?= $h($apkInfo['filename'] ?? 'mosque-management.apk') ?>" style="min-width: 210px; justify-content: center;">
                    <i class="fas fa-download"></i> Download APK (Free)
                </a>
                <span style="font-size: 0.78rem; color: var(--up-muted);">
                    Version <?= $h($apkVersion) ?><?= $apkSizeLabel !== '' ? ' • ' . $h($apkSizeLabel) : '' ?>
                </span>
            <?php else: ?>
                <button type="button" class="up-btn" style="min-width: 210px; justify-content: center; opacity: 0.55; cursor: not-allowed;" disabled>
                    <i class="fas fa-clock"></i> APK Coming Soon
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="up-card">
    <div class="up-card-head">
        <h2><i class="fas fa-box-open" style="color: #60a5fa; margin-right: 8px;"></i> Subscription Packages (<?= count($packages) ?>)</h2>
        <span class="up-badge neutral">Purchase inside APK</span>
    </div>

    <?php if (empty($packages)): ?>
        <div class="up-empty">
            <i class="fas fa-mosque"></i>
            No Mosque Management packages are available right now.<br>
            Please check back later.
        </div>
    <?php else: ?>
        <div class="up-pkg-grid">
            <?php foreach ($packages as $pkg):
                $name       = (string) ($pkg['name'] ?? 'Mosque Plan');
                $price      = (float) ($pkg['price'] ?? 0);
                $currency   = strtoupper(trim((string) ($pkg['currency'] ?? 'BDT'))) ?: 'BDT';
                $validity   = max(0, (int) ($pkg['validity_days'] ?? 30));
                $validLabel = function_exists('mosque_format_validity') ? mosque_format_validity($validity) : ($validity > 0 ? $validity . ' Days' : 'Lifetime');
                $maxMembers = max(0, (int) ($pkg['max_members'] ?? 0));
                $maxAdmins  = max(1, (int) ($pkg['max_admins'] ?? 1));
                $desc       = trim((string) ($pkg['description'] ?? ''));
                $features   = function_exists('mosque_parse_features') ? mosque_parse_features($pkg['features'] ?? '') : [];
            ?>
                <div class="up-pkg-card">
                    <div class="up-pkg-name"><?= $h($name) ?></div>
                    <div class="up-pkg-price">
                        <?php if ($price <= 0): ?>
                            Free
                        <?php else: ?>
                            <?= $h($currency) ?> <?= number_format($price, 2) ?>
                        <?php endif; ?>
                    </div>
                    <?php if ($desc !== ''): ?>
                        <div class="up-pkg-desc"><?= $h($desc) ?></div>
                    <?php endif; ?>
                    <div class="up-pkg-meta">
                        <span><i class="fas fa-calendar-check"></i> Validity: <?= $h($validLabel) ?></span>
                        <span><i class="fas fa-users"></i> Members: <?= $maxMembers > 0 ? number_format($maxMembers) : 'Unlimited' ?></span>
                        <span><i class="fas fa-user-shield"></i> Admins: <?= $maxAdmins ?></span>
                    </div>
                    <?php if (! empty($features)): ?>
                        <ul style="list-style: none; padding: 0; margin: 0.5rem 0 1rem 0; display: flex; flex-direction: column; gap: 6px; font-size: 0.84rem; color: var(--up-text);">
                            <?php foreach ($features as $feat): ?>
                                <li><i class="fas fa-check" style="color: #4ade80; margin-right: 6px; font-size: 0.78rem;"></i><?= $h($feat) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <div style="margin-top: auto; padding-top: 0.65rem; border-top: 1px solid var(--up-border); font-size: 0.8rem; color: var(--up-muted); text-align: center;">
                        <i class="fab fa-android" style="color: #4ade80; margin-right: 4px;"></i> Subscribe inside the Android APK
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
