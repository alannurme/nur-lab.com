<?php
/** @var array $groupedTools */
?>
<section style="padding: 160px 0 80px; background: #02040a; min-height: 100vh;">
    <div class="container">
        <div class="text-center mb-5">
            <h1 class="display-4 fw-bold text-white">Innovative <span class="text-gradient">Tools</span></h1>
            <p class="text-secondary">Free web tools and utilities to simplify your digital workflow.</p>
        </div>

        <?php foreach ($groupedTools as $catName => $items): ?>
            <div class="mb-5">
                <h2 class="h4 text-white mb-4 border-bottom border-secondary-subtle pb-2"><?= esc($catName) ?></h2>
                <div class="row g-4">
                    <?php foreach ($items as $tool):
                        $isExt = ! empty($tool['external_url']);
                        $url   = $isExt ? $tool['external_url'] : site_url('pages/tool/' . ($tool['slug'] ?: $tool['id']));
                    ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="p-4 rounded-4 h-100 d-flex flex-column justify-content-between" style="background: #0a0f1d; border: 1px solid rgba(255,255,255,0.06);">
                            <div>
                                <div class="mb-3"><i class="<?= esc(fa_icon($tool['icon'] ?? '', 'fas fa-tools'), 'attr') ?> fa-2x text-danger"></i></div>
                                <h3 class="h5 text-white mb-2"><?= esc($tool['title']) ?></h3>
                                <p class="small text-secondary"><?= esc($tool['short_description'] ?? '') ?></p>
                            </div>
                            <a href="<?= esc($url, 'attr') ?>"<?= $isExt ? ' target="_blank" rel="noopener"' : '' ?> class="btn btn-outline-danger btn-sm mt-3 align-self-start">
                                Open Tool <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                    <?php endforeach ?>
                </div>
            </div>
        <?php endforeach ?>
    </div>
</section>
