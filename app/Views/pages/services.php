<?php
/**
 * Services listing page (Fiverr-style gig listing).
 *
 * @var array $groupedServices
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$siteName = (string) setting('site_name', 'NUR LAB');
$placeholder = 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&q=80&w=800';

$allServices = [];
foreach ($groupedServices as $catName => $catServices) {
    foreach ($catServices as $service) {
        $service['_cat'] = $catName;
        $allServices[] = $service;
    }
}
$totalCount = count($allServices);
?>
<div class="services-page">
    <div class="aurora-bg">
        <div class="aurora-blob blob-1"></div>
        <div class="aurora-blob blob-2"></div>
        <div class="aurora-blob blob-3"></div>
    </div>

    <section class="svc-hero">
        <div class="container">
            <span class="svc-hero-pill"><i class="fas fa-bolt"></i> NUR LAB Services Marketplace</span>
            <h1 class="svc-hero-title"><?= $h($siteName) ?> <span>Services</span></h1>
            <p class="svc-hero-subtitle">Browse our professional services, compare packages and order securely online.</p>
        </div>
    </section>

    <div class="container svc-listing-shell">
        <?php if ($totalCount === 0): ?>
            <div class="svc-empty-card">
                <i class="fas fa-concierge-bell"></i>
                <p>No services are available right now.<br>Please check back later.</p>
            </div>
        <?php else: ?>
            <div class="svc-gig-toolbar">
                <div class="svc-gig-search">
                    <i class="fas fa-search"></i>
                    <input type="text" id="svcGigSearch" placeholder="What service are you looking for today?" autocomplete="off">
                </div>
                <div class="svc-gig-filters" id="svcGigFilters">
                    <button type="button" class="svc-gig-pill active" data-filter="all">All <span><?= $totalCount ?></span></button>
                    <?php foreach ($groupedServices as $catName => $catServices): ?>
                        <button type="button" class="svc-gig-pill" data-filter="<?= $h($catName) ?>">
                            <?= $h($catName) ?> <span><?= count($catServices) ?></span>
                        </button>
                    <?php endforeach ?>
                </div>
            </div>

            <div class="svc-gig-results-bar">
                <span id="svcGigCount"><?= $totalCount ?> <?= $totalCount === 1 ? 'service' : 'services' ?> available</span>
                <span class="svc-gig-sort-note"><i class="fas fa-shield-halved"></i> Secure ordering with online payment</span>
            </div>

            <div class="svc-gig-grid" id="svcGigGrid">
                <?php foreach ($allServices as $service):
                    $catName = $service['_cat'];
                    $isExt   = ! empty($service['external_url']);
                    $link    = $isExt ? (string) $service['external_url'] : site_url('service/' . ($service['slug'] ?: $service['id']));
                    $target  = $isExt ? ' target="_blank" rel="noopener"' : '';
                    $img     = ! empty($service['image']) ? media_url($service['image']) : $placeholder;

                    $packages = ! empty($service['packages']) ? json_decode((string) $service['packages'], true) : [];
                    if (! is_array($packages)) {
                        $packages = [];
                    }

                    $minPrice    = null;
                    $minDelivery = null;
                    foreach ($packages as $pkg) {
                        if (isset($pkg['price']) && is_numeric($pkg['price'])) {
                            $p = (float) $pkg['price'];
                            if ($minPrice === null || $p < $minPrice) {
                                $minPrice = $p;
                            }
                        }
                        if (! empty($pkg['delivery']) && (int) $pkg['delivery'] > 0) {
                            $d = (int) $pkg['delivery'];
                            if ($minDelivery === null || $d < $minDelivery) {
                                $minDelivery = $d;
                            }
                        }
                    }
                    if ($minPrice === null && ! empty($service['price']) && (float) $service['price'] > 0) {
                        $minPrice = (float) $service['price'];
                    }

                    if ($isExt) {
                        $priceLabel   = 'External Resource';
                        $priceDisplay = 'Visit Site';
                    } else {
                        $priceLabel   = 'From';
                        $priceDisplay = $minPrice !== null ? '৳' . number_format($minPrice) : 'Free';
                    }

                    $searchText = strtolower(trim(
                        ($service['title'] ?? '') . ' ' .
                        $catName . ' ' .
                        ($service['subcategory'] ?? '') . ' ' .
                        ($service['short_description'] ?? '') . ' ' .
                        ($service['tags'] ?? '')
                    ));
                ?>
                    <div class="svc-gig-card" data-category="<?= $h($catName) ?>" data-search="<?= $h($searchText) ?>">
                        <a href="<?= $h($link) ?>"<?= $target ?> class="svc-gig-thumb">
                            <img src="<?= $h($img) ?>" alt="<?= $h($service['title']) ?>" loading="lazy">
                            <span class="svc-gig-cat-badge"><?= $h($catName) ?></span>
                        </a>

                        <div class="svc-gig-body">
                            <div class="svc-gig-seller">
                                <span class="svc-gig-avatar"><img src="<?= $h(media_url(setting('site_avatar', 'assets/images/site-avatar.png'))) ?>" alt="<?= $h($siteName) ?>" loading="lazy"></span>
                                <span class="svc-gig-seller-name"><?= $h($siteName) ?></span>
                                <span class="svc-gig-level">Pro</span>
                            </div>

                            <a href="<?= $h($link) ?>"<?= $target ?> class="svc-gig-title"><?= $h($service['title']) ?></a>
                            <p class="svc-gig-desc"><?= $h($service['short_description'] ?: ($service['description'] ?? '')) ?></p>

                            <div class="svc-gig-footer">
                                <div class="svc-gig-price">
                                    <span><?= $h($priceLabel) ?></span>
                                    <strong><?= $h($priceDisplay) ?></strong>
                                </div>
                                <div class="svc-gig-delivery">
                                    <?php if ($isExt): ?>
                                        <i class="fas fa-external-link-alt"></i> External Link
                                    <?php elseif ($minDelivery !== null): ?>
                                        <i class="fas fa-clock"></i> <?= (int) $minDelivery ?> Days Delivery
                                    <?php else: ?>
                                        <i class="fas fa-bolt"></i> Fast Delivery
                                    <?php endif ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>

            <div class="svc-empty-card" id="svcGigNoResults" style="display: none;">
                <i class="fas fa-search"></i>
                <p>No services match your search.<br>Try a different keyword or category.</p>
            </div>
        <?php endif ?>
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
(function() {
    var grid = document.getElementById('svcGigGrid');
    if (!grid) return;

    var cards = Array.prototype.slice.call(grid.querySelectorAll('.svc-gig-card'));
    var pills = Array.prototype.slice.call(document.querySelectorAll('.svc-gig-pill'));
    var searchInput = document.getElementById('svcGigSearch');
    var countEl = document.getElementById('svcGigCount');
    var noResults = document.getElementById('svcGigNoResults');
    var activeFilter = 'all';

    function applyFilters() {
        var q = (searchInput ? searchInput.value : '').trim().toLowerCase();
        var visible = 0;

        cards.forEach(function(card) {
            var cat = (card.getAttribute('data-category') || '').toLowerCase();
            var hay = card.getAttribute('data-search') || '';
            var catOk = activeFilter === 'all' || cat === activeFilter.toLowerCase();
            var qOk = q === '' || hay.indexOf(q) !== -1;
            var show = catOk && qOk;
            card.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        if (countEl) {
            countEl.textContent = visible + (visible === 1 ? ' service available' : ' services available');
        }
        if (noResults) {
            noResults.style.display = visible === 0 ? '' : 'none';
        }
    }

    pills.forEach(function(pill) {
        pill.addEventListener('click', function() {
            pills.forEach(function(p) { p.classList.remove('active'); });
            pill.classList.add('active');
            activeFilter = pill.getAttribute('data-filter') || 'all';
            applyFilters();
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', applyFilters);
    }
})();
</script>
