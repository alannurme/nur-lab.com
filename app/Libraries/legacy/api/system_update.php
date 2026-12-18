<?php
/**
 * System Update API
 * Handles ZIP package extraction and database schema updates
 */
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Start output buffering early to catch any unintentional output (like PHP notices)
ob_start();

// Initial error reporting settings
error_reporting(E_ALL);
ini_set('display_errors', 0); // Turn off early, but config.php might override this

header('Content-Type: application/json');

try {
    require_once dirname(__DIR__) . '/bootstrap.php';

    // IMPORTANT: Force error display OFF after config.php might have turned it on
    ini_set('display_errors', 0);
    error_reporting(E_ALL);

    // Check Admin Access
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        throw new Exception('Access Denied', 403);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid Request Method', 405);
    }

    if (!isset($_FILES['update_zip'])) {
        throw new Exception('No update package uploaded');
    }

    $file = $_FILES['update_zip'];
    
    /* Removed filename restriction */
    // if ($file['name'] !== 'update.zip') {
    //     throw new Exception('File must be named update.zip');
    // }

    // Validate Extension
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    if (strtolower($ext) !== 'zip') {
        throw new Exception('Invalid file format. ZIP expected.');
    }

    $zipPath = $file['tmp_name'];
    $extractPath = realpath(ROOTPATH); // Project root
    
    if (!$extractPath) {
        throw new Exception('Could not determine project root path.');
    }

    if (!class_exists('ZipArchive')) {
        throw new Exception('ZipArchive extension is not enabled on this server.');
    }

    $zip = new ZipArchive;
    if ($zip->open($zipPath) === TRUE) {
        $projectRoot = $extractPath . DIRECTORY_SEPARATOR;
        $backupDir = $projectRoot . 'backups';
        if (!is_dir($backupDir)) mkdir($backupDir, 0755, true);
        
        // MySQL Backup
        $backupName = 'mysql_backup_' . date('Y-m-d_H-i-s') . '.sql';
        $backupPath = $backupDir . DIRECTORY_SEPARATOR . $backupName;
        
        // Try mysqldump first
        $mysqldumpFound = false;
        if (function_exists('exec')) {
            $cmd = "mysqldump --host=" . DB_HOST . " --user=" . DB_USER . " --password=" . escapeshellarg(DB_PASS) . " --single-transaction " . DB_NAME . " > " . escapeshellarg($backupPath);
            @exec($cmd, $output, $result);
            if ($result === 0 && file_exists($backupPath)) {
                $mysqldumpFound = true;
            }
        }
        
        if (!$mysqldumpFound) {
            // PHP-based backup fallback
            $sql = getSQLDump(DB_HOST, DB_NAME, DB_USER, DB_PASS);
            file_put_contents($backupPath, $sql);
        }

        // Extract files one by one to exclude all database related files
        $failCount = 0;
        $failedFiles = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $filename = $zip->getNameIndex($i);
            
            // SECURITY: Skip database files to prevent overwriting user data
            if (
                preg_match('/\.(db|sqlite|sqlite3)$/i', $filename) || 
                strpos(strtolower($filename), 'database/') !== false ||
                strpos($filename, 'config/config.php') !== false || // Protect config
                basename($filename) === '.user.ini' || // Often immutable/locked
                basename($filename) === '.htaccess'    // Protect server config
            ) {
                continue;
            }
            
            // if ($filename === 'update.zip') continue; // Allow it if present inside the zip

            if (!$zip->extractTo($extractPath, $filename)) {
                $failCount++;
                $failedFiles[] = $filename;
            }
        }
        
        $zip->close();

        if ($failCount === 0) {
            // Fully Automated Schema Sync
            require_once dirname(__DIR__) . '/utils/SchemaTool.php';
            $schemaFile = $projectRoot . 'backend/config/schema.sql';
            if (file_exists($schemaFile)) {
                SchemaTool::apply($schemaFile);
                // We keep the file in backend/config for future reference/sync
            }

            // Also support migrations folder if present for complex data changes
            require_once dirname(__DIR__) . '/models/DatabaseMigration.php';
            $migrationModel = new DatabaseMigration();
            $migrationDir = $projectRoot . 'migrations';
            if (is_dir($migrationDir)) {
                $migrationModel->runMigrations($migrationDir);
            }

            sendJSONResponse(['success' => true, 'message' => 'System updated successfully.']);
        } else {
            $fileList = implode(', ', array_slice($failedFiles, 0, 5));
            if (count($failedFiles) > 5) $fileList .= '... and ' . (count($failedFiles) - 5) . ' more';
            throw new Exception("Extraction failed for: $fileList. Check file permissions.");
        }
    } else {
        throw new Exception('Failed to open ZIP package. File might be corrupted.');
    }

} catch (Throwable $e) {
    $code = is_numeric($e->getCode()) && $e->getCode() > 0 ? (int)$e->getCode() : 500;
    // Log the actual error for the admin
    error_log("System Update Error: (" . get_class($e) . ") " . $e->getMessage());
    
    sendJSONResponse([
        'success' => false, 
        'message' => $e->getMessage()
    ], $code);
}

/**
 * Helper to send JSON and terminate correctly
 */
function sendJSONResponse($data, $status_code = 200) {
    // Clear any previous output buffers (like notices)
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    
    http_response_code($status_code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * PHP-based MySQL backup function
 */
function getSQLDump($host, $dbname, $user, $pass) {
    $sql = "-- PHP Fallback Backup\n";
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($tables as $table) {
            $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_ASSOC);
            $sql .= "\n\n" . $create['Create Table'] . ";\n\n";
            
            $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                $values = array_map(function($val) use ($pdo) {
                    if ($val === null) return 'NULL';
                    return $pdo->quote($val);
                }, array_values($row));
                $sql .= "INSERT INTO `$table` VALUES (" . implode(', ', $values) . ");\n";
            }
        }
    } catch (PDOException $e) {
        $sql .= "-- Backup failed: " . $e->getMessage();
    }
    return $sql;
}
?>
