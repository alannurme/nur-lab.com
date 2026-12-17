<?php
$currentSection = $currentSection ?? 'dashboard';
$isGroup = static fn (array $items): bool => in_array($currentSection, $items, true);
?>
<div class="mobile-topbar" id="mobileTopbar">
    <div class="mobile-topbar-left">
        <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Open Sidebar Menu">
            <i class="fas fa-bars"></i>
        </button>
        <span class="mobile-brand">
            <?php if ($logo = setting('site_logo')): ?>
                <img src="<?= esc(media_url($logo), 'attr') ?>" alt="Logo" style="height: 28px;">
            <?php else: ?>
                NUR<span style="color: var(--primary);">LAB</span>
            <?php endif ?>
        </span>
    </div>
    <div class="mobile-topbar-right">
        <a href="<?= site_url('/') ?>" target="_blank" style="color: var(--text-muted); font-size: 1rem; padding: 6px;">
            <i class="fas fa-globe"></i>
        </a>
    </div>
</div>

<div class="sidebar">
    <div class="sidebar-logo">
        <a href="<?= site_url('admin/dashboard') ?>">
            <?php if ($logo = setting('site_logo')): ?>
                <img src="<?= esc(media_url($logo), 'attr') ?>" alt="<?= esc(setting('site_name', 'NUR LAB'), 'attr') ?>" style="height: 40px;">
            <?php else: ?>
                <h2 style="color: #fff; margin: 0; font-size: 1.5rem;">NUR<span style="color: var(--primary);">LAB</span></h2>
            <?php endif ?>
        </a>
    </div>
    <nav class="sidebar-nav">
        <a href="<?= site_url('admin/dashboard') ?>" class="nav-item <?= $currentSection === 'dashboard' ? 'active' : '' ?>">
            <i class="fas fa-gauge-high"></i><span>Dashboard</span>
        </a>

        <a href="<?= site_url('/') ?>" target="_blank" class="nav-item">
            <i class="fas fa-globe" style="color: var(--primary);"></i><span>Visit Website</span>
        </a>

        <div class="nav-group">
            <div class="nav-item has-dropdown <?= $currentSection === 'users' ? 'active' : '' ?>">
                <i class="fas fa-user-group"></i><span>Users Manage</span>
                <i class="fas fa-chevron-down dropdown-arrow"></i>
            </div>
            <div class="dropdown-content" <?= $currentSection === 'users' ? 'style="display: block;"' : '' ?>>
                <a href="<?= site_url('admin/section/users') ?>">Users List</a>
            </div>
        </div>

        <div class="nav-group">
            <div class="nav-item has-dropdown <?= $isGroup(['services', 'service_categories']) ? 'active' : '' ?>">
                <i class="fas fa-concierge-bell"></i><span>Services</span>
                <i class="fas fa-chevron-down dropdown-arrow"></i>
            </div>
            <div class="dropdown-content" <?= $isGroup(['services', 'service_categories']) ? 'style="display: block;"' : '' ?>>
                <a href="<?= site_url('admin/section/services') ?>">All Services</a>
                <a href="<?= site_url('admin/section/service_categories') ?>">Service Categories</a>
            </div>
        </div>

        <div class="nav-group">
            <div class="nav-item has-dropdown <?= $isGroup(['tools', 'tool_categories']) ? 'active' : '' ?>">
                <i class="fas fa-tools"></i><span>Tools Manager</span>
                <i class="fas fa-chevron-down dropdown-arrow"></i>
            </div>
            <div class="dropdown-content" <?= $isGroup(['tools', 'tool_categories']) ? 'style="display: block;"' : '' ?>>
                <a href="<?= site_url('admin/section/tools') ?>">All Tools</a>
                <a href="<?= site_url('admin/section/tool_categories') ?>">Tool Categories</a>
            </div>
        </div>

        <div class="nav-group">
            <div class="nav-item has-dropdown <?= $isGroup(['menus', 'hero_slides', 'seo_configs', 'settings']) ? 'active' : '' ?>">
                <i class="fas fa-paint-brush"></i><span>Appearance</span>
                <i class="fas fa-chevron-down dropdown-arrow"></i>
            </div>
            <div class="dropdown-content" <?= $isGroup(['menus', 'hero_slides', 'seo_configs', 'settings']) ? 'style="display: block;"' : '' ?>>
                <a href="<?= site_url('admin/section/menus') ?>">Menus</a>
                <a href="<?= site_url('admin/section/hero_slides') ?>">Hero Section</a>
                <a href="<?= site_url('admin/section/seo_configs') ?>">Site SEO</a>
            </div>
        </div>

        <div class="nav-group">
            <a href="<?= site_url('admin/section/team_members') ?>" class="nav-item <?= $currentSection === 'team_members' ? 'active' : '' ?>">
                <i class="fas fa-users"></i><span>Team Members</span>
            </a>
        </div>

        <div class="nav-group">
            <a href="<?= site_url('admin/section/testimonials') ?>" class="nav-item <?= $currentSection === 'testimonials' ? 'active' : '' ?>">
                <i class="fas fa-quote-left"></i><span>Testimonials</span>
            </a>
        </div>

        <div class="nav-group">
            <a href="<?= site_url('admin/section/service_orders') ?>" class="nav-item <?= $currentSection === 'service_orders' ? 'active' : '' ?>">
                <i class="fas fa-shopping-cart"></i><span>Service Orders</span>
            </a>
        </div>

        <div class="nav-group">
            <a href="<?= site_url('admin/section/agreements') ?>" class="nav-item <?= $currentSection === 'agreements' ? 'active' : '' ?>">
                <i class="fas fa-file-signature"></i><span>Agreements</span>
            </a>
        </div>

        <div class="nav-group">
            <a href="<?= site_url('admin/section/dynamic_pages') ?>" class="nav-item <?= $currentSection === 'dynamic_pages' ? 'active' : '' ?>">
                <i class="fas fa-layer-group"></i><span>Pages Manage</span>
            </a>
        </div>

        <div class="nav-group">
            <a href="<?= site_url('admin/section/blogs') ?>" class="nav-item <?= $currentSection === 'blogs' ? 'active' : '' ?>">
                <i class="fas fa-feather-pointed"></i><span>Blogs</span>
            </a>
        </div>

        <div class="nav-group">
            <a href="<?= site_url('admin/section/notes') ?>" class="nav-item <?= $currentSection === 'notes' ? 'active' : '' ?>">
                <i class="fas fa-clipboard"></i><span>Notes</span>
            </a>
        </div>

        <div class="nav-group">
            <a href="<?= site_url('admin/section/configured_drives') ?>" class="nav-item <?= $currentSection === 'configured_drives' ? 'active' : '' ?>">
                <i class="fas fa-hard-drive"></i><span>Drive</span>
            </a>
        </div>

        <div class="nav-group">
            <div class="nav-item has-dropdown <?= $isGroup(['settings', 'login_logs']) ? 'active' : '' ?>">
                <i class="fas fa-gears"></i><span>Settings</span>
                <i class="fas fa-chevron-down dropdown-arrow"></i>
            </div>
            <div class="dropdown-content" <?= $isGroup(['settings', 'login_logs']) ? 'style="display: block;"' : '' ?>>
                <a href="<?= site_url('admin/section/settings') ?>">General Settings</a>
                <a href="<?= site_url('admin/section/login_logs') ?>">Security Monitor</a>
            </div>
        </div>

        <div class="nav-group mt-4" style="border-top: 1px solid rgba(255,255,255,0.05); padding-top: 1.5rem;">
            <a href="<?= site_url('admin/logout') ?>" class="nav-item" style="color: #f87171;">
                <i class="fas fa-right-from-bracket"></i><span>Sign Out</span>
            </a>
        </div>
    </nav>
</div>

<script>
document.querySelectorAll('.has-dropdown').forEach(item => {
    item.addEventListener('click', function (e) {
        e.stopPropagation();
        const dropdown = this.nextElementSibling;
        const arrow = this.querySelector('.dropdown-arrow');
        const isNested = this.classList.contains('nested');
        if (!isNested) {
            document.querySelectorAll('.sidebar-nav > .nav-group > .dropdown-content').forEach(content => {
                if (content !== dropdown) {
                    content.style.display = 'none';
                    const prevArrow = content.previousElementSibling.querySelector('.dropdown-arrow');
                    if (prevArrow) prevArrow.style.transform = 'rotate(0deg)';
                }
            });
        }
        if (dropdown.style.display === 'block') {
            dropdown.style.display = 'none';
            if (arrow) arrow.style.transform = 'rotate(0deg)';
        } else {
            dropdown.style.display = 'block';
            if (arrow) arrow.style.transform = 'rotate(180deg)';
        }
    });
});

(function () {
    function initMobileMenu() {
        const btn = document.getElementById('mobileMenuBtn');
        const sidebar = document.querySelector('.sidebar');
        if (!btn || !sidebar || document.getElementById('sidebarOverlay')) return;
        const overlay = document.createElement('div');
        overlay.id = 'sidebarOverlay';
        overlay.className = 'sidebar-overlay';
        document.body.appendChild(overlay);
        const closeSidebar = () => {
            sidebar.classList.remove('mobile-active');
            overlay.style.display = 'none';
            document.body.style.overflow = '';
        };
        btn.addEventListener('click', () => {
            if (sidebar.classList.contains('mobile-active')) closeSidebar();
            else {
                sidebar.classList.add('mobile-active');
                overlay.style.display = 'block';
                document.body.style.overflow = 'hidden';
            }
        });
        overlay.addEventListener('click', closeSidebar);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initMobileMenu);
    else initMobileMenu();
})();
</script>
