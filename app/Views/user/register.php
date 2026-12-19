<?php
$siteName = (string) setting('site_name', 'NUR LAB');
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$old = is_array($old ?? null) ? $old : [];
$val = static fn (string $key): string => (string) ($old[$key] ?? '');
$sel = static fn ($option, $current) => (string) $option === (string) $current ? 'selected' : '';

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
    $savedCountry = trim($val($countryKey));
    if ($savedCountry !== '' && ! in_array($savedCountry, $countries, true)) {
        $countries[] = $savedCountry;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= esc(csrf_hash(), 'attr') ?>">
    <title>Create Account - <?= $h($siteName) ?></title>
    <?php if ($favicon = setting('site_favicon')): ?>
    <link rel="icon" type="image/x-icon" href="<?= $h(media_url($favicon)) ?>">
    <?php endif ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= asset_url('assets/css/user-panel.css') ?>">
<link rel="stylesheet" href="<?= asset_url('assets/css/toast.css') ?>">
    <script src="<?= asset_url('assets/js/csrf.js') ?>"></script>
</head>
<body class="up-auth-body">
<div class="up-auth-card" style="max-width: 620px;">
    <div class="up-auth-logo">
        <?php if ($logo = setting('site_logo')): ?>
            <img src="<?= $h(media_url($logo)) ?>" alt="<?= $h($siteName) ?>">
        <?php endif; ?>
        <h1>Create Account</h1>
        <p>Join <?= $h($siteName) ?> to manage your orders</p>
    </div>

    <?php if (! empty($error)): ?>
        <div class="up-alert error"><i class="fas fa-circle-exclamation"></i><span><?= $h($error) ?></span></div>
    <?php endif; ?>

    <form method="post" action="<?= $h(site_url('user/register')) ?>" enctype="multipart/form-data" class="up-form">
        <div class="up-field">
            <label for="avatar">Profile Photo <span style="color:#6b7280;font-weight:500;text-transform:none;">(Optional)</span></label>
            <input type="file" id="avatar" name="avatar" accept="image/png,image/jpeg,image/webp,image/gif">
            <div class="up-hint">JPG, PNG, WEBP or GIF &middot; Max 2MB</div>
        </div>

        <div class="up-section-title" style="margin-top: 0; padding-top: 0; border-top: none;">Personal Information</div>
        <div class="up-form-row">
            <div class="up-field">
                <label for="full_name">Full Name <span style="color:#ef4444;">*</span></label>
                <div class="up-input-icon">
                    <i class="fas fa-id-card"></i>
                    <input type="text" id="full_name" name="full_name" value="<?= $h($val('full_name')) ?>" placeholder="Your full name" autocomplete="name" required autofocus>
                </div>
            </div>
            <div class="up-field">
                <label for="username">Username <span style="color:#ef4444;">*</span></label>
                <div class="up-input-icon">
                    <i class="fas fa-user"></i>
                    <input type="text" id="username" name="username" value="<?= $h($val('username')) ?>" placeholder="Choose a username" autocomplete="username" required>
                </div>
            </div>
        </div>
        <div class="up-form-row">
            <div class="up-field">
                <label for="email">Email Address <span style="color:#ef4444;">*</span></label>
                <div class="up-input-icon">
                    <i class="fas fa-envelope"></i>
                    <input type="email" id="email" name="email" value="<?= $h($val('email')) ?>" placeholder="you@example.com" autocomplete="email" required>
                </div>
            </div>
            <div class="up-field">
                <label for="phone">Phone Number</label>
                <div class="up-input-icon">
                    <i class="fas fa-phone"></i>
                    <input type="tel" id="phone" name="phone" value="<?= $h($val('phone')) ?>" placeholder="+880 1700-000000" autocomplete="tel">
                </div>
            </div>
        </div>

        <div class="up-section-title">Location</div>
        <div class="up-form-row">
            <div class="up-field">
                <label for="country">Country</label>
                <select id="country" name="country" autocomplete="country-name">
                    <option value="">Select Country</option>
                    <?php foreach ($countries as $country): ?>
                    <option value="<?= $h($country) ?>" <?= $sel($country, $val('country')) ?>><?= $h($country) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="up-field">
                <label for="city">City / District</label>
                <div class="up-input-icon">
                    <i class="fas fa-city"></i>
                    <input type="text" id="city" name="city" value="<?= $h($val('city')) ?>" placeholder="Dhaka" autocomplete="address-level2">
                </div>
            </div>
        </div>
        <div class="up-field">
            <label for="present_address">Street Address</label>
            <textarea id="present_address" name="present_address" rows="2" placeholder="House, Road, Area..." autocomplete="street-address"><?= $h($val('present_address')) ?></textarea>
        </div>

        <div class="up-section-title">Billing Address</div>
        <div class="up-form-row">
            <div class="up-field">
                <label for="billing_country">Country / Region</label>
                <select id="billing_country" name="billing_country">
                    <option value="">Select Country</option>
                    <?php foreach ($countries as $country): ?>
                    <option value="<?= $h($country) ?>" <?= $sel($country, $val('billing_country')) ?>><?= $h($country) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="up-field">
                <label for="billing_city">City</label>
                <div class="up-input-icon">
                    <i class="fas fa-city"></i>
                    <input type="text" id="billing_city" name="billing_city" value="<?= $h($val('billing_city')) ?>" placeholder="City">
                </div>
            </div>
        </div>
        <div class="up-field">
            <label for="billing_address">Street Address</label>
            <div class="up-input-icon">
                <i class="fas fa-location-dot"></i>
                <input type="text" id="billing_address" name="billing_address" value="<?= $h($val('billing_address')) ?>" placeholder="House, Road, Area...">
            </div>
        </div>

        <div class="up-section-title">Security</div>
        <div class="up-form-row">
            <div class="up-field">
                <label for="password">Password <span style="color:#ef4444;">*</span></label>
                <div class="up-input-icon">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="password" name="password" placeholder="At least 6 characters" autocomplete="new-password" required>
                </div>
            </div>
            <div class="up-field">
                <label for="confirm_password">Confirm Password <span style="color:#ef4444;">*</span></label>
                <div class="up-input-icon">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Repeat your password" autocomplete="new-password" required>
                </div>
            </div>
        </div>

        <button type="submit" class="up-btn up-auth-btn"><i class="fas fa-user-plus"></i> Create Account</button>
    </form>

    <div class="up-auth-footer">
        Already have an account? <a href="<?= $h(site_url('user/login')) ?>">Sign in</a>
    </div>
    <div class="up-auth-back">
        <a href="<?= $h(site_url('/')) ?>"><i class="fas fa-arrow-left"></i> Back to website</a>
    </div>
</div>
<script src="<?= asset_url('assets/js/toast.js') ?>"></script>
</body>
</html>
