<?php

namespace App\Services\HRMS\Appraisals;

use App\Models\HRMS\HRMSPayrollModel;
use App\Services\HRMS\Integrations\ErpUniversalRequestService;

/**
 * Appraisal Actions inbox list + Approve&Apply / Reject for downstream actions.
 * Applies payroll increments and employee promotions; does not auto-mutate without explicit approve.
 * PHP 7.4 compatible.
 */
class AppraisalDownstreamApplyService extends AppraisalActionService
{
    public function getAppraisalActionsInbox($brandId, int $viewerUserId, array $filters = [], array $viewerContext = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        if (!$this->canViewAppraisalActionsInbox($viewerContext)) {
            throw new \RuntimeException('You do not have permission to view appraisal action requests.');
        }
        if (!$this->hasTable($this->tables['action_requests'])) {
            return array(
                'rows' => array(),
                'summary' => $this->emptyAppraisalActionsSummary(),
                'allowed_types' => $this->allowedActionTypesForContext($viewerContext),
                'can_apply' => false,
            );
        }

        $allowedTypes = $this->allowedActionTypesForContext($viewerContext);
        if (empty($allowedTypes)) {
            return array(
                'rows' => array(),
                'summary' => $this->emptyAppraisalActionsSummary(),
                'allowed_types' => array(),
                'can_apply' => false,
            );
        }

        $table = $this->tables['action_requests'];
        $users = $this->tables['users'];
        $cycles = $this->tables['cycles'];
        $placeholders = implode(',', array_fill(0, count($allowedTypes), '?'));
        $params = array_merge(array($brandId), $allowedTypes);
        $where = array("a.brand_id = ?", "a.status <> 'cancelled'", "a.action_type IN ({$placeholders})");

        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        if ($status !== '' && $status !== 'all') {
            if ($status === 'pending') {
                $where[] = "a.action_status IN ('pending','queued')";
            } elseif ($status === 'in_progress') {
                $where[] = "a.action_status IN ('in_progress','processing')";
            } else {
                $where[] = 'a.action_status = ?';
                $params[] = $status;
            }
        }

        $type = strtolower(trim((string) ($filters['action_type'] ?? ($filters['type'] ?? ''))));
        if ($type !== '' && $type !== 'all' && in_array($type, $allowedTypes, true)) {
            $where[] = 'a.action_type = ?';
            $params[] = $type;
        }

        $q = trim((string) ($filters['q'] ?? ($filters['search'] ?? '')));
        if ($q !== '') {
            $where[] = '(u.display_name LIKE ? OR u.employee_code LIKE ? OR a.action_title LIKE ? OR c.cycle_name LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = "SELECT a.*,
                       u.display_name AS employee_name, u.employee_code,
                       c.cycle_name, c.cycle_code
                FROM {$table} a
                LEFT JOIN {$users} u ON u.id = a.employee_user_id AND u.brand_id = a.brand_id
                LEFT JOIN {$cycles} c ON c.id = a.cycle_id AND c.brand_id = a.brand_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY FIELD(a.action_status,'pending','queued','in_progress','processing','failed','completed','cancelled'), a.id DESC
                LIMIT 300";
        $rows = $this->fetchAll($sql, $params);
        $formatted = array();
        foreach ($rows as $row) {
            $formatted[] = $this->formatAppraisalActionInboxRow($row, $viewerContext);
        }

        return array(
            'rows' => $formatted,
            'summary' => $this->summariseAppraisalActions($formatted),
            'allowed_types' => $allowedTypes,
            'can_apply' => $this->canApplyAppraisalActionsFromContext($viewerContext),
            'designations' => $this->fetchDesignationOptions($brandId),
        );
    }

    public function approveAndApplyAppraisalAction($brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
    {
        if (empty($meta['_appraisal_tx'])) {
            $meta['_appraisal_tx'] = 1;
            return $this->runInAppraisalTransaction(function () use ($brandId, $viewerUserId, $payload, $viewerContext, $meta) {
                return $this->approveAndApplyAppraisalAction($brandId, $viewerUserId, $payload, $viewerContext, $meta);
            });
        }

        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        if (!$this->canApplyAppraisalActionsFromContext($viewerContext)) {
            throw new \RuntimeException('You do not have permission to approve appraisal action requests.');
        }
        if (!$this->hasTable($this->tables['action_requests'])) {
            throw new \RuntimeException('Appraisal action request table is not installed.');
        }

        $actionId = (int) ($payload['action_request_id'] ?? ($payload['id'] ?? 0));
        if ($actionId <= 0) {
            throw new \RuntimeException('Select an appraisal action request first.');
        }

        $table = $this->tables['action_requests'];
        $row = $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $actionId));
        if (empty($row['id'])) {
            throw new \RuntimeException('Appraisal action request was not found.');
        }

        $actionType = strtolower(trim((string) ($row['action_type'] ?? '')));
        $allowed = $this->allowedActionTypesForContext($viewerContext);
        if (!in_array($actionType, $allowed, true)) {
            throw new \RuntimeException('You do not have permission to act on this appraisal action type.');
        }

        $status = strtolower(trim((string) ($row['action_status'] ?? 'pending')));
        if (in_array($status, array('completed', 'cancelled'), true)) {
            throw new \RuntimeException('This appraisal action is already closed.');
        }

        $requestPayload = $this->decodeJsonArray($row['request_payload_json'] ?? null);
        $sourcePayload = $this->decodeJsonArray($row['source_payload_json'] ?? null);
        $merged = array_merge($sourcePayload, is_array($requestPayload['recommendation_payload'] ?? null) ? $requestPayload['recommendation_payload'] : array(), $requestPayload);

        $applyResult = array();
        if ($actionType === 'payroll_increment') {
            $applyResult = $this->applyPayrollIncrement($brandId, $viewerUserId, $row, $merged);
        } elseif ($actionType === 'employee_promotion') {
            $applyResult = $this->applyEmployeePromotion($brandId, $viewerUserId, $row, $merged, $payload);
        } else {
            throw new \RuntimeException('Approve & Apply currently supports salary increment and promotion only. Other action types remain queued.');
        }

        $now = date('Y-m-d H:i:s');
        $update = array(
            'action_status' => 'completed',
            'updated_at' => $now,
        );
        if ($this->hasAppraisalColumn($table, 'completed_at')) {
            $update['completed_at'] = $now;
        }
        if ($this->hasAppraisalColumn($table, 'completed_by_user_id')) {
            $update['completed_by_user_id'] = $viewerUserId > 0 ? $viewerUserId : null;
        }
        if ($this->hasAppraisalColumn($table, 'last_error')) {
            $update['last_error'] = null;
        }
        if ($this->hasAppraisalColumn($table, 'result_payload_json')) {
            $update['result_payload_json'] = $this->encodeJson($applyResult);
        }
        $this->dbUpdateRow($table, $update, array('brand_id' => $brandId, 'id' => $actionId));

        $this->markLinkedErpRequestCompleted($row);
        $this->writeAppraisalAudit($brandId, $viewerUserId, 'appraisal_action_requests.applied', $row, array_merge($applyResult, array('action_request_id' => $actionId)), $meta);

        $inbox = $this->getAppraisalActionsInbox($brandId, $viewerUserId, array(), $viewerContext);
        return array(
            'applied' => $applyResult,
            'selected' => $this->formatAppraisalActionInboxRow(
                $this->fetchOne("SELECT a.*, u.display_name AS employee_name, u.employee_code, c.cycle_name, c.cycle_code
                    FROM {$table} a
                    LEFT JOIN {$this->tables['users']} u ON u.id = a.employee_user_id AND u.brand_id = a.brand_id
                    LEFT JOIN {$this->tables['cycles']} c ON c.id = a.cycle_id AND c.brand_id = a.brand_id
                    WHERE a.brand_id = ? AND a.id = ? LIMIT 1", array($brandId, $actionId)) ?: array(),
                $viewerContext
            ),
            'rows' => $inbox['rows'],
            'summary' => $inbox['summary'],
        );
    }

    public function rejectAppraisalAction($brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
    {
        if (empty($meta['_appraisal_tx'])) {
            $meta['_appraisal_tx'] = 1;
            return $this->runInAppraisalTransaction(function () use ($brandId, $viewerUserId, $payload, $viewerContext, $meta) {
                return $this->rejectAppraisalAction($brandId, $viewerUserId, $payload, $viewerContext, $meta);
            });
        }

        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        if (!$this->canApplyAppraisalActionsFromContext($viewerContext)) {
            throw new \RuntimeException('You do not have permission to reject appraisal action requests.');
        }

        $actionId = (int) ($payload['action_request_id'] ?? ($payload['id'] ?? 0));
        $reason = $this->cleanString($payload['reason'] ?? ($payload['remarks'] ?? ''), 2000);
        if ($actionId <= 0) {
            throw new \RuntimeException('Select an appraisal action request first.');
        }
        if (strlen(trim($reason)) < 5) {
            throw new \RuntimeException('Add a short reject reason (at least 5 characters).');
        }

        $table = $this->tables['action_requests'];
        $row = $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $actionId));
        if (empty($row['id'])) {
            throw new \RuntimeException('Appraisal action request was not found.');
        }

        $actionType = strtolower(trim((string) ($row['action_type'] ?? '')));
        $allowed = $this->allowedActionTypesForContext($viewerContext);
        if (!in_array($actionType, $allowed, true)) {
            throw new \RuntimeException('You do not have permission to act on this appraisal action type.');
        }
        $status = strtolower(trim((string) ($row['action_status'] ?? '')));
        if (in_array($status, array('completed', 'cancelled'), true)) {
            throw new \RuntimeException('This appraisal action is already closed.');
        }

        $now = date('Y-m-d H:i:s');
        $update = array(
            'action_status' => 'cancelled',
            'updated_at' => $now,
        );
        if ($this->hasAppraisalColumn($table, 'last_error')) {
            $update['last_error'] = $reason;
        }
        if ($this->hasAppraisalColumn($table, 'result_payload_json')) {
            $update['result_payload_json'] = $this->encodeJson(array('rejected' => true, 'reason' => $reason, 'rejected_by' => $viewerUserId, 'rejected_at' => $now));
        }
        $this->dbUpdateRow($table, $update, array('brand_id' => $brandId, 'id' => $actionId));
        $this->markLinkedErpRequestRejected($row, $reason);
        $this->writeAppraisalAudit($brandId, $viewerUserId, 'appraisal_action_requests.rejected', $row, array('reason' => $reason), $meta);

        $inbox = $this->getAppraisalActionsInbox($brandId, $viewerUserId, array(), $viewerContext);
        return array(
            'rows' => $inbox['rows'],
            'summary' => $inbox['summary'],
            'message' => 'Appraisal action rejected. Payroll / Employee Master were not changed.',
        );
    }

    protected function applyPayrollIncrement($brandId, int $actorUserId, array $actionRow, array $payload): array
    {
        $employeeUserId = (int) ($actionRow['employee_user_id'] ?? ($payload['employee_user_id'] ?? 0));
        if ($employeeUserId <= 0) {
            throw new \RuntimeException('Employee is missing on this payroll increment request.');
        }

        $percent = (float) ($payload['salary_increment_percent'] ?? 0);
        $amount = (float) preg_replace('/[^0-9.\-]/', '', (string) ($payload['salary_increment_amount'] ?? '0'));
        if ($percent <= 0 && $amount <= 0) {
            throw new \RuntimeException('Salary increment requires a percent or amount in the recommendation payload.');
        }

        $payroll = new HRMSPayrollModel();
        $salaryTable = 'hrms_employee_salary_structures';
        $current = $this->fetchOne(
            "SELECT * FROM {$salaryTable}
             WHERE brand_id = ? AND user_id = ? AND status = 'active'
               AND (effective_to IS NULL OR effective_to >= CURDATE())
             ORDER BY effective_from DESC, id DESC LIMIT 1",
            array($brandId, $employeeUserId)
        );
        if (empty($current['id'])) {
            throw new \RuntimeException('No active salary structure found for this employee. Create a salary structure in Payroll first.');
        }

        $oldGross = (float) ($current['monthly_gross'] ?? 0);
        $oldCtc = (float) ($current['monthly_ctc'] ?? ($oldGross * 12));
        if ($oldGross <= 0) {
            throw new \RuntimeException('Current monthly gross is invalid; cannot apply increment.');
        }

        $newGross = $amount > 0 ? round($oldGross + $amount, 2) : round($oldGross * (1 + ($percent / 100)), 2);
        if ($newGross <= $oldGross) {
            throw new \RuntimeException('Computed new gross must be greater than the current gross.');
        }
        $ratio = $newGross / $oldGross;
        $effectiveDate = trim((string) ($actionRow['effective_date'] ?? ($payload['recommendation_effective_date'] ?? $payload['effective_date'] ?? '')));
        if ($effectiveDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $effectiveDate)) {
            $effectiveDate = date('Y-m-d');
        }

        $scale = function ($key) use ($current, $ratio) {
            return round(((float) ($current[$key] ?? 0)) * $ratio, 2);
        };

        $newId = $payroll->saveEmployeeSalaryStructure($brandId, array(
            'user_id' => $employeeUserId,
            'monthly_gross' => $newGross,
            'monthly_ctc' => round(($oldCtc > 0 ? $oldCtc : ($oldGross * 12)) * $ratio, 2),
            'basic_amount' => $scale('basic_amount'),
            'hra_amount' => $scale('hra_amount'),
            'da_amount' => $scale('da_amount'),
            'conveyance_amount' => $scale('conveyance_amount'),
            'medical_amount' => $scale('medical_amount'),
            'special_allowance_amount' => $scale('special_allowance_amount'),
            'shift_allowance_amount' => $scale('shift_allowance_amount'),
            'structure_name' => trim((string) ($current['structure_name'] ?? 'Salary')) . ' · Appraisal Increment',
            'salary_revision_reason' => 'Appraisal payroll increment applied from action request #' . (int) ($actionRow['id'] ?? 0),
            'effective_from' => $effectiveDate,
        ), $actorUserId);

        // Close previous structure if still open.
        if (!empty($current['id']) && (int) $current['id'] !== (int) $newId) {
            $end = date('Y-m-d', strtotime($effectiveDate . ' -1 day'));
            $this->dbUpdateRow($salaryTable, array(
                'effective_to' => $end,
                'updated_at' => date('Y-m-d H:i:s'),
            ), array('brand_id' => $brandId, 'id' => (int) $current['id']));
        }

        return array(
            'action_type' => 'payroll_increment',
            'employee_user_id' => $employeeUserId,
            'old_monthly_gross' => $oldGross,
            'new_monthly_gross' => $newGross,
            'increment_percent' => $percent,
            'increment_amount' => $amount,
            'salary_structure_id' => (int) $newId,
            'effective_from' => $effectiveDate,
        );
    }

    protected function applyEmployeePromotion($brandId, int $actorUserId, array $actionRow, array $payload, array $requestPayload = []): array
    {
        $employeeUserId = (int) ($actionRow['employee_user_id'] ?? ($payload['employee_user_id'] ?? 0));
        $newDesignationId = (int) ($requestPayload['new_designation_id'] ?? ($payload['new_designation_id'] ?? ($payload['designation_id'] ?? 0)));
        if ($employeeUserId <= 0) {
            throw new \RuntimeException('Employee is missing on this promotion request.');
        }
        if ($newDesignationId <= 0) {
            throw new \RuntimeException('Promotion apply requires a proposed designation (new_designation_id). Re-calibrate with a designation or pass one when approving.');
        }

        $users = $this->tables['users'];
        $designations = $this->tables['designations'];
        $employee = $this->fetchOne("SELECT * FROM {$users} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $employeeUserId));
        if (empty($employee['id'])) {
            throw new \RuntimeException('Employee was not found.');
        }
        $designation = $this->fetchOne("SELECT id, designation_name FROM {$designations} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $newDesignationId));
        if (empty($designation['id'])) {
            throw new \RuntimeException('Proposed designation was not found.');
        }

        $oldDesignationId = (int) ($employee['designation_id'] ?? 0);
        $effectiveDate = trim((string) ($actionRow['effective_date'] ?? ($payload['recommendation_effective_date'] ?? $payload['effective_date'] ?? '')));
        if ($effectiveDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $effectiveDate)) {
            $effectiveDate = date('Y-m-d');
        }
        $notes = trim((string) ($payload['recommendation_note'] ?? ($payload['promotion_note'] ?? '')));
        if ($notes === '') {
            $notes = 'Promotion applied from appraisal action request #' . (int) ($actionRow['id'] ?? 0);
        }

        $this->dbUpdateRow($users, array(
            'designation_id' => $newDesignationId,
            'updated_at' => date('Y-m-d H:i:s'),
        ), array('brand_id' => $brandId, 'id' => $employeeUserId));

        if ($this->hasTable('hrms_employee_lifecycle_events')) {
            $this->dbInsertRow('hrms_employee_lifecycle_events', array(
                'brand_id' => $brandId,
                'user_id' => $employeeUserId,
                'event_type' => 'promoted',
                'old_employment_type' => (string) ($employee['employment_type'] ?? ''),
                'new_employment_type' => (string) ($employee['employment_type'] ?? ''),
                'old_employment_stage' => (string) ($employee['employment_stage'] ?? ''),
                'new_employment_stage' => (string) ($employee['employment_stage'] ?? ''),
                'effective_date' => $effectiveDate,
                'notes' => $notes . ' (designation ' . $oldDesignationId . ' → ' . $newDesignationId . ')',
                'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        }

        return array(
            'action_type' => 'employee_promotion',
            'employee_user_id' => $employeeUserId,
            'old_designation_id' => $oldDesignationId,
            'new_designation_id' => $newDesignationId,
            'new_designation_name' => (string) ($designation['designation_name'] ?? ''),
            'effective_date' => $effectiveDate,
        );
    }

    protected function markLinkedErpRequestCompleted(array $actionRow): void
    {
        $externalId = (int) ($actionRow['external_request_id'] ?? 0);
        $idempotency = trim((string) ($actionRow['idempotency_key'] ?? ''));
        try {
            $svc = new ErpUniversalRequestService();
            if (method_exists($svc, 'markCompleted')) {
                $svc->markCompleted($externalId, $idempotency);
            }
        } catch (\Throwable $e) {
            // ERP mirror is audit-only; appraisal apply already succeeded.
        }
    }

    protected function markLinkedErpRequestRejected(array $actionRow, string $reason): void
    {
        $externalId = (int) ($actionRow['external_request_id'] ?? 0);
        $idempotency = trim((string) ($actionRow['idempotency_key'] ?? ''));
        try {
            $svc = new ErpUniversalRequestService();
            if (method_exists($svc, 'markRejected')) {
                $svc->markRejected($externalId, $idempotency, $reason);
            }
        } catch (\Throwable $e) {
            // ignore
        }
    }

    protected function canViewAppraisalActionsInbox(array $context): bool
    {
        return $this->canApplyAppraisalActionsFromContext($context)
            || $this->hasPermissionInContext($context, array(
                '*',
                'requests.view',
                'requests.manage',
                'appraisals.results.view',
                'appraisals.results.manage',
                'appraisals.manage',
                'payroll.view',
                'payroll.manage',
                'employees.view',
                'employees.manage',
            ));
    }

    protected function canApplyAppraisalActionsFromContext(array $context): bool
    {
        if ($this->hasAppraisalWorkflowAdminRoleFromContext($context)) {
            return true;
        }
        return $this->hasPermissionInContext($context, array(
            '*',
            'appraisals.manage',
            'appraisals.results.manage',
            'appraisals.results.publish',
            'payroll.manage',
            'payroll.salary_structure.manage',
            'employees.manage',
            'requests.manage',
        ));
    }

    protected function allowedActionTypesForContext(array $context): array
    {
        $all = array('payroll_increment', 'employee_promotion', 'employee_confirmation', 'employee_transfer', 'pip_tracking', 'training_request');
        if ($this->hasAppraisalWorkflowAdminRoleFromContext($context)
            || $this->hasPermissionInContext($context, array('*', 'appraisals.manage', 'appraisals.results.manage', 'requests.manage'))) {
            return $all;
        }
        $types = array();
        if ($this->hasPermissionInContext($context, array('payroll.manage', 'payroll.view', 'payroll.salary_structure.manage', 'appraisals.results.publish'))) {
            $types[] = 'payroll_increment';
        }
        if ($this->hasPermissionInContext($context, array('employees.manage', 'employees.view', 'appraisals.results.publish'))) {
            $types = array_merge($types, array('employee_promotion', 'employee_confirmation', 'employee_transfer'));
        }
        return array_values(array_unique($types));
    }

    protected function formatAppraisalActionInboxRow(array $row, array $viewerContext = []): array
    {
        if (empty($row)) {
            return array();
        }
        $formatted = $this->formatFinalResultActionRequestRow($row);
        $formatted['employee_name'] = (string) ($row['employee_name'] ?? ($formatted['employee_name'] ?? ''));
        $formatted['employee_code'] = (string) ($row['employee_code'] ?? '');
        $formatted['cycle_name'] = (string) ($row['cycle_name'] ?? '');
        $formatted['cycle_code'] = (string) ($row['cycle_code'] ?? '');
        $status = strtolower(trim((string) ($formatted['action_status'] ?? 'pending')));
        $formatted['can_apply'] = $this->canApplyAppraisalActionsFromContext($viewerContext)
            && in_array($status, array('pending', 'queued', 'in_progress', 'failed'), true)
            && in_array((string) ($formatted['action_type'] ?? ''), array('payroll_increment', 'employee_promotion'), true);
        $formatted['can_reject'] = $formatted['can_apply'];
        $req = is_array($formatted['request_payload'] ?? null) ? $formatted['request_payload'] : array();
        $src = is_array($formatted['source_payload'] ?? null) ? $formatted['source_payload'] : array();
        $rec = is_array($req['recommendation_payload'] ?? null) ? $req['recommendation_payload'] : $src;
        $formatted['increment_percent'] = $rec['salary_increment_percent'] ?? '';
        $formatted['increment_amount'] = $rec['salary_increment_amount'] ?? '';
        $formatted['new_designation_id'] = (int) ($rec['new_designation_id'] ?? 0);
        $formatted['recommendation_note'] = (string) ($rec['recommendation_note'] ?? '');
        return $formatted;
    }

    protected function summariseAppraisalActions(array $rows): array
    {
        $summary = $this->emptyAppraisalActionsSummary();
        foreach ($rows as $row) {
            $summary['total']++;
            $status = strtolower(trim((string) ($row['action_status'] ?? '')));
            if (in_array($status, array('pending', 'queued'), true)) {
                $summary['pending']++;
            } elseif (in_array($status, array('in_progress', 'processing'), true)) {
                $summary['in_progress']++;
            } elseif ($status === 'completed') {
                $summary['completed']++;
            } elseif (in_array($status, array('failed', 'cancelled'), true)) {
                $summary['closed']++;
            }
            if (($row['action_type'] ?? '') === 'payroll_increment') {
                $summary['payroll']++;
            }
            if (($row['action_type'] ?? '') === 'employee_promotion') {
                $summary['promotions']++;
            }
        }
        return $summary;
    }

    protected function emptyAppraisalActionsSummary(): array
    {
        return array(
            'total' => 0,
            'pending' => 0,
            'in_progress' => 0,
            'completed' => 0,
            'closed' => 0,
            'payroll' => 0,
            'promotions' => 0,
        );
    }

    protected function fetchDesignationOptions($brandId): array
    {
        if (!$this->hasTable($this->tables['designations'])) {
            return array();
        }
        $rows = $this->fetchAll(
            "SELECT id, designation_name, designation_code FROM {$this->tables['designations']}
             WHERE brand_id = ? AND COALESCE(status,'active') NOT IN ('deleted','inactive')
             ORDER BY designation_name ASC LIMIT 500",
            array($brandId)
        );
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'label' => trim((string) ($row['designation_name'] ?? '') . (!empty($row['designation_code']) ? ' (' . $row['designation_code'] . ')' : '')),
            );
        }
        return $out;
    }
}
