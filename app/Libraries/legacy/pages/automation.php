<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

$db = new Database();
$conn = $db->getConnection();

$automationItems = [
    'automation_user_created_email' => [
        'title'       => 'User Account Created',
        'description' => 'Send username, password and login link when an admin creates a new user or administration account.',
        'icon'        => 'fa-user-plus',
        'recipient'   => 'New user',
        'preview'     => 'user_created',
    ],
    'automation_email_verification' => [
        'title'       => 'Email Verification Code',
        'description' => 'Send the 6-digit verification code when a visitor registers or requests a new code.',
        'icon'        => 'fa-envelope-circle-check',
        'recipient'   => 'Registered user',
        'preview'     => 'email_verification',
    ],
    'automation_password_reset' => [
        'title'       => 'Password Reset Link',
        'description' => 'Send a secure password reset link when a user requests to reset their password.',
        'icon'        => 'fa-key',
        'recipient'   => 'Account owner',
        'preview'     => 'password_reset',
    ],
    'automation_order_notification' => [
        'title'       => 'Order Confirmation',
        'description' => 'Send an order summary email when a service order is confirmed.',
        'icon'        => 'fa-receipt',
        'recipient'   => 'Customer',
        'preview'     => 'order_notification',
    ],
];

// Ensure automation settings exist.
try {
    $rows = [];
    foreach ($automationItems as $key => $item) {
        $rows[] = "('" . $key . "', '1', 'text', NOW())";
    }
    $conn->exec("INSERT IGNORE INTO settings (setting_key, setting_value, setting_type, created_at) VALUES " . implode(', ', $rows));
} catch (Exception $e) {
    // ignore
}

// Save automation toggles.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_automation'])) {
    foreach ($automationItems as $key => $item) {
        $value = !empty($_POST[$key]) ? '1' : '0';
        $stmt = $conn->prepare("UPDATE settings SET setting_value = ?, updated_at = CURRENT_TIMESTAMP WHERE setting_key = ?");
        $stmt->execute([$value, $key]);
    }
    header('Location: automation.php?msg=saved');
    exit;
}

// Render a sample preview of the unified email template.
if (isset($_GET['preview'])) {
    require_once dirname(__DIR__) . '/utils/email_template.php';
    $previewType = (string) $_GET['preview'];
    $siteName = getSetting('site_name', 'NUR LAB') ?: 'NUR LAB';
    $loginUrl = SITE_URL . '/user/login';

    if ($previewType === 'email_verification') {
        $verifyUrl = SITE_URL . '/user/verify-email';
        $body = email_template_render([
            'preheader'     => 'Your verification code is 123456',
            'badge'         => 'Verify Email',
            'title'         => 'Verify Your Email Address',
            'subtitle'      => 'Enter the verification code to activate your account.',
            'greeting'      => 'Hello <strong>Demo User</strong>,',
            'intro'         => '<p style="margin:0 0 12px 0;">Thank you for registering with <strong>' . email_template_escape($siteName) . '</strong>. Enter the 6-digit verification code below to confirm your email address and activate your account.</p>',
            'details_block' => email_template_code_block('Your Verification Code', '123456'),
            'button_block'  => email_template_button_block($verifyUrl, 'Enter Verification Code'),
            'note_block'    => email_template_note_block('This code will expire in <strong>15 minutes</strong>. If you did not create an account, you can safely ignore this email.'),
        ]);
    } elseif ($previewType === 'password_reset') {
        $resetLink = SITE_URL . '/pages/reset_password.php?token=sample-preview-token';
        $safeLink = email_template_escape($resetLink);
        $body = email_template_render([
            'preheader'    => 'Reset your ' . $siteName . ' password. This link expires in 1 hour.',
            'badge'        => 'Password Reset',
            'title'        => 'Reset Your Password',
            'subtitle'     => 'We received a request to reset your account password.',
            'greeting'     => 'Hello,',
            'intro'        => '<p style="margin:0 0 12px 0;">We received a request to reset your password for your <strong>' . email_template_escape($siteName) . '</strong> account. Click the button below to choose a new password.</p>',
            'button_block' => email_template_button_block($resetLink, 'Reset Password'),
            'note_block'   => email_template_note_block(
                'This link will expire in <strong>1 hour</strong>. If you did not request a password reset, you can safely ignore this email.<br><br>'
                . 'If the button does not work, copy and paste this link:<br>'
                . '<a href="' . $safeLink . '" target="_blank" style="color:#dc2626; word-break:break-all;">' . $safeLink . '</a>'
            ),
        ]);
    } elseif ($previewType === 'order_notification') {
        $body = email_template_render([
            'preheader'     => 'Order #1024 for Website Development has been received.',
            'badge'         => 'Order Received',
            'title'         => 'Order Received!',
            'subtitle'      => 'We have received your order and will contact you shortly.',
            'greeting'      => 'Hello <strong>Demo Customer</strong>,',
            'intro'         => '<p style="margin:0 0 12px 0;">Thank you for choosing <strong>' . email_template_escape($siteName) . '</strong>. We have successfully received your order for <strong>Website Development</strong>.</p>',
            'details_block' => email_template_details_block([
                'Order ID' => '#1024',
                'Service'  => 'Website Development',
                'Package'  => 'Business Package',
                'Price'    => '<span style="color:#dc2626;">৳15,000.00</span>',
            ], 'Order Summary'),
            'note_block'    => email_template_note_block('Our team will contact you shortly via <strong>+880 1700-000000</strong> for further details.'),
        ]);
    } else {
        $body = email_template_render([
            'preheader'     => 'Your ' . $siteName . ' account has been created. Username: demo_user',
            'badge'         => 'Account Created',
            'title'         => 'Welcome to ' . $siteName,
            'subtitle'      => 'Your account is ready. Sign in with the credentials below.',
            'greeting'      => 'Hello <strong>Demo User</strong>,',
            'intro'         => '<p style="margin:0 0 12px 0;">An account has been created for you on <strong>' . email_template_escape($siteName) . '</strong>. Use the login details below to access your account.</p>',
            'details_block' => email_template_details_block([
                'Username'   => '<span style="font-family:Courier New,Courier,monospace; font-size:14px; color:#0f172a;">demo_user</span>',
                'Password'   => '<span style="font-family:Courier New,Courier,monospace; font-size:14px; color:#dc2626;">Demo@12345</span>',
                'Login Link' => '<a href="' . email_template_escape($loginUrl) . '" target="_blank" style="color:#dc2626; text-decoration:underline; font-weight:600;">' . email_template_escape($loginUrl) . '</a>',
            ], 'Your Login Details'),
            'button_block'  => email_template_button_block($loginUrl, 'Sign In to Your Account'),
            'note_block'    => email_template_note_block('This password was generated automatically for your account. For security, please change it after signing in.'),
        ]);
    }

    header('Content-Type: text/html; charset=UTF-8');
    echo $body;
    exit;
}

// Load current automation values.
$current = [];
foreach (array_keys($automationItems) as $key) {
    $current[$key] = '1';
}
$placeholders = implode(',', array_fill(0, count($automationItems), '?'));
$stmt = $conn->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ({$placeholders})");
$stmt->execute(array_keys($automationItems));
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $current[$row['setting_key']] = (string) $row['setting_value'];
}

$message = '';
if (isset($_GET['msg']) && $_GET['msg'] === 'saved') {
    $message = 'Automation settings saved successfully!';
}

$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$enabledCount = 0;
foreach ($current as $value) {
    if ($value !== '0') {
        $enabledCount++;
    }
}
$totalCount = count($automationItems);

$page_title = 'Automation';
$current_page = 'automation.php';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<style>
    .admin-card {
        background: var(--bg-card) !important;
        border: 1px solid var(--border-color) !important;
        border-radius: 14px !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3) !important;
        padding: 2rem !important;
    }
    .premium-btn {
        background: var(--primary) !important;
        border: 1px solid var(--primary) !important;
        color: #fff !important;
        padding: 10px 20px;
        border-radius: 10px;
        font-weight: 600;
        transition: all 0.2s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 0.88rem;
        cursor: pointer;
    }
    .premium-btn:hover {
        background: var(--primary-dark) !important;
        border-color: var(--primary-dark) !important;
        transform: translateY(-2px);
    }
    .premium-btn-secondary {
        background: var(--bg-input) !important;
        border: 1px solid var(--border-color) !important;
        color: var(--text-primary) !important;
        padding: 10px 20px;
        border-radius: 10px;
        font-weight: 600;
        transition: all 0.2s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 0.88rem;
        cursor: pointer;
    }
    .premium-btn-secondary:hover {
        background: rgba(255, 255, 255, 0.05) !important;
        transform: translateY(-2px);
    }
    .auto-item {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 18px 20px;
        border: 1px solid var(--border-color);
        border-radius: 14px;
        background: rgba(255, 255, 255, 0.015);
        transition: border-color 0.2s ease, background 0.2s ease;
    }
    .auto-item + .auto-item {
        margin-top: 12px;
    }
    .auto-item:hover {
        border-color: rgba(var(--primary-rgb), 0.45);
        background: rgba(var(--primary-rgb), 0.04);
    }
    .auto-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(var(--primary-rgb), 0.12);
        color: var(--primary);
        font-size: 1.05rem;
        flex-shrink: 0;
    }
    .auto-info {
        flex: 1;
        min-width: 0;
    }
    .auto-title {
        font-size: 0.95rem;
        font-weight: 700;
        color: var(--text-primary);
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .auto-desc {
        font-size: 0.8rem;
        color: var(--text-muted);
        margin-top: 4px;
        line-height: 1.55;
    }
    .auto-chip {
        font-size: 0.62rem;
        font-weight: 700;
        letter-spacing: 0.7px;
        text-transform: uppercase;
        padding: 3px 8px;
        border-radius: 999px;
        background: rgba(var(--primary-rgb), 0.12);
        color: var(--primary);
    }
    .auto-actions {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-shrink: 0;
    }
    .auto-preview {
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--text-muted);
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 10px;
        border-radius: 8px;
        border: 1px solid var(--border-color);
        transition: all 0.2s ease;
    }
    .auto-preview:hover {
        color: var(--primary);
        border-color: var(--primary);
    }
    .auto-switch {
        position: relative;
        display: inline-block;
        width: 48px;
        height: 26px;
        flex-shrink: 0;
    }
    .auto-switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }
    .auto-slider {
        position: absolute;
        cursor: pointer;
        inset: 0;
        background: rgba(148, 163, 184, 0.35);
        border: 1px solid var(--border-color);
        transition: 0.25s;
        border-radius: 999px;
    }
    .auto-slider:before {
        position: absolute;
        content: "";
        height: 18px;
        width: 18px;
        left: 3px;
        top: 2px;
        background: #fff;
        transition: 0.25s;
        border-radius: 50%;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.25);
    }
    .auto-switch input:checked + .auto-slider {
        background: var(--primary);
        border-color: var(--primary);
    }
    .auto-switch input:checked + .auto-slider:before {
        transform: translateX(22px);
    }
    .auto-switch input:focus-visible + .auto-slider {
        box-shadow: 0 0 0 3px rgba(var(--primary-rgb), 0.3);
    }
    .auto-template-box {
        display: flex;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
        padding: 18px 20px;
        border-radius: 14px;
        border: 1px dashed rgba(var(--primary-rgb), 0.4);
        background: rgba(var(--primary-rgb), 0.05);
    }
    .auto-template-box i.template-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(var(--primary-rgb), 0.14);
        color: var(--primary);
        font-size: 1.05rem;
        flex-shrink: 0;
    }
    @media (max-width: 640px) {
        .auto-item {
            flex-wrap: wrap;
            align-items: flex-start;
        }
        .auto-actions {
            width: 100%;
            justify-content: space-between;
            padding-left: 60px;
        }
        .admin-card {
            padding: 1.25rem !important;
        }
    }
</style>

<div class="main-content">
    <div class="v7-admin-header reveal" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; gap: 1.5rem; flex-wrap: wrap;">
        <div>
            <p style="font-size: 0.72rem; color: var(--primary); font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin: 0 0 4px 0;">Settings // Automation</p>
            <h1 style="font-size: 1.8rem; font-weight: 700; color: var(--text-primary); margin: 0; letter-spacing: -0.5px;">Automation</h1>
            <p style="color: var(--text-muted); margin: 4px 0 0 0; font-size: 0.85rem;">Control which automated emails NUR LAB sends and preview the unified email design.</p>
        </div>
        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
            <a href="email_settings.php" class="premium-btn-secondary"><i class="fas fa-envelope"></i> Email Settings</a>
            <a href="?preview=user_created" target="_blank" class="premium-btn"><i class="fas fa-eye"></i> Preview Email Design</a>
        </div>
    </div>

    <?php if ($message): ?>
    <div style="background: rgba(var(--success-rgb), 0.1); border: 1px solid rgba(var(--success-rgb), 0.15); color: var(--success); padding: 1rem; border-radius: 10px; margin-bottom: 2rem;">
        <i class="fas fa-check-circle"></i> <?php echo $h($message); ?>
    </div>
    <?php endif; ?>

    <form method="POST">
        <div class="admin-card" style="margin-bottom: 2rem;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border-color);">
                <div>
                    <h2 style="font-size: 1.15rem; margin: 0; font-weight: 700; color: var(--text-primary);">
                        <i class="fas fa-bolt me-2" style="color: var(--primary);"></i>Email Automation
                    </h2>
                    <p style="margin: 6px 0 0 0; font-size: 0.82rem; color: var(--text-muted);">Turn each automated email on or off. Changes take effect immediately after saving.</p>
                </div>
                <span class="auto-chip" style="font-size: 0.7rem; padding: 6px 12px;"><?php echo (int) $enabledCount; ?> / <?php echo (int) $totalCount; ?> enabled</span>
            </div>

            <?php foreach ($automationItems as $key => $item): ?>
            <?php $isEnabled = ($current[$key] ?? '1') !== '0'; ?>
            <div class="auto-item">
                <div class="auto-icon"><i class="fas <?php echo $h($item['icon']); ?>"></i></div>
                <div class="auto-info">
                    <div class="auto-title">
                        <?php echo $h($item['title']); ?>
                        <span class="auto-chip"><?php echo $h($item['recipient']); ?></span>
                    </div>
                    <div class="auto-desc"><?php echo $h($item['description']); ?></div>
                </div>
                <div class="auto-actions">
                    <a href="?preview=<?php echo $h($item['preview']); ?>" target="_blank" class="auto-preview" title="Preview this email">
                        <i class="fas fa-eye"></i> Preview
                    </a>
                    <label class="auto-switch" title="<?php echo $isEnabled ? 'Enabled' : 'Disabled'; ?>">
                        <input type="checkbox" name="<?php echo $h($key); ?>" value="1" <?php echo $isEnabled ? 'checked' : ''; ?>>
                        <span class="auto-slider"></span>
                    </label>
                </div>
            </div>
            <?php endforeach; ?>

            <div style="margin-top: 1.75rem; display: flex; gap: 0.75rem; flex-wrap: wrap; align-items: center;">
                <button type="submit" name="save_automation" value="1" class="premium-btn">
                    <i class="fas fa-save"></i> Save Automation Settings
                </button>
                <span style="font-size: 0.78rem; color: var(--text-muted);">SMTP delivery is configured in <a href="email_settings.php" style="color: var(--primary); text-decoration: none;">Email Settings</a>.</span>
            </div>
        </div>
    </form>

    <div class="admin-card">
        <h2 style="font-size: 1.15rem; margin: 0 0 1rem 0; padding-bottom: 0.75rem; border-bottom: 1px solid var(--border-color); font-weight: 700; color: var(--text-primary);">
            <i class="fas fa-palette me-2" style="color: var(--primary);"></i>Unified Email Template
        </h2>
        <div class="auto-template-box">
            <i class="fas fa-file-code template-icon"></i>
            <div style="flex: 1; min-width: 240px;">
                <div style="font-size: 0.92rem; font-weight: 700; color: var(--text-primary);">One beautiful HTML design for every email</div>
                <p style="margin: 5px 0 0 0; font-size: 0.8rem; line-height: 1.6; color: var(--text-muted);">
                    All outgoing emails — account created, verification code, password reset and order confirmation — use the shared template
                    <code style="color: var(--primary); background: rgba(var(--primary-rgb), 0.1); padding: 2px 6px; border-radius: 5px; font-size: 0.75rem;">app/Libraries/legacy/utils/email_template.html</code>.
                </p>
            </div>
            <div style="display: flex; gap: 0.6rem; flex-wrap: wrap;">
                <a href="?preview=user_created" target="_blank" class="premium-btn-secondary"><i class="fas fa-user-plus"></i> Account Email</a>
                <a href="?preview=email_verification" target="_blank" class="premium-btn-secondary"><i class="fas fa-shield-halved"></i> Verification</a>
                <a href="?preview=password_reset" target="_blank" class="premium-btn-secondary"><i class="fas fa-key"></i> Reset</a>
                <a href="?preview=order_notification" target="_blank" class="premium-btn-secondary"><i class="fas fa-receipt"></i> Order</a>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
