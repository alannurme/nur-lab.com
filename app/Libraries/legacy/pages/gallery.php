<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

$page_title = "Image Gallery";
$current_page = "gallery.php";

// Placeholder data
$images = [
    ['id' => 1, 'title' => 'Main Banner', 'category' => 'Home', 'size' => '2.4 MB'],
    ['id' => 2, 'title' => 'Team Photo', 'category' => 'About', 'size' => '1.8 MB']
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
            <button class="btn btn-primary"><i class="fas fa-upload"></i> Upload Image</button>
        </div>
        
        <div class="admin-card">
            <div class="data-table">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Thumbnail</th>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Size</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($images as $img): ?>
                        <tr>
                            <td>#<?php echo $img['id']; ?></td>
                            <td><div style="width: 50px; height: 50px; background: var(--bg-card-hover); border-radius: 10px;"></div></td>
                            <td style="font-weight: 600;"><?php echo htmlspecialchars($img['title']); ?></td>
                            <td><?php echo $img['category']; ?></td>
                            <td><?php echo $img['size']; ?></td>
                            <td>
                                <div style="display: flex; gap: 0.5rem;">
                                    <button class="btn btn-primary" title="View"><i class="fas fa-eye"></i></button>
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
