<?php
/** @var array $blog */
?>
<section style="padding: 160px 0 80px; background: #02040a; min-height: 100vh;">
    <div class="container">
        <h1 class="display-5 fw-bold text-white mb-4"><?= esc($blog['title']) ?></h1>
        <div class="p-4 rounded-4" style="background: #0a0f1d; border: 1px solid rgba(255,255,255,0.08); color: #e2e8f0; line-height: 1.8;">
            <?= $blog['content'] ?? '' ?>
        </div>
    </div>
</section>
