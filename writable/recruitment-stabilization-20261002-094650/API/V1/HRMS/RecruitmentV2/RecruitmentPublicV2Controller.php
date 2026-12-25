<?php
namespace Api\V1\HRMS\RecruitmentV2;

use CodeIgniter\Controller;
use App\Models\HRMS\RecruitmentV2\RecruitmentV2Model;

class RecruitmentPublicV2Controller extends Controller
{
    /** @var RecruitmentV2Model */ private $model;
    public function __construct(){ $this->model=new RecruitmentV2Model(); }
    public function careers($token='')
    {
        $settings=$this->model->publicCareersByToken(trim((string)$token));
        if(empty($settings)){return $this->response->setStatusCode(404)->setBody(view('Hrms/public/recruitment-v2/unavailable'));}
        $jobs=$this->model->publicJobs((int)$settings['brand_id']);
        $ref=trim((string)$this->request->getGet('ref'));
        $referral=$ref!==''?$this->model->resolveReferralLink((int)$settings['brand_id'],$ref,0):array();
        return view('Hrms/public/recruitment-v2/careers',array('settings'=>$settings,'jobs'=>$jobs,'referral_token'=>!empty($referral)?$ref:''));
    }
    public function job($token='')
    {
        $job=$this->model->publicJobByToken(trim((string)$token));
        if(empty($job)){return $this->response->setStatusCode(404)->setBody(view('Hrms/public/recruitment-v2/unavailable'));}
        $ref=trim((string)$this->request->getGet('ref'));
        $referral=$ref!==''?$this->model->resolveReferralLink((int)$job['brand_id'],$ref,(int)$job['id']):array();
        return view('Hrms/public/recruitment-v2/job',array('job'=>$job,'referral_token'=>!empty($referral)?$ref:''));
    }
    public function apply($token='')
    {
        $job=$this->model->publicJobByToken(trim((string)$token));
        if(empty($job)){return $this->response->setStatusCode(404)->setBody(view('Hrms/public/recruitment-v2/unavailable'));}
        if(strtoupper((string)$this->request->getMethod())==='POST'){
            return $this->response->setStatusCode(410)->setBody(view('Hrms/public/recruitment-v2/unavailable', array(
                'message' => 'Recruitment V2 public apply is retired. Use the canonical public careers / apply links.',
            )));
        }
        $ref=trim((string)$this->request->getGet('ref'));
        $referral=$ref!==''?$this->model->resolveReferralLink((int)$job['brand_id'],$ref,(int)$job['id']):array();
        return view('Hrms/public/recruitment-v2/apply',array('job'=>$job,'error'=>'','values'=>array(),'referral_token'=>!empty($referral)?$ref:''));
    }
}
