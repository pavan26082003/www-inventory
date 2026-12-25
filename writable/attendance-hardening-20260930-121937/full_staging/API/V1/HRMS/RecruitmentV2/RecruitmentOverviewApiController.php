<?php
namespace Api\V1\HRMS\RecruitmentV2;
class RecruitmentOverviewApiController extends RecruitmentV2BaseApiController
{
    public function data(){if($e=$this->guard('dashboard.view')){return $e;}return $this->ok(function(){return $this->model->overview($this->getHrmsBrandId(),$this->getHrmsUserId());},'Recruitment overview loaded.');}
    public function schema(){if($e=$this->guard('dashboard.view')){return $e;}$status=$this->model->schemaStatus();$status['can_initialize']=\App\Services\HRMS\Recruitment\RecruitmentPermissionResolver::can($this->getHrmsPermissions(),'setup.manage');if(!$status['can_initialize']){unset($status['missing_tables']);}return $this->hrmsJsonSuccess($status,'Recruitment availability.');}
    public function install(){if($e=$this->guard('setup.manage')){return $e;}return $this->ok(function(){return $this->model->installSchema($this->getHrmsBrandId());},'Recruitment workspace initialized.');}
    public function lookups(){if($e=$this->guard('hiring_requests.view')){return $e;}return $this->ok(function(){return $this->model->lookups($this->getHrmsBrandId());},'Recruitment lookups loaded.');}
}
