<?php

namespace App\Services\finance;

use Config\Finance_Database;
use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/**
 * Enforces approved budget limits during GL posting.
 * PHP 7.4.33 compatible.
 */
class FinanceBudgetEnforcementService
{
    /** @var BaseConnection */
    protected $db;

    public function __construct(BaseConnection $db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
    }

    public function isEnforcementEnabled(int $companyId): bool
    {
        if (!$this->db->tableExists('finance_budget_controls')) {
            return false;
        }

        $row = $this->db->table('finance_budget_controls')
            ->where('company_id', (int) $companyId)
            ->where('deleted_at', null)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        if (!is_array($row)) {
            return true;
        }

        $enforce = strtolower((string) ($row['enforce_budget'] ?? ($row['control_mode'] ?? 'enabled')));
        return !in_array($enforce, array('0', 'disabled', 'off', 'no'), true);
    }

    public function assertVoucherWithinBudget(int $companyId, array $payload): void
    {
        if (!$this->isEnforcementEnabled($companyId)) {
            return;
        }

        $expenseAmount = $this->sumExpenseDebit($companyId, $payload);
        if ($expenseAmount <= 0) {
            return;
        }

        $available = $this->getCompanyAvailableBudget($companyId);
        if ($available <= 0) {
            return;
        }

        $department = trim((string) ($payload['department'] ?? ($payload['budget_department'] ?? '')));
        if ($department !== '') {
            $deptAvailable = $this->getDepartmentAvailableBudget($companyId, $department);
            if ($deptAvailable > 0 && $expenseAmount > $deptAvailable + 0.01) {
                throw new RuntimeException(
                    'Budget exceeded for department "' . $department . '". Available: ' .
                    number_format($deptAvailable, 2) . ', voucher expense: ' . number_format($expenseAmount, 2) . '.'
                );
            }
            return;
        }

        if ($expenseAmount > $available + 0.01) {
            throw new RuntimeException(
                'Company budget exceeded. Available: ' . number_format($available, 2) .
                ', voucher expense: ' . number_format($expenseAmount, 2) . '.'
            );
        }
    }

    public function recordActualSpend(int $companyId, array $payload, float $amount): void
    {
        if ($amount <= 0 || !$this->db->tableExists('finance_budget_departments')) {
            return;
        }

        $department = trim((string) ($payload['department'] ?? ($payload['budget_department'] ?? '')));
        if ($department === '') {
            return;
        }

        $row = $this->db->table('finance_budget_departments')
            ->where('company_id', (int) $companyId)
            ->where('department', $department)
            ->where('deleted_at', null)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        if (!is_array($row)) {
            return;
        }

        $actual = round((float) ($row['actual_spend'] ?? 0) + $amount, 2);
        $allocated = round((float) ($row['allocated_budget'] ?? 0), 2);
        $committed = round((float) ($row['committed_spend'] ?? 0), 2);
        $remaining = round($allocated - $actual - $committed, 2);

        $this->db->table('finance_budget_departments')
            ->where('id', (int) $row['id'])
            ->update(array(
                'actual_spend' => $actual,
                'remaining_budget' => $remaining,
                'status' => $remaining < 0 ? 'Overrun' : (string) ($row['status'] ?? 'Active'),
                'updated_at' => date('Y-m-d H:i:s'),
            ));
    }

    public function getExpenseDebitAmount(int $companyId, array $payload): float
    {
        return $this->sumExpenseDebit($companyId, $payload);
    }

    protected function sumExpenseDebit(int $companyId, array $payload): float
    {
        $lines = isset($payload['lines']) && is_array($payload['lines']) ? $payload['lines'] : array();
        if (empty($lines) || !$this->db->tableExists('finance_accounts')) {
            return round((float) ($payload['total_debit'] ?? 0), 2);
        }

        $total = 0.0;
        foreach ($lines as $line) {
            $accountId = (int) ($line['account_id'] ?? 0);
            $debit = round((float) ($line['debit'] ?? 0), 2);
            if ($accountId <= 0 || $debit <= 0) {
                continue;
            }

            $account = $this->db->table('finance_accounts')
                ->select('account_type')
                ->where('company_id', (int) $companyId)
                ->where('id', $accountId)
                ->get()
                ->getRowArray();

            if (is_array($account) && strtolower((string) ($account['account_type'] ?? '')) === 'expense') {
                $total += $debit;
            }
        }

        return round($total, 2);
    }

    protected function getCompanyAvailableBudget(int $companyId): float
    {
        if (!$this->db->tableExists('finance_budget_allotments')) {
            return 0.0;
        }

        $row = $this->db->table('finance_budget_allotments')
            ->select('COALESCE(SUM(available_budget), 0) AS total', false)
            ->where('company_id', (int) $companyId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        return round((float) ($row['total'] ?? 0), 2);
    }

    protected function getDepartmentAvailableBudget(int $companyId, string $department): float
    {
        if (!$this->db->tableExists('finance_budget_departments')) {
            return 0.0;
        }

        $row = $this->db->table('finance_budget_departments')
            ->select('COALESCE(SUM(remaining_budget), 0) AS total', false)
            ->where('company_id', (int) $companyId)
            ->where('department', $department)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        return round((float) ($row['total'] ?? 0), 2);
    }
}
