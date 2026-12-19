<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

require_once dirname(__DIR__) . '/models/Blog.php';
$blogModel = new Blog();

$page_title = "Blog Categories";
$current_page = "blog_categories.php";

$message = '';
$error = '';

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$edit_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle Delete
if ($action === 'delete' && $edit_id > 0) {
    if ($blogModel->deleteCategory($edit_id)) {
        $message = "Category deleted successfully!";
        header("Location: blog_categories.php?msg=" . urlencode($message));
        exit;
    } else {
        $error = "Cannot delete category while blogs are attached to it.";
    }
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_category'])) {
    $name = trim((string) ($_POST['name'] ?? ''));
    $slug = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $name), '-'));
    if ($slug === '') {
        $slug = 'category-' . time();
    }
    $data = [
        'name' => $name,
        'slug' => $slug,
        'description' => (string) ($_POST['description'] ?? ''),
        'display_order' => (int) ($_POST['display_order'] ?? 0),
        'status' => !empty($_POST['is_active']) ? 'active' : 'inactive',
        'parent_id' => !empty($_POST['parent_id']) ? (int) $_POST['parent_id'] : null,
    ];

    try {
        if ($edit_id > 0) {
            if ($blogModel->updateCategory($edit_id, $data)) {
                $message = "Category updated successfully!";
                $action = 'list';
            } else {
                $error = "Failed to update category.";
            }
        } else {
            if ($blogModel->createCategory($data)) {
                $message = "Category created successfully!";
            } else {
                $error = "Failed to create category.";
            }
        }
    } catch (\Throwable $e) {
        $error = "Failed to save category. A category with this name/slug may already exist.";
    }
}

if (isset($_GET['msg'])) {
    $message = (string) $_GET['msg'];
}

$categories = $blogModel->getAllCategories();
$blogs = $blogModel->getAllBlogs();
$edit_cat = null;
if ($action === 'edit' && $edit_id > 0) {
    $edit_cat = $blogModel->getCategoryById($edit_id);
}

// Stats & post counts per category
$totalCategories = count($categories);
$activeCategories = 0;
$inactiveCategories = 0;
$categoryNames = [];
foreach ($categories as $cat) {
    $categoryNames[(int) $cat['id']] = (string) $cat['name'];
    if (($cat['status'] ?? '') === 'active') {
        $activeCategories++;
    } else {
        $inactiveCategories++;
    }
}
$totalPosts = count($blogs);
$postCounts = [];
foreach ($blogs as $blogItem) {
    if (!empty($blogItem['category_id'])) {
        $cid = (int) $blogItem['category_id'];
        $postCounts[$cid] = ($postCounts[$cid] ?? 0) + 1;
    }
}

$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once dirname(__DIR__) . '/includes/header.php';
?>
<link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/blogs-admin.css?v=<?php echo time(); ?>">

<div class="main-content">
    <div class="bl-page">
        <div class="bl-head">
            <div>
                <div class="bl-eyebrow">Blogs / Taxonomy</div>
                <h1 class="bl-title">Blog Categories</h1>
                <p class="bl-subtitle">Organize your blog posts into folders and subfolders. Categories power the folder tree in the post editor and the blog archive.</p>
            </div>
            <div class="bl-head-actions">
                <a href="blogs.php" class="bl-btn bl-btn-secondary"><i class="fas fa-arrow-left"></i> All Posts</a>
                <a href="blogs.php?action=add" class="bl-btn bl-btn-primary"><i class="fas fa-plus"></i> New Post</a>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="bl-alert is-success">
                <i class="fas fa-check-circle"></i>
                <span><?php echo $h($message); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="bl-alert is-error">
                <i class="fas fa-exclamation-triangle"></i>
                <span><?php echo $h($error); ?></span>
            </div>
        <?php endif; ?>

        <div class="bl-stats">
            <div class="corona-card bl-stat">
                <div class="bl-stat-icon"><i class="fas fa-folder-tree"></i></div>
                <div>
                    <div class="bl-stat-num"><?php echo $totalCategories; ?></div>
                    <div class="bl-stat-label">Total Categories</div>
                </div>
            </div>
            <div class="corona-card bl-stat is-success">
                <div class="bl-stat-icon"><i class="fas fa-circle-check"></i></div>
                <div>
                    <div class="bl-stat-num"><?php echo $activeCategories; ?></div>
                    <div class="bl-stat-label">Active</div>
                </div>
            </div>
            <div class="corona-card bl-stat is-muted">
                <div class="bl-stat-icon"><i class="fas fa-eye-slash"></i></div>
                <div>
                    <div class="bl-stat-num"><?php echo $inactiveCategories; ?></div>
                    <div class="bl-stat-label">Inactive</div>
                </div>
            </div>
            <div class="corona-card bl-stat is-accent">
                <div class="bl-stat-icon"><i class="fas fa-newspaper"></i></div>
                <div>
                    <div class="bl-stat-num"><?php echo $totalPosts; ?></div>
                    <div class="bl-stat-label">Total Posts</div>
                </div>
            </div>
        </div>

        <div class="bl-cat-grid">
            <!-- Add / Edit Category Form -->
            <div class="corona-card bl-card bl-form-card" id="categoryFormCard">
                <div class="bl-card-head">
                    <h2><i class="fas fa-folder-plus"></i> <?php echo $edit_cat ? 'Edit Category' : 'Add Category'; ?></h2>
                    <?php if ($edit_cat): ?>
                        <span class="bl-count-pill">#<?php echo (int) $edit_cat['id']; ?></span>
                    <?php endif; ?>
                </div>

                <form method="POST" action="blog_categories.php<?php echo $edit_cat ? '?action=edit&amp;id=' . (int) $edit_cat['id'] : ''; ?>">
                    <div class="bl-field">
                        <label for="cat_name">Category Name <span class="bl-req">*</span></label>
                        <input type="text" id="cat_name" name="name" required placeholder="e.g. Innovation" value="<?php echo $edit_cat ? $h($edit_cat['name']) : ''; ?>">
                    </div>

                    <div class="bl-field">
                        <label for="cat_parent">Parent Category (Folder)</label>
                        <select name="parent_id" id="cat_parent">
                            <option value="">None (Root Folder)</option>
                            <?php foreach ($categories as $cat): ?>
                                <?php if ($edit_cat && (int) $edit_cat['id'] === (int) $cat['id']) continue; ?>
                                <option value="<?php echo (int) $cat['id']; ?>" <?php echo ($edit_cat && (int) ($edit_cat['parent_id'] ?? 0) === (int) $cat['id']) ? 'selected' : ''; ?>>
                                    <?php echo $h($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="bl-field">
                        <label for="cat_description">Description</label>
                        <textarea name="description" id="cat_description" rows="3" placeholder="Briefly describe this category..."><?php echo $edit_cat ? $h($edit_cat['description'] ?? '') : ''; ?></textarea>
                    </div>

                    <div class="bl-two-col">
                        <div class="bl-field">
                            <label for="cat_order">Display Order</label>
                            <input type="number" id="cat_order" name="display_order" value="<?php echo $edit_cat ? (int) ($edit_cat['display_order'] ?? 0) : '0'; ?>">
                        </div>
                        <div class="bl-field">
                            <label for="cat_status">Status</label>
                            <select name="is_active" id="cat_status">
                                <option value="1" <?php echo ($edit_cat && ($edit_cat['status'] ?? '') === 'active') ? 'selected' : ''; ?>>Active</option>
                                <option value="0" <?php echo ($edit_cat && ($edit_cat['status'] ?? '') !== 'active') ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="bl-form-actions">
                        <button type="submit" name="save_category" class="bl-btn bl-btn-primary bl-btn-block">
                            <i class="fas fa-floppy-disk"></i> <?php echo $edit_cat ? 'Update Category' : 'Save Category'; ?>
                        </button>
                        <?php if ($edit_cat): ?>
                            <a href="blog_categories.php" class="bl-btn bl-btn-secondary bl-btn-block">
                                <i class="fas fa-xmark"></i> Cancel Edit
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Categories List -->
            <div class="corona-card bl-card">
                <div class="bl-card-head">
                    <h2><i class="fas fa-list"></i> All Categories <span class="bl-count-pill"><?php echo $totalCategories; ?></span></h2>
                </div>
                <div class="bl-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th>Slug</th>
                                <th>Posts</th>
                                <th>Order</th>
                                <th>Status</th>
                                <th style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($categories)): ?>
                            <tr>
                                <td colspan="6">
                                    <div class="bl-empty">
                                        <i class="fas fa-folder-plus"></i>
                                        <h3>No categories yet</h3>
                                        <p>Create your first blog category using the form on the left to start organizing posts into folders.</p>
                                    </div>
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($categories as $cat): ?>
                                <?php
                                $catId = (int) $cat['id'];
                                $catStatus = ($cat['status'] ?? '') === 'active';
                                $catCount = (int) ($postCounts[$catId] ?? 0);
                                $parentName = !empty($cat['parent_id']) ? ($categoryNames[(int) $cat['parent_id']] ?? '') : '';
                                $desc = trim((string) ($cat['description'] ?? ''));
                                ?>
                                <tr>
                                    <td>
                                        <div class="bl-cat-cell">
                                            <span class="bl-cat-thumb"><i class="fas fa-folder"></i></span>
                                            <div>
                                                <div class="bl-cat-name"><?php echo $h($cat['name']); ?></div>
                                                <?php if ($desc !== ''): ?>
                                                    <div class="bl-cat-desc"><?php echo $h(mb_strimwidth($desc, 0, 70, '...')); ?></div>
                                                <?php endif; ?>
                                                <?php if ($parentName !== ''): ?>
                                                    <div class="bl-cat-parent"><i class="fas fa-level-up-alt"></i> Parent: <?php echo $h($parentName); ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td><code class="bl-slug">/<?php echo $h($cat['slug']); ?></code></td>
                                    <td><span class="bl-count-pill"><?php echo $catCount; ?></span></td>
                                    <td><?php echo (int) ($cat['display_order'] ?? 0); ?></td>
                                    <td>
                                        <span class="bl-badge <?php echo $catStatus ? 'is-active' : 'is-inactive'; ?>">
                                            <span class="bl-dot"></span> <?php echo $catStatus ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="bl-row-actions">
                                            <a href="?action=edit&id=<?php echo $catId; ?>#categoryFormCard" class="bl-icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
                                            <a href="?action=delete&id=<?php echo $catId; ?>" class="bl-icon-btn is-danger" title="Delete" onclick="return confirm('Ensure no blogs are using this category before deleting. Proceed?')"><i class="fas fa-trash"></i></a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
