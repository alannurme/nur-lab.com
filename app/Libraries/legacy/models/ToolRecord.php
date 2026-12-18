<?php
require_once dirname(__DIR__) . '/bootstrap.php';

class ToolRecord
{
    private $conn;
    private $table = 'tool_generated_data';

    public function __construct()
    {
        $db         = new Database();
        $this->conn = $db->getConnection();
        $this->createTableIfNotExists();
    }

    private function createTableIfNotExists()
    {
        $this->conn->exec("CREATE TABLE IF NOT EXISTS {$this->table} (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tool_id INT NOT NULL,
            title VARCHAR(255) DEFAULT 'Untitled Record',
            data LONGTEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
    }

    public function saveRecord($tool_id, $title, $data)
    {
        $stmt = $this->conn->prepare("INSERT INTO {$this->table} (tool_id, title, data) VALUES (?, ?, ?)");

        return $stmt->execute([$tool_id, $title, json_encode($data)]);
    }
}
