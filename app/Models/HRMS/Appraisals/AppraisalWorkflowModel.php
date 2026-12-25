<?php

namespace App\Models\HRMS\Appraisals;


/**
 * Review & Finalize approval/workflow read model.
 *
 * Owns approval queue/read/detail assembly. Shared recommendation, approval-step
 * primitives and permission helpers remain transitional protected infrastructure
 * in AppraisalBaseModel after the final domain split.
 * PHP 7.4 compatible.
 */
class AppraisalWorkflowModel extends AppraisalBaseModel
{
    public function getApprovalDeskPageData($brandId, int $viewerUserId, array $filters = [], array $viewerContext = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        $schema = $this->approvalWorkflowSchemaStatus();
        $canManageDepartment = $this->canManageDepartmentApprovalFromContext($viewerContext);
        $canManageManagement = $this->canManageManagementApprovalFromContext($viewerContext);
        $canManage = $this->canManageApprovalDeskFromContext($viewerContext);
        $cycles = $this->approvalDeskCycleOptions($brandId);

        if (empty($schema['schema_ready'])) {
            $missing = !empty($schema['missing_tables']) ? implode(', ', $schema['missing_tables']) : 'required appraisal workflow tables';
            return array(
                'schema_ready' => false,
                'missing_tables' => $schema['missing_tables'],
                'summary' => $this->emptyApprovalDeskSummary(),
                'rows' => array(),
                'selected_assignment' => null,
                'can_manage' => $canManage,
                'can_manage_department' => $canManageDepartment,
                'can_manage_management' => $canManageManagement,
                'cycles' => $cycles,
                'filters' => $filters,
                'message' => 'Approval workflow schema is incomplete (' . $missing . '). Import database/hrms_appraisal_enterprise_workflow_schema.sql into hrms_db before using Approval Desk, calibration gates, or final publish.',
            );
        }

        $rows = $this->fetchApprovalDeskRows($brandId, $filters, $viewerContext);
        $selectedId = (int) ($filters['assignment_id'] ?? 0);
        if ($selectedId <= 0 && !empty($rows[0]['assignment_id'])) {
            $selectedId = (int) $rows[0]['assignment_id'];
        }

        return array(
            'schema_ready' => true,
            'missing_tables' => array(),
            'summary' => $this->approvalDeskSummary($rows),
            'rows' => $rows,
            'selected_assignment' => $selectedId > 0 ? $this->getApprovalDeskAssignmentDetail($brandId, $selectedId) : null,
            'can_manage' => $canManage,
            'can_manage_department' => $canManageDepartment,
            'can_manage_management' => $canManageManagement,
            'cycles' => $cycles,
            'filters' => $filters,
            'scope' => $this->approvalDeskScopeLabel($viewerContext),
        );
    }

    protected function fetchApprovalDeskRows($brandId, array $filters, array $viewerContext = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if (empty($this->approvalWorkflowSchemaStatus()['schema_ready'])) {
            return array();
        }
        $assign = $this->tables['assignments'];
        $cycles = $this->tables['cycles'];
        $users = $this->tables['users'];
        $dept = $this->tables['departments'];
        $des = $this->tables['designations'];
        $cal = $this->tables['calibrations'];
        $fr = $this->tables['final_results'];
        $reviews = $this->tables['reviews'];
        $where = array('a.brand_id = ?', "a.status IN ('manager_submitted','hr_calibration','finalized')", "c.status NOT IN ('archived','cancelled')");
        $params = array($brandId);
        if (!empty($filters['assignment_id'])) { $where[] = 'a.id = ?'; $params[] = (int) $filters['assignment_id']; }
        if (!empty($filters['cycle_id'])) { $where[] = 'a.cycle_id = ?'; $params[] = (int) $filters['cycle_id']; }
        $q = $this->cleanString($filters['q'] ?? '', 120);
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = '(u.display_name LIKE ? OR u.employee_code LIKE ? OR c.cycle_name LIKE ? OR c.cycle_code LIKE ? OR d.department_name LIKE ? OR ds.designation_name LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like);
        }
        $sql = "SELECT a.brand_id, a.id AS assignment_id, a.status AS assignment_status, a.cycle_id, a.employee_user_id, a.reviewer_user_id, a.hr_owner_user_id,
                       a.manager_submitted_at, a.finalized_at, a.published_at,
                       c.cycle_code, c.cycle_name, c.review_period_start, c.review_period_end, c.calibration_due, c.result_publish_date,
                       u.display_name AS employee_name, u.employee_code, u.work_email,
                       rv.display_name AS reviewer_name,
                       COALESCE(d.department_name, 'No Department') AS department_name,
                       COALESCE(ds.designation_name, 'Employee') AS designation_name,
                       cal.id AS calibration_id, cal.status AS calibration_status, cal.hr_final_rating, cal.final_grade, cal.promotion_recommendation, cal.pip_recommendation,
                       fr.id AS final_result_id, fr.status AS final_result_status, fr.final_score, fr.final_rating, fr.final_grade AS result_final_grade,
                       mr.overall_rating AS manager_overall_rating, mr.recommendation_json AS manager_recommendation_json
                FROM {$assign} a
                INNER JOIN {$cycles} c ON c.id = a.cycle_id AND c.brand_id = a.brand_id
                INNER JOIN {$users} u ON u.id = a.employee_user_id AND u.brand_id = a.brand_id
                LEFT JOIN {$users} rv ON rv.id = a.reviewer_user_id AND rv.brand_id = a.brand_id
                LEFT JOIN {$dept} d ON d.id = u.department_id AND d.brand_id = a.brand_id
                LEFT JOIN {$des} ds ON ds.id = u.designation_id AND ds.brand_id = a.brand_id
                LEFT JOIN {$cal} cal ON cal.assignment_id = a.id AND cal.brand_id = a.brand_id
                LEFT JOIN {$fr} fr ON fr.assignment_id = a.id AND fr.brand_id = a.brand_id
                LEFT JOIN {$reviews} mr ON mr.assignment_id = a.id AND mr.brand_id = a.brand_id AND mr.review_type = 'manager' AND COALESCE(mr.status,'') <> 'superseded'
                WHERE " . implode(' AND ', $where) . "
                ORDER BY FIELD(a.status, 'manager_submitted','hr_calibration','finalized'), c.review_period_end DESC, u.display_name ASC, a.id DESC";
        $rows = $this->fetchAll($sql, $params);
        $assignmentIds = array();
        foreach ($rows as $row) { $assignmentIds[] = (int) ($row['assignment_id'] ?? 0); }
        $stepMap = $this->approvalStepsByAssignment($brandId, $assignmentIds);
        $out = array();
        $statusFilter = $this->cleanString($filters['status'] ?? 'all', 40);
        $levelFilter = $this->cleanString($filters['level'] ?? 'all', 40);
        foreach ($rows as $row) {
            $formatted = $this->formatApprovalDeskRow($row, $stepMap[(int) ($row['assignment_id'] ?? 0)] ?? array());
            if ($statusFilter !== 'all' && $statusFilter !== '' && $formatted['next_status'] !== $statusFilter) { continue; }
            if ($levelFilter !== 'all' && $levelFilter !== '' && $formatted['next_step_key'] !== $levelFilter) { continue; }
            $out[] = $formatted;
        }
        return $out;
    }

    protected function formatApprovalDeskRow(array $row, array $steps): array
    {
        $row['assignment_id'] = (int) ($row['assignment_id'] ?? 0);
        $row['cycle_id'] = (int) ($row['cycle_id'] ?? 0);
        $row['employee_user_id'] = (int) ($row['employee_user_id'] ?? 0);
        $row['assignment_status'] = (string) ($row['assignment_status'] ?? 'manager_submitted');
        $deptStatus = (string) ($steps['department_head']['status'] ?? 'pending');
        $mgmtStatus = (string) ($steps['management']['status'] ?? (!empty($row['final_result_id']) ? 'pending' : 'not_ready'));
        $resultStatus = strtolower(trim((string) ($row['final_result_status'] ?? '')));
        $nextStep = 'department_head';
        $nextStatus = $deptStatus;
        if (in_array($deptStatus, array('approved','skipped'), true) || in_array($row['assignment_status'], array('hr_calibration','finalized'), true)) {
            $calibrationStatus = strtolower(trim((string) ($row['calibration_status'] ?? '')));
            $returnedToHr = $row['assignment_status'] === 'hr_calibration'
                && in_array($mgmtStatus, array('sent_back', 'rejected'), true);
            $calibrationOpen = $row['assignment_status'] === 'hr_calibration'
                && $calibrationStatus !== ''
                && $calibrationStatus !== 'finalized';
            if ($returnedToHr || $calibrationOpen) {
                // Management send-back reopens HR Calibration; do not keep next_step on management.
                $nextStep = 'hr_calibration';
                $nextStatus = $returnedToHr ? 'returned_to_hr' : 'ready_for_hr';
            } elseif (!empty($row['final_result_id']) || $row['assignment_status'] === 'finalized') {
                // Management is only current while its step is still open.
                // After approve/skip, ownership moves to Ready to Publish (never stay stuck on Management).
                if (in_array($mgmtStatus, array('approved', 'skipped'), true) || in_array($resultStatus, array('published', 'locked'), true)) {
                    $nextStep = 'publish';
                    $nextStatus = in_array($resultStatus, array('published', 'locked'), true) ? $resultStatus : 'ready_to_publish';
                } else {
                    $nextStep = 'management';
                    $nextStatus = $mgmtStatus !== '' ? $mgmtStatus : 'pending';
                }
            } else {
                $nextStep = 'hr_calibration';
                $nextStatus = 'ready_for_hr';
            }
        }
        $row['department_approval_status'] = $deptStatus;
        $row['management_approval_status'] = $mgmtStatus;
        $row['department_approval_label'] = $this->labelText($deptStatus);
        $row['management_approval_label'] = $this->labelText($mgmtStatus);
        $row['next_step_key'] = $nextStep;
        if ($nextStep === 'management') {
            $row['next_step_label'] = 'Management Final Approval';
        } elseif ($nextStep === 'hr_calibration') {
            $row['next_step_label'] = 'Ready for HR Calibration';
        } elseif ($nextStep === 'publish') {
            $row['next_step_label'] = $nextStatus === 'published' || $nextStatus === 'locked'
                ? $this->labelText($nextStatus)
                : 'Ready to Publish';
        } else {
            $row['next_step_label'] = 'Department / Functional Head Review';
        }
        $row['next_status'] = $nextStatus;
        if ($nextStatus === 'pending' && in_array($nextStep, array('department_head', 'management'), true)) {
            $row['next_status_label'] = 'Approval Pending';
        } elseif ($nextStatus === 'ready_for_hr') {
            $row['next_status_label'] = 'Ready for HR';
        } elseif ($nextStatus === 'returned_to_hr') {
            $row['next_status_label'] = 'Returned to HR Calibration';
        } elseif ($nextStatus === 'ready_to_publish') {
            $row['next_status_label'] = 'Ready to Publish';
        } else {
            $row['next_status_label'] = $this->labelText($nextStatus);
        }
        $row['assignment_status_label'] = $this->labelText($row['assignment_status']);
        if ((string) ($row['assignment_status'] ?? '') === 'manager_submitted' && ($row['department_approval_status'] ?? '') === 'pending') {
            $row['assignment_status_label'] = 'Manager Submitted · Approval Pending';
        }
        $row['calibration_status_label'] = $this->labelText($row['calibration_status'] ?? 'pending');
        $row['final_result_status_label'] = $this->labelText($row['final_result_status'] ?? 'not_ready');
        $row['manager_recommendation'] = $this->decodeJsonArray($row['manager_recommendation_json'] ?? null);
        foreach (array('review_period_start','review_period_end','manager_submitted_at','finalized_at','published_at','calibration_due','result_publish_date') as $field) {
            $v = (string) ($row[$field] ?? '');
            $row[$field . '_label'] = $v !== '' ? date(strpos($v, ':') !== false ? 'M d, Y h:i A' : 'M d, Y', strtotime($v)) : 'Not set';
        }
        $row['recommendations'] = $this->fetchRecommendationRecords(\App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? ''), (int) ($row['assignment_id'] ?? 0));
        $row['recommendation_summary'] = $this->summariseRecommendationRecords($row['recommendations']);
        return $row;
    }

    protected function approvalStepsByAssignment($brandId, array $assignmentIds): array
    {
        $assignmentIds = array_values(array_unique(array_filter(array_map('intval', $assignmentIds))));
        if (empty($assignmentIds) || !$this->hasTable($this->tables['approval_steps'])) { return array(); }
        $steps = $this->tables['approval_steps'];
        $placeholders = implode(',', array_fill(0, count($assignmentIds), '?'));
        $params = array_merge(array(\App\Services\HRMS\FactorOrganizationKey::id($brandId)), $assignmentIds);
        $rows = $this->fetchAll("SELECT * FROM {$steps} WHERE brand_id = ? AND assignment_id IN ({$placeholders}) ORDER BY id DESC", $params);
        $out = array();
        foreach ($rows as $row) {
            $aid = (int) ($row['assignment_id'] ?? 0);
            $key = (string) ($row['step_key'] ?? '');
            if ($aid <= 0 || $key === '') { continue; }
            if (!isset($out[$aid])) { $out[$aid] = array(); }
            if (!isset($out[$aid][$key])) { $out[$aid][$key] = $row; }
        }
        return $out;
    }

    protected function approvalHistoryForAssignment($brandId, int $assignmentId): array
    {
        if (!$this->hasTable($this->tables['approval_steps']) || $assignmentId <= 0) {
            return array();
        }

        $steps = $this->tables['approval_steps'];
        $rows = $this->fetchAll(
            "SELECT s.*, u.display_name AS acted_by_name
             FROM {$steps} s
             LEFT JOIN {$this->tables['users']} u ON u.id = s.acted_by_user_id AND u.brand_id = s.brand_id
             WHERE s.brand_id = ? AND s.assignment_id = ?
             ORDER BY s.approval_level ASC, s.id ASC",
            array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $assignmentId)
        );

        foreach ($rows as $index => $row) {
            $rows[$index]['step_label'] = (string) ($row['step_label'] ?? $this->labelText($row['step_key'] ?? ''));
            $rows[$index]['status_label'] = $this->labelText($row['status'] ?? 'pending');
            $rows[$index]['acted_by_name'] = (string) ($row['acted_by_name'] ?? '');
            $rows[$index]['acted_at_label'] = !empty($row['acted_at']) ? date('M d, Y h:i A', strtotime((string) $row['acted_at'])) : 'Pending';
            $rows[$index]['created_at_label'] = !empty($row['created_at']) ? date('M d, Y h:i A', strtotime((string) $row['created_at'])) : 'Not set';
        }

        return $rows;
    }

    protected function getApprovalDeskAssignmentDetail($brandId, int $assignmentId): ?array
    {
        $rows = $this->fetchApprovalDeskRows($brandId, array('assignment_id' => $assignmentId), array('_force_all_approvals' => true));
        if (empty($rows)) { return null; }
        $row = $rows[0];
        $row['approval_steps'] = $this->approvalStepsByAssignment($brandId, array($assignmentId))[$assignmentId] ?? array();
        $row['approval_history'] = $this->approvalHistoryForAssignment($brandId, $assignmentId);
        $row['recommendations'] = $this->fetchRecommendationRecords($brandId, $assignmentId);
        $row['recommendation_summary'] = $this->summariseRecommendationRecords($row['recommendations']);
        $row['attendance_evidence'] = $this->attendanceEvidenceForAssignment($brandId, $assignmentId);
        $row['self_review_answers'] = $this->attachEvidenceFilesToAnswerRows(
            $brandId,
            $assignmentId,
            $this->reviewAnswersForType($brandId, $assignmentId, 'self')
        );
        $row['manager_review_answers'] = $this->attachEvidenceFilesToAnswerRows(
            $brandId,
            $assignmentId,
            $this->reviewAnswersForType($brandId, $assignmentId, 'manager')
        );
        $row['evidence_files_by_question'] = $this->evidenceFilesByQuestion($brandId, $assignmentId, 0);
        $row['evidence_count'] = $this->evidenceCountForAssignment($brandId, $assignmentId);
        $row['rating_scale'] = $this->effectiveRatingScaleForCycle(
            $brandId,
            (int) ($row['cycle_id'] ?? 0)
        );
        return $row;
    }

    protected function approvalDeskSummary(array $rows): array
    {
        $summary = $this->emptyApprovalDeskSummary();
        $summary['total_items'] = count($rows);
        foreach ($rows as $row) {
            if (($row['next_step_key'] ?? '') === 'department_head' && ($row['department_approval_status'] ?? '') === 'pending') { $summary['dept_pending']++; }
            if (($row['next_step_key'] ?? '') === 'management' && ($row['management_approval_status'] ?? '') === 'pending') { $summary['management_pending']++; }
            if (($row['department_approval_status'] ?? '') === 'approved') { $summary['dept_approved']++; }
            if (($row['management_approval_status'] ?? '') === 'approved') { $summary['management_approved']++; }
            if (($row['next_status'] ?? '') === 'rejected') { $summary['rejected']++; }
            if (($row['next_status'] ?? '') === 'sent_back') { $summary['sent_back']++; }
            if (!empty($row['final_result_id'])) { $summary['final_result_ready']++; }
        }
        return $summary;
    }

    protected function emptyApprovalDeskSummary(): array
    {
        return array('total_items' => 0, 'dept_pending' => 0, 'dept_approved' => 0, 'management_pending' => 0, 'management_approved' => 0, 'final_result_ready' => 0, 'rejected' => 0, 'sent_back' => 0);
    }

    protected function approvalWorkflowSchemaStatus(): array
    {
        $missing = array();
        foreach (array('approval_steps','recommendations','assignments','cycles','users','reviews','calibrations','final_results') as $key) {
            if (!$this->hasTable($this->tables[$key])) { $missing[] = $this->tables[$key]; }
        }
        return array('schema_ready' => empty($missing), 'missing_tables' => $missing);
    }

    protected function approvalDeskCycleOptions($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->hasTable($this->tables['cycles'])) {
            return array();
        }
        try {
            $rows = $this->fetchAll(
                "SELECT id, cycle_code, cycle_name, status FROM {$this->tables['cycles']} WHERE brand_id = ? AND status NOT IN ('archived','cancelled') ORDER BY review_period_end DESC, id DESC LIMIT 50",
                array($brandId)
            );
        } catch (\Throwable $e) {
            return array();
        }
        $out = array();
        foreach ($rows as $row) {
            $name = trim((string) ($row['cycle_name'] ?? 'Cycle'));
            $code = trim((string) ($row['cycle_code'] ?? ''));
            $out[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'label' => $code !== '' ? ($name . ' (' . $code . ')') : $name,
                'status' => (string) ($row['status'] ?? ''),
            );
        }
        return $out;
    }

    protected function approvalDeskScopeLabel(array $context): string
    {
        return $this->canManageApprovalDeskFromContext($context) ? 'Approval queue' : 'Read-only approval queue';
    }
}
