<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

$page_title = "Robots.txt";
$current_page = "robots_txt.php";

$message = '';
$error = '';

$robots_path = LEGACY_PUBLIC . '/robots.txt';

// Handle robots.txt save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_robots'])) {
    $robots_content = $_POST['robots_content'] ?? '';
    if (@file_put_contents($robots_path, $robots_content) !== false) { $message = "Robots.txt updated successfully."; } else { $error = "Failed to save Robots.txt."; }
}

// Load Robots.txt content
$robots_txt = '';
if (file_exists($robots_path)) { $robots_txt = file_get_contents($robots_path); } else {
    $robots_txt = "User-agent: *\nDisallow: /admin/\nDisallow: /backend/\n\nSitemap: " . SITE_URL . "/sitemap.xml";
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    <div class="v7-admin-header reveal" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; gap: 1.5rem; flex-wrap: wrap;">
        <div>
            <p style="font-size: 0.72rem; color: var(--primary); font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin: 0 0 4px 0;">Crawler Access // Robots.txt</p>
            <h1 style="font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px;">Robots.txt Configuration</h1>
            <p style="color: var(--text-muted); margin: 4px 0 0 0; font-size: 0.85rem;">Control how search engine crawlers index and access your website.</p>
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
        <!-- Robots.txt Editor Card -->
        <div class="corona-card">
            <h3 style="font-size: 1rem; font-weight: 700; color: #fff; margin-bottom: 1.25rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px;"><i class="fas fa-robot me-2 text-primary"></i> Robots.txt Editor</h3>
            <form method="POST" action="">
                <div class="form-group">
                    <textarea name="robots_content" rows="10" class="corona-input" style="font-family: monospace; color: var(--success); font-size: 0.88rem; line-height: 1.5; height: auto !important; min-height: 240px;" required><?php echo htmlspecialchars($robots_txt); ?></textarea>
                </div>
                <button type="submit" name="save_robots" class="btn btn-primary corona-btn-primary" style="font-weight: 600; border-radius: 10px; padding: 10px 24px; font-size: 0.88rem; margin-top: 1rem;">
                    <i class="fas fa-save me-2"></i> Save Robots.txt
                </button>
            </form>
        </div>

        <!-- Status Card -->
        <div class="corona-card">
            <h3 style="font-size: 1rem; font-weight: 700; color: #fff; margin-bottom: 1.25rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px;"><i class="fas fa-circle-info me-2 text-primary"></i> File Status</h3>
            <div style="display: flex; flex-direction: column; gap: 10px; font-size: 0.82rem;">
                <div style="padding: 10px 12px; background: var(--bg-darker); border: 1px solid var(--border-color); border-radius: 10px;">
                    <div style="font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); margin-bottom: 4px;">Status</div>
                    <?php if (file_exists($robots_path)): ?>
                        <span style="color: var(--success); font-weight: 700;"><i class="fas fa-circle-check me-1"></i> Active (robots.txt exists)</span>
                    <?php else: ?>
                        <span style="color: var(--warning); font-weight: 700;"><i class="fas fa-triangle-exclamation me-1"></i> Not created yet</span>
                    <?php endif; ?>
                </div>
                <?php if (file_exists($robots_path)): ?>
                <div style="padding: 10px 12px; background: var(--bg-darker); border: 1px solid var(--border-color); border-radius: 10px;">
                    <div style="font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); margin-bottom: 4px;">Last Modified</div>
                    <span style="color: #fff; font-weight: 600;"><?php echo date('M d, Y H:i:s', filemtime($robots_path)); ?></span>
                </div>
                <div style="padding: 10px 12px; background: var(--bg-darker); border: 1px solid var(--border-color); border-radius: 10px;">
                    <div style="font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); margin-bottom: 4px;">Public URL</div>
                    <a href="<?php echo SITE_URL; ?>/robots.txt" target="_blank" style="color: var(--primary); text-decoration: none; font-weight: 600;"><i class="fas fa-external-link-alt me-1" style="font-size: 0.72rem;"></i> <?php echo SITE_URL; ?>/robots.txt</a>
                </div>
                <?php endif; ?>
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

@media (max-width: 991px) {
    .grid-col-1-mobile {
        grid-template-columns: 1fr !important;
    }
}
</style>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
