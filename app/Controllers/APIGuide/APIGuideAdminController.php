<?php

namespace App\Controllers\APIGuide;

use App\Services\APIGuide\APIGuideNotificationService;

/**
 * Manage Catalogue and Roles pages render the shell only.
 * Catalogue and role records are loaded by the API controllers.
 * PHP 7.4.33 compatible.
 */
class APIGuideAdminController extends APIGuideBaseController
{
    public function index()
    {
        $access = $this->requireEditorAccess();

        if ($access !== true) {
            return $access;
        }

        return view(
            'APIGuide/index',
            $this->baseViewData(array(
                    'pageType' => 'admin-catalog',
                    'pageTitle' => 'Manage API Catalogue',
                'adminModules' => array(),
                'adminCatalogUrl' => site_url('api-guide/api/admin/catalog'),
            ))
        );
    }

    public function newModule()
    {
        if (!$this->accessService->canCreateSoftware($this->getAPIGuideContext())) {
            return $this->renderAccessDenied(
                'Add software access denied',
                'You do not have permission to add API Guide software.'
            );
        }

        return view(
            'APIGuide/index',
            $this->baseViewData(array(
                    'pageType' => 'admin-module-form',
                'pageTitle' => 'Add Software',
                    'editModule' => array(),
                'formAction' => site_url('api-guide/admin/module/create'),
            ))
        );
    }

    public function editModule($id)
    {
        return $this->renderAccessDenied(
            'Edit Software disabled',
            'Software metadata editing is no longer available from Manage Catalogue.'
        );
    }

    public function updateModule($id)
    {
        return $this->renderAccessDenied(
            'Edit Software disabled',
            'Software metadata editing is no longer available from Manage Catalogue.'
        );
    }

    public function newGroup($moduleId = 0)
    {
        $moduleId = (int) $moduleId;
        $access = $this->requireSoftwareManagePermission(
            'manage_catalogue',
            $moduleId,
            'Add module access denied',
            'You do not have permission to add modules under this software.'
        );

        if ($access !== true) {
            return $access;
        }

        return $this->adminFormShell(
            'admin-group-form',
            'Add Module',
            site_url('api-guide/api/admin/catalog/group-form/' . $moduleId)
        );
    }

    public function newEndpoint($moduleId = 0, $groupId = 0)
    {
        $moduleId = (int) $moduleId;
        $groupId = (int) $groupId;
        $access = $this->requireSoftwareManagePermission(
            'add_api',
            $moduleId,
            'Add API documentation access denied',
            'You do not have permission to add API documentation for this software.'
        );

        if ($access !== true) {
            return $access;
        }

        $url = site_url(
            'api-guide/api/admin/catalog/endpoint-form/' . $moduleId . '/' . $groupId
        );

        return $this->adminFormShell('admin-endpoint-form', 'Add API', $url);
    }

    public function editEndpoint($id)
    {
        $access = $this->requireEditorAccess();

        if ($access !== true) {
            return $access;
        }

        return $this->adminFormShell(
            'admin-endpoint-edit',
            'Edit API',
            site_url('api-guide/api/admin/catalog/endpoint/' . (int) $id . '/edit')
        );
    }

    public function importModule($moduleId)
    {
        $moduleId = (int) $moduleId;
        $access = $this->requireSoftwareManagePermission(
            'import_api',
            $moduleId,
            'Import access denied',
            'You do not have permission to import API documentation for this software.'
        );

        if ($access !== true) {
            return $access;
        }

        return $this->adminFormShell(
            'admin-import',
            'Import APIs',
            site_url('api-guide/api/admin/catalog/import/' . $moduleId)
        );
    }

    public function rolesPermissions()
    {
        $access = $this->requireAdminAccess('manage_roles_permissions');

        if ($access !== true) {
            return $access;
        }

        return view(
            'APIGuide/index',
            $this->baseViewData(array(
                    'pageType' => 'roles-permissions',
                    'pageTitle' => 'Roles & Permissions',
                'apiGuideUsers' => array(),
                'rolesAwaitingApi' => true,
                'rolesDataUrl' => site_url('api-guide/api/admin/roles'),
            ))
        );
    }

    public function markNotificationsRead()
    {
        $access = $this->requireRealAdmin();

        if ($access !== true) {
            return $access;
        }

        (new APIGuideNotificationService())->markAllRead($this->getAPIGuideContext());

        return redirect()->back();
    }

    public function openNotification($auditId)
    {
        $access = $this->requireRealAdmin();

        if ($access !== true) {
            return $access;
        }

        $context = $this->getAPIGuideContext();
        $service = new APIGuideNotificationService();
        $event = $service->visibleEvent($context, (int) $auditId);

        if (empty($event)) {
            return redirect()->to(site_url('api-guide/history'));
        }

        $service->markRead(
            (int) ($context['api_guide_user_id'] ?? 0),
            (int) $auditId
        );

        $target = (string) ($event['href'] ?? '');
        if ($target === '') {
            $target = site_url('api-guide/history');
        }

        return redirect()->to($target);
    }

    protected function adminFormShell($pageType, $title, $url)
    {
        return view(
            'APIGuide/index',
            $this->baseViewData(array(
                'pageType' => $pageType,
                'pageTitle' => $title,
                'adminFormUrl' => $url,
            ))
        );
    }
}
