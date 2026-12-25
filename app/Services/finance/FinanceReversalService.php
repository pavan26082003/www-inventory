<?php

namespace App\Services\finance;

use CodeIgniter\Database\BaseConnection;
use Config\Finance_Database;
use RuntimeException;

/**
 * Enterprise reversal workflow: contra voucher + offsetting GL (immutable original entries).
 * PHP 7.4.33 compatible.
 */
class FinanceReversalService
{
    /** @var BaseConnection */
    protected $db;

    /** @var FinanceAuditService */
    protected $audit;

    /** @var FinancePeriodLockService */
    protected $periodLock;

    public function __construct(
        BaseConnection $db = null,
        FinanceAuditService $audit = null,
        FinancePeriodLockService $periodLock = null
    ) {
        $this->db = $db ?: Finance_Database::ci();
        $this->audit = $audit ?: new FinanceAuditService($this->db);
        $this->periodLock = $periodLock ?: new FinancePeriodLockService($this->db);
        $this->ensureColumns();
    }

    /**
     * Reverse a posted voucher by creating a contra journal and offsetting GL rows.
     *
     * @return array{original_id:int,reversal_id:int,reversal_no:string}
     */
    public function reversePostedVoucher(int $companyId, int $voucherId, int $userId, ?string $reason = null): array
    {
        $this->ensureColumns();

        $voucher = $this->loadVoucherWithLines($companyId, $voucherId);
        if (!$voucher) {
            throw new RuntimeException('Voucher not found.');
        }

        $status = strtolower((string) ($voucher['status'] ?? ''));
        if ($status === 'reversed') {
            throw new RuntimeException('Voucher is already reversed.');
        }
        if ($status !== 'posted') {
            throw new RuntimeException('Only posted vouchers can be reversed.');
        }

        $reversalDate = date('Y-m-d');
        $this->periodLock->assertDatePostable($companyId, $reversalDate, 'reverse');

        $now = date('Y-m-d H:i:s');
        $reason = trim((string) $reason);
        $reversalNo = $this->generateReversalNumber($companyId, (string) ($voucher['voucher_no'] ?? ''));

        $this->db->transBegin();

        try {
            $reversalId = $this->insertReversalVoucher($companyId, $voucher, $voucherId, $reversalNo, $reversalDate, $userId, $reason, $now);
            $this->insertReversalLines($reversalId, $voucher['lines'], $now);
            $this->markOriginalGlAsReversed($companyId, $voucherId);
            $this->insertOffsettingGlEntries($companyId, $voucher, $voucherId, $reversalId, $reversalNo, $reversalDate, $userId, $now);

            $this->db->table('finance_vouchers')
                ->where('id', $voucherId)
                ->where('company_id', $companyId)
                ->update(array(
                    'status' => 'reversed',
                    'reversed_at' => $now,
                    'reversed_by' => $userId > 0 ? $userId : null,
                    'reversed_by_voucher_id' => $reversalId,
                    'narration' => trim((string) ($voucher['narration'] ?? '') . ($reason !== '' ? ' | Reversed: ' . $reason : ' | Reversed')),
                    'updated_by' => $userId > 0 ? $userId : null,
                    'updated_at' => $now,
                ));

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        $this->audit->log($companyId, 'voucher', $voucherId, 'reversed', $voucher, array(
            'reversal_voucher_id' => $reversalId,
            'reversal_voucher_no' => $reversalNo,
            'reason' => $reason,
        ), $userId);

        $this->audit->log($companyId, 'voucher', $reversalId, 'reversal_created', array(), array(
            'reverses_voucher_id' => $voucherId,
            'reversal_voucher_no' => $reversalNo,
        ), $userId);

        return array(
            'original_id' => $voucherId,
            'reversal_id' => $reversalId,
            'reversal_no' => $reversalNo,
        );
    }

    public function swapLinesForReversal(array $lines): array
    {
        return FinanceAccountingRules::swapLinesForReversal($lines);
    }

    protected function loadVoucherWithLines(int $companyId, int $id): ?array
    {
        $voucher = $this->db->table('finance_vouchers')
            ->where('company_id', $companyId)
            ->where('id', $id)
            ->get()
            ->getRowArray();

        if (!$voucher) {
            return null;
        }

        $voucher['lines'] = $this->db->table('finance_voucher_lines')
            ->where('voucher_id', $id)
            ->orderBy('line_no', 'ASC')
            ->get()
            ->getResultArray();

        return $voucher;
    }

    protected function insertReversalVoucher(
        int $companyId,
        array $original,
        int $originalId,
        string $reversalNo,
        string $reversalDate,
        int $userId,
        string $reason,
        string $now
    ): int {
        $totalDebit = round((float) ($original['total_credit'] ?? 0), 2);
        $totalCredit = round((float) ($original['total_debit'] ?? 0), 2);

        $data = array(
            'company_id' => $companyId,
            'branch_id' => $original['branch_id'] ?? null,
            'voucher_no' => $reversalNo,
            'voucher_type' => 'journal',
            'voucher_date' => $reversalDate,
            'party_name' => $original['party_name'] ?? null,
            'reference_no' => 'REV-' . ($original['voucher_no'] ?? $originalId),
            'payment_mode' => 'Reversal',
            'amount' => $totalDebit,
            'narration' => 'Reversal of ' . ($original['voucher_no'] ?? ('Voucher #' . $originalId))
                . ($reason !== '' ? '. Reason: ' . $reason : ''),
            'source_module' => 'vouchers',
            'source_type' => 'reversal',
            'source_id' => $originalId,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'status' => 'posted',
            'reverses_voucher_id' => $originalId,
            'created_by' => $userId > 0 ? $userId : null,
            'posted_by' => $userId > 0 ? $userId : null,
            'posted_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        );

        $this->filterAndInsert('finance_vouchers', $data);

        return (int) $this->db->insertID();
    }

    protected function insertReversalLines(int $reversalId, array $lines, string $now): void
    {
        $swapped = $this->swapLinesForReversal($lines);
        $lineNo = 1;
        foreach ($swapped as $line) {
            $this->filterAndInsert('finance_voucher_lines', array(
                'voucher_id' => $reversalId,
                'line_no' => $lineNo++,
                'account_id' => $line['account_id'] ?? null,
                'account_code' => $line['account_code'] ?? null,
                'account_name' => $line['account_name'] ?? '',
                'description' => $line['description'] ?? 'Reversal entry',
                'debit' => $line['debit'],
                'credit' => $line['credit'],
                'created_at' => $now,
            ));
        }
    }

    protected function markOriginalGlAsReversed(int $companyId, int $voucherId): void
    {
        if (!$this->db->tableExists('finance_gl_ledger_entries')) {
            return;
        }

        $fields = $this->db->getFieldNames('finance_gl_ledger_entries');
        $update = array('updated_at' => date('Y-m-d H:i:s'));
        if (in_array('status', $fields, true)) {
            $update['status'] = 'reversed';
        }

        $this->db->table('finance_gl_ledger_entries')
            ->where('company_id', $companyId)
            ->where('voucher_id', $voucherId)
            ->update($update);
    }

    protected function insertOffsettingGlEntries(
        int $companyId,
        array $original,
        int $originalId,
        int $reversalId,
        string $reversalNo,
        string $reversalDate,
        int $userId,
        string $now
    ): void {
        if (!$this->db->tableExists('finance_gl_ledger_entries')) {
            return;
        }

        $swapped = $this->swapLinesForReversal($original['lines']);
        foreach ($swapped as $line) {
            $debit = round((float) ($line['debit'] ?? 0), 2);
            $credit = round((float) ($line['credit'] ?? 0), 2);
            if ($debit <= 0 && $credit <= 0) {
                continue;
            }

            $this->filterAndInsert('finance_gl_ledger_entries', array(
                'company_id' => $companyId,
                'branch_id' => $original['branch_id'] ?? null,
                'ledger_date' => $reversalDate,
                'fiscal_year' => $this->periodLock->fiscalYearForDate($reversalDate),
                'voucher_no' => $reversalNo,
                'voucher_id' => $reversalId,
                'account_id' => $line['account_id'] ?? null,
                'account_code' => $line['account_code'] ?? null,
                'account_name' => $line['account_name'] ?? '',
                'particulars' => $line['description'] ?? 'Reversal entry',
                'debit' => $debit,
                'credit' => $credit,
                'balance' => round($debit - $credit, 2),
                'status' => 'posted',
                'source_module' => 'vouchers',
                'source_type' => 'reversal',
                'source_id' => $originalId,
                'created_by' => $userId > 0 ? $userId : null,
                'updated_by' => $userId > 0 ? $userId : null,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            ));
        }
    }

    protected function generateReversalNumber(int $companyId, string $originalNo): string
    {
        $base = 'REV-' . preg_replace('/[^A-Za-z0-9\-]/', '', $originalNo);
        $count = (int) $this->db->table('finance_vouchers')
            ->where('company_id', $companyId)
            ->like('voucher_no', $base, 'after')
            ->countAllResults();

        return $base . ($count > 0 ? '-' . ($count + 1) : '');
    }

    protected function filterAndInsert(string $table, array $data): void
    {
        if (!$this->db->tableExists($table)) {
            throw new RuntimeException('Table missing: ' . $table);
        }

        $fields = $this->db->getFieldNames($table);
        $filtered = array();
        foreach ($data as $key => $value) {
            if (in_array($key, $fields, true)) {
                $filtered[$key] = $value;
            }
        }

        $this->db->table($table)->insert($filtered);
    }

    protected function ensureColumns(): void
    {
        if (!$this->db->tableExists('finance_vouchers')) {
            return;
        }

        $fields = $this->db->getFieldNames('finance_vouchers');
        $alters = array(
            'reverses_voucher_id' => 'INT UNSIGNED NULL',
            'reversed_by_voucher_id' => 'INT UNSIGNED NULL',
            'reversed_at' => 'DATETIME NULL',
            'reversed_by' => 'INT UNSIGNED NULL',
            'approved_at' => 'DATETIME NULL',
            'approved_by' => 'INT UNSIGNED NULL',
        );

        foreach ($alters as $column => $definition) {
            if (!in_array($column, $fields, true)) {
                $this->db->query('ALTER TABLE finance_vouchers ADD COLUMN ' . $column . ' ' . $definition);
            }
        }
    }
}
