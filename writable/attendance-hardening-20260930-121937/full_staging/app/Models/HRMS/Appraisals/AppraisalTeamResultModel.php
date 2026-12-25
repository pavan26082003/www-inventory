<?php

namespace App\Models\HRMS\Appraisals;

use App\Models\HRMS\Appraisals\AppraisalResultModel;

/**
 * Manager-safe team appraisal result read model.
 *
 * Always forces team scope (own + employees where the viewer is the assigned reviewer),
 * limits results to published/locked outcomes, and strips HR publication, locking,
 * acknowledgement-write and downstream action controls.
 *
 * PHP 7.4 compatible.
 */
class AppraisalTeamResultModel extends AppraisalResultModel
{
    public function getTeamResultsPageData(int $brandId, int $viewerUserId, array $filters = [], array $viewerContext = []): array
    {
        $viewerUserId = (int) $viewerUserId;
        if ($viewerUserId <= 0) {
            return array(
                'schema_ready' => true,
                'missing_tables' => array(),
                'summary' => array('total_results' => 0, 'published_results' => 0, 'locked_results' => 0, 'acknowledged_results' => 0, 'pending_ack_results' => 0),
                'rows' => array(),
                'selected_result' => null,
                'can_publish' => false,
                'can_view_all' => false,
                'can_view_team' => true,
                'filters' => $filters,
                'scope' => 'My team published appraisal results',
                'notifications' => array('enabled' => false, 'rows' => array(), 'unread_count' => 0),
            );
        }

        $filters['status'] = isset($filters['status']) ? strtolower(trim((string) $filters['status'])) : 'all';
        if (!in_array($filters['status'], array('all', 'published', 'locked'), true)) {
            $filters['status'] = 'all';
        }
        unset($filters['employee_user_id'], $filters['user_id']);

        // Deliberately strip HR/admin result privileges inside Team Appraisals.
        // The generic final-result engine then applies reviewer/team scope only.
        $context = $viewerContext;
        $context['permissions'] = array('appraisals.results.view_team');
        $context['role_keys'] = array();
        $context['role_key'] = '';
        unset($context['_force_all_results'], $context['_force_own_results']);

        $data = parent::getFinalResultsPageData($brandId, $viewerUserId, $filters, $context);
        $data['can_publish'] = false;
        $data['can_view_all'] = false;
        $data['can_view_team'] = true;
        $data['scope'] = 'My team published appraisal results';

        $rows = array();
        foreach ((array) ($data['rows'] ?? array()) as $row) {
            $row = (array) $row;
            // Team Results is reviewer scope only. Do not include the manager's own
            // employee result merely because the generic result engine supports own+team.
            if ((int) ($row['reviewer_user_id'] ?? 0) !== $viewerUserId) {
                continue;
            }
            $rows[] = $this->sanitizeTeamResultRow($row);
        }
        $data['rows'] = $rows;
        $selected = !empty($data['selected_result']) ? (array) $data['selected_result'] : array();
        $data['selected_result'] = !empty($selected) && (int) ($selected['reviewer_user_id'] ?? 0) === $viewerUserId
            ? $this->sanitizeTeamResultRow($selected)
            : (!empty($rows) ? $rows[0] : null);
        $data['summary'] = $this->teamResultSummary($rows);
        return $data;
    }

    public function buildTeamResultsExportCsv(int $brandId, int $viewerUserId, array $filters = [], array $viewerContext = []): array
    {
        $filters['result_id'] = 0;
        $data = $this->getTeamResultsPageData($brandId, $viewerUserId, $filters, $viewerContext);
        $headers = array('Cycle', 'Review Period', 'Employee Code', 'Employee Name', 'Department', 'Designation', 'Status', 'Final Grade', 'Final Rating', 'Final Score', 'Published At', 'Locked At', 'Acknowledged');
        $lines = array($this->teamCsvLine($headers));
        foreach ((array) ($data['rows'] ?? array()) as $row) {
            $lines[] = $this->teamCsvLine(array(
                (string) ($row['cycle_name'] ?? ''),
                (string) ($row['review_period_label'] ?? ''),
                (string) ($row['employee_code'] ?? ''),
                (string) ($row['employee_name'] ?? ''),
                (string) ($row['department_name'] ?? ''),
                (string) ($row['designation_name'] ?? ''),
                (string) ($row['status_label'] ?? $row['status'] ?? ''),
                (string) ($row['final_grade'] ?? ''),
                isset($row['final_rating']) && $row['final_rating'] !== null ? (string) $row['final_rating'] : '',
                isset($row['final_score']) && $row['final_score'] !== null ? (string) $row['final_score'] : '',
                (string) ($row['published_at_label'] ?? ''),
                (string) ($row['locked_at_label'] ?? ''),
                !empty($row['acknowledged']) ? 'Yes' : 'No',
            ));
        }
        return array(
            'filename' => 'team-appraisal-results-' . date('Ymd-His') . '.csv',
            'content' => "\xEF\xBB\xBF" . implode("\r\n", $lines) . "\r\n",
            'row_count' => count((array) ($data['rows'] ?? array())),
        );
    }


    private function teamResultSummary(array $rows): array
    {
        $summary = array(
            'total_results' => 0,
            'finalized_waiting_publish' => 0,
            'published_results' => 0,
            'locked_results' => 0,
            'acknowledged_results' => 0,
            'pending_ack_results' => 0,
            'action_request_count' => 0,
            'promotion_recommended' => 0,
            'pip_recommended' => 0,
            'salary_increment_recommended' => 0,
            'training_recommended' => 0,
            'average_score' => 0,
        );
        $scoreTotal = 0.0;
        $scoreCount = 0;
        foreach ($rows as $row) {
            $summary['total_results']++;
            $status = strtolower(trim((string) ($row['status'] ?? '')));
            // Locked is a post-publication state — count as a published team outcome.
            $isPublishedOutcome = ($status === 'published' || $status === 'locked' || !empty($row['published_at']));
            if ($isPublishedOutcome) {
                $summary['published_results']++;
            }
            if ($status === 'locked' || !empty($row['locked_at'])) {
                $summary['locked_results']++;
            }
            $acked = !empty($row['acknowledged']);
            if ($acked) {
                $summary['acknowledged_results']++;
            } elseif ($isPublishedOutcome) {
                $summary['pending_ack_results']++;
            }
            if (isset($row['final_score']) && $row['final_score'] !== null) {
                $scoreTotal += (float) $row['final_score'];
                $scoreCount++;
            }
        }
        $summary['average_score'] = $scoreCount > 0 ? round($scoreTotal / $scoreCount, 2) : 0;
        return $summary;
    }

    protected function sanitizeTeamResultRow(array $row): array
    {
        $row['can_publish'] = false;
        $row['can_lock'] = false;
        $row['can_acknowledge'] = false;
        $row['can_generate_action_requests'] = false;
        $row['management_approval_pending'] = false;
        $row['publish_block_reason'] = '';
        $row['action_requests'] = array();
        $row['action_requests_enabled'] = false;
        $row['action_request_count'] = 0;
        $row['action_request_block_reason'] = '';

        foreach (array(
            'employee_external_user_id', 'employee_factor_user_id', 'work_email',
            'result_json', 'result_json_array', 'recommendation_json'
        ) as $field) {
            unset($row[$field]);
        }
        return $row;
    }

    private function teamCsvLine(array $values): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return '';
        }
        fputcsv($handle, $values);
        rewind($handle);
        $line = stream_get_contents($handle);
        fclose($handle);
        return rtrim((string) $line, "\r\n");
    }
}
