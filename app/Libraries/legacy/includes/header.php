<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars((string) (function_exists('csrf_hash') ? csrf_hash() : ''), ENT_QUOTES, 'UTF-8'); ?>">
    <title><?php echo $page_title ?? 'Admin Panel'; ?></title>
    
    <?php 
    // Include config for settings
    require_once dirname(__DIR__) . '/bootstrap.php';
    ?>
    
    <?php if ($favicon = getSetting('site_favicon')): ?>
    <link rel="icon" type="image/x-icon" href="<?php echo SITE_URL . '/' . $favicon; ?>">
    <?php endif; ?>
    
    <script>
    (function() {
        try {
            var t = localStorage.getItem('nur_admin_theme');
            document.documentElement.setAttribute('data-theme', t === 'light' ? 'light' : 'dark');
        } catch (e) {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
    })();
    </script>
    <style>
        html,body{margin:0;background:#060a14;color:#e2e8f0}
        html[data-theme="light"],html[data-theme="light"] body{background:#f4f6fb;color:#0f172a}
    </style>
    <?php $adminCssV = @filemtime(LEGACY_PUBLIC . 'admin/css/admin-style.css') ?: '1'; ?>
    <link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/admin-style.css?v=<?php echo $adminCssV; ?>">
    <?php $toastCssV = @filemtime(LEGACY_PUBLIC . 'assets/css/toast.css') ?: '1'; ?>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/toast.css?v=<?php echo $toastCssV; ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="<?php echo SITE_URL; ?>/assets/js/csrf.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .admin-header {
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .admin-header h1 { font-size: 2rem; margin-bottom: 0.5rem; }
        .admin-header p { color: var(--text-muted); }
    </style>
</head>
<body>
    <!-- From Uiverse.io by amir_6539 --> 
    <div class="stars-container">
      <div id="stars"></div>
      <div id="stars2"></div>
      <div id="stars3"></div>
    </div>
    
    <!-- Sidebar -->
    <?php include __DIR__ . '/sidebar.php'; ?>
    
    <!-- Main Content -->
    <!-- Content wrapper removed to prevent double wrapping. Pages must include .main-content div. -->
