<?php
namespace Api\V1\HRMS\RecruitmentV2;
class RecruitmentSettingsApiController extends RecruitmentV2BaseApiController
{
    public function data(){if($e=$this->guard('setup.view')){return $e;}return $this->ok(function(){return $this->model->settings($this->getHrmsBrandId());},'Recruitment settings loaded.');}
    public function save(){return $this->retired();}
    public function saveAssessment(){return $this->retired();}
    public function saveForm(){return $this->retired();}

    private function retired()
    {
        return $this->hrmsJsonError(
            'Recruitment V2 settings mutations are retired. Use canonical Recruitment Settings (Application Form / Interview Scorecards).',
            410
        );
    }
}
