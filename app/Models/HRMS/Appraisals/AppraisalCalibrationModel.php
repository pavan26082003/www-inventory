<?php

namespace App\Models\HRMS\Appraisals;


/**
 * HR calibration read model.
 * Owns calibration queue/detail/readiness and adjustment-history reads.
 * PHP 7.4 compatible.
 */
class AppraisalCalibrationModel extends AppraisalBaseModel
{
    public function getCalibrationPageData($brandId, int $viewerUserId, array $filters = [], array $viewerContext = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        $schema = $this->calibrationSchemaStatus();
        if (empty($schema['schema_ready'])) {
            return array(
                'schema_ready' => false,
                'missing_tables' => $schema['missing_tables'],
                'summary' => $this->emptyCalibrationSummary(),
                'rows' => array(),
                'selected_calibration' => null,
                'can_manage' => false,
                'settings' => $this->defaultWorkflowSettings(),
                'filters' => $filters,
            );
        }

        $canManage = $this->canManageCalibrationFromContext($viewerContext);
        if (!$canManage) {
            return array(
                'schema_ready' => true,
                'summary' => $this->emptyCalibrationSummary(),
                'rows' => array(),
                'selected_calibration' => null,
                'can_manage' => false,
                'settings' => $this->getWorkflowSettings($brandId),
                'filters' => $filters,
                'message' => 'You do not have permission to manage HR calibration.',
            );
        }

        $rows = $this->fetchCalibrationRows($brandId, $filters);
        $selectedId = (int) ($filters['calibration_id'] ?? 0);
        if ($selectedId <= 0 && !empty($rows[0]['id'])) {
            $selectedId = (int) $rows[0]['id'];
        }

        return array(
            'schema_ready' => true,
            'summary' => $this->calibrationSummary($rows),
            'rows' => $rows,
            'selected_calibration' => $selectedId > 0 ? $this->getCalibrationDetail($brandId, $selectedId) : null,
            'can_manage' => true,
            'settings' => $this->getWorkflowSettings($brandId),
            'filters' => $filters,
            'designations' => $this->fetchCalibrationDesignationOptions($brandId),
        );
    }

    protected function fetchCalibrationDesignationOptions($brandId): array
    {
        if (!$this->hasTable($this->tables['designations'])) {
            return array();
        }
        $rows = $this->fetchAll(
            "SELECT id, designation_name, designation_code FROM {$this->tables['designations']}
             WHERE brand_id = ? AND COALESCE(status,'active') NOT IN ('deleted','inactive')
             ORDER BY designation_name ASC LIMIT 500",
            array(\App\Services\HRMS\FactorOrganizationKey::id($brandId))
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

    protected function fetchCalibrationRows($brandId, array $filters): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $q = $this->cleanString($filters['q'] ?? '', 120);
        $status = $this->cleanString($filters['status'] ?? 'all', 40);
        if (!in_array($status, array('all','pending','calibrated','finalized'), true)) { $status = 'all'; }
        $cycleId = (int) ($filters['cycle_id'] ?? 0);

        $cal = $this->tables['calibrations'];
        $assign = $this->tables['assignments'];
        $cycles = $this->tables['cycles'];
        $users = $this->tables['users'];
        $dept = $this->tables['departments'];
        $des = $this->tables['designations'];
        $reviews = $this->tables['reviews'];

        $where = array('cal.brand_id = ?', "COALESCE(cal.status,'') <> 'superseded'");
        $params = array($brandId);
        if ($status !== 'all') { $where[] = 'cal.status = ?'; $params[] = $status; }
        if ($cycleId > 0) { $where[] = 'cal.cycle_id = ?'; $params[] = $cycleId; }
        if ($q !== '') {
            $where[] = '(u.display_name LIKE ? OR u.employee_code LIKE ? OR c.cycle_name LIKE ? OR c.cycle_code LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like);
        }

        $sql = "SELECT cal.*, a.status AS assignment_status, a.reviewer_user_id, a.hr_owner_user_id, a.self_submitted_at, a.manager_submitted_at,
                       c.cycle_name, c.cycle_code, c.review_period_start, c.review_period_end, c.calibration_due, c.result_publish_date,
                       u.display_name AS employee_name, u.employee_code, u.department_id, u.designation_id,
                       COALESCE(d.department_name, 'No Department') AS department_name,
                       COALESCE(ds.designation_name, 'Employee') AS designation_name,
                       COALESCE(rv.display_name, 'Reviewer not set') AS reviewer_name,
                       selfr.overall_rating AS self_rating, selfr.overall_score AS self_score, selfr.status AS self_review_status,
                       mr.overall_rating AS manager_overall_rating, mr.overall_score AS manager_overall_score, mr.strengths AS manager_strengths, mr.improvement_areas AS manager_improvement_areas, mr.comments AS manager_comments, mr.status AS manager_review_status
                FROM {$cal} cal
                INNER JOIN {$assign} a ON a.id = cal.assignment_id AND a.brand_id = cal.brand_id
                INNER JOIN {$cycles} c ON c.id = cal.cycle_id AND c.brand_id = cal.brand_id
                INNER JOIN {$users} u ON u.id = cal.employee_user_id AND u.brand_id = cal.brand_id
                LEFT JOIN {$users} rv ON rv.id = a.reviewer_user_id AND rv.brand_id = cal.brand_id
                LEFT JOIN {$dept} d ON d.id = u.department_id AND d.brand_id = cal.brand_id
                LEFT JOIN {$des} ds ON ds.id = u.designation_id AND ds.brand_id = cal.brand_id
                LEFT JOIN {$reviews} selfr ON selfr.assignment_id = a.id AND selfr.brand_id = cal.brand_id AND selfr.review_type = 'self' AND COALESCE(selfr.status,'') <> 'superseded'
                LEFT JOIN {$reviews} mr ON mr.assignment_id = a.id AND mr.brand_id = cal.brand_id AND mr.review_type = 'manager' AND COALESCE(mr.status,'') <> 'superseded'
                WHERE " . implode(' AND ', $where) . "
                ORDER BY FIELD(cal.status, 'pending','calibrated','finalized'), c.calibration_due ASC, u.display_name ASC, cal.id DESC";

        $rows = $this->fetchAll($sql, $params);
        $out = array();
        foreach ($rows as $row) { $out[] = $this->formatCalibrationRow($row, $brandId); }
        return $out;
    }

    protected function getCalibrationDetail($brandId, int $calibrationId): ?array
    {
        if ($calibrationId <= 0) { return null; }
        $rows = $this->fetchCalibrationRows($brandId, array('calibration_id' => $calibrationId));
        if (!empty($rows)) {
            foreach ($rows as $row) {
                if ((int) ($row['id'] ?? 0) === $calibrationId) { return $this->enrichCalibrationDetail($brandId, $row); }
            }
        }
        // Direct fallback by id so selected detail works even with filters.
        $cal = $this->tables['calibrations'];
        $assign = $this->tables['assignments'];
        $cycles = $this->tables['cycles'];
        $users = $this->tables['users'];
        $dept = $this->tables['departments'];
        $des = $this->tables['designations'];
        $reviews = $this->tables['reviews'];
        $sql = "SELECT cal.*, a.status AS assignment_status, a.reviewer_user_id, a.hr_owner_user_id, a.self_submitted_at, a.manager_submitted_at,
                       c.cycle_name, c.cycle_code, c.review_period_start, c.review_period_end, c.calibration_due, c.result_publish_date,
                       u.display_name AS employee_name, u.employee_code, u.department_id, u.designation_id,
                       COALESCE(d.department_name, 'No Department') AS department_name,
                       COALESCE(ds.designation_name, 'Employee') AS designation_name,
                       COALESCE(rv.display_name, 'Reviewer not set') AS reviewer_name,
                       selfr.overall_rating AS self_rating, selfr.overall_score AS self_score, selfr.status AS self_review_status,
                       mr.overall_rating AS manager_overall_rating, mr.overall_score AS manager_overall_score, mr.strengths AS manager_strengths, mr.improvement_areas AS manager_improvement_areas, mr.comments AS manager_comments, mr.status AS manager_review_status
                FROM {$cal} cal
                INNER JOIN {$assign} a ON a.id = cal.assignment_id AND a.brand_id = cal.brand_id
                INNER JOIN {$cycles} c ON c.id = cal.cycle_id AND c.brand_id = cal.brand_id
                INNER JOIN {$users} u ON u.id = cal.employee_user_id AND u.brand_id = cal.brand_id
                LEFT JOIN {$users} rv ON rv.id = a.reviewer_user_id AND rv.brand_id = cal.brand_id
                LEFT JOIN {$dept} d ON d.id = u.department_id AND d.brand_id = cal.brand_id
                LEFT JOIN {$des} ds ON ds.id = u.designation_id AND ds.brand_id = cal.brand_id
                LEFT JOIN {$reviews} selfr ON selfr.assignment_id = a.id AND selfr.brand_id = cal.brand_id AND selfr.review_type = 'self' AND COALESCE(selfr.status,'') <> 'superseded'
                LEFT JOIN {$reviews} mr ON mr.assignment_id = a.id AND mr.brand_id = cal.brand_id AND mr.review_type = 'manager' AND COALESCE(mr.status,'') <> 'superseded'
                WHERE cal.brand_id = ? AND cal.id = ? LIMIT 1";
        $row = $this->fetchOne($sql, array($brandId, $calibrationId));
        if (empty($row)) { return null; }
        return $this->enrichCalibrationDetail($brandId, $this->formatCalibrationRow($row, $brandId));
    }

    protected function enrichCalibrationDetail($brandId, array $row): array
    {
        $assignmentId = (int) ($row['assignment_id'] ?? 0);
        $row['self_review_answers'] = $this->attachEvidenceFilesToAnswerRows($brandId, $assignmentId, $this->reviewAnswersForType($brandId, $assignmentId, 'self'));
        $row['manager_review_answers'] = $this->attachEvidenceFilesToAnswerRows($brandId, $assignmentId, $this->reviewAnswersForType($brandId, $assignmentId, 'manager'));
        $row['attendance_evidence'] = $this->attendanceEvidenceForAssignment($brandId, $assignmentId);
        $row['evidence_files_by_question'] = $this->evidenceFilesByQuestion($brandId, $assignmentId, 0);
        $row['evidence_count'] = $this->evidenceCountForAssignment($brandId, $assignmentId);
        $row['recommendations'] = $this->fetchRecommendationRecords($brandId, $assignmentId);
        $row['recommendation_summary'] = $this->summariseRecommendationRecords($row['recommendations']);
        $row['letter_count'] = $this->countFinalResultLetters($brandId ?? 0, (int) ($row['id'] ?? 0));
        $row['rating_scale'] = $this->effectiveRatingScaleForCycle(
            $brandId,
            (int) ($row['cycle_id'] ?? 0)
        );
        $scaleMax = (int) ($row['rating_scale']['max'] ?? 0);
        if (empty($row['rating_scale']['valid']) || $scaleMax <= 0) {
            $row['score_preview'] = array(
                'weighted_score' => null,
                'error' => (string) ($row['rating_scale']['error'] ?? 'Frozen rating scale is missing.'),
            );
            $adjustments = $this->fetchCalibrationAdjustmentRows($brandId, (int) ($row['id'] ?? 0));
            $row['adjustment_history'] = $adjustments;
            $row['active_adjustment'] = $this->activeCalibrationAdjustmentFromRows($adjustments);
            $row['max_adjustment_pct'] = $this->maxCalibrationAdjustmentPoints($brandId);
            return $row;
        }
        $hrRating = isset($row['hr_final_rating']) && $row['hr_final_rating'] !== null
            ? (float) $row['hr_final_rating']
            : (isset($row['manager_rating']) && $row['manager_rating'] !== null ? (float) $row['manager_rating'] : 0.0);
        $attendance = is_array($row['attendance_evidence'] ?? null) ? $row['attendance_evidence'] : array();
        $scoreBuild = $this->buildWeightedScoreBreakdown($this->getWorkflowSettings($brandId), array(
            'self_review' => isset($row['self_rating']) && $row['self_rating'] !== null ? $this->ratingToPercent((float) $row['self_rating'], $scaleMax) : 0.0,
            'manager_review' => isset($row['manager_rating']) && $row['manager_rating'] !== null ? $this->ratingToPercent((float) $row['manager_rating'], $scaleMax) : 0.0,
            'attendance' => !empty($attendance['has_data']) ? (float) ($attendance['attendance_evidence_score'] ?? 0) : null,
            'hr_calibration' => $this->ratingToPercent($hrRating, $scaleMax),
        ), !empty($attendance['has_data']));
        $row['score_preview'] = $scoreBuild;
        $adjustments = $this->fetchCalibrationAdjustmentRows($brandId, (int) ($row['id'] ?? 0));
        $row['adjustment_history'] = $adjustments;
        $row['active_adjustment'] = $this->activeCalibrationAdjustmentFromRows($adjustments);
        $row['max_adjustment_pct'] = $this->maxCalibrationAdjustmentPoints($brandId);
        return $row;
    }

    protected function formatCalibrationRow(array $row, $brandId = 0): array
    {
        $row['id'] = (int) ($row['id'] ?? 0);
        $row['assignment_id'] = (int) ($row['assignment_id'] ?? 0);
        $row['cycle_id'] = (int) ($row['cycle_id'] ?? 0);
        $row['employee_user_id'] = (int) ($row['employee_user_id'] ?? 0);
        $row['status'] = (string) ($row['status'] ?? 'pending');
        $row['status_label'] = $this->labelText($row['status']);
        $row['assignment_status_label'] = $this->labelText($row['assignment_status'] ?? '');
        foreach (array('review_period_start','review_period_end','calibration_due','result_publish_date','self_submitted_at','manager_submitted_at','calibrated_at','created_at','updated_at') as $f) {
            $v = (string) ($row[$f] ?? '');
            $row[$f . '_label'] = $v !== '' ? date(strpos($v, ':') !== false ? 'M d, Y h:i A' : 'M d, Y', strtotime($v)) : 'Not set';
        }
        $row['review_period_label'] = trim((string) ($row['review_period_start_label'] ?? '')) . ' – ' . trim((string) ($row['review_period_end_label'] ?? ''));
        $row['manager_rating'] = isset($row['manager_rating']) && $row['manager_rating'] !== null ? (float) $row['manager_rating'] : (isset($row['manager_overall_rating']) ? (float) $row['manager_overall_rating'] : null);
        $row['self_rating'] = isset($row['self_rating']) && $row['self_rating'] !== null ? (float) $row['self_rating'] : null;
        $row['hr_final_rating'] = isset($row['hr_final_rating']) && $row['hr_final_rating'] !== null ? (float) $row['hr_final_rating'] : null;
        $row['final_grade'] = (string) ($row['final_grade'] ?? '');
        $row['is_finalized'] = in_array($row['status'], array('finalized'), true) || in_array((string) ($row['assignment_status'] ?? ''), array('finalized','published'), true);
        $row['rating_gap'] = ($row['self_rating'] !== null && $row['manager_rating'] !== null) ? round(abs((float)$row['manager_rating'] - (float)$row['self_rating']), 2) : null;
        $row['evidence_count'] = $this->evidenceCountForAssignment($brandId ?? 0, (int) ($row['assignment_id'] ?? 0));
        $attendance = $this->attendanceEvidenceForAssignment($brandId ?? 0, (int) ($row['assignment_id'] ?? 0));
        $row['attendance_score'] = !empty($attendance['has_data']) ? (float) ($attendance['attendance_evidence_score'] ?? 0) : null;
        $row['risk_level'] = (string) ($attendance['risk_level'] ?? 'unknown');
        $row['recommendations'] = $this->fetchRecommendationRecords($brandId ?? 0, (int) ($row['assignment_id'] ?? 0));
        $row['recommendation_summary'] = $this->summariseRecommendationRecords($row['recommendations']);
        $assignmentId = (int) ($row['assignment_id'] ?? 0);
        $deptBlocked = false;
        $deptBlockReason = '';
        try {
            if ($assignmentId > 0 && !$row['is_finalized']) {
                $deptBlocked = $this->departmentApprovalBlocksCalibration($brandId ?? '', $assignmentId);
                if ($deptBlocked) {
                    if (!$this->hasTable($this->tables['approval_steps'])) {
                        $deptBlockReason = 'Approval workflow table is missing. Import database/hrms_appraisal_enterprise_workflow_schema.sql before HR calibration.';
                    } else {
                        $deptBlockReason = 'Department / Functional Head approval is pending. Complete Approval Desk before calibration.';
                    }
                }
            }
        } catch (\Throwable $e) {
            $deptBlocked = true;
            $deptBlockReason = $e->getMessage();
        }
        $row['department_approval_blocked'] = $deptBlocked;
        $row['department_approval_block_reason'] = $deptBlockReason;
        $row['can_calibrate'] = !$deptBlocked && !$row['is_finalized'];
        return $row;
    }

    protected function calibrationSummary(array $rows): array
    {
        $summary = $this->emptyCalibrationSummary();
        $summary['total_calibrations'] = count($rows);
        $ratingTotal = 0.0; $ratingCount = 0;
        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? 'pending');
            if ($status === 'pending') { $summary['pending_calibration']++; }
            if ($status === 'calibrated') { $summary['calibrated_drafts']++; }
            if ($status === 'finalized') { $summary['finalized_results']++; }
            if (($row['rating_gap'] ?? null) !== null && (float) $row['rating_gap'] >= 2) { $summary['rating_gaps']++; }
            if (!empty($row['evidence_count'])) { $summary['evidence_files'] += (int) $row['evidence_count']; }
            if (!empty($row['hr_final_rating'])) { $ratingTotal += (float) $row['hr_final_rating']; $ratingCount++; }
        }
        $summary['average_hr_rating'] = $ratingCount > 0 ? round($ratingTotal / $ratingCount, 2) : 0;
        return $summary;
    }

    protected function emptyCalibrationSummary(): array
    {
        return array('total_calibrations' => 0, 'pending_calibration' => 0, 'calibrated_drafts' => 0, 'finalized_results' => 0, 'rating_gaps' => 0, 'average_hr_rating' => 0, 'evidence_files' => 0);
    }

    protected function calibrationSchemaStatus(): array
    {
        $missing = array();
        foreach (array('assignments','cycles','calibrations','reviews','review_answers','users','final_results') as $key) {
            if (!$this->hasTable($this->tables[$key])) { $missing[] = $this->tables[$key]; }
        }
        return array('schema_ready' => empty($missing), 'missing_tables' => $missing);
    }

/**
 * Read the immutable calibration score-adjustment history for one calibration.
 */
public function getCalibrationAdjustmentHistory($brandId, int $viewerUserId, array $filters = array(), array $viewerContext = array()): array
{
    $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
    $calibrationId = (int) ($filters['calibration_id'] ?? ($filters['id'] ?? 0));
    if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $calibrationId <= 0) {
        throw new \RuntimeException('Select a calibration record first.');
    }
    if (!$this->canManageCalibrationFromContext($viewerContext)) {
        throw new \RuntimeException('You do not have permission to view calibration adjustment history.');
    }
    if (!$this->hasTable($this->tables['calibration_adjustments'])) {
        return array(
            'enabled' => false,
            'rows' => array(),
            'active_adjustment' => null,
            'max_adjustment_pct' => $this->maxCalibrationAdjustmentPoints($brandId),
            'message' => 'Calibration adjustment history is not available because the adjustment table is missing.',
        );
    }
    $detail = $this->getCalibrationDetail($brandId, $calibrationId);
    if (empty($detail)) {
        throw new \RuntimeException('Calibration record was not found.');
    }
    $rows = $this->fetchCalibrationAdjustmentRows($brandId, $calibrationId);
    return array(
        'enabled' => true,
        'calibration_id' => $calibrationId,
        'rows' => $rows,
        'active_adjustment' => $this->activeCalibrationAdjustmentFromRows($rows),
        'max_adjustment_pct' => $this->maxCalibrationAdjustmentPoints($brandId),
    );
}

protected function fetchCalibrationAdjustmentRows($brandId, int $calibrationId): array
{
    if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $calibrationId <= 0 || !$this->hasTable($this->tables['calibration_adjustments'])) {
        return array();
    }
    $table = $this->tables['calibration_adjustments'];
    $users = $this->tables['users'];
    $rows = $this->fetchAll(
        "SELECT a.*, COALESCE(NULLIF(u.display_name,''), CONCAT_WS(' ',u.first_name,u.last_name), CONCAT('User #',a.proposed_by_user_id)) AS proposed_by_name\n"
        . "FROM {$table} a\n"
        . "LEFT JOIN {$users} u ON u.id = a.proposed_by_user_id AND u.brand_id = a.brand_id\n"
        . "WHERE a.brand_id = ? AND a.calibration_id = ?\n"
        . "ORDER BY a.id DESC",
        array($brandId, $calibrationId)
    );
    foreach ($rows as $i => $row) {
        $rows[$i] = $this->formatCalibrationAdjustmentRow($row);
    }
    return $rows;
}

protected function formatCalibrationAdjustmentRow(array $row): array
{
    foreach (array('id','cycle_id','assignment_id','calibration_id','proposed_by_user_id','applied_by_user_id','superseded_by_adjustment_id') as $key) {
        $row[$key] = !empty($row[$key]) ? (int) $row[$key] : 0;
    }
    $row['brand_id'] = \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? '');
    foreach (array('weighted_score','proposed_score','difference_pct') as $key) {
        $row[$key] = isset($row[$key]) && $row[$key] !== null ? round((float) $row[$key], 2) : null;
    }
    $row['previous_score'] = $row['weighted_score'];
    $row['difference'] = $row['difference_pct'];
    $row['reason'] = (string) ($row['reason'] ?? '');
    $row['status'] = (string) ($row['status'] ?? 'proposed');
    $row['status_label'] = $this->labelText($row['status']);
    $row['proposed_by_name'] = trim((string) ($row['proposed_by_name'] ?? '')) ?: 'HR';
    foreach (array('proposed_at','applied_at','created_at','updated_at') as $field) {
        $value = trim((string) ($row[$field] ?? ''));
        $row[$field . '_label'] = $value !== '' && strtotime($value) !== false ? date('M d, Y h:i A', strtotime($value)) : 'Not set';
    }
    return $row;
}

protected function activeCalibrationAdjustment($brandId, int $calibrationId): ?array
{
    return $this->activeCalibrationAdjustmentFromRows($this->fetchCalibrationAdjustmentRows($brandId, $calibrationId));
}

protected function activeCalibrationAdjustmentFromRows(array $rows): ?array
{
    foreach ($rows as $row) {
        if (strtolower((string) ($row['status'] ?? '')) === 'proposed') {
            return $row;
        }
    }
    return null;
}

protected function maxCalibrationAdjustmentPoints($brandId): float
{
    $settings = $this->getWorkflowSettings($brandId);
    $rules = is_array($settings['visibility_rules']['final_score_rules'] ?? null)
        ? $settings['visibility_rules']['final_score_rules']
        : array();
    return round($this->decimalBetween($rules['max_hr_adjustment_pct'] ?? 15, 0, 100), 2);
}
}
