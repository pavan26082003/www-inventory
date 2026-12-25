<?php

namespace App\Services\finance;

use Config\Finance_Database;

/**
 * Builds and lists Finance payment receipts / bank confirmations.
 *
 * Important behaviour:
 * - Every paid bank payment gets one bulk/master receipt row.
 * - HRMS payroll bulk payments also get one row per employee transaction when
 *   employee lines exist in the ERP Universal request items/payload.
 * - The service is read-safe: listReceipts() will auto-backfill missing receipt
 *   rows from already paid bank payments so the UI never loses receipts.
 */
class FinanceBankPaymentReceiptService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    protected string $receiptTable = 'finance_bank_payment_receipts';

    public function __construct($db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
    }

    public function listReceipts(int $companyId, array $filters = array()): array
    {
        $this->ensureReceiptTable();
        $this->syncPaidPayments($companyId, 250);

        $builder = $this->db->table($this->receiptTable)
            ->where('company_id', $companyId)
            ->orderBy('paid_at', 'DESC')
            ->orderBy('receipt_type', 'ASC')
            ->orderBy('id', 'DESC');

        $q = trim((string)($filters['q'] ?? $filters['search'] ?? ''));
        if ($q !== '') {
            $builder->groupStart()
                ->like('receipt_no', $q)
                ->orLike('payment_request_no', $q)
                ->orLike('erp_request_no', $q)
                ->orLike('payee_name', $q)
                ->orLike('payee_code', $q)
                ->orLike('bank_reference_no', $q)
                ->orLike('utr_no', $q)
                ->groupEnd();
        }

        $type = strtolower(trim((string)($filters['type'] ?? '')));
        if ($type !== '' && $type !== 'all') {
            $builder->where('receipt_type', $type);
        }

        $status = strtolower(trim((string)($filters['status'] ?? '')));
        if ($status !== '' && $status !== 'all') {
            $builder->where('payment_status', $status);
        }

        $source = strtolower(trim((string)($filters['source_module'] ?? '')));
        if ($source !== '' && $source !== 'all') {
            $builder->where('source_module', $source);
        }

        $limit = (int)($filters['limit'] ?? 300);
        if ($limit <= 0 || $limit > 500) {
            $limit = 300;
        }

        $rows = $builder->limit($limit)->get()->getResultArray();

        $summaryRows = $this->db->table($this->receiptTable)
            ->select('receipt_type, COUNT(*) AS count_rows, COALESCE(SUM(amount),0) AS total_amount')
            ->where('company_id', $companyId)
            ->groupBy('receipt_type')
            ->get()->getResultArray();

        $summary = array(
            'total_rows' => 0,
            'total_amount' => 0.00,
            'bulk_rows' => 0,
            'bulk_amount' => 0.00,
            'individual_rows' => 0,
            'individual_amount' => 0.00,
        );
        foreach ($summaryRows as $row) {
            $count = (int)($row['count_rows'] ?? 0);
            $amount = round((float)($row['total_amount'] ?? 0), 2);
            $summary['total_rows'] += $count;
            $summary['total_amount'] += $amount;
            if ((string)($row['receipt_type'] ?? '') === 'bulk') {
                $summary['bulk_rows'] += $count;
                $summary['bulk_amount'] += $amount;
            } else {
                $summary['individual_rows'] += $count;
                $summary['individual_amount'] += $amount;
            }
        }
        // Do not double-count bulk payroll payments and employee transaction rows.
        // Accounting/display total should be bulk amount when bulk rows exist; individual rows are only bank-credit breakup.
        $summary['raw_receipt_row_amount'] = round((float)$summary['total_amount'], 2);
        $summary['accounting_total_amount'] = $summary['bulk_rows'] > 0
            ? round((float)$summary['bulk_amount'], 2)
            : round((float)$summary['individual_amount'], 2);
        $summary['total_amount'] = $summary['accounting_total_amount'];
        $summary['breakup_amount'] = round((float)$summary['individual_amount'], 2);
        $summary['double_count_safe'] = true;

        return array(
            'success' => true,
            'rows' => $rows,
            'summary' => $summary,
        );
    }

    public function syncPaidPayments(int $companyId, int $limit = 200): array
    {
        $this->ensureReceiptTable();
        if (!$this->db->tableExists('finance_bank_payment_requests')) {
            return array('success' => false, 'synced' => 0, 'message' => 'finance_bank_payment_requests table not found.');
        }

        $rows = $this->db->table('finance_bank_payment_requests')
            ->where('company_id', $companyId)
            ->where('status', 'paid')
            ->orderBy('id', 'DESC')
            ->limit($limit > 0 ? $limit : 200)
            ->get()->getResultArray();

        $synced = 0;
        $details = array();
        foreach ($rows as $row) {
            $res = $this->syncPayment($row);
            if (!empty($res['success'])) {
                $synced++;
            }
            $details[] = $res;
        }

        return array('success' => true, 'synced' => $synced, 'checked' => count($rows), 'details' => $details);
    }

    public function syncPayment(array $paymentRow): array
    {
        $this->ensureReceiptTable();

        $paymentId = (int)($paymentRow['id'] ?? 0);
        $companyId = (int)($paymentRow['company_id'] ?? 1);
        if ($paymentId <= 0 || $companyId <= 0) {
            return array('success' => false, 'message' => 'Invalid payment row.');
        }

        $status = strtolower(trim((string)($paymentRow['status'] ?? '')));
        if ($status !== 'paid') {
            return array('success' => false, 'skipped' => true, 'message' => 'Payment is not paid.');
        }

        $erpRequestNo = $this->resolveErpRequestNo($paymentRow);
        $requestMeta = $erpRequestNo !== '' ? $this->fetchErpRequestMeta($erpRequestNo) : array();
        $correlationId = (string)($requestMeta['correlation_id'] ?? '');
        $paymentRequestNo = (string)($paymentRow['payment_request_no'] ?? '');
        $bulkReceiptNo = $this->receiptNoFromPaymentNo($paymentRequestNo, $paymentId);
        $paidAt = (string)($paymentRow['paid_at'] ?? $paymentRow['callback_sent_at'] ?? date('Y-m-d H:i:s'));
        $amount = round((float)($paymentRow['amount'] ?? 0), 2);
        $sourceModule = strtolower(trim((string)($paymentRow['source_module'] ?? ($requestMeta['source_module'] ?? 'finance'))));
        if ($sourceModule === '') {
            $sourceModule = strtolower(trim((string)($requestMeta['source_module'] ?? 'finance')));
        }
        $bankRef = (string)($paymentRow['bank_reference_no'] ?? '');
        $isPayrollBulk = $this->isPayrollBulkPayment($paymentRow, $requestMeta, $erpRequestNo, $sourceModule);
        $payrollAudit = $isPayrollBulk ? $this->extractPayrollAuditLines($erpRequestNo) : array();

        $bulk = array(
            'company_id' => $companyId,
            'bank_payment_id' => $paymentId,
            'payment_request_no' => $paymentRequestNo,
            'receipt_no' => $bulkReceiptNo,
            'receipt_type' => 'bulk',
            'parent_receipt_no' => null,
            'source_module' => $sourceModule,
            'erp_request_no' => $erpRequestNo !== '' ? $erpRequestNo : null,
            'correlation_id' => $correlationId !== '' ? $correlationId : null,
            'payee_type' => (string)($paymentRow['payee_type'] ?? 'payroll'),
            'payee_id' => !empty($paymentRow['payee_id']) ? (int)$paymentRow['payee_id'] : null,
            'payee_code' => null,
            'payee_name' => (string)($paymentRow['payee_name'] ?? 'Payment Payee'),
            'department_name' => null,
            'designation' => null,
            'amount' => $amount,
            'currency_code' => (string)($paymentRow['currency_code'] ?? 'INR'),
            'payment_mode' => (string)($paymentRow['payment_mode'] ?? 'NEFT'),
            'bank_reference_no' => $bankRef,
            'utr_no' => $bankRef,
            'beneficiary_account_no' => (string)($paymentRow['beneficiary_account_no'] ?? ''),
            'beneficiary_ifsc' => (string)($paymentRow['beneficiary_ifsc'] ?? ''),
            'payment_status' => 'paid',
            'paid_at' => $paidAt,
            'voucher_no' => (string)($paymentRow['voucher_no'] ?? ''),
            'receipt_file_path' => $this->receiptFilePath($paymentRow, $bulkReceiptNo),
            'metadata_json' => json_encode(array(
                'source' => 'bulk_bank_payment',
                'payment_row_id' => $paymentId,
                'payment_row' => $paymentRow,
                'erp_request' => $requestMeta,
                'payroll_audit' => $payrollAudit,
            ), JSON_UNESCAPED_SLASHES),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        );
        $this->upsertReceipt($bulk);

        $employees = $this->extractPayrollEmployees($paymentRow, $requestMeta, $erpRequestNo);

        if ($isPayrollBulk && !empty($employees)) {
            // Rebuild the employee rows every time a paid HRMS payroll receipt is synced.
            // This fixes old partial/duplicate receipts created before the ERP item payload mapping was corrected.
            $this->purgeIndividualReceiptsForPayment($companyId, $paymentId, $bulkReceiptNo);
        }

        $individualCount = 0;
        $individualTotal = 0.00;
        foreach ($employees as $idx => $employee) {
            $lineNo = (int)($employee['line_no'] ?? ($idx + 1));
            $empCode = trim((string)($employee['employee_code'] ?? $employee['item_code'] ?? ('EMP' . str_pad((string)$lineNo, 3, '0', STR_PAD_LEFT))));
            $empName = trim((string)($employee['employee_name'] ?? $employee['item_name'] ?? ('Employee ' . $lineNo)));
            $empAmount = round((float)($employee['net_pay'] ?? $employee['amount'] ?? $employee['total_amount'] ?? 0), 2);
            if ($empAmount <= 0) {
                continue;
            }
            $receiptNo = $this->employeeReceiptNo($bulkReceiptNo, $lineNo, $empCode, $empName);
            $row = array(
                'company_id' => $companyId,
                'bank_payment_id' => $paymentId,
                'payment_request_no' => $paymentRequestNo,
                'receipt_no' => $receiptNo,
                'receipt_type' => 'individual',
                'parent_receipt_no' => $bulkReceiptNo,
                'source_module' => $sourceModule,
                'erp_request_no' => $erpRequestNo !== '' ? $erpRequestNo : null,
                'correlation_id' => $correlationId !== '' ? $correlationId : null,
                'payee_type' => 'employee',
                'payee_id' => !empty($employee['employee_id']) ? (int)$employee['employee_id'] : null,
                'payee_code' => $empCode,
                'payee_name' => $empName,
                'department_name' => (string)($employee['department'] ?? $employee['department_name'] ?? ''),
                'designation' => (string)($employee['designation'] ?? $employee['role'] ?? ''),
                'amount' => $empAmount,
                'currency_code' => (string)($paymentRow['currency_code'] ?? 'INR'),
                'payment_mode' => (string)($paymentRow['payment_mode'] ?? 'NEFT'),
                'bank_reference_no' => $this->employeeBankRef($bankRef, $lineNo, $empCode),
                'utr_no' => $this->employeeBankRef($bankRef, $lineNo, $empCode),
                'beneficiary_account_no' => (string)($employee['bank_account_no'] ?? $employee['account_number_masked'] ?? $employee['beneficiary_account_no'] ?? ''),
                'beneficiary_ifsc' => (string)($employee['ifsc'] ?? $employee['ifsc_code'] ?? $employee['beneficiary_ifsc'] ?? ''),
                'payment_status' => 'paid',
                'paid_at' => $paidAt,
                'voucher_no' => (string)($paymentRow['voucher_no'] ?? ''),
                'receipt_file_path' => $this->receiptFilePath($paymentRow, $receiptNo),
                'metadata_json' => json_encode(array(
                    'source' => 'hrms_employee_bank_transaction',
                    'employee' => $employee,
                    'parent_receipt_no' => $bulkReceiptNo,
                    'payment_row_id' => $paymentId,
                ), JSON_UNESCAPED_SLASHES),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            );
            $this->upsertReceipt($row);
            $individualCount++;
            $individualTotal = round($individualTotal + $empAmount, 2);
        }

        if ($individualCount > 0) {
            $bulk['metadata_json'] = json_encode(array(
                'source' => 'bulk_bank_payment',
                'payment_row_id' => $paymentId,
                'payment_row' => $paymentRow,
                'erp_request' => $requestMeta,
                'employee_transaction_count' => $individualCount,
                'employee_transaction_total' => $individualTotal,
                'employee_transaction_variance' => round($individualTotal - $amount, 2),
                'employee_transaction_status' => abs($individualTotal - $amount) <= 0.01 ? 'matched' : 'mismatch',
                'payroll_audit' => $payrollAudit,
            ), JSON_UNESCAPED_SLASHES);
            $this->upsertReceipt($bulk);
        }

        return array(
            'success' => true,
            'bank_payment_id' => $paymentId,
            'bulk_receipt_no' => $bulkReceiptNo,
            'erp_request_no' => $erpRequestNo,
            'individual_receipts' => $individualCount,
        );
    }

    protected function ensureReceiptTable(): void
    {
        if ($this->db->tableExists($this->receiptTable)) {
            return;
        }

        $sql = "CREATE TABLE IF NOT EXISTS `{$this->receiptTable}` (
            `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
            `company_id` bigint UNSIGNED NOT NULL,
            `bank_payment_id` bigint UNSIGNED NOT NULL,
            `payment_request_no` varchar(80) DEFAULT NULL,
            `receipt_no` varchar(120) NOT NULL,
            `receipt_type` varchar(30) NOT NULL DEFAULT 'bulk',
            `parent_receipt_no` varchar(120) DEFAULT NULL,
            `source_module` varchar(80) DEFAULT NULL,
            `erp_request_no` varchar(120) DEFAULT NULL,
            `correlation_id` varchar(120) DEFAULT NULL,
            `payee_type` varchar(40) DEFAULT NULL,
            `payee_id` bigint UNSIGNED DEFAULT NULL,
            `payee_code` varchar(120) DEFAULT NULL,
            `payee_name` varchar(190) NOT NULL,
            `department_name` varchar(160) DEFAULT NULL,
            `designation` varchar(160) DEFAULT NULL,
            `amount` decimal(15,2) NOT NULL DEFAULT '0.00',
            `currency_code` varchar(8) NOT NULL DEFAULT 'INR',
            `payment_mode` varchar(40) DEFAULT NULL,
            `bank_reference_no` varchar(160) DEFAULT NULL,
            `utr_no` varchar(160) DEFAULT NULL,
            `beneficiary_account_no` varchar(120) DEFAULT NULL,
            `beneficiary_ifsc` varchar(40) DEFAULT NULL,
            `payment_status` varchar(40) NOT NULL DEFAULT 'paid',
            `paid_at` datetime DEFAULT NULL,
            `voucher_no` varchar(100) DEFAULT NULL,
            `receipt_file_path` varchar(500) DEFAULT NULL,
            `metadata_json` longtext,
            `created_at` datetime DEFAULT NULL,
            `updated_at` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_fin_bank_receipt_company_no` (`company_id`,`receipt_no`),
            KEY `idx_fin_bank_receipt_payment` (`bank_payment_id`),
            KEY `idx_fin_bank_receipt_erp` (`erp_request_no`),
            KEY `idx_fin_bank_receipt_type` (`receipt_type`),
            KEY `idx_fin_bank_receipt_paid` (`paid_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $this->db->query($sql);
    }

    protected function upsertReceipt(array $row): void
    {
        $existing = $this->db->table($this->receiptTable)
            ->where('company_id', (int)$row['company_id'])
            ->where('receipt_no', (string)$row['receipt_no'])
            ->get(1)->getRowArray();

        $update = $row;
        unset($update['created_at']);
        $update['updated_at'] = date('Y-m-d H:i:s');

        if ($existing) {
            $this->db->table($this->receiptTable)->where('id', (int)$existing['id'])->update($update);
        } else {
            $this->db->table($this->receiptTable)->insert($row);
        }
    }

    protected function purgeIndividualReceiptsForPayment(int $companyId, int $paymentId, string $bulkReceiptNo): void
    {
        try {
            $this->db->table($this->receiptTable)
                ->where('company_id', $companyId)
                ->where('bank_payment_id', $paymentId)
                ->where('receipt_type', 'individual')
                ->delete();
        } catch (\Throwable $e) {
            try {
                $this->db->table($this->receiptTable)
                    ->where('company_id', $companyId)
                    ->where('parent_receipt_no', $bulkReceiptNo)
                    ->where('receipt_type', 'individual')
                    ->delete();
            } catch (\Throwable $ignored) {
            }
        }
    }

    protected function employeeReceiptNo(string $bulkReceiptNo, int $lineNo, string $empCode, string $empName = ''): string
    {
        $lineNo = $lineNo > 0 ? $lineNo : 0;
        $cleanCode = preg_replace('/[^A-Z0-9]+/i', '', strtoupper(trim($empCode)));
        if ($cleanCode === '') {
            $cleanCode = preg_replace('/[^A-Z0-9]+/i', '', strtoupper(trim($empName)));
        }
        if ($cleanCode === '') {
            $cleanCode = 'EMP';
        }

        // Include line number to prevent two employees with blank/duplicate employee_code from overwriting each other.
        return $bulkReceiptNo . '-L' . str_pad((string)$lineNo, 3, '0', STR_PAD_LEFT) . '-' . substr($cleanCode, 0, 32);
    }

    protected function isPayrollBulkPayment(array $paymentRow, array $requestMeta, string $erpRequestNo, string $sourceModule = ''): bool
    {
        $sourceModule = strtolower(trim($sourceModule !== '' ? $sourceModule : (string)($paymentRow['source_module'] ?? ($requestMeta['source_module'] ?? ''))));
        $payeeType = strtolower(trim((string)($paymentRow['payee_type'] ?? '')));
        $requestType = strtolower(trim((string)($requestMeta['request_type'] ?? '')));

        return $sourceModule === 'hrms'
            || $payeeType === 'payroll'
            || $requestType === 'payroll_payment'
            || stripos($erpRequestNo, 'ERP-REQ-HRMS-PAY') === 0;
    }

    protected function receiptNoFromPaymentNo(string $paymentNo, int $paymentId): string
    {
        $paymentNo = trim($paymentNo);
        if ($paymentNo !== '') {
            return preg_replace('/^BP-/i', 'RCP-', $paymentNo);
        }
        return 'RCP-' . date('Ymd') . '-' . str_pad((string)$paymentId, 4, '0', STR_PAD_LEFT);
    }

    protected function employeeBankRef(string $bankRef, int $lineNo, string $empCode = ''): string
    {
        $bankRef = trim($bankRef);
        $empCode = preg_replace('/[^A-Z0-9]+/i', '', strtoupper(trim($empCode)));
        if ($empCode === '') {
            $empCode = 'E' . str_pad((string)$lineNo, 3, '0', STR_PAD_LEFT);
        }
        if ($bankRef === '') {
            return 'BANK-TXN-' . date('Ymd') . '-' . $empCode;
        }
        return $bankRef . '-' . $empCode;
    }

    protected function resolveErpRequestNo(array $paymentRow): string
    {
        $payload = json_decode((string)($paymentRow['payload_json'] ?? ''), true);
        $candidates = array(
            $paymentRow['erp_request_no'] ?? '',
            $paymentRow['callback_reference'] ?? '',
            $paymentRow['source_ref_no'] ?? '',
            is_array($payload) ? ($payload['identity']['erp_request_no'] ?? '') : '',
            is_array($payload) ? ($payload['erp_request_no'] ?? '') : '',
            is_array($payload) ? ($payload['callback']['callback_reference'] ?? '') : '',
            is_array($payload) ? ($payload['source_payload']['identity']['erp_request_no'] ?? '') : '',
            is_array($payload) ? ($payload['source_payload']['callback']['callback_reference'] ?? '') : '',
            is_array($payload) ? ($payload['finance_request']['callback_reference'] ?? '') : '',
        );
        foreach ($candidates as $candidate) {
            $candidate = trim((string)$candidate);
            if ($candidate !== '' && preg_match('/^ERP-REQ-/i', $candidate)) {
                return $candidate;
            }
        }

        if (strtolower((string)($paymentRow['source_module'] ?? '')) === 'hrms') {
            $found = $this->lookupLatestHrmsRequestByAmount($paymentRow);
            if ($found !== '') {
                return $found;
            }
        }
        return '';
    }

    protected function lookupLatestHrmsRequestByAmount(array $paymentRow): string
    {
        try {
            $erpDb = $this->erpDbName();
            $amount = round((float)($paymentRow['amount'] ?? 0), 2);
            $companyId = (int)($paymentRow['company_id'] ?? 1);
            $sql = 'SELECT request_no FROM `' . str_replace('`', '``', $erpDb) . '`.`erp_requests` '
                . 'WHERE source_module = ? AND target_module = ? AND request_type = ? AND request_no LIKE ? '
                . 'AND (company_id = ? OR brand_id = ? OR ? = 0) '
                . 'AND (ABS(COALESCE(total_estimated_amount,0) - ?) < 0.01 OR COALESCE(total_estimated_amount,0) = 0) '
                . 'ORDER BY id DESC LIMIT 1';
            $row = $this->db->query($sql, array('hrms', 'finance', 'payroll_payment', 'ERP-REQ-HRMS-PAY%', $companyId, $companyId, $companyId, $amount))->getRowArray();
            return !empty($row['request_no']) ? (string)$row['request_no'] : '';
        } catch (\Throwable $e) {
            return '';
        }
    }

    protected function fetchErpRequestMeta(string $erpRequestNo): array
    {
        if ($erpRequestNo === '') {
            return array();
        }
        try {
            $erpDb = $this->erpDbName();
            $row = $this->db->query(
                'SELECT * FROM `' . str_replace('`', '``', $erpDb) . '`.`erp_requests` WHERE request_no = ? LIMIT 1',
                array($erpRequestNo)
            )->getRowArray();
            return is_array($row) ? $row : array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function extractPayrollEmployees(array $paymentRow, array $requestMeta, string $erpRequestNo): array
    {
        $employees = array();
        $seen = array();

        $payload = json_decode((string)($paymentRow['payload_json'] ?? ''), true);
        if (is_array($payload)) {
            $this->collectEmployeeRows($payload, $employees, $seen);
        }
        foreach (array('request_payload_json', 'response_payload_json') as $field) {
            if (!empty($requestMeta[$field])) {
                $decoded = json_decode((string)$requestMeta[$field], true);
                if (is_array($decoded)) {
                    $this->collectEmployeeRows($decoded, $employees, $seen);
                }
            }
        }

        if ($erpRequestNo !== '') {
            try {
                $erpDb = $this->erpDbName();
                $req = $this->db->query(
                    'SELECT id FROM `' . str_replace('`', '``', $erpDb) . '`.`erp_requests` WHERE request_no = ? LIMIT 1',
                    array($erpRequestNo)
                )->getRowArray();
                if (!empty($req['id'])) {
                    $items = $this->db->query(
                        'SELECT line_no,item_code,item_name,estimated_total,item_snapshot_json,line_payload_json FROM `' . str_replace('`', '``', $erpDb) . '`.`erp_request_items` WHERE request_id = ? ORDER BY line_no ASC, id ASC',
                        array((int)$req['id'])
                    )->getResultArray();
                    foreach ($items as $item) {
                        $snap = json_decode((string)($item['item_snapshot_json'] ?? ''), true);
                        $linePayload = json_decode((string)($item['line_payload_json'] ?? ''), true);

                        $candidate = array();
                        if (is_array($snap)) {
                            $candidate = $snap;
                        }
                        if (is_array($linePayload)) {
                            $candidate = array_replace_recursive($candidate, $linePayload);
                        }

                        if (!empty($candidate['employee']) && is_array($candidate['employee'])) {
                            $candidate = array_merge($candidate, $candidate['employee']);
                        }

                        $candidate['line_no'] = (int)($item['line_no'] ?? 0);
                        $candidate['item_code'] = (string)($item['item_code'] ?? '');
                        $candidate['item_name'] = (string)($item['item_name'] ?? '');
                        $candidate['estimated_total'] = round((float)($item['estimated_total'] ?? 0), 2);
                        $candidate['total_amount'] = round((float)($item['estimated_total'] ?? 0), 2);
                        $this->addEmployeeCandidate($candidate, $employees, $seen);
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        return array_values($employees);
    }

    protected function extractPayrollAuditLines(string $erpRequestNo): array
    {
        $summary = array(
            'payroll_employee_count' => 0,
            'bank_payment_employee_count' => 0,
            'no_payment_employee_count' => 0,
            'bank_payment_total' => 0.00,
            'no_payment_total' => 0.00,
            'no_payment_employees' => array(),
        );

        if ($erpRequestNo === '') {
            return $summary;
        }

        try {
            $erpDb = $this->erpDbName();
            $req = $this->db->query(
                'SELECT id FROM `' . str_replace('`', '``', $erpDb) . '`.`erp_requests` WHERE request_no = ? LIMIT 1',
                array($erpRequestNo)
            )->getRowArray();

            if (empty($req['id'])) {
                return $summary;
            }

            $items = $this->db->query(
                'SELECT line_no,item_code,item_name,estimated_total,item_snapshot_json,line_payload_json FROM `' . str_replace('`', '``', $erpDb) . '`.`erp_request_items` WHERE request_id = ? ORDER BY line_no ASC, id ASC',
                array((int)$req['id'])
            )->getResultArray();

            foreach ($items as $item) {
                $snap = json_decode((string)($item['item_snapshot_json'] ?? ''), true);
                $linePayload = json_decode((string)($item['line_payload_json'] ?? ''), true);
                $candidate = array();

                if (is_array($snap)) {
                    $candidate = $snap;
                }
                if (is_array($linePayload)) {
                    $candidate = array_replace_recursive($candidate, $linePayload);
                }

                $employee = !empty($candidate['employee']) && is_array($candidate['employee']) ? $candidate['employee'] : array();
                $bank = !empty($candidate['bank_payment']) && is_array($candidate['bank_payment']) ? $candidate['bank_payment'] : array();
                $salary = !empty($candidate['salary']) && is_array($candidate['salary']) ? $candidate['salary'] : array();
                $netPay = !empty($candidate['net_pay']) && is_array($candidate['net_pay']) ? $candidate['net_pay'] : array();

                $lineNo = (int)($item['line_no'] ?? 0);
                $code = trim((string)($employee['employee_code'] ?? $candidate['employee_code'] ?? $item['item_code'] ?? ''));
                $name = trim((string)($employee['employee_name'] ?? $candidate['employee_name'] ?? $item['item_name'] ?? $code));
                $netPayable = round((float)(
                    $netPay['net_payable']
                    ?? $salary['net_payable']
                    ?? $candidate['net_payable']
                    ?? $candidate['net_pay']
                    ?? $item['estimated_total']
                    ?? 0
                ), 2);
                $paymentAmount = round((float)(
                    $bank['payment_amount']
                    ?? $candidate['payment_amount']
                    ?? $netPayable
                    ?? 0
                ), 2);

                $paymentRequiredRaw = $bank['payment_required'] ?? $candidate['payment_required'] ?? null;
                $paymentRequired = $this->isTruthy($paymentRequiredRaw);
                if ($paymentRequiredRaw === null) {
                    $paymentRequired = $paymentAmount > 0;
                }

                $bankStatus = (string)($bank['bank_verification_status'] ?? $candidate['bank_status'] ?? '');
                $reason = trim((string)($bank['reason'] ?? $candidate['reason'] ?? ''));
                if ($reason === '' && (!$paymentRequired || $paymentAmount <= 0)) {
                    $reason = $netPayable <= 0 ? 'Zero net payable. No bank credit required.' : 'No bank payment required for this payroll line.';
                }

                $summary['payroll_employee_count']++;

                if ($paymentRequired && $paymentAmount > 0) {
                    $summary['bank_payment_employee_count']++;
                    $summary['bank_payment_total'] = round((float)$summary['bank_payment_total'] + $paymentAmount, 2);
                } else {
                    $summary['no_payment_employee_count']++;
                    $summary['no_payment_total'] = round((float)$summary['no_payment_total'] + $netPayable, 2);
                    $summary['no_payment_employees'][] = array(
                        'line_no' => $lineNo,
                        'employee_code' => $code,
                        'employee_name' => $name,
                        'net_payable' => $netPayable,
                        'payment_required' => false,
                        'payment_amount' => $paymentAmount,
                        'bank_status' => $bankStatus,
                        'reason' => $reason,
                    );
                }
            }
        } catch (\Throwable $e) {
            return $summary;
        }

        return $summary;
    }

    protected function isTruthy($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_numeric($value)) {
            return ((float)$value) > 0;
        }
        $value = strtolower(trim((string)$value));
        return in_array($value, array('1', 'true', 'yes', 'y', 'on', 'required'), true);
    }

    protected function collectEmployeeRows($data, array &$employees, array &$seen): void
    {
        if (!is_array($data)) {
            return;
        }

        if (!empty($data['employee']) && is_array($data['employee'])) {
            $candidate = array_merge($data, $data['employee']);
            $this->addEmployeeCandidate($candidate, $employees, $seen);
        }

        $this->addEmployeeCandidate($data, $employees, $seen);

        foreach ($data as $value) {
            if (is_array($value)) {
                $this->collectEmployeeRows($value, $employees, $seen);
            }
        }
    }

    protected function addEmployeeCandidate(array $candidate, array &$employees, array &$seen): void
    {
        $employee = !empty($candidate['employee']) && is_array($candidate['employee']) ? $candidate['employee'] : array();
        $salary = !empty($candidate['salary_structure']) && is_array($candidate['salary_structure'])
            ? $candidate['salary_structure']
            : (!empty($candidate['salary']) && is_array($candidate['salary']) ? $candidate['salary'] : array());
        $netPay = !empty($candidate['net_pay']) && is_array($candidate['net_pay'])
            ? $candidate['net_pay']
            : (!empty($candidate['salary']) && is_array($candidate['salary']) ? $candidate['salary'] : array());
        $bank = !empty($candidate['bank_payment']) && is_array($candidate['bank_payment']) ? $candidate['bank_payment'] : array();
        $statutory = !empty($candidate['statutory']) && is_array($candidate['statutory']) ? $candidate['statutory'] : array();

        $code = trim((string)($employee['employee_code'] ?? $candidate['employee_code'] ?? $candidate['item_code'] ?? ''));
        $name = trim((string)($employee['employee_name'] ?? $candidate['employee_name'] ?? $candidate['item_name'] ?? ''));
        $employeeId = (int)($employee['employee_id'] ?? $employee['hrms_user_id'] ?? $employee['factor_user_id'] ?? $candidate['employee_id'] ?? $candidate['hrms_user_id'] ?? $candidate['factor_user_id'] ?? $candidate['item_reference_id'] ?? 0);

        $amount = round((float)(
            $bank['payment_amount']
            ?? $netPay['net_payable']
            ?? $candidate['net_payable']
            ?? $candidate['net_pay']
            ?? $candidate['amount']
            ?? $candidate['total_amount']
            ?? $candidate['estimated_total']
            ?? 0
        ), 2);

        $looksEmployee = $employeeId > 0 || $code !== '' || $name !== '' || !empty($bank);
        if (!$looksEmployee || $amount <= 0) {
            return;
        }
        if ($code === '' && $employeeId > 0) {
            $code = 'EMP' . str_pad((string)$employeeId, 3, '0', STR_PAD_LEFT);
        }
        if ($name === '') {
            $name = $code !== '' ? $code : ('Employee ' . $employeeId);
        }

        $key = strtolower(($employeeId > 0 ? ('id:' . $employeeId) : '') . '|code:' . $code . '|amount:' . $amount);
        if (isset($seen[$key])) {
            return;
        }
        $seen[$key] = true;

        $accountMasked = (string)($bank['account_number_masked'] ?? '');
        $accountRaw = (string)($bank['account_number'] ?? $candidate['bank_account_no'] ?? $candidate['beneficiary_account_no'] ?? '');
        $accountToStore = $accountMasked !== '' ? $accountMasked : $this->maskAccountNumber($accountRaw);

        $employees[] = array(
            'line_no' => (int)($candidate['line_no'] ?? (count($employees) + 1)),
            'employee_id' => $employeeId > 0 ? $employeeId : null,
            'employee_code' => $code,
            'employee_name' => $name,
            'department' => (string)($employee['department'] ?? $employee['department_name'] ?? $candidate['department'] ?? $candidate['department_name'] ?? ''),
            'designation' => (string)($employee['designation'] ?? $candidate['designation'] ?? $candidate['role'] ?? ''),
            'net_pay' => $amount,
            'bank_name' => (string)($bank['bank_name'] ?? $candidate['bank_name'] ?? ''),
            'bank_account_no' => $accountToStore,
            'account_number_masked' => $accountToStore,
            'ifsc' => (string)($bank['ifsc_code'] ?? $candidate['ifsc'] ?? $candidate['beneficiary_ifsc'] ?? ''),
            'ifsc_code' => (string)($bank['ifsc_code'] ?? $candidate['ifsc'] ?? $candidate['beneficiary_ifsc'] ?? ''),
            'beneficiary_name' => (string)($bank['beneficiary_name'] ?? $bank['account_holder_name'] ?? $name),
            'bank_verification_status' => (string)($bank['bank_verification_status'] ?? ''),
            'salary_structure' => $salary,
            'deductions' => !empty($candidate['deductions']) && is_array($candidate['deductions']) ? $candidate['deductions'] : array(),
            'employer_contributions' => !empty($candidate['employer_contributions']) && is_array($candidate['employer_contributions']) ? $candidate['employer_contributions'] : array(),
            'statutory' => $statutory,
            'raw' => $candidate,
        );
    }

    protected function maskAccountNumber(string $accountNo): string
    {
        $accountNo = preg_replace('/\s+/', '', trim($accountNo));
        if ($accountNo === '') {
            return '';
        }
        $last4 = substr($accountNo, -4);
        return str_repeat('X', max(4, strlen($accountNo) - 4)) . $last4;
    }

    /**
     * Store receipt paths under files/users/{id}/finance/receipts/... (HRMS-style vault).
     */
    protected function receiptFilePath(array $paymentRow, string $receiptNo): string
    {
        $userId = (int) ($paymentRow['created_by']
            ?? $paymentRow['paid_by']
            ?? $paymentRow['external_user_id']
            ?? 0);
        if ($userId <= 0) {
            $userId = (int) (getenv('FINANCE_SYSTEM_USER_ID') ?: 177);
        }

        $storage = new FinanceUserFilesStorage();

        return $storage->buildReceiptRelativePath($userId, $receiptNo);
    }

    protected function erpDbName(): string
    {
        $name = trim((string)(getenv('ERP_DB_NAME') ?: 'erp_db'));
        return $name !== '' ? $name : 'erp_db';
    }
}
