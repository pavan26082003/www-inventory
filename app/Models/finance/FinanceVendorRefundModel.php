<?php

namespace App\Models\finance;

use Config\Finance_Database;

/**
 * Vendor refund entitlement register (finance_vendor_refunds).
 *
 * One row per Finance-owned vendor return settlement entitlement.
 * The row is never deleted; conversion to vendor credit links via
 * vendor_credit_id so the lifecycle stays auditable:
 *   refund entitlement -> vendor credit -> allocation -> invoice -> payment.
 *
 * PHP 7.4 compatible. Finance DB only (no cross-module database access).
 */
class FinanceVendorRefundModel extends FinanceBaseModel
{
    public const STATUS_PENDING_VALIDATION = 'pending_validation';
    public const STATUS_VALIDATED = 'validated';
    public const STATUS_CLARIFICATION_REQUIRED = 'clarification_required';
    public const STATUS_RETRY_PENDING = 'retry_pending';
    public const STATUS_INTEGRATION_FAILED = 'integration_failed';
    public const STATUS_AWAITING_BANK_RECEIPT = 'awaiting_bank_receipt';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_CONVERTED_TO_CREDIT = 'converted_to_credit';
    public const STATUS_PARTIALLY_SETTLED = 'partially_settled';
    public const STATUS_NO_CASH_DUE = 'no_cash_due';
    public const STATUS_SETTLED = 'settled';
    public const STATUS_CANCELLED = 'cancelled';

    public function ensureSchema(): void
    {
        $db = $this->financeDb();
        if (Finance_Database::tableExists('finance_vendor_refunds')) {
            return;
        }
        // Mirror of app/Database/Migrations/20260718_finance_vendor_settlement_workflow.sql
        $db->query("CREATE TABLE IF NOT EXISTS finance_vendor_refunds (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            company_id INT UNSIGNED NOT NULL DEFAULT 1,
            refund_no VARCHAR(60) NULL DEFAULT NULL,
            settlement_id INT UNSIGNED NULL DEFAULT NULL,
            erp_request_id INT UNSIGNED NULL DEFAULT NULL,
            mir_id INT UNSIGNED NULL DEFAULT NULL,
            source_reference_type VARCHAR(80) NOT NULL DEFAULT 'procurement_vendor_return',
            source_reference_id INT UNSIGNED NULL DEFAULT NULL,
            source_return_no VARCHAR(120) NULL DEFAULT NULL,
            vendor_id INT UNSIGNED NULL DEFAULT NULL,
            vendor_name VARCHAR(255) NULL DEFAULT NULL,
            currency_code VARCHAR(12) NOT NULL DEFAULT 'INR',
            upstream_expected_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            calculated_base_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            calculated_tax_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            calculated_total_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            variance_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            calculation_json LONGTEXT NULL,
            refund_mode VARCHAR(40) NOT NULL DEFAULT 'pending_decision',
            cash_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            credit_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
            status VARCHAR(40) NOT NULL DEFAULT 'pending_validation',
            vendor_credit_id INT UNSIGNED NULL DEFAULT NULL,
            recognition_voucher_id INT UNSIGNED NULL DEFAULT NULL,
            recognition_voucher_no VARCHAR(100) NULL DEFAULT NULL,
            receipt_voucher_id INT UNSIGNED NULL DEFAULT NULL,
            receipt_voucher_no VARCHAR(100) NULL DEFAULT NULL,
            bank_book_entry_id INT UNSIGNED NULL DEFAULT NULL,
            bank_txn_ref VARCHAR(160) NULL DEFAULT NULL,
            receiving_bank_ledger_id INT UNSIGNED NULL DEFAULT NULL,
            receiving_bank_account VARCHAR(160) NULL DEFAULT NULL,
            reconciliation_status VARCHAR(30) NOT NULL DEFAULT 'unreconciled',
            reconciled_at DATETIME NULL DEFAULT NULL,
            reconciled_by INT UNSIGNED NULL DEFAULT NULL,
            ledger_resolution_json LONGTEXT NULL,
            request_payload_json LONGTEXT NULL,
            failure_reason VARCHAR(500) NULL DEFAULT NULL,
            idempotency_key VARCHAR(190) NOT NULL,
            created_by INT UNSIGNED NULL DEFAULT NULL,
            validated_by INT UNSIGNED NULL DEFAULT NULL,
            validated_at DATETIME NULL DEFAULT NULL,
            settled_by INT UNSIGNED NULL DEFAULT NULL,
            settled_at DATETIME NULL DEFAULT NULL,
            created_at DATETIME NULL DEFAULT NULL,
            updated_at DATETIME NULL DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_fvr_idem (idempotency_key),
            KEY idx_fvr_company_status (company_id, status),
            KEY idx_fvr_settlement (settlement_id),
            KEY idx_fvr_vendor (company_id, vendor_id),
            KEY idx_fvr_erp_request (erp_request_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    /**
     * Named findForCompany to avoid clashing with CodeIgniter\Model::find($id).
     */
    public function findForCompany(int $companyId, int $refundId): array
    {
        $this->ensureSchema();
        $row = $this->financeDb()->table('finance_vendor_refunds')
            ->where('company_id', $companyId)
            ->where('id', $refundId)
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
        $row = $this->financeDb()->table('finance_vendor_refunds')
            ->where('idempotency_key', trim($key))
            ->get(1)
            ->getRowArray();
        return is_array($row) ? $row : array();
    }

    public function findBySettlementId(int $companyId, int $settlementId): array
    {
        $this->ensureSchema();
        if ($settlementId <= 0) {
            return array();
        }
        $row = $this->financeDb()->table('finance_vendor_refunds')
            ->where('company_id', $companyId)
            ->where('settlement_id', $settlementId)
            ->orderBy('id', 'DESC')
            ->get(1)
            ->getRowArray();
        return is_array($row) ? $row : array();
    }

    /**
     * Idempotent create: returns the existing row id when the idempotency key
     * already exists instead of inserting a duplicate entitlement.
     */
    public function createIfAbsent(array $data): array
    {
        $this->ensureSchema();
        $key = trim((string) ($data['idempotency_key'] ?? ''));
        if ($key === '') {
            throw new \RuntimeException('Refund idempotency key is required.');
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
            $db->table('finance_vendor_refunds')->insert($this->filterColumns($db, $data));
            $id = (int) $db->insertID();
        } catch (\Throwable $e) {
            // Unique-key race: another request inserted the same key concurrently.
            $existing = $this->findByIdempotencyKey($key);
            if (!empty($existing['id'])) {
                return array('id' => (int) $existing['id'], 'created' => false, 'row' => $existing);
            }
            throw $e;
        }

        if ($id > 0 && empty($data['refund_no'])) {
            $refundNo = 'VRF-' . date('Y') . '-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
            $db->table('finance_vendor_refunds')->where('id', $id)->update(array('refund_no' => $refundNo));
        }

        return array('id' => $id, 'created' => true, 'row' => $this->rowById($id));
    }

    public function updateRefund(int $companyId, int $refundId, array $data): bool
    {
        $this->ensureSchema();
        $db = $this->financeDb();
        $data['updated_at'] = $this->nowDateTime();
        return (bool) $db->table('finance_vendor_refunds')
            ->where('company_id', $companyId)
            ->where('id', $refundId)
            ->update($this->filterColumns($db, $data));
    }

    public function listRefunds(int $companyId, array $filters = array(), int $limit = 200): array
    {
        $this->ensureSchema();
        $builder = $this->financeDb()->table('finance_vendor_refunds')
            ->where('company_id', $companyId)
            ->orderBy('id', 'DESC')
            ->limit(max(1, min(500, $limit)));

        if (!empty($filters['status'])) {
            $builder->where('status', strtolower(trim((string) $filters['status'])));
        }
        if (!empty($filters['vendor_id'])) {
            $builder->where('vendor_id', (int) $filters['vendor_id']);
        }
        if (!empty($filters['settlement_id'])) {
            $builder->where('settlement_id', (int) $filters['settlement_id']);
        }

        return $builder->get()->getResultArray();
    }

    /**
     * Locks the refund row inside an open transaction (SELECT ... FOR UPDATE).
     */
    public function lockForUpdate(int $companyId, int $refundId): array
    {
        $row = $this->financeDb()->query(
            'SELECT * FROM finance_vendor_refunds WHERE company_id = ? AND id = ? FOR UPDATE',
            array($companyId, $refundId)
        )->getRowArray();
        return is_array($row) ? $row : array();
    }

    protected function rowById(int $id): array
    {
        $row = $this->financeDb()->table('finance_vendor_refunds')->where('id', $id)->get(1)->getRowArray();
        return is_array($row) ? $row : array();
    }

    protected function filterColumns($db, array $data): array
    {
        $fields = $db->getFieldNames('finance_vendor_refunds');
        $out = array();
        foreach ($data as $k => $v) {
            if (in_array($k, $fields, true)) {
                $out[$k] = $v;
            }
        }
        return $out;
    }
}
