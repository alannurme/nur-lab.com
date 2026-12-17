<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

$routes->group('pages', static function (RouteCollection $routes) {
    $routes->get('services', 'Pages::services');
    $routes->get('services.php', 'Pages::services');
    $routes->get('service/(:segment)', 'Pages::service/$1');
    $routes->get('tools', 'Pages::tools');
    $routes->get('tools.php', 'Pages::tools');
    $routes->get('tool/(:segment)', 'Pages::tool/$1');
    $routes->get('blogs', 'Pages::blogs');
    $routes->get('blogs.php', 'Pages::blogs');
    $routes->get('blog/(:segment)', 'Pages::blog/$1');
    $routes->get('team', 'Pages::team');
    $routes->get('team.php', 'Pages::team');
    $routes->get('about', 'Pages::about');
    $routes->get('about.php', 'Pages::about');
    $routes->get('pricing', 'Pages::pricing');
    $routes->get('pricing.php', 'Pages::pricing');
    $routes->get('contact', 'Pages::contact');
    $routes->get('contact.php', 'Pages::contact');
});

$routes->group('admin', static function (RouteCollection $routes) {
    $routes->get('login', 'Admin\AuthController::login');
    $routes->post('login', 'Admin\AuthController::attempt');
    $routes->get('logout', 'Admin\AuthController::logout');

    $routes->group('', ['filter' => 'adminAuth'], static function (RouteCollection $routes) {
        $routes->get('/', 'Admin\DashboardController::index');
        $routes->match(['GET', 'POST'], 'dashboard', 'Admin\DashboardController::index');
        $routes->get('section/(:segment)', 'Admin\SectionController::show/$1');
        $routes->post('section/(:segment)/delete/(:num)', 'Admin\SectionController::delete/$1/$2');
    });
});
