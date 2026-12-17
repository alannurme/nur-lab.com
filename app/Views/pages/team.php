<?php
/** @var array $members */
?>
<section style="padding: 160px 0 80px; background: #02040a; min-height: 100vh;">
    <div class="container">
        <div class="text-center mb-5">
            <h1 class="display-4 fw-bold text-white">Meet Our <span class="text-gradient">Team</span></h1>
            <p class="text-secondary">The talented people behind our success</p>
        </div>

        <div class="row g-4 justify-content-center">
            <?php foreach ($members as $member): ?>
                <div class="col-lg-3 col-md-6">
                    <div class="p-4 rounded-4 text-center h-100" style="background: rgba(10,15,29,0.9); border: 1px solid rgba(255,255,255,0.08);">
                        <?php if (! empty($member['photo'])): ?>
                            <img src="<?= esc(media_url($member['photo']), 'attr') ?>" alt="<?= esc($member['name'], 'attr') ?>" style="width: 110px; height: 110px; border-radius: 50%; object-fit: cover; border: 3px solid var(--primary); margin-bottom: 1rem;">
                        <?php endif ?>
                        <h3 class="h5 text-white mb-1"><?= esc($member['name']) ?></h3>
                        <p class="text-danger fw-semibold small mb-1"><?= esc($member['designation'] ?? '') ?></p>
                        <?php if (! empty($member['department'])): ?>
                            <p class="text-secondary small mb-0"><?= esc($member['department']) ?></p>
                        <?php endif ?>
                    </div>
                </div>
            <?php endforeach ?>
        </div>
    </div>
</section>
