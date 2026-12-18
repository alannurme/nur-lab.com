<?php
/**
 * TCPDF - PHP PDF Library
 * A minimal TCPDF class for generating PDFs
 */

class AgreementPDF {
    private $title;
    private $companyName;
    private $partyName;
    private $partyType;
    private $content;
    private $terms;
    private $date;
    private $logoPath;
    private $amount;
    private $currency;
    private $effectiveDate;
    private $expiryDate;
    private $partyEmail;
    private $partyAddress;
    private $companyInfo;
    
    public function __construct($title = 'Agreement') {
        $this->title = $title;
        $this->date = date('Y-m-d');
        $this->currency = 'USD';
        $this->amount = 0;
    }
    
    public function setLogo($logoPath) {
        $this->logoPath = $logoPath;
    }
    
    public function setCompanyInfo($companyName) {
        $this->companyInfo = $companyName;
    }
    
    public function setPartyInfo($partyName, $partyType = 'Individual', $partyEmail = '', $partyAddress = '') {
        $this->partyName = $partyName;
        $this->partyType = $partyType;
        $this->partyEmail = $partyEmail;
        $this->partyAddress = $partyAddress;
    }
    
    public function setContent($content) {
        $this->content = $content;
    }
    
    public function setTerms($terms) {
        $this->terms = $terms;
    }
    
    public function setDate($date) {
        $this->date = $date;
    }
    
    public function setAmount($amount, $currency = 'USD') {
        $this->amount = $amount;
        $this->currency = $currency;
    }
    
    public function setEffectiveDate($date) {
        $this->effectiveDate = $date;
    }
    
    public function setExpiryDate($date) {
        $this->expiryDate = $date;
    }
    
    /**
     * Replace placeholders in content with actual values
     */
    private function replacePlaceholders($text) {
        if (empty($text)) return '';
        
        $replacements = [
            '{{party_name}}' => $this->partyName ?? '',
            '{{party_email}}' => $this->partyEmail ?? '',
            '{{party_address}}' => $this->partyAddress ?? '',
            '{{company_name}}' => $this->companyInfo ?? '',
            '{{amount}}' => number_format($this->amount ?? 0, 2),
            '{{currency}}' => $this->currency ?? 'USD',
            '{{effective_date}}' => $this->effectiveDate ?? '',
            '{{expiry_date}}' => $this->expiryDate ?? '',
            '{{date}}' => $this->date ?? '',
        ];
        
        return str_replace(array_keys($replacements), array_values($replacements), $text);
    }
    
    public function generate() {
        // Get company settings
        $db = new Database();
        $conn = $db->getConnection();
        
        $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = 'site_name'");
        $stmt->execute();
        $siteName = $stmt->fetchColumn() ?: 'NUR LAB';
        
        $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = 'site_logo'");
        $stmt->execute();
        $siteLogo = $stmt->fetchColumn();
        
        $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = 'site_address'");
        $stmt->execute();
        $siteAddress = $stmt->fetchColumn() ?: '';
        
        $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = 'site_phone'");
        $stmt->execute();
        $sitePhone = $stmt->fetchColumn() ?: '';
        
        $stmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = 'site_email'");
        $stmt->execute();
        $siteEmail = $stmt->fetchColumn() ?: '';
        
        // Replace placeholders in content
        $content = $this->replacePlaceholders($this->content);
        $terms = $this->replacePlaceholders($this->terms);
        
        // Generate PDF HTML
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>' . htmlspecialchars($this->title) . '</title>
    <style>
        @page {
            size: A4;
            margin: 40px 50px;
        }
        body {
            font-family: Arial, sans-serif;
            font-size: 12pt;
            line-height: 1.6;
            color: #333;
            margin: 0;
            padding: 0;
        }
        .header {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 3px solid #dc2626;
        }
        .logo {
            max-width: 150px;
            max-height: 80px;
            margin-bottom: 15px;
        }
        .company-name {
            font-size: 24pt;
            font-weight: bold;
            color: #dc2626;
            margin: 10px 0;
        }
        .company-details {
            font-size: 10pt;
            color: #666;
            margin-top: 5px;
        }
        .agreement-title {
            font-size: 22pt;
            font-weight: bold;
            text-align: center;
            margin: 30px 0;
            color: #1a1a1a;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        .agreement-date {
            text-align: center;
            font-size: 12pt;
            margin-bottom: 30px;
            color: #666;
        }
        .parties-section {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            border-left: 4px solid #dc2626;
        }
        .parties-title {
            font-size: 14pt;
            font-weight: bold;
            margin-bottom: 15px;
            color: #1a1a1a;
        }
        .party {
            margin: 10px 0;
            padding: 10px;
            background: white;
            border-radius: 4px;
        }
        .party-label {
            font-weight: bold;
            color: #dc2626;
            font-size: 10pt;
            text-transform: uppercase;
        }
        .party-name {
            font-size: 14pt;
            font-weight: bold;
            margin-top: 5px;
        }
        .content {
            text-align: justify;
            margin-bottom: 30px;
        }
        .content p {
            margin: 12px 0;
            text-indent: 30px;
        }
        .terms-section {
            background: #f5f5f5;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            border: 1px solid #ddd;
        }
        .terms-title {
            font-size: 16pt;
            font-weight: bold;
            margin-bottom: 15px;
            color: #1a1a1a;
        }
        .terms-content {
            font-size: 10pt;
            line-height: 1.8;
        }
        .terms-content ol {
            padding-left: 25px;
        }
        .terms-content li {
            margin: 8px 0;
        }
        .signature-section {
            margin-top: 60px;
            page-break-inside: avoid;
        }
        .signature-box {
            width: 45%;
            display: inline-block;
            vertical-align: top;
            margin-top: 40px;
        }
        .signature-box.right {
            margin-left: 5%;
        }
        .signature-line {
            border-top: 1px solid #333;
            width: 100%;
            margin-top: 60px;
            padding-top: 10px;
        }
        .signature-label {
            font-size: 10pt;
            color: #666;
            margin-top: 5px;
        }
        .signature-name {
            font-weight: bold;
            margin-top: 5px;
        }
        .footer {
            position: fixed;
            bottom: 20px;
            left: 50px;
            right: 50px;
            text-align: center;
            font-size: 9pt;
            color: #999;
            border-top: 1px solid #eee;
            padding-top: 10px;
        }
        .page-number {
            position: fixed;
            bottom: 20px;
            right: 50px;
            font-size: 9pt;
            color: #999;
        }
        .terms-list {
            list-style-type: decimal;
            padding-left: 30px;
        }
        .terms-list li {
            margin: 10px 0;
        }
        .highlight-box {
            background: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 4px;
            padding: 15px;
            margin: 20px 0;
        }
        .amount-box {
            background: #d4edda;
            border: 1px solid #28a745;
            border-radius: 4px;
            padding: 15px;
            margin: 20px 0;
            text-align: center;
            font-size: 14pt;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="header">
        <div style="margin-bottom: 15px;">';
        
        if ($siteLogo && file_exists(__DIR__ . '/../../' . $siteLogo)) {
            $html .= '<img src="' . __DIR__ . '/../../' . htmlspecialchars($siteLogo) . '" class="logo" alt="Logo">';
        }
        
        $html .= '</div>
        <div class="company-name">' . htmlspecialchars($siteName) . '</div>
        <div class="company-details">';
        
        $details = [];
        if ($siteAddress) $details[] = htmlspecialchars($siteAddress);
        if ($sitePhone) $details[] = 'Phone: ' . htmlspecialchars($sitePhone);
        if ($siteEmail) $details[] = 'Email: ' . htmlspecialchars($siteEmail);
        $html .= implode(' | ', $details);
        
        $html .= '</div>
    </div>
    
    <div class="agreement-title">' . htmlspecialchars($this->title) . '</div>
    
    <div class="agreement-date">Date: ' . htmlspecialchars($this->date) . '</div>
    
    <div class="parties-section">
        <div class="parties-title">PARTIES TO THIS AGREEMENT</div>
        <div class="party">
            <div class="party-label">Party A (Service Provider)</div>
            <div class="party-name">' . htmlspecialchars($siteName) . '</div>
            <div style="font-size: 10pt; color: #666; margin-top: 5px;">
                ' . htmlspecialchars($siteAddress) . '
            </div>
        </div>
        <div class="party">
            <div class="party-label">Party B (' . htmlspecialchars($this->partyType) . ')</div>
            <div class="party-name">' . htmlspecialchars($this->partyName) . '</div>';
        
        if ($this->partyEmail) {
            $html .= '<div style="font-size: 10pt; color: #666; margin-top: 5px;">Email: ' . htmlspecialchars($this->partyEmail) . '</div>';
        }
        if ($this->partyAddress) {
            $html .= '<div style="font-size: 10pt; color: #666; margin-top: 5px;">' . htmlspecialchars($this->partyAddress) . '</div>';
        }
        
        $html .= '</div>
    </div>';
    
    // Show amount if set
    if ($this->amount > 0) {
        $html .= '<div class="amount-box">
            Agreement Value: ' . htmlspecialchars($this->currency) . ' ' . number_format($this->amount, 2) . '
        </div>';
    }
    
    // Show effective and expiry dates if set
    if ($this->effectiveDate || $this->expiryDate) {
        $html .= '<div class="highlight-box" style="text-align: center;">';
        if ($this->effectiveDate) {
            $html .= '<strong>Effective Date:</strong> ' . htmlspecialchars($this->effectiveDate);
        }
        if ($this->effectiveDate && $this->expiryDate) {
            $html .= ' | ';
        }
        if ($this->expiryDate) {
            $html .= '<strong>Expiry Date:</strong> ' . htmlspecialchars($this->expiryDate);
        }
        $html .= '</div>';
    }
    
    $html .= '<div class="content">
        ' . $content . '
    </div>';
    
    // Terms and Conditions section
    if (!empty($terms)) {
        $html .= '<div class="terms-section">
            <div class="terms-title">TERMS AND CONDITIONS</div>
            <div class="terms-content">
                ' . $terms . '
            </div>
        </div>';
    }
    
    $html .= '<div class="signature-section">
        <div class="signature-box">
            <div class="signature-line"></div>
            <div class="signature-label">Signed by Party A</div>
            <div class="signature-name">' . htmlspecialchars($siteName) . '</div>
            <div class="signature-label">Date: _______________</div>
        </div>
        <div class="signature-box right">
            <div class="signature-line"></div>
            <div class="signature-label">Signed by Party B</div>
            <div class="signature-name">' . htmlspecialchars($this->partyName) . '</div>
            <div class="signature-label">Date: _______________</div>
        </div>
    </div>
    
    <div class="footer">
        ' . htmlspecialchars($siteName) . ' - ' . htmlspecialchars($siteAddress) . '
    </div>
</body>
</html>';
        
        return $html;
    }
    
    public function download($filename = 'agreement.pdf') {
        $html = $this->generate();
        
        // Convert HTML to PDF using browser print
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
        exit;
    }
    
    public function saveToFile($filepath) {
        $html = $this->generate();
        file_put_contents($filepath, $html);
        return $filepath;
    }
}
