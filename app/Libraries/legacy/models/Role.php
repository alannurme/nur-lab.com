<?php
require_once dirname(__DIR__) . '/bootstrap.php';

class Role {
    private $conn;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function getAllRoles() {
        $stmt = $this->conn->query("SELECT * FROM roles ORDER BY id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRoleById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM roles WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public static function availablePermissions() {
        return [
            'Dashboard', 'Users', 'Administration', 'Roles', 'Permissions',
            'Services', 'Tools', 'Orders', 'Payments', 'Blogs', 'Pages',
            'Agreements', 'Team', 'Testimonials', 'File Manager', 'Settings',
        ];
    }

    public function createRole($name, $permissions = '', $description = '') {
        $stmt = $this->conn->prepare("INSERT INTO roles (name, permissions, description) VALUES (?, ?, ?)");
        return $stmt->execute([$name, $permissions, $description]);
    }

    public function updateRole($id, $name, $permissions = '', $description = null) {
        if ($description === null) {
            $stmt = $this->conn->prepare("UPDATE roles SET name = ?, permissions = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            return $stmt->execute([$name, $permissions, $id]);
        }
        $stmt = $this->conn->prepare("UPDATE roles SET name = ?, permissions = ?, description = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        return $stmt->execute([$name, $permissions, $description, $id]);
    }

    public function deleteRole($id) {
        $stmt = $this->conn->prepare("DELETE FROM roles WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
