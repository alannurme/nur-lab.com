<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

$page_title = "Service Categories";
$current_page = "service_categories.php";

$db = new Database();
$conn = $db->getConnection();

$message = '';
$error = '';
$action = isset($_GET['action']) ? (string) $_GET['action'] : 'list';
$edit_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

function svcCatSlugify(string $text): string
{
    $slug = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $text), '-'));
    return $slug !== '' ? $slug : 'category';
}

function svcCatUniqueSlug(PDO $conn, string $base, int $ignoreId = 0): string
{
    $slug = $base;
    $suffix = 2;
    while (true) {
        $stmt = $conn->prepare('SELECT id FROM service_categories WHERE slug = ? AND id != ? LIMIT 1');
        $stmt->execute([$slug, $ignoreId]);
        if (! $stmt->fetch()) {
            return $slug;
        }
        $slug = $base . '-' . $suffix;
        $suffix++;
    }
}

function svcCatUploadImage(array $file, string &$err): ?string
{
    if (! isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $err = 'Image upload failed. Please try again.';
        return null;
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        $err = 'Image must be 5MB or smaller.';
        return null;
    }
    $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
        $err = 'Only JPG, PNG, WEBP, or GIF images are allowed.';
        return null;
    }
    $dir = LEGACY_PUBLIC . 'uploads/services/categories/';
    if (! is_dir($dir) && ! @mkdir($dir, 0755, true)) {
        $err = 'Could not create the upload directory.';
        return null;
    }
    $filename = 'cat_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (! move_uploaded_file($file['tmp_name'], $dir . $filename)) {
        $err = 'Could not save the uploaded image.';
        return null;
    }
    return 'uploads/services/categories/' . $filename;
}

// Handle toggle / delete actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    $targetId = (int) ($_POST['id'] ?? 0);
    if ($targetId > 0 && $_POST['bulk_action'] === 'toggle') {
        $stmt = $conn->prepare('SELECT is_active FROM service_categories WHERE id = ?');
        $stmt->execute([$targetId]);
        $current = $stmt->fetchColumn();
        if ($current !== false) {
            $newActive = $current ? 0 : 1;
            $stmt = $conn->prepare('UPDATE service_categories SET is_active = ?, status = ? WHERE id = ?');
            $stmt->execute([$newActive, $newActive ? 'active' : 'inactive', $targetId]);
            header('Location: service_categories.php?msg=' . urlencode('Category status updated successfully.'));
            exit;
        }
    } elseif ($targetId > 0 && $_POST['bulk_action'] === 'delete') {
        $stmt = $conn->prepare('SELECT * FROM service_categories WHERE id = ?');
        $stmt->execute([$targetId]);
        $cat = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($cat) {
            $countStmt = $conn->prepare('SELECT COUNT(*) FROM services WHERE category_id = ? OR category COLLATE utf8mb4_general_ci = ?');
            $countStmt->execute([$targetId, $cat['name']]);
            $used = (int) $countStmt->fetchColumn();
            if ($used > 0) {
                header('Location: service_categories.php?err=' . urlencode('Cannot delete "' . $cat['name'] . '": ' . $used . ' service(s) are using this category.'));
                exit;
            }
            $stmt = $conn->prepare('DELETE FROM service_categories WHERE id = ?');
            $stmt->execute([$targetId]);
            header('Location: service_categories.php?msg=' . urlencode('Category deleted successfully.'));
            exit;
        }
    }
}

// Default form values
$form = [
    'name' => '',
    'slug' => '',
    'description' => '',
    'icon' => 'fa-briefcase',
    'image' => '',
    'display_order' => 0,
    'is_active' => 1,
];

$edit_cat = null;
if ($action === 'edit' && $edit_id > 0) {
    $stmt = $conn->prepare('SELECT * FROM service_categories WHERE id = ?');
    $stmt->execute([$edit_id]);
    $edit_cat = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($edit_cat) {
        $form = [
            'name' => (string) $edit_cat['name'],
            'slug' => (string) $edit_cat['slug'],
            'description' => (string) ($edit_cat['description'] ?? ''),
            'icon' => (string) ($edit_cat['icon'] ?? 'fa-briefcase'),
            'image' => (string) ($edit_cat['image'] ?? ''),
            'display_order' => (int) ($edit_cat['display_order'] ?? 0),
            'is_active' => (int) ($edit_cat['is_active'] ?? 1),
        ];
    } else {
        $action = 'list';
        $edit_id = 0;
    }
}

// Handle save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_category'])) {
    $form['name'] = trim((string) ($_POST['name'] ?? ''));
    $form['slug'] = trim((string) ($_POST['slug'] ?? ''));
    $form['description'] = trim((string) ($_POST['description'] ?? ''));
    $form['icon'] = trim((string) ($_POST['icon'] ?? ''));
    $form['display_order'] = (int) ($_POST['display_order'] ?? 0);
    $form['is_active'] = isset($_POST['is_active']) ? 1 : 0;
    $imageUrl = trim((string) ($_POST['image_url'] ?? ''));
    $existingImage = trim((string) ($_POST['existing_image'] ?? ''));
    $form['image'] = $existingImage;

    if ($form['name'] === '') {
        $error = 'Category name is required.';
    } else {
        $stmt = $conn->prepare('SELECT id FROM service_categories WHERE name = ? AND id != ? LIMIT 1');
        $stmt->execute([$form['name'], $edit_id]);
        if ($stmt->fetch()) {
            $error = 'A category with this name already exists.';
        }
    }

    if ($error === '') {
        $uploaded = svcCatUploadImage($_FILES['image_file'] ?? [], $error);
        if ($uploaded !== null) {
            $form['image'] = $uploaded;
        } elseif ($imageUrl !== '') {
            if (preg_match('#^(https?://|/|uploads/)#i', $imageUrl)) {
                $form['image'] = $imageUrl;
            } else {
                $error = 'Image URL must start with http://, https://, or uploads/.';
            }
        }
        if (! empty($_POST['remove_image'])) {
            $form['image'] = '';
        }
    }

    if ($error === '') {
        $baseSlug = svcCatSlugify($form['slug'] !== '' ? $form['slug'] : $form['name']);
        $slug = svcCatUniqueSlug($conn, $baseSlug, $edit_id);
        $status = $form['is_active'] ? 'active' : 'inactive';

        try {
            if ($edit_id > 0) {
                $oldName = $edit_cat ? (string) $edit_cat['name'] : '';
                $stmt = $conn->prepare('UPDATE service_categories SET name = ?, slug = ?, description = ?, icon = ?, image = ?, display_order = ?, is_active = ?, status = ? WHERE id = ?');
                $stmt->execute([$form['name'], $slug, $form['description'], $form['icon'], $form['image'], $form['display_order'], $form['is_active'], $status, $edit_id]);
                if ($oldName !== '' && $oldName !== $form['name']) {
                    $sync = $conn->prepare('UPDATE services SET category = ? WHERE category_id = ? OR category COLLATE utf8mb4_general_ci = ?');
                    $sync->execute([$form['name'], $edit_id, $oldName]);
                }
                header('Location: service_categories.php?msg=' . urlencode('Category updated successfully.'));
                exit;
            } else {
                $stmt = $conn->prepare('INSERT INTO service_categories (name, slug, description, icon, image, display_order, is_active, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())');
                $stmt->execute([$form['name'], $slug, $form['description'], $form['icon'], $form['image'], $form['display_order'], $form['is_active'], $status]);
                header('Location: service_categories.php?msg=' . urlencode('Category created successfully.'));
                exit;
            }
        } catch (Throwable $e) {
            $error = 'Could not save category: ' . $e->getMessage();
        }
    }
}

if (isset($_GET['msg'])) {
    $message = (string) $_GET['msg'];
}
if (isset($_GET['err'])) {
    $error = (string) $_GET['err'];
}

$categories = $conn->query("
    SELECT c.*,
           (SELECT COUNT(*) FROM services s WHERE s.category_id = c.id OR (s.category_id IS NULL AND s.category COLLATE utf8mb4_general_ci = c.name)) AS services_count
    FROM service_categories c
    ORDER BY c.display_order ASC, c.id ASC
")->fetchAll(PDO::FETCH_ASSOC);

$openCatModal = ($action === 'add' || $action === 'edit');

require_once dirname(__DIR__) . '/includes/header.php';
?>
<link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/services-admin.css?v=<?php echo time(); ?>">
<script src="<?php echo ADMIN_URL; ?>/js/services-media.js?v=<?php echo time(); ?>"></script>
<script src="<?php echo ADMIN_URL; ?>/js/services-icon-picker.js?v=<?php echo time(); ?>"></script>

<div class="main-content">
    <div class="svc-head">
        <div>
            <div class="svc-eyebrow">Services</div>
            <h1 class="svc-title">Service Categories</h1>
            <p class="svc-subtitle">Create categories to organize your gigs. Active categories appear in the Services mega menu and on the frontend services page.</p>
        </div>
        <div class="svc-head-actions">
            <a href="services.php" class="corona-btn corona-btn-secondary"><i class="fas fa-arrow-left"></i> All Services</a>
            <a href="service_categories.php?action=add" class="corona-btn corona-btn-primary"><i class="fas fa-plus"></i> Add Category</a>
        </div>
    </div>

    <?php if ($message): ?>
    <div class="svc-alert is-success">
        <i class="fas fa-check-circle"></i>
        <span><?php echo htmlspecialchars($message); ?></span>
    </div>
    <?php endif; ?>

    <?php if ($error && ! $openCatModal): ?>
    <div class="svc-alert is-error">
        <i class="fas fa-exclamation-triangle"></i>
        <span><?php echo htmlspecialchars($error); ?></span>
    </div>
    <?php endif; ?>

    <div class="corona-card svc-list-card">
        <div class="svc-card-head">
            <h2><i class="fas fa-list"></i> All Categories <span class="svc-count-pill"><?php echo count($categories); ?></span></h2>
        </div>
        <div class="svc-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Slug</th>
                        <th>Services</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categories)): ?>
                    <tr>
                        <td colspan="6">
                            <div class="svc-empty">
                                <i class="fas fa-folder-plus"></i>
                                <h3>No categories yet</h3>
                                <p>Create your first service category using the Add Category button to organize your gigs.</p>
                                <div class="svc-empty-actions">
                                    <a href="service_categories.php?action=add" class="corona-btn corona-btn-primary"><i class="fas fa-plus"></i> Add Category</a>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td>
                                <div class="svc-cat-name-cell">
                                    <span class="svc-cat-thumb">
                                        <?php if (! empty($cat['image'])): ?>
                                            <img src="<?php echo htmlspecialchars(media_url($cat['image'])); ?>" alt="">
                                        <?php else: ?>
                                            <i class="<?php echo htmlspecialchars(fa_icon($cat['icon'] ?? '', 'fas fa-briefcase')); ?>"></i>
                                        <?php endif; ?>
                                    </span>
                                    <div>
                                        <div class="svc-cat-name"><?php echo htmlspecialchars($cat['name']); ?></div>
                                        <?php if (! empty($cat['description'])): ?>
                                        <div class="svc-cat-desc"><?php echo htmlspecialchars(mb_strimwidth((string) $cat['description'], 0, 70, '...')); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><code class="svc-slug"><?php echo htmlspecialchars($cat['slug']); ?></code></td>
                            <td><span class="svc-count-pill"><?php echo (int) $cat['services_count']; ?></span></td>
                            <td><?php echo (int) $cat['display_order']; ?></td>
                            <td>
                                <span class="svc-badge <?php echo ! empty($cat['is_active']) ? 'is-active' : 'is-inactive'; ?>">
                                    <span class="svc-dot"></span> <?php echo ! empty($cat['is_active']) ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td>
                                <div class="svc-row-actions">
                                    <a href="service_categories.php?action=edit&id=<?php echo (int) $cat['id']; ?>" class="svc-icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="bulk_action" value="toggle">
                                        <input type="hidden" name="id" value="<?php echo (int) $cat['id']; ?>">
                                        <button type="submit" class="svc-icon-btn" title="<?php echo ! empty($cat['is_active']) ? 'Deactivate' : 'Activate'; ?>"><i class="fas <?php echo ! empty($cat['is_active']) ? 'fa-eye-slash' : 'fa-eye'; ?>"></i></button>
                                    </form>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this category? This cannot be undone.');">
                                        <input type="hidden" name="bulk_action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int) $cat['id']; ?>">
                                        <button type="submit" class="svc-icon-btn is-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add / Edit Category Modal -->
    <div class="svc-modal-overlay<?php echo $openCatModal ? ' is-open' : ''; ?>" id="catModal" role="dialog" aria-modal="true">
        <div class="svc-modal">
            <div class="svc-modal-head">
                <h2><i class="fas fa-layer-group"></i> <?php echo $edit_cat ? 'Edit Category' : 'Add New Category'; ?></h2>
                <a href="service_categories.php" class="svc-modal-close" title="Close"><i class="fas fa-xmark"></i></a>
            </div>
            <div class="svc-modal-body">
                <?php if ($error): ?>
                <div class="svc-alert is-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" action="service_categories.php<?php echo $edit_cat ? '?action=edit&id=' . (int) $edit_cat['id'] : '?action=add'; ?>">
                    <div class="svc-field">
                        <label class="input-label" for="cat_name">Category Name *</label>
                        <input type="text" id="cat_name" name="name" class="corona-input" required maxlength="255" placeholder="e.g. Web Development" value="<?php echo htmlspecialchars($form['name']); ?>">
                    </div>

                    <div class="svc-field">
                        <label class="input-label" for="cat_slug">Slug (optional)</label>
                        <input type="text" id="cat_slug" name="slug" class="corona-input" maxlength="255" placeholder="Auto-generated from name" value="<?php echo htmlspecialchars($form['slug']); ?>">
                    </div>

                    <div class="svc-field">
                        <label class="input-label" for="cat_description">Description</label>
                        <textarea id="cat_description" name="description" class="corona-input" rows="3" placeholder="Short description of this category..."><?php echo htmlspecialchars($form['description']); ?></textarea>
                    </div>

                    <div class="svc-field">
                        <label class="input-label" for="cat_icon">Font Awesome Icon</label>
                        <div class="svc-icon-row">
                            <input type="text" id="cat_icon" name="icon" class="corona-input" maxlength="100" placeholder="fa-briefcase" value="<?php echo htmlspecialchars($form['icon']); ?>">
                            <button type="button" class="svc-icon-preview" id="catIconPreview" data-icon-picker data-icon-input="cat_icon" title="Click to choose icon"><i class="<?php echo htmlspecialchars(fa_icon($form['icon'], 'fas fa-briefcase')); ?>"></i></button>
                        </div>
                        <small class="svc-hint">Click the icon box to choose from the icon library, or type a class like fa-code, fa-palette.</small>
                    </div>

                    <div class="svc-field">
                        <label class="input-label" for="cat_image_file">Category Image</label>
                        <div class="svc-media" data-media-field data-media-mode="single" data-media-id="cat_image" data-media-base="<?php echo htmlspecialchars(SITE_URL . '/'); ?>">
                            <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($form['image']); ?>" data-media-existing>
                            <input type="file" id="cat_image_file" name="image_file" accept="image/jpeg,image/png,image/webp,image/gif" class="svc-media-file" data-media-input>
                            <div class="svc-dropzone" data-media-dropzone tabindex="0" role="button" aria-label="Upload category image">
                                <i class="fas fa-cloud-arrow-up"></i>
                                <div>
                                    <strong>Drag &amp; drop image here</strong>
                                    <span>Click to browse, paste (Ctrl+V), or pick from File Manager</span>
                                </div>
                            </div>
                            <div class="svc-media-actions">
                                <button type="button" class="svc-media-btn" data-media-browse><i class="fas fa-upload"></i> Local Upload</button>
                                <button type="button" class="svc-media-btn" data-media-fm><i class="fas fa-folder-open"></i> File Manager</button>
                                <button type="button" class="svc-media-btn is-danger" data-media-clear><i class="fas fa-xmark"></i> Remove</button>
                            </div>
                            <div class="svc-media-preview" data-media-preview></div>
                            <div class="svc-media-msg" data-media-msg style="display:none;"></div>
                            <div class="svc-or"><span>or use image URL</span></div>
                            <input type="text" name="image_url" class="corona-input" placeholder="https://example.com/image.jpg" value="" data-media-url>
                            <small class="svc-hint">JPG, PNG, WEBP or GIF, up to 5MB.</small>
                        </div>
                    </div>

                    <div class="svc-two-col">
                        <div class="svc-field">
                            <label class="input-label" for="cat_order">Display Order</label>
                            <input type="number" id="cat_order" name="display_order" class="corona-input" value="<?php echo (int) $form['display_order']; ?>">
                        </div>
                        <div class="svc-field">
                            <label class="input-label">Status</label>
                            <label class="svc-switch">
                                <input type="checkbox" name="is_active" value="1" <?php echo $form['is_active'] ? 'checked' : ''; ?>>
                                <span>Active (visible on website)</span>
                            </label>
                        </div>
                    </div>

                    <div class="svc-form-actions">
                        <button type="submit" name="save_category" value="1" class="corona-btn corona-btn-primary"><i class="fas fa-floppy-disk"></i> <?php echo $edit_cat ? 'Update Category' : 'Save Category'; ?></button>
                        <a href="service_categories.php" class="corona-btn corona-btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var iconInput = document.getElementById('cat_icon');
    var iconPreview = document.querySelector('#catIconPreview i');
    if (iconInput && iconPreview) {
        iconInput.addEventListener('input', function () {
            var val = iconInput.value.trim();
            if (val === '') { val = 'fa-briefcase'; }
            if (val.indexOf('fas ') === -1 && val.indexOf('fab ') === -1 && val.indexOf('far ') === -1) {
                val = 'fas ' + val;
            }
            iconPreview.className = val;
        });
    }

    var modal = document.getElementById('catModal');
    if (modal) {
        if (modal.classList.contains('is-open')) {
            document.body.style.overflow = 'hidden';
        }
        modal.addEventListener('click', function (e) {
            if (e.target === modal) { window.location.href = 'service_categories.php'; }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal.classList.contains('is-open')) {
                window.location.href = 'service_categories.php';
            }
        });
    }
})();
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
