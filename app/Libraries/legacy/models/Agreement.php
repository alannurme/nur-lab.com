<?php
/**
 * Agreement Model
 * Handles all database operations for agreements
 */

class Agreement {
    private $conn;
    private $table = 'agreements';
    
    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }
    
    /**
     * Create the agreements table if it doesn't exist
     */
    public function createTable() {
        $sql = "CREATE TABLE IF NOT EXISTS {$this->table} (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            agreement_type VARCHAR(50) DEFAULT 'service',
            party_name VARCHAR(255) NOT NULL,
            party_email VARCHAR(255),
            party_phone VARCHAR(255),
            party_address TEXT,
            party_type VARCHAR(50) DEFAULT 'individual',
            company_name VARCHAR(255),
            content TEXT NOT NULL,
            terms TEXT,
            effective_date DATE,
            expiry_date DATE,
            amount DECIMAL(10,2) DEFAULT 0,
            currency VARCHAR(10) DEFAULT 'USD',
            status VARCHAR(50) DEFAULT 'draft',
            created_by INT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        
        try {
            $this->conn->exec($sql);
            return true;
        } catch (PDOException $e) {
            error_log("Error creating agreements table: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Create a new agreement
     */
    public function create($data) {
        $sql = "INSERT INTO {$this->table} (
            title, agreement_type, party_name, party_email, party_phone, 
            party_address, party_type, company_name, content, terms,
            effective_date, expiry_date, amount, currency, status, created_by
        ) VALUES (
            :title, :agreement_type, :party_name, :party_email, :party_phone,
            :party_address, :party_type, :company_name, :content, :terms,
            :effective_date, :expiry_date, :amount, :currency, :status, :created_by
        )";
        
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':title' => $data['title'],
                ':agreement_type' => $data['agreement_type'] ?? 'service',
                ':party_name' => $data['party_name'],
                ':party_email' => $data['party_email'] ?? null,
                ':party_phone' => $data['party_phone'] ?? null,
                ':party_address' => $data['party_address'] ?? null,
                ':party_type' => $data['party_type'] ?? 'individual',
                ':company_name' => $data['company_name'] ?? null,
                ':content' => $data['content'],
                ':terms' => $data['terms'] ?? null,
                ':effective_date' => $data['effective_date'] ?? null,
                ':expiry_date' => $data['expiry_date'] ?? null,
                ':amount' => $data['amount'] ?? 0,
                ':currency' => $data['currency'] ?? 'USD',
                ':status' => $data['status'] ?? 'draft',
                ':created_by' => $data['created_by'] ?? null
            ]);
            
            return $this->conn->lastInsertId();
        } catch (PDOException $e) {
            error_log("Error creating agreement: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update an existing agreement
     */
    public function update($id, $data) {
        $sql = "UPDATE {$this->table} SET
            title = :title,
            agreement_type = :agreement_type,
            party_name = :party_name,
            party_email = :party_email,
            party_phone = :party_phone,
            party_address = :party_address,
            party_type = :party_type,
            company_name = :company_name,
            content = :content,
            terms = :terms,
            effective_date = :effective_date,
            expiry_date = :expiry_date,
            amount = :amount,
            currency = :currency,
            status = :status,
            updated_at = CURRENT_TIMESTAMP
            WHERE id = :id";
        
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':id' => $id,
                ':title' => $data['title'],
                ':agreement_type' => $data['agreement_type'] ?? 'service',
                ':party_name' => $data['party_name'],
                ':party_email' => $data['party_email'] ?? null,
                ':party_phone' => $data['party_phone'] ?? null,
                ':party_address' => $data['party_address'] ?? null,
                ':party_type' => $data['party_type'] ?? 'individual',
                ':company_name' => $data['company_name'] ?? null,
                ':content' => $data['content'],
                ':terms' => $data['terms'] ?? null,
                ':effective_date' => $data['effective_date'] ?? null,
                ':expiry_date' => $data['expiry_date'] ?? null,
                ':amount' => $data['amount'] ?? 0,
                ':currency' => $data['currency'] ?? 'USD',
                ':status' => $data['status'] ?? 'draft'
            ]);
            
            return true;
        } catch (PDOException $e) {
            error_log("Error updating agreement: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get agreement by ID
     */
    public function getById($id) {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id";
        
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':id' => $id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting agreement: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get all agreements with optional filters
     */
    public function getAll($filters = []) {
        $sql = "SELECT * FROM {$this->table} WHERE 1=1";
        $params = [];
        
        if (!empty($filters['status'])) {
            $sql .= " AND status = :status";
            $params[':status'] = $filters['status'];
        }
        
        if (!empty($filters['agreement_type'])) {
            $sql .= " AND agreement_type = :agreement_type";
            $params[':agreement_type'] = $filters['agreement_type'];
        }
        
        if (!empty($filters['search'])) {
            $sql .= " AND (title LIKE :search OR party_name LIKE :search OR company_name LIKE :search)";
            $params[':search'] = '%' . $filters['search'] . '%';
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting agreements: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Delete an agreement
     */
    public function delete($id) {
        $sql = "DELETE FROM {$this->table} WHERE id = :id";
        
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':id' => $id]);
            return true;
        } catch (PDOException $e) {
            error_log("Error deleting agreement: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Count agreements with optional status filter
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
            error_log("Error counting agreements: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Update agreement status
     */
    public function updateStatus($id, $status) {
        $sql = "UPDATE {$this->table} SET status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id";
        
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':id' => $id, ':status' => $status]);
            return true;
        } catch (PDOException $e) {
            error_log("Error updating agreement status: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get agreement statistics
     */
    public function getStats() {
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft,
                    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
                    SUM(CASE WHEN status = 'signed' THEN 1 ELSE 0 END) as signed,
                    SUM(CASE WHEN status = 'expired' THEN 1 ELSE 0 END) as expired,
                    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
                FROM {$this->table}";
        
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting agreement stats: " . $e->getMessage());
            return [
                'total' => 0,
                'draft' => 0,
                'active' => 0,
                'signed' => 0,
                'expired' => 0,
                'cancelled' => 0
            ];
        }
    }
}
