<?php
/**
 * User panel - Browse Resources (CodeCanyon-style resource listing).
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
<div style="display: flex; justify-content: flex-end; margin-bottom: 14px;">
    <a href="<?= $h(site_url('user/resource-orders')) ?>" class="up-btn ghost">
        <i class="fas fa-receipt"></i> My Resource Orders
    </a>
</div>

<?php if ($totalCount === 0): ?>
    <div class="up-card" style="margin-top: 0;">
        <div class="up-empty">
            <i class="fas fa-cubes"></i>
            No resources are available right now.<br>
            Please check back later.
        </div>
    </div>
<?php else: ?>
    <div class="up-gig-toolbar">
        <div class="up-gig-search">
            <i class="fas fa-search"></i>
            <input type="text" id="upResSearch" placeholder="What resource are you looking for today?" autocomplete="off">
        </div>
        <div class="up-gig-filters" id="upResFilters">
            <button type="button" class="up-gig-pill active" data-filter="all">All <span><?= $totalCount ?></span></button>
            <?php foreach ($groupedResources as $catName => $catResources): ?>
                <button type="button" class="up-gig-pill" data-filter="<?= $h($catName) ?>">
                    <?= $h($catName) ?> <span><?= count($catResources) ?></span>
                </button>
            <?php endforeach ?>
        </div>
    </div>

    <div class="up-gig-results-bar">
        <span id="upResCount"><?= $totalCount ?> <?= $totalCount === 1 ? 'resource' : 'resources' ?> available</span>
        <span class="up-gig-sort-note"><i class="fas fa-shield-halved"></i> Secure ordering with online payment</span>
    </div>

    <div class="up-gig-grid" id="upResGrid">
        <?php foreach ($allResources as $resource):
            $catName      = $resource['_cat'];
            $link         = site_url('user/resource/' . ($resource['slug'] ?: $resource['id']));
            $img          = ! empty($resource['image']) ? media_url($resource['image']) : $placeholder;
            $price        = (float) ($resource['price'] ?? 0);
            $licenseOn    = (int) ($resource['license_enabled'] ?? 0) === 1;
            $priceLabel   = $price > 0 ? 'Price' : 'Free';
            $priceDisplay = $price > 0 ? '৳' . number_format($price) : 'Free';

            $searchText = strtolower(trim(
                ($resource['title'] ?? '') . ' ' .
                $catName . ' ' .
                ($resource['short_description'] ?? '') . ' ' .
                ($resource['tags'] ?? '')
            ));
        ?>
            <div class="up-gig-card" data-category="<?= $h($catName) ?>" data-search="<?= $h($searchText) ?>">
                <a href="<?= $h($link) ?>" class="up-gig-thumb">
                    <img src="<?= $h($img) ?>" alt="<?= $h($resource['title']) ?>" loading="lazy">
                    <span class="up-gig-cat-badge"><?= $h($catName) ?></span>
                </a>

                <div class="up-gig-body">
                    <div class="up-gig-seller">
                        <span class="up-gig-avatar"><img src="<?= $h(media_url(setting('site_avatar', 'assets/images/site-avatar.png'))) ?>" alt="<?= $h($siteName) ?>" loading="lazy"></span>
                        <span class="up-gig-seller-name"><?= $h($siteName) ?></span>
                        <span class="up-gig-level">Pro</span>
                    </div>

                    <a href="<?= $h($link) ?>" class="up-gig-title"><?= $h($resource['title']) ?></a>
                    <p class="up-gig-desc"><?= $h($resource['short_description'] ?: ($resource['description'] ?? '')) ?></p>

                    <div class="up-gig-footer">
                        <div class="up-gig-price">
                            <span><?= $h($priceLabel) ?></span>
                            <strong><?= $h($priceDisplay) ?></strong>
                        </div>
                        <div class="up-gig-delivery">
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

    <div class="up-card" id="upResNoResults" style="display: none;">
        <div class="up-empty">
            <i class="fas fa-search"></i>
            No resources match your search.<br>
            Try a different keyword or category.
        </div>
    </div>

    <script>
    (function() {
        var grid = document.getElementById('upResGrid');
        if (!grid) return;

        var cards = Array.prototype.slice.call(grid.querySelectorAll('.up-gig-card'));
        var pills = Array.prototype.slice.call(document.querySelectorAll('#upResFilters .up-gig-pill'));
        var searchInput = document.getElementById('upResSearch');
        var countEl = document.getElementById('upResCount');
        var noResults = document.getElementById('upResNoResults');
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
<?php endif ?>
