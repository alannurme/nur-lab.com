<?php
/** @var array $tool */
?>
<section style="padding: 160px 0 80px; background: #02040a; min-height: 100vh;">
    <div class="container">
        <span class="badge bg-danger mb-3"><?= esc($tool['category'] ?: 'Tool') ?></span>
        <h1 class="display-5 fw-bold text-white mb-3"><?= esc($tool['title']) ?></h1>
        <p class="lead text-secondary mb-4"><?= esc($tool['short_description'] ?? '') ?></p>
        <div class="p-4 rounded-4" style="background: #0a0f1d; border: 1px solid rgba(255,255,255,0.08); color: #e2e8f0;">
            <?= $tool['content'] ?: ($tool['description'] ?: esc($tool['short_description'] ?? '')) ?>
        </div>
    </div>
</section>
