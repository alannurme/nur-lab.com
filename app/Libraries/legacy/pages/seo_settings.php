<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

$page_title = "Site SEO Settings";
$current_page = "seo_settings.php";

$db = new Database();
$conn = $db->getConnection();

$message = '';
$error = '';

$sitemap_path = LEGACY_PUBLIC . '/sitemap.xml';
$robots_path = LEGACY_PUBLIC . '/robots.txt';

// Auto-initialize Dynamic SEO Configurations Table, Redirection Table, Crawler Logs & Settings
try {
    $conn->exec("CREATE TABLE IF NOT EXISTS seo_configs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        config_title VARCHAR(255) NOT NULL,
        meta_title VARCHAR(255) DEFAULT NULL,
        meta_description TEXT DEFAULT NULL,
        meta_keywords TEXT DEFAULT NULL,
        meta_author VARCHAR(255) DEFAULT NULL,
        schema_markup TEXT DEFAULT NULL,
        target_slider_id INT DEFAULT NULL,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    
    // Self-healing columns
    $cols = [
        'meta_canonical_url' => 'VARCHAR(255) DEFAULT NULL',
        'og_title' => 'VARCHAR(255) DEFAULT NULL',
        'og_description' => 'TEXT DEFAULT NULL',
        'og_image' => 'VARCHAR(500) DEFAULT NULL'
    ];
    foreach ($cols as $col => $definition) {
        $check = $conn->query("SHOW COLUMNS FROM seo_configs LIKE '$col'");
        if (!$check->fetch()) {
            $conn->exec("ALTER TABLE seo_configs ADD COLUMN $col $definition");
        }
    }

} catch (Exception $e) {}

// Toggle active status of profile
if (isset($_GET['action']) && $_GET['action'] === 'toggle_active' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        $stmt = $conn->prepare("SELECT is_active FROM seo_configs WHERE id = ?");
        $stmt->execute([$id]);
        $current = $stmt->fetchColumn();
        $new_status = $current ? 0 : 1;
        
        $stmtUpdate = $conn->prepare("UPDATE seo_configs SET is_active = ? WHERE id = ?");
        $stmtUpdate->execute([$new_status, $id]);
        $message = "SEO Configuration status updated.";
    } catch (Exception $e) {
        $error = "Failed to toggle status.";
    }
}

// Toggle status of Redirect rule
if (isset($_GET['action']) && $_GET['action'] === 'toggle_redir' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        $stmt = $conn->prepare("SELECT is_active FROM url_redirects WHERE id = ?");
        $stmt->execute([$id]);
        $current = $stmt->fetchColumn();
        $new_status = $current ? 0 : 1;
        
        $stmtUpdate = $conn->prepare("UPDATE url_redirects SET is_active = ? WHERE id = ?");
        $stmtUpdate->execute([$new_status, $id]);
        $message = "Redirect rule status updated.";
    } catch (Exception $e) {
        $error = "Failed to update redirect status.";
    }
}

// Delete SEO Profile
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        $stmt = $conn->prepare("DELETE FROM seo_configs WHERE id = ?");
        $stmt->execute([$id]);
        $message = "SEO Configuration profile removed.";
    } catch (Exception $e) {
        $error = "Deletion failed.";
    }
}

// Delete Redirect rule
if (isset($_GET['action']) && $_GET['action'] === 'delete_redir' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        $stmt = $conn->prepare("DELETE FROM url_redirects WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Redirection rule removed.";
    } catch (Exception $e) {
        $error = "Failed to delete redirect rule.";
    }
}

// Handle Form Submission (Insert or Update Profile Config)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_seo_config'])) {
    $id = isset($_POST['config_id']) ? (int)$_POST['config_id'] : 0;
    $config_title = $_POST['config_title'];
    $meta_title = $_POST['meta_title'];
    $meta_description = $_POST['meta_description'];
    $meta_keywords = $_POST['meta_keywords'];
    $meta_author = $_POST['meta_author'];
    $schema_markup = $_POST['schema_markup'];
    $target_slider_id = !empty($_POST['target_slider_id']) ? (int)$_POST['target_slider_id'] : null;
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // New fields
    $meta_canonical_url = $_POST['meta_canonical_url'] ?? '';
    $og_title = $_POST['og_title'] ?? '';
    $og_description = $_POST['og_description'] ?? '';
    $og_image = $_POST['og_image'] ?? '';

    try {
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE seo_configs SET config_title = ?, meta_title = ?, meta_description = ?, meta_keywords = ?, meta_author = ?, schema_markup = ?, target_slider_id = ?, is_active = ?, meta_canonical_url = ?, og_title = ?, og_description = ?, og_image = ? WHERE id = ?");
            $stmt->execute([$config_title, $meta_title, $meta_description, $meta_keywords, $meta_author, $schema_markup, $target_slider_id, $is_active, $meta_canonical_url, $og_title, $og_description, $og_image, $id]);
            $message = "SEO profile updated successfully.";
        } else {
            $stmt = $conn->prepare("INSERT INTO seo_configs (config_title, meta_title, meta_description, meta_keywords, meta_author, schema_markup, target_slider_id, is_active, meta_canonical_url, og_title, og_description, og_image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$config_title, $meta_title, $meta_description, $meta_keywords, $meta_author, $schema_markup, $target_slider_id, $is_active, $meta_canonical_url, $og_title, $og_description, $og_image]);
            $message = "New SEO profile registered.";
        }
    } catch (Exception $e) {
        $error = "Failed to save SEO profile: " . $e->getMessage();
    }
}

// Handle Add Redirection rule
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_redirect'])) {
    $src = trim($_POST['source_url']);
    $tgt = trim($_POST['target_url']);
    $type = (int)($_POST['redirect_type'] ?? 301);
    
    try {
        $stmt = $conn->prepare("INSERT INTO url_redirects (source_url, target_url, redirect_type, is_active) VALUES (?, ?, ?, 1)");
        $stmt->execute([$src, $tgt, $type]);
        $message = "Redirection rule created successfully.";
    } catch (Exception $e) {
        $error = "Failed to add redirect rule.";
    }
}

// Fetch all active sliders
$sliders = [];
try {
    $stmt = $conn->query("SELECT id, title_highlight, title_gradient FROM hero_slides ORDER BY order_index ASC");
    $sliders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Fetch all SEO configs
$configs = [];
try {
    $stmt = $conn->query("SELECT c.*, s.title_highlight, s.title_gradient FROM seo_configs c LEFT JOIN hero_slides s ON c.target_slider_id = s.id ORDER BY c.id DESC");
    $configs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Fetch current redirections
$redirects = [];
try {
    $stmt = $conn->query("SELECT * FROM url_redirects ORDER BY id DESC");
    $redirects = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Fetch crawler logs (last 5)
$crawlers = [];
try {
    $stmt = $conn->query("SELECT * FROM crawler_logs ORDER BY id DESC LIMIT 5");
    $crawlers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$totalProfiles = count($configs);
$activeProfiles = 0;
foreach ($configs as $cfg) {
    if (!empty($cfg['is_active'])) {
        $activeProfiles++;
    }
}
$totalRedirects = count($redirects);
$recentCrawlers = count($crawlers);
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once dirname(__DIR__) . '/includes/header.php';
?>
<link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/seo-admin.css?v=<?php echo time(); ?>">

<div class="main-content">
    <div class="seo-page">
        <!-- Header -->
        <div class="seo-head">
            <div>
                <div class="seo-eyebrow">Optimization // SEO Management</div>
                <h1 class="seo-title">Multi SEO Configurations</h1>
                <p class="seo-subtitle">Manage multiple target SEO profiles (General or attached to specific Home Sliders), redirect rules and crawler insights.</p>
            </div>
            <div class="seo-head-actions">
                <button type="button" class="seo-btn seo-btn-primary" onclick="resetConfigForm(true)">
                    <i class="fas fa-plus"></i> Create New SEO Profile
                </button>
            </div>
        </div>

        <?php if ($message || $error): ?>
        <div class="seo-alerts">
            <?php if ($message): ?>
            <div class="seo-alert is-success">
                <i class="fas fa-circle-check"></i> <span><?php echo $h($message); ?></span>
            </div>
            <?php endif; ?>
            <?php if ($error): ?>
            <div class="seo-alert is-danger">
                <i class="fas fa-triangle-exclamation"></i> <span><?php echo $h($error); ?></span>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="seo-stats">
            <div class="corona-card seo-stat">
                <div class="seo-stat-icon"><i class="fas fa-layer-group"></i></div>
                <div>
                    <div class="seo-stat-num"><?php echo $totalProfiles; ?></div>
                    <div class="seo-stat-label">Total Profiles</div>
                </div>
            </div>
            <div class="corona-card seo-stat is-success">
                <div class="seo-stat-icon"><i class="fas fa-circle-check"></i></div>
                <div>
                    <div class="seo-stat-num"><?php echo $activeProfiles; ?></div>
                    <div class="seo-stat-label">Active Profiles</div>
                </div>
            </div>
            <div class="corona-card seo-stat is-accent">
                <div class="seo-stat-icon"><i class="fas fa-random"></i></div>
                <div>
                    <div class="seo-stat-num"><?php echo $totalRedirects; ?></div>
                    <div class="seo-stat-label">Redirect Rules</div>
                </div>
            </div>
            <div class="corona-card seo-stat is-muted">
                <div class="seo-stat-icon"><i class="fas fa-robot"></i></div>
                <div>
                    <div class="seo-stat-num"><?php echo $recentCrawlers; ?></div>
                    <div class="seo-stat-label">Recent Crawls</div>
                </div>
            </div>
        </div>

        <div class="seo-grid">
            <!-- Left Pane: Configurations list, Editor & Redirects -->
            <div class="seo-main">

                <!-- Config Registry list -->
                <div class="corona-card seo-card">
                    <div class="seo-card-head">
                        <h2><i class="fas fa-list-check"></i> SEO Profiles Registry <span class="seo-count-pill"><?php echo $totalProfiles; ?></span></h2>
                        <span class="seo-card-hint"><i class="fas fa-pen-to-square"></i> Click edit to load a profile</span>
                    </div>

                    <?php if (empty($configs)): ?>
                    <div class="seo-empty">
                        <i class="fas fa-layer-group"></i>
                        <h3>No SEO profiles yet</h3>
                        <p>Create your first SEO profile to control meta tags, Open Graph data and schema markup for the site or a specific slider.</p>
                        <button type="button" class="seo-btn seo-btn-primary" onclick="resetConfigForm(true)">
                            <i class="fas fa-plus"></i> Create New SEO Profile
                        </button>
                    </div>
                    <?php else: ?>
                    <div class="seo-profile-list">
                        <?php foreach ($configs as $cfg): ?>
                        <div class="seo-profile<?php echo !empty($cfg['is_active']) ? ' is-active' : ''; ?>" id="config-card-<?php echo (int) $cfg['id']; ?>">
                            <div class="seo-profile-icon"><i class="fas fa-bullseye"></i></div>
                            <div class="seo-profile-info">
                                <div class="seo-profile-title-row">
                                    <h4><?php echo $h($cfg['config_title']); ?></h4>
                                </div>
                                <div class="seo-profile-meta">
                                    <?php if (!empty($cfg['target_slider_id'])): ?>
                                    <span class="seo-target-pill is-slider">
                                        <i class="fas fa-images"></i> Slider: <?php echo $h(trim((string) ($cfg['title_highlight'] ?? '') . ' ' . (string) ($cfg['title_gradient'] ?? ''))); ?>
                                    </span>
                                    <?php else: ?>
                                    <span class="seo-target-pill is-general">
                                        <i class="fas fa-globe"></i> General (No Slider)
                                    </span>
                                    <?php endif; ?>
                                    <?php if (!empty($cfg['meta_title'])): ?>
                                    <span class="seo-meta-snippet"><i class="fas fa-heading"></i> <?php echo $h($cfg['meta_title']); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="seo-profile-actions">
                                <a href="seo_settings.php?action=toggle_active&id=<?php echo (int) $cfg['id']; ?>" class="seo-status <?php echo !empty($cfg['is_active']) ? 'is-active' : 'is-inactive'; ?>" title="Click to toggle status">
                                    <span class="seo-dot"></span> <?php echo !empty($cfg['is_active']) ? 'Active' : 'Inactive'; ?>
                                </a>
                                <button type="button" class="seo-icon-btn" title="Edit profile" onclick='editSEOConfig(<?php echo htmlspecialchars(json_encode($cfg), ENT_QUOTES, 'UTF-8'); ?>)'>
                                    <i class="fas fa-pen"></i>
                                </button>
                                <a href="seo_settings.php?action=delete&id=<?php echo (int) $cfg['id']; ?>" class="seo-icon-btn is-danger" title="Delete profile" onclick="return confirm('Delete this SEO configuration?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Config Form Card -->
                <div class="corona-card seo-card">
                    <div class="seo-card-head">
                        <h2 id="form-panel-title"><i class="fas fa-sliders"></i> SEO Config Editor</h2>
                        <button type="button" class="seo-btn seo-btn-secondary seo-btn-sm" id="cancel-config-edit" style="display:none;" onclick="resetConfigForm()">
                            <i class="fas fa-xmark"></i> Cancel Edit
                        </button>
                    </div>

                    <form method="POST" action="" id="seoConfigForm" class="seo-form">
                        <input type="hidden" name="config_id" id="configId" value="0">

                        <div class="seo-form-grid">
                            <div class="seo-field">
                                <label class="seo-label" for="config_title">Profile Title</label>
                                <input type="text" name="config_title" id="config_title" required placeholder="e.g. Black Friday SEO" class="seo-input">
                            </div>
                            <div class="seo-field">
                                <label class="seo-label" for="target_slider_id">Target Slider</label>
                                <select name="target_slider_id" id="target_slider_id" class="seo-input">
                                    <option value="">-- No Slider (General SEO) --</option>
                                    <?php foreach ($sliders as $slide): ?>
                                    <option value="<?php echo (int) $slide['id']; ?>">Slider: <?php echo $h(trim((string) $slide['title_highlight'] . ' ' . (string) $slide['title_gradient'])); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="seo-divider"></div>

                        <div class="seo-form-grid">
                            <div class="seo-field">
                                <label class="seo-label" for="meta_title">SEO Meta Title</label>
                                <input type="text" name="meta_title" id="meta_title" placeholder="Meta title" oninput="calculateSEOScore()" class="seo-input">
                            </div>
                            <div class="seo-field">
                                <label class="seo-label" for="meta_canonical_url">Canonical URL</label>
                                <input type="text" name="meta_canonical_url" id="meta_canonical_url" placeholder="https://example.com/page" class="seo-input">
                            </div>
                        </div>

                        <div class="seo-field" style="margin-top: 1rem;">
                            <label class="seo-label" for="meta_description">Meta Description</label>
                            <textarea name="meta_description" id="meta_description" rows="3" oninput="calculateSEOScore()" class="seo-input" placeholder="Write a compelling meta description (140–160 characters)..."></textarea>
                        </div>

                        <div class="seo-field">
                            <label class="seo-label" for="meta_keywords">Meta Keywords</label>
                            <input type="text" name="meta_keywords" id="meta_keywords" placeholder="keyword1, keyword2" oninput="calculateSEOScore()" class="seo-input">
                            <div id="slider-keywords-hint" class="seo-slider-hint" style="display: none;">
                                <span><i class="fas fa-wand-magic-sparkles"></i> Slider Keywords: <strong id="slider-hint-text"></strong></span>
                                <button type="button" class="seo-btn seo-btn-secondary seo-btn-sm" onclick="applySliderKeywords()">Use Keywords</button>
                            </div>
                        </div>

                        <div class="seo-field">
                            <label class="seo-label" for="meta_author">Meta Author</label>
                            <input type="text" name="meta_author" id="meta_author" oninput="calculateSEOScore()" class="seo-input" placeholder="Author or brand name">
                        </div>

                        <!-- Social Open Graph (OG) tags -->
                        <div class="seo-divider"></div>
                        <div class="seo-section-title"><i class="fab fa-facebook-square"></i> Open Graph (Social Sharing)</div>

                        <div class="seo-form-grid">
                            <div class="seo-field">
                                <label class="seo-label" for="og_title">OG Title</label>
                                <input type="text" name="og_title" id="og_title" placeholder="Shared Title" class="seo-input">
                            </div>
                            <div class="seo-field">
                                <label class="seo-label" for="og_image">OG Image URL</label>
                                <input type="text" name="og_image" id="og_image" placeholder="https://example.com/assets/share-image.jpg" class="seo-input">
                            </div>
                        </div>

                        <div class="seo-field" style="margin-top: 1rem;">
                            <label class="seo-label" for="og_description">OG Description</label>
                            <textarea name="og_description" id="og_description" rows="2" class="seo-input" placeholder="Description shown when shared on social media..."></textarea>
                        </div>

                        <!-- Schema markup -->
                        <div class="seo-divider"></div>
                        <div class="seo-section-head">
                            <div class="seo-section-title"><i class="fas fa-code"></i> Schema Markup (JSON-LD)</div>
                            <button type="button" onclick="generateSchemaMarkup()" class="seo-btn seo-btn-secondary seo-btn-sm">
                                <i class="fas fa-wand-magic-sparkles"></i> Auto-Generate
                            </button>
                        </div>
                        <div class="seo-field">
                            <textarea name="schema_markup" id="schema_markup" rows="4" oninput="calculateSEOScore()" class="seo-input seo-code" placeholder='{"@context": "https://schema.org", "@type": "WebSite", ...}'></textarea>
                        </div>

                        <div class="seo-form-foot">
                            <label class="seo-check">
                                <input type="checkbox" name="is_active" id="is_active" value="1" checked>
                                <span class="seo-check-box"></span>
                                <span class="seo-check-text">Set Profile Active</span>
                            </label>
                            <button type="submit" name="save_seo_config" class="seo-btn seo-btn-primary">
                                <i class="fas fa-floppy-disk"></i> Save SEO Profile
                            </button>
                        </div>
                    </form>
                </div>

                <!-- URL Redirections Manager -->
                <div class="corona-card seo-card">
                    <div class="seo-card-head">
                        <h2><i class="fas fa-random"></i> 301/302 Redirect Manager <span class="seo-count-pill"><?php echo $totalRedirects; ?></span></h2>
                    </div>

                    <!-- Quick add form -->
                    <form method="POST" action="" class="seo-redirect-form">
                        <div class="seo-redirect-form-title"><i class="fas fa-plus"></i> Create Redirect Rule</div>
                        <div class="seo-redirect-grid">
                            <div class="seo-field">
                                <label class="seo-label" for="source_url">Source URL</label>
                                <input type="text" id="source_url" name="source_url" required placeholder="/old-page" class="seo-input">
                            </div>
                            <div class="seo-field">
                                <label class="seo-label" for="target_url">Target URL</label>
                                <input type="text" id="target_url" name="target_url" required placeholder="/new-page" class="seo-input">
                            </div>
                            <div class="seo-field">
                                <label class="seo-label" for="redirect_type">Type</label>
                                <select id="redirect_type" name="redirect_type" class="seo-input">
                                    <option value="301">301</option>
                                    <option value="302">302</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" name="save_redirect" class="seo-btn seo-btn-secondary">
                            <i class="fas fa-plus"></i> Add Redirect Rule
                        </button>
                    </form>

                    <?php if (empty($redirects)): ?>
                    <div class="seo-empty seo-empty-sm">
                        <i class="fas fa-route"></i>
                        <h3>No redirect rules</h3>
                        <p>Add 301 or 302 redirects to send old URLs to new pages.</p>
                    </div>
                    <?php else: ?>
                    <div class="seo-redirect-list">
                        <?php foreach ($redirects as $redir): ?>
                        <div class="seo-redirect-item">
                            <div class="seo-redirect-paths">
                                <span class="seo-path is-source"><?php echo $h($redir['source_url']); ?></span>
                                <i class="fas fa-arrow-right seo-redirect-arrow"></i>
                                <span class="seo-path is-target"><?php echo $h($redir['target_url']); ?></span>
                                <span class="seo-type-badge"><?php echo (int) $redir['redirect_type']; ?></span>
                            </div>
                            <div class="seo-redirect-actions">
                                <a href="seo_settings.php?action=toggle_redir&id=<?php echo (int) $redir['id']; ?>" class="seo-status <?php echo !empty($redir['is_active']) ? 'is-active' : 'is-inactive'; ?>" title="Click to toggle status">
                                    <span class="seo-dot"></span> <?php echo !empty($redir['is_active']) ? 'Active' : 'Inactive'; ?>
                                </a>
                                <a href="seo_settings.php?action=delete_redir&id=<?php echo (int) $redir['id']; ?>" class="seo-icon-btn is-danger" title="Delete redirect rule" onclick="return confirm('Delete redirect rule?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

            </div>

            <!-- Right Pane: Score Widget, Bot Crawl Logs & Auto Keywords -->
            <div class="seo-side">

                <!-- Realtime SEO Health Meter Widget -->
                <div class="corona-card seo-card">
                    <div class="seo-card-head">
                        <h2><i class="fas fa-gauge-high"></i> SEO Health Score</h2>
                        <span id="seo-score-value" class="seo-score-num">0%</span>
                    </div>

                    <div class="seo-score-track">
                        <div id="seo-score-progress" class="seo-score-bar"></div>
                    </div>

                    <div id="seo-score-status" class="seo-score-status">Calculating...</div>

                    <div class="seo-divider"></div>
                    <div class="seo-tips-title">Top Optimization Tips</div>
                    <ul id="seo-tips-list" class="seo-tips-list">
                        <!-- JS populated tips -->
                    </ul>
                </div>

                <!-- Bot Crawler Live Hits Log -->
                <div class="corona-card seo-card">
                    <div class="seo-card-head">
                        <h2><i class="fas fa-spider"></i> Live Bot Crawl Tracker <span class="seo-count-pill"><?php echo $recentCrawlers; ?></span></h2>
                    </div>
                    <?php if (empty($crawlers)): ?>
                    <div class="seo-empty seo-empty-sm">
                        <i class="fas fa-robot"></i>
                        <h3>No crawlers yet</h3>
                        <p>Search engine crawler visits will appear here.</p>
                    </div>
                    <?php else: ?>
                    <div class="seo-crawler-list">
                        <?php foreach ($crawlers as $bot): ?>
                        <div class="seo-crawler-item">
                            <div class="seo-crawler-top">
                                <span class="seo-crawler-name"><i class="fas fa-robot"></i> <?php echo $h($bot['bot_name']); ?></span>
                                <span class="seo-crawler-time"><?php echo date('M d, H:i:s', strtotime($bot['created_at'])); ?></span>
                            </div>
                            <div class="seo-crawler-url"><?php echo $h($bot['visited_url']); ?></div>
                            <div class="seo-crawler-ip">IP: <?php echo $h($bot['ip_address']); ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Auto SEO Keywords View Card -->
                <div class="corona-card seo-card">
                    <div class="seo-card-head">
                        <h2><i class="fas fa-tags"></i> Auto-Generated Keywords</h2>
                    </div>
                    <p class="seo-card-desc">These keywords are generated dynamically from active services and tools and injected globally in page headers.</p>

                    <div class="seo-keywords-box">
                        <?php
                        $auto_keys = [];
                        try {
                            $stmtS = $conn->query("SELECT title FROM services WHERE status = 'active'");
                            while ($r = $stmtS->fetch(PDO::FETCH_ASSOC)) {
                                if (!empty($r['title'])) { $auto_keys[] = ['name' => trim($r['title']), 'type' => 'Service']; }
                            }
                            $stmtT = $conn->query("SELECT title FROM tools WHERE status = 'active'");
                            while ($r = $stmtT->fetch(PDO::FETCH_ASSOC)) {
                                if (!empty($r['title'])) { $auto_keys[] = ['name' => trim($r['title']), 'type' => 'Tool']; }
                            }
                            $stmtSl = $conn->query("SELECT title, title_highlight, title_gradient, seo_keywords FROM hero_slides WHERE status = 'active'");
                            while ($r = $stmtSl->fetch(PDO::FETCH_ASSOC)) {
                                if (!empty($r['title'])) { $auto_keys[] = ['name' => trim($r['title']), 'type' => 'Slider']; }
                                if (!empty($r['title_highlight'])) { $auto_keys[] = ['name' => trim($r['title_highlight']), 'type' => 'Slider']; }
                                if (!empty($r['title_gradient'])) { $auto_keys[] = ['name' => trim($r['title_gradient']), 'type' => 'Slider']; }
                                if (!empty($r['seo_keywords'])) {
                                    $slide_keys = explode(',', $r['seo_keywords']);
                                    foreach ($slide_keys as $sk) {
                                        $sk_trimmed = trim($sk);
                                        if (!empty($sk_trimmed)) {
                                            $auto_keys[] = ['name' => $sk_trimmed, 'type' => 'Slider'];
                                        }
                                    }
                                }
                            }
                        } catch (Exception $e) {}

                        if (empty($auto_keys)): ?>
                        <div class="seo-empty seo-empty-sm">
                            <i class="fas fa-tags"></i>
                            <h3>No keywords yet</h3>
                            <p>No active services, tools or sliders found.</p>
                        </div>
                        <?php else: ?>
                        <div class="seo-keywords-wrap">
                            <?php
                            $unique_keys = [];
                            foreach ($auto_keys as $k) {
                                $unique_keys[$k['name']] = $k['type'];
                            }
                            foreach ($unique_keys as $name => $type):
                                $type_class = 'is-tool';
                                $icon_class = 'fas fa-screwdriver-wrench';
                                if ($type === 'Service') {
                                    $type_class = 'is-service';
                                    $icon_class = 'fas fa-briefcase';
                                } elseif ($type === 'Slider') {
                                    $type_class = 'is-slider';
                                    $icon_class = 'fas fa-images';
                                }
                            ?>
                            <span class="seo-keyword <?php echo $type_class; ?>">
                                <i class="<?php echo $icon_class; ?>"></i> <?php echo $h($name); ?>
                            </span>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
// Auto-generate Schema Markup JSON-LD based on current input values
function generateSchemaMarkup() {
    const siteUrl = '<?php echo SITE_URL; ?>';
    const siteTitle = document.getElementById('meta_title').value || '<?php echo htmlspecialchars(getSetting('site_name', 'NUR LAB')); ?>';
    const siteDesc = document.getElementById('meta_description').value || '';

    const schema = {
        "@context": "https://schema.org",
        "@type": "WebSite",
        "name": siteTitle,
        "url": siteUrl,
        "description": siteDesc,
        "potentialAction": {
            "@type": "SearchAction",
            "target": siteUrl + "/pages/blogs.php?search={search_term_string}",
            "query-input": "required name=search_term_string"
        }
    };

    document.getElementById('schema_markup').value = JSON.stringify(schema, null, 2);
    calculateSEOScore();
}

// Calculate SEO Health score in real-time
function calculateSEOScore() {
    let score = 0;
    const tips = [];

    // 1. Meta Title (25 pts)
    const titleVal = document.getElementById('meta_title').value.trim();
    if (titleVal.length >= 50 && titleVal.length <= 60) {
        score += 25;
    } else if (titleVal.length > 0) {
        score += 15;
        tips.push("Meta Title length is " + titleVal.length + " chars. Ideal size is 50-60 characters.");
    } else {
        tips.push("Add a Meta Title to improve click-through-rates.");
    }

    // 2. Meta Description (25 pts)
    const descVal = document.getElementById('meta_description').value.trim();
    if (descVal.length >= 140 && descVal.length <= 160) {
        score += 25;
    } else if (descVal.length > 0) {
        score += 15;
        tips.push("Meta Description is " + descVal.length + " chars. Ideal size is 140-160 characters.");
    } else {
        tips.push("Add a Meta Description for rich search snippets.");
    }

    // 3. Meta Keywords (20 pts)
    const keysVal = document.getElementById('meta_keywords').value.trim();
    if (keysVal.length > 0) {
        score += 20;
    } else {
        tips.push("Add Meta Keywords relevant to search intent.");
    }

    // 4. Schema Markup JSON Validity (20 pts)
    const schemaVal = document.getElementById('schema_markup').value.trim();
    if (schemaVal.length > 0) {
        try {
            JSON.parse(schemaVal);
            score += 20;
        } catch (e) {
            tips.push("Schema Markup JSON format is invalid.");
        }
    } else {
        tips.push("Auto-generate Schema Markup to enable rich snippets.");
    }

    // 5. Sitemap & Robots diagnostics (10 pts)
    const sitemapExists = <?php echo file_exists($sitemap_path) ? 'true' : 'false'; ?>;
    const robotsExists = <?php echo file_exists($robots_path) ? 'true' : 'false'; ?>;
    if (sitemapExists) score += 5; else tips.push("Generate Sitemap.xml file.");
    if (robotsExists) score += 5; else tips.push("Create Robots.txt file.");

    // Update Widget UI
    const scoreValEl = document.getElementById('seo-score-value');
    const scoreProgressEl = document.getElementById('seo-score-progress');
    const scoreStatusEl = document.getElementById('seo-score-status');
    const tipsListEl = document.getElementById('seo-tips-list');

    scoreValEl.innerText = score + '%';
    scoreProgressEl.style.width = score + '%';

    if (score >= 80) {
        scoreProgressEl.style.background = '#00d25b';
        scoreStatusEl.innerText = 'Excellent SEO Profile Health';
        scoreStatusEl.style.color = '#00d25b';
    } else if (score >= 50) {
        scoreProgressEl.style.background = '#ffab00';
        scoreStatusEl.innerText = 'Medium SEO Health - Recommend improvements';
        scoreStatusEl.style.color = '#ffab00';
    } else {
        scoreProgressEl.style.background = '#fc4b6c';
        scoreStatusEl.innerText = 'Critical SEO Improvements Required';
        scoreStatusEl.style.color = '#fc4b6c';
    }

    tipsListEl.innerHTML = '';
    if (tips.length > 0) {
        tips.slice(0, 3).forEach(tip => {
            const li = document.createElement('li');
            li.style.marginBottom = '6px';
            li.innerHTML = '<i class="fas fa-triangle-exclamation text-warning me-2" style="color: var(--warning) !important;"></i> ' + tip;
            tipsListEl.appendChild(li);
        });
    } else {
        tipsListEl.innerHTML = '<li style="color: var(--success);"><i class="fas fa-circle-check me-2"></i> Perfect optimization settings achieved!</li>';
    }
}

function editSEOConfig(cfg) {
    document.getElementById('form-panel-title').innerHTML = '<i class="fas fa-sliders"></i> Modify Profile #' + cfg.id;
    document.getElementById('configId').value = cfg.id;
    document.getElementById('cancel-config-edit').style.display = 'inline-flex';

    document.getElementById('config_title').value = cfg.config_title;
    document.getElementById('target_slider_id').value = cfg.target_slider_id || '';
    document.getElementById('meta_title').value = cfg.meta_title || '';
    document.getElementById('meta_description').value = cfg.meta_description || '';
    document.getElementById('meta_keywords').value = cfg.meta_keywords || '';
    document.getElementById('meta_author').value = cfg.meta_author || '';
    document.getElementById('schema_markup').value = cfg.schema_markup || '';
    document.getElementById('is_active').checked = parseInt(cfg.is_active) === 1;

    // New fields
    document.getElementById('meta_canonical_url').value = cfg.meta_canonical_url || '';
    document.getElementById('og_title').value = cfg.og_title || '';
    document.getElementById('og_description').value = cfg.og_description || '';
    document.getElementById('og_image').value = cfg.og_image || '';

    // Highlight Config List Card
    document.querySelectorAll('.seo-profile').forEach(c => c.classList.remove('is-editing'));
    const card = document.getElementById('config-card-' + cfg.id);
    if (card) card.classList.add('is-editing');

    document.getElementById('seoConfigForm').scrollIntoView({ behavior: 'smooth', block: 'center' });
    handleSliderChange();
    calculateSEOScore();
}

function resetConfigForm(isNew = false) {
    document.getElementById('form-panel-title').innerHTML = '<i class="fas fa-sliders"></i> SEO Config Editor';
    document.getElementById('configId').value = '0';
    document.getElementById('cancel-config-edit').style.display = 'none';
    document.getElementById('seoConfigForm').reset();
    document.querySelectorAll('.seo-profile').forEach(c => c.classList.remove('is-editing'));

    if (isNew) {
        document.getElementById('seoConfigForm').scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    handleSliderChange();
    calculateSEOScore();
}

// Slider keywords mapping
const sliderKeywords = {
    <?php foreach ($sliders as $slide):
        $keys = [];
        if (!empty($slide['title'])) $keys[] = trim($slide['title']);
        if (!empty($slide['title_highlight'])) $keys[] = trim($slide['title_highlight']);
        if (!empty($slide['title_gradient'])) $keys[] = trim($slide['title_gradient']);
        if (!empty($slide['seo_keywords'])) {
            $slide_keys = explode(',', $slide['seo_keywords']);
            foreach ($slide_keys as $sk) {
                $sk_trimmed = trim($sk);
                if (!empty($sk_trimmed)) $keys[] = $sk_trimmed;
            }
        }
        // Unique and flatten
        $keys = array_unique($keys);
        $joined = implode(', ', $keys);
    ?>
    "<?php echo $slide['id']; ?>": <?php echo json_encode($joined); ?>,
    <?php endforeach; ?>
};

function handleSliderChange() {
    const select = document.getElementById('target_slider_id');
    const hintDiv = document.getElementById('slider-keywords-hint');
    const hintText = document.getElementById('slider-hint-text');
    const val = select.value;

    if (val && sliderKeywords[val]) {
        hintText.innerText = sliderKeywords[val];
        hintDiv.style.display = 'flex';
    } else {
        hintDiv.style.display = 'none';
        hintText.innerText = '';
    }
}

function applySliderKeywords() {
    const select = document.getElementById('target_slider_id');
    const keywordsInput = document.getElementById('meta_keywords');
    const val = select.value;

    if (val && sliderKeywords[val]) {
        const sliderKeys = sliderKeywords[val];
        const existing = keywordsInput.value.trim();
        if (existing) {
            // Ask or append
            if (confirm('Append these keywords to existing ones? Click Cancel to overwrite instead.')) {
                // Parse existing keys and append uniquely
                const existingArr = existing.split(',').map(k => k.trim()).filter(Boolean);
                const sliderArr = sliderKeys.split(',').map(k => k.trim()).filter(Boolean);
                const combined = Array.from(new Set([...existingArr, ...sliderArr]));
                keywordsInput.value = combined.join(', ');
            } else {
                keywordsInput.value = sliderKeys;
            }
        } else {
            keywordsInput.value = sliderKeys;
        }
        calculateSEOScore();
    }
}

// Initialise real-time score check & slider change listener
document.addEventListener('DOMContentLoaded', () => {
    calculateSEOScore();

    const select = document.getElementById('target_slider_id');
    select.addEventListener('change', handleSliderChange);

    // Also trigger on load (in case form is pre-filled on edit)
    handleSliderChange();
});
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
