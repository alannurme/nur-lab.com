<?php
$siteName = (string) setting('site_name', 'NUR LAB');
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$email = trim((string) ($email ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= esc(csrf_hash(), 'attr') ?>">
    <title>Verify Email - <?= $h($siteName) ?></title>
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
        <h1>Verify Your Email</h1>
        <p>Enter the 6-digit code sent to <strong><?= $h($email) ?></strong></p>
    </div>

    <?php if (! empty($notice)): ?>
        <div class="up-alert info"><i class="fas fa-circle-info"></i><span><?= $h($notice) ?></span></div>
    <?php endif; ?>
    <?php if (! empty($error)): ?>
        <div class="up-alert error"><i class="fas fa-circle-exclamation"></i><span><?= $h($error) ?></span></div>
    <?php endif; ?>
    <?php if (! empty($success)): ?>
        <div class="up-alert success"><i class="fas fa-circle-check"></i><span><?= $h($success) ?></span></div>
    <?php endif; ?>

    <form method="post" action="<?= $h(site_url('user/verify-email')) ?>">
        <input type="hidden" name="email" value="<?= $h($email) ?>">
        <div class="up-field">
            <label for="code">Verification Code</label>
            <div class="up-input-icon">
                <i class="fas fa-shield-halved"></i>
                <input type="text" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="Enter 6-digit code" required autofocus style="letter-spacing: 5px; font-weight: 600;">
            </div>
            <div class="up-hint">The code expires in 15 minutes.</div>
        </div>
        <button type="submit" class="up-btn up-auth-btn"><i class="fas fa-circle-check"></i> Verify Email</button>
    </form>

    <form method="post" action="<?= $h(site_url('user/resend-verification')) ?>" style="margin-top: 10px;">
        <input type="hidden" name="email" value="<?= $h($email) ?>">
        <button type="submit" class="up-btn ghost up-auth-btn"><i class="fas fa-rotate-right"></i> Resend Code</button>
    </form>

    <div class="up-auth-footer">
        Already verified? <a href="<?= $h(site_url('user/login')) ?>">Sign in</a>
    </div>
    <div class="up-auth-back">
        <a href="<?= $h(site_url('/')) ?>"><i class="fas fa-arrow-left"></i> Back to website</a>
    </div>
</div>
<script src="<?= asset_url('assets/js/toast.js') ?>"></script>
</body>
</html>
