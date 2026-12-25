<?php

namespace App\Models\HRMS\Appraisals;


/**
 * Employee self-review domain model.
 *
 * Phase 3A physically owns employee self-review page/detail assembly and
 * self-review-specific form/read helpers. It temporarily extends the legacy
 * appraisal model only for shared protected query, attendance, evidence,
 * scoring, and audit primitives that are still used by Team/Finalize domains.
 *
 * PHP 7.4 compatible.
 */
class AppraisalReviewModel extends AppraisalBaseModel
{
    public function getSelfReviewPageData($brandId, int $viewerUserId, array $filters = [], array $viewerContext = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        $schema = $this->selfReviewSchemaStatus();
        $filters = array('assignment_id' => (int) ($filters['assignment_id'] ?? 0));

        if (!$schema['schema_ready']) {
            return array(
                'schema_ready' => false,
                'missing_tables' => $schema['missing_tables'],
                'summary' => $this->emptySelfReviewSummary(),
                'assignments' => array(),
                'selected_assignment' => null,
                'current_user_id' => $viewerUserId,
                'can_edit' => false,
            );
        }

        if ($viewerUserId <= 0) {
            return array(
                'schema_ready' => true,
                'missing_tables' => array(),
                'summary' => $this->emptySelfReviewSummary(),
                'assignments' => array(),
                'selected_assignment' => null,
                'current_user_id' => 0,
                'can_edit' => false,
            );
        }

        $assignments = $this->fetchSelfReviewAssignments($brandId, $viewerUserId);
        $selectedId = (int) ($filters['assignment_id'] ?? 0);
        if ($selectedId <= 0) {
            foreach ($assignments as $assignment) {
                if (!empty($assignment['can_edit'])) {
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
            'summary' => $this->selfReviewSummary($assignments),
            'assignments' => $assignments,
            'selected_assignment' => $selectedId > 0 ? $this->getSelfReviewDetail($brandId, $viewerUserId, $selectedId) : null,
            'current_user_id' => $viewerUserId,
            'can_edit' => $selectedId > 0 ? $this->selfReviewCanEdit($this->assignmentStatusForId($brandId, $viewerUserId, $selectedId)) : false,
        );
    }


    public function getSelfReviewDetail($brandId, int $viewerUserId, int $assignmentId): ?array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        $assignmentId = (int) $assignmentId;
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $viewerUserId <= 0 || $assignmentId <= 0 || !$this->selfReviewSchemaStatus()['schema_ready']) {
            return null;
        }

        $assignments = $this->tables['assignments'];
        $cycles = $this->tables['cycles'];
        $templates = $this->tables['templates'];
        $users = $this->tables['users'];
        $departments = $this->tables['departments'];
        $designations = $this->tables['designations'];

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
             WHERE a.brand_id = ? AND a.id = ? AND a.employee_user_id = ?
             LIMIT 1",
            array($brandId, $assignmentId, $viewerUserId)
        );

        if (empty($row)) {
            return null;
        }

        $detail = $this->formatSelfAssignmentRow($row);
        $review = $this->getSelfReviewRow($brandId, $assignmentId);
        $answers = !empty($review['id']) ? $this->selfReviewAnswersByQuestion($brandId, (int) $review['id']) : array();
        $sections = $this->templateQuestionsForSelfReview($brandId, (int) ($detail['template_id'] ?? 0), $answers);
        $sections = $this->attachEvidenceFilesToSections($brandId, $assignmentId, (int) ($review['id'] ?? 0), $sections);

        $detail['review'] = $review ?: array('id' => 0, 'status' => 'not_started', 'overall_rating' => null, 'comments' => '', 'strengths' => '', 'improvement_areas' => '');
        $detail['sections'] = $sections;
        $detail['question_count'] = $this->countSelfQuestions($sections);
        $detail['answered_count'] = $this->countAnsweredQuestions($sections);
        $detail['evidence_count'] = $this->countEvidenceFilesInSections($sections);
        $detail['can_edit'] = $this->selfReviewCanEdit((string) ($detail['status'] ?? ''));
        $detail['can_submit'] = $detail['can_edit'] && $detail['question_count'] > 0;
        $detail['progress_pct'] = $detail['question_count'] > 0 ? round(($detail['answered_count'] / $detail['question_count']) * 100, 1) : 0;
        $detail['attendance_evidence'] = $this->attendanceEvidenceForAssignment($brandId, $assignmentId);
        $detail['rating_scale'] = $this->effectiveRatingScaleForCycle(
            $brandId,
            (int) ($detail['cycle_id'] ?? 0),
            (string) ($detail['rating_scale_json'] ?? '')
        );
        $sentBackReview = $this->getManagerReviewRow($brandId, $assignmentId);
        $sentBackReco = $this->decodeJsonArray($sentBackReview['recommendation_json'] ?? null);
        $detail['sent_back_reason'] = '';
        if (!empty($sentBackReco['sent_back_reason'])) {
            $detail['sent_back_reason'] = (string) $sentBackReco['sent_back_reason'];
        } elseif ((string) ($sentBackReview['status'] ?? '') === 'sent_back') {
            $detail['sent_back_reason'] = (string) ($sentBackReview['comments'] ?? '');
        }

        return $detail;
    }



    private function templateQuestionsForSelfReview($brandId, int $templateId, array $answers): array
    {
        if ($templateId <= 0) {
            return array();
        }
        $templateQuestions = $this->tables['template_questions'];
        $questions = $this->tables['questions'];
        $rows = $this->fetchAll(
            "SELECT tq.id AS template_question_id, tq.section_name, tq.audience, tq.is_required, tq.weight_pct, tq.sort_order,
                    q.id AS question_id, q.question_key, q.question_text, q.question_type, q.options_json, q.status AS question_status
             FROM {$templateQuestions} tq
             INNER JOIN {$questions} q ON q.id = tq.question_id AND q.brand_id = tq.brand_id
             WHERE tq.brand_id = ? AND tq.template_id = ? AND tq.audience IN ('employee','all') AND q.status = 'active'
             ORDER BY tq.sort_order ASC, tq.id ASC",
            array($brandId, $templateId)
        );
        $sections = array();
        foreach ($rows as $row) {
            $section = trim((string) ($row['section_name'] ?? 'General'));
            if ($section === '') { $section = 'General'; }
            if (!isset($sections[$section])) {
                $sections[$section] = array('section_name' => $section, 'question_count' => 0, 'total_weight' => 0.0, 'questions' => array());
            }
            $questionId = (int) ($row['question_id'] ?? 0);
            $answer = isset($answers[$questionId]) ? $answers[$questionId] : array();
            $formatted = $this->formatSelfReviewQuestion($row, $answer);
            $sections[$section]['questions'][] = $formatted;
            $sections[$section]['question_count']++;
            $sections[$section]['total_weight'] = round($sections[$section]['total_weight'] + (float) ($formatted['weight_pct'] ?? 0), 2);
        }
        return array_values($sections);
    }


    protected function selfReviewQuestionIds($brandId, int $templateId): array
    {
        if ($templateId <= 0) { return array(); }
        $rows = $this->fetchAll("SELECT q.id FROM {$this->tables['template_questions']} tq INNER JOIN {$this->tables['questions']} q ON q.id = tq.question_id AND q.brand_id = tq.brand_id WHERE tq.brand_id = ? AND tq.template_id = ? AND tq.audience IN ('employee','all') AND q.status = 'active'", array($brandId, $templateId));
        $out = array();
        foreach ($rows as $row) { $out[(int) $row['id']] = true; }
        return $out;
    }


    private function selfReviewSummary(array $assignments): array
    {
        $summary = $this->emptySelfReviewSummary();
        $summary['total_assignments'] = count($assignments);
        foreach ($assignments as $assignment) {
            $status = (string) ($assignment['status'] ?? '');
            if (!empty($assignment['can_edit'])) { $summary['pending_reviews']++; }
            if ($status === 'self_draft') { $summary['draft_reviews']++; }
            if (in_array($status, array('self_submitted','manager_draft','manager_submitted','hr_calibration','finalized','published'), true)) { $summary['submitted_reviews']++; }
            if (!empty($assignment['is_overdue'])) { $summary['overdue_reviews']++; }
        }
        return $summary;
    }


    private function emptySelfReviewSummary(): array
    {
        return array('total_assignments' => 0, 'pending_reviews' => 0, 'draft_reviews' => 0, 'submitted_reviews' => 0, 'overdue_reviews' => 0);
    }


    protected function selfReviewCanEdit(string $assignmentStatus): bool
    {
        return in_array($assignmentStatus, array('not_started','self_draft','sent_back_to_employee'), true);
    }


    private function assignmentStatusForId($brandId, int $viewerUserId, int $assignmentId): string
    {
        $row = $this->fetchOne("SELECT status FROM {$this->tables['assignments']} WHERE brand_id = ? AND employee_user_id = ? AND id = ? LIMIT 1", array($brandId, $viewerUserId, $assignmentId));
        return (string) ($row['status'] ?? '');
    }


    protected function selfReviewSchemaStatus(): array
    {
        $missing = array();
        foreach (array('assignments','cycles','templates','template_questions','questions','reviews','review_answers','users') as $key) {
            if (!$this->hasTable($this->tables[$key])) { $missing[] = $this->tables[$key]; }
        }
        return array('schema_ready' => empty($missing), 'missing_tables' => $missing);
    }


    private function countEvidenceFilesInSections(array $sections): int
    {
        $count = 0;
        foreach ($sections as $section) {
            foreach (($section['questions'] ?? array()) as $question) {
                $files = $question['evidence_files'] ?? array();
                if (is_array($files)) {
                    $count += count($files);
                }
            }
        }
        return $count;
    }


/** Read-only Dashboard bridge; avoids loading selected review detail. */
public function getSelfReviewAssignmentsForDashboard($brandId, int $viewerUserId): array
{
    return $this->fetchSelfReviewAssignments($brandId, $viewerUserId);
}
}
