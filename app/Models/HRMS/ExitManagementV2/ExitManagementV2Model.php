<?php

namespace App\Models\HRMS\ExitManagementV2;

use App\Models\HRMS\HRMSBaseModel;

/**
 * Exit Management V2 persistence model.
 *
 * V2 deliberately avoids the V1 workflow/state-machine tables. The lifecycle is
 * small and real: draft -> submitted -> offboarding -> completed, with exception
 * states such as rejected/on_hold/cancelled handled separately.
 *
 * PHP 7.4 compatible.
 */
class ExitManagementV2Model extends HRMSBaseModel
{
    private const ACTIVE_STATUSES = array('draft', 'submitted', 'offboarding', 'on_hold', 'withdrawal_pending');
    private const EXIT_TYPES = array('resignation', 'termination', 'retirement', 'contract_end', 'other');
    private const TASK_STATUSES = array('pending', 'in_progress', 'completed', 'blocked', 'skipped');
    private const WITHDRAWAL_REQUESTABLE = array('offboarding', 'on_hold');

    public function listCases($brandId, array $filters = array()): array
    {
        $where = 'c.brand_id = ?';
        $params = array($brandId);

        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        if ($status !== '' && in_array($status, array('draft','submitted','offboarding','completed','rejected','withdrawn','cancelled','on_hold','withdrawal_pending'), true)) {
            $where .= ' AND c.status = ?';
            $params[] = $status;
        }

        $employeeId = (int) ($filters['employee_id'] ?? 0);
        if ($employeeId > 0) {
            $where .= ' AND c.employee_id = ?';
            $params[] = $employeeId;
        }

        $query = trim((string) ($filters['q'] ?? $filters['search'] ?? ''));
        if ($query !== '') {
            $like = '%' . $query . '%';
            $where .= ' AND (u.display_name LIKE ? OR u.employee_code LIKE ? OR c.case_number LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $limit = $this->safeLimit($filters['limit'] ?? 100, 100, 250);

        $sql = "SELECT c.*,
                       u.display_name AS employee_name,
                       u.employee_code,
                       u.work_email,
                       u.status AS employee_status,
                       u.employment_stage,
                       d.department_name,
                       des.designation_name,
                       manager.display_name AS manager_name,
                       owner.display_name AS hr_owner_name,
                       COALESCE(task_stats.total_tasks,0) AS total_tasks,
                       COALESCE(task_stats.completed_tasks,0) AS completed_tasks,
                       COALESCE(task_stats.required_tasks,0) AS required_tasks,
                       COALESCE(task_stats.required_complete,0) AS required_complete,
                       COALESCE(task_stats.blocked_tasks,0) AS blocked_tasks
                FROM hrms_exit_v2_cases c
                INNER JOIN hrms_users u ON u.id = c.employee_id AND u.brand_id = c.brand_id
                LEFT JOIN hrms_departments d ON d.id = u.department_id AND d.brand_id = c.brand_id
                LEFT JOIN hrms_designations des ON des.id = u.designation_id AND des.brand_id = c.brand_id
                LEFT JOIN hrms_users manager ON manager.id = c.manager_employee_id AND manager.brand_id = c.brand_id
                LEFT JOIN hrms_users owner ON owner.id = c.hr_owner_employee_id AND owner.brand_id = c.brand_id
                LEFT JOIN (
                    SELECT exit_case_id,
                           COUNT(*) AS total_tasks,
                           SUM(CASE WHEN status IN ('completed','skipped') THEN 1 ELSE 0 END) AS completed_tasks,
                           SUM(CASE WHEN is_required=1 THEN 1 ELSE 0 END) AS required_tasks,
                           SUM(CASE WHEN is_required=1 AND status IN ('completed','skipped') THEN 1 ELSE 0 END) AS required_complete,
                           SUM(CASE WHEN status='blocked' THEN 1 ELSE 0 END) AS blocked_tasks
                    FROM hrms_exit_v2_tasks
                    WHERE brand_id = ?
                    GROUP BY exit_case_id
                ) task_stats ON task_stats.exit_case_id = c.id
                WHERE {$where}
                ORDER BY FIELD(c.status,'withdrawal_pending','submitted','offboarding','on_hold','draft','completed','rejected','cancelled','withdrawn'),
                         COALESCE(c.updated_at,c.created_at) DESC
                LIMIT {$limit}";

        array_unshift($params, $brandId);
        $rows = $this->fetchAll($sql, $params);
        foreach ($rows as &$row) {
            $row['display_stage'] = $this->displayStage($row);
            $row['progress'] = $this->progressFromRow($row);
        }
        unset($row);
        return $rows;
    }

    /** HR-only Employee Master exit chronology; settlement figures remain in Exit Management. */
    public function getEmployeeExitHistory($brandId, int $employeeId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0) { return array(); }
        return $this->fetchAll(
            "SELECT id,case_number,exit_type,status,confirmed_last_working_date,approved_at,completed_at,created_at
             FROM hrms_exit_v2_cases WHERE brand_id=? AND employee_id=?
             ORDER BY created_at DESC,id DESC LIMIT 30",
            array($brandId,$employeeId)
        );
    }

    public function getCase($brandId, int $caseId, bool $withDetails = true): array
    {
        if ($caseId <= 0) {
            return array();
        }

        $row = $this->fetchOne(
            "SELECT c.*,
                    u.display_name AS employee_name,u.employee_code,u.work_email,u.mobile,
                    u.status AS employee_status,u.employment_stage,u.joining_date,u.exit_date,
                    d.department_name,des.designation_name,
                    manager.display_name AS manager_name,
                    owner.display_name AS hr_owner_name
             FROM hrms_exit_v2_cases c
             INNER JOIN hrms_users u ON u.id=c.employee_id AND u.brand_id=c.brand_id
             LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=c.brand_id
             LEFT JOIN hrms_designations des ON des.id=u.designation_id AND des.brand_id=c.brand_id
             LEFT JOIN hrms_users manager ON manager.id=c.manager_employee_id AND manager.brand_id=c.brand_id
             LEFT JOIN hrms_users owner ON owner.id=c.hr_owner_employee_id AND owner.brand_id=c.brand_id
             WHERE c.brand_id=? AND c.id=? LIMIT 1",
            array($brandId, $caseId)
        );
        if (empty($row)) {
            return array();
        }

        $row['display_stage'] = $this->displayStage($row);
        if ($withDetails) {
            $row['tasks'] = $this->getTasks($brandId, $caseId);
            $evidence = $this->fetchAll('SELECT id, task_id, original_name, mime_type, byte_size, uploaded_at FROM hrms_exit_v2_task_evidence WHERE brand_id=? AND exit_case_id=? ORDER BY id DESC', array($brandId, $caseId));
            $byTask = array();
            foreach ($evidence as $item) { $byTask[(int) $item['task_id']][] = $item; }
            foreach ($row['tasks'] as &$task) { $task['evidence'] = $byTask[(int) $task['id']] ?? array(); }
            unset($task);
            $row['approvals'] = $this->getApprovals($brandId, $caseId);
            $row['activity'] = $this->getActivity($brandId, $caseId);
            $row['progress'] = $this->calculateProgress($row['tasks']);
            try {
                $row['settlement'] = (new \App\Services\HRMS\ExitManagementV2\ExitSettlementV2Service($this))->getBundle($brandId, $caseId);
            } catch (\Throwable $e) {
                $row['settlement'] = array('available' => false, 'message' => $e->getMessage());
            }
            $row['excludes_from_payroll'] = \App\Services\HRMS\ExitManagementV2\ExitPayrollEligibility::caseExcludesFromPayroll($row);
        }
        if ($withDetails) {
            $row['source_request'] = $this->getSourceRequest($brandId, $caseId);
            $row['source_er_case'] = $this->getSourceErCase($brandId, $caseId);
        }
        return $row;
    }

    /**
     * Safe summary of the Employee Relations case that referred this Exit (no confidential ER content).
     */
    public function getSourceErCase($brandId, int $caseId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $caseId <= 0) {
            return array();
        }
        try {
            $row = $this->fetchOne(
                "SELECT id, case_number, status, category_code, priority, title
                 FROM hrms_er_v2_cases
                 WHERE brand_id=? AND linked_exit_v2_id=?
                 ORDER BY id DESC LIMIT 1",
                array($brandId, $caseId)
            );
        } catch (\Throwable $e) {
            return array();
        }
        if (empty($row)) {
            return array();
        }
        // Explicit safe payload — never include investigation/resolution/notes.
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'case_number' => (string) ($row['case_number'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'source_type' => 'employee_relations',
        );
    }

    /**
     * Return the resignation Request that fed this V2 case, if any.
     */
    public function getSourceRequest($brandId, int $caseId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $caseId <= 0) {
            return array();
        }

        $row = $this->fetchOne(
            "SELECT r.id,r.request_code,r.title,r.description,r.from_date,r.to_date,r.request_payload,
                    r.status,r.created_at,r.reviewed_at,r.admin_note,r.linked_module,r.linked_record_id,
                    requester.display_name AS requester_name
             FROM hrms_requests r
             LEFT JOIN hrms_users requester ON requester.id=r.user_id AND requester.brand_id=r.brand_id
             WHERE r.brand_id=? AND r.request_type='exit_request'
               AND r.linked_module='exit_management_v2' AND r.linked_record_id=?
             ORDER BY r.id DESC LIMIT 1",
            array($brandId, $caseId)
        );
        if (empty($row)) {
            return array();
        }
        $row['payload'] = $this->decodeRequestPayload($row['request_payload'] ?? null);
        unset($row['request_payload']);
        return $row;
    }

    /**
     * Convert an employee resignation Request into a submitted V2 Exit case.
     * The Request remains the intake/audit record; V2 owns the separation workflow.
     * Idempotent when the Request is already linked to Exit Management V2.
     */
    public function createSubmittedFromRequest($brandId, int $requestId, int $actorUserId, string $note = ''): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $requestId <= 0 || $actorUserId <= 0) {
            throw new \InvalidArgumentException('Invalid Exit request intake context.');
        }

        $this->beginTransaction();
        try {
            $request = $this->fetchOne(
                "SELECT * FROM hrms_requests WHERE brand_id=? AND id=? LIMIT 1 FOR UPDATE",
                array($brandId, $requestId)
            );
            if (empty($request)) {
                throw new \InvalidArgumentException('Exit request was not found.');
            }
            if ((string) ($request['request_type'] ?? '') !== 'exit_request') {
                throw new \InvalidArgumentException('Only Exit / Resignation requests can be taken into Exit Management.');
            }

            $linkedModule = (string) ($request['linked_module'] ?? '');
            $linkedId = (int) ($request['linked_record_id'] ?? 0);
            if ($linkedId > 0 && $linkedModule === 'exit_management_v2') {
                $existing = $this->getCase($brandId, $linkedId);
                if (!empty($existing)) {
                    $this->commitTransaction();
                    return array(
                        'idempotent' => true,
                        'request_id' => $requestId,
                        'exit_id' => $linkedId,
                        'case' => $existing,
                    );
                }
            }
            if ($linkedId > 0 && $linkedModule !== '' && $linkedModule !== 'exit_management_v2') {
                throw new \LogicException('This resignation request is already linked to another Exit record.');
            }

            $requestStatus = (string) ($request['status'] ?? '');
            if (!in_array($requestStatus, array('pending','under_intake_review','returned_for_information'), true)) {
                throw new \LogicException('This resignation request cannot be taken into Exit Management from its current status.');
            }
            if ((int) ($request['user_id'] ?? 0) === $actorUserId) {
                throw new \LogicException('You cannot take your own resignation request into Exit Management.');
            }

            $requestPayload = $this->decodeRequestPayload($request['request_payload'] ?? null);
            $employeeId = (int) ($requestPayload['employee_id'] ?? ($request['user_id'] ?? 0));
            if ($employeeId <= 0) {
                $employeeId = (int) ($request['user_id'] ?? 0);
            }

            // Lock the employee while we enforce the one-active-exit rule.
            $employee = $this->fetchOne(
                "SELECT id,status,user_type FROM hrms_users WHERE brand_id=? AND id=? LIMIT 1 FOR UPDATE",
                array($brandId, $employeeId)
            );
            if (empty($employee) || !in_array((string) ($employee['user_type'] ?? ''), array('employee','contractor'), true)) {
                throw new \InvalidArgumentException('Requester does not map to a valid HRMS employee.');
            }
            if ((string) ($employee['status'] ?? '') !== 'active') {
                throw new \LogicException('The employee is not currently active.');
            }

            $active = $this->fetchOne(
                "SELECT id,case_number,status FROM hrms_exit_v2_cases
                 WHERE brand_id=? AND employee_id=? AND status IN ('draft','submitted','offboarding','on_hold')
                 ORDER BY id DESC LIMIT 1",
                array($brandId, $employeeId)
            );
            if (!empty($active['id'])) {
                throw new \LogicException('This employee already has an active Exit V2 case (' . (string) ($active['case_number'] ?? ('#' . $active['id'])) . ').');
            }

            $requestedLwd = trim((string) ($requestPayload['requested_last_working_date'] ?? ($request['to_date'] ?? ($request['from_date'] ?? ''))));
            if ($requestedLwd === '') {
                throw new \InvalidArgumentException('Requested last working day is required before this request can enter Exit Management.');
            }
            $reason = trim((string) ($request['description'] ?? ''));
            if ($reason === '') {
                $reason = trim((string) ($requestPayload['reason'] ?? ($request['title'] ?? 'Resignation request')));
            }
            $exitType = trim((string) ($requestPayload['exit_type'] ?? 'resignation'));

            $case = $this->createCase($brandId, $actorUserId, array(
                'employee_id' => $employeeId,
                'exit_type' => $exitType !== '' ? $exitType : 'resignation',
                'reason_text' => $reason,
                'requested_last_working_date' => $requestedLwd,
                'replacement_required' => 0,
                'hr_owner_employee_id' => $actorUserId,
            ));
            $caseId = (int) ($case['id'] ?? 0);
            if ($caseId <= 0) {
                throw new \RuntimeException('Unable to create Exit Management V2 case from this request.');
            }

            $case = $this->submitCase($brandId, $caseId, $actorUserId, array(
                'reason_text' => $reason,
                'requested_last_working_date' => $requestedLwd,
            ));

            $now = $this->now();
            $this->updateRows('hrms_requests', array(
                'status' => 'converted_to_exit',
                'reviewed_by_user_id' => $actorUserId,
                'reviewed_at' => $now,
                'admin_note' => trim($note) !== '' ? trim($note) : null,
                'linked_module' => 'exit_management_v2',
                'linked_record_id' => $caseId,
                'updated_at' => $now,
            ), array('id' => $requestId, 'brand_id' => $brandId));

            $this->recordActivity(
                $brandId,
                $caseId,
                $actorUserId,
                'exit_v2.created_from_request',
                'Exit created from employee request',
                'Resignation request ' . ((string) ($request['request_code'] ?? ('#' . $requestId))) . ' was taken into Exit Management V2.',
                array(
                    'source_request_id' => $requestId,
                    'request_code' => (string) ($request['request_code'] ?? ''),
                    'submitted_at' => (string) ($request['created_at'] ?? ''),
                )
            );

            $this->commitTransaction();
            $case = $this->getCase($brandId, $caseId);
            return array(
                'idempotent' => false,
                'request_id' => $requestId,
                'exit_id' => $caseId,
                'case' => $case,
            );
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw $e;
        }
    }

    public function employeeLookups($brandId, string $search = '', int $limit = 50): array
    {
        $where = "u.brand_id=? AND u.user_type IN ('employee','contractor') AND u.status='active'
                  AND NOT EXISTS (
                      SELECT 1 FROM hrms_exit_v2_cases active_exit
                      WHERE active_exit.brand_id=u.brand_id AND active_exit.employee_id=u.id
                        AND active_exit.status IN ('draft','submitted','offboarding','on_hold')
                  )";
        $params = array($brandId);
        $search = trim($search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where .= ' AND (u.display_name LIKE ? OR u.employee_code LIKE ? OR u.work_email LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $limit = $this->safeLimit($limit, 50, 100);
        return $this->fetchAll(
            "SELECT u.id,u.display_name,u.employee_code,u.work_email,u.department_id,u.designation_id,
                    d.department_name,des.designation_name
             FROM hrms_users u
             LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id
             LEFT JOIN hrms_designations des ON des.id=u.designation_id AND des.brand_id=u.brand_id
             WHERE {$where}
             ORDER BY u.display_name ASC
             LIMIT {$limit}",
            $params
        );
    }

    public function createCase($brandId, int $actorUserId, array $payload): array
    {
        $employeeId = (int) ($payload['employee_id'] ?? $payload['user_id'] ?? 0);
        if ($employeeId <= 0) {
            throw new \InvalidArgumentException('Employee is required.');
        }
        $employee = $this->fetchOne(
            "SELECT id,status,user_type FROM hrms_users
             WHERE brand_id=? AND id=? AND user_type IN ('employee','contractor') LIMIT 1",
            array($brandId, $employeeId)
        );
        if (empty($employee) || (string) ($employee['status'] ?? '') !== 'active') {
            throw new \InvalidArgumentException('An active employee is required.');
        }

        $existing = $this->fetchOne(
            "SELECT id FROM hrms_exit_v2_cases
             WHERE brand_id=? AND employee_id=? AND status IN ('draft','submitted','offboarding','on_hold') LIMIT 1",
            array($brandId, $employeeId)
        );
        if (!empty($existing)) {
            throw new \LogicException('This employee already has an active Exit V2 case.');
        }

        $exitType = $this->normalizeExitType($payload['exit_type'] ?? 'resignation');
        $requestedLwd = $this->optionalDate($payload['requested_last_working_date'] ?? $payload['last_working_date'] ?? '', 'Requested last working date');
        $reasonText = $this->nullIfEmpty($payload['reason_text'] ?? $payload['reason'] ?? '');
        $managerEmployeeId = $this->nullablePositiveInt($payload['manager_employee_id'] ?? 0);
        if ($managerEmployeeId === null) {
            $managerEmployeeId = $this->inferManagerEmployeeId($brandId, $employeeId);
        }

        $id = $this->insertRow('hrms_exit_v2_cases', array(
            'brand_id' => $brandId,
            'employee_id' => $employeeId,
            'exit_type' => $exitType,
            'reason_code' => $this->nullIfEmpty($payload['reason_code'] ?? ''),
            'reason_text' => $reasonText,
            'requested_last_working_date' => $requestedLwd,
            'replacement_required' => !empty($payload['replacement_required']) ? 1 : 0,
            'manager_employee_id' => $managerEmployeeId,
            'hr_owner_employee_id' => $this->nullablePositiveInt($payload['hr_owner_employee_id'] ?? $actorUserId),
            'status' => 'draft',
            'version_no' => 1,
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ));
        if ($id <= 0) {
            throw new \RuntimeException('Unable to create the Exit V2 case.');
        }

        $this->updateRows('hrms_exit_v2_cases', array(
            'case_number' => 'EXV2-' . date('Y') . '-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT),
            'updated_at' => $this->now(),
        ), array('id' => $id, 'brand_id' => $brandId));
        $this->recordActivity($brandId, $id, $actorUserId, 'exit_v2.created', 'Exit case created', 'A new Exit Management V2 case was created.', array('exit_type' => $exitType));
        return $this->getCase($brandId, $id);
    }

    public function submitCase($brandId, int $caseId, int $actorUserId, array $payload = array()): array
    {
        $case = $this->requireCase($brandId, $caseId);
        if ((string) $case['status'] !== 'draft') {
            throw new \LogicException('Only a draft Exit V2 case can be submitted.');
        }

        $reason = $this->nullIfEmpty($payload['reason_text'] ?? $payload['reason'] ?? ($case['reason_text'] ?? ''));
        $requestedLwd = $this->optionalDate(
            $payload['requested_last_working_date'] ?? ($case['requested_last_working_date'] ?? ''),
            'Requested last working date'
        );
        if ($reason === null) {
            throw new \InvalidArgumentException('Exit reason is required before submission.');
        }
        if ($requestedLwd === null) {
            throw new \InvalidArgumentException('Requested last working date is required before submission.');
        }

        $now = $this->now();
        $this->updateRows('hrms_exit_v2_cases', array(
            'reason_text' => $reason,
            'requested_last_working_date' => $requestedLwd,
            'status' => 'submitted',
            'submitted_at' => $now,
            'submitted_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'version_no' => ((int) ($case['version_no'] ?? 1)) + 1,
            'updated_at' => $now,
        ), array('id' => $caseId, 'brand_id' => $brandId));
        $this->recordActivity($brandId, $caseId, $actorUserId, 'exit_v2.submitted', 'Exit submitted', 'The exit was submitted for HR review.', array('requested_last_working_date' => $requestedLwd));
        return $this->getCase($brandId, $caseId);
    }

    public function approveAndStartOffboarding($brandId, int $caseId, int $actorUserId, array $payload): array
    {
        $case = $this->requireCase($brandId, $caseId);
        if ((string) $case['status'] !== 'submitted') {
            throw new \LogicException('Only a submitted Exit V2 case can be approved.');
        }

        $confirmedLwd = $this->optionalDate(
            $payload['confirmed_last_working_date'] ?? $payload['approved_last_working_date'] ?? ($case['requested_last_working_date'] ?? ''),
            'Confirmed last working date'
        );
        if ($confirmedLwd === null) {
            throw new \InvalidArgumentException('Confirmed last working date is required.');
        }

        $noticeRequired = max(0, (int) ($payload['notice_required_days'] ?? 0));
        $noticeServed = max(0, (int) ($payload['notice_served_days'] ?? $noticeRequired));
        $noticeWaived = !empty($payload['notice_waived']) ? 1 : 0;
        $shortfall = max(0, $noticeRequired - $noticeServed);
        if ($noticeWaived) {
            $shortfall = 0;
        }

        $managerId = $this->nullablePositiveInt($payload['manager_employee_id'] ?? ($case['manager_employee_id'] ?? 0));
        $hrOwnerId = $this->nullablePositiveInt($payload['hr_owner_employee_id'] ?? ($case['hr_owner_employee_id'] ?? $actorUserId));
        $now = $this->now();

        (new \App\Services\HRMS\ExitManagementV2\ExitPayrollBridgeService())
            ->assertPayrollMutableForLwd($brandId, $confirmedLwd, 'Exit approval');

        $this->beginTransaction();
        try {
            $locked = $this->fetchOne('SELECT * FROM hrms_exit_v2_cases WHERE brand_id=? AND id=? FOR UPDATE', array($brandId, $caseId));
            if (empty($locked) || (string) ($locked['status'] ?? '') !== 'submitted') {
                throw new \LogicException('Exit case changed while approval was being processed. Reload and try again.');
            }

            $this->updateRows('hrms_exit_v2_cases', array(
                'confirmed_last_working_date' => $confirmedLwd,
                'notice_required_days' => $noticeRequired,
                'notice_served_days' => $noticeServed,
                'notice_shortfall_days' => $shortfall,
                'notice_waived' => $noticeWaived,
                'notice_waiver_note' => $this->nullIfEmpty($payload['notice_waiver_note'] ?? ''),
                'replacement_required' => !empty($payload['replacement_required']) ? 1 : 0,
                'manager_employee_id' => $managerId,
                'hr_owner_employee_id' => $hrOwnerId,
                'approved_at' => $now,
                'approved_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'status' => 'offboarding',
                'held_from_status' => null,
                'hold_reason' => null,
                'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'version_no' => ((int) ($locked['version_no'] ?? 1)) + 1,
                'updated_at' => $now,
            ), array('id' => $caseId, 'brand_id' => $brandId));

            $snapshot = array(
                'confirmed_last_working_date' => $confirmedLwd,
                'notice_required_days' => $noticeRequired,
                'notice_served_days' => $noticeServed,
                'notice_shortfall_days' => $shortfall,
                'notice_waived' => $noticeWaived,
                'replacement_required' => !empty($payload['replacement_required']),
                'manager_employee_id' => $managerId,
                'hr_owner_employee_id' => $hrOwnerId,
            );
            $this->insertRow('hrms_exit_v2_approvals', array(
                'brand_id' => $brandId,
                'exit_case_id' => $caseId,
                'approval_type' => 'hr_approval',
                'approver_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'decision' => 'approved',
                'comments' => $this->nullIfEmpty($payload['comments'] ?? $payload['approval_note'] ?? ''),
                'snapshot_json' => json_encode($snapshot, JSON_UNESCAPED_SLASHES),
                'decided_at' => $now,
                'created_at' => $now,
            ));

            $createdTasks = $this->generateTasksFromTemplates($brandId, $caseId, $confirmedLwd, (string) ($locked['exit_type'] ?? 'resignation'), $managerId, $hrOwnerId, (int) ($locked['employee_id'] ?? 0));
            // HR may now begin with an empty checklist; readiness requires an
            // explicit audited no-tasks confirmation or later custom tasks.

            $this->recordActivity($brandId, $caseId, $actorUserId, 'exit_v2.approved', 'Exit approved', 'HR approved the exit and started offboarding.', $snapshot);
            $this->recordActivity($brandId, $caseId, $actorUserId, 'exit_v2.offboarding_started', 'Offboarding started', $createdTasks . ' offboarding tasks were created.', array('task_count' => $createdTasks));
            $this->commitTransaction();
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw $e;
        }

        // Payroll / Settlement side-effects after the Exit transaction commits.
        $bridge = new \App\Services\HRMS\ExitManagementV2\ExitPayrollBridgeService();
        $bridge->markRecalculationRequired($brandId, $confirmedLwd, 'Exit approved — employee moved to Exit Settlement; regenerate Monthly Payroll.');
        try {
            (new \App\Services\HRMS\ExitManagementV2\ExitSettlementV2Service($this))->ensureDraft($brandId, $caseId, $actorUserId, true);
        } catch (\Throwable $e) {
            $this->recordActivity($brandId, $caseId, $actorUserId, 'exit_v2.settlement.create_failed', 'Settlement create deferred', $e->getMessage(), array());
        }
        $this->recordActivity($brandId, $caseId, $actorUserId, 'exit_v2.payroll.exclusion', 'Payroll exclusion applied', 'Employee excluded from normal Monthly Payroll while Exit Settlement is open.', array('confirmed_last_working_date' => $confirmedLwd));

        return $this->getCase($brandId, $caseId);
    }

    /**
     * Employee (or HR on behalf) requests withdrawal of an approved/offboarding Exit.
     */
    public function requestWithdrawal($brandId, int $caseId, int $actorUserId, string $reason): array
    {
        $case = $this->requireCase($brandId, $caseId);
        $status = (string) ($case['status'] ?? '');
        if ($status === 'withdrawal_pending') {
            return $this->getCase($brandId, $caseId);
        }
        if ($status === 'completed') {
            throw new \LogicException('A completed Exit cannot be withdrawn through this path.');
        }
        if ($status === 'on_hold' && empty($case['approved_at'])) {
            throw new \LogicException('Only an approved Exit can request withdrawal.');
        }
        if (!in_array($status, self::WITHDRAWAL_REQUESTABLE, true)) {
            throw new \LogicException('Withdrawal can be requested only while the Exit is in Offboarding (or on hold after approval).');
        }
        if ((string) ($case['exit_type'] ?? '') !== 'resignation') {
            throw new \LogicException('Only a resignation Exit can request withdrawal.');
        }
        $reason = trim($reason);
        if ($reason === '') {
            throw new \InvalidArgumentException('Withdrawal reason is required.');
        }
        $now = $this->now();
        $this->beginTransaction();
        try {
            $updates = array(
                'status' => 'withdrawal_pending',
                'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'version_no' => ((int) ($case['version_no'] ?? 1)) + 1,
                'updated_at' => $now,
            );
            if ($this->columnExists('hrms_exit_v2_cases', 'withdrawal_requested_at')) {
                $updates['withdrawal_requested_at'] = $now;
                $updates['withdrawal_requested_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
                $updates['withdrawal_reason'] = $reason;
                $updates['pre_withdrawal_status'] = $status === 'on_hold' ? 'offboarding' : $status;
            }
            $this->updateRows('hrms_exit_v2_cases', $updates, array('id' => $caseId, 'brand_id' => $brandId));
            $this->recordActivity($brandId, $caseId, $actorUserId, 'exit_v2.withdrawal.requested', 'Withdrawal requested', $reason, array('pre_withdrawal_status' => $updates['pre_withdrawal_status'] ?? $status));
            $this->commitTransaction();
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw $e;
        }
        return $this->getCase($brandId, $caseId);
    }

    public function approveWithdrawal($brandId, int $caseId, int $actorUserId, string $note = ''): array
    {
        $case = $this->requireCase($brandId, $caseId);
        if ((string) ($case['status'] ?? '') !== 'withdrawal_pending') {
            if ((string) ($case['status'] ?? '') === 'withdrawn') {
                return $this->getCase($brandId, $caseId);
            }
            throw new \LogicException('Only a pending withdrawal request can be approved.');
        }
        $lwd = (string) ($case['confirmed_last_working_date'] ?? '');
        $bridge = new \App\Services\HRMS\ExitManagementV2\ExitPayrollBridgeService();
        $payrollProtected = $bridge->payrollMonthIsProtected($brandId, $lwd);
        $settlement = new \App\Services\HRMS\ExitManagementV2\ExitSettlementV2Service($this);
        $settlement->assertNoFinalizedBlock($brandId, $caseId);

        $now = $this->now();
        $note = trim($note);
        $this->beginTransaction();
        try {
            $locked = $this->fetchOne('SELECT * FROM hrms_exit_v2_cases WHERE brand_id=? AND id=? FOR UPDATE', array($brandId, $caseId));
            if (empty($locked) || (string) ($locked['status'] ?? '') !== 'withdrawal_pending') {
                throw new \LogicException('Withdrawal request changed while being processed. Reload and try again.');
            }
            $updates = array(
                'status' => 'withdrawn',
                'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'version_no' => ((int) ($locked['version_no'] ?? 1)) + 1,
                'updated_at' => $now,
            );
            if ($this->columnExists('hrms_exit_v2_cases', 'withdrawal_reviewed_at')) {
                $updates['withdrawal_reviewed_at'] = $now;
                $updates['withdrawal_reviewed_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
                $updates['withdrawal_review_note'] = $note !== '' ? $note : null;
            }
            $this->updateRows('hrms_exit_v2_cases', $updates, array('id' => $caseId, 'brand_id' => $brandId));
            $this->executeStatement(
                "UPDATE hrms_exit_v2_tasks
                 SET status='skipped', notes=?, updated_at=?
                 WHERE brand_id=? AND exit_case_id=? AND status NOT IN ('completed','skipped')",
                array(
                    'Cancelled because Exit withdrawal was approved.',
                    $now,
                    $brandId,
                    $caseId,
                )
            );
            $settlement->cancelOpen($brandId, $caseId, $actorUserId, 'Cancelled because Exit withdrawal was approved.');
            $this->recordActivity($brandId, $caseId, $actorUserId, 'exit_v2.withdrawal.approved', 'Withdrawal approved', $note !== '' ? $note : 'Resignation withdrawal approved. Offboarding stopped and Settlement cancelled.', array());
            $this->syncLinkedRequestStatus($brandId, $caseId, 'cancelled', $actorUserId, $note !== '' ? $note : 'Exit withdrawal approved.');
            $this->commitTransaction();
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw $e;
        }

        if ($payrollProtected) {
            $this->recordActivity($brandId, $caseId, $actorUserId, 'exit_v2.payroll.left_unchanged', 'Paid payroll left unchanged', 'Withdrawal is complete. The already paid payroll month was not reopened or recalculated. Settlement stays separate from Monthly Payroll.', array());
        } else {
            $bridge->markRecalculationRequired($brandId, $lwd, 'Exit withdrawal approved — employee returns to Monthly Payroll on the next calculation.');
            $this->recordActivity($brandId, $caseId, $actorUserId, 'exit_v2.payroll.restored', 'Payroll eligibility restored', 'Employee is eligible for normal Monthly Payroll again after withdrawal. Settlement was cancelled and was not added to payroll.', array());
        }
        return $this->getCase($brandId, $caseId);
    }

    public function declineWithdrawal($brandId, int $caseId, int $actorUserId, string $note = ''): array
    {
        $case = $this->requireCase($brandId, $caseId);
        if ((string) ($case['status'] ?? '') !== 'withdrawal_pending') {
            throw new \LogicException('Only a pending withdrawal request can be declined.');
        }
        $restore = trim((string) ($case['pre_withdrawal_status'] ?? 'offboarding'));
        if (!in_array($restore, array('offboarding', 'on_hold'), true)) {
            $restore = 'offboarding';
        }
        $note = trim($note);
        if ($note === '') {
            throw new \InvalidArgumentException('A review note is required when declining withdrawal.');
        }
        $now = $this->now();
        $this->beginTransaction();
        try {
            $updates = array(
                'status' => $restore,
                'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'version_no' => ((int) ($case['version_no'] ?? 1)) + 1,
                'updated_at' => $now,
            );
            if ($this->columnExists('hrms_exit_v2_cases', 'withdrawal_reviewed_at')) {
                $updates['withdrawal_reviewed_at'] = $now;
                $updates['withdrawal_reviewed_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
                $updates['withdrawal_review_note'] = $note;
                $updates['pre_withdrawal_status'] = null;
            }
            $this->updateRows('hrms_exit_v2_cases', $updates, array('id' => $caseId, 'brand_id' => $brandId));
            $this->recordActivity($brandId, $caseId, $actorUserId, 'exit_v2.withdrawal.declined', 'Withdrawal declined', $note, array('restored_status' => $restore));
            $this->commitTransaction();
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw $e;
        }
        return $this->getCase($brandId, $caseId);
    }

    public function recordPublicActivity($brandId, int $caseId, int $actorUserId, string $eventKey, string $title, string $description, array $metadata = array()): void
    {
        $this->recordActivity($brandId, $caseId, $actorUserId, $eventKey, $title, $description, $metadata);
    }

    private function columnExists(string $table, string $column): bool
    {
        try {
            $row = $this->fetchOne(
                'SELECT COLUMN_NAME AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=? LIMIT 1',
                array($table, $column)
            );
            return !empty($row['c']);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function rejectCase($brandId, int $caseId, int $actorUserId, string $reason): array
    {
        $case = $this->requireCase($brandId, $caseId);
        if ((string) $case['status'] !== 'submitted') {
            throw new \LogicException('Only a submitted Exit V2 case can be rejected.');
        }
        $reason = trim($reason);
        if ($reason === '') {
            throw new \InvalidArgumentException('Rejection reason is required.');
        }
        $now = $this->now();
        $this->beginTransaction();
        try {
            $this->updateRows('hrms_exit_v2_cases', array(
                'status' => 'rejected',
                'rejected_at' => $now,
                'rejected_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'rejection_reason' => $reason,
                'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'version_no' => ((int) ($case['version_no'] ?? 1)) + 1,
                'updated_at' => $now,
            ), array('id' => $caseId, 'brand_id' => $brandId));
            $this->insertRow('hrms_exit_v2_approvals', array(
                'brand_id' => $brandId,
                'exit_case_id' => $caseId,
                'approval_type' => 'hr_approval',
                'approver_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'decision' => 'rejected',
                'comments' => $reason,
                'snapshot_json' => null,
                'decided_at' => $now,
                'created_at' => $now,
            ));
            $this->recordActivity($brandId, $caseId, $actorUserId, 'exit_v2.rejected', 'Exit rejected', $reason, array());
            $this->syncLinkedRequestStatus($brandId, $caseId, 'rejected', $actorUserId, $reason);
            $this->commitTransaction();
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw $e;
        }
        return $this->getCase($brandId, $caseId);
    }

    public function setHold($brandId, int $caseId, int $actorUserId, string $reason): array
    {
        $case = $this->requireCase($brandId, $caseId);
        $status = (string) ($case['status'] ?? '');
        if (!in_array($status, array('submitted', 'offboarding'), true)) {
            throw new \LogicException('Only a submitted or offboarding Exit V2 case can be put on hold.');
        }
        $reason = trim($reason);
        if ($reason === '') {
            throw new \InvalidArgumentException('Hold reason is required.');
        }
        $this->updateRows('hrms_exit_v2_cases', array(
            'held_from_status' => $status,
            'status' => 'on_hold',
            'hold_reason' => $reason,
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => $this->now(),
        ), array('id' => $caseId, 'brand_id' => $brandId));
        $this->recordActivity($brandId, $caseId, $actorUserId, 'exit_v2.held', 'Exit put on hold', $reason, array('held_from_status' => $status));
        return $this->getCase($brandId, $caseId);
    }

    public function resumeCase($brandId, int $caseId, int $actorUserId): array
    {
        $case = $this->requireCase($brandId, $caseId);
        if ((string) ($case['status'] ?? '') !== 'on_hold') {
            throw new \LogicException('Only an Exit V2 case on hold can be resumed.');
        }
        $resumeTo = (string) ($case['held_from_status'] ?? 'offboarding');
        if (!in_array($resumeTo, array('submitted', 'offboarding'), true)) {
            $resumeTo = !empty($case['approved_at']) ? 'offboarding' : 'submitted';
        }
        $this->updateRows('hrms_exit_v2_cases', array(
            'status' => $resumeTo,
            'held_from_status' => null,
            'hold_reason' => null,
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => $this->now(),
        ), array('id' => $caseId, 'brand_id' => $brandId));
        $this->recordActivity($brandId, $caseId, $actorUserId, 'exit_v2.resumed', 'Exit resumed', 'The exit returned to its previous working stage.', array('resumed_to' => $resumeTo));
        return $this->getCase($brandId, $caseId);
    }

    public function cancelCase($brandId, int $caseId, int $actorUserId, string $reason): array
    {
        $case = $this->requireCase($brandId, $caseId);
        if (!in_array((string) ($case['status'] ?? ''), self::ACTIVE_STATUSES, true)) {
            throw new \LogicException('This Exit V2 case cannot be cancelled from its current state.');
        }
        $reason = trim($reason);
        if ($reason === '') {
            throw new \InvalidArgumentException('Cancellation reason is required.');
        }
        $now = $this->now();
        $this->beginTransaction();
        try {
            $this->updateRows('hrms_exit_v2_cases', array(
                'status' => 'cancelled',
                'cancelled_at' => $now,
                'cancelled_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'cancel_reason' => $reason,
                'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'updated_at' => $now,
            ), array('id' => $caseId, 'brand_id' => $brandId));
            $this->recordActivity($brandId, $caseId, $actorUserId, 'exit_v2.cancelled', 'Exit cancelled', $reason, array());
            $this->syncLinkedRequestStatus($brandId, $caseId, 'cancelled', $actorUserId, $reason);
            $this->executeStatement(
                "UPDATE hrms_exit_v2_tasks SET status='skipped', notes=?, updated_at=?
                 WHERE brand_id=? AND exit_case_id=? AND status NOT IN ('completed','skipped')",
                array('Cancelled because Exit case was cancelled.', $now, $brandId, $caseId)
            );
            (new \App\Services\HRMS\ExitManagementV2\ExitSettlementV2Service($this))
                ->cancelOpen($brandId, $caseId, $actorUserId, 'Cancelled because Exit case was cancelled.');
            $this->commitTransaction();
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw $e;
        }
        $lwd = (string) ($case['confirmed_last_working_date'] ?? '');
        if ($lwd !== '' && !empty($case['approved_at'])) {
            (new \App\Services\HRMS\ExitManagementV2\ExitPayrollBridgeService())
                ->markRecalculationRequired($brandId, $lwd, 'Exit cancelled — restore employee to Monthly Payroll on recalculation.');
        }
        return $this->getCase($brandId, $caseId);
    }

    public function getTasks($brandId, int $caseId): array
    {
        return $this->fetchAll(
            "SELECT t.*,
                    owner.display_name AS owner_name,
                    d.department_name AS owner_department_name,
                    (SELECT COUNT(*) FROM hrms_exit_v2_task_evidence e WHERE e.brand_id=t.brand_id AND e.task_id=t.id) AS evidence_count
             FROM hrms_exit_v2_tasks t
             LEFT JOIN hrms_users owner ON owner.id=t.owner_employee_id AND owner.brand_id=t.brand_id
             LEFT JOIN hrms_departments d ON d.id=t.owner_department_id AND d.brand_id=t.brand_id
             WHERE t.brand_id=? AND t.exit_case_id=?
             ORDER BY FIELD(t.workstream,'manager','employee','it_admin','finance','hr'),t.sort_order,t.id",
            array($brandId, $caseId)
        );
    }

    public function canActorManageTask($brandId, int $taskId, int $actorUserId, int $actorDepartmentId): bool
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $taskId <= 0 || $actorUserId <= 0) {
            return false;
        }
        $task = $this->fetchOne(
            'SELECT owner_employee_id,owner_department_id FROM hrms_exit_v2_tasks WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId, $taskId)
        );
        if (empty($task)) {
            return false;
        }
        if ((int) ($task['owner_employee_id'] ?? 0) === $actorUserId) {
            return true;
        }
        return $actorDepartmentId > 0 && (int) ($task['owner_department_id'] ?? 0) === $actorDepartmentId;
    }

    public function updateTask($brandId, int $taskId, int $actorUserId, array $payload): array
    {
        $task = $this->fetchOne('SELECT * FROM hrms_exit_v2_tasks WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $taskId));
        if (empty($task)) {
            throw new \InvalidArgumentException('Exit V2 task was not found.');
        }
        $case = $this->requireCase($brandId, (int) $task['exit_case_id']);
        if ((string) ($case['status'] ?? '') !== 'offboarding') {
            throw new \LogicException('Offboarding tasks can be updated only while the Exit V2 case is in Offboarding.');
        }

        $status = strtolower(trim((string) ($payload['status'] ?? $task['status'])));
        if (!in_array($status, self::TASK_STATUSES, true)) {
            throw new \InvalidArgumentException('Invalid task status.');
        }
        $oldStatus = (string) ($task['status'] ?? 'pending');
        $waiverReason = trim((string) ($payload['waiver_reason'] ?? ''));
        if ($status === 'skipped' && $oldStatus !== 'skipped' && !empty($task['is_required']) && empty($payload['_allow_required_waiver'])) throw new \LogicException('Only HR can waive a required task.');
        if ($oldStatus === 'skipped' && $status !== 'skipped' && !empty($task['is_required']) && empty($payload['_allow_required_waiver'])) throw new \LogicException('Only HR can reopen a waived required task.');
        if ($status === 'skipped' && $oldStatus !== 'skipped' && !empty($task['is_required']) && strlen($waiverReason) < 8) {
            throw new \InvalidArgumentException('Explain why this required task is not applicable (at least 8 characters).');
        }
        if ($status === 'completed' && ($task['proof_mode'] ?? 'optional') === 'required') {
            $evidence = $this->fetchOne('SELECT COUNT(*) AS total FROM hrms_exit_v2_task_evidence WHERE brand_id=? AND task_id=?', array($brandId, $taskId));
            if ((int) ($evidence['total'] ?? 0) < 1) {
                throw new \LogicException('Upload supporting proof before completing this task.');
            }
        }
        $blockedReason = $this->nullIfEmpty($payload['blocked_reason'] ?? '');
        if ($status === 'blocked' && $blockedReason === null) {
            throw new \InvalidArgumentException('Blocked reason is required.');
        }

        $now = $this->now();
        $data = array(
            'status' => $status,
            'notes' => array_key_exists('notes', $payload) ? $this->nullIfEmpty($payload['notes']) : ($task['notes'] ?? null),
            'blocked_reason' => $status === 'blocked' ? $blockedReason : null,
            'owner_employee_id' => array_key_exists('owner_employee_id', $payload) ? $this->nullablePositiveInt($payload['owner_employee_id']) : ($task['owner_employee_id'] ?? null),
            'owner_department_id' => array_key_exists('owner_department_id', $payload) ? $this->nullablePositiveInt($payload['owner_department_id']) : ($task['owner_department_id'] ?? null),
            'updated_at' => $now,
        );
        if ($status === 'completed') {
            $data['completed_at'] = $now;
            $data['completed_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
        } else {
            $data['completed_at'] = null;
            $data['completed_by_user_id'] = null;
        }
        // Keep the status change and its mandatory audit entry atomic.
        $this->beginTransaction();
        try {
        $this->updateRows('hrms_exit_v2_tasks', $data, array('id' => $taskId, 'brand_id' => $brandId));
            $event = $status === 'skipped' && $oldStatus !== 'skipped' ? 'exit_v2.task_waived' : ($status === 'completed' ? 'exit_v2.task_completed' : 'exit_v2.task_updated');
            $title = $event === 'exit_v2.task_waived' ? 'Offboarding task waived' : ($status === 'completed' ? 'Offboarding task completed' : 'Offboarding task updated');
            $this->recordActivity($brandId, (int) $task['exit_case_id'], $actorUserId, $event, $title, (string) ($task['title'] ?? 'Task').($waiverReason !== '' ? ' — Reason: '.$waiverReason : ''), array('task_id' => $taskId, 'old_status' => $oldStatus, 'status' => $status, 'waiver_reason' => $waiverReason));
            $this->commitTransaction();
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw $e;
        }
        return $this->fetchOne('SELECT * FROM hrms_exit_v2_tasks WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $taskId));
    }

    /** HR-controlled checklist editing; normal completion remains a single task action. */
    public function createTask($brandId, int $caseId, int $actorUserId, array $payload): array
    {
        $case = $this->requireCase($brandId, $caseId);
        if (($case['status'] ?? '') !== 'offboarding') throw new \LogicException('Add tasks while the case is in Offboarding.');
        $title = trim((string) ($payload['title'] ?? ''));
        if ($title === '' || strlen($title) > 180) throw new \InvalidArgumentException('Enter a task title (maximum 180 characters).');
        $workstream = (string) ($payload['workstream'] ?? 'hr');
        if (!in_array($workstream, array('hr','manager','employee','it_admin','finance'), true)) throw new \InvalidArgumentException('Invalid task workstream.');
        $proof = $this->validatedProofMode($payload['proof_mode'] ?? 'optional');
        $this->assertTaskOwner($brandId, $payload);
        $due = $this->optionalDate($payload['due_date'] ?? null, 'Due date');
        $id = $this->insertRow('hrms_exit_v2_tasks', array(
            'brand_id'=>$brandId, 'exit_case_id'=>$caseId, 'template_id'=>null,
            'workstream'=>$workstream, 'task_key'=>null, 'title'=>$title,
            'description'=>$this->nullIfEmpty($payload['description'] ?? ''),
            'owner_type'=>'custom',
            'owner_employee_id'=>$this->nullablePositiveInt($payload['owner_employee_id'] ?? null),
            'owner_department_id'=>$this->nullablePositiveInt($payload['owner_department_id'] ?? null),
            'due_date'=>$due, 'is_required'=>!empty($payload['is_required'])?1:0,
            'proof_mode'=>$proof, 'status'=>'pending', 'sort_order'=>100,
            'created_at'=>$this->now(), 'updated_at'=>$this->now()
        ));
        $this->recordActivity($brandId,$caseId,$actorUserId,'exit_v2.task_created','Custom offboarding task added',$title,array('task_id'=>$id,'proof_mode'=>$proof));
        return $this->fetchOne('SELECT * FROM hrms_exit_v2_tasks WHERE brand_id=? AND id=?', array($brandId,$id));
    }

    public function editTask($brandId, int $taskId, int $actorUserId, array $payload): array
    {
        $task = $this->fetchOne('SELECT * FROM hrms_exit_v2_tasks WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$taskId));
        if (!$task) throw new \InvalidArgumentException('Task not found.');
        $case = $this->requireCase($brandId,(int)$task['exit_case_id']);
        if (($case['status'] ?? '') !== 'offboarding') throw new \LogicException('Task editing is available only during Offboarding.');
        if (in_array($task['status'],array('completed','skipped'),true)) throw new \LogicException('Completed or waived tasks must be reopened before editing.');
        $title = trim((string)($payload['title'] ?? $task['title']));
        if ($title === '' || strlen($title)>180) throw new \InvalidArgumentException('Enter a task title (maximum 180 characters).');
        $workstream = (string)($payload['workstream'] ?? $task['workstream']);
        if (!in_array($workstream,array('hr','manager','employee','it_admin','finance'),true)) throw new \InvalidArgumentException('Invalid workstream.');
        $this->assertTaskOwner($brandId,$payload);
        $fields=array(
            'title'=>$title, 'workstream'=>$workstream,
            'description'=>$this->nullIfEmpty($payload['description'] ?? $task['description']),
            'due_date'=>$this->optionalDate($payload['due_date'] ?? $task['due_date'], 'Due date'),
            'owner_employee_id'=>$this->nullablePositiveInt($payload['owner_employee_id'] ?? $task['owner_employee_id']),
            'owner_department_id'=>$this->nullablePositiveInt($payload['owner_department_id'] ?? $task['owner_department_id']),
            'is_required'=>!empty($payload['is_required'])?1:0,
            'proof_mode'=>$this->validatedProofMode($payload['proof_mode'] ?? $task['proof_mode']),
            'updated_at'=>$this->now()
        );
        $this->updateRows('hrms_exit_v2_tasks',$fields,array('id'=>$taskId,'brand_id'=>$brandId));
        $this->recordActivity($brandId,(int)$task['exit_case_id'],$actorUserId,'exit_v2.task_definition_updated','Offboarding task customized',$title,array('task_id'=>$taskId,'old_title'=>$task['title'],'changes'=>$fields));
        return $this->fetchOne('SELECT * FROM hrms_exit_v2_tasks WHERE brand_id=? AND id=?',array($brandId,$taskId));
    }

    public function approveEmptyChecklist($brandId, int $caseId, int $actorUserId, string $reason): array
    {
        $case=$this->requireCase($brandId,$caseId);
        if (($case['status'] ?? '')!=='offboarding') throw new \LogicException('Only an active Offboarding case can have an empty checklist.');
        if (strlen(trim($reason))<8) throw new \InvalidArgumentException('A reason of at least 8 characters is required.');
        $row=$this->fetchOne('SELECT COUNT(*) AS total FROM hrms_exit_v2_tasks WHERE brand_id=? AND exit_case_id=?',array($brandId,$caseId));
        if ((int)$row['total'] !== 0) throw new \LogicException('The checklist contains tasks; waive unnecessary tasks individually.');
        $this->recordActivity($brandId,$caseId,$actorUserId,'exit_v2.empty_checklist_approved','Empty offboarding checklist approved',trim($reason),array());
        return $this->readiness($brandId,$caseId);
    }

    private function validatedProofMode($value): string
    {
        $value=strtolower(trim((string)$value));
        if (!in_array($value,array('none','optional','required'),true)) throw new \InvalidArgumentException('Proof must be none, optional or required.');
        return $value;
    }

    private function assertTaskOwner($brandId, array $payload): void
    {
        foreach (array('owner_employee_id'=>'hrms_users','owner_department_id'=>'hrms_departments') as $field=>$table) {
            $id=$this->nullablePositiveInt($payload[$field] ?? null);
            if ($id) {
                $row=$this->fetchOne("SELECT id FROM {$table} WHERE brand_id=? AND id=? LIMIT 1",array($brandId,$id));
                if (!$row) throw new \InvalidArgumentException('The selected task owner is not in this HRMS brand.');
            }
        }
    }

    public function taskEvidenceRow($brandId, int $evidenceId): array
    {
        return $this->fetchOne('SELECT e.*,t.status AS task_status,c.status AS case_status FROM hrms_exit_v2_task_evidence e INNER JOIN hrms_exit_v2_tasks t ON t.id=e.task_id AND t.brand_id=e.brand_id INNER JOIN hrms_exit_v2_cases c ON c.id=e.exit_case_id AND c.brand_id=e.brand_id WHERE e.brand_id=? AND e.id=? LIMIT 1',array($brandId,$evidenceId));
    }

    public function addTaskEvidence($brandId, int $taskId, int $actorUserId, array $file): array
    {
        $task=$this->fetchOne('SELECT * FROM hrms_exit_v2_tasks WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$taskId));
        if (!$task) throw new \InvalidArgumentException('Task not found.');
        $case=$this->requireCase($brandId,(int)$task['exit_case_id']);
        if (($case['status'] ?? '') !== 'offboarding' || in_array($task['status'],array('completed','skipped'),true)) throw new \LogicException('Proof can be uploaded only to an active unfinished task.');
        if (($task['proof_mode'] ?? 'optional') === 'none') throw new \LogicException('This task does not accept supporting proof.');
        $size=(int)($file['size'] ?? 0);
        if ($size < 1 || $size > 10*1024*1024) throw new \InvalidArgumentException('Proof must be a file up to 10 MB.');
        $name=basename(str_replace('\\','/',(string)($file['name'] ?? 'evidence')));
        $name=preg_replace('/[^\pL\pN._ -]/u','_',$name);
        $name=substr((string)$name,0,180);
        if ($name==='') $name='evidence';
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $allowed=array('application/pdf'=>'.pdf','image/jpeg'=>'.jpg','image/png'=>'.png','image/webp'=>'.webp');
        if (!isset($allowed[$mime])) throw new \InvalidArgumentException('Proof must be a PDF, JPG, PNG or WebP file.');
        $base=rtrim(WRITEPATH,'/\\').DIRECTORY_SEPARATOR.'private_exit_v2'.DIRECTORY_SEPARATOR.$brandId.DIRECTORY_SEPARATOR.(int)$task['exit_case_id'].DIRECTORY_SEPARATOR.$taskId;
        if (!is_dir($base) && !mkdir($base,0700,true) && !is_dir($base)) throw new \RuntimeException('Unable to create private proof directory.');
        $stored=bin2hex(random_bytes(20)).$allowed[$mime];
        $path=$base.DIRECTORY_SEPARATOR.$stored;
        if (!move_uploaded_file($file['tmp_name'],$path)) throw new \RuntimeException('Unable to save proof document.');
        @chmod($path,0600);
        try {
            $id=$this->insertRow('hrms_exit_v2_task_evidence',array(
                'brand_id'=>$brandId,'exit_case_id'=>(int)$task['exit_case_id'],'task_id'=>$taskId,
                'original_name'=>$name,'stored_name'=>$stored,'mime_type'=>$mime,'byte_size'=>$size,
                'uploaded_by_user_id'=>$actorUserId,'uploaded_at'=>$this->now()
            ));
            $this->recordActivity($brandId,(int)$task['exit_case_id'],$actorUserId,'exit_v2.task_proof_uploaded','Supporting proof uploaded',(string)$task['title'],array('task_id'=>$taskId,'evidence_id'=>$id,'file_name'=>$name));
        } catch (\Throwable $e) { @unlink($path); throw $e; }
        return array('id'=>$id,'original_name'=>$name,'byte_size'=>$size,'mime_type'=>$mime);
    }

    public function listTemplates($brandId): array
    {
        $rows=$this->fetchAll('SELECT id,brand_id,template_key,exit_type,workstream,task_key,title,description,owner_rule,department_key,due_offset_days,is_required,is_active,sort_order,proof_mode FROM hrms_exit_v2_task_templates WHERE brand_id IS NULL OR brand_id=? ORDER BY sort_order,id',array($brandId));
        $effective=array();
        foreach ($rows as $item) {
            $key=$item['template_key'].':'.$item['task_key'];
            if (!array_key_exists($key,$effective) || $item['brand_id']!==null) $effective[$key]=$item;
        }
        return array_values($effective);
    }

    public function saveTemplate($brandId, int $actorUserId, array $payload, int $id=0): array
    {
        $title=trim((string)($payload['title']??''));
        if ($title==='' || strlen($title)>180) throw new \InvalidArgumentException('Enter a template task title.');
        $workstream=(string)($payload['workstream']??'hr');
        if (!in_array($workstream,array('hr','manager','employee','it_admin','finance'),true)) throw new \InvalidArgumentException('Invalid workstream.');
        $exitType=(string)($payload['exit_type']??'all');
        if ($exitType!=='all' && !in_array($exitType,self::EXIT_TYPES,true)) throw new \InvalidArgumentException('Invalid exit type.');
        $ownerRule=(string)($payload['owner_rule']??'unassigned');
        if (!in_array($ownerRule,array('unassigned','manager','hr_owner','employee','department'),true)) throw new \InvalidArgumentException('Invalid ownership rule.');
        $fields=array('title'=>$title,'description'=>$this->nullIfEmpty($payload['description']??''),'workstream'=>$workstream,'exit_type'=>$exitType,'owner_rule'=>$ownerRule,'department_key'=>$this->nullIfEmpty($payload['department_key']??''),'due_offset_days'=>max(-365,min(365,(int)($payload['due_offset_days']??0))),'is_required'=>!empty($payload['is_required'])?1:0,'is_active'=>!empty($payload['is_active'])?1:0,'proof_mode'=>$this->validatedProofMode($payload['proof_mode']??'optional'),'sort_order'=>(int)($payload['sort_order']??100),'updated_at'=>$this->now());
        if ($id) {
            $row=$this->fetchOne('SELECT * FROM hrms_exit_v2_task_templates WHERE (brand_id=? OR brand_id IS NULL) AND id=?',array($brandId,$id));
            if (!$row) throw new \InvalidArgumentException('Task template not found.');
            if ($row['brand_id']===null) {
                // Never modify shared defaults; create the brand-scoped override.
                $fields['brand_id']=$brandId;
                $fields['template_key']=$row['template_key'];
                $fields['task_key']=$row['task_key'];
                $fields['created_at']=$this->now();
                $override=$this->fetchOne('SELECT id FROM hrms_exit_v2_task_templates WHERE brand_id=? AND template_key=? AND task_key=? LIMIT 1',array($brandId,$row['template_key'],$row['task_key']));
                if ($override) {
                    $id=(int)$override['id'];
                    unset($fields['brand_id'],$fields['template_key'],$fields['task_key'],$fields['created_at']);
                    $this->updateRows('hrms_exit_v2_task_templates',$fields,array('brand_id'=>$brandId,'id'=>$id));
                } else {
                    $id=$this->insertRow('hrms_exit_v2_task_templates',$fields);
                }
            } else {
                $this->updateRows('hrms_exit_v2_task_templates',$fields,array('brand_id'=>$brandId,'id'=>$id));
            }
        } else {
            $fields['brand_id']=$brandId;
            $fields['template_key']='custom-'.bin2hex(random_bytes(6));
            $fields['task_key']='custom-'.bin2hex(random_bytes(6));
            $fields['created_at']=$this->now();
            $id=$this->insertRow('hrms_exit_v2_task_templates',$fields);
        }
        return $this->fetchOne('SELECT * FROM hrms_exit_v2_task_templates WHERE brand_id=? AND id=?',array($brandId,$id));
    }

    public function readiness($brandId, int $caseId): array
    {
        $case = $this->requireCase($brandId, $caseId);
        $tasks = $this->getTasks($brandId, $caseId);
        $required = 0;
        $completed = 0;
        $blockers = array();
        $workstreams = array();

        foreach ($tasks as $task) {
            $stream = (string) ($task['workstream'] ?? 'other');
            if (!isset($workstreams[$stream])) {
                $workstreams[$stream] = array('total' => 0, 'completed' => 0, 'required' => 0, 'required_completed' => 0);
            }
            $workstreams[$stream]['total']++;
            if ((string) ($task['status'] ?? '') === 'completed') {
                $workstreams[$stream]['completed']++;
            }
            if (!empty($task['is_required'])) {
                $required++;
                $workstreams[$stream]['required']++;
                if (in_array((string) ($task['status'] ?? ''), array('completed','skipped'), true)) {
                    $completed++;
                    $workstreams[$stream]['required_completed']++;
                } else {
                    $blockers[] = array(
                        'type' => 'task',
                        'task_id' => (int) ($task['id'] ?? 0),
                        'workstream' => $stream,
                        'title' => (string) ($task['title'] ?? 'Required task'),
                        'status' => (string) ($task['status'] ?? 'pending'),
                    );
                }
            }
        }

        $lwd = trim((string) ($case['confirmed_last_working_date'] ?? ''));
        $lwdReached = $lwd !== '' && strtotime(date('Y-m-d')) >= strtotime($lwd);
        if (!$lwdReached) {
            $blockers[] = array('type' => 'last_working_day', 'title' => 'Confirmed last working day has not been reached.', 'date' => $lwd);
        }

        // Settlement is mandatory before the employment status is changed.
        // A deferred or failed Settlement creation must not look like readiness.
        try {
            $settlementBundle = (new \App\Services\HRMS\ExitManagementV2\ExitSettlementV2Service($this))->getBundle($brandId, $caseId);
            $settlementStatus = strtolower((string) ($settlementBundle['header']['status'] ?? 'missing'));
        } catch (\Throwable $e) {
            $settlementStatus = 'unavailable';
        }
        if ($settlementStatus !== 'finalized') {
            $blockers[] = array('type' => 'settlement', 'title' => 'Finalize Full & Final Settlement before completing Exit.', 'status' => $settlementStatus);
        }
        $statusReady = (string) ($case['status'] ?? '') === 'offboarding';
        // An empty checklist needs an explicit audited HR confirmation, not an implicit bypass.
        $emptyApproved = false;
        if (!$tasks) {
            $ack = $this->fetchOne("SELECT id FROM hrms_exit_v2_activity WHERE brand_id=? AND exit_case_id=? AND event_key='exit_v2.empty_checklist_approved' ORDER BY id DESC LIMIT 1", array($brandId, $caseId));
            $emptyApproved = !empty($ack);
            if (!$emptyApproved) $blockers[] = array('type'=>'tasks', 'title'=>'Add an offboarding task or explicitly approve an empty checklist.');
        }
        $ready = $statusReady && ($required > 0 || $emptyApproved || count($tasks) > 0) && $completed === $required && $lwdReached && $settlementStatus === 'finalized';

        return array(
            'ready' => $ready,
            'case_status' => (string) ($case['status'] ?? ''),
            'required' => $required,
            'completed' => $completed,
            'remaining' => max(0, $required - $completed),
            'empty_checklist_approved' => $emptyApproved,
            'last_working_day_reached' => $lwdReached,
            'settlement_status' => $settlementStatus,
            'confirmed_last_working_date' => $lwd !== '' ? $lwd : null,
            'workstreams' => $workstreams,
            'blockers' => $blockers,
        );
    }

    public function completeCase($brandId, int $caseId, int $actorUserId): array
    {
        $initial = $this->requireCase($brandId, $caseId);
        if ((string) ($initial['status'] ?? '') === 'completed') {
            return $this->getCase($brandId, $caseId);
        }
        $readiness = $this->readiness($brandId, $caseId);
        if (empty($readiness['ready'])) {
            $blockerTitles = array();
            foreach ((array) ($readiness['blockers'] ?? array()) as $blocker) {
                $title = trim((string) ($blocker['title'] ?? ''));
                if ($title !== '') {
                    $blockerTitles[] = $title;
                }
            }
            $suffix = !empty($blockerTitles)
                ? ' Blockers: ' . implode('; ', array_slice($blockerTitles, 0, 8)) . '.'
                : '';
            throw new \LogicException('Exit V2 is not ready to complete. Resolve the remaining required items first.' . $suffix);
        }

        $this->beginTransaction();
        try {
            $case = $this->fetchOne('SELECT * FROM hrms_exit_v2_cases WHERE brand_id=? AND id=? FOR UPDATE', array($brandId, $caseId));
            if (empty($case)) {
                throw new \InvalidArgumentException('Exit V2 case was not found.');
            }
            if ((string) ($case['status'] ?? '') === 'completed') {
                $this->commitTransaction();
                return $this->getCase($brandId, $caseId);
            }
            if ((string) ($case['status'] ?? '') !== 'offboarding') {
                throw new \LogicException('Only an offboarding Exit V2 case can be completed.');
            }

            $this->assertRequiredTasksComplete($brandId, $caseId);
            $settlementCheck = (new \App\Services\HRMS\ExitManagementV2\ExitSettlementV2Service($this))->getBundle($brandId, $caseId);
            if (strtolower((string) ($settlementCheck['header']['status'] ?? '')) !== 'finalized') {
                throw new \LogicException('Full & Final Settlement must be finalized before Exit completion.');
            }
            $lastWorkingDate = (string) ($case['confirmed_last_working_date'] ?? '');
            if ($lastWorkingDate === '' || strtotime(date('Y-m-d')) < strtotime($lastWorkingDate)) {
                throw new \LogicException('Exit cannot be completed before the confirmed last working day.');
            }

            $this->completeEmployeeMasterHandoff($brandId, (int) $case['employee_id'], $caseId, (string) $case['exit_type'], $lastWorkingDate, $actorUserId);

            $now = $this->now();
            if (!$this->updateRows('hrms_exit_v2_cases', array(
                'status' => 'completed',
                'completed_at' => $now,
                'completed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'version_no' => ((int) ($case['version_no'] ?? 1)) + 1,
                'updated_at' => $now,
            ), array('id' => $caseId, 'brand_id' => $brandId))) {
                throw new \RuntimeException('Unable to complete the Exit V2 case.');
            }
            $this->recordActivity($brandId, $caseId, $actorUserId, 'exit_v2.completed', 'Exit completed', 'All required offboarding work was complete and Employee Master was updated.', array('last_working_date' => $lastWorkingDate));
            $this->commitTransaction();
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw $e;
        }
        return $this->getCase($brandId, $caseId);
    }

    public function getApprovals($brandId, int $caseId): array
    {
        return $this->fetchAll('SELECT * FROM hrms_exit_v2_approvals WHERE brand_id=? AND exit_case_id=? ORDER BY decided_at DESC,id DESC', array($brandId, $caseId));
    }

    public function getActivity($brandId, int $caseId, int $limit = 100): array
    {
        $limit = $this->safeLimit($limit, 100, 250);
        return $this->fetchAll(
            "SELECT a.*,u.display_name AS actor_name
             FROM hrms_exit_v2_activity a
             LEFT JOIN hrms_users u ON u.id=a.actor_user_id AND u.brand_id=a.brand_id
             WHERE a.brand_id=? AND a.exit_case_id=?
             ORDER BY a.created_at DESC,a.id DESC LIMIT {$limit}",
            array($brandId, $caseId)
        );
    }

    private function generateTasksFromTemplates($brandId, int $caseId, string $lwd, string $exitType, ?int $managerId, ?int $hrOwnerId, int $employeeId): int
    {
        $existing = $this->fetchOne('SELECT COUNT(*) AS total FROM hrms_exit_v2_tasks WHERE brand_id=? AND exit_case_id=?', array($brandId, $caseId));
        if ((int) ($existing['total'] ?? 0) > 0) {
            return (int) ($existing['total'] ?? 0);
        }

        $brandTemplates = $this->fetchAll(
            "SELECT * FROM hrms_exit_v2_task_templates
             WHERE brand_id=? AND is_active=1 AND exit_type IN ('all',?)
             ORDER BY sort_order,id",
            array($brandId, $exitType)
        );
        // Company-specific entries override matching system defaults without
        // accidentally deleting all defaults when one custom task is added.
        $systemTemplates = $this->fetchAll(
            "SELECT * FROM hrms_exit_v2_task_templates WHERE brand_id IS NULL AND exit_type IN ('all',?) ORDER BY sort_order,id", array($exitType)
        );
        $allOverrides = $this->fetchAll(
            "SELECT * FROM hrms_exit_v2_task_templates WHERE brand_id=? AND exit_type IN ('all',?) ORDER BY sort_order,id", array($brandId,$exitType)
        );
        $effective = array();
        foreach ($systemTemplates as $item) $effective[$item['template_key'].':'.$item['task_key']] = $item;
        foreach ($allOverrides as $item) $effective[$item['template_key'].':'.$item['task_key']] = $item;
        $templates = array_values(array_filter($effective, static function($item){return (int)$item['is_active']===1;}));
        usort($templates, static function($a,$b){return ((int)$a['sort_order'] <=> (int)$b['sort_order']);});

        $created = 0;
        foreach ($templates as $template) {
            $dueDate = $this->offsetDate($lwd, (int) ($template['due_offset_days'] ?? 0));
            $ownerRule = (string) ($template['owner_rule'] ?? 'unassigned');
            $ownerEmployeeId = null;
            if ($ownerRule === 'manager') {
                $ownerEmployeeId = $managerId;
            } elseif ($ownerRule === 'hr_owner') {
                $ownerEmployeeId = $hrOwnerId;
            } elseif ($ownerRule === 'employee') {
                $ownerEmployeeId = $employeeId > 0 ? $employeeId : null;
            }
            $ownerDepartmentId = null;
            if ($ownerRule === 'department') {
                $ownerDepartmentId = $this->resolveDepartmentByKey($brandId, (string) ($template['department_key'] ?? ''));
            }

            $id = $this->insertRow('hrms_exit_v2_tasks', array(
                'brand_id' => $brandId,
                'exit_case_id' => $caseId,
                'template_id' => (int) ($template['id'] ?? 0) ?: null,
                'workstream' => (string) ($template['workstream'] ?? 'hr'),
                'task_key' => $this->nullIfEmpty($template['task_key'] ?? ''),
                'title' => (string) ($template['title'] ?? 'Offboarding task'),
                'description' => $this->nullIfEmpty($template['description'] ?? ''),
                'owner_type' => $ownerRule,
                'owner_employee_id' => $ownerEmployeeId,
                'owner_department_id' => $ownerDepartmentId,
                'due_date' => $dueDate,
                'is_required' => !empty($template['is_required']) ? 1 : 0,
                'status' => 'pending',
                'proof_mode' => (string) ($template['proof_mode'] ?? 'optional'),
                'sort_order' => (int) ($template['sort_order'] ?? 100),
                'created_at' => $this->now(),
                'updated_at' => $this->now(),
            ));
            if ($id <= 0) {
                throw new \RuntimeException('Unable to generate the Exit V2 offboarding checklist.');
            }
            $created++;
        }
        return $created;
    }

    private function completeEmployeeMasterHandoff($brandId, int $employeeId, int $caseId, string $exitType, string $lastWorkingDate, int $actorUserId): void
    {
        // One owner for Employee Master lifecycle/assignments. The parent Exit
        // transaction remains open; do not commit through the handoff service.
        $result = (new \App\Services\HRMS\Employees\ExitEmployeeHandoffService())->completeExit(
            $brandId, $employeeId, $actorUserId, $lastWorkingDate, $caseId, $exitType, false
        );
        if (empty($result['success'])) {
            throw new \LogicException((string) ($result['message'] ?? 'Employee Master Exit handoff failed.'));
        }
    }

    private function assertRequiredTasksComplete($brandId, int $caseId): void
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS remaining FROM hrms_exit_v2_tasks
             WHERE brand_id=? AND exit_case_id=? AND is_required=1 AND status NOT IN ('completed','skipped')",
            array($brandId, $caseId)
        );
        if ((int) ($row['remaining'] ?? 0) > 0) {
            throw new \LogicException('Required offboarding tasks are still incomplete.');
        }
    }

    private function requireCase($brandId, int $caseId): array
    {
        $case = $this->fetchOne('SELECT * FROM hrms_exit_v2_cases WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $caseId));
        if (empty($case)) {
            throw new \InvalidArgumentException('Exit V2 case was not found.');
        }
        return $case;
    }

    private function recordActivity($brandId, int $caseId, int $actorUserId, string $eventKey, string $title, string $description, array $metadata): void
    {
        $this->insertRow('hrms_exit_v2_activity', array(
            'brand_id' => $brandId,
            'exit_case_id' => $caseId,
            'event_key' => $eventKey,
            'title' => $title,
            'description' => $description !== '' ? $description : null,
            'actor_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'metadata_json' => !empty($metadata) ? json_encode($metadata, JSON_UNESCAPED_SLASHES) : null,
            'created_at' => $this->now(),
        ));
    }

    private function syncLinkedRequestStatus($brandId, int $caseId, string $status, int $actorUserId, string $note = ''): void
    {
        $allowed = array('pending', 'approved', 'rejected', 'cancelled', 'under_intake_review', 'returned_for_information', 'converted_to_exit', 'converted_to_hr_case');
        if (!in_array($status, $allowed, true)) {
            throw new \LogicException('The linked employee request cannot be updated to status ' . $status . '.');
        }
        $request = $this->fetchOne(
            "SELECT id FROM hrms_requests WHERE brand_id=? AND request_type='exit_request'
             AND linked_module='exit_management_v2' AND linked_record_id=?
             ORDER BY id DESC LIMIT 1",
            array($brandId, $caseId)
        );
        if (empty($request['id'])) {
            return;
        }
        $this->updateRows('hrms_requests', array(
            'status' => $status,
            'reviewed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'reviewed_at' => $this->now(),
            'admin_note' => trim($note) !== '' ? trim($note) : null,
            'updated_at' => $this->now(),
        ), array('id' => (int) $request['id'], 'brand_id' => $brandId));
    }

    private function decodeRequestPayload($value): array
    {
        if (is_array($value)) {
            return $value;
        }
        $value = trim((string) $value);
        if ($value === '') {
            return array();
        }
        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : array();
    }

    private function normalizeExitType($value): string
    {
        $value = strtolower(trim((string) $value));
        if (!in_array($value, self::EXIT_TYPES, true)) {
            throw new \InvalidArgumentException('Invalid exit type.');
        }
        return $value;
    }

    private function optionalDate($value, string $label): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $timestamp = strtotime($value);
        if (!$timestamp) {
            throw new \InvalidArgumentException($label . ' is invalid.');
        }
        return date('Y-m-d', $timestamp);
    }

    private function nullablePositiveInt($value): ?int
    {
        $value = (int) $value;
        return $value > 0 ? $value : null;
    }

    private function offsetDate(string $date, int $offsetDays): string
    {
        $timestamp = strtotime($date . ' ' . ($offsetDays >= 0 ? '+' : '') . $offsetDays . ' days');
        return date('Y-m-d', $timestamp ?: strtotime($date));
    }

    private function inferManagerEmployeeId($brandId, int $employeeId): ?int
    {
        $assignment = $this->fetchOne(
            "SELECT reports_to_user_id
             FROM hrms_employee_job_assignments
             WHERE brand_id=? AND user_id=? AND status='active' AND reports_to_user_id IS NOT NULL
             ORDER BY effective_from DESC,id DESC LIMIT 1",
            array($brandId, $employeeId)
        );
        $managerId = (int) ($assignment['reports_to_user_id'] ?? 0);
        if ($managerId <= 0) {
            return null;
        }
        $manager = $this->fetchOne(
            "SELECT id FROM hrms_users WHERE brand_id=? AND id=? AND status='active' LIMIT 1",
            array($brandId, $managerId)
        );
        return !empty($manager['id']) ? (int) $manager['id'] : null;
    }

    private function resolveDepartmentByKey($brandId, string $key): ?int
    {
        $key = strtolower(trim($key));
        if ($key === '') {
            return null;
        }
        $patterns = array(
            'it' => array('%information technology%', '%technology%', '%it%'),
            'admin' => array('%administration%', '%admin%'),
            'finance' => array('%finance%', '%accounts%'),
        );
        if (!isset($patterns[$key])) {
            return null;
        }
        foreach ($patterns[$key] as $pattern) {
            $row = $this->fetchOne(
                'SELECT id FROM hrms_departments WHERE brand_id=? AND LOWER(department_name) LIKE ? ORDER BY id ASC LIMIT 1',
                array($brandId, $pattern)
            );
            if (!empty($row['id'])) {
                return (int) $row['id'];
            }
        }
        return null;
    }

    private function displayStage(array $case): string
    {
        $status = (string) ($case['status'] ?? 'draft');
        if ($status === 'completed') {
            return 'completed';
        }
        if ($status === 'offboarding' || ($status === 'on_hold' && !empty($case['approved_at']))) {
            return 'offboarding';
        }
        if ($status === 'submitted' || $status === 'draft' || $status === 'rejected' || $status === 'cancelled') {
            return 'review';
        }
        return $status;
    }

    private function progressFromRow(array $row): array
    {
        $required = (int) ($row['required_tasks'] ?? 0);
        $completed = (int) ($row['required_complete'] ?? 0);
        return array(
            'required' => $required,
            'completed' => $completed,
            'remaining' => max(0, $required - $completed),
            'percent' => $required > 0 ? (int) round(($completed / $required) * 100) : 0,
        );
    }

    private function calculateProgress(array $tasks): array
    {
        $required = 0;
        $completed = 0;
        $total = count($tasks);
        foreach ($tasks as $task) {
            if (!empty($task['is_required'])) {
                $required++;
                if (in_array((string) ($task['status'] ?? ''), array('completed','skipped'), true)) {
                    $completed++;
                }
            }
        }
        return array(
            'total' => $total,
            'required' => $required,
            'completed' => $completed,
            'remaining' => max(0, $required - $completed),
            'percent' => $required > 0 ? (int) round(($completed / $required) * 100) : 0,
        );
    }

    private function employeeStatusForExitType(string $exitType): string
    {
        $map = array(
            'resignation' => 'resigned',
            'termination' => 'terminated',
            'retirement' => 'retired',
            'contract_end' => 'contract_completed',
            'other' => 'inactive',
        );
        if (!isset($map[$exitType])) {
            throw new \InvalidArgumentException('Employee Master does not support this Exit V2 type.');
        }
        return $map[$exitType];
    }
}
