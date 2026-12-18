<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

require_once dirname(__DIR__) . '/models/Blog.php';
require_once dirname(__DIR__) . '/models/BlogScraper.php';

$blogModel = new Blog();
$scraper = new BlogScraper();

$page_title = "Blog Automation";
$current_page = "blog_automation.php";

$message = '';
$error = '';

// Handle Actions
if (isset($_GET['action'])) {
    if ($_GET['action'] === 'delete' && isset($_GET['id'])) {
        if ($scraper->deleteSource((int)$_GET['id'])) {
            $message = "Source removed from archives.";
        }
    }
    
    if ($_GET['action'] === 'sync' && isset($_GET['id'])) {
        $count = $scraper->autoSync((int)$_GET['id']);
        if ($count !== false) {
            $message = "Successfully synchronized $count new items from the source.";
        } else {
            $error = "Synchronization failed. The site might be blocking requests or the link is invalid.";
        }
    }
}

// Handle Add Source
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_source'])) {
    $data = [
        'name' => $_POST['name'],
        'url' => $_POST['url'],
        'category_id' => (int)$_POST['category_id'],
        'is_active' => 1
    ];
    if ($scraper->addSource($data)) {
        $message = "New external source integrated.";
    } else {
        $error = "Failed to add source.";
    }
}

$sources = $scraper->getAllSources();
$categories = $blogModel->getAllCategories();

require_once dirname(__DIR__) . '/includes/header.php';
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;800;900&display=swap');

:root {
    --accent-red: #ff3333;
    --glass-bg: rgba(255, 255, 255, 0.03);
    --glass-border: rgba(255, 255, 255, 0.08);
}

body {
    background-color: #08080a !important;
    font-family: 'Outfit', sans-serif !important;
    color: #fff !important;
}

.mesh-bg {
    position: fixed;
    top: 50%;
    left: 50%;
    width: 200%;
    height: 200%;
    transform: translate(-50%, -50%);
    background: radial-gradient(circle at 30% 30%, rgba(var(--primary-rgb), 0.03) 0%, transparent 50%),
                radial-gradient(circle at 70% 70%, rgba(var(--info-rgb), 0.03) 0%, transparent 50%);
    filter: blur(100px);
    z-index: -1;
}

.cinematic-card {
    background: var(--glass-bg);
    backdrop-filter: blur(15px);
    -webkit-backdrop-filter: blur(15px);
    border: 1px solid var(--glass-border);
    border-radius: 30px;
    padding: 2.5rem;
    box-shadow: 0 40px 100px -20px rgba(0, 0, 0, 0.5);
    transition: all 0.4s ease;
}

.page-header h1 {
    font-size: 3rem;
    font-weight: 900;
    letter-spacing: -2px;
}

.premium-btn {
    background: #fff;
    color: #000;
    padding: 12px 30px;
    border-radius: 50px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1px;
    border: none;
    transition: all 0.3s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    font-size: 0.85rem;
}

.premium-btn:hover {
    background: var(--accent-red);
    color: #fff;
    transform: translateY(-3px);
    box-shadow: 0 10px 20px rgba(255, 51, 51, 0.3);
}

.master-input {
    background: rgba(0,0,0,0.3);
    border: 1px solid var(--glass-border);
    border-radius: 15px;
    padding: 15px 20px;
    color: #fff;
    width: 100%;
    outline: none;
    transition: all 0.3s ease;
}

.master-input:focus {
    border-color: var(--accent-red);
}

.admin-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0 15px;
}

.admin-table th {
    padding: 15px 25px;
    color: rgba(255,255,255,0.4);
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 2px;
    font-weight: 800;
}

.admin-table tr {
    background: rgba(255,255,255,0.02);
    transition: all 0.3s ease;
}

.admin-table tr:hover {
    background: rgba(255,255,255,0.05);
    transform: scale(1.005);
}

.admin-table td {
    padding: 20px 25px;
    border-top: 1px solid var(--glass-border);
    border-bottom: 1px solid var(--glass-border);
}

.admin-table td:first-child { border-left: 1px solid var(--glass-border); border-radius: 20px 0 0 20px; }
.admin-table td:last-child { border-right: 1px solid var(--glass-border); border-radius: 0 20px 20px 0; }

.btn-circle {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255,255,255,0.05);
    border: 1px solid var(--glass-border);
    color: #fff;
    transition: all 0.3s ease;
    text-decoration: none;
}

.btn-circle:hover {
    background: var(--accent-red);
    color: #fff;
    transform: scale(1.1);
}

.sync-badge {
    font-size: 0.65rem;
    padding: 4px 10px;
    border-radius: 12px;
    background: rgba(255,255,255,0.05);
    color: rgba(255,255,255,0.5);
    text-transform: uppercase;
    letter-spacing: 1px;
}
</style>

<div class="mesh-bg"></div>

<div class="main-content">
    <div class="page-header d-flex justify-content-between align-items-center mb-5">
        <div>
            <h6 class="text-uppercase text-danger fw-bold mb-2" style="letter-spacing: 4px; font-size: 0.75rem;">Neural Scraper</h6>
            <h1>Blog Automation</h1>
        </div>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success border-0 bg-success bg-opacity-10 text-success mb-4 runded-4">
            <i class="fas fa-check-circle me-2"></i> <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger border-0 bg-danger bg-opacity-10 text-danger mb-4 runded-4">
            <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <div class="row g-5">
        <div class="col-md-4">
            <div class="cinematic-card">
                <h4 class="mb-4 fw-bold text-premium-glow">Integrate Source</h4>
                <form method="POST">
                    <div class="form-group mb-4">
                        <label class="text-uppercase small fw-bold opacity-50 mb-2 d-block">Source Name</label>
                        <input type="text" name="name" class="master-input" required placeholder="e.g. Tech Radar RSS">
                    </div>
                    <div class="form-group mb-4">
                        <label class="text-uppercase small fw-bold opacity-50 mb-2 d-block">Feed/Site URL</label>
                        <input type="url" name="url" class="master-input" required placeholder="https://...">
                    </div>
                    <div class="form-group mb-4">
                        <label class="text-uppercase small fw-bold opacity-50 mb-2 d-block">Default Category</label>
                        <select name="category_id" class="master-input" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" name="add_source" class="premium-btn w-100 py-4 justify-content-center">
                        <i class="fas fa-plug"></i> Activate Pipeline
                    </button>
                </form>
            </div>
        </div>
        <div class="col-md-8">
            <div class="cinematic-card p-4">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Source</th>
                            <th>Target</th>
                            <th>Activity</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($sources)): ?>
                        <tr><td colspan="4" class="text-center py-5 opacity-50">No automated pipelines established.</td></tr>
                        <?php else: ?>
                        <?php foreach ($sources as $source): ?>
                        <tr>
                            <td>
                                <div class="fw-bold"><?php echo htmlspecialchars($source['name']); ?></div>
                                <div class="small opacity-40"><?php echo htmlspecialchars($source['url']); ?></div>
                            </td>
                            <td>
                                <span class="badge bg-white bg-opacity-5 text-white-50 px-3 py-2 rounded-3"><?php echo htmlspecialchars($source['category_name']); ?></span>
                            </td>
                            <td>
                                <div class="sync-badge">Last Sync: <?php echo $source['last_sync'] ?: 'Never'; ?></div>
                            </td>
                            <td>
                                <div class="d-flex gap-2">
                                    <a href="?action=sync&id=<?php echo $source['id']; ?>" class="btn-circle text-success" title="Run Now"><i class="fas fa-sync-alt"></i></a>
                                    <a href="?action=delete&id=<?php echo $source['id']; ?>" class="btn-circle text-danger" title="Delete" onclick="return confirm('Abort this automated pipeline?')"><i class="fas fa-trash-alt"></i></a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
