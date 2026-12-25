<?php

namespace App\Models\HRMS\Appraisals;


/**
 * Manager/team appraisal review read model.
 *
 * Owns manager queue/detail assembly, reviewer scoping, comparison sections,
 * readiness/lock state, and manager-review form metadata. Shared review answer,
 * attendance, evidence, scoring and audit primitives remain transitional protected
 * infrastructure in AppraisalBaseModel after the final domain split.
 *
 * PHP 7.4 compatible.
 */
class AppraisalManagerReviewModel extends AppraisalBaseModel
{
    public function getTeamReviewPageData($brandId, int $viewerUserId, array $filters = [], array $viewerContext = []): array
        {
            $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
            $viewerUserId = (int) $viewerUserId;
            $schema = $this->teamReviewSchemaStatus();
            $filters = array(
                'assignment_id' => (int) ($filters['assignment_id'] ?? 0),
                'q' => $this->cleanString($filters['q'] ?? '', 120),
                'status' => $this->cleanString($filters['status'] ?? 'all', 40),
                'cycle_id' => (int) ($filters['cycle_id'] ?? 0),
            );
    
            if (!$schema['schema_ready']) {
                return array(
                    'schema_ready' => false,
                    'missing_tables' => $schema['missing_tables'],
                    'summary' => $this->emptyTeamReviewSummary(),
                    'assignments' => array(),
                    'selected_assignment' => null,
                    'can_manage_all' => false,
                    'current_user_id' => $viewerUserId,
                );
            }
    
            if ($viewerUserId <= 0) {
                return array(
                    'schema_ready' => true,
                    'missing_tables' => array(),
                    'summary' => $this->emptyTeamReviewSummary(),
                    'assignments' => array(),
                    'selected_assignment' => null,
                    'can_manage_all' => false,
                    'current_user_id' => 0,
                );
            }
    
            $canManageAll = $this->canManageTeamReviewsFromContext($viewerContext);
            $assignments = $this->fetchTeamReviewAssignments($brandId, $viewerUserId, $filters, $canManageAll);
            $selectedId = (int) ($filters['assignment_id'] ?? 0);
            if ($selectedId <= 0) {
                foreach ($assignments as $assignment) {
                    if (!empty($assignment['can_review'])) {
                        $selectedId = (int) $assignment['id'];
                        break;
                    }
                }
            }
            if ($selectedId <= 0 && !empty($assignments[0]['id'])) {
                $selectedId = (int) $assignments[0]['id'];
            }
    
            return array(
                'schema_ready' => true,
                'missing_tables' => array(),
                'summary' => $this->teamReviewSummary($assignments),
                'assignments' => $assignments,
                'selected_assignment' => $selectedId > 0 ? $this->getTeamReviewDetail($brandId, $viewerUserId, $selectedId, $viewerContext) : null,
                'can_manage_all' => $canManageAll,
                'current_user_id' => $viewerUserId,
            );
        }

    public function getTeamReviewDetail($brandId, int $viewerUserId, int $assignmentId, array $viewerContext = []): ?array
        {
            $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
            $viewerUserId = (int) $viewerUserId;
            $assignmentId = (int) $assignmentId;
            if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $viewerUserId <= 0 || $assignmentId <= 0 || !$this->teamReviewSchemaStatus()['schema_ready']) {
                return null;
            }
    
            $assignments = $this->tables['assignments'];
            $cycles = $this->tables['cycles'];
            $templates = $this->tables['templates'];
            $users = $this->tables['users'];
            $departments = $this->tables['departments'];
            $designations = $this->tables['designations'];
            $canManageAll = $this->canManageTeamReviewsFromContext($viewerContext);
            $where = 'a.brand_id = ? AND a.id = ?';
            $params = array($brandId, $assignmentId);
            if (!$canManageAll) {
                $where .= ' AND a.reviewer_user_id = ?';
                $params[] = $viewerUserId;
            }
    
            $row = $this->fetchOne(
                "SELECT a.*, c.cycle_code, c.cycle_name, c.cycle_type, c.review_period_start, c.review_period_end,
                        c.self_review_start, c.self_review_due, c.manager_review_start, c.manager_review_due,
                        c.status AS cycle_status, c.template_id,
                        t.template_code, t.template_name, t.description AS template_description, t.rating_scale_json,
                        u.display_name AS employee_name, u.employee_code, u.work_email,
                        r.display_name AS reviewer_name,
                        COALESCE(d.department_name, 'No Department') AS department_name,
                        COALESCE(des.designation_name, 'Employee') AS designation_name
                 FROM {$assignments} a
                 INNER JOIN {$cycles} c ON c.id = a.cycle_id AND c.brand_id = a.brand_id
                 LEFT JOIN {$templates} t ON t.id = c.template_id AND t.brand_id = c.brand_id
                 LEFT JOIN {$users} u ON u.id = a.employee_user_id AND u.brand_id = a.brand_id
                 LEFT JOIN {$users} r ON r.id = a.reviewer_user_id AND r.brand_id = a.brand_id
                 LEFT JOIN {$departments} d ON d.id = a.department_id AND d.brand_id = a.brand_id
                 LEFT JOIN {$designations} des ON des.id = a.designation_id AND des.brand_id = a.brand_id
                 WHERE {$where}
                 LIMIT 1",
                $params
            );
            if (empty($row)) {
                return null;
            }
    
            $detail = $this->formatTeamAssignmentRow($row);
            $selfReview = $this->getSelfReviewRow($brandId, $assignmentId);
            $selfAnswers = !empty($selfReview['id']) ? $this->selfReviewAnswersByQuestion($brandId, (int) $selfReview['id']) : array();
            $managerReview = $this->getManagerReviewRow($brandId, $assignmentId);
            $managerAnswers = !empty($managerReview['id']) ? $this->selfReviewAnswersByQuestion($brandId, (int) $managerReview['id']) : array();
    
            $detail['self_review'] = $selfReview ?: array('id' => 0, 'status' => 'not_started', 'overall_rating' => null, 'comments' => '', 'strengths' => '', 'improvement_areas' => '');
            $detail['manager_review'] = $managerReview ?: array('id' => 0, 'status' => 'not_started', 'overall_rating' => null, 'overall_score' => null, 'comments' => '', 'strengths' => '', 'improvement_areas' => '', 'recommendation_json' => array());
            if (!is_array($detail['manager_review']['recommendation_json'] ?? null)) {
                $detail['manager_review']['recommendation_json'] = $this->decodeJsonArray($detail['manager_review']['recommendation_json'] ?? null);
            }
            $detail['rating_scale'] = $this->effectiveRatingScaleForCycle(
                $brandId,
                (int) ($detail['cycle_id'] ?? 0),
                (string) ($detail['rating_scale_json'] ?? '')
            );
            $detail['manager_overall_rating_required'] = true;
            $detail['lock_reason'] = $this->teamReviewLockReason($detail);
            $detail['self_sections'] = $this->templateQuestionsForReviewAudience($brandId, (int) ($detail['template_id'] ?? 0), array('employee','all'), $selfAnswers);
            $detail['self_sections'] = $this->attachEvidenceFilesToSections($brandId, $assignmentId, (int) ($selfReview['id'] ?? 0), $detail['self_sections']);
            $detail['manager_sections'] = $this->templateQuestionsForReviewAudience($brandId, (int) ($detail['template_id'] ?? 0), array('manager','all'), $managerAnswers);
            $detail['manager_question_count'] = $this->countSelfQuestions($detail['manager_sections']);
            $detail['manager_answered_count'] = $this->countAnsweredQuestions($detail['manager_sections']);
            $detail['self_answered_count'] = $this->countAnsweredQuestions($detail['self_sections']);
            $detail['self_question_count'] = $this->countSelfQuestions($detail['self_sections']);
            $detail['can_review'] = $this->teamReviewCanEdit((string) ($detail['status'] ?? ''));
            $detail['can_submit_to_hr'] = $detail['can_review'];
            $detail['progress_pct'] = $detail['manager_question_count'] > 0 ? round(($detail['manager_answered_count'] / $detail['manager_question_count']) * 100, 1) : 0;
            $detail['attendance_evidence'] = $this->attendanceEvidenceForAssignment($brandId, $assignmentId);
    
            return $detail;
        }

    /**
     * Resolve manager-review rating bounds from the assignment detail.
     * Uses the cycle frozen scale (fail-closed). Does not silently coerce to 5.
     */
    protected function teamRatingScaleFromDetail(array $detail): array
    {
        $scale = is_array($detail['rating_scale'] ?? null) ? $detail['rating_scale'] : array();
        if (empty($scale) || empty($scale['max'])) {
            $decoded = $this->decodeJsonArray($detail['rating_scale_json'] ?? null);
            if (!empty($decoded)) {
                $scale = $decoded;
            }
        }
        $this->assertValidRatingScale($scale, 'manager review rating input');
        return $scale;
    }

    /**
     * Transitional dashboard read bridge.
     *
     * Appraisal Dashboard still composes the manager queue while its own domain
     * has not yet been extracted. Keep the actual query owned by this model.
     */
    public function getTeamReviewAssignmentsForDashboard($brandId, int $viewerUserId, array $filters = array(), bool $canManageAll = false): array
    {
        return $this->fetchTeamReviewAssignments($brandId, $viewerUserId, $filters, $canManageAll);
    }

    private function fetchTeamReviewAssignments($brandId, int $viewerUserId, array $filters, bool $canManageAll): array
        {
            $assignments = $this->tables['assignments'];
            $cycles = $this->tables['cycles'];
            $templates = $this->tables['templates'];
            $users = $this->tables['users'];
            $departments = $this->tables['departments'];
            $designations = $this->tables['designations'];
            $reviews = $this->tables['reviews'];
            $where = array("a.brand_id = ?", "a.status NOT IN ('cancelled','archived')", "c.status NOT IN ('cancelled','archived')");
            $params = array(\App\Services\HRMS\FactorOrganizationKey::id($brandId));
            if (!$canManageAll) {
                $where[] = 'a.reviewer_user_id = ?';
                $params[] = (int) $viewerUserId;
            }
            if (!empty($filters['cycle_id'])) {
                $where[] = 'a.cycle_id = ?';
                $params[] = (int) $filters['cycle_id'];
            }
            $status = strtolower(trim((string) ($filters['status'] ?? 'all')));
            if ($status !== 'all' && $status !== '') {
                if ($status === 'ready') {
                    $where[] = "a.status IN ('self_submitted','manager_draft')";
                } elseif ($status === 'waiting_self') {
                    $where[] = "a.status IN ('not_started','self_draft','sent_back_to_employee')";
                } else {
                    $where[] = 'a.status = ?';
                    $params[] = $status;
                }
            }
            $q = trim((string) ($filters['q'] ?? ''));
            if ($q !== '') {
                $like = '%' . $q . '%';
                $where[] = '(u.display_name LIKE ? OR u.employee_code LIKE ? OR c.cycle_name LIKE ? OR c.cycle_code LIKE ? OR d.department_name LIKE ? OR des.designation_name LIKE ?)';
                array_push($params, $like, $like, $like, $like, $like, $like);
            }
    
            $rows = $this->fetchAll(
                "SELECT a.*, c.cycle_code, c.cycle_name, c.cycle_type, c.review_period_start, c.review_period_end,
                        c.manager_review_start, c.manager_review_due, c.self_review_due, c.status AS cycle_status, c.template_id,
                        t.template_code, t.template_name,
                        u.display_name AS employee_name, u.employee_code, u.work_email,
                        r.display_name AS reviewer_name,
                        COALESCE(d.department_name, 'No Department') AS department_name,
                        COALESCE(des.designation_name, 'Employee') AS designation_name,
                        sr.status AS self_review_status, sr.overall_rating AS self_overall_rating, sr.submitted_at AS self_review_submitted_at,
                        mr.status AS manager_review_status, mr.overall_rating AS manager_overall_rating, mr.submitted_at AS manager_review_submitted_at
                 FROM {$assignments} a
                 INNER JOIN {$cycles} c ON c.id = a.cycle_id AND c.brand_id = a.brand_id
                 LEFT JOIN {$templates} t ON t.id = c.template_id AND t.brand_id = c.brand_id
                 LEFT JOIN {$users} u ON u.id = a.employee_user_id AND u.brand_id = a.brand_id
                 LEFT JOIN {$users} r ON r.id = a.reviewer_user_id AND r.brand_id = a.brand_id
                 LEFT JOIN {$departments} d ON d.id = a.department_id AND d.brand_id = a.brand_id
                 LEFT JOIN {$designations} des ON des.id = a.designation_id AND des.brand_id = a.brand_id
                 LEFT JOIN {$reviews} sr ON sr.assignment_id = a.id AND sr.brand_id = a.brand_id AND sr.review_type = 'self' AND COALESCE(sr.status,'') <> 'superseded'
                 LEFT JOIN {$reviews} mr ON mr.assignment_id = a.id AND mr.brand_id = a.brand_id AND mr.review_type = 'manager' AND COALESCE(mr.status,'') <> 'superseded'
                 WHERE " . implode(' AND ', $where) . "
                 ORDER BY FIELD(a.status, 'self_submitted','manager_draft','sent_back_to_employee','not_started','self_draft','manager_submitted','hr_calibration','finalized','published'), c.manager_review_due ASC, u.display_name ASC, a.id DESC",
                $params
            );
            $out = array();
            foreach ($rows as $row) {
                $out[] = $this->formatTeamAssignmentRow($row);
            }
            return $out;
        }

    private function formatTeamAssignmentRow(array $row): array
        {
            $row['id'] = (int) ($row['id'] ?? 0);
            $row['cycle_id'] = (int) ($row['cycle_id'] ?? 0);
            $row['template_id'] = (int) ($row['template_id'] ?? 0);
            $row['employee_user_id'] = (int) ($row['employee_user_id'] ?? 0);
            $row['employee_external_user_id'] = !empty($row['employee_external_user_id']) ? (int) $row['employee_external_user_id'] : 0;
            $row['employee_factor_user_id'] = !empty($row['employee_factor_user_id']) ? (int) $row['employee_factor_user_id'] : 0;
            $row['reviewer_user_id'] = (int) ($row['reviewer_user_id'] ?? 0);
            $row['status'] = (string) ($row['status'] ?? 'not_started');
            $row['status_label'] = $this->labelText($row['status']);
            $row['cycle_type_label'] = $this->labelText($row['cycle_type'] ?? 'yearly');
            $row['can_review'] = $this->teamReviewCanEdit($row['status']);
            foreach (array('review_period_start','review_period_end','self_review_due','manager_review_start','manager_review_due','self_submitted_at','manager_submitted_at','self_review_submitted_at','manager_review_submitted_at','published_at','created_at','updated_at') as $field) {
                $value = (string) ($row[$field] ?? '');
                $row[$field . '_label'] = $value !== '' ? date(strpos($value, ':') !== false ? 'M d, Y h:i A' : 'M d, Y', strtotime($value)) : 'Not set';
            }
            $row['is_overdue'] = !empty($row['manager_review_due']) && $this->teamReviewCanEdit($row['status']) && strtotime((string) $row['manager_review_due']) < strtotime(date('Y-m-d'));
            return $row;
        }

    private function templateQuestionsForReviewAudience($brandId, int $templateId, array $audiences, array $answers): array
        {
            if ($templateId <= 0) { return array(); }
            $cleanAudiences = array();
            foreach ($audiences as $audience) {
                $audience = trim((string) $audience);
                if ($audience !== '') { $cleanAudiences[$audience] = true; }
            }
            if (empty($cleanAudiences)) { return array(); }
            $placeholders = implode(',', array_fill(0, count($cleanAudiences), '?'));
            $params = array_merge(array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $templateId), array_keys($cleanAudiences));
            $rows = $this->fetchAll(
                "SELECT tq.id AS template_question_id, tq.section_name, tq.audience, tq.is_required, tq.weight_pct, tq.sort_order,
                        q.id AS question_id, q.question_key, q.question_text, q.question_type, q.options_json, q.status AS question_status
                 FROM {$this->tables['template_questions']} tq
                 INNER JOIN {$this->tables['questions']} q ON q.id = tq.question_id AND q.brand_id = tq.brand_id
                 WHERE tq.brand_id = ? AND tq.template_id = ? AND tq.audience IN ({$placeholders}) AND q.status = 'active'
                 ORDER BY tq.sort_order ASC, tq.id ASC",
                $params
            );
            $sections = array();
            // $rows is already ORDER BY tq.sort_order ASC, tq.id ASC, so the first time we see a
            // section name its position in that sequence IS the template's intended section order.
            // Previously this was never captured, so the frontend merge (self vs manager) had no
            // section_order to key off and silently fell back to alphabetical-by-name ordering,
            // which does not match the template order HR configured.
            $nextOrder = 0;
            foreach ($rows as $row) {
                $section = trim((string) ($row['section_name'] ?? 'General'));
                if ($section === '') { $section = 'General'; }
                if (!isset($sections[$section])) {
                    $sections[$section] = array(
                        'section_id' => null,
                        // Stable, deterministic key both self_sections and manager_sections agree
                        // on for the same template, independent of any future section_id column.
                        'section_key' => 'name:' . mb_strtolower($section),
                        'section_name' => $section,
                        'section_order' => $nextOrder,
                        'question_count' => 0,
                        'total_weight' => 0.0,
                        'questions' => array(),
                    );
                    $nextOrder++;
                }
                $qid = (int) ($row['question_id'] ?? 0);
                $answer = isset($answers[$qid]) ? $answers[$qid] : array();
                $formatted = $this->formatSelfReviewQuestion($row, $answer);
                $formatted['sort_order'] = isset($row['sort_order']) ? (int) $row['sort_order'] : 999;
                $sections[$section]['questions'][] = $formatted;
                $sections[$section]['question_count']++;
                $sections[$section]['total_weight'] = round($sections[$section]['total_weight'] + (float) ($formatted['weight_pct'] ?? 0), 2);
            }
            return array_values($sections);
        }

    protected function reviewQuestionIdsForAudience($brandId, int $templateId, array $audiences): array
        {
            if ($templateId <= 0) { return array(); }
            $clean = array();
            foreach ($audiences as $audience) { $audience = trim((string) $audience); if ($audience !== '') { $clean[$audience] = true; } }
            if (empty($clean)) { return array(); }
            $placeholders = implode(',', array_fill(0, count($clean), '?'));
            $params = array_merge(array(\App\Services\HRMS\FactorOrganizationKey::id($brandId), (int) $templateId), array_keys($clean));
            $rows = $this->fetchAll("SELECT q.id FROM {$this->tables['template_questions']} tq INNER JOIN {$this->tables['questions']} q ON q.id = tq.question_id AND q.brand_id = tq.brand_id WHERE tq.brand_id = ? AND tq.template_id = ? AND tq.audience IN ({$placeholders}) AND q.status = 'active'", $params);
            $out = array();
            foreach ($rows as $row) { $out[(int) $row['id']] = true; }
            return $out;
        }

    private function teamReviewSummary(array $assignments): array
        {
            $summary = $this->emptyTeamReviewSummary();
            $summary['total_reviews'] = count($assignments);
            foreach ($assignments as $assignment) {
                $status = (string) ($assignment['status'] ?? '');
                if (in_array($status, array('not_started','self_draft','sent_back_to_employee'), true)) { $summary['waiting_self_review']++; }
                if (in_array($status, array('self_submitted','manager_draft'), true)) { $summary['ready_for_review']++; }
                if ($status === 'manager_draft') { $summary['draft_reviews']++; }
                if (in_array($status, array('manager_submitted','hr_calibration','finalized','published'), true)) { $summary['submitted_to_hr']++; }
                if (!empty($assignment['is_overdue'])) { $summary['overdue_reviews']++; }
            }
            return $summary;
        }

    private function emptyTeamReviewSummary(): array
        {
            return array('total_reviews' => 0, 'waiting_self_review' => 0, 'ready_for_review' => 0, 'draft_reviews' => 0, 'submitted_to_hr' => 0, 'overdue_reviews' => 0);
        }

    protected function teamReviewCanEdit(string $assignmentStatus): bool
        {
            return in_array($assignmentStatus, array('self_submitted','manager_draft'), true);
        }


    private function teamReviewLockReason(array $detail): array
        {
            $status = (string) ($detail['status'] ?? 'not_started');
            if (in_array($status, array('not_started','self_draft'), true)) {
                return array(
                    'code' => 'waiting_self_review',
                    'title' => 'Waiting for Employee Self Review',
                    'message' => 'This employee has not submitted the self review yet. Manager review unlocks after employee submission.',
                );
            }
            if ($status === 'sent_back_to_employee') {
                return array(
                    'code' => 'sent_back_to_employee',
                    'title' => 'Sent Back to Employee',
                    'message' => 'This review is waiting for the employee to revise and resubmit the self review.',
                );
            }
            if (in_array($status, array('manager_submitted','hr_calibration','finalized','published'), true)) {
                return array(
                    'code' => 'submitted_or_locked',
                    'title' => 'Manager Review Locked',
                    'message' => 'This manager review has already moved to HR calibration or final results.',
                );
            }
            return array(
                'code' => 'editable',
                'title' => 'Ready for Manager Review',
                'message' => 'The employee self review is submitted and the manager review is open.',
            );
        }

    private function canManageTeamReviewsFromContext(array $context): bool
        {
            $permissions = is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
            $roleKeys = is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array();
            $roleKey = strtolower(trim((string) ($context['role_key'] ?? '')));
            if ($roleKey !== '') { $roleKeys[] = $roleKey; }
            foreach ($roleKeys as $key) {
                $key = strtolower(trim((string) $key));
                if (in_array($key, array('admin','brand_admin','owner','hr','hr_admin','human_resources'), true)) { return true; }
            }
            return in_array('*', $permissions, true)
                || in_array('appraisals.team_reviews.manage', $permissions, true)
                || in_array('appraisals.calibration.manage', $permissions, true)
                || in_array('appraisals.results.manage', $permissions, true);
        }

    protected function teamReviewSchemaStatus(): array
        {
            $missing = array();
            foreach (array('assignments','cycles','templates','template_questions','questions','reviews','review_answers','users') as $key) {
                if (!$this->hasTable($this->tables[$key])) { $missing[] = $this->tables[$key]; }
            }
            return array('schema_ready' => empty($missing), 'missing_tables' => $missing);
        }
    
    
    
        /**
         * HR Calibration page data.
         * HR/Admin can calibrate manager-submitted reviews before final results are published.
         */



/** Read-only Dashboard scope bridge. */
public function canManageTeamReviewsForDashboard(array $viewerContext): bool
{
    return $this->canManageTeamReviewsFromContext($viewerContext);
}
}
