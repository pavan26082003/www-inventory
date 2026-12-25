<?php

namespace App\Controllers\Dms;

use App\Models\Dms\DmsGovernanceModel;
use App\Models\Dms\DmsWorkspaceModel;
use App\Models\Dms\DmsWorkflowModel;

/**
 * Permission-scoped DMS dashboard compatibility endpoints.
 *
 * All dashboard routes use the same document query, workflow scope and share
 * scope as the main DMS pages. No global/demo dashboard data is injected for
 * administrators or employees.
 * PHP 7.4 compatible.
 */
class DashboardController extends DmsBaseController
{
    public function index()
    {
        $denied = $this->requireDmsPageAccess('dashboard');
        if ($denied !== null) { return $denied; }

        $filters = $this->actorFilters();
        $viewData = array(
            'page_slug' => 'dashboard',
            'page_title' => 'Dashboard',
            'module_group' => 'Workspace',
            'workspace_page_data' => (new DmsWorkspaceModel())->getPageData('dashboard', $filters),
            'workflow_page_data' => (new DmsWorkflowModel())->getPageData('approvals', $filters),
            'governance_page_data' => (new DmsGovernanceModel())->getPageData('shared-documents', $filters),
        );
        $viewData['demo'] = $this->dmsUiDataService()->mergeControllerPageData(
            $this->contextualDemoData(),
            $viewData,
            $this->userContext()
        );
        return $this->renderPagePartial('dms/pages/dashboard', $viewData);
    }

    public function data()
    {
        $denied = $this->requireDmsPageAccess('dashboard');
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () {
            return $this->jsonSuccess($this->dashboardPayload(), 200, 'Dashboard data loaded.');
        });
    }

    public function stats()
    {
        $denied = $this->requireDmsPageAccess('dashboard');
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () {
            return $this->jsonSuccess((array) ($this->dashboardPayload()['stats'] ?? array()));
        });
    }

    public function missingRadar()
    {
        $denied = $this->requireDmsPageAccess('dashboard');
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () {
            return $this->jsonSuccess((array) ($this->dashboardPayload()['radar'] ?? array()));
        });
    }

    public function recentDocuments()
    {
        $denied = $this->requireDmsPageAccess('dashboard');
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () {
            $limit = max(1, min(50, (int) ($this->request->getGet('limit') ?: 10)));
            $rows = (new DmsWorkspaceModel())->getDocuments($this->actorFilters(), $limit);
            return $this->jsonSuccess($rows);
        });
    }

    public function pendingActions()
    {
        $denied = $this->requireDmsPageAccess('dashboard');
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () {
            return $this->jsonSuccess((array) ($this->dashboardPayload()['pending'] ?? array()));
        });
    }

    public function completenessScores()
    {
        $denied = $this->requireDmsPageAccess('dashboard');
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () {
            return $this->jsonSuccess((array) ($this->dashboardPayload()['completeness'] ?? array()));
        });
    }

    public function recentActivity()
    {
        $denied = $this->requireDmsPageAccess('dashboard');
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () {
            $limit = max(1, min(50, (int) ($this->request->getGet('limit') ?: 15)));
            $activity = (array) ($this->dashboardPayload()['activity'] ?? array());
            return $this->jsonSuccess(array_slice($activity, 0, $limit));
        });
    }

    public function notifications()
    {
        $denied = $this->requireDmsPageAccess('dashboard');
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () {
            return $this->jsonSuccess($this->getNotifications($this->userContext(), 20));
        });
    }

    protected function dashboardPayload()
    {
        $filters = $this->actorFilters();
        $workspace = (new DmsWorkspaceModel())->getPageData('dashboard', $filters);
        $workflow = (new DmsWorkflowModel())->getPageData('approvals', $filters);
        $governance = (new DmsGovernanceModel())->getPageData('shared-documents', $filters);
        $documents = (array) ($workspace['documents'] ?? array());

        return array(
            'stats' => (array) ($workspace['stats'] ?? array()),
            'radar' => (array) ($workspace['missing_radar'] ?? array()),
            'recent' => array_slice((array) ($workspace['recent_documents'] ?? $documents), 0, 10),
            'pending' => array(
                'approvals' => (array) ($workflow['approvals'] ?? array()),
                'esign_requests' => (array) ($workflow['esign_requests'] ?? array()),
                'stats' => (array) ($workflow['stats'] ?? array()),
            ),
            'completeness' => (array) ($workspace['completeness'] ?? array()),
            'activity' => (array) ($workspace['activity'] ?? array()),
            'shares' => (array) ($governance['shares'] ?? array()),
            'metadata_review' => array(),
            'ai_confidence' => array(),
            'smart_actions' => array(),
            'health' => array('status' => 'database_scoped'),
            'storage' => $this->storageSummary($documents),
        );
    }

    protected function storageSummary(array $documents)
    {
        $bytes = 0;
        foreach ($documents as $document) {
            $value = $document['file_size_bytes'] ?? $document['file_size'] ?? 0;
            if (is_numeric($value)) {
                $bytes += (int) $value;
                continue;
            }
            if (preg_match('/([0-9.]+)\s*(B|KB|MB|GB|TB)?/i', (string) $value, $match)) {
                $unit = strtoupper((string) ($match[2] ?? 'B'));
                $powers = array('B' => 0, 'KB' => 1, 'MB' => 2, 'GB' => 3, 'TB' => 4);
                $bytes += (int) round((float) $match[1] * pow(1024, (int) ($powers[$unit] ?? 0)));
            }
        }
        return array('document_count' => count($documents), 'visible_bytes' => $bytes);
    }

    protected function actorFilters()
    {
        $ctx = $this->userContext();
        return array(
            'user_id' => (int) ($ctx['user_id'] ?? 0),
            'brand_id' => (int) ($ctx['brand_id'] ?? 0),
            'branch_id' => (int) ($ctx['branch_id'] ?? 0),
            'department_id' => (int) ($ctx['department_id'] ?? 0),
            'department_name' => (string) ($ctx['department_name'] ?? ''),
            'actor_email' => (string) ($ctx['email'] ?? ''),
            'actor_role' => (string) ($ctx['role_key'] ?? 'employee'),
            'actor_is_admin' => !empty($ctx['is_admin']) ? 1 : 0,
            'role_key' => (string) ($ctx['role_key'] ?? 'employee'),
            'email' => (string) ($ctx['email'] ?? ''),
            'permissions' => is_array($ctx['permissions'] ?? null) ? $ctx['permissions'] : array(),
            'is_admin' => !empty($ctx['is_admin']) ? 1 : 0,
            'module_codes' => (array) ($ctx['module_codes'] ?? $ctx['allowed_modules'] ?? array()),
            'team_ids' => (array) ($ctx['team_ids'] ?? array()),
            'team_names' => (array) ($ctx['team_names'] ?? array()),
            'role_keys' => (array) ($ctx['role_keys'] ?? array()),
            'strict_actor_scope' => 1,
        );
    }
}
