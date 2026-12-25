<?php
namespace Api\V1\HRMS\RecruitmentV2;
class RecruitmentOnboardingApiController extends RecruitmentV2BaseApiController
{
    public function cases(){if($e=$this->guard('onboarding.view')){return $e;}return $this->ok(function(){return array('cases'=>$this->model->onboardingCases($this->getHrmsBrandId()));},'Onboarding cases loaded.');}
    public function detail(){if($e=$this->guard('onboarding.view')){return $e;}$id=max(0,(int)$this->request->getGet('id'));return $this->ok(function()use($id){$d=$this->model->onboardingDetail($this->getHrmsBrandId(),$id);if(empty($d)){throw new \InvalidArgumentException('Onboarding case not found.');}return $d;},'Onboarding case loaded.');}
    public function addTask(){if($e=$this->guard('onboarding.manage')){return $e;}$d=$this->input();$id=$this->id($d,'case_id');return $this->ok(function()use($id,$d){return $this->model->addOnboardingTask($this->getHrmsBrandId(),$id,$this->getHrmsUserId(),$d);},'Onboarding task added.');}
    public function taskStatus(){if($e=$this->guard('onboarding.manage')){return $e;}$d=$this->input();$id=$this->id($d,'task_id');return $this->ok(function()use($id,$d){return $this->model->setOnboardingTaskStatus($this->getHrmsBrandId(),$id,(string)($d['status']??'pending'),$this->getHrmsUserId());},'Onboarding task updated.');}
    public function verifyIdentity(){if($e=$this->guard('onboarding.identity.verify')){return $e;}$d=$this->input();$id=$this->id($d,'case_id');return $this->ok(function()use($id,$d){return $this->model->verifyOnboardingIdentity($this->getHrmsBrandId(),$id,$this->getHrmsUserId(),(string)($d['factor_user_id']??''));},'eFactor identity verified.');}
    public function handoff(){if($e=$this->guard('onboarding.convert')){return $e;}$d=$this->input();$id=$this->id($d,'case_id');return $this->ok(function()use($id){return $this->model->employeeHandoffReadiness($this->getHrmsBrandId(),$id);},'Employee Master handoff readiness checked.');}
}
