<?php
/**
 * User panel - Tool detail view.
 *
 * @var array $tool
 * @var string $geminiKey
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$geminiKey = $geminiKey ?? (string) setting('gemini_api_key', '');
$t_icon = $tool['icon'] ?? 'fa-tools';
if (! str_contains($t_icon, 'fas ') && ! str_contains($t_icon, 'fab ') && ! str_contains($t_icon, 'far ') && ! str_contains($t_icon, 'fa-')) {
    $t_icon = 'fas ' . $t_icon;
} elseif (str_starts_with($t_icon, 'fa-') && ! str_contains($t_icon, 'fas ') && ! str_contains($t_icon, 'fab ') && ! str_contains($t_icon, 'far ')) {
    $t_icon = 'fas ' . $t_icon;
}
?>
<a href="<?= $h(site_url('user/tools')) ?>" class="up-btn ghost" style="margin-bottom: 16px;">
    <i class="fas fa-arrow-left"></i> Back to Free Tools
</a>

<div class="up-card" style="margin-top: 0;">
    <div class="up-card-head" style="align-items: flex-start;">
        <div style="display: flex; align-items: center; gap: 14px;">
            <span class="up-cat-icon" style="width: 52px; height: 52px; font-size: 20px;"><i class="<?= $h($t_icon) ?>"></i></span>
            <div>
                <h2 style="font-size: 18px;"><?= $h($tool['title']) ?></h2>
                <?php if (! empty($tool['category'])): ?>
                    <span class="up-item-cat"><?= $h($tool['category']) ?></span>
                <?php endif ?>
            </div>
        </div>
    </div>

    <?php if (! empty($tool['description'])): ?>
        <p style="font-size: 13px; color: var(--up-muted); line-height: 1.6; margin-bottom: 16px;"><?= $h($tool['description']) ?></p>
    <?php endif ?>

    <div class="up-tool-wrap">
        <?php
        if (! empty($tool['component_name'])) {
            $component_name = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $tool['component_name']);
            $component_path = APPPATH . 'Views/tools/' . $component_name . '.php';
            if ($component_name !== '' && file_exists($component_path)) {
                include $component_path;
            } else {
                echo '<div class="up-alert error"><i class="fas fa-triangle-exclamation"></i><span>Tool component not found.</span></div>';
            }
        } else {
            echo security_clean_html((string) ($tool['content'] ?? ''));
        }
        ?>
    </div>
</div>
