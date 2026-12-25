<?php

namespace App\Services\finance;

use CodeIgniter\Database\BaseConnection;
use Config\Finance_Database;

/**
 * FinanceVoucherModuleSyncService
 *
 * Keeps posted vouchers, General Ledger, AP, AR, Banking/Cash and dashboard
 * calculation tables in sync. The service is intentionally table-safe: it only
 * writes columns that exist in the installed database so it can run against the
 * current demo schema and later production schema without breaking old installs.
 *
 * PHP 7.4.33 compatible.
 */
class FinanceVoucherModuleSyncService
{
    /** @var BaseConnection */
    protected $db;

    /** @var array */
    protected $fieldCache = array();

    public function __construct(BaseConnection $db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
    }

    public function syncVoucherById($companyId, $voucherId, $userId = null)
    {
        $companyId = (int) $companyId;
        $voucherId = (int) $voucherId;

        if ($companyId <= 0 || $voucherId <= 0 || !$this->tableExists('finance_vouchers')) {
            return array('success' => false, 'message' => 'Voucher sync skipped. Voucher table or id is missing.');
        }

        $voucher = $this->db->table('finance_vouchers')
            ->where('company_id', $companyId)
            ->where('id', $voucherId)
            ->get()
            ->getRowArray();

        if (!$voucher) {
            return array('success' => false, 'message' => 'Voucher sync skipped. Voucher not found.');
        }

        $lines = array();
        if ($this->tableExists('finance_voucher_lines')) {
            $lines = $this->db->table('finance_voucher_lines')
                ->where('voucher_id', $voucherId)
                ->orderBy('line_no', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();
        }

        return $this->syncPostedVoucher($voucher, $lines, $userId);
    }

    public function syncPostedVoucher(array $voucher, array $lines = array(), $userId = null)
    {
        $companyId = (int) ($voucher['company_id'] ?? 0);
        $voucherId = (int) ($voucher['id'] ?? 0);
        $status = strtolower((string) ($voucher['status'] ?? ''));

        if ($companyId <= 0 || $voucherId <= 0) {
            return array('success' => false, 'message' => 'Voucher sync skipped. Company or voucher id is missing.');
        }

        if ($status !== 'posted') {
            return array('success' => true, 'message' => 'Voucher sync skipped. Voucher is not posted yet.', 'skipped' => true);
        }

        if (empty($lines) && $this->tableExists('finance_voucher_lines')) {
            $lines = $this->db->table('finance_voucher_lines')
                ->where('voucher_id', $voucherId)
                ->orderBy('line_no', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();
        }

        $lines = $this->hydrateLinesWithAccounts($companyId, $lines);
        $profile = $this->buildVoucherProfile($voucher, $lines);
        $itemLines = $this->loadVoucherItemLines($voucherId);
        if (!empty($itemLines)) {
            $profile['is_inventory'] = true;
            $profile['item_lines'] = $itemLines;
        }
        $result = array(
            'success' => true,
            'message' => 'Posted voucher synced to related Finance modules.',
            'voucher_id' => $voucherId,
            'voucher_no' => (string) ($voucher['voucher_no'] ?? ''),
            'ap' => array(),
            'ar' => array(),
            'inventory' => array(),
            'payroll' => array(),
            'banking_cash' => array(),
            'balances' => array(),
        );

        try {
            if (!empty($profile['is_inventory'])) {
                $result['inventory'] = $this->syncInventoryFinance($voucher, $profile, $userId);
            }

            if (!empty($profile['is_payroll'])) {
                $result['payroll'] = $this->syncPayrollFinance($voucher, $profile, $userId);
            }

            if ($profile['is_purchase']) {
                $result['ap']['invoice'] = $this->syncAccountsPayableInvoice($voucher, $profile, $userId);
            }

            if ($profile['is_payment']) {
                $sourceModule = strtolower((string) ($voucher['source_module'] ?? ''));
                if ($sourceModule === 'accounts-payable') {
                    $result['ap']['payment'] = array(
                        'skipped' => true,
                        'message' => 'AP workflow already owns this payment sub-ledger.',
                    );
                } else {
                    $result['ap']['payment'] = $this->syncAccountsPayablePayment($voucher, $profile, $userId);
                }
            }

            if ($profile['is_sales']) {
                $result['ar']['invoice'] = $this->syncAccountsReceivableInvoice($voucher, $profile, $userId);
            }

            if ($profile['is_receipt']) {
                $sourceModule = strtolower((string) ($voucher['source_module'] ?? ''));
                if ($sourceModule === 'accounts-receivable') {
                    $result['ar']['receipt'] = array(
                        'skipped' => true,
                        'message' => 'AR workflow already owns this receipt sub-ledger.',
                    );
                } else {
                    $result['ar']['receipt'] = $this->syncAccountsReceivableReceipt($voucher, $profile, $userId);
                }
            }

            $result['banking_cash'] = $this->syncBankingCash($voucher, $profile, $userId);
            $result['balances'] = $this->rebuildAccountBalancesFromLedger($companyId);
            try {
                $result['assets'] = (new FinanceAssetLifecycleService($this->db))
                    ->syncCapitalPurchaseFromVoucher($voucher, $lines, $userId);
            } catch (\Throwable $assetErr) {
                log_message('error', 'Finance capital asset sync failed: ' . $assetErr->getMessage());
                $result['assets'] = array('success' => false, 'message' => $assetErr->getMessage());
            }
            $this->markVoucherSyncStatus($voucher, 'synced', $result);
        } catch (\Throwable $e) {
            $this->markVoucherSyncStatus($voucher, 'failed', array('message' => $e->getMessage()));
            log_message('error', 'Finance voucher module sync failed: ' . $e->getMessage());
            return array('success' => false, 'message' => $e->getMessage(), 'voucher_id' => $voucherId);
        }

        return $result;
    }

    /**
     * Backfill module registers from already-posted vouchers (inventory / payroll / ap / ar).
     *
     * @param string $module inventory|payroll|ap|ar|all
     * @return array<string,mixed>
     */
    public function backfillModuleFromVouchers($companyId, $module = 'all', $limit = 100, $userId = null)
    {
        $companyId = (int) $companyId;
        $limit = max(1, min(500, (int) $limit));
        $module = strtolower(trim((string) $module));
        if ($companyId <= 0 || !$this->tableExists('finance_vouchers')) {
            return array('success' => false, 'synced' => 0, 'message' => 'Voucher table missing.');
        }

        $builder = $this->db->table('finance_vouchers')
            ->select('id')
            ->where('company_id', $companyId)
            ->where('status', 'posted');
        if (isset($this->fields('finance_vouchers')['deleted_at'])) {
            $builder->where('deleted_at', null);
        }

        if ($module === 'inventory') {
            $builder->groupStart()
                ->like('source_module', 'inventory')
                ->orLike('source_type', 'grn')
                ->orLike('source_type', 'stock')
                ->orLike('source_type', 'inventory')
                ->orLike('narration', 'inventory')
                ->orLike('narration', 'GRN')
                ->orLike('narration', 'stock')
                ->orLike('narration', 'warehouse')
                ->groupEnd();

            // Also include posted vouchers that carry Finance item snapshots (PO/GRN intake).
            if ($this->tableExists('finance_voucher_item_lines')) {
                $itemVoucherIds = $this->db->table('finance_voucher_item_lines')
                    ->select('voucher_id')
                    ->distinct()
                    ->orderBy('voucher_id', 'DESC')
                    ->limit($limit)
                    ->get()
                    ->getResultArray();
                $ids = array();
                foreach ($itemVoucherIds as $iv) {
                    $vid = (int) ($iv['voucher_id'] ?? 0);
                    if ($vid > 0) {
                        $ids[] = $vid;
                    }
                }
                if (!empty($ids)) {
                    $builder->orWhereIn('id', $ids);
                }
            }
        } elseif ($module === 'payroll') {
            $builder->groupStart()
                ->like('source_module', 'payroll')
                ->orLike('source_module', 'hrms')
                ->orLike('source_module', 'ems')
                ->orLike('source_type', 'salary')
                ->orLike('source_type', 'payroll')
                ->orLike('narration', 'salary')
                ->orLike('narration', 'payroll')
                ->groupEnd();
        } elseif ($module === 'ap') {
            $builder->groupStart()
                ->whereIn('voucher_type', array('purchase', 'payment'))
                ->orLike('source_module', 'procurement')
                ->orLike('source_type', 'vendor')
                ->groupEnd();
        } elseif ($module === 'ar') {
            $builder->groupStart()
                ->whereIn('voucher_type', array('sales', 'receipt'))
                ->orLike('source_type', 'customer')
                ->groupEnd();
        }

        $rows = $builder->orderBy('id', 'DESC')->limit($limit)->get()->getResultArray();
        $synced = 0;
        $failed = 0;
        foreach ($rows as $row) {
            $res = $this->syncVoucherById($companyId, (int) ($row['id'] ?? 0), $userId);
            if (!empty($res['success']) && empty($res['skipped'])) {
                $synced++;
            } elseif (empty($res['success'])) {
                $failed++;
            }
        }

        return array(
            'success' => true,
            'module' => $module,
            'candidates' => count($rows),
            'synced' => $synced,
            'failed' => $failed,
            'message' => 'Backfilled ' . $synced . ' posted voucher(s) into Finance modules.',
        );
    }

    public function rebuildAccountBalancesFromLedger($companyId)
    {
        $companyId = (int) $companyId;
        if ($companyId <= 0 || !$this->tableExists('finance_gl_ledger_entries') || !$this->tableExists('finance_account_balances')) {
            return array('success' => false, 'message' => 'Balance rebuild skipped. Ledger or balance table is missing.');
        }

        $this->db->table('finance_account_balances')->where('company_id', $companyId)->delete();

        $ledgerFields = $this->fields('finance_gl_ledger_entries');
        $where = 'WHERE le.company_id = ?';
        $params = array($companyId);
        if (isset($ledgerFields['status'])) {
            $where .= ' AND le.status = ?';
            $params[] = 'posted';
        }
        if (isset($ledgerFields['deleted_at'])) {
            $where .= ' AND le.deleted_at IS NULL';
        }

        $accountJoin = $this->ledgerAccountJoinSql();
        $accountType = $this->ledgerAccountTypeExpression();
        $accountId = $this->ledgerEffectiveAccountIdExpression();

        $sql = 'SELECT le.company_id, le.branch_id, ' . $accountId . ' AS effective_account_id,
                le.ledger_date, le.debit, le.credit, ' . $accountType . ' AS account_type
            FROM finance_gl_ledger_entries le
            ' . $accountJoin . '
            ' . $where;
        $rows = $this->db->query($sql, $params)->getResultArray();

        $summary = array();
        foreach ($rows as $row) {
            $accountIdValue = (int) ($row['effective_account_id'] ?? 0);
            $accountTypeValue = strtolower((string) ($row['account_type'] ?? ''));
            $ledgerDate = (string) ($row['ledger_date'] ?? date('Y-m-d'));
            $branchId = isset($row['branch_id']) && $row['branch_id'] !== '' ? (int) $row['branch_id'] : 0;
            $debit = $this->money($row['debit'] ?? 0);
            $credit = $this->money($row['credit'] ?? 0);

            if ($accountIdValue <= 0 || ($debit <= 0 && $credit <= 0)) {
                continue;
            }

            $periodKey = date('Y-m', strtotime($ledgerDate));
            $fiscalYear = $this->fiscalYear($ledgerDate);
            $key = $companyId . '|' . $branchId . '|' . $accountIdValue . '|' . $fiscalYear . '|' . $periodKey;

            if (!isset($summary[$key])) {
                $summary[$key] = array(
                    'company_id' => $companyId,
                    'branch_id' => $branchId > 0 ? $branchId : null,
                    'account_id' => $accountIdValue,
                    'fiscal_year' => $fiscalYear,
                    'period_key' => $periodKey,
                    'debit_total' => 0.0,
                    'credit_total' => 0.0,
                    'net_balance' => 0.0,
                    'updated_at' => date('Y-m-d H:i:s'),
                );
            }

            $summary[$key]['debit_total'] += $debit;
            $summary[$key]['credit_total'] += $credit;
            $summary[$key]['net_balance'] += $this->netImpact($accountTypeValue, $debit, $credit);
        }

        $inserted = 0;
        foreach ($summary as $row) {
            $row['debit_total'] = $this->money($row['debit_total']);
            $row['credit_total'] = $this->money($row['credit_total']);
            $row['net_balance'] = $this->money($row['net_balance']);
            $this->safeInsert('finance_account_balances', $row);
            $inserted++;
        }

        return array('success' => true, 'message' => 'Account balances rebuilt from posted GL ledger.', 'ledger_rows' => count($rows), 'balance_rows' => $inserted);
    }

    protected function hydrateLinesWithAccounts($companyId, array $lines)
    {
        foreach ($lines as $idx => $line) {
            $accountId = (int) ($line['account_id'] ?? 0);
            $accountCode = trim((string) ($line['account_code'] ?? ''));
            $accountName = trim((string) ($line['account_name'] ?? ''));
            $account = $this->lookupAccount((int) $companyId, $accountId, $accountCode, $accountName);

            if (is_array($account)) {
                if (empty($line['account_id']) && !empty($account['id'])) {
                    $line['account_id'] = (int) $account['id'];
                }
                if (empty($line['account_code']) && !empty($account['account_code'])) {
                    $line['account_code'] = (string) $account['account_code'];
                }
                if (empty($line['account_name']) && !empty($account['account_name'])) {
                    $line['account_name'] = (string) $account['account_name'];
                }
                $line['account_type'] = (string) ($account['account_type'] ?? $this->inferAccountTypeFromText($line));
                $line['parent_account'] = (string) ($account['parent_account'] ?? '');
            } else {
                $line['account_type'] = (string) ($line['account_type'] ?? $this->inferAccountTypeFromText($line));
            }

            $line['debit'] = $this->money($line['debit'] ?? 0);
            $line['credit'] = $this->money($line['credit'] ?? 0);
            $lines[$idx] = $line;
        }

        return $lines;
    }

    protected function lookupAccount($companyId, $accountId, $accountCode = '', $accountName = '')
    {
        $tables = array('finance_accounts', 'finance_gl_accounts');
        foreach ($tables as $table) {
            if (!$this->tableExists($table)) {
                continue;
            }

            $fields = $this->fields($table);
            $matched = false;

            if ($accountCode !== '' && isset($fields['account_code'])) {
                $account = $this->db->table($table)
                    ->where('company_id', (int) $companyId)
                    ->where('account_code', $accountCode)
                    ->get()
                    ->getRowArray();
                if ($account) {
                    return $account;
                }
                $matched = true;
            }
            if ($accountName !== '' && isset($fields['account_name'])) {
                $account = $this->db->table($table)
                    ->where('company_id', (int) $companyId)
                    ->where('account_name', $accountName)
                    ->get()
                    ->getRowArray();
                if ($account) {
                    return $account;
                }
                $matched = true;
            }
            if ((int) $accountId > 0 && isset($fields['id'])) {
                $account = $this->db->table($table)
                    ->where('company_id', (int) $companyId)
                    ->where('id', (int) $accountId)
                    ->get()
                    ->getRowArray();
                if ($account) {
                    return $account;
                }
            }
            if ($matched) {
                continue;
            }
        }

        return null;
    }

    protected function buildVoucherProfile(array $voucher, array $lines)
    {
        $voucherType = strtolower((string) ($voucher['voucher_type'] ?? ''));
        $sourceType = strtolower((string) ($voucher['source_type'] ?? ''));
        $sourceModule = strtolower((string) ($voucher['source_module'] ?? ''));
        $narration = strtolower((string) ($voucher['narration'] ?? ''));
        $reference = strtolower((string) ($voucher['reference_no'] ?? ''));
        $partyName = strtolower((string) ($voucher['party_name'] ?? ''));
        $voucherNoText = strtolower((string) ($voucher['voucher_no'] ?? ''));
        $text = $voucherType . ' ' . $sourceType . ' ' . $sourceModule . ' ' . $narration . ' ' . $reference . ' ' . $partyName . ' ' . $voucherNoText;

        $profile = array(
            'lines' => $lines,
            'total' => max($this->money($voucher['amount'] ?? 0), $this->money($voucher['total_debit'] ?? 0), $this->money($voucher['total_credit'] ?? 0)),
            'payable_credit' => 0.0,
            'payable_debit' => 0.0,
            'receivable_debit' => 0.0,
            'receivable_credit' => 0.0,
            'bank_debit' => 0.0,
            'bank_credit' => 0.0,
            'tax_amount' => 0.0,
            'cash_bank_lines' => array(),
            'payable_lines' => array(),
            'receivable_lines' => array(),
        );

        foreach ($lines as $line) {
            $debit = $this->money($line['debit'] ?? 0);
            $credit = $this->money($line['credit'] ?? 0);

            if ($this->isPayableLine($line)) {
                $profile['payable_debit'] += $debit;
                $profile['payable_credit'] += $credit;
                $profile['payable_lines'][] = $line;
            }

            if ($this->isReceivableLine($line)) {
                $profile['receivable_debit'] += $debit;
                $profile['receivable_credit'] += $credit;
                $profile['receivable_lines'][] = $line;
            }

            if ($this->isBankCashLine($line)) {
                $profile['bank_debit'] += $debit;
                $profile['bank_credit'] += $credit;
                $profile['cash_bank_lines'][] = $line;
            }

            if ($this->isTaxLine($line)) {
                $profile['tax_amount'] += max($debit, $credit);
            }
        }

        $profile['purchase_amount'] = $profile['payable_credit'] > 0 ? $profile['payable_credit'] : $profile['total'];
        $profile['payment_amount'] = max($profile['payable_debit'], $profile['bank_credit'], $profile['total']);
        $profile['sales_amount'] = $profile['receivable_debit'] > 0 ? $profile['receivable_debit'] : $profile['total'];
        $profile['receipt_amount'] = max($profile['receivable_credit'], $profile['bank_debit'], $profile['total']);

        $salesText = strpos($text, 'sales') !== false
            || strpos($text, 'customer_invoice') !== false
            || strpos($text, 'receivable invoice') !== false;
        $receiptText = strpos($text, 'receipt') !== false
            || strpos($text, 'customer_receipt') !== false
            || strpos($text, 'received') !== false;
        $paymentText = strpos($text, 'payment') !== false
            || strpos($text, 'salary_disbursement') !== false
            || strpos($text, 'bank_payment') !== false;
        $inventoryText = strpos($text, 'inventory_grn') !== false
            || strpos($text, 'stock_received') !== false
            || strpos($text, 'inventory_adjustment') !== false
            || strpos($text, 'inventory_issue') !== false
            || strpos($text, 'stock_issue') !== false
            || strpos($text, 'stock_adjustment') !== false
            || strpos($text, 'inventory') !== false
            || $sourceModule === 'inventory'
            || $sourceType === 'grn';
        $payrollText = strpos($text, 'salary_disbursement') !== false
            || strpos($text, 'payroll') !== false
            || strpos($text, 'salary') !== false
            || strpos($text, 'hrms') !== false
            || strpos($text, 'statutory') !== false
            || in_array($sourceModule, array('payroll', 'hrms', 'ems'), true);
        // Procurement / vendor bills → AP. Pure inventory stock events are not AP
        // unless a payable credit line exists (vendor invoice with stock).
        $purchaseText = strpos($text, 'purchase') !== false
            || strpos($text, 'procurement') !== false
            || strpos($text, 'vendor_invoice') !== false
            || strpos($text, 'procurement_vendor_invoice') !== false
            || strpos($text, 'purchase_invoice') !== false
            || strpos($text, 'asset_purchase') !== false
            || (strpos($text, 'vendor') !== false && strpos($text, 'invoice') !== false)
            || (strpos($text, 'supplier') !== false && strpos($text, 'invoice') !== false);

        $profile['is_inventory'] = $inventoryText;
        $profile['is_payroll'] = $payrollText;

        $profile['is_payment'] = in_array($voucherType, array('payment'), true)
            || $paymentText
            || $profile['payable_debit'] > 0;

        $profile['is_purchase'] = !$salesText
            && !$profile['is_payment']
            && (
                in_array($voucherType, array('purchase'), true)
                || $purchaseText
                || $profile['payable_credit'] > 0
            );

        // Stock-only inventory vouchers without vendor payable stay out of AP.
        if ($profile['is_inventory'] && $profile['payable_credit'] <= 0 && !$purchaseText && !in_array($voucherType, array('purchase'), true)) {
            $profile['is_purchase'] = false;
        }

        $profile['is_sales'] = !$profile['is_payment']
            && (in_array($voucherType, array('sales'), true)
                || $salesText
                || $profile['receivable_debit'] > 0);

        $profile['is_receipt'] = in_array($voucherType, array('receipt'), true)
            || $receiptText
            || $profile['receivable_credit'] > 0;

        return $profile;
    }

    /**
     * Reflect posted inventory / GRN / stock vouchers into finance_inv_* registers.
     *
     * @return array<string,mixed>
     */
    protected function syncInventoryFinance(array $voucher, array $profile, $userId)
    {
        $companyId = (int) ($voucher['company_id'] ?? 0);
        $voucherNo = $this->voucherNo($voucher);
        $referenceNo = $this->referenceNo($voucher);
        $date = $this->voucherDate($voucher);
        $amount = $this->money($profile['total'] ?? 0);
        $now = date('Y-m-d H:i:s');
        $text = strtolower(
            (string) ($voucher['voucher_type'] ?? '') . ' ' .
            (string) ($voucher['source_type'] ?? '') . ' ' .
            (string) ($voucher['source_module'] ?? '') . ' ' .
            (string) ($voucher['narration'] ?? '')
        );

        $movementType = 'GRN Inward';
        if (strpos($text, 'adjustment') !== false) {
            $movementType = 'Adjustment';
        } elseif (strpos($text, 'issue') !== false || strpos($text, 'sales') !== false) {
            $movementType = 'Sales Issue';
        } elseif (strpos($text, 'transfer') !== false) {
            $movementType = 'Transfer';
        } elseif (strpos($text, 'return') !== false) {
            $movementType = 'Return Inward';
        }

        $itemLines = !empty($profile['item_lines']) && is_array($profile['item_lines'])
            ? $profile['item_lines']
            : $this->loadVoucherItemLines((int) ($voucher['id'] ?? 0));
        $qty = 0.0;
        $itemName = trim((string) ($voucher['party_name'] ?? ''));
        $itemCode = $referenceNo !== '' ? $referenceNo : $voucherNo;
        if (!empty($itemLines)) {
            foreach ($itemLines as $il) {
                $qty += (float) ($il['quantity'] ?? $il['qty'] ?? 0);
            }
            $first = $itemLines[0];
            $itemName = trim((string) ($first['item_name'] ?? $first['description'] ?? $itemName));
            $itemCode = trim((string) ($first['item_code'] ?? $first['sku'] ?? $itemCode));
        }
        if ($qty <= 0) {
            $qty = 1.0;
        }
        if ($itemName === '') {
            $itemName = 'Inventory voucher ' . $voucherNo;
        }
        $unitCost = $qty > 0 ? round($amount / $qty, 4) : $amount;

        $out = array();
        $movementNo = 'INV-' . $voucherNo;
        $out['movement'] = $this->upsert('finance_inv_inventory_movements', array(
            'company_id' => $companyId,
            'movement_no' => $movementNo,
        ), array(
            'company_id' => $companyId,
            'movement_no' => $movementNo,
            'movement_date' => $date,
            'movement_type' => $movementType,
            'item_code' => $itemCode,
            'item_name' => $itemName,
            'category' => 'Raw Material',
            'from_warehouse' => $movementType === 'GRN Inward' || $movementType === 'Return Inward' ? 'Vendor' : 'Main Warehouse',
            'to_warehouse' => ($movementType === 'Sales Issue') ? 'Customer' : 'Main Warehouse',
            'quantity' => $qty,
            'value_amount' => $amount,
            'status' => 'Posted',
            'reference_no' => $referenceNo !== '' ? $referenceNo : $voucherNo,
            'voucher_id' => (int) ($voucher['id'] ?? 0),
            'voucher_no' => $voucherNo,
            'source_module' => (string) ($voucher['source_module'] ?? 'inventory'),
            'created_at' => $now,
            'updated_at' => $now,
            'created_by' => $userId,
            'updated_by' => $userId,
        ));

        if ($movementType === 'Adjustment' && $this->tableExists('finance_inv_adjustments')) {
            $adjNo = 'ADJ-' . $voucherNo;
            $out['adjustment'] = $this->upsert('finance_inv_adjustments', array(
                'company_id' => $companyId,
                'adjustment_no' => $adjNo,
            ), array(
                'company_id' => $companyId,
                'adjustment_no' => $adjNo,
                'adjustment_date' => $date,
                'item_name' => $itemName,
                'category' => 'Raw Material',
                'warehouse' => 'Main Warehouse',
                'reason' => (string) ($voucher['narration'] ?? 'Inventory adjustment voucher'),
                'qty_change' => $qty,
                'value_change' => $amount,
                'quantity' => $qty,
                'value_amount' => $amount,
                'approval_status' => 'Approved',
                'status' => 'Posted',
                'notes' => 'Synced from voucher ' . $voucherNo,
                'voucher_id' => (int) ($voucher['id'] ?? 0),
                'voucher_no' => $voucherNo,
                'created_at' => $now,
                'updated_at' => $now,
            ));
        }

        if (in_array($movementType, array('GRN Inward', 'Return Inward', 'Adjustment'), true)
            && $this->tableExists('finance_inv_stock_valuations')) {
            $out['valuation'] = $this->upsert('finance_inv_stock_valuations', array(
                'company_id' => $companyId,
                'item_code' => $itemCode,
                'warehouse' => 'Main Warehouse',
                'valuation_date' => $date,
            ), array(
                'company_id' => $companyId,
                'item_code' => $itemCode,
                'item_name' => $itemName,
                'category' => 'Raw Material',
                'warehouse' => 'Main Warehouse',
                'valuation_date' => $date,
                'quantity' => $qty,
                'unit_cost' => $unitCost,
                'stock_value' => $amount,
                'status' => 'Available',
                'voucher_id' => (int) ($voucher['id'] ?? 0),
                'voucher_no' => $voucherNo,
                'created_at' => $now,
                'updated_at' => $now,
            ));
        }

        if ($this->tableExists('finance_inv_warehouse_stock')) {
            $out['warehouse_stock'] = $this->upsert('finance_inv_warehouse_stock', array(
                'company_id' => $companyId,
                'item_code' => $itemCode,
                'warehouse' => 'Main Warehouse',
            ), array(
                'company_id' => $companyId,
                'stock_date' => $date,
                'warehouse' => 'Main Warehouse',
                'item_code' => $itemCode,
                'item_name' => $itemName,
                'category' => 'Raw Material',
                'available_qty' => $qty,
                'reserved_qty' => 0,
                'reorder_level' => 0,
                'stock_value' => $amount,
                'status' => 'Available',
                'updated_at' => $now,
                'created_at' => $now,
            ));
        }

        return $out;
    }

    /**
     * Reflect posted payroll / salary vouchers into finance_payroll_* registers.
     *
     * @return array<string,mixed>
     */
    protected function syncPayrollFinance(array $voucher, array $profile, $userId)
    {
        $companyId = (int) ($voucher['company_id'] ?? 0);
        $voucherNo = $this->voucherNo($voucher);
        $referenceNo = $this->referenceNo($voucher);
        $date = $this->voucherDate($voucher);
        $amount = $this->money($profile['total'] ?? 0);
        $now = date('Y-m-d H:i:s');
        $month = date('Y-m', strtotime($date));
        $text = strtolower(
            (string) ($voucher['voucher_type'] ?? '') . ' ' .
            (string) ($voucher['source_type'] ?? '') . ' ' .
            (string) ($voucher['source_module'] ?? '') . ' ' .
            (string) ($voucher['narration'] ?? '')
        );

        $out = array();
        $journalNo = 'PJ-' . $voucherNo;
        $accountName = 'Salary Expense';
        if (strpos($text, 'pf') !== false) {
            $accountName = 'PF Payable';
        } elseif (strpos($text, 'esi') !== false) {
            $accountName = 'ESI Payable';
        } elseif (strpos($text, 'tds') !== false) {
            $accountName = 'TDS Payable';
        } elseif (strpos($text, 'payable') !== false) {
            $accountName = 'Salary Payable';
        }

        $out['journal'] = $this->upsert('finance_payroll_journals', array(
            'company_id' => $companyId,
            'journal_no' => $journalNo,
        ), array(
            'company_id' => $companyId,
            'journal_no' => $journalNo,
            'journal_date' => $date,
            'payroll_month' => $month,
            'branch_name' => 'Head Office',
            'account_name' => $accountName,
            'dr_cr' => $profile['bank_credit'] > 0 || $profile['payable_debit'] > 0 ? 'CR' : 'DR',
            'amount' => $amount,
            'reference_no' => $referenceNo !== '' ? $referenceNo : $voucherNo,
            'status' => 'Posted',
            'voucher_id' => (int) ($voucher['id'] ?? 0),
            'voucher_no' => $voucherNo,
            'created_at' => $now,
            'updated_at' => $now,
        ));

        if ((strpos($text, 'disbursement') !== false || strpos($text, 'payment') !== false || $profile['is_payment'])
            && $this->tableExists('finance_payroll_disbursements')) {
            $payNo = 'PAY-' . $voucherNo;
            $out['disbursement'] = $this->upsert('finance_payroll_disbursements', array(
                'company_id' => $companyId,
                'payment_no' => $payNo,
            ), array(
                'company_id' => $companyId,
                'payment_no' => $payNo,
                'payment_date' => $date,
                'payroll_month' => $month,
                'branch_name' => 'Head Office',
                'employee_count' => 0,
                'amount' => $amount,
                'verified_amount' => $amount,
                'variance_amount' => 0,
                'status' => 'Paid',
                'voucher_id' => (int) ($voucher['id'] ?? 0),
                'voucher_no' => $voucherNo,
                'reference_no' => $referenceNo !== '' ? $referenceNo : $voucherNo,
                'created_at' => $now,
                'updated_at' => $now,
            ));
        }

        if ($this->tableExists('finance_payroll_syncs')) {
            $syncNo = 'SYNC-' . $voucherNo;
            $out['sync'] = $this->upsert('finance_payroll_syncs', array(
                'company_id' => $companyId,
                'sync_no' => $syncNo,
            ), array(
                'company_id' => $companyId,
                'sync_no' => $syncNo,
                'sync_date' => $date,
                'payroll_month' => $month,
                'branch_name' => 'Head Office',
                'source_system' => 'voucher',
                'erp_request_no' => $referenceNo,
                'erp_status' => 'Posted',
                'employee_count' => 0,
                'amount' => $amount,
                'status' => 'Synced',
                'remarks' => 'Synced from posted Finance voucher ' . $voucherNo,
                'voucher_id' => (int) ($voucher['id'] ?? 0),
                'voucher_no' => $voucherNo,
                'created_at' => $now,
                'updated_at' => $now,
            ));
        }

        return $out;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    protected function loadVoucherItemLines($voucherId)
    {
        $voucherId = (int) $voucherId;
        if ($voucherId <= 0) {
            return array();
        }
        foreach (array('finance_voucher_item_lines', 'finance_voucher_items') as $table) {
            if (!$this->tableExists($table)) {
                continue;
            }
            $builder = $this->db->table($table)->where('voucher_id', $voucherId);
            if (isset($this->fields($table)['deleted_at'])) {
                $builder->where('deleted_at', null);
            }
            $rows = $builder->orderBy('id', 'ASC')->get()->getResultArray();
            if (!empty($rows)) {
                return $rows;
            }
        }
        return array();
    }

    protected function syncAccountsPayableInvoice(array $voucher, array $profile, $userId)
    {
        $companyId = (int) ($voucher['company_id'] ?? 0);
        $voucherNo = $this->voucherNo($voucher);
        $referenceNo = $this->referenceNo($voucher);
        $vendor = $this->partyName($voucher, 'Vendor');
        $amount = $this->money($profile['purchase_amount'] ?? $profile['total']);
        $tax = $this->money($profile['tax_amount'] ?? 0);
        $subtotal = max(0, $this->money($amount - $tax));
        $date = $this->voucherDate($voucher);
        $dueDate = $this->dueDate($voucher, 30);
        $now = date('Y-m-d H:i:s');

        $invoiceNo = $referenceNo !== '' ? $referenceNo : $voucherNo;
        $dueDays = max(0, (int) floor((strtotime($dueDate) - strtotime($date)) / 86400));
        $base = array(
            'company_id' => $companyId,
            'branch_id' => $this->branchId($voucher),
            'invoice_number' => $invoiceNo,
            'vendor_name' => $vendor,
            'invoice_date' => $date,
            'due_date' => $dueDate,
            'currency' => 'INR',
            'subtotal_amount' => $subtotal,
            'tax_amount' => $tax,
            'total_amount' => $amount,
            'paid_amount' => 0.0,
            'balance_due' => $amount,
            'due_days' => $dueDays,
            'aging_bucket' => $this->agingBucket($date, $dueDate),
            'approval_status' => 'Approved',
            'invoice_status' => 'Open',
            'payable_status' => 'Open',
            'priority' => 'Normal',
            'notes' => 'Auto-synced from posted voucher ' . $voucherNo,
            'source_module' => (string) ($voucher['source_module'] ?? 'finance'),
            'source_type' => (string) ($voucher['source_type'] ?? 'voucher'),
            'source_id' => isset($voucher['source_id']) && $voucher['source_id'] !== '' ? (int) $voucher['source_id'] : null,
            'source_voucher_id' => (int) ($voucher['id'] ?? 0),
            'source_voucher_no' => $voucherNo,
            'created_by' => $this->nullableInt($userId),
            'updated_by' => $this->nullableInt($userId),
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => null,
        );

        $out = array();
        if ($this->tableExists('finance_ap_payables')) {
            $payable = $base;
            $payable['invoice_number'] = $invoiceNo;
            $out['payable'] = $this->upsert('finance_ap_payables', array('company_id' => $companyId, 'invoice_number' => $invoiceNo), $payable);
        }

        if ($this->tableExists('finance_ap_purchase_invoices')) {
            $invoice = $base;
            $invoice['po_reference'] = (string) ($voucher['source_ref_no'] ?? $voucher['reference_no'] ?? '');
            $out['purchase_invoice'] = $this->upsert('finance_ap_purchase_invoices', array('company_id' => $companyId, 'invoice_number' => $invoiceNo), $invoice);
        }

        return $out;
    }

    protected function syncAccountsPayablePayment(array $voucher, array $profile, $userId)
    {
        $companyId = (int) ($voucher['company_id'] ?? 0);
        $voucherNo = $this->voucherNo($voucher);
        $referenceNo = $this->referenceNo($voucher);
        $vendor = $this->partyName($voucher, 'Vendor');
        $amount = $this->money($profile['payment_amount'] ?? $profile['total']);
        $date = $this->voucherDate($voucher);
        $now = date('Y-m-d H:i:s');

        $out = array();
        if ($this->tableExists('finance_ap_vendor_payments')) {
            $payment = array(
                'company_id' => $companyId,
                'branch_id' => $this->branchId($voucher),
                'payment_number' => $voucherNo,
                'payment_date' => $date,
                'vendor_name' => $vendor,
                'payment_method' => (string) ($voucher['payment_mode'] ?? 'Bank Transfer'),
                'bank_account' => $this->cashBankAccountName($profile),
                'invoice_reference' => $referenceNo,
                'amount' => $amount,
                'reference_number' => $referenceNo !== '' ? $referenceNo : $voucherNo,
                'approval_status' => 'Approved',
                'payment_status' => 'Paid',
                'priority' => 'Normal',
                'notes' => 'Auto-synced from posted voucher ' . $voucherNo,
                'source_voucher_id' => (int) ($voucher['id'] ?? 0),
                'source_voucher_no' => $voucherNo,
                'created_by' => $this->nullableInt($userId),
                'updated_by' => $this->nullableInt($userId),
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            );
            $out['payment'] = $this->upsert('finance_ap_vendor_payments', array('company_id' => $companyId, 'payment_number' => $voucherNo), $payment);
        }

        $sourceModule = strtolower((string) ($voucher['source_module'] ?? ''));
        if ($sourceModule === 'accounting-workspace') {
            $out['applied'] = array('skipped' => true, 'message' => 'Workspace bill-wise allocation owns outstanding updates.');
        } else {
            $out['applied'] = $this->applyApPayment($companyId, $referenceNo, $amount);
        }
        return $out;
    }

    protected function syncAccountsReceivableInvoice(array $voucher, array $profile, $userId)
    {
        $companyId = (int) ($voucher['company_id'] ?? 0);
        $voucherNo = $this->voucherNo($voucher);
        $referenceNo = $this->referenceNo($voucher);
        $customer = $this->partyName($voucher, 'Customer');
        $amount = $this->money($profile['sales_amount'] ?? $profile['total']);
        $tax = $this->money($profile['tax_amount'] ?? 0);
        $subtotal = max(0, $this->money($amount - $tax));
        $date = $this->voucherDate($voucher);
        $dueDate = $this->dueDate($voucher, 30);
        $invoiceNo = $referenceNo !== '' ? $referenceNo : $voucherNo;
        $now = date('Y-m-d H:i:s');

        $base = array(
            'company_id' => $companyId,
            'branch_id' => $this->branchId($voucher),
            'invoice_no' => $invoiceNo,
            'invoice_number' => $invoiceNo,
            'customer_name' => $customer,
            'invoice_date' => $date,
            'due_date' => $dueDate,
            'currency_code' => 'INR',
            'subtotal_amount' => $subtotal,
            'tax_amount' => $tax,
            'total_amount' => $amount,
            'amount_received' => 0.0,
            'received_amount' => 0.0,
            'balance_due' => $amount,
            'approval_status' => 'Approved',
            'invoice_status' => 'Open',
            'receivable_status' => 'Open',
            'priority' => 'Normal',
            'notes' => 'Auto-synced from posted voucher ' . $voucherNo,
            'source_voucher_id' => (int) ($voucher['id'] ?? 0),
            'source_voucher_no' => $voucherNo,
            'created_by' => $this->nullableInt($userId),
            'updated_by' => $this->nullableInt($userId),
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => null,
        );

        $out = array();
        if ($this->tableExists('finance_ar_receivables')) {
            $out['receivable'] = $this->upsert('finance_ar_receivables', array('company_id' => $companyId, 'invoice_no' => $invoiceNo), $base);
        }
        if ($this->tableExists('finance_ar_invoices')) {
            $invoice = $base;
            $invoice['so_reference'] = (string) ($voucher['source_ref_no'] ?? $voucher['reference_no'] ?? '');
            $out['sales_invoice'] = $this->upsert('finance_ar_invoices', array('company_id' => $companyId, 'invoice_number' => $invoiceNo), $invoice);
        }
        return $out;
    }

    protected function syncAccountsReceivableReceipt(array $voucher, array $profile, $userId)
    {
        $companyId = (int) ($voucher['company_id'] ?? 0);
        $voucherNo = $this->voucherNo($voucher);
        $referenceNo = $this->referenceNo($voucher);
        $customer = $this->partyName($voucher, 'Customer');
        $amount = $this->money($profile['receipt_amount'] ?? $profile['total']);
        $date = $this->voucherDate($voucher);
        $now = date('Y-m-d H:i:s');

        $out = array();
        if ($this->tableExists('finance_ar_customer_receipts')) {
            $receipt = array(
                'company_id' => $companyId,
                'branch_id' => $this->branchId($voucher),
                'receipt_number' => $voucherNo,
                'customer_name' => $customer,
                'receipt_date' => $date,
                'receipt_method' => (string) ($voucher['payment_mode'] ?? 'Bank Transfer'),
                'bank_account' => $this->cashBankAccountName($profile),
                'amount' => $amount,
                'reference_no' => $referenceNo !== '' ? $referenceNo : $voucherNo,
                'receipt_status' => 'Received',
                'priority' => 'Normal',
                'notes' => 'Auto-synced from posted voucher ' . $voucherNo,
                'source_voucher_id' => (int) ($voucher['id'] ?? 0),
                'source_voucher_no' => $voucherNo,
                'created_by' => $this->nullableInt($userId),
                'updated_by' => $this->nullableInt($userId),
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            );
            $out['receipt'] = $this->upsert('finance_ar_customer_receipts', array('company_id' => $companyId, 'receipt_number' => $voucherNo), $receipt);
        }

        $sourceModule = strtolower((string) ($voucher['source_module'] ?? ''));
        if ($sourceModule === 'accounting-workspace') {
            $out['applied'] = array('skipped' => true, 'message' => 'Workspace bill-wise allocation owns outstanding updates.');
        } else {
            $out['applied'] = $this->applyArReceipt($companyId, $referenceNo, $amount);
        }
        return $out;
    }

    protected function syncBankingCash(array $voucher, array $profile, $userId)
    {
        $out = array('cash' => array(), 'bank' => array(), 'transfer' => array());
        $companyId = (int) ($voucher['company_id'] ?? 0);
        $voucherNo = $this->voucherNo($voucher);
        $date = $this->voucherDate($voucher);
        $now = date('Y-m-d H:i:s');
        $narration = trim((string) ($voucher['narration'] ?? 'Posted voucher ' . $voucherNo));
        $cashBankLines = $profile['cash_bank_lines'];

        foreach ($cashBankLines as $idx => $line) {
            $lineNo = (int) ($line['line_no'] ?? ($idx + 1));
            $entryNo = $voucherNo . '-' . $lineNo;
            $accountName = (string) ($line['account_name'] ?? 'Cash / Bank');
            $debit = $this->money($line['debit'] ?? 0);
            $credit = $this->money($line['credit'] ?? 0);
            $isCash = strpos(strtolower($accountName), 'cash') !== false || strpos(strtolower((string) ($line['account_code'] ?? '')), 'cash') === 0;
            $table = $isCash ? 'finance_bc_cash_book' : 'finance_bc_bank_book';
            if (!$this->tableExists($table)) {
                continue;
            }

            if ($isCash) {
                $data = array(
                    'company_id' => $companyId,
                    'branch_id' => $this->branchId($voucher),
                    'entry_no' => $entryNo,
                    'entry_date' => $date,
                    'particulars' => $narration,
                    'receipt_amount' => $debit,
                    'payment_amount' => $credit,
                    'balance_amount' => $this->money($debit - $credit),
                    'status' => 'Posted',
                    'notes' => 'Auto-synced from voucher ' . $voucherNo,
                    'source_voucher_id' => (int) ($voucher['id'] ?? 0),
                    'source_voucher_no' => $voucherNo,
                    'created_by' => $this->nullableInt($userId),
                    'updated_by' => $this->nullableInt($userId),
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                );
                $out['cash'][] = $this->upsert($table, array('company_id' => $companyId, 'entry_no' => $entryNo), $data);
            } else {
                $data = array(
                    'company_id' => $companyId,
                    'branch_id' => $this->branchId($voucher),
                    'entry_no' => $entryNo,
                    'entry_date' => $date,
                    'bank_account' => $accountName,
                    'particulars' => $narration,
                    'deposit_amount' => $debit,
                    'withdrawal_amount' => $credit,
                    'balance_amount' => $this->money($debit - $credit),
                    'status' => 'Posted',
                    'notes' => 'Auto-synced from voucher ' . $voucherNo,
                    'source_voucher_id' => (int) ($voucher['id'] ?? 0),
                    'source_voucher_no' => $voucherNo,
                    'created_by' => $this->nullableInt($userId),
                    'updated_by' => $this->nullableInt($userId),
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                );
                $out['bank'][] = $this->upsert($table, array('company_id' => $companyId, 'entry_no' => $entryNo), $data);
            }
        }

        if (strtolower((string) ($voucher['voucher_type'] ?? '')) === 'contra' && count($cashBankLines) >= 2 && $this->tableExists('finance_bc_fund_transfers')) {
            $from = '';
            $to = '';
            $amount = 0.0;
            foreach ($cashBankLines as $line) {
                if ((float) ($line['credit'] ?? 0) > 0) {
                    $from = (string) ($line['account_name'] ?? 'From Account');
                    $amount = max($amount, $this->money($line['credit'] ?? 0));
                }
                if ((float) ($line['debit'] ?? 0) > 0) {
                    $to = (string) ($line['account_name'] ?? 'To Account');
                    $amount = max($amount, $this->money($line['debit'] ?? 0));
                }
            }
            $transfer = array(
                'company_id' => $companyId,
                'branch_id' => $this->branchId($voucher),
                'transfer_no' => $voucherNo,
                'transfer_date' => $date,
                'from_account' => $from,
                'to_account' => $to,
                'amount' => $amount,
                'reference_no' => $this->referenceNo($voucher),
                'status' => 'Posted',
                'notes' => 'Auto-synced from contra voucher ' . $voucherNo,
                'source_voucher_id' => (int) ($voucher['id'] ?? 0),
                'source_voucher_no' => $voucherNo,
                'created_by' => $this->nullableInt($userId),
                'updated_by' => $this->nullableInt($userId),
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null,
            );
            $out['transfer'][] = $this->upsert('finance_bc_fund_transfers', array('company_id' => $companyId, 'transfer_no' => $voucherNo), $transfer);
        }

        return $out;
    }

    protected function applyApPayment($companyId, $referenceNo, $amount)
    {
        $referenceNo = trim((string) $referenceNo);
        $amount = $this->money($amount);
        if ($referenceNo === '' || $amount <= 0) {
            return array('updated' => false, 'reason' => 'No AP invoice reference available.');
        }

        $out = array('updated' => false, 'invoice_number' => $referenceNo);

        if ($this->tableExists('finance_ap_purchase_invoices')) {
            $builder = $this->db->table('finance_ap_purchase_invoices')
                ->where('company_id', (int) $companyId)
                ->where('invoice_number', $referenceNo);
            if (isset($this->fields('finance_ap_purchase_invoices')['deleted_at'])) {
                $builder->where('deleted_at', null);
            }
            $invoice = $builder->get()->getRowArray();
            if ($invoice) {
                $paid = $this->money(($invoice['paid_amount'] ?? 0) + $amount);
                $total = $this->money($invoice['total_amount'] ?? 0);
                $advance = $this->money($invoice['advance_adjusted'] ?? 0);
                $dn = $this->money($invoice['debit_note_adjusted'] ?? 0);
                $cn = $this->money($invoice['credit_note_adjusted'] ?? 0);
                $balance = max(0, $this->money($total - $paid - $advance - $dn - $cn));
                $status = $balance <= 0 ? 'Paid' : 'Partially Paid';
                $update = array(
                    'paid_amount' => $paid,
                    'balance_due' => $balance,
                    'invoice_status' => $status,
                    'payment_status' => $status,
                    'updated_at' => date('Y-m-d H:i:s'),
                );
                $this->safeUpdate('finance_ap_purchase_invoices', array('id' => (int) $invoice['id'], 'company_id' => (int) $companyId), $update);
                $out['purchase_invoice'] = array('updated' => true, 'paid_amount' => $paid, 'balance_due' => $balance);
            }
        }

        if (!$this->tableExists('finance_ap_payables')) {
            return array_merge($out, array('reason' => 'finance_ap_payables table missing.'));
        }

        $builder = $this->db->table('finance_ap_payables')
            ->where('company_id', (int) $companyId)
            ->where('invoice_number', $referenceNo);
        if (isset($this->fields('finance_ap_payables')['deleted_at'])) {
            $builder->where('deleted_at', null);
        }
        $row = $builder->get()->getRowArray();
        if (!$row) {
            return array_merge($out, array('reason' => 'AP payable not found for reference ' . $referenceNo . '.'));
        }

        $paid = $this->money(($row['paid_amount'] ?? 0) + $amount);
        $total = $this->money($row['total_amount'] ?? 0);
        $advance = $this->money($row['advance_adjusted'] ?? 0);
        $dn = $this->money($row['debit_note_adjusted'] ?? 0);
        $cn = $this->money($row['credit_note_adjusted'] ?? 0);
        $balance = max(0, $this->money($total - $paid - $advance - $dn - $cn));
        $status = $balance <= 0 ? 'Paid' : 'Partially Paid';
        $update = array(
            'paid_amount' => $paid,
            'balance_due' => $balance,
            'payable_status' => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        $this->safeUpdate('finance_ap_payables', array('id' => (int) $row['id'], 'company_id' => (int) $companyId), $update);
        return array_merge($out, array(
            'updated' => true,
            'invoice_number' => $referenceNo,
            'paid_amount' => $paid,
            'balance_due' => $balance,
        ));
    }

    protected function applyArReceipt($companyId, $referenceNo, $amount)
    {
        $referenceNo = trim((string) $referenceNo);
        $amount = $this->money($amount);
        if ($referenceNo === '' || $amount <= 0 || !$this->tableExists('finance_ar_receivables')) {
            return array('updated' => false, 'reason' => 'No AR invoice reference available.');
        }

        $builder = $this->db->table('finance_ar_receivables')
            ->where('company_id', (int) $companyId)
            ->where('invoice_no', $referenceNo);
        if (isset($this->fields('finance_ar_receivables')['deleted_at'])) {
            $builder->where('deleted_at', null);
        }
        $row = $builder->get()->getRowArray();
        if (!$row) {
            return array('updated' => false, 'reason' => 'AR invoice not found for reference ' . $referenceNo . '.');
        }

        $received = $this->money(($row['amount_received'] ?? 0) + $amount);
        $total = $this->money($row['total_amount'] ?? 0);
        $balance = max(0, $this->money($total - $received));
        $status = $balance <= 0 ? 'Received' : 'Partially Received';
        $update = array('amount_received' => $received, 'balance_due' => $balance, 'receivable_status' => $status, 'updated_at' => date('Y-m-d H:i:s'));
        $this->safeUpdate('finance_ar_receivables', array('id' => (int) $row['id'], 'company_id' => (int) $companyId), $update);
        return array('updated' => true, 'invoice_no' => $referenceNo, 'amount_received' => $received, 'balance_due' => $balance);
    }

    protected function ledgerAccountJoinSql()
    {
        $joins = array();
        if ($this->tableExists('finance_accounts')) {
            $joins[] = "LEFT JOIN finance_accounts fa ON fa.company_id = le.company_id AND (fa.id = le.account_id OR (le.account_code IS NOT NULL AND le.account_code <> '' AND fa.account_code = le.account_code) OR (le.account_name IS NOT NULL AND le.account_name <> '' AND fa.account_name = le.account_name))";
        }
        if ($this->tableExists('finance_gl_accounts')) {
            $joins[] = "LEFT JOIN finance_gl_accounts ga ON ga.company_id = le.company_id AND (ga.id = le.account_id OR (le.account_code IS NOT NULL AND le.account_code <> '' AND ga.account_code = le.account_code) OR (le.account_name IS NOT NULL AND le.account_name <> '' AND ga.account_name = le.account_name))";
        }
        return implode("\n", $joins);
    }

    protected function ledgerFieldExpression($field)
    {
        $parts = array();
        if ($this->tableExists('finance_accounts')) {
            $parts[] = 'fa.' . $field;
        }
        if ($this->tableExists('finance_gl_accounts')) {
            $parts[] = 'ga.' . $field;
        }
        $parts[] = 'le.' . $field;
        return 'LOWER(COALESCE(' . implode(', ', $parts) . ", ''))";
    }

    protected function ledgerAccountTypeExpression()
    {
        $typeParts = array();
        if ($this->tableExists('finance_accounts')) {
            $typeParts[] = "NULLIF(fa.account_type, '')";
        }
        if ($this->tableExists('finance_gl_accounts')) {
            $typeParts[] = "NULLIF(ga.account_type, '')";
        }
        $code = $this->ledgerFieldExpression('account_code');
        $name = $this->ledgerFieldExpression('account_name');
        $typeParts[] = "CASE
            WHEN {$code} LIKE '4%' OR {$name} LIKE '%sales%' OR {$name} LIKE '%revenue%' OR {$name} LIKE '%income%' THEN 'income'
            WHEN {$code} LIKE '5%' OR {$name} LIKE '%purchase%' OR {$name} LIKE '%expense%' OR {$name} LIKE '%cost%' OR {$name} LIKE '%salary%' OR {$name} LIKE '%depreciation%' THEN 'expense'
            WHEN {$name} LIKE '%payable%' OR {$name} LIKE '%creditor%' OR {$name} LIKE '%liability%' THEN 'liability'
            WHEN {$name} LIKE '%receivable%' OR {$name} LIKE '%debtor%' OR {$name} LIKE '%cash%' OR {$name} LIKE '%bank%' OR {$name} LIKE '%asset%' THEN 'asset'
            ELSE '' END";
        return 'LOWER(COALESCE(' . implode(', ', $typeParts) . ", ''))";
    }

    protected function ledgerEffectiveAccountIdExpression()
    {
        $parts = array('NULLIF(le.account_id, 0)');
        if ($this->tableExists('finance_accounts')) {
            $parts[] = 'fa.id';
        }
        if ($this->tableExists('finance_gl_accounts')) {
            $parts[] = 'ga.id';
        }
        return 'COALESCE(' . implode(', ', $parts) . ', 0)';
    }

    protected function inferAccountTypeFromText(array $line)
    {
        $text = $this->lineText($line);
        if (strpos($text, 'sales') !== false || strpos($text, 'revenue') !== false || strpos($text, 'income') !== false) {
            return 'income';
        }
        if (strpos($text, 'purchase') !== false || strpos($text, 'expense') !== false || strpos($text, 'cost') !== false || strpos($text, 'salary') !== false || strpos($text, 'depreciation') !== false) {
            return 'expense';
        }
        if (strpos($text, 'payable') !== false || strpos($text, 'creditor') !== false || strpos($text, 'liability') !== false) {
            return 'liability';
        }
        if (strpos($text, 'receivable') !== false || strpos($text, 'debtor') !== false || strpos($text, 'cash') !== false || strpos($text, 'bank') !== false || strpos($text, 'asset') !== false) {
            return 'asset';
        }
        return '';
    }

    protected function markVoucherSyncStatus(array $voucher, $status, array $payload)
    {
        if (!$this->tableExists('finance_vouchers')) {
            return;
        }

        $fields = $this->fields('finance_vouchers');
        $update = array('updated_at' => date('Y-m-d H:i:s'));
        if (isset($fields['module_sync_status'])) {
            $update['module_sync_status'] = (string) $status;
        }
        if (isset($fields['module_synced_at'])) {
            $update['module_synced_at'] = date('Y-m-d H:i:s');
        }
        if (isset($fields['module_sync_payload_json'])) {
            $update['module_sync_payload_json'] = json_encode($payload);
        }
        if (count($update) > 1) {
            $this->safeUpdate('finance_vouchers', array('company_id' => (int) ($voucher['company_id'] ?? 0), 'id' => (int) ($voucher['id'] ?? 0)), $update);
        }
    }

    protected function upsert($table, array $where, array $data)
    {
        if (!$this->tableExists($table)) {
            return array('success' => false, 'message' => 'Table missing: ' . $table);
        }

        $fields = $this->fields($table);
        $match = array();
        foreach ($where as $key => $value) {
            if (isset($fields[$key]) && $value !== '' && $value !== null) {
                $match[$key] = $value;
            }
        }

        $filtered = $this->filter($table, $data);
        if (empty($filtered)) {
            return array('success' => false, 'message' => 'No writable columns for ' . $table);
        }

        $existing = null;
        if (!empty($match)) {
            $builder = $this->db->table($table);
            foreach ($match as $key => $value) {
                $builder->where($key, $value);
            }
            if (isset($fields['deleted_at'])) {
                $builder->where('deleted_at', null);
            }
            $existing = $builder->orderBy('id', 'DESC')->get()->getRowArray();
        }

        if ($existing) {
            unset($filtered['created_at'], $filtered['created_by'], $filtered['deleted_at']);
            $ok = $this->db->table($table)->where('id', (int) $existing['id'])->update($filtered);
            $this->assertDbWriteOk($ok, $table . ' update');
            return array('success' => true, 'action' => 'updated', 'table' => $table, 'id' => (int) $existing['id']);
        }

        $ok = $this->db->table($table)->insert($filtered);
        $this->assertDbWriteOk($ok, $table . ' insert');
        return array('success' => true, 'action' => 'inserted', 'table' => $table, 'id' => (int) $this->db->insertID());
    }

    protected function safeInsert($table, array $data)
    {
        if (!$this->tableExists($table)) {
            return false;
        }
        $filtered = $this->filter($table, $data);
        if (empty($filtered)) {
            return false;
        }
        $ok = $this->db->table($table)->insert($filtered);
        $this->assertDbWriteOk($ok, $table . ' insert');
        return true;
    }

    protected function safeUpdate($table, array $where, array $data)
    {
        if (!$this->tableExists($table)) {
            return false;
        }
        $filtered = $this->filter($table, $data);
        if (empty($filtered)) {
            return false;
        }
        $builder = $this->db->table($table);
        foreach ($where as $key => $value) {
            $builder->where($key, $value);
        }
        $ok = $builder->update($filtered);
        $this->assertDbWriteOk($ok, $table . ' update');
        return true;
    }

    protected function filter($table, array $data)
    {
        $fields = $this->fields($table);
        $filtered = array();
        foreach ($data as $key => $value) {
            if (isset($fields[$key])) {
                $filtered[$key] = $value;
            }
        }
        return $filtered;
    }

    protected function fields($table)
    {
        $table = (string) $table;
        if (!isset($this->fieldCache[$table])) {
            $map = array();
            try {
                foreach ($this->db->getFieldNames($table) as $field) {
                    $map[(string) $field] = true;
                }
            } catch (\Throwable $e) {
                $map = array();
            }
            $this->fieldCache[$table] = $map;
        }
        return $this->fieldCache[$table];
    }

    protected function tableExists($table)
    {
        try {
            return $this->db->tableExists((string) $table);
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function assertDbWriteOk($ok, $action)
    {
        $error = $this->db->error();
        if ($ok === false || !empty($error['code'])) {
            throw new \RuntimeException($action . ' failed. MySQL #' . ($error['code'] ?? 0) . ': ' . ($error['message'] ?? 'Unknown database error'));
        }
    }

    protected function isPayableLine(array $line)
    {
        $text = $this->lineText($line);
        if (strpos($text, 'salary payable') !== false || strpos($text, 'gst') !== false || strpos($text, 'tds') !== false || strpos($text, 'tax') !== false) {
            return false;
        }
        return strpos($text, 'payable') !== false || strpos($text, 'creditor') !== false || strpos($text, 'vendor') !== false || strpos($text, 'supplier') !== false || strpos($text, 'sundry creditors') !== false;
    }

    protected function isReceivableLine(array $line)
    {
        $text = $this->lineText($line);
        return strpos($text, 'receivable') !== false || strpos($text, 'debtor') !== false || strpos($text, 'customer') !== false || strpos($text, 'sundry debtors') !== false;
    }

    protected function isBankCashLine(array $line)
    {
        $text = $this->lineText($line);
        return strpos($text, 'cash') !== false || strpos($text, 'bank') !== false || strpos($text, 'hdfc') !== false || strpos($text, 'icici') !== false || strpos($text, 'sbi') !== false || strpos($text, 'current account') !== false || strpos($text, 'upi') !== false;
    }

    protected function isTaxLine(array $line)
    {
        $text = $this->lineText($line);
        return strpos($text, 'gst') !== false || strpos($text, 'cgst') !== false || strpos($text, 'sgst') !== false || strpos($text, 'igst') !== false || strpos($text, 'tds') !== false || strpos($text, 'tax') !== false;
    }

    protected function lineText(array $line)
    {
        return strtolower(trim((string) ($line['account_code'] ?? '') . ' ' . (string) ($line['account_name'] ?? '') . ' ' . (string) ($line['description'] ?? '') . ' ' . (string) ($line['line_narration'] ?? '') . ' ' . (string) ($line['account_type'] ?? '') . ' ' . (string) ($line['parent_account'] ?? '')));
    }

    protected function cashBankAccountName(array $profile)
    {
        if (!empty($profile['cash_bank_lines'][0]['account_name'])) {
            return (string) $profile['cash_bank_lines'][0]['account_name'];
        }
        return 'Cash / Bank';
    }

    protected function voucherNo(array $voucher)
    {
        return trim((string) ($voucher['voucher_no'] ?? ('VCH-' . (int) ($voucher['id'] ?? 0))));
    }

    protected function referenceNo(array $voucher)
    {
        return trim((string) ($voucher['reference_no'] ?? ''));
    }

    protected function partyName(array $voucher, $fallback)
    {
        $party = trim((string) ($voucher['party_name'] ?? ''));
        return $party !== '' ? $party : (string) $fallback;
    }

    protected function voucherDate(array $voucher)
    {
        $date = (string) ($voucher['voucher_date'] ?? date('Y-m-d'));
        return strtotime($date) !== false ? date('Y-m-d', strtotime($date)) : date('Y-m-d');
    }

    protected function dueDate(array $voucher, $days)
    {
        $date = $this->voucherDate($voucher);
        return date('Y-m-d', strtotime($date . ' +' . (int) $days . ' days'));
    }

    protected function agingBucket($invoiceDate, $dueDate)
    {
        $due = strtotime((string) $dueDate);
        if ($due === false) {
            return 'Current';
        }
        $days = (int) floor((time() - $due) / 86400);
        if ($days <= 0) {
            return 'Current';
        }
        if ($days <= 30) {
            return '1-30 Days';
        }
        if ($days <= 60) {
            return '31-60 Days';
        }
        if ($days <= 90) {
            return '61-90 Days';
        }
        return '90+ Days';
    }

    protected function branchId(array $voucher)
    {
        return isset($voucher['branch_id']) && $voucher['branch_id'] !== '' ? (int) $voucher['branch_id'] : null;
    }

    protected function fiscalYear($date)
    {
        $timestamp = strtotime((string) $date);
        if ($timestamp === false) {
            $timestamp = time();
        }
        $year = (int) date('Y', $timestamp);
        $month = (int) date('m', $timestamp);
        return $month >= 4 ? $year . '-' . ($year + 1) : ($year - 1) . '-' . $year;
    }

    protected function netImpact($accountType, $debit, $credit)
    {
        $accountType = strtolower((string) $accountType);
        if ($accountType === 'asset' || $accountType === 'expense') {
            return $this->money($debit - $credit);
        }
        if ($accountType === 'liability' || $accountType === 'equity' || $accountType === 'income' || $accountType === 'revenue') {
            return $this->money($credit - $debit);
        }
        return $this->money($debit - $credit);
    }

    protected function nullableInt($value)
    {
        return $value !== null && $value !== '' ? (int) $value : null;
    }

    protected function money($value)
    {
        return round((float) $value, 2);
    }
}
