<?php

namespace Api\V1\ProjectManagement;

use App\Controllers\ProjectManagement\ProjectManagementBaseController;
use App\Models\ProjectManagement\ProjectManagementTimelineModel;

/** Phase 14J Timeline / Gantt API. PHP 7.4 compatible. */
class ProjectManagementTimelineApiController extends ProjectManagementBaseController
{
    /** @var ProjectManagementTimelineModel|null */
    protected $timelineModel = null;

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
                'owner_user_id' => (int) ($this->request->getGet('owner_user_id') ?? 0),
                'team_id' => (int) ($this->request->getGet('team_id') ?? 0),
                'status' => trim((string) ($this->request->getGet('status') ?? '')),
                'priority' => trim((string) ($this->request->getGet('priority') ?? '')),
                'q' => trim((string) ($this->request->getGet('q') ?? '')),
            );
            return $this->projectManagementJsonSuccess($this->modelService()->timeline($context, $filters), 'PMS timeline loaded.');
        } catch (\RuntimeException $e) {
            return $this->projectManagementRuntimeExceptionResponse($e);
        } catch (\Throwable $e) {
            log_message('error', 'PMS Timeline API failed: ' . $e->getMessage());
            return $this->projectManagementJsonError('Unable to load the Project Management timeline.', 500, (defined('ENVIRONMENT') && ENVIRONMENT === 'development') ? array('error' => $e->getMessage()) : array());
        }
    }

    private function modelService(): ProjectManagementTimelineModel
    {
        if ($this->timelineModel instanceof ProjectManagementTimelineModel) return $this->timelineModel;
        $this->timelineModel = new ProjectManagementTimelineModel();
        return $this->timelineModel;
    }
}
