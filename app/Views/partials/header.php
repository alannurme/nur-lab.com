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
$saasServiceModel  = new \App\Models\SaasServiceModel();
$allSaasServices   = $saasServiceModel->active(100);
$saasCategories    = [];
foreach ($allSaasServices as $saasService) {
    $saasCategory = trim((string) ($saasService['category'] ?? ''));
    if ($saasCategory === '') {
        $saasCategory = 'SaaS Service';
    }
    $saasCategories[$saasCategory][] = $saasService;
}

$allResources       = function_exists('resource_all') ? resource_all(true, 500) : [];
$resourceCategories = [];
foreach ($allResources as $resourceItem) {
    $resourceCategory = trim((string) ($resourceItem['category'] ?? ''));
    if ($resourceCategory === '') {
        $resourceCategory = 'General';
    }
    $resourceCategories[$resourceCategory][] = $resourceItem;
}

$menuTree = site_cache_remember('menu_tree', 300, static function (): array {
    $db       = db_connect();
    $mainMenu = $db->table('menus')->where('location', 'main_menu')->get()->getRowArray();
    if (! $mainMenu) {
        return [];
    }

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

    return $buildTree($menuItems);
});
$menuTree = is_array($menuTree) ? $menuTree : [];

$h = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

if (! function_exists('site_pages_all')) {
    require_once APPPATH . 'Libraries/legacy/site_pages.php';
}
$sitePages = site_cache_remember('site_pages', 300, static function (): array {
    $pages = site_pages_all(null, true);

    return is_array($pages) ? $pages : [];
});
$sitePages = is_array($sitePages) ? $sitePages : [];
$sitePageStatus = [];
foreach ($sitePages as $sp) {
    $sitePageStatus[(string) ($sp['slug'] ?? '')] = (string) ($sp['status'] ?? '');
}
$aboutEnabled   = ($sitePageStatus['about'] ?? '') === 'enabled';
$contactEnabled = ($sitePageStatus['contact'] ?? '') === 'enabled';
$faqEnabled     = ($sitePageStatus['faq'] ?? '') === 'enabled';

if ($menuTree !== []) {
    $menuTree = array_values(array_filter($menuTree, static function (array $item) use ($sitePageStatus): bool {
        $url = strtolower(trim((string) ($item['url'] ?? '')));
        if (preg_match('#(^|/)pages/([a-z0-9\-]+)(\.php)?$#', $url, $m)) {
            $slug = $m[2];
            if (isset($sitePageStatus[$slug]) && $sitePageStatus[$slug] !== 'enabled') {
                return false;
            }
        }
        return true;
    }));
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
    return ['url' => site_url('service/' . ($s['slug'] ?: $s['id'])), 'target' => ''];
};

$toolLink = static function (array $t): array {
    if (! empty($t['external_url'])) {
        return ['url' => $t['external_url'], 'target' => ' target="_blank" rel="noopener"'];
    }
    return ['url' => site_url('pages/tool/' . ($t['slug'] ?: $t['id'])), 'target' => ''];
};

$saasIconFor = static function (array $s): string {
    $icon = trim((string) ($s['icon'] ?? ''));
    if ($icon === '') {
        return 'fas fa-rocket';
    }
    if (! str_contains($icon, 'fas ') && ! str_contains($icon, 'fab ') && ! str_contains($icon, 'far ')) {
        return 'fas ' . $icon;
    }
    return $icon;
};

$searchIndex = [];
foreach ($allServices as $s) {
    $lnk = $serviceLink($s);
    $searchIndex[] = [
        'title'  => (string) ($s['title'] ?? ''),
        'url'    => $lnk['url'],
        'type'   => 'Service',
        'icon'   => 'fas fa-briefcase',
        'meta'   => trim((string) ($s['category'] ?? '')) . (trim((string) ($s['short_description'] ?? '')) !== '' ? ' · ' . trim((string) $s['short_description']) : ''),
        'target' => ! empty($s['external_url']) ? '_blank' : '',
    ];
}
foreach ($allTools as $t) {
    $lnk = $toolLink($t);
    $searchIndex[] = [
        'title'  => (string) ($t['title'] ?? ''),
        'url'    => $lnk['url'],
        'type'   => 'Tool',
        'icon'   => 'fas fa-tools',
        'meta'   => trim((string) ($t['category'] ?? '')) . (trim((string) ($t['short_description'] ?? '')) !== '' ? ' · ' . trim((string) $t['short_description']) : ''),
        'target' => ! empty($t['external_url']) ? '_blank' : '',
    ];
}
foreach ($allSaasServices as $saas) {
    $saasUrl = trim((string) ($saas['website_url'] ?? ''));
    if ($saasUrl === '') {
        continue;
    }
    $searchIndex[] = [
        'title'  => (string) ($saas['title'] ?? ''),
        'url'    => $saasUrl,
        'type'   => 'SaaS',
        'icon'   => $saasIconFor($saas),
        'meta'   => trim((string) ($saas['category'] ?? '')) . (trim((string) ($saas['short_description'] ?? '')) !== '' ? ' · ' . trim((string) $saas['short_description']) : ''),
        'target' => '_blank',
    ];
}
foreach ($allResources as $res) {
    $searchIndex[] = [
        'title'  => (string) ($res['title'] ?? ''),
        'url'    => site_url('resource/' . ($res['slug'] ?: $res['id'])),
        'type'   => 'Resource',
        'icon'   => 'fas fa-cube',
        'meta'   => trim((string) ($res['category'] ?? '')) . (trim((string) ($res['short_description'] ?? '')) !== '' ? ' · ' . trim((string) $res['short_description']) : ''),
        'target' => '',
    ];
}

$loggedIn   = session('user_id') && session('username');
$isAdmin    = $loggedIn && session('role') === 'admin';
$impersonId = session('admin_impersonator_id');

// Subscription mega menu — add a new entry here for each future subscription service.
$subscriptionItems = [
    [
        'title'    => 'SMS Subscription',
        'subtitle' => 'View SMS packages & pricing',
        'url'      => site_url('sms-subscription'),
        'icon'     => 'fas fa-comment-sms',
        'category' => 'SMS Manager',
    ],
    [
        'title'    => 'Mosque Management',
        'subtitle' => 'Android APK & subscription plans',
        'url'      => site_url('mosque-management'),
        'icon'     => 'fas fa-mosque',
        'category' => 'Mosque Management',
    ],
];
$subscriptionCategories = [];
foreach ($subscriptionItems as $subItem) {
    $subscriptionCategories[$subItem['category']][] = $subItem;
}
foreach ($subscriptionItems as $subItem) {
    $searchIndex[] = [
        'title'  => (string) $subItem['title'],
        'url'    => (string) $subItem['url'],
        'type'   => 'Subscription',
        'icon'   => (string) $subItem['icon'],
        'meta'   => (string) $subItem['category'] . ' · ' . (string) $subItem['subtitle'],
        'target' => '',
    ];
}

// More Pages mega menu (placed after Subscription) — Blogs, About, Contact.
$morePageSlugs = ['blogs', 'blog', 'about', 'contact', 'contact us'];
$morePageItems = [
    [
        'title'    => 'Blogs',
        'subtitle' => 'Articles, guides & updates',
        'url'      => site_url('pages/blogs'),
        'icon'     => 'fas fa-newspaper',
        'page'     => 'blogs',
    ],
];
if ($aboutEnabled) {
    $morePageItems[] = [
        'title'    => 'About',
        'subtitle' => 'Learn more about us',
        'url'      => site_url('pages/about'),
        'icon'     => 'fas fa-info-circle',
        'page'     => 'about',
    ];
}
if ($contactEnabled) {
    $morePageItems[] = [
        'title'    => 'Contact',
        'subtitle' => 'Get in touch with us',
        'url'      => site_url('pages/contact'),
        'icon'     => 'fas fa-envelope',
        'page'     => 'contact',
    ];
}
if ($menuTree !== []) {
    $menuTree = array_values(array_filter($menuTree, static function (array $item) use ($morePageSlugs): bool {
        $t = strtolower(trim((string) ($item['title'] ?? '')));
        if (in_array($t, $morePageSlugs, true)) {
            return false;
        }
        $u = strtolower(trim((string) ($item['url'] ?? '')));
        if (preg_match('#(^|/)pages/(blogs|about|contact)(\.php)?$#', $u)) {
            return false;
        }

        return true;
    }));
}
$morePageActive = isset($page) && in_array($page, ['blogs', 'blog', 'about', 'contact'], true);
?>
<?php if ($impersonId): ?>
<div class="impersonation-banner">
    <div class="container d-flex justify-content-between align-items-center">
        <span><i class="fas fa-user-secret me-2"></i> You are currently logged in as <strong><?= $h(session('full_name') ?? session('username')) ?></strong></span>
        <a href="<?= $h(site_url('admin/api/switch_back.php')) ?>" class="btn btn-sm btn-light">
            <i class="fas fa-undo me-1"></i> Switch Back to Admin
        </a>
    </div>
</div>
<style>
    .impersonation-banner {
        background: linear-gradient(90deg, #dc2626 0%, #991b1b 100%);
        color: white;
        padding: 8px 0;
        font-size: 0.85rem;
        position: sticky;
        top: 0;
        z-index: 9999;
        box-shadow: 0 4px 15px rgba(220, 38, 38, 0.3);
    }
    .impersonation-banner .btn-light {
        font-weight: 700;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 4px 12px;
        border-radius: 6px;
    }
</style>
<?php endif ?>
<header class="main-header glass">
    <?php if (setting('top_bar_active') == '1'): ?>
    <div class="top-bar">
        <div class="container d-flex justify-content-between align-items-center h-100">
            <div class="top-info d-flex gap-4">
                <?php if ($phone = setting('top_bar_phone')): ?>
                    <a href="tel:<?= $h($phone) ?>"><i class="fas fa-phone"></i> <?= $h($phone) ?></a>
                <?php endif ?>
                <?php if ($email = setting('top_bar_email')): ?>
                    <a href="mailto:<?= $h($email) ?>"><i class="fas fa-envelope"></i> <?= $h($email) ?></a>
                <?php endif ?>
                <?php if ($text = setting('top_bar_text')): ?>
                    <span class="top-text d-none d-md-inline ms-2 text-white-50 opacity-50"><?= $h($text) ?></span>
                <?php endif ?>
            </div>
            <div class="top-right d-flex align-items-center gap-3">
                <div class="top-social d-flex gap-3 me-3 border-end pe-3 border-white-10">
                    <?php if ($fb = setting('top_bar_fb')): ?>
                        <a href="<?= $h($fb) ?>" target="_blank" rel="noopener" aria-label="Facebook"><i class="fab fa-facebook-f" aria-hidden="true"></i></a>
                    <?php endif ?>
                    <?php if ($ig = setting('top_bar_ig')): ?>
                        <a href="<?= $h($ig) ?>" target="_blank" rel="noopener" aria-label="Instagram"><i class="fab fa-instagram" aria-hidden="true"></i></a>
                    <?php endif ?>
                    <?php if ($wa = setting('top_bar_wa')): ?>
                        <a href="https://wa.me/<?= $h(preg_replace('/[^0-9]/', '', (string) $wa)) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="fab fa-whatsapp" aria-hidden="true"></i></a>
                    <?php endif ?>
                </div>
                <div class="top-actions d-flex align-items-center gap-2">
                    <?= $this->include('partials/currency_switcher') ?>
                    <button type="button" class="header-theme-btn" id="headerThemeBtn" aria-label="Toggle dark or light mode" title="Toggle theme">
                        <i class="fas fa-sun theme-icon-sun"></i>
                        <i class="fas fa-moon theme-icon-moon"></i>
                    </button>
                    <div class="account-menu" id="accountMenu">
                        <button type="button" class="account-trigger" id="accountMenuToggle" aria-haspopup="true" aria-expanded="false" aria-controls="accountDropdown">
                            <span class="account-avatar"><i class="fas fa-user"></i></span>
                            <span class="account-trigger-text"><?= $h($loggedIn ? (session('full_name') ?: session('username')) : 'Account') ?></span>
                            <i class="fas fa-chevron-down account-chevron"></i>
                        </button>
                        <div class="account-dropdown" id="accountDropdown" role="menu">
                            <?php if ($loggedIn): ?>
                                <?php if ($isAdmin): ?>
                                    <a href="<?= $h(site_url('admin/dashboard')) ?>" class="account-item" role="menuitem">
                                        <span class="account-item-icon"><i class="fas fa-user-shield"></i></span>
                                        <span class="account-item-text">
                                            <strong>Admin Panel</strong>
                                            <small>Manage site &amp; content</small>
                                        </span>
                                    </a>
                                <?php endif ?>
                                <a href="<?= $h(site_url('user/dashboard')) ?>" class="account-item" role="menuitem">
                                    <span class="account-item-icon"><i class="fas fa-user"></i></span>
                                    <span class="account-item-text">
                                        <strong>My Account</strong>
                                        <small>Profile &amp; settings</small>
                                    </span>
                                </a>
                            <?php else: ?>
                                <a href="<?= $h(site_url('user/login')) ?>" class="account-item" role="menuitem">
                                    <span class="account-item-icon"><i class="fas fa-right-to-bracket"></i></span>
                                    <span class="account-item-text">
                                        <strong>Login / Register</strong>
                                        <small>Access your account</small>
                                    </span>
                                </a>
                            <?php endif ?>
                            <div class="account-divider"></div>
                            <div class="account-theme">
                                <div class="account-theme-label"><i class="fas fa-circle-half-stroke"></i> Appearance</div>
                                <div class="theme-switch" role="group" aria-label="Theme mode">
                                    <button type="button" class="theme-option" data-theme-option="dark" aria-pressed="false"><i class="fas fa-moon"></i> Dark</button>
                                    <button type="button" class="theme-option" data-theme-option="light" aria-pressed="false"><i class="fas fa-sun"></i> Light</button>
                                </div>
                            </div>
                            <?php if ($loggedIn): ?>
                                <div class="account-divider"></div>
                                <form method="post" action="<?= $h(site_url('api/logout.php')) ?>" class="logout-form">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="account-item account-item-danger" role="menuitem">
                                        <span class="account-item-icon"><i class="fas fa-sign-out-alt"></i></span>
                                        <span class="account-item-text">
                                            <strong>Logout</strong>
                                            <small>Sign out of your session</small>
                                        </span>
                                    </button>
                                </form>
                            <?php endif ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif ?>

    <div class="container header-container">
        <a href="<?= site_url('/') ?>" class="logo">
            <?php if ($logo = setting('site_logo')): ?>
                <img src="<?= $h(media_url($logo)) ?>" alt="<?= $h(setting('site_name', 'NUR LAB')) ?>" width="140" height="40" decoding="async" style="height: 40px; width: auto; object-fit: contain;">
            <?php else: ?>
                <h2><?= $h(setting('site_name', 'NUR LAB')) ?></h2>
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
                    <?php if ($titleLower === 'services' && ! empty($serviceCategories)): ?>
                        <div class="mega-menu-trigger">
                            <a href="<?= $h($url) ?>" class="<?= $isActive ?>">
                                <?= $h($item['title']) ?> <i class="fas fa-chevron-down" style="font-size: 0.7em; margin-left: 5px;"></i>
                            </a>
                            <div class="mega-menu-content">
                                <div class="mega-sidebar">
                                    <?php foreach ($serviceCategories as $index => $cat): ?>
                                        <div class="mega-cat-item <?= $index === 0 ? 'active' : '' ?>" data-target="svc-<?= md5((string) $cat['name']) ?>">
                                            <i class="<?= $h(fa_icon($cat['icon'] ?? '', 'fas fa-arrow-right')) ?>"></i>
                                            <?= $h($cat['name']) ?>
                                        </div>
                                    <?php endforeach ?>
                                </div>
                                <div class="mega-main-container" style="flex: 1;">
                                    <?php foreach ($serviceCategories as $index => $cat): ?>
                                        <div class="mega-main <?= $index === 0 ? 'active' : '' ?>" id="svc-<?= md5((string) $cat['name']) ?>">
                                            <h4 style="color: var(--primary); margin-bottom: 2rem; border-bottom: 2px solid rgba(var(--primary-rgb), 0.2); padding-bottom: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px;">
                                                <i class="fas fa-briefcase me-2"></i> <?= $h($cat['name']) ?> Solutions
                                            </h4>
                                            <div class="mega-links" style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 15px;">
                                                <?php
                                                $catServices = array_filter($allServices, static fn ($s) => ($s['category'] ?? '') === $cat['name']);
                                                foreach ($catServices as $s):
                                                    $lnk = $serviceLink($s);
                                                ?>
                                                    <a href="<?= $h($lnk['url']) ?>"<?= $lnk['target'] ?> style="display: flex; flex-direction: column; align-items: center; text-align: center; gap: 8px; padding: 12px 5px; border-radius: 12px; background: rgba(255,255,255,0.03); transition: all 0.3s; border: 1px solid rgba(255,255,255,0.05); height: 100%;">
                                                        <i class="<?= $h(fa_icon($s['icon'] ?? '', 'fas fa-check')) ?>" style="font-size: 1.2rem; color: var(--primary);"></i>
                                                        <span style="font-size: 0.75rem; font-weight: 600; line-height: 1.2;"><?= $h($s['title']) ?></span>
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
                            <a href="<?= $h($url) ?>" class="<?= $isActive ?>">
                                <?= $h($item['title']) ?> <i class="fas fa-chevron-down" style="font-size: 0.7em; margin-left: 5px;"></i>
                            </a>
                            <div class="mega-menu-content">
                                <div class="mega-sidebar">
                                    <?php foreach ($toolCategories as $index => $cat): ?>
                                        <div class="mega-cat-item <?= $index === 0 ? 'active' : '' ?>" data-target="tool-<?= md5((string) $cat['name']) ?>">
                                            <i class="<?= $h(fa_icon($cat['icon'] ?? '', 'fas fa-arrow-right')) ?>"></i>
                                            <?= $h($cat['name']) ?>
                                        </div>
                                    <?php endforeach ?>
                                </div>
                                <div class="mega-main-container" style="flex: 1;">
                                    <?php foreach ($toolCategories as $index => $cat): ?>
                                        <div class="mega-main <?= $index === 0 ? 'active' : '' ?>" id="tool-<?= md5((string) $cat['name']) ?>">
                                            <h4 style="color: var(--primary); margin-bottom: 2rem; border-bottom: 2px solid rgba(var(--primary-rgb), 0.2); padding-bottom: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px;">
                                                <i class="fas fa-layer-group me-2"></i> <?= $h($cat['name']) ?>
                                            </h4>
                                            <div class="mega-links" style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 15px;">
                                                <?php
                                                $catTools = array_filter($allTools, static fn ($t) => ($t['category'] ?? '') === $cat['name']);
                                                foreach ($catTools as $t):
                                                    $lnk = $toolLink($t);
                                                ?>
                                                    <a href="<?= $h($lnk['url']) ?>"<?= $lnk['target'] ?> style="display: flex; flex-direction: column; align-items: center; text-align: center; gap: 8px; padding: 12px 5px; border-radius: 12px; background: rgba(255,255,255,0.03); transition: all 0.3s; border: 1px solid rgba(255,255,255,0.05); height: 100%;">
                                                        <i class="<?= $h(fa_icon($t['icon'] ?? '', 'fas fa-tools')) ?>" style="font-size: 1.2rem; color: var(--primary);"></i>
                                                        <span style="font-size: 0.75rem; font-weight: 600; line-height: 1.2;"><?= $h($t['title']) ?></span>
                                                    </a>
                                                <?php endforeach ?>
                                            </div>
                                        </div>
                                    <?php endforeach ?>
                                </div>
                            </div>
                        </div>
                    <?php elseif ($titleLower === 'saas service' && ! empty($saasCategories)): ?>
                        <div class="mega-menu-trigger">
                            <a href="<?= $h($url) ?>" class="<?= $isActive ?>">
                                <?= $h($item['title']) ?> <i class="fas fa-chevron-down" style="font-size: 0.7em; margin-left: 5px;"></i>
                            </a>
                            <div class="mega-menu-content">
                                <div class="mega-sidebar">
                                    <?php $saasCatIndex = 0; foreach ($saasCategories as $saasCatName => $saasCatItems): ?>
                                        <div class="mega-cat-item <?= $saasCatIndex === 0 ? 'active' : '' ?>" data-target="saas-<?= md5((string) $saasCatName) ?>">
                                            <i class="fas fa-layer-group"></i>
                                            <?= $h($saasCatName) ?>
                                        </div>
                                    <?php $saasCatIndex++; endforeach ?>
                                </div>
                                <div class="mega-main-container" style="flex: 1;">
                                    <?php $saasCatIndex = 0; foreach ($saasCategories as $saasCatName => $saasCatItems): ?>
                                        <div class="mega-main <?= $saasCatIndex === 0 ? 'active' : '' ?>" id="saas-<?= md5((string) $saasCatName) ?>">
                                            <h4 style="color: var(--primary); margin-bottom: 2rem; border-bottom: 2px solid rgba(var(--primary-rgb), 0.2); padding-bottom: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px;">
                                                <i class="fas fa-rocket me-2"></i> <?= $h($saasCatName) ?>
                                            </h4>
                                            <div class="mega-links" style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 15px;">
                                                <?php foreach ($saasCatItems as $saasItem):
                                                    $saasItemUrl = trim((string) ($saasItem['website_url'] ?? ''));
                                                    if ($saasItemUrl === '') {
                                                        continue;
                                                    }
                                                ?>
                                                    <a href="<?= $h($saasItemUrl) ?>" target="_blank" rel="noopener" style="display: flex; flex-direction: column; align-items: center; text-align: center; gap: 8px; padding: 12px 5px; border-radius: 12px; background: rgba(255,255,255,0.03); transition: all 0.3s; border: 1px solid rgba(255,255,255,0.05); height: 100%;">
                                                        <i class="<?= $h($saasIconFor($saasItem)) ?>" style="font-size: 1.2rem; color: var(--primary);"></i>
                                                        <span style="font-size: 0.75rem; font-weight: 600; line-height: 1.2;"><?= $h($saasItem['title'] ?? '') ?></span>
                                                    </a>
                                                <?php endforeach ?>
                                            </div>
                                        </div>
                                    <?php $saasCatIndex++; endforeach ?>
                                </div>
                            </div>
                        </div>
                    <?php elseif ($titleLower === 'resources' && ! empty($resourceCategories)): ?>
                        <div class="mega-menu-trigger">
                            <a href="<?= $h($url) ?>" class="<?= $isActive ?>">
                                <?= $h($item['title']) ?> <i class="fas fa-chevron-down" style="font-size: 0.7em; margin-left: 5px;"></i>
                            </a>
                            <div class="mega-menu-content">
                                <div class="mega-sidebar">
                                    <?php $resCatIndex = 0; foreach ($resourceCategories as $resCatName => $resCatItems): ?>
                                        <div class="mega-cat-item <?= $resCatIndex === 0 ? 'active' : '' ?>" data-target="res-<?= md5((string) $resCatName) ?>">
                                            <i class="fas fa-cubes"></i>
                                            <?= $h($resCatName) ?>
                                        </div>
                                    <?php $resCatIndex++; endforeach ?>
                                </div>
                                <div class="mega-main-container" style="flex: 1;">
                                    <?php $resCatIndex = 0; foreach ($resourceCategories as $resCatName => $resCatItems): ?>
                                        <div class="mega-main <?= $resCatIndex === 0 ? 'active' : '' ?>" id="res-<?= md5((string) $resCatName) ?>">
                                            <h4 style="color: var(--primary); margin-bottom: 2rem; border-bottom: 2px solid rgba(var(--primary-rgb), 0.2); padding-bottom: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px;">
                                                <i class="fas fa-cubes me-2"></i> <?= $h($resCatName) ?>
                                            </h4>
                                            <div class="mega-links" style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 15px;">
                                                <?php foreach ($resCatItems as $resItem):
                                                    $resItemUrl = site_url('resource/' . ($resItem['slug'] ?: $resItem['id']));
                                                ?>
                                                    <a href="<?= $h($resItemUrl) ?>" style="display: flex; flex-direction: column; align-items: center; text-align: center; gap: 8px; padding: 12px 5px; border-radius: 12px; background: rgba(255,255,255,0.03); transition: all 0.3s; border: 1px solid rgba(255,255,255,0.05); height: 100%;">
                                                        <i class="fas fa-cube" style="font-size: 1.2rem; color: var(--primary);"></i>
                                                        <span style="font-size: 0.75rem; font-weight: 600; line-height: 1.2;"><?= $h($resItem['title'] ?? '') ?></span>
                                                    </a>
                                                <?php endforeach ?>
                                            </div>
                                        </div>
                                    <?php $resCatIndex++; endforeach ?>
                                </div>
                            </div>
                        </div>
                    <?php elseif (! empty($item['children'])): ?>
                        <div class="dropdown-trigger" style="position: relative; display: flex; align-items: center;">
                            <a href="<?= $h($url) ?>" class="<?= $isActive ?>"><?= $h($item['title']) ?> <i class="fas fa-chevron-down" style="font-size: 0.7em; margin-left: 5px;"></i></a>
                            <div class="dropdown-menu glass" style="position: absolute; top: 100%; left: 0; min-width: 200px; display: none; flex-direction: column; background: var(--bg-card); border: 1px solid var(--glass-border); border-radius: 8px; padding: 0.5rem; box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
                                <?php foreach ($item['children'] as $child): ?>
                                    <a href="<?= $h($resolveMenuUrl($child['url'] ?? '#')) ?>" style="padding: 0.5rem 1rem; color: var(--text-muted); display: block;"><?= $h($child['title']) ?></a>
                                <?php endforeach ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="<?= $h($url) ?>" target="<?= $h($target) ?>" class="<?= $isActive ?>"><?= $h($item['title']) ?></a>
                    <?php endif ?>
                <?php endforeach ?>
            <?php else: ?>
                <a href="<?= site_url('/') ?>" class="<?= (! isset($page) || $page === 'home') ? 'active' : '' ?>">Home</a>
                <a href="<?= site_url('services') ?>" class="<?= (isset($page) && $page === 'services') ? 'active' : '' ?>">Services</a>
                <a href="<?= site_url('pages/tools') ?>" class="<?= (isset($page) && $page === 'tools') ? 'active' : '' ?>">Tools</a>
                <a href="<?= site_url('saas-service') ?>" class="<?= (isset($page) && $page === 'saas-service') ? 'active' : '' ?>">SaaS Service</a>
                <a href="<?= site_url('resources') ?>" class="<?= (isset($page) && $page === 'resources') ? 'active' : '' ?>">Resources</a>
                <?php if ($faqEnabled): ?>
                    <a href="<?= site_url('pages/faq') ?>" class="<?= (isset($page) && $page === 'faq') ? 'active' : '' ?>">FAQ</a>
                <?php endif; ?>
            <?php endif ?>
            <?php if (! empty($subscriptionCategories)): ?>
                <div class="mega-menu-trigger">
                    <a href="<?= $h(site_url('sms-subscription')) ?>" class="<?= (isset($page) && in_array($page, ['sms-subscription', 'mosque-management'], true)) ? 'active' : '' ?>">
                        Subscription <i class="fas fa-chevron-down" style="font-size: 0.7em; margin-left: 5px;"></i>
                    </a>
                    <div class="mega-menu-content sub-mega">
                        <div class="mega-sidebar">
                            <?php $subCatIndex = 0; foreach ($subscriptionCategories as $subCatName => $subCatItems): ?>
                                <div class="mega-cat-item <?= $subCatIndex === 0 ? 'active' : '' ?>" data-target="sub-<?= md5((string) $subCatName) ?>">
                                    <i class="fas fa-layer-group"></i>
                                    <?= $h($subCatName) ?>
                                </div>
                            <?php $subCatIndex++; endforeach ?>
                        </div>
                        <div class="mega-main-container" style="flex: 1;">
                            <?php $subCatIndex = 0; foreach ($subscriptionCategories as $subCatName => $subCatItems): ?>
                                <div class="mega-main <?= $subCatIndex === 0 ? 'active' : '' ?>" id="sub-<?= md5((string) $subCatName) ?>">
                                    <h4 style="color: var(--primary); margin-bottom: 1.5rem; border-bottom: 2px solid rgba(var(--primary-rgb), 0.2); padding-bottom: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px;">
                                        <i class="fas fa-layer-group me-2"></i> <?= $h($subCatName) ?>
                                    </h4>
                                    <div class="mega-links" style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 15px;">
                                        <?php foreach ($subCatItems as $subItem): ?>
                                            <a href="<?= $h($subItem['url']) ?>" style="display: flex; flex-direction: column; align-items: center; text-align: center; gap: 8px; padding: 12px 5px; border-radius: 12px; background: rgba(255,255,255,0.03); transition: all 0.3s; border: 1px solid rgba(255,255,255,0.05); height: 100%;">
                                                <i class="<?= $h($subItem['icon']) ?>" style="font-size: 1.2rem; color: var(--primary);"></i>
                                                <span style="font-size: 0.75rem; font-weight: 600; line-height: 1.2;"><?= $h($subItem['title']) ?></span>
                                            </a>
                                        <?php endforeach ?>
                                    </div>
                                </div>
                            <?php $subCatIndex++; endforeach ?>
                        </div>
                    </div>
                </div>
            <?php endif ?>
            <?php if (! empty($morePageItems)): ?>
                <div class="mega-menu-trigger">
                    <a href="#" class="<?= $morePageActive ? 'active' : '' ?>" onclick="return false;">
                        More Pages <i class="fas fa-chevron-down" style="font-size: 0.7em; margin-left: 5px;"></i>
                    </a>
                    <div class="mega-menu-content sub-mega">
                        <div class="mega-sidebar">
                            <div class="mega-cat-item active" data-target="more-pages-panel">
                                <i class="fas fa-file-lines"></i>
                                More Pages
                            </div>
                        </div>
                        <div class="mega-main-container" style="flex: 1;">
                            <div class="mega-main active" id="more-pages-panel">
                                <h4 style="color: var(--primary); margin-bottom: 1.5rem; border-bottom: 2px solid rgba(var(--primary-rgb), 0.2); padding-bottom: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 1px;">
                                    <i class="fas fa-file-lines me-2"></i> More Pages
                                </h4>
                                <div class="mega-links" style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 15px;">
                                    <?php foreach ($morePageItems as $mpItem): ?>
                                        <a href="<?= $h($mpItem['url']) ?>" style="display: flex; flex-direction: column; align-items: center; text-align: center; gap: 8px; padding: 12px 5px; border-radius: 12px; background: rgba(255,255,255,0.03); transition: all 0.3s; border: 1px solid rgba(255,255,255,0.05); height: 100%;">
                                            <i class="<?= $h($mpItem['icon']) ?>" style="font-size: 1.2rem; color: var(--primary);"></i>
                                            <span style="font-size: 0.75rem; font-weight: 600; line-height: 1.2;"><?= $h($mpItem['title']) ?></span>
                                        </a>
                                    <?php endforeach ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif ?>
        </nav>

        <div class="header-actions">
            <div class="header-search" id="headerSearch">
                <button type="button" class="header-search-btn" id="headerSearchToggle" aria-label="Search" aria-expanded="false" aria-controls="headerSearchPanel" title="Search">
                    <i class="fas fa-search"></i>
                </button>
                <div class="header-search-panel" id="headerSearchPanel" role="search">
                    <div class="header-search-form">
                        <i class="fas fa-search header-search-icon"></i>
                        <input type="text" id="headerSearchInput" placeholder="Search services, tools, SaaS, resources..." aria-label="Search" autocomplete="off">
                        <button type="button" class="header-search-close" id="headerSearchClose" aria-label="Close search"><i class="fas fa-times"></i></button>
                    </div>
                    <div class="header-search-results" id="headerSearchResults" aria-live="polite"></div>
                </div>
            </div>
            <button class="mobile-toggle" id="mobileMenuToggle" aria-label="Toggle navigation">
                <span></span>
                <span></span>
            </button>
        </div>
    </div>
</header>
<script type="application/json" id="headerSearchData"><?= json_encode($searchIndex, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Keep every mega menu wide and anchored to the left edge of the nav (under Home)
    const nav = document.querySelector('.desktop-menu');
    if (nav) {
        const syncMegaWidth = () => {
            const rect = nav.getBoundingClientRect();
            const left = Math.max(12, rect.left);
            const width = Math.max(320, Math.min(1340, window.innerWidth - left - 16));
            nav.style.setProperty('--mega-width', width + 'px');
        };
        syncMegaWidth();
        window.addEventListener('resize', syncMegaWidth);
    }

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

<!-- Mobile Menu -->
<div class="mobile-menu" id="mobileMenu">
    <div class="mobile-profile-header">
        <div class="mobile-logo-container">
            <?php if ($logo = setting('site_logo')): ?>
                <img src="<?= $h(media_url($logo)) ?>" alt="<?= $h(setting('site_name', 'NUR LAB')) ?>" width="140" height="40" decoding="async" style="height: 36px; width: auto; object-fit: contain;">
            <?php else: ?>
                <span class="logo-text">NUR<span class="primary-accent">LAB</span></span>
            <?php endif ?>
        </div>
        <button class="close-btn" id="mobileMenuClose"><i class="fas fa-times"></i></button>
    </div>

    <nav>
        <?php if ($menuTree !== []): ?>
            <?php foreach ($menuTree as $item):
                $mRaw = $item['url'] ?? '#';
                $mUrl = $resolveMenuUrl($mRaw);
                $lowTitle = strtolower((string) $item['title']);
                $isServices = ($lowTitle === 'services') && ! empty($serviceCategories);
                $isTools = ($lowTitle === 'tools');
                $isSaas = ($lowTitle === 'saas service') && ! empty($saasCategories);
                $isResources = ($lowTitle === 'resources') && ! empty($resourceCategories);
                $hasChildren = ! empty($item['children']);

                $p_icon = 'fas fa-link';
                if ($lowTitle === 'home') $p_icon = 'fas fa-home';
                elseif ($lowTitle === 'services') $p_icon = 'fas fa-briefcase';
                elseif ($lowTitle === 'blogs' || $lowTitle === 'blog') $p_icon = 'fas fa-newspaper';
                elseif ($lowTitle === 'tools') $p_icon = 'fas fa-toolbox';
                elseif ($lowTitle === 'saas service') $p_icon = 'fas fa-rocket';
                elseif ($lowTitle === 'resources') $p_icon = 'fas fa-cubes';
                elseif ($lowTitle === 'about') $p_icon = 'fas fa-info-circle';
                elseif ($lowTitle === 'contact') $p_icon = 'fas fa-envelope';
                elseif ($lowTitle === 'faq') $p_icon = 'fas fa-circle-question';
                elseif ($lowTitle === 'careers') $p_icon = 'fas fa-briefcase';

                if ($isServices || $isTools || $isSaas || $isResources || $hasChildren): ?>
                    <div class="mobile-dropdown">
                        <button class="mobile-dropdown-toggle">
                            <span><i class="<?= $h($p_icon) ?>" style="margin-right: 12px; width: 20px; color: var(--primary);"></i><?= $h($item['title']) ?></span> <i class="fas fa-chevron-down"></i>
                        </button>
                        <div class="mobile-dropdown-menu">
                            <?php if ($isServices): ?>
                                <?php foreach ($serviceCategories as $cat): ?>
                                    <div class="mobile-sub-cat-group">
                                        <span class="mobile-sub-cat-title"><i class="<?= $h(fa_icon($cat['icon'] ?? '', 'fas fa-arrow-right')) ?>"></i> <?= $h($cat['name']) ?></span>
                                        <?php
                                        $catServices = array_filter($allServices, static fn ($s) => ($s['category'] ?? '') === $cat['name']);
                                        foreach ($catServices as $s):
                                            $lnk = $serviceLink($s);
                                        ?>
                                            <a href="<?= $h($lnk['url']) ?>"<?= $lnk['target'] ?> class="mobile-sub-link"><i class="<?= $h(fa_icon($s['icon'] ?? '', 'fas fa-check')) ?>"></i> <?= $h($s['title']) ?></a>
                                        <?php endforeach ?>
                                    </div>
                                <?php endforeach ?>
                            <?php elseif ($isTools): ?>
                                <?php foreach ($toolCategories as $cat): ?>
                                    <div class="mobile-sub-cat-group">
                                        <span class="mobile-sub-cat-title"><i class="<?= $h(fa_icon($cat['icon'] ?? '', 'fas fa-toolbox')) ?>"></i> <?= $h($cat['name']) ?></span>
                                        <?php
                                        $catTools = array_filter($allTools, static fn ($t) => ($t['category'] ?? '') === $cat['name']);
                                        foreach ($catTools as $t):
                                            $lnk = $toolLink($t);
                                        ?>
                                            <a href="<?= $h($lnk['url']) ?>"<?= $lnk['target'] ?> class="mobile-sub-link"><i class="<?= $h(fa_icon($t['icon'] ?? '', 'fas fa-tools')) ?>"></i> <?= $h($t['title']) ?></a>
                                        <?php endforeach ?>
                                    </div>
                                <?php endforeach ?>
                            <?php elseif ($isSaas): ?>
                                <?php foreach ($saasCategories as $saasCatName => $saasCatItems): ?>
                                    <div class="mobile-sub-cat-group">
                                        <span class="mobile-sub-cat-title"><i class="fas fa-layer-group"></i> <?= $h($saasCatName) ?></span>
                                        <?php foreach ($saasCatItems as $saasItem):
                                            $saasItemUrl = trim((string) ($saasItem['website_url'] ?? ''));
                                            if ($saasItemUrl === '') {
                                                continue;
                                            }
                                        ?>
                                            <a href="<?= $h($saasItemUrl) ?>" target="_blank" rel="noopener" class="mobile-sub-link"><i class="<?= $h($saasIconFor($saasItem)) ?>"></i> <?= $h($saasItem['title'] ?? '') ?></a>
                                        <?php endforeach ?>
                                    </div>
                                <?php endforeach ?>
                            <?php elseif ($isResources): ?>
                                <?php foreach ($resourceCategories as $resCatName => $resCatItems): ?>
                                    <div class="mobile-sub-cat-group">
                                        <span class="mobile-sub-cat-title"><i class="fas fa-cubes"></i> <?= $h($resCatName) ?></span>
                                        <?php foreach ($resCatItems as $resItem): ?>
                                            <a href="<?= $h(site_url('resource/' . ($resItem['slug'] ?: $resItem['id']))) ?>" class="mobile-sub-link"><i class="fas fa-cube"></i> <?= $h($resItem['title'] ?? '') ?></a>
                                        <?php endforeach ?>
                                    </div>
                                <?php endforeach ?>
                            <?php elseif ($hasChildren): ?>
                                <?php foreach ($item['children'] as $child): ?>
                                    <a href="<?= $h($resolveMenuUrl($child['url'] ?? '#')) ?>" class="mobile-sub-link"><?= $h($child['title']) ?></a>
                                <?php endforeach ?>
                            <?php endif ?>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="<?= $h($mUrl) ?>"><i class="<?= $h($p_icon) ?>" style="margin-right: 12px; width: 20px; color: var(--primary);"></i><?= $h($item['title']) ?></a>
                <?php endif ?>
            <?php endforeach ?>
        <?php else: ?>
            <a href="<?= site_url('/') ?>"><i class="fas fa-home" style="margin-right: 12px; width: 20px; color: var(--primary);"></i>Home</a>
            <a href="<?= site_url('services') ?>"><i class="fas fa-briefcase" style="margin-right: 12px; width: 20px; color: var(--primary);"></i>Services</a>
            <a href="<?= site_url('saas-service') ?>"><i class="fas fa-rocket" style="margin-right: 12px; width: 20px; color: var(--primary);"></i>SaaS Service</a>
            <a href="<?= site_url('resources') ?>"><i class="fas fa-cubes" style="margin-right: 12px; width: 20px; color: var(--primary);"></i>Resources</a>
            <?php if ($faqEnabled): ?>
                <a href="<?= site_url('pages/faq') ?>"><i class="fas fa-circle-question" style="margin-right: 12px; width: 20px; color: var(--primary);"></i>FAQ</a>
            <?php endif; ?>
        <?php endif ?>
        <?php if (! empty($subscriptionCategories)): ?>
            <div class="mobile-dropdown">
                <button class="mobile-dropdown-toggle">
                    <span><i class="fas fa-layer-group" style="margin-right: 12px; width: 20px; color: var(--primary);"></i>Subscription</span> <i class="fas fa-chevron-down"></i>
                </button>
                <div class="mobile-dropdown-menu">
                    <?php foreach ($subscriptionCategories as $subCatName => $subCatItems): ?>
                        <div class="mobile-sub-cat-group">
                            <span class="mobile-sub-cat-title"><i class="fas fa-layer-group"></i> <?= $h($subCatName) ?></span>
                            <?php foreach ($subCatItems as $subItem): ?>
                                <a href="<?= $h($subItem['url']) ?>" class="mobile-sub-link"><i class="<?= $h($subItem['icon']) ?>"></i> <?= $h($subItem['title']) ?></a>
                            <?php endforeach ?>
                        </div>
                    <?php endforeach ?>
                </div>
            </div>
        <?php endif ?>
        <?php if (! empty($morePageItems)): ?>
            <div class="mobile-dropdown">
                <button class="mobile-dropdown-toggle">
                    <span><i class="fas fa-file-lines" style="margin-right: 12px; width: 20px; color: var(--primary);"></i>More Pages</span> <i class="fas fa-chevron-down"></i>
                </button>
                <div class="mobile-dropdown-menu">
                    <div class="mobile-sub-cat-group">
                        <?php foreach ($morePageItems as $mpItem): ?>
                            <a href="<?= $h($mpItem['url']) ?>" class="mobile-sub-link"><i class="<?= $h($mpItem['icon']) ?>"></i> <?= $h($mpItem['title']) ?></a>
                        <?php endforeach ?>
                    </div>
                </div>
            </div>
        <?php endif ?>
        <hr class="mobile-menu-divider">
        <?php if ($loggedIn): ?>
            <?php if ($isAdmin): ?>
                <a href="<?= site_url('admin/dashboard') ?>"><i class="fas fa-user-shield" style="margin-right: 12px; width: 20px; color: var(--primary);"></i>Admin Panel</a>
            <?php endif ?>
            <a href="<?= site_url('user/dashboard') ?>"><i class="fas fa-user" style="margin-right: 12px; width: 20px; color: var(--primary);"></i>My Account</a>
            <form method="post" action="<?= site_url('api/logout.php') ?>" class="logout-form">
                <?= csrf_field() ?>
                <button type="submit" class="mobile-logout-btn"><i class="fas fa-sign-out-alt" style="margin-right: 12px; width: 20px; color: var(--primary);"></i>Logout</button>
            </form>
        <?php else: ?>
            <a href="<?= site_url('user/login') ?>"><i class="fas fa-right-to-bracket" style="margin-right: 12px; width: 20px; color: var(--primary);"></i>Login / Register</a>
        <?php endif ?>
        <div class="mobile-theme-switch">
            <div class="account-theme-label"><i class="fas fa-circle-half-stroke"></i> Appearance</div>
            <div class="theme-switch" role="group" aria-label="Theme mode">
                <button type="button" class="theme-option" data-theme-option="dark" aria-pressed="false"><i class="fas fa-moon"></i> Dark</button>
                <button type="button" class="theme-option" data-theme-option="light" aria-pressed="false"><i class="fas fa-sun"></i> Light</button>
            </div>
        </div>
    </nav>
</div>

<script>
    // Toggle mobile dropdown submenus
    document.querySelectorAll('.mobile-dropdown-toggle').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const parent = this.closest('.mobile-dropdown');
            parent.classList.toggle('active');

            const menu = parent.querySelector('.mobile-dropdown-menu');
            if (parent.classList.contains('active')) {
                menu.style.maxHeight = menu.scrollHeight + 'px';
            } else {
                menu.style.maxHeight = '0px';
            }
        });
    });

    document.getElementById('mobileMenuToggle')?.addEventListener('click', function() {
        document.getElementById('mobileMenu').classList.add('active');
        document.body.classList.add('menu-open');
        this.classList.add('active');
    });

    document.getElementById('mobileMenuClose')?.addEventListener('click', function() {
        document.getElementById('mobileMenu').classList.remove('active');
        document.getElementById('mobileMenuToggle').classList.remove('active');
        document.body.classList.remove('menu-open');
    });

    // Close menu when clicking outside
    document.addEventListener('click', function(e) {
        const mobileMenu = document.getElementById('mobileMenu');
        const mobileToggle = document.getElementById('mobileMenuToggle');
        if (mobileMenu && mobileMenu.classList.contains('active')) {
            if (!mobileMenu.contains(e.target) && !mobileToggle.contains(e.target)) {
                mobileMenu.classList.remove('active');
                mobileToggle.classList.remove('active');
                document.body.classList.remove('menu-open');
            }
        }
    });
</script>

<script>
(function() {
    var THEME_KEY = 'nur_theme';
    function getTheme() {
        try { return localStorage.getItem(THEME_KEY) === 'light' ? 'light' : 'dark'; } catch (e) { return 'dark'; }
    }
    function applyTheme(theme) {
        theme = theme === 'light' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', theme);
        try { localStorage.setItem(THEME_KEY, theme); } catch (e) {}
        document.querySelectorAll('[data-theme-option]').forEach(function(btn) {
            var active = btn.getAttribute('data-theme-option') === theme;
            btn.classList.toggle('active', active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        var toggleBtn = document.getElementById('headerThemeBtn');
        if (toggleBtn) {
            var next = theme === 'dark' ? 'light' : 'dark';
            toggleBtn.setAttribute('aria-label', 'Switch to ' + next + ' mode');
            toggleBtn.setAttribute('title', 'Switch to ' + next + ' mode');
        }
    }
    window.nurApplyTheme = applyTheme;
    applyTheme(getTheme());
    document.addEventListener('DOMContentLoaded', function() {
        applyTheme(getTheme());
        document.querySelectorAll('[data-theme-option]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                applyTheme(this.getAttribute('data-theme-option'));
            });
        });
        var toggleBtn = document.getElementById('headerThemeBtn');
        if (toggleBtn) {
            toggleBtn.addEventListener('click', function() {
                applyTheme(getTheme() === 'dark' ? 'light' : 'dark');
            });
        }
        var menu = document.getElementById('accountMenu');
        var trigger = document.getElementById('accountMenuToggle');
        if (menu && trigger) {
            trigger.addEventListener('click', function(e) {
                e.stopPropagation();
                var open = menu.classList.toggle('open');
                trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
            document.addEventListener('click', function(e) {
                if (!menu.contains(e.target)) {
                    menu.classList.remove('open');
                    trigger.setAttribute('aria-expanded', 'false');
                }
            });
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    menu.classList.remove('open');
                    trigger.setAttribute('aria-expanded', 'false');
                }
            });
        }
    });
})();
</script>

<script>
(function () {
    var wrap = document.getElementById('headerSearch');
    var toggle = document.getElementById('headerSearchToggle');
    var input = document.getElementById('headerSearchInput');
    var closeBtn = document.getElementById('headerSearchClose');
    var resultsEl = document.getElementById('headerSearchResults');
    var dataEl = document.getElementById('headerSearchData');
    if (!wrap || !toggle || !input || !resultsEl) return;

    var items = [];
    try {
        items = JSON.parse(dataEl ? dataEl.textContent : '[]') || [];
    } catch (e) {
        items = [];
    }

    function esc(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function renderResults(query) {
        var q = String(query || '').trim().toLowerCase();
        if (!q) {
            resultsEl.innerHTML = '<div class="header-search-hint">Type to search services, tools, SaaS and resources...</div>';
            return;
        }
        var matches = items.filter(function (it) {
            var hay = ((it.title || '') + ' ' + (it.meta || '') + ' ' + (it.type || '')).toLowerCase();
            return hay.indexOf(q) !== -1;
        }).slice(0, 8);

        if (!matches.length) {
            resultsEl.innerHTML = '<div class="header-search-empty">No results found for "' + esc(q) + '"</div>';
            return;
        }

        resultsEl.innerHTML = matches.map(function (it) {
            var target = it.target ? ' target="_blank" rel="noopener"' : '';
            return '<a class="header-search-item" href="' + esc(it.url) + '"' + target + '>' +
                '<span class="header-search-item-icon"><i class="' + esc(it.icon || 'fas fa-link') + '"></i></span>' +
                '<span class="header-search-item-body">' +
                    '<span class="header-search-item-title">' + esc(it.title) + '</span>' +
                    '<span class="header-search-item-meta">' + esc(it.meta || '') + '</span>' +
                '</span>' +
                '<span class="header-search-item-type">' + esc(it.type || '') + '</span>' +
            '</a>';
        }).join('');
    }

    function openSearch() {
        wrap.classList.add('open');
        toggle.setAttribute('aria-expanded', 'true');
        renderResults(input.value);
        input.focus();
        input.select();
    }

    function closeSearch() {
        wrap.classList.remove('open');
        toggle.setAttribute('aria-expanded', 'false');
    }

    toggle.addEventListener('click', function (e) {
        e.stopPropagation();
        if (wrap.classList.contains('open')) {
            closeSearch();
        } else {
            openSearch();
        }
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            closeSearch();
        });
    }

    input.addEventListener('input', function () {
        renderResults(this.value);
    });

    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            var first = resultsEl.querySelector('a.header-search-item');
            if (first) {
                e.preventDefault();
                if (first.getAttribute('target') === '_blank') {
                    window.open(first.href, '_blank', 'noopener');
                } else {
                    window.location.href = first.href;
                }
            }
        }
    });

    document.addEventListener('click', function (e) {
        if (wrap.classList.contains('open') && !wrap.contains(e.target)) {
            closeSearch();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && wrap.classList.contains('open')) {
            closeSearch();
        }
    });
})();
</script>