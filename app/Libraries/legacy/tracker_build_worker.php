<?php

/**
 * CLI worker that builds the Mobile Tracker APK with an injected base URL and
 * enrollment key. Started in the background by tracker_build_start().
 *
 * Usage: php tracker_build_worker.php <base_url> <enroll_key>
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

$root       = dirname(__DIR__, 3);
$workRoot   = $root . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'tracker_build';
$statusFile = $workRoot . DIRECTORY_SEPARATOR . 'status.json';
$logFile    = $workRoot . DIRECTORY_SEPARATOR . 'build.log';
$lockFile   = $workRoot . DIRECTORY_SEPARATOR . 'build.lock';
$workDir    = '';

if (! is_dir($workRoot)) {
    @mkdir($workRoot, 0775, true);
}

$lockFh = @fopen($lockFile, 'c+');
if ($lockFh === false || ! @flock($lockFh, LOCK_EX | LOCK_NB)) {
    // Another build is already running.
    exit(0);
}

$startedTs = time();
$baseUrl   = rtrim(trim((string) ($argv[1] ?? '')), '/');
$enrollKey = trim((string) ($argv[2] ?? ''));
$isWin     = DIRECTORY_SEPARATOR === '\\';

function w_log(string $msg): void
{
    global $logFile;
    @file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . '] ' . $msg . "\n", FILE_APPEND | LOCK_EX);
}

function w_status(string $state, string $message, array $extra = []): void
{
    global $statusFile, $startedTs, $baseUrl;

    $done = in_array($state, ['success', 'error'], true);
    $data = array_merge([
        'state'       => $state,
        'message'     => $message,
        'base_url'    => $baseUrl,
        'started_at'  => date('Y-m-d H:i:s', $startedTs),
        'started_ts'  => $startedTs,
        'finished_at' => $done ? date('Y-m-d H:i:s') : null,
        'duration'    => $done ? (time() - $startedTs) : null,
        'apk_size'    => null,
        'apk_mtime'   => null,
        'log_tail'    => '',
    ], $extra);

    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json === false) {
        return;
    }

    $tmp = $statusFile . '.tmp';
    @file_put_contents($tmp, $json, LOCK_EX);
    if (DIRECTORY_SEPARATOR === '\\' && is_file($statusFile)) {
        @unlink($statusFile);
    }
    if (! @rename($tmp, $statusFile)) {
        @file_put_contents($statusFile, $json, LOCK_EX);
        @unlink($tmp);
    }
}

function w_tail(string $file, int $lines = 60): string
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

function w_remove_dir(string $dir): void
{
    if (! is_dir($dir)) {
        return;
    }

    try {
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $item) {
            $path = $item->getPathname();
            if ($item->isDir() && ! $item->isLink()) {
                @rmdir($path);
            } else {
                @unlink($path);
            }
        }
    } catch (Throwable $e) {
        // Best effort cleanup.
    }
    @rmdir($dir);
}

function w_copy_dir(string $src, string $dst): void
{
    $skipDirs  = ['.gradle', 'build', '.idea', '.git', '.cxx', 'captures'];
    $skipFiles = ['local.properties', '.DS_Store'];

    if (! is_dir($dst) && ! @mkdir($dst, 0775, true) && ! is_dir($dst)) {
        throw new RuntimeException('Could not create directory: ' . $dst);
    }

    $items = scandir($src);
    if ($items === false) {
        throw new RuntimeException('Could not read directory: ' . $src);
    }

    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $from = $src . DIRECTORY_SEPARATOR . $item;
        $to   = $dst . DIRECTORY_SEPARATOR . $item;

        if (is_dir($from)) {
            if (in_array($item, $skipDirs, true)) {
                continue;
            }
            w_copy_dir($from, $to);
            continue;
        }

        if (in_array($item, $skipFiles, true) || str_ends_with($item, '.iml')) {
            continue;
        }

        if (! @copy($from, $to)) {
            throw new RuntimeException('Could not copy file: ' . $item);
        }
    }
}

function w_finish(string $state, string $message, array $extra = [], int $code = 0): void
{
    global $workDir;

    if ($workDir !== '' && is_dir($workDir)) {
        w_remove_dir($workDir);
    }

    w_status($state, $message, $extra);
    exit($code);
}

w_log('=== APK build started for ' . $baseUrl . ' ===');
w_status('running', 'Preparing APK build...');

// ---- Validate inputs -------------------------------------------------------
if (! preg_match('#^https?://[A-Za-z0-9](?:[A-Za-z0-9.\-]*[A-Za-z0-9])?(?::\d{1,5})?(?:/[A-Za-z0-9._~\-/]*)?$#', $baseUrl) || strlen($baseUrl) > 200) {
    w_finish('error', 'Invalid base URL supplied to the APK builder.', [], 1);
}
if (! preg_match('/^[A-Za-z0-9\-_]{8,64}$/', $enrollKey)) {
    w_finish('error', 'Invalid enrollment key supplied to the APK builder.', [], 1);
}

// ---- Check Android source --------------------------------------------------
$sourceDir = $root . DIRECTORY_SEPARATOR . 'mobile-tracker-app';
if (! is_dir($sourceDir) || (! is_file($sourceDir . DIRECTORY_SEPARATOR . 'gradlew.bat') && ! is_file($sourceDir . DIRECTORY_SEPARATOR . 'gradlew'))) {
    w_finish(
        'error',
        "Android source folder 'mobile-tracker-app' was not found on the server. Upload the mobile-tracker-app folder (next to app/) to enable server-side APK generation.",
        [],
        1
    );
}

// ---- Check toolchain -------------------------------------------------------
if (! function_exists('proc_open')) {
    w_finish('error', 'PHP proc_open() is disabled on the server; it is required to run the Android build.', [], 1);
}

$javaHome = trim((string) getenv('JAVA_HOME'));
$javaOk   = $javaHome !== '' && is_dir($javaHome);
if (! $javaOk && function_exists('exec')) {
    $out = [];
    $rc  = 1;
    @exec($isWin ? 'where java 2>NUL' : 'command -v java 2>/dev/null', $out, $rc);
    $javaOk = $rc === 0 && ! empty($out);
}
if (! $javaOk && $javaHome === '' && ! function_exists('exec')) {
    // Let Gradle report the exact error if we cannot probe the PATH.
    $javaOk = true;
}
if (! $javaOk) {
    w_finish('error', 'Java 17 (JDK) was not found on the server. Install OpenJDK 17 and set JAVA_HOME (or add java to PATH), then try again.', [], 1);
}

$sdkDir = '';
foreach (['ANDROID_HOME', 'ANDROID_SDK_ROOT'] as $envKey) {
    $v = trim((string) getenv($envKey));
    if ($v !== '' && is_dir($v)) {
        $sdkDir = $v;
        break;
    }
}
if ($sdkDir === '') {
    $lp = $sourceDir . DIRECTORY_SEPARATOR . 'local.properties';
    if (is_file($lp)) {
        foreach (file($lp, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
            if (preg_match('/^\s*sdk\.dir\s*=\s*(.+)$/', $line, $m)) {
                $cand = trim($m[1]);
                $cand = str_replace(['\\\\', '\\:', '\\='], ['\\', ':', '='], $cand);
                if ($cand !== '' && is_dir($cand)) {
                    $sdkDir = $cand;
                }
                break;
            }
        }
    }
}
if ($sdkDir === '') {
    w_finish(
        'error',
        'Android SDK was not found on the server. Set ANDROID_HOME (or ANDROID_SDK_ROOT) to an installed Android SDK containing platform android-36 and build-tools, then try again.',
        [],
        1
    );
}

// ---- Copy source into an isolated build workspace --------------------------
$workDir = $workRoot . DIRECTORY_SEPARATOR . 'work';
if (is_dir($workDir)) {
    w_remove_dir($workDir);
}

w_log('Copying Android source into build workspace...');
w_status('running', 'Copying Android source files...');
try {
    w_copy_dir($sourceDir, $workDir);
} catch (Throwable $e) {
    w_finish('error', 'Failed to prepare build workspace: ' . $e->getMessage(), ['log_tail' => w_tail($logFile, 40)], 1);
}

// ---- Inject BASE_URL + ENROLL_KEY ------------------------------------------
$cfgFile = $workDir . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'main'
    . DIRECTORY_SEPARATOR . 'java' . DIRECTORY_SEPARATOR . 'com' . DIRECTORY_SEPARATOR . 'nurlab'
    . DIRECTORY_SEPARATOR . 'devicecare' . DIRECTORY_SEPARATOR . 'TrackerConfig.java';
if (! is_file($cfgFile)) {
    w_finish('error', 'TrackerConfig.java was not found in the Android source. Re-upload the mobile-tracker-app folder.', [], 1);
}

$javaSrc = (string) file_get_contents($cfgFile);
$escBase = addcslashes($baseUrl, "\\\"");
$escKey  = addcslashes($enrollKey, "\\\"");

$javaNew = preg_replace(
    '/public\s+static\s+final\s+String\s+BASE_URL\s*=\s*"[^"]*";/',
    'public static final String BASE_URL = "' . $escBase . '";',
    $javaSrc,
    1,
    $c1
);
$javaNew = preg_replace(
    '/public\s+static\s+final\s+String\s+ENROLL_KEY\s*=\s*"[^"]*";/',
    'public static final String ENROLL_KEY = "' . $escKey . '";',
    (string) $javaNew,
    1,
    $c2
);
if ((int) $c1 !== 1 || (int) $c2 !== 1) {
    w_finish('error', 'Could not inject Base URL / enrollment key into TrackerConfig.java.', [], 1);
}
if (@file_put_contents($cfgFile, (string) $javaNew) === false) {
    w_finish('error', 'Could not write TrackerConfig.java in the build workspace.', [], 1);
}
w_log('Injected BASE_URL=' . $baseUrl . ' and enrollment key into TrackerConfig.java');

// Write local.properties pointing at the server SDK.
if (@file_put_contents($workDir . DIRECTORY_SEPARATOR . 'local.properties', 'sdk.dir=' . str_replace('\\', '/', $sdkDir) . "\n") === false) {
    w_finish('error', 'Could not write local.properties in the build workspace.', [], 1);
}

// ---- Run Gradle ------------------------------------------------------------
if ($isWin) {
    $cmd = ['cmd', '/c', 'gradlew.bat', 'assembleDebug', '--no-daemon', '--console=plain'];
} else {
    $cmd = ['bash', './gradlew', 'assembleDebug', '--no-daemon', '--console=plain'];
}

w_log('Running Gradle: ' . implode(' ', $cmd));
w_status('running', 'Running Gradle build (this can take a few minutes)...');

// Use a writable Gradle home. Prefer the existing ~/.gradle when writable
// (fast warm cache), otherwise keep the cache inside writable/tracker_build.
$gradleHome = '';
$home       = (string) (getenv('HOME') ?: getenv('USERPROFILE') ?: '');
if ($home !== '') {
    $cand = rtrim($home, '/\\') . DIRECTORY_SEPARATOR . '.gradle';
    if (is_dir($cand) && is_writable($cand)) {
        $gradleHome = $cand;
    }
}
if ($gradleHome === '') {
    $gradleHome = $workRoot . DIRECTORY_SEPARATOR . 'gradle_home';
    if (! is_dir($gradleHome)) {
        @mkdir($gradleHome, 0775, true);
    }
}
$androidUserHome = $workRoot . DIRECTORY_SEPARATOR . 'android_home';
if (! is_dir($androidUserHome)) {
    @mkdir($androidUserHome, 0775, true);
}

$env = getenv();
if (! is_array($env)) {
    $env = [];
}
$env['GRADLE_USER_HOME']  = $gradleHome;
$env['ANDROID_HOME']      = $sdkDir;
$env['ANDROID_SDK_ROOT']  = $sdkDir;
$env['ANDROID_USER_HOME'] = $androidUserHome;

$descriptors = [
    0 => ['file', $isWin ? 'NUL' : '/dev/null', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];

$proc = @proc_open($cmd, $descriptors, $pipes, $workDir, $env);
if (! is_resource($proc)) {
    w_finish('error', 'Failed to start the Gradle build process.', ['log_tail' => w_tail($logFile, 40)], 1);
}

stream_set_blocking($pipes[1], false);
stream_set_blocking($pipes[2], false);

$timeout  = 900; // 15 minutes
$exitCode = null;

while (true) {
    $read   = [$pipes[1], $pipes[2]];
    $write  = null;
    $except = null;
    @stream_select($read, $write, $except, 0, 200000);

    foreach ([$pipes[1], $pipes[2]] as $p) {
        $chunk = @stream_get_contents($p);
        if ($chunk !== false && $chunk !== '') {
            @file_put_contents($logFile, $chunk, FILE_APPEND | LOCK_EX);
        }
    }

    $st = proc_get_status($proc);
    if (! $st['running']) {
        $exitCode = $st['exitcode'];
        break;
    }

    if ((time() - $startedTs) > $timeout) {
        w_log('Build timed out after ' . $timeout . ' seconds. Terminating Gradle...');
        if ($isWin && function_exists('exec')) {
            @exec('taskkill /F /T /PID ' . (int) $st['pid'] . ' >NUL 2>&1');
        }
        @proc_terminate($proc);
        usleep(500000);
        $exitCode = -1;
        break;
    }
}

// Drain remaining output and close the process.
foreach ([$pipes[1], $pipes[2]] as $p) {
    $chunk = @stream_get_contents($p);
    if ($chunk !== false && $chunk !== '') {
        @file_put_contents($logFile, $chunk, FILE_APPEND | LOCK_EX);
    }
    if (is_resource($p)) {
        @fclose($p);
    }
}
$closeCode = @proc_close($proc);
if (($exitCode === null || $exitCode === -1) && $closeCode >= 0) {
    $exitCode = $closeCode;
}

if ($exitCode !== 0) {
    $tail = w_tail($logFile, 80);
    $msg  = 'APK build failed (Gradle exit code ' . (int) $exitCode . ').';
    if (stripos($tail, 'Unable to locate a Java Runtime') !== false || stripos($tail, 'JAVA_HOME') !== false) {
        $msg .= ' Java 17 (JDK) is required on the server.';
    } elseif (stripos($tail, 'SDK location not found') !== false) {
        $msg .= ' Android SDK location was not found on the server.';
    } elseif (stripos($tail, 'Could not resolve') !== false || stripos($tail, 'UnknownHostException') !== false) {
        $msg .= ' The server could not download Gradle dependencies (check outbound internet access).';
    }
    w_finish('error', $msg, ['log_tail' => $tail], 1);
}

// ---- Publish APK (replace old one) -----------------------------------------
$built = $workDir . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'build' . DIRECTORY_SEPARATOR . 'outputs'
    . DIRECTORY_SEPARATOR . 'apk' . DIRECTORY_SEPARATOR . 'debug' . DIRECTORY_SEPARATOR . 'app-debug.apk';
if (! is_file($built) || filesize($built) < 100000) {
    w_finish('error', 'Gradle finished but the APK output was not found.', ['log_tail' => w_tail($logFile, 40)], 1);
}

$downloadsDir = $root . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'downloads';
if (! is_dir($downloadsDir) && ! @mkdir($downloadsDir, 0755, true) && ! is_dir($downloadsDir)) {
    w_finish('error', 'Could not create public/downloads directory.', [], 1);
}

$target = $downloadsDir . DIRECTORY_SEPARATOR . 'mobile-tracker.apk';
$tmp    = $downloadsDir . DIRECTORY_SEPARATOR . '.mobile-tracker.apk.tmp';
if (is_file($tmp)) {
    @unlink($tmp);
}
if (! @copy($built, $tmp)) {
    w_finish('error', 'Could not copy the built APK into public/downloads.', [], 1);
}

$removed = 0;
foreach (glob($downloadsDir . DIRECTORY_SEPARATOR . 'mobile-tracker*.apk') ?: [] as $old) {
    if (is_file($old) && @unlink($old)) {
        $removed++;
    }
}
if (is_file($target)) {
    @unlink($target);
}
if (! @rename($tmp, $target)) {
    if (! @copy($tmp, $target)) {
        @unlink($tmp);
        w_finish('error', 'Could not publish the new APK to public/downloads.', [], 1);
    }
    @unlink($tmp);
}
@chmod($target, 0644);

$size = (int) filesize($target);
$mb   = round($size / 1048576, 2);
w_log('Published ' . $target . ' (' . $size . ' bytes). Removed ' . $removed . ' old APK file(s).');

w_finish(
    'success',
    'APK generated successfully (' . $mb . ' MB) for ' . $baseUrl . '. The old APK was replaced.',
    [
        'apk_size'  => $size,
        'apk_mtime' => date('Y-m-d H:i:s', (int) filemtime($target)),
        'log_tail'  => w_tail($logFile, 25),
    ],
    0
);
