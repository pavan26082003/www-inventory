<?php

namespace App\Services\HRMS\Recruitment;

use App\Models\HRMS\Recruitment\RecruitmentBaseModel;
use App\Models\HRMS\Recruitment\SelectionDecisionModel;

/** Debrief and final-selection decision workflow. */
class SelectionDecisionService extends RecruitmentBaseModel
{
    private $decisions;
    public function __construct(){parent::__construct();$this->decisions=new SelectionDecisionModel($this->db);}
    public function decide($brandId,int $applicationId,int $actorUserId,array $payload,bool $allowOverride=false): array
    {
        $app=$this->decisions->application($brandId,$applicationId);if(empty($app)){throw new \InvalidArgumentException('Application was not found.');}
        if(in_array((string)($app['application_status'] ?? ''),array('offered','offer_accepted','onboarding','hired','withdrawn'),true)){throw new \InvalidArgumentException('This application is already beyond the selection-decision stage.');}
        if($this->decisions->hasActiveOffer($brandId,$applicationId)){throw new \InvalidArgumentException('Cancel the active offer before changing the selection decision.');}
        $decision=strtolower(trim((string)($payload['decision_status'] ?? 'pending')));if(!in_array($decision,array('select','reject','hold'),true)){throw new \InvalidArgumentException('Choose Select, Reject, or Hold.');}
        // Panel evidence is optional. Authorized HR decisions require a reason, not a scorecard override.
        $summary=$this->decisions->scorecardSummary($brandId,$applicationId);
        $requestedOutcome=strtolower(trim((string)($payload['outcome_classification'] ?? '')));
        if($decision==='select'){$requestedOutcome='selected';}
        elseif($decision==='hold'&&!in_array($requestedOutcome,array('strong_finalist','finalist','potential_fit'),true)){$requestedOutcome='potential_fit';}
        elseif($decision==='reject'&&!in_array($requestedOutcome,array('strong_finalist','finalist','potential_fit','not_proceeding'),true)){$requestedOutcome='not_proceeding';}
        $payload['outcome_classification']=$requestedOutcome;$payload['candidate_id']=(int)$app['candidate_id'];$payload['job_id']=(int)$app['job_id'];
        $outbox=new RecruitmentCommunicationOutboxService($this->db);$this->db->begin_transaction();try{$row=$this->decisions->save($brandId,$applicationId,$actorUserId,$payload);$this->decisions->updateApplicationDecision($brandId,$applicationId,$decision,(string)$row['outcome_classification'],(string)($row['decision_reason'] ?? ''),$actorUserId);$this->createTimeline($brandId,'application',$applicationId,'selection.decision_recorded','Selection decision recorded',ucfirst($decision).' decision recorded after debrief.',$actorUserId);$updated=$this->decisions->application($brandId,$applicationId);$target=$decision==='select'?'selected':($decision==='reject'?'rejected':'on_hold');$version='decision:'.(int)($row['id'] ?? 0).'|'.(string)($row['updated_at'] ?? $this->now()).'|'.$decision;$eventPayload=array_merge($updated,array('previous_stage'=>$app['application_status'] ?? '','application_stage'=>$target,'rejection_reason'=>$row['decision_reason'] ?? ''));$summaries=array();if($decision==='reject'){$summaries[]=$outbox->enqueueEvent($brandId,'rejected','application',$applicationId,$version,$eventPayload,$actorUserId);}$communication=$this->combine($summaries);$this->db->commit();$delivery=$this->dispatch($outbox,$communication);return array('decision'=>$row,'application'=>$updated,'scorecard_summary'=>$summary,'communication_summary'=>$communication,'communication_delivery'=>$delivery);}catch(\Throwable $e){$this->db->rollback();throw $e;}
    }
    private function combine(array $summaries): array{$r=array('queued'=>0,'sent'=>0,'failed'=>0,'retrying'=>0,'skipped'=>0,'suppressed'=>0,'disabled'=>0,'duplicates'=>0,'outbox_ids'=>array(),'process_now_ids'=>array());foreach($summaries as $s){foreach(array('queued','sent','failed','retrying','skipped','suppressed','disabled','duplicates') as $k){$r[$k]+=(int)($s[$k] ?? 0);}$r['outbox_ids']=array_merge($r['outbox_ids'],(array)($s['outbox_ids'] ?? array()));$r['process_now_ids']=array_merge($r['process_now_ids'],(array)($s['process_now_ids'] ?? array()));}return $r;}
    private function dispatch(RecruitmentCommunicationOutboxService $outbox,array $summary): array{try{return $outbox->processOutboxIds((array)($summary['process_now_ids'] ?? array()));}catch(\Throwable $e){log_message('error','Post-commit selection communication dispatch failed: '.$e->getMessage());return array('processed'=>0,'error'=>'Communication remains queued for retry.');}}
}
