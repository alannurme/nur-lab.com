<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

$page_title = "Newsletter Subscribers";
$current_page = "newsletter.php";

// Placeholder data
$subscribers = [
    ['id' => 1, 'email' => 'user1@gmail.com', 'date' => '2024-03-14 09:15', 'status' => 'Subscribed'],
    ['id' => 2, 'email' => 'user2@yahoo.com', 'date' => '2024-03-13 14:20', 'status' => 'Subscribed']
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
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <h1 style="font-size: 2rem;"><?php echo $page_title; ?></h1>
            <button class="btn btn-primary"><i class="fas fa-envelope"></i> Send Campaign</button>
        </div>
        
        <div class="admin-card">
            <div class="data-table">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Email Address</th>
                            <th>Joined Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($subscribers as $sub): ?>
                        <tr>
                            <td>#<?php echo $sub['id']; ?></td>
                            <td style="font-weight: 600;"><?php echo htmlspecialchars($sub['email']); ?></td>
                            <td><?php echo $sub['date']; ?></td>
                            <td><span style="color: var(--success);"><?php echo $sub['status']; ?></span></td>
                            <td>
                                <button class="btn btn-danger" title="Unsubscribe"><i class="fas fa-user-minus"></i></button>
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
