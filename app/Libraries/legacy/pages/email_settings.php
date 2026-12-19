<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

$db = new Database();
$conn = $db->getConnection();

$message = '';
$error = '';

// Ensure SMTP settings exist
try {
    $conn->exec("INSERT IGNORE INTO settings (setting_key, setting_value, setting_type, created_at) VALUES
        ('smtp_host', '', 'text', NOW()),
        ('smtp_port', '587', 'text', NOW()),
        ('smtp_user', '', 'text', NOW()),
        ('smtp_pass', '', 'text', NOW()),
        ('smtp_encryption', 'tls', 'text', NOW()),
        ('mail_from_name', '', 'text', NOW()),
        ('mail_from_address', '', 'text', NOW())");
} catch (Exception $e) {
    // ignore
}

$smtpKeys = ['smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_encryption', 'mail_from_name', 'mail_from_address'];

$saveSmtpSettings = static function (PDO $conn, array $keys): void {
    foreach ($keys as $key) {
        if (!isset($_POST[$key])) {
            continue;
        }
        $value = trim((string) $_POST[$key]);
        if ($key !== 'smtp_pass') {
            $value = sanitize($value);
        }
        $stmt = $conn->prepare("UPDATE settings SET setting_value = ?, updated_at = CURRENT_TIMESTAMP WHERE setting_key = ?");
        $stmt->execute([$value, $key]);
    }
};

// Save email settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_email'])) {
    $saveSmtpSettings($conn, $smtpKeys);
    $message = 'Email settings saved successfully!';
}

// Send test email
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_test_email'])) {
    $saveSmtpSettings($conn, $smtpKeys);

    $smtpHostInput = trim((string) ($_POST['smtp_host'] ?? ''));
    if ($smtpHostInput === '' || str_contains($smtpHostInput, '@') || preg_match('/\s/', $smtpHostInput)) {
        $error = 'SMTP Host is invalid. Enter the mail server hostname (e.g. mail.nur-lab.com), not an email address.';
    } else {
        require_once dirname(__DIR__) . '/utils/Mailer.php';
        require_once dirname(__DIR__) . '/utils/email_template.php';
        $to = trim((string) ($_POST['test_email_address'] ?? '')) ?: getSetting('site_email');
        $mailer = Mailer::getInstance();
        $mailer->reloadSettings();
        $siteName = getSetting('site_name', 'NUR LAB') ?: 'NUR LAB';
        $subject = "SMTP Test Email - " . $siteName;
        $body = email_template_render([
            'preheader'     => 'SMTP configuration test for ' . $siteName,
            'badge'         => 'SMTP Test',
            'title'         => 'SMTP Configuration Test',
            'subtitle'      => 'Your email delivery configuration is working correctly.',
            'greeting'      => 'Hello,',
            'intro'         => '<p style="margin:0 0 12px 0;">If you are seeing this email, your SMTP settings for <strong>' . email_template_escape($siteName) . '</strong> are configured correctly.</p>',
            'details_block' => email_template_details_block([
                'Sent At'   => email_template_escape(date('Y-m-d H:i:s')),
                'SMTP Host' => email_template_escape($smtpHostInput),
            ], 'Test Details'),
            'note_block'    => email_template_note_block('This is a test email sent from Email Settings. No action is required.'),
        ]);
        if ($mailer->send($to, $subject, $body)) {
            $message = "Test email sent successfully to $to!";
        } else {
            $reason = $mailer->getLastError();
            $error = $reason !== ''
                ? 'Failed to send test email. Reason: ' . $reason
                : 'Failed to send test email. Please check your SMTP settings or server logs.';
        }
    }
}

$stmt = $conn->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('smtp_host','smtp_port','smtp_user','smtp_pass','smtp_encryption','mail_from_name','mail_from_address','site_email')");
$emailSettings = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $emailSettings[$row['setting_key']] = $row['setting_value'];
}

$page_title = 'Email Settings';
$current_page = 'email_settings.php';

require_once dirname(__DIR__) . '/includes/header.php';
?>

<style>
    .admin-card {
        background: var(--bg-card) !important;
        border: 1px solid var(--border-color) !important;
        border-radius: 10px !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3) !important;
        padding: 2rem !important;
    }
    .form-group label {
        display: block;
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: var(--text-muted);
        margin-bottom: 6px;
    }
    .master-input {
        background: var(--bg-input) !important;
        border: 1px solid var(--border-color) !important;
        border-radius: 10px !important;
        padding: 8px 12px !important;
        color: #fff !important;
        width: 100%;
        outline: none;
        transition: all 0.2s ease;
        height: 38px;
        font-size: 0.88rem !important;
    }
    .master-input:focus {
        border-color: var(--primary) !important;
        box-shadow: 0 0 0 2px rgba(var(--primary-rgb), 0.2) !important;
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
    .premium-btn-secondary:hover {
        background: rgba(255,255,255,0.05) !important;
        transform: translateY(-2px);
    }
</style>

<div class="main-content">
    <div class="v7-admin-header reveal" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; gap: 1.5rem; flex-wrap: wrap;">
        <div>
            <p style="font-size: 0.72rem; color: var(--primary); font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin: 0 0 4px 0;">Settings // Mail</p>
            <h1 style="font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px;">Email Settings</h1>
            <p style="color: var(--text-muted); margin: 4px 0 0 0; font-size: 0.85rem;">Configure your SMTP mail server and send a test email to verify outgoing mail delivery.</p>
        </div>
    </div>

    <?php if ($message): ?>
    <div style="background: rgba(var(--success-rgb), 0.1); border: 1px solid rgba(var(--success-rgb), 0.15); color: var(--success); padding: 1rem; border-radius: 10px; margin-bottom: 2rem;">
        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
    </div>
    <?php endif; ?>
    <?php if ($error): ?>
    <div style="background: rgba(var(--danger-rgb), 0.1); border: 1px solid rgba(var(--danger-rgb), 0.15); color: var(--danger); padding: 1rem; border-radius: 10px; margin-bottom: 2rem;">
        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
    </div>
    <?php endif; ?>

    <form method="POST">
        <!-- SMTP Configuration -->
        <div class="admin-card" style="margin-bottom: 2rem;">
            <h2 style="font-size: 1.15rem; margin-bottom: 1.5rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-color); font-weight: 700;">
                <i class="fas fa-envelope me-2"></i>SMTP Mail Configuration
            </h2>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="form-group">
                    <label>SMTP Host</label>
                    <input type="text" name="smtp_host" value="<?php echo htmlspecialchars($emailSettings['smtp_host'] ?? ''); ?>" class="master-input" placeholder="e.g. mail.nur-lab.com">
                    <small style="display: block; margin-top: 6px; color: var(--text-muted); font-size: 0.78rem;">Mail server hostname only, not an email address (e.g. mail.nur-lab.com).</small>
                </div>
                <div class="form-group">
                    <label>SMTP Port</label>
                    <input type="text" name="smtp_port" value="<?php echo htmlspecialchars($emailSettings['smtp_port'] ?? '587'); ?>" class="master-input" placeholder="587">
                </div>
                <div class="form-group">
                    <label>SMTP Username</label>
                    <input type="text" name="smtp_user" value="<?php echo htmlspecialchars($emailSettings['smtp_user'] ?? ''); ?>" class="master-input" placeholder="you@example.com">
                </div>
                <div class="form-group">
                    <label>SMTP Password</label>
                    <input type="password" name="smtp_pass" value="<?php echo htmlspecialchars($emailSettings['smtp_pass'] ?? ''); ?>" class="master-input" placeholder="App password">
                </div>
                <div class="form-group">
                    <label>Encryption</label>
                    <select name="smtp_encryption" class="master-input">
                        <option value="tls" <?php echo ($emailSettings['smtp_encryption'] ?? 'tls') === 'tls' ? 'selected' : ''; ?>>TLS</option>
                        <option value="ssl" <?php echo ($emailSettings['smtp_encryption'] ?? '') === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                        <option value="none" <?php echo ($emailSettings['smtp_encryption'] ?? '') === 'none' ? 'selected' : ''; ?>>None</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>From Name</label>
                    <input type="text" name="mail_from_name" value="<?php echo htmlspecialchars($emailSettings['mail_from_name'] ?? ''); ?>" class="master-input" placeholder="NUR LAB">
                </div>
                <div class="form-group">
                    <label>From Email Address</label>
                    <input type="email" name="mail_from_address" value="<?php echo htmlspecialchars($emailSettings['mail_from_address'] ?? ''); ?>" class="master-input" placeholder="noreply@nur-lab.com">
                </div>
                <div class="form-group">
                    <label>Test Recipient Email</label>
                    <input type="email" name="test_email_address" value="<?php echo htmlspecialchars($emailSettings['site_email'] ?? ''); ?>" class="master-input" placeholder="recipient@example.com">
                </div>
            </div>
            <div style="margin-top: 1.5rem; display: flex; gap: 0.75rem; flex-wrap: wrap;">
                <button type="submit" name="save_email" value="1" class="premium-btn">
                    <i class="fas fa-save"></i> Save Email Settings
                </button>
                <button type="submit" name="send_test_email" value="1" class="premium-btn-secondary">
                    <i class="fas fa-paper-plane"></i> Send Test Email
                </button>
            </div>
        </div>
    </form>
</div>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>