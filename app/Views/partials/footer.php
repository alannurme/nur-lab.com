<?php
$footerServices = [];
try {
    $footerServices = (new \App\Models\ServiceModel())->active(5);
} catch (\Throwable $e) {
    // ignore
}
if (! function_exists('site_pages_all')) {
    require_once APPPATH . 'Libraries/legacy/site_pages.php';
}
$footerSitePages = site_cache_remember('site_pages', 300, static function (): array {
    $pages = site_pages_all(null, true);

    return is_array($pages) ? $pages : [];
});
$footerSitePages = is_array($footerSitePages) ? $footerSitePages : [];
$footerSiteStatus = [];
foreach ($footerSitePages as $sp) {
    $footerSiteStatus[(string) ($sp['slug'] ?? '')] = (string) ($sp['status'] ?? '');
}
$footerAboutEnabled   = ($footerSiteStatus['about'] ?? '') === 'enabled';
$footerContactEnabled = ($footerSiteStatus['contact'] ?? '') === 'enabled';
$footerFaqEnabled     = ($footerSiteStatus['faq'] ?? '') === 'enabled';
$footerCareersEnabled = ($footerSiteStatus['careers'] ?? '') === 'enabled';
$footerPolicies       = [];
foreach ($footerSitePages as $sp) {
    if (in_array((string) ($sp['slug'] ?? ''), ['privacy-policy', 'terms-conditions', 'refund-policy', 'cookie-policy', 'disclaimer', 'acceptable-use-policy'], true) && ($sp['status'] ?? '') === 'enabled') {
        $footerPolicies[] = $sp;
    }
}

$footerSiteName = trim((string) setting('site_name', 'NUR LAB')) ?: 'NUR LAB';
$footerTagline  = setting('site_tagline', 'Transforming complex challenges into elegant digital solutions with modern 3D technology.');
$footerYear     = date('Y');
$footerRestrictedTool = is_file(FCPATH . 'downloads' . DIRECTORY_SEPARATOR . 'mobile-tracker.apk');

$footerMarqueeItems = [];
foreach ($footerServices as $svc) {
    $svcTitle = trim((string) ($svc['title'] ?? ''));
    if ($svcTitle !== '') {
        $footerMarqueeItems[] = $svcTitle;
    }
}
if (empty($footerMarqueeItems)) {
    $footerMarqueeItems = ['Web Development', 'AI Agents', 'Mobile Apps', 'UI / UX Design', 'Cloud Solutions', 'SaaS Platforms'];
}
$footerSocials = [
    ['key' => 'facebook_url', 'icon' => 'fab fa-facebook-f', 'label' => 'Facebook'],
    ['key' => 'twitter_url', 'icon' => 'fab fa-twitter', 'label' => 'Twitter'],
    ['key' => 'linkedin_url', 'icon' => 'fab fa-linkedin-in', 'label' => 'LinkedIn'],
    ['key' => 'instagram_url', 'icon' => 'fab fa-instagram', 'label' => 'Instagram'],
];
?>
<footer class="main-footer nf-footer" id="siteFooter">
    <!-- Ambient background -->
    <div class="nf-bg" aria-hidden="true">
        <span class="nf-orb nf-orb-1"></span>
        <span class="nf-orb nf-orb-2"></span>
        <span class="nf-grid-bg"></span>
    </div>

    <!-- Scrolling marquee strip -->
    <div class="nf-marquee" aria-hidden="true">
        <div class="nf-marquee-track">
            <?php for ($i = 0; $i < 4; $i++): ?>
                <?php foreach ($footerMarqueeItems as $item): ?>
                    <span class="nf-marquee-item"><?= esc($item) ?> <i class="nf-marquee-star">&#10022;</i></span>
                <?php endforeach; ?>
            <?php endfor; ?>
        </div>
    </div>

    <div class="container nf-inner">
        <!-- CTA banner -->
        <div class="nf-cta">
            <div class="nf-cta-copy">
                <span class="nf-eyebrow"><span class="nf-pulse"></span> Let's build together</span>
                <h2 class="nf-cta-title">Have an idea? <span>Let's make it real.</span></h2>
                <p class="nf-cta-desc">From concept to launch — we craft fast, beautiful digital products that move your business forward.</p>
            </div>
            <div class="nf-cta-actions">
                <?php if ($footerContactEnabled): ?>
                <a href="<?= site_url('pages/contact') ?>" class="nf-btn nf-btn-primary">
                    <span>Start a Project</span>
                    <i class="fas fa-arrow-right"></i>
                </a>
                <?php endif; ?>
                <a href="<?= site_url('services') ?>" class="nf-btn nf-btn-ghost">
                    <span>Explore Services</span>
                    <i class="fas fa-layer-group"></i>
                </a>
            </div>
        </div>

        <!-- Main footer grid -->
        <div class="nf-grid">
            <!-- Brand -->
            <div class="nf-brand">
                <a href="<?= site_url('/') ?>" class="nf-logo" aria-label="<?= esc($footerSiteName, 'attr') ?>">
                    <?php if ($logo = setting('site_logo')): ?>
                        <img src="<?= esc(media_url($logo), 'attr') ?>" alt="<?= esc($footerSiteName, 'attr') ?>">
                    <?php else: ?>
                        <span class="nf-logo-text">NUR<span>LAB</span></span>
                    <?php endif; ?>
                </a>
                <p class="nf-brand-desc"><?= esc($footerTagline) ?></p>
                <div class="nf-socials">
                    <?php foreach ($footerSocials as $social): ?>
                        <a href="<?= esc(setting($social['key'], '#'), 'attr') ?>" aria-label="<?= esc($social['label'], 'attr') ?>" target="_blank" rel="noopener">
                            <i class="<?= esc($social['icon'], 'attr') ?>"></i>
                        </a>
                    <?php endforeach; ?>
                </div>
                <div class="nf-status">
                    <span class="nf-status-dot"></span>
                    Available for new projects
                </div>
            </div>

            <!-- Services -->
            <div class="nf-col nf-col-services">
                <h3 class="nf-col-title"><span class="nf-col-index">01</span> Services</h3>
                <ul class="nf-links">
                    <?php foreach ($footerServices as $svc): ?>
                        <li>
                            <a href="<?= site_url('service/' . ($svc['slug'] ?: $svc['id'])) ?>">
                                <span><?= esc($svc['title']) ?></span>
                                <i class="fas fa-arrow-right"></i>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a href="<?= site_url('services') ?>" class="nf-view-all">
                    View all services <i class="fas fa-arrow-right"></i>
                </a>
            </div>

            <!-- Company -->
            <div class="nf-col nf-col-company">
                <h3 class="nf-col-title"><span class="nf-col-index">02</span> Company</h3>
                <ul class="nf-links">
                    <li><a href="<?= site_url('/') ?>"><span>Home</span><i class="fas fa-arrow-right"></i></a></li>
                    <?php if ($footerAboutEnabled): ?>
                        <li><a href="<?= site_url('pages/about') ?>"><span>About Us</span><i class="fas fa-arrow-right"></i></a></li>
                    <?php endif; ?>
                    <li><a href="<?= site_url('pages/team') ?>"><span>Our Team</span><i class="fas fa-arrow-right"></i></a></li>
                    <li><a href="<?= site_url('pages/pricing') ?>"><span>Pricing</span><i class="fas fa-arrow-right"></i></a></li>
                    <?php if ($footerFaqEnabled): ?>
                        <li><a href="<?= site_url('pages/faq') ?>"><span>FAQ</span><i class="fas fa-arrow-right"></i></a></li>
                    <?php endif; ?>
                    <?php if ($footerCareersEnabled): ?>
                        <li><a href="<?= site_url('pages/careers') ?>"><span>Careers</span><i class="fas fa-arrow-right"></i></a></li>
                    <?php endif; ?>
                    <?php if ($footerContactEnabled): ?>
                        <li><a href="<?= site_url('pages/contact') ?>"><span>Contact Us</span><i class="fas fa-arrow-right"></i></a></li>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- Contact -->
            <div class="nf-col nf-col-contact">
                <h3 class="nf-col-title"><span class="nf-col-index">03</span> Get in Touch</h3>
                <div class="nf-contact-list">
                    <?php if ($addr = setting('site_address')): ?>
                        <div class="nf-contact-item">
                            <span class="nf-contact-icon"><i class="fas fa-location-dot"></i></span>
                            <div>
                                <span class="nf-contact-label">Visit us</span>
                                <p><?= esc($addr) ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php if ($phone = setting('site_phone')): ?>
                        <a class="nf-contact-item" href="tel:<?= esc(preg_replace('/[^0-9+]/', '', (string) $phone), 'attr') ?>">
                            <span class="nf-contact-icon"><i class="fas fa-phone"></i></span>
                            <div>
                                <span class="nf-contact-label">Call us</span>
                                <p><?= esc($phone) ?></p>
                            </div>
                        </a>
                    <?php endif; ?>
                    <?php if ($email = setting('site_email')): ?>
                        <a class="nf-contact-item" href="mailto:<?= esc($email, 'attr') ?>">
                            <span class="nf-contact-icon"><i class="fas fa-envelope"></i></span>
                            <div>
                                <span class="nf-contact-label">Email us</span>
                                <p><?= esc($email) ?></p>
                            </div>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Restricted tool notice -->
        <?php if ($footerRestrictedTool): ?>
            <div class="nf-restricted" role="note">
                <span class="nf-restricted-text">
                    <i class="fas fa-triangle-exclamation"></i>
                    <strong>Restricted tool — authorized device owners only.</strong>
                    Installing this utility grants device management, location and monitoring access. Do not install it on someone else's device or without the owner's consent — unauthorized use is risky and may be illegal.
                </span>
                <a class="nf-restricted-link" href="<?= base_url('downloads/mobile-tracker.apk') ?>" rel="nofollow" download>
                    <i class="fas fa-lock"></i> Restricted Utility
                </a>
            </div>
        <?php endif; ?>

        <!-- Bottom bar -->
        <div class="nf-bottom">
            <div class="nf-bottom-left">
                <p class="nf-copy"><?= setting('footer_copyright', '&copy; ' . $footerYear . ' ' . esc($footerSiteName) . '. All rights reserved.') ?></p>
                <?php if ($footerPolicies !== []): ?>
                    <nav class="nf-legal" aria-label="Legal">
                        <?php foreach ($footerPolicies as $fp): ?>
                            <a href="<?= site_url('pages/' . $fp['slug']) ?>"><?= esc((string) $fp['title']) ?></a>
                        <?php endforeach; ?>
                    </nav>
                <?php endif; ?>
            </div>
            <a href="#" class="nf-top-btn" id="nfBackToTop" aria-label="Back to top" title="Back to top">
                <i class="fas fa-arrow-up"></i>
            </a>
        </div>
    </div>

    <!-- Giant watermark -->
    <div class="nf-watermark" aria-hidden="true"><?= esc($footerSiteName) ?></div>
</footer>
<script>
(function () {
    var btn = document.getElementById('nfBackToTop');
    if (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }
})();
</script>
