<?php
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$displayName = trim((string) ($user['full_name'] ?? '')) ?: trim((string) ($user['username'] ?? 'User'));
if ($displayName === '') { $displayName = 'User'; }
$initial = strtoupper(mb_substr($displayName, 0, 1));
$sel = static fn ($val, $cur) => (string) $val === (string) $cur ? 'selected' : '';
$bloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
$religions = ['Islam', 'Hinduism', 'Christianity', 'Buddhism', 'Other'];
$maritalStatuses = ['Single', 'Married', 'Divorced', 'Widowed'];
?>
<?php if ($message !== ''): ?>
    <div class="up-alert success"><i class="fas fa-circle-check"></i><span><?= $h($message) ?></span></div>
<?php endif ?>
<?php if ($error !== ''): ?>
    <div class="up-alert error"><i class="fas fa-circle-exclamation"></i><span><?= $h($error) ?></span></div>
<?php endif ?>

<div class="up-card up-profile-summary" style="margin-top: 0;">
    <div class="up-profile-avatar"><?= $h($initial) ?></div>
    <div class="up-profile-meta">
        <h2><?= $h($displayName) ?></h2>
        <p><?= $h($user['email'] ?? '') ?> &middot; @<?= $h($user['username'] ?? '') ?></p>
    </div>
    <span class="up-badge active"><?= $h(ucfirst((string) ($user['role'] ?? 'user'))) ?></span>
</div>

<div class="up-card">
    <div class="up-card-head">
        <h2>Profile Details</h2>
    </div>
    <form method="post" action="<?= $h(site_url('user/profile')) ?>" class="up-form up-form-wide">
        <div class="up-section-title" style="margin-top: 0; padding-top: 0; border-top: none;">Basic Information</div>
        <div class="up-form-row">
            <div class="up-field">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" value="<?= $h($user['full_name'] ?? '') ?>" placeholder="Your full name" required>
            </div>
            <div class="up-field">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?= $h($user['username'] ?? '') ?>" placeholder="Username" required>
            </div>
        </div>
        <div class="up-form-row">
            <div class="up-field">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" value="<?= $h($user['email'] ?? '') ?>" placeholder="you@example.com" required>
            </div>
            <div class="up-field">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" value="<?= $h($user['phone'] ?? '') ?>" placeholder="+880 1700-000000">
            </div>
        </div>
        <div class="up-form-row">
            <div class="up-field">
                <label for="alt_phone">Alternate Phone</label>
                <input type="tel" id="alt_phone" name="alt_phone" value="<?= $h($user['alt_phone'] ?? '') ?>" placeholder="Optional phone number">
            </div>
            <div class="up-field">
                <label for="gender">Gender</label>
                <select id="gender" name="gender">
                    <option value="" <?= $sel('', $user['gender'] ?? '') ?>>Select Gender</option>
                    <option value="Male" <?= $sel('Male', $user['gender'] ?? '') ?>>Male</option>
                    <option value="Female" <?= $sel('Female', $user['gender'] ?? '') ?>>Female</option>
                    <option value="Other" <?= $sel('Other', $user['gender'] ?? '') ?>>Other</option>
                </select>
            </div>
        </div>
        <div class="up-form-row">
            <div class="up-field">
                <label for="date_of_birth">Date of Birth</label>
                <input type="date" id="date_of_birth" name="date_of_birth" value="<?= $h($user['date_of_birth'] ?? '') ?>">
            </div>
            <div class="up-field">
                <label for="blood_group">Blood Group</label>
                <select id="blood_group" name="blood_group">
                    <option value="" <?= $sel('', $user['blood_group'] ?? '') ?>>Select Blood Group</option>
                    <?php foreach ($bloodGroups as $bg): ?>
                        <option value="<?= $h($bg) ?>" <?= $sel($bg, $user['blood_group'] ?? '') ?>><?= $h($bg) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        </div>
        <div class="up-form-row">
            <div class="up-field">
                <label for="nid">National ID / NID</label>
                <input type="text" id="nid" name="nid" value="<?= $h($user['nid'] ?? '') ?>" placeholder="National ID number">
            </div>
            <div class="up-field">
                <label for="passport_number">Passport Number</label>
                <input type="text" id="passport_number" name="passport_number" value="<?= $h($user['passport_number'] ?? '') ?>" placeholder="Passport number">
            </div>
        </div>
        <div class="up-form-row">
            <div class="up-field">
                <label for="nationality">Nationality</label>
                <input type="text" id="nationality" name="nationality" value="<?= $h($user['nationality'] ?? '') ?>" placeholder="Bangladeshi">
            </div>
            <div class="up-field">
                <label for="religion">Religion</label>
                <select id="religion" name="religion">
                    <option value="" <?= $sel('', $user['religion'] ?? '') ?>>Select Religion</option>
                    <?php foreach ($religions as $rel): ?>
                        <option value="<?= $h($rel) ?>" <?= $sel($rel, $user['religion'] ?? '') ?>><?= $h($rel) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        </div>
        <div class="up-form-row">
            <div class="up-field">
                <label for="marital_status">Marital Status</label>
                <select id="marital_status" name="marital_status">
                    <option value="" <?= $sel('', $user['marital_status'] ?? '') ?>>Select Status</option>
                    <?php foreach ($maritalStatuses as $ms): ?>
                        <option value="<?= $h($ms) ?>" <?= $sel($ms, $user['marital_status'] ?? '') ?>><?= $h($ms) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        </div>

        <div class="up-section-title">Address Information</div>
        <div class="up-field">
            <label for="present_address">Present Address</label>
            <textarea id="present_address" name="present_address" rows="2" placeholder="House, Road, Area..."><?= $h($user['present_address'] ?? '') ?></textarea>
        </div>
        <div class="up-field">
            <label for="permanent_address">Permanent Address</label>
            <textarea id="permanent_address" name="permanent_address" rows="2" placeholder="Permanent address..."><?= $h($user['permanent_address'] ?? '') ?></textarea>
        </div>
        <div class="up-form-row">
            <div class="up-field">
                <label for="city">City / District</label>
                <input type="text" id="city" name="city" value="<?= $h($user['city'] ?? '') ?>" placeholder="Dhaka">
            </div>
            <div class="up-field">
                <label for="state">State / Division</label>
                <input type="text" id="state" name="state" value="<?= $h($user['state'] ?? '') ?>" placeholder="Dhaka Division">
            </div>
        </div>
        <div class="up-form-row">
            <div class="up-field">
                <label for="postal_code">Postal Code</label>
                <input type="text" id="postal_code" name="postal_code" value="<?= $h($user['postal_code'] ?? '') ?>" placeholder="1207">
            </div>
            <div class="up-field">
                <label for="country">Country</label>
                <input type="text" id="country" name="country" value="<?= $h($user['country'] ?? '') ?>" placeholder="Bangladesh">
            </div>
        </div>

        <div class="up-section-title">Professional &amp; Social</div>
        <div class="up-form-row">
            <div class="up-field">
                <label for="company">Company / Organization</label>
                <input type="text" id="company" name="company" value="<?= $h($user['company'] ?? '') ?>" placeholder="Company name">
            </div>
            <div class="up-field">
                <label for="designation">Designation</label>
                <input type="text" id="designation" name="designation" value="<?= $h($user['designation'] ?? '') ?>" placeholder="Job title">
            </div>
        </div>
        <div class="up-form-row">
            <div class="up-field">
                <label for="department">Department</label>
                <input type="text" id="department" name="department" value="<?= $h($user['department'] ?? '') ?>" placeholder="Department">
            </div>
            <div class="up-field">
                <label for="website">Website</label>
                <input type="url" id="website" name="website" value="<?= $h($user['website'] ?? '') ?>" placeholder="https://example.com">
            </div>
        </div>
        <div class="up-field">
            <label for="linkedin">LinkedIn Profile</label>
            <input type="url" id="linkedin" name="linkedin" value="<?= $h($user['linkedin'] ?? '') ?>" placeholder="https://linkedin.com/in/username">
        </div>
        <div class="up-field">
            <label for="bio">Bio / Notes</label>
            <textarea id="bio" name="bio" rows="3" placeholder="Short bio or additional notes..."><?= $h($user['bio'] ?? '') ?></textarea>
        </div>

        <div class="up-section-title">Change Password</div>
        <div class="up-field">
            <label for="current_password">Current Password</label>
            <input type="password" id="current_password" name="current_password" placeholder="Enter current password" autocomplete="current-password">
            <div class="up-hint">Leave blank if you don't want to change your password.</div>
        </div>
        <div class="up-form-row">
            <div class="up-field">
                <label for="new_password">New Password</label>
                <input type="password" id="new_password" name="new_password" placeholder="At least 6 characters" autocomplete="new-password">
            </div>
            <div class="up-field">
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Repeat new password" autocomplete="new-password">
            </div>
        </div>

        <button type="submit" class="up-btn"><i class="fas fa-floppy-disk"></i> Save Changes</button>
    </form>
</div>
