<?php
$u = is_array($user ?? null) ? $user : [];
$displayName = trim((string) ($u['full_name'] ?? ''));
if ($displayName === '') { $displayName = trim((string) ($u['username'] ?? 'User')); }
if ($displayName === '') { $displayName = 'User'; }
$displayEmail = trim((string) ($u['email'] ?? ''));
$initial = strtoupper(mb_substr($displayName, 0, 1));
$activeMenu = $activeMenu ?? 'dashboard';
$panelTitle = $panelTitle ?? 'User Panel';
$panelSubtitle = $panelSubtitle ?? '';
$siteName = (string) setting('site_name', 'NUR LAB');
$logoIcon = 'assets/images/logo-icon.png';
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= esc(csrf_hash(), 'attr') ?>">
    <title><?= $h($panelTitle) ?> - <?= $h($siteName) ?></title>
    <?php if ($favicon = setting('site_favicon')): ?>
    <link rel="icon" type="image/x-icon" href="<?= $h(media_url($favicon)) ?>">
    <?php endif ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script>
    (function() {
        try {
            var t = localStorage.getItem('nur_user_theme');
            document.documentElement.setAttribute('data-theme', t === 'light' ? 'light' : 'dark');
        } catch (e) {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
    })();
    </script>
    <link rel="stylesheet" href="<?= asset_url('assets/css/user-panel.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('assets/css/currency-switcher.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('assets/css/toast.css') ?>">
    <script src="<?= asset_url('assets/js/csrf.js') ?>"></script>
</head>
<body class="up-body">
<div class="mobile-topbar" id="mobileTopbar">
    <div class="mobile-topbar-left">
        <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Open Sidebar Menu">
            <i class="fas fa-bars"></i>
        </button>
        <span class="mobile-brand"><?= $h($siteName) ?></span>
    </div>
    <div class="mobile-topbar-right">
        <button type="button" class="panel-theme-btn" id="userThemeToggleMobile" title="Toggle light or dark mode" aria-label="Toggle light or dark mode">
            <i class="fas fa-sun theme-icon-sun"></i>
            <i class="fas fa-moon theme-icon-moon"></i>
        </button>
        <a href="<?= $h(site_url('/')) ?>" style="color: #8b8f98; font-size: 1rem; padding: 6px;" title="Visit Website">
            <i class="fas fa-globe"></i>
        </a>
    </div>
</div>

<aside class="sidebar" id="userSidebar">
    <div class="sidebar-rail">
        <a href="<?= $h(site_url('user/dashboard')) ?>" class="rail-logo" title="<?= $h($siteName) ?>">
            <img src="<?= $h(media_url($logoIcon)) ?>" alt="Logo">
        </a>
        <button type="button" class="rail-item rail-expand-btn" id="sidebarExpandBtn" title="Expand sidebar" aria-label="Expand sidebar">
            <i class="fas fa-angles-right"></i>
        </button>
        <nav class="rail-nav" aria-label="Quick navigation">
            <a href="<?= $h(site_url('user/dashboard')) ?>" class="rail-item <?= $activeMenu === 'dashboard' ? 'active' : '' ?>" title="Dashboard">
                <i class="fas fa-gauge-high"></i>
            </a>
            <a href="<?= $h(site_url('user/orders')) ?>" class="rail-item <?= $activeMenu === 'orders' ? 'active' : '' ?>" title="My Orders">
                <i class="fas fa-box"></i>
            </a>
            <a href="<?= $h(site_url('user/services')) ?>" class="rail-item <?= $activeMenu === 'services' ? 'active' : '' ?>" title="Services">
                <i class="fas fa-concierge-bell"></i>
            </a>
            <a href="<?= $h(site_url('user/resources')) ?>" class="rail-item <?= $activeMenu === 'resources' ? 'active' : '' ?>" title="Resources">
                <i class="fas fa-cubes"></i>
            </a>
            <a href="<?= $h(site_url('user/resource-orders')) ?>" class="rail-item <?= $activeMenu === 'resource-orders' ? 'active' : '' ?>" title="My Resource Orders">
                <i class="fas fa-receipt"></i>
            </a>
            <a href="<?= $h(site_url('user/tools')) ?>" class="rail-item <?= $activeMenu === 'tools' ? 'active' : '' ?>" title="Tools">
                <i class="fas fa-tools"></i>
            </a>
            <a href="<?= $h(site_url('user/saas-service')) ?>" class="rail-item <?= $activeMenu === 'saas-service' ? 'active' : '' ?>" title="SaaS Service">
                <i class="fas fa-rocket"></i>
            </a>
            <a href="<?= $h(site_url('user/subscriptions')) ?>" class="rail-item <?= $activeMenu === 'subscriptions' ? 'active' : '' ?>" title="Subscriptions">
                <i class="fas fa-layer-group"></i>
            </a>
            <a href="<?= $h(site_url('user/sms')) ?>" class="rail-item <?= $activeMenu === 'sms' ? 'active' : '' ?>" title="SMS Subscription">
                <i class="fas fa-comment-sms"></i>
            </a>
            <a href="<?= $h(site_url('user/passwords')) ?>" class="rail-item <?= $activeMenu === 'passwords' ? 'active' : '' ?>" title="Password Manager">
                <i class="fas fa-key"></i>
            </a>
            <a href="<?= $h(site_url('user/meetings')) ?>" class="rail-item <?= $activeMenu === 'meetings' ? 'active' : '' ?>" title="Live Meetings">
                <i class="fas fa-video"></i>
            </a>
            <a href="<?= $h(site_url('user/profile')) ?>" class="rail-item <?= $activeMenu === 'profile' ? 'active' : '' ?>" title="Profile Settings">
                <i class="fas fa-user"></i>
            </a>
        </nav>
        <div class="rail-bottom">
            <button type="button" class="rail-item" id="userThemeToggleRail" title="Toggle light or dark mode" aria-label="Toggle light or dark mode">
                <i class="fas fa-sun theme-icon-sun"></i>
                <i class="fas fa-moon theme-icon-moon"></i>
            </button>
            <a href="<?= $h(site_url('/')) ?>" target="_blank" class="rail-item" title="Visit Website">
                <i class="fas fa-globe"></i>
            </a>
            <form method="post" action="<?= $h(site_url('user/logout')) ?>" class="logout-form">
                <?= csrf_field() ?>
                <button type="submit" class="rail-item rail-logout" title="Sign Out" aria-label="Sign Out">
                    <i class="fas fa-right-from-bracket"></i>
                </button>
            </form>
            <a href="<?= $h(site_url('user/profile')) ?>" class="rail-avatar" title="<?= $h($displayName) ?>">
                <span class="avatar-circle"><?= $h($initial) ?></span>
                <span class="status-dot"></span>
            </a>
        </div>
    </div>

    <div class="sidebar-panel">
        <div class="panel-header">
            <span class="panel-title">User Panel</span>
            <div class="panel-header-actions">
                <button type="button" class="panel-theme-btn" id="userThemeToggle" title="Toggle light or dark mode" aria-label="Toggle light or dark mode">
                    <i class="fas fa-sun theme-icon-sun"></i>
                    <i class="fas fa-moon theme-icon-moon"></i>
                </button>
                <button type="button" class="panel-collapse-btn" id="sidebarCollapseBtn" title="Collapse sidebar" aria-label="Collapse sidebar">
                    <i class="fas fa-angles-left"></i>
                </button>
                <a href="<?= $h(site_url('user/dashboard')) ?>" class="panel-grid-btn" title="Dashboard">
                    <i class="fas fa-grip"></i>
                </a>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="<?= $h(site_url('user/dashboard')) ?>" class="nav-item <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
                <i class="fas fa-gauge-high"></i><span>Overview</span>
            </a>
            <a href="<?= $h(site_url('user/orders')) ?>" class="nav-item <?= $activeMenu === 'orders' ? 'active' : '' ?>">
                <i class="fas fa-box"></i><span>My Orders</span>
            </a>
            <div class="nav-group">
                <a href="<?= $h(site_url('user/services')) ?>" class="nav-item <?= $activeMenu === 'services' ? 'active' : '' ?>">
                    <i class="fas fa-concierge-bell"></i><span>Browse Services</span>
                </a>
            </div>
            <div class="nav-group">
                <a href="<?= $h(site_url('user/resources')) ?>" class="nav-item <?= $activeMenu === 'resources' ? 'active' : '' ?>">
                    <i class="fas fa-cubes"></i><span>Resources</span>
                </a>
            </div>
            <div class="nav-group">
                <a href="<?= $h(site_url('user/resource-orders')) ?>" class="nav-item <?= $activeMenu === 'resource-orders' ? 'active' : '' ?>">
                    <i class="fas fa-key"></i><span>My Resource Orders</span>
                </a>
            </div>
            <div class="nav-group">
                <a href="<?= $h(site_url('user/tools')) ?>" class="nav-item <?= $activeMenu === 'tools' ? 'active' : '' ?>">
                    <i class="fas fa-tools"></i><span>Free Tools</span>
                </a>
            </div>
            <div class="nav-group">
                <a href="<?= $h(site_url('user/saas-service')) ?>" class="nav-item <?= $activeMenu === 'saas-service' ? 'active' : '' ?>">
                    <i class="fas fa-rocket"></i><span>SaaS Service</span>
                </a>
            </div>
            <div class="nav-group">
                <a href="<?= $h(site_url('user/subscriptions')) ?>" class="nav-item <?= $activeMenu === 'subscriptions' ? 'active' : '' ?>">
                    <i class="fas fa-layer-group"></i><span>Subscriptions</span>
                </a>
            </div>
            <div class="nav-group">
                <a href="<?= $h(site_url('user/sms')) ?>" class="nav-item <?= $activeMenu === 'sms' ? 'active' : '' ?>">
                    <i class="fas fa-comment-sms"></i><span>SMS Subscription</span>
                </a>
            </div>
            <div class="nav-group">
                <a href="<?= $h(site_url('user/passwords')) ?>" class="nav-item <?= $activeMenu === 'passwords' ? 'active' : '' ?>">
                    <i class="fas fa-key"></i><span>Password Manager</span>
                </a>
            </div>
            <div class="nav-group">
                <a href="<?= $h(site_url('user/meetings')) ?>" class="nav-item <?= $activeMenu === 'meetings' ? 'active' : '' ?>">
                    <i class="fas fa-video"></i><span>Live Meetings</span>
                </a>
            </div>
            <div class="nav-group sidebar-settings has-submenu <?= $activeMenu === 'profile' ? 'open' : '' ?>">
                <button type="button" class="nav-item nav-toggle" aria-expanded="<?= $activeMenu === 'profile' ? 'true' : 'false' ?>">
                    <i class="fas fa-gear"></i><span>Settings</span>
                    <i class="fas fa-chevron-down nav-arrow"></i>
                </button>
                <div class="nav-submenu" <?= $activeMenu === 'profile' ? '' : 'hidden' ?>>
                    <a href="<?= $h(site_url('user/profile')) ?>" class="nav-subitem <?= $activeMenu === 'profile' ? 'active' : '' ?>">
                        <i class="fas fa-user"></i><span>Profile Settings</span>
                    </a>
                </div>
            </div>
            <div class="nav-group">
                <a href="<?= $h(site_url('/')) ?>" target="_blank" class="nav-item">
                    <i class="fas fa-globe"></i><span>Visit Website</span>
                </a>
            </div>
        </nav>

        <div class="sidebar-profile">
            <div class="profile-avatar">
                <span class="avatar-circle"><?= $h($initial) ?></span>
                <span class="status-dot"></span>
            </div>
            <div class="profile-info">
                <div class="profile-name"><?= $h($displayName) ?></div>
                <div class="profile-email"><?= $h($displayEmail) ?></div>
            </div>
            <div class="profile-more-wrap">
                <button type="button" class="profile-more" id="profileMoreBtn" title="Account menu" aria-label="Account menu" aria-haspopup="true" aria-expanded="false">
                    <i class="fas fa-ellipsis-vertical"></i>
                </button>
                <div class="profile-more-menu" id="profileMoreMenu" role="menu" hidden>
                    <a href="<?= $h(site_url('user/profile')) ?>" class="profile-menu-item" role="menuitem">
                        <i class="fas fa-user"></i><span>Profile</span>
                    </a>
                    <form method="post" action="<?= $h(site_url('user/logout')) ?>" class="logout-form">
                        <?= csrf_field() ?>
                        <button type="submit" class="profile-menu-item profile-menu-logout" role="menuitem">
                            <i class="fas fa-right-from-bracket"></i><span>Logout</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</aside>

<main class="main-content">
    <div class="up-header">
        <div>
            <h1><?= $h($panelTitle) ?></h1>
            <?php if ($panelSubtitle !== ''): ?><p><?= $h($panelSubtitle) ?></p><?php endif ?>
        </div>
        <div class="up-header-actions">
            <?= $this->include('partials/currency_switcher') ?>
        </div>
    </div>

    <?= $content ?>
</main>

<script>
// Mobile sidebar toggle
(function() {
    var btn = document.getElementById('mobileMenuBtn');
    var sidebar = document.getElementById('userSidebar');
    if (!btn || !sidebar) return;
    var overlay = document.createElement('div');
    overlay.id = 'sidebarOverlay';
    overlay.className = 'sidebar-overlay';
    document.body.appendChild(overlay);
    function openSidebar() { sidebar.classList.add('mobile-active'); overlay.style.display = 'block'; document.body.style.overflow = 'hidden'; }
    function closeSidebar() { sidebar.classList.remove('mobile-active'); overlay.style.display = 'none'; document.body.style.overflow = ''; }
    btn.addEventListener('click', function() { sidebar.classList.contains('mobile-active') ? closeSidebar() : openSidebar(); });
    overlay.addEventListener('click', closeSidebar);
    sidebar.querySelectorAll('a').forEach(function(link) {
        link.addEventListener('click', function() { if (window.innerWidth <= 768) closeSidebar(); });
    });
})();

// Sidebar collapse / expand toggle (persisted in localStorage)
(function() {
    var sidebar = document.getElementById('userSidebar');
    var collapseBtn = document.getElementById('sidebarCollapseBtn');
    var expandBtn = document.getElementById('sidebarExpandBtn');
    if (!sidebar) return;
    function setCollapsed(collapsed) {
        sidebar.classList.toggle('sidebar-collapsed', collapsed);
        document.body.classList.toggle('sidebar-collapsed', collapsed);
        try { localStorage.setItem('nurUserSidebarCollapsed', collapsed ? '1' : '0'); } catch (e) {}
    }
    try { if (localStorage.getItem('nurUserSidebarCollapsed') === '1') setCollapsed(true); } catch (e) {}
    if (collapseBtn) collapseBtn.addEventListener('click', function() { setCollapsed(true); });
    if (expandBtn) expandBtn.addEventListener('click', function() { setCollapsed(false); });
})();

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

// Settings submenu toggle
(function() {
    document.querySelectorAll('.sidebar-nav .has-submenu > .nav-toggle').forEach(function(toggle) {
        toggle.addEventListener('click', function() {
            var group = toggle.closest('.has-submenu');
            var submenu = group ? group.querySelector('.nav-submenu') : null;
            if (!submenu) return;
            var willOpen = submenu.hidden;
            submenu.hidden = !willOpen;
            group.classList.toggle('open', willOpen);
            toggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        });
    });
})();

// Scroll active sidebar item into view
(function() {
    function scrollActive() {
        var activeNav = document.querySelector('.sidebar-nav .nav-subitem.active, .sidebar-nav .nav-item.active');
        if (activeNav && typeof activeNav.scrollIntoView === 'function') {
            activeNav.scrollIntoView({ block: 'nearest' });
        }
        var activeRail = document.querySelector('.sidebar-rail .rail-item.active');
        if (activeRail && typeof activeRail.scrollIntoView === 'function') {
            activeRail.scrollIntoView({ block: 'nearest' });
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', scrollActive);
    } else {
        scrollActive();
    }
})();

// User Panel light / dark theme toggle (persisted in localStorage)
(function() {
    var KEY = 'nur_user_theme';
    function getTheme() {
        try { return localStorage.getItem(KEY) === 'light' ? 'light' : 'dark'; } catch (e) { return 'dark'; }
    }
    function applyTheme(theme) {
        theme = theme === 'light' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', theme);
        try { localStorage.setItem(KEY, theme); } catch (e) {}
        var next = theme === 'dark' ? 'light' : 'dark';
        ['userThemeToggle', 'userThemeToggleRail', 'userThemeToggleMobile'].forEach(function(id) {
            var btn = document.getElementById(id);
            if (!btn) return;
            btn.setAttribute('title', 'Switch to ' + next + ' mode');
            btn.setAttribute('aria-label', 'Switch to ' + next + ' mode');
        });
    }
    window.nurApplyUserTheme = applyTheme;
    applyTheme(getTheme());
    function bind(id) {
        var btn = document.getElementById(id);
        if (btn) btn.addEventListener('click', function() { applyTheme(getTheme() === 'dark' ? 'light' : 'dark'); });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            bind('userThemeToggle');
            bind('userThemeToggleRail');
            bind('userThemeToggleMobile');
        });
    } else {
        bind('userThemeToggle');
        bind('userThemeToggleRail');
        bind('userThemeToggleMobile');
    }
})();
</script>
<?php $this->setData(['chatArea' => 'user']); ?>
<?= $this->include('partials/chat_widget') ?>
<script>
window.NUR_CURRENCY = <?= json_encode([
    'apiUrl' => site_url('api/currency'),
    'page'   => 'user_panel',
], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
</script>
<script src="<?= asset_url('assets/js/currency.js') ?>" defer></script>
<script src="<?= asset_url('assets/js/toast.js') ?>"></script>
</body>
</html>