<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

$page_title = "Sitemap Settings";
$current_page = "sitemap_settings.php";

$db = new Database();
$conn = $db->getConnection();

$message = '';
$error = '';

$sitemap_path = LEGACY_PUBLIC . '/sitemap.xml';
$html_sitemap_path = WRITEPATH . 'sitemap.html';

// Handle sitemap generation (XML & HTML)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_sitemap'])) {
    $urls = [
        SITE_URL . '/',
        SITE_URL . '/pages/about.php',
        SITE_URL . '/services',
        SITE_URL . '/pages/blogs.php',
        SITE_URL . '/pages/pricing.php',
        SITE_URL . '/pages/team.php',
        SITE_URL . '/pages/tools.php',
        SITE_URL . '/pages/contact.php'
    ];
    
    $services_rows = [];
    $blogs_rows = [];
    $tools_rows = [];
    
    try {
        $stmt = $conn->query("SELECT id, title, slug FROM services WHERE status = 'active'");
        $services_rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($services_rows as $row) { $urls[] = SITE_URL . "/service/" . rawurlencode((string) ($row['slug'] ?: $row['id'])); }
        
        $stmt = $conn->query("SELECT title, slug FROM blogs WHERE status = 'Published'");
        $blogs_rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($blogs_rows as $row) { $urls[] = SITE_URL . "/pages/blog-single.php?slug=" . urlencode($row['slug']); }
        
        $stmt = $conn->query("SELECT title, slug FROM tools WHERE is_active = 1");
        $tools_rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($tools_rows as $row) { $urls[] = SITE_URL . "/pages/tool_detail.php?slug=" . urlencode($row['slug']); }
    } catch (Exception $e) {}
    
    // Generate XML
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
    foreach ($urls as $url) {
        $xml .= "  <url>\n    <loc>" . htmlspecialchars($url) . "</loc>\n    <lastmod>" . date('Y-m-d') . "</lastmod>\n    <changefreq>weekly</changefreq>\n    <priority>0.8</priority>\n  </url>\n";
    }
    $xml .= "</urlset>";
    $xml_status = @file_put_contents($sitemap_path, $xml);
    
    // Generate HTML Sitemap Page
    $html_sitemap = '<?php
require_once __DIR__ . "/backend/config/config.php";
$page_title = "Sitemap";
$page = "sitemap";
require_once __DIR__ . "/includes/header.php";
?>
<main class="container" style="padding: 160px 0 100px;">
    <div class="text-center mb-5">
        <h6 style="text-transform: uppercase; letter-spacing: 4px; color: var(--primary); font-weight: 700; font-size: 0.8rem; margin-bottom: 10px;">Navigation // Sitemap</h6>
        <h1 class="glitch-text" data-text="Site Directory" style="font-size: 3rem; font-weight: 800; color: #fff;">Site Directory</h1>
        <p class="text-muted mt-2" style="max-width: 600px; margin: 0 auto;">Direct navigation indexes for all dynamic pages, services, tools, and news blogs.</p>
    </div>

    <div class="row mt-5">
        <!-- Main Pages -->
        <div class="col-md-4 mb-4">
            <div class="glass" style="padding: 2.2rem; border-radius: 18px; border: 1px solid var(--glass-border); background: rgba(255,255,255,0.01); height: 100%;">
                <h3 style="font-size: 1.3rem; font-weight: 700; color: #fff; margin-bottom: 1.5rem;"><i class="fas fa-link me-2 text-primary"></i> Main Directory</h3>
                <ul class="list-unstyled" style="line-height: 2.4; font-size: 0.95rem;">
                    <li><a href="<?php echo SITE_URL; ?>/" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;" onmouseover="this.style.color=\'var(--primary)\'" onmouseout="this.style.color=\'var(--text-muted)\'"><i class="fas fa-angle-right me-2 text-primary"></i> Home</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/pages/about.php" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;" onmouseover="this.style.color=\'var(--primary)\'" onmouseout="this.style.color=\'var(--text-muted)\'"><i class="fas fa-angle-right me-2 text-primary"></i> About Us</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/services" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;" onmouseover="this.style.color=\'var(--primary)\'" onmouseout="this.style.color=\'var(--text-muted)\'"><i class="fas fa-angle-right me-2 text-primary"></i> Services</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/pages/blogs.php" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;" onmouseover="this.style.color=\'var(--primary)\'" onmouseout="this.style.color=\'var(--text-muted)\'"><i class="fas fa-angle-right me-2 text-primary"></i> Blogs & Insights</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/pages/pricing.php" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;" onmouseover="this.style.color=\'var(--primary)\'" onmouseout="this.style.color=\'var(--text-muted)\'"><i class="fas fa-angle-right me-2 text-primary"></i> Pricing Plans</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/pages/team.php" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;" onmouseover="this.style.color=\'var(--primary)\'" onmouseout="this.style.color=\'var(--text-muted)\'"><i class="fas fa-angle-right me-2 text-primary"></i> Our Team</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/pages/tools.php" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;" onmouseover="this.style.color=\'var(--primary)\'" onmouseout="this.style.color=\'var(--text-muted)\'"><i class="fas fa-angle-right me-2 text-primary"></i> Tools</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/pages/contact.php" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;" onmouseover="this.style.color=\'var(--primary)\'" onmouseout="this.style.color=\'var(--text-muted)\'"><i class="fas fa-angle-right me-2 text-primary"></i> Contact</a></li>
                </ul>
            </div>
        </div>

        <!-- Services -->
        <div class="col-md-4 mb-4">
            <div class="glass" style="padding: 2.2rem; border-radius: 18px; border: 1px solid var(--glass-border); background: rgba(255,255,255,0.01); height: 100%;">
                <h3 style="font-size: 1.3rem; font-weight: 700; color: #fff; margin-bottom: 1.5rem;"><i class="fas fa-cogs me-2 text-primary"></i> Services</h3>
                <ul class="list-unstyled" style="line-height: 2.4; font-size: 0.95rem;">
';
    foreach ($services_rows as $row) {
        $html_sitemap .= '                    <li><a href="<?php echo SITE_URL; ?>/service/' . rawurlencode((string) ($row['slug'] ?: $row['id'])) . '" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;" onmouseover="this.style.color=\'var(--primary)\'" onmouseout="this.style.color=\'var(--text-muted)\'"><i class="fas fa-angle-right me-2 text-primary"></i> ' . htmlspecialchars($row['title']) . '</a></li>' . "\n";
    }
    if (empty($services_rows)) { $html_sitemap .= '                    <li style="color: var(--text-muted);">No services available.</li>'; }
    $html_sitemap .= '                </ul>
            </div>
        </div>

        <!-- Tools & Blogs -->
        <div class="col-md-4 mb-4">
            <div class="glass" style="padding: 2.2rem; border-radius: 18px; border: 1px solid var(--glass-border); background: rgba(255,255,255,0.01); height: 100%;">
                <h3 style="font-size: 1.3rem; font-weight: 700; color: #fff; margin-bottom: 1.5rem;"><i class="fas fa-compass me-2 text-primary"></i> Explore More</h3>
                <ul class="list-unstyled" style="line-height: 2.4; font-size: 0.95rem;">
';
    foreach ($tools_rows as $row) {
        $html_sitemap .= '                    <li><a href="<?php echo SITE_URL; ?>/pages/tool_detail.php?slug=' . urlencode($row['slug']) . '" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;" onmouseover="this.style.color=\'var(--primary)\'" onmouseout="this.style.color=\'var(--text-muted)\'"><i class="fas fa-screwdriver-wrench me-2 text-primary"></i> [Tool] ' . htmlspecialchars($row['title']) . '</a></li>' . "\n";
    }
    foreach ($blogs_rows as $row) {
        $html_sitemap .= '                    <li><a href="<?php echo SITE_URL; ?>/pages/blog-single.php?slug=' . urlencode($row['slug']) . '" style="color: var(--text-muted); text-decoration: none; transition: color 0.3s;" onmouseover="this.style.color=\'var(--primary)\'" onmouseout="this.style.color=\'var(--text-muted)\'"><i class="fas fa-newspaper me-2 text-primary"></i> [Blog] ' . htmlspecialchars($row['title']) . '</a></li>' . "\n";
    }
    if (empty($tools_rows) && empty($blogs_rows)) { $html_sitemap .= '                    <li style="color: var(--text-muted);">No tools or blogs configured yet.</li>'; }
    $html_sitemap .= '                </ul>
            </div>
        </div>
    </div>
</main>
<?php require_once __DIR__ . "/includes/footer.php"; ?>';
    
    $html_status = @file_put_contents($html_sitemap_path, $html_sitemap);

    if ($xml_status && $html_status) {
        $message = "XML Sitemap & HTML Sitemap Page generated successfully.";
    } else {
        $error = "Failed to compile sitemaps. Check write permissions.";
    }
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    <div class="v7-admin-header reveal" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; gap: 1.5rem; flex-wrap: wrap;">
        <div>
            <p style="font-size: 0.72rem; color: var(--primary); font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin: 0 0 4px 0;">Search Indexing // Sitemap</p>
            <h1 style="font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px;">Sitemap Configuration</h1>
            <p style="color: var(--text-muted); margin: 4px 0 0 0; font-size: 0.85rem;">Generate and manage XML sitemap &amp; HTML sitemap page for search engines.</p>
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

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem;" class="grid-col-1-mobile">
        <!-- Sitemap Generator Card -->
        <div class="corona-card">
            <h3 style="font-size: 1rem; font-weight: 700; color: #fff; margin-bottom: 1.25rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px;"><i class="fas fa-sitemap me-2 text-primary"></i> Sitemap Generator</h3>
            <p style="font-size: 0.82rem; color: var(--text-muted); line-height: 1.5; margin-bottom: 1.25rem;">Generate the XML sitemap (<code>sitemap.xml</code>) and HTML sitemap page from all active pages, services, tools and published blogs.</p>
            <form method="POST" action="">
                <button type="submit" name="generate_sitemap" class="btn btn-secondary corona-btn-primary" style="font-size: 0.88rem; padding: 10px 24px; border-radius: 10px; font-weight: 600;">
                    <i class="fas fa-arrows-spin me-1"></i> Generate Sitemaps
                </button>
            </form>
        </div>

        <!-- Sitemap Status Card -->
        <div class="corona-card">
            <h3 style="font-size: 1rem; font-weight: 700; color: #fff; margin-bottom: 1.25rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px;"><i class="fas fa-circle-info me-2 text-primary"></i> Sitemap Status</h3>
            <div style="display: flex; flex-direction: column; gap: 10px; font-size: 0.82rem;">
                <div style="padding: 10px 12px; background: var(--bg-darker); border: 1px solid var(--border-color); border-radius: 10px;">
                    <div style="font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); margin-bottom: 4px;">XML Sitemap (sitemap.xml)</div>
                    <?php if (file_exists($sitemap_path)): ?>
                        <div style="color: var(--success); font-weight: 700; margin-bottom: 4px;"><i class="fas fa-circle-check me-1"></i> Generated</div>
                        <div style="color: var(--text-muted); font-size: 0.75rem; margin-bottom: 6px;">Last modified: <?php echo date('M d, Y H:i:s', filemtime($sitemap_path)); ?></div>
                        <a href="<?php echo SITE_URL; ?>/sitemap.xml" target="_blank" style="color: var(--primary); text-decoration: none; font-weight: 600;"><i class="fas fa-external-link-alt me-1" style="font-size: 0.72rem;"></i> View XML Sitemap</a>
                    <?php else: ?>
                        <span style="color: var(--warning); font-weight: 700;"><i class="fas fa-triangle-exclamation me-1"></i> Not generated yet</span>
                    <?php endif; ?>
                </div>

                <div style="padding: 10px 12px; background: var(--bg-darker); border: 1px solid var(--border-color); border-radius: 10px;">
                    <div style="font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); margin-bottom: 4px;">HTML Sitemap</div>
                    <?php if (file_exists($html_sitemap_path)): ?>
                        <div style="color: var(--success); font-weight: 700; margin-bottom: 4px;"><i class="fas fa-circle-check me-1"></i> Generated</div>
                        <div style="color: var(--text-muted); font-size: 0.75rem; margin-bottom: 6px;">Last modified: <?php echo date('M d, Y H:i:s', filemtime($html_sitemap_path)); ?></div>
                        <a href="<?php echo SITE_URL; ?>/sitemap.php" target="_blank" style="color: var(--primary); text-decoration: none; font-weight: 600;"><i class="fas fa-external-link-alt me-1" style="font-size: 0.72rem;"></i> View HTML Sitemap</a>
                    <?php else: ?>
                        <span style="color: var(--warning); font-weight: 700;"><i class="fas fa-triangle-exclamation me-1"></i> Not generated yet</span>
                    <?php endif; ?>
                </div>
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

@media (max-width: 991px) {
    .grid-col-1-mobile {
        grid-template-columns: 1fr !important;
    }
}
</style>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
