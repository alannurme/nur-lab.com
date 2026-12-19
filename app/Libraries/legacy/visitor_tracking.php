<?php

/**
 * Visitor Tracking helper library.
 *
 * Shared by CI4 frontend controllers (via BaseController) and legacy admin pages.
 * Uses PDO directly so it works with or without legacy bootstrap constants.
 */

if (! function_exists('visitor_tracking_pdo')) {
    function visitor_tracking_pdo(): PDO
    {
        static $pdo = null;

        if ($pdo instanceof PDO) {
            return $pdo;
        }

        $cfg = [];
        try {
            $cfg = config('Database')->default;
        } catch (Throwable $e) {
            $cfg = [];
        }

        $host    = $cfg['hostname'] ?? 'localhost';
        $port    = $cfg['port'] ?? 3306;
        $db      = $cfg['database'] ?? 'home';
        $user    = $cfg['username'] ?? 'root';
        $pass    = $cfg['password'] ?? '';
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

if (! function_exists('visitor_ensure_tables')) {
    function visitor_ensure_tables(?PDO $conn = null): void
    {
        $conn = $conn ?: visitor_tracking_pdo();

        $conn->exec("CREATE TABLE IF NOT EXISTS visitor_logs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            ip_address VARCHAR(45) NOT NULL,
            user_agent TEXT NULL,
            browser VARCHAR(80) NOT NULL DEFAULT 'Unknown',
            os VARCHAR(80) NOT NULL DEFAULT 'Unknown',
            device_type VARCHAR(30) NOT NULL DEFAULT 'Desktop',
            referrer VARCHAR(500) NULL,
            page_url VARCHAR(500) NOT NULL,
            request_path VARCHAR(500) NOT NULL,
            method VARCHAR(10) NOT NULL DEFAULT 'GET',
            session_key VARCHAR(64) NULL,
            user_id INT NULL,
            is_bot TINYINT(1) NOT NULL DEFAULT 0,
            status_code SMALLINT NOT NULL DEFAULT 200,
            visited_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_vl_ip (ip_address),
            KEY idx_vl_visited (visited_at),
            KEY idx_vl_session (session_key),
            KEY idx_vl_status (status_code),
            KEY idx_vl_bot (is_bot)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $conn->exec("CREATE TABLE IF NOT EXISTS visitor_ips (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            ip_address VARCHAR(45) NOT NULL,
            total_visits INT UNSIGNED NOT NULL DEFAULT 0,
            first_seen DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_seen DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_page VARCHAR(500) NULL,
            last_referrer VARCHAR(500) NULL,
            last_user_agent TEXT NULL,
            browser VARCHAR(80) NOT NULL DEFAULT 'Unknown',
            os VARCHAR(80) NOT NULL DEFAULT 'Unknown',
            device_type VARCHAR(30) NOT NULL DEFAULT 'Desktop',
            is_bot TINYINT(1) NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_vi_ip (ip_address),
            KEY idx_vi_last_seen (last_seen),
            KEY idx_vi_visits (total_visits)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $conn->exec("CREATE TABLE IF NOT EXISTS banned_ips (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            ip_address VARCHAR(45) NOT NULL,
            reason VARCHAR(500) NULL,
            banned_by VARCHAR(150) NULL,
            banned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            expires_at DATETIME NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            unbanned_at DATETIME NULL,
            unbanned_by VARCHAR(150) NULL,
            blocked_attempts INT UNSIGNED NOT NULL DEFAULT 0,
            last_blocked_at DATETIME NULL,
            last_blocked_page VARCHAR(500) NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_bi_ip (ip_address),
            KEY idx_bi_active (is_active, expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $conn->exec("CREATE TABLE IF NOT EXISTS visitor_ip_geo (
            ip_address VARCHAR(45) NOT NULL,
            country_code VARCHAR(10) NOT NULL DEFAULT 'UNKNOWN',
            country_name VARCHAR(100) NOT NULL DEFAULT 'Unknown',
            looked_up_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (ip_address)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Ensure country tracking columns exist on older installs
        $geoColumns = [
            'visitor_logs' => [
                'country_code' => "ALTER TABLE visitor_logs ADD COLUMN country_code VARCHAR(10) NULL DEFAULT NULL AFTER status_code, ADD KEY idx_vl_country (country_code)",
                'country_name' => "ALTER TABLE visitor_logs ADD COLUMN country_name VARCHAR(100) NULL DEFAULT NULL AFTER country_code",
            ],
            'visitor_ips' => [
                'country_code' => "ALTER TABLE visitor_ips ADD COLUMN country_code VARCHAR(10) NULL DEFAULT NULL AFTER is_bot, ADD KEY idx_vi_country (country_code)",
                'country_name' => "ALTER TABLE visitor_ips ADD COLUMN country_name VARCHAR(100) NULL DEFAULT NULL AFTER country_code",
            ],
        ];
        foreach ($geoColumns as $table => $columns) {
            foreach ($columns as $column => $alterSql) {
                try {
                    $chk = $conn->query("SHOW COLUMNS FROM `$table` LIKE " . $conn->quote($column));
                    if ($chk && $chk->fetch()) {
                        continue;
                    }
                    $conn->exec($alterSql);
                } catch (Throwable $e) {
                    // Ignore migration errors (e.g. concurrent alter)
                }
            }
        }
    }
}

if (! function_exists('visitor_h')) {
    function visitor_h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (! function_exists('visitor_client_ip')) {
    function visitor_client_ip(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

        if (stripos($ip, '::ffff:') === 0) {
            $v4 = substr($ip, 7);
            if (filter_var($v4, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                $ip = $v4;
            }
        }

        if (strpos($ip, ',') !== false) {
            $parts = explode(',', $ip);
            $ip    = trim((string) $parts[0]);
        }

        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }
}

if (! function_exists('visitor_parse_user_agent')) {
    function visitor_parse_user_agent(?string $ua): array
    {
        $ua = trim((string) $ua);

        $botPattern = '/bot|crawl|spider|slurp|bingpreview|facebookexternalhit|mediapartners|adsbot|googlebot|bingbot|yandex|baiduspider|duckduckbot|semrush|ahrefs|mj12|dotbot|petalbot|applebot|gptbot|claudebot|ccbot|headlesschrome|phantomjs|curl\/|wget\/|python-requests|go-http-client|libwww-perl|postmanruntime|insomnia|uptime|pingdom|statuscake|monitor|scrapy|httpclient|okhttp|axios|node-fetch/i';
        $isBot      = preg_match($botPattern, $ua) ? 1 : 0;

        // Browser
        if ($ua === '') {
            $browser = 'Unknown';
        } elseif (preg_match('/Edg(?:e|A|iOS)?\//i', $ua)) {
            $browser = 'Microsoft Edge';
        } elseif (preg_match('/OPR\/|Opera/i', $ua)) {
            $browser = 'Opera';
        } elseif (preg_match('/Chrome\//i', $ua)) {
            $browser = 'Chrome';
        } elseif (preg_match('/Firefox\//i', $ua)) {
            $browser = 'Firefox';
        } elseif (preg_match('/Safari\//i', $ua)) {
            $browser = 'Safari';
        } elseif (preg_match('/MSIE |Trident\//i', $ua)) {
            $browser = 'Internet Explorer';
        } elseif (preg_match('/curl\//i', $ua)) {
            $browser = 'cURL';
        } elseif (preg_match('/PostmanRuntime/i', $ua)) {
            $browser = 'Postman';
        } else {
            $browser = 'Unknown';
        }

        // Operating system
        if ($ua === '') {
            $os = 'Unknown';
        } elseif (preg_match('/Windows NT/i', $ua)) {
            $os = 'Windows';
        } elseif (preg_match('/Android/i', $ua)) {
            $os = 'Android';
        } elseif (preg_match('/iPhone|iPad|iPod/i', $ua)) {
            $os = 'iOS';
        } elseif (preg_match('/Mac OS X|Macintosh/i', $ua)) {
            $os = 'macOS';
        } elseif (preg_match('/CrOS/i', $ua)) {
            $os = 'ChromeOS';
        } elseif (preg_match('/Linux/i', $ua)) {
            $os = 'Linux';
        } else {
            $os = 'Unknown';
        }

        // Device type
        if ($isBot === 1) {
            $device = 'Bot';
        } elseif (preg_match('/iPad|Tablet|PlayBook|Silk|Nexus (?:7|9|10)/i', $ua)) {
            $device = 'Tablet';
        } elseif (preg_match('/Mobile|iPhone|iPod|Android.*Mobile|Windows Phone|BlackBerry|Opera Mini/i', $ua)) {
            $device = 'Mobile';
        } else {
            $device = 'Desktop';
        }

        return [
            'browser'     => $browser,
            'os'          => $os,
            'device_type' => $device,
            'is_bot'      => $isBot,
        ];
    }
}

if (! function_exists('visitor_request_path')) {
    function visitor_request_path(): string
    {
        $uri  = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = (string) (parse_url($uri, PHP_URL_PATH) ?? '/');

        $basePath = '';
        if (function_exists('base_url')) {
            try {
                $basePath = (string) (parse_url(base_url(), PHP_URL_PATH) ?? '');
            } catch (Throwable $e) {
                $basePath = '';
            }
        }
        $basePath = rtrim($basePath, '/');

        if ($basePath !== '' && ($path === $basePath || str_starts_with($path, $basePath . '/'))) {
            $path = substr($path, strlen($basePath));
        }

        if ($path === '' || $path === false) {
            $path = '/';
        }

        return '/' . ltrim($path, '/');
    }
}

if (! function_exists('visitor_request_relative_url')) {
    function visitor_request_relative_url(): string
    {
        $path = visitor_request_path();
        $qs   = (string) ($_SERVER['QUERY_STRING'] ?? '');

        return $qs !== '' ? $path . '?' . $qs : $path;
    }
}

if (! function_exists('visitor_current_url')) {
    function visitor_current_url(): string
    {
        $https  = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') == 443)
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $host   = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $uri    = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $scheme = $https ? 'https' : 'http';

        return $scheme . '://' . $host . $uri;
    }
}

if (! function_exists('visitor_is_excluded_path')) {
    function visitor_is_excluded_path(string $path): bool
    {
        $p = strtolower('/' . ltrim($path, '/'));

        $excluded = [
            '/admin',
            '/backend/api',
            '/api',
            '/pages/payment_webhook',
            '/pages/payment_webhook.php',
            '/pages/payment_return',
            '/pages/payment_return.php',
        ];

        foreach ($excluded as $prefix) {
            if ($p === $prefix || str_starts_with($p, $prefix . '/')) {
                return true;
            }
        }

        if (preg_match('/\.(?:css|js|mjs|png|jpe?g|gif|svg|ico|webp|avif|woff2?|ttf|eot|map|txt|xml|json|pdf)$/i', $p)) {
            return true;
        }

        return false;
    }
}

if (! function_exists('visitor_is_banned')) {
    function visitor_is_banned(string $ip, ?PDO $conn = null): ?array
    {
        $conn = $conn ?: visitor_tracking_pdo();

        $stmt = $conn->prepare("SELECT * FROM banned_ips WHERE ip_address = ? AND is_active = 1 AND (expires_at IS NULL OR expires_at > NOW()) LIMIT 1");
        $stmt->execute([$ip]);
        $row = $stmt->fetch();

        return $row ?: null;
    }
}

if (! function_exists('visitor_is_public_ip')) {
    function visitor_is_public_ip(string $ip): bool
    {
        $ip = trim($ip);
        if (stripos($ip, '::ffff:') === 0) {
            $ip = substr($ip, 7);
        }
        if ($ip === '' || $ip === '0.0.0.0') {
            return false;
        }

        return (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }
}

if (! function_exists('visitor_country_name_from_code')) {
    function visitor_country_name_from_code(?string $code): string
    {
        $code = strtoupper(trim((string) $code));
        if ($code === '') {
            return 'Unknown';
        }
        if ($code === 'LOCAL') {
            return 'Local / Private Network';
        }

        static $map = [
            'AD' => 'Andorra', 'AE' => 'United Arab Emirates', 'AF' => 'Afghanistan', 'AG' => 'Antigua and Barbuda',
            'AI' => 'Anguilla', 'AL' => 'Albania', 'AM' => 'Armenia', 'AO' => 'Angola', 'AQ' => 'Antarctica',
            'AR' => 'Argentina', 'AS' => 'American Samoa', 'AT' => 'Austria', 'AU' => 'Australia', 'AW' => 'Aruba',
            'AX' => 'Aland Islands', 'AZ' => 'Azerbaijan', 'BA' => 'Bosnia and Herzegovina', 'BB' => 'Barbados',
            'BD' => 'Bangladesh', 'BE' => 'Belgium', 'BF' => 'Burkina Faso', 'BG' => 'Bulgaria', 'BH' => 'Bahrain',
            'BI' => 'Burundi', 'BJ' => 'Benin', 'BL' => 'Saint Barthelemy', 'BM' => 'Bermuda', 'BN' => 'Brunei',
            'BO' => 'Bolivia', 'BQ' => 'Caribbean Netherlands', 'BR' => 'Brazil', 'BS' => 'Bahamas', 'BT' => 'Bhutan',
            'BV' => 'Bouvet Island', 'BW' => 'Botswana', 'BY' => 'Belarus', 'BZ' => 'Belize', 'CA' => 'Canada',
            'CC' => 'Cocos (Keeling) Islands', 'CD' => 'DR Congo', 'CF' => 'Central African Republic', 'CG' => 'Congo',
            'CH' => 'Switzerland', 'CI' => 'Ivory Coast', 'CK' => 'Cook Islands', 'CL' => 'Chile', 'CM' => 'Cameroon',
            'CN' => 'China', 'CO' => 'Colombia', 'CR' => 'Costa Rica', 'CU' => 'Cuba', 'CV' => 'Cape Verde',
            'CW' => 'Curacao', 'CX' => 'Christmas Island', 'CY' => 'Cyprus', 'CZ' => 'Czechia', 'DE' => 'Germany',
            'DJ' => 'Djibouti', 'DK' => 'Denmark', 'DM' => 'Dominica', 'DO' => 'Dominican Republic', 'DZ' => 'Algeria',
            'EC' => 'Ecuador', 'EE' => 'Estonia', 'EG' => 'Egypt', 'EH' => 'Western Sahara', 'ER' => 'Eritrea',
            'ES' => 'Spain', 'ET' => 'Ethiopia', 'FI' => 'Finland', 'FJ' => 'Fiji', 'FK' => 'Falkland Islands',
            'FM' => 'Micronesia', 'FO' => 'Faroe Islands', 'FR' => 'France', 'GA' => 'Gabon', 'GB' => 'United Kingdom',
            'GD' => 'Grenada', 'GE' => 'Georgia', 'GF' => 'French Guiana', 'GG' => 'Guernsey', 'GH' => 'Ghana',
            'GI' => 'Gibraltar', 'GL' => 'Greenland', 'GM' => 'Gambia', 'GN' => 'Guinea', 'GP' => 'Guadeloupe',
            'GQ' => 'Equatorial Guinea', 'GR' => 'Greece', 'GS' => 'South Georgia', 'GT' => 'Guatemala', 'GU' => 'Guam',
            'GW' => 'Guinea-Bissau', 'GY' => 'Guyana', 'HK' => 'Hong Kong', 'HM' => 'Heard Island', 'HN' => 'Honduras',
            'HR' => 'Croatia', 'HT' => 'Haiti', 'HU' => 'Hungary', 'ID' => 'Indonesia', 'IE' => 'Ireland',
            'IL' => 'Israel', 'IM' => 'Isle of Man', 'IN' => 'India', 'IO' => 'British Indian Ocean Territory',
            'IQ' => 'Iraq', 'IR' => 'Iran', 'IS' => 'Iceland', 'IT' => 'Italy', 'JE' => 'Jersey', 'JM' => 'Jamaica',
            'JO' => 'Jordan', 'JP' => 'Japan', 'KE' => 'Kenya', 'KG' => 'Kyrgyzstan', 'KH' => 'Cambodia', 'KI' => 'Kiribati',
            'KM' => 'Comoros', 'KN' => 'Saint Kitts and Nevis', 'KP' => 'North Korea', 'KR' => 'South Korea',
            'KW' => 'Kuwait', 'KY' => 'Cayman Islands', 'KZ' => 'Kazakhstan', 'LA' => 'Laos', 'LB' => 'Lebanon',
            'LC' => 'Saint Lucia', 'LI' => 'Liechtenstein', 'LK' => 'Sri Lanka', 'LR' => 'Liberia', 'LS' => 'Lesotho',
            'LT' => 'Lithuania', 'LU' => 'Luxembourg', 'LV' => 'Latvia', 'LY' => 'Libya', 'MA' => 'Morocco',
            'MC' => 'Monaco', 'MD' => 'Moldova', 'ME' => 'Montenegro', 'MF' => 'Saint Martin', 'MG' => 'Madagascar',
            'MH' => 'Marshall Islands', 'MK' => 'North Macedonia', 'ML' => 'Mali', 'MM' => 'Myanmar', 'MN' => 'Mongolia',
            'MO' => 'Macao', 'MP' => 'Northern Mariana Islands', 'MQ' => 'Martinique', 'MR' => 'Mauritania',
            'MS' => 'Montserrat', 'MT' => 'Malta', 'MU' => 'Mauritius', 'MV' => 'Maldives', 'MW' => 'Malawi',
            'MX' => 'Mexico', 'MY' => 'Malaysia', 'MZ' => 'Mozambique', 'NA' => 'Namibia', 'NC' => 'New Caledonia',
            'NE' => 'Niger', 'NF' => 'Norfolk Island', 'NG' => 'Nigeria', 'NI' => 'Nicaragua', 'NL' => 'Netherlands',
            'NO' => 'Norway', 'NP' => 'Nepal', 'NR' => 'Nauru', 'NU' => 'Niue', 'NZ' => 'New Zealand', 'OM' => 'Oman',
            'PA' => 'Panama', 'PE' => 'Peru', 'PF' => 'French Polynesia', 'PG' => 'Papua New Guinea', 'PH' => 'Philippines',
            'PK' => 'Pakistan', 'PL' => 'Poland', 'PM' => 'Saint Pierre and Miquelon', 'PN' => 'Pitcairn Islands',
            'PR' => 'Puerto Rico', 'PS' => 'Palestine', 'PT' => 'Portugal', 'PW' => 'Palau', 'PY' => 'Paraguay',
            'QA' => 'Qatar', 'RE' => 'Reunion', 'RO' => 'Romania', 'RS' => 'Serbia', 'RU' => 'Russia', 'RW' => 'Rwanda',
            'SA' => 'Saudi Arabia', 'SB' => 'Solomon Islands', 'SC' => 'Seychelles', 'SD' => 'Sudan', 'SE' => 'Sweden',
            'SG' => 'Singapore', 'SH' => 'Saint Helena', 'SI' => 'Slovenia', 'SJ' => 'Svalbard and Jan Mayen',
            'SK' => 'Slovakia', 'SL' => 'Sierra Leone', 'SM' => 'San Marino', 'SN' => 'Senegal', 'SO' => 'Somalia',
            'SR' => 'Suriname', 'SS' => 'South Sudan', 'ST' => 'Sao Tome and Principe', 'SV' => 'El Salvador',
            'SX' => 'Sint Maarten', 'SY' => 'Syria', 'SZ' => 'Eswatini', 'TC' => 'Turks and Caicos Islands', 'TD' => 'Chad',
            'TF' => 'French Southern Territories', 'TG' => 'Togo', 'TH' => 'Thailand', 'TJ' => 'Tajikistan', 'TK' => 'Tokelau',
            'TL' => 'Timor-Leste', 'TM' => 'Turkmenistan', 'TN' => 'Tunisia', 'TO' => 'Tonga', 'TR' => 'Turkey',
            'TT' => 'Trinidad and Tobago', 'TV' => 'Tuvalu', 'TW' => 'Taiwan', 'TZ' => 'Tanzania', 'UA' => 'Ukraine',
            'UG' => 'Uganda', 'UM' => 'U.S. Minor Outlying Islands', 'US' => 'United States', 'UY' => 'Uruguay',
            'UZ' => 'Uzbekistan', 'VA' => 'Vatican City', 'VC' => 'Saint Vincent and the Grenadines', 'VE' => 'Venezuela',
            'VG' => 'British Virgin Islands', 'VI' => 'U.S. Virgin Islands', 'VN' => 'Vietnam', 'VU' => 'Vanuatu',
            'WF' => 'Wallis and Futuna', 'WS' => 'Samoa', 'YE' => 'Yemen', 'YT' => 'Mayotte', 'ZA' => 'South Africa',
            'ZM' => 'Zambia', 'ZW' => 'Zimbabwe',
        ];

        return $map[$code] ?? $code;
    }
}

if (! function_exists('visitor_flag_emoji')) {
    function visitor_flag_emoji(?string $code): string
    {
        $code = strtoupper(trim((string) $code));
        if ($code === 'LOCAL') {
            return '🏠';
        }
        if (strlen($code) !== 2 || ! ctype_alpha($code)) {
            return '🌐';
        }
        if (function_exists('mb_chr')) {
            return mb_chr(0x1F1E6 + ord($code[0]) - 65) . mb_chr(0x1F1E6 + ord($code[1]) - 65);
        }

        return $code;
    }
}

if (! function_exists('visitor_geo_http_get')) {
    function visitor_geo_http_get(string $url): ?string
    {
        try {
            if (function_exists('curl_init')) {
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => 2,
                    CURLOPT_CONNECTTIMEOUT => 2,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_USERAGENT      => 'NURLAB-VisitorTracker/1.0',
                ]);
                $res  = curl_exec($ch);
                $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if (is_string($res) && $res !== '' && $http >= 200 && $http < 300) {
                    return $res;
                }

                return null;
            }

            $ctx = stream_context_create([
                'http'  => ['timeout' => 2, 'ignore_errors' => true, 'header' => "User-Agent: NURLAB-VisitorTracker/1.0\r\n"],
                'https' => ['timeout' => 2, 'ignore_errors' => true, 'header' => "User-Agent: NURLAB-VisitorTracker/1.0\r\n"],
            ]);
            $res = @file_get_contents($url, false, $ctx);

            return is_string($res) && $res !== '' ? $res : null;
        } catch (Throwable $e) {
            return null;
        }
    }
}

if (! function_exists('visitor_lookup_country')) {
    function visitor_lookup_country(string $ip, ?PDO $conn = null): array
    {
        $ip = trim($ip);
        if (stripos($ip, '::ffff:') === 0) {
            $ip = substr($ip, 7);
        }

        if (! visitor_is_public_ip($ip)) {
            return ['code' => 'LOCAL', 'name' => 'Local / Private Network'];
        }

        // Cloudflare country header (fast, no external request)
        $cf = strtoupper(trim((string) ($_SERVER['HTTP_CF_IPCOUNTRY'] ?? '')));
        if (preg_match('/^[A-Z]{2}$/', $cf) && ! in_array($cf, ['XX', 'T1'], true)) {
            return ['code' => $cf, 'name' => visitor_country_name_from_code($cf)];
        }

        $conn = $conn ?: visitor_tracking_pdo();

        try {
            $st = $conn->prepare("SELECT country_code, country_name, looked_up_at FROM visitor_ip_geo WHERE ip_address = ? LIMIT 1");
            $st->execute([$ip]);
            $cached = $st->fetch();
            if ($cached) {
                $code = (string) $cached['country_code'];
                $name = (string) $cached['country_name'];
                $age  = time() - (int) strtotime((string) $cached['looked_up_at']);
                if ($code !== 'UNKNOWN' || $age < 86400) {
                    return ['code' => $code, 'name' => $name];
                }
            }
        } catch (Throwable $e) {
            // Cache table may not exist yet
        }

        $code = 'UNKNOWN';
        $name = 'Unknown';

        $json = visitor_geo_http_get('http://ip-api.com/json/' . rawurlencode($ip) . '?fields=status,country,countryCode');
        if ($json !== null) {
            $data = json_decode($json, true);
            if (is_array($data) && ($data['status'] ?? '') === 'success' && ! empty($data['countryCode'])) {
                $code = strtoupper((string) $data['countryCode']);
                $name = (string) ($data['country'] ?? visitor_country_name_from_code($code));
            }
        }

        if ($code === 'UNKNOWN') {
            $json = visitor_geo_http_get('https://ipwho.is/' . rawurlencode($ip));
            if ($json !== null) {
                $data = json_decode($json, true);
                if (is_array($data) && ! empty($data['success']) && ! empty($data['country_code'])) {
                    $code = strtoupper((string) $data['country_code']);
                    $name = (string) ($data['country'] ?? visitor_country_name_from_code($code));
                }
            }
        }

        try {
            $ins = $conn->prepare("INSERT INTO visitor_ip_geo (ip_address, country_code, country_name, looked_up_at) VALUES (?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE country_code = VALUES(country_code), country_name = VALUES(country_name), looked_up_at = NOW()");
            $ins->execute([$ip, $code, $name]);
        } catch (Throwable $e) {
            // Ignore cache failures
        }

        return ['code' => $code, 'name' => $name];
    }
}

if (! function_exists('visitor_track_visit')) {
    function visitor_track_visit(array $data = [], ?PDO $conn = null): bool
    {
        $conn = $conn ?: visitor_tracking_pdo();

        $ip = (string) ($data['ip_address'] ?? visitor_client_ip());

        $ua = (string) ($data['user_agent'] ?? ($_SERVER['HTTP_USER_AGENT'] ?? ''));
        if (mb_strlen($ua) > 1000) {
            $ua = mb_substr($ua, 0, 1000);
        }

        $parsed   = visitor_parse_user_agent($ua);
        $browser  = (string) ($data['browser'] ?? $parsed['browser']);
        $os       = (string) ($data['os'] ?? $parsed['os']);
        $device   = (string) ($data['device_type'] ?? $parsed['device_type']);
        $isBot    = isset($data['is_bot']) ? (int) $data['is_bot'] : (int) $parsed['is_bot'];

        $referrer = trim((string) ($data['referrer'] ?? ($_SERVER['HTTP_REFERER'] ?? '')));
        if (mb_strlen($referrer) > 500) {
            $referrer = mb_substr($referrer, 0, 500);
        }
        if ($referrer === '') {
            $referrer = null;
        }

        $pageUrl = (string) ($data['page_url'] ?? visitor_current_url());
        if (mb_strlen($pageUrl) > 500) {
            $pageUrl = mb_substr($pageUrl, 0, 500);
        }

        $requestPath = (string) ($data['request_path'] ?? visitor_request_relative_url());
        if (mb_strlen($requestPath) > 500) {
            $requestPath = mb_substr($requestPath, 0, 500);
        }

        $method = strtoupper((string) ($data['method'] ?? ($_SERVER['REQUEST_METHOD'] ?? 'GET')));
        if (! in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $method = 'GET';
        }

        $sessionKey = $data['session_key'] ?? null;
        if ($sessionKey === null && session_status() === PHP_SESSION_ACTIVE && session_id() !== '') {
            $sessionKey = substr(hash('sha256', session_id()), 0, 64);
        }

        $userId = $data['user_id'] ?? (isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null);
        if ($userId !== null && (int) $userId <= 0) {
            $userId = null;
        }

        $statusCode = (int) ($data['status_code'] ?? 200);

        $geo = $data['country'] ?? null;
        if (! is_array($geo) || empty($geo['code'])) {
            $geo = visitor_lookup_country($ip, $conn);
        }
        $countryCode = (string) ($geo['code'] ?? 'UNKNOWN');
        $countryName = (string) ($geo['name'] ?? 'Unknown');

        $stmt = $conn->prepare("INSERT INTO visitor_logs (ip_address, user_agent, browser, os, device_type, referrer, page_url, request_path, method, session_key, user_id, is_bot, status_code, country_code, country_name, visited_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$ip, $ua, $browser, $os, $device, $referrer, $pageUrl, $requestPath, $method, $sessionKey, $userId, $isBot, $statusCode, $countryCode, $countryName]);

        $stmt2 = $conn->prepare("INSERT INTO visitor_ips (ip_address, total_visits, first_seen, last_seen, last_page, last_referrer, last_user_agent, browser, os, device_type, is_bot, country_code, country_name) VALUES (?, 1, NOW(), NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE total_visits = total_visits + 1, last_seen = NOW(), last_page = VALUES(last_page), last_referrer = VALUES(last_referrer), last_user_agent = VALUES(last_user_agent), browser = VALUES(browser), os = VALUES(os), device_type = VALUES(device_type), is_bot = VALUES(is_bot), country_code = VALUES(country_code), country_name = VALUES(country_name)");
        $stmt2->execute([$ip, $requestPath, $referrer, $ua, $browser, $os, $device, $isBot, $countryCode, $countryName]);

        return true;
    }
}

if (! function_exists('visitor_log_blocked_attempt')) {
    function visitor_log_blocked_attempt(array $ban, string $ip, string $requestPath, ?PDO $conn = null): void
    {
        $conn = $conn ?: visitor_tracking_pdo();

        $pageUrl = visitor_current_url();
        if (mb_strlen($pageUrl) > 500) {
            $pageUrl = mb_substr($pageUrl, 0, 500);
        }
        if (mb_strlen($requestPath) > 500) {
            $requestPath = mb_substr($requestPath, 0, 500);
        }

        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        if (mb_strlen($ua) > 1000) {
            $ua = mb_substr($ua, 0, 1000);
        }
        $parsed = visitor_parse_user_agent($ua);

        $referrer = trim((string) ($_SERVER['HTTP_REFERER'] ?? ''));
        if (mb_strlen($referrer) > 500) {
            $referrer = mb_substr($referrer, 0, 500);
        }
        if ($referrer === '') {
            $referrer = null;
        }

        $sessionKey = session_status() === PHP_SESSION_ACTIVE && session_id() !== ''
            ? substr(hash('sha256', session_id()), 0, 64)
            : null;
        $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
        if ($userId !== null && $userId <= 0) {
            $userId = null;
        }

        $upd = $conn->prepare("UPDATE banned_ips SET blocked_attempts = blocked_attempts + 1, last_blocked_at = NOW(), last_blocked_page = ? WHERE id = ?");
        $upd->execute([$requestPath, (int) $ban['id']]);

        $geo = visitor_lookup_country($ip, $conn);

        $ins = $conn->prepare("INSERT INTO visitor_logs (ip_address, user_agent, browser, os, device_type, referrer, page_url, request_path, method, session_key, user_id, is_bot, status_code, country_code, country_name, visited_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 403, ?, ?, NOW())");
        $ins->execute([
            $ip,
            $ua,
            $parsed['browser'],
            $parsed['os'],
            $parsed['device_type'],
            $referrer,
            $pageUrl,
            $requestPath,
            strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            $sessionKey,
            $userId,
            (int) $parsed['is_bot'],
            (string) ($geo['code'] ?? 'UNKNOWN'),
            (string) ($geo['name'] ?? 'Unknown'),
        ]);
    }
}

if (! function_exists('visitor_send_banned_response')) {
    function visitor_send_banned_response(string $ip, array $ban, $response = null): void
    {
        $siteName = 'NUR LAB';
        $contact  = '';
        try {
            if (function_exists('setting')) {
                $siteName = (string) setting('site_name', 'NUR LAB');
                $contact  = trim((string) setting('site_email', ''));
            }
        } catch (Throwable $e) {
            // ignore
        }

        $h        = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $siteName = $h($siteName);
        $contact  = $h($contact);
        $ipSafe   = $h($ip);

        $contactHtml = $contact !== ''
            ? '<p style="margin:0 0 8px;color:#94a3b8;font-size:14px;">If you believe this is a mistake, contact us at <a href="mailto:' . $contact . '" style="color:#818cf8;">' . $contact . '</a>.</p>'
            : '';

        $html = '<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex,nofollow">
<title>Access Denied - ' . $siteName . '</title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; background: #0b0f19; color: #e2e8f0; font-family: Inter, system-ui, -apple-system, "Segoe UI", sans-serif; padding: 24px; }
    .box { width: 100%; max-width: 520px; background: #111827; border: 1px solid rgba(239, 68, 68, 0.35); border-radius: 16px; padding: 36px 32px; text-align: center; box-shadow: 0 20px 60px rgba(0, 0, 0, 0.45); }
    .icon { width: 64px; height: 64px; margin: 0 auto 20px; border-radius: 50%; display: flex; align-items: center; justify-content: center; background: rgba(239, 68, 68, 0.12); border: 1px solid rgba(239, 68, 68, 0.3); font-size: 28px; }
    h1 { margin: 0 0 12px; font-size: 26px; font-weight: 700; color: #f8fafc; }
    p { margin: 0 0 12px; color: #94a3b8; font-size: 15px; line-height: 1.6; }
    .ip { display: inline-block; margin: 8px 0 18px; padding: 6px 12px; border-radius: 8px; background: #0f172a; border: 1px solid #1e293b; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 13px; color: #fca5a5; }
    .brand { margin-top: 22px; padding-top: 16px; border-top: 1px solid #1e293b; font-size: 12px; text-transform: uppercase; letter-spacing: 1.5px; color: #64748b; }
</style>
</head>
<body>
    <div class="box">
        <div class="icon">&#128683;</div>
        <h1>Access Denied</h1>
        <p>Your IP address has been blocked by the administrator of ' . $siteName . '.</p>
        <div class="ip">' . $ipSafe . '</div>
        ' . $contactHtml . '
        <div class="brand">' . $siteName . '</div>
    </div>
</body>
</html>';

        if (is_object($response) && method_exists($response, 'setStatusCode')) {
            $response->setStatusCode(403);
            if (method_exists($response, 'setHeader')) {
                $response->setHeader('Content-Type', 'text/html; charset=UTF-8');
                $response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            }
            if (method_exists($response, 'setBody')) {
                $response->setBody($html);
            }
            if (method_exists($response, 'send')) {
                $response->send();
            }
        } else {
            http_response_code(403);
            header('Content-Type: text/html; charset=UTF-8');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            echo $html;
        }
    }
}

if (! function_exists('visitor_handle_request')) {
    function visitor_handle_request($response = null): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }

        $path = visitor_request_path();
        if (visitor_is_excluded_path($path)) {
            return;
        }

        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (! in_array($method, ['GET', 'POST'], true)) {
            return;
        }

        $ip = visitor_client_ip();

        try {
            $conn = visitor_tracking_pdo();

            try {
                $ban = visitor_is_banned($ip, $conn);
            } catch (Throwable $e) {
                visitor_ensure_tables($conn);
                $ban = visitor_is_banned($ip, $conn);
            }

            if ($ban) {
                try {
                    visitor_log_blocked_attempt($ban, $ip, visitor_request_relative_url(), $conn);
                } catch (Throwable $e) {
                    // ignore blocked-attempt logging failures
                }
                visitor_send_banned_response($ip, $ban, $response);
                exit;
            }

            $visitData = [
                'ip_address'   => $ip,
                'request_path' => visitor_request_relative_url(),
                'method'       => $method,
            ];

            try {
                visitor_track_visit($visitData, $conn);
            } catch (Throwable $e) {
                visitor_ensure_tables($conn);
                visitor_track_visit($visitData, $conn);
            }
        } catch (Throwable $e) {
            // Never let visitor tracking break frontend rendering.
        }
    }
}

if (! function_exists('visitor_ban_ip')) {
    function visitor_ban_ip(string $ip, string $reason = '', ?string $expiresAt = null, string $bannedBy = 'Admin', ?PDO $conn = null): array
    {
        $conn = $conn ?: visitor_tracking_pdo();

        $ip = trim($ip);
        if (stripos($ip, '::ffff:') === 0) {
            $ip = substr($ip, 7);
        }
        if (! filter_var($ip, FILTER_VALIDATE_IP)) {
            return ['ok' => false, 'error' => 'Please enter a valid IPv4 or IPv6 address.'];
        }

        $reason = trim($reason);
        if (mb_strlen($reason) > 500) {
            $reason = mb_substr($reason, 0, 500);
        }
        if ($reason === '') {
            $reason = null;
        }

        $bannedBy = trim($bannedBy);
        if ($bannedBy === '') {
            $bannedBy = 'Admin';
        }
        if (mb_strlen($bannedBy) > 150) {
            $bannedBy = mb_substr($bannedBy, 0, 150);
        }

        $expiresAt = $expiresAt !== null ? trim($expiresAt) : null;
        if ($expiresAt !== null && $expiresAt !== '') {
            $dt = DateTime::createFromFormat('Y-m-d H:i:s', $expiresAt);
            if (! $dt || $dt->format('Y-m-d H:i:s') !== $expiresAt) {
                return ['ok' => false, 'error' => 'Invalid expiry date/time format.'];
            }
        } else {
            $expiresAt = null;
        }

        $stmt = $conn->prepare("SELECT id FROM banned_ips WHERE ip_address = ? LIMIT 1");
        $stmt->execute([$ip]);
        $existing = $stmt->fetch();

        if ($existing) {
            $upd = $conn->prepare("UPDATE banned_ips SET reason = ?, banned_by = ?, banned_at = NOW(), expires_at = ?, is_active = 1, unbanned_at = NULL, unbanned_by = NULL WHERE id = ?");
            $upd->execute([$reason, $bannedBy, $expiresAt, (int) $existing['id']]);

            return ['ok' => true, 'message' => 'IP address ban updated successfully.'];
        }

        $ins = $conn->prepare("INSERT INTO banned_ips (ip_address, reason, banned_by, banned_at, expires_at, is_active) VALUES (?, ?, ?, NOW(), ?, 1)");
        $ins->execute([$ip, $reason, $bannedBy, $expiresAt]);

        return ['ok' => true, 'message' => 'IP address banned successfully.'];
    }
}

if (! function_exists('visitor_unban_ip')) {
    function visitor_unban_ip(string $ip, string $by = 'Admin', ?PDO $conn = null): array
    {
        $conn = $conn ?: visitor_tracking_pdo();

        $ip = trim($ip);
        if (stripos($ip, '::ffff:') === 0) {
            $ip = substr($ip, 7);
        }
        if (! filter_var($ip, FILTER_VALIDATE_IP)) {
            return ['ok' => false, 'error' => 'Invalid IP address.'];
        }

        $by = trim($by);
        if ($by === '') {
            $by = 'Admin';
        }
        if (mb_strlen($by) > 150) {
            $by = mb_substr($by, 0, 150);
        }

        $stmt = $conn->prepare("SELECT id, is_active FROM banned_ips WHERE ip_address = ? LIMIT 1");
        $stmt->execute([$ip]);
        $row = $stmt->fetch();

        if (! $row) {
            return ['ok' => false, 'error' => 'No ban record found for this IP address.'];
        }
        if ((int) $row['is_active'] !== 1) {
            return ['ok' => false, 'error' => 'This IP address is not currently banned.'];
        }

        $upd = $conn->prepare("UPDATE banned_ips SET is_active = 0, unbanned_at = NOW(), unbanned_by = ? WHERE id = ?");
        $upd->execute([$by, (int) $row['id']]);

        return ['ok' => true, 'message' => 'IP address unbanned successfully.'];
    }
}

if (! function_exists('visitor_delete_ban')) {
    function visitor_delete_ban(int $id, ?PDO $conn = null): array
    {
        $conn = $conn ?: visitor_tracking_pdo();

        if ($id <= 0) {
            return ['ok' => false, 'error' => 'Invalid ban record.'];
        }

        $stmt = $conn->prepare("DELETE FROM banned_ips WHERE id = ?");
        $stmt->execute([$id]);

        if ($stmt->rowCount() > 0) {
            return ['ok' => true, 'message' => 'Ban record deleted successfully.'];
        }

        return ['ok' => false, 'error' => 'Ban record not found.'];
    }
}

if (! function_exists('visitor_compute_expiry')) {
    function visitor_compute_expiry(string $duration, string $custom = '', ?PDO $conn = null): array
    {
        $conn     = $conn ?: visitor_tracking_pdo();
        $duration = strtolower(trim($duration));

        if ($duration === '' || $duration === 'permanent') {
            return ['ok' => true, 'expires_at' => null];
        }

        $intervals = [
            '1h'  => '1 HOUR',
            '1d'  => '1 DAY',
            '7d'  => '7 DAY',
            '30d' => '30 DAY',
        ];

        if (isset($intervals[$duration])) {
            $val = $conn->query("SELECT DATE_ADD(NOW(), INTERVAL " . $intervals[$duration] . ")")->fetchColumn();

            return ['ok' => true, 'expires_at' => (string) $val];
        }

        if ($duration === 'custom') {
            $custom = trim($custom);
            if ($custom === '') {
                return ['ok' => false, 'error' => 'Please provide a custom expiry date and time.'];
            }

            $formats = ['Y-m-d\TH:i', 'Y-m-d H:i:s', 'Y-m-d H:i'];
            $dt      = null;
            foreach ($formats as $fmt) {
                $d = DateTime::createFromFormat($fmt, $custom);
                if ($d && $d->format($fmt) === $custom) {
                    $dt = $d;
                    break;
                }
            }

            if (! $dt) {
                return ['ok' => false, 'error' => 'Invalid custom expiry date/time.'];
            }

            $expires = $dt->format('Y-m-d H:i:s');
            $now     = (string) $conn->query("SELECT NOW()")->fetchColumn();
            if ($expires <= $now) {
                return ['ok' => false, 'error' => 'Expiry time must be in the future.'];
            }

            return ['ok' => true, 'expires_at' => $expires];
        }

        return ['ok' => false, 'error' => 'Invalid ban duration.'];
    }
}

if (! function_exists('visitor_fmt_dt')) {
    function visitor_fmt_dt(?string $dt): string
    {
        $dt = trim((string) $dt);
        if ($dt === '' || $dt === '0000-00-00 00:00:00') {
            return '—';
        }
        $ts = strtotime($dt);
        if ($ts === false) {
            return $dt;
        }

        return date('M d, Y h:i A', $ts);
    }
}

if (! function_exists('visitor_fmt_date')) {
    function visitor_fmt_date(?string $dt): string
    {
        $dt = trim((string) $dt);
        if ($dt === '' || $dt === '0000-00-00 00:00:00') {
            return '—';
        }
        $ts = strtotime($dt);
        if ($ts === false) {
            return $dt;
        }

        return date('M d, Y', $ts);
    }
}

if (! function_exists('visitor_flash_set')) {
    function visitor_flash_set(string $type, string $text): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            try {
                session();
            } catch (Throwable $e) {
                // ignore
            }
        }
        $_SESSION['visitor_flash'] = ['type' => $type, 'text' => $text];
    }
}

if (! function_exists('visitor_flash_get')) {
    function visitor_flash_get(): ?array
    {
        if (isset($_SESSION['visitor_flash'])) {
            $flash = $_SESSION['visitor_flash'];
            unset($_SESSION['visitor_flash']);

            return is_array($flash) ? $flash : null;
        }

        return null;
    }
}
