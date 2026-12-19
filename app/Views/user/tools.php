<?php
/**
 * User panel - Free Tools listing.
 *
 * @var array $groupedTools
 * @var array $catIcons
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$totalTools = 0;
foreach ($groupedTools as $category_tools_count) {
    $totalTools += count($category_tools_count);
}
?>
<?php if (empty($groupedTools)): ?>
    <div class="up-card" style="margin-top: 0;">
        <div class="up-empty">
            <i class="fas fa-toolbox"></i>
            No tools are available right now.<br>
            Please check back later.
        </div>
    </div>
<?php else: ?>
    <div class="up-gig-toolbar">
        <div class="up-gig-search">
            <i class="fas fa-search"></i>
            <input type="text" id="upToolSearch" placeholder="What tool are you looking for today?" autocomplete="off">
        </div>
        <div class="up-gig-filters" id="upToolFilters">
            <button type="button" class="up-gig-pill active" data-filter="all">All <span><?= $totalTools ?></span></button>
            <?php foreach ($groupedTools as $category => $category_tools): ?>
                <button type="button" class="up-gig-pill" data-filter="<?= $h($category) ?>">
                    <?= $h($category) ?> <span><?= count($category_tools) ?></span>
                </button>
            <?php endforeach ?>
        </div>
    </div>

    <div class="up-gig-results-bar">
        <span id="upToolCount"><?= $totalTools ?> <?= $totalTools === 1 ? 'tool' : 'tools' ?> available</span>
        <span class="up-gig-sort-note"><i class="fas fa-bolt"></i> Free and instant access</span>
    </div>

    <?php foreach ($groupedTools as $category => $category_tools):
        $c_icon = $catIcons[$category] ?? 'fa-layer-group';
        if (! str_contains($c_icon, 'fas ') && ! str_contains($c_icon, 'fab ') && ! str_contains($c_icon, 'far ') && ! str_contains($c_icon, 'fa-')) {
            $c_icon = 'fas ' . $c_icon;
        } elseif (str_starts_with($c_icon, 'fa-') && ! str_contains($c_icon, 'fas ') && ! str_contains($c_icon, 'fab ') && ! str_contains($c_icon, 'far ')) {
            $c_icon = 'fas ' . $c_icon;
        }
    ?>
        <div class="up-card up-tool-block" data-category="<?= $h($category) ?>">
            <div class="up-card-head">
                <h2 style="display:flex;align-items:center;gap:10px;">
                    <span class="up-cat-icon"><i class="<?= $h($c_icon) ?>"></i></span>
                    <?= $h($category) ?>
                </h2>
                <span class="up-badge active"><?= count($category_tools) ?> <?= count($category_tools) === 1 ? 'Tool' : 'Tools' ?></span>
            </div>

            <div class="up-grid">
                <?php foreach ($category_tools as $tool):
                    $isExternal = ! empty($tool['external_url']);
                    $toolUrl    = $isExternal ? (string) $tool['external_url'] : site_url('user/tool/' . $tool['slug']);
                    $target     = $isExternal ? ' target="_blank" rel="noopener"' : '';
                    $t_icon     = $tool['icon'] ?? 'fa-tools';
                    if (! str_contains($t_icon, 'fas ') && ! str_contains($t_icon, 'fab ') && ! str_contains($t_icon, 'far ') && ! str_contains($t_icon, 'fa-')) {
                        $t_icon = 'fas ' . $t_icon;
                    } elseif (str_starts_with($t_icon, 'fa-') && ! str_contains($t_icon, 'fas ') && ! str_contains($t_icon, 'fab ') && ! str_contains($t_icon, 'far ')) {
                        $t_icon = 'fas ' . $t_icon;
                    }
                ?>
                <div class="up-item-card" data-category="<?= $h($category) ?>" data-search="<?= $h(strtolower(trim(($tool['title'] ?? '') . ' ' . $category . ' ' . ($tool['short_description'] ?? '') . ' ' . ($tool['tags'] ?? '') . ' ' . ($tool['slug'] ?? '')))) ?>">
                    <div class="up-item-thumb">
                        <span class="up-item-badge">Tool</span>
                        <?php if (! empty($tool['image'])): ?>
                            <a href="<?= $h($toolUrl) ?>"<?= $target ?> style="display:block;width:100%;height:100%;">
                                <img src="<?= $h(media_url($tool['image'])) ?>" alt="<?= $h($tool['title']) ?>">
                            </a>
                        <?php else: ?>
                            <a href="<?= $h($toolUrl) ?>"<?= $target ?> class="up-item-icon">
                                <i class="<?= $h($t_icon) ?>"></i>
                            </a>
                        <?php endif ?>
                    </div>

                    <div class="up-item-body">
                        <span class="up-item-cat"><?= $h($category) ?></span>
                        <a href="<?= $h($toolUrl) ?>"<?= $target ?> class="up-item-title"><?= $h($tool['title']) ?></a>
                        <p class="up-item-desc"><?= $h($tool['short_description'] ?? 'Professional-grade digital tool.') ?></p>

                        <div class="up-item-footer">
                            <span class="up-item-meta"><i class="fas fa-bolt"></i> Free to use</span>
                            <a href="<?= $h($toolUrl) ?>"<?= $target ?> class="up-item-link">
                                Open Tool <i class="fas <?= $isExternal ? 'fa-external-link-alt' : 'fa-arrow-right' ?>"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach ?>
            </div>
        </div>
    <?php endforeach ?>
    <div class="up-card" id="upToolNoResults" style="display: none;">
        <div class="up-empty">
            <i class="fas fa-search"></i>
            No tools match your search.<br>
            Try a different keyword or category.
        </div>
    </div>
    <script>
    (function() {
        var searchInput = document.getElementById('upToolSearch');
        if (!searchInput) return;

        var items = Array.prototype.slice.call(document.querySelectorAll('.up-tool-block .up-item-card'));
        var blocks = Array.prototype.slice.call(document.querySelectorAll('.up-tool-block'));
        var pills = Array.prototype.slice.call(document.querySelectorAll('#upToolFilters .up-gig-pill'));
        var countEl = document.getElementById('upToolCount');
        var noResults = document.getElementById('upToolNoResults');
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
<?php endif ?>
