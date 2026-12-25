<?php

namespace App\Controllers\ProjectManagement;

/**
 * Canonical full-page Work Item workspace.
 *
 * The Work Item API remains authoritative for project membership and
 * object-level access. This controller owns only the authenticated PMS shell
 * and the dedicated page route.
 *
 * PHP 7.4 compatible.
 */
class ProjectManagementWorkItemController extends ProjectManagementBaseController
{
    public function show($workItemId)
    {
        $login = $this->requireProjectManagementLogin();
        if ($login !== true) {
            return $login;
        }

        $permissionError = $this->requireAnyProjectManagementPermission(array(
            'project_management.work_items.view',
        ));
        if ($permissionError) {
            return $permissionError;
        }

        $workItemId = is_numeric($workItemId) ? (int) $workItemId : 0;
        if ($workItemId <= 0) {
            return $this->response->setStatusCode(404)->setBody('Work Item not found.');
        }

        // Keep Work highlighted in the main PMS navigation while rendering a
        // dedicated entity page. Fine-grained Work Item access is revalidated
        // by the existing work-items/{id} API before any record data is shown.
        $data = $this->getProjectManagementShellData('work-items', array(
            'pageTitle' => 'Work Item',
            'workItemId' => $workItemId,
            'isDedicatedWorkItemPage' => true,
        ));
        $data['initialContent'] = view($this->pmPagesFolder . '/work-item-detail', $data);

        return view($this->pmViewFolder . '/index', $data);
    }
}
