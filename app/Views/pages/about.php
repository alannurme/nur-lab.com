<?php
/**
 * About page — designed layout with editable text from site_pages.
 *
 * @var array  $page
 * @var string $contentHtml
 * @var bool   $contactEnabled
 */
$title          = (string) ($page['title'] ?? 'About Us');
$subtitle       = trim((string) ($page['subtitle'] ?? ''));
$contactEnabled = ! empty($contactEnabled);
?>
<main class="sp-page sp-about-page">
    <section class="sp-hero">
        <div class="sp-hero-inner">
            <span class="sp-eyebrow"><i class="fas fa-circle-info"></i> Who We Are</span>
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

                <aside class="sp-stats-card">
                    <div class="sp-stats-head"><i class="fas fa-chart-line me-1"></i> Our Impact</div>
                    <div class="sp-stats-list">
                        <div class="sp-stat">
                            <div class="sp-stat-icon"><i class="fas fa-award"></i></div>
                            <div>
                                <div class="sp-stat-num">15+</div>
                                <div class="sp-stat-label">Years of Excellence</div>
                            </div>
                        </div>
                        <div class="sp-stat">
                            <div class="sp-stat-icon"><i class="fas fa-diagram-project"></i></div>
                            <div>
                                <div class="sp-stat-num">500+</div>
                                <div class="sp-stat-label">Projects Delivered</div>
                            </div>
                        </div>
                        <div class="sp-stat">
                            <div class="sp-stat-icon"><i class="fas fa-face-smile"></i></div>
                            <div>
                                <div class="sp-stat-num">250+</div>
                                <div class="sp-stat-label">Happy Clients</div>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>

            <div class="sp-cta-card">
                <div>
                    <h3>Ready to build something great?</h3>
                    <p>Explore our services or talk to our team about your next project.</p>
                </div>
                <div class="sp-btn-row">
                    <a href="<?= site_url('services') ?>" class="sp-btn sp-btn-primary"><i class="fas fa-briefcase"></i> Our Services</a>
                    <?php if ($contactEnabled): ?>
                        <a href="<?= site_url('pages/contact') ?>" class="sp-btn sp-btn-ghost"><i class="fas fa-envelope"></i> Contact Us</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>
