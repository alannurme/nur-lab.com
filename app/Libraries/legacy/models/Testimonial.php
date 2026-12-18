<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
}

require_once dirname(__DIR__) . '/bootstrap.php';

class Testimonial {
    private $conn;
    private $table = 'testimonials';

    public function __construct() {
        try {
            $db = new Database();
            $this->conn = $db->getConnection();
            $this->createTableIfNotExists();
        } catch (Exception $e) {
            error_log('Testimonial Model Error: ' . $e->getMessage());
            throw $e;
        }
    }

    private function createTableIfNotExists() {
        try {
            $sql = "CREATE TABLE IF NOT EXISTS {$this->table} (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL,
                company VARCHAR(255),
                position VARCHAR(255),
                quote TEXT,
                photo VARCHAR(500),
                rating INT DEFAULT 5,
                display_order INT DEFAULT 0,
                is_active TINYINT(1) DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $this->conn->exec($sql);
            error_log("Testimonials table created successfully");
        } catch (PDOException $e) {
            error_log("Error creating testimonials table: " . $e->getMessage());
            throw $e;
        }
    }

    public function getAllTestimonials($active_only = false) {
        $query = "SELECT * FROM {$this->table}";
        if ($active_only) {
            $query .= " WHERE is_active = 1";
        }
        $query .= " ORDER BY display_order ASC, id DESC";
        
        $stmt = $this->conn->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTestimonialById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function createTestimonial($data) {
        try {
            $stmt = $this->conn->prepare("INSERT INTO {$this->table} 
                (name, company, position, quote, photo, rating, display_order, is_active) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            
            $result = $stmt->execute([
                $data['name'],
                $data['company'] ?? '',
                $data['position'] ?? '',
                $data['quote'] ?? '',
                $data['photo'] ?? '',
                $data['rating'] ?? 5,
                $data['display_order'] ?? 0,
                $data['is_active'] ?? 1
            ]);
            
            error_log("Testimonial insert result: " . ($result ? 'success' : 'failed'));
            return $result;
        } catch (PDOException $e) {
            error_log("Error creating testimonial: " . $e->getMessage());
            throw $e;
        }
    }

    public function updateTestimonial($id, $data) {
        $stmt = $this->conn->prepare("UPDATE {$this->table} 
            SET name = ?, company = ?, position = ?, quote = ?, photo = ?, rating = ?, display_order = ?, is_active = ?
            WHERE id = ?");
        
        return $stmt->execute([
            $data['name'],
            $data['company'] ?? '',
            $data['position'] ?? '',
            $data['quote'] ?? '',
            $data['photo'] ?? '',
            $data['rating'] ?? 5,
            $data['display_order'] ?? 0,
            $data['is_active'] ?? 1,
            $id
        ]);
    }

    public function deleteTestimonial($id) {
        $stmt = $this->conn->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getMaxOrder() {
        $stmt = $this->conn->query("SELECT MAX(display_order) as max_order FROM {$this->table}");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['max_order'] ?? 0;
    }
}
