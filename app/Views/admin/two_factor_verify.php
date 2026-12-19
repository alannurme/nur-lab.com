<?php
$siteName = (string) setting('site_name', 'NUR LAB');
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$email = trim((string) ($email ?? ''));
$totpEnabled = ! empty($totp_enabled);
$emailEnabled = ! empty($email_enabled);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= esc(csrf_hash(), 'attr') ?>">
    <title>Two-Factor Verification - Admin - <?= $h($siteName) ?></title>

    <?php if ($favicon = setting('site_favicon')): ?>
    <link rel="icon" type="image/x-icon" href="<?= $h(media_url($favicon)) ?>">
    <?php endif ?>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= asset_url('assets/css/toast.css') ?>">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>

    <style>
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --primary-light: #a5b4fc;
            --secondary: #8b5cf6;
            --accent: #22d3ee;
            --bg-dark: #060a14;
            --bg-card: rgba(15, 22, 41, 0.82);
            --bg-input: #0a1020;
            --border-color: #1d2942;
            --border-strong: #2b3a5c;
            --text-primary: #f8fafc;
            --text-secondary: #e2e8f0;
            --text-muted: #8b95b0;
            --gradient-primary: linear-gradient(135deg, #6366f1 0%, #8b5cf6 55%, #a855f7 100%);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html {
            background: #060a14;
            background-image:
                radial-gradient(1100px 700px at 0% -10%, rgba(99, 102, 241, 0.22), transparent 60%),
                radial-gradient(900px 650px at 100% 0%, rgba(139, 92, 246, 0.18), transparent 58%),
                radial-gradient(900px 700px at 60% 115%, rgba(34, 211, 238, 0.13), transparent 60%),
                linear-gradient(180deg, #060a14 0%, #070c18 55%, #050810 100%);
            background-attachment: fixed;
        }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: transparent;
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow-x: hidden;
            -webkit-font-smoothing: antialiased;
        }
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
            background:
                radial-gradient(600px 400px at 18% 12%, rgba(99, 102, 241, 0.12), transparent 70%),
                radial-gradient(500px 380px at 82% 22%, rgba(34, 211, 238, 0.08), transparent 70%);
        }
        #login-3d-canvas { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 1; opacity: 0.85; }
        .login-container { position: relative; z-index: 10; width: 100%; max-width: 460px; padding: 2rem; transition: padding 0.3s ease; }
        .login-card {
            position: relative;
            background: var(--bg-card);
            backdrop-filter: blur(22px);
            -webkit-backdrop-filter: blur(22px);
            border-radius: 22px;
            padding: 3rem 2.5rem;
            border: 1px solid rgba(148, 163, 184, 0.14);
            box-shadow: 0 30px 70px -24px rgba(0, 0, 0, 0.9), inset 0 1px 0 rgba(255, 255, 255, 0.06);
            overflow: hidden;
        }
        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--gradient-primary);
        }
        .login-card::after {
            content: '';
            position: absolute;
            width: 260px;
            height: 260px;
            top: -140px;
            right: -110px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(99, 102, 241, 0.28), transparent 70%);
            pointer-events: none;
        }
        .login-logo { text-align: center; margin-bottom: 1.75rem; position: relative; z-index: 1; }
        .login-logo img { max-height: 55px; max-width: 100%; width: auto; height: auto; object-fit: contain; margin-bottom: 1rem; }
        .login-logo h2 {
            font-family: 'Outfit', 'Inter', sans-serif;
            background: linear-gradient(120deg, #ffffff 0%, #c7d2fe 55%, #a5b4fc 100%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            color: transparent;
            font-size: 1.65rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            margin-bottom: 0.5rem;
        }
        .login-logo p { color: var(--text-muted); font-size: 0.92rem; line-height: 1.5; }
        .login-logo p strong { color: var(--text-secondary); }
        .form-group { margin-bottom: 1.35rem; position: relative; z-index: 1; }
        .form-group label { display: block; margin-bottom: 0.55rem; color: var(--text-secondary); font-weight: 600; font-size: 0.85rem; letter-spacing: 0.02em; }
        .form-control {
            width: 100%;
            padding: 1rem 1rem 1rem 3rem;
            background: var(--bg-input);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            color: var(--text-primary);
            font-size: 1rem;
            font-family: inherit;
            transition: all 0.25s ease;
        }
        .form-control::placeholder { color: var(--text-muted); }
        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.18);
            background: #0c1326;
        }
        .input-icon { position: relative; }
        .input-icon i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            transition: color 0.25s ease;
        }
        .input-icon:focus-within > i { color: var(--primary-light); }
        .btn-login {
            width: 100%;
            padding: 1rem;
            background: var(--gradient-primary);
            color: #fff;
            border: none;
            border-radius: 12px;
            font-size: 1.02rem;
            font-weight: 700;
            font-family: 'Outfit', 'Inter', sans-serif;
            letter-spacing: 0.02em;
            cursor: pointer;
            transition: all 0.25s ease;
            margin-top: 0.75rem;
            box-shadow: 0 12px 30px -10px rgba(99, 102, 241, 0.65);
        }
        .btn-login i { margin-right: 0.4rem; }
        .btn-login:hover { transform: translateY(-2px); box-shadow: 0 16px 36px -10px rgba(99, 102, 241, 0.8); }
        .btn-login:active { transform: translateY(0); }
        .btn-secondary {
            width: 100%;
            padding: 0.85rem;
            background: rgba(148, 163, 184, 0.08);
            color: var(--text-secondary);
            border: 1px solid var(--border-strong);
            border-radius: 12px;
            font-size: 0.9rem;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            transition: all 0.25s ease;
        }
        .btn-secondary:hover { background: rgba(148, 163, 184, 0.16); border-color: var(--primary); }
        .btn-secondary i { margin-right: 0.4rem; }
        .alert {
            padding: 1rem;
            background: rgba(244, 63, 94, 0.12);
            border: 1px solid rgba(244, 63, 94, 0.35);
            border-radius: 12px;
            color: #fb7185;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            position: relative;
            z-index: 1;
            font-size: 0.9rem;
        }
        .alert.info { background: rgba(34, 211, 238, 0.1); border-color: rgba(34, 211, 238, 0.3); color: #67e8f9; }
        .alert.success { background: rgba(16, 185, 129, 0.1); border-color: rgba(16, 185, 129, 0.3); color: #34d399; }
        .remember-row {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            margin: 0.25rem 0 0.5rem;
            position: relative;
            z-index: 1;
        }
        .remember-row input[type="checkbox"] { width: 16px; height: 16px; accent-color: var(--primary); cursor: pointer; }
        .remember-row label { color: #cbd5e1; font-size: 0.85rem; cursor: pointer; user-select: none; margin: 0; }
        .hint-text { color: var(--text-muted); font-size: 0.8rem; margin-top: 0.45rem; line-height: 1.5; }
        .resend-form { margin-top: 0.85rem; position: relative; z-index: 1; }
        .recovery-box { margin-top: 1.25rem; position: relative; z-index: 1; }
        .recovery-box summary { cursor: pointer; color: var(--text-muted); font-size: 0.85rem; list-style: none; text-align: center; }
        .recovery-box summary::-webkit-details-marker { display: none; }
        .recovery-box summary:hover { color: var(--primary-light); }
        .recovery-box form { margin-top: 1rem; }
        .back-link { text-align: center; margin-top: 1.5rem; position: relative; z-index: 1; }
        .back-link a { color: var(--text-muted); text-decoration: none; transition: color 0.25s ease; font-size: 0.9rem; }
        .back-link a:hover { color: var(--primary-light); }
        .back-link a i { margin-right: 0.35rem; }
        input[type="checkbox"] { accent-color: var(--primary); }
        @media (max-width: 480px) {
            .login-container { padding: 1rem; }
            .login-card { padding: 2.5rem 1.5rem; border-radius: 18px; }
            .login-logo img { max-height: 48px; }
        }
    </style>
    <script src="<?= asset_url('assets/js/csrf.js') ?>"></script>
</head>
<body>
    <canvas id="login-3d-canvas"></canvas>

    <div class="login-container">
        <div class="login-card">
            <div class="login-logo">
                <?php if ($logo = setting('site_logo')): ?>
                    <img src="<?= $h(media_url($logo)) ?>" alt="<?= $h($siteName) ?>">
                <?php else: ?>
                    <h1 style="font-family: 'Outfit', sans-serif; color: #a5b4fc; font-size: 2.5rem; font-weight: 800; margin-bottom: 1rem;">NUR LAB</h1>
                <?php endif ?>
                <h2>Two-Factor Verification</h2>
                <p>Enter the verification code to continue as <strong><?= $h($email) ?></strong></p>
            </div>

            <?php if (! empty($notice)): ?>
            <div class="alert info">
                <i class="fas fa-circle-info"></i>
                <span><?= $h($notice) ?></span>
            </div>
            <?php endif; ?>
            <?php if (! empty($error)): ?>
            <div class="alert">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= $h($error) ?></span>
            </div>
            <?php endif; ?>
            <?php if (! empty($success)): ?>
            <div class="alert success">
                <i class="fas fa-circle-check"></i>
                <span><?= $h($success) ?></span>
            </div>
            <?php endif; ?>

            <form method="POST" action="<?= $h(site_url('admin/2fa')) ?>">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="code">Verification Code</label>
                    <div class="input-icon">
                        <i class="fas fa-shield-halved"></i>
                        <input type="text" id="code" name="code" class="form-control" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="Enter 6-digit code" required autofocus style="letter-spacing: 5px; font-weight: 600;">
                    </div>
                    <div class="hint-text">
                        <?php if ($totpEnabled && $emailEnabled): ?>
                            Enter the code from your authenticator app or the code sent to your email.
                        <?php elseif ($totpEnabled): ?>
                            Enter the 6-digit code from your authenticator app.
                        <?php else: ?>
                            Enter the 6-digit code sent to your email. It expires in 10 minutes.
                        <?php endif; ?>
                    </div>
                </div>

                <div class="remember-row">
                    <input type="checkbox" id="remember_device" name="remember_device" value="1">
                    <label for="remember_device">Remember this device for 30 days</label>
                </div>

                <button type="submit" class="btn-login">
                    <i class="fas fa-circle-check"></i> Verify &amp; Sign In
                </button>
            </form>

            <?php if ($emailEnabled): ?>
            <form method="POST" action="<?= $h(site_url('admin/2fa/resend')) ?>" class="resend-form">
                <?= csrf_field() ?>
                <button type="submit" class="btn-secondary">
                    <i class="fas fa-rotate-right"></i> Resend Email Code
                </button>
            </form>
            <?php endif; ?>

            <details class="recovery-box">
                <summary>Use a recovery code instead</summary>
                <form method="POST" action="<?= $h(site_url('admin/2fa')) ?>">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="recovery_code">Recovery Code</label>
                        <div class="input-icon">
                            <i class="fas fa-key"></i>
                            <input type="text" id="recovery_code" name="recovery_code" class="form-control" autocomplete="off" placeholder="XXXX-XXXX" maxlength="20" required>
                        </div>
                        <div class="hint-text">Each recovery code can be used only once.</div>
                    </div>
                    <div class="remember-row">
                        <input type="checkbox" id="remember_device_recovery" name="remember_device" value="1">
                        <label for="remember_device_recovery">Remember this device for 30 days</label>
                    </div>
                    <button type="submit" class="btn-secondary">
                        <i class="fas fa-key"></i> Use Recovery Code
                    </button>
                </form>
            </details>

            <div class="back-link">
                <a href="<?= $h(site_url('admin/login')) ?>">
                    <i class="fas fa-arrow-left"></i> Back to Admin Login
                </a>
            </div>
        </div>
    </div>

    <script src="<?= asset_url('assets/js/admin-three.js') ?>"></script>
    <script src="<?= asset_url('assets/js/toast.js') ?>"></script>
</body>
</html>
