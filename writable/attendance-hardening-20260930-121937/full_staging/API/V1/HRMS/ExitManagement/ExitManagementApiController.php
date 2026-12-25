<?php

namespace Api\V1\HRMS\ExitManagement;

use App\Models\HRMS\ExitManagement\ExitManagementModel;
use App\Models\HRMS\ExitManagement\ExitCaseWorkspaceModel;
use App\Models\HRMS\HRMSExitChecklistModel;
use App\Services\HRMS\ExitManagement\ExitPermissionResolver;
use App\Services\HRMS\ExitManagement\ExitPermissionService;
use App\Services\HRMS\ExitManagement\ExitReadinessService;
use App\Services\HRMS\ExitManagement\ExitStateMachineService;
use App\Services\HRMS\ExitManagement\ExitWithdrawalService;
use App\Services\HRMS\ExitManagement\ExitKnowledgeTransferService;
use App\Services\HRMS\ExitManagement\ExitTaskService;
use App\Services\HRMS\ExitManagement\ExitInterviewService;
use App\Services\HRMS\ExitManagement\ExitDocumentService;
use App\Services\HRMS\ExitManagement\ExitNotificationService;
use App\Services\HRMS\ExitManagement\ExitRequestIntakeService;
use App\Services\HRMS\ExitManagement\ExitSettlementService;
use App\Services\HRMS\ExitManagement\ExitClearanceDomainService;
use App\Services\HRMS\ExitManagement\ExitOffboardingService;
use App\Services\HRMS\ExitManagement\ExitOverviewDashboardService;

/** Canonical Exit case and clearance API. PHP 7.4 compatible. */
class ExitManagementApiController extends ExitBaseApiController
{
    /** @var ExitManagementModel */
    protected $exitModel;
    /** @var HRMSExitChecklistModel|null */
    protected $exitChecklistModel;
    /** @var ExitCaseWorkspaceModel */
    protected $caseWorkspaceModel;
    public function __construct()
    {
        parent::__construct();
        $this->exitModel = new ExitManagementModel();
        $this->caseWorkspaceModel = new ExitCaseWorkspaceModel();
        try { $this->exitChecklistModel = new HRMSExitChecklistModel(); }
        catch (\Throwable $e) { log_message('error', 'Exit checklist unavailable: ' . $e->getMessage()); $this->exitChecklistModel = null; }
    }
protected function exitTaskChecklistModel()
    {
        if ($this->exitChecklistModel === null) {
            throw new \InvalidArgumentException(
                'Exit checklist templates are unavailable. Deploy HRMSExitChecklistModel and run hrms_checklist_templates.sql.'
            );
        }

        return $this->exitChecklistModel;
    }

public function exits()
    {
        $guard = $this->requireHrmsAjaxLogin();
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $scope = $this->caseScope();
            $filters = $this->request->getGet();
            $filters = is_array($filters) ? $filters : array();
            $requestedView = trim((string) ($filters['view'] ?? ''));
            $effectiveMode = $scope['mode'];
            if ($requestedView === 'self' && ExitPermissionResolver::can($this->getHrmsPermissions(),'exit.self.view')) {
                $effectiveMode = 'self';
            } elseif ($requestedView === 'manager' && ExitPermissionResolver::can($this->getHrmsPermissions(),'exit.manager.view')) {
                $effectiveMode = 'manager';
            }
            $filters['_scope_mode'] = $effectiveMode;
            $filters['_actor_user_id'] = $this->getHrmsUserId();
            $filters['_can_view_confidential'] = ExitPermissionResolver::can($this->getHrmsPermissions(), 'exit.confidential.view');
            $rows = $scope['mode'] === 'none' ? array() : ($scope['mode'] === 'task'
                ? $this->exitModel->getDepartmentTaskCases($this->getHrmsBrandId(), $this->getHrmsUserId(), $scope['department_id'])
                : $this->exitModel->getExitRecords($this->getHrmsBrandId(), $filters));
            return array(
                'rows' => $rows,
                'scope_mode' => $effectiveMode,
                'department_task_scope' => $scope['mode'] === 'task',
                'capabilities' => $this->capabilities($scope),
            );
        }, 'Exit records loaded.');
    }

    /**
     * Exit Management → Overview dashboard (aggregated KPIs + upcoming exits).
     * Presentation-only; does not change Exit workflow state.
     */
    public function overviewDashboard()
    {
        $guard = $this->requireHrmsAjaxLogin();
        if ($guard) {
            return $guard;
        }

        return $this->safeJson(function () {
            $scope = $this->caseScope();
            $capabilities = $this->capabilities($scope);
            $filters = $this->request->getGet();
            $filters = is_array($filters) ? $filters : array();

            $service = new ExitOverviewDashboardService($this->exitModel);
            return $service->build(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $scope,
                $filters,
                $capabilities
            );
        }, 'Exit overview loaded.');
    }

public function offboardingMatrix()
    {
        $guard = $this->requireHrmsAjaxLogin();
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $scope = $this->caseScope();
            if (in_array((string) ($scope['mode'] ?? 'none'), array('none','task'), true)) {
                return array('rows'=>array(),'capabilities'=>$this->capabilities($scope));
            }

            $filters = (array) $this->request->getGet();
            $filters['limit'] = 200;
            $filters['_skip_checklist'] = 1;
            $filters['_scope_mode'] = (string) ($scope['mode'] ?? 'none');
            $filters['_actor_user_id'] = $this->getHrmsUserId();
            $filters['_can_view_confidential'] = ExitPermissionResolver::can($this->getHrmsPermissions(), 'exit.confidential.view');
            $rows = $this->exitModel->getExitRecords($this->getHrmsBrandId(), $filters);
            $operationalStatuses = array(
                'approved','notice_active','notice_period','clearance_pending','offboarding_active','final_day_review',
                'settlement_pending','final_settlement_pending','disputed','closure_ready','ready_to_exit'
            );
            $rows = array_values(array_filter($rows, function (array $row) use ($operationalStatuses) {
                return in_array((string) ($row['status'] ?? ''), $operationalStatuses, true);
            }));
            $ids = array_map(function (array $row) { return (int) ($row['id'] ?? 0); }, $rows);
            $summaries = (new ExitOffboardingService())->getMatrixSummaries($this->getHrmsBrandId(), $ids);
            foreach ($rows as &$row) {
                $id = (int) ($row['id'] ?? 0);
                $row['offboarding_summary'] = $summaries[$id] ?? array();
            }
            unset($row);

            return array(
                'rows' => $rows,
                'capabilities' => $this->capabilities($scope),
            );
        }, 'Exit offboarding workbench loaded.');
    }

public function auditEvents()
    {
        $guard=$this->guardIntent('exit.audit.view');
        if($guard){return $guard;}
        return $this->safeJson(function(){
            $filters=(array)$this->request->getGet();
            $filters['_can_view_confidential']=ExitPermissionResolver::can($this->getHrmsPermissions(),'exit.confidential.view');
            return array('rows'=>$this->caseWorkspaceModel->getBrandAuditEvents($this->getHrmsBrandId(),$filters));
        },'Exit audit events loaded.');
    }

public function saveKnowledgeTransferItem()
    {
        $login=$this->requireHrmsAjaxLogin();if($login){return $login;}
        $payload=$this->inputData();$exitId=$this->payloadId($payload,array('exit_id','id'));
        $scope=$this->caseScope();$permissions=$this->getHrmsPermissions();
        $allowed=ExitPermissionResolver::can($permissions,'exit.tasks.manage')
            || ExitPermissionResolver::can($permissions,'exit.manager.review')
            || ExitPermissionResolver::can($permissions,'exit.self.create');
        if(!$allowed){return $this->hrmsJsonError('You do not have permission to update Exit handover work.',403);}
        if(!(new ExitPermissionService())->canAccessCase($this->getHrmsBrandId(),$exitId,$this->getHrmsUserId(),$permissions,true)){return $this->hrmsJsonError('Exit case was not found.',404);}
        return $this->safeJson(function()use($payload,$exitId,$scope){
            $operation = trim((string) ($payload['operation'] ?? 'save'));
            if (in_array($operation, array('waive_plan', 'not_required_plan'), true)) {
                $status = $operation === 'waive_plan' ? 'waived' : 'not_required';
                (new ExitKnowledgeTransferService())->setPlanOutcome(
                    $this->getHrmsBrandId(),
                    $exitId,
                    $this->getHrmsUserId(),
                    $status,
                    (string) ($payload['reason'] ?? ''),
                    $scope['mode']
                );
            } else {
                (new ExitKnowledgeTransferService())->saveItem($this->getHrmsBrandId(),$exitId,$this->getHrmsUserId(),$payload,$scope['mode']);
            }
            $workspace=$this->caseWorkspaceModel->getCaseWorkspace($this->getHrmsBrandId(),$exitId);
            $workspace['closure_readiness']=(new ExitReadinessService())->evaluate($this->getHrmsBrandId(),$exitId);
            return array('workspace'=>$this->redactWorkspace($workspace,$scope['mode']));
        },'Knowledge-transfer plan updated.');
    }

public function requestTaskWaiver()
    {
        $guard=$this->guardIntent('exit.tasks.manage');if($guard){return $guard;}$payload=$this->inputData();$taskId=$this->payloadId($payload,array('task_id','id'));
        $scope=$this->departmentTaskScope();
        if($scope['task_only']&&!$this->exitModel->canManageNormalizedTask($this->getHrmsBrandId(),$taskId,$this->getHrmsUserId(),$scope['department_id'])){return $this->hrmsJsonError('This Exit task is not assigned to your department or user account.',403);}
        return $this->safeJson(function()use($payload,$taskId,$scope){
            $taskService=new ExitTaskService();
            $task=$taskService->getTask($this->getHrmsBrandId(),$taskId);
            $exitId=(int)($task['exit_record_id']??0);
            $perms=$this->getHrmsPermissions();
            $svc=new ExitPermissionService();
            $canCase=$svc->canAccessCase($this->getHrmsBrandId(),$exitId,$this->getHrmsUserId(),$perms,true);
            $canTask=$svc->hasTaskAssignment($this->getHrmsBrandId(),$exitId,$this->getHrmsUserId())
                || $this->exitModel->canManageNormalizedTask($this->getHrmsBrandId(),$taskId,$this->getHrmsUserId(),(int)($scope['department_id']??0));
            if(!$canCase && !$canTask){
                throw new \InvalidArgumentException('Exit case was not found.');
            }
            return array('waiver'=>$taskService->requestWaiver($this->getHrmsBrandId(),$taskId,$this->getHrmsUserId(),(string)($payload['reason']??'')));
        },'Task waiver requested.');
    }

public function decideTaskWaiver()
    {
        $guard=$this->guardIntent('exit.waivers.approve');if($guard){return $guard;}$payload=$this->inputData();$waiverId=$this->payloadId($payload,array('waiver_id','id'));
        return $this->safeJson(function()use($payload,$waiverId){
            $taskService=new ExitTaskService();
            $waiver=$taskService->getWaiver($this->getHrmsBrandId(),$waiverId);
            $this->assertCaseAccess((int)($waiver['exit_record_id']??0));
            return array('waiver'=>$taskService->decideWaiver($this->getHrmsBrandId(),$waiverId,$this->getHrmsUserId(),(string)($payload['decision']??''),(string)($payload['reason']??'')));
        },'Task waiver decision recorded.');
    }

public function exitCaseWorkspace($exitId)
    {
        $guard = $this->guardIntent('exit.view');
        if ($guard) { return $guard; }

        return $this->safeJson(function () use ($exitId) {
            $scope = $this->caseScope();
            $permissionService = new ExitPermissionService();
            $perms = $this->getHrmsPermissions();
            $brandId = $this->getHrmsBrandId();
            $actorId = $this->getHrmsUserId();
            $exitId = (int) $exitId;
            $fullAccess = $permissionService->canAccessCase($brandId, $exitId, $actorId, $perms, true);
            $taskProjection = !$fullAccess && $permissionService->canAccessTaskProjection($brandId, $exitId, $actorId, $perms);
            if (!$fullAccess && !$taskProjection) {
                throw new \InvalidArgumentException('Exit case was not found.');
            }
            $workspace = $this->caseWorkspaceModel->getCaseWorkspace($brandId, $exitId);
            if ($fullAccess) {
                $workspace['closure_readiness'] = (new ExitReadinessService())->evaluate($brandId, $exitId);
                $workspace = $this->gateEmployeeRelationsPayload($workspace, $perms);
                $workspace = $this->redactWorkspace($workspace, $scope['mode']);
            } else {
                $workspace = $this->redactWorkspace($workspace, 'task');
            }
            return array(
                'workspace' => $workspace,
                'capabilities' => $this->capabilities($scope),
                'access_mode' => $fullAccess ? $scope['mode'] : 'task_projection',
            );
        }, 'Exit case workspace loaded.');
    }

public function saveExitCaseReview()
    {
        $payload = $this->inputData();
        $reviewType = trim((string) ($payload['review_type'] ?? ''));
        $intent = $reviewType === 'employee_submission' ? 'exit.self.create'
            : ($reviewType === 'manager_review' ? 'exit.manager.review' : 'exit.cases.approve');
        $guard = $this->guardIntent($intent);
        if ($guard) { return $guard; }

        return $this->safeJson(function () use ($payload) {
            $exitId = $this->payloadId($payload, array('exit_id', 'id'));
            $scope = $this->caseScope();
            $this->assertCaseAccess($exitId);
            $workspace = $this->caseWorkspaceModel->saveReview(
                $this->getHrmsBrandId(),
                $exitId,
                $this->getHrmsUserId(),
                $payload
            );
            $workspace = $this->gateEmployeeRelationsPayload($workspace, $this->getHrmsPermissions());
            return array('workspace' => $this->redactWorkspace($workspace, $scope['mode']));
        }, 'Exit case input saved.');
    }

public function saveExitNoticeDetails()
    {
        $guard = $this->guardIntent('exit.cases.approve');
        if ($guard) { return $guard; }
        $payload = $this->inputData();

        return $this->safeJson(function () use ($payload) {
            $exitId = $this->payloadId($payload, array('exit_id', 'id'));
            $this->assertCaseAccess($exitId);
            $scope = $this->caseScope();
            $workspace = $this->caseWorkspaceModel->saveNoticeDetails(
                $this->getHrmsBrandId(),
                $exitId,
                $this->getHrmsUserId(),
                $payload
            );
            $workspace = $this->gateEmployeeRelationsPayload($workspace, $this->getHrmsPermissions());
            return array('workspace' => $this->redactWorkspace($workspace, $scope['mode']));
        }, 'Notice-period plan saved.');
    }

public function lookups()
    {
        $guard = $this->requireHrmsAjaxLogin();
        if ($guard) { return $guard; }
        return $this->safeJson(function () {
            $scope = $this->caseScope();
            if ($scope['mode'] === 'task' || $scope['mode'] === 'none') { return array('employees' => array()); }
            $lookups = $this->exitModel->getLookups($this->getHrmsBrandId());
            if ($scope['mode'] === 'full') { return $lookups; }
            $actor = $this->getHrmsUserId();
            $service = new ExitPermissionService();
            $lookups['employees'] = array_values(array_filter((array) ($lookups['employees'] ?? array()), function (array $employee) use ($scope,$actor,$service) {
                if ($scope['mode'] === 'self') { return (int) ($employee['id'] ?? 0) === $actor; }
                return $service->isReportingManager($this->getHrmsBrandId(),(int)($employee['id']??0),$actor);
            }));
            return $lookups;
        }, 'Exit lookups loaded.');
    }

public function exitChecklistRequirements()
    {
        $guard = $this->guardIntent('exit.settings.view');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            return array(
                'rows' => $this->exitTaskChecklistModel()->listRequirements($this->getHrmsBrandId(), $this->request->getGet()),
            );
        }, 'Exit checklist requirements loaded.');
    }

public function saveExitChecklistRequirement()
    {
        $guard = $this->guardIntent('exit.settings.manage');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $id = $this->exitTaskChecklistModel()->saveRequirement($this->getHrmsBrandId(), $this->inputData());
            return array('id' => $id);
        }, 'Exit checklist requirement saved.');
    }

public function deleteExitChecklistRequirement()
    {
        $guard = $this->guardIntent('exit.settings.manage');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $this->exitTaskChecklistModel()->deleteRequirement(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('id', 'requirement_id'))
            );
            return array('deleted' => true);
        }, 'Exit checklist requirement deleted.');
    }

public function createExitRecord()
    {
        $guard = $this->guardIntent('exit.cases.create');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $permissions = $this->getHrmsPermissions();
            $canCreateForOthers = ExitPermissionResolver::can($permissions, 'exit.cases.create');
            if (!$canCreateForOthers) {
                throw new \InvalidArgumentException(
                    'Employees cannot create Exit cases directly. Submit an Exit / Resignation Request from Requests.'
                );
            }
            // HR/management direct create path (employer-initiated and exceptional resignations).
            if (empty($payload['source_module'])) {
                $payload['source_module'] = 'exit_management';
            }
            $row = $this->exitModel->createExitRecord(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $payload
            );

            $this->caseWorkspaceModel->recordEvent(
                $this->getHrmsBrandId(),
                (int) ($row['id'] ?? 0),
                'exit.created',
                'Exit case created',
                'A governed exit case was created and submitted for review.',
                $this->getHrmsUserId(),
                'hr',
                'internal'
            );

            return array('row' => $row);
        }, 'Exit record created.');
    }

public function approveExitRecord()
    {
        $guard = $this->guardIntent('exit.cases.approve');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $exitId = $this->payloadId($payload, array('exit_id', 'id'));
            $this->assertCaseAccess($exitId);
            $workspace = $this->caseWorkspaceModel->assertApprovalReady($this->getHrmsBrandId(), $exitId);
            $payload = $this->caseWorkspaceModel->getApprovalPayloadDefaults($workspace, $payload);
            $row = $this->exitModel->approveExitRecord(
                $this->getHrmsBrandId(),
                $exitId,
                $this->getHrmsUserId(),
                $payload
            );

            $this->caseWorkspaceModel->recordEvent(
                $this->getHrmsBrandId(),
                (int) ($row['id'] ?? 0),
                'exit.approved',
                'Exit case approved',
                'Manager and HR reviews were completed and the last working date was approved.',
                $this->getHrmsUserId(),
                'hr',
                'internal'
            );

            return array('row' => $row);
        }, 'Exit approved.');
    }

public function rejectExitRecord()
    {
        $guard = $this->guardIntent('exit.cases.approve');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $exitId = $this->payloadId($payload, array('exit_id', 'id'));
            $this->assertCaseAccess($exitId);
            $row = $this->exitModel->rejectExitRecord(
                $this->getHrmsBrandId(),
                $exitId,
                $this->getHrmsUserId(),
                $payload
            );
            $this->caseWorkspaceModel->recordEvent(
                $this->getHrmsBrandId(),
                (int) ($row['id'] ?? 0),
                'exit.rejected',
                'Exit case rejected',
                (string) ($payload['reason'] ?? ($payload['review_note'] ?? 'The exit case was rejected.')),
                $this->getHrmsUserId(),
                'hr',
                'internal'
            );

            return array('row' => $row);
        }, 'Exit rejected.');
    }

public function startExitClearance()
    {
        $guard = $this->guardIntent('exit.clearance.manage');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $exitId = $this->payloadId($payload, array('exit_id', 'id'));
            $this->assertCaseAccess($exitId);
            $row = $this->exitModel->startExitClearance(
                $this->getHrmsBrandId(),
                $exitId,
                $this->getHrmsUserId(),
                $payload
            );
            $this->caseWorkspaceModel->recordEvent(
                $this->getHrmsBrandId(),
                (int) ($row['id'] ?? 0),
                'exit.clearance.started',
                'Exit clearance started',
                'The offboarding clearance checklist was activated.',
                $this->getHrmsUserId(),
                'hr',
                'internal'
            );

            return array('row' => $row);
        }, 'Exit clearance started.');
    }

    public function updateExitChecklistItem()
    {
        $guard = $this->guardIntent('exit.tasks.manage');
        if ($guard) { return $guard; }

        $payload = $this->inputData();
        $itemId = $this->payloadId($payload, array('item_id', 'id'));
        $scope = $this->departmentTaskScope();
        if ($scope['task_only'] && !$this->exitModel->canManageDepartmentTask(
            $this->getHrmsBrandId(), $itemId, $this->getHrmsUserId(), $scope['department_id']
        )) {
            return $this->hrmsJsonError('This clearance task is not assigned to your department or user account.', 403);
        }

        return $this->safeJson(function () use ($payload, $itemId, $scope) {
            $item = $this->exitModel->getChecklistItemById($this->getHrmsBrandId(), $itemId);
            $exitId = (int) ($item['exit_record_id'] ?? 0);
            if ($exitId <= 0) {
                throw new \InvalidArgumentException('Clearance task was not found.');
            }
            $perms = $this->getHrmsPermissions();
            $svc = new ExitPermissionService();
            $canCase = $svc->canAccessCase($this->getHrmsBrandId(), $exitId, $this->getHrmsUserId(), $perms, true);
            $deptScope = $this->departmentTaskScope();
            $canTask = $this->exitModel->canManageDepartmentTask(
                $this->getHrmsBrandId(), $itemId, $this->getHrmsUserId(), (int) ($deptScope['department_id'] ?? 0)
            );
            if (!$canCase && !$canTask) {
                throw new \InvalidArgumentException('Exit case was not found.');
            }
            $row = $this->exitModel->updateExitChecklistItem(
                $this->getHrmsBrandId(),
                $itemId,
                $this->getHrmsUserId(),
                $payload
            );
            $this->caseWorkspaceModel->recordEvent(
                $this->getHrmsBrandId(),
                (int) ($row['id'] ?? 0),
                'exit.clearance.task_updated',
                'Clearance task updated',
                'A clearance task was moved to ' . (string) ($payload['status'] ?? 'completed') . '.',
                $this->getHrmsUserId(),
                'department',
                'internal',
                array('item_id' => $itemId, 'status' => (string) ($payload['status'] ?? 'completed'))
            );

            return array('row' => $row);
        }, 'Checklist item updated.');
    }

    private function capabilities(array $scope): array
    {
        $permissions = $this->getHrmsPermissions();
        $mode = (string) ($scope['mode'] ?? (!empty($scope['task_only']) ? 'task' : 'full'));
        return array(
            'scope_mode' => $mode,
            'department_task_scope' => $mode === 'task',
            'can_create' => ExitPermissionResolver::can($permissions, 'exit.cases.create'),
            'can_approve' => ExitPermissionResolver::can($permissions, 'exit.cases.approve'),
            'can_manage_clearance' => ExitPermissionResolver::can($permissions, 'exit.clearance.manage'),
            'can_manage_tasks' => ExitPermissionResolver::can($permissions, 'exit.tasks.manage'),
            'can_manage_settlement' => ExitPermissionResolver::can($permissions, 'exit.settlement.manage'),
            'can_complete' => ExitPermissionResolver::can($permissions, 'exit.cases.complete'),
            'can_manage_settings' => ExitPermissionResolver::can($permissions, 'exit.settings.manage'),
            'can_view_settings' => ExitPermissionResolver::can($permissions, 'exit.settings.view'),
            'can_capture_employee_input' => ExitPermissionResolver::can($permissions, 'exit.self.create'),
            'can_submit_manager_review' => ExitPermissionResolver::can($permissions, 'exit.manager.review'),
            'can_submit_hr_review' => ExitPermissionResolver::can($permissions, 'exit.cases.approve'),
            'can_manage_notice' => ExitPermissionResolver::can($permissions, 'exit.cases.approve'),
            'can_view_self' => ExitPermissionResolver::can($permissions, 'exit.self.view'),
            // Product rule: employees start resignation via Requests, not Exit create.
            'can_create_self' => false,
            'has_self_exit_case' => (new ExitRequestIntakeService())->employeeHasVisibleExitCase(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId()
            ),
            'can_withdraw_self' => ExitPermissionResolver::can($permissions, 'exit.self.withdraw'),
            'can_view_manager_queue' => ExitPermissionResolver::can($permissions, 'exit.manager.view'),
            'can_review_manager' => ExitPermissionResolver::can($permissions, 'exit.manager.review'),
            'can_view_hr_inbox' => ExitPermissionResolver::can($permissions, 'exit.cases.view'),
            'can_view_workbench' => ExitPermissionResolver::can($permissions, 'exit.workbench.view'),
            'can_view_department_tasks' => ExitPermissionResolver::can($permissions, 'exit.department_tasks.view'),
            'can_view_documents' => ExitPermissionResolver::can($permissions, 'exit.documents.view'),
            'can_view_insights' => ExitPermissionResolver::can($permissions, 'exit.insights.view'),
            'can_view_audit' => ExitPermissionResolver::can($permissions, 'exit.audit.view'),
            'can_view_confidential' => ExitPermissionResolver::can($permissions, 'exit.confidential.view'),
            'can_open_employee_relations' => ExitPermissionResolver::can($permissions, 'exit.cases.approve') && (
                \App\Services\HRMS\HrCases\HrCasePermissionResolver::can($permissions, 'hr_cases.manage')
                || \App\Services\HRMS\HrCases\HrCasePermissionResolver::can($permissions, 'hr_cases.triage')
                || ExitPermissionResolver::can($permissions, 'exit.manage')
            ),
            'can_approve_waiver' => ExitPermissionResolver::can($permissions, 'exit.waivers.approve'),
            'can_reverse' => ExitPermissionResolver::can($permissions, 'exit.cases.reverse'),
        );
    }

private function caseScope(): array
    {
        $context = $this->getHrmsContext();
        return array(
            'mode' => (new ExitPermissionService())->scopeMode($this->getHrmsPermissions()),
            'department_id' => (int) ($context['department_id'] ?? 0),
        );
    }

private function departmentTaskScope(): array
    {
        $permissions = $this->getHrmsPermissions();
        $taskPermission = ExitPermissionResolver::hasAny($permissions, array('exit.department_tasks.view', 'exit.department_tasks.manage'));
        $fullPermission = ExitPermissionResolver::hasAny($permissions, array(
            '*', 'exit.view', 'exit.manage', 'exit.cases.create', 'exit.cases.approve',
            'exit.clearance.manage', 'exit.settlement.manage', 'exit.cases.complete',
            'exit.settings.view', 'exit.settings.manage',
        ));
        $context = $this->getHrmsContext();
        return array(
            'task_only' => $taskPermission && !$fullPermission,
            'department_id' => (int) ($context['user']['department_id'] ?? ($context['department_id'] ?? 0)),
        );
    }

public function markExitSettlementPending()
    {
        $guard = $this->guardIntent('exit.settlement.manage');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $exitId = $this->payloadId($payload, array('exit_id', 'id'));
            $this->assertCaseAccess($exitId);
            $row = $this->exitModel->markExitSettlementPending(
                $this->getHrmsBrandId(),
                $exitId,
                $this->getHrmsUserId(),
                $payload
            );
            $this->caseWorkspaceModel->recordEvent(
                $this->getHrmsBrandId(),
                (int) ($row['id'] ?? 0),
                'exit.settlement.pending',
                'Final settlement requested',
                'Clearance was completed and the exit case moved to final settlement.',
                $this->getHrmsUserId(),
                'hr',
                'internal'
            );

            return array('row' => $row);
        }, 'Exit moved to final settlement.');
    }

    public function saveExitSettlementLine()
    {
        $guard = $this->guardIntent('exit.settlement.manage');
        if ($guard) { return $guard; }
        return $this->safeJson(function () {
            $payload = $this->inputData();
            $exitId = $this->payloadId($payload, array('exit_id', 'id'));
            $this->assertCaseAccess($exitId);
            $settlement = (new ExitSettlementService())->saveLine(
                $this->getHrmsBrandId(),
                $exitId,
                $this->getHrmsUserId(),
                $payload
            );
            return array(
                'settlement' => $settlement,
                'workspace' => $this->caseWorkspaceModel->getCaseWorkspace($this->getHrmsBrandId(), $exitId),
            );
        }, 'Settlement line saved.');
    }

    public function deleteExitSettlementLine()
    {
        $guard = $this->guardIntent('exit.settlement.manage');
        if ($guard) { return $guard; }
        return $this->safeJson(function () {
            $payload = $this->inputData();
            $exitId = $this->payloadId($payload, array('exit_id', 'id'));
            $lineId = (int) ($payload['line_id'] ?? $payload['settlement_line_id'] ?? 0);
            $this->assertCaseAccess($exitId);
            $settlement = (new ExitSettlementService())->deleteLine(
                $this->getHrmsBrandId(),
                $exitId,
                $this->getHrmsUserId(),
                $lineId
            );
            return array(
                'settlement' => $settlement,
                'workspace' => $this->caseWorkspaceModel->getCaseWorkspace($this->getHrmsBrandId(), $exitId),
            );
        }, 'Settlement line deleted.');
    }

    public function transitionExitSettlement()
    {
        $guard = $this->guardIntent('exit.settlement.manage');
        if ($guard) { return $guard; }
        return $this->safeJson(function () {
            $payload = $this->inputData();
            $exitId = $this->payloadId($payload, array('exit_id', 'id'));
            $action = trim((string) ($payload['action'] ?? ''));
            $this->assertCaseAccess($exitId);
            $settlement = (new ExitSettlementService())->transition(
                $this->getHrmsBrandId(),
                $exitId,
                $this->getHrmsUserId(),
                $action,
                $payload
            );
            $workspace = $this->caseWorkspaceModel->getCaseWorkspace($this->getHrmsBrandId(), $exitId);
            $workspace['closure_readiness'] = (new ExitReadinessService())->evaluate($this->getHrmsBrandId(), $exitId);
            return array('settlement' => $settlement, 'workspace' => $workspace);
        }, 'Settlement updated.');
    }

    public function saveExitClearanceAsset()
    {
        $guard = $this->guardIntent('exit.clearance.manage');
        if ($guard) { return $guard; }
        return $this->safeJson(function () {
            $payload = $this->inputData();
            $exitId = $this->payloadId($payload, array('exit_id', 'id'));
            $this->assertCaseAccess($exitId);
            $assets = (new ExitClearanceDomainService())->saveAsset(
                $this->getHrmsBrandId(),
                $exitId,
                $this->getHrmsUserId(),
                $payload
            );
            return array(
                'assets' => $assets,
                'workspace' => $this->caseWorkspaceModel->getCaseWorkspace($this->getHrmsBrandId(), $exitId),
            );
        }, 'Asset clearance item saved.');
    }

    public function deleteExitClearanceAsset()
    {
        $guard = $this->guardIntent('exit.clearance.manage');
        if ($guard) { return $guard; }
        return $this->safeJson(function () {
            $payload = $this->inputData();
            $exitId = $this->payloadId($payload, array('exit_id', 'id'));
            $assetId = (int) ($payload['asset_id'] ?? $payload['id'] ?? 0);
            $this->assertCaseAccess($exitId);
            $assets = (new ExitClearanceDomainService())->deleteAsset(
                $this->getHrmsBrandId(),
                $exitId,
                $this->getHrmsUserId(),
                $assetId
            );
            return array(
                'assets' => $assets,
                'workspace' => $this->caseWorkspaceModel->getCaseWorkspace($this->getHrmsBrandId(), $exitId),
            );
        }, 'Asset clearance item deleted.');
    }

    public function confirmExitClearanceDomain()
    {
        $guard = $this->guardIntent('exit.clearance.manage');
        if ($guard) { return $guard; }
        return $this->safeJson(function () {
            $payload = $this->inputData();
            $exitId = $this->payloadId($payload, array('exit_id', 'id'));
            $domain = trim((string) ($payload['domain'] ?? ''));
            $this->assertCaseAccess($exitId);
            $result = (new ExitClearanceDomainService())->confirmDomain(
                $this->getHrmsBrandId(),
                $exitId,
                $this->getHrmsUserId(),
                $domain,
                $payload
            );
            $workspace = $this->caseWorkspaceModel->getCaseWorkspace($this->getHrmsBrandId(), $exitId);
            $workspace['closure_readiness'] = (new ExitReadinessService())->evaluate($this->getHrmsBrandId(), $exitId);
            return array('domain' => $result, 'workspace' => $workspace);
        }, 'Clearance confirmation saved.');
    }

    private function assertCaseAccess(int $exitId): void
    {
        if (!(new ExitPermissionService())->canAccessCase(
            $this->getHrmsBrandId(),
            $exitId,
            $this->getHrmsUserId(),
            $this->getHrmsPermissions(),
            true
        )) {
            throw new \InvalidArgumentException('Exit case was not found.');
        }
    }

    /**
     * Strip Employee Relations allegation/evidence detail unless the actor holds ER view rights.
     */
    private function gateEmployeeRelationsPayload(array $workspace, array $permissions): array
    {
        $canViewEr = false;
        if (class_exists('\\App\\Services\\HRMS\\HrCases\\HrCasePermissionResolver')) {
            $canViewEr = \App\Services\HRMS\HrCases\HrCasePermissionResolver::can($permissions, 'hr_cases.view')
                || \App\Services\HRMS\HrCases\HrCasePermissionResolver::can($permissions, 'hr_cases.manage')
                || \App\Services\HRMS\HrCases\HrCasePermissionResolver::can($permissions, 'hr_cases.triage')
                || \App\Services\HRMS\HrCases\HrCasePermissionResolver::can($permissions, 'hr_cases.investigate');
        }
        if ($canViewEr) {
            return $workspace;
        }
        $er = (array) ($workspace['employee_relations'] ?? array());
        $safeLinks = array();
        foreach ((array) ($er['links'] ?? array()) as $link) {
            if (!is_array($link)) {
                continue;
            }
            $safeLinks[] = array(
                'link_id' => $link['link_id'] ?? null,
                'id' => $link['id'] ?? null,
                'case_number' => $link['case_number'] ?? null,
                'status' => $link['status'] ?? null,
                'case_type_key' => $link['case_type_key'] ?? null,
                'linked_at' => $link['linked_at'] ?? null,
                'retention_review_status' => $link['retention_review_status'] ?? null,
                'retention_requires_employee_withdrawal' => $link['retention_requires_employee_withdrawal'] ?? 0,
            );
        }
        $workspace['employee_relations'] = array(
            'links' => $safeLinks,
            'active_count' => (int) ($er['active_count'] ?? 0),
            'latest' => !empty($safeLinks) ? $safeLinks[0] : null,
            'details_redacted' => true,
        );
        return $workspace;
    }

public function completeExitRecord()
    {
        $guard = $this->guardIntent('exit.cases.complete');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $exitId = $this->payloadId($payload, array('exit_id', 'id'));
            $this->assertCaseAccess($exitId);
            $row = $this->exitModel->completeExitRecord(
                $this->getHrmsBrandId(),
                $exitId,
                $this->getHrmsUserId(),
                $payload
            );

            $this->caseWorkspaceModel->recordEvent(
                $this->getHrmsBrandId(),
                (int) ($row['id'] ?? 0),
                'exit.completed',
                'Exit completed',
                'The exit was completed through the governed Employee Master handoff.',
                $this->getHrmsUserId(),
                'hr',
                'internal'
            );

            return array('row' => $row);
        }, 'Exit completed.');
    }

public function caseReadiness($exitId)
    {
        $guard = $this->guardIntent('exit.view');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($exitId) {
            $this->assertCaseAccess((int) $exitId);
            return array('readiness'=>(new ExitReadinessService())->evaluate($this->getHrmsBrandId(),(int)$exitId));
        }, 'Exit closure readiness loaded.');
    }

public function transitionExitCase()
    {
        $login=$this->requireHrmsAjaxLogin();
        if($login){return $login;}
        $payload=$this->inputData();
        $exitId=$this->payloadId($payload,array('exit_id','id'));
        $target=trim((string)($payload['target_status']??''));
        $resumeTo=trim((string)($payload['resume_to']??''));
        $intent='exit.cases.approve';
        // Governed resume must never inherit manager intent merely because the resume target is manager_review.
        $casePreview=$this->exitModel->getExitById($this->getHrmsBrandId(),$exitId);
        $currentStatus=is_array($casePreview)?(string)($casePreview['status']??''):'';
        $isResume=($currentStatus==='on_hold' && ($resumeTo!=='' || $target!=='on_hold'));
        if($isResume){
            $intent='exit.cases.approve';
            if($resumeTo!=='' && $target===''){ $target=$resumeTo; }
        }        elseif($target==='withdrawal_pending'){$intent='exit.self.withdraw';}
        elseif($target==='reversed'){$intent='exit.cases.reverse';}
        elseif($target==='completed'){$intent='exit.cases.complete';}
        elseif($target==='closure_ready'){$intent='exit.cases.complete';}
        elseif(in_array($target,array('manager_review','returned'),true)){$intent='exit.manager.review';}
        if($target==='closure_ready'){
            $perms=$this->getHrmsPermissions();
            if(!ExitPermissionResolver::can($perms,'exit.cases.complete')
                && !ExitPermissionResolver::can($perms,'exit.cases.approve')
                && !ExitPermissionResolver::can($perms,'exit.manage')){
                return $this->hrmsJsonError('You do not have permission to mark this Exit case Closure Ready.',403);
            }
        }elseif(!ExitPermissionResolver::can($this->getHrmsPermissions(),$intent)){
            return $this->hrmsJsonError('You do not have permission for this Exit transition.',403);
        }
        if($target==='reversed'){
            return $this->hrmsJsonError('Direct reversal is disabled until the governed Employee Master assignment and ERP HRMS-access compensation workflow is approved.',409);
        }
        $scope=$this->caseScope();
        if(!(new ExitPermissionService())->canAccessCase($this->getHrmsBrandId(),$exitId,$this->getHrmsUserId(),$this->getHrmsPermissions(),true)){
            return $this->hrmsJsonError('Exit case was not found.',404);
        }
        return $this->safeJson(function()use($payload,$exitId,$target,$scope,$resumeTo){
            if($target==='withdrawal_pending'){
                $case=$this->exitModel->getExitById($this->getHrmsBrandId(),$exitId);
                if((string)($case['exit_type']??'')!=='resignation'){
                    throw new \LogicException('Withdrawal is available only for resignation cases.');
                }
            }
            if($target==='completed'){
                // Never allow raw SM completion — readiness and Employee Master handoff must run.
                return array('row'=>$this->exitModel->completeExitRecord(
                    $this->getHrmsBrandId(),
                    $exitId,
                    $this->getHrmsUserId(),
                    $payload
                ));
            }
            if($target==='closure_ready'){
                $payload['ip_address']=$this->request->getIPAddress();
                $row=$this->exitModel->markExitClosureReady(
                    $this->getHrmsBrandId(),
                    $exitId,
                    $this->getHrmsUserId(),
                    $payload
                );
                $workspace=$this->caseWorkspaceModel->getCaseWorkspace($this->getHrmsBrandId(),$exitId);
                $workspace=$this->redactWorkspace($workspace,$scope['mode']);
                return array('row'=>$row,'workspace'=>$workspace);
            }
            if($target==='withdrawn'){
                return array('row'=>(new ExitWithdrawalService())->approve($this->getHrmsBrandId(),$exitId,$this->getHrmsUserId(),(string)($payload['reason']??''),array('ip_address'=>$this->request->getIPAddress())));
            }
            if($target==='withdrawal_declined'){
                return array('row'=>(new ExitWithdrawalService())->decline($this->getHrmsBrandId(),$exitId,$this->getHrmsUserId(),(string)($payload['reason']??''),array('ip_address'=>$this->request->getIPAddress())));
            }
            $row=(new ExitStateMachineService())->transition(
                $this->getHrmsBrandId(),$exitId,$this->getHrmsUserId(),$target,(string)($payload['reason']??''),
                array('expected_version'=>(int)($payload['expected_version']??0),'actor_role'=>$scope['mode']==='self'?'employee':($scope['mode']==='manager'?'manager':'hr'),'visibility'=>$scope['mode']==='self'?'employee':'internal','resume_to'=>$resumeTo!==''?$resumeTo:(string)($payload['resume_to']??''),'ip_address'=>$this->request->getIPAddress())
            );
            return array('row'=>$row);
        },'Exit case transition completed.');
    }

public function saveExitInterview()
    {
        $payload=$this->inputData();
        $scope=$this->caseScope();
        $selfMode=$scope['mode']==='self';
        if($selfMode){
            $guard=$this->guardIntent('exit.self.create');
        }else{
            $guard=$this->guardIntent('exit.cases.approve');
        }
        if($guard){return $guard;}
        return $this->safeJson(function()use($payload,$scope,$selfMode){
            $exitId=$this->payloadId($payload,array('exit_id','id'));
            $this->assertCaseAccess($exitId);
            $payload['include_hr_fields']=!$selfMode;
            if($selfMode){
                unset($payload['interviewer_user_id'],$payload['visibility']);
                $payload['status']=in_array((string)($payload['status']??''),array('draft','in_progress','completed'),true)?(string)$payload['status']:'in_progress';
            }
            $interview=(new ExitInterviewService())->save($this->getHrmsBrandId(),$exitId,$this->getHrmsUserId(),$payload);
            $workspace=$this->caseWorkspaceModel->getCaseWorkspace($this->getHrmsBrandId(),$exitId);
            $workspace=$this->gateEmployeeRelationsPayload($workspace,$this->getHrmsPermissions());
            $workspace=$this->redactWorkspace($workspace,$scope['mode']);
            return array('exit_interview'=>$interview,'workspace'=>$workspace);
        },'Exit interview saved.');
    }

    /** Create / link an Employee Relations case from Exit without stopping Exit. */
    public function createHrCaseFromExit()
    {
        $guard = $this->guardIntent('exit.cases.approve');
        if ($guard) {
            return $guard;
        }
        if (!\App\Services\HRMS\HrCases\HrCasePermissionResolver::can($this->getHrmsPermissions(), 'hr_cases.manage')
            && !\App\Services\HRMS\HrCases\HrCasePermissionResolver::can($this->getHrmsPermissions(), 'hr_cases.triage')
            && !ExitPermissionResolver::can($this->getHrmsPermissions(), 'exit.manage')) {
            return $this->hrmsJsonError('You do not have permission to open an HR Case from Exit.', 403);
        }
        $payload = $this->inputData();
        return $this->safeJson(function () use ($payload) {
            $exitId = $this->payloadId($payload, array('exit_id', 'id'));
            $scope = $this->caseScope();
            if (!(new ExitPermissionService())->canAccessCase($this->getHrmsBrandId(), $exitId, $this->getHrmsUserId(), $this->getHrmsPermissions(), true)) {
                throw new \InvalidArgumentException('Exit case was not found.');
            }
            $result = (new \App\Services\HRMS\HrCases\HrCaseReferralService())->createFromExit(
                $this->getHrmsBrandId(),
                $exitId,
                $this->getHrmsUserId(),
                $payload
            );
            return $result;
        }, 'HR Case linked from Exit.');
    }

public function saveExitDocument()
    {
        $guard=$this->guardIntent('exit.documents.view');
        if($guard){return $guard;}
        if(!ExitPermissionResolver::can($this->getHrmsPermissions(),'exit.settlement.manage')
            && !ExitPermissionResolver::can($this->getHrmsPermissions(),'exit.cases.approve')
            && !ExitPermissionResolver::can($this->getHrmsPermissions(),'exit.manage')){
            return $this->hrmsJsonError('You do not have permission to manage Exit documents.',403);
        }
        $payload=$this->inputData();
        return $this->safeJson(function()use($payload){
            $exitId=$this->payloadId($payload,array('exit_id','id'));
            $scope=$this->caseScope();
            if(!(new ExitPermissionService())->canAccessCase($this->getHrmsBrandId(),$exitId,$this->getHrmsUserId(),$this->getHrmsPermissions(),true)){
                throw new \InvalidArgumentException('Exit case was not found.');
            }
            $docs=(new ExitDocumentService())->saveMetadata($this->getHrmsBrandId(),$exitId,$this->getHrmsUserId(),$payload);
            $workspace=$this->caseWorkspaceModel->getCaseWorkspace($this->getHrmsBrandId(),$exitId);
            $workspace=$this->redactWorkspace($workspace,$scope['mode']);
            return array_merge($docs,array('workspace'=>$workspace));
        },'Exit document saved.');
    }

public function acknowledgeExitDocument()
    {
        $guard=$this->guardIntent('exit.self.view');
        if($guard){return $guard;}
        $payload=$this->inputData();
        return $this->safeJson(function()use($payload){
            $exitId=$this->payloadId($payload,array('exit_id','id'));
            $scope=$this->caseScope();
            if(!(new ExitPermissionService())->canAccessCase($this->getHrmsBrandId(),$exitId,$this->getHrmsUserId(),$this->getHrmsPermissions(),true)){
                throw new \InvalidArgumentException('Exit case was not found.');
            }
            $payload['ip_address']=$this->request->getIPAddress();
            $ack=(new ExitDocumentService())->acknowledge($this->getHrmsBrandId(),$exitId,$this->getHrmsUserId(),$payload);
            $workspace=$this->caseWorkspaceModel->getCaseWorkspace($this->getHrmsBrandId(),$exitId);
            $workspace=$this->redactWorkspace($workspace,$scope['mode']);
            return array_merge($ack,array('workspace'=>$workspace));
        },'Exit document acknowledged.');
    }

    public function recordExitAcknowledgementOutcome()
    {
        $guard=$this->guardIntent('exit.documents.view');
        if($guard){return $guard;}
        $payload=$this->inputData();
        return $this->safeJson(function()use($payload){
            $exitId=$this->payloadId($payload,array('exit_id','id'));
            $scope=$this->caseScope();
            if($scope['mode']==='self'||$scope['mode']==='none'){
                throw new \InvalidArgumentException('Not authorised to record acknowledgement outcomes.');
            }
            if(!(new ExitPermissionService())->canAccessCase($this->getHrmsBrandId(),$exitId,$this->getHrmsUserId(),$this->getHrmsPermissions(),true)){
                throw new \InvalidArgumentException('Exit case was not found.');
            }
            $payload['ip_address']=$this->request->getIPAddress();
            $ack=(new ExitDocumentService())->recordAcknowledgementOutcome($this->getHrmsBrandId(),$exitId,$this->getHrmsUserId(),$payload);
            $workspace=$this->caseWorkspaceModel->getCaseWorkspace($this->getHrmsBrandId(),$exitId);
            $workspace=$this->redactWorkspace($workspace,$scope['mode']);
            return array_merge($ack,array('workspace'=>$workspace));
        },'Acknowledgement outcome recorded.');
    }

private function redactWorkspace(array $workspace,string $mode): array
    {
        if($mode==='full'){return $workspace;}
        if(isset($workspace['row']['rehire_note'])){unset($workspace['row']['rehire_note']);}
        if(!empty($workspace['exit_interview'])){
            $workspace['exit_interview']=(new ExitInterviewService())->redactForMode((array)$workspace['exit_interview'],$mode);
        }
        if($mode==='self'){
            $workspace['employee_relations']=array('links'=>array(),'active_count'=>0,'latest'=>null);
            $retention=(array)($workspace['retention_summary']??array());
            $workspace['retention_summary']=array(
                'has_linked_case'=>!empty($retention['has_linked_case']),
                'review_status'=>(string)($retention['review_status']??''),
                'employee_decision'=>(string)($retention['employee_decision']??''),
                'intervention_label'=>(string)($retention['intervention_label']??''),
                'requires_employee_withdrawal'=>!empty($retention['requires_employee_withdrawal']),
                'withdrawal_pending'=>!empty($retention['withdrawal_pending']),
                'retained'=>!empty($retention['retained']),
            );
            $safeReviews=array();
            foreach(array('employee_submission','manager_review','hr_review') as $key){
                $review=$workspace['reviews'][$key]??null;
                $safeReviews[$key]=$review?array('review_type'=>$key,'status'=>$review['status']??'submitted','submitted_at'=>$review['submitted_at']??null):null;
            }
            $workspace['reviews']=$safeReviews;
            $workspace['review_history']=array_values(array_filter((array)($workspace['review_history']??array()),function(array $row){return (string)($row['review_type']??'')==='employee_submission';}));
            if(isset($workspace['notice']['hr_note'])){unset($workspace['notice']['hr_note']);}
            $workspace['timeline']=array_values(array_filter((array)($workspace['timeline']??array()),function(array $event){return (string)($event['visibility']??'internal')==='employee';}));
            $workspace['documents']=array_values(array_filter((array)($workspace['documents']??array()),function(array $row){return !empty($row['employee_visible']);}));
            $workspace['access_actions']=array_map(function(array $row){return array('module_key'=>$row['module_key']??'hrms','action_key'=>$row['action_key']??'','scheduled_for'=>$row['scheduled_for']??null,'status'=>$row['status']??'scheduled','executed_at'=>$row['executed_at']??null);},(array)($workspace['access_actions']??array()));
            $workspace['integrations']=array_map(function(array $row){return array('integration_module'=>$row['integration_module']??'','purpose_key'=>$row['purpose_key']??'','status'=>$row['status']??'integration_unavailable','updated_at'=>$row['updated_at']??null);},(array)($workspace['integrations']??array()));
        }elseif($mode==='manager'){
            $workspace['employee_relations']=array('links'=>array(),'active_count'=>0,'latest'=>null);
            $workspace['retention_summary']=array();
            if(isset($workspace['reviews']['hr_review'])){$workspace['reviews']['hr_review']=$workspace['reviews']['hr_review']?array('status'=>$workspace['reviews']['hr_review']['status']??'submitted','submitted_at'=>$workspace['reviews']['hr_review']['submitted_at']??null):null;}
            $workspace['timeline']=array_values(array_filter((array)($workspace['timeline']??array()),function(array $event){return !in_array((string)($event['visibility']??'internal'),array('restricted','highly_restricted'),true);}));
            $workspace['integrations']=array_map(function(array $row){return array('integration_module'=>$row['integration_module']??'','purpose_key'=>$row['purpose_key']??'','status'=>$row['status']??'integration_unavailable','updated_at'=>$row['updated_at']??null);},(array)($workspace['integrations']??array()));
        }elseif($mode==='task'){
            $workspace['employee_relations']=array('links'=>array(),'active_count'=>0,'latest'=>null);
            $workspace['retention_summary']=array();
            $actor=$this->getHrmsUserId();
            $context=$this->getHrmsContext();$departmentId=(int)($context['user']['department_id']??($context['department_id']??0));
            $safeRow=array();
            foreach(array('id','case_number','user_id','employee_name','employee_code','department_name','designation_name','status','current_stage','requested_last_working_date','approved_last_working_date','progress_percent','next_action') as $key){if(array_key_exists($key,(array)($workspace['row']??array()))){$safeRow[$key]=$workspace['row'][$key];}}
            // Never expose confidential reason / internal notes on task projections.
            unset($safeRow['exit_reason'],$safeRow['reason'],$safeRow['reason_details'],$safeRow['internal_note'],$safeRow['hr_note'],$safeRow['rehire_note']);
            $safeRow['checklist']=array();$workspace['row']=$safeRow;
            $workspace['reviews']=array();$workspace['review_history']=array();
            $notice=(array)($workspace['notice']??array());$workspace['notice']=array('status'=>$notice['status']??'draft','proposed_last_working_date'=>$notice['proposed_last_working_date']??null,'approved_last_working_date'=>$notice['approved_last_working_date']??null);
            $workspace['timeline']=array_values(array_filter((array)($workspace['timeline']??array()),function(array $event){return (string)($event['visibility']??'internal')==='task_participant';}));
            $workspace['tasks']=array_values(array_filter((array)($workspace['tasks']??array()),function(array $row)use($actor,$departmentId){return (int)($row['owner_user_id']??0)===$actor||(empty($row['owner_user_id'])&&$departmentId>0&&(int)($row['owner_department_id']??0)===$departmentId);}));
            $allowedTaskIds=array();foreach((array)$workspace['tasks'] as $task){$allowedTaskIds[(int)($task['id']??0)]=true;}
            $workspace['waivers']=array_values(array_filter((array)($workspace['waivers']??array()),function(array $row)use($allowedTaskIds){return isset($allowedTaskIds[(int)($row['task_id']??0)]);}));
            $transfer=(array)($workspace['knowledge_transfer']??array());
            $transfer['items']=array_values(array_filter((array)($transfer['items']??array()),function(array $row)use($actor){return (int)($row['recipient_user_id']??0)===$actor;}));
            if(isset($transfer['plan'])&&is_array($transfer['plan'])){$transfer['plan']=array('id'=>$transfer['plan']['id']??0,'status'=>$transfer['plan']['status']??'draft');}
            $workspace['knowledge_transfer']=$transfer;
            $allowedStreams=array();foreach((array)$workspace['tasks'] as $task){$allowedStreams[(int)($task['workstream_id']??0)]=true;}
            if(!empty($transfer['items'])){foreach((array)($workspace['workstreams']??array()) as $stream){if((string)($stream['workstream_key']??'')==='knowledge_transfer'){$allowedStreams[(int)($stream['id']??0)]=true;}}}
            $workspace['workstreams']=array_values(array_filter((array)($workspace['workstreams']??array()),function(array $row)use($allowedStreams){return isset($allowedStreams[(int)($row['id']??0)]);}));
            $workspace['integrations']=array();$workspace['access_actions']=array();$workspace['documents']=array();$workspace['acknowledgements']=array();$workspace['readiness']=array();
            // Keep authoritative closure gates for task-scope operators who can still open Closure;
            // only strip if evaluate payload is absent. Never leave callers with silent empty gates.
            if (empty($workspace['closure_readiness']) || !is_array($workspace['closure_readiness'])) {
                unset($workspace['closure_readiness']);
            }
        }
        return $workspace;
    }
}
