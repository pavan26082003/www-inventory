<?php

/**
 * ERP Module Users / Access / Integration HTTP API routes.
 * Physical handlers live under API/V1/Erp/*.php for AMPPS direct access;
 * these CI routes provide /api/v1/erp/* aliases via thin controllers.
 * PHP 7.4.33 compatible.
 */

if (!isset($routes)) {
    return;
}

$erpApi = static function ($routes) {
    $routes->get('health', 'ErpModuleUsersApiController::health');
    $routes->match(['get', 'post'], 'module-users', 'ErpModuleUsersApiController::index');
    $routes->post('module-users/provision', 'ErpEmployeeProvisioningApiController::provision');
    $routes->post('provision', 'ErpEmployeeProvisioningApiController::provision');
    $routes->match(['get', 'post'], 'module-access/check', 'ErpModuleAccessApiController::check');
    $routes->get('module-users/(:num)/access', 'ErpModuleAccessApiController::userAccess/$1');
    $routes->match(['patch', 'post'], 'module-users/(:num)/access', 'ErpModuleAccessApiController::patchUserAccess/$1');
    $routes->match(['get', 'post'], 'module-access', 'ErpModuleAccessApiController::index');
    $routes->match(['get', 'post'], 'integrations', 'ErpIntegrationsApiController::index');
    $routes->get('access-sync/health', 'ErpAccessSyncApiController::health');
    $routes->post('access-sync/suspend', 'ErpAccessSyncApiController::suspend');
    $routes->match(['get', 'post'], 'access-sync/reconcile', 'ErpAccessSyncApiController::reconcile');
};

$routes->group('api/v1/erp', ['namespace' => 'Api\\V1\\Erp'], $erpApi);
$routes->group('api/erp', ['namespace' => 'Api\\V1\\Erp'], $erpApi);
