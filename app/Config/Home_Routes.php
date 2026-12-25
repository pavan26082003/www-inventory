<?php

defined('SYSTEMPATH') || exit('No direct script access allowed');

/**
 * Home module routes — combined CRM + Sales overview.
 *
 * @var \CodeIgniter\Router\RouteCollection $routes
 */

$routes->get('home', 'Home\HomeController::index');
$routes->get('home/admin', 'Home\HomeController::index');
$routes->get('home/admin/context', 'Home\HomeController::context');

$homeApi = static function ($routes) {
    $routes->get('dashboard', 'HomeDashboardApiController::overview');
    $routes->get('health', 'HomeController::context');
};

$routes->group('api/v1/home', ['namespace' => 'App\\Controllers\\Home'], $homeApi);
$routes->group('api/home', ['namespace' => 'App\\Controllers\\Home'], $homeApi);
