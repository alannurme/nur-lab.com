<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

$page_title = "Google Analytics";
$current_page = "google_analytics.php";

$db = new Database();
$conn = $db->getConnection();

$message = '';
$error = '';

// Auto-create global setting keys if missing
try {
    $seo_keys = [
        'seo_google_analytics' => ['', 'text'],
        'seo_search_console' => ['', 'text'],
        'seo_bing_webmaster' => ['', 'text'],
        'seo_custom_header_scripts' => ['', 'text']
    ];
    foreach ($seo_keys as $key => $default) {
        $stmt = $conn->prepare("SELECT COUNT(*) FROM settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        if ($stmt->fetchColumn() == 0) {
            $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value, setting_type) VALUES (?, ?, ?)");
            $stmt->execute([$key, $default[0], $default[1]]);
        }
    }
} catch (Exception $e) {}

// 1. Handle GA Save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_global_ga'])) {
    $gaRaw = trim((string) ($_POST['global_google_analytics'] ?? ''));
    if (preg_match('/(G-[A-Z0-9]{4,})/i', $gaRaw, $m)) {
        $gaRaw = strtoupper($m[1]);
    }
    $ga = preg_replace('/[^A-Za-z0-9\-]/', '', $gaRaw);
    try {
        $stmt = $conn->prepare("UPDATE settings SET setting_value = ?, updated_at = CURRENT_TIMESTAMP WHERE setting_key = 'seo_google_analytics'");
        $stmt->execute([sanitize($ga)]);
        $message = "Google Analytics ID updated successfully.";
    } catch (Exception $e) { $error = "Failed to save Google Analytics ID."; }
}

// 2. Handle GSC Save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_global_sc'])) {
    $scRaw = trim((string) ($_POST['global_search_console'] ?? ''));
    if (preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', $scRaw, $m)) {
        $scRaw = $m[1];
    }
    $sc = preg_replace('/[^A-Za-z0-9\-_.]/', '', $scRaw);
    try {
        $stmt = $conn->prepare("UPDATE settings SET setting_value = ?, updated_at = CURRENT_TIMESTAMP WHERE setting_key = 'seo_search_console'");
        $stmt->execute([sanitize($sc)]);
        $message = "Search Console Tag updated successfully.";
    } catch (Exception $e) { $error = "Failed to save Search Console Tag."; }
}

// 3. Handle Bing Save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_global_bing'])) {
    $bingRaw = trim((string) ($_POST['global_bing_webmaster'] ?? ''));
    if (preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', $bingRaw, $m)) {
        $bingRaw = $m[1];
    }
    $bing = preg_replace('/[^A-Za-z0-9\-_.]/', '', $bingRaw);
    try {
        $stmt = $conn->prepare("UPDATE settings SET setting_value = ?, updated_at = CURRENT_TIMESTAMP WHERE setting_key = 'seo_bing_webmaster'");
        $stmt->execute([sanitize($bing)]);
        $message = "Bing Webmaster Code updated successfully.";
    } catch (Exception $e) { $error = "Failed to save Bing Webmaster Code."; }
}

// 4. Handle Custom Scripts Save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_global_scripts'])) {
    $scripts = $_POST['global_custom_header_scripts'] ?? '';
    try {
        $stmt = $conn->prepare("UPDATE settings SET setting_value = ?, updated_at = CURRENT_TIMESTAMP WHERE setting_key = 'seo_custom_header_scripts'");
        $stmt->execute([$scripts]);
        $message = "Custom Header Scripts updated successfully.";
    } catch (Exception $e) { $error = "Failed to save Custom Header Scripts."; }
}

// Fetch current global integration settings
$global_ga = getSetting('seo_google_analytics', '');
$global_sc = getSetting('seo_search_console', '');
$global_bing = getSetting('seo_bing_webmaster', '');
$global_scripts = getSetting('seo_custom_header_scripts', '');

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    <div class="v7-admin-header reveal" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; gap: 1.5rem; flex-wrap: wrap;">
        <div>
            <p style="font-size: 0.72rem; color: var(--primary); font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin: 0 0 4px 0;">Tracking // Integrations</p>
            <h1 style="font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px;">Google Analytics &amp; Integrations</h1>
            <p style="color: var(--text-muted); margin: 4px 0 0 0; font-size: 0.85rem;">Manage Google Analytics, Search Console, Bing Webmaster and custom header tracking scripts.</p>
        </div>
    </div>

    <?php if ($message || $error): ?>
    <div style="margin-bottom: 1.5rem;" class="reveal">
        <?php if ($message): ?>
            <div style="background: rgba(var(--success-rgb),0.1); color: var(--success); padding: 0.85rem 1rem; border-radius: 10px; border: 1px solid rgba(var(--success-rgb),0.15); font-size: 0.9rem; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div style="background: rgba(var(--danger-rgb),0.1); color: var(--danger); padding: 0.85rem 1rem; border-radius: 10px; border: 1px solid rgba(var(--danger-rgb),0.15); font-size: 0.9rem; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.5rem;" class="grid-col-1-mobile">
        <!-- Google Analytics -->
        <div class="corona-card">
            <h3 style="font-size: 1rem; font-weight: 700; color: #fff; margin-bottom: 1.25rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px;"><i class="fas fa-chart-line me-2 text-primary"></i> Google Analytics</h3>
            <form method="POST" action="">
                <label class="input-label">Google Analytics ID</label>
                <div style="display: flex; gap: 8px;">
                    <input type="text" name="global_google_analytics" value="<?php echo htmlspecialchars($global_ga); ?>" placeholder="G-XXXXXXXXXX" class="corona-input" style="flex-grow: 1;">
                    <button type="submit" name="save_global_ga" class="btn btn-primary corona-btn-primary" style="font-weight: 600; border-radius: 10px; padding: 0 15px; font-size: 0.85rem;" title="Save Google Analytics ID">
                        <i class="fas fa-save"></i>
                    </button>
                </div>
                <p class="ga-field-hint">Measurement ID starting with <code>G-</code> (full gtag snippet also accepted).</p>
            </form>
        </div>

        <!-- Search Console -->
        <div class="corona-card">
            <h3 style="font-size: 1rem; font-weight: 700; color: #fff; margin-bottom: 1.25rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px;"><i class="fab fa-google me-2 text-primary"></i> Search Console</h3>
            <form method="POST" action="">
                <label class="input-label">Search Console Tag</label>
                <div style="display: flex; gap: 8px;">
                    <input type="text" name="global_search_console" value="<?php echo htmlspecialchars($global_sc); ?>" placeholder="verification string" class="corona-input" style="flex-grow: 1;">
                    <button type="submit" name="save_global_sc" class="btn btn-primary corona-btn-primary" style="font-weight: 600; border-radius: 10px; padding: 0 15px; font-size: 0.85rem;" title="Save Search Console Tag">
                        <i class="fas fa-save"></i>
                    </button>
                </div>
                <p class="ga-field-hint">Verification content value or the full <code>&lt;meta&gt;</code> tag.</p>
            </form>
        </div>

        <!-- Bing Webmaster -->
        <div class="corona-card">
            <h3 style="font-size: 1rem; font-weight: 700; color: #fff; margin-bottom: 1.25rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px;"><i class="fab fa-microsoft me-2 text-primary"></i> Bing Webmaster</h3>
            <form method="POST" action="">
                <label class="input-label">Bing Webmaster Code</label>
                <div style="display: flex; gap: 8px;">
                    <input type="text" name="global_bing_webmaster" value="<?php echo htmlspecialchars($global_bing); ?>" placeholder="verification string" class="corona-input" style="flex-grow: 1;">
                    <button type="submit" name="save_global_bing" class="btn btn-primary corona-btn-primary" style="font-weight: 600; border-radius: 10px; padding: 0 15px; font-size: 0.85rem;" title="Save Bing Webmaster Code">
                        <i class="fas fa-save"></i>
                    </button>
                </div>
                <p class="ga-field-hint">Verification content value or the full <code>&lt;meta&gt;</code> tag.</p>
            </form>
        </div>

        <!-- Custom Header Scripts -->
        <div class="corona-card">
            <h3 style="font-size: 1rem; font-weight: 700; color: #fff; margin-bottom: 1.25rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px;"><i class="fas fa-code me-2 text-primary"></i> Custom Header Scripts</h3>
            <form method="POST" action="">
                <label class="input-label">Custom Header Scripts (head)</label>
                <textarea name="global_custom_header_scripts" rows="4" placeholder="<!-- Paste Facebook Pixel, tags, etc. here -->" class="corona-input" style="font-family: monospace; color: var(--success); font-size: 0.82rem; height: auto !important; min-height: 100px; margin-bottom: 10px;"><?php echo htmlspecialchars($global_scripts); ?></textarea>

                <button type="submit" name="save_global_scripts" class="btn btn-primary corona-btn-primary w-100 py-2" style="font-weight: 600; border-radius: 10px; font-size: 0.88rem;">
                    <i class="fas fa-save me-2"></i> Save Custom Scripts
                </button>
            </form>
        </div>
    </div>

    <!-- Setup Guide -->
    <div class="corona-card reveal" style="margin-top: 1.5rem;">
        <h3 style="font-size: 1rem; font-weight: 700; color: #fff; margin-bottom: 0.75rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px;"><i class="fas fa-circle-info me-2 text-primary"></i> Guide — Where to Get These IDs</h3>
        <p style="color: var(--text-muted); font-size: 0.85rem; margin: 0 0 1.25rem 0;">Follow the steps below to find each value, paste it into the matching field above and click Save. You can paste either the ID/code or the full meta/script tag — it will be extracted automatically.</p>

        <div class="ga-guide-grid">
            <!-- GA Guide -->
            <div class="ga-guide-item">
                <div class="ga-guide-head">
                    <span class="ga-guide-badge"><i class="fas fa-chart-line"></i></span>
                    <div>
                        <h4>Google Analytics ID</h4>
                        <code>G-XXXXXXXXXX</code>
                    </div>
                </div>
                <ol>
                    <li>Open <a href="https://analytics.google.com/" target="_blank" rel="noopener">analytics.google.com</a> and select your account &amp; property.</li>
                    <li>Go to <strong>Admin</strong> (gear icon, bottom-left) → <strong>Data collection and modification</strong> → <strong>Data streams</strong>.</li>
                    <li>Click your <strong>Web</strong> stream and copy the <strong>Measurement ID</strong> (starts with <code>G-</code>).</li>
                    <li>Paste it into the <strong>Google Analytics ID</strong> field above and save.</li>
                </ol>
                <p class="ga-guide-note"><i class="fas fa-lightbulb"></i> Use the Measurement ID <code>G-...</code>, not <code>UA-...</code> or <code>GTM-...</code>.</p>
            </div>

            <!-- Search Console Guide -->
            <div class="ga-guide-item">
                <div class="ga-guide-head">
                    <span class="ga-guide-badge"><i class="fab fa-google"></i></span>
                    <div>
                        <h4>Search Console Tag</h4>
                        <code>&lt;meta name="google-site-verification" content="..."&gt;</code>
                    </div>
                </div>
                <ol>
                    <li>Open <a href="https://search.google.com/search-console/" target="_blank" rel="noopener">search.google.com/search-console</a> and click <strong>Add property</strong>.</li>
                    <li>Enter your domain / URL prefix and continue to verification.</li>
                    <li>Choose the <strong>HTML tag</strong> method.</li>
                    <li>Copy the <code>content</code> value or the full <code>&lt;meta&gt;</code> tag, paste it above and save, then click <strong>Verify</strong> in Search Console.</li>
                </ol>
                <p class="ga-guide-note"><i class="fas fa-lightbulb"></i> The meta tag is added to the site header automatically after saving.</p>
            </div>

            <!-- Bing Guide -->
            <div class="ga-guide-item">
                <div class="ga-guide-head">
                    <span class="ga-guide-badge"><i class="fab fa-microsoft"></i></span>
                    <div>
                        <h4>Bing Webmaster Code</h4>
                        <code>&lt;meta name="msvalidate.01" content="..."&gt;</code>
                    </div>
                </div>
                <ol>
                    <li>Open <a href="https://www.bing.com/webmasters" target="_blank" rel="noopener">bing.com/webmasters</a> and sign in.</li>
                    <li>Click <strong>Add site</strong> and enter your site URL.</li>
                    <li>Choose the <strong>HTML Meta Tag</strong> verification option.</li>
                    <li>Copy the <code>content</code> value or the full <code>&lt;meta&gt;</code> tag, paste it above and save, then click <strong>Verify</strong> in Bing Webmaster Tools.</li>
                </ol>
                <p class="ga-guide-note"><i class="fas fa-lightbulb"></i> You can also import the site directly from Google Search Console.</p>
            </div>

            <!-- Custom Scripts Guide -->
            <div class="ga-guide-item">
                <div class="ga-guide-head">
                    <span class="ga-guide-badge"><i class="fas fa-code"></i></span>
                    <div>
                        <h4>Custom Header Scripts</h4>
                        <code>&lt;script&gt; / &lt;meta&gt; tags</code>
                    </div>
                </div>
                <ol>
                    <li>Optional — use this for Facebook Pixel, TikTok Pixel, Google Tag Manager or any other tracking tag.</li>
                    <li>Copy the full snippet provided by the service (usually starts with <code>&lt;script&gt;</code> or <code>&lt;meta&gt;</code>).</li>
                    <li>Paste it into the <strong>Custom Header Scripts</strong> box above and click <strong>Save Custom Scripts</strong>.</li>
                    <li>The code is output inside the <code>&lt;head&gt;</code> of every frontend page.</li>
                </ol>
                <p class="ga-guide-note"><i class="fas fa-exclamation-triangle"></i> Only paste trusted code — scripts run on every page of the website.</p>
            </div>
        </div>
    </div>
</div>

<style>
/* Corona Cards */
.corona-card {
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    border-radius: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    padding: 1.5rem;
}

/* Corona Inputs & Selects */
.corona-input, .corona-select {
    background: var(--bg-input) !important;
    border: 1px solid var(--border-color) !important;
    border-radius: 10px !important;
    padding: 8px 12px !important;
    color: #ffffff !important;
    font-size: 0.88rem !important;
    width: 100%;
    transition: border-color 0.25s, box-shadow 0.25s;
    height: 38px;
    outline: none;
}
.corona-input:focus, .corona-select:focus {
    border-color: var(--primary) !important;
    box-shadow: 0 0 0 2px rgba(var(--primary-rgb), 0.2);
}

/* Accent Buttons */
.corona-btn-primary {
    background: var(--primary) !important;
    border: 1px solid var(--primary) !important;
    color: #fff !important;
    transition: all 0.25s;
}
.corona-btn-primary:hover {
    background: var(--primary-dark) !important;
    border-color: var(--primary-dark) !important;
}

/* Input label */
.input-label {
    display: block; font-size: 0.68rem; font-weight: 700; color: var(--text-muted);
    margin-bottom: 6px; text-transform: uppercase; letter-spacing: 1px;
}

/* Field hints */
.ga-field-hint {
    margin: 8px 0 0 0;
    font-size: 0.76rem;
    color: var(--text-muted);
    line-height: 1.45;
}
.ga-field-hint code {
    color: var(--primary);
    background: rgba(var(--primary-rgb), 0.1);
    padding: 1px 5px;
    border-radius: 4px;
    font-size: 0.74rem;
}

/* Setup Guide */
.ga-guide-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1rem;
}
.ga-guide-item {
    background: var(--bg-input);
    border: 1px solid var(--border-color);
    border-radius: 10px;
    padding: 1.1rem 1.2rem;
}
.ga-guide-head {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 0.85rem;
}
.ga-guide-badge {
    width: 38px;
    height: 38px;
    flex: 0 0 38px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(var(--primary-rgb), 0.14);
    color: var(--primary);
    font-size: 0.95rem;
}
.ga-guide-head h4 {
    margin: 0 0 3px 0;
    font-size: 0.92rem;
    font-weight: 700;
    color: #fff;
}
.ga-guide-head code {
    display: inline-block;
    font-size: 0.72rem;
    color: var(--primary);
    background: rgba(var(--primary-rgb), 0.1);
    padding: 2px 6px;
    border-radius: 4px;
    word-break: break-all;
}
.ga-guide-item ol {
    margin: 0;
    padding-left: 1.15rem;
    color: var(--text-muted);
    font-size: 0.82rem;
    line-height: 1.65;
}
.ga-guide-item ol li {
    margin-bottom: 4px;
}
.ga-guide-item ol li strong {
    color: #fff;
    font-weight: 600;
}
.ga-guide-item ol li a {
    color: var(--primary);
    text-decoration: underline;
    text-underline-offset: 2px;
}
.ga-guide-item ol li a:hover {
    color: #fff;
}
.ga-guide-item code {
    color: var(--primary);
    font-size: 0.76rem;
}
.ga-guide-note {
    margin: 0.85rem 0 0 0;
    padding-top: 0.75rem;
    border-top: 1px dashed var(--border-color);
    font-size: 0.76rem;
    color: var(--text-muted);
    line-height: 1.5;
}
.ga-guide-note i {
    color: var(--primary);
    margin-right: 5px;
}
.ga-guide-note code {
    color: var(--primary);
    background: rgba(var(--primary-rgb), 0.1);
    padding: 1px 5px;
    border-radius: 4px;
    font-size: 0.72rem;
}

@media (max-width: 576px) {
    .grid-col-1-mobile,
    .ga-guide-grid {
        grid-template-columns: 1fr !important;
    }
}
</style>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
