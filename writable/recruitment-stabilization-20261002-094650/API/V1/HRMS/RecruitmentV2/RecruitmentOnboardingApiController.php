<?php
namespace Api\V1\HRMS\RecruitmentV2;
class RecruitmentOnboardingApiController extends RecruitmentV2BaseApiController
{
    public function cases(){if($e=$this->guard('onboarding.view')){return $e;}return $this->ok(function(){return array('cases'=>$this->model->onboardingCases($this->getHrmsBrandId()));},'Onboarding cases loaded.');}
    public function detail(){if($e=$this->guard('onboarding.view')){return $e;}$id=max(0,(int)$this->request->getGet('id'));return $this->ok(function()use($id){$d=$this->model->onboardingDetail($this->getHrmsBrandId(),$id);if(empty($d)){throw new \InvalidArgumentException('Onboarding case not found.');}return $d;},'Onboarding case loaded.');}
    public function addTask(){return $this->retired();}
    public function taskStatus(){return $this->retired();}
    public function verifyIdentity(){return $this->retired();}
    public function handoff(){return $this->retired();}

    private function retired()
    {
        return $this->hrmsJsonError(
            'Recruitment V2 onboarding mutations are retired. Use canonical Recruitment Onboarding APIs.',
            410
        );
    }
}
