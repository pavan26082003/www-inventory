<?php

namespace App\Services\HRMS\Performance;

use App\Models\HRMS\Performance\PerformanceModel;
use App\Models\HRMS\HRMSAttendanceModel;

/** Application service joining objective calculations, bands and review snapshots. */
class PerformanceService
{
    /** @var PerformanceModel */
    private $model;
    /** @var PerformanceAchievementService */
    private $achievement;
    /** @var HRMSAttendanceModel */
    private $attendance;

    public function __construct(PerformanceModel $model, ?PerformanceAchievementService $achievement = null, ?HRMSAttendanceModel $attendance = null)
    {
        $this->model = $model;
        $this->achievement = $achievement ?: new PerformanceAchievementService();
        $this->attendance = $attendance ?: new HRMSAttendanceModel();
    }

    /**
     * $known lets a caller that already loaded the employee and period (teamSummary) skip those two lookups:
     * array('employee'=>array, 'period'=>array). Omitted for every other caller.
     */
    public function achievementSummary($brandId, int $employeeId, int $periodId, array $known = array()): array
    {
        $period = !empty($known['period']) ? $known['period'] : $this->model->getPeriod($brandId, $periodId);
        if (empty($period)) {
            throw new \InvalidArgumentException('Performance period was not found.');
        }
        $employee = !empty($known['employee']) ? $known['employee'] : $this->model->employee($brandId, $employeeId);
        if (empty($employee)) {
            throw new \InvalidArgumentException('Employee was not found.');
        }
        $objectives = $this->model->listObjectives($brandId, $employeeId, $periodId, false);
        foreach ($objectives as &$objective) {
            $kpiSummary = $this->model->kraKpiSummary($brandId, (int) ($objective['id'] ?? 0));
            $objective['kpi_summary'] = $kpiSummary;
            $objective['kpis'] = $kpiSummary['kpis'] ?? array();
            if (!empty($kpiSummary['kpi_count'])) {
                $objective['employee_progress'] = $kpiSummary['reported_achievement'];
                $objective['manager_verified_progress'] = !empty($kpiSummary['all_verified']) ? $kpiSummary['verified_achievement'] : null;
                $objective['manager_verification_status'] = !empty($kpiSummary['all_verified']) ? 'verified' : 'pending';
            }
        }
        unset($objective);
        $summary = $this->achievement->summarize($objectives, (string) ($period['weighting_mode'] ?? 'equal'));
        $score = $summary['manager_adjusted_achievement'];
        $band = array();
        if ($summary['calculation_ready'] && $score !== null) {
            $band = $this->model->resolveBand($brandId, (float) $score);
        }
        return array(
            'employee' => $employee,
            'period' => $period,
            'summary' => $summary,
            'performance_band' => $band,
            'objectives' => $objectives,
        );
    }

    public function currentAchievementSummary($brandId, int $employeeId, array $knownEmployee = array()): array
    {
        $employee = !empty($knownEmployee) ? $knownEmployee : $this->model->employee($brandId,$employeeId);
        if (empty($employee)) { throw new \InvalidArgumentException('Employee was not found.'); }
        $objectives = $this->model->listObjectives($brandId,$employeeId,0,false);
        foreach ($objectives as &$objective) {
            $kpiSummary=$this->model->kraKpiSummary($brandId,(int)($objective['id']??0));
            $objective['kpi_summary']=$kpiSummary;
            $objective['kpis']=$kpiSummary['kpis']??array();
            if (!empty($kpiSummary['kpi_count'])) {
                $objective['employee_progress']=$kpiSummary['reported_achievement'];
                $objective['manager_verified_progress']=!empty($kpiSummary['all_verified'])?$kpiSummary['verified_achievement']:null;
                $objective['manager_verification_status']=!empty($kpiSummary['all_verified'])?'verified':'pending';
            }
        }
        unset($objective);
        $summary=$this->achievement->summarize($objectives,'equal');
        $score=$summary['manager_adjusted_achievement'];
        return array('employee'=>$employee,'period'=>array(),'summary'=>$summary,'performance_band'=>($summary['calculation_ready']&&$score!==null)?$this->model->resolveBand($brandId,(float)$score):array(),'objectives'=>$objectives);
    }

    public function employeeProfile($brandId, int $employeeId, int $periodId = 0): array
    {
        $employee = $this->model->employee($brandId, $employeeId);
        if (empty($employee)) { throw new \InvalidArgumentException('Employee was not found.'); }
        $period = $periodId > 0 ? $this->model->getPeriod($brandId, $periodId) : array();
        $achievement = !empty($period) ? $this->achievementSummary($brandId,$employeeId,(int)$period['id']) : $this->currentAchievementSummary($brandId,$employeeId);
        $quarterly = !empty($period['id']) ? $this->model->listQuarterlyReviews($brandId, $employeeId, (int) $period['id']) : array();
        $annual = !empty($period['id']) ? $this->annualSummary($brandId, $employeeId, (int) $period['id']) : array(
            'employee_id'=>$employeeId,'performance_period_id'=>0,'framework'=>array(),'quarters'=>array(),'completed_quarters'=>0,'finalized_quarters'=>0,'required_quarters'=>0,'ready'=>false,'annual_average'=>null,'rating_scale_max'=>10,'mixed_frameworks'=>false,'eligibility'=>array(),
        );
        return array(
            'employee' => $employee,
            'period' => $period,
            'achievement' => $achievement,
            'quarterly_reviews' => $quarterly,
            'annual_pms' => $annual,
            'reviews' => $this->model->listReviews($brandId, $employeeId),
            'checkins' => $this->model->listCheckins($brandId, $employeeId, !empty($period['id']) ? (int) $period['id'] : 0),
            'development' => $this->model->listDevelopment($brandId, $employeeId, !empty($period['id']) ? (int) $period['id'] : 0),
        );
    }

    public function teamSummary($brandId, array $employees, int $periodId = 0): array
    {
        $rows = array();
        // One period lookup and one review query for the whole team (was one of each per employee).
        $sharedPeriod = $periodId > 0 ? $this->model->getPeriod($brandId, $periodId) : array();
        $reviewsByEmployee = array();
        if (!empty($employees)) {
            foreach ($this->model->listReviews($brandId) as $reviewRow) {
                $reviewsByEmployee[(int) ($reviewRow['employee_id'] ?? 0)][] = $reviewRow;
            }
        }
        foreach ($employees as $employee) {
            $employeeId = (int) ($employee['id'] ?? 0);
            if ($employeeId <= 0) { continue; }
            $period = $sharedPeriod;
            $result = !empty($period) ? $this->achievementSummary($brandId,$employeeId,(int)$period['id'],array('employee'=>$employee,'period'=>$period)) : $this->currentAchievementSummary($brandId,$employeeId,$employee);
            $summary = is_array($result['summary'] ?? null) ? $result['summary'] : array();
            $objectives = is_array($result['objectives'] ?? null) ? $result['objectives'] : array();
            $overdue = 0;
            $kpiCount = 0;
            $verifiedKpiCount = 0;
            $submittedKpiCount = 0;
            $returnedKpiCount = 0;
            $overdueKpiCount = 0;
            foreach ($objectives as $objective) {
                if (!empty($objective['due_date']) && (string) $objective['due_date'] < date('Y-m-d') && (string) ($objective['status'] ?? '') !== 'completed') { $overdue++; }
                $kpis = is_array($objective['kpi_summary']['kpis'] ?? null) ? $objective['kpi_summary']['kpis'] : array();
                foreach ($kpis as $kpi) {
                    if ((string) ($kpi['status'] ?? '') === 'cancelled') { continue; }
                    $kpiCount++;
                    $verification = (string) ($kpi['verification_status'] ?? 'pending');
                    $status = (string) ($kpi['status'] ?? 'not_started');
                    if (in_array($verification, array('verified','adjusted'), true)) { $verifiedKpiCount++; }
                    if ($status === 'submitted') { $submittedKpiCount++; }
                    if ($status === 'returned' || $verification === 'returned') { $returnedKpiCount++; }
                    if (!empty($kpi['due_date']) && (string) $kpi['due_date'] < date('Y-m-d') && !in_array($status, array('verified','cancelled'), true)) { $overdueKpiCount++; }
                }
            }
            $annualPms = !empty($period['id']) ? $this->annualSummary($brandId, $employeeId, (int) $period['id']) : array(
                'employee_id'=>$employeeId,'performance_period_id'=>0,'framework'=>array(),'quarters'=>array(),
                'completed_quarters'=>0,'finalized_quarters'=>0,'required_quarters'=>0,'ready'=>false,
                'annual_average'=>null,'rating_scale_max'=>10,'mixed_frameworks'=>false,'eligibility'=>array(),
            );
            $rows[] = array(
                'employee'=>$employee,'period'=>$period,'summary'=>$summary,'performance_band'=>$result['performance_band'] ?? array(),
                'objective_count'=>count($objectives),'overdue_count'=>$overdue,
                'kpi_count'=>$kpiCount,'verified_kpi_count'=>$verifiedKpiCount,'submitted_kpi_count'=>$submittedKpiCount,
                'returned_kpi_count'=>$returnedKpiCount,'overdue_kpi_count'=>$overdueKpiCount,
                'pending_verification_count'=>$submittedKpiCount,
                'annual_pms'=>$annualPms,
                'reviews'=>$reviewsByEmployee[$employeeId] ?? array(),
            );
        }
        return $rows;
    }

    public function attendancePeriodSummary($brandId, int $employeeId, string $dateFrom, string $dateTo): array
    {
        return $this->attendance->getEmployeeAttendancePeriodSummary($brandId, $employeeId, $dateFrom, $dateTo);
    }

    private function appraisalKraCalculation(array $objectives, string $weightingMode, string $evaluationFrom, string $evaluationTo): array
    {
        $active=array_values(array_filter($objectives,static function($row){return (string)($row['status']??'')!=='cancelled';}));
        $total=count($active);
        $completed=0;
        $completedWeight=0.0;
        $weightTotal=0.0;
        $allWeighted=true;
        foreach($active as $row){
            $weight=$row['weight']??null;
            if($weight===null||$weight==='')$allWeighted=false;else $weightTotal+=(float)$weight;
            if((string)($row['status']??'')!=='completed')continue;
            $completedAt=(string)($row['completed_at']??$row['last_verified_at']??$row['updated_at']??$row['created_at']??'');
            if($completedAt==='')continue;
            $completedDay=substr($completedAt,0,10);
            if($completedDay<$evaluationFrom||$completedDay>$evaluationTo)continue;
            $completed++;
            if($weight!==null&&$weight!=='')$completedWeight+=(float)$weight;
        }
        $weightingMode=strtolower(trim($weightingMode));
        if($weightingMode!=='weighted')$weightingMode='equal';
        if($total===0)return array('score'=>null,'total'=>0,'completed'=>0,'weight_total'=>0.0,'calculation_ready'=>true,'weighting_mode'=>$weightingMode);
        if($weightingMode==='weighted'){
            $weightTotal=round($weightTotal,2);
            $ready=$allWeighted&&abs($weightTotal-100.0)<0.01;
            return array('score'=>$ready?round($completedWeight,2):null,'total'=>$total,'completed'=>$completed,'weight_total'=>$weightTotal,'calculation_ready'=>$ready,'weighting_mode'=>'weighted');
        }
        return array('score'=>round(($completed/$total)*100,2),'total'=>$total,'completed'=>$completed,'weight_total'=>0.0,'calculation_ready'=>true,'weighting_mode'=>'equal');
    }

    public function appraisalSummary($brandId, int $reviewId): array
    {
        $review = $this->model->getReview($brandId, $reviewId);
        if (empty($review)) { throw new \InvalidArgumentException('Performance review was not found.'); }

        $framework = array();
        if (!empty($review['framework_id'])) {
            $candidate = $this->model->getFramework($brandId, (int) $review['framework_id']);
            if (!empty($candidate) && (string) ($candidate['purpose'] ?? '') === 'appraisal') { $framework = $candidate; }
        }
        if (empty($framework)) { $framework = $this->model->defaultAppraisalFramework($brandId); }
        if (empty($framework)) { throw new \LogicException('No active Appraisal framework is configured.'); }

        $scale = (float) ($framework['rating_scale_max'] ?? 10.0);
        if ($scale <= 0) { $scale = 10.0; }
        $components = is_array($framework['components'] ?? null) ? $framework['components'] : $this->model->listFrameworkComponents($brandId, (int) $framework['id']);
        $scores = $this->model->listAppraisalComponentScores($brandId, $reviewId);
        $scoreMap = array();
        foreach ($scores as $score) { $scoreMap[(string) ($score['component_key'] ?? '')] = $score; }
        // Full frozen workflow data is required internally for authorization and
        // readiness. API controllers are responsible for returning the employee-safe
        // aggregate projection to appraisal subjects.
        $workflow = $this->model->appraisalWorkflowSummary($brandId,$reviewId,true);
        $sourceScoreMap = array();
        foreach (($workflow['source_scores'] ?? array()) as $sourceScore) { $sourceScoreMap[(string)($sourceScore['component_key'] ?? '')] = $sourceScore; }
        $sourcePolicy = is_array($workflow['policy']['component_sources'] ?? null)
            ? $workflow['policy']['component_sources']
            : (is_array($framework['reviewer_policy']['component_sources'] ?? null) ? $framework['reviewer_policy']['component_sources'] : array());

        $period = !empty($review['performance_period_id']) ? $this->model->getPeriod($brandId,(int)$review['performance_period_id']) : array();
        $evaluationFrom=(string)($review['evaluation_from_snapshot']??$framework['evaluation_from']??$period['start_date']??'');
        $evaluationTo=(string)($review['evaluation_to_snapshot']??$framework['evaluation_to']??$period['end_date']??'');
        if($evaluationFrom===''||$evaluationTo===''||$evaluationTo<$evaluationFrom) throw new \LogicException('This Appraisal cycle does not have a valid evaluation timeframe.');
        $objectives=$this->model->listObjectivesInTimeframe($brandId,(int)$review['employee_id'],$evaluationFrom,$evaluationTo);
        foreach($objectives as &$objective){$k=$this->model->kraKpiSummary($brandId,(int)$objective['id']);$objective['kpi_summary']=$k;$objective['kpis']=$k['kpis']??array();$objective['employee_progress']=$k['reported_achievement']??$objective['employee_progress'];$objective['manager_verified_progress']=$k['verified_achievement']??$objective['manager_verified_progress'];}
        unset($objective);
        $weightingMode=(string)($framework['kra_weighting_mode']??$period['weighting_mode']??'equal');
        $kraCalculation=$this->appraisalKraCalculation($objectives,$weightingMode,$evaluationFrom,$evaluationTo);
        $kraPercent=$kraCalculation['score'];
        $total=(int)$kraCalculation['total'];
        $completed=(int)$kraCalculation['completed'];
        $weightTotal=(float)$kraCalculation['weight_total'];
        $weightingReady=!empty($kraCalculation['calculation_ready']);

        $attendanceSummary = array('has_data'=>false,'attendance_percentage'=>null);
        if ($evaluationFrom !== '' && $evaluationTo !== '') {
            $attendanceTo=min($evaluationTo,date('Y-m-d'));
            if($attendanceTo >= $evaluationFrom) try { $attendanceSummary = $this->attendance->getEmployeeAttendancePeriodSummary($brandId,(int)$review['employee_id'],$evaluationFrom,$attendanceTo); } catch (\Throwable $ignored) { }
        }
        $questions = !empty($framework['id']) ? $this->model->listAppraisalQuestions($brandId,(int)$framework['id']) : array();
        $answers = $this->model->listAppraisalAnswers($brandId,$reviewId);
        $rows = array(); $allReady = !empty($components); $weightedPercent = 0.0;
        foreach ($components as $component) {
            $key = (string) ($component['component_key'] ?? '');
            $source = (string) ($sourcePolicy[$key] ?? ($component['source_type'] ?? 'manual'));
            $saved = $scoreMap[$key] ?? array();
            $score = $saved['score'] ?? null;
            $isAuto = 0; $note = (string) ($saved['source_note'] ?? '');
            if (in_array($source,array('kra_kpi','hrms_performance'),true)) {
                $isAuto = 1;
                if ($kraPercent !== null) { $score = round(($kraPercent / 100.0) * $scale,2); }
                else { $score = null; }
                $note = $total > 0 ? ($completed.' of '.$total.' qualifying KRA'.($total===1?'':'s').' manager-completed in the evaluation timeframe') : 'No qualifying KRA overlaps the evaluation timeframe';
            } elseif (in_array($source,array('attendance','hrms_attendance'),true)) {
                $isAuto = 1;
                $attendancePercent = $attendanceSummary['attendance_percentage'] ?? null;
                if ($attendancePercent !== null) { $score = round((((float)$attendancePercent) / 100.0) * $scale,2); } else { $score = null; }
                if (!empty($attendanceSummary['has_data'])) {
                    $note = 'HRMS Attendance: '.number_format((float)$attendancePercent,1).'% · '.(int)($attendanceSummary['present_days']??0).' present · '.(int)($attendanceSummary['absent_days']??0).' absent · '.(int)($attendanceSummary['leave_days']??0).' leave days';
                } else { $note = 'No HRMS Attendance data is available for the evaluation timeframe'; }
            } elseif (in_array($source,array('peer_review','department_head','reporting_manager'),true)) {
                $sourceScore = $sourceScoreMap[$key] ?? array();
                if (array_key_exists('normalized_score',$sourceScore) && $sourceScore['normalized_score'] !== null) { $score = (float)$sourceScore['normalized_score']; }
                $isAuto = 1; // Reviewer-assigned sources are governed inputs; final completion must not rescore them.
                $note = $source === 'peer_review'
                    ? ((int)($sourceScore['response_count']??0).' submitted peer review responses')
                    : ($source === 'department_head'
                        ? ($key === 'learning' ? 'Department HOD learning review' : 'Department HOD Review')
                        : ($key === 'manager_rating' ? 'Reporting Manager review' : 'Reporting Manager Learning / New Skills review'));
            }
            if ($score === null || $score === '') { $allReady = false; }
            $weightedPart = $score === null || $score === '' ? null : round((((float) $score) / $scale) * (float) ($component['weight'] ?? 0),2);
            if ($weightedPart !== null) { $weightedPercent += $weightedPart; }
            $rows[] = array(
                'framework_component_id'=>(int)($component['id']??0),'component_key'=>$key,'component_name'=>(string)($component['name']??$key),
                'source_type'=>$source,'weight'=>(float)($component['weight']??0),'score'=>$score,'rating_scale_max'=>$scale,
                'weighted_percent'=>$weightedPart,'is_auto'=>$isAuto,'comment'=>(string)($saved['comment']??''),'source_note'=>$note,'sort_order'=>(int)($component['sort_order']??0),
            );
        }
        $blockers = array();
        if (!empty($workflow['available'])) {
            $peerCounts = is_array($workflow['counts']['peer'] ?? null) ? $workflow['counts']['peer'] : array();
            if (empty($workflow['peer_minimum_met'])) {
                $blockers[] = array(
                    'code'=>'peer_reviews_pending',
                    'label'=>'Peer reviews',
                    'detail'=>(int)($peerCounts['submitted'] ?? 0).' peer review submitted. Department Head or HR can complete this section. Other unfinished peer reviews do not stop the appraisal.',
                );
            }
            $componentSources = is_array($workflow['policy']['component_sources'] ?? null) ? $workflow['policy']['component_sources'] : array();
            $hodComponent = 'manager_rating';
            $managerComponent = 'learning';
            foreach ($componentSources as $componentKey => $sourceKey) {
                if ((string)$sourceKey === 'department_head') { $hodComponent = (string)$componentKey; }
                if ((string)$sourceKey === 'reporting_manager') { $managerComponent = (string)$componentKey; }
            }
                if (empty($workflow['hod_ready'])) {
                $hodLabel = $hodComponent === 'learning' ? 'Learning / New Skills' : 'HOD Review';
                $blockers[] = array('code'=>'hod_review_pending','label'=>$hodLabel,'detail'=>'This section is still open. The assigned reviewer, Department Head, or HR can submit it.');
            }
            if (empty($workflow['manager_ready'])) {
                $managerLabel = $managerComponent === 'manager_rating' ? 'Manager Review' : 'Learning / New Skills';
                $blockers[] = array('code'=>'learning_review_pending','label'=>$managerLabel,'detail'=>'This section is still open. The assigned reviewer, Department Head, or HR can submit it.');
            }
        }
        foreach ($rows as $componentRow) {
            if ($componentRow['score'] !== null && $componentRow['score'] !== '') { continue; }
            $componentLabel = (string) ($componentRow['component_name'] ?? $componentRow['component_key'] ?? 'Appraisal component');
            $detail = trim((string) ($componentRow['source_note'] ?? ''));
            if ($detail === '') { $detail = $componentLabel.' is not available yet.'; }
            $blockers[] = array(
                'code'=>(string)($componentRow['component_key'] ?? 'component').'_pending',
                'label'=>$componentLabel,
                'detail'=>$detail,
            );
        }
        $workflowReady = empty($workflow['available']) || (
            !empty($workflow['employee_self_ready'])
            && !empty($workflow['peer_minimum_met'])
            && !empty($workflow['hod_ready'])
            && !empty($workflow['manager_ready'])
        );
        $workflow['blockers'] = $blockers;
        $workflow['components_ready'] = $allReady;
        $workflow['ready_for_manager_completion'] = $workflowReady && $allReady;
        $workflow['ready_for_hr'] = $workflowReady && $allReady;
        $verification = $this->model->appraisalVerification($brandId,$reviewId);
        $reviewStatus = (string) ($review['status'] ?? 'draft');
        if ($reviewStatus === 'finalized') { $workflow['stage']='finalized'; }
        elseif ($reviewStatus === 'completed') { $workflow['stage']=((string)($verification['status'] ?? '') === 'verified' ? 'ready_to_finalize' : 'hr_verification'); }
        elseif ($reviewStatus === 'employee_review') { $workflow['stage']='employee_review'; }
        elseif (empty($workflow['peer_minimum_met']) || empty($workflow['hod_ready'])) { $workflow['stage']='waiting_for_reviews'; }
        elseif (empty($workflow['manager_ready'])) { $workflow['stage']='manager_review'; }
        elseif (!$allReady) { $workflow['stage']='pending_sources'; }
        else { $workflow['stage']='hr_verification'; }

        $finalPercent = $allReady ? round($weightedPercent,2) : null;
        $finalScore = $finalPercent === null ? null : round(($finalPercent / 100.0) * $scale,2);
        $band = $finalPercent === null ? array() : $this->model->resolveBand($brandId,$finalPercent);

        $periodic = array();
        if(!empty($review['performance_period_id'])) try { $periodic = $this->annualSummary($brandId,(int)$review['employee_id'],(int)$review['performance_period_id']); } catch (\Throwable $ignored) { }
        $eligibility = $finalScore === null ? array() : $this->model->resolveOutcomeEligibility($brandId,(float)$finalScore,(int)$framework['id']);
        return array(
            'review'=>$review,'framework'=>$framework,'components'=>$rows,'rating_scale_max'=>$scale,'ready'=>$allReady,
            'final_score'=>$finalScore,'final_percent'=>$finalPercent,'performance_band'=>$band,'eligibility'=>$eligibility,
            'kra_summary'=>array('total'=>$total,'completed'=>$completed,'completion_percent'=>$kraPercent,'weighting_ready'=>$weightingReady,'weight_total'=>round($weightTotal,2),'evaluation_from'=>$evaluationFrom,'evaluation_to'=>$evaluationTo),
            'attendance_summary'=>$attendanceSummary,'questions'=>$questions,'answers'=>$answers,
            'periodic_history'=>$periodic,'workflow'=>$workflow,
        );
    }

    public function completeManagerReview($brandId, int $actorId, int $reviewId, ?float $rating, string $comment, array $componentScores = array(), bool $preparedByHr = false): array
    {
        $review = $this->model->getReview($brandId, $reviewId);
        if (empty($review)) { throw new \InvalidArgumentException('Performance review was not found.'); }
        $isAnnual = (string) ($review['review_type'] ?? '') === 'annual';

        if ($isAnnual) {
            $summary = $this->appraisalSummary($brandId,$reviewId);
            $workflow = $summary['workflow'] ?? array();
            if (!empty($workflow['available'])) {
                if (empty($workflow['peer_minimum_met'])) { throw new \LogicException('No peer review has been submitted yet. Department Head or HR can complete that section.'); }
                $componentSources = is_array($workflow['policy']['component_sources'] ?? null) ? $workflow['policy']['component_sources'] : array();
                $hodComponent = 'manager_rating';
                $managerComponent = 'learning';
                foreach ($componentSources as $componentKey => $sourceKey) {
                    if ((string)$sourceKey === 'department_head') { $hodComponent = (string)$componentKey; }
                    if ((string)$sourceKey === 'reporting_manager') { $managerComponent = (string)$componentKey; }
                }
                if (empty($workflow['hod_ready'])) { throw new \LogicException(($hodComponent === 'learning' ? 'The Department HOD Learning review' : 'The Department HOD Review').' is not complete.'); }
                if (empty($workflow['manager_ready'])) { throw new \LogicException(($managerComponent === 'manager_rating' ? 'The Reporting Manager Review' : 'The Reporting Manager Learning / New Skills review').' is not complete.'); }
                $assignedManager = 0;
                foreach (($workflow['assignments'] ?? array()) as $assignment) {
                    if ((string)($assignment['reviewer_type']??'') === 'manager' && !in_array((string)($assignment['status']??''),array('replaced','cancelled'),true)) { $assignedManager=(int)($assignment['reviewer_employee_id']??0); break; }
                }
                $canCover = $this->model->actorMayCoverAppraisal($brandId, $actorId, $reviewId, (int) ($review['employee_id'] ?? 0));
                if (!$preparedByHr && $assignedManager > 0 && $assignedManager !== $actorId && !$canCover) { throw new \LogicException('Only the assigned reviewer, Department Head, or HR can complete this appraisal.'); }
            }
            if (empty($workflow['ready_for_manager_completion'])) {
                $pending = array();
                foreach (($workflow['blockers'] ?? array()) as $blocker) {
                    $label = trim((string)($blocker['label'] ?? ''));
                    $detail = trim((string)($blocker['detail'] ?? ''));
                    if ($label !== '') { $pending[] = $label.($detail !== '' ? ' — '.$detail : ''); }
                }
                $pending = array_values(array_unique($pending));
                throw new \LogicException('Appraisal cannot be verified yet.'.(!empty($pending) ? ' Pending: '.implode('; ',$pending) : ' One or more mandatory components are pending.'));
            }
            $input = array();
            foreach ($componentScores as $item) {
                if (!is_array($item)) { continue; }
                $key = (string) ($item['component_key'] ?? '');
                $id = (int) ($item['framework_component_id'] ?? 0);
                if ($key !== '') { $input['key:'.$key] = $item; }
                if ($id > 0) { $input['id:'.$id] = $item; }
            }
            $rows = array(); $weightedPercent = 0.0; $managerComponentScore = null;
            foreach ($summary['components'] as $component) {
                $source = (string) ($component['source_type'] ?? 'manual');
                $score = $component['score']; $componentComment = (string) ($component['comment'] ?? '');
                if (in_array((string)$component['component_key'],array('manager_rating'),true) && empty($workflow['available'])) {
                    $item = $input['id:'.(int)$component['framework_component_id']] ?? $input['key:'.(string)$component['component_key']] ?? null;
                    if (is_array($item) && array_key_exists('score',$item) && $item['score'] !== '') { $score = (float) $item['score']; }
                    if (is_array($item) && isset($item['comment'])) { $componentComment = (string) $item['comment']; }
                }
                if ($score === null || $score === '') { throw new \LogicException('Appraisal cannot be sent to HR yet. Pending component: '.(string)($component['component_name'] ?? $component['component_key'] ?? 'Appraisal component').'.'); }
                $score = (float) $score;
                $scale = (float) $summary['rating_scale_max'];
                if ($score < 0 || $score > $scale) { throw new \InvalidArgumentException('Appraisal component scores must fit the configured rating scale.'); }
                $component['score'] = round($score,2);
                $component['comment'] = $componentComment;
                $component['weighted_percent'] = round(($score / $scale) * (float) $component['weight'],2);
                $weightedPercent += (float) $component['weighted_percent'];
                if ((string)$component['component_key'] === 'manager_rating') { $managerComponentScore = $score; }
                $rows[] = $component;
            }
            $finalPercent = round($weightedPercent,2);
            $finalScore = round(($finalPercent/100.0) * (float)$summary['rating_scale_max'],2);
            $band = $this->model->resolveBand($brandId,$finalPercent);
            $achievement = array('objectives'=>$summary['kra_summary']['total']>0?$this->model->listObjectivesInTimeframe($brandId,(int)$review['employee_id'],(string)$summary['kra_summary']['evaluation_from'],(string)$summary['kra_summary']['evaluation_to']):array());
            $snapshot = array(
                'framework_id'=>(int)$summary['framework']['id'],'framework_name'=>(string)$summary['framework']['name'],
                'rating_scale_max'=>(float)$summary['rating_scale_max'],'final_score'=>$finalScore,'final_percent'=>$finalPercent,
                'kra_performance_percent'=>$summary['kra_summary']['completion_percent']===null?0:(float)$summary['kra_summary']['completion_percent'],
                'band_name'=>(string)($band['name']??''),'manager_rating'=>$managerComponentScore,
            );
            return $this->model->completeAppraisalWithComponents($brandId,$actorId,$reviewId,$snapshot,$rows,$achievement['objectives']??array(),$comment,$preparedByHr);
        }

        $result = $this->achievementSummary($brandId, (int) $review['employee_id'], (int) $review['performance_period_id']);
        if (empty($result['summary']['calculation_ready'])) { throw new \LogicException('KRA/KPI achievement cannot be reviewed until the weighting configuration is valid.'); }
        if ($rating !== null && ($rating < 0 || $rating > 10)) { throw new \InvalidArgumentException('Manager rating must be between 0 and 10.'); }
        $score = (float) ($result['summary']['manager_adjusted_achievement'] ?? 0);
        $bandName = (string) ($result['performance_band']['name'] ?? '');
        return $this->model->completeManagerReviewWithSnapshot($brandId,$actorId,$reviewId,$rating,$comment,$score,$bandName,$result['objectives']??array(),10.0);
    }

    public function finalizeReview($brandId, int $actorId, int $reviewId): array
    {
        $review = $this->model->getReview($brandId,$reviewId);
        if (empty($review)) { throw new \InvalidArgumentException('Performance review was not found.'); }
        if ((string)($review['review_type']??'') === 'annual') {
            if ((string)($review['status']??'') === 'finalized') { return $review; }
            if ((string)($review['status']??'') !== 'completed' || $review['appraisal_score_snapshot'] === null) {
                throw new \LogicException('Complete the Appraisal before finalization.');
            }
            $framework = !empty($review['framework_id']) ? $this->model->getFramework($brandId,(int)$review['framework_id']) : array();
            $policy = is_array($framework['reviewer_policy'] ?? null) ? $framework['reviewer_policy'] : $this->model->defaultAppraisalReviewerPolicy();
            if (!empty($policy['hr_verification_required'])) {
                $verification = $this->model->appraisalVerification($brandId,$reviewId);
                if ((string)($verification['status'] ?? '') !== 'verified') { throw new \LogicException('HR verification is required before this appraisal can be finalized.'); }
            }
            $achievement = (float)($review['objective_achievement_snapshot']??0);
            $bandName = (string)($review['performance_band_snapshot']??'');
            return $this->model->finalizeReview($brandId,$actorId,$reviewId,$achievement,$bandName,$review['objectives_snapshot']??array());
        }
        $result = $this->achievementSummary($brandId,(int)$review['employee_id'],(int)$review['performance_period_id']);
        if (empty($result['summary']['calculation_ready'])) { throw new \LogicException('KRA/KPI achievement cannot be finalized until the weighting configuration is valid.'); }
        $score=(float)($result['summary']['manager_adjusted_achievement']??0);$bandName=(string)($result['performance_band']['name']??'');
        return $this->model->finalizeReview($brandId,$actorId,$reviewId,$score,$bandName,$result['objectives']??array());
    }

    public function quarterlyCalculation($brandId, int $reviewId): array
    {
        return $this->model->calculateQuarterlyReview($brandId, $reviewId);
    }

    public function annualSummary($brandId, int $employeeId, int $periodId): array
    {
        $summary = $this->model->annualPmsSummary($brandId, $employeeId, $periodId);
        if (!empty($summary['ready']) && $summary['annual_average'] !== null) {
            $summary['eligibility'] = $this->model->resolveOutcomeEligibility($brandId, (float) $summary['annual_average'], (int) (($summary['framework']['id'] ?? 0)));
        } else {
            $summary['eligibility'] = array();
        }
        return $summary;
    }

}
