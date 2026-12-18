<?php
// admin/pages/agreement_pdf.php - Agreement PDF View & Print Page
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

require_once dirname(__DIR__) . '/models/Agreement.php';
$agreementModel = new Agreement();

$agreement = null;
$error = '';

if (isset($_GET['id'])) {
    $agreement = $agreementModel->getById($_GET['id']);
    if (!$agreement) {
        $error = 'Agreement not found.';
    }
} else {
    $error = 'No agreement ID provided.';
}

// Get site settings for header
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

if ($error) {
    echo '<!DOCTYPE html><html><head><title>Error</title></head><body>';
    echo '<div style="padding: 40px; text-align: center; font-family: Arial, sans-serif;">';
    echo '<h2 style="color: #dc2626;">Error</h2>';
    echo '<p>' . $error . '</p>';
    echo '<a href="agreements.php" style="display: inline-block; margin-top: 20px; padding: 10px 20px; background: #dc2626; color: white; text-decoration: none; border-radius: 8px;">Back to Agreements</a>';
    echo '</div></body></html>';
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($agreement['title']); ?> - PDF</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @page {
            size: A4;
            margin: 0;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 11pt;
            line-height: 1.3;
            color: #333;
            background: #f5f5f5;
        }
        
        /* Print Controls */
        .print-controls {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            display: flex;
            gap: 10px;
            background: white;
            padding: 15px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        }
        
        .print-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
        
        .print-btn.primary {
            background: linear-gradient(135deg, #dc2626, #991b1b);
            color: white;
        }
        
        .print-btn.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(220, 38, 38, 0.4);
        }
        
        .print-btn.secondary {
            background: #f3f4f6;
            color: #374151;
        }
        
        .print-btn.secondary:hover {
            background: #e5e7eb;
        }
        
        /* PDF Container */
        .pdf-container {
            max-width: 210mm;
            margin: 10px auto;
            background: white;
            min-height: 100%;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1);
        }
        
        /* PDF Header */
        .pdf-header {
            background: linear-gradient(135deg, #1f2937, #374151);
            color: white;
            padding: 12px 25px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .pdf-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 60%);
        }
        
        .company-logo {
            width: auto;
            height: auto;
            max-width: 140px;
            max-height: 60px;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            position: relative;
            z-index: 1;
        }
        
        .company-logo img {
            max-width: 140px;
            max-height: 60px;
            width: auto;
            height: auto;
        }
        
        .company-name {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 3px;
            position: relative;
            z-index: 1;
        }
        
        .document-title {
            font-size: 12px;
            opacity: 0.9;
            margin-top: 5px;
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            z-index: 1;
        }
        
        /* Agreement Info Bar */
        .agreement-info-bar {
            display: flex;
            justify-content: space-between;
            padding: 10px 25px;
            background: #f9fafb;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .info-item {
            text-align: center;
        }
        
        .info-label {
            font-size: 9px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 3px;
        }
        
        .info-value {
            font-size: 12px;
            font-weight: 600;
            color: #1f2937;
        }
        
        /* Content */
        .pdf-content {
            padding: 15px 25px;
        }
        
        /* Agreement Title */
        .agreement-title {
            font-size: 18px;
            font-weight: 700;
            color: #1f2937;
            text-align: center;
            margin-bottom: 15px;
            padding-bottom: 12px;
            border-bottom: 2px solid #e5e7eb;
        }
        
        /* Section Styles */
        .pdf-section {
            margin-bottom: 10px;
        }
        
        .pdf-section h2 {
            font-size: 13px;
            font-weight: 600;
            color: #dc2626;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .pdf-section h2 i {
            width: 24px;
            height: 24px;
            background: #fef2f2;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
        }
        
        .pdf-section p {
            color: #4b5563;
            margin-bottom: 3px;
            font-size: 10pt;
        }
        
        /* Parties Section */
        .parties-grid {
            display: flex;
            flex-direction: row;
            justify-content: space-between;
            align-items: stretch;
            gap: 15px;
            margin-bottom: 10px;
        }
        
        .party-card {
            flex: 1;
            background: #f9fafb;
            border-radius: 10px;
            padding: 10px;
            border: 1px solid #e5e7eb;
            display: flex;
            flex-direction: column;
        }
        
        .party-card h3 {
            font-size: 13px;
            color: #dc2626;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .party-info {
            margin-bottom: 6px;
        }
        
        .party-info .label {
            font-size: 11px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .party-info .value {
            font-size: 13px;
            font-weight: 600;
            color: #1f2937;
        }
        
        /* Services Section */
        .services-content {
            background: #f9fafb;
            border-radius: 10px;
            padding: 12px;
            border: 1px solid #e5e7eb;
            font-size: 10pt;
            line-height: 1.4;
        }
        
        .services-content p {
            margin: 0;
        }
        
        /* Terms List */
        .terms-list {
            background: #f9fafb;
            border-radius: 10px;
            padding: 10px 10px 10px 30px;
            border: 1px solid #e5e7eb;
        }
        
        .terms-list li {
            margin-bottom: 4px;
            color: #4b5563;
            font-size: 10pt;
        }
        
        /* Payment Section */
        .payment-section {
            background: linear-gradient(135deg, #fef2f2, #fee2e2);
            border-radius: 12px;
            padding: 15px;
            text-align: center;
            border: 1px solid #fecaca;
        }
        
        .payment-section h2 {
            justify-content: center;
            margin-bottom: 10px;
        }
        
        .amount-display {
            font-size: 26px;
            font-weight: 700;
            color: #dc2626;
            margin: 10px 0;
        }
        
        /* Duration Section */
        .duration-section {
            background: #f0fdf4;
            border-radius: 12px;
            padding: 15px;
            border: 1px solid #bbf7d0;
        }
        
        .duration-section h2 {
            color: #16a34a;
        }
        
        .duration-section h2 i {
            background: #dcfce7;
        }
        
        /* Signature Section */
        .signature-section {
            margin-top: 20px;
            padding-top: 15px;
            border-top: 2px solid #e5e7eb;
        }
        
        .signature-section h2 {
            justify-content: center;
            margin-bottom: 8px;
        }
        
        .signature-boxes {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-top: 15px;
            align-items: start;
        }
        
        .signature-box {
            text-align: center;
        }
        
        .signature-line {
            width: 100%;
            height: 1px;
            background: #1f2937;
            margin-bottom: 8px;
        }
        
        .signature-label {
            font-size: 10px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 4px;
        }
        
        .signature-name {
            font-size: 14px;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 10px;
        }
        
        .signature-date {
            font-size: 12px;
            color: #6b7280;
        }
        
        /* Footer */
        .pdf-footer {
            background: #f9fafb;
            padding: 20px 40px;
            text-align: center;
            border-top: 1px solid #e5e7eb;
        }
        
        .footer-text {
            font-size: 11px;
            color: #6b7280;
        }
        
        /* Print Styles */
        @media print {
            @page {
                size: A4;
                margin: 5mm;
            }
            
            body {
                background: white;
                font-size: 11pt;
                line-height: 1.3;
                margin: 0;
            }
            
            .print-controls {
                display: none !important;
            }
            
            .pdf-container {
                box-shadow: none;
                margin: 0;
                max-width: 100%;
            }
            
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            
            /* Prevent content from being cut between pages */
            .party-card,
            .services-content,
            .terms-list,
            .payment-section,
            .duration-section,
            .signature-section,
            .signature-boxes,
            .pdf-section,
            .parties-grid {
                page-break-inside: avoid;
                break-inside: avoid;
            }
            
            /* Keep everything identical to screen */
            .agreement-info-bar {
                flex-direction: row !important;
                gap: 0 !important;
                justify-content: space-between !important;
            }
            
            .pdf-header {
                padding: 10px 20px;
            }
            
            .pdf-content {
                padding: 12px 20px;
            }
            
            .agreement-info-bar {
                padding: 8px 20px;
            }
            
            .pdf-section {
                margin-bottom: 8px;
            }
            
            .services-content {
                padding: 10px;
                font-size: 10pt;
                line-height: 1.4;
            }
            
            .services-content p {
                margin: 0;
            }
            
            .party-card {
                padding: 10px;
                font-size: 10pt;
                flex: 1;
            }
            
            .party-card h3 {
                font-size: 13px;
                margin-bottom: 8px;
            }
            
            .party-info {
                margin-bottom: 4px;
            }
            
            .parties-grid {
                gap: 15px;
                margin-bottom: 15px;
                display: flex;
                flex-direction: row;
                justify-content: space-between;
                align-items: stretch;
            }
            
            .agreement-title {
                margin-bottom: 12px;
                padding-bottom: 10px;
                font-size: 16pt;
            }
            
            .company-name {
                font-size: 18px;
                margin-bottom: 3px;
            }
            
            .document-title {
                font-size: 12px;
            }
            
            .pdf-section h2 {
                font-size: 13pt;
                margin-bottom: 8px;
            }
            
            .signature-section {
                margin-top: 20px;
                padding-top: 15px;
            }
            
            .signature-boxes {
                gap: 40px;
                margin-top: 15px;
                align-items: start;
                display: flex;
                flex-direction: row;
                justify-content: space-between;
            }
            
            .terms-list {
                padding: 10px 10px 10px 30px;
                font-size: 11pt;
            }
            
            .terms-list li {
                margin-bottom: 4px;
            }
            
            .payment-section, .duration-section {
                padding: 15px;
            }
            
            .amount-display {
                font-size: 28px;
            }
            
            .info-item {
                font-size: 11pt;
            }
            
            .company-logo {
                max-width: 120px;
                max-height: 50px;
                margin-bottom: 8px;
            }
            
            .company-logo img {
                max-width: 120px;
                max-height: 50px;
            }
            

        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .pdf-container {
                margin: 0;
                border-radius: 0;
            }
            
            .parties-grid,
            .signature-boxes {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .agreement-info-bar {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <?php if (!$error): ?>
    <!-- Print Controls -->
    <div class="print-controls">
        <button class="print-btn primary" onclick="window.print()">
            <i class="fas fa-print"></i> PDF প্রিন্ট করুন
        </button>
        <a href="agreements.php" class="print-btn secondary">
            <i class="fas fa-arrow-left"></i> ফিরে যান
        </a>
    </div>
    
    <!-- PDF Container -->
    <div class="pdf-container">
        <!-- Header -->
        <div class="pdf-header">
            <div class="company-logo">
                <?php if ($siteLogo): ?>
                    <?php 
                    // Use SITE_URL like frontend does
                    $logoPath = $siteLogo;
                    if (!preg_match('/^http/i', $logoPath)) {
                        $logoPath = SITE_URL . '/' . ltrim($siteLogo, '/');
                    }
                    ?>
                    <img src="<?php echo htmlspecialchars($logoPath); ?>" alt="Logo">
                <?php else: ?>
                    <i class="fas fa-cube" style="font-size: 32px; color: #dc2626;"></i>
                <?php endif; ?>
            </div>
            <div class="company-name"><?php echo htmlspecialchars($siteName); ?></div>
            <div class="document-title">সার্ভিস চুক্তি</div>
        </div>
        
        <!-- Agreement Info Bar -->
        <div class="agreement-info-bar">
            <div class="info-item">
                <div class="info-label">চুক্তির তারিখ</div>
                <div class="info-value"><?php echo !empty($agreement['effective_date']) ? date('F d, Y', strtotime($agreement['effective_date'])) : date('F d, Y'); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">চুক্তির ধরন</div>
                <div class="info-value"><?php echo htmlspecialchars(ucfirst($agreement['agreement_type'])); ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">স্ট্যাটাস</div>
                <div class="info-value">
                    <?php
                    $statusColors = [
                        'draft' => '#6b7280',
                        'active' => '#16a34a',
                        'signed' => '#dc2626',
                        'expired' => '#f59e0b'
                    ];
                    $statusColor = $statusColors[$agreement['status']] ?? '#6b7280';
                    ?>
                    <span style="color: <?php echo $statusColor; ?>;"><?php echo htmlspecialchars(ucfirst($agreement['status'])); ?></span>
                </div>
            </div>
            <div class="info-item">
                <div class="info-label">চুক্তি নম্বর</div>
                <div class="info-value">#<?php echo str_pad($agreement['id'], 6, '0', STR_PAD_LEFT); ?></div>
            </div>
        </div>
        
        <!-- Content -->
        <div class="pdf-content">
            <!-- Agreement Title -->
            <h1 class="agreement-title"><?php echo htmlspecialchars($agreement['title']); ?></h1>
            
            <!-- Parties Section -->
            <div class="parties-grid">
                <div class="party-card">
                    <h3><i class="fas fa-building"></i> পক্ষ ক (প্রোভাইডার)</h3>
                    <div class="party-info">
                        <div class="label">প্রতিষ্ঠান</div>
                        <div class="value"><?php echo htmlspecialchars($siteName); ?></div>
                    </div>
                    <?php if ($siteAddress): ?>
                    <div class="party-info">
                        <div class="label">ঠিকানা</div>
                        <div class="value"><?php echo htmlspecialchars($siteAddress); ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if ($sitePhone): ?>
                    <div class="party-info">
                        <div class="label">ফোন</div>
                        <div class="value"><?php echo htmlspecialchars($sitePhone); ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if ($siteEmail): ?>
                    <div class="party-info">
                        <div class="label">ইমেইল</div>
                        <div class="value"><?php echo htmlspecialchars($siteEmail); ?></div>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="party-card">
                    <h3><i class="fas fa-<?php echo $agreement['party_type'] === 'company' ? 'building' : 'user'; ?>"></i> পক্ষ খ (ক্লায়েন্ট)</h3>
                    <div class="party-info">
                        <div class="label"><?php echo $agreement['party_type'] === 'company' ? 'কোম্পানি' : 'নাম'; ?></div>
                        <div class="value"><?php echo htmlspecialchars($agreement['party_name']); ?></div>
                    </div>
                    <?php if ($agreement['party_type'] === 'company' && !empty($agreement['company_name'])): ?>
                    <div class="party-info">
                        <div class="label">যোগাযোগকারী</div>
                        <div class="value"><?php echo htmlspecialchars($agreement['party_name']); ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($agreement['party_email'])): ?>
                    <div class="party-info">
                        <div class="label">ইমেইল</div>
                        <div class="value"><?php echo htmlspecialchars($agreement['party_email']); ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($agreement['party_phone'])): ?>
                    <div class="party-info">
                        <div class="label">ফোন</div>
                        <div class="value"><?php echo htmlspecialchars($agreement['party_phone']); ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($agreement['party_address'])): ?>
                    <div class="party-info">
                        <div class="label">ঠিকানা</div>
                        <div class="value"><?php echo htmlspecialchars($agreement['party_address']); ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Services Section -->
            <div class="pdf-section">
                <h2><i class="fas fa-list-check"></i> সেবাসমূহ</h2>
                <div class="services-content">
                    <?php 
                    $contentText = htmlspecialchars($agreement['content']);
                    // Split by double newlines into paragraphs, then convert single newlines to <br>
                    $paragraphs = preg_split('/\n\s*\n/', $contentText);
                    foreach ($paragraphs as $para) {
                        $para = trim($para);
                        if (!empty($para)) {
                            echo '<p>' . nl2br($para) . '</p>';
                        }
                    }
                    ?>
                </div>
            </div>
            
            <!-- Terms Section -->
            <?php if (!empty($agreement['terms'])): ?>
            <div class="pdf-section">
                <h2><i class="fas fa-gavel"></i> শর্তাবলী</h2>
                <ol class="terms-list">
                    <?php
                    $terms = json_decode($agreement['terms'], true);
                    if (is_array($terms)):
                        foreach ($terms as $term):
                    ?>
                        <li><?php echo htmlspecialchars($term); ?></li>
                    <?php
                        endforeach;
                    else:
                    ?>
                        <li><?php echo nl2br(htmlspecialchars($agreement['terms'])); ?></li>
                    <?php endif; ?>
                </ol>
            </div>
            <?php endif; ?>
            
            <!-- Payment Terms -->
            <?php if ($agreement['amount'] > 0): ?>
            <?php
                $currency = $agreement['currency'] ?? 'USD';
                $currencySymbol = ($currency === 'BDT') ? 'BDT ' : '$';
            ?>
            <div class="payment-section">
                <h2><i class="fas fa-dollar-sign"></i> পেমেন্ট শর্তাবলী</h2>
                <p>এই চুক্তির অধীনে সেবাগুলির জন্য মোট পরিমাণ হবে:</p>
                <div class="amount-display"><?php echo $currencySymbol . number_format($agreement['amount'], 2) . ' (' . $currency . ')'; ?></div>
            </div>
            <?php endif; ?>
            
            <!-- Duration -->
            <?php if (!empty($agreement['expiry_date'])): ?>
            <div class="duration-section">
                <h2><i class="fas fa-calendar-alt"></i> মেয়াদ</h2>
                <p>এই চুক্তি <strong><?php echo htmlspecialchars($agreement['expiry_date']); ?></strong> পর্যন্ত বলবৎ থাকবে, যদি না উভয় পক্ষ ৩০ দিনের লিখিত নোটিশে আগেই বাতিল করে।</p>
            </div>
            <?php endif; ?>
            
            <!-- Signature Section -->
            <div class="signature-section">
                <h2><i class="fas fa-pen-nib"></i> স্বাক্ষর</h2>
                <p style="text-align: center; color: #666; margin-bottom: 30px;">
                    নিচে স্বাক্ষর করে, উভয় পক্ষ এই চুক্তির শর্তাবলী দ্বারা বাঁধা থাকতে সম্মত হয়।
                </p>
                <div class="signature-boxes">
                    <div class="signature-box">
                        <div class="signature-line"></div>
                        <div class="signature-label">পক্ষ ক দ্বারা স্বাক্ষরিত</div>
                        <div class="signature-name"><?php echo htmlspecialchars($siteName); ?></div>
                        <div class="signature-date">Date: _________________</div>
                    </div>
                    <div class="signature-box">
                        <div class="signature-line"></div>
                        <div class="signature-label">পক্ষ খ দ্বারা স্বাক্ষরিত</div>
                        <div class="signature-name"><?php echo htmlspecialchars($agreement['party_name']); ?></div>
                        <div class="signature-date">Date: _________________</div>
                    </div>
                </div>
            </div>
            
            <!-- Footer -->
            <div class="pdf-footer">
                <div class="footer-text">
                    <?php echo htmlspecialchars($siteName); ?>
                    <?php if ($siteAddress): ?> | <?php echo htmlspecialchars($siteAddress); ?><?php endif; ?>
                    <?php if ($sitePhone): ?> | <?php echo htmlspecialchars($sitePhone); ?><?php endif; ?>
                    <?php if ($siteEmail): ?> | <?php echo htmlspecialchars($siteEmail); ?><?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</body>
</html>
