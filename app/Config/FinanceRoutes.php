<?php

defined('SYSTEMPATH') || exit('No direct script access allowed');

/**
 * Finance page routes and JSON APIs.
 * JSON lives in API/V1/Finance. The page controller only renders the shell.
 *
 * @var \CodeIgniter\Router\RouteCollection $routes
 */

if (!function_exists('finance_apply_csrf_excludes')) {
    function finance_apply_csrf_excludes()
    {
        if (!function_exists('config')) {
            return;
        }
        $extra = array(
            'api/v1/finance',
            'api/v1/finance/*',
            'api/finance',
            'api/finance/*',
        );
        try {
            $rise = config('Rise');
            if (is_object($rise)) {
                $current = isset($rise->app_csrf_exclude_uris) && is_array($rise->app_csrf_exclude_uris) ? $rise->app_csrf_exclude_uris : array();
                $rise->app_csrf_exclude_uris = array_values(array_unique(array_merge($current, $extra)));
            }
            $filters = config('Filters');
            if (!is_object($filters)) {
                return;
            }
            $except = array();
            if (isset($filters->globals['before']['csrf']['except']) && is_array($filters->globals['before']['csrf']['except'])) {
                $except = $filters->globals['before']['csrf']['except'];
            }
            $except = array_values(array_unique(array_merge($except, $extra)));
            if (!isset($filters->globals['before']) || !is_array($filters->globals['before'])) {
                $filters->globals['before'] = array();
            }
            if (isset($filters->globals['before']['csrf']) || (is_object(config('App')) && !empty(config('App')->csrf_protection))) {
                $filters->globals['before']['csrf'] = array('except' => $except);
            }
        } catch (\Throwable $e) {
            return;
        }
    }
}
finance_apply_csrf_excludes();

$routes->get('finance', 'Finance\\FinanceController::index');
$routes->get('finance/main', 'Finance\\FinanceController::index');
$routes->get('finance/admin', 'Finance\\FinanceController::index');
$routes->get('finance/page/(:segment)/(:segment)', 'Finance\\FinanceController::page/$1/$2');

$financeApi = static function ($routes) {
    $routes->get('health', 'FinanceApiController::health');
    $routes->get('bootstrap', 'FinanceApiController::bootstrap');
    $routes->get('access', 'FinanceApiController::access');
    $routes->get('home/dashboard', 'FinanceApiController::homeDashboard');
    $routes->get('dashboard', 'FinanceApiController::financeDashboard');
    $routes->get('search', 'FinanceApiController::search');
    $routes->post('context/filter', 'FinanceApiController::saveFilter');

    $routes->get('accounting/gateway', 'AccountingApiController::gateway');
    $routes->get('accounting/periods', 'AccountingApiController::periods');
    $routes->post('accounting/periods/lock', 'AccountingApiController::lockPeriod');
    $routes->post('accounting/years/close', 'AccountingApiController::closeYear');

    $routes->get('masters/groups', 'MastersApiController::groups');
    $routes->post('masters/groups', 'MastersApiController::saveGroup');
    $routes->post('masters/groups/(:num)', 'MastersApiController::saveGroup/$1');
    $routes->get('masters/ledgers', 'MastersApiController::ledgers');
    $routes->get('masters/ledgers/rules', 'MastersApiController::ledgerRules');
    $routes->post('masters/ledgers', 'MastersApiController::saveLedger');
    $routes->post('masters/ledgers/(:num)', 'MastersApiController::saveLedger/$1');
    $routes->post('masters/ledgers/template', 'MastersApiController::applyTemplate');
    $routes->get('masters/subsidiaries', 'MastersApiController::subsidiaries');

    $routes->get('voucher-types', 'VouchersApiController::types');
    $routes->post('voucher-types', 'VouchersApiController::saveType');
    $routes->post('voucher-types/numbering', 'VouchersApiController::numbering');
    $routes->get('vouchers/workspace', 'VouchersApiController::workspace');
    $routes->post('vouchers/compose', 'VouchersApiController::compose');
    $routes->get('vouchers', 'VouchersApiController::index');
    $routes->get('vouchers/(:num)', 'VouchersApiController::show/$1');
    $routes->post('vouchers/preview', 'VouchersApiController::preview');
    $routes->post('vouchers/draft', 'VouchersApiController::draft');
    $routes->post('vouchers', 'VouchersApiController::post');
    $routes->post('vouchers/(:num)/reverse', 'VouchersApiController::reverse/$1');

    $routes->get('posting-requests', 'PostingRequestsApiController::index');
    $routes->post('posting-requests', 'PostingRequestsApiController::accept');
    $routes->post('posting-requests/(:num)/post', 'PostingRequestsApiController::post/$1');

    $routes->get('sales/documents', 'SalesApiController::index');
    $routes->post('sales/documents', 'SalesApiController::save');
    $routes->post('sales/documents/(:num)/post', 'SalesApiController::post/$1');
    $routes->get('purchases/documents', 'PurchasesApiController::index');
    $routes->post('purchases/documents', 'PurchasesApiController::save');
    $routes->post('purchases/documents/(:num)/post', 'PurchasesApiController::post/$1');
    $routes->get('expenses/documents', 'ExpensesApiController::index');
    $routes->post('expenses/documents', 'ExpensesApiController::save');
    $routes->post('expenses/documents/(:num)/post', 'ExpensesApiController::post/$1');
    $routes->get('payments/documents', 'PaymentsApiController::index');
    $routes->post('payments/documents', 'PaymentsApiController::save');
    $routes->post('payments/documents/(:num)/post', 'PaymentsApiController::post/$1');

    $routes->get('banking/accounts', 'BankingApiController::accounts');
    $routes->post('banking/statements', 'BankingApiController::importStatement');
    $routes->post('banking/reconcile', 'BankingApiController::reconcile');

    $routes->get('inventory/items', 'InventoryApiController::items');
    $routes->post('inventory/items', 'InventoryApiController::saveItem');
    $routes->get('inventory/summary', 'InventoryApiController::summary');
    $routes->get('inventory/masters', 'InventoryApiController::masters');
    $routes->post('inventory/groups', 'InventoryApiController::saveGroup');
    $routes->post('inventory/categories', 'InventoryApiController::saveCategory');
    $routes->post('inventory/units', 'InventoryApiController::saveUnit');
    $routes->post('inventory/godowns', 'InventoryApiController::saveGodown');

    $routes->get('tax/rates', 'TaxApiController::rates');
    $routes->post('tax/rates', 'TaxApiController::saveRate');
    $routes->get('tax/register', 'TaxApiController::register');

    $routes->get('reports/trial-balance', 'ReportsApiController::trialBalance');
    $routes->get('reports/profit-loss', 'ReportsApiController::profitAndLoss');
    $routes->get('reports/balance-sheet', 'ReportsApiController::balanceSheet');
    $routes->get('reports/cash-flow', 'ReportsApiController::cashFlow');
    $routes->get('reports/book', 'ReportsApiController::book');
    $routes->get('reports/ledger', 'ReportsApiController::ledger');
    $routes->get('reports/outstanding', 'ReportsApiController::outstanding');
    $routes->get('reports/stock', 'ReportsApiController::stock');
    $routes->get('reports/export.csv', 'ReportsApiController::exportCsv');

    $routes->get('access/employees', 'AccessControlApiController::employees');
    $routes->post('access/roles', 'AccessControlApiController::saveRole');

    $routes->get('settings', 'SettingsApiController::show');
    $routes->post('settings', 'SettingsApiController::save');
    $routes->get('settings/data', 'SettingsApiController::data');
    $routes->post('settings/save', 'SettingsApiController::savePayload');
    $routes->post('settings/reset', 'SettingsApiController::reset');
    $routes->get('setup/finance', 'SetupApiController::finance');
    $routes->post('setup/finance', 'SetupApiController::saveFinance');
    $routes->get('setup/accounting', 'SetupApiController::accounting');
    $routes->post('setup/accounting', 'SetupApiController::saveAccounting');

    $routes->get('workspace/budgets', 'WorkspaceApiController::budgets');
    $routes->post('workspace/budgets', 'WorkspaceApiController::saveBudget');
    $routes->get('workspace/approvals', 'WorkspaceApiController::approvals');
    $routes->post('workspace/approvals/(:num)', 'WorkspaceApiController::decideApproval/$1');
    $routes->get('workspace/timesheets', 'WorkspaceApiController::timesheets');
    $routes->post('workspace/timesheets', 'WorkspaceApiController::saveTimesheet');
    $routes->get('workspace/cost-centres', 'WorkspaceApiController::costCentres');
    $routes->post('workspace/cost-centres', 'WorkspaceApiController::saveCostCentre');
    $routes->get('workspace/notifications', 'WorkspaceApiController::notifications');

    $routes->post('integrations/posting-requests', 'IntegrationsApiController::posting');
    $routes->get('integrations/providers', 'IntegrationsApiController::providers');
    $routes->post('integrations/providers', 'IntegrationsApiController::saveProvider');
};

$routes->group('api/v1/finance', array('namespace' => 'Api\\V1\\Finance'), $financeApi);
$routes->group('api/finance', array('namespace' => 'Api\\V1\\Finance'), $financeApi);
