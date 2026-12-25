<?php

namespace App\Models\finance;

class FinanceVouchersModel
{
    protected $db;
    protected $fieldCache = array();

    public function __construct($db = null)
    {
        if ($db !== null) {
            $this->db = $db;
        } else {
            try {
                if (class_exists('\\Config\\Finance_Database')) {
                    $this->db = \Config\Finance_Database::ci();
                }
            } catch (\Throwable $e) {
                $this->db = null;
            }

            if (!$this->db) {
                try {
                    $this->db = \Config\Database::connect('finance');
                } catch (\Throwable $e) {
                    $this->db = \Config\Database::connect();
                }
            }
        }

        if ($this->db) {
            $this->ensureVoucherInfrastructure();
        }
    }

    /**
     * Additive schema fixes so standalone voucher types / approve workflow work.
     */
    public function ensureVoucherInfrastructure()
    {
        static $done = false;
        if ($done || !$this->db) {
            return;
        }
        $done = true;

        try {
            if ($this->tableExists('finance_voucher_series')) {
                $this->db->query("ALTER TABLE `finance_voucher_series` MODIFY COLUMN `voucher_type` VARCHAR(40) NOT NULL");
                // Repair rows truncated by the old narrow ENUM (e.g. purchase → '').
                $this->db->query("UPDATE finance_voucher_series SET voucher_type = 'purchase', updated_at = NOW() WHERE company_id > 0 AND (voucher_type = '' OR voucher_type IS NULL) AND UPPER(prefix) = 'PUR'");
                $this->db->query("UPDATE finance_voucher_series SET voucher_type = 'sales', updated_at = NOW() WHERE company_id > 0 AND (voucher_type = '' OR voucher_type IS NULL) AND UPPER(prefix) = 'SAL'");
                $this->db->query("UPDATE finance_voucher_series SET voucher_type = 'debit_note', updated_at = NOW() WHERE company_id > 0 AND (voucher_type = '' OR voucher_type IS NULL) AND UPPER(prefix) = 'DN'");
                $this->db->query("UPDATE finance_voucher_series SET voucher_type = 'credit_note', updated_at = NOW() WHERE company_id > 0 AND (voucher_type = '' OR voucher_type IS NULL) AND UPPER(prefix) = 'CN'");
                $this->db->query("UPDATE finance_voucher_series SET voucher_type = 'opening', updated_at = NOW() WHERE company_id > 0 AND (voucher_type = '' OR voucher_type IS NULL) AND UPPER(prefix) = 'OPN'");
                $this->db->query("UPDATE finance_voucher_series SET voucher_type = 'adjustment', updated_at = NOW() WHERE company_id > 0 AND (voucher_type = '' OR voucher_type IS NULL) AND UPPER(prefix) = 'ADJ'");
                $this->db->query("DELETE FROM finance_voucher_series WHERE voucher_type = '' OR voucher_type IS NULL");
            }
        } catch (\Throwable $e) {
            // Non-fatal.
        }

        try {
            if ($this->tableExists('finance_vouchers')) {
                $this->db->query("ALTER TABLE `finance_vouchers` MODIFY COLUMN `status` ENUM('draft','pending_approval','approved','posted','cancelled','reversed','rejected') NOT NULL DEFAULT 'draft'");
                // Widen voucher_type so purchase/sales/DN/CN/opening/adjustment are stored correctly (not coerced to journal).
                $this->db->query("ALTER TABLE `finance_vouchers` MODIFY COLUMN `voucher_type` VARCHAR(40) NOT NULL");
            }
        } catch (\Throwable $e) {
            // Non-fatal.
        }

        $voucherCols = array(
            'bank_reference' => "ALTER TABLE `finance_vouchers` ADD COLUMN `bank_reference` VARCHAR(120) NULL DEFAULT NULL AFTER `reference_no`",
            'fiscal_year' => "ALTER TABLE `finance_vouchers` ADD COLUMN `fiscal_year` VARCHAR(20) NULL DEFAULT NULL AFTER `voucher_date`",
            'brand_id' => "ALTER TABLE `finance_vouchers` ADD COLUMN `brand_id` INT UNSIGNED NULL DEFAULT NULL AFTER `branch_id`",
            'decision_note' => "ALTER TABLE `finance_vouchers` ADD COLUMN `decision_note` VARCHAR(255) NULL DEFAULT NULL AFTER `approved_by`",
            'party_id' => "ALTER TABLE `finance_vouchers` ADD COLUMN `party_id` INT UNSIGNED NULL DEFAULT NULL AFTER `party_name`",
            'idempotency_key' => "ALTER TABLE `finance_vouchers` ADD COLUMN `idempotency_key` VARCHAR(190) NULL DEFAULT NULL AFTER `source_id`",
            'entry_mode' => "ALTER TABLE `finance_vouchers` ADD COLUMN `entry_mode` VARCHAR(20) NULL DEFAULT 'accounting' AFTER `voucher_type`",
            'po_reference' => "ALTER TABLE `finance_vouchers` ADD COLUMN `po_reference` VARCHAR(120) NULL DEFAULT NULL AFTER `reference_no`",
            'po_id' => "ALTER TABLE `finance_vouchers` ADD COLUMN `po_id` INT UNSIGNED NULL DEFAULT NULL AFTER `po_reference`",
            'grn_reference' => "ALTER TABLE `finance_vouchers` ADD COLUMN `grn_reference` VARCHAR(120) NULL DEFAULT NULL AFTER `po_id`",
            'po_total_amount' => "ALTER TABLE `finance_vouchers` ADD COLUMN `po_total_amount` DECIMAL(15,2) NULL DEFAULT NULL AFTER `grn_reference`",
            'three_way_match_json' => "ALTER TABLE `finance_vouchers` ADD COLUMN `three_way_match_json` LONGTEXT NULL AFTER `po_total_amount`",
        );
        foreach ($voucherCols as $col => $sql) {
            try {
                if ($this->tableExists('finance_vouchers') && !$this->db->fieldExists($col, 'finance_vouchers')) {
                    $this->db->query($sql);
                }
            } catch (\Throwable $e) {
                // Ignore race / exist.
            }
        }

        try {
            if ($this->tableExists('finance_vouchers') && $this->db->fieldExists('idempotency_key', 'finance_vouchers')) {
                $idx = $this->db->query("SHOW INDEX FROM `finance_vouchers` WHERE Key_name = 'uq_fin_vouchers_idempotency'")->getResultArray();
                if (empty($idx)) {
                    $this->db->query("CREATE UNIQUE INDEX `uq_fin_vouchers_idempotency` ON `finance_vouchers` (`company_id`, `idempotency_key`)");
                }
            }
        } catch (\Throwable $e) {
            // Unique index optional if duplicates already exist with NULL keys (MySQL allows multiple NULLs).
        }

        $lineCols = array(
            'cost_centre' => "ALTER TABLE `finance_voucher_lines` ADD COLUMN `cost_centre` VARCHAR(80) NULL DEFAULT NULL AFTER `description`",
            'department' => "ALTER TABLE `finance_voucher_lines` ADD COLUMN `department` VARCHAR(80) NULL DEFAULT NULL AFTER `cost_centre`",
            'project_code' => "ALTER TABLE `finance_voucher_lines` ADD COLUMN `project_code` VARCHAR(80) NULL DEFAULT NULL AFTER `department`",
        );
        foreach ($lineCols as $col => $sql) {
            try {
                if ($this->tableExists('finance_voucher_lines') && !$this->db->fieldExists($col, 'finance_voucher_lines')) {
                    $this->db->query($sql);
                }
            } catch (\Throwable $e) {
                // Ignore.
            }
        }

        try {
            $itemModel = new FinanceVoucherItemLineModel();
            $itemModel->ensureTables();
        } catch (\Throwable $e) {
            // Non-fatal.
        }

        if (method_exists($this->db, 'resetDataCache')) {
            $this->db->resetDataCache();
        }
        $this->fieldCache = array();
    }

    public function getAccounts($companyId)
    {
        $companyId = (int) $companyId;

        /*
         * Voucher posting must use the same Chart of Accounts that General Ledger uses.
         * Earlier code preferred finance_accounts when that legacy table existed, so vouchers
         * could miss ledgers created in Finance -> General Ledger -> Chart of Accounts.
         * Canonical source now is finance_gl_accounts. Legacy tables are only fallbacks.
         */
        $accounts = array();
        $seen = array();

        if ($this->tableExists('finance_gl_accounts')) {
            $builder = $this->db->table('finance_gl_accounts')
                ->select('id, account_code, account_name, account_type, parent_account')
                ->where('company_id', $companyId);

            $fields = $this->tableFields('finance_gl_accounts');
            if (isset($fields['status'])) {
                $builder->where('status', 'active');
            }
            if (isset($fields['deleted_at'])) {
                $builder->where('deleted_at', null);
            }

            $rows = $builder->orderBy('account_name', 'ASC')->get()->getResultArray();
            foreach ($rows as $row) {
                $key = $this->accountDedupeKey($row);
                if ($key === '' || isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $accounts[] = $this->formatVoucherAccountRow($row, 'gl');
            }
        }

        if (!empty($accounts)) {
            return $accounts;
        }

        if ($this->tableExists('finance_accounts')) {
            $builder = $this->db->table('finance_accounts')
                ->select('id, account_code, account_name, account_type')
                ->where('company_id', $companyId);

            $fields = $this->tableFields('finance_accounts');
            if (isset($fields['is_active'])) {
                $builder->where('is_active', 1);
            }

            $rows = $builder->orderBy('account_name', 'ASC')->get()->getResultArray();
            foreach ($rows as $row) {
                $key = $this->accountDedupeKey($row);
                if ($key === '' || isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $accounts[] = $this->formatVoucherAccountRow($row, 'legacy');
            }

            if (!empty($accounts)) {
                return $accounts;
            }
        }

        if ($this->tableExists('finance_voucher_accounts')) {
            $builder = $this->db->table('finance_voucher_accounts')
                ->select('id, account_code, account_name, account_type, is_cash_bank')
                ->where('company_id', $companyId);

            $fields = $this->tableFields('finance_voucher_accounts');
            if (isset($fields['is_active'])) {
                $builder->where('is_active', 1);
            }

            $rows = $builder
                ->orderBy('is_cash_bank', 'DESC')
                ->orderBy('account_name', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $key = $this->accountDedupeKey($row);
                if ($key === '' || isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $accounts[] = $this->formatVoucherAccountRow($row, 'voucher_legacy');
            }
        }

        return $accounts;
    }

    protected function accountDedupeKey(array $row)
    {
        $code = strtolower(trim((string) ($row['account_code'] ?? '')));
        $name = strtolower(trim((string) ($row['account_name'] ?? '')));

        if ($code !== '') {
            return 'code:' . $code;
        }

        if ($name !== '') {
            return 'name:' . $name;
        }

        return '';
    }

    protected function formatVoucherAccountRow(array $row, $source)
    {
        $name = strtolower((string) ($row['account_name'] ?? ''));
        $type = strtolower((string) ($row['account_type'] ?? ''));
        $group = strtolower((string) ($row['parent_account'] ?? ''));
        $isCashBank = 0;

        if ($type === 'bank' || $type === 'cash' || $type === 'cash_bank') {
            $isCashBank = 1;
        } elseif (strpos($name, 'bank') !== false || strpos($name, 'cash') !== false) {
            $isCashBank = 1;
        } elseif (strpos($group, 'bank') !== false || strpos($group, 'cash') !== false) {
            $isCashBank = 1;
        }

        return array(
            'id' => isset($row['id']) ? (int) $row['id'] : 0,
            'account_code' => (string) ($row['account_code'] ?? ''),
            'account_name' => (string) ($row['account_name'] ?? ''),
            'account_type' => (string) ($row['account_type'] ?? ''),
            'parent_account' => (string) ($row['parent_account'] ?? ''),
            'is_cash_bank' => $isCashBank,
            'source' => (string) $source,
        );
    }

    public function getVouchers($companyId, $type)
    {
        $type = $this->normalizeVoucherType($type);

        $builder = $this->db->table('finance_vouchers')
            ->where('company_id', (int) $companyId);

        if ($type !== 'all') {
            $builder->where('voucher_type', $type);
        }

        $fields = $this->tableFields('finance_vouchers');
        if (in_array('deleted_at', $fields, true)) {
            $builder->where('deleted_at', null);
        }

        return $builder
            ->orderBy('voucher_date', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function getVoucherWithLines($companyId, $id)
    {
        $voucher = $this->db->table('finance_vouchers')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $id)
            ->get()
            ->getRowArray();

        if (!$voucher) {
            return null;
        }

        $voucher['lines'] = $this->db->table('finance_voucher_lines')
            ->where('voucher_id', (int) $id)
            ->orderBy('line_no', 'ASC')
            ->get()
            ->getResultArray();

        $voucher['item_lines'] = array();
        if ($this->tableExists('finance_voucher_item_lines')) {
            $voucher['item_lines'] = $this->db->table('finance_voucher_item_lines')
                ->where('company_id', (int) $companyId)
                ->where('voucher_id', (int) $id)
                ->orderBy('line_no', 'ASC')
                ->get()
                ->getResultArray();
        }

        return $voucher;
    }

    public function getVoucherDetail(int $companyId, int $id): array
    {
        $voucher = $this->getVoucherWithLines($companyId, $id);
        if (!$voucher) {
            return array('success' => false, 'message' => 'Voucher not found.');
        }

        $ledgerEntries = array();
        $ledgerCount = 0;
        $glDebit = 0.0;
        $glCredit = 0.0;

        if ($this->tableExists('finance_gl_ledger_entries')) {
            $rows = $this->db->table('finance_gl_ledger_entries')
                ->where('company_id', $companyId)
                ->where('voucher_id', $id)
                ->where('deleted_at', null)
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();

            $ledgerCount = count($rows);
            foreach ($rows as $row) {
                $glDebit += (float) ($row['debit'] ?? 0);
                $glCredit += (float) ($row['credit'] ?? 0);
                $ledgerEntries[] = array(
                    'Date' => (string) ($row['ledger_date'] ?? ''),
                    'Account Code' => (string) ($row['account_code'] ?? ''),
                    'Account Name' => (string) ($row['account_name'] ?? ''),
                    'Particulars' => (string) ($row['particulars'] ?? ''),
                    'Debit' => round((float) ($row['debit'] ?? 0), 2),
                    'Credit' => round((float) ($row['credit'] ?? 0), 2),
                    'Status' => ucfirst((string) ($row['status'] ?? 'posted')),
                );
            }
        }

        $vDebit = (float) ($voucher['total_debit'] ?? 0);
        $vCredit = (float) ($voucher['total_credit'] ?? 0);
        $status = strtolower((string) ($voucher['status'] ?? 'draft'));
        $postingMatch = 'Draft / Not Posted';
        if ($status === 'posted') {
            $postingMatch = (round($vDebit, 2) === round($glDebit, 2) && round($vCredit, 2) === round($glCredit, 2)) ? 'Matched' : 'Not Matched';
        }

        $lineRows = array();
        foreach ($voucher['lines'] as $line) {
            $lineRows[] = array(
                'Line' => (string) ($line['line_no'] ?? ''),
                'Account' => trim((string) ($line['account_code'] ?? '') . ' ' . (string) ($line['account_name'] ?? '')),
                'Description' => (string) ($line['description'] ?? ''),
                'Debit' => round((float) ($line['debit'] ?? 0), 2),
                'Credit' => round((float) ($line['credit'] ?? 0), 2),
            );
        }

        $createdAt = substr((string) ($voucher['created_at'] ?? ''), 0, 19);
        $postedAt = substr((string) ($voucher['posted_at'] ?? ''), 0, 19);

        $result = array(
            'success' => true,
            'detail' => array(
                'type' => 'voucher',
                'title' => (string) ($voucher['voucher_no'] ?? ('Voucher #' . $id)),
                'subtitle' => ucfirst((string) ($voucher['voucher_type'] ?? 'voucher')) . ' • ' . ucfirst($status),
                'meta' => array(
                    array('label' => 'Voucher No', 'value' => (string) ($voucher['voucher_no'] ?? '')),
                    array('label' => 'Date', 'value' => (string) ($voucher['voucher_date'] ?? '')),
                    array('label' => 'Party', 'value' => (string) ($voucher['party_name'] ?? '')),
                    array('label' => 'Reference', 'value' => (string) ($voucher['reference_no'] ?? '')),
                    array('label' => 'Payment Mode', 'value' => (string) ($voucher['payment_mode'] ?? '')),
                    array('label' => 'Total Debit', 'value' => '₹' . number_format($vDebit, 2)),
                    array('label' => 'Total Credit', 'value' => '₹' . number_format($vCredit, 2)),
                    array('label' => 'Narration', 'value' => (string) ($voucher['narration'] ?? '')),
                    array('label' => 'Status', 'value' => ucfirst($status)),
                ),
                'counts' => array(
                    array('label' => 'Voucher Lines', 'value' => (string) count($lineRows)),
                    array('label' => 'GL Ledger Rows', 'value' => (string) $ledgerCount),
                    array('label' => 'GL Match', 'value' => $postingMatch),
                ),
                'creation_flow' => array(
                    array('step' => 1, 'label' => 'Voucher Created', 'detail' => 'Saved in finance_vouchers as ' . ucfirst($status) . '.', 'status' => 'done', 'at' => $createdAt !== '' ? $createdAt : 'Created'),
                    array('step' => 2, 'label' => 'Lines Added', 'detail' => count($lineRows) . ' debit/credit line(s) in finance_voucher_lines.', 'status' => count($lineRows) > 0 ? 'done' : 'pending', 'at' => count($lineRows) > 0 ? 'Ready' : 'Missing'),
                    array('step' => 3, 'label' => 'Voucher Posted', 'detail' => $status === 'posted' ? 'Approved and marked posted.' : 'Still pending posting.', 'status' => $status === 'posted' ? 'done' : 'pending', 'at' => $postedAt !== '' ? $postedAt : 'Not posted'),
                    array('step' => 4, 'label' => 'GL Ledger Generated', 'detail' => $ledgerCount . ' row(s) in finance_gl_ledger_entries.', 'status' => $ledgerCount > 0 ? 'done' : ($status === 'posted' ? 'warning' : 'pending'), 'at' => $postingMatch),
                ),
                'voucher_lines' => $lineRows,
                'ledger_entries' => $ledgerEntries,
                'voucher_line_columns' => array('Line', 'Account', 'Description', 'Debit', 'Credit'),
                'ledger_columns' => array('Date', 'Account Code', 'Account Name', 'Particulars', 'Debit', 'Credit', 'Status'),
                'voucher_id' => $id,
                'voucher_type' => strtolower((string) ($voucher['voucher_type'] ?? 'payment')),
                'ledger_entry_id' => $ledgerCount > 0 ? (int) ($rows[0]['id'] ?? 0) : 0,
            ),
        );

        $itemLineRows = array();
        foreach ((array) ($voucher['item_lines'] ?? array()) as $itemLine) {
            $itemLineRows[] = array(
                'Line' => (string) ($itemLine['line_no'] ?? ''),
                'Item' => trim((string) ($itemLine['item_code'] ?? '') . ' ' . (string) ($itemLine['item_name'] ?? '')),
                'Qty' => round((float) ($itemLine['quantity'] ?? 0), 4),
                'Rate' => round((float) ($itemLine['unit_rate'] ?? 0), 4),
                'Amount' => round((float) ($itemLine['line_amount'] ?? 0), 2),
                'PO Ref' => (string) ($itemLine['po_reference'] ?? ''),
                'GRN Ref' => (string) ($itemLine['grn_reference'] ?? ''),
                'Snapshot' => !empty($itemLine['is_immutable']) ? 'Frozen' : 'Draft',
            );
        }
        if (!empty($itemLineRows)) {
            $result['detail']['item_lines'] = $itemLineRows;
            $result['detail']['item_line_columns'] = array('Line', 'Item', 'Qty', 'Rate', 'Amount', 'PO Ref', 'GRN Ref', 'Snapshot');
            $result['detail']['counts'][] = array('label' => 'Item Snapshots', 'value' => (string) count($itemLineRows));
        }

        if (in_array(strtolower((string) ($voucher['voucher_type'] ?? '')), array('purchase', 'sales'), true)) {
            try {
                $matchSvc = new \App\Services\finance\FinanceVoucherMatchDisplayService();
                $matchView = $matchSvc->buildForVoucher($companyId, $voucher, $voucher['item_lines'] ?? array());
                $result['detail']['match_display'] = $matchView;
                if (!empty($matchView['display_rows'])) {
                    $result['detail']['match_rows'] = $matchView['display_rows'];
                    $result['detail']['match_columns'] = array_keys($matchView['display_rows'][0]);
                }
                if (!empty($matchView['summary'])) {
                    $result['detail']['meta'][] = array(
                        'label' => '3-Way Match',
                        'value' => (string) ($matchView['summary']['match_status'] ?? '') . ' — ' . (string) ($matchView['summary']['message'] ?? ''),
                    );
                }
            } catch (\Throwable $e) {
                // Non-fatal for detail view.
            }
        }

        return $result;
    }

    protected function buildIntakeFields($companyId, array $data, $type)
    {
        $companyId = (int) $companyId;
        try {
            $snapshotSvc = new \App\Services\finance\FinanceVoucherItemSnapshotService($this->db);
            $snapshotSvc->ensureVoucherIntakeColumns();
            $fields = $snapshotSvc->intakeFieldUpdates($data);
            if (in_array($type, array('purchase', 'sales'), true)) {
                $voucherStub = array_merge($data, $fields, array(
                    'company_id' => $companyId,
                    'amount' => isset($data['amount']) ? (float) $data['amount'] : 0,
                ));
                $matchSvc = new \App\Services\finance\FinanceVoucherMatchDisplayService();
                $matchView = $matchSvc->buildForVoucher($companyId, $voucherStub, $snapshotSvc->normalizeItems($companyId, $data));
                if ($this->db->fieldExists('three_way_match_json', 'finance_vouchers')) {
                    $fields['three_way_match_json'] = json_encode($matchView);
                }
            }
            return $fields;
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function persistItemSnapshots($companyId, $voucherId, array $data, $type, $markImmutable, $userId, array $intakeFields = array())
    {
        if (!in_array($type, array('purchase', 'sales'), true)) {
            return;
        }
        $mode = strtolower(trim((string) ($data['entry_mode'] ?? ($intakeFields['entry_mode'] ?? 'accounting'))));
        $hasItems = !empty($data['items']) && is_array($data['items']);
        if ($mode !== 'item' && !$hasItems) {
            return;
        }
        try {
            $snapshotSvc = new \App\Services\finance\FinanceVoucherItemSnapshotService($this->db);
            $snapshotSvc->saveItemLines((int) $companyId, (int) $voucherId, $data, $markImmutable, (int) $userId);
        } catch (\Throwable $e) {
            throw new \RuntimeException('Item snapshot save failed: ' . $e->getMessage());
        }
    }

    public function saveVoucher($data)
    {
        $companyId = isset($data['company_id']) ? (int) $data['company_id'] : 1;
        $id = isset($data['id']) ? (int) $data['id'] : 0;
        $type = isset($data['voucher_type']) ? $this->normalizeVoucherType($data['voucher_type']) : 'payment';
        if ($type === 'all') {
            $type = 'payment';
        }
        $type = $this->coerceVoucherTypeForStorage($type);
        $voucherDate = isset($data['voucher_date']) && $data['voucher_date'] !== '' ? $data['voucher_date'] : date('Y-m-d');
        $requestedStatus = isset($data['status']) ? $this->normalizeStatus($data['status']) : 'draft';
        $status = ($requestedStatus === 'posted') ? 'draft' : $requestedStatus;

        if ($id <= 0) {
            $existingIdempotent = $this->findIdempotentVoucherRow($companyId, $data);
            if ($existingIdempotent) {
                return $this->getVoucherWithLines($companyId, (int) $existingIdempotent['id']);
            }
        }

        $partyTypes = array('purchase', 'sales', 'debit_note', 'credit_note');
        if (in_array($type, $partyTypes, true)) {
            $partyName = isset($data['party_name']) ? trim((string) $data['party_name']) : '';
            $partyId = isset($data['party_id']) ? (int) $data['party_id'] : 0;
            if ($partyName === '' && $partyId <= 0) {
                throw new \RuntimeException('Party is required for ' . str_replace('_', ' ', $type) . ' vouchers.');
            }
        }

        $prepared = $this->prepareVoucherLines($companyId, $type, $data);
        $now = date('Y-m-d H:i:s');
        $intakeFields = $this->buildIntakeFields($companyId, $data, $type);

        $this->db->transStart();

        if ($id > 0) {
            $existing = $this->db->table('finance_vouchers')
                ->where('company_id', $companyId)
                ->where('id', $id)
                ->get()
                ->getRowArray();

            if (!$existing) {
                throw new \RuntimeException('Voucher not found.');
            }

            if (isset($existing['status']) && in_array(strtolower((string) $existing['status']), array('posted', 'reversed'), true)) {
                throw new \RuntimeException('Posted voucher is locked. Create reversal or adjustment instead of editing it.');
            }

            if ($this->voucherHasLedgerEntries($companyId, $id)) {
                throw new \RuntimeException('This voucher already has General Ledger entries. Do not edit or delete GL — reverse or create an adjustment voucher.');
            }

            $voucherNo = $existing['voucher_no'];
            $update = array(
                'branch_id' => isset($data['branch_id']) && $data['branch_id'] !== '' ? (int) $data['branch_id'] : null,
                'brand_id' => isset($data['brand_id']) && $data['brand_id'] !== '' ? (int) $data['brand_id'] : null,
                'voucher_type' => $type,
                'voucher_no' => $voucherNo,
                'voucher_date' => $voucherDate,
                'fiscal_year' => isset($data['fiscal_year']) ? trim((string) $data['fiscal_year']) : null,
                'party_name' => isset($data['party_name']) ? trim((string) $data['party_name']) : null,
                'party_id' => isset($data['party_id']) && $data['party_id'] !== '' ? (int) $data['party_id'] : null,
                'reference_no' => isset($data['reference_no']) ? trim((string) $data['reference_no']) : null,
                'bank_reference' => isset($data['bank_reference']) ? trim((string) $data['bank_reference']) : null,
                'payment_mode' => isset($data['payment_mode']) ? trim((string) $data['payment_mode']) : null,
                'amount' => $prepared['amount'],
                'total_debit' => $prepared['total_debit'],
                'total_credit' => $prepared['total_credit'],
                'narration' => isset($data['narration']) ? trim((string) $data['narration']) : null,
                'status' => $status,
                'source_module' => $this->resolveManualSourceModule($data, isset($existing['source_module']) ? $existing['source_module'] : null),
                'source_type' => $this->resolveManualSourceType($data, isset($existing['source_type']) ? $existing['source_type'] : null),
                'source_id' => isset($data['source_id']) && $data['source_id'] !== '' ? (int) $data['source_id'] : null,
                'import_id' => isset($data['import_id']) && $data['import_id'] !== '' ? (int) $data['import_id'] : (isset($existing['import_id']) ? (int) $existing['import_id'] : null),
                'updated_by' => isset($data['updated_by']) ? (int) $data['updated_by'] : null,
                'updated_at' => $now
            );
            $update = array_merge($update, $intakeFields);

            if ($status === 'posted') {
                $update['posted_at'] = !empty($existing['posted_at']) ? $existing['posted_at'] : $now;
                $update['posted_by'] = isset($data['posted_by']) ? (int) $data['posted_by'] : (isset($data['updated_by']) ? (int) $data['updated_by'] : null);
            } else {
                $update['posted_at'] = null;
                $update['posted_by'] = null;
            }

            $this->safeUpdate('finance_vouchers', array('company_id' => $companyId, 'id' => $id), $update);

            $this->db->table('finance_voucher_lines')
                ->where('voucher_id', $id)
                ->delete();
            // Never delete GL here — posted/GL-backed vouchers are blocked above.
        } else {
            $voucherNo = $this->generateVoucherNo($companyId, $type);
            $idempotencyKey = $this->resolveIdempotencyKey($data);
            $insert = array(
                'company_id' => $companyId,
                'branch_id' => isset($data['branch_id']) && $data['branch_id'] !== '' ? (int) $data['branch_id'] : null,
                'brand_id' => isset($data['brand_id']) && $data['brand_id'] !== '' ? (int) $data['brand_id'] : null,
                'voucher_type' => $type,
                'voucher_no' => $voucherNo,
                'voucher_date' => $voucherDate,
                'fiscal_year' => isset($data['fiscal_year']) ? trim((string) $data['fiscal_year']) : null,
                'party_name' => isset($data['party_name']) ? trim((string) $data['party_name']) : null,
                'party_id' => isset($data['party_id']) && $data['party_id'] !== '' ? (int) $data['party_id'] : null,
                'reference_no' => isset($data['reference_no']) ? trim((string) $data['reference_no']) : null,
                'bank_reference' => isset($data['bank_reference']) ? trim((string) $data['bank_reference']) : null,
                'payment_mode' => isset($data['payment_mode']) ? trim((string) $data['payment_mode']) : null,
                'amount' => $prepared['amount'],
                'total_debit' => $prepared['total_debit'],
                'total_credit' => $prepared['total_credit'],
                'narration' => isset($data['narration']) ? trim((string) $data['narration']) : null,
                'status' => $status,
                'source_module' => $this->resolveManualSourceModule($data, null),
                'source_type' => $this->resolveManualSourceType($data, null),
                'source_id' => isset($data['source_id']) && $data['source_id'] !== '' ? (int) $data['source_id'] : null,
                'idempotency_key' => $idempotencyKey !== '' ? $idempotencyKey : null,
                'import_id' => isset($data['import_id']) && $data['import_id'] !== '' ? (int) $data['import_id'] : null,
                'created_by' => isset($data['created_by']) ? (int) $data['created_by'] : null,
                'updated_by' => isset($data['updated_by']) ? (int) $data['updated_by'] : null,
                'created_at' => $now,
                'updated_at' => $now
            );
            $insert = array_merge($insert, $intakeFields);

            if ($status === 'posted') {
                $insert['posted_at'] = $now;
                $insert['posted_by'] = isset($data['posted_by']) ? (int) $data['posted_by'] : (isset($data['created_by']) ? (int) $data['created_by'] : null);
            }

            $this->safeInsert('finance_vouchers', $insert);
            $id = (int) $this->db->insertID();
        }

        $lineNo = 1;
        foreach ($prepared['lines'] as $line) {
            $lineInsert = array(
                'voucher_id' => $id,
                'line_no' => $lineNo,
                'account_name' => $line['account_name'],
                'account_id' => $line['account_id'],
                'account_code' => $line['account_code'],
                'description' => $line['description'],
                'cost_centre' => isset($line['cost_centre']) ? $line['cost_centre'] : null,
                'department' => isset($line['department']) ? $line['department'] : null,
                'project_code' => isset($line['project_code']) ? $line['project_code'] : null,
                'subledger_id' => isset($line['subledger_id']) ? $line['subledger_id'] : null,
                'subledger_type' => isset($line['subledger_type']) ? $line['subledger_type'] : null,
                'bill_reference_type' => isset($line['bill_reference_type']) ? $line['bill_reference_type'] : null,
                'bill_reference_id' => isset($line['bill_reference_id']) ? $line['bill_reference_id'] : null,
                'bill_reference_no' => isset($line['bill_reference_no']) ? $line['bill_reference_no'] : null,
                'debit' => $line['debit'],
                'credit' => $line['credit'],
                'created_at' => $now
            );

            $this->safeInsert('finance_voucher_lines', $lineInsert);
            $lineNo++;
        }

        if (!empty($data['tax_lines']) && is_array($data['tax_lines']) && $this->tableExists('finance_voucher_tax_lines')) {
            $this->db->table('finance_voucher_tax_lines')->where('voucher_id', $id)->delete();
            foreach ($data['tax_lines'] as $tax) {
                if (!is_array($tax)) {
                    continue;
                }
                $this->safeInsert('finance_voucher_tax_lines', array(
                    'company_id' => $companyId,
                    'voucher_id' => $id,
                    'tax_type' => isset($tax['tax_type']) ? trim((string) $tax['tax_type']) : 'gst',
                    'tax_rate' => isset($tax['tax_rate']) ? (float) $tax['tax_rate'] : 0,
                    'taxable_amount' => isset($tax['taxable_amount']) ? (float) $tax['taxable_amount'] : 0,
                    'tax_amount' => isset($tax['tax_amount']) ? (float) $tax['tax_amount'] : 0,
                    'hsn_sac' => isset($tax['hsn_sac']) ? trim((string) $tax['hsn_sac']) : null,
                    'gst_type' => isset($tax['gst_type']) ? trim((string) $tax['gst_type']) : null,
                    'created_by' => isset($data['updated_by']) ? (int) $data['updated_by'] : (isset($data['created_by']) ? (int) $data['created_by'] : null),
                    'created_at' => $now,
                ));
            }
        }

        $userId = isset($data['updated_by']) ? (int) $data['updated_by'] : (isset($data['created_by']) ? (int) $data['created_by'] : 0);
        $this->persistItemSnapshots($companyId, $id, $data, $type, $requestedStatus === 'posted', $userId, $intakeFields);

        $importId = isset($data['import_id']) && $data['import_id'] !== '' ? (int) $data['import_id'] : 0;

        $this->db->transComplete();

        if (!$this->db->transStatus()) {
            $err = $this->db->error();
            $msg = !empty($err['message']) ? (string) $err['message'] : '';
            throw new \RuntimeException('Failed to save voucher.' . ($msg !== '' ? ' ' . $msg : ''));
        }

        if ($requestedStatus === 'posted') {
            $postUserId = isset($data['posted_by']) ? (int) $data['posted_by'] : (isset($data['updated_by']) ? (int) $data['updated_by'] : (isset($data['created_by']) ? (int) $data['created_by'] : 0));
            $postingControl = new \App\Services\finance\FinancePostingControlService($this->db);
            if (!$postingControl->requiresApproval($companyId)) {
                $this->publishDraftVoucher($companyId, $id, $postUserId, array());
                if ($importId > 0) {
                    $this->markImportVoucherCreated($companyId, $importId, $id, 'posted');
                }
            }
        } elseif ($importId > 0) {
            $this->markImportVoucherCreated($companyId, $importId, $id, 'draft_created');
        }

        return $this->getVoucherWithLines($companyId, $id);
    }

    public function postVoucher($companyId, $id, $userId, array $options = array())
    {
        $companyId = (int) $companyId;
        $id = (int) $id;
        $userId = (int) $userId;
        $voucher = $this->getVoucherWithLines($companyId, $id);
        if (!$voucher) {
            throw new \RuntimeException('Voucher not found.');
        }

        $engine = new \App\Services\finance\AccountingEngine($this->db);
        $result = $engine->postExistingVoucher($companyId, $id, $userId, $options);
        if (empty($result['success'])) {
            if (!empty($result['duplicate_posting'])) {
                return array_merge($this->getVoucherWithLines($companyId, $id) ?: array(), array(
                    'posting_summary' => isset($result['posting_summary']) ? $result['posting_summary'] : array(),
                    'duplicate_posting' => true,
                    'message' => (string) ($result['message'] ?? ''),
                ));
            }
            throw new \RuntimeException((string) ($result['message'] ?? 'Failed to post voucher.'));
        }

        $posted = isset($result['voucher']) && is_array($result['voucher'])
            ? $result['voucher']
            : $this->getVoucherWithLines($companyId, $id);

        if ($posted && !empty($posted['import_id'])) {
            $this->markImportVoucherCreated($companyId, (int) $posted['import_id'], $id, 'posted');
        }

        try {
            $itemModel = new FinanceVoucherItemLineModel();
            $itemModel->markImmutable($companyId, $id);
        } catch (\Throwable $e) {
            // Non-fatal if no item lines.
        }

        if (is_array($posted)) {
            $posted['posting_summary'] = isset($result['posting_summary']) ? $result['posting_summary'] : array();
            $posted['locked'] = true;
            // Optional DMS archive — never blocks posting; no Finance UI change.
            try {
                $sync = (new \App\Services\Dms\ModuleDmsAutoSync())->syncFinanceVoucher($posted, $userId);
                if (!empty($sync['document_id'])) {
                    $posted['dms_document_id'] = (int) $sync['document_id'];
                    $posted['dms_document_no'] = (string) ($sync['document_no'] ?? '');
                    $posted['dms_sync_status'] = (string) ($sync['sync_status'] ?? '');
                } else {
                    $posted['dms_sync_status'] = (string) ($sync['sync_status'] ?? 'not_applicable');
                }
            } catch (\Throwable $e) {
                log_message('error', 'Finance voucher DMS sync skipped: ' . $e->getMessage());
            }
        }

        return $posted;
    }

    public function repostVoucherToLedger(int $companyId, int $voucherId, int $userId): array
    {
        $voucher = $this->getVoucherWithLines($companyId, $voucherId);
        if (!$voucher) {
            return array('success' => false, 'message' => 'Voucher not found.', 'voucher_id' => $voucherId);
        }

        if (strtolower((string) ($voucher['status'] ?? 'draft')) !== 'posted') {
            return array('success' => false, 'message' => 'Only posted vouchers can be synced to the ledger.', 'voucher_id' => $voucherId);
        }

        // Section 8: never delete posted GL. Only create missing rows or re-sync modules.
        if ($this->voucherHasLedgerEntries($companyId, $voucherId)) {
            $moduleSync = (new \App\Services\finance\FinanceVoucherModuleSyncService($this->db))->syncVoucherById($companyId, $voucherId, $userId > 0 ? $userId : null);
            return array(
                'success' => true,
                'message' => 'GL entries already exist (immutable). Module sync refreshed.',
                'voucher_id' => $voucherId,
                'ledger_rows' => $this->countLedgerRowsForVoucher($companyId, $voucherId),
                'module_sync' => $moduleSync,
                'duplicate_posting_prevented' => true,
            );
        }

        $engine = new \App\Services\finance\AccountingEngine($this->db);
        // Status is already posted but GL missing — write GL without changing status via postExistingVoucher path.
        // Force through write by temporarily treating as approved for control, then writing via engine helper.
        $result = $engine->postExistingVoucher($companyId, $voucherId, $userId, array('direct_post' => true));
        if (!empty($result['duplicate_posting'])) {
            return array(
                'success' => true,
                'message' => 'GL entries already exist.',
                'voucher_id' => $voucherId,
                'ledger_rows' => $this->countLedgerRowsForVoucher($companyId, $voucherId),
                'duplicate_posting_prevented' => true,
            );
        }
        if (empty($result['success'])) {
            // If status is posted, postExistingVoucher may try to update again — fall back to local write once.
            try {
                $this->postVoucherToLedger($voucher, $userId > 0 ? $userId : null);
            } catch (\Throwable $e) {
                return array('success' => false, 'message' => $e->getMessage(), 'voucher_id' => $voucherId);
            }
        }

        $moduleSync = (new \App\Services\finance\FinanceVoucherModuleSyncService($this->db))->syncVoucherById($companyId, $voucherId, $userId > 0 ? $userId : null);
        $rows = $this->countLedgerRowsForVoucher($companyId, $voucherId);

        return array(
            'success' => true,
            'message' => 'Missing General Ledger rows created for posted voucher.',
            'voucher_id' => $voucherId,
            'ledger_rows' => $rows,
            'module_sync' => $moduleSync,
        );
    }

    public function syncMissingLedgerEntries(int $companyId, int $userId): array
    {
        $companyId = (int) $companyId;
        $missingIds = $this->findPostedVouchersWithoutLedger($companyId);
        $synced = 0;
        $failed = array();

        foreach ($missingIds as $voucherId) {
            try {
                $result = $this->repostVoucherToLedger($companyId, (int) $voucherId, $userId);
                if (!empty($result['success'])) {
                    $synced++;
                } else {
                    $failed[] = array('voucher_id' => (int) $voucherId, 'message' => (string) ($result['message'] ?? 'Sync failed.'));
                }
            } catch (\Throwable $e) {
                $failed[] = array('voucher_id' => (int) $voucherId, 'message' => $e->getMessage());
            }
        }

        return array(
            'success' => true,
            'message' => $synced > 0
                ? $synced . ' posted voucher(s) synced to General Ledger.'
                : (empty($missingIds) ? 'All posted vouchers already have ledger entries.' : 'No vouchers could be synced.'),
            'missing_before' => count($missingIds),
            'synced' => $synced,
            'failed' => $failed,
        );
    }

    public function countPostedVouchersWithoutLedger(int $companyId): int
    {
        return count($this->findPostedVouchersWithoutLedger((int) $companyId));
    }

    protected function findPostedVouchersWithoutLedger(int $companyId): array
    {
        if (!$this->tableExists('finance_vouchers')) {
            return array();
        }

        $posted = $this->db->table('finance_vouchers')
            ->select('id')
            ->where('company_id', $companyId)
            ->where('status', 'posted')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $missing = array();
        foreach ($posted as $row) {
            $voucherId = (int) ($row['id'] ?? 0);
            if ($voucherId > 0 && !$this->voucherHasLedgerEntries($companyId, $voucherId)) {
                $missing[] = $voucherId;
            }
        }

        return $missing;
    }

    protected function voucherHasLedgerEntries(int $companyId, int $voucherId): bool
    {
        return $this->countLedgerRowsForVoucher($companyId, $voucherId) > 0;
    }

    protected function countLedgerRowsForVoucher(int $companyId, int $voucherId): int
    {
        if ($voucherId <= 0 || !$this->tableExists('finance_gl_ledger_entries')) {
            return 0;
        }

        $builder = $this->db->table('finance_gl_ledger_entries')
            ->where('company_id', $companyId)
            ->where('voucher_id', $voucherId);

        $ledgerFields = $this->tableFields('finance_gl_ledger_entries');
        if (isset($ledgerFields['deleted_at'])) {
            $builder->where('deleted_at', null);
        }

        return (int) $builder->countAllResults();
    }

    public function reverseVoucher($companyId, $id, $userId, $reason = null)
    {
        $service = new \App\Services\finance\FinanceReversalService($this->db);
        $result = $service->reversePostedVoucher((int) $companyId, (int) $id, (int) $userId, $reason);

        return array(
            'success' => true,
            'message' => 'Voucher reversed with contra journal and offsetting GL entries.',
            'id' => (int) $id,
            'reversal_id' => (int) ($result['reversal_id'] ?? 0),
            'reversal_no' => (string) ($result['reversal_no'] ?? ''),
        );
    }

    public function cancelDraftVoucher($companyId, $id, $userId, $reason = null)
    {
        $voucher = $this->db->table('finance_vouchers')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $id)
            ->get()
            ->getRowArray();

        if (!$voucher) {
            throw new \RuntimeException('Voucher not found.');
        }

        $status = strtolower((string) ($voucher['status'] ?? ''));
        if ($status === 'posted' || $status === 'reversed') {
            throw new \RuntimeException('Posted voucher cannot be cancelled. Use reverse or create an adjustment voucher.');
        }

        if ($this->voucherHasLedgerEntries((int) $companyId, (int) $id)) {
            throw new \RuntimeException('Voucher already has General Ledger entries. Use reverse — do not cancel or delete GL rows.');
        }

        $now = date('Y-m-d H:i:s');
        $update = array(
            'status' => 'cancelled',
            'narration' => trim((string) ($voucher['narration'] ?? '') . ($reason ? ' | Cancelled: ' . $reason : ' | Cancelled')),
            'updated_by' => (int) $userId > 0 ? (int) $userId : null,
            'updated_at' => $now,
        );
        if ($this->db->fieldExists('cancelled_at', 'finance_vouchers')) {
            $update['cancelled_at'] = $now;
        }
        if ($this->db->fieldExists('cancelled_by', 'finance_vouchers')) {
            $update['cancelled_by'] = (int) $userId > 0 ? (int) $userId : null;
        }

        $this->safeUpdate('finance_vouchers', array('company_id' => (int) $companyId, 'id' => (int) $id), $update);

        try {
            (new \App\Services\finance\FinanceAuditService($this->db))->log(
                (int) $companyId,
                'voucher',
                (int) $id,
                'cancelled',
                array('status' => $status),
                array('status' => 'cancelled', 'reason' => (string) $reason),
                (int) $userId
            );
        } catch (\Throwable $e) {
            // Non-fatal.
        }

        return array(
            'success' => true,
            'message' => 'Voucher cancelled through approval workflow (pre-post).',
            'id' => (int) $id,
            'status' => 'cancelled',
            'correction_note' => 'Posted vouchers must be reversed or adjusted — GL rows are never deleted.',
        );
    }

    public function approveVoucher($companyId, $id, $userId, $note = '')
    {
        $companyId = (int) $companyId;
        $id = (int) $id;
        $userId = (int) $userId;
        $voucher = $this->getVoucherWithLines($companyId, $id);
        if (!$voucher) {
            throw new \RuntimeException('Voucher not found.');
        }

        $control = new \App\Services\finance\FinancePostingControlService($this->db);
        $control->assertCanApprove($companyId, $voucher, $userId);

        $now = date('Y-m-d H:i:s');
        $update = array(
            'status' => 'approved',
            'updated_by' => $userId > 0 ? $userId : null,
            'updated_at' => $now,
        );
        $fields = $this->tableFields('finance_vouchers');
        if (!empty($fields['approved_by'])) {
            $update['approved_by'] = $userId > 0 ? $userId : null;
        }
        if (!empty($fields['approved_at'])) {
            $update['approved_at'] = $now;
        }
        if (!empty($fields['decision_note']) && trim((string) $note) !== '') {
            $update['decision_note'] = trim((string) $note);
        }

        $this->db->table('finance_vouchers')
            ->where('company_id', $companyId)
            ->where('id', $id)
            ->update($update);

        (new \App\Services\finance\FinanceAuditService($this->db))->log(
            $companyId,
            'voucher',
            $id,
            'approved',
            array('status' => (string) ($voucher['status'] ?? 'draft')),
            array('status' => 'approved', 'note' => trim((string) $note)),
            $userId
        );

        return $this->getVoucherWithLines($companyId, $id);
    }

    public function rejectVoucher($companyId, $id, $userId, $note = '')
    {
        $companyId = (int) $companyId;
        $id = (int) $id;
        $userId = (int) $userId;
        $voucher = $this->getVoucherWithLines($companyId, $id);
        if (!$voucher) {
            throw new \RuntimeException('Voucher not found.');
        }
        $status = strtolower((string) ($voucher['status'] ?? 'draft'));
        if (in_array($status, array('posted', 'reversed'), true)) {
            throw new \RuntimeException('Posted vouchers cannot be rejected. Reverse them instead.');
        }
        $now = date('Y-m-d H:i:s');
        $update = array(
            'status' => 'rejected',
            'updated_by' => $userId > 0 ? $userId : null,
            'updated_at' => $now,
        );
        $fields = $this->tableFields('finance_vouchers');
        if (!empty($fields['decision_note']) && trim((string) $note) !== '') {
            $update['decision_note'] = trim((string) $note);
        }
        $this->db->table('finance_vouchers')
            ->where('company_id', $companyId)
            ->where('id', $id)
            ->update($update);

        (new \App\Services\finance\FinanceAuditService($this->db))->log(
            $companyId,
            'voucher',
            $id,
            'rejected',
            array('status' => $status),
            array('status' => 'rejected', 'note' => trim((string) $note)),
            $userId
        );

        return $this->getVoucherWithLines($companyId, $id);
    }

    protected function publishDraftVoucher(int $companyId, int $id, int $userId, array $options = array()): void
    {
        $engine = new \App\Services\finance\AccountingEngine($this->db);
        $result = $engine->postExistingVoucher($companyId, $id, $userId, $options);
        if (empty($result['success'])) {
            // Already posted with GL: treat as no-op success for UI "post again" paths that only need sync.
            if (!empty($result['duplicate_posting'])) {
                (new \App\Services\finance\FinanceVoucherModuleSyncService($this->db))->syncVoucherById($companyId, $id, $userId > 0 ? $userId : null);
                return;
            }
            throw new \RuntimeException((string) ($result['message'] ?? 'Failed to post voucher.'));
        }
    }

    public function deleteVoucher($companyId, $id)
    {
        $voucher = $this->db->table('finance_vouchers')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $id)
            ->get()
            ->getRowArray();

        if (!$voucher) {
            throw new \RuntimeException('Voucher not found.');
        }

        if (isset($voucher['status']) && in_array(strtolower((string) $voucher['status']), array('posted', 'reversed'), true)) {
            throw new \RuntimeException('Posted voucher cannot be deleted. Create reversal/cancellation instead.');
        }

        if ($this->voucherHasLedgerEntries((int) $companyId, (int) $id)) {
            throw new \RuntimeException('Cannot delete a voucher that has General Ledger entries. Reverse it instead.');
        }

        $this->db->transStart();

        $this->db->table('finance_voucher_lines')
            ->where('voucher_id', (int) $id)
            ->delete();

        $this->db->table('finance_vouchers')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $id)
            ->delete();

        $this->db->transComplete();

        if (!$this->db->transStatus()) {
            throw new \RuntimeException('Failed to delete voucher.');
        }

        return true;
    }

    public function getVoucherImports($companyId, $limit = 12)
    {
        if (!$this->tableExists('finance_voucher_imports')) {
            return array();
        }

        $rows = $this->db->table('finance_voucher_imports')
            ->where('company_id', (int) $companyId)
            ->orderBy('id', 'DESC')
            ->limit((int) $limit)
            ->get()
            ->getResultArray();

        foreach ($rows as $index => $row) {
            $rows[$index]['suggested_voucher_type'] = '';
            if (!empty($row['extracted_json'])) {
                $json = json_decode((string) $row['extracted_json'], true);
                if (is_array($json) && !empty($json['voucher_type'])) {
                    $rows[$index]['suggested_voucher_type'] = $json['voucher_type'];
                }
            }
        }

        return $rows;
    }

    public function getVoucherImport($companyId, $id)
    {
        if (!$this->tableExists('finance_voucher_imports')) {
            return null;
        }

        return $this->db->table('finance_voucher_imports')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $id)
            ->get()
            ->getRowArray();
    }

    public function createVoucherImport(array $data)
    {
        $this->safeInsert('finance_voucher_imports', $data);
        $id = (int) $this->db->insertID();

        $companyId = isset($data['company_id']) ? (int) $data['company_id'] : 1;
        return $this->getVoucherImport($companyId, $id);
    }

    public function rejectVoucherImport($companyId, $id, $userId)
    {
        $import = $this->getVoucherImport((int) $companyId, (int) $id);

        if (!$import) {
            throw new \RuntimeException('Voucher import not found.');
        }

        if (in_array($import['status'], array('posted'), true)) {
            throw new \RuntimeException('Posted import cannot be rejected.');
        }

        $this->safeUpdate('finance_voucher_imports', array('company_id' => (int) $companyId, 'id' => (int) $id), array(
            'status' => 'rejected',
            'reviewed_by' => (int) $userId,
            'reviewed_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ));

        return true;
    }

    protected function markImportVoucherCreated($companyId, $importId, $voucherId, $status)
    {
        if (!$this->tableExists('finance_voucher_imports')) {
            return true;
        }

        $this->safeUpdate('finance_voucher_imports', array('company_id' => (int) $companyId, 'id' => (int) $importId), array(
            'status' => $status === 'posted' ? 'posted' : 'draft_created',
            'posted_voucher_id' => (int) $voucherId,
            'posted_at' => $status === 'posted' ? date('Y-m-d H:i:s') : null,
            'reviewed_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ));

        return true;
    }

    /**
     * Public wrapper so posting-draft preview uses the same line builder as save.
     */
    public function prepareVoucherLinesForDraft($companyId, $type, array $data)
    {
        $type = $this->normalizeVoucherType($type);
        if ($type === 'all') {
            $type = 'payment';
        }
        $type = $this->coerceVoucherTypeForStorage($type);
        return $this->prepareVoucherLines((int) $companyId, $type, $data);
    }

    protected function prepareVoucherLines($companyId, $type, $data)
    {
        $lines = array();
        $multiLineTypes = array('journal', 'opening', 'adjustment');
        $rawLines = isset($data['lines']) && is_array($data['lines']) ? $data['lines'] : array();
        $useMulti = in_array($type, $multiLineTypes, true) || count($rawLines) >= 2;

        if ($useMulti) {
            if (count($rawLines) < 2) {
                throw new \RuntimeException(ucfirst(str_replace('_', ' ', $type)) . ' voucher needs minimum two lines.');
            }

            $totalDebit = 0;
            $totalCredit = 0;

            foreach ($rawLines as $row) {
                $accountName = isset($row['account_name']) ? trim((string) $row['account_name']) : '';
                $accountId = isset($row['account_id']) ? (int) $row['account_id'] : 0;
                $description = isset($row['description']) ? trim((string) $row['description']) : '';
                $debit = isset($row['debit']) ? (float) $row['debit'] : 0;
                $credit = isset($row['credit']) ? (float) $row['credit'] : 0;

                if ($accountName === '' && $accountId <= 0) {
                    continue;
                }

                if ($debit < 0 || $credit < 0) {
                    throw new \RuntimeException('Debit and credit cannot be negative.');
                }

                if ($debit > 0 && $credit > 0) {
                    throw new \RuntimeException('One line cannot have both debit and credit.');
                }

                if ($debit == 0 && $credit == 0) {
                    continue;
                }

                $account = $this->resolveAccount((int) $companyId, $accountName, $accountId);
                $this->assertLedgerPostable($account);
                $totalDebit += $debit;
                $totalCredit += $credit;

                $lines[] = array(
                    'account_name' => $account['account_name'],
                    'account_id' => $account['account_id'],
                    'account_code' => $account['account_code'],
                    'description' => $description,
                    'cost_centre' => isset($row['cost_centre']) ? trim((string) $row['cost_centre']) : null,
                    'department' => isset($row['department']) ? trim((string) $row['department']) : null,
                    'project_code' => isset($row['project_code']) ? trim((string) $row['project_code']) : null,
                    'subledger_id' => !empty($row['subledger_id']) ? (int) $row['subledger_id'] : null,
                    'subledger_type' => !empty($row['subledger_type']) ? trim((string) $row['subledger_type']) : null,
                    'bill_reference_type' => !empty($row['bill_reference_type']) ? trim((string) $row['bill_reference_type']) : null,
                    'bill_reference_id' => !empty($row['bill_reference_id']) ? (int) $row['bill_reference_id'] : null,
                    'bill_reference_no' => !empty($row['bill_reference_no']) ? trim((string) $row['bill_reference_no']) : null,
                    'debit' => round($debit, 2),
                    'credit' => round($credit, 2)
                );
            }

            if (count($lines) < 2) {
                throw new \RuntimeException('Please add valid accounting lines.');
            }

            if (abs($totalDebit - $totalCredit) > 0.01) {
                throw new \RuntimeException('Voucher debit and credit must be equal.');
            }

            if ($totalDebit <= 0) {
                throw new \RuntimeException('Voucher amount must be greater than zero.');
            }

            return array(
                'amount' => round($totalDebit, 2),
                'total_debit' => round($totalDebit, 2),
                'total_credit' => round($totalCredit, 2),
                'lines' => $lines
            );
        }

        $debitAccountName = isset($data['debit_account_name']) ? trim((string) $data['debit_account_name']) : '';
        $creditAccountName = isset($data['credit_account_name']) ? trim((string) $data['credit_account_name']) : '';
        $amount = isset($data['amount']) ? (float) $data['amount'] : 0;

        if ($debitAccountName === '') {
            throw new \RuntimeException('Debit account is required.');
        }

        if ($creditAccountName === '') {
            throw new \RuntimeException('Credit account is required.');
        }

        if ($amount <= 0) {
            throw new \RuntimeException('Amount must be greater than zero.');
        }

        $debitAccount = $this->resolveAccount((int) $companyId, $debitAccountName, isset($data['debit_account_id']) ? (int) $data['debit_account_id'] : 0);
        $creditAccount = $this->resolveAccount((int) $companyId, $creditAccountName, isset($data['credit_account_id']) ? (int) $data['credit_account_id'] : 0);
        $this->assertLedgerPostable($debitAccount);
        $this->assertLedgerPostable($creditAccount);
        $narration = isset($data['narration']) ? trim((string) $data['narration']) : '';

        $lines[] = array(
            'account_name' => $debitAccount['account_name'],
            'account_id' => $debitAccount['account_id'],
            'account_code' => $debitAccount['account_code'],
            'description' => $narration !== '' ? $narration : 'Debit entry',
            'cost_centre' => isset($data['cost_centre']) ? trim((string) $data['cost_centre']) : null,
            'department' => isset($data['department']) ? trim((string) $data['department']) : null,
            'project_code' => isset($data['project_code']) ? trim((string) $data['project_code']) : null,
            'debit' => round($amount, 2),
            'credit' => 0
        );

        $lines[] = array(
            'account_name' => $creditAccount['account_name'],
            'account_id' => $creditAccount['account_id'],
            'account_code' => $creditAccount['account_code'],
            'description' => $narration !== '' ? $narration : 'Credit entry',
            'cost_centre' => isset($data['cost_centre']) ? trim((string) $data['cost_centre']) : null,
            'department' => isset($data['department']) ? trim((string) $data['department']) : null,
            'project_code' => isset($data['project_code']) ? trim((string) $data['project_code']) : null,
            'debit' => 0,
            'credit' => round($amount, 2)
        );

        return array(
            'amount' => round($amount, 2),
            'total_debit' => round($amount, 2),
            'total_credit' => round($amount, 2),
            'lines' => $lines
        );
    }

    protected function assertLedgerPostable(array $account)
    {
        $accountId = (int) ($account['account_id'] ?? 0);
        if ($accountId <= 0 || !$this->tableExists('finance_gl_accounts')) {
            return;
        }

        $row = $this->db->table('finance_gl_accounts')
            ->where('id', $accountId)
            ->get()
            ->getRowArray();
        if (empty($row)) {
            throw new \RuntimeException('Selected ledger is not active in Chart of Accounts.');
        }
        if (isset($row['deleted_at']) && $row['deleted_at'] !== null && $row['deleted_at'] !== '') {
            throw new \RuntimeException('Selected ledger is deleted: ' . ($row['account_name'] ?? ''));
        }
        if (isset($row['status']) && strtolower((string) $row['status']) !== 'active') {
            throw new \RuntimeException('Selected ledger is inactive: ' . ($row['account_name'] ?? ''));
        }
        if (isset($row['posting_allowed']) && (int) $row['posting_allowed'] === 0) {
            throw new \RuntimeException('Posting is not allowed on ledger: ' . ($row['account_name'] ?? ''));
        }
    }

    protected function resolveAccount($companyId, $accountName, $accountId = 0)
    {
        $companyId = (int) $companyId;
        $accountName = trim((string) $accountName);
        $accountId = (int) $accountId;
        $row = null;

        /*
         * Resolve against finance_gl_accounts first because it is the General Ledger
         * canonical Chart of Accounts. Name/code matching intentionally runs before ID
         * matching so an ID from an old finance_accounts dropdown cannot accidentally
         * point to a different GL account with the same numeric id.
         */
        if ($this->tableExists('finance_gl_accounts')) {
            if ($accountName !== '') {
                $row = $this->findGlAccountByNameOrCode($companyId, $accountName);
            }

            if (!$row && $accountId > 0) {
                $row = $this->findGlAccountById($companyId, $accountId);
            }

            if ($row) {
                return $this->normalizeResolvedAccount($row);
            }
        }

        if ($this->tableExists('finance_accounts')) {
            $legacy = null;

            if ($accountName !== '') {
                $legacy = $this->findLegacyFinanceAccountByNameOrCode($companyId, $accountName);
            }

            if (!$legacy && $accountId > 0) {
                $legacy = $this->findLegacyFinanceAccountById($companyId, $accountId);
            }

            if ($legacy) {
                $mapped = $this->mapLegacyAccountToGl($companyId, $legacy);
                return $this->normalizeResolvedAccount($mapped ?: $legacy);
            }
        }

        if ($this->tableExists('finance_voucher_accounts') && $accountName !== '') {
            $legacyVoucher = $this->db->table('finance_voucher_accounts')
                ->where('company_id', $companyId)
                ->where('account_name', $accountName)
                ->get()
                ->getRowArray();

            if ($legacyVoucher) {
                $mapped = $this->mapLegacyAccountToGl($companyId, $legacyVoucher);
                return $this->normalizeResolvedAccount($mapped ?: $legacyVoucher);
            }
        }

        if ($accountName === '' && $accountId > 0) {
            $accountName = '#' . $accountId;
        }

        throw new \RuntimeException('Account not found in Finance Chart of Accounts: ' . $accountName);
    }

    protected function findGlAccountByNameOrCode($companyId, $nameOrCode)
    {
        if (!$this->tableExists('finance_gl_accounts')) {
            return null;
        }

        $nameOrCode = trim((string) $nameOrCode);
        if ($nameOrCode === '') {
            return null;
        }

        $fields = $this->tableFields('finance_gl_accounts');
        $builder = $this->db->table('finance_gl_accounts')
            ->where('company_id', (int) $companyId)
            ->groupStart()
                ->where('account_name', $nameOrCode)
                ->orWhere('account_code', $nameOrCode)
            ->groupEnd();

        if (isset($fields['status'])) {
            $builder->where('status', 'active');
        }
        if (isset($fields['deleted_at'])) {
            $builder->where('deleted_at', null);
        }

        return $builder->orderBy('id', 'ASC')->get()->getRowArray();
    }

    protected function findGlAccountById($companyId, $accountId)
    {
        if (!$this->tableExists('finance_gl_accounts') || (int) $accountId <= 0) {
            return null;
        }

        $fields = $this->tableFields('finance_gl_accounts');
        $builder = $this->db->table('finance_gl_accounts')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $accountId);

        if (isset($fields['status'])) {
            $builder->where('status', 'active');
        }
        if (isset($fields['deleted_at'])) {
            $builder->where('deleted_at', null);
        }

        return $builder->get()->getRowArray();
    }

    protected function findLegacyFinanceAccountByNameOrCode($companyId, $nameOrCode)
    {
        if (!$this->tableExists('finance_accounts')) {
            return null;
        }

        $nameOrCode = trim((string) $nameOrCode);
        if ($nameOrCode === '') {
            return null;
        }

        $fields = $this->tableFields('finance_accounts');
        $builder = $this->db->table('finance_accounts')
            ->where('company_id', (int) $companyId)
            ->groupStart()
                ->where('account_name', $nameOrCode)
                ->orWhere('account_code', $nameOrCode)
            ->groupEnd();

        if (isset($fields['is_active'])) {
            $builder->where('is_active', 1);
        }

        return $builder->orderBy('id', 'ASC')->get()->getRowArray();
    }

    protected function findLegacyFinanceAccountById($companyId, $accountId)
    {
        if (!$this->tableExists('finance_accounts') || (int) $accountId <= 0) {
            return null;
        }

        $fields = $this->tableFields('finance_accounts');
        $builder = $this->db->table('finance_accounts')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $accountId);

        if (isset($fields['is_active'])) {
            $builder->where('is_active', 1);
        }

        return $builder->get()->getRowArray();
    }

    protected function mapLegacyAccountToGl($companyId, array $legacy)
    {
        if (!$this->tableExists('finance_gl_accounts')) {
            return null;
        }

        $code = trim((string) ($legacy['account_code'] ?? ''));
        $name = trim((string) ($legacy['account_name'] ?? ''));

        if ($code !== '') {
            $row = $this->findGlAccountByNameOrCode((int) $companyId, $code);
            if ($row) {
                return $row;
            }
        }

        if ($name !== '') {
            $row = $this->findGlAccountByNameOrCode((int) $companyId, $name);
            if ($row) {
                return $row;
            }
        }

        return null;
    }

    protected function normalizeResolvedAccount(array $row)
    {
        return array(
            'account_id' => isset($row['id']) ? (int) $row['id'] : null,
            'account_code' => isset($row['account_code']) ? (string) $row['account_code'] : '',
            'account_name' => isset($row['account_name']) && trim((string) $row['account_name']) !== '' ? (string) $row['account_name'] : '',
        );
    }

    protected function postVoucherToLedger(array $voucher, $userId)
    {
        if (!$this->tableExists('finance_gl_ledger_entries')) {
            throw new \RuntimeException('finance_gl_ledger_entries table is missing.');
        }

        $voucherId = isset($voucher['id']) ? (int) $voucher['id'] : 0;
        $companyId = isset($voucher['company_id']) ? (int) $voucher['company_id'] : 1;
        $voucherNo = isset($voucher['voucher_no']) ? (string) $voucher['voucher_no'] : '';
        $now = date('Y-m-d H:i:s');

        // Section 8: never delete posted GL entries. Block recreate if rows already exist.
        if ($this->voucherHasLedgerEntries($companyId, $voucherId)) {
            throw new \RuntimeException('Posted General Ledger entries already exist for this voucher. Use reverse or adjustment — do not delete GL rows.');
        }

        $sourceType = trim((string) ($voucher['source_type'] ?? ''));
        if ($sourceType === '') {
            $sourceType = 'manual';
        }
        $sourceModule = trim((string) ($voucher['source_module'] ?? ''));
        if ($sourceModule === '') {
            $sourceModule = 'finance';
        }

        foreach ($voucher['lines'] as $line) {
            $debit = isset($line['debit']) ? (float) $line['debit'] : 0;
            $credit = isset($line['credit']) ? (float) $line['credit'] : 0;

            if ($debit <= 0 && $credit <= 0) {
                continue;
            }

            $entry = array(
                'company_id' => $companyId,
                'branch_id' => isset($voucher['branch_id']) && $voucher['branch_id'] !== '' ? (int) $voucher['branch_id'] : null,
                'ledger_date' => isset($voucher['voucher_date']) ? $voucher['voucher_date'] : date('Y-m-d'),
                'voucher_no' => $voucherNo,
                'voucher_id' => $voucherId,
                'voucher_line_id' => isset($line['id']) ? (int) $line['id'] : null,
                'account_id' => isset($line['account_id']) && $line['account_id'] !== '' ? (int) $line['account_id'] : null,
                'account_code' => isset($line['account_code']) ? $line['account_code'] : null,
                'account_name' => isset($line['account_name']) ? $line['account_name'] : '',
                'particulars' => isset($line['description']) && $line['description'] !== '' ? $line['description'] : (isset($voucher['narration']) ? $voucher['narration'] : null),
                'debit' => round($debit, 2),
                'credit' => round($credit, 2),
                'balance' => round($debit - $credit, 2),
                'status' => 'posted',
                'source_module' => $sourceModule,
                'source_type' => $sourceType,
                'source_id' => $voucherId > 0 ? $voucherId : null,
                'fiscal_year' => $this->resolveFiscalYearLabel($companyId, isset($voucher['voucher_date']) ? (string) $voucher['voucher_date'] : date('Y-m-d')),
                'created_by' => $userId ? (int) $userId : null,
                'updated_by' => $userId ? (int) $userId : null,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted_at' => null
            );

            $this->safeInsert('finance_gl_ledger_entries', $entry);
        }
    }

    protected function deleteLedgerEntriesForVoucher($voucherId, $voucherNo = null)
    {
        throw new \RuntimeException('Posted General Ledger entries are immutable. Reverse or adjust the voucher. GL rows are never deleted.');
    }

    /**
     * Public wrapper for the canonical voucher series allocator.
     * Used by AccountingEngine / posting engines so all new numbers share one path.
     */
    public function allocateVoucherNo($companyId, $type)
    {
        $type = strtolower(trim((string) $type));
        if ($type === '' || $type === 'all') {
            $type = 'journal';
        }
        try {
            $type = $this->normalizeVoucherType($type);
            if ($type === 'all') {
                $type = 'journal';
            }
        } catch (\Throwable $e) {
            $type = 'journal';
        }
        return $this->generateVoucherNo((int) $companyId, $type);
    }

    protected function findIdempotentVoucherRow($companyId, array $data)
    {
        if (!$this->tableExists('finance_vouchers')) {
            return null;
        }
        $companyId = (int) $companyId;
        $key = $this->resolveIdempotencyKey($data);
        try {
            if ($key !== '' && $this->db->fieldExists('idempotency_key', 'finance_vouchers')) {
                $byKey = $this->db->table('finance_vouchers')
                    ->where('company_id', $companyId)
                    ->where('idempotency_key', $key)
                    ->where('status !=', 'cancelled')
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRowArray();
                if (is_array($byKey) && !empty($byKey['id'])) {
                    return $byKey;
                }
            }
            $sourceModule = $this->resolveManualSourceModule($data, null);
            $sourceType = $this->resolveManualSourceType($data, null);
            $sourceId = isset($data['source_id']) && $data['source_id'] !== '' ? (int) $data['source_id'] : 0;
            if ($sourceModule !== '' && $sourceType !== '' && $sourceId > 0) {
                $bySource = $this->db->table('finance_vouchers')
                    ->where('company_id', $companyId)
                    ->where('source_module', $sourceModule)
                    ->where('source_type', $sourceType)
                    ->where('source_id', $sourceId)
                    ->where('status !=', 'cancelled')
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRowArray();
                if (is_array($bySource) && !empty($bySource['id'])) {
                    return $bySource;
                }
            }
        } catch (\Throwable $e) {
            // Non-fatal — create path continues.
        }
        return null;
    }

    protected function resolveIdempotencyKey(array $data)
    {
        if (isset($data['idempotency_key']) && trim((string) $data['idempotency_key']) !== '') {
            return trim((string) $data['idempotency_key']);
        }
        $sourceModule = isset($data['source_module']) ? trim((string) $data['source_module']) : '';
        $sourceType = isset($data['source_type']) ? trim((string) $data['source_type']) : '';
        $sourceId = isset($data['source_id']) && $data['source_id'] !== '' ? (int) $data['source_id'] : 0;
        if ($sourceModule !== '' && $sourceType !== '' && $sourceId > 0) {
            return $sourceModule . ':' . $sourceType . ':' . $sourceId;
        }
        return '';
    }

    protected function generateVoucherNo($companyId, $type)
    {
        $prefixMap = array(
            'payment' => 'PV',
            'receipt' => 'RV',
            'journal' => 'JV',
            'contra' => 'CV',
            'purchase' => 'PUR',
            'sales' => 'SAL',
            'debit_note' => 'DN',
            'credit_note' => 'CN',
            'opening' => 'OPN',
            'adjustment' => 'ADJ'
        );

        $prefix = isset($prefixMap[$type]) ? $prefixMap[$type] : 'VCH';

        $row = $this->db->query(
            'SELECT * FROM finance_voucher_series WHERE company_id = ? AND voucher_type = ? FOR UPDATE',
            array((int) $companyId, $type)
        )->getRowArray();

        if (!$row) {
            $this->db->table('finance_voucher_series')->insert(array(
                'company_id' => (int) $companyId,
                'voucher_type' => $type,
                'prefix' => $prefix,
                'next_no' => 1,
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ));

            $row = array(
                'id' => $this->db->insertID(),
                'prefix' => $prefix,
                'next_no' => 1
            );
        }

        $nextNo = (int) $row['next_no'];
        $finalPrefix = isset($row['prefix']) && $row['prefix'] !== '' ? $row['prefix'] : $prefix;
        $yearPart = $this->resolveFiscalYearLabel((int) $companyId, date('Y-m-d'));
        if (preg_match('/^(\d{4})-(\d{2,4})$/', $yearPart, $fyMatch)) {
            $yearPart = $fyMatch[1] . '-' . substr($fyMatch[2], -2);
        }
        $voucherNo = $finalPrefix . '-' . $yearPart . '-' . str_pad((string) $nextNo, 4, '0', STR_PAD_LEFT);

        $this->db->table('finance_voucher_series')
            ->where('id', (int) $row['id'])
            ->update(array(
                'next_no' => $nextNo + 1,
                'updated_at' => date('Y-m-d H:i:s')
            ));

        return $voucherNo;
    }

    protected function resolveFiscalYearLabel(int $companyId, string $date): string
    {
        $date = substr(trim($date), 0, 10);
        if ($date === '') {
            $date = date('Y-m-d');
        }
        try {
            $lock = new \App\Services\finance\FinancePeriodLockService($this->db);
            $label = $lock->fiscalYearForDate($date);
            if (trim((string) $label) !== '') {
                return (string) $label;
            }
        } catch (\Throwable $e) {
            // Fall through to April-start default.
        }
        $time = strtotime($date);
        if ($time === false) {
            $time = time();
        }
        $month = (int) date('n', $time);
        $year = (int) date('Y', $time);
        if ($month >= 4) {
            return $year . '-' . ($year + 1);
        }
        return ($year - 1) . '-' . $year;
    }

    protected function normalizeVoucherType($type)
    {
        $type = strtolower(trim((string) $type));
        $allowed = array('all', 'payment', 'receipt', 'journal', 'contra', 'purchase', 'sales', 'debit_note', 'credit_note', 'opening', 'adjustment');

        if (!in_array($type, $allowed, true)) {
            throw new \RuntimeException('Invalid voucher type.');
        }

        return $type;
    }

    protected function coerceVoucherTypeForStorage($type)
    {
        $type = strtolower(trim((string) $type));
        $allowed = array(
            'payment', 'receipt', 'journal', 'contra',
            'purchase', 'sales', 'debit_note', 'credit_note', 'opening', 'adjustment',
        );
        if (!in_array($type, $allowed, true)) {
            return 'journal';
        }

        // After VARCHAR widen, store the real type. Only fall back if ENUM still rejects it.
        try {
            $fieldData = $this->db->getFieldData('finance_vouchers');
            foreach ($fieldData as $field) {
                if ((string) ($field->name ?? '') !== 'voucher_type') {
                    continue;
                }
                $dbType = strtolower((string) ($field->type ?? ''));
                if (strpos($dbType, 'enum') === false) {
                    return $type;
                }
                if (strpos($dbType, "'" . $type . "'") !== false) {
                    return $type;
                }
                // Narrow ENUM still present — widen once more then keep intended type.
                try {
                    $this->db->query("ALTER TABLE `finance_vouchers` MODIFY COLUMN `voucher_type` VARCHAR(40) NOT NULL");
                    if (method_exists($this->db, 'resetDataCache')) {
                        $this->db->resetDataCache();
                    }
                } catch (\Throwable $e) {
                    // ignore
                }
                return $type;
            }
        } catch (\Throwable $e) {
            return $type;
        }
        return $type;
    }

    protected function normalizeStatus($status)
    {
        $status = strtolower(trim((string) $status));
        $allowed = array('draft', 'pending_approval', 'approved', 'posted', 'cancelled', 'reversed', 'rejected');
        if ($status === 'pending' || $status === 'submit' || $status === 'submitted') {
            return 'pending_approval';
        }
        if ($status === 'reject') {
            return 'rejected';
        }

        if (!in_array($status, $allowed, true)) {
            return 'draft';
        }

        return $status;
    }

    /**
     * Standalone manual vouchers default to finance/manual.
     * Integrated vouchers that already carry source_* are preserved.
     */
    protected function resolveManualSourceModule(array $data, $existing = null)
    {
        if (isset($data['source_module']) && trim((string) $data['source_module']) !== '') {
            return trim((string) $data['source_module']);
        }
        if ($existing !== null && trim((string) $existing) !== '') {
            return trim((string) $existing);
        }
        return 'finance';
    }

    protected function resolveManualSourceType(array $data, $existing = null)
    {
        if (isset($data['source_type']) && trim((string) $data['source_type']) !== '') {
            return trim((string) $data['source_type']);
        }
        if ($existing !== null && trim((string) $existing) !== '') {
            return trim((string) $existing);
        }
        return 'manual';
    }

    protected function safeInsert($table, array $data)
    {
        $filtered = $this->filterColumns($table, $data);
        return $this->db->table($table)->insert($filtered);
    }

    protected function safeUpdate($table, array $where, array $data)
    {
        $filtered = $this->filterColumns($table, $data);
        $builder = $this->db->table($table);

        foreach ($where as $field => $value) {
            $builder->where($field, $value);
        }

        return $builder->update($filtered);
    }

    protected function filterColumns($table, array $data)
    {
        $columns = $this->tableFields($table);
        $filtered = array();

        foreach ($data as $key => $value) {
            if (isset($columns[$key])) {
                $filtered[$key] = $value;
            }
        }

        return $filtered;
    }

    protected function tableFields($table)
    {
        if (!isset($this->fieldCache[$table])) {
            $fields = array();
            try {
                foreach ($this->db->getFieldNames($table) as $field) {
                    $fields[$field] = true;
                }
            } catch (\Throwable $e) {
                $fields = array();
            }
            $this->fieldCache[$table] = $fields;
        }

        return $this->fieldCache[$table];
    }

    protected function tableExists($table)
    {
        try {
            return $this->db->tableExists($table);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
