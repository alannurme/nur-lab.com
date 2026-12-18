<?php
require_once dirname(__DIR__) . '/bootstrap.php';

class SaasService {
    private $conn;
    private $table = 'saas_services';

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
            short_description VARCHAR(500) DEFAULT NULL,
            description TEXT,
            category VARCHAR(255) DEFAULT '',
            price_label VARCHAR(100) DEFAULT '',
            icon VARCHAR(255) DEFAULT 'fas fa-rocket',
            image VARCHAR(500) DEFAULT NULL,
            website_url VARCHAR(500) NOT NULL,
            status VARCHAR(20) DEFAULT 'active',
            display_order INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $this->conn->exec($sql);
        $this->addMissingColumns();
    }

    private function addMissingColumns() {
        $columns = [
            'short_description' => "VARCHAR(500) DEFAULT NULL AFTER slug",
            'description' => "TEXT AFTER short_description",
            'category' => "VARCHAR(255) DEFAULT '' AFTER description",
            'price_label' => "VARCHAR(100) DEFAULT '' AFTER category",
            'icon' => "VARCHAR(255) DEFAULT 'fas fa-rocket' AFTER price_label",
            'image' => "VARCHAR(500) DEFAULT NULL AFTER icon",
            'website_url' => "VARCHAR(500) NOT NULL AFTER image",
            'status' => "VARCHAR(20) DEFAULT 'active' AFTER website_url",
            'display_order' => "INT DEFAULT 0 AFTER status",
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

    public function generateSlug($title, $ignoreId = 0) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
        if ($slug === '') {
            $slug = 'saas-service';
        }
        $originalSlug = $slug;
        $count = 1;

        while (true) {
            $stmt = $this->conn->prepare("SELECT id FROM {$this->table} WHERE slug = ? AND id != ?");
            $stmt->execute([$slug, (int) $ignoreId]);
            if ($stmt->rowCount() == 0) break;
            $slug = $originalSlug . '-' . $count++;
        }

        return $slug;
    }

    public function getAllSaasServices($active_only = false) {
        $query = "SELECT * FROM {$this->table}";
        if ($active_only) {
            $query .= " WHERE status = 'active'";
        }
        $query .= " ORDER BY display_order ASC, id ASC";

        $stmt = $this->conn->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSaasServiceById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function createSaasService($data) {
        if (empty($data['slug'])) {
            $data['slug'] = $this->generateSlug($data['title']);
        }

        $stmt = $this->conn->prepare("INSERT INTO {$this->table} (title, slug, short_description, description, category, price_label, icon, image, website_url, status, display_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['title'],
            $data['slug'],
            $data['short_description'] ?? '',
            $data['description'] ?? '',
            $data['category'] ?? '',
            $data['price_label'] ?? '',
            $data['icon'] ?? 'fas fa-rocket',
            $data['image'] ?? null,
            $data['website_url'],
            $data['status'] ?? 'active',
            $data['display_order'] ?? 0
        ]);
    }

    public function updateSaasService($id, $data) {
        if (empty($data['slug'])) {
            $oldService = $this->getSaasServiceById($id);
            $data['slug'] = $oldService['slug'] ?? $this->generateSlug($data['title'], $id);
        }

        $stmt = $this->conn->prepare("UPDATE {$this->table} SET title = ?, slug = ?, short_description = ?, description = ?, category = ?, price_label = ?, icon = ?, image = ?, website_url = ?, status = ?, display_order = ? WHERE id = ?");
        return $stmt->execute([
            $data['title'],
            $data['slug'],
            $data['short_description'] ?? '',
            $data['description'] ?? '',
            $data['category'] ?? '',
            $data['price_label'] ?? '',
            $data['icon'] ?? 'fas fa-rocket',
            $data['image'] ?? null,
            $data['website_url'],
            $data['status'] ?? 'active',
            $data['display_order'] ?? 0,
            $id
        ]);
    }

    public function deleteSaasService($id) {
        $stmt = $this->conn->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function toggleActive($id) {
        $stmt = $this->conn->prepare("UPDATE {$this->table} SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
?>
