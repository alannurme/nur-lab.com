<?php
require_once dirname(__DIR__) . '/bootstrap.php';

class SchemaTool {
    private static $schemaPath = ROOTPATH . 'backend/config/schema.sql';

    /**
     * Export database schema to a file
     */
    public static function export() {
        try {
            $db = new Database();
            $conn = $db->getConnection();
            
            $tables = $conn->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            $schemaSql = "-- Auto-Generated Schema\n-- Date: " . date('Y-m-d H:i:s') . "\n\nSET FOREIGN_KEY_CHECKS = 0;\n\n";

            foreach ($tables as $table) {
                $createTable = $conn->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_ASSOC);
                $sql = $createTable['Create Table'];
                $sql = str_replace('CREATE TABLE', 'CREATE TABLE IF NOT EXISTS', $sql);
                $schemaSql .= $sql . ";\n\n";
            }
            $schemaSql .= "SET FOREIGN_KEY_CHECKS = 1;";
            
            $dir = dirname(self::$schemaPath);
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            
            return file_put_contents(self::$schemaPath, $schemaSql) !== false;
        } catch (Throwable $e) {
            error_log("Schema export failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Apply schema from the file to the database
     */
    public static function apply($customPath = null) {
        $path = $customPath ?? self::$schemaPath;
        if (!file_exists($path)) return false;

        try {
            $db = new Database();
            $conn = $db->getConnection();
            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            $schemaContent = file_get_contents($path);
            $statements = array_filter(array_map('trim', explode(';', $schemaContent)));
            
            foreach ($statements as $statement) {
                if (empty($statement) || strpos($statement, '--') === 0) continue;
                try {
                    $conn->exec($statement);
                } catch (Exception $e) {
                    // Skip if item already exists
                }
            }
            return true;
        } catch (Throwable $e) {
            error_log("Schema apply failed: " . $e->getMessage());
            return false;
        }
    }
}
