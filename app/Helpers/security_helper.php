<?php

/**
 * Shared security helpers for nur-lab.com
 * - Rate limiting (file based, flock protected)
 * - Upload validation (extension whitelist + finfo MIME + getimagesize)
 * - Server-side service package price resolution
 * - Path traversal guards
 * - Password strength
 */

if (! function_exists('security_client_ip')) {
    /**
     * Return the direct client IP (do not trust spoofable X-Forwarded-For).
     */
    function security_client_ip(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }
}

if (! function_exists('security_rate_limit_dir')) {
    function security_rate_limit_dir(): string
    {
        $dir = WRITEPATH . 'ratelimit';
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        return $dir;
    }
}

if (! function_exists('security_rate_limit')) {
    /**
     * Sliding-window rate limiter.
     *
     * @return bool true when the request is allowed, false when limit exceeded
     */
    function security_rate_limit(string $key, int $maxAttempts, int $windowSeconds): bool
    {
        $dir  = security_rate_limit_dir();
        $file = $dir . DIRECTORY_SEPARATOR . hash('sha256', $key) . '.json';
        $now  = time();

        $fp = @fopen($file, 'c+');
        if ($fp === false) {
            // Fail open if storage is unavailable, but do not crash the app.
            return true;
        }

        try {
            if (! flock($fp, LOCK_EX)) {
                return true;
            }

            $raw  = stream_get_contents($fp);
            $data = $raw !== '' ? json_decode($raw, true) : [];
            if (! is_array($data)) {
                $data = [];
            }

            $cutoff = $now - $windowSeconds;
            $hits   = array_values(array_filter($data, static function ($ts) use ($cutoff) {
                return is_int($ts) && $ts > $cutoff;
            }));

            if (count($hits) >= $maxAttempts) {
                flock($fp, LOCK_UN);
                fclose($fp);

                return false;
            }

            $hits[] = $now;

            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($hits));
            fflush($fp);
            flock($fp, LOCK_UN);
            fclose($fp);

            return true;
        } catch (\Throwable $e) {
            @flock($fp, LOCK_UN);
            @fclose($fp);

            return true;
        }
    }
}

if (! function_exists('security_rate_limit_clear')) {
    function security_rate_limit_clear(string $key): void
    {
        $file = security_rate_limit_dir() . DIRECTORY_SEPARATOR . hash('sha256', $key) . '.json';
        if (is_file($file)) {
            @unlink($file);
        }
    }
}

if (! function_exists('security_rate_limit_retry_after')) {
    /**
     * Seconds until the oldest hit in the window expires (approx).
     */
    function security_rate_limit_retry_after(string $key, int $windowSeconds): int
    {
        $file = security_rate_limit_dir() . DIRECTORY_SEPARATOR . hash('sha256', $key) . '.json';
        $raw  = is_file($file) ? @file_get_contents($file) : '';
        $data = $raw ? json_decode($raw, true) : [];
        if (! is_array($data) || $data === []) {
            return 0;
        }

        $oldest = min($data);

        return max(1, ($oldest + $windowSeconds) - time());
    }
}

if (! function_exists('security_random_filename')) {
    function security_random_filename(string $prefix, string $ext): string
    {
        $prefix = preg_replace('/[^a-zA-Z0-9_\-]/', '', $prefix);
        $ext    = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $ext));

        return $prefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    }
}

if (! function_exists('security_image_mime_map')) {
    /**
     * Allowed image extension => expected MIME types.
     *
     * @return array<string, list<string>>
     */
    function security_image_mime_map(): array
    {
        return [
            'jpg'  => ['image/jpeg', 'image/pjpeg'],
            'jpeg' => ['image/jpeg', 'image/pjpeg'],
            'png'  => ['image/png'],
            'gif'  => ['image/gif'],
            'webp' => ['image/webp'],
        ];
    }
}

if (! function_exists('security_validate_image_upload')) {
    /**
     * Validate an uploaded image file.
     *
     * @param string      $tmpPath      Uploaded tmp file path
     * @param string      $originalName Original client filename (only extension is used)
     * @param int         $maxBytes     Maximum allowed size in bytes
     * @param string|null $error        Error message on failure
     * @param array       $extraExts    Extra extensions allowed beyond default image map (e.g. ['ico'])
     *
     * @return string|null lowercase safe extension, or null on failure
     */
    function security_validate_image_upload(string $tmpPath, string $originalName, int $maxBytes, ?string &$error = null, array $extraExts = []): ?string
    {
        $error = null;

        if ($tmpPath === '' || ! is_file($tmpPath)) {
            $error = 'Uploaded file is missing.';

            return null;
        }

        $size = @filesize($tmpPath);
        if ($size === false || $size <= 0) {
            $error = 'Uploaded file is empty.';

            return null;
        }
        if ($size > $maxBytes) {
            $error = 'File is too large (max ' . round($maxBytes / 1048576, 1) . ' MB).';

            return null;
        }

        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $map = security_image_mime_map();
        $allowed = array_merge(array_keys($map), $extraExts);

        if ($ext === '' || ! in_array($ext, $allowed, true)) {
            $error = 'Invalid file type. Allowed: ' . implode(', ', $allowed) . '.';

            return null;
        }

        // Detect real MIME from file contents.
        $mime = '';
        if (function_exists('finfo_open')) {
            $fi = @finfo_open(FILEINFO_MIME_TYPE);
            if ($fi) {
                $mime = (string) @finfo_file($fi, $tmpPath);
                @finfo_close($fi);
            }
        }
        if ($mime === '' && function_exists('mime_content_type')) {
            $mime = (string) @mime_content_type($tmpPath);
        }

        if (isset($map[$ext])) {
            if ($mime === '' || ! in_array(strtolower($mime), $map[$ext], true)) {
                $error = 'File content does not match its extension.';

                return null;
            }

            $info = @getimagesize($tmpPath);
            if ($info === false || empty($info[0]) || empty($info[1])) {
                $error = 'File is not a valid image.';

                return null;
            }
        } elseif ($ext === 'ico') {
            if ($mime !== '' && ! in_array(strtolower($mime), ['image/x-icon', 'image/vnd.microsoft.icon', 'image/ico', 'application/octet-stream'], true)) {
                $error = 'File content does not match its extension.';

                return null;
            }
        }

        return $ext;
    }
}

if (! function_exists('security_resolve_service_package')) {
    /**
     * Resolve a service package by name from the stored packages JSON.
     * Never trust client-supplied price.
     *
     * @param array<string, mixed> $service
     *
     * @return array{name: string, price: float}|null
     */
    function security_resolve_service_package(array $service, string $packageName): ?array
    {
        $packageName = trim($packageName);
        if ($packageName === '') {
            return null;
        }

        $raw = $service['packages'] ?? '';
        $packages = is_array($raw) ? $raw : json_decode((string) $raw, true);
        if (! is_array($packages) || $packages === []) {
            return null;
        }

        $needle = strtolower($packageName);

        foreach ($packages as $pkg) {
            if (! is_array($pkg) || ! isset($pkg['name'])) {
                continue;
            }
            $name = trim((string) $pkg['name']);
            if ($name === '') {
                continue;
            }
            if ($name === $packageName || strtolower($name) === $needle) {
                return [
                    'name'  => $name,
                    'price' => isset($pkg['price']) ? (float) $pkg['price'] : 0.0,
                ];
            }
        }

        return null;
    }
}

if (! function_exists('security_path_within_root')) {
    /**
     * Check a path is inside a root directory (boundary-safe, works on Windows and Linux).
     */
    function security_path_within_root(string $fullPath, string $rootPath): bool
    {
        $full = realpath($fullPath);
        $root = realpath($rootPath);

        if ($full === false || $root === false) {
            return false;
        }

        $full = rtrim(str_replace('\\', '/', $full), '/');
        $root = rtrim(str_replace('\\', '/', $root), '/');

        if (DIRECTORY_SEPARATOR === '\\') {
            $full = strtolower($full);
            $root = strtolower($root);
        }

        return $full === $root || str_starts_with($full, $root . '/');
    }
}

if (! function_exists('security_password_strong')) {
    /**
     * Minimum 8 characters with at least one letter and one number.
     */
    function security_password_strong(string $password): bool
    {
        if (strlen($password) < 8) {
            return false;
        }
        if (! preg_match('/[A-Za-z]/', $password)) {
            return false;
        }
        if (! preg_match('/[0-9]/', $password)) {
            return false;
        }

        return true;
    }
}

if (! function_exists('security_clean_html')) {
    /**
     * Whitelist-based HTML sanitizer for trusted admin content rendered in tool detail pages.
     */
    function security_clean_html(string $html): string
    {
        $allowed = '<p><br><strong><b><em><i><u><ul><ol><li><a><h2><h3><h4><h5><code><pre><blockquote><span><div><table><thead><tbody><tr><th><td><hr><img>';
        $clean   = strip_tags($html, $allowed);

        // Remove dangerous protocols and inline event handlers.
        $clean = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
        $clean = preg_replace('/(href|src)\s*=\s*(["\'])\s*(javascript|vbscript|data)\s*:[^"\']*\2/i', '$1="#"', $clean);
        $clean = preg_replace('/(href|src)\s*=\s*(javascript|vbscript|data):[^\s>]*/i', '$1="#"', $clean);

        return (string) $clean;
    }
}
