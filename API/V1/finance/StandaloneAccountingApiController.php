<?php

namespace APIs\V1\finance;

use App\Services\finance\FinanceStandaloneAccountingService;

/**
 * StandaloneAccountingApiController
 *
 * Additive Phase-1 standalone accounting APIs.
 * Does not modify integration endpoints or existing UI AJAX routes.
 * PHP 7.4.33 compatible.
 *
 * Base path: api/v1/finance/standalone/*
 */
class StandaloneAccountingApiController extends FinanceApiBaseController
{
    /** @var FinanceStandaloneAccountingService */
    protected $service;

    public function __construct()
    {
        parent::__construct();
        $this->service = new FinanceStandaloneAccountingService();
    }

    public function financialYears()
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'standalone.financial_years');
        if ($auth !== null) {
            return $auth;
        }

        $companyId = $this->resolveCompanyIdFromRequest();
        try {
            return $this->jsonSuccess($this->service->listFinancialYears($companyId), 'Financial years loaded.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function createFinancialYear()
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'standalone.financial_years.create');
        if ($auth !== null) {
            return $auth;
        }

        $body = $this->readJsonBody();
        $companyId = $this->resolveCompanyIdFromRequest($body);
        try {
            $data = $this->service->createFinancialYear($companyId, $body, (int) ($body['user_id'] ?? 0));
            return $this->response->setStatusCode(201)->setJSON(array(
                'success' => true,
                'message' => 'Financial year created.',
                'data' => $data,
                'errors' => array(),
                'meta' => array(),
            ));
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function setFinancialYearStatus($fiscalYear = null)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'standalone.financial_years.status');
        if ($auth !== null) {
            return $auth;
        }

        $body = $this->readJsonBody();
        $companyId = $this->resolveCompanyIdFromRequest($body);
        $fiscalYear = $fiscalYear !== null ? (string) $fiscalYear : (string) ($body['fiscal_year'] ?? '');
        $status = (string) ($body['status'] ?? '');

        try {
            $data = $this->service->setFinancialYearStatus($companyId, $fiscalYear, $status, (int) ($body['user_id'] ?? 0));
            return $this->jsonSuccess($data, 'Financial year status updated.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function yearEndClose($fiscalYear = null)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'standalone.financial_years.year_end');
        if ($auth !== null) {
            return $auth;
        }

        $body = $this->readJsonBody();
        $companyId = $this->resolveCompanyIdFromRequest($body);
        $fiscalYear = $fiscalYear !== null ? (string) $fiscalYear : (string) ($body['fiscal_year'] ?? '');

        try {
            $data = $this->service->yearEndClose($companyId, $fiscalYear, $body, (int) ($body['user_id'] ?? 0));
            return $this->jsonSuccess($data, 'Financial year closed.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function carryForwardBalances($fiscalYear = null)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'standalone.financial_years.carry_forward');
        if ($auth !== null) {
            return $auth;
        }

        $body = $this->readJsonBody();
        $companyId = $this->resolveCompanyIdFromRequest($body);
        $fromFy = $fiscalYear !== null ? (string) $fiscalYear : (string) ($body['from_fiscal_year'] ?? ($body['fiscal_year'] ?? ''));
        $toFy = (string) ($body['to_fiscal_year'] ?? '');

        try {
            $data = $this->service->carryForwardBalances($companyId, $fromFy, $toFy, $body, (int) ($body['user_id'] ?? 0));
            return $this->jsonSuccess($data, 'Balances carried forward.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function chartOfAccounts()
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'standalone.chart_of_accounts');
        if ($auth !== null) {
            return $auth;
        }

        $companyId = $this->resolveCompanyIdFromRequest();
        try {
            return $this->jsonSuccess($this->service->getChartOfAccounts($companyId), 'Chart of Accounts loaded.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function listLedgerGroups()
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'standalone.ledger_groups');
        if ($auth !== null) {
            return $auth;
        }

        $companyId = $this->resolveCompanyIdFromRequest();
        try {
            return $this->jsonSuccess($this->service->listLedgerGroups($companyId), 'Ledger groups loaded.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function saveLedgerGroup()
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'standalone.ledger_groups.save');
        if ($auth !== null) {
            return $auth;
        }

        $body = $this->readJsonBody();
        $companyId = $this->resolveCompanyIdFromRequest($body);
        try {
            $data = $this->service->saveLedgerGroup($companyId, $body, (int) ($body['user_id'] ?? 0));
            return $this->response->setStatusCode(201)->setJSON(array(
                'success' => true,
                'message' => 'Ledger group saved.',
                'data' => $data,
                'errors' => array(),
                'meta' => array(),
            ));
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function deleteLedgerGroup($id = null)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'standalone.ledger_groups.delete');
        if ($auth !== null) {
            return $auth;
        }

        $body = $this->readJsonBody();
        $companyId = $this->resolveCompanyIdFromRequest($body);
        try {
            $data = $this->service->deleteLedgerGroup($companyId, (int) $id, (int) ($body['user_id'] ?? 0));
            return $this->jsonSuccess($data, 'Ledger group deleted.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function saveLedger()
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'standalone.ledgers.save');
        if ($auth !== null) {
            return $auth;
        }

        $body = $this->readJsonBody();
        $companyId = $this->resolveCompanyIdFromRequest($body);
        try {
            $data = $this->service->saveLedger($companyId, $body, (int) ($body['user_id'] ?? 0));
            return $this->response->setStatusCode(201)->setJSON(array(
                'success' => true,
                'message' => 'Ledger saved.',
                'data' => $data,
                'errors' => array(),
                'meta' => array(),
            ));
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function listLedgers()
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'standalone.ledgers');
        if ($auth !== null) {
            return $auth;
        }

        $companyId = $this->resolveCompanyIdFromRequest();
        $filters = array(
            'search' => (string) $this->request->getGet('search'),
            'status' => (string) $this->request->getGet('status'),
            'group' => (string) $this->request->getGet('group'),
            'group_name' => (string) $this->request->getGet('group_name'),
            'ledger_role' => (string) $this->request->getGet('ledger_role'),
            'account_type' => (string) $this->request->getGet('account_type'),
            'page' => (int) $this->request->getGet('page'),
            'per_page' => (int) $this->request->getGet('per_page'),
        );
        try {
            return $this->jsonSuccess($this->service->listLedgers($companyId, $filters), 'Ledgers loaded.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function getLedger($id = null)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'standalone.ledgers.show');
        if ($auth !== null) {
            return $auth;
        }

        $companyId = $this->resolveCompanyIdFromRequest();
        try {
            return $this->jsonSuccess($this->service->getLedgerDetail($companyId, (int) $id), 'Ledger loaded.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function ledgerTransactions($id = null)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'standalone.ledgers.transactions');
        if ($auth !== null) {
            return $auth;
        }

        $companyId = $this->resolveCompanyIdFromRequest();
        $filters = array(
            'from_date' => (string) $this->request->getGet('from_date'),
            'to_date' => (string) $this->request->getGet('to_date'),
            'per_page' => (int) $this->request->getGet('per_page'),
        );
        try {
            return $this->jsonSuccess($this->service->getLedgerTransactions($companyId, (int) $id, $filters), 'Ledger transactions loaded.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function deleteLedger($id = null)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'standalone.ledgers.delete');
        if ($auth !== null) {
            return $auth;
        }

        $body = $this->readJsonBody();
        $companyId = $this->resolveCompanyIdFromRequest($body);
        try {
            $data = $this->service->deleteLedger($companyId, (int) $id, (int) ($body['user_id'] ?? 0));
            return $this->jsonSuccess($data, 'Ledger deleted.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function createVoucher()
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'standalone.vouchers.create');
        if ($auth !== null) {
            return $auth;
        }

        $body = $this->readJsonBody();
        $companyId = $this->resolveCompanyIdFromRequest($body);
        try {
            $data = $this->service->createManualVoucher($companyId, $body, (int) ($body['user_id'] ?? 0));
            return $this->response->setStatusCode(201)->setJSON(array(
                'success' => true,
                'message' => 'Manual voucher created.',
                'data' => $data,
                'errors' => array(),
                'meta' => array('source_type' => 'manual', 'source_module' => 'finance'),
            ));
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function validateVoucher($id = null)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'standalone.vouchers.validate');
        if ($auth !== null) {
            return $auth;
        }

        $companyId = $this->resolveCompanyIdFromRequest();
        try {
            $data = $this->service->validateVoucher($companyId, (int) $id);
            if (empty($data['valid'])) {
                return $this->response->setStatusCode(422)->setJSON(array(
                    'success' => false,
                    'message' => 'Validation failed.',
                    'data' => $data,
                    'errors' => isset($data['errors']) ? $data['errors'] : array(),
                    'meta' => array(),
                ));
            }
            return $this->jsonSuccess($data, 'Voucher is valid.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function approveVoucher($id = null)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'standalone.vouchers.approve');
        if ($auth !== null) {
            return $auth;
        }

        $body = $this->readJsonBody();
        $companyId = $this->resolveCompanyIdFromRequest($body);
        try {
            $data = $this->service->approveVoucher($companyId, (int) $id, (int) ($body['user_id'] ?? 0), (string) ($body['note'] ?? ''));
            return $this->jsonSuccess($data, 'Voucher approved.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function postVoucher($id = null)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'standalone.vouchers.post');
        if ($auth !== null) {
            return $auth;
        }

        $body = $this->readJsonBody();
        $companyId = $this->resolveCompanyIdFromRequest($body);
        try {
            $data = $this->service->postVoucher($companyId, (int) $id, (int) ($body['user_id'] ?? 0));
            return $this->jsonSuccess($data, 'Voucher posted to General Ledger.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function reverseVoucher($id = null)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'standalone.vouchers.reverse');
        if ($auth !== null) {
            return $auth;
        }

        $body = $this->readJsonBody();
        $companyId = $this->resolveCompanyIdFromRequest($body);
        try {
            $data = $this->service->reverseVoucher(
                $companyId,
                (int) $id,
                (int) ($body['user_id'] ?? 0),
                (string) ($body['reason'] ?? '')
            );
            return $this->jsonSuccess($data, 'Voucher reversed.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function cancelVoucher($id = null)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'standalone.vouchers.cancel');
        if ($auth !== null) {
            return $auth;
        }

        $body = $this->readJsonBody();
        $companyId = $this->resolveCompanyIdFromRequest($body);
        try {
            $data = $this->service->cancelVoucher(
                $companyId,
                (int) $id,
                (int) ($body['user_id'] ?? 0),
                (string) ($body['reason'] ?? ($body['note'] ?? ''))
            );
            return $this->jsonSuccess($data, 'Voucher cancelled.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function postingSummary($id = null)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'standalone.vouchers.posting-summary');
        if ($auth !== null) {
            return $auth;
        }

        $companyId = $this->resolveCompanyIdFromRequest();
        try {
            $data = $this->service->getPostingSummary($companyId, (int) $id);
            return $this->jsonSuccess($data, 'Posting summary loaded.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function report($reportKey = null)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', 'standalone.reports');
        if ($auth !== null) {
            return $auth;
        }

        $companyId = $this->resolveCompanyIdFromRequest();
        $filters = array(
            'from_date' => (string) $this->request->getGet('from_date'),
            'to_date' => (string) $this->request->getGet('to_date'),
            'date_from' => (string) $this->request->getGet('date_from'),
            'date_to' => (string) $this->request->getGet('date_to'),
            'as_of' => (string) $this->request->getGet('as_of'),
            'account_id' => (int) $this->request->getGet('account_id'),
            'account_code' => (string) $this->request->getGet('account_code'),
        );

        try {
            $data = $this->service->getReport($companyId, (string) $reportKey, $filters);
            return $this->jsonSuccess($data, 'Report loaded.');
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function contract()
    {
        return $this->jsonSuccess(array(
            'module' => 'standalone-accounting',
            'phase' => '1-3',
            'source_defaults' => array(
                'source_type' => 'manual',
                'source_module' => 'finance',
            ),
            'endpoints' => array(
                'GET  api/v1/finance/standalone/financial-years',
                'POST api/v1/finance/standalone/financial-years',
                'POST api/v1/finance/standalone/financial-years/{fy}/status',
                'POST api/v1/finance/standalone/financial-years/{fy}/activate',
                'POST api/v1/finance/standalone/financial-years/{fy}/year-end-close',
                'POST api/v1/finance/standalone/financial-years/{fy}/carry-forward',
                'GET  api/v1/finance/standalone/financial-years/active',
                'GET  api/v1/finance/standalone/chart-of-accounts',
                'POST api/v1/finance/standalone/ledger-groups',
                'POST api/v1/finance/standalone/ledgers',
                'POST api/v1/finance/standalone/ledgers/{id}/opening-balance',
                'POST api/v1/finance/standalone/vouchers',
                'POST api/v1/finance/standalone/vouchers/opening',
                'POST api/v1/finance/standalone/vouchers/{id}/validate|approve|post|reverse|cancel',
                'GET  api/v1/finance/standalone/vouchers/{id}/posting-summary',
                'GET/POST api/v1/finance/standalone/parties',
                'GET/POST api/v1/finance/standalone/ap/{tab}',
                'GET/POST api/v1/finance/standalone/ar/{tab}',
                'GET/POST api/v1/finance/standalone/banking/{tab}',
                'GET/POST api/v1/finance/standalone/tax/registers/{tab}',
                'GET/POST api/v1/finance/standalone/tax/rules',
                'GET/POST api/v1/finance/standalone/assets/{tab}',
                'POST api/v1/finance/standalone/assets/depreciation/run',
                'GET/POST api/v1/finance/standalone/payroll/{tab}',
                'GET  api/v1/finance/standalone/reports/{trial-balance|profit-loss|balance-sheet|general-ledger|ap-aging|ar-aging|cash-flow|bank-unreconciled|vendor-outstanding|customer-outstanding}',
                'GET  api/v1/finance/standalone/ops-contract',
            ),
            'note' => 'Existing Finance UI session AJAX routes remain. Integrations (ERP/HRMS/procurement) are not modified. See ops-contract for Phase 2/3 detail.',
        ), 'Standalone accounting API contract.');
    }

    protected function resolveCompanyIdFromRequest(array $body = array())
    {
        $companyId = 0;
        if (!empty($body)) {
            $companyId = $this->resolveFinanceCompanyId($body);
        }
        if ($companyId <= 0) {
            $companyId = (int) $this->request->getGet('company_id');
        }
        if ($companyId <= 0) {
            $companyId = (int) $this->request->getGet('brand_id');
        }
        if ($companyId <= 0) {
            $header = $this->request->getHeaderLine('X-Company-Id');
            $companyId = (int) $header;
        }
        return $companyId > 0 ? $companyId : 1;
    }
}
