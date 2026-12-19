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

        if (function_exists('site_schema_checked') && site_schema_checked('resources_v1')) {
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
            } catch (\Throwable $e) {
                log_message('error', 'Resource schema migration failed: ' . $e->getMessage());
            }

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
                site_schema_mark_checked('resources_v1');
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

if (! function_exists('resource_categories')) {
    function resource_categories(): array
    {
        resource_ensure_schema();
        try {
            $loader = static function (): array {
                try {
                    $rows = db_connect()->table('resources')
                        ->select('category')
                        ->where('status', 'active')
                        ->groupBy('category')
                        ->orderBy('category', 'ASC')
                        ->get()
                        ->getResultArray();

                    $cats = [];
                    foreach ($rows as $row) {
                        $cat = trim((string) ($row['category'] ?? ''));
                        if ($cat !== '') {
                            $cats[] = $cat;
                        }
                    }

                    return $cats;
                } catch (\Throwable $e) {
                    return [];
                }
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
            db_connect()->table('resource_license_logs')->insert([
                'license_id'  => $licenseId,
                'resource_id' => $resourceId,
                'license_key' => $licenseKey !== '' ? $licenseKey : null,
                'action'      => $action,
                'domain'      => $domain !== '' ? $domain : null,
                'ip_address'  => $ip !== '' ? $ip : null,
                'user_agent'  => $ua !== '' ? substr($ua, 0, 500) : null,
                'result'      => $result,
                'message'     => substr($message, 0, 500),
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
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
                ->select('id, slug, resource_url')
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
                $order['resource_slug'] = $res['slug'] ?? null;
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
