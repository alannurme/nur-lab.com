<?php
require_once dirname(__DIR__) . '/bootstrap.php';

class Tool {
    private $conn;
    private $table = 'tools';

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
        $this->createTableIfNotExists();
    }

    private function createTableIfNotExists() {
        $sql = "CREATE TABLE IF NOT EXISTS {$this->table} (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            slug VARCHAR(255) UNIQUE NOT NULL,
            description TEXT,
            short_description VARCHAR(500),
            icon VARCHAR(255),
            category_id INT,
            page_slug VARCHAR(255),
            content TEXT,
            component_name VARCHAR(255),
            external_url VARCHAR(500),
            status VARCHAR(20) DEFAULT 'active',
            display_order INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $this->conn->exec($sql);
        
        // Add missing columns to existing table
        $this->addMissingColumns();
    }
    
    private function addMissingColumns() {
        try {
            // Check and add page_slug column if not exists
            $stmt = $this->conn->query("SHOW COLUMNS FROM {$this->table} LIKE 'page_slug'");
            if ($stmt->rowCount() == 0) {
                $this->conn->exec("ALTER TABLE {$this->table} ADD COLUMN page_slug VARCHAR(255) AFTER category_id");
            }
            // Check and add content column if not exists
            $stmt = $this->conn->query("SHOW COLUMNS FROM {$this->table} LIKE 'content'");
            if ($stmt->rowCount() == 0) {
                $this->conn->exec("ALTER TABLE {$this->table} ADD COLUMN content TEXT AFTER page_slug");
            }
            // Check and add component_name column if not exists
            $stmt = $this->conn->query("SHOW COLUMNS FROM {$this->table} LIKE 'component_name'");
            if ($stmt->rowCount() == 0) {
                $this->conn->exec("ALTER TABLE {$this->table} ADD COLUMN component_name VARCHAR(255) AFTER content");
            }
            // Check and add external_url column if not exists
            $stmt = $this->conn->query("SHOW COLUMNS FROM {$this->table} LIKE 'external_url'");
            if ($stmt->rowCount() == 0) {
                $this->conn->exec("ALTER TABLE {$this->table} ADD COLUMN external_url VARCHAR(500) AFTER component_name");
            }
        } catch (PDOException $e) {
            // Ignore errors - column might already exist
        }
    }

    public function getAllTools($active_only = false, $limit = null) {
        $query = "SELECT t.*, tc.name as category 
                FROM {$this->table} t
                LEFT JOIN tool_categories tc ON t.category_id = tc.id";
        if ($active_only) {
            $query .= " WHERE t.status = 'active'";
        }
        $query .= " ORDER BY t.display_order ASC";
        
        if ($limit) {
            $query .= " LIMIT " . intval($limit);
        }
        
        $stmt = $this->conn->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getToolById($id) {
        $stmt = $this->conn->prepare("SELECT t.*, tc.name as category 
                FROM {$this->table} t
                LEFT JOIN tool_categories tc ON t.category_id = tc.id
                WHERE t.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getToolBySlug($slug) {
        $stmt = $this->conn->prepare("SELECT t.*, tc.name as category 
                FROM {$this->table} t
                LEFT JOIN tool_categories tc ON t.category_id = tc.id
                WHERE t.slug = ?");
        $stmt->execute([$slug]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function createTool($data) {
        $stmt = $this->conn->prepare("INSERT INTO {$this->table} (title, slug, description, short_description, icon, image, price, category_id, page_slug, content, component_name, external_url, status, display_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['title'],
            $data['slug'],
            $data['description'] ?? '',
            $data['short_description'] ?? '',
            $data['icon'] ?? '',
            $data['image'] ?? '',
            $data['price'] ?? 0,
            $data['category_id'] ?? null,
            $data['page_slug'] ?? null,
            $data['content'] ?? '',
            $data['component_name'] ?? '',
            $data['external_url'] ?? '',
            $data['status'] ?? 'active',
            $data['display_order'] ?? 0
        ]);
    }

    public function updateTool($id, $data) {
        $stmt = $this->conn->prepare("UPDATE {$this->table} SET title = ?, slug = ?, description = ?, short_description = ?, icon = ?, image = ?, price = ?, category_id = ?, page_slug = ?, content = ?, component_name = ?, external_url = ?, status = ?, display_order = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        return $stmt->execute([
            $data['title'],
            $data['slug'],
            $data['description'] ?? '',
            $data['short_description'] ?? '',
            $data['icon'] ?? '',
            $data['image'] ?? '',
            $data['price'] ?? 0,
            $data['category_id'] ?? null,
            $data['page_slug'] ?? null,
            $data['content'] ?? '',
            $data['component_name'] ?? '',
            $data['external_url'] ?? '',
            $data['status'] ?? 'active',
            $data['display_order'] ?? 0,
            $id
        ]);
    }

    public function deleteTool($id) {
        $stmt = $this->conn->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function toggleActive($id) {
        $stmt = $this->conn->prepare("UPDATE {$this->table} SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function updateToolOrder($items) {
        $sql = "UPDATE {$this->table} SET display_order = ? WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        
        $this->conn->beginTransaction();
        try {
            foreach ($items as $index => $id) {
                $stmt->execute([$index + 1, $id]); 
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
