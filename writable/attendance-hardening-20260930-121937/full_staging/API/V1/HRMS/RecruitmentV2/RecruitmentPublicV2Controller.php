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
            $data=$this->request->getPost();$data=is_array($data)?$data:array();$data['job_id']=(int)$job['id'];$data['source_label']='Public Careers';
            try{
                $ref=trim((string)($data['referral_token'] ?? $this->request->getGet('ref')));
                $link=$ref!==''?$this->model->resolveReferralLink((int)$job['brand_id'],$ref,(int)$job['id']):array();
                if(!empty($link)){$data['referred_by_user_id']=(int)$link['referrer_user_id'];$data['source_label']='Employee Referral';}
                $application=$this->model->createApplication((int)$job['brand_id'],0,$data,'public');
                if(!empty($link)){$this->model->registerReferral((int)$job['brand_id'],(int)$application['id'],$link);}
                return view('Hrms/public/recruitment-v2/application-success',array('job'=>$job,'application'=>$application));
            }
            catch(\Throwable $e){
                $validation=$e instanceof \InvalidArgumentException;
                if(!$validation){log_message('error','Recruitment public application failed: '.$e->getMessage());}
                $this->response->setStatusCode($validation?422:500);
                return view('Hrms/public/recruitment-v2/apply',array('job'=>$job,'error'=>$validation?$e->getMessage():'We could not save your application. Please try again.','values'=>$data,'referral_token'=>trim((string)($data['referral_token'] ?? ''))));
            }
        }
        $ref=trim((string)$this->request->getGet('ref'));
        $referral=$ref!==''?$this->model->resolveReferralLink((int)$job['brand_id'],$ref,(int)$job['id']):array();
        return view('Hrms/public/recruitment-v2/apply',array('job'=>$job,'error'=>'','values'=>array(),'referral_token'=>!empty($referral)?$ref:''));
    }
}
