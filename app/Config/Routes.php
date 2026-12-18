<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

// Base-URL service routes (without the /pages prefix)
$routes->get('services', 'Pages::services');
$routes->get('services.php', 'Pages::services');
$routes->match(['GET', 'POST'], 'service/(:segment)', 'Pages::service/$1');
$routes->get('saas-service', 'Pages::saasService');
$routes->get('saas-service.php', 'Pages::saasService');

$routes->group('pages', static function (RouteCollection $routes) {
    $routes->get('services', 'Pages::servicesLegacyRedirect');
    $routes->get('services.php', 'Pages::servicesLegacyRedirect');
    $routes->match(['GET', 'POST'], 'service/(:segment)', 'Pages::serviceLegacyRedirect/$1');
    $routes->get('tools', 'Pages::tools');
    $routes->get('tools.php', 'Pages::tools');
    $routes->get('tool/(:segment)', 'Pages::tool/$1');
    $routes->get('saas-service', 'Pages::saasService');
    $routes->get('saas-service.php', 'Pages::saasService');
    $routes->get('blogs', 'Pages::blogs');
    $routes->get('blogs.php', 'Pages::blogs');
    $routes->get('blog/(:segment)', 'Pages::blog/$1');
    $routes->get('team', 'Pages::team');
    $routes->get('team.php', 'Pages::team');
    $routes->get('about', 'Pages::about');
    $routes->get('about.php', 'Pages::about');
    $routes->get('pricing', 'Pages::pricing');
    $routes->get('pricing.php', 'Pages::pricing');
    $routes->get('dynamic.php', 'Pages::dynamicQuery');
    $routes->get('service_detail.php', 'Pages::serviceQuery');
    $routes->get('tool_detail.php', 'Pages::toolQuery');
    $routes->get('blog-single.php', 'Pages::blogQuery');
    $routes->get('page/(:segment)', 'Pages::dynamic/$1');
    $routes->get('logout.php', 'Api\\LogoutController::index');
    $routes->get('logout', 'Api\\LogoutController::index');
    $routes->match(['GET', 'POST'], 'forgot_password.php', 'Pages::forgotPassword');
    $routes->match(['GET', 'POST'], 'forgot_password', 'Pages::forgotPassword');
    $routes->match(['GET', 'POST'], 'reset_password.php', 'Pages::resetPassword');
    $routes->match(['GET', 'POST'], 'reset_password', 'Pages::resetPassword');
    $routes->get('payment_return.php', 'PaymentController::paymentReturn');
    $routes->get('payment_return', 'PaymentController::paymentReturn');
    $routes->match(['GET', 'POST'], 'payment_webhook.php', 'PaymentController::webhook');
    $routes->match(['GET', 'POST'], 'payment_webhook', 'PaymentController::webhook');
});

$routes->match(['GET', 'POST'], 'api/gemini_proxy.php', 'Api\\GeminiProxyController::index');
$routes->get('api/logout.php', 'Api\\LogoutController::index');
$routes->get('sitemap.php', 'Pages::sitemap');
$routes->get('sitemap', 'Pages::sitemap');
$routes->match(['GET', 'POST'], 'share.php', 'LegacyShareController::index');
$routes->match(['GET', 'POST'], 'backend/api/(:segment)', 'LegacyBackendApiController::handle/$1');
$routes->match(['GET', 'POST'], 'api/gemini_proxy', 'Api\\GeminiProxyController::index');

$routes->group('admin', static function (RouteCollection $routes) {
    $routes->get('login', 'Admin\\AuthController::login');
    $routes->post('login', 'Admin\\AuthController::attempt');
    $routes->get('logout', 'Admin\\AuthController::logout');
    $routes->match(['GET', 'POST'], 'api/save_tool_record.php', 'Admin\\LegacyApiController::handle/save_tool_record');
    $routes->match(['GET', 'POST'], 'api/switch_back.php', 'Admin\\LegacyApiController::handle/switch_back');
    $routes->get('login.php', 'Admin\\AuthController::login');
    $routes->post('login.php', 'Admin\\AuthController::attempt');
    $routes->get('logout.php', 'Admin\\AuthController::logout');

    $routes->group('', ['filter' => 'adminAuth'], static function (RouteCollection $routes) {
        $routes->get('/', 'Admin\\DashboardController::index');
        $routes->match(['GET', 'POST'], 'dashboard', 'Admin\\LegacyPageController::show/dashboard');
        $routes->match(['GET', 'POST'], 'dashboard.php', 'Admin\\LegacyPageController::show/dashboard');
        $routes->get('orders', 'Admin\\OrderController::index');
        $routes->match(['GET', 'POST'], 'orders/(:num)', 'Admin\\OrderController::show/$1');
        $routes->get('orders/(:num)/invoices/(:num)', 'Admin\\OrderController::invoice/$1/$2');
        $routes->get('orders/(:num)/files/(:num)/download', 'Admin\\OrderController::downloadFile/$1/$2');
        $routes->post('orders/(:num)/delete', 'Admin\\OrderController::delete/$1');
        $routes->get('section/(:segment)', 'Admin\\SectionController::show/$1');
        $routes->match(['GET', 'POST'], 'profile', 'Admin\\ProfileController::index');
        $routes->match(['GET', 'POST'], 'pages/(:segment)', 'Admin\\LegacyPageController::show/$1');
        $routes->post('section/(:segment)/delete/(:num)', 'Admin\\SectionController::delete/$1/$2');
        $routes->match(['GET', 'POST'], 'api/(:segment)', 'Admin\\LegacyApiController::handle/$1');
    });
});

$routes->group('user', static function (RouteCollection $routes) {
    $routes->get('login', 'User\\AuthController::login');
    $routes->post('login', 'User\\AuthController::attempt');
    $routes->get('register', 'User\\AuthController::register');
    $routes->post('register', 'User\\AuthController::attemptRegister');
    $routes->get('verify-email', 'User\\AuthController::verifyEmail');
    $routes->post('verify-email', 'User\\AuthController::attemptVerifyEmail');
    $routes->post('resend-verification', 'User\\AuthController::resendVerification');
    $routes->get('logout', 'User\\AuthController::logout');

    $routes->group('', ['filter' => 'userAuth'], static function (RouteCollection $routes) {
        $routes->get('/', 'User\\DashboardController::index');
        $routes->get('dashboard', 'User\\DashboardController::index');
        $routes->get('orders', 'User\\DashboardController::orders');
        $routes->match(['GET', 'POST'], 'orders/(:num)', 'User\\DashboardController::orderDetail/$1');
        $routes->get('orders/(:num)/invoices/(:num)', 'User\\DashboardController::invoice/$1/$2');
        $routes->get('orders/(:num)/files/(:num)/download', 'User\\DashboardController::downloadFile/$1/$2');
        $routes->match(['GET', 'POST'], 'profile', 'User\\DashboardController::profile');
        $routes->get('services', 'User\\DashboardController::services');
        $routes->match(['GET', 'POST'], 'service/(:segment)', 'User\\DashboardController::service/$1');
        $routes->get('tools', 'User\\DashboardController::tools');
        $routes->get('tool/(:segment)', 'User\\DashboardController::tool/$1');
        $routes->get('saas-service', 'User\\DashboardController::saasService');
    });
});