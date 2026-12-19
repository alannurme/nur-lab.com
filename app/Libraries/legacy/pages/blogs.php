<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

require_once dirname(__DIR__) . '/models/Blog.php';
$blogModel = new Blog();

$page_title = "Blogs Management";
$current_page = "blogs.php";

$message = '';
$error = '';

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$edit_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$current_category_id = isset($_GET['category_id']) && $_GET['category_id'] !== '' ? (int)$_GET['category_id'] : null;
$open_add_modal = ($action === 'add');

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim((string) ($_POST['title'] ?? ''));
    $slug = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $title), '-'));
    if ($slug === '') {
        $slug = 'post-' . time();
    }
    $data = [
        'title' => $title,
        'slug' => $slug,
        'category_id' => !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null,
        'status' => ($_POST['status'] ?? 'Published') === 'Draft' ? 'Draft' : 'Published',
        'content' => (string) ($_POST['content'] ?? ''),
        'image' => trim((string) ($_POST['image'] ?? '')) ?: null,
    ];

    if (isset($_POST['save_blog'])) {
        try {
            if ($edit_id > 0) {
                if ($blogModel->updateBlog($edit_id, $data)) {
                    $message = "Post updated successfully!";
                    $action = 'list';
                } else {
                    $error = "Failed to update post.";
                }
            } else {
                if ($blogModel->createBlog($data)) {
                    $message = "Post published successfully!";
                    $action = 'list';
                    $open_add_modal = false;
                } else {
                    $error = "Failed to create post.";
                    $open_add_modal = true;
                }
            }
        } catch (\Throwable $e) {
            $error = "Failed to save post. A post with this title/slug may already exist.";
            if ($edit_id <= 0) {
                $open_add_modal = true;
            }
        }
    }
}

// Handle Delete
if ($action === 'delete' && $edit_id > 0) {
    if ($blogModel->deleteBlog($edit_id)) {
        $message = "Post deleted successfully!";
    } else {
        $error = "Failed to delete post.";
    }
    $action = 'list';
}

$blogs = $blogModel->getAllBlogs();
$categories = $blogModel->getAllCategories();

// Calculate subfolders of the current category
$subFolders = array_filter($categories, function($cat) use ($current_category_id) {
    if ($current_category_id === null) {
        return empty($cat['parent_id']);
    }
    return $cat['parent_id'] == $current_category_id;
});

// Calculate posts in the current category
$currentBlogs = array_filter($blogs, function($blog) use ($current_category_id) {
    if ($current_category_id === null) {
        return empty($blog['category_id']);
    }
    return $blog['category_id'] == $current_category_id;
});

// Calculate breadcrumbs for the current category
$breadcrumbs = [];
if ($current_category_id !== null) {
    $temp_id = $current_category_id;
    while ($temp_id) {
        $found = false;
        foreach ($categories as $cat) {
            if ($cat['id'] == $temp_id) {
                array_unshift($breadcrumbs, $cat);
                $temp_id = $cat['parent_id'];
                $found = true;
                break;
            }
        }
        if (!$found) break;
    }
}

$catsWithPosts = array_unique(array_filter(array_map(function($blog) {
    return $blog['category_id'];
}, $blogs)));

$edit_blog = null;
if ($action === 'edit' && $edit_id > 0) {
    $edit_blog = $blogModel->getBlogById($edit_id);
    if (!$edit_blog) {
        $action = 'list';
    }
}

// Stats & per-folder post counts
$totalPosts = count($blogs);
$publishedPosts = 0;
$draftPosts = 0;
$rootPosts = 0;
$postCounts = [];
foreach ($blogs as $b) {
    $statusKey = strtolower((string) ($b['status'] ?? ''));
    if ($statusKey === 'published') {
        $publishedPosts++;
    } else {
        $draftPosts++;
    }
    if (!empty($b['category_id'])) {
        $cid = (int) $b['category_id'];
        $postCounts[$cid] = ($postCounts[$cid] ?? 0) + 1;
    } else {
        $rootPosts++;
    }
}
$totalCategories = count($categories);
$currentFolderName = !empty($breadcrumbs) ? (string) end($breadcrumbs)['name'] : 'Root Folder';

if (!function_exists('renderBlogSidebarTree')) {
    function renderBlogSidebarTree($categories, $postCounts, $parentId = null, $selectedId = null, $ancestorIds = []) {
        foreach ($categories as $cat) {
            $catParent = $cat['parent_id'] ? (int)$cat['parent_id'] : null;
            $filterParent = $parentId ? (int)$parentId : null;
            if ($catParent === $filterParent) {
                $catId = (int) $cat['id'];
                $isSelected = $selectedId !== null && $catId === (int)$selectedId;
                $isExpanded = in_array($catId, $ancestorIds) || $isSelected;

                // Check if category has children
                $hasChildren = false;
                foreach ($categories as $child) {
                    if ($child['parent_id'] && (int)$child['parent_id'] === $catId) {
                        $hasChildren = true;
                        break;
                    }
                }

                $count = (int) ($postCounts[$catId] ?? 0);
                $chevronIcon = $isExpanded ? 'fa-chevron-down' : 'fa-chevron-right';

                echo '<li class="bl-tree-item">';
                echo '<div class="bl-tree-row">';
                if ($hasChildren) {
                    echo '<span class="tree-toggle bl-tree-toggle" role="button" tabindex="0" aria-label="Toggle subfolders"><i class="fas ' . $chevronIcon . '"></i></span>';
                } else {
                    echo '<span class="bl-tree-spacer"></span>';
                }
                echo '<a href="?category_id=' . $catId . '" class="bl-tree-link' . ($isSelected ? ' is-active' : '') . '">';
                echo '<i class="fas fa-folder"></i>';
                echo '<span class="bl-tree-name">' . htmlspecialchars($cat['name']) . '</span>';
                echo '<span class="bl-tree-count">' . $count . '</span>';
                echo '</a>';
                echo '</div>';

                // Subfolders list (collapsible)
                $subDisplay = $isExpanded ? 'block' : 'none';
                echo '<ul class="tree-sub bl-tree-sub" style="display: ' . $subDisplay . ';">';
                renderBlogSidebarTree($categories, $postCounts, $catId, $selectedId, $ancestorIds);
                echo '</ul>';
                echo '</li>';
            }
        }
    }
}

// Ancestor ids for the current folder (keeps tree expanded)
$ancestorIds = [];
if ($current_category_id !== null) {
    $temp_id = $current_category_id;
    while ($temp_id) {
        $found = false;
        foreach ($categories as $cat) {
            if ($cat['id'] == $temp_id) {
                $ancestorIds[] = (int)$cat['id'];
                $temp_id = $cat['parent_id'];
                $found = true;
                break;
            }
        }
        if (!$found) break;
    }
}

$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$editing = ($action === 'edit');
$editImage = $edit_blog ? trim((string) ($edit_blog['featured_image'] ?? '')) : '';
$isRootView = ($current_category_id === null);
$cssVersion = @filemtime(LEGACY_PUBLIC . 'admin/css/blogs-admin.css') ?: time();

require_once dirname(__DIR__) . '/includes/header.php';
?>
<link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/blogs-admin.css?v=<?php echo $cssVersion; ?>">

<!-- Core Dependencies -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<!-- Summernote Rich Text Editor (No API Key Required) -->
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
<script>
(function () {
    function summernoteOptions(placeholder, height) {
        return {
            placeholder: placeholder,
            tabsize: 2,
            height: height,
            toolbar: [
              ['style', ['style']],
              ['font', ['bold', 'underline', 'clear']],
              ['color', ['color']],
              ['para', ['ul', 'ol', 'paragraph']],
              ['table', ['table']],
              ['insert', ['link', 'picture', 'video']],
              ['view', ['fullscreen', 'codeview', 'help']]
            ],
            styleTags: ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6']
        };
    }

    window.blInitSummernote = function (selector, placeholder, height) {
        if (typeof window.jQuery === 'undefined' || !window.jQuery.fn || !window.jQuery.fn.summernote) {
            return false;
        }
        var $el = window.jQuery(selector);
        if (!$el.length) {
            return false;
        }
        if ($el.next('.note-editor').length) {
            return true;
        }
        $el.summernote(summernoteOptions(placeholder, height));
        return true;
    };
})();
</script>

<div class="main-content">
    <div class="bl-page">
        <div class="bl-hero">
            <div class="bl-hero-main">
                <span class="bl-hero-icon"><i class="fas <?php echo $editing ? 'fa-pen-nib' : 'fa-feather-pointed'; ?>"></i></span>
                <div>
                    <div class="bl-eyebrow"><?php echo $editing ? 'Blogs / Editor' : 'Blogs / Content'; ?></div>
                    <h1 class="bl-title"><?php echo $editing ? 'Edit Post' : 'All Posts'; ?></h1>
                    <p class="bl-subtitle"><?php echo $editing
                        ? 'Refine the article content, category folder, featured image and publish status.'
                        : 'Browse, search and manage articles across your blog categories and folders.'; ?></p>
                </div>
            </div>
            <div class="bl-head-actions">
                <?php if ($editing): ?>
                    <a href="blogs.php<?php echo $current_category_id !== null ? '?category_id=' . (int) $current_category_id : ''; ?>" class="bl-btn bl-btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to All Posts
                    </a>
                <?php else: ?>
                    <a href="blog_categories.php" class="bl-btn bl-btn-secondary">
                        <i class="fas fa-folder-tree"></i> Blog Categories
                    </a>
                    <?php if ($isRootView): ?>
                        <button type="button" class="bl-btn bl-btn-primary" onclick="openAddPostModal()">
                            <i class="fas fa-plus"></i> Add New Post
                        </button>
                    <?php endif; ?>
                <?php endif; ?>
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

        <?php if ($editing): ?>
            <form method="POST" class="bl-form-grid">
                <div class="corona-card bl-card bl-form-main">
                    <div class="bl-card-head">
                        <h2><i class="fas fa-pen-nib"></i> Article Content</h2>
                        <?php if ($edit_blog): ?>
                            <span class="bl-count-pill">#<?php echo (int) ($edit_blog['id'] ?? 0); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="bl-field">
                        <label for="post_title">Post Title <span class="bl-req">*</span></label>
                        <input type="text" id="post_title" name="title" required value="<?php echo $h($edit_blog['title'] ?? ''); ?>" placeholder="e.g. The Future of Smart Technology">
                    </div>
                    <div class="bl-field">
                        <label for="blog-content">Article Content</label>
                        <textarea name="content" id="blog-content" rows="15" placeholder="Write your article here..."><?php echo $h($edit_blog['content'] ?? ''); ?></textarea>
                    </div>
                </div>

                <div class="bl-form-side">
                    <div class="corona-card bl-card">
                        <div class="bl-card-head">
                            <h2><i class="fas fa-sliders"></i> Post Settings</h2>
                        </div>

                        <div class="bl-field">
                            <label for="post_category">Category (Folder) <span class="bl-req">*</span></label>
                            <select name="category_id" id="post_category" required>
                                <option value="">Select Category</option>
                                <?php
                                $selected_cat_id = $edit_blog ? ($edit_blog['category_id'] ?? null) : $current_category_id;
                                foreach ($categories as $cat):
                                ?>
                                    <option value="<?php echo (int) $cat['id']; ?>" <?php echo ($selected_cat_id !== null && (int) $selected_cat_id === (int) $cat['id']) ? 'selected' : ''; ?>>
                                        <?php echo $h($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (empty($categories)): ?>
                                <span class="bl-hint">No categories yet. <a href="blog_categories.php">Create a category</a> first.</span>
                            <?php endif; ?>
                        </div>

                        <div class="bl-field">
                            <label for="post_status">Visibility Status</label>
                            <select name="status" id="post_status">
                                <option value="Published" <?php echo ($edit_blog && ($edit_blog['status'] ?? '') === 'Published') ? 'selected' : ''; ?>>Published</option>
                                <option value="Draft" <?php echo ($edit_blog && ($edit_blog['status'] ?? '') === 'Draft') ? 'selected' : ''; ?>>Draft</option>
                            </select>
                        </div>

                        <div class="bl-field">
                            <label for="post_image">Featured Image URL</label>
                            <input type="text" id="post_image" name="image" value="<?php echo $h($editImage); ?>" placeholder="https://..." oninput="previewBlogImage(this.value)">
                            <span class="bl-hint">Paste a direct image URL (JPG, PNG, WEBP).</span>
                        </div>

                        <div class="bl-img-preview" id="blogImagePreview"<?php echo $editImage !== '' ? '' : ' style="display:none;"'; ?>>
                            <img src="<?php echo $h($editImage); ?>" alt="Featured image preview" id="blogImagePreviewImg">
                            <span class="bl-hint" style="margin:0;">Featured image preview</span>
                        </div>

                        <div class="bl-form-actions">
                            <button type="submit" name="save_blog" class="bl-btn bl-btn-primary bl-btn-block">
                                <i class="fas fa-floppy-disk"></i> Update Post
                            </button>
                            <a href="blogs.php<?php echo $current_category_id !== null ? '?category_id=' . (int) $current_category_id : ''; ?>" class="bl-btn bl-btn-secondary bl-btn-block">
                                <i class="fas fa-xmark"></i> Cancel
                            </a>
                        </div>
                    </div>
                </div>
            </form>

            <script>
            function previewBlogImage(value) {
                var box = document.getElementById('blogImagePreview');
                var img = document.getElementById('blogImagePreviewImg');
                if (!box || !img) return;
                var url = (value || '').trim();
                if (url !== '') {
                    img.src = url;
                    box.style.display = '';
                } else {
                    img.removeAttribute('src');
                    box.style.display = 'none';
                }
            }
            document.addEventListener('DOMContentLoaded', function () {
                window.blInitSummernote('#blog-content', 'Write your article here...', 500);
            });
            </script>
        <?php else: ?>
            <div class="bl-stats">
                <div class="corona-card bl-stat">
                    <div class="bl-stat-icon"><i class="fas fa-newspaper"></i></div>
                    <div>
                        <div class="bl-stat-num"><?php echo $totalPosts; ?></div>
                        <div class="bl-stat-label">Total Posts</div>
                    </div>
                </div>
                <div class="corona-card bl-stat is-success">
                    <div class="bl-stat-icon"><i class="fas fa-circle-check"></i></div>
                    <div>
                        <div class="bl-stat-num"><?php echo $publishedPosts; ?></div>
                        <div class="bl-stat-label">Published</div>
                    </div>
                </div>
                <div class="corona-card bl-stat is-warning">
                    <div class="bl-stat-icon"><i class="fas fa-pen-to-square"></i></div>
                    <div>
                        <div class="bl-stat-num"><?php echo $draftPosts; ?></div>
                        <div class="bl-stat-label">Drafts</div>
                    </div>
                </div>
                <div class="corona-card bl-stat is-accent">
                    <div class="bl-stat-icon"><i class="fas fa-folder-tree"></i></div>
                    <div>
                        <div class="bl-stat-num"><?php echo $totalCategories; ?></div>
                        <div class="bl-stat-label">Categories</div>
                    </div>
                </div>
            </div>

            <div class="bl-explorer">
                <!-- Left Sidebar Tree -->
                <aside class="corona-card bl-sidebar">
                    <h3 class="bl-sidebar-head"><i class="fas fa-sitemap"></i> Folder Hierarchy</h3>
                    <ul class="bl-tree">
                        <li class="bl-tree-item">
                            <div class="bl-tree-row">
                                <span class="bl-tree-spacer"></span>
                                <a href="?category_id=" class="bl-tree-link is-root<?php echo $current_category_id === null ? ' is-active' : ''; ?>">
                                    <i class="fas fa-house"></i>
                                    <span class="bl-tree-name">Root Folder</span>
                                    <span class="bl-tree-count"><?php echo $rootPosts; ?></span>
                                </a>
                            </div>
                            <ul class="bl-tree-sub">
                                <?php renderBlogSidebarTree($categories, $postCounts, null, $current_category_id, $ancestorIds); ?>
                            </ul>
                        </li>
                    </ul>
                </aside>

                <!-- Right Explorer Main Content -->
                <div class="bl-explorer-main">
                    <!-- Breadcrumbs, Search & Actions -->
                    <div class="corona-card bl-toolbar">
                        <div class="bl-breadcrumbs">
                            <a href="?category_id=" class="<?php echo $current_category_id === null ? 'is-current' : ''; ?>">
                                <i class="fas fa-house"></i> Root
                            </a>
                            <?php foreach ($breadcrumbs as $crumb): ?>
                                <span class="bl-crumb-sep"><i class="fas fa-chevron-right"></i></span>
                                <a href="?category_id=<?php echo (int) $crumb['id']; ?>" class="<?php echo (int) $crumb['id'] === (int) $current_category_id ? 'is-current' : ''; ?>">
                                    <i class="fas fa-folder-open"></i> <?php echo $h($crumb['name']); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>

                        <div class="bl-toolbar-actions">
                            <div class="bl-search">
                                <i class="fas fa-search"></i>
                                <input type="text" id="postSearchInput" placeholder="Search articles..." oninput="filterPostsTable(this.value)" autocomplete="off">
                            </div>
                            <a href="blog_categories.php" class="bl-btn bl-btn-secondary bl-btn-sm">
                                <i class="fas fa-folder-plus"></i> Manage Folders
                            </a>
                            <?php if ($isRootView): ?>
                                <button type="button" class="bl-btn bl-btn-primary bl-btn-sm" onclick="openAddPostModal()">
                                    <i class="fas fa-plus"></i> Add Post
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Sub-folders Grid -->
                    <?php if (!empty($subFolders)): ?>
                        <h3 class="bl-subfolders-title">
                            <i class="fas fa-folder-open"></i> Subfolders
                            <span class="bl-count-pill"><?php echo count($subFolders); ?></span>
                        </h3>
                        <div class="bl-folder-grid">
                            <?php foreach ($subFolders as $folder): ?>
                                <?php $folderCount = (int) ($postCounts[(int) $folder['id']] ?? 0); ?>
                                <a href="?category_id=<?php echo (int) $folder['id']; ?>" class="bl-folder-card">
                                    <span class="bl-folder-icon"><i class="fas fa-folder"></i></span>
                                    <span class="bl-folder-info">
                                        <span class="bl-folder-name"><?php echo $h($folder['name']); ?></span>
                                        <span class="bl-folder-meta"><?php echo $folderCount; ?> <?php echo $folderCount === 1 ? 'post' : 'posts'; ?></span>
                                    </span>
                                    <span class="bl-folder-arrow"><i class="fas fa-chevron-right"></i></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Articles Table -->
                    <div class="corona-card bl-card bl-articles-card">
                        <div class="bl-card-head">
                            <h2><i class="fas fa-newspaper"></i> Articles <span class="bl-count-pill" id="postVisibleCount"><?php echo count($currentBlogs); ?></span></h2>
                            <span class="bl-head-meta"><i class="fas fa-folder-open"></i> <?php echo $h($currentFolderName); ?></span>
                        </div>
                        <div class="bl-table-wrap">
                            <table class="admin-table" id="postsTable">
                                <thead>
                                    <tr>
                                        <th>Preview</th>
                                        <th>Headline</th>
                                        <th>Status</th>
                                        <th>Views</th>
                                        <th>Created</th>
                                        <th style="text-align:right;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($currentBlogs)): ?>
                                    <tr>
                                        <td colspan="6">
                                            <div class="bl-empty">
                                                <i class="fas fa-feather"></i>
                                                <h3>No articles in this folder yet</h3>
                                                <p>Start writing by creating a new post inside <?php echo $current_category_id === null ? 'the root folder' : '"' . $h($currentFolderName) . '"'; ?>.</p>
                                                <div class="bl-empty-actions">
                                                    <?php if ($isRootView): ?>
                                                        <button type="button" class="bl-btn bl-btn-primary bl-btn-sm" onclick="openAddPostModal()">
                                                            <i class="fas fa-plus"></i> Add Post
                                                        </button>
                                                    <?php endif; ?>
                                                    <a href="blog_categories.php" class="bl-btn bl-btn-secondary bl-btn-sm">
                                                        <i class="fas fa-folder-plus"></i> Manage Categories
                                                    </a>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach ($currentBlogs as $blog): ?>
                                        <?php
                                        $thumb = trim((string) ($blog['featured_image'] ?? ''));
                                        $status = (string) ($blog['status'] ?? 'Draft');
                                        $isPublished = strtolower($status) === 'published';
                                        $views = (int) ($blog['view_count'] ?? 0);
                                        $createdTs = !empty($blog['created_at']) ? strtotime((string) $blog['created_at']) : false;
                                        $catLabel = trim((string) ($blog['category_name'] ?? '')) ?: 'Uncategorized';
                                        $catQuery = $current_category_id !== null ? '&category_id=' . (int) $current_category_id : '';
                                        ?>
                                        <tr>
                                            <td>
                                                <span class="bl-post-thumb">
                                                    <?php if ($thumb !== ''): ?>
                                                        <img src="<?php echo $h($thumb); ?>" alt="">
                                                    <?php else: ?>
                                                        <i class="fas fa-image"></i>
                                                    <?php endif; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="bl-post-title"><?php echo $h($blog['title']); ?></div>
                                                <div class="bl-post-meta">
                                                    <span class="bl-cat-pill"><i class="fas fa-folder"></i> <?php echo $h($catLabel); ?></span>
                                                    <span class="bl-post-excerpt">/<?php echo $h($blog['slug'] ?? ''); ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="bl-badge <?php echo $isPublished ? 'is-published' : 'is-draft'; ?>">
                                                    <span class="bl-dot"></span> <?php echo $h($status); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="bl-views"><i class="fas fa-eye"></i> <?php echo number_format($views); ?></span>
                                            </td>
                                            <td>
                                                <span class="bl-date">
                                                    <?php echo $createdTs ? date('M d, Y', $createdTs) : '&mdash;'; ?>
                                                    <?php if ($createdTs): ?><small><?php echo date('h:i A', $createdTs); ?></small><?php endif; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="bl-row-actions">
                                                    <a href="?action=edit&id=<?php echo (int) $blog['id'] . $catQuery; ?>" class="bl-icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
                                                    <a href="?action=delete&id=<?php echo (int) $blog['id'] . $catQuery; ?>" class="bl-icon-btn is-danger" title="Delete" onclick="return confirm('Delete this post? This cannot be undone.')"><i class="fas fa-trash"></i></a>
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

            <!-- Add Post Modal (root view only) -->
            <?php if ($isRootView || $open_add_modal): ?>
            <div class="bl-modal-overlay<?php echo $open_add_modal ? ' is-open' : ''; ?>" id="addPostModal" aria-hidden="<?php echo $open_add_modal ? 'false' : 'true'; ?>" role="dialog" aria-modal="true" aria-labelledby="addPostModalTitle">
                <div class="bl-modal">
                    <div class="bl-modal-head">
                        <div>
                            <div class="bl-eyebrow">Blogs / Editor</div>
                            <h2 id="addPostModalTitle"><i class="fas fa-pen-nib"></i> Add New Post</h2>
                        </div>
                        <button type="button" class="bl-modal-close" onclick="closeAddPostModal()" aria-label="Close">
                            <i class="fas fa-xmark"></i>
                        </button>
                    </div>

                    <form method="POST" action="blogs.php<?php echo $current_category_id !== null ? '?category_id=' . (int) $current_category_id : ''; ?>" class="bl-modal-form" id="addPostForm">
                        <div class="bl-modal-body">
                            <div class="bl-modal-main">
                                <div class="bl-field">
                                    <label for="addPostTitle">Post Title <span class="bl-req">*</span></label>
                                    <input type="text" id="addPostTitle" name="title" required placeholder="e.g. The Future of Smart Technology">
                                </div>
                                <div class="bl-field">
                                    <label for="addPostContent">Article Content</label>
                                    <textarea name="content" id="addPostContent" rows="12" placeholder="Write your article here..."></textarea>
                                </div>
                            </div>

                            <div class="bl-modal-side">
                                <div class="bl-field">
                                    <label for="addPostCategory">Category (Folder) <span class="bl-req">*</span></label>
                                    <select name="category_id" id="addPostCategory" required>
                                        <option value="">Select Category</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?php echo (int) $cat['id']; ?>" <?php echo ($current_category_id !== null && (int) $current_category_id === (int) $cat['id']) ? 'selected' : ''; ?>>
                                                <?php echo $h($cat['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (empty($categories)): ?>
                                        <span class="bl-hint">No categories yet. <a href="blog_categories.php">Create a category</a> first.</span>
                                    <?php endif; ?>
                                </div>

                                <div class="bl-field">
                                    <label for="addPostStatus">Visibility Status</label>
                                    <select name="status" id="addPostStatus">
                                        <option value="Published">Published</option>
                                        <option value="Draft">Draft</option>
                                    </select>
                                </div>

                                <div class="bl-field">
                                    <label for="addPostImage">Featured Image URL</label>
                                    <input type="text" id="addPostImage" name="image" placeholder="https://..." oninput="previewAddImage(this.value)">
                                    <span class="bl-hint">Paste a direct image URL (JPG, PNG, WEBP).</span>
                                </div>

                                <div class="bl-img-preview" id="addImagePreview" style="display:none;">
                                    <img src="" alt="Featured image preview" id="addImagePreviewImg">
                                    <span class="bl-hint" style="margin:0;">Featured image preview</span>
                                </div>
                            </div>
                        </div>

                        <div class="bl-modal-foot">
                            <button type="button" class="bl-btn bl-btn-secondary" onclick="closeAddPostModal()">
                                <i class="fas fa-xmark"></i> Cancel
                            </button>
                            <button type="submit" name="save_blog" class="bl-btn bl-btn-primary">
                                <i class="fas fa-floppy-disk"></i> Publish Post
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <?php endif; ?>

            <script>
            // Collapsible directory tree logic
            document.querySelectorAll('.tree-toggle').forEach(toggle => {
                function toggleTree(e) {
                    if (e) {
                        e.preventDefault();
                        e.stopPropagation();
                    }
                    const sub = toggle.closest('li').querySelector('.tree-sub');
                    const icon = toggle.querySelector('i');
                    if (!sub || !icon) return;
                    if (sub.style.display === 'none') {
                        sub.style.display = 'block';
                        icon.className = 'fas fa-chevron-down';
                    } else {
                        sub.style.display = 'none';
                        icon.className = 'fas fa-chevron-right';
                    }
                }
                toggle.addEventListener('click', toggleTree);
                toggle.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        toggleTree(e);
                    }
                });
            });

            // Fast client-side search filter
            function filterPostsTable(query) {
                const q = (query || '').trim().toLowerCase();
                const rows = document.querySelectorAll('#postsTable tbody tr');
                let visible = 0;
                rows.forEach(row => {
                    if (row.querySelector('td[colspan]')) return;
                    const titleEl = row.querySelector('.bl-post-title');
                    const title = titleEl ? titleEl.textContent.toLowerCase() : '';
                    const match = title.includes(q);
                    row.style.display = match ? '' : 'none';
                    if (match) visible++;
                });
                const countEl = document.getElementById('postVisibleCount');
                if (countEl) countEl.textContent = visible;
            }

            // Add Post modal
            var addPostModal = document.getElementById('addPostModal');
            var addEditorReady = false;

            function previewAddImage(value) {
                var box = document.getElementById('addImagePreview');
                var img = document.getElementById('addImagePreviewImg');
                if (!box || !img) return;
                var url = (value || '').trim();
                if (url !== '') {
                    img.src = url;
                    box.style.display = '';
                } else {
                    img.removeAttribute('src');
                    box.style.display = 'none';
                }
            }

            function openAddPostModal() {
                if (!addPostModal) return;
                addPostModal.classList.add('is-open');
                addPostModal.setAttribute('aria-hidden', 'false');
                document.body.classList.add('bl-modal-open');
                if (!addEditorReady) {
                    addEditorReady = window.blInitSummernote('#addPostContent', 'Write your article here...', 420);
                }
                setTimeout(function () {
                    var titleInput = document.getElementById('addPostTitle');
                    if (titleInput) titleInput.focus();
                }, 120);
            }

            function closeAddPostModal() {
                if (!addPostModal) return;
                addPostModal.classList.remove('is-open');
                addPostModal.setAttribute('aria-hidden', 'true');
                document.body.classList.remove('bl-modal-open');
            }

            if (addPostModal) {
                addPostModal.addEventListener('click', function (e) {
                    if (e.target === addPostModal) closeAddPostModal();
                });
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && addPostModal.classList.contains('is-open')) {
                        closeAddPostModal();
                    }
                });
            }

            document.addEventListener('DOMContentLoaded', function () {
                if (addPostModal && addPostModal.classList.contains('is-open')) {
                    openAddPostModal();
                }
            });
            </script>
        <?php endif; ?>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
