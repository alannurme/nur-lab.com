<?php
/** @var string $title */
/** @var string $subtitle */
/** @var string $body */
?>
<section style="padding: 160px 0 80px; background: #02040a; min-height: 100vh;">
    <div class="container">
        <h1 class="display-4 fw-bold text-white mb-3"><?= esc($title) ?></h1>
        <p class="lead text-secondary mb-4"><?= esc($subtitle) ?></p>
        <div class="p-4 rounded-4" style="background: #0a0f1d; border: 1px solid rgba(255,255,255,0.08); color: #e2e8f0; line-height: 1.8;">
            <?= $body ?>
        </div>
    </div>
</section>
