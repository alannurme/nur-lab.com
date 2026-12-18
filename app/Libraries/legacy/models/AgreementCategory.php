<?php
/**
 * Agreement Category Model
 * Handles all database operations for agreement categories
 */

class AgreementCategory {
    private $conn;
    private $table = 'agreement_categories';
    
    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }
    
    /**
     * Create the agreement_categories table if it doesn't exist
     */
    public function createTable() {
        $sql = "CREATE TABLE IF NOT EXISTS {$this->table} (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            description TEXT,
            content_template TEXT,
            is_default TINYINT(1) DEFAULT 0,
            sort_order INT DEFAULT 0,
            status VARCHAR(50) DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        try {
            $this->conn->exec($sql);
            return true;
        } catch (PDOException $e) {
            error_log("Error creating agreement_categories table: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create a new category
     */
    public function create($data) {
        $sql = "INSERT INTO {$this->table} (
            name, description, content_template, is_default, sort_order, status
        ) VALUES (
            :name, :description, :content_template, :is_default, :sort_order, :status
        )";
        
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':name' => $data['name'],
                ':description' => $data['description'] ?? null,
                ':content_template' => $data['content_template'] ?? null,
                ':is_default' => $data['is_default'] ?? 0,
                ':sort_order' => $data['sort_order'] ?? 0,
                ':status' => $data['status'] ?? 'active'
            ]);
            
            return $this->conn->lastInsertId();
        } catch (PDOException $e) {
            error_log("Error creating agreement category: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update an existing category
     */
    public function update($id, $data) {
        $sql = "UPDATE {$this->table} SET
            name = :name,
            description = :description,
            content_template = :content_template,
            is_default = :is_default,
            sort_order = :sort_order,
            status = :status,
            updated_at = CURRENT_TIMESTAMP
            WHERE id = :id";
        
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':id' => $id,
                ':name' => $data['name'],
                ':description' => $data['description'] ?? null,
                ':content_template' => $data['content_template'] ?? null,
                ':is_default' => $data['is_default'] ?? 0,
                ':sort_order' => $data['sort_order'] ?? 0,
                ':status' => $data['status'] ?? 'active'
            ]);
            
            return true;
        } catch (PDOException $e) {
            error_log("Error updating agreement category: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get category by ID
     */
    public function getById($id) {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id";
        
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':id' => $id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting agreement category: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get all categories
     */
    public function getAll($filters = []) {
        $sql = "SELECT * FROM {$this->table} WHERE 1=1";
        $params = [];
        
        if (!empty($filters['status'])) {
            $sql .= " AND status = :status";
            $params[':status'] = $filters['status'];
        }
        
        $sql .= " ORDER BY sort_order ASC, name ASC";
        
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting agreement categories: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Delete a category
     */
    public function delete($id) {
        $sql = "DELETE FROM {$this->table} WHERE id = :id";
        
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':id' => $id]);
            return true;
        } catch (PDOException $e) {
            error_log("Error deleting agreement category: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Count categories
     */
    public function count($filters = []) {
        $sql = "SELECT COUNT(*) FROM {$this->table} WHERE 1=1";
        $params = [];
        
        if (!empty($filters['status'])) {
            $sql .= " AND status = :status";
            $params[':status'] = $filters['status'];
        }
        
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Error counting agreement categories: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Get default category
     */
    public function getDefault() {
        $sql = "SELECT * FROM {$this->table} WHERE is_default = 1 AND status = 'active' LIMIT 1";
        
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting default agreement category: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update sort order
     */
    public function updateSortOrder($id, $sortOrder) {
        $sql = "UPDATE {$this->table} SET sort_order = :sort_order, updated_at = CURRENT_TIMESTAMP WHERE id = :id";
        
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':id' => $id, ':sort_order' => $sortOrder]);
            return true;
        } catch (PDOException $e) {
            error_log("Error updating sort order: " . $e->getMessage());
            return false;
        }
    }
}
