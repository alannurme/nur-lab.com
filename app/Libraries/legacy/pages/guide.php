<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

$page = 'guide';
$page_title = 'Admin System Guide';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    <div class="admin-header reveal">
        <div>
            <h1>Admin System Guide</h1>
            <p>Understand how to manage your premium business platform.</p>
        </div>
    </div>

    <div class="guide-grid">
        <!-- Dashboard Section -->
        <div class="admin-card glass reveal">
            <div class="guide-icon"><i class="fas fa-gauge-high"></i></div>
            <h3>Dashboard</h3>
            <p>An overview of your entire system. View key metrics like total users, sales, and active services at a glance.</p>
        </div>

        <!-- User Management -->
        <div class="admin-card glass reveal">
            <div class="guide-icon"><i class="fas fa-user-group"></i></div>
            <h3>User Management</h3>
            <p>Manage your customers and staff. You can add new users, edit profile details, and control access permissions.</p>
        </div>

        <!-- E-commerce -->
        <div class="admin-card glass reveal">
            <div class="guide-icon"><i class="fas fa-shopping-cart"></i></div>
            <h3>Products & Orders</h3>
            <p>The "Shop" engine. Add physical or digital products, manage stock levels, and process customer orders from start to finish.</p>
        </div>

        <!-- Services -->
        <div class="admin-card glass reveal">
            <div class="guide-icon"><i class="fas fa-briefcase"></i></div>
            <h3>Services</h3>
            <p>Define what your business offers. Create service categories and detailed service pages that appear in the frontend mega menu.</p>
        </div>

        <!-- Blogs -->
        <div class="admin-card glass reveal">
            <div class="guide-icon"><i class="fas fa-blog"></i></div>
            <h3>Blogs & News</h3>
            <p>Publish updates, industry insights, or news. Blogs help with SEO and keep your audience engaged.</p>
        </div>

        <!-- Media Gallery -->
        <div class="admin-card glass reveal">
            <div class="guide-icon"><i class="fas fa-images"></i></div>
            <h3>Media Gallery</h3>
            <p>Manage your visual assets. Upload images and videos for your portfolio, case studies, or page sections.</p>
        </div>

        <!-- Case Studies -->
        <div class="admin-card glass reveal">
            <div class="guide-icon"><i class="fas fa-folder-open"></i></div>
            <h3>Case Studies</h3>
            <p>Showcase your success stories. Create detailed reports of past projects to build trust with new clients.</p>
        </div>

        <!-- Settings -->
        <div class="admin-card glass reveal">
            <div class="guide-icon"><i class="fas fa-gears"></i></div>
            <h3>General Settings</h3>
            <p>The brain of the site. Update your site name, logo, social links, SEO tags, and email configuration (SMTP).</p>
        </div>

        <!-- Appearance -->
        <div class="admin-card glass reveal">
            <div class="guide-icon"><i class="fas fa-palette"></i></div>
            <h3>Appearance</h3>
            <p>Customize the look and feel. Change colors, fonts, and layout options without touching any code.</p>
        </div>
    </div>
</div>

<style>
.guide-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 2rem;
    margin-top: 2rem;
}

.guide-icon {
    width: 60px;
    height: 60px;
    background: rgba(var(--primary-rgb), 0.1);
    border: 1px solid var(--primary);
    border-radius: var(--radius-md);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: var(--primary);
    margin-bottom: 1.5rem;
}

.admin-card h3 {
    margin-bottom: 1rem;
    color: var(--text-main);
}

.admin-card p {
    color: var(--text-muted);
    font-size: 0.95rem;
    line-height: 1.6;
}
</style>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
