<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - <?= esc(setting('site_name', 'NUR LAB')) ?></title>

    <?php if ($favicon = setting('site_favicon')): ?>
    <link rel="icon" type="image/x-icon" href="<?= esc(media_url($favicon), 'attr') ?>">
    <?php endif ?>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: #0a0a0a;
            color: #f8fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }
        #login-3d-canvas { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: 0; }
        .login-container { position: relative; z-index: 10; width: 100%; max-width: 450px; padding: 2rem; transition: padding 0.3s ease; }
        .login-card {
            background: rgba(15, 15, 15, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 24px;
            padding: 3rem 2.25rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.5), 0 0 0 1px rgba(255, 255, 255, 0.05);
        }
        .login-logo { text-align: center; margin-bottom: 2rem; }
        .login-logo img { max-height: 55px; max-width: 100%; width: auto; height: auto; object-fit: contain; margin-bottom: 1rem; }
        .login-logo h2 { color: #dc2626; font-size: 1.5rem; margin-bottom: 0.5rem; }
        .login-logo p { color: #64748b; font-size: 0.95rem; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: #cbd5e1; font-weight: 500; }
        .form-control {
            width: 100%; padding: 1rem 1rem 1rem 3rem; background: #1a1a1a;
            border: 2px solid rgba(255, 255, 255, 0.1); border-radius: 12px;
            color: #f8fafc; font-size: 1rem; transition: all 0.3s ease;
        }
        .form-control:focus { outline: none; border-color: #dc2626; box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.1); }
        .input-icon { position: relative; }
        .input-icon i { position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: #64748b; }
        .btn-login {
            width: 100%; padding: 1rem; background: linear-gradient(135deg, #dc2626 0%, #7f1d1d 100%);
            color: #fff; border: none; border-radius: 12px; font-size: 1.05rem;
            font-weight: 600; cursor: pointer; transition: all 0.3s ease; margin-top: 1rem;
        }
        .btn-login:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(220, 38, 38, 0.4); }
        .alert {
            padding: 1rem; background: rgba(220, 38, 38, 0.1); border: 1px solid rgba(220, 38, 38, 0.3);
            border-radius: 12px; color: #f87171; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem;
        }
        .back-link { text-align: center; margin-top: 1.5rem; }
        .back-link a { color: #64748b; text-decoration: none; transition: color 0.3s ease; }
        .back-link a:hover { color: #dc2626; }
        @media (max-width: 480px) {
            .login-container { padding: 1rem; }
            .login-card { padding: 2.5rem 1.5rem; border-radius: 16px; }
            .login-logo img { max-height: 48px; }
        }
    </style>
</head>
<body>
    <canvas id="login-3d-canvas"></canvas>

    <div class="login-container">
        <div class="login-card">
            <div class="login-logo">
                <?php if ($logo = setting('site_logo')): ?>
                    <img src="<?= esc(media_url($logo), 'attr') ?>" alt="NUR LAB">
                <?php else: ?>
                    <h1 style="color: #dc2626; font-size: 2.5rem; margin-bottom: 1rem;">NUR LAB</h1>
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
                        <input type="text" id="username" name="username" class="form-control" required autofocus>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-icon">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="password" name="password" class="form-control" style="padding-right: 3rem;" required>
                        <i class="fas fa-eye" id="togglePassword" style="position: absolute !important; left: auto !important; right: 1rem !important; top: 50%; transform: translateY(-50%); cursor: pointer; color: #64748b; z-index: 10;"></i>
                    </div>
                </div>

                <div class="form-group" style="display: flex; align-items: center; justify-content: space-between; margin-top: 1rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <input type="checkbox" id="remember" name="remember" style="accent-color: #dc2626; width: 16px; height: 16px; cursor: pointer;">
                        <label for="remember" style="margin-bottom: 0; color: #cbd5e1; font-size: 0.85rem; font-weight: 500; cursor: pointer; user-select: none;">Remember Me</label>
                    </div>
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
</body>
</html>
