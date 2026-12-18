<?php
require_once dirname(__DIR__) . '/bootstrap.php';

class Payment {
    private $conn;
    private $table = 'manual_gateways';

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function getAllManualGateways() {
        $query = "SELECT * FROM " . $this->table . " ORDER BY display_order ASC, name ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function createManualGateway($data) {
        $query = "INSERT INTO " . $this->table . " (name, account_no, type, status, display_order) VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            $data['name'],
            $data['account_no'],
            $data['type'],
            $data['status'] ?? 'active',
            $data['display_order'] ?? 0
        ]);
    }

    public function updateManualGateway($id, $data) {
        $query = "UPDATE " . $this->table . " SET name = ?, account_no = ?, type = ?, status = ?, display_order = ? WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            $data['name'],
            $data['account_no'],
            $data['type'],
            $data['status'],
            $data['display_order'],
            $id
        ]);
    }

    public function deleteManualGateway($id) {
        $query = "DELETE FROM " . $this->table . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$id]);
    }
}
?>
