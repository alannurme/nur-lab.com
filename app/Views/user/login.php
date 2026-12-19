<?php
$siteName = (string) setting('site_name', 'NUR LAB');
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= esc(csrf_hash(), 'attr') ?>">
    <title>User Login - <?= $h($siteName) ?></title>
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
        <?php endif ?>
        <h1>Welcome Back</h1>
        <p>Sign in to your <?= $h($siteName) ?> account</p>
    </div>

    <?php if (! empty($login_required)): ?>
        <div class="up-alert info"><i class="fas fa-circle-info"></i><span>Please sign in to continue with your order.</span></div>
    <?php endif ?>
    <?php if (! empty($error)): ?>
        <div class="up-alert error"><i class="fas fa-circle-exclamation"></i><span><?= $h($error) ?></span></div>
    <?php endif ?>
    <?php if (! empty($success)): ?>
        <div class="up-alert success"><i class="fas fa-circle-check"></i><span><?= $h($success) ?></span></div>
    <?php endif ?>

    <form method="post" action="<?= $h(site_url('user/login')) ?>">
        <input type="hidden" name="redirect" value="<?= $h($redirect ?? '') ?>">
        <div class="up-field">
            <label for="username">Username or Email</label>
            <div class="up-input-icon">
                <i class="fas fa-user"></i>
                <input type="text" id="username" name="username" value="<?= $h($old['username'] ?? '') ?>" placeholder="Enter username or email" required autofocus>
            </div>
        </div>
        <div class="up-field">
            <label for="password">Password</label>
            <div class="up-input-icon">
                <i class="fas fa-lock"></i>
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
            </div>
        </div>
        <button type="submit" class="up-btn up-auth-btn"><i class="fas fa-right-to-bracket"></i> Sign In</button>
    </form>

    <div class="up-auth-footer">
        Don't have an account? <a href="<?= $h(site_url('user/register')) ?>">Create one</a>
    </div>
    <div class="up-auth-footer" style="margin-top: 8px;">
        <a href="<?= $h(site_url('pages/forgot_password.php')) ?>" style="color:#6b7280;font-size:12px;">Forgot password?</a>
    </div>
    <div class="up-auth-back">
        <a href="<?= $h(site_url('/')) ?>"><i class="fas fa-arrow-left"></i> Back to website</a>
    </div>
</div>
<script src="<?= asset_url('assets/js/toast.js') ?>"></script>
</body>
</html>