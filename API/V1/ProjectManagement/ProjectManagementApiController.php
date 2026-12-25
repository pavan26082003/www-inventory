<?php

namespace Api\V1\ProjectManagement;

use App\Controllers\ProjectManagement\ProjectManagementBaseController;
use App\Models\ERP\ERPProfileModel;
use App\Models\ProjectManagement\ProjectManagementModel;
use App\Services\ProjectManagement\ProjectManagementStorageService;

/**
 * ProjectManagementApiController
 * PMS Phase 1 backend endpoints.
 *
 * This mirrors the HRMS pattern: API controller extends module base controller,
 * resolves the same ERP/user/brand context, and delegates database work to the
 * module model.
 *
 * PHP 7.4 compatible.
 */
class ProjectManagementApiController extends ProjectManagementBaseController
{
    protected ?ProjectManagementModel $projectManagementModel = null;

    public function readiness()
    {
        $loginError = $this->requireProjectManagementAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        try {
            $model = $this->modelService();
            return $this->projectManagementJsonSuccess($model->readiness(), 'PMS backend readiness checked.');
        } catch (\Throwable $e) {
            log_message('error', 'PMS readiness failed: ' . $e->getMessage());
            return $this->projectManagementJsonError(
                'PMS database is not ready. Install the incremental PMS database patch for the affected feature and verify Config/ProjectManagement_Database.php.',
                503,
                array('error' => $e->getMessage())
            );
        }
    }

    public function lookups()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            return $this->projectManagementJsonSuccess($model->getLookups($context), 'PMS lookups loaded.');
        });
    }

    public function dashboard()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            return $this->projectManagementJsonSuccess($model->getDashboard($context), 'PMS dashboard loaded.');
        });
    }

    public function reports()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            $filters = $this->request->getGet();
            return $this->projectManagementJsonSuccess($model->getReports($context, is_array($filters) ? $filters : array()), 'PMS reports loaded.');
        });
    }

    public function projects()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            $filters = $this->request->getGet();
            return $this->projectManagementJsonSuccess(array(
                'projects' => $model->getProjects($context, is_array($filters) ? $filters : array()),
                'can_create' => $this->hasAnyProjectManagementPermission(array('project_management.projects.create','project_management.projects.manage','project_management.admin','*')) ? 1 : 0,
            ), 'Projects loaded.');
        });
    }

    public function project($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $projectId = is_numeric($id) ? (int) $id : 0;
            if ($projectId <= 0) {
                return $this->projectManagementJsonError('Project id is required.', 400);
            }

            $detail = $model->getProjectDetail($context, $projectId);
            if (empty($detail)) {
                return $this->projectManagementJsonError('Project not found.', 404);
            }

            return $this->projectManagementJsonSuccess($detail, 'Project loaded.');
        });
    }

    public function createProject()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            return $this->resultResponse($model->createProject($context, $this->inputData()));
        });
    }

    public function updateProject($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input = $this->inputData();
            $projectId = $this->payloadId($input, $id);
            if ($projectId <= 0) {
                return $this->projectManagementJsonError('Project id is required.', 400);
            }
            return $this->resultResponse($model->updateProject($context, $projectId, $input));
        });
    }

    public function archiveProject($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $projectId = is_numeric($id) ? (int) $id : 0;
            if ($projectId <= 0) {
                return $this->projectManagementJsonError('Project id is required.', 400);
            }
            return $this->resultResponse($model->archiveProject($context, $projectId, $this->inputData()));
        });
    }

    public function saveProjectPlan($projectId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($projectId) {
            $id = is_numeric($projectId) ? (int) $projectId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Project id is required.', 400);
            }
            return $this->resultResponse($model->saveProjectPlan($context, $id, $this->inputData()));
        });
    }

    public function saveProjectConfiguration($projectId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($projectId) {
            $id = is_numeric($projectId) ? (int) $projectId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Project id is required.', 400);
            }
            return $this->resultResponse($model->saveProjectConfiguration($context, $id, $this->inputData()));
        });
    }

    public function people()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            if (!$model->canModule($context, 'project_management.people.view')) {
                return $this->projectManagementJsonError('You do not have permission to view the PMS People directory.', 403);
            }
            $filters = $this->request->getGet();
            return $this->projectManagementJsonSuccess(array(
                'people' => $model->getPeopleDirectory($context, is_array($filters) ? $filters : array()),
                'can_manage' => $model->canModule($context, 'project_management.people.manage') ? 1 : 0,
            ), 'People loaded.');
        });
    }

    public function createPerson()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            return $this->resultResponse($model->createPerson($context, $this->inputData()));
        });
    }

    public function verifyEfactorPerson()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            return $this->resultResponse($model->verifyEfactorPerson($context, $this->inputData()));
        });
    }

    public function syncPeople()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            return $this->resultResponse($model->syncPeopleDirectory($context));
        });
    }

    public function personProfile($personId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($personId) {
            $id = is_numeric($personId) ? (int) $personId : 0;
            return $this->resultResponse($model->getPersonProfile($context, $id));
        });
    }

    public function updatePersonProfile($personId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($personId) {
            $id = is_numeric($personId) ? (int) $personId : 0;
            return $this->resultResponse($model->updatePersonProfile($context, $id, $this->inputData()));
        });
    }

    public function teams()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            if (!$model->canModule($context, 'project_management.teams.view')) {
                return $this->projectManagementJsonError('You do not have permission to view PMS teams.', 403);
            }
            $filters = $this->request->getGet();
            return $this->projectManagementJsonSuccess(array(
                'teams' => $model->getTeams($context, is_array($filters) ? $filters : array()),
                'directory_users' => $model->getTeamDirectoryUsers($context),
                'projects' => $model->getProjects($context, array('limit' => 200)),
                'project_roles' => array_values(array_filter($model->getProjectRoles($context), function ($role) {
                    return strtolower((string) ($role['status'] ?? 'active')) === 'active'
                        && strtolower((string) ($role['role_key'] ?? '')) !== 'project_owner';
                })),
                'can_manage' => $model->canModule($context, 'project_management.teams.manage') ? 1 : 0,
            ), 'Teams loaded.');
        });
    }

    public function team($teamId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($teamId) {
            $id = is_numeric($teamId) ? (int) $teamId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Team id is required.', 400);
            }
            if (!$model->canModule($context, 'project_management.teams.view')) {
                return $this->projectManagementJsonError('You do not have permission to view PMS teams.', 403);
            }
            $detail = $model->getTeamDetail($context, $id);
            if (empty($detail)) {
                return $this->projectManagementJsonError('Team not found.', 404);
            }
            return $this->projectManagementJsonSuccess($detail, 'Team loaded.');
        });
    }

    public function teamCapacity($teamId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($teamId) {
            $id = is_numeric($teamId) ? (int) $teamId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Team id is required.', 400);
            }
            if (!$model->canModule($context, 'project_management.teams.view')) {
                return $this->projectManagementJsonError('You do not have permission to view Team capacity.', 403);
            }
            $week = trim((string) $this->request->getGet('week'));
            $capacity = $model->getTeamCapacity($context, $id, $week);
            if (empty($capacity)) {
                return $this->projectManagementJsonError('Team not found.', 404);
            }
            return $this->projectManagementJsonSuccess($capacity, 'Team capacity loaded.');
        });
    }

    public function updateTeamMemberCapacity($teamId = null, $userId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($teamId, $userId) {
            $team = is_numeric($teamId) ? (int) $teamId : 0;
            $user = is_numeric($userId) ? (int) $userId : 0;
            if ($team <= 0 || $user <= 0) {
                return $this->projectManagementJsonError('Team id and user id are required.', 400);
            }
            return $this->resultResponse($model->updateTeamMemberCapacity($context, $team, $user, $this->inputData()));
        });
    }

    public function createTeam()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            return $this->resultResponse($model->createTeam($context, $this->inputData()));
        });
    }

    public function updateTeam($teamId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($teamId) {
            $id = is_numeric($teamId) ? (int) $teamId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Team id is required.', 400);
            }
            return $this->resultResponse($model->updateTeam($context, $id, $this->inputData()));
        });
    }

    public function archiveTeam($teamId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($teamId) {
            $id = is_numeric($teamId) ? (int) $teamId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Team id is required.', 400);
            }
            return $this->resultResponse($model->archiveTeam($context, $id));
        });
    }

    public function addTeamMember($teamId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($teamId) {
            $id = is_numeric($teamId) ? (int) $teamId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Team id is required.', 400);
            }
            return $this->resultResponse($model->addTeamMember($context, $id, $this->inputData()));
        });
    }

    public function removeTeamMember($memberId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($memberId) {
            $id = is_numeric($memberId) ? (int) $memberId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Team member id is required.', 400);
            }
            return $this->resultResponse($model->removeTeamMember($context, $id));
        });
    }

    public function assignTeamProject($teamId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($teamId) {
            $id = is_numeric($teamId) ? (int) $teamId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Team id is required.', 400);
            }
            return $this->resultResponse($model->assignTeamToProject($context, $id, $this->inputData()));
        });
    }

    public function removeTeamProject($teamId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($teamId) {
            $id = is_numeric($teamId) ? (int) $teamId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Team id is required.', 400);
            }
            return $this->resultResponse($model->removeTeamFromProject($context, $id, $this->inputData()));
        });
    }

    public function projectTeams($projectId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($projectId) {
            $id = is_numeric($projectId) ? (int) $projectId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Project id is required.', 400);
            }
            if (!$model->canProject($context, $id, 'members.view')) {
                return $this->projectManagementJsonError('You do not have permission to view teams for this project.', 403);
            }
            return $this->projectManagementJsonSuccess(array('teams' => $model->getProjectTeams($context, $id)), 'Project teams loaded.');
        });
    }

    public function projectMembers($projectId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($projectId) {
            $id = is_numeric($projectId) ? (int) $projectId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Project id is required.', 400);
            }
            if (!$model->canProject($context, $id, 'members.view')) {
                return $this->projectManagementJsonError('You do not have permission to view members for this project.', 403);
            }

            $permissions = $model->getEffectiveProjectPermissions($context, $id);
            return $this->projectManagementJsonSuccess(array(
                'members' => $model->getProjectMembers($context, $id),
                'project_roles' => array_values(array_filter($model->getProjectRoles($context), function ($role) {
                    return strtolower((string) ($role['status'] ?? 'active')) === 'active';
                })),
                'permissions' => $permissions,
                'can_manage' => in_array('members.manage', $permissions, true) ? 1 : 0,
            ), 'Project members loaded.');
        });
    }

    public function addProjectMember($projectId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($projectId) {
            $id = is_numeric($projectId) ? (int) $projectId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Project id is required.', 400);
            }
            return $this->resultResponse($model->addProjectMember($context, $id, $this->inputData()));
        });
    }

    public function updateProjectMember($memberId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($memberId) {
            $id = is_numeric($memberId) ? (int) $memberId : 0;
            if ($id <= 0) {
                $input = $this->inputData();
                $id = (int) ($input['member_id'] ?? ($input['id'] ?? 0));
            }
            if ($id <= 0) {
                return $this->projectManagementJsonError('Member id is required.', 400);
            }
            return $this->resultResponse($model->updateProjectMember($context, $id, $this->inputData()));
        });
    }

    public function removeProjectMember($memberId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($memberId) {
            $id = is_numeric($memberId) ? (int) $memberId : 0;
            if ($id <= 0) {
                $input = $this->inputData();
                $id = (int) ($input['member_id'] ?? ($input['id'] ?? 0));
            }
            if ($id <= 0) {
                return $this->projectManagementJsonError('Member id is required.', 400);
            }
            return $this->resultResponse($model->removeProjectMember($context, $id));
        });
    }

    public function myWork()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            return $this->projectManagementJsonSuccess($model->getMyProjectWork($context), 'My project work loaded.');
        });
    }

    public function workItems()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            $filters = $this->request->getGet();
            return $this->projectManagementJsonSuccess(array('work_items' => $model->getWorkItems($context, is_array($filters) ? $filters : array())), 'Work items loaded.');
        });
    }

    public function workItem($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $workItemId = is_numeric($id) ? (int) $id : 0;
            if ($workItemId <= 0) {
                return $this->projectManagementJsonError('Work item id is required.', 400);
            }

            $detail = $model->getWorkItemDetail($context, $workItemId);
            if (empty($detail)) {
                return $this->projectManagementJsonError('Work item not found.', 404);
            }

            return $this->projectManagementJsonSuccess($detail, 'Work item loaded.');
        });
    }

    public function createWorkItem()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            return $this->resultResponse($model->createWorkItem($context, $this->inputData()));
        });
    }

    public function updateWorkItem($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input = $this->inputData();
            $workItemId = $this->payloadId($input, $id);
            if ($workItemId <= 0) {
                return $this->projectManagementJsonError('Work item id is required.', 400);
            }
            return $this->resultResponse($model->updateWorkItem($context, $workItemId, $input));
        });
    }

    public function addChecklistItem($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input = $this->inputData();
            $workItemId = $this->payloadId($input, $id);
            if ($workItemId <= 0) {
                return $this->projectManagementJsonError('Work item id is required.', 400);
            }
            return $this->resultResponse($model->addChecklistItem($context, $workItemId, $input));
        });
    }

    public function toggleChecklistItem($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input = $this->inputData();
            $checklistId = $this->payloadId($input, $id);
            if ($checklistId <= 0) {
                return $this->projectManagementJsonError('Checklist item id is required.', 400);
            }
            return $this->resultResponse($model->toggleChecklistItem($context, $checklistId, $input));
        });
    }

    public function addAcceptanceCriterion($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input = $this->inputData();
            $workItemId = $this->payloadId($input, $id);
            if ($workItemId <= 0) {
                return $this->projectManagementJsonError('Work item id is required.', 400);
            }
            return $this->resultResponse($model->addAcceptanceCriterion($context, $workItemId, $input));
        });
    }

    public function toggleAcceptanceCriterion($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input = $this->inputData();
            $criterionId = $this->payloadId($input, $id);
            if ($criterionId <= 0) {
                return $this->projectManagementJsonError('Acceptance criterion id is required.', 400);
            }
            return $this->resultResponse($model->toggleAcceptanceCriterion($context, $criterionId, $input));
        });
    }

    public function moveWorkItem($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input = $this->inputData();
            $workItemId = $this->payloadId($input, $id);
            if ($workItemId <= 0) {
                return $this->projectManagementJsonError('Work item id is required.', 400);
            }
            return $this->resultResponse($model->moveWorkItem($context, $workItemId, $input));
        });
    }

    public function archiveWorkItem($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input = $this->inputData();
            $workItemId = $this->payloadId($input, $id);
            if ($workItemId <= 0) {
                return $this->projectManagementJsonError('Work item id is required.', 400);
            }
            return $this->resultResponse($model->archiveWorkItem($context, $workItemId, $input));
        });
    }

    public function board()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            $filters = $this->request->getGet();
            return $this->projectManagementJsonSuccess($model->getBoard($context, is_array($filters) ? $filters : array()), 'Board loaded.');
        });
    }

    public function agileWorkspace($projectId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($projectId) {
            $id = is_numeric($projectId) ? (int) $projectId : 0;
            if ($id <= 0) return $this->projectManagementJsonError('Project id is required.', 400);
            return $this->resultResponse($model->getAgileWorkspace($context, $id));
        });
    }

    public function createSprint($projectId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($projectId) {
            $id = is_numeric($projectId) ? (int) $projectId : 0;
            if ($id <= 0) return $this->projectManagementJsonError('Project id is required.', 400);
            return $this->resultResponse($model->createSprint($context, $id, $this->inputData()));
        });
    }

    public function updateSprint($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input=$this->inputData();$sprintId=$this->payloadId($input,$id);if($sprintId<=0)return $this->projectManagementJsonError('Sprint id is required.',400);
            return $this->resultResponse($model->updateSprint($context,$sprintId,$input));
        });
    }

    public function assignSprintWork($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input=$this->inputData();$sprintId=$this->payloadId($input,$id);$workItemId=(int)($input['work_item_id']??0);if($sprintId<=0||$workItemId<=0)return $this->projectManagementJsonError('Sprint id and work item id are required.',400);
            return $this->resultResponse($model->assignWorkItemToSprint($context,$sprintId,$workItemId));
        });
    }

    public function removeSprintWork($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input=$this->inputData();$sprintId=$this->payloadId($input,$id);$workItemId=(int)($input['work_item_id']??0);if($sprintId<=0||$workItemId<=0)return $this->projectManagementJsonError('Sprint id and work item id are required.',400);
            return $this->resultResponse($model->removeWorkItemFromSprint($context,$sprintId,$workItemId));
        });
    }

    public function startSprint($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input=$this->inputData();$sprintId=$this->payloadId($input,$id);if($sprintId<=0)return $this->projectManagementJsonError('Sprint id is required.',400);
            return $this->resultResponse($model->startSprint($context,$sprintId,$input));
        });
    }

    public function completeSprint($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input=$this->inputData();$sprintId=$this->payloadId($input,$id);if($sprintId<=0)return $this->projectManagementJsonError('Sprint id is required.',400);
            return $this->resultResponse($model->completeSprint($context,$sprintId,$input));
        });
    }

    public function setBacklogReadiness($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input=$this->inputData();$workItemId=$this->payloadId($input,$id);if($workItemId<=0)return $this->projectManagementJsonError('Work item id is required.',400);
            return $this->resultResponse($model->setBacklogReadiness($context,$workItemId,$input));
        });
    }

    public function moveBacklogItem($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input=$this->inputData();$workItemId=$this->payloadId($input,$id);if($workItemId<=0)return $this->projectManagementJsonError('Work item id is required.',400);
            return $this->resultResponse($model->moveBacklogItem($context,$workItemId,$input));
        });
    }

    public function createRelease($projectId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($projectId) {
            $id=is_numeric($projectId)?(int)$projectId:0;if($id<=0)return $this->projectManagementJsonError('Project id is required.',400);
            return $this->resultResponse($model->createRelease($context,$id,$this->inputData()));
        });
    }

    public function updateRelease($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input=$this->inputData();$releaseId=$this->payloadId($input,$id);if($releaseId<=0)return $this->projectManagementJsonError('Release id is required.',400);
            return $this->resultResponse($model->updateRelease($context,$releaseId,$input));
        });
    }

    public function assignReleaseWork($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input=$this->inputData();$releaseId=$this->payloadId($input,$id);$workItemId=(int)($input['work_item_id']??0);if($releaseId<=0||$workItemId<=0)return $this->projectManagementJsonError('Release id and work item id are required.',400);
            return $this->resultResponse($model->assignWorkItemToRelease($context,$releaseId,$workItemId));
        });
    }

    public function removeReleaseWork($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input=$this->inputData();$releaseId=$this->payloadId($input,$id);$workItemId=(int)($input['work_item_id']??0);if($releaseId<=0||$workItemId<=0)return $this->projectManagementJsonError('Release id and work item id are required.',400);
            return $this->resultResponse($model->removeWorkItemFromRelease($context,$releaseId,$workItemId));
        });
    }

    public function transitionRelease($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input=$this->inputData();$releaseId=$this->payloadId($input,$id);if($releaseId<=0)return $this->projectManagementJsonError('Release id is required.',400);
            return $this->resultResponse($model->transitionRelease($context,$releaseId,$input));
        });
    }

    public function addDefinitionOfDone($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input=$this->inputData();$workItemId=$this->payloadId($input,$id);if($workItemId<=0)return $this->projectManagementJsonError('Work item id is required.',400);
            return $this->resultResponse($model->addDefinitionOfDoneItem($context,$workItemId,$input));
        });
    }

    public function toggleDefinitionOfDone($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input=$this->inputData();$dodId=$this->payloadId($input,$id);if($dodId<=0)return $this->projectManagementJsonError('Definition of Done id is required.',400);
            return $this->resultResponse($model->toggleDefinitionOfDoneItem($context,$dodId,$input));
        });
    }

    public function milestones()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            if (!$model->canModule($context, 'project_management.milestones.view')) {
                return $this->projectManagementJsonError('You do not have permission to view milestones.', 403);
            }
            $filters = $this->request->getGet();
            $meta = null;
            $milestones = $model->getMilestones($context, is_array($filters) ? $filters : array(), $meta);
            return $this->projectManagementJsonSuccess(array(
                'milestones' => $milestones,
                'meta' => is_array($meta) ? $meta : array(),
            ), 'Milestones loaded.');
        });
    }

    public function milestone($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            if (!$model->canModule($context, 'project_management.milestones.view')) {
                return $this->projectManagementJsonError('You do not have permission to view milestones.', 403);
            }
            $milestoneId = is_numeric($id) ? (int) $id : 0;
            if ($milestoneId <= 0) {
                return $this->projectManagementJsonError('Milestone id is required.', 400);
            }

            $detail = $model->getMilestoneDetail($context, $milestoneId);
            if (empty($detail['milestone'])) {
                return $this->projectManagementJsonError('Milestone not found.', 404);
            }

            return $this->projectManagementJsonSuccess($detail, 'Milestone loaded.');
        });
    }

    public function createMilestone()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            return $this->resultResponse($model->createMilestone($context, $this->inputData()));
        });
    }

    public function updateMilestone($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input = $this->inputData();
            $milestoneId = $this->payloadId($input, $id);
            if ($milestoneId <= 0) {
                return $this->projectManagementJsonError('Milestone id is required.', 400);
            }
            return $this->resultResponse($model->updateMilestone($context, $milestoneId, $input));
        });
    }

    public function meetings()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            if (!$model->canModule($context, 'project_management.meetings.view')) {
                return $this->projectManagementJsonError('You do not have permission to view meetings.', 403);
            }
            $filters = $this->request->getGet();
            return $this->projectManagementJsonSuccess(array('meetings' => $model->getMeetings($context, is_array($filters) ? $filters : array())), 'Meetings loaded.');
        });
    }

    public function meeting($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            if (!$model->canModule($context, 'project_management.meetings.view')) {
                return $this->projectManagementJsonError('You do not have permission to view meetings.', 403);
            }
            $meetingId = (int) $id;
            if ($meetingId <= 0) {
                return $this->projectManagementJsonError('Meeting id is required.', 400);
            }
            $detail = $model->getMeetingDetail($context, $meetingId);
            if (empty($detail['meeting'])) {
                return $this->projectManagementJsonError('Meeting not found.', 404);
            }
            return $this->projectManagementJsonSuccess($detail, 'Meeting loaded.');
        });
    }

    public function createMeeting()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            return $this->resultResponse($model->createMeeting($context, $this->inputData()));
        });
    }

    public function updateMeeting($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input = $this->inputData();
            $meetingId = $this->payloadId($input, $id);
            if ($meetingId <= 0) {
                return $this->projectManagementJsonError('Meeting id is required.', 400);
            }
            return $this->resultResponse($model->updateMeeting($context, $meetingId, $input));
        });
    }

    public function createMeetingAction()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            return $this->resultResponse($model->createMeetingActionItem($context, $this->inputData()));
        });
    }

    public function updateMeetingAction($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input = $this->inputData();
            $actionId = $this->payloadId($input, $id);
            if ($actionId <= 0) {
                return $this->projectManagementJsonError('Action item id is required.', 400);
            }
            return $this->resultResponse($model->updateMeetingActionItem($context, $actionId, $input));
        });
    }

    public function convertMeetingAction($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input = $this->inputData();
            $actionId = $this->payloadId($input, $id);
            if ($actionId <= 0) {
                return $this->projectManagementJsonError('Action item id is required.', 400);
            }
            return $this->resultResponse($model->convertMeetingActionToWorkItem($context, $actionId));
        });
    }

    public function timesheets()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            if (!$model->canModule($context, 'project_management.timesheets.view')) {
                return $this->projectManagementJsonError('You do not have permission to view timesheets.', 403);
            }
            $filters = $this->request->getGet();
            $filters = is_array($filters) ? $filters : array();
            $meta = null;
            $timesheets = $model->getTimesheets($context, $filters, $meta);
            return $this->projectManagementJsonSuccess(array(
                'timesheets' => $timesheets,
                'summary' => $model->getTimesheetSummary($context, $filters),
                'meta' => is_array($meta) ? $meta : array(),
            ), 'Timesheets loaded.');
        });
    }

    public function createTimesheet()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            return $this->resultResponse($model->createTimesheet($context, $this->inputData()));
        });
    }

    public function updateTimesheet($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input = $this->inputData();
            $timesheetId = is_numeric($id) ? (int) $id : (int) ($input['timesheet_id'] ?? ($input['id'] ?? 0));
            if ($timesheetId <= 0) {
                return $this->projectManagementJsonError('Timesheet id is required.', 400);
            }
            return $this->resultResponse($model->updateTimesheet($context, $timesheetId, $input));
        });
    }

    public function submitTimesheet($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input = $this->inputData();
            $timesheetId = is_numeric($id) ? (int) $id : (int) ($input['timesheet_id'] ?? ($input['id'] ?? 0));
            if ($timesheetId <= 0) {
                return $this->projectManagementJsonError('Timesheet id is required.', 400);
            }
            return $this->resultResponse($model->submitTimesheet($context, $timesheetId));
        });
    }

    public function reviewTimesheet($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input = $this->inputData();
            $timesheetId = is_numeric($id) ? (int) $id : (int) ($input['timesheet_id'] ?? ($input['id'] ?? 0));
            if ($timesheetId <= 0) {
                return $this->projectManagementJsonError('Timesheet id is required.', 400);
            }
            return $this->resultResponse($model->reviewTimesheet($context, $timesheetId, $input));
        });
    }

    public function documents()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            if (!$model->canModule($context, 'project_management.documents.view')) {
                return $this->projectManagementJsonError('You do not have permission to view documents.', 403);
            }
            $filters = $this->request->getGet();
            return $this->projectManagementJsonSuccess(array('documents' => $model->getDocuments($context, is_array($filters) ? $filters : array())), 'Documents loaded.');
        });
    }

    public function document($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            if (!$model->canModule($context, 'project_management.documents.view')) {
                return $this->projectManagementJsonError('You do not have permission to view documents.', 403);
            }
            $documentId = is_numeric($id) ? (int) $id : 0;
            if ($documentId <= 0) {
                return $this->projectManagementJsonError('Document id is required.', 400);
            }
            $detail = $model->getDocumentDetail($context, $documentId);
            if (empty($detail)) {
                return $this->projectManagementJsonError('Document not found or not accessible.', 404);
            }
            return $this->projectManagementJsonSuccess($detail, 'Document loaded.');
        });
    }

    public function createDocument()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            $input = $this->inputData();
            $projectId = (int) ($input['project_id'] ?? 0);
            $upload = $this->storeIncomingDocumentFile($model, $context, $projectId);
            if (empty($upload['success'])) {
                return $this->projectManagementJsonError((string) ($upload['message'] ?? 'File upload failed.'), 400);
            }
            $uploadData = is_array($upload['data'] ?? null) ? $upload['data'] : array();
            try {
                $result = $model->createDocument($context, $input, $uploadData);
            } catch (\Throwable $e) {
                $this->cleanupUncommittedDocumentUpload($model, $uploadData);
                throw $e;
            }
            if (empty($result['success'])) {
                $this->cleanupUncommittedDocumentUpload($model, $uploadData);
            }
            return $this->resultResponse($result);
        });
    }

    public function updateDocument($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input = $this->inputData();
            $documentId = is_numeric($id) ? (int) $id : (int) ($input['document_id'] ?? ($input['id'] ?? 0));
            if ($documentId <= 0) {
                return $this->projectManagementJsonError('Document id is required.', 400);
            }
            return $this->resultResponse($model->updateDocument($context, $documentId, $input));
        });
    }

    public function uploadDocumentVersion($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input = $this->inputData();
            $documentId = is_numeric($id) ? (int) $id : (int) ($input['document_id'] ?? ($input['id'] ?? 0));
            if ($documentId <= 0) {
                return $this->projectManagementJsonError('Document id is required.', 400);
            }
            $detail = $model->getDocumentDetail($context, $documentId);
            $projectId = (int) (($detail['document']['project_id'] ?? 0));
            if ($projectId <= 0) {
                return $this->projectManagementJsonError('Document not found or not accessible.', 404);
            }
            $upload = $this->storeIncomingDocumentFile($model, $context, $projectId);
            if (empty($upload['success'])) {
                return $this->projectManagementJsonError((string) ($upload['message'] ?? 'File upload failed.'), 400);
            }
            $uploadData = is_array($upload['data'] ?? null) ? $upload['data'] : array();
            try {
                $result = $model->createDocumentVersion($context, $documentId, $input, $uploadData);
            } catch (\Throwable $e) {
                $this->cleanupUncommittedDocumentUpload($model, $uploadData);
                throw $e;
            }
            if (empty($result['success'])) {
                $this->cleanupUncommittedDocumentUpload($model, $uploadData);
            }
            return $this->resultResponse($result);
        });
    }

    public function archiveDocument($id = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($id) {
            $input = $this->inputData();
            $documentId = is_numeric($id) ? (int) $id : (int) ($input['document_id'] ?? ($input['id'] ?? 0));
            if ($documentId <= 0) {
                return $this->projectManagementJsonError('Document id is required.', 400);
            }
            return $this->resultResponse($model->archiveDocument($context, $documentId));
        });
    }

    public function previewDocument($id = null)
    {
        $loginError = $this->requireProjectManagementAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        try {
            $documentId = is_numeric($id) ? (int) $id : 0;
            if ($documentId <= 0) {
                return $this->projectManagementJsonError('Document id is required.', 400);
            }
            $model = $this->modelService();
            $context = $this->getProjectManagementContext();
            if (!$model->canModule($context, 'project_management.documents.view')) {
                return $this->projectManagementJsonError('You do not have permission to view documents.', 403);
            }
            $detail = $model->getDocumentDetail($context, $documentId);
            $version = $detail['selected_version'] ?? ($detail['document'] ?? array());
            if (empty($version)) {
                return $this->projectManagementJsonError('Document not found or not accessible.', 404);
            }
            $path = $this->resolveStoredDocumentPath((string) ($version['storage_reference'] ?? ''));
            if ($path === '' || !is_file($path)) {
                return $this->projectManagementJsonError('Stored document file is missing.', 404);
            }
            $name = $this->projectManagementSafeDownloadName((string) ($version['original_file_name'] ?? ''), basename($path));

            // DownloadResponse always emits "Content-Disposition: attachment" in
            // CodeIgniter 4.1.1 - its buildHeaders() hard-codes it and there is no
            // inline() until 4.2 - so preview has to be served as an ordinary
            // response. This mirrors how shared identity media is served below.
            $body = @file_get_contents($path);
            if ($body === false) {
                return $this->projectManagementJsonError('Stored document file could not be read.', 404);
            }

            $mime = (string) (\Config\Mimes::guessTypeFromExtension(pathinfo($path, PATHINFO_EXTENSION)) ?? '');
            if ($mime === '') {
                $mime = 'application/octet-stream';
            }

            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type', $mime)
                ->setHeader('Content-Length', (string) strlen($body))
                ->setHeader('Content-Disposition', 'inline; filename="' . str_replace('"', '', $name) . '"')
                ->setHeader('Cache-Control', 'private, no-cache, max-age=0, must-revalidate')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setBody($body);
        } catch (\Throwable $e) {
            log_message('error', 'PMS document preview failed: ' . $e->getMessage());
            return $this->projectManagementJsonError('Unable to preview this document.', 500);
        }
    }

    public function downloadDocument($id = null)
    {
        $loginError = $this->requireProjectManagementAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        try {
            $documentId = is_numeric($id) ? (int) $id : 0;
            if ($documentId <= 0) {
                return $this->projectManagementJsonError('Document id is required.', 400);
            }
            $model = $this->modelService();
            $context = $this->getProjectManagementContext();
            if (!$model->canModule($context, 'project_management.documents.view')) {
                return $this->projectManagementJsonError('You do not have permission to view documents.', 403);
            }
            $detail = $model->getDocumentDetail($context, $documentId);
            $version = $detail['selected_version'] ?? ($detail['document'] ?? array());
            if (empty($version)) {
                return $this->projectManagementJsonError('Document not found or not accessible.', 404);
            }
            $path = $this->resolveStoredDocumentPath((string) ($version['storage_reference'] ?? ''));
            if ($path === '' || !is_file($path)) {
                return $this->projectManagementJsonError('Stored document file is missing.', 404);
            }
            $downloadName = $this->projectManagementSafeDownloadName((string) ($version['original_file_name'] ?? ''), basename($path));
            $response = $this->response->download($path, null)->setFileName($downloadName);
            $response->setHeader('X-Content-Type-Options', 'nosniff');
            return $response;
        } catch (\Throwable $e) {
            log_message('error', 'PMS document download failed: ' . $e->getMessage());
            return $this->projectManagementJsonError('Unable to download this document.', 500);
        }
    }

    public function comments()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            $objectType = (string) ($this->request->getGet('object_type') ?: 'project');
            $objectId = (int) ($this->request->getGet('object_id') ?: 0);
            if ($objectId <= 0) {
                return $this->projectManagementJsonError('Object id is required.', 400);
            }
            $discussionContext = $model->getCommentContext($context, $objectType, $objectId);
            if (empty($discussionContext)) {
                return $this->projectManagementJsonError('Discussion context is not available for this user.', 403);
            }
            return $this->projectManagementJsonSuccess(array(
                'context' => $discussionContext,
                'comments' => $model->getComments($context, $objectType, $objectId),
                'mentionables' => $model->getCommentMentionables($context, (int) ($discussionContext['project_id'] ?? 0)),
                'read_state' => $model->getCommentReadState($context, $objectType, $objectId),
            ), 'Comments loaded.');
        });
    }

    public function createComment()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            return $this->resultResponse($model->createComment($context, $this->inputData()));
        });
    }

    public function updateComment($commentId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($commentId) {
            return $this->resultResponse($model->updateComment($context, (int) $commentId, $this->inputData()));
        });
    }

    public function deleteComment($commentId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($commentId) {
            return $this->resultResponse($model->deleteComment($context, (int) $commentId));
        });
    }

    public function setCommentThreadStatus($commentId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($commentId) {
            $input = $this->inputData();
            return $this->resultResponse($model->setCommentThreadStatus($context, (int) $commentId, (string) ($input['status'] ?? '')));
        });
    }

    public function markCommentsRead()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            return $this->resultResponse($model->markCommentContextRead($context, $this->inputData()));
        });
    }

    public function uploadCommentAttachment($commentId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($commentId) {
            $id = is_numeric($commentId) ? (int) $commentId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Comment id is required.', 400);
            }
            $target = $model->validateCommentAttachmentUpload($context, $id);
            if (empty($target['success'])) {
                return $this->resultResponse($target);
            }
            $targetData = is_array($target['data'] ?? null) ? $target['data'] : array();
            $projectId = (int) ($targetData['project_id'] ?? 0);
            $upload = $this->storeIncomingCommentAttachmentFile($model, $context, $projectId, $id);
            if (empty($upload['success'])) {
                return $this->projectManagementJsonError((string) ($upload['message'] ?? 'Comment attachment upload failed.'), 400);
            }
            $uploadData = is_array($upload['data'] ?? null) ? $upload['data'] : array();
            try {
                $result = $model->createCommentAttachment($context, $id, $uploadData);
            } catch (\Throwable $e) {
                $this->cleanupUncommittedCommentAttachment($model, $uploadData);
                throw $e;
            }
            if (empty($result['success'])) {
                $this->cleanupUncommittedCommentAttachment($model, $uploadData);
            }
            return $this->resultResponse($result);
        });
    }

    public function downloadCommentAttachment($attachmentId = null)
    {
        $loginError = $this->requireProjectManagementAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        try {
            $id = is_numeric($attachmentId) ? (int) $attachmentId : 0;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Attachment id is required.', 400);
            }
            $model = $this->modelService();
            $context = $this->getProjectManagementContext();
            $attachment = $model->getCommentAttachmentDetail($context, $id);
            if (empty($attachment)) {
                return $this->projectManagementJsonError('Comment attachment not found or not accessible.', 404);
            }
            $path = $this->resolveStoredCommentAttachmentPath((string) ($attachment['storage_reference'] ?? ''));
            if ($path === '' || !is_file($path)) {
                return $this->projectManagementJsonError('Stored comment attachment is missing.', 404);
            }
            $name = $this->projectManagementSafeDownloadName((string) ($attachment['original_file_name'] ?? ''), basename($path));
            $response = $this->response->download($path, null)->setFileName($name);
            $response->setHeader('X-Content-Type-Options', 'nosniff');
            return $response;
        } catch (\Throwable $e) {
            log_message('error', 'PMS comment attachment download failed: ' . $e->getMessage());
            return $this->projectManagementJsonError('Unable to download this comment attachment.', 500);
        }
    }

    public function projectCommunication($projectId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($projectId) {
            $id = (int) $projectId;
            if ($id <= 0) {
                return $this->projectManagementJsonError('Project id is required.', 400);
            }
            $data = $model->getProjectCommunication($context, $id);
            if (empty($data)) {
                return $this->projectManagementJsonError('Project communication is not available for this user.', 403);
            }
            return $this->projectManagementJsonSuccess($data, 'Project communication loaded.');
        });
    }

    public function activity()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            $filters = $this->request->getGet();
            return $this->projectManagementJsonSuccess(array('activity' => $model->getActivity($context, is_array($filters) ? $filters : array())), 'Activity loaded.');
        });
    }


    /** Shared ERP profile/company data used by the PMS Settings workspace. */
    public function sharedProfileData()
    {
        $loginError = $this->requireProjectManagementAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        try {
            $context = $this->getProjectManagementContext();
            $userId = (int) ($context['erp_user_id'] ?? $context['external_user_id'] ?? 0);
            $brandId = (int) ($context['brand_id'] ?? 0);
            $data = (new ERPProfileModel())->getProfileBundle($userId, $brandId);
            $data = $this->pmDecorateSharedIdentityMedia($data);
            $data['can_manage_company'] = $this->pmCanManageSharedCompany() ? 1 : 0;
            $data['storage'] = array(
                'convention' => 'users/{factor_user_id}/pms/{domain}/{entity_id}/{type}/file.ext',
                'factor_user_id' => $this->pmFactorUserId($context),
            );
            return $this->projectManagementJsonSuccess($data, 'Shared ERP profile loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'PMS shared profile load failed: ' . $e->getMessage());
            return $this->projectManagementJsonError(
                'Unable to load the shared ERP profile. Check the application log for the PMS shared-profile error.',
                500
            );
        }
    }

    public function saveSharedProfile()
    {
        $loginError = $this->requireProjectManagementAjaxLogin();
        if ($loginError) {
            return $loginError;
        }
        try {
            $context = $this->getProjectManagementContext();
            $userId = (int) ($context['erp_user_id'] ?? $context['external_user_id'] ?? 0);
            $result = (new ERPProfileModel())->updateMyProfile($userId, $this->inputData());
            if (!empty($result['success']) && is_array($result['data']['user'] ?? null)) {
                try {
                    $this->modelService()->syncCurrentUserProfileShadow($context, $result['data']['user']);
                } catch (\Throwable $syncError) {
                    log_message('warning', 'PMS shared profile shadow sync failed: ' . $syncError->getMessage());
                }
            }
            return $this->pmProfileResult($result);
        } catch (\Throwable $e) {
            log_message('error', 'PMS shared profile save failed: ' . $e->getMessage());
            return $this->projectManagementJsonError('Unable to update the shared ERP profile.', 500);
        }
    }

    public function uploadSharedProfilePhoto()
    {
        $loginError = $this->requireProjectManagementAjaxLogin();
        if ($loginError) {
            return $loginError;
        }
        try {
            $context = $this->getProjectManagementContext();
            $userId = (int) ($context['erp_user_id'] ?? $context['external_user_id'] ?? 0);
            $factorUserId = $this->pmFactorUserId($context);
            if ($userId <= 0 || $factorUserId <= 0) {
                return $this->projectManagementJsonError('Verified ERP identity is required.', 401);
            }
            $stored = $this->pmStoreSettingsImage('profile-photo', $factorUserId, $userId, 'profile');
            if (empty($stored['success'])) {
                return $this->projectManagementJsonError((string) ($stored['message'] ?? 'Unable to upload profile photo.'), 400);
            }
            $result = (new ERPProfileModel())->updateProfilePhoto($userId, (string) $stored['storage_reference']);
            if (empty($result['success'])) {
                (new ProjectManagementStorageService())->remove((string) $stored['storage_reference']);
            } else {
                $result['data'] = is_array($result['data'] ?? null) ? $result['data'] : array();
                $result['data']['profile_photo_url'] = $this->pmSharedMediaUrl('profile-photo');
            }
            return $this->pmProfileResult($result);
        } catch (\Throwable $e) {
            log_message('error', 'PMS shared profile photo upload failed: ' . $e->getMessage());
            return $this->projectManagementJsonError('Unable to update the shared ERP profile photo.', 500);
        }
    }

    public function saveSharedCompanyProfile()
    {
        $loginError = $this->requireProjectManagementAjaxLogin();
        if ($loginError) {
            return $loginError;
        }
        if (!$this->pmCanManageSharedCompany()) {
            return $this->projectManagementJsonError('Company profile changes require PMS administration access.', 403);
        }
        try {
            $context = $this->getProjectManagementContext();
            $brandId = (int) ($context['brand_id'] ?? 0);
            $userId = (int) ($context['erp_user_id'] ?? $context['external_user_id'] ?? 0);
            return $this->pmProfileResult((new ERPProfileModel())->updateCompany($brandId, $userId, $this->inputData()));
        } catch (\Throwable $e) {
            log_message('error', 'PMS shared company save failed: ' . $e->getMessage());
            return $this->projectManagementJsonError('Unable to update the shared ERP company profile.', 500);
        }
    }

    public function uploadSharedCompanyLogo()
    {
        $loginError = $this->requireProjectManagementAjaxLogin();
        if ($loginError) {
            return $loginError;
        }
        if (!$this->pmCanManageSharedCompany()) {
            return $this->projectManagementJsonError('Company logo changes require PMS administration access.', 403);
        }
        try {
            $context = $this->getProjectManagementContext();
            $brandId = (int) ($context['brand_id'] ?? 0);
            $userId = (int) ($context['erp_user_id'] ?? $context['external_user_id'] ?? 0);
            $factorUserId = $this->pmFactorUserId($context);
            if ($brandId <= 0 || $factorUserId <= 0) {
                return $this->projectManagementJsonError('Verified ERP company/user context is required.', 401);
            }
            $stored = $this->pmStoreSettingsImage('company-logo', $factorUserId, $brandId, 'company');
            if (empty($stored['success'])) {
                return $this->projectManagementJsonError((string) ($stored['message'] ?? 'Unable to upload company logo.'), 400);
            }
            $result = (new ERPProfileModel())->updateCompanyLogo($brandId, $userId, (string) $stored['storage_reference']);
            if (empty($result['success'])) {
                (new ProjectManagementStorageService())->remove((string) $stored['storage_reference']);
            } else {
                $result['data'] = is_array($result['data'] ?? null) ? $result['data'] : array();
                $result['data']['logo_url'] = $this->pmSharedMediaUrl('company-logo');
            }
            return $this->pmProfileResult($result);
        } catch (\Throwable $e) {
            log_message('error', 'PMS shared company logo upload failed: ' . $e->getMessage());
            return $this->projectManagementJsonError('Unable to update the shared ERP company logo.', 500);
        }
    }

    public function sharedProfilePhotoMedia()
    {
        return $this->pmServeSharedIdentityMedia('profile-photo');
    }

    public function sharedCompanyLogoMedia()
    {
        return $this->pmServeSharedIdentityMedia('company-logo');
    }

    private function pmServeSharedIdentityMedia(string $kind)
    {
        $loginError = $this->requireProjectManagementAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        try {
            $context = $this->getProjectManagementContext();
            $userId = (int) ($context['erp_user_id'] ?? $context['external_user_id'] ?? 0);
            $brandId = (int) ($context['brand_id'] ?? 0);
            $bundle = (new ERPProfileModel())->getProfileBundle($userId, $brandId);
            $storageReference = '';
            if ($kind === 'profile-photo') {
                $storageReference = (string) (($bundle['user']['profile_photo_path'] ?? ''));
            } elseif ($kind === 'company-logo') {
                $storageReference = (string) (($bundle['company']['logo_path'] ?? ''));
            }

            $path = $this->pmResolveSharedIdentityMediaPath($storageReference);
            if ($path === '' || !is_file($path)) {
                return $this->response->setStatusCode(404)->setBody('');
            }

            $mime = $this->pmImageMimeType($path);
            if ($mime === '') {
                return $this->response->setStatusCode(415)->setBody('');
            }

            $body = @file_get_contents($path);
            if ($body === false) {
                return $this->response->setStatusCode(404)->setBody('');
            }

            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type', $mime)
                ->setHeader('Content-Length', (string) strlen($body))
                ->setHeader('Cache-Control', 'private, no-cache, max-age=0, must-revalidate')
                ->setHeader('Pragma', 'no-cache')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setBody($body);
        } catch (\Throwable $e) {
            log_message('error', 'PMS shared identity media load failed: ' . $e->getMessage());
            return $this->response->setStatusCode(404)->setBody('');
        }
    }

    private function pmDecorateSharedIdentityMedia(array $data): array
    {
        if (!empty($data['user']['profile_photo_path'])) {
            $data['user']['profile_photo_url'] = $this->pmSharedMediaUrl('profile-photo');
        }
        if (!empty($data['company']['logo_path'])) {
            $data['company']['logo_url'] = $this->pmSharedMediaUrl('company-logo');
        }
        return $data;
    }

    private function pmSharedMediaUrl(string $kind): string
    {
        $path = $kind === 'company-logo'
            ? 'project-management/settings/company/logo/view'
            : 'project-management/settings/profile/photo/view';
        $context = $this->getProjectManagementContext();
        $query = array('v' => (string) microtime(true));
        if ((int) ($context['external_user_id'] ?? 0) > 0) {
            $query['user_id'] = (int) $context['external_user_id'];
            $query['brand_id'] = (int) ($context['brand_id'] ?? 0);
            $query['branch_id'] = (int) ($context['branch_id'] ?? 0);
            $query['appuser'] = (string) ($context['display_name'] ?? 'ERP User');
        }
        return site_url($path) . '?' . http_build_query($query);
    }

    private function pmResolveSharedIdentityMediaPath(string $storageReference): string
    {
        $key = ltrim(str_replace('\\', '/', trim($storageReference)), '/');
        if ($key === '' || strpos($key, '..') !== false) {
            return '';
        }

        if (strpos($key, 'users/') === 0 || strpos($key, 'project_management/') === 0) {
            return (new ProjectManagementStorageService())->resolveExistingPath($key);
        }

        if (strpos($key, 'uploads/') === 0 && defined('FCPATH')) {
            $root = realpath((string) FCPATH);
            $candidate = realpath(rtrim((string) FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $key));
            if ($root !== false && $candidate !== false && is_file($candidate)) {
                $prefix = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
                return strpos($candidate, $prefix) === 0 ? $candidate : '';
            }
        }

        return '';
    }

    private function pmImageMimeType(string $path): string
    {
        $mime = '';
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = strtolower((string) @finfo_file($finfo, $path));
                @finfo_close($finfo);
            }
        }
        if ($mime === '' && function_exists('mime_content_type')) {
            $mime = strtolower((string) @mime_content_type($path));
        }

        $allowed = array('image/jpeg', 'image/png', 'image/webp', 'image/gif');
        return in_array($mime, $allowed, true) ? $mime : '';
    }

    private function pmStoreSettingsImage(string $type, int $factorUserId, int $entityId, string $prefix): array
    {
        $file = $this->request ? $this->request->getFile('file') : null;
        if (!$file || !$file->isValid()) {
            return array('success' => false, 'message' => $file ? $file->getErrorString() : 'Choose an image file.');
        }
        if ((int) $file->getSize() <= 0 || (int) $file->getSize() > 5 * 1024 * 1024) {
            return array('success' => false, 'message' => 'Image must be no more than 5 MB.');
        }
        $extension = strtolower((string) $file->getClientExtension());
        if (!in_array($extension, array('jpg', 'jpeg', 'png', 'webp'), true)) {
            return array('success' => false, 'message' => 'Use JPG, PNG or WebP images only.');
        }
        $mime = strtolower((string) $file->getMimeType());
        $mimeByExtension = array(
            'jpg' => array('image/jpeg'),
            'jpeg' => array('image/jpeg'),
            'png' => array('image/png'),
            'webp' => array('image/webp'),
        );
        if (empty($mimeByExtension[$extension]) || !in_array($mime, $mimeByExtension[$extension], true)) {
            return array('success' => false, 'message' => 'The uploaded file content does not match a supported JPG, PNG or WebP image.');
        }
        try {
            $name = $prefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $extension;
        } catch (\Throwable $e) {
            $name = uniqid($prefix . '_', true) . '.' . $extension;
        }
        try {
            $stored = (new ProjectManagementStorageService())->storeUploadedFile($file, $factorUserId, 'settings', $entityId, $type, $name);
            return array('success' => true, 'storage_reference' => $stored['storage_reference']);
        } catch (\Throwable $e) {
            log_message('error', 'PMS settings image storage failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to store image. Verify the PMS files directory permissions.');
        }
    }

    private function pmFactorUserId(array $context): int
    {
        $id = (int) ($context['main_user_id'] ?? 0);
        if ($id <= 0) $id = (int) ($context['external_user_id'] ?? 0);
        if ($id <= 0) $id = (int) ($context['erp_user_id'] ?? 0);
        return $id;
    }

    /**
     * Authority to edit the shared ERP company record from inside PMS.
     *
     * This previously also accepted a bare ERP access_level of owner/admin,
     * independently of PMS module access. That made the API strictly more
     * permissive than the Settings page, which gates on
     * project_management.settings.manage: an ERP administrator with no PMS
     * module access saw a read-only company panel but could still POST changes
     * to it. The context builder already promotes an ERP Owner/Admin who does
     * have PMS access to '*', so those administrators are unaffected and this
     * only closes the module-access bypass.
     */
    private function pmCanManageSharedCompany(): bool
    {
        return $this->hasAnyProjectManagementPermission(array('project_management.settings.manage', 'project_management.admin', '*'));
    }

    private function pmProfileResult(array $result)
    {
        $data = is_array($result['data'] ?? null) ? $result['data'] : array();
        if (!empty($result['success'])) {
            $data = $this->pmDecorateSharedIdentityMedia($data);
            if (!empty($data['profile_photo_path']) && empty($data['profile_photo_url'])) {
                $data['profile_photo_url'] = $this->pmSharedMediaUrl('profile-photo');
            }
            if (!empty($data['logo_path']) && empty($data['logo_url'])) {
                $data['logo_url'] = $this->pmSharedMediaUrl('company-logo');
            }
            return $this->projectManagementJsonSuccess($data, (string) ($result['message'] ?? 'Saved.'));
        }
        return $this->projectManagementJsonError((string) ($result['message'] ?? 'Unable to save.'), 400, $data);
    }

    public function settingsData()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            if (!$model->canModule($context, 'project_management.settings.view')
                && !$model->canModule($context, 'project_management.settings.manage')
                && !$model->canModule($context, 'project_management.access')) {
                return $this->projectManagementJsonError('You do not have permission to view PMS settings.', 403);
            }
            return $this->projectManagementJsonSuccess($model->getSettingsCenter($context), 'PMS settings loaded.');
        });
    }

    public function saveCompanySettings()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            $input = $this->inputData();
            return $this->resultResponse($model->saveCompanySettings($context, (string) ($input['section'] ?? ''), $input['value'] ?? array()));
        });
    }

    public function saveMySettings()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            return $this->resultResponse($model->saveMySettings($context, $this->inputData()));
        });
    }

    public function saveTemplateConfiguration($templateKey = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($templateKey) {
            $input = $this->inputData();
            $key = trim((string) ($templateKey ?: ($input['template_key'] ?? '')));
            if ($key === '') {
                return $this->projectManagementJsonError('Template key is required.', 400);
            }
            return $this->resultResponse($model->saveTemplateConfiguration($context, $key, $input));
        });
    }

    public function rolesPermissionsData()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            $data = $model->getRolesPermissionsCenter($context);
            if (!empty($data['access_denied'])) {
                return $this->projectManagementJsonError('Roles & Permissions requires PMS security access.', 403);
            }
            return $this->projectManagementJsonSuccess($data, 'PMS roles and permissions loaded.');
        });
    }

    public function saveModuleRole()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            return $this->resultResponse($model->saveModuleRole($context, $this->inputData()));
        });
    }

    public function saveModuleRolePermissions($roleId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($roleId) {
            $input = $this->inputData();
            $id = is_numeric($roleId) ? (int) $roleId : (int) ($input['role_id'] ?? 0);
            return $this->resultResponse($model->saveModuleRolePermissions($context, $id, is_array($input['permission_keys'] ?? null) ? $input['permission_keys'] : array()));
        });
    }

    public function assignModuleUserRole()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            $input = $this->inputData();
            return $this->resultResponse($model->assignModuleUserRole($context, (int) ($input['user_id'] ?? 0), (int) ($input['role_id'] ?? 0)));
        });
    }

    public function saveModuleUserOverrides()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            $input = $this->inputData();
            return $this->resultResponse($model->saveModuleUserOverrides($context, (int) ($input['user_id'] ?? 0), is_array($input['overrides'] ?? null) ? $input['overrides'] : array()));
        });
    }

    public function saveProjectRole()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            return $this->resultResponse($model->saveProjectRole($context, $this->inputData()));
        });
    }

    public function saveProjectRolePermissions($roleId = null)
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) use ($roleId) {
            $input = $this->inputData();
            $id = is_numeric($roleId) ? (int) $roleId : (int) ($input['role_id'] ?? 0);
            return $this->resultResponse($model->saveProjectRolePermissions($context, $id, is_array($input['permission_keys'] ?? null) ? $input['permission_keys'] : array()));
        });
    }

    public function saveSetting()
    {
        return $this->withModel(function (ProjectManagementModel $model, array $context) {
            $input = $this->inputData();
            $key = (string) ($input['setting_key'] ?? ($input['key'] ?? ''));
            $value = $input['value'] ?? ($input['setting_value'] ?? null);
            return $this->resultResponse($model->saveSetting($context, $key, $value));
        });
    }

    private function storeIncomingCommentAttachmentFile(ProjectManagementModel $model, array $context, int $projectId, int $commentId): array
    {
        if ($projectId <= 0 || $commentId <= 0) {
            return array('success' => false, 'message' => 'Project and comment context are required before uploading an attachment.', 'data' => array());
        }

        $file = $this->request ? $this->request->getFile('file') : null;
        if (!$file || !$file->isValid()) {
            $message = $file ? (string) $file->getErrorString() : 'Choose a file to attach.';
            return array('success' => false, 'message' => $message ?: 'Choose a file to attach.', 'data' => array());
        }

        $settings = $model->getSettingsCenter($context);
        $documentRules = is_array($settings['company']['documents'] ?? null) ? $settings['company']['documents'] : array();
        $configuredMaxMb = max(1, min(100, (int) ($documentRules['max_file_mb'] ?? 25)));
        $maxMb = min(10, $configuredMaxMb);
        $maxBytes = $maxMb * 1024 * 1024;
        if ((int) $file->getSize() <= 0 || (int) $file->getSize() > $maxBytes) {
            return array('success' => false, 'message' => 'Comment attachments must be larger than 0 bytes and no more than ' . $maxMb . ' MB.', 'data' => array());
        }

        $extension = strtolower((string) $file->getClientExtension());
        $hasConfiguredExtensions = is_array($documentRules['allowed_extensions'] ?? null);
        $configuredExtensions = $hasConfiguredExtensions ? $documentRules['allowed_extensions'] : array();
        $allowed = $this->projectManagementSafeUploadExtensions($configuredExtensions, !$hasConfiguredExtensions);
        if ($extension === '' || !in_array($extension, $allowed, true)) {
            return array('success' => false, 'message' => 'Unsupported comment attachment type. Allowed: ' . implode(', ', $allowed) . '.', 'data' => array());
        }
        $inspection = $this->projectManagementInspectUploadedFile($file);
        if (empty($inspection['success'])) {
            return array('success' => false, 'message' => (string) ($inspection['message'] ?? 'Unsafe upload content.'), 'data' => array());
        }

        $factorUserId = $this->verifiedFactorUserId($context);
        if ($factorUserId <= 0) {
            return array('success' => false, 'message' => 'Verified ERP uploader identity is required for comment attachment storage.', 'data' => array());
        }

        try {
            $serverName = bin2hex(random_bytes(18)) . '.' . $extension;
        } catch (\Throwable $e) {
            $serverName = uniqid('pm_comment_', true) . '.' . $extension;
        }

        try {
            $stored = (new ProjectManagementStorageService())->storeUploadedFile($file, $factorUserId, 'comments', $commentId, 'attachments', $serverName);
            $fullPath = (string) ($stored['absolute_path'] ?? '');
            $relativeDirectory = str_replace('\\', '/', dirname((string) ($stored['storage_reference'] ?? '')));
        } catch (\Throwable $e) {
            log_message('error', 'PMS comment attachment storage failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to prepare PMS comment attachment storage.', 'data' => array());
        }

        $clientName = $this->projectManagementSafeDownloadName((string) $file->getClientName(), $serverName);
        $mime = (string) ($inspection['mime_type'] ?? '');

        return array(
            'success' => true,
            'message' => 'Comment attachment stored.',
            'data' => array(
                'storage_reference' => (string) ($stored['storage_reference'] ?? ($relativeDirectory . '/' . $serverName)),
                'file_name' => $serverName,
                'original_file_name' => $clientName !== '' ? $clientName : $serverName,
                'mime_type' => $mime,
                'file_size' => (int) filesize($fullPath),
                'checksum_sha256' => (string) hash_file('sha256', $fullPath),
            ),
        );
    }

    private function resolveStoredCommentAttachmentPath(string $storageReference): string
    {
        return (new ProjectManagementStorageService())->resolveExistingPath($storageReference);
    }

    private function removeStoredCommentAttachmentFile(array $file): void
    {
        $path = $this->resolveStoredCommentAttachmentPath((string) ($file['storage_reference'] ?? ''));
        if ($path !== '' && is_file($path)) {
            @unlink($path);
        }
    }

    private function storeIncomingDocumentFile(ProjectManagementModel $model, array $context, int $projectId): array
    {
        if ($projectId <= 0) {
            return array('success' => false, 'message' => 'Project is required before uploading a file.', 'data' => array());
        }

        $file = $this->request ? $this->request->getFile('file') : null;
        if (!$file || !$file->isValid()) {
            $message = $file ? (string) $file->getErrorString() : 'Choose a file to upload.';
            return array('success' => false, 'message' => $message ?: 'Choose a file to upload.', 'data' => array());
        }

        $settings = $model->getSettingsCenter($context);
        $documentRules = is_array($settings['company']['documents'] ?? null) ? $settings['company']['documents'] : array();
        $maxMb = max(1, min(100, (int) ($documentRules['max_file_mb'] ?? 25)));
        $maxBytes = $maxMb * 1024 * 1024;
        if ((int) $file->getSize() <= 0 || (int) $file->getSize() > $maxBytes) {
            return array('success' => false, 'message' => 'Files must be larger than 0 bytes and no more than ' . $maxMb . ' MB.', 'data' => array());
        }

        $extension = strtolower((string) $file->getClientExtension());
        $hasConfiguredExtensions = is_array($documentRules['allowed_extensions'] ?? null);
        $configuredExtensions = $hasConfiguredExtensions ? $documentRules['allowed_extensions'] : array();
        $allowed = $this->projectManagementSafeUploadExtensions($configuredExtensions, !$hasConfiguredExtensions);
        if ($extension === '' || !in_array($extension, $allowed, true)) {
            return array('success' => false, 'message' => 'Unsupported file type for this company. Allowed: ' . implode(', ', $allowed) . '.', 'data' => array());
        }
        $inspection = $this->projectManagementInspectUploadedFile($file);
        if (empty($inspection['success'])) {
            return array('success' => false, 'message' => (string) ($inspection['message'] ?? 'Unsafe upload content.'), 'data' => array());
        }

        $factorUserId = $this->verifiedFactorUserId($context);
        if ($factorUserId <= 0) {
            return array('success' => false, 'message' => 'Verified ERP uploader identity is required for document storage.', 'data' => array());
        }

        try {
            $serverName = bin2hex(random_bytes(18)) . '.' . $extension;
        } catch (\Throwable $e) {
            $serverName = uniqid('pm_doc_', true) . '.' . $extension;
        }

        try {
            $stored = (new ProjectManagementStorageService())->storeUploadedFile($file, $factorUserId, 'documents', $projectId, 'versions', $serverName);
            $fullPath = (string) ($stored['absolute_path'] ?? '');
            $relativeDirectory = str_replace('\\', '/', dirname((string) ($stored['storage_reference'] ?? '')));
        } catch (\Throwable $e) {
            log_message('error', 'PMS document storage failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to prepare PMS document storage.', 'data' => array());
        }

        $clientName = $this->projectManagementSafeDownloadName((string) $file->getClientName(), $serverName);
        $mime = (string) ($inspection['mime_type'] ?? '');

        return array(
            'success' => true,
            'message' => 'File stored.',
            'data' => array(
                'storage_reference' => (string) ($stored['storage_reference'] ?? ($relativeDirectory . '/' . $serverName)),
                'file_name' => $serverName,
                'original_file_name' => $clientName !== '' ? $clientName : $serverName,
                'mime_type' => $mime,
                'file_size' => (int) filesize($fullPath),
                'checksum_sha256' => (string) hash_file('sha256', $fullPath),
            ),
        );
    }

    private function resolveStoredDocumentPath(string $storageReference): string
    {
        return (new ProjectManagementStorageService())->resolveExistingPath($storageReference);
    }

    /**
     * Delete uploaded bytes only when no document row references them.
     * Post-commit response failures must never erase committed storage.
     */
    private function cleanupUncommittedDocumentUpload(ProjectManagementModel $model, array $file): void
    {
        $reference = trim((string) ($file['storage_reference'] ?? ''));
        if ($reference === '') {
            return;
        }
        if ($model->documentStorageReferenceExists($reference)) {
            return;
        }
        $this->removeStoredDocumentFile($file);
    }

    private function cleanupUncommittedCommentAttachment(ProjectManagementModel $model, array $file): void
    {
        $reference = trim((string) ($file['storage_reference'] ?? ''));
        if ($reference === '') {
            return;
        }
        if ($model->commentAttachmentStorageReferenceExists($reference)) {
            return;
        }
        $this->removeStoredCommentAttachmentFile($file);
    }

    private function removeStoredDocumentFile(array $file): void
    {
        $path = $this->resolveStoredDocumentPath((string) ($file['storage_reference'] ?? ''));
        if ($path !== '' && is_file($path)) {
            @unlink($path);
        }
    }

    private function verifiedFactorUserId(array $context): int
    {
        $id = (int) ($context['main_user_id'] ?? 0);
        if ($id <= 0) $id = (int) ($context['external_user_id'] ?? 0);
        if ($id <= 0) $id = (int) ($context['erp_user_id'] ?? 0);
        return $id;
    }

    private function withModel(callable $callback)
    {
        $loginError = $this->requireProjectManagementAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        try {
            return $callback($this->modelService(), $this->getProjectManagementContext());
        } catch (\RuntimeException $e) {
            return $this->projectManagementRuntimeExceptionResponse($e);
        } catch (\Throwable $e) {
            log_message('error', 'PMS API failed: ' . $e->getMessage());
            return $this->projectManagementJsonError(
                'PMS backend request failed. Check application logs.',
                500,
                (defined('ENVIRONMENT') && ENVIRONMENT === 'development') ? array('error' => $e->getMessage()) : array()
            );
        }
    }

    private function resultResponse(array $result)
    {
        return $this->projectManagementResultResponse($result);
    }

    private function modelService(): ProjectManagementModel
    {
        if ($this->projectManagementModel instanceof ProjectManagementModel) {
            return $this->projectManagementModel;
        }

        $this->projectManagementModel = new ProjectManagementModel();
        return $this->projectManagementModel;
    }
}
