<?php

namespace Config;

// Create a new instance of our RouteCollection class.
$routes = Services::routes();

// Load the system's routing file first, so that the app and ENVIRONMENT
// can override as needed.
if (file_exists(SYSTEMPATH . 'Config/Routes.php'))
{
	require SYSTEMPATH . 'Config/Routes.php';
}

/**
 * --------------------------------------------------------------------
 * Router Setup (MUST be before route definitions)
 * --------------------------------------------------------------------
 */
$routes->setDefaultNamespace('App\Controllers');
$routes->setDefaultController('Dashboard');
$routes->setDefaultMethod('index');
$routes->setTranslateURIDashes(false);
$routes->set404Override();
$routes->setAutoRoute(true);

/*
|--------------------------------------------------------------------------
| Dashboard
|--------------------------------------------------------------------------
*/
$routes->get('/', 'Dashboard::index');
$routes->get('dashboard', 'Dashboard::index');
$routes->get('dashboard/notifications', 'Dashboard::notifications');
$routes->get('dashboard/applications', 'Dashboard::applications');
$routes->get('dashboard/launch/(:segment)', 'Dashboard::launch/$1');
$routes->post('dashboard/launch/choose', 'Dashboard::launchChoose');
$routes->match(['get', 'post'], 'procurement/employee-directory', 'Factor\\ModuleEmployeeDirectoryController::page/procurement');
$routes->match(['get', 'post'], 'asset-management/employee-directory', 'Factor\ModuleEmployeeDirectoryController::page/asset-management');
$routes->match(['get', 'post'], 'sales/employee-directory', 'Factor\ModuleEmployeeDirectoryController::page/sales');
$routes->match(['get', 'post'], 'dms/employee-directory', 'Factor\ModuleEmployeeDirectoryController::page/dms');



/*
|--------------------------------------------------------------------------
| TagLink + Sticker Studio + Sticker Form
|--------------------------------------------------------------------------

*/
if (is_file(APPPATH . 'Config/sticker_stu_routes.php')) {
	require APPPATH . 'Config/sticker_stu_routes.php';
}






/*
 * --------------------------------------------------------------------
 * Route Definitions
 * --------------------------------------------------------------------
 */
// $routes->post('items/saveparameters', 'Items::saveParameters');
// $routes->match(['get', 'post'], 'items/api_page_linking/(:num)', 'Items::api_page_linking/$1');
$routes->post('items/update_linking_data', 'Items::update_linking_data');

$routes->post('items/delete_param', 'Items::delete_param');
$routes->post('items/add_param', 'Items::add_param');
$routes->post('items/update_page_data', 'Items::update_page_data');
// ✅ Orders API Routes
$routes->post('orders/save', 'OrderController::save');
$routes->post('orders/status/(:num)', 'OrderController::updateStatus/$1');
$routes->get('orders', 'OrderController::getOrders');
$routes->get('orders/stream', 'OrderController::streamOrders');
$routes->get('orders/stream-status/(:num)', 'OrderController::streamOrderStatus/$1');
$routes->get('items/getDeviceTypes', 'Items::getDeviceTypes');
// $routes->get('items/sticker_form/(:any)', 'Items::sticker_form/$1');
$routes->get('items/sticker_form', 'Items::sticker_form');

$routes->post('items/saveFields', 'Items::saveFields');
$routes->get('items/getFields', 'Items::getFields');
$routes->get('generated-form', 'Items::generatedForm');
$routes->get('items/view/(:any)', 'Items::viewStickerForm/$1');
$routes->get('items/product_description/(:any)', 'Items::product_description/$1');
$routes->get('items/sticker_edit', 'Items::sticker_edit');
$routes->get('items/product_description_form/(:num)', 'Items::product_description_form/$1');
$routes->post('items/save_product_description', 'Items::save_product_description');
$routes->get('items/getNodeIdsAllTables', 'Items::getNodeIdsAllTables');
$routes->get('items/getNodeId', 'Items::getNodeId');
// $routes->post('items/saveFields', 'Items::saveFields');
// $routes->get('items/getFields', 'Items::getFields');
$routes->get('items/sticker_form/(:num)', 'Items::sticker_form/$1');
// $routes->post('items/deleteFieldPosition', 'Items::deleteFieldPosition');
// $routes->post('items/deleteFieldPosition', 'Items::deleteFieldPosition', ['filter' => 'csrf']); // if csrf enabled, pass token
$routes->post('items/deleteFieldPosition', 'Items::deleteFieldPosition');
$routes->post('items/saveStickerFields', 'Items::saveStickerFields');


// $routes->get('items/viewStickerForm/(:any)', 'Items::viewStickerForm/$1');
$routes->get('items/printer_list', 'Items::listPrinters');
$routes->post('items/printer_info', 'Items::getPrinterInfo');
$routes->get('/items/printer_page', 'ItemsController::printerPage');


// $routes->post('items/check_duplicate_parameter', 'Items::check_duplicate_parameter');


$routes->get('/forms/device/select_mode/167', 'Forms::selectModel');

//$routes->get('/device/select_model/(:num)', 'DeviceController::selectModel/$1');
$routes->get('/device/page/(:num)/(:num)', 'DeviceController::display/$1/$2');


$routes->get('/view-ui-type', 'Forms::index');



//custom routing for custom pages
//this route will move 'about/any-text' to 'domain.com/about/index/any-text'
$routes->add('about/(:any)', 'about/$1');



// Employee management system

$routes->get('ems/admin', 'Ems_Controller::index');
$routes->get('ems/admin/page/(:segment)', 'Ems_Controller::page/$1');
/*
 * --------------------------------------------------------------------
 * Additional Routing
 * --------------------------------------------------------------------
 *
 * There will often be times that you need additional routing and you
 * need it to be able to override any defaults in this file. Environment
 * based routes is one such time. require() additional route files here
 * to make that happen.
 *
 * You will have access to the $routes object within that file without
 * needing to reload it.
 */
if (file_exists(APPPATH . 'Config/' . ENVIRONMENT . '/Routes.php'))
{
	require APPPATH . 'Config/' . ENVIRONMENT . '/Routes.php';
}


require APPPATH . 'Config/DmsApiRoutes.php';
require APPPATH . 'Config/DmsRoutes.php';

if (is_file(APPPATH . 'Config/HRMS_Routes.php')) {
    require APPPATH . 'Config/HRMS_Routes.php';
}

if (is_file(APPPATH . 'Config/Inventory_Routes.php')) {
    require APPPATH . 'Config/Inventory_Routes.php';
}


if (is_file(APPPATH . 'Config/FinanceRoutes.php')) {
    require APPPATH . 'Config/FinanceRoutes.php';
}

if (is_file(APPPATH . 'Config/Erp_Routes.php')) {
    require APPPATH . 'Config/Erp_Routes.php';
}

// Customer Support must load before any Factor placeholder for the same path.
if (is_file(APPPATH . 'Config/CustomerSupportRoutes.php')) {
    require APPPATH . 'Config/CustomerSupportRoutes.php';
}

if (is_file(APPPATH . 'Config/Factor_Routes.php')) {
    require APPPATH . 'Config/Factor_Routes.php';
}

if (is_file(APPPATH . 'Config/APIGuideRoutes.php')) {
    require APPPATH . 'Config/APIGuideRoutes.php';
}

// Underscore URL (Factor key) → hyphen route group used by Customer Support.
$routes->addRedirect('customer_support', 'customer-support', 302);
$routes->addRedirect('customer_support/(:any)', 'customer-support/$1', 302);

// Temporary CS/Factor diagnostic — DELETE controller + this route after use.
$routes->get('cs-factor-diag', 'CsFactorDiagController::index');

$routes->match(['get', 'post'], 'finance/employee-directory/delete-employee', 'finance\FinanceEmployeeDirectoryController::deleteEmployee');
$routes->match(['get', 'post'], 'finance/employee-directory/delete_employee', 'finance\FinanceEmployeeDirectoryController::deleteEmployee');
$routes->match(['get', 'post'], 'finance/employee-directory/offboard-employee', 'finance\FinanceEmployeeDirectoryController::deleteEmployee');

if (is_file(APPPATH . 'Config/ProcurementRoutes.php')) {
    require APPPATH . 'Config/ProcurementRoutes.php';
}

if (is_file(APPPATH . 'Config/Sales_Routes.php')) {
    require APPPATH . 'Config/Sales_Routes.php';
}
if (is_file(APPPATH . 'Config/Crm_Routes.php')) {
    require APPPATH . 'Config/Crm_Routes.php';
}
if (is_file(APPPATH . 'Config/Home_Routes.php')) {
    require APPPATH . 'Config/Home_Routes.php';
}
if (is_file(APPPATH . 'Config/AssetManagementRoutes.php')) {
    require APPPATH . 'Config/AssetManagementRoutes.php';
}

if (is_file(APPPATH . 'Config/ControlCenter-routes.php')) {
	require APPPATH . 'Config/ControlCenter-routes.php';
}
if(is_file(APPPATH . 'Config/CustomerSupportRoutes.php')){
    require APPPATH . 'Config/CustomerSupportRoutes.php';
}



// Finance shell dynamic company/user context
$routes->get('finance/shell/context', 'finance\FinanceController::shellContext');
$routes->post('finance/shell/company/save', 'finance\FinanceController::saveCompanyProfile');
$routes->post('finance/shell/user/save', 'finance\FinanceController::saveUserProfile');
