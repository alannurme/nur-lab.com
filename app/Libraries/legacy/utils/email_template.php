<?php
/**
 * Unified HTML email template helpers.
 *
 * The visual design lives in email_template.html and is shared by every
 * outgoing email (account created, verification, password reset, orders, etc.).
 */

if (!function_exists('email_template_escape')) {
    function email_template_escape($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('email_template_setting')) {
    function email_template_setting(string $key, string $default = ''): string
    {
        if (function_exists('getSetting')) {
            $value = getSetting($key, $default);
            $value = trim((string) $value);
            return $value !== '' ? $value : $default;
        }
        return $default;
    }
}

if (!function_exists('email_template_button_block')) {
    function email_template_button_block(string $url, string $text): string
    {
        $url = trim($url);
        $text = trim($text);
        if ($url === '' || $text === '') {
            return '';
        }
        $safeUrl = email_template_escape($url);
        $safeText = email_template_escape($text);
        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%; margin:26px 0 22px 0;">'
            . '<tr><td align="center">'
            . '<a href="' . $safeUrl . '" target="_blank" style="display:inline-block; background-color:#dc2626; background-image:linear-gradient(135deg,#ef4444 0%,#dc2626 100%); color:#ffffff; font-size:15px; font-weight:700; line-height:1.2; text-decoration:none; padding:15px 32px; border-radius:10px; box-shadow:0 10px 22px rgba(220,38,38,0.28);">' . $safeText . '</a>'
            . '</td></tr></table>';
    }
}

if (!function_exists('email_template_details_block')) {
    /**
     * Build a key/value details card. Values are treated as safe HTML so
     * callers can include links or monospace spans; escape user input first.
     */
    function email_template_details_block(array $rows, string $title = ''): string
    {
        if (empty($rows)) {
            return '';
        }
        $html = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%; margin:24px 0 8px 0; background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:14px;">';
        if ($title !== '') {
            $html .= '<tr><td colspan="2" style="padding:16px 20px 6px 20px; font-size:11px; font-weight:800; letter-spacing:1.4px; text-transform:uppercase; color:#94a3b8;">' . email_template_escape($title) . '</td></tr>';
        }
        $count = count($rows);
        $i = 0;
        foreach ($rows as $label => $value) {
            $i++;
            $border = $i < $count ? 'border-bottom:1px solid #e2e8f0;' : '';
            $html .= '<tr>'
                . '<td valign="top" style="padding:12px 20px; font-size:13px; line-height:1.5; color:#64748b; ' . $border . '">' . email_template_escape($label) . '</td>'
                . '<td valign="top" align="right" style="padding:12px 20px; font-size:14px; line-height:1.5; font-weight:700; color:#0f172a; word-break:break-word; ' . $border . '">' . $value . '</td>'
                . '</tr>';
        }
        $html .= '</table>';
        return $html;
    }
}

if (!function_exists('email_template_code_block')) {
    function email_template_code_block(string $label, string $code): string
    {
        $safeLabel = email_template_escape($label);
        $safeCode = email_template_escape($code);
        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%; margin:24px 0 10px 0;">'
            . '<tr><td align="center" style="padding:24px 16px; background-color:#fef2f2; border:2px dashed #ef4444; border-radius:14px;">'
            . '<div style="font-size:11px; font-weight:800; letter-spacing:1.5px; text-transform:uppercase; color:#b91c1c; margin-bottom:10px;">' . $safeLabel . '</div>'
            . '<div style="font-family:Courier New,Courier,monospace; font-size:34px; font-weight:800; letter-spacing:10px; color:#dc2626; line-height:1.2;">' . $safeCode . '</div>'
            . '</td></tr></table>';
    }
}

if (!function_exists('email_template_note_block')) {
    function email_template_note_block(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }
        return '<div style="margin:18px 0 0 0; padding:14px 16px; background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; font-size:13px; line-height:1.65; color:#64748b;">' . $html . '</div>';
    }
}

if (!function_exists('email_template_render')) {
    function email_template_render(array $data): string
    {
        static $template = null;
        if ($template === null) {
            $path = __DIR__ . '/email_template.html';
            $template = is_file($path) ? (string) file_get_contents($path) : '';
        }

        $siteName    = email_template_setting('site_name', 'NUR LAB');
        $siteUrl     = defined('SITE_URL') ? SITE_URL : email_template_setting('site_url', '');
        $siteEmail   = email_template_setting('site_email', '');
        $sitePhone   = email_template_setting('site_phone', '');
        $siteAddress = email_template_setting('site_address', '');

        $replacements = [
            '{{PREHEADER}}'       => email_template_escape($data['preheader'] ?? ''),
            '{{SITE_NAME}}'       => email_template_escape($siteName),
            '{{HEADER_BADGE}}'    => email_template_escape($data['badge'] ?? 'Notification'),
            '{{HEADER_TITLE}}'    => email_template_escape($data['title'] ?? $siteName),
            '{{HEADER_SUBTITLE}}' => email_template_escape($data['subtitle'] ?? ''),
            '{{GREETING}}'        => $data['greeting'] ?? 'Hello,',
            '{{INTRO}}'           => $data['intro'] ?? '',
            '{{DETAILS_BLOCK}}'   => $data['details_block'] ?? '',
            '{{BUTTON_BLOCK}}'    => $data['button_block'] ?? '',
            '{{NOTE_BLOCK}}'      => $data['note_block'] ?? '',
            '{{FOOTER_NOTE}}'     => $data['footer_note'] ?? 'This is an automated message, please do not reply.',
            '{{YEAR}}'            => date('Y'),
            '{{SITE_URL}}'        => email_template_escape($siteUrl),
            '{{SITE_EMAIL}}'      => email_template_escape($siteEmail),
            '{{SITE_PHONE}}'      => email_template_escape($sitePhone),
            '{{SITE_ADDRESS}}'    => email_template_escape($siteAddress),
        ];

        return strtr($template, $replacements);
    }
}
