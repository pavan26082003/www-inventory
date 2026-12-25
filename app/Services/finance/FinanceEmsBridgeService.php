<?php

namespace App\Services\finance;

use App\Models\finance\FinancePayrollFinanceModel;
use Config\Finance_Database;
use RuntimeException;

/**
 * Bridges EMS / HRMS payroll handoff into Finance posting requests.
 * PHP 7.4.33 compatible.
 */
class FinanceEmsBridgeService
{
    /** @var HrmsPayrollApiService */
    protected $hrmsService;

    /** @var FinanceSubLedgerPostingService */
    protected $subLedger;

    public function __construct()
    {
        $this->hrmsService = new HrmsPayrollApiService();
        $this->subLedger = new FinanceSubLedgerPostingService(Finance_Database::ci());
    }

    public function handoffPayrollRun(int $financeCompanyId, string $companyCode, array $payload): array
    {
        $financeCompanyId = (int) $financeCompanyId;
        if ($financeCompanyId <= 0) {
            throw new RuntimeException('Finance company_id is required.');
        }

        $result = $this->hrmsService->receivePaymentRequest($financeCompanyId, $companyCode, $this->normalizeHandoffPayload($payload));

        $this->syncFinancePayrollDisbursement($financeCompanyId, $payload, $result);

        return array(
            'finance_company_id' => $financeCompanyId,
            'company_code' => $companyCode,
            'hrms_result' => $result,
            'message' => !empty($result['duplicate'])
                ? 'Payroll run already handed off to Finance.'
                : 'Payroll run handed off to Finance posting queue.',
        );
    }

    public function getHandoffStatus(int $financeCompanyId, array $query): array
    {
        return $this->hrmsService->getPaymentStatus((int) $financeCompanyId, $query);
    }

    public function pushDisbursementToGl(int $financeCompanyId, int $userId, int $disbursementId): array
    {
        $db = Finance_Database::ci();
        if (!$db->tableExists('finance_payroll_disbursements')) {
            throw new RuntimeException('Payroll disbursement table not found.');
        }

        $row = $db->table('finance_payroll_disbursements')
            ->where('company_id', (int) $financeCompanyId)
            ->where('id', (int) $disbursementId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if (!is_array($row)) {
            throw new RuntimeException('Payroll disbursement record not found.');
        }

        return $this->subLedger->afterModuleSave(
            (int) $financeCompanyId,
            (int) $userId,
            'payroll-finance',
            'disbursement',
            'finance_payroll_disbursements',
            (int) $disbursementId,
            $row
        );
    }

    protected function normalizeHandoffPayload(array $payload): array
    {
        if (!isset($payload['source_module'])) {
            $payload['source_module'] = 'ems';
        }
        if (!isset($payload['request_no']) && isset($payload['payroll_run_no'])) {
            $payload['request_no'] = 'EMS-' . (string) $payload['payroll_run_no'];
        }
        if (!isset($payload['payroll_summary']) && isset($payload['summary'])) {
            $payload['payroll_summary'] = $payload['summary'];
        }
        if (!isset($payload['payroll_run']) && isset($payload['run'])) {
            $payload['payroll_run'] = $payload['run'];
        }
        if (!isset($payload['accounting_instruction'])) {
            $payload['accounting_instruction'] = array(
                'posting_required' => true,
                'posting_type' => 'payroll_accrual_and_payment',
            );
        }

        return $payload;
    }

    protected function syncFinancePayrollDisbursement(int $financeCompanyId, array $payload, array $hrmsResult): void
    {
        try {
            $model = new FinancePayrollFinanceModel();
            $summary = isset($payload['payroll_summary']) && is_array($payload['payroll_summary'])
                ? $payload['payroll_summary']
                : (isset($payload['summary']) && is_array($payload['summary']) ? $payload['summary'] : array());
            $run = isset($payload['payroll_run']) && is_array($payload['payroll_run'])
                ? $payload['payroll_run']
                : (isset($payload['run']) && is_array($payload['run']) ? $payload['run'] : array());

            $amount = (float) ($summary['net_payable_total'] ?? ($summary['net_amount'] ?? 0));
            if ($amount <= 0) {
                return;
            }

            $model->saveRecord($financeCompanyId, 0, 'disbursement', array(
                'payment_no' => 'EMS-' . (string) ($run['payroll_run_no'] ?? ($payload['request_no'] ?? date('YmdHis'))),
                'payment_date' => (string) ($run['cycle_end_date'] ?? date('Y-m-d')),
                'payroll_month' => (string) ($run['payroll_month'] ?? date('Y-m')),
                'branch_name' => (string) ($run['branch_name'] ?? 'Head Office'),
                'bank_account' => (string) ($payload['bank_account'] ?? 'Payroll Account'),
                'employee_count' => (int) ($summary['employee_count'] ?? 0),
                'amount' => $amount,
                'payment_mode' => 'Bank Transfer',
                'reference_no' => (string) ($hrmsResult['finance_request_id'] ?? ($payload['request_no'] ?? '')),
                'status' => 'Approved',
            ));
        } catch (\Throwable $e) {
            log_message('error', 'EMS payroll disbursement sync failed: ' . $e->getMessage());
        }
    }
}
