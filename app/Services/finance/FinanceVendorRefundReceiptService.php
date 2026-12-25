<?php

namespace App\Services\finance;

use App\Models\finance\FinanceVendorRefundModel;
use App\Models\finance\FinanceBankingCashModel;
use Config\ErpIntegration;

/**
 * Links PRN refund settlements to Finance-owned bank receipts and vendor credits.
 *
 * Production path (API/MIR only):
 *   - Context is built from finance_vendor_return_settlements + finance_vendor_refunds
 *     + finance_ap_purchase_invoices (never procurement_db / inventory_db).
 *   - Cash refunds delegate to FinanceVendorSettlementService::matchBankReceiptAndPost().
 *   - Credit-note path converts the entitlement to a vendor credit via
 *     FinanceVendorSettlementService::convertToVendorCredit() (allocation is a
 *     separate explicit step so invoice gross stays intact).
 *
 * Legacy procurement_db helpers remain in this class but are unreachable when
 * ErpIntegration::apiOnly() is true. They are marked @deprecated and listed for
 * post-cutover removal.
 *
 * PHP 7.4 compatible.
 */
class FinanceVendorRefundReceiptService
{
    public function ensureSchema()
    {
        $finance = \Config\Finance_Database::connect();
        $sqlFile = ROOTPATH . 'writable/sql/finance_vendor_refund_receipts.sql';
        if (is_file($sqlFile)) {
            $sql = file_get_contents($sqlFile);
            if ($sql !== false && trim($sql) !== '') {
                foreach (preg_split('/;\s*\n/', $sql) as $statement) {
                    $statement = trim($statement);
                    if ($statement === '' || stripos($statement, 'USE ') === 0) {
                        continue;
                    }
                    try {
                        $finance->query($statement);
                    } catch (\Throwable $e) {
                    }
                }
            }
        }

        try {
            $finance->query("CREATE TABLE IF NOT EXISTS finance_vendor_return_settlements (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            brand_id INT UNSIGNED NOT NULL DEFAULT 1,
            procurement_return_id INT UNSIGNED NOT NULL,
            inventory_return_erp_id INT UNSIGNED NULL,
            erp_request_id INT UNSIGNED NULL,
            vendor_id INT UNSIGNED NULL,
            settlement_type VARCHAR(40) NOT NULL DEFAULT 'credit_note',
            settlement_status VARCHAR(40) NOT NULL DEFAULT 'pending',
            refund_amount DECIMAL(14,2) NULL,
            credit_note_amount DECIMAL(14,2) NULL,
            credit_note_no VARCHAR(120) NULL,
            payment_reference_no VARCHAR(120) NULL,
            settlement_date DATETIME NULL,
            remarks VARCHAR(255) NULL,
            finance_response_json LONGTEXT NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            PRIMARY KEY (id),
            KEY idx_fvrs_brand (brand_id, settlement_status),
            KEY idx_fvrs_return (procurement_return_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (\Throwable $e) {
        }

        try {
            $finance->query("CREATE TABLE IF NOT EXISTS finance_vendor_refund_receipts (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            company_id INT UNSIGNED NOT NULL DEFAULT 1,
            settlement_id INT UNSIGNED NOT NULL,
            procurement_return_id INT UNSIGNED NOT NULL,
            original_bank_payment_id INT UNSIGNED NULL,
            vendor_invoice_id INT UNSIGNED NULL,
            receive_to_account VARCHAR(120) NULL,
            amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            payment_reference_no VARCHAR(120) NULL,
            credit_note_no VARCHAR(120) NULL,
            receipt_date DATE NULL,
            bank_book_entry_id INT UNSIGNED NULL,
            receipt_type VARCHAR(40) NOT NULL DEFAULT 'refund',
            status VARCHAR(40) NOT NULL DEFAULT 'posted',
            payload_json LONGTEXT NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            PRIMARY KEY (id),
            KEY idx_settlement (settlement_id),
            KEY idx_proc_return (procurement_return_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (\Throwable $e) {
        }

        $this->ensureSettlementColumn($finance, 'original_bank_payment_id', 'INT UNSIGNED NULL');
        $this->ensureSettlementColumn($finance, 'receive_to_account', 'VARCHAR(120) NULL');
        $this->ensureSettlementColumn($finance, 'vendor_invoice_id', 'INT UNSIGNED NULL');
        $this->ensureSettlementColumn($finance, 'bank_receipt_id', 'INT UNSIGNED NULL');
        $this->ensureSettlementColumn($finance, 'finance_refund_id', 'INT UNSIGNED NULL');
        $this->ensureSettlementColumn($finance, 'upstream_expected_amount', 'DECIMAL(15,2) NULL');
        $this->ensureSettlementColumn($finance, 'finance_calculated_amount', 'DECIMAL(15,2) NULL');
        $this->ensureSettlementColumn($finance, 'settlement_breakdown_json', 'LONGTEXT NULL');
    }

    protected function ensureSettlementColumn($db, $column, $definition)
    {
        $res = $db->query("SHOW COLUMNS FROM finance_vendor_return_settlements LIKE '" . $db->real_escape_string($column) . "'");
        if ($res && $res->num_rows > 0) {
            return;
        }
        $db->query("ALTER TABLE finance_vendor_return_settlements ADD COLUMN {$column} {$definition}");
    }

    public function getSettlementContext($companyId, $settlementId)
    {
        $companyId = (int) $companyId;
        $settlementId = (int) $settlementId;
        $this->ensureSchema();

        $db = \Config\Finance_Database::ci();
        $settlement = $db->table('finance_vendor_return_settlements')
            ->where('id', $settlementId)
            ->where('brand_id', $companyId)
            ->get(1)
            ->getRowArray();

        if (empty($settlement['id'])) {
            return array('success' => false, 'message' => 'Settlement not found.');
        }

        $refundModel = new FinanceVendorRefundModel();
        $refund = $refundModel->findBySettlementId($companyId, $settlementId);

        // Finance-owned PRN snapshot (never open procurement_db).
        $prn = array(
            'id' => (int) ($settlement['procurement_return_id'] ?? 0),
            'return_no' => (string) ($refund['source_return_no'] ?? ('PRN-' . (int) ($settlement['procurement_return_id'] ?? 0))),
            'vendor_id' => (int) ($settlement['vendor_id'] ?? $refund['vendor_id'] ?? 0),
            'vendor_name' => (string) ($refund['vendor_name'] ?? ''),
            'erp_request_id' => (int) ($settlement['erp_request_id'] ?? $refund['erp_request_id'] ?? 0),
            'return_value' => (float) ($settlement['refund_amount'] ?? $settlement['credit_note_amount'] ?? $refund['calculated_total_amount'] ?? 0),
            'source' => 'finance_owned',
        );

        $vendorId = (int) ($prn['vendor_id'] ?? 0);
        $invoices = $this->loadFinanceVendorInvoices($companyId, $vendorId);
        $bankAccounts = $this->listBankAccounts($companyId);

        $amount = (float) ($refund['calculated_total_amount'] ?? 0);
        if ($amount <= 0) {
            $amount = (float) ($settlement['finance_calculated_amount'] ?? $settlement['refund_amount'] ?? $settlement['credit_note_amount'] ?? 0);
        }

        return array(
            'success' => true,
            'settlement' => $settlement,
            'refund' => $refund,
            'prn' => $prn,
            'vendor_invoices' => $invoices,
            'original_bank_payment' => array(),
            'bank_accounts' => $bankAccounts,
            'suggested_receive_to_account' => !empty($bankAccounts[0]) ? (string) $bankAccounts[0] : '',
            'suggested_amount' => round($amount, 2),
            'api_only' => ErpIntegration::apiOnly(),
        );
    }

    /**
     * Existing UI endpoint. Routes into the new settlement engine:
     * intake (if needed) → validate cash_refund → match bank + receipt voucher.
     */
    public function recordRefundReceipt($companyId, $userId, $settlementId, array $input)
    {
        $companyId = (int) $companyId;
        $userId = (int) $userId;
        $settlementId = (int) $settlementId;
        $this->ensureSchema();

        $ctx = $this->getSettlementContext($companyId, $settlementId);
        if (empty($ctx['success'])) {
            return $ctx;
        }

        $settlement = $ctx['settlement'];
        $engine = new FinanceVendorSettlementService();
        $refund = $ctx['refund'];

        if (empty($refund['id'])) {
            $intake = $engine->intakeSettlementRequest($companyId, $userId, array(
                'settlement_id' => $settlementId,
                'erp_request_id' => (int) ($settlement['erp_request_id'] ?? 0),
                'source_reference_id' => (int) ($settlement['procurement_return_id'] ?? 0),
                'source_return_no' => (string) ($ctx['prn']['return_no'] ?? ''),
                'vendor_id' => (int) ($settlement['vendor_id'] ?? 0),
                'vendor_name' => (string) ($ctx['prn']['vendor_name'] ?? ''),
                'amount' => (float) ($input['amount'] ?? $ctx['suggested_amount'] ?? 0),
                'refund_amount' => (float) ($input['amount'] ?? $ctx['suggested_amount'] ?? 0),
            ));
            if (empty($intake['success'])) {
                return $intake;
            }
            $refund = $intake['refund'];
        }

        $refundId = (int) $refund['id'];
        if ((string) ($refund['status'] ?? '') === FinanceVendorRefundModel::STATUS_PENDING_VALIDATION
            || (string) ($refund['status'] ?? '') === FinanceVendorRefundModel::STATUS_CLARIFICATION_REQUIRED) {
            $validated = $engine->validateRefund($companyId, $userId, $refundId, array(
                'refund_mode' => 'cash_refund',
                'calculated_total_amount' => (float) ($input['amount'] ?? $refund['calculated_total_amount'] ?? 0),
            ));
            if (empty($validated['success'])) {
                return $validated;
            }
        }

        $input['create_bank_book_entry'] = !empty($input['create_bank_book_entry']) || !empty($input['receive_to_account']);
        $input['user_id'] = $userId;
        $matched = $engine->matchBankReceiptAndPost($companyId, $userId, $refundId, $input);
        if (empty($matched['success'])) {
            return $matched;
        }

        // Preserve legacy receipt row for existing reports (Finance DB only).
        $this->insertLegacyReceiptRow($companyId, $settlementId, (int) ($settlement['procurement_return_id'] ?? 0), $matched, $input, 'refund');

        return array(
            'success' => true,
            'message' => 'Refund recorded via Finance settlement engine (receipt voucher + bank match).',
            'refund' => $matched['refund'] ?? array(),
            'voucher' => $matched['voucher'] ?? array(),
            'bank_book_entry_id' => (int) ($matched['bank_book_entry_id'] ?? 0),
            'api_only' => ErpIntegration::apiOnly(),
        );
    }

    /**
     * Existing UI endpoint. Converts entitlement to vendor credit (does NOT
     * mutate procurement invoices). Allocation to a Finance AP invoice is a
     * separate explicit API call so invoice gross stays intact.
     */
    public function recordCreditNoteSettlement($companyId, $userId, $settlementId, array $input, $adjustInvoice = false)
    {
        $companyId = (int) $companyId;
        $userId = (int) $userId;
        $settlementId = (int) $settlementId;
        $this->ensureSchema();

        $ctx = $this->getSettlementContext($companyId, $settlementId);
        if (empty($ctx['success'])) {
            return $ctx;
        }

        $settlement = $ctx['settlement'];
        $engine = new FinanceVendorSettlementService();
        $refund = $ctx['refund'];

        if (empty($refund['id'])) {
            $intake = $engine->intakeSettlementRequest($companyId, $userId, array(
                'settlement_id' => $settlementId,
                'erp_request_id' => (int) ($settlement['erp_request_id'] ?? 0),
                'source_reference_id' => (int) ($settlement['procurement_return_id'] ?? 0),
                'source_return_no' => (string) ($ctx['prn']['return_no'] ?? ''),
                'vendor_id' => (int) ($settlement['vendor_id'] ?? 0),
                'vendor_name' => (string) ($ctx['prn']['vendor_name'] ?? ''),
                'amount' => (float) ($input['amount'] ?? $ctx['suggested_amount'] ?? 0),
                'credit_note_amount' => (float) ($input['amount'] ?? $ctx['suggested_amount'] ?? 0),
            ));
            if (empty($intake['success'])) {
                return $intake;
            }
            $refund = $intake['refund'];
        }

        $refundId = (int) $refund['id'];
        if (!in_array((string) ($refund['status'] ?? ''), array(
            FinanceVendorRefundModel::STATUS_VALIDATED,
            FinanceVendorRefundModel::STATUS_CONVERTED_TO_CREDIT,
            FinanceVendorRefundModel::STATUS_PARTIALLY_SETTLED,
        ), true)) {
            $validated = $engine->validateRefund($companyId, $userId, $refundId, array(
                'refund_mode' => 'vendor_credit',
                'calculated_total_amount' => (float) ($input['amount'] ?? $refund['calculated_total_amount'] ?? 0),
            ));
            if (empty($validated['success'])) {
                return $validated;
            }
        }

        $converted = $engine->convertToVendorCredit($companyId, $userId, $refundId, array(
            'credit_amount' => (float) ($input['amount'] ?? $refund['credit_amount'] ?? $refund['calculated_total_amount'] ?? 0),
            'remarks' => 'Credit note ' . trim((string) ($input['credit_note_no'] ?? '')),
        ));
        if (empty($converted['success'])) {
            return $converted;
        }

        $allocationResult = array();
        if ($adjustInvoice) {
            $invoiceId = (int) ($input['vendor_invoice_id'] ?? 0);
            // Prefer Finance AP invoice id. Legacy procurement invoice ids are rejected in API-only mode.
            if ($invoiceId > 0 && !empty($converted['credit']['id'])) {
                $creditService = new FinanceVendorCreditService();
                $approve = $creditService->approveCredit($companyId, $userId, (int) $converted['credit']['id']);
                if (empty($approve['success']) && empty($approve['idempotent'])) {
                    return $approve;
                }
                $allocationResult = $creditService->allocateToInvoice(
                    $companyId,
                    $userId,
                    (int) $converted['credit']['id'],
                    $invoiceId,
                    (float) ($input['amount'] ?? $converted['credit']['total_amount'] ?? 0),
                    array('idempotency_key' => 'fvca:settlement:' . $settlementId . ':inv:' . $invoiceId)
                );
            }
        }

        $this->insertLegacyReceiptRow($companyId, $settlementId, (int) ($settlement['procurement_return_id'] ?? 0), $converted, $input, $adjustInvoice ? 'credit_note_adjust' : 'credit_note');

        return array(
            'success' => true,
            'message' => $adjustInvoice
                ? 'Credit note converted to vendor credit and allocated against Finance AP invoice (gross unchanged).'
                : 'Credit note converted to vendor credit. Original refund entitlement preserved.',
            'refund' => $converted['refund'] ?? array(),
            'credit' => $converted['credit'] ?? array(),
            'allocation' => $allocationResult,
            'api_only' => ErpIntegration::apiOnly(),
        );
    }

    protected function loadFinanceVendorInvoices(int $companyId, int $vendorId): array
    {
        $db = \Config\Finance_Database::ci();
        if (!$db->tableExists('finance_ap_purchase_invoices')) {
            return array();
        }
        $builder = $db->table('finance_ap_purchase_invoices')
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->orderBy('id', 'DESC')
            ->limit(50);
        if ($vendorId > 0) {
            $builder->where('vendor_id', $vendorId);
        }
        $rows = $builder->get()->getResultArray();
        foreach ($rows as &$row) {
            $row['invoice_no'] = (string) ($row['invoice_number'] ?? '');
            $row['balance_amount'] = (float) ($row['balance_due'] ?? 0);
        }
        unset($row);
        return $rows;
    }

    protected function insertLegacyReceiptRow(int $companyId, int $settlementId, int $prnId, array $result, array $input, string $type): void
    {
        try {
            $finance = \Config\Finance_Database::connect();
            $now = date('Y-m-d H:i:s');
            $amount = round((float) ($input['amount'] ?? $result['refund']['calculated_total_amount'] ?? 0), 2);
            $paymentRef = trim((string) ($input['payment_reference_no'] ?? $result['refund']['bank_txn_ref'] ?? ''));
            $creditNoteNo = trim((string) ($input['credit_note_no'] ?? ''));
            $receiveAccount = trim((string) ($input['receive_to_account'] ?? $result['refund']['receiving_bank_account'] ?? ''));
            $bankBookEntryId = (int) ($result['bank_book_entry_id'] ?? $result['refund']['bank_book_entry_id'] ?? 0);
            $invoiceId = (int) ($input['vendor_invoice_id'] ?? 0);
            $finance->query("INSERT INTO finance_vendor_refund_receipts
                (company_id, settlement_id, procurement_return_id, vendor_invoice_id, receive_to_account,
                 amount, payment_reference_no, credit_note_no, receipt_date, bank_book_entry_id, receipt_type, status, payload_json, created_at, updated_at)
                VALUES ({$companyId}, {$settlementId}, {$prnId},
                " . ($invoiceId > 0 ? $invoiceId : 'NULL') . ",
                '" . $finance->real_escape_string($receiveAccount) . "',
                {$amount}, '" . $finance->real_escape_string($paymentRef) . "',
                '" . $finance->real_escape_string($creditNoteNo) . "',
                '" . $finance->real_escape_string((string) ($input['settlement_date'] ?? date('Y-m-d'))) . "',
                " . ($bankBookEntryId > 0 ? $bankBookEntryId : 'NULL') . ",
                '" . $finance->real_escape_string($type) . "', 'posted',
                '" . $finance->real_escape_string(json_encode($result)) . "',
                '{$now}', '{$now}')");
        } catch (\Throwable $e) {
        }
    }

    /**
     * @deprecated Unreachable when API-only mode is enabled. Safe to remove after cutover.
     */
    protected function applyCreditToVendorInvoice($invoiceId, $amount, $creditNoteNo, $prnId)
    {
        if (ErpIntegration::apiOnly()) {
            return array(
                'success' => false,
                'message' => 'Legacy procurement invoice write-back is disabled (API-only). Allocate via FinanceVendorCreditService against finance_ap_purchase_invoices.',
                'deprecated' => true,
                'integration_status' => 'integration_failed',
            );
        }
        // Controlled rollback-testing path only.
        try {
            $proc = \Config\Procurement_Native_Database::connect();
            $res = $proc->query("SELECT id, invoice_no, po_id, total_amount, balance_amount, paid_amount, finance_payment_status, finance_response_json
                FROM proc_pm_vendor_invoices WHERE id = " . (int) $invoiceId . " LIMIT 1");
            $invoice = ($res && ($row = $res->fetch_assoc())) ? $row : array();
            if (empty($invoice['id'])) {
                return array('success' => false, 'message' => 'Vendor invoice not found.');
            }
            $balance = (float) ($invoice['balance_amount'] ?? 0);
            if ($balance <= 0) {
                $balance = max(0, (float) ($invoice['total_amount'] ?? 0) - (float) ($invoice['paid_amount'] ?? 0));
            }
            $newBalance = max(0, round($balance - (float) $amount, 2));
            $existing = json_decode((string) ($invoice['finance_response_json'] ?? ''), true);
            if (!is_array($existing)) {
                $existing = array();
            }
            $credits = isset($existing['prn_credit_notes']) && is_array($existing['prn_credit_notes']) ? $existing['prn_credit_notes'] : array();
            $credits[] = array('prn_id' => (int) $prnId, 'credit_note_no' => $creditNoteNo, 'amount' => (float) $amount, 'applied_at' => date('Y-m-d H:i:s'), 'previous_balance' => $balance, 'new_balance' => $newBalance, 'legacy_helper' => true);
            $existing['prn_credit_notes'] = $credits;
            $paymentStatus = $newBalance <= 0.009 ? 'credit_adjusted' : (string) ($invoice['finance_payment_status'] ?? 'pending_finance');
            $proc->query("UPDATE proc_pm_vendor_invoices SET balance_amount = {$newBalance}, finance_payment_status = '" . $proc->real_escape_string($paymentStatus) . "', finance_response_json = '" . $proc->real_escape_string(json_encode($existing)) . "', updated_at = NOW() WHERE id = " . (int) $invoiceId);
            return array('success' => true, 'deprecated' => true, 'invoice_id' => (int) $invoiceId, 'new_balance' => $newBalance);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    /**
     * @deprecated Unreachable when API-only mode is enabled.
     */
    protected function loadPrn($prnId)
    {
        if (ErpIntegration::apiOnly()) {
            return array();
        }
        $prnId = (int) $prnId;
        if ($prnId <= 0) {
            return array();
        }
        try {
            $proc = \Config\Procurement_Native_Database::connect();
            $res = $proc->query("SELECT r.*, v.vendor_name FROM proc_pm_purchase_returns r LEFT JOIN proc_vendors v ON v.id = r.vendor_id WHERE r.id = {$prnId} LIMIT 1");
            return ($res && ($row = $res->fetch_assoc())) ? $row : array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    /**
     * @deprecated Unreachable when API-only mode is enabled.
     */
    protected function loadVendorInvoicesForPo($companyId, $poId, $vendorId)
    {
        if (ErpIntegration::apiOnly()) {
            return array();
        }
        $poId = (int) $poId;
        if ($poId <= 0) {
            return array();
        }
        try {
            $proc = \Config\Procurement_Native_Database::connect();
            $vendorSql = $vendorId > 0 ? ' AND vendor_id = ' . (int) $vendorId : '';
            $res = $proc->query("SELECT id, invoice_no, invoice_type, po_id, po_no, vendor_id, total_amount, balance_amount, paid_amount, finance_payment_status, payment_reference_no FROM proc_pm_vendor_invoices WHERE po_id = {$poId}{$vendorSql} AND (status IS NULL OR status != 'deleted') ORDER BY id DESC");
            $rows = array();
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $rows[] = $row;
                }
            }
            return $rows;
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function listBankAccounts($companyId)
    {
        $companyId = (int) $companyId;
        $accounts = array();
        try {
            $financeDb = \Config\Finance_Database::connect();
            $res = $financeDb->query("SELECT DISTINCT pay_from_account FROM finance_bank_payment_requests
                WHERE company_id = {$companyId} AND pay_from_account IS NOT NULL AND TRIM(pay_from_account) != ''
                ORDER BY pay_from_account ASC");
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $name = trim((string) ($row['pay_from_account'] ?? ''));
                    if ($name !== '') {
                        $accounts[] = $name;
                    }
                }
            }
            $tableCheck = $financeDb->query("SHOW TABLES LIKE 'finance_bc_bank_book'");
            if ($tableCheck && $tableCheck->num_rows > 0) {
                $res2 = $financeDb->query("SELECT DISTINCT bank_account FROM finance_bc_bank_book
                    WHERE company_id = {$companyId} AND bank_account IS NOT NULL AND TRIM(bank_account) != '' AND deleted_at IS NULL
                    ORDER BY bank_account ASC LIMIT 20");
                if ($res2) {
                    while ($row = $res2->fetch_assoc()) {
                        $name = trim((string) ($row['bank_account'] ?? ''));
                        if ($name !== '' && !in_array($name, $accounts, true)) {
                            $accounts[] = $name;
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        if (empty($accounts)) {
            $accounts[] = 'Main Bank Account';
        }

        return $accounts;
    }
}
