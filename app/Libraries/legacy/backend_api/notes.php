<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

header('Content-Type: application/json');

$db = new Database();
$conn = $db->getConnection();

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'list':
            $stmt = $conn->query("SELECT * FROM notes ORDER BY id DESC");
            $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'notes' => $notes]);
            break;

        case 'create':
            $title = $_POST['title'] ?? 'Untitled Note';
            $content = $_POST['content'] ?? '';
            $color = $_POST['color'] ?? '#3b82f6';

            $stmt = $conn->prepare("INSERT INTO notes (title, content, color) VALUES (?, ?, ?)");
            $stmt->execute([$title, $content, $color]);
            
            echo json_encode(['success' => true, 'note_id' => $conn->lastInsertId(), 'message' => 'Note created.']);
            break;

        case 'update':
            $id = intval($_POST['id'] ?? 0);
            $title = $_POST['title'] ?? 'Untitled Note';
            $content = $_POST['content'] ?? '';
            $color = $_POST['color'] ?? '#3b82f6';

            if (!$id) {
                throw new Exception("Invalid Note ID.");
            }

            $stmt = $conn->prepare("UPDATE notes SET title = ?, content = ?, color = ? WHERE id = ?");
            $stmt->execute([$title, $content, $color, $id]);

            echo json_encode(['success' => true, 'message' => 'Note updated successfully.']);
            break;

        case 'delete':
            $id = intval($_POST['id'] ?? $_GET['id'] ?? 0);
            if (!$id) {
                throw new Exception("Invalid Note ID.");
            }

            $stmt = $conn->prepare("DELETE FROM notes WHERE id = ?");
            $stmt->execute([$id]);

            echo json_encode(['success' => true, 'message' => 'Note deleted successfully.']);
            break;

        default:
            throw new Exception("Invalid action.");
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
