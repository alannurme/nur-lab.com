<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/google_meet.php';

$conn = gmeet_pdo();
gmeet_ensure_tables($conn);

// 1. Handle Google OAuth callback (redirected back from Google)
if (isset($_GET['oauth_callback'])) {
    if (! empty($_GET['error'])) {
        gmeet_flash_set('error', 'Google authorization was cancelled: ' . (string) $_GET['error']);
    } elseif (! gmeet_verify_oauth_state((string) ($_GET['state'] ?? ''))) {
        gmeet_flash_set('error', 'OAuth state is invalid or expired. Please click "Connect Google Account" again.');
    } elseif (empty($_GET['code'])) {
        gmeet_flash_set('error', 'Authorization code was not returned by Google.');
    } else {
        $settings = gmeet_get_settings($conn);
        $result   = gmeet_exchange_code((string) $_GET['code'], $settings, $conn);
        if (! empty($result['ok'])) {
            $who = ! empty($result['email']) ? ' as ' . $result['email'] : '';
            gmeet_flash_set('success', 'Google account connected successfully' . $who . '.');
        } else {
            gmeet_flash_set('error', (string) ($result['error'] ?? 'Could not connect Google account.'));
        }
    }
    header('Location: ' . ADMIN_URL . '/pages/google_setup.php?tab=meet');
    exit;
}

// 2. Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_settings') {
        $enabled      = isset($_POST['google_meet_enabled']) ? '1' : '0';
        $clientId     = trim((string) ($_POST['google_meet_client_id'] ?? ''));
        $clientSecret = trim((string) ($_POST['google_meet_client_secret'] ?? ''));
        $redirectUri  = trim((string) ($_POST['google_meet_redirect_uri'] ?? ''));
        if ($redirectUri === '' || $redirectUri === gmeet_default_redirect_uri()) {
            // Store empty so the callback URL stays dynamic across domains.
            $redirectUri = '';
        }
        $calendarId = trim((string) ($_POST['google_meet_calendar_id'] ?? ''));
        if ($calendarId === '') {
            $calendarId = 'primary';
        }
        $timezone = trim((string) ($_POST['google_meet_timezone'] ?? ''));
        if ($timezone === '') {
            $timezone = 'Asia/Dhaka';
        }
        $duration = max(5, min(600, (int) ($_POST['google_meet_default_duration'] ?? 30)));

        gmeet_save_setting('google_meet_enabled', $enabled, 'text', $conn);
        gmeet_save_setting('google_meet_client_id', $clientId, 'text', $conn);
        gmeet_save_setting('google_meet_client_secret', $clientSecret, 'text', $conn);
        gmeet_save_setting('google_meet_redirect_uri', $redirectUri, 'text', $conn);
        gmeet_save_setting('google_meet_calendar_id', $calendarId, 'text', $conn);
        gmeet_save_setting('google_meet_timezone', $timezone, 'text', $conn);
        gmeet_save_setting('google_meet_default_duration', (string) $duration, 'text', $conn);

        gmeet_flash_set('success', 'Google Meet API settings saved successfully.');
    } elseif ($action === 'disconnect') {
        gmeet_save_setting('google_meet_access_token', '', 'text', $conn);
        gmeet_save_setting('google_meet_refresh_token', '', 'text', $conn);
        gmeet_save_setting('google_meet_token_expires_at', '0', 'text', $conn);
        gmeet_save_setting('google_meet_account_email', '', 'text', $conn);
        gmeet_save_setting('google_meet_connected_at', '', 'text', $conn);
        gmeet_save_setting('google_meet_last_error', '', 'text', $conn);
        gmeet_flash_set('success', 'Google account disconnected. Meet links will no longer be generated automatically.');
    } elseif ($action === 'test_connection') {
        $settings = gmeet_get_settings($conn);
        if (! gmeet_is_configured($settings)) {
            gmeet_flash_set('error', 'Please save Client ID, Client Secret and Redirect URI first.');
        } elseif (! gmeet_is_connected($settings)) {
            gmeet_flash_set('error', 'Google account is not connected yet. Click "Connect Google Account" first.');
        } else {
            try {
                gmeet_refresh_access_token($settings, $conn);
                $calId = gmeet_calendar_id($settings);
                gmeet_api_request(
                    'GET',
                    'https://www.googleapis.com/calendar/v3/calendars/' . rawurlencode($calId),
                    null,
                    $settings,
                    $conn
                );
                gmeet_save_setting('google_meet_last_error', '', 'text', $conn);
                gmeet_flash_set('success', 'Connection test passed. Google Calendar API is reachable.');
            } catch (Throwable $e) {
                gmeet_flash_set('error', 'Connection test failed: ' . $e->getMessage());
            }
        }
    }

    header('Location: ' . ADMIN_URL . '/pages/google_setup.php?tab=meet');
    exit;
}

$flash    = gmeet_flash_get();
$settings = gmeet_get_settings($conn);

$configured = gmeet_is_configured($settings);
$connected  = gmeet_is_connected($settings);
$enabled    = gmeet_is_enabled($settings);
$ready      = gmeet_api_ready($settings);
$timezones  = gmeet_timezones();
$currentTz  = (string) $settings['google_meet_timezone'];
if ($currentTz !== '' && ! isset($timezones[$currentTz])) {
    $timezones = [$currentTz => $currentTz] + $timezones;
}
$redirectUri = trim((string) $settings['google_meet_redirect_uri']) ?: gmeet_default_redirect_uri();
$oauthUrl    = $configured ? gmeet_oauth_url($settings) : '';

$page_title   = "Google Meet Settings";
$current_page = "google_meet.php";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    <style>
        .page-header { text-align: left; margin-bottom: 1.75rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.25rem; }
        .page-header h1 { font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px; }
        .admin-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3); padding: 1.5rem; margin-bottom: 1.25rem; }
        .gm-card-title { margin: 0 0 1rem; font-size: 1.05rem; color: #fff; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem; font-weight: 700; }
        .gm-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
        @media (max-width: 768px) { .gm-form-grid { grid-template-columns: 1fr; } }
        .form-label-dark { display: block; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); font-weight: 700; margin-bottom: 0.38rem; }
        .form-control-dark { width: 100%; background: var(--bg-input); border: 1px solid var(--border-color); color: #fff; border-radius: 8px; padding: 0.52rem 0.85rem; font-size: 0.86rem; outline: none; }
        .form-control-dark:focus { border-color: var(--primary); }
        .gm-hint { margin: 6px 0 0; font-size: 0.76rem; color: var(--text-muted); line-height: 1.5; }
        .gm-hint code { color: var(--primary); background: rgba(var(--primary-rgb), 0.1); padding: 1px 5px; border-radius: 4px; font-size: 0.74rem; }
        .premium-btn { background: var(--primary); border: 1px solid var(--primary); color: #fff; padding: 0.52rem 1rem; border-radius: 8px; font-weight: 600; font-size: 0.84rem; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
        .premium-btn:hover { opacity: 0.92; color: #fff; }
        .btn-ghost { background: var(--bg-input); border: 1px solid var(--border-color); color: var(--text-muted); padding: 0.48rem 0.85rem; border-radius: 8px; font-size: 0.82rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
        .btn-ghost:hover { border-color: var(--primary); color: #fff; }
        .btn-danger-soft { background: rgba(var(--danger-rgb), 0.12); border: 1px solid rgba(var(--danger-rgb), 0.3); color: var(--danger); padding: 0.48rem 0.85rem; border-radius: 8px; font-size: 0.82rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
        .btn-danger-soft:hover { background: rgba(var(--danger-rgb), 0.2); color: #fff; }
        .alert-box { padding: 0.85rem 1rem; border-radius: 10px; font-size: 0.86rem; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: rgba(var(--success-rgb), 0.12); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.25); }
        .alert-error { background: rgba(var(--danger-rgb), 0.12); color: var(--danger); border: 1px solid rgba(var(--danger-rgb), 0.25); }
        .gm-status-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1rem; margin-bottom: 1.25rem; }
        @media (max-width: 768px) { .gm-status-grid { grid-template-columns: 1fr; } }
        .gm-status-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; padding: 1rem 1.15rem; display: flex; align-items: center; gap: 12px; }
        .gm-status-icon { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1rem; background: var(--bg-input); border: 1px solid var(--border-color); color: var(--text-muted); flex: 0 0 40px; }
        .gm-status-icon.ok { color: var(--success); border-color: rgba(var(--success-rgb), 0.3); background: rgba(var(--success-rgb), 0.1); }
        .gm-status-icon.warn { color: #fbbf24; border-color: rgba(245, 158, 11, 0.3); background: rgba(245, 158, 11, 0.1); }
        .gm-status-label { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.6px; color: var(--text-muted); font-weight: 700; }
        .gm-status-value { font-size: 0.92rem; font-weight: 700; color: #fff; margin-top: 2px; word-break: break-word; }
        .gm-input-group { display: flex; gap: 6px; }
        .gm-input-group .form-control-dark { flex: 1; }
        .gm-switch { display: inline-flex; align-items: center; gap: 10px; cursor: pointer; user-select: none; font-size: 0.88rem; color: #fff; font-weight: 600; }
        .gm-switch input { width: 18px; height: 18px; accent-color: var(--primary); cursor: pointer; }
        .gm-guide-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
        @media (max-width: 768px) { .gm-guide-grid { grid-template-columns: 1fr; } }
        .gm-guide-item { background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 10px; padding: 1.1rem 1.2rem; }
        .gm-guide-item h4 { margin: 0 0 0.6rem; font-size: 0.92rem; font-weight: 700; color: #fff; display: flex; align-items: center; gap: 8px; }
        .gm-guide-item ol { margin: 0; padding-left: 1.15rem; color: var(--text-muted); font-size: 0.82rem; line-height: 1.65; }
        .gm-guide-item ol li { margin-bottom: 4px; }
        .gm-guide-item ol li strong { color: #fff; font-weight: 600; }
        .gm-guide-item ol li a { color: var(--primary); text-decoration: underline; text-underline-offset: 2px; }
        .gm-guide-item code { color: var(--primary); font-size: 0.76rem; }
        .gm-connect-box { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 10px; padding: 1rem 1.15rem; }
        .gm-connect-box p { margin: 0; color: var(--text-muted); font-size: 0.84rem; line-height: 1.55; }
    </style>

    <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h6 class="text-uppercase text-danger fw-bold mb-2" style="letter-spacing: 4px; font-size: 0.75rem;">Settings // Integrations</h6>
            <h1>Google Meet Settings</h1>
            <p style="color: var(--text-muted); margin: 6px 0 0; font-size: 0.86rem;">Configure Google Meet API credentials, connect your Google account and manage live meeting setup.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="meetings.php" class="premium-btn"><i class="fas fa-video"></i> Live Meetings</a>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="alert-box <?php echo $flash['type'] === 'success' ? 'alert-success' : 'alert-error'; ?>">
            <i class="fas <?php echo $flash['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
            <span><?php echo gmeet_h($flash['text']); ?></span>
        </div>
    <?php endif; ?>

    <div class="gm-status-grid">
        <div class="gm-status-card">
            <div class="gm-status-icon <?php echo $enabled ? 'ok' : 'warn'; ?>"><i class="fas fa-power-off"></i></div>
            <div>
                <div class="gm-status-label">Integration Status</div>
                <div class="gm-status-value"><?php echo $enabled ? 'Enabled' : 'Disabled'; ?></div>
            </div>
        </div>
        <div class="gm-status-card">
            <div class="gm-status-icon <?php echo $configured ? 'ok' : 'warn'; ?>"><i class="fas fa-key"></i></div>
            <div>
                <div class="gm-status-label">API Credentials</div>
                <div class="gm-status-value"><?php echo $configured ? 'Configured' : 'Not configured'; ?></div>
            </div>
        </div>
        <div class="gm-status-card">
            <div class="gm-status-icon <?php echo $connected ? 'ok' : 'warn'; ?>"><i class="fab fa-google"></i></div>
            <div>
                <div class="gm-status-label">Google Account</div>
                <div class="gm-status-value">
                    <?php if ($connected): ?>
                        Connected<?php echo ! empty($settings['google_meet_account_email']) ? ' — ' . gmeet_h($settings['google_meet_account_email']) : ''; ?>
                    <?php else: ?>
                        Not connected
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if (! empty($settings['google_meet_last_error'])): ?>
        <div class="alert-box alert-error">
            <i class="fas fa-triangle-exclamation"></i>
            <span><strong>Last Google API error:</strong> <?php echo gmeet_h($settings['google_meet_last_error']); ?></span>
        </div>
    <?php endif; ?>

    <!-- Credentials form -->
    <div class="admin-card">
        <h3 class="gm-card-title"><i class="fas fa-plug text-primary me-2"></i> Google Meet API Credentials</h3>
        <form method="POST" action="">
            <input type="hidden" name="action" value="save_settings">

            <div class="gm-form-grid">
                <div style="grid-column: 1 / -1;">
                    <label class="gm-switch">
                        <input type="checkbox" name="google_meet_enabled" value="1" <?php echo $enabled ? 'checked' : ''; ?>>
                        <span>Enable Google Meet integration (auto-generate Google Meet links when creating meetings)</span>
                    </label>
                    <p class="gm-hint">When disabled, automatic Google Meet link generation is paused and new meetings cannot be created until the integration is enabled and connected.</p>
                </div>

                <div>
                    <label class="form-label-dark">OAuth Client ID *</label>
                    <input type="text" name="google_meet_client_id" class="form-control-dark" placeholder="xxxxxxxxxxxx.apps.googleusercontent.com" value="<?php echo gmeet_h($settings['google_meet_client_id']); ?>" autocomplete="off">
                </div>

                <div>
                    <label class="form-label-dark">OAuth Client Secret *</label>
                    <div class="gm-input-group">
                        <input type="password" name="google_meet_client_secret" id="gmClientSecret" class="form-control-dark" placeholder="GOCSPX-..." value="<?php echo gmeet_h($settings['google_meet_client_secret']); ?>" autocomplete="new-password">
                        <button type="button" class="btn-ghost" id="gmToggleSecret" title="Show / hide secret"><i class="fas fa-eye"></i></button>
                    </div>
                </div>

                <div style="grid-column: 1 / -1;">
                    <label class="form-label-dark">Authorized Redirect URI *</label>
                    <div class="gm-input-group">
                        <input type="text" name="google_meet_redirect_uri" id="gmRedirectUri" class="form-control-dark" value="<?php echo gmeet_h($redirectUri); ?>">
                        <button type="button" class="btn-ghost gm-copy-btn" data-copy="<?php echo gmeet_h($redirectUri); ?>" title="Copy redirect URI"><i class="fas fa-copy"></i> Copy</button>
                    </div>
                    <p class="gm-hint">Paste this exact URL into <strong>Google Cloud Console → Credentials → OAuth 2.0 Client IDs → Authorized redirect URIs</strong>.</p>
                </div>

                <div>
                    <label class="form-label-dark">Google Calendar ID</label>
                    <input type="text" name="google_meet_calendar_id" class="form-control-dark" placeholder="primary" value="<?php echo gmeet_h($settings['google_meet_calendar_id']); ?>">
                    <p class="gm-hint">Use <code>primary</code> for your main Google Calendar, or paste a specific calendar ID.</p>
                </div>

                <div>
                    <label class="form-label-dark">Default Timezone</label>
                    <select name="google_meet_timezone" class="form-control-dark">
                        <?php foreach ($timezones as $tzKey => $tzLabel): ?>
                            <option value="<?php echo gmeet_h($tzKey); ?>" <?php echo $currentTz === $tzKey ? 'selected' : ''; ?>><?php echo gmeet_h($tzLabel); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label class="form-label-dark">Default Meeting Duration (minutes)</label>
                    <input type="number" name="google_meet_default_duration" class="form-control-dark" min="5" max="600" value="<?php echo (int) ($settings['google_meet_default_duration'] ?: 30); ?>">
                </div>
            </div>

            <div class="d-flex gap-2 mt-3 flex-wrap">
                <button type="submit" class="premium-btn"><i class="fas fa-save"></i> Save Settings</button>
            </div>
        </form>
    </div>

    <!-- OAuth connect -->
    <div class="admin-card">
        <h3 class="gm-card-title"><i class="fab fa-google text-primary me-2"></i> Connect Google Account</h3>
        <div class="gm-connect-box">
            <div>
                <?php if ($connected): ?>
                    <p style="color: var(--success); font-weight: 600; margin-bottom: 4px;"><i class="fas fa-circle-check me-1"></i> Google account is connected<?php echo ! empty($settings['google_meet_account_email']) ? ' as ' . gmeet_h($settings['google_meet_account_email']) : ''; ?>.</p>
                    <p>Meeting events and Google Meet links will be created automatically in calendar <code><?php echo gmeet_h(gmeet_calendar_id($settings)); ?></code> when you create a live meeting.</p>
                <?php elseif ($configured): ?>
                    <p style="color: #fbbf24; font-weight: 600; margin-bottom: 4px;"><i class="fas fa-triangle-exclamation me-1"></i> Credentials saved, but no Google account is connected yet.</p>
                    <p>Click <strong>Connect Google Account</strong>, sign in with the Google account that will host meetings and allow Calendar access.</p>
                <?php else: ?>
                    <p style="color: #fbbf24; font-weight: 600; margin-bottom: 4px;"><i class="fas fa-triangle-exclamation me-1"></i> Save your OAuth Client ID, Client Secret and Redirect URI first.</p>
                    <p>Once credentials are saved, the <strong>Connect Google Account</strong> button will appear here.</p>
                <?php endif; ?>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <?php if ($configured): ?>
                    <a href="<?php echo gmeet_h($oauthUrl); ?>" class="premium-btn" target="_blank" rel="noopener">
                        <i class="fab fa-google"></i> <?php echo $connected ? 'Reconnect Google Account' : 'Connect Google Account'; ?>
                    </a>
                <?php endif; ?>
                <?php if ($connected): ?>
                    <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Disconnect this Google account? Automatic Google Meet link generation will stop.');">
                        <input type="hidden" name="action" value="disconnect">
                        <button type="submit" class="btn-danger-soft"><i class="fas fa-link-slash"></i> Disconnect</button>
                    </form>
                    <form method="POST" action="" style="display:inline;">
                        <input type="hidden" name="action" value="test_connection">
                        <button type="submit" class="btn-ghost"><i class="fas fa-plug-circle-check"></i> Test Connection</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Setup guide -->
    <div class="admin-card">
        <h3 class="gm-card-title"><i class="fas fa-circle-info text-primary me-2"></i> Setup Guide — How to Get Google Meet API Credentials</h3>
        <div class="gm-guide-grid">
            <div class="gm-guide-item">
                <h4><i class="fas fa-1 text-primary"></i> Create / Select a Google Cloud Project</h4>
                <ol>
                    <li>Open <a href="https://console.cloud.google.com/" target="_blank" rel="noopener">console.cloud.google.com</a> and sign in with your Google account.</li>
                    <li>Click the project dropdown at the top and choose <strong>New Project</strong> (or select an existing project).</li>
                    <li>Give it a name like <strong>NUR LAB Meet</strong> and click <strong>Create</strong>.</li>
                </ol>
            </div>

            <div class="gm-guide-item">
                <h4><i class="fas fa-2 text-primary"></i> Enable Google Calendar API</h4>
                <ol>
                    <li>Go to <strong>APIs &amp; Services → Library</strong>.</li>
                    <li>Search for <strong>Google Calendar API</strong> and click <strong>Enable</strong>.</li>
                    <li>Optionally also enable <strong>Google Meet API</strong> from the same Library.</li>
                </ol>
            </div>

            <div class="gm-guide-item">
                <h4><i class="fas fa-3 text-primary"></i> Configure OAuth Consent Screen</h4>
                <ol>
                    <li>Go to <strong>APIs &amp; Services → OAuth consent screen</strong>.</li>
                    <li>Choose <strong>External</strong> (or Internal for Workspace) and fill in App name, support email and developer email.</li>
                    <li>Add scopes: <code>calendar.events</code> and <code>userinfo.email</code>.</li>
                    <li>While the app is in <strong>Testing</strong> mode, add your Google account under <strong>Test users</strong>.</li>
                </ol>
            </div>

            <div class="gm-guide-item">
                <h4><i class="fas fa-4 text-primary"></i> Create OAuth Client ID &amp; Connect</h4>
                <ol>
                    <li>Go to <strong>APIs &amp; Services → Credentials → Create Credentials → OAuth client ID</strong>.</li>
                    <li>Application type: <strong>Web application</strong>.</li>
                    <li>Under <strong>Authorized redirect URIs</strong>, paste the Redirect URI copied from the form above.</li>
                    <li>Click <strong>Create</strong>, copy the <strong>Client ID</strong> and <strong>Client Secret</strong> into the form above and click <strong>Save Settings</strong>.</li>
                    <li>Click <strong>Connect Google Account</strong>, approve the permissions, and you are ready to create Google Meet meetings.</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    // Show / hide client secret
    var toggle = document.getElementById('gmToggleSecret');
    var secret = document.getElementById('gmClientSecret');
    if (toggle && secret) {
        toggle.addEventListener('click', function() {
            var isPass = secret.type === 'password';
            secret.type = isPass ? 'text' : 'password';
            toggle.innerHTML = isPass ? '<i class="fas fa-eye-slash"></i>' : '<i class="fas fa-eye"></i>';
        });
    }

    // Copy buttons
    document.querySelectorAll('.gm-copy-btn').forEach(function(btn) {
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
            btn.innerHTML = '<i class="fas fa-check"></i> Copied';
            setTimeout(function() { btn.innerHTML = orig; }, 1400);
        });
    });
})();
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
