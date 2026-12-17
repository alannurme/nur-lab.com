<?php
/**
 * Header partial - ported 1:1 from legacy includes/header.php.
 */
$serviceModel = new \App\Models\ServiceModel();
$toolModel    = new \App\Models\ToolModel();

$allServices       = $serviceModel->active(100);
$serviceCategories = \App\Models\CategoryModel::serviceCategories();
$allTools          = $toolModel->active(100);
$toolCategories    = \App\Models\CategoryModel::toolCategories();

$db       = db_connect();
$mainMenu = $db->table('menus')->where('location', 'main_menu')->get()->getRowArray();
$menuTree = [];

if ($mainMenu) {
    $menuItems = $db->table('menu_items')
        ->where('menu_id', $mainMenu['id'])
        ->orderBy('display_order', 'ASC')
        ->get()
        ->getResultArray();

    $buildTree = static function (array $elements, int $parentId = 0) use (&$buildTree): array {
        $branch = [];
        foreach ($elements as $element) {
            if ((int) $element['parent_id'] === $parentId) {
                $children = $buildTree($elements, (int) $element['id']);
                if ($children !== []) {
                    $element['children'] = $children;
                }
                $branch[] = $element;
            }
        }
        return $branch;
    };

    $menuTree = $buildTree($menuItems);
}

$resolveMenuUrl = static function (?string $raw): string {
    $raw = trim((string) $raw);
    if ($raw === '' || $raw === '#') {
        return '#';
    }
    if (preg_match('#^(https?:)?//#i', $raw) || str_starts_with($raw, 'www')) {
        return $raw;
    }
    $clean = ltrim($raw, '/');
    if ($clean === 'index.php') {
        return site_url('/');
    }
    $clean = preg_replace('#\.php$#', '', $clean);
    return site_url($clean);
};

$serviceLink = static function (array $s): array {
    if (! empty($s['external_url'])) {
        return ['url' => $s['external_url'], 'target' => ' target="_blank" rel="noopener"'];
    }
    return ['url' => site_url('pages/service/' . ($s['slug'] ?: $s['id'])), 'target' => ''];
};

$toolLink = static function (array $t): array {
    if (! empty($t['external_url'])) {
        return ['url' => $t['external_url'], 'target' => ' target="_blank" rel="noopener"'];
    }
    return ['url' => site_url('pages/tool/' . ($t['slug'] ?: $t['id'])), 'target' => ''];
};
?>
<header class="main-header glass">
    <?php if (setting('top_bar_active') == '1'): ?>
    <div class="top-bar">
        <div class="container d-flex justify-content-between align-items-center h-100">
            <div class="top-info d-flex gap-4">
                <?php if ($phone = setting('top_bar_phone')): ?>
                    <a href="tel:<?= esc($phone, 'attr') ?>"><i class="fas fa-phone"></i> <?= esc($phone) ?></a>
                <?php endif ?>
                <?php if ($email = setting('top_bar_email')): ?>
                    <a href="mailto:<?= esc($email, 'attr') ?>"><i class="fas fa-envelope"></i> <?= esc($email) ?></a>
                <?php endif ?>
                <?php if ($text = setting('top_bar_text')): ?>
                    <span class="top-text d-none d-md-inline ms-2 text-white-50 opacity-50"><?= esc($text) ?></span>
                <?php endif ?>
            </div>
            <div class="top-right d-flex align-items-center gap-3">
                <div class="top-social d-flex gap-3 me-3 border-end pe-3 border-white-10">
                    <?php if ($fb = setting('top_bar_fb')): ?>
                        <a href="<?= esc($fb, 'attr') ?>" target="_blank" rel="noopener"><i class="fab fa-facebook-f"></i></a>
                    <?php endif ?>
                    <?php if ($ig = setting('top_bar_ig')): ?>
                        <a href="<?= esc($ig, 'attr') ?>" target="_blank" rel="noopener"><i class="fab fa-instagram"></i></a>
                    <?php endif ?>
                    <?php if ($wa = setting('top_bar_wa')): ?>
                        <a href="https://wa.me/<?= esc(preg_replace('/[^0-9]/', '', (string) $wa), 'attr') ?>" target="_blank" rel="noopener"><i class="fab fa-whatsapp"></i></a>
                    <?php endif ?>
                </div>
                <div class="top-actions d-flex align-items-center gap-2">
                    <?php if (setting('header_cta_active', '0') === '1'): ?>
                        <a href="<?= esc(setting('header_cta_url', '#'), 'attr') ?>" class="top-admin-btn">
                            <?= esc(setting('header_cta_text', 'Get Started')) ?>
                        </a>
                    <?php endif ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif ?>

    <div class="container header-container">
        <a href="<?= site_url('/') ?>" class="logo">
            <?php if ($logo = setting('site_logo')): ?>
                <img src="<?= esc(media_url($logo), 'attr') ?>" alt="<?= esc(setting('site_name', 'NUR LAB'), 'attr') ?>" style="height: 40px; width: auto; object-fit: contain;">
            <?php else: ?>
                <h2><?= esc(setting('site_name', 'NUR LAB')) ?></h2>
            <?php endif ?>
        </a>

        <nav class="desktop-menu">
            <?php if ($menuTree !== []): ?>
                <?php foreach ($menuTree as $item): ?>
                    <?php
                    $titleLower = strtolower((string) $item['title']);
                    $isActive   = (isset($page) && $page === $titleLower) ? 'active' : '';
                    $url        = $resolveMenuUrl($item['url'] ?? '#');
                    $target     = $item['target'] ?? '_self';
                    ?>
                    <?php if ($titleLower === 'services'): ?>
                        <div class="mega-menu-trigger">
                            <a href="<?= esc($url, 'attr') ?>" class="<?= $isActive ?>">
                                <?= esc($item['title']) ?> <i class="fas fa-chevron-down" style="font-size: 0.7em; margin-left: 5px;"></i>
                            </a>
                            <div class="mega-menu-content">
                                <div class="mega-sidebar">
                                    <?php foreach ($serviceCategories as $index => $cat): ?>
                                        <div class="mega-cat-item <?= $index === 0 ? 'active' : '' ?>" data-target="svc-<?= md5((string) $cat['name']) ?>">
                                            <i class="<?= esc(fa_icon($cat['icon'] ?? '', 'fas fa-arrow-right'), 'attr') ?>"></i>
                                            <?= esc($cat['name']) ?>
                                        </div>
                                    <?php endforeach ?>
                                </div>
                                <div class="mega-main-container" style="flex: 1;">
                                    <?php foreach ($serviceCategories as $index => $cat): ?>
                                        <div class="mega-main <?= $index === 0 ? 'active' : '' ?>" id="svc-<?= md5((string) $cat['name']) ?>">
                                            <h4 style="color: var(--primary); margin-bottom: 2rem; border-bottom: 2px solid rgba(var(--primary-rgb), 0.2); padding-bottom: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px;">
                                                <i class="fas fa-briefcase me-2"></i> <?= esc($cat['name']) ?> Solutions
                                            </h4>
                                            <div class="mega-links" style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 15px;">
                                                <?php
                                                $catServices = array_filter($allServices, static fn ($s) => ($s['category'] ?? '') === $cat['name']);
                                                foreach ($catServices as $s):
                                                    $lnk = $serviceLink($s);
                                                ?>
                                                    <a href="<?= esc($lnk['url'], 'attr') ?>"<?= $lnk['target'] ?> style="display: flex; flex-direction: column; align-items: center; text-align: center; gap: 8px; padding: 12px 5px; border-radius: 12px; background: rgba(255,255,255,0.03); transition: all 0.3s; border: 1px solid rgba(255,255,255,0.05); height: 100%;">
                                                        <i class="<?= esc(fa_icon($s['icon'] ?? '', 'fas fa-check'), 'attr') ?>" style="font-size: 1.2rem; color: var(--primary);"></i>
                                                        <span style="font-size: 0.75rem; font-weight: 600; line-height: 1.2;"><?= esc($s['title']) ?></span>
                                                    </a>
                                                <?php endforeach ?>
                                            </div>
                                        </div>
                                    <?php endforeach ?>
                                </div>
                            </div>
                        </div>
                    <?php elseif ($titleLower === 'tools'): ?>
                        <div class="mega-menu-trigger">
                            <a href="<?= esc($url, 'attr') ?>" class="<?= $isActive ?>">
                                <?= esc($item['title']) ?> <i class="fas fa-chevron-down" style="font-size: 0.7em; margin-left: 5px;"></i>
                            </a>
                            <div class="mega-menu-content">
                                <div class="mega-sidebar">
                                    <?php foreach ($toolCategories as $index => $cat): ?>
                                        <div class="mega-cat-item <?= $index === 0 ? 'active' : '' ?>" data-target="tool-<?= md5((string) $cat['name']) ?>">
                                            <i class="<?= esc(fa_icon($cat['icon'] ?? '', 'fas fa-arrow-right'), 'attr') ?>"></i>
                                            <?= esc($cat['name']) ?>
                                        </div>
                                    <?php endforeach ?>
                                </div>
                                <div class="mega-main-container" style="flex: 1;">
                                    <?php foreach ($toolCategories as $index => $cat): ?>
                                        <div class="mega-main <?= $index === 0 ? 'active' : '' ?>" id="tool-<?= md5((string) $cat['name']) ?>">
                                            <h4 style="color: var(--primary); margin-bottom: 2rem; border-bottom: 2px solid rgba(var(--primary-rgb), 0.2); padding-bottom: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px;">
                                                <i class="fas fa-layer-group me-2"></i> <?= esc($cat['name']) ?>
                                            </h4>
                                            <div class="mega-links" style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 15px;">
                                                <?php
                                                $catTools = array_filter($allTools, static fn ($t) => ($t['category'] ?? '') === $cat['name']);
                                                foreach ($catTools as $t):
                                                    $lnk = $toolLink($t);
                                                ?>
                                                    <a href="<?= esc($lnk['url'], 'attr') ?>"<?= $lnk['target'] ?> style="display: flex; flex-direction: column; align-items: center; text-align: center; gap: 8px; padding: 12px 5px; border-radius: 12px; background: rgba(255,255,255,0.03); transition: all 0.3s; border: 1px solid rgba(255,255,255,0.05); height: 100%;">
                                                        <i class="<?= esc(fa_icon($t['icon'] ?? '', 'fas fa-tools'), 'attr') ?>" style="font-size: 1.2rem; color: var(--primary);"></i>
                                                        <span style="font-size: 0.75rem; font-weight: 600; line-height: 1.2;"><?= esc($t['title']) ?></span>
                                                    </a>
                                                <?php endforeach ?>
                                            </div>
                                        </div>
                                    <?php endforeach ?>
                                </div>
                            </div>
                        </div>
                    <?php elseif (! empty($item['children'])): ?>
                        <div class="dropdown-trigger" style="position: relative; display: flex; align-items: center;">
                            <a href="<?= esc($url, 'attr') ?>" class="<?= $isActive ?>"><?= esc($item['title']) ?> <i class="fas fa-chevron-down" style="font-size: 0.7em; margin-left: 5px;"></i></a>
                            <div class="dropdown-menu glass" style="position: absolute; top: 100%; left: 0; min-width: 200px; display: none; flex-direction: column; background: var(--bg-card); border: 1px solid var(--glass-border); border-radius: 8px; padding: 0.5rem; box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
                                <?php foreach ($item['children'] as $child): ?>
                                    <a href="<?= esc($resolveMenuUrl($child['url'] ?? '#'), 'attr') ?>" style="padding: 0.5rem 1rem; color: var(--text-muted); display: block;"><?= esc($child['title']) ?></a>
                                <?php endforeach ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="<?= esc($url, 'attr') ?>" target="<?= esc($target, 'attr') ?>" class="<?= $isActive ?>"><?= esc($item['title']) ?></a>
                    <?php endif ?>
                <?php endforeach ?>
            <?php else: ?>
                <a href="<?= site_url('/') ?>" class="<?= (! isset($page) || $page === 'home') ? 'active' : '' ?>">Home</a>
                <a href="<?= site_url('pages/services') ?>">Services</a>
                <a href="<?= site_url('pages/blogs') ?>">Blogs</a>
                <a href="<?= site_url('pages/tools') ?>">Tools</a>
            <?php endif ?>
        </nav>

        <div class="header-actions">
            <button class="mobile-toggle" id="mobileMenuToggle" aria-label="Toggle navigation">
                <span></span>
                <span></span>
            </button>
        </div>
    </div>
</header>

<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.mega-cat-item').forEach(item => {
        item.addEventListener('mouseenter', function () {
            const targetId = this.dataset.target;
            const parent = this.closest('.mega-menu-content');
            if (!parent) return;
            parent.querySelectorAll('.mega-cat-item').forEach(i => i.classList.remove('active'));
            this.classList.add('active');
            parent.querySelectorAll('.mega-main').forEach(p => p.classList.remove('active'));
            const targetPanel = document.getElementById(targetId);
            if (targetPanel) targetPanel.classList.add('active');
        });
    });
});
</script>

<div class="cursor-follower"></div>

<!-- Mobile Menu -->
<div class="mobile-menu" id="mobileMenu">
    <div class="mobile-profile-header">
        <div class="mobile-logo-container">
            <?php if ($logo = setting('site_logo')): ?>
                <img src="<?= esc(media_url($logo), 'attr') ?>" alt="<?= esc(setting('site_name', 'NUR LAB'), 'attr') ?>">
            <?php endif ?>
        </div>
        <button class="close-btn" id="mobileMenuClose"><i class="fas fa-times"></i></button>
    </div>

    <nav>
        <a href="<?= site_url('/') ?>"><i class="fas fa-home" style="margin-right: 12px; width: 20px; color: var(--primary);"></i>Home</a>
        <div class="mobile-dropdown">
            <button class="mobile-dropdown-toggle">
                <span><i class="fas fa-briefcase" style="margin-right: 12px; width: 20px; color: var(--primary);"></i>Services</span> <i class="fas fa-chevron-down"></i>
            </button>
            <div class="mobile-dropdown-menu">
                <?php foreach ($serviceCategories as $cat): ?>
                    <div class="mobile-sub-cat-group">
                        <span class="mobile-sub-cat-title"><i class="<?= esc(fa_icon($cat['icon'] ?? '', 'fas fa-layer-group'), 'attr') ?>"></i> <?= esc($cat['name']) ?></span>
                        <?php
                        $catServices = array_filter($allServices, static fn ($s) => ($s['category'] ?? '') === $cat['name']);
                        foreach ($catServices as $s):
                            $lnk = $serviceLink($s);
                        ?>
                            <a href="<?= esc($lnk['url'], 'attr') ?>"<?= $lnk['target'] ?> class="mobile-sub-link"><i class="<?= esc(fa_icon($s['icon'] ?? '', 'fas fa-check'), 'attr') ?>"></i> <?= esc($s['title']) ?></a>
                        <?php endforeach ?>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
        <a href="<?= site_url('pages/blogs') ?>"><i class="fas fa-newspaper" style="margin-right: 12px; width: 20px; color: var(--primary);"></i>Blogs</a>
        <div class="mobile-dropdown">
            <button class="mobile-dropdown-toggle">
                <span><i class="fas fa-tools" style="margin-right: 12px; width: 20px; color: var(--primary);"></i>Tools</span> <i class="fas fa-chevron-down"></i>
            </button>
            <div class="mobile-dropdown-menu">
                <?php foreach ($toolCategories as $cat): ?>
                    <div class="mobile-sub-cat-group">
                        <span class="mobile-sub-cat-title"><i class="<?= esc(fa_icon($cat['icon'] ?? '', 'fas fa-tools'), 'attr') ?>"></i> <?= esc($cat['name']) ?></span>
                        <?php
                        $catTools = array_filter($allTools, static fn ($t) => ($t['category'] ?? '') === $cat['name']);
                        foreach ($catTools as $t):
                            $lnk = $toolLink($t);
                        ?>
                            <a href="<?= esc($lnk['url'], 'attr') ?>"<?= $lnk['target'] ?> class="mobile-sub-link"><i class="<?= esc(fa_icon($t['icon'] ?? '', 'fas fa-tools'), 'attr') ?>"></i> <?= esc($t['title']) ?></a>
                        <?php endforeach ?>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
        <hr style="border: none; border-top: 1px solid rgba(255,255,255,0.1); margin: 1rem 0;">
    </nav>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.mobile-dropdown-toggle').forEach(btn => {
        btn.addEventListener('click', () => {
            btn.parentElement.classList.toggle('active');
        });
    });
});
</script>
