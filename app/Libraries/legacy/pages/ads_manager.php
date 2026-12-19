<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/google_meet.php';
require_once dirname(__DIR__) . '/adsense.php';

$conn = gmeet_pdo();
adsense_ensure_tables($conn);

$pageOptions     = adsense_page_options();
$positionOptions = adsense_position_options();

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_placement') {
        $id         = (int) ($_POST['id'] ?? 0);
        $name       = trim((string) ($_POST['name'] ?? ''));
        $rawPages   = $_POST['page_keys'] ?? [];
        $position   = trim((string) ($_POST['position'] ?? ''));
        $adSlot     = preg_replace('/[^0-9]/', '', (string) ($_POST['ad_slot'] ?? ''));
        $customCode = trim((string) ($_POST['custom_code'] ?? ''));
        $status     = isset($_POST['status']) ? 1 : 0;

        $backUrl = ADMIN_URL . '/pages/ads_manager.php' . ($id > 0 ? '?edit=' . $id . '#placementForm' : '#placementForm');

        if (! is_array($rawPages)) {
            $rawPages = [$rawPages];
        }
        $validKeys = array_keys($pageOptions);
        $pages     = [];
        foreach ($rawPages as $pk) {
            $pk = trim((string) $pk);
            if (in_array($pk, $validKeys, true)) {
                $pages[] = $pk;
            }
        }
        $pages = array_values(array_unique($pages));
        if (in_array('all', $pages, true)) {
            $pages = ['all'];
        }

        if (! isset($positionOptions[$position])) {
            $position = 'below_header';
        }

        if ($name === '') {
            gmeet_flash_set('error', 'Placement name is required.');
            header('Location: ' . $backUrl);
            exit;
        }
        if ($pages === []) {
            gmeet_flash_set('error', 'Select at least one page for this ad placement.');
            header('Location: ' . $backUrl);
            exit;
        }
        if ($adSlot === '' && $customCode === '') {
            gmeet_flash_set('error', 'Please provide an Ad Slot ID or Custom Ad Code.');
            header('Location: ' . $backUrl);
            exit;
        }

        $pagesJson = json_encode($pages);
        $customVal = $customCode !== '' ? $customCode : null;

        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE adsense_placements SET name = ?, page_keys = ?, position = ?, ad_slot = ?, custom_code = ?, status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$name, $pagesJson, $position, $adSlot, $customVal, $status, $id]);
            gmeet_flash_set('success', 'Ad placement updated successfully.');
        } else {
            $stmt = $conn->prepare("INSERT INTO adsense_placements (name, page_keys, position, ad_slot, custom_code, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())");
            $stmt->execute([$name, $pagesJson, $position, $adSlot, $customVal, $status]);
            gmeet_flash_set('success', 'Ad placement created successfully.');
        }

        header('Location: ' . ADMIN_URL . '/pages/ads_manager.php');
        exit;
    }

    if ($action === 'delete_placement') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("DELETE FROM adsense_placements WHERE id = ?");
            $stmt->execute([$id]);
            gmeet_flash_set('success', 'Ad placement deleted.');
        }
        header('Location: ' . ADMIN_URL . '/pages/ads_manager.php');
        exit;
    }

    if ($action === 'toggle_status') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE adsense_placements SET status = IF(status = 1, 0, 1), updated_at = NOW() WHERE id = ?");
            $stmt->execute([$id]);
            gmeet_flash_set('success', 'Ad placement status updated.');
        }
        header('Location: ' . ADMIN_URL . '/pages/ads_manager.php');
        exit;
    }

    header('Location: ' . ADMIN_URL . '/pages/ads_manager.php');
    exit;
}

$editId  = (int) ($_GET['edit'] ?? 0);
$editRow = null;
if ($editId > 0) {
    $stmt = $conn->prepare("SELECT * FROM adsense_placements WHERE id = ? LIMIT 1");
    $stmt->execute([$editId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $decoded = json_decode((string) ($row['page_keys'] ?? ''), true);
        if (! is_array($decoded)) {
            $decoded = array_filter(array_map('trim', explode(',', (string) ($row['page_keys'] ?? ''))));
        }
        $row['page_keys_array'] = array_values(array_unique(array_map('strval', $decoded)));
        $editRow = $row;
    } else {
        $editId = 0;
    }
}

$placements  = adsense_get_placements($conn);
$publisherId = trim((string) getSetting('seo_google_adsense', ''));
$flash       = gmeet_flash_get();

$form = [
    'id'          => $editRow ? (int) $editRow['id'] : 0,
    'name'        => $editRow ? (string) $editRow['name'] : '',
    'page_keys'   => $editRow ? (array) ($editRow['page_keys_array'] ?? []) : [],
    'position'    => $editRow ? (string) $editRow['position'] : 'below_header',
    'ad_slot'     => $editRow ? (string) $editRow['ad_slot'] : '',
    'custom_code' => $editRow ? (string) ($editRow['custom_code'] ?? '') : '',
    'status'      => $editRow ? (int) $editRow['status'] : 1,
];

$page_title   = "Ads Manager";
$current_page = "ads_manager.php";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    <style>
        .page-header { text-align: left; margin-bottom: 1.25rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.25rem; }
        .page-header h1 { font-size: 1.8rem; font-weight: 700; color: var(--text-primary); margin: 0; letter-spacing: -0.5px; }
        .admin-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15); padding: 1.5rem; margin-bottom: 1.25rem; }
        .am-card-title { margin: 0 0 1rem; font-size: 1.05rem; color: var(--text-primary); border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem; font-weight: 700; }
        .am-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
        @media (max-width: 768px) { .am-form-grid { grid-template-columns: 1fr; } }
        .form-label-dark { display: block; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); font-weight: 700; margin-bottom: 0.38rem; }
        .form-control-dark { width: 100%; background: var(--bg-input); border: 1px solid var(--border-color); color: var(--text-primary); border-radius: 8px; padding: 0.52rem 0.85rem; font-size: 0.86rem; outline: none; }
        .form-control-dark:focus { border-color: var(--primary); }
        .am-hint { margin: 6px 0 0; font-size: 0.76rem; color: var(--text-muted); line-height: 1.5; }
        .am-hint code { color: var(--primary); background: rgba(var(--primary-rgb), 0.1); padding: 1px 5px; border-radius: 4px; font-size: 0.74rem; }
        .premium-btn { background: var(--primary); border: 1px solid var(--primary); color: #fff; padding: 0.52rem 1rem; border-radius: 8px; font-weight: 600; font-size: 0.84rem; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
        .premium-btn:hover { opacity: 0.92; color: #fff; }
        .btn-ghost { background: var(--bg-input); border: 1px solid var(--border-color); color: var(--text-muted); padding: 0.48rem 0.85rem; border-radius: 8px; font-size: 0.82rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
        .btn-ghost:hover { border-color: var(--primary); color: var(--text-primary); }
        .btn-danger-soft { background: rgba(var(--danger-rgb), 0.12); border: 1px solid rgba(var(--danger-rgb), 0.3); color: var(--danger); padding: 0.48rem 0.85rem; border-radius: 8px; font-size: 0.82rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
        .btn-danger-soft:hover { background: rgba(var(--danger-rgb), 0.2); color: #fff; }
        .alert-box { padding: 0.85rem 1rem; border-radius: 10px; font-size: 0.86rem; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: rgba(var(--success-rgb), 0.12); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.25); }
        .alert-error { background: rgba(var(--danger-rgb), 0.12); color: var(--danger); border: 1px solid rgba(var(--danger-rgb), 0.25); }
        .am-connect-box { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 10px; padding: 1rem 1.15rem; }
        .am-connect-box p { margin: 0; color: var(--text-muted); font-size: 0.84rem; line-height: 1.55; }
        .am-switch { display: inline-flex; align-items: center; gap: 10px; cursor: pointer; user-select: none; font-size: 0.88rem; color: var(--text-primary); font-weight: 600; }
        .am-switch input { width: 18px; height: 18px; accent-color: var(--primary); cursor: pointer; }
        .am-pages-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 8px; padding: 0.75rem; }
        @media (max-width: 768px) { .am-pages-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        .am-page-check { display: flex; align-items: center; gap: 8px; font-size: 0.83rem; color: var(--text-primary); cursor: pointer; user-select: none; padding: 4px 2px; }
        .am-page-check input { width: 16px; height: 16px; accent-color: var(--primary); cursor: pointer; flex: 0 0 16px; }
        .am-table-wrap { overflow-x: auto; }
        .am-table { width: 100%; border-collapse: collapse; font-size: 0.84rem; }
        .am-table th { text-align: left; padding: 0.7rem 0.75rem; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); border-bottom: 1px solid var(--border-color); white-space: nowrap; }
        .am-table td { padding: 0.75rem; border-bottom: 1px solid var(--border-color); color: var(--text-primary); vertical-align: middle; }
        .am-table tr:last-child td { border-bottom: none; }
        .am-badge { display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: 999px; font-size: 0.72rem; font-weight: 700; }
        .am-badge-active { background: rgba(var(--success-rgb), 0.12); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.25); }
        .am-badge-inactive { background: rgba(var(--danger-rgb), 0.12); color: var(--danger); border: 1px solid rgba(var(--danger-rgb), 0.25); }
        .am-tag { display: inline-block; background: var(--bg-input); border: 1px solid var(--border-color); color: var(--text-muted); padding: 2px 7px; border-radius: 6px; font-size: 0.73rem; margin: 2px 4px 2px 0; }
        .am-actions { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
        .am-empty { text-align: center; padding: 2rem 1rem; color: var(--text-muted); font-size: 0.88rem; }
        .am-code-preview { max-width: 240px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-family: monospace; font-size: 0.76rem; color: var(--text-muted); }
    </style>

    <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h6 class="text-uppercase text-danger fw-bold mb-2" style="letter-spacing: 4px; font-size: 0.75rem;">Marketing // Google AdSense</h6>
            <h1>Ads Manager</h1>
            <p style="color: var(--text-muted); margin: 6px 0 0; font-size: 0.86rem;">Control which pages and positions display Google AdSense ads on the website.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="<?php echo gmeet_h(ADMIN_URL . '/pages/google_setup.php?tab=adsense'); ?>" class="btn-ghost"><i class="fas fa-gear"></i> AdSense Settings</a>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="alert-box <?php echo $flash['type'] === 'success' ? 'alert-success' : 'alert-error'; ?>">
            <i class="fas <?php echo $flash['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
            <span><?php echo gmeet_h($flash['text']); ?></span>
        </div>
    <?php endif; ?>

    <!-- Connection status -->
    <div class="admin-card">
        <div class="am-connect-box">
            <div>
                <?php if ($publisherId !== ''): ?>
                    <p style="color: var(--success); font-weight: 600; margin-bottom: 4px;"><i class="fas fa-circle-check me-1"></i> Google AdSense is connected as <code><?php echo gmeet_h($publisherId); ?></code>.</p>
                    <p>Active placements below are rendered on the selected pages and positions.</p>
                <?php else: ?>
                    <p style="color: #fbbf24; font-weight: 600; margin-bottom: 4px;"><i class="fas fa-triangle-exclamation me-1"></i> Google AdSense is not connected yet.</p>
                    <p>Save your Publisher ID in <strong>Settings → Google Setup → Google AdSense</strong> to enable ad rendering on the website.</p>
                <?php endif; ?>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="<?php echo gmeet_h(ADMIN_URL . '/pages/google_setup.php?tab=adsense'); ?>" class="premium-btn"><i class="fas fa-rectangle-ad"></i> Google Setup</a>
            </div>
        </div>
    </div>

    <!-- Add / Edit placement -->
    <div class="admin-card" id="placementForm">
        <h3 class="am-card-title">
            <i class="fas <?php echo $editId > 0 ? 'fa-pen-to-square' : 'fa-plus'; ?> text-primary me-2"></i>
            <?php echo $editId > 0 ? 'Edit Ad Placement' : 'Add New Ad Placement'; ?>
        </h3>
        <form method="POST" action="">
            <input type="hidden" name="action" value="save_placement">
            <input type="hidden" name="id" value="<?php echo (int) $form['id']; ?>">

            <div class="am-form-grid">
                <div>
                    <label class="form-label-dark">Placement Name *</label>
                    <input type="text" name="name" class="form-control-dark" placeholder="e.g. Home Top Banner" value="<?php echo gmeet_h($form['name']); ?>" required>
                </div>

                <div>
                    <label class="form-label-dark">Ad Slot ID *</label>
                    <input type="text" name="ad_slot" class="form-control-dark" placeholder="e.g. 1234567890" value="<?php echo gmeet_h($form['ad_slot']); ?>">
                    <p class="am-hint">Numeric Ad Unit slot ID from your Google AdSense account. Leave empty if using Custom Ad Code below.</p>
                </div>

                <div>
                    <label class="form-label-dark">Ad Position *</label>
                    <select name="position" class="form-control-dark">
                        <?php foreach ($positionOptions as $posKey => $posLabel): ?>
                            <option value="<?php echo gmeet_h($posKey); ?>" <?php echo $form['position'] === $posKey ? 'selected' : ''; ?>><?php echo gmeet_h($posLabel); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="form-label-dark">Status</label>
                    <label class="am-switch" style="padding-top: 6px;">
                        <input type="checkbox" name="status" value="1" <?php echo (int) $form['status'] === 1 ? 'checked' : ''; ?>>
                        <span>Active (show this placement on the website)</span>
                    </label>
                </div>

                <div style="grid-column: 1 / -1;">
                    <label class="form-label-dark">Show On Pages *</label>
                    <div class="am-pages-grid">
                        <?php foreach ($pageOptions as $pk => $plabel): ?>
                            <label class="am-page-check">
                                <input type="checkbox" name="page_keys[]" value="<?php echo gmeet_h($pk); ?>" class="am-page-cb" data-page-key="<?php echo gmeet_h($pk); ?>" <?php echo in_array($pk, $form['page_keys'], true) ? 'checked' : ''; ?>>
                                <span><?php echo gmeet_h($plabel); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="am-hint">Select one or more pages. Choosing <strong>All Pages</strong> shows this ad on every frontend page.</p>
                </div>

                <div style="grid-column: 1 / -1;">
                    <label class="form-label-dark">Custom Ad Code (Optional)</label>
                    <textarea name="custom_code" rows="4" class="form-control-dark" style="font-family: monospace; min-height: 100px;" placeholder="Optional: paste custom AdSense HTML/script here (overrides Ad Slot ID)"><?php echo gmeet_h($form['custom_code']); ?></textarea>
                    <p class="am-hint">If provided, this code is rendered as-is instead of the standard AdSense unit. Leave empty to use the Ad Slot ID with your connected Publisher ID.</p>
                </div>
            </div>

            <div class="d-flex gap-2 mt-3 flex-wrap">
                <button type="submit" class="premium-btn"><i class="fas fa-save"></i> <?php echo $editId > 0 ? 'Update Placement' : 'Save Placement'; ?></button>
                <?php if ($editId > 0): ?>
                    <a href="<?php echo gmeet_h(ADMIN_URL . '/pages/ads_manager.php'); ?>" class="btn-ghost"><i class="fas fa-xmark"></i> Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Existing placements -->
    <div class="admin-card">
        <h3 class="am-card-title"><i class="fas fa-list-check text-primary me-2"></i> Ad Placements (<?php echo count($placements); ?>)</h3>
        <?php if ($placements === []): ?>
            <div class="am-empty">
                <i class="fas fa-rectangle-ad" style="font-size: 1.8rem; display: block; margin-bottom: 0.6rem; opacity: 0.6;"></i>
                No ad placements yet. Add your first placement using the form above.
            </div>
        <?php else: ?>
            <div class="am-table-wrap">
                <table class="am-table">
                    <thead>
                        <tr>
                            <th>Placement</th>
                            <th>Pages</th>
                            <th>Position</th>
                            <th>Ad Slot / Code</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($placements as $p): ?>
                            <?php
                            $pKeys = (array) ($p['page_keys_array'] ?? []);
                            $pLabels = [];
                            foreach ($pKeys as $pk) {
                                $pLabels[] = $pageOptions[$pk] ?? $pk;
                            }
                            $posLabel = $positionOptions[$p['position'] ?? ''] ?? (string) ($p['position'] ?? '');
                            $isActive = (int) ($p['status'] ?? 0) === 1;
                            ?>
                            <tr>
                                <td><strong><?php echo gmeet_h($p['name'] ?? ''); ?></strong></td>
                                <td>
                                    <?php foreach ($pLabels as $lbl): ?>
                                        <span class="am-tag"><?php echo gmeet_h($lbl); ?></span>
                                    <?php endforeach; ?>
                                </td>
                                <td><?php echo gmeet_h($posLabel); ?></td>
                                <td>
                                    <?php if (! empty($p['ad_slot'])): ?>
                                        <code><?php echo gmeet_h($p['ad_slot']); ?></code>
                                    <?php elseif (! empty($p['custom_code'])): ?>
                                        <div class="am-code-preview" title="<?php echo gmeet_h($p['custom_code']); ?>"><?php echo gmeet_h($p['custom_code']); ?></div>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted);">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="am-badge <?php echo $isActive ? 'am-badge-active' : 'am-badge-inactive'; ?>">
                                        <i class="fas <?php echo $isActive ? 'fa-circle-check' : 'fa-circle-xmark'; ?>"></i>
                                        <?php echo $isActive ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="am-actions">
                                        <a href="<?php echo gmeet_h(ADMIN_URL . '/pages/ads_manager.php?edit=' . (int) $p['id'] . '#placementForm'); ?>" class="btn-ghost"><i class="fas fa-pen"></i> Edit</a>
                                        <form method="POST" action="" style="display:inline;">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                                            <button type="submit" class="btn-ghost"><i class="fas <?php echo $isActive ? 'fa-toggle-off' : 'fa-toggle-on'; ?>"></i> <?php echo $isActive ? 'Disable' : 'Enable'; ?></button>
                                        </form>
                                        <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Delete this ad placement?');">
                                            <input type="hidden" name="action" value="delete_placement">
                                            <input type="hidden" name="id" value="<?php echo (int) $p['id']; ?>">
                                            <button type="submit" class="btn-danger-soft"><i class="fas fa-trash"></i> Delete</button>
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

    <div class="admin-card">
        <h3 class="am-card-title"><i class="fas fa-shield-halved text-primary me-2"></i> Ad Display Control</h3>
        <p style="margin: 0; color: var(--text-muted); font-size: 0.84rem; line-height: 1.6;">
            Ads are rendered <strong>only</strong> at the active placements you create above, on the selected pages. Pages without an active placement do not load the AdSense script at all.
            To prevent Google Auto Ads from appearing in unselected areas, open your Google AdSense account and turn off <strong>Auto Ads</strong> (Ads → By site → Auto ads).
        </p>
    </div>
</div>

<script>
(function() {
    var allCb = document.querySelector('.am-page-cb[data-page-key="all"]');
    var otherCbs = Array.prototype.slice.call(document.querySelectorAll('.am-page-cb:not([data-page-key="all"])'));
    if (allCb) {
        allCb.addEventListener('change', function() {
            if (allCb.checked) {
                otherCbs.forEach(function(cb) { cb.checked = false; });
            }
        });
        otherCbs.forEach(function(cb) {
            cb.addEventListener('change', function() {
                if (cb.checked && allCb.checked) {
                    allCb.checked = false;
                }
            });
        });
    }
})();
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
