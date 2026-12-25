<?php

namespace App\Controllers\finance;

use App\Models\finance\FinanceCompanySetupModel;
use App\Services\finance\FinanceStandaloneAccountingService;
use App\Services\finance\FinanceStandaloneOperationsService;

/**
 * FinanceCompanySetupController
 * JSON endpoints for DB-backed Company Setup / Masters.
 * PHP 7.4.33 compatible.
 */
class FinanceCompanySetupController extends Finance_BaseController
{
    protected FinanceCompanySetupModel $companySetupModel;

    public function __construct()
    {
        parent::__construct();
        $this->companySetupModel = new FinanceCompanySetupModel();
    }

    public function financialYears()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('company-setup', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $companyId = $this->activeCompanyId();
            $acct = new FinanceStandaloneAccountingService();
            $ops = new FinanceStandaloneOperationsService();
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

        $permissionCheck = $this->requireFinancePermission('company-setup', 'create');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $payload = $this->jsonOrPost();
            $companyId = $this->activeCompanyId();
            $userId = $this->getFinanceUserId();
            $acct = new FinanceStandaloneAccountingService();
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

        $permissionCheck = $this->requireFinancePermission('company-setup', 'edit');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $payload = $this->jsonOrPost();
            $companyId = $this->activeCompanyId();
            $userId = $this->getFinanceUserId();
            $fy = trim((string) ($payload['fiscal_year'] ?? ''));
            $status = trim((string) ($payload['status'] ?? ''));
            $acct = new FinanceStandaloneAccountingService();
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

        $permissionCheck = $this->requireFinancePermission('company-setup', 'edit');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $payload = $this->jsonOrPost();
            $companyId = $this->activeCompanyId();
            $userId = $this->getFinanceUserId();
            $fy = trim((string) ($payload['fiscal_year'] ?? ''));
            $ops = new FinanceStandaloneOperationsService();
            $data = $ops->markActiveFinancialYear($companyId, $fy, $userId);
            return $this->financeJsonSuccess($data, 'Active financial year updated.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 422);
        }
    }

    public function yearEndClose()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('company-setup', 'edit');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $payload = $this->jsonOrPost();
            $companyId = $this->activeCompanyId();
            $userId = $this->getFinanceUserId();
            $fy = trim((string) ($payload['fiscal_year'] ?? ''));
            $acct = new FinanceStandaloneAccountingService();
            $data = $acct->yearEndClose($companyId, $fy, $payload, $userId);
            return $this->financeJsonSuccess($data, 'Financial year closed.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 422);
        }
    }

    public function carryForwardBalances()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('company-setup', 'edit');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $payload = $this->jsonOrPost();
            $companyId = $this->activeCompanyId();
            $userId = $this->getFinanceUserId();
            $fromFy = trim((string) ($payload['from_fiscal_year'] ?? ($payload['fiscal_year'] ?? '')));
            $toFy = trim((string) ($payload['to_fiscal_year'] ?? ''));
            $acct = new FinanceStandaloneAccountingService();
            $data = $acct->carryForwardBalances($companyId, $fromFy, $toFy, $payload, $userId);
            return $this->financeJsonSuccess($data, 'Balances carried forward.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 422);
        }
    }

    public function data()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('company-setup', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $companyId = $this->activeCompanyId();
            $branchId = $this->activeBranchId();
            $tab = trim((string) ($this->request->getGet('tab') ?: ''));

            $filters = array(
                'search' => trim((string) ($this->request->getGet('search') ?: '')),
                'status' => trim((string) ($this->request->getGet('status') ?: 'all')),
                'period' => trim((string) ($this->request->getGet('period') ?: 'all')),
                'from_date' => trim((string) ($this->request->getGet('from_date') ?: '')),
                'to_date' => trim((string) ($this->request->getGet('to_date') ?: '')),
            );

            $data = $this->companySetupModel->getPageData($companyId, $branchId, $tab, $filters);
            if (($data['active_tab'] ?? '') === 'parties' || $tab === 'parties') {
                try {
                    $ops = new FinanceStandaloneOperationsService();
                    $ops->ensurePartyColumns();
                    $partyData = $ops->listParties($companyId, $branchId, $filters);
                    if (!empty($partyData['rows'])) {
                        $data['rows'] = $partyData['rows'];
                        $data['party_summary'] = $partyData['summary'] ?? array();
                    }
                } catch (\Throwable $e) {
                    log_message('error', 'Company setup parties enrich failed: ' . $e->getMessage());
                }
            }
            return $this->financeJsonSuccess($data, 'Company setup data loaded.');
        } catch (\Throwable $e) {
            return $this->financeJsonError('Unable to load company setup data: ' . $e->getMessage(), 500);
        }
    }

    public function save($tab = '')
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $payload = $this->jsonOrPost();
        $id = (int) ($payload['id'] ?? 0);
        $action = $id > 0 ? 'edit' : 'create';

        $permissionCheck = $this->requireFinancePermission('company-setup', $action);
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $companyId = $this->activeCompanyId();
            $userId = $this->getFinanceUserId();
            $tab = trim((string) $tab);

            if ($tab === '') {
                $tab = trim((string) ($payload['tab'] ?? ''));
            }

            if ($tab === 'parties') {
                $ops = new FinanceStandaloneOperationsService();
                $party = $ops->saveParty($companyId, $payload, $userId, $id);
                return $this->financeJsonSuccess($party, (string) ($party['message'] ?? 'Party saved.'));
            }

            $result = $this->companySetupModel->saveRecord($companyId, $userId, $tab, $payload, $id);

            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Record could not be saved.'), 422, $result);
            }

            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Record saved.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError('Unable to save company setup record: ' . $e->getMessage(), 500);
        }
    }

    public function verifyPartyFactor()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('company-setup', 'create');
        if ($permissionCheck !== null) {
            $editCheck = $this->requireFinancePermission('company-setup', 'edit');
            if ($editCheck !== null) {
                return $permissionCheck;
            }
        }

        try {
            $payload = $this->jsonOrPost();
            $companyId = $this->activeCompanyId();
            $factorUserId = (int) ($payload['factor_user_id'] ?? $payload['external_user_id'] ?? $payload['user_id'] ?? 0);
            $email = trim((string) ($payload['email'] ?? ''));
            $mobile = trim((string) ($payload['mobile'] ?? $payload['phone'] ?? ''));
            $partyType = strtolower(trim((string) ($payload['party_type'] ?? 'customer')));
            $excludePartyId = (int) ($payload['party_id'] ?? $payload['id'] ?? 0);

            $service = new \App\Services\finance\FinanceEfactorPartyService();
            $result = $service->verifyPartyFactor($companyId, $factorUserId, $email, $mobile, $partyType, $excludePartyId);

            if (empty($result['success']) || empty($result['found'])) {
                $status = !empty($result['needs_registration']) ? 404 : 422;
                return $this->financeJsonError(
                    (string) ($result['message'] ?? 'eFactor user not found.'),
                    $status,
                    $result
                );
            }

            if (empty($result['usable'])) {
                return $this->financeJsonError(
                    (string) ($result['message'] ?? 'eFactor user cannot be linked.'),
                    422,
                    $result
                );
            }

            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'eFactor user verified.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError('Unable to verify eFactor user: ' . $e->getMessage(), 500);
        }
    }

    public function delete($tab = '', $id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('company-setup', 'delete');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $payload = $this->jsonOrPost();
            $companyId = $this->activeCompanyId();
            $userId = $this->getFinanceUserId();
            $tab = trim((string) $tab);
            $id = (int) $id;

            if ($tab === '') {
                $tab = trim((string) ($payload['tab'] ?? ''));
            }
            if ($id <= 0) {
                $id = (int) ($payload['id'] ?? 0);
            }

            if ($tab === 'parties') {
                $ops = new FinanceStandaloneOperationsService();
                $result = $ops->deleteParty($companyId, $id, $userId);
                return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Party deleted.'));
            }

            $result = $this->companySetupModel->deleteRecord($companyId, $userId, $tab, $id);

            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Record could not be deleted.'), 422, $result);
            }

            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Record deleted.'));
        } catch (\Throwable $e) {
            return $this->financeJsonError('Unable to delete company setup record: ' . $e->getMessage(), 500);
        }
    }

    private function jsonOrPost(): array
    {
        $payload = $this->request->getJSON(true);

        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }

        return is_array($payload) ? $payload : array();
    }

    private function activeCompanyId(): int
    {
        $context = $this->getFinanceContext();
        $companyId = (int) ($context['company_id'] ?? 0);

        if ($companyId <= 0) {
            $companyId = (int) ($this->request->getGet('company_id') ?: 0);
        }

        return $companyId;
    }

    private function activeBranchId(): int
    {
        $context = $this->getFinanceContext();
        $branchId = (int) ($context['branch_id'] ?? 0);

        if ($branchId <= 0) {
            $branchId = (int) ($this->request->getGet('branch_id') ?: 0);
        }

        return $branchId;
    }
}
