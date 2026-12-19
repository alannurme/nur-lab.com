<?php
/**
 * Tools listing page - unified marketplace design (same as Services/Resources).
 *
 * @var array $groupedTools
 * @var array $catIcons
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$siteName = (string) setting('site_name', 'NUR LAB');

$allTools = [];
foreach ($groupedTools as $catName => $catTools) {
    foreach ($catTools as $tool) {
        $tool['_cat'] = $catName;
        $allTools[] = $tool;
    }
}
$totalTools = count($allTools);
?>
<div class="services-page">
    <div class="aurora-bg">
        <div class="aurora-blob blob-1"></div>
        <div class="aurora-blob blob-2"></div>
        <div class="aurora-blob blob-3"></div>
    </div>

    <section class="svc-hero">
        <div class="container">
            <span class="svc-hero-pill"><i class="fas fa-tools"></i> NUR LAB Tools Hub</span>
            <h1 class="svc-hero-title"><?= $h($siteName) ?> <span>Tools</span></h1>
            <p class="svc-hero-subtitle">Professional-grade utilities and curated digital resources. Fast, precise, and completely accessible.</p>
        </div>
    </section>

    <div class="container svc-listing-shell">
        <?php if ($totalTools === 0): ?>
            <div class="svc-empty-card">
                <i class="fas fa-toolbox"></i>
                <p>No tools are available right now.<br>Please check back later.</p>
            </div>
        <?php else: ?>
            <div class="svc-gig-toolbar">
                <div class="svc-gig-search">
                    <i class="fas fa-search"></i>
                    <input type="text" id="toolGigSearch" placeholder="What tool are you looking for today?" autocomplete="off">
                </div>
                <div class="svc-gig-filters" id="toolGigFilters">
                    <button type="button" class="svc-gig-pill active" data-filter="all">All <span><?= $totalTools ?></span></button>
                    <?php foreach ($groupedTools as $category => $category_tools): ?>
                        <button type="button" class="svc-gig-pill" data-filter="<?= $h($category) ?>">
                            <?= $h($category) ?> <span><?= count($category_tools) ?></span>
                        </button>
                    <?php endforeach ?>
                </div>
            </div>

            <div class="svc-gig-results-bar">
                <span id="toolGigCount"><?= $totalTools ?> <?= $totalTools === 1 ? 'tool' : 'tools' ?> available</span>
                <span class="svc-gig-sort-note"><i class="fas fa-bolt"></i> Free and instant access</span>
            </div>

            <div class="svc-gig-grid" id="toolGigGrid">
                <?php foreach ($allTools as $tool):
                    $catName = $tool['_cat'];
                    $isExt   = ! empty($tool['external_url']);
                    $toolUrl = $isExt
                        ? (string) $tool['external_url']
                        : (! empty($tool['page_slug']) ? site_url(ltrim((string) $tool['page_slug'], '/')) : site_url('pages/tool/' . ($tool['slug'] ?? $tool['id'])));
                    $target  = $isExt ? ' target="_blank" rel="noopener"' : '';
                    $img     = ! empty($tool['image']) ? media_url($tool['image']) : '';

                    $tIcon = (string) ($tool['icon'] ?? 'fa-tools');
                    if (! str_contains($tIcon, 'fas ') && ! str_contains($tIcon, 'fab ') && ! str_contains($tIcon, 'far ')) {
                        $tIcon = 'fas ' . $tIcon;
                    }

                    $searchText = strtolower(trim(
                        ($tool['title'] ?? '') . ' ' .
                        $catName . ' ' .
                        ($tool['short_description'] ?? '') . ' ' .
                        ($tool['tags'] ?? '') . ' ' .
                        ($tool['slug'] ?? '')
                    ));
                ?>
                    <div class="svc-gig-card tool-filter-item" data-category="<?= $h($catName) ?>" data-search="<?= $h($searchText) ?>">
                        <a href="<?= $h($toolUrl) ?>"<?= $target ?> class="svc-gig-thumb">
                            <?php if ($img !== ''): ?>
                                <img src="<?= $h($img) ?>" alt="<?= $h($tool['title'] ?? '') ?>" loading="lazy">
                            <?php else: ?>
                                <span class="svc-gig-thumb-icon"><i class="<?= $h($tIcon) ?>"></i></span>
                            <?php endif; ?>
                            <span class="svc-gig-cat-badge"><?= $h($catName) ?></span>
                        </a>

                        <div class="svc-gig-body">
                            <div class="svc-gig-seller">
                                <span class="svc-gig-avatar"><img src="<?= $h(media_url(setting('site_avatar', 'assets/images/site-avatar.png'))) ?>" alt="<?= $h($siteName) ?>" loading="lazy"></span>
                                <span class="svc-gig-seller-name"><?= $h($siteName) ?></span>
                                <span class="svc-gig-level">Free</span>
                            </div>

                            <a href="<?= $h($toolUrl) ?>"<?= $target ?> class="svc-gig-title"><?= $h($tool['title'] ?? '') ?></a>
                            <p class="svc-gig-desc"><?= $h($tool['short_description'] ?? 'Professional-grade digital tool.') ?></p>

                            <div class="svc-gig-footer">
                                <div class="svc-gig-price">
                                    <span>Access</span>
                                    <strong>Free</strong>
                                </div>
                                <span class="svc-gig-delivery">
                                    <?php if ($isExt): ?>
                                        <i class="fas fa-external-link-alt"></i> External Link
                                    <?php else: ?>
                                        <i class="fas fa-bolt"></i> Instant Access
                                    <?php endif; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>

            <div class="svc-empty-card" id="toolGigNoResults" style="display: none;">
                <i class="fas fa-search"></i>
                <p>No tools match your search.<br>Try a different keyword or category.</p>
            </div>
        <?php endif ?>
    </div>

    <section class="cta-section">
        <div class="container">
            <div class="cta-card">
                <h2>Need a Custom Tool?</h2>
                <p style="color: rgba(255, 255, 255, 0.5); font-size: 1.1rem; margin-bottom: 2.5rem;">
                    Can't find the utility you need? We build custom tools tailored for your workflow.
                </p>
                <a href="<?= site_url('pages/contact') ?>" class="btn btn-primary-premium">Get a Free Quote</a>
            </div>
        </div>
    </section>
</div>

<script>
(function() {
    var searchInput = document.getElementById('toolGigSearch');
    if (!searchInput) return;

    var cards = Array.prototype.slice.call(document.querySelectorAll('#toolGigGrid .tool-filter-item'));
    var pills = Array.prototype.slice.call(document.querySelectorAll('#toolGigFilters .svc-gig-pill'));
    var countEl = document.getElementById('toolGigCount');
    var noResults = document.getElementById('toolGigNoResults');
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
            countEl.textContent = visible + (visible === 1 ? ' tool available' : ' tools available');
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
