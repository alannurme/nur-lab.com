<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

$page_title = "Currency Settings";
$current_page = "currency_settings.php";

$db = new Database();
$conn = $db->getConnection();

$message = '';
$error = '';

$defaultApiUrl = 'https://open.er-api.com/v6/latest/BDT';

if (! function_exists('currency_save_setting')) {
    function currency_save_setting(PDO $conn, string $key, string $value): void
    {
        $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value, updated_at)
                                VALUES (?, ?, CURRENT_TIMESTAMP)
                                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = CURRENT_TIMESTAMP");
        $stmt->execute([$key, $value]);
    }
}

$existing = currency_get_settings($conn);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'save_settings');
    $currencySymbol = trim((string) ($_POST['currency_symbol'] ?? '৳'));
    if ($currencySymbol === '') {
        $currencySymbol = '৳';
    }
    $autoLocation = (isset($_POST['currency_auto_location']) && (string) $_POST['currency_auto_location'] === '1') ? '1' : '0';
    $apiUrl = trim((string) ($_POST['currency_api_url'] ?? $defaultApiUrl));
    if ($apiUrl === '') {
        $apiUrl = $defaultApiUrl;
    }

    try {
        // Base currency is always BDT; rates are stored relative to 1 BDT.
        currency_save_setting($conn, 'site_currency', 'BDT');
        currency_save_setting($conn, 'currency_symbol', $currencySymbol);
        currency_save_setting($conn, 'currency_auto_location', $autoLocation);
        currency_save_setting($conn, 'currency_api_url', $apiUrl);

        if ($action === 'fetch_rates') {
            $res = currency_fetch_rates_from_api($apiUrl, 'BDT');
            if (! empty($res['ok']) && is_array($res['rates'] ?? null)) {
                $rates = currency_parse_rates($res['rates']);
                currency_save_setting($conn, 'currency_rates', json_encode($rates, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                currency_save_setting($conn, 'currency_rates_updated_at', date('Y-m-d H:i:s'));
                $message = 'Exchange rates fetched from API and saved successfully (' . count($rates) . ' currencies).';
            } else {
                $error = 'Failed to fetch exchange rates: ' . (string) ($res['error'] ?? 'Unknown error.');
            }
        } elseif ($action === 'save_rates') {
            $postedRates   = is_array($_POST['rates'] ?? null) ? $_POST['rates'] : [];
            $postedSymbols = is_array($_POST['symbols'] ?? null) ? $_POST['symbols'] : [];

            $rates = $existing['rates'];
            foreach ($postedRates as $code => $val) {
                $code = strtoupper(preg_replace('/[^A-Za-z]/', '', (string) $code));
                if (strlen($code) !== 3) {
                    continue;
                }
                $val = trim((string) $val);
                if ($val === '') {
                    unset($rates[$code]);
                    continue;
                }
                $val = (float) str_replace(',', '', $val);
                if ($val > 0 && is_finite($val)) {
                    $rates[$code] = $val;
                }
            }
            $rates['BDT'] = 1.0;

            $symbols = $existing['symbols'];
            foreach ($postedSymbols as $code => $sym) {
                $code = strtoupper(preg_replace('/[^A-Za-z]/', '', (string) $code));
                if (strlen($code) !== 3) {
                    continue;
                }
                $sym = trim((string) $sym);
                if ($sym !== '') {
                    $symbols[$code] = $sym;
                }
            }
            $symbols['BDT'] = '৳';

            currency_save_setting($conn, 'currency_rates', json_encode($rates, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            currency_save_setting($conn, 'currency_symbols', json_encode($symbols, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            currency_save_setting($conn, 'currency_rates_updated_at', date('Y-m-d H:i:s'));
            $message = 'Fixed currency rates saved successfully.';
        } else {
            $message = 'Currency configurations saved successfully.';
        }
    } catch (PDOException $e) {
        $error = 'Failed to save currency settings: ' . $e->getMessage();
    }
}

// Get current settings (fresh from DB)
$settings      = currency_get_settings($conn);
$currentSymbol = $settings['symbol'];
$autoLocation  = $settings['auto'];
$apiUrl        = $settings['api_url'];
$rates         = $settings['rates'];
$symbols       = $settings['symbols'];
$updatedAt     = $settings['updated_at'];

$customSymbols = [];
$decodedCustom = json_decode((string) ($settings['raw']['currency_symbols'] ?? ''), true);
if (is_array($decodedCustom)) {
    foreach ($decodedCustom as $c => $s) {
        $c = strtoupper(trim((string) $c));
        if (preg_match('/^[A-Z]{3}$/', $c)) {
            $customSymbols[$c] = trim((string) $s);
        }
    }
}

$curatedCurrencies = [
    'BDT', 'USD', 'EUR', 'GBP', 'INR', 'PKR', 'SAR', 'AED', 'MYR', 'SGD',
    'AUD', 'CAD', 'JPY', 'CNY', 'NPR', 'LKR', 'THB', 'IDR', 'PHP', 'TRY',
    'KRW', 'ZAR', 'NGN', 'KES', 'EGP', 'QAR', 'KWD', 'BHD', 'OMR', 'JOD',
    'HKD', 'NZD', 'CHF', 'SEK', 'NOK', 'DKK', 'RUB', 'BRL', 'MXN',
];
$currencyList = array_values(array_unique(array_merge($curatedCurrencies, array_keys($customSymbols))));
$currencyList = array_values(array_filter($currencyList, static fn ($c) => (bool) preg_match('/^[A-Z]{3}$/', (string) $c)));
usort($currencyList, static function ($a, $b) {
    if ($a === 'BDT') {
        return -1;
    }
    if ($b === 'BDT') {
        return 1;
    }
    return strcmp($a, $b);
});

$previewCodes = array_values(array_filter(['USD', 'EUR', 'GBP', 'INR'], static fn ($c) => $c !== 'BDT' && isset($rates[$c])));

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
    .cur-fixed-base {
        display: flex;
        align-items: center;
        gap: 10px;
        background: var(--bg-input);
        border: 1px solid var(--border-color);
        border-radius: 10px;
        padding: 10px 12px;
        color: #fff;
        font-weight: 700;
        font-size: 0.92rem;
    }
    .cur-fixed-base .cur-fixed-symbol {
        color: var(--primary);
        font-family: monospace;
        font-size: 1.25rem;
        font-weight: 900;
    }
    .cur-toggle-row {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        background: rgba(var(--primary-rgb), 0.05);
        border: 1px solid rgba(var(--primary-rgb), 0.18);
        border-radius: 10px;
        padding: 12px 14px;
    }
    .cur-toggle-row input[type="checkbox"] {
        width: 18px;
        height: 18px;
        margin-top: 2px;
        accent-color: var(--primary);
        flex: 0 0 auto;
    }
    .cur-toggle-row strong { color: #fff; font-size: 0.88rem; display: block; }
    .cur-toggle-row small { color: var(--text-muted); font-size: 0.78rem; line-height: 1.5; display: block; margin-top: 2px; }
    .cur-rates-wrap {
        max-height: 430px;
        overflow: auto;
        border: 1px solid var(--border-color);
        border-radius: 10px;
    }
    .cur-rates-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.84rem;
    }
    .cur-rates-table th {
        position: sticky;
        top: 0;
        background: var(--bg-darker);
        color: var(--text-muted);
        text-align: left;
        font-size: 0.68rem;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        padding: 10px 12px;
        border-bottom: 1px solid var(--border-color);
        z-index: 1;
    }
    .cur-rates-table td {
        padding: 8px 12px;
        border-bottom: 1px solid rgba(255,255,255,0.04);
        color: #fff;
        vertical-align: middle;
    }
    .cur-rates-table tr:last-child td { border-bottom: none; }
    .cur-rates-table .cur-code { font-weight: 800; font-family: monospace; color: var(--primary); letter-spacing: 0.5px; }
    .cur-rates-table input.cur-rate-input,
    .cur-rates-table input.cur-sym-input {
        background: var(--bg-input);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 6px 8px;
        color: #fff;
        font-size: 0.82rem;
        outline: none;
        width: 100%;
        height: 32px;
    }
    .cur-rates-table input.cur-sym-input { width: 70px; text-align: center; }
    .cur-rates-table input.cur-rate-input:focus,
    .cur-rates-table input.cur-sym-input:focus { border-color: var(--primary); }
    .cur-rates-table .cur-preview { color: var(--text-muted); font-size: 0.78rem; white-space: nowrap; }
    .cur-status-line {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        color: var(--text-muted);
        font-size: 0.8rem;
        margin-bottom: 1rem;
    }
    .cur-status-pill {
        background: rgba(var(--success-rgb), 0.1);
        border: 1px solid rgba(var(--success-rgb), 0.2);
        color: var(--success);
        border-radius: 999px;
        padding: 3px 10px;
        font-size: 0.72rem;
        font-weight: 700;
    }
    .cur-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 1.25rem;
    }
</style>

<div class="main-content">

    <!-- Header -->
    <div class="v7-admin-header reveal" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem; border-bottom:1px solid var(--border-color); padding-bottom:1.5rem; gap:1rem; flex-wrap:wrap;">
        <div>
            <p style="font-size:0.72rem; color:var(--primary); font-weight:700; letter-spacing:2px; text-transform:uppercase; margin:0 0 4px 0;">Settings // Localization</p>
            <h1 style="font-size:1.8rem; font-weight:700; color:#fff; margin:0; letter-spacing:-0.5px;">Currency Manager</h1>
            <p style="color:var(--text-muted); margin:4px 0 0 0; font-size:0.85rem;">Base currency is BDT. Fetch fixed exchange rates via API and automatically show prices in each visitor's local currency.</p>
        </div>
        <div class="active-currency-badge">
            <i class="fas fa-coins"></i>
            Base: BDT (<?php echo htmlspecialchars($currentSymbol); ?>)
            <?php if ($autoLocation): ?>
                · Auto Location ON
            <?php endif; ?>
        </div>
    </div>

    <!-- Alerts -->
    <?php if ($message): ?>
    <div style="background:rgba(var(--success-rgb),0.1); border:1px solid rgba(var(--success-rgb),0.15); color:var(--success); padding:0.9rem 1.25rem; border-radius: 10px; margin-bottom:1.5rem; display:flex; align-items:center; gap:10px; font-size:0.88rem; font-weight:600;">
        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
    </div>
    <?php elseif ($error): ?>
    <div style="background:rgba(var(--danger-rgb),0.1); border:1px solid rgba(var(--danger-rgb),0.15); color:var(--danger); padding:0.9rem 1.25rem; border-radius: 10px; margin-bottom:1.5rem; display:flex; align-items:center; gap:10px; font-size:0.88rem; font-weight:600;">
        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="currency-grid">

            <!-- Left Column -->
            <div>
                <!-- Core Settings -->
                <div class="currency-card">
                    <h3><i class="fas fa-coins text-primary"></i> Core Currency Settings</h3>

                    <div class="form-group" style="margin-bottom:1.25rem;">
                        <label class="field-label">Default / Base Currency</label>
                        <div class="cur-fixed-base">
                            <span class="cur-fixed-symbol">৳</span>
                            <span>BDT — Bangladeshi Taka</span>
                            <span style="margin-left:auto; font-size:0.72rem; color:var(--text-muted); font-weight:600;">FIXED BASE</span>
                        </div>
                        <small style="display:block; color:var(--text-muted); font-size:0.76rem; margin-top:6px; line-height:1.5;">All product prices are stored in BDT. Visitor currency prices are calculated from this base using the fixed rates below.</small>
                    </div>

                    <div class="form-group" style="margin-bottom:1.25rem;">
                        <label class="field-label">Base Currency Symbol</label>
                        <div style="display:flex; gap:12px; align-items:center;">
                            <input type="text" name="currency_symbol" id="currency-symbol"
                                value="<?php echo htmlspecialchars($currentSymbol); ?>"
                                required class="symbol-input">
                            <span style="color:var(--text-muted); font-size:0.8rem; line-height:1.5;">Used as the default symbol<br>when the visitor currency is BDT.</span>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom:1.25rem;">
                        <input type="hidden" name="currency_auto_location" value="0">
                        <label class="cur-toggle-row" for="currency-auto-location" style="cursor:pointer; margin:0;">
                            <input type="checkbox" id="currency-auto-location" name="currency_auto_location" value="1" <?php echo $autoLocation ? 'checked' : ''; ?>>
                            <span>
                                <strong>Auto-detect visitor currency by location</strong>
                                <small>When ON, visitors from other countries automatically see prices converted to their local currency using the fixed rates below. Visitors from Bangladesh (or if detection fails) see BDT.</small>
                            </span>
                        </label>
                    </div>

                    <div class="form-group" style="margin-bottom:1.25rem;">
                        <label class="field-label">Exchange Rate API URL</label>
                        <input type="text" name="currency_api_url" value="<?php echo htmlspecialchars($apiUrl); ?>" class="master-input" placeholder="<?php echo htmlspecialchars($defaultApiUrl); ?>">
                        <small style="display:block; color:var(--text-muted); font-size:0.76rem; margin-top:6px; line-height:1.5;">Default: <code><?php echo htmlspecialchars($defaultApiUrl); ?></code> (free, no API key). The API response must contain a <code>rates</code> or <code>conversion_rates</code> object.</small>
                    </div>

                    <div class="cur-actions">
                        <button type="submit" name="action" value="save_settings" class="premium-btn">
                            <i class="fas fa-save"></i> Save Settings
                        </button>
                        <button type="submit" name="action" value="fetch_rates" class="premium-btn-secondary" style="height:40px;">
                            <i class="fas fa-cloud-arrow-down"></i> Fetch Rates via API
                        </button>
                    </div>
                </div>

                <!-- Exchange Rates -->
                <div class="currency-card">
                    <h3><i class="fas fa-arrow-right-arrow-left text-primary"></i> Fixed Exchange Rates</h3>

                    <div class="cur-status-line">
                        <span class="cur-status-pill"><i class="fas fa-lock"></i> Fixed Rates</span>
                        <span>1 BDT = X foreign currency</span>
                        <span style="margin-left:auto;">
                            <i class="fas fa-clock"></i>
                            Last updated: <strong style="color:#fff;"><?php echo $updatedAt !== '' ? htmlspecialchars($updatedAt) : 'Never'; ?></strong>
                        </span>
                    </div>

                    <p style="color:var(--text-muted); font-size:0.8rem; line-height:1.55; margin:0 0 1rem 0;">
                        Click <strong>Fetch Rates via API</strong> to load live rates and save them as fixed rates. You can also edit any rate manually and click <strong>Save Fixed Rates</strong>. These saved rates are used on the frontend for every visitor.
                    </p>

                    <div class="cur-rates-wrap">
                        <table class="cur-rates-table">
                            <thead>
                                <tr>
                                    <th style="width:72px;">Code</th>
                                    <th style="width:86px;">Symbol</th>
                                    <th style="width:150px;">Rate (1 BDT =)</th>
                                    <th>Preview (৳1,000)</th>
                                </tr>
                            </thead>
                            <tbody id="rates-body">
                                <?php foreach ($currencyList as $code):
                                    $rateVal = $rates[$code] ?? null;
                                    $rateStr = $rateVal !== null ? rtrim(rtrim(number_format((float) $rateVal, 6, '.', ''), '0'), '.') : '';
                                    if ($rateStr === '') { $rateStr = $rateVal !== null ? '0' : ''; }
                                    $symVal = $symbols[$code] ?? '';
                                    $previewVal = ($code === 'BDT') ? '৳1,000' : ($rateVal !== null && $rateVal > 0 ? currency_format_display(1000 * (float) $rateVal, $code, $symVal) : '—');
                                ?>
                                <tr data-code="<?php echo htmlspecialchars($code); ?>">
                                    <td class="cur-code"><?php echo htmlspecialchars($code); ?></td>
                                    <td>
                                        <input type="text" name="symbols[<?php echo htmlspecialchars($code); ?>]" value="<?php echo htmlspecialchars($symVal); ?>" class="cur-sym-input" aria-label="<?php echo htmlspecialchars($code); ?> symbol">
                                    </td>
                                    <td>
                                        <?php if ($code === 'BDT'): ?>
                                            <input type="text" value="1" class="cur-rate-input" readonly aria-label="BDT rate">
                                            <input type="hidden" name="rates[BDT]" value="1">
                                        <?php else: ?>
                                            <input type="text" name="rates[<?php echo htmlspecialchars($code); ?>]" value="<?php echo htmlspecialchars($rateStr); ?>" class="cur-rate-input" inputmode="decimal" placeholder="Fetch rates" aria-label="<?php echo htmlspecialchars($code); ?> rate">
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="cur-preview"><?php echo htmlspecialchars($previewVal); ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div style="display:flex; gap:1rem; align-items:flex-end; flex-wrap:wrap; margin-top:1rem;">
                        <div style="flex:1; min-width:110px;">
                            <label class="field-label">Add Currency Code</label>
                            <input type="text" id="custom-code" placeholder="e.g. PKR" maxlength="3" class="master-input" style="text-transform:uppercase;">
                        </div>
                        <div style="flex:1; min-width:110px;">
                            <label class="field-label">Symbol</label>
                            <input type="text" id="custom-symbol" placeholder="e.g. ₨" class="master-input" style="text-align:center; font-family:monospace; font-weight:800;">
                        </div>
                        <div style="flex:1; min-width:120px;">
                            <label class="field-label">Rate (1 BDT =)</label>
                            <input type="text" id="custom-rate" placeholder="e.g. 2.55" inputmode="decimal" class="master-input">
                        </div>
                        <button type="button" onclick="addCustomCurrency()" class="premium-btn-secondary" style="height:38px;">
                            <i class="fas fa-plus"></i> Add Row
                        </button>
                    </div>

                    <div class="cur-actions">
                        <button type="submit" name="action" value="save_rates" class="premium-btn">
                            <i class="fas fa-save"></i> Save Fixed Rates
                        </button>
                    </div>
                </div>
            </div>

            <!-- Right Column: Live Preview + Hint -->
            <div>
                <div class="currency-card">
                    <h3><i class="fas fa-eye text-primary"></i> Frontend Live Preview</h3>
                    <p style="color:var(--text-muted); font-size:0.82rem; line-height:1.6; margin-bottom:1.25rem;">Example conversions using the saved fixed rates. On the live site, each visitor automatically sees prices in their detected local currency.</p>

                    <div style="display:flex; flex-direction:column; gap:12px;">
                        <div class="preview-card">
                            <div class="preview-label">Standard Service Card</div>
                            <div style="font-size:1.6rem; font-weight:900; color:var(--primary); margin-top:4px; font-family:monospace;">
                                <span class="preview-symbol"><?php echo htmlspecialchars($currentSymbol); ?></span>1,999
                            </div>
                            <?php if ($previewCodes !== []): ?>
                            <div style="margin-top:8px; display:flex; flex-direction:column; gap:4px;">
                                <?php foreach ($previewCodes as $pc):
                                    $pv = 1999 * (float) $rates[$pc];
                                    $ps = $symbols[$pc] ?? $pc;
                                ?>
                                <div style="font-size:0.78rem; color:var(--text-muted);">
                                    Visitor (<?php echo htmlspecialchars($pc); ?>):
                                    <strong style="color:#fff;"><?php echo htmlspecialchars(currency_format_display($pv, $pc, $ps)); ?></strong>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php else: ?>
                            <div style="margin-top:8px; font-size:0.78rem; color:var(--text-muted);">Fetch rates via API to see visitor currency previews.</div>
                            <?php endif; ?>
                        </div>

                        <div class="preview-card">
                            <div class="preview-label">Pricing Table Package</div>
                            <div style="font-size:1.1rem; font-weight:700; color:#fff; margin-top:4px;">
                                Starting from <span class="preview-symbol" style="color:var(--primary);"><?php echo htmlspecialchars($currentSymbol); ?></span>500
                                <span style="font-size:0.8rem; font-weight:400; color:var(--text-muted);">/ monthly</span>
                            </div>
                            <?php if ($previewCodes !== []): ?>
                            <div style="margin-top:8px; display:flex; flex-direction:column; gap:4px;">
                                <?php foreach ($previewCodes as $pc):
                                    $pv = 500 * (float) $rates[$pc];
                                    $ps = $symbols[$pc] ?? $pc;
                                ?>
                                <div style="font-size:0.78rem; color:var(--text-muted);">
                                    Visitor (<?php echo htmlspecialchars($pc); ?>):
                                    <strong style="color:#fff;"><?php echo htmlspecialchars(currency_format_display($pv, $pc, $ps)); ?></strong>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Info Hint -->
                <div style="background:rgba(var(--primary-rgb),0.04); border:1px solid rgba(var(--primary-rgb),0.15); border-radius: 10px; padding:1rem 1.25rem;">
                    <span style="font-size:0.82rem; line-height:1.6; color:var(--text-muted); display:block;">
                        <i class="fas fa-info-circle" style="color:var(--primary); margin-right:6px;"></i>
                        <strong style="color:#fff;">How it works:</strong> Default currency is always BDT. When auto-location is enabled, the site detects the visitor's country/currency and converts all displayed prices using the fixed rates saved here (for example, 1 BDT = 0.0091 USD). Checkout and payment amounts always remain in BDT.
                    </span>
                </div>
            </div>

        </div><!-- /.currency-grid -->
    </form>

</div>

<script>
function formatPreview(amount, code, symbol) {
    const decimals = Math.abs(amount) >= 1000 ? 0 : 2;
    const formatted = Number(amount).toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
    const sym = (symbol || code || '').trim();
    return /[A-Za-z]$/.test(sym) ? (sym + ' ' + formatted) : (sym + formatted);
}

function updateRatePreviews() {
    document.querySelectorAll('#rates-body tr').forEach(function (row) {
        const code = row.getAttribute('data-code') || '';
        const rateInput = row.querySelector('input.cur-rate-input');
        const symInput = row.querySelector('input.cur-sym-input');
        const preview = row.querySelector('.cur-preview');
        if (!rateInput || !preview) return;
        if (code === 'BDT') {
            preview.textContent = '৳1,000';
            return;
        }
        const rate = parseFloat(String(rateInput.value || '').replace(/,/g, ''));
        if (!isFinite(rate) || rate <= 0) {
            preview.textContent = '—';
            return;
        }
        const sym = symInput ? symInput.value : code;
        preview.textContent = formatPreview(1000 * rate, code, sym);
    });
}

document.addEventListener('input', function (e) {
    if (e.target && (e.target.classList.contains('cur-rate-input') || e.target.classList.contains('cur-sym-input'))) {
        updateRatePreviews();
    }
});

function addCustomCurrency() {
    const codeInput = document.getElementById('custom-code');
    const symbolInput = document.getElementById('custom-symbol');
    const rateInput = document.getElementById('custom-rate');
    const code = (codeInput.value || '').trim().toUpperCase();
    const symbol = (symbolInput.value || '').trim();
    const rate = parseFloat(String(rateInput.value || '').replace(/,/g, ''));

    if (!/^[A-Z]{3}$/.test(code)) {
        alert('Please enter a valid 3-letter currency code (e.g. PKR).');
        return;
    }
    if (!symbol) {
        alert('Please enter a currency symbol.');
        return;
    }
    if (!isFinite(rate) || rate <= 0) {
        alert('Please enter a valid positive rate (1 BDT = ?).');
        return;
    }
    if (code === 'BDT') {
        alert('BDT is the base currency and already exists.');
        return;
    }
    if (document.querySelector('#rates-body tr[data-code="' + code + '"]')) {
        alert('This currency already exists in the rates table.');
        return;
    }

    const tbody = document.getElementById('rates-body');
    const tr = document.createElement('tr');
    tr.setAttribute('data-code', code);
    tr.innerHTML =
        '<td class="cur-code">' + code + '</td>' +
        '<td><input type="text" name="symbols[' + code + ']" value="' + symbol.replace(/"/g, '&quot;') + '" class="cur-sym-input"></td>' +
        '<td><input type="text" name="rates[' + code + ']" value="' + String(rate) + '" class="cur-rate-input" inputmode="decimal"></td>' +
        '<td><span class="cur-preview"></span></td>';
    tbody.appendChild(tr);
    updateRatePreviews();

    codeInput.value = '';
    symbolInput.value = '';
    rateInput.value = '';
}
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
