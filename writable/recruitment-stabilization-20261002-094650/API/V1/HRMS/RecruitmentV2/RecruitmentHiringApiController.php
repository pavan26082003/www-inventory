<?php
namespace Api\V1\HRMS\RecruitmentV2;
class RecruitmentHiringApiController extends RecruitmentV2BaseApiController
{
    public function requests(){if($e=$this->guard('hiring_requests.view')){return $e;}return $this->ok(function(){return array('requests'=>$this->model->hiringRequests($this->getHrmsBrandId()),'historical_read_only'=>true);},'Hiring requests loaded.');}
    public function requestDetail(){if($e=$this->guard('hiring_requests.view')){return $e;}$id=max(0,(int)$this->request->getGet('id'));return $this->ok(function()use($id){$row=$this->model->hiringRequestById($this->getHrmsBrandId(),$id);if(empty($row)){throw new \InvalidArgumentException('Hiring request not found.');}return $row;},'Hiring request loaded.');}
    public function createRequest(){return $this->retiredV2Mutation('Recruitment V2 Hiring Request create is retired. Use canonical Hiring Board Open Job from approved Employee Master capacity.');}
    public function updateRequest(){return $this->retiredV2Mutation('Recruitment V2 Hiring Request update is retired. Historical request records remain read-only.');}
    public function requestAction($action=''){return $this->retiredV2Mutation('Recruitment V2 Hiring Request actions are retired. Historical request records remain read-only.');}
    public function jobs(){if($e=$this->guard('jobs.view')){return $e;}return $this->ok(function(){return array('jobs'=>$this->model->jobs($this->getHrmsBrandId()));},'Jobs loaded.');}
    public function jobDetail(){if($e=$this->guard('jobs.view')){return $e;}$id=max(0,(int)$this->request->getGet('id'));return $this->ok(function()use($id){$row=$this->model->jobById($this->getHrmsBrandId(),$id);if(empty($row)){throw new \InvalidArgumentException('Job not found.');}return $row;},'Job loaded.');}
    public function createJob(){return $this->retiredV2Mutation('Recruitment V2 job create is retired. Use canonical Recruitment create-from-capacity.');}
    public function updateJob(){return $this->retiredV2Mutation('Recruitment V2 job update is retired. Use canonical Recruitment job APIs.');}
    public function jobAction($action=''){return $this->retiredV2Mutation('Recruitment V2 job actions are retired. Use canonical Recruitment job status APIs.');}

    private function retiredV2Mutation(string $message)
    {
        return $this->hrmsJsonError($message, 410);
    }
}
