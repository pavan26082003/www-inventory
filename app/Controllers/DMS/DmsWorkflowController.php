<?php

namespace App\Controllers\Dms;

use App\Models\Dms\DmsWorkflowModel;

/**
 * Workflow controller for DMS workflow pages.
 *
 * Handles Approvals, Workflows and Version Control.
 * Approval/e-sign evidence helpers are held in controllers/base-controller, not Services.
 * PHP 7.4.33 compatible.
 */
class DmsWorkflowController extends DmsBaseController
{
    /** @var DmsWorkflowModel */
    protected $workflowModel;

    protected function workflowModel()
    {
        if (!$this->workflowModel) {
            $this->workflowModel = new DmsWorkflowModel();
        }
        return $this->workflowModel;
    }

    public function approvals()
    {
        return $this->renderWorkflowPage('approvals', 'approvals', 'Approvals');
    }

    public function workflows()
    {
        return $this->renderWorkflowPage('workflows', 'workflows', 'Workflows');
    }
public function versions()
    {
        return $this->renderWorkflowPage('versions', 'versions', 'Version Control');
    }

    public function approvalsData()
    {
        return $this->workflowData('approvals');
    }

    public function workflowsData()
    {
        return $this->workflowData('workflows');
    }
public function versionsData()
    {
        return $this->workflowData('versions');
    }

    public function approvalsStats()
    {
        return $this->workflowStats('approvals');
    }

    public function workflowsStats()
    {
        return $this->workflowStats('workflows');
    }
public function versionsStats()
    {
        return $this->workflowStats('versions');
    }

    protected function renderWorkflowPage($pageSlug, $viewSlug, $title)
    {
        $denied = $this->requireDmsPageAccess($pageSlug);
        if ($denied !== null) { return $denied; }
        $pageData = $this->workflowModel()->getPageData($pageSlug, $this->collectWorkflowFilters());
        $viewData = array(
            'page_slug' => $pageSlug,
            'page_title' => $title,
            'module_group' => 'Workflow',
            'workflow_page_data' => $pageData,
        );
        $viewData['demo'] = $this->dmsUiDataService()->mergeControllerPageData(
            $this->contextualDemoData(),
            $viewData,
            $this->userContext()
        );
        return $this->renderPagePartial('dms/pages/' . $viewSlug, $viewData);
    }

    protected function workflowData($pageSlug)
    {
        $denied = $this->requireDmsPageAccess($pageSlug);
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () use ($pageSlug) {
            $data = $this->workflowModel()->getPageData($pageSlug, $this->collectWorkflowFilters());
            $viewData = array('page_slug' => $pageSlug, 'workflow_page_data' => $data);
            $merged = $this->dmsUiDataService()->mergeControllerPageData($this->contextualDemoData(), $viewData, $this->userContext());
            if ($pageSlug === 'approvals') { $data['approvals'] = $merged['approvals'] ?? array(); }
            if ($pageSlug === 'workflows') { $data['workflows'] = $merged['workflows'] ?? array(); }
            if ($pageSlug === 'versions') { $data['versions'] = $merged['versions'] ?? array(); }
            return $this->jsonSuccess($data, 200, 'Workflow data loaded.');
        });
    }

    protected function workflowStats($pageSlug)
    {
        $denied = $this->requireDmsPageAccess($pageSlug);
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () use ($pageSlug) {
            $stats = $this->workflowModel()->getStatsOnly($pageSlug, $this->collectWorkflowFilters());
            return $this->jsonSuccess($stats, 200, 'Workflow stats loaded.');
        });
    }

    protected function collectWorkflowFilters()
    {
        return array(
            'search' => trim((string) $this->request->getGet('search')),
            'module' => trim((string) $this->request->getGet('module')),
            'status' => trim((string) $this->request->getGet('status')),
            'document_type' => trim((string) $this->request->getGet('document_type')),
            'from_date' => trim((string) $this->request->getGet('from_date')),
            'to_date' => trim((string) $this->request->getGet('to_date')),
            'user_id' => (int) ($this->userContext()['user_id'] ?? 0),
            'brand_id' => (int) ($this->userContext()['brand_id'] ?? 0),
            'branch_id' => (int) ($this->userContext()['branch_id'] ?? 0),
            'department_id' => (int) ($this->userContext()['department_id'] ?? 0),
            'actor_role' => (string) ($this->userContext()['role_key'] ?? 'employee'),
            'actor_is_admin' => !empty($this->userContext()['is_admin']) ? 1 : 0,
            'department_name' => (string) ($this->userContext()['department_name'] ?? ''),
            'actor_email' => (string) ($this->userContext()['email'] ?? ''),
            'role_keys' => (array) ($this->userContext()['role_keys'] ?? array()),
            'module_codes' => (array) ($this->userContext()['module_codes'] ?? $this->userContext()['allowed_modules'] ?? array()),
            'team_ids' => (array) ($this->userContext()['team_ids'] ?? array()),
            'team_names' => (array) ($this->userContext()['team_names'] ?? array()),
            'strict_actor_scope' => 1,
        );
    }
}
