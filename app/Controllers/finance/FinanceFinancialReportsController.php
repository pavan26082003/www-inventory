<?php

namespace App\Controllers\finance;

use App\Models\finance\FinanceFinancialReportsModel;

/**
 * FinanceFinancialReportsController
 * DB-driven Financial Reports page and APIs.
 * Safe fix: returns debug company/database info so empty data can be traced quickly.
 * PHP 7.4.33 compatible.
 */
class FinanceFinancialReportsController extends Finance_BaseController
{
    protected $reportsModel;

    public function __construct()
    {
        parent::__construct();
        $this->reportsModel = new FinanceFinancialReportsModel();
    }

    public function index()
    {
        $viewFile = APPPATH . 'Views' . DIRECTORY_SEPARATOR . 'finance' . DIRECTORY_SEPARATOR . 'pages' . DIRECTORY_SEPARATOR . 'financial-reports.php';

        if (!is_file($viewFile)) {
            return $this->response
                ->setStatusCode(404)
                ->setBody(
                    '<div style="padding:24px;font-family:Arial;background:#fff3f3;border:1px solid #f3b5b5;border-radius:14px;color:#8a1f1f;">
                        <h2 style="margin:0 0 8px;">Financial reports view file not found</h2>
                        <p style="margin:0 0 10px;">Please place the file here:</p>
                        <code>app/Views/finance/pages/financial-reports.php</code>
                    </div>'
                );
        }

        return view('finance/pages/financial-reports', array(
            'endpoints' => array(
                'data' => site_url('finance/financial-reports/data'),
                'kpi' => site_url('finance/financial-reports/kpi'),
                'row' => site_url('finance/financial-reports/row')
            )
        ));
    }

    public function data()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('financial-reports', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $companyId = $this->getCompanyId();
            $data = $this->reportsModel->getDashboard($companyId);

            return $this->response->setJSON(array(
                'status' => true,
                'debug_marker' => 'NEW_FINANCIAL_REPORT_CONTROLLER_RUNNING_DB_FIXED',
                'message' => 'Financial report data loaded.',
                'company_id_requested' => $companyId,
                'company_id_used' => (int) ($data['company_id_used'] ?? $companyId),
                'data' => $data
            ));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON(array(
                'status' => false,
                'message' => $e->getMessage()
            ));
        }
    }

    public function kpi($key = null)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('financial-reports', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $companyId = $this->getCompanyId();
            $key = (string) $key;

            if (trim($key) === '') {
                return $this->response->setStatusCode(422)->setJSON(array(
                    'status' => false,
                    'message' => 'KPI key is required.'
                ));
            }

            $data = $this->reportsModel->getKpiDetails($companyId, $key);

            return $this->response->setJSON(array(
                'status' => true,
                'debug_marker' => 'NEW_FINANCIAL_REPORT_CONTROLLER_RUNNING_DB_FIXED',
                'message' => 'KPI details loaded.',
                'company_id_requested' => $companyId,
                'company_id_used' => (int) ($data['company_id_used'] ?? $companyId),
                'data' => $data
            ));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON(array(
                'status' => false,
                'message' => $e->getMessage()
            ));
        }
    }

    public function row($id = null)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('financial-reports', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $companyId = $this->getCompanyId();
            $rowId = (int) $id;

            if ($rowId <= 0) {
                return $this->response->setStatusCode(422)->setJSON(array(
                    'status' => false,
                    'message' => 'Report row id is required.'
                ));
            }

            $data = $this->reportsModel->getRowDetails($companyId, $rowId);

            if (empty($data['row'])) {
                return $this->response->setStatusCode(404)->setJSON(array(
                    'status' => false,
                    'message' => 'Report row not found.'
                ));
            }

            return $this->response->setJSON(array(
                'status' => true,
                'message' => 'Report row detail loaded.',
                'company_id_requested' => $companyId,
                'company_id_used' => (int) ($data['company_id_used'] ?? $companyId),
                'data' => $data
            ));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON(array(
                'status' => false,
                'message' => $e->getMessage()
            ));
        }
    }

    private function getCompanyId()
    {
        $requestCompanyId = (int) $this->request->getGet('company_id');
        if ($requestCompanyId > 0) {
            return $requestCompanyId;
        }

        $contextCompanyId = 0;
        try {
            if (method_exists($this, 'getFinanceContext')) {
                $context = $this->getFinanceContext();
                if (is_array($context)) {
                    $contextCompanyId = (int) ($context['company_id'] ?? 0);
                }
            }
        } catch (\Throwable $e) {
            $contextCompanyId = 0;
        }

        if ($contextCompanyId > 0) {
            return $contextCompanyId;
        }

        $session = session();
        $companyId = (int) $session->get('finance_company_id');

        if ($companyId <= 0) {
            $companyId = (int) $session->get('company_id');
        }

        return (int) $companyId;
    }
}
