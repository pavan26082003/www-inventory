<?php

/*
|--------------------------------------------------------------------------
| FinCore Roles & Permissions routes
|--------------------------------------------------------------------------
| Add these routes inside app/Config/Routes.php or your finance routes file.
| Keep your existing finance routes also.
|
| PHP 7.4.33 compatible.
*/

$routes->get('finance/roles-permissions/data', 'FinanceRolesPermissionsController::data');
$routes->post('finance/roles-permissions/role', 'FinanceRolesPermissionsController::saveRole');
$routes->post('finance/roles-permissions/role/(:num)', 'FinanceRolesPermissionsController::saveRole/$1');
$routes->post('finance/roles-permissions/role/(:num)/delete', 'FinanceRolesPermissionsController::deleteRole/$1');
$routes->post('finance/roles-permissions/permission', 'FinanceRolesPermissionsController::togglePermission');
$routes->post('finance/roles-permissions/user-role', 'FinanceRolesPermissionsController::assignUserRole');
