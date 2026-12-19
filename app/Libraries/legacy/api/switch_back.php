<?php
require_once dirname(__DIR__) . '/bootstrap.php';
require_once dirname(__DIR__) . '/models/User.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

// Check if impersonation session exists
if (!isset($_SESSION['admin_impersonator_id'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        header('Location: ' . SITE_URL . '/admin/pages/users.php');
    } else {
        header('Location: ' . SITE_URL . '/admin/login.php');
    }
    exit;
}

$admin_id = (int) $_SESSION['admin_impersonator_id'];
$userModel = new User();
$admin = $userModel->getUserById($admin_id);

if ($admin && $admin['role'] === 'admin') {
    // Restore Admin Session
    $_SESSION['user_id'] = $admin['id'];
    $_SESSION['username'] = $admin['username'];
    $_SESSION['full_name'] = $admin['full_name'];
    $_SESSION['role'] = $admin['role'];

    // Clear impersonation flag
    unset($_SESSION['admin_impersonator_id']);

    // Redirect back to user list
    header('Location: ' . SITE_URL . '/admin/pages/users.php');
    exit;
} else {
    // Safety fallback
    session_destroy();
    header('Location: ' . SITE_URL . '/admin/login.php');
    exit;
}
?>
