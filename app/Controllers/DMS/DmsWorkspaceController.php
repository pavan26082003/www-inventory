<?php

namespace App\Controllers\Dms;

use App\Models\Dms\DmsWorkspaceModel;
use App\Models\Dms\DmsWorkflowModel;
use App\Models\Dms\DmsGovernanceModel;

/**
 * Workspace controller for DMS workspace pages.
 *
 * Handles these 5 sidebar modules without changing the UI:
 * Dashboard, Document Library, My Documents, Upload Center, Folders & Categories.
 * Service-style logic remains inside controller/base-controller helpers; no Services folder is used.
 * PHP 7.4.33 compatible.
 */
class DmsWorkspaceController extends DmsBaseController
{
    /** @var DmsWorkspaceModel */
    protected $workspaceModel;

    protected function workspaceModel()
    {
        if (!$this->workspaceModel) {
            $this->workspaceModel = new DmsWorkspaceModel();
        }
        return $this->workspaceModel;
    }

    public function dashboard()
    {
        return $this->renderWorkspacePage('dashboard', 'dashboard', 'Dashboard');
    }

    public function documentLibrary()
    {
        return $this->renderWorkspacePage('document-library', 'document_library', 'Document Library');
    }

    public function confidentialVault()
    {
        return $this->renderWorkspacePage('confidential-vault', 'confidential_vault', 'Confidential Vault');
    }

    public function myDocuments()
    {
        return $this->renderWorkspacePage('my-documents', 'my_documents', 'My Documents');
    }

    public function uploadCenter()
    {
        return $this->renderWorkspacePage('upload-center', 'upload_center', 'Upload Center');
    }

    public function foldersCategories()
    {
        return $this->renderWorkspacePage('folders-categories', 'folders_categories', 'Folders & Categories');
    }

    public function dashboardData()
    {
        return $this->workspaceData('dashboard');
    }

    public function documentLibraryData()
    {
        return $this->workspaceData('document-library');
    }

    public function myDocumentsData()
    {
        return $this->workspaceData('my-documents');
    }

    public function uploadCenterData()
    {
        return $this->workspaceData('upload-center');
    }

    public function foldersCategoriesData()
    {
        return $this->workspaceData('folders-categories');
    }

    public function dashboardStats()
    {
        return $this->workspaceStats('dashboard');
    }

    public function documentLibraryStats()
    {
        return $this->workspaceStats('document-library');
    }

    public function myDocumentsStats()
    {
        return $this->workspaceStats('my-documents');
    }

    public function uploadCenterStats()
    {
        return $this->workspaceStats('upload-center');
    }

    public function foldersCategoriesStats()
    {
        return $this->workspaceStats('folders-categories');
    }

    protected function renderWorkspacePage($pageSlug, $viewSlug, $title)
    {
        $denied = $this->requireDmsPageAccess($pageSlug);
        if ($denied !== null) { return $denied; }
        $filters = $this->collectWorkspaceFilters();
        $pageData = $this->workspaceModel()->getPageData($pageSlug, $filters);
        $viewData = array(
            'page_slug' => $pageSlug,
            'page_title' => $title,
            'module_group' => 'Workspace',
            'workspace_page_data' => $pageData,
        );
        if ($pageSlug === 'dashboard') {
            // Dashboard uses the same actor-scoped workflow and sharing data as
            // their dedicated pages. This prevents zero/placeholder cards and
            // avoids a separate global admin dashboard query.
            $viewData['workflow_page_data'] = (new DmsWorkflowModel())->getPageData('approvals', $filters);
            $viewData['governance_page_data'] = (new DmsGovernanceModel())->getPageData('shared-documents', $filters);
        }
        $viewData['demo'] = $this->dmsUiDataService()->mergeControllerPageData(
            $this->contextualDemoData(),
            $viewData,
            $this->userContext()
        );
        return $this->renderPagePartial('dms/pages/' . $viewSlug, $viewData);
    }

    protected function workspaceData($pageSlug)
    {
        $denied = $this->requireDmsPageAccess($pageSlug);
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () use ($pageSlug) {
            $filters = $this->collectWorkspaceFilters();
            $data = $this->workspaceModel()->getPageData($pageSlug, $filters);
            $viewData = array('page_slug' => $pageSlug, 'workspace_page_data' => $data);
            if ($pageSlug === 'dashboard') {
                $viewData['workflow_page_data'] = (new DmsWorkflowModel())->getPageData('approvals', $filters);
                $viewData['governance_page_data'] = (new DmsGovernanceModel())->getPageData('shared-documents', $filters);
            }
            $merged = $this->dmsUiDataService()->mergeControllerPageData($this->contextualDemoData(), $viewData, $this->userContext());
            $data['documents'] = $merged['documents'];
            $data['folders'] = $merged['folders'];
            $data['categories'] = $merged['categories'];
            $data['activity'] = $merged['activity_feed'];
            $data['stats'] = $merged['stats'];
            return $this->jsonSuccess($data, 200, 'Workspace data loaded.');
        });
    }

    protected function workspaceStats($pageSlug)
    {
        $denied = $this->requireDmsPageAccess($pageSlug);
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () use ($pageSlug) {
            $stats = $this->workspaceModel()->getStatsOnly($pageSlug, $this->collectWorkspaceFilters());
            return $this->jsonSuccess($stats, 200, 'Workspace stats loaded.');
        });
    }

    protected function collectWorkspaceFilters()
    {
        $ctx = $this->userContext();
        return array(
            'search' => trim((string) $this->request->getGet('search')),
            'module' => trim((string) $this->request->getGet('module')),
            'department' => trim((string) $this->request->getGet('department')),
            'status' => trim((string) $this->request->getGet('status')),
            'document_type' => trim((string) $this->request->getGet('document_type')),
            'confidentiality' => trim((string) $this->request->getGet('confidentiality')),
            'folder' => trim((string) $this->request->getGet('folder')),
            'document_scope' => trim((string) $this->request->getGet('document_scope')),
            'lifecycle_status' => trim((string) $this->request->getGet('lifecycle_status')),
            'security_level' => trim((string) $this->request->getGet('security_level')),
            'retention_status' => trim((string) $this->request->getGet('retention_status')),
            'company_document_type' => trim((string) $this->request->getGet('company_document_type')),
            'company_document_category' => trim((string) $this->request->getGet('company_document_category')),
            'compliance_area' => trim((string) $this->request->getGet('compliance_area')),
            'renewal_status' => trim((string) $this->request->getGet('renewal_status')),
            'ocr_status' => trim((string) $this->request->getGet('ocr_status')),
            'ai_metadata_status' => trim((string) $this->request->getGet('ai_metadata_status')),
            'from_date' => trim((string) $this->request->getGet('from_date')),
            'to_date' => trim((string) $this->request->getGet('to_date')),
            // Security scope is always server-derived. Request parameters cannot impersonate another user/tenant.
            'user_id' => (int) ($ctx['user_id'] ?? 0),
            'brand_id' => (int) ($ctx['brand_id'] ?? 0),
            'branch_id' => (int) ($ctx['branch_id'] ?? 0),
            'department_id' => (int) ($ctx['department_id'] ?? 0),
            'department_name' => (string) ($ctx['department_name'] ?? ''),
            'actor_email' => (string) ($ctx['email'] ?? ''),
            'actor_role' => (string) ($ctx['role_key'] ?? 'employee'),
            'actor_is_admin' => !empty($ctx['is_admin']) ? 1 : 0,
            'role_keys' => (array) ($ctx['role_keys'] ?? array()),
            'module_codes' => (array) ($ctx['module_codes'] ?? $ctx['allowed_modules'] ?? array()),
            'team_ids' => (array) ($ctx['team_ids'] ?? array()),
            'team_names' => (array) ($ctx['team_names'] ?? array()),
            'strict_actor_scope' => 1,
        );
    }
}
