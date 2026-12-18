<?php
require_once dirname(__DIR__) . '/bootstrap.php';

class Service {
    private $conn;
    private $table = 'services';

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
            features TEXT,
            packages TEXT,
            price DECIMAL(10,2) DEFAULT 0.00,
            external_url VARCHAR(500),
            icon VARCHAR(255),
            image VARCHAR(255),
            category_id INT,
            category VARCHAR(255),
            status VARCHAR(20) DEFAULT 'active',
            display_order INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        $this->conn->exec($sql);
        $this->addMissingColumns();
    }

    private function addMissingColumns() {
        $columns = [
            'features' => "TEXT AFTER short_description",
            'packages' => "TEXT AFTER features",
            'price' => "DECIMAL(10,2) DEFAULT 0.00 AFTER packages",
            'external_url' => "VARCHAR(500) AFTER price",
            'image' => "VARCHAR(255) AFTER icon",
            'category' => "VARCHAR(255) AFTER category_id",
            'updated_at' => "TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"
        ];

        foreach ($columns as $column => $definition) {
            try {
                $stmt = $this->conn->query("SHOW COLUMNS FROM {$this->table} LIKE '$column'");
                if ($stmt->rowCount() == 0) {
                    $this->conn->exec("ALTER TABLE {$this->table} ADD COLUMN $column $definition");
                }
            } catch (PDOException $e) {
                // Silently skip if error
            }
        }
    }

    private function generateSlug($title) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
        $originalSlug = $slug;
        $count = 1;
        
        while (true) {
            $stmt = $this->conn->prepare("SELECT id FROM {$this->table} WHERE slug = ?");
            $stmt->execute([$slug]);
            if ($stmt->rowCount() == 0) break;
            $slug = $originalSlug . '-' . $count++;
        }
        
        return $slug;
    }

    public function getAllServices($active_only = false, $limit = null) {
        $query = "SELECT * FROM {$this->table}";
        if ($active_only) {
            $query .= " WHERE status = 'active'";
        }
        $query .= " ORDER BY display_order ASC";
        
        if ($limit) {
            $query .= " LIMIT " . intval($limit);
        }
        
        $stmt = $this->conn->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getServiceById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function createService($data) {
        if (empty($data['slug'])) {
            $data['slug'] = $this->generateSlug($data['title']);
        }

        $stmt = $this->conn->prepare("INSERT INTO {$this->table} (title, slug, short_description, description, features, packages, icon, price, image, category_id, category, external_url, status, display_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['title'],
            $data['slug'],
            $data['short_description'] ?? '',
            $data['description'],
            $data['features'] ?? '',
            $data['packages'] ?? null,
            $data['icon'] ?? '',
            $data['price'] ?? 0,
            $data['image'] ?? null,
            $data['category_id'] ?? null,
            $data['category'] ?? '',
            $data['external_url'] ?? null,
            $data['status'] ?? 'active',
            $data['display_order'] ?? 0
        ]);
    }

    public function updateService($id, $data) {
        if (empty($data['slug'])) {
            // Keep old slug if not updated
            $oldService = $this->getServiceById($id);
            $data['slug'] = $oldService['slug'] ?? $this->generateSlug($data['title']);
        }

        $stmt = $this->conn->prepare("UPDATE {$this->table} SET title = ?, slug = ?, short_description = ?, description = ?, features = ?, packages = ?, icon = ?, price = ?, image = ?, category_id = ?, category = ?, external_url = ?, status = ?, display_order = ? WHERE id = ?");
        return $stmt->execute([
            $data['title'],
            $data['slug'],
            $data['short_description'] ?? '',
            $data['description'],
            $data['features'] ?? '',
            $data['packages'] ?? null,
            $data['icon'] ?? '',
            $data['price'] ?? 0,
            $data['image'] ?? null,
            $data['category_id'] ?? null,
            $data['category'] ?? '',
            $data['external_url'] ?? null,
            $data['status'] ?? 'active',
            $data['display_order'] ?? 0,
            $id
        ]);
    }

    public function deleteService($id) {
        $stmt = $this->conn->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function toggleActive($id) {
        $stmt = $this->conn->prepare("UPDATE {$this->table} SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function updateServiceOrder($items) {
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
