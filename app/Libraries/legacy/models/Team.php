<?php
require_once dirname(__DIR__) . '/bootstrap.php';

class Team {
    private $conn;
    private $table = 'team_members';

    public function __construct() {
        try {
            $db = new Database();
            $this->conn = $db->getConnection();
            $this->createTableIfNotExists();
        } catch (Exception $e) {
            error_log('Team Model Error: ' . $e->getMessage());
            throw $e;
        }
    }

    private function createTableIfNotExists() {
        $sql = "CREATE TABLE IF NOT EXISTS {$this->table} (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255),
            designation VARCHAR(255),
            department VARCHAR(255),
            email VARCHAR(255),
            phone VARCHAR(50),
            location VARCHAR(255),
            bio TEXT,
            skills TEXT,
            photo VARCHAR(500),
            linkedin VARCHAR(500),
            twitter VARCHAR(500),
            facebook VARCHAR(500),
            instagram VARCHAR(500),
            youtube VARCHAR(500),
            skype VARCHAR(500),
            website VARCHAR(500),
            joining_date DATE,
            display_order INT DEFAULT 0,
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $this->conn->exec($sql);
        
        // Add missing columns if table exists but is missing columns
        $this->addMissingColumns();
    }
    
    private function addMissingColumns() {
        // Make name nullable if it was created as NOT NULL
        try {
            $checkNotNull = "SELECT COUNT(*) as count FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$this->table}' AND COLUMN_NAME = 'name' AND IS_NULLABLE = 'NO'";
            $stmt = $this->conn->query($checkNotNull);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($result['count'] > 0) {
                $this->conn->exec("ALTER TABLE {$this->table} MODIFY COLUMN name VARCHAR(255)");
            }
        } catch (Exception $e) {
            // Ignore error
        }
        
        $columnsToAdd = [
            'department' => 'ADD COLUMN department VARCHAR(255) AFTER designation',
            'location' => 'ADD COLUMN location VARCHAR(255) AFTER phone',
            'skills' => 'ADD COLUMN skills TEXT AFTER bio',
            'instagram' => 'ADD COLUMN instagram VARCHAR(500) AFTER facebook',
            'youtube' => 'ADD COLUMN youtube VARCHAR(500) AFTER instagram',
            'skype' => 'ADD COLUMN skype VARCHAR(500) AFTER youtube',
            'website' => 'ADD COLUMN website VARCHAR(500) AFTER skype',
            'joining_date' => 'ADD COLUMN joining_date DATE AFTER website'
        ];
        
        foreach ($columnsToAdd as $column => $alterSql) {
            try {
                $checkColumn = "SELECT COUNT(*) as count FROM INFORMATION_SCHEMA.COLUMNS 
                    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$this->table}' AND COLUMN_NAME = '{$column}'";
                $stmt = $this->conn->query($checkColumn);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($result['count'] == 0) {
                    $this->conn->exec("ALTER TABLE {$this->table} {$alterSql}");
                }
            } catch (Exception $e) {
                // Column might already exist, ignore error
            }
        }
    }

    public function getAllMembers($active_only = false) {
        $query = "SELECT * FROM {$this->table}";
        if ($active_only) {
            $query .= " WHERE is_active = 1";
        }
        $query .= " ORDER BY display_order ASC, id DESC";
        
        $stmt = $this->conn->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMemberById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function createMember($data) {
        $stmt = $this->conn->prepare("INSERT INTO {$this->table} 
            (name, designation, department, email, phone, location, bio, skills, photo, linkedin, twitter, facebook, instagram, youtube, skype, website, joining_date, display_order, is_active) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        return $stmt->execute([
            $data['name'],
            $data['designation'] ?? '',
            $data['department'] ?? '',
            $data['email'] ?? '',
            $data['phone'] ?? '',
            $data['location'] ?? '',
            $data['bio'] ?? '',
            $data['skills'] ?? '',
            $data['photo'] ?? '',
            $data['linkedin'] ?? '',
            $data['twitter'] ?? '',
            $data['facebook'] ?? '',
            $data['instagram'] ?? '',
            $data['youtube'] ?? '',
            $data['skype'] ?? '',
            $data['website'] ?? '',
            $data['joining_date'] ?? null,
            $data['display_order'] ?? 0,
            $data['is_active'] ?? 1
        ]);
    }

    public function updateMember($id, $data) {
        $stmt = $this->conn->prepare("UPDATE {$this->table} 
            SET name = ?, designation = ?, department = ?, email = ?, phone = ?, location = ?, 
                bio = ?, skills = ?, photo = ?, linkedin = ?, twitter = ?, facebook = ?, 
                instagram = ?, youtube = ?, skype = ?, website = ?, joining_date = ?,
                display_order = ?, is_active = ?
            WHERE id = ?");
        
        return $stmt->execute([
            $data['name'],
            $data['designation'] ?? '',
            $data['department'] ?? '',
            $data['email'] ?? '',
            $data['phone'] ?? '',
            $data['location'] ?? '',
            $data['bio'] ?? '',
            $data['skills'] ?? '',
            $data['photo'] ?? '',
            $data['linkedin'] ?? '',
            $data['twitter'] ?? '',
            $data['facebook'] ?? '',
            $data['instagram'] ?? '',
            $data['youtube'] ?? '',
            $data['skype'] ?? '',
            $data['website'] ?? '',
            $data['joining_date'] ?? null,
            $data['display_order'] ?? 0,
            $data['is_active'] ?? 1,
            $id
        ]);
    }

    public function deleteMember($id) {
        $stmt = $this->conn->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getMaxOrder() {
        $stmt = $this->conn->query("SELECT MAX(display_order) as max_order FROM {$this->table}");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['max_order'] ?? 0;
    }
}
