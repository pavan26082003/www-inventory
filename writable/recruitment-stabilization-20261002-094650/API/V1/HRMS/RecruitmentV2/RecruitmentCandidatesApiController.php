<?php
namespace Api\V1\HRMS\RecruitmentV2;
class RecruitmentCandidatesApiController extends RecruitmentV2BaseApiController
{
    public function applications(){if($e=$this->guard('applications.view')){return $e;}$jobId=max(0,(int)$this->request->getGet('job_id'));return $this->ok(function()use($jobId){return array('applications'=>$this->model->applications($this->getHrmsBrandId(),$jobId));},'Applications loaded.');}
    public function detail(){if($e=$this->guard('applications.view')){return $e;}$id=max(0,(int)$this->request->getGet('id'));return $this->ok(function()use($id){$d=$this->model->applicationDetail($this->getHrmsBrandId(),$id);if(empty($d)){throw new \InvalidArgumentException('Application not found.');}return $d;},'Application loaded.');}
    public function create(){return $this->retired();}
    public function move(){return $this->retired();}
    public function review(){return $this->retired();}
    public function scheduleInterview(){return $this->retired();}
    public function interviewAction($action=''){return $this->retired();}
    public function scorecard(){return $this->retired();}
    public function advanceDecision(){return $this->retired();}
    public function decision(){return $this->retired();}
    public function saveOffer(){return $this->retired();}
    public function offerAction($action=''){return $this->retired();}

    private function retired()
    {
        return $this->hrmsJsonError(
            'Recruitment V2 candidate/offer mutations are retired. Use the canonical Recruitment Candidates / Interview / Offer APIs.',
            410
        );
    }
}
