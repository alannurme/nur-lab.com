<?php
require_once dirname(__DIR__) . '/bootstrap.php';

class Message {
    private $conn;
    private $table = 'messages';

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function getAllMessages() {
        $stmt = $this->conn->query("SELECT * FROM {$this->table} ORDER BY created_at DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMessageById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function createMessage($data) {
        $stmt = $this->conn->prepare("INSERT INTO {$this->table} (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([
            $data['name'],
            $data['email'],
            $data['phone'] ?? '',
            $data['subject'] ?? '',
            $data['message']
        ]);
    }

    public function markAsRead($id) {
        $stmt = $this->conn->prepare("UPDATE {$this->table} SET is_read = 1 WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function deleteMessage($id) {
        $stmt = $this->conn->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getUnreadCount() {
        $stmt = $this->conn->query("SELECT COUNT(*) FROM {$this->table} WHERE is_read = 0");
        return $stmt->fetchColumn();
    }
}
?>
