<?php
/**
 * Finance API sub-module controller routes.
 * Add this inside your existing app/Config/FinanceRoutes.php file, preferably
 * inside the api/v1/finance route group. The namespace must match your API
 * controller namespace: APIs\V1\finance.
 */

$routes->group('api/v1/finance', ['namespace' => 'APIs\V1\finance'], function ($routes) {
    $financeApiModules = array(
        'company-setup' => 'CompanySetupApiController',
        'gl' => 'GeneralLedgerApiController',
        'vouchers' => 'VouchersApiController',
        'ap' => 'AccountsPayableApiController',
        'ar' => 'AccountsReceivableApiController',
        'inventory-finance' => 'InventoryFinanceApiController',
        'assets-master' => 'AssetsApiController',
        'budget' => 'BudgetControlsApiController',
        'bank' => 'BankingCashApiController',
        'reports' => 'ReportsApiController',
        'payroll-finance' => 'PayrollFinanceApiController',
        'tax' => 'TaxManagementApiController',
        'requests' => 'FinanceRequestsApiController',
    );

    foreach ($financeApiModules as $slug => $controller) {
        $routes->get($slug . '/resources', $controller . '::resources');
        $routes->get($slug . '/summary/(:segment)', $controller . '::summary/$1');
        $routes->get($slug . '/(:segment)', $controller . '::list/$1');
        $routes->get($slug . '/(:segment)/(:segment)', $controller . '::show/$1/$2');
        $routes->post($slug . '/(:segment)', $controller . '::create/$1');
        $routes->put($slug . '/(:segment)/(:segment)', $controller . '::update/$1/$2');
        $routes->post($slug . '/(:segment)/(:segment)', $controller . '::update/$1/$2');
        $routes->post($slug . '/(:segment)/(:segment)/status', $controller . '::status/$1/$2');
    }

    // ERP Universal Request Format support for local Finance request mirroring.
    // Cross-module creation should still use /APIs/V1/erp/requests.php as canonical bridge.
    $routes->get('requests/universal/contract', 'FinanceRequestsApiController::universalContract');
    $routes->post('requests/universal', 'FinanceRequestsApiController::createUniversal');
});
