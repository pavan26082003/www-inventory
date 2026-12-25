<?php

namespace Api\V1\ProjectManagement;

use App\Controllers\ProjectManagement\ProjectManagementBaseController;
use App\Models\ProjectManagement\ProjectManagementCalendarModel;

/** Phase 14I unified PMS Calendar API. PHP 7.4 compatible. */
class ProjectManagementCalendarApiController extends ProjectManagementBaseController
{
    /** @var ProjectManagementCalendarModel|null */
    protected $calendarModel = null;

    public function index()
    {
        $loginError = $this->requireProjectManagementAjaxLogin();
        if ($loginError) return $loginError;

        try {
            $context = $this->getProjectManagementContext();
            $filters = array(
                'start' => trim((string) ($this->request->getGet('start') ?? '')),
                'end' => trim((string) ($this->request->getGet('end') ?? '')),
                'project_id' => (int) ($this->request->getGet('project_id') ?? 0),
                'types' => trim((string) ($this->request->getGet('types') ?? '')),
                'scope' => trim((string) ($this->request->getGet('scope') ?? 'all')),
                'owner_user_id' => (int) ($this->request->getGet('owner_user_id') ?? 0),
                'team_id' => (int) ($this->request->getGet('team_id') ?? 0),
                'status' => trim((string) ($this->request->getGet('status') ?? '')),
                'priority' => trim((string) ($this->request->getGet('priority') ?? '')),
                'kind_group' => trim((string) ($this->request->getGet('kind_group') ?? '')),
            );
            return $this->projectManagementJsonSuccess($this->modelService()->calendar($context, $filters), 'PMS calendar loaded.');
        } catch (\RuntimeException $e) {
            return $this->projectManagementRuntimeExceptionResponse($e);
        } catch (\Throwable $e) {
            log_message('error', 'PMS Calendar API failed: ' . $e->getMessage());
            return $this->projectManagementJsonError('Unable to load the Project Management calendar.', 500, (defined('ENVIRONMENT') && ENVIRONMENT === 'development') ? array('error' => $e->getMessage()) : array());
        }
    }

    private function modelService(): ProjectManagementCalendarModel
    {
        if ($this->calendarModel instanceof ProjectManagementCalendarModel) return $this->calendarModel;
        $this->calendarModel = new ProjectManagementCalendarModel();
        return $this->calendarModel;
    }
}
