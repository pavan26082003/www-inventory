<?php

namespace Api\V1\ProjectManagement;

use App\Controllers\ProjectManagement\ProjectManagementBaseController;
use App\Models\ProjectManagement\ProjectManagementSearchModel;

/** Phase 14H permission-safe Global Search API. PHP 7.4 compatible. */
class ProjectManagementSearchApiController extends ProjectManagementBaseController
{
    /** @var ProjectManagementSearchModel|null */
    protected $searchModel = null;

    public function index()
    {
        $loginError = $this->requireProjectManagementAjaxLogin();
        if ($loginError) return $loginError;
        try {
            $context = $this->getProjectManagementContext();
            $filters = array(
                'q' => trim((string) ($this->request->getGet('q') ?? '')),
                'type' => trim((string) ($this->request->getGet('type') ?? 'all')),
                'page' => max(1, (int) ($this->request->getGet('page') ?? 1)),
                'limit' => max(5, (int) ($this->request->getGet('limit') ?? 12)),
            );
            return $this->projectManagementJsonSuccess($this->modelService()->search($context, $filters), 'PMS global search loaded.');
        } catch (\RuntimeException $e) {
            return $this->projectManagementRuntimeExceptionResponse($e);
        } catch (\Throwable $e) {
            log_message('error', 'PMS Global Search API failed: ' . $e->getMessage());
            return $this->projectManagementJsonError('Unable to search Project Management.', 500, (defined('ENVIRONMENT') && ENVIRONMENT === 'development') ? array('error'=>$e->getMessage()) : array());
        }
    }

    private function modelService(): ProjectManagementSearchModel
    {
        if ($this->searchModel instanceof ProjectManagementSearchModel) return $this->searchModel;
        $this->searchModel = new ProjectManagementSearchModel();
        return $this->searchModel;
    }
}
