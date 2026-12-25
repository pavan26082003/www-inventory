<?php

namespace App\Models\finance;

use Config\Finance_Database;

/**
 * Vendor credit register (finance_vendor_credits).
 * balance = total_amount - allocated_amount. Reversals reduce allocated_amount.
 * PHP 7.4 compatible. Finance DB only.
 */
class FinanceVendorCreditModel extends FinanceBaseModel
{
    public const STATUS_PENDING_APPROVAL = 'pending_approval';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_EXHAUSTED = 'exhausted';
    public const STATUS_CANCELLED = 'cancelled';

    public function ensureSchema(): void
    {
        $db = $this->financeDb();
        if (Finance_Database::tableExists('finance_vendor_credits')) {
            return;
        }
        $db->query("CREATE TABLE IF NOT EXISTS finance_vendor_credits (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            company_id INT UNSIGNED NOT NULL DEFAULT 1,
            credit_no VARCHAR(60) NULL DEFAULT NULL,
            vendor_id INT UNSIGNED NULL DEFAULT NULL,
            vendor_name VARCHAR(255) NULL DEFAULT NULL,
            branch_id INT UNSIGNED NULL DEFAULT NULL,
            currency_code VARCHAR(12) NOT NULL DEFAULT 'INR',
            source_type VARCHAR(60) NOT NULL DEFAULT 'vendor_refund_conversion',
            source_refund_id INT UNSIGNED NULL DEFAULT NULL,
            settlement_id INT UNSIGNED NULL DEFAULT NULL,
            erp_request_id INT UNSIGNED NULL DEFAULT NULL,
            base_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            tax_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            total_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            allocated_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            status VARCHAR(40) NOT NULL DEFAULT 'pending_approval',
            voucher_id INT UNSIGNED NULL DEFAULT NULL,
            voucher_no VARCHAR(100) NULL DEFAULT NULL,
            ledger_resolution_json LONGTEXT NULL,
            remarks VARCHAR(500) NULL DEFAULT NULL,
            idempotency_key VARCHAR(190) NOT NULL,
            created_by INT UNSIGNED NULL DEFAULT NULL,
            approved_by INT UNSIGNED NULL DEFAULT NULL,
            approved_at DATETIME NULL DEFAULT NULL,
            created_at DATETIME NULL DEFAULT NULL,
            updated_at DATETIME NULL DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_fvc_idem (idempotency_key),
            KEY idx_fvc_company_status (company_id, status),
            KEY idx_fvc_vendor (company_id, vendor_id, status),
            KEY idx_fvc_refund (source_refund_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    /**
     * Named findForCompany to avoid clashing with CodeIgniter\Model::find($id).
     */
    public function findForCompany(int $companyId, int $creditId): array
    {
        $this->ensureSchema();
        $row = $this->financeDb()->table('finance_vendor_credits')
            ->where('company_id', $companyId)
            ->where('id', $creditId)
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
        $row = $this->financeDb()->table('finance_vendor_credits')
            ->where('idempotency_key', trim($key))
            ->get(1)
            ->getRowArray();
        return is_array($row) ? $row : array();
    }

    public function findByRefundId(int $companyId, int $refundId): array
    {
        $this->ensureSchema();
        if ($refundId <= 0) {
            return array();
        }
        $row = $this->financeDb()->table('finance_vendor_credits')
            ->where('company_id', $companyId)
            ->where('source_refund_id', $refundId)
            ->whereNotIn('status', array(self::STATUS_CANCELLED))
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();
        return is_array($row) ? $row : array();
    }

    /**
     * Idempotent create — duplicate idempotency keys return the existing credit.
     */
    public function createIfAbsent(array $data): array
    {
        $this->ensureSchema();
        $key = trim((string) ($data['idempotency_key'] ?? ''));
        if ($key === '') {
            throw new \RuntimeException('Vendor credit idempotency key is required.');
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
            $db->table('finance_vendor_credits')->insert($this->filterColumns($db, $data));
            $id = (int) $db->insertID();
        } catch (\Throwable $e) {
            $existing = $this->findByIdempotencyKey($key);
            if (!empty($existing['id'])) {
                return array('id' => (int) $existing['id'], 'created' => false, 'row' => $existing);
            }
            throw $e;
        }

        if ($id > 0 && empty($data['credit_no'])) {
            $creditNo = 'VCR-' . date('Y') . '-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
            $db->table('finance_vendor_credits')->where('id', $id)->update(array('credit_no' => $creditNo));
        }

        return array('id' => $id, 'created' => true, 'row' => $this->findForCompany((int) ($data['company_id'] ?? 1), $id));
    }

    public function updateCredit(int $companyId, int $creditId, array $data): bool
    {
        $this->ensureSchema();
        $db = $this->financeDb();
        $data['updated_at'] = $this->nowDateTime();
        return (bool) $db->table('finance_vendor_credits')
            ->where('company_id', $companyId)
            ->where('id', $creditId)
            ->update($this->filterColumns($db, $data));
    }

    public function listCredits(int $companyId, array $filters = array(), int $limit = 200): array
    {
        $this->ensureSchema();
        $builder = $this->financeDb()->table('finance_vendor_credits')
            ->where('company_id', $companyId)
            ->orderBy('id', 'DESC')
            ->limit(max(1, min(500, $limit)));

        if (!empty($filters['status'])) {
            $builder->where('status', strtolower(trim((string) $filters['status'])));
        }
        if (!empty($filters['vendor_id'])) {
            $builder->where('vendor_id', (int) $filters['vendor_id']);
        }

        $rows = $builder->get()->getResultArray();
        foreach ($rows as &$row) {
            $row['balance_amount'] = round((float) ($row['total_amount'] ?? 0) - (float) ($row['allocated_amount'] ?? 0), 2);
        }
        unset($row);
        return $rows;
    }

    /**
     * Approved credits with remaining balance for a vendor (AP net-payment panel).
     */
    public function listAvailableCreditsForVendor(int $companyId, int $vendorId, string $currency = ''): array
    {
        $this->ensureSchema();
        $builder = $this->financeDb()->table('finance_vendor_credits')
            ->where('company_id', $companyId)
            ->where('vendor_id', $vendorId)
            ->where('status', self::STATUS_APPROVED)
            ->orderBy('id', 'ASC');
        if (trim($currency) !== '') {
            $builder->where('currency_code', strtoupper(trim($currency)));
        }

        $rows = $builder->get()->getResultArray();
        $available = array();
        foreach ($rows as $row) {
            $balance = round((float) ($row['total_amount'] ?? 0) - (float) ($row['allocated_amount'] ?? 0), 2);
            if ($balance > 0.009) {
                $row['balance_amount'] = $balance;
                $available[] = $row;
            }
        }
        return $available;
    }

    /**
     * Locks the credit row inside an open transaction (SELECT ... FOR UPDATE)
     * so concurrent allocations cannot over-allocate.
     */
    public function lockForUpdate(int $companyId, int $creditId): array
    {
        $row = $this->financeDb()->query(
            'SELECT * FROM finance_vendor_credits WHERE company_id = ? AND id = ? FOR UPDATE',
            array($companyId, $creditId)
        )->getRowArray();
        return is_array($row) ? $row : array();
    }

    protected function filterColumns($db, array $data): array
    {
        $fields = $db->getFieldNames('finance_vendor_credits');
        $out = array();
        foreach ($data as $k => $v) {
            if (in_array($k, $fields, true)) {
                $out[$k] = $v;
            }
        }
        return $out;
    }
}
