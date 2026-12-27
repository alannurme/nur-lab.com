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
$routes->get('resources', 'Pages::resources');
$routes->get('sms-subscription', 'Pages::smsSubscription');
$routes->get('sms-subscription.php', 'Pages::smsSubscription');
$routes->match(['GET', 'POST'], 'resource/(:segment)', 'Pages::resource/$1');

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
    $routes->get('contact', 'Pages::contact');
    $routes->get('contact.php', 'Pages::contact');
    $routes->get('privacy-policy', 'Pages::sitePage/privacy-policy');
    $routes->get('privacy-policy.php', 'Pages::sitePage/privacy-policy');
    $routes->get('terms-conditions', 'Pages::sitePage/terms-conditions');
    $routes->get('terms-conditions.php', 'Pages::sitePage/terms-conditions');
    $routes->get('refund-policy', 'Pages::sitePage/refund-policy');
    $routes->get('refund-policy.php', 'Pages::sitePage/refund-policy');
    $routes->get('cookie-policy', 'Pages::sitePage/cookie-policy');
    $routes->get('cookie-policy.php', 'Pages::sitePage/cookie-policy');
    $routes->get('disclaimer', 'Pages::sitePage/disclaimer');
    $routes->get('disclaimer.php', 'Pages::sitePage/disclaimer');
    $routes->get('acceptable-use-policy', 'Pages::sitePage/acceptable-use-policy');
    $routes->get('acceptable-use-policy.php', 'Pages::sitePage/acceptable-use-policy');
    $routes->get('faq', 'Pages::faq');
    $routes->get('faq.php', 'Pages::faq');
    $routes->get('careers', 'Pages::careers');
    $routes->get('careers.php', 'Pages::careers');
    $routes->get('pricing', 'Pages::pricing');
    $routes->get('pricing.php', 'Pages::pricing');
    $routes->get('sms-subscription', 'Pages::smsSubscription');
    $routes->get('sms-subscription.php', 'Pages::smsSubscription');
    $routes->get('dynamic.php', 'Pages::dynamicQuery');
    $routes->get('service_detail.php', 'Pages::serviceQuery');
    $routes->get('tool_detail.php', 'Pages::toolQuery');
    $routes->get('blog-single.php', 'Pages::blogQuery');
    $routes->get('page/(:segment)', 'Pages::dynamic/$1');
    $routes->match(['GET', 'POST'], 'logout.php', 'Api\\LogoutController::index');
    $routes->match(['GET', 'POST'], 'logout', 'Api\\LogoutController::index');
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
$routes->match(['GET', 'POST'], 'api/logout.php', 'Api\\LogoutController::index');
$routes->get('sitemap.xml', 'Pages::sitemapXml');
$routes->get('sitemap.php', 'Pages::sitemap');
$routes->get('sitemap', 'Pages::sitemap');
$routes->get('ads.txt', 'AdsTxt::index');
$routes->match(['GET', 'POST'], 'share.php', 'LegacyShareController::index');
$routes->match(['GET', 'POST'], 'backend/api/(:segment)', 'LegacyBackendApiController::handle/$1');
$routes->match(['GET', 'POST'], 'api/gemini_proxy', 'Api\\GeminiProxyController::index');
$routes->get('api/currency', 'Api\\CurrencyController::index');
$routes->get('api/currency.php', 'Api\\CurrencyController::index');

$routes->group('api/license', static function (RouteCollection $routes) {
    $routes->match(['GET', 'POST'], 'verify', 'Api\\LicenseController::verify');
    $routes->match(['GET', 'POST'], 'activate', 'Api\\LicenseController::activate');
    $routes->match(['GET', 'POST'], 'deactivate', 'Api\\LicenseController::deactivate');
    $routes->match(['GET', 'POST'], 'status', 'Api\\LicenseController::status');
    $routes->match(['GET', 'POST'], 'update', 'Api\\LicenseController::update');
    $routes->match(['GET', 'POST'], 'download', 'Api\\LicenseController::download');
    $routes->post('github-webhook', 'Api\\LicenseController::githubWebhook');
});

$routes->group('api/tracker', static function (RouteCollection $routes) {
    $routes->match(['GET', 'POST', 'OPTIONS'], 'register', 'Api\\TrackerController::register');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'heartbeat', 'Api\\TrackerController::heartbeat');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'location', 'Api\\TrackerController::location');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'commands', 'Api\\TrackerController::commands');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'command-result', 'Api\\TrackerController::commandResult');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'media', 'Api\\TrackerController::media');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'drive-token', 'Api\\TrackerController::driveToken');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'snapshot', 'Api\\TrackerController::snapshot');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'webrtc/signal', 'Api\\TrackerController::webrtcSignal');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'webrtc/signals', 'Api\\TrackerController::webrtcSignals');
});

$routes->group('api/chat', static function (RouteCollection $routes) {
    $routes->match(['GET', 'POST', 'OPTIONS'], 'config', 'Api\\ChatController::config');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'send', 'Api\\ChatController::send');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'messages', 'Api\\ChatController::messages');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'widget/config', 'Api\\ChatController::widgetConfig');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'widget/send', 'Api\\ChatController::widgetSend');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'widget/messages', 'Api\\ChatController::widgetMessages');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'admin/conversations', 'Api\\ChatController::adminConversations');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'admin/messages', 'Api\\ChatController::adminMessages');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'admin/reply', 'Api\\ChatController::adminReply');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'admin/status', 'Api\\ChatController::adminStatus');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'admin/delete', 'Api\\ChatController::adminDelete');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'admin/ai-models', 'Api\\ChatController::adminAiModels');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'admin/ai-toggle', 'Api\\ChatController::adminAiToggle');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'admin/ai-chat', 'Api\\ChatController::adminAiChat');
});

$routes->group('api/sms', static function (RouteCollection $routes) {
    $routes->match(['GET', 'POST', 'OPTIONS'], 'send', 'Api\\SmsController::send');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'send-bulk', 'Api\\SmsController::sendBulk');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'balance', 'Api\\SmsController::balance');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'packages', 'Api\\SmsController::packages');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'status/(:segment)', 'Api\\SmsController::status/$1');
    $routes->match(['GET', 'POST', 'OPTIONS'], 'logs', 'Api\\SmsController::logs');
});

$routes->group('admin', static function (RouteCollection $routes) {
    $routes->get('login', 'Admin\\AuthController::login');
    $routes->post('login', 'Admin\\AuthController::attempt');
    $routes->match(['GET', 'POST'], 'logout', 'Admin\\AuthController::logout');
    $routes->match(['GET', 'POST'], 'api/save_tool_record.php', 'Admin\\LegacyApiController::handle/save_tool_record');
    $routes->match(['GET', 'POST'], 'api/switch_back.php', 'Admin\\LegacyApiController::handle/switch_back');
    $routes->get('login.php', 'Admin\\AuthController::login');
    $routes->post('login.php', 'Admin\\AuthController::attempt');
    $routes->match(['GET', 'POST'], 'logout.php', 'Admin\\AuthController::logout');
    $routes->get('2fa', 'Admin\\AuthController::twoFactorVerify');
    $routes->post('2fa', 'Admin\\AuthController::attemptTwoFactor');
    $routes->post('2fa/resend', 'Admin\\AuthController::resendTwoFactor');

    $routes->group('', ['filter' => 'adminAuth'], static function (RouteCollection $routes) {
        $routes->match(['GET', 'POST'], '/', 'Admin\\DashboardController::index');
        $routes->match(['GET', 'POST'], 'dashboard', 'Admin\\LegacyPageController::show/dashboard');
        $routes->match(['GET', 'POST'], 'dashboard.php', 'Admin\\LegacyPageController::show/dashboard');
        $routes->get('orders', 'Admin\\OrderController::index');
        $routes->match(['GET', 'POST'], 'orders/(:num)', 'Admin\\OrderController::show/$1');
        $routes->get('orders/(:num)/invoices/(:num)', 'Admin\\OrderController::invoice/$1/$2');
        $routes->get('orders/(:num)/files/(:num)/download', 'Admin\\OrderController::downloadFile/$1/$2');
        $routes->post('orders/(:num)/delete', 'Admin\\OrderController::delete/$1');
        $routes->get('resources', 'Admin\\ResourceController::index');
        $routes->match(['GET', 'POST'], 'resources/create', 'Admin\\ResourceController::create');
        $routes->match(['GET', 'POST'], 'resources/categories', 'Admin\\ResourceController::categories');
        $routes->post('resources/categories/delete/(:num)', 'Admin\\ResourceController::categoryDelete/$1');
        $routes->get('resources/orders', 'Admin\\ResourceController::orders');
        $routes->get('resources/orders/(:num)', 'Admin\\ResourceController::orderShow/$1');
        $routes->post('resources/orders/(:num)/status', 'Admin\\ResourceController::orderStatus/$1');
        $routes->post('resources/orders/(:num)/delete', 'Admin\\ResourceController::orderDelete/$1');
        $routes->get('resources/licenses', 'Admin\\ResourceController::licenses');
        $routes->match(['GET', 'POST'], 'resources/licenses/create', 'Admin\\ResourceController::licenseCreate');
        $routes->post('resources/licenses/(:num)/status', 'Admin\\ResourceController::licenseStatus/$1');
        $routes->post('resources/licenses/(:num)/delete', 'Admin\\ResourceController::licenseDelete/$1');
        $routes->get('resources/api-docs', 'Admin\\ResourceController::apiDocs');
        $routes->match(['GET', 'POST'], 'resources/github', 'Admin\\ResourceController::githubConnect');
        $routes->get('resources/github/oauth', 'Admin\\ResourceController::githubOAuthStart');
        $routes->get('resources/github/callback', 'Admin\\ResourceController::githubOAuthCallback');
        $routes->post('resources/github/disconnect', 'Admin\\ResourceController::githubDisconnect');
        $routes->get('resources/github/repos', 'Admin\\ResourceController::githubReposJson');
        $routes->match(['GET', 'POST'], 'resources/edit/(:num)', 'Admin\\ResourceController::edit/$1');
        $routes->post('resources/delete/(:num)', 'Admin\\ResourceController::delete/$1');
        $routes->post('resources/toggle/(:num)', 'Admin\\ResourceController::toggle/$1');
        $routes->post('resources/reorder/(:num)', 'Admin\\ResourceController::updateOrder/$1');
        $routes->get('section/(:segment)', 'Admin\\SectionController::show/$1');
        $routes->match(['GET', 'POST'], 'profile', 'Admin\\ProfileController::index');
        $routes->match(['GET', 'POST'], 'pages/(:segment)', 'Admin\\LegacyPageController::show/$1');
        $routes->match(['GET', 'POST'], 'tracker/devices', 'Admin\\TrackerController::devices');
        $routes->match(['GET', 'POST'], 'tracker/device/(:num)', 'Admin\\TrackerController::device/$1');
        $routes->post('tracker/command', 'Admin\\TrackerController::command');
        $routes->post('tracker/device/(:num)/update', 'Admin\\TrackerController::updateDevice/$1');
        $routes->post('tracker/device/(:num)/delete', 'Admin\\TrackerController::deleteDevice/$1');
        $routes->post('tracker/device/(:num)/watch', 'Admin\\TrackerController::watch/$1');
        $routes->post('tracker/device/(:num)/clear-locations', 'Admin\\TrackerController::clearLocations/$1');
        $routes->get('tracker/device/(:num)/route', 'Admin\\TrackerController::route/$1');
        $routes->post('tracker/device/(:num)/webrtc/signal', 'Admin\\TrackerController::webrtcSignal/$1');
        $routes->get('tracker/device/(:num)/webrtc/signals', 'Admin\\TrackerController::webrtcSignals/$1');
        $routes->post('tracker/media/(:num)/delete', 'Admin\\TrackerController::deleteMedia/$1');
        $routes->post('tracker/enroll-key', 'Admin\\TrackerController::enrollKey');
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
    $routes->match(['GET', 'POST'], 'logout', 'User\\AuthController::logout');
    $routes->get('2fa', 'User\\AuthController::twoFactorVerify');
    $routes->post('2fa', 'User\\AuthController::attemptTwoFactor');
    $routes->post('2fa/resend', 'User\\AuthController::resendTwoFactor');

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
        $routes->get('subscriptions', 'User\\DashboardController::subscriptions');
        $routes->get('sms', 'User\\DashboardController::sms');
        $routes->post('sms/checkout/(:num)', 'User\\DashboardController::smsCheckout/$1');
        $routes->get('sms/api-docs', 'User\\DashboardController::smsApiDocs');
        $routes->get('passwords', 'User\\DashboardController::passwords');
        $routes->get('meetings', 'User\\DashboardController::meetings');
        $routes->get('resources', 'User\\DashboardController::resources');
        $routes->get('resource-orders', 'User\\DashboardController::resourceOrders');
        $routes->match(['GET', 'POST'], 'resource/(:segment)', 'User\\DashboardController::resource/$1');
    });
});