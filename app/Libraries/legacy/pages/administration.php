<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

require_once dirname(__DIR__) . '/models/User.php';
$userModel = new User();

$adminRoles = User::adminRoles();
$adminRoleKeys = array_keys($adminRoles);
$roleClassMap = [
    'admin'     => 'role-admin',
    'manager'   => 'role-manager',
    'editor'    => 'role-editor',
    'moderator' => 'role-moderator',
    'support'   => 'role-support',
];

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = '';

$edit_user = ($action === 'edit' && $id > 0) ? $userModel->getUserById($id) : null;
if ($edit_user && !isset($adminRoles[$edit_user['role'] ?? ''])) {
    header('Location: administration.php');
    exit;
}

$formData = [
    'full_name'         => '',
    'username'          => '',
    'email'             => '',
    'phone'             => '',
    'alt_phone'         => '',
    'gender'            => '',
    'date_of_birth'     => '',
    'blood_group'       => '',
    'nid'               => '',
    'passport_number'   => '',
    'nationality'       => '',
    'religion'          => '',
    'marital_status'    => '',
    'present_address'   => '',
    'permanent_address' => '',
    'city'              => '',
    'state'             => '',
    'postal_code'       => '',
    'country'           => '',
    'company'           => '',
    'designation'       => '',
    'department'        => '',
    'website'           => '',
    'linkedin'          => '',
    'bio'               => '',
    'role'              => 'admin',
    'status'            => 'active',
    'email_verified'    => 0,
];
if ($edit_user) {
    $formData = array_merge($formData, $edit_user);
}

$errorHtml = static function (string $text): string {
    return '<div class="alert alert-danger glass-card" style="border-left: 4px solid var(--danger);">' . htmlspecialchars($text) . '</div>';
};

// --- Action Logic (BEFORE HEADERS) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $textFields = [
        'full_name', 'username', 'email', 'phone', 'alt_phone', 'gender', 'date_of_birth',
        'blood_group', 'nid', 'passport_number', 'nationality', 'religion', 'marital_status',
        'present_address', 'permanent_address', 'city', 'state', 'postal_code', 'country',
        'company', 'designation', 'department', 'website', 'linkedin', 'bio',
    ];
    $data = [];
    foreach ($textFields as $field) {
        $data[$field] = trim((string) ($_POST[$field] ?? ''));
    }
    $postedRole = (string) ($_POST['role'] ?? 'admin');
    $data['role'] = isset($adminRoles[$postedRole]) ? $postedRole : 'admin';
    $data['status'] = in_array($_POST['status'] ?? 'active', ['active', 'inactive', 'suspended'], true) ? $_POST['status'] : 'active';
    $data['email_verified'] = !empty($_POST['email_verified']) ? 1 : 0;
    $data['password'] = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    $formData = array_merge($formData, $data);

    $validationError = '';
    if ($data['full_name'] === '' || $data['username'] === '' || $data['email'] === '') {
        $validationError = 'Full name, username and email are required.';
    } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $validationError = 'Please enter a valid email address.';
    } elseif ($action === 'add' && $data['password'] === '') {
        $validationError = 'Password is required.';
    } elseif ($data['password'] !== '' && $data['password'] !== $confirmPassword) {
        $validationError = 'Passwords do not match.';
    } elseif ($data['date_of_birth'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['date_of_birth'])) {
        $validationError = 'Please enter a valid date of birth.';
    }

    if ($validationError !== '') {
        $message = $errorHtml($validationError);
    } elseif ($action === 'add') {
        if ($userModel->createUser($data)) {
            header("Location: administration.php?msg=created");
            exit;
        } else {
            $message = $errorHtml('Failed to create administration account.');
        }
    } elseif ($action === 'edit' && $id > 0) {
        if ($userModel->updateUser($id, $data)) {
            header("Location: administration.php?msg=updated");
            exit;
        } else {
            $message = $errorHtml('Update failed. Please check your inputs.');
        }
    }
}

if ($action === 'delete' && $id > 0) {
    $deleteUser = $userModel->getUserById($id);
    $currentUserId = (int) ($_SESSION['user_id'] ?? 0);
    if ($deleteUser && isset($adminRoles[$deleteUser['role'] ?? '']) && (int) $deleteUser['id'] !== $currentUserId && $userModel->deleteUser($id)) {
        header("Location: administration.php?msg=deleted");
        exit;
    }
    header("Location: administration.php");
    exit;
}

$page_title = "Administration";
$current_page = "administration.php";
require_once dirname(__DIR__) . '/includes/header.php';

$msg_type = $_GET['msg'] ?? '';
if ($msg_type === 'created') $message = '<div class="alert alert-success glass-card" style="background: rgba(var(--success-rgb), 0.1); border-left: 4px solid var(--success); color: var(--success-light);">Administration account created successfully.</div>';
if ($msg_type === 'updated') $message = '<div class="alert alert-success glass-card" style="background: rgba(var(--primary-rgb), 0.1); border-left: 4px solid var(--primary); color: var(--primary-light);">Administration profile updated successfully.</div>';
if ($msg_type === 'deleted') $message = '<div class="alert alert-danger glass-card" style="background: rgba(var(--primary-rgb), 0.1); border-left: 4px solid var(--danger); color: var(--danger-light);">Administration account has been removed.</div>';

$users = $userModel->getUsersByRoles($adminRoleKeys);
$currentUserId = (int) ($_SESSION['user_id'] ?? 0);
?>
<div class="main-content">
    <style>
        /* CORONA Dark UI Theme Realignment */
        .glass-card {
            background: var(--bg-card) !important;
            border: 1px solid rgba(255, 255, 255, 0.02) !important;
            border-radius: 12px !important;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.45) !important;
            backdrop-filter: none !important;
            padding: 2rem !important;
        }

        .input-wrap { position: relative; margin-bottom: 1.5rem; }
        .input-wrap label { 
            display: block; 
            margin-bottom: 0.5rem; 
            font-size: 0.72rem; 
            font-weight: 700; 
            color: var(--text-muted); 
            text-transform: uppercase; 
            letter-spacing: 1px; 
            padding-left: 0.2rem;
        }
        
        .input-field-container { position: relative; }
        .input-field-container i { 
            position: absolute; 
            left: 1rem; 
            top: 50%; 
            transform: translateY(-50%); 
            color: var(--text-muted); 
            font-size: 0.95rem; 
            pointer-events: none; 
            transition: all 0.2s ease; 
        }

        .form-control-premium { 
            padding-left: 2.8rem !important; 
            background: var(--bg-input) !important; 
            border: 1px solid var(--border-color) !important; 
            height: 2.8rem !important; 
            border-radius: 10px !important; 
            color: #ffffff !important;
            font-size: 0.85rem !important;
            transition: border-color 0.2s ease;
        }

        .form-control-premium:focus { 
            border-color: var(--primary) !important; 
            background: var(--bg-input) !important;
            box-shadow: 0 0 0 2px rgba(var(--primary-rgb), 0.15) !important;
        }

        .form-control-premium:focus ~ i { color: var(--primary); }

        textarea.form-control-premium {
            padding-left: 2.8rem !important;
            padding-top: 0.75rem !important;
            height: auto !important;
            min-height: 90px;
            resize: vertical;
            line-height: 1.5;
        }

        .form-section-title {
            font-size: 0.76rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: var(--primary);
            margin: 1.75rem 0 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        }

        .user-avatar { 
            width: 40px; 
            height: 40px; 
            border-radius: 10px; 
            background: var(--bg-darker); 
            border: 1px solid rgba(255,255,255,0.05); 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-weight: 700; 
            color: #fff; 
            font-size: 1.1rem; 
        }
        
        .role-badge { 
            padding: 4px 10px; 
            border-radius: 10px; 
            font-size: 0.68rem; 
            font-weight: 700; 
            text-transform: uppercase; 
            letter-spacing: 0.5px; 
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .role-admin { background: rgba(var(--danger-rgb), 0.1); color: var(--danger); border: 1px solid rgba(var(--danger-rgb), 0.15); }
        .role-manager { background: rgba(var(--primary-rgb), 0.1); color: var(--primary); border: 1px solid rgba(var(--primary-rgb), 0.15); }
        .role-editor { background: rgba(168, 85, 247, 0.1); color: var(--secondary); border: 1px solid rgba(168, 85, 247, 0.15); }
        .role-moderator { background: rgba(var(--warning-rgb), 0.1); color: var(--warning); border: 1px solid rgba(var(--warning-rgb), 0.15); }
        .role-support { background: rgba(var(--success-rgb), 0.1); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.15); }

        .data-table tr { 
            transition: background 0.2s ease; 
        }
        .data-table tr:hover { 
            background: rgba(255, 255, 255, 0.01) !important; 
        }

        .action-btns { display: flex; gap: 0.5rem; justify-content: flex-end; }
        .btn-round { 
            width: 32px; 
            height: 32px; 
            border-radius: 10px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            background: rgba(255,255,255,0.02); 
            border: 1px solid rgba(255,255,255,0.05); 
            color: var(--text-muted); 
            transition: all 0.2s ease; 
            cursor: pointer; 
            text-decoration: none; 
        }
        .btn-round:hover { 
            background: rgba(255,255,255,0.05); 
            color: #fff; 
            border-color: rgba(255,255,255,0.1); 
        }
        .btn-round.delete-btn:hover { 
            background: rgba(var(--danger-rgb), 0.1); 
            color: var(--danger); 
            border-color: rgba(var(--danger-rgb), 0.15); 
        }

        .premium-update-btn {
            background: var(--primary);
            border: 1px solid var(--primary);
            height: 2.8rem;
            border-radius: 10px;
            color: #fff;
            font-weight: 700;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            box-shadow: none;
            transition: all 0.2s ease;
            position: relative;
            overflow: hidden;
            cursor: pointer;
        }

        .premium-update-btn:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
        }

        .reveal-node { opacity: 0; transform: translateY(15px); transition: 0.5s cubic-bezier(0.25, 1, 0.5, 1); }
        .reveal-node.active { opacity: 1; transform: translateY(0); }

        /* Responsiveness Styling Rules */
        @media (max-width: 768px) {
            .glass-card {
                padding: 1.25rem !important;
            }
            .action-btns {
                justify-content: flex-start;
            }
            .reveal-node[style*="display: flex"] {
                flex-direction: column !important;
                align-items: flex-start !important;
                gap: 15px !important;
            }
            .reveal-node[style*="display: flex"] > a,
            .reveal-node[style*="display: flex"] > div {
                width: 100% !important;
            }
            .reveal-node[style*="display: flex"] > a {
                display: block !important;
                text-align: center !important;
            }
            .btn-round {
                width: 36px;
                height: 36px;
            }
        }
    </style>
        <div class="reveal-node active" style="margin-bottom: 3.5rem; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h1 class="text-premium-glow" style="font-size: 2.5rem; margin-bottom: 0.5rem;"><?php echo ($action === 'add' ? 'Create Administration User' : ($action === 'edit' ? 'Edit Administration Profile' : 'Administration')); ?></h1>
                <p class="text-secondary" style="font-size: 1rem;">Manage administration accounts, roles and permissions from one centralized hub.</p>
            </div>
            
            <?php if ($action !== 'list'): ?>
                <a href="administration.php" class="btn btn-secondary" style="border-radius: 10px; padding: 0.6rem 1.2rem; font-size: 0.85rem;"><i class="fas fa-arrow-left me-2"></i> Back to List</a>
            <?php else: ?>
                <div style="display: flex; gap: 0.6rem; flex-wrap: wrap;">
                    <a href="role_manager.php" class="btn btn-secondary" style="border-radius: 10px; padding: 0.6rem 1.2rem; font-size: 0.85rem;"><i class="fas fa-user-tag me-2"></i> Role Manager</a>
                    <a href="permission_manager.php" class="btn btn-secondary" style="border-radius: 10px; padding: 0.6rem 1.2rem; font-size: 0.85rem;"><i class="fas fa-key me-2"></i> Permission Manager</a>
                    <a href="?action=add" class="btn btn-primary" style="border-radius: 10px; padding: 0.6rem 1.2rem; font-size: 0.85rem; box-shadow: none;"><i class="fas fa-plus me-2"></i> Add Administration User</a>
                </div>
            <?php endif; ?>
        </div>

        <?php echo $message; ?>

        <?php if ($action === 'add' || $action === 'edit'): ?>
            <?php
            $sel = static function ($val, $cur) { return (string) $val === (string) $cur ? 'selected' : ''; };
            $fv = static function ($key) use ($formData) { return htmlspecialchars((string) ($formData[$key] ?? '')); };
            ?>
            <div class="glass-card reveal-node active bento-container" style="max-width: 900px; margin: 0 auto;">
                <div class="form-section">
                    <form action="?action=<?php echo $action; ?><?php echo $id ? '&id='.$id : ''; ?>" method="POST">
                        <div class="form-section-title" style="margin-top: 0;"><i class="fas fa-id-card me-2"></i>Basic Information</div>
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="input-wrap">
                                    <label>Full Name</label>
                                    <div class="input-field-container">
                                        <input type="text" name="full_name" class="form-control form-control-premium" value="<?php echo $fv('full_name'); ?>" placeholder="John Doe" required>
                                        <i class="fas fa-user-circle"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="input-wrap">
                                    <label>Username</label>
                                    <div class="input-field-container">
                                        <input type="text" name="username" class="form-control form-control-premium" value="<?php echo $fv('username'); ?>" placeholder="johndoe_01" required>
                                        <i class="fas fa-at"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="input-wrap">
                                    <label>Email Address</label>
                                    <div class="input-field-container">
                                        <input type="email" name="email" class="form-control form-control-premium" value="<?php echo $fv('email'); ?>" placeholder="john@example.com" required>
                                        <i class="fas fa-envelope"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="input-wrap">
                                    <label>Phone Number</label>
                                    <div class="input-field-container">
                                        <input type="tel" name="phone" class="form-control form-control-premium" value="<?php echo $fv('phone'); ?>" placeholder="+880 1700-000000">
                                        <i class="fas fa-phone"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="input-wrap">
                                    <label>Alternate Phone</label>
                                    <div class="input-field-container">
                                        <input type="tel" name="alt_phone" class="form-control form-control-premium" value="<?php echo $fv('alt_phone'); ?>" placeholder="Optional phone number">
                                        <i class="fas fa-phone-volume"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="input-wrap">
                                    <label>Gender</label>
                                    <div class="input-field-container">
                                        <select name="gender" class="form-control form-control-premium">
                                            <option value="" <?php echo $sel('', $formData['gender'] ?? ''); ?>>Select Gender</option>
                                            <option value="Male" <?php echo $sel('Male', $formData['gender'] ?? ''); ?>>Male</option>
                                            <option value="Female" <?php echo $sel('Female', $formData['gender'] ?? ''); ?>>Female</option>
                                            <option value="Other" <?php echo $sel('Other', $formData['gender'] ?? ''); ?>>Other</option>
                                        </select>
                                        <i class="fas fa-venus-mars"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="input-wrap">
                                    <label>Date of Birth</label>
                                    <div class="input-field-container">
                                        <input type="date" name="date_of_birth" class="form-control form-control-premium" value="<?php echo $fv('date_of_birth'); ?>">
                                        <i class="fas fa-calendar-day"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="input-wrap">
                                    <label>Blood Group</label>
                                    <div class="input-field-container">
                                        <select name="blood_group" class="form-control form-control-premium">
                                            <option value="" <?php echo $sel('', $formData['blood_group'] ?? ''); ?>>Select Blood Group</option>
                                            <?php foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $bg): ?>
                                                <option value="<?php echo $bg; ?>" <?php echo $sel($bg, $formData['blood_group'] ?? ''); ?>><?php echo $bg; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <i class="fas fa-droplet"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="input-wrap">
                                    <label>National ID / NID</label>
                                    <div class="input-field-container">
                                        <input type="text" name="nid" class="form-control form-control-premium" value="<?php echo $fv('nid'); ?>" placeholder="National ID number">
                                        <i class="fas fa-id-card"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="input-wrap">
                                    <label>Passport Number</label>
                                    <div class="input-field-container">
                                        <input type="text" name="passport_number" class="form-control form-control-premium" value="<?php echo $fv('passport_number'); ?>" placeholder="Passport number">
                                        <i class="fas fa-passport"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-4">
                            <div class="col-md-4">
                                <div class="input-wrap">
                                    <label>Nationality</label>
                                    <div class="input-field-container">
                                        <input type="text" name="nationality" class="form-control form-control-premium" value="<?php echo $fv('nationality'); ?>" placeholder="Bangladeshi">
                                        <i class="fas fa-flag"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="input-wrap">
                                    <label>Religion</label>
                                    <div class="input-field-container">
                                        <select name="religion" class="form-control form-control-premium">
                                            <option value="" <?php echo $sel('', $formData['religion'] ?? ''); ?>>Select Religion</option>
                                            <?php foreach (['Islam', 'Hinduism', 'Christianity', 'Buddhism', 'Other'] as $rel): ?>
                                                <option value="<?php echo $rel; ?>" <?php echo $sel($rel, $formData['religion'] ?? ''); ?>><?php echo $rel; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <i class="fas fa-hands-praying"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="input-wrap">
                                    <label>Marital Status</label>
                                    <div class="input-field-container">
                                        <select name="marital_status" class="form-control form-control-premium">
                                            <option value="" <?php echo $sel('', $formData['marital_status'] ?? ''); ?>>Select Status</option>
                                            <?php foreach (['Single', 'Married', 'Divorced', 'Widowed'] as $ms): ?>
                                                <option value="<?php echo $ms; ?>" <?php echo $sel($ms, $formData['marital_status'] ?? ''); ?>><?php echo $ms; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <i class="fas fa-heart"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-section-title"><i class="fas fa-location-dot me-2"></i>Address Information</div>
                        <div class="row g-4">
                            <div class="col-md-12">
                                <div class="input-wrap">
                                    <label>Present Address</label>
                                    <div class="input-field-container">
                                        <textarea name="present_address" class="form-control form-control-premium" placeholder="House, Road, Area..."><?php echo $fv('present_address'); ?></textarea>
                                        <i class="fas fa-house"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row g-4">
                            <div class="col-md-12">
                                <div class="input-wrap">
                                    <label>Permanent Address</label>
                                    <div class="input-field-container">
                                        <textarea name="permanent_address" class="form-control form-control-premium" placeholder="Permanent address..."><?php echo $fv('permanent_address'); ?></textarea>
                                        <i class="fas fa-map-pin"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="input-wrap">
                                    <label>City / District</label>
                                    <div class="input-field-container">
                                        <input type="text" name="city" class="form-control form-control-premium" value="<?php echo $fv('city'); ?>" placeholder="Dhaka">
                                        <i class="fas fa-city"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="input-wrap">
                                    <label>State / Division</label>
                                    <div class="input-field-container">
                                        <input type="text" name="state" class="form-control form-control-premium" value="<?php echo $fv('state'); ?>" placeholder="Dhaka Division">
                                        <i class="fas fa-map"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="input-wrap">
                                    <label>Postal Code</label>
                                    <div class="input-field-container">
                                        <input type="text" name="postal_code" class="form-control form-control-premium" value="<?php echo $fv('postal_code'); ?>" placeholder="1207">
                                        <i class="fas fa-envelope-open-text"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="input-wrap">
                                    <label>Country</label>
                                    <div class="input-field-container">
                                        <input type="text" name="country" class="form-control form-control-premium" value="<?php echo $fv('country'); ?>" placeholder="Bangladesh">
                                        <i class="fas fa-globe"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-section-title"><i class="fas fa-briefcase me-2"></i>Professional &amp; Social</div>
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="input-wrap">
                                    <label>Company / Organization</label>
                                    <div class="input-field-container">
                                        <input type="text" name="company" class="form-control form-control-premium" value="<?php echo $fv('company'); ?>" placeholder="Company name">
                                        <i class="fas fa-building"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="input-wrap">
                                    <label>Designation</label>
                                    <div class="input-field-container">
                                        <input type="text" name="designation" class="form-control form-control-premium" value="<?php echo $fv('designation'); ?>" placeholder="Job title">
                                        <i class="fas fa-user-tie"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="input-wrap">
                                    <label>Department</label>
                                    <div class="input-field-container">
                                        <input type="text" name="department" class="form-control form-control-premium" value="<?php echo $fv('department'); ?>" placeholder="Department">
                                        <i class="fas fa-sitemap"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="input-wrap">
                                    <label>Website</label>
                                    <div class="input-field-container">
                                        <input type="url" name="website" class="form-control form-control-premium" value="<?php echo $fv('website'); ?>" placeholder="https://example.com">
                                        <i class="fas fa-globe"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row g-4">
                            <div class="col-md-12">
                                <div class="input-wrap">
                                    <label>LinkedIn Profile</label>
                                    <div class="input-field-container">
                                        <input type="url" name="linkedin" class="form-control form-control-premium" value="<?php echo $fv('linkedin'); ?>" placeholder="https://linkedin.com/in/username">
                                        <i class="fab fa-linkedin"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row g-4">
                            <div class="col-md-12">
                                <div class="input-wrap">
                                    <label>Bio / Notes</label>
                                    <div class="input-field-container">
                                        <textarea name="bio" class="form-control form-control-premium" placeholder="Short bio or additional notes..."><?php echo $fv('bio'); ?></textarea>
                                        <i class="fas fa-pen"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-section-title"><i class="fas fa-shield-halved me-2"></i>Account &amp; Access</div>
                        <div class="row g-4">
                            <div class="col-md-4">
                                <div class="input-wrap">
                                    <label><?php echo $action === 'add' ? 'Set Password' : 'Change Password (optional)'; ?></label>
                                    <div class="input-field-container">
                                        <input type="password" name="password" class="form-control form-control-premium" placeholder="••••••••••••" <?php echo $action === 'add' ? 'required' : ''; ?>>
                                        <i class="fas fa-lock"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="input-wrap">
                                    <label>Confirm Password</label>
                                    <div class="input-field-container">
                                        <input type="password" name="confirm_password" class="form-control form-control-premium" placeholder="••••••••••••" <?php echo $action === 'add' ? 'required' : ''; ?>>
                                        <i class="fas fa-lock"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="input-wrap">
                                    <label>Administration Role</label>
                                    <div class="input-field-container">
                                        <select name="role" class="form-control form-control-premium" required>
                                            <?php foreach ($adminRoles as $roleKey => $roleLabel): ?>
                                                <option value="<?php echo htmlspecialchars($roleKey); ?>" <?php echo $sel($roleKey, $formData['role'] ?? 'admin'); ?>><?php echo htmlspecialchars($roleLabel); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <i class="fas fa-user-shield"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="input-wrap">
                                    <label>Account Status</label>
                                    <div class="input-field-container">
                                        <select name="status" class="form-control form-control-premium" required>
                                            <option value="active" <?php echo $sel('active', $formData['status'] ?? 'active'); ?>>Active</option>
                                            <option value="inactive" <?php echo $sel('inactive', $formData['status'] ?? 'active'); ?>>Inactive</option>
                                            <option value="suspended" <?php echo $sel('suspended', $formData['status'] ?? 'active'); ?>>Suspended</option>
                                        </select>
                                        <i class="fas fa-toggle-on"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="input-wrap">
                                    <label>Email Verified</label>
                                    <div class="input-field-container">
                                        <select name="email_verified" class="form-control form-control-premium">
                                            <option value="0" <?php echo $sel('0', $formData['email_verified'] ?? 0); ?>>Unverified</option>
                                            <option value="1" <?php echo $sel('1', $formData['email_verified'] ?? 0); ?>>Verified</option>
                                        </select>
                                        <i class="fas fa-envelope-circle-check"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div style="margin-top: 1rem;">
                            <button type="submit" class="btn premium-update-btn w-100 magnetic-btn">
                                <i class="fas fa-magic me-2"></i> <?php echo $action === 'add' ? 'Authorize & Create Account' : 'Commit Profile Changes'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="data-table-container reveal-node active">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>User Identity</th>
                                <th>Contact Information</th>
                                <th>Administration Role</th>
                                <th>Registration Date</th>
                                <th style="text-align: right; padding-right: 2rem;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                            <?php $badgeClass = $roleClassMap[$user['role']] ?? 'role-admin'; ?>
                            <?php $displayName = trim((string)($user['full_name'] ?? '')) !== '' ? $user['full_name'] : ($user['username'] ?? 'User'); ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 1rem;">
                                        <div class="user-avatar">
                                            <?php echo strtoupper(substr($displayName, 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div style="font-weight: 600; color: #fff;"><?php echo htmlspecialchars($displayName); ?></div>
                                            <div class="small text-muted">ID: #<?php echo str_pad($user['id'], 4, '0', STR_PAD_LEFT); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div style="color: var(--text-primary);"><?php echo htmlspecialchars($user['email']); ?></div>
                                    <div style="font-size: 0.8rem; color: var(--text-muted);">@<?php echo htmlspecialchars($user['username']); ?></div>
                                </td>
                                <td>
                                    <span class="role-badge <?php echo $badgeClass; ?>"><?php echo htmlspecialchars($adminRoles[$user['role']] ?? ucfirst($user['role'])); ?></span>
                                </td>
                                <td>
                                    <div class="text-secondary small fw-bold"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></div>
                                    <div style="font-size: 0.7rem; color: var(--text-muted);"><?php echo date('H:i A', strtotime($user['created_at'])); ?></div>
                                </td>
                                <td style="padding-right: 2rem;">
                                    <div class="action-btns">
                                        <a href="?action=edit&id=<?php echo $user['id']; ?>" class="btn-round" title="Edit Parameters">
                                            <i class="fas fa-pen"></i>
                                        </a>
                                        <?php if ((int) $user['id'] !== $currentUserId): ?>
                                        <a href="?action=delete&id=<?php echo $user['id']; ?>" class="btn-round delete-btn" title="Remove User" onclick="return confirm('Delete this administration account permanently?')">
                                            <i class="fas fa-trash-alt"></i>
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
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

            // Magnetic Button Effect
            const magneticBtns = document.querySelectorAll('.magnetic-btn');
            magneticBtns.forEach(btn => {
                btn.addEventListener('mousemove', e => {
                    const rect = btn.getBoundingClientRect();
                    const x = e.clientX - rect.left - rect.width / 2;
                    const y = e.clientY - rect.top - rect.height / 2;
                    btn.style.transform = `translate(${x * 0.3}px, ${y * 0.5}px)`;
                });
                btn.addEventListener('mouseleave', e => {
                    btn.style.transform = `translate(0px, 0px)`;
                });
            });
        });
    </script>
</body>
</html>
