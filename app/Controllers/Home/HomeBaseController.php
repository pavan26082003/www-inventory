<?php
namespace App\Controllers\Home;

use App\Controllers\Sales\SalesBaseController;
use App\Database\SalesCrmSchemaInstaller;

/**
 * Home module base — combined CRM + Sales snapshot.
 * Renders Views/Home (not Views/Sales).
 */
class HomeBaseController extends SalesBaseController
{
    protected string $salesViewFolder = 'Home';
    protected string $salesPagesFolder = 'Home/pages';
    protected string $salesDefaultRoute = 'dashboard';

    public function __construct()
    {
        parent::__construct();
        try {
            (new SalesCrmSchemaInstaller())->ensureCrmHomeSchema();
        } catch (\Throwable $e) {
        }
    }

    protected function renderHomeShell(array $viewData = [])
    {
        return view('Home/standalone', $viewData);
    }

    protected function homeJsonSuccess($data = array(), string $message = 'Success')
    {
        return $this->salesJsonSuccess($data, $message);
    }

    protected function handleHomeException(\Throwable $e)
    {
        return $this->handleSalesException($e);
    }
}
