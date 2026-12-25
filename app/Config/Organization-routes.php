<?php

/**
 * Read-only Factor organization API.
 * /api/v1/organization/*
 *
 * @var CodeIgniter\Router\RouteCollection $routes
 */

if (!isset($routes) || defined('ORGANIZATION_ROUTES_REGISTERED')) {
    return;
}

define('ORGANIZATION_ROUTES_REGISTERED', true);

$routes->group('api/v1/organization', static function ($routes) {
    $routes->get('companies', '\\Api\\V1\\Organization\\OrganizationApiController::companies');
    $routes->get('companies/(:segment)', '\\Api\\V1\\Organization\\OrganizationApiController::company/$1');
    $routes->get('companies/(:segment)/branches', '\\Api\\V1\\Organization\\OrganizationApiController::branches/$1');
    $routes->get('branches/(:segment)', '\\Api\\V1\\Organization\\OrganizationApiController::branch/$1');
    $routes->get('companies/(:segment)/branches/(:segment)', '\\Api\\V1\\Organization\\OrganizationApiController::branchMembership/$1/$2');
});
