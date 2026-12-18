<?php
/**
 * Shared printable / downloadable invoice view (used by both User Panel and Admin Panel).
 *
 * @var array  $order
 * @var array  $invoice
 * @var string $backUrl
 * @var string $backLabel
 * @var string $invoiceUrl
 * @var string $downloadUrl
 * @var bool   $isDownload
 * @var string $siteName
 * @var string $siteLogo
 * @var string $siteEmail
 * @var string $sitePhone
 * @var string $siteAddress
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$orderId   = (int) ($order['id'] ?? 0);
$invoiceNo = (string) ($invoice['invoice_number'] ?? ('INV-' . (int) ($invoice['id'] ?? 0)));
$invStatus = order_workspace_status_key((string) ($invoice['status'] ?? 'unpaid'));
$invLabel  = order_workspace_status_label($invStatus);
$invClass  = order_workspace_status_badge_class($invStatus);
$amount    = (float) ($invoice['amount'] ?? 0);

$issueTs = ! empty($invoice['issue_date']) ? strtotime((string) $invoice['issue_date']) : false;
$dueTs   = ! empty($invoice['due_date']) ? strtotime((string) $invoice['due_date']) : false;
$orderTs = ! empty($order['created_at']) ? strtotime((string) $order['created_at']) : false;

$paidAmount = $invStatus === 'paid' ? $amount : 0.0;
$balanceDue = $invStatus === 'unpaid' ? $amount : 0.0;

$logoUrl = '';
if ($siteLogo !== '' && function_exists('media_url')) {
    $logoUrl = media_url($siteLogo);
}
$isDownload = ! empty($isDownload);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice <?= $h($invoiceNo) ?> - Order #<?= $orderId ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif;
            background: #eef1f6;
            color: #1e293b;
            padding: 28px 16px 48px;
            -webkit-font-smoothing: antialiased;
        }
        .inv-toolbar {
            max-width: 860px;
            margin: 0 auto 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .inv-toolbar-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .inv-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: 10px;
            border: 1px solid transparent;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            text-decoration: none;
            cursor: pointer;
            transition: transform 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
        }
        .inv-btn:hover { transform: translateY(-1px); }
        .inv-btn.ghost { background: #fff; border-color: #d7deea; color: #334155; }
        .inv-btn.ghost:hover { background: #f8fafc; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08); }
        .inv-btn.primary { background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%); color: #fff; box-shadow: 0 6px 16px rgba(99, 102, 241, 0.28); }
        .inv-btn.success { background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #fff; box-shadow: 0 6px 16px rgba(16, 185, 129, 0.24); }

        .inv-paper {
            max-width: 860px;
            margin: 0 auto;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 18px 50px rgba(15, 23, 42, 0.12);
            overflow: hidden;
        }
        .inv-accent { height: 6px; background: linear-gradient(90deg, #6366f1 0%, #8b5cf6 50%, #22d3ee 100%); }
        .inv-body { padding: 40px 44px 36px; }

        .inv-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 24px;
            flex-wrap: wrap;
            padding-bottom: 26px;
            border-bottom: 1px solid #e6ebf3;
        }
        .inv-brand { display: flex; flex-direction: column; align-items: flex-start; gap: 10px; max-width: none; }
        .inv-logo {
            max-height: 52px;
            max-width: 170px;
            object-fit: contain;
            display: block;
        }
        .inv-brand-name { font-size: 20px; font-weight: 800; color: #0f172a; letter-spacing: -0.02em; margin-bottom: 4px; }
        .inv-brand-meta { font-size: 12px; line-height: 1.65; color: #64748b; white-space: nowrap; }
        .inv-brand-meta div { white-space: nowrap; }
        .inv-brand-meta i { width: 14px; color: #94a3b8; margin-right: 4px; }

        .inv-heading { text-align: right; flex-shrink: 0; }
        .inv-heading h1 {
            font-size: 34px;
            font-weight: 800;
            letter-spacing: 0.06em;
            color: #0f172a;
            line-height: 1;
            margin-bottom: 10px;
        }
        .inv-number {
            display: inline-block;
            font-size: 13px;
            font-weight: 700;
            color: #4338ca;
            background: #eef2ff;
            border: 1px solid #e0e7ff;
            border-radius: 8px;
            padding: 4px 10px;
            margin-bottom: 8px;
        }
        .inv-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 11px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .inv-status.paid { background: #d1fae5; color: #047857; }
        .inv-status.unpaid { background: #fef3c7; color: #b45309; }
        .inv-status.refunded { background: #e0f2fe; color: #0369a1; }

        .inv-meta-grid {
            display: grid;
            grid-template-columns: 1.15fr 1fr;
            gap: 22px;
            padding: 26px 0;
        }
        .inv-box {
            background: #f8fafc;
            border: 1px solid #e6ebf3;
            border-radius: 12px;
            padding: 16px 18px;
        }
        .inv-box h3 {
            font-size: 10.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.09em;
            color: #6366f1;
            margin-bottom: 10px;
        }
        .inv-box .inv-name { font-size: 15px; font-weight: 700; color: #0f172a; margin-bottom: 3px; }
        .inv-box .inv-line { font-size: 12.5px; line-height: 1.65; color: #475569; word-break: break-word; }
        .inv-kv { display: grid; grid-template-columns: auto 1fr; gap: 5px 14px; font-size: 12.5px; }
        .inv-kv dt { color: #64748b; }
        .inv-kv dd { color: #0f172a; font-weight: 600; text-align: right; word-break: break-word; }

        .inv-items { width: 100%; border-collapse: collapse; margin-top: 4px; }
        .inv-items th {
            text-align: left;
            font-size: 10.5px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
            padding: 10px 12px;
            background: #f8fafc;
            border-top: 1px solid #e6ebf3;
            border-bottom: 1px solid #e6ebf3;
        }
        .inv-items th:first-child { border-radius: 8px 0 0 8px; border-left: 1px solid #e6ebf3; }
        .inv-items th:last-child { border-radius: 0 8px 8px 0; border-right: 1px solid #e6ebf3; text-align: right; }
        .inv-items td {
            padding: 16px 12px;
            font-size: 13px;
            color: #1e293b;
            border-bottom: 1px solid #eef2f7;
            vertical-align: top;
        }
        .inv-items td:last-child { text-align: right; font-weight: 700; white-space: nowrap; }
        .inv-item-title { font-size: 13.5px; font-weight: 700; color: #0f172a; margin-bottom: 3px; }
        .inv-item-note { font-size: 12px; line-height: 1.6; color: #64748b; white-space: pre-line; }

        .inv-totals-wrap {
            display: flex;
            justify-content: flex-end;
            margin-top: 18px;
        }
        .inv-totals { width: 300px; max-width: 100%; }
        .inv-totals .inv-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            font-size: 13px;
            color: #64748b;
            padding: 7px 0;
        }
        .inv-totals .inv-row strong { color: #0f172a; font-weight: 600; }
        .inv-totals .inv-row.due {
            margin-top: 6px;
            padding-top: 13px;
            border-top: 2px solid #0f172a;
            font-size: 15px;
            font-weight: 700;
            color: #0f172a;
        }
        .inv-totals .inv-row.due strong { font-size: 20px; font-weight: 800; }
        .inv-totals .inv-row.paid-row strong { color: #047857; }

        .inv-footer {
            margin-top: 32px;
            padding-top: 20px;
            border-top: 1px solid #e6ebf3;
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 18px;
            flex-wrap: wrap;
        }
        .inv-footer .inv-thanks { font-size: 14px; font-weight: 700; color: #0f172a; margin-bottom: 3px; }
        .inv-footer .inv-note { font-size: 11.5px; color: #64748b; line-height: 1.6; }
        .inv-footer .inv-contact { font-size: 11.5px; color: #64748b; text-align: right; line-height: 1.7; }

        @media (max-width: 680px) {
            .inv-body { padding: 26px 20px 24px; }
            .inv-meta-grid { grid-template-columns: 1fr; }
            .inv-heading { text-align: left; }
            .inv-footer .inv-contact { text-align: left; }
            .inv-items { display: block; overflow-x: auto; }
        }
        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none !important; }
            .inv-paper { max-width: none; box-shadow: none; border-radius: 0; }
            .inv-body { padding: 24px 28px; }
        }
    </style>
</head>
<body>
<?php if (! $isDownload): ?>
<div class="inv-toolbar no-print">
    <a href="<?= $h($backUrl) ?>" class="inv-btn ghost"><i class="fas fa-arrow-left"></i> <?= $h($backLabel) ?></a>
    <div class="inv-toolbar-actions">
        <button type="button" class="inv-btn primary" onclick="window.print()"><i class="fas fa-print"></i> Print / Save as PDF</button>
        <a href="<?= $h($downloadUrl) ?>" class="inv-btn success"><i class="fas fa-download"></i> Download Invoice</a>
    </div>
</div>
<?php endif; ?>

<div class="inv-paper">
    <div class="inv-accent"></div>
    <div class="inv-body">
        <div class="inv-top">
            <div class="inv-brand">
                <?php if ($logoUrl !== ''): ?>
                <img src="<?= $h($logoUrl) ?>" alt="<?= $h($siteName) ?>" class="inv-logo">
                <?php endif; ?>
                <div>
                    <div class="inv-brand-name"><?= $h($siteName) ?></div>
                    <div class="inv-brand-meta">
                        <?php if ($siteAddress !== ''): ?><div><i class="fas fa-location-dot"></i><?= $h($siteAddress) ?></div><?php endif; ?>
                        <?php if ($siteEmail !== ''): ?><div><i class="fas fa-envelope"></i><?= $h($siteEmail) ?></div><?php endif; ?>
                        <?php if ($sitePhone !== ''): ?><div><i class="fas fa-phone"></i><?= $h($sitePhone) ?></div><?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="inv-heading">
                <h1>INVOICE</h1>
                <div class="inv-number"><?= $h($invoiceNo) ?></div><br>
                <span class="inv-status <?= $h($invClass) ?>"><?= $h($invLabel) ?></span>
            </div>
        </div>

        <div class="inv-meta-grid">
            <div class="inv-box">
                <h3><i class="fas fa-user"></i> Billed To</h3>
                <div class="inv-name"><?= $h(($order['customer_name'] ?? '') !== '' ? $order['customer_name'] : 'Customer') ?></div>
                <div class="inv-line">
                    <?php if (! empty($order['customer_email'])): ?><div><?= $h($order['customer_email']) ?></div><?php endif; ?>
                    <?php if (! empty($order['customer_phone'])): ?><div><?= $h($order['customer_phone']) ?></div><?php endif; ?>
                    <?php if (! empty($order['customer_address'])): ?><div><?= nl2br($h($order['customer_address'])) ?></div><?php endif; ?>
                </div>
            </div>
            <div class="inv-box">
                <h3><i class="fas fa-file-invoice"></i> Invoice Details</h3>
                <dl class="inv-kv">
                    <dt>Invoice Date</dt><dd><?= $h($issueTs ? date('d M Y', $issueTs) : '-') ?></dd>
                    <?php if ($dueTs): ?><dt>Due Date</dt><dd><?= $h(date('d M Y', $dueTs)) ?></dd><?php endif; ?>
                    <dt>Order ID</dt><dd>#<?= $orderId ?></dd>
                    <dt>Order Date</dt><dd><?= $h($orderTs ? date('d M Y', $orderTs) : '-') ?></dd>
                    <dt>Payment Method</dt><dd><?= $h(($order['payment_method'] ?? '') !== '' ? $order['payment_method'] : '—') ?></dd>
                    <?php if (! empty($order['transaction_id'])): ?><dt>Transaction ID</dt><dd><?= $h($order['transaction_id']) ?></dd><?php endif; ?>
                </dl>
            </div>
        </div>

        <table class="inv-items">
            <thead>
                <tr>
                    <th style="width: 40px;">#</th>
                    <th>Description</th>
                    <th style="width: 150px;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>1</td>
                    <td>
                        <div class="inv-item-title"><?= $h(($invoice['title'] ?? '') !== '' ? $invoice['title'] : 'Service Invoice') ?></div>
                        <?php if (! empty($invoice['notes'])): ?>
                        <div class="inv-item-note"><?= $h($invoice['notes']) ?></div>
                        <?php endif; ?>
                        <div class="inv-item-note" style="margin-top:6px;">
                            Project: <?= $h(($order['project_title'] ?? '') !== '' ? $order['project_title'] : ($order['service_name'] ?? 'Service')) ?>
                            <?php if (! empty($order['package_name'])): ?> • Package: <?= $h($order['package_name']) ?><?php endif; ?>
                        </div>
                    </td>
                    <td>৳<?= number_format($amount, 2) ?></td>
                </tr>
            </tbody>
        </table>

        <div class="inv-totals-wrap">
            <div class="inv-totals">
                <div class="inv-row"><span>Subtotal</span><strong>৳<?= number_format($amount, 2) ?></strong></div>
                <div class="inv-row paid-row"><span>Amount Paid</span><strong>৳<?= number_format($paidAmount, 2) ?></strong></div>
                <div class="inv-row due"><span>Balance Due</span><strong>৳<?= number_format($balanceDue, 2) ?></strong></div>
            </div>
        </div>

        <div class="inv-footer">
            <div>
                <div class="inv-thanks">Thank you for your business!</div>
                <div class="inv-note">This is a computer-generated invoice for Order #<?= $orderId ?>.<br>If you have any questions about this bill, please contact our support team.</div>
            </div>
            <div class="inv-contact">
                <?php if ($siteEmail !== ''): ?><div><?= $h($siteEmail) ?></div><?php endif; ?>
                <?php if ($sitePhone !== ''): ?><div><?= $h($sitePhone) ?></div><?php endif; ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>
