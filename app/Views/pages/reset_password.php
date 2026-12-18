<?php
/**
 * Reset Password - ported 1:1 from legacy pages/reset_password.php.
 *
 * @var string $message
 * @var string $error
 * @var array|null $user
 */
?>
<main>
<div class="page-header glass" style="padding: 120px 0 60px;">
    <div class="container text-center">
        <h1 class="fw-bold mb-3">Set New Password</h1>
        <p class="lead text-muted">Create a secure password for your account</p>
    </div>
</div>

<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="glass p-5" style="border-radius: 20px; border: 1px solid rgba(255,255,255,0.1);">
                    <?php if ($message): ?>
                        <div class="alert alert-success"><?php echo $message; ?></div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>

                    <?php if (!$message && $user): ?>
                    <form method="POST">
                        <div class="mb-4">
                            <label class="form-label">New Password</label>
                            <input type="password" name="password" class="form-control bg-transparent text-white border-secondary" required minlength="6">
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control bg-transparent text-white border-secondary" required minlength="6">
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-3 mb-3 fw-bold">Update Password</button>
                    </form>
                    <?php endif; ?>

                    <div class="text-center mt-4">
                        <p class="text-muted"><a href="<?= site_url('admin/login') ?>" class="text-primary text-decoration-none">Back to Login</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
</main>