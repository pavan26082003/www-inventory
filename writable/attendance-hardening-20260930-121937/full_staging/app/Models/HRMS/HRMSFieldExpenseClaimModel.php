<?php

namespace App\Models\HRMS;

use Throwable;

/**
 * Simplified Field Operations expense claims.
 *
 * Flow: Draft -> Submitted -> Done
 * Exceptions: Returned / Rejected.
 * Finance/payment integration is intentionally out of scope.
 */
class HRMSFieldExpenseClaimModel extends HRMSBaseModel
{
    private const CLAIMS = 'hrms_field_expense_claims';
    private const EXPENSES = 'hrms_field_expense_claim_expenses';
    private const PROOFS = 'hrms_field_expense_claim_proofs';

    /** @var bool */
    private $schemaReady = false;

    /**
     * Additive runtime bootstrap for the simple claims workspace.
     *
     * The previous replacement SQL was easy to miss during a file-only deploy,
     * which caused both employee and manager pages to fail with a generic 500.
     * CREATE TABLE IF NOT EXISTS mirrors existing Field Operations patterns and
     * never drops or rewrites legacy/demo tables.
     */
    public function ensureSchema(): bool
    {
        if ($this->schemaReady) {
            return true;
        }

        try {
            $okClaims = $this->executeStatement(
                "CREATE TABLE IF NOT EXISTS `" . self::CLAIMS . "` (
                  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `brand_id` BIGINT UNSIGNED NOT NULL,
                  `claim_no` VARCHAR(40) NULL,
                  `employee_user_id` BIGINT UNSIGNED NOT NULL,
                  `manager_user_id` BIGINT UNSIGNED NULL,
                  `purpose` VARCHAR(255) NOT NULL,
                  `employee_note` TEXT NULL,
                  `status` VARCHAR(24) NOT NULL DEFAULT 'draft',
                  `total_amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                  `submitted_at` DATETIME NULL,
                  `reviewed_at` DATETIME NULL,
                  `reviewed_by_user_id` BIGINT UNSIGNED NULL,
                  `manager_note` TEXT NULL,
                  `created_at` DATETIME NOT NULL,
                  `updated_at` DATETIME NOT NULL,
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `uq_hrms_field_expense_claim_no` (`brand_id`, `claim_no`),
                  KEY `idx_hrms_field_expense_employee_status` (`brand_id`, `employee_user_id`, `status`),
                  KEY `idx_hrms_field_expense_manager_status` (`brand_id`, `manager_user_id`, `status`),
                  KEY `idx_hrms_field_expense_updated` (`brand_id`, `updated_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
            $okExpenses = $this->executeStatement(
                "CREATE TABLE IF NOT EXISTS `" . self::EXPENSES . "` (
                  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `brand_id` BIGINT UNSIGNED NOT NULL,
                  `claim_id` BIGINT UNSIGNED NOT NULL,
                  `assignment_id` BIGINT UNSIGNED NULL,
                  `expense_date` DATE NOT NULL,
                  `category` VARCHAR(40) NOT NULL DEFAULT 'other',
                  `amount` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                  `description` VARCHAR(500) NULL,
                  `created_at` DATETIME NOT NULL,
                  `updated_at` DATETIME NOT NULL,
                  PRIMARY KEY (`id`),
                  KEY `idx_hrms_field_expense_claim` (`brand_id`, `claim_id`),
                  KEY `idx_hrms_field_expense_assignment` (`brand_id`, `assignment_id`),
                  KEY `idx_hrms_field_expense_date` (`brand_id`, `expense_date`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
            $okProofs = $this->executeStatement(
                "CREATE TABLE IF NOT EXISTS `" . self::PROOFS . "` (
                  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `brand_id` BIGINT UNSIGNED NOT NULL,
                  `claim_id` BIGINT UNSIGNED NOT NULL,
                  `expense_id` BIGINT UNSIGNED NOT NULL,
                  `file_original_name` VARCHAR(255) NOT NULL,
                  `file_stored_name` VARCHAR(255) NOT NULL,
                  `file_mime` VARCHAR(100) NOT NULL,
                  `file_size` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                  `file_path` VARCHAR(500) NOT NULL,
                  `file_hash` VARCHAR(64) NULL,
                  `uploaded_by_user_id` BIGINT UNSIGNED NOT NULL,
                  `created_at` DATETIME NOT NULL,
                  PRIMARY KEY (`id`),
                  KEY `idx_hrms_field_expense_proof_claim` (`brand_id`, `claim_id`),
                  KEY `idx_hrms_field_expense_proof_expense` (`brand_id`, `expense_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
            $this->schemaReady = $okClaims && $okExpenses && $okProofs;
        } catch (Throwable $e) {
            log_message('error', 'HRMS simple expense claim schema bootstrap failed: ' . $e->getMessage());
            $this->schemaReady = false;
        }

        return $this->schemaReady;
    }

    private function requireSchemaResult(): array
    {
        if ($this->ensureSchema()) {
            return array();
        }

        return array(
            'success' => false,
            'message' => 'Expense Claims storage is not ready. Apply the safe Expense Claims schema patch or allow the HRMS database user to create the three expense-claim tables.',
            'code' => 'expense_claim_schema_unavailable',
        );
    }

    public function workspace(int $brandId, int $actorUserId, bool $canManage, bool $hasManagedWork, array $filters = array()): array
    {
        $schemaError = $this->requireSchemaResult();
        if (!empty($schemaError)) { return $schemaError; }
        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        $employeeUserId = (int) ($filters['employee_user_id'] ?? 0);
        $q = trim((string) ($filters['q'] ?? ''));
        $mine = !empty($filters['mine']);

        $where = array('c.brand_id = ?');
        $params = array($brandId);

        if ($mine || (!$canManage && !$hasManagedWork)) {
            $where[] = 'c.employee_user_id = ?';
            $params[] = $actorUserId;
        } elseif (!$canManage && $hasManagedWork) {
            $where[] = 'c.manager_user_id = ?';
            $params[] = $actorUserId;
        }

        if ($status !== '' && in_array($status, array('draft', 'submitted', 'returned', 'done', 'rejected'), true)) {
            $where[] = 'c.status = ?';
            $params[] = $status;
        }
        if ($employeeUserId > 0 && !$mine && ($canManage || $hasManagedWork)) {
            $where[] = 'c.employee_user_id = ?';
            $params[] = $employeeUserId;
        }
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = '(c.claim_no LIKE ? OR c.purpose LIKE ? OR u.display_name LIKE ? OR u.employee_code LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }

        $rows = $this->fetchAll(
            'SELECT c.*, u.display_name AS employee_name, u.employee_code, mgr.display_name AS manager_name, '
            . ' (SELECT COUNT(*) FROM ' . self::EXPENSES . ' e WHERE e.brand_id = c.brand_id AND e.claim_id = c.id) AS expense_count, '
            . ' (SELECT COUNT(*) FROM ' . self::PROOFS . ' p WHERE p.brand_id = c.brand_id AND p.claim_id = c.id) AS proof_count '
            . ' FROM ' . self::CLAIMS . ' c '
            . ' INNER JOIN hrms_users u ON u.id = c.employee_user_id AND u.brand_id = c.brand_id '
            . ' LEFT JOIN hrms_users mgr ON mgr.id = c.manager_user_id AND mgr.brand_id = c.brand_id '
            . ' WHERE ' . implode(' AND ', $where) . ' '
            . ' ORDER BY CASE c.status WHEN \'submitted\' THEN 1 WHEN \'returned\' THEN 2 WHEN \'draft\' THEN 3 WHEN \'done\' THEN 4 ELSE 5 END, c.updated_at DESC '
            . ' LIMIT 250',
            $params
        );

        $summaryWhere = array('brand_id = ?');
        $summaryParams = array($brandId);
        if ($mine || (!$canManage && !$hasManagedWork)) {
            $summaryWhere[] = 'employee_user_id = ?';
            $summaryParams[] = $actorUserId;
        } elseif (!$canManage && $hasManagedWork) {
            $summaryWhere[] = 'manager_user_id = ?';
            $summaryParams[] = $actorUserId;
        }
        $summary = $this->fetchOne(
            'SELECT COUNT(*) AS total_claims, '
            . " SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) AS draft_count, "
            . " SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) AS submitted_count, "
            . " SUM(CASE WHEN status = 'returned' THEN 1 ELSE 0 END) AS returned_count, "
            . " SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) AS done_count, "
            . " SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected_count, "
            . " COALESCE(SUM(CASE WHEN status = 'done' THEN total_amount ELSE 0 END), 0) AS done_amount "
            . ' FROM ' . self::CLAIMS . ' WHERE ' . implode(' AND ', $summaryWhere),
            $summaryParams
        );

        $employees = array();
        if ($canManage || $hasManagedWork) {
            $employeeWhere = $canManage ? 'c.brand_id = ?' : 'c.brand_id = ? AND c.manager_user_id = ?';
            $employeeParams = $canManage ? array($brandId) : array($brandId, $actorUserId);
            $employees = $this->fetchAll(
                'SELECT DISTINCT u.id, u.display_name, u.employee_code '
                . ' FROM ' . self::CLAIMS . ' c '
                . ' INNER JOIN hrms_users u ON u.id = c.employee_user_id AND u.brand_id = c.brand_id '
                . ' WHERE ' . $employeeWhere . ' ORDER BY u.display_name ASC',
                $employeeParams
            );
        }

        return array('success' => true, 'claims' => $rows, 'summary' => $summary, 'employees' => $employees);
    }

    public function employeeAssignments(int $brandId, int $employeeUserId): array
    {
        $schemaError = $this->requireSchemaResult();
        if (!empty($schemaError)) { return array(); }
        return $this->fetchAll(
            "SELECT id, assignment_no, title, site_name, client_name, assignment_date, status "
            . " FROM hrms_field_assignments "
            . " WHERE brand_id = ? AND employee_user_id = ? AND status NOT IN ('cancelled','rejected') "
            . " ORDER BY assignment_date DESC, id DESC LIMIT 100",
            array($brandId, $employeeUserId)
        );
    }

    public function createClaim(int $brandId, int $employeeUserId, array $data): array
    {
        $schemaError = $this->requireSchemaResult();
        if (!empty($schemaError)) { return $schemaError; }
        if ($brandId <= 0 || $employeeUserId <= 0) {
            return array('success' => false, 'message' => 'Employee claim context is unavailable.');
        }
        $purpose = substr(trim((string) ($data['purpose'] ?? '')), 0, 255);
        if ($purpose === '') {
            $purpose = 'Expense claim';
        }
        $managerUserId = $this->resolveManagerUserId($brandId, $employeeUserId);
        $now = $this->now();
        $id = $this->insertRow(self::CLAIMS, array(
            'brand_id' => $brandId,
            'claim_no' => null,
            'employee_user_id' => $employeeUserId,
            'manager_user_id' => $managerUserId > 0 ? $managerUserId : null,
            'purpose' => $purpose,
            'employee_note' => $this->nullIfEmpty(substr(trim((string) ($data['employee_note'] ?? '')), 0, 2000)),
            'status' => 'draft',
            'total_amount' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        if ($id <= 0) {
            return array('success' => false, 'message' => 'Unable to create expense claim.');
        }
        $claimNo = 'FEC-' . date('Ymd') . '-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
        $this->updateRows(self::CLAIMS, array('claim_no' => $claimNo), array('id' => $id, 'brand_id' => $brandId));
        return $this->detail($brandId, $id, $employeeUserId, false, false);
    }

    public function updateDraftClaim(int $brandId, int $claimId, int $employeeUserId, array $data): array
    {
        $schemaError = $this->requireSchemaResult();
        if (!empty($schemaError)) { return $schemaError; }
        $claim = $this->ownedEditableClaim($brandId, $claimId, $employeeUserId);
        if (empty($claim)) {
            return array('success' => false, 'message' => 'Editable claim not found.');
        }
        $payload = array('updated_at' => $this->now());
        if (array_key_exists('purpose', $data)) {
            $purpose = substr(trim((string) $data['purpose']), 0, 255);
            if ($purpose === '') return array('success' => false, 'message' => 'Claim purpose is required.');
            $payload['purpose'] = $purpose;
        }
        if (array_key_exists('employee_note', $data)) {
            $payload['employee_note'] = $this->nullIfEmpty(substr(trim((string) $data['employee_note']), 0, 2000));
        }
        $this->updateRows(self::CLAIMS, $payload, array('id' => $claimId, 'brand_id' => $brandId));
        return $this->detail($brandId, $claimId, $employeeUserId, false, false);
    }

    public function addExpense(int $brandId, int $claimId, int $employeeUserId, array $data): array
    {
        $schemaError = $this->requireSchemaResult();
        if (!empty($schemaError)) { return $schemaError; }
        $claim = $this->ownedEditableClaim($brandId, $claimId, $employeeUserId);
        if (empty($claim)) {
            return array('success' => false, 'message' => 'Only draft or returned claims can be edited.');
        }
        $date = trim((string) ($data['expense_date'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return array('success' => false, 'message' => 'A valid expense date is required.');
        }
        $category = strtolower(trim((string) ($data['category'] ?? 'other')));
        $allowed = array('travel', 'fuel', 'food', 'accommodation', 'parking_toll', 'client_expense', 'other');
        if (!in_array($category, $allowed, true)) $category = 'other';
        $amount = round((float) ($data['amount'] ?? 0), 2);
        if ($amount <= 0 || $amount > 99999999.99) {
            return array('success' => false, 'message' => 'Enter a valid expense amount.');
        }
        $assignmentId = (int) ($data['assignment_id'] ?? 0);
        if ($assignmentId > 0 && !$this->isEmployeeAssignment($brandId, $assignmentId, $employeeUserId)) {
            return array('success' => false, 'message' => 'Selected Field Work does not belong to this employee.');
        }
        if ($assignmentId > 0 && (int) ($claim['manager_user_id'] ?? 0) <= 0) {
            $assignment = $this->fetchOne('SELECT manager_user_id FROM hrms_field_assignments WHERE brand_id = ? AND id = ? AND employee_user_id = ? LIMIT 1', array($brandId, $assignmentId, $employeeUserId));
            $assignmentManagerId = (int) ($assignment['manager_user_id'] ?? 0);
            if ($assignmentManagerId > 0) {
                $this->updateRows(self::CLAIMS, array('manager_user_id' => $assignmentManagerId, 'updated_at' => $this->now()), array('id' => $claimId, 'brand_id' => $brandId));
            }
        }
        $id = $this->insertRow(self::EXPENSES, array(
            'brand_id' => $brandId,
            'claim_id' => $claimId,
            'assignment_id' => $assignmentId > 0 ? $assignmentId : null,
            'expense_date' => $date,
            'category' => $category,
            'amount' => $amount,
            'description' => $this->nullIfEmpty(substr(trim((string) ($data['description'] ?? '')), 0, 500)),
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ));
        if ($id <= 0) return array('success' => false, 'message' => 'Unable to add expense.');
        $this->recalculateTotal($brandId, $claimId);
        return array('success' => true, 'expense_id' => $id);
    }

    public function addProof(int $brandId, int $claimId, int $expenseId, int $employeeUserId, array $file): array
    {
        $schemaError = $this->requireSchemaResult();
        if (!empty($schemaError)) { return $schemaError; }
        $claim = $this->ownedEditableClaim($brandId, $claimId, $employeeUserId);
        if (empty($claim)) return array('success' => false, 'message' => 'Claim is not editable.');
        $expense = $this->fetchOne('SELECT id FROM ' . self::EXPENSES . ' WHERE brand_id = ? AND claim_id = ? AND id = ? LIMIT 1', array($brandId, $claimId, $expenseId));
        if (empty($expense)) return array('success' => false, 'message' => 'Expense not found.');
        $id = $this->insertRow(self::PROOFS, array(
            'brand_id' => $brandId,
            'claim_id' => $claimId,
            'expense_id' => $expenseId,
            'file_original_name' => $file['file_original_name'] ?? 'proof',
            'file_stored_name' => $file['file_stored_name'] ?? '',
            'file_mime' => $file['file_mime'] ?? 'application/octet-stream',
            'file_size' => (int) ($file['file_size'] ?? 0),
            'file_path' => $file['file_path'] ?? '',
            'file_hash' => $file['file_hash'] ?? null,
            'uploaded_by_user_id' => $employeeUserId,
            'created_at' => $this->now(),
        ));
        return $id > 0 ? array('success' => true, 'proof_id' => $id) : array('success' => false, 'message' => 'Unable to save expense proof.');
    }

    public function removeExpense(int $brandId, int $claimId, int $expenseId, int $employeeUserId): array
    {
        $schemaError = $this->requireSchemaResult();
        if (!empty($schemaError)) { return $schemaError; }
        $claim = $this->ownedEditableClaim($brandId, $claimId, $employeeUserId);
        if (empty($claim)) return array('success' => false, 'message' => 'Claim is not editable.');
        $proofs = $this->fetchAll('SELECT * FROM ' . self::PROOFS . ' WHERE brand_id = ? AND claim_id = ? AND expense_id = ?', array($brandId, $claimId, $expenseId));
        $this->executeStatement('DELETE FROM ' . self::PROOFS . ' WHERE brand_id = ? AND claim_id = ? AND expense_id = ?', array($brandId, $claimId, $expenseId));
        $ok = $this->executeStatement('DELETE FROM ' . self::EXPENSES . ' WHERE brand_id = ? AND claim_id = ? AND id = ?', array($brandId, $claimId, $expenseId));
        if (!$ok) return array('success' => false, 'message' => 'Unable to remove expense.');
        $this->recalculateTotal($brandId, $claimId);
        return array('success' => true, 'proofs' => $proofs);
    }

    public function submitClaim(int $brandId, int $claimId, int $employeeUserId, array $data = array()): array
    {
        $schemaError = $this->requireSchemaResult();
        if (!empty($schemaError)) { return $schemaError; }
        $claim = $this->ownedEditableClaim($brandId, $claimId, $employeeUserId);
        if (empty($claim)) return array('success' => false, 'message' => 'Only draft or returned claims can be submitted.');
        $expenses = $this->fetchAll(
            'SELECT e.id, e.amount, COUNT(p.id) AS proof_count FROM ' . self::EXPENSES . ' e '
            . ' LEFT JOIN ' . self::PROOFS . ' p ON p.brand_id = e.brand_id AND p.expense_id = e.id '
            . ' WHERE e.brand_id = ? AND e.claim_id = ? GROUP BY e.id, e.amount',
            array($brandId, $claimId)
        );
        if (empty($expenses)) return array('success' => false, 'message' => 'Add at least one expense before submitting.');
        foreach ($expenses as $expense) {
            if ((int) ($expense['proof_count'] ?? 0) <= 0) {
                return array('success' => false, 'message' => 'Every expense needs at least one bill or proof before submission.');
            }
        }
        $managerUserId = (int) ($claim['manager_user_id'] ?? 0);
        if ($managerUserId <= 0) $managerUserId = $this->resolveManagerUserId($brandId, $employeeUserId);
        $payload = array(
            'status' => 'submitted',
            'manager_user_id' => $managerUserId > 0 ? $managerUserId : null,
            'submitted_at' => $this->now(),
            'reviewed_at' => null,
            'reviewed_by_user_id' => null,
            'manager_note' => null,
            'updated_at' => $this->now(),
        );
        if (array_key_exists('employee_note', $data)) {
            $payload['employee_note'] = $this->nullIfEmpty(substr(trim((string) $data['employee_note']), 0, 2000));
        }
        $this->updateRows(self::CLAIMS, $payload, array('id' => $claimId, 'brand_id' => $brandId));
        return $this->detail($brandId, $claimId, $employeeUserId, false, false);
    }

    public function reviewClaim(int $brandId, int $claimId, int $actorUserId, bool $canManage, bool $hasManagedWork, string $decision, string $note): array
    {
        $schemaError = $this->requireSchemaResult();
        if (!empty($schemaError)) { return $schemaError; }
        $claim = $this->fetchOne('SELECT * FROM ' . self::CLAIMS . ' WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, $claimId));
        if (empty($claim)) return array('success' => false, 'message' => 'Expense claim not found.');
        if (!$canManage && (!$hasManagedWork || (int) ($claim['manager_user_id'] ?? 0) !== $actorUserId)) {
            return array('success' => false, 'message' => 'This expense claim is outside your review scope.');
        }
        if ((string) ($claim['status'] ?? '') !== 'submitted') {
            return array('success' => false, 'message' => 'Only submitted claims can be reviewed.');
        }
        $decision = strtolower(trim($decision));
        if (!in_array($decision, array('done', 'returned', 'rejected'), true)) {
            return array('success' => false, 'message' => 'Choose Done, Return, or Reject.');
        }
        if (in_array($decision, array('returned', 'rejected'), true) && trim($note) === '') {
            return array('success' => false, 'message' => 'A review note is required when returning or rejecting a claim.');
        }
        $this->updateRows(self::CLAIMS, array(
            'status' => $decision,
            'manager_note' => $this->nullIfEmpty(substr(trim($note), 0, 2000)),
            'reviewed_at' => $this->now(),
            'reviewed_by_user_id' => $actorUserId,
            'updated_at' => $this->now(),
        ), array('id' => $claimId, 'brand_id' => $brandId));
        return $this->detail($brandId, $claimId, $actorUserId, $canManage, $hasManagedWork);
    }

    public function detail(int $brandId, int $claimId, int $actorUserId, bool $canManage, bool $hasManagedWork): array
    {
        $schemaError = $this->requireSchemaResult();
        if (!empty($schemaError)) { return $schemaError; }
        $claim = $this->fetchOne(
            'SELECT c.*, u.display_name AS employee_name, u.employee_code, mgr.display_name AS manager_name, reviewer.display_name AS reviewed_by_name '
            . ' FROM ' . self::CLAIMS . ' c '
            . ' INNER JOIN hrms_users u ON u.id = c.employee_user_id AND u.brand_id = c.brand_id '
            . ' LEFT JOIN hrms_users mgr ON mgr.id = c.manager_user_id AND mgr.brand_id = c.brand_id '
            . ' LEFT JOIN hrms_users reviewer ON reviewer.id = c.reviewed_by_user_id AND reviewer.brand_id = c.brand_id '
            . ' WHERE c.brand_id = ? AND c.id = ? LIMIT 1',
            array($brandId, $claimId)
        );
        if (empty($claim)) return array('success' => false, 'message' => 'Expense claim not found.');
        $isOwner = (int) ($claim['employee_user_id'] ?? 0) === $actorUserId;
        $isManager = (int) ($claim['manager_user_id'] ?? 0) === $actorUserId;
        if (!$isOwner && !$canManage && (!$hasManagedWork || !$isManager)) {
            return array('success' => false, 'message' => 'Expense claim not found.');
        }
        $expenses = $this->fetchAll(
            'SELECT e.*, a.assignment_no, a.title AS assignment_title, a.site_name, a.client_name '
            . ' FROM ' . self::EXPENSES . ' e '
            . ' LEFT JOIN hrms_field_assignments a ON a.id = e.assignment_id AND a.brand_id = e.brand_id '
            . ' WHERE e.brand_id = ? AND e.claim_id = ? ORDER BY e.expense_date ASC, e.id ASC',
            array($brandId, $claimId)
        );
        $proofs = $this->fetchAll('SELECT * FROM ' . self::PROOFS . ' WHERE brand_id = ? AND claim_id = ? ORDER BY id ASC', array($brandId, $claimId));
        $byExpense = array();
        foreach ($proofs as $proof) {
            $eid = (int) ($proof['expense_id'] ?? 0);
            if (!isset($byExpense[$eid])) $byExpense[$eid] = array();
            $byExpense[$eid][] = $proof;
        }
        foreach ($expenses as &$expense) {
            $expense['proofs'] = $byExpense[(int) ($expense['id'] ?? 0)] ?? array();
        }
        unset($expense);
        return array('success' => true, 'claim' => $claim, 'expenses' => $expenses);
    }

    public function getProofForAccess(int $brandId, int $proofId, int $actorUserId, bool $canManage, bool $hasManagedWork): array
    {
        $schemaError = $this->requireSchemaResult();
        if (!empty($schemaError)) { return array(); }
        $proof = $this->fetchOne(
            'SELECT p.*, c.employee_user_id, c.manager_user_id FROM ' . self::PROOFS . ' p '
            . ' INNER JOIN ' . self::CLAIMS . ' c ON c.id = p.claim_id AND c.brand_id = p.brand_id '
            . ' WHERE p.brand_id = ? AND p.id = ? LIMIT 1',
            array($brandId, $proofId)
        );
        if (empty($proof)) return array();
        $isOwner = (int) ($proof['employee_user_id'] ?? 0) === $actorUserId;
        $isManager = (int) ($proof['manager_user_id'] ?? 0) === $actorUserId;
        if (!$isOwner && !$canManage && (!$hasManagedWork || !$isManager)) return array();
        return $proof;
    }

    public function deleteExpenseAfterFailedUpload(int $brandId, int $claimId, int $expenseId, int $employeeUserId): void
    {
        $schemaError = $this->requireSchemaResult();
        if (!empty($schemaError)) { return; }
        $claim = $this->ownedEditableClaim($brandId, $claimId, $employeeUserId);
        if (empty($claim)) return;
        $this->executeStatement('DELETE FROM ' . self::PROOFS . ' WHERE brand_id = ? AND claim_id = ? AND expense_id = ?', array($brandId, $claimId, $expenseId));
        $this->executeStatement('DELETE FROM ' . self::EXPENSES . ' WHERE brand_id = ? AND claim_id = ? AND id = ?', array($brandId, $claimId, $expenseId));
        $this->recalculateTotal($brandId, $claimId);
    }

    private function ownedEditableClaim(int $brandId, int $claimId, int $employeeUserId): array
    {
        return $this->fetchOne(
            "SELECT * FROM " . self::CLAIMS . " WHERE brand_id = ? AND id = ? AND employee_user_id = ? AND status IN ('draft','returned') LIMIT 1",
            array($brandId, $claimId, $employeeUserId)
        );
    }

    private function recalculateTotal(int $brandId, int $claimId): void
    {
        $row = $this->fetchOne('SELECT COALESCE(SUM(amount), 0) AS total FROM ' . self::EXPENSES . ' WHERE brand_id = ? AND claim_id = ?', array($brandId, $claimId));
        $this->updateRows(self::CLAIMS, array('total_amount' => round((float) ($row['total'] ?? 0), 2), 'updated_at' => $this->now()), array('id' => $claimId, 'brand_id' => $brandId));
    }

    private function isEmployeeAssignment(int $brandId, int $assignmentId, int $employeeUserId): bool
    {
        $row = $this->fetchOne('SELECT id FROM hrms_field_assignments WHERE brand_id = ? AND id = ? AND employee_user_id = ? LIMIT 1', array($brandId, $assignmentId, $employeeUserId));
        return !empty($row);
    }

    private function resolveManagerUserId(int $brandId, int $employeeUserId): int
    {
        $row = $this->fetchOne(
            "SELECT reports_to_user_id FROM hrms_employee_job_assignments "
            . " WHERE brand_id = ? AND user_id = ? AND status = 'active' AND reports_to_user_id IS NOT NULL "
            . ' ORDER BY id DESC LIMIT 1',
            array($brandId, $employeeUserId)
        );
        return (int) ($row['reports_to_user_id'] ?? 0);
    }
}
