<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

$page_title = "Advertisements";
$current_page = "advertisements.php";

// Placeholder data
$ads = [
    ['id' => 1, 'name' => 'Sidebar Banner', 'position' => 'Sidebar', 'type' => 'Image'],
    ['id' => 2, 'name' => 'Footer Ad', 'position' => 'Footer', 'type' => 'Google Ad']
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
            <button class="btn btn-primary"><i class="fas fa-plus"></i> Add New Ad</button>
        </div>
        
        <div class="admin-card">
            <div class="data-table">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Ad Name</th>
                            <th>Position</th>
                            <th>Type</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ads as $ad): ?>
                        <tr>
                            <td>#<?php echo $ad['id']; ?></td>
                            <td style="font-weight: 600;"><?php echo htmlspecialchars($ad['name']); ?></td>
                            <td><?php echo $ad['position']; ?></td>
                            <td><?php echo $ad['type']; ?></td>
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
