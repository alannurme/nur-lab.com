<?php
// admin/includes/sidebar.php — two-panel dark sidebar design
require_once dirname(__DIR__) . '/chat_system.php';
$reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
$reqBase = basename(rtrim($reqPath, '/'));
$hasPresetPage = isset($current_page) && is_string($current_page) && trim($current_page) !== '';
if (! $hasPresetPage) {
    $current_page = $reqBase;
}
$current_page = strtolower(trim((string) $current_page));

// Normalize extension-less clean URLs (e.g. /admin/pages/services -> services.php)
if ($current_page === '' || $current_page === 'admin' || $current_page === 'dashboard' || $current_page === 'dashboard.php' || $current_page === 'index.php' || $current_page === 'index') {
    $current_page = 'dashboard.php';
} elseif (str_contains($reqPath, '/admin/tracker/')) {
    $current_page = 'mobile_tracker.php';
} elseif (! in_array($current_page, ['profile', 'orders', 'resources'], true) && ! str_ends_with($current_page, '.php')) {
    $current_page .= '.php';
}

// Respect $currentSection passed from CI4 controllers (e.g. SectionController, OrderController, ProfileController)
if (! empty($currentSection) && is_string($currentSection)) {
    $sectionPageMap = [
        'users'              => 'users.php',
        'services'           => 'services.php',
        'service_categories' => 'service_categories.php',
        'tools'              => 'tools.php',
        'tool_categories'    => 'tool_categories.php',
        'menus'              => 'appearance.php',
        'hero_slides'        => 'hero_settings.php',
        'seo_configs'        => 'seo_settings.php',
        'team_members'       => 'team.php',
        'testimonials'       => 'testimonials.php',
        'service_orders'     => 'orders.php',
        'dynamic_pages'      => 'page_manager.php',
        'blogs'              => 'blogs.php',
        'configured_drives'  => 'manage_drive.php',
        'settings'           => 'settings.php',
        'login_logs'         => 'login_logs.php',
        'profile'            => 'profile',
    ];
    if (isset($sectionPageMap[$currentSection])) {
        $current_page = $sectionPageMap[$currentSection];
    }
}

$actionParam = strtolower(trim((string) ($_GET['action'] ?? '')));

$adminName = trim((string)($_SESSION['full_name'] ?? ''));
if ($adminName === '') { $adminName = trim((string)($_SESSION['username'] ?? 'Admin')); }
if ($adminName === '') { $adminName = 'Admin'; }
$adminEmail = trim((string)($_SESSION['email'] ?? ''));
if ($adminEmail === '') { $adminEmail = strtolower($adminName) . '@nur-lab.com'; }
$adminInitial = strtoupper(mb_substr($adminName, 0, 1));

$railActive = [
    'dashboard'      => $current_page === 'dashboard.php',
    'users'          => $current_page === 'users.php',
    'administration' => in_array($current_page, ['administration.php', 'role_manager.php', 'permission_manager.php'], true),
    'file_manager'   => $current_page === 'file_manager.php',
    'services'       => in_array($current_page, ['services.php', 'service_categories.php'], true),
    'tools'          => in_array($current_page, ['tools.php', 'tool_categories.php'], true),
    'saas_service'   => $current_page === 'saas-service.php',
    'appearance'     => in_array($current_page, ['appearance.php', 'hero_settings.php', 'top_bar.php', 'theme_settings.php'], true),
    'team'           => $current_page === 'team.php',
    'testimonials'   => $current_page === 'testimonials.php',
    'orders'         => $current_page === 'orders.php' || $current_page === 'orders' || str_contains($reqPath, '/admin/orders'),
    'blogs'          => in_array($current_page, ['blogs.php', 'blog_categories.php'], true),
    'drive'          => in_array($current_page, ['manage_drive.php', 'add_drive.php', 'list_drive.php', 'edit_drive.php', 'shared_links.php'], true),
    'visitors'       => in_array($current_page, ['visitor_ips.php', 'visitor_pages.php', 'visitor_countries.php', 'visitor_details.php', 'visitor_report.php', 'ip_ban.php'], true),
    'mobile_tracker' => $current_page === 'mobile_tracker.php',
    'sms_manager'    => in_array($current_page, ['sms_manager.php', 'sms_packages.php', 'sms_gateways.php', 'sms_send.php', 'sms_logs.php', 'sms_clients.php', 'sms_api_docs.php'], true),
    'mosque_manager' => in_array($current_page, ['mosque_dashboard.php', 'mosque_list.php', 'mosque_packages.php', 'mosque_roles.php'], true),
    'chat_manager'   => $current_page === 'chat_manager.php',
    'passwords'      => in_array($current_page, ['password_manager.php', 'password_categories.php'], true),
    'resources'      => ($currentSection ?? '') === 'resources' || str_contains($reqPath, '/admin/resources'),
    'meetings'       => $current_page === 'meetings.php',
    'ads_manager'    => $current_page === 'ads_manager.php',
    'page_manager'   => $current_page === 'page_manager.php',
    'settings'       => in_array($current_page, ['settings.php', 'email_settings.php', 'automation.php', 'payment_gateway.php', 'currency_settings.php', 'login_logs.php', 'seo_settings.php', 'google_setup.php', 'google_analytics.php', 'google_meet.php', 'robots_txt.php', 'sitemap_settings.php'], true),
];
$logoSetting = getSetting('site_logo');
$logoIconPath = 'assets/images/logo-icon.png';
?>
<script>
(function() {
    try {
        var t = localStorage.getItem('nur_admin_theme');
        document.documentElement.setAttribute('data-theme', t === 'light' ? 'light' : 'dark');
    } catch (e) {
        document.documentElement.setAttribute('data-theme', 'dark');
    }
})();
</script>
<!-- Mobile Top Bar — shown only on mobile screens -->
<div class="mobile-topbar" id="mobileTopbar">
    <div class="mobile-topbar-left">
        <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Open Sidebar Menu">
            <i class="fas fa-bars"></i>
        </button>
        <span class="mobile-brand">
            <?php if ($logoSetting): ?>
                <img src="<?php echo SITE_URL . '/' . ltrim($logoSetting, '/'); ?>" alt="Logo" style="height: 28px;">
            <?php else: ?>
                NUR<span style="color: var(--primary);">LAB</span>
            <?php endif; ?>
        </span>
    </div>
    <div class="mobile-topbar-right">
        <a href="<?php echo SITE_URL; ?>" target="_blank" style="color: var(--text-muted); font-size: 1rem; padding: 6px;">
            <i class="fas fa-globe"></i>
        </a>
    </div>
</div>

<aside class="sidebar" id="adminSidebar">
    <!-- Icon rail -->
    <div class="sidebar-rail">
        <a href="<?php echo ADMIN_URL; ?>/dashboard.php" class="rail-logo" title="<?php echo htmlspecialchars(getSetting('site_name', 'NUR LAB')); ?>">
            <img src="<?php echo SITE_URL . '/' . ltrim($logoIconPath, '/'); ?>" alt="Logo">
        </a>

        <button type="button" class="rail-item rail-expand-btn" id="sidebarExpandBtn" title="Expand sidebar" aria-label="Expand sidebar">
            <i class="fas fa-angles-right"></i>
        </button>

        <nav class="rail-nav" aria-label="Quick navigation">
            <a href="<?php echo ADMIN_URL; ?>/dashboard.php" class="rail-item <?php echo $railActive['dashboard'] ? 'active' : ''; ?>" title="Dashboard">
                <i class="fas fa-gauge-high"></i>
            </a>
            <a href="<?php echo ADMIN_URL; ?>/pages/visitor_ips.php" class="rail-item <?php echo $railActive['visitors'] ? 'active' : ''; ?>" title="Visitor Tracking">
                <i class="fas fa-chart-line"></i>
            </a>
            <a href="<?php echo ADMIN_URL; ?>/pages/mobile_tracker.php" class="rail-item <?php echo $railActive['mobile_tracker'] ? 'active' : ''; ?>" title="Mobile Tracker">
                <i class="fas fa-mobile-screen-button"></i>
            </a>
            <a href="<?php echo ADMIN_URL; ?>/pages/sms_manager.php" class="rail-item <?php echo $railActive['sms_manager'] ? 'active' : ''; ?>" title="SMS Manager">
                <i class="fas fa-comment-sms"></i>
            </a>
            <a href="<?php echo ADMIN_URL; ?>/pages/mosque_dashboard.php" class="rail-item <?php echo $railActive['mosque_manager'] ? 'active' : ''; ?>" title="Mosque Management">
                <i class="fas fa-mosque"></i>
            </a>
            <a href="<?php echo ADMIN_URL; ?>/pages/chat_manager.php" class="rail-item <?php echo $railActive['chat_manager'] ? 'active' : ''; ?>" title="Chat Manager">
                <i class="fas fa-comments"></i>
            </a>
            <a href="<?php echo ADMIN_URL; ?>/pages/users.php" class="rail-item <?php echo $railActive['users'] ? 'active' : ''; ?>" title="Users Manage">
                <i class="fas fa-user-group"></i>
            </a>
            <a href="<?php echo ADMIN_URL; ?>/pages/administration.php" class="rail-item <?php echo $railActive['administration'] ? 'active' : ''; ?>" title="Administration">
                <i class="fas fa-user-shield"></i>
            </a>
            <a href="<?php echo ADMIN_URL; ?>/pages/file_manager.php" class="rail-item <?php echo $railActive['file_manager'] ? 'active' : ''; ?>" title="File Manager">
                <i class="fas fa-folder-open"></i>
            </a>
            <a href="<?php echo ADMIN_URL; ?>/pages/services.php" class="rail-item <?php echo $railActive['services'] ? 'active' : ''; ?>" title="Services">
                <i class="fas fa-briefcase"></i>
            </a>
            <a href="<?php echo ADMIN_URL; ?>/pages/tools.php" class="rail-item <?php echo $railActive['tools'] ? 'active' : ''; ?>" title="Tools Manager">
                <i class="fas fa-tools"></i>
            </a>
            <a href="<?php echo ADMIN_URL; ?>/pages/saas-service.php" class="rail-item <?php echo $railActive['saas_service'] ? 'active' : ''; ?>" title="SaaS Service">
                <i class="fas fa-rocket"></i>
            </a>
            <a href="<?php echo ADMIN_URL; ?>/pages/appearance.php" class="rail-item <?php echo $railActive['appearance'] ? 'active' : ''; ?>" title="Appearance">
                <i class="fas fa-paint-brush"></i>
            </a>
            <a href="<?php echo ADMIN_URL; ?>/pages/team.php" class="rail-item <?php echo $railActive['team'] ? 'active' : ''; ?>" title="Team Members">
                <i class="fas fa-users"></i>
            </a>
            <a href="<?php echo ADMIN_URL; ?>/pages/testimonials.php" class="rail-item <?php echo $railActive['testimonials'] ? 'active' : ''; ?>" title="Testimonials">
                <i class="fas fa-quote-left"></i>
            </a>
            <a href="<?php echo ADMIN_URL; ?>/orders" class="rail-item <?php echo $railActive['orders'] ? 'active' : ''; ?>" title="Service Orders">
                <i class="fas fa-shopping-cart"></i>
            </a>
            <a href="<?php echo ADMIN_URL; ?>/pages/blogs.php" class="rail-item <?php echo $railActive['blogs'] ? 'active' : ''; ?>" title="Blogs">
                <i class="fas fa-feather-pointed"></i>
            </a>
            <a href="<?php echo ADMIN_URL; ?>/pages/manage_drive.php" class="rail-item <?php echo $railActive['drive'] ? 'active' : ''; ?>" title="Drive">
                <i class="fas fa-hard-drive"></i>
            </a>
            <a href="<?php echo ADMIN_URL; ?>/pages/password_manager.php" class="rail-item <?php echo $railActive['passwords'] ? 'active' : ''; ?>" title="Password Manager">
                <i class="fas fa-key"></i>
            </a>
            <a href="<?php echo ADMIN_URL; ?>/resources" class="rail-item <?php echo $railActive['resources'] ? 'active' : ''; ?>" title="Resource">
                <i class="fas fa-cubes"></i>
            </a>
            <a href="<?php echo ADMIN_URL; ?>/pages/meetings.php" class="rail-item <?php echo $railActive['meetings'] ? 'active' : ''; ?>" title="Live Meetings">
                <i class="fas fa-video"></i>
            </a>
            <a href="<?php echo ADMIN_URL; ?>/pages/ads_manager.php" class="rail-item <?php echo $railActive['ads_manager'] ? 'active' : ''; ?>" title="Ads Manager">
                <i class="fas fa-rectangle-ad"></i>
            </a>
            <a href="<?php echo ADMIN_URL; ?>/pages/page_manager.php" class="rail-item <?php echo $railActive['page_manager'] ? 'active' : ''; ?>" title="Page Manager">
                <i class="fas fa-file-lines"></i>
            </a>
            <a href="<?php echo ADMIN_URL; ?>/pages/settings.php" class="rail-item <?php echo $railActive['settings'] ? 'active' : ''; ?>" title="Settings">
                <i class="fas fa-gears"></i>
            </a>
        </nav>

        <div class="rail-bottom">
            <button type="button" class="rail-item" id="adminThemeToggleRail" title="Toggle light or dark mode" aria-label="Toggle light or dark mode">
                <i class="fas fa-sun theme-icon-sun"></i>
                <i class="fas fa-moon theme-icon-moon"></i>
            </button>
            <a href="<?php echo SITE_URL; ?>" target="_blank" class="rail-item" title="Visit Website">
                <i class="fas fa-globe"></i>
            </a>
            <form method="post" action="<?php echo ADMIN_URL; ?>/logout.php" class="logout-form rail-logout-form">
                <input type="hidden" name="csrf_test_name" value="<?php echo htmlspecialchars((string) (function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>">
                <button type="submit" class="rail-item rail-logout" title="Sign Out" aria-label="Sign Out">
                    <i class="fas fa-right-from-bracket"></i>
                </button>
            </form>
            <a href="<?php echo ADMIN_URL; ?>/profile" class="rail-avatar" title="My Profile">
                <span class="avatar-circle"><?php echo htmlspecialchars($adminInitial); ?></span>
                <span class="status-dot"></span>
            </a>
        </div>
    </div>

    <!-- Menu panel -->
    <div class="sidebar-panel">
        <div class="panel-header">
            <span class="panel-title">Dashboards</span>
            <div class="panel-header-actions">
                <button type="button" class="panel-theme-btn" id="adminThemeToggle" title="Toggle light or dark mode" aria-label="Toggle light or dark mode">
                    <i class="fas fa-sun theme-icon-sun"></i>
                    <i class="fas fa-moon theme-icon-moon"></i>
                </button>
                <button type="button" class="panel-collapse-btn" id="sidebarCollapseBtn" title="Collapse sidebar" aria-label="Collapse sidebar">
                    <i class="fas fa-angles-left"></i>
                </button>
                <a href="<?php echo ADMIN_URL; ?>/dashboard.php" class="panel-grid-btn" title="Dashboard">
                    <i class="fas fa-grip"></i>
                </a>
            </div>
        </div>

        <nav class="sidebar-nav">
            <div class="nav-group">
                <a href="<?php echo ADMIN_URL; ?>/dashboard.php" class="nav-item <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                    <i class="fas fa-gauge-high"></i><span>Dashboard</span>
                </a>
            </div>

            <div class="nav-group">
                <a href="<?php echo SITE_URL; ?>" target="_blank" class="nav-item">
                    <i class="fas fa-globe"></i><span>Visit Website</span>
                </a>
            </div>

            <div class="nav-section">
                <div class="nav-section-title">Monitoring</div>

                <div class="nav-group">
                    <div class="nav-item has-dropdown <?php echo in_array($current_page, ['visitor_ips.php', 'visitor_pages.php', 'visitor_countries.php', 'visitor_details.php', 'visitor_report.php', 'ip_ban.php'], true) ? 'active' : ''; ?>">
                        <i class="fas fa-chart-line"></i><span>Visitor Tracking</span>
                        <i class="fas fa-chevron-down dropdown-arrow"></i>
                    </div>
                    <div class="dropdown-content" <?php echo in_array($current_page, ['visitor_ips.php', 'visitor_pages.php', 'visitor_countries.php', 'visitor_details.php', 'visitor_report.php', 'ip_ban.php'], true) ? 'style="display: block;"' : ''; ?>>
                        <a href="<?php echo ADMIN_URL; ?>/pages/visitor_ips.php" class="<?php echo $current_page == 'visitor_ips.php' ? 'active-sub' : ''; ?>">IP List</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/visitor_pages.php" class="<?php echo $current_page == 'visitor_pages.php' ? 'active-sub' : ''; ?>">Visited Pages</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/visitor_countries.php" class="<?php echo $current_page == 'visitor_countries.php' ? 'active-sub' : ''; ?>">Countries</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/visitor_details.php" class="<?php echo $current_page == 'visitor_details.php' ? 'active-sub' : ''; ?>">Visitor Details</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/visitor_report.php" class="<?php echo $current_page == 'visitor_report.php' ? 'active-sub' : ''; ?>">Visitor Report</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/ip_ban.php" class="<?php echo $current_page == 'ip_ban.php' ? 'active-sub' : ''; ?>">IP Ban Tracking</a>
                    </div>
                </div>

                <div class="nav-group">
                    <a href="<?php echo ADMIN_URL; ?>/pages/mobile_tracker.php" class="nav-item <?php echo $current_page == 'mobile_tracker.php' ? 'active' : ''; ?>">
                        <i class="fas fa-mobile-screen-button"></i><span>Mobile Tracker</span>
                    </a>
                </div>

                <div class="nav-group">
                    <a href="<?php echo ADMIN_URL; ?>/pages/chat_manager.php" class="nav-item <?php echo $current_page == 'chat_manager.php' ? 'active' : ''; ?>">
                        <i class="fas fa-comments"></i><span>Chat Manager</span>
                        <?php $cmUnread = chat_total_unread(); if ($cmUnread > 0): ?>
                            <span style="margin-left:auto; background: var(--danger); color:#fff; border-radius:999px; font-size:0.68rem; font-weight:700; padding: 0.1rem 0.45rem; line-height:1.4;"><?php echo (int) $cmUnread; ?></span>
                        <?php endif; ?>
                    </a>
                </div>
            </div>

            <div class="nav-section">
                <div class="nav-section-title">Subscription Management</div>

                <div class="nav-group">
                    <div class="nav-item has-dropdown <?php echo in_array($current_page, ['sms_manager.php', 'sms_packages.php', 'sms_gateways.php', 'sms_send.php', 'sms_logs.php', 'sms_clients.php', 'sms_api_docs.php'], true) ? 'active' : ''; ?>">
                        <i class="fas fa-comment-sms"></i><span>SMS Manager</span>
                        <i class="fas fa-chevron-down dropdown-arrow"></i>
                    </div>
                    <div class="dropdown-content" <?php echo in_array($current_page, ['sms_manager.php', 'sms_packages.php', 'sms_gateways.php', 'sms_send.php', 'sms_logs.php', 'sms_clients.php', 'sms_api_docs.php'], true) ? 'style="display: block;"' : ''; ?>>
                        <a href="<?php echo ADMIN_URL; ?>/pages/sms_manager.php" class="<?php echo $current_page == 'sms_manager.php' ? 'active-sub' : ''; ?>">Overview</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/sms_packages.php" class="<?php echo $current_page == 'sms_packages.php' ? 'active-sub' : ''; ?>">SMS Packages</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/sms_gateways.php" class="<?php echo $current_page == 'sms_gateways.php' ? 'active-sub' : ''; ?>">Upstream Gateways</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/sms_send.php" class="<?php echo $current_page == 'sms_send.php' ? 'active-sub' : ''; ?>">Send SMS</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/sms_logs.php" class="<?php echo $current_page == 'sms_logs.php' ? 'active-sub' : ''; ?>">SMS Logs</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/sms_clients.php" class="<?php echo $current_page == 'sms_clients.php' ? 'active-sub' : ''; ?>">API Clients</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/sms_api_docs.php" class="<?php echo $current_page == 'sms_api_docs.php' ? 'active-sub' : ''; ?>">API Docs</a>
                    </div>
                </div>

                <div class="nav-group">
                    <div class="nav-item has-dropdown <?php echo $railActive['mosque_manager'] ? 'active' : ''; ?>">
                        <i class="fas fa-mosque"></i><span>Mosque Management</span>
                        <i class="fas fa-chevron-down dropdown-arrow"></i>
                    </div>
                    <div class="dropdown-content" <?php echo $railActive['mosque_manager'] ? 'style="display: block;"' : ''; ?>>
                        <a href="<?php echo ADMIN_URL; ?>/pages/mosque_dashboard.php" class="<?php echo $current_page == 'mosque_dashboard.php' ? 'active-sub' : ''; ?>">Dashboard</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/mosque_list.php" class="<?php echo $current_page == 'mosque_list.php' ? 'active-sub' : ''; ?>">Mosque List</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/mosque_packages.php" class="<?php echo $current_page == 'mosque_packages.php' ? 'active-sub' : ''; ?>">Package</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/mosque_roles.php" class="<?php echo $current_page == 'mosque_roles.php' ? 'active-sub' : ''; ?>">Roles &amp; Permissions</a>
                    </div>
                </div>
            </div>

            <div class="nav-section">
                <div class="nav-section-title">Users &amp; Access</div>

                <div class="nav-group">
                    <div class="nav-item has-dropdown <?php echo $current_page == 'users.php' ? 'active' : ''; ?>">
                        <i class="fas fa-user-group"></i><span>Users Manage</span>
                        <i class="fas fa-chevron-down dropdown-arrow"></i>
                    </div>
                    <div class="dropdown-content" <?php echo $current_page == 'users.php' ? 'style="display: block;"' : ''; ?>>
                        <a href="<?php echo ADMIN_URL; ?>/pages/users.php" class="<?php echo $current_page == 'users.php' && $actionParam !== 'add' ? 'active-sub' : ''; ?>">Users List</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/users.php?action=add" class="<?php echo $current_page == 'users.php' && $actionParam === 'add' ? 'active-sub' : ''; ?>">Add User</a>
                    </div>
                </div>

                <div class="nav-group">
                    <div class="nav-item has-dropdown <?php echo in_array($current_page, ['administration.php', 'role_manager.php', 'permission_manager.php']) ? 'active' : ''; ?>">
                        <i class="fas fa-user-shield"></i><span>Administration</span>
                        <i class="fas fa-chevron-down dropdown-arrow"></i>
                    </div>
                    <div class="dropdown-content" <?php echo in_array($current_page, ['administration.php', 'role_manager.php', 'permission_manager.php']) ? 'style="display: block;"' : ''; ?>>
                        <a href="<?php echo ADMIN_URL; ?>/pages/administration.php" class="<?php echo $current_page == 'administration.php' ? 'active-sub' : ''; ?>">Administration Users</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/role_manager.php" class="<?php echo $current_page == 'role_manager.php' ? 'active-sub' : ''; ?>">Role Manager</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/permission_manager.php" class="<?php echo $current_page == 'permission_manager.php' ? 'active-sub' : ''; ?>">Permission Manager</a>
                    </div>
                </div>
            </div>

            <div class="nav-section">
                <div class="nav-section-title">Content Management</div>

                <div class="nav-group">
                    <div class="nav-item has-dropdown <?php echo in_array($current_page, ['blogs.php', 'blog_categories.php']) ? 'active' : ''; ?>">
                        <i class="fas fa-feather-pointed"></i><span>Blogs</span>
                        <i class="fas fa-chevron-down dropdown-arrow"></i>
                    </div>
                    <div class="dropdown-content" <?php echo in_array($current_page, ['blogs.php', 'blog_categories.php']) ? 'style="display: block;"' : ''; ?>>
                        <a href="<?php echo ADMIN_URL; ?>/pages/blogs.php" class="<?php echo $current_page == 'blogs.php' ? 'active-sub' : ''; ?>">All Posts</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/blog_categories.php" class="<?php echo $current_page == 'blog_categories.php' ? 'active-sub' : ''; ?>">Blog Categories</a>
                    </div>
                </div>

                <div class="nav-group">
                    <a href="<?php echo ADMIN_URL; ?>/pages/page_manager.php" class="nav-item <?php echo $current_page == 'page_manager.php' ? 'active' : ''; ?>">
                        <i class="fas fa-file-lines"></i><span>Page Manager</span>
                    </a>
                </div>

                <div class="nav-group">
                    <div class="nav-item has-dropdown <?php echo in_array($current_page, ['appearance.php', 'hero_settings.php', 'top_bar.php', 'theme_settings.php']) ? 'active' : ''; ?>">
                        <i class="fas fa-paint-brush"></i><span>Appearance</span>
                        <i class="fas fa-chevron-down dropdown-arrow"></i>
                    </div>
                    <div class="dropdown-content" <?php echo in_array($current_page, ['appearance.php', 'hero_settings.php', 'top_bar.php', 'theme_settings.php']) ? 'style="display: block;"' : ''; ?>>
                        <a href="<?php echo ADMIN_URL; ?>/pages/appearance.php" class="<?php echo $current_page == 'appearance.php' ? 'active-sub' : ''; ?>">Menus</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/hero_settings.php" class="<?php echo $current_page == 'hero_settings.php' ? 'active-sub' : ''; ?>">Hero Section</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/top_bar.php" class="<?php echo $current_page == 'top_bar.php' ? 'active-sub' : ''; ?>">Top Bar</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/theme_settings.php" class="<?php echo $current_page == 'theme_settings.php' ? 'active-sub' : ''; ?>">Theme Settings</a>
                    </div>
                </div>

                <div class="nav-group">
                    <a href="<?php echo ADMIN_URL; ?>/pages/ads_manager.php" class="nav-item <?php echo $current_page == 'ads_manager.php' ? 'active' : ''; ?>">
                        <i class="fas fa-rectangle-ad"></i><span>Ads Manager</span>
                    </a>
                </div>

                <div class="nav-group">
                    <a href="<?php echo ADMIN_URL; ?>/pages/testimonials.php" class="nav-item <?php echo $current_page == 'testimonials.php' ? 'active' : ''; ?>">
                        <i class="fas fa-quote-left"></i><span>Testimonials</span>
                    </a>
                </div>

                <div class="nav-group">
                    <a href="<?php echo ADMIN_URL; ?>/pages/team.php" class="nav-item <?php echo $current_page == 'team.php' ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i><span>Team Members</span>
                    </a>
                </div>
            </div>

            <div class="nav-section">
                <div class="nav-section-title">Services &amp; Resources</div>

                <div class="nav-group">
                    <div class="nav-item has-dropdown <?php echo in_array($current_page, ['services.php', 'service_categories.php']) ? 'active' : ''; ?>">
                        <i class="fas fa-briefcase"></i><span>Services</span>
                        <i class="fas fa-chevron-down dropdown-arrow"></i>
                    </div>
                    <div class="dropdown-content" <?php echo in_array($current_page, ['services.php', 'service_categories.php']) ? 'style="display: block;"' : ''; ?>>
                        <a href="<?php echo ADMIN_URL; ?>/pages/services.php" class="<?php echo $current_page == 'services.php' ? 'active-sub' : ''; ?>">All Services</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/service_categories.php" class="<?php echo $current_page == 'service_categories.php' ? 'active-sub' : ''; ?>">Service Categories</a>
                    </div>
                </div>

                <div class="nav-group">
                    <div class="nav-item has-dropdown <?php echo in_array($current_page, ['tools.php', 'tool_categories.php']) ? 'active' : ''; ?>">
                        <i class="fas fa-tools"></i><span>Tools Manager</span>
                        <i class="fas fa-chevron-down dropdown-arrow"></i>
                    </div>
                    <div class="dropdown-content" <?php echo in_array($current_page, ['tools.php', 'tool_categories.php']) ? 'style="display: block;"' : ''; ?>>
                        <a href="<?php echo ADMIN_URL; ?>/pages/tools.php" class="<?php echo $current_page == 'tools.php' ? 'active-sub' : ''; ?>">All Tools</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/tool_categories.php" class="<?php echo $current_page == 'tool_categories.php' ? 'active-sub' : ''; ?>">Tool Categories</a>
                    </div>
                </div>

                <div class="nav-group">
                    <a href="<?php echo ADMIN_URL; ?>/pages/saas-service.php" class="nav-item <?php echo $current_page == 'saas-service.php' ? 'active' : ''; ?>">
                        <i class="fas fa-rocket"></i><span>SaaS Service</span>
                    </a>
                </div>

                <div class="nav-group">
                    <a href="<?php echo ADMIN_URL; ?>/orders" class="nav-item <?php echo $railActive['orders'] ? 'active' : ''; ?>">
                        <i class="fas fa-shopping-cart"></i><span>Service Orders</span>
                    </a>
                </div>

                <div class="nav-group">
                    <div class="nav-item has-dropdown <?php echo $railActive['resources'] ? 'active' : ''; ?>">
                        <i class="fas fa-cubes"></i><span>Resource</span>
                        <i class="fas fa-chevron-down dropdown-arrow"></i>
                    </div>
                    <div class="dropdown-content" <?php echo $railActive['resources'] ? 'style="display: block;"' : ''; ?>>
                        <a href="<?php echo ADMIN_URL; ?>/resources" class="<?php echo str_contains($reqPath, '/admin/resources') && ! str_contains($reqPath, '/licenses') && ! str_contains($reqPath, '/orders') && ! str_contains($reqPath, '/api-docs') && ! str_contains($reqPath, '/create') && ! str_contains($reqPath, '/edit') && ! str_contains($reqPath, '/categories') ? 'active-sub' : ''; ?>">All Resources</a>
                        <a href="<?php echo ADMIN_URL; ?>/resources/create" class="<?php echo str_contains($reqPath, '/admin/resources/create') ? 'active-sub' : ''; ?>">Add Resource</a>
                        <a href="<?php echo ADMIN_URL; ?>/resources/orders" class="<?php echo str_contains($reqPath, '/admin/resources/orders') ? 'active-sub' : ''; ?>">Resource Orders</a>
                        <a href="<?php echo ADMIN_URL; ?>/resources/licenses" class="<?php echo str_contains($reqPath, '/admin/resources/licenses') ? 'active-sub' : ''; ?>">Licenses</a>
                        <a href="<?php echo ADMIN_URL; ?>/resources/api-docs" class="<?php echo str_contains($reqPath, '/admin/resources/api-docs') ? 'active-sub' : ''; ?>">API Docs</a>
                    </div>
                </div>
            </div>

            <div class="nav-section">
                <div class="nav-section-title">Workspace</div>

                <div class="nav-group">
                    <div class="nav-item has-dropdown <?php echo $current_page == 'file_manager.php' ? 'active' : ''; ?>">
                        <i class="fas fa-folder-open"></i><span>File Manager</span>
                        <i class="fas fa-chevron-down dropdown-arrow"></i>
                    </div>
                    <div class="dropdown-content" <?php echo $current_page == 'file_manager.php' ? 'style="display: block;"' : ''; ?>>
                        <a href="<?php echo ADMIN_URL; ?>/pages/file_manager.php" class="<?php echo $current_page == 'file_manager.php' ? 'active-sub' : ''; ?>">All Files</a>
                    </div>
                </div>

                <div class="nav-group">
                    <div class="nav-item has-dropdown <?php echo $railActive['drive'] ? 'active' : ''; ?>">
                        <i class="fas fa-hard-drive"></i><span>Drive</span>
                        <i class="fas fa-chevron-down dropdown-arrow"></i>
                    </div>
                    <div class="dropdown-content" <?php echo $railActive['drive'] ? 'style="display: block;"' : ''; ?>>
                        <a href="<?php echo ADMIN_URL; ?>/pages/manage_drive.php" class="<?php echo $current_page == 'manage_drive.php' ? 'active-sub' : ''; ?>">Manage Drive</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/add_drive.php" class="<?php echo $current_page == 'add_drive.php' ? 'active-sub' : ''; ?>">Add Drive</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/list_drive.php" class="<?php echo in_array($current_page, ['list_drive.php', 'edit_drive.php'], true) ? 'active-sub' : ''; ?>">List Drive</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/shared_links.php" class="<?php echo $current_page == 'shared_links.php' ? 'active-sub' : ''; ?>">Shared Links</a>
                    </div>
                </div>

                <div class="nav-group">
                    <div class="nav-item has-dropdown <?php echo in_array($current_page, ['password_manager.php', 'password_categories.php'], true) ? 'active' : ''; ?>">
                        <i class="fas fa-key"></i><span>Password Manager</span>
                        <i class="fas fa-chevron-down dropdown-arrow"></i>
                    </div>
                    <div class="dropdown-content" <?php echo in_array($current_page, ['password_manager.php', 'password_categories.php'], true) ? 'style="display: block;"' : ''; ?>>
                        <a href="<?php echo ADMIN_URL; ?>/pages/password_manager.php" class="<?php echo $current_page == 'password_manager.php' ? 'active-sub' : ''; ?>">All Passwords</a>
                        <a href="<?php echo ADMIN_URL; ?>/pages/password_categories.php" class="<?php echo $current_page == 'password_categories.php' ? 'active-sub' : ''; ?>">Password Categories</a>
                    </div>
                </div>

                <div class="nav-group">
                    <a href="<?php echo ADMIN_URL; ?>/pages/meetings.php" class="nav-item <?php echo $current_page == 'meetings.php' ? 'active' : ''; ?>">
                        <i class="fas fa-video"></i><span>Live Meetings</span>
                    </a>
                </div>
            </div>

            <div class="nav-group">
                <div class="nav-item has-dropdown <?php echo in_array($current_page, ['settings.php', 'email_settings.php', 'automation.php', 'payment_gateway.php', 'currency_settings.php', 'login_logs.php', 'seo_settings.php', 'google_setup.php', 'google_analytics.php', 'google_meet.php', 'robots_txt.php', 'sitemap_settings.php']) ? 'active' : ''; ?>">
                    <i class="fas fa-gears"></i><span>Settings</span>
                    <i class="fas fa-chevron-down dropdown-arrow"></i>
                </div>
                <div class="dropdown-content" <?php echo in_array($current_page, ['settings.php', 'email_settings.php', 'automation.php', 'payment_gateway.php', 'currency_settings.php', 'login_logs.php', 'seo_settings.php', 'google_setup.php', 'google_analytics.php', 'google_meet.php', 'robots_txt.php', 'sitemap_settings.php']) ? 'style="display: block;"' : ''; ?>>
                    <a href="<?php echo ADMIN_URL; ?>/pages/settings.php" class="<?php echo $current_page == 'settings.php' ? 'active-sub' : ''; ?>">General Settings</a>
                    <a href="<?php echo ADMIN_URL; ?>/pages/email_settings.php" class="<?php echo $current_page == 'email_settings.php' ? 'active-sub' : ''; ?>">Email Settings</a>
                    <a href="<?php echo ADMIN_URL; ?>/pages/automation.php" class="<?php echo $current_page == 'automation.php' ? 'active-sub' : ''; ?>">Automation</a>
                    <a href="<?php echo ADMIN_URL; ?>/pages/payment_gateway.php" class="<?php echo $current_page == 'payment_gateway.php' ? 'active-sub' : ''; ?>">Payment Gateway</a>
                    <a href="<?php echo ADMIN_URL; ?>/pages/seo_settings.php" class="<?php echo $current_page == 'seo_settings.php' ? 'active-sub' : ''; ?>">SEO Settings</a>
                    <a href="<?php echo ADMIN_URL; ?>/pages/google_setup.php" class="<?php echo $current_page == 'google_setup.php' ? 'active-sub' : ''; ?>">Google Setup</a>
                    <a href="<?php echo ADMIN_URL; ?>/pages/robots_txt.php" class="<?php echo $current_page == 'robots_txt.php' ? 'active-sub' : ''; ?>">Robots.txt</a>
                    <a href="<?php echo ADMIN_URL; ?>/pages/sitemap_settings.php" class="<?php echo $current_page == 'sitemap_settings.php' ? 'active-sub' : ''; ?>">Sitemap</a>
                    <a href="<?php echo ADMIN_URL; ?>/pages/login_logs.php" class="<?php echo $current_page == 'login_logs.php' ? 'active-sub' : ''; ?>">Security Monitor</a>
                    <a href="<?php echo ADMIN_URL; ?>/pages/currency_settings.php" class="<?php echo $current_page == 'currency_settings.php' ? 'active-sub' : ''; ?>">Currency Settings</a>
                </div>
            </div>

            <div class="nav-section">
                <div class="nav-section-title">Account</div>

                <div class="nav-group">
                    <a href="<?php echo ADMIN_URL; ?>/profile" class="nav-item <?php echo $current_page === 'profile' ? 'active' : ''; ?>">
                        <i class="fas fa-user"></i><span>My Profile</span>
                    </a>
                </div>

                <div class="nav-group sidebar-signout">
                    <form method="post" action="<?php echo ADMIN_URL; ?>/logout.php" class="logout-form">
                        <input type="hidden" name="csrf_test_name" value="<?php echo htmlspecialchars((string) (function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>">
                        <button type="submit" class="nav-item sidebar-signout-link">
                            <i class="fas fa-right-from-bracket"></i><span>Sign Out</span>
                        </button>
                    </form>
                </div>
            </div>
        </nav>

        <div class="sidebar-profile">
            <div class="profile-avatar">
                <span class="avatar-circle"><?php echo htmlspecialchars($adminInitial); ?></span>
                <span class="status-dot"></span>
            </div>
            <div class="profile-info">
                <div class="profile-name"><?php echo htmlspecialchars($adminName); ?></div>
                <div class="profile-email"><?php echo htmlspecialchars($adminEmail); ?></div>
            </div>
            <div class="profile-more-wrap">
                <button type="button" class="profile-more" id="profileMoreBtn" title="Account menu" aria-label="Account menu" aria-haspopup="true" aria-expanded="false">
                    <i class="fas fa-ellipsis-vertical"></i>
                </button>
                <div class="profile-more-menu" id="profileMoreMenu" role="menu" hidden>
                    <a href="<?php echo ADMIN_URL; ?>/profile" class="profile-menu-item" role="menuitem">
                        <i class="fas fa-user"></i><span>Profile</span>
                    </a>
                    <form method="post" action="<?php echo ADMIN_URL; ?>/logout.php" class="logout-form">
                        <input type="hidden" name="csrf_test_name" value="<?php echo htmlspecialchars((string) (function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>">
                        <button type="submit" class="profile-menu-item profile-menu-logout" role="menuitem">
                            <i class="fas fa-right-from-bracket"></i><span>Logout</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</aside>

<script>
// Rotate active dropdown arrow & scroll active menu item into view
(function() {
    function syncActiveSidebar() {
        document.querySelectorAll('.sidebar-nav .nav-item.has-dropdown.active').forEach(function(item) {
            var arrow = item.querySelector('.dropdown-arrow');
            if (arrow) arrow.style.transform = 'rotate(180deg)';
        });
        var activeNav = document.querySelector('.sidebar-nav .dropdown-content a.active-sub, .sidebar-nav .nav-item.active');
        if (activeNav && typeof activeNav.scrollIntoView === 'function') {
            activeNav.scrollIntoView({ block: 'nearest' });
        }
        var activeRail = document.querySelector('.sidebar-rail .rail-item.active');
        if (activeRail && typeof activeRail.scrollIntoView === 'function') {
            activeRail.scrollIntoView({ block: 'nearest' });
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', syncActiveSidebar);
    } else {
        syncActiveSidebar();
    }
})();
</script>

<script>
document.querySelectorAll('.has-dropdown').forEach(item => {
    item.addEventListener('click', function(e) {
        e.stopPropagation();
        const dropdown = this.nextElementSibling;
        const arrow = this.querySelector('.dropdown-arrow');

        // Is this a nested item?
        const isNested = this.classList.contains('nested');

        if (!isNested) {
            // Close other top-level dropdowns
            document.querySelectorAll('.sidebar-nav .nav-group > .dropdown-content').forEach(content => {
                if (content !== dropdown) {
                    content.style.display = 'none';
                    const prevArrow = content.previousElementSibling.querySelector('.dropdown-arrow');
                    if (prevArrow) prevArrow.style.transform = 'rotate(0deg)';
                }
            });
        }

        // Toggle current
        if (dropdown.style.display === 'block') {
            dropdown.style.display = 'none';
            if (arrow) arrow.style.transform = 'rotate(0deg)';
        } else {
            dropdown.style.display = 'block';
            if (arrow) arrow.style.transform = 'rotate(180deg)';
        }
    });
});
</script>

<script>
// Mobile sidebar toggle (works regardless of header.php inclusion)
(function() {
    function initMobileMenu() {
        const btn = document.getElementById('mobileMenuBtn');
        const sidebar = document.querySelector('.sidebar');
        if (!btn || !sidebar) return;

        // Avoid duplicate overlay
        if (document.getElementById('sidebarOverlay')) return;

        const overlay = document.createElement('div');
        overlay.id = 'sidebarOverlay';
        overlay.className = 'sidebar-overlay';
        document.body.appendChild(overlay);

        function openSidebar() {
            sidebar.classList.add('mobile-active');
            overlay.style.display = 'block';
            document.body.style.overflow = 'hidden';
        }
        function closeSidebar() {
            sidebar.classList.remove('mobile-active');
            overlay.style.display = 'none';
            document.body.style.overflow = '';
        }

        btn.addEventListener('click', function() {
            sidebar.classList.contains('mobile-active') ? closeSidebar() : openSidebar();
        });
        overlay.addEventListener('click', closeSidebar);
        sidebar.querySelectorAll('a').forEach(function(link) {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 768) closeSidebar();
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMobileMenu);
    } else {
        initMobileMenu();
    }
})();
</script>

<script>
// Sidebar collapse / expand toggle (persisted in localStorage)
(function() {
    var sidebar = document.getElementById('adminSidebar');
    var collapseBtn = document.getElementById('sidebarCollapseBtn');
    var expandBtn = document.getElementById('sidebarExpandBtn');
    if (!sidebar) return;

    function setCollapsed(collapsed) {
        sidebar.classList.toggle('sidebar-collapsed', collapsed);
        document.body.classList.toggle('sidebar-collapsed', collapsed);
        try { localStorage.setItem('nurSidebarCollapsed', collapsed ? '1' : '0'); } catch (e) {}
    }

    try {
        if (localStorage.getItem('nurSidebarCollapsed') === '1') setCollapsed(true);
    } catch (e) {}

    if (collapseBtn) collapseBtn.addEventListener('click', function() { setCollapsed(true); });
    if (expandBtn) expandBtn.addEventListener('click', function() { setCollapsed(false); });
})();
</script>

<script>
// Admin light / dark theme toggle (persisted in localStorage)
(function() {
    var KEY = 'nur_admin_theme';
    function getTheme() {
        try { return localStorage.getItem(KEY) === 'light' ? 'light' : 'dark'; } catch (e) { return 'dark'; }
    }
    function applyTheme(theme) {
        theme = theme === 'light' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', theme);
        try { localStorage.setItem(KEY, theme); } catch (e) {}
        var next = theme === 'dark' ? 'light' : 'dark';
        ['adminThemeToggle', 'adminThemeToggleRail'].forEach(function(id) {
            var btn = document.getElementById(id);
            if (!btn) return;
            btn.setAttribute('title', 'Switch to ' + next + ' mode');
            btn.setAttribute('aria-label', 'Switch to ' + next + ' mode');
        });
    }
    window.nurApplyAdminTheme = applyTheme;
    applyTheme(getTheme());
    function bind(id) {
        var btn = document.getElementById(id);
        if (btn) btn.addEventListener('click', function() { applyTheme(getTheme() === 'dark' ? 'light' : 'dark'); });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() { bind('adminThemeToggle'); bind('adminThemeToggleRail'); });
    } else {
        bind('adminThemeToggle'); bind('adminThemeToggleRail');
    }
})();
</script>

<script>
// Profile 3-dot menu (Profile / Logout)
(function() {
    var btn = document.getElementById('profileMoreBtn');
    var menu = document.getElementById('profileMoreMenu');
    if (!btn || !menu) return;
    function closeMenu() {
        menu.hidden = true;
        btn.setAttribute('aria-expanded', 'false');
    }
    btn.addEventListener('click', function(e) {
        e.stopPropagation();
        var willOpen = menu.hidden;
        menu.hidden = !willOpen;
        btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    });
    document.addEventListener('click', function(e) {
        if (!menu.hidden && !menu.contains(e.target) && !btn.contains(e.target)) closeMenu();
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && !menu.hidden) { closeMenu(); btn.focus(); }
    });
    menu.querySelectorAll('a').forEach(function(link) {
        link.addEventListener('click', closeMenu);
    });
})();
</script>