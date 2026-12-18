<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = new Database();
    $conn = $db->getConnection();
    
    $success = true;
    foreach ($_POST as $key => $value) {
        if ($key === 'gateway_type') continue;
        
        // Use UPSERT (INSERT OR REPLACE) to update or create the setting
        $stmt = $conn->prepare("INSERT OR REPLACE INTO settings (setting_key, setting_value, updated_at) VALUES (?, ?, CURRENT_TIMESTAMP)");
        if (!$stmt->execute([$key, $value])) {
            $success = false;
        }
    }
    
    echo json_encode(['success' => $success]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
?>
