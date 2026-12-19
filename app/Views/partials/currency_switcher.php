<?php
/**
 * Manual currency switcher for the public top bar and user panel header.
 * Currency rates are the fixed rates saved from Admin > Currency Settings.
 */
if (! function_exists('currency_get_settings')) {
    require_once APPPATH . 'Libraries/legacy/currency.php';
}

$currencySettings = currency_get_settings();
$currencyRates    = is_array($currencySettings['rates'] ?? null) ? $currencySettings['rates'] : ['BDT' => 1.0];
$currencySymbols  = is_array($currencySettings['symbols'] ?? null) ? $currencySettings['symbols'] : [];
$currencyNames    = currency_names();
$baseCode         = 'BDT';
$baseSymbol       = (string) ($currencySettings['symbol'] ?? '৳');
if ($baseSymbol === '') {
    $baseSymbol = '৳';
}

$popularCodes = [
    'BDT', 'USD', 'EUR', 'GBP', 'INR', 'PKR', 'SAR', 'AED', 'MYR', 'SGD',
    'AUD', 'CAD', 'JPY', 'CNY', 'NPR', 'LKR', 'THB', 'IDR', 'PHP', 'VND',
    'TRY', 'KRW', 'ZAR', 'NGN', 'KES', 'EGP', 'QAR', 'KWD', 'BHD', 'OMR',
    'JOD', 'HKD', 'NZD', 'CHF', 'SEK', 'NOK', 'DKK', 'RUB', 'BRL', 'MXN',
];
$orderedCodes = [];
foreach ($popularCodes as $popularCode) {
    if (isset($currencyRates[$popularCode])) {
        $orderedCodes[] = $popularCode;
    }
}
$otherCodes = array_values(array_diff(array_keys($currencyRates), $orderedCodes));
sort($otherCodes);
$orderedCodes = array_merge($orderedCodes, $otherCodes);

$initialCode   = $baseCode;
$initialManual = false;
$urlCode       = strtoupper(trim((string) ($_GET['currency'] ?? '')));
$cookieCode    = strtoupper(trim((string) ($_COOKIE['nur_currency'] ?? '')));
if (preg_match('/^[A-Z]{3}$/', $urlCode) && isset($currencyRates[$urlCode])) {
    $initialCode   = $urlCode;
    $initialManual = true;
} elseif (preg_match('/^[A-Z]{3}$/', $cookieCode) && isset($currencyRates[$cookieCode])) {
    $initialCode   = $cookieCode;
    $initialManual = true;
}
$initialSymbol = (string) ($currencySymbols[$initialCode] ?? ($initialCode === $baseCode ? $baseSymbol : $initialCode));

$autoEnabled = ! empty($currencySettings['auto']);
$autoLabel   = $autoEnabled ? 'Auto (Location)' : 'Default (BDT)';
$autoSub     = $autoEnabled ? 'Detect from visitor location' : 'Use base currency';

$esc = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<div class="currency-switcher" data-currency-switcher data-base-code="<?= $esc($baseCode) ?>" data-base-symbol="<?= $esc($baseSymbol) ?>">
    <button type="button" class="currency-trigger" data-currency-trigger aria-haspopup="listbox" aria-expanded="false" aria-label="Change currency" title="Change currency">
        <span class="currency-trigger-symbol" data-currency-trigger-symbol><?= $esc($initialSymbol) ?></span>
        <span class="currency-trigger-code" data-currency-trigger-code><?= $esc($initialCode) ?></span>
        <i class="fas fa-chevron-down currency-chevron"></i>
    </button>
    <div class="currency-menu" data-currency-menu role="listbox" aria-label="Select currency">
        <div class="currency-search">
            <i class="fas fa-search"></i>
            <input type="text" data-currency-search placeholder="Search currency..." autocomplete="off" aria-label="Search currency">
        </div>
        <button type="button" class="currency-option currency-option-auto<?= $initialManual ? '' : ' active' ?>" role="option" data-currency-code="" data-currency-auto="1" data-currency-symbol="<?= $esc($baseSymbol) ?>" data-currency-name="<?= $esc($autoLabel) ?>" aria-selected="<?= $initialManual ? 'false' : 'true' ?>">
            <span class="currency-option-symbol"><i class="fas fa-location-dot"></i></span>
            <span class="currency-option-body">
                <strong><?= $esc($autoLabel) ?></strong>
                <small><?= $esc($autoSub) ?></small>
            </span>
            <i class="fas fa-check currency-option-check"></i>
        </button>
        <div class="currency-menu-divider"></div>
        <div class="currency-list" data-currency-list>
            <?php foreach ($orderedCodes as $code): ?>
                <?php
                $symbol = (string) ($currencySymbols[$code] ?? ($code === $baseCode ? $baseSymbol : $code));
                $name   = (string) ($currencyNames[$code] ?? $code);
                $active = $initialManual && $initialCode === $code;
                ?>
                <button type="button" class="currency-option<?= $active ? ' active' : '' ?>" role="option" data-currency-code="<?= $esc($code) ?>" data-currency-symbol="<?= $esc($symbol) ?>" data-currency-name="<?= $esc($name) ?>" aria-selected="<?= $active ? 'true' : 'false' ?>">
                    <span class="currency-option-symbol"><?= $esc($symbol) ?></span>
                    <span class="currency-option-body">
                        <strong><?= $esc($code) ?></strong>
                        <small><?= $esc($name) ?></small>
                    </span>
                    <i class="fas fa-check currency-option-check"></i>
                </button>
            <?php endforeach; ?>
        </div>
        <div class="currency-empty" data-currency-empty hidden>No currency found</div>
    </div>
</div>
