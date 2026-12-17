<?php
/** @var array $service */
$placeholder = 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&q=80&w=800';
$img         = ! empty($service['image']) ? media_url($service['image']) : $placeholder;
$packages    = ! empty($service['packages']) ? json_decode((string) $service['packages'], true) : [];
?>
<section style="padding: 160px 0 80px; background: #02040a; min-height: 100vh;">
    <div class="container">
        <div class="row g-5 align-items-start">
            <div class="col-lg-8">
                <span class="badge bg-danger mb-3"><?= esc($service['category'] ?: 'Service') ?></span>
                <h1 class="display-5 fw-bold text-white mb-3"><?= esc($service['title']) ?></h1>
                <p class="lead text-secondary mb-4"><?= esc($service['short_description'] ?? '') ?></p>

                <div class="mb-4 rounded-4 overflow-hidden border border-secondary-subtle">
                    <img src="<?= esc($img, 'attr') ?>" alt="<?= esc($service['title'], 'attr') ?>" class="w-100" style="max-height: 420px; object-fit: cover;">
                </div>

                <div class="p-4 rounded-4" style="background: rgba(15, 23, 42, 0.7); border: 1px solid rgba(255,255,255,0.08); color: #e2e8f0; line-height: 1.8;">
                    <?= $service['description'] ?: esc($service['short_description'] ?? '') ?>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="p-4 rounded-4" style="background: #0f172a; border: 1px solid rgba(255,255,255,0.08);">
                    <h4 class="text-white mb-3">Pricing</h4>
                    <?php if (! empty($service['price']) && (float) $service['price'] > 0): ?>
                        <div class="display-6 fw-bold text-danger mb-3">৳<?= esc(number_format((float) $service['price'])) ?></div>
                    <?php elseif (! empty($packages)): ?>
                        <?php foreach ($packages as $pkg): ?>
                            <div class="p-3 mb-3 rounded-3" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06);">
                                <div class="fw-bold text-white"><?= esc($pkg['name'] ?? 'Package') ?></div>
                                <div class="text-danger fw-bold">৳<?= esc(number_format((float) ($pkg['price'] ?? 0))) ?></div>
                            </div>
                        <?php endforeach ?>
                    <?php else: ?>
                        <div class="h4 text-white mb-3">Custom Quote</div>
                    <?php endif ?>

                    <a href="<?= site_url('pages/contact') ?>" class="btn btn-danger w-100 py-2 fw-bold">Get Started</a>
                </div>
            </div>
        </div>
    </div>
</section>
