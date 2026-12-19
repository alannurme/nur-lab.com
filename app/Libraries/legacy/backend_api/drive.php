<?php
require_once dirname(__DIR__) . '/bootstrap.php';
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Admin-only endpoint. Do not redirect for AJAX/download requests; return 403 directly.
$isDriveAdmin = isset($_SESSION['user_id'], $_SESSION['role']) && $_SESSION['role'] === 'admin';
if (!$isDriveAdmin) {
    http_response_code(403);
    if ($action === 'download_file') {
        exit('Forbidden');
    }
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Forbidden']);
    exit;
}

// Capture session data we need, then release the session lock immediately.
// Long-running actions (sync, search, etc.) must never block other admin pages.
$current_user_id = $_SESSION['user_id'] ?? 1;
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}


$db = new Database();
$conn = $db->getConnection();

// Only set JSON content-type for non-streaming / non-redirect actions
if (!in_array($action, ['download_file', 'oauth_start', 'oauth_callback'], true)) {
    header('Content-Type: application/json');
}



// Format file size
function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}

function clearDriveCache($id) {
    if (isset($_SESSION)) {
        foreach (array_keys($_SESSION) as $key) {
            if (strpos($key, "drive_cache_{$id}_") === 0) {
                unset($_SESSION[$key]);
            }
        }
    }
}

/* ===================== Sync status helpers ===================== */
function driveSyncDir() {
    $base = defined('WRITEPATH') ? rtrim(WRITEPATH, '/\\') : dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'writable';
    $dir = $base . DIRECTORY_SEPARATOR . 'drive_sync';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    return $dir;
}

function driveSyncStatusFile($drive_id) {
    return driveSyncDir() . DIRECTORY_SEPARATOR . 'drive_' . intval($drive_id) . '.json';
}

function readSyncStatus($drive_id) {
    $file = driveSyncStatusFile($drive_id);
    if (!is_file($file)) {
        return ['status' => 'idle'];
    }
    $raw = @file_get_contents($file);
    $data = $raw !== false ? json_decode($raw, true) : null;
    if (!is_array($data)) {
        return ['status' => 'idle'];
    }
    if (($data['status'] ?? '') === 'running' && (time() - intval($data['started_at'] ?? 0)) > 900) {
        $data['status'] = 'error';
        $data['message'] = 'Sync timed out.';
    }
    return $data;
}

function writeSyncStatus($drive_id, array $data) {
    @file_put_contents(driveSyncStatusFile($drive_id), json_encode($data), LOCK_EX);
}

function claimSync($drive_id) {
    $file = driveSyncStatusFile($drive_id);
    $fp = @fopen($file, 'c+');
    if (!$fp) {
        return true;
    }
    if (!flock($fp, LOCK_EX)) {
        fclose($fp);
        return true;
    }
    $raw = stream_get_contents($fp);
    $cur = $raw !== '' ? json_decode($raw, true) : null;
    if (is_array($cur) && ($cur['status'] ?? '') === 'running' && (time() - intval($cur['started_at'] ?? 0)) < 900) {
        flock($fp, LOCK_UN);
        fclose($fp);
        return false;
    }
    $data = [
        'status' => 'running',
        'phase' => 'scanning',
        'started_at' => time(),
        'count' => 0,
        'message' => 'Scanning files...',
    ];
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($data));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return true;
}

/* ===================== Path / scan helpers ===================== */
function normalizeDriveRoot($root) {
    $root = str_replace('\\', '/', (string) $root);
    $root = rtrim($root, '/');
    if (preg_match('#^[A-Za-z]:$#', $root)) {
        $root .= '/';
    }
    return $root;
}

function normalizeDriveRelPath($path) {
    $parent = '/' . trim(str_replace('\\', '/', (string) $path), '/');
    return ($parent === '//') ? '/' : $parent;
}

function isPathInsideRoot($realPath, $realRoot) {
    if ($realPath === false || $realRoot === false) {
        return false;
    }
    $normReal = rtrim(str_replace('\\', '/', $realPath), '/');
    $normRoot = rtrim(str_replace('\\', '/', $realRoot), '/');
    if (strcasecmp($normReal, $normRoot) === 0) {
        return true;
    }
    return stripos($normReal, $normRoot . '/') === 0;
}

function resolveNetworkDir($root, $relPath) {
    $rootNorm = normalizeDriveRoot($root);
    $realRoot = realpath($rootNorm);
    if ($realRoot === false) {
        return false;
    }
    $parent = normalizeDriveRelPath($relPath);
    $candidate = $realRoot;
    if ($parent !== '/') {
        $candidate = rtrim($realRoot, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($parent, '/'));
    }
    $real = realpath($candidate);
    if ($real === false || !is_dir($real) || !isPathInsideRoot($real, $realRoot)) {
        return false;
    }
    return $real;
}

function isIgnoredDriveDir($name) {
    $lower = strtolower($name);
    return in_array($lower, ['$recycle.bin', 'system volume information', 'recycler'], true);
}

function buildFileRow($drive_id, $fullDir, $item, $parentPath, $stat = null) {
    $itemPath = rtrim($fullDir, '/\\') . DIRECTORY_SEPARATOR . $item;
    if ($stat === null) {
        $stat = @stat($itemPath);
    }
    $isDir = ($stat !== false) ? (($stat['mode'] & 0170000) === 0040000) : is_dir($itemPath);
    $relPath = rtrim($parentPath, '/') . '/' . $item;
    $size = '—';
    $modified = '—';
    if ($stat !== false) {
        $size = $isDir ? '—' : formatBytes($stat['size']);
        $modified = date('Y-m-d H:i:s', $stat['mtime']);
    }
    return [
        'drive_id' => $drive_id,
        'name' => $item,
        'path' => $relPath,
        'is_dir' => $isDir ? 1 : 0,
        'size' => $size,
        'modified' => $modified,
        'parent_path' => $parentPath,
    ];
}

function sortFileRows(array $rows) {
    usort($rows, function ($a, $b) {
        if ($a['is_dir'] !== $b['is_dir']) {
            return $b['is_dir'] - $a['is_dir'];
        }
        return strcasecmp($a['name'], $b['name']);
    });
    return $rows;
}

function scanNetworkDirShallow($drive_id, $root, $parentPath) {
    $fullDir = resolveNetworkDir($root, $parentPath);
    if ($fullDir === false) {
        throw new Exception("Folder does not exist or is not accessible: $parentPath");
    }
    $scan = @scandir($fullDir);
    if (!is_array($scan)) {
        throw new Exception("Unable to read folder: $parentPath");
    }
    $rows = [];
    foreach ($scan as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $stat = @stat(rtrim($fullDir, '/\\') . DIRECTORY_SEPARATOR . $item);
        $isDir = ($stat !== false) ? (($stat['mode'] & 0170000) === 0040000) : false;
        if ($isDir && isIgnoredDriveDir($item)) {
            continue;
        }
        $rows[] = buildFileRow($drive_id, $fullDir, $item, $parentPath, $stat);
    }
    return sortFileRows($rows);
}

function scanFtpDirShallow($drive, $parentPath) {
    $config = json_decode($drive['config'], true) ?: [];
    $host = $config['host'] ?? '';
    $port = intval($config['port'] ?? 21);
    $user = $config['user'] ?? 'anonymous';
    $pass = $config['pass'] ?? '';
    $conn_id = @ftp_connect($host, $port, 15);
    if (!$conn_id || !@ftp_login($conn_id, $user, $pass)) {
        throw new Exception("FTP Connection/Authentication failure.");
    }
    ftp_pasv($conn_id, true);
    $raw_list = @ftp_mlsd($conn_id, $parentPath);
    ftp_close($conn_id);
    if ($raw_list === false) {
        throw new Exception("Unable to list FTP folder: $parentPath");
    }
    $drive_id = intval($drive['id']);
    $rows = [];
    foreach ($raw_list as $file) {
        $name = $file['name'] ?? '';
        if ($name === '' || $name === '.' || $name === '..') {
            continue;
        }
        $isDir = (($file['type'] ?? '') === 'dir');
        if ($isDir && isIgnoredDriveDir($name)) {
            continue;
        }
        $rows[] = [
            'drive_id' => $drive_id,
            'name' => $name,
            'path' => rtrim($parentPath, '/') . '/' . $name,
            'is_dir' => $isDir ? 1 : 0,
            'size' => $isDir ? '—' : formatBytes($file['size'] ?? 0),
            'modified' => isset($file['modify']) ? date('Y-m-d H:i:s', strtotime($file['modify'])) : '—',
            'parent_path' => $parentPath,
        ];
    }
    return sortFileRows($rows);
}

function insertIndexedChunk($conn, array $chunk) {
    $placeholders = [];
    $values = [];
    foreach ($chunk as $row) {
        $placeholders[] = "(?, ?, ?, ?, ?, ?, ?)";
        $values[] = $row['drive_id'];
        $values[] = $row['name'];
        $values[] = $row['path'];
        $values[] = $row['is_dir'];
        $values[] = $row['size'];
        $values[] = $row['modified'];
        $values[] = $row['parent_path'];
    }
    $sql = "INSERT INTO indexed_files (drive_id, name, path, is_dir, size, modified, parent_path) VALUES " . implode(', ', $placeholders);
    $stmt = $conn->prepare($sql);
    $stmt->execute($values);
}

function replaceFolderIndex($conn, $drive_id, $parentPath, array $rows) {
    $conn->beginTransaction();
    try {
        $stmt = $conn->prepare("DELETE FROM indexed_files WHERE drive_id = ? AND parent_path = ?");
        $stmt->execute([$drive_id, $parentPath]);
        foreach (array_chunk($rows, 500) as $chunk) {
            insertIndexedChunk($conn, $chunk);
        }
        $conn->commit();
    } catch (Throwable $ex) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        throw $ex;
    }
}

function syncDriveFiles($conn, $drive_id) {
    set_time_limit(0);
    ini_set('memory_limit', '256M');

    $stmt = $conn->prepare("SELECT * FROM configured_drives WHERE id = ?");
    $stmt->execute([$drive_id]);
    $drive = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$drive) {
        throw new Exception("Drive connection not found.");
    }

    $config = json_decode($drive['config'], true) ?: [];
    $tmpFile = driveSyncDir() . DIRECTORY_SEPARATOR . 'drive_' . intval($drive_id) . '.tmp';
    $fp = @fopen($tmpFile, 'wb');
    if (!$fp) {
        throw new Exception("Unable to create temporary sync file.");
    }

    $existingStatus = readSyncStatus($drive_id);
    $startedAt = intval($existingStatus['started_at'] ?? time());
    $count = 0;
    $lastProgress = 0.0;

    $writeStatus = function ($phase, $message, $force = false) use ($drive_id, &$count, &$lastProgress, $startedAt) {
        $now = microtime(true);
        if ($force || ($now - $lastProgress) >= 1.0) {
            $lastProgress = $now;
            writeSyncStatus($drive_id, [
                'status' => 'running',
                'phase' => $phase,
                'started_at' => $startedAt,
                'count' => $count,
                'message' => $message,
            ]);
        }
    };

    $writeRow = function ($row) use ($fp, &$count, $writeStatus) {
        fwrite($fp, json_encode($row) . "\n");
        $count++;
        if (($count % 500) === 0) {
            $writeStatus('scanning', 'Scanning files...');
        }
    };

    try {
        if ($drive['type'] === 'network_map') {
            $root = normalizeDriveRoot($config['path'] ?? '');
            $realRoot = realpath($root);
            if ($realRoot === false || !is_dir($realRoot)) {
                throw new Exception("Local folder path does not exist or is not readable: $root");
            }

            $dirs_stack = ['/'];
            $visited = [];
            while (!empty($dirs_stack)) {
                $curr_parent = array_pop($dirs_stack);
                $full_dir = resolveNetworkDir($root, $curr_parent);
                if ($full_dir === false) {
                    continue;
                }
                $realKey = strtolower(str_replace('\\', '/', $full_dir));
                if (isset($visited[$realKey])) {
                    continue;
                }
                $visited[$realKey] = true;

                $scan = @scandir($full_dir);
                if (!is_array($scan)) {
                    continue;
                }

                foreach ($scan as $item) {
                    if ($item === '.' || $item === '..') {
                        continue;
                    }
                    $item_path = rtrim($full_dir, '/\\') . DIRECTORY_SEPARATOR . $item;
                    $stat = @stat($item_path);
                    $is_dir = ($stat !== false) ? (($stat['mode'] & 0170000) === 0040000) : false;
                    if ($is_dir && isIgnoredDriveDir($item)) {
                        continue;
                    }

                    $row = buildFileRow($drive_id, $full_dir, $item, $curr_parent, $stat);
                    $writeRow($row);

                    if ($is_dir) {
                        $dirs_stack[] = $row['path'];
                    }
                }
                $writeStatus('scanning', 'Scanning files...');
            }
        } elseif ($drive['type'] === 'ftp') {
            $host = $config['host'] ?? '';
            $port = intval($config['port'] ?? 21);
            $user = $config['user'] ?? 'anonymous';
            $pass = $config['pass'] ?? '';

            $conn_id = @ftp_connect($host, $port, 15);
            if (!$conn_id || !@ftp_login($conn_id, $user, $pass)) {
                throw new Exception("FTP Connection/Authentication failure.");
            }
            ftp_pasv($conn_id, true);

            $dirs_stack = ['/'];
            $visited = [];
            while (!empty($dirs_stack)) {
                $curr_parent = array_pop($dirs_stack);
                if (isset($visited[$curr_parent])) {
                    continue;
                }
                $visited[$curr_parent] = true;
                $raw_list = @ftp_mlsd($conn_id, $curr_parent);
                if ($raw_list !== false) {
                    foreach ($raw_list as $file) {
                        $name = $file['name'] ?? '';
                        if ($name === '' || $name === '.' || $name === '..') {
                            continue;
                        }
                        $is_dir = (($file['type'] ?? '') === 'dir');
                        if ($is_dir && isIgnoredDriveDir($name)) {
                            continue;
                        }
                        $rel_path = rtrim($curr_parent, '/') . '/' . $name;
                        $writeRow([
                            'drive_id' => $drive_id,
                            'name' => $name,
                            'path' => $rel_path,
                            'is_dir' => $is_dir ? 1 : 0,
                            'size' => $is_dir ? '—' : formatBytes($file['size'] ?? 0),
                            'modified' => isset($file['modify']) ? date('Y-m-d H:i:s', strtotime($file['modify'])) : '—',
                            'parent_path' => $curr_parent,
                        ]);
                        if ($is_dir) {
                            $dirs_stack[] = $rel_path;
                        }
                    }
                }
                $writeStatus('scanning', 'Scanning files...');
            }
            ftp_close($conn_id);
        } elseif ($drive['type'] === 'sftp') {
            sftpWalkDrive($drive, $writeRow, $writeStatus);
        } elseif ($drive['type'] === 'google_drive') {
            googleWalkDrive($drive, $conn, $writeRow, $writeStatus);
        } elseif ($drive['type'] === 'dropbox') {
            dropboxWalkDrive($drive, $conn, $writeRow, $writeStatus);
        }

        fflush($fp);
        fclose($fp);
        $fp = null;

        $writeStatus('saving', 'Saving index...', true);

        $conn->beginTransaction();
        try {
            $stmt = $conn->prepare("DELETE FROM indexed_files WHERE drive_id = ?");
            $stmt->execute([$drive_id]);

            $readFp = fopen($tmpFile, 'rb');
            if (!$readFp) {
                throw new Exception("Unable to read temporary sync file.");
            }
            $chunk = [];
            while (($line = fgets($readFp)) !== false) {
                $row = json_decode(trim($line), true);
                if (!is_array($row)) {
                    continue;
                }
                $chunk[] = $row;
                if (count($chunk) >= 500) {
                    insertIndexedChunk($conn, $chunk);
                    $chunk = [];
                }
            }
            fclose($readFp);
            if (!empty($chunk)) {
                insertIndexedChunk($conn, $chunk);
            }
            $conn->commit();
        } catch (Throwable $ex) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $ex;
        }
        @unlink($tmpFile);
    } catch (Throwable $ex) {
        if ($fp) {
            fclose($fp);
        }
        @unlink($tmpFile);
        throw $ex;
    }

    clearDriveCache($drive_id);
    return $count;
}

function startBackgroundSync($conn, $drive_id) {
    set_time_limit(0);
    ignore_user_abort(true);
    @ini_set('zlib.output_compression', '0');
    if (function_exists('apache_setenv')) {
        @apache_setenv('no-gzip', '1');
    }

    $payload = json_encode([
        'success' => true,
        'async' => true,
        'message' => 'Drive sync started in background.',
    ]);

    $runSync = function () use ($conn, $drive_id) {
        $status = readSyncStatus($drive_id);
        $startedAt = intval($status['started_at'] ?? time());
        try {
            $count = syncDriveFiles($conn, $drive_id);
            writeSyncStatus($drive_id, [
                'status' => 'done',
                'phase' => 'done',
                'started_at' => $startedAt,
                'finished_at' => time(),
                'count' => $count,
                'message' => "Drive indexed successfully. Found $count items.",
            ]);
        } catch (Throwable $e) {
            error_log('Drive sync error: ' . $e->getMessage());
            writeSyncStatus($drive_id, [
                'status' => 'error',
                'phase' => 'error',
                'started_at' => $startedAt,
                'finished_at' => time(),
                'count' => 0,
                'message' => 'Drive indexing failed. Please check the server logs.',
            ]);
        }
    };

    if (function_exists('fastcgi_finish_request')) {
        header('Content-Type: application/json');
        echo $payload;
        fastcgi_finish_request();
        $runSync();
        return;
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json');
    header('Content-Length: ' . strlen($payload));
    header('Connection: close');
    echo $payload;
    flush();
    $runSync();
}

/* ===================== Drive connection / OAuth helpers ===================== */
function driveGetRow($conn, $id) {
    $stmt = $conn->prepare("SELECT * FROM configured_drives WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function driveUpdateConfig($conn, $drive_id, array $config) {
    $stmt = $conn->prepare("UPDATE configured_drives SET config = ? WHERE id = ?");
    $stmt->execute([json_encode($config), intval($drive_id)]);
}

function driveOAuthSecret() {
    $key = '';
    try {
        if (function_exists('env')) {
            $key = (string) env('encryption.key', '');
        }
        if ($key === '' && function_exists('config')) {
            $enc = config('Encryption');
            $key = (string) ($enc->key ?? '');
        }
    } catch (Throwable $e) {
    }
    if ($key === '') {
        $key = hash('sha256', (defined('DB_PASS') ? DB_PASS : '') . '|' . (defined('DB_NAME') ? DB_NAME : '') . '|nurlab-drive-oauth');
    }
    return $key;
}

function driveOAuthState($drive_id, $type) {
    $payload = rtrim(strtr(base64_encode(json_encode(['d' => intval($drive_id), 't' => $type, 'ts' => time()])), '+/', '-_'), '=');
    $sig = hash_hmac('sha256', $payload, driveOAuthSecret());
    return $payload . '.' . $sig;
}

function driveVerifyOAuthState($state) {
    $parts = explode('.', (string) $state);
    if (count($parts) !== 2) {
        return null;
    }
    list($payload, $sig) = $parts;
    $expected = hash_hmac('sha256', $payload, driveOAuthSecret());
    if (!hash_equals($expected, $sig)) {
        return null;
    }
    $json = base64_decode(strtr($payload, '-_', '+/'));
    $data = json_decode((string) $json, true);
    if (!is_array($data) || empty($data['d']) || empty($data['t'])) {
        return null;
    }
    if ((time() - intval($data['ts'] ?? 0)) > 900) {
        return null;
    }
    return $data;
}

function driveCurlRequest($url, array $opts = []) {
    $headers = [];
    $ch = curl_init($url);
    $defaults = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_HEADERFUNCTION => function ($ch, $line) use (&$headers) {
            $trim = trim($line);
            if ($trim !== '' && strpos($trim, ':') !== false) {
                $pos = strpos($trim, ':');
                $headers[strtolower(substr($trim, 0, $pos))] = trim(substr($trim, $pos + 1));
            }
            return strlen($line);
        },
    ];
    curl_setopt_array($ch, $opts + $defaults);
    $body = curl_exec($ch);
    $errno = curl_errno($ch);
    $error = curl_error($ch);
    $code = intval(curl_getinfo($ch, CURLINFO_HTTP_CODE));
    $contentLength = curl_getinfo($ch, CURLINFO_CONTENT_LENGTH_DOWNLOAD);
    $fileTime = curl_getinfo($ch, CURLINFO_FILETIME);
    curl_close($ch);
    return [
        'ok' => ($errno === 0 && ($code === 0 || ($code >= 200 && $code < 300))),
        'code' => $code,
        'body' => (string) $body,
        'headers' => $headers,
        'error' => $errno !== 0 ? $error : '',
        'content_length' => $contentLength,
        'filetime' => $fileTime,
    ];
}

function driveMimeFromExt($ext) {
    $map = [
        'mp4' => 'video/mp4', 'webm' => 'video/webm', 'ogg' => 'video/ogg', 'mkv' => 'video/x-matroska',
        'mov' => 'video/quicktime', 'avi' => 'video/x-msvideo',
        'mp3' => 'audio/mpeg', 'wav' => 'audio/wav', 'aac' => 'audio/aac', 'm4a' => 'audio/mp4', 'flac' => 'audio/flac',
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif',
        'webp' => 'image/webp', 'svg' => 'image/svg+xml',
        'pdf' => 'application/pdf', 'txt' => 'text/plain', 'json' => 'application/json', 'zip' => 'application/zip',
    ];
    return $map[strtolower((string) $ext)] ?? 'application/octet-stream';
}

function driveStreamCurl(array $opts, $defaultMime, $filename, $forceMime = false) {
    while (ob_get_level()) {
        ob_end_clean();
    }
    $status = 200;
    $headers = [];
    $headersSent = false;
    $failed = false;
    $sendHeaders = function () use (&$status, &$headers, &$headersSent, &$failed, $defaultMime, $filename, $forceMime) {
        if ($headersSent || $failed) {
            return;
        }
        $headersSent = true;
        $mime = $forceMime ? $defaultMime : ($headers['content-type'] ?? $defaultMime);
        if ($mime === '' || stripos($mime, 'application/octet-stream') === 0) {
            $mime = $defaultMime;
        }
        http_response_code($status ?: 200);
        header('Content-Type: ' . $mime);
        header('Accept-Ranges: bytes');
        header('Cache-Control: no-cache, no-store');
        header('Content-Disposition: inline; filename="' . str_replace('"', '', $filename) . '"');
        if (isset($headers['content-length'])) {
            header('Content-Length: ' . $headers['content-length']);
        }
        if (isset($headers['content-range'])) {
            header('Content-Range: ' . $headers['content-range']);
        }
    };
    $ch = curl_init();
    $opts[CURLOPT_RETURNTRANSFER] = false;
    $opts[CURLOPT_HEADERFUNCTION] = function ($ch, $line) use (&$status, &$headers, &$failed) {
        $trim = trim($line);
        if (stripos($trim, 'HTTP/') === 0) {
            $parts = explode(' ', $trim);
            $status = intval($parts[1] ?? 200);
            $headers = [];
            if ($status >= 400) {
                $failed = true;
            }
        } elseif ($trim !== '' && strpos($trim, ':') !== false) {
            list($k, $v) = explode(':', $trim, 2);
            $headers[strtolower(trim($k))] = trim($v);
        }
        return strlen($line);
    };
    $opts[CURLOPT_WRITEFUNCTION] = function ($ch, $chunk) use ($sendHeaders, &$failed) {
        if ($failed) {
            return strlen($chunk);
        }
        $sendHeaders();
        echo $chunk;
        flush();
        return strlen($chunk);
    };
    curl_setopt_array($ch, $opts);
    curl_exec($ch);
    curl_close($ch);
    if ($failed) {
        http_response_code($status ?: 502);
    }
    exit;
}

/* ===================== Google Drive API helpers ===================== */
function googleOAuthRedirectUri() {
    return SITE_URL . '/backend/api/drive.php?action=oauth_callback&type=google_drive';
}

function googleTokenRefresh(&$drive, $conn) {
    $config = json_decode($drive['config'], true) ?: [];
    if (!empty($config['access_token']) && intval($config['token_expires'] ?? 0) > time() + 60) {
        return $config['access_token'];
    }
    if (empty($config['refresh_token'])) {
        throw new Exception('Google Drive is not connected. Click "Connect with Google Drive" to authorize.');
    }
    $res = driveCurlRequest('https://oauth2.googleapis.com/token', [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'client_id' => $config['client_id'] ?? '',
            'client_secret' => $config['client_secret'] ?? '',
            'refresh_token' => $config['refresh_token'],
            'grant_type' => 'refresh_token',
        ]),
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
    ]);
    $data = json_decode($res['body'], true);
    if (!$res['ok'] || empty($data['access_token'])) {
        $msg = $data['error_description'] ?? ($data['error'] ?? ($res['error'] ?: 'Failed to refresh Google access token.'));
        throw new Exception('Google Drive token error: ' . $msg);
    }
    $config['access_token'] = $data['access_token'];
    $config['token_expires'] = time() + intval($data['expires_in'] ?? 3600);
    driveUpdateConfig($conn, $drive['id'], $config);
    $drive['config'] = json_encode($config);
    return $config['access_token'];
}

function googleApiRequest(&$drive, $conn, $method, $path, $body = null) {
    $token = googleTokenRefresh($drive, $conn);
    $url = 'https://www.googleapis.com/drive/v3/' . ltrim($path, '/');
    $headers = ['Authorization: Bearer ' . $token];
    $opts = [
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => $headers,
    ];
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
        $opts[CURLOPT_HTTPHEADER] = $headers;
        $opts[CURLOPT_POSTFIELDS] = json_encode($body);
    }
    $res = driveCurlRequest($url, $opts);
    $data = json_decode($res['body'], true);
    if (!$res['ok']) {
        $msg = $data['error']['message'] ?? ($res['error'] ?: ('HTTP ' . $res['code']));
        throw new Exception('Google Drive API error: ' . $msg);
    }
    return is_array($data) ? $data : [];
}

function googleEscapeQuery($s) {
    return str_replace(['\\', "'"], ['\\\\', "\\'"], (string) $s);
}

function googleResolvePath(&$drive, $conn, $path) {
    $config = json_decode($drive['config'], true) ?: [];
    $parentId = !empty($config['root_folder_id']) ? trim($config['root_folder_id']) : 'root';
    $segments = array_values(array_filter(explode('/', trim((string) $path, '/')), 'strlen'));
    $current = ['id' => $parentId, 'name' => '', 'mimeType' => 'application/vnd.google-apps.folder'];
    foreach ($segments as $seg) {
        $q = "'" . googleEscapeQuery($current['id']) . "' in parents and name = '" . googleEscapeQuery($seg) . "' and trashed = false";
        $res = googleApiRequest($drive, $conn, 'GET', 'files?' . http_build_query([
            'q' => $q,
            'fields' => 'files(id,name,mimeType,size,modifiedTime)',
            'pageSize' => 10,
            'supportsAllDrives' => 'true',
            'includeItemsFromAllDrives' => 'true',
            'corpora' => 'allDrives',
        ]));
        $files = $res['files'] ?? [];
        if (empty($files)) {
            throw new Exception('Path not found in Google Drive: /' . implode('/', $segments));
        }
        $current = $files[0];
    }
    return $current;
}

function googleListDir(&$drive, $conn, $parentPath) {
    $folder = googleResolvePath($drive, $conn, $parentPath);
    if (($folder['mimeType'] ?? '') !== 'application/vnd.google-apps.folder') {
        throw new Exception('Not a folder: ' . $parentPath);
    }
    $rows = [];
    $pageToken = null;
    do {
        $params = [
            'q' => "'" . googleEscapeQuery($folder['id']) . "' in parents and trashed = false",
            'fields' => 'nextPageToken,files(id,name,mimeType,size,modifiedTime)',
            'pageSize' => 1000,
            'orderBy' => 'folder,name',
            'supportsAllDrives' => 'true',
            'includeItemsFromAllDrives' => 'true',
            'corpora' => 'allDrives',
        ];
        if ($pageToken) {
            $params['pageToken'] = $pageToken;
        }
        $res = googleApiRequest($drive, $conn, 'GET', 'files?' . http_build_query($params));
        foreach ($res['files'] ?? [] as $f) {
            $name = $f['name'] ?? '';
            if ($name === '') {
                continue;
            }
            $isDir = (($f['mimeType'] ?? '') === 'application/vnd.google-apps.folder');
            if ($isDir && isIgnoredDriveDir($name)) {
                continue;
            }
            $rows[] = [
                'drive_id' => intval($drive['id']),
                'name' => $name,
                'path' => rtrim($parentPath, '/') . '/' . $name,
                'is_dir' => $isDir ? 1 : 0,
                'size' => $isDir ? '—' : (isset($f['size']) ? formatBytes(intval($f['size'])) : '—'),
                'modified' => !empty($f['modifiedTime']) ? date('Y-m-d H:i:s', strtotime($f['modifiedTime'])) : '—',
                'parent_path' => $parentPath,
            ];
        }
        $pageToken = $res['nextPageToken'] ?? null;
    } while ($pageToken);
    return sortFileRows($rows);
}

function googleWalkDrive(&$drive, $conn, $writeRow, $writeStatus) {
    $config = json_decode($drive['config'], true) ?: [];
    $rootId = !empty($config['root_folder_id']) ? trim($config['root_folder_id']) : 'root';
    $stack = [['id' => $rootId, 'path' => '/']];
    $visited = [];
    while (!empty($stack)) {
        $curr = array_pop($stack);
        if (isset($visited[$curr['id']])) {
            continue;
        }
        $visited[$curr['id']] = true;
        $pageToken = null;
        do {
            $params = [
                'q' => "'" . googleEscapeQuery($curr['id']) . "' in parents and trashed = false",
                'fields' => 'nextPageToken,files(id,name,mimeType,size,modifiedTime)',
                'pageSize' => 1000,
                'orderBy' => 'folder,name',
                'supportsAllDrives' => 'true',
                'includeItemsFromAllDrives' => 'true',
                'corpora' => 'allDrives',
            ];
            if ($pageToken) {
                $params['pageToken'] = $pageToken;
            }
            $res = googleApiRequest($drive, $conn, 'GET', 'files?' . http_build_query($params));
            foreach ($res['files'] ?? [] as $f) {
                $name = $f['name'] ?? '';
                if ($name === '') {
                    continue;
                }
                $isDir = (($f['mimeType'] ?? '') === 'application/vnd.google-apps.folder');
                if ($isDir && isIgnoredDriveDir($name)) {
                    continue;
                }
                $row = [
                    'drive_id' => intval($drive['id']),
                    'name' => $name,
                    'path' => rtrim($curr['path'], '/') . '/' . $name,
                    'is_dir' => $isDir ? 1 : 0,
                    'size' => $isDir ? '—' : (isset($f['size']) ? formatBytes(intval($f['size'])) : '—'),
                    'modified' => !empty($f['modifiedTime']) ? date('Y-m-d H:i:s', strtotime($f['modifiedTime'])) : '—',
                    'parent_path' => $curr['path'],
                ];
                $writeRow($row);
                if ($isDir) {
                    $stack[] = ['id' => $f['id'], 'path' => $row['path']];
                }
            }
            $pageToken = $res['nextPageToken'] ?? null;
        } while ($pageToken);
        $writeStatus('scanning', 'Scanning files...');
    }
}

function googleDownloadFile(&$drive, $conn, $file_path) {
    $file = googleResolvePath($drive, $conn, $file_path);
    $mime = $file['mimeType'] ?? 'application/octet-stream';
    if ($mime === 'application/vnd.google-apps.folder') {
        http_response_code(400);
        exit;
    }
    $token = googleTokenRefresh($drive, $conn);
    $isGoogleApp = (strpos($mime, 'application/vnd.google-apps.') === 0);
    if ($isGoogleApp) {
        $exportMap = [
            'application/vnd.google-apps.document' => 'application/pdf',
            'application/vnd.google-apps.spreadsheet' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.google-apps.presentation' => 'application/pdf',
            'application/vnd.google-apps.drawing' => 'image/png',
        ];
        $exportMime = $exportMap[$mime] ?? 'application/pdf';
        $url = 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($file['id']) . '/export?mimeType=' . rawurlencode($exportMime);
        $outMime = $exportMime;
        $ext = $exportMime === 'application/pdf' ? '.pdf' : ($exportMime === 'image/png' ? '.png' : '.xlsx');
        $filename = ($file['name'] ?? 'document') . $ext;
    } else {
        $url = 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($file['id']) . '?alt=media&supportsAllDrives=true';
        $outMime = $mime ?: 'application/octet-stream';
        $filename = $file['name'] ?? basename($file_path);
    }
    $opts = [
        CURLOPT_URL => $url,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token],
        CURLOPT_FOLLOWLOCATION => true,
    ];
    if (!empty($_SERVER['HTTP_RANGE']) && !$isGoogleApp) {
        $opts[CURLOPT_RANGE] = preg_replace('/^bytes=/i', '', $_SERVER['HTTP_RANGE']);
    }
    driveStreamCurl($opts, $outMime, $filename);
}

/* ===================== Dropbox API helpers ===================== */
function dropboxOAuthRedirectUri() {
    return SITE_URL . '/backend/api/drive.php?action=oauth_callback&type=dropbox';
}

function dropboxTokenRefresh(&$drive, $conn) {
    $config = json_decode($drive['config'], true) ?: [];
    if (!empty($config['access_token']) && intval($config['token_expires'] ?? 0) > time() + 60) {
        return $config['access_token'];
    }
    if (empty($config['refresh_token'])) {
        throw new Exception('Dropbox is not connected. Click "Connect with Dropbox" to authorize.');
    }
    $res = driveCurlRequest('https://api.dropboxapi.com/oauth2/token', [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'grant_type' => 'refresh_token',
            'refresh_token' => $config['refresh_token'],
            'client_id' => $config['app_key'] ?? '',
            'client_secret' => $config['app_secret'] ?? '',
        ]),
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
    ]);
    $data = json_decode($res['body'], true);
    if (!$res['ok'] || empty($data['access_token'])) {
        $msg = $data['error_description'] ?? ($data['error'] ?? ($res['error'] ?: 'Failed to refresh Dropbox access token.'));
        throw new Exception('Dropbox token error: ' . $msg);
    }
    $config['access_token'] = $data['access_token'];
    $config['token_expires'] = time() + intval($data['expires_in'] ?? 14400);
    if (!empty($data['refresh_token'])) {
        $config['refresh_token'] = $data['refresh_token'];
    }
    driveUpdateConfig($conn, $drive['id'], $config);
    $drive['config'] = json_encode($config);
    return $config['access_token'];
}

function dropboxApiRequest(&$drive, $conn, $endpoint, $body = null, $content = false, array $extraHeaders = []) {
    $token = dropboxTokenRefresh($drive, $conn);
    $url = ($content ? 'https://content.dropboxapi.com/2/' : 'https://api.dropboxapi.com/2/') . ltrim($endpoint, '/');
    $headers = array_merge(['Authorization: Bearer ' . $token], $extraHeaders);
    $opts = [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 120,
    ];
    if ($content) {
        $opts[CURLOPT_POSTFIELDS] = '';
    } else {
        $headers[] = 'Content-Type: application/json';
        $opts[CURLOPT_HTTPHEADER] = $headers;
        $opts[CURLOPT_POSTFIELDS] = $body === null ? 'null' : json_encode($body);
    }
    $res = driveCurlRequest($url, $opts);
    $data = json_decode($res['body'], true);
    if (!$res['ok']) {
        $msg = $data['error_summary'] ?? ($data['error']['message'] ?? ($data['error_description'] ?? ($res['error'] ?: ('HTTP ' . $res['code']))));
        throw new Exception('Dropbox API error: ' . $msg);
    }
    return is_array($data) ? $data : [];
}

function dropboxFullPath($config, $relPath) {
    $root = '/' . trim((string) ($config['root_path'] ?? ''), '/');
    $root = ($root === '/') ? '' : $root;
    $rel = '/' . trim((string) $relPath, '/');
    $rel = ($rel === '/') ? '' : $rel;
    return $root . $rel;
}

function dropboxListDir(&$drive, $conn, $parentPath) {
    $config = json_decode($drive['config'], true) ?: [];
    $apiPath = dropboxFullPath($config, $parentPath);
    $res = dropboxApiRequest($drive, $conn, 'files/list_folder', [
        'path' => $apiPath,
        'recursive' => false,
        'include_deleted' => false,
    ]);
    $entries = $res['entries'] ?? [];
    $cursor = $res['cursor'] ?? null;
    while (!empty($res['has_more']) && $cursor) {
        $res = dropboxApiRequest($drive, $conn, 'files/list_folder/continue', ['cursor' => $cursor]);
        $entries = array_merge($entries, $res['entries'] ?? []);
        $cursor = $res['cursor'] ?? null;
    }
    $rows = [];
    foreach ($entries as $e) {
        $tag = $e['.tag'] ?? '';
        if ($tag !== 'folder' && $tag !== 'file') {
            continue;
        }
        $name = $e['name'] ?? '';
        if ($name === '') {
            continue;
        }
        $isDir = ($tag === 'folder');
        if ($isDir && isIgnoredDriveDir($name)) {
            continue;
        }
        $rows[] = [
            'drive_id' => intval($drive['id']),
            'name' => $name,
            'path' => rtrim($parentPath, '/') . '/' . $name,
            'is_dir' => $isDir ? 1 : 0,
            'size' => $isDir ? '—' : formatBytes(intval($e['size'] ?? 0)),
            'modified' => !empty($e['server_modified']) ? date('Y-m-d H:i:s', strtotime($e['server_modified'])) : '—',
            'parent_path' => $parentPath,
        ];
    }
    return sortFileRows($rows);
}

function dropboxWalkDrive(&$drive, $conn, $writeRow, $writeStatus) {
    $config = json_decode($drive['config'], true) ?: [];
    $root = '/' . trim((string) ($config['root_path'] ?? ''), '/');
    $root = ($root === '/') ? '' : $root;
    $stack = [['path' => $root, 'rel' => '/']];
    $visited = [];
    while (!empty($stack)) {
        $curr = array_pop($stack);
        if (isset($visited[$curr['path']])) {
            continue;
        }
        $visited[$curr['path']] = true;
        $res = dropboxApiRequest($drive, $conn, 'files/list_folder', [
            'path' => $curr['path'],
            'recursive' => false,
            'include_deleted' => false,
        ]);
        $entries = $res['entries'] ?? [];
        $cursor = $res['cursor'] ?? null;
        while (!empty($res['has_more']) && $cursor) {
            $res = dropboxApiRequest($drive, $conn, 'files/list_folder/continue', ['cursor' => $cursor]);
            $entries = array_merge($entries, $res['entries'] ?? []);
            $cursor = $res['cursor'] ?? null;
        }
        foreach ($entries as $e) {
            $tag = $e['.tag'] ?? '';
            if ($tag !== 'folder' && $tag !== 'file') {
                continue;
            }
            $name = $e['name'] ?? '';
            if ($name === '') {
                continue;
            }
            $isDir = ($tag === 'folder');
            if ($isDir && isIgnoredDriveDir($name)) {
                continue;
            }
            $row = [
                'drive_id' => intval($drive['id']),
                'name' => $name,
                'path' => rtrim($curr['rel'], '/') . '/' . $name,
                'is_dir' => $isDir ? 1 : 0,
                'size' => $isDir ? '—' : formatBytes(intval($e['size'] ?? 0)),
                'modified' => !empty($e['server_modified']) ? date('Y-m-d H:i:s', strtotime($e['server_modified'])) : '—',
                'parent_path' => $curr['rel'],
            ];
            $writeRow($row);
            if ($isDir) {
                $stack[] = ['path' => $e['path_lower'] ?? ($curr['path'] . '/' . $name), 'rel' => $row['path']];
            }
        }
        $writeStatus('scanning', 'Scanning files...');
    }
}

function dropboxDownloadFile(&$drive, $conn, $file_path) {
    $config = json_decode($drive['config'], true) ?: [];
    $token = dropboxTokenRefresh($drive, $conn);
    $apiPath = dropboxFullPath($config, $file_path);
    $headers = [
        'Authorization: Bearer ' . $token,
        'Dropbox-API-Arg: ' . json_encode(['path' => $apiPath]),
    ];
    $opts = [
        CURLOPT_URL => 'https://content.dropboxapi.com/2/files/download',
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => '',
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_FOLLOWLOCATION => true,
    ];
    if (!empty($_SERVER['HTTP_RANGE'])) {
        $headers[] = 'Range: ' . $_SERVER['HTTP_RANGE'];
        $opts[CURLOPT_HTTPHEADER] = $headers;
    }
    $ext = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
    driveStreamCurl($opts, driveMimeFromExt($ext), basename($file_path), true);
}

/* ===================== SFTP (libcurl) helpers ===================== */
function sftpBaseUrl($config) {
    $host = trim((string) ($config['host'] ?? ''));
    $port = intval($config['port'] ?? 22);
    if ($port <= 0) {
        $port = 22;
    }
    return 'sftp://' . $host . ':' . $port;
}

function sftpCurlOpts($config) {
    return [
        CURLOPT_SSH_AUTH_TYPES => CURLSSH_AUTH_PASSWORD,
        CURLOPT_USERPWD => ($config['user'] ?? '') . ':' . ($config['pass'] ?? ''),
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 60,
    ];
}

function sftpRoot($config) {
    $root = '/' . trim(str_replace('\\', '/', (string) ($config['path'] ?? '')), '/');
    return ($root === '/') ? '' : $root;
}

function sftpAbsPath($config, $relPath) {
    $root = sftpRoot($config);
    $rel = '/' . trim((string) $relPath, '/');
    $rel = ($rel === '/') ? '' : $rel;
    $full = $root . $rel;
    return ($full === '') ? '/' : $full;
}

function sftpStatItem($config, $absPath) {
    $url = sftpBaseUrl($config) . '/' . ltrim($absPath, '/');
    $res = driveCurlRequest($url, sftpCurlOpts($config) + [CURLOPT_NOBODY => true, CURLOPT_FILETIME => true]);
    if ($res['ok'] && $res['content_length'] >= 0) {
        return ['is_dir' => false, 'size' => intval($res['content_length']), 'mtime' => intval($res['filetime'])];
    }
    $dirRes = driveCurlRequest($url . '/', sftpCurlOpts($config) + [CURLOPT_DIRLISTONLY => true]);
    if ($dirRes['ok']) {
        return ['is_dir' => true, 'size' => 0, 'mtime' => intval($res['filetime'])];
    }
    return ['is_dir' => false, 'size' => 0, 'mtime' => -1];
}

function sftpListDirShallow($drive, $parentPath) {
    $config = json_decode($drive['config'], true) ?: [];
    $absDir = sftpAbsPath($config, $parentPath);
    $url = sftpBaseUrl($config) . '/' . ltrim($absDir, '/');
    if (substr($url, -1) !== '/') {
        $url .= '/';
    }
    $res = driveCurlRequest($url, sftpCurlOpts($config) + [CURLOPT_DIRLISTONLY => true]);
    if (!$res['ok']) {
        throw new Exception('SFTP connection/listing failed: ' . ($res['error'] ?: ('HTTP ' . $res['code'])));
    }
    $names = preg_split('/\r?\n/', trim($res['body']));
    $rows = [];
    foreach ($names as $name) {
        $name = trim($name);
        if ($name === '' || $name === '.' || $name === '..') {
            continue;
        }
        if (strpos($name, '/') !== false) {
            $name = basename($name);
        }
        if ($name === '') {
            continue;
        }
        $absItem = rtrim($absDir, '/') . '/' . $name;
        $stat = sftpStatItem($config, $absItem);
        if ($stat['is_dir'] && isIgnoredDriveDir($name)) {
            continue;
        }
        $rows[] = [
            'drive_id' => intval($drive['id']),
            'name' => $name,
            'path' => rtrim($parentPath, '/') . '/' . $name,
            'is_dir' => $stat['is_dir'] ? 1 : 0,
            'size' => $stat['is_dir'] ? '—' : formatBytes(intval($stat['size'])),
            'modified' => $stat['mtime'] > 0 ? date('Y-m-d H:i:s', $stat['mtime']) : '—',
            'parent_path' => $parentPath,
        ];
    }
    return sortFileRows($rows);
}

function sftpWalkDrive($drive, $writeRow, $writeStatus) {
    $config = json_decode($drive['config'], true) ?: [];
    $root = sftpRoot($config);
    $stack = [['abs' => ($root === '' ? '/' : $root), 'rel' => '/']];
    $visited = [];
    while (!empty($stack)) {
        $curr = array_pop($stack);
        if (isset($visited[$curr['abs']])) {
            continue;
        }
        $visited[$curr['abs']] = true;
        try {
            $rows = sftpListDirShallow($drive, $curr['rel']);
        } catch (Throwable $e) {
            continue;
        }
        foreach ($rows as $row) {
            $writeRow($row);
            if ($row['is_dir']) {
                $stack[] = ['abs' => rtrim($curr['abs'], '/') . $row['path'], 'rel' => $row['path']];
            }
        }
        $writeStatus('scanning', 'Scanning files...');
    }
}

function sftpMkdir($config, $absDir) {
    $res = driveCurlRequest(sftpBaseUrl($config) . '/', sftpCurlOpts($config) + [
        CURLOPT_NOBODY => true,
        CURLOPT_QUOTE => ['mkdir ' . $absDir],
    ]);
    if (!$res['ok']) {
        throw new Exception('Failed to create folder on SFTP: ' . ($res['error'] ?: ('HTTP ' . $res['code'])));
    }
}

function sftpDelete($config, $absPath) {
    $stat = sftpStatItem($config, $absPath);
    $cmd = ($stat['is_dir'] ? 'rmdir ' : 'rm ') . $absPath;
    $res = driveCurlRequest(sftpBaseUrl($config) . '/', sftpCurlOpts($config) + [
        CURLOPT_NOBODY => true,
        CURLOPT_QUOTE => [$cmd],
    ]);
    if (!$res['ok']) {
        $alt = ($stat['is_dir'] ? 'rm ' : 'rmdir ') . $absPath;
        $res2 = driveCurlRequest(sftpBaseUrl($config) . '/', sftpCurlOpts($config) + [
            CURLOPT_NOBODY => true,
            CURLOPT_QUOTE => [$alt],
        ]);
        if (!$res2['ok']) {
            throw new Exception('Failed to delete on SFTP: ' . ($res['error'] ?: ('HTTP ' . $res['code'])));
        }
    }
}

function sftpDownloadFile($config, $file_path) {
    $abs = sftpAbsPath($config, $file_path);
    $stat = sftpStatItem($config, $abs);
    $size = $stat['is_dir'] ? 0 : intval($stat['size']);
    $ext = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
    $mime = driveMimeFromExt($ext);
    $start = 0;
    $end = $size > 0 ? $size - 1 : 0;
    $rangeHeader = null;
    if (!empty($_SERVER['HTTP_RANGE']) && preg_match('/bytes=\s*(\d+)-(\d*)/i', $_SERVER['HTTP_RANGE'], $m)) {
        $start = intval($m[1]);
        if (!empty($m[2])) {
            $end = intval($m[2]);
        }
        $rangeHeader = "bytes=$start-$end";
    }
    while (ob_get_level()) {
        ob_end_clean();
    }
    http_response_code($rangeHeader ? 206 : 200);
    header('Content-Type: ' . $mime);
    header('Accept-Ranges: bytes');
    header('Cache-Control: no-cache, no-store');
    header('Content-Disposition: inline; filename="' . basename($file_path) . '"');
    if ($size > 0) {
        header('Content-Length: ' . ($end - $start + 1));
        if ($rangeHeader) {
            header("Content-Range: bytes $start-$end/$size");
        }
    }
    $opts = [
        CURLOPT_URL => sftpBaseUrl($config) . '/' . ltrim($abs, '/'),
        CURLOPT_WRITEFUNCTION => function ($ch, $chunk) {
            echo $chunk;
            flush();
            return strlen($chunk);
        },
    ] + sftpCurlOpts($config);
    if ($rangeHeader) {
        $opts[CURLOPT_RANGE] = "$start-$end";
    }
    $ch = curl_init();
    curl_setopt_array($ch, $opts);
    curl_exec($ch);
    curl_close($ch);
    exit;
}

try {
    switch ($action) {
        case 'edit_drive':
            $id = intval($_POST['id'] ?? 0);
            $name = trim((string) ($_POST['name'] ?? ''));
            $type = trim((string) ($_POST['type'] ?? ''));
            $postedConfig = $_POST['config'] ?? [];
            if (!is_array($postedConfig)) {
                $postedConfig = [];
            }

            $allowedTypes = ['ftp', 'sftp', 'network_map', 'google_drive', 'dropbox'];
            if (empty($id) || $name === '' || !in_array($type, $allowedTypes, true)) {
                throw new Exception('Connection ID, name, and a valid type are required.');
            }

            $existing = driveGetRow($conn, $id);
            if (!$existing) {
                throw new Exception('Drive connection not found.');
            }
            $oldConfig = json_decode($existing['config'], true) ?: [];

            // Preserve OAuth tokens / connection metadata when the type is unchanged.
            $merged = $postedConfig;
            if ($existing['type'] === $type) {
                foreach (['access_token', 'refresh_token', 'token_expires', 'connected_email', 'connected_name', 'connected_at'] as $k) {
                    if (array_key_exists($k, $oldConfig) && !array_key_exists($k, $merged)) {
                        $merged[$k] = $oldConfig[$k];
                    }
                }
            }

            $stmt = $conn->prepare("UPDATE configured_drives SET name = ?, type = ?, config = ? WHERE id = ?");
            $stmt->execute([$name, $type, json_encode($merged), $id]);

            echo json_encode(['success' => true, 'id' => $id, 'message' => 'Drive connection updated successfully.']);
            break;

        case 'add_drive':
            $name = trim((string) ($_POST['name'] ?? ''));
            $type = trim((string) ($_POST['type'] ?? ''));
            $postedConfig = $_POST['config'] ?? [];
            if (!is_array($postedConfig)) {
                $postedConfig = [];
            }

            $allowedTypes = ['ftp', 'sftp', 'network_map', 'google_drive', 'dropbox'];
            if ($name === '' || !in_array($type, $allowedTypes, true)) {
                throw new Exception('Drive name and a valid type are required.');
            }

            $stmt = $conn->prepare("INSERT INTO configured_drives (name, type, config, status) VALUES (?, ?, ?, 'Active')");
            $stmt->execute([$name, $type, json_encode($postedConfig)]);
            $newId = intval($conn->lastInsertId());

            echo json_encode(['success' => true, 'id' => $newId, 'message' => 'Drive added successfully.']);
            break;

        case 'oauth_start':
            $id = intval($_GET['id'] ?? $_POST['id'] ?? 0);
            $drive = driveGetRow($conn, $id);
            if (!$drive) {
                header('Location: ' . ADMIN_URL . '/pages/list_drive.php?oauth_error=' . urlencode('Drive connection not found.'));
                exit;
            }
            $type = $drive['type'];
            $config = json_decode($drive['config'], true) ?: [];
            $state = driveOAuthState($id, $type);

            if ($type === 'google_drive') {
                if (empty($config['client_id']) || empty($config['client_secret'])) {
                    header('Location: ' . ADMIN_URL . '/pages/edit_drive.php?id=' . $id . '&oauth_error=' . urlencode('Please enter and save Google Client ID and Client Secret first.'));
                    exit;
                }
                $params = [
                    'client_id' => $config['client_id'],
                    'redirect_uri' => googleOAuthRedirectUri(),
                    'response_type' => 'code',
                    'scope' => 'https://www.googleapis.com/auth/drive',
                    'access_type' => 'offline',
                    'prompt' => 'consent',
                    'include_granted_scopes' => 'true',
                    'state' => $state,
                ];
                header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params));
                exit;
            } elseif ($type === 'dropbox') {
                if (empty($config['app_key']) || empty($config['app_secret'])) {
                    header('Location: ' . ADMIN_URL . '/pages/edit_drive.php?id=' . $id . '&oauth_error=' . urlencode('Please enter and save Dropbox App Key and App Secret first.'));
                    exit;
                }
                $params = [
                    'client_id' => $config['app_key'],
                    'redirect_uri' => dropboxOAuthRedirectUri(),
                    'response_type' => 'code',
                    'token_access_type' => 'offline',
                    'state' => $state,
                ];
                header('Location: https://www.dropbox.com/oauth2/authorize?' . http_build_query($params));
                exit;
            }
            header('Location: ' . ADMIN_URL . '/pages/edit_drive.php?id=' . $id . '&oauth_error=' . urlencode('OAuth is only supported for Google Drive and Dropbox.'));
            exit;

        case 'oauth_callback':
            $type = $_GET['type'] ?? '';
            $state = $_GET['state'] ?? '';
            $code = $_GET['code'] ?? '';
            $err = $_GET['error'] ?? '';
            $stateData = driveVerifyOAuthState($state);

            if ($err !== '') {
                $msg = $_GET['error_description'] ?? $err;
                header('Location: ' . ADMIN_URL . '/pages/list_drive.php?oauth_error=' . urlencode($msg));
                exit;
            }
            if (!$stateData) {
                header('Location: ' . ADMIN_URL . '/pages/list_drive.php?oauth_error=' . urlencode('Invalid or expired OAuth state. Please try again.'));
                exit;
            }
            $id = intval($stateData['d']);
            $drive = driveGetRow($conn, $id);
            if (!$drive) {
                header('Location: ' . ADMIN_URL . '/pages/list_drive.php?oauth_error=' . urlencode('Drive connection not found.'));
                exit;
            }
            $config = json_decode($drive['config'], true) ?: [];
            try {
                if ($type === 'google_drive' && $drive['type'] === 'google_drive') {
                    $res = driveCurlRequest('https://oauth2.googleapis.com/token', [
                        CURLOPT_POST => true,
                        CURLOPT_POSTFIELDS => http_build_query([
                            'code' => $code,
                            'client_id' => $config['client_id'] ?? '',
                            'client_secret' => $config['client_secret'] ?? '',
                            'redirect_uri' => googleOAuthRedirectUri(),
                            'grant_type' => 'authorization_code',
                        ]),
                        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
                    ]);
                    $data = json_decode($res['body'], true);
                    if (!$res['ok'] || empty($data['access_token'])) {
                        $msg = $data['error_description'] ?? ($data['error'] ?? ($res['error'] ?: 'Token exchange failed.'));
                        throw new Exception($msg);
                    }
                    $config['access_token'] = $data['access_token'];
                    $config['token_expires'] = time() + intval($data['expires_in'] ?? 3600);
                    if (!empty($data['refresh_token'])) {
                        $config['refresh_token'] = $data['refresh_token'];
                    }
                    $config['connected_at'] = date('Y-m-d H:i:s');
                    $drive['config'] = json_encode($config);
                    try {
                        $about = googleApiRequest($drive, $conn, 'GET', 'about?fields=user(displayName,emailAddress)');
                        $config['connected_email'] = $about['user']['emailAddress'] ?? '';
                        $config['connected_name'] = $about['user']['displayName'] ?? '';
                    } catch (Throwable $e) {
                    }
                    driveUpdateConfig($conn, $id, $config);
                    header('Location: ' . ADMIN_URL . '/pages/edit_drive.php?id=' . $id . '&connected=1');
                    exit;
                } elseif ($type === 'dropbox' && $drive['type'] === 'dropbox') {
                    $res = driveCurlRequest('https://api.dropboxapi.com/oauth2/token', [
                        CURLOPT_POST => true,
                        CURLOPT_POSTFIELDS => http_build_query([
                            'code' => $code,
                            'grant_type' => 'authorization_code',
                            'client_id' => $config['app_key'] ?? '',
                            'client_secret' => $config['app_secret'] ?? '',
                            'redirect_uri' => dropboxOAuthRedirectUri(),
                        ]),
                        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
                    ]);
                    $data = json_decode($res['body'], true);
                    if (!$res['ok'] || empty($data['access_token'])) {
                        $msg = $data['error_description'] ?? ($data['error'] ?? ($res['error'] ?: 'Token exchange failed.'));
                        throw new Exception($msg);
                    }
                    $config['access_token'] = $data['access_token'];
                    $config['token_expires'] = time() + intval($data['expires_in'] ?? 14400);
                    if (!empty($data['refresh_token'])) {
                        $config['refresh_token'] = $data['refresh_token'];
                    }
                    $config['connected_at'] = date('Y-m-d H:i:s');
                    $drive['config'] = json_encode($config);
                    try {
                        $acc = dropboxApiRequest($drive, $conn, 'users/get_current_account', null);
                        $config['connected_email'] = $acc['email'] ?? '';
                        $config['connected_name'] = $acc['name']['display_name'] ?? '';
                    } catch (Throwable $e) {
                    }
                    driveUpdateConfig($conn, $id, $config);
                    header('Location: ' . ADMIN_URL . '/pages/edit_drive.php?id=' . $id . '&connected=1');
                    exit;
                }
                throw new Exception('OAuth type mismatch.');
            } catch (Throwable $e) {
                error_log('Drive OAuth error: ' . $e->getMessage());
                header('Location: ' . ADMIN_URL . '/pages/edit_drive.php?id=' . $id . '&oauth_error=' . urlencode('OAuth connection failed. Please try again.'));
                exit;
            }

        case 'oauth_disconnect':
            $id = intval($_POST['id'] ?? 0);
            $drive = driveGetRow($conn, $id);
            if (!$drive) {
                throw new Exception('Drive connection not found.');
            }
            $config = json_decode($drive['config'], true) ?: [];
            unset($config['access_token'], $config['refresh_token'], $config['token_expires'], $config['connected_email'], $config['connected_name'], $config['connected_at']);
            driveUpdateConfig($conn, $id, $config);
            echo json_encode(['success' => true, 'message' => 'Account disconnected successfully.']);
            break;

        case 'test_drive':
            $id = intval($_POST['id'] ?? $_GET['id'] ?? 0);
            $drive = driveGetRow($conn, $id);
            if (!$drive) {
                throw new Exception('Drive connection not found.');
            }
            $config = json_decode($drive['config'], true) ?: [];
            $type = $drive['type'];
            if ($type === 'network_map') {
                $root = normalizeDriveRoot($config['path'] ?? '');
                $real = realpath($root);
                if ($real === false || !is_dir($real)) {
                    throw new Exception('Folder path does not exist or is not readable: ' . $root);
                }
                echo json_encode(['success' => true, 'message' => 'Local folder is accessible.']);
            } elseif ($type === 'ftp') {
                $conn_id = @ftp_connect($config['host'] ?? '', intval($config['port'] ?? 21), 15);
                if (!$conn_id || !@ftp_login($conn_id, $config['user'] ?? 'anonymous', $config['pass'] ?? '')) {
                    if ($conn_id) {
                        @ftp_close($conn_id);
                    }
                    throw new Exception('FTP connection/authentication failed.');
                }
                ftp_pasv($conn_id, true);
                $list = @ftp_mlsd($conn_id, '/');
                ftp_close($conn_id);
                if ($list === false) {
                    throw new Exception('Connected, but unable to list the remote folder.');
                }
                echo json_encode(['success' => true, 'message' => 'FTP connection successful.']);
            } elseif ($type === 'sftp') {
                $rows = sftpListDirShallow($drive, '/');
                echo json_encode(['success' => true, 'message' => 'SFTP connection successful. Found ' . count($rows) . ' item(s) in root.']);
            } elseif ($type === 'google_drive') {
                if (empty($config['access_token']) && empty($config['refresh_token'])) {
                    throw new Exception('Google Drive is not connected yet.');
                }
                $about = googleApiRequest($drive, $conn, 'GET', 'about?fields=user(displayName,emailAddress)');
                $email = $about['user']['emailAddress'] ?? '';
                echo json_encode(['success' => true, 'message' => 'Google Drive connected' . ($email ? ' as ' . $email : '') . '.']);
            } elseif ($type === 'dropbox') {
                if (empty($config['access_token']) && empty($config['refresh_token'])) {
                    throw new Exception('Dropbox is not connected yet.');
                }
                $acc = dropboxApiRequest($drive, $conn, 'users/get_current_account', null);
                $email = $acc['email'] ?? '';
                echo json_encode(['success' => true, 'message' => 'Dropbox connected' . ($email ? ' as ' . $email : '') . '.']);
            } else {
                throw new Exception('Unsupported drive type.');
            }
            break;

        case 'delete_drive':
            $id = intval($_POST['id'] ?? $_POST['drive_id'] ?? $_GET['id'] ?? $_GET['drive_id'] ?? 0);
            if ($id <= 0) {
                throw new Exception('Drive connection ID is required.');
            }

            $stmt = $conn->prepare("SELECT id FROM configured_drives WHERE id = ?");
            $stmt->execute([$id]);
            if (!$stmt->fetchColumn()) {
                throw new Exception('Drive connection not found.');
            }

            // Clean up index explicitly
            $stmt = $conn->prepare("DELETE FROM indexed_files WHERE drive_id = ?");
            $stmt->execute([$id]);

            $stmt = $conn->prepare("DELETE FROM configured_drives WHERE id = ?");
            $stmt->execute([$id]);

            // Clean up sync status file and cached listings
            $statusFile = driveSyncStatusFile($id);
            if (is_file($statusFile)) {
                @unlink($statusFile);
            }
            clearDriveCache($id);

            echo json_encode(['success' => true, 'id' => $id, 'message' => 'Drive connection removed.']);
            break;

        case 'sync_drive':
            $id = $_POST['id'] ?? $_GET['id'] ?? 0;
            if (empty($id)) {
                throw new Exception('Drive connection ID is required.');
            }
            $stmt = $conn->prepare("SELECT id FROM configured_drives WHERE id = ?");
            $stmt->execute([$id]);
            if (!$stmt->fetchColumn()) {
                throw new Exception('Drive connection not found.');
            }
            if (!claimSync($id)) {
                echo json_encode(['success' => true, 'async' => true, 'already_running' => true, 'message' => 'Drive sync is already running.']);
                break;
            }
            startBackgroundSync($conn, $id);
            break;

        case 'sync_status':
            $id = intval($_GET['id'] ?? 0);
            if (empty($id)) {
                throw new Exception('Drive connection ID is required.');
            }
            echo json_encode(['success' => true, 'status' => readSyncStatus($id)]);
            break;

        case 'list_files':
            $id = $_GET['id'] ?? 0;
            $path = $_GET['path'] ?? '/';
            $offset = max(0, intval($_GET['offset'] ?? 0));
            $limit = intval($_GET['limit'] ?? 500);
            if ($limit <= 0 || $limit > 1000) {
                $limit = 500;
            }

            $stmt = $conn->prepare("SELECT * FROM configured_drives WHERE id = ?");
            $stmt->execute([$id]);
            $drive = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$drive) {
                throw new Exception('Drive not found.');
            }

            $parent = normalizeDriveRelPath($path);
            $config = json_decode($drive['config'], true) ?: [];
            $syncStatus = readSyncStatus($id);
            $syncRunning = (($syncStatus['status'] ?? '') === 'running');

            $liveScanned = false;
            $files = null;
            $total = 0;

            if ($drive['type'] === 'network_map') {
                try {
                    $rows = scanNetworkDirShallow($id, $config['path'] ?? '', $parent);
                    $liveScanned = true;
                    if (!$syncRunning) {
                        replaceFolderIndex($conn, $id, $parent, $rows);
                    }
                    $total = count($rows);
                    $files = array_slice($rows, $offset, $limit);
                    foreach ($files as &$f) {
                        $f['is_dir'] = intval($f['is_dir']);
                    }
                    unset($f);
                } catch (Throwable $e) {
                    $files = null;
                }
            } elseif ($drive['type'] === 'ftp') {
                // Use the cached index when this folder is already indexed; otherwise scan it live once.
                $checkStmt = $conn->prepare("SELECT COUNT(*) FROM indexed_files WHERE drive_id = ? AND parent_path = ?");
                $checkStmt->execute([$id, $parent]);
                if (intval($checkStmt->fetchColumn()) === 0) {
                    try {
                        $rows = scanFtpDirShallow($drive, $parent);
                        $liveScanned = true;
                        if (!$syncRunning) {
                            replaceFolderIndex($conn, $id, $parent, $rows);
                        }
                        $total = count($rows);
                        $files = array_slice($rows, $offset, $limit);
                        foreach ($files as &$f) {
                            $f['is_dir'] = intval($f['is_dir']);
                        }
                        unset($f);
                    } catch (Throwable $e) {
                        $files = null;
                    }
                }
            } elseif ($drive['type'] === 'google_drive') {
                try {
                    $rows = googleListDir($drive, $conn, $parent);
                    $liveScanned = true;
                    if (!$syncRunning) {
                        replaceFolderIndex($conn, $id, $parent, $rows);
                    }
                    $total = count($rows);
                    $files = array_slice($rows, $offset, $limit);
                    foreach ($files as &$f) {
                        $f['is_dir'] = intval($f['is_dir']);
                    }
                    unset($f);
                } catch (Throwable $e) {
                    $files = null;
                }
            } elseif ($drive['type'] === 'dropbox') {
                try {
                    $rows = dropboxListDir($drive, $conn, $parent);
                    $liveScanned = true;
                    if (!$syncRunning) {
                        replaceFolderIndex($conn, $id, $parent, $rows);
                    }
                    $total = count($rows);
                    $files = array_slice($rows, $offset, $limit);
                    foreach ($files as &$f) {
                        $f['is_dir'] = intval($f['is_dir']);
                    }
                    unset($f);
                } catch (Throwable $e) {
                    $files = null;
                }
            } elseif ($drive['type'] === 'sftp') {
                try {
                    $rows = sftpListDirShallow($drive, $parent);
                    $liveScanned = true;
                    if (!$syncRunning) {
                        replaceFolderIndex($conn, $id, $parent, $rows);
                    }
                    $total = count($rows);
                    $files = array_slice($rows, $offset, $limit);
                    foreach ($files as &$f) {
                        $f['is_dir'] = intval($f['is_dir']);
                    }
                    unset($f);
                } catch (Throwable $e) {
                    $files = null;
                }
            }

            if ($files === null) {
                $countStmt = $conn->prepare("SELECT COUNT(*) FROM indexed_files WHERE drive_id = ? AND parent_path = ?");
                $countStmt->execute([$id, $parent]);
                $total = intval($countStmt->fetchColumn());

                $stmt = $conn->prepare("SELECT name, path, is_dir, size, modified FROM indexed_files WHERE drive_id = ? AND parent_path = ? ORDER BY is_dir DESC, name ASC LIMIT " . $limit . " OFFSET " . $offset);
                $stmt->execute([$id, $parent]);
                $files = $stmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($files as &$f) {
                    $f['is_dir'] = intval($f['is_dir']);
                }
                unset($f);
            }

            // Check if drive has ever been indexed
            $countStmt = $conn->prepare("SELECT COUNT(*) FROM indexed_files WHERE drive_id = ?");
            $countStmt->execute([$id]);
            $total_indexed = intval($countStmt->fetchColumn());

            echo json_encode([
                'success' => true,
                'drive_type' => $drive['type'],
                'files' => $files,
                'total' => $total,
                'offset' => $offset,
                'limit' => $limit,
                'has_more' => ($offset + count($files)) < $total,
                'needs_sync' => (!$liveScanned && $total_indexed === 0)
            ]);
            break;

        case 'create_folder':
            $id = $_POST['id'] ?? 0;
            $path = $_POST['path'] ?? '/';
            $folder_name = trim($_POST['folder_name'] ?? '');

            if ($folder_name === '' || $folder_name === '.' || $folder_name === '..' || preg_match('#[\\\\/]#', $folder_name)) {
                throw new Exception('Invalid folder name.');
            }

            $stmt = $conn->prepare("SELECT * FROM configured_drives WHERE id = ?");
            $stmt->execute([$id]);
            $drive = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$drive) {
                throw new Exception('Drive connection not found.');
            }

            $config = json_decode($drive['config'], true) ?: [];
            $parent = normalizeDriveRelPath($path);
            $target_dir = rtrim($parent, '/') . '/' . $folder_name;

            if ($drive['type'] === 'ftp') {
                $host = $config['host'] ?? '';
                $port = intval($config['port'] ?? 21);
                $user = $config['user'] ?? 'anonymous';
                $pass = $config['pass'] ?? '';

                $conn_id = @ftp_connect($host, $port, 15);
                if (!$conn_id || !@ftp_login($conn_id, $user, $pass)) {
                    throw new Exception("FTP Connection/Authentication failure.");
                }
                ftp_pasv($conn_id, true);
                if (!@ftp_mkdir($conn_id, $target_dir)) {
                    ftp_close($conn_id);
                    throw new Exception("Failed to create folder on FTP: $folder_name");
                }
                ftp_close($conn_id);
            } elseif ($drive['type'] === 'network_map') {
                $root = normalizeDriveRoot($config['path'] ?? '');
                $full_dir = rtrim($root, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($target_dir, '/'));
                if (!@mkdir($full_dir, 0777, true)) {
                    throw new Exception("Failed to create folder locally: $folder_name");
                }
            } elseif ($drive['type'] === 'google_drive') {
                $parentFolder = googleResolvePath($drive, $conn, $parent);
                if (($parentFolder['mimeType'] ?? '') !== 'application/vnd.google-apps.folder') {
                    throw new Exception('Parent path is not a folder.');
                }
                googleApiRequest($drive, $conn, 'POST', 'files?supportsAllDrives=true&fields=id,name', [
                    'name' => $folder_name,
                    'mimeType' => 'application/vnd.google-apps.folder',
                    'parents' => [$parentFolder['id']],
                ]);
            } elseif ($drive['type'] === 'dropbox') {
                dropboxApiRequest($drive, $conn, 'files/create_folder_v2', [
                    'path' => dropboxFullPath($config, $target_dir),
                    'autorename' => false,
                ]);
            } elseif ($drive['type'] === 'sftp') {
                sftpMkdir($config, sftpAbsPath($config, $target_dir));
            }

            // Update the index for this folder only (no full drive re-scan).
            $checkStmt = $conn->prepare("SELECT COUNT(*) FROM indexed_files WHERE drive_id = ? AND parent_path = ?");
            $checkStmt->execute([$id, $parent]);
            if (intval($checkStmt->fetchColumn()) > 0) {
                $delStmt = $conn->prepare("DELETE FROM indexed_files WHERE drive_id = ? AND path = ?");
                $delStmt->execute([$id, $target_dir]);
                $insStmt = $conn->prepare("INSERT INTO indexed_files (drive_id, name, path, is_dir, size, modified, parent_path) VALUES (?, ?, ?, 1, ?, ?, ?)");
                $insStmt->execute([$id, $folder_name, $target_dir, '—', date('Y-m-d H:i:s'), $parent]);
            }

            clearDriveCache($id);
            echo json_encode(['success' => true, 'message' => 'Folder created successfully.']);
            break;

        case 'delete_file':
            $id = $_POST['id'] ?? 0;
            $file_path = $_POST['path'] ?? '';

            if (empty($file_path)) {
                throw new Exception('Invalid path.');
            }

            $stmt = $conn->prepare("SELECT * FROM configured_drives WHERE id = ?");
            $stmt->execute([$id]);
            $drive = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$drive) {
                throw new Exception('Drive connection not found.');
            }

            $config = json_decode($drive['config'], true) ?: [];
            $normalized = normalizeDriveRelPath($file_path);

            if ($drive['type'] === 'ftp') {
                $host = $config['host'] ?? '';
                $port = intval($config['port'] ?? 21);
                $user = $config['user'] ?? 'anonymous';
                $pass = $config['pass'] ?? '';

                $conn_id = @ftp_connect($host, $port, 15);
                if (!$conn_id || !@ftp_login($conn_id, $user, $pass)) {
                    throw new Exception("FTP Connection/Authentication failure.");
                }
                ftp_pasv($conn_id, true);
                // Try deleting as file, if failed try directory
                if (!@ftp_delete($conn_id, $normalized)) {
                    if (!@ftp_rmdir($conn_id, $normalized)) {
                        ftp_close($conn_id);
                        throw new Exception("Failed to delete $normalized");
                    }
                }
                ftp_close($conn_id);
            } elseif ($drive['type'] === 'network_map') {
                $root = normalizeDriveRoot($config['path'] ?? '');
                $realRoot = realpath($root);
                $target = rtrim($root, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($normalized, '/'));
                $realTarget = realpath($target);
                if ($realRoot === false || $realTarget === false || !isPathInsideRoot($realTarget, $realRoot)) {
                    throw new Exception('Invalid path.');
                }
                if (is_dir($realTarget)) {
                    if (!@rmdir($realTarget)) {
                        throw new Exception("Failed to delete folder (ensure it is empty).");
                    }
                } else {
                    if (!@unlink($realTarget)) {
                        throw new Exception("Failed to delete file.");
                    }
                }
            } elseif ($drive['type'] === 'google_drive') {
                $target = googleResolvePath($drive, $conn, $normalized);
                googleApiRequest($drive, $conn, 'DELETE', 'files/' . rawurlencode($target['id']) . '?supportsAllDrives=true');
            } elseif ($drive['type'] === 'dropbox') {
                dropboxApiRequest($drive, $conn, 'files/delete_v2', [
                    'path' => dropboxFullPath($config, $normalized),
                ]);
            } elseif ($drive['type'] === 'sftp') {
                sftpDelete($config, sftpAbsPath($config, $normalized));
            }

            // Update the index directly (no full drive re-scan).
            $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $normalized) . '/%';
            $delStmt = $conn->prepare("DELETE FROM indexed_files WHERE drive_id = ? AND (path = ? OR path LIKE ?)");
            $delStmt->execute([$id, $normalized, $like]);

            clearDriveCache($id);
            echo json_encode(['success' => true, 'message' => 'Item deleted successfully.']);
            break;

        case 'get_share_info':
            $drive_id = $_GET['id'] ?? 0;
            $file_path = $_GET['path'] ?? '';

            if (empty($file_path)) {
                throw new Exception('Invalid path.');
            }

            $stmt = $conn->prepare("SELECT * FROM shared_items WHERE drive_id = ? AND file_path = ?");
            $stmt->execute([$drive_id, $file_path]);
            $share = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($share) {
                echo json_encode([
                    'success' => true,
                    'shared' => true,
                    'share_token' => $share['share_token'],
                    'share_type' => $share['share_type'],
                    'has_passcode' => !empty($share['passcode']),
                    'share_url' => SITE_URL . '/share.php?t=' . $share['share_token']
                ]);
            } else {
                echo json_encode([
                    'success' => true,
                    'shared' => false
                ]);
            }
            break;

        case 'share_item':
            $drive_id = $_POST['id'] ?? 0;
            $file_path = $_POST['path'] ?? '';
            $share_type = $_POST['share_type'] ?? 'public';
            $passcode = $_POST['passcode'] ?? '';

            if (empty($file_path)) {
                throw new Exception('Invalid path.');
            }

            // Check if already shared
            $stmt = $conn->prepare("SELECT * FROM shared_items WHERE drive_id = ? AND file_path = ?");
            $stmt->execute([$drive_id, $file_path]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            $hashed_passcode = !empty($passcode) ? password_hash($passcode, PASSWORD_BCRYPT) : null;
            $user_id = $current_user_id;

            if ($existing) {
                // Update existing share settings
                $stmt = $conn->prepare("UPDATE shared_items SET share_type = ?, passcode = ?, created_by = ? WHERE id = ?");
                $stmt->execute([$share_type, $hashed_passcode, $user_id, $existing['id']]);
                $token = $existing['share_token'];
            } else {
                // Create new share
                $token = bin2hex(random_bytes(16));
                $stmt = $conn->prepare("INSERT INTO shared_items (drive_id, file_path, share_token, share_type, passcode, created_by) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$drive_id, $file_path, $token, $share_type, $hashed_passcode, $user_id]);
            }

            echo json_encode([
                'success' => true,
                'message' => 'Share link generated successfully.',
                'share_token' => $token,
                'share_url' => SITE_URL . '/share.php?t=' . $token
            ]);
            break;

        case 'delete_share':
            $drive_id = $_POST['id'] ?? 0;
            $file_path = $_POST['path'] ?? '';

            if (empty($file_path)) {
                throw new Exception('Invalid path.');
            }

            $stmt = $conn->prepare("DELETE FROM shared_items WHERE drive_id = ? AND file_path = ?");
            $stmt->execute([$drive_id, $file_path]);

            echo json_encode(['success' => true, 'message' => 'Share link revoked successfully.']);
            break;

        case 'download_file':
            // Disable ALL error output — any PHP warning/notice corrupts the binary stream
            ini_set('display_errors', 0);
            error_reporting(0);

            // Release session lock immediately — essential for browser range requests
            // Without this, each range request blocks waiting for session, causing playback to fail
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }

            $id = $_GET['id'] ?? 0;
            $file_path = $_GET['path'] ?? '';

            if (empty($file_path)) {
                http_response_code(400);
                exit;
            }

            $stmt = $conn->prepare("SELECT * FROM configured_drives WHERE id = ?");
            $stmt->execute([$id]);
            $drive = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$drive) {
                http_response_code(404);
                exit;
            }

            $config = json_decode($drive['config'], true);

            if ($drive['type'] === 'network_map') {
                $root = rtrim(str_replace('\\', '/', $config['path'] ?? ''), '/');
                $rel  = '/' . ltrim(str_replace('\\', '/', $file_path), '/');
                $full_file = realpath(str_replace('/', DIRECTORY_SEPARATOR, $root . $rel));

                if ($full_file === false || !is_file($full_file)) {
                    http_response_code(404);
                    exit;
                }

                // Path traversal security check
                $norm_full = str_replace('\\', '/', $full_file);
                $norm_root = str_replace('\\', '/', realpath(str_replace('/', DIRECTORY_SEPARATOR, $root)));
                if (stripos($norm_full, $norm_root) !== 0) {
                    http_response_code(403);
                    exit;
                }

                // Reliable MIME type map (mime_content_type() unreliable on Windows XAMPP)
                $ext = strtolower(pathinfo($full_file, PATHINFO_EXTENSION));
                $mime_map = [
                    'mp4'  => 'video/mp4',
                    'webm' => 'video/webm',
                    'ogg'  => 'video/ogg',
                    'mkv'  => 'video/x-matroska',
                    'mov'  => 'video/quicktime',
                    'avi'  => 'video/x-msvideo',
                    'mp3'  => 'audio/mpeg',
                    'wav'  => 'audio/wav',
                    'aac'  => 'audio/aac',
                    'm4a'  => 'audio/mp4',
                    'flac' => 'audio/flac',
                    'jpg'  => 'image/jpeg',
                    'jpeg' => 'image/jpeg',
                    'png'  => 'image/png',
                    'gif'  => 'image/gif',
                    'webp' => 'image/webp',
                    'svg'  => 'image/svg+xml',
                    'pdf'  => 'application/pdf',
                ];
                $mime = $mime_map[$ext] ?? 'application/octet-stream';

                $size  = filesize($full_file);
                $start = 0;
                $end   = $size - 1;

                // Clear ALL output buffers
                while (ob_get_level()) ob_end_clean();

                header('Content-Type: ' . $mime);
                header('Accept-Ranges: bytes');
                header('Cache-Control: no-cache, no-store');
                header('Content-Disposition: inline; filename="' . basename($full_file) . '"');

                if (isset($_SERVER['HTTP_RANGE'])) {
                    if (preg_match('/bytes=\s*(\d+)-(\d*)/i', $_SERVER['HTTP_RANGE'], $m)) {
                        $start = intval($m[1]);
                        if (!empty($m[2])) $end = intval($m[2]);
                    }
                    http_response_code(206);
                    header("Content-Range: bytes $start-$end/$size");
                } else {
                    http_response_code(200);
                }

                $length = $end - $start + 1;
                header("Content-Length: $length");

                $fp = fopen($full_file, 'rb');
                fseek($fp, $start);
                $chunk = 8192; // 8KB chunks are safer for Windows UNC path streaming
                $remaining = $length;
                while (!feof($fp) && $remaining > 0) {
                    $read = min($chunk, $remaining);
                    echo fread($fp, $read);
                    flush();
                    $remaining -= $read;
                }
                fclose($fp);
                exit;


            } elseif ($drive['type'] === 'ftp') {
                $host = $config['host'] ?? '';
                $port = intval($config['port'] ?? 21);
                $user = urlencode($config['user'] ?? 'anonymous');
                $pass = urlencode($config['pass'] ?? '');
                
                $filename = basename($file_path);
                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                $video_exts = ['mp4', 'webm', 'ogg', 'mkv', 'mov'];
                $mime = 'application/octet-stream';
                if (in_array($ext, $video_exts)) {
                    $mime = 'video/' . ($ext === 'mkv' || $ext === 'mov' ? 'mp4' : $ext);
                }
                
                $clean_path = ltrim($file_path, '/');
                $ftp_url = "ftp://$user:$pass@$host:$port/$clean_path";
                
                $ctx = stream_context_create(['ftp' => ['overwrite' => false]]);
                $handle = @fopen($ftp_url, 'rb', false, $ctx);
                
                if ($handle) {
                    $conn_id = @ftp_connect($host, $port, 15);
                    $size = 0;
                    if ($conn_id) {
                        if (@ftp_login($conn_id, $config['user'] ?? 'anonymous', $config['pass'] ?? '')) {
                            $size = @ftp_size($conn_id, $file_path);
                        }
                        @ftp_close($conn_id);
                    }
                    
                    // Clean ALL output buffers before streaming
                    while (ob_get_level()) {
                        ob_end_clean();
                    }
                    
                    header('Content-Type: ' . $mime);
                    header('Accept-Ranges: bytes');
                    if ($size > 0) {
                        header('Content-Length: ' . $size);
                    }
                    header('Content-Disposition: inline; filename="' . $filename . '"');
                    
                    while (!feof($handle)) {
                        echo fread($handle, 8192);
                        flush();
                    }
                    fclose($handle);
                    exit;
                } else {
                    throw new Exception("Failed to stream file from FTP.");
                }
            } elseif ($drive['type'] === 'google_drive') {
                googleDownloadFile($drive, $conn, $file_path);
            } elseif ($drive['type'] === 'dropbox') {
                dropboxDownloadFile($drive, $conn, $file_path);
            } elseif ($drive['type'] === 'sftp') {
                sftpDownloadFile($config, $file_path);
            } // end elseif ftp
            break;
        case 'search_files':
            $q = $_GET['q'] ?? '';
            if (empty($q)) {
                echo json_encode(['success' => true, 'files' => []]);
                break;
            }
            $stmt = $conn->prepare("
                SELECT f.*, d.name as drive_name 
                FROM indexed_files f
                JOIN configured_drives d ON f.drive_id = d.id 
                WHERE f.name LIKE ? OR f.path LIKE ?
                ORDER BY f.is_dir DESC, f.name ASC LIMIT 20
            ");
            $stmt->execute(["%$q%", "%$q%"]);
            $files = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($files as &$f) {
                $f['is_dir'] = intval($f['is_dir']);
            }
            echo json_encode(['success' => true, 'files' => $files]);
            break;

        case 'optimize_database':
            $conn->query("OPTIMIZE TABLE indexed_files");
            $conn->query("OPTIMIZE TABLE shared_items");
            $conn->query("OPTIMIZE TABLE configured_drives");
            echo json_encode(['success' => true, 'message' => 'Database tables optimized successfully!']);
            break;

        default:
            throw new Exception('Invalid API action requested.');
    }
} catch (Throwable $e) {
    error_log('Drive API error: ' . $e->getMessage());
    $msg = $e->getMessage();
    if (stripos($msg, 'SQLSTATE') !== false || stripos($msg, 'Stack trace') !== false || preg_match('#[A-Za-z]:\\\\|/app/#', $msg)) {
        $msg = 'An unexpected error occurred.';
    }
    echo json_encode(['success' => false, 'error' => $msg]);
}
?>
