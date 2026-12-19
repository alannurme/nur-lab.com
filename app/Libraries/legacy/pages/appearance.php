<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

$db = new Database();
$conn = $db->getConnection();

$message = '';
$error = '';

// Self-healing schema
try {
    $conn->exec("CREATE TABLE IF NOT EXISTS menus (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        location VARCHAR(100) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $conn->exec("CREATE TABLE IF NOT EXISTS menu_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        menu_id INT NOT NULL,
        parent_id INT DEFAULT 0,
        title VARCHAR(255) NOT NULL,
        url VARCHAR(255) NOT NULL,
        type VARCHAR(50) DEFAULT 'custom',
        order_index INT DEFAULT 0,
        is_new_tab TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $menuColumns = [
        'location' => "VARCHAR(100) DEFAULT NULL",
        'status'   => "VARCHAR(20) DEFAULT 'active'",
    ];
    foreach ($menuColumns as $column => $definition) {
        $check = $conn->query("SHOW COLUMNS FROM menus LIKE '$column'");
        if (!$check->fetch()) {
            $conn->exec("ALTER TABLE menus ADD COLUMN $column $definition");
        }
    }

    $itemColumns = [
        'parent_id'     => "INT DEFAULT 0",
        'type'          => "VARCHAR(50) DEFAULT 'custom'",
        'order_index'   => "INT DEFAULT 0",
        'is_new_tab'    => "TINYINT(1) DEFAULT 0",
        'target'        => "VARCHAR(50) DEFAULT '_self'",
        'display_order' => "INT DEFAULT 0",
        'is_active'     => "TINYINT(1) DEFAULT 1",
        'status'        => "VARCHAR(20) DEFAULT 'active'",
    ];
    foreach ($itemColumns as $column => $definition) {
        $check = $conn->query("SHOW COLUMNS FROM menu_items LIKE '$column'");
        if (!$check->fetch()) {
            $conn->exec("ALTER TABLE menu_items ADD COLUMN $column $definition");
        }
    }
} catch (Exception $e) {}

// Resolve the single Main Menu (header navigation) — only this menu is managed on this page
$mainMenu = null;
try {
    $stmt = $conn->query("SELECT * FROM menus WHERE location = 'main_menu' ORDER BY id ASC LIMIT 1");
    $mainMenu = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$mainMenu) {
        $stmt = $conn->prepare("INSERT INTO menus (name, location, status) VALUES (?, ?, 'active')");
        $stmt->execute(['Main Menu', 'main_menu']);
        $mainMenu = ['id' => (int)$conn->lastInsertId(), 'name' => 'Main Menu', 'location' => 'main_menu'];
    }
} catch (Exception $e) {
    $mainMenu = ['id' => 0, 'name' => 'Main Menu', 'location' => 'main_menu'];
}
$menu_id = (int)($mainMenu['id'] ?? 0);

if (!function_exists('appearanceCollectDescendants')) {
    function appearanceCollectDescendants(PDO $conn, int $menuId, int $parentId): array {
        $ids = [];
        $stmt = $conn->prepare("SELECT id FROM menu_items WHERE menu_id = ? AND parent_id = ?");
        $stmt->execute([$menuId, $parentId]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $childId) {
            $childId = (int)$childId;
            $ids[] = $childId;
            $ids = array_merge($ids, appearanceCollectDescendants($conn, $menuId, $childId));
        }
        return $ids;
    }
}

// AJAX Actions (all scoped to the Main Menu)
if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];

    if ($action === 'add_item') {
        $title = trim((string)($_POST['title'] ?? ''));
        $url = trim((string)($_POST['url'] ?? ''));
        $type = (string)($_POST['type'] ?? 'custom');
        $is_new_tab = isset($_POST['is_new_tab']) ? (int)$_POST['is_new_tab'] : 0;
        $target = $is_new_tab ? '_blank' : '_self';

        if ($title === '' || $url === '') {
            echo json_encode(['status' => 'error', 'message' => 'Title and URL are required.']);
            exit;
        }
        try {
            $stmt = $conn->prepare("SELECT COALESCE(MAX(order_index), -1) + 1 FROM menu_items WHERE menu_id = ?");
            $stmt->execute([$menu_id]);
            $order = (int)$stmt->fetchColumn();

            $stmt = $conn->prepare("INSERT INTO menu_items (menu_id, parent_id, title, url, type, target, is_new_tab, order_index, display_order, is_active, status) VALUES (?, 0, ?, ?, ?, ?, ?, ?, ?, 1, 'active')");
            $stmt->execute([$menu_id, $title, $url, $type, $target, $is_new_tab, $order, $order]);
            echo json_encode(['status' => 'success', 'id' => $conn->lastInsertId()]);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
        exit;
    }

    if ($action === 'update_item') {
        $id = (int)($_POST['id'] ?? 0);
        $title = trim((string)($_POST['title'] ?? ''));
        $url = trim((string)($_POST['url'] ?? ''));
        $is_new_tab = (int)($_POST['is_new_tab'] ?? 0);
        $target = $is_new_tab ? '_blank' : '_self';

        if ($id <= 0 || $title === '' || $url === '') {
            echo json_encode(['status' => 'error', 'message' => 'Title and URL are required.']);
            exit;
        }
        try {
            $stmt = $conn->prepare("UPDATE menu_items SET title = ?, url = ?, is_new_tab = ?, target = ? WHERE id = ? AND menu_id = ?");
            $stmt->execute([$title, $url, $is_new_tab, $target, $id, $menu_id]);
            echo json_encode(['status' => 'success']);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error']);
        }
        exit;
    }

    if ($action === 'save_structure') {
        $structure = json_decode((string)($_POST['structure'] ?? '[]'), true);
        if (!is_array($structure)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid structure.']);
            exit;
        }

        // Flatten nestable tree into rows with parent_id
        $flat = [];
        $flatten = static function (array $nodes, int $parentId) use (&$flatten, &$flat): void {
            foreach ($nodes as $node) {
                $id = (int)($node['id'] ?? 0);
                if ($id <= 0) {
                    continue;
                }
                $flat[] = ['id' => $id, 'parent_id' => $parentId];
                if (!empty($node['children']) && is_array($node['children'])) {
                    $flatten($node['children'], $id);
                }
            }
        };
        $flatten($structure, 0);

        try {
            $conn->beginTransaction();
            $stmt = $conn->prepare("UPDATE menu_items SET parent_id = ?, order_index = ?, display_order = ? WHERE id = ? AND menu_id = ?");
            foreach ($flat as $index => $row) {
                $stmt->execute([(int)$row['parent_id'], (int)$index, (int)$index, (int)$row['id'], $menu_id]);
            }
            $conn->commit();
            echo json_encode(['status' => 'success']);
        } catch (Exception $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            echo json_encode(['status' => 'error']);
        }
        exit;
    }

    if ($action === 'delete_item') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['status' => 'error']);
            exit;
        }
        try {
            $ids = array_merge([$id], appearanceCollectDescendants($conn, $menu_id, $id));
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $conn->prepare("DELETE FROM menu_items WHERE menu_id = ? AND id IN ($placeholders)");
            $stmt->execute(array_merge([$menu_id], $ids));
            echo json_encode(['status' => 'success']);
        } catch (Exception $e) {
            echo json_encode(['status' => 'error']);
        }
        exit;
    }
}

// Handle Main Menu Reset to Defaults
if (isset($_POST['reset_defaults']) && $menu_id > 0) {
    try {
        $stmt = $conn->prepare("DELETE FROM menu_items WHERE menu_id = ?");
        $stmt->execute([$menu_id]);

        $defaults = [
            ['Home', 'index.php', 'custom'],
            ['Services', 'services.php', 'mega'],
            ['Tools', 'pages/tools.php', 'page'],
            ['SaaS Service', 'saas-service.php', 'page'],
            ['Blogs', 'pages/blogs.php', 'page'],
            ['About', 'pages/about.php', 'page'],
            ['Contact', 'pages/contact.php', 'page'],
        ];

        $stmtItem = $conn->prepare("INSERT INTO menu_items (menu_id, parent_id, title, url, type, target, is_new_tab, order_index, display_order, is_active, status) VALUES (?, 0, ?, ?, ?, '_self', 0, ?, ?, 1, 'active')");
        foreach ($defaults as $index => $item) {
            $stmtItem->execute([$menu_id, $item[0], $item[1], $item[2], $index, $index]);
        }
        $message = "Main menu reset to default links successfully.";
    } catch (Exception $e) {
        $error = "Failed to reset: " . $e->getMessage();
    }
}

// Fetch Main Menu items flat list
$menu_items = [];
if ($menu_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM menu_items WHERE menu_id = ? ORDER BY order_index ASC, id ASC");
    $stmt->execute([$menu_id]);
    $menu_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Build hierarchy tree
if (!function_exists('buildTree')) {
    function buildTree(array $elements, $parentId = 0) {
        $branch = array();
        foreach ($elements as $element) {
            if ($element['parent_id'] == $parentId) {
                $children = buildTree($elements, $element['id']);
                if ($children) {
                    $element['children'] = $children;
                }
                $branch[] = $element;
            }
        }
        return $branch;
    }
}
$tree = buildTree($menu_items);

// Dynamic tools & resources
$all_services = [];
$all_categories = [];
try {
    $all_services = $conn->query("SELECT id, title FROM services WHERE status = 'active' ORDER BY title ASC")->fetchAll(PDO::FETCH_ASSOC);
    $all_categories = $conn->query("SELECT id, name FROM service_categories WHERE status = 'active' ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$page_title = "Main Menu Manager";
$current_page = "appearance.php";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">

    <!-- Page Header -->
    <div class="header-flex" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; gap: 1.5rem; flex-wrap: wrap;">
        <div>
            <p style="font-size: 0.72rem; color: var(--primary); font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin: 0 0 4px 0;">Appearance</p>
            <h1 style="font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px;">Main Menu Manager</h1>
            <p style="color: var(--text-muted); margin: 4px 0 0 0; font-size: 0.85rem;">Manage the links and structure of the website's main menu (header navigation).</p>
        </div>
        <div style="display: flex; align-items: center; gap: 8px; background: rgba(var(--primary-rgb),0.08); border: 1px solid rgba(var(--primary-rgb),0.2); color: var(--primary); padding: 0.6rem 1rem; border-radius: 10px; font-size: 0.78rem; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase; white-space: nowrap;">
            <i class="fas fa-bars"></i> Main Menu (Header)
        </div>
    </div>

    <?php if ($message || $error): ?>
    <div style="margin-bottom: 1.5rem;">
        <?php if ($message): ?>
            <div style="background: rgba(var(--success-rgb),0.1); color: var(--success); padding: 0.85rem 1rem; border-radius: 10px; border: 1px solid rgba(var(--success-rgb),0.15); font-size: 0.9rem; display: flex; align-items: center; gap: 10px;"><i class="fas fa-check-circle"></i> <?php echo $message; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div style="background: rgba(var(--danger-rgb),0.1); color: var(--danger); padding: 0.85rem 1rem; border-radius: 10px; border: 1px solid rgba(var(--danger-rgb),0.15); font-size: 0.9rem; display: flex; align-items: center; gap: 10px;"><i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?></div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Active Workspace Layout -->
    <div class="corona-layout-grid">

        <!-- Left: Accordion deck source selector -->
        <div class="corona-layout-sidebar">
            <div class="corona-card" style="padding: 1.25rem;">
                <h3 style="font-size: 0.95rem; font-weight: 700; color: #fff; margin-bottom: 1.25rem; text-transform: uppercase; letter-spacing: 1px; display: flex; align-items: center; gap: 8px;">
                    <span style="display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: var(--primary);"></span> Inject Links
                </h3>

                <!-- Link Types tab controls -->
                <div style="display: flex; gap: 4px; background: var(--bg-darker); border: 1px solid var(--border-color); border-radius: 10px; padding: 4px; margin-bottom: 1.25rem;">
                    <button class="tab-btn active" onclick="switchToolboxTab('tab-custom', this)">Custom</button>
                    <button class="tab-btn" onclick="switchToolboxTab('tab-pages', this)">Pages</button>
                    <button class="tab-btn" onclick="switchToolboxTab('tab-services', this)">Services</button>
                    <button class="tab-btn" onclick="switchToolboxTab('tab-cats', this)">Categories</button>
                </div>

                <!-- Custom Link Form -->
                <div id="tab-custom" class="toolbox-tab-content">
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <div>
                            <label class="input-label">Destination URL</label>
                            <input type="text" id="custom-url" placeholder="https://example.com" class="corona-input">
                        </div>
                        <div>
                            <label class="input-label">Label Text</label>
                            <input type="text" id="custom-text" placeholder="e.g. My Website" class="corona-input">
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 8px; padding: 6px 0;">
                            <label class="checkbox-container">
                                <input type="checkbox" id="is-mega-menu">
                                <span class="checkmark"></span>
                                <span style="font-size: 0.85rem; color: var(--text-muted);">Make Mega Dropdown?</span>
                            </label>
                            <label class="checkbox-container">
                                <input type="checkbox" id="is-new-tab">
                                <span class="checkmark"></span>
                                <span style="font-size: 0.85rem; color: var(--text-muted);">Open Link in New Tab?</span>
                            </label>
                        </div>
                        <button class="btn btn-primary corona-btn-primary w-100" onclick="addCustomLink()" style="padding: 10px; border-radius: 10px; font-weight: 600; font-size: 0.85rem;">Add to Menu Structure</button>
                    </div>
                </div>

                <!-- Pages List -->
                <div id="tab-pages" class="toolbox-tab-content" style="display: none;">
                    <?php
                    $pages_dir = APPPATH . 'Views/pages';
                    $pages = [];
                    if (is_dir($pages_dir)) {
                        $files = scandir($pages_dir);
                        foreach ($files as $file) {
                            if (pathinfo($file, PATHINFO_EXTENSION) === 'php') {
                                $name = str_replace('.php', '', $file);
                                $pages[] = ['title' => ucfirst($name), 'url' => 'pages/' . $file];
                            }
                        }
                    }
                    array_unshift($pages, ['title' => 'Home', 'url' => 'index.php']);
                    ?>
                    <div style="max-height: 220px; overflow-y: auto; display: flex; flex-direction: column; gap: 6px; margin-bottom: 1.25rem; padding-right: 5px;" class="custom-scroll">
                        <?php foreach($pages as $p): ?>
                        <div class="selection-card">
                            <label style="color: #fff; font-size: 0.85rem; cursor: pointer; flex-grow: 1; margin: 0; padding: 8px 0; display: flex; align-items: center;" for="p-<?php echo strtolower($p['title']); ?>"><?php echo $p['title']; ?></label>
                            <input type="checkbox" class="page-checkbox corona-check-input" id="p-<?php echo strtolower($p['title']); ?>" data-title="<?php echo $p['title']; ?>" data-url="<?php echo $p['url']; ?>">
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div style="border-top: 1px solid var(--border-color); padding-top: 10px; display: flex; flex-direction: column; gap: 6px; margin-bottom: 15px;">
                        <label class="checkbox-container">
                            <input type="checkbox" id="mega-page">
                            <span class="checkmark"></span>
                            <span style="font-size: 0.8rem; color: var(--text-muted);">As Mega Dropdown?</span>
                        </label>
                        <label class="checkbox-container">
                            <input type="checkbox" id="tab-page">
                            <span class="checkmark"></span>
                            <span style="font-size: 0.8rem; color: var(--text-muted);">Open in New Tab?</span>
                        </label>
                    </div>
                    <button class="btn btn-primary corona-btn-primary w-100" onclick="addSelectedItems('page')" style="padding: 10px; border-radius: 10px; font-weight: 600; font-size: 0.85rem;">Add Selected Pages</button>
                </div>

                <!-- Services List -->
                <div id="tab-services" class="toolbox-tab-content" style="display: none;">
                    <div style="background: rgba(var(--primary-rgb), 0.05); border: 1px dashed rgba(var(--primary-rgb), 0.25); padding: 10px; border-radius: 10px; margin-bottom: 1.25rem; display: flex; flex-direction: column; gap: 8px;">
                        <div style="font-size: 0.78rem; color: var(--text-muted); line-height: 1.4;">Add a dynamically populated Services Mega dropdown.</div>
                        <button class="btn btn-primary corona-btn-primary btn-sm" onclick="addServicesMegaMenu()" style="white-space: nowrap; font-weight: 600; font-size: 0.75rem; padding: 6px 12px; align-self: flex-start; border-radius: 10px;">Add Mega Folder</button>
                    </div>
                    <div style="max-height: 200px; overflow-y: auto; display: flex; flex-direction: column; gap: 6px; margin-bottom: 1.25rem; padding-right: 5px;" class="custom-scroll">
                        <?php foreach($all_services as $s): ?>
                        <div class="selection-card">
                            <label style="color: #fff; font-size: 0.85rem; cursor: pointer; flex-grow: 1; margin: 0; padding: 8px 0; display: flex; align-items: center;" for="srv-<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['title']); ?></label>
                            <input type="checkbox" class="service-checkbox corona-check-input" id="srv-<?php echo $s['id']; ?>" data-title="<?php echo htmlspecialchars($s['title']); ?>" data-url="pages/service_detail.php?id=<?php echo $s['id']; ?>">
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div style="border-top: 1px solid var(--border-color); padding-top: 10px; display: flex; flex-direction: column; gap: 6px; margin-bottom: 15px;">
                        <label class="checkbox-container">
                            <input type="checkbox" id="mega-service">
                            <span class="checkmark"></span>
                            <span style="font-size: 0.8rem; color: var(--text-muted);">As Mega Dropdown?</span>
                        </label>
                        <label class="checkbox-container">
                            <input type="checkbox" id="tab-service">
                            <span class="checkmark"></span>
                            <span style="font-size: 0.8rem; color: var(--text-muted);">Open in New Tab?</span>
                        </label>
                    </div>
                    <button class="btn btn-primary corona-btn-primary w-100" onclick="addSelectedItems('service')" style="padding: 10px; border-radius: 10px; font-weight: 600; font-size: 0.85rem;">Add Selected Services</button>
                </div>

                <!-- Categories List -->
                <div id="tab-cats" class="toolbox-tab-content" style="display: none;">
                    <div style="max-height: 220px; overflow-y: auto; display: flex; flex-direction: column; gap: 6px; margin-bottom: 1.25rem; padding-right: 5px;" class="custom-scroll">
                        <?php foreach($all_categories as $c): ?>
                        <div class="selection-card">
                            <label style="color: #fff; font-size: 0.85rem; cursor: pointer; flex-grow: 1; margin: 0; padding: 8px 0; display: flex; align-items: center;" for="cat-<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></label>
                            <input type="checkbox" class="category-checkbox corona-check-input" id="cat-<?php echo $c['id']; ?>" data-title="<?php echo htmlspecialchars($c['name']); ?>" data-url="pages/services.php?category=<?php echo urlencode($c['name']); ?>">
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div style="border-top: 1px solid var(--border-color); padding-top: 10px; display: flex; flex-direction: column; gap: 6px; margin-bottom: 15px;">
                        <label class="checkbox-container">
                            <input type="checkbox" id="mega-category">
                            <span class="checkmark"></span>
                            <span style="font-size: 0.8rem; color: var(--text-muted);">As Mega Dropdown?</span>
                        </label>
                        <label class="checkbox-container">
                            <input type="checkbox" id="tab-category">
                            <span class="checkmark"></span>
                            <span style="font-size: 0.8rem; color: var(--text-muted);">Open in New Tab?</span>
                        </label>
                    </div>
                    <button class="btn btn-primary corona-btn-primary w-100" onclick="addSelectedItems('category')" style="padding: 10px; border-radius: 10px; font-weight: 600; font-size: 0.85rem;">Add Selected Categories</button>
                </div>

            </div>
        </div>

        <!-- Right: Structure workspace -->
        <div class="corona-layout-main">
            <div class="corona-card" style="min-height: 580px; display: flex; flex-direction: column;">

                <!-- Workspace Header controls -->
                <div style="padding: 1.25rem; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; background: var(--bg-card);">
                    <div>
                        <h4 style="font-size: 1rem; font-weight: 700; color: #fff; margin: 0; text-transform: uppercase; letter-spacing: 0.5px;">Main Menu Structure</h4>
                        <p style="color: var(--text-muted); font-size: 0.78rem; margin: 2px 0 0 0;">Drag blocks to reorder layout. Indent items to nest them up to 3 levels.</p>
                    </div>
                    <button class="btn btn-primary corona-btn-success" onclick="saveMenuStructure()" style="font-weight: 600; font-size: 0.85rem; padding: 10px 20px; border-radius: 10px; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-save"></i> Save Layout
                    </button>
                </div>

                <!-- Structured workspace blocks map -->
                <div style="padding: 1.5rem; flex-grow: 1; background: #111318;">
                    <div class="dd" id="nestable">
                        <?php if (empty($tree)): ?>
                            <div style="padding: 5rem 1rem; text-align: center;">
                                <div style="width: 70px; height: 70px; border-radius: 50%; background: rgba(255,255,255,0.02); display: flex; align-items: center; justify-content: center; margin: 0 auto 1.25rem; border: 1px dashed var(--border-color);">
                                    <i class="fas fa-folder-tree text-muted" style="opacity: 0.3; font-size: 1.8rem;"></i>
                                </div>
                                <h5 style="color: #fff; font-size: 0.95rem; margin-bottom: 6px; font-weight: 600;">Main Menu is Empty</h5>
                                <p style="color: var(--text-muted); font-size: 0.8rem; max-width: 320px; margin: 0 auto 1.5rem; line-height: 1.4;">Add links from the left toolbox panels or populate the default main menu links.</p>
                                <form method="POST" action="">
                                    <button type="submit" name="reset_defaults" class="btn btn-secondary corona-btn-secondary btn-sm" style="font-weight: 600; border-radius: 10px; font-size: 0.78rem; padding: 8px 16px;">
                                        <i class="fas fa-undo-alt me-1"></i> Populate Default Menu Links
                                    </button>
                                </form>
                            </div>
                        <?php else: ?>
                            <ol class="dd-list">
                                <?php
                                if (!function_exists('renderMenuItem')) {
                                    function renderMenuItem($item) {
                                        $badgeClass = 'bg-secondary';
                                        $iconClass = 'fa-link';
                                        if ($item['type'] === 'mega') {
                                            $badgeClass = 'bg-danger';
                                            $iconClass = 'fa-folder-open';
                                        } elseif ($item['type'] === 'custom') {
                                            $badgeClass = 'bg-primary';
                                            $iconClass = 'fa-external-link-alt';
                                        } elseif ($item['type'] === 'page') {
                                            $badgeClass = 'bg-success';
                                            $iconClass = 'fa-file-lines';
                                        } elseif ($item['type'] === 'service') {
                                            $badgeClass = 'bg-info';
                                            $iconClass = 'fa-server';
                                        } elseif ($item['type'] === 'category') {
                                            $badgeClass = 'bg-warning text-dark';
                                            $iconClass = 'fa-tag';
                                        }

                                        $itemId = (int)$item['id'];
                                        $itemTitle = (string)($item['title'] ?? '');
                                        $itemUrl = (string)($item['url'] ?? '');
                                        $itemNewTab = (int)($item['is_new_tab'] ?? 0);
                                        $jsTitle = htmlspecialchars(json_encode($itemTitle), ENT_QUOTES, 'UTF-8');
                                        $jsUrl = htmlspecialchars(json_encode($itemUrl), ENT_QUOTES, 'UTF-8');

                                        echo '<li class="dd-item" data-id="' . $itemId . '" style="position: relative; margin-bottom: 8px;">';
                                        echo '    <div class="dd-handle" style="padding-right: 110px !important; display: flex; align-items: center; gap: 12px; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px;">';
                                        echo '        <div style="width: 32px; height: 32px; border-radius: 10px; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05); display: flex; align-items: center; justify-content: center; color: var(--primary); flex-shrink: 0;"><i class="fas ' . $iconClass . '" style="font-size: 0.85rem;"></i></div>';
                                        echo '        <div style="flex-grow: 1; display: flex; flex-direction: column; gap: 2px; min-width: 0;">';
                                        echo '            <span class="dd-title text-white fw-bold" style="font-size: 0.88rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">' . htmlspecialchars($itemTitle) . '</span>';
                                        echo '            <span style="font-family: monospace; font-size: 0.7rem; color: var(--text-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">Link: ' . htmlspecialchars($itemUrl) . '</span>';
                                        echo '        </div>';
                                        if (!empty($item['is_new_tab'])) {
                                            echo '        <span class="badge bg-dark text-info border border-info ms-2" style="font-size: 0.58rem; text-transform: uppercase; padding: 3px 5px; flex-shrink: 0;"><i class="fas fa-external-link-alt"></i> Tab</span>';
                                        }
                                        echo '        <span class="badge ' . $badgeClass . '" style="font-size: 0.58rem; border-radius: 8px; text-transform: uppercase; padding: 4px 6px; flex-shrink: 0;">' . htmlspecialchars($item['type'] ?? '') . '</span>';
                                        echo '    </div>';
                                        echo '    <div class="dd-actions" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); display: flex; gap: 6px; z-index: 100;">';
                                        echo '        <button class="edit-btn-abs" onmousedown="event.stopPropagation();" onclick="event.stopPropagation(); editMenuItem(' . $itemId . ', ' . $jsTitle . ', ' . $jsUrl . ', ' . $itemNewTab . ')" title="Edit"><i class="fas fa-edit"></i></button>';
                                        echo '        <button class="delete-btn-abs" onmousedown="event.stopPropagation();" onclick="event.stopPropagation(); deleteMenuItem(' . $itemId . ')" title="Delete"><i class="fas fa-trash-can"></i></button>';
                                        echo '    </div>';
                                        if (isset($item['children'])) {
                                            echo '<ol class="dd-list">';
                                            foreach ($item['children'] as $child) {
                                                renderMenuItem($child);
                                            }
                                            echo '</ol>';
                                        }
                                        echo '</li>';
                                    }
                                }
                                foreach ($tree as $item) {
                                    renderMenuItem($item);
                                }
                                ?>
                            </ol>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>

    </div>
</div>

<!-- Modal: Edit Item Link -->
<div id="editItemModal" class="modal-overlay" style="display: none;">
    <div class="corona-card p-0" style="width: 100%; max-width: 480px; border: 1px solid var(--border-color); overflow: hidden; background: var(--bg-card);">
        <div style="padding: 1.25rem; border-bottom: 1px solid var(--border-color); background: var(--bg-darker); display: flex; justify-content: space-between; align-items: center;">
            <h5 class="mb-0 text-white" style="font-weight: 700; font-size: 1.05rem; display: flex; align-items: center; gap: 8px; margin: 0;"><i class="fas fa-edit text-primary"></i> Edit Menu Link Target</h5>
            <button type="button" style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 1.2rem;" onclick="closeModal('editItemModal')">&times;</button>
        </div>
        <div style="padding: 1.5rem;">
            <input type="hidden" id="edit-item-id">
            <div class="form-group mb-3">
                <label class="input-label">Link Label</label>
                <input type="text" id="edit-item-title" class="corona-input" placeholder="Label">
            </div>
            <div class="form-group mb-3">
                <label class="input-label">Destination URL</label>
                <input type="text" id="edit-item-url" class="corona-input" placeholder="URL">
            </div>
            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 1.25rem;">
                <input type="checkbox" id="edit-item-tab" class="corona-check-input" style="cursor: pointer;">
                <label for="edit-item-tab" style="margin: 0; color: #fff; font-size: 0.85rem; cursor: pointer; user-select: none;">Open in New Tab?</label>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid var(--border-color); padding-top: 1.25rem; margin-top: 1rem;">
                <button class="btn btn-secondary corona-btn-secondary px-4" onclick="closeModal('editItemModal')">Cancel</button>
                <button class="btn btn-primary corona-btn-primary px-4" onclick="submitEditItem()">Save Item Settings</button>
            </div>
        </div>
    </div>
</div>

<!-- Styling Tokens override -->
<style>
/* Corona Themed Cards */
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
}
.corona-input:focus, .corona-select:focus {
    border-color: var(--primary) !important;
    box-shadow: 0 0 0 2px rgba(var(--primary-rgb), 0.2);
    outline: none;
}

/* High Fidelity Buttons */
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
.corona-btn-success {
    background: var(--success) !important;
    border: 1px solid var(--success) !important;
    color: #fff !important;
    transition: all 0.25s;
}
.corona-btn-success:hover {
    background: #00b34d !important;
    border-color: #00b34d !important;
}
.corona-btn-danger {
    background: var(--danger) !important;
    border: 1px solid var(--danger) !important;
    color: #fff !important;
    transition: all 0.25s;
}
.corona-btn-danger:hover {
    background: #e02f37 !important;
    border-color: #e02f37 !important;
}
.corona-btn-secondary {
    background: var(--border-color) !important;
    border: 1px solid var(--border-color) !important;
    color: #ffffff !important;
    transition: all 0.25s;
}
.corona-btn-secondary:hover {
    background: #202226 !important;
    border-color: #202226 !important;
}

/* Modal overlay */
.modal-overlay {
    position: fixed; inset: 0;
    background: rgba(0,0,0,0.8);
    backdrop-filter: blur(5px);
    z-index: 1050;
    display: flex; align-items: center; justify-content: center;
    padding: 1rem;
}

/* Tab buttons */
.tab-btn {
    background: transparent;
    border: none;
    color: var(--text-muted);
    font-size: 0.78rem;
    font-weight: 600;
    padding: 8px 12px;
    border-radius: 8px;
    cursor: pointer;
    flex-grow: 1;
    transition: all 0.2s;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.tab-btn.active {
    background: var(--primary);
    color: #ffffff;
}

.input-label {
    display: block; font-size: 0.68rem; font-weight: 700; color: var(--text-muted);
    margin-bottom: 6px; text-transform: uppercase; letter-spacing: 1px;
}

.selection-card {
    display: flex; align-items: center; justify-content: space-between;
    background: var(--bg-darker);
    border: 1px solid var(--border-color);
    padding: 4px 10px;
    border-radius: 10px;
    transition: border-color 0.2s;
}
.selection-card:hover { border-color: rgba(var(--primary-rgb),0.3); }

/* Custom Checkbox Design */
.checkbox-container {
    display: flex;
    align-items: center;
    position: relative;
    padding-left: 26px;
    margin-bottom: 0;
    cursor: pointer;
    font-size: 0.85rem;
    user-select: none;
}
.checkbox-container input {
    position: absolute;
    opacity: 0;
    cursor: pointer;
    height: 0; width: 0;
}
.checkmark {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    left: 0;
    height: 16px;
    width: 16px;
    background-color: var(--bg-input);
    border: 1px solid var(--border-color);
    border-radius: 8px;
}
.checkbox-container:hover input ~ .checkmark {
    border-color: var(--primary);
}
.checkbox-container input:checked ~ .checkmark {
    background-color: var(--primary);
    border-color: var(--primary);
}
.checkmark:after {
    content: "";
    position: absolute;
    display: none;
}
.checkbox-container input:checked ~ .checkmark:after {
    display: block;
}
.checkbox-container .checkmark:after {
    left: 5px;
    top: 2px;
    width: 4px;
    height: 8px;
    border: solid white;
    border-width: 0 2px 2px 0;
    transform: rotate(45deg);
}

/* Nestable styling customization */
.dd-handle {
    background: var(--bg-card) !important;
    border: 1px solid var(--border-color) !important;
    border-radius: 10px;
    padding: 10px 14px !important;
    cursor: move;
    height: auto !important;
}
.dd-handle:hover {
    background: var(--bg-card-hover) !important;
    border-color: var(--primary) !important;
}

.delete-btn-abs, .edit-btn-abs {
    background: var(--bg-input);
    border: 1px solid var(--border-color);
    color: var(--text-muted);
    width: 28px; height: 28px;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer; transition: all 0.2s;
}
.delete-btn-abs { color: var(--danger); }
.edit-btn-abs { color: var(--primary); }
.delete-btn-abs:hover { background: var(--danger) !important; color: #fff !important; border-color: var(--danger) !important; }
.edit-btn-abs:hover { background: var(--primary) !important; color: #fff !important; border-color: var(--primary) !important; }

.dd-placeholder {
    background: rgba(var(--primary-rgb),0.05) !important;
    border: 1px dashed var(--primary) !important;
    border-radius: 10px;
    min-height: 48px;
    margin-bottom: 8px;
}

/* Custom Scrollbar for list selections */
.custom-scroll::-webkit-scrollbar {
    width: 5px;
}
.custom-scroll::-webkit-scrollbar-track {
    background: var(--bg-darker);
}
.custom-scroll::-webkit-scrollbar-thumb {
    background: var(--border-color);
    border-radius: 8px;
}
.custom-scroll::-webkit-scrollbar-thumb:hover {
    background: var(--primary);
}

/* Layout Grid and Responsive Breakpoints */
.corona-layout-grid {
    display: grid;
    grid-template-columns: repeat(12, 1fr);
    gap: 1.5rem;
    width: 100%;
}
.corona-layout-sidebar {
    grid-column: span 4;
}
.corona-layout-main {
    grid-column: span 8;
}

@media (max-width: 1200px) {
    .corona-layout-sidebar {
        grid-column: span 5;
    }
    .corona-layout-main {
        grid-column: span 7;
    }
}

@media (max-width: 991px) {
    .corona-layout-grid {
        grid-template-columns: 1fr;
        gap: 1.25rem;
    }
    .corona-layout-sidebar, .corona-layout-main {
        grid-column: span 12;
    }
    .dd-actions {
        right: 8px;
    }
    .dd-handle {
        padding-right: 100px !important;
    }
}

@media (max-width: 576px) {
    .header-flex {
        flex-direction: column;
        align-items: stretch !important;
    }
    .header-flex button {
        width: 100%;
        justify-content: center;
    }
    .corona-card {
        padding: 1rem;
    }
    .dd-handle {
        padding-right: 85px !important;
        gap: 8px;
    }
    .dd-actions {
        right: 6px;
        gap: 4px;
    }
    .edit-btn-abs, .delete-btn-abs {
        width: 26px;
        height: 26px;
    }
}
</style>

<!-- JS Logic Actions -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/nestable2@1.6.0/jquery.nestable.min.js"></script>

<script>
$(document).ready(function() {
    $('#nestable').nestable({ maxDepth: 3 });
});

function openModal(id) { document.getElementById(id).style.display = 'flex'; }
function closeModal(id) { document.getElementById(id).style.display = 'none'; }

function switchToolboxTab(tabId, btn) {
    $('.toolbox-tab-content').hide();
    $('#' + tabId).show();
    $('.tab-btn').removeClass('active');
    $(btn).addClass('active');
}

async function deleteMenuItem(id) {
    if (!(await window.NurDialog.confirm('Remove this link from the main menu?', { danger: true, confirmLabel: 'Remove' }))) return;
    $.post('appearance.php', { action: 'delete_item', id: id }, function() { location.reload(); });
}

function editMenuItem(id, title, url, isNewTab) {
    $('#edit-item-id').val(id);
    $('#edit-item-title').val(title);
    $('#edit-item-url').val(url);
    $('#edit-item-tab').prop('checked', parseInt(isNewTab) === 1);
    openModal('editItemModal');
}

function submitEditItem() {
    const id = $('#edit-item-id').val();
    const title = $('#edit-item-title').val();
    const url = $('#edit-item-url').val();
    const isNewTab = $('#edit-item-tab').is(':checked') ? 1 : 0;
    if(!title || !url) return alert('Enter target details');
    $.post('appearance.php', { action: 'update_item', id: id, title: title, url: url, is_new_tab: isNewTab }, function(res) {
        if (res && res.status === 'error') {
            alert(res.message || 'Failed to update link.');
            return;
        }
        location.reload();
    }, 'json');
}

function saveMenuStructure() {
    var list = $('#nestable').nestable('serialize');
    $.post('appearance.php', { action: 'save_structure', structure: JSON.stringify(list) }, function(res) {
        if (res && res.status === 'error') {
            alert(res.message || 'Failed to save menu structure.');
            return;
        }
        alert('Main menu structure saved successfully!');
        location.reload();
    }, 'json');
}

function addCustomLink() {
    const url = $('#custom-url').val();
    const text = $('#custom-text').val();
    const isMega = $('#is-mega-menu').is(':checked');
    const isNewTab = $('#is-new-tab').is(':checked') ? 1 : 0;
    const type = isMega ? 'mega' : 'custom';

    if(!url || !text) return alert('Link components cannot be empty');
    $.post('appearance.php', { action: 'add_item', title: text, url: url, type: type, is_new_tab: isNewTab }, function(res) {
        if (res && res.status === 'error') {
            alert(res.message || 'Failed to add link.');
            return;
        }
        location.reload();
    }, 'json');
}

function addSelectedItems(type) {
    const selected = [];
    const selector = `.${type}-checkbox:checked`;
    const isMega = $(`#mega-${type}`).is(':checked');
    const isNewTab = $(`#tab-${type}`).is(':checked') ? 1 : 0;
    const finalType = isMega ? 'mega' : type;

    $(selector).each(function() {
        selected.push({
            title: $(this).data('title'),
            url: $(this).data('url'),
            type: finalType,
            is_new_tab: isNewTab
        });
    });

    if (selected.length === 0) return alert('Check target checkbox items to add.');

    let processed = 0;
    selected.forEach(item => {
        $.post('appearance.php', {
            action: 'add_item',
            title: item.title,
            url: item.url,
            type: item.type,
            is_new_tab: item.is_new_tab
        }, function(res) {
            if (res && res.status === 'error') {
                alert(res.message || 'Failed to add link.');
                return;
            }
            processed++;
            if (processed === selected.length) location.reload();
        }, 'json');
    });
}

function addServicesMegaMenu() {
    $.post('appearance.php', {
        action: 'add_item',
        title: 'Services',
        url: 'services.php',
        type: 'mega',
        is_new_tab: 0
    }, function(res) {
        if (res && res.status === 'error') {
            alert(res.message || 'Failed to add Services mega menu.');
            return;
        }
        location.reload();
    }, 'json');
}
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
