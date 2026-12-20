<?php
/**
 * Public SMS Subscription page - lists active SMS packages.
 *
 * @var array $packages
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$siteName = (string) setting('site_name', 'NUR LAB');
$isLoggedIn = (bool) (session('user_id') && session('username'));
$ctaUrl = $isLoggedIn
    ? site_url('user/sms')
    : site_url('user/login') . '?redirect=' . rawurlencode('user/sms') . '&login_required=1';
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
            <span class="svc-hero-pill"><i class="fas fa-comment-sms"></i> SMS Subscription</span>
            <h1 class="svc-hero-title"><?= $h($siteName) ?> <span>SMS Subscription</span></h1>
            <p class="svc-hero-subtitle">Choose an SMS package that fits your business. View all available packages and pricing below.</p>
        </div>
    </section>

    <div class="container sms-sub-shell">
        <?php if ($totalPackages === 0): ?>
            <div class="svc-empty-card">
                <i class="fas fa-comment-sms"></i>
                <p>No SMS packages are available right now.<br>Please check back later.</p>
            </div>
        <?php else: ?>
            <div class="svc-gig-results-bar">
                <span><?= $totalPackages ?> SMS <?= $totalPackages === 1 ? 'package' : 'packages' ?> available</span>
                <span class="svc-gig-sort-note"><i class="fas fa-shield-halved"></i> Secure SMS subscription — login required to subscribe</span>
            </div>

            <div class="sms-sub-grid">
                <?php foreach ($packages as $pkg):
                    $name       = (string) ($pkg['name'] ?? 'SMS Package');
                    $smsCount   = (int) ($pkg['sms_count'] ?? 0);
                    $price      = (float) ($pkg['price'] ?? 0);
                    $currency   = strtoupper(trim((string) ($pkg['currency'] ?? 'BDT')));
                    if ($currency === '') {
                        $currency = 'BDT';
                    }
                    $perSms     = $smsCount > 0 ? ($price / $smsCount) : 0;
                    $desc       = trim((string) ($pkg['description'] ?? ''));
                    if ($desc === '') {
                        $desc = 'Send ' . number_format($smsCount) . ' SMS with our reliable SMS gateway.';
                    }
                    $validityDays = max(0, (int) ($pkg['validity_days'] ?? 0));
                    $validityLabel = function_exists('sms_format_validity') ? sms_format_validity($validityDays) : ($validityDays > 0 ? $validityDays . ' Days' : 'No expiry');
                ?>
                    <div class="sms-sub-card">
                        <div class="sms-sub-card-top">
                            <span class="sms-sub-icon"><i class="fas fa-comment-sms"></i></span>
                            <h2 class="sms-sub-name"><?= $h($name) ?></h2>
                        </div>

                        <div class="sms-sub-count">
                            <?= number_format($smsCount) ?> <small>SMS</small>
                        </div>

                        <div class="sms-sub-price-row">
                            <div class="sms-sub-price"><?= $h($currency) ?> <?= number_format($price, 2) ?></div>
                            <div class="sms-sub-per"><?= $h($currency) ?> <?= number_format($perSms, 4) ?> / SMS</div>
                        </div>

                        <p class="sms-sub-desc"><?= $h($desc) ?></p>

                        <div class="sms-sub-validity">
                            <i class="fas fa-calendar-check"></i>
                            <span>Validity: <strong><?= $h($validityLabel) ?></strong></span>
                        </div>

                        <a href="<?= $h($ctaUrl) ?>" class="sms-sub-cta">
                            <i class="fas fa-arrow-right"></i> <?= $isLoggedIn ? 'Subscribe Now' : 'Login to Subscribe' ?>
                        </a>
                    </div>
                <?php endforeach ?>
            </div>

            <div class="sms-sub-note">
                <i class="fas fa-circle-info"></i>
                <span>Need a custom SMS volume or reseller plan? <a href="<?= $h(site_url('pages/contact')) ?>" style="color: inherit; text-decoration: underline;">Contact us</a>.</span>
            </div>
        <?php endif ?>
    </div>

    <section class="cta-section">
        <div class="container">
            <div class="cta-card">
                <h2>Need a Custom SMS Solution?</h2>
                <p style="color: rgba(255, 255, 255, 0.5); font-size: 1.1rem; margin-bottom: 2.5rem;">
                    Looking for a reseller plan or higher SMS volume? Talk to our team for a tailored package.
                </p>
                <a href="<?= site_url('pages/contact') ?>" class="btn btn-primary-premium">Get a Free Quote</a>
            </div>
        </div>
    </section>
</div>
