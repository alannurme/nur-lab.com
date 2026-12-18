<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

$page_title = "Case Studies";
$current_page = "case_studies.php";

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$edit_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Placeholder data
$projects = [
    ['id' => 1, 'title' => 'E-commerce Platform', 'category' => 'Web Development', 'client' => 'Tech Corp', 'status' => 'Completed'],
    ['id' => 2, 'title' => 'Marketing Campaign', 'category' => 'Digital Marketing', 'client' => 'Brand X', 'status' => 'In Progress']
];

$edit_project = null;
if ($action === 'edit' && $edit_id > 0) {
    foreach ($projects as $p) {
        if ($p['id'] == $edit_id) {
            $edit_project = $p;
            break;
        }
    }
}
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
            <h1 style="font-size: 2rem;"><?php echo ($action === 'add' ? 'Add New Case Study' : ($action === 'edit' ? 'Edit Case Study' : $page_title)); ?></h1>
            <?php if ($action !== 'list'): ?>
                <a href="case_studies.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back to List</a>
            <?php else: ?>
                <a href="?action=add" class="btn btn-primary"><i class="fas fa-plus"></i> Add New Case Study</a>
            <?php endif; ?>
        </div>
        
        <?php if ($action === 'add' || $action === 'edit'): ?>
            <div class="admin-card">
                <form action="#" method="POST" style="max-width: 800px;">
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Project Title</label>
                        <input type="text" class="form-control" value="<?php echo $edit_project ? htmlspecialchars($edit_project['title']) : ''; ?>" placeholder="Enter project title" required>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                        <div class="form-group" style="margin-bottom: 1.5rem;">
                            <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Category</label>
                            <select class="form-control" required>
                                <option value="Web Development" <?php echo ($edit_project && $edit_project['category'] === 'Web Development') ? 'selected' : ''; ?>>Web Development</option>
                                <option value="Digital Marketing" <?php echo ($edit_project && $edit_project['category'] === 'Digital Marketing') ? 'selected' : ''; ?>>Digital Marketing</option>
                                <option value="Mobile Apps" <?php echo ($edit_project && $edit_project['category'] === 'Mobile Apps') ? 'selected' : ''; ?>>Mobile Apps</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom: 1.5rem;">
                            <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Client</label>
                            <input type="text" class="form-control" value="<?php echo $edit_project ? htmlspecialchars($edit_project['client']) : ''; ?>" placeholder="Enter client name" required>
                        </div>
                    </div>
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Project Status</label>
                        <select class="form-control" required>
                            <option value="Completed" <?php echo ($edit_project && $edit_project['status'] === 'Completed') ? 'selected' : ''; ?>>Completed</option>
                            <option value="In Progress" <?php echo ($edit_project && $edit_project['status'] === 'In Progress') ? 'selected' : ''; ?>>In Progress</option>
                            <option value="On Hold" <?php echo ($edit_project && $edit_project['status'] === 'On Hold') ? 'selected' : ''; ?>>On Hold</option>
                        </select>
                    </div>
                    <div class="form-group" style="margin-bottom: 1.5rem;">
                        <label style="display: block; margin-bottom: 0.5rem; font-weight: 500;">Project Details</label>
                        <textarea class="form-control" style="height: 200px;" placeholder="Enter detailed case study information..."></textarea>
                    </div>
                    <div style="margin-top: 2rem;">
                        <button type="submit" class="btn btn-primary" style="padding: 0.75rem 2rem;">
                            <i class="fas fa-save"></i> <?php echo $action === 'add' ? 'Create Case Study' : 'Update Case Study'; ?>
                        </button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="admin-card">
                <div class="data-table">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Client</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($projects as $project): ?>
                            <tr>
                                <td>#<?php echo $project['id']; ?></td>
                                <td style="font-weight: 600;"><?php echo htmlspecialchars($project['title']); ?></td>
                                <td><?php echo htmlspecialchars($project['category']); ?></td>
                                <td><?php echo htmlspecialchars($project['client']); ?></td>
                                <td>
                                    <span class="status-badge" style="background: <?php echo $project['status'] == 'Completed' ? 'rgba(var(--success-rgb), 0.1)' : 'rgba(var(--warning-rgb), 0.1)'; ?>; color: <?php echo $project['status'] == 'Completed' ? 'var(--success)' : 'var(--warning)'; ?>; padding: 0.25rem 0.6rem; border-radius: 10px; font-size: 0.8rem;">
                                        <?php echo $project['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 0.5rem;">
                                        <a href="?action=edit&id=<?php echo $project['id']; ?>" class="btn btn-primary" title="Edit" style="text-decoration: none; display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px;">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button class="btn btn-danger" title="Delete" style="width: 32px; height: 32px; padding: 0;"><i class="fas fa-trash"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
