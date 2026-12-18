<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

require_once dirname(__DIR__) . '/models/Category.php';
$categoryModel = new Category();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $type = $_POST['type'] ?? 'service';
    
    if ($action === 'save') {
        $data = [
            'name' => $_POST['name'],
            'icon' => $_POST['icon'],
            'display_order' => (int)$_POST['display_order'],
            'is_active' => (int)$_POST['is_active']
        ];
        
        if (!empty($_POST['id'])) {
            $result = $categoryModel->updateCategory($type, $_POST['id'], $data);
        } else {
            $result = $categoryModel->createCategory($type, $data);
        }
        
        echo json_encode(['success' => $result]);
        exit;
    }
    
    if ($action === 'delete') {
        $result = $categoryModel->deleteCategory($type, $_POST['id']);
        echo json_encode(['success' => $result]);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
?>
