<?php

namespace App\Models\HRMS\Appraisals;


/**
 * Employee appraisal history read model.
 * Own history is the default; broader history remains permission/scoped.
 * PHP 7.4 compatible.
 */
class AppraisalHistoryModel extends AppraisalBaseModel
{
    public function getEmployeeAppraisalHistory($brandId, int $viewerUserId, array $filters = [], array $viewerContext = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        $requestedEmployeeId = (int) ($filters['employee_user_id'] ?? ($filters['user_id'] ?? 0));
        $permissions = (array) ($viewerContext['permissions'] ?? array());

        $canViewAll = in_array('appraisals.history.view_all', $permissions, true)
            || in_array('appraisals.results.view_all', $permissions, true)
            || in_array('*', $permissions, true)
            || $this->canPublishResultsFromContext($viewerContext)
            || $this->canManageResultsFromContext($viewerContext);

        $employeeId = $requestedEmployeeId > 0 ? $requestedEmployeeId : $viewerUserId;
        $scope = 'own';
        $allowed = false;

        if ($employeeId === $viewerUserId) {
            $allowed = true;
            $scope = 'own';
        } elseif ($canViewAll) {
            $allowed = true;
            $scope = 'all';
        } else {
            // Verified manager scope — never brand/department-only.
            $isReviewer = (int) $this->overviewScalar(
                "SELECT COUNT(*) AS total FROM {$this->tables['assignments']}
                 WHERE brand_id = ? AND employee_user_id = ? AND reviewer_user_id = ?",
                array($brandId, $employeeId, $viewerUserId)
            ) > 0;
            if ($isReviewer) {
                $allowed = true;
                $scope = 'reviewer';
            } else {
                $isDirectReport = (int) $this->overviewScalar(
                    "SELECT COUNT(*) AS total FROM {$this->tables['users']} u
                     INNER JOIN {$this->tables['departments']} d ON d.id = u.department_id AND d.brand_id = u.brand_id
                     WHERE u.brand_id = ? AND u.id = ? AND d.manager_user_id = ?",
                    array($brandId, $employeeId, $viewerUserId)
                ) > 0;
                if ($isDirectReport) {
                    $allowed = true;
                    $scope = 'direct_report';
                }
            }
        }

        if (!$allowed) {
            // Restrict to own history — do not broaden as a fallback.
            $employeeId = $viewerUserId;
            $scope = 'own';
        }

        $schema = $this->finalResultsSchemaStatus();
        if (empty($schema['schema_ready'])) {
            return array(
                'schema_ready' => false,
                'missing_tables' => $schema['missing_tables'],
                'employee_user_id' => $employeeId,
                'rows' => array(),
                'summary' => array('total' => 0, 'published' => 0, 'locked' => 0),
            );
        }

        // Employees / non-all viewers: only published|locked. HR all-scope may also see finalized.
        $statusIn = $canViewAll && $scope === 'all'
            ? "('published','locked','finalized')"
            : "('published','locked')";

        $fr = $this->tables['final_results'];
        $cycles = $this->tables['cycles'];
        $users = $this->tables['users'];
        $rows = $this->fetchAll(
            "SELECT fr.id, fr.cycle_id, fr.assignment_id, fr.employee_user_id, fr.status, fr.final_score, fr.final_rating, fr.final_grade,
                    fr.published_at, fr.locked_at, fr.result_summary, fr.hr_comments,
                    c.cycle_name, c.cycle_code, c.review_period_start, c.review_period_end,
                    u.display_name AS employee_name, u.employee_code
             FROM {$fr} fr
             INNER JOIN {$cycles} c ON c.id = fr.cycle_id AND c.brand_id = fr.brand_id
             INNER JOIN {$users} u ON u.id = fr.employee_user_id AND u.brand_id = fr.brand_id
             WHERE fr.brand_id = ? AND fr.employee_user_id = ? AND fr.status IN {$statusIn}
               AND COALESCE(fr.status,'') <> 'superseded'
             ORDER BY c.review_period_end DESC, fr.id DESC
             LIMIT 100",
            array($brandId, $employeeId)
        );

        $out = array();
        $published = 0;
        $locked = 0;
        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? '');
            if ($status === 'published') {
                $published++;
            }
            if ($status === 'locked') {
                $locked++;
            }
            // Hide HR notes unless viewer has all-history privilege.
            if (!$canViewAll || $scope !== 'all') {
                unset($row['hr_comments']);
                $row['result_summary'] = (string) ($row['result_summary'] ?? '');
            } else {
                $row['hr_comments'] = (string) ($row['hr_comments'] ?? '');
                $row['result_summary'] = (string) ($row['result_summary'] ?? '');
            }
            $row['id'] = (int) ($row['id'] ?? 0);
            $row['final_score'] = isset($row['final_score']) ? (float) $row['final_score'] : null;
            $row['status_label'] = $this->labelText($status);
            $row['review_period_label'] = trim(
                (!empty($row['review_period_start']) ? date('M Y', strtotime((string) $row['review_period_start'])) : '')
                . ' – '
                . (!empty($row['review_period_end']) ? date('M Y', strtotime((string) $row['review_period_end'])) : '')
            );
            $out[] = $row;
        }

        return array(
            'schema_ready' => true,
            'missing_tables' => array(),
            'employee_user_id' => $employeeId,
            'history_scope' => $scope,
            'can_view_all' => $canViewAll ? 1 : 0,
            'rows' => $out,
            'summary' => array(
                'total' => count($out),
                'published' => $published,
                'locked' => $locked,
            ),
        );
    }

}
