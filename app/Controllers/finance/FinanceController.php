<?php

namespace App\Controllers\Finance;

use App\Services\Finance\FinanceCatalog;

/**
 * One application shell for Home, Finance, and Accounting.
 */
class FinanceController extends FinanceBaseController
{
    public function index()
    {
        $context = $this->financeContext();
        $modules = $context['modules'];
        $default = !empty($modules['home']) ? 'home/dashboard' : (!empty($modules['finance']) ? 'finance/dashboard' : 'accounting/gateway');
        return view('Finance/index', array(
            'page_title' => 'E-Factor Finance',
            'finance_context' => $context,
            'api_base' => rtrim(site_url('api/v1/finance'), '/') . '/',
            'asset_base' => rtrim(base_url('finance_assets'), '/') . '/',
            'default_hash' => $default,
            'navigation' => FinanceCatalog::navigation($modules),
        ));
    }

    public function page($workspace = '', $page = '')
    {
        $workspace = strtolower(preg_replace('/[^a-z\-]/', '', (string) $workspace));
        $page = strtolower(preg_replace('/[^a-z0-9\-]/', '', (string) $page));
        $context = $this->financeContext();
        if (!FinanceCatalog::allows($workspace, $page, $context['modules'])) {
            return $this->response->setStatusCode(403)->setBody('This workspace is not available.');
        }
        $view = APPPATH . 'Views/Finance/pages/' . $workspace . '/' . $page . '.php';
        if (!is_file($view)) {
            return $this->response->setStatusCode(404)->setBody('Page was not found.');
        }
        return view('Finance/pages/' . $workspace . '/' . $page, array(
            'workspace' => $workspace,
            'page' => $page,
            'title' => ucwords(str_replace('-', ' ', $page)),
        ));
    }
}
