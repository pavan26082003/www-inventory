<?php
namespace Api\V1\HRMS\RecruitmentV2;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\RecruitmentV2\RecruitmentV2Model;

class EmployeeCareersV2ApiController extends HRMSBaseController
{
    /** @var RecruitmentV2Model */ private $model;
    public function __construct(){parent::__construct();$this->model=new RecruitmentV2Model();}

    public function data()
    {
        $login=$this->requireHrmsAjaxLogin();if($login){return $login;}
        try{return $this->hrmsJsonSuccess($this->model->employeeCareers($this->getHrmsBrandId(),$this->getHrmsUserId()),'Employee careers loaded.');}
        catch(\Throwable $e){log_message('error','Employee Careers V2: '.$e->getMessage());return $this->hrmsJsonError('Careers could not be loaded. Please try again.',500);}
    }

    public function referralLink()
    {
        $login=$this->requireHrmsAjaxLogin();if($login){return $login;}
        $json=$this->request->getJSON(true);$data=is_array($json)?$json:$this->request->getPost();$data=is_array($data)?$data:array();
        try{return $this->hrmsJsonSuccess($this->model->createReferralLink($this->getHrmsBrandId(),$this->getHrmsUserId(),max(0,(int)($data['job_id'] ?? 0))),'Referral link ready.');}
        catch(\InvalidArgumentException $e){return $this->hrmsJsonError($e->getMessage(),422);}catch(\Throwable $e){log_message('error','Employee referral link V2: '.$e->getMessage());return $this->hrmsJsonError('Unable to create referral link.',500);}
    }
}
