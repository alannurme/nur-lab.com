<?php

declare(strict_types=1);

if (! function_exists('site_cache_version')) {
    /**
     * Current cache namespace version. Bumped after admin writes so every
     * versioned site cache entry is invalidated at once.
     */
    function site_cache_version(): int
    {
        static $version = null;

        if ($version !== null) {
            return $version;
        }

        $version = 1;
        if (function_exists('cache')) {
            try {
                $stored = cache('site_cache_version');
                if (is_numeric($stored)) {
                    $version = max(1, (int) $stored);
                }
            } catch (\Throwable $e) {
                // ignore cache failures
            }
        }

        return $version;
    }
}

if (! function_exists('site_cache_key')) {
    function site_cache_key(string $name): string
    {
        return 'site_v' . site_cache_version() . '_' . $name;
    }
}

if (! function_exists('site_cache_remember')) {
    /**
     * Read a versioned value from the CI4 cache (Redis on live, file locally),
     * or compute and store it when missing.
     */
    function site_cache_remember(string $name, int $ttl, callable $callback): mixed
    {
        if (function_exists('cache')) {
            try {
                $key   = site_cache_key($name);
                $value = cache($key);
                if ($value !== null) {
                    return $value;
                }

                $value = $callback();
                cache()->save($key, $value, $ttl);

                return $value;
            } catch (\Throwable $e) {
                // Fall through to direct execution when the cache is unavailable.
            }
        }

        return $callback();
    }
}

if (! function_exists('site_cache_bump')) {
    /**
     * Invalidate every versioned site cache entry (called after admin writes).
     */
    function site_cache_bump(): void
    {
        if (! function_exists('cache')) {
            return;
        }

        try {
            $next = site_cache_version() + 1;
            cache()->save('site_cache_version', $next, 2592000);
        } catch (\Throwable $e) {
            // ignore cache failures
        }
    }
}

if (! function_exists('site_schema_checked')) {
    /**
     * Whether a one-time schema/migration check has already completed.
     */
    function site_schema_checked(string $name): bool
    {
        if (! function_exists('cache')) {
            return false;
        }

        try {
            return (bool) cache('site_schema_' . $name);
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (! function_exists('site_schema_mark_checked')) {
    function site_schema_mark_checked(string $name, int $ttl = 86400): void
    {
        if (! function_exists('cache')) {
            return;
        }

        try {
            cache()->save('site_schema_' . $name, 1, $ttl);
        } catch (\Throwable $e) {
            // ignore cache failures
        }
    }
}

if (! function_exists('setting')) {
    /**
     * Return a single setting value from `settings` table, cached in the
     * application cache (Redis/file) and per request.
     */
    function setting(string $key, mixed $default = ''): mixed
    {
        static $settings = null;

        if ($settings === null) {
            $settings = site_cache_remember('settings', 600, static function (): array {
                $loaded = [];
                try {
                    $rows = db_connect()->table('settings')->select('setting_key, setting_value')->get()->getResultArray();
                    foreach ($rows as $row) {
                        $loaded[$row['setting_key']] = $row['setting_value'];
                    }
                } catch (\Throwable $e) {
                    log_message('error', 'Unable to load settings: ' . $e->getMessage());
                }

                return $loaded;
            });

            if (! is_array($settings)) {
                $settings = [];
            }
        }

        return array_key_exists($key, $settings) && $settings[$key] !== null && $settings[$key] !== ''
            ? $settings[$key]
            : $default;
    }
}

if (! function_exists('asset_url')) {
    /**
     * Versioned URL for files in public/assets/.
     */
    function asset_url(string $path): string
    {
        $path = ltrim($path, '/');
        $file = FCPATH . $path;
        $version = is_file($file) ? filemtime($file) : null;

        return base_url($path) . ($version !== null ? '?v=' . $version : '');
    }
}

if (! function_exists('media_url')) {
    /**
     * URL for a stored media path (uploads/..., assets/...) or external URL.
     */
    function media_url(?string $path): string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return '';
        }

        if (preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, 'data:')) {
            return $path;
        }

        if (str_starts_with($path, '#') || str_starts_with($path, '/')) {
            return $path;
        }

        return base_url(ltrim($path, '/'));
    }
}

if (! function_exists('fa_icon')) {
    /**
     * Normalize Font Awesome icon class strings (e.g. "fa-code" -> "fas fa-code").
     */
    function fa_icon(?string $icon, string $fallback = 'fas fa-check'): string
    {
        $icon = trim((string) $icon);
        if ($icon === '') {
            return $fallback;
        }

        if (! str_contains($icon, 'fas ') && ! str_contains($icon, 'fab ') && ! str_contains($icon, 'far ')) {
            return 'fas ' . $icon;
        }

        return $icon;
    }
}

if (! function_exists('profile_ensure_columns')) {
    /**
     * Ensure the Fiverr-style profile and billing columns exist on the users table.
     */
    function profile_ensure_columns(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        if (site_schema_checked('users_profile_v1')) {
            return;
        }

        try {
            $db    = db_connect();
            $cols  = $db->query('SHOW COLUMNS FROM users')->getResultArray();
            $names = array_column($cols, 'Field');
            $add   = [
                'avatar'              => 'VARCHAR(255) NULL AFTER bio',
                'languages'           => 'VARCHAR(255) NULL AFTER avatar',
                'skills'              => 'VARCHAR(255) NULL AFTER languages',
                'billing_first_name'  => 'VARCHAR(100) NULL AFTER skills',
                'billing_last_name'   => 'VARCHAR(100) NULL AFTER billing_first_name',
                'billing_company'     => 'VARCHAR(150) NULL AFTER billing_last_name',
                'billing_country'     => 'VARCHAR(100) NULL AFTER billing_company',
                'billing_city'        => 'VARCHAR(100) NULL AFTER billing_country',
                'billing_address'     => 'VARCHAR(255) NULL AFTER billing_city',
                'billing_address2'    => 'VARCHAR(255) NULL AFTER billing_address',
                'billing_state'       => 'VARCHAR(100) NULL AFTER billing_address2',
                'billing_postal_code' => 'VARCHAR(20) NULL AFTER billing_state',
                'billing_phone'       => 'VARCHAR(30) NULL AFTER billing_postal_code',
                'billing_tax_id'      => 'VARCHAR(50) NULL AFTER billing_phone',
                'email_verified'      => 'TINYINT(1) NOT NULL DEFAULT 0',
                'verification_token'  => 'VARCHAR(255) NULL',
                'email_verification_code'       => 'VARCHAR(10) NULL',
                'email_verification_expires_at' => 'DATETIME NULL',
                'two_factor_enabled'            => 'TINYINT(1) NOT NULL DEFAULT 0',
                'two_factor_totp_enabled'       => 'TINYINT(1) NOT NULL DEFAULT 0',
                'two_factor_email_enabled'      => 'TINYINT(1) NOT NULL DEFAULT 0',
                'two_factor_secret'             => 'VARCHAR(255) NULL',
                'two_factor_recovery_codes'     => 'TEXT NULL',
                'two_factor_confirmed_at'       => 'DATETIME NULL',
                'two_factor_email_code'         => 'VARCHAR(255) NULL',
                'two_factor_email_expires_at'   => 'DATETIME NULL',
                'two_factor_last_totp_step'     => 'BIGINT NULL',
            ];

            foreach ($add as $col => $definition) {
                if (! in_array($col, $names, true)) {
                    $db->query('ALTER TABLE users ADD COLUMN `' . $col . '` ' . $definition);
                }
            }

            $db->query(
                'CREATE TABLE IF NOT EXISTS user_trusted_devices ('
                . 'id INT NOT NULL AUTO_INCREMENT, '
                . 'user_id INT NOT NULL, '
                . 'selector VARCHAR(32) NOT NULL, '
                . 'token_hash VARCHAR(255) NOT NULL, '
                . 'user_agent VARCHAR(255) NULL, '
                . 'ip_address VARCHAR(45) NULL, '
                . 'expires_at DATETIME NOT NULL, '
                . 'created_at DATETIME NOT NULL, '
                . 'last_used_at DATETIME NULL, '
                . 'PRIMARY KEY (id), '
                . 'UNIQUE KEY uniq_selector (selector), '
                . 'KEY idx_user_id (user_id)'
                . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );

            site_schema_mark_checked('users_profile_v1');
        } catch (\Throwable $e) {
            log_message('error', 'Profile column check failed: ' . $e->getMessage());
        }
    }
}

if (! function_exists('profile_handle_avatar')) {
    /**
     * Handle profile photo upload/removal.
     *
     * @return array{changed: bool, path: ?string}
     */
    function profile_handle_avatar($file, ?string $currentAvatar, bool $remove, string &$err): array
    {
        $result = ['changed' => false, 'path' => $currentAvatar];

        $hasUpload = $file && method_exists($file, 'isValid') && $file->isValid() && $file->getError() !== UPLOAD_ERR_NO_FILE;
        if ($hasUpload) {
            $valErr = null;
            $ext = security_validate_image_upload((string) $file->getTempName(), (string) $file->getName(), 2 * 1024 * 1024, $valErr);
            if ($ext === null) {
                $err = $valErr ?: 'Only JPG, PNG, WEBP or GIF images are allowed.';
                return $result;
            }

            $dir = FCPATH . 'uploads/avatars/';
            if (! is_dir($dir) && ! @mkdir($dir, 0755, true)) {
                $err = 'Could not create the avatar upload directory.';
                return $result;
            }

            $newName = 'avatar_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            try {
                $file->move($dir, $newName);
            } catch (\Throwable $e) {
                $err = 'Could not save the profile photo.';
                return $result;
            }

            if ($currentAvatar && str_starts_with($currentAvatar, 'uploads/avatars/')) {
                $old = FCPATH . ltrim($currentAvatar, '/');
                if (is_file($old)) {
                    @unlink($old);
                }
            }

            $result['changed'] = true;
            $result['path']    = 'uploads/avatars/' . $newName;
            return $result;
        }

        if ($remove) {
            if ($currentAvatar && str_starts_with($currentAvatar, 'uploads/avatars/')) {
                $old = FCPATH . ltrim($currentAvatar, '/');
                if (is_file($old)) {
                    @unlink($old);
                }
            }
            $result['changed'] = true;
            $result['path']    = null;
        }

        return $result;
    }
}

if (! function_exists('profile_country_list')) {
    /**
     * Shared country list used by profile and admin user forms.
     */
    function profile_country_list(): array
    {
        return [
            'Bangladesh', 'Afghanistan', 'Albania', 'Algeria', 'Argentina', 'Australia', 'Austria', 'Bahrain',
            'Belgium', 'Bhutan', 'Brazil', 'Bulgaria', 'Cambodia', 'Canada', 'China', 'Colombia', 'Croatia',
            'Cyprus', 'Czech Republic', 'Denmark', 'Egypt', 'Estonia', 'Ethiopia', 'Finland', 'France', 'Germany',
            'Ghana', 'Greece', 'Hong Kong', 'Hungary', 'Iceland', 'India', 'Indonesia', 'Iran', 'Iraq', 'Ireland',
            'Israel', 'Italy', 'Japan', 'Jordan', 'Kazakhstan', 'Kenya', 'Kuwait', 'Latvia', 'Lebanon', 'Lithuania',
            'Luxembourg', 'Malaysia', 'Maldives', 'Malta', 'Mexico', 'Mongolia', 'Morocco', 'Myanmar', 'Nepal',
            'Netherlands', 'New Zealand', 'Nigeria', 'Norway', 'Oman', 'Pakistan', 'Palestine', 'Peru', 'Philippines',
            'Poland', 'Portugal', 'Qatar', 'Romania', 'Russia', 'Saudi Arabia', 'Singapore', 'Slovakia', 'Slovenia',
            'South Africa', 'South Korea', 'Spain', 'Sri Lanka', 'Sweden', 'Switzerland', 'Taiwan', 'Thailand',
            'Tunisia', 'Turkey', 'Ukraine', 'United Arab Emirates', 'United Kingdom', 'United States', 'Uzbekistan',
            'Vietnam', 'Zimbabwe',
        ];
    }
}

if (! function_exists('profile_handle_avatar_upload')) {
    /**
     * Handle profile photo upload/removal for legacy $_FILES arrays.
     *
     * @param array<string, mixed> $file
     * @return array{changed: bool, path: ?string}
     */
    function profile_handle_avatar_upload(array $file, ?string $currentAvatar, bool $remove, string &$err): array
    {
        $result = ['changed' => false, 'path' => $currentAvatar];
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($error !== UPLOAD_ERR_NO_FILE) {
            if ($error !== UPLOAD_ERR_OK) {
                $err = 'Could not upload the profile photo. Please try again.';
                return $result;
            }
            $valErr = null;
            $ext = security_validate_image_upload((string) ($file['tmp_name'] ?? ''), (string) ($file['name'] ?? ''), 2 * 1024 * 1024, $valErr);
            if ($ext === null) {
                $err = $valErr ?: 'Only JPG, PNG, WEBP or GIF images are allowed.';
                return $result;
            }

            $dir = FCPATH . 'uploads/avatars/';
            if (! is_dir($dir) && ! @mkdir($dir, 0755, true)) {
                $err = 'Could not create the avatar upload directory.';
                return $result;
            }

            $newName = 'avatar_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $tmpName = (string) ($file['tmp_name'] ?? '');
            if ($tmpName === '' || ! @move_uploaded_file($tmpName, $dir . $newName)) {
                $err = 'Could not save the profile photo.';
                return $result;
            }

            if ($currentAvatar && str_starts_with($currentAvatar, 'uploads/avatars/')) {
                $old = FCPATH . ltrim($currentAvatar, '/');
                if (is_file($old)) {
                    @unlink($old);
                }
            }

            $result['changed'] = true;
            $result['path']    = 'uploads/avatars/' . $newName;
            return $result;
        }

        if ($remove) {
            if ($currentAvatar && str_starts_with($currentAvatar, 'uploads/avatars/')) {
                $old = FCPATH . ltrim($currentAvatar, '/');
                if (is_file($old)) {
                    @unlink($old);
                }
            }
            $result['changed'] = true;
            $result['path']    = null;
        }

        return $result;
    }
}
