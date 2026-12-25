<?php

namespace App\Models\finance;

use Config\Finance_Database;

/**
 * Vendor credit allocations (finance_vendor_credit_allocations).
 * Supports one-to-one, one-to-many, many-to-one, partial and reversal.
 * PHP 7.4 compatible. Finance DB only.
 */
class FinanceVendorCreditAllocationModel extends FinanceBaseModel
{
    public const STATUS_APPLIED = 'applied';
    public const STATUS_REVERSED = 'reversed';

    public function ensureSchema(): void
    {
        $db = $this->financeDb();
        if (Finance_Database::tableExists('finance_vendor_credit_allocations')) {
            return;
        }
        $db->query("CREATE TABLE IF NOT EXISTS finance_vendor_credit_allocations (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            company_id INT UNSIGNED NOT NULL DEFAULT 1,
            credit_id INT UNSIGNED NOT NULL,
            invoice_id INT UNSIGNED NOT NULL,
            invoice_number VARCHAR(120) NULL DEFAULT NULL,
            vendor_id INT UNSIGNED NULL DEFAULT NULL,
            currency_code VARCHAR(12) NOT NULL DEFAULT 'INR',
            allocated_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            status VARCHAR(30) NOT NULL DEFAULT 'applied',
            voucher_id INT UNSIGNED NULL DEFAULT NULL,
            voucher_no VARCHAR(100) NULL DEFAULT NULL,
            reversal_of_id INT UNSIGNED NULL DEFAULT NULL,
            reversal_voucher_id INT UNSIGNED NULL DEFAULT NULL,
            reversal_voucher_no VARCHAR(100) NULL DEFAULT NULL,
            reversal_reason VARCHAR(500) NULL DEFAULT NULL,
            reversed_at DATETIME NULL DEFAULT NULL,
            reversed_by INT UNSIGNED NULL DEFAULT NULL,
            idempotency_key VARCHAR(190) NOT NULL,
            created_by INT UNSIGNED NULL DEFAULT NULL,
            created_at DATETIME NULL DEFAULT NULL,
            updated_at DATETIME NULL DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_fvca_idem (idempotency_key),
            KEY idx_fvca_credit (credit_id, status),
            KEY idx_fvca_invoice (invoice_id, status),
            KEY idx_fvca_company (company_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    /**
     * Named findForCompany to avoid clashing with CodeIgniter\Model::find($id).
     */
    public function findForCompany(int $companyId, int $allocationId): array
    {
        $this->ensureSchema();
        $row = $this->financeDb()->table('finance_vendor_credit_allocations')
            ->where('company_id', $companyId)
            ->where('id', $allocationId)
            ->get(1)
            ->getRowArray();
        return is_array($row) ? $row : array();
    }

    public function findByIdempotencyKey(string $key): array
    {
        $this->ensureSchema();
        if (trim($key) === '') {
            return array();
        }
        $row = $this->financeDb()->table('finance_vendor_credit_allocations')
            ->where('idempotency_key', trim($key))
            ->get(1)
            ->getRowArray();
        return is_array($row) ? $row : array();
    }

    public function listForCredit(int $companyId, int $creditId): array
    {
        $this->ensureSchema();
        return $this->financeDb()->table('finance_vendor_credit_allocations')
            ->where('company_id', $companyId)
            ->where('credit_id', $creditId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function listForInvoice(int $companyId, int $invoiceId, string $status = ''): array
    {
        $this->ensureSchema();
        $builder = $this->financeDb()->table('finance_vendor_credit_allocations')
            ->where('company_id', $companyId)
            ->where('invoice_id', $invoiceId)
            ->orderBy('id', 'ASC');
        if (trim($status) !== '') {
            $builder->where('status', strtolower(trim($status)));
        }
        return $builder->get()->getResultArray();
    }

    /**
     * Idempotent insert — duplicate idempotency keys return the existing row.
     * Must be called inside the caller's transaction (after credit row lock).
     */
    public function insertAllocation(array $data): array
    {
        $this->ensureSchema();
        $key = trim((string) ($data['idempotency_key'] ?? ''));
        if ($key === '') {
            throw new \RuntimeException('Allocation idempotency key is required.');
        }

        $existing = $this->findByIdempotencyKey($key);
        if (!empty($existing['id'])) {
            return array('id' => (int) $existing['id'], 'created' => false, 'row' => $existing);
        }

        $now = $this->nowDateTime();
        $data['created_at'] = $now;
        $data['updated_at'] = $now;

        $db = $this->financeDb();
        try {
            $db->table('finance_vendor_credit_allocations')->insert($this->filterColumns($db, $data));
            $id = (int) $db->insertID();
        } catch (\Throwable $e) {
            $existing = $this->findByIdempotencyKey($key);
            if (!empty($existing['id'])) {
                return array('id' => (int) $existing['id'], 'created' => false, 'row' => $existing);
            }
            throw $e;
        }

        return array('id' => $id, 'created' => true, 'row' => $this->findForCompany((int) ($data['company_id'] ?? 1), $id));
    }

    public function updateAllocation(int $companyId, int $allocationId, array $data): bool
    {
        $this->ensureSchema();
        $db = $this->financeDb();
        $data['updated_at'] = $this->nowDateTime();
        return (bool) $db->table('finance_vendor_credit_allocations')
            ->where('company_id', $companyId)
            ->where('id', $allocationId)
            ->update($this->filterColumns($db, $data));
    }

    /**
     * Sum of applied (non-reversed) allocations for a credit, computed with a
     * locking read so concurrent allocators see consistent totals.
     */
    public function sumAppliedForCreditLocked(int $companyId, int $creditId): float
    {
        $row = $this->financeDb()->query(
            "SELECT COALESCE(SUM(allocated_amount), 0) AS total
             FROM finance_vendor_credit_allocations
             WHERE company_id = ? AND credit_id = ? AND status = 'applied' FOR UPDATE",
            array($companyId, $creditId)
        )->getRowArray();
        return round((float) ($row['total'] ?? 0), 2);
    }

    public function sumAppliedForInvoice(int $companyId, int $invoiceId): float
    {
        $this->ensureSchema();
        $row = $this->financeDb()->query(
            "SELECT COALESCE(SUM(allocated_amount), 0) AS total
             FROM finance_vendor_credit_allocations
             WHERE company_id = ? AND invoice_id = ? AND status = 'applied'",
            array($companyId, $invoiceId)
        )->getRowArray();
        return round((float) ($row['total'] ?? 0), 2);
    }

    public function lockForUpdate(int $companyId, int $allocationId): array
    {
        $row = $this->financeDb()->query(
            'SELECT * FROM finance_vendor_credit_allocations WHERE company_id = ? AND id = ? FOR UPDATE',
            array($companyId, $allocationId)
        )->getRowArray();
        return is_array($row) ? $row : array();
    }

    protected function filterColumns($db, array $data): array
    {
        $fields = $db->getFieldNames('finance_vendor_credit_allocations');
        $out = array();
        foreach ($data as $k => $v) {
            if (in_array($k, $fields, true)) {
                $out[$k] = $v;
            }
        }
        return $out;
    }
}
