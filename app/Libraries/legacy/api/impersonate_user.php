<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once dirname(__DIR__) . '/bootstrap.php';
require_once dirname(__DIR__) . '/models/User.php';

// Ensure currently logged in as admin
// Note: We check session directly because requireLogin() redirects, and we want to see debug message if failed.
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Unauthorized access. Debug Info: UserID=" . ($_SESSION['user_id'] ?? 'NULL') . ", Role=" . ($_SESSION['role'] ?? 'NULL') . ". Session ID: " . session_id());
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id) {
    $userModel = new User();
    $user = $userModel->getUserById($id);
    
    if ($user) {
        // Store admin session to switch back later (optional future feature)
        $_SESSION['admin_impersonator_id'] = $_SESSION['user_id'];
        
        // Overwrite session with target user
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];
        
        // Redirect to user dashboard
        header("Location: ../../pages/dashboard.php");
        exit;
    }
}

// Fallback
header("Location: ../pages/users.php?error=user_not_found");
exit;
?>
