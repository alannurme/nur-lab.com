<?php
/**
 * Services listing page - ported 1:1 from legacy pages/services.php.
 *
 * @var array $groupedServices
 */
$placeholder = 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&q=80&w=800';
?>
<div class="services-page">
    <div class="aurora-bg">
        <div class="aurora-blob blob-1"></div>
        <div class="aurora-blob blob-2"></div>
        <div class="aurora-blob blob-3"></div>
    </div>

    <section class="services-hero">
        <div class="container">
            <h1 class="hero-title" style="margin-bottom: 1rem;">Solutions <br> Marketplace</h1>
            <p class="hero-subtitle">Premium digital services designed to scale your vision to the next level.</p>
        </div>
    </section>

    <div class="container">
        <?php foreach ($groupedServices as $catName => $catServices): ?>
        <section class="category-block">
            <div class="category-header">
                <span class="product-cat"><?= esc($catName) ?></span>
                <h2 class="category-title" style="font-size: 2rem;"><?= esc($catName) ?></h2>
            </div>

            <div class="services-grid">
                <?php foreach ($catServices as $service):
                    $isExt  = ! empty($service['external_url']);
                    $link   = $isExt ? $service['external_url'] : site_url('pages/service/' . ($service['slug'] ?: $service['id']));
                    $target = $isExt ? ' target="_blank" rel="noopener"' : '';
                    $img    = ! empty($service['image']) ? media_url($service['image']) : $placeholder;

                    if ($isExt) {
                        $priceLabel   = 'External Link';
                        $priceDisplay = 'Check Price';
                    } else {
                        $priceLabel = 'Starts from';
                        if (! empty($service['price']) && (float) $service['price'] > 0) {
                            $priceDisplay = '৳' . number_format((float) $service['price']);
                        } else {
                            $packages = ! empty($service['packages']) ? json_decode((string) $service['packages'], true) : [];
                            if (! empty($packages)) {
                                $prices       = array_column($packages, 'price');
                                $priceDisplay = '৳' . number_format((float) min($prices));
                            } else {
                                $priceDisplay = 'Free';
                            }
                        }
                    }
                ?>
                <div class="service-card reveal">
                    <div class="product-thumb">
                        <span class="product-badge">Featured</span>
                        <a href="<?= esc($link, 'attr') ?>"<?= $target ?> style="display: block; width: 100%; height: 100%;">
                            <img src="<?= esc($img, 'attr') ?>" alt="<?= esc($service['title'], 'attr') ?>">
                        </a>
                    </div>

                    <div class="product-content">
                        <span class="product-cat"><?= esc($catName) ?></span>
                        <h3 class="product-title">
                            <a href="<?= esc($link, 'attr') ?>"<?= $target ?> style="color: inherit; text-decoration: none;">
                                <?= esc($service['title']) ?>
                            </a>
                        </h3>
                        <p class="product-excerpt"><?= esc($service['short_description'] ?: ($service['description'] ?? '')) ?></p>

                        <div class="product-footer">
                            <div class="product-price">
                                <span class="price-label"><?= esc($priceLabel) ?></span>
                                <span class="price-amount" style="<?= $isExt ? 'font-size: 1.1rem;' : '' ?>"><?= esc($priceDisplay) ?></span>
                            </div>
                            <a href="<?= esc($link, 'attr') ?>"<?= $target ?> class="btn-buy" title="View Details">
                                <i class="fas fa-shopping-bag"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach ?>
            </div>
        </section>
        <?php endforeach ?>
    </div>

    <section class="cta-section">
        <div class="container">
            <div class="cta-card">
                <h2>Custom Requirements?</h2>
                <p style="color: rgba(255, 255, 255, 0.5); font-size: 1.1rem; margin-bottom: 2.5rem;">
                    Don't see what you're looking for? We offer bespoke solutions tailored for your business.
                </p>
                <a href="<?= site_url('pages/contact') ?>" class="btn btn-primary-premium">Get a Free Quote</a>
            </div>
        </div>
    </section>
</div>

<script>
document.querySelectorAll('.service-card').forEach(card => {
    card.addEventListener('mousemove', e => {
        const rect = card.getBoundingClientRect();
        card.style.setProperty('--mouse-x', `${e.clientX - rect.left}px`);
        card.style.setProperty('--mouse-y', `${e.clientY - rect.top}px`);
    });
});
</script>
