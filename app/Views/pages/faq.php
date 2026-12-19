<?php
/**
 * FAQ page — designed accordion layout with editable text from site_pages.
 *
 * @var array  $page
 * @var string $introHtml
 * @var array  $sections
 * @var bool   $contactEnabled
 */
$title          = (string) ($page['title'] ?? 'Frequently Asked Questions');
$subtitle       = trim((string) ($page['subtitle'] ?? ''));
$introHtml      = (string) ($introHtml ?? '');
$sections       = is_array($sections ?? null) ? $sections : [];
$contactEnabled = ! empty($contactEnabled);
$email          = trim((string) setting('site_email', ''));
?>
<main class="sp-page sp-faq-page">
    <section class="sp-hero">
        <div class="sp-hero-inner">
            <span class="sp-eyebrow"><i class="fas fa-circle-question"></i> Help Center</span>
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
            <div class="sp-faq-wrap">
                <?php if ($introHtml !== ''): ?>
                    <div class="sp-card sp-faq-intro">
                        <div class="sp-prose"><?= $introHtml ?></div>
                    </div>
                <?php endif; ?>

                <?php if ($sections === []): ?>
                    <div class="sp-card">
                        <p style="margin:0; color: var(--text-dim);">No questions have been added yet.</p>
                    </div>
                <?php else: ?>
                    <div class="sp-faq-list">
                        <?php foreach ($sections as $index => $section): ?>
                            <details class="sp-faq-item" id="<?= esc($section['id'], 'attr') ?>" <?= $index === 0 ? 'open' : '' ?>>
                                <summary>
                                    <span class="sp-faq-num"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                                    <span class="sp-faq-q"><?= esc((string) $section['title']) ?></span>
                                    <i class="fas fa-chevron-down sp-faq-chevron"></i>
                                </summary>
                                <div class="sp-faq-a sp-prose">
                                    <?= $section['html'] ?>
                                </div>
                            </details>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="sp-cta-card">
                    <div>
                        <h3>Still have a question?</h3>
                        <p>Our team is happy to help you choose the right service or package.</p>
                    </div>
                    <div class="sp-btn-row">
                        <?php if ($contactEnabled): ?>
                            <a href="<?= site_url('pages/contact') ?>" class="sp-btn sp-btn-primary"><i class="fas fa-envelope"></i> Contact Us</a>
                        <?php elseif ($email !== ''): ?>
                            <a href="mailto:<?= esc($email, 'attr') ?>" class="sp-btn sp-btn-primary"><i class="fas fa-envelope"></i> Email Us</a>
                        <?php endif; ?>
                        <a href="<?= site_url('services') ?>" class="sp-btn sp-btn-ghost"><i class="fas fa-briefcase"></i> Browse Services</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>
