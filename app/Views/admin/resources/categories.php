<?php
/**
 * Admin - Resource Categories management.
 *
 * @var array $categories
 * @var array|null $editCat
 * @var string $message
 * @var string $error
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$ec = is_array($editCat ?? null) ? $editCat : null;
?>
<link rel="stylesheet" href="<?= asset_url('assets/css/admin-orders.css') ?>">

<div class="main-content ao-page">
    <div class="ao-header">
        <div>
            <p class="ao-eyebrow">Catalog // Resources</p>
            <h1>Resource Categories</h1>
            <p class="ao-subtitle">Add, edit or remove categories shown in the Resources marketplace and admin form.</p>
        </div>
        <div class="ao-actions">
            <a href="<?= $h(site_url('admin/resources')) ?>" class="ao-btn ghost"><i class="fas fa-arrow-left"></i> All Resources</a>
        </div>
    </div>

    <?php if (($message ?? '') !== ''): ?>
    <div class="ao-alert success"><i class="fas fa-circle-check"></i> <?= $h($message) ?></div>
    <?php endif; ?>
    <?php if (($error ?? '') !== ''): ?>
    <div class="ao-alert error"><i class="fas fa-circle-exclamation"></i> <?= $h($error) ?></div>
    <?php endif; ?>

    <div class="ao-card" style="margin-bottom:20px;">
        <div class="ao-card-head">
            <h2><i class="fas <?= $ec ? 'fa-edit' : 'fa-plus-circle' ?>" style="color:#6366f1;"></i> <?= $ec ? 'Edit Category' : 'Add Category' ?></h2>
        </div>
        <form method="POST" action="<?= $h(site_url('admin/resources/categories')) ?>" class="ao-form" style="padding:0 20px 20px;">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) ($ec['id'] ?? 0) ?>">
            <div style="display:grid; grid-template-columns: 2fr 1.5fr 0.8fr auto; gap:12px; align-items:end;">
                <div>
                    <label>Category Name *</label>
                    <input type="text" name="name" required maxlength="120" placeholder="e.g. Scripts, Templates, Plugins" value="<?= $h($ec['name'] ?? '') ?>">
                </div>
                <div>
                    <label>Icon Class</label>
                    <input type="text" name="icon" maxlength="80" placeholder="fas fa-folder" value="<?= $h($ec['icon'] ?? 'fas fa-folder') ?>">
                </div>
                <div>
                    <label>Order</label>
                    <input type="number" name="display_order" value="<?= (int) ($ec['display_order'] ?? 0) ?>">
                </div>
                <label style="display:inline-flex; align-items:center; gap:6px; margin-bottom:10px; text-transform:none; letter-spacing:0; cursor:pointer;">
                    <input type="checkbox" name="is_active" value="1" <?= ! $ec || ! empty($ec['is_active']) ? 'checked' : '' ?> style="width:auto;"> Active
                </label>
            </div>
            <div class="ao-actions" style="margin-top:14px;">
                <button type="submit" class="ao-btn primary"><i class="fas fa-save"></i> <?= $ec ? 'Update Category' : 'Add Category' ?></button>
                <?php if ($ec): ?>
                <a href="<?= $h(site_url('admin/resources/categories')) ?>" class="ao-btn ghost">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="ao-card">
        <div class="ao-table-wrap">
            <table class="ao-table">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Slug</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categories)): ?>
                    <tr>
                        <td colspan="5">
                            <div class="ao-empty">
                                <i class="fas fa-folder-open"></i>
                                <strong>No resource categories yet</strong>
                                <span>Add your first category above.</span>
                            </div>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($categories as $c): ?>
                    <tr>
                        <td><i class="<?= $h($c['icon'] ?: 'fas fa-folder') ?>" style="color:#6366f1; margin-right:6px;"></i> <strong><?= $h($c['name']) ?></strong></td>
                        <td class="ao-muted"><?= $h($c['slug']) ?></td>
                        <td><?= (int) $c['display_order'] ?></td>
                        <td><span class="ao-badge <?= ! empty($c['is_active']) ? 'success' : 'muted' ?>"><?= ! empty($c['is_active']) ? 'Active' : 'Inactive' ?></span></td>
                        <td style="text-align:right; white-space:nowrap;">
                            <a href="<?= $h(site_url('admin/resources/categories?edit=' . (int) $c['id'])) ?>" class="ao-btn ghost" style="padding:5px 10px; font-size:12px;"><i class="fas fa-edit"></i> Edit</a>
                            <form method="POST" action="<?= $h(site_url('admin/resources/categories/delete/' . (int) $c['id'])) ?>" style="display:inline;" onsubmit="return confirm('Delete category <?= $h(addslashes((string) $c['name'])) ?>?');">
                                <?= csrf_field() ?>
                                <button type="submit" class="ao-btn danger" style="padding:5px 10px; font-size:12px;"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
