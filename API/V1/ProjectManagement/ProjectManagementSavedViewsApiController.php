<?php

namespace Api\V1\ProjectManagement;

use App\Controllers\ProjectManagement\ProjectManagementBaseController;
use App\Models\ProjectManagement\ProjectManagementSavedViewModel;

/** Phase 14H personal Saved Views API. PHP 7.4 compatible. */
class ProjectManagementSavedViewsApiController extends ProjectManagementBaseController
{
    /** @var ProjectManagementSavedViewModel|null */
    protected $savedViewModel = null;

    public function index()
    {
        return $this->withSavedViews(function (ProjectManagementSavedViewModel $model, array $context) {
            $pageKey = trim((string) ($this->request->getGet('page_key') ?? ''));
            return $this->projectManagementJsonSuccess(array('views'=>$model->listViews($context, $pageKey)), 'Saved views loaded.');
        });
    }

    public function create()
    {
        return $this->withSavedViews(function (ProjectManagementSavedViewModel $model, array $context) {
            return $this->resultResponse($model->createView($context, $this->inputData()));
        });
    }

    public function update($id = null)
    {
        return $this->withSavedViews(function (ProjectManagementSavedViewModel $model, array $context) use ($id) {
            $viewId = is_numeric($id) ? (int) $id : 0;
            if ($viewId <= 0) return $this->projectManagementJsonError('Saved view id is required.', 400);
            return $this->resultResponse($model->updateView($context, $viewId, $this->inputData()));
        });
    }

    public function delete($id = null)
    {
        return $this->withSavedViews(function (ProjectManagementSavedViewModel $model, array $context) use ($id) {
            $viewId = is_numeric($id) ? (int) $id : 0;
            if ($viewId <= 0) return $this->projectManagementJsonError('Saved view id is required.', 400);
            return $this->resultResponse($model->deleteView($context, $viewId));
        });
    }

    public function setDefault($id = null)
    {
        return $this->withSavedViews(function (ProjectManagementSavedViewModel $model, array $context) use ($id) {
            $viewId = is_numeric($id) ? (int) $id : 0;
            if ($viewId <= 0) return $this->projectManagementJsonError('Saved view id is required.', 400);
            return $this->resultResponse($model->setDefault($context, $viewId));
        });
    }

    private function withSavedViews(callable $callback)
    {
        $loginError = $this->requireProjectManagementAjaxLogin();
        if ($loginError) return $loginError;
        try {
            return $callback($this->modelService(), $this->getProjectManagementContext());
        } catch (\RuntimeException $e) {
            return $this->projectManagementRuntimeExceptionResponse(
                $e,
                'PMS Saved Views database request failed. Verify the current incremental Saved Views patch and application logs.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'PMS Saved Views API failed: ' . $e->getMessage());
            return $this->projectManagementJsonError('Unable to process Saved Views.', 500, (defined('ENVIRONMENT') && ENVIRONMENT === 'development') ? array('error'=>$e->getMessage()) : array());
        }
    }

    private function resultResponse(array $result)
    {
        return $this->projectManagementResultResponse($result);
    }

    private function modelService(): ProjectManagementSavedViewModel
    {
        if ($this->savedViewModel instanceof ProjectManagementSavedViewModel) return $this->savedViewModel;
        $this->savedViewModel = new ProjectManagementSavedViewModel();
        return $this->savedViewModel;
    }
}
