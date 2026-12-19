<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

require_once dirname(__DIR__) . '/models/Page.php';
$pageModel = new Page();

$page_title = "Manage Dynamic Pages";
$current_page = "pages.php";

// Handle Deletion
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($pageModel->deletePage($id)) {
        header("Location: pages.php?success=Page deleted successfully");
        exit();
    }
}

$pages = $pageModel->getAllPages();

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    
    <!-- Top Nav Action Header -->
    <div class="v7-admin-header reveal" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; gap: 1.5rem; flex-wrap: wrap;">
        <div>
            <p style="font-size: 0.72rem; color: var(--primary); font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin: 0 0 4px 0;">Manager // Custom Content</p>
            <h1 style="font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px;">Dynamic Pages</h1>
            <p style="color: var(--text-muted); margin: 4px 0 0 0; font-size: 0.85rem;">Build and refine custom pages, landing zones, privacy policy routes, and standalone indexes.</p>
        </div>
        <div>
            <a href="page_editor.php" class="btn btn-primary corona-btn-primary" style="font-weight: 600; font-size: 0.88rem; border-radius: 10px; padding: 10px 20px; display: inline-flex; align-items: center; gap: 8px; text-decoration: none;">
                <i class="fas fa-plus-circle"></i> Add New Page
            </a>
        </div>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div style="padding: 12px 15px; border-radius: 10px; background: rgba(var(--success-rgb), 0.15); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.2); display: flex; align-items: center; gap: 8px; font-weight: 600; margin-bottom: 2rem; font-size: 0.88rem;" class="reveal">
            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($_GET['success']); ?>
        </div>
    <?php endif; ?>
    
    <div class="corona-card reveal" style="padding: 0;">
        <div class="table-responsive">
            <table class="table" style="width: 100% !important; margin: 0; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th style="font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid var(--border-color); background: var(--bg-darker); padding: 12px 15px; text-align: left;">Page Details</th>
                        <th style="font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid var(--border-color); background: var(--bg-darker); padding: 12px 15px; text-align: left;">Routing Route</th>
                        <th style="font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid var(--border-color); background: var(--bg-darker); padding: 12px 15px; text-align: left;">Publish Status</th>
                        <th style="font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid var(--border-color); background: var(--bg-darker); padding: 12px 15px; text-align: left;">Last Modified</th>
                        <th style="font-size: 0.72rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid var(--border-color); background: var(--bg-darker); padding: 12px 15px; text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pages as $p): ?>
                    <tr class="align-middle" style="border-bottom: 1px solid var(--border-color); transition: background 0.25s;">
                        <td style="padding: 12px 15px; vertical-align: middle;">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <div style="width: 36px; height: 36px; border-radius: 10px; background: rgba(var(--primary-rgb), 0.1); display: flex; align-items: center; justify-content: center; color: var(--primary); border: 1px solid rgba(var(--primary-rgb), 0.15);">
                                    <i class="fas fa-file-invoice" style="font-size: 0.9rem;"></i>
                                </div>
                                <div style="display: flex; flex-direction: column; gap: 2px;">
                                    <span style="color: #fff; font-weight: 700; font-size: 0.9rem;"><?php echo htmlspecialchars($p['title']); ?></span>
                                    <span style="font-size: 0.65rem; color: var(--text-muted); font-weight: 700; letter-spacing: 1px;">#DEP-<?php echo $p['id']; ?></span>
                                </div>
                            </div>
                        </td>
                        <td style="padding: 12px 15px; vertical-align: middle;">
                            <code style="background: var(--bg-input); border: 1px solid var(--border-color); padding: 4px 8px; border-radius: 10px; font-family: monospace; font-size: 0.78rem; color: #fff;">/<?php echo htmlspecialchars($p['slug']); ?></code>
                        </td>
                        <td style="padding: 12px 15px; vertical-align: middle;">
                            <?php if ($p['status'] === 'Published'): ?>
                                <span class="status-badge status-completed"><i class="fas fa-check-circle" style="font-size: 0.72rem;"></i> Active</span>
                            <?php else: ?>
                                <span class="status-badge status-draft"><i class="fas fa-pause-circle" style="font-size: 0.72rem;"></i> Draft</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding: 12px 15px; vertical-align: middle;">
                            <span style="color: var(--text-muted); font-size: 0.82rem; font-weight: 500; display: inline-flex; align-items: center; gap: 6px;"><i class="fas fa-calendar-alt" style="font-size: 0.75rem;"></i> <?php echo date('M d, Y', strtotime($p['updated_at'])); ?></span>
                        </td>
                        <td style="padding: 12px 15px; vertical-align: middle; text-align: right;">
                            <div style="display: flex; gap: 4px; justify-content: flex-end;">
                                <a href="page_editor.php?id=<?php echo $p['id']; ?>" class="btn-mini edit" title="Edit Page" style="text-decoration: none;">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="?delete=<?php echo $p['id']; ?>" 
                                   class="btn-mini delete" 
                                   title="Delete Page"
                                   onclick="return confirm('Wipe selected page?')"
                                   style="text-decoration: none;">
                                    <i class="fas fa-trash-alt"></i>
                                </a>
                                <a href="<?php echo FRONTEND_URL . '/pages/dynamic.php?slug=' . $p['slug']; ?>" target="_blank" class="btn-mini edit" title="View Page" style="text-decoration: none;">
                                    <i class="fas fa-external-link-alt"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($pages)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 4rem 1rem; color: var(--text-muted);">
                            <div style="width: 60px; height: 60px; border-radius: 50%; background: var(--bg-input); display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; border: 1px dashed var(--border-color);">
                                <i class="fas fa-layer-group text-muted" style="opacity: 0.4; font-size: 1.25rem;"></i>
                            </div>
                            <h5 style="color: #fff; font-size: 0.95rem; margin-bottom: 5px; font-weight: 700;">No pages registered</h5>
                            <p style="color: var(--text-muted); font-size: 0.82rem; max-width: 320px; margin: 0 auto;">Click "Add New Page" button at top right to register your first layout route.</p>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
.corona-card {
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    border-radius: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
}
.table tr:hover td {
    background: rgba(0,0,0,0.15) !important;
}
.status-badge {
    padding: 3px 8px;
    border-radius: 8px;
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
}
.status-completed { background: rgba(var(--success-rgb), 0.1); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.15); }
.status-draft { background: rgba(var(--text-muted-rgb), 0.1); color: var(--text-muted); border: 1px solid rgba(var(--text-muted-rgb), 0.15); }

.btn-mini {
    width: 28px;
    height: 28px;
    border-radius: 10px;
    background: var(--bg-input);
    border: 1px solid var(--border-color);
    color: var(--text-muted);
    transition: all 0.25s;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 0.78rem;
}
.btn-mini:hover {
    color: #ffffff;
    transform: translateY(-2px);
}
.btn-mini.edit:hover {
    background: var(--primary);
    border-color: var(--primary);
}
.btn-mini.delete:hover {
    background: var(--danger);
    border-color: var(--danger);
}
.corona-btn-primary {
    background: var(--primary) !important;
    border: 1px solid var(--primary) !important;
    color: #fff !important;
}
.corona-btn-primary:hover {
    background: var(--primary-dark) !important;
    border-color: var(--primary-dark) !important;
}
</style>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
