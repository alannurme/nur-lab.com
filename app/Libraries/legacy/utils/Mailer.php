<?php

class Mailer {
    private static $instance = null;
    private $settings = [];

    private function __construct() {
        $this->loadSettings();
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function loadSettings() {
        $keys = [
            'smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass',
            'smtp_encryption', 'mail_from_address', 'mail_from_name'
        ];

        foreach ($keys as $key) {
            $this->settings[$key] = getSetting($key);
        }
    }

    private function smtpConfigured() {
        $host = trim((string) ($this->settings['smtp_host'] ?? ''));
        if ($host === '' || stripos($host, 'example.com') !== false) {
            return false;
        }
        return true;
    }

    private function sendViaSmtp($to, $subject, $message, $from_email, $from_name) {
        if (!class_exists('\\CodeIgniter\\Email\\Email') || !function_exists('config')) {
            return false;
        }

        try {
            $cfg = config('Email');
            $cfg->protocol = 'smtp';
            $cfg->SMTPHost = trim((string) ($this->settings['smtp_host'] ?? ''));
            $cfg->SMTPPort = (int) (!empty($this->settings['smtp_port']) ? $this->settings['smtp_port'] : 587);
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
                log_message('error', 'SMTP send failed: ' . strip_tags((string) $email->printDebugger(['headers'])));
            }
            return (bool) $sent;
        } catch (\Throwable $e) {
            log_message('error', 'SMTP send exception: ' . $e->getMessage());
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

        return @mail($to, $subject, $message, $header_string);
    }

    public function sendOrderNotification($to, $orderData) {
        $subject = "Confirming Your Order #" . ($orderData['id'] ?? '');
        $body = "
            <div style='font-family: sans-serif; max-width: 600px; margin: 20px auto; border: 1px solid #eee; padding: 20px; border-radius: 10px; background: #fff;'>
                <h2 style='color: #dc2626; margin-bottom: 20px;'>Order Received!</h2>
                <p>Hello <strong>" . htmlspecialchars($orderData['customer_name']) . "</strong>,</p>
                <p>Thank you for choosing us. We have successfully received your order for <strong>" . htmlspecialchars($orderData['service_name']) . "</strong>.</p>

                <div style='background: #f9fafb; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                    <h3 style='margin-top: 0; font-size: 1rem; color: #4b5563;'>Order Summary</h3>
                    <table style='width: 100%; border-collapse: collapse;'>
                        <tr><td style='padding: 8px 0; color: #6b7280;'>Service:</td><td style='text-align: right; font-weight: bold;'>" . htmlspecialchars($orderData['service_name']) . "</td></tr>
                        <tr><td style='padding: 8px 0; color: #6b7280;'>Package:</td><td style='text-align: right; font-weight: bold;'>" . htmlspecialchars($orderData['package_name']) . "</td></tr>
                        <tr><td style='padding: 8px 0; color: #6b7280;'>Price:</td><td style='text-align: right; font-weight: bold; color: #dc2626;'>৳" . number_format($orderData['package_price'], 2) . "</td></tr>
                    </table>
                </div>

                <p style='color: #6b7280; font-size: 0.9rem;'>Our team will contact you shortly via <strong>" . htmlspecialchars($orderData['customer_phone']) . "</strong> for further details.</p>

                <div style='margin-top: 30px; pt: 20px; border-top: 1px solid #eee; text-align: center; color: #9ca3af; font-size: 0.8rem;'>
                    &copy; " . date('Y') . " " . getSetting('site_name') . ". All rights reserved.
                </div>
            </div>
        ";
        return $this->send($to, $subject, $body);
    }

    public function sendPasswordReset($to, $resetLink) {
        $subject = "Reset Your Password - " . getSetting('site_name');
        $body = "
            <div style='font-family: sans-serif; max-width: 600px; margin: 20px auto; border: 1px solid #eee; padding: 20px; border-radius: 10px;'>
                <h2 style='color: #1f2937;'>Password Reset Request</h2>
                <p>We received a request to reset your password. Click the button below to proceed:</p>
                <div style='text-align: center; margin: 30px 0;'>
                    <a href='$resetLink' style='background: #dc2626; color: white; padding: 14px 35px; text-decoration: none; border-radius: 8px; font-weight: 700; display: inline-block;'>Reset Password</a>
                </div>
                <p style='color: #6b7280; font-size: 0.85rem; line-height: 1.5;'>If you did not request this, please ignore this email. This link will expire in 1 hour.</p>
                <p style='color: #9ca3af; font-size: 0.75rem; border-top: 1px solid #eee; margin-top: 20px; padding-top: 15px;'>If the button doesn't work, copy and paste this link: $resetLink</p>
            </div>
        ";
        return $this->send($to, $subject, $body);
    }

    public function sendVerificationCode($to, $code, $name = '') {
        $siteName = getSetting('site_name');
        if (empty($siteName)) {
            $siteName = 'NUR LAB';
        }
        $safeSiteName = htmlspecialchars((string) $siteName, ENT_QUOTES, 'UTF-8');
        $safeName = htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8');
        $safeCode = htmlspecialchars((string) $code, ENT_QUOTES, 'UTF-8');
        $greeting = $safeName !== '' ? "Hello <strong>{$safeName}</strong>," : 'Hello,';
        $year = date('Y');

        $subject = "Your Verification Code - " . $siteName;
        $body = "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Verify Your Email</title>
</head>
<body style='margin:0; padding:0; background-color:#f4f5f7; font-family:Arial,Helvetica,sans-serif; color:#1f2937;'>
    <div style='display:none; font-size:1px; color:#f4f5f7; line-height:1px; max-height:0; max-width:0; opacity:0; overflow:hidden;'>Your verification code is {$safeCode}</div>
    <table role='presentation' width='100%' cellpadding='0' cellspacing='0' style='background-color:#f4f5f7; padding:24px 12px;'>
        <tr>
            <td align='center'>
                <table role='presentation' width='100%' cellpadding='0' cellspacing='0' style='max-width:600px; background-color:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 10px 30px rgba(15,23,42,0.08);'>
                    <tr>
                        <td style='background-color:#dc2626; background:linear-gradient(135deg,#dc2626 0%,#7f1d1d 100%); padding:28px 32px; text-align:center;'>
                            <div style='font-size:13px; font-weight:700; letter-spacing:2px; text-transform:uppercase; color:rgba(255,255,255,0.82);'>{$safeSiteName}</div>
                            <h1 style='margin:8px 0 0; font-size:24px; line-height:1.3; color:#ffffff; font-weight:700;'>Verify Your Email Address</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style='padding:32px;'>
                            <p style='margin:0 0 16px; font-size:15px; line-height:1.6; color:#374151;'>{$greeting}</p>
                            <p style='margin:0 0 24px; font-size:15px; line-height:1.6; color:#4b5563;'>Thank you for registering with <strong>{$safeSiteName}</strong>. Enter the 6-digit verification code below to confirm your email address and activate your account.</p>
                            <table role='presentation' width='100%' cellpadding='0' cellspacing='0' style='margin:0 0 24px;'>
                                <tr>
                                    <td align='center' style='padding:24px 16px; background-color:#fef2f2; border:2px dashed #dc2626; border-radius:12px;'>
                                        <div style='font-size:12px; font-weight:600; letter-spacing:1.5px; text-transform:uppercase; color:#b91c1c; margin-bottom:10px;'>Your Verification Code</div>
                                        <div style='font-family:Courier New,Courier,monospace; font-size:34px; font-weight:700; letter-spacing:10px; color:#dc2626; line-height:1.2;'>{$safeCode}</div>
                                    </td>
                                </tr>
                            </table>
                            <p style='margin:0 0 12px; font-size:14px; line-height:1.6; color:#6b7280;'>This code will expire in <strong>15 minutes</strong>. If you did not create an account, you can safely ignore this email.</p>
                            <p style='margin:0; font-size:13px; line-height:1.6; color:#9ca3af;'>Tip: Copy the code above and paste it into the verification page.</p>
                        </td>
                    </tr>
                    <tr>
                        <td style='padding:20px 32px; background-color:#f9fafb; border-top:1px solid #e5e7eb; text-align:center; font-size:12px; line-height:1.6; color:#9ca3af;'>
                            &copy; {$year} {$safeSiteName}. All rights reserved.<br>
                            This is an automated message, please do not reply.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>";

        return $this->send($to, $subject, $body);
    }
}
?>
