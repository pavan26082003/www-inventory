<?php

namespace Api\V1\ProjectManagement;

use App\Controllers\ProjectManagement\ProjectManagementBaseController;
use App\Models\ProjectManagement\ProjectManagementCustomFieldModel;
use App\Models\ProjectManagement\ProjectManagementModel;

/** Phase 14G Custom Fields API. PHP 7.4 compatible. */
class ProjectManagementCustomFieldsApiController extends ProjectManagementBaseController
{
    /** @var ProjectManagementCustomFieldModel|null */
    protected $customFieldModel = null;
    /** @var ProjectManagementModel|null */
    protected $projectModel = null;

    public function index()
    {
        return $this->withCustomFields(function (ProjectManagementCustomFieldModel $model, array $context) {
            $entityType = trim((string) ($this->request->getGet('entity_type') ?? ''));
            $projectId = (int) ($this->request->getGet('project_id') ?? 0);
            $includeArchived = (int) ($this->request->getGet('include_archived') ?? 0) === 1;
            $this->requireDefinitionManagement($context, $projectId);
            return $this->projectManagementJsonSuccess(array(
                'fields'=>$model->listDefinitions($this->brandId($context), $entityType, $projectId, $includeArchived, $projectId > 0),
                'lookup'=>$model->lookupData($this->brandId($context)),
                'scope'=>array('project_id'=>$projectId,'entity_type'=>$entityType),
            ), 'Custom fields loaded.');
        });
    }

    public function context()
    {
        return $this->withCustomFields(function (ProjectManagementCustomFieldModel $model, array $context) {
            $entityType = strtolower(trim((string) ($this->request->getGet('entity_type') ?? '')));
            $entityId = (int) ($this->request->getGet('entity_id') ?? 0);
            $projectId = (int) ($this->request->getGet('project_id') ?? 0);
            $this->requireEntityRead($context, $entityType, $entityId, $projectId);

            if ($entityId > 0 && $projectId > 0) {
                $data = $model->getEntityContext($this->brandId($context), $entityType, $entityId, $projectId);
            } else {
                $data = array(
                    'fields'=>$model->listDefinitions($this->brandId($context), $entityType, $projectId, false, true),
                    'values'=>array(),
                    'lookup'=>$model->lookupData($this->brandId($context)),
                );
            }
            return $this->projectManagementJsonSuccess($data, 'Custom field context loaded.');
        });
    }

    public function create()
    {
        return $this->withCustomFields(function (ProjectManagementCustomFieldModel $model, array $context) {
            $input = $this->inputData();
            $projectId = (int) ($input['project_id'] ?? 0);
            $this->requireDefinitionManagement($context, $projectId);
            return $this->resultResponse($model->createDefinition(
                $this->brandId($context),
                $projectId,
                $input,
                (int) ($context['external_user_id'] ?? 0),
                (string) ($context['display_name'] ?? 'ERP User')
            ));
        });
    }

    public function update($id = null)
    {
        return $this->withCustomFields(function (ProjectManagementCustomFieldModel $model, array $context) use ($id) {
            $fieldId = is_numeric($id) ? (int) $id : 0;
            if ($fieldId <= 0) return $this->projectManagementJsonError('Custom field id is required.', 400);
            $existing = $model->definitionById($this->brandId($context), $fieldId, true);
            if (empty($existing)) return $this->projectManagementJsonError('Custom field not found.', 404);
            $this->requireDefinitionManagement($context, (int) ($existing['project_id'] ?? 0));
            return $this->resultResponse($model->updateDefinition(
                $this->brandId($context),
                $fieldId,
                $this->inputData(),
                (int) ($context['external_user_id'] ?? 0),
                (string) ($context['display_name'] ?? 'ERP User')
            ));
        });
    }

    public function archive($id = null)
    {
        return $this->withCustomFields(function (ProjectManagementCustomFieldModel $model, array $context) use ($id) {
            $fieldId = is_numeric($id) ? (int) $id : 0;
            if ($fieldId <= 0) return $this->projectManagementJsonError('Custom field id is required.', 400);
            $existing = $model->definitionById($this->brandId($context), $fieldId, true);
            if (empty($existing)) return $this->projectManagementJsonError('Custom field not found.', 404);
            $this->requireDefinitionManagement($context, (int) ($existing['project_id'] ?? 0));
            return $this->resultResponse($model->archiveDefinition(
                $this->brandId($context),
                $fieldId,
                (int) ($context['external_user_id'] ?? 0),
                (string) ($context['display_name'] ?? 'ERP User')
            ));
        });
    }

    private function requireDefinitionManagement(array $context, int $projectId): void
    {
        if ($projectId > 0) {
            if (!$this->projectModel()->canProject($context, $projectId, 'project.settings')) {
                throw new \RuntimeException('You do not have permission to manage custom fields for this project.');
            }
            return;
        }
        if (!$this->hasAnyPermission($context, array('project_management.settings.manage','project_management.admin','*'))) {
            throw new \RuntimeException('Global custom fields require Settings Manage permission.');
        }
    }

    private function requireEntityRead(array $context, string $entityType, int $entityId, int $projectId): void
    {
        if ($entityType === 'project') {
            if ($entityId > 0) {
                $targetProjectId = $projectId > 0 ? $projectId : $entityId;
                if (!$this->projectModel()->canProject($context, $targetProjectId, 'project.view')) throw new \RuntimeException('You do not have permission to view this project custom-field context.');
            } elseif (!$this->hasAnyPermission($context, array('project_management.projects.create','project_management.projects.manage','project_management.admin','*'))) {
                throw new \RuntimeException('You do not have permission to create projects.');
            }
            return;
        }
        if ($entityType === 'work_item') {
            if ($projectId <= 0) throw new \RuntimeException('Project id is required for Work Item custom fields.');
            $permission = $entityId > 0 ? 'work_items.view' : 'work_items.create';
            if (!$this->projectModel()->canProject($context, $projectId, $permission)) throw new \RuntimeException('You do not have permission to use Work Item custom fields in this project.');
            return;
        }
        throw new \RuntimeException('Custom fields currently support Project and Work Item entities only.');
    }

    private function hasAnyPermission(array $context, array $keys): bool
    {
        $access = strtolower(trim((string) ($context['access_level'] ?? '')));
        if (in_array($access, array('owner','admin','administrator','full'), true)) return true;
        $permissions = is_array($context['permissions'] ?? null) ? $context['permissions'] : array();
        foreach ($keys as $key) if (($key === '*' && in_array('*',$permissions,true)) || in_array($key,$permissions,true)) return true;
        return false;
    }

    private function brandId(array $context): int
    {
        $brandId = (int) ($context['brand_id'] ?? 0);
        if ($brandId <= 0) throw new \RuntimeException('PMS brand context is unavailable.');
        return $brandId;
    }

    private function withCustomFields(callable $callback)
    {
        $loginError = $this->requireProjectManagementAjaxLogin();
        if ($loginError) return $loginError;
        try {
            return $callback($this->modelService(), $this->getProjectManagementContext());
        } catch (\RuntimeException $e) {
            return $this->projectManagementRuntimeExceptionResponse(
                $e,
                'PMS custom-fields database request failed. Verify the current incremental Custom Fields patch and application logs.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'PMS Custom Fields API failed: ' . $e->getMessage());
            return $this->projectManagementJsonError('Unable to process custom fields.', 500, (defined('ENVIRONMENT') && ENVIRONMENT === 'development') ? array('error'=>$e->getMessage()) : array());
        }
    }

    private function resultResponse(array $result)
    {
        return $this->projectManagementResultResponse($result);
    }

    private function modelService(): ProjectManagementCustomFieldModel
    {
        if ($this->customFieldModel instanceof ProjectManagementCustomFieldModel) return $this->customFieldModel;
        $this->customFieldModel = new ProjectManagementCustomFieldModel();
        return $this->customFieldModel;
    }

    private function projectModel(): ProjectManagementModel
    {
        if ($this->projectModel instanceof ProjectManagementModel) return $this->projectModel;
        $this->projectModel = new ProjectManagementModel();
        return $this->projectModel;
    }
}
