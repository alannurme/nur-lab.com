<?php
require_once __DIR__ . '/bootstrap.php';

$token = $_GET['t'] ?? '';
$sub_path = $_GET['sub'] ?? '';

if (empty($token)) {
    showErrorPage("Invalid Share Link", "The sharing link is invalid or has expired.");
}

$db = new Database();
$conn = $db->getConnection();

// Fetch share record
$stmt = $conn->prepare("
    SELECT s.*, d.type as drive_type, d.config as drive_config, d.name as drive_name
    FROM shared_items s
    JOIN configured_drives d ON s.drive_id = d.id
    WHERE s.share_token = ?
");
$stmt->execute([$token]);
$share = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$share) {
    showErrorPage("Link Expired or Invalid", "This share link does not exist or has been revoked.");
}

// Check expiration
if (!empty($share['expires_at']) && strtotime($share['expires_at']) < time()) {
    showErrorPage("Link Expired", "This share link has expired.");
}

// Handle Passcode check
$is_authenticated = true;
if (!empty($share['passcode'])) {
    $session_key = 'share_auth_' . hash('sha256', (string) $token);
    if (isset($_POST['passcode'])) {
        $shareRateKey = 'share_pw_' . hash('sha256', (string) $token) . '_' . security_client_ip();
        if (! security_rate_limit($shareRateKey, 5, 600)) {
            $error_msg = "Too many incorrect attempts. Please wait 10 minutes and try again.";
            $is_authenticated = false;
        } elseif (password_verify((string) $_POST['passcode'], $share['passcode'])) {
            security_rate_limit_clear($shareRateKey);
            $_SESSION[$session_key] = true;
            header("Location: share.php?t=" . urlencode($token) . (!empty($sub_path) ? "&sub=" . urlencode($sub_path) : ""));
            exit;
        } else {
            $error_msg = "Incorrect passcode. Please try again.";
            $is_authenticated = false;
        }
    } elseif (!isset($_SESSION[$session_key]) || $_SESSION[$session_key] !== true) {
        $is_authenticated = false;
    }
}

if (!$is_authenticated) {
    showPasswordPrompt($share['file_path'], $error_msg ?? null);
}

// Resolve Full Path
$drive_config = json_decode($share['drive_config'], true);
$shared_root = $share['file_path'];
$target_path = $shared_root;

if (!empty($sub_path)) {
    // Strictly sanitize subpath to prevent traversal (reject any ".." segment).
    $raw_sub  = str_replace('\\', '/', (string) $sub_path);
    $segments = [];
    foreach (explode('/', $raw_sub) as $seg) {
        $seg = trim($seg);
        if ($seg === '' || $seg === '.') {
            continue;
        }
        if ($seg === '..' || strpos($seg, "\0") !== false) {
            showErrorPage("Invalid Path", "The requested path is not allowed.");
        }
        $segments[] = $seg;
    }
    $sub_path = $segments !== [] ? '/' . implode('/', $segments) : '';
    $target_path = rtrim($shared_root, '/') . $sub_path;
}

// Ensure the resolved target stays inside the shared root.
$norm_shared = rtrim(str_replace('\\', '/', (string) $shared_root), '/');
$norm_target = rtrim(str_replace('\\', '/', (string) $target_path), '/');
if ($norm_target !== $norm_shared && strpos($norm_target, $norm_shared . '/') !== 0) {
    showErrorPage("Invalid Path", "The requested path is not allowed.");
}

// Determine if target_path is a directory
$is_dir = false;
if ($share['drive_type'] === 'network_map') {
    $root = $drive_config['path'] ?? '';
    $full_file = $root . '/' . ltrim($target_path, '/');
    if (is_dir($full_file)) {
        $is_dir = true;
    }
} else if ($share['drive_type'] === 'ftp') {
    // For FTP, we assume it is a directory if it does not have an extension, or we can check on-demand.
    // Let's assume based on path or let listing logic verify it.
    // But standard is check if path ends with slash or if it lists successfully.
    // Let's implement directory check by trying to list or guess based on file extension.
    $ext = pathinfo($target_path, PATHINFO_EXTENSION);
    if (empty($ext) || $target_path[-1] == '/') {
        $is_dir = true;
    }
}

// Handle direct download action
if (isset($_GET['download']) && $_GET['download'] == 1 && !$is_dir) {
    // Increment download counter
    $stmt = $conn->prepare("UPDATE shared_items SET downloads_count = downloads_count + 1 WHERE id = ?");
    $stmt->execute([$share['id']]);

    if ($share['drive_type'] === 'network_map') {
        $root = $drive_config['path'] ?? '';
        $full_file = realpath($root . '/' . ltrim($target_path, '/'));
        if ($full_file === false || !security_path_within_root($full_file, $root) || !is_file($full_file)) {
            showErrorPage("File Not Found", "The requested file could not be found on storage.");
        }

        if (ob_get_level()) {
            ob_end_clean();
        }

        $size = filesize($full_file);
        $fmtime = filemtime($full_file);
        $mime = mime_content_type($full_file) ?: 'application/octet-stream';

        header('Content-Type: ' . $mime);
        header('Accept-Ranges: bytes');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $fmtime) . ' GMT');

        $start = 0;
        $end = $size - 1;

        if (isset($_SERVER['HTTP_RANGE'])) {
            if (preg_match('/bytes=\s*(\d+)-(\d*)/i', $_SERVER['HTTP_RANGE'], $matches)) {
                $start = intval($matches[1]);
                if (!empty($matches[2])) {
                    $end = intval($matches[2]);
                }
            }
            header('HTTP/1.1 206 Partial Content');
            header("Content-Range: bytes $start-$end/$size");
        }

        $length = $end - $start + 1;
        header("Content-Length: $length");
        header('Content-Disposition: attachment; filename="' . str_replace(['"', "\r", "\n"], '', basename($full_file)) . '"');

        $fp = fopen($full_file, 'rb');
        fseek($fp, $start);
        $buffer = 8192;
        while (!feof($fp) && ($pos = ftell($fp)) <= $end) {
            if ($pos + $buffer > $end) {
                $buffer = $end - $pos + 1;
            }
            echo fread($fp, $buffer);
            flush();
        }
        fclose($fp);
        exit;
    } elseif ($share['drive_type'] === 'ftp') {
        $host = $drive_config['host'] ?? '';
        $port = intval($drive_config['port'] ?? 21);
        $user = $drive_config['user'] ?? 'anonymous';
        $pass = $drive_config['pass'] ?? '';

        $conn_id = @ftp_connect($host, $port, 15);
        if (!$conn_id || !@ftp_login($conn_id, $user, $pass)) {
            showErrorPage("Connection Error", "Could not connect to FTP storage.");
        }
        ftp_pasv($conn_id, true);

        if (ob_get_level()) {
            ob_end_clean();
        }

        $temp = fopen('php://temp', 'r+');
        if (@ftp_fget($conn_id, $temp, $target_path, FTP_BINARY)) {
            rewind($temp);
            $fstats = fstat($temp);
            $size = $fstats['size'] ?? 0;
            $mime = 'application/octet-stream';
            
            header('Content-Type: ' . $mime);
            header('Content-Length: ' . $size);
            header('Content-Disposition: attachment; filename="' . str_replace(['"', "\r", "\n"], '', basename($target_path)) . '"');
            
            fpassthru($temp);
            fclose($temp);
            ftp_close($conn_id);
            exit;
        } else {
            fclose($temp);
            ftp_close($conn_id);
            showErrorPage("Download Failed", "Failed to retrieve the file from storage.");
        }
    }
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

// Fetch Files if Directory
$files_list = [];
if ($is_dir) {
    if ($share['drive_type'] === 'network_map') {
        $root = $drive_config['path'] ?? '';
        $full_dir = realpath($root . '/' . ltrim($target_path, '/'));

        if ($full_dir !== false && security_path_within_root($full_dir, $root) && is_dir($full_dir)) {
            $scan = scandir($full_dir);
            foreach ($scan as $item) {
                if ($item === '.' || $item === '..') continue;
                $item_path = $full_dir . '/' . $item;
                $rel_path = rtrim($sub_path, '/') . '/' . $item;
                $is_item_dir = is_dir($item_path);
                
                $files_list[] = [
                    'name' => $item,
                    'is_dir' => $is_item_dir,
                    'size' => $is_item_dir ? '—' : formatBytes(filesize($item_path)),
                    'modified' => date("Y-m-d H:i:s", filemtime($item_path)),
                    'sub_url' => $rel_path
                ];
            }
        }
    } elseif ($share['drive_type'] === 'ftp') {
        $host = $drive_config['host'] ?? '';
        $port = intval($drive_config['port'] ?? 21);
        $user = $drive_config['user'] ?? 'anonymous';
        $pass = $drive_config['pass'] ?? '';

        $conn_id = @ftp_connect($host, $port, 15);
        if ($conn_id && @ftp_login($conn_id, $user, $pass)) {
            ftp_pasv($conn_id, true);
            $raw_list = ftp_mlsd($conn_id, $target_path);
            if ($raw_list !== false) {
                foreach ($raw_list as $file) {
                    if ($file['name'] === '.' || $file['name'] === '..') continue;
                    $is_item_dir = ($file['type'] === 'dir');
                    $rel_path = rtrim($sub_path, '/') . '/' . $file['name'];
                    
                    $files_list[] = [
                        'name' => $file['name'],
                        'is_dir' => $is_item_dir,
                        'size' => $is_item_dir ? '—' : formatBytes($file['size'] ?? 0),
                        'modified' => isset($file['modify']) ? date("Y-m-d H:i:s", strtotime($file['modify'])) : '—',
                        'sub_url' => $rel_path
                    ];
                }
            }
            ftp_close($conn_id);
        }
    }
    // Sort directories first
    usort($files_list, function($a, $b) {
        return $b['is_dir'] - $a['is_dir'];
    });
}

// Page layout wrapper
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shared: <?php echo htmlspecialchars(basename($target_path)); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #ef4444;
            --primary-hover: #dc2626;
            --bg-dark: #09090b;
            --card-bg: rgba(255, 255, 255, 0.02);
            --border-color: rgba(255, 255, 255, 0.08);
            --text-main: #f4f4f5;
            --text-muted: #a1a1aa;
        }

        body {
            margin: 0;
            padding: 0;
            background-color: var(--bg-dark);
            color: var(--text-main);
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            background-image: radial-gradient(circle at top right, rgba(239, 68, 68, 0.08), transparent 400px), 
                              radial-gradient(circle at bottom left, rgba(59, 130, 246, 0.03), transparent 400px);
        }

        .container {
            width: 90%;
            max-width: 800px;
            margin: 40px auto;
        }

        .glass-card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 2.5rem;
            backdrop-filter: blur(20px);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
        }

        h2 {
            margin: 0 0 10px 0;
            font-size: 1.5rem;
            font-weight: 700;
        }

        .path-title {
            font-size: 0.95rem;
            color: var(--text-muted);
            margin-bottom: 25px;
            word-break: break-all;
            background: rgba(255,255,255,0.03);
            padding: 10px 14px;
            border-radius: 8px;
            border: 1px solid rgba(255,255,255,0.02);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: var(--primary);
            color: #fff;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s ease;
            font-size: 0.95rem;
        }

        .btn:hover {
            background: var(--primary-hover);
            transform: translateY(-2px);
        }

        /* File List Table */
        .file-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .file-table th, .file-table td {
            padding: 12px 16px;
            text-align: left;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }

        .file-table th {
            font-size: 0.82rem;
            text-transform: uppercase;
            color: var(--text-muted);
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        .file-table td {
            font-size: 0.9rem;
        }

        .file-table tbody tr {
            transition: background 0.2s;
        }

        .file-table tbody tr:hover {
            background: rgba(255,255,255,0.02);
        }

        .file-table a {
            color: var(--text-main);
            text-decoration: none;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .file-table a:hover {
            color: var(--primary);
        }

        .icon-dir {
            color: #f59e0b;
        }

        .icon-file {
            color: #94a3b8;
        }

        .breadcrumb {
            margin-bottom: 20px;
            font-size: 0.9rem;
            color: var(--text-muted);
        }

        .breadcrumb a {
            color: var(--text-muted);
            text-decoration: none;
        }

        .breadcrumb a:hover {
            color: #fff;
        }

        .empty-placeholder {
            text-align: center;
            padding: 40px 0;
            color: var(--text-muted);
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="breadcrumb">
            <a href="share.php?t=<?php echo urlencode($token); ?>"><i class="fas fa-home"></i> Shared Root</a>
            <?php
            if (!empty($sub_path)) {
                $parts = explode('/', trim($sub_path, '/'));
                $build = '';
                foreach ($parts as $p) {
                    $build .= '/' . $p;
                    echo ' <i class="fas fa-chevron-right" style="font-size: 10px; opacity: 0.5; margin: 0 4px;"></i> ';
                    echo '<a href="share.php?t=' . urlencode($token) . '&sub=' . urlencode($build) . '">' . htmlspecialchars($p) . '</a>';
                }
            }
            ?>
        </div>

        <div class="glass-card">
            <?php if ($is_dir): ?>
                <h2><i class="fas fa-folder-open text-warning me-2"></i> <?php echo htmlspecialchars(basename($target_path)); ?></h2>
                <div class="path-title">Shared Folder Directory Content</div>

                <table class="file-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Size</th>
                            <th>Last Modified</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($files_list)): ?>
                            <tr>
                                <td colspan="3" class="empty-placeholder">
                                    <i class="fas fa-folder-open fa-2x mb-2" style="opacity: 0.2;"></i><br>
                                    This directory is empty.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($files_list as $f): ?>
                                <tr>
                                    <td>
                                        <?php if ($f['is_dir']): ?>
                                            <a href="share.php?t=<?php echo urlencode($token); ?>&sub=<?php echo urlencode($f['sub_url']); ?>">
                                                <i class="fas fa-folder icon-dir"></i> <?php echo htmlspecialchars($f['name']); ?>
                                            </a>
                                        <?php else: ?>
                                            <a href="share.php?t=<?php echo urlencode($token); ?>&sub=<?php echo urlencode($f['sub_url']); ?>&download=1">
                                                <i class="far fa-file-alt icon-file"></i> <?php echo htmlspecialchars($f['name']); ?>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                    <td style="color: var(--text-muted); font-size: 0.85rem;"><?php echo htmlspecialchars((string) $f['size'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td style="color: var(--text-muted); font-size: 0.85rem;"><?php echo htmlspecialchars((string) $f['modified'], ENT_QUOTES, 'UTF-8'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

            <?php else: ?>
                <div style="text-align: center; padding: 20px 0;">
                    <i class="far fa-file-lines fa-5x mb-3" style="color: rgba(255,255,255,0.1); margin-bottom: 20px;"></i>
                    <h2><?php echo htmlspecialchars(basename($target_path)); ?></h2>
                    <div class="path-title">Shared File Access</div>
                    
                    <div style="margin-top: 30px;">
                        <a href="share.php?t=<?php echo urlencode($token); ?>&sub=<?php echo urlencode($sub_path); ?>&download=1" class="btn">
                            <i class="fas fa-download"></i> Download File
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
<?php
// Error layout page
function showErrorPage($title, $message) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo htmlspecialchars($title); ?></title>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <style>
            body {
                background: #09090b;
                color: #f4f4f5;
                font-family: 'Inter', sans-serif;
                display: flex;
                height: 100vh;
                margin: 0;
                align-items: center;
                justify-content: center;
                text-align: center;
            }
            .card {
                background: rgba(255,255,255,0.02);
                border: 1px solid rgba(255,255,255,0.08);
                padding: 3rem;
                border-radius: 16px;
                max-width: 400px;
                backdrop-filter: blur(20px);
            }
            h2 { color: #ef4444; margin-top: 0; }
            p { color: #a1a1aa; font-size: 0.95rem; line-height: 1.5; }
        </style>
    </head>
    <body>
        <div class="card">
            <i class="fas fa-exclamation-triangle fa-3x mb-3" style="color: #ef4444; margin-bottom: 15px;"></i>
            <h2><?php echo htmlspecialchars($title); ?></h2>
            <p><?php echo htmlspecialchars($message); ?></p>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Password prompt page
function showPasswordPrompt($item_path, $error_msg = null) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Password Protected Share</title>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <style>
            body {
                background: #09090b;
                color: #f4f4f5;
                font-family: 'Inter', sans-serif;
                display: flex;
                height: 100vh;
                margin: 0;
                align-items: center;
                justify-content: center;
            }
            .card {
                background: rgba(255,255,255,0.02);
                border: 1px solid rgba(255,255,255,0.08);
                padding: 2.5rem;
                border-radius: 16px;
                width: 100%;
                max-width: 380px;
                backdrop-filter: blur(20px);
                box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
            }
            h2 { margin-top: 0; font-size: 1.35rem; font-weight: 700; text-align: center; }
            p { color: #a1a1aa; font-size: 0.88rem; text-align: center; margin-bottom: 25px; word-break: break-all; }
            .input-group { margin-bottom: 20px; }
            input[type="password"] {
                width: 100%;
                box-sizing: border-box;
                padding: 12px 16px;
                background: rgba(0, 0, 0, 0.2);
                border: 1px solid rgba(255, 255, 255, 0.08);
                color: #fff;
                border-radius: 8px;
                outline: none;
                font-size: 0.95rem;
                transition: border-color 0.2s;
            }
            input[type="password"]:focus {
                border-color: #ef4444;
            }
            .btn {
                width: 100%;
                background: #ef4444;
                color: #fff;
                border: none;
                padding: 12px;
                border-radius: 8px;
                font-weight: 600;
                cursor: pointer;
                font-size: 0.95rem;
            }
            .btn:hover { background: #dc2626; }
            .error { color: #f87171; font-size: 0.85rem; margin-top: 8px; text-align: center; }
        </style>
    </head>
    <body>
        <div class="card">
            <div style="text-align: center; margin-bottom: 20px;">
                <i class="fas fa-lock fa-3x" style="color: #f59e0b;"></i>
            </div>
            <h2>Password Required</h2>
            <p>Accessing: <?php echo htmlspecialchars(basename($item_path)); ?></p>
            <form method="POST">
                <input type="hidden" name="csrf_test_name" value="<?php echo htmlspecialchars((string) (function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>">
                <div class="input-group">
                    <input type="password" name="passcode" placeholder="Enter share passcode" required autofocus>
                    <?php if ($error_msg): ?>
                        <div class="error"><?php echo htmlspecialchars($error_msg); ?></div>
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn"><i class="fas fa-unlock"></i> Unlock Link</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}
?>
