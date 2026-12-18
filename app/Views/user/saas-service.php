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
    <?php foreach ($groupedSaasServices as $category => $category_items): ?>
        <div class="up-card">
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
                <div class="up-item-card">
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
<?php endif; ?>
