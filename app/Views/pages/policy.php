<?php
/**
 * Policy page (Privacy Policy, Terms & Conditions, Refund Policy) —
 * designed layout with editable text from site_pages.
 *
 * @var array  $page
 * @var string $contentHtml
 * @var array  $toc
 * @var bool   $contactEnabled
 * @var array  $otherPolicies
 */
$title          = (string) ($page['title'] ?? 'Policy');
$subtitle       = trim((string) ($page['subtitle'] ?? ''));
$updatedAt      = ! empty($page['updated_at']) ? date('M d, Y', strtotime((string) $page['updated_at'])) : '';
$toc            = is_array($toc ?? null) ? $toc : [];
$contactEnabled = ! empty($contactEnabled);
$otherPolicies  = is_array($otherPolicies ?? null) ? $otherPolicies : [];
$email          = trim((string) setting('site_email', ''));
?>
<main class="sp-page sp-policy-page">
    <section class="sp-hero">
        <div class="sp-hero-inner">
            <span class="sp-eyebrow"><i class="fas fa-shield-halved"></i> Legal &amp; Policies</span>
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
            <div class="sp-policy-layout">
                <?php if ($toc !== []): ?>
                    <aside class="sp-toc">
                        <div class="sp-toc-title"><i class="fas fa-list-ul"></i> On This Page</div>
                        <?php foreach ($toc as $item): ?>
                            <a href="#<?= esc($item['id'], 'attr') ?>" class="<?= (int) ($item['level'] ?? 2) === 3 ? 'sp-toc-sub' : '' ?>">
                                <?= esc($item['text']) ?>
                            </a>
                        <?php endforeach; ?>
                    </aside>
                <?php endif; ?>

                <div class="sp-policy-body">
                    <div class="sp-meta-row">
                        <?php if ($updatedAt !== ''): ?>
                            <span class="sp-meta-pill"><i class="fas fa-clock-rotate-left"></i> Last Updated: <?= esc($updatedAt) ?></span>
                        <?php endif; ?>
                        <span><i class="fas fa-building-columns me-1"></i> <?= esc((string) setting('site_name', 'NUR LAB')) ?></span>
                    </div>

                    <div class="sp-prose">
                        <?= $contentHtml ?>
                    </div>

                    <div class="sp-policy-foot">
                        <p>Questions about this policy? Our team is happy to help.</p>
                        <div class="sp-btn-row">
                            <?php if ($contactEnabled): ?>
                                <a href="<?= site_url('pages/contact') ?>" class="sp-btn sp-btn-primary"><i class="fas fa-envelope"></i> Contact Us</a>
                            <?php elseif ($email !== ''): ?>
                                <a href="mailto:<?= esc($email, 'attr') ?>" class="sp-btn sp-btn-primary"><i class="fas fa-envelope"></i> Email Us</a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($otherPolicies !== []): ?>
                        <div class="sp-policy-foot">
                            <p>Other policies</p>
                            <div class="sp-legal-links">
                                <?php foreach ($otherPolicies as $other): ?>
                                    <a href="<?= site_url('pages/' . $other['slug']) ?>"><i class="fas fa-file-shield"></i> <?= esc((string) $other['title']) ?></a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>
