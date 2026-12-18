<?php
require_once dirname(__DIR__) . '/bootstrap.php';
if (defined('APPPATH') && is_file(APPPATH . 'Helpers/order_workspace_helper.php')) {
    require_once APPPATH . 'Helpers/order_workspace_helper.php';
}

class Order {
    private $conn;
    private $table = 'service_orders';

    public function __construct() {
        $db = new Database();
        $this->conn = $db->getConnection();
    }

    public function createOrder($data) {
        if (function_exists('order_workspace_ensure_schema')) {
            order_workspace_ensure_schema();
        }
        $stmt = $this->conn->prepare("
            INSERT INTO {$this->table} 
            (user_id, service_id, service_name, project_title, project_deadline, package_name, package_price, customer_name, customer_email, customer_phone, customer_address, order_details, reference_links, payment_method, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        if ($stmt->execute([
            $data['user_id'] ?? null,
            $data['service_id'],
            $data['service_name'],
            $data['project_title'] ?? null,
            ! empty($data['project_deadline']) ? $data['project_deadline'] : null,
            $data['package_name'] ?? null,
            $data['package_price'] ?? 0,
            $data['customer_name'],
            $data['customer_email'],
            $data['customer_phone'],
            $data['customer_address'] ?? null,
            $data['order_details'] ?? null,
            $data['reference_links'] ?? null,
            $data['payment_method'] ?? null,
            $data['status'] ?? 'pending'
        ])) {
            $orderId = $this->conn->lastInsertId();
            if (function_exists('order_workspace_ensure_order_invoice')) {
                try {
                    $stmtOrder = $this->conn->prepare("SELECT * FROM {$this->table} WHERE id = ?");
                    $stmtOrder->execute([$orderId]);
                    $orderRow = $stmtOrder->fetch(PDO::FETCH_ASSOC);
                    if ($orderRow) {
                        order_workspace_ensure_order_invoice($orderRow);
                    }
                } catch (\Throwable $e) {
                    // Invoice generation must not block order placement.
                }
            }
            return $orderId;
        }
        return false;
    }

    public function getAllOrders($limit = null) {
        $query = "SELECT * FROM {$this->table} ORDER BY created_at DESC";
        if ($limit) {
            $query .= " LIMIT " . (int)$limit;
        }
        $stmt = $this->conn->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getOrderById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getOrdersByStatus($status) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE status = ? ORDER BY created_at DESC");
        $stmt->execute([$status]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateOrderStatus($id, $status) {
        $stmt = $this->conn->prepare("UPDATE {$this->table} SET order_status = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        return $stmt->execute([$status, $status, $id]);
    }

    public function updatePaymentStatus($id, $status, $transaction_id = null) {
        $stmt = $this->conn->prepare("UPDATE {$this->table} SET payment_status = ?, transaction_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        return $stmt->execute([$status, $transaction_id, $id]);
    }

    public function deleteOrder($id) {
        $stmt = $this->conn->prepare("DELETE FROM {$this->table} WHERE id = ?");
        return $stmt->execute([$id]);
    }

    public function getOrderStats() {
        $stats = [];
        
        // Total orders
        $stmt = $this->conn->query("SELECT COUNT(*) as total FROM {$this->table}");
        $stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // Pending orders
        $stmt = $this->conn->query("SELECT COUNT(*) as pending FROM {$this->table} WHERE status = 'pending'");
        $stats['pending'] = $stmt->fetch(PDO::FETCH_ASSOC)['pending'];
        
        // Completed orders
        $stmt = $this->conn->query("SELECT COUNT(*) as completed FROM {$this->table} WHERE status = 'completed'");
        $stats['completed'] = $stmt->fetch(PDO::FETCH_ASSOC)['completed'];
        
        // Total revenue from completed orders
        $stmt = $this->conn->query("SELECT SUM(package_price) as revenue FROM {$this->table} WHERE status = 'completed'");
        $stats['revenue'] = $stmt->fetch(PDO::FETCH_ASSOC)['revenue'] ?? 0;
        
        return $stats;
    }

    public function searchOrders($keyword) {
        $stmt = $this->conn->prepare("
            SELECT * FROM {$this->table} 
            WHERE customer_name LIKE ? 
            OR customer_email LIKE ? 
            OR customer_phone LIKE ? 
            OR service_name LIKE ?
            ORDER BY created_at DESC
        ");
        $search = "%{$keyword}%";
        $stmt->execute([$search, $search, $search, $search]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getOrdersByEmail($email) {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE customer_email = ? ORDER BY created_at DESC");
        $stmt->execute([$email]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
