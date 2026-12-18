<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

require_once dirname(__DIR__) . '/models/Payment.php';
$paymentModel = new Payment();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save') {
        $id = $_POST['id'] ?? '';
        $data = [
            'name' => $_POST['name'],
            'account_no' => $_POST['account_no'],
            'type' => $_POST['type'],
            'status' => $_POST['status'] ?? 'active',
            'display_order' => (int)($_POST['display_order'] ?? 0)
        ];
        
        if ($id) {
            $result = $paymentModel->updateManualGateway($id, $data);
        } else {
            $result = $paymentModel->createManualGateway($data);
        }
        echo json_encode(['success' => $result]);
        exit;
    }
    
    if ($action === 'delete') {
        $result = $paymentModel->deleteManualGateway($_POST['id']);
        echo json_encode(['success' => $result]);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
?>
