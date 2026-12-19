<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

$page_title = "Price Plans";
$current_page = "pricing.php";

// Placeholder data
$plans = [
    ['id' => 1, 'name' => 'Starter', 'price' => '29', 'billing' => 'Monthly'],
    ['id' => 2, 'name' => 'Professional', 'price' => '99', 'billing' => 'Monthly']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
<meta name="csrf-token" content="<?php echo htmlspecialchars((string) (function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>">
<script src="<?php echo defined('SITE_URL') ? SITE_URL : ''; ?>/assets/js/csrf.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Admin Panel</title>
    
    <?php if ($favicon = getSetting('site_favicon')): ?>
    <link rel="icon" type="image/x-icon" href="<?php echo SITE_URL . '/' . $favicon; ?>">
    <?php endif; ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/admin-style.css">
</head>
<body>
    <?php include dirname(__DIR__) . '/includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <h1 style="font-size: 2rem;"><?php echo $page_title; ?></h1>
            <button class="btn btn-primary"><i class="fas fa-plus"></i> New Price Plan</button>
        </div>
        
        <div class="admin-card">
            <div class="data-table">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Plan Name</th>
                            <th>Price</th>
                            <th>Billing</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($plans as $plan): ?>
                        <tr>
                            <td>#<?php echo $plan['id']; ?></td>
                            <td style="font-weight: 600;"><?php echo htmlspecialchars($plan['name']); ?></td>
                            <td style="color: var(--primary); font-weight: 700;">$<?php echo $plan['price']; ?></td>
                            <td><?php echo $plan['billing']; ?></td>
                            <td>
                                <div style="display: flex; gap: 0.5rem;">
                                    <button class="btn btn-primary" title="Edit"><i class="fas fa-edit"></i></button>
                                    <button class="btn btn-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
