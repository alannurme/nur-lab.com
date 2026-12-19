<?php
require_once dirname(__DIR__) . '/bootstrap.php';
require_once dirname(__DIR__) . '/models/User.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Ensure currently logged in as admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : (isset($_GET['id']) ? (int) $_GET['id'] : 0);

if ($id > 0 && $id !== (int) $_SESSION['user_id']) {
    $userModel = new User();
    $user = $userModel->getUserById($id);

    if ($user) {
        // Store admin session to switch back later
        $_SESSION['admin_impersonator_id'] = $_SESSION['user_id'];

        // Overwrite session with target user
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];

        // Redirect to user dashboard
        header('Location: ' . SITE_URL . '/user/dashboard');
        exit;
    }
}

// Fallback
header('Location: ' . SITE_URL . '/admin/pages/users.php?error=user_not_found');
exit;
?>
