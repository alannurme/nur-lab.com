<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once dirname(__DIR__) . '/bootstrap.php';
require_once dirname(__DIR__) . '/models/User.php';

// Check if impersonation session exists
if (!isset($_SESSION['admin_impersonator_id'])) {
    // If not impersonating, just redirect to admin dashboard if possible, or login
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
        header("Location: ../pages/users.php");
    } else {
        header("Location: ../login.php");
    }
    exit;
}

$admin_id = $_SESSION['admin_impersonator_id'];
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
    header("Location: ../pages/users.php");
    exit;
} else {
    // Safety fallback
    session_destroy();
    header("Location: ../login.php");
    exit;
}
?>
