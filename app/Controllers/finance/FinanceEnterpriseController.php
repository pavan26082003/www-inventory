<?php

namespace App\Controllers\finance;

use App\Models\finance\FinanceEnterpriseModel;
use App\Services\finance\FinanceAuditService;
use App\Services\finance\FinanceBankStatementService;
use App\Services\finance\FinancePeriodLockService;
use App\Services\finance\FinanceReversalService;
use App\Services\finance\FinanceTaxComplianceService;
use App\Services\finance\FinanceIntegrationCutoverService;

class FinanceEnterpriseController extends Finance_BaseController
{
    protected FinanceEnterpriseModel $enterpriseModel;

    public function __construct()
    {
        parent::__construct();
        $this->enterpriseModel = new FinanceEnterpriseModel();
    }

    public function index()
    {
        if (!$this->request->isAJAX()) {
            return $this->renderFinanceIndexShell('accounting-controls');
        }

        return $this->renderFinancePartial('accounting-controls', $this->getFinanceBaseViewData(array(
            'page' => array('slug' => 'accounting-controls', 'title' => 'Accounting Controls', 'subtitle' => 'Financial years, period locking, audit trail, posting rules and bank import.'),
            'slug' => 'accounting-controls',
        )));
    }

    public function data()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('accounting-controls', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            return $this->financeJsonSuccess(
                $this->enterpriseModel->getPageData($this->resolveCompanyId(), $this->resolveUserId()),
                'Accounting controls loaded.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'Accounting controls data failed: ' . $e->getMessage());
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }

    public function periodAction($action = null, $periodKey = null)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('accounting-controls', 'edit');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $action = strtolower(trim((string) $action));
        $periodKey = trim((string) $periodKey);
        $companyId = $this->resolveCompanyId();
        $userId = $this->resolveUserId();
        $service = new FinancePeriodLockService();
        $audit = new FinanceAuditService();

        try {
            if ($action === 'close') {
                $result = $service->closePeriod($companyId, $periodKey, $userId);
            } elseif ($action === 'lock') {
                $result = $service->lockPeriod($companyId, $periodKey, $userId);
            } elseif ($action === 'reopen') {
                $result = $service->reopenPeriod($companyId, $periodKey, $userId);
            } else {
                return $this->financeJsonError('Invalid period action.', 422);
            }

            $audit->log($companyId, 'fiscal_period', $periodKey, $action, array(), $result, $userId);

            return $this->financeJsonSuccess($result, 'Period ' . $action . ' completed.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 422);
        }
    }

    public function bankImportUpload()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('accounting-controls', 'edit');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $file = $this->request->getFile('statement_file');
            $csv = '';
            $filename = 'statement.csv';

            if ($file && $file->isValid()) {
                $csv = (string) file_get_contents($file->getTempName());
                $filename = (string) $file->getClientName();
            } else {
                $csv = trim((string) $this->request->getPost('csv_text'));
            }

            if ($csv === '') {
                return $this->financeJsonError('Upload a CSV file or paste statement CSV text.', 422);
            }

            $bankAccountId = (int) $this->request->getPost('bank_account_id');
            $service = new FinanceBankStatementService();
            $result = $service->importCsv($this->resolveCompanyId(), $bankAccountId, $csv, $this->resolveUserId(), $filename);

            return $this->financeJsonSuccess($result, 'Bank statement imported successfully.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 422);
        }
    }

    public function bankImportMatch($importId = null)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('accounting-controls', 'edit');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $service = new FinanceBankStatementService();
            $result = $service->autoMatch($this->resolveCompanyId(), (int) $importId);

            return $this->financeJsonSuccess($result, 'Auto-matching completed.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 422);
        }
    }

    public function auditEvents()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('accounting-controls', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $audit = new FinanceAuditService();
            $events = $audit->listEvents($this->resolveCompanyId(), array(
                'entity_type' => (string) $this->request->getGet('entity_type'),
                'entity_id' => (string) $this->request->getGet('entity_id'),
            ), (int) ($this->request->getGet('limit') ?: 50));

            return $this->financeJsonSuccess($events, 'Audit events loaded.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }

    public function taxSummary()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('accounting-controls', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $tax = new FinanceTaxComplianceService();

            return $this->financeJsonSuccess(
                $tax->getComplianceSummary($this->resolveCompanyId()),
                'Tax compliance summary loaded.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'Accounting controls tax summary failed: ' . $e->getMessage());
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }

    public function financialYears()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('accounting-controls', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $companyId = $this->resolveCompanyId();
            $acct = new \App\Services\finance\FinanceStandaloneAccountingService();
            $ops = new \App\Services\finance\FinanceStandaloneOperationsService();
            $data = $acct->listFinancialYears($companyId);
            $data['active'] = $ops->getActiveFinancialYear($companyId);
            return $this->financeJsonSuccess($data, 'Financial years loaded.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 422);
        }
    }

    public function createFinancialYear()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('accounting-controls', 'edit');
        if ($permissionCheck !== null) {
            $createCheck = $this->requireFinancePermission('accounting-controls', 'create');
            if ($createCheck !== null) {
                return $permissionCheck;
            }
        }

        try {
            $payload = $this->request->getJSON(true);
            if (!is_array($payload)) {
                $payload = $this->request->getPost() ?: array();
            }
            $companyId = $this->resolveCompanyId();
            $userId = $this->resolveUserId();
            $acct = new \App\Services\finance\FinanceStandaloneAccountingService();
            $data = $acct->createFinancialYear($companyId, $payload, $userId);
            return $this->financeJsonSuccess($data, 'Financial year created.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 422);
        }
    }

    public function setFinancialYearStatus()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('accounting-controls', 'edit');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $payload = $this->request->getJSON(true);
            if (!is_array($payload)) {
                $payload = $this->request->getPost() ?: array();
            }
            $companyId = $this->resolveCompanyId();
            $userId = $this->resolveUserId();
            $fy = trim((string) ($payload['fiscal_year'] ?? ''));
            $status = trim((string) ($payload['status'] ?? ''));
            $acct = new \App\Services\finance\FinanceStandaloneAccountingService();
            $data = $acct->setFinancialYearStatus($companyId, $fy, $status, $userId);
            return $this->financeJsonSuccess($data, 'Financial year status updated.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 422);
        }
    }

    public function activateFinancialYear()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('accounting-controls', 'edit');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $payload = $this->request->getJSON(true);
            if (!is_array($payload)) {
                $payload = $this->request->getPost() ?: array();
            }
            $companyId = $this->resolveCompanyId();
            $userId = $this->resolveUserId();
            $fy = trim((string) ($payload['fiscal_year'] ?? ''));
            $ops = new \App\Services\finance\FinanceStandaloneOperationsService();
            $data = $ops->markActiveFinancialYear($companyId, $fy, $userId);
            return $this->financeJsonSuccess($data, 'Active financial year updated.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 422);
        }
    }

    public function cutoverAudit()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('accounting-controls', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $service = new FinanceIntegrationCutoverService();
            $audit = $service->runCutoverAudit();
            $audit['cross_db_scan'] = $service->scanCrossDbGateFiles();
            return $this->financeJsonSuccess($audit, 'Finance cutover audit loaded.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 500);
        }
    }

    protected function resolveCompanyId(): int
    {
        $context = $this->getFinanceContext();
        $companyId = (int) ($context['company_id'] ?? 0);

        if ($companyId <= 0) {
            $companyId = (int) ($this->request->getGet('company_id') ?: 0);
        }

        if ($companyId <= 0) {
            $companyId = (int) ($context['company_hint_id'] ?? 0);
        }

        return $companyId > 0 ? $companyId : 1;
    }

    protected function resolveUserId(): int
    {
        $context = $this->getFinanceContext();
        $userId = (int) ($context['finance_user_id'] ?? 0);

        if ($userId <= 0) {
            $userId = (int) ($context['external_user_id'] ?? 0);
        }

        return $userId;
    }
}
