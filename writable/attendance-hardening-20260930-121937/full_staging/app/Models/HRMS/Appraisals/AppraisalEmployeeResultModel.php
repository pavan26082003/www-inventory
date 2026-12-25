<?php

namespace App\Models\HRMS\Appraisals;

use App\Models\HRMS\Appraisals\AppraisalResultModel;

/**
 * Employee-safe appraisal result read model.
 * Always forces own-result scope, regardless of HR/admin permissions held by the viewer.
 * Administrative publish/lock/action-request controls are stripped from the response.
 * PHP 7.4 compatible.
 */
class AppraisalEmployeeResultModel extends AppraisalResultModel
{
    public function getMyResultsPageData(int $brandId, int $viewerUserId, array $filters = [], array $viewerContext = []): array
    {
        $viewerUserId = (int) $viewerUserId;
        if ($viewerUserId <= 0) {
            return array(
                'schema_ready' => true,
                'missing_tables' => array(),
                'summary' => array('total_results' => 0, 'published_results' => 0, 'locked_results' => 0),
                'rows' => array(),
                'selected_result' => null,
                'can_publish' => false,
                'can_view_all' => false,
                'can_view_team' => false,
                'filters' => $filters,
                'scope' => 'own',
                'message' => 'No HRMS employee context is available for appraisal results.',
                'notifications' => array('enabled' => false, 'rows' => array(), 'unread_count' => 0),
            );
        }

        $filters['status'] = isset($filters['status']) ? strtolower(trim((string) $filters['status'])) : 'all';
        if (!in_array($filters['status'], array('all', 'published', 'locked'), true)) {
            $filters['status'] = 'all';
        }
        unset($filters['employee_user_id'], $filters['user_id']);

        $context = $viewerContext;
        $context['_force_own_results'] = true;
        unset($context['_force_all_results']);

        $data = parent::getFinalResultsPageData($brandId, $viewerUserId, $filters, $context);
        $data['can_publish'] = false;
        $data['can_view_all'] = false;
        $data['can_view_team'] = false;
        $data['scope'] = 'Your published appraisal results';

        $rows = array();
        foreach ((array) ($data['rows'] ?? array()) as $row) {
            $rows[] = $this->sanitizeEmployeeResultRow((array) $row);
        }
        $data['rows'] = $rows;
        $data['selected_result'] = !empty($data['selected_result'])
            ? $this->sanitizeEmployeeResultRow((array) $data['selected_result'])
            : null;
        return $data;
    }

    public function getMyResultDetail(int $brandId, int $viewerUserId, int $resultId, array $viewerContext = []): ?array
    {
        if ($viewerUserId <= 0 || $resultId <= 0) {
            return null;
        }
        $context = $viewerContext;
        $context['_force_own_results'] = true;
        unset($context['_force_all_results']);
        $row = $this->getFinalResultDetail($brandId, $viewerUserId, $resultId, $context);
        return $row ? $this->sanitizeEmployeeResultRow($row) : null;
    }

    public function buildMyResultsExportCsv(int $brandId, int $viewerUserId, array $filters = [], array $viewerContext = []): array
    {
        $filters['result_id'] = 0;
        $data = $this->getMyResultsPageData($brandId, $viewerUserId, $filters, $viewerContext);
        $headers = array('Cycle', 'Review Period', 'Status', 'Final Grade', 'Final Rating', 'Final Score', 'Self Rating', 'Manager Rating', 'Published At', 'Locked At', 'Acknowledged');
        $lines = array($this->employeeCsvLine($headers));
        foreach ((array) ($data['rows'] ?? array()) as $row) {
            $lines[] = $this->employeeCsvLine(array(
                (string) ($row['cycle_name'] ?? ''),
                (string) ($row['review_period_label'] ?? ''),
                (string) ($row['status_label'] ?? $row['status'] ?? ''),
                (string) ($row['final_grade'] ?? ''),
                isset($row['final_rating']) && $row['final_rating'] !== null ? (string) $row['final_rating'] : '',
                isset($row['final_score']) && $row['final_score'] !== null ? (string) $row['final_score'] : '',
                isset($row['self_rating']) && $row['self_rating'] !== null ? (string) $row['self_rating'] : '',
                isset($row['manager_rating']) && $row['manager_rating'] !== null ? (string) $row['manager_rating'] : '',
                (string) ($row['published_at_label'] ?? ''),
                (string) ($row['locked_at_label'] ?? ''),
                !empty($row['acknowledged']) ? 'Yes' : 'No',
            ));
        }
        return array(
            'filename' => 'my-appraisal-results-' . date('Ymd-His') . '.csv',
            'content' => "\xEF\xBB\xBF" . implode("\r\n", $lines) . "\r\n",
            'row_count' => count((array) ($data['rows'] ?? array())),
        );
    }

    protected function sanitizeEmployeeResultRow(array $row): array
    {
        // Never expose administrative result actions or downstream processing controls in My Appraisal.
        $row['can_publish'] = false;
        $row['can_lock'] = false;
        $row['can_generate_action_requests'] = false;
        $row['management_approval_pending'] = false;
        $row['publish_block_reason'] = '';
        $row['action_requests'] = array();
        $row['action_requests_enabled'] = false;
        $row['action_request_count'] = 0;
        $row['action_request_block_reason'] = '';

        foreach (array(
            'employee_external_user_id', 'employee_factor_user_id', 'work_email',
            'result_json', 'result_json_array', 'recommendation_json',
            'assignment_reviewer_user_id'
        ) as $field) {
            unset($row[$field]);
        }
        return $row;
    }

    private function employeeCsvLine(array $values): string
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
