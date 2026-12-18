<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

/**
 * Prepare Update Package API
 * 1. Generates schema.sql
 * 2. Creates a zip of the project (excluding sensitive/unnecessary files)
 * 3. Triggers download
 */

// 1. Generate Schema
try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $tables = $conn->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    $schemaSql = "-- Fully Automated Schema Export\n-- Generated on: " . date('Y-m-d H:i:s') . "\n\nSET FOREIGN_KEY_CHECKS = 0;\n\n";

    foreach ($tables as $table) {
        $createTable = $conn->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_ASSOC);
        $sql = $createTable['Create Table'];
        $sql = str_replace('CREATE TABLE', 'CREATE TABLE IF NOT EXISTS', $sql);
        $schemaSql .= $sql . ";\n\n";
    }
    $schemaSql .= "SET FOREIGN_KEY_CHECKS = 1;";
    file_put_contents(ROOTPATH . 'schema.sql', $schemaSql);

    // 2. Create ZIP
    $zip = new ZipArchive();
    $zipName = 'update.zip';
    $zipPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $zipName;

    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
        throw new Exception("Cannot create zip file");
    }

    $rootPath = realpath(ROOTPATH);
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($rootPath),
        RecursiveIteratorIterator::LEAVES_ONLY
    );

    foreach ($files as $name => $file) {
        if (!$file->isDir()) {
            $filePath = $file->getRealPath();
            $relativePath = substr($filePath, strlen($rootPath) + 1);
            $relativePath = str_replace('\\', '/', $relativePath);

            // Exclude list
            if (
                strpos($relativePath, 'backups/') === 0 ||
                strpos($relativePath, '.git/') === 0 ||
                strpos($relativePath, 'update.zip') !== false ||
                strpos($relativePath, 'config/config.php') !== false ||
                basename($relativePath) === '.user.ini' ||
                basename($relativePath) === 'verify_migration.php' ||
                basename($relativePath) === 'update_tools_db.php' ||
                basename($relativePath) === 'export_schema.php' ||
                basename($relativePath) === 'prepare_update.php'
            ) {
                continue;
            }

            $zip->addFile($filePath, $relativePath);
        }
    }

    $zip->close();

    // 3. Download
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $zipName . '"');
    header('Content-Length: ' . filesize($zipPath));
    header('Pragma: no-cache');
    header('Expires: 0');
    readfile($zipPath);
    unlink($zipPath); // Clean up temp file
    exit;

} catch (Throwable $e) {
    die("Error preparing update: " . $e->getMessage());
}
