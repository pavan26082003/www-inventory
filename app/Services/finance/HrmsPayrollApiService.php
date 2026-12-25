<?php

namespace App\Services\finance;

use App\Models\finance\FinanceHrmsPayrollApiModel;
use App\Models\finance\FinanceRequestsModel;
use Config\Finance_Database;
use RuntimeException;

/**
 * HrmsPayrollApiService
 * Business logic for HRMS payroll config + payment request APIs.
 * PHP 7.4.33 compatible.
 */
class HrmsPayrollApiService
{
    /** @var FinanceHrmsPayrollApiModel */
    protected $model;

    /** @var FinancePostingRequestEngine */
    protected $postingEngine;

    /** @var FinanceRequestsModel */
    protected $requestsModel;

    public function __construct()
    {
        $this->model = new FinanceHrmsPayrollApiModel();
        $this->postingEngine = new FinancePostingRequestEngine(Finance_Database::ci());
        $this->requestsModel = new FinanceRequestsModel();
    }

    public function storeConfigSnapshot($financeCompanyId, $companyCode, array $payload)
    {
        $financeCompanyId = (int) $financeCompanyId;
        $this->validateConfigSnapshot($payload);

        $row = $this->model->saveConfigSnapshot(array(
            'company_id' => $financeCompanyId,
            'company_code' => $companyCode,
            'brand_id' => isset($payload['brand_id']) ? (int) $payload['brand_id'] : null,
            'branch_id' => isset($payload['branch_id']) ? (int) $payload['branch_id'] : null,
            'payroll_month' => (string) $payload['payroll_month'],
            'config_snapshot_id' => (string) $payload['config_snapshot_id'],
            'effective_from' => !empty($payload['effective_from']) ? (string) $payload['effective_from'] : null,
            'effective_to' => !empty($payload['effective_to']) ? (string) $payload['effective_to'] : null,
            'currency' => !empty($payload['currency']) ? (string) $payload['currency'] : 'INR',
            'payload_json' => json_encode($payload),
        ));

        return array(
            'finance_company_id' => $financeCompanyId,
            'company_code' => $companyCode,
            'config_snapshot_id' => (string) $payload['config_snapshot_id'],
            'payroll_month' => (string) $payload['payroll_month'],
            'duplicate' => !empty($row['duplicate']),
            'stored_at' => (string) ($row['updated_at'] ?? date('Y-m-d H:i:s')),
        );
    }

    public function getConfigSnapshot($financeCompanyId, $configSnapshotId)
    {
        $row = $this->model->findConfigBySnapshotId((int) $financeCompanyId, (string) $configSnapshotId);
        if (!$row) {
            throw new RuntimeException('Payroll configuration snapshot not found.');
        }

        $payload = json_decode((string) $row['payload_json'], true);
        return array(
            'finance_company_id' => (int) $row['company_id'],
            'company_code' => (string) ($row['company_code'] ?? ''),
            'config_snapshot_id' => (string) $row['config_snapshot_id'],
            'payroll_month' => (string) $row['payroll_month'],
            'payload' => is_array($payload) ? $payload : array(),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        );
    }

    public function receivePaymentRequest($financeCompanyId, $companyCode, array $payload)
    {
        $financeCompanyId = (int) $financeCompanyId;
        $this->validatePaymentRequest($payload);

        $summary = isset($payload['payroll_summary']) && is_array($payload['payroll_summary']) ? $payload['payroll_summary'] : array();
        $payrollRun = isset($payload['payroll_run']) && is_array($payload['payroll_run']) ? $payload['payroll_run'] : array();
        $callback = isset($payload['callback']) && is_array($payload['callback']) ? $payload['callback'] : array();
        $accounting = isset($payload['accounting_instruction']) && is_array($payload['accounting_instruction']) ? $payload['accounting_instruction'] : array();

        $existing = $this->model->findPaymentByRequestNo($financeCompanyId, (string) $payload['request_no']);
        if ($existing) {
            return $this->buildPaymentResponse($existing, true);
        }

        $payload['request_type'] = 'payroll_payment_request';
        $payload['request_title'] = 'HRMS Payroll Payment - ' . (isset($payload['payroll_run']['payroll_month']) ? (string) $payload['payroll_run']['payroll_month'] : (string) $payload['request_no']);
        $erpImported = (new FinanceModuleErpBridgeService())->stageAndImportModulePayload($financeCompanyId, 0, 'hrms', $payload);
        $financeRequestId = (int) ($erpImported['finance_request_id'] ?? 0);
        $financeRequest = $financeRequestId > 0 ? $this->requestsModel->getRequest($financeCompanyId, $financeRequestId) : array();

        $preparedBy = isset($payrollRun['prepared_by']) ? (int) $payrollRun['prepared_by'] : 0;
        $branchId = isset($payload['branch_id']) ? (int) $payload['branch_id'] : 0;
        $payrollMonth = isset($payrollRun['payroll_month']) ? (string) $payrollRun['payroll_month'] : '';
        $payrollRunNo = isset($payrollRun['payroll_run_no']) ? (string) $payrollRun['payroll_run_no'] : '';
        $netPayable = isset($summary['net_payable_total']) ? (float) $summary['net_payable_total'] : 0.0;
        $companyCost = isset($summary['company_payroll_cost_total']) ? (float) $summary['company_payroll_cost_total'] : 0.0;

        if (empty($financeRequest)) {
            $financeRequest = $this->requestsModel->createRequest($financeCompanyId, $preparedBy > 0 ? $preparedBy : 1, array(
                'source_module' => 'hrms',
                'request_type' => 'payroll_payment_request',
                'request_scope' => 'external',
                'title' => 'HRMS Payroll Payment - ' . ($payrollMonth !== '' ? $payrollMonth : $payrollRunNo),
                'description' => 'Payroll payment request received from HRMS for run ' . $payrollRunNo . '.',
                'amount' => $netPayable,
                'priority' => 'high',
                'status' => 'pending',
                'reference_type' => 'hrms_payroll_run',
                'reference_id' => $payrollRunNo !== '' ? $payrollRunNo : (string) ($payload['request_no'] ?? ''),
                'branch_id' => $branchId > 0 ? $branchId : null,
                'payment_required' => true,
                'bank_required' => true,
            ));
        }

        $postingRequests = array();
        $accrualPostingId = null;
        $paymentPostingId = null;

        if (!empty($accounting['posting_required'])) {
            $eventDate = !empty($payrollRun['cycle_end_date']) ? (string) $payrollRun['cycle_end_date'] : date('Y-m-d');
            $syncBase = 'hrms:payroll:' . (string) $payload['request_no'];

            if ($companyCost > 0) {
                $accrualResult = $this->postingEngine->createRequest(array(
                    'company_id' => $financeCompanyId,
                    'branch_id' => $branchId > 0 ? $branchId : null,
                    'source_module' => 'hrms',
                    'source_table' => 'hrms_payroll_run',
                    'source_id' => isset($payrollRun['payroll_run_id']) ? (int) $payrollRun['payroll_run_id'] : null,
                    'source_ref_no' => $payrollRunNo !== '' ? $payrollRunNo : (string) $payload['request_no'],
                    'event_type' => 'payroll_accrual',
                    'event_date' => $eventDate,
                    'amount' => $companyCost,
                    'total_amount' => $companyCost,
                    'party_type' => 'payroll',
                    'party_name' => 'HRMS Payroll ' . $payrollMonth,
                    'requested_by' => $preparedBy > 0 ? $preparedBy : null,
                    'sync_key' => $syncBase . ':accrual',
                    'payload' => array(
                        'hrms_request_no' => (string) $payload['request_no'],
                        'payroll_month' => $payrollMonth,
                        'posting_type' => isset($accounting['posting_type']) ? (string) $accounting['posting_type'] : 'payroll_accrual_and_payment',
                        'salary_expense_ledger' => isset($accounting['salary_expense_ledger']) ? (string) $accounting['salary_expense_ledger'] : null,
                        'salary_payable_ledger' => isset($accounting['salary_payable_ledger']) ? (string) $accounting['salary_payable_ledger'] : null,
                        'statutory_summary' => isset($payload['statutory_summary']) ? $payload['statutory_summary'] : array(),
                    ),
                ));
                if (!empty($accrualResult['success'])) {
                    $accrualPostingId = isset($accrualResult['request_id']) ? (int) $accrualResult['request_id'] : null;
                    $postingRequests[] = array(
                        'event_type' => 'payroll_accrual',
                        'request_id' => $accrualPostingId,
                        'status' => isset($accrualResult['status']) ? (string) $accrualResult['status'] : 'pending',
                        'duplicate' => !empty($accrualResult['duplicate']),
                    );
                }
            }

            if ($netPayable > 0) {
                $paymentResult = $this->postingEngine->createRequest(array(
                    'company_id' => $financeCompanyId,
                    'branch_id' => $branchId > 0 ? $branchId : null,
                    'source_module' => 'hrms',
                    'source_table' => 'hrms_payroll_run',
                    'source_id' => isset($payrollRun['payroll_run_id']) ? (int) $payrollRun['payroll_run_id'] : null,
                    'source_ref_no' => $payrollRunNo !== '' ? $payrollRunNo : (string) $payload['request_no'],
                    'event_type' => 'payroll_payment',
                    'event_date' => $eventDate,
                    'amount' => $netPayable,
                    'total_amount' => $netPayable,
                    'party_type' => 'payroll',
                    'party_name' => 'HRMS Salary Disbursement ' . $payrollMonth,
                    'requested_by' => $preparedBy > 0 ? $preparedBy : null,
                    'sync_key' => $syncBase . ':payment',
                    'payload' => array(
                        'hrms_request_no' => (string) $payload['request_no'],
                        'payroll_month' => $payrollMonth,
                        'bank_ledger' => isset($accounting['bank_ledger']) ? (string) $accounting['bank_ledger'] : null,
                        'salary_payable_ledger' => isset($accounting['salary_payable_ledger']) ? (string) $accounting['salary_payable_ledger'] : null,
                        'employee_count' => isset($summary['employee_count']) ? (int) $summary['employee_count'] : 0,
                    ),
                ));
                if (!empty($paymentResult['success'])) {
                    $paymentPostingId = isset($paymentResult['request_id']) ? (int) $paymentResult['request_id'] : null;
                    $postingRequests[] = array(
                        'event_type' => 'payroll_payment',
                        'request_id' => $paymentPostingId,
                        'status' => isset($paymentResult['status']) ? (string) $paymentResult['status'] : 'pending',
                        'duplicate' => !empty($paymentResult['duplicate']),
                    );
                }
            }
        }

        $stored = $this->model->savePaymentRequest(array(
            'company_id' => $financeCompanyId,
            'company_code' => $companyCode,
            'brand_id' => isset($payload['brand_id']) ? (int) $payload['brand_id'] : null,
            'branch_id' => $branchId > 0 ? $branchId : null,
            'request_no' => (string) $payload['request_no'],
            'request_type' => (string) $payload['request_type'],
            'payroll_run_id' => isset($payrollRun['payroll_run_id']) ? (int) $payrollRun['payroll_run_id'] : null,
            'payroll_run_no' => $payrollRunNo !== '' ? $payrollRunNo : null,
            'payroll_month' => $payrollMonth !== '' ? $payrollMonth : null,
            'config_snapshot_id' => isset($payrollRun['config_snapshot_id']) ? (string) $payrollRun['config_snapshot_id'] : null,
            'employee_count' => isset($summary['employee_count']) ? (int) $summary['employee_count'] : 0,
            'gross_total' => isset($summary['gross_salary_total']) ? (float) $summary['gross_salary_total'] : 0.0,
            'net_payable_total' => $netPayable,
            'company_cost_total' => $companyCost,
            'currency' => !empty($summary['currency']) ? (string) $summary['currency'] : 'INR',
            'status' => 'received',
            'finance_request_id' => isset($financeRequest['id']) ? (int) $financeRequest['id'] : null,
            'accrual_posting_request_id' => $accrualPostingId,
            'payment_posting_request_id' => $paymentPostingId,
            'callback_reference' => isset($callback['callback_reference']) ? (string) $callback['callback_reference'] : null,
            'payload_json' => json_encode($payload),
        ));

        $stored['finance_request'] = $financeRequest;
        $stored['posting_requests'] = $postingRequests;

        return $this->buildPaymentResponse($stored, false);
    }

    public function getPaymentStatus($financeCompanyId, array $query)
    {
        $financeCompanyId = (int) $financeCompanyId;
        $erpStatus = (new FinanceErpBridgeService())->getIntegrationStatus('hrms', $financeCompanyId, $query);
        if (!empty($erpStatus['found'])) {
            return array_merge($erpStatus, array('found' => true));
        }

        $requestNo = isset($query['request_no']) ? trim((string) $query['request_no']) : '';
        $callbackReference = isset($query['callback_reference']) ? trim((string) $query['callback_reference']) : '';

        $row = null;
        if ($requestNo !== '') {
            $row = $this->model->findPaymentByRequestNo($financeCompanyId, $requestNo);
        } elseif ($callbackReference !== '') {
            $row = $this->model->findPaymentByCallbackReference($financeCompanyId, $callbackReference);
        } else {
            throw new RuntimeException('Provide request_no or callback_reference.');
        }

        if (!$row) {
            return array('found' => false);
        }

        return array(
            'found' => true,
            'request_no' => (string) $row['request_no'],
            'payroll_run_no' => (string) ($row['payroll_run_no'] ?? ''),
            'payroll_month' => (string) ($row['payroll_month'] ?? ''),
            'status' => (string) ($row['status'] ?? 'received'),
            'finance_request_id' => !empty($row['finance_request_id']) ? (int) $row['finance_request_id'] : null,
            'accrual_posting_request_id' => !empty($row['accrual_posting_request_id']) ? (int) $row['accrual_posting_request_id'] : null,
            'payment_posting_request_id' => !empty($row['payment_posting_request_id']) ? (int) $row['payment_posting_request_id'] : null,
            'callback_reference' => (string) ($row['callback_reference'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        );
    }

    protected function buildPaymentResponse(array $row, $duplicate)
    {
        $postingRequests = array();
        if (!empty($row['accrual_posting_request_id'])) {
            $postingRequests[] = array(
                'event_type' => 'payroll_accrual',
                'request_id' => (int) $row['accrual_posting_request_id'],
            );
        }
        if (!empty($row['payment_posting_request_id'])) {
            $postingRequests[] = array(
                'event_type' => 'payroll_payment',
                'request_id' => (int) $row['payment_posting_request_id'],
            );
        }
        if (!empty($row['posting_requests']) && is_array($row['posting_requests'])) {
            $postingRequests = $row['posting_requests'];
        }

        $financeRequest = isset($row['finance_request']) && is_array($row['finance_request']) ? $row['finance_request'] : array();

        return array(
            'request_no' => (string) ($row['request_no'] ?? ''),
            'payroll_run_no' => (string) ($row['payroll_run_no'] ?? ''),
            'payroll_month' => (string) ($row['payroll_month'] ?? ''),
            'duplicate' => (bool) $duplicate,
            'finance_request_id' => !empty($row['finance_request_id']) ? (int) $row['finance_request_id'] : (isset($financeRequest['id']) ? (int) $financeRequest['id'] : null),
            'finance_request_code' => isset($financeRequest['request_code']) ? (string) $financeRequest['request_code'] : null,
            'posting_requests' => $postingRequests,
            'callback_reference' => (string) ($row['callback_reference'] ?? ''),
            'status' => (string) ($row['status'] ?? 'received'),
        );
    }

    protected function validateConfigSnapshot(array $payload)
    {
        $required = array('company_id', 'payroll_month', 'config_snapshot_id', 'statutory_rules', 'earning_components', 'deduction_components', 'payroll_posting_ledgers');
        foreach ($required as $field) {
            if (!isset($payload[$field]) || (is_string($payload[$field]) && trim((string) $payload[$field]) === '')) {
                throw new RuntimeException($field . ' is required in payroll configuration snapshot.');
            }
        }
        if (!is_array($payload['earning_components']) || !is_array($payload['deduction_components'])) {
            throw new RuntimeException('earning_components and deduction_components must be arrays.');
        }
    }

    protected function validatePaymentRequest(array $payload)
    {
        $required = array('request_type', 'request_no', 'source_module', 'target_module', 'company_id', 'payroll_run', 'payroll_summary', 'accounting_instruction');
        foreach ($required as $field) {
            if (!isset($payload[$field]) || (is_string($payload[$field]) && trim((string) $payload[$field]) === '')) {
                throw new RuntimeException($field . ' is required in payroll payment request.');
            }
        }

        if (strtolower((string) $payload['request_type']) !== 'payroll_payment_request') {
            throw new RuntimeException('request_type must be payroll_payment_request.');
        }
        if (strtolower((string) $payload['source_module']) !== 'hrms') {
            throw new RuntimeException('source_module must be hrms.');
        }
        if (strtolower((string) $payload['target_module']) !== 'finance') {
            throw new RuntimeException('target_module must be finance.');
        }
        if (!is_array($payload['payroll_run']) || !is_array($payload['payroll_summary']) || !is_array($payload['accounting_instruction'])) {
            throw new RuntimeException('payroll_run, payroll_summary and accounting_instruction must be objects.');
        }
    }
}
