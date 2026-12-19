<?php
header('Content-Type: application/json');
require_once dirname(__DIR__) . '/bootstrap.php';
require_once dirname(__DIR__) . '/models/ToolRecord.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tool_id = isset($_POST['tool_id']) ? (int) $_POST['tool_id'] : 0;
    $title = trim((string) ($_POST['title'] ?? 'Untitled Record'));
    $data = $_POST['data'] ?? null;

    if ($tool_id <= 0 || !is_string($data) || $data === '') {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }

    // Basic abuse / size limits
    if (strlen($data) > 65536) {
        echo json_encode(['success' => false, 'message' => 'Record data is too large']);
        exit;
    }
    if ($title === '') {
        $title = 'Untitled Record';
    }
    if (mb_strlen($title) > 200) {
        $title = mb_substr($title, 0, 200);
    }

    $decodedData = json_decode($data, true);
    if (!is_array($decodedData)) {
        echo json_encode(['success' => false, 'message' => 'Invalid record data']);
        exit;
    }

    // Ensure the referenced tool actually exists
    try {
        $db = new Database();
        $conn = $db->getConnection();
        $stmt = $conn->prepare('SELECT id FROM tools WHERE id = ? LIMIT 1');
        $stmt->execute([$tool_id]);
        if (!$stmt->fetchColumn()) {
            echo json_encode(['success' => false, 'message' => 'Invalid tool']);
            exit;
        }
    } catch (Throwable $e) {
        error_log('save_tool_record tool check failed: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to save record']);
        exit;
    }

    $recordModel = new ToolRecord();

    if ($recordModel->saveRecord($tool_id, $title, $decodedData)) {
        echo json_encode(['success' => true, 'message' => 'Record saved successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to save record']);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>
