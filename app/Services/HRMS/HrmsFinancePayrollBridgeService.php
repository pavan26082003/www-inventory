<?php

declare(strict_types=1);

namespace App\Services\HRMS;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use Config\ERP_Database;
use Config\HRMS_Database;
use RuntimeException;
use Throwable;

/**
 * HRMS → ERP → Finance payroll bridge.
 *
 * This service does not insert into finance_db directly and does not create
 * payroll-specific ERP tables. It writes a universal request into erp_db so
 * Finance can fetch employee-wise salary + bank details from request JSON.
 * PHP 7.4 compatible.
 */
class HrmsFinancePayrollBridgeService
{
    private BaseConnection $hrmsDb;
    private BaseConnection $erpDb;
    private BaseConnection $factorDb;

    /** @var array<string, array<int, string>> */
    private array $columns = [];

    /** @var array<string, string> */
    private array $tableCache = [];

    public function __construct(?BaseConnection $hrmsDb = null, ?BaseConnection $erpDb = null, ?BaseConnection $factorDb = null)
    {
        $this->hrmsDb = $hrmsDb ?: HRMS_Database::ci();
        $this->erpDb = $erpDb ?: ERP_Database::ci();
        $this->factorDb = $factorDb ?: Database::connect();
    }

    private function assertCanonicalErpRequestSchema(): void
    {
        $types = [];
        foreach ($this->erpDb->getFieldData('erp_requests') as $field) {
            $types[(string) $field->name] = strtolower((string) $field->type);
        }
        foreach (['brand_id', 'branch_id', 'company_id'] as $column) {
            $type = $types[$column] ?? '';
            if (!preg_match('/^(var)?char|text$/', $type)) {
                throw new RuntimeException(
                    'ERP Finance request schema cannot store canonical Factor organization IDs. Payroll was not sent.'
                );
            }
        }
    }

    public function sendPayrollToFinance($brandId, int $runId, int $actorUserId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $runId <= 0) {
            throw new RuntimeException('Valid brand and payroll run are required.');
        }

        $run = $this->getPayrollRun($brandId, $runId);
        if (empty($run)) {
            throw new RuntimeException('Payroll run not found.');
        }

        $status = strtolower(trim((string) ($run['status'] ?? '')));
        if ($status !== 'locked') {
            throw new RuntimeException('Lock payroll before sending it to Finance.');
        }

        $items = $this->getPayrollItems($brandId, $runId);
        if (empty($items)) {
            throw new RuntimeException('No payroll items found for this payroll run.');
        }

        $requestNo = $this->buildRequestNo($brandId, $run);
        $idempotencyKey = $this->buildIdempotencyKey($brandId, $runId);
        $callbackReference = $requestNo;

        $existing = $this->erpDb->table('erp_requests')
            ->where('idempotency_key', $idempotencyKey)
            ->get(1)
            ->getRowArray();

        if (!empty($existing)) {
            $payload = $this->buildPayloadFromExisting($existing, $run, $items, $callbackReference);
            return [
                'duplicate' => true,
                'payload' => $payload,
                'response' => [
                    'finance_request_id' => (int) ($existing['id'] ?? 0),
                    'finance_request_code' => (string) ($existing['request_no'] ?? $requestNo),
                    'erp_request_id' => (int) ($existing['id'] ?? 0),
                    'erp_request_no' => (string) ($existing['request_no'] ?? $requestNo),
                    'integration_request_id' => $this->findIntegrationRequestId((int) ($existing['id'] ?? 0)),
                    'status' => (string) ($existing['request_status'] ?? 'submitted'),
                    'payment_status' => (string) ($existing['payment_status'] ?? 'pending'),
                    'message' => 'Payroll request already exists in ERP bridge.',
                ],
            ];
        }

        $payload = $this->buildPayrollPayload($brandId, $run, $items, $actorUserId, $requestNo, $idempotencyKey, $callbackReference);
        $this->assertPayrollBankPayloadReady($payload);
        $this->assertCanonicalErpRequestSchema();

        $this->erpDb->transBegin();

        try {
            $erpRequestId = $this->createErpRequest($payload, $actorUserId);
            $this->createErpRequestItems($erpRequestId, $payload);
            $integrationId = $this->createIntegrationRequest($erpRequestId, $payload, $actorUserId);
            $this->createModuleLinks($erpRequestId, $payload);
            $this->createEvent($erpRequestId, $payload, 'request.created', 'Universal request created', $actorUserId);
            $this->createFinanceNotification($erpRequestId, $payload, $actorUserId);

            if ($this->erpDb->transStatus() === false) {
                throw new RuntimeException('ERP bridge transaction failed.');
            }

            $this->erpDb->transCommit();
        } catch (Throwable $e) {
            $this->erpDb->transRollback();
            throw $e;
        }

        $response = [
            'finance_request_id' => $erpRequestId,
            'finance_request_code' => $requestNo,
            'erp_request_id' => $erpRequestId,
            'erp_request_no' => $requestNo,
            'integration_request_id' => $integrationId,
            'status' => 'submitted',
            'payment_status' => 'pending',
            'message' => 'Payroll payment request created in ERP bridge for Finance.',
        ];

        return [
            'duplicate' => false,
            'payload' => $payload,
            'response' => $response,
        ];
    }

    public function pollFinanceStatus($brandId, string $requestNo): array
    {
        $requestNo = trim($requestNo);
        if ($requestNo === '') {
            throw new RuntimeException('Finance request number is required.');
        }

        $request = $this->erpDb->table('erp_requests')
            ->where('brand_id', $brandId)
            ->where('request_no', $requestNo)
            ->get(1)
            ->getRowArray();

        if (empty($request)) {
            throw new RuntimeException('ERP Finance request was not found.');
        }

        $integration = [];
        if ($this->erpDb->tableExists('erp_module_integration_requests')) {
            $integration = $this->erpDb->table('erp_module_integration_requests')
                ->where('request_id', (int) $request['id'])
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray() ?: [];
        }

        $paymentStatus = strtolower(trim((string) ($request['payment_status'] ?? $integration['payment_status'] ?? 'pending')));
        $requestStatus = strtolower(trim((string) ($request['request_status'] ?? $integration['request_status'] ?? 'submitted')));

        $status = $requestStatus;
        if ($paymentStatus === 'paid' || in_array($requestStatus, ['paid', 'completed'], true)) {
            $status = 'paid';
        } elseif (in_array($paymentStatus, ['failed', 'rejected', 'cancelled'], true) || in_array($requestStatus, ['failed', 'rejected', 'cancelled'], true)) {
            $status = $paymentStatus !== 'pending' ? $paymentStatus : $requestStatus;
        } elseif (in_array($requestStatus, ['processing', 'accepted'], true) || in_array($paymentStatus, ['processing', 'on_hold'], true)) {
            $status = 'processing';
        } elseif (in_array($requestStatus, ['submitted', 'pending'], true)) {
            $status = 'received';
        }

        return $this->normalizeFinanceStatusPayload([
            'callback_reference' => (string) ($request['request_no'] ?? $requestNo),
            'request_no' => (string) ($request['request_no'] ?? $requestNo),
            'finance_request_id' => (int) ($request['id'] ?? 0),
            'finance_request_no' => (string) ($request['target_reference_no'] ?? $request['request_no'] ?? $requestNo),
            'status' => $status,
            'payment_status' => $paymentStatus !== '' ? $paymentStatus : 'pending',
            'bank_reference_no' => (string) ($request['target_reference_no'] ?? ''),
            'message' => (string) ($request['last_response_key'] ?? $integration['last_event_key'] ?? ''),
            'raw' => [
                'request' => $request,
                'integration' => $integration,
            ],
        ]);
    }

    public function normalizeFinanceStatusPayload(array $payload): array
    {
        $status = strtolower(trim((string) ($payload['status'] ?? $payload['request_status'] ?? $payload['finance_status'] ?? 'received')));
        $paymentStatus = strtolower(trim((string) ($payload['payment_status'] ?? '')));

        if ($paymentStatus === '') {
            if (in_array($status, ['paid', 'completed'], true)) {
                $paymentStatus = 'paid';
            } elseif (in_array($status, ['failed', 'rejected', 'cancelled'], true)) {
                $paymentStatus = 'failed';
            } else {
                $paymentStatus = 'processing';
            }
        }

        return [
            'callback_reference' => trim((string) ($payload['callback_reference'] ?? $payload['request_no'] ?? $payload['erp_request_no'] ?? $payload['finance_request_no'] ?? '')),
            'request_no' => trim((string) ($payload['request_no'] ?? $payload['erp_request_no'] ?? $payload['callback_reference'] ?? '')),
            'finance_request_id' => (int) ($payload['finance_request_id'] ?? $payload['erp_request_id'] ?? 0),
            'finance_request_no' => trim((string) ($payload['finance_request_no'] ?? $payload['erp_request_no'] ?? $payload['request_no'] ?? '')),
            'status' => $status !== '' ? $status : 'received',
            'payment_status' => $paymentStatus,
            'bank_reference_no' => trim((string) ($payload['bank_reference_no'] ?? $payload['payment_reference'] ?? $payload['payment_batch_reference'] ?? '')),
            'paid_at' => trim((string) ($payload['paid_at'] ?? '')),
            'failed_at' => trim((string) ($payload['failed_at'] ?? '')),
            'failure_reason' => trim((string) ($payload['failure_reason'] ?? $payload['error_message'] ?? '')),
            'message' => trim((string) ($payload['message'] ?? $payload['failure_reason'] ?? $payload['error_message'] ?? '')),
            'raw' => $payload,
        ];
    }

    public function parseFinanceCallback(array $payload): array
    {
        return $this->normalizeFinanceStatusPayload($payload);
    }

    private function getPayrollRun($brandId, int $runId): array
    {
        return $this->hrmsDb->table('hrms_payroll_runs')
            ->where('brand_id', $brandId)
            ->where('id', $runId)
            ->get(1)
            ->getRowArray() ?: [];
    }

    private function getPayrollItems($brandId, int $runId): array
    {
        return $this->hrmsDb->table('hrms_payroll_run_items')
            ->where('brand_id', $brandId)
            ->where('payroll_run_id', $runId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    private function buildRequestNo($brandId, array $run): string
    {
        $runId = (int) ($run['id'] ?? 0);
        $month = preg_replace('/[^0-9]/', '', (string) ($run['payroll_month'] ?? date('Ym')));
        $month = substr($month . date('Ym'), 0, 6);

        return 'ERP-REQ-HRMS-PAY-' . $month . '-B' . $brandId . '-R' . $runId;
    }

    private function buildIdempotencyKey($brandId, int $runId): string
    {
        return 'hrms-finance-payroll-run-' . $brandId . '-' . $runId . '-v1';
    }

    private function buildPayloadFromExisting(array $existing, array $run, array $items, string $callbackReference): array
    {
        $payload = $this->decodeJson((string) ($existing['request_payload_json'] ?? ''));
        if (!empty($payload)) {
            $payload['request_no'] = (string) ($existing['request_no'] ?? $payload['request_no'] ?? '');
            return $payload;
        }

        return [
            'schema_version' => 'erp.universal.request.v1',
            'request_no' => (string) ($existing['request_no'] ?? ''),
            'payroll_run' => [
                'payroll_run_id' => (int) ($run['id'] ?? 0),
                'payroll_run_no' => (string) ($run['payroll_code'] ?? ''),
            ],
            'items' => $items,
            'callback' => [
                'callback_reference' => $callbackReference,
            ],
        ];
    }

    private function buildPayrollPayload($brandId, array $run, array $items, int $actorUserId, string $requestNo, string $idempotencyKey, string $callbackReference): array
    {
        $runId = (int) ($run['id'] ?? 0);
        $runNo = (string) ($run['payroll_code'] ?? $run['run_code'] ?? ('PAY-' . $runId));
        $month = (string) ($run['payroll_month'] ?? date('Y-m-01'));
        $periodStart = (string) ($run['cycle_start_date'] ?? $month);
        $periodEnd = (string) ($run['cycle_end_date'] ?? date('Y-m-t', strtotime($month)));
        $companyId = \App\Services\HRMS\FactorOrganizationKey::id($run['company_id'] ?? $brandId);
        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($run['branch_id'] ?? '') ?: null;
        if ($companyId !== \App\Services\HRMS\FactorOrganizationKey::id($brandId)) {
            throw new RuntimeException('Payroll company does not match the authenticated HRMS company.');
        }
        $currency = 'INR';

        $linePayloads = [];
        $totals = [
            'employee_count' => 0,
            'gross_salary_total' => 0.0,
            'total_earnings' => 0.0,
            'total_deductions' => 0.0,
            'employer_contribution_total' => 0.0,
            'net_payable' => 0.0,
            'bank_credit_total' => 0.0,
            'missing_bank_count' => 0,
            'verified_bank_count' => 0,
            'pending_bank_count' => 0,
        ];

        foreach ($items as $index => $item) {
            $line = $this->buildEmployeeLinePayload($brandId, $run, $item, $index + 1);
            $linePayloads[] = $line;

            $totals['employee_count']++;
            $totals['gross_salary_total'] += (float) ($line['salary_structure']['gross_salary'] ?? 0);
            $totals['total_earnings'] += (float) ($line['salary_structure']['total_earnings'] ?? 0);
            $totals['total_deductions'] += (float) ($line['deductions']['total_deductions'] ?? 0);
            $totals['employer_contribution_total'] += (float) ($line['employer_contributions']['total_employer_contribution'] ?? 0);
            $totals['net_payable'] += (float) ($line['net_pay']['net_payable'] ?? 0);
            $lineNetPayable = (float) ($line['net_pay']['net_payable'] ?? 0);
            $paymentRequired = $lineNetPayable > 0.01;
            $totals['bank_credit_total'] += (float) ($line['bank_payment']['payment_amount'] ?? 0);

            $bankStatus = strtolower((string) ($line['bank_payment']['bank_verification_status'] ?? 'missing'));
            if (!$paymentRequired || $bankStatus === 'not_required') {
                // Zero-payable employees do not need a bank account for a Finance payment request.
            } elseif ($bankStatus === 'verified') {
                $totals['verified_bank_count']++;
            } elseif ($bankStatus === 'missing') {
                $totals['missing_bank_count']++;
            } else {
                $totals['pending_bank_count']++;
            }
        }

        foreach (array_keys($totals) as $key) {
            if (is_float($totals[$key])) {
                $totals[$key] = $this->money($totals[$key]);
            }
        }

        $difference = $this->money($totals['net_payable'] - $totals['bank_credit_total']);
        $verificationStatus = ($difference == 0.0 && (int) $totals['missing_bank_count'] === 0)
            ? 'pending_finance_verification'
            : 'needs_hrms_review';

        return [
            'schema_version' => 'erp.universal.request.v1',
            'request_no' => $requestNo,
            'identity' => [
                'erp_request_no' => $requestNo,
                'correlation_id' => 'ERP-CORR-HRMS-PAY-' . $brandId . '-' . $runId,
                'trace_id' => 'ERP-TRACE-HRMS-PAY-' . $brandId . '-' . $runId,
                'idempotency_key' => $idempotencyKey,
            ],
            'routing' => [
                'source_module' => 'hrms',
                'target_module' => 'finance',
                'request_key' => 'hrms.finance.payroll_payment.requested',
                'request_type' => 'payroll_payment',
                'request_category' => 'payroll_run',
                'business_object' => 'payroll_run',
            ],
            'module_references' => [
                'source' => [
                    'module' => 'hrms',
                    'reference_type' => 'payroll_run',
                    'reference_id' => $runId,
                    'reference_no' => $runNo,
                ],
                'target' => [
                    'module' => 'finance',
                    'reference_type' => 'finance_payroll_request',
                    'reference_id' => null,
                    'reference_no' => null,
                ],
            ],
            'tenant' => [
                'company_id' => $companyId,
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'department_id' => null,
            ],
            'actor' => [
                'requested_by_user_id' => $actorUserId,
                'role' => 'hrms_payroll_user',
            ],
            'status' => [
                'request_status' => 'submitted',
                'approval_status' => 'not_required',
                'fulfillment_status' => 'not_started',
                'payment_status' => 'pending',
                'document_status' => 'not_required',
                'attachment_status' => 'not_required',
            ],
            'approval' => [
                'approval_required' => false,
                'approval_flow_key' => null,
                'approver_role' => null,
            ],
            'payroll_run' => [
                'payroll_run_id' => $runId,
                'payroll_run_no' => $runNo,
                'config_snapshot_id' => 'HRMS-PAYROLL-RUN-' . $runId,
            ],
            'payroll' => [
                'payroll_run_id' => $runId,
                'payroll_no' => $runNo,
                'payroll_month' => date('Y-m', strtotime($month)),
                'payroll_period_start' => $periodStart,
                'payroll_period_end' => $periodEnd,
                'salary_cycle' => 'monthly',
                'employee_count' => (int) $totals['employee_count'],
                'currency' => $currency,
                'gross_salary_total' => $this->money($totals['gross_salary_total']),
                'total_earnings' => $this->money($totals['total_earnings']),
                'total_deductions' => $this->money($totals['total_deductions']),
                'employer_contribution_total' => $this->money($totals['employer_contribution_total']),
                'net_payable' => $this->money($totals['net_payable']),
            ],
            'amount_summary' => [
                'currency' => $currency,
                'subtotal_amount' => $this->money($totals['gross_salary_total']),
                'tax_amount' => 0.0,
                'gst_rate' => 0.0,
                'gst_type' => 'not_applicable',
                'total_amount' => $this->money($totals['net_payable']),
                'paid_amount' => 0.0,
                'balance_amount' => $this->money($totals['net_payable']),
                'payment_status' => 'pending',
            ],
            'verification_summary' => [
                'finance_verification_required' => true,
                'hrms_net_payable' => $this->money($totals['net_payable']),
                'employee_net_total' => $this->money($totals['net_payable']),
                'bank_credit_total' => $this->money($totals['bank_credit_total']),
                'difference_amount' => $difference,
                'employee_count_expected' => (int) $totals['employee_count'],
                'employee_line_count' => count($linePayloads),
                'bank_details_required' => true,
                'bank_verified_count' => (int) $totals['verified_bank_count'],
                'bank_missing_count' => (int) $totals['missing_bank_count'],
                'bank_pending_count' => (int) $totals['pending_bank_count'],
                'kyc_required' => true,
                'verification_status' => $verificationStatus,
            ],
            'items' => $linePayloads,
            'documents' => [],
            'attachments' => [],
            'callback' => [
                'reply_required' => true,
                'callback_reference' => $callbackReference,
                'response_event_key' => 'finance.hrms.payroll_payment.completed',
                'notify_source_module' => true,
            ],
            'metadata' => [
                'created_from' => 'hrms_payroll_review',
                'created_by_module' => 'hrms',
                'created_by_user_id' => $actorUserId,
                'created_at' => date('Y-m-d H:i:s'),
                'notes' => 'HRMS payroll payment request created from locked payroll review. HR approval is currently not required in this workflow.',
            ],
        ];
    }


    private function assertPayrollBankPayloadReady(array $payload): void
    {
        $missing = [];
        foreach (($payload['items'] ?? []) as $line) {
            $employeeName = (string) ($line['employee']['employee_name'] ?? $line['item_name'] ?? 'Employee');
            $netPayable = (float) ($line['net_pay']['net_payable'] ?? $line['total_amount'] ?? 0);
            $bank = is_array($line['bank_payment'] ?? null) ? $line['bank_payment'] : [];
            $bankStatus = strtolower((string) ($bank['bank_verification_status'] ?? 'missing'));
            if ($netPayable <= 0.01 || $bankStatus === 'not_required') {
                continue;
            }
            $required = [
                'bank_account_id' => 'bank account',
                'account_holder_name' => 'account holder name',
                'bank_name' => 'bank name',
                'ifsc_code' => 'IFSC code',
                'account_number_masked' => 'account number',
            ];
            foreach ($required as $key => $label) {
                $value = $bank[$key] ?? null;
                if ($value === null || trim((string) $value) === '') {
                    $missing[] = $employeeName . ' missing ' . $label;
                    break;
                }
            }
        }

        if (!empty($missing)) {
            $preview = implode('; ', array_slice($missing, 0, 5));
            $more = count($missing) > 5 ? ' +' . (count($missing) - 5) . ' more' : '';
            throw new RuntimeException('Cannot send payroll to Finance. Salary bank details are missing: ' . $preview . $more);
        }

        $summary = is_array($payload['verification_summary'] ?? null) ? $payload['verification_summary'] : [];
        $difference = (float) ($summary['difference_amount'] ?? 0);
        if (abs($difference) > 0.01) {
            throw new RuntimeException('Cannot send payroll to Finance. Employee net total and bank credit total do not match. Difference: ' . number_format($difference, 2));
        }
    }

    private function buildEmployeeLinePayload($brandId, array $run, array $item, int $lineNo): array
    {
        $userId = (int) ($item['user_id'] ?? 0);
        $user = $this->getHrmsUser($userId);
        $salary = $this->getSalaryStructure((int) ($item['salary_structure_id'] ?? 0));
        // HRMS, ERP and Factor IDs are different namespaces. An offline
        // employee has no Factor payment account until one is explicitly linked.
        $factorUserId = (int) ($user['factor_user_id'] ?? 0);

        $selectedBankAccountId = (int) ($item['payroll_bank_account_id'] ?? $salary['payroll_bank_account_id'] ?? 0);
        $bank = $this->findPayrollBankAccount($factorUserId, $selectedBankAccountId);
        $netPayable = $this->money($item['net_payable'] ?? 0);
        $bankPayment = $this->buildBankPaymentPayload($factorUserId, $bank, $item, $netPayable);

        $line = [
            'line_no' => $lineNo,
            'item_code' => (string) ($item['employee_code_snapshot'] ?? $user['employee_code'] ?? ('EMP-' . $userId)),
            'item_name' => (string) (($item['employee_name_snapshot'] ?? $user['display_name'] ?? 'Employee') . ' Salary - ' . date('M Y', strtotime((string) ($run['payroll_month'] ?? date('Y-m-01'))))),
            'uom' => 'Employee',
            'requested_qty' => 1,
            'approved_qty' => 1,
            'unit_price' => $netPayable,
            'total_amount' => $netPayable,
            'employee' => [
                'hrms_user_id' => $userId,
                'factor_user_id' => $factorUserId,
                'employee_id' => $userId,
                'employee_code' => (string) ($item['employee_code_snapshot'] ?? $user['employee_code'] ?? ''),
                'employee_name' => (string) ($item['employee_name_snapshot'] ?? $user['display_name'] ?? 'Employee'),
                'department_id' => !empty($item['department_id']) ? (int) $item['department_id'] : null,
                'department_name' => (string) ($item['department_name'] ?? $user['department_name'] ?? ''),
                'designation' => (string) ($item['designation_name'] ?? $user['designation_name'] ?? ''),
                'branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($item['branch_id'] ?? '') ?: null,
                'cost_center' => (string) ($user['cost_center'] ?? ''),
                'employment_status' => (string) ($user['employment_status'] ?? 'active'),
            ],
            'salary_structure' => [
                'salary_structure_id' => !empty($item['salary_structure_id']) ? (int) $item['salary_structure_id'] : null,
                'salary_structure_no' => (string) ($salary['structure_name'] ?? ''),
                'ctc_monthly' => $this->money($salary['monthly_ctc'] ?? $item['monthly_gross'] ?? 0),
                'gross_salary' => $this->money($item['monthly_gross'] ?? $salary['monthly_gross'] ?? 0),
                'basic_salary' => $this->money($item['basic_amount'] ?? $salary['basic_amount'] ?? 0),
                'total_earnings' => $this->money($item['gross_earnings'] ?? 0),
            ],
            'deductions' => [
                'pf_employee' => $this->money($item['employee_pf_amount'] ?? 0),
                'esi_employee' => $this->money($item['employee_esi_amount'] ?? 0),
                'tds' => $this->money($item['tds_amount'] ?? 0),
                'professional_tax' => $this->money($item['professional_tax_amount'] ?? 0),
                'leave_deduction' => $this->money(($item['lop_deduction'] ?? 0) + ($item['late_deduction'] ?? 0)),
                'other_deductions' => $this->money(max(0, ((float) ($item['employee_deduction_total'] ?? 0)) - ((float) ($item['employee_pf_amount'] ?? 0)) - ((float) ($item['employee_esi_amount'] ?? 0)) - ((float) ($item['tds_amount'] ?? 0)) - ((float) ($item['professional_tax_amount'] ?? 0)) - ((float) ($item['lop_deduction'] ?? 0)) - ((float) ($item['late_deduction'] ?? 0)))),
                'total_deductions' => $this->money($item['employee_deduction_total'] ?? 0),
            ],
            'employer_contributions' => [
                'pf_employer' => $this->money($item['employer_pf_amount'] ?? 0),
                'esi_employer' => $this->money($item['employer_esi_amount'] ?? 0),
                'total_employer_contribution' => $this->money($item['employer_contribution_total'] ?? 0),
            ],
            'net_pay' => [
                'gross_salary' => $this->money($item['gross_earnings'] ?? 0),
                'total_deductions' => $this->money($item['employee_deduction_total'] ?? 0),
                'net_payable' => $netPayable,
                'calculation_formula' => 'gross_salary - total_deductions',
                'calculation_status' => 'hrms_calculated',
            ],
            'bank_payment' => $bankPayment,
            'statutory' => [
                'kyc_status' => !empty($bank) && ($bank['verification_status'] ?? '') === 'verified' ? 'bank_verified' : 'pending',
                'bank_document_verified' => !empty($bank) && ($bank['verification_status'] ?? '') === 'verified',
                'document_reference_id' => !empty($bank['verification_document_id']) ? (string) $bank['verification_document_id'] : null,
            ],
            'finance_verification' => [
                'requires_finance_check' => true,
                'expected_net_pay' => $netPayable,
                'calculated_net_pay' => $netPayable,
                'difference_amount' => 0.0,
                'verification_status' => 'pending',
            ],
            'source' => [
                'hrms_payroll_run_item_id' => (int) ($item['id'] ?? 0),
            ],
        ];

        $this->snapshotBankToHrmsItem($brandId, (int) ($item['id'] ?? 0), $bankPayment);

        return $line;
    }

    private function buildBankPaymentPayload(int $factorUserId, array $bank, array $item, float $netPayable): array
    {
        if (empty($bank)) {
            if ($netPayable <= 0.01) {
                return [
                    'payment_required' => false,
                    'payment_mode' => 'not_required',
                    'bank_account_source' => 'not_required_zero_net_payable',
                    'factor_user_id' => $factorUserId,
                    'bank_account_id' => null,
                    'beneficiary_name' => (string) ($item['employee_name_snapshot'] ?? 'Employee'),
                    'bank_name' => null,
                    'account_holder_name' => (string) ($item['employee_name_snapshot'] ?? 'Employee'),
                    'account_number_masked' => null,
                    'account_number_last4' => null,
                    'ifsc_code' => null,
                    'branch_name' => null,
                    'account_type' => null,
                    'payment_amount' => 0.0,
                    'bank_verification_status' => 'not_required',
                    'bank_document_reference_id' => null,
                    'account_number_encrypted_base64' => null,
                    'reason' => 'Zero net payable. No bank credit required for this payroll run item.',
                ];
            }

            return [
                'payment_required' => true,
                'payment_mode' => (string) ($item['payroll_payment_mode'] ?? 'bank_transfer'),
                'bank_account_source' => $factorUserId > 0 ? '' . \App\Services\HRMS\Authorization\FactorSchema::name() . '.user_bank_accounts' : 'missing_factor_identity',
                'factor_user_id' => $factorUserId,
                'bank_account_id' => null,
                'beneficiary_name' => (string) ($item['employee_name_snapshot'] ?? 'Employee'),
                'bank_name' => null,
                'account_holder_name' => (string) ($item['employee_name_snapshot'] ?? 'Employee'),
                'account_number_masked' => null,
                'account_number_last4' => null,
                'ifsc_code' => null,
                'branch_name' => null,
                'account_type' => null,
                'payment_amount' => $netPayable,
                'bank_verification_status' => 'missing',
                'bank_document_reference_id' => null,
                'account_number_encrypted_base64' => null,
                'reason' => $factorUserId > 0
                    ? 'No verified payroll bank account is available for the linked eFactor identity.'
                    : 'No payment destination is configured for this HRMS employee without an eFactor identity.',
            ];
        }

        $encrypted = $bank['account_number_encrypted'] ?? null;
        $encryptedBase64 = null;
        if ($encrypted !== null && $encrypted !== '') {
            $encryptedBase64 = base64_encode((string) $encrypted);
        }

        return [
            'payment_required' => $netPayable > 0.01,
            'payment_mode' => (string) ($item['payroll_payment_mode'] ?? 'bank_transfer'),
            'bank_account_source' => '' . \App\Services\HRMS\Authorization\FactorSchema::name() . '.user_bank_accounts',
            'factor_user_id' => $factorUserId,
            'bank_account_id' => !empty($bank['id']) ? (int) $bank['id'] : null,
            'beneficiary_name' => (string) ($bank['account_holder_name'] ?? $item['employee_name_snapshot'] ?? 'Employee'),
            'bank_name' => (string) ($bank['bank_name'] ?? ''),
            'account_holder_name' => (string) ($bank['account_holder_name'] ?? ''),
            'account_number_masked' => (string) ($bank['account_number_masked'] ?? ''),
            'account_number_last4' => (string) ($bank['account_number_last4'] ?? ''),
            'ifsc_code' => (string) ($bank['ifsc_code'] ?? ''),
            'branch_name' => (string) ($bank['branch_name'] ?? ''),
            'account_type' => (string) ($bank['account_type'] ?? ''),
            'payment_amount' => $netPayable,
            'bank_verification_status' => (string) ($bank['verification_status'] ?? 'pending'),
            'bank_document_reference_id' => !empty($bank['verification_document_id']) ? (int) $bank['verification_document_id'] : null,
            'account_number_encrypted_base64' => $encryptedBase64,
        ];
    }

    private function getHrmsUser(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        $table = $this->resolveHrmsTable(['hrms_users', 'users']);
        if ($table === '') {
            return [];
        }

        return $this->hrmsDb->table($table)->where('id', $userId)->get(1)->getRowArray() ?: [];
    }

    private function getSalaryStructure(int $salaryStructureId): array
    {
        if ($salaryStructureId <= 0 || !$this->hrmsDb->tableExists('hrms_employee_salary_structures')) {
            return [];
        }

        return $this->hrmsDb->table('hrms_employee_salary_structures')
            ->where('id', $salaryStructureId)
            ->get(1)
            ->getRowArray() ?: [];
    }

    private function findPayrollBankAccount(int $factorUserId, int $selectedBankAccountId = 0): array
    {
        if ($factorUserId <= 0) {
            return [];
        }

        $result = (new FactorAssetHttpClient())->bankList(
            $factorUserId,
            \App\Services\HRMS\FactorAssetContext::actorUserId(),
            \App\Services\HRMS\FactorAssetContext::brandId()
        );
        $accounts = $result['data']['accounts'] ?? [];
        if (empty($result['success']) || !is_array($accounts)) {
            $outcome = (string) ($result['outcome'] ?? 'error');
            if ($outcome === 'missing') {
                return [];
            }
            if ($outcome === 'denied') {
                throw new RuntimeException('Cannot send payroll to Finance. Bank lookup was denied for this employee.');
            }
            throw new RuntimeException('Cannot send payroll to Finance. Bank lookup failed.');
        }
        $fallback = [];
        foreach ($accounts as $account) {
            if ($selectedBankAccountId > 0 && (int) ($account['id'] ?? 0) === $selectedBankAccountId) {
                return $account;
            }
            if (!$fallback && (!empty($account['is_primary_payroll']) || !empty($account['allow_payroll_credit']))) {
                $fallback = $account;
            }
        }
        return $fallback;
    }

    private function createErpRequest(array $payload, int $actorUserId): int
    {
        $payroll = $payload['payroll'];
        $tenant = $payload['tenant'];
        $amount = $payload['amount_summary'];
        $identity = $payload['identity'];
        $routing = $payload['routing'];
        $source = $payload['module_references']['source'];
        $target = $payload['module_references']['target'];
        $status = $payload['status'];

        $row = [
            'brand_id' => $tenant['brand_id'],
            'branch_id' => $tenant['branch_id'],
            'department_id' => $tenant['department_id'],
            'company_id' => $tenant['company_id'],
            'request_no' => $payload['request_no'],
            'request_title' => 'Payroll payment - ' . (string) ($payroll['payroll_no'] ?? ''),
            'request_description' => 'Salary disbursement request from HRMS payroll.',
            'request_type' => $routing['request_type'],
            'request_category' => $routing['request_category'],
            'source_module' => $routing['source_module'],
            'source_reference_type' => $source['reference_type'],
            'source_reference_id' => $source['reference_id'],
            'source_reference_no' => $source['reference_no'],
            'target_module' => $routing['target_module'],
            'target_reference_type' => $target['reference_type'],
            'target_reference_id' => null,
            'target_reference_no' => null,
            'workflow_instance_id' => null,
            'requested_by_user_id' => $actorUserId,
            'priority' => 'normal',
            'request_status' => $status['request_status'],
            'approval_status' => $status['approval_status'],
            'fulfillment_status' => $status['fulfillment_status'],
            'submitted_at' => date('Y-m-d H:i:s'),
            'total_estimated_amount' => $amount['total_amount'],
            'currency_code' => $amount['currency'],
            'request_payload_json' => json_encode($payload),
            'response_payload_json' => null,
            'meta_json' => json_encode(['verification_summary' => $payload['verification_summary']]),
            'status' => 'active',
            'created_by_user_id' => $actorUserId,
            'updated_by_user_id' => $actorUserId,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
            'schema_version' => $payload['schema_version'],
            'correlation_id' => $identity['correlation_id'],
            'trace_id' => $identity['trace_id'],
            'idempotency_key' => $identity['idempotency_key'],
            'request_key' => $routing['request_key'],
            'business_object' => $routing['business_object'],
            'workflow_stage' => null,
            'payment_status' => $status['payment_status'],
            'document_status' => $status['document_status'],
            'attachment_status' => $status['attachment_status'],
            'subtotal_amount' => 0,
            'tax_amount' => 0,
            'gst_rate' => 0,
            'gst_type' => 'GST',
            'paid_amount' => 0,
            'balance_amount' => $amount['total_amount'],
        ];

        return $this->insertFiltered($this->erpDb, 'erp_requests', $row);
    }

    private function createErpRequestItems(int $erpRequestId, array $payload): array
    {
        $map = [];
        foreach ($payload['items'] as $line) {
            $row = [
                'request_id' => $erpRequestId,
                'brand_id' => $payload['tenant']['brand_id'],
                'line_no' => $line['line_no'],
                'item_source_module' => 'hrms',
                'item_reference_type' => 'payroll_run_item',
                'item_reference_id' => (int) ($line['source']['hrms_payroll_run_item_id'] ?? 0),
                'item_code' => $line['item_code'],
                'item_name' => $line['item_name'],
                'item_description' => 'Employee salary payable line.',
                'unit_name' => 'Employee',
                'requested_qty' => 1,
                'approved_qty' => 1,
                'estimated_unit_price' => $line['unit_price'],
                'estimated_total' => $line['total_amount'],
                'currency_code' => $payload['amount_summary']['currency'],
                'item_status' => 'pending',
                'item_snapshot_json' => json_encode($line),
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
                'subtotal_amount' => $line['total_amount'],
                'tax_amount' => 0,
                'gst_rate' => 0,
                'gst_type' => 'not_applicable',
                'total_amount' => $line['total_amount'],
                'line_payload_json' => json_encode($line),
            ];
            $id = $this->insertFiltered($this->erpDb, 'erp_request_items', $row);
            $map[(int) $line['line_no']] = $id;
        }

        return $map;
    }

    private function createIntegrationRequest(int $erpRequestId, array $payload, int $actorUserId): int
    {
        $row = [
            'request_id' => $erpRequestId,
            'brand_id' => $payload['tenant']['brand_id'],
            'branch_id' => $payload['tenant']['branch_id'],
            'source_module' => 'hrms',
            'target_module' => 'finance',
            'request_key' => $payload['routing']['request_key'],
            'reference_type' => 'payroll_run',
            'reference_id' => $payload['payroll']['payroll_run_id'],
            'request_status' => 'pending',
            'payload_json' => json_encode($payload),
            'response_json' => null,
            'created_by_user_id' => $actorUserId,
            'created_at' => date('Y-m-d H:i:s'),
            'schema_version' => 'erp.universal.handoff.v1',
            'erp_request_no' => $payload['request_no'],
            'correlation_id' => $payload['identity']['correlation_id'],
            'trace_id' => $payload['identity']['trace_id'],
            'idempotency_key' => $payload['identity']['idempotency_key'],
            'request_type' => $payload['routing']['request_type'],
            'business_object' => $payload['routing']['business_object'],
            'source_reference_type' => 'payroll_run',
            'source_reference_id' => $payload['payroll']['payroll_run_id'],
            'source_reference_no' => $payload['payroll']['payroll_no'],
            'target_reference_type' => 'finance_payroll_request',
            'approval_status' => 'not_required',
            'fulfillment_status' => 'not_started',
            'payment_status' => 'pending',
            'document_status' => 'not_required',
            'attachment_status' => 'not_required',
            'last_event_key' => null,
        ];

        return $this->insertFiltered($this->erpDb, 'erp_module_integration_requests', $row);
    }

    private function createModuleLinks(int $erpRequestId, array $payload): void
    {
        $source = $payload['module_references']['source'];
        $row = [
            'request_id' => $erpRequestId,
            'brand_id' => $payload['tenant']['brand_id'],
            'module_key' => 'hrms',
            'reference_type' => $source['reference_type'],
            'reference_id' => $source['reference_id'],
            'reference_no' => $source['reference_no'],
            'link_type' => 'source',
            'link_status' => 'active',
            'snapshot_json' => json_encode($payload['payroll']),
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
            'correlation_id' => $payload['identity']['correlation_id'],
            'local_table' => 'hrms_payroll_runs',
            'sync_direction' => 'module_to_bridge',
            'is_primary' => 1,
            'linked_at' => date('Y-m-d H:i:s'),
            'updated_by_module' => 'hrms',
        ];

        $this->insertFiltered($this->erpDb, 'erp_request_module_links', $row);
    }

    private function createEvent(int $erpRequestId, array $payload, string $eventKey, string $eventTitle, int $actorUserId): void
    {
        $row = [
            'request_id' => $erpRequestId,
            'brand_id' => $payload['tenant']['brand_id'],
            'event_key' => $eventKey,
            'event_label' => $eventTitle,
            'event_title' => $eventTitle,
            'event_note' => 'Universal request created from HRMS payroll handoff.',
            'old_request_status' => null,
            'new_request_status' => null,
            'old_approval_status' => null,
            'new_approval_status' => null,
            'event_payload_json' => json_encode($payload),
            'created_by_module' => 'hrms',
            'created_by_user_id' => $actorUserId,
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s'),
        ];

        $this->insertFiltered($this->erpDb, 'erp_request_events', $row);
    }

    private function createFinanceNotification(int $erpRequestId, array $payload, int $actorUserId): void
    {
        if (!$this->erpDb->tableExists('erp_notifications')) {
            return;
        }

        $row = [
            'brand_id' => $payload['tenant']['brand_id'],
            'branch_id' => $payload['tenant']['branch_id'],
            'module_key' => 'finance',
            'target_user_id' => null,
            'target_role_id' => null,
            'title' => 'Payroll payment request received',
            'message' => (string) ($payload['payroll']['payroll_no'] . ' · Net payable ₹' . number_format((float) $payload['payroll']['net_payable'], 2)),
            'notification_type' => 'payroll_payment_request',
            'reference_type' => 'erp_request',
            'reference_id' => $erpRequestId,
            'action_url' => '/index.php/finance/payroll-finance?request_id=' . $erpRequestId,
            'payload_json' => json_encode([
                'request_no' => $payload['request_no'],
                'request_key' => $payload['routing']['request_key'],
            ]),
            'priority' => 'normal',
            'is_broadcast' => 1,
            'created_by_user_id' => $actorUserId,
            'created_at' => date('Y-m-d H:i:s'),
            'status' => 'active',
        ];

        $this->insertFiltered($this->erpDb, 'erp_notifications', $row);
    }

    private function snapshotBankToHrmsItem($brandId, int $itemId, array $bankPayment): void
    {
        if ($itemId <= 0 || !$this->hrmsDb->tableExists('hrms_payroll_run_items')) {
            return;
        }

        $row = [
            'payroll_bank_account_id' => $bankPayment['bank_account_id'],
            'payment_mode' => $bankPayment['payment_mode'],
            'beneficiary_name' => $bankPayment['beneficiary_name'],
            'bank_name' => $bankPayment['bank_name'],
            'bank_branch_name' => $bankPayment['branch_name'],
            'ifsc_code' => $bankPayment['ifsc_code'],
            'bank_account_type' => $bankPayment['account_type'],
            'account_number_masked' => $bankPayment['account_number_masked'],
            'account_number_last4' => $bankPayment['account_number_last4'],
            'bank_verification_status' => $bankPayment['bank_verification_status'],
            'bank_snapshot_json' => json_encode($bankPayment),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $row = $this->filterRow($this->hrmsDb, 'hrms_payroll_run_items', $row);
        if (empty($row)) {
            return;
        }

        $this->hrmsDb->table('hrms_payroll_run_items')
            ->where('brand_id', $brandId)
            ->where('id', $itemId)
            ->update($row);
    }

    private function findIntegrationRequestId(int $erpRequestId): ?int
    {
        if ($erpRequestId <= 0 || !$this->erpDb->tableExists('erp_module_integration_requests')) {
            return null;
        }

        $row = $this->erpDb->table('erp_module_integration_requests')
            ->select('id')
            ->where('request_id', $erpRequestId)
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();

        return !empty($row['id']) ? (int) $row['id'] : null;
    }

    private function insertFiltered(BaseConnection $db, string $table, array $row): int
    {
        $filtered = $this->filterRow($db, $table, $row);
        if (empty($filtered)) {
            throw new RuntimeException('No valid columns available for table: ' . $table);
        }

        $ok = $db->table($table)->insert($filtered);
        if (!$ok) {
            $error = $db->error();
            throw new RuntimeException('Failed to insert into ' . $table . ': ' . ($error['message'] ?? 'Unknown database error.'));
        }

        return (int) $db->insertID();
    }

    private function filterRow(BaseConnection $db, string $table, array $row): array
    {
        $columns = $this->getColumns($db, $table);
        if (empty($columns)) {
            return [];
        }

        $allowed = array_flip($columns);
        $filtered = [];
        foreach ($row as $key => $value) {
            if (isset($allowed[$key])) {
                $filtered[$key] = $value;
            }
        }

        return $filtered;
    }

    private function getColumns(BaseConnection $db, string $table): array
    {
        $key = spl_object_hash($db) . ':' . $table;
        if (isset($this->columns[$key])) {
            return $this->columns[$key];
        }

        if (!$db->tableExists($table)) {
            $this->columns[$key] = [];
            return [];
        }

        try {
            $this->columns[$key] = $db->getFieldNames($table);
        } catch (Throwable $e) {
            $this->columns[$key] = [];
        }

        return $this->columns[$key];
    }

    private function resolveHrmsTable(array $candidates): string
    {
        $cacheKey = implode('|', $candidates);
        if (isset($this->tableCache[$cacheKey])) {
            return $this->tableCache[$cacheKey];
        }

        foreach ($candidates as $table) {
            if ($this->hrmsDb->tableExists($table)) {
                $this->tableCache[$cacheKey] = $table;
                return $table;
            }
        }

        $this->tableCache[$cacheKey] = '';
        return '';
    }

    private function decodeJson(string $json): array
    {
        $json = trim($json);
        if ($json === '') {
            return [];
        }
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function money($value): float
    {
        return round((float) $value, 2);
    }
}
