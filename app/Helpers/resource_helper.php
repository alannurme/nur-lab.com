<?php

/**
 * Resource Management helpers (CodeCanyon-style digital resources + licensing).
 */

if (! function_exists('resource_ensure_schema')) {
    function resource_ensure_schema(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        if (function_exists('site_schema_checked') && site_schema_checked('resources_v3')) {
            return;
        }

        try {
            $db = db_connect();

            $db->query(
                'CREATE TABLE IF NOT EXISTS resources ('
                . 'id INT UNSIGNED NOT NULL AUTO_INCREMENT, '
                . 'title VARCHAR(200) NOT NULL, '
                . 'slug VARCHAR(220) NOT NULL, '
                . 'category VARCHAR(120) NOT NULL DEFAULT \'General\', '
                . 'short_description VARCHAR(500) NULL, '
                . 'description LONGTEXT NULL, '
                . 'image VARCHAR(500) NULL, '
                . 'gallery TEXT NULL, '
                . 'price DECIMAL(10,2) NOT NULL DEFAULT 0.00, '
                . 'license_enabled TINYINT(1) NOT NULL DEFAULT 1, '
                . 'license_days INT NOT NULL DEFAULT 365, '
                . 'max_activations INT NOT NULL DEFAULT 1, '
                . 'demo_url VARCHAR(500) NULL, '
                . 'resource_url VARCHAR(1000) NULL, '
                . 'version VARCHAR(40) NOT NULL DEFAULT \'1.0.0\', '
                . 'tags VARCHAR(500) NULL, '
                . 'features TEXT NULL, '
                . 'meta_title VARCHAR(255) NULL, '
                . 'meta_description VARCHAR(500) NULL, '
                . 'meta_keywords VARCHAR(500) NULL, '
                . 'meta_robots VARCHAR(100) NULL, '
                . 'og_image VARCHAR(500) NULL, '
                . 'status ENUM(\'active\',\'inactive\') NOT NULL DEFAULT \'active\', '
                . 'display_order INT NOT NULL DEFAULT 0, '
                . 'created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, '
                . 'updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, '
                . 'PRIMARY KEY (id), '
                . 'UNIQUE KEY uniq_resource_slug (slug), '
                . 'KEY idx_resource_status (status), '
                . 'KEY idx_resource_category (category)'
                . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );

            try {
                $hasResourceUrl = $db->query("SHOW COLUMNS FROM resources LIKE 'resource_url'")->getResultArray();
                if ($hasResourceUrl === []) {
                    $db->query('ALTER TABLE resources ADD COLUMN resource_url VARCHAR(1000) NULL AFTER demo_url');
                }
                foreach ([
                    'meta_title'       => 'VARCHAR(255) NULL AFTER features',
                    'meta_description' => 'VARCHAR(500) NULL AFTER meta_title',
                    'meta_keywords'    => 'VARCHAR(500) NULL AFTER meta_description',
                    'meta_robots'      => 'VARCHAR(100) NULL AFTER meta_keywords',
                    'og_image'         => 'VARCHAR(500) NULL AFTER meta_robots',
                    'github_repo'      => 'VARCHAR(255) NULL AFTER resource_url',
                    'github_ref'       => 'VARCHAR(100) NULL AFTER github_repo',
                    'github_token'     => 'VARCHAR(255) NULL AFTER github_ref',
                ] as $seoCol => $seoDef) {
                    $hasCol = $db->query("SHOW COLUMNS FROM resources LIKE '" . $seoCol . "'")->getResultArray();
                    if ($hasCol === []) {
                        $db->query("ALTER TABLE resources ADD COLUMN {$seoCol} {$seoDef}");
                    }
                }
            } catch (\Throwable $e) {
                log_message('error', 'Resource schema migration failed: ' . $e->getMessage());
            }

            $db->query(
                'CREATE TABLE IF NOT EXISTS resource_categories ('
                . 'id INT UNSIGNED NOT NULL AUTO_INCREMENT, '
                . 'name VARCHAR(120) NOT NULL, '
                . 'slug VARCHAR(140) NOT NULL, '
                . 'icon VARCHAR(80) NULL DEFAULT \'fas fa-folder\', '
                . 'display_order INT NOT NULL DEFAULT 0, '
                . 'is_active TINYINT(1) NOT NULL DEFAULT 1, '
                . 'created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, '
                . 'PRIMARY KEY (id), '
                . 'UNIQUE KEY uniq_resource_cat_slug (slug)'
                . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );

            $db->query(
                'CREATE TABLE IF NOT EXISTS resource_orders ('
                . 'id INT UNSIGNED NOT NULL AUTO_INCREMENT, '
                . 'user_id INT NULL, '
                . 'resource_id INT UNSIGNED NOT NULL, '
                . 'resource_name VARCHAR(200) NOT NULL, '
                . 'price DECIMAL(10,2) NOT NULL DEFAULT 0.00, '
                . 'license_enabled TINYINT(1) NOT NULL DEFAULT 0, '
                . 'customer_name VARCHAR(180) NULL, '
                . 'customer_email VARCHAR(200) NULL, '
                . 'customer_phone VARCHAR(50) NULL, '
                . 'order_details TEXT NULL, '
                . 'payment_method VARCHAR(50) NOT NULL DEFAULT \'PipraPay\', '
                . 'payment_status VARCHAR(30) NOT NULL DEFAULT \'pending\', '
                . 'order_status VARCHAR(30) NOT NULL DEFAULT \'pending\', '
                . 'transaction_id VARCHAR(120) NULL, '
                . 'created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, '
                . 'updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, '
                . 'PRIMARY KEY (id), '
                . 'KEY idx_ro_user_id (user_id), '
                . 'KEY idx_ro_resource_id (resource_id), '
                . 'KEY idx_ro_transaction_id (transaction_id)'
                . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );

            $db->query(
                'CREATE TABLE IF NOT EXISTS resource_licenses ('
                . 'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, '
                . 'resource_id INT UNSIGNED NOT NULL, '
                . 'order_id INT UNSIGNED NULL, '
                . 'user_id INT NULL, '
                . 'license_key VARCHAR(120) NOT NULL, '
                . 'client_name VARCHAR(180) NULL, '
                . 'client_email VARCHAR(200) NULL, '
                . 'status ENUM(\'active\',\'suspended\',\'revoked\',\'expired\') NOT NULL DEFAULT \'active\', '
                . 'allowed_domain VARCHAR(500) NULL, '
                . 'max_activations INT NOT NULL DEFAULT 1, '
                . 'active_domains_json TEXT NULL, '
                . 'expires_at DATETIME NULL, '
                . 'last_verified_at DATETIME NULL, '
                . 'verification_count INT UNSIGNED NOT NULL DEFAULT 0, '
                . 'notes TEXT NULL, '
                . 'created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, '
                . 'updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, '
                . 'PRIMARY KEY (id), '
                . 'UNIQUE KEY uniq_resource_license_key (license_key), '
                . 'KEY idx_rl_resource (resource_id), '
                . 'KEY idx_rl_order (order_id), '
                . 'KEY idx_rl_user (user_id), '
                . 'KEY idx_rl_status (status)'
                . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );

            $db->query(
                'CREATE TABLE IF NOT EXISTS resource_license_logs ('
                . 'id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, '
                . 'license_id BIGINT UNSIGNED NULL, '
                . 'resource_id INT UNSIGNED NULL, '
                . 'license_key VARCHAR(120) NULL, '
                . 'action VARCHAR(30) NOT NULL DEFAULT \'verify\', '
                . 'domain VARCHAR(255) NULL, '
                . 'ip_address VARCHAR(45) NULL, '
                . 'user_agent VARCHAR(500) NULL, '
                . 'result VARCHAR(40) NOT NULL, '
                . 'message VARCHAR(500) NULL, '
                . 'created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, '
                . 'PRIMARY KEY (id), '
                . 'KEY idx_rll_license (license_id), '
                . 'KEY idx_rll_resource (resource_id), '
                . 'KEY idx_rll_created (created_at)'
                . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );

            if (function_exists('site_schema_mark_checked')) {
                site_schema_mark_checked('resources_v3');
            }
        } catch (\Throwable $e) {
            log_message('error', 'Resource schema check failed: ' . $e->getMessage());
        }
    }
}

if (! function_exists('resource_slugify')) {
    function resource_slugify(string $text, int $excludeId = 0): string
    {
        $slug = strtolower(trim($text));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = trim((string) $slug, '-');
        if ($slug === '') {
            $slug = 'resource';
        }
        $slug = substr($slug, 0, 180);

        try {
            $db     = db_connect();
            $base   = $slug;
            $suffix = 2;
            while (true) {
                $builder = $db->table('resources')->where('slug', $slug);
                if ($excludeId > 0) {
                    $builder->where('id !=', $excludeId);
                }
                if (! $builder->get()->getRowArray()) {
                    break;
                }
                $slug = $base . '-' . $suffix;
                $suffix++;
            }
        } catch (\Throwable $e) {
            // ignore
        }

        return $slug;
    }
}

if (! function_exists('resource_generate_license_key')) {
    function resource_generate_license_key(string $prefix = 'RLAB'): string
    {
        resource_ensure_schema();
        $prefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $prefix) ?: 'RLAB');
        $prefix = substr($prefix, 0, 8);

        $db = db_connect();
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $groups = [];
            for ($i = 0; $i < 4; $i++) {
                $groups[] = strtoupper(bin2hex(random_bytes(2)));
            }
            $key = $prefix . '-' . implode('-', $groups);
            if (! $db->table('resource_licenses')->where('license_key', $key)->get()->getRowArray()) {
                return $key;
            }
        }

        return $prefix . '-' . strtoupper(bin2hex(random_bytes(8)));
    }
}

if (! function_exists('resource_normalize_domain')) {
    function resource_normalize_domain(?string $domain): string
    {
        $domain = strtolower(trim((string) $domain));
        if ($domain === '') {
            return '';
        }
        if (str_contains($domain, '://')) {
            $parts  = parse_url($domain);
            $domain = (string) ($parts['host'] ?? '');
        } else {
            $domain = preg_replace('#/.*$#', '', $domain) ?? $domain;
            $domain = preg_replace('/:\d+$/', '', $domain) ?? $domain;
        }
        $domain = trim($domain, " \t\n\r\0\x0B./");
        if (str_starts_with($domain, 'www.')) {
            $domain = substr($domain, 4);
        }

        return $domain;
    }
}

if (! function_exists('resource_all')) {
    function resource_all(bool $onlyActive = true, int $limit = 200): array
    {
        resource_ensure_schema();
        try {
            $cacheKey = $onlyActive ? 'resources_active_all' : 'resources_all_all';
            $loader   = static function () use ($onlyActive): array {
                try {
                    $builder = db_connect()->table('resources');
                    if ($onlyActive) {
                        $builder->where('status', 'active');
                    }
                    $builder->orderBy('display_order', 'ASC')->orderBy('id', 'DESC');
                    $builder->limit(500);

                    return $builder->get()->getResultArray();
                } catch (\Throwable $e) {
                    return [];
                }
            };

            $rows = function_exists('site_cache_remember')
                ? site_cache_remember($cacheKey, 300, $loader)
                : $loader();
            $rows = is_array($rows) ? $rows : [];

            if ($limit > 0) {
                return array_slice($rows, 0, $limit);
            }

            return $rows;
        } catch (\Throwable $e) {
            return [];
        }
    }
}

if (! function_exists('resource_category_rows')) {
    function resource_category_rows(bool $onlyActive = false): array
    {
        resource_ensure_schema();
        try {
            $builder = db_connect()->table('resource_categories');
            if ($onlyActive) {
                $builder->where('is_active', 1);
            }
            $rows = $builder->orderBy('display_order', 'ASC')->orderBy('name', 'ASC')->get()->getResultArray();

            return is_array($rows) ? $rows : [];
        } catch (\Throwable $e) {
            return [];
        }
    }
}

if (! function_exists('resource_categories')) {
    function resource_categories(): array
    {
        resource_ensure_schema();
        try {
            $loader = static function (): array {
                $cats = [];
                try {
                    $managed = db_connect()->table('resource_categories')
                        ->select('name')
                        ->where('is_active', 1)
                        ->orderBy('display_order', 'ASC')
                        ->orderBy('name', 'ASC')
                        ->get()
                        ->getResultArray();
                    foreach ($managed as $row) {
                        $cat = trim((string) ($row['name'] ?? ''));
                        if ($cat !== '' && ! in_array($cat, $cats, true)) {
                            $cats[] = $cat;
                        }
                    }
                } catch (\Throwable $e) {
                    // ignore
                }
                try {
                    $rows = db_connect()->table('resources')
                        ->select('category')
                        ->where('status', 'active')
                        ->groupBy('category')
                        ->orderBy('category', 'ASC')
                        ->get()
                        ->getResultArray();
                    foreach ($rows as $row) {
                        $cat = trim((string) ($row['category'] ?? ''));
                        if ($cat !== '' && ! in_array($cat, $cats, true)) {
                            $cats[] = $cat;
                        }
                    }
                } catch (\Throwable $e) {
                    // ignore
                }

                return $cats;
            };

            $cats = function_exists('site_cache_remember')
                ? site_cache_remember('resource_categories', 600, $loader)
                : $loader();

            return is_array($cats) ? $cats : [];
        } catch (\Throwable $e) {
            return [];
        }
    }
}

if (! function_exists('resource_sync_sitemap_xml')) {
    /**
     * Rebuild public/sitemap.xml so all active services, tools, blogs, pages and resources are listed.
     */
    function resource_sync_sitemap_xml(): bool
    {
        try {
            $base = rtrim(site_url('/'), '/');
            $urls = [];
            $add  = static function (string $loc, string $lastmod = '', string $freq = 'weekly', string $prio = '0.8') use (&$urls): void {
                $loc = trim($loc);
                if ($loc === '' || isset($urls[$loc])) {
                    return;
                }
                $d = $lastmod !== '' ? substr($lastmod, 0, 10) : date('Y-m-d');
                if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
                    $d = date('Y-m-d');
                }
                $urls[$loc] = ['loc' => $loc, 'lastmod' => $d, 'changefreq' => $freq, 'priority' => $prio];
            };

            $add($base . '/', date('Y-m-d'), 'daily', '1.0');
            foreach (['services', 'resources', 'saas-service', 'sms-subscription', 'pages/about', 'pages/blogs', 'pages/pricing', 'pages/team', 'pages/tools', 'pages/contact'] as $p) {
                $add($base . '/' . $p, date('Y-m-d'), 'weekly', '0.8');
            }

            $db = db_connect();
            try {
                foreach ($db->table('services')->select('id, slug, updated_at')->where('status', 'active')->get()->getResultArray() as $s) {
                    $add($base . '/service/' . ($s['slug'] ?: $s['id']), (string) ($s['updated_at'] ?? ''), 'weekly', '0.8');
                }
            } catch (\Throwable $e) {
            }
            try {
                foreach ($db->table('resources')->select('id, slug, updated_at')->where('status', 'active')->get()->getResultArray() as $r) {
                    $add($base . '/resource/' . ($r['slug'] ?: $r['id']), (string) ($r['updated_at'] ?? ''), 'weekly', '0.8');
                }
            } catch (\Throwable $e) {
            }
            try {
                foreach ($db->table('tools')->select('id, slug, external_url, updated_at')->where('status', 'active')->get()->getResultArray() as $t) {
                    if (empty($t['external_url'])) {
                        $add($base . '/pages/tool/' . ($t['slug'] ?: $t['id']), (string) ($t['updated_at'] ?? ''), 'weekly', '0.7');
                    }
                }
            } catch (\Throwable $e) {
            }
            try {
                foreach ($db->table('blog_posts')->select('slug, updated_at')->where('status', 'published')->get()->getResultArray() as $b) {
                    if (! empty($b['slug'])) {
                        $add($base . '/pages/blog/' . $b['slug'], (string) ($b['updated_at'] ?? ''), 'monthly', '0.7');
                    }
                }
            } catch (\Throwable $e) {
            }
            try {
                foreach ($db->table('dynamic_pages')->select('slug, updated_at')->where('status', 'Published')->get()->getResultArray() as $dp) {
                    if (! empty($dp['slug'])) {
                        $add($base . '/pages/page/' . $dp['slug'], (string) ($dp['updated_at'] ?? ''), 'monthly', '0.6');
                    }
                }
            } catch (\Throwable $e) {
            }

            $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
            $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
            foreach ($urls as $u) {
                $xml .= "  <url>\n";
                $xml .= '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
                $xml .= '    <lastmod>' . $u['lastmod'] . "</lastmod>\n";
                $xml .= '    <changefreq>' . $u['changefreq'] . "</changefreq>\n";
                $xml .= '    <priority>' . $u['priority'] . "</priority>\n";
                $xml .= "  </url>\n";
            }
            $xml .= "</urlset>\n";

            return @file_put_contents(rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'sitemap.xml', $xml) !== false;
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (! function_exists('resource_find')) {
    function resource_find(int $id): ?array
    {
        resource_ensure_schema();
        if ($id <= 0) {
            return null;
        }
        $row = db_connect()->table('resources')->where('id', $id)->get()->getRowArray();

        return $row ?: null;
    }
}

if (! function_exists('resource_find_by_slug_or_id')) {
    function resource_find_by_slug_or_id(string $slugOrId, bool $onlyActive = true): ?array
    {
        resource_ensure_schema();
        $slugOrId = trim($slugOrId);
        if ($slugOrId === '') {
            return null;
        }

        $db      = db_connect();
        $builder = $db->table('resources');
        if (ctype_digit($slugOrId)) {
            $builder->groupStart()->where('id', (int) $slugOrId)->orWhere('slug', $slugOrId)->groupEnd();
        } else {
            $builder->where('slug', $slugOrId);
        }
        if ($onlyActive) {
            $builder->where('status', 'active');
        }
        $row = $builder->get()->getRowArray();

        return $row ?: null;
    }
}

if (! function_exists('resource_order_license')) {
    function resource_order_license(int $orderId): ?array
    {
        resource_ensure_schema();
        if ($orderId <= 0) {
            return null;
        }
        $row = db_connect()->table('resource_licenses')
            ->where('order_id', $orderId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        return $row ?: null;
    }
}

if (! function_exists('resource_generate_license_for_order')) {
    function resource_generate_license_for_order(array $order, array $resource): ?array
    {
        resource_ensure_schema();

        $orderId = (int) ($order['id'] ?? 0);
        if ($orderId <= 0 || empty($resource['id']) || (int) ($resource['license_enabled'] ?? 0) !== 1) {
            return null;
        }

        $existing = resource_order_license($orderId);
        if ($existing) {
            return $existing;
        }

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');
        $days = (int) ($resource['license_days'] ?? 365);
        $expiresAt = $days > 0 ? date('Y-m-d H:i:s', time() + ($days * 86400)) : null;

        $row = [
            'resource_id'         => (int) $resource['id'],
            'order_id'            => $orderId,
            'user_id'             => ! empty($order['user_id']) ? (int) $order['user_id'] : null,
            'license_key'         => resource_generate_license_key(),
            'client_name'         => trim((string) ($order['customer_name'] ?? '')) ?: null,
            'client_email'        => trim((string) ($order['customer_email'] ?? '')) ?: null,
            'status'              => 'active',
            'allowed_domain'      => null,
            'max_activations'     => max(0, (int) ($resource['max_activations'] ?? 1)),
            'active_domains_json' => '[]',
            'expires_at'          => $expiresAt,
            'created_at'          => $now,
            'updated_at'          => $now,
        ];

        $db->table('resource_licenses')->insert($row);
        $id = (int) $db->insertID();
        $license = $db->table('resource_licenses')->where('id', $id)->get()->getRowArray();

        return $license ?: null;
    }
}

if (! function_exists('resource_log_verification')) {
    function resource_log_verification(?int $licenseId, ?int $resourceId, string $licenseKey, string $action, string $domain, string $ip, string $ua, string $result, string $message): void
    {
        try {
            $db  = db_connect();
            $now = date('Y-m-d H:i:s');

            // Deduplicate noisy repeated verify/status/update logs from the same license + domain + result within 1 hour
            if (in_array($action, ['verify', 'status', 'update'], true)) {
                $cutoff = date('Y-m-d H:i:s', time() - 3600);
                $existing = $db->table('resource_license_logs')
                    ->select('id')
                    ->where('action', $action)
                    ->where('result', $result)
                    ->where('license_key', $licenseKey !== '' ? $licenseKey : null)
                    ->where('domain', $domain !== '' ? $domain : null)
                    ->where('created_at >=', $cutoff)
                    ->orderBy('id', 'DESC')
                    ->limit(1)
                    ->get()
                    ->getRowArray();

                if ($existing && !empty($existing['id'])) {
                    $db->table('resource_license_logs')
                        ->where('id', (int) $existing['id'])
                        ->update([
                            'ip_address' => $ip !== '' ? $ip : null,
                            'message'    => substr($message, 0, 500),
                            'created_at' => $now,
                        ]);
                    return;
                }
            }

            $db->table('resource_license_logs')->insert([
                'license_id'  => $licenseId,
                'resource_id' => $resourceId,
                'license_key' => $licenseKey !== '' ? $licenseKey : null,
                'action'      => $action,
                'domain'      => $domain !== '' ? $domain : null,
                'ip_address'  => $ip !== '' ? $ip : null,
                'user_agent'  => $ua !== '' ? substr($ua, 0, 500) : null,
                'result'      => $result,
                'message'     => substr($message, 0, 500),
                'created_at'  => $now,
            ]);

            // Occasionally prune old logs so the table stays lean (keep latest 500 rows)
            if (mt_rand(1, 50) === 1) {
                $cutoffRow = $db->table('resource_license_logs')
                    ->select('id')
                    ->orderBy('id', 'DESC')
                    ->limit(1, 500)
                    ->get()
                    ->getRowArray();
                if ($cutoffRow && !empty($cutoffRow['id'])) {
                    $db->table('resource_license_logs')
                        ->where('id <=', (int) $cutoffRow['id'])
                        ->delete();
                }
            }
        } catch (\Throwable $e) {
            // ignore logging failures
        }
    }
}

if (! function_exists('resource_verify_request')) {
    /**
     * Verify / activate / deactivate / status check for a resource license key.
     */
    function resource_verify_request(string $action, string $licenseKey, string $domain = '', string $clientIp = '', string $ua = '', string $resourceRef = ''): array
    {
        resource_ensure_schema();

        $action     = strtolower(trim($action));
        $licenseKey = trim($licenseKey);
        $domain     = resource_normalize_domain($domain);
        $resourceRef = trim($resourceRef);

        $fail = static function (int $http, string $code, string $message, array $extra = []) use ($action): array {
            return array_merge([
                'http'    => $http,
                'ok'      => false,
                'success' => false,
                'valid'   => false,
                'code'    => $code,
                'message' => $message,
                'action'  => $action,
            ], $extra);
        };

        $licensePayload = static function (array $license): array {
            $domains = json_decode((string) ($license['active_domains_json'] ?? '[]'), true);
            if (! is_array($domains)) {
                $domains = [];
            }
            $domains = array_values(array_unique(array_filter(array_map('strval', $domains))));
            $max     = (int) ($license['max_activations'] ?? 1);

            return [
                'license_key'      => (string) ($license['license_key'] ?? ''),
                'status'           => (string) ($license['status'] ?? ''),
                'client_name'      => (string) ($license['client_name'] ?? ''),
                'client_email'     => (string) ($license['client_email'] ?? ''),
                'expires_at'       => $license['expires_at'] ?? null,
                'max_activations'  => $max,
                'activations_used' => count($domains),
                'active_domains'   => $domains,
                'allowed_domain'   => (string) ($license['allowed_domain'] ?? ''),
            ];
        };

        $resourcePayload = static function (array $resource): array {
            return [
                'id'      => (int) ($resource['id'] ?? 0),
                'title'   => (string) ($resource['title'] ?? ''),
                'slug'    => (string) ($resource['slug'] ?? ''),
                'version' => (string) ($resource['version'] ?? ''),
            ];
        };

        if (! in_array($action, ['verify', 'activate', 'deactivate', 'status'], true)) {
            return $fail(400, 'invalid_action', 'Invalid action. Supported actions: verify, activate, deactivate, status.');
        }

        if ($licenseKey === '') {
            resource_log_verification(null, null, '', $action, $domain, $clientIp, $ua, 'error', 'Missing license key');
            return $fail(400, 'missing_license_key', 'License key is required.');
        }

        $db      = db_connect();
        $license = $db->table('resource_licenses')->where('license_key', $licenseKey)->get()->getRowArray();
        if (! $license) {
            resource_log_verification(null, null, $licenseKey, $action, $domain, $clientIp, $ua, 'error', 'Invalid license key');
            return $fail(404, 'invalid_license', 'License key is invalid.');
        }

        $licenseId = (int) $license['id'];
        $resource  = $db->table('resources')->where('id', (int) $license['resource_id'])->get()->getRowArray();
        if (! $resource) {
            resource_log_verification($licenseId, null, $licenseKey, $action, $domain, $clientIp, $ua, 'error', 'Resource not found');
            return $fail(403, 'resource_inactive', 'The resource for this license is no longer available.', ['license' => $licensePayload($license)]);
        }

        $resPayload = $resourcePayload($resource);

        if (($resource['status'] ?? '') !== 'active' || (int) ($resource['license_enabled'] ?? 0) !== 1) {
            resource_log_verification($licenseId, (int) $resource['id'], $licenseKey, $action, $domain, $clientIp, $ua, 'error', 'Resource inactive or licensing disabled');
            return $fail(403, 'resource_inactive', 'Licensing is not active for this resource.', ['resource' => $resPayload, 'license' => $licensePayload($license)]);
        }

        if ($resourceRef !== '') {
            $refLower = strtolower($resourceRef);
            $matches  = $refLower === strtolower((string) $resource['slug'])
                || (ctype_digit($resourceRef) && (int) $resourceRef === (int) $resource['id']);
            if (! $matches) {
                resource_log_verification($licenseId, (int) $resource['id'], $licenseKey, $action, $domain, $clientIp, $ua, 'error', 'Resource mismatch');
                return $fail(403, 'resource_mismatch', 'This license key does not belong to the requested resource.', ['resource' => $resPayload, 'license' => $licensePayload($license)]);
            }
        }

        // Expiry check
        if (! empty($license['expires_at']) && strtotime((string) $license['expires_at']) !== false && strtotime((string) $license['expires_at']) <= time()) {
            if (($license['status'] ?? '') !== 'expired') {
                $db->table('resource_licenses')->where('id', $licenseId)->update([
                    'status'     => 'expired',
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
                $license['status'] = 'expired';
            }
            resource_log_verification($licenseId, (int) $resource['id'], $licenseKey, $action, $domain, $clientIp, $ua, 'error', 'License expired');
            return $fail(403, 'expired', 'This license key has expired.', ['resource' => $resPayload, 'license' => $licensePayload($license)]);
        }

        $status = strtolower((string) ($license['status'] ?? 'active'));
        if ($status !== 'active') {
            resource_log_verification($licenseId, (int) $resource['id'], $licenseKey, $action, $domain, $clientIp, $ua, 'error', 'License ' . $status);
            return $fail(403, $status, 'This license key is ' . $status . '.', ['resource' => $resPayload, 'license' => $licensePayload($license)]);
        }

        // Allowed domain restriction (if configured)
        $allowedRaw = trim((string) ($license['allowed_domain'] ?? ''));
        if ($allowedRaw !== '' && $allowedRaw !== '*') {
            $allowedList = array_filter(array_map(static fn ($d) => resource_normalize_domain($d), preg_split('/[\s,;]+/', $allowedRaw) ?: []));
            if ($allowedList !== [] && ! in_array($domain, $allowedList, true)) {
                resource_log_verification($licenseId, (int) $resource['id'], $licenseKey, $action, $domain, $clientIp, $ua, 'error', 'Domain not allowed');
                return $fail(403, 'domain_mismatch', 'This license key is not authorized for the supplied domain.', ['resource' => $resPayload, 'license' => $licensePayload($license)]);
            }
        }

        $domains = json_decode((string) ($license['active_domains_json'] ?? '[]'), true);
        if (! is_array($domains)) {
            $domains = [];
        }
        $domains = array_values(array_unique(array_filter(array_map('strval', $domains))));
        $maxAct  = max(0, (int) ($license['max_activations'] ?? 1));
        $now     = date('Y-m-d H:i:s');

        if (in_array($action, ['activate', 'deactivate'], true) && $domain === '') {
            resource_log_verification($licenseId, (int) $resource['id'], $licenseKey, $action, '', $clientIp, $ua, 'error', 'Missing domain');
            return $fail(400, 'missing_domain', 'Domain is required for ' . $action . '.', ['resource' => $resPayload, 'license' => $licensePayload($license)]);
        }

        if ($action === 'deactivate') {
            $domains = array_values(array_filter($domains, static fn ($d) => $d !== $domain));
            $db->table('resource_licenses')->where('id', $licenseId)->update([
                'active_domains_json' => json_encode($domains),
                'last_verified_at'    => $now,
                'updated_at'          => $now,
            ]);
            $license['active_domains_json'] = json_encode($domains);
            $license['last_verified_at']    = $now;
            resource_log_verification($licenseId, (int) $resource['id'], $licenseKey, $action, $domain, $clientIp, $ua, 'deactivated', 'Domain deactivated');
            return [
                'http'     => 200,
                'ok'       => true,
                'success'  => true,
                'valid'    => true,
                'code'     => 'deactivated',
                'message'  => 'Domain deactivated successfully.',
                'action'   => $action,
                'resource' => $resPayload,
                'license'  => $licensePayload($license),
            ];
        }

        if ($action === 'status') {
            $db->table('resource_licenses')->where('id', $licenseId)->update([
                'last_verified_at' => $now,
                'updated_at'       => $now,
            ]);
            $license['last_verified_at'] = $now;
            resource_log_verification($licenseId, (int) $resource['id'], $licenseKey, $action, $domain, $clientIp, $ua, 'valid', 'Status checked');
            return [
                'http'     => 200,
                'ok'       => true,
                'success'  => true,
                'valid'    => true,
                'code'     => 'status',
                'message'  => 'License key is valid.',
                'action'   => $action,
                'resource' => $resPayload,
                'license'  => $licensePayload($license),
            ];
        }

        // verify / activate
        $added = false;
        if ($domain !== '' && ! in_array($domain, $domains, true)) {
            if ($maxAct > 0 && count($domains) >= $maxAct) {
                resource_log_verification($licenseId, (int) $resource['id'], $licenseKey, $action, $domain, $clientIp, $ua, 'error', 'Activation limit reached');
                return $fail(403, 'limit_reached', 'Activation limit reached for this license key.', ['resource' => $resPayload, 'license' => $licensePayload($license)]);
            }
            $domains[] = $domain;
            $added     = true;
        }

        $upd = [
            'active_domains_json' => json_encode($domains),
            'last_verified_at'    => $now,
            'verification_count'  => (int) ($license['verification_count'] ?? 0) + 1,
            'updated_at'          => $now,
        ];
        $db->table('resource_licenses')->where('id', $licenseId)->update($upd);
        $license['active_domains_json'] = json_encode($domains);
        $license['last_verified_at']    = $now;
        $license['verification_count']  = (int) $upd['verification_count'];

        $msg = $action === 'activate' ? 'License activated successfully.' : 'License verified successfully.';
        resource_log_verification($licenseId, (int) $resource['id'], $licenseKey, $action, $domain, $clientIp, $ua, $action === 'activate' ? 'activated' : 'valid', $msg . ($added ? ' (domain bound)' : ''));

        return [
            'http'     => 200,
            'ok'       => true,
            'success'  => true,
            'valid'    => true,
            'code'     => $action === 'activate' ? 'activated' : 'valid',
            'message'  => $msg,
            'action'   => $action,
            'resource' => $resPayload,
            'license'  => $licensePayload($license),
        ];
    }
}

if (! function_exists('resource_place_order')) {
    /**
     * Place a resource order for the given user (profile-complete or posted details).
     *
     * @return array{ok: bool, redirect?: string, error?: string}
     */
    function resource_place_order(array $resource, array $user, array $post, array $profile): array
    {
        resource_ensure_schema();

        if (($resource['status'] ?? '') !== 'active') {
            return ['ok' => false, 'error' => 'This resource is not available for purchase.'];
        }

        $userId = (int) ($user['id'] ?? 0);
        if ($userId <= 0) {
            return ['ok' => false, 'error' => 'Please log in to place an order.'];
        }

        $db = db_connect();

        if (! empty($profile['complete'])) {
            $customerName  = trim((string) ($profile['name'] ?? ''));
            $customerEmail = trim((string) ($profile['email'] ?? ''));
            $customerPhone = trim((string) ($profile['phone'] ?? ''));
        } else {
            $customerName  = trim((string) ($post['customer_name'] ?? ''));
            $customerEmail = trim((string) ($post['customer_email'] ?? ''));
            $customerPhone = trim((string) ($post['customer_phone'] ?? ''));

            // Save missing profile details back to the user's profile (only blank fields).
            $fill = [];
            if (trim((string) ($user['full_name'] ?? '')) === '' && $customerName !== '') {
                $fill['full_name'] = $customerName;
            }
            if (trim((string) ($user['email'] ?? '')) === '' && $customerEmail !== '') {
                $fill['email'] = $customerEmail;
            }
            if (trim((string) ($user['phone'] ?? '')) === '' && $customerPhone !== '') {
                $fill['phone'] = $customerPhone;
            }
            if ($fill !== []) {
                $fill['updated_at'] = date('Y-m-d H:i:s');
                $db->table('users')->where('id', $userId)->update($fill);
            }
        }

        if ($customerName === '' || $customerEmail === '' || $customerPhone === '') {
            return ['ok' => false, 'error' => 'Please provide your full name, email address and phone number.'];
        }
        if (! filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Please provide a valid email address.'];
        }

        $orderDetails = trim((string) ($post['order_details'] ?? ''));
        $price        = max(0.0, (float) ($resource['price'] ?? 0));
        $licenseOn    = (int) ($resource['license_enabled'] ?? 0) === 1;
        $now          = date('Y-m-d H:i:s');

        if ($price > 0 && ! \App\Libraries\PipraPay::isEnabled()) {
            return ['ok' => false, 'error' => 'Online payment is currently unavailable. Orders cannot be placed right now. Please try again later.'];
        }

        $orderRow = [
            'user_id'         => $userId,
            'resource_id'     => (int) $resource['id'],
            'resource_name'   => (string) $resource['title'],
            'price'           => $price,
            'license_enabled' => $licenseOn ? 1 : 0,
            'customer_name'   => $customerName,
            'customer_email'  => $customerEmail,
            'customer_phone'  => $customerPhone,
            'order_details'   => $orderDetails !== '' ? $orderDetails : null,
            'payment_method'  => 'PipraPay',
            'payment_status'  => 'pending',
            'order_status'    => 'pending',
            'transaction_id'  => null,
            'created_at'      => $now,
            'updated_at'      => $now,
        ];

        $db->table('resource_orders')->insert($orderRow);
        $orderId = (int) $db->insertID();
        if ($orderId <= 0) {
            return ['ok' => false, 'error' => 'Failed to place order. Please try again.'];
        }

        // Free resource: confirm immediately and generate license if enabled.
        if ($price <= 0) {
            $trx = 'FREE-' . $orderId . '-' . strtoupper(bin2hex(random_bytes(3)));
            $db->table('resource_orders')->where('id', $orderId)->update([
                'payment_status' => 'paid',
                'order_status'   => 'completed',
                'transaction_id' => $trx,
                'updated_at'     => $now,
            ]);

            if ($licenseOn) {
                $order = $db->table('resource_orders')->where('id', $orderId)->get()->getRowArray();
                if ($order) {
                    resource_generate_license_for_order($order, $resource);
                }
            }

            return ['ok' => true, 'redirect' => site_url('pages/payment_return.php?resource_order_id=' . $orderId)];
        }

        $pp    = new \App\Libraries\PipraPay();
        $ppRes = $pp->createPayment([
            'full_name'   => $customerName,
            'email'       => $customerEmail,
            'mobile'      => $customerPhone,
            'amount'      => $price,
            'return_url'  => site_url('pages/payment_return.php?resource_order_id=' . $orderId),
            'webhook_url' => site_url('pages/payment_webhook.php'),
            'metadata'    => [
                'resource_order_id' => $orderId,
                'type'              => 'resource',
            ],
        ]);

        if (! empty($ppRes['ok']) && ! empty($ppRes['data']['pp_url'])) {
            $db->table('resource_orders')->where('id', $orderId)->update([
                'transaction_id' => (string) ($ppRes['data']['pp_id'] ?? ''),
                'updated_at'     => date('Y-m-d H:i:s'),
            ]);

            return ['ok' => true, 'redirect' => (string) $ppRes['data']['pp_url']];
        }

        // Payment session could not be created: remove the unpaid order.
        $db->table('resource_orders')->where('id', $orderId)->delete();

        $ppError = ! empty($ppRes['error']) ? (string) $ppRes['error'] : 'Please try again.';

        return ['ok' => false, 'error' => 'Could not start online payment. ' . $ppError];
    }
}

if (! function_exists('resource_user_orders')) {
    function resource_user_orders(int $userId): array
    {
        resource_ensure_schema();
        if ($userId <= 0) {
            return [];
        }
        try {
            $orders = db_connect()->table('resource_orders')
                ->where('user_id', $userId)
                ->orderBy('id', 'DESC')
                ->get()
                ->getResultArray();

            if ($orders === []) {
                return [];
            }

            $orderIds = array_map(static fn ($o) => (int) $o['id'], $orders);
            $licenses = db_connect()->table('resource_licenses')
                ->whereIn('order_id', $orderIds)
                ->get()
                ->getResultArray();

            $byOrder = [];
            foreach ($licenses as $lic) {
                $byOrder[(int) $lic['order_id']] = $lic;
            }

            $resourceIds = array_values(array_unique(array_map(static fn ($o) => (int) ($o['resource_id'] ?? 0), $orders)));
            $resources   = db_connect()->table('resources')
                ->select('id, slug, resource_url, github_repo')
                ->whereIn('id', $resourceIds)
                ->get()
                ->getResultArray();
            $resById = [];
            foreach ($resources as $res) {
                $resById[(int) $res['id']] = $res;
            }

            foreach ($orders as &$order) {
                $order['license']       = $byOrder[(int) $order['id']] ?? null;
                $res                    = $resById[(int) ($order['resource_id'] ?? 0)] ?? null;
                $order['resource_url']  = $res['resource_url'] ?? null;
                $order['github_repo']   = $res['github_repo'] ?? null;
                $order['resource_slug'] = $res['slug'] ?? null;
                $order['download_url']  = resource_order_download_url($order);
            }
            unset($order);

            return $orders;
        } catch (\Throwable $e) {
            return [];
        }
    }
}

if (! function_exists('resource_all_licenses')) {
    function resource_all_licenses(array $filters = []): array
    {
        resource_ensure_schema();
        try {
            $db      = db_connect();
            $builder = $db->table('resource_licenses rl')
                ->select('rl.*, r.title AS resource_title, r.slug AS resource_slug, r.version AS resource_version, ro.price AS order_price, ro.payment_status AS order_payment_status')
                ->join('resources r', 'r.id = rl.resource_id', 'left')
                ->join('resource_orders ro', 'ro.id = rl.order_id', 'left');

            $q = trim((string) ($filters['q'] ?? ''));
            if ($q !== '') {
                $builder->groupStart()
                    ->like('rl.license_key', $q)
                    ->orLike('rl.client_email', $q)
                    ->orLike('rl.client_name', $q)
                    ->orLike('r.title', $q)
                    ->groupEnd();
            }
            $status = strtolower(trim((string) ($filters['status'] ?? '')));
            if ($status !== '' && in_array($status, ['active', 'suspended', 'revoked', 'expired'], true)) {
                $builder->where('rl.status', $status);
            }

            return $builder->orderBy('rl.id', 'DESC')->limit(500)->get()->getResultArray();
        } catch (\Throwable $e) {
            return [];
        }
    }
}

if (! function_exists('resource_normalize_github_repo')) {
    /**
     * Normalize a GitHub repo URL or shorthand (e.g. https://github.com/owner/repo.git)
     * into "owner/repo". Returns empty string if invalid.
     */
    function resource_normalize_github_repo(?string $input): string
    {
        $val = trim((string) $input);
        if ($val === '') {
            return '';
        }
        $val = preg_replace('#^https?://github\.com/#i', '', $val);
        $val = preg_replace('#^git@github\.com:#i', '', $val);
        $val = preg_replace('#\.git/?$#i', '', $val);
        $val = trim($val, "/ \t\n\r");
        if (preg_match('#^([A-Za-z0-9._-]+)/([A-Za-z0-9._-]+)(?:/.*)?$#', $val, $m)) {
            return $m[1] . '/' . $m[2];
        }
        return '';
    }
}

if (! function_exists('resource_github_config_path')) {
    function resource_github_config_path(): string
    {
        return WRITEPATH . 'github_connection.json';
    }
}

if (! function_exists('resource_github_config')) {
    /**
     * @return array{client_id:string,client_secret:string,access_token:string,username:string,avatar_url:string,connected_at:string,webhook_secret:string}
     */
    function resource_github_config(): array
    {
        $defaults = [
            'client_id'      => (string) env('GITHUB_CLIENT_ID', ''),
            'client_secret'  => (string) env('GITHUB_CLIENT_SECRET', ''),
            'access_token'   => '',
            'username'       => '',
            'avatar_url'     => '',
            'connected_at'   => '',
            'webhook_secret' => (string) env('GITHUB_WEBHOOK_SECRET', ''),
        ];
        $path = resource_github_config_path();
        if (is_file($path)) {
            $data = json_decode((string) file_get_contents($path), true);
            if (is_array($data)) {
                foreach ($defaults as $k => $v) {
                    if (isset($data[$k]) && (string) $data[$k] !== '') {
                        $defaults[$k] = (string) $data[$k];
                    }
                }
            }
        }
        return $defaults;
    }
}

if (! function_exists('resource_github_save_config')) {
    function resource_github_save_config(array $cfg): void
    {
        $current = resource_github_config();
        foreach ($cfg as $k => $v) {
            if (array_key_exists($k, $current)) {
                $current[$k] = (string) $v;
            }
        }
        @file_put_contents(resource_github_config_path(), json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}

if (! function_exists('resource_github_active_token')) {
    /**
     * Return per-resource token if explicitly saved, otherwise fall back to the globally connected GitHub account token.
     */
    function resource_github_active_token(?string $resourceToken = null): string
    {
        $rt = trim((string) $resourceToken);
        if ($rt !== '') {
            return $rt;
        }
        $cfg = resource_github_config();
        return trim((string) ($cfg['access_token'] ?? ''));
    }
}

if (! function_exists('resource_github_list_repos')) {
    /**
     * Fetch public and private repositories accessible by the connected GitHub account.
     *
     * @return list<array{full_name:string,private:bool,default_branch:string,updated_at:string}>
     */
    function resource_github_list_repos(): array
    {
        $token = resource_github_active_token();
        if ($token === '' || ! function_exists('curl_init')) {
            return [];
        }
        $ch = curl_init('https://api.github.com/user/repos?per_page=100&sort=updated&affiliation=owner,collaborator,organization_member');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/vnd.github+json',
                'User-Agent: NurLab-Resource-Updater',
                'X-GitHub-Api-Version: 2022-11-28',
                'Authorization: Bearer ' . $token,
            ],
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code !== 200 || ! is_string($body)) {
            return [];
        }
        $rows = json_decode($body, true);
        if (! is_array($rows)) {
            return [];
        }
        $out = [];
        foreach ($rows as $row) {
            if (! is_array($row) || empty($row['full_name'])) {
                continue;
            }
            $out[] = [
                'full_name'      => (string) $row['full_name'],
                'private'        => ! empty($row['private']),
                'default_branch' => (string) ($row['default_branch'] ?? 'main'),
                'updated_at'     => (string) ($row['updated_at'] ?? ''),
            ];
        }
        return $out;
    }
}

if (! function_exists('resource_fetch_github_version')) {
    /**
     * Detect the latest version from a linked GitHub repository (public or private).
     * Checks latest Release first, then falls back to version.txt on the linked branch/ref.
     *
     * @return array{version:string,changelog:string,released_at:?string}|null
     */
    function resource_fetch_github_version(string $repo, string $ref = 'main', string $token = ''): ?array
    {
        $repo = resource_normalize_github_repo($repo);
        if ($repo === '' || ! function_exists('curl_init')) {
            return null;
        }
        $ref = trim($ref) !== '' ? trim($ref) : 'main';

        $headers = [
            'Accept: application/vnd.github+json',
            'User-Agent: NurLab-Resource-Updater',
            'X-GitHub-Api-Version: 2022-11-28',
        ];
        if (trim($token) !== '') {
            $headers[] = 'Authorization: Bearer ' . trim($token);
        }

        $fetch = static function (string $url) use ($headers): array {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 6,
                CURLOPT_TIMEOUT        => 12,
                CURLOPT_HTTPHEADER     => $headers,
            ]);
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return ['code' => $code, 'data' => is_string($body) ? json_decode($body, true) : null];
        };

        // 1. Try latest GitHub Release
        $rel = $fetch('https://api.github.com/repos/' . $repo . '/releases/latest');
        if ($rel['code'] === 200 && is_array($rel['data']) && ! empty($rel['data']['tag_name'])) {
            return [
                'version'     => ltrim(trim((string) $rel['data']['tag_name']), 'vV'),
                'changelog'   => trim((string) ($rel['data']['body'] ?? '')),
                'released_at' => $rel['data']['published_at'] ?? null,
            ];
        }

        // 2. Fall back to version.txt on the linked branch/ref
        $vf = $fetch('https://api.github.com/repos/' . $repo . '/contents/version.txt?ref=' . rawurlencode($ref));
        if ($vf['code'] === 200 && is_array($vf['data']) && ! empty($vf['data']['content'])) {
            $decoded = trim((string) base64_decode((string) $vf['data']['content']));
            if ($decoded !== '' && strlen($decoded) <= 40) {
                return [
                    'version'     => ltrim($decoded, 'vV'),
                    'changelog'   => '',
                    'released_at' => null,
                ];
            }
        }

        return null;
    }
}

if (! function_exists('resource_direct_download_url')) {
    /**
     * Convert Google Drive share links into direct-download URLs so that
     * clicking the download link starts the download instead of opening
     * the Google Drive preview page. Other URLs are returned unchanged.
     */
    function resource_direct_download_url(?string $url): string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return '';
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (in_array($host, ['drive.google.com', 'www.drive.google.com', 'drive.usercontent.google.com'], true)) {
            // Folder links cannot be downloaded as a single file.
            if (preg_match('#/folders/#', $url)) {
                return $url;
            }

            $fileId = '';
            if (preg_match('#/file/(?:u/\d+/)?d/([A-Za-z0-9_-]{5,})#', $url, $m)) {
                $fileId = $m[1];
            } else {
                parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
                $id = isset($query['id']) ? (string) $query['id'] : '';
                if ($id !== '' && preg_match('#^[A-Za-z0-9_-]{5,}$#', $id)) {
                    $fileId = $id;
                }
            }

            if ($fileId !== '') {
                return 'https://drive.usercontent.google.com/download?id=' . rawurlencode($fileId) . '&export=download&confirm=t';
            }
        }

        return $url;
    }
}

if (! function_exists('resource_download_url')) {
    /**
     * Resolve a stored resource_url into a browser-ready download URL.
     */
    function resource_download_url(?string $url): string
    {
        $url = resource_direct_download_url($url);
        if ($url === '') {
            return '';
        }
        if (preg_match('#^(https?:)?//#i', $url) || str_starts_with($url, '/')) {
            return $url;
        }

        return media_url($url);
    }
}

if (! function_exists('resource_order_download_url')) {
    /**
     * Resolve the download URL for a paid resource order.
     * Prefers manual resource_url; falls back to the license-verified GitHub proxy URL.
     */
    function resource_order_download_url(array $order): string
    {
        if (strtolower((string) ($order['payment_status'] ?? '')) !== 'paid') {
            return '';
        }

        $manual = resource_download_url((string) ($order['resource_url'] ?? ''));
        if ($manual !== '') {
            return $manual;
        }

        $githubRepo = trim((string) ($order['github_repo'] ?? ''));
        $licenseKey = trim((string) ($order['license']['license_key'] ?? ''));
        if ($githubRepo !== '' && $licenseKey !== '') {
            return site_url('api/license/download?license_key=' . rawurlencode($licenseKey));
        }

        return '';
    }
}

if (! function_exists('resource_user_has_paid_order')) {
    /**
     * Whether the user already owns a paid order for the given resource.
     */
    function resource_user_has_paid_order(int $userId, int $resourceId): bool
    {
        if ($userId <= 0 || $resourceId <= 0) {
            return false;
        }
        try {
            $row = db_connect()->table('resource_orders')
                ->where('user_id', $userId)
                ->where('resource_id', $resourceId)
                ->where('payment_status', 'paid')
                ->get()
                ->getRowArray();

            return ! empty($row);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
