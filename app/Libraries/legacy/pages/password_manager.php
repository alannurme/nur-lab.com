<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/password_manager.php';

$conn = pm_pdo();
pm_ensure_tables($conn);

$viewerId   = (int) ($_SESSION['user_id'] ?? 0);
$viewerRole = strtolower(trim((string) ($_SESSION['role'] ?? 'user')));
$isAdmin    = ($viewerRole === 'admin');

// Handle POST (Create / Update / Delete — Admin only for modifications)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (! $isAdmin) {
        pm_flash_set('error', 'Only administrators can add, edit, or delete passwords.');
        header('Location: ' . ADMIN_URL . '/pages/password_manager.php');
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_password') {
        $id          = (int) ($_POST['entry_id'] ?? 0);
        $title       = trim((string) ($_POST['title'] ?? ''));
        $categoryId  = (int) ($_POST['category_id'] ?? 0);
        $username    = trim((string) ($_POST['username'] ?? ''));
        $plainPass   = (string) ($_POST['password_plain'] ?? '');
        $url         = trim((string) ($_POST['url'] ?? ''));
        $notes       = trim((string) ($_POST['notes'] ?? ''));
        $accessScope = (string) ($_POST['access_scope'] ?? 'admin_only');
        $assignedRole   = trim((string) ($_POST['assigned_role'] ?? ''));
        $assignedUserId = (int) ($_POST['assigned_user_id'] ?? 0);

        if (! in_array($accessScope, ['admin_only', 'role', 'specific_user'], true)) {
            $accessScope = 'admin_only';
        }

        if ($title === '') {
            pm_flash_set('error', 'Title / Account Name is required.');
            header('Location: ' . ADMIN_URL . '/pages/password_manager.php');
            exit;
        }
        if ($id === 0 && $plainPass === '') {
            pm_flash_set('error', 'Password is required.');
            header('Location: ' . ADMIN_URL . '/pages/password_manager.php');
            exit;
        }

        if ($accessScope === 'admin_only') {
            $assignedRole   = null;
            $assignedUserId = null;
        } elseif ($accessScope === 'role') {
            if ($assignedRole === '') {
                pm_flash_set('error', 'Please select a role to assign this password.');
                header('Location: ' . ADMIN_URL . '/pages/password_manager.php');
                exit;
            }
            $assignedRole   = strtolower($assignedRole);
            $assignedUserId = null;
        } elseif ($accessScope === 'specific_user') {
            if ($assignedUserId <= 0) {
                pm_flash_set('error', 'Please select a specific user to assign this password.');
                header('Location: ' . ADMIN_URL . '/pages/password_manager.php');
                exit;
            }
            $assignedRole = null;
        }

        $catVal = $categoryId > 0 ? $categoryId : null;
        $urlVal = $url !== '' ? mb_substr($url, 0, 500) : null;

        if ($id > 0) {
            if ($plainPass !== '') {
                $stmt = $conn->prepare("UPDATE password_entries SET category_id = ?, title = ?, username = ?, password_enc = ?, url = ?, notes = ?, access_scope = ?, assigned_role = ?, assigned_user_id = ?, updated_by = ? WHERE id = ?");
                $stmt->execute([$catVal, $title, $username !== '' ? $username : null, pm_encrypt($plainPass), $urlVal, $notes !== '' ? $notes : null, $accessScope, $assignedRole, $assignedUserId, $viewerId ?: null, $id]);
            } else {
                $stmt = $conn->prepare("UPDATE password_entries SET category_id = ?, title = ?, username = ?, url = ?, notes = ?, access_scope = ?, assigned_role = ?, assigned_user_id = ?, updated_by = ? WHERE id = ?");
                $stmt->execute([$catVal, $title, $username !== '' ? $username : null, $urlVal, $notes !== '' ? $notes : null, $accessScope, $assignedRole, $assignedUserId, $viewerId ?: null, $id]);
            }
            pm_flash_set('success', 'Password entry updated successfully.');
        } else {
            $stmt = $conn->prepare("INSERT INTO password_entries (category_id, title, username, password_enc, url, notes, access_scope, assigned_role, assigned_user_id, created_by, updated_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$catVal, $title, $username !== '' ? $username : null, pm_encrypt($plainPass), $urlVal, $notes !== '' ? $notes : null, $accessScope, $assignedRole, $assignedUserId, $viewerId ?: null, $viewerId ?: null]);
            pm_flash_set('success', 'Password entry saved successfully.');
        }
    } elseif ($action === 'delete_password') {
        $id   = (int) ($_POST['entry_id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM password_entries WHERE id = ?");
        $stmt->execute([$id]);
        pm_flash_set('success', 'Password entry deleted.');
    }

    header('Location: ' . ADMIN_URL . '/pages/password_manager.php');
    exit;
}

$flash      = pm_flash_get();
$categories = pm_all_categories($conn);
$roles      = pm_available_roles($conn);
$users      = pm_all_users($conn);

$filters = [
    'q'           => trim((string) ($_GET['q'] ?? '')),
    'category_id' => (int) ($_GET['category'] ?? 0),
    'scope'       => trim((string) ($_GET['scope'] ?? '')),
];

$entries = pm_visible_passwords([
    'id'   => $viewerId,
    'role' => $viewerRole,
], $filters, $conn);

// Edit mode
$editEntry = null;
$editId    = (int) ($_GET['edit'] ?? 0);
if ($isAdmin && $editId > 0) {
    foreach ($entries as $e) {
        if ((int) $e['id'] === $editId) {
            $editEntry = $e;
            break;
        }
    }
    if (! $editEntry) {
        $st = $conn->prepare("SELECT * FROM password_entries WHERE id = ? LIMIT 1");
        $st->execute([$editId]);
        $row = $st->fetch();
        if ($row) {
            $row['password_plain'] = pm_decrypt($row['password_enc'] ?? '');
            $editEntry = $row;
        }
    }
}

// Stats
$totalVisible   = count($entries);
$adminOnlyCount = 0;
$sharedCount    = 0;
foreach ($entries as $e) {
    if (($e['access_scope'] ?? 'admin_only') === 'admin_only') {
        $adminOnlyCount++;
    } else {
        $sharedCount++;
    }
}

$page_title   = "Password Manager";
$current_page = "password_manager.php";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    <style>
        .page-header { text-align: left; margin-bottom: 1.75rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.25rem; }
        .page-header h1 { font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        @media (max-width: 992px) { .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 576px) { .stats-grid { grid-template-columns: 1fr; } }
        .stat-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; padding: 1.15rem 1.25rem; display: flex; align-items: center; justify-content: space-between; }
        .stat-label { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.6px; color: var(--text-muted); font-weight: 700; margin-bottom: 0.35rem; }
        .stat-value { font-size: 1.55rem; font-weight: 800; color: #fff; line-height: 1.1; }
        .stat-icon { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; background: var(--bg-input); border: 1px solid var(--border-color); color: var(--primary); }
        .admin-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3); padding: 1.5rem; margin-bottom: 1.25rem; }
        .form-label-dark { display: block; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); font-weight: 700; margin-bottom: 0.38rem; }
        .form-control-dark { width: 100%; background: var(--bg-input); border: 1px solid var(--border-color); color: #fff; border-radius: 8px; padding: 0.52rem 0.85rem; font-size: 0.86rem; outline: none; }
        .form-control-dark:focus { border-color: var(--primary); }
        .pm-form-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1rem; }
        @media (max-width: 992px) { .pm-form-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 600px) { .pm-form-grid { grid-template-columns: 1fr; } }
        .premium-btn { background: var(--primary); border: 1px solid var(--primary); color: #fff; padding: 0.52rem 1rem; border-radius: 8px; font-weight: 600; font-size: 0.84rem; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
        .btn-ghost { background: var(--bg-input); border: 1px solid var(--border-color); color: var(--text-muted); padding: 0.48rem 0.85rem; border-radius: 8px; font-size: 0.82rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
        .btn-ghost:hover, .btn-ghost.active { border-color: var(--primary); color: #fff; background: rgba(var(--primary-rgb), 0.12); }
        .data-table-container { overflow-x: auto; -webkit-overflow-scrolling: touch; width: 100%; }
        .admin-table { width: 100%; border-collapse: collapse; }
        .admin-table th { background: var(--bg-darker); padding: 12px 14px; color: var(--text-muted); font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; border-bottom: 1px solid var(--border-color); text-align: left; white-space: nowrap; }
        .admin-table td { padding: 12px 14px; vertical-align: middle; color: #fff; font-size: 0.85rem; border-bottom: 1px solid var(--border-color); }
        .admin-table tr:hover td { background: rgba(0,0,0,0.15); }
        .cat-pill { padding: 3px 9px; border-radius: 8px; font-size: 0.72rem; font-weight: 600; display: inline-flex; align-items: center; gap: 5px; background: var(--bg-input); border: 1px solid var(--border-color); }
        .scope-badge { padding: 3px 9px; border-radius: 8px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; display: inline-flex; align-items: center; gap: 5px; }
        .scope-admin { background: rgba(var(--danger-rgb), 0.12); color: var(--danger); border: 1px solid rgba(var(--danger-rgb), 0.25); }
        .scope-role { background: rgba(56, 189, 248, 0.12); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.25); }
        .scope-user { background: rgba(var(--success-rgb), 0.12); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.25); }
        .secret-box { display: inline-flex; align-items: center; gap: 6px; background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 8px; padding: 4px 8px; font-family: monospace; font-size: 0.82rem; }
        .icon-btn { background: transparent; border: none; color: var(--text-muted); cursor: pointer; padding: 2px 5px; font-size: 0.82rem; }
        .icon-btn:hover { color: #fff; }
        .btn-sm-action { padding: 5px 10px; border-radius: 7px; font-size: 0.76rem; font-weight: 600; border: 1px solid var(--border-color); background: var(--bg-input); color: #fff; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; }
        .alert-box { padding: 0.85rem 1rem; border-radius: 10px; font-size: 0.86rem; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: rgba(var(--success-rgb), 0.12); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.25); }
        .alert-error { background: rgba(var(--danger-rgb), 0.12); color: var(--danger); border: 1px solid rgba(var(--danger-rgb), 0.25); }
    </style>

    <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h6 class="text-uppercase text-danger fw-bold mb-2" style="letter-spacing: 4px; font-size: 0.75rem;">Vault // Access Control</h6>
            <h1>Password Manager</h1>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <?php if ($isAdmin): ?>
                <a href="password_categories.php" class="btn-ghost"><i class="fas fa-folder-tree"></i> Password Categories</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="alert-box <?php echo $flash['type'] === 'success' ? 'alert-success' : 'alert-error'; ?>">
            <i class="fas <?php echo $flash['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
            <span><?php echo pm_h($flash['text']); ?></span>
        </div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card">
            <div>
                <div class="stat-label">Accessible Passwords</div>
                <div class="stat-value"><?php echo number_format($totalVisible); ?></div>
            </div>
            <div class="stat-icon"><i class="fas fa-key"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Categories</div>
                <div class="stat-value"><?php echo number_format(count($categories)); ?></div>
            </div>
            <div class="stat-icon" style="color: #38bdf8;"><i class="fas fa-folder-open"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Admin-Only</div>
                <div class="stat-value"><?php echo number_format($adminOnlyCount); ?></div>
            </div>
            <div class="stat-icon" style="color: var(--danger);"><i class="fas fa-user-shield"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Assigned to Role / User</div>
                <div class="stat-value"><?php echo number_format($sharedCount); ?></div>
            </div>
            <div class="stat-icon" style="color: var(--success);"><i class="fas fa-users"></i></div>
        </div>
    </div>

    <?php if ($isAdmin): ?>
        <div class="admin-card">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h3 style="margin:0; font-size:1.05rem; color:#fff;">
                    <i class="fas <?php echo $editEntry ? 'fa-pen-to-square' : 'fa-plus-circle'; ?> text-primary me-2"></i>
                    <?php echo $editEntry ? 'Edit Password Entry' : 'Add New Password'; ?>
                </h3>
                <small style="color: var(--text-muted);"><i class="fas fa-shield-halved me-1"></i> Default is <strong>Only Admin</strong>. Admin can always see every password.</small>
            </div>

            <form method="POST">
                <input type="hidden" name="action" value="save_password">
                <input type="hidden" name="entry_id" value="<?php echo (int) ($editEntry['id'] ?? 0); ?>">

                <div class="pm-form-grid">
                    <div>
                        <label class="form-label-dark">Title / Account Name *</label>
                        <input type="text" name="title" class="form-control-dark" required placeholder="e.g. Cloudflare Production" value="<?php echo pm_h($editEntry['title'] ?? ''); ?>">
                    </div>
                    <div>
                        <label class="form-label-dark">Category</label>
                        <select name="category_id" class="form-control-dark">
                            <option value="0">-- Uncategorized --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo (int) $cat['id']; ?>" <?php echo ((int) ($editEntry['category_id'] ?? 0) === (int) $cat['id']) ? 'selected' : ''; ?>>
                                    <?php echo pm_h($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="form-label-dark">Username / Email</label>
                        <input type="text" name="username" class="form-control-dark" placeholder="admin@example.com" value="<?php echo pm_h($editEntry['username'] ?? ''); ?>">
                    </div>

                    <div>
                        <label class="form-label-dark">Password <?php echo $editEntry ? '(leave blank to keep current)' : '*'; ?></label>
                        <div class="d-flex gap-1">
                            <input type="password" name="password_plain" id="pmFormPassword" class="form-control-dark" <?php echo $editEntry ? '' : 'required'; ?> placeholder="Enter or generate password" value="<?php echo $editEntry ? pm_h($editEntry['password_plain'] ?? '') : ''; ?>">
                            <button type="button" class="btn-ghost" id="pmToggleFormPass" title="Show/Hide"><i class="fas fa-eye"></i></button>
                            <button type="button" class="btn-ghost" id="pmGeneratePass" title="Generate Strong Password"><i class="fas fa-wand-magic-sparkles"></i></button>
                        </div>
                    </div>
                    <div>
                        <label class="form-label-dark">Login URL</label>
                        <input type="text" name="url" class="form-control-dark" placeholder="https://..." value="<?php echo pm_h($editEntry['url'] ?? ''); ?>">
                    </div>
                    <div>
                        <label class="form-label-dark">Assign Access To *</label>
                        <?php $curScope = (string) ($editEntry['access_scope'] ?? 'admin_only'); ?>
                        <select name="access_scope" id="pmAccessScope" class="form-control-dark">
                            <option value="admin_only" <?php echo $curScope === 'admin_only' ? 'selected' : ''; ?>>Only Admin (Default)</option>
                            <option value="role" <?php echo $curScope === 'role' ? 'selected' : ''; ?>>Specific Role (Manager, Editor, User...)</option>
                            <option value="specific_user" <?php echo $curScope === 'specific_user' ? 'selected' : ''; ?>>Specific User Account</option>
                        </select>
                    </div>

                    <div id="pmRoleWrap" style="display:none;">
                        <label class="form-label-dark">Select Role</label>
                        <select name="assigned_role" class="form-control-dark">
                            <option value="">-- Choose Role --</option>
                            <?php foreach ($roles as $r): ?>
                                <option value="<?php echo pm_h($r); ?>" <?php echo strtolower((string) ($editEntry['assigned_role'] ?? '')) === $r ? 'selected' : ''; ?>>
                                    <?php echo pm_h(ucfirst($r)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div id="pmUserWrap" style="display:none;">
                        <label class="form-label-dark">Select User</label>
                        <select name="assigned_user_id" class="form-control-dark">
                            <option value="0">-- Choose User --</option>
                            <?php foreach ($users as $u): ?>
                                <option value="<?php echo (int) $u['id']; ?>" <?php echo ((int) ($editEntry['assigned_user_id'] ?? 0) === (int) $u['id']) ? 'selected' : ''; ?>>
                                    <?php echo pm_h(($u['full_name'] ?: $u['username']) . ' (@' . $u['username'] . ' - ' . ucfirst((string) $u['role']) . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div style="grid-column: 1 / -1;">
                        <label class="form-label-dark">Notes</label>
                        <input type="text" name="notes" class="form-control-dark" placeholder="Optional recovery codes, 2FA notes, server IP..." value="<?php echo pm_h($editEntry['notes'] ?? ''); ?>">
                    </div>
                </div>

                <div class="d-flex gap-2 mt-3">
                    <button type="submit" class="premium-btn">
                        <i class="fas fa-save"></i> <?php echo $editEntry ? 'Update Password' : 'Save Password'; ?>
                    </button>
                    <?php if ($editEntry): ?>
                        <a href="password_manager.php" class="btn-ghost">Cancel Edit</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <div class="admin-card">
        <form method="GET" class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="d-flex flex-wrap gap-2">
                <select name="category" class="form-control-dark" style="width: auto; min-width: 170px;">
                    <option value="0">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo (int) $cat['id']; ?>" <?php echo $filters['category_id'] === (int) $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo pm_h($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($isAdmin): ?>
                    <select name="scope" class="form-control-dark" style="width: auto; min-width: 170px;">
                        <option value="">All Access Scopes</option>
                        <option value="admin_only" <?php echo $filters['scope'] === 'admin_only' ? 'selected' : ''; ?>>Only Admin</option>
                        <option value="role" <?php echo $filters['scope'] === 'role' ? 'selected' : ''; ?>>Assigned by Role</option>
                        <option value="specific_user" <?php echo $filters['scope'] === 'specific_user' ? 'selected' : ''; ?>>Specific User</option>
                    </select>
                <?php endif; ?>
            </div>
            <div class="d-flex gap-2">
                <input type="text" name="q" value="<?php echo pm_h($filters['q']); ?>" placeholder="Search title, username, URL..." class="form-control-dark" style="min-width: 220px;">
                <button type="submit" class="premium-btn"><i class="fas fa-search"></i> Filter</button>
                <a href="password_manager.php" class="btn-ghost">Reset</a>
            </div>
        </form>

        <div class="data-table-container">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Title &amp; URL</th>
                        <th>Category</th>
                        <th>Username</th>
                        <th>Password</th>
                        <th>Assigned To</th>
                        <?php if ($isAdmin): ?>
                            <th style="text-align: right;">Actions</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($entries)): ?>
                        <tr>
                            <td colspan="<?php echo $isAdmin ? 6 : 5; ?>" class="text-center py-5" style="color: var(--text-muted);">
                                <i class="fas fa-lock fa-3x mb-3 opacity-25"></i>
                                <p class="mb-0">No passwords found for your filter.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($entries as $item):
                            $scope = (string) ($item['access_scope'] ?? 'admin_only');
                            $scopeClass = $scope === 'role' ? 'scope-role' : ($scope === 'specific_user' ? 'scope-user' : 'scope-admin');
                        ?>
                            <tr>
                                <td>
                                    <div style="font-weight:700; color:#fff;"><?php echo pm_h($item['title']); ?></div>
                                    <?php if (! empty($item['url'])): ?>
                                        <a href="<?php echo pm_h($item['url']); ?>" target="_blank" rel="noopener" style="font-size:0.78rem; color: var(--primary); text-decoration:none;">
                                            <i class="fas fa-external-link-alt me-1"></i><?php echo pm_h($item['url']); ?>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (! empty($item['notes'])): ?>
                                        <div style="font-size:0.76rem; color:var(--text-muted); margin-top:2px;"><?php echo pm_h($item['notes']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (! empty($item['category_name'])): ?>
                                        <span class="cat-pill" style="border-color: <?php echo pm_h($item['category_color'] ?: '#6366f1'); ?>40;">
                                            <i class="<?php echo pm_h($item['category_icon'] ?: 'fas fa-folder'); ?>" style="color: <?php echo pm_h($item['category_color'] ?: '#6366f1'); ?>;"></i>
                                            <?php echo pm_h($item['category_name']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: var(--text-muted);">Uncategorized</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (! empty($item['username'])): ?>
                                        <div class="secret-box">
                                            <span><?php echo pm_h($item['username']); ?></span>
                                            <button type="button" class="icon-btn pm-copy-btn" data-copy="<?php echo pm_h($item['username']); ?>" title="Copy username">
                                                <i class="fas fa-copy"></i>
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <span style="color:var(--text-muted);">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="secret-box">
                                        <span class="pm-secret-val" data-secret="<?php echo pm_h($item['password_plain']); ?>" data-shown="0">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</span>
                                        <button type="button" class="icon-btn pm-reveal-btn" title="Show/Hide Password"><i class="fas fa-eye"></i></button>
                                        <button type="button" class="icon-btn pm-copy-btn" data-copy="<?php echo pm_h($item['password_plain']); ?>" title="Copy Password"><i class="fas fa-copy"></i></button>
                                    </div>
                                </td>
                                <td>
                                    <span class="scope-badge <?php echo $scopeClass; ?>">
                                        <?php echo pm_h(pm_access_badge_label($item)); ?>
                                    </span>
                                </td>
                                <?php if ($isAdmin): ?>
                                    <td style="text-align: right; white-space: nowrap;">
                                        <a href="password_manager.php?edit=<?php echo (int) $item['id']; ?>" class="btn-sm-action"><i class="fas fa-edit"></i> Edit</a>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this password entry permanently?');">
                                            <input type="hidden" name="action" value="delete_password">
                                            <input type="hidden" name="entry_id" value="<?php echo (int) $item['id']; ?>">
                                            <button type="submit" class="btn-sm-action" style="color: var(--danger);"><i class="fas fa-trash"></i> Delete</button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function() {
    var scopeSel = document.getElementById('pmAccessScope');
    var roleWrap = document.getElementById('pmRoleWrap');
    var userWrap = document.getElementById('pmUserWrap');
    function syncScope() {
        if (!scopeSel) return;
        if (roleWrap) roleWrap.style.display = scopeSel.value === 'role' ? 'block' : 'none';
        if (userWrap) userWrap.style.display = scopeSel.value === 'specific_user' ? 'block' : 'none';
    }
    if (scopeSel) {
        scopeSel.addEventListener('change', syncScope);
        syncScope();
    }

    var formPass = document.getElementById('pmFormPassword');
    var toggleBtn = document.getElementById('pmToggleFormPass');
    if (formPass && toggleBtn) {
        toggleBtn.addEventListener('click', function() {
            var isHidden = formPass.type === 'password';
            formPass.type = isHidden ? 'text' : 'password';
            toggleBtn.innerHTML = isHidden ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>';
        });
    }

    var genBtn = document.getElementById('pmGeneratePass');
    if (formPass && genBtn) {
        genBtn.addEventListener('click', function() {
            var chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%^&*()-_=+';
            var out = '';
            for (var i = 0; i < 16; i++) {
                out += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            formPass.value = out;
            formPass.type = 'text';
            if (toggleBtn) toggleBtn.innerHTML = '<i class="fas fa-eye-slash"></i>';
        });
    }

    document.querySelectorAll('.pm-reveal-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var box = btn.closest('.secret-box');
            var span = box ? box.querySelector('.pm-secret-val') : null;
            if (!span) return;
            var shown = span.getAttribute('data-shown') === '1';
            if (shown) {
                span.textContent = '\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022';
                span.setAttribute('data-shown', '0');
                btn.innerHTML = '<i class="fas fa-eye"></i>';
            } else {
                span.textContent = span.getAttribute('data-secret') || '';
                span.setAttribute('data-shown', '1');
                btn.innerHTML = '<i class="fas fa-eye-slash"></i>';
            }
        });
    });

    document.querySelectorAll('.pm-copy-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var val = btn.getAttribute('data-copy') || '';
            if (!val) return;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(val);
            } else {
                var ta = document.createElement('textarea');
                ta.value = val;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
            }
            var orig = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check" style="color:var(--success);"></i>';
            setTimeout(function() { btn.innerHTML = orig; }, 1200);
        });
    });
})();
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
