<?php
/**
 * Careers page — designed layout with editable text from site_pages.
 *
 * @var array  $page
 * @var string $contentHtml
 * @var bool   $contactEnabled
 */
$title          = (string) ($page['title'] ?? 'Careers');
$subtitle       = trim((string) ($page['subtitle'] ?? ''));
$contactEnabled = ! empty($contactEnabled);
$email          = trim((string) setting('site_email', ''));
?>
<main class="sp-page sp-careers-page">
    <section class="sp-hero">
        <div class="sp-hero-inner">
            <span class="sp-eyebrow"><i class="fas fa-briefcase"></i> Join Our Team</span>
            <h1><?= esc($title) ?></h1>
            <?php if ($subtitle !== ''): ?>
                <p class="sp-hero-sub"><?= esc($subtitle) ?></p>
            <?php endif; ?>
            <div class="sp-breadcrumb">
                <a href="<?= site_url('/') ?>"><i class="fas fa-house"></i> Home</a>
                <i class="fas fa-chevron-right"></i>
                <span><?= esc($title) ?></span>
            </div>
        </div>
    </section>

    <section class="sp-section">
        <div class="container">
            <div class="sp-about-grid">
                <div class="sp-card">
                    <div class="sp-prose">
                        <?= $contentHtml ?>
                    </div>
                </div>

                <aside class="sp-quick-card">
                    <h3>How to Apply</h3>
                    <p>Ready to join NUR LAB? Send your application directly to our team.</p>
                    <div class="sp-apply-steps">
                        <div class="sp-apply-step">
                            <span class="sp-apply-num">1</span>
                            <span>Email your CV, portfolio, or work samples.</span>
                        </div>
                        <div class="sp-apply-step">
                            <span class="sp-apply-num">2</span>
                            <span>Use the position title as the email subject.</span>
                        </div>
                        <div class="sp-apply-step">
                            <span class="sp-apply-num">3</span>
                            <span>Shortlisted candidates are invited for an interview.</span>
                        </div>
                    </div>
                    <div class="sp-quick-actions" style="margin-top: 1.25rem;">
                        <?php if ($email !== ''): ?>
                            <a href="mailto:<?= esc($email, 'attr') ?>?subject=Job%20Application" class="sp-btn sp-btn-primary"><i class="fas fa-paper-plane"></i> Send Your CV</a>
                        <?php endif; ?>
                        <?php if ($contactEnabled): ?>
                            <a href="<?= site_url('pages/contact') ?>" class="sp-btn sp-btn-ghost"><i class="fas fa-envelope"></i> Contact Us</a>
                        <?php endif; ?>
                    </div>
                </aside>
            </div>

            <div class="sp-cta-card">
                <div>
                    <h3>Don't see a matching role?</h3>
                    <p>We are always happy to hear from talented people. Send us your profile anyway.</p>
                </div>
                <div class="sp-btn-row">
                    <?php if ($email !== ''): ?>
                        <a href="mailto:<?= esc($email, 'attr') ?>?subject=General%20Application" class="sp-btn sp-btn-primary"><i class="fas fa-envelope"></i> Email Your Profile</a>
                    <?php endif; ?>
                    <a href="<?= site_url('pages/about') ?>" class="sp-btn sp-btn-ghost"><i class="fas fa-circle-info"></i> About Us</a>
                </div>
            </div>
        </div>
    </section>
</main>
