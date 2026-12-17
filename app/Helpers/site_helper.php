<?php

declare(strict_types=1);

if (! function_exists('setting')) {
    /**
     * Return a single setting value from `settings` table, cached per request.
     */
    function setting(string $key, mixed $default = ''): mixed
    {
        static $settings = null;

        if ($settings === null) {
            $settings = [];
            try {
                $rows = db_connect()->table('settings')->select('setting_key, setting_value')->get()->getResultArray();
                foreach ($rows as $row) {
                    $settings[$row['setting_key']] = $row['setting_value'];
                }
            } catch (\Throwable $e) {
                log_message('error', 'Unable to load settings: ' . $e->getMessage());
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
