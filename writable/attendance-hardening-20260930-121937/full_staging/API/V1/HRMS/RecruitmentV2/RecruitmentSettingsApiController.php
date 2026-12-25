<?php
namespace Api\V1\HRMS\RecruitmentV2;
class RecruitmentSettingsApiController extends RecruitmentV2BaseApiController
{
    public function data(){if($e=$this->guard('setup.view')){return $e;}return $this->ok(function(){return $this->model->settings($this->getHrmsBrandId());},'Recruitment settings loaded.');}
    public function save(){if($e=$this->guard('setup.manage')){return $e;}$d=$this->input();return $this->ok(function()use($d){return $this->model->saveSettings($this->getHrmsBrandId(),$d);},'Recruitment settings saved.');}
    public function saveAssessment(){if($e=$this->guard('interview_kits.manage')){return $e;}$d=$this->input();return $this->ok(function()use($d){return $this->model->saveAssessment($this->getHrmsBrandId(),$d);},'Interview kit saved.');}
    public function saveForm(){if($e=$this->guard('forms.manage')){return $e;}$d=$this->input();return $this->ok(function()use($d){return $this->model->saveApplicationForm($this->getHrmsBrandId(),$d);},'Application form saved.');}
}
