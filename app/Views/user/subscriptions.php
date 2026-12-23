<?php
/**
 * User panel - Subscriptions hub (clickable card grid).
 *
 * @var array $subscriptions
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$items = is_array($subscriptions ?? null) ? $subscriptions : [];
?>
<style>
.up-sub-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 1.15rem;
}
.up-sub-card {
    display: flex;
    flex-direction: column;
    gap: 0.9rem;
    padding: 1.35rem;
    border-radius: 14px;
    background: var(--up-card);
    border: 1px solid var(--up-border);
    text-decoration: none;
    color: var(--up-text);
    transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
    position: relative;
    overflow: hidden;
}
.up-sub-card:hover {
    transform: translateY(-3px);
    border-color: rgba(220, 38, 38, 0.45);
    box-shadow: 0 14px 30px rgba(0, 0, 0, 0.25);
}
html[data-theme="light"] .up-sub-card {
    background: #ffffff;
    border-color: #e2e8f0;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
}
html[data-theme="light"] .up-sub-card:hover {
    border-color: rgba(220, 38, 38, 0.4);
    box-shadow: 0 12px 26px rgba(15, 23, 42, 0.09);
}
.up-sub-card-top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.75rem;
}
.up-sub-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    flex-shrink: 0;
}
.up-sub-title {
    margin: 0;
    font-size: 1.05rem;
    font-weight: 700;
    color: var(--up-text);
}
.up-sub-desc {
    margin: 0;
    font-size: 0.86rem;
    line-height: 1.6;
    color: var(--up-muted);
    flex: 1;
}
.up-sub-foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    padding-top: 0.8rem;
    border-top: 1px solid var(--up-border);
    font-size: 0.82rem;
    color: var(--up-muted);
}
html[data-theme="light"] .up-sub-foot {
    border-top-color: #e2e8f0;
}
.up-sub-open {
    color: var(--up-accent);
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}
</style>

<div class="up-card">
    <div class="up-card-head">
        <h2><i class="fas fa-layer-group" style="color: var(--up-accent); margin-right: 8px;"></i> Subscriptions (<?= count($items) ?>)</h2>
    </div>

    <?php if (empty($items)): ?>
        <div class="up-empty">
            <i class="fas fa-layer-group"></i>
            No subscriptions are available right now.<br>
            Please check back later.
        </div>
    <?php else: ?>
        <div class="up-sub-grid">
            <?php foreach ($items as $item):
                $accent = (string) ($item['accent'] ?? '#dc2626');
                $badgeClass = (string) ($item['badge_class'] ?? 'neutral');
            ?>
                <a href="<?= $h($item['url'] ?? '#') ?>" class="up-sub-card">
                    <div class="up-sub-card-top">
                        <span class="up-sub-icon" style="background: <?= $h($accent) ?>1f; color: <?= $h($accent) ?>;">
                            <i class="<?= $h($item['icon'] ?? 'fas fa-box') ?>"></i>
                        </span>
                        <?php if (! empty($item['badge'])): ?>
                            <span class="up-badge <?= $h($badgeClass) ?>"><?= $h($item['badge']) ?></span>
                        <?php endif; ?>
                    </div>
                    <h3 class="up-sub-title"><?= $h($item['title'] ?? 'Subscription') ?></h3>
                    <p class="up-sub-desc"><?= $h($item['description'] ?? '') ?></p>
                    <div class="up-sub-foot">
                        <span><?= $h($item['meta'] ?? '') ?></span>
                        <span class="up-sub-open">Open <i class="fas fa-arrow-right"></i></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
