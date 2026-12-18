<?php
require_once dirname(__DIR__) . '/bootstrap.php';
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// For download_file actions, we don't want requireLogin() to redirect to login.php on session loss
// Instead, if they are not logged in, we return 401 Unauthorized directly.
if ($action === 'download_file') {
    if (!isLoggedIn()) {
        http_response_code(401);
        exit('Unauthorized. Please log in.');
    }
} else {
    requireLogin();
}

// Capture session data we need, then release the session lock immediately.
// Long-running actions (sync, search, etc.) must never block other admin pages.
$current_user_id = $_SESSION['user_id'] ?? 1;
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}


$db = new Database();
$conn = $db->getConnection();

// Only set JSON content-type for non-streaming actions
if ($action !== 'download_file') {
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
            writeSyncStatus($drive_id, [
                'status' => 'error',
                'phase' => 'error',
                'started_at' => $startedAt,
                'finished_at' => time(),
                'count' => 0,
                'message' => $e->getMessage(),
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

try {
    switch ($action) {
        case 'edit_drive':
            $id = $_POST['id'] ?? 0;
            $name = $_POST['name'] ?? '';
            $type = $_POST['type'] ?? '';
            $config = $_POST['config'] ?? [];

            if (empty($id) || empty($name) || empty($type)) {
                throw new Exception('Connection ID, name, and type are required.');
            }

            $stmt = $conn->prepare("UPDATE configured_drives SET name = ?, type = ?, config = ? WHERE id = ?");
            $stmt->execute([$name, $type, json_encode($config), $id]);

            echo json_encode(['success' => true, 'message' => 'Drive connection updated successfully.']);
            break;

        case 'add_drive':
            $name = $_POST['name'] ?? '';
            $type = $_POST['type'] ?? '';
            $config = $_POST['config'] ?? [];

            if (empty($name) || empty($type)) {
                throw new Exception('Drive name and type are required.');
            }

            $stmt = $conn->prepare("INSERT INTO configured_drives (name, type, config, status) VALUES (?, ?, ?, 'Active')");
            $stmt->execute([$name, $type, json_encode($config)]);

            echo json_encode(['success' => true, 'message' => 'Drive added successfully.']);
            break;

        case 'delete_drive':
            $id = $_POST['id'] ?? 0;
            
            // Clean up index explicitly
            $stmt = $conn->prepare("DELETE FROM indexed_files WHERE drive_id = ?");
            $stmt->execute([$id]);

            $stmt = $conn->prepare("DELETE FROM configured_drives WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true, 'message' => 'Drive connection removed.']);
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
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
