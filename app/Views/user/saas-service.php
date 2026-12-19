<?php
/**
 * User panel - SaaS Service listing.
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
$totalSaas = 0;
$saasCatCounts = [];
foreach ($groupedSaasServices as $catName => $catItems) {
    $c = 0;
    foreach ($catItems as $it) {
        if (trim((string) ($it['website_url'] ?? '')) !== '') {
            $c++;
        }
    }
    $saasCatCounts[$catName] = $c;
    $totalSaas += $c;
}
?>
<?php if (empty($groupedSaasServices)): ?>
    <div class="up-card" style="margin-top: 0;">
        <div class="up-empty">
            <i class="fas fa-rocket"></i>
            No SaaS Service available right now.<br>
            Please check back later.
        </div>
    </div>
<?php else: ?>
    <div class="up-gig-toolbar">
        <div class="up-gig-search">
            <i class="fas fa-search"></i>
            <input type="text" id="upSaasSearch" placeholder="What SaaS service are you looking for today?" autocomplete="off">
        </div>
        <div class="up-gig-filters" id="upSaasFilters">
            <button type="button" class="up-gig-pill active" data-filter="all">All <span><?= $totalSaas ?></span></button>
            <?php foreach ($groupedSaasServices as $category => $category_items): ?>
                <button type="button" class="up-gig-pill" data-filter="<?= $h($category) ?>">
                    <?= $h($category) ?> <span><?= (int) ($saasCatCounts[$category] ?? 0) ?></span>
                </button>
            <?php endforeach ?>
        </div>
    </div>

    <div class="up-gig-results-bar">
        <span id="upSaasCount"><?= $totalSaas ?> SaaS <?= $totalSaas === 1 ? 'service' : 'services' ?> available</span>
        <span class="up-gig-sort-note"><i class="fas fa-globe"></i> Click any service to open its website</span>
    </div>

    <?php foreach ($groupedSaasServices as $category => $category_items): ?>
        <div class="up-card up-saas-block" data-category="<?= $h($category) ?>">
            <div class="up-card-head">
                <h2 style="display:flex;align-items:center;gap:10px;">
                    <span class="up-cat-icon"><i class="fas fa-layer-group"></i></span>
                    <?= $h($category) ?>
                </h2>
                <span class="up-badge active"><?= count($category_items) ?> SaaS Service</span>
            </div>

            <div class="up-grid">
                <?php foreach ($category_items as $item):
                    $url = trim((string) ($item['website_url'] ?? ''));
                    if ($url === '') {
                        continue;
                    }
                    $image = trim((string) ($item['image'] ?? ''));
                    $icon = $normalizeIcon((string) ($item['icon'] ?? ''));
                    $plan = trim((string) ($item['price_label'] ?? ''));
                    $desc = trim((string) ($item['short_description'] ?? ''));
                    if ($desc === '') {
                        $desc = 'External SaaS service. Click to open the website.';
                    }
                ?>
                <div class="up-item-card" data-category="<?= $h($category) ?>" data-search="<?= $h(strtolower(trim(($item['title'] ?? '') . ' ' . $category . ' ' . $desc . ' ' . $plan . ' ' . $url))) ?>">
                    <div class="up-item-thumb">
                        <span class="up-item-badge" style="max-width:calc(100% - 20px);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= $h($plan !== '' ? $plan : 'SaaS Service') ?></span>
                        <?php if ($image !== ''): ?>
                            <a href="<?= $h($url) ?>" target="_blank" rel="noopener" style="display:block;width:100%;height:100%;">
                                <img src="<?= $h(media_url($image)) ?>" alt="<?= $h($item['title'] ?? '') ?>">
                            </a>
                        <?php else: ?>
                            <a href="<?= $h($url) ?>" target="_blank" rel="noopener" class="up-item-icon">
                                <i class="<?= $h($icon) ?>"></i>
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="up-item-body">
                        <span class="up-item-cat"><?= $h($category) ?></span>
                        <a href="<?= $h($url) ?>" target="_blank" rel="noopener" class="up-item-title"><?= $h($item['title'] ?? '') ?></a>
                        <p class="up-item-desc"><?= $h($desc) ?></p>

                        <div class="up-item-footer">
                            <span class="up-item-meta"><i class="fas fa-globe"></i> <?= $h($plan !== '' ? $plan : 'External website') ?></span>
                            <a href="<?= $h($url) ?>" target="_blank" rel="noopener" class="up-item-link">
                                Open SaaS Service <i class="fas fa-external-link-alt"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
    <div class="up-card" id="upSaasNoResults" style="display: none;">
        <div class="up-empty">
            <i class="fas fa-search"></i>
            No SaaS services match your search.<br>
            Try a different keyword or category.
        </div>
    </div>
    <script>
    (function() {
        var searchInput = document.getElementById('upSaasSearch');
        if (!searchInput) return;

        var items = Array.prototype.slice.call(document.querySelectorAll('.up-saas-block .up-item-card'));
        var blocks = Array.prototype.slice.call(document.querySelectorAll('.up-saas-block'));
        var pills = Array.prototype.slice.call(document.querySelectorAll('#upSaasFilters .up-gig-pill'));
        var countEl = document.getElementById('upSaasCount');
        var noResults = document.getElementById('upSaasNoResults');
        var activeFilter = 'all';

        function applyFilters() {
            var q = (searchInput.value || '').trim().toLowerCase();
            var visible = 0;

            items.forEach(function(item) {
                var cat = (item.getAttribute('data-category') || '').toLowerCase();
                var hay = item.getAttribute('data-search') || '';
                var catOk = activeFilter === 'all' || cat === activeFilter.toLowerCase();
                var qOk = q === '' || hay.indexOf(q) !== -1;
                var show = catOk && qOk;
                item.style.display = show ? '' : 'none';
                if (show) visible++;
            });

            blocks.forEach(function(block) {
                var any = Array.prototype.slice.call(block.querySelectorAll('.up-item-card')).some(function(it) {
                    return it.style.display !== 'none';
                });
                block.style.display = any ? '' : 'none';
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
<?php endif; ?>
