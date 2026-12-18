<?php
/**
 * SaaS Service listing page.
 *
 * @var array $groupedSaasServices
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$normalizeIcon = static function (string $icon): string {
    $icon = trim($icon);
    if ($icon === '') {
        return 'fas fa-rocket';
    }
    if (!str_contains($icon, 'fas ') && !str_contains($icon, 'fab ') && !str_contains($icon, 'far ')) {
        return 'fas ' . $icon;
    }
    return $icon;
};
?>
<div class="saas-service-page">
    <div class="page-header glass sw-hero">
        <div class="sw-hero-blur"></div>
        <div class="container text-center" style="position: relative; z-index: 1;">
            <span class="sw-hero-badge"><i class="fas fa-rocket"></i> SaaS Service</span>
            <h1 class="sw-hero-title">Our <span>SaaS Service</span></h1>
            <p class="lead sw-hero-sub">Explore our SaaS services. Click any service to open its website directly.</p>
        </div>
    </div>

    <section class="py-5">
        <div class="container">
            <?php if (!empty($groupedSaasServices)): ?>
                <?php foreach ($groupedSaasServices as $category => $category_items): ?>
                    <div class="sw-category-block" id="<?php echo $h(strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', (string) $category))); ?>">
                        <div class="sw-cat-head">
                            <div class="sw-cat-icon"><i class="fas fa-layer-group"></i></div>
                            <h2 class="sw-cat-title"><?php echo $h($category); ?></h2>
                            <span class="sw-cat-count"><?php echo count($category_items); ?> SaaS Service</span>
                        </div>
                        <div class="row g-4">
                            <?php foreach ($category_items as $item):
                                $url = trim((string) ($item['website_url'] ?? ''));
                                if ($url === '') {
                                    continue;
                                }
                                $image = trim((string) ($item['image'] ?? ''));
                                $icon = $normalizeIcon((string) ($item['icon'] ?? ''));
                                $plan = trim((string) ($item['price_label'] ?? ''));
                                $shortDesc = trim((string) ($item['short_description'] ?? ''));
                                if ($shortDesc === '') {
                                    $shortDesc = 'External SaaS service. Click to open the website.';
                                }
                            ?>
                            <div class="col-lg-4 col-md-6">
                                <div class="service-card-home reveal">
                                    <div class="card-thumb-home">
                                        <span class="card-badge-home"><?php echo $h($category); ?></span>
                                        <a href="<?php echo $h($url); ?>" target="_blank" rel="noopener" class="sw-thumb-link" title="Open <?php echo $h($item['title'] ?? ''); ?>">
                                            <?php if ($image !== ''): ?>
                                                <img src="<?php echo $h(media_url($image)); ?>" alt="<?php echo $h($item['title'] ?? ''); ?>" loading="lazy">
                                            <?php else: ?>
                                                <span class="sw-thumb-placeholder"><i class="<?php echo $h($icon); ?>"></i></span>
                                            <?php endif; ?>
                                        </a>
                                    </div>
                                    <div class="card-body-home">
                                        <h3 class="card-title-home">
                                            <a href="<?php echo $h($url); ?>" target="_blank" rel="noopener" class="sw-card-title-link"><?php echo $h($item['title'] ?? ''); ?></a>
                                        </h3>
                                        <p class="card-desc-home"><?php echo $h($shortDesc); ?></p>
                                        <div class="card-footer-home">
                                            <?php if ($plan !== ''): ?>
                                                <span class="sw-plan-pill"><i class="fas fa-tag"></i> <?php echo $h($plan); ?></span>
                                            <?php else: ?>
                                                <span class="sw-plan-pill"><i class="fas fa-globe"></i> External SaaS Service</span>
                                            <?php endif; ?>
                                            <a href="<?php echo $h($url); ?>" target="_blank" rel="noopener" class="sw-visit-btn">
                                                Visit Website <i class="fas fa-external-link-alt"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="sw-empty-box glass">
                    <i class="fas fa-rocket"></i>
                    <h2>No SaaS Service Available Yet</h2>
                    <p>We are adding our SaaS services soon. Please check back later!</p>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>
