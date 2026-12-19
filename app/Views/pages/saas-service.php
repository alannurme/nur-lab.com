<?php
/**
 * SaaS Service listing page - unified marketplace design (same as Services/Resources).
 *
 * @var array $groupedSaasServices
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$siteName = (string) setting('site_name', 'NUR LAB');
$normalizeIcon = static function (string $icon): string {
    $icon = trim($icon);
    if ($icon === '') {
        return 'fas fa-rocket';
    }
    if (! str_contains($icon, 'fas ') && ! str_contains($icon, 'fab ') && ! str_contains($icon, 'far ')) {
        return 'fas ' . $icon;
    }
    return $icon;
};

$allSaas       = [];
$saasCatCounts = [];
foreach ($groupedSaasServices as $catName => $catItems) {
    $c = 0;
    foreach ($catItems as $item) {
        $url = trim((string) ($item['website_url'] ?? ''));
        if ($url === '') {
            continue;
        }
        $item['_cat'] = $catName;
        $allSaas[]    = $item;
        $c++;
    }
    $saasCatCounts[$catName] = $c;
}
$totalSaas = count($allSaas);
?>
<div class="services-page">
    <div class="aurora-bg">
        <div class="aurora-blob blob-1"></div>
        <div class="aurora-blob blob-2"></div>
        <div class="aurora-blob blob-3"></div>
    </div>

    <section class="svc-hero">
        <div class="container">
            <span class="svc-hero-pill"><i class="fas fa-rocket"></i> SaaS Service</span>
            <h1 class="svc-hero-title"><?= $h($siteName) ?> <span>SaaS Service</span></h1>
            <p class="svc-hero-subtitle">Explore our SaaS services. Click any service to open its website directly.</p>
        </div>
    </section>

    <div class="container svc-listing-shell">
        <?php if ($totalSaas === 0): ?>
            <div class="svc-empty-card">
                <i class="fas fa-rocket"></i>
                <p>No SaaS Service Available Yet.<br>We are adding our SaaS services soon. Please check back later!</p>
            </div>
        <?php else: ?>
            <div class="svc-gig-toolbar">
                <div class="svc-gig-search">
                    <i class="fas fa-search"></i>
                    <input type="text" id="saasGigSearch" placeholder="What SaaS service are you looking for today?" autocomplete="off">
                </div>
                <div class="svc-gig-filters" id="saasGigFilters">
                    <button type="button" class="svc-gig-pill active" data-filter="all">All <span><?= $totalSaas ?></span></button>
                    <?php foreach ($groupedSaasServices as $category => $category_items): ?>
                        <button type="button" class="svc-gig-pill" data-filter="<?= $h($category) ?>">
                            <?= $h($category) ?> <span><?= (int) ($saasCatCounts[$category] ?? 0) ?></span>
                        </button>
                    <?php endforeach ?>
                </div>
            </div>

            <div class="svc-gig-results-bar">
                <span id="saasGigCount"><?= $totalSaas ?> SaaS <?= $totalSaas === 1 ? 'service' : 'services' ?> available</span>
                <span class="svc-gig-sort-note"><i class="fas fa-globe"></i> Click any service to open its website</span>
            </div>

            <div class="svc-gig-grid" id="saasGigGrid">
                <?php foreach ($allSaas as $item):
                    $catName   = $item['_cat'];
                    $url       = trim((string) ($item['website_url'] ?? ''));
                    $image     = trim((string) ($item['image'] ?? ''));
                    $icon      = $normalizeIcon((string) ($item['icon'] ?? ''));
                    $plan      = trim((string) ($item['price_label'] ?? ''));
                    $shortDesc = trim((string) ($item['short_description'] ?? ''));
                    if ($shortDesc === '') {
                        $shortDesc = 'External SaaS service. Click to open the website.';
                    }
                    $searchText = strtolower(trim(
                        ($item['title'] ?? '') . ' ' .
                        $catName . ' ' .
                        $shortDesc . ' ' .
                        $plan . ' ' .
                        $url
                    ));
                ?>
                    <div class="svc-gig-card saas-filter-item" data-category="<?= $h($catName) ?>" data-search="<?= $h($searchText) ?>">
                        <a href="<?= $h($url) ?>" target="_blank" rel="noopener" class="svc-gig-thumb" title="Open <?= $h($item['title'] ?? '') ?>">
                            <?php if ($image !== ''): ?>
                                <img src="<?= $h(media_url($image)) ?>" alt="<?= $h($item['title'] ?? '') ?>" loading="lazy">
                            <?php else: ?>
                                <span class="svc-gig-thumb-icon"><i class="<?= $h($icon) ?>"></i></span>
                            <?php endif; ?>
                            <span class="svc-gig-cat-badge"><?= $h($catName) ?></span>
                        </a>

                        <div class="svc-gig-body">
                            <div class="svc-gig-seller">
                                <span class="svc-gig-avatar"><img src="<?= $h(media_url(setting('site_avatar', 'assets/images/site-avatar.png'))) ?>" alt="<?= $h($siteName) ?>" loading="lazy"></span>
                                <span class="svc-gig-seller-name"><?= $h($siteName) ?></span>
                                <span class="svc-gig-level">SaaS</span>
                            </div>

                            <a href="<?= $h($url) ?>" target="_blank" rel="noopener" class="svc-gig-title"><?= $h($item['title'] ?? '') ?></a>
                            <p class="svc-gig-desc"><?= $h($shortDesc) ?></p>

                            <div class="svc-gig-footer">
                                <div class="svc-gig-price">
                                    <span>Plan</span>
                                    <strong><?= $h($plan !== '' ? $plan : 'Free') ?></strong>
                                </div>
                                <a href="<?= $h($url) ?>" target="_blank" rel="noopener" class="svc-gig-visit">
                                    <i class="fas fa-external-link-alt"></i> Visit
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>

            <div class="svc-empty-card" id="saasGigNoResults" style="display: none;">
                <i class="fas fa-search"></i>
                <p>No SaaS services match your search.<br>Try a different keyword or category.</p>
            </div>
        <?php endif ?>
    </div>

    <section class="cta-section">
        <div class="container">
            <div class="cta-card">
                <h2>Need a Custom SaaS Solution?</h2>
                <p style="color: rgba(255, 255, 255, 0.5); font-size: 1.1rem; margin-bottom: 2.5rem;">
                    Can't find the SaaS service you need? We build bespoke solutions tailored for your business.
                </p>
                <a href="<?= site_url('pages/contact') ?>" class="btn btn-primary-premium">Get a Free Quote</a>
            </div>
        </div>
    </section>
</div>

<script>
(function() {
    var searchInput = document.getElementById('saasGigSearch');
    if (!searchInput) return;

    var cards = Array.prototype.slice.call(document.querySelectorAll('#saasGigGrid .saas-filter-item'));
    var pills = Array.prototype.slice.call(document.querySelectorAll('#saasGigFilters .svc-gig-pill'));
    var countEl = document.getElementById('saasGigCount');
    var noResults = document.getElementById('saasGigNoResults');
    var activeFilter = 'all';

    function applyFilters() {
        var q = (searchInput.value || '').trim().toLowerCase();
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
            countEl.textContent = visible + (visible === 1 ? ' SaaS service available' : ' SaaS services available');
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

    searchInput.addEventListener('input', applyFilters);
})();
</script>
