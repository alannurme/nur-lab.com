<?php

require_once __DIR__ . '/email_template.php';

class Mailer {
    private static $instance = null;
    private $settings = [];
    private $lastError = '';

    private function __construct() {
        $this->loadSettings();
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Check whether an automation email type is enabled in Settings -> Automation.
     * Missing settings default to enabled so existing behaviour is preserved.
     */
    public static function automationEnabled(string $settingKey): bool {
        return (string) getSetting($settingKey, '1') !== '0';
    }

    private function loadSettings() {
        $keys = [
            'smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass',
            'smtp_encryption', 'mail_from_address', 'mail_from_name'
        ];

        $values = [];
        try {
            $rows = db_connect()->table('settings')
                ->select('setting_key, setting_value')
                ->whereIn('setting_key', $keys)
                ->get()
                ->getResultArray();
            foreach ($rows as $row) {
                $values[$row['setting_key']] = $row['setting_value'];
            }
        } catch (\Throwable $e) {
            // Fall back to getSetting() below.
        }

        foreach ($keys as $key) {
            $this->settings[$key] = array_key_exists($key, $values) ? $values[$key] : getSetting($key);
        }
    }

    /**
     * Reload SMTP settings from the database (used after saving settings
     * in the same request, where getSetting() may hold stale cached data).
     */
    public function reloadSettings(): void {
        $this->loadSettings();
    }

    public function getLastError(): string {
        return trim((string) $this->lastError);
    }

    private function smtpConfigured() {
        $host = trim((string) ($this->settings['smtp_host'] ?? ''));
        if ($host === '' || stripos($host, 'example.com') !== false) {
            return false;
        }
        return true;
    }

    private function sendViaSmtp($to, $subject, $message, $from_email, $from_name) {
        $this->lastError = '';

        if (!class_exists('\\CodeIgniter\\Email\\Email') || !function_exists('config')) {
            $this->lastError = 'CodeIgniter Email library is not available.';
            return false;
        }

        $host = trim((string) ($this->settings['smtp_host'] ?? ''));
        $port = (int) (!empty($this->settings['smtp_port']) ? $this->settings['smtp_port'] : 587);

        try {
            $cfg = config('Email');
            $cfg->protocol = 'smtp';
            $cfg->SMTPHost = $host;
            $cfg->SMTPPort = $port;
            $cfg->SMTPUser = trim((string) ($this->settings['smtp_user'] ?? ''));
            $cfg->SMTPPass = (string) ($this->settings['smtp_pass'] ?? '');
            $encryption = strtolower(trim((string) ($this->settings['smtp_encryption'] ?? '')));
            $cfg->SMTPCrypto = in_array($encryption, ['tls', 'ssl'], true) ? $encryption : '';
            $cfg->SMTPTimeout = 10;
            $cfg->fromEmail = $from_email;
            $cfg->fromName = $from_name;
            $cfg->mailType = 'html';
            $cfg->charset = 'UTF-8';
            $cfg->newline = "\r\n";

            $email = new \CodeIgniter\Email\Email($cfg);
            $email->setFrom($from_email, $from_name);
            $email->setTo($to);
            $email->setSubject($subject);
            $email->setMessage($message);
            $sent = $email->send(false);
            if (!$sent) {
                $debug = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $email->printDebugger([])), ENT_QUOTES, 'UTF-8')));
                $this->lastError = $debug !== '' ? $debug : 'SMTP server rejected the connection.';
                log_message('error', 'SMTP send failed (' . $host . ':' . $port . '): ' . $this->lastError);
            }
            return (bool) $sent;
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            log_message('error', 'SMTP send exception (' . $host . ':' . $port . '): ' . $this->lastError);
            return false;
        }
    }

    public function send($to, $subject, $message, $headers = []) {
        $from_name = !empty($this->settings['mail_from_name']) ? $this->settings['mail_from_name'] : getSetting('site_name');
        $from_email = !empty($this->settings['mail_from_address']) ? $this->settings['mail_from_address'] : getSetting('site_email');

        if ($this->smtpConfigured()) {
            return $this->sendViaSmtp($to, $subject, $message, $from_email, $from_name);
        }

        $default_headers = [
            'From' => "$from_name <$from_email>",
            'Reply-To' => $from_email,
            'X-Mailer' => 'PHP/' . phpversion(),
            'Content-Type' => 'text/html; charset=UTF-8'
        ];

        $all_headers = array_merge($default_headers, $headers);
        $header_string = "";
        foreach ($all_headers as $key => $value) {
            $header_string .= "$key: $value\r\n";
        }

        $this->lastError = '';
        $sent = @mail($to, $subject, $message, $header_string);
        if (!$sent) {
            $this->lastError = 'PHP mail() returned false. Configure SMTP settings for reliable delivery.';
        }

        return $sent;
    }

    /**
     * Send login details when an admin creates a user or administration account.
     */
    public function sendUserCreated($to, $username, $plainPassword, $loginUrl, $name = '', $autoGenerated = false, $accountType = 'user') {
        if (!self::automationEnabled('automation_user_created_email')) {
            return false;
        }

        $siteName = getSetting('site_name', 'NUR LAB') ?: 'NUR LAB';
        $displayName = trim((string) $name) !== '' ? trim((string) $name) : (string) $username;
        $isAdmin = $accountType === 'admin';
        $portalLabel = $isAdmin ? 'administration account' : 'account';

        $greeting = 'Hello <strong>' . email_template_escape($displayName) . '</strong>,';
        $intro = '<p style="margin:0 0 12px 0;">An ' . $portalLabel . ' has been created for you on <strong>' . email_template_escape($siteName) . '</strong>. Use the login details below to access your account.</p>';

        $details = email_template_details_block([
            'Username'   => '<span style="font-family:Courier New,Courier,monospace; font-size:14px; color:#0f172a;">' . email_template_escape($username) . '</span>',
            'Password'   => '<span style="font-family:Courier New,Courier,monospace; font-size:14px; color:#dc2626;">' . email_template_escape($plainPassword) . '</span>',
            'Login Link' => '<a href="' . email_template_escape($loginUrl) . '" target="_blank" style="color:#dc2626; text-decoration:underline; font-weight:600;">' . email_template_escape($loginUrl) . '</a>',
        ], 'Your Login Details');

        $button = email_template_button_block($loginUrl, $isAdmin ? 'Sign In to Admin Panel' : 'Sign In to Your Account');
        $noteText = $autoGenerated
            ? 'This password was generated automatically for your account. For security, please change it after signing in.'
            : 'For security, please keep your password private and change it after signing in if needed.';
        $note = email_template_note_block(email_template_escape($noteText));

        $subject = $isAdmin
            ? 'Your ' . $siteName . ' Administration Account Is Ready'
            : 'Your ' . $siteName . ' Account Is Ready';

        $body = email_template_render([
            'preheader'     => 'Your ' . $siteName . ' ' . $portalLabel . ' has been created. Username: ' . $username,
            'badge'         => $isAdmin ? 'Administration Account' : 'Account Created',
            'title'         => $isAdmin ? 'Welcome to the Admin Panel' : 'Welcome to ' . $siteName,
            'subtitle'      => 'Your ' . $portalLabel . ' is ready. Sign in with the credentials below.',
            'greeting'      => $greeting,
            'intro'         => $intro,
            'details_block' => $details,
            'button_block'  => $button,
            'note_block'    => $note,
        ]);

        return $this->send($to, $subject, $body);
    }

    public function sendOrderNotification($to, $orderData) {
        if (!self::automationEnabled('automation_order_notification')) {
            return false;
        }

        $siteName = getSetting('site_name') ?: 'NUR LAB';
        $orderId = (string) ($orderData['id'] ?? '');
        $customerName = (string) ($orderData['customer_name'] ?? '');
        $serviceName = (string) ($orderData['service_name'] ?? '');
        $packageName = (string) ($orderData['package_name'] ?? '');
        $packagePrice = (float) ($orderData['package_price'] ?? 0);
        $customerPhone = (string) ($orderData['customer_phone'] ?? '');

        $subject = "Confirming Your Order #" . $orderId;
        $greeting = $customerName !== '' ? 'Hello <strong>' . email_template_escape($customerName) . '</strong>,' : 'Hello,';
        $intro = '<p style="margin:0 0 12px 0;">Thank you for choosing <strong>' . email_template_escape($siteName) . '</strong>. We have successfully received your order for <strong>' . email_template_escape($serviceName) . '</strong>.</p>';

        $details = email_template_details_block([
            'Order ID' => '#' . email_template_escape($orderId),
            'Service'  => email_template_escape($serviceName),
            'Package'  => email_template_escape($packageName),
            'Price'    => '<span style="color:#dc2626;">৳' . number_format($packagePrice, 2) . '</span>',
        ], 'Order Summary');

        $note = $customerPhone !== ''
            ? email_template_note_block('Our team will contact you shortly via <strong>' . email_template_escape($customerPhone) . '</strong> for further details.')
            : '';

        $body = email_template_render([
            'preheader'     => 'Order #' . $orderId . ' for ' . $serviceName . ' has been received.',
            'badge'         => 'Order Received',
            'title'         => 'Order Received!',
            'subtitle'      => 'We have received your order and will contact you shortly.',
            'greeting'      => $greeting,
            'intro'         => $intro,
            'details_block' => $details,
            'note_block'    => $note,
        ]);

        return $this->send($to, $subject, $body);
    }

    public function sendPasswordReset($to, $resetLink) {
        if (!self::automationEnabled('automation_password_reset')) {
            return false;
        }

        $siteName = getSetting('site_name') ?: 'NUR LAB';
        $safeLink = email_template_escape($resetLink);
        $subject = "Reset Your Password - " . $siteName;

        $intro = '<p style="margin:0 0 12px 0;">We received a request to reset your password for your <strong>' . email_template_escape($siteName) . '</strong> account. Click the button below to choose a new password.</p>';
        $button = email_template_button_block($resetLink, 'Reset Password');
        $note = email_template_note_block(
            'This link will expire in <strong>1 hour</strong>. If you did not request a password reset, you can safely ignore this email.<br><br>'
            . 'If the button does not work, copy and paste this link:<br>'
            . '<a href="' . $safeLink . '" target="_blank" style="color:#dc2626; word-break:break-all;">' . $safeLink . '</a>'
        );

        $body = email_template_render([
            'preheader'    => 'Reset your ' . $siteName . ' password. This link expires in 1 hour.',
            'badge'        => 'Password Reset',
            'title'        => 'Reset Your Password',
            'subtitle'     => 'We received a request to reset your account password.',
            'greeting'     => 'Hello,',
            'intro'        => $intro,
            'button_block' => $button,
            'note_block'   => $note,
        ]);

        return $this->send($to, $subject, $body);
    }

    public function sendVerificationCode($to, $code, $name = '') {
        if (!self::automationEnabled('automation_email_verification')) {
            return false;
        }

        $siteName = getSetting('site_name');
        if (empty($siteName)) {
            $siteName = 'NUR LAB';
        }

        $safeName = trim((string) $name);
        $greeting = $safeName !== '' ? 'Hello <strong>' . email_template_escape($safeName) . '</strong>,' : 'Hello,';
        $subject = "Your Verification Code - " . $siteName;

        $intro = '<p style="margin:0 0 12px 0;">Thank you for registering with <strong>' . email_template_escape($siteName) . '</strong>. Enter the 6-digit verification code below to confirm your email address and activate your account.</p>';
        $details = email_template_code_block('Your Verification Code', (string) $code);
        $verifyUrl = (defined('SITE_URL') ? SITE_URL : rtrim(base_url(), '/')) . '/user/verify-email';
        $button = email_template_button_block($verifyUrl, 'Enter Verification Code');
        $note = email_template_note_block('This code will expire in <strong>15 minutes</strong>. If you did not create an account, you can safely ignore this email.');

        $body = email_template_render([
            'preheader'     => 'Your verification code is ' . $code,
            'badge'         => 'Verify Email',
            'title'         => 'Verify Your Email Address',
            'subtitle'      => 'Enter the verification code to activate your account.',
            'greeting'      => $greeting,
            'intro'         => $intro,
            'details_block' => $details,
            'button_block'  => $button,
            'note_block'    => $note,
        ]);

        return $this->send($to, $subject, $body);
    }

    public function sendTwoFactorCode($to, $code, $name = '', $purpose = 'login') {
        $siteName = getSetting('site_name');
        if (empty($siteName)) {
            $siteName = 'NUR LAB';
        }

        $safeName = trim((string) $name);
        $greeting = $safeName !== '' ? 'Hello <strong>' . email_template_escape($safeName) . '</strong>,' : 'Hello,';
        $subject  = 'Your Two-Factor Authentication Code - ' . $siteName;

        if ($purpose === 'setup') {
            $introText = 'You are enabling Email OTP for two-factor authentication on <strong>' . email_template_escape($siteName) . '</strong>. Enter the 6-digit code below to confirm and enable it.';
            $subtitle  = 'Enter this code to enable Email OTP on your account.';
        } else {
            $introText = 'Use the 6-digit code below to complete your sign-in to <strong>' . email_template_escape($siteName) . '</strong>.';
            $subtitle  = 'Enter this code to finish signing in to your account.';
        }

        $intro   = '<p style="margin:0 0 12px 0;">' . $introText . '</p>';
        $details = email_template_code_block('Your 2FA Code', (string) $code);
        $note    = email_template_note_block('This code will expire in <strong>10 minutes</strong>. If you did not request this code, please change your password immediately.');

        $body = email_template_render([
            'preheader'     => 'Your two-factor authentication code is ' . $code,
            'badge'         => 'Two-Factor Authentication',
            'title'         => 'Your 2FA Verification Code',
            'subtitle'      => $subtitle,
            'greeting'      => $greeting,
            'intro'         => $intro,
            'details_block' => $details,
            'note_block'    => $note,
        ]);

        return $this->send($to, $subject, $body);
    }
}
?>
