<?php
require_once dirname(__DIR__) . '/bootstrap.php';

class Category {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
        $this->createTablesIfNotExists();
    }

    private function createTablesIfNotExists() {
        // Service categories
        $this->conn->exec("CREATE TABLE IF NOT EXISTS service_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            slug VARCHAR(255) UNIQUE NOT NULL,
            description TEXT,
            icon VARCHAR(255),
            image VARCHAR(255),
            status VARCHAR(20) DEFAULT 'active',
            display_order INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        
        // Tool categories
        $this->conn->exec("CREATE TABLE IF NOT EXISTS tool_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            slug VARCHAR(255) UNIQUE NOT NULL,
            description TEXT,
            icon VARCHAR(255),
            image VARCHAR(255),
            status VARCHAR(20) DEFAULT 'active',
            display_order INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
    }

    private function getTable($type) {
        if ($type == 'tool') return 'tool_categories';
        return 'service_categories';
    }

    public function getAllCategories($type = 'service', $active_only = false, $limit = null) {
        $table = $this->getTable($type);
        $query = "SELECT * FROM {$table}";
        if ($active_only) {
            $query .= " WHERE status = 'active'";
        }
        $query .= " ORDER BY display_order ASC, name ASC";
        
        if ($limit) {
            $query .= " LIMIT " . intval($limit);
        }
        
        $stmt = $this->conn->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createCategory($type, $data) {
        $table = $this->getTable($type);
        $stmt = $this->conn->prepare("INSERT INTO {$table} (name, slug, description, icon, display_order, status) VALUES (?, ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['name'],
            $data['slug'] ?? '',
            $data['description'] ?? '',
            $data['icon'] ?? '',
            $data['display_order'] ?? 0,
            $data['status'] ?? 'active'
        ]);
    }

    public function updateCategory($type, $id, $data) {
        $table = $this->getTable($type);
        $stmt = $this->conn->prepare("UPDATE {$table} SET name = ?, slug = ?, description = ?, icon = ?, display_order = ?, status = ? WHERE id = ?");
        return $stmt->execute([
            $data['name'],
            $data['slug'] ?? '',
            $data['description'] ?? '',
            $data['icon'] ?? '',
            $data['display_order'] ?? 0,
            $data['status'] ?? 'active',
            $id
        ]);
    }

    public function deleteCategory($type, $id) {
        $table = $this->getTable($type);
        $stmt = $this->conn->prepare("DELETE FROM {$table} WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function updateOrder($type, $orderData) {
        $table = $this->getTable($type);
        $this->conn->beginTransaction();
        try {
            $stmt = $this->conn->prepare("UPDATE {$table} SET display_order = ? WHERE id = ?");
            foreach ($orderData as $item) {
                $stmt->execute([$item['order'], $item['id']]);
            }
            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollBack();
            return false;
        }
    }
}
?>
