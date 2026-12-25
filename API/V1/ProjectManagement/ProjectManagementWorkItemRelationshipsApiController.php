<?php

namespace Api\V1\ProjectManagement;

use App\Controllers\ProjectManagement\ProjectManagementBaseController;
use App\Models\ProjectManagement\ProjectManagementWorkItemRelationshipModel;

/** Phase 14F Work Item Relationships API. PHP 7.4 compatible. */
class ProjectManagementWorkItemRelationshipsApiController extends ProjectManagementBaseController
{
    /** @var ProjectManagementWorkItemRelationshipModel|null */
    protected $relationshipModel = null;

    public function index($workItemId = null)
    {
        return $this->withRelationships(function (ProjectManagementWorkItemRelationshipModel $model, array $context) use ($workItemId) {
            $id = is_numeric($workItemId) ? (int) $workItemId : 0;
            if ($id <= 0) return $this->projectManagementJsonError('Work item id is required.', 400);
            return $this->projectManagementJsonSuccess($model->getWorkItemRelationships($context, $id, true), 'Work-item relationships loaded.');
        });
    }

    public function create($workItemId = null)
    {
        return $this->withRelationships(function (ProjectManagementWorkItemRelationshipModel $model, array $context) use ($workItemId) {
            $id = is_numeric($workItemId) ? (int) $workItemId : 0;
            if ($id <= 0) return $this->projectManagementJsonError('Work item id is required.', 400);
            return $this->resultResponse($model->createRelationship($context, $id, $this->inputData()));
        });
    }

    public function remove($workItemId = null, $relationshipId = null)
    {
        return $this->withRelationships(function (ProjectManagementWorkItemRelationshipModel $model, array $context) use ($workItemId, $relationshipId) {
            $id = is_numeric($workItemId) ? (int) $workItemId : 0;
            $relationId = is_numeric($relationshipId) ? (int) $relationshipId : 0;
            if ($id <= 0 || $relationId <= 0) return $this->projectManagementJsonError('Work item id and relationship id are required.', 400);
            return $this->resultResponse($model->removeRelationship($context, $id, $relationId));
        });
    }

    private function withRelationships(callable $callback)
    {
        $loginError = $this->requireProjectManagementAjaxLogin();
        if ($loginError) return $loginError;
        try {
            return $callback($this->modelService(), $this->getProjectManagementContext());
        } catch (\RuntimeException $e) {
            return $this->projectManagementRuntimeExceptionResponse(
                $e,
                'PMS relationship database request failed. Verify the current incremental Work Item Relationships patch and application logs.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'PMS Work Item Relationships API failed: ' . $e->getMessage());
            return $this->projectManagementJsonError('Unable to process work-item relationships.', 500, (defined('ENVIRONMENT') && ENVIRONMENT === 'development') ? array('error'=>$e->getMessage()) : array());
        }
    }

    private function resultResponse(array $result)
    {
        return $this->projectManagementResultResponse($result);
    }

    private function modelService(): ProjectManagementWorkItemRelationshipModel
    {
        if ($this->relationshipModel instanceof ProjectManagementWorkItemRelationshipModel) return $this->relationshipModel;
        $this->relationshipModel = new ProjectManagementWorkItemRelationshipModel();
        return $this->relationshipModel;
    }
}
