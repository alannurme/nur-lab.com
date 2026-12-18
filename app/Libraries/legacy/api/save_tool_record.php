<?php
header('Content-Type: application/json');
require_once dirname(__DIR__) . '/bootstrap.php';
require_once dirname(__DIR__) . '/models/ToolRecord.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tool_id = $_POST['tool_id'] ?? null;
    $title = $_POST['title'] ?? 'Untitled Record';
    $data = $_POST['data'] ?? null;

    if (!$tool_id || !$data) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }

    $recordModel = new ToolRecord();
    $decodedData = json_decode($data, true);
    
    if ($recordModel->saveRecord($tool_id, $title, $decodedData)) {
        echo json_encode(['success' => true, 'message' => 'Record saved successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to save record']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
