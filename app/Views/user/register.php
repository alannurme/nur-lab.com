<?php
$siteName = (string) setting('site_name', 'NUR LAB');
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$old = is_array($old ?? null) ? $old : [];
$val = static fn (string $key): string => (string) ($old[$key] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= esc(csrf_hash(), 'attr') ?>">
    <title>Create Account - <?= $h($siteName) ?></title>
    <?php if ($favicon = setting('site_favicon')): ?>
    <link rel="icon" type="image/x-icon" href="<?= $h(media_url($favicon)) ?>">
    <?php endif ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= asset_url('assets/css/user-panel.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('assets/css/toast.css') ?>">
    <script src="<?= asset_url('assets/js/csrf.js') ?>"></script>
</head>
<body class="up-auth-body">
<div class="up-auth-card">
    <div class="up-auth-logo">
        <?php if ($logo = setting('site_logo')): ?>
            <img src="<?= $h(media_url($logo)) ?>" alt="<?= $h($siteName) ?>">
        <?php endif; ?>
        <h1>Create Account</h1>
        <p>Join <?= $h($siteName) ?> to manage your orders</p>
    </div>

    <?php if (! empty($error)): ?>
        <div class="up-alert error"><i class="fas fa-circle-exclamation"></i><span><?= $h($error) ?></span></div>
    <?php endif; ?>

    <form method="post" action="<?= $h(site_url('user/register')) ?>" class="up-form">
        <div class="up-field">
            <label for="full_name">Full Name</label>
            <div class="up-input-icon">
                <i class="fas fa-id-card"></i>
                <input type="text" id="full_name" name="full_name" value="<?= $h($val('full_name')) ?>" placeholder="Your full name" autocomplete="name" required autofocus>
            </div>
        </div>
        <div class="up-field">
            <label for="username">Username</label>
            <div class="up-input-icon">
                <i class="fas fa-user"></i>
                <input type="text" id="username" name="username" value="<?= $h($val('username')) ?>" placeholder="Choose a username" autocomplete="username" required>
            </div>
        </div>
        <div class="up-field">
            <label for="email">Email Address</label>
            <div class="up-input-icon">
                <i class="fas fa-envelope"></i>
                <input type="email" id="email" name="email" value="<?= $h($val('email')) ?>" placeholder="you@example.com" autocomplete="email" required>
            </div>
        </div>
        <div class="up-field">
            <label for="password">Password</label>
            <div class="up-input-icon">
                <i class="fas fa-lock"></i>
                <input type="password" id="password" name="password" placeholder="Min 8 chars, letters &amp; numbers" autocomplete="new-password" required>
            </div>
        </div>
        <div class="up-field">
            <label for="confirm_password">Confirm Password</label>
            <div class="up-input-icon">
                <i class="fas fa-lock"></i>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Repeat your password" autocomplete="new-password" required>
            </div>
        </div>

        <button type="submit" class="up-btn up-auth-btn"><i class="fas fa-user-plus"></i> Create Account</button>
    </form>

    <div class="up-auth-footer">
        Already have an account? <a href="<?= $h(site_url('user/login')) ?>">Sign in</a>
    </div>
    <div class="up-auth-back">
        <a href="<?= $h(site_url('/')) ?>"><i class="fas fa-arrow-left"></i> Back to website</a>
    </div>
</div>
<script src="<?= asset_url('assets/js/toast.js') ?>"></script>
</body>
</html>
