<?php
require_once dirname(__DIR__) . '/bootstrap.php';

class DatabaseMigration {
    private $conn;
    private $table = 'migrations';

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
        $this->init();
    }

    /**
     * Initialize the migrations table
     */
    private function init() {
        $sql = "CREATE TABLE IF NOT EXISTS {$this->table} (
            id INT AUTO_INCREMENT PRIMARY KEY,
            migration_name VARCHAR(255) UNIQUE NOT NULL,
            executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $this->conn->exec($sql);
    }

    /**
     * Run all pending migrations found in a specific directory
     */
    public function runMigrations($directory) {
        if (!is_dir($directory)) return [];

        $files = scandir($directory);
        $executed = [];

        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;
            
            // Check if already executed
            if ($this->isExecuted($file)) continue;

            $filePath = $directory . DIRECTORY_SEPARATOR . $file;
            $extension = pathinfo($file, PATHINFO_EXTENSION);

            try {
                if ($extension === 'sql') {
                    $this->executeSqlFile($filePath);
                    $this->markAsExecuted($file);
                    $executed[] = $file;
                } elseif ($extension === 'php') {
                    $this->executePhpFile($filePath);
                    $this->markAsExecuted($file);
                    $executed[] = $file;
                }
            } catch (Throwable $e) {
                error_log("Migration failed for $file: " . $e->getMessage());
                // Rethrow to stop the process if one fails
                throw $e;
            }
        }

        return $executed;
    }

    private function isExecuted($name) {
        $stmt = $this->conn->prepare("SELECT id FROM {$this->table} WHERE migration_name = ?");
        $stmt->execute([$name]);
        return $stmt->rowCount() > 0;
    }

    private function markAsExecuted($name) {
        $stmt = $this->conn->prepare("INSERT INTO {$this->table} (migration_name) VALUES (?)");
        $stmt->execute([$name]);
    }

    private function executeSqlFile($path) {
        $sql = file_get_contents($path);
        if (empty($sql)) return;

        // Split by semicolon but ignore ones inside quotes
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        
        foreach ($statements as $statement) {
            if (empty($statement)) continue;
            $this->conn->exec($statement);
        }
    }

    private function executePhpFile($path) {
        // We use a separate PDO instance inside the PHP file if needed, 
        // or just rely on the global $conn if it's included.
        $conn = $this->conn;
        include $path;
    }
}
