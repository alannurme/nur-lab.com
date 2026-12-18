<?php
/**
 * User panel - Free Tools listing.
 *
 * @var array $groupedTools
 * @var array $catIcons
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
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
    <?php foreach ($groupedTools as $category => $category_tools):
        $c_icon = $catIcons[$category] ?? 'fa-layer-group';
        if (! str_contains($c_icon, 'fas ') && ! str_contains($c_icon, 'fab ') && ! str_contains($c_icon, 'far ') && ! str_contains($c_icon, 'fa-')) {
            $c_icon = 'fas ' . $c_icon;
        } elseif (str_starts_with($c_icon, 'fa-') && ! str_contains($c_icon, 'fas ') && ! str_contains($c_icon, 'fab ') && ! str_contains($c_icon, 'far ')) {
            $c_icon = 'fas ' . $c_icon;
        }
    ?>
        <div class="up-card">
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
                <div class="up-item-card">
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
<?php endif ?>
