<?php
/**
 * Admin - Add / Edit Resource form.
 *
 * @var array $resource
 * @var bool $isEdit
 * @var string $error
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$r = $resource ?? [];
$isEdit = ! empty($isEdit);
$action = $isEdit ? site_url('admin/resources/edit/' . (int) ($r['id'] ?? 0)) : site_url('admin/resources/create');
?>
<link rel="stylesheet" href="<?= asset_url('assets/css/admin-orders.css') ?>">
<link rel="stylesheet" href="<?= asset_url('assets/css/media-uploader.css') ?>">

<div class="main-content ao-page">
    <div class="ao-header">
        <div>
            <p class="ao-eyebrow">Catalog // <?= $isEdit ? 'Edit Resource' : 'New Resource' ?></p>
            <h1><?= $isEdit ? 'Edit Resource' : 'Add Resource' ?></h1>
            <p class="ao-subtitle">Set pricing, description, images and whether buyers receive an auto-generated license key.</p>
        </div>
        <a href="<?= $h(site_url('admin/resources')) ?>" class="ao-btn ghost"><i class="fas fa-arrow-left"></i> All Resources</a>
    </div>

    <?php if ($error !== ''): ?>
    <div class="ao-alert error"><i class="fas fa-circle-exclamation"></i> <?= $h($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="<?= $h($action) ?>" enctype="multipart/form-data" class="ao-form">
        <?= csrf_field() ?>

        <div class="ao-card">
            <div class="ao-card-head">
                <h2><i class="fas fa-circle-info" style="color:#6366f1;"></i> Resource Details</h2>
            </div>
            <div style="padding: 0 20px 20px; display:flex; flex-direction:column; gap:14px;">
                <div>
                    <label>Title *</label>
                    <input type="text" name="title" value="<?= $h($r['title'] ?? '') ?>" placeholder="e.g. Premium Dashboard UI Kit" required maxlength="200">
                </div>
                <div style="display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap:12px;">
                    <div>
                        <label>Slug (optional)</label>
                        <input type="text" name="slug" value="<?= $h($r['slug'] ?? '') ?>" placeholder="auto-generated from title">
                    </div>
                    <div>
                        <label style="display:flex; justify-content:space-between; align-items:center;">
                            <span>Category</span>
                            <a href="<?= $h(site_url('admin/resources/categories')) ?>" style="font-size:11px; color:#6366f1; text-decoration:none;"><i class="fas fa-folder-plus"></i> Manage Categories</a>
                        </label>
                        <?php $catList = resource_categories(); $curCat = (string) ($r['category'] ?? 'General'); ?>
                        <select name="category">
                            <?php if ($catList === []): ?>
                                <option value="General" <?= $curCat === 'General' ? 'selected' : '' ?>>General</option>
                            <?php else: ?>
                                <?php if ($curCat !== '' && ! in_array($curCat, $catList, true)): ?>
                                    <option value="<?= $h($curCat) ?>" selected><?= $h($curCat) ?></option>
                                <?php endif; ?>
                                <?php foreach ($catList as $cat): ?>
                                    <option value="<?= $h($cat) ?>" <?= $curCat === $cat ? 'selected' : '' ?>><?= $h($cat) ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
                <div>
                    <label>Short Description</label>
                    <textarea name="short_description" rows="2" maxlength="500" placeholder="One or two lines shown on resource cards."><?= $h($r['short_description'] ?? '') ?></textarea>
                </div>
                <div>
                    <label>Full Description</label>
                    <textarea name="description" rows="7" placeholder="Detailed description of the resource..."><?= $h($r['description'] ?? '') ?></textarea>
                </div>
                <?php
                $featureLines = preg_split('/\r\n|\r|\n/', (string) ($r['features'] ?? '')) ?: [];
                $featureLines = array_values(array_filter(array_map('trim', $featureLines), static fn ($l) => $l !== ''));
                if ($featureLines === []) {
                    $featureLines = [''];
                }
                ?>
                <div>
                    <label>Features</label>
                    <div id="resourceFeatureList" style="display:flex; flex-direction:column; gap:8px;">
                        <?php foreach ($featureLines as $feat): ?>
                        <div class="resource-feature-row" style="display:flex; align-items:center; gap:8px;">
                            <input type="text" name="features[]" value="<?= $h($feat) ?>" placeholder="e.g. Responsive design" maxlength="200" style="flex:1; min-width:0;">
                            <button type="button" class="ao-icon-btn danger resource-feature-remove" title="Remove feature"><i class="fas fa-trash"></i></button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" id="resourceAddFeature" class="ao-btn ghost" style="margin-top:10px;"><i class="fas fa-plus"></i> Add Feature</button>
                    <div class="ao-muted" style="font-size:11px; margin-top:6px;">Add features one by one. Leave a field empty to skip it.</div>
                </div>
                <div style="display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap:12px;">
                    <div>
                        <label>Tags (comma separated)</label>
                        <input type="text" name="tags" value="<?= $h($r['tags'] ?? '') ?>" placeholder="ui, dashboard, tailwind">
                    </div>
                    <div>
                        <label>Demo URL</label>
                        <input type="text" name="demo_url" value="<?= $h($r['demo_url'] ?? '') ?>" placeholder="https://demo.example.com">
                    </div>
                </div>
                <div>
                    <label>Resource Link (Download URL)</label>
                    <input type="text" name="resource_url" value="<?= $h($r['resource_url'] ?? '') ?>" placeholder="https://drive.google.com/... or uploads/resources/package.zip" maxlength="1000">
                    <div class="ao-muted" style="font-size:11px; margin-top:6px;">Direct download link or file URL for this resource (Google Drive, Dropbox, or uploads/resources/...). Google Drive links are automatically converted to direct downloads.</div>
                </div>
                <div style="margin-top:16px; padding:16px 18px; border:1px solid rgba(99,102,241,0.28); border-radius:10px; background:rgba(99,102,241,0.05);">
                    <?php
                        $ghCfg       = function_exists('resource_github_config') ? resource_github_config() : [];
                        $ghConnected = ! empty($ghCfg['access_token']);
                        $ghRepos     = ($ghConnected && function_exists('resource_github_list_repos')) ? resource_github_list_repos() : [];
                        $curRepo     = trim((string) ($r['github_repo'] ?? ''));
                        $curRef      = trim((string) ($r['github_ref'] ?? 'main')) ?: 'main';
                        $repoInList  = false;
                        foreach ($ghRepos as $gr) {
                            if (($gr['full_name'] ?? '') === $curRepo) {
                                $repoInList = true;
                                break;
                            }
                        }
                    ?>
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;<?= $ghConnected ? ' margin-bottom:14px;' : '' ?>">
                        <div>
                            <div style="font-weight:700; font-size:0.88rem; color:#e2e8f0; display:flex; align-items:center; gap:7px;">
                                <i class="fab fa-github"></i> GitHub Repository
                                <?php if ($ghConnected): ?>
                                    <span style="font-size:0.7rem; font-weight:600; color:#34d399; background:rgba(16,185,129,0.14); border:1px solid rgba(16,185,129,0.3); padding:2px 8px; border-radius:999px;">
                                        Connected: @<?= $h($ghCfg['username'] ?: 'github') ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="ao-muted" style="font-size:0.75rem; margin-top:4px;">
                                <?php if ($ghConnected): ?>
                                    Select a repository from your connected GitHub account, or paste any external repo (<code>owner/repo</code> or full GitHub URL) manually below. Buyers download via a license-verified proxy URL (<code>/api/license/download</code>).
                                <?php else: ?>
                                    Paste any public GitHub repo (<code>owner/repo</code> or full URL) manually below, or connect your GitHub account to pick from your private/public repos.
                                <?php endif; ?>
                            </div>
                        </div>
                        <a href="<?= $h(site_url('admin/resources/github')) ?>" class="ao-btn <?= $ghConnected ? 'ghost' : 'primary' ?>" style="padding:7px 14px; font-size:0.78rem; white-space:nowrap;">
                            <i class="fab fa-github"></i> <?= $ghConnected ? 'Manage Connection' : 'Connect GitHub Account' ?>
                        </a>
                    </div>

                    <?php if ($ghConnected): ?>
                        <div style="margin-bottom:12px; display:flex; flex-direction:column; gap:6px; min-width:0;">
                            <label for="gh-repo-select" style="margin:0; font-size:0.72rem; font-weight:700; letter-spacing:0.06em; text-transform:uppercase; color:#94a3b8;">Quick Pick (Your Connected Repos)</label>
                            <select id="gh-repo-select" onchange="var inp=document.getElementById('gh-repo-input'); if(this.value){inp.value=this.value; var o=this.options[this.selectedIndex]; var b=o&&o.getAttribute('data-branch'); if(b){document.getElementById('gh-ref-input').value=b;}}" style="width:100%; display:block; box-sizing:border-box;">
                                <option value="">— Manual / External Repo (or choose from your repos) —</option>
                                <?php foreach ($ghRepos as $gr): ?>
                                    <option value="<?= $h($gr['full_name']) ?>" data-branch="<?= $h($gr['default_branch'] ?? 'main') ?>" <?= ($curRepo === ($gr['full_name'] ?? '')) ? 'selected' : '' ?>>
                                        <?= $h($gr['full_name']) ?> (<?= ! empty($gr['private']) ? 'Private' : 'Public' ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div style="display:grid; grid-template-columns:minmax(0,2fr) minmax(0,1fr); gap:14px; align-items:end;<?= $ghConnected ? '' : ' margin-top:14px;' ?>">
                        <div style="display:flex; flex-direction:column; gap:6px; min-width:0;">
                            <label for="gh-repo-input" style="margin:0; font-size:0.72rem; font-weight:700; letter-spacing:0.06em; text-transform:uppercase; color:#94a3b8;">Repository (<code>owner/repo</code> or URL)</label>
                            <input type="text" id="gh-repo-input" name="github_repo" value="<?= $h($curRepo) ?>" placeholder="owner/repo or https://github.com/owner/repo" oninput="var sel=document.getElementById('gh-repo-select'); if(sel && sel.value !== this.value.trim()){sel.value='';}" style="width:100%; display:block; box-sizing:border-box;">
                        </div>
                        <div style="display:flex; flex-direction:column; gap:6px; min-width:0;">
                            <label for="gh-ref-input" style="margin:0; font-size:0.72rem; font-weight:700; letter-spacing:0.06em; text-transform:uppercase; color:#94a3b8;">Branch / Tag</label>
                            <input type="text" id="gh-ref-input" name="github_ref" value="<?= $h($curRef) ?>" placeholder="main" maxlength="100" style="width:100%; display:block; box-sizing:border-box;">
                        </div>
                    </div>
                    <div class="ao-muted" style="font-size:11px; margin-top:8px;">
                        Leave Repository blank to use a manual Download URL. External public repos can be pasted directly (e.g. <code>https://github.com/username/repo</code>). Versions auto-sync from GitHub Releases or <code>version.txt</code>.
                    </div>
                </div>
            </div>
        </div>

        <div class="ao-card" style="margin-top:20px;">
            <div class="ao-card-head">
                <h2><i class="fas fa-image" style="color:#38bdf8;"></i> Image &amp; Pricing</h2>
            </div>
            <div style="padding: 0 20px 20px; display:flex; flex-direction:column; gap:14px;">
                <div>
                    <label>Resource Image</label>
                    <div class="svc-media" data-media-field data-media-mode="single" data-media-id="res_image" data-media-base="<?= $h(base_url('/')) ?>" data-media-fm-url="<?= $h(site_url('admin/pages/file_manager.php')) ?>">
                        <input type="hidden" name="existing_image" value="<?= $h($r['image'] ?? '') ?>" data-media-existing>
                        <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp,image/gif" class="svc-media-file" data-media-input>
                        <div class="svc-dropzone" data-media-dropzone tabindex="0" role="button" aria-label="Upload resource image">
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
                        <input type="text" name="image_url" value="" placeholder="https://... or uploads/resources/..." data-media-url>
                        <div class="ao-muted" style="font-size:11px; margin-top:6px;">JPG, PNG, WEBP or GIF, up to 5MB. Drag &amp; drop, paste with Ctrl+V, pick from File Manager, or use an image URL.</div>
                    </div>
                </div>
                <div>
                    <label>Gallery Images (Multiple)</label>
                    <?php
                    $galleryItems = $r['gallery'] ?? [];
                    if (! is_array($galleryItems)) {
                        $decodedGalleryItems = json_decode((string) $galleryItems, true);
                        $galleryItems = is_array($decodedGalleryItems) ? array_values(array_filter(array_map('strval', $decodedGalleryItems))) : [];
                    }
                    $galleryItems = array_values(array_filter(array_map('strval', $galleryItems)));
                    ?>
                    <div class="svc-media" data-media-field data-media-mode="gallery" data-media-id="res_gallery" data-media-base="<?= $h(base_url('/')) ?>" data-media-fm-url="<?= $h(site_url('admin/pages/file_manager.php')) ?>">
                        <input type="hidden" name="existing_gallery" value="<?= $h(json_encode($galleryItems, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>" data-media-gallery-existing>
                        <input type="file" name="gallery_files[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple class="svc-media-file" data-media-input>
                        <div class="svc-gallery-existing" data-media-gallery-list style="display:none;"></div>
                        <div class="svc-gallery-queue" data-media-gallery-queue style="display:none;"></div>
                        <div class="svc-dropzone" data-media-dropzone tabindex="0" role="button" aria-label="Upload gallery images">
                            <i class="fas fa-cloud-arrow-up"></i>
                            <div>
                                <strong>Drag &amp; drop multiple images here</strong>
                                <span>Click to browse, paste (Ctrl+V), or pick from File Manager (multiple allowed)</span>
                            </div>
                        </div>
                        <div class="svc-media-actions">
                            <button type="button" class="svc-media-btn" data-media-browse><i class="fas fa-upload"></i> Local Upload</button>
                            <button type="button" class="svc-media-btn" data-media-fm><i class="fas fa-folder-open"></i> File Manager</button>
                        </div>
                        <div class="svc-media-msg" data-media-msg style="display:none;"></div>
                        <div class="ao-muted" style="font-size:11px; margin-top:6px;">Upload multiple gallery images (JPG, PNG, WEBP, GIF, up to 5MB each, max 30). Use the arrows on each thumbnail to reorder or click the cross to remove.</div>
                    </div>
                </div>
                <div style="display:grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap:12px;">
                    <div>
                        <label>Price (BDT) *</label>
                        <input type="number" name="price" min="0" step="0.01" value="<?= $h($r['price'] ?? '0') ?>" required>
                        <div class="ao-muted" style="font-size:11px; margin-top:4px;">Set 0 for a free resource.</div>
                    </div>
                    <div>
                        <label>Version</label>
                        <input type="text" name="version" value="<?= $h($r['version'] ?? '1.0.0') ?>" placeholder="1.0.0">
                    </div>
                    <div>
                        <label>Display Order</label>
                        <input type="number" name="display_order" step="1" value="<?= (int) ($r['display_order'] ?? 0) ?>">
                        <div class="ao-muted" style="font-size:11px; margin-top:4px;">Lower number shows first.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="ao-card" style="margin-top:20px;">
            <div class="ao-card-head">
                <h2><i class="fas fa-key" style="color:#f59e0b;"></i> License Settings</h2>
            </div>
            <div style="padding: 0 20px 20px; display:flex; flex-direction:column; gap:14px;">
                <label style="display:inline-flex; align-items:center; gap:8px; text-transform:none; letter-spacing:0; font-size:0.86rem; margin:0; cursor:pointer;">
                    <input type="checkbox" name="license_enabled" value="1" <?= (int) ($r['license_enabled'] ?? 1) === 1 ? 'checked' : '' ?> style="width:auto;">
                    <span>Generate license key automatically when purchased (with license)</span>
                </label>
                <div class="ao-muted" style="font-size:0.78rem; line-height:1.6;">
                    When enabled, every paid order automatically receives a unique license key that buyers can activate and verify through the License API. When disabled, the resource is sold without a license key.
                </div>
                <div style="display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap:12px;">
                    <div>
                        <label>License Duration (days)</label>
                        <input type="number" name="license_days" min="0" step="1" value="<?= (int) ($r['license_days'] ?? 365) ?>">
                        <div class="ao-muted" style="font-size:11px; margin-top:4px;">0 = Lifetime license.</div>
                    </div>
                    <div>
                        <label>Max Activations (domains)</label>
                        <input type="number" name="max_activations" min="0" step="1" value="<?= (int) ($r['max_activations'] ?? 1) ?>">
                        <div class="ao-muted" style="font-size:11px; margin-top:4px;">0 = Unlimited domains.</div>
                    </div>
                </div>
                <div>
                    <label>Status</label>
                    <select name="status">
                        <option value="active" <?= ($r['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active (visible on site)</option>
                        <option value="inactive" <?= ($r['status'] ?? 'active') === 'inactive' ? 'selected' : '' ?>>Inactive (hidden)</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="ao-card" style="margin-top:20px;">
            <div class="ao-card-head">
                <h2><i class="fas fa-magnifying-glass-chart" style="color:#10b981;"></i> SEO Settings</h2>
            </div>
            <div style="padding: 0 20px 20px; display:flex; flex-direction:column; gap:14px;">
                <div>
                    <label>Meta Title</label>
                    <input type="text" name="meta_title" value="<?= $h($r['meta_title'] ?? '') ?>" maxlength="255" placeholder="Custom title shown in Google search (leave blank to use Resource Title)">
                </div>
                <div>
                    <label>Meta Description</label>
                    <textarea name="meta_description" rows="2" maxlength="500" placeholder="Short SEO summary (recommended 120–160 characters). Leave blank to auto-use Short Description."><?= $h($r['meta_description'] ?? '') ?></textarea>
                </div>
                <div style="display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap:12px;">
                    <div>
                        <label>Meta Keywords</label>
                        <input type="text" name="meta_keywords" value="<?= $h($r['meta_keywords'] ?? '') ?>" maxlength="500" placeholder="php script, dashboard, admin panel">
                    </div>
                    <div>
                        <label>Robots Meta</label>
                        <select name="meta_robots">
                            <?php $curRobots = (string) ($r['meta_robots'] ?? ''); ?>
                            <option value="" <?= $curRobots === '' ? 'selected' : '' ?>>Default (index, follow)</option>
                            <option value="index, follow" <?= $curRobots === 'index, follow' ? 'selected' : '' ?>>index, follow</option>
                            <option value="noindex, follow" <?= $curRobots === 'noindex, follow' ? 'selected' : '' ?>>noindex, follow</option>
                            <option value="noindex, nofollow" <?= $curRobots === 'noindex, nofollow' ? 'selected' : '' ?>>noindex, nofollow</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label>OG Image URL (optional)</label>
                    <input type="text" name="og_image" value="<?= $h($r['og_image'] ?? '') ?>" maxlength="500" placeholder="https://... (leave blank to use Resource Image)">
                </div>
            </div>
        </div>

        <div class="ao-actions" style="margin-top:20px;">
            <button type="submit" class="ao-btn primary"><i class="fas fa-floppy-disk"></i> <?= $isEdit ? 'Save Changes' : 'Create Resource' ?></button>
            <a href="<?= $h(site_url('admin/resources')) ?>" class="ao-btn ghost">Cancel</a>
        </div>
    </form>
</div>

<script src="<?= asset_url('admin/js/services-media.js') ?>"></script>
<script>
(function () {
    var list = document.getElementById('resourceFeatureList');
    var addBtn = document.getElementById('resourceAddFeature');
    if (!list || !addBtn) { return; }

    function bindRemove(btn) {
        btn.addEventListener('click', function () {
            var row = btn.closest('.resource-feature-row');
            if (!row) { return; }
            if (list.querySelectorAll('.resource-feature-row').length <= 1) {
                var input = row.querySelector('input');
                if (input) { input.value = ''; input.focus(); }
                return;
            }
            row.remove();
        });
    }

    list.querySelectorAll('.resource-feature-remove').forEach(bindRemove);

    addBtn.addEventListener('click', function () {
        var row = document.createElement('div');
        row.className = 'resource-feature-row';
        row.style.cssText = 'display:flex; align-items:center; gap:8px;';
        var input = document.createElement('input');
        input.type = 'text';
        input.name = 'features[]';
        input.placeholder = 'e.g. Responsive design';
        input.maxLength = 200;
        input.style.cssText = 'flex:1; min-width:0;';
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'ao-icon-btn danger resource-feature-remove';
        btn.title = 'Remove feature';
        btn.innerHTML = '<i class="fas fa-trash"></i>';
        bindRemove(btn);
        row.appendChild(input);
        row.appendChild(btn);
        list.appendChild(row);
        input.focus();
    });

    list.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && e.target && e.target.tagName === 'INPUT') {
            e.preventDefault();
            addBtn.click();
        }
    });
})();
</script>
