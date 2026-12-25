<?php

namespace Api\V1\HRMS\ExitManagementV2;

use App\Models\HRMS\ExitManagementV2\ExitManagementV2Model;
use App\Services\HRMS\ExitManagementV2\ExitWorkflowService;
use App\Services\HRMS\ExitManagementV2\ExitTaskService;
use App\Services\HRMS\ExitManagementV2\ExitReadinessService;
use App\Services\HRMS\ExitManagementV2\ExitCompletionService;
use App\Services\HRMS\ExitManagementV2\ExitRequestIntakeService;

/**
 * Exit Management V2 foundation API.
 *
 * This controller intentionally exposes a small action surface. UI-specific APIs
 * can be added after the V2 design is accepted without changing the core workflow.
 */
class ExitManagementV2ApiController extends ExitV2BaseApiController
{
    /** @var ExitManagementV2Model */
    protected $model;
    /** @var ExitWorkflowService */
    protected $workflow;
    /** @var ExitTaskService */
    protected $tasks;
    /** @var ExitReadinessService */
    protected $readinessService;
    /** @var ExitCompletionService */
    protected $completion;
    /** @var ExitRequestIntakeService */
    protected $requestIntake;

    public function __construct()
    {
        parent::__construct();
        $this->model = new ExitManagementV2Model();
        $this->workflow = new ExitWorkflowService($this->model);
        $this->tasks = new ExitTaskService($this->model);
        $this->readinessService = new ExitReadinessService($this->model);
        $this->completion = new ExitCompletionService($this->model);
        $this->requestIntake = new ExitRequestIntakeService($this->model);
    }

    public function cases()
    {
        $guard = $this->guardIntent('exit.v2.view');
        if ($guard) { return $guard; }
        return $this->safeJson(function () {
            return array('rows' => $this->model->listCases($this->getHrmsBrandId(), (array) $this->request->getGet()));
        }, 'Exit Management V2 cases loaded.');
    }

    public function caseDetail($caseId)
    {
        $guard = $this->guardIntent('exit.v2.view');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            $case = $this->model->getCase($this->getHrmsBrandId(), (int) $caseId);
            if (empty($case)) {
                throw new \InvalidArgumentException('Exit V2 case was not found.');
            }
            $case['readiness'] = $this->readinessService->evaluate($this->getHrmsBrandId(), (int) $caseId);
            return array('case' => $case);
        }, 'Exit Management V2 case loaded.');
    }

    public function exitRequests()
    {
        $guard = $this->guardIntent('exit.cases.approve');
        if ($guard) { return $guard; }
        return $this->safeJson(function () {
            return array('rows' => $this->requestIntake->listOpen($this->getHrmsBrandId(), 100));
        }, 'Employee Exit requests loaded.');
    }

    public function exitRequestDetail($requestId)
    {
        $guard = $this->guardIntent('exit.cases.approve');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($requestId) {
            $request = $this->requestIntake->getRequest($this->getHrmsBrandId(), (int) $requestId);
            if (empty($request)) {
                throw new \InvalidArgumentException('Exit request was not found.');
            }
            return array('request' => $request);
        }, 'Employee Exit request loaded.');
    }

    public function takeExitRequest($requestId)
    {
        $guard = $this->guardIntent('exit.cases.approve');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($requestId) {
            $payload = $this->inputData();
            return $this->requestIntake->takeIntoExit(
                $this->getHrmsContext(),
                (int) $requestId,
                (string) ($payload['note'] ?? ($payload['admin_note'] ?? ''))
            );
        }, 'Request taken into Exit Management V2.');
    }

    public function returnExitRequest($requestId)
    {
        $guard = $this->guardIntent('exit.cases.approve');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($requestId) {
            $payload = $this->inputData();
            return array('request' => $this->requestIntake->returnForInformation(
                $this->getHrmsContext(),
                (int) $requestId,
                (string) ($payload['reason'] ?? ($payload['note'] ?? ''))
            ));
        }, 'Exit request returned for information.');
    }

    public function rejectExitRequest($requestId)
    {
        $guard = $this->guardIntent('exit.cases.approve');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($requestId) {
            $payload = $this->inputData();
            return array('request' => $this->requestIntake->rejectRequest(
                $this->getHrmsContext(),
                (int) $requestId,
                (string) ($payload['reason'] ?? ($payload['note'] ?? ''))
            ));
        }, 'Exit request rejected.');
    }

    public function employees()
    {
        $guard = $this->guardIntent('exit.cases.create');
        if ($guard) { return $guard; }
        return $this->safeJson(function () {
            $q = trim((string) $this->request->getGet('q'));
            return array('rows' => $this->model->employeeLookups($this->getHrmsBrandId(), $q));
        }, 'Eligible employees loaded.');
    }

    public function createCase()
    {
        $guard = $this->guardIntent('exit.cases.create');
        if ($guard) { return $guard; }
        return $this->safeJson(function () {
            return array('case' => $this->workflow->create($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->inputData()));
        }, 'Exit Management V2 case created.');
    }

    public function submitCase($caseId)
    {
        $guard = $this->guardIntent('exit.cases.create');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            return array('case' => $this->workflow->submit($this->getHrmsBrandId(), (int) $caseId, $this->getHrmsUserId(), $this->inputData()));
        }, 'Exit Management V2 case submitted.');
    }

    public function approveCase($caseId)
    {
        $guard = $this->guardIntent('exit.cases.approve');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            return array('case' => $this->workflow->approve($this->getHrmsBrandId(), (int) $caseId, $this->getHrmsUserId(), $this->inputData()));
        }, 'Exit approved and offboarding started.');
    }

    public function rejectCase($caseId)
    {
        $guard = $this->guardIntent('exit.cases.approve');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            $payload = $this->inputData();
            return array('case' => $this->workflow->reject($this->getHrmsBrandId(), (int) $caseId, $this->getHrmsUserId(), (string) ($payload['reason'] ?? '')));
        }, 'Exit Management V2 case rejected.');
    }

    public function holdCase($caseId)
    {
        $guard = $this->guardIntent('exit.cases.approve');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            $payload = $this->inputData();
            return array('case' => $this->workflow->hold($this->getHrmsBrandId(), (int) $caseId, $this->getHrmsUserId(), (string) ($payload['reason'] ?? '')));
        }, 'Exit Management V2 case put on hold.');
    }

    public function resumeCase($caseId)
    {
        $guard = $this->guardIntent('exit.cases.approve');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            return array('case' => $this->workflow->resume($this->getHrmsBrandId(), (int) $caseId, $this->getHrmsUserId()));
        }, 'Exit Management V2 case resumed.');
    }

    public function cancelCase($caseId)
    {
        $guard = $this->guardIntent('exit.cases.approve');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            $payload = $this->inputData();
            return array('case' => $this->workflow->cancel($this->getHrmsBrandId(), (int) $caseId, $this->getHrmsUserId(), (string) ($payload['reason'] ?? '')));
        }, 'Exit Management V2 case cancelled.');
    }

    public function updateTask($taskId)
    {
        $guard = $this->guardIntent('exit.tasks.manage');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($taskId) {
            $permissions = $this->getHrmsPermissions();
            $fullTaskAccess = \App\Services\HRMS\ExitManagement\ExitPermissionResolver::hasAny(
                $permissions,
                array('*', 'exit.manage', 'exit.tasks.manage')
            );
            if (!$fullTaskAccess) {
                $context = $this->getHrmsContext();
                $departmentId = (int) ($context['user']['department_id'] ?? ($context['department_id'] ?? 0));
                if (!$this->model->canActorManageTask($this->getHrmsBrandId(), (int) $taskId, $this->getHrmsUserId(), $departmentId)) {
                    throw new \LogicException('This offboarding task is not assigned to your user or department.');
                }
            }
            $payload=$this->inputData();
            $payload['_allow_required_waiver']=$fullTaskAccess;
            return array('task' => $this->tasks->update($this->getHrmsBrandId(), (int) $taskId, $this->getHrmsUserId(), $payload));
        }, 'Exit Management V2 task updated.');
    }

    public function createTask($caseId)
    {
        $guard=$this->guardIntent('exit.tasks.manage'); if ($guard) return $guard;
        if (!\App\Services\HRMS\ExitManagement\ExitPermissionResolver::hasAny($this->getHrmsPermissions(),array('*','exit.manage','exit.tasks.manage'))) return $this->hrmsJsonError('Only HR task administrators may customize or waive required tasks.',403);
        return $this->safeJson(function() use ($caseId) {
            return array('task'=>$this->model->createTask($this->getHrmsBrandId(),(int)$caseId,$this->getHrmsUserId(),$this->inputData()));
        },'Custom task added.');
    }

    public function editTask($taskId)
    {
        $guard=$this->guardIntent('exit.tasks.manage'); if ($guard) return $guard;
        if (!\App\Services\HRMS\ExitManagement\ExitPermissionResolver::hasAny($this->getHrmsPermissions(),array('*','exit.manage','exit.tasks.manage'))) return $this->hrmsJsonError('Only HR task administrators may customize or waive required tasks.',403);
        return $this->safeJson(function() use ($taskId) {
            return array('task'=>$this->model->editTask($this->getHrmsBrandId(),(int)$taskId,$this->getHrmsUserId(),$this->inputData()));
        },'Offboarding task customized.');
    }

    public function approveEmptyChecklist($caseId)
    {
        $guard=$this->guardIntent('exit.tasks.manage'); if ($guard) return $guard;
        if (!\App\Services\HRMS\ExitManagement\ExitPermissionResolver::hasAny($this->getHrmsPermissions(),array('*','exit.manage','exit.tasks.manage'))) return $this->hrmsJsonError('Only HR task administrators may customize or waive required tasks.',403);
        return $this->safeJson(function() use ($caseId) {
            $payload=$this->inputData();
            return array('readiness'=>$this->model->approveEmptyChecklist($this->getHrmsBrandId(),(int)$caseId,$this->getHrmsUserId(),(string)($payload['reason']??'')));
        },'Empty checklist approved.');
    }

    public function uploadTaskProof($taskId)
    {
        $guard=$this->guardIntent('exit.tasks.manage'); if ($guard) return $guard;
        return $this->safeJson(function() use ($taskId) {
            $permissions=$this->getHrmsPermissions();
            $full=\App\Services\HRMS\ExitManagement\ExitPermissionResolver::hasAny($permissions,array('*','exit.manage','exit.tasks.manage'));
            $context=$this->getHrmsContext();$dept=(int)($context['user']['department_id']??$context['department_id']??0);
            if (!$full && !$this->model->canActorManageTask($this->getHrmsBrandId(),(int)$taskId,$this->getHrmsUserId(),$dept)) throw new \LogicException('You cannot upload proof for this task.');
            $file=$this->request->getFile('proof');
            if (!$file || !$file->isValid() || $file->hasMoved()) throw new \InvalidArgumentException('Select a valid proof file.');
            return array('evidence'=>$this->model->addTaskEvidence($this->getHrmsBrandId(),(int)$taskId,$this->getHrmsUserId(),array(
                'tmp_name'=>$file->getTempName(), 'size'=>$file->getSize(), 'name'=>$file->getClientName()
            )));
        },'Supporting proof uploaded.');
    }

    public function downloadTaskProof($evidenceId)
    {
        $guard=$this->guardIntent('exit.tasks.manage'); if ($guard) return $guard;
        $row=$this->model->taskEvidenceRow($this->getHrmsBrandId(),(int)$evidenceId);
        if (!$row) return $this->hrmsJsonError('Proof file not found.',404);
        $full=\App\Services\HRMS\ExitManagement\ExitPermissionResolver::hasAny($this->getHrmsPermissions(),array('*','exit.manage','exit.tasks.manage'));
        $context=$this->getHrmsContext();$dept=(int)($context['user']['department_id']??$context['department_id']??0);
        if (!$full && !$this->model->canActorManageTask($this->getHrmsBrandId(),(int)$row['task_id'],$this->getHrmsUserId(),$dept)) return $this->hrmsJsonError('You cannot view this proof.',403);
        $base=rtrim(WRITEPATH,'/\\').DIRECTORY_SEPARATOR.'private_exit_v2'.DIRECTORY_SEPARATOR.$this->getHrmsBrandId().DIRECTORY_SEPARATOR.(int)$row['exit_case_id'].DIRECTORY_SEPARATOR.(int)$row['task_id'];
        $stored=basename((string)$row['stored_name']);
        $path=$base.DIRECTORY_SEPARATOR.$stored;
        if (!$stored || !is_file($path)) return $this->hrmsJsonError('Proof file unavailable.',404);
        return $this->response->download($path,null)->setFileName((string)$row['original_name']);
    }

    public function templates()
    {
        $guard=$this->guardIntent('exit.settings.manage'); if ($guard) return $guard;
        return $this->safeJson(function(){ return array('rows'=>$this->model->listTemplates($this->getHrmsBrandId())); },'Company Exit templates loaded.');
    }

    public function createTemplate()
    {
        $guard=$this->guardIntent('exit.settings.manage'); if ($guard) return $guard;
        return $this->safeJson(function(){ return array('template'=>$this->model->saveTemplate($this->getHrmsBrandId(),$this->getHrmsUserId(),$this->inputData())); },'Task template created.');
    }

    public function updateTemplate($templateId)
    {
        $guard=$this->guardIntent('exit.settings.manage'); if ($guard) return $guard;
        return $this->safeJson(function() use ($templateId){ return array('template'=>$this->model->saveTemplate($this->getHrmsBrandId(),$this->getHrmsUserId(),$this->inputData(),(int)$templateId)); },'Task template updated.');
    }

    public function readiness($caseId)
    {
        $guard = $this->guardIntent('exit.v2.view');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            return array('readiness' => $this->readinessService->evaluate($this->getHrmsBrandId(), (int) $caseId));
        }, 'Exit Management V2 readiness loaded.');
    }

    public function completeCase($caseId)
    {
        $guard = $this->guardIntent('exit.cases.complete');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            return array('case' => $this->completion->complete($this->getHrmsBrandId(), (int) $caseId, $this->getHrmsUserId()));
        }, 'Exit Management V2 case completed.');
    }

    public function requestWithdrawal($caseId)
    {
        $guard = $this->guardIntent('exit.self.withdraw');
        if ($guard) {
            $guard = $this->guardIntent('exit.cases.approve');
        }
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            $payload = $this->inputData();
            return array('case' => $this->workflow->requestWithdrawal(
                $this->getHrmsBrandId(),
                (int) $caseId,
                $this->getHrmsUserId(),
                (string) ($payload['reason'] ?? '')
            ));
        }, 'Exit withdrawal requested.');
    }

    public function approveWithdrawal($caseId)
    {
        $guard = $this->guardIntent('exit.cases.approve');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            $payload = $this->inputData();
            return array('case' => $this->workflow->approveWithdrawal(
                $this->getHrmsBrandId(),
                (int) $caseId,
                $this->getHrmsUserId(),
                (string) ($payload['note'] ?? ($payload['reason'] ?? ''))
            ));
        }, 'Exit withdrawal approved.');
    }

    public function declineWithdrawal($caseId)
    {
        $guard = $this->guardIntent('exit.cases.approve');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            $payload = $this->inputData();
            return array('case' => $this->workflow->declineWithdrawal(
                $this->getHrmsBrandId(),
                (int) $caseId,
                $this->getHrmsUserId(),
                (string) ($payload['note'] ?? ($payload['reason'] ?? ''))
            ));
        }, 'Exit withdrawal declined.');
    }

    public function settlement($caseId)
    {
        $guard = $this->guardIntent('exit.v2.view');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            $svc = new \App\Services\HRMS\ExitManagementV2\ExitSettlementV2Service($this->model);
            return array('settlement' => $svc->getBundle($this->getHrmsBrandId(), (int) $caseId));
        }, 'Exit Settlement loaded.');
    }

    public function settlementEnsure($caseId)
    {
        $guard = $this->guardIntent('exit.cases.approve');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            $svc = new \App\Services\HRMS\ExitManagementV2\ExitSettlementV2Service($this->model);
            return array('settlement' => $svc->ensureDraft($this->getHrmsBrandId(), (int) $caseId, $this->getHrmsUserId(), true));
        }, 'Exit Settlement draft ready.');
    }

    public function settlementRecalculate($caseId)
    {
        $guard = $this->guardIntent('exit.cases.approve');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            $svc = new \App\Services\HRMS\ExitManagementV2\ExitSettlementV2Service($this->model);
            return array('settlement' => $svc->recalculateSettlement($this->getHrmsBrandId(), (int) $caseId, $this->getHrmsUserId()));
        }, 'Exit Settlement recalculated.');
    }

    public function settlementMarkReady($caseId)
    {
        $guard = $this->guardIntent('exit.cases.approve');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            $svc = new \App\Services\HRMS\ExitManagementV2\ExitSettlementV2Service($this->model);
            return array('settlement' => $svc->markReady($this->getHrmsBrandId(), (int) $caseId, $this->getHrmsUserId()));
        }, 'Exit Settlement marked Ready.');
    }

    public function settlementFinalize($caseId)
    {
        $guard = $this->guardIntent('exit.cases.approve');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            $svc = new \App\Services\HRMS\ExitManagementV2\ExitSettlementV2Service($this->model);
            return array('settlement' => $svc->finalize($this->getHrmsBrandId(), (int) $caseId, $this->getHrmsUserId()));
        }, 'Exit Settlement finalized.');
    }

    public function settlementReopen($caseId)
    {
        $guard = $this->guardIntent('exit.cases.approve');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($caseId) {
            $payload = $this->inputData();
            $svc = new \App\Services\HRMS\ExitManagementV2\ExitSettlementV2Service($this->model);
            return array('settlement' => $svc->reopen(
                $this->getHrmsBrandId(),
                (int) $caseId,
                $this->getHrmsUserId(),
                (string) ($payload['reason'] ?? ($payload['note'] ?? ''))
            ));
        }, 'Exit Settlement reopened.');
    }
}
