<?php
$primaryHex = (string) setting('theme_primary_color', '#dc2626');
if (! preg_match('/^#[0-9a-fA-F]{6}$/', $primaryHex)) {
    $primaryHex = '#dc2626';
}
[$r, $g, $b] = sscanf($primaryHex, '#%02x%02x%02x');
$opacity = (int) setting('theme_glass_opacity', '10') / 100;
$radius  = (int) setting('theme_border_radius', '12');
$font    = (string) setting('theme_font_family', "'Inter', 'Tiro Bangla', sans-serif");

require_once APPPATH . 'Libraries/legacy/adsense.php';
$adsensePageKey      = adsense_current_page_key((string) ($page ?? ''));
$adsenseBelowHeader  = adsense_render_position('below_header', $adsensePageKey);
$adsenseMiddle       = adsense_render_position('middle_content', $adsensePageKey);
$adsenseBeforeFooter = adsense_render_position('before_footer', $adsensePageKey);
$adsenseAfterFooter  = adsense_render_position('after_footer', $adsensePageKey);
if ($adsenseMiddle !== '') {
    $content = adsense_inject_middle((string) $content, $adsenseMiddle);
}
$baseUrlPath = (string) (parse_url(base_url(), PHP_URL_PATH) ?? '/');
if ($baseUrlPath === '') {
    $baseUrlPath = '/';
}
if (! str_ends_with($baseUrlPath, '/')) {
    $baseUrlPath .= '/';
}
$publicUrlPath = rtrim($baseUrlPath, '/') . '/public/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= esc(csrf_hash(), 'attr') ?>">
    <script>
    (function() {
        try {
            var t = localStorage.getItem('nur_theme');
            document.documentElement.setAttribute('data-theme', t === 'light' ? 'light' : 'dark');
        } catch (e) {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
    })();
    if (window.location.pathname.indexOf(<?= json_encode($publicUrlPath) ?>) === 0) {
        var cleanPath = window.location.pathname.replace(<?= json_encode(rtrim($baseUrlPath, '/') . '/public/index.php') ?>, <?= json_encode($baseUrlPath) ?>).replace(<?= json_encode($publicUrlPath) ?>, <?= json_encode($baseUrlPath) ?>);
        window.history.replaceState(null, '', cleanPath + window.location.search + window.location.hash);
    }
    </script>
    <?= $this->include('partials/seo') ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="dns-prefetch" href="https://fonts.googleapis.com">
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com">
    <link rel="dns-prefetch" href="https://cdn.jsdelivr.net">

    <link rel="preload" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@400;500;600;700;800;900&family=Space+Grotesk:wght@300;400;500;600;700&display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@400;500;600;700;800;900&family=Space+Grotesk:wght@300;400;500;600;700&display=swap" rel="stylesheet"></noscript>
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"></noscript>
    <style>
        *,*::before,*::after{box-sizing:border-box}
        body{margin:0;background:#020203;color:#fff}
        .container{width:100%;max-width:1320px;margin-right:auto;margin-left:auto;padding-right:.75rem;padding-left:.75rem}
        .d-flex{display:flex!important}.align-items-center{align-items:center!important}.justify-content-between{justify-content:space-between!important}.h-100{height:100%!important}
        .gap-2{gap:.5rem!important}.gap-3{gap:1rem!important}.gap-4{gap:1.5rem!important}.me-3{margin-right:1rem!important}.pe-3{padding-right:1rem!important}
    </style>
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet"></noscript>

    <link rel="stylesheet" href="<?= asset_url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('assets/css/layout.css') ?>">
    <?php
    $pageCssFiles = is_array($pageCss ?? null) ? $pageCss : (! empty($pageCss) ? [$pageCss] : []);
    $isHomePage   = (($page ?? '') === 'home');
    foreach ($pageCssFiles as $cssFile):
        if (empty($cssFile)) {
            continue;
        }
        $cleanCss = ltrim((string) $cssFile, '/');
        $deferCss = $isHomePage && in_array($cleanCss, ['services.css', 'saas-service.css'], true);
        $cssHref  = asset_url('assets/css/' . $cleanCss);
        if ($deferCss):
    ?>
        <link rel="preload" href="<?= $cssHref ?>" as="style" onload="this.onload=null;this.rel='stylesheet'">
        <noscript><link rel="stylesheet" href="<?= $cssHref ?>"></noscript>
    <?php else: ?>
        <link rel="stylesheet" href="<?= $cssHref ?>">
    <?php endif; endforeach ?>
    <link rel="stylesheet" href="<?= asset_url('assets/css/theme.css') ?>">
    <link rel="preload" href="<?= asset_url('assets/css/currency-switcher.css') ?>" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="<?= asset_url('assets/css/currency-switcher.css') ?>"></noscript>
    <link rel="preload" href="<?= asset_url('assets/css/toast.css') ?>" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="<?= asset_url('assets/css/toast.css') ?>"></noscript>

    <script src="<?= asset_url('assets/js/csrf.js') ?>" defer></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js" defer></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js" defer></script>

    <style>
        :root {
            --primary: <?= esc($primaryHex) ?>;
            --primary-rgb: <?= (int) $r ?>, <?= (int) $g ?>, <?= (int) $b ?>;
            --primary-glow: transparent;
            --bg-card: rgba(16, 16, 18, <?= $opacity ?>);
            --radius-md: <?= $radius ?>px;
            --font-main: <?= $font ?>;
        }
        body, h1, h2, h3, h4, h5, h6 { font-family: var(--font-main); }
    </style>
</head>
<body class="<?= esc($bodyClass ?? '', 'attr') ?>">
    <?= $this->include('partials/header') ?>

    <?= $adsenseBelowHeader ?>

    <?= $content ?>

    <?= $adsenseBeforeFooter ?>

    <?= $this->include('partials/footer') ?>

    <?= $adsenseAfterFooter ?>

    <script src="<?= asset_url('assets/js/animations.js') ?>" defer></script>
    <script src="<?= asset_url('assets/js/main.js') ?>" defer></script>
    <script>
    window.NUR_CURRENCY = <?= json_encode([
        'apiUrl' => site_url('api/currency'),
        'page'   => (string) ($page ?? ''),
    ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    </script>
    <script src="<?= asset_url('assets/js/currency.js') ?>" defer></script>
    <?php $this->setData(['chatArea' => 'frontend']); ?>
    <?= $this->include('partials/chat_widget') ?>
    <script src="<?= asset_url('assets/js/toast.js') ?>" defer></script>
</body>
</html>
