<?php

namespace App\Controllers\ProjectManagement;

/**
 * Project Management shell controller.
 *
 * Page partials are loaded through project-management/page/{slug}.
 * The full shell renders dashboard immediately, so the dashboard does not
 * depend on AJAX to appear on first load.
 *
 * PHP 7.4 compatible.
 */
class ProjectManagementController extends ProjectManagementBaseController
{
    public function index()
    {
        return $this->renderProjectManagementShell($this->getProjectManagementLandingPage());
    }

    public function admin()
    {
        return $this->renderProjectManagementShell($this->getProjectManagementLandingPage());
    }

    public function page($page = 'dashboard')
    {
        return $this->renderProjectManagementPage($page);
    }

    public function project($projectId = null)
    {
        $login = $this->requireProjectManagementLogin();
        if ($login !== true) {
            return $login;
        }

        $permissionError = $this->requireAnyProjectManagementPermission(array(
            'project_management.projects.view',
            'project_management.access',
            'erp.access',
        ));
        if ($permissionError) {
            return $permissionError;
        }

        $id = is_numeric($projectId) ? (int) $projectId : 0;
        if ($id <= 0) {
            return $this->projectManagementHtmlError('Project id is required.', 400);
        }

        $data = $this->getProjectManagementShellData('projects', array(
            'pageTitle' => 'Project Details',
            'projectId' => $id,
        ));
        $data['initialContent'] = view($this->pmPagesFolder . '/project-detail', $data);

        return view($this->pmViewFolder . '/index', $data);
    }

    public function asset($type = 'css')
    {
        $type = strtolower(trim((string) $type));

        if ($type === 'css') {
            return $this->serveProjectManagementAsset('css/project-management.css', 'text/css; charset=UTF-8');
        }

        if ($type === 'js') {
            return $this->serveProjectManagementAsset('js/project-management.js', 'application/javascript; charset=UTF-8');
        }

        return $this->response
            ->setStatusCode(404)
            ->setHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->setBody('Project Management asset type not found.');
    }
}

