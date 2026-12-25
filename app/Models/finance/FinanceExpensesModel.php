<?php

namespace App\Models\finance;

/**
 * Finance Expenses workflow model (claims / direct / mileage / recurring / reimbursements view).
 * Workflow tables only — does not post vouchers, GL, or bank payments.
 * PHP 7.4.33 compatible.
 */
class FinanceExpensesModel extends FinanceBaseModel
{
    /** @var array<int,string> */
    protected $categories = array(
        'Travel', 'Mileage', 'Fuel', 'Hotel', 'Food', 'Taxi', 'Toll', 'Parking',
        'Office Supplies', 'Communication', 'Entertainment', 'Training', 'Miscellaneous',
    );

    public function ensureTables()
    {
        $db = $this->financeDb();
        $statements = array(
            "CREATE TABLE IF NOT EXISTS `finance_expense_claims` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `company_id` INT UNSIGNED NOT NULL,
              `branch_id` INT UNSIGNED NULL DEFAULT NULL,
              `claim_no` VARCHAR(40) NOT NULL,
              `claim_type` VARCHAR(32) NOT NULL DEFAULT 'claim',
              `employee_id` INT UNSIGNED NULL DEFAULT NULL,
              `employee_tag_id` VARCHAR(64) NULL DEFAULT NULL,
              `employee_name` VARCHAR(160) NOT NULL DEFAULT '',
              `department` VARCHAR(120) NULL DEFAULT NULL,
              `manager_user_id` INT UNSIGNED NULL DEFAULT NULL,
              `manager_name` VARCHAR(160) NULL DEFAULT NULL,
              `claim_date` DATE NOT NULL,
              `period_from` DATE NULL DEFAULT NULL,
              `period_to` DATE NULL DEFAULT NULL,
              `business_purpose` VARCHAR(500) NULL DEFAULT NULL,
              `cost_center` VARCHAR(120) NULL DEFAULT NULL,
              `project_code` VARCHAR(120) NULL DEFAULT NULL,
              `currency_code` VARCHAR(10) NOT NULL DEFAULT 'INR',
              `total_claimed` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
              `total_approved` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
              `status` VARCHAR(40) NOT NULL DEFAULT 'draft',
              `payment_status` VARCHAR(40) NOT NULL DEFAULT 'not_required',
              `request_id` BIGINT UNSIGNED NULL DEFAULT NULL,
              `request_no` VARCHAR(64) NULL DEFAULT NULL,
              `voucher_id` BIGINT UNSIGNED NULL DEFAULT NULL,
              `voucher_no` VARCHAR(64) NULL DEFAULT NULL,
              `bank_payment_request_id` BIGINT UNSIGNED NULL DEFAULT NULL,
              `bank_payment_ref` VARCHAR(80) NULL DEFAULT NULL,
              `correlation_id` VARCHAR(80) NULL DEFAULT NULL,
              `source_module` VARCHAR(40) NOT NULL DEFAULT 'finance',
              `source_record_id` BIGINT UNSIGNED NULL DEFAULT NULL,
              `source_reference_no` VARCHAR(80) NULL DEFAULT NULL,
              `decision_note` TEXT NULL,
              `policy_flags_json` TEXT NULL,
              `created_by` INT UNSIGNED NULL DEFAULT NULL,
              `updated_by` INT UNSIGNED NULL DEFAULT NULL,
              `created_at` DATETIME NULL DEFAULT NULL,
              `updated_at` DATETIME NULL DEFAULT NULL,
              `deleted_at` DATETIME NULL DEFAULT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_fexp_claim_company_no` (`company_id`, `claim_no`),
              KEY `idx_fexp_claim_company_status` (`company_id`, `status`),
              KEY `idx_fexp_claim_type` (`company_id`, `claim_type`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `finance_expense_claim_items` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `company_id` INT UNSIGNED NOT NULL,
              `claim_id` BIGINT UNSIGNED NOT NULL,
              `line_no` INT UNSIGNED NOT NULL DEFAULT 1,
              `expense_date` DATE NULL DEFAULT NULL,
              `category` VARCHAR(80) NOT NULL DEFAULT 'Miscellaneous',
              `description` VARCHAR(500) NULL DEFAULT NULL,
              `merchant` VARCHAR(160) NULL DEFAULT NULL,
              `amount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
              `tax_amount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
              `approved_amount` DECIMAL(18,2) NULL DEFAULT NULL,
              `currency_code` VARCHAR(10) NOT NULL DEFAULT 'INR',
              `cost_center` VARCHAR(120) NULL DEFAULT NULL,
              `project_code` VARCHAR(120) NULL DEFAULT NULL,
              `payment_method` VARCHAR(60) NULL DEFAULT NULL,
              `receipt_available` TINYINT(1) NOT NULL DEFAULT 0,
              `receipt_id` BIGINT UNSIGNED NULL DEFAULT NULL,
              `notes` VARCHAR(500) NULL DEFAULT NULL,
              `adjustment_reason` VARCHAR(500) NULL DEFAULT NULL,
              `created_at` DATETIME NULL DEFAULT NULL,
              `updated_at` DATETIME NULL DEFAULT NULL,
              `deleted_at` DATETIME NULL DEFAULT NULL,
              PRIMARY KEY (`id`),
              KEY `idx_fexp_item_claim` (`claim_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `finance_expense_receipts` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `company_id` INT UNSIGNED NOT NULL,
              `claim_id` BIGINT UNSIGNED NOT NULL,
              `item_id` BIGINT UNSIGNED NULL DEFAULT NULL,
              `file_name` VARCHAR(255) NOT NULL DEFAULT '',
              `stored_name` VARCHAR(255) NOT NULL DEFAULT '',
              `relative_path` VARCHAR(500) NOT NULL DEFAULT '',
              `mime_type` VARCHAR(120) NULL DEFAULT NULL,
              `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
              `uploaded_by` INT UNSIGNED NULL DEFAULT NULL,
              `created_at` DATETIME NULL DEFAULT NULL,
              `deleted_at` DATETIME NULL DEFAULT NULL,
              PRIMARY KEY (`id`),
              KEY `idx_fexp_receipt_claim` (`claim_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `finance_expense_mileage` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `company_id` INT UNSIGNED NOT NULL,
              `claim_id` BIGINT UNSIGNED NOT NULL,
              `travel_date` DATE NULL DEFAULT NULL,
              `purpose` VARCHAR(500) NULL DEFAULT NULL,
              `from_location` VARCHAR(200) NULL DEFAULT NULL,
              `to_location` VARCHAR(200) NULL DEFAULT NULL,
              `vehicle_type` VARCHAR(80) NULL DEFAULT NULL,
              `distance_km` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
              `rate_per_km` DECIMAL(12,4) NOT NULL DEFAULT 0.0000,
              `mileage_amount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
              `fuel_amount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
              `toll_amount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
              `parking_amount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
              `other_amount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
              `fuel_included_in_rate` TINYINT(1) NOT NULL DEFAULT 1,
              `approved_distance_km` DECIMAL(12,2) NULL DEFAULT NULL,
              `approved_rate_per_km` DECIMAL(12,4) NULL DEFAULT NULL,
              `approved_total` DECIMAL(18,2) NULL DEFAULT NULL,
              `created_at` DATETIME NULL DEFAULT NULL,
              `updated_at` DATETIME NULL DEFAULT NULL,
              `deleted_at` DATETIME NULL DEFAULT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_fexp_mileage_claim` (`claim_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS `finance_recurring_expenses` (
              `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
              `company_id` INT UNSIGNED NOT NULL,
              `branch_id` INT UNSIGNED NULL DEFAULT NULL,
              `recurring_no` VARCHAR(40) NOT NULL,
              `expense_name` VARCHAR(200) NOT NULL,
              `category` VARCHAR(80) NOT NULL DEFAULT 'Miscellaneous',
              `vendor_payee` VARCHAR(160) NULL DEFAULT NULL,
              `expected_amount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
              `frequency` VARCHAR(40) NOT NULL DEFAULT 'monthly',
              `start_date` DATE NULL DEFAULT NULL,
              `end_date` DATE NULL DEFAULT NULL,
              `next_due_date` DATE NULL DEFAULT NULL,
              `ledger_code` VARCHAR(64) NULL DEFAULT NULL,
              `cost_center` VARCHAR(120) NULL DEFAULT NULL,
              `auto_create_draft` TINYINT(1) NOT NULL DEFAULT 1,
              `approval_required` TINYINT(1) NOT NULL DEFAULT 1,
              `status` VARCHAR(40) NOT NULL DEFAULT 'active',
              `last_generated_claim_id` BIGINT UNSIGNED NULL DEFAULT NULL,
              `notes` VARCHAR(500) NULL DEFAULT NULL,
              `created_by` INT UNSIGNED NULL DEFAULT NULL,
              `updated_by` INT UNSIGNED NULL DEFAULT NULL,
              `created_at` DATETIME NULL DEFAULT NULL,
              `updated_at` DATETIME NULL DEFAULT NULL,
              `deleted_at` DATETIME NULL DEFAULT NULL,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_fexp_recurring_company_no` (`company_id`, `recurring_no`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        );

        foreach ($statements as $sql) {
            try {
                $db->query($sql);
            } catch (\Throwable $e) {
                log_message('error', 'Finance expenses ensureTables: ' . $e->getMessage());
            }
        }
    }

    /**
     * @param int $companyId
     * @param array $filters
     * @return array
     */
    public function getPageData($companyId, array $filters)
    {
        $this->ensureTables();
        $companyId = (int) $companyId;
        $tab = $this->normalizeTab((string) ($filters['tab'] ?? 'overview'));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = (int) ($filters['per_page'] ?? 10);
        if ($perPage < 5 || $perPage > 100) {
            $perPage = 10;
        }
        $detailKey = trim((string) ($filters['detail_key'] ?? ''));
        $period = $this->normalizePeriod((string) ($filters['period'] ?? 'all'));
        $dateRange = $this->periodToDateRange($period, (string) ($filters['from_date'] ?? ''), (string) ($filters['to_date'] ?? ''));
        $filters['period'] = $period;
        $filters['from_date'] = $dateRange['from_date'];
        $filters['to_date'] = $dateRange['to_date'];

        $tabs = $this->publicTabs();
        $kpis = $this->getOverviewKpis($companyId, $dateRange);
        $rowsPayload = $this->getTabRows($companyId, $tab, $filters, $page, $perPage, $dateRange);
        $detail = $this->getKpiDetail($companyId, $detailKey, $filters, $dateRange);

        return array(
            'tabs' => $tabs,
            'active_tab' => $tab,
            'categories' => $this->categories,
            'statuses' => $this->statusListForTab($tab),
            'filters' => array(
                'company_id' => $companyId,
                'branch_id' => (int) ($filters['branch_id'] ?? 0),
                'status' => (string) ($filters['status'] ?? 'all'),
                'category' => (string) ($filters['category'] ?? 'all'),
                'search' => (string) ($filters['search'] ?? ''),
                'period' => $period,
                'from_date' => $dateRange['from_date'],
                'to_date' => $dateRange['to_date'],
                'detail_key' => $detailKey,
            ),
            'kpis' => $kpis,
            'charts' => $this->getCharts($companyId, $dateRange),
            'rows' => $rowsPayload['rows'],
            'total' => $rowsPayload['total'],
            'pagination' => array(
                'page' => $page,
                'per_page' => $perPage,
                'total' => $rowsPayload['total'],
                'total_pages' => max(1, (int) ceil($rowsPayload['total'] / $perPage)),
            ),
            'detail' => $detail,
            'integrations' => $this->integrationSnapshot($companyId, $dateRange),
        );
    }

    /**
     * @return array
     */
    public function getClaim($companyId, $claimId)
    {
        $this->ensureTables();
        $db = $this->financeDb();
        $row = $db->table('finance_expense_claims')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $claimId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();
        if (!is_array($row)) {
            return array();
        }
        $row['items'] = $db->table('finance_expense_claim_items')
            ->where('claim_id', (int) $claimId)
            ->where('deleted_at', null)
            ->orderBy('line_no', 'ASC')
            ->get()
            ->getResultArray();
        $row['receipts'] = $db->table('finance_expense_receipts')
            ->where('claim_id', (int) $claimId)
            ->where('deleted_at', null)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
        $row['mileage'] = $db->table('finance_expense_mileage')
            ->where('claim_id', (int) $claimId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();
        return $row;
    }

    /**
     * @param int $companyId
     * @param int $userId
     * @param string $tab
     * @param array $payload
     * @return array
     */
    public function saveRecord($companyId, $userId, $tab, array $payload)
    {
        $this->ensureTables();
        $tab = $this->normalizeTab($tab);
        if ($tab === 'recurring') {
            return $this->saveRecurring($companyId, $userId, $payload);
        }
        if ($tab === 'overview' || $tab === 'reimbursements') {
            return array('success' => false, 'message' => 'This tab is read-only.');
        }
        return $this->saveClaim($companyId, $userId, $tab, $payload);
    }

    /**
     * @return array
     */
    public function deleteRecord($companyId, $userId, $tab, $id)
    {
        $this->ensureTables();
        $db = $this->financeDb();
        $now = $this->nowDateTime();
        $tab = $this->normalizeTab($tab);
        $id = (int) $id;

        if ($tab === 'recurring') {
            $row = $db->table('finance_recurring_expenses')
                ->where('company_id', (int) $companyId)
                ->where('id', $id)
                ->where('deleted_at', null)
                ->get()->getRowArray();
            if (!is_array($row)) {
                return array('success' => false, 'message' => 'Recurring expense not found.');
            }
            $db->table('finance_recurring_expenses')->where('id', $id)->update(array(
                'deleted_at' => $now,
                'updated_at' => $now,
                'updated_by' => $userId > 0 ? $userId : null,
            ));
            return array('success' => true, 'message' => 'Recurring expense deleted.');
        }

        $claim = $db->table('finance_expense_claims')
            ->where('company_id', (int) $companyId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->get()->getRowArray();
        if (!is_array($claim)) {
            return array('success' => false, 'message' => 'Expense record not found.');
        }
        $status = strtolower((string) ($claim['status'] ?? ''));
        if (!in_array($status, array('draft', 'returned', 'cancelled'), true)) {
            return array('success' => false, 'message' => 'Only draft/returned/cancelled expenses can be deleted.');
        }
        $db->table('finance_expense_claims')->where('id', $id)->update(array(
            'deleted_at' => $now,
            'updated_at' => $now,
            'updated_by' => $userId > 0 ? $userId : null,
        ));
        return array('success' => true, 'message' => 'Expense deleted.');
    }

    /**
     * Workflow transition. Does not post vouchers/GL.
     *
     * @return array
     */
    public function transitionStatus($companyId, $userId, $claimId, $action, $note = '')
    {
        $this->ensureTables();
        $db = $this->financeDb();
        $claim = $db->table('finance_expense_claims')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $claimId)
            ->where('deleted_at', null)
            ->get()->getRowArray();
        if (!is_array($claim)) {
            return array('success' => false, 'message' => 'Claim not found.');
        }

        $status = strtolower((string) ($claim['status'] ?? 'draft'));
        $action = strtolower(trim((string) $action));
        $map = array(
            'submit' => array('from' => array('draft', 'returned'), 'to' => 'submitted'),
            'manager_approve' => array('from' => array('submitted', 'manager_review'), 'to' => 'finance_review'),
            'manager_reject' => array('from' => array('submitted', 'manager_review'), 'to' => 'rejected'),
            'finance_approve' => array('from' => array('finance_review'), 'to' => 'approved'),
            'finance_return' => array('from' => array('finance_review', 'submitted'), 'to' => 'returned'),
            'finance_reject' => array('from' => array('finance_review'), 'to' => 'rejected'),
            'cancel' => array('from' => array('draft', 'returned', 'submitted'), 'to' => 'cancelled'),
            'withdraw' => array('from' => array('submitted'), 'to' => 'draft'),
        );

        if (!isset($map[$action])) {
            return array('success' => false, 'message' => 'Unknown action.');
        }
        if (!in_array($status, $map[$action]['from'], true)) {
            return array('success' => false, 'message' => 'Action not allowed from status: ' . $status);
        }

        $to = $map[$action]['to'];
        $now = $this->nowDateTime();
        $update = array(
            'status' => $to,
            'updated_at' => $now,
            'updated_by' => $userId > 0 ? $userId : null,
            'decision_note' => trim((string) $note) !== '' ? trim((string) $note) : ($claim['decision_note'] ?? null),
        );

        if ($to === 'approved' && (float) ($claim['total_approved'] ?? 0) <= 0) {
            $update['total_approved'] = (float) ($claim['total_claimed'] ?? 0);
        }
        if (in_array($to, array('approved', 'finance_review'), true)) {
            $update['payment_status'] = 'awaiting_reimbursement';
        }
        if ($to === 'rejected' || $to === 'cancelled') {
            $update['payment_status'] = 'not_required';
        }

        $db->table('finance_expense_claims')->where('id', (int) $claimId)->update($update);
        $fresh = $this->getClaim($companyId, $claimId);

        $bridge = null;
        if ($action === 'finance_approve') {
            $bridge = $this->bridgeToFinanceRequest($companyId, $userId, $fresh);
            if (!empty($bridge['success'])) {
                $fresh = $this->getClaim($companyId, $claimId);
            }
        }

        return array(
            'success' => true,
            'message' => 'Status updated to ' . $to . '.',
            'claim' => $fresh,
            'request_bridge' => $bridge,
        );
    }

    /**
     * Create/link employee_reimbursement finance request + draft voucher via existing engine.
     * Idempotent on claim.request_id / correlation_id.
     *
     * @return array
     */
    public function bridgeToFinanceRequest($companyId, $userId, array $claim)
    {
        $claimId = (int) ($claim['id'] ?? 0);
        if ($claimId <= 0) {
            return array('success' => false, 'message' => 'Invalid claim.');
        }

        // Already bridged
        if (!empty($claim['request_id'])) {
            return array(
                'success' => true,
                'message' => 'Finance request already linked.',
                'request_id' => (int) $claim['request_id'],
                'request_no' => (string) ($claim['request_no'] ?? ''),
                'idempotent' => true,
            );
        }

        $amount = (float) ($claim['total_approved'] ?? 0);
        if ($amount <= 0) {
            $amount = (float) ($claim['total_claimed'] ?? 0);
        }
        if ($amount <= 0) {
            return array('success' => false, 'message' => 'Approved amount required before posting bridge.');
        }

        $correlation = trim((string) ($claim['correlation_id'] ?? ''));
        if ($correlation === '') {
            $correlation = 'EXP-CLAIM-' . $claimId;
        }

        try {
            $requestsModel = new FinanceRequestsModel();
            $existing = null;
            $db = $this->financeDb();
            if ($db->tableExists('finance_requests')) {
                $existing = $db->table('finance_requests')
                    ->where('company_id', (int) $companyId)
                    ->groupStart()
                        ->where('reference_type', 'expense_claim')
                        ->where('reference_id', $claimId)
                    ->groupEnd()
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getRowArray();
            }

            if (is_array($existing) && !empty($existing['id'])) {
                $request = $existing;
            } else {
                $request = $requestsModel->createRequest((int) $companyId, (int) $userId, array(
                    'source_module' => 'finance_expenses',
                    'request_type' => 'employee_reimbursement',
                    'title' => 'Expense reimbursement ' . (string) ($claim['claim_no'] ?? ('#' . $claimId)),
                    'description' => trim(
                        (string) ($claim['business_purpose'] ?? '')
                        . ' | Employee: ' . (string) ($claim['employee_name'] ?? '')
                        . ' | Claim: ' . (string) ($claim['claim_no'] ?? '')
                    ),
                    'amount' => $amount,
                    'branch_id' => !empty($claim['branch_id']) ? (int) $claim['branch_id'] : null,
                    'status' => 'approved',
                    'priority' => 'normal',
                    'reference_type' => 'expense_claim',
                    'reference_id' => $claimId,
                    'beneficiary_name' => (string) ($claim['employee_name'] ?? ''),
                    'payment_required' => 1,
                    'bank_required' => 1,
                ));
            }

            $requestId = (int) ($request['id'] ?? 0);
            $requestNo = (string) ($request['request_code'] ?? '');
            $voucherDraft = null;

            if ($requestId > 0) {
                // Ensure status approved so draft voucher helper accepts it.
                $status = strtolower((string) ($request['status'] ?? ''));
                if (!in_array($status, array('approved', 'completed'), true)) {
                    $requestsModel->updateStatus((int) $companyId, (int) $userId, $requestId, 'approved', 'Expense claim finance approved');
                    $request = $requestsModel->getRequest((int) $companyId, $requestId);
                }

                $engine = new \App\Services\finance\FinancePostingRequestEngine();
                $voucherDraft = $engine->ensureDraftVoucherForFinanceRequestRow(
                    (int) $companyId,
                    is_array($request) ? $request : array(),
                    (int) $userId
                );
            }

            $voucherId = 0;
            $voucherNo = '';
            if (is_array($voucherDraft)) {
                $voucherId = (int) ($voucherDraft['voucher_id'] ?? $voucherDraft['id'] ?? 0);
                $voucherNo = (string) ($voucherDraft['voucher_no'] ?? $voucherDraft['voucher_number'] ?? '');
            }

            $now = $this->nowDateTime();
            $db->table('finance_expense_claims')->where('id', $claimId)->update(array(
                'request_id' => $requestId > 0 ? $requestId : null,
                'request_no' => $requestNo !== '' ? $requestNo : null,
                'voucher_id' => $voucherId > 0 ? $voucherId : null,
                'voucher_no' => $voucherNo !== '' ? $voucherNo : null,
                'correlation_id' => $correlation,
                'source_module' => 'finance_expenses',
                'source_record_id' => $claimId,
                'source_reference_no' => (string) ($claim['claim_no'] ?? ''),
                'status' => 'approved',
                'payment_status' => 'awaiting_reimbursement',
                'updated_at' => $now,
                'updated_by' => $userId > 0 ? $userId : null,
            ));

            // If draft voucher exists, mark claim posted (GL not yet — voucher still draft).
            if ($voucherId > 0) {
                $db->table('finance_expense_claims')->where('id', $claimId)->update(array(
                    'status' => 'posted',
                    'updated_at' => $now,
                ));
            }

            return array(
                'success' => true,
                'message' => 'Linked to existing Finance Request / draft voucher path.',
                'request_id' => $requestId,
                'request_no' => $requestNo,
                'voucher_draft' => $voucherDraft,
            );
        } catch (\Throwable $e) {
            log_message('error', 'Expense→Request bridge failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Request bridge failed: ' . $e->getMessage());
        }
    }

    /**
     * Link bank payment request ref onto claim (display only; does not create bank payment).
     *
     * @return array
     */
    public function linkBankPaymentRef($companyId, $userId, $claimId, $bankPaymentRequestId, $bankRef = '')
    {
        $this->ensureTables();
        $db = $this->financeDb();
        $claimId = (int) $claimId;
        $claim = $db->table('finance_expense_claims')
            ->where('company_id', (int) $companyId)
            ->where('id', $claimId)
            ->where('deleted_at', null)
            ->get()->getRowArray();
        if (!is_array($claim)) {
            return array('success' => false, 'message' => 'Claim not found.');
        }

        $db->table('finance_expense_claims')->where('id', $claimId)->update(array(
            'bank_payment_request_id' => (int) $bankPaymentRequestId > 0 ? (int) $bankPaymentRequestId : null,
            'bank_payment_ref' => trim((string) $bankRef) !== '' ? trim((string) $bankRef) : null,
            'payment_status' => 'in_banking_queue',
            'updated_at' => $this->nowDateTime(),
            'updated_by' => $userId > 0 ? $userId : null,
        ));

        return array('success' => true, 'message' => 'Bank payment reference linked.', 'claim' => $this->getClaim($companyId, $claimId));
    }

    /**
     * Generate draft direct expense from recurring rule (no auto-post).
     *
     * @return array
     */
    public function generateRecurringDraft($companyId, $userId, $recurringId)
    {
        $this->ensureTables();
        $db = $this->financeDb();
        $row = $db->table('finance_recurring_expenses')
            ->where('company_id', (int) $companyId)
            ->where('id', (int) $recurringId)
            ->where('deleted_at', null)
            ->get()->getRowArray();
        if (!is_array($row)) {
            return array('success' => false, 'message' => 'Recurring expense not found.');
        }
        if (strtolower((string) ($row['status'] ?? '')) !== 'active') {
            return array('success' => false, 'message' => 'Recurring expense is not active.');
        }

        $payload = array(
            'claim_type' => 'direct',
            'employee_name' => (string) ($row['vendor_payee'] ?? 'Recurring Payee'),
            'claim_date' => date('Y-m-d'),
            'business_purpose' => 'Recurring: ' . (string) ($row['expense_name'] ?? ''),
            'cost_center' => (string) ($row['cost_center'] ?? ''),
            'status' => 'draft',
            'items' => array(array(
                'expense_date' => date('Y-m-d'),
                'category' => (string) ($row['category'] ?? 'Miscellaneous'),
                'description' => (string) ($row['expense_name'] ?? 'Recurring expense'),
                'merchant' => (string) ($row['vendor_payee'] ?? ''),
                'amount' => (float) ($row['expected_amount'] ?? 0),
                'tax_amount' => 0,
            )),
        );
        $saved = $this->saveClaim($companyId, $userId, 'direct', $payload);
        if (empty($saved['success'])) {
            return $saved;
        }

        $claimId = (int) ($saved['id'] ?? 0);
        $next = $this->advanceNextDueDate(
            (string) ($row['next_due_date'] ?? date('Y-m-d')),
            (string) ($row['frequency'] ?? 'monthly')
        );
        $db->table('finance_recurring_expenses')->where('id', (int) $recurringId)->update(array(
            'last_generated_claim_id' => $claimId > 0 ? $claimId : null,
            'next_due_date' => $next,
            'updated_at' => $this->nowDateTime(),
            'updated_by' => $userId > 0 ? $userId : null,
        ));

        return array(
            'success' => true,
            'message' => 'Draft direct expense generated (not posted).',
            'claim_id' => $claimId,
            'next_due_date' => $next,
        );
    }

    /**
     * @return array
     */
    public function addReceiptMeta($companyId, $userId, $claimId, array $meta)
    {
        $this->ensureTables();
        $db = $this->financeDb();
        $claimId = (int) $claimId;
        $claim = $db->table('finance_expense_claims')
            ->where('company_id', (int) $companyId)
            ->where('id', $claimId)
            ->where('deleted_at', null)
            ->get()->getRowArray();
        if (!is_array($claim)) {
            return array('success' => false, 'message' => 'Claim not found.');
        }

        $db->table('finance_expense_receipts')->insert(array(
            'company_id' => (int) $companyId,
            'claim_id' => $claimId,
            'item_id' => !empty($meta['item_id']) ? (int) $meta['item_id'] : null,
            'file_name' => (string) ($meta['file_name'] ?? ''),
            'stored_name' => (string) ($meta['stored_name'] ?? ''),
            'relative_path' => (string) ($meta['relative_path'] ?? ''),
            'mime_type' => (string) ($meta['mime_type'] ?? ''),
            'file_size' => (int) ($meta['file_size'] ?? 0),
            'uploaded_by' => $userId > 0 ? $userId : null,
            'created_at' => $this->nowDateTime(),
        ));

        return array('success' => true, 'id' => (int) $db->insertID(), 'message' => 'Receipt saved.');
    }

    // ---- internals ----

    protected function saveClaim($companyId, $userId, $tab, array $payload)
    {
        $db = $this->financeDb();
        $now = $this->nowDateTime();
        $id = (int) ($payload['id'] ?? 0);
        $claimType = $this->claimTypeForTab($tab, (string) ($payload['claim_type'] ?? ''));

        if ($id > 0) {
            $existing = $db->table('finance_expense_claims')
                ->where('company_id', (int) $companyId)
                ->where('id', $id)
                ->where('deleted_at', null)
                ->get()->getRowArray();
            if (!is_array($existing)) {
                return array('success' => false, 'message' => 'Expense not found.');
            }
            $st = strtolower((string) ($existing['status'] ?? ''));
            if (!in_array($st, array('draft', 'returned'), true)) {
                return array('success' => false, 'message' => 'Only draft/returned expenses can be edited.');
            }
        }

        $mileage = isset($payload['mileage']) && is_array($payload['mileage']) ? $payload['mileage'] : null;
        $items = isset($payload['items']) && is_array($payload['items']) ? $payload['items'] : array();

        if ($claimType === 'mileage' && is_array($mileage)) {
            $calc = $this->calculateMileage($mileage);
            $mileage = array_merge($mileage, $calc);
            if (empty($items)) {
                $items = array(array(
                    'expense_date' => (string) ($mileage['travel_date'] ?? date('Y-m-d')),
                    'category' => 'Mileage',
                    'description' => trim((string) ($mileage['from_location'] ?? '') . ' → ' . (string) ($mileage['to_location'] ?? '')),
                    'amount' => (float) ($calc['total'] ?? 0),
                    'tax_amount' => 0,
                ));
            }
        }

        $total = 0.0;
        foreach ($items as $item) {
            $total += (float) ($item['amount'] ?? 0) + (float) ($item['tax_amount'] ?? 0);
        }
        if ($total <= 0 && is_array($mileage)) {
            $total = (float) ($mileage['total'] ?? 0);
        }

        $header = array(
            'company_id' => (int) $companyId,
            'branch_id' => !empty($payload['branch_id']) ? (int) $payload['branch_id'] : null,
            'claim_type' => $claimType,
            'employee_id' => !empty($payload['employee_id']) ? (int) $payload['employee_id'] : null,
            'employee_tag_id' => $this->clean((string) ($payload['employee_tag_id'] ?? ''), 64),
            'employee_name' => $this->clean((string) ($payload['employee_name'] ?? ''), 160),
            'department' => $this->clean((string) ($payload['department'] ?? ''), 120),
            'manager_user_id' => !empty($payload['manager_user_id']) ? (int) $payload['manager_user_id'] : null,
            'manager_name' => $this->clean((string) ($payload['manager_name'] ?? ''), 160),
            'claim_date' => $this->safeDate($payload['claim_date'] ?? null) ?: date('Y-m-d'),
            'period_from' => $this->safeDate($payload['period_from'] ?? null),
            'period_to' => $this->safeDate($payload['period_to'] ?? null),
            'business_purpose' => $this->clean((string) ($payload['business_purpose'] ?? ''), 500),
            'cost_center' => $this->clean((string) ($payload['cost_center'] ?? ''), 120),
            'project_code' => $this->clean((string) ($payload['project_code'] ?? ''), 120),
            'currency_code' => $this->clean((string) ($payload['currency_code'] ?? 'INR'), 10) ?: 'INR',
            'total_claimed' => round($total, 2),
            'total_approved' => isset($payload['total_approved']) ? round((float) $payload['total_approved'], 2) : round($total, 2),
            'updated_at' => $now,
            'updated_by' => $userId > 0 ? $userId : null,
        );

        if ($header['employee_name'] === '') {
            $header['employee_name'] = $claimType === 'direct' ? 'Company Direct' : 'Employee';
        }

        if ($id > 0) {
            $db->table('finance_expense_claims')->where('id', $id)->update($header);
        } else {
            $header['claim_no'] = $this->nextClaimNo($companyId, $claimType);
            $header['status'] = 'draft';
            $header['payment_status'] = $claimType === 'direct' ? 'not_required' : 'not_required';
            $header['correlation_id'] = 'EXP-' . strtoupper(substr(md5(uniqid((string) mt_rand(), true)), 0, 12));
            $header['created_at'] = $now;
            $header['created_by'] = $userId > 0 ? $userId : null;
            $db->table('finance_expense_claims')->insert($header);
            $id = (int) $db->insertID();
        }

        // Replace items
        $db->table('finance_expense_claim_items')->where('claim_id', $id)->update(array('deleted_at' => $now));
        $line = 1;
        foreach ($items as $item) {
            $amt = round((float) ($item['amount'] ?? 0), 2);
            $tax = round((float) ($item['tax_amount'] ?? 0), 2);
            $db->table('finance_expense_claim_items')->insert(array(
                'company_id' => (int) $companyId,
                'claim_id' => $id,
                'line_no' => $line++,
                'expense_date' => $this->safeDate($item['expense_date'] ?? null),
                'category' => $this->clean((string) ($item['category'] ?? 'Miscellaneous'), 80) ?: 'Miscellaneous',
                'description' => $this->clean((string) ($item['description'] ?? ''), 500),
                'merchant' => $this->clean((string) ($item['merchant'] ?? ''), 160),
                'amount' => $amt,
                'tax_amount' => $tax,
                'approved_amount' => isset($item['approved_amount']) ? round((float) $item['approved_amount'], 2) : ($amt + $tax),
                'currency_code' => $header['currency_code'],
                'cost_center' => $this->clean((string) ($item['cost_center'] ?? $header['cost_center']), 120),
                'project_code' => $this->clean((string) ($item['project_code'] ?? $header['project_code']), 120),
                'payment_method' => $this->clean((string) ($item['payment_method'] ?? ''), 60),
                'receipt_available' => !empty($item['receipt_available']) ? 1 : 0,
                'notes' => $this->clean((string) ($item['notes'] ?? ''), 500),
                'created_at' => $now,
                'updated_at' => $now,
            ));
        }

        if ($claimType === 'mileage' && is_array($mileage)) {
            $existingM = $db->table('finance_expense_mileage')->where('claim_id', $id)->where('deleted_at', null)->get()->getRowArray();
            $mRow = array(
                'company_id' => (int) $companyId,
                'claim_id' => $id,
                'travel_date' => $this->safeDate($mileage['travel_date'] ?? null),
                'purpose' => $this->clean((string) ($mileage['purpose'] ?? ''), 500),
                'from_location' => $this->clean((string) ($mileage['from_location'] ?? ''), 200),
                'to_location' => $this->clean((string) ($mileage['to_location'] ?? ''), 200),
                'vehicle_type' => $this->clean((string) ($mileage['vehicle_type'] ?? ''), 80),
                'distance_km' => round((float) ($mileage['distance_km'] ?? 0), 2),
                'rate_per_km' => round((float) ($mileage['rate_per_km'] ?? 0), 4),
                'mileage_amount' => round((float) ($mileage['mileage_amount'] ?? 0), 2),
                'fuel_amount' => round((float) ($mileage['fuel_amount'] ?? 0), 2),
                'toll_amount' => round((float) ($mileage['toll_amount'] ?? 0), 2),
                'parking_amount' => round((float) ($mileage['parking_amount'] ?? 0), 2),
                'other_amount' => round((float) ($mileage['other_amount'] ?? 0), 2),
                'fuel_included_in_rate' => !empty($mileage['fuel_included_in_rate']) ? 1 : 0,
                'approved_distance_km' => isset($mileage['approved_distance_km']) ? round((float) $mileage['approved_distance_km'], 2) : null,
                'approved_rate_per_km' => isset($mileage['approved_rate_per_km']) ? round((float) $mileage['approved_rate_per_km'], 4) : null,
                'approved_total' => isset($mileage['total']) ? round((float) $mileage['total'], 2) : null,
                'updated_at' => $now,
            );
            if (is_array($existingM) && !empty($existingM['id'])) {
                $db->table('finance_expense_mileage')->where('id', (int) $existingM['id'])->update($mRow);
            } else {
                $mRow['created_at'] = $now;
                $db->table('finance_expense_mileage')->insert($mRow);
            }
        }

        return array(
            'success' => true,
            'message' => 'Expense saved.',
            'id' => $id,
            'claim' => $this->getClaim($companyId, $id),
        );
    }

    protected function saveRecurring($companyId, $userId, array $payload)
    {
        $db = $this->financeDb();
        $now = $this->nowDateTime();
        $id = (int) ($payload['id'] ?? 0);
        $row = array(
            'company_id' => (int) $companyId,
            'branch_id' => !empty($payload['branch_id']) ? (int) $payload['branch_id'] : null,
            'expense_name' => $this->clean((string) ($payload['expense_name'] ?? ''), 200),
            'category' => $this->clean((string) ($payload['category'] ?? 'Miscellaneous'), 80) ?: 'Miscellaneous',
            'vendor_payee' => $this->clean((string) ($payload['vendor_payee'] ?? ''), 160),
            'expected_amount' => round((float) ($payload['expected_amount'] ?? 0), 2),
            'frequency' => $this->clean((string) ($payload['frequency'] ?? 'monthly'), 40) ?: 'monthly',
            'start_date' => $this->safeDate($payload['start_date'] ?? null),
            'end_date' => $this->safeDate($payload['end_date'] ?? null),
            'next_due_date' => $this->safeDate($payload['next_due_date'] ?? $payload['start_date'] ?? null) ?: date('Y-m-d'),
            'ledger_code' => $this->clean((string) ($payload['ledger_code'] ?? ''), 64),
            'cost_center' => $this->clean((string) ($payload['cost_center'] ?? ''), 120),
            'auto_create_draft' => !isset($payload['auto_create_draft']) || !empty($payload['auto_create_draft']) ? 1 : 0,
            'approval_required' => !isset($payload['approval_required']) || !empty($payload['approval_required']) ? 1 : 0,
            'status' => $this->clean((string) ($payload['status'] ?? 'active'), 40) ?: 'active',
            'notes' => $this->clean((string) ($payload['notes'] ?? ''), 500),
            'updated_at' => $now,
            'updated_by' => $userId > 0 ? $userId : null,
        );
        if ($row['expense_name'] === '') {
            return array('success' => false, 'message' => 'Expense name is required.');
        }

        if ($id > 0) {
            $db->table('finance_recurring_expenses')->where('company_id', (int) $companyId)->where('id', $id)->update($row);
        } else {
            $row['recurring_no'] = $this->nextNumber($companyId, 'finance_recurring_expenses', 'recurring_no', 'REC');
            $row['created_at'] = $now;
            $row['created_by'] = $userId > 0 ? $userId : null;
            $db->table('finance_recurring_expenses')->insert($row);
            $id = (int) $db->insertID();
        }

        return array('success' => true, 'message' => 'Recurring expense saved.', 'id' => $id);
    }

    /**
     * @param array $mileage
     * @return array{mileage_amount:float,total:float,fuel_amount:float}
     */
    public function calculateMileage(array $mileage)
    {
        $distance = (float) ($mileage['approved_distance_km'] ?? $mileage['distance_km'] ?? 0);
        $rate = (float) ($mileage['approved_rate_per_km'] ?? $mileage['rate_per_km'] ?? 0);
        $mileageAmount = round($distance * $rate, 2);
        $fuelIncluded = !isset($mileage['fuel_included_in_rate']) || !empty($mileage['fuel_included_in_rate']);
        $fuel = round((float) ($mileage['fuel_amount'] ?? 0), 2);
        if ($fuelIncluded) {
            $fuel = 0.0;
        }
        $toll = round((float) ($mileage['toll_amount'] ?? 0), 2);
        $parking = round((float) ($mileage['parking_amount'] ?? 0), 2);
        $other = round((float) ($mileage['other_amount'] ?? 0), 2);
        $total = round($mileageAmount + $fuel + $toll + $parking + $other, 2);

        return array(
            'mileage_amount' => $mileageAmount,
            'fuel_amount' => $fuel,
            'total' => $total,
            'fuel_included_in_rate' => $fuelIncluded ? 1 : 0,
        );
    }

    protected function getTabRows($companyId, $tab, array $filters, $page, $perPage, array $dateRange = array())
    {
        $db = $this->financeDb();
        $search = trim((string) ($filters['search'] ?? ''));
        $status = strtolower(trim((string) ($filters['status'] ?? 'all')));
        $category = trim((string) ($filters['category'] ?? 'all'));
        $from = (string) ($dateRange['from_date'] ?? '');
        $to = (string) ($dateRange['to_date'] ?? '');

        if ($tab === 'overview') {
            return array('rows' => $this->overviewRows($companyId), 'total' => 11);
        }

        if ($tab === 'recurring') {
            $b = $db->table('finance_recurring_expenses')->where('company_id', (int) $companyId)->where('deleted_at', null);
            if ($status !== '' && $status !== 'all') {
                $b->where('status', $status);
            }
            if ($search !== '') {
                $b->groupStart()
                    ->like('expense_name', $search)
                    ->orLike('vendor_payee', $search)
                    ->orLike('recurring_no', $search)
                    ->groupEnd();
            }
            $total = (int) (clone $b)->countAllResults(false);
            $rows = $b->orderBy('next_due_date', 'ASC')->orderBy('id', 'DESC')
                ->limit($perPage, ($page - 1) * $perPage)
                ->get()->getResultArray();
            return array('rows' => $rows, 'total' => $total);
        }

        $b = $db->table('finance_expense_claims')->where('company_id', (int) $companyId)->where('deleted_at', null);

        if ($tab === 'claims') {
            $b->where('claim_type', 'claim');
        } elseif ($tab === 'direct') {
            $b->where('claim_type', 'direct');
        } elseif ($tab === 'mileage') {
            $b->where('claim_type', 'mileage');
        } elseif ($tab === 'reimbursements') {
            $b->whereIn('status', array('approved', 'posted', 'partially_reimbursed', 'reimbursed'))
                ->whereIn('payment_status', array('awaiting_reimbursement', 'in_banking_queue', 'partially_paid', 'paid', 'reimbursed'));
        }

        if ($from !== '') {
            $b->where('claim_date >=', $from);
        }
        if ($to !== '') {
            $b->where('claim_date <=', $to);
        }

        if ($status !== '' && $status !== 'all') {
            $b->where('status', $status);
        }
        if ($search !== '') {
            $b->groupStart()
                ->like('claim_no', $search)
                ->orLike('employee_name', $search)
                ->orLike('employee_tag_id', $search)
                ->orLike('business_purpose', $search)
                ->orLike('request_no', $search)
                ->orLike('voucher_no', $search)
                ->groupEnd();
        }

        $total = (int) (clone $b)->countAllResults(false);
        $rows = $b->orderBy('claim_date', 'DESC')->orderBy('id', 'DESC')
            ->limit($perPage, ($page - 1) * $perPage)
            ->get()->getResultArray();

        if ($category !== '' && $category !== 'all' && !empty($rows)) {
            $ids = array();
            foreach ($rows as $r) {
                $ids[] = (int) $r['id'];
            }
            $itemCats = $db->table('finance_expense_claim_items')
                ->select('claim_id, category')
                ->whereIn('claim_id', $ids)
                ->where('deleted_at', null)
                ->get()->getResultArray();
            $allow = array();
            foreach ($itemCats as $ic) {
                if (strcasecmp((string) $ic['category'], $category) === 0) {
                    $allow[(int) $ic['claim_id']] = true;
                }
            }
            $filtered = array();
            foreach ($rows as $r) {
                if (isset($allow[(int) $r['id']])) {
                    $filtered[] = $r;
                }
            }
            $rows = $filtered;
            $total = count($filtered);
        }

        return array('rows' => $rows, 'total' => $total);
    }

    protected function overviewRows($companyId)
    {
        $k = $this->getOverviewKpis($companyId, array('from_date' => '', 'to_date' => ''));
        $out = array();
        foreach ($k as $row) {
            $out[] = array(
                'metric' => $row['label'],
                'value' => !empty($row['money']) ? $row['value'] : $row['value'],
                'note' => $row['note'] ?? '',
                'key' => $row['key'],
            );
        }
        return $out;
    }

    protected function getOverviewKpis($companyId, array $dateRange = array())
    {
        $db = $this->financeDb();
        $from = (string) ($dateRange['from_date'] ?? '');
        $to = (string) ($dateRange['to_date'] ?? '');

        $countStatus = function ($statuses) use ($db, $companyId, $from, $to) {
            if (!$db->tableExists('finance_expense_claims')) {
                return 0;
            }
            $b = $db->table('finance_expense_claims')
                ->where('company_id', (int) $companyId)
                ->where('deleted_at', null)
                ->whereIn('status', (array) $statuses);
            if ($from !== '') {
                $b->where('claim_date >=', $from);
            }
            if ($to !== '') {
                $b->where('claim_date <=', $to);
            }
            return (int) $b->countAllResults();
        };

        $sumClaims = function ($statuses = null) use ($db, $companyId, $from, $to) {
            if (!$db->tableExists('finance_expense_claims')) {
                return 0.0;
            }
            $b = $db->table('finance_expense_claims')
                ->selectSum('total_claimed', 'amt')
                ->where('company_id', (int) $companyId)
                ->where('deleted_at', null);
            if (is_array($statuses) && !empty($statuses)) {
                $b->whereIn('status', $statuses);
            }
            if ($from !== '') {
                $b->where('claim_date >=', $from);
            }
            if ($to !== '') {
                $b->where('claim_date <=', $to);
            }
            $row = $b->get()->getRowArray();
            return (float) ($row['amt'] ?? 0);
        };

        $paidMtd = 0.0;
        if ($db->tableExists('finance_expense_claims')) {
            $row = $db->table('finance_expense_claims')
                ->selectSum('total_approved', 'amt')
                ->where('company_id', (int) $companyId)
                ->where('deleted_at', null)
                ->whereIn('status', array('reimbursed', 'partially_reimbursed'))
                ->where('updated_at >=', date('Y-m-01 00:00:00'))
                ->get()->getRowArray();
            $paidMtd = (float) ($row['amt'] ?? 0);
        }

        $recurringDue = 0;
        if ($db->tableExists('finance_recurring_expenses')) {
            $recurringDue = (int) $db->table('finance_recurring_expenses')
                ->where('company_id', (int) $companyId)
                ->where('deleted_at', null)
                ->where('status', 'active')
                ->where('next_due_date <=', date('Y-m-d'))
                ->countAllResults();
        }

        $mileageMtd = 0;
        if ($db->tableExists('finance_expense_claims')) {
            $mileageMtd = (int) $db->table('finance_expense_claims')
                ->where('company_id', (int) $companyId)
                ->where('deleted_at', null)
                ->where('claim_type', 'mileage')
                ->where('claim_date >=', date('Y-m-01'))
                ->countAllResults();
        }

        $glExpenses = $this->glPeriodExpenseTotal($companyId, $from, $to);

        return array(
            array('key' => 'gl_expenses', 'label' => 'GL Period Expenses', 'value' => $glExpenses, 'note' => 'Matches Dashboard Total Expenses', 'icon' => 'trending-down', 'color' => 'orange', 'money' => true),
            array('key' => 'claimed', 'label' => 'Claims Amount', 'value' => $sumClaims(), 'note' => 'Claim pipeline total', 'icon' => 'receipt', 'color' => 'teal', 'money' => true),
            array('key' => 'draft', 'label' => 'Draft Claims', 'value' => $countStatus(array('draft')), 'note' => 'Editable drafts', 'icon' => 'file-pen', 'color' => 'slate'),
            array('key' => 'manager', 'label' => 'Pending Manager', 'value' => $countStatus(array('submitted', 'manager_review')), 'note' => 'Awaiting manager', 'icon' => 'user-check', 'color' => 'amber'),
            array('key' => 'finance', 'label' => 'Pending Finance', 'value' => $countStatus(array('finance_review')), 'note' => 'Finance review', 'icon' => 'shield-check', 'color' => 'blue'),
            array('key' => 'await_post', 'label' => 'Awaiting Posting', 'value' => $countStatus(array('approved')), 'note' => 'Ready for request/voucher', 'icon' => 'file-text', 'color' => 'teal'),
            array('key' => 'await_pay', 'label' => 'Awaiting Reimbursement', 'value' => $countStatus(array('posted', 'approved')), 'note' => 'Payment queue', 'icon' => 'wallet', 'color' => 'purple'),
            array('key' => 'paid_mtd', 'label' => 'Paid This Month', 'value' => $paidMtd, 'note' => 'Reimbursed amount', 'icon' => 'banknote', 'color' => 'green', 'money' => true),
            array('key' => 'rejected', 'label' => 'Rejected / Returned', 'value' => $countStatus(array('rejected', 'returned')), 'note' => 'Needs attention', 'icon' => 'rotate-ccw', 'color' => 'rose'),
            array('key' => 'recurring_due', 'label' => 'Recurring Due', 'value' => $recurringDue, 'note' => 'Due on/before today', 'icon' => 'calendar-clock', 'color' => 'orange'),
            array('key' => 'mileage_mtd', 'label' => 'Travel & Mileage MTD', 'value' => $mileageMtd, 'note' => 'Mileage claims this month', 'icon' => 'car', 'color' => 'cyan'),
        );
    }

    protected function getCharts($companyId, array $dateRange = array())
    {
        $db = $this->financeDb();
        $from = (string) ($dateRange['from_date'] ?? '');
        $to = (string) ($dateRange['to_date'] ?? '');
        $byStatus = array();
        $byCategory = array();
        if ($db->tableExists('finance_expense_claims')) {
            $b = $db->table('finance_expense_claims')
                ->select('status, COUNT(*) AS cnt')
                ->where('company_id', (int) $companyId)
                ->where('deleted_at', null);
            if ($from !== '') {
                $b->where('claim_date >=', $from);
            }
            if ($to !== '') {
                $b->where('claim_date <=', $to);
            }
            $rows = $b->groupBy('status')->get()->getResultArray();
            foreach ($rows as $r) {
                $byStatus[] = array('label' => (string) $r['status'], 'value' => (float) $r['cnt']);
            }
        }
        if ($db->tableExists('finance_expense_claim_items')) {
            $b = $db->table('finance_expense_claim_items i')
                ->select('i.category, SUM(i.amount + i.tax_amount) AS amt')
                ->join('finance_expense_claims c', 'c.id = i.claim_id', 'inner')
                ->where('c.company_id', (int) $companyId)
                ->where('c.deleted_at', null)
                ->where('i.deleted_at', null);
            if ($from !== '') {
                $b->where('c.claim_date >=', $from);
            }
            if ($to !== '') {
                $b->where('c.claim_date <=', $to);
            }
            $rows = $b->groupBy('i.category')->orderBy('amt', 'DESC')->limit(8)->get()->getResultArray();
            foreach ($rows as $r) {
                $byCategory[] = array('label' => (string) $r['category'], 'value' => (float) $r['amt']);
            }
        }
        return array(
            'status_mix' => $byStatus,
            'category_value' => $byCategory,
        );
    }

    protected function publicTabs()
    {
        return array(
            array('key' => 'overview', 'title' => 'Overview', 'subtitle' => 'Expense pipeline snapshot'),
            array('key' => 'claims', 'title' => 'Expense Claims', 'subtitle' => 'Employee claims and receipts'),
            array('key' => 'direct', 'title' => 'Direct Expenses', 'subtitle' => 'Company-paid incidental costs'),
            array('key' => 'mileage', 'title' => 'Travel & Mileage', 'subtitle' => 'Distance, rate and travel costs'),
            array('key' => 'recurring', 'title' => 'Recurring Expenses', 'subtitle' => 'Schedules that generate drafts'),
            array('key' => 'reimbursements', 'title' => 'Reimbursements', 'subtitle' => 'Approved claims awaiting payment'),
        );
    }

    protected function statusListForTab($tab)
    {
        if ($tab === 'recurring') {
            return array('active', 'paused', 'ended');
        }
        return array(
            'draft', 'submitted', 'manager_review', 'finance_review', 'returned',
            'rejected', 'approved', 'posted', 'partially_reimbursed', 'reimbursed', 'cancelled',
        );
    }

    protected function normalizeTab($tab)
    {
        $tab = strtolower(trim((string) $tab));
        $allowed = array('overview', 'claims', 'direct', 'mileage', 'recurring', 'reimbursements');
        return in_array($tab, $allowed, true) ? $tab : 'overview';
    }

    protected function claimTypeForTab($tab, $explicit)
    {
        $explicit = strtolower(trim((string) $explicit));
        if (in_array($explicit, array('claim', 'direct', 'mileage'), true)) {
            return $explicit;
        }
        if ($tab === 'direct') {
            return 'direct';
        }
        if ($tab === 'mileage') {
            return 'mileage';
        }
        return 'claim';
    }

    protected function nextClaimNo($companyId, $claimType)
    {
        $prefix = array('claim' => 'EXP', 'direct' => 'DEX', 'mileage' => 'MIL');
        return $this->nextNumber($companyId, 'finance_expense_claims', 'claim_no', $prefix[$claimType] ?? 'EXP');
    }

    protected function nextNumber($companyId, $table, $column, $prefix)
    {
        $db = $this->financeDb();
        $row = $db->table($table)
            ->select($column)
            ->where('company_id', (int) $companyId)
            ->like($column, $prefix . '-', 'after')
            ->orderBy('id', 'DESC')
            ->get()->getRowArray();
        $n = 1;
        if (is_array($row) && !empty($row[$column])) {
            if (preg_match('/(\d+)$/', (string) $row[$column], $m)) {
                $n = ((int) $m[1]) + 1;
            }
        }
        return $prefix . '-' . str_pad((string) $n, 5, '0', STR_PAD_LEFT);
    }

    protected function advanceNextDueDate($current, $frequency)
    {
        $ts = strtotime($current ?: 'today');
        $frequency = strtolower(trim((string) $frequency));
        if ($frequency === 'weekly') {
            return date('Y-m-d', strtotime('+1 week', $ts));
        }
        if ($frequency === 'quarterly') {
            return date('Y-m-d', strtotime('+3 months', $ts));
        }
        if ($frequency === 'yearly' || $frequency === 'annual') {
            return date('Y-m-d', strtotime('+1 year', $ts));
        }
        return date('Y-m-d', strtotime('+1 month', $ts));
    }

    protected function safeDate($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $ts = strtotime($value);
        return $ts ? date('Y-m-d', $ts) : null;
    }

    protected function clean($value, $max)
    {
        $value = trim((string) $value);
        if ($max > 0 && strlen($value) > $max) {
            $value = substr($value, 0, $max);
        }
        return $value;
    }

    protected function normalizePeriod($period)
    {
        $period = strtolower(trim((string) $period));
        $allowed = array('all', 'today', 'week', 'month', 'year', 'custom');
        return in_array($period, $allowed, true) ? $period : 'all';
    }

    /**
     * @return array{from_date:string,to_date:string}
     */
    protected function periodToDateRange($period, $fromDate = '', $toDate = '')
    {
        $period = $this->normalizePeriod($period);
        $today = date('Y-m-d');
        if ($period === 'custom') {
            return array(
                'from_date' => $this->safeDate($fromDate) ?: '',
                'to_date' => $this->safeDate($toDate) ?: '',
            );
        }
        if ($period === 'today') {
            return array('from_date' => $today, 'to_date' => $today);
        }
        if ($period === 'week') {
            return array('from_date' => date('Y-m-d', strtotime('monday this week')), 'to_date' => $today);
        }
        if ($period === 'month') {
            return array('from_date' => date('Y-m-01'), 'to_date' => $today);
        }
        if ($period === 'year') {
            return array('from_date' => date('Y-01-01'), 'to_date' => $today);
        }
        return array('from_date' => '', 'to_date' => '');
    }

    protected function glPeriodExpenseTotal($companyId, $from, $to)
    {
        try {
            $aggregationClass = 'App\\Services\\finance\\FinanceDashboardAggregationService';
            if (!class_exists($aggregationClass, false)) {
                $aggregationFiles = array(
                    APPPATH . 'Services/finance/FinanceDashboardAggregationService.php',
                    APPPATH . 'Services/Finance/FinanceDashboardAggregationService.php',
                );
                foreach ($aggregationFiles as $aggregationFile) {
                    if (is_file($aggregationFile)) {
                        require_once $aggregationFile;
                        break;
                    }
                }
            }
            if (!class_exists($aggregationClass, false)) {
                return 0.0;
            }
            $svc = new $aggregationClass();
            $filters = array(
                'company_id' => (int) $companyId,
                'branch_id' => 0,
                'period' => 'custom',
                'from_date' => $from !== '' ? $from : date('Y-m-01'),
                'to_date' => $to !== '' ? $to : date('Y-m-d'),
            );
            if ($from === '' && $to === '') {
                $filters['period'] = 'month';
                unset($filters['from_date'], $filters['to_date']);
            }
            $payload = $svc->build($filters);
            foreach ((array) ($payload['kpis'] ?? array()) as $kpi) {
                if (($kpi['metric_key'] ?? '') === 'total_expenses') {
                    return (float) ($kpi['value'] ?? 0);
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'Expenses GL total failed: ' . $e->getMessage());
        }
        return 0.0;
    }

    protected function getKpiDetail($companyId, $detailKey, array $filters, array $dateRange)
    {
        $detailKey = trim((string) $detailKey);
        if ($detailKey === '') {
            return array('visible' => false, 'title' => '', 'columns' => array(), 'rows' => array());
        }

        $db = $this->financeDb();
        $from = (string) ($dateRange['from_date'] ?? '');
        $to = (string) ($dateRange['to_date'] ?? '');
        $title = 'KPI Detail';
        $columns = array('claim_no' => 'Claim', 'employee_name' => 'Employee', 'claim_date' => 'Date', 'total_claimed' => 'Amount', 'status' => 'Status', 'request_no' => 'Request', 'voucher_no' => 'Voucher');
        $rows = array();

        $statusMap = array(
            'draft' => array('draft'),
            'manager' => array('submitted', 'manager_review'),
            'finance' => array('finance_review'),
            'await_post' => array('approved'),
            'await_pay' => array('approved', 'posted'),
            'rejected' => array('rejected', 'returned'),
            'claimed' => null,
            'gl_expenses' => null,
            'paid_mtd' => array('reimbursed', 'partially_reimbursed'),
            'mileage_mtd' => null,
            'recurring_due' => null,
        );

        if ($detailKey === 'gl_expenses') {
            $title = 'GL Period Expenses (Dashboard Total Expenses)';
            $columns = array('record_date' => 'Date', 'reference_no' => 'Reference', 'title' => 'Title', 'party_name' => 'Party', 'amount' => 'Amount', 'status' => 'Status');
            try {
                $dash = new FinanceDashboardModel();
                $detail = $dash->getDetailRows('total_expenses', array(
                    'company_id' => (int) $companyId,
                    'branch_id' => (int) ($filters['branch_id'] ?? 0),
                    'from_date' => $from !== '' ? $from : date('Y-m-01'),
                    'to_date' => $to !== '' ? $to : date('Y-m-d'),
                ));
                foreach ((array) ($detail['rows'] ?? array()) as $r) {
                    if (($r['source_module'] ?? '') === 'expenses') {
                        continue; // keep GL-focused view for this KPI; claims shown under Claims Amount
                    }
                    $rows[] = array(
                        'record_date' => $r['record_date'] ?? '',
                        'reference_no' => $r['reference_no'] ?? '',
                        'title' => $r['title'] ?? '',
                        'party_name' => $r['party_name'] ?? '',
                        'amount' => $r['amount'] ?? 0,
                        'status' => $r['status'] ?? '',
                    );
                }
            } catch (\Throwable $e) {
                $rows = array();
            }
            return array('visible' => true, 'title' => $title, 'columns' => $columns, 'rows' => $rows, 'key' => $detailKey);
        }

        if ($detailKey === 'recurring_due' && $db->tableExists('finance_recurring_expenses')) {
            $title = 'Recurring Expenses Due';
            $columns = array('recurring_no' => 'No', 'expense_name' => 'Name', 'vendor_payee' => 'Payee', 'expected_amount' => 'Amount', 'next_due_date' => 'Due', 'status' => 'Status');
            $rows = $db->table('finance_recurring_expenses')
                ->where('company_id', (int) $companyId)
                ->where('deleted_at', null)
                ->where('status', 'active')
                ->where('next_due_date <=', date('Y-m-d'))
                ->orderBy('next_due_date', 'ASC')
                ->limit(50)
                ->get()->getResultArray();
            return array('visible' => true, 'title' => $title, 'columns' => $columns, 'rows' => $rows, 'key' => $detailKey);
        }

        if (!$db->tableExists('finance_expense_claims')) {
            return array('visible' => true, 'title' => $title, 'columns' => $columns, 'rows' => array(), 'key' => $detailKey);
        }

        $b = $db->table('finance_expense_claims')
            ->where('company_id', (int) $companyId)
            ->where('deleted_at', null);
        if ($detailKey === 'mileage_mtd') {
            $title = 'Travel & Mileage This Month';
            $b->where('claim_type', 'mileage')->where('claim_date >=', date('Y-m-01'));
        } elseif ($detailKey === 'paid_mtd') {
            $title = 'Paid / Reimbursed This Month';
            $b->whereIn('status', array('reimbursed', 'partially_reimbursed'))->where('updated_at >=', date('Y-m-01 00:00:00'));
        } elseif (array_key_exists($detailKey, $statusMap) && $statusMap[$detailKey] !== null) {
            $titleMap = array(
                'draft' => 'Draft Claims',
                'manager' => 'Pending Manager Approval',
                'finance' => 'Pending Finance Review',
                'await_post' => 'Approved Awaiting Posting',
                'await_pay' => 'Awaiting Reimbursement',
                'rejected' => 'Rejected / Returned',
            );
            $title = $titleMap[$detailKey] ?? 'Claims';
            $b->whereIn('status', $statusMap[$detailKey]);
        } elseif ($detailKey === 'claimed') {
            $title = 'All Claims Amount';
        } else {
            return array('visible' => false, 'title' => '', 'columns' => array(), 'rows' => array());
        }

        if ($from !== '' && !in_array($detailKey, array('paid_mtd', 'mileage_mtd'), true)) {
            $b->where('claim_date >=', $from);
        }
        if ($to !== '' && !in_array($detailKey, array('paid_mtd', 'mileage_mtd'), true)) {
            $b->where('claim_date <=', $to);
        }

        $rows = $b->orderBy('claim_date', 'DESC')->orderBy('id', 'DESC')->limit(50)->get()->getResultArray();
        return array('visible' => true, 'title' => $title, 'columns' => $columns, 'rows' => $rows, 'key' => $detailKey);
    }

    protected function integrationSnapshot($companyId, array $dateRange)
    {
        $db = $this->financeDb();
        $linkedRequests = 0;
        $linkedVouchers = 0;
        $linkedBank = 0;
        if ($db->tableExists('finance_expense_claims')) {
            $linkedRequests = (int) $db->table('finance_expense_claims')
                ->where('company_id', (int) $companyId)->where('deleted_at', null)->where('request_id >', 0)->countAllResults();
            $linkedVouchers = (int) $db->table('finance_expense_claims')
                ->where('company_id', (int) $companyId)->where('deleted_at', null)->where('voucher_id >', 0)->countAllResults();
            $linkedBank = (int) $db->table('finance_expense_claims')
                ->where('company_id', (int) $companyId)->where('deleted_at', null)->where('bank_payment_request_id >', 0)->countAllResults();
        }
        return array(
            'gl_period_expenses' => $this->glPeriodExpenseTotal($companyId, (string) ($dateRange['from_date'] ?? ''), (string) ($dateRange['to_date'] ?? '')),
            'claims_with_request' => $linkedRequests,
            'claims_with_voucher' => $linkedVouchers,
            'claims_with_bank' => $linkedBank,
            'note' => 'GL Expenses = Dashboard Total Expenses. Claims use Requests → Draft Voucher → Banking.',
        );
    }

    /**
     * Demo seeding is disabled. A new company must start with zero expense claims.
     */
    protected function seedDemoIfEmpty($companyId)
    {
        return;
    }
}
