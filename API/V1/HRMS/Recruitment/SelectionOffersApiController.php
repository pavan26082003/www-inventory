<?php

namespace Api\V1\HRMS\Recruitment;

use App\Models\HRMS\Recruitment\InterviewModel;
use App\Models\HRMS\Recruitment\OfferModel;
use App\Models\HRMS\Recruitment\SelectionDecisionModel;
use App\Services\HRMS\Recruitment\InterviewWorkflowService;
use App\Services\HRMS\Recruitment\OfferWorkflowService;
use App\Services\HRMS\Recruitment\OfferValidationException;
use App\Services\HRMS\Recruitment\RecruitmentPermissionResolver;
use App\Services\HRMS\Recruitment\RecruitmentScopeResolver;
use App\Services\HRMS\Recruitment\SelectionDecisionService;

/** Recruitment — Selection & Offers API. */
class SelectionOffersApiController extends RecruitmentBaseApiController
{
    private $interviews; private $decisions; private $offers;
    public function __construct(){parent::__construct();$this->interviews=new InterviewModel();$this->decisions=new SelectionDecisionModel();$this->offers=new OfferModel();}
    public function lookups(){ $guard=$this->guardAny(array('interviews.view','decisions.view','offers.view'));if($guard)return $guard;return $this->safeJson(function(){$cap=$this->capabilities();$canManageInterviews=!empty($cap['can_manage_interviews']);$canManageOffers=!empty($cap['can_manage_offers']);$brandId=$this->getHrmsBrandId();return array('applications'=>$canManageInterviews?$this->interviews->eligibleApplications($brandId,$this->scopeMode(),$this->getHrmsUserId()):array(),'users'=>$canManageInterviews?$this->interviews->activeUsers($brandId):array(),'offer_candidates'=>$canManageOffers?$this->offers->eligibleApplications($brandId,$this->scopeMode(),$this->getHrmsUserId()):array(),'offer_templates'=>$canManageOffers?$this->offers->templates($brandId):array(),'vacant_seats'=>$canManageOffers?$this->offers->vacantSeats($brandId):array(),'supported_merge_fields'=>array(),'workforce_authority'=>$this->offers->workforceAuthority($brandId),'workflow_status'=>$this->offers->governedSchemaStatus(),'placement'=>$this->offers->placementOptions($brandId),'capabilities'=>$cap,'scope_mode'=>$this->scopeMode());},'Selection & Offers lookups loaded.'); }
    public function interviews(){ $guard=$this->guardIntent('interviews.view');if($guard)return $guard;return $this->safeJson(function(){return array('rows'=>$this->interviews->listInterviews($this->getHrmsBrandId(),$this->request->getGet(),$this->scopeMode(),$this->getHrmsUserId()),'capabilities'=>$this->capabilities());},'Interviews loaded.'); }
    public function interviewDetail(){ $guard=$this->guardIntent('interviews.view');if($guard)return $guard;$id=(int)($this->request->getGet('id') ?? 0);if(!$this->interviews->canAccess($this->getHrmsBrandId(),$id,$this->scopeMode(),$this->getHrmsUserId()))return $this->hrmsJsonError('You do not have access to this interview.',403);return $this->safeJson(function()use($id){$row=$this->interviews->getById($this->getHrmsBrandId(),$id);$actor=$this->getHrmsUserId();$row['can_actor_submit_scorecard']=in_array((string)($row['status'] ?? ''),array('scheduled','rescheduled'),true)&&$this->interviews->isPanelist($this->getHrmsBrandId(),$id,$actor)&&!$this->interviews->hasSubmittedScorecard($this->getHrmsBrandId(),$id,$actor)&&RecruitmentPermissionResolver::can($this->getHrmsPermissions(),'interviews.scorecard');if(!$this->interviews->allScorecardsSubmitted($this->getHrmsBrandId(),$id)){$row['scorecards']=array_values(array_filter((array)($row['scorecards'] ?? array()),function($sc)use($actor){return (int)($sc['panelist_user_id'] ?? 0)===$actor;}));}return array('row'=>$row,'capabilities'=>$this->capabilities());},'Interview detail loaded.'); }
    public function scheduleInterview(){ $g=$this->guardIntent('interviews.manage');if($g)return $g;$p=$this->inputData();$applicationId=$this->payloadId($p,array('application_id'));if(!$this->interviews->canAccessApplication($this->getHrmsBrandId(),$applicationId,$this->scopeMode(),$this->getHrmsUserId()))return $this->hrmsJsonError('You do not have access to this application.',403);return $this->safeJson(function()use($p){return array('row'=>(new InterviewWorkflowService())->schedule($this->getHrmsBrandId(),$this->getHrmsUserId(),$p));},'Interview scheduled.'); }
    public function rescheduleInterview(){ $g=$this->guardIntent('interviews.manage');if($g)return $g;$p=$this->inputData();$id=$this->payloadId($p,array('interview_id','id'));if(!$this->interviews->canAccess($this->getHrmsBrandId(),$id,$this->scopeMode(),$this->getHrmsUserId()))return $this->hrmsJsonError('You do not have access to this interview.',403);return $this->safeJson(function()use($id,$p){return array('row'=>(new InterviewWorkflowService())->reschedule($this->getHrmsBrandId(),$id,$this->getHrmsUserId(),$p));},'Interview rescheduled.'); }
    public function completeInterview(){
        $g=$this->guardIntent('interviews.manage');if($g)return $g;
        $p=$this->inputData();$id=$this->payloadId($p,array('interview_id','id'));
        if(!$this->interviews->canAccess($this->getHrmsBrandId(),$id,$this->scopeMode(),$this->getHrmsUserId()))
            return $this->hrmsJsonError('You do not have access to this interview.',403);
        return $this->safeJson(function()use($id,$p){return array('row'=>(new InterviewWorkflowService())->completeByHr(
            $this->getHrmsBrandId(),$id,$this->getHrmsUserId(),$p));},'Interview completed by HR.');
    }
    public function cancelInterview(){ $g=$this->guardIntent('interviews.manage');if($g)return $g;$p=$this->inputData();$id=$this->payloadId($p,array('interview_id','id'));if(!$this->interviews->canAccess($this->getHrmsBrandId(),$id,$this->scopeMode(),$this->getHrmsUserId()))return $this->hrmsJsonError('You do not have access to this interview.',403);return $this->safeJson(function()use($id,$p){return array('row'=>(new InterviewWorkflowService())->cancel($this->getHrmsBrandId(),$id,$this->getHrmsUserId(),$p));},'Interview cancelled.'); }
    public function retryInterviewNotification(){ $g=$this->guardIntent('communications.retry');if($g)return $g;$p=$this->inputData();$id=$this->payloadId($p,array('interview_id','id'));if(!$this->interviews->canAccess($this->getHrmsBrandId(),$id,$this->scopeMode(),$this->getHrmsUserId()))return $this->hrmsJsonError('You do not have access to this interview.',403);return $this->safeJson(function()use($id,$p){return (new InterviewWorkflowService())->retryNotification($this->getHrmsBrandId(),$id,$this->getHrmsUserId(),(string)($p['recipient_email']??''));},'Interview notification retried.'); }
    public function submitScorecard(){ $g=$this->guardIntent('interviews.scorecard');if($g)return $g;$p=$this->inputData();$id=$this->payloadId($p,array('interview_id','id'));if(!$this->interviews->isPanelist($this->getHrmsBrandId(),$id,$this->getHrmsUserId()))return $this->hrmsJsonError('Only an assigned interviewer can submit their own scorecard.',403);return $this->safeJson(function()use($id,$p){return (new InterviewWorkflowService())->submitScorecard($this->getHrmsBrandId(),$id,$this->getHrmsUserId(),$p);},'Scorecard submitted.'); }
    public function decisions(){ $g=$this->guardIntent('decisions.view');if($g)return $g;return $this->safeJson(function(){$rows=$this->decisions->listApplications($this->getHrmsBrandId(),$this->request->getGet(),$this->scopeMode(),$this->getHrmsUserId());foreach($rows as &$row){$assigned=(int)($row['assigned_scorecard_count'] ?? 0);$submitted=(int)($row['scorecard_count'] ?? 0);$row['evidence_ready']=$assigned>0&&$submitted>=$assigned;if(!$row['evidence_ready']){$row['average_rating']=null;}}unset($row);return array('rows'=>$rows,'capabilities'=>$this->capabilities());},'Selection decisions loaded.'); }
    public function decisionDetail(){ $g=$this->guardIntent('decisions.view');if($g)return $g;$id=(int)($this->request->getGet('id') ?? 0);if(!$this->decisions->canAccessApplication($this->getHrmsBrandId(),$id,$this->scopeMode(),$this->getHrmsUserId()))return $this->hrmsJsonError('You do not have access to this application.',403);return $this->safeJson(function()use($id){$row=$this->decisions->decisionEvidence($this->getHrmsBrandId(),$id);$summary=(array)($row['summary'] ?? array());$assigned=(int)($summary['assigned_count'] ?? 0);$submitted=(int)($summary['submitted_count'] ?? 0);$row['evidence_ready']=$assigned>0&&$submitted>=$assigned;if(!$row['evidence_ready']){$row['scorecards']=array();$row['summary']['average_rating']=null;foreach((array)($row['interviews'] ?? array()) as &$interview){$interview['average_rating']=null;}unset($interview);}return array('row'=>$row,'capabilities'=>$this->capabilities());},'Selection decision evidence loaded.'); }
    public function saveDecision(){ $g=$this->guardIntent('decisions.manage');if($g)return $g;$p=$this->inputData();$id=$this->payloadId($p,array('application_id','id'));if(!$this->decisions->canAccessApplication($this->getHrmsBrandId(),$id,$this->scopeMode(),$this->getHrmsUserId()))return $this->hrmsJsonError('You do not have access to this application.',403);$override=RecruitmentPermissionResolver::can($this->getHrmsPermissions(),'decisions.override');return $this->safeJson(function()use($id,$p,$override){return (new SelectionDecisionService())->decide($this->getHrmsBrandId(),$id,$this->getHrmsUserId(),$p,$override);},'Selection decision saved.'); }
    public function offers()
    {
        $g=$this->guardIntent('offers.view'); if($g)return $g;
        return $this->safeJson(function(){
            $cap=$this->capabilities();
            $canManage=!empty($cap['can_manage_offers']);
            $brandId=$this->getHrmsBrandId();
            $scope=$this->scopeMode();
            $actor=$this->getHrmsUserId();
            $schemaStatus=$this->offers->preOfferSchemaStatus();
            $postSelection=array();
            $postSelectionError=null;
            try {
                $postSelection=$this->offers->postSelectionApplications($brandId,$scope,$actor);
            } catch (\Throwable $e) {
                log_message('error','Recruitment post-selection queue failed: '.$e->getMessage());
                $postSelectionError=!empty($schemaStatus['ready'])
                    ? 'Post-selection candidates could not be loaded. Existing offers remain available.'
                    : 'Pre-offer database reconciliation is required before the complete post-selection workflow can be used.';
            }
            return array(
                'rows'=>$this->offers->listOffers($brandId,$this->request->getGet(),$scope,$actor),
                'post_selection'=>$postSelection,
                'post_selection_error'=>$postSelectionError,
                'pre_offer_schema'=>$schemaStatus,
                'eligible'=>$canManage?$this->offers->eligibleApplications($brandId,$scope,$actor):array(),
                'direct_override_eligible'=>$canManage&&!empty($cap['can_direct_offer_override'])?$this->offers->overrideEligibleApplications($brandId,$scope,$actor):array(),
                'templates'=>array(),
                'vacant_seats'=>$canManage?$this->offers->vacantSeats($brandId):array(),
                'users'=>$canManage?$this->interviews->activeUsers($brandId):array(),
                'supported_merge_fields'=>array(),
                'workforce_authority'=>$this->offers->workforceAuthority($brandId),
                'workflow_status'=>$this->offers->governedSchemaStatus(),
                'capabilities'=>$cap
            );
        },'Offers loaded.');
    }

    public function offerDetail(){ $g=$this->guardIntent('offers.view');if($g)return $g;$id=(int)($this->request->getGet('id')??0);if(!$this->offers->canAccess($this->getHrmsBrandId(),$id,$this->scopeMode(),$this->getHrmsUserId()))return $this->hrmsJsonError('Offer was not found.',404);return $this->offerJson(function()use($id){return (new OfferWorkflowService())->detail($this->getHrmsBrandId(),$id);},'Offer details loaded.'); }
    public function previewOfferDraft(){ $g=$this->guardIntent('offers.manage');if($g)return $g;$p=$this->inputData();$applicationId=$this->payloadId($p,array('application_id'));if(!$this->offers->canAccessApplication($this->getHrmsBrandId(),$applicationId,$this->scopeMode(),$this->getHrmsUserId()))return $this->hrmsJsonError('You do not have access to this application.',403);$offerId=$this->payloadId($p,array('offer_id','id'));if($offerId>0&&!$this->offers->canAccess($this->getHrmsBrandId(),$offerId,$this->scopeMode(),$this->getHrmsUserId()))return $this->hrmsJsonError('Offer was not found.',404);$override=RecruitmentPermissionResolver::can($this->getHrmsPermissions(),'offers.direct_override');return $this->offerJson(function()use($p,$override){return (new OfferWorkflowService())->previewDraft($this->getHrmsBrandId(),$this->getHrmsUserId(),$p,$override);},'Offer preview rendered.'); }
    public function createOffer(){ $g=$this->guardIntent('offers.manage');if($g)return $g;$p=$this->inputData();$applicationId=$this->payloadId($p,array('application_id'));if($applicationId>0&&!$this->offers->canAccessApplication($this->getHrmsBrandId(),$applicationId,$this->scopeMode(),$this->getHrmsUserId()))return $this->hrmsJsonError('You do not have access to this application.',403);$override=RecruitmentPermissionResolver::can($this->getHrmsPermissions(),'offers.direct_override');return $this->offerJson(function()use($p,$override){return array('row'=>(new OfferWorkflowService())->create($this->getHrmsBrandId(),$this->getHrmsUserId(),$p,$override));},'Offer draft created.'); }
    public function updateOffer(){ $g=$this->guardIntent('offers.manage');if($g)return $g;$p=$this->inputData();$id=$this->payloadId($p,array('offer_id','id'));if(!$this->offers->canAccess($this->getHrmsBrandId(),$id,$this->scopeMode(),$this->getHrmsUserId()))return $this->hrmsJsonError('Offer was not found.',404);return $this->offerJson(function()use($id,$p){return array('row'=>(new OfferWorkflowService())->update($this->getHrmsBrandId(),$id,$this->getHrmsUserId(),$p));},'Offer updated.'); }
    public function requestOfferApproval(){ return $this->hrmsJsonError('Offer approval requests are no longer used. Upload the final HR-prepared Offer Letter PDF.',410); }
    public function approveOffer(){ return $this->hrmsJsonError('Offer approval actions are no longer used in the simplified flow.',410); }
    public function rejectOfferApproval(){ return $this->hrmsJsonError('Offer approval actions are no longer used in the simplified flow.',410); }
    public function generateOfferLetter(){ return $this->hrmsJsonError('Offer Letter generation is no longer used. Upload the final HR-prepared PDF.',410); }
    public function uploadOfferLetter(){
        $g=$this->guardIntent('offers.manage'); if($g)return $g;
        $id=(int)($this->request->getPost('offer_id') ?? 0);
        if($id<=0)return $this->hrmsJsonError('Offer is required.',422);
        if(!$this->offers->canAccess($this->getHrmsBrandId(),$id,$this->scopeMode(),$this->getHrmsUserId()))return $this->hrmsJsonError('Offer was not found.',404);
        $file=$this->request->getFile('offer_letter');
        return $this->offerJson(function()use($id,$file){return array('row'=>(new OfferWorkflowService())->uploadLetter($this->getHrmsBrandId(),$id,$this->getHrmsUserId(),$file));},'Final Offer Letter uploaded.');
    }
    public function sendOffer(){ return $this->offerAction('offers.send','send','Offer sent.'); }
    public function resendOffer(){ return $this->offerAction('communications.retry','resend','Offer communication resent.',true); }
    public function recordOfferResponse(){ return $this->offerAction('offers.manage','response','Offer response recorded.',true); }
    public function createHandoff(){ return $this->offerAction('onboarding.manage','createHandoff','Onboarding started.',true); }
    public function expireOffer(){ return $this->offerAction('offers.manage','expire','Offer marked expired.',true); }
    public function cancelOffer(){ return $this->offerAction('offers.manage','cancel','Offer cancelled.',true); }
    public function previewOfferLetter($offerId=0){return $this->streamOfferLetter((int)$offerId,'inline');}
    public function downloadOfferLetter($offerId=0){return $this->streamOfferLetter((int)$offerId,'attachment');}
    private function offerAction(string $intent,string $method,string $message,bool $withPayload=false){$g=$this->guardIntent($intent);if($g)return $g;$p=$this->inputData();$id=$this->payloadId($p,array('offer_id','id'));if(!$this->offers->canAccess($this->getHrmsBrandId(),$id,$this->scopeMode(),$this->getHrmsUserId()))return $this->hrmsJsonError('Offer was not found.',404);return $this->offerJson(function()use($id,$p,$method,$withPayload){$svc=new OfferWorkflowService();$args=array($this->getHrmsBrandId(),$id,$this->getHrmsUserId());if($withPayload)$args[]=$p;return array('row'=>call_user_func_array(array($svc,$method),$args));},$message);}
    private function guardAny(array $intents){$login=$this->requireHrmsAjaxLogin();if($login)return $login;foreach($intents as $i){if(RecruitmentPermissionResolver::can($this->getHrmsPermissions(),$i))return null;}return $this->hrmsJsonError('You do not have permission to access Selection & Offers.',403);}
    private function scopeMode(): string{return RecruitmentScopeResolver::selectionScopeMode($this->getHrmsPermissions());}
    private function capabilities(): array{$p=$this->getHrmsPermissions();return array('can_view_interviews'=>RecruitmentPermissionResolver::can($p,'interviews.view'),'can_manage_interviews'=>RecruitmentPermissionResolver::can($p,'interviews.manage'),'can_submit_scorecard'=>RecruitmentPermissionResolver::can($p,'interviews.scorecard'),'can_view_decisions'=>RecruitmentPermissionResolver::can($p,'decisions.view'),'can_manage_decisions'=>RecruitmentPermissionResolver::can($p,'decisions.manage'),'can_override_decision'=>RecruitmentPermissionResolver::can($p,'decisions.override'),'can_manage_candidate_pool'=>RecruitmentPermissionResolver::can($p,'candidate_pool.manage'),'can_view_offers'=>RecruitmentPermissionResolver::can($p,'offers.view'),'can_manage_offers'=>RecruitmentPermissionResolver::can($p,'offers.manage'),'can_manage_pre_offer'=>RecruitmentPermissionResolver::can($p,'offers.manage'),'can_approve_offers'=>RecruitmentPermissionResolver::can($p,'offers.approve'),'can_send_offers'=>RecruitmentPermissionResolver::can($p,'offers.send'),'can_direct_offer_override'=>RecruitmentPermissionResolver::can($p,'offers.direct_override'),'can_start_onboarding'=>RecruitmentPermissionResolver::can($p,'onboarding.manage'),'can_retry_communications'=>RecruitmentPermissionResolver::can($p,'communications.retry'));}
    private function offerJson(callable $callback,string $message){try{$data=$callback();return $this->hrmsJsonSuccess(is_array($data)?$data:array(),$message);}catch(OfferValidationException $e){return $this->response->setStatusCode(422)->setJSON(array('success'=>false,'message'=>$e->getMessage(),'errors'=>$e->errors(),'data'=>array()));}catch(\InvalidArgumentException $e){return $this->hrmsJsonError($e->getMessage(),422);}catch(\Throwable $e){log_message('error','Recruitment Offer API failed: '.$e->getMessage());return $this->hrmsJsonError('Unable to complete the offer action.',500);}}
    private function streamOfferLetter(int $offerId,string $disposition){$login=$this->requireHrmsLogin();if($login!==true)return $login;$perms=$this->getHrmsPermissions();if(!RecruitmentPermissionResolver::can($perms,'offers.view'))return $this->hrmsJsonError('You do not have permission to access offer letters.',403);if(!$this->offers->canAccess($this->getHrmsBrandId(),$offerId,$this->scopeMode(),$this->getHrmsUserId()))return $this->hrmsJsonError('Offer letter was not found.',404);try{$file=(new OfferWorkflowService())->document($this->getHrmsBrandId(),$offerId);$binary=@file_get_contents((string)$file['absolute_path']);if($binary===false)return $this->hrmsJsonError('Offer letter was not found.',404);$name=preg_replace('/[^A-Za-z0-9._-]+/','_',(string)($file['download_name']??'offer-letter.pdf'));return $this->response->setStatusCode(200)->setHeader('Content-Type','application/pdf')->setHeader('Content-Disposition',($disposition==='attachment'?'attachment':'inline').'; filename="'.$name.'"')->setHeader('X-Content-Type-Options','nosniff')->setHeader('Cache-Control','private, no-store')->setBody($binary);}catch(\Throwable $e){log_message('error','Offer document stream failed: '.$e->getMessage());return $this->hrmsJsonError('Offer letter was not found.',404);}}
}
