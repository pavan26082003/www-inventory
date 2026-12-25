<?php

namespace App\Controllers\HRMS\Performance;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\Performance\PerformanceModel;
use App\Services\HRMS\Performance\PerformancePermissionService;

/** Live Performance Management workspace. */
class PerformanceController extends HRMSBaseController
{
    public function overview()
    {
        return $this->renderWorkspace('overview');
    }

    public function krasKpis()
    {
        return $this->renderWorkspace('objectives');
    }

    public function team()
    {
        return $this->renderWorkspace('team');
    }

    public function employeePerformance(int $employeeId = 0)
    {
        return $this->renderWorkspace('employee', $employeeId);
    }

    public function appraisals()
    {
        return $this->renderWorkspace('reviews');
    }

    public function appraisalDetail(int $reviewId = 0)
    {
        return $this->renderWorkspace('appraisal-detail', $reviewId);
    }

    public function reviewerTask(int $assignmentId = 0)
    {
        return $this->renderWorkspace('reviewer-task', $assignmentId);
    }

    public function workbench()
    {
        return $this->renderWorkspace('workbench');
    }

    public function workbenchDetail(string $kind = '', int $itemId = 0)
    {
        return $this->renderWorkspace('workbench-detail', $itemId, $kind);
    }

    public function settings(string $page = 'overview')
    {
        // PMS now exposes one consolidated Settings workspace. Keep legacy route
        // signatures valid, but do not re-expose the retired multi-page settings UI.
        return $this->renderWorkspace('settings-overview');
    }

    /**
     * Backward-compatible endpoint for old route aliases and extensions.
     * New first-party routes call the page-specific actions above.
     */
    public function workspace(string $section = 'overview')
    {
        if ($section === 'appraisals' || $section === 'quarterly') {
            $section = 'reviews';
        } elseif ($section === 'outcomes') {
            $section = 'workbench';
        } elseif ($section === 'settings') {
            $section = 'settings-overview';
        }

        return $this->renderWorkspace($section);
    }

    private function renderWorkspace(string $section, int $pathId = 0, string $pathKind = '')
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $allowed = array(
            'overview', 'objectives', 'team', 'reviews', 'workbench',
            'employee', 'appraisal-detail', 'reviewer-task', 'workbench-detail',
            'settings-overview', 'settings-appraisal-setup',
            'settings-kra-kpi-rules', 'settings-recommendation-rules',
            'settings-general',
        );
        $section = strtolower(trim($section));
        if (!in_array($section, $allowed, true)) {
            $section = 'overview';
        }

        $permission = new PerformancePermissionService(new PerformanceModel());
        $context = $this->getHrmsContext();
        if (!$permission->canOpenModule($context)) {
            return $this->response->setStatusCode(403)->setBody(
                '<section class="hrms-page-state"><h2>Performance access denied</h2><p>You do not have permission to open this workspace.</p></section>'
            );
        }
        $isAdmin = $permission->isHrOrAdmin($context);
        $isManager = $permission->isManager($context);
        $managerOnly = array('team', 'workbench', 'workbench-detail');
        $isSettings = strpos($section, 'settings-') === 0;
        if ((!$isManager && !$isAdmin && in_array($section, $managerOnly, true))
            || ($isSettings && !$permission->canManageSettings($context))) {
            return $this->response->setStatusCode(403)->setBody(
                '<section class="hrms-page-state"><h2>Performance access denied</h2><p>You do not have permission to open this workspace.</p></section>'
            );
        }

        $detailId = $pathId > 0 ? $pathId : (int) $this->request->getGet('id');
        $detailKind = $pathKind !== '' ? strtolower(trim($pathKind)) : strtolower(trim((string) $this->request->getGet('kind')));
        $employeeId = $section === 'employee' ? $detailId : (int) $this->request->getGet('employee_id');

        if ($section === 'employee' && ($employeeId <= 0 || !$permission->canViewEmployee($context, $employeeId))) {
            return $this->detailAccessDenied();
        }
        if ($section === 'appraisal-detail') {
            $review = $detailId > 0 ? (new PerformanceModel())->getReview(\App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? ''), $detailId) : array();
            if (empty($review) || !$permission->canViewEmployee($context, (int) ($review['employee_id'] ?? 0))) {
                return $this->detailAccessDenied();
            }
        }
        if ($section === 'reviewer-task') {
            $task = $detailId > 0 ? (new PerformanceModel())->getAppraisalReviewerAssignment(
                \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? ''), $detailId
            ) : array();
            // Reviewer-only access. HR or manager status alone must not grant
            // visibility of another person's confidential review questionnaire.
            $actorId = (int)($context['hrms_user_id'] ?? 0);
            if ($actorId <= 0 || empty($task) || (int)($task['reviewer_employee_id'] ?? 0) !== $actorId
                || (int)($task['employee_id'] ?? 0) === $actorId
                || !in_array((string)($task['status'] ?? ''), array('pending','clarification_requested','submitted'), true)) {
                return $this->detailAccessDenied();
            }
        }
        if ($section === 'workbench-detail') {
            if ($detailId <= 0 || !in_array($detailKind, array('recommendation', 'outcome'), true)) {
                return $this->detailAccessDenied();
            }
            $model = new PerformanceModel();
            $rows = $detailKind === 'recommendation'
                ? $model->listRecommendations(\App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? ''))
                : $model->listOutcomes(\App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? ''));
            $item = array();
            foreach ($rows as $row) {
                if ((int) ($row['id'] ?? 0) === $detailId) { $item = $row; break; }
            }
            if (empty($item) || !$permission->canViewEmployee($context, (int) ($item['employee_id'] ?? 0))) {
                return $this->detailAccessDenied();
            }
        }

        $settingsPage = $isSettings ? substr($section, strlen('settings-')) : '';
        $initialSection = $isSettings ? 'settings' : $section;
        $viewMap = array(
            'overview' => 'performance/overview',
            'objectives' => 'performance/kras_kpis',
            'team' => 'performance/team_performance',
            'employee' => 'performance/employee_performance',
            'reviews' => 'performance/appraisals',
            'appraisal-detail' => 'performance/appraisal_detail',
            'reviewer-task' => 'performance/reviewer_task',
            'workbench' => 'performance/workbench',
            'workbench-detail' => 'performance/workbench_detail',
            'settings-overview' => 'performance/settings/overview',
            'settings-appraisal-setup' => 'performance/settings/appraisal_setup',
            'settings-kra-kpi-rules' => 'performance/settings/kra_kpi_rules',
            'settings-recommendation-rules' => 'performance/settings/recommendation_rules',
            'settings-general' => 'performance/settings/general',
        );

        $viewData = $this->getHrmsBaseViewData(array(
            'page_title' => 'Performance',
            'active_page' => $isSettings ? 'performance-settings' : 'performance-' . $section,
            'module_key' => 'performance',
            'performance_initial_section' => $initialSection,
            'performance_settings_page' => $settingsPage,
            'performance_employee_id' => $employeeId,
            'performance_detail_id' => $detailId,
            'performance_detail_kind' => $detailKind,
            'performance_demo_only' => false,
            'performance_api_base' => site_url('hrms/admin/performance'),
        ));

        return $this->renderHrmsPartial($viewMap[$section], $viewData);
    }

    private function detailAccessDenied()
    {
        return $this->response->setStatusCode(403)->setBody(
            '<section class="hrms-page-state"><h2>Performance access denied</h2><p>This detail is unavailable or outside your authorized scope.</p></section>'
        );
    }
}
