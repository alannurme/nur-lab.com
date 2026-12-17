<section style="padding: 160px 0 80px; background: #02040a; min-height: 100vh;">
    <div class="container">
        <div class="row g-5">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold text-white mb-3">Get in <span class="text-gradient">Touch</span></h1>
                <p class="text-secondary mb-4">Have a project in mind? Reach out to our team.</p>
                <div class="p-4 rounded-4" style="background: #0a0f1d; border: 1px solid rgba(255,255,255,0.08);">
                    <?php if ($addr = setting('site_address')): ?><p class="text-light mb-3"><i class="fas fa-map-marker-alt text-danger me-2"></i> <?= esc($addr) ?></p><?php endif ?>
                    <?php if ($phone = setting('site_phone')): ?><p class="text-light mb-3"><i class="fas fa-phone text-danger me-2"></i> <?= esc($phone) ?></p><?php endif ?>
                    <?php if ($email = setting('site_email')): ?><p class="text-light mb-0"><i class="fas fa-envelope text-danger me-2"></i> <?= esc($email) ?></p><?php endif ?>
                </div>
            </div>
            <div class="col-lg-6">
                <form class="p-4 rounded-4" style="background: #0a0f1d; border: 1px solid rgba(255,255,255,0.08);" method="post" action="#">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label text-light">Name</label>
                        <input type="text" name="name" class="form-control bg-dark text-light border-secondary" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-light">Email</label>
                        <input type="email" name="email" class="form-control bg-dark text-light border-secondary" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-light">Message</label>
                        <textarea name="message" rows="4" class="form-control bg-dark text-light border-secondary" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-danger px-4 fw-bold">Send Message</button>
                </form>
            </div>
        </div>
    </div>
</section>
