<?php
/** @var array $services */
?>
<section style="padding: 160px 0 80px; background: #02040a; min-height: 100vh;">
    <div class="container">
        <div class="text-center mb-5">
            <h1 class="display-4 fw-bold text-white">Transparent <span class="text-gradient">Pricing</span></h1>
            <p class="text-secondary">Choose the right solution for your business.</p>
        </div>

        <div class="row g-4">
            <?php foreach ($services as $service): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="p-4 rounded-4 h-100 d-flex flex-column justify-content-between" style="background: #0a0f1d; border: 1px solid rgba(255,255,255,0.08);">
                        <div>
                            <span class="badge bg-danger mb-2"><?= esc($service['category'] ?: 'Service') ?></span>
                            <h3 class="h5 text-white mb-2"><?= esc($service['title']) ?></h3>
                            <p class="small text-secondary mb-3"><?= esc($service['short_description'] ?? '') ?></p>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pt-3 border-top border-secondary-subtle">
                            <span class="fw-bold text-white"><?= ! empty($service['price']) ? '৳' . esc(number_format((float) $service['price'])) : 'Custom' ?></span>
                            <a href="<?= site_url('pages/service/' . ($service['slug'] ?: $service['id'])) ?>" class="btn btn-sm btn-danger">Details</a>
                        </div>
                    </div>
                </div>
            <?php endforeach ?>
        </div>
    </div>
</section>
