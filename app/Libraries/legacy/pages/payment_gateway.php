<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

$db = new Database();
$conn = $db->getConnection();

$message = '';
$error = '';

// Ensure gateway settings exist
try {
    $conn->exec("INSERT IGNORE INTO settings (setting_key, setting_value, setting_type, created_at) VALUES
        ('pp_enabled', '0', 'text', NOW()),
        ('pp_base_url', 'https://pay.nur-lab.com/', 'text', NOW()),
        ('pp_api_key', '', 'text', NOW()),
        ('pp_currency', 'BDT', 'text', NOW())");
} catch (Exception $e) {
    // ignore
}

// Save gateway settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_gateway'])) {
    foreach (['pp_enabled', 'pp_base_url', 'pp_api_key', 'pp_currency'] as $key) {
        if (isset($_POST[$key])) {
            $value = trim((string) $_POST[$key]);
            if ($key === 'pp_base_url') {
                $value = rtrim($value, '/') . '/';
            }
            $stmt = $conn->prepare("UPDATE settings SET setting_value = ?, updated_at = CURRENT_TIMESTAMP WHERE setting_key = ?");
            $stmt->execute([$value, $key]);
        }
    }
    $message = 'Payment gateway settings saved successfully!';
}

// 10 Taka test payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_payment'])) {
    $pp = new \App\Libraries\PipraPay();
    if (!\App\Libraries\PipraPay::isEnabled()) {
        $error = 'Please enable the gateway and save a valid Base URL and API Key first.';
    } else {
        $testEmail  = (string) ($_SESSION['email'] ?? 'admin@nur-lab.com');
        $testMobile = '01700000000';
        $adminName  = trim((string) ($_SESSION['full_name'] ?? '')) ?: (string) ($_SESSION['username'] ?? 'Admin');

        $res = $pp->createPayment([
            'full_name'   => $adminName,
            'email'       => $testEmail,
            'mobile'      => $testMobile,
            'amount'      => 10,
            'currency'    => getSetting('pp_currency', 'BDT'),
            'return_url'  => SITE_URL . '/pages/payment_return.php?test=1',
            'webhook_url' => SITE_URL . '/pages/payment_webhook.php',
            'metadata'    => ['test' => true, 'admin_id' => (int) ($_SESSION['user_id'] ?? 0)],
        ]);

        if (!empty($res['ok']) && !empty($res['data']['pp_url'])) {
            header('Location: ' . $res['data']['pp_url']);
            exit;
        }
        $error = 'Test payment failed: ' . ($res['error'] ?? 'Unknown error');
    }
}

$stmt = $conn->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'pp_%'");
$ppSettings = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $ppSettings[$row['setting_key']] = $row['setting_value'];
}

$page_title = 'Payment Gateway';
$current_page = 'payment_gateway.php';

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    <div class="v7-admin-header reveal" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; gap: 1.5rem; flex-wrap: wrap;">
        <div>
            <p style="font-size: 0.72rem; color: var(--primary); font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin: 0 0 4px 0;">Payments // Gateway</p>
            <h1 style="font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px;">Payment Gateway</h1>
            <p style="color: var(--text-muted); margin: 4px 0 0 0; font-size: 0.85rem;">Connect your PipraPay payment gateway (pay.nur-lab.com) to accept bKash, Nagad, Card and other payments.</p>
        </div>
        <div>
            <span style="display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; border-radius: 999px; font-size: 0.8rem; font-weight: 600; <?php echo ($ppSettings['pp_enabled'] ?? '0') === '1' ? 'background: rgba(var(--success-rgb),0.12); color: var(--success); border: 1px solid rgba(var(--success-rgb),0.25);' : 'background: rgba(var(--danger-rgb),0.12); color: var(--danger); border: 1px solid rgba(var(--danger-rgb),0.25);'; ?>">
                <i class="fas fa-circle" style="font-size: 7px;"></i>
                <?php echo ($ppSettings['pp_enabled'] ?? '0') === '1' ? 'Gateway Active' : 'Gateway Disabled'; ?>
            </span>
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

    <!-- Gateway Configuration -->
    <div class="admin-card" style="background: var(--bg-card) !important; border: 1px solid var(--border-color) !important; border-radius: 10px !important; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3) !important; padding: 2rem !important; margin-bottom: 2rem;">
        <h2 style="font-size: 1.15rem; margin-bottom: 1.5rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-color); font-weight: 700;">
            <i class="fas fa-credit-card me-2"></i>PipraPay Gateway Settings
        </h2>
        <form method="POST">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="form-group">
                    <label style="display: block; font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); margin-bottom: 6px;">Gateway Status</label>
                    <select name="pp_enabled" style="background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 10px; padding: 8px 12px; color: #fff; width: 100%; height: 38px; font-size: 0.88rem; outline: none;">
                        <option value="1" <?php echo ($ppSettings['pp_enabled'] ?? '0') === '1' ? 'selected' : ''; ?>>Active</option>
                        <option value="0" <?php echo ($ppSettings['pp_enabled'] ?? '0') === '0' ? 'selected' : ''; ?>>Disabled</option>
                    </select>
                </div>
                <div class="form-group">
                    <label style="display: block; font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); margin-bottom: 6px;">Currency</label>
                    <input type="text" name="pp_currency" value="<?php echo htmlspecialchars($ppSettings['pp_currency'] ?? 'BDT'); ?>" style="background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 10px; padding: 8px 12px; color: #fff; width: 100%; height: 38px; font-size: 0.88rem; outline: none;" placeholder="BDT">
                </div>
                <div class="form-group">
                    <label style="display: block; font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); margin-bottom: 6px;">PipraPay Base URL</label>
                    <input type="text" name="pp_base_url" value="<?php echo htmlspecialchars($ppSettings['pp_base_url'] ?? ''); ?>" style="background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 10px; padding: 8px 12px; color: #fff; width: 100%; height: 38px; font-size: 0.88rem; outline: none;" placeholder="https://pay.nur-lab.com/">
                </div>
                <div class="form-group">
                    <label style="display: block; font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); margin-bottom: 6px;">API Key</label>
                    <input type="password" name="pp_api_key" value="<?php echo htmlspecialchars($ppSettings['pp_api_key'] ?? ''); ?>" style="background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 10px; padding: 8px 12px; color: #fff; width: 100%; height: 38px; font-size: 0.88rem; outline: none;" placeholder="MHS-PIPRAPAY-API-KEY">
                </div>
            </div>
            <div style="margin-top: 1.5rem;">
                <button type="submit" name="save_gateway" value="1" style="background: var(--primary); border: 1px solid var(--primary); color: #fff; padding: 10px 20px; border-radius: 10px; font-weight: 600; font-size: 0.88rem; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fas fa-save"></i> Save Gateway Settings
                </button>
            </div>
        </form>
    </div>

    <!-- 10 Taka Test Payment -->
    <div class="admin-card" style="background: var(--bg-card) !important; border: 1px solid var(--border-color) !important; border-radius: 10px !important; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3) !important; padding: 2rem !important; margin-bottom: 2rem;">
        <h2 style="font-size: 1.15rem; margin-bottom: 0.5rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-color); font-weight: 700;">
            <i class="fas fa-flask me-2"></i>Test Payment (৳10)
        </h2>
        <p style="color: var(--text-muted); font-size: 0.85rem; margin: 0.75rem 0 1.25rem 0;">Send a ৳10 test payment through your PipraPay gateway to verify that the checkout, return and verification flow works end-to-end.</p>
        <form method="POST">
            <button type="submit" name="test_payment" value="1" style="background: linear-gradient(135deg, var(--danger) 0%, #7f1d1d 100%); border: none; color: #fff; padding: 12px 24px; border-radius: 12px; font-weight: 700; font-size: 0.92rem; cursor: pointer; display: inline-flex; align-items: center; gap: 10px;">
                <i class="fas fa-bolt"></i> Pay ৳10 Test Payment
            </button>
        </form>
    </div>

    <!-- Endpoint Info -->
    <div class="admin-card" style="background: var(--bg-card) !important; border: 1px solid var(--border-color) !important; border-radius: 10px !important; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3) !important; padding: 2rem !important; margin-bottom: 2rem;">
        <h2 style="font-size: 1.15rem; margin-bottom: 1.25rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-color); font-weight: 700;">
            <i class="fas fa-link me-2"></i>Integration Details
        </h2>
        <div style="display: grid; gap: 0.9rem; font-size: 0.88rem; color: var(--text-secondary);">
            <div><span style="color: var(--text-muted); display: inline-block; width: 150px;">Create Payment API</span> <code style="color: var(--info);"><?php echo htmlspecialchars(rtrim($ppSettings['pp_base_url'] ?? '', '/') . '/api/checkout/redirect'); ?></code></div>
            <div><span style="color: var(--text-muted); display: inline-block; width: 150px;">Verify Payment API</span> <code style="color: var(--info);"><?php echo htmlspecialchars(rtrim($ppSettings['pp_base_url'] ?? '', '/') . '/api/verify-payment'); ?></code></div>
            <div><span style="color: var(--text-muted); display: inline-block; width: 150px;">Return URL</span> <code style="color: var(--info);"><?php echo htmlspecialchars(SITE_URL . '/pages/payment_return.php'); ?></code></div>
            <div><span style="color: var(--text-muted); display: inline-block; width: 150px;">Webhook URL</span> <code style="color: var(--info);"><?php echo htmlspecialchars(SITE_URL . '/pages/payment_webhook.php'); ?></code></div>
        </div>
    </div>
</div>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>