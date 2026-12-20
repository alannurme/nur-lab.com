<?php

/**
 * Server-side APK builder helpers for the Mobile Tracker Android app.
 *
 * The admin panel can trigger a build that injects the current site's base URL
 * and enrollment key into the Android source (mobile-tracker-app/), runs the
 * Gradle wrapper in a background CLI process and publishes the result to
 * public/downloads/mobile-tracker.apk (replacing any previous APK).
 */

if (! function_exists('tracker_build_root')) {
    function tracker_build_root(): string
    {
        // app/Libraries/legacy -> project root
        return dirname(__DIR__, 3);
    }
}

if (! function_exists('tracker_build_source_dir')) {
    function tracker_build_source_dir(): string
    {
        return tracker_build_root() . DIRECTORY_SEPARATOR . 'mobile-tracker-app';
    }
}

if (! function_exists('tracker_build_work_root')) {
    function tracker_build_work_root(): string
    {
        return tracker_build_root() . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'tracker_build';
    }
}

if (! function_exists('tracker_build_status_file')) {
    function tracker_build_status_file(): string
    {
        return tracker_build_work_root() . DIRECTORY_SEPARATOR . 'status.json';
    }
}

if (! function_exists('tracker_build_log_file')) {
    function tracker_build_log_file(): string
    {
        return tracker_build_work_root() . DIRECTORY_SEPARATOR . 'build.log';
    }
}

if (! function_exists('tracker_build_lock_file')) {
    function tracker_build_lock_file(): string
    {
        return tracker_build_work_root() . DIRECTORY_SEPARATOR . 'build.lock';
    }
}

if (! function_exists('tracker_build_worker_path')) {
    function tracker_build_worker_path(): string
    {
        return __DIR__ . DIRECTORY_SEPARATOR . 'tracker_build_worker.php';
    }
}

if (! function_exists('tracker_build_output_path')) {
    function tracker_build_output_path(): string
    {
        return tracker_build_root() . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'downloads' . DIRECTORY_SEPARATOR . 'mobile-tracker.apk';
    }
}

if (! function_exists('tracker_build_validate_base_url')) {
    function tracker_build_validate_base_url(string $url): bool
    {
        $url = trim($url);
        if ($url === '' || strlen($url) > 200) {
            return false;
        }

        return (bool) preg_match('#^https?://[A-Za-z0-9](?:[A-Za-z0-9.\-]*[A-Za-z0-9])?(?::\d{1,5})?(?:/[A-Za-z0-9._~\-/]*)?$#', $url);
    }
}

if (! function_exists('tracker_build_validate_key')) {
    function tracker_build_validate_key(string $key): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9\-_]{8,64}$/', $key);
    }
}

if (! function_exists('tracker_build_php_binary')) {
    /**
     * Locate a PHP CLI binary. Under php-fpm/mod_php PHP_BINARY may point to
     * the web SAPI binary, so prefer the CLI binary next to it.
     */
    function tracker_build_php_binary(): string
    {
        $env = trim((string) getenv('TRACKER_PHP_BIN'));
        if ($env !== '' && is_file($env)) {
            return $env;
        }

        $isWin = DIRECTORY_SEPARATOR === '\\';
        $candidates = [];

        if (defined('PHP_BINDIR') && PHP_BINDIR) {
            $candidates[] = PHP_BINDIR . DIRECTORY_SEPARATOR . ($isWin ? 'php.exe' : 'php');
            $candidates[] = PHP_BINDIR . DIRECTORY_SEPARATOR . 'php-cli';
        }
        if (PHP_SAPI === 'cli' && defined('PHP_BINARY') && PHP_BINARY) {
            $candidates[] = PHP_BINARY;
        }
        if ($isWin) {
            $candidates[] = 'C:\\xampp\\php\\php.exe';
        } else {
            $candidates[] = '/usr/bin/php';
            $candidates[] = '/usr/local/bin/php';
        }

        foreach ($candidates as $cand) {
            if ($cand !== '' && is_file($cand)) {
                return $cand;
            }
        }

        if (defined('PHP_BINARY') && PHP_BINARY) {
            $base = strtolower(basename(PHP_BINARY));
            if (str_contains($base, 'php') && ! str_contains($base, 'fpm') && ! str_contains($base, 'cgi')) {
                return PHP_BINARY;
            }
        }

        return '';
    }
}

if (! function_exists('tracker_build_tail')) {
    function tracker_build_tail(string $file, int $lines = 60): string
    {
        if (! is_file($file)) {
            return '';
        }

        $size = @filesize($file);
        $fh   = @fopen($file, 'rb');
        if ($fh === false) {
            return '';
        }
        if ($size && $size > 24000) {
            @fseek($fh, -24000, SEEK_END);
        }
        $data = (string) stream_get_contents($fh);
        fclose($fh);

        $arr = preg_split('/\r\n|\r|\n/', $data) ?: [];
        $out = trim(implode("\n", array_slice($arr, -$lines)));

        return function_exists('mb_substr') ? mb_substr($out, -8000) : substr($out, -8000);
    }
}

if (! function_exists('tracker_build_read_status')) {
    function tracker_build_read_status(): array
    {
        $default = [
            'state'       => 'idle',
            'message'     => '',
            'base_url'    => '',
            'started_at'  => null,
            'started_ts'  => 0,
            'finished_at' => null,
            'duration'    => null,
            'apk_size'    => null,
            'apk_mtime'   => null,
            'log_tail'    => '',
        ];

        $file = tracker_build_status_file();
        if (! is_file($file)) {
            return $default;
        }

        $decoded = json_decode((string) @file_get_contents($file), true);
        if (! is_array($decoded)) {
            return $default;
        }

        return array_merge($default, $decoded);
    }
}

if (! function_exists('tracker_build_write_status')) {
    function tracker_build_write_status(array $status): void
    {
        $dir = tracker_build_work_root();
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $file = tracker_build_status_file();
        $json = json_encode($status, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if ($json === false) {
            return;
        }

        $tmp = $file . '.tmp';
        @file_put_contents($tmp, $json, LOCK_EX);
        if (DIRECTORY_SEPARATOR === '\\' && is_file($file)) {
            @unlink($file);
        }
        if (! @rename($tmp, $file)) {
            @file_put_contents($file, $json, LOCK_EX);
            @unlink($tmp);
        }
    }
}

if (! function_exists('tracker_build_lock_held')) {
    function tracker_build_lock_held(): bool
    {
        $file = tracker_build_lock_file();
        if (! is_file($file)) {
            return false;
        }

        $fh = @fopen($file, 'c+');
        if ($fh === false) {
            return false;
        }

        $got = @flock($fh, LOCK_EX | LOCK_NB);
        if ($got) {
            @flock($fh, LOCK_UN);
            fclose($fh);

            return false;
        }

        fclose($fh);

        return true;
    }
}

if (! function_exists('tracker_build_public_status')) {
    function tracker_build_public_status(): array
    {
        $status = tracker_build_read_status();
        $held   = tracker_build_lock_held();

        if (($status['state'] ?? '') === 'running' && ! $held) {
            $age = time() - (int) ($status['started_ts'] ?? 0);
            if ($age > 3) {
                $status['state']    = 'error';
                $status['message']  = 'APK build stopped unexpectedly. Check the build log and try again.';
                $status['log_tail'] = tracker_build_tail(tracker_build_log_file(), 80);
                tracker_build_write_status($status);
            }
        }

        $apk    = tracker_build_output_path();
        $exists = is_file($apk);
        $source = tracker_build_source_dir();

        $base = '';
        if (function_exists('base_url')) {
            $base = rtrim((string) base_url(), '/');
        } elseif (defined('SITE_URL')) {
            $base = SITE_URL;
        }

        $status['running']          = $held || (($status['state'] ?? '') === 'running');
        $status['apk_exists']       = $exists;
        $status['apk_size']         = $exists ? (int) filesize($apk) : null;
        $status['apk_size_mb']      = $exists ? round(filesize($apk) / 1048576, 2) : null;
        $status['apk_mtime']        = $exists ? date('d M Y, h:i A', (int) filemtime($apk)) : null;
        $status['apk_url']          = $base !== '' ? $base . '/downloads/mobile-tracker.apk' : '/downloads/mobile-tracker.apk';
        $status['source_available'] = is_dir($source) && (is_file($source . DIRECTORY_SEPARATOR . 'gradlew.bat') || is_file($source . DIRECTORY_SEPARATOR . 'gradlew'));
        $status['php_cli_available'] = tracker_build_php_binary() !== '';

        return $status;
    }
}

if (! function_exists('tracker_build_start')) {
    /**
     * Start a background APK build. Returns ['success' => bool, 'message' => string, 'status' => int].
     */
    function tracker_build_start(string $baseUrl, string $enrollKey): array
    {
        $baseUrl = rtrim(trim($baseUrl), '/');
        if (! tracker_build_validate_base_url($baseUrl)) {
            return ['success' => false, 'status' => 422, 'message' => 'Invalid base URL for APK build: ' . $baseUrl];
        }
        if (! tracker_build_validate_key($enrollKey)) {
            return ['success' => false, 'status' => 422, 'message' => 'Invalid enrollment key. Use 8-64 letters, numbers, - or _.'];
        }

        $source = tracker_build_source_dir();
        if (! is_dir($source) || (! is_file($source . DIRECTORY_SEPARATOR . 'gradlew.bat') && ! is_file($source . DIRECTORY_SEPARATOR . 'gradlew'))) {
            return [
                'success' => false,
                'status'  => 422,
                'message' => "Android source folder 'mobile-tracker-app' was not found on the server. Upload the mobile-tracker-app folder (next to app/) to enable APK generation.",
            ];
        }

        $workRoot = tracker_build_work_root();
        if (! is_dir($workRoot) && ! @mkdir($workRoot, 0775, true) && ! is_dir($workRoot)) {
            return ['success' => false, 'status' => 500, 'message' => 'Could not create writable/tracker_build directory on the server.'];
        }
        if (! is_writable($workRoot)) {
            return ['success' => false, 'status' => 500, 'message' => 'writable/tracker_build is not writable by the web server.'];
        }

        $prev = tracker_build_read_status();
        if (($prev['state'] ?? '') === 'running' && (time() - (int) ($prev['started_ts'] ?? 0)) < 60) {
            return ['success' => false, 'status' => 409, 'message' => 'An APK build is already in progress. Please wait for it to finish.'];
        }
        if (tracker_build_lock_held()) {
            return ['success' => false, 'status' => 409, 'message' => 'An APK build is already in progress. Please wait for it to finish.'];
        }

        $php = tracker_build_php_binary();
        if ($php === '') {
            return ['success' => false, 'status' => 500, 'message' => 'PHP CLI binary was not found on the server. Set the TRACKER_PHP_BIN environment variable to your PHP CLI path.'];
        }
        if (! function_exists('popen') && ! function_exists('exec') && ! function_exists('proc_open')) {
            return ['success' => false, 'status' => 500, 'message' => 'PHP shell functions (popen/exec/proc_open) are disabled on the server, so the APK build cannot be started.'];
        }

        $now = time();
        tracker_build_write_status([
            'state'       => 'running',
            'message'     => 'APK build queued...',
            'base_url'    => $baseUrl,
            'started_at'  => date('Y-m-d H:i:s', $now),
            'started_ts'  => $now,
            'finished_at' => null,
            'duration'    => null,
            'apk_size'    => null,
            'apk_mtime'   => null,
            'log_tail'    => '',
        ]);
        @file_put_contents(tracker_build_log_file(), '');

        $log = tracker_build_log_file();
        $cmd = escapeshellarg($php) . ' ' . escapeshellarg(tracker_build_worker_path()) . ' ' . escapeshellarg($baseUrl) . ' ' . escapeshellarg($enrollKey);

        $spawned = false;
        if (DIRECTORY_SEPARATOR === '\\') {
            if (function_exists('popen')) {
                $handle = @popen('start "" /B ' . $cmd . ' > NUL 2>&1', 'r');
                if (is_resource($handle)) {
                    @pclose($handle);
                    $spawned = true;
                }
            }
            if (! $spawned && function_exists('exec')) {
                @exec('start "" /B ' . $cmd . ' > NUL 2>&1');
                $spawned = true;
            }
            if (! $spawned && function_exists('proc_open')) {
                $proc = @proc_open($cmd . ' > NUL 2>&1', [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
                if (is_resource($proc)) {
                    foreach ($pipes as $p) {
                        if (is_resource($p)) {
                            fclose($p);
                        }
                    }
                    @proc_close($proc);
                    $spawned = true;
                }
            }
        } else {
            if (function_exists('exec')) {
                @exec('nohup ' . $cmd . ' > /dev/null 2>&1 &');
                $spawned = true;
            } elseif (function_exists('popen')) {
                $handle = @popen('nohup ' . $cmd . ' > /dev/null 2>&1 &', 'r');
                if (is_resource($handle)) {
                    @pclose($handle);
                    $spawned = true;
                }
            }
        }

        if (! $spawned) {
            tracker_build_write_status([
                'state'       => 'error',
                'message'     => 'Could not start the background APK build process on the server.',
                'base_url'    => $baseUrl,
                'started_at'  => date('Y-m-d H:i:s', $now),
                'started_ts'  => $now,
                'finished_at' => date('Y-m-d H:i:s'),
                'duration'    => 0,
                'log_tail'    => '',
            ]);

            return ['success' => false, 'status' => 500, 'message' => 'Could not start the background APK build process on the server.'];
        }

        return ['success' => true, 'status' => 200, 'message' => 'APK build started. This usually takes 1-3 minutes on the first build.'];
    }
}
