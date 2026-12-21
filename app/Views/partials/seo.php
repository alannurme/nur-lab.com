<?php
/**
 * SEO & Dynamic Theme Variables partial.
 *
 * @var string $page
 * @var string $pageTitle
 */
$seoTitle    = (string) setting('seo_meta_title', setting('site_name', 'NUR LAB') . ' - ' . setting('site_tagline', 'Your Success is Our Mission'));
$seoDesc     = (string) setting('seo_meta_description', setting('site_tagline', 'Your Success is Our Mission'));
$seoKeywords = (string) setting('seo_meta_keywords', '');
$seoAuthor   = (string) setting('seo_meta_author', 'NUR LAB');
$seoGa       = (string) setting('seo_google_analytics', '');
$seoGtm      = (string) setting('seo_google_tag_manager', '');
$seoAdsense  = trim((string) setting('seo_google_adsense', ''));
$seoSc       = (string) setting('seo_search_console', '');
$seoSchema   = (string) setting('seo_schema_markup', '');
if ($seoSchema !== '') {
    $dynamicBase = rtrim(base_url(), '/');
    $seoSchema   = str_replace('{{base_url}}', $dynamicBase, $seoSchema);
    $seoSchema   = (string) preg_replace('#https?://localhost(?:/nur-lab\.com)?(?=/|"|\s|$)#i', $dynamicBase, $seoSchema);
}
$seoBing     = (string) setting('seo_bing_webmaster', '');
$seoCustom   = (string) setting('seo_custom_header_scripts', '');

$seoCanonical = '';
$seoOgTitle   = '';
$seoOgDesc    = '';
$seoOgImg     = '';

try {
    $db = db_connect();
    $configs = $db->table('seo_configs')->where('is_active', 1)->get()->getResultArray();
    if ($configs !== []) {
        $primary = $configs[0];
        foreach ($configs as $cfg) {
            if (empty($cfg['target_slider_id'])) {
                $primary = $cfg;
                break;
            }
        }
        if (! empty($primary['meta_title'])) $seoTitle = $primary['meta_title'];
        if (! empty($primary['meta_description'])) $seoDesc = $primary['meta_description'];
        if (! empty($primary['meta_author'])) $seoAuthor = $primary['meta_author'];
        if (! empty($primary['meta_canonical_url'])) $seoCanonical = $primary['meta_canonical_url'];
        if (! empty($primary['og_title'])) $seoOgTitle = $primary['og_title'];
        if (! empty($primary['og_description'])) $seoOgDesc = $primary['og_description'];
        if (! empty($primary['og_image'])) $seoOgImg = $primary['og_image'];
    }
} catch (\Throwable $e) {
    // Fallback to settings defaults
}

$titleText = (($page ?? 'home') === 'home')
    ? $seoTitle
    : ((isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' - ' : '') . setting('site_name', 'NUR LAB'));

$seoOverride = (isset($seo) && is_array($seo)) ? $seo : [];
if (! empty($seoOverride['title'])) {
    $seoTitle = (string) $seoOverride['title'];
    $titleText = $seoTitle;
}
if (! empty($seoOverride['description'])) {
    $seoDesc = (string) $seoOverride['description'];
}
if (isset($seoOverride['keywords']) && trim((string) $seoOverride['keywords']) !== '') {
    $seoKeywords = trim((string) $seoOverride['keywords']);
}
if (! empty($seoOverride['canonical'])) {
    $seoCanonical = (string) $seoOverride['canonical'];
}
if (! empty($seoOverride['og_title'])) {
    $seoOgTitle = (string) $seoOverride['og_title'];
}
if (! empty($seoOverride['og_description'])) {
    $seoOgDesc = (string) $seoOverride['og_description'];
}
if (! empty($seoOverride['og_image'])) {
    $seoOgImg = (string) $seoOverride['og_image'];
}
$seoRobots = ! empty($seoOverride['robots']) ? (string) $seoOverride['robots'] : '';
$seoJsonLd = ! empty($seoOverride['json_ld']) && is_array($seoOverride['json_ld']) ? $seoOverride['json_ld'] : null;
$seoOgUrl  = ! empty($seoOverride['canonical']) ? (string) $seoOverride['canonical'] : current_url();
?>
<meta name="description" content="<?= esc($seoDesc, 'attr') ?>">
<?php if ($seoKeywords !== ''): ?>
<meta name="keywords" content="<?= esc($seoKeywords, 'attr') ?>">
<?php endif ?>
<?php if ($seoRobots !== ''): ?>
<meta name="robots" content="<?= esc($seoRobots, 'attr') ?>">
<?php endif ?>
<?php if ($seoAuthor !== ''): ?>
<meta name="author" content="<?= esc($seoAuthor, 'attr') ?>">
<?php endif ?>
<?php if ($seoCanonical !== ''): ?>
<link rel="canonical" href="<?= esc($seoCanonical, 'attr') ?>">
<?php endif ?>

<meta property="og:type" content="website">
<meta property="og:url" content="<?= esc($seoOgUrl, 'attr') ?>">
<meta property="og:title" content="<?= esc($seoOgTitle !== '' ? $seoOgTitle : $seoTitle, 'attr') ?>">
<meta property="og:description" content="<?= esc($seoOgDesc !== '' ? $seoOgDesc : $seoDesc, 'attr') ?>">
<?php if ($seoOgImg !== ''): ?>
<meta property="og:image" content="<?= esc($seoOgImg, 'attr') ?>">
<?php endif ?>

<?php if ($seoSc !== ''): ?>
<meta name="google-site-verification" content="<?= esc($seoSc, 'attr') ?>">
<?php endif ?>
<?php if ($seoBing !== ''): ?>
<meta name="msvalidate.01" content="<?= esc($seoBing, 'attr') ?>">
<?php endif ?>

<?php if ($seoGtm !== '' || $seoGa !== '' || $seoAdsense !== ''): ?>
<!-- Deferred third-party tags (GTM / GA4 / AdSense) for faster FCP & LCP -->
<script>
(function () {
    var loaded = false;
    function loadThirdParty() {
        if (loaded) return;
        loaded = true;
        <?php if ($seoGtm !== ''): ?>
        (function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?= esc($seoGtm, 'js') ?>');
        <?php endif ?>
        <?php if ($seoGa !== ''): ?>
        var ga = document.createElement('script');
        ga.async = true;
        ga.src = 'https://www.googletagmanager.com/gtag/js?id=<?= esc($seoGa, 'js') ?>';
        document.head.appendChild(ga);
        window.dataLayer = window.dataLayer || [];
        window.gtag = function(){window.dataLayer.push(arguments);};
        window.gtag('js', new Date());
        window.gtag('config', '<?= esc($seoGa, 'js') ?>');
        <?php endif ?>
        <?php if ($seoAdsense !== ''): ?>
        var ad = document.createElement('script');
        ad.async = true;
        ad.crossOrigin = 'anonymous';
        ad.src = 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=<?= esc($seoAdsense, 'js') ?>';
        document.head.appendChild(ad);
        <?php endif ?>
    }
    ['scroll', 'mousemove', 'touchstart', 'click', 'keydown'].forEach(function (ev) {
        window.addEventListener(ev, loadThirdParty, { once: true, passive: true });
    });
    if ('requestIdleCallback' in window) {
        window.addEventListener('load', function () {
            requestIdleCallback(function () { setTimeout(loadThirdParty, 2500); }, { timeout: 4000 });
        });
    } else {
        window.addEventListener('load', function () { setTimeout(loadThirdParty, 3000); });
    }
})();
</script>
<?php endif ?>
<?php if ($seoAdsense !== ''): ?>
<meta name="google-adsense-account" content="<?= esc($seoAdsense, 'attr') ?>">
<?php endif ?>
<?php if ($seoCustom !== '') echo $seoCustom; ?>
<?php if ($seoSchema !== ''): ?>
<script type="application/ld+json"><?= $seoSchema ?></script>
<?php endif ?>
<?php if ($seoJsonLd !== null): ?>
<script type="application/ld+json"><?= json_encode($seoJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?php endif ?>
<title><?= esc($titleText) ?></title>
<?php if ($favicon = setting('site_favicon')): ?>
<link rel="icon" type="image/x-icon" href="<?= esc(media_url($favicon), 'attr') ?>">
<?php endif ?>
