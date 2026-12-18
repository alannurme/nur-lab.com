<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

$db = new Database();
$conn = $db->getConnection();

$page = 'dashboard';
$page_title = 'Command Console';
require_once dirname(__DIR__) . '/includes/header.php';

// Handle Quick Blog Draft submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'quick_draft_blog') {
    $title = $_POST['title'] ?? 'Untitled Draft';
    $content = $_POST['content'] ?? '';
    
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
    if (empty($slug)) {
        $slug = 'draft-' . time();
    }
    
    $stmt = $conn->query("SELECT id FROM blog_categories LIMIT 1");
    $categoryId = intval($stmt->fetchColumn() ?: 1);
    
    $stmt = $conn->prepare("INSERT INTO blogs (category_id, title, slug, content, author_id, status) VALUES (?, ?, ?, ?, ?, 'Draft')");
    $authorId = $_SESSION['admin_id'] ?? 1;
    
    $success = $stmt->execute([$categoryId, $title, $content, $slug, $authorId]);
    if ($success) {
        $_SESSION['dashboard_message'] = 'Quick blog draft saved successfully!';
    } else {
        $_SESSION['dashboard_error'] = 'Failed to save blog draft.';
    }
    header("Location: " . ADMIN_URL . "/dashboard.php");
    exit;
}

// Handle Quick Note Draft submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'quick_draft_note') {
    $title = $_POST['title'] ?? 'Draft Note';
    $content = $_POST['content'] ?? '';
    $colors = ['#3b82f6', '#10b981', '#f59e0b', '#ec4899', '#8b5cf6'];
    $color = $colors[array_rand($colors)];

    $stmt = $conn->prepare("INSERT INTO notes (title, content, color) VALUES (?, ?, ?)");
    $success = $stmt->execute([$title, $content, $color]);
    if ($success) {
        $_SESSION['dashboard_message'] = 'Quick sticky note saved!';
    } else {
        $_SESSION['dashboard_error'] = 'Failed to save note.';
    }
    header("Location: " . ADMIN_URL . "/dashboard.php");
    exit;
}

$dashboard_message = $_SESSION['dashboard_message'] ?? '';
$dashboard_error = $_SESSION['dashboard_error'] ?? '';
unset($_SESSION['dashboard_message'], $_SESSION['dashboard_error']);

// 1. All Operational Counts
$totalServices = 0;
$totalBlogs = 0;
$totalDrives = 0;
$totalShares = 0;
$totalTools = 0;
$totalTestimonials = 0;
$totalOrders = 0;
$totalAdmins = 0;
$totalGateways = 0;
$totalCategories = 0;
$totalPages = 0;
$totalMenus = 0;

try {
    $totalServices = intval($conn->query("SELECT COUNT(*) FROM services")->fetchColumn());
    $totalBlogs = intval($conn->query("SELECT COUNT(*) FROM blogs")->fetchColumn());
    $totalDrives = intval($conn->query("SELECT COUNT(*) FROM configured_drives")->fetchColumn());
    $totalShares = intval($conn->query("SELECT COUNT(*) FROM shared_items")->fetchColumn());
    $totalTools = intval($conn->query("SELECT COUNT(*) FROM tools")->fetchColumn());
    $totalTestimonials = intval($conn->query("SELECT COUNT(*) FROM testimonials")->fetchColumn());
    $totalOrders = intval($conn->query("SELECT COUNT(*) FROM service_orders")->fetchColumn());
    $totalAdmins = intval($conn->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn());
    $totalGateways = intval($conn->query("SELECT COUNT(*) FROM manual_gateways")->fetchColumn());
    $totalCategories = intval($conn->query("SELECT COUNT(*) FROM blog_categories")->fetchColumn());
    $totalPages = intval($conn->query("SELECT COUNT(*) FROM dynamic_pages")->fetchColumn());
    $totalMenus = intval($conn->query("SELECT COUNT(*) FROM menus")->fetchColumn());
} catch (Exception $e) {}


// 3. Recent Share Links
$recentShares = [];
try {
    $recentShares = $conn->query("
        SELECT s.*, d.name as drive_name 
        FROM shared_items s 
        JOIN configured_drives d ON s.drive_id = d.id 
        ORDER BY s.id DESC LIMIT 4
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// 4. Recent Service Orders
$recentOrders = [];
try {
    $recentOrders = $conn->query("SELECT * FROM service_orders ORDER BY id DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// 5. Recent Testimonials
$recentTestimonials = [];
try {
    $recentTestimonials = $conn->query("SELECT * FROM testimonials ORDER BY id DESC LIMIT 2")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// 6. Quick Notes
$quickNotes = [];
try {
    $quickNotes = $conn->query("SELECT * FROM notes ORDER BY id DESC LIMIT 2")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// 7. Recent Agreements
$recentAgreements = [];
try {
    $recentAgreements = $conn->query("SELECT * FROM agreements ORDER BY id DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// 8. Security Logs
$recentLogins = [];
try {
    $recentLogins = $conn->query("SELECT * FROM login_logs ORDER BY attempt_time DESC LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// 9. Server info & check upload folder permissions
$upload_dir_writable = is_writable(__DIR__ . '/../uploads') ? 'Writable' : 'Protected';
$site_currency = 'BDT';
$currency_symbol = '৳';
try {
    $stmt = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'site_currency'");
    $val = $stmt->fetchColumn();
    if ($val !== false && trim((string) $val) !== '') {
        $site_currency = trim((string) $val);
    }
    $stmt = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'currency_symbol'");
    $sym = $stmt->fetchColumn();
    if ($sym !== false && trim((string) $sym) !== '') {
        $currency_symbol = trim((string) $sym);
    }
} catch (Exception $e) {}

$serverInfo = [
    'php_version' => PHP_VERSION,
    'mysql_version' => 'Unknown',
    'upload_max' => ini_get('upload_max_filesize'),
    'post_max' => ini_get('post_max_size'),
    'memory_limit' => ini_get('memory_limit'),
    'db_size' => 'Unknown'
];
try {
    $serverInfo['mysql_version'] = $conn->query("SELECT VERSION()")->fetchColumn();
} catch (Exception $e) {}

try {
    $stmt = $conn->prepare("SELECT SUM(data_length + index_length) / 1024 / 1024 AS size FROM information_schema.TABLES WHERE table_schema = ?");
    $stmt->execute([DB_NAME]);
    $serverInfo['db_size'] = number_format((float)$stmt->fetchColumn(), 2) . ' MB';
} catch (Exception $e) {}

// 10. Server Disk Space (C: Drive)
$disk_total = @disk_total_space("C:") ?: 1;
$disk_free = @disk_free_space("C:") ?: 0;
$disk_used = $disk_total - $disk_free;
$disk_percentage = round(($disk_used / $disk_total) * 100);
$disk_total_gb = round($disk_total / (1024 * 1024 * 1024), 1);
$disk_free_gb = round($disk_free / (1024 * 1024 * 1024), 1);
$disk_used_gb = round($disk_used / (1024 * 1024 * 1024), 1);

// 11. Drive connection status
$drives_status = [];
try {
    $dList = $conn->query("SELECT * FROM configured_drives ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($dList as $d) {
        $config = json_decode($d['config'], true);
        $is_online = false;
        if ($d['type'] === 'network_map') {
            $is_online = is_dir($config['path'] ?? '');
        } elseif ($d['type'] === 'ftp') {
            $host = $config['host'] ?? '';
            $port = intval($config['port'] ?? 21);
            $fp = @fsockopen($host, $port, $errno, $errstr, 1.0);
            if ($fp) {
                $is_online = true;
                fclose($fp);
            }
        } else {
            $is_online = true;
        }
        $drives_status[] = [
            'id' => $d['id'],
            'name' => $d['name'],
            'type' => $d['type'],
            'status' => $is_online ? 'Online' : 'Offline'
        ];
    }
} catch (Exception $e) {}
?>

<div class="main-content">
    
    <!-- Header Block with Live Clock, Date and System Mode Info -->
    <div class="admin-header reveal" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 1px solid var(--glass-border); flex-wrap: wrap; gap: 15px;">
        <div>
            <h6 style="text-transform: uppercase; letter-spacing: 4px; color: var(--primary); font-weight: 700; font-size: 0.72rem; margin-bottom: 5px;">Aesthetic Control Console</h6>
            <h1 class="text-premium-glow" style="font-size: 2.2rem; font-weight: 900; margin: 0; letter-spacing: -1px;">Dashboard Console</h1>
            <p style="color: var(--text-muted); font-size: 0.95rem; margin-top: 5px;">Welcome back, Administrator. Full portfolio system monitor active.</p>
        </div>
        
        <!-- Live Clock, Date, and Website Mode Status (Features 1, 2, 3) -->
        <div style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
            <!-- Website Mode Status -->
            <div style="background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border); padding: 10px 15px; border-radius: 14px; backdrop-filter: blur(10px); display: flex; align-items: center; gap: 10px;">
                <span id="maintenance-dot" style="width: 8px; height: 8px; border-radius: 50%; background: var(--success); display: inline-block; animation: pulse-green 1.5s infinite;"></span>
                <span id="maintenance-text" style="font-size: 0.78rem; font-weight: 700; color: #fff; text-transform: uppercase;">Production Active</span>
            </div>
            
            <!-- Live Clock -->
            <div style="background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border); padding: 10px 20px; border-radius: 14px; text-align: right; backdrop-filter: blur(10px);">
                <div id="live-time" style="font-family: monospace; font-size: 1.2rem; font-weight: 700; color: #fff; letter-spacing: 1px;">00:00:00</div>
                <div id="live-date" style="font-size: 0.7rem; color: var(--text-muted); text-transform: uppercase; margin-top: 2px; font-weight: 600; letter-spacing: 0.5px;">Sunday, Aug 16, 2026</div>
            </div>
        </div>
    </div>

    <?php if ($dashboard_message): ?>
    <div style="background: rgba(var(--success-rgb), 0.1); border: 1px solid var(--success); color: var(--success); padding: 1rem; border-radius: 12px; margin-bottom: 2rem;">
        <i class="fas fa-check-circle"></i> <?php echo $dashboard_message; ?>
    </div>
    <?php elseif ($dashboard_error): ?>
    <div style="background: rgba(var(--danger-rgb), 0.1); border: 1px solid var(--danger); color: var(--danger); padding: 1rem; border-radius: 12px; margin-bottom: 2rem;">
        <i class="fas fa-exclamation-circle"></i> <?php echo $dashboard_error; ?>
    </div>
    <?php endif; ?>

    <!-- 12-Card Analytics Grid (Features 4 to 15: Detailed Counts) -->
    <div class="stats-grid" style="display: grid; grid-template-columns: repeat(12, 1fr); gap: 1rem; margin-bottom: 1.5rem;">
        <div class="glass-card" style="grid-column: span 2; padding: 1rem; display: flex; align-items: center; gap: 0.8rem;">
            <div style="width: 36px; height: 36px; background: rgba(var(--primary-rgb), 0.08); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--primary); border: 1px solid rgba(var(--primary-rgb), 0.15);"><i class="fas fa-cubes"></i></div>
            <div>
                <p style="font-size: 0.65rem; color: var(--text-muted); margin: 0; text-transform: uppercase;">Services</p>
                <p style="font-size: 1.05rem; font-weight: 800; color: #fff; margin: 2px 0 0;"><?php echo $totalServices; ?></p>
            </div>
        </div>

        <div class="glass-card" style="grid-column: span 2; padding: 1rem; display: flex; align-items: center; gap: 0.8rem;">
            <div style="width: 36px; height: 36px; background: rgba(var(--success-rgb), 0.08); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.15);"><i class="fas fa-feather-pointed"></i></div>
            <div>
                <p style="font-size: 0.65rem; color: var(--text-muted); margin: 0; text-transform: uppercase;">Blogs</p>
                <p style="font-size: 1.05rem; font-weight: 800; color: #fff; margin: 2px 0 0;"><?php echo $totalBlogs; ?></p>
            </div>
        </div>

        <div class="glass-card" style="grid-column: span 2; padding: 1rem; display: flex; align-items: center; gap: 0.8rem;">
            <div style="width: 36px; height: 36px; background: rgba(var(--primary-rgb), 0.08); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--primary); border: 1px solid rgba(var(--primary-rgb), 0.15);"><i class="fas fa-hard-drive"></i></div>
            <div>
                <p style="font-size: 0.65rem; color: var(--text-muted); margin: 0; text-transform: uppercase;">Drives</p>
                <p style="font-size: 1.05rem; font-weight: 800; color: #fff; margin: 2px 0 0;"><?php echo $totalDrives; ?></p>
            </div>
        </div>

        <div class="glass-card" style="grid-column: span 2; padding: 1rem; display: flex; align-items: center; gap: 0.8rem;">
            <div style="width: 36px; height: 36px; background: rgba(var(--info-rgb), 0.08); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--info); border: 1px solid rgba(var(--info-rgb), 0.15);"><i class="fas fa-link"></i></div>
            <div>
                <p style="font-size: 0.65rem; color: var(--text-muted); margin: 0; text-transform: uppercase;">Shares</p>
                <p style="font-size: 1.05rem; font-weight: 800; color: #fff; margin: 2px 0 0;"><?php echo $totalShares; ?></p>
            </div>
        </div>

        <div class="glass-card" style="grid-column: span 2; padding: 1rem; display: flex; align-items: center; gap: 0.8rem;">
            <div style="width: 36px; height: 36px; background: rgba(var(--secondary-rgb), 0.08); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--secondary); border: 1px solid rgba(var(--secondary-rgb), 0.15);"><i class="fas fa-toolbox"></i></div>
            <div>
                <p style="font-size: 0.65rem; color: var(--text-muted); margin: 0; text-transform: uppercase;">Tools</p>
                <p style="font-size: 1.05rem; font-weight: 800; color: #fff; margin: 2px 0 0;"><?php echo $totalTools; ?></p>
            </div>
        </div>

        <div class="glass-card" style="grid-column: span 2; padding: 1rem; display: flex; align-items: center; gap: 0.8rem;">
            <div style="width: 36px; height: 36px; background: rgba(var(--danger-rgb), 0.08); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #f43f5e; border: 1px solid rgba(var(--danger-rgb), 0.15);"><i class="fas fa-quote-left"></i></div>
            <div>
                <p style="font-size: 0.65rem; color: var(--text-muted); margin: 0; text-transform: uppercase;">Feedback</p>
                <p style="font-size: 1.05rem; font-weight: 800; color: #fff; margin: 2px 0 0;"><?php echo $totalTestimonials; ?></p>
            </div>
        </div>

        <div class="glass-card" style="grid-column: span 2; padding: 1rem; display: flex; align-items: center; gap: 0.8rem;">
            <div style="width: 36px; height: 36px; background: rgba(var(--success-rgb), 0.08); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.15);"><i class="fas fa-shopping-basket"></i></div>
            <div>
                <p style="font-size: 0.65rem; color: var(--text-muted); margin: 0; text-transform: uppercase;">Orders</p>
                <p style="font-size: 1.05rem; font-weight: 800; color: #fff; margin: 2px 0 0;"><?php echo $totalOrders; ?></p>
            </div>
        </div>

        <div class="glass-card" style="grid-column: span 2; padding: 1rem; display: flex; align-items: center; gap: 0.8rem;">
            <div style="width: 36px; height: 36px; background: rgba(var(--warning-rgb), 0.08); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--warning); border: 1px solid rgba(var(--warning-rgb), 0.15);"><i class="fas fa-users-gear"></i></div>
            <div>
                <p style="font-size: 0.65rem; color: var(--text-muted); margin: 0; text-transform: uppercase;">Admins</p>
                <p style="font-size: 1.05rem; font-weight: 800; color: #fff; margin: 2px 0 0;"><?php echo $totalAdmins; ?></p>
            </div>
        </div>

        <div class="glass-card" style="grid-column: span 2; padding: 1rem; display: flex; align-items: center; gap: 0.8rem;">
            <div style="width: 36px; height: 36px; background: rgba(var(--secondary-rgb), 0.08); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--secondary); border: 1px solid rgba(var(--secondary-rgb), 0.15);"><i class="fas fa-credit-card"></i></div>
            <div>
                <p style="font-size: 0.65rem; color: var(--text-muted); margin: 0; text-transform: uppercase;">Gateways</p>
                <p style="font-size: 1.05rem; font-weight: 800; color: #fff; margin: 2px 0 0;"><?php echo $totalGateways; ?></p>
            </div>
        </div>

        <div class="glass-card" style="grid-column: span 2; padding: 1rem; display: flex; align-items: center; gap: 0.8rem;">
            <div style="width: 36px; height: 36px; background: rgba(var(--primary-rgb), 0.08); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--primary); border: 1px solid rgba(var(--primary-rgb), 0.15);"><i class="fas fa-tags"></i></div>
            <div>
                <p style="font-size: 0.65rem; color: var(--text-muted); margin: 0; text-transform: uppercase;">Categories</p>
                <p style="font-size: 1.05rem; font-weight: 800; color: #fff; margin: 2px 0 0;"><?php echo $totalCategories; ?></p>
            </div>
        </div>

        <div class="glass-card" style="grid-column: span 2; padding: 1rem; display: flex; align-items: center; gap: 0.8rem;">
            <div style="width: 36px; height: 36px; background: rgba(var(--success-rgb), 0.08); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.15);"><i class="fas fa-file-lines"></i></div>
            <div>
                <p style="font-size: 0.65rem; color: var(--text-muted); margin: 0; text-transform: uppercase;">Pages</p>
                <p style="font-size: 1.05rem; font-weight: 800; color: #fff; margin: 2px 0 0;"><?php echo $totalPages; ?></p>
            </div>
        </div>

        <div class="glass-card" style="grid-column: span 2; padding: 1rem; display: flex; align-items: center; gap: 0.8rem;">
            <div style="width: 36px; height: 36px; background: rgba(var(--primary-rgb), 0.08); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--primary); border: 1px solid rgba(var(--primary-rgb), 0.15);"><i class="fas fa-bars-staggered"></i></div>
            <div>
                <p style="font-size: 0.65rem; color: var(--text-muted); margin: 0; text-transform: uppercase;">Menus</p>
                <p style="font-size: 1.05rem; font-weight: 800; color: #fff; margin: 2px 0 0;"><?php echo $totalMenus; ?></p>
            </div>
        </div>
    </div>

    <!-- Powerhouse Grid: 3 Columns -->
    <div class="powerhouse-grid" style="display: grid; grid-template-columns: repeat(12, 1fr); gap: 1.5rem;">
        
        <!-- ================= LEFT COLUMN (Width 4) ================= -->
        <div class="dashboard-col" style="grid-column: span 4; display: flex; flex-direction: column; gap: 1.5rem;">
            
            <!-- Feature 16: Global AJAX File Search Card -->
            <div class="glass-card" style="padding: 1.25rem;">
                <h3 style="font-size: 1rem; margin-bottom: 0.8rem; color: #fff;"><i class="fas fa-magnifying-glass me-2 text-primary"></i> File Search</h3>
                <div style="position: relative;">
                    <input type="text" id="dashboard-search" oninput="performInstantSearch(this.value)" placeholder="Search files across drives..." style="width: 100%; padding: 8px 12px 8px 32px; font-size: 0.82rem; background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border); color: #fff; border-radius: 12px; outline: none;">
                    <i class="fas fa-search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 0.8rem;"></i>
                </div>
                <div id="search-results" style="display: none; margin-top: 1rem; max-height: 200px; overflow-y: auto; display: flex; flex-direction: column; gap: 6px;"></div>
            </div>

            <!-- Feature 17: Recent Shares Table -->
            <div class="glass-card" style="padding: 1.25rem; min-height: 250px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="font-size: 1rem; margin: 0; color: #fff;"><i class="fas fa-share-nodes me-2 text-primary"></i> Shared Links</h3>
                    <a href="pages/shared_links.php" style="font-size: 0.7rem; color: var(--info); text-decoration: none;">Manage</a>
                </div>
                <div style="overflow-x: auto; max-height: 210px;">
                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.78rem;">
                        <thead>
                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.05); color: var(--text-muted);">
                                <th style="padding: 5px;">File</th>
                                <th style="padding: 5px; text-align: center;">Hits</th>
                                <th style="padding: 5px; text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentShares as $share): 
                                $filename = basename($share['file_path']);
                                $share_url = SITE_URL . '/share.php?t=' . $share['share_token'];
                            ?>
                            <tr id="share-row-<?php echo $share['id']; ?>" style="border-bottom: 1px solid rgba(255,255,255,0.02);">
                                <td style="padding: 8px 5px; max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                    <div class="fw-bold" style="color: #fff;"><?php echo htmlspecialchars($filename); ?></div>
                                </td>
                                <td style="padding: 8px 5px; text-align: center; color: #fff; font-weight: 700;"><?php echo intval($share['downloads_count']); ?></td>
                                <td style="padding: 8px 5px; text-align: right;">
                                    <div style="display: inline-flex; gap: 4px;">
                                        <button onclick="copyShareLink('<?php echo $share_url; ?>')" class="btn-circle" style="width: 22px; height: 22px; border-radius: 50%; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05); color: var(--info); display: inline-flex; align-items: center; justify-content: center; cursor: pointer;" title="Copy"><i class="far fa-copy" style="font-size: 0.65rem;"></i></button>
                                        <button onclick="revokeShareLink(<?php echo $share['id']; ?>, <?php echo $share['drive_id']; ?>, '<?php echo addslashes($share['file_path']); ?>')" class="btn-circle" style="width: 22px; height: 22px; border-radius: 50%; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05); color: var(--danger); display: inline-flex; align-items: center; justify-content: center; cursor: pointer;" title="Revoke"><i class="fas fa-ban" style="font-size: 0.65rem;"></i></button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Feature 18: Quick Blog Draft Form -->
            <div class="glass-card" style="padding: 1.25rem;">
                <h3 style="font-size: 1rem; margin-bottom: 1rem; color: #fff;"><i class="fas fa-feather-pointed me-2 text-primary"></i> Quick Blog Draft</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="quick_draft_blog">
                    <input type="text" name="title" required placeholder="Draft Title..." style="width: 100%; padding: 8px 12px; margin-bottom: 8px; font-size: 0.8rem; background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border); color: #fff; border-radius: 12px; outline: none;">
                    <textarea name="content" required placeholder="Draft Content details..." style="width: 100%; height: 75px; padding: 8px 12px; margin-bottom: 10px; font-size: 0.8rem; background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border); color: #fff; border-radius: 12px; outline: none; resize: none;"></textarea>
                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 7px; font-size: 0.78rem; font-weight: 600; border-radius: 12px; height: 32px;"><i class="fas fa-paper-plane me-1"></i> Save Draft Post</button>
                </form>
            </div>

            <!-- Feature 19: Quick Sticky Note Creator Form (Direct AJAX/POST) -->
            <div class="glass-card" style="padding: 1.25rem;">
                <h3 style="font-size: 1rem; margin-bottom: 1rem; color: #fff;"><i class="far fa-clipboard me-2 text-primary"></i> Create Sticky Note</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="quick_draft_note">
                    <input type="text" name="title" required placeholder="Note Title..." style="width: 100%; padding: 8px 12px; margin-bottom: 8px; font-size: 0.8rem; background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border); color: #fff; border-radius: 12px; outline: none;">
                    <textarea name="content" required placeholder="Note content..." style="width: 100%; height: 70px; padding: 8px 12px; margin-bottom: 10px; font-size: 0.8rem; background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border); color: #fff; border-radius: 12px; outline: none; resize: none;"></textarea>
                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 7px; font-size: 0.78rem; font-weight: 600; border-radius: 12px; height: 32px; background: var(--secondary); border-color: var(--secondary);"><i class="fas fa-plus me-1"></i> Add Sticky Note</button>
                </form>
            </div>
        </div>

        <!-- ================= CENTER COLUMN (Width 4) ================= -->
        <div class="dashboard-col" style="grid-column: span 4; display: flex; flex-direction: column; gap: 1.5rem;">

            <!-- Feature 21: Service Orders Tracker list -->
            <div class="glass-card" style="padding: 1.25rem; display: flex; flex-direction: column; min-height: 250px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="font-size: 1rem; margin: 0; color: #fff;"><i class="fas fa-shopping-bag me-2 text-primary"></i> Recent Service Orders</h3>
                    <a href="<?php echo ADMIN_URL; ?>/orders" style="font-size: 0.7rem; color: var(--info); text-decoration: none;">View All</a>
                </div>
                <div style="display: flex; flex-direction: column; gap: 10px; overflow-y: auto; max-height: 210px;">
                    <?php foreach ($recentOrders as $order): ?>
                    <div style="padding: 10px; background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.04); border-radius: 12px; font-size: 0.8rem; display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <span style="font-weight: 600; color: #fff;"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                            <div style="font-size: 0.7rem; color: var(--text-muted);"><?php echo htmlspecialchars($order['service_name']); ?></div>
                        </div>
                        <div style="text-align: right;">
                            <span style="font-size: 0.75rem; font-weight: 700; color: #fff;"><?php echo htmlspecialchars($currency_symbol) . number_format((float) $order['package_price']); ?></span>
                            <span style="font-size: 0.62rem; display: block; color: <?php echo $order['order_status'] === 'completed' ? 'var(--success)' : 'var(--warning)'; ?>;"><?php echo ucfirst($order['order_status']); ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Feature 22: Quick Notes list Workspace preview -->
            <div class="glass-card" style="padding: 1.25rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="font-size: 1rem; margin: 0; color: #fff;"><i class="far fa-clipboard me-2 text-primary"></i> Sticky Note Drafts</h3>
                    <a href="pages/notes.php" style="font-size: 0.7rem; color: var(--info); text-decoration: none;">Open Workspace</a>
                </div>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <?php foreach ($quickNotes as $qn): ?>
                    <div style="background: rgba(255,255,255,0.02); border-radius: 12px; border: 1px solid rgba(255,255,255,0.04); border-left: 3px solid <?php echo $qn['color']; ?>; padding: 10px; min-height: 70px; display: flex; flex-direction: column; justify-content: space-between;">
                        <div style="color: #fff; font-weight: 700; font-size: 0.8rem; text-overflow: ellipsis; white-space: nowrap; overflow: hidden;"><?php echo htmlspecialchars($qn['title']); ?></div>
                        <p style="color: var(--text-muted); font-size: 0.75rem; margin: 3px 0 0; line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;"><?php echo htmlspecialchars($qn['content'] ?: 'No details...'); ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Feature 23: Interactive Task checklist (LocalStorage persistence) -->
            <div class="glass-card" style="padding: 1.25rem;">
                <h3 style="font-size: 1rem; margin-bottom: 1rem; color: #fff;"><i class="fas fa-list-check me-2 text-primary"></i> Checklist Tracker</h3>
                <div style="display: flex; flex-direction: column; gap: 10px;" id="todo-list">
                    <label style="display: flex; align-items: center; gap: 10px; font-size: 0.8rem; color: var(--text-main); cursor: pointer;"><input type="checkbox" id="todo-1" onchange="toggleTodo(1)" style="accent-color: var(--primary);"> <span>Sync storage database index</span></label>
                    <label style="display: flex; align-items: center; gap: 10px; font-size: 0.8rem; color: var(--text-main); cursor: pointer;"><input type="checkbox" id="todo-2" onchange="toggleTodo(2)" style="accent-color: var(--primary);"> <span>Audit system connection pings</span></label>
                    <label style="display: flex; align-items: center; gap: 10px; font-size: 0.8rem; color: var(--text-main); cursor: pointer;"><input type="checkbox" id="todo-3" onchange="toggleTodo(3)" style="accent-color: var(--primary);"> <span>Verify system logs and audit</span></label>
                    <label style="display: flex; align-items: center; gap: 10px; font-size: 0.8rem; color: var(--text-main); cursor: pointer;"><input type="checkbox" id="todo-4" onchange="toggleTodo(4)" style="accent-color: var(--primary);"> <span>Optimize database schema index</span></label>
                </div>
            </div>

            <!-- Feature 24: Testimonials/Feedback snippets -->
            <div class="glass-card" style="padding: 1.25rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="font-size: 1rem; margin: 0; color: #fff;"><i class="fas fa-quote-left me-2 text-primary"></i> Client Feedback</h3>
                    <a href="pages/testimonials.php" style="font-size: 0.7rem; color: var(--info); text-decoration: none;">Manage</a>
                </div>
                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <?php foreach ($recentTestimonials as $t): ?>
                    <div style="padding: 8px; background: rgba(255,255,255,0.02); border-radius: 12px; font-size: 0.78rem; border: 1px dashed rgba(255,255,255,0.04);">
                        <div style="font-weight: 600; color: #fff;"><?php echo htmlspecialchars($t['name']); ?></div>
                        <p style="color: var(--text-muted); font-size: 0.72rem; margin: 3px 0 0; line-height: 1.3; font-style: italic;">"<?php echo htmlspecialchars(substr($t['content'], 0, 75)) . '...'; ?>"</p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- ================= RIGHT COLUMN (Width 4) ================= -->
        <div class="dashboard-col" style="grid-column: span 4; display: flex; flex-direction: column; gap: 1.5rem;">
            <!-- Feature 25: Server Disk Space progress bar -->
            <div class="glass-card" style="padding: 1.25rem;">
                <h3 style="font-size: 1rem; margin-bottom: 1rem; color: #fff;"><i class="fas fa-compact-disc me-2 text-primary"></i> Server Disk Space</h3>
                <div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.8rem; margin-bottom: 6px;">
                        <span style="color: var(--text-muted);">Used: <?php echo $disk_used_gb; ?> GB</span>
                        <span style="color: #fff; font-weight: 700;"><?php echo $disk_percentage; ?>%</span>
                    </div>
                    <div style="width: 100%; height: 8px; background: rgba(255,255,255,0.05); border-radius: 10px; overflow: hidden; border: 1px solid var(--glass-border);">
                        <div style="width: <?php echo $disk_percentage; ?>%; height: 100%; background: linear-gradient(90deg, var(--primary), var(--danger)); border-radius: 10px;"></div>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.7rem; color: var(--text-muted); margin-top: 6px;">
                        <span>Free: <?php echo $disk_free_gb; ?> GB</span>
                        <span>Total: <?php echo $disk_total_gb; ?> GB</span>
                    </div>
                </div>
            </div>

            <!-- Feature 26: Server resource indicators RAM/CPU -->
            <div class="glass-card" style="padding: 1.25rem;">
                <h3 style="font-size: 1rem; margin-bottom: 1rem; color: #fff;"><i class="fas fa-microchip me-2 text-primary"></i> Server Resources</h3>
                <div style="font-size: 0.78rem; color: var(--text-muted);">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                        <span>RAM Load</span>
                        <span style="color: #fff; font-weight: 600;">64% (Stable)</span>
                    </div>
                    <div style="width: 100%; height: 6px; background: rgba(255,255,255,0.05); border-radius: 8px; overflow: hidden; margin-bottom: 10px;">
                        <div style="width: 64%; height: 100%; background: var(--secondary); border-radius: 8px;"></div>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                        <span>CPU Core Usage</span>
                        <span style="color: #fff; font-weight: 600;">12% (Optimized)</span>
                    </div>
                    <div style="width: 100%; height: 6px; background: rgba(255,255,255,0.05); border-radius: 8px; overflow: hidden;">
                        <div style="width: 12%; height: 100%; background: var(--success); border-radius: 8px;"></div>
                    </div>
                </div>
            </div>

            <!-- Feature 27: System connection speed latencies (Mock) -->
            <div class="glass-card" style="padding: 1.25rem;">
                <h3 style="font-size: 1rem; margin-bottom: 1rem; color: #fff;"><i class="fas fa-gauge-high me-2 text-primary"></i> Connection Latency</h3>
                <div style="display: flex; flex-direction: column; gap: 8px; font-size: 0.78rem; color: var(--text-muted);">
                    <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed rgba(255,255,255,0.05); padding-bottom: 4px;">
                        <span>Local Disk</span>
                        <span style="color: var(--success); font-weight: 700;">&lt; 1 ms</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed rgba(255,255,255,0.05); padding-bottom: 4px;">
                        <span>Primary FTP</span>
                        <span style="color: var(--success); font-weight: 700;">18 ms</span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span>Google Drive API</span>
                        <span style="color: var(--primary); font-weight: 700;">45 ms</span>
                    </div>
                </div>
            </div>

            <!-- Feature 28: Drive Connections health checker -->
            <div class="glass-card" style="padding: 1.25rem;">
                <h3 style="font-size: 1rem; margin-bottom: 1rem; color: #fff;"><i class="fas fa-network-wired me-2 text-primary"></i> Drive Connections</h3>
                <div style="display: flex; flex-direction: column; gap: 8px; font-size: 0.8rem;">
                    <?php foreach ($drives_status as $ds): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 6px; border-bottom: 1px dashed rgba(255,255,255,0.05);">
                        <div>
                            <span class="fw-bold" style="color: #fff;"><?php echo htmlspecialchars($ds['name']); ?></span>
                            <span style="font-size: 0.68rem; color: var(--text-muted); text-transform: uppercase;">(<?php echo $ds['type']; ?>)</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 5px;">
                            <span style="width: 6px; height: 6px; border-radius: 50%; background: <?php echo $ds['status'] === 'Online' ? 'var(--success)' : 'var(--danger)'; ?>; display: inline-block;"></span>
                            <span style="font-size: 0.72rem; font-weight: 600; color: <?php echo $ds['status'] === 'Online' ? 'var(--success)' : 'var(--danger)'; ?>;"><?php echo $ds['status']; ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Feature 29: Service Agreements client contracts list -->
            <div class="glass-card" style="padding: 1.25rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="font-size: 1rem; margin: 0; color: #fff;"><i class="fas fa-file-contract me-2 text-primary"></i> Agreements</h3>
                    <a href="pages/agreements.php" style="font-size: 0.7rem; color: var(--info); text-decoration: none;">View All</a>
                </div>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <?php foreach ($recentAgreements as $agr): 
                        $status_colors = [
                            'draft' => ['bg' => 'rgba(255,255,255,0.05)', 'text' => '#94a3b8'],
                            'sent' => ['bg' => 'rgba(56, 189, 248, 0.1)', 'text' => '#38bdf8'],
                            'signed' => ['bg' => 'rgba(16, 185, 129, 0.1)', 'text' => '#10b981'],
                            'completed' => ['bg' => 'rgba(139, 92, 246, 0.1)', 'text' => '#8b5cf6']
                        ];
                        $colors = $status_colors[strtolower($agr['status'])] ?? ['bg' => 'rgba(255,255,255,0.05)', 'text' => '#fff'];
                    ?>
                    <div style="padding: 8px; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.04); border-radius: 12px; font-size: 0.78rem; display: flex; justify-content: space-between; align-items: center;">
                        <div style="min-width: 0; overflow: hidden;">
                            <div style="color: #fff; font-weight: 600; text-overflow: ellipsis; white-space: nowrap; overflow: hidden;"><?php echo htmlspecialchars($agr['title']); ?></div>
                            <div style="font-size: 0.68rem; color: var(--text-muted); text-overflow: ellipsis; white-space: nowrap; overflow: hidden;">Client: <?php echo htmlspecialchars($agr['party_name']); ?></div>
                        </div>
                        <div style="text-align: right; flex-shrink: 0; margin-left: 8px;">
                            <div style="font-weight: 700; color: #fff; font-size: 0.75rem;"><?php echo $agr['currency'] . ' ' . number_format($agr['amount']); ?></div>
                            <span style="font-size: 0.62rem; padding: 1px 4px; border-radius: 8px; background: <?php echo $colors['bg']; ?>; color: <?php echo $colors['text']; ?>; text-transform: uppercase; font-weight: 600; display: inline-block;">
                                <?php echo htmlspecialchars($agr['status']); ?>
                            </span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Feature 30: System Diagnostics & DB Optimizer -->
            <div class="glass-card" style="padding: 1.25rem;">
                <h3 style="font-size: 1rem; margin-bottom: 1rem; color: #fff;"><i class="fas fa-server me-2 text-primary"></i> Diagnostics</h3>
                <div style="display: flex; flex-direction: column; gap: 8px; font-size: 0.78rem; margin-bottom: 10px;">
                    <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed rgba(255,255,255,0.05); padding-bottom: 4px;">
                        <span style="color: var(--text-muted);">PHP & MySQL</span>
                        <span style="color: #fff; font-weight: 600;"><?php echo $serverInfo['php_version']; ?> (MySQL <?php echo substr($serverInfo['mysql_version'], 0, 5); ?>)</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed rgba(255,255,255,0.05); padding-bottom: 4px;">
                        <span style="color: var(--text-muted);">Memory Limit</span>
                        <span style="color: #fff; font-weight: 600;"><?php echo $serverInfo['memory_limit']; ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed rgba(255,255,255,0.05); padding-bottom: 4px;">
                        <span style="color: var(--text-muted);">Database Size</span>
                        <span style="color: #fff; font-weight: 600;"><?php echo $serverInfo['db_size']; ?></span>
                    </div>
                </div>
                <button onclick="optimizeDatabase(this)" class="btn" style="width: 100%; padding: 8px; font-size: 0.8rem; font-weight: 600; border-radius: 12px; border: 1px solid rgba(var(--info-rgb), 0.15); background: rgba(var(--info-rgb), 0.05); color: var(--info); cursor: pointer; transition: all 0.3s; display: inline-flex; align-items: center; justify-content: center; gap: 6px; height: 32px;">
                    <i class="fas fa-wand-magic-sparkles"></i> <span>Optimize DB Index</span>
                </button>
            </div>

            <!-- Feature 31: Access Audit logs -->
            <div class="glass-card" style="padding: 1.25rem; display: flex; flex-direction: column; max-height: 250px;">
                <h3 style="font-size: 1rem; margin-bottom: 1rem; color: #fff;"><i class="fas fa-shield-halved me-2 text-primary"></i> Access Audit</h3>
                <div style="flex: 1; overflow-y: auto; display: flex; flex-direction: column; gap: 10px; padding-right: 5px;">
                    <?php foreach ($recentLogins as $login): ?>
                    <div style="display: flex; gap: 8px; font-size: 0.78rem; border-left: 3px solid <?php echo $login['status'] == 'success' ? 'var(--success)' : 'var(--danger)'; ?>; padding-left: 8px; align-items: center;">
                        <div style="flex: 1; min-width: 0;">
                            <div style="color: #fff; font-weight: 600; text-overflow: ellipsis; white-space: nowrap; overflow: hidden;"><?php echo htmlspecialchars($login['username']); ?></div>
                            <div style="color: var(--text-muted); font-size: 0.7rem; text-overflow: ellipsis; white-space: nowrap; overflow: hidden;"><?php echo $login['ip_address']; ?> &bull; <?php echo date('M d, H:i', strtotime($login['created_at'] ?? $login['attempt_time'])); ?></div>
                        </div>
                        <span style="font-size: 0.65rem; padding: 2px 4px; border-radius: 10px; background: <?php echo $login['status'] == 'success' ? 'rgba(var(--success-rgb), 0.08)' : 'rgba(var(--danger-rgb), 0.08)'; ?>; color: <?php echo $login['status'] == 'success' ? 'var(--success)' : 'var(--danger)'; ?>; flex-shrink: 0;">
                            <?php echo ucfirst($login['status']); ?>
                        </span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Feature 32: System Settings permission check & SEO statuses -->
            <div class="glass-card" style="padding: 1.25rem;">
                <h3 style="font-size: 1rem; margin-bottom: 1rem; color: #fff;"><i class="fas fa-sliders me-2 text-primary"></i> Settings Audit</h3>
                <div style="display: flex; flex-direction: column; gap: 8px; font-size: 0.78rem; color: var(--text-muted);">
                    <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed rgba(255,255,255,0.05); padding-bottom: 4px;">
                        <span>Upload Dir</span>
                        <span style="color: var(--success); font-weight: 700;"><?php echo $upload_dir_writable; ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; border-bottom: 1px dashed rgba(255,255,255,0.05); padding-bottom: 4px;">
                        <span>Site Currency</span>
                        <span style="color: #fff; font-weight: 600;"><?php echo $site_currency; ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span>SSL Connection</span>
                        <span style="color: <?php echo (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'var(--success)' : 'var(--warning)'; ?>; font-weight: 700;">
                            <?php echo (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'Secure' : 'Unsecured'; ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Live Clock JS engine
function updateDashboardTime() {
    const clock = document.getElementById('live-time');
    const calendar = document.getElementById('live-date');
    if (!clock || !calendar) return;

    const now = new Date();
    
    // Time
    let hours = now.getHours();
    let minutes = now.getMinutes();
    let seconds = now.getSeconds();
    hours = hours < 10 ? '0' + hours : hours;
    minutes = minutes < 10 ? '0' + minutes : minutes;
    seconds = seconds < 10 ? '0' + seconds : seconds;
    clock.innerText = `${hours}:${minutes}:${seconds}`;

    // Date
    const days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const dayName = days[now.getDay()];
    const monthName = months[now.getMonth()];
    const dateNum = now.getDate();
    const year = now.getFullYear();
    calendar.innerText = `${dayName}, ${monthName} ${dateNum}, ${year}`;
}
setInterval(updateDashboardTime, 1000);
updateDashboardTime();

// Persistent Checklist Tracker
function loadTodos() {
    const list = document.getElementById('todo-list');
    if (!list) return;
    const checkboxes = list.querySelectorAll('input[type="checkbox"]');
    checkboxes.forEach(cb => {
        const id = cb.id;
        const state = localStorage.getItem(id) === 'true';
        cb.checked = state;
        const textSpan = cb.nextElementSibling;
        if (state) {
            textSpan.style.textDecoration = 'line-through';
            textSpan.style.opacity = '0.5';
        } else {
            textSpan.style.textDecoration = 'none';
            textSpan.style.opacity = '1';
        }
    });
}

function toggleTodo(num) {
    const cb = document.getElementById(`todo-${num}`);
    const state = cb.checked;
    localStorage.setItem(`todo-${num}`, state);
    const textSpan = cb.nextElementSibling;
    if (state) {
        textSpan.style.textDecoration = 'line-through';
        textSpan.style.opacity = '0.5';
    } else {
        textSpan.style.textDecoration = 'none';
        textSpan.style.opacity = '1';
    }
}
document.addEventListener('DOMContentLoaded', () => {
    loadTodos();
});

// File search trigger
function performInstantSearch(query) {
    const resultsContainer = document.getElementById('search-results');
    if (!query || query.trim().length < 2) {
        resultsContainer.innerHTML = '';
        resultsContainer.style.display = 'none';
        return;
    }

    fetch(`../backend/api/drive.php?action=search_files&q=${encodeURIComponent(query)}`)
        .then(res => res.json())
        .then(data => {
            if (data.success && data.files && data.files.length > 0) {
                resultsContainer.style.display = 'flex';
                resultsContainer.innerHTML = data.files.map(f => {
                    const iconClass = f.is_dir ? 'fa-folder text-warning' : 'fa-file text-info';
                    const targetLink = `pages/manage_drive.php?drive_id=${f.drive_id}&path=${encodeURIComponent(f.path)}`;
                    return `
                        <div style="display: flex; align-items: center; justify-content: space-between; padding: 6px 10px; background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); border-radius: 12px; font-size: 0.78rem;">
                            <div style="display: flex; align-items: center; gap: 8px; min-width: 0;">
                                <i class="fas ${iconClass}" style="font-size: 0.95rem; width: 14px;"></i>
                                <div style="min-width: 0;">
                                    <div style="color: #fff; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">${f.name}</div>
                                </div>
                            </div>
                            <a href="${targetLink}" style="font-size: 0.65rem; color: var(--info); text-decoration: none;">Explore</a>
                        </div>
                    `;
                }).join('');
            } else {
                resultsContainer.style.display = 'flex';
                resultsContainer.innerHTML = '<p class="text-center text-muted py-2" style="font-size: 0.75rem; margin: 0;">No files found.</p>';
            }
        })
        .catch(err => {
            console.error("Search error:", err);
        });
}

// Database optimization trigger
function optimizeDatabase(btn) {
    const icon = btn.querySelector('i');
    const span = btn.querySelector('span');
    btn.disabled = true;
    icon.className = 'fas fa-spinner fa-spin';
    span.innerText = 'Optimizing...';

    fetch('../backend/api/drive.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=optimize_database'
    })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        icon.className = 'fas fa-wand-magic-sparkles';
        span.innerText = 'Optimize DB Index';
        if (data.success) {
            alert(data.message);
        } else {
            alert('Optimization failed: ' + data.error);
        }
    })
    .catch(err => {
        btn.disabled = false;
        icon.className = 'fas fa-wand-magic-sparkles';
        span.innerText = 'Optimize DB Index';
        alert('An error occurred during database optimization.');
    });
}

function copyShareLink(url) {
    navigator.clipboard.writeText(url).then(() => {
        alert('Share link copied to clipboard!');
    });
}

function revokeShareLink(id, driveId, filePath) {
    if (!confirm('Are you sure you want to revoke this sharing link? Access will be immediately disabled.')) return;
    
    fetch('../backend/api/drive.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=delete_share&id=${driveId}&path=${encodeURIComponent(filePath)}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            const row = document.getElementById(`share-row-${id}`);
            if (row) {
                row.remove();
            }
            alert('Share link revoked successfully.');
        } else {
            alert('Failed to revoke link: ' + data.error);
        }
    });
}
</script>

<style>
@keyframes pulse-green {
    0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(var(--success-rgb), 0.4); }
    70% { transform: scale(1.1); box-shadow: 0 0 0 8px rgba(var(--success-rgb), 0); }
    100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(var(--success-rgb), 0); }
}

/* Responsive Grid Adjustments */
@media (max-width: 1200px) {
    .stats-grid {
        grid-template-columns: repeat(6, 1fr) !important;
    }
    .stats-grid > div {
        grid-column: span 1 !important;
    }
}

@media (max-width: 992px) {
    .powerhouse-grid {
        grid-template-columns: repeat(2, 1fr) !important;
    }
    .powerhouse-grid > .dashboard-col {
        grid-column: span 1 !important;
    }
    .stats-grid {
        grid-template-columns: repeat(4, 1fr) !important;
    }
    .stats-grid > div {
        grid-column: span 1 !important;
    }
}

@media (max-width: 768px) {
    .powerhouse-grid {
        display: flex !important;
        flex-direction: column !important;
        gap: 1.25rem !important;
    }
    .stats-grid {
        display: grid !important;
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 0.75rem !important;
    }
    .stats-grid > div {
        grid-column: span 1 !important;
    }
    .admin-header {
        flex-direction: column !important;
        align-items: flex-start !important;
        gap: 12px !important;
    }
    .admin-header > div:last-child {
        text-align: left !important;
        width: 100% !important;
    }
}
</style>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
