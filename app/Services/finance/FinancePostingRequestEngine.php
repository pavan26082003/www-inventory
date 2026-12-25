<?php

namespace App\Services\finance;

use CodeIgniter\Database\BaseConnection;
use Config\Finance_Database;
use App\Models\finance\FinancePostingRequestModel;
use RuntimeException;

/**
 * FinancePostingRequestEngine
 *
 * Central bridge for module-to-finance accounting requests.
 * Other modules should create posting requests here, and Finance approves/posts them
 * through AccountingEngine so every financial impact reaches ledger, trial balance,
 * reports and audit logs consistently.
 *
 * PHP 7.4.33 compatible.
 */
class FinancePostingRequestEngine
{
    /** @var BaseConnection */
    protected $db;

    /** @var AccountingEngine */
    protected $accountingEngine;

    protected $table = 'finance_module_posting_requests';

    public function __construct(BaseConnection $db = null, AccountingEngine $accountingEngine = null)
    {
        $this->db = $db ?: Finance_Database::ci();
        $this->accountingEngine = $accountingEngine ?: new AccountingEngine($this->db);
    }

    public function status($companyId)
    {
        $companyId = (int)$companyId;

        if (!$this->tableExists($this->table)) {
            return array(
                'success' => false,
                'message' => 'Finance posting request table is missing. Run the SQL install script first.',
                'table' => $this->table,
            );
        }

        $totals = array(
            'pending' => 0,
            'approved' => 0,
            'posted' => 0,
            'rejected' => 0,
            'failed' => 0,
            'total' => 0,
        );

        $rows = $this->db->table($this->table)
            ->select('status, COUNT(*) AS count_rows')
            ->where('company_id', $companyId)
            ->groupBy('status')
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $status = strtolower((string)($row['status'] ?? ''));
            $count = (int)($row['count_rows'] ?? 0);
            if (!array_key_exists($status, $totals)) {
                $totals[$status] = 0;
            }
            $totals[$status] += $count;
            $totals['total'] += $count;
        }

        return array(
            'success' => true,
            'message' => 'Finance posting request engine status loaded.',
            'table' => $this->table,
            'summary' => $totals,
        );
    }

    public function listRequests($companyId, array $filters = array())
    {
        $companyId = (int)$companyId;
        $this->requireTable();

        $builder = $this->db->table($this->table)
            ->where('company_id', $companyId)
            ->orderBy('id', 'DESC');

        if (!empty($filters['status'])) {
            $builder->where('status', strtolower(trim((string)$filters['status'])));
        }
        if (!empty($filters['source_module'])) {
            $builder->where('source_module', strtolower(trim((string)$filters['source_module'])));
        }
        if (!empty($filters['event_type'])) {
            $builder->where('event_type', strtolower(trim((string)$filters['event_type'])));
        }
        if (!empty($filters['date_from'])) {
            $builder->where('event_date >=', (string)$filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $builder->where('event_date <=', (string)$filters['date_to']);
        }

        $limit = isset($filters['limit']) ? (int)$filters['limit'] : 100;
        if ($limit <= 0 || $limit > 300) {
            $limit = 100;
        }

        $rows = $builder->limit($limit)->get()->getResultArray();
        $rows = $this->attachBankPaymentStatus($rows);
        $rows = $this->decorateLifecycleStatuses($rows);

        if (!empty($filters['lifecycle'])) {
            $wanted = strtolower(trim((string) $filters['lifecycle']));
            $rows = array_values(array_filter($rows, function ($row) use ($wanted) {
                $life = strtolower((string) ($row['lifecycle_status'] ?? ''));
                if ($wanted === 'retry_required') {
                    return in_array($life, array('failed', 'retry_required'), true);
                }
                if ($wanted === 'inbox') {
                    return true;
                }
                return $life === $wanted;
            }));
        }

        return array(
            'success' => true,
            'message' => 'Finance posting requests loaded.',
            'rows' => $rows,
        );
    }

    public function importStandardFinanceEvent(array $event, $requestedBy = null)
    {
        if ($requestedBy !== null && (int) $requestedBy > 0) {
            $event['requested_by'] = (int) $requestedBy;
        }

        return $this->createRequest($event);
    }

    public function createRequest(array $payload)
    {
        $this->requireTable();

        try {
            $payload = $this->normalizePayload($payload);
            $this->validateCreatePayload($payload);

            $existing = $this->findExistingRequest($payload);
            if ($existing) {
                return array(
                    'success' => true,
                    'message' => 'Finance posting request already exists for this source event.',
                    'request_id' => (int)$existing['id'],
                    'status' => (string)$existing['status'],
                    'duplicate' => true,
                    'row' => $existing,
                );
            }

            $now = date('Y-m-d H:i:s');
            $insert = array(
                'company_id' => (int)$payload['company_id'],
                'branch_id' => $this->nullableInt($payload['branch_id'] ?? null),
                'source_module' => strtolower(trim((string)$payload['source_module'])),
                'source_table' => $this->nullableString($payload['source_table'] ?? null),
                'source_id' => $this->nullableInt($payload['source_id'] ?? null),
                'source_ref_no' => $this->nullableString($payload['source_ref_no'] ?? null),
                'event_type' => strtolower(trim((string)$payload['event_type'])),
                'event_date' => (string)$payload['event_date'],
                'amount' => $this->money($payload['amount'] ?? 0),
                'tax_amount' => $this->money($payload['tax_amount'] ?? 0),
                'total_amount' => $this->money($payload['total_amount'] ?? (($payload['amount'] ?? 0) + ($payload['tax_amount'] ?? 0))),
                'party_type' => $this->nullableString($payload['party_type'] ?? null),
                'party_id' => $this->nullableInt($payload['party_id'] ?? null),
                'party_name' => $this->nullableString($payload['party_name'] ?? null),
                'status' => 'pending',
                'payload_json' => json_encode($payload),
                'requested_by' => $this->nullableInt($payload['requested_by'] ?? null),
                'requested_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            );

            foreach ($this->apiMetadataFields($payload) as $field => $value) {
                $insert[$field] = $value;
            }

            $ok = $this->db->table($this->table)->insert($insert);
            $this->assertDbWriteOk($ok, 'finance posting request insert');
            $id = (int)$this->db->insertID();

            return array(
                'success' => true,
                'message' => 'Finance posting request created.',
                'request_id' => $id,
                'status' => 'pending',
                'row' => $this->getRequest($id),
            );
        } catch (\Throwable $e) {
            log_message('error', 'FinancePostingRequestEngine createRequest failed: ' . $e->getMessage());
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    public function approveRequest($companyId, $requestId, $userId = null)
    {
        $result = $this->changeStatus($companyId, $requestId, 'approved', $userId, null);

        if (!empty($result['success'])) {
            $row = $this->getRequest((int) $requestId, (int) $companyId);
            if ($this->isCommitmentOnlyRequest($row ?: array())) {
                $commitment = $this->upsertCommitmentFromRequest((int) $companyId, $row ?: array(), $userId);
                $result['commitment'] = $commitment;
                $result['voucher_draft'] = array(
                    'success' => true,
                    'skipped' => true,
                    'message' => 'Spend commitment only — no voucher or GL.',
                );
                $result['message'] = 'Finance spend commitment approved. Visible in Accounts Payable → Purchase Orders. No voucher or GL created.';
                $result['row'] = $this->getRequest((int) $requestId, (int) $companyId);
                return $result;
            }

            $draft = $this->ensureDraftVoucherForApprovedPostingRequest((int) $companyId, (int) $requestId, $userId);
            $result['voucher_draft'] = $draft;

            if (empty($draft['success'])) {
                $result['success'] = false;
                $result['message'] = 'Request was approved, but voucher draft could not be created: ' . (string) ($draft['message'] ?? 'Unknown error');
                return $result;
            }

            $result['message'] = !empty($draft['duplicate'])
                ? 'Finance posting request approved. Existing voucher draft is linked.'
                : 'Finance posting request approved and draft voucher created in Accounting → Voucher Register.';
            $result['row'] = $this->getRequest((int) $requestId, (int) $companyId);
        }

        return $result;
    }

    public function rejectRequest($companyId, $requestId, $userId = null, $reason = null)
    {
        return $this->changeStatus($companyId, $requestId, 'rejected', $userId, $reason);
    }

    public function postRequest($companyId, $requestId, $userId = null)
    {
        $companyId = (int)$companyId;
        $requestId = (int)$requestId;
        $userId = $this->nullableInt($userId);
        $this->requireTable();

        $row = $this->getRequest($requestId, $companyId);
        if (!$row) {
            return array('success' => false, 'message' => 'Finance posting request not found.');
        }

        $status = strtolower((string)$row['status']);
        if ($this->isCommitmentOnlyRequest($row)) {
            return array(
                'success' => true,
                'skipped' => true,
                'message' => 'This is a spend commitment, not an accounting voucher. It cannot be posted to General Ledger.',
                'request_id' => $requestId,
                'voucher_id' => null,
            );
        }

        if ($status === 'posted') {
            return array(
                'success' => true,
                'message' => 'Finance posting request is already posted.',
                'request_id' => $requestId,
                'voucher_id' => isset($row['voucher_id']) ? (int)$row['voucher_id'] : null,
                'voucher_no' => isset($row['voucher_no']) ? (string)$row['voucher_no'] : null,
                'already_posted' => true,
            );
        }

        if ($status === 'rejected') {
            return array('success' => false, 'message' => 'Rejected finance posting request cannot be posted.');
        }

        if (!in_array($status, array('pending', 'approved', 'failed'), true)) {
            return array('success' => false, 'message' => 'Invalid posting request status: ' . $status);
        }

        try {
            $draft = $this->findLinkedVoucherForPostingRequest($companyId, $requestId);

            if (!$draft) {
                $draftResult = $this->ensureDraftVoucherForApprovedPostingRequest($companyId, $requestId, $userId);
                if (!empty($draftResult['success']) && !empty($draftResult['voucher_id'])) {
                    $draft = $this->findVoucherById($companyId, (int) $draftResult['voucher_id']);
                }
            }

            if ($draft && strtolower((string) ($draft['status'] ?? 'draft')) !== 'posted') {
                $voucherModel = new \App\Models\finance\FinanceVouchersModel();
                $postedVoucher = $voucherModel->postVoucher($companyId, (int) $draft['id'], (int) ($userId ?: 0), array('approval_bypass' => true));
                $postResult = array(
                    'success' => true,
                    'message' => 'Voucher draft posted successfully and synced to related modules.',
                    'voucher_id' => (int) ($postedVoucher['id'] ?? $draft['id']),
                    'voucher_no' => (string) ($postedVoucher['voucher_no'] ?? $draft['voucher_no'] ?? ''),
                    'source' => 'linked_draft_voucher',
                );
            } elseif ($draft && strtolower((string) ($draft['status'] ?? 'draft')) === 'posted') {
                $postResult = array(
                    'success' => true,
                    'message' => 'Linked voucher is already posted.',
                    'voucher_id' => (int) ($draft['id'] ?? 0),
                    'voucher_no' => (string) ($draft['voucher_no'] ?? ''),
                    'already_posted' => true,
                );
            } else {
                $voucherPayload = $this->buildVoucherPayloadFromRequest($row, $userId);
                $postResult = $this->accountingEngine->postVoucher($voucherPayload);
            }

            if (empty($postResult['success'])) {
                $this->markFailed($requestId, (string)($postResult['message'] ?? 'Accounting Engine posting failed.'));
                return array(
                    'success' => false,
                    'message' => (string)($postResult['message'] ?? 'Accounting Engine posting failed.'),
                    'request_id' => $requestId,
                    'accounting_result' => $postResult,
                );
            }

            $now = date('Y-m-d H:i:s');
            $update = array(
                'status' => 'posted',
                'voucher_id' => isset($postResult['voucher_id']) ? (int)$postResult['voucher_id'] : null,
                'voucher_no' => isset($postResult['voucher_no']) ? (string)$postResult['voucher_no'] : null,
                'posted_by' => $userId,
                'posted_at' => $now,
                'updated_at' => $now,
                'error_message' => null,
            );

            if (empty($row['approved_at'])) {
                $update['approved_by'] = $userId;
                $update['approved_at'] = $now;
            }

            $ok = $this->db->table($this->table)->where('id', $requestId)->where('company_id', $companyId)->update($update);
            $this->assertDbWriteOk($ok, 'finance posting request mark posted');

            $postedRow = $this->getRequest($requestId, $companyId);
            if (is_array($postedRow)) {
                $this->publishPostingStatusToErp($postedRow, 'posted', null);
            }

            return array(
                'success' => true,
                'message' => 'Finance posting request posted to ledger.',
                'request_id' => $requestId,
                'voucher_id' => isset($postResult['voucher_id']) ? (int)$postResult['voucher_id'] : null,
                'voucher_no' => isset($postResult['voucher_no']) ? (string)$postResult['voucher_no'] : null,
                'accounting_result' => $postResult,
            );
        } catch (\Throwable $e) {
            $this->markFailed($requestId, $e->getMessage());
            log_message('error', 'FinancePostingRequestEngine postRequest failed: ' . $e->getMessage());
            return array('success' => false, 'message' => $e->getMessage(), 'request_id' => $requestId);
        }
    }

    public function approveAndPostRequest($companyId, $requestId, $userId = null)
    {
        $approve = $this->approveRequest($companyId, $requestId, $userId);
        if (empty($approve['success'])) {
            return $approve;
        }

        return $this->postRequest($companyId, $requestId, $userId);
    }

    public function createDemoProcurementRequest($companyId, $userId = null)
    {
        $companyId = (int)$companyId;
        $userId = $this->nullableInt($userId);
        $suffix = date('YmdHis');

        return $this->createRequest(array(
            'company_id' => $companyId,
            'branch_id' => null,
            'source_module' => 'procurement',
            'source_table' => 'demo_procurement_vendor_invoice',
            'source_id' => (int)date('His'),
            'source_ref_no' => 'PROC-DEMO-' . $suffix,
            'event_type' => 'procurement_vendor_invoice',
            'event_date' => date('Y-m-d'),
            'amount' => 25000,
            'tax_amount' => 0,
            'total_amount' => 25000,
            'party_type' => 'vendor',
            'party_id' => null,
            'party_name' => 'Demo Vendor',
            'requested_by' => $userId,
            'narration' => 'Demo procurement vendor invoice posting request.',
        ));
    }

    protected function changeStatus($companyId, $requestId, $newStatus, $userId = null, $reason = null)
    {
        $companyId = (int)$companyId;
        $requestId = (int)$requestId;
        $userId = $this->nullableInt($userId);
        $this->requireTable();

        $row = $this->getRequest($requestId, $companyId);
        if (!$row) {
            return array('success' => false, 'message' => 'Finance posting request not found.');
        }

        $current = strtolower((string)$row['status']);
        if ($current === 'posted') {
            return array('success' => false, 'message' => 'Posted request cannot be changed.');
        }

        if ($current === 'rejected' && $newStatus !== 'approved') {
            return array('success' => false, 'message' => 'Rejected request cannot be changed except re-approval.');
        }

        $now = date('Y-m-d H:i:s');
        $update = array('status' => $newStatus, 'updated_at' => $now);

        if ($newStatus === 'approved') {
            $update['approved_by'] = $userId;
            $update['approved_at'] = $now;
            $update['error_message'] = null;
        } elseif ($newStatus === 'rejected') {
            $update['error_message'] = $reason !== null ? (string)$reason : 'Rejected by finance.';
        }

        $ok = $this->db->table($this->table)->where('id', $requestId)->where('company_id', $companyId)->update($update);
        $this->assertDbWriteOk($ok, 'finance posting request status update');

        $this->publishPostingStatusToErp($row, $newStatus, $reason);

        return array(
            'success' => true,
            'message' => 'Finance posting request marked as ' . $newStatus . '.',
            'request_id' => $requestId,
            'status' => $newStatus,
            'row' => $this->getRequest($requestId, $companyId),
        );
    }


    protected function publishPostingStatusToErp(array $row, $status, $reason = null)
    {
        try {
            $sourceModule = strtolower(trim((string) ($row['source_module'] ?? 'finance')));
            if ($sourceModule === '' || $sourceModule === 'finance') {
                return;
            }

            $eventType = strtolower(trim((string) ($row['event_type'] ?? 'posting')));
            (new FinanceErpBridgeService())->recordOutboundEvent('finance', $sourceModule, array(
                'request_key' => 'finance.posting.' . $eventType . '.' . strtolower((string) $status),
                'reference_type' => 'finance_posting_request',
                'reference_id' => (int) ($row['id'] ?? 0),
                'company_id' => (int) ($row['company_id'] ?? 0),
                'brand_id' => (int) ($row['company_id'] ?? 0),
                'request_status' => strtolower((string) $status),
                'event_title' => 'Finance posting ' . $status,
                'event_note' => $reason !== null ? (string) $reason : '',
                'payload' => array(
                    'posting_request_id' => (int) ($row['id'] ?? 0),
                    'event_type' => $eventType,
                    'source_ref_no' => (string) ($row['source_ref_no'] ?? ''),
                    'status' => strtolower((string) $status),
                    'voucher_id' => !empty($row['voucher_id']) ? (int) $row['voucher_id'] : null,
                    'voucher_no' => (string) ($row['voucher_no'] ?? ''),
                    'decision_note' => $reason !== null ? (string) $reason : null,
                ),
            ));
        } catch (\Throwable $e) {
            log_message('error', 'publishPostingStatusToErp failed: ' . $e->getMessage());
        }
    }

    protected function attachBankPaymentStatus(array $rows)
    {
        if (empty($rows) || !$this->tableExists('finance_bank_payment_requests')) {
            return $rows;
        }

        $ids = array();
        foreach ($rows as $row) {
            if (!empty($row['id'])) {
                $ids[] = (int)$row['id'];
            }
        }
        $ids = array_values(array_unique(array_filter($ids)));
        if (empty($ids)) {
            return $rows;
        }

        $payments = $this->db->table('finance_bank_payment_requests')
            ->whereIn('posting_request_id', $ids)
            ->where('status !=', 'cancelled')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $byRequest = array();
        foreach ($payments as $payment) {
            $requestId = (int)($payment['posting_request_id'] ?? 0);
            if ($requestId > 0 && !isset($byRequest[$requestId])) {
                $byRequest[$requestId] = $payment;
            }
        }

        foreach ($rows as &$row) {
            $id = (int)($row['id'] ?? 0);
            if ($id > 0 && isset($byRequest[$id])) {
                $payment = $byRequest[$id];
                $row['bank_payment_id'] = (int)$payment['id'];
                $row['bank_payment_status'] = (string)($payment['status'] ?? 'draft');
                $row['bank_payment_code'] = (string)($payment['payment_request_no'] ?? '');
                $row['bank_reference_no'] = (string)($payment['bank_reference_no'] ?? '');
                $row['bank_payment_voucher_id'] = isset($payment['voucher_id']) ? (int)$payment['voucher_id'] : null;
                $row['bank_payment_voucher_no'] = isset($payment['voucher_no']) ? (string)$payment['voucher_no'] : null;
            }
        }
        unset($row);

        return $rows;
    }

    protected function buildVoucherPayloadFromRequest(array $row, $userId = null)
    {
        $payload = $this->decodePayload($row);
        $companyId = (int)$row['company_id'];
        $branchId = $this->nullableInt($row['branch_id'] ?? null);
        $eventType = strtolower((string)$row['event_type']);
        $sourceModule = strtolower((string)$row['source_module']);
        $eventDate = !empty($row['event_date']) ? (string)$row['event_date'] : date('Y-m-d');
        $total = $this->money($row['total_amount'] ?? 0);
        if ($total <= 0) {
            $total = $this->money($row['amount'] ?? 0) + $this->money($row['tax_amount'] ?? 0);
        }

        $linesFromPayload = isset($payload['lines']) && is_array($payload['lines']) ? $payload['lines'] : array();
        $engineLines = array();

        if (!empty($linesFromPayload)) {
            foreach ($linesFromPayload as $line) {
                $accountId = isset($line['account_id']) ? (int)$line['account_id'] : 0;
                if ($accountId <= 0 && !empty($line['account_code'])) {
                    $acc = $this->findAccount($companyId, array((string)$line['account_code']), array());
                    $accountId = $acc ? (int)$acc['id'] : 0;
                }
                $engineLines[] = array(
                    'account_id' => $accountId,
                    'account_code' => isset($line['account_code']) ? (string) $line['account_code'] : '',
                    'account_name' => isset($line['account_name']) ? (string) $line['account_name'] : '',
                    'debit' => $this->money($line['debit'] ?? 0),
                    'credit' => $this->money($line['credit'] ?? 0),
                    'line_narration' => isset($line['line_narration']) ? (string)$line['line_narration'] : (isset($line['description']) ? (string)$line['description'] : null),
                    'description' => isset($line['description']) ? (string) $line['description'] : (isset($line['line_narration']) ? (string) $line['line_narration'] : null),
                );
            }
        } else {
            $engineLines = $this->defaultLinesForEvent($companyId, $eventType, $sourceModule, $total, $row, $payload);
        }

        $voucherType = $this->defaultVoucherType($eventType, $sourceModule);
        $sourceRef = isset($row['source_ref_no']) ? (string)$row['source_ref_no'] : ('POSTREQ-' . (int)$row['id']);
        $narration = isset($payload['narration']) && $payload['narration'] !== ''
            ? (string)$payload['narration']
            : ('Finance posting request #' . (int)$row['id'] . ' from ' . $sourceModule . ' / ' . $eventType);

        $breakup = $this->taxBreakupForEvent($total, $row, $payload, $eventType);

        return array(
            'company_id' => $companyId,
            'branch_id' => $branchId,
            'voucher_type' => $voucherType,
            'voucher_date' => $eventDate,
            'reference_no' => $sourceRef,
            'narration' => $narration,
            'created_by' => $userId,
            'source_module' => $sourceModule,
            'source_type' => 'finance_posting_request',
            'source_id' => (int)$row['id'],
            'import_id' => null,
            'party_name' => isset($row['party_name']) ? (string)$row['party_name'] : null,
            'tax_lines' => $this->taxLinesFromBreakup($breakup, $payload),
            'tax_breakup' => $breakup,
            'lines' => $engineLines,
        );
    }

    protected function defaultLinesForEvent($companyId, $eventType, $sourceModule, $amount, array $row, array $payload)
    {
        $eventType = strtolower((string)$eventType);
        $amount = $this->money($amount);
        if ($amount <= 0) {
            throw new RuntimeException('Posting request amount must be greater than zero.');
        }

        $expense = $this->ensureAccount($companyId, 'EXP001', 'Office Expenses', 'expense', 'debit');
        $purchase = $this->ensureAccount($companyId, 'PUR001', 'Purchase Account', 'expense', 'debit');
        $bank = $this->ensureAccount($companyId, 'BANK001', 'Main Bank Account', 'asset', 'debit');
        $receivable = $this->ensureAccount($companyId, 'CUSTREC', 'Customers Receivables', 'asset', 'debit');
        $payable = $this->ensureAccount($companyId, 'VEN001', 'Vendor Payables', 'liability', 'credit');
        $salaryPayable = $this->ensureAccount($companyId, 'SAL001', 'Salary Payable', 'liability', 'credit');
        $sales = $this->ensureAccount($companyId, '4001', 'Sales Revenue', 'income', 'credit');
        $fixedAsset = $this->ensureAccount($companyId, 'FA001', 'Fixed Assets', 'asset', 'debit');
        $accumDep = $this->ensureAccount($companyId, 'DEP001', 'Accumulated Depreciation', 'asset', 'credit');
        $inputGst = $this->ensureAccount($companyId, 'GST-IN', 'Input GST Receivable', 'asset', 'debit');
        $outputGst = $this->ensureAccount($companyId, 'GST-OUT', 'Output GST Payable', 'liability', 'credit');
        $gstPayable = $this->ensureAccount($companyId, 'GSTPAY', 'GST Payable', 'liability', 'credit');

        $label = ucfirst(str_replace('_', ' ', $eventType));
        $breakup = $this->taxBreakupForEvent($amount, $row, $payload, $eventType);
        $base = $this->money($breakup['taxable_amount']);
        $tax = $this->money($breakup['tax_amount']);
        $total = $this->money($breakup['total_amount']);

        $purchaseLines = function ($debitAccount, $debitLabel, $creditAccount, $creditLabel) use ($base, $tax, $total, $inputGst) {
            $lines = array(
                array('account_id' => (int)$debitAccount['id'], 'account_code' => (string)($debitAccount['account_code'] ?? ''), 'account_name' => (string)($debitAccount['account_name'] ?? ''), 'debit' => $base, 'credit' => 0, 'line_narration' => $debitLabel),
            );
            if ($tax > 0) {
                $lines[] = array('account_id' => (int)$inputGst['id'], 'account_code' => (string)($inputGst['account_code'] ?? ''), 'account_name' => (string)($inputGst['account_name'] ?? ''), 'debit' => $tax, 'credit' => 0, 'line_narration' => 'Input GST on purchase');
            }
            $lines[] = array('account_id' => (int)$creditAccount['id'], 'account_code' => (string)($creditAccount['account_code'] ?? ''), 'account_name' => (string)($creditAccount['account_name'] ?? ''), 'debit' => 0, 'credit' => $total, 'line_narration' => $creditLabel);
            return $lines;
        };

        $salesLines = function () use ($base, $tax, $total, $receivable, $sales, $outputGst) {
            $lines = array(
                array('account_id' => (int)$receivable['id'], 'account_code' => (string)($receivable['account_code'] ?? ''), 'account_name' => (string)($receivable['account_name'] ?? ''), 'debit' => $total, 'credit' => 0, 'line_narration' => 'Customer receivable including GST'),
                array('account_id' => (int)$sales['id'], 'account_code' => (string)($sales['account_code'] ?? ''), 'account_name' => (string)($sales['account_name'] ?? ''), 'debit' => 0, 'credit' => $base, 'line_narration' => 'Sales revenue before GST'),
            );
            if ($tax > 0) {
                $lines[] = array('account_id' => (int)$outputGst['id'], 'account_code' => (string)($outputGst['account_code'] ?? ''), 'account_name' => (string)($outputGst['account_name'] ?? ''), 'debit' => 0, 'credit' => $tax, 'line_narration' => 'Output GST on sales');
            }
            return $lines;
        };

        switch ($eventType) {
            case 'procurement_vendor_invoice_approved':
            case 'procurement_finance_approval':
            case 'procurement_vendor_invoice':
            case 'vendor_invoice':
            case 'purchase_invoice':
                return $purchaseLines($purchase, $label . ' taxable purchase', $payable, $label . ' payable including GST');

            case 'procurement_advance_payment':
            case 'vendor_payment':
            case 'payment':
                return array(
                    array('account_id' => (int)$payable['id'], 'account_code' => (string)($payable['account_code'] ?? ''), 'account_name' => (string)($payable['account_name'] ?? ''), 'debit' => $amount, 'credit' => 0, 'line_narration' => $label . ' debit'),
                    array('account_id' => (int)$bank['id'], 'account_code' => (string)($bank['account_code'] ?? ''), 'account_name' => (string)($bank['account_name'] ?? ''), 'debit' => 0, 'credit' => $amount, 'line_narration' => $label . ' bank credit'),
                );

            case 'payroll_accrual':
            case 'salary_payable':
                return array(
                    array('account_id' => (int)$expense['id'], 'account_code' => (string)($expense['account_code'] ?? ''), 'account_name' => (string)($expense['account_name'] ?? ''), 'debit' => $amount, 'credit' => 0, 'line_narration' => 'Salary expense'),
                    array('account_id' => (int)$salaryPayable['id'], 'account_code' => (string)($salaryPayable['account_code'] ?? ''), 'account_name' => (string)($salaryPayable['account_name'] ?? ''), 'debit' => 0, 'credit' => $amount, 'line_narration' => 'Salary payable'),
                );

            case 'payroll_payment':
            case 'salary_disbursement':
                return array(
                    array('account_id' => (int)$salaryPayable['id'], 'account_code' => (string)($salaryPayable['account_code'] ?? ''), 'account_name' => (string)($salaryPayable['account_name'] ?? ''), 'debit' => $amount, 'credit' => 0, 'line_narration' => 'Salary payable cleared'),
                    array('account_id' => (int)$bank['id'], 'account_code' => (string)($bank['account_code'] ?? ''), 'account_name' => (string)($bank['account_name'] ?? ''), 'debit' => 0, 'credit' => $amount, 'line_narration' => 'Bank payment'),
                );

            case 'sales_invoice':
            case 'customer_invoice':
                return $salesLines();

            case 'customer_receipt':
            case 'receipt':
                return array(
                    array('account_id' => (int)$bank['id'], 'account_code' => (string)($bank['account_code'] ?? ''), 'account_name' => (string)($bank['account_name'] ?? ''), 'debit' => $amount, 'credit' => 0, 'line_narration' => 'Bank receipt'),
                    array('account_id' => (int)$receivable['id'], 'account_code' => (string)($receivable['account_code'] ?? ''), 'account_name' => (string)($receivable['account_name'] ?? ''), 'debit' => 0, 'credit' => $amount, 'line_narration' => 'Customer receivable cleared'),
                );

            case 'inventory_grn':
            case 'stock_received':
                return $purchaseLines($purchase, 'Stock / purchase valuation before GST', $payable, 'Vendor payable for stock including GST');

            case 'stock_adjustment_request':
            case 'inventory_adjustment':
                return array(
                    array('account_id' => (int)$expense['id'], 'account_code' => (string)($expense['account_code'] ?? ''), 'account_name' => (string)($expense['account_name'] ?? ''), 'debit' => $amount, 'credit' => 0, 'line_narration' => 'Inventory adjustment expense'),
                    array('account_id' => (int)$purchase['id'], 'account_code' => (string)($purchase['account_code'] ?? ''), 'account_name' => (string)($purchase['account_name'] ?? ''), 'debit' => 0, 'credit' => $amount, 'line_narration' => 'Inventory valuation adjustment'),
                );

            case 'asset_purchase_payment':
            case 'asset_capitalization':
            case 'asset_capitalization_request':
                return $purchaseLines($fixedAsset, 'Fixed asset capitalization before GST', $payable, 'Asset purchase payable including GST');

            case 'asset_depreciation':
                return array(
                    array('account_id' => (int)$expense['id'], 'account_code' => (string)($expense['account_code'] ?? ''), 'account_name' => (string)($expense['account_name'] ?? ''), 'debit' => $amount, 'credit' => 0, 'line_narration' => 'Depreciation expense'),
                    array('account_id' => (int)$accumDep['id'], 'account_code' => (string)($accumDep['account_code'] ?? ''), 'account_name' => (string)($accumDep['account_name'] ?? ''), 'debit' => 0, 'credit' => $amount, 'line_narration' => 'Accumulated depreciation'),
                );

            case 'asset_disposal':
            case 'asset_disposal_finance_handoff':
                $life = new FinanceAssetLifecycleService($this->db);
                $built = $life->buildDisposalJournalLines(array_merge($payload, $row));
                $out = array();
                foreach ($built as $line) {
                    $code = (string) ($line['account_code'] ?? '');
                    $acc = $fixedAsset;
                    if ($code === 'DEP001') {
                        $acc = $accumDep;
                    } elseif ($code === 'BANK001') {
                        $acc = $bank;
                    } elseif ($code === 'EXP001') {
                        $acc = $expense;
                    } elseif ($code === '4001') {
                        $acc = $sales;
                    }
                    $out[] = array(
                        'account_id' => (int) $acc['id'],
                        'account_code' => (string) ($acc['account_code'] ?? $code),
                        'account_name' => (string) ($acc['account_name'] ?? ($line['account_name'] ?? '')),
                        'debit' => $this->money($line['debit'] ?? 0),
                        'credit' => $this->money($line['credit'] ?? 0),
                        'line_narration' => (string) ($line['line_narration'] ?? 'Asset disposal'),
                    );
                }
                if (empty($out)) {
                    throw new RuntimeException('Asset disposal journal lines could not be built.');
                }
                return $out;

            case 'tax_payment_due':
            case 'tax_payment':
                return array(
                    array('account_id' => (int)$gstPayable['id'], 'account_code' => (string)($gstPayable['account_code'] ?? ''), 'account_name' => (string)($gstPayable['account_name'] ?? ''), 'debit' => $amount, 'credit' => 0, 'line_narration' => 'GST / tax payable cleared'),
                    array('account_id' => (int)$bank['id'], 'account_code' => (string)($bank['account_code'] ?? ''), 'account_name' => (string)($bank['account_name'] ?? ''), 'debit' => 0, 'credit' => $amount, 'line_narration' => 'Bank payment for tax'),
                );

            case 'expense':
            default:
                if ($tax > 0) {
                    return $purchaseLines($expense, $label . ' expense before GST', $bank, $label . ' bank/payment credit including GST');
                }
                return array(
                    array('account_id' => (int)$expense['id'], 'account_code' => (string)($expense['account_code'] ?? ''), 'account_name' => (string)($expense['account_name'] ?? ''), 'debit' => $amount, 'credit' => 0, 'line_narration' => $label . ' debit'),
                    array('account_id' => (int)$bank['id'], 'account_code' => (string)($bank['account_code'] ?? ''), 'account_name' => (string)($bank['account_name'] ?? ''), 'debit' => 0, 'credit' => $amount, 'line_narration' => $label . ' credit'),
                );
        }
    }

    protected function defaultVoucherType($eventType, $sourceModule)
    {
        $eventType = strtolower((string)$eventType);
        if (in_array($eventType, array('payment', 'vendor_payment', 'procurement_advance_payment', 'payroll_payment', 'salary_disbursement'), true)) {
            return 'payment';
        }
        if (in_array($eventType, array('receipt', 'customer_receipt'), true)) {
            return 'receipt';
        }
        if (in_array($eventType, array('procurement_vendor_invoice_approved', 'procurement_vendor_invoice', 'vendor_invoice', 'purchase_invoice', 'vendor_invoice_verified', 'asset_purchase_payment'), true)) {
            return 'purchase';
        }
        if ($eventType === 'asset_disposal' || $eventType === 'asset_disposal_finance_handoff') {
            return 'journal';
        }
        if (in_array($eventType, array('asset_capitalization', 'asset_capitalization_request', 'asset_depreciation'), true)) {
            return 'journal';
        }
        if (in_array($eventType, array('sales_invoice', 'customer_invoice'), true)) {
            return 'sales';
        }
        return 'journal';
    }

    protected function normalizePayload(array $payload)
    {
        if (empty($payload['event_date'])) {
            $payload['event_date'] = date('Y-m-d');
        }

        $payload['amount'] = $this->money($payload['amount'] ?? 0);
        $payload = $this->applyGstToIncomingPostingPayload($payload);

        if (!isset($payload['tax_amount'])) {
            $payload['tax_amount'] = 0;
        }
        if (!isset($payload['total_amount']) || $this->money($payload['total_amount']) <= 0) {
            $payload['total_amount'] = $this->money($payload['amount'] ?? 0) + $this->money($payload['tax_amount'] ?? 0);
        }
        if (!isset($payload['gst_rate']) && isset($payload['tax_rate'])) {
            $payload['gst_rate'] = $payload['tax_rate'];
        }
        if (!isset($payload['gst_type'])) {
            $payload['gst_type'] = 'GST';
        }

        return $payload;
    }

    protected function applyGstToIncomingPostingPayload(array $payload)
    {
        $eventType = strtolower(trim((string)($payload['event_type'] ?? '')));
        $amount = $this->money($payload['amount'] ?? 0);
        if ($amount <= 0) {
            return $payload;
        }

        $manualTax = $this->money($payload['tax_amount'] ?? ($payload['gst_amount'] ?? 0));
        $total = $this->money($payload['total_amount'] ?? 0);
        $rate = $this->extractGstRate($payload, $eventType);
        $shouldApply = $this->isCommercialGstEvent($eventType)
            && empty($payload['tax_exempt'])
            && strtolower((string)($payload['gst_applicable'] ?? 'true')) !== 'false';

        if ($manualTax <= 0 && $shouldApply && $rate > 0) {
            $manualTax = $this->money($amount * $rate / 100);
        }

        if ($total <= 0) {
            $total = $this->money($amount + $manualTax);
        }

        $payload['tax_amount'] = $manualTax;
        $payload['total_amount'] = $total;
        $payload['gst_rate'] = $rate;
        $payload['gst_type'] = isset($payload['gst_type']) ? strtoupper((string)$payload['gst_type']) : 'GST';

        if ($manualTax > 0 && empty($payload['tax_lines'])) {
            $payload['tax_lines'] = array(array(
                'tax_type' => 'gst',
                'tax_rate' => $rate,
                'taxable_amount' => $amount,
                'tax_amount' => $manualTax,
                'gst_type' => (string)$payload['gst_type'],
                'hsn_sac' => isset($payload['hsn_sac']) ? (string)$payload['hsn_sac'] : null,
            ));
        }

        return $payload;
    }

    protected function isCommercialGstEvent($eventType)
    {
        $eventType = strtolower((string)$eventType);
        return in_array($eventType, array(
            'procurement_vendor_invoice_approved',
            'procurement_vendor_invoice',
            'vendor_invoice',
            'purchase_invoice',
            'sales_invoice',
            'customer_invoice',
            'inventory_grn',
            'stock_received',
            'asset_purchase_payment',
            'asset_capitalization',
            'asset_capitalization_request',
            'expense',
        ), true);
    }

    protected function extractGstRate(array $payload, $eventType)
    {
        foreach (array('gst_rate', 'tax_rate', 'gst_percent', 'tax_percent') as $key) {
            if (isset($payload[$key]) && $payload[$key] !== '') {
                return $this->money($payload[$key]);
            }
        }

        if (isset($payload['tax_lines']) && is_array($payload['tax_lines'])) {
            foreach ($payload['tax_lines'] as $line) {
                if (isset($line['tax_rate']) && $line['tax_rate'] !== '') {
                    return $this->money($line['tax_rate']);
                }
            }
        }

        return $this->isCommercialGstEvent($eventType) ? 18.00 : 0.00;
    }

    protected function taxBreakupForEvent($amount, array $row, array $payload, $eventType)
    {
        $eventType = strtolower((string)$eventType);
        $base = $this->money($row['subtotal_amount'] ?? ($payload['subtotal_amount'] ?? ($row['amount'] ?? ($payload['amount'] ?? $amount))));
        $tax = $this->money($row['tax_amount'] ?? ($payload['tax_amount'] ?? ($payload['gst_amount'] ?? 0)));
        $total = $this->money($row['total_amount'] ?? ($payload['total_amount'] ?? 0));
        $rate = $this->extractGstRate($payload, $eventType);

        if ($base <= 0) {
            $base = $this->money($amount);
        }
        if ($tax <= 0 && $this->isCommercialGstEvent($eventType) && $rate > 0 && empty($payload['tax_exempt'])) {
            $tax = $this->money($base * $rate / 100);
        }
        if ($total <= 0) {
            $total = $this->money($base + $tax);
        }

        return array(
            'taxable_amount' => $base,
            'tax_amount' => $tax,
            'total_amount' => $total,
            'gst_rate' => $rate,
            'gst_type' => isset($payload['gst_type']) ? strtoupper((string)$payload['gst_type']) : 'GST',
            'hsn_sac' => isset($payload['hsn_sac']) ? (string)$payload['hsn_sac'] : null,
        );
    }

    protected function taxLinesFromBreakup(array $breakup, array $payload)
    {
        if (isset($payload['tax_lines']) && is_array($payload['tax_lines']) && !empty($payload['tax_lines'])) {
            return $payload['tax_lines'];
        }

        if ($this->money($breakup['tax_amount'] ?? 0) <= 0) {
            return array();
        }

        return array(array(
            'tax_type' => 'gst',
            'tax_rate' => $this->money($breakup['gst_rate'] ?? 0),
            'taxable_amount' => $this->money($breakup['taxable_amount'] ?? 0),
            'tax_amount' => $this->money($breakup['tax_amount'] ?? 0),
            'gst_type' => (string)($breakup['gst_type'] ?? 'GST'),
            'hsn_sac' => isset($breakup['hsn_sac']) ? (string)$breakup['hsn_sac'] : null,
        ));
    }

    protected function validateCreatePayload(array $payload)
    {
        if (empty($payload['company_id'])) {
            throw new RuntimeException('Company is required for finance posting request.');
        }
        if (empty($payload['source_module'])) {
            throw new RuntimeException('Source module is required.');
        }
        if (empty($payload['event_type'])) {
            throw new RuntimeException('Event type is required.');
        }
        if (empty($payload['event_date'])) {
            throw new RuntimeException('Event date is required.');
        }
        if ($this->money($payload['total_amount'] ?? 0) <= 0 && empty($payload['lines'])) {
            throw new RuntimeException('Total amount must be greater than zero unless custom lines are supplied.');
        }
    }

    protected function findExistingRequest(array $payload)
    {
        $sourceModule = strtolower(trim((string)$payload['source_module']));
        $eventType = strtolower(trim((string)$payload['event_type']));
        $companyId = (int)$payload['company_id'];
        $syncKey = trim((string)($payload['sync_key'] ?? ''));

        if ($syncKey !== '') {
            $model = new FinancePostingRequestModel($this->db);
            $existing = $model->findBySyncKey($sourceModule, $syncKey, $companyId);
            if ($existing) {
                return $existing;
            }
        }

        $sourceId = $this->nullableInt($payload['source_id'] ?? null);
        $sourceRef = $this->nullableString($payload['source_ref_no'] ?? null);

        $builder = $this->db->table($this->table)
            ->where('company_id', $companyId)
            ->where('source_module', $sourceModule)
            ->where('event_type', $eventType);

        if ($sourceId !== null) {
            $builder->where('source_id', $sourceId);
        } elseif ($sourceRef !== null) {
            $builder->where('source_ref_no', $sourceRef);
        } else {
            return null;
        }

        return $builder->get()->getRowArray();
    }

    protected function apiMetadataFields(array $payload)
    {
        $fields = array();
        foreach (array('sync_key', 'sync_hash', 'api_source_url', 'last_synced_at') as $key) {
            if (isset($payload[$key]) && trim((string) $payload[$key]) !== '') {
                $fields[$key] = (string) $payload[$key];
            }
        }
        return $fields;
    }

    protected function getRequest($requestId, $companyId = null)
    {
        $builder = $this->db->table($this->table)->where('id', (int)$requestId);
        if ($companyId !== null) {
            $builder->where('company_id', (int)$companyId);
        }
        return $builder->get()->getRowArray();
    }

    protected function markFailed($requestId, $message)
    {
        if (!$this->tableExists($this->table)) {
            return;
        }
        $this->db->table($this->table)->where('id', (int)$requestId)->update(array(
            'status' => 'failed',
            'error_message' => (string)$message,
            'updated_at' => date('Y-m-d H:i:s'),
        ));
    }

    protected function decodePayload(array $row)
    {
        $json = isset($row['payload_json']) ? (string)$row['payload_json'] : '';
        if ($json === '') {
            return array();
        }
        $data = json_decode($json, true);
        return is_array($data) ? $data : array();
    }

    protected function findAccount($companyId, array $codes, array $names)
    {
        $builder = $this->db->table('finance_accounts')
            ->where('company_id', (int)$companyId)
            ->where('is_active', 1);

        $builder->groupStart();
        $hasCondition = false;
        foreach ($codes as $code) {
            $code = trim((string)$code);
            if ($code !== '') {
                $builder->orWhere('account_code', $code);
                $hasCondition = true;
            }
        }
        foreach ($names as $name) {
            $name = trim((string)$name);
            if ($name !== '') {
                $builder->orWhere('account_name', $name);
                $hasCondition = true;
            }
        }
        $builder->groupEnd();

        if (!$hasCondition) {
            return null;
        }

        return $builder->get()->getRowArray();
    }

    protected function ensureAccount($companyId, $code, $name, $type, $openingType)
    {
        $account = $this->findAccount($companyId, array($code), array($name));
        if ($account) {
            return $account;
        }

        $insert = array(
            'company_id' => (int)$companyId,
            'branch_id' => null,
            'account_code' => (string)$code,
            'account_name' => (string)$name,
            'account_type' => (string)$type,
            'parent_id' => null,
            'is_active' => 1,
            'opening_balance' => 0.00,
            'opening_balance_type' => (string)$openingType,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        );

        $fields = $this->tableFields('finance_accounts');
        $filtered = array();
        foreach ($insert as $key => $value) {
            if (in_array($key, $fields, true)) {
                $filtered[$key] = $value;
            }
        }

        $ok = $this->db->table('finance_accounts')->insert($filtered);
        $this->assertDbWriteOk($ok, 'finance default account create');
        $id = (int)$this->db->insertID();

        return $this->db->table('finance_accounts')->where('id', $id)->get()->getRowArray();
    }

    public function ensureDraftVoucherForApprovedPostingRequest($companyId, $requestId, $userId = null)
    {
        $companyId = (int) $companyId;
        $requestId = (int) $requestId;
        $userId = $this->nullableInt($userId);
        $this->requireTable();

        try {
            $row = $this->getRequest($requestId, $companyId);
            if (!$row) {
                return array('success' => false, 'message' => 'Finance posting request not found.');
            }

            if ($this->isCommitmentOnlyRequest($row)) {
                $commitment = $this->upsertCommitmentFromRequest($companyId, $row, $userId);
                return array(
                    'success' => true,
                    'skipped' => true,
                    'message' => 'Spend commitment only — no accounting voucher. Visible in Accounts Payable → Purchase Orders.',
                    'commitment' => $commitment,
                );
            }

            $status = strtolower((string) ($row['status'] ?? ''));
            if (in_array($status, array('rejected', 'posted'), true)) {
                return array('success' => false, 'message' => 'Voucher draft can only be created for pending/approved posting requests. Current status: ' . $status);
            }

            $existing = $this->findLinkedVoucherForPostingRequest($companyId, $requestId);
            if ($existing) {
                $this->linkPostingRequestVoucher($companyId, $requestId, (int) $existing['id'], (string) ($existing['voucher_no'] ?? ''));
                return array(
                    'success' => true,
                    'message' => 'Existing voucher draft is already linked to this posting request.',
                    'duplicate' => true,
                    'voucher_id' => (int) $existing['id'],
                    'voucher_no' => (string) ($existing['voucher_no'] ?? ''),
                    'voucher_type' => (string) ($existing['voucher_type'] ?? ''),
                    'voucher_status' => (string) ($existing['status'] ?? ''),
                );
            }

            $payload = $this->buildVoucherPayloadFromRequest($row, $userId);
            $draft = $this->insertDraftVoucherFromPayload($payload, $userId);
            $this->linkPostingRequestVoucher($companyId, $requestId, (int) $draft['id'], (string) ($draft['voucher_no'] ?? ''));

            return array(
                'success' => true,
                'message' => 'Voucher draft created and linked to posting request.',
                'duplicate' => false,
                'voucher_id' => (int) $draft['id'],
                'voucher_no' => (string) ($draft['voucher_no'] ?? ''),
                'voucher_type' => (string) ($draft['voucher_type'] ?? ''),
                'voucher_status' => (string) ($draft['status'] ?? 'draft'),
            );
        } catch (\Throwable $e) {
            log_message('error', 'Finance posting request draft voucher create failed: ' . $e->getMessage());
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    public function ensureDraftVoucherForFinanceRequestRow($companyId, array $request, $userId = null)
    {
        $companyId = (int) $companyId;
        $userId = $this->nullableInt($userId);
        $requestId = (int) ($request['id'] ?? 0);

        if ($companyId <= 0 || $requestId <= 0) {
            return array('success' => false, 'message' => 'Invalid finance request for voucher draft.');
        }

        // Approve-only purchase spend approvals must not create vouchers or bank payments.
        $requestType = strtolower(trim((string) ($request['request_type'] ?? '')));
        if (
            $requestType === 'procurement_finance_approval'
            || strpos($requestType, 'finance_approval') !== false
            || strpos($requestType, 'purchase_approval') !== false
        ) {
            return array(
                'success' => true,
                'skipped' => true,
                'message' => 'Approve-only request — no voucher or bank payment required.',
            );
        }

        $amount = $this->money($request['amount'] ?? 0);
        if ($amount <= 0) {
            return array('success' => false, 'message' => 'Finance request amount is zero; voucher draft was not created.', 'skipped' => true);
        }

        $status = strtolower((string) ($request['status'] ?? ''));
        if (!in_array($status, array('approved', 'completed'), true)) {
            return array('success' => false, 'message' => 'Approve the finance request before creating a voucher draft.', 'skipped' => true);
        }

        try {
            $existing = $this->findLinkedVoucher('finance_request', $companyId, $requestId);
            if ($existing) {
                return array(
                    'success' => true,
                    'message' => 'Existing voucher draft is already linked to this finance request.',
                    'duplicate' => true,
                    'voucher_id' => (int) $existing['id'],
                    'voucher_no' => (string) ($existing['voucher_no'] ?? ''),
                    'voucher_type' => (string) ($existing['voucher_type'] ?? ''),
                    'voucher_status' => (string) ($existing['status'] ?? ''),
                );
            }

            $payload = $this->buildVoucherPayloadFromFinanceRequest($companyId, $request, $userId);
            $draft = $this->insertDraftVoucherFromPayload($payload, $userId);

            return array(
                'success' => true,
                'message' => 'Voucher draft created from approved finance request.',
                'duplicate' => false,
                'voucher_id' => (int) $draft['id'],
                'voucher_no' => (string) ($draft['voucher_no'] ?? ''),
                'voucher_type' => (string) ($draft['voucher_type'] ?? ''),
                'voucher_status' => (string) ($draft['status'] ?? 'draft'),
            );
        } catch (\Throwable $e) {
            log_message('error', 'Finance request draft voucher create failed: ' . $e->getMessage());
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    protected function buildVoucherPayloadFromFinanceRequest($companyId, array $request, $userId = null)
    {
        $companyId = (int) $companyId;
        $requestId = (int) ($request['id'] ?? 0);
        $requestType = strtolower((string) ($request['request_type'] ?? 'general'));
        $sourceModule = strtolower((string) ($request['source_module'] ?? 'finance'));
        $eventType = $this->mapFinanceRequestToEventType($requestType, $sourceModule, $request);
        $amount = $this->money($request['amount'] ?? 0);
        $requestPayload = array();
        if (!empty($request['payload_json'])) {
            $decoded = json_decode((string) $request['payload_json'], true);
            $requestPayload = is_array($decoded) ? $decoded : array();
        }
        $breakup = $this->taxBreakupForEvent($amount, $request, $requestPayload, $eventType);
        $eventDate = !empty($request['due_date']) ? (string) $request['due_date'] : date('Y-m-d');
        $partyName = (string) ($request['beneficiary_name'] ?? $request['title'] ?? 'Finance Request Party');
        $sourceRef = (string) ($request['request_code'] ?? ('FINREQ-' . $requestId));
        $narration = trim((string) ($request['description'] ?? ''));
        if ($narration === '') {
            $narration = 'Voucher draft from approved finance request ' . $sourceRef;
        }

        return array(
            'company_id' => $companyId,
            'branch_id' => isset($request['branch_id']) && $request['branch_id'] !== '' ? (int) $request['branch_id'] : null,
            'voucher_type' => $this->defaultVoucherType($eventType, $sourceModule),
            'voucher_date' => $eventDate,
            'reference_no' => $sourceRef,
            'narration' => $narration,
            'created_by' => $userId,
            'source_module' => $sourceModule !== '' ? $sourceModule : 'finance',
            'source_type' => 'finance_request',
            'source_id' => $requestId,
            'party_name' => $partyName,
            'payment_mode' => !empty($request['bank_required']) ? 'Bank Transfer' : null,
            'tax_lines' => $this->taxLinesFromBreakup($breakup, $requestPayload),
            'tax_breakup' => $breakup,
            'lines' => $this->defaultLinesForEvent($companyId, $eventType, $sourceModule, $breakup['total_amount'], array(
                'company_id' => $companyId,
                'event_type' => $eventType,
                'source_module' => $sourceModule,
                'amount' => $breakup['taxable_amount'],
                'tax_amount' => $breakup['tax_amount'],
                'total_amount' => $breakup['total_amount'],
            ), $requestPayload),
        );
    }

    protected function mapFinanceRequestToEventType($requestType, $sourceModule, array $request)
    {
        $requestType = strtolower(trim((string) $requestType));
        $text = strtolower(trim($requestType . ' ' . $sourceModule . ' ' . (string) ($request['title'] ?? '') . ' ' . (string) ($request['reference_type'] ?? '')));

        // Approve-only must never be classified as a payable invoice/payment event.
        if (
            $requestType === 'procurement_finance_approval'
            || strpos($requestType, 'finance_approval') !== false
            || strpos($requestType, 'purchase_approval') !== false
        ) {
            return 'purchase_spend_approval';
        }

        if (strpos($text, 'sales') !== false || strpos($text, 'customer') !== false || strpos($text, 'receivable') !== false) {
            return 'sales_invoice';
        }
        if (strpos($text, 'receipt') !== false || strpos($text, 'received') !== false || strpos($text, 'inflow') !== false) {
            return 'customer_receipt';
        }
        if (strpos($text, 'payroll') !== false || strpos($text, 'salary') !== false || strpos($text, 'wage') !== false) {
            return !empty($request['bank_required']) ? 'payroll_payment' : 'payroll_accrual';
        }
        if (strpos($text, 'asset') !== false) {
            return 'asset_capitalization_request';
        }
        if (
            strpos($requestType, 'vendor_invoice') !== false
            || strpos($requestType, 'vendor_payment') !== false
            || strpos($text, 'invoice') !== false
            || strpos($text, 'grn') !== false
            || (strpos($text, 'vendor') !== false && strpos($text, 'approval') === false)
            || (strpos($text, 'procurement') !== false && strpos($text, 'approval') === false && strpos($text, 'purchase') !== false)
        ) {
            return 'procurement_vendor_invoice';
        }
        if (strpos($text, 'payment') !== false || strpos($text, 'bank') !== false || !empty($request['bank_required'])) {
            return 'payment';
        }

        return 'expense';
    }

    protected function insertDraftVoucherFromPayload(array $payload, $userId = null)
    {
        if (!$this->tableExists('finance_vouchers') || !$this->tableExists('finance_voucher_lines')) {
            throw new RuntimeException('Finance voucher tables are missing.');
        }

        $companyId = (int) ($payload['company_id'] ?? 0);
        if ($companyId <= 0) {
            throw new RuntimeException('Company is required for voucher draft.');
        }

        $requestedVoucherType = $this->normalizeVoucherTypeForDraft((string) ($payload['voucher_type'] ?? 'journal'));
        $voucherType = $this->coerceVoucherTypeForStorage($requestedVoucherType);
        $voucherDate = !empty($payload['voucher_date']) ? (string) $payload['voucher_date'] : date('Y-m-d');
        $branchId = isset($payload['branch_id']) && $payload['branch_id'] !== '' ? (int) $payload['branch_id'] : null;
        $lines = isset($payload['lines']) && is_array($payload['lines']) ? $payload['lines'] : array();
        if (count($lines) < 2) {
            throw new RuntimeException('Voucher draft needs at least two debit/credit lines.');
        }

        $preparedLines = array();
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($lines as $line) {
            $debit = $this->money($line['debit'] ?? 0);
            $credit = $this->money($line['credit'] ?? 0);
            if ($debit <= 0 && $credit <= 0) {
                continue;
            }
            if ($debit > 0 && $credit > 0) {
                throw new RuntimeException('Voucher draft line cannot contain both debit and credit.');
            }

            $account = $this->resolveDraftLineAccount($companyId, $line);
            $description = isset($line['line_narration']) ? (string) $line['line_narration'] : (isset($line['description']) ? (string) $line['description'] : (string) ($payload['narration'] ?? ''));

            $preparedLines[] = array(
                'account_id' => (int) ($account['id'] ?? 0),
                'account_code' => (string) ($account['account_code'] ?? ''),
                'account_name' => (string) ($account['account_name'] ?? ''),
                'description' => $description,
                'line_narration' => $description,
                'debit' => $debit,
                'credit' => $credit,
            );
            $totalDebit += $debit;
            $totalCredit += $credit;
        }

        if (count($preparedLines) < 2) {
            throw new RuntimeException('Voucher draft needs at least two valid lines.');
        }
        if (abs($totalDebit - $totalCredit) > 0.01) {
            throw new RuntimeException('Voucher draft debit and credit totals must be equal.');
        }
        if ($totalDebit <= 0) {
            throw new RuntimeException('Voucher draft amount must be greater than zero.');
        }

        $existing = null;
        $sourceType = trim((string) ($payload['source_type'] ?? ''));
        $sourceId = isset($payload['source_id']) ? (int) $payload['source_id'] : 0;
        if ($sourceType !== '' && $sourceId > 0) {
            $existing = $this->findLinkedVoucher($sourceType, $companyId, $sourceId);
            if ($existing) {
                return $existing;
            }
        }

        $now = date('Y-m-d H:i:s');
        $voucherNo = $this->generateDraftVoucherNo($companyId, $voucherType, $voucherDate);
        $voucherData = array(
            'company_id' => $companyId,
            'branch_id' => $branchId,
            'voucher_no' => $voucherNo,
            'voucher_type' => $voucherType,
            'voucher_date' => $voucherDate,
            'party_name' => isset($payload['party_name']) ? trim((string) $payload['party_name']) : null,
            'reference_no' => isset($payload['reference_no']) ? trim((string) $payload['reference_no']) : null,
            'payment_mode' => isset($payload['payment_mode']) ? trim((string) $payload['payment_mode']) : null,
            'amount' => round($totalDebit, 2),
            'narration' => isset($payload['narration']) ? trim((string) $payload['narration']) : null,
            'source_module' => isset($payload['source_module']) ? trim((string) $payload['source_module']) : null,
            'source_type' => $sourceType !== '' ? $sourceType : null,
            'source_id' => $sourceId > 0 ? $sourceId : null,
            'total_debit' => round($totalDebit, 2),
            'total_credit' => round($totalCredit, 2),
            'status' => $this->draftStatusForIntegration($payload),
            'created_by' => $userId !== null ? (int) $userId : (isset($payload['created_by']) ? (int) $payload['created_by'] : null),
            'updated_by' => $userId !== null ? (int) $userId : (isset($payload['created_by']) ? (int) $payload['created_by'] : null),
            'created_at' => $now,
            'updated_at' => $now,
        );

        $this->db->transBegin();
        try {
            $this->db->table('finance_vouchers')->insert($this->filterTableDataForDraft('finance_vouchers', $voucherData));
            $this->assertDbWriteOk(true, 'finance voucher draft insert');
            $voucherId = (int) $this->db->insertID();
            if ($voucherId <= 0) {
                throw new RuntimeException('Voucher draft header could not be created.');
            }

            $lineNo = 1;
            foreach ($preparedLines as $line) {
                $lineData = array(
                    'voucher_id' => $voucherId,
                    'line_no' => $lineNo,
                    'company_id' => $companyId,
                    'branch_id' => $branchId,
                    'account_id' => $line['account_id'],
                    'account_name' => $line['account_name'],
                    'account_code' => $line['account_code'],
                    'description' => $line['description'],
                    'line_narration' => $line['line_narration'],
                    'debit' => $line['debit'],
                    'credit' => $line['credit'],
                    'created_at' => $now,
                );
                $this->db->table('finance_voucher_lines')->insert($this->filterTableDataForDraft('finance_voucher_lines', $lineData));
                $this->assertDbWriteOk(true, 'finance voucher draft line insert');
                $lineNo++;
            }

            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Database transaction failed while creating voucher draft.');
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        return $this->findVoucherById($companyId, $voucherId);
    }

    protected function resolveDraftLineAccount($companyId, array $line)
    {
        $accountId = isset($line['account_id']) ? (int) $line['account_id'] : 0;
        if ($accountId > 0) {
            $row = $this->findAccountById($companyId, $accountId);
            if ($row) {
                return $row;
            }
        }

        $accountCode = isset($line['account_code']) ? trim((string) $line['account_code']) : '';
        $accountName = isset($line['account_name']) ? trim((string) $line['account_name']) : '';
        $row = $this->findAccount($companyId, $accountCode !== '' ? array($accountCode) : array(), $accountName !== '' ? array($accountName) : array());
        if ($row) {
            return $row;
        }

        if ($accountName !== '' || $accountCode !== '') {
            return $this->ensureAccount(
                $companyId,
                $accountCode !== '' ? $accountCode : $this->generateAccountCodeFromName($accountName),
                $accountName !== '' ? $accountName : $accountCode,
                'expense',
                'debit'
            );
        }

        throw new RuntimeException('Voucher draft line account could not be resolved.');
    }

    protected function findAccountById($companyId, $accountId)
    {
        if ($accountId <= 0 || !$this->tableExists('finance_accounts')) {
            return null;
        }
        return $this->db->table('finance_accounts')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $accountId)
            ->where('is_active', 1)
            ->get()
            ->getRowArray();
    }

    protected function generateAccountCodeFromName($name)
    {
        $base = strtoupper(preg_replace('/[^A-Z0-9]+/i', '', (string) $name));
        if ($base === '') {
            $base = 'ACC';
        }
        return substr($base, 0, 8) . date('His');
    }

    protected function findLinkedVoucherForPostingRequest($companyId, $requestId)
    {
        $row = $this->getRequest((int) $requestId, (int) $companyId);
        if ($row && !empty($row['voucher_id'])) {
            $voucher = $this->findVoucherById((int) $companyId, (int) $row['voucher_id']);
            if ($voucher && strtolower((string) ($voucher['status'] ?? '')) !== 'cancelled') {
                return $voucher;
            }
        }

        return $this->findLinkedVoucher('finance_posting_request', (int) $companyId, (int) $requestId);
    }

    protected function findLinkedVoucher($sourceType, $companyId, $sourceId)
    {
        if (!$this->tableExists('finance_vouchers')) {
            return null;
        }

        $builder = $this->db->table('finance_vouchers')
            ->where('company_id', (int) $companyId)
            ->where('source_type', (string) $sourceType)
            ->where('source_id', (int) $sourceId);
        $fields = $this->tableFields('finance_vouchers');
        if (in_array('deleted_at', $fields, true)) {
            $builder->where('deleted_at', null);
        }
        $builder->where('status !=', 'cancelled');

        return $builder->orderBy('id', 'DESC')->get()->getRowArray();
    }

    protected function findVoucherById($companyId, $voucherId)
    {
        if (!$this->tableExists('finance_vouchers') || (int) $voucherId <= 0) {
            return null;
        }
        return $this->db->table('finance_vouchers')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $voucherId)
            ->get()
            ->getRowArray();
    }

    protected function linkPostingRequestVoucher($companyId, $requestId, $voucherId, $voucherNo)
    {
        $fields = $this->tableFields($this->table);
        $update = array('updated_at' => date('Y-m-d H:i:s'));
        if (in_array('voucher_id', $fields, true)) {
            $update['voucher_id'] = (int) $voucherId;
        }
        if (in_array('voucher_no', $fields, true)) {
            $update['voucher_no'] = (string) $voucherNo;
        }

        if (count($update) > 1) {
            $this->db->table($this->table)
                ->where('company_id', (int) $companyId)
                ->where('id', (int) $requestId)
                ->update($update);
        }
    }

    protected function draftStatusForIntegration(array $payload): string
    {
        $requested = strtolower(trim((string) ($payload['status'] ?? 'pending_approval')));
        if (!in_array($requested, array('draft', 'pending_approval', 'approved'), true)) {
            $requested = 'pending_approval';
        }
        try {
            $fieldData = $this->db->getFieldData('finance_vouchers');
            foreach ($fieldData as $field) {
                if ((string) ($field->name ?? '') === 'status') {
                    $dbType = strtolower((string) ($field->type ?? ''));
                    if (strpos($dbType, 'enum') !== false && strpos($dbType, "'" . $requested . "'") === false) {
                        return 'draft';
                    }
                }
            }
        } catch (\Throwable $e) {
            return 'draft';
        }
        return $requested;
    }

    protected function generateDraftVoucherNo($companyId, $voucherType, $voucherDate)
    {
        // Delegate to canonical series (PV/PUR/SAL/…) — do not emit PURV/SV for new drafts.
        $model = new \App\Models\finance\FinanceVouchersModel($this->db);
        return $model->allocateVoucherNo((int) $companyId, strtolower(trim((string) $voucherType)));
    }

    protected function normalizeVoucherTypeForDraft($type)
    {
        $type = strtolower(trim((string) $type));
        return in_array($type, array('payment', 'receipt', 'journal', 'contra', 'purchase', 'sales', 'debit_note', 'credit_note', 'opening'), true) ? $type : 'journal';
    }

    protected function coerceVoucherTypeForStorage($type)
    {
        $type = strtolower(trim((string) $type));
        try {
            $fieldData = $this->db->getFieldData('finance_vouchers');
            foreach ($fieldData as $field) {
                if ((string) ($field->name ?? '') === 'voucher_type') {
                    $dbType = strtolower((string) ($field->type ?? ''));
                    if (strpos($dbType, 'enum') !== false && strpos($dbType, "'" . $type . "'") === false) {
                        return in_array($type, array('payment', 'receipt', 'journal', 'contra'), true) ? $type : 'journal';
                    }
                }
            }
        } catch (\Throwable $e) {
            return $type;
        }
        return $type;
    }

    protected function filterTableDataForDraft($table, array $data)
    {
        $fields = $this->tableFields($table);
        if (empty($fields)) {
            return $data;
        }
        $filtered = array();
        foreach ($data as $key => $value) {
            if (in_array($key, $fields, true)) {
                $filtered[$key] = $value;
            }
        }
        return $filtered;
    }

    protected function requireTable()
    {
        if (!$this->tableExists($this->table)) {
            throw new RuntimeException('Missing table `' . $this->table . '`. Run finance_posting_requests_install.sql first.');
        }
    }

    protected function assertDbWriteOk($result, $context)
    {
        if ($result === false || $this->db->error()['code']) {
            $error = $this->db->error();
            throw new RuntimeException($context . ' failed. MySQL #' . $error['code'] . ': ' . $error['message']);
        }
    }

    /**
     * PO finance approval / vendor-accepted PO is a spend commitment, not a voucher.
     */
    protected function isCommitmentOnlyRequest(array $row): bool
    {
        $eventType = strtolower(trim((string) ($row['event_type'] ?? '')));
        $payload = array();
        if (!empty($row['payload_json'])) {
            $decoded = json_decode((string) $row['payload_json'], true);
            $payload = is_array($decoded) ? $decoded : array();
        }
        $requestKey = strtolower(trim((string) ($payload['request_key'] ?? ($payload['event_key'] ?? ''))));
        $sourceType = strtolower(trim((string) ($row['source_type'] ?? ($payload['source_type'] ?? ''))));

        try {
            if ((new FinanceApPurchaseOrderService($this->db))->isPoMirrorEvent($requestKey, $eventType)) {
                return true;
            }
        } catch (\Throwable $e) {
            // Continue with local rules.
        }

        $commitmentEvents = array(
            'procurement_finance_approval',
            'purchase_spend_approval',
            'procurement_purchase_order',
            'purchase_order',
            'po_finance_mirror',
            'po_accepted',
            'purchase_order_accepted',
            'inventory_grn',
            'stock_received',
        );
        if (in_array($eventType, $commitmentEvents, true)) {
            return true;
        }
        if ($eventType !== '' && strpos($eventType, 'invoice') === false && (
            strpos($eventType, 'finance_approval') !== false
            || strpos($eventType, 'purchase_approval') !== false
            || strpos($eventType, 'purchase_order') !== false
        )) {
            return true;
        }
        if (strpos($sourceType, 'purchase_order') !== false && strpos($eventType, 'invoice') === false) {
            return true;
        }
        return false;
    }

    /**
     * Mirror an approved PO into AP Purchase Orders. Never writes GL.
     */
    protected function upsertCommitmentFromRequest($companyId, array $row, $userId = null): array
    {
        $payload = array();
        if (!empty($row['payload_json'])) {
            $decoded = json_decode((string) $row['payload_json'], true);
            $payload = is_array($decoded) ? $decoded : array();
        }
        $payload['po_id'] = (int) ($payload['po_id'] ?? ($payload['purchase_order_id'] ?? ($row['source_id'] ?? 0)));
        $payload['po_number'] = (string) ($payload['po_number'] ?? ($payload['purchase_order_no'] ?? ($row['source_ref_no'] ?? '')));
        $payload['party_name'] = (string) ($payload['party_name'] ?? ($payload['vendor_name'] ?? ($row['party_name'] ?? '')));
        $payload['vendor_name'] = (string) ($payload['vendor_name'] ?? $payload['party_name']);
        $payload['total_amount'] = $payload['total_amount'] ?? ($row['total_amount'] ?? ($row['amount'] ?? 0));
        $payload['tax_amount'] = $payload['tax_amount'] ?? ($row['tax_amount'] ?? 0);
        $payload['approval_status'] = 'Approved';
        $payload['po_status'] = (string) ($payload['po_status'] ?? 'Vendor Accepted');
        $payload['finance_approval_status'] = 'Approved';
        $payload['source_record_id'] = (int) ($payload['po_id'] ?: ($row['source_id'] ?? 0));
        $payload['source_reference_no'] = (string) ($payload['po_number'] ?: ($row['source_ref_no'] ?? ''));
        $payload['request_key'] = (string) ($payload['request_key'] ?? ('posting-request-' . (int) ($row['id'] ?? 0)));
        $payload['branch_id'] = $payload['branch_id'] ?? ($row['branch_id'] ?? null);

        try {
            return (new FinanceApPurchaseOrderService($this->db))->mirrorFromProcurement(
                (int) $companyId,
                (int) ($userId ?: 0),
                $payload
            );
        } catch (\Throwable $e) {
            log_message('error', 'AP PO commitment mirror failed: ' . $e->getMessage());
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    protected function decorateLifecycleStatuses(array $rows): array
    {
        $voucherIds = array();
        foreach ($rows as $row) {
            $id = (int) ($row['voucher_id'] ?? 0);
            if ($id > 0) {
                $voucherIds[$id] = $id;
            }
        }
        $voucherMap = array();
        if (!empty($voucherIds) && $this->tableExists('finance_vouchers')) {
            $vouchers = $this->db->table('finance_vouchers')
                ->select('id, voucher_no, status, source_module')
                ->whereIn('id', array_values($voucherIds))
                ->get()
                ->getResultArray();
            foreach ($vouchers as $voucher) {
                $voucherMap[(int) ($voucher['id'] ?? 0)] = $voucher;
            }
        }

        foreach ($rows as &$row) {
            $voucher = array();
            $vid = (int) ($row['voucher_id'] ?? 0);
            if ($vid > 0 && isset($voucherMap[$vid])) {
                $voucher = $voucherMap[$vid];
                $row['voucher_status'] = (string) ($voucher['status'] ?? '');
                if (empty($row['voucher_no'])) {
                    $row['voucher_no'] = (string) ($voucher['voucher_no'] ?? '');
                }
            }
            $life = $this->lifecycleStatusForRow($row, $voucher);
            $row['lifecycle_status'] = $life;
            $row['lifecycle_label'] = $this->lifecycleLabel($life);
        }
        unset($row);
        return $rows;
    }

    protected function lifecycleStatusForRow(array $row, array $voucher = array()): string
    {
        $status = strtolower((string) ($row['status'] ?? 'pending'));
        $voucherStatus = strtolower((string) ($voucher['status'] ?? ($row['voucher_status'] ?? '')));
        $voucherId = (int) ($row['voucher_id'] ?? 0);
        $commitment = $this->isCommitmentOnlyRequest($row);

        if ($status === 'rejected') {
            return 'rejected';
        }
        if ($status === 'failed') {
            return 'failed';
        }
        if ($status === 'posted' || $voucherStatus === 'posted') {
            return 'posted';
        }
        if ($commitment) {
            if ($status === 'approved') {
                return 'accepted';
            }
            return 'received';
        }
        if ($voucherId > 0) {
            if (in_array($voucherStatus, array('pending_approval', 'approved'), true)) {
                return 'pending_voucher_approval';
            }
            return 'draft_voucher_created';
        }
        if ($status === 'approved') {
            return 'accepted';
        }
        return 'received';
    }

    protected function lifecycleLabel($status): string
    {
        $map = array(
            'received' => 'Received',
            'validated' => 'Validated',
            'needs_review' => 'Needs Review',
            'rejected' => 'Rejected',
            'accepted' => 'Accepted',
            'draft_voucher_created' => 'Draft Voucher Created',
            'pending_voucher_approval' => 'Pending Voucher Approval',
            'posted' => 'Posted',
            'failed' => 'Failed',
            'retry_required' => 'Retry Required',
        );
        $status = strtolower((string) $status);
        return isset($map[$status]) ? $map[$status] : ucwords(str_replace('_', ' ', $status));
    }

    protected function tableExists($table)
    {
        try {
            return $this->db->tableExists($table);
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function tableFields($table)
    {
        try {
            return $this->db->getFieldNames($table);
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function nullableString($value)
    {
        $value = trim((string)$value);
        return $value === '' ? null : $value;
    }

    protected function nullableInt($value)
    {
        if ($value === null || $value === '') {
            return null;
        }
        $int = (int)$value;
        return $int > 0 ? $int : null;
    }

    protected function money($value)
    {
        return round((float)$value, 2);
    }
}
