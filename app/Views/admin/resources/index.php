<?php
/**
 * Admin - Resource Management list.
 *
 * @var array $resources
 * @var array $stats
 * @var string $filter
 * @var string $search
 * @var string $message
 * @var string $error
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$filter = $filter ?? 'all';
$search = $search ?? '';
$stats  = is_array($stats ?? null) ? $stats : [];
$baseUrl = site_url('admin/resources');
$returnQuery = 'admin/resources?status=' . rawurlencode($filter) . ($search !== '' ? '&q=' . rawurlencode($search) : '');

$tabs = [
    'all'       => ['label' => 'All Resources', 'count' => (int) ($stats['total'] ?? 0)],
    'active'    => ['label' => 'Active', 'count' => (int) ($stats['active'] ?? 0)],
    'inactive'  => ['label' => 'Inactive', 'count' => (int) ($stats['inactive'] ?? 0)],
    'licensed'  => ['label' => 'With License', 'count' => (int) ($stats['licensed'] ?? 0)],
    'nolicense' => ['label' => 'No License', 'count' => max(0, (int) ($stats['total'] ?? 0) - (int) ($stats['licensed'] ?? 0))],
];
?>
<link rel="stylesheet" href="<?= asset_url('assets/css/admin-orders.css') ?>">

<div class="main-content ao-page">
    <div class="ao-header">
        <div>
            <p class="ao-eyebrow">Catalog // Digital Products</p>
            <h1>Resource Management</h1>
            <p class="ao-subtitle">Add and manage CodeCanyon-style digital resources, pricing, licensing and buyer license keys.</p>
        </div>
        <div class="ao-actions">
            <a href="<?= $h(site_url('admin/resources/categories')) ?>" class="ao-btn ghost"><i class="fas fa-folder"></i> Categories</a>
            <a href="<?= $h(site_url('admin/resources/github')) ?>" class="ao-btn ghost"><i class="fab fa-github"></i> GitHub Connect</a>
            <a href="<?= $h(site_url('admin/resources/api-docs')) ?>" class="ao-btn ghost"><i class="fas fa-book"></i> API Docs</a>
            <a href="<?= $h(site_url('admin/resources/orders')) ?>" class="ao-btn ghost"><i class="fas fa-cart-shopping"></i> Resource Orders</a>
            <a href="<?= $h(site_url('admin/resources/licenses')) ?>" class="ao-btn ghost"><i class="fas fa-key"></i> Licenses</a>
            <a href="<?= $h(site_url('admin/resources/create')) ?>" class="ao-btn primary"><i class="fas fa-plus"></i> Add Resource</a>
        </div>
    </div>

    <?php if ($message !== ''): ?>
    <div class="ao-alert success"><i class="fas fa-circle-check"></i> <?= $h($message) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
    <div class="ao-alert error"><i class="fas fa-circle-exclamation"></i> <?= $h($error) ?></div>
    <?php endif; ?>

    <div class="ao-stats">
        <div class="ao-stat">
            <div class="ao-stat-icon blue"><i class="fas fa-cubes"></i></div>
            <div><span>Total Resources</span><strong><?= number_format((int) ($stats['total'] ?? 0)) ?></strong></div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat-icon green"><i class="fas fa-circle-check"></i></div>
            <div><span>Active</span><strong><?= number_format((int) ($stats['active'] ?? 0)) ?></strong></div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat-icon amber"><i class="fas fa-pause"></i></div>
            <div><span>Inactive</span><strong><?= number_format((int) ($stats['inactive'] ?? 0)) ?></strong></div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat-icon sky"><i class="fas fa-cart-shopping"></i></div>
            <div><span>Resource Orders</span><strong><?= number_format((int) ($stats['orders'] ?? 0)) ?></strong></div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat-icon red"><i class="fas fa-key"></i></div>
            <div><span>Licenses Issued</span><strong><?= number_format((int) ($stats['licenses'] ?? 0)) ?></strong></div>
        </div>
    </div>

    <div class="ao-toolbar">
        <div class="ao-tabs">
            <?php foreach ($tabs as $key => $tab): ?>
            <a href="<?= $h($baseUrl . '?status=' . $key . ($search !== '' ? '&q=' . rawurlencode($search) : '')) ?>" class="ao-tab <?= $filter === $key || ($filter === '' && $key === 'all') ? 'active' : '' ?>">
                <?= $h($tab['label']) ?> <span><?= (int) $tab['count'] ?></span>
            </a>
            <?php endforeach; ?>
        </div>
        <form method="GET" action="<?= $h($baseUrl) ?>" class="ao-search">
            <input type="hidden" name="status" value="<?= $h($filter) ?>">
            <i class="fas fa-search"></i>
            <input type="text" name="q" value="<?= $h($search) ?>" placeholder="Search title, slug, category, tags...">
            <?php if ($search !== ''): ?>
            <a href="<?= $h($baseUrl . '?status=' . $filter) ?>" class="ao-search-clear" title="Clear search"><i class="fas fa-times"></i></a>
            <?php endif; ?>
        </form>
    </div>

    <div class="ao-card">
        <div class="ao-table-wrap">
            <table class="ao-table">
                <thead>
                    <tr>
                        <th>Resource</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>License</th>
                        <th>Orders / Keys</th>
                        <th>Display Order</th>
                        <th>Status</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($resources === []): ?>
                    <tr>
                        <td colspan="8">
                            <div class="ao-empty">
                                <i class="fas fa-cubes"></i>
                                <strong>No resources found</strong>
                                <span><?= $search !== '' ? 'Try a different search keyword.' : 'Create your first resource to showcase it on the homepage and sell it with or without a license key.' ?></span>
                            </div>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($resources as $r):
                        $rid       = (int) $r['id'];
                        $isActive  = ($r['status'] ?? '') === 'active';
                        $licOn     = (int) ($r['license_enabled'] ?? 0) === 1;
                        $price     = (float) ($r['price'] ?? 0);
                        $days      = (int) ($r['license_days'] ?? 365);
                        $maxAct    = (int) ($r['max_activations'] ?? 1);
                        $img       = ! empty($r['image']) ? media_url($r['image']) : '';
                        $editUrl   = site_url('admin/resources/edit/' . $rid);
                        $publicUrl = site_url('resource/' . ($r['slug'] ?: $rid));
                    ?>
                    <tr>
                        <td>
                            <div style="display:flex; align-items:center; gap:10px; min-width:220px;">
                                <?php if ($img !== ''): ?>
                                <img src="<?= $h($img) ?>" alt="<?= $h($r['title']) ?>" style="width:52px; height:38px; object-fit:cover; border-radius:8px; border:1px solid rgba(255,255,255,0.08); flex-shrink:0;">
                                <?php else: ?>
                                <span style="width:52px; height:38px; border-radius:8px; background:rgba(99,102,241,0.14); color:#a5b4fc; display:inline-flex; align-items:center; justify-content:center; flex-shrink:0;"><i class="fas fa-cube"></i></span>
                                <?php endif; ?>
                                <div>
                                    <a href="<?= $h($editUrl) ?>" class="ao-service-name"><?= $h($r['title']) ?></a>
                                    <div class="ao-muted" style="font-size:12px;">/<?= $h($r['slug']) ?> &middot; v<?= $h($r['version'] ?? '1.0.0') ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= $h($r['category'] ?: 'General') ?></td>
                        <td><div class="ao-amount"><?= $price > 0 ? '৳' . number_format($price, 0) : 'Free' ?></div></td>
                        <td>
                            <?php if ($licOn): ?>
                                <span class="ao-badge active"><i class="fas fa-key" style="font-size:9px;"></i> Included</span>
                                <div class="ao-muted" style="font-size:12px; margin-top:4px;"><?= $days > 0 ? $days . ' days' : 'Lifetime' ?> &middot; <?= $maxAct > 0 ? $maxAct . ' domain(s)' : 'Unlimited' ?></div>
                            <?php else: ?>
                                <span class="ao-badge pending">No License</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="ao-muted" style="font-size:12px;"><i class="fas fa-cart-shopping"></i> <?= (int) ($r['order_count'] ?? 0) ?> orders</div>
                            <div class="ao-muted" style="font-size:12px;"><i class="fas fa-key"></i> <?= (int) ($r['license_count'] ?? 0) ?> keys</div>
                        </td>
                        <td>
                            <form method="POST" action="<?= $h(site_url('admin/resources/reorder/' . $rid)) ?>" class="ao-order-form" title="Lower number shows first">
                                <?= csrf_field() ?>
                                <input type="hidden" name="return" value="<?= $h($returnQuery) ?>">
                                <input type="number" name="display_order" value="<?= (int) ($r['display_order'] ?? 0) ?>" step="1" aria-label="Display order for <?= $h($r['title']) ?>">
                                <button type="submit" class="ao-icon-btn" title="Save display order"><i class="fas fa-check"></i></button>
                            </form>
                        </td>
                        <td>
                            <span class="ao-badge <?= $isActive ? 'active' : 'pending' ?>"><?= $isActive ? 'Active' : 'Inactive' ?></span>
                        </td>
                        <td style="text-align:right;">
                            <div class="ao-actions" style="justify-content:flex-end;">
                                <a href="<?= $h($publicUrl) ?>" target="_blank" rel="noopener" class="ao-icon-btn" title="View on site"><i class="fas fa-external-link-alt"></i></a>
                                <a href="<?= $h($editUrl) ?>" class="ao-btn primary"><i class="fas fa-pen"></i> Edit</a>
                                <form method="POST" action="<?= $h(site_url('admin/resources/toggle/' . $rid)) ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="ao-icon-btn" title="<?= $isActive ? 'Deactivate' : 'Activate' ?>"><i class="fas <?= $isActive ? 'fa-toggle-on' : 'fa-toggle-off' ?>"></i></button>
                                </form>
                                <form method="POST" action="<?= $h(site_url('admin/resources/delete/' . $rid)) ?>" onsubmit="return confirm('Delete resource &quot;<?= $h($r['title']) ?>&quot; along with its orders and license keys?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="ao-icon-btn danger" title="Delete resource"><i class="fas fa-trash"></i></button>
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
</div>
