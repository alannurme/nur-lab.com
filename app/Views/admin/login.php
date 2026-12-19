<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= esc(csrf_hash(), 'attr') ?>">
    <title>Admin Login - <?= esc(setting('site_name', 'NUR LAB')) ?></title>

    <?php if ($favicon = setting('site_favicon')): ?>
    <link rel="icon" type="image/x-icon" href="<?= esc(media_url($favicon), 'attr') ?>">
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
            overflow: hidden;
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
        .login-logo { text-align: center; margin-bottom: 2rem; position: relative; z-index: 1; }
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
        .login-logo p { color: var(--text-muted); font-size: 0.95rem; }
        .form-group { margin-bottom: 1.5rem; position: relative; z-index: 1; }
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
            margin-top: 1rem;
            box-shadow: 0 12px 30px -10px rgba(99, 102, 241, 0.65);
        }
        .btn-login i { margin-right: 0.4rem; }
        .btn-login:hover { transform: translateY(-2px); box-shadow: 0 16px 36px -10px rgba(99, 102, 241, 0.8); }
        .btn-login:active { transform: translateY(0); }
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
        }
        .back-link { text-align: center; margin-top: 1.5rem; position: relative; z-index: 1; }
        .back-link a { color: var(--text-muted); text-decoration: none; transition: color 0.25s ease; font-size: 0.9rem; }
        .back-link a:hover { color: var(--primary-light); }
        .back-link a i { margin-right: 0.35rem; }
        .login-extra a:hover { color: var(--primary-light) !important; }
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
                    <img src="<?= esc(media_url($logo), 'attr') ?>" alt="NUR LAB">
                <?php else: ?>
                    <h1 style="font-family: 'Outfit', sans-serif; color: #a5b4fc; font-size: 2.5rem; font-weight: 800; margin-bottom: 1rem;">NUR LAB</h1>
                <?php endif ?>
                <h2>Admin Panel</h2>
                <p>Sign in to access dashboard</p>
            </div>

            <?php if (! empty($error)): ?>
            <div class="alert">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= esc($error) ?></span>
            </div>
            <?php endif ?>

            <form method="POST" action="<?= site_url('admin/login') ?>">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="username">Username or Email</label>
                    <div class="input-icon">
                        <i class="fas fa-user"></i>
                        <input type="text" id="username" name="username" class="form-control" placeholder="Enter username or email" required autofocus>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password" style="padding-right: 3rem;" required>
                        <i class="fas fa-eye" id="togglePassword" style="position: absolute !important; left: auto !important; right: 1rem !important; top: 50%; transform: translateY(-50%); cursor: pointer; color: #8b95b0; z-index: 10;"></i>
                    </div>
                </div>

                <div class="form-group login-extra" style="display: flex; align-items: center; justify-content: space-between; margin-top: 1rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <input type="checkbox" id="remember" name="remember" style="width: 16px; height: 16px; cursor: pointer;">
                        <label for="remember" style="margin-bottom: 0; color: #cbd5e1; font-size: 0.85rem; font-weight: 500; cursor: pointer; user-select: none;">Remember Me</label>
                    </div>
                    <a href="<?= site_url('pages/forgot_password.php') ?>" style="color: #8b95b0; font-size: 0.85rem; text-decoration: none; transition: color 0.25s ease;">Forgot Password?</a>
                </div>

                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>
            </form>

            <div class="back-link">
                <a href="<?= site_url('/') ?>">
                    <i class="fas fa-arrow-left"></i> Back to Website
                </a>
            </div>
        </div>
    </div>

    <script src="<?= asset_url('assets/js/admin-three.js') ?>"></script>
    <script>
        const togglePassword = document.querySelector('#togglePassword');
        const password = document.querySelector('#password');
        togglePassword.addEventListener('click', function () {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    </script>
<script src="<?= asset_url('assets/js/toast.js') ?>"></script>
</body>
</html>
