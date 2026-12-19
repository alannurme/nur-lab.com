<?php
/**
 * Resource Management listing page (CodeCanyon-style digital resources).
 *
 * @var array $groupedResources
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$siteName = (string) setting('site_name', 'NUR LAB');
$placeholder = 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&q=80&w=800';

$allResources = [];
foreach ($groupedResources as $catName => $catResources) {
    foreach ($catResources as $resource) {
        $resource['_cat'] = $catName;
        $allResources[] = $resource;
    }
}
$totalCount = count($allResources);
?>
<div class="services-page">
    <div class="aurora-bg">
        <div class="aurora-blob blob-1"></div>
        <div class="aurora-blob blob-2"></div>
        <div class="aurora-blob blob-3"></div>
    </div>

    <section class="svc-hero">
        <div class="container">
            <span class="svc-hero-pill"><i class="fas fa-cubes"></i> NUR LAB Resource Marketplace</span>
            <h1 class="svc-hero-title"><?= $h($siteName) ?> <span>Resources</span></h1>
            <p class="svc-hero-subtitle">Browse our ready-to-use digital resources, compare licenses and order securely online.</p>
        </div>
    </section>

    <div class="container svc-listing-shell">
        <?php if ($totalCount === 0): ?>
            <div class="svc-empty-card">
                <i class="fas fa-cubes"></i>
                <p>No resources are available right now.<br>Please check back later.</p>
            </div>
        <?php else: ?>
            <div class="svc-gig-toolbar">
                <div class="svc-gig-search">
                    <i class="fas fa-search"></i>
                    <input type="text" id="resGigSearch" placeholder="What resource are you looking for today?" autocomplete="off">
                </div>
                <div class="svc-gig-filters" id="resGigFilters">
                    <button type="button" class="svc-gig-pill active" data-filter="all">All <span><?= $totalCount ?></span></button>
                    <?php foreach ($groupedResources as $catName => $catResources): ?>
                        <button type="button" class="svc-gig-pill" data-filter="<?= $h($catName) ?>">
                            <?= $h($catName) ?> <span><?= count($catResources) ?></span>
                        </button>
                    <?php endforeach ?>
                </div>
            </div>

            <div class="svc-gig-results-bar">
                <span id="resGigCount"><?= $totalCount ?> <?= $totalCount === 1 ? 'resource' : 'resources' ?> available</span>
                <span class="svc-gig-sort-note"><i class="fas fa-shield-halved"></i> Secure ordering — login required to place an order</span>
            </div>

            <div class="svc-gig-grid" id="resGigGrid">
                <?php foreach ($allResources as $resource):
                    $catName    = $resource['_cat'];
                    $link       = site_url('resource/' . ($resource['slug'] ?: $resource['id']));
                    $img        = ! empty($resource['image']) ? media_url($resource['image']) : $placeholder;
                    $price      = (float) ($resource['price'] ?? 0);
                    $licenseOn  = (int) ($resource['license_enabled'] ?? 0) === 1;
                    $priceLabel = $price > 0 ? 'Price' : 'Free';
                    $priceDisplay = $price > 0 ? '৳' . number_format($price) : 'Free';

                    $searchText = strtolower(trim(
                        ($resource['title'] ?? '') . ' ' .
                        $catName . ' ' .
                        ($resource['short_description'] ?? '') . ' ' .
                        ($resource['tags'] ?? '')
                    ));
                ?>
                    <div class="svc-gig-card" data-category="<?= $h($catName) ?>" data-search="<?= $h($searchText) ?>">
                        <a href="<?= $h($link) ?>" class="svc-gig-thumb">
                            <img src="<?= $h($img) ?>" alt="<?= $h($resource['title']) ?>" loading="lazy">
                            <span class="svc-gig-cat-badge"><?= $h($catName) ?></span>
                        </a>

                        <div class="svc-gig-body">
                            <div class="svc-gig-seller">
                                <span class="svc-gig-avatar"><img src="<?= $h(media_url(setting('site_avatar', 'assets/images/site-avatar.png'))) ?>" alt="<?= $h($siteName) ?>" loading="lazy"></span>
                                <span class="svc-gig-seller-name"><?= $h($siteName) ?></span>
                                <span class="svc-gig-level">Pro</span>
                            </div>

                            <a href="<?= $h($link) ?>" class="svc-gig-title"><?= $h($resource['title']) ?></a>
                            <p class="svc-gig-desc"><?= $h($resource['short_description'] ?: ($resource['description'] ?? '')) ?></p>

                            <div class="svc-gig-footer">
                                <div class="svc-gig-price">
                                    <span><?= $h($priceLabel) ?></span>
                                    <strong><?= $h($priceDisplay) ?></strong>
                                </div>
                                <div class="svc-gig-delivery">
                                    <?php if ($licenseOn): ?>
                                        <i class="fas fa-key"></i> License Included
                                    <?php else: ?>
                                        <i class="fas fa-lock-open"></i> No License
                                    <?php endif ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>

            <div class="svc-empty-card" id="resGigNoResults" style="display: none;">
                <i class="fas fa-search"></i>
                <p>No resources match your search.<br>Try a different keyword or category.</p>
            </div>
        <?php endif ?>
    </div>

    <section class="cta-section">
        <div class="container">
            <div class="cta-card">
                <h2>Need a Custom Resource?</h2>
                <p style="color: rgba(255, 255, 255, 0.5); font-size: 1.1rem; margin-bottom: 2.5rem;">
                    Don't see what you're looking for? We build bespoke solutions tailored for your business.
                </p>
                <a href="<?= site_url('pages/contact') ?>" class="btn btn-primary-premium">Get a Free Quote</a>
            </div>
        </div>
    </section>
</div>

<script>
(function() {
    var grid = document.getElementById('resGigGrid');
    if (!grid) return;

    var cards = Array.prototype.slice.call(grid.querySelectorAll('.svc-gig-card'));
    var pills = Array.prototype.slice.call(document.querySelectorAll('#resGigFilters .svc-gig-pill'));
    var searchInput = document.getElementById('resGigSearch');
    var countEl = document.getElementById('resGigCount');
    var noResults = document.getElementById('resGigNoResults');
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
            countEl.textContent = visible + (visible === 1 ? ' resource available' : ' resources available');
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
