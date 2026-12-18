<?php
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$displayName = trim((string) ($admin['full_name'] ?? '')) ?: trim((string) ($admin['username'] ?? 'Admin'));
if ($displayName === '') { $displayName = 'Admin'; }
$initial = strtoupper(mb_substr($displayName, 0, 1));
$sel = static fn ($val, $cur) => (string) $val === (string) $cur ? 'selected' : '';
$bloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
$religions = ['Islam', 'Hinduism', 'Christianity', 'Buddhism', 'Other'];
$maritalStatuses = ['Single', 'Married', 'Divorced', 'Widowed'];
?>
<div class="main-content">
    <div class="admin-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; padding-bottom: 1rem; border-bottom: 1px solid var(--glass-border); flex-wrap: wrap; gap: 15px;">
        <div>
            <h1 style="margin: 0; font-size: 1.8rem; font-weight: 800;">My Profile</h1>
            <p style="margin: 4px 0 0; color: var(--text-muted);">Manage your complete personal, contact and professional details</p>
        </div>
        <a href="<?= site_url('admin/dashboard') ?>" class="admin-btn-outline"><i class="fas fa-arrow-left"></i> Back to Console</a>
    </div>

    <?php if ($message !== ''): ?>
        <div class="alert alert-success"><i class="fas fa-circle-check"></i><span><?= $h($message) ?></span></div>
    <?php endif ?>
    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><i class="fas fa-circle-exclamation"></i><span><?= $h($error) ?></span></div>
    <?php endif ?>

    <div class="glass-card admin-profile-card admin-profile-summary">
        <div class="admin-profile-avatar"><?= $h($initial) ?></div>
        <div class="admin-profile-meta">
            <h2><?= $h($displayName) ?></h2>
            <p><?= $h($admin['email'] ?? '') ?> &middot; @<?= $h($admin['username'] ?? '') ?></p>
        </div>
        <span class="admin-profile-role"><?= $h(ucfirst((string) ($admin['role'] ?? 'admin'))) ?></span>
    </div>

    <div class="glass-card admin-profile-card admin-profile-form-card">
        <form method="post" action="<?= $h(site_url('admin/profile')) ?>">
            <div class="admin-form-section-title"><i class="fas fa-id-card"></i> Basic Information</div>
            <div class="admin-form-grid">
                <div class="form-group">
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" class="form-control" value="<?= $h($admin['full_name'] ?? '') ?>" placeholder="John Doe">
                </div>
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control" value="<?= $h($admin['username'] ?? '') ?>" placeholder="Username" required>
                </div>
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" value="<?= $h($admin['email'] ?? '') ?>" placeholder="you@example.com" required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" class="form-control" value="<?= $h($admin['phone'] ?? '') ?>" placeholder="+880 1700-000000">
                </div>
                <div class="form-group">
                    <label for="alt_phone">Alternate Phone</label>
                    <input type="tel" id="alt_phone" name="alt_phone" class="form-control" value="<?= $h($admin['alt_phone'] ?? '') ?>" placeholder="Optional phone number">
                </div>
                <div class="form-group">
                    <label for="gender">Gender</label>
                    <select id="gender" name="gender" class="form-control">
                        <option value="" <?= $sel('', $admin['gender'] ?? '') ?>>Select Gender</option>
                        <option value="Male" <?= $sel('Male', $admin['gender'] ?? '') ?>>Male</option>
                        <option value="Female" <?= $sel('Female', $admin['gender'] ?? '') ?>>Female</option>
                        <option value="Other" <?= $sel('Other', $admin['gender'] ?? '') ?>>Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="date_of_birth">Date of Birth</label>
                    <input type="date" id="date_of_birth" name="date_of_birth" class="form-control" value="<?= $h($admin['date_of_birth'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="blood_group">Blood Group</label>
                    <select id="blood_group" name="blood_group" class="form-control">
                        <option value="" <?= $sel('', $admin['blood_group'] ?? '') ?>>Select Blood Group</option>
                        <?php foreach ($bloodGroups as $bg): ?>
                            <option value="<?= $h($bg) ?>" <?= $sel($bg, $admin['blood_group'] ?? '') ?>><?= $h($bg) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="nid">National ID / NID</label>
                    <input type="text" id="nid" name="nid" class="form-control" value="<?= $h($admin['nid'] ?? '') ?>" placeholder="National ID number">
                </div>
                <div class="form-group">
                    <label for="passport_number">Passport Number</label>
                    <input type="text" id="passport_number" name="passport_number" class="form-control" value="<?= $h($admin['passport_number'] ?? '') ?>" placeholder="Passport number">
                </div>
                <div class="form-group">
                    <label for="nationality">Nationality</label>
                    <input type="text" id="nationality" name="nationality" class="form-control" value="<?= $h($admin['nationality'] ?? '') ?>" placeholder="Bangladeshi">
                </div>
                <div class="form-group">
                    <label for="religion">Religion</label>
                    <select id="religion" name="religion" class="form-control">
                        <option value="" <?= $sel('', $admin['religion'] ?? '') ?>>Select Religion</option>
                        <?php foreach ($religions as $rel): ?>
                            <option value="<?= $h($rel) ?>" <?= $sel($rel, $admin['religion'] ?? '') ?>><?= $h($rel) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="marital_status">Marital Status</label>
                    <select id="marital_status" name="marital_status" class="form-control">
                        <option value="" <?= $sel('', $admin['marital_status'] ?? '') ?>>Select Status</option>
                        <?php foreach ($maritalStatuses as $ms): ?>
                            <option value="<?= $h($ms) ?>" <?= $sel($ms, $admin['marital_status'] ?? '') ?>><?= $h($ms) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
            </div>

            <div class="admin-form-section-title"><i class="fas fa-location-dot"></i> Address Information</div>
            <div class="admin-form-grid">
                <div class="form-group admin-form-full">
                    <label for="present_address">Present Address</label>
                    <textarea id="present_address" name="present_address" class="form-control" rows="2" placeholder="House, Road, Area..."><?= $h($admin['present_address'] ?? '') ?></textarea>
                </div>
                <div class="form-group admin-form-full">
                    <label for="permanent_address">Permanent Address</label>
                    <textarea id="permanent_address" name="permanent_address" class="form-control" rows="2" placeholder="Permanent address..."><?= $h($admin['permanent_address'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label for="city">City / District</label>
                    <input type="text" id="city" name="city" class="form-control" value="<?= $h($admin['city'] ?? '') ?>" placeholder="Dhaka">
                </div>
                <div class="form-group">
                    <label for="state">State / Division</label>
                    <input type="text" id="state" name="state" class="form-control" value="<?= $h($admin['state'] ?? '') ?>" placeholder="Dhaka Division">
                </div>
                <div class="form-group">
                    <label for="postal_code">Postal Code</label>
                    <input type="text" id="postal_code" name="postal_code" class="form-control" value="<?= $h($admin['postal_code'] ?? '') ?>" placeholder="1207">
                </div>
                <div class="form-group">
                    <label for="country">Country</label>
                    <input type="text" id="country" name="country" class="form-control" value="<?= $h($admin['country'] ?? '') ?>" placeholder="Bangladesh">
                </div>
            </div>

            <div class="admin-form-section-title"><i class="fas fa-briefcase"></i> Professional &amp; Social</div>
            <div class="admin-form-grid">
                <div class="form-group">
                    <label for="company">Company / Organization</label>
                    <input type="text" id="company" name="company" class="form-control" value="<?= $h($admin['company'] ?? '') ?>" placeholder="Company name">
                </div>
                <div class="form-group">
                    <label for="designation">Designation</label>
                    <input type="text" id="designation" name="designation" class="form-control" value="<?= $h($admin['designation'] ?? '') ?>" placeholder="Job title">
                </div>
                <div class="form-group">
                    <label for="department">Department</label>
                    <input type="text" id="department" name="department" class="form-control" value="<?= $h($admin['department'] ?? '') ?>" placeholder="Department">
                </div>
                <div class="form-group">
                    <label for="website">Website</label>
                    <input type="url" id="website" name="website" class="form-control" value="<?= $h($admin['website'] ?? '') ?>" placeholder="https://example.com">
                </div>
                <div class="form-group admin-form-full">
                    <label for="linkedin">LinkedIn Profile</label>
                    <input type="url" id="linkedin" name="linkedin" class="form-control" value="<?= $h($admin['linkedin'] ?? '') ?>" placeholder="https://linkedin.com/in/username">
                </div>
                <div class="form-group admin-form-full">
                    <label for="bio">Bio / Notes</label>
                    <textarea id="bio" name="bio" class="form-control" rows="3" placeholder="Short bio or additional notes..."><?= $h($admin['bio'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="admin-form-section-title"><i class="fas fa-shield-halved"></i> Change Password</div>
            <div class="admin-form-grid">
                <div class="form-group admin-form-full">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" class="form-control" placeholder="Enter current password" autocomplete="current-password">
                    <small style="display:block; margin-top:6px; color:var(--text-muted); font-size:0.78rem;">Leave blank if you don't want to change your password.</small>
                </div>
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" class="form-control" placeholder="At least 6 characters" autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Repeat new password" autocomplete="new-password">
                </div>
            </div>

            <div style="margin-top: 1.5rem;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-floppy-disk"></i> Save Changes</button>
            </div>
        </form>
    </div>
</div>
