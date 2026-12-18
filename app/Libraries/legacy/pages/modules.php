<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

$page_title = "Module Management";
$current_page = "modules.php";

// Placeholder data
$modules = [
    ['name' => 'Courses', 'status' => 'Active'],
    ['name' => 'Appointments', 'status' => 'Active'],
    ['name' => 'Donations', 'status' => 'Inactive']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/admin-style.css">
</head>
<body>
    <?php include dirname(__DIR__) . '/includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1 style="font-size: 2rem; margin-bottom: 2rem;"><?php echo $page_title; ?></h1>
        
        <div class="admin-card">
            <div class="data-table">
                <table>
                    <thead>
                        <tr>
                            <th>Module Name</th>
                            <th>Current Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($modules as $m): ?>
                        <tr>
                            <td style="font-weight: 600;"><?php echo $m['name']; ?></td>
                            <td>
                                <span style="color: <?php echo $m['status'] == 'Active' ? 'var(--success)' : 'var(--text-muted)'; ?>;">
                                    <?php echo $m['status']; ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-primary" style="padding: 0.4rem 0.8rem; font-size: 0.8rem;">
                                    <i class="fas fa-power-off"></i> Toggle
                                </button>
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
