<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

$page_title = "Counterup Settings";
$current_page = "counterup.php";

// Placeholder data
$counters = [
    ['id' => 1, 'title' => 'Project Done', 'value' => '500+'],
    ['id' => 2, 'title' => 'Happy Clients', 'value' => '200+']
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
            <button class="btn btn-primary"><i class="fas fa-plus"></i> Add Counter</button>
        </div>
        
        <div class="admin-card">
            <div class="data-table">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Counter Title</th>
                            <th>Value</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($counters as $c): ?>
                        <tr>
                            <td>#<?php echo $c['id']; ?></td>
                            <td style="font-weight: 600;"><?php echo htmlspecialchars($c['title']); ?></td>
                            <td style="color: var(--primary); font-weight: 700;"><?php echo $c['value']; ?></td>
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
