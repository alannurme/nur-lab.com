<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/google_meet.php';
require_once dirname(__DIR__) . '/site_pages.php';

$conn = gmeet_pdo();
site_pages_ensure_table($conn);

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_site_page') {
        $slug     = trim((string) ($_POST['slug'] ?? ''));
        $existing = $slug !== '' ? site_pages_get($slug, $conn, true) : null;

        if (! $existing) {
            gmeet_flash_set('error', 'Page not found.');
            header('Location: ' . ADMIN_URL . '/pages/page_manager.php');
            exit;
        }

        $title        = trim((string) ($_POST['title'] ?? ''));
        $subtitle     = trim((string) ($_POST['subtitle'] ?? ''));
        $content      = str_replace(["\r\n", "\r"], "\n", (string) ($_POST['content'] ?? ''));
        $metaDesc     = trim((string) ($_POST['meta_description'] ?? ''));
        $metaKeywords = trim((string) ($_POST['meta_keywords'] ?? ''));

        $backUrl = ADMIN_URL . '/pages/page_manager.php?edit=' . rawurlencode($slug) . '#pageForm';

        if ($title === '') {
            gmeet_flash_set('error', 'Page title is required.');
            header('Location: ' . $backUrl);
            exit;
        }

        $title    = mb_substr($title, 0, 255);
        $subtitle = mb_substr($subtitle, 0, 500);

        $stmt = $conn->prepare('UPDATE site_pages SET title = ?, subtitle = ?, content = ?, meta_description = ?, meta_keywords = ?, updated_at = NOW() WHERE slug = ?');
        $stmt->execute([$title, $subtitle, $content, $metaDesc, $metaKeywords, $slug]);

        gmeet_flash_set('success', 'Page text updated successfully.');
        header('Location: ' . $backUrl);
        exit;
    }

    if ($action === 'toggle_site_page') {
        $slug     = trim((string) ($_POST['slug'] ?? ''));
        $existing = $slug !== '' ? site_pages_get($slug, $conn, true) : null;

        if (! $existing) {
            gmeet_flash_set('error', 'Page not found.');
            header('Location: ' . ADMIN_URL . '/pages/page_manager.php');
            exit;
        }

        $newStatus = ((string) ($existing['status'] ?? '') === 'enabled') ? 'disabled' : 'enabled';
        $stmt      = $conn->prepare('UPDATE site_pages SET status = ?, updated_at = NOW() WHERE slug = ?');
        $stmt->execute([$newStatus, $slug]);

        gmeet_flash_set('success', $newStatus === 'enabled' ? 'Page enabled.' : 'Page disabled.');
        header('Location: ' . ADMIN_URL . '/pages/page_manager.php');
        exit;
    }

    header('Location: ' . ADMIN_URL . '/pages/page_manager.php');
    exit;
}

$editSlug = trim((string) ($_GET['edit'] ?? ''));
$editPage = $editSlug !== '' ? site_pages_get($editSlug, $conn, true) : null;
if (! $editPage) {
    $editSlug = '';
}

$sitePages = site_pages_all($conn, true);
$flash     = gmeet_flash_get();

$page_title   = "Page Manager";
$current_page = "page_manager.php";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    <style>
        .page-header { text-align: left; margin-bottom: 1.25rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.25rem; }
        .page-header h1 { font-size: 1.8rem; font-weight: 700; color: var(--text-primary); margin: 0; letter-spacing: -0.5px; }
        .admin-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15); padding: 1.5rem; margin-bottom: 1.25rem; }
        .pm-card-title { margin: 0 0 1rem; font-size: 1.05rem; color: var(--text-primary); border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem; font-weight: 700; }
        .pm-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
        @media (max-width: 768px) { .pm-form-grid { grid-template-columns: 1fr; } }
        .form-label-dark { display: block; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); font-weight: 700; margin-bottom: 0.38rem; }
        .form-control-dark { width: 100%; background: var(--bg-input); border: 1px solid var(--border-color); color: var(--text-primary); border-radius: 8px; padding: 0.52rem 0.85rem; font-size: 0.86rem; outline: none; }
        .form-control-dark:focus { border-color: var(--primary); }
        .pm-textarea { font-family: inherit; line-height: 1.7; min-height: 360px; resize: vertical; }
        .pm-hint { margin: 8px 0 0; font-size: 0.76rem; color: var(--text-muted); line-height: 1.6; }
        .pm-hint code { color: var(--primary); background: rgba(var(--primary-rgb), 0.1); padding: 1px 5px; border-radius: 4px; font-size: 0.74rem; }
        .premium-btn { background: var(--primary); border: 1px solid var(--primary); color: #fff; padding: 0.52rem 1rem; border-radius: 8px; font-weight: 600; font-size: 0.84rem; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
        .premium-btn:hover { opacity: 0.92; color: #fff; }
        .btn-ghost { background: var(--bg-input); border: 1px solid var(--border-color); color: var(--text-muted); padding: 0.48rem 0.85rem; border-radius: 8px; font-size: 0.82rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
        .btn-ghost:hover { border-color: var(--primary); color: var(--text-primary); }
        .alert-box { padding: 0.85rem 1rem; border-radius: 10px; font-size: 0.86rem; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: rgba(var(--success-rgb), 0.12); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.25); }
        .alert-error { background: rgba(var(--danger-rgb), 0.12); color: var(--danger); border: 1px solid rgba(var(--danger-rgb), 0.25); }
        .pm-edit-meta { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 1rem; padding: 0.7rem 0.9rem; border-radius: 8px; background: var(--bg-input); border: 1px solid var(--border-color); font-size: 0.82rem; color: var(--text-muted); }
        .pm-edit-meta a { color: var(--primary); text-decoration: none; font-family: monospace; word-break: break-all; }
        .pm-edit-meta a:hover { text-decoration: underline; }
        .pm-table-wrap { overflow-x: auto; }
        .pm-table { width: 100%; border-collapse: collapse; font-size: 0.84rem; }
        .pm-table th { text-align: left; padding: 0.7rem 0.75rem; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); border-bottom: 1px solid var(--border-color); white-space: nowrap; }
        .pm-table td { padding: 0.75rem; border-bottom: 1px solid var(--border-color); color: var(--text-primary); vertical-align: middle; }
        .pm-table tr:last-child td { border-bottom: none; }
        .pm-page-title { font-weight: 700; color: var(--text-primary); }
        .pm-page-sub { font-size: 0.78rem; color: var(--text-muted); margin-top: 2px; line-height: 1.45; max-width: 360px; }
        .pm-page-slug { display: inline-block; margin-top: 4px; font-family: monospace; font-size: 0.72rem; color: var(--text-muted); background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 4px; padding: 1px 6px; }
        .pm-badge { display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: 999px; font-size: 0.72rem; font-weight: 700; white-space: nowrap; }
        .pm-badge-enabled { background: rgba(var(--success-rgb), 0.12); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.25); }
        .pm-badge-disabled { background: rgba(245, 158, 11, 0.14); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.3); }
        .pm-actions { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
        .pm-url { font-family: monospace; font-size: 0.76rem; color: var(--text-muted); word-break: break-all; }
        .pm-info-list { margin: 0; padding-left: 1.1rem; color: var(--text-muted); font-size: 0.84rem; line-height: 1.75; }
        .pm-info-list li { margin-bottom: 0.35rem; }
    </style>

    <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h6 class="text-uppercase text-danger fw-bold mb-2" style="letter-spacing: 4px; font-size: 0.75rem;">Content // Pages</h6>
            <h1>Page Manager</h1>
            <p style="color: var(--text-muted); margin: 6px 0 0; font-size: 0.86rem;">Edit the text content of your pre-designed pages and enable or disable them. Page layouts and designs are managed automatically.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="<?php echo gmeet_h(ADMIN_URL . '/pages/ads_manager.php'); ?>" class="btn-ghost"><i class="fas fa-rectangle-ad"></i> Ads Manager</a>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="alert-box <?php echo $flash['type'] === 'success' ? 'alert-success' : 'alert-error'; ?>">
            <i class="fas <?php echo $flash['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
            <span><?php echo gmeet_h($flash['text']); ?></span>
        </div>
    <?php endif; ?>

    <!-- Edit page text -->
    <?php if ($editPage): ?>
    <?php
    $isEnabled = (string) ($editPage['status'] ?? '') === 'enabled';
    $pageUrl   = SITE_URL . '/pages/' . rawurlencode((string) $editPage['slug']);
    ?>
    <div class="admin-card" id="pageForm">
        <h3 class="pm-card-title">
            <i class="fas fa-pen-to-square text-primary me-2"></i>
            Edit Page Text — <?php echo gmeet_h($editPage['title']); ?>
        </h3>

        <div class="pm-edit-meta">
            <span>Page URL:</span>
            <a href="<?php echo gmeet_h($pageUrl); ?>" target="_blank" rel="noopener"><?php echo gmeet_h($pageUrl); ?></a>
            <span class="pm-badge <?php echo $isEnabled ? 'pm-badge-enabled' : 'pm-badge-disabled'; ?>">
                <i class="fas <?php echo $isEnabled ? 'fa-circle-check' : 'fa-circle-pause'; ?>"></i>
                <?php echo $isEnabled ? 'Enabled' : 'Disabled'; ?>
            </span>
        </div>

        <form method="POST" action="">
            <input type="hidden" name="action" value="save_site_page">
            <input type="hidden" name="slug" value="<?php echo gmeet_h($editPage['slug']); ?>">

            <div class="pm-form-grid">
                <div>
                    <label class="form-label-dark">Page Title *</label>
                    <input type="text" name="title" class="form-control-dark" maxlength="255" required value="<?php echo gmeet_h($editPage['title'] ?? ''); ?>">
                </div>

                <div>
                    <label class="form-label-dark">Subtitle / Tagline</label>
                    <input type="text" name="subtitle" class="form-control-dark" maxlength="500" placeholder="Short tagline shown under the page title" value="<?php echo gmeet_h($editPage['subtitle'] ?? ''); ?>">
                </div>

                <div>
                    <label class="form-label-dark">Meta Keywords</label>
                    <input type="text" name="meta_keywords" class="form-control-dark" placeholder="about, company, mission" value="<?php echo gmeet_h($editPage['meta_keywords'] ?? ''); ?>">
                </div>

                <div>
                    <label class="form-label-dark">Meta Description</label>
                    <input type="text" name="meta_description" class="form-control-dark" placeholder="Short description for search engines" value="<?php echo gmeet_h($editPage['meta_description'] ?? ''); ?>">
                </div>

                <div style="grid-column: 1 / -1;">
                    <label class="form-label-dark">Page Content (Text Only)</label>
                    <textarea name="content" rows="16" class="form-control-dark pm-textarea" placeholder="Write your page text here..."><?php echo gmeet_h($editPage['content'] ?? ''); ?></textarea>
                    <p class="pm-hint">
                        Plain text only — HTML is not allowed. Leave a blank line for a new paragraph, start a line with <code>## </code> for a section heading, <code>### </code> for a sub-heading, <code>- </code> for bullet points, <code>1. </code> for numbered steps, and wrap words in <code>**double asterisks**</code> for bold text.
                    </p>
                </div>
            </div>

            <div class="d-flex gap-2 mt-3 flex-wrap">
                <button type="submit" class="premium-btn"><i class="fas fa-save"></i> Save Changes</button>
                <a href="<?php echo gmeet_h(ADMIN_URL . '/pages/page_manager.php'); ?>" class="btn-ghost"><i class="fas fa-xmark"></i> Cancel</a>
                <?php if ($isEnabled): ?>
                    <a href="<?php echo gmeet_h($pageUrl); ?>" target="_blank" rel="noopener" class="btn-ghost"><i class="fas fa-external-link-alt"></i> View Page</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <!-- Designed pages list -->
    <div class="admin-card">
        <h3 class="pm-card-title"><i class="fas fa-file-lines text-primary me-2"></i> Designed Pages (<?php echo count($sitePages); ?>)</h3>
        <?php if ($sitePages === []): ?>
            <div class="pm-empty" style="text-align:center; padding:2rem 1rem; color:var(--text-muted); font-size:0.88rem;">
                No pages found.
            </div>
        <?php else: ?>
            <div class="pm-table-wrap">
                <table class="pm-table">
                    <thead>
                        <tr>
                            <th>Page</th>
                            <th>URL</th>
                            <th>Status</th>
                            <th>Updated</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sitePages as $sp): ?>
                            <?php
                            $spSlug    = (string) ($sp['slug'] ?? '');
                            $spEnabled = (string) ($sp['status'] ?? '') === 'enabled';
                            $spUrl     = SITE_URL . '/pages/' . rawurlencode($spSlug);
                            $spSub     = trim((string) ($sp['subtitle'] ?? ''));
                            $spUpdated = ! empty($sp['updated_at']) ? date('M d, Y', strtotime((string) $sp['updated_at'])) : '—';
                            ?>
                            <tr>
                                <td>
                                    <div class="pm-page-title"><?php echo gmeet_h($sp['title'] ?? ''); ?></div>
                                    <?php if ($spSub !== ''): ?>
                                        <div class="pm-page-sub"><?php echo gmeet_h($spSub); ?></div>
                                    <?php endif; ?>
                                    <span class="pm-page-slug"><?php echo gmeet_h($spSlug); ?></span>
                                </td>
                                <td><span class="pm-url">/pages/<?php echo gmeet_h($spSlug); ?></span></td>
                                <td>
                                    <span class="pm-badge <?php echo $spEnabled ? 'pm-badge-enabled' : 'pm-badge-disabled'; ?>">
                                        <i class="fas <?php echo $spEnabled ? 'fa-circle-check' : 'fa-circle-pause'; ?>"></i>
                                        <?php echo $spEnabled ? 'Enabled' : 'Disabled'; ?>
                                    </span>
                                </td>
                                <td style="color: var(--text-muted); font-size: 0.8rem;"><?php echo gmeet_h($spUpdated); ?></td>
                                <td>
                                    <div class="pm-actions">
                                        <a href="<?php echo gmeet_h(ADMIN_URL . '/pages/page_manager.php?edit=' . rawurlencode($spSlug) . '#pageForm'); ?>" class="btn-ghost"><i class="fas fa-pen"></i> Edit Text</a>
                                        <form method="POST" action="" style="display:inline;">
                                            <input type="hidden" name="action" value="toggle_site_page">
                                            <input type="hidden" name="slug" value="<?php echo gmeet_h($spSlug); ?>">
                                            <button type="submit" class="btn-ghost" title="<?php echo $spEnabled ? 'Disable this page' : 'Enable this page'; ?>">
                                                <i class="fas <?php echo $spEnabled ? 'fa-toggle-off' : 'fa-toggle-on'; ?>"></i>
                                                <?php echo $spEnabled ? 'Disable' : 'Enable'; ?>
                                            </button>
                                        </form>
                                        <?php if ($spEnabled): ?>
                                            <a href="<?php echo gmeet_h($spUrl); ?>" target="_blank" rel="noopener" class="btn-ghost" title="View page"><i class="fas fa-external-link-alt"></i> View</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="admin-card">
        <h3 class="pm-card-title"><i class="fas fa-circle-info text-primary me-2"></i> How This Works</h3>
        <ul class="pm-info-list">
            <li>These pages are pre-designed to match the website theme. You can edit the title, subtitle, body text, and SEO meta text — the design stays intact.</li>
            <li>Use the <strong>Enable / Disable</strong> button to control whether a page is publicly visible.</li>
            <li>Disabled pages are hidden from the navigation menu, footer, sitemap, and AI knowledge, and return a 404 error when visited directly.</li>
            <li>Page content is plain text only. HTML tags are not rendered, so the layout remains consistent and safe.</li>
        </ul>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
