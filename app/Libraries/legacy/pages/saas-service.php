<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

require_once dirname(__DIR__) . '/models/SaasService.php';
$saasServiceModel = new SaasService();

$page_title = "SaaS Service";
$current_page = "saas-service.php";

$message = '';
$error = '';

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$edit_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$normalizeUrl = static function (string $url): string {
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    if (!preg_match('#^https?://#i', $url)) {
        $url = 'https://' . ltrim($url, '/');
    }
    return $url;
};

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_saas_service'])) {
    $title = trim((string) ($_POST['title'] ?? ''));
    $websiteUrl = $normalizeUrl((string) ($_POST['website_url'] ?? ''));
    $shortDescription = trim((string) ($_POST['short_description'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $category = trim((string) ($_POST['category'] ?? ''));
    $priceLabel = trim((string) ($_POST['price_label'] ?? ''));
    $icon = trim((string) ($_POST['icon'] ?? ''));
    if ($icon === '') {
        $icon = 'fas fa-rocket';
    }
    $image = trim((string) ($_POST['image'] ?? ''));
    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
    $displayOrder = (int) ($_POST['display_order'] ?? 0);

    if ($title === '') {
        $error = 'SaaS Service title is required.';
    } elseif ($websiteUrl === '' || !filter_var($websiteUrl, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $websiteUrl)) {
        $error = 'Please enter a valid website URL (e.g. https://school.example.com).';
    } elseif (mb_strlen($shortDescription) > 500) {
        $error = 'Short description must be 500 characters or fewer.';
    }

    if ($error === '') {
        try {
            $data = [
                'title' => $title,
                'slug' => $saasServiceModel->generateSlug($title, $edit_id),
                'short_description' => $shortDescription,
                'description' => $description,
                'category' => $category,
                'price_label' => $priceLabel,
                'icon' => $icon,
                'image' => $image !== '' ? $image : null,
                'website_url' => $websiteUrl,
                'status' => $status,
                'display_order' => $displayOrder,
            ];

            if ($edit_id > 0) {
                if ($saasServiceModel->updateSaasService($edit_id, $data)) {
                    $message = "SaaS Service updated successfully!";
                    $action = 'list';
                } else {
                    $error = "Failed to update SaaS Service.";
                }
            } else {
                if ($saasServiceModel->createSaasService($data)) {
                    $message = "SaaS Service added successfully!";
                    $action = 'list';
                } else {
                    $error = "Failed to add SaaS Service.";
                }
            }
        } catch (\Throwable $e) {
            $error = "Failed to save SaaS Service. Please check the details and try again.";
        }
    }
}

// Handle Delete
if ($action === 'delete' && $edit_id > 0) {
    if ($saasServiceModel->deleteSaasService($edit_id)) {
        $message = "SaaS Service deleted successfully!";
    } else {
        $error = "Failed to delete SaaS Service.";
    }
    $action = 'list';
}

// Handle Status Toggle
if ($action === 'toggle' && $edit_id > 0) {
    if ($saasServiceModel->toggleActive($edit_id)) {
        $message = "Status updated successfully!";
    } else {
        $error = "Failed to update status.";
    }
    $action = 'list';
}

$saasServiceList = $saasServiceModel->getAllSaasServices();
$editItem = ($action === 'edit' && $edit_id > 0) ? $saasServiceModel->getSaasServiceById($edit_id) : null;
if ($action === 'edit' && !$editItem) {
    $error = "SaaS Service item not found.";
    $action = 'list';
}

$posted = ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_saas_service']));
$form = [
    'title' => $posted ? trim((string) ($_POST['title'] ?? '')) : (string) ($editItem['title'] ?? ''),
    'website_url' => $posted ? trim((string) ($_POST['website_url'] ?? '')) : (string) ($editItem['website_url'] ?? ''),
    'short_description' => $posted ? trim((string) ($_POST['short_description'] ?? '')) : (string) ($editItem['short_description'] ?? ''),
    'description' => $posted ? trim((string) ($_POST['description'] ?? '')) : (string) ($editItem['description'] ?? ''),
    'category' => $posted ? trim((string) ($_POST['category'] ?? '')) : (string) ($editItem['category'] ?? ''),
    'price_label' => $posted ? trim((string) ($_POST['price_label'] ?? '')) : (string) ($editItem['price_label'] ?? ''),
    'icon' => $posted ? trim((string) ($_POST['icon'] ?? '')) : (string) ($editItem['icon'] ?? 'fas fa-rocket'),
    'image' => $posted ? trim((string) ($_POST['image'] ?? '')) : (string) ($editItem['image'] ?? ''),
    'status' => $posted ? (($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active') : (($editItem['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active'),
    'display_order' => $posted ? (int) ($_POST['display_order'] ?? 0) : (int) ($editItem['display_order'] ?? 0),
];
if (trim($form['icon']) === '') {
    $form['icon'] = 'fas fa-rocket';
}

// Stats
$totalSaasServices = count($saasServiceList);
$activeSaasServices = 0;
$inactiveSaasServices = 0;
$categorySet = [];
foreach ($saasServiceList as $item) {
    if (($item['status'] ?? '') === 'active') {
        $activeSaasServices++;
    } else {
        $inactiveSaasServices++;
    }
    $cat = trim((string) ($item['category'] ?? ''));
    if ($cat !== '') {
        $categorySet[$cat] = true;
    }
}
$totalCategories = count($categorySet);

$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$editing = ($action === 'add' || $action === 'edit');

$normalizeIcon = static function (string $icon): string {
    $icon = trim($icon);
    if ($icon === '') {
        return 'fas fa-rocket';
    }
    if (!str_contains($icon, 'fas ') && !str_contains($icon, 'fab ') && !str_contains($icon, 'far ')) {
        return 'fas ' . $icon;
    }
    return $icon;
};

$imageSrc = static function (?string $path): string {
    $path = trim((string) $path);
    if ($path === '') {
        return '';
    }
    if (preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, 'data:') || str_starts_with($path, '/')) {
        return $path;
    }
    return SITE_URL . '/' . ltrim($path, '/');
};

require_once dirname(__DIR__) . '/includes/header.php';
?>
<link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/saas-service-admin.css?v=<?php echo time(); ?>">

<div class="main-content">
    <div class="sw-page">
        <div class="sw-head">
            <div>
                <div class="sw-eyebrow"><?php echo $editing ? 'SaaS Service / Editor' : 'SaaS Service'; ?></div>
                <h1 class="sw-title"><?php echo $action === 'add' ? 'Add New SaaS Service' : ($action === 'edit' ? 'Edit SaaS Service' : 'SaaS Service'); ?></h1>
                <p class="sw-subtitle"><?php echo $action === 'add'
                    ? 'Add an external SaaS or subscription service with its website URL. Visitors will be redirected directly to that website.'
                    : ($action === 'edit'
                        ? 'Update the SaaS Service details, display settings and external website URL.'
                        : 'Manage your external SaaS and subscription services (e.g. School Management System, ISP Management System). Each item redirects directly to its website.'); ?></p>
            </div>
            <div class="sw-head-actions">
                <?php if ($editing): ?>
                    <a href="saas-service.php" class="sw-btn sw-btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to SaaS Service List
                    </a>
                <?php else: ?>
                    <a href="<?php echo SITE_URL; ?>/saas-service" target="_blank" rel="noopener" class="sw-btn sw-btn-secondary">
                        <i class="fas fa-external-link-alt"></i> View Frontend Page
                    </a>
                    <a href="?action=add" class="sw-btn sw-btn-primary">
                        <i class="fas fa-plus"></i> Add New SaaS Service
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="sw-alert is-success">
                <i class="fas fa-check-circle"></i>
                <span><?php echo $h($message); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="sw-alert is-error">
                <i class="fas fa-exclamation-triangle"></i>
                <span><?php echo $h($error); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($editing): ?>
            <form method="POST" class="sw-form-grid">
                <div class="corona-card sw-card">
                    <div class="sw-card-head">
                        <h2><i class="fas fa-cube"></i> SaaS Service Details</h2>
                    </div>

                    <div class="sw-field">
                        <label for="sw_title">SaaS Service Title <span class="sw-req">*</span></label>
                        <input type="text" id="sw_title" name="title" required value="<?php echo $h($form['title']); ?>" placeholder="e.g. School Management System">
                    </div>

                    <div class="sw-field">
                        <label for="sw_website_url">Website URL <span class="sw-req">*</span></label>
                        <input type="text" id="sw_website_url" name="website_url" required value="<?php echo $h($form['website_url']); ?>" placeholder="https://school.example.com">
                        <span class="sw-hint">Direct link to the SaaS Service website. Clicking this service on the frontend or user panel will open this URL in a new tab.</span>
                    </div>

                    <div class="sw-field">
                        <label for="sw_short_description">Short Description</label>
                        <textarea id="sw_short_description" name="short_description" rows="2" maxlength="500" placeholder="One or two lines describing the SaaS Service..."><?php echo $h($form['short_description']); ?></textarea>
                        <span class="sw-hint">Shown on the SaaS Service card (max 500 characters).</span>
                    </div>

                    <div class="sw-field">
                        <label for="sw_description">Description</label>
                        <textarea id="sw_description" name="description" rows="6" placeholder="Detailed description of features, modules and benefits..."><?php echo $h($form['description']); ?></textarea>
                    </div>

                    <div class="sw-two-col">
                        <div class="sw-field">
                            <label for="sw_category">Category</label>
                            <input type="text" id="sw_category" name="category" value="<?php echo $h($form['category']); ?>" placeholder="e.g. Education, ISP, Business">
                            <span class="sw-hint">Used to group SaaS Service on the listing pages.</span>
                        </div>
                        <div class="sw-field">
                            <label for="sw_price_label">Plan / Price Label</label>
                            <input type="text" id="sw_price_label" name="price_label" value="<?php echo $h($form['price_label']); ?>" placeholder="e.g. Subscription, SaaS, From ৳500/mo">
                            <span class="sw-hint">Optional badge text shown on the card.</span>
                        </div>
                    </div>
                </div>

                <div class="sw-form-side">
                    <div class="corona-card sw-card">
                        <div class="sw-card-head">
                            <h2><i class="fas fa-sliders"></i> Display Settings</h2>
                        </div>

                        <div class="sw-field">
                            <label for="sw_status">Status</label>
                            <select name="status" id="sw_status">
                                <option value="active" <?php echo $form['status'] === 'active' ? 'selected' : ''; ?>>Active (Visible)</option>
                                <option value="inactive" <?php echo $form['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive (Hidden)</option>
                            </select>
                        </div>

                        <div class="sw-field">
                            <label for="sw_display_order">Display Order</label>
                            <input type="number" id="sw_display_order" name="display_order" value="<?php echo (int) $form['display_order']; ?>" step="1">
                            <span class="sw-hint">Lower numbers appear first.</span>
                        </div>

                        <div class="sw-field">
                            <label for="sw_icon">Icon Class</label>
                            <input type="text" id="sw_icon" name="icon" value="<?php echo $h($form['icon']); ?>" placeholder="fas fa-rocket" oninput="previewSaasServiceIcon(this.value)">
                            <span class="sw-hint">Font Awesome icon class, e.g. <code>fas fa-school</code>, <code>fas fa-wifi</code>, <code>fas fa-rocket</code>.</span>
                            <div class="sw-img-preview" style="margin-top:10px; margin-bottom:0;">
                                <span class="sw-icon-preview" id="swIconPreview"><i class="<?php echo $h($normalizeIcon($form['icon'])); ?>"></i></span>
                                <span class="sw-hint" style="margin:0;">Icon preview</span>
                            </div>
                        </div>

                        <div class="sw-field">
                            <label for="sw_image">Image URL</label>
                            <input type="text" id="sw_image" name="image" value="<?php echo $h($form['image']); ?>" placeholder="https://... or uploads/saas-service.png" oninput="previewSaasServiceImage(this.value)">
                            <span class="sw-hint">Optional cover image URL. If empty, the icon is shown instead.</span>
                        </div>

                        <div class="sw-img-preview" id="swImagePreview"<?php echo $form['image'] !== '' ? '' : ' style="display:none;"'; ?>>
                            <img src="<?php echo $h($imageSrc($form['image'])); ?>" alt="SaaS Service image preview" id="swImagePreviewImg">
                            <span class="sw-hint" style="margin:0;">Image preview</span>
                        </div>

                        <div class="sw-form-actions">
                            <button type="submit" name="save_saas_service" class="sw-btn sw-btn-primary sw-btn-block">
                                <i class="fas fa-floppy-disk"></i> <?php echo $editItem ? 'Update SaaS Service' : 'Add SaaS Service'; ?>
                            </button>
                            <a href="saas-service.php" class="sw-btn sw-btn-secondary sw-btn-block">
                                <i class="fas fa-xmark"></i> Cancel
                            </a>
                        </div>
                    </div>
                </div>
            </form>

            <script>
            function previewSaasServiceImage(value) {
                var box = document.getElementById('swImagePreview');
                var img = document.getElementById('swImagePreviewImg');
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
            function previewSaasServiceIcon(value) {
                var box = document.getElementById('swIconPreview');
                if (!box) return;
                var icon = (value || '').trim() || 'fas fa-rocket';
                if (icon.indexOf('fas ') === -1 && icon.indexOf('fab ') === -1 && icon.indexOf('far ') === -1) {
                    icon = 'fas ' + icon;
                }
                box.innerHTML = '<i class="' + icon.replace(/"/g, '') + '"></i>';
            }
            </script>
        <?php else: ?>
            <div class="sw-stats">
                <div class="corona-card sw-stat">
                    <div class="sw-stat-icon"><i class="fas fa-cubes"></i></div>
                    <div>
                        <div class="sw-stat-num"><?php echo $totalSaasServices; ?></div>
                        <div class="sw-stat-label">Total SaaS Service</div>
                    </div>
                </div>
                <div class="corona-card sw-stat is-success">
                    <div class="sw-stat-icon"><i class="fas fa-circle-check"></i></div>
                    <div>
                        <div class="sw-stat-num"><?php echo $activeSaasServices; ?></div>
                        <div class="sw-stat-label">Active</div>
                    </div>
                </div>
                <div class="corona-card sw-stat is-muted">
                    <div class="sw-stat-icon"><i class="fas fa-circle-pause"></i></div>
                    <div>
                        <div class="sw-stat-num"><?php echo $inactiveSaasServices; ?></div>
                        <div class="sw-stat-label">Inactive</div>
                    </div>
                </div>
                <div class="corona-card sw-stat is-accent">
                    <div class="sw-stat-icon"><i class="fas fa-layer-group"></i></div>
                    <div>
                        <div class="sw-stat-num"><?php echo $totalCategories; ?></div>
                        <div class="sw-stat-label">Categories</div>
                    </div>
                </div>
            </div>

            <div class="sw-notice">
                <i class="fas fa-circle-info"></i>
                <div>
                    <strong>Direct external redirect:</strong> Add your external SaaS / subscription service (e.g. School Management System, ISP Management System) with its website URL. Active items are shown on the <a href="<?php echo SITE_URL; ?>/saas-service" target="_blank" rel="noopener" style="color:var(--primary);font-weight:700;">frontend SaaS Service page</a> and the <a href="<?php echo SITE_URL; ?>/user/saas-service" target="_blank" rel="noopener" style="color:var(--primary);font-weight:700;">user panel</a>, and open the website URL directly in a new tab.
                </div>
            </div>

            <div class="corona-card sw-toolbar">
                <div class="sw-search">
                    <i class="fas fa-search"></i>
                    <input type="text" id="saasServiceSearchInput" placeholder="Search SaaS Service..." oninput="filterSaasServiceTable(this.value)" autocomplete="off">
                </div>
                <div class="sw-toolbar-actions">
                    <a href="?action=add" class="sw-btn sw-btn-primary sw-btn-sm">
                        <i class="fas fa-plus"></i> Add New SaaS Service
                    </a>
                </div>
            </div>

            <div class="corona-card sw-card">
                <div class="sw-card-head">
                    <h2><i class="fas fa-rocket"></i> SaaS Service List <span class="sw-count-pill" id="saasServiceVisibleCount"><?php echo $totalSaasServices; ?></span></h2>
                    <span class="sw-head-meta"><i class="fas fa-globe"></i> External website links</span>
                </div>
                <div class="sw-table-wrap">
                    <table class="admin-table" id="saasServiceTable">
                        <thead>
                            <tr>
                                <th>Preview</th>
                                <th>SaaS Service</th>
                                <th>Website URL</th>
                                <th>Status</th>
                                <th>Order</th>
                                <th style="text-align:right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($saasServiceList)): ?>
                            <tr>
                                <td colspan="6">
                                    <div class="sw-empty">
                                        <i class="fas fa-rocket"></i>
                                        <h3>No SaaS Service added yet</h3>
                                        <p>Add your first external SaaS or subscription service with its website URL. It will appear on the frontend and user panel instantly.</p>
                                        <div class="sw-empty-actions">
                                            <a href="?action=add" class="sw-btn sw-btn-primary sw-btn-sm">
                                                <i class="fas fa-plus"></i> Add New SaaS Service
                                            </a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($saasServiceList as $item):
                                    $itemImage = $imageSrc($item['image'] ?? '');
                                    $itemIcon = $normalizeIcon((string) ($item['icon'] ?? ''));
                                    $itemStatus = ($item['status'] ?? 'active') === 'active' ? 'active' : 'inactive';
                                    $itemUrl = (string) ($item['website_url'] ?? '');
                                    $itemCat = trim((string) ($item['category'] ?? ''));
                                    $itemPrice = trim((string) ($item['price_label'] ?? ''));
                                ?>
                                <tr>
                                    <td>
                                        <span class="sw-item-thumb">
                                            <?php if ($itemImage !== ''): ?>
                                                <img src="<?php echo $h($itemImage); ?>" alt="">
                                            <?php else: ?>
                                                <i class="<?php echo $h($itemIcon); ?>"></i>
                                            <?php endif; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="sw-item-cell">
                                            <div style="min-width:0;">
                                                <div class="sw-item-title"><?php echo $h($item['title'] ?? ''); ?></div>
                                                <?php if (!empty($item['short_description'])): ?>
                                                    <div class="sw-item-desc"><?php echo $h($item['short_description']); ?></div>
                                                <?php endif; ?>
                                                <div class="sw-item-meta">
                                                    <?php if ($itemCat !== ''): ?>
                                                        <span class="sw-cat-pill"><i class="fas fa-folder"></i> <?php echo $h($itemCat); ?></span>
                                                    <?php endif; ?>
                                                    <?php if ($itemPrice !== ''): ?>
                                                        <span class="sw-slug"><?php echo $h($itemPrice); ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="<?php echo $h($itemUrl); ?>" target="_blank" rel="noopener" class="sw-url" title="<?php echo $h($itemUrl); ?>">
                                            <i class="fas fa-external-link-alt"></i> <span><?php echo $h($itemUrl); ?></span>
                                        </a>
                                    </td>
                                    <td>
                                        <span class="sw-badge <?php echo $itemStatus === 'active' ? 'is-active' : 'is-inactive'; ?>">
                                            <span class="sw-dot"></span> <?php echo $itemStatus === 'active' ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="sw-order-num"><?php echo (int) ($item['display_order'] ?? 0); ?></span>
                                    </td>
                                    <td>
                                        <div class="sw-row-actions">
                                            <a href="<?php echo $h($itemUrl); ?>" target="_blank" rel="noopener" class="sw-icon-btn is-success" title="Open Website"><i class="fas fa-external-link-alt"></i></a>
                                            <a href="?action=toggle&id=<?php echo (int) $item['id']; ?>" class="sw-icon-btn" title="<?php echo $itemStatus === 'active' ? 'Deactivate' : 'Activate'; ?>"><i class="fas <?php echo $itemStatus === 'active' ? 'fa-toggle-on' : 'fa-toggle-off'; ?>"></i></a>
                                            <a href="?action=edit&id=<?php echo (int) $item['id']; ?>" class="sw-icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
                                            <a href="?action=delete&id=<?php echo (int) $item['id']; ?>" class="sw-icon-btn is-danger" title="Delete" onclick="return confirm('Delete this SaaS Service? This cannot be undone.')"><i class="fas fa-trash"></i></a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <script>
            function filterSaasServiceTable(query) {
                const q = (query || '').trim().toLowerCase();
                const rows = document.querySelectorAll('#saasServiceTable tbody tr');
                let visible = 0;
                rows.forEach(row => {
                    if (row.querySelector('td[colspan]')) return;
                    const text = row.textContent.toLowerCase();
                    const match = text.includes(q);
                    row.style.display = match ? '' : 'none';
                    if (match) visible++;
                });
                const countEl = document.getElementById('saasServiceVisibleCount');
                if (countEl) countEl.textContent = visible;
            }
            </script>
        <?php endif; ?>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
