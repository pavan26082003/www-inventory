<?php

namespace App\Models\HRMS\Appraisals;


/**
 * Final-result read model.
 * Owns scoped result queries/detail/export plus read-only letter/action/acknowledgement enrichment.
 * Administrative writes are delegated to dedicated services.
 * PHP 7.4 compatible.
 */
class AppraisalResultModel extends AppraisalBaseModel
{
public function getFinalResultsPageData($brandId, int $viewerUserId, array $filters = [], array $viewerContext = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        $schema = $this->finalResultsSchemaStatus();
        if (empty($schema['schema_ready'])) {
            return array(
                'schema_ready' => false,
                'missing_tables' => $schema['missing_tables'],
                'summary' => $this->emptyFinalResultsSummary(),
                'rows' => array(),
                'selected_result' => null,
                'can_publish' => false,
                'filters' => $filters,
                'scope' => 'none',
                'notifications' => $this->emptyAppraisalNotificationsData(),
            );
        }

        $canView = $this->canViewFinalResultsFromContext($viewerContext);
        if (!$canView && $viewerUserId <= 0) {
            return array(
                'schema_ready' => true,
                'missing_tables' => array(),
                'summary' => $this->emptyFinalResultsSummary(),
                'rows' => array(),
                'selected_result' => null,
                'can_publish' => false,
                'filters' => $filters,
                'scope' => 'none',
                'message' => 'No HRMS user context is available for final results.',
                'notifications' => $this->emptyAppraisalNotificationsData(),
            );
        }

        $rows = $this->fetchFinalResultRows($brandId, $viewerUserId, $filters, $viewerContext);
        $selectedId = (int) ($filters['result_id'] ?? 0);
        if ($selectedId <= 0 && !empty($rows[0]['id'])) {
            $selectedId = (int) $rows[0]['id'];
        }

        return array(
            'schema_ready' => true,
            'missing_tables' => array(),
            'summary' => $this->finalResultsSummary($rows),
            'rows' => $rows,
            'selected_result' => $selectedId > 0 ? $this->getFinalResultDetail($brandId, $viewerUserId, $selectedId, $viewerContext) : null,
            'can_publish' => $this->canPublishResultsFromContext($viewerContext),
            'can_view_all' => $this->canViewAllResultsFromContext($viewerContext),
            'can_view_team' => $this->canViewTeamResultsFromContext($viewerContext),
            'filters' => $filters,
            'scope' => $this->finalResultsScopeLabel($viewerContext),
            'notifications' => $this->getAppraisalNotificationsData($brandId, $viewerUserId, array('limit' => 8), $viewerContext),
        );
    }

public function buildFinalResultsExportCsv($brandId, int $viewerUserId, array $filters = [], array $viewerContext = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        $schema = $this->finalResultsSchemaStatus();
        if (empty($schema['schema_ready'])) {
            throw new \RuntimeException('Final result tables are not installed yet.');
        }
        if (!$this->canViewFinalResultsFromContext($viewerContext) && $viewerUserId <= 0) {
            throw new \RuntimeException('No HRMS user context is available for final results export.');
        }

        $filters['result_id'] = 0;
        $rows = $this->fetchFinalResultRows($brandId, $viewerUserId, $filters, $viewerContext);
        $headers = array(
            'Cycle', 'Review Period', 'Employee Code', 'Employee Name', 'Department', 'Designation', 'Reviewer',
            'Status', 'Final Grade', 'Final Rating', 'Final Score', 'Self Rating', 'Manager Rating',
            'Published At', 'Locked At', 'Acknowledged', 'Acknowledged At',
            'Recommendations', 'Action Requests', 'Manager Comments', 'HR Comments'
        );
        $lines = array($this->csvLine($headers));
        foreach ($rows as $row) {
            $ack = is_array($row['acknowledgement'] ?? null) ? $row['acknowledgement'] : array();
            $lines[] = $this->csvLine(array(
                (string) ($row['cycle_name'] ?? ''),
                (string) ($row['review_period_label'] ?? ''),
                (string) ($row['employee_code'] ?? ''),
                (string) ($row['employee_name'] ?? ''),
                (string) ($row['department_name'] ?? ''),
                (string) ($row['designation_name'] ?? ''),
                (string) ($row['reviewer_name'] ?? ''),
                (string) ($row['status_label'] ?? $row['status'] ?? ''),
                (string) ($row['final_grade'] ?? ''),
                isset($row['final_rating']) && $row['final_rating'] !== null ? (string) $row['final_rating'] : '',
                isset($row['final_score']) && $row['final_score'] !== null ? (string) $row['final_score'] : '',
                isset($row['self_rating']) && $row['self_rating'] !== null ? (string) $row['self_rating'] : '',
                isset($row['manager_rating']) && $row['manager_rating'] !== null ? (string) $row['manager_rating'] : '',
                (string) ($row['published_at_label'] ?? ''),
                (string) ($row['locked_at_label'] ?? ''),
                !empty($row['acknowledged']) ? 'Yes' : 'No',
                (string) ($ack['acknowledged_at_label'] ?? ''),
                $this->recommendationSummaryForCsv($row['recommendation_summary'] ?? null),
                (string) ((int) ($row['action_request_count'] ?? 0)),
                (string) ($row['manager_comments'] ?? ''),
                (string) ($row['hr_comments'] ?? $row['result_summary'] ?? '')
            ));
        }

        return array(
            'filename' => 'appraisal-final-results-' . date('Ymd-His') . '.csv',
            'content' => "\xEF\xBB\xBF" . implode("\r\n", $lines) . "\r\n",
            'row_count' => count($rows),
        );
    }

protected function recommendationSummaryForCsv($summary): string
    {
        if (is_array($summary)) {
            $primary = trim((string) ($summary['primary_label'] ?? ''));
            if ($primary !== '') {
                return $primary;
            }
            if (!empty($summary['labels']) && is_array($summary['labels'])) {
                $labels = array();
                foreach ($summary['labels'] as $label) {
                    $label = trim((string) $label);
                    if ($label !== '') {
                        $labels[] = $label;
                    }
                }
                if (!empty($labels)) {
                    return implode('; ', array_slice($labels, 0, 5));
                }
            }
            return 'No recommendation';
        }
        $text = trim((string) $summary);
        return $text !== '' ? $text : 'No recommendation';
    }

protected function csvLine(array $values): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) { return ''; }
        fputcsv($handle, $values);
        rewind($handle);
        $line = stream_get_contents($handle);
        fclose($handle);
        return rtrim((string) $line, "\r\n");
    }

protected function fetchFinalResultRows($brandId, int $viewerUserId, array $filters = [], array $viewerContext = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        $q = $this->cleanString($filters['q'] ?? '', 120);
        $status = $this->cleanString($filters['status'] ?? 'all', 40);
        if (!in_array($status, array('all','draft','finalized','published','locked'), true)) { $status = 'all'; }
        $cycleId = (int) ($filters['cycle_id'] ?? 0);
        $resultId = (int) ($filters['result_id'] ?? 0);

        $forceOwnResults = !empty($viewerContext['_force_own_results']);
        $canViewAll = !$forceOwnResults && (!empty($viewerContext['_force_all_results']) || $this->canViewAllResultsFromContext($viewerContext) || $this->canPublishResultsFromContext($viewerContext));
        $canViewTeam = !$forceOwnResults && $this->canViewTeamResultsFromContext($viewerContext);

        $fr = $this->tables['final_results'];
        $assign = $this->tables['assignments'];
        $cycles = $this->tables['cycles'];
        $users = $this->tables['users'];
        $dept = $this->tables['departments'];
        $des = $this->tables['designations'];
        $cal = $this->tables['calibrations'];
        $reviews = $this->tables['reviews'];

        $where = array('fr.brand_id = ?');
        $params = array($brandId);
        if ($resultId > 0) { $where[] = 'fr.id = ?'; $params[] = $resultId; }
        if ($status !== 'all') { $where[] = 'fr.status = ?'; $params[] = $status; }
        if ($cycleId > 0) { $where[] = 'fr.cycle_id = ?'; $params[] = $cycleId; }
        if (!$canViewAll) {
            if ($canViewTeam && $viewerUserId > 0) {
                $where[] = "fr.status IN ('published','locked') AND (fr.employee_user_id = ? OR COALESCE(fr.reviewer_user_id, a.reviewer_user_id) = ?)";
                $params[] = $viewerUserId; $params[] = $viewerUserId;
            } else {
                $where[] = "fr.status IN ('published','locked') AND fr.employee_user_id = ?";
                $params[] = $viewerUserId;
            }
        }
        if ($q !== '') {
            $where[] = '(u.display_name LIKE ? OR u.employee_code LIKE ? OR c.cycle_name LIKE ? OR c.cycle_code LIKE ? OR fr.final_grade LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $sql = "SELECT fr.*, a.status AS assignment_status, a.reviewer_user_id AS assignment_reviewer_user_id,
                       c.cycle_name, c.cycle_code, c.review_period_start, c.review_period_end, c.result_publish_date,
                       u.display_name AS employee_name, u.employee_code, u.factor_user_id AS employee_factor_user_id, u.work_email, u.department_id, u.designation_id,
                       COALESCE(rv.display_name, 'Reviewer not set') AS reviewer_name,
                       COALESCE(d.department_name, 'No Department') AS department_name,
                       COALESCE(ds.designation_name, 'Employee') AS designation_name,
                       cal.promotion_recommendation, cal.pip_recommendation, cal.calibration_note, cal.hr_final_rating, cal.manager_rating, cal.status AS calibration_status,
                       selfr.overall_rating AS self_rating, mr.overall_rating AS manager_overall_rating
                FROM {$fr} fr
                INNER JOIN {$assign} a ON a.id = fr.assignment_id AND a.brand_id = fr.brand_id
                INNER JOIN {$cycles} c ON c.id = fr.cycle_id AND c.brand_id = fr.brand_id
                INNER JOIN {$users} u ON u.id = fr.employee_user_id AND u.brand_id = fr.brand_id
                LEFT JOIN {$users} rv ON rv.id = COALESCE(fr.reviewer_user_id, a.reviewer_user_id) AND rv.brand_id = fr.brand_id
                LEFT JOIN {$dept} d ON d.id = u.department_id AND d.brand_id = fr.brand_id
                LEFT JOIN {$des} ds ON ds.id = u.designation_id AND ds.brand_id = fr.brand_id
                LEFT JOIN {$cal} cal ON cal.assignment_id = fr.assignment_id AND cal.brand_id = fr.brand_id
                LEFT JOIN {$reviews} selfr ON selfr.assignment_id = fr.assignment_id AND selfr.brand_id = fr.brand_id AND selfr.review_type = 'self' AND COALESCE(selfr.status,'') <> 'superseded'
                LEFT JOIN {$reviews} mr ON mr.assignment_id = fr.assignment_id AND mr.brand_id = fr.brand_id AND mr.review_type = 'manager' AND COALESCE(mr.status,'') <> 'superseded'
                WHERE " . implode(' AND ', $where) . "
                ORDER BY FIELD(fr.status, 'finalized','published','locked','draft'), c.review_period_end DESC, u.display_name ASC, fr.id DESC";
        $rows = $this->fetchAll($sql, $params);
        $out = array();
        foreach ($rows as $row) { $out[] = $this->formatFinalResultRow($row, $brandId); }
        return $out;
    }

protected function getFinalResultDetail($brandId, int $viewerUserId, int $resultId, array $viewerContext = []): ?array
    {
        if ($resultId <= 0) { return null; }
        $rows = $this->fetchFinalResultRows($brandId, $viewerUserId, array('result_id' => $resultId), $viewerContext);
        if (empty($rows)) { return null; }
        $row = $rows[0];
        $assignmentId = (int) ($row['assignment_id'] ?? 0);
        $row['self_review_answers'] = $this->attachEvidenceFilesToAnswerRows($brandId, $assignmentId, $this->reviewAnswersForType($brandId, $assignmentId, 'self'));
        $row['manager_review_answers'] = $this->attachEvidenceFilesToAnswerRows($brandId, $assignmentId, $this->reviewAnswersForType($brandId, $assignmentId, 'manager'));
        $row['attendance_evidence'] = $this->attendanceEvidenceForAssignment($brandId, $assignmentId);
        $row['evidence_files_by_question'] = $this->evidenceFilesByQuestion($brandId, $assignmentId, 0);
        $row['evidence_count'] = $this->evidenceCountForAssignment($brandId, $assignmentId);
        $row['result_json_array'] = $this->decodeJsonArray($row['result_json'] ?? null);
        $row['score_breakdown'] = is_array($row['result_json_array']['score_breakdown'] ?? null) ? $row['result_json_array']['score_breakdown'] : array();
        $row['weighted_score'] = isset($row['result_json_array']['weighted_score']) ? (float) $row['result_json_array']['weighted_score'] : null;
        $row['attendance_excluded'] = !empty($row['result_json_array']['attendance_excluded']);
        $row['attendance_exclusion_reason'] = (string) ($row['result_json_array']['attendance_exclusion_reason'] ?? '');
        $row['recommendations'] = $this->fetchRecommendationRecords($brandId, $assignmentId);
        $row['letters'] = $this->fetchFinalResultLetters($brandId, (int) ($row['id'] ?? 0));
        $row['letter_count'] = count($row['letters']);
        $row['acknowledgement'] = $this->fetchFinalResultAcknowledgement($brandId, (int) ($row['id'] ?? 0), (int) ($row['employee_user_id'] ?? 0));
        $row['acknowledged'] = !empty($row['acknowledgement']['acknowledged']);
        $row['can_acknowledge'] = $this->canAcknowledgeFinalResult($row, $viewerUserId);
        $row['action_requests'] = $this->fetchFinalResultActionRequests($brandId, (int) ($row['id'] ?? 0));
        $row['action_requests_enabled'] = $this->hasTable($this->tables['action_requests']);
        $row['action_request_count'] = count($row['action_requests']);
        $row['action_request_block_reason'] = $this->finalResultActionRequestBlockReason($row, $viewerContext);
        $row['can_generate_action_requests'] = $row['action_request_block_reason'] === '';
        $isVisibleFinalResult = in_array((string) ($row['status'] ?? ''), array('published','locked'), true);
        $row['management_approval_pending'] = $isVisibleFinalResult ? false : $this->managementApprovalBlocksPublish($brandId, $assignmentId);
        $row['is_locked'] = (string) ($row['status'] ?? '') === 'locked' || !empty($row['locked_at']);
        $row['can_lock'] = (string) ($row['status'] ?? '') === 'published' && empty($row['locked_at']);
        $row['can_publish'] = (string) ($row['status'] ?? '') === 'finalized' && empty($row['management_approval_pending']);
        $row['publish_block_reason'] = $this->finalResultPublishBlockReason($row);
        return $row;
    }

protected function formatFinalResultRow(array $row, $brandId = 0): array
    {
        $row['id'] = (int) ($row['id'] ?? 0);
        $row['cycle_id'] = (int) ($row['cycle_id'] ?? 0);
        $row['assignment_id'] = (int) ($row['assignment_id'] ?? 0);
        $row['employee_user_id'] = (int) ($row['employee_user_id'] ?? 0);
        $row['reviewer_user_id'] = !empty($row['reviewer_user_id']) ? (int) $row['reviewer_user_id'] : (int) ($row['assignment_reviewer_user_id'] ?? 0);
        $row['status'] = (string) ($row['status'] ?? 'draft');
        $row['status_label'] = $this->labelText($row['status']);
        if ($row['status'] === 'locked') { $row['status_label'] = 'Published & Locked'; }
        $row['assignment_status_label'] = $this->labelText($row['assignment_status'] ?? '');
        $row['promotion_recommendation_label'] = $this->labelText($row['promotion_recommendation'] ?? 'none');
        $row['pip_recommendation_label'] = $this->labelText($row['pip_recommendation'] ?? 'none');
        foreach (array('review_period_start','review_period_end','result_publish_date','published_at','locked_at','created_at','updated_at') as $f) {
            $v = (string) ($row[$f] ?? '');
            $row[$f . '_label'] = $v !== '' ? date(strpos($v, ':') !== false ? 'M d, Y h:i A' : 'M d, Y', strtotime($v)) : 'Not set';
        }
        $row['review_period_label'] = trim((string) ($row['review_period_start_label'] ?? '')) . ' – ' . trim((string) ($row['review_period_end_label'] ?? ''));
        $row['final_rating'] = isset($row['final_rating']) && $row['final_rating'] !== null ? (float) $row['final_rating'] : null;
        $row['final_score'] = isset($row['final_score']) && $row['final_score'] !== null ? (float) $row['final_score'] : null;
        $row['self_rating'] = isset($row['self_rating']) && $row['self_rating'] !== null ? (float) $row['self_rating'] : null;
        $row['manager_rating'] = isset($row['manager_rating']) && $row['manager_rating'] !== null ? (float) $row['manager_rating'] : (isset($row['manager_overall_rating']) ? (float) $row['manager_overall_rating'] : null);
        $row['final_grade'] = (string) ($row['final_grade'] ?? '');
        $isVisibleFinalResult = in_array($row['status'], array('published','locked'), true);
        $row['management_approval_pending'] = $isVisibleFinalResult ? false : $this->managementApprovalBlocksPublish($brandId ?? 0, (int) ($row['assignment_id'] ?? 0));
        $row['is_locked'] = $row['status'] === 'locked' || !empty($row['locked_at']);
        $row['can_publish'] = $row['status'] === 'finalized' && !$row['management_approval_pending'];
        $row['can_lock'] = $row['status'] === 'published' && empty($row['locked_at']);
        $row['publish_block_reason'] = $this->finalResultPublishBlockReason($row);
        $row['evidence_count'] = $this->evidenceCountForAssignment($brandId ?? 0, (int) ($row['assignment_id'] ?? 0));
        $row['recommendations'] = $this->fetchRecommendationRecords($brandId ?? 0, (int) ($row['assignment_id'] ?? 0));
        $row['recommendation_summary'] = $this->summariseRecommendationRecords($row['recommendations']);
        $row['acknowledgement'] = $this->fetchFinalResultAcknowledgement($brandId ?? 0, (int) ($row['id'] ?? 0), (int) ($row['employee_user_id'] ?? 0));
        $row['acknowledged'] = !empty($row['acknowledgement']['acknowledged']);
        $row['action_requests'] = $this->fetchFinalResultActionRequests($brandId ?? 0, (int) ($row['id'] ?? 0));
        $row['action_requests_enabled'] = $this->hasTable($this->tables['action_requests']);
        $row['action_request_count'] = count($row['action_requests']);
        $row['action_request_block_reason'] = $this->finalResultActionRequestBlockReason($row, array());
        $row['can_generate_action_requests'] = false;
        return $row;
    }

protected function finalResultPublishBlockReason(array $row): string
    {
        $status = (string) ($row['status'] ?? '');
        if ($status === 'locked') {
            return 'This final result is already published and locked.';
        }
        if ($status === 'published') {
            return 'This final result is already published.';
        }
        if ($status !== 'finalized') {
            return 'Only finalized results can be published.';
        }
        if (!empty($row['management_approval_pending'])) {
            return 'Management final approval is pending.';
        }
        return '';
    }

protected function fetchFinalResultAcknowledgement($brandId, int $finalResultId, int $employeeUserId = 0): array
    {
        $empty = array(
            'enabled' => $this->hasTable($this->tables['acknowledgements'] ?? ''),
            'acknowledged' => false,
            'acknowledgement_status' => 'pending',
            'acknowledgement_note' => '',
            'acknowledged_at' => '',
            'acknowledged_at_label' => 'Not acknowledged',
        );
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $finalResultId <= 0 || !$this->hasTable($this->tables['acknowledgements'])) {
            return $empty;
        }

        $table = $this->tables['acknowledgements'];
        $where = 'brand_id = ? AND final_result_id = ?';
        $params = array($brandId, $finalResultId);
        if ($employeeUserId > 0) {
            $where .= ' AND employee_user_id = ?';
            $params[] = $employeeUserId;
        }

        $row = $this->fetchOne("SELECT * FROM {$table} WHERE {$where} ORDER BY acknowledged_at DESC, id DESC LIMIT 1", $params);
        if (empty($row)) {
            return $empty;
        }

        $status = (string) ($row['acknowledgement_status'] ?? 'acknowledged');
        $ackAt = (string) ($row['acknowledged_at'] ?? '');
        $row['enabled'] = true;
        $row['acknowledged'] = $status === 'acknowledged' && $ackAt !== '';
        $row['acknowledgement_status_label'] = $this->labelText($status);
        $row['acknowledged_at_label'] = $ackAt !== '' ? date('M d, Y h:i A', strtotime($ackAt)) : 'Not acknowledged';
        return $row;
    }

protected function canAcknowledgeFinalResult(array $row, int $viewerUserId): bool
    {
        if ($viewerUserId <= 0) { return false; }
        if (!$this->hasTable($this->tables['acknowledgements'])) { return false; }
        if ((int) ($row['employee_user_id'] ?? 0) !== $viewerUserId) { return false; }
        if (!in_array((string) ($row['status'] ?? ''), array('published', 'locked'), true)) { return false; }
        if (!empty($row['acknowledged'])) { return false; }
        return true;
    }

protected function fetchFinalResultLetters($brandId, int $finalResultId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $finalResultId <= 0 || !$this->hasTable($this->tables['letters'])) {
            return array();
        }
        $table = $this->tables['letters'];
        $rows = $this->fetchAll(
            "SELECT * FROM {$table} WHERE brand_id = ? AND final_result_id = ? AND status <> 'deleted' ORDER BY generated_at DESC, id DESC",
            array($brandId, $finalResultId)
        );
        foreach ($rows as $i => $row) {
            $rows[$i] = $this->formatFinalResultLetterRow($row);
        }
        return $rows;
    }

protected function fetchFinalResultLetterById($brandId, int $letterId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $letterId <= 0 || !$this->hasTable($this->tables['letters'])) {
            return array();
        }
        $table = $this->tables['letters'];
        $row = $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $letterId));
        return is_array($row) && !empty($row) ? $this->formatFinalResultLetterRow($row) : array();
    }

protected function countFinalResultLetters($brandId, int $finalResultId): int
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $finalResultId <= 0 || !$this->hasTable($this->tables['letters'])) {
            return 0;
        }
        $table = $this->tables['letters'];
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM {$table} WHERE brand_id = ? AND final_result_id = ? AND status <> 'deleted'", array($brandId, $finalResultId));
        return (int) ($row['total'] ?? 0);
    }

protected function formatFinalResultLetterRow(array $row): array
    {
        $row['id'] = (int) ($row['id'] ?? 0);
        $row['brand_id'] = \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? '');
        $row['cycle_id'] = (int) ($row['cycle_id'] ?? 0);
        $row['assignment_id'] = (int) ($row['assignment_id'] ?? 0);
        $row['final_result_id'] = (int) ($row['final_result_id'] ?? 0);
        $row['employee_user_id'] = (int) ($row['employee_user_id'] ?? 0);
        $row['letter_type_label'] = $this->letterTitleForType((string) ($row['letter_type'] ?? 'appraisal'));
        $row['metadata'] = $this->decodeJsonArray($row['metadata_json'] ?? null);
        $row['version_no'] = !empty($row['version_no'])
            ? (int) $row['version_no']
            : (int) (($row['metadata']['version_no'] ?? 1));
        $row['mime_type'] = trim((string) ($row['mime_type'] ?? (($row['metadata']['mime_type'] ?? 'application/pdf'))));
        $row['file_size'] = isset($row['file_size']) ? (int) $row['file_size'] : (int) (($row['metadata']['file_size'] ?? 0));
        $row['file_hash'] = trim((string) ($row['file_hash'] ?? (($row['metadata']['file_hash'] ?? ''))));
        $row['status_label'] = $this->labelText((string) ($row['status'] ?? 'generated'));
        // Secure endpoints only — never expose absolute server paths or public filesystem URLs for letters.
        $row['preview_url'] = site_url('hrms/admin/appraisals/letters/preview/' . $row['id']);
        $row['download_url'] = site_url('hrms/admin/appraisals/letters/download/' . $row['id']);
        $row['url'] = $row['preview_url'];
        $row['pdf_url'] = $row['download_url'];
        $row['generated_at_label'] = !empty($row['generated_at']) ? date('M d, Y h:i A', strtotime((string) $row['generated_at'])) : 'Not set';
        $row['acknowledged_at_label'] = !empty($row['acknowledged_at']) ? date('M d, Y h:i A', strtotime((string) $row['acknowledged_at'])) : 'Not acknowledged';
        return $row;
    }

protected function letterType(string $type): string
    {
        $type = strtolower(trim($type));
        $map = array(
            'appraisal_letter' => 'appraisal',
            'increment_letter' => 'increment',
            'promotion_letter' => 'promotion',
            'confirmation_letter' => 'confirmation',
            'transfer_letter' => 'transfer',
            'pip_letter' => 'pip',
            'training_letter' => 'training',
        );
        if (isset($map[$type])) { $type = $map[$type]; }
        return in_array($type, array('appraisal','increment','promotion','confirmation','transfer','pip','training'), true) ? $type : 'appraisal';
    }

protected function letterTitleForType(string $type): string
    {
        $type = $this->letterType($type);
        $titles = array(
            'appraisal' => 'Appraisal Letter',
            'increment' => 'Increment Letter',
            'promotion' => 'Promotion Letter',
            'confirmation' => 'Confirmation Letter',
            'transfer' => 'Transfer Recommendation Letter',
            'pip' => 'Performance Improvement Plan Letter',
            'training' => 'Training & Development Recommendation Letter',
        );
        return $titles[$type] ?? 'Appraisal Letter';
    }

protected function fetchFinalResultActionRequests($brandId, int $finalResultId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $finalResultId <= 0 || !$this->hasTable($this->tables['action_requests'])) {
            return array();
        }

        $table = $this->tables['action_requests'];
        $rows = $this->fetchAll(
            "SELECT * FROM {$table} WHERE brand_id = ? AND final_result_id = ? AND status <> 'cancelled' ORDER BY created_at DESC, id DESC",
            array($brandId, $finalResultId)
        );
        foreach ($rows as $i => $row) {
            $rows[$i] = $this->formatFinalResultActionRequestRow($row);
        }
        return $rows;
    }

protected function fetchFinalResultActionRequestById($brandId, int $id): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $id <= 0 || !$this->hasTable($this->tables['action_requests'])) {
            return array();
        }
        $table = $this->tables['action_requests'];
        $row = $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $id));
        return is_array($row) && !empty($row) ? $this->formatFinalResultActionRequestRow($row) : array();
    }

protected function formatFinalResultActionRequestRow(array $row): array
    {
        $row['id'] = (int) ($row['id'] ?? 0);
        $row['brand_id'] = \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? '');
        $row['cycle_id'] = (int) ($row['cycle_id'] ?? 0);
        $row['assignment_id'] = (int) ($row['assignment_id'] ?? 0);
        $row['final_result_id'] = (int) ($row['final_result_id'] ?? 0);
        $row['employee_user_id'] = (int) ($row['employee_user_id'] ?? 0);
        $row['recommendation_id'] = !empty($row['recommendation_id']) ? (int) $row['recommendation_id'] : 0;
        $row['action_type_label'] = $this->labelText($row['action_type'] ?? '');
        $module = strtolower(trim((string) ($row['target_module'] ?? 'hrms')));
        if ($module === 'payroll') {
            $row['target_module_label'] = 'Queued for Payroll';
        } elseif ($module === 'employee_master') {
            $row['target_module_label'] = 'Queued for Employee Master';
        } elseif ($module === 'training') {
            $row['target_module_label'] = 'Queued for Training';
        } else {
            $row['target_module_label'] = 'Queued for HRMS';
        }
        $status = strtolower(trim((string) ($row['action_status'] ?? 'pending')));
        if ($status === 'queued' || $status === '') {
            $status = 'pending';
        }
        if ($status === 'processing') {
            $status = 'in_progress';
        }
        if ($status === 'pending') {
            $row['action_status_label'] = 'Pending';
        } elseif ($status === 'in_progress') {
            $row['action_status_label'] = 'In Progress';
        } elseif ($status === 'completed') {
            $row['action_status_label'] = 'Completed';
        } elseif ($status === 'failed') {
            $row['action_status_label'] = 'Failed';
        } elseif ($status === 'cancelled') {
            $row['action_status_label'] = 'Cancelled';
        } else {
            $row['action_status_label'] = $this->labelText($status);
        }
        $row['request_payload'] = $this->decodeJsonArray($row['request_payload_json'] ?? null);
        $row['source_payload'] = $this->decodeJsonArray($row['source_payload_json'] ?? null);
        foreach (array('effective_date','created_at','updated_at','completed_at') as $f) {
            $v = (string) ($row[$f] ?? '');
            $row[$f . '_label'] = $v !== '' ? date(strpos($v, ':') !== false ? 'M d, Y h:i A' : 'M d, Y', strtotime($v)) : 'Not set';
        }
        return $row;
    }

protected function finalResultActionRequestBlockReason(array $row, array $viewerContext = []): string
    {
        if (!$this->hasTable($this->tables['action_requests'])) {
            return 'Action request table is not installed yet. Import database/hrms_appraisal_enterprise_workflow_schema.sql.';
        }
        if (!$this->canPublishResultsFromContext($viewerContext) && !$this->canManageResultsFromContext($viewerContext) && !empty($viewerContext)) {
            return 'You do not have permission to create appraisal action requests.';
        }
        if ((string) ($row['status'] ?? '') !== 'locked') {
            return 'Lock the published result before creating action requests.';
        }
        if (empty($row['acknowledged'])) {
            $brandId = \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? '');
            $ackRequired = true;
            if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) !== '') {
                try {
                    $settings = $this->getWorkflowSettings($brandId);
                    $ackRequired = !empty($settings['visibility_rules']['final_score_rules']['employee_acknowledgement_required']);
                } catch (\Throwable $e) {
                    $ackRequired = true;
                }
            }
            if ($ackRequired) {
                return 'Employee acknowledgement is pending before action requests can be created.';
            }
        }
        if (empty($this->actionableFinalResultRecommendations($row))) {
            return 'No actionable recommendation is available for this result.';
        }
        if (!empty($row['action_requests']) && count((array) $row['action_requests']) > 0) {
            return 'Action requests have already been queued for this result.';
        }
        return '';
    }

protected function actionableFinalResultRecommendations(array $row): array
    {
        $records = is_array($row['recommendations'] ?? null) ? $row['recommendations'] : array();
        $ranked = array();
        foreach ($records as $record) {
            $type = (string) ($record['recommendation_type'] ?? '');
            $status = (string) ($record['recommendation_status'] ?? '');
            $source = (string) ($record['source_key'] ?? '');
            if ($type === '' || $type === 'no_change') { continue; }
            if (!in_array($type, array('salary_increment','promotion','confirmation','transfer','pip','training'), true)) { continue; }
            if (in_array($status, array('rejected','not_required'), true)) { continue; }
            $priority = 10;
            if ($status === 'approved') { $priority = 1; }
            elseif ($source === 'hr' && in_array($status, array('recommended','deferred'), true)) { $priority = 2; }
            elseif ($status === 'recommended') { $priority = 3; }
            elseif ($status === 'deferred') { $priority = 4; }
            if (!isset($ranked[$type]) || $priority < (int) $ranked[$type]['_priority']) {
                $record['_priority'] = $priority;
                $ranked[$type] = $record;
            }
        }
        $out = array();
        foreach ($ranked as $record) {
            unset($record['_priority']);
            $out[] = $record;
        }
        return $out;
    }

protected function finalResultsSummary(array $rows): array
    {
        $summary = $this->emptyFinalResultsSummary();
        $scoreTotal = 0.0; $scoreCount = 0;
        foreach ($rows as $row) {
            $summary['total_results']++;
            $status = (string) ($row['status'] ?? 'draft');
            if ($status === 'finalized') { $summary['finalized_waiting_publish']++; }
            if ($status === 'published') { $summary['published_results']++; }
            if ($status === 'locked' || !empty($row['locked_at'])) { $summary['locked_results']++; }
            if (!empty($row['acknowledged'])) { $summary['acknowledged_results']++; }
            $summary['action_request_count'] += (int) ($row['action_request_count'] ?? 0);
            $recommendations = is_array($row['recommendations'] ?? null) ? $row['recommendations'] : array();
            foreach ($recommendations as $recommendation) {
                if (($recommendation['recommendation_status'] ?? '') === 'rejected') { continue; }
                if (($recommendation['recommendation_type'] ?? '') === 'pip') { $summary['pip_recommended']++; }
                if (($recommendation['recommendation_type'] ?? '') === 'promotion') { $summary['promotion_recommended']++; }
                if (($recommendation['recommendation_type'] ?? '') === 'salary_increment') { $summary['salary_increment_recommended']++; }
                if (($recommendation['recommendation_type'] ?? '') === 'training') { $summary['training_recommended']++; }
            }
            if (isset($row['final_score']) && $row['final_score'] !== null) { $scoreTotal += (float) $row['final_score']; $scoreCount++; }
        }
        $summary['average_score'] = $scoreCount > 0 ? round($scoreTotal / $scoreCount, 2) : 0;
        return $summary;
    }

protected function emptyFinalResultsSummary(): array
    {
        return array('total_results' => 0, 'finalized_waiting_publish' => 0, 'published_results' => 0, 'locked_results' => 0, 'acknowledged_results' => 0, 'action_request_count' => 0, 'promotion_recommended' => 0, 'pip_recommended' => 0, 'salary_increment_recommended' => 0, 'training_recommended' => 0, 'average_score' => 0);
    }

/** Transitional shared read bridge for unsplit Dashboard code. */
public function fetchFinalResultRowsShared($brandId, int $viewerUserId, array $filters = [], array $viewerContext = []): array
{
    return $this->fetchFinalResultRows($brandId, $viewerUserId, $filters, $viewerContext);
}

/** Transitional shared detail bridge for legacy callers. */
public function getFinalResultDetailShared($brandId, int $viewerUserId, int $resultId, array $viewerContext = []): ?array
{
    return $this->getFinalResultDetail($brandId, $viewerUserId, $resultId, $viewerContext);
}

/** Transitional shared letter-count bridge for Calibration. */
public function countFinalResultLettersShared($brandId, int $finalResultId): int
{
    return $this->countFinalResultLetters($brandId, $finalResultId);
}
}
