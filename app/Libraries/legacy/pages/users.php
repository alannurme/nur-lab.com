<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

if (function_exists('profile_ensure_columns')) {
    profile_ensure_columns();
}

require_once dirname(__DIR__) . '/models/User.php';
$userModel = new User();

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$message = '';
$formError = '';
$activeTab = 'profile';

$edit_user = ($action === 'edit' && $id > 0) ? $userModel->getUserById($id) : null;
if ($edit_user && ($edit_user['role'] ?? 'user') !== 'user') {
    header('Location: users.php');
    exit;
}

$formData = [
    'full_name'           => '',
    'username'            => '',
    'email'               => '',
    'phone'               => '',
    'country'             => '',
    'city'                => '',
    'present_address'     => '',
    'avatar'              => '',
    'billing_country'     => '',
    'billing_city'        => '',
    'billing_address'     => '',
    'role'                => 'user',
    'status'              => 'active',
    'email_verified'      => 0,
];
if ($edit_user) {
    $formData = array_merge($formData, $edit_user);
}

// --- Action Logic (BEFORE HEADERS) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $textFields = [
        'full_name', 'username', 'email', 'phone', 'country', 'city', 'present_address',
        'billing_country', 'billing_city', 'billing_address',
    ];
    $data = [];
    foreach ($textFields as $field) {
        $data[$field] = trim((string) ($_POST[$field] ?? ''));
    }
    $data['address'] = $data['present_address'];
    $data['role'] = 'user';
    $data['status'] = in_array($_POST['status'] ?? 'active', ['active', 'inactive', 'suspended'], true) ? $_POST['status'] : 'active';
    $data['email_verified'] = !empty($_POST['email_verified']) ? 1 : 0;
    $data['password'] = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    $postedTab = (string) ($_POST['active_tab'] ?? 'profile');
    if (in_array($postedTab, ['profile', 'billing', 'account'], true)) {
        $activeTab = $postedTab;
    }

    $formData = array_merge($formData, $data);
    $currentAvatar = $edit_user['avatar'] ?? null;
    $formData['avatar'] = $currentAvatar;

    $validationError = '';
    if ($data['full_name'] === '' || $data['username'] === '' || $data['email'] === '') {
        $validationError = 'Full name, username and email are required.';
    } elseif (! filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $validationError = 'Please enter a valid email address.';
    } elseif ($action === 'add' && $data['password'] === '') {
        $validationError = 'Password is required.';
    } elseif ($data['password'] !== '' && $data['password'] !== $confirmPassword) {
        $validationError = 'Passwords do not match.';
    }

    $avatarResult = ['changed' => false, 'path' => $currentAvatar];
    if ($validationError === '') {
        $avatarErr = '';
        if (function_exists('profile_handle_avatar_upload')) {
            $avatarResult = profile_handle_avatar_upload(
                $_FILES['avatar'] ?? [],
                $currentAvatar,
                ! empty($_POST['remove_avatar']),
                $avatarErr
            );
        }
        if ($avatarErr !== '') {
            $validationError = $avatarErr;
        }
    }

    if ($validationError !== '') {
        $formError = $validationError;
    } else {
        $data['avatar'] = $avatarResult['path'];
        $saved = false;
        try {
            if ($action === 'add') {
                $saved = $userModel->createUser($data);
                if ($saved) {
                    header('Location: users.php?msg=created');
                    exit;
                }
            } elseif ($action === 'edit' && $id > 0) {
                $saved = $userModel->updateUser($id, $data);
                if ($saved) {
                    header('Location: users.php?msg=updated');
                    exit;
                }
            }
        } catch (\Throwable $e) {
            if (stripos($e->getMessage(), 'Duplicate') !== false) {
                $formError = 'Username or email is already in use.';
            } else {
                $formError = 'Failed to save user account. Please check your inputs.';
            }
        }
        if ($saved === false && $formError === '') {
            $formError = $action === 'add' ? 'Failed to create user account.' : 'Update failed. Please check your inputs.';
        }
    }
}

if ($action === 'delete' && $id > 0) {
    $deleteUser = $userModel->getUserById($id);
    if ($deleteUser && ($deleteUser['role'] ?? 'user') === 'user' && $userModel->deleteUser($id)) {
        header('Location: users.php?msg=deleted');
        exit;
    }
    header('Location: users.php');
    exit;
}

$page_title = 'User Management';
$current_page = 'users.php';
require_once dirname(__DIR__) . '/includes/header.php';

$msg_type = $_GET['msg'] ?? '';
if ($msg_type === 'created') $message = '<div class="ps-alert is-success"><i class="fas fa-circle-check"></i><span>User record created successfully.</span></div>';
if ($msg_type === 'updated') $message = '<div class="ps-alert is-success"><i class="fas fa-circle-check"></i><span>User profile updated successfully.</span></div>';
if ($msg_type === 'deleted') $message = '<div class="ps-alert is-error"><i class="fas fa-circle-exclamation"></i><span>User account has been removed.</span></div>';

$users = $userModel->getUsersByRole('user');
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$cssHref = function_exists('asset_url') ? asset_url('assets/css/profile-settings.css') : (SITE_URL . '/assets/css/profile-settings.css');
?>
<div class="main-content">
    <link rel="stylesheet" href="<?= $h($cssHref) ?>">

    <?php if ($action === 'add' || $action === 'edit'): ?>
        <?php
        $sel = static fn ($val, $cur) => (string) $val === (string) $cur ? 'selected' : '';
        $fv = static fn ($key) => $h($formData[$key] ?? '');
        $countries = function_exists('profile_country_list') ? profile_country_list() : [];
        foreach (['country', 'billing_country'] as $countryKey) {
            $savedCountry = trim((string) ($formData[$countryKey] ?? ''));
            if ($savedCountry !== '' && ! in_array($savedCountry, $countries, true)) {
                $countries[] = $savedCountry;
            }
        }
        $displayName = trim((string) ($formData['full_name'] ?? '')) ?: trim((string) ($formData['username'] ?? ''));
        if ($displayName === '') {
            $displayName = $action === 'add' ? 'New User' : 'User';
        }
        $initial = strtoupper(mb_substr($displayName, 0, 1));
        $avatarPath = trim((string) ($formData['avatar'] ?? ''));
        $avatarUrl = ($avatarPath !== '' && function_exists('media_url')) ? media_url($avatarPath) : '';
        $completionFields = [
            'avatar', 'full_name', 'phone', 'country', 'city', 'present_address',
            'billing_country', 'billing_city', 'billing_address',
        ];
        $filledCount = 0;
        foreach ($completionFields as $completionField) {
            if (trim((string) ($formData[$completionField] ?? '')) !== '') {
                $filledCount++;
            }
        }
        $completion = (int) round(($filledCount / max(1, count($completionFields))) * 100);
        ?>
        <div class="ps-wrap ps-admin">
            <div class="ps-head">
                <div>
                    <div class="ps-eyebrow">User Management</div>
                    <h1 class="ps-title"><?= $action === 'add' ? 'Create New User' : 'Edit User Profile' ?></h1>
                    <p class="ps-subtitle"><?= $action === 'add' ? 'Add a new user account with profile, billing address and access details.' : 'Update this user\'s profile, billing address and account access.' ?></p>
                </div>
                <a href="users.php" class="ps-btn ps-btn-ghost"><i class="fas fa-arrow-left"></i> Back to List</a>
            </div>

            <?php if ($formError !== ''): ?>
            <div class="ps-alert is-error"><i class="fas fa-circle-exclamation"></i><span><?= $h($formError) ?></span></div>
            <?php endif; ?>

            <div class="ps-summary">
                <div class="ps-summary-avatar" id="psSummaryAvatar" data-initial="<?= $h($initial) ?>">
                    <?php if ($avatarUrl !== ''): ?>
                    <img src="<?= $h($avatarUrl) ?>" alt="Profile photo">
                    <?php else: ?>
                    <span><?= $h($initial) ?></span>
                    <?php endif; ?>
                </div>
                <div class="ps-summary-meta">
                    <h2><?= $h($displayName) ?></h2>
                    <p><?= $h($formData['email'] ?? '') ?><?= trim((string) ($formData['username'] ?? '')) !== '' ? ' &middot; @' . $h($formData['username']) : '' ?></p>
                </div>
                <div class="ps-summary-right">
                    <span class="ps-role-badge">User</span>
                    <div class="ps-completion">
                        <div class="ps-completion-head">
                            <span>Profile completeness</span>
                            <strong><?= $completion ?>%</strong>
                        </div>
                        <div class="ps-completion-bar"><span style="width: <?= $completion ?>%;"></span></div>
                    </div>
                </div>
            </div>

            <form method="post" action="?action=<?= $h($action) ?><?= $id ? '&id=' . (int) $id : '' ?>" enctype="multipart/form-data" class="ps-form" id="psUserForm">
                <input type="hidden" name="active_tab" id="psActiveTab" value="<?= $h($activeTab) ?>">
                <div class="ps-layout">
                    <div class="ps-nav" role="tablist" aria-label="User form sections" aria-orientation="horizontal">
                        <button type="button" class="ps-nav-item <?= $activeTab === 'profile' ? 'is-active' : '' ?>" data-ps-tab="profile" role="tab">
                            <i class="fas fa-user"></i>
                            <span>Profile</span>
                        </button>
                        <button type="button" class="ps-nav-item <?= $activeTab === 'billing' ? 'is-active' : '' ?>" data-ps-tab="billing" role="tab">
                            <i class="fas fa-credit-card"></i>
                            <span>Billing Address</span>
                        </button>
                        <button type="button" class="ps-nav-item <?= $activeTab === 'account' ? 'is-active' : '' ?>" data-ps-tab="account" role="tab">
                            <i class="fas fa-shield-halved"></i>
                            <span>Account &amp; Access</span>
                        </button>
                    </div>

                    <div class="ps-content">
                        <section class="ps-panel <?= $activeTab === 'profile' ? 'is-active' : '' ?>" data-ps-panel="profile">
                            <div class="ps-section">
                                <div class="ps-section-head">
                                    <h2><i class="fas fa-camera"></i> Profile Photo</h2>
                                    <p>Add a photo so buyers and admins can recognize this user.</p>
                                </div>
                                <div class="ps-avatar-editor">
                                    <div class="ps-avatar-preview" id="psAvatarPreview">
                                        <?php if ($avatarUrl !== ''): ?>
                                        <img src="<?= $h($avatarUrl) ?>" alt="Profile photo">
                                        <?php else: ?>
                                        <span><?= $h($initial) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="ps-avatar-controls">
                                        <label class="ps-upload-btn">
                                            <i class="fas fa-upload"></i> Upload Photo
                                            <input type="file" name="avatar" id="psAvatarInput" accept="image/png,image/jpeg,image/webp,image/gif">
                                        </label>
                                        <?php if ($avatarUrl !== ''): ?>
                                        <label class="ps-check">
                                            <input type="checkbox" name="remove_avatar" value="1" id="psRemoveAvatar"> Remove current photo
                                        </label>
                                        <?php endif; ?>
                                        <span class="ps-hint">JPG, PNG, WEBP or GIF &middot; Max 2MB</span>
                                    </div>
                                </div>
                            </div>

                            <div class="ps-section">
                                <div class="ps-section-head">
                                    <h2><i class="fas fa-id-card"></i> Personal Information</h2>
                                    <p>Basic contact details used across the account.</p>
                                </div>
                                <div class="ps-grid">
                                    <div class="ps-field">
                                        <label for="full_name">Full Name <span class="ps-req">*</span></label>
                                        <input type="text" id="full_name" name="full_name" value="<?= $fv('full_name') ?>" placeholder="User full name" required>
                                    </div>
                                    <div class="ps-field">
                                        <label for="username">Username <span class="ps-req">*</span></label>
                                        <input type="text" id="username" name="username" value="<?= $fv('username') ?>" placeholder="Username" required>
                                    </div>
                                    <div class="ps-field">
                                        <label for="email">Email Address <span class="ps-req">*</span></label>
                                        <input type="email" id="email" name="email" value="<?= $fv('email') ?>" placeholder="user@example.com" required>
                                    </div>
                                    <div class="ps-field">
                                        <label for="phone">Phone Number</label>
                                        <input type="tel" id="phone" name="phone" value="<?= $fv('phone') ?>" placeholder="+880 1700-000000">
                                    </div>
                                </div>
                            </div>

                            <div class="ps-section">
                                <div class="ps-section-head">
                                    <h2><i class="fas fa-location-dot"></i> Location</h2>
                                    <p>Country and address help with orders and invoices.</p>
                                </div>
                                <div class="ps-grid">
                                    <div class="ps-field">
                                        <label for="country">Country</label>
                                        <select id="country" name="country">
                                            <option value="">Select Country</option>
                                            <?php foreach ($countries as $country): ?>
                                            <option value="<?= $h($country) ?>" <?= $sel($country, $formData['country'] ?? '') ?>><?= $h($country) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="ps-field">
                                        <label for="city">City / District</label>
                                        <input type="text" id="city" name="city" value="<?= $fv('city') ?>" placeholder="Dhaka">
                                    </div>
                                    <div class="ps-field ps-field-full">
                                        <label for="present_address">Street Address</label>
                                        <textarea id="present_address" name="present_address" rows="2" placeholder="House, Road, Area..."><?= $fv('present_address') ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="ps-panel <?= $activeTab === 'billing' ? 'is-active' : '' ?>" data-ps-panel="billing">
                            <div class="ps-section">
                                <div class="ps-section-head">
                                    <h2><i class="fas fa-credit-card"></i> Billing Address</h2>
                                    <p>This information will appear on invoices and payment receipts.</p>
                                </div>
                                <div class="ps-grid">
                                    <div class="ps-field">
                                        <label for="billing_country">Country / Region</label>
                                        <select id="billing_country" name="billing_country">
                                            <option value="">Select Country</option>
                                            <?php foreach ($countries as $country): ?>
                                            <option value="<?= $h($country) ?>" <?= $sel($country, $formData['billing_country'] ?? '') ?>><?= $h($country) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="ps-field">
                                        <label for="billing_city">City</label>
                                        <input type="text" id="billing_city" name="billing_city" value="<?= $fv('billing_city') ?>" placeholder="City">
                                    </div>
                                    <div class="ps-field ps-field-full">
                                        <label for="billing_address">Street Address</label>
                                        <input type="text" id="billing_address" name="billing_address" value="<?= $fv('billing_address') ?>" placeholder="House, Road, Area...">
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="ps-panel <?= $activeTab === 'account' ? 'is-active' : '' ?>" data-ps-panel="account">
                            <div class="ps-section">
                                <div class="ps-section-head">
                                    <h2><i class="fas fa-shield-halved"></i> Account &amp; Access</h2>
                                    <p>Set login credentials, role and account status for this user.</p>
                                </div>
                                <div class="ps-grid">
                                    <div class="ps-field">
                                        <label for="password"><?= $action === 'add' ? 'Set Password' : 'Change Password (optional)' ?><?= $action === 'add' ? ' <span class="ps-req">*</span>' : '' ?></label>
                                        <input type="password" id="password" name="password" placeholder="••••••••••••" autocomplete="new-password" <?= $action === 'add' ? 'required' : '' ?>>
                                    </div>
                                    <div class="ps-field">
                                        <label for="confirm_password">Confirm Password<?= $action === 'add' ? ' <span class="ps-req">*</span>' : '' ?></label>
                                        <input type="password" id="confirm_password" name="confirm_password" placeholder="••••••••••••" autocomplete="new-password" <?= $action === 'add' ? 'required' : '' ?>>
                                    </div>
                                    <div class="ps-field">
                                        <label for="role_display">User Role</label>
                                        <input type="text" id="role_display" value="User" readonly style="opacity: 0.75; cursor: not-allowed;">
                                        <input type="hidden" name="role" value="user">
                                    </div>
                                    <div class="ps-field">
                                        <label for="status">Account Status</label>
                                        <select id="status" name="status" required>
                                            <option value="active" <?= $sel('active', $formData['status'] ?? 'active') ?>>Active</option>
                                            <option value="inactive" <?= $sel('inactive', $formData['status'] ?? 'active') ?>>Inactive</option>
                                            <option value="suspended" <?= $sel('suspended', $formData['status'] ?? 'active') ?>>Suspended</option>
                                        </select>
                                    </div>
                                    <div class="ps-field">
                                        <label for="email_verified">Email Verified</label>
                                        <select id="email_verified" name="email_verified">
                                            <option value="0" <?= $sel('0', $formData['email_verified'] ?? 0) ?>>Unverified</option>
                                            <option value="1" <?= $sel('1', $formData['email_verified'] ?? 0) ?>>Verified</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <div class="ps-footer">
                            <button type="submit" class="ps-btn ps-btn-primary"><i class="fas fa-floppy-disk"></i> <?= $action === 'add' ? 'Create User' : 'Save Changes' ?></button>
                            <a href="users.php" class="ps-btn ps-btn-ghost">Cancel</a>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <script>
        (function() {
            var wrap = document.querySelector('.ps-wrap');
            if (!wrap) return;

            var navItems = Array.prototype.slice.call(wrap.querySelectorAll('.ps-nav-item'));
            var panels = Array.prototype.slice.call(wrap.querySelectorAll('.ps-panel'));
            var activeInput = document.getElementById('psActiveTab');

            function activateTab(tab, updateHash) {
                if (!tab) return;
                navItems.forEach(function(btn) {
                    btn.classList.toggle('is-active', btn.getAttribute('data-ps-tab') === tab);
                });
                panels.forEach(function(panel) {
                    panel.classList.toggle('is-active', panel.getAttribute('data-ps-panel') === tab);
                });
                if (activeInput) {
                    activeInput.value = tab;
                }
                if (updateHash && history.replaceState) {
                    history.replaceState(null, '', '#' + tab);
                }
            }

            navItems.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    activateTab(btn.getAttribute('data-ps-tab'), true);
                });
            });

            var hash = (window.location.hash || '').replace('#', '');
            if (hash === 'profile' || hash === 'billing' || hash === 'account') {
                activateTab(hash, false);
            }

            var avatarInput = document.getElementById('psAvatarInput');
            var avatarPreview = document.getElementById('psAvatarPreview');
            var summaryAvatar = document.getElementById('psSummaryAvatar');
            var removeAvatar = document.getElementById('psRemoveAvatar');
            var initial = summaryAvatar ? (summaryAvatar.getAttribute('data-initial') || '') : '';

            function setAvatarPreview(src) {
                if (!avatarPreview) return;
                if (src) {
                    avatarPreview.innerHTML = '<img src="' + src + '" alt="Profile photo">';
                    if (summaryAvatar) summaryAvatar.innerHTML = '<img src="' + src + '" alt="Profile photo">';
                } else {
                    var safeInitial = initial.replace(/[<>&"']/g, '');
                    avatarPreview.innerHTML = '<span>' + safeInitial + '</span>';
                    if (summaryAvatar) summaryAvatar.innerHTML = '<span>' + safeInitial + '</span>';
                }
            }

            if (avatarInput) {
                avatarInput.addEventListener('change', function() {
                    var file = avatarInput.files && avatarInput.files[0];
                    if (!file) return;
                    if (removeAvatar) removeAvatar.checked = false;
                    var reader = new FileReader();
                    reader.onload = function(e) { setAvatarPreview(e.target.result); };
                    reader.readAsDataURL(file);
                });
            }

            if (removeAvatar) {
                removeAvatar.addEventListener('change', function() {
                    if (removeAvatar.checked) {
                        if (avatarInput) avatarInput.value = '';
                        setAvatarPreview('');
                    }
                });
            }
        })();
        </script>
    <?php else: ?>
        <?php
        $totalUsers = count($users);
        $activeUsers = 0;
        foreach ($users as $uRow) {
            if (($uRow['status'] ?? 'active') === 'active') {
                $activeUsers++;
            }
        }
        $inactiveUsers = $totalUsers - $activeUsers;
        ?>
        <div class="ps-wrap ps-admin">
            <div class="ps-head">
                <div>
                    <div class="ps-eyebrow">User Management</div>
                    <h1 class="ps-title">User Management</h1>
                    <p class="ps-subtitle">Manage platform users and access credentials from one centralized hub.</p>
                </div>
                <a href="?action=add" class="ps-btn ps-btn-primary"><i class="fas fa-plus"></i> Add New User</a>
            </div>

            <?php echo $message; ?>

            <div class="ps-stats">
                <div class="ps-stat-card">
                    <span class="ps-stat-icon"><i class="fas fa-users"></i></span>
                    <div>
                        <div class="ps-stat-label">Total Users</div>
                        <div class="ps-stat-value"><?= $totalUsers ?></div>
                    </div>
                </div>
                <div class="ps-stat-card">
                    <span class="ps-stat-icon is-success"><i class="fas fa-user-check"></i></span>
                    <div>
                        <div class="ps-stat-label">Active Users</div>
                        <div class="ps-stat-value"><?= $activeUsers ?></div>
                    </div>
                </div>
                <div class="ps-stat-card">
                    <span class="ps-stat-icon is-danger"><i class="fas fa-user-slash"></i></span>
                    <div>
                        <div class="ps-stat-label">Inactive / Suspended</div>
                        <div class="ps-stat-value"><?= $inactiveUsers ?></div>
                    </div>
                </div>
            </div>

            <div class="ps-table-wrap">
                <?php if (empty($users)): ?>
                <div class="ps-empty"><i class="fas fa-users-slash" style="font-size: 1.5rem; display: block; margin-bottom: 0.5rem;"></i>No users found yet. Click "Add New User" to create the first account.</div>
                <?php else: ?>
                <table class="ps-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Contact</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <?php
                        $uName = trim((string) ($user['full_name'] ?? '')) ?: (string) ($user['username'] ?? 'User');
                        $uInitial = strtoupper(mb_substr($uName, 0, 1));
                        $uAvatar = trim((string) ($user['avatar'] ?? ''));
                        $uStatus = (string) ($user['status'] ?? 'active');
                        $uStatusClass = in_array($uStatus, ['active', 'inactive', 'suspended'], true) ? $uStatus : 'inactive';
                        $uLocation = trim(implode(', ', array_filter([trim((string) ($user['city'] ?? '')), trim((string) ($user['country'] ?? ''))])));
                        ?>
                        <tr>
                            <td>
                                <div class="ps-user-cell">
                                    <div class="ps-user-avatar">
                                        <?php if ($uAvatar !== '' && function_exists('media_url')): ?>
                                        <img src="<?= $h(media_url($uAvatar)) ?>" alt="">
                                        <?php else: ?>
                                        <?= $h($uInitial) ?>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <div class="ps-user-name"><?= $h($uName) ?></div>
                                        <div class="ps-user-sub">@<?= $h($user['username'] ?? '') ?> &middot; #<?= str_pad((string) ($user['id'] ?? ''), 4, '0', STR_PAD_LEFT) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div><?= $h($user['email'] ?? '') ?></div>
                                <div class="ps-user-sub"><?= $h(($user['phone'] ?? '') !== '' ? $user['phone'] : 'No phone') ?></div>
                            </td>
                            <td>
                                <div><?= $h($uLocation !== '' ? $uLocation : '—') ?></div>
                                <div class="ps-user-sub"><?= !empty($user['email_verified']) ? 'Email verified' : 'Email unverified' ?></div>
                            </td>
                            <td>
                                <span class="ps-status-badge is-<?= $h($uStatusClass) ?>"><?= $h(ucfirst($uStatus)) ?></span>
                            </td>
                            <td>
                                <div><?= date('M d, Y', strtotime((string) ($user['created_at'] ?? ''))) ?></div>
                                <div class="ps-user-sub"><?= date('H:i A', strtotime((string) ($user['created_at'] ?? ''))) ?></div>
                            </td>
                            <td>
                                <div class="ps-row-actions">
                                    <a href="../api/impersonate_user.php?id=<?= (int) $user['id'] ?>" class="ps-icon-btn is-success" title="Login As User"><i class="fas fa-user-secret"></i></a>
                                    <a href="?action=edit&id=<?= (int) $user['id'] ?>" class="ps-icon-btn" title="Edit User"><i class="fas fa-pen"></i></a>
                                    <a href="?action=delete&id=<?= (int) $user['id'] ?>" class="ps-icon-btn is-danger" title="Remove User" onclick="return confirm('Delete this user account permanently?')"><i class="fas fa-trash-alt"></i></a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include dirname(__DIR__) . '/includes/footer.php'; ?>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const reveals = document.querySelectorAll('.reveal-node');
        reveals.forEach((el, i) => {
            setTimeout(() => el.classList.add('active'), i * 150);
        });
    });
</script>
</body>
</html>
