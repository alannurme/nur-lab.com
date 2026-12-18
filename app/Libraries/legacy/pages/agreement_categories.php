<?php
require_once dirname(__DIR__) . '/bootstrap.php';
require_once dirname(__DIR__) . '/models/AgreementCategory.php';

$pageTitle = 'Agreement Categories';
$activePage = 'agreement_categories';

// Initialize models
$category = new AgreementCategory();

// Create table if not exists
$category->createTable();

// Handle form submissions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $data = [
                    'name' => $_POST['name'] ?? '',
                    'description' => $_POST['description'] ?? '',
                    'content_template' => $_POST['content_template'] ?? '',
                    'is_default' => isset($_POST['is_default']) ? 1 : 0,
                    'sort_order' => $_POST['sort_order'] ?? 0,
                    'status' => $_POST['status'] ?? 'active'
                ];
                if (!empty($data['name'])) {
                    if ($category->create($data)) {
                        $message = 'Category created successfully!';
                        $messageType = 'success';
                    } else {
                        $message = 'Failed to create category.';
                        $messageType = 'error';
                    }
                }
                break;
                
            case 'update':
                $id = $_POST['id'] ?? 0;
                $data = [
                    'name' => $_POST['name'] ?? '',
                    'description' => $_POST['description'] ?? '',
                    'content_template' => $_POST['content_template'] ?? '',
                    'is_default' => isset($_POST['is_default']) ? 1 : 0,
                    'sort_order' => $_POST['sort_order'] ?? 0,
                    'status' => $_POST['status'] ?? 'active'
                ];
                if (!empty($id) && !empty($data['name'])) {
                    if ($category->update($id, $data)) {
                        $message = 'Category updated successfully!';
                        $messageType = 'success';
                    } else {
                        $message = 'Failed to update category.';
                        $messageType = 'error';
                    }
                }
                break;
                
            case 'delete':
                $id = $_POST['id'] ?? 0;
                if (!empty($id)) {
                    if ($category->delete($id)) {
                        $message = 'Category deleted successfully!';
                        $messageType = 'success';
                    } else {
                        $message = 'Failed to delete category.';
                        $messageType = 'error';
                    }
                }
                break;
        }
    }
}

// Get all categories
$categories = $category->getAll();

// Get single category for editing
$editCategory = null;
if (isset($_GET['edit']) && !empty($_GET['edit'])) {
    $editCategory = $category->getById($_GET['edit']);
}

include dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    <div class="v7-admin-header reveal" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; gap: 1.5rem; flex-wrap: wrap;">
        <div>
            <p style="font-size: 0.72rem; color: var(--primary); font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin: 0 0 4px 0;">Agreements // Taxonomy</p>
            <h1 style="font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px;">Agreement Categories</h1>
            <p style="color: var(--text-muted); margin: 4px 0 0 0; font-size: 0.85rem;">Manage and verify agreement taxonomy groups, default text templates, and sort priorities.</p>
        </div>
    </div>
    
    <?php if (!empty($message)): ?>
        <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'error' ?>" style="padding: 12px 15px; border-radius: 10px; margin-bottom: 2rem; font-size: 0.88rem; display: flex; align-items: center; gap: 8px; <?= $messageType === 'success' ? 'background: rgba(var(--success-rgb), 0.15); border: 1px solid rgba(var(--success-rgb), 0.2); color: var(--success);' : 'background: rgba(var(--danger-rgb), 0.15); border: 1px solid rgba(var(--danger-rgb), 0.2); color: var(--danger);' ?>">
            <i class="fas <?= $messageType === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>
    
    <div class="page-content" style="background: transparent; border: none; padding: 0; box-shadow: none;">
        <div class="row">
            <!-- Form Section -->
            <div class="col-md-4">
                <div class="card" style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.3);">
                    <div class="card-header" style="padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color);">
                        <h3 style="margin: 0; font-size: 1rem; font-weight: 700; color: #fff; text-transform: uppercase; letter-spacing: 0.5px;"><?= $editCategory ? 'Edit Category' : 'Add New Category' ?></h3>
                    </div>
                    <div class="card-body" style="padding: 1.5rem;">
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="<?= $editCategory ? 'update' : 'create' ?>">
                            <?php if ($editCategory): ?>
                                <input type="hidden" name="id" value="<?= $editCategory['id'] ?>">
                            <?php endif; ?>
                            
                            <div class="form-group" style="margin-bottom: 1.25rem;">
                                <label for="name" style="display: block; font-size: 0.68rem; font-weight: 700; color: var(--text-muted); margin-bottom: 6px; text-transform: uppercase; letter-spacing: 1px;">Category Name *</label>
                                <input type="text" id="name" name="name" class="form-control" 
                                       value="<?= $editCategory['name'] ?? '' ?>" required style="background: var(--bg-input) !important; border: 1px solid var(--border-color) !important; border-radius: 10px !important; padding: 8px 12px !important; color: var(--text-primary) !important; font-size: 0.88rem !important; width: 100%; height: 38px; outline: none;">
                            </div>
                            
                            <div class="form-group" style="margin-bottom: 1.25rem;">
                                <label for="description" style="display: block; font-size: 0.68rem; font-weight: 700; color: var(--text-muted); margin-bottom: 6px; text-transform: uppercase; letter-spacing: 1px;">Description</label>
                                <textarea id="description" name="description" class="form-control" rows="3" style="background: var(--bg-input) !important; border: 1px solid var(--border-color) !important; border-radius: 10px !important; padding: 8px 12px !important; color: var(--text-primary) !important; font-size: 0.88rem !important; width: 100%; min-height: 80px; resize: vertical; outline: none;"><?= $editCategory['description'] ?? '' ?></textarea>
                            </div>
                            
                            <div class="form-group" style="margin-bottom: 1.25rem;">
                                <label for="content_template" style="display: block; font-size: 0.68rem; font-weight: 700; color: var(--text-muted); margin-bottom: 6px; text-transform: uppercase; letter-spacing: 1px;">Template Content</label>
                                <textarea id="content_template" name="content_template" class="form-control" rows="6" 
                                          placeholder="Use placeholders like {{party_name}}, {{company_name}}, {{amount}}, {{date}}" style="background: var(--bg-input) !important; border: 1px solid var(--border-color) !important; border-radius: 10px !important; padding: 8px 12px !important; color: var(--text-primary) !important; font-size: 0.88rem !important; width: 100%; min-height: 120px; resize: vertical; outline: none;"><?= $editCategory['content_template'] ?? '' ?></textarea>
                                <small class="form-text text-muted" style="color: var(--text-muted) !important; font-size: 0.72rem; display: block; margin-top: 5px;">
                                    Available placeholders: {{party_name}}, {{party_email}}, {{company_name}}, {{amount}}, {{currency}}, {{effective_date}}, {{expiry_date}}
                                </small>
                            </div>
                            
                            <div class="form-row" style="display: flex; gap: 1rem; margin-bottom: 1.25rem;">
                                <div class="form-group" style="flex: 1; margin: 0;">
                                    <label for="sort_order" style="display: block; font-size: 0.68rem; font-weight: 700; color: var(--text-muted); margin-bottom: 6px; text-transform: uppercase; letter-spacing: 1px;">Sort Order</label>
                                    <input type="number" id="sort_order" name="sort_order" class="form-control" 
                                           value="<?= $editCategory['sort_order'] ?? 0 ?>" style="background: var(--bg-input) !important; border: 1px solid var(--border-color) !important; border-radius: 10px !important; padding: 8px 12px !important; color: var(--text-primary) !important; font-size: 0.88rem !important; width: 100%; height: 38px; outline: none;">
                                </div>
                                
                                <div class="form-group" style="flex: 1; margin: 0;">
                                    <label for="status" style="display: block; font-size: 0.68rem; font-weight: 700; color: var(--text-muted); margin-bottom: 6px; text-transform: uppercase; letter-spacing: 1px;">Status</label>
                                    <select id="status" name="status" class="form-control" style="background: var(--bg-input) !important; border: 1px solid var(--border-color) !important; border-radius: 10px !important; padding: 8px 12px !important; color: var(--text-primary) !important; font-size: 0.88rem !important; width: 100%; height: 38px; outline: none; border-color: var(--border-color);">
                                        <option value="active" <?= ($editCategory['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                                        <option value="inactive" <?= ($editCategory['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-group" style="margin-bottom: 1.5rem;">
                                <label class="checkbox-label" style="display: flex; align-items: center; gap: 10px; cursor: pointer; user-select: none;">
                                    <input type="checkbox" name="is_default" <?= ($editCategory['is_default'] ?? 0) == 1 ? 'checked' : '' ?> style="width: 16px; height: 16px;">
                                    <span style="color: #fff; font-size: 0.82rem;">Set as Default Template</span>
                                </label>
                            </div>
                            
                            <div class="form-actions" style="display: flex; gap: 10px;">
                                <button type="submit" class="btn btn-primary corona-btn-primary" style="font-size: 0.85rem; border-radius: 10px; padding: 10px 20px; font-weight: 600; cursor: pointer;">
                                    <?= $editCategory ? 'Update Category' : 'Create Category' ?>
                                </button>
                                <?php if ($editCategory): ?>
                                    <a href="agreement_categories.php" class="btn btn-secondary corona-btn-secondary" style="font-size: 0.85rem; border-radius: 10px; padding: 10px 20px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; justify-content: center;">Cancel</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- List Section -->
            <div class="col-md-8">
                <div class="card" style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.3);">
                    <div class="card-header" style="padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--border-color);">
                        <h3 style="margin: 0; font-size: 1rem; font-weight: 700; color: #fff; text-transform: uppercase; letter-spacing: 0.5px;">All Categories (<?= count($categories) ?>)</h3>
                    </div>
                    <div class="card-body" style="padding: 0;">
                        <?php if (empty($categories)): ?>
                            <div class="empty-state" style="text-align: center; padding: 4rem 2rem; color: var(--text-muted);">
                                <div class="empty-icon" style="font-size: 3rem; margin-bottom: 1rem;">📂</div>
                                <h4 style="color: #fff; margin: 0 0 10px 0;">No Categories Found</h4>
                                <p style="margin: 0; font-size: 0.9rem;">Create your first agreement category to get started.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover" style="width: 100%; border-collapse: collapse; color: #fff;">
                                    <thead>
                                        <tr>
                                            <th style="background: var(--bg-darker); border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 0.72rem; text-transform: uppercase; font-weight: 700; padding: 12px 15px; text-align: left; letter-spacing: 0.5px;">Name</th>
                                            <th style="background: var(--bg-darker); border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 0.72rem; text-transform: uppercase; font-weight: 700; padding: 12px 15px; text-align: left; letter-spacing: 0.5px;">Description</th>
                                            <th style="background: var(--bg-darker); border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 0.72rem; text-transform: uppercase; font-weight: 700; padding: 12px 15px; text-align: left; letter-spacing: 0.5px;">Status</th>
                                            <th style="background: var(--bg-darker); border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 0.72rem; text-transform: uppercase; font-weight: 700; padding: 12px 15px; text-align: left; letter-spacing: 0.5px;">Default</th>
                                            <th style="background: var(--bg-darker); border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-size: 0.72rem; text-transform: uppercase; font-weight: 700; padding: 12px 15px; text-align: right; letter-spacing: 0.5px;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($categories as $cat): ?>
                                            <tr style="border-bottom: 1px solid var(--border-color); transition: background 0.25s;">
                                                <td style="padding: 12px 15px; vertical-align: middle; color: #fff;">
                                                    <strong style="font-weight: 600;"><?= htmlspecialchars($cat['name']) ?></strong>
                                                </td>
                                                <td style="padding: 12px 15px; vertical-align: middle; color: var(--text-muted);">
                                                    <?= htmlspecialchars(substr($cat['description'] ?? '', 0, 50)) ?>
                                                    <?= strlen($cat['description'] ?? '') > 50 ? '...' : '' ?>
                                                </td>
                                                <td style="padding: 12px 15px; vertical-align: middle;">
                                                    <span class="badge" style="padding: 3px 8px; border-radius: 8px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; <?= $cat['status'] === 'active' ? 'background: rgba(var(--success-rgb), 0.1); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.15);' : 'background: rgba(var(--text-muted-rgb), 0.1); color: var(--text-muted); border: 1px solid rgba(var(--text-muted-rgb), 0.15);' ?>">
                                                        <?= ucfirst($cat['status']) ?>
                                                    </span>
                                                </td>
                                                <td style="padding: 12px 15px; vertical-align: middle;">
                                                    <?php if ($cat['is_default']): ?>
                                                        <span class="badge" style="padding: 3px 8px; border-radius: 8px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; background: rgba(255, 171, 0, 0.1); color: var(--warning); border: 1px solid rgba(255, 171, 0, 0.15);">Default</span>
                                                    <?php else: ?>
                                                        <span style="color: var(--text-muted);">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td style="padding: 12px 15px; vertical-align: middle; text-align: right;">
                                                    <div class="action-buttons" style="display: flex; gap: 4px; justify-content: flex-end;">
                                                        <a href="?edit=<?= $cat['id'] ?>" class="btn-mini edit" title="Edit" style="width: 28px; height: 28px; border-radius: 10px; border: 1px solid var(--border-color); background: var(--bg-input); color: var(--text-muted); display: inline-flex; align-items: center; justify-content: center; text-decoration: none; font-size: 0.78rem; transition: all 0.2s;">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <form method="POST" style="display: inline; margin: 0;" onsubmit="return confirm('Are you sure you want to delete this category?');">
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                                                            <button type="submit" class="btn-mini delete" title="Delete" style="width: 28px; height: 28px; border-radius: 10px; border: 1px solid var(--border-color); background: var(--bg-input); color: var(--text-muted); display: inline-flex; align-items: center; justify-content: center; cursor: pointer; font-size: 0.78rem; transition: all 0.2s;">
                                                                <i class="fas fa-trash-alt"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.row {
    display: flex;
    flex-wrap: wrap;
    margin-right: -10px;
    margin-left: -10px;
}
.col-md-4, .col-md-8 {
    padding-right: 10px;
    padding-left: 10px;
    width: 100%;
    box-sizing: border-box;
}
@media (min-width: 768px) {
    .col-md-4 {
        flex: 0 0 33.333333%;
        max-width: 33.333333%;
    }
    .col-md-8 {
        flex: 0 0 66.666667%;
        max-width: 66.666667%;
    }
}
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
</style>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
