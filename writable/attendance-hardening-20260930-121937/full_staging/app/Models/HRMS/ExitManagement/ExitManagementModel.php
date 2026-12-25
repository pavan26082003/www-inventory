<?php

namespace App\Models\HRMS\ExitManagement;

use App\Models\HRMS\HRMSBaseModel;
use App\Models\HRMS\HRMSExitChecklistModel;
use App\Services\HRMS\Employees\ExitEmployeeHandoffService;
use App\Services\HRMS\ExitManagement\ExitAccessService;
use App\Services\HRMS\ExitManagement\ExitOffboardingService;
use App\Services\HRMS\ExitManagement\ExitNotificationService;
use App\Services\HRMS\ExitManagement\ExitReadinessService;
use App\Services\HRMS\ExitManagement\ExitSettlementIntegrationService;
use App\Services\HRMS\ExitManagement\ExitStateMachineService;
use App\Services\HRMS\ExitManagement\ExitStatusCompatibility;

/** Canonical domain model generated from the reviewed mixed-model dependency closure. */
class ExitManagementModel extends HRMSBaseModel
{
public function getExitRecords(int $brandId, array $filters = array()): array
    {
        $limit = $this->safeLimit($filters['limit'] ?? 80, 80, 200);
        $status = $this->safeString($filters['status'] ?? '');
        $search = $this->safeString($filters['q'] ?? ($filters['search'] ?? ''));

        $where = 'e.brand_id = ?';
        $params = array($brandId);

        if ($status !== '') {
            $where .= ' AND e.status = ?';
            $params[] = $status;
        }

        if ($search !== '') {
            $where .= " AND (u.display_name LIKE ? OR u.employee_code LIKE ? OR u.work_email LIKE ? OR e.exit_type LIKE ?)";
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $scopeMode = strtolower(trim((string) ($filters['_scope_mode'] ?? 'full')));
        $actorUserId = (int) ($filters['_actor_user_id'] ?? 0);

        // Defense in depth: this model must fail closed even when a future caller
        // bypasses the API controller's scope short-circuit. Only the scopes this
        // query explicitly knows how to enforce are allowed here.
        if (!in_array($scopeMode, array('full', 'self', 'manager'), true)) {
            return array();
        }
        if (($scopeMode === 'self' || $scopeMode === 'manager') && $actorUserId <= 0) {
            return array();
        }

        if ($scopeMode === 'self') {
            $where .= ' AND e.user_id = ?';
            $params[] = $actorUserId;
        } elseif ($scopeMode === 'manager') {
            $where .= " AND EXISTS (
                SELECT 1 FROM hrms_users scoped_employee
                LEFT JOIN hrms_employee_position_assignments scoped_assignment
                  ON scoped_assignment.brand_id=scoped_employee.brand_id AND scoped_assignment.employee_id=scoped_employee.id
                 AND scoped_assignment.status='active' AND scoped_assignment.is_primary=1
                LEFT JOIN hrms_positions scoped_position
                  ON scoped_position.brand_id=scoped_assignment.brand_id AND scoped_position.id=scoped_assignment.position_id
                LEFT JOIN hrms_employee_position_assignments scoped_manager_assignment
                  ON scoped_manager_assignment.brand_id=scoped_position.brand_id
                 AND scoped_manager_assignment.position_id=scoped_position.reports_to_position_id
                 AND scoped_manager_assignment.status='active' AND scoped_manager_assignment.is_primary=1
                LEFT JOIN hrms_departments scoped_department
                  ON scoped_department.brand_id=scoped_employee.brand_id AND scoped_department.id=scoped_employee.department_id
                WHERE scoped_employee.brand_id=e.brand_id AND scoped_employee.id=e.user_id
                  AND (scoped_manager_assignment.employee_id=? OR scoped_department.manager_user_id=?))";
            $params[] = $actorUserId;
            $params[] = $actorUserId;
        }
        if (empty($filters['_can_view_confidential'])) {
            $where .= " AND COALESCE(e.confidentiality,'standard') = 'standard'";
        }

        $sql = "SELECT e.*, u.display_name AS employee_name, u.employee_code, u.work_email, u.mobile,
                       u.status AS employee_status, u.user_type,
                       d.department_name AS department_name, des.designation_name AS designation_name,
                       COALESCE(task_stats.total_items, 0) AS total_items,
                       COALESCE(task_stats.completed_items, 0) AS completed_items
                FROM hrms_exit_records e
                LEFT JOIN hrms_users u ON u.id = e.user_id AND u.brand_id = e.brand_id
                LEFT JOIN hrms_departments d ON d.id = u.department_id AND d.brand_id = e.brand_id
                LEFT JOIN hrms_designations des ON des.id = u.designation_id AND des.brand_id = e.brand_id
                LEFT JOIN (
                    SELECT exit_record_id,
                           COUNT(*) AS total_items,
                           SUM(CASE WHEN status IN ('completed','waived') THEN 1 ELSE 0 END) AS completed_items
                    FROM hrms_exit_checklist_items
                    WHERE brand_id = ?
                    GROUP BY exit_record_id
                ) task_stats ON task_stats.exit_record_id = e.id
                WHERE {$where}
                ORDER BY FIELD(e.status, 'submitted','manager_review','under_review','hr_review','approval_pending','approved','notice_active','notice_period','offboarding_active','clearance_pending','final_day_review','settlement_pending','final_settlement_pending','closure_ready','ready_to_exit','on_hold','returned','withdrawal_pending','completed','rejected','withdrawn','cancelled','reversed'),
                         COALESCE(e.updated_at, e.created_at) DESC
                LIMIT {$limit}";

        array_unshift($params, $brandId);
        $rows = $this->fetchAll($sql, $params);

        $includeChecklist = empty($filters['_skip_checklist']);
        foreach ($rows as &$row) {
            $exitId = (int) ($row['id'] ?? 0);
            $row['checklist'] = ($includeChecklist && $exitId > 0) ? $this->getExitChecklist($brandId, $exitId) : array();
            $row['progress_percent'] = $this->exitProgressPercent($row);
            $normalized = ExitStatusCompatibility::normalizeRecord($row);
            $row['status_canonical'] = $normalized['status'];
            $row['current_stage_canonical'] = $normalized['current_stage'];
        }
        unset($row);

        return $rows;
    }

public function getExitById(int $brandId, int $exitId): array
    {
        if ($exitId <= 0) {
            return array();
        }

        $row = $this->fetchOne(
            "SELECT e.*, u.display_name AS employee_name, u.employee_code, u.work_email, u.mobile,
                    u.status AS employee_status, u.user_type,
                    d.department_name AS department_name, des.designation_name AS designation_name,
                    COALESCE(task_stats.total_items, 0) AS total_items,
                    COALESCE(task_stats.completed_items, 0) AS completed_items
             FROM hrms_exit_records e
             LEFT JOIN hrms_users u ON u.id = e.user_id AND u.brand_id = e.brand_id
             LEFT JOIN hrms_departments d ON d.id = u.department_id AND d.brand_id = e.brand_id
             LEFT JOIN hrms_designations des ON des.id = u.designation_id AND des.brand_id = e.brand_id
             LEFT JOIN (
                 SELECT exit_record_id,
                        COUNT(*) AS total_items,
                        SUM(CASE WHEN status IN ('completed','waived') THEN 1 ELSE 0 END) AS completed_items
                 FROM hrms_exit_checklist_items
                 WHERE brand_id = ?
                 GROUP BY exit_record_id
             ) task_stats ON task_stats.exit_record_id = e.id
             WHERE e.brand_id = ? AND e.id = ?
             LIMIT 1",
            array($brandId, $brandId, $exitId)
        );

        if (empty($row)) {
            return array();
        }

        $row['checklist'] = $this->getExitChecklist($brandId, $exitId);
        $row['progress_percent'] = $this->exitProgressPercent($row);
        $normalized = ExitStatusCompatibility::normalizeRecord($row);
        $row['status_canonical'] = $normalized['status'];
        $row['current_stage_canonical'] = $normalized['current_stage'];
        return $row;
    }

public function createExitRecord(int $brandId, int $actorUserId, array $payload): array
    {
        $userId = (int) ($payload['user_id'] ?? $payload['employee_id'] ?? 0);
        if ($userId <= 0) {
            throw new \InvalidArgumentException('Employee is required.');
        }

        $employee = $this->fetchOne(
            "SELECT id FROM hrms_users
             WHERE brand_id = ? AND id = ? AND user_type = 'employee'
               AND status = 'active'
             LIMIT 1",
            array($brandId, $userId)
        );
        if (empty($employee)) {
            throw new \InvalidArgumentException('Employee was not found.');
        }

        $existing = $this->fetchOne(
            "SELECT id FROM hrms_exit_records
             WHERE brand_id = ? AND user_id = ?
               AND status NOT IN ('completed','rejected','cancelled','withdrawn','reversed')
             LIMIT 1",
            array($brandId, $userId)
        );
        if (!empty($existing['id'])) {
            throw new \LogicException('This employee already has an active Exit case.');
        }

        $exitType = $this->normalizeExitType($payload['exit_type'] ?? 'resignation');
        $requestedLastWorkingDate = $this->validatedDate($payload['requested_last_working_date'] ?? '', 'Requested last working date');
        $reason = $this->nullIfEmpty($payload['reason'] ?? '');
        if ($reason === null) {
            throw new \InvalidArgumentException('Exit reason or case note is required.');
        }
        $rehireEligibility = $this->pickValue($payload['rehire_eligibility'] ?? 'review_required', array('eligible','not_eligible','review_required'), 'review_required');
        $rehireNote = $this->nullIfEmpty($payload['rehire_note'] ?? '');
        if ($rehireEligibility === 'not_eligible' && $rehireNote === null) {
            throw new \InvalidArgumentException('A rehire note is required when the employee is marked not eligible for rehire.');
        }

        $confidentiality = $this->pickValue(
            $payload['confidentiality'] ?? $this->defaultConfidentiality($exitType),
            array('standard','restricted','highly_restricted'),
            $this->defaultConfidentiality($exitType)
        );
        $insert = array(
            'brand_id' => $brandId,
            'user_id' => $userId,
            'exit_type' => $exitType,
            'separation_outcome' => $this->separationOutcome($exitType),
            'reason' => $reason,
            'requested_last_working_date' => $requestedLastWorkingDate,
            'rehire_eligibility' => $rehireEligibility,
            'rehire_note' => $rehireNote,
            'replacement_required' => !empty($payload['replacement_required']) ? 1 : 0,
            'status' => 'submitted',
            'current_stage' => 'submitted',
            'confidentiality' => $confidentiality,
            'priority' => $this->pickValue($payload['priority'] ?? 'normal', array('low','normal','high','critical'), 'normal'),
            'source_module' => $this->nullIfEmpty($payload['source_module'] ?? 'exit'),
            'source_reference' => $this->nullIfEmpty($payload['source_reference'] ?? ''),
            'next_action' => 'Manager review',
            'version_no' => 1,
            'requested_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $this->now(),
        );
        if (!empty($payload['source_request_id'])) {
            $insert['source_request_id'] = (int) $payload['source_request_id'];
        }
        $id = $this->insertRow('hrms_exit_records', $insert);

        if ($id <= 0) {
            throw new \RuntimeException('Unable to create exit record.');
        }

        $this->updateRows('hrms_exit_records', array(
            'case_number' => 'EXIT-' . date('Y') . '-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT),
            'updated_at' => $this->now(),
        ), array('id' => $id, 'brand_id' => $brandId));

        $this->createDefaultExitChecklist($brandId, $id);
        (new ExitOffboardingService())->ensureJourney($brandId, $id);
        return $this->getExitRecordStrict($brandId, $id);
    }

public function approveExitRecord(int $brandId, int $exitId, int $actorUserId, array $payload): array
    {
        $exit = $this->requireExitRecord($brandId, $exitId);
        $this->assertExitState($exit, array('submitted', 'under_review', 'manager_review', 'hr_review', 'approval_pending'), 'Exit can be approved only while it is under review.');
        $approvedLastWorkingDate = $this->validatedDate(
            $payload['approved_last_working_date'] ?? ($payload['requested_last_working_date'] ?? ''),
            'Approved last working date'
        );
        $noticeStartDate = $this->validatedDate($payload['notice_start_date'] ?? date('Y-m-d'), 'Notice start date');
        if ($approvedLastWorkingDate < $noticeStartDate) {
            throw new \InvalidArgumentException('Approved last working date cannot be earlier than the notice start date.');
        }

        $rehireEligibility = $this->pickValue($payload['rehire_eligibility'] ?? 'review_required', array('eligible','not_eligible','review_required'), 'review_required');
        $rehireNote = $this->nullIfEmpty($payload['rehire_note'] ?? '');
        if ($rehireEligibility === 'not_eligible' && $rehireNote === null) {
            throw new \InvalidArgumentException('A rehire note is required when the employee is marked not eligible for rehire.');
        }

        $now = $this->now();
        $this->updateRows('hrms_exit_records', array(
            'approved_last_working_date' => $approvedLastWorkingDate,
            'notice_start_date' => $noticeStartDate,
            'notice_end_date' => $approvedLastWorkingDate,
            'access_cutoff_at' => $approvedLastWorkingDate . ' 23:59:59',
            'reviewed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'reviewed_at' => $now,
            'rehire_eligibility' => $rehireEligibility,
            'rehire_note' => $rehireNote,
            'updated_at' => $now,
        ), array('id' => $exitId, 'brand_id' => $brandId));

        $this->createDefaultExitChecklist($brandId, $exitId);
        (new ExitOffboardingService())->ensureJourney($brandId, $exitId);
        $machine = new ExitStateMachineService();
        $current = (string) ($exit['status'] ?? '');
        $path = array();
        if ($current === 'submitted') { $path[] = 'manager_review'; $path[] = 'hr_review'; $path[] = 'approval_pending'; }
        elseif ($current === 'under_review' || $current === 'manager_review') { $path[] = 'hr_review'; $path[] = 'approval_pending'; }
        elseif ($current === 'hr_review') { $path[] = 'approval_pending'; }
        $path[] = 'approved';
        // Zoho-style simplified flow: approval confirms the separation terms and
        // immediately activates offboarding. Notice/LWD is data inside Review,
        // not a separate lifecycle stop.
        $path[] = 'offboarding_active';
        foreach ($path as $target) {
            $machine->transition($brandId,$exitId,$actorUserId,$target,'Required reviews and approved notice terms were validated.',array('actor_role'=>'hr'));
        }
        return $this->getExitRecordStrict($brandId, $exitId);
    }

public function rejectExitRecord(int $brandId, int $exitId, int $actorUserId, array $payload): array
    {
        $exit = $this->requireExitRecord($brandId, $exitId);
        $this->assertExitState($exit, array('submitted', 'under_review', 'manager_review', 'hr_review', 'approval_pending'), 'Exit can be rejected only while it is under review.');
        $reason = $this->nullIfEmpty($payload['reason'] ?? ($payload['review_note'] ?? ''));
        if ($reason === null) {
            throw new \InvalidArgumentException('Rejection reason is required.');
        }
        $this->updateRows('hrms_exit_records', array(
            'reviewed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'reviewed_at' => $this->now(),
            'updated_at' => $this->now(),
        ), array('id' => $exitId, 'brand_id' => $brandId));

        (new ExitStateMachineService())->transition($brandId,$exitId,$actorUserId,'rejected',$reason,array('actor_role'=>'hr','visibility'=>'restricted'));

        return $this->getExitRecordStrict($brandId, $exitId);
    }

public function startExitClearance(int $brandId, int $exitId, int $actorUserId, array $payload): array
    {
        $exit = $this->requireExitRecord($brandId, $exitId);
        $this->assertExitState($exit, array('approved', 'notice_period', 'notice_active', 'offboarding_active'), 'Offboarding can start only after the exit is approved.');
        $this->createDefaultExitChecklist($brandId, $exitId);
        (new ExitOffboardingService())->ensureJourney($brandId, $exitId);
        // Kept idempotent for older deep links/API clients. New approvals already
        // enter offboarding_active directly.
        if ((string) ($exit['status'] ?? '') !== 'offboarding_active') {
            (new ExitStateMachineService())->transition($brandId,$exitId,$actorUserId,'offboarding_active','Offboarding workstreams activated.',array('actor_role'=>'hr'));
        }

        return $this->getExitRecordStrict($brandId, $exitId);
    }

public function markExitSettlementPending(int $brandId, int $exitId, int $actorUserId, array $payload): array
    {
        $exit = $this->requireExitRecord($brandId, $exitId);
        $this->assertExitState($exit, array('clearance_pending', 'offboarding_active', 'final_day_review'), 'Final settlement can start only after offboarding is active.');
        $pending = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM hrms_exit_checklist_items
             WHERE brand_id = ? AND exit_record_id = ? AND status NOT IN ('completed','waived')",
            array($brandId, $exitId)
        );
        if ((int) ($pending['total'] ?? 0) > 0) {
            throw new \LogicException('All mandatory clearance tasks must be completed or waived before final settlement.');
        }

        // Optional Finance probe — never invents paid success; standalone worksheet remains usable.
        $integration = (new ExitSettlementIntegrationService())->request($brandId, $exitId, $actorUserId, $payload);
        $sourceMode = !empty($integration['success']) ? 'integrated' : 'standalone';
        (new \App\Services\HRMS\ExitManagement\ExitSettlementService())->ensureWorksheet($brandId, $exitId, $actorUserId, array(
            'source_mode' => $sourceMode,
        ));

        $message = !empty($integration['success'])
            ? 'Finance/Payroll settlement request created.'
            : 'Settlement opened in standalone Exit worksheet. Finance integration remains optional and unavailable.';
        (new ExitStateMachineService())->transition(
            $brandId,
            $exitId,
            $actorUserId,
            'settlement_pending',
            $message,
            array(
                'actor_role' => 'hr',
                'source_module' => !empty($integration['success']) ? 'finance_payroll' : 'exit',
                'source_reference' => (string) ($integration['integration_id'] ?? ''),
            )
        );

        return $this->getExitRecordStrict($brandId, $exitId);
    }

public function markExitClosureReady(int $brandId, int $exitId, int $actorUserId, array $payload = array()): array
    {
        $exit = $this->requireExitRecord($brandId, $exitId);
        $status = (string) ($exit['status'] ?? '');
        $allowed = array(
            'clearance_pending',
            'offboarding_active',
            'final_day_review',
            'settlement_pending',
            'final_settlement_pending',
            'ready_to_exit',
        );
        if ($status === 'closure_ready') {
            throw new \LogicException('Exit case is already Closure Ready.');
        }
        $this->assertExitState($exit, $allowed, 'Case can be marked Closure Ready only after offboarding work has started.');
        (new ExitReadinessService())->assertReady($brandId, $exitId);

        $reason = trim((string) ($payload['reason'] ?? ''));
        if ($reason === '') {
            $reason = 'All Exit completion obligations satisfied. HR marked the case ready for final closure.';
        }

        (new ExitStateMachineService())->transition(
            $brandId,
            $exitId,
            $actorUserId,
            'closure_ready',
            $reason,
            array(
                'actor_role' => 'hr',
                'visibility' => 'internal',
                'source_module' => 'exit',
                'source_reference' => 'mark_closure_ready',
                'expected_version' => (int) ($payload['expected_version'] ?? 0),
                'ip_address' => (string) ($payload['ip_address'] ?? ''),
            )
        );

        return $this->getExitRecordStrict($brandId, $exitId);
    }

public function completeExitRecord(int $brandId, int $exitId, int $actorUserId, array $payload): array
    {
        $initial = $this->requireExitRecord($brandId, $exitId);
        if ((string) ($initial['status'] ?? '') === 'completed') {
            // Network retries after a successful completion are harmless.
            return $initial;
        }
        $directFinalizeStatuses = array(
            'clearance_pending', 'offboarding_active', 'final_day_review',
            'settlement_pending', 'final_settlement_pending', 'ready_to_exit', 'closure_ready'
        );
        if (!in_array((string) ($initial['status'] ?? ''), $directFinalizeStatuses, true)) {
            throw new \LogicException('Exit can be completed only from Finalize after all required readiness gates pass.');
        }

        // The HR user has one final action: Complete Exit. Internally we still create
        // closure_ready as an audit checkpoint immediately before the governed handoff.
        if ((string) ($initial['status'] ?? '') !== 'closure_ready') {
            (new ExitReadinessService())->assertReady($brandId, $exitId);
            (new ExitStateMachineService())->transition(
                $brandId,
                $exitId,
                $actorUserId,
                'closure_ready',
                'Finalize readiness confirmed; proceeding with Complete Exit.',
                array(
                    'actor_role' => 'hr',
                    'visibility' => 'internal',
                    'source_module' => 'exit',
                    'source_reference' => 'complete_exit',
                )
            );
            $initial = $this->requireExitRecord($brandId, $exitId);
        }

        // Serialize Complete Exit for one case without holding an HRMS transaction
        // open while the ERP entitlement cutoff is performed. The named lock is
        // connection-scoped and is automatically released if the request dies.
        $lockName = 'hrms_exit_complete_' . $brandId . '_' . $exitId;
        $lock = $this->fetchOne('SELECT GET_LOCK(?, 5) AS acquired', array($lockName));
        if ((int) ($lock['acquired'] ?? 0) !== 1) {
            throw new \LogicException('Exit completion is already in progress. Reload the case and try again.');
        }

        $accessService = new ExitAccessService();
        $accessApplied = false;
        $hrmsTransactionOpen = false;
        $completed = null;

        try {
            // Re-read after acquiring the completion lock so stale browser requests
            // cannot run a second completion path.
            $exit = $this->requireExitRecord($brandId, $exitId);
            if ((string) ($exit['status'] ?? '') === 'completed') {
                return $exit;
            }
            if (!in_array((string) ($exit['status'] ?? ''), array('closure_ready'), true)) {
                throw new \LogicException('Exit can be completed only from closure ready.');
            }

            // Fresh authoritative readiness / ERP preflight immediately before any
            // irreversible side effect.
            (new ExitReadinessService())->assertReady($brandId, $exitId);

            $now = $this->now();
            $lastWorkingDate = $this->validatedDate(
                $payload['approved_last_working_date'] ?? ($exit['approved_last_working_date'] ?? ($exit['requested_last_working_date'] ?? date('Y-m-d'))),
                'Final last working date'
            );
            $rehireEligibility = $this->pickValue(
                $payload['rehire_eligibility'] ?? ($exit['rehire_eligibility'] ?? 'review_required'),
                array('eligible','not_eligible','review_required'),
                'review_required'
            );
            $rehireNote = $this->nullIfEmpty($payload['rehire_note'] ?? ($exit['rehire_note'] ?? ''));
            if ($rehireEligibility === 'not_eligible' && $rehireNote === null) {
                throw new \InvalidArgumentException('A final rehire note is required when the employee is not eligible for rehire.');
            }

            // ERP cutoff has its own durable evidence and is idempotent. It is done
            // before the HRMS transaction so a process crash can be safely resumed:
            // retry sees the completed access action and continues the HRMS cutover.
            $accessResult = $accessService->applyHrmsCutoff($brandId, $exitId, $actorUserId);
            $accessApplied = !empty($accessResult['success']);

            if (!$this->beginTransaction()) {
                throw new \RuntimeException('Unable to begin the governed Exit completion transaction.');
            }
            $hrmsTransactionOpen = true;

            $lockedExit = $this->fetchOne(
                'SELECT * FROM hrms_exit_records WHERE brand_id=? AND id=? FOR UPDATE',
                array($brandId, $exitId)
            );
            if (empty($lockedExit)) {
                throw new \InvalidArgumentException('Exit case was not found.');
            }
            if ((string) ($lockedExit['status'] ?? '') === 'completed') {
                if (!$this->commitTransaction()) {
                    throw new \RuntimeException('Unable to finalize the Exit completion transaction.');
                }
                $hrmsTransactionOpen = false;
                return $this->getExitRecordStrict($brandId, $exitId);
            }
            if (!in_array((string) ($lockedExit['status'] ?? ''), array('closure_ready'), true)) {
                throw new \LogicException('Exit case changed while completion was starting. Reload and try again.');
            }

            // Access cutoff is now durable/idempotent. Re-evaluate once more while
            // the case row is locked; preflight accepts the completed cutoff evidence.
            (new ExitReadinessService())->assertReady($brandId, $exitId);

            // Employee Master handoff joins THIS HRMS transaction. If any later
            // authoritative HRMS write fails, employee lifecycle + assignment changes
            // roll back together with the Exit status/checklist changes.
            $handoff = (new ExitEmployeeHandoffService())->completeExit(
                $brandId,
                (int) ($lockedExit['user_id'] ?? 0),
                $actorUserId,
                (string) $lastWorkingDate,
                $exitId,
                (string) ($lockedExit['exit_type'] ?? 'resignation'),
                false
            );
            if (empty($handoff['success'])) {
                throw new \RuntimeException((string) ($handoff['message'] ?? 'Employee Master Exit handoff failed.'));
            }

            foreach (array('hrms_access_cutoff','exit_closure_confirmation') as $systemTaskKey) {
                if (!$this->executeStatement(
                    "UPDATE hrms_exit_checklist_items SET status='completed',completed_by_user_id=?,completed_at=?,notes=?,updated_at=?
                     WHERE brand_id=? AND exit_record_id=? AND item_key=?",
                    array($actorUserId > 0 ? $actorUserId : null, $now, 'Completed by the governed Exit closure orchestration.', $now, $brandId, $exitId, $systemTaskKey)
                )) {
                    throw new \RuntimeException('Unable to finalize the system-controlled Exit checklist.');
                }
            }

            if (!$this->updateRows('hrms_exit_records', array(
                'approved_last_working_date' => $lastWorkingDate,
                'rehire_eligibility' => $rehireEligibility,
                'rehire_note' => $rehireNote,
                'updated_at' => $now,
            ), array('id' => $exitId, 'brand_id' => $brandId))) {
                throw new \RuntimeException('Unable to persist the final Exit completion details.');
            }

            // Join the same HRMS transaction and defer notifications until AFTER the
            // outer commit so rolled-back completion attempts never emit "completed".
            (new ExitStateMachineService())->transition(
                $brandId,
                $exitId,
                $actorUserId,
                'completed',
                'All mandatory closure gates passed and governed handoffs completed.',
                array(
                    'actor_role' => 'hr',
                    'visibility' => 'restricted',
                    'skip_readiness_check' => true,
                    'manage_transaction' => false,
                    'defer_notifications' => true,
                )
            );

            if (!$this->commitTransaction()) {
                throw new \RuntimeException('Unable to commit the governed Exit completion transaction.');
            }
            $hrmsTransactionOpen = false;
            $completed = $this->getExitRecordStrict($brandId, $exitId);
        } catch (\Throwable $e) {
            if ($hrmsTransactionOpen) {
                $this->rollbackTransaction();
                $hrmsTransactionOpen = false;
            }

            // If the ERP cutoff succeeded but the authoritative HRMS transaction did
            // not commit, restore the HRMS grant. A hard process crash is recovered by
            // retry instead: the durable completed cutoff action is idempotently reused.
            $compensationFailure = null;
            if ($accessApplied) {
                $current = $this->fetchOne(
                    'SELECT status FROM hrms_exit_records WHERE brand_id=? AND id=? LIMIT 1',
                    array($brandId, $exitId)
                );
                if ((string) ($current['status'] ?? '') !== 'completed') {
                    try {
                        $accessService->compensateHrmsCutoff(
                            $brandId,
                            $exitId,
                            $actorUserId,
                            'HRMS completion transaction failed; ERP HRMS access was restored automatically.'
                        );
                    } catch (\Throwable $compensationError) {
                        $compensationFailure = $compensationError;
                        log_message(
                            'error',
                            'Exit HRMS-access compensation failed for case ' . $exitId . ': ' . $compensationError->getMessage()
                        );
                    }
                }
            }
            if ($compensationFailure instanceof \Throwable) {
                throw new \RuntimeException(
                    'Exit completion failed and HRMS access could not be restored automatically. Administrator intervention is required before retrying. Original error: '
                    . $e->getMessage()
                    . ' Compensation error: '
                    . $compensationFailure->getMessage(),
                    0,
                    $e
                );
            }
            throw $e;
        } finally {
            try {
                $this->fetchOne('SELECT RELEASE_LOCK(?) AS released', array($lockName));
            } catch (\Throwable $releaseError) {
                log_message('error', 'Unable to release Exit completion lock for case ' . $exitId . ': ' . $releaseError->getMessage());
            }
        }

        // Legacy tasks/workstreams and notifications are projections/side effects.
        // They must never turn a successfully committed employment separation back
        // into an API failure.
        try {
            $offboarding = new ExitOffboardingService();
            $offboarding->syncLegacyTasks($brandId, $exitId);
            $offboarding->refreshProjection($brandId, $exitId);
        } catch (\Throwable $projectionError) {
            log_message('error', 'Post-completion Exit projection sync failed for case ' . $exitId . ': ' . $projectionError->getMessage());
        }
        try {
            (new ExitNotificationService())->queueForTransition($brandId, $exitId, 'completed', $actorUserId);
        } catch (\Throwable $notifyError) {
            log_message('error', 'Post-completion Exit notification queue failed for case ' . $exitId . ': ' . $notifyError->getMessage());
        }

        return is_array($completed) ? $completed : $this->getExitRecordStrict($brandId, $exitId);
    }

public function getChecklistItemById(int $brandId, int $itemId): array
    {
        if ($itemId <= 0) {
            return array();
        }
        $row = $this->fetchOne(
            "SELECT * FROM hrms_exit_checklist_items WHERE brand_id = ? AND id = ? LIMIT 1",
            array($brandId, $itemId)
        );
        return is_array($row) ? $row : array();
    }

public function updateExitChecklistItem(int $brandId, int $itemId, int $actorUserId, array $payload): array
    {
        if ($itemId <= 0) {
            throw new \InvalidArgumentException('Checklist item is required.');
        }

        $item = $this->fetchOne(
            "SELECT * FROM hrms_exit_checklist_items WHERE brand_id = ? AND id = ? LIMIT 1",
            array($brandId, $itemId)
        );
        if (empty($item)) {
            throw new \InvalidArgumentException('Checklist item was not found.');
        }
        if (in_array((string) ($item['item_key'] ?? ''), array('hrms_access_cutoff','exit_closure_confirmation'), true)) {
            throw new \LogicException('This system-controlled closure task cannot be updated manually.');
        }
        $exit = $this->requireExitRecord($brandId, (int) ($item['exit_record_id'] ?? 0));
        $this->assertExitState($exit, array('clearance_pending', 'offboarding_active', 'final_day_review', 'settlement_pending', 'final_settlement_pending'), 'Clearance tasks can be updated only while offboarding is active.');

        $status = $this->pickValue($payload['status'] ?? 'completed', array('pending','in_progress','completed'), 'completed');
        if ($status === 'completed') {
            $this->assertChecklistDomainReadyForCompletion(
                $brandId,
                (int) ($item['exit_record_id'] ?? 0),
                (string) ($item['item_key'] ?? ''),
                (string) ($item['item_title'] ?? 'Checklist item')
            );
        }
        $now = $this->now();
        $this->updateRows('hrms_exit_checklist_items', array(
            'status' => $status,
            'completed_by_user_id' => $status === 'completed' ? ($actorUserId > 0 ? $actorUserId : null) : null,
            'completed_at' => $status === 'completed' ? $now : null,
            'notes' => $this->nullIfEmpty($payload['notes'] ?? ($item['notes'] ?? '')),
            'updated_at' => $now,
        ), array('id' => $itemId, 'brand_id' => $brandId));

        (new ExitOffboardingService())->syncLegacyTasks($brandId, (int) ($item['exit_record_id'] ?? 0));

        return $this->getExitRecordStrict($brandId, (int) ($item['exit_record_id'] ?? 0));
    }

    /**
     * Prevents marking domain-linked checklist items complete while the authoritative
     * readiness domain remains unsatisfied. Existing completed rows are left intact
     * until the operator completes the proper domain UI (no silent backfill).
     */
    private function assertChecklistDomainReadyForCompletion(int $brandId, int $exitId, string $itemKey, string $itemTitle): void
    {
        $readiness = new ExitReadinessService();
        $map = $readiness->checklistDomainMap();
        if ($itemKey === '' || !isset($map[$itemKey])) {
            return;
        }
        if ($readiness->isChecklistDomainSatisfied($brandId, $exitId, $itemKey)) {
            return;
        }
        $action = $readiness->checklistDomainAction($itemKey);
        $hint = !empty($action['action']) ? $action['action'] : 'Complete the related readiness domain first.';
        throw new \LogicException(
            'Cannot mark "' . $itemTitle . '" complete while its readiness domain is still incomplete. ' . $hint
        );
    }

public function getExitChecklist(int $brandId, int $exitId): array
    {
        if ($exitId <= 0) {
            return array();
        }

        return $this->fetchAll(
            "SELECT * FROM hrms_exit_checklist_items WHERE brand_id = ? AND exit_record_id = ? ORDER BY id ASC",
            array($brandId, $exitId)
        );
    }

public function getLookups(int $brandId): array
    {
        return array(
            'employees' => $this->fetchAll(
                "SELECT id, display_name, employee_code, work_email, department_id
                 FROM hrms_users
                 WHERE brand_id = ? AND user_type = 'employee' AND status = 'active'
                 ORDER BY display_name ASC LIMIT 500",
                array($brandId)
            ),
        );
    }

    /**
     * Write Exit workflow history to the retained shared lifecycle ledger.
     * The historical table name remains for data compatibility; Exit is the
     * canonical owner for exit_record entries after the cutover.
     */
    public function createTimeline(int $brandId, string $entityType, int $entityId, string $actionKey, string $title, string $description, int $actorUserId = 0): bool
    {
        if ($brandId <= 0 || $entityType === '' || $entityId <= 0 || $actionKey === '') {
            return false;
        }
        if (!$this->tableExists('hrms_talent_activity_timeline')) {
            return true;
        }
        return $this->insertRow('hrms_talent_activity_timeline', array(
            'brand_id' => $brandId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action_key' => $actionKey,
            'title' => $title,
            'description' => $description,
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $this->now(),
        )) > 0;
    }

public function getDepartmentTaskCases(int $brandId, int $actorUserId, int $departmentId): array
    {
        if (!$this->columnExists('hrms_exit_checklist_items', 'assigned_to_user_id')
            || !$this->columnExists('hrms_exit_checklist_items', 'assigned_department_id')) {
            return array();
        }
        $rows = $this->fetchAll(
            "SELECT e.id, e.user_id,
                    u.display_name AS employee_name, u.employee_code, u.department_id,
                    d.department_name, des.designation_name
             FROM hrms_exit_records e
             LEFT JOIN hrms_users u ON u.id = e.user_id AND u.brand_id = e.brand_id
             LEFT JOIN hrms_departments d ON d.id = u.department_id AND d.brand_id = e.brand_id
             LEFT JOIN hrms_designations des ON des.id = u.designation_id AND des.brand_id = e.brand_id
             WHERE e.brand_id = ?
               AND COALESCE(e.confidentiality,'standard') = 'standard'
               AND (
                   EXISTS (
                       SELECT 1 FROM hrms_exit_checklist_items ci
                       WHERE ci.exit_record_id = e.id AND ci.brand_id = e.brand_id
                         AND (ci.assigned_to_user_id = ? OR (ci.assigned_to_user_id IS NULL AND ci.assigned_department_id = ?))
                   )
                   OR EXISTS (
                       SELECT 1 FROM hrms_exit_knowledge_transfer_items kt
                       WHERE kt.brand_id = e.brand_id AND kt.exit_record_id = e.id AND kt.recipient_user_id = ?
                   )
               )
             ORDER BY COALESCE(e.updated_at, e.created_at) DESC
             LIMIT 200",
            array($brandId, $actorUserId, $departmentId, $actorUserId)
        );
        foreach ($rows as &$row) {
            $row['checklist'] = $this->getDepartmentChecklist($brandId, (int) $row['id'], $actorUserId, $departmentId);
            $row['total_items'] = count($row['checklist']);
            $completed = 0;
            foreach ($row['checklist'] as $item) {
                if (in_array((string) ($item['status'] ?? ''), array('completed','waived'), true)) { $completed++; }
            }
            $row['completed_items'] = $completed;
            $row['progress_percent'] = $this->exitProgressPercent($row);
        }
        unset($row);
        return $rows;
    }

public function canManageDepartmentTask(int $brandId, int $itemId, int $actorUserId, int $departmentId): bool
    {
        if ($itemId <= 0
            || !$this->columnExists('hrms_exit_checklist_items', 'assigned_to_user_id')
            || !$this->columnExists('hrms_exit_checklist_items', 'assigned_department_id')) {
            return false;
        }
        $row = $this->fetchOne(
            "SELECT id FROM hrms_exit_checklist_items
             WHERE brand_id = ? AND id = ?
               AND (assigned_to_user_id = ? OR (assigned_to_user_id IS NULL AND assigned_department_id = ?))
             LIMIT 1",
            array($brandId, $itemId, $actorUserId, $departmentId)
        );
        return !empty($row);
    }

public function canManageNormalizedTask(int $brandId,int $taskId,int $actorUserId,int $departmentId): bool
    {
        $row=$this->fetchOne("SELECT id FROM hrms_exit_tasks WHERE brand_id=? AND id=? AND (owner_user_id=? OR (owner_user_id IS NULL AND owner_department_id=?)) LIMIT 1",array($brandId,$taskId,$actorUserId,$departmentId));
        return !empty($row);
    }

private function getDepartmentChecklist(int $brandId, int $exitId, int $actorUserId, int $departmentId): array
    {
        return $this->fetchAll(
            "SELECT checklist.id, checklist.exit_record_id, checklist.item_key, checklist.item_title, checklist.item_type,
                    checklist.status, checklist.notes, checklist.due_date, checklist.assigned_to_user_id,
                    checklist.assigned_department_id, checklist.completed_at,
                    normalized.id AS normalized_task_id, normalized.status AS normalized_status,
                    normalized.is_mandatory, normalized.evidence_required, normalized.due_at AS normalized_due_at,
                    (SELECT waiver.id FROM hrms_exit_task_waivers waiver
                     WHERE waiver.brand_id=checklist.brand_id AND waiver.exit_record_id=checklist.exit_record_id
                       AND waiver.task_id=normalized.id
                     ORDER BY waiver.id DESC LIMIT 1) AS waiver_id,
                    (SELECT waiver.status FROM hrms_exit_task_waivers waiver
                     WHERE waiver.brand_id=checklist.brand_id AND waiver.exit_record_id=checklist.exit_record_id
                       AND waiver.task_id=normalized.id
                     ORDER BY waiver.id DESC LIMIT 1) AS waiver_status
             FROM hrms_exit_checklist_items checklist
             LEFT JOIN hrms_exit_tasks normalized ON normalized.brand_id=checklist.brand_id
                  AND normalized.exit_record_id=checklist.exit_record_id
                  AND normalized.legacy_checklist_item_id=checklist.id
             WHERE checklist.brand_id = ? AND checklist.exit_record_id = ?
               AND (checklist.assigned_to_user_id = ? OR (checklist.assigned_to_user_id IS NULL AND checklist.assigned_department_id = ?))
             ORDER BY COALESCE(checklist.due_date,DATE(normalized.due_at)),checklist.id ASC",
            array($brandId, $exitId, $actorUserId, $departmentId)
        );
    }

private function createDefaultExitChecklist(int $brandId, int $exitId): void
    {
        if ($exitId <= 0) {
            return;
        }

        $exitRecord = $this->fetchOne(
            'SELECT * FROM hrms_exit_records WHERE brand_id = ? AND id = ? LIMIT 1',
            array($brandId, $exitId)
        );

        $this->exitChecklistModel()->ensureChecklistRows($brandId, $exitId, $exitRecord ?: array('id' => $exitId, 'brand_id' => $brandId));
    }

private function requireExitRecord(int $brandId, int $exitId): array
    {
        if ($exitId <= 0) {
            throw new \InvalidArgumentException('Exit record ID is missing.');
        }

        $row = $this->fetchOne(
            "SELECT * FROM hrms_exit_records WHERE brand_id = ? AND id = ? LIMIT 1",
            array($brandId, $exitId)
        );

        if (empty($row)) {
            throw new \InvalidArgumentException('Exit record was not found.');
        }

        return $row;
    }

private function assertExitState(array $exit, array $allowedStates, string $message): void
    {
        if (!in_array((string) ($exit['status'] ?? ''), $allowedStates, true)) {
            throw new \LogicException($message);
        }
    }

private function getExitRecordStrict(int $brandId, int $exitId): array
    {
        $row = $this->getExitById($brandId, $exitId);
        return !empty($row) ? $row : $this->requireExitRecord($brandId, $exitId);
    }

private function exitProgressPercent(array $row): int
    {
        $total = (int) ($row['total_items'] ?? 0);
        $completed = (int) ($row['completed_items'] ?? 0);
        if ($total <= 0) {
            return 0;
        }

        return (int) round(($completed / $total) * 100);
    }

private function columnExists(string $table, string $column): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?",
            array($table, $column)
        );

        return (int) ($row['total'] ?? 0) > 0;
    }

    private function tableExists(string $table): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?",
            array($table)
        );
        return (int) ($row['total'] ?? 0) > 0;
    }

private function validatedDate($value, string $label): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            throw new \InvalidArgumentException($label . ' is required.');
        }
        $date = \DateTime::createFromFormat('Y-m-d', $value);
        $errors = \DateTime::getLastErrors();
        if (!$date || ($errors !== false && (((int) ($errors['warning_count'] ?? 0)) > 0 || ((int) ($errors['error_count'] ?? 0)) > 0))) {
            throw new \InvalidArgumentException($label . ' must use YYYY-MM-DD format.');
        }
        return $date->format('Y-m-d');
    }

private function pickValue($value, array $allowed, string $fallback): string
    {
        $value = $this->safeString($value);
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

private function normalizeExitType($value): string
    {
        $value = strtolower(trim((string) $value));
        $aliases = array('contract_end'=>'contract_completion','internship_end'=>'internship_completion');
        if (isset($aliases[$value])) { $value = $aliases[$value]; }
        $allowed = array(
            'resignation','management_separation','termination','mutual_separation','retirement',
            'contract_completion','internship_completion','absconding','death_in_service','administrative_correction','redundancy'
        );
        if (!in_array($value, $allowed, true)) {
            throw new \InvalidArgumentException('Select a supported Exit case type.');
        }
        return $value;
    }

private function separationOutcome(string $exitType): ?string
    {
        $map = array(
            'resignation'=>'resigned','management_separation'=>'terminated','termination'=>'terminated',
            'mutual_separation'=>'mutually_separated','retirement'=>'retired',
            'contract_completion'=>'contract_completed','internship_completion'=>'internship_completed',
            'absconding'=>'separated_absconding','death_in_service'=>'deceased','redundancy'=>'terminated',
            'administrative_correction'=>'separated',
        );
        return isset($map[$exitType]) ? $map[$exitType] : null;
    }

private function defaultConfidentiality(string $exitType): string
    {
        if (in_array($exitType, array('termination','absconding','death_in_service','administrative_correction'), true)) {
            return 'highly_restricted';
        }
        if (in_array($exitType,array('management_separation','mutual_separation','redundancy'),true)) { return 'restricted'; }
        return 'standard';
    }

private function exitChecklistModel(): HRMSExitChecklistModel
    {
        return new HRMSExitChecklistModel();
    }
}
