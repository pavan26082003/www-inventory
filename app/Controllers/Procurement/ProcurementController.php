<?php

namespace App\Controllers\Procurement;

use App\Models\Procurement\ProcurementDashboardModel;
use App\Models\Procurement\ProcurementSettingsModel;
use Config\Database;
use Config\Procurement as ProcurementModule;
use Config\Procurement_Database;

/** Procurement shell + AJAX page loader. */
class ProcurementController extends ProcurementBaseController
{
    protected function workingPages()
    {
        static $pages = null;

        if ($pages === null) {
            $cfg = new ProcurementModule();
            $pages = is_array($cfg->workingPages) ? $cfg->workingPages : array();
        }

        return $pages;
    }

    public function admin()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedView();
        }

        $redirect = $this->maybeRedirectWithBrandContext('dashboard');
        if ($redirect !== null) {
            return $redirect;
        }

        return $this->renderAdminShell('dashboard');
    }

    public function page($page = 'dashboard')
    {
        if (!$this->requireProcurementAccess()) {
            if ($this->request->isAJAX()) {
                return $this->procurementView('procurement/pages/access-denied-mini', array('active_page' => 'access-denied'));
            }
            return $this->procurementAccessDeniedView();
        }

        $page = trim((string) $page);
        if (!in_array($page, $this->workingPages(), true)) {
            if ($this->request->isAJAX()) {
                return $this->procurementView('procurement/pages/coming-soon', array('active_page' => $page, 'requested_page' => $page));
            }
            return $this->renderAdminShell('dashboard');
        }

        $redirect = $this->maybeRedirectWithBrandContext($page);
        if ($redirect !== null) {
            return $redirect;
        }

        // Cap-gated pages: Finance handoff needs Finance. Return pages stay available for all
        // Procurement brands (Proc-only, Proc+Inv, Proc+Fin, Full) with module steps adapted by caps.
        $caps = (new ProcurementDashboardModel())->moduleCaps($this->procurementUser);
        $hasFinance = !empty($caps['has_finance']);
        $hasInventory = !empty($caps['has_inventory']);
        if ($page === 'finance-handoff' && !$hasFinance) {
            $page = 'quotations';
        }
        if ($page === 'goods-received' && $hasInventory) {
            $page = 'purchase-orders';
        }
        if ($page === 'grn-register' && $hasInventory) {
            $page = 'purchase-orders';
        }
        if ($page === 'purchase-returns') {
            $page = 'return-requests';
        }

        if ($this->request->isAJAX()) {
            return $this->renderAdminPagePartial($page);
        }

        return $this->renderAdminShell($page);
    }

    protected function renderAdminShell($activePage = 'dashboard')
    {
        $brandId = (int)($this->procurementUser['brand_id'] ?? 0);
        $settingsModel = new ProcurementSettingsModel();
        $model = new ProcurementDashboardModel();
        $data = array_merge(
            array(
                'page_title' => 'Procurement Management System',
                'active_page' => $activePage,
                'brand_id' => $brandId,
                'company_settings' => $settingsModel->settings($brandId)
            ),
            $model->workspace($this->procurementUser)
        );
        return $this->procurementView('procurement/index', $data);
    }

    protected function renderAdminPagePartial($page)
    {
        $brandId = (int)($this->procurementUser['brand_id'] ?? 0);
        $settingsModel = new ProcurementSettingsModel();
        $model = new ProcurementDashboardModel();
        $data = array_merge(
            array(
                'page_title' => 'Procurement Management System',
                'active_page' => $page,
                'brand_id' => $brandId,
                'company_settings' => $settingsModel->settings($brandId)
            ),
            $model->workspace($this->procurementUser)
        );

        return $this->procurementView('procurement/pages/' . $page, $data);
    }

    public function testDb()
    {
        try {
            $cfg = new Procurement_Database();
            $procDb = Database::connect($cfg->procurement, false);
            $erpDb = Database::connect($cfg->erp_core, false);

            return $this->response->setJSON(array(
                'success' => true,
                'message' => 'Procurement DB and ERP Core DB connected successfully.',
                'procurement_database' => $cfg->procurement['database'],
                'erp_database' => $cfg->erp_core['database'],
                'procurement_tables' => $procDb->listTables(),
                'erp_tables' => $erpDb->listTables()
            ));
        } catch (\Throwable $e) {
            return $this->response->setJSON(array('success' => false, 'message' => 'Database connection failed.', 'error' => $e->getMessage()));
        }
    }
}
