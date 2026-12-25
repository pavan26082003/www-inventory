<?php

namespace Api\V1\HRMS\Performance;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\Performance\PerformanceModel;
use App\Services\HRMS\Performance\PerformancePermissionService;
use App\Services\HRMS\Performance\PerformanceService;
use Throwable;

/**
 * Simplified working Performance/PMS API.
 * Existing hrms_performance_objectives rows are treated as KRAs for V2.
 * PHP 7.4 compatible.
 */
class PerformanceApiController extends HRMSBaseController
{
    /** @var PerformanceModel */
    protected $model;
    /** @var PerformanceService */
    protected $service;
    /** @var PerformancePermissionService */
    protected $permission;

    public function __construct()
    {
        parent::__construct();
        $this->model = new PerformanceModel();
        $this->service = new PerformanceService($this->model);
        $this->permission = new PerformancePermissionService($this->model);
    }

    public function foundationStatus() { return $this->run(function () { return $this->model->foundationStatus($this->brandId()); }, 'Performance foundation status loaded.'); }

    public function bootstrap()
    {
        return $this->run(function () {
            $ctx = $this->ctx();
            $brandId = $this->brandId();
            $actorId = $this->actorId();
            $foundation = $this->model->foundationStatus($brandId);
            $role = $this->permission->isHrOrAdmin($ctx) ? 'admin' : ($this->permission->isManager($ctx) ? 'manager' : 'employee');
            $canManageSettings = $this->permission->canManageSettings($ctx);
            if (empty($foundation['ready'])) {
                return array('foundation'=>$foundation,'role'=>$role,'actor_employee_id'=>$actorId,'periods'=>array(),'bands'=>array(),'review_types'=>array(),'settings'=>array(),'employees'=>array(),'frameworks'=>array(),'review_models'=>array());
            }
            $this->model->ensureDefaultBands($brandId, $actorId);
            $this->model->ensureReviewTypes($brandId, $actorId);
            $this->model->ensureDefaultFramework($brandId, $actorId);
            $this->model->defaultAppraisalFramework($brandId);
            if ($role === 'admin' || $canManageSettings) {
                $employees = $this->model->listEmployees($brandId, 1000);
            } elseif ($role === 'manager') {
                $employees = $this->model->listDirectReports($brandId, $actorId);
                $self = $this->model->employee($brandId, $actorId);
                if (!empty($self)) { array_unshift($employees, $self); }
            } else {
                $self = $this->model->employee($brandId, $actorId);
                $employees = !empty($self) ? array($self) : array();
            }
            return array(
                'foundation' => $foundation,
                'role' => $role,
                // Admin uses the governed manager workspace with brand-wide scope.
                'experience_role' => $role === 'admin' ? 'manager' : $role,
                'can_manage_settings' => $canManageSettings,
                'can_hr_verify' => $this->permission->isHrOrAdmin($ctx),
                'can_manage_workbench' => $this->permission->isManager($ctx) || $this->permission->isHrOrAdmin($ctx),
                'actor_employee_id' => $actorId,
                'periods' => $this->model->listPeriods($brandId),
                'bands' => $this->model->listBands($brandId, false),
                'review_types' => $this->model->listReviewTypes($brandId),
                'settings' => $this->model->getSettings($brandId),
                'employees' => $employees,
                // Launch readiness walks every employee; only the PMS Settings builder reads it.
                // Other pages request /bootstrap?readiness=0 and skip that scan.
                'frameworks' => $this->model->listFrameworks($brandId, (string) ($this->request->getGet('readiness') ?? '1') !== '0'),
                'review_models' => $this->model->listReviewModels($brandId),
            );
        }, 'Performance workspace loaded.');
    }

    public function team()
    {
        return $this->run(function () {
            $ctx = $this->ctx();
            if (!$this->permission->isManager($ctx) && !$this->permission->isHrOrAdmin($ctx)) { throw new \RuntimeException('FORBIDDEN: Team Performance is not available for this user.'); }
            $employees = $this->permission->isHrOrAdmin($ctx) ? $this->model->listEmployees($this->brandId(), 1000) : $this->model->listDirectReports($this->brandId(), $this->actorId());
            $periodId = $this->queryInt('performance_period_id');
            $rows = $this->service->teamSummary($this->brandId(), $employees, $periodId);
            if ((string) ($this->request->getGet('appraisal_launch') ?? '') === '1') {
                $requestedFrameworkId=$this->queryInt('framework_id');
                $framework = $requestedFrameworkId>0?$this->model->getFramework($this->brandId(),$requestedFrameworkId):$this->model->defaultAppraisalFramework($this->brandId());
                $frameworkId = (int) ($framework['id'] ?? 0);
                foreach ($rows as &$row) {
                    $employeeId = (int) (($row['employee']['id'] ?? 0));
                    $issues = $frameworkId > 0 ? $this->model->appraisalLaunchIssues($this->brandId(), $employeeId, $frameworkId, $periodId) : array(array('code'=>'framework_incomplete','label'=>'Framework Incomplete','detail'=>'No active Appraisal framework is configured.'));
                    $row['launch_readiness'] = array('ready'=>empty($issues),'issues'=>$issues);
                    $from=(string)($framework['evaluation_from']??'');$to=(string)($framework['evaluation_to']??'');$attendanceTo=$to!==''?min($to,date('Y-m-d')):'';
                    $row['attendance'] = $from!==''&&$attendanceTo>=$from ? $this->service->attendancePeriodSummary($this->brandId(),$employeeId,$from,$attendanceTo) : array('attendance_percentage'=>null);
                }
                unset($row);
            }
            return array('team' => $rows, 'rows' => $rows);
        }, 'Team Performance loaded.');
    }

    public function profile($employeeId = 0)
    {
        return $this->run(function () use ($employeeId) {
            $employeeId = (int) $employeeId;
            $ctx = $this->ctx();
            if (!$this->permission->canViewEmployee($ctx, $employeeId)) { throw new \RuntimeException('FORBIDDEN: You cannot view this employee.'); }
            $data = $this->service->employeeProfile($this->brandId(), $employeeId, $this->queryInt('performance_period_id'));
            $isSelf = $employeeId === $this->actorId();
            $canManageOutcomes = $this->permission->canManageOutcomes($ctx);
            $canRecommend = $this->permission->canRecommend($ctx, $employeeId);
            // Employees only receive approved/modified outcomes. Pending manager recommendations and
            // internal HR decision/execution notes remain private until an outcome is approved.
            if ($isSelf && !$canManageOutcomes) {
                $data['recommendations'] = array();
                $data['outcomes'] = array_values(array_filter(
                    $this->model->listOutcomes($this->brandId(), 0, $employeeId),
                    static function (array $row): bool {
                        return in_array((string) ($row['decision'] ?? ''), array('approved','modified'), true);
                    }
                ));
                foreach ($data['outcomes'] as &$employeeOutcome) {
                    unset($employeeOutcome['comments'], $employeeOutcome['decided_by_user_id'], $employeeOutcome['decided_by_name'], $employeeOutcome['execution_notes'], $employeeOutcome['execution_completed_by_user_id'], $employeeOutcome['execution_completed_by_name'], $employeeOutcome['recommendation_comments']);
                }
                unset($employeeOutcome);
            } else {
                $data['recommendations'] = $canRecommend || $canManageOutcomes ? $this->model->listRecommendations($this->brandId(), 0, $employeeId) : array();
                $data['outcomes'] = ($canManageOutcomes || $canRecommend) ? $this->model->listOutcomes($this->brandId(), 0, $employeeId) : array();
            }
            $canViewOutcomes = $canManageOutcomes || $isSelf || $canRecommend;
            $data['profile_permissions'] = array(
                'is_self' => $employeeId === $this->actorId(),
                'can_manage_objectives' => $this->permission->canManageEmployeeObjectives($ctx, $employeeId),
                'can_manage_review' => $this->permission->canManageReview($ctx, $employeeId),
                'can_recommend' => $this->permission->canRecommend($ctx, $employeeId),
                'can_manage_outcomes' => $this->permission->canManageOutcomes($ctx),
                'can_view_outcomes' => $canViewOutcomes,
            );
            // Read-only reviewer context for authorized managers/HR. Never expose reviewer
            // assignments or private peer answers to an unrelated employee.
            if ($canRecommend || $canManageOutcomes || $this->permission->canManageReview($ctx, $employeeId)) {
                $data['reviewer_context'] = array();
                try {
                    foreach ($this->model->listFrameworks($this->brandId(), false) as $candidate) {
                        if ((string) ($candidate['purpose'] ?? '') !== 'appraisal' || (string) ($candidate['status'] ?? '') !== 'active') { continue; }
                        $data['reviewer_context'] = $this->model->appraisalReviewerLaunchPreview(
                            $this->brandId(), $employeeId, (int) $candidate['id']);
                        if (!empty($candidate['is_default'])) { break; }
                    }
                } catch (\Throwable $ignored) {
                    // Existing profile stays accessible if reviewer setup is incomplete.
                    $data['reviewer_context'] = array('ready' => false, 'issues' => array(
                        array('label' => 'Reviewer setup unavailable')));
                }
            }
            return $data;
        }, 'Employee Performance loaded.');
    }

    public function periods() { return $this->run(function () { return array('periods' => $this->model->listPeriods($this->brandId())); }, 'Performance periods loaded.'); }
    public function savePeriod() { return $this->run(function () { $this->assert($this->permission->canManagePeriods($this->ctx()), 'You cannot manage Performance periods.'); $p=$this->payload(); return array('period'=>$this->model->savePeriod($this->brandId(),$this->actorId(),$p,(int)($p['id']??0))); }, 'Performance period saved.'); }

    public function employees()
    {
        return $this->run(function () {
            $ctx=$this->ctx();
            $this->assert($this->permission->isManager($ctx)||$this->permission->isHrOrAdmin($ctx),'Employee directory access is not available in self-service Performance.');
            if($this->permission->isHrOrAdmin($ctx)) $rows=$this->model->listEmployees($this->brandId(),1000);
            elseif($this->permission->isManager($ctx)) $rows=$this->model->listDirectReports($this->brandId(),$this->actorId());
            return array('employees'=>$rows);
        }, 'Employees loaded.');
    }

    /** Legacy objective endpoints remain working; user-facing term is KRA. */
    public function objectives() { return $this->kras(); }
    public function kras()
    {
        return $this->run(function () {
            $employeeId=$this->queryInt('employee_id'); if($employeeId<=0)$employeeId=$this->actorId();
            $this->assert($this->permission->canViewEmployee($this->ctx(),$employeeId),'You cannot view these KRAs.');
            $periodId=$this->queryInt('performance_period_id');
            $includeCancelled=(string)($this->request->getGet('include_cancelled')??'')==='1';
            $rows=$this->model->listObjectives($this->brandId(),$employeeId,$periodId,$includeCancelled);
            foreach($rows as &$r){$r['kpi_summary']=$this->model->kraKpiSummary($this->brandId(),(int)$r['id']);}unset($r);
            return array('kras'=>$rows,'objectives'=>$rows,'rows'=>$rows);
        }, 'KRAs loaded.');
    }
    public function saveObjective() { return $this->saveKra(); }
    public function saveKra()
    {
        return $this->run(function () {
            $p=$this->payload();$employeeId=(int)($p['employee_id']??0);$id=(int)($p['id']??0);
            if($id>0){$old=$this->model->getObjective($this->brandId(),$id);if(!empty($old))$employeeId=(int)$old['employee_id'];}
            $ctx=$this->ctx();
            $this->assert($this->permission->canManageEmployeeObjectives($ctx,$employeeId),'You cannot manage KRAs for this employee.');
            if(!$this->permission->isHrOrAdmin($ctx)){
                // A reporting manager cannot reassign KRA ownership to an arbitrary manager.
                $p['manager_id']=$this->actorId();
            }
            return array('kra'=>$this->model->saveObjective($this->brandId(),$this->actorId(),$employeeId,$p,$id));
        }, 'KRA saved.');
    }
    public function saveKraWithKpis()
    {
        return $this->run(function () {
            $p=$this->payload();
            $employeeId=(int)($p['employee_id']??0);
            $ctx=$this->ctx();
            $this->assert($employeeId>0&&$this->permission->canManageEmployeeObjectives($ctx,$employeeId),'You cannot manage KRAs for this employee.');
            if(!$this->permission->isHrOrAdmin($ctx)){$p['manager_id']=$this->actorId();}
            return $this->model->saveKraWithKpis($this->brandId(),$this->actorId(),$employeeId,$p);
        }, 'KRA and KPIs created.');
    }

    public function cancelObjective() { return $this->run(function(){ $p=$this->payload();$id=(int)($p['objective_id']??$p['kra_id']??0);$kra=$this->model->getObjective($this->brandId(),$id);$this->assert(!empty($kra)&&$this->permission->canManageEmployeeObjectives($this->ctx(),(int)$kra['employee_id']),'You cannot cancel this KRA.');return array('kra'=>$this->model->cancelObjective($this->brandId(),$this->actorId(),$id,(string)($p['reason']??'')));},'KRA cancelled.'); }
    public function completeKra() { return $this->run(function(){ $p=$this->payload();$id=(int)($p['kra_id']??$p['objective_id']??0);$kra=$this->model->getObjective($this->brandId(),$id);$ctx=$this->ctx();$this->assert(!empty($kra)&&$this->permission->canVerifyEmployeeObjective($ctx,(int)$kra['employee_id']),'You cannot complete this KRA.');return array('kra'=>$this->model->completeKra($this->brandId(),$this->actorId(),$id,(string)($p['comment']??'')));},'KRA completed.'); }
    public function updateProgress() { return $this->run(function(){ $p=$this->payload();$id=(int)($p['objective_id']??0);$kra=$this->model->getObjective($this->brandId(),$id);$this->assert(!empty($kra)&&$this->permission->canUpdateOwnProgress($this->ctx(),(int)$kra['employee_id']),'You cannot update this KRA.');return $this->model->recordProgress($this->brandId(),$this->actorId(),$id,(float)($p['progress']??0),(string)($p['comment']??''),isset($p['evidence_reference'])?(string)$p['evidence_reference']:null);},'KRA progress updated.'); }
    public function verifyProgress() { return $this->run(function(){ $p=$this->payload();$id=(int)($p['objective_id']??0);$kra=$this->model->getObjective($this->brandId(),$id);$this->assert(!empty($kra)&&$this->permission->canVerifyEmployeeObjective($this->ctx(),(int)$kra['employee_id']),'You cannot verify this KRA.');return $this->model->verifyProgress($this->brandId(),$this->actorId(),$id,(float)($p['verified_progress']??0),(string)($p['comment']??''));},'KRA progress verified.'); }
    public function objectiveHistory($id=0) { return $this->run(function()use($id){$kra=$this->model->getObjective($this->brandId(),(int)$id);$this->assert(!empty($kra)&&$this->permission->canViewEmployee($this->ctx(),(int)$kra['employee_id']),'You cannot view this KRA.');return $this->model->objectiveHistory($this->brandId(),(int)$id);},'KRA history loaded.'); }

    public function kpis()
    {
        return $this->run(function(){ $kraId=$this->queryInt('kra_id');$kra=$this->model->getObjective($this->brandId(),$kraId);$this->assert(!empty($kra)&&$this->permission->canViewEmployee($this->ctx(),(int)$kra['employee_id']),'You cannot view these KPIs.');return array('kpis'=>$this->model->listKpis($this->brandId(),$kraId,false),'summary'=>$this->model->kraKpiSummary($this->brandId(),$kraId));},'KPIs loaded.');
    }
    public function saveKpi()
    {
        return $this->run(function(){ $p=$this->payload();$kraId=(int)($p['kra_id']??0);$kra=$this->model->getObjective($this->brandId(),$kraId);$this->assert(!empty($kra)&&$this->permission->canManageEmployeeObjectives($this->ctx(),(int)$kra['employee_id']),'You cannot manage KPIs for this KRA.');return array('kpi'=>$this->model->saveKpi($this->brandId(),$this->actorId(),$kraId,$p,(int)($p['id']??0)));},'KPI saved.');
    }
    public function updateKpiProgress()
    {
        return $this->run(function(){ $p=$this->payload();$id=(int)($p['kpi_id']??0);$k=$this->model->getKpi($this->brandId(),$id);$this->assert(!empty($k)&&$this->permission->canUpdateOwnProgress($this->ctx(),(int)$k['employee_id']),'You cannot update this KPI.');return $this->model->updateKpiProgress($this->brandId(),$this->actorId(),$id,(float)($p['progress']??0),(string)($p['comment']??''),(string)($p['evidence_reference']??''));},'KPI progress updated.');
    }
    public function addKpiEvidence()
    {
        return $this->run(function(){ $p=$this->payload();$id=(int)($p['kpi_id']??0);$k=$this->model->getKpi($this->brandId(),$id);$this->assert(!empty($k)&&$this->permission->canUpdateOwnProgress($this->ctx(),(int)$k['employee_id']),'You cannot add evidence to this KPI.');return array('evidence'=>$this->model->addKpiEvidence($this->brandId(),$this->actorId(),$id,$p));},'KPI evidence added.');
    }
    public function uploadKpiEvidence()
    {
        return $this->run(function(){
            $p=$this->payload();
            $id=(int)($p['kpi_id']??0);
            $k=$this->model->getKpi($this->brandId(),$id);
            $this->assert(!empty($k)&&$this->permission->canUpdateOwnProgress($this->ctx(),(int)$k['employee_id']),'You cannot add evidence to this KPI.');
            $file=$this->request->getFile('evidence_file');
            if(!$file||!$file->isValid()||$file->hasMoved()) throw new \InvalidArgumentException('Choose a valid evidence file.');
            if((int)$file->getSize()<=0||(int)$file->getSize()>10*1024*1024) throw new \InvalidArgumentException('Evidence files must be 10 MB or smaller.');
            $original=(string)$file->getClientName();
            $ext=strtolower((string)$file->getExtension());
            $mime=strtolower((string)$file->getMimeType());
            $allowed=array(
                'pdf'=>array('application/pdf'),
                'jpg'=>array('image/jpeg'),'jpeg'=>array('image/jpeg'),
                'png'=>array('image/png'),'webp'=>array('image/webp'),
                'txt'=>array('text/plain'),
            );
            if(!isset($allowed[$ext])||!in_array($mime,$allowed[$ext],true)) throw new \InvalidArgumentException('Allowed evidence files: PDF, JPG, PNG, WEBP, TXT.');
            $factorUserId=(int)$this->getHrmsFactorUserId();
            if($factorUserId<=0) throw new \LogicException('File upload requires a linked E-Factor identity. Use text or link evidence until the employee identity is linked.');
            $storage=new \App\Services\HRMS\HRMSStorageService();
            $dirKey=$storage->employeeKey($factorUserId,\App\Services\HRMS\HRMSStorageService::CAT_PERFORMANCE,'kpis/'.$id.'/evidence');
            $dir=$storage->ensureDirectory($dirKey);
            $stored=$storage->makeStoredFileName($original,'kpi_'.$id.'_evidence',$ext);
            $file->move($dir,$stored,false);
            $key=rtrim($dirKey,'/').'/'.$stored;
            try{
                $evidence=$this->model->addKpiEvidence($this->brandId(),$this->actorId(),$id,array(
                    'reference_type'=>'file_ref',
                    'reference_value'=>$key,
                    'label'=>trim((string)($p['label']??''))!==''?trim((string)$p['label']):$original,
                ));
            }catch(\Throwable $e){
                $absolute=$storage->absolutePath($key);if($absolute!==''&&is_file($absolute))@unlink($absolute);
                throw $e;
            }
            $evidence['download_url']=site_url('hrms/admin/performance/kpis/evidence/'.(int)$evidence['id'].'/download');
            unset($evidence['reference_value']);
            return array('evidence'=>$evidence);
        },'KPI evidence file uploaded.');
    }

    public function downloadKpiEvidence($id=0)
    {
        $login=$this->requireHrmsLogin();
        if($login!==true)return $login;
        try{
            $evidence=$this->model->getKpiEvidence($this->brandId(),(int)$id);
            if(empty($evidence)||!$this->permission->canViewEmployee($this->ctx(),(int)($evidence['kra_employee_id']??0)))return $this->hrmsJsonError('Evidence file was not found.',404);
            if((string)($evidence['reference_type']??'')!=='file_ref')return $this->hrmsJsonError('This evidence item is not a file.',404);
            $storage=new \App\Services\HRMS\HRMSStorageService();
            $absolute=$storage->resolveExistingFile((string)($evidence['reference_value']??''));
            if($absolute===''||!is_file($absolute))return $this->hrmsJsonError('Evidence file was not found.',404);
            $name=trim((string)($evidence['label']??''));
            if($name==='')$name=basename($absolute);
            $name=preg_replace('/[^A-Za-z0-9._ -]+/','_',$name);
            if(pathinfo($name,PATHINFO_EXTENSION)===''){ $ext=pathinfo($absolute,PATHINFO_EXTENSION); if($ext!=='')$name.='.'.$ext; }
            return $this->response->download($absolute,null)->setFileName($name);
        }catch(\Throwable $e){
            log_message('error','Performance evidence download failed: '.$e->getMessage());
            return $this->hrmsJsonError('Evidence file was not found.',404);
        }
    }

    public function submitKpi()
    {
        return $this->run(function(){ $p=$this->payload();$id=(int)($p['kpi_id']??0);$k=$this->model->getKpi($this->brandId(),$id);$this->assert(!empty($k)&&$this->permission->canUpdateOwnProgress($this->ctx(),(int)$k['employee_id']),'You cannot submit this KPI.');return array('kpi'=>$this->model->submitKpi($this->brandId(),$this->actorId(),$id,(string)($p['comment']??'')));},'KPI submitted for manager review.');
    }
    public function verifyKpi()
    {
        return $this->run(function(){ $p=$this->payload();$id=(int)($p['kpi_id']??0);$k=$this->model->getKpi($this->brandId(),$id);$this->assert(!empty($k)&&$this->permission->canVerifyEmployeeObjective($this->ctx(),(int)$k['employee_id']),'You cannot review this KPI.');$vp=array_key_exists('verified_progress',$p)&&$p['verified_progress']!==''?(float)$p['verified_progress']:null;return $this->model->verifyKpi($this->brandId(),$this->actorId(),$id,(string)($p['decision']??'verified'),$vp,(string)($p['comment']??''));},'KPI review saved.');
    }
    public function kpiHistory($id=0)
    {
        return $this->run(function()use($id){
            $k=$this->model->getKpi($this->brandId(),(int)$id);
            $this->assert(!empty($k)&&$this->permission->canViewEmployee($this->ctx(),(int)$k['employee_id']),'You cannot view this KPI.');
            $data=$this->model->kpiHistory($this->brandId(),(int)$id);
            if(!empty($data['evidence'])&&is_array($data['evidence'])){
                foreach($data['evidence'] as &$e){
                    if((string)($e['reference_type']??'')==='file_ref'){
                        $e['reference_value']='';
                        $e['download_url']=site_url('hrms/admin/performance/kpis/evidence/'.(int)($e['id']??0).'/download');
                    }
                }
                unset($e);
            }
            return $data;
        },'KPI history loaded.');
    }

    public function achievement()
    {
        return $this->run(function(){ $employeeId=$this->queryInt('employee_id');if($employeeId<=0)$employeeId=$this->actorId();$this->assert($this->permission->canViewEmployee($this->ctx(),$employeeId),'You cannot view this Performance result.');$periodId=$this->queryInt('performance_period_id');return $periodId>0?$this->service->achievementSummary($this->brandId(),$employeeId,$periodId):$this->service->currentAchievementSummary($this->brandId(),$employeeId);},'Performance achievement loaded.');
    }

    public function bands() { return $this->run(function(){return array('bands'=>$this->model->listBands($this->brandId(),false));},'Performance bands loaded.'); }
    public function saveBand() { return $this->run(function(){ $this->assert($this->permission->canManageBands($this->ctx()),'You cannot manage Performance bands.');$p=$this->payload();return array('band'=>$this->model->saveBand($this->brandId(),$this->actorId(),$p,(int)($p['id']??0)));},'Performance band saved.'); }

    public function frameworks() { return $this->run(function(){ $this->assert($this->permission->canManageSettings($this->ctx()),'You cannot view PMS framework settings.');return array('frameworks'=>$this->model->listFrameworks($this->brandId()));},'PMS frameworks loaded.'); }
    public function saveFramework() { return $this->run(function(){ $this->assert($this->permission->canManageSettings($this->ctx()),'You cannot manage PMS frameworks.');$p=$this->payload();return array('framework'=>$this->model->saveFramework($this->brandId(),$this->actorId(),$p,(int)($p['id']??0)));},'PMS framework saved.'); }
    public function reviewModels() { return $this->run(function(){ $this->assert($this->permission->canManageSettings($this->ctx()),'You cannot view review model settings.');return array('review_models'=>$this->model->listReviewModels($this->brandId()));},'Review models loaded.'); }
    public function saveReviewModel() { return $this->run(function(){ $this->assert($this->permission->canManageSettings($this->ctx()),'You cannot manage review models.');$p=$this->payload();return array('review_model'=>$this->model->saveReviewModel($this->brandId(),$this->actorId(),$p,(int)($p['id']??0)));},'Review model saved.'); }

    public function quarterlyReviews()
    {
        return $this->run(function(){
            $ctx=$this->ctx();$employeeId=$this->queryInt('employee_id');$periodId=$this->queryInt('performance_period_id');$actorId=$this->actorId();
            $rows=array();
            if($employeeId>0){
                $this->assert($this->permission->canViewEmployee($ctx,$employeeId),'You cannot view these quarterly reviews.');
                $rows=$this->model->listQuarterlyReviews($this->brandId(),$employeeId,$periodId);
            }elseif($this->permission->isHrOrAdmin($ctx)){
                $rows=$this->model->listQuarterlyReviews($this->brandId(),0,$periodId);
            }elseif($this->permission->isManager($ctx)){
                foreach($this->model->listDirectReports($this->brandId(),$actorId) as $employee){
                    $id=(int)($employee['id']??0);if($id<=0)continue;
                    $rows=array_merge($rows,$this->model->listQuarterlyReviews($this->brandId(),$id,$periodId));
                }
            }else{
                $rows=$this->model->listQuarterlyReviews($this->brandId(),$actorId,$periodId);
            }
            // A reviewer may be outside the employee's reporting chain. Their assignment itself grants
            // access to that review for rating, without granting general employee Performance access.
            if(!$this->permission->isHrOrAdmin($ctx)){
                $assigned=$this->model->listQuarterlyReviewsForReviewer($this->brandId(),$actorId,$periodId);
                $byId=array();
                foreach($rows as $row){$row['is_assigned_reviewer']=false;$byId[(int)$row['id']]=$row;}
                foreach($assigned as $row){$id=(int)$row['id'];if(isset($byId[$id])){$byId[$id]['is_assigned_reviewer']=true;$byId[$id]['assigned_groups']=$row['assigned_groups']??'';}else{$row['is_assigned_reviewer']=true;$byId[$id]=$row;}}
                $rows=array_values($byId);
            }
            usort($rows,function($a,$b){
                $pa=(int)($a['performance_period_id']??0);$pb=(int)($b['performance_period_id']??0);if($pa!==$pb)return $pb<=>$pa;
                $ea=strtolower((string)($a['employee_name']??''));$eb=strtolower((string)($b['employee_name']??''));if($ea!==$eb)return strcmp($ea,$eb);
                $qa=(int)($a['quarter_no']??0);$qb=(int)($b['quarter_no']??0);if($qa!==$qb)return $qa<=>$qb;
                return (int)($a['id']??0)<=>(int)($b['id']??0);
            });
            return array('quarterly_reviews'=>$rows);
        },'Quarterly PMS reviews loaded.');
    }

    public function createQuarterlyReview()
    {
        return $this->run(function(){
            $p=$this->payload();$employeeId=(int)($p['employee_id']??0);$ctx=$this->ctx();
            $this->assert($this->permission->canManageReview($ctx,$employeeId),'You cannot create a quarterly review for this employee.');
            if(!$this->permission->isHrOrAdmin($ctx))$p['manager_id']=$this->actorId();
            return array('quarterly_review'=>$this->model->createQuarterlyReview($this->brandId(),$this->actorId(),$p));
        },'Quarterly PMS review created.');
    }

    public function assignQuarterlyReviewer()
    {
        return $this->run(function(){
            $p=$this->payload();$review=$this->model->getQuarterlyReview($this->brandId(),(int)($p['quarterly_review_id']??0));
            $this->assert(!empty($review)&&$this->permission->canManageReview($this->ctx(),(int)$review['employee_id']),'You cannot assign reviewers for this employee.');
            return array('quarterly_review'=>$this->model->assignQuarterlyReviewer($this->brandId(),$this->actorId(),(int)$review['id'],(string)($p['reviewer_group']??''),(int)($p['reviewer_user_id']??0)));
        },'Quarterly reviewer assigned.');
    }

    public function removeQuarterlyReviewer()
    {
        return $this->run(function(){
            $p=$this->payload();$review=$this->model->getQuarterlyReview($this->brandId(),(int)($p['quarterly_review_id']??0));
            $this->assert(!empty($review)&&$this->permission->canManageReview($this->ctx(),(int)$review['employee_id']),'You cannot change reviewers for this employee.');
            return array('quarterly_review'=>$this->model->removeQuarterlyReviewer($this->brandId(),$this->actorId(),(int)$review['id'],(int)($p['reviewer_assignment_id']??0)));
        },'Quarterly reviewer removed.');
    }

    public function saveQuarterlyRating()
    {
        return $this->run(function(){
            $p=$this->payload();$reviewId=(int)($p['quarterly_review_id']??0);$group=(string)($p['reviewer_group']??'manager');
            $this->assert($this->model->canActorRateQuarterlyReview($this->brandId(),$reviewId,$this->actorId(),$group),'You are not assigned to rate this quarterly PMS review.');
            return array('quarterly_review'=>$this->model->saveQuarterlyRating($this->brandId(),$this->actorId(),$reviewId,(int)($p['framework_component_id']??0),$group,(float)($p['score']??0),(string)($p['comments']??'')));
        },'Quarterly rating saved.');
    }

    public function quarterlyCalculation($id=0)
    {
        return $this->run(function()use($id){
            $review=$this->model->getQuarterlyReview($this->brandId(),(int)$id);if(empty($review))throw new \InvalidArgumentException('Quarterly review was not found.');
            $ctx=$this->ctx();$actorId=$this->actorId();$groups=$this->model->actorQuarterlyReviewerGroups($this->brandId(),(int)$id,$actorId);
            $canView=$this->permission->canViewEmployee($ctx,(int)$review['employee_id']);$assigned=!empty($groups);
            $this->assert($canView||$assigned,'You cannot view this quarterly review.');
            $calc=$this->service->quarterlyCalculation($this->brandId(),(int)$id);
            $canManage=$this->permission->canManageReview($ctx,(int)$review['employee_id']);$isHr=$this->permission->isHrOrAdmin($ctx);
            $calc['actor_rating_groups']=$groups;$calc['can_manage']=$canManage;$calc['can_finalize']=$isHr;
            // Non-managing reviewers and employees receive progress and aggregate scores, never private
            // reviewer comments or other reviewers' identity details.
            if(!$canManage&&!$isHr){
                if(isset($calc['review']['ratings']))unset($calc['review']['ratings']);
                if(isset($calc['review']['reviewers']))unset($calc['review']['reviewers']);
                $safe=array();
                foreach($calc['reviewer_progress']??array() as $rp){$safe[]=array('reviewer_group'=>$rp['reviewer_group'],'status'=>$rp['status'],'required_components'=>$rp['required_components'],'submitted_components'=>$rp['submitted_components'],'is_me'=>(int)($rp['reviewer_user_id']??0)===$actorId);}
                $calc['reviewer_progress']=$safe;
                $isFinalized=(string)($review['status']??'')==='finalized';
                if(!$canView||!$isFinalized){
                    $calc['final_score']=null;
                    foreach($calc['components']??array() as &$componentRow){$componentRow['score']=null;$componentRow['group_scores']=array();}unset($componentRow);
                }
                // Assigned reviewers should not receive the employee's KRA details just because they are rating one component.
                if(!$canView){$calc['kra_summary']=array('verified_achievement'=>null,'reported_achievement'=>null,'kra_count'=>null);}
            }
            return $calc;
        },'Quarterly PMS score calculated.');
    }

    public function completeQuarterlyReview()
    {
        return $this->run(function(){
            $p=$this->payload();$review=$this->model->getQuarterlyReview($this->brandId(),(int)($p['quarterly_review_id']??0));
            $this->assert(!empty($review)&&$this->permission->canManageReview($this->ctx(),(int)$review['employee_id']),'You cannot complete this quarterly review.');
            return array('quarterly_review'=>$this->model->completeQuarterlyReview($this->brandId(),$this->actorId(),(int)$review['id']));
        },'Quarterly PMS review completed.');
    }

    public function finalizeQuarterlyReview()
    {
        return $this->run(function(){
            $this->assert($this->permission->isHrOrAdmin($this->ctx()),'Only HR/Admin can finalize quarterly PMS reviews.');
            $p=$this->payload();return array('quarterly_review'=>$this->model->finalizeQuarterlyReview($this->brandId(),$this->actorId(),(int)($p['quarterly_review_id']??0)));
        },'Quarterly PMS review finalized.');
    }

    public function annualSummary()
    {
        return $this->run(function(){
            $employeeId=$this->queryInt('employee_id');$periodId=$this->queryInt('performance_period_id');
            $this->assert($employeeId>0&&$periodId>0&&$this->permission->canViewEmployee($this->ctx(),$employeeId),'You cannot view this annual PMS summary.');
            return $this->service->annualSummary($this->brandId(),$employeeId,$periodId);
        },'Annual PMS summary loaded.');
    }

    public function outcomeRules() { return $this->run(function(){ $this->assert($this->permission->canManageSettings($this->ctx()),'You cannot view PMS outcome rules.');return array('rules'=>$this->model->listOutcomeRules($this->brandId(),$this->queryInt('framework_id')));},'PMS outcome rules loaded.'); }
    public function saveOutcomeRules() { return $this->run(function(){ $this->assert($this->permission->canManageSettings($this->ctx()),'You cannot manage PMS outcome rules.');$p=$this->payload();$frameworkId=(int)($p['framework_id']??0);$rules=is_array($p['rules']??null)?$p['rules']:array();return array('rules'=>$this->model->saveOutcomeRules($this->brandId(),$this->actorId(),$frameworkId,$rules));},'PMS outcome rules saved.'); }

    public function reviews() { return $this->run(function(){ $employeeId=$this->queryInt('employee_id');$managerId=0;if($employeeId>0){$this->assert($this->permission->canViewEmployee($this->ctx(),$employeeId),'You cannot view these appraisals.');}elseif(!$this->permission->isHrOrAdmin($this->ctx())&&$this->permission->isManager($this->ctx()))$managerId=$this->actorId();else if(!$this->permission->isHrOrAdmin($this->ctx()))$employeeId=$this->actorId();$rows=$this->model->listReviews($this->brandId(),$employeeId,$managerId,(string)($this->request->getGet('status')??''));return array('reviews'=>$rows,'rows'=>$rows);},'Appraisals loaded.'); }
    public function review($id=0) { return $this->run(function()use($id){
        $r=$this->model->getReview($this->brandId(),(int)$id);
        $this->assert(!empty($r)&&$this->permission->canViewEmployee($this->ctx(),(int)$r['employee_id']),'You cannot view this appraisal.');
        $annual=array();$appraisal=array();
        if((string)($r['review_type']??'')==='annual'){
            if(!empty($r['performance_period_id'])) try{$annual=$this->service->annualSummary($this->brandId(),(int)$r['employee_id'],(int)$r['performance_period_id']);}catch(\Throwable $ignored){}
            $appraisal=$this->service->appraisalSummary($this->brandId(),(int)$id);
        }
        $ctx=$this->ctx();
        $isHr=$this->permission->isHrOrAdmin($ctx);
        $canManage=$this->permission->canManageReview($ctx,(int)$r['employee_id']);
        $isSubject=(int)$r['employee_id']===$this->actorId();
        $showReviewerInputs=$isHr||$canManage;
        $workflow=is_array($appraisal['workflow']??null)?$appraisal['workflow']:$this->model->appraisalWorkflowSummary($this->brandId(),(int)$id,true);
        if($isSubject&&!$showReviewerInputs){
            $workflow=$this->employeeSafeAppraisalWorkflow($workflow);
            $appraisal=$this->employeeSafeAppraisalSummary($appraisal,(string)($r['status']??'')==='finalized');
            $appraisal['workflow']=$workflow;
            $r=$this->employeeSafeReview($r,(string)($r['status']??'')==='finalized');
        }
        return array(
            'review'=>$r,
            'recommendations'=>$showReviewerInputs?$this->model->listRecommendations($this->brandId(),(int)$id):array(),
            'annual_pms'=>$annual,
            'appraisal'=>$appraisal,
            'appraisal_workflow'=>$workflow,
            'verification'=>$isHr?$this->model->appraisalVerification($this->brandId(),(int)$id):array(),
            'appraisal_permissions'=>array(
                'is_subject'=>$isSubject,
                'can_view_reviewer_inputs'=>$showReviewerInputs,
                'can_view_hr_verification'=>$isHr,
                // Distinguish the authorized PMS administrator from an ordinary
                // HR verifier; always enforce the same right in the POST API.
                'can_admin_hr_override'=>$isHr && $this->permission->canManageSettings($ctx) && !$isSubject,
                'can_complete_manager_review'=>$canManage,
            ),
            'recommendation_context'=>$showReviewerInputs?$this->model->employeeRecommendationContext($this->brandId(),(int)$r['employee_id']):array(),
            'active_recommendation'=>$showReviewerInputs?$this->model->activeRecommendationForReview($this->brandId(),(int)$id):array(),
        );
    },'Appraisal loaded.'); }
    public function appraisalReviewerLaunchPreview($employeeId=0) { return $this->run(function()use($employeeId){
        $employeeId=(int)$employeeId;
        $ctx=$this->ctx();
        $this->assert($employeeId>0 && $this->permission->canManageReview($ctx,$employeeId),
            'You cannot view or launch an appraisal for this employee.');
        $frameworkId=$this->queryInt('framework_id');
        $this->assert($frameworkId>0,'Select an active Appraisal setup first.');
        return array('preview'=>$this->model->appraisalReviewerLaunchPreview($this->brandId(),$employeeId,$frameworkId));
    },'Appraisal reviewer preview loaded.'); }
    public function createReview() { return $this->run(function(){
        $p=$this->payload();$employeeId=(int)($p['employee_id']??0);$periodId=(int)($p['performance_period_id']??0);$ctx=$this->ctx();
        $this->assert($this->permission->canManageReview($ctx,$employeeId),'You cannot create an appraisal for this employee.');
        $type=strtolower(trim((string)($p['review_type']??'annual')));
        if($type==='annual'&&empty($p['framework_id'])){
            $framework=$this->model->defaultAppraisalFramework($this->brandId());
            if(empty($framework))throw new \LogicException('No active Appraisal framework is configured.');
            $p['framework_id']=(int)$framework['id'];
        }
        if(!$this->permission->isHrOrAdmin($ctx))$p['manager_id']=$this->actorId();
        return array('review'=>$this->model->createReview($this->brandId(),$this->actorId(),$p));
    },'Appraisal created.'); }
    public function bulkCreateReviews() { return $this->run(function(){
        $p=$this->payload();
        $ctx=$this->ctx();
        $employeeIds=is_array($p['employee_ids']??null)?$p['employee_ids']:array();
        $employeeIds=array_values(array_unique(array_filter(array_map('intval',$employeeIds),static function($id){return $id>0;})));
        $this->assert(!empty($employeeIds),'Select at least one employee.');
        $this->assert(count($employeeIds)<=500,'Bulk appraisal sending is limited to 500 employees at a time.');
        foreach($employeeIds as $employeeId){
            $this->assert($this->permission->canManageReview($ctx,$employeeId),'One or more selected employees are outside your Performance scope.');
        }
        $type=strtolower(trim((string)($p['review_type']??'annual')));
        if($type==='annual'&&empty($p['framework_id'])){
            $framework=$this->model->defaultAppraisalFramework($this->brandId());
            if(empty($framework))throw new \LogicException('No active Appraisal framework is configured.');
            $p['framework_id']=(int)$framework['id'];
        }
        if(!$this->permission->isHrOrAdmin($ctx))$p['manager_id']=$this->actorId();
        $p['self_review_required']=0;
        return array('bulk'=>$this->model->createReviewsBulk($this->brandId(),$this->actorId(),$employeeIds,$p));
    },'Appraisals launched.'); }
    public function submitSelfReview() { return $this->run(function(){ $p=$this->payload();$r=$this->model->getReview($this->brandId(),(int)($p['review_id']??0));$this->assert(!empty($r)&&(int)$r['employee_id']===$this->actorId(),'You cannot submit this appraisal.');return array('review'=>$this->model->submitSelfReview($this->brandId(),$this->actorId(),(int)$r['id'],$p));},'Self appraisal submitted.'); }
    public function completeManagerReview() { return $this->run(function(){ $p=$this->payload();$r=$this->model->getReview($this->brandId(),(int)($p['review_id']??0));$this->assert(!empty($r)&&$this->permission->canManageReview($this->ctx(),(int)$r['employee_id']),'You cannot complete this appraisal.');$rating=array_key_exists('manager_rating',$p)&&$p['manager_rating']!==''?(float)$p['manager_rating']:null;$scores=is_array($p['component_scores']??null)?$p['component_scores']:array();return array('review'=>$this->service->completeManagerReview($this->brandId(),$this->actorId(),(int)$r['id'],$rating,(string)($p['manager_comment']??''),$scores));},'Manager appraisal completed.'); }
    public function finalizeReview() { return $this->run(function(){ $p=$this->payload();$review=$this->model->getReview($this->brandId(),(int)($p['review_id']??0));$this->assert(!empty($review)&&$this->permission->canManageReview($this->ctx(),(int)$review['employee_id']),'Only the reporting manager or authorized HR can publish this appraisal result.');return array('review'=>$this->service->finalizeReview($this->brandId(),$this->actorId(),(int)$review['id']));},'Appraisal result published.'); }

    public function reviewerTasks() { return $this->run(function(){return array('tasks'=>$this->model->listAppraisalReviewerTasks($this->brandId(),$this->actorId(),false));},'Appraisal review requests loaded.'); }
    public function reviewerTask($id=0) { return $this->run(function()use($id){$task=$this->model->getAppraisalReviewerAssignment($this->brandId(),(int)$id);$this->assert(!empty($task)&&(int)($task['reviewer_employee_id']??0)===$this->actorId(),'This review request is not assigned to you.');return array('task'=>$task);},'Appraisal review request loaded.'); }
    public function submitReviewerTask($id=0) { return $this->run(function()use($id){$p=$this->payload();$answers=is_array($p['answers']??null)?$p['answers']:array();return array('task'=>$this->model->submitAppraisalReviewerTask($this->brandId(),$this->actorId(),(int)$id,$answers));},'Appraisal review submitted.'); }
    public function replaceReviewerTask($id=0) { return $this->run(function()use($id){$this->assert($this->permission->isHrOrAdmin($this->ctx()),'Only authorized HR/Admin users can replace an Appraisal reviewer.');$p=$this->payload();return array('task'=>$this->model->replaceAppraisalReviewer($this->brandId(),$this->actorId(),(int)$id,(int)($p['reviewer_employee_id']??0),(string)($p['reason']??'')));},'Appraisal reviewer replaced.'); }
    public function hrTakeoverReviewerTask($id=0) { return $this->run(function()use($id){
        $this->assert($this->permission->isHrOrAdmin($this->ctx()),'Only authorized HR/Admin can take over missing appraisal reviews.');
        $p=$this->payload();
        $reason=trim((string)($p['reason']??''));
        $this->assert(strlen($reason)>=8,'Explain why HR is taking over this reviewer task (at least 8 characters).');
        $assignment=$this->model->getAppraisalReviewerAssignment($this->brandId(),(int)$id);
        $this->assert(!empty($assignment),'Reviewer task was not found.');
        $this->assert((int)$assignment['employee_id']!==$this->actorId(),'HR cannot review their own appraisal.');
        $this->assert((int)($assignment['reviewer_employee_id']??0)!==$this->actorId(),'This review is already assigned to you.');
        $this->assert(in_array((string)$assignment['reviewer_type'],array('manager','hod','peer'),true),'Only open Peer, HOD or Reporting Manager reviews can be taken over.');
        return array('task'=>$this->model->replaceAppraisalReviewer($this->brandId(),$this->actorId(),(int)$id,$this->actorId(),'HR takeover: '.$reason));
    },'Reviewer task assigned to HR with an audit trail.'); }
    public function eligibleHrVerifiers() { return $this->run(function(){
        $this->assert($this->permission->isHrOrAdmin($this->ctx()),'Only authorized HR/Admin can view eligible HR verifiers.');
        return array('verifiers'=>$this->model->listEligibleHrVerifiers($this->brandId()));
    },'HR verifiers loaded.'); }
    public function verificationQueue() { return $this->run(function(){
        $this->assert($this->permission->isHrOrAdmin($this->ctx()),'You cannot access HR Appraisal verification.');
        return array('reviews'=>$this->model->listAppraisalVerificationQueue($this->brandId(),$this->actorId(),true));
    },'HR verification queue loaded.'); }
    public function claimHrVerification($id=0) { return $this->run(function()use($id){
        $this->assert($this->permission->isHrOrAdmin($this->ctx()),'Only authorized HR/Admin can claim verification.');
        return array('assignment'=>$this->model->claimHrVerification($this->brandId(),$this->actorId(),(int)$id));
    },'HR verification claimed.'); }
    public function reassignHrVerification($id=0) { return $this->run(function()use($id){
        $this->assert($this->permission->canManageSettings($this->ctx()) && $this->permission->isHrOrAdmin($this->ctx()),'Only authorized HR/Admin can reassign verification.');
        $p=$this->payload();
        return array('assignment'=>$this->model->reassignHrVerification($this->brandId(),$this->actorId(),(int)$id,(int)($p['verifier_employee_id']??0),(string)($p['reason']??'')));
    },'HR verifier reassigned.'); }
    public function verification($id=0) { return $this->run(function()use($id){$this->assert($this->permission->isHrOrAdmin($this->ctx()),'You cannot access HR Appraisal verification.');$review=$this->model->getReview($this->brandId(),(int)$id);$this->assert(!empty($review),'Appraisal was not found.');$assignment=$this->model->activeHrVerificationAssignment($this->brandId(),(int)$id);
        $snapshot=json_decode((string)($assignment['policy_snapshot']??''),true);
        $shared=(string)($snapshot['policy']['hr_verifier_mode']??'assigned')==='shared';
        $assignedId=(int)($assignment['reviewer_employee_id']??0);
        return array('review'=>$review,'appraisal'=>$this->service->appraisalSummary($this->brandId(),(int)$id),
            'workflow'=>$this->model->appraisalWorkflowSummary($this->brandId(),(int)$id,true),
            'verification'=>$this->model->appraisalVerification($this->brandId(),(int)$id),
            'verifier_assignment'=>array('assigned_verifier_id'=>$assignedId,'mode'=>$shared?'shared':'assigned',
                'can_claim'=>$shared && $assignedId===0 && (string)($review['status']??'')!=='finalized' && (int)($review['employee_id']??0)!==$this->actorId(),
                'can_verify'=>$assignedId>0 && $assignedId===$this->actorId()));},'HR verification loaded.'); }
    public function verifyAppraisal($id=0) { return $this->run(function()use($id){
        $this->assert($this->permission->isHrOrAdmin($this->ctx()),'You cannot verify Appraisals.');
        $p=$this->payload(); $action=(string)($p['action']??'verify_finalize');
        $adminOverride=!empty($p['admin_override']);
        if($adminOverride){
            $this->assert($this->permission->canManageSettings($this->ctx()),'Only authorized PMS administrators can override an assigned HR verifier.');
            $this->assert(in_array($action,array('save','verify_finalize'),true),'This action does not support an administrator override.');
            $this->assert(strlen(trim((string)($p['admin_override_reason']??'')))>=8,'Provide an administrator override reason (at least 8 characters).');
        }
        $review=$this->model->getReview($this->brandId(),(int)$id);
        $this->assert(!empty($review),'Appraisal not found.');
        $this->assert((int)$review['employee_id']!==$this->actorId(),'HR cannot verify their own appraisal.');
        if($action==='verify_finalize' && (string)$review['status']!=='completed' && (string)$review['status']!=='finalized'){
            // No reporting-manager handoff. HR can finalize directly when all
            // frozen reviewer components are present; no absent input is fabricated.
            // Enforce verifier ownership BEFORE writing any score snapshots.
            $hr=$this->model->activeHrVerificationAssignment($this->brandId(),(int)$id);
            $ownerId=(int)($hr['reviewer_employee_id']??0);
            $this->assert(!empty($hr) && ($ownerId===$this->actorId() || ($adminOverride && $ownerId>0)),
                'Claim the shared verification or ask HR management to assign this appraisal to you.');
            $this->service->completeManagerReview($this->brandId(),$this->actorId(),(int)$id,null,
                'Prepared by HR from completed reviewer and automatic component results.',array(),true);
        }
        $review=$this->model->verifyAppraisal($this->brandId(),$this->actorId(),(int)$id,$p,array('admin_override'=>$adminOverride));
        if($action==='verify_finalize')$review=$this->service->finalizeReview($this->brandId(),$this->actorId(),(int)$id);
        return array('review'=>$review,'verification'=>$this->model->appraisalVerification($this->brandId(),(int)$id));
    },'HR verification action saved.'); }

    public function recommendations() { return $this->run(function(){
        $reviewId=$this->queryInt('review_id');$employeeId=$this->queryInt('employee_id');$ctx=$this->ctx();
        if($reviewId>0){
            $review=$this->model->getReview($this->brandId(),$reviewId);
            $this->assert(!empty($review)&&$this->permission->canViewEmployee($ctx,(int)$review['employee_id']),'You cannot view these recommendations.');
            if($employeeId>0&&$employeeId!==(int)$review['employee_id'])throw new \InvalidArgumentException('Recommendation filters do not match the selected appraisal.');
        }elseif($employeeId>0){
            $this->assert($this->permission->canViewEmployee($ctx,$employeeId),'You cannot view these recommendations.');
        }else{
            $this->assert($this->permission->isHrOrAdmin($ctx),'A review or employee filter is required.');
        }
        return array('recommendations'=>$this->model->listRecommendations($this->brandId(),$reviewId,$employeeId));
    },'Recommendations loaded.'); }
    public function saveRecommendation() { return $this->run(function(){ $p=$this->payload();$r=$this->model->getReview($this->brandId(),(int)($p['review_id']??0));$this->assert(!empty($r)&&$this->permission->canRecommend($this->ctx(),(int)$r['employee_id']),'You cannot recommend an outcome for this employee.');return array('recommendation'=>$this->model->saveRecommendation($this->brandId(),$this->actorId(),(int)$r['id'],$p));},'Recommendation saved.'); }
    public function saveTeamRecommendation() { return $this->run(function(){
        $p=$this->payload();$employeeId=(int)($p['employee_id']??0);$periodId=(int)($p['performance_period_id']??0);
        $this->assert($employeeId>0&&$this->permission->canRecommend($this->ctx(),$employeeId),'You cannot recommend an action for this employee.');
        if($employeeId===$this->actorId())throw new \LogicException('You cannot submit a manager recommendation for yourself.');
        return array('recommendation'=>$this->model->saveTeamRecommendation($this->brandId(),$this->actorId(),$employeeId,$periodId,$p));
    },'Manager recommendation saved.'); }
    public function outcomes() { return $this->run(function(){
        $ctx=$this->ctx();$brandId=$this->brandId();$actorId=$this->actorId();$reviewId=$this->queryInt('review_id');$employeeId=$this->queryInt('employee_id');
        $canManage=$this->permission->canManageOutcomes($ctx);$isManager=$this->permission->isManager($ctx);
        if($reviewId>0){
            $review=$this->model->getReview($brandId,$reviewId);
            $this->assert(!empty($review)&&$this->permission->canViewEmployee($ctx,(int)$review['employee_id']),'You cannot view these Performance Workbench items.');
            if($employeeId>0&&$employeeId!==(int)$review['employee_id'])throw new \InvalidArgumentException('Workbench filters do not match the selected appraisal.');
            $employeeId=(int)$review['employee_id'];
        }
        $rows=array();$recs=array();
        if($canManage){
            $rows=$this->model->listOutcomes($brandId,$reviewId,$employeeId);
            $recs=$this->model->listRecommendations($brandId,$reviewId,$employeeId);
        }elseif($isManager){
            if($employeeId>0){
                $this->assert($this->permission->canViewEmployee($ctx,$employeeId),'You cannot view Workbench items for this employee.');
                $rows=$this->model->listOutcomes($brandId,$reviewId,$employeeId);
                $recs=$this->model->listRecommendations($brandId,$reviewId,$employeeId);
            }else{
                $reports=$this->model->listDirectReports($brandId,$actorId);
                foreach($reports as $report){
                    $eid=(int)($report['id']??0);if($eid<=0)continue;
                    $rows=array_merge($rows,$this->model->listOutcomes($brandId,0,$eid));
                    $recs=array_merge($recs,$this->model->listRecommendations($brandId,0,$eid));
                }
                usort($rows,static function($a,$b){return (int)($b['id']??0)<=>(int)($a['id']??0);});
                usort($recs,static function($a,$b){return (int)($b['id']??0)<=>(int)($a['id']??0);});
            }
        }else{
            if($employeeId>0&&$employeeId!==$actorId)throw new \RuntimeException('FORBIDDEN: You cannot view Workbench items for another employee.');
            $employeeId=$actorId;
            $rows=array_values(array_filter($this->model->listOutcomes($brandId,$reviewId,$employeeId),static function(array $row):bool{return in_array((string)($row['decision']??''),array('approved','modified'),true);}));
            // Manager recommendations remain private until an authorized decision is recorded.
            $recs=array();
            foreach($rows as &$employeeOutcome){
                unset($employeeOutcome['comments'],$employeeOutcome['decided_by_user_id'],$employeeOutcome['decided_by_name'],$employeeOutcome['execution_notes'],$employeeOutcome['execution_completed_by_user_id'],$employeeOutcome['execution_completed_by_name'],$employeeOutcome['recommendation_comments'],$employeeOutcome['audit_history']);
            }
            unset($employeeOutcome);
        }

        $enrich=function(array $row)use($brandId){
            $source=(string)($row['source_type']??'appraisal');
            $score=null;$frameworkId=(int)($row['framework_id']??0);$type=(string)($row['outcome_type']??($row['recommendation_type']??''));
            $employeeId=(int)($row['employee_id']??0);
            if($source==='appraisal'){
                if(array_key_exists('appraisal_score_snapshot',$row)&&$row['appraisal_score_snapshot']!==null)$score=(float)$row['appraisal_score_snapshot'];
                elseif(array_key_exists('pms_score_snapshot',$row)&&$row['pms_score_snapshot']!==null)$score=(float)$row['pms_score_snapshot'];
            }
            $row['system_eligibility']=array();
            if($source==='appraisal'&&$score!==null&&$type!==''){
                $elig=$this->model->resolveOutcomeEligibility($brandId,$score,$frameworkId);
                if(isset($elig[$type]))$row['system_eligibility']=$elig[$type];
            }
            if($employeeId>0&&in_array($type,array('increment','promotion_increment'),true)){
                try{$row['compensation_readiness']=$this->model->compensationReadiness($brandId,$employeeId,(string)($row['effective_date']??date('Y-m-d')));}catch(\Throwable $ignored){$row['compensation_readiness']=array('salary_status'=>'unknown','message'=>$ignored->getMessage());}
            }
            if(!empty($row['id'])&&isset($row['outcome_type'])&&in_array((string)$row['outcome_type'],array('increment','promotion_increment'),true)&&in_array((string)($row['decision']??''),array('approved','modified'),true)){
                if((string)($row['execution_status']??'')==='completed'){
                    try{$row['salary_execution_summary']=$this->model->salaryExecutionSummary($brandId,$row);}catch(\Throwable $ignored){$row['salary_execution_summary']=array('available'=>false);}
                    $row['salary_execution_preview']=array('ready'=>false,'executed'=>true,'message'=>'');
                }else{
                    try{$row['salary_execution_preview']=$this->model->salaryIncrementPreview($brandId,(int)$row['id']);}catch(\Throwable $ignored){$row['salary_execution_preview']=array('ready'=>false,'message'=>$ignored->getMessage());}
                }
            }
            return $row;
        };
        $rows=array_map($enrich,$rows);$recs=array_map($enrich,$recs);
        return array(
            'outcomes'=>$rows,
            'rows'=>$rows,
            'recommendations'=>$recs,
            'can_manage_outcomes'=>$canManage,
            'scope'=>$canManage?'organization':($isManager?'team':'self')
        );
    },'Workbench loaded.'); }
    public function decideOutcome() { return $this->run(function(){ $this->assert($this->permission->canManageOutcomes($this->ctx()),'You cannot record authorized Workbench decisions.');return array('outcome'=>$this->model->decideOutcome($this->brandId(),$this->actorId(),$this->payload()));},'Workbench decision saved.'); }
    public function completeOutcome() { return $this->run(function(){ $this->assert($this->permission->canManageOutcomes($this->ctx()),'You cannot complete Workbench execution.');$p=$this->payload();return array('outcome'=>$this->model->markOutcomeComplete($this->brandId(),$this->actorId(),(int)($p['outcome_id']??0),(string)($p['comments']??'')));},'Workbench execution marked completed.'); }

    public function checkins() { return $this->run(function(){ $employeeId=$this->queryInt('employee_id');$this->assert($employeeId>0&&$this->permission->canViewEmployee($this->ctx(),$employeeId),'You cannot view these check-ins.');return array('checkins'=>$this->model->listCheckins($this->brandId(),$employeeId,$this->queryInt('performance_period_id')));},'Check-ins loaded.'); }
    public function saveCheckin() { return $this->run(function(){ $p=$this->payload();$employeeId=(int)($p['employee_id']??0);$this->assert($this->permission->canRecordCheckin($this->ctx(),$employeeId),'You cannot record this check-in.');return array('checkin'=>$this->model->saveCheckin($this->brandId(),$this->actorId(),$employeeId,$p));},'Check-in saved.'); }
    public function development() { return $this->run(function(){ $employeeId=$this->queryInt('employee_id');$this->assert($employeeId>0&&$this->permission->canViewEmployee($this->ctx(),$employeeId),'You cannot view development records.');return array('development'=>$this->model->listDevelopment($this->brandId(),$employeeId,$this->queryInt('performance_period_id')));},'Development records loaded.'); }
    public function saveDevelopment() { return $this->run(function(){ $p=$this->payload();$employeeId=(int)($p['employee_id']??0);$this->assert($this->permission->canManageDevelopment($this->ctx(),$employeeId),'You cannot manage development records.');return array('development'=>$this->model->saveDevelopment($this->brandId(),$this->actorId(),$employeeId,$p,(int)($p['id']??0)));},'Development record saved.'); }
    public function reviewTypes() { return $this->run(function(){return array('review_types'=>$this->model->listReviewTypes($this->brandId()));},'Review types loaded.'); }
    public function saveReviewType() { return $this->run(function(){ $this->assert($this->permission->canManageSettings($this->ctx()),'You cannot manage review types.');return array('review_type'=>$this->model->saveReviewType($this->brandId(),$this->actorId(),$this->payload()));},'Review type saved.'); }
    public function settings() { return $this->run(function(){$this->assert($this->permission->canManageSettings($this->ctx()),'You cannot access Performance settings.');return array('settings'=>$this->model->getSettings($this->brandId()),'frameworks'=>$this->model->listFrameworks($this->brandId()),'review_models'=>$this->model->listReviewModels($this->brandId()));},'Performance settings loaded.'); }
    public function saveSettings() { return $this->run(function(){ $this->assert($this->permission->canManageSettings($this->ctx()),'You cannot manage Performance settings.');return array('settings'=>$this->model->saveSettings($this->brandId(),$this->actorId(),$this->payload()));},'Performance settings saved.'); }

    /**
     * Appraisal subjects receive aggregate progress only. Frozen reviewer identities,
     * answers, policy snapshots, source calculations and HR internals are manager/HR data.
     */
    protected function employeeSafeAppraisalWorkflow(array $workflow): array
    {
        $safe=array(
            'available'=>!empty($workflow['available']),
            'peer_minimum_met'=>!empty($workflow['peer_minimum_met']),
            'hod_ready'=>!empty($workflow['hod_ready']),
            'manager_ready'=>!empty($workflow['manager_ready']),
            'employee_self_ready'=>!empty($workflow['employee_self_ready']),
            'components_ready'=>!empty($workflow['components_ready']),
            'ready_for_hr'=>!empty($workflow['ready_for_hr']),
            'stage'=>(string)($workflow['stage']??''),
            'assignments'=>array(),
            'source_scores'=>array(),
            'indicators'=>array(),
        );
        $sources=is_array($workflow['policy']['component_sources']??null)?$workflow['policy']['component_sources']:array();
        $sourceReady=function(string $source) use ($safe): bool {
            if($source==='peer_review'){ return $safe['peer_minimum_met']; }
            if($source==='reporting_manager'){ return $safe['manager_ready']; }
            if($source==='department_head'){ return $safe['hod_ready']; }
            return false;
        };
        $safe['component_status']=array(
            'team_cooperation'=>$sourceReady((string)($sources['team_cooperation']??'peer_review'))?'completed':'in_progress',
            'learning'=>$sourceReady((string)($sources['learning']??'reporting_manager'))?'completed':'in_progress',
            'manager_rating'=>$sourceReady((string)($sources['manager_rating']??'department_head'))?'completed':'in_progress',
        );
        // Employees may be told which official source is pending, but never which
        // reviewer, answer, calibration note or internal score caused the status.
        $safe['blockers']=array();
        foreach(($workflow['blockers']??array()) as $blocker){
            $code=(string)($blocker['code']??'');
            if($code==='attendance_pending'){
                $safe['blockers'][]=array('code'=>$code,'label'=>'Attendance','detail'=>'No eligible HRMS attendance data is available for this appraisal timeframe.');
            }elseif($code==='performance_pending'){
                $safe['blockers'][]=array('code'=>$code,'label'=>'KRA / Performance','detail'=>'The qualifying KRA source is not available yet.');
            }elseif(in_array($code,array('peer_reviews_pending','hod_review_pending','manager_review_pending','learning_review_pending'),true)){
                $safe['blockers'][]=array('code'=>$code,'label'=>'Required review','detail'=>'A required review is still in progress.');
            }
        }
        return $safe;
    }

    protected function employeeSafeAppraisalSummary(array $appraisal, bool $finalized): array
    {
        $workflow=is_array($appraisal['workflow']??null)?$appraisal['workflow']:array();
        $sources=is_array($workflow['policy']['component_sources']??null)?$workflow['policy']['component_sources']:array();
        $sourceReady=function(string $source) use ($workflow): bool {
            if($source==='peer_review'){ return !empty($workflow['peer_minimum_met']); }
            if($source==='reporting_manager'){ return !empty($workflow['manager_ready']); }
            if($source==='department_head'){ return !empty($workflow['hod_ready']); }
            return false;
        };
        $status=array(
            'team_cooperation'=>$sourceReady((string)($sources['team_cooperation']??'peer_review'))?'Review completed':'Review in progress',
            'learning'=>$sourceReady((string)($sources['learning']??'reporting_manager'))?'Review completed':'Review in progress',
            'manager_rating'=>$sourceReady((string)($sources['manager_rating']??'department_head'))?'Review completed':'Review in progress',
        );
        if(!$finalized){
            foreach(($appraisal['components']??array()) as &$component){
                $key=(string)($component['component_key']??'');
                if(!isset($status[$key]))continue;
                $component['score']=null;
                $component['weighted_percent']=null;
                $component['source_note']=$status[$key];
                $component['display_status']=$status[$key];
            }
            unset($component);
            $appraisal['final_score']=null;
            $appraisal['final_percent']=null;
            $appraisal['performance_band']=array();
        }
        $appraisal['questions']=array_values(array_filter($appraisal['questions']??array(),static function($question){
            return !in_array((string)($question['component_key']??$question['section_key']??''),array('team_cooperation','learning','manager_rating'),true);
        }));
        return $appraisal;
    }

    protected function employeeSafeReview(array $review, bool $finalized): array
    {
        unset($review['manager_comment'],$review['recommendations'],$review['outcomes']);
        $review['appraisal_questions']=array_values(array_filter($review['appraisal_questions']??array(),static function($question){
            return !in_array((string)($question['component_key']??$question['section_key']??''),array('team_cooperation','learning','manager_rating'),true);
        }));
        if(!$finalized){
            foreach(($review['appraisal_components']??array()) as &$component){
                if(in_array((string)($component['component_key']??''),array('team_cooperation','learning','manager_rating'),true)){
                    $component['score']=null;
                    $component['weighted_percent']=null;
                    unset($component['comment'],$component['source_note']);
                }
            }
            unset($component);
        }
        return $review;
    }

    protected function run(callable $callback, string $message)
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        try { return $this->hrmsJsonSuccess(is_array($data=$callback())?$data:array(), $message); }
        catch (\InvalidArgumentException $e) { return $this->hrmsJsonError($e->getMessage(), 422); }
        catch (\LogicException $e) { return $this->hrmsJsonError($e->getMessage(), 409); }
        catch (\RuntimeException $e) { if (strpos($e->getMessage(),'FORBIDDEN:')===0) return $this->hrmsJsonError(trim(substr($e->getMessage(),10)),403); return $this->hrmsJsonError($e->getMessage(),400); }
        catch (Throwable $e) { log_message('error','Performance API failed: '.$e->getMessage()); return $this->hrmsJsonError('Unable to complete Performance action.',500); }
    }

    protected function payload(): array
    {
        $json=$this->request->getJSON(true);if(is_array($json))return $json;$post=$this->request->getPost();return is_array($post)?$post:array();
    }
    protected function queryInt(string $key): int { $v=$this->request->getGet($key);return is_numeric($v)?max(0,(int)$v):0; }
    protected function brandId(): string { return \App\Services\HRMS\FactorOrganizationKey::id($this->getHrmsBrandId()); }
    protected function actorId(): int { return (int)$this->getHrmsUserId(); }
    protected function ctx(): array { return $this->getHrmsContext(); }
    protected function assert(bool $ok, string $message): void { if(!$ok) throw new \RuntimeException('FORBIDDEN: '.$message); }
}
