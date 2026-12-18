<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();
require_once dirname(__DIR__) . '/models/Message.php';

$messageModel = new Message();

// Handle mark as read
if (isset($_GET['read']) && is_numeric($_GET['read'])) {
    $messageModel->markAsRead($_GET['read']);
    redirect(ADMIN_URL . '/pages/messages.php');
}

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $messageModel->deleteMessage($_GET['delete']);
    redirect(ADMIN_URL . '/pages/messages.php');
}

$messages = $messageModel->getAllMessages();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/admin-style.css">
</head>
<body>
    <!-- Sidebar -->
    <?php include dirname(__DIR__) . '/includes/sidebar.php'; ?>
    
    <div class="main-content">
        <h1 style="font-size: 2rem; margin-bottom: 2rem;">Messages</h1>
        
        <div class="admin-card">
            <?php if (count($messages) > 0): ?>
            <div class="data-table">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Subject</th>
                            <th>Message</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($messages as $msg): ?>
                        <tr style="<?php echo !$msg['is_read'] ? 'background: rgba(var(--primary-rgb), 0.05);' : ''; ?>">
                            <td><?php echo htmlspecialchars($msg['name']); ?></td>
                            <td><?php echo htmlspecialchars($msg['email']); ?></td>
                            <td><?php echo htmlspecialchars($msg['phone'] ?: 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($msg['subject'] ?: 'No subject'); ?></td>
                            <td style="max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                <?php echo htmlspecialchars($msg['message']); ?>
                            </td>
                            <td><?php echo date('M d, Y H:i', strtotime($msg['created_at'])); ?></td>
                            <td>
                                <?php if ($msg['is_read']): ?>
                                <span style="color: var(--text-muted);">Read</span>
                                <?php else: ?>
                                <span style="color: var(--danger); font-weight: 600;">New</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display: flex; gap: 0.5rem;">
                                    <?php if (!$msg['is_read']): ?>
                                    <a href="?read=<?php echo $msg['id']; ?>" class="btn btn-primary" style="padding: 0.5rem 0.75rem; font-size: 0.875rem;">
                                        <i class="fas fa-check"></i>
                                    </a>
                                    <?php endif; ?>
                                    <a href="?delete=<?php echo $msg['id']; ?>" class="btn btn-danger" style="padding: 0.5rem 0.75rem; font-size: 0.875rem;" onclick="return confirm('Delete this message?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <p style="color: var(--text-muted); text-align: center; padding: 3rem;">No messages yet</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
