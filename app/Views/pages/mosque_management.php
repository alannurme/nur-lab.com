<?php
/**
 * Public Mosque Management subscription page - lists active packages & APK download.
 *
 * @var array $packages
 * @var array $apkInfo
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$siteName      = (string) setting('site_name', 'NUR LAB');
$apkAvailable  = ! empty($apkInfo['available']);
$apkUrl        = (string) ($apkInfo['url'] ?? '');
$apkVersion    = (string) ($apkInfo['version'] ?? '1.0.0');
$apkSizeLabel  = (string) ($apkInfo['size_label'] ?? '');
$totalPackages = count($packages);
?>
<div class="services-page">
    <div class="aurora-bg">
        <div class="aurora-blob blob-1"></div>
        <div class="aurora-blob blob-2"></div>
        <div class="aurora-blob blob-3"></div>
    </div>

    <section class="svc-hero">
        <div class="container">
            <span class="svc-hero-pill"><i class="fas fa-mosque"></i> Mosque Management</span>
            <h1 class="svc-hero-title"><?= $h($siteName) ?> <span>Mosque Management</span></h1>
            <p class="svc-hero-subtitle">Manage mosque committees, donations, income/expense ledgers, staff salaries, and role-based user access directly from the Android app.</p>
            <div style="margin-top: 1.5rem; display: flex; justify-content: center; gap: 0.75rem; flex-wrap: wrap;">
                <?php if ($apkAvailable): ?>
                    <a href="<?= $h($apkUrl) ?>" class="sms-sub-cta" download="<?= $h($apkInfo['filename'] ?? 'mosque-management.apk') ?>" style="display:inline-flex; width:auto; padding:0.85rem 1.8rem;">
                        <i class="fab fa-android"></i> Download APK (Free • v<?= $h($apkVersion) ?><?= $apkSizeLabel !== '' ? ' • ' . $h($apkSizeLabel) : '' ?>)
                    </a>
                <?php else: ?>
                    <span class="svc-hero-pill" style="opacity:0.85;"><i class="fas fa-clock"></i> Android APK Coming Soon</span>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <div class="container sms-sub-shell">
        <?php if ($totalPackages === 0): ?>
            <div class="svc-empty-card">
                <i class="fas fa-mosque"></i>
                <p>No Mosque Management packages are available right now.<br>Please check back later.</p>
            </div>
        <?php else: ?>
            <div class="svc-gig-results-bar">
                <span><?= $totalPackages ?> Mosque <?= $totalPackages === 1 ? 'package' : 'packages' ?> available</span>
                <span class="svc-gig-sort-note"><i class="fab fa-android"></i> Free APK download — subscribe directly inside the app</span>
            </div>

            <div class="sms-sub-grid">
                <?php foreach ($packages as $pkg):
                    $name       = (string) ($pkg['name'] ?? 'Mosque Package');
                    $price      = (float) ($pkg['price'] ?? 0);
                    $currency   = strtoupper(trim((string) ($pkg['currency'] ?? 'BDT'))) ?: 'BDT';
                    $validity   = max(0, (int) ($pkg['validity_days'] ?? 30));
                    $validLabel = function_exists('mosque_format_validity') ? mosque_format_validity($validity) : ($validity > 0 ? $validity . ' Days' : 'Lifetime');
                    $maxMembers = max(0, (int) ($pkg['max_members'] ?? 0));
                    $maxAdmins  = max(1, (int) ($pkg['max_admins'] ?? 1));
                    $desc       = trim((string) ($pkg['description'] ?? ''));
                    $features   = function_exists('mosque_parse_features') ? mosque_parse_features($pkg['features'] ?? '') : [];
                ?>
                    <div class="sms-sub-card">
                        <div class="sms-sub-card-top">
                            <span class="sms-sub-icon"><i class="fas fa-mosque"></i></span>
                            <h2 class="sms-sub-name"><?= $h($name) ?></h2>
                        </div>

                        <div class="sms-sub-price-row">
                            <div class="sms-sub-price">
                                <?php if ($price <= 0): ?>
                                    Free
                                <?php else: ?>
                                    <?= $h($currency) ?> <?= number_format($price, 2) ?>
                                <?php endif; ?>
                            </div>
                            <div class="sms-sub-per"><?= $h($validLabel) ?></div>
                        </div>

                        <?php if ($desc !== ''): ?>
                            <p class="sms-sub-desc"><?= $h($desc) ?></p>
                        <?php endif; ?>

                        <div class="sms-sub-validity">
                            <i class="fas fa-users"></i>
                            <span>Members: <strong><?= $maxMembers > 0 ? number_format($maxMembers) : 'Unlimited' ?></strong> &middot; Admins: <strong><?= $maxAdmins ?></strong></span>
                        </div>

                        <?php if (! empty($features)): ?>
                            <ul style="list-style:none; padding:0; margin:0.5rem 0 1rem; display:flex; flex-direction:column; gap:6px; font-size:0.88rem; color:rgba(255,255,255,0.8);">
                                <?php foreach ($features as $feat): ?>
                                    <li><i class="fas fa-check" style="color:#4ade80; margin-right:6px;"></i><?= $h($feat) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>

                        <?php if ($apkAvailable): ?>
                            <a href="<?= $h($apkUrl) ?>" class="sms-sub-cta" download="<?= $h($apkInfo['filename'] ?? 'mosque-management.apk') ?>">
                                <i class="fas fa-download"></i> Get APK to Subscribe
                            </a>
                        <?php else: ?>
                            <a href="<?= $h(site_url('pages/contact')) ?>" class="sms-sub-cta">
                                <i class="fas fa-envelope"></i> Contact Us
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="sms-sub-note">
                <i class="fas fa-circle-info"></i>
                <span>Mosque admins register and purchase subscriptions directly inside the Android APK. Role-based committee &amp; staff accounts can log in using the same app.</span>
            </div>
        <?php endif; ?>
    </div>
</div>
