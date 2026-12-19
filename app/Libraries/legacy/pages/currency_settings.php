<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

$page_title = "Currency Settings";
$current_page = "currency_settings.php";

$db = new Database();
$conn = $db->getConnection();

$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currency = $_POST['site_currency'] ?? 'BDT';
    $currency_symbol = $_POST['currency_symbol'] ?? '৳';
    
    try {
        $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value, updated_at) 
                                VALUES (?, ?, CURRENT_TIMESTAMP) 
                                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = CURRENT_TIMESTAMP");
        
        $stmt->execute(['site_currency', $currency]);
        $stmt->execute(['currency_symbol', $currency_symbol]);
        
        $message = 'Currency configurations saved successfully.';
    } catch (PDOException $e) {
        $error = 'Failed to save currency settings: ' . $e->getMessage();
    }
}

// Get current settings
$current_currency = getSetting('site_currency', 'BDT');
$current_symbol = getSetting('currency_symbol', '৳');

require_once dirname(__DIR__) . '/includes/header.php';
?>

<style>
    .currency-card {
        background: var(--bg-card);
        border: 1px solid var(--border-color);
        border-radius: 10px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        padding: 1.75rem;
        margin-bottom: 1.5rem;
    }
    .currency-card h3 {
        font-size: 1.1rem;
        font-weight: 700;
        color: #fff;
        margin: 0 0 1.5rem 0;
        padding-bottom: 0.75rem;
        border-bottom: 1px solid var(--border-color);
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    .field-label {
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
        appearance: auto;
    }
    .master-input:focus {
        border-color: var(--primary) !important;
        box-shadow: 0 0 0 2px rgba(var(--primary-rgb),0.2) !important;
    }
    .symbol-input {
        background: var(--bg-input) !important;
        border: 1px solid var(--border-color) !important;
        border-radius: 10px !important;
        padding: 8px 12px !important;
        color: var(--primary) !important;
        width: 90px;
        text-align: center;
        font-family: monospace;
        font-size: 1.3rem !important;
        font-weight: 900;
        height: 48px;
        outline: none;
        transition: all 0.2s ease;
    }
    .symbol-input:focus {
        border-color: var(--primary) !important;
        box-shadow: 0 0 0 2px rgba(var(--primary-rgb),0.2) !important;
    }
    .premium-btn {
        background: var(--primary);
        border: 1px solid var(--primary);
        color: #fff;
        padding: 10px 20px;
        border-radius: 10px;
        font-weight: 600;
        font-size: 0.88rem;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s ease;
        white-space: nowrap;
        text-decoration: none;
    }
    .premium-btn:hover { background: var(--primary-dark); border-color: var(--primary-dark); transform: translateY(-1px); color: #fff; }
    .premium-btn-secondary {
        background: var(--bg-input);
        border: 1px solid var(--border-color);
        color: #fff;
        padding: 8px 14px;
        border-radius: 10px;
        font-weight: 600;
        font-size: 0.82rem;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s ease;
        white-space: nowrap;
    }
    .premium-btn-secondary:hover { background: rgba(255,255,255,0.06); transform: translateY(-1px); }
    .preview-card {
        background: var(--bg-darker);
        border: 1px solid var(--border-color);
        border-radius: 10px;
        padding: 1rem;
    }
    .preview-card .preview-label {
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: var(--text-muted);
        margin-bottom: 6px;
    }
    .active-currency-badge {
        background: rgba(var(--primary-rgb),0.1);
        border: 1px solid rgba(var(--primary-rgb),0.2);
        color: var(--primary);
        border-radius: 10px;
        padding: 6px 14px;
        font-size: 0.78rem;
        font-weight: 700;
        font-family: monospace;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .currency-grid {
        display: grid;
        grid-template-columns: 7fr 5fr;
        gap: 2rem;
        align-items: start;
    }
    @media (max-width: 900px) {
        .currency-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="main-content">

    <!-- Header -->
    <div class="v7-admin-header reveal" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem; border-bottom:1px solid var(--border-color); padding-bottom:1.5rem; gap:1rem; flex-wrap:wrap;">
        <div>
            <p style="font-size:0.72rem; color:var(--primary); font-weight:700; letter-spacing:2px; text-transform:uppercase; margin:0 0 4px 0;">Settings // Localization</p>
            <h1 style="font-size:1.8rem; font-weight:700; color:#fff; margin:0; letter-spacing:-0.5px;">Currency Manager</h1>
            <p style="color:var(--text-muted); margin:4px 0 0 0; font-size:0.85rem;">Configure the default site currency, symbols, and register custom payment tokens.</p>
        </div>
        <div class="active-currency-badge">
            <i class="fas fa-coins"></i>
            Active: <?php echo htmlspecialchars($current_currency); ?> (<?php echo htmlspecialchars($current_symbol); ?>)
        </div>
    </div>

    <!-- Alerts -->
    <?php if ($message): ?>
    <div style="background:rgba(var(--success-rgb),0.1); border:1px solid rgba(var(--success-rgb),0.15); color:var(--success); padding:0.9rem 1.25rem; border-radius: 10px; margin-bottom:1.5rem; display:flex; align-items:center; gap:10px; font-size:0.88rem; font-weight:600;">
        <i class="fas fa-check-circle"></i> <?php echo $message; ?>
    </div>
    <?php elseif ($error): ?>
    <div style="background:rgba(var(--danger-rgb),0.1); border:1px solid rgba(var(--danger-rgb),0.15); color:var(--danger); padding:0.9rem 1.25rem; border-radius: 10px; margin-bottom:1.5rem; display:flex; align-items:center; gap:10px; font-size:0.88rem; font-weight:600;">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
    </div>
    <?php endif; ?>

    <div class="currency-grid">

        <!-- Left Column -->
        <div>
            <!-- Core Settings -->
            <div class="currency-card">
                <h3><i class="fas fa-coins text-primary"></i> Core Currency Settings</h3>

                <form method="POST" action="">
                    <div class="form-group" style="margin-bottom:1.25rem;">
                        <label class="field-label">Default Site Currency</label>
                        <select name="site_currency" id="currency-select" onchange="updateSymbol()" class="master-input">
                            <option value="BDT" <?php echo $current_currency === 'BDT' ? 'selected' : ''; ?>>BDT — Bangladeshi Taka (৳)</option>
                            <option value="USD" <?php echo $current_currency === 'USD' ? 'selected' : ''; ?>>USD — US Dollar ($)</option>
                            <option value="EUR" <?php echo $current_currency === 'EUR' ? 'selected' : ''; ?>>EUR — Euro (€)</option>
                            <option value="GBP" <?php echo $current_currency === 'GBP' ? 'selected' : ''; ?>>GBP — British Pound (£)</option>
                            <option value="INR" <?php echo $current_currency === 'INR' ? 'selected' : ''; ?>>INR — Indian Rupee (₹)</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom:1.75rem;">
                        <label class="field-label">Currency Symbol</label>
                        <div style="display:flex; gap:12px; align-items:center;">
                            <input type="text" name="currency_symbol" id="currency-symbol"
                                value="<?php echo htmlspecialchars($current_symbol); ?>"
                                required class="symbol-input">
                            <span style="color:var(--text-muted); font-size:0.8rem; line-height:1.5;">This character represents<br>pricing outputs on all frontend packages.</span>
                        </div>
                    </div>

                    <button type="submit" class="premium-btn" style="width:100%; justify-content:center;">
                        <i class="fas fa-save"></i> Save Currency Configuration
                    </button>
                </form>
            </div>

            <!-- Add Custom Currency -->
            <div class="currency-card">
                <h3><i class="fas fa-plus-circle text-primary"></i> Add Custom Currency</h3>
                <p style="color:var(--text-muted); font-size:0.82rem; line-height:1.6; margin-bottom:1.25rem;">If your target currency is missing in the primary list, add its ISO code and symbol below to append it permanently to this session.</p>

                <div style="display:flex; gap:1rem; align-items:flex-end; flex-wrap:wrap;">
                    <div style="flex:1; min-width:110px;">
                        <label class="field-label">ISO Code</label>
                        <input type="text" id="custom-code" placeholder="e.g. PKR" class="master-input" style="text-transform:uppercase;">
                    </div>
                    <div style="flex:1; min-width:110px;">
                        <label class="field-label">Symbol</label>
                        <input type="text" id="custom-symbol" placeholder="e.g. ₨" class="master-input" style="text-align:center; font-family:monospace; font-weight:800;">
                    </div>
                    <button type="button" onclick="addCustomCurrency()" class="premium-btn-secondary" style="height:38px; margin-bottom:0;">
                        <i class="fas fa-plus"></i> Register
                    </button>
                </div>
            </div>
        </div>

        <!-- Right Column: Live Preview + Hint -->
        <div>
            <div class="currency-card">
                <h3><i class="fas fa-eye text-primary"></i> Frontend Live Preview</h3>
                <p style="color:var(--text-muted); font-size:0.82rem; line-height:1.6; margin-bottom:1.25rem;">Verify how pricing banners, service catalogs, and order details render with the selected settings.</p>

                <div style="display:flex; flex-direction:column; gap:12px;">
                    <!-- Preview 1 -->
                    <div class="preview-card">
                        <div class="preview-label">Standard Service Card</div>
                        <div style="font-size:1.6rem; font-weight:900; color:var(--primary); margin-top:4px; font-family:monospace;">
                            <span class="preview-symbol"><?php echo htmlspecialchars($current_symbol); ?></span>1,999
                        </div>
                    </div>

                    <!-- Preview 2 -->
                    <div class="preview-card">
                        <div class="preview-label">Pricing Table Package</div>
                        <div style="font-size:1.1rem; font-weight:700; color:#fff; margin-top:4px;">
                            Starting from <span class="preview-symbol" style="color:var(--primary);"><?php echo htmlspecialchars($current_symbol); ?></span>500
                            <span style="font-size:0.8rem; font-weight:400; color:var(--text-muted);">/ monthly</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Info Hint -->
            <div style="background:rgba(var(--primary-rgb),0.04); border:1px solid rgba(var(--primary-rgb),0.15); border-radius: 10px; padding:1rem 1.25rem;">
                <span style="font-size:0.82rem; line-height:1.6; color:var(--text-muted); display:block;">
                    <i class="fas fa-info-circle" style="color:var(--primary); margin-right:6px;"></i>
                    All dynamic modules, invoice generators, and payment gateways will fetch this configuration to align site pricing rules globally.
                </span>
            </div>
        </div>

    </div><!-- /.currency-grid -->

</div>

<script>
const currencySymbols = {
    'BDT': '৳',
    'USD': '$',
    'EUR': '€',
    'GBP': '£',
    'INR': '₹'
};

function updateSymbol() {
    const select = document.getElementById('currency-select');
    const symbol = currencySymbols[select.value] || '৳';
    document.getElementById('currency-symbol').value = symbol;
    document.querySelectorAll('.preview-symbol').forEach(el => el.textContent = symbol);
}

document.getElementById('currency-symbol').addEventListener('input', function() {
    document.querySelectorAll('.preview-symbol').forEach(el => el.textContent = this.value);
});

function addCustomCurrency() {
    const code = document.getElementById('custom-code').value.trim().toUpperCase();
    const symbol = document.getElementById('custom-symbol').value.trim();

    if (!code || !symbol) {
        alert('Please fill out both currency ISO code and symbol.');
        return;
    }

    const select = document.getElementById('currency-select');
    for (let i = 0; i < select.options.length; i++) {
        if (select.options[i].value === code) {
            alert('This currency already exists in the select list.');
            return;
        }
    }

    currencySymbols[code] = symbol;

    const option = document.createElement('option');
    option.value = code;
    option.text = `${code} — Custom Currency (${symbol})`;
    option.selected = true;
    select.add(option);

    document.getElementById('currency-symbol').value = symbol;
    document.querySelectorAll('.preview-symbol').forEach(el => el.textContent = symbol);

    document.getElementById('custom-code').value = '';
    document.getElementById('custom-symbol').value = '';

    alert(`Currency "${code}" registered successfully.`);
}
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>

