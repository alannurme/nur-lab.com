<?php
require_once dirname(__DIR__) . '/bootstrap.php';

class User {
    private $conn;
    private $table = 'users';

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
        $this->createTablesIfNotExists();
    }

    private function createTablesIfNotExists() {
        // Create users table if not exists
        $sql = "CREATE TABLE IF NOT EXISTS {$this->table} (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            full_name VARCHAR(100),
            role VARCHAR(20) DEFAULT 'user',
            status VARCHAR(20) DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $this->conn->exec($sql);
        
        // Create login_logs table if not exists
        $logSql = "CREATE TABLE IF NOT EXISTS login_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            username VARCHAR(50),
            ip_address VARCHAR(45),
            user_agent TEXT,
            status VARCHAR(20),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $this->conn->exec($logSql);
        
        // Add created_at column to login_logs if it doesn't exist
        try {
            $this->conn->exec("ALTER TABLE login_logs ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
        } catch (PDOException $e) {
            // Column already exists, ignore
        }

        // Ensure extended user profile columns exist
        $profileColumns = [
            'phone'             => 'VARCHAR(30) DEFAULT NULL',
            'alt_phone'         => 'VARCHAR(30) DEFAULT NULL',
            'gender'            => 'VARCHAR(20) DEFAULT NULL',
            'date_of_birth'     => 'DATE DEFAULT NULL',
            'blood_group'       => 'VARCHAR(10) DEFAULT NULL',
            'nid'               => 'VARCHAR(50) DEFAULT NULL',
            'passport_number'   => 'VARCHAR(50) DEFAULT NULL',
            'nationality'       => 'VARCHAR(100) DEFAULT NULL',
            'religion'          => 'VARCHAR(50) DEFAULT NULL',
            'marital_status'    => 'VARCHAR(30) DEFAULT NULL',
            'present_address'   => 'VARCHAR(255) DEFAULT NULL',
            'permanent_address' => 'VARCHAR(255) DEFAULT NULL',
            'city'              => 'VARCHAR(100) DEFAULT NULL',
            'state'             => 'VARCHAR(100) DEFAULT NULL',
            'postal_code'       => 'VARCHAR(20) DEFAULT NULL',
            'country'           => 'VARCHAR(100) DEFAULT NULL',
            'company'           => 'VARCHAR(150) DEFAULT NULL',
            'designation'       => 'VARCHAR(150) DEFAULT NULL',
            'department'        => 'VARCHAR(150) DEFAULT NULL',
            'website'           => 'VARCHAR(255) DEFAULT NULL',
            'linkedin'          => 'VARCHAR(255) DEFAULT NULL',
            'bio'               => 'TEXT NULL',
            'avatar'            => 'VARCHAR(255) DEFAULT NULL',
            'languages'         => 'VARCHAR(255) DEFAULT NULL',
            'skills'            => 'VARCHAR(255) DEFAULT NULL',
            'billing_first_name'  => 'VARCHAR(100) DEFAULT NULL',
            'billing_last_name'   => 'VARCHAR(100) DEFAULT NULL',
            'billing_company'     => 'VARCHAR(150) DEFAULT NULL',
            'billing_country'     => 'VARCHAR(100) DEFAULT NULL',
            'billing_city'        => 'VARCHAR(100) DEFAULT NULL',
            'billing_address'     => 'VARCHAR(255) DEFAULT NULL',
            'billing_address2'    => 'VARCHAR(255) DEFAULT NULL',
            'billing_state'       => 'VARCHAR(100) DEFAULT NULL',
            'billing_postal_code' => 'VARCHAR(30) DEFAULT NULL',
            'billing_phone'       => 'VARCHAR(30) DEFAULT NULL',
            'billing_tax_id'      => 'VARCHAR(50) DEFAULT NULL',
            'email_verified'      => 'TINYINT(1) NOT NULL DEFAULT 0',
            'verification_token'  => 'VARCHAR(255) DEFAULT NULL',
            'email_verification_code'       => 'VARCHAR(10) DEFAULT NULL',
            'email_verification_expires_at' => 'DATETIME DEFAULT NULL',
        ];
        foreach ($profileColumns as $column => $definition) {
            try {
                $check = $this->conn->query("SHOW COLUMNS FROM {$this->table} LIKE " . $this->conn->quote($column));
                if (! $check->fetch()) {
                    $this->conn->exec("ALTER TABLE {$this->table} ADD COLUMN {$column} {$definition}");
                }
            } catch (PDOException $e) {
                // Column already exists or could not be added, ignore
            }
        }
    }

    public function login($username, $password, $remember = false) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $status = 'failed';
        $user_id = $user ? $user['id'] : null;

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'] ?? $user['name'] ?? '';
            $_SESSION['role'] = $user['role'] ?? 'user';
            $_SESSION['email'] = $user['email'];
            $status = 'success';
            
            if ($remember) {
                $token = bin2hex(random_bytes(32));
                try {
                    $check = $this->conn->query("SHOW COLUMNS FROM {$this->table} LIKE 'remember_token'");
                    if (!$check->fetch()) {
                        $this->conn->exec("ALTER TABLE {$this->table} ADD COLUMN remember_token VARCHAR(255) DEFAULT NULL");
                    }
                    $stmtUpdate = $this->conn->prepare("UPDATE {$this->table} SET remember_token = ? WHERE id = ?");
                    $stmtUpdate->execute([$token, $user['id']]);
                    setcookie('admin_remember_user', $user['id'] . ':' . $token, time() + 86400 * 30, "/");
                } catch (Exception $e) {}
            }
            
            $this->logActivity($user_id, $username, 'success');
            return true;
        }
        
        $this->logActivity($user_id, $username, 'failed');
        return false;
    }

    private function logActivity($user_id, $username, $status) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        $stmt = $this->conn->prepare("INSERT INTO login_logs (user_id, username, ip_address, user_agent, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$user_id, $username, $ip, $ua, $status]);
    }

    public function logout() {
        session_destroy();
        return true;
    }

    public function getAllUsers() {
        $stmt = $this->conn->query("SELECT id, username, email, full_name, avatar, status, role, created_at FROM {$this->table} ORDER BY created_at DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function adminRoles() {
        return [
            'admin'     => 'Administration',
            'manager'   => 'Manager',
            'editor'    => 'Editor',
            'moderator' => 'Moderator',
            'support'   => 'Support',
        ];
    }

    /**
     * Generate a secure random password for accounts created without one.
     */
    public static function generatePassword(int $length = 12): string {
        $length = max(8, $length);
        $upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        $lower = 'abcdefghijkmnopqrstuvwxyz';
        $digits = '23456789';
        $symbols = '!@#$%&*?';
        $all = $upper . $lower . $digits . $symbols;

        $chars = [
            $upper[random_int(0, strlen($upper) - 1)],
            $lower[random_int(0, strlen($lower) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
            $symbols[random_int(0, strlen($symbols) - 1)],
        ];

        for ($i = count($chars); $i < $length; $i++) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }

        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }

    public function getUsersByRole($role) {
        $stmt = $this->conn->prepare("SELECT id, username, email, full_name, avatar, phone, country, city, email_verified, status, role, created_at FROM {$this->table} WHERE role = ? ORDER BY created_at DESC");
        $stmt->execute([$role]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUsersByRoles(array $roles) {
        if (empty($roles)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($roles), '?'));
        $stmt = $this->conn->prepare("SELECT id, username, email, full_name, avatar, status, role, created_at FROM {$this->table} WHERE role IN ({$placeholders}) ORDER BY created_at DESC");
        $stmt->execute(array_values($roles));
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUserById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function createUser($data) {
        $fields = [
            'username'            => $data['username'],
            'email'               => $data['email'],
            'password'            => password_hash($data['password'], PASSWORD_BCRYPT),
            'full_name'           => $data['full_name'],
            'role'                => $data['role'] ?? 'user',
            'status'              => $data['status'] ?? 'active',
            'email_verified'      => (int) ($data['email_verified'] ?? 0),
            'avatar'              => $data['avatar'] ?? null,
            'phone'               => $data['phone'] ?? null,
            'alt_phone'           => $data['alt_phone'] ?? null,
            'gender'              => $data['gender'] ?? null,
            'date_of_birth'       => !empty($data['date_of_birth']) ? $data['date_of_birth'] : null,
            'blood_group'         => $data['blood_group'] ?? null,
            'nid'                 => $data['nid'] ?? null,
            'passport_number'     => $data['passport_number'] ?? null,
            'nationality'         => $data['nationality'] ?? null,
            'religion'            => $data['religion'] ?? null,
            'marital_status'      => $data['marital_status'] ?? null,
            'present_address'     => $data['present_address'] ?? null,
            'address'             => $data['address'] ?? ($data['present_address'] ?? null),
            'permanent_address'   => $data['permanent_address'] ?? null,
            'city'                => $data['city'] ?? null,
            'state'               => $data['state'] ?? null,
            'postal_code'         => $data['postal_code'] ?? null,
            'country'             => $data['country'] ?? null,
            'company'             => $data['company'] ?? null,
            'designation'         => $data['designation'] ?? null,
            'department'          => $data['department'] ?? null,
            'website'             => $data['website'] ?? null,
            'linkedin'            => $data['linkedin'] ?? null,
            'bio'                 => $data['bio'] ?? null,
            'languages'           => $data['languages'] ?? null,
            'skills'              => $data['skills'] ?? null,
            'billing_first_name'  => $data['billing_first_name'] ?? null,
            'billing_last_name'   => $data['billing_last_name'] ?? null,
            'billing_company'     => $data['billing_company'] ?? null,
            'billing_country'     => $data['billing_country'] ?? null,
            'billing_city'        => $data['billing_city'] ?? null,
            'billing_address'     => $data['billing_address'] ?? null,
            'billing_address2'    => $data['billing_address2'] ?? null,
            'billing_state'       => $data['billing_state'] ?? null,
            'billing_postal_code' => $data['billing_postal_code'] ?? null,
            'billing_phone'       => $data['billing_phone'] ?? null,
            'billing_tax_id'      => $data['billing_tax_id'] ?? null,
        ];

        $columns = implode(', ', array_keys($fields));
        $placeholders = implode(', ', array_fill(0, count($fields), '?'));
        $stmt = $this->conn->prepare("INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})");
        return $stmt->execute(array_values($fields));
    }

    public function updateUser($id, $data) {
        $fields = [
            'username'            => $data['username'],
            'email'               => $data['email'],
            'full_name'           => $data['full_name'],
            'role'                => $data['role'] ?? 'user',
            'status'              => $data['status'] ?? 'active',
            'email_verified'      => (int) ($data['email_verified'] ?? 0),
        ];

        $optionalFields = [
            'phone', 'present_address', 'city', 'state', 'postal_code', 'country',
            'company', 'designation', 'website', 'linkedin', 'bio', 'languages', 'skills',
            'billing_first_name', 'billing_last_name', 'billing_company', 'billing_country',
            'billing_city', 'billing_address', 'billing_address2', 'billing_state',
            'billing_postal_code', 'billing_phone', 'billing_tax_id', 'avatar',
            'alt_phone', 'gender', 'date_of_birth', 'blood_group', 'nid', 'passport_number',
            'nationality', 'religion', 'marital_status', 'permanent_address', 'department',
        ];
        foreach ($optionalFields as $column) {
            if (array_key_exists($column, $data)) {
                $fields[$column] = $column === 'date_of_birth' && empty($data[$column]) ? null : $data[$column];
            }
        }

        if (array_key_exists('address', $data)) {
            $fields['address'] = $data['address'];
        } elseif (array_key_exists('present_address', $data)) {
            $fields['address'] = $data['present_address'];
        }

        if (isset($data['password']) && !empty($data['password'])) {
            $fields['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        }

        $set = implode(', ', array_map(static fn ($col) => "{$col} = ?", array_keys($fields)));
        $stmt = $this->conn->prepare("UPDATE {$this->table} SET {$set}, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        return $stmt->execute([...array_values($fields), $id]);
    }

    public function deleteUser($id) {
        $stmt = $this->conn->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
?>
