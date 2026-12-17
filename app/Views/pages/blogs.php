<?php
/** @var array $blogs */
?>
<section style="padding: 160px 0 80px; background: #02040a; min-height: 100vh;">
    <div class="container">
        <div class="text-center mb-5">
            <h1 class="display-4 fw-bold text-white">Insights & <span class="text-gradient">News</span></h1>
            <p class="text-secondary">Latest updates from the digital frontier.</p>
        </div>

        <?php if ($blogs === []): ?>
            <p class="text-center text-secondary">No recent updates available.</p>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($blogs as $blog): ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="p-4 rounded-4 h-100" style="background: #0a0f1d; border: 1px solid rgba(255,255,255,0.06);">
                            <h3 class="h5 text-white mb-2"><?= esc($blog['title']) ?></h3>
                            <p class="small text-secondary"><?= esc($blog['excerpt'] ?? mb_substr(strip_tags((string) $blog['content']), 0, 120)) ?></p>
                            <a href="<?= site_url('pages/blog/' . ($blog['slug'] ?: $blog['id'])) ?>" class="text-danger text-decoration-none fw-semibold">Read Article <i class="fas fa-arrow-right ms-1"></i></a>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
</section>
