<?php

/**
 * Currency helpers: base currency (BDT), fixed exchange rates fetched via API,
 * and visitor location based currency detection.
 */

if (! function_exists('currency_default_symbols')) {
    function currency_default_symbols(): array
    {
        return [
            'BDT' => '৳',
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'INR' => '₹',
            'PKR' => '₨',
            'SAR' => '﷼',
            'AED' => 'د.إ',
            'MYR' => 'RM',
            'SGD' => 'S$',
            'AUD' => 'A$',
            'CAD' => 'C$',
            'JPY' => '¥',
            'CNY' => '¥',
            'NPR' => '₨',
            'LKR' => 'Rs',
            'THB' => '฿',
            'IDR' => 'Rp',
            'PHP' => '₱',
            'VND' => '₫',
            'TRY' => '₺',
            'KRW' => '₩',
            'ZAR' => 'R',
            'NGN' => '₦',
            'KES' => 'KSh',
            'EGP' => 'E£',
            'QAR' => '﷼',
            'KWD' => 'د.ك',
            'BHD' => '.د.ب',
            'OMR' => '﷼',
            'JOD' => 'د.ا',
            'HKD' => 'HK$',
            'NZD' => 'NZ$',
            'CHF' => 'CHF',
            'SEK' => 'kr',
            'NOK' => 'kr',
            'DKK' => 'kr',
            'RUB' => '₽',
            'BRL' => 'R$',
            'MXN' => 'MX$',
        ];
    }
}

if (! function_exists('currency_names')) {
    function currency_names(): array
    {
        return [
            'BDT' => 'Bangladeshi Taka',
            'USD' => 'US Dollar',
            'EUR' => 'Euro',
            'GBP' => 'British Pound',
            'INR' => 'Indian Rupee',
            'PKR' => 'Pakistani Rupee',
            'SAR' => 'Saudi Riyal',
            'AED' => 'UAE Dirham',
            'MYR' => 'Malaysian Ringgit',
            'SGD' => 'Singapore Dollar',
            'AUD' => 'Australian Dollar',
            'CAD' => 'Canadian Dollar',
            'JPY' => 'Japanese Yen',
            'CNY' => 'Chinese Yuan',
            'NPR' => 'Nepalese Rupee',
            'LKR' => 'Sri Lankan Rupee',
            'THB' => 'Thai Baht',
            'IDR' => 'Indonesian Rupiah',
            'PHP' => 'Philippine Peso',
            'VND' => 'Vietnamese Dong',
            'TRY' => 'Turkish Lira',
            'KRW' => 'South Korean Won',
            'ZAR' => 'South African Rand',
            'NGN' => 'Nigerian Naira',
            'KES' => 'Kenyan Shilling',
            'EGP' => 'Egyptian Pound',
            'QAR' => 'Qatari Riyal',
            'KWD' => 'Kuwaiti Dinar',
            'BHD' => 'Bahraini Dinar',
            'OMR' => 'Omani Rial',
            'JOD' => 'Jordanian Dinar',
            'HKD' => 'Hong Kong Dollar',
            'NZD' => 'New Zealand Dollar',
            'CHF' => 'Swiss Franc',
            'SEK' => 'Swedish Krona',
            'NOK' => 'Norwegian Krone',
            'DKK' => 'Danish Krone',
            'RUB' => 'Russian Ruble',
            'BRL' => 'Brazilian Real',
            'MXN' => 'Mexican Peso',
        ];
    }
}

if (! function_exists('currency_country_map')) {
    function currency_country_map(): array
    {
        return [
            'BD' => 'BDT',
            'US' => 'USD',
            'GB' => 'GBP',
            'IN' => 'INR',
            'PK' => 'PKR',
            'SA' => 'SAR',
            'AE' => 'AED',
            'MY' => 'MYR',
            'SG' => 'SGD',
            'AU' => 'AUD',
            'CA' => 'CAD',
            'JP' => 'JPY',
            'CN' => 'CNY',
            'NP' => 'NPR',
            'LK' => 'LKR',
            'TH' => 'THB',
            'ID' => 'IDR',
            'PH' => 'PHP',
            'VN' => 'VND',
            'TR' => 'TRY',
            'KR' => 'KRW',
            'ZA' => 'ZAR',
            'NG' => 'NGN',
            'KE' => 'KES',
            'EG' => 'EGP',
            'QA' => 'QAR',
            'KW' => 'KWD',
            'BH' => 'BHD',
            'OM' => 'OMR',
            'JO' => 'JOD',
            'HK' => 'HKD',
            'NZ' => 'NZD',
            'CH' => 'CHF',
            'SE' => 'SEK',
            'NO' => 'NOK',
            'DK' => 'DKK',
            'RU' => 'RUB',
            'BR' => 'BRL',
            'MX' => 'MXN',
            'DE' => 'EUR',
            'FR' => 'EUR',
            'IT' => 'EUR',
            'ES' => 'EUR',
            'NL' => 'EUR',
            'BE' => 'EUR',
            'AT' => 'EUR',
            'IE' => 'EUR',
            'PT' => 'EUR',
            'FI' => 'EUR',
            'GR' => 'EUR',
            'SK' => 'EUR',
            'SI' => 'EUR',
            'EE' => 'EUR',
            'LV' => 'EUR',
            'LT' => 'EUR',
            'LU' => 'EUR',
            'MT' => 'EUR',
            'CY' => 'EUR',
            'HR' => 'EUR',
        ];
    }
}

if (! function_exists('currency_pdo')) {
    function currency_pdo(): PDO
    {
        static $pdo = null;

        if ($pdo instanceof PDO) {
            return $pdo;
        }

        $cfg = [];
        try {
            if (function_exists('config')) {
                $cfg = config('Database')->default;
            }
        } catch (Throwable $e) {
            $cfg = [];
        }

        $host    = $cfg['hostname'] ?? (defined('DB_HOST') ? DB_HOST : 'localhost');
        $port    = $cfg['port'] ?? 3306;
        $db      = $cfg['database'] ?? (defined('DB_NAME') ? DB_NAME : 'home');
        $user    = $cfg['username'] ?? (defined('DB_USER') ? DB_USER : 'root');
        $pass    = $cfg['password'] ?? (defined('DB_PASS') ? DB_PASS : '');
        $charset = $cfg['charset'] ?? 'utf8mb4';

        $dsn = 'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $db . ';charset=' . $charset;

        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        return $pdo;
    }
}

if (! function_exists('currency_parse_rates')) {
    function currency_parse_rates($value): array
    {
        $rates = [];
        if (is_string($value) && trim($value) !== '') {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                $value = $decoded;
            }
        }
        if (is_array($value)) {
            foreach ($value as $code => $rate) {
                $code = strtoupper(trim((string) $code));
                if (! preg_match('/^[A-Z]{3}$/', $code)) {
                    continue;
                }
                $rate = (float) $rate;
                if ($rate > 0 && is_finite($rate)) {
                    $rates[$code] = $rate;
                }
            }
        }
        $rates['BDT'] = 1.0;

        return $rates;
    }
}

if (! function_exists('currency_parse_symbols')) {
    function currency_parse_symbols($value): array
    {
        $symbols = currency_default_symbols();
        if (is_string($value) && trim($value) !== '') {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                $value = $decoded;
            }
        }
        if (is_array($value)) {
            foreach ($value as $code => $symbol) {
                $code = strtoupper(trim((string) $code));
                if (! preg_match('/^[A-Z]{3}$/', $code)) {
                    continue;
                }
                $symbol = trim((string) $symbol);
                if ($symbol !== '') {
                    $symbols[$code] = $symbol;
                }
            }
        }
        $symbols['BDT'] = '৳';

        return $symbols;
    }
}

if (! function_exists('currency_get_settings')) {
    function currency_get_settings(?PDO $conn = null): array
    {
        $defaults = [
            'site_currency'              => 'BDT',
            'currency_symbol'            => '৳',
            'currency_auto_location'     => '0',
            'currency_rates'             => '',
            'currency_rates_updated_at'  => '',
            'currency_api_url'           => 'https://open.er-api.com/v6/latest/BDT',
            'currency_symbols'           => '',
        ];

        $rows = [];
        try {
            $conn = $conn ?: currency_pdo();
            $keys = array_keys($defaults);
            $in   = implode(',', array_fill(0, count($keys), '?'));
            $stmt = $conn->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ($in)");
            $stmt->execute($keys);
            foreach ($stmt->fetchAll() as $row) {
                $rows[(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '');
            }
        } catch (Throwable $e) {
            // ignore and use defaults
        }

        $merged = array_merge($defaults, $rows);

        $symbol = trim((string) $merged['currency_symbol']);
        if ($symbol === '') {
            $symbol = '৳';
        }

        $apiUrl = trim((string) $merged['currency_api_url']);
        if ($apiUrl === '') {
            $apiUrl = 'https://open.er-api.com/v6/latest/BDT';
        }

        return [
            'base'        => 'BDT',
            'symbol'      => $symbol,
            'auto'        => ((string) $merged['currency_auto_location']) === '1',
            'rates'       => currency_parse_rates($merged['currency_rates']),
            'symbols'     => currency_parse_symbols($merged['currency_symbols']),
            'updated_at'  => trim((string) $merged['currency_rates_updated_at']),
            'api_url'     => $apiUrl,
            'raw'         => $merged,
        ];
    }
}

if (! function_exists('currency_fetch_rates_from_api')) {
    function currency_fetch_rates_from_api(string $url, string $base = 'BDT'): array
    {
        $url = trim($url);
        if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return ['ok' => false, 'error' => 'Invalid API URL.'];
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return ['ok' => false, 'error' => 'API URL must start with http:// or https://.'];
        }

        $base = strtoupper(trim($base)) ?: 'BDT';
        if (! function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'cURL extension is not available on this server.'];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT      => 'NurLabCurrency/1.0',
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);
        $body = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $body === '') {
            return ['ok' => false, 'error' => $err !== '' ? $err : 'Empty response from exchange rate API.'];
        }
        if ($code < 200 || $code >= 300) {
            return ['ok' => false, 'error' => 'Exchange rate API returned HTTP ' . $code . '.'];
        }

        $data = json_decode($body, true);
        if (! is_array($data)) {
            return ['ok' => false, 'error' => 'Exchange rate API returned invalid JSON.'];
        }

        $raw = null;
        if (isset($data['rates']) && is_array($data['rates'])) {
            $raw = $data['rates'];
        } elseif (isset($data['conversion_rates']) && is_array($data['conversion_rates'])) {
            $raw = $data['conversion_rates'];
        } elseif (isset($data['data']['rates']) && is_array($data['data']['rates'])) {
            $raw = $data['data']['rates'];
        }

        if (! is_array($raw) || $raw === []) {
            return ['ok' => false, 'error' => 'Exchange rate API response did not contain rates.'];
        }

        $apiBase = strtoupper(trim((string) ($data['base_code'] ?? $data['base'] ?? $base)));
        if ($apiBase === '') {
            $apiBase = $base;
        }

        $rates = [];
        if ($apiBase !== $base && isset($raw[$base]) && (float) $raw[$base] > 0) {
            // Convert rates from API base into rates relative to our base currency.
            $factor = 1 / (float) $raw[$base];
            foreach ($raw as $c => $v) {
                $c = strtoupper(trim((string) $c));
                if (! preg_match('/^[A-Z]{3}$/', $c) || ! is_numeric($v) || (float) $v <= 0) {
                    continue;
                }
                $rates[$c] = (float) $v * $factor;
            }
        } else {
            foreach ($raw as $c => $v) {
                $c = strtoupper(trim((string) $c));
                if (! preg_match('/^[A-Z]{3}$/', $c) || ! is_numeric($v) || (float) $v <= 0) {
                    continue;
                }
                $rates[$c] = (float) $v;
            }
        }
        $rates[$base] = 1.0;

        return ['ok' => true, 'rates' => $rates, 'base' => $base];
    }
}

if (! function_exists('currency_client_ip')) {
    function currency_client_ip(): string
    {
        $candidates = [
            $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '',
            $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '',
            $_SERVER['REMOTE_ADDR'] ?? '',
        ];
        foreach ($candidates as $candidate) {
            $ip = trim(explode(',', (string) $candidate)[0]);
            if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }

        return '';
    }
}

if (! function_exists('currency_is_public_ip')) {
    function currency_is_public_ip(string $ip): bool
    {
        if ($ip === '' || ! filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }

        return (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }
}

if (! function_exists('currency_detect_visitor_currency')) {
    function currency_detect_visitor_currency(array $settings, ?PDO $conn = null): array
    {
        $base  = 'BDT';
        $rates = $settings['rates'] ?? ['BDT' => 1.0];

        // Optional manual override for testing: ?currency=USD
        $override = strtoupper(trim((string) ($_GET['currency'] ?? '')));
        if (preg_match('/^[A-Z]{3}$/', $override) && isset($rates[$override])) {
            return ['code' => $override, 'country' => '', 'source' => 'override'];
        }

        // Manual currency selected from the site top bar (cookie fallback).
        $cookieOverride = strtoupper(trim((string) ($_COOKIE['nur_currency'] ?? '')));
        if (preg_match('/^[A-Z]{3}$/', $cookieOverride) && isset($rates[$cookieOverride])) {
            return ['code' => $cookieOverride, 'country' => '', 'source' => 'manual'];
        }

        if (empty($settings['auto'])) {
            return ['code' => $base, 'country' => '', 'source' => 'default'];
        }

        $countryCode = strtoupper(trim((string) ($_SERVER['HTTP_CF_IPCOUNTRY'] ?? '')));
        $countryMap  = currency_country_map();
        if (preg_match('/^[A-Z]{2}$/', $countryCode) && $countryCode !== 'XX') {
            $mapped = $countryMap[$countryCode] ?? '';
            if ($mapped !== '' && isset($rates[$mapped])) {
                return ['code' => $mapped, 'country' => $countryCode, 'source' => 'cloudflare'];
            }
        }

        $ip = currency_client_ip();
        if (! currency_is_public_ip($ip)) {
            return ['code' => $base, 'country' => $countryCode, 'source' => 'local'];
        }

        $cacheKey = 'currency_geo_' . md5($ip);
        $cached   = null;
        if (function_exists('cache')) {
            try {
                $cached = cache($cacheKey);
            } catch (Throwable $e) {
                $cached = null;
            }
        }
        if (is_array($cached) && isset($cached['code'])) {
            $code = strtoupper((string) $cached['code']);
            if (isset($rates[$code])) {
                return [
                    'code'    => $code,
                    'country' => (string) ($cached['country'] ?? ''),
                    'source'  => 'cache',
                ];
            }
        }

        $geo = ['code' => '', 'country' => $countryCode];
        if (function_exists('curl_init')) {
            $url = 'https://ipwho.is/' . rawurlencode($ip) . '?fields=success,country_code,currency';
            $ch  = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 2,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_TIMEOUT        => 4,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT      => 'NurLabCurrency/1.0',
                CURLOPT_HTTPHEADER     => ['Accept: application/json'],
            ]);
            $body = curl_exec($ch);
            curl_close($ch);
            if (is_string($body) && $body !== '') {
                $data = json_decode($body, true);
                if (is_array($data) && ! empty($data['success'])) {
                    $geo['country'] = strtoupper(trim((string) ($data['country_code'] ?? $geo['country'])));
                    $currencyCode   = strtoupper(trim((string) ($data['currency']['code'] ?? '')));
                    if (preg_match('/^[A-Z]{3}$/', $currencyCode)) {
                        $geo['code'] = $currencyCode;
                    }
                }
            }
        }

        if ($geo['code'] === '' && $geo['country'] !== '') {
            $geo['code'] = strtoupper((string) ($countryMap[$geo['country']] ?? ''));
        }

        if (function_exists('cache')) {
            try {
                cache()->save($cacheKey, $geo, 86400);
            } catch (Throwable $e) {
                // ignore
            }
        }

        $code = $geo['code'] !== '' && isset($rates[$geo['code']]) ? $geo['code'] : $base;

        return ['code' => $code, 'country' => $geo['country'], 'source' => 'geo'];
    }
}

if (! function_exists('currency_payload')) {
    function currency_payload(?PDO $conn = null): array
    {
        $settings = currency_get_settings($conn);
        $base     = 'BDT';
        $rates    = $settings['rates'];
        $symbols  = $settings['symbols'];

        $visitor = currency_detect_visitor_currency($settings, $conn);
        $code    = strtoupper((string) ($visitor['code'] ?? $base));
        if ($code !== $base && ! isset($rates[$code])) {
            $code = $base;
        }
        $rate = $code === $base ? 1.0 : (float) $rates[$code];

        return [
            'success'           => true,
            'base'              => $base,
            'base_symbol'       => $settings['symbol'],
            'auto_detect'       => (bool) $settings['auto'],
            'rates'             => $rates,
            'symbols'           => $symbols,
            'updated_at'        => $settings['updated_at'],
            'visitor_currency'  => $code,
            'visitor_symbol'    => $symbols[$code] ?? $code,
            'visitor_rate'      => $rate,
            'visitor_country'   => (string) ($visitor['country'] ?? ''),
            'detection_source'  => (string) ($visitor['source'] ?? ''),
        ];
    }
}

if (! function_exists('currency_format_display')) {
    function currency_format_display(float $amount, string $code, string $symbol): string
    {
        $decimals = abs($amount) >= 1000 ? 0 : 2;
        $formatted = number_format($amount, $decimals, '.', ',');
        $symbol = trim($symbol) !== '' ? trim($symbol) : $code;
        if (preg_match('/[A-Za-z]$/', $symbol)) {
            return $symbol . ' ' . $formatted;
        }

        return $symbol . $formatted;
    }
}
