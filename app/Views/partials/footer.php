<?php
$footerServices = [];
try {
    $footerServices = (new \App\Models\ServiceModel())->active(5);
} catch (\Throwable $e) {
    // ignore
}
?>
<footer class="main-footer">
    <div class="container footer-grid">
        <!-- Brand Section -->
        <div class="footer-brand">
            <a href="<?= site_url('/') ?>" class="logo">
                <?php if ($logo = setting('site_logo')): ?>
                    <img src="<?= esc(media_url($logo), 'attr') ?>" alt="<?= esc(setting('site_name', 'NUR LAB'), 'attr') ?>" style="height: 35px; margin-bottom: 1rem;">
                <?php else: ?>
                    <span class="logo-text">NUR<span class="primary-accent">LAB</span></span>
                <?php endif ?>
            </a>
            <p class="brand-desc"><?= esc(setting('site_tagline', 'Transforming complex challenges into elegant digital solutions with modern 3D technology.')) ?></p>
            <div class="social-links">
                <a href="<?= esc(setting('facebook_url', '#'), 'attr') ?>"><i class="fab fa-facebook-f"></i></a>
                <a href="<?= esc(setting('twitter_url', '#'), 'attr') ?>"><i class="fab fa-twitter"></i></a>
                <a href="<?= esc(setting('linkedin_url', '#'), 'attr') ?>"><i class="fab fa-linkedin-in"></i></a>
                <a href="<?= esc(setting('instagram_url', '#'), 'attr') ?>"><i class="fab fa-instagram"></i></a>
            </div>
        </div>

        <!-- Services Sub-Menu -->
        <div class="footer-links">
            <h4>Services</h4>
            <ul>
                <?php foreach ($footerServices as $svc): ?>
                    <li><a href="<?= site_url('pages/service/' . ($svc['slug'] ?: $svc['id'])) ?>"><?= esc($svc['title']) ?></a></li>
                <?php endforeach ?>
                <li><a href="<?= site_url('pages/services') ?>" style="color: var(--primary);">View All Services <i class="fas fa-arrow-right" style="font-size: 0.8rem;"></i></a></li>
            </ul>
        </div>

        <!-- Company Sub-Menu -->
        <div class="footer-links">
            <h4>Company</h4>
            <ul>
                <li><a href="<?= site_url('/') ?>">Home</a></li>
                <li><a href="<?= site_url('pages/about') ?>">About Us</a></li>
                <li><a href="<?= site_url('pages/team') ?>">Our Team</a></li>
                <li><a href="<?= site_url('pages/pricing') ?>">Pricing</a></li>
                <li><a href="<?= site_url('pages/contact') ?>">Contact Us</a></li>
            </ul>
        </div>

        <!-- Contact Info -->
        <div class="footer-contact">
            <h4>Get in Touch</h4>
            <?php if ($addr = setting('site_address')): ?>
                <p><i class="fas fa-map-marker-alt"></i> <?= esc($addr) ?></p>
            <?php endif ?>
            <?php if ($phone = setting('site_phone')): ?>
                <p><i class="fas fa-phone"></i> <?= esc($phone) ?></p>
            <?php endif ?>
            <?php if ($email = setting('site_email')): ?>
                <p><i class="fas fa-envelope"></i> <?= esc($email) ?></p>
            <?php endif ?>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container">
            <p><?= setting('footer_copyright', '&copy; ' . date('Y') . ' NUR LAB. All rights reserved.') ?></p>
        </div>
    </div>
</footer>
