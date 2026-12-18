<?php
/**
 * Shared Fiverr-style profile settings form used by both the user panel and admin panel.
 *
 * @var array  $profile
 * @var string $formAction
 * @var bool   $isAdmin
 * @var string $message
 * @var string $error
 * @var string $activeTab
 * @var string $heading
 * @var string $subtitle
 * @var string $backUrl
 * @var string $backLabel
 * @var bool   $hideHead
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$isAdmin = ! empty($isAdmin);
$hideHead = ! empty($hideHead);
$message = $message ?? '';
$error = $error ?? '';
$heading = $heading ?? 'Profile Settings';
$subtitle = $subtitle ?? 'Manage your profile, billing address and account security.';
$backUrl = $backUrl ?? '';
$backLabel = $backLabel ?? 'Back';
$activeTab = in_array($activeTab ?? '', ['profile', 'billing', 'security'], true) ? $activeTab : 'profile';
$displayName = trim((string) ($profile['full_name'] ?? '')) ?: trim((string) ($profile['username'] ?? ($isAdmin ? 'Admin' : 'User')));
if ($displayName === '') {
    $displayName = $isAdmin ? 'Admin' : 'User';
}
$initial = strtoupper(mb_substr($displayName, 0, 1));
$avatar = trim((string) ($profile['avatar'] ?? ''));
$avatarUrl = $avatar !== '' ? media_url($avatar) : '';
$roleLabel = ucfirst((string) ($profile['role'] ?? ($isAdmin ? 'admin' : 'user')));
$sel = static fn ($val, $cur) => (string) $val === (string) $cur ? 'selected' : '';

$countries = function_exists('profile_country_list') ? profile_country_list() : [
    'Bangladesh', 'Afghanistan', 'Albania', 'Algeria', 'Argentina', 'Australia', 'Austria', 'Bahrain',
    'Belgium', 'Bhutan', 'Brazil', 'Bulgaria', 'Cambodia', 'Canada', 'China', 'Colombia', 'Croatia',
    'Cyprus', 'Czech Republic', 'Denmark', 'Egypt', 'Estonia', 'Ethiopia', 'Finland', 'France', 'Germany',
    'Ghana', 'Greece', 'Hong Kong', 'Hungary', 'Iceland', 'India', 'Indonesia', 'Iran', 'Iraq', 'Ireland',
    'Israel', 'Italy', 'Japan', 'Jordan', 'Kazakhstan', 'Kenya', 'Kuwait', 'Latvia', 'Lebanon', 'Lithuania',
    'Luxembourg', 'Malaysia', 'Maldives', 'Malta', 'Mexico', 'Mongolia', 'Morocco', 'Myanmar', 'Nepal',
    'Netherlands', 'New Zealand', 'Nigeria', 'Norway', 'Oman', 'Pakistan', 'Palestine', 'Peru', 'Philippines',
    'Poland', 'Portugal', 'Qatar', 'Romania', 'Russia', 'Saudi Arabia', 'Singapore', 'Slovakia', 'Slovenia',
    'South Africa', 'South Korea', 'Spain', 'Sri Lanka', 'Sweden', 'Switzerland', 'Taiwan', 'Thailand',
    'Tunisia', 'Turkey', 'Ukraine', 'United Arab Emirates', 'United Kingdom', 'United States', 'Uzbekistan',
    'Vietnam', 'Zimbabwe',
];
foreach (['country', 'billing_country'] as $countryKey) {
    $savedCountry = trim((string) ($profile[$countryKey] ?? ''));
    if ($savedCountry !== '' && ! in_array($savedCountry, $countries, true)) {
        $countries[] = $savedCountry;
    }
}

$completionFields = [
    'avatar', 'full_name', 'phone', 'country', 'city', 'present_address',
    'billing_country', 'billing_city', 'billing_address',
];
$filledCount = 0;
foreach ($completionFields as $completionField) {
    if (trim((string) ($profile[$completionField] ?? '')) !== '') {
        $filledCount++;
    }
}
$completion = (int) round(($filledCount / max(1, count($completionFields))) * 100);
?>
<link rel="stylesheet" href="<?= $h(asset_url('assets/css/profile-settings.css')) ?>">
<div class="ps-wrap <?= $isAdmin ? 'ps-admin' : 'ps-user' ?>">
    <?php if (! $hideHead): ?>
    <div class="ps-head">
        <div>
            <div class="ps-eyebrow"><?= $isAdmin ? 'Admin Account' : 'Account Settings' ?></div>
            <h1 class="ps-title"><?= $h($heading ?: 'Profile Settings') ?></h1>
            <p class="ps-subtitle"><?= $h($subtitle ?: 'Manage your profile, billing address and account security.') ?></p>
        </div>
        <?php if (! empty($backUrl)): ?>
        <a href="<?= $h($backUrl) ?>" class="ps-btn ps-btn-ghost"><i class="fas fa-arrow-left"></i> <?= $h($backLabel ?: 'Back') ?></a>
        <?php endif; ?>
    </div>
    <?php elseif (! empty($backUrl)): ?>
    <div class="ps-head ps-head-compact">
        <div></div>
        <a href="<?= $h($backUrl) ?>" class="ps-btn ps-btn-ghost"><i class="fas fa-arrow-left"></i> <?= $h($backLabel ?: 'Back') ?></a>
    </div>
    <?php endif; ?>

    <?php if ($message !== ''): ?>
    <div class="ps-alert is-success"><i class="fas fa-circle-check"></i><span><?= $h($message) ?></span></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
    <div class="ps-alert is-error"><i class="fas fa-circle-exclamation"></i><span><?= $h($error) ?></span></div>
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
            <p><?= $h($profile['email'] ?? '') ?> &middot; @<?= $h($profile['username'] ?? '') ?></p>
        </div>
        <div class="ps-summary-right">
            <span class="ps-role-badge"><?= $h($roleLabel) ?></span>
            <div class="ps-completion">
                <div class="ps-completion-head">
                    <span>Profile completeness</span>
                    <strong><?= $completion ?>%</strong>
                </div>
                <div class="ps-completion-bar"><span style="width: <?= $completion ?>%;"></span></div>
            </div>
        </div>
    </div>

    <form method="post" action="<?= $h($formAction) ?>" enctype="multipart/form-data" class="ps-form" id="psProfileForm">
        <input type="hidden" name="active_tab" id="psActiveTab" value="<?= $h($activeTab) ?>">
        <div class="ps-layout">
            <div class="ps-nav" role="tablist" aria-label="Profile settings sections" aria-orientation="horizontal">
                <button type="button" class="ps-nav-item <?= $activeTab === 'profile' ? 'is-active' : '' ?>" data-ps-tab="profile" role="tab">
                    <i class="fas fa-user"></i>
                    <span>Profile</span>
                </button>
                <button type="button" class="ps-nav-item <?= $activeTab === 'billing' ? 'is-active' : '' ?>" data-ps-tab="billing" role="tab">
                    <i class="fas fa-credit-card"></i>
                    <span>Billing Address</span>
                </button>
                <button type="button" class="ps-nav-item <?= $activeTab === 'security' ? 'is-active' : '' ?>" data-ps-tab="security" role="tab">
                    <i class="fas fa-lock"></i>
                    <span>Security</span>
                </button>
            </div>

            <div class="ps-content">
                <section class="ps-panel <?= $activeTab === 'profile' ? 'is-active' : '' ?>" data-ps-panel="profile">
                    <div class="ps-section">
                        <div class="ps-section-head">
                            <h2><i class="fas fa-camera"></i> Profile Photo</h2>
                            <p>Add a photo so buyers and admins can recognize you.</p>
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
                            <p>Your basic contact details used across your account.</p>
                        </div>
                        <div class="ps-grid">
                            <div class="ps-field">
                                <label for="full_name">Full Name <span class="ps-req">*</span></label>
                                <input type="text" id="full_name" name="full_name" value="<?= $h($profile['full_name'] ?? '') ?>" placeholder="Your full name" required>
                            </div>
                            <div class="ps-field">
                                <label for="username">Username <span class="ps-req">*</span></label>
                                <input type="text" id="username" name="username" value="<?= $h($profile['username'] ?? '') ?>" placeholder="Username" required>
                            </div>
                            <div class="ps-field">
                                <label for="email">Email Address <span class="ps-req">*</span></label>
                                <input type="email" id="email" name="email" value="<?= $h($profile['email'] ?? '') ?>" placeholder="you@example.com" required>
                            </div>
                            <div class="ps-field">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" value="<?= $h($profile['phone'] ?? '') ?>" placeholder="+880 1700-000000">
                            </div>
                        </div>
                    </div>

                    <div class="ps-section">
                        <div class="ps-section-head">
                            <h2><i class="fas fa-location-dot"></i> Location</h2>
                            <p>Your country and address help with orders and invoices.</p>
                        </div>
                        <div class="ps-grid">
                            <div class="ps-field">
                                <label for="country">Country</label>
                                <select id="country" name="country">
                                    <option value="">Select Country</option>
                                    <?php foreach ($countries as $country): ?>
                                    <option value="<?= $h($country) ?>" <?= $sel($country, $profile['country'] ?? '') ?>><?= $h($country) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="ps-field">
                                <label for="city">City / District</label>
                                <input type="text" id="city" name="city" value="<?= $h($profile['city'] ?? '') ?>" placeholder="Dhaka">
                            </div>
                            <div class="ps-field ps-field-full">
                                <label for="present_address">Street Address</label>
                                <textarea id="present_address" name="present_address" rows="2" placeholder="House, Road, Area..."><?= $h($profile['present_address'] ?? '') ?></textarea>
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
                                    <option value="<?= $h($country) ?>" <?= $sel($country, $profile['billing_country'] ?? '') ?>><?= $h($country) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="ps-field">
                                <label for="billing_city">City</label>
                                <input type="text" id="billing_city" name="billing_city" value="<?= $h($profile['billing_city'] ?? '') ?>" placeholder="City">
                            </div>
                            <div class="ps-field ps-field-full">
                                <label for="billing_address">Street Address</label>
                                <input type="text" id="billing_address" name="billing_address" value="<?= $h($profile['billing_address'] ?? '') ?>" placeholder="House, Road, Area...">
                            </div>
                        </div>
                    </div>
                </section>

                <section class="ps-panel <?= $activeTab === 'security' ? 'is-active' : '' ?>" data-ps-panel="security">
                    <div class="ps-section">
                        <div class="ps-section-head">
                            <h2><i class="fas fa-lock"></i> Change Password</h2>
                            <p>Leave these fields blank if you don't want to change your password.</p>
                        </div>
                        <div class="ps-grid">
                            <div class="ps-field ps-field-full">
                                <label for="current_password">Current Password</label>
                                <input type="password" id="current_password" name="current_password" placeholder="Enter current password" autocomplete="current-password">
                            </div>
                            <div class="ps-field">
                                <label for="new_password">New Password</label>
                                <input type="password" id="new_password" name="new_password" placeholder="At least 6 characters" autocomplete="new-password">
                            </div>
                            <div class="ps-field">
                                <label for="confirm_password">Confirm New Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" placeholder="Repeat new password" autocomplete="new-password">
                            </div>
                        </div>
                    </div>
                </section>

                <div class="ps-footer">
                    <button type="submit" class="ps-btn ps-btn-primary"><i class="fas fa-floppy-disk"></i> Save Changes</button>
                    <?php if (! empty($backUrl)): ?>
                    <a href="<?= $h($backUrl) ?>" class="ps-btn ps-btn-ghost">Cancel</a>
                    <?php endif; ?>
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
    if (hash === 'profile' || hash === 'billing' || hash === 'security') {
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
