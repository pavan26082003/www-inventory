<?php

namespace App\Models\HRMS\HrCases;

use App\Models\HRMS\HRMSBaseModel;
use App\Services\HRMS\HrCases\HrCaseAuditService;
use App\Services\HRMS\HrCases\HrCaseDecisionService;
use App\Services\HRMS\HrCases\HrCaseInvestigationService;
use App\Services\HRMS\HrCases\HrCasePermissionResolver;
use App\Services\HRMS\HrCases\HrCaseStateMachineService;
use App\Services\HRMS\HrCases\HrCaseVocabularyService;

/** HR Cases / Employee Relations aggregate model. PHP 7.4 compatible. */
class HrCaseModel extends HRMSBaseModel
{
    /**
     * Compact menu probe: does this employee currently have a governed
     * employee-facing ER self-service reason?
     *
     * Safe signals only (no confidential allegation / investigation leak):
     * - Own statement in requested/draft
     * - Subject disciplinary warning issued and not yet acknowledged
     *
     * Case membership alone (reporter / affected / subject / witness) is NOT enough.
     */
    public function employeeHasGovernedSelfServiceReason(int $brandId, int $userId): bool
    {
        if ($brandId <= 0 || $userId <= 0) {
            return false;
        }

        $statement = $this->fetchOne(
            "SELECT s.id
             FROM hrms_hr_case_statements s
             INNER JOIN hrms_hr_cases c
               ON c.id = s.case_id AND c.brand_id = s.brand_id
             WHERE s.brand_id = ?
               AND s.participant_user_id = ?
               AND s.status IN ('requested', 'draft')
               AND c.status NOT IN ('cancelled')
             LIMIT 1",
            array($brandId, $userId)
        );
        if (!empty($statement['id'])) {
            return true;
        }

        // Subject has an issued disciplinary warning awaiting acknowledgement.
        $warning = $this->fetchOne(
            "SELECT a.id
             FROM hrms_hr_case_actions a
             INNER JOIN hrms_hr_cases c
               ON c.id = a.case_id AND c.brand_id = a.brand_id
             WHERE a.brand_id = ?
               AND c.primary_subject_user_id = ?
               AND a.action_code IN ('written_warning', 'final_warning')
               AND a.status IN ('pending', 'in_progress', 'completed')
               AND c.status NOT IN ('cancelled')
               AND EXISTS (
                   SELECT 1 FROM hrms_hr_case_events ei
                   WHERE ei.brand_id = a.brand_id
                     AND ei.case_id = a.case_id
                     AND ei.event_key = 'hr_case.action.warning_issued'
                     AND CAST(JSON_UNQUOTE(JSON_EXTRACT(ei.metadata_json, '$.action_id')) AS UNSIGNED) = a.id
               )
               AND NOT EXISTS (
                   SELECT 1 FROM hrms_hr_case_events ea
                   WHERE ea.brand_id = a.brand_id
                     AND ea.case_id = a.case_id
                     AND ea.event_key = 'hr_case.action.warning_acknowledged'
                     AND CAST(JSON_UNQUOTE(JSON_EXTRACT(ea.metadata_json, '$.action_id')) AS UNSIGNED) = a.id
               )
             LIMIT 1",
            array($brandId, $userId)
        );

        return !empty($warning['id']);
    }

    public function createCase(int $brandId, int $actorId, array $payload): array
    {
        if ($brandId <= 0) {
            throw new \InvalidArgumentException('Brand id is required.');
        }
        $typeKey = trim((string) ($payload['case_type_key'] ?? ''));
        $title = trim((string) ($payload['title'] ?? ''));
        $allegation = trim((string) ($payload['allegation'] ?? ''));
        if ($typeKey === '' || $title === '' || $allegation === '') {
            throw new \InvalidArgumentException('Case type, title, and allegation are required.');
        }

        $type = $this->resolveCaseType($brandId, $typeKey);
        if (empty($type)) {
            throw new \InvalidArgumentException('Unknown or inactive case type.');
        }

        $status = $this->pick($payload['status'] ?? 'submitted', array('draft', 'submitted'), 'submitted');
        $confidentiality = $this->pick(
            $payload['confidentiality'] ?? ($type['default_confidentiality'] ?? 'restricted'),
            array('standard', 'restricted', 'highly_confidential'),
            (string) ($type['default_confidentiality'] ?? 'restricted')
        );
        $severity = $this->pick(
            $payload['severity'] ?? ($type['default_severity'] ?? 'medium'),
            array('low', 'medium', 'high', 'critical'),
            (string) ($type['default_severity'] ?? 'medium')
        );
        $priority = $this->pick($payload['priority'] ?? 'normal', array('low', 'normal', 'high', 'critical'), 'normal');

        $reporterId = (int) ($payload['reporter_user_id'] ?? $actorId);
        $subjectId = (int) ($payload['primary_subject_user_id'] ?? ($payload['subject_user_id'] ?? 0));
        $affectedId = (int) ($payload['primary_affected_user_id'] ?? ($payload['affected_user_id'] ?? 0));
        $this->assertUserInBrand($brandId, $reporterId, 'Reporter');
        $this->assertUserInBrand($brandId, $subjectId, 'Primary subject');
        $this->assertUserInBrand($brandId, $affectedId, 'Primary affected employee');
        if (!empty($payload['case_owner_user_id'])) {
            $this->assertUserInBrand($brandId, (int) $payload['case_owner_user_id'], 'Case owner');
        }
        if (!empty($payload['investigator_user_id'])) {
            $this->assertUserInBrand($brandId, (int) $payload['investigator_user_id'], 'Investigator');
        }

        $now = $this->now();
        $sla = $this->seedSlaDueDates($brandId, $typeKey, $severity, $now, $type);

        $insert = array(
            'brand_id' => $brandId,
            'case_number' => 'PENDING',
            'case_type_key' => $typeKey,
            'title' => $title,
            'summary' => $this->nullIfEmpty($payload['summary'] ?? ''),
            'allegation' => $allegation,
            'status' => $status,
            'prior_status' => null,
            'confidentiality' => $confidentiality,
            'severity' => $severity,
            'priority' => $priority,
            'source_module' => $this->nullIfEmpty($payload['source_module'] ?? 'hr_cases'),
            'source_reference' => $this->nullIfEmpty($payload['source_reference'] ?? ''),
            'branch_id' => !empty($payload['branch_id']) ? (int) $payload['branch_id'] : null,
            'department_id' => !empty($payload['department_id']) ? (int) $payload['department_id'] : null,
            'reporter_user_id' => $reporterId > 0 ? $reporterId : null,
            'primary_subject_user_id' => $subjectId > 0 ? $subjectId : null,
            'primary_affected_user_id' => $affectedId > 0 ? $affectedId : null,
            'case_owner_user_id' => !empty($payload['case_owner_user_id']) ? (int) $payload['case_owner_user_id'] : null,
            'investigator_user_id' => !empty($payload['investigator_user_id']) ? (int) $payload['investigator_user_id'] : null,
            'opened_at' => $status === 'submitted' ? $now : null,
            'due_at' => $sla['due_at'],
            'investigation_due_at' => $sla['investigation_due_at'],
            'decision_due_at' => $sla['decision_due_at'],
            'conflict_of_interest_flag' => !empty($payload['conflict_of_interest_flag']) ? 1 : 0,
            'version_no' => 1,
            'next_action' => $status === 'draft' ? 'Complete and submit case' : 'Start HR review',
            'created_by_user_id' => $actorId > 0 ? $actorId : null,
            'updated_by_user_id' => $actorId > 0 ? $actorId : null,
            'created_at' => $now,
            'updated_at' => $now,
        );
        if (!empty($payload['source_request_id'])) {
            $insert['source_request_id'] = (int) $payload['source_request_id'];
        }

        $id = $this->insertRow('hrms_hr_cases', $insert);
        if ($id <= 0) {
            throw new \RuntimeException('Unable to create HR Case.');
        }

        $caseNumber = 'ERC-' . date('Y') . '-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
        $this->updateRows(
            'hrms_hr_cases',
            array('case_number' => $caseNumber, 'updated_at' => $now),
            array('id' => $id, 'brand_id' => $brandId)
        );

        if ($reporterId > 0) {
            $this->addParticipantQuiet($brandId, $id, array(
                'user_id' => $reporterId,
                'participant_role' => 'reporter',
                'is_primary' => 1,
            ));
        }
        if ($subjectId > 0) {
            $this->addParticipantQuiet($brandId, $id, array(
                'user_id' => $subjectId,
                'participant_role' => 'subject',
                'is_primary' => 1,
            ));
        }
        if ($affectedId > 0) {
            $this->addParticipantQuiet($brandId, $id, array(
                'user_id' => $affectedId,
                'participant_role' => 'affected',
                'is_primary' => 1,
            ));
        }

        (new HrCaseAuditService())->record(
            $brandId,
            $id,
            'hr_case.created',
            'HR Case created',
            $actorId,
            array(
                'actor_role' => 'hr',
                'after' => array('case_number' => $caseNumber, 'status' => $status, 'case_type_key' => $typeKey),
                'metadata' => array(
                    'severity' => $severity,
                    'confidentiality' => $confidentiality,
                    'source_request_id' => (int) ($payload['source_request_id'] ?? 0),
                ),
            )
        );

        return $this->getCaseStrict($brandId, $id);
    }

    public function getCaseList(int $brandId, array $filters, int $page = 1, int $perPage = 25): array
    {
        $page = max(1, $page);
        $perPage = $this->safeLimit($perPage, 25, 100);
        $offset = ($page - 1) * $perPage;

        $mode = (string) ($filters['_scope_mode'] ?? 'full');
        $actorId = (int) ($filters['_actor_user_id'] ?? 0);
        $canConfidential = !empty($filters['_can_view_confidential']);
        $permissions = isset($filters['_permissions']) && is_array($filters['_permissions'])
            ? $filters['_permissions']
            : array();

        $where = array('c.brand_id = ?');
        $params = array($brandId);

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '') {
            $where[] = 'c.status = ?';
            $params[] = $status;
        }
        $typeKey = trim((string) ($filters['case_type_key'] ?? ''));
        if ($typeKey !== '') {
            $where[] = 'c.case_type_key = ?';
            $params[] = $typeKey;
        }
        $severity = trim((string) ($filters['severity'] ?? ''));
        if ($severity !== '') {
            $where[] = 'c.severity = ?';
            $params[] = $severity;
        }
        $q = trim((string) ($filters['q'] ?? ($filters['search'] ?? '')));
        if ($q !== '') {
            $where[] = '(c.case_number LIKE ? OR c.title LIKE ? OR c.summary LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $queue = trim((string) ($filters['queue'] ?? ''));
        if ($queue === 'inbox') {
            $where[] = "c.status IN ('submitted','triage')";
        } elseif ($queue === 'investigations') {
            $where[] = "c.status IN ('assigned','investigation','awaiting_response')";
            // Investigators without triage/manage focus on assigned workload.
            if (
                $actorId > 0
                && !HrCasePermissionResolver::can($permissions, 'hr_cases.manage')
                && !HrCasePermissionResolver::can($permissions, 'hr_cases.triage')
                && HrCasePermissionResolver::can($permissions, 'hr_cases.investigate')
            ) {
                $where[] = '(c.investigator_user_id = ? OR c.case_owner_user_id = ?)';
                $params[] = $actorId;
                $params[] = $actorId;
            }
        } elseif ($queue === 'decisions') {
            $where[] = "c.status IN ('decision_pending','action_pending')";
        } elseif ($queue === 'terminal') {
            $where[] = "c.status IN ('closed','cancelled')";
        } elseif ($queue === 'attention') {
            $where[] = "(
                c.status IN ('submitted','triage','decision_pending','awaiting_response')
                OR c.severity IN ('critical','high')
                OR (
                    (c.status='action_pending' AND EXISTS (
                        SELECT 1 FROM hrms_hr_case_actions attention_action
                        WHERE attention_action.brand_id=c.brand_id AND attention_action.case_id=c.id
                          AND attention_action.status IN ('pending','in_progress')
                          AND attention_action.due_at IS NOT NULL AND attention_action.due_at < NOW()
                    ))
                    OR (c.status<>'action_pending' AND c.due_at IS NOT NULL AND c.due_at < NOW() AND c.status NOT IN ('closed','cancelled','resolved'))
                )
            )";
            $where[] = "c.status NOT IN ('closed','cancelled','resolved')";
        } elseif ($queue === 'self_actions') {
            // Employee self-service is intentionally action-only. Do not turn this
            // queue into a discoverable list of every ER case where the employee
            // happens to be reporter/affected/subject.
            $where[] = "(
                EXISTS (
                    SELECT 1 FROM hrms_hr_case_statements self_stmt
                    WHERE self_stmt.brand_id=c.brand_id
                      AND self_stmt.case_id=c.id
                      AND self_stmt.participant_user_id=?
                      AND self_stmt.status IN ('requested','draft')
                )
                OR (
                    c.primary_subject_user_id=?
                    AND EXISTS (
                        SELECT 1 FROM hrms_hr_case_actions self_warning
                        WHERE self_warning.brand_id=c.brand_id
                          AND self_warning.case_id=c.id
                          AND self_warning.action_code IN ('written_warning','final_warning')
                          AND self_warning.status IN ('pending','in_progress','completed')
                          AND EXISTS (
                              SELECT 1 FROM hrms_hr_case_events self_issue
                              WHERE self_issue.brand_id=self_warning.brand_id
                                AND self_issue.case_id=self_warning.case_id
                                AND self_issue.event_key='hr_case.action.warning_issued'
                                AND CAST(JSON_UNQUOTE(JSON_EXTRACT(self_issue.metadata_json, '$.action_id')) AS UNSIGNED)=self_warning.id
                          )
                          AND NOT EXISTS (
                              SELECT 1 FROM hrms_hr_case_events self_ack
                              WHERE self_ack.brand_id=self_warning.brand_id
                                AND self_ack.case_id=self_warning.case_id
                                AND self_ack.event_key='hr_case.action.warning_acknowledged'
                                AND CAST(JSON_UNQUOTE(JSON_EXTRACT(self_ack.metadata_json, '$.action_id')) AS UNSIGNED)=self_warning.id
                          )
                    )
                )
            )";
            $params[] = $actorId;
            $params[] = $actorId;
        }

        if (!empty($filters['overdue']) || $queue === 'overdue') {
            $where[] = "(
                (c.status='action_pending' AND EXISTS (
                    SELECT 1 FROM hrms_hr_case_actions overdue_action
                    WHERE overdue_action.brand_id=c.brand_id AND overdue_action.case_id=c.id
                      AND overdue_action.status IN ('pending','in_progress')
                      AND overdue_action.due_at IS NOT NULL AND overdue_action.due_at < NOW()
                ))
                OR (c.status<>'action_pending' AND c.due_at IS NOT NULL AND c.due_at < NOW() AND c.status NOT IN ('closed','cancelled','resolved'))
            )";
        }

        if ($mode === 'self') {
            $where[] = '(c.reporter_user_id = ? OR c.primary_affected_user_id = ? OR c.primary_subject_user_id = ?)';
            $params[] = $actorId;
            $params[] = $actorId;
            $params[] = $actorId;
        } elseif ($mode === 'manager') {
            if ($actorId <= 0) {
                return array(
                    'rows' => array(),
                    'pagination' => array('page' => $page, 'per_page' => $perPage, 'total' => 0, 'total_pages' => 0),
                    'scope_mode' => $mode,
                );
            }
            // Manager visibility is explicit, not broad hierarchy browsing:
            // - concerns personally raised by the manager; or
            // - cases where HR explicitly added the manager as an active manager participant.
            // A manager who is the subject can never discover the case through this scope.
            $where[] = '(c.primary_subject_user_id IS NULL OR c.primary_subject_user_id <> ?)';
            $params[] = $actorId;
            $managerView = trim((string) ($filters['manager_view'] ?? 'concerns'));
            if ($managerView === 'requires') {
                $where[] = "EXISTS (
                    SELECT 1 FROM hrms_hr_case_participants manager_scope
                    WHERE manager_scope.brand_id=c.brand_id
                      AND manager_scope.case_id=c.id
                      AND manager_scope.user_id=?
                      AND manager_scope.participant_role='manager'
                      AND manager_scope.status='active'
                )";
                $params[] = $actorId;
            } else {
                $where[] = 'c.reporter_user_id = ?';
                $params[] = $actorId;
            }
        } elseif ($mode === 'investigator') {
            $where[] = '(c.investigator_user_id = ? OR c.case_owner_user_id = ?)';
            $params[] = $actorId;
            $params[] = $actorId;
        } elseif ($mode === 'approver') {
            $where[] = 'EXISTS (SELECT 1 FROM hrms_hr_case_approvals scope_approval WHERE scope_approval.brand_id=c.brand_id AND scope_approval.case_id=c.id AND scope_approval.approver_user_id=?)';
            $params[] = $actorId;
        } elseif ($mode === 'decision') {
            $where[] = 'c.case_owner_user_id = ?';
            $params[] = $actorId;
        } elseif ($mode === 'none') {
            return array(
                'rows' => array(),
                'pagination' => array('page' => $page, 'per_page' => $perPage, 'total' => 0, 'total_pages' => 0),
                'scope_mode' => $mode,
            );
        }

        // Employee-safe self scope and an explicitly assigned investigator are allowed to
        // know their own highly-confidential case exists. Other non-confidential actors
        // must not discover highly-confidential cases through lists/counts.
        if (
            !$canConfidential
            && !HrCasePermissionResolver::can($permissions, 'hr_cases.confidential.view')
            && !in_array($mode, array('self', 'investigator'), true)
        ) {
            $where[] = "c.confidentiality <> 'highly_confidential'";
        }

        $ownerFocus = (int) ($filters['owner_user_id'] ?? 0);
        if ($ownerFocus <= 0 && !empty($filters['assigned_to_me'])) {
            $ownerFocus = $actorId;
        }
        if ($ownerFocus > 0) {
            $where[] = '(c.case_owner_user_id = ? OR c.investigator_user_id = ?)';
            $params[] = $ownerFocus;
            $params[] = $ownerFocus;
        }

        // Employee Master may deep-link authorized HR into Employee Relations for a
        // specific employee. This filter never expands the actor's existing case scope;
        // it only narrows the already-authorized result set to cases where the employee
        // is a primary person or an active participant.
        $personUserId = (int) ($filters['person_user_id'] ?? 0);
        if ($personUserId > 0) {
            $where[] = "(c.reporter_user_id = ? OR c.primary_subject_user_id = ? OR c.primary_affected_user_id = ? OR EXISTS (
                SELECT 1 FROM hrms_hr_case_participants person_scope
                WHERE person_scope.brand_id=c.brand_id
                  AND person_scope.case_id=c.id
                  AND person_scope.user_id=?
                  AND person_scope.status='active'
            ))";
            $params[] = $personUserId;
            $params[] = $personUserId;
            $params[] = $personUserId;
            $params[] = $personUserId;
        }

        $whereSql = implode(' AND ', $where);
        $countRow = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM hrms_hr_cases c WHERE {$whereSql}",
            $params
        );
        $total = (int) ($countRow['total'] ?? 0);

        $listParams = $params;
        $listParams[] = $perPage;
        $listParams[] = $offset;
        $rows = $this->fetchAll(
            "SELECT c.id, c.brand_id, c.case_number, c.case_type_key, c.title, c.summary,
                    c.allegation, c.status, c.confidentiality, c.severity, c.priority,
                    c.reporter_user_id, c.primary_subject_user_id, c.primary_affected_user_id,
                    c.case_owner_user_id, c.investigator_user_id,
                    reporter.display_name AS reporter_name, reporter.employee_code AS reporter_employee_code,
                    subject_user.display_name AS subject_name, subject_user.employee_code AS subject_employee_code,
                    affected.display_name AS affected_name, affected.employee_code AS affected_employee_code,
                    owner_user.display_name AS owner_name, owner_user.employee_code AS owner_employee_code,
                    investigator.display_name AS investigator_name, investigator.employee_code AS investigator_employee_code,
                    c.opened_at, c.due_at, c.investigation_due_at, c.decision_due_at,
                    c.resolved_at, c.closed_at, c.next_action, c.version_no, c.created_at, c.updated_at
             FROM hrms_hr_cases c
             LEFT JOIN hrms_users reporter ON reporter.id=c.reporter_user_id AND reporter.brand_id=c.brand_id
             LEFT JOIN hrms_users subject_user ON subject_user.id=c.primary_subject_user_id AND subject_user.brand_id=c.brand_id
             LEFT JOIN hrms_users affected ON affected.id=c.primary_affected_user_id AND affected.brand_id=c.brand_id
             LEFT JOIN hrms_users owner_user ON owner_user.id=c.case_owner_user_id AND owner_user.brand_id=c.brand_id
             LEFT JOIN hrms_users investigator ON investigator.id=c.investigator_user_id AND investigator.brand_id=c.brand_id
             WHERE {$whereSql}
             ORDER BY c.updated_at DESC, c.id DESC
             LIMIT ? OFFSET ?",
            $listParams
        );

        $rows = $this->decorateOperationalPresentationForList($brandId, $rows);
        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->redactListRow($row, $canConfidential || HrCasePermissionResolver::can($permissions, 'hr_cases.confidential.view'), $mode, $actorId);
        }

        return array(
            'rows' => $out,
            'pagination' => array(
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $perPage > 0 ? (int) ceil($total / $perPage) : 0,
            ),
            'scope_mode' => $mode,
        );
    }


    /**
     * Permission-scoped Employee Relations summary for Employee Master.
     *
     * This is intentionally a compact context projection, not a second case-management
     * surface. It never exposes allegation/evidence/witness content and it derives formal
     * history only from finalized, governed outcomes where the employee is the case subject.
     */
    public function getEmployeeMasterRelationsSummary(
        int $brandId,
        int $employeeId,
        int $actorUserId,
        array $permissions
    ): array {
        $empty = array(
            'permitted_case_count' => 0,
            'active_case_count' => 0,
            'closed_case_count' => 0,
            'open_corrective_action_count' => 0,
            'formal_action_count' => 0,
            'recent_cases' => array(),
            'formal_history' => array(),
        );

        if ($brandId <= 0 || $employeeId <= 0 || $actorUserId <= 0) {
            return $empty;
        }

        $scopeMode = HrCasePermissionResolver::scopeMode($permissions);
        if (!in_array($scopeMode, array('full', 'operations'), true)) {
            return $empty;
        }

        $canConfidential = HrCasePermissionResolver::can($permissions, 'hr_cases.confidential.view');
        $list = $this->getCaseList($brandId, array(
            '_scope_mode' => $scopeMode,
            '_actor_user_id' => $actorUserId,
            '_can_view_confidential' => $canConfidential,
            '_permissions' => $permissions,
            'person_user_id' => $employeeId,
        ), 1, 5);

        $rows = isset($list['rows']) && is_array($list['rows']) ? $list['rows'] : array();
        $empty['permitted_case_count'] = (int) (($list['pagination']['total'] ?? 0));

        // Full/operations are the only Employee Master modes allowed above. They are
        // brand-wide HR scopes in getCaseList(), with highly-confidential discovery still
        // controlled by the explicit confidential permission. Use the same boundary for
        // exact profile counts so the KPI projection cannot widen access.
        $personWhere = "(c.reporter_user_id=? OR c.primary_subject_user_id=? OR c.primary_affected_user_id=? OR EXISTS (
            SELECT 1 FROM hrms_hr_case_participants profile_person
            WHERE profile_person.brand_id=c.brand_id
              AND profile_person.case_id=c.id
              AND profile_person.user_id=?
              AND profile_person.status='active'
        ))";
        $confidentialWhere = $canConfidential ? '' : " AND c.confidentiality <> 'highly_confidential'";
        $countRow = $this->fetchOne(
            "SELECT COUNT(*) AS permitted_total,
                    SUM(CASE WHEN c.status IN ('draft','submitted','triage','assigned','investigation','awaiting_response','decision_pending','action_pending','on_hold') THEN 1 ELSE 0 END) AS active_total,
                    SUM(CASE WHEN c.status IN ('resolved','closed') THEN 1 ELSE 0 END) AS closed_total
             FROM hrms_hr_cases c
             WHERE c.brand_id=? AND {$personWhere}{$confidentialWhere}",
            array($brandId, $employeeId, $employeeId, $employeeId, $employeeId)
        );
        $empty['permitted_case_count'] = (int) ($countRow['permitted_total'] ?? $empty['permitted_case_count']);
        $empty['active_case_count'] = (int) ($countRow['active_total'] ?? 0);
        $empty['closed_case_count'] = (int) ($countRow['closed_total'] ?? 0);

        foreach ($rows as $row) {
            $roles = array();
            if ((int) ($row['reporter_user_id'] ?? 0) === $employeeId) {
                $roles[] = 'Reporter';
            }
            if ((int) ($row['primary_affected_user_id'] ?? 0) === $employeeId) {
                $roles[] = 'Affected employee';
            }
            if ((int) ($row['primary_subject_user_id'] ?? 0) === $employeeId) {
                $roles[] = 'Subject';
            }
            $empty['recent_cases'][] = array(
                'id' => (int) ($row['id'] ?? 0),
                'case_number' => (string) ($row['case_number'] ?? ''),
                'case_type_key' => (string) ($row['case_type_key'] ?? ''),
                'status' => (string) ($row['status'] ?? ''),
                'severity' => (string) ($row['severity'] ?? ''),
                'confidentiality' => (string) ($row['confidentiality'] ?? ''),
                'relationship' => !empty($roles) ? implode(' + ', $roles) : 'Participant',
                'updated_at' => (string) ($row['updated_at'] ?? ''),
            );
        }

        // Formal Employee Master history is deliberately narrower than case history.
        // Only finalized actions against the employee as Subject are projected. A mere
        // allegation, an unsubstantiated case, or a no-action result never becomes a
        // disciplinary/profile outcome.
        $formalCodes = array(
            'coaching', 'mediation', 'written_warning', 'final_warning', 'monitoring',
            'training', 'transfer', 'pip_referral', 'separation', 'termination',
            'dismissal', 'absconding', 'other_corrective_action',
        );
        $labels = array();
        foreach (HrCaseVocabularyService::actionOptions() as $option) {
            $value = (string) ($option['value'] ?? '');
            if ($value !== '') {
                $labels[$value] = (string) ($option['label'] ?? $value);
            }
        }

        $codePlaceholders = implode(',', array_fill(0, count($formalCodes), '?'));
        $params = array_merge(array($brandId, $employeeId), $formalCodes);
        $actions = $this->fetchAll(
            "SELECT a.id, a.case_id, a.action_code, a.action_label, a.status, a.due_at, a.completed_at,
                    a.created_at, a.updated_at, c.case_number, c.confidentiality, d.status AS decision_status
             FROM hrms_hr_case_actions a
             INNER JOIN hrms_hr_cases c ON c.id=a.case_id AND c.brand_id=a.brand_id
             LEFT JOIN hrms_hr_case_decisions d ON d.id=a.decision_id AND d.brand_id=a.brand_id
             WHERE a.brand_id=?
               AND c.primary_subject_user_id=?
               AND a.action_code IN ({$codePlaceholders})
               AND a.status <> 'cancelled'
               AND (a.decision_id IS NULL OR d.status='finalized'){$confidentialWhere}
             ORDER BY COALESCE(a.completed_at, a.updated_at, a.created_at) DESC, a.id DESC",
            $params
        );

        foreach ($actions as $action) {
            $status = (string) ($action['status'] ?? 'pending');
            if (in_array($status, array('pending', 'in_progress'), true)) {
                $empty['open_corrective_action_count']++;
            }
        }
        $empty['formal_action_count'] = count($actions);

        foreach (array_slice($actions, 0, 6) as $action) {
            $code = (string) ($action['action_code'] ?? '');
            $status = (string) ($action['status'] ?? 'pending');
            $displayStatus = $status;
            if (in_array($code, array('written_warning', 'final_warning'), true)) {
                // Warning action completion means HR issued the warning in the
                // simplified flow. Employee receipt acknowledgement is a separate,
                // optional event and must never be inferred from action.status.
                $warningState = (new HrCaseDecisionService())->disciplinaryWarningState(
                    $brandId,
                    (int) ($action['case_id'] ?? 0),
                    (int) ($action['id'] ?? 0)
                );
                $displayStatus = (string) ($warningState['state'] ?? 'pending_issue');
            }
            $empty['formal_history'][] = array(
                'action_id' => (int) ($action['id'] ?? 0),
                'case_id' => (int) ($action['case_id'] ?? 0),
                'case_number' => (string) ($action['case_number'] ?? ''),
                'action_code' => $code,
                'action_label' => (string) ($labels[$code] ?? ($action['action_label'] ?? $code)),
                'status' => $displayStatus,
                'due_at' => (string) ($action['due_at'] ?? ''),
                'completed_at' => (string) ($action['completed_at'] ?? ''),
                'recorded_at' => (string) (($action['completed_at'] ?? '') ?: (($action['updated_at'] ?? '') ?: ($action['created_at'] ?? ''))),
            );
        }

        return $empty;
    }

    public function getCaseWorkspace(
        int $brandId,
        int $caseId,
        string $mode = 'full',
        int $actorUserId = 0,
        array $permissions = array()
    ): array
    {
        // Workspace reads are security-sensitive. Do not rely on every controller or
        // future internal caller remembering to call assertAccess() first. Resolve and
        // enforce the actor's authoritative permission scope again at the model edge,
        // then use the access result as the redaction mode.
        if ($actorUserId <= 0) {
            throw new \InvalidArgumentException('HR Case was not found.');
        }
        $access = $this->assertAccess($brandId, $caseId, $actorUserId, $permissions, '');
        $mode = (string) ($access['mode'] ?? 'none');

        $case = $this->withCasePeople($brandId, $this->getCaseStrict($brandId, $caseId));
        $eventLimit = 50;

        $participants = $this->fetchAll(
            "SELECT p.*,
                    COALESCE(NULLIF(p.display_name,''), u.display_name) AS participant_name,
                    u.employee_code AS participant_employee_code
             FROM hrms_hr_case_participants p
             LEFT JOIN hrms_users u ON u.id=p.user_id AND u.brand_id=p.brand_id
             WHERE p.brand_id=? AND p.case_id=? AND p.status='active'
             ORDER BY p.is_primary DESC, p.id ASC",
            array($brandId, $caseId)
        );
        $events = $this->fetchAll(
            "SELECT e.id, e.brand_id, e.case_id, e.event_key, e.event_title, e.description,
                    e.actor_user_id, e.actor_role, e.visibility, e.reason, e.created_at,
                    u.display_name AS actor_display_name, u.employee_code AS actor_employee_code
             FROM hrms_hr_case_events e
             LEFT JOIN hrms_users u ON u.id=e.actor_user_id AND u.brand_id=e.brand_id
             WHERE e.brand_id=? AND e.case_id=?
             ORDER BY e.id DESC
             LIMIT {$eventLimit}",
            array($brandId, $caseId)
        );
        $evidence = $this->fetchAll(
            "SELECT e.id, e.brand_id, e.case_id, e.evidence_type, e.title, e.description, e.source_label, e.reference_code,
                    e.document_id, e.related_participant_id, e.confidentiality, e.uploaded_by_user_id, e.status,
                    e.created_at, e.updated_at,
                    CASE WHEN e.content_hash IS NULL OR e.content_hash='' THEN 0 ELSE 1 END AS has_content_hash,
                    CASE WHEN d.id IS NULL THEN 0 ELSE 1 END AS file_available,
                    d.file_name AS file_name, d.mime_type AS file_mime_type, d.size_bytes AS file_size_bytes,
                    CASE WHEN d.id IS NULL THEN '' ELSE 'secure_local' END AS storage_driver
             FROM hrms_hr_case_evidence e
             LEFT JOIN hrms_documents d
               ON d.id=e.document_id AND d.brand_id=e.brand_id
              AND d.owner_type='hr_case' AND d.owner_id=e.case_id
              AND d.document_type='employee_relations_evidence' AND d.status='active'
              AND e.reference_code=CONCAT('HRMS-DOC:',d.id)
             WHERE e.brand_id=? AND e.case_id=? AND e.status='active'
             ORDER BY e.id DESC",
            array($brandId, $caseId)
        );
        $rawStatements = $this->fetchAll(
            "SELECT s.*, COALESCE(NULLIF(p.display_name,''), u.display_name) AS participant_name,
                    p.participant_role AS participant_role,
                    u.employee_code AS participant_employee_code
             FROM hrms_hr_case_statements s
             LEFT JOIN hrms_hr_case_participants p
               ON p.id=s.participant_id AND p.brand_id=s.brand_id AND p.case_id=s.case_id
             LEFT JOIN hrms_users u
               ON u.id=s.participant_user_id AND u.brand_id=s.brand_id
             WHERE s.brand_id=? AND s.case_id=?
             ORDER BY s.id DESC",
            array($brandId, $caseId)
        );
        $investigation = new HrCaseInvestigationService();
        $statementCapture = $investigation->statementCaptureMetadataMap($brandId, $caseId);
        $statements = array();
        foreach ($rawStatements as $stmt) {
            $statementId = (int) ($stmt['id'] ?? 0);
            $statements[] = $investigation->statementMetadata(
                $stmt,
                $statementCapture[$statementId] ?? array()
            );
        }
        $findings = $this->fetchAll(
            'SELECT * FROM hrms_hr_case_findings WHERE brand_id=? AND case_id=? ORDER BY is_current DESC, id DESC',
            array($brandId, $caseId)
        );
        $decisions = $this->fetchAll(
            'SELECT * FROM hrms_hr_case_decisions WHERE brand_id=? AND case_id=? ORDER BY id DESC',
            array($brandId, $caseId)
        );
        $actions = $this->fetchAll(
            "SELECT a.*, assignee.display_name AS assignee_name, assignee.employee_code AS assignee_employee_code
             FROM hrms_hr_case_actions a
             LEFT JOIN hrms_users assignee ON assignee.id=a.assigned_to_user_id AND assignee.brand_id=a.brand_id
             WHERE a.brand_id=? AND a.case_id=? ORDER BY a.id DESC",
            array($brandId, $caseId)
        );
        $actions = $this->enrichDisciplinaryActions($brandId, $caseId, $case, $actions);
        $approvals = $this->fetchAll(
            "SELECT a.*, approver.display_name AS approver_name, approver.employee_code AS approver_employee_code
             FROM hrms_hr_case_approvals a
             LEFT JOIN hrms_users approver ON approver.id=a.approver_user_id AND approver.brand_id=a.brand_id
             WHERE a.brand_id=? AND a.case_id=? ORDER BY a.approval_level ASC, a.id ASC",
            array($brandId, $caseId)
        );
        $links = $this->fetchAll(
            "SELECT l.*,
                    exit_record.case_number AS exit_case_number,
                    exit_record.status AS exit_status,
                    exit_record.exit_type AS exit_type,
                    exit_record.user_id AS exit_user_id,
                    exit_record.approved_last_working_date AS exit_last_working_date,
                    exit_record.completed_at AS exit_completed_at,
                    exit_employee.display_name AS exit_employee_name,
                    exit_employee.employee_code AS exit_employee_code
             FROM hrms_hr_case_links l
             LEFT JOIN hrms_exit_records exit_record
               ON exit_record.brand_id=l.brand_id
              AND exit_record.id=l.linked_entity_id
              AND l.linked_entity_type IN ('exit','exit_case')
             LEFT JOIN hrms_users exit_employee
               ON exit_employee.brand_id=exit_record.brand_id AND exit_employee.id=exit_record.user_id
             WHERE l.brand_id=? AND l.case_id=? ORDER BY l.id DESC",
            array($brandId, $caseId)
        );
        $retention = $this->buildRetentionWorkspace($brandId, $caseId, $links, $actions);
        $operationalPresentation = $this->deriveOperationalPresentation($case, $actions);
        $case['next_action'] = $operationalPresentation['next_action'];
        $case['current_action_due_at'] = $operationalPresentation['current_action_due_at'];

        $contactAttempts = $this->fetchAll(
            'SELECT * FROM hrms_hr_case_contact_attempts WHERE brand_id=? AND case_id=? ORDER BY attempted_at DESC, id DESC',
            array($brandId, $caseId)
        );
        $escalations = $this->fetchAll(
            "SELECT * FROM hrms_hr_case_escalations WHERE brand_id=? AND case_id=? AND status='open' ORDER BY id DESC",
            array($brandId, $caseId)
        );

        $workspace = array(
            'case' => $case,
            'overview' => array(
                'case_number' => $case['case_number'] ?? '',
                'status' => $case['status'] ?? '',
                'severity' => $case['severity'] ?? '',
                'confidentiality' => $case['confidentiality'] ?? '',
                'next_action' => $case['next_action'] ?? null,
                'due_at' => $case['due_at'] ?? null,
                'current_action_due_at' => $case['current_action_due_at'] ?? null,
                'investigation_due_at' => $case['investigation_due_at'] ?? null,
                'decision_due_at' => $case['decision_due_at'] ?? null,
                'allowed_transitions' => (new HrCaseStateMachineService())->allowedTargets((string) ($case['status'] ?? '')),
            ),
            'participants' => $participants,
            'events' => $events,
            'events_limit' => $eventLimit,
            'statements' => $statements,
            'evidence' => $evidence,
            'findings' => $findings,
            'decisions' => $decisions,
            'actions' => $actions,
            'approvals' => $approvals,
            'links' => $links,
            'retention' => $retention,
            'contact_attempts' => $contactAttempts,
            'escalations' => $escalations,
        );

        return $this->redactCaseForMode($workspace, $mode, $actorUserId);
    }

    /**
     * Assert case access for actor. Throws on deny. Returns access context.
     */
    public function assertAccess(int $brandId, int $caseId, int $userId, array $permissions, string $mode = ''): array
    {
        $case = $this->fetchOne(
            'SELECT * FROM hrms_hr_cases WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId, $caseId)
        );
        if (empty($case)) {
            throw new \InvalidArgumentException('HR Case was not found.');
        }

        if ($mode === '') {
            $mode = HrCasePermissionResolver::scopeMode($permissions);
        }

        $confidentiality = (string) ($case['confidentiality'] ?? 'standard');
        $isHighlyConfidential = ($confidentiality === 'highly_confidential');
        $isRestricted = ($confidentiality === 'restricted');
        $isConfidential = ($isRestricted || $isHighlyConfidential);
        $canConfidential = HrCasePermissionResolver::can($permissions, 'hr_cases.confidential.view');

        $isOwner = (int) ($case['case_owner_user_id'] ?? 0) === $userId;
        $isInvestigator = (int) ($case['investigator_user_id'] ?? 0) === $userId;
        $isReporter = (int) ($case['reporter_user_id'] ?? 0) === $userId;
        $isSubject = (int) ($case['primary_subject_user_id'] ?? 0) === $userId;
        $isAffected = (int) ($case['primary_affected_user_id'] ?? 0) === $userId;

        if ($mode === 'full' || $mode === 'operations') {
            // Highly confidential requires explicit confidential.view for broad HR scopes.
            if ($isHighlyConfidential && !$canConfidential) {
                throw new \LogicException('You do not have confidential access to this HR Case.');
            }
            return array(
                'case' => $case,
                'mode' => $mode,
                'can_view_allegation' => ($canConfidential || !$isHighlyConfidential),
            );
        }

        if ($mode === 'investigator') {
            if (!$isOwner && !$isInvestigator) {
                throw new \InvalidArgumentException('HR Case was not found.');
            }
            // Assignment itself is the explicit case-level grant for the investigator.
            return array(
                'case' => $case,
                'mode' => 'investigator',
                'can_view_allegation' => true,
            );
        }

        if ($mode === 'approver') {
            $approval = $this->fetchOne(
                'SELECT id FROM hrms_hr_case_approvals WHERE brand_id=? AND case_id=? AND approver_user_id=? LIMIT 1',
                array($brandId, $caseId, $userId)
            );
            if (empty($approval)) {
                throw new \InvalidArgumentException('HR Case was not found.');
            }
            if ($isHighlyConfidential && !$canConfidential) {
                throw new \LogicException('You do not have confidential access to this HR Case.');
            }
            return array(
                'case' => $case,
                'mode' => 'approver',
                'can_view_allegation' => ($canConfidential || !$isHighlyConfidential),
            );
        }

        if ($mode === 'decision') {
            if (!$isOwner) {
                throw new \InvalidArgumentException('HR Case was not found.');
            }
            if ($isHighlyConfidential && !$canConfidential) {
                throw new \LogicException('You do not have confidential access to this HR Case.');
            }
            return array(
                'case' => $case,
                'mode' => 'decision',
                'can_view_allegation' => ($canConfidential || !$isHighlyConfidential),
            );
        }

        if ($mode === 'self') {
            if (!$isReporter && !$isAffected) {
                // Subject typically must not see full allegation workspace via self scope.
                if ($isSubject && HrCasePermissionResolver::can($permissions, 'hr_cases.self.view')) {
                    return array('case' => $case, 'mode' => 'self_subject', 'can_view_allegation' => false);
                }
                throw new \InvalidArgumentException('HR Case was not found.');
            }
            return array('case' => $case, 'mode' => 'self', 'can_view_allegation' => $isReporter);
        }

        if ($mode === 'manager') {
            if ($isSubject) {
                throw new \LogicException('Managers cannot access cases where they are the subject.');
            }
            $isExplicitManagerParticipant = !empty($this->fetchOne(
                "SELECT id FROM hrms_hr_case_participants
                 WHERE brand_id=? AND case_id=? AND user_id=?
                   AND participant_role='manager' AND status='active' LIMIT 1",
                array($brandId, $caseId, $userId)
            ));
            // Manager scope is intentionally explicit: a concern the manager raised,
            // or a case where HR deliberately added them as the manager participant.
            // Reporting hierarchy alone must not expose Employee Relations cases.
            if (!$isReporter && !$isExplicitManagerParticipant) {
                throw new \InvalidArgumentException('HR Case was not found.');
            }
            if ($isHighlyConfidential && !$canConfidential) {
                throw new \LogicException('You do not have confidential access to this HR Case.');
            }
            if ($isRestricted && !$canConfidential) {
                return array('case' => $case, 'mode' => 'manager', 'can_view_allegation' => false);
            }
            return array('case' => $case, 'mode' => 'manager', 'can_view_allegation' => $canConfidential || !$isConfidential);
        }

        throw new \InvalidArgumentException('HR Case was not found.');
    }

    public function addParticipant(int $brandId, int $caseId, int $actorId, array $payload): array
    {
        $row = $this->addParticipantQuiet($brandId, $caseId, $payload);
        $role = (string) ($row['participant_role'] ?? '');
        $userId = (int) ($row['user_id'] ?? 0);

        // If HR identifies the first Subject/Affected participant during investigation,
        // promote that person into the case-level primary pointer as well. This keeps
        // summary UI, confidentiality rules and manager-as-subject access guards aligned
        // with the participant roster. Additional participants of the same role remain
        // participants and do not silently replace an existing primary person.
        if ($userId > 0 && in_array($role, array('subject', 'affected'), true)) {
            $field = $role === 'subject' ? 'primary_subject_user_id' : 'primary_affected_user_id';
            $case = $this->fetchOne(
                'SELECT ' . $field . ' FROM hrms_hr_cases WHERE brand_id=? AND id=? LIMIT 1',
                array($brandId, $caseId)
            );
            if (empty($case[$field])) {
                $this->updateRows(
                    'hrms_hr_cases',
                    array(
                        $field => $userId,
                        'updated_by_user_id' => $actorId > 0 ? $actorId : null,
                        'updated_at' => $this->now(),
                    ),
                    array('brand_id' => $brandId, 'id' => $caseId)
                );
            }
        }

        if ($actorId > 0 && !empty($row['id'])) {
            try {
                (new HrCaseAuditService())->record(
                    $brandId,
                    $caseId,
                    'hr_case.participant.added',
                    'Participant added',
                    $actorId,
                    array(
                        'actor_role' => 'hr',
                        'metadata' => array(
                            'participant_id' => (int) $row['id'],
                            'participant_role' => $role,
                            'user_id' => $userId,
                        ),
                    )
                );
            } catch (\Throwable $e) {
                // best-effort audit
            }
        }
        return $row;
    }

    private function addParticipantQuiet(int $brandId, int $caseId, array $payload): array
    {
        $role = $this->pick(
            $payload['participant_role'] ?? 'witness',
            array('reporter', 'subject', 'affected', 'witness', 'investigator', 'owner', 'hr', 'approver', 'manager', 'other'),
            'witness'
        );
        $userId = (int) ($payload['user_id'] ?? 0);
        $displayName = $this->nullIfEmpty($payload['display_name'] ?? '');

        if ($userId <= 0 && $displayName === null) {
            throw new \InvalidArgumentException('Participant user or display name is required.');
        }

        if ($userId > 0) {
            $this->assertUserInBrand($brandId, $userId, 'Participant');
            $existing = $this->fetchOne(
                'SELECT * FROM hrms_hr_case_participants
                 WHERE brand_id=? AND case_id=? AND user_id=? AND participant_role=? LIMIT 1',
                array($brandId, $caseId, $userId, $role)
            );
            if (!empty($existing['id'])) {
                if ((string) ($existing['status'] ?? '') !== 'active') {
                    $this->updateRows(
                        'hrms_hr_case_participants',
                        array('status' => 'active', 'updated_at' => $this->now()),
                        array('id' => (int) $existing['id'])
                    );
                    $existing['status'] = 'active';
                }
                return $existing;
            }
        }

        $row = array(
            'brand_id' => $brandId,
            'case_id' => $caseId,
            'user_id' => $userId > 0 ? $userId : null,
            'participant_role' => $role,
            'display_name' => $displayName,
            'is_primary' => !empty($payload['is_primary']) ? 1 : 0,
            'notes' => $this->nullIfEmpty($payload['notes'] ?? ''),
            'status' => 'active',
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        );
        $id = $this->insertRow('hrms_hr_case_participants', $row);
        if ($id <= 0) {
            throw new \RuntimeException('Unable to add participant.');
        }
        $row['id'] = $id;
        return $row;
    }

    public function updateAssignment(int $brandId, int $caseId, int $actorId, array $payload): array
    {
        $case = $this->getCaseStrict($brandId, $caseId);
        $updates = array(
            'updated_at' => $this->now(),
            'updated_by_user_id' => $actorId > 0 ? $actorId : null,
        );
        $changed = false;
        if (array_key_exists('case_owner_user_id', $payload)) {
            $ownerId = !empty($payload['case_owner_user_id']) ? (int) $payload['case_owner_user_id'] : 0;
            if ($ownerId > 0) {
                $this->assertUserInBrand($brandId, $ownerId, 'Case owner');
            }
            $updates['case_owner_user_id'] = $ownerId > 0 ? $ownerId : null;
            $changed = true;
            if ($ownerId > 0) {
                $this->addParticipant($brandId, $caseId, $actorId, array(
                    'user_id' => $ownerId,
                    'participant_role' => 'owner',
                    'is_primary' => 1,
                ));
            }
        }
        if (array_key_exists('investigator_user_id', $payload)) {
            $invId = !empty($payload['investigator_user_id']) ? (int) $payload['investigator_user_id'] : 0;
            if ($invId > 0) {
                $this->assertUserInBrand($brandId, $invId, 'Investigator');
            }
            $updates['investigator_user_id'] = $invId > 0 ? $invId : null;
            $changed = true;
            if ($invId > 0) {
                $this->addParticipant($brandId, $caseId, $actorId, array(
                    'user_id' => $invId,
                    'participant_role' => 'investigator',
                    'is_primary' => 1,
                ));
            }
        }
        if (!$changed) {
            throw new \InvalidArgumentException('Owner or investigator assignment is required.');
        }

        $this->updateRows('hrms_hr_cases', $updates, array('brand_id' => $brandId, 'id' => $caseId));

        (new HrCaseAuditService())->record(
            $brandId,
            $caseId,
            'hr_case.assignment.updated',
            'Case assignment updated',
            $actorId,
            array(
                'actor_role' => 'hr',
                'before' => array(
                    'case_owner_user_id' => $case['case_owner_user_id'] ?? null,
                    'investigator_user_id' => $case['investigator_user_id'] ?? null,
                ),
                'after' => array(
                    'case_owner_user_id' => $updates['case_owner_user_id'] ?? ($case['case_owner_user_id'] ?? null),
                    'investigator_user_id' => $updates['investigator_user_id'] ?? ($case['investigator_user_id'] ?? null),
                ),
            )
        );

        $status = (string) ($case['status'] ?? '');
        // Assignment alone must not bypass intake. A submitted case still has to
        // pass through triage; once it is in triage, assigning an investigator can
        // advance it to the governed assigned state.
        if ($status === 'triage' && !empty($updates['investigator_user_id'])) {
            try {
                (new HrCaseStateMachineService())->transition(
                    $brandId,
                    $caseId,
                    $actorId,
                    'assigned',
                    'Investigator assigned.',
                    array('actor_role' => 'hr')
                );
            } catch (\Throwable $e) {
                // ignore if transition path not available
            }
        }

        return $this->getCaseStrict($brandId, $caseId);
    }

    public function triageCase(int $brandId, int $caseId, int $actorId, array $payload): array
    {
        $case = $this->getCaseStrict($brandId, $caseId);
        $updates = array(
            'updated_at' => $this->now(),
            'updated_by_user_id' => $actorId > 0 ? $actorId : null,
            'triaged_at' => $this->now(),
        );
        if (!empty($payload['severity'])) {
            $updates['severity'] = $this->pick($payload['severity'], array('low', 'medium', 'high', 'critical'), (string) ($case['severity'] ?? 'medium'));
        }
        if (!empty($payload['priority'])) {
            $updates['priority'] = $this->pick($payload['priority'], array('low', 'normal', 'high', 'critical'), (string) ($case['priority'] ?? 'normal'));
        }
        if (!empty($payload['confidentiality'])) {
            $updates['confidentiality'] = $this->pick($payload['confidentiality'], array('standard', 'restricted', 'highly_confidential'), (string) ($case['confidentiality'] ?? 'restricted'));
        }
        if (!empty($payload['case_type_key'])) {
            $type = $this->resolveCaseType($brandId, (string) $payload['case_type_key']);
            if (empty($type)) {
                throw new \InvalidArgumentException('Unknown case type.');
            }
            $updates['case_type_key'] = (string) $payload['case_type_key'];
        }
        if (array_key_exists('case_owner_user_id', $payload) || array_key_exists('investigator_user_id', $payload)) {
            $this->updateAssignment($brandId, $caseId, $actorId, $payload);
        }

        // Triage is the authoritative point for classification. Re-seed the
        // ordered SLA milestones using the final case type/severity so cases
        // created before this fix, or reclassified during triage, cannot retain
        // an impossible decision-before-investigation deadline.
        $slaTypeKey = (string) ($updates['case_type_key'] ?? ($case['case_type_key'] ?? ''));
        $slaSeverity = (string) ($updates['severity'] ?? ($case['severity'] ?? 'medium'));
        $slaType = $this->resolveCaseType($brandId, $slaTypeKey);
        if (!empty($slaType)) {
            $slaFrom = trim((string) ($case['opened_at'] ?? ''));
            if ($slaFrom === '') {
                $slaFrom = trim((string) ($case['created_at'] ?? ''));
            }
            if ($slaFrom === '') {
                $slaFrom = (string) $updates['triaged_at'];
            }
            $sla = $this->seedSlaDueDates($brandId, $slaTypeKey, $slaSeverity, $slaFrom, $slaType);
            $updates['due_at'] = $sla['due_at'];
            $updates['investigation_due_at'] = $sla['investigation_due_at'];
            $updates['decision_due_at'] = $sla['decision_due_at'];
        }

        $this->updateRows('hrms_hr_cases', $updates, array('brand_id' => $brandId, 'id' => $caseId));

        $status = (string) ($case['status'] ?? '');
        if ($status === 'submitted') {
            (new HrCaseStateMachineService())->transition(
                $brandId,
                $caseId,
                $actorId,
                'triage',
                trim((string) ($payload['reason'] ?? 'Case triaged.')),
                array('actor_role' => 'hr')
            );

            // The triage UI allows assignment as part of intake. If an investigator
            // was selected (or had already been selected while the case was still
            // submitted), complete the natural triage -> assigned progression now.
            // Without this, the case would misleadingly remain in triage even though
            // an investigator is already responsible for it.
            $afterTriage = $this->getCaseStrict($brandId, $caseId);
            if ((string) ($afterTriage['status'] ?? '') === 'triage'
                && (int) ($afterTriage['investigator_user_id'] ?? 0) > 0) {
                try {
                    (new HrCaseStateMachineService())->transition(
                        $brandId,
                        $caseId,
                        $actorId,
                        'assigned',
                        'Investigator assigned during triage.',
                        array('actor_role' => 'hr')
                    );
                } catch (\Throwable $e) {
                    // Triage itself is authoritative and must remain valid even if a
                    // convenience auto-advance cannot be completed. The case remains
                    // in triage and can be advanced through the normal assignment action.
                }
            }
        } else {
            (new HrCaseAuditService())->record(
                $brandId,
                $caseId,
                'hr_case.triaged',
                'Case triage updated',
                $actorId,
                array(
                    'actor_role' => 'hr',
                    'reason' => (string) ($payload['reason'] ?? ''),
                    'after' => $updates,
                )
            );
        }

        return $this->getCaseStrict($brandId, $caseId);
    }

    /**
     * Simplified single-owner Employee Relations workflow.
     *
     * Intake states stay auditable in the state machine, but the HR user does not
     * have to perform separate triage, assignment and investigator hand-offs.
     * The authenticated HR reviewer becomes both owner and investigator and the
     * case is advanced to investigation (the user-facing "HR Review" stage).
     */
    public function startOwnerReview(int $brandId, int $caseId, int $actorId, array $payload = array()): array
    {
        if ($actorId <= 0) {
            throw new \InvalidArgumentException('An HR reviewer is required.');
        }

        $case = $this->getCaseStrict($brandId, $caseId);
        $status = (string) ($case['status'] ?? '');
        if (in_array($status, array('closed', 'cancelled', 'resolved', 'action_pending'), true)) {
            throw new \LogicException('This HR Case has already moved beyond HR Review.');
        }
        if ($status === 'on_hold') {
            throw new \LogicException('Resume the HR Case before starting HR Review.');
        }

        // Simplified ER architecture:
        // one authorised HR reviewer becomes both case owner and investigator.
        // New cases move directly from submitted -> investigation. Legacy
        // triage/assigned states remain supported only for older records.
        $currentOwner = (int) ($case['case_owner_user_id'] ?? 0);
        $currentInvestigator = (int) ($case['investigator_user_id'] ?? 0);
        if (in_array($status, array('investigation', 'awaiting_response', 'decision_pending'), true)
            && (($currentOwner > 0 && $currentOwner !== $actorId)
                || ($currentInvestigator > 0 && $currentInvestigator !== $actorId))) {
            throw new \LogicException('HR Review is already owned by another reviewer. Use explicit reassignment if ownership must change.');
        }

        $stateMachine = new HrCaseStateMachineService();
        if ($status === 'draft') {
            $stateMachine->transition(
                $brandId,
                $caseId,
                $actorId,
                'submitted',
                'HR intake submitted for review.',
                array('actor_role' => 'hr')
            );
            $case = $this->getCaseStrict($brandId, $caseId);
            $status = (string) ($case['status'] ?? '');
        }

        $this->updateRows(
            'hrms_hr_cases',
            array(
                'case_owner_user_id' => $actorId,
                'investigator_user_id' => $actorId,
                'triaged_at' => !empty($case['triaged_at']) ? $case['triaged_at'] : $this->now(),
                'updated_by_user_id' => $actorId,
                'updated_at' => $this->now(),
            ),
            array('brand_id' => $brandId, 'id' => $caseId)
        );

        if ($status === 'submitted') {
            $stateMachine->transition(
                $brandId,
                $caseId,
                $actorId,
                'investigation',
                'Single-owner HR review started.',
                array(
                    'actor_role' => 'hr',
                    'metadata' => array('simplified_single_owner_flow' => 1),
                )
            );
        } elseif ($status === 'triage') {
            $stateMachine->transition(
                $brandId,
                $caseId,
                $actorId,
                'investigation',
                'Legacy triage case moved into simplified HR Review.',
                array(
                    'actor_role' => 'hr',
                    'metadata' => array('simplified_single_owner_flow' => 1),
                )
            );
        } elseif ($status === 'assigned') {
            $stateMachine->transition(
                $brandId,
                $caseId,
                $actorId,
                'investigation',
                'Assigned case moved into simplified HR Review.',
                array(
                    'actor_role' => 'hr',
                    'metadata' => array('simplified_single_owner_flow' => 1),
                )
            );
        } elseif (!in_array($status, array('investigation', 'awaiting_response', 'decision_pending'), true)) {
            throw new \LogicException('HR Review cannot be started from the current case state.');
        }

        $case = $this->getCaseStrict($brandId, $caseId);
        (new HrCaseAuditService())->record(
            $brandId,
            $caseId,
            'hr_case.review.started',
            'HR Review started',
            $actorId,
            array(
                'actor_role' => 'hr',
                'visibility' => 'restricted',
                'metadata' => array(
                    'single_owner_flow' => 1,
                    'case_owner_user_id' => $actorId,
                    'investigator_user_id' => $actorId,
                    'status' => (string) ($case['status'] ?? ''),
                ),
            )
        );

        return $case;
    }

    private function decorateOperationalPresentationForList(int $brandId, array $rows): array
    {
        if (empty($rows)) {
            return $rows;
        }
        $caseIds = array();
        foreach ($rows as $row) {
            if ((string) ($row['status'] ?? '') === 'action_pending') {
                $id = (int) ($row['id'] ?? 0);
                if ($id > 0) { $caseIds[$id] = $id; }
            }
        }
        $actionsByCase = array();
        if (!empty($caseIds)) {
            $ids = array_values($caseIds);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $params = array_merge(array($brandId), $ids);
            $openActions = $this->fetchAll(
                "SELECT id,case_id,action_code,action_label,status,due_at
                 FROM hrms_hr_case_actions
                 WHERE brand_id=? AND case_id IN ({$placeholders})
                   AND status IN ('pending','in_progress')
                 ORDER BY CASE WHEN due_at IS NULL THEN 1 ELSE 0 END, due_at ASC, id ASC",
                $params
            );
            foreach ($openActions as $action) {
                $caseId = (int) ($action['case_id'] ?? 0);
                if ($caseId <= 0) { continue; }
                if (!isset($actionsByCase[$caseId])) { $actionsByCase[$caseId] = array(); }
                $actionsByCase[$caseId][] = $action;
            }
        }

        foreach ($rows as $index => $row) {
            $caseId = (int) ($row['id'] ?? 0);
            $presentation = $this->deriveOperationalPresentation($row, $actionsByCase[$caseId] ?? array());
            $rows[$index]['next_action'] = $presentation['next_action'];
            $rows[$index]['current_action_due_at'] = $presentation['current_action_due_at'];
        }
        return $rows;
    }

    private function deriveOperationalPresentation(array $case, array $actions): array
    {
        $status = strtolower(trim((string) ($case['status'] ?? '')));
        $fallback = trim((string) ($case['next_action'] ?? ''));
        $result = array(
            'next_action' => $fallback !== '' ? $fallback : null,
            'current_action_due_at' => null,
        );

        if ($status === 'cancelled') {
            $result['next_action'] = 'No action required';
            return $result;
        }
        if ($status === 'closed') {
            $result['next_action'] = 'Closed';
            return $result;
        }
        if ($status === 'resolved') {
            $result['next_action'] = 'Close case';
            return $result;
        }
        if ($status !== 'action_pending') {
            return $result;
        }

        $open = array_values(array_filter($actions, function ($action) {
            return in_array((string) ($action['status'] ?? ''), array('pending', 'in_progress'), true);
        }));
        usort($open, function ($a, $b) {
            $aDue = trim((string) ($a['due_at'] ?? ''));
            $bDue = trim((string) ($b['due_at'] ?? ''));
            if ($aDue === '' && $bDue !== '') { return 1; }
            if ($aDue !== '' && $bDue === '') { return -1; }
            if ($aDue !== $bDue) { return strcmp($aDue, $bDue); }
            return (int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0);
        });

        if (empty($open)) {
            $result['next_action'] = 'Resolve case';
            return $result;
        }

        $action = $open[0];
        $code = HrCaseVocabularyService::normalizeActionCode($action['action_code'] ?? '', false);
        $label = trim((string) ($action['action_label'] ?? ''));
        if ($label === '') { $label = $code !== '' ? str_replace('_', ' ', $code) : 'corrective action'; }
        $result['current_action_due_at'] = !empty($action['due_at']) ? (string) $action['due_at'] : null;

        if (in_array($code, array('written_warning', 'final_warning'), true)) {
            $result['next_action'] = (string) ($action['status'] ?? '') === 'in_progress'
                ? 'Finalize issued ' . $label
                : 'Issue ' . $label . ' to subject';
            return $result;
        }
        if ($code === 'retention_review') {
            $result['next_action'] = 'Complete retention review';
            return $result;
        }

        $result['next_action'] = 'Complete corrective action: ' . $label;
        return $result;
    }

    private function enrichDisciplinaryActions(int $brandId, int $caseId, array $case, array $actions): array
    {
        if (empty($actions)) {
            return $actions;
        }
        $service = new HrCaseDecisionService();
        $subjectId = (int) ($case['primary_subject_user_id'] ?? 0);
        $subjectName = (string) ($case['subject_name'] ?? '');
        $subjectCode = (string) ($case['subject_employee_code'] ?? '');
        foreach ($actions as $index => $action) {
            $code = HrCaseVocabularyService::normalizeActionCode($action['action_code'] ?? '', false);
            if (!in_array($code, array('written_warning', 'final_warning'), true)) {
                continue;
            }
            $state = $service->disciplinaryWarningState($brandId, $caseId, (int) ($action['id'] ?? 0));
            $actions[$index]['disciplinary_notice'] = 1;
            $actions[$index]['target_user_id'] = $subjectId;
            $actions[$index]['target_name'] = $subjectName;
            $actions[$index]['target_employee_code'] = $subjectCode;
            $actions[$index]['warning_state'] = (string) ($state['state'] ?? 'pending_issue');
            $actions[$index]['issued_at'] = $state['issued_at'] ?? null;
            $actions[$index]['warning_message'] = (string) ($state['warning_message'] ?? '');
            $actions[$index]['policy_reference'] = (string) ($state['policy_reference'] ?? '');
            $actions[$index]['acknowledged_at'] = $state['acknowledged_at'] ?? null;
            $actions[$index]['acknowledgement_note'] = (string) ($state['acknowledgement_note'] ?? '');
            $actions[$index]['receipt_outcome'] = (string) ($state['receipt_outcome'] ?? '');
            $actions[$index]['receipt_note'] = (string) ($state['receipt_note'] ?? '');
            $actions[$index]['receipt_recorded_by_hr'] = (int) ($state['receipt_recorded_by_hr'] ?? 0);
            $actions[$index]['receipt_recorded_at'] = $state['receipt_recorded_at'] ?? null;
        }
        return $actions;
    }

    private function buildRetentionWorkspace(int $brandId, int $caseId, array $links, array $actions): array
    {
        $sourceExit = null;
        foreach ($links as $link) {
            $type = (string) ($link['linked_entity_type'] ?? '');
            if ((string) ($link['link_role'] ?? '') === 'from_exit' && in_array($type, array('exit_case', 'exit'), true)) {
                $sourceExit = $link;
                break;
            }
        }

        $retentionAction = null;
        foreach ($actions as $action) {
            if ((string) ($action['action_code'] ?? '') !== 'retention_review') {
                continue;
            }
            if ($retentionAction === null || (int) ($action['id'] ?? 0) > (int) ($retentionAction['id'] ?? 0)) {
                $retentionAction = $action;
            }
        }

        $decision = array();
        if ($retentionAction !== null) {
            $event = $this->fetchOne(
                "SELECT metadata_json,created_at,actor_user_id
                 FROM hrms_hr_case_events
                 WHERE brand_id=? AND case_id=? AND event_key='hr_case.retention.employee_decision'
                 ORDER BY id DESC LIMIT 1",
                array($brandId, $caseId)
            );
            if (!empty($event)) {
                $decoded = is_string($event['metadata_json'] ?? null)
                    ? json_decode((string) $event['metadata_json'], true)
                    : array();
                if (is_array($decoded) && (empty($decoded['action_id']) || (int) $decoded['action_id'] === (int) ($retentionAction['id'] ?? 0))) {
                    $decision = $decoded;
                    $decision['recorded_at'] = $event['created_at'] ?? null;
                    $decision['recorded_by_user_id'] = (int) ($event['actor_user_id'] ?? 0);
                }
            }
        }

        $exitStatus = strtolower(trim((string) ($sourceExit['exit_status'] ?? '')));
        $exitType = strtolower(trim((string) ($sourceExit['exit_type'] ?? '')));
        $employeeDecision = (string) ($decision['employee_decision'] ?? '');
        $eligible = $sourceExit !== null
            && $exitType === 'resignation'
            && \App\Services\HRMS\ExitManagement\ExitStateMachineService::canRequestWithdrawalFrom($exitStatus);

        return array(
            'source_exit' => $sourceExit,
            'action' => $retentionAction,
            'employee_decision' => $employeeDecision,
            'decision_note' => (string) ($decision['decision_note'] ?? ''),
            'decision_recorded_at' => $decision['recorded_at'] ?? null,
            'decision_recorded_by_user_id' => (int) ($decision['recorded_by_user_id'] ?? 0),
            'eligible' => $eligible,
            'withdrawal_pending' => $exitStatus === 'withdrawal_pending',
            'retained' => $exitStatus === 'withdrawn' && $employeeDecision === 'accepted',
            // Exit withdrawal may still be operationally relevant, but it is not
            // an Employee Relations progression dependency in the single-owner model.
            'requires_employee_withdrawal' => false,
            'exit_withdrawal_follow_up' => $eligible && $employeeDecision === 'accepted' && !in_array($exitStatus, array('withdrawal_pending', 'withdrawn'), true),
        );
    }

    public function redactCaseForMode(array $workspace, string $mode, int $actorUserId = 0): array
    {
        $case = isset($workspace['case']) && is_array($workspace['case']) ? $workspace['case'] : array();
        $confidentiality = (string) ($case['confidentiality'] ?? 'standard');
        $isConfidential = in_array($confidentiality, array('restricted', 'highly_confidential'), true);

        if ($mode === 'self' || $mode === 'self_subject') {
            if (isset($workspace['case'])) {
                $workspace['case']['allegation'] = null;
                $workspace['case']['case_owner_user_id'] = null;
                $workspace['case']['investigator_user_id'] = null;
                $workspace['case']['owner_name'] = null;
                $workspace['case']['owner_employee_code'] = null;
                $workspace['case']['investigator_name'] = null;
                $workspace['case']['investigator_employee_code'] = null;
                foreach (array(
                    array('reporter_user_id', 'reporter_name', 'reporter_employee_code'),
                    array('primary_subject_user_id', 'subject_name', 'subject_employee_code'),
                    array('primary_affected_user_id', 'affected_name', 'affected_employee_code')
                ) as $personFields) {
                    if ((int) ($workspace['case'][$personFields[0]] ?? 0) !== $actorUserId) {
                        $workspace['case'][$personFields[0]] = null;
                        $workspace['case'][$personFields[1]] = null;
                        $workspace['case'][$personFields[2]] = null;
                    }
                }
                $workspace['case']['finding_code'] = null;
                $workspace['case']['outcome_summary'] = null;
                $workspace['case']['hold_reason'] = null;
                $workspace['case']['source_reference'] = null;
                $workspace['case']['created_by_user_id'] = null;
                $workspace['case']['updated_by_user_id'] = null;
                if ($mode === 'self_subject') {
                    $workspace['case']['summary'] = null;
                }
            }
            if (isset($workspace['overview']) && is_array($workspace['overview'])) {
                $workspace['overview']['allowed_transitions'] = array();
            }

            $workspace['participants'] = array_values(array_map(function ($p) {
                if (is_array($p)) {
                    $p['notes'] = null;
                }
                return $p;
            }, array_filter((array) ($workspace['participants'] ?? array()), function ($p) use ($actorUserId) {
                return $actorUserId > 0 && (int) ($p['user_id'] ?? 0) === $actorUserId;
            })));

            $workspace['statements'] = array_values(array_filter((array) ($workspace['statements'] ?? array()), function ($s) use ($actorUserId) {
                return $actorUserId > 0 && (int) ($s['participant_user_id'] ?? 0) === $actorUserId;
            }));
            if ($mode === 'self_subject') {
                $workspace['statements'] = array_map(function ($s) {
                    if (is_array($s)) {
                        $s['summary'] = null;
                    }
                    return $s;
                }, $workspace['statements']);
            }

            $workspace['findings'] = array();
            $workspace['decisions'] = array();
            $workspace['approvals'] = array();
            $workspace['evidence'] = array();
            if ($mode === 'self_subject') {
                $safeWarnings = array();
                foreach ((array) ($workspace['actions'] ?? array()) as $action) {
                    if (empty($action['disciplinary_notice'])) {
                        continue;
                    }
                    if ((int) ($action['target_user_id'] ?? 0) !== $actorUserId) {
                        continue;
                    }
                    $warningState = (string) ($action['warning_state'] ?? 'pending_issue');
                    if (!in_array($warningState, array('issued', 'acknowledged'), true)) {
                        continue;
                    }
                    $safeWarnings[] = array(
                        'id' => (int) ($action['id'] ?? 0),
                        'action_code' => (string) ($action['action_code'] ?? ''),
                        'action_label' => (string) ($action['action_label'] ?? ''),
                        'status' => (string) ($action['status'] ?? ''),
                        'due_at' => $action['due_at'] ?? null,
                        'completed_at' => $action['completed_at'] ?? null,
                        'disciplinary_notice' => 1,
                        'target_user_id' => (int) ($action['target_user_id'] ?? 0),
                        'target_name' => (string) ($action['target_name'] ?? ''),
                        'target_employee_code' => (string) ($action['target_employee_code'] ?? ''),
                        'warning_state' => $warningState,
                        'issued_at' => $action['issued_at'] ?? null,
                        'warning_message' => (string) ($action['warning_message'] ?? ''),
                        'policy_reference' => (string) ($action['policy_reference'] ?? ''),
                        'acknowledged_at' => $action['acknowledged_at'] ?? null,
                        'acknowledgement_note' => (string) ($action['acknowledgement_note'] ?? ''),
                    );
                }
                $workspace['actions'] = $safeWarnings;
                $pendingAcknowledgement = false;
                foreach ($safeWarnings as $safeWarning) {
                    if ((string) ($safeWarning['warning_state'] ?? '') === 'issued') {
                        $pendingAcknowledgement = true;
                        break;
                    }
                }
                if ($pendingAcknowledgement && isset($workspace['overview']) && is_array($workspace['overview'])) {
                    $workspace['overview']['next_action'] = 'Review and acknowledge disciplinary warning';
                }
                if ($pendingAcknowledgement && isset($workspace['case']) && is_array($workspace['case'])) {
                    $workspace['case']['next_action'] = 'Review and acknowledge disciplinary warning';
                }
            } else {
                $workspace['actions'] = array();
            }
            $workspace['links'] = array();
            $workspace['retention'] = array();
            $workspace['contact_attempts'] = array();
            $workspace['escalations'] = array();
            $workspace['events'] = array_values(array_filter((array) ($workspace['events'] ?? array()), function ($e) {
                return in_array((string) ($e['visibility'] ?? ''), array('employee', 'participant'), true);
            }));
        } elseif ($mode === 'manager') {
            if (isset($workspace['case'])) {
                $workspace['case']['case_owner_user_id'] = null;
                $workspace['case']['investigator_user_id'] = null;
                $workspace['case']['owner_name'] = null;
                $workspace['case']['owner_employee_code'] = null;
                $workspace['case']['investigator_name'] = null;
                $workspace['case']['investigator_employee_code'] = null;
                $workspace['case']['finding_code'] = null;
                $workspace['case']['outcome_summary'] = null;
                $workspace['case']['hold_reason'] = null;
                $workspace['case']['created_by_user_id'] = null;
                $workspace['case']['updated_by_user_id'] = null;
                if ($isConfidential) {
                    $workspace['case']['allegation'] = null;
                }
            }
            if (isset($workspace['overview']) && is_array($workspace['overview'])) {
                $workspace['overview']['allowed_transitions'] = array();
            }
            $workspace['participants'] = array_values(array_map(function ($p) {
                if (is_array($p)) {
                    $p['notes'] = null;
                }
                return $p;
            }, array_filter((array) ($workspace['participants'] ?? array()), function ($p) {
                return in_array((string) ($p['participant_role'] ?? ''), array('reporter', 'subject', 'affected'), true);
            })));
            $workspace['statements'] = array();
            $workspace['findings'] = array();
            $workspace['decisions'] = array();
            $workspace['approvals'] = array();
            $workspace['evidence'] = array();
            $workspace['actions'] = array();
            $workspace['links'] = array();
            $workspace['retention'] = array();
            $workspace['contact_attempts'] = array();
            $workspace['escalations'] = array();
            $workspace['events'] = array_values(array_filter((array) ($workspace['events'] ?? array()), function ($e) {
                return in_array((string) ($e['visibility'] ?? ''), array('manager', 'participant'), true);
            }));
        }

        return $workspace;
    }

    /**
     * Minimal Employee Master-backed people search for HR Case selectors.
     * Manager scope is limited to current direct/department reports; operational HR
     * scopes may search active people in the current brand. No personal contact fields
     * are returned to the browser.
     */
    public function searchPeople(int $brandId, int $actorUserId, string $scopeMode, string $query = '', int $limit = 20): array
    {
        if ($brandId <= 0 || $actorUserId <= 0) {
            return array();
        }
        $limit = max(1, min(30, $limit));
        $where = array(
            'u.brand_id=?',
            "u.status='active'",
            "u.user_type IN ('employee','contractor','brand_admin')",
        );
        $params = array($brandId);

        if ($scopeMode === 'manager') {
            $teamIds = $this->managedEmployeeIds($brandId, $actorUserId);
            if (empty($teamIds)) {
                return array();
            }
            $where[] = 'u.id IN (' . implode(',', array_fill(0, count($teamIds), '?')) . ')';
            foreach ($teamIds as $id) {
                $params[] = (int) $id;
            }
        } elseif (in_array($scopeMode, array('self', 'none', 'approver'), true)) {
            return array();
        }

        $query = trim($query);
        if ($query !== '') {
            $like = '%' . $query . '%';
            $where[] = '(u.display_name LIKE ? OR u.employee_code LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $params[] = $limit;

        return $this->fetchAll(
            "SELECT u.id, u.display_name, u.employee_code, u.user_type,
                    d.department_name, des.designation_name
             FROM hrms_users u
             LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id
             LEFT JOIN hrms_designations des ON des.id=u.designation_id AND des.brand_id=u.brand_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY u.display_name ASC, u.id ASC
             LIMIT ?",
            $params
        );
    }

    public function searchApprovers(int $brandId, string $query = '', int $limit = 20): array
    {
        if ($brandId <= 0) {
            return array();
        }
        $limit = max(1, min(30, $limit));
        $where = array(
            'u.brand_id=?',
            "u.status='active'",
            "u.user_type IN ('employee','contractor','brand_admin')",
            "(
                (
                    (
                        EXISTS (
                            SELECT 1 FROM hrms_user_roles ur
                            INNER JOIN hrms_role_permissions rp ON rp.role_id=ur.role_id
                            INNER JOIN hrms_permissions p ON p.id=rp.permission_id AND p.status='active'
                            INNER JOIN hrms_roles r ON r.id=ur.role_id AND r.status='active'
                            WHERE ur.brand_id=u.brand_id AND ur.user_id=u.id AND ur.status='active'
                              AND p.permission_key='hr_cases.approve'
                        )
                        OR EXISTS (
                            SELECT 1 FROM hrms_user_permission_overrides upa
                            INNER JOIN hrms_permissions pua ON pua.id=upa.permission_id AND pua.status='active'
                            WHERE upa.brand_id=u.brand_id AND upa.user_id=u.id
                              AND pua.permission_key='hr_cases.approve' AND upa.allowed=1
                        )
                    )
                    AND NOT EXISTS (
                        SELECT 1 FROM hrms_user_permission_overrides upd
                        INNER JOIN hrms_permissions pud ON pud.id=upd.permission_id AND pud.status='active'
                        WHERE upd.brand_id=u.brand_id AND upd.user_id=u.id
                          AND pud.permission_key='hr_cases.approve' AND upd.allowed=0
                    )
                )
                OR
                (
                    (
                        EXISTS (
                            SELECT 1 FROM hrms_user_roles urm
                            INNER JOIN hrms_role_permissions rpm ON rpm.role_id=urm.role_id
                            INNER JOIN hrms_permissions pm ON pm.id=rpm.permission_id AND pm.status='active'
                            INNER JOIN hrms_roles rm ON rm.id=urm.role_id AND rm.status='active'
                            WHERE urm.brand_id=u.brand_id AND urm.user_id=u.id AND urm.status='active'
                              AND pm.permission_key='hr_cases.manage'
                        )
                        OR EXISTS (
                            SELECT 1 FROM hrms_user_permission_overrides uma
                            INNER JOIN hrms_permissions pma ON pma.id=uma.permission_id AND pma.status='active'
                            WHERE uma.brand_id=u.brand_id AND uma.user_id=u.id
                              AND pma.permission_key='hr_cases.manage' AND uma.allowed=1
                        )
                    )
                    AND NOT EXISTS (
                        SELECT 1 FROM hrms_user_permission_overrides umd
                        INNER JOIN hrms_permissions pmd ON pmd.id=umd.permission_id AND pmd.status='active'
                        WHERE umd.brand_id=u.brand_id AND umd.user_id=u.id
                          AND pmd.permission_key='hr_cases.manage' AND umd.allowed=0
                    )
                )
            )",
        );
        $params = array($brandId);
        $query = trim($query);
        if ($query !== '') {
            $like = '%' . $query . '%';
            $where[] = '(u.display_name LIKE ? OR u.employee_code LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $params[] = $limit;

        return $this->fetchAll(
            "SELECT DISTINCT u.id, u.display_name, u.employee_code, u.user_type,
                    d.department_name, des.designation_name
             FROM hrms_users u
             LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id
             LEFT JOIN hrms_designations des ON des.id=u.designation_id AND des.brand_id=u.brand_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY u.display_name ASC, u.id ASC
             LIMIT ?",
            $params
        );
    }

    private function withCasePeople(int $brandId, array $case): array
    {
        $ids = array();
        foreach (array(
            'reporter_user_id' => 'reporter',
            'primary_subject_user_id' => 'subject',
            'primary_affected_user_id' => 'affected',
            'case_owner_user_id' => 'owner',
            'investigator_user_id' => 'investigator',
        ) as $field => $prefix) {
            $id = (int) ($case[$field] ?? 0);
            if ($id > 0) {
                $ids[$id] = true;
            }
        }
        if (empty($ids)) {
            return $case;
        }
        $values = array_keys($ids);
        $rows = $this->fetchAll(
            'SELECT id, display_name, employee_code FROM hrms_users WHERE brand_id=? AND id IN ('
                . implode(',', array_fill(0, count($values), '?')) . ')',
            array_merge(array($brandId), $values)
        );
        $map = array();
        foreach ($rows as $row) {
            $map[(int) ($row['id'] ?? 0)] = $row;
        }
        foreach (array(
            'reporter_user_id' => 'reporter',
            'primary_subject_user_id' => 'subject',
            'primary_affected_user_id' => 'affected',
            'case_owner_user_id' => 'owner',
            'investigator_user_id' => 'investigator',
        ) as $field => $prefix) {
            $id = (int) ($case[$field] ?? 0);
            $person = isset($map[$id]) ? $map[$id] : array();
            $case[$prefix . '_name'] = $person['display_name'] ?? null;
            $case[$prefix . '_employee_code'] = $person['employee_code'] ?? null;
        }
        return $case;
    }

    public function getCaseTypes(int $brandId): array
    {
        return $this->fetchAll(
            "SELECT * FROM hrms_hr_case_types
             WHERE status='active' AND (brand_id=? OR brand_id=0)
             ORDER BY sort_order ASC, type_label ASC",
            array($brandId)
        );
    }

    public function getDashboard(int $brandId, array $filters = array()): array
    {
        $mode = (string) ($filters['_scope_mode'] ?? 'full');
        $actorId = (int) ($filters['_actor_user_id'] ?? 0);
        $permissions = isset($filters['_permissions']) && is_array($filters['_permissions'])
            ? $filters['_permissions']
            : array();
        $canConfidential = !empty($filters['_can_view_confidential'])
            || HrCasePermissionResolver::can($permissions, 'hr_cases.confidential.view');

        $where = array('brand_id = ?');
        $params = array($brandId);
        if ($mode === 'self') {
            $where[] = '(reporter_user_id = ? OR primary_affected_user_id = ? OR primary_subject_user_id = ?)';
            $params[] = $actorId;
            $params[] = $actorId;
            $params[] = $actorId;
        } elseif ($mode === 'manager') {
            if ($actorId <= 0) {
                return array(
                    'open_cases' => 0,
                    'overdue_cases' => 0,
                    'high_severity_open' => 0,
                    'review_cases' => 0,
                    'decision_pending' => 0,
                    'action_pending' => 0,
                    'on_hold_cases' => 0,
                    'scope_mode' => $mode,
                );
            }
            $where[] = '(primary_subject_user_id IS NULL OR primary_subject_user_id <> ?)';
            $params[] = $actorId;
            $where[] = "(
                reporter_user_id = ?
                OR EXISTS (
                    SELECT 1 FROM hrms_hr_case_participants manager_scope
                    WHERE manager_scope.brand_id=hrms_hr_cases.brand_id
                      AND manager_scope.case_id=hrms_hr_cases.id
                      AND manager_scope.user_id=?
                      AND manager_scope.participant_role='manager'
                      AND manager_scope.status='active'
                )
            )";
            $params[] = $actorId;
            $params[] = $actorId;
        } elseif ($mode === 'investigator') {
            $where[] = '(investigator_user_id = ? OR case_owner_user_id = ?)';
            $params[] = $actorId;
            $params[] = $actorId;
        } elseif ($mode === 'approver') {
            $where[] = 'EXISTS (SELECT 1 FROM hrms_hr_case_approvals scope_approval WHERE scope_approval.brand_id=hrms_hr_cases.brand_id AND scope_approval.case_id=hrms_hr_cases.id AND scope_approval.approver_user_id=?)';
            $params[] = $actorId;
        } elseif ($mode === 'decision') {
            $where[] = 'case_owner_user_id = ?';
            $params[] = $actorId;
        } elseif ($mode === 'none') {
            return array(
                'open_cases' => 0,
                'overdue_cases' => 0,
                'high_severity_open' => 0,
                'decision_pending' => 0,
                'action_pending' => 0,
                'review_cases' => 0,
                'on_hold_cases' => 0,
                'scope_mode' => $mode,
            );
        }
        if (!$canConfidential && !in_array($mode, array('self', 'investigator'), true)) {
            $where[] = "confidentiality <> 'highly_confidential'";
        }
        $whereSql = implode(' AND ', $where);

        $open = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM hrms_hr_cases
             WHERE {$whereSql} AND status NOT IN ('closed','cancelled','resolved')",
            $params
        );
        $overdue = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM hrms_hr_cases
             WHERE {$whereSql} AND status NOT IN ('closed','cancelled','resolved')
               AND (
                    (status='action_pending' AND EXISTS (
                        SELECT 1 FROM hrms_hr_case_actions dashboard_action
                        WHERE dashboard_action.brand_id=hrms_hr_cases.brand_id
                          AND dashboard_action.case_id=hrms_hr_cases.id
                          AND dashboard_action.status IN ('pending','in_progress')
                          AND dashboard_action.due_at IS NOT NULL
                          AND dashboard_action.due_at < NOW()
                    ))
                    OR (status<>'action_pending' AND due_at IS NOT NULL AND due_at < NOW())
               )",
            $params
        );
        $critical = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM hrms_hr_cases
             WHERE {$whereSql} AND severity IN ('high','critical') AND status NOT IN ('closed','cancelled','resolved')",
            $params
        );
        $pendingDecision = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM hrms_hr_cases
             WHERE {$whereSql} AND status = 'decision_pending'",
            $params
        );
        $pendingAction = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM hrms_hr_cases
             WHERE {$whereSql} AND status = 'action_pending'",
            $params
        );
        $reviewCases = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM hrms_hr_cases
             WHERE {$whereSql} AND status IN ('investigation','awaiting_response')",
            $params
        );
        $onHoldCases = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM hrms_hr_cases
             WHERE {$whereSql} AND status = 'on_hold'",
            $params
        );

        return array(
            'open_cases' => (int) ($open['total'] ?? 0),
            'overdue_cases' => (int) ($overdue['total'] ?? 0),
            'high_severity_open' => (int) ($critical['total'] ?? 0),
            'review_cases' => (int) ($reviewCases['total'] ?? 0),
            'decision_pending' => (int) ($pendingDecision['total'] ?? 0),
            'action_pending' => (int) ($pendingAction['total'] ?? 0),
            'on_hold_cases' => (int) ($onHoldCases['total'] ?? 0),
            'scope_mode' => $mode,
        );
    }

    public function getInsights(int $brandId, array $filters = array()): array
    {
        $where = 'brand_id=?';
        $params = array($brandId);
        if (!empty($filters['_exclude_highly_confidential'])) {
            $where .= " AND confidentiality <> 'highly_confidential'";
        }
        $byType = $this->fetchAll(
            "SELECT case_type_key, COUNT(*) AS total
             FROM hrms_hr_cases WHERE {$where}
             GROUP BY case_type_key ORDER BY total DESC",
            $params
        );
        $byStatus = $this->fetchAll(
            "SELECT status, COUNT(*) AS total
             FROM hrms_hr_cases WHERE {$where}
             GROUP BY status ORDER BY total DESC",
            $params
        );
        $bySeverity = $this->fetchAll(
            "SELECT severity, COUNT(*) AS total
             FROM hrms_hr_cases WHERE {$where}
             GROUP BY severity ORDER BY FIELD(severity,'critical','high','medium','low')",
            $params
        );
        return array(
            'by_type' => $byType,
            'by_status' => $byStatus,
            'by_severity' => $bySeverity,
        );
    }

    public function getAuditEvents(int $brandId, array $filters = array()): array
    {
        $where = array('e.brand_id = ?');
        $params = array($brandId);
        $caseId = (int) ($filters['case_id'] ?? 0);
        if ($caseId > 0) {
            $where[] = 'e.case_id = ?';
            $params[] = $caseId;
        }
        $limit = $this->safeLimit($filters['limit'] ?? 100, 100, 500);
        $whereSql = implode(' AND ', $where);
        return $this->fetchAll(
            "SELECT e.*, c.case_number, c.confidentiality,
                    actor.display_name AS actor_display_name, actor.employee_code AS actor_employee_code
             FROM hrms_hr_case_events e
             LEFT JOIN hrms_hr_cases c ON c.id = e.case_id AND c.brand_id = e.brand_id
             LEFT JOIN hrms_users actor ON actor.id=e.actor_user_id AND actor.brand_id=e.brand_id
             WHERE {$whereSql}
             ORDER BY e.id DESC
             LIMIT {$limit}",
            $params
        );
    }

    public function getCaseStrict(int $brandId, int $caseId): array
    {
        $row = $this->fetchOne(
            'SELECT * FROM hrms_hr_cases WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId, $caseId)
        );
        if (empty($row)) {
            throw new \InvalidArgumentException('HR Case was not found.');
        }
        return $row;
    }

    public function isReportingManager(int $brandId, int $employeeId, int $managerUserId): bool
    {
        if ($brandId <= 0 || $employeeId <= 0 || $managerUserId <= 0 || $employeeId === $managerUserId) {
            return false;
        }
        $authoritative = $this->fetchOne(
            "SELECT 1 matched
             FROM hrms_employee_position_assignments employee_assignment
             INNER JOIN hrms_positions employee_position
               ON employee_position.id=employee_assignment.position_id AND employee_position.brand_id=employee_assignment.brand_id
             INNER JOIN hrms_employee_position_assignments manager_assignment
               ON manager_assignment.position_id=employee_position.reports_to_position_id
              AND manager_assignment.brand_id=employee_assignment.brand_id
              AND manager_assignment.status='active' AND manager_assignment.is_primary=1
             WHERE employee_assignment.brand_id=? AND employee_assignment.employee_id=?
               AND employee_assignment.status='active' AND employee_assignment.is_primary=1
               AND manager_assignment.employee_id=? LIMIT 1",
            array($brandId, $employeeId, $managerUserId)
        );
        if (!empty($authoritative)) {
            return true;
        }
        $fallback = $this->fetchOne(
            "SELECT 1 matched FROM hrms_users employee
             INNER JOIN hrms_departments department
               ON department.id=employee.department_id AND department.brand_id=employee.brand_id
             WHERE employee.brand_id=? AND employee.id=? AND department.manager_user_id=? LIMIT 1",
            array($brandId, $employeeId, $managerUserId)
        );
        return !empty($fallback);
    }

    private function managedEmployeeIds(int $brandId, int $managerUserId): array
    {
        $rows = $this->fetchAll(
            "SELECT employee_assignment.employee_id AS employee_id
             FROM hrms_employee_position_assignments manager_assignment
             INNER JOIN hrms_positions employee_position
               ON employee_position.reports_to_position_id = manager_assignment.position_id
              AND employee_position.brand_id = manager_assignment.brand_id
             INNER JOIN hrms_employee_position_assignments employee_assignment
               ON employee_assignment.position_id = employee_position.id
              AND employee_assignment.brand_id = manager_assignment.brand_id
              AND employee_assignment.status='active' AND employee_assignment.is_primary=1
             WHERE manager_assignment.brand_id=? AND manager_assignment.employee_id=?
               AND manager_assignment.status='active' AND manager_assignment.is_primary=1",
            array($brandId, $managerUserId)
        );
        $ids = array();
        foreach ($rows as $row) {
            $id = (int) ($row['employee_id'] ?? 0);
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        $dept = $this->fetchAll(
            "SELECT u.id AS employee_id
             FROM hrms_departments d
             INNER JOIN hrms_users u ON u.department_id=d.id AND u.brand_id=d.brand_id AND u.user_type='employee'
             WHERE d.brand_id=? AND d.manager_user_id=?",
            array($brandId, $managerUserId)
        );
        foreach ($dept as $row) {
            $id = (int) ($row['employee_id'] ?? 0);
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        return array_values($ids);
    }

    private function redactListRow(array $row, bool $canConfidential, string $mode, int $actorUserId = 0): array
    {
        $confidentiality = (string) ($row['confidentiality'] ?? 'standard');
        $isConfidential = in_array($confidentiality, array('restricted', 'highly_confidential'), true);
        // List never returns allegation body for unauthorized / restricted without confidential.view
        if ($isConfidential && !$canConfidential) {
            $row['allegation'] = null;
        }
        if ($mode === 'self' || $mode === 'self_subject') {
            $subjectOnly = $actorUserId > 0
                && (int) ($row['primary_subject_user_id'] ?? 0) === $actorUserId
                && (int) ($row['reporter_user_id'] ?? 0) !== $actorUserId
                && (int) ($row['primary_affected_user_id'] ?? 0) !== $actorUserId;
            $row['allegation'] = null;
            $row['summary'] = null;
            if ($subjectOnly) {
                // Subject self-service exists only so the employee can respond to a
                // governed request or notice. Do not disclose allegation-like titles
                // or internal next-action wording in the list.
                $row['title'] = 'Employee Relations matter';
                $row['next_action'] = 'Review requests or notices requiring your action';
            }
            // Employee lists do not expose internal ownership or other participant identities.
            foreach (array(
                'reporter_user_id', 'primary_subject_user_id', 'primary_affected_user_id',
                'case_owner_user_id', 'investigator_user_id',
                'reporter_name', 'reporter_employee_code', 'subject_name', 'subject_employee_code',
                'affected_name', 'affected_employee_code', 'owner_name', 'owner_employee_code',
                'investigator_name', 'investigator_employee_code'
            ) as $key) {
                $row[$key] = null;
            }
        }
        if ($mode === 'manager') {
            foreach (array(
                'case_owner_user_id', 'investigator_user_id',
                'owner_name', 'owner_employee_code', 'investigator_name', 'investigator_employee_code'
            ) as $key) {
                $row[$key] = null;
            }
        }
        // Always strip heavy fields from list — allegation only when authorized and not self.
        if (!$canConfidential || $mode === 'manager') {
            if ($isConfidential) {
                $row['allegation'] = null;
            }
        }
        // Restricted list policy: never include allegation body for users without confidential.view
        if (!$canConfidential) {
            $row['allegation'] = null;
        }
        return $row;
    }

    private function seedSlaDueDates(int $brandId, string $typeKey, string $severity, string $from, array $type): array
    {
        $triageHours = $this->resolveSlaHours($brandId, $typeKey, $severity, 'triage', (int) ($type['sla_triage_hours'] ?? 24));
        $investHours = $this->resolveSlaHours($brandId, $typeKey, $severity, 'investigation', (int) ($type['sla_investigation_hours'] ?? 168));
        $decisionHours = $this->resolveSlaHours($brandId, $typeKey, $severity, 'decision', (int) ($type['sla_decision_hours'] ?? 72));

        $base = strtotime($from);
        if ($base === false) {
            $base = time();
        }

        // SLA values are stage durations. Keep downstream milestones ordered so
        // investigation can never be due before triage, and a decision can
        // never be due before the investigation milestone.
        $triageDue = $base + ($triageHours * 3600);
        $investigationDue = $triageDue + ($investHours * 3600);
        $decisionDue = $investigationDue + ($decisionHours * 3600);

        return array(
            'due_at' => date('Y-m-d H:i:s', $triageDue),
            'investigation_due_at' => date('Y-m-d H:i:s', $investigationDue),
            'decision_due_at' => date('Y-m-d H:i:s', $decisionDue),
        );
    }

    private function resolveSlaHours(int $brandId, string $typeKey, string $severity, string $slaKey, int $fallback): int
    {
        $row = $this->fetchOne(
            "SELECT due_hours FROM hrms_hr_case_sla_rules
             WHERE status='active' AND sla_key=?
               AND (brand_id=? OR brand_id=0)
               AND (severity=? OR severity IS NULL)
               AND (case_type_key=? OR case_type_key IS NULL)
             ORDER BY brand_id DESC,
               CASE WHEN case_type_key IS NULL THEN 1 ELSE 0 END,
               CASE WHEN severity IS NULL THEN 1 ELSE 0 END
             LIMIT 1",
            array($slaKey, $brandId, $severity, $typeKey)
        );
        $hours = (int) ($row['due_hours'] ?? 0);
        return $hours > 0 ? $hours : max(1, $fallback);
    }

    private function resolveCaseType(int $brandId, string $typeKey): array
    {
        return $this->fetchOne(
            "SELECT * FROM hrms_hr_case_types
             WHERE status='active' AND type_key=? AND (brand_id=? OR brand_id=0)
             ORDER BY brand_id DESC LIMIT 1",
            array($typeKey, $brandId)
        );
    }

    private function pick($value, array $allowed, string $fallback): string
    {
        $value = trim((string) $value);
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

    private function assertUserInBrand(int $brandId, int $userId, string $label): void
    {
        if ($userId <= 0) {
            return;
        }
        $user = $this->fetchOne(
            'SELECT id, brand_id FROM hrms_users WHERE id=? LIMIT 1',
            array($userId)
        );
        if (empty($user)) {
            throw new \InvalidArgumentException($label . ' was not found.');
        }
        if ((int) ($user['brand_id'] ?? 0) !== $brandId) {
            throw new \LogicException('Cross-brand HR Case participant linkage is not allowed.');
        }
    }
}
