<?php
/**
 * Contact page — designed layout with editable text from site_pages.
 *
 * @var array  $page
 * @var string $contentHtml
 */
$title    = (string) ($page['title'] ?? 'Contact Us');
$subtitle = trim((string) ($page['subtitle'] ?? ''));

$email     = trim((string) setting('site_email', ''));
$phone     = trim((string) setting('site_phone', ''));
$waRaw     = trim((string) setting('top_bar_wa', ''));
$waDigits  = preg_replace('/[^0-9]/', '', $waRaw);
$address   = trim((string) setting('site_address', ''));
$phoneDial = preg_replace('/[^0-9+]/', '', $phone);
$mapsUrl   = $address !== '' ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($address) : '';
?>
<main class="sp-page sp-contact-page">
    <section class="sp-hero">
        <div class="sp-hero-inner">
            <span class="sp-eyebrow"><i class="fas fa-headset"></i> Get In Touch</span>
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
            <div class="sp-contact-cards">
                <?php if ($email !== ''): ?>
                    <a href="mailto:<?= esc($email, 'attr') ?>" class="sp-contact-card">
                        <div class="sp-contact-icon"><i class="fas fa-envelope"></i></div>
                        <div class="sp-contact-label">Email Us</div>
                        <div class="sp-contact-value"><?= esc($email) ?></div>
                        <div class="sp-contact-sub">We reply within one business day</div>
                    </a>
                <?php endif; ?>

                <?php if ($phone !== ''): ?>
                    <a href="tel:<?= esc($phoneDial, 'attr') ?>" class="sp-contact-card">
                        <div class="sp-contact-icon"><i class="fas fa-phone-volume"></i></div>
                        <div class="sp-contact-label">Call Us</div>
                        <div class="sp-contact-value"><?= esc($phone) ?></div>
                        <div class="sp-contact-sub">Sat–Thu, 10:00 AM – 7:00 PM</div>
                    </a>
                <?php endif; ?>

                <?php if ($waDigits !== ''): ?>
                    <a href="https://wa.me/<?= esc($waDigits, 'attr') ?>" target="_blank" rel="noopener" class="sp-contact-card">
                        <div class="sp-contact-icon"><i class="fab fa-whatsapp"></i></div>
                        <div class="sp-contact-label">WhatsApp</div>
                        <div class="sp-contact-value"><?= esc($waRaw) ?></div>
                        <div class="sp-contact-sub">Fastest way to reach our team</div>
                    </a>
                <?php endif; ?>

                <?php if ($address !== ''): ?>
                    <a href="<?= esc($mapsUrl, 'attr') ?>" target="_blank" rel="noopener" class="sp-contact-card">
                        <div class="sp-contact-icon"><i class="fas fa-location-dot"></i></div>
                        <div class="sp-contact-label">Visit Us</div>
                        <div class="sp-contact-value"><?= esc($address) ?></div>
                        <div class="sp-contact-sub">Open in Google Maps</div>
                    </a>
                <?php endif; ?>
            </div>

            <div class="sp-contact-layout">
                <div class="sp-card">
                    <div class="sp-prose">
                        <?= $contentHtml ?>
                    </div>
                </div>

                <aside class="sp-quick-card">
                    <h3>Quick Actions</h3>
                    <p>Choose the channel that works best for you — our team is ready to help with your project.</p>
                    <div class="sp-quick-actions">
                        <?php if ($email !== ''): ?>
                            <a href="mailto:<?= esc($email, 'attr') ?>" class="sp-btn sp-btn-primary"><i class="fas fa-envelope"></i> Email Us</a>
                        <?php endif; ?>
                        <?php if ($phone !== ''): ?>
                            <a href="tel:<?= esc($phoneDial, 'attr') ?>" class="sp-btn sp-btn-ghost"><i class="fas fa-phone"></i> Call Now</a>
                        <?php endif; ?>
                        <?php if ($waDigits !== ''): ?>
                            <a href="https://wa.me/<?= esc($waDigits, 'attr') ?>" target="_blank" rel="noopener" class="sp-btn sp-btn-ghost"><i class="fab fa-whatsapp"></i> Chat on WhatsApp</a>
                        <?php endif; ?>
                        <a href="<?= site_url('services') ?>" class="sp-btn sp-btn-ghost"><i class="fas fa-briefcase"></i> Browse Services</a>
                    </div>
                </aside>
            </div>
        </div>
    </section>
</main>
