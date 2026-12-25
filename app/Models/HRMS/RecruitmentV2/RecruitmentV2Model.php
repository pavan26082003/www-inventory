<?php
namespace App\Models\HRMS\RecruitmentV2;

use App\Models\HRMS\HRMSBaseModel;
use App\Services\HRMS\RecruitmentV2\RecruitmentStageService;

/**
 * Fresh Recruitment V2 persistence.
 * This model never writes legacy Recruitment tables.
 */
class RecruitmentV2Model extends HRMSBaseModel
{
    use RecruitmentPersistence;
    use RecruitmentWorkforce;
    private $coreTables=array(
        'hrms_rec_v2_settings','hrms_rec_v2_hiring_requests','hrms_rec_v2_jobs','hrms_rec_v2_job_stages',
        'hrms_rec_v2_candidates','hrms_rec_v2_applications','hrms_rec_v2_application_stage_history',
        'hrms_rec_v2_assessments','hrms_rec_v2_interviews','hrms_rec_v2_interview_panel','hrms_rec_v2_offers',
        'hrms_rec_v2_onboarding_cases','hrms_rec_v2_onboarding_tasks','hrms_rec_v2_onboarding_identity_links',
        'hrms_rec_v2_application_reviews','hrms_rec_v2_hiring_exceptions','hrms_rec_v2_decisions',
        'hrms_rec_v2_referral_links','hrms_rec_v2_referrals','hrms_rec_v2_referral_rewards','hrms_rec_v2_application_forms',
        'hrms_rec_v2_communication_events','hrms_rec_v2_activity_log'
    );

    public function schemaStatus(): array
    {
        $missing=array();
        foreach($this->coreTables as $table){if(!$this->tableExists($table)){$missing[]=$table;}}
        $columns=array('hrms_rec_v2_hiring_requests'=>array('position_id','hiring_manager_user_id'),'hrms_rec_v2_jobs'=>array('application_form_id','publish_public','publish_internal','publish_referrals'));
        foreach($columns as $table=>$names){foreach($names as $name){if(!$this->recruitmentColumnExists($table,$name)){$missing[]=$table.'.'.$name;}}}
        return array('ready'=>empty($missing),'missing_tables'=>$missing);
    }

    public function overview($brandId,int $userId=0): array
    {
        $this->assertReady();
        $metrics=array(
            'open_jobs'=>$this->countValue("SELECT COUNT(*) total FROM hrms_rec_v2_jobs WHERE brand_id=? AND status='open'",array($brandId)),
            'active_applications'=>$this->countValue("SELECT COUNT(*) total FROM hrms_rec_v2_applications WHERE brand_id=? AND status='active'",array($brandId)),
            'interviews_this_week'=>$this->countValue("SELECT COUNT(*) total FROM hrms_rec_v2_interviews WHERE brand_id=? AND status='scheduled' AND YEARWEEK(scheduled_start,1)=YEARWEEK(CURDATE(),1)",array($brandId)),
            'joining_this_month'=>$this->countValue("SELECT COUNT(*) total FROM hrms_rec_v2_onboarding_cases WHERE brand_id=? AND joining_date IS NOT NULL AND YEAR(joining_date)=YEAR(CURDATE()) AND MONTH(joining_date)=MONTH(CURDATE())",array($brandId)),
        );
        $attention=array(
            array('key'=>'applications','label'=>'Applications waiting for review','count'=>$this->countValue("SELECT COUNT(*) total FROM hrms_rec_v2_applications WHERE brand_id=? AND status='active' AND stage_key IN ('new','review') AND updated_at<DATE_SUB(NOW(),INTERVAL 3 DAY)",array($brandId)),'severity'=>'high','route'=>'recruitment-v2-candidates'),
            array('key'=>'scorecards','label'=>'Interview feedback overdue','count'=>$this->countValue("SELECT COUNT(*) total FROM hrms_rec_v2_interview_panel p JOIN hrms_rec_v2_interviews i ON i.id=p.interview_id AND i.brand_id=p.brand_id WHERE p.brand_id=? AND i.status IN ('scheduled','completed') AND i.scheduled_end<NOW() AND p.scorecard_status='pending'",array($brandId)),'severity'=>'high','route'=>'recruitment-v2-candidates'),
            array('key'=>'requests','label'=>'Hiring needs awaiting approval','count'=>$this->countValue("SELECT COUNT(*) total FROM hrms_rec_v2_hiring_requests WHERE brand_id=? AND status='submitted'",array($brandId)),'severity'=>'medium','route'=>'recruitment-v2-hiring'),
            array('key'=>'offers','label'=>'Offers awaiting approval','count'=>$this->countValue("SELECT COUNT(*) total FROM hrms_rec_v2_offers WHERE brand_id=? AND status='pending_approval'",array($brandId)),'severity'=>'medium','route'=>'recruitment-v2-candidates'),
            array('key'=>'joining','label'=>'Joining cases with pending tasks','count'=>$this->countValue("SELECT COUNT(DISTINCT c.id) total FROM hrms_rec_v2_onboarding_cases c JOIN hrms_rec_v2_onboarding_tasks t ON t.onboarding_case_id=c.id AND t.brand_id=c.brand_id WHERE c.brand_id=? AND c.status IN ('joining','ready') AND t.status<>'completed'",array($brandId)),'severity'=>'low','route'=>'recruitment-v2-onboarding'),
        );
        $pipeline=$this->fetchAll("SELECT stage_key,COUNT(*) total FROM hrms_rec_v2_applications WHERE brand_id=? AND status='active' GROUP BY stage_key",array($brandId));
        $jobs=$this->fetchAll("SELECT j.id,j.job_no,j.title,j.vacancies,j.status,j.target_hire_date,d.department_name,
                    (SELECT COUNT(*) FROM hrms_rec_v2_applications a WHERE a.brand_id=j.brand_id AND a.job_id=j.id AND a.status='active') applications
                FROM hrms_rec_v2_jobs j
                LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
                WHERE j.brand_id=? AND j.status IN ('open','paused','draft')
                ORDER BY FIELD(j.status,'open','paused','draft'),j.updated_at DESC LIMIT 6",array($brandId));
        $schedule=$this->fetchAll("SELECT i.id,'interview' item_type,i.round_name title,i.scheduled_start starts_at,i.mode,i.location_text,c.full_name candidate_name,j.title job_title
                FROM hrms_rec_v2_interviews i
                JOIN hrms_rec_v2_applications a ON a.id=i.application_id AND a.brand_id=i.brand_id
                JOIN hrms_rec_v2_candidates c ON c.id=a.candidate_id AND c.brand_id=a.brand_id
                JOIN hrms_rec_v2_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
                WHERE i.brand_id=? AND i.status='scheduled' AND DATE(i.scheduled_start)=CURDATE()
                ORDER BY i.scheduled_start ASC LIMIT 6",array($brandId));
        $activity=$this->fetchAll("SELECT l.*,u.display_name actor_name FROM hrms_rec_v2_activity_log l LEFT JOIN hrms_users u ON u.id=l.actor_user_id AND u.brand_id=l.brand_id WHERE l.brand_id=? ORDER BY l.created_at DESC LIMIT 6",array($brandId));
        $tasks=array();
        if($userId>0){
            $tasks[]=array('label'=>'Review assigned applications','count'=>$this->countValue("SELECT COUNT(*) total FROM hrms_rec_v2_applications WHERE brand_id=? AND recruiter_user_id=? AND status='active' AND stage_key IN ('new','review')",array($brandId,$userId)),'route'=>'recruitment-v2-candidates');
            $tasks[]=array('label'=>'Submit interview feedback','count'=>$this->countValue("SELECT COUNT(*) total FROM hrms_rec_v2_interview_panel p JOIN hrms_rec_v2_interviews i ON i.id=p.interview_id AND i.brand_id=p.brand_id WHERE p.brand_id=? AND p.user_id=? AND p.scorecard_status='pending' AND i.status IN ('scheduled','completed')",array($brandId,$userId)),'route'=>'recruitment-v2-candidates');
            $tasks[]=array('label'=>'Follow up on active offers','count'=>$this->countValue("SELECT COUNT(*) total FROM hrms_rec_v2_offers WHERE brand_id=? AND created_by_user_id=? AND status IN ('draft','pending_approval','approved','sent')",array($brandId,$userId)),'route'=>'recruitment-v2-candidates');
            $tasks[]=array('label'=>'Complete onboarding tasks','count'=>$this->countValue("SELECT COUNT(*) total FROM hrms_rec_v2_onboarding_tasks WHERE brand_id=? AND owner_user_id=? AND status<>'completed'",array($brandId,$userId)),'route'=>'recruitment-v2-onboarding');
        }
        return array('metrics'=>$metrics,'attention'=>$attention,'pipeline'=>$pipeline,'jobs'=>$jobs,'schedule'=>$schedule,'tasks'=>$tasks,'activity'=>$activity);
    }

    public function lookups($brandId): array
    {
        $departments=$this->tableExists('hrms_departments')?$this->fetchAll("SELECT id,department_name name FROM hrms_departments WHERE brand_id=? ORDER BY department_name",array($brandId)):array();
        $designations=$this->tableExists('hrms_designations')?$this->fetchAll("SELECT id,designation_name name FROM hrms_designations WHERE brand_id=? ORDER BY designation_name",array($brandId)):array();
        $branches=$this->tableExists('' . \App\Services\HRMS\Authorization\FactorSchema::name() . '.branches')?$this->fetchAll("SELECT id,branch_name name FROM " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches WHERE brand_id=? ORDER BY branch_name",array($brandId)):array();
        $users=$this->tableExists('hrms_users')?$this->fetchAll("SELECT id,COALESCE(NULLIF(display_name,''),NULLIF(work_email,''),CONCAT('User ',id)) name,COALESCE(work_email,personal_email) email FROM hrms_users WHERE brand_id=? AND COALESCE(status,'active') NOT IN ('inactive','terminated','deleted') ORDER BY name LIMIT 500",array($brandId)):array();
        return array('departments'=>$departments,'designations'=>$designations,'branches'=>$branches,'users'=>$users,'stages'=>RecruitmentStageService::canonicalStages(),'assessments'=>$this->assessments($brandId),'positions'=>$this->recruitmentPositions($brandId),'application_forms'=>$this->fetchAll('SELECT id,name,is_default FROM hrms_rec_v2_application_forms WHERE brand_id=? AND is_active=1 ORDER BY is_default DESC,name',array($brandId)));
    }

    /* ---------------------------------------------------------------------
     * Hiring request + job workflow
     * ------------------------------------------------------------------- */
    public function hiringRequests($brandId): array
    {
        $this->assertReady();
        return $this->fetchAll("SELECT r.*,d.department_name,des.designation_name,b.branch_name,u.display_name requested_by_name,
                    (SELECT j.id FROM hrms_rec_v2_jobs j WHERE j.brand_id=r.brand_id AND j.hiring_request_id=r.id ORDER BY j.id DESC LIMIT 1) job_id
                FROM hrms_rec_v2_hiring_requests r
                LEFT JOIN hrms_departments d ON d.id=r.department_id AND d.brand_id=r.brand_id
                LEFT JOIN hrms_designations des ON des.id=r.designation_id AND des.brand_id=r.brand_id
                LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id=r.branch_id AND b.brand_id=r.brand_id
                LEFT JOIN hrms_users u ON u.id=r.requested_by_user_id AND u.brand_id=r.brand_id
                WHERE r.brand_id=? ORDER BY r.updated_at DESC LIMIT 300",array($brandId));
    }

    public function createHiringRequest($brandId,int $userId,array $data): array
    {
        $this->assertReady();$values=$this->hiringInput($brandId,$data);$title=$values['title'];$now=$this->now();$requestNo='HR-'.date('Ymd-His').'-'.strtoupper(substr(bin2hex(random_bytes(3)),0,6));
        $id=$this->insertRow('hrms_rec_v2_hiring_requests',array_merge($values,array(
            'brand_id'=>$brandId,'request_no'=>$requestNo,
            'status'=>'draft','requested_by_user_id'=>$userId,'created_at'=>$now,'updated_at'=>$now
        )));
        if($id<=0){throw new \RuntimeException('Hiring request could not be created.');}
        $this->activity($brandId,'hiring_request',$id,'created','Hiring request created',$title,$userId);return $this->hiringRequestById($brandId,$id);
    }

    public function updateHiringStatus($brandId,int $requestId,string $action,int $userId,string $note=''): array
    {
        $this->assertReady();$this->db->begin_transaction();
        try {
        $row=$this->fetchOne('SELECT * FROM hrms_rec_v2_hiring_requests WHERE brand_id=? AND id=? FOR UPDATE',array($brandId,$requestId));if(empty($row)){throw new \InvalidArgumentException('Hiring request not found.');}
        if(!empty($row['position_id'])){$this->fetchOne('SELECT id FROM hrms_positions WHERE brand_id=? AND id=? FOR UPDATE',array($brandId,(int)$row['position_id']));}
        if(in_array($action,array('return','reject'),true)&&trim($note)===''){throw new \InvalidArgumentException('Add a reason for returning or rejecting the request.');}
        $current=(string)$row['status'];$now=$this->now();$data=array('updated_at'=>$now);
        if($action==='submit'&&in_array($current,array('draft','returned'),true)){$this->hiringInput($brandId,$row,true);$data['status']='submitted';$data['submitted_at']=$now;}
        elseif($action==='approve'&&$current==='submitted'){
            $this->hiringInput($brandId,$row,true);$this->assertHiringCapacity($brandId,$requestId);
            $data['status']='approved';$data['approved_at']=$now;$data['approved_by_user_id']=$userId;$data['reviewed_at']=$now;$data['reviewed_by_user_id']=$userId;$data['decision_note']=$this->nullIfEmpty($note);
        }
        elseif($action==='return'&&$current==='submitted'){$data['status']='returned';$data['reviewed_at']=$now;$data['reviewed_by_user_id']=$userId;$data['decision_note']=$this->nullIfEmpty($note);}
        elseif($action==='reject'&&$current==='submitted'){$data['status']='rejected';$data['reviewed_at']=$now;$data['reviewed_by_user_id']=$userId;$data['decision_note']=$this->nullIfEmpty($note);}
        elseif($action==='cancel'&&in_array($current,array('draft','returned','submitted','approved'),true)){$data['status']='cancelled';$data['decision_note']=$this->nullIfEmpty($note);}
        else{throw new \InvalidArgumentException('This action is not valid for the current request status.');}
        if(!$this->updateRows('hrms_rec_v2_hiring_requests',$data,array('id'=>$requestId,'brand_id'=>$brandId))){throw new \RuntimeException('Hiring request could not be updated.');}
        $this->activity($brandId,'hiring_request',$requestId,$action,'Hiring request '.RecruitmentStageService::humanStatus((string)$data['status']),$note,$userId);$this->db->commit();return $this->hiringRequestById($brandId,$requestId);
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
    }

    public function hiringRequestById($brandId,int $id): array
    {
        $row=$this->fetchOne("SELECT r.*,d.department_name,des.designation_name,b.branch_name,u.display_name requested_by_name,rv.display_name reviewed_by_name,av.display_name approved_by_name
            FROM hrms_rec_v2_hiring_requests r
            LEFT JOIN hrms_departments d ON d.id=r.department_id AND d.brand_id=r.brand_id
            LEFT JOIN hrms_designations des ON des.id=r.designation_id AND des.brand_id=r.brand_id
            LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id=r.branch_id AND b.brand_id=r.brand_id
            LEFT JOIN hrms_users u ON u.id=r.requested_by_user_id AND u.brand_id=r.brand_id
            LEFT JOIN hrms_users rv ON rv.id=r.reviewed_by_user_id AND rv.brand_id=r.brand_id
            LEFT JOIN hrms_users av ON av.id=r.approved_by_user_id AND av.brand_id=r.brand_id
            WHERE r.brand_id=? AND r.id=? LIMIT 1",array($brandId,$id));
        if(empty($row)){return array();}
        $row['job']=$this->fetchOne("SELECT id,job_no,title,status,public_token FROM hrms_rec_v2_jobs WHERE brand_id=? AND hiring_request_id=? ORDER BY id DESC LIMIT 1",array($brandId,$id));
        $row['workforce']=$this->workforceContext($brandId,$id);
        $row['exception']=$this->tableExists('hrms_rec_v2_hiring_exceptions')?$this->fetchOne("SELECT e.*,u.display_name approved_by_name FROM hrms_rec_v2_hiring_exceptions e LEFT JOIN hrms_users u ON u.id=e.approved_by_user_id AND u.brand_id=e.brand_id WHERE e.brand_id=? AND e.hiring_request_id=? LIMIT 1",array($brandId,$id)):array();
        return $row;
    }

    public function jobs($brandId): array
    {
        $this->assertReady();
        return $this->fetchAll("SELECT j.*,d.department_name,des.designation_name,b.branch_name,hm.display_name hiring_manager_name,ru.display_name recruiter_name,
                (SELECT COUNT(*) FROM hrms_rec_v2_applications a WHERE a.brand_id=j.brand_id AND a.job_id=j.id AND a.status='active') applications,
                (SELECT COUNT(*) FROM hrms_rec_v2_applications a WHERE a.brand_id=j.brand_id AND a.job_id=j.id AND a.status='active' AND a.stage_key='interview') interviewing,
                (SELECT COUNT(*) FROM hrms_rec_v2_applications a WHERE a.brand_id=j.brand_id AND a.job_id=j.id AND a.status='active' AND a.stage_key IN ('offer','joining')) finalists
                FROM hrms_rec_v2_jobs j
                LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
                LEFT JOIN hrms_designations des ON des.id=j.designation_id AND des.brand_id=j.brand_id
                LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id=j.branch_id AND b.brand_id=j.brand_id
                LEFT JOIN hrms_users hm ON hm.id=j.hiring_manager_user_id AND hm.brand_id=j.brand_id
                LEFT JOIN hrms_users ru ON ru.id=j.recruiter_user_id AND ru.brand_id=j.brand_id
                WHERE j.brand_id=? ORDER BY j.updated_at DESC LIMIT 300",array($brandId));
    }

    public function createJob($brandId,int $userId,array $data): array
    {
        $this->assertReady();$requestId=(int)($data['hiring_request_id']??0);
        if($requestId<=0){throw new \InvalidArgumentException('Start with an approved hiring request.');}
        $this->db->begin_transaction();
        try{
            $request=$this->fetchOne('SELECT * FROM hrms_rec_v2_hiring_requests WHERE brand_id=? AND id=? FOR UPDATE',array($brandId,$requestId));
            if(!$request||$request['status']!=='approved'){throw new \InvalidArgumentException('Only an approved, unconverted hiring request can be prepared as a job.');}
            $this->fetchOne('SELECT id FROM hrms_positions WHERE brand_id=? AND id=? FOR UPDATE',array($brandId,(int)$request['position_id']));
            $this->assertHiringCapacity($brandId,$requestId);
            if($this->fetchOne('SELECT id FROM hrms_rec_v2_jobs WHERE brand_id=? AND hiring_request_id=?',array($brandId,$requestId))){throw new \InvalidArgumentException('This hiring request already has a job opening.');}
            foreach(array('department_id','designation_id','vacancies') as $key){if(isset($data[$key])&&(int)$data[$key]!== (int)$request[$key]){throw new \InvalidArgumentException('Approved role and vacancy values cannot be changed while preparing a job.');}}
            if (array_key_exists('branch_id', $data)
                && \App\Services\HRMS\Authorization\FactorBranchId::normalize($data['branch_id'] ?? '') !== \App\Services\HRMS\Authorization\FactorBranchId::normalize($request['branch_id'] ?? '')) {
                throw new \InvalidArgumentException('Approved branch cannot be changed while preparing a job.');
            }
            $values=$this->recruitmentJobInput($brandId,array_merge(array('title'=>$request['title'],'target_hire_date'=>$request['required_by'],'hiring_manager_user_id'=>$request['hiring_manager_user_id']),$data));
            $title=$values['title'];$jobNo='JOB-'.date('Ymd-His').'-'.strtoupper(substr(bin2hex(random_bytes(3)),0,6));$token=bin2hex(random_bytes(24));$now=$this->now();
            $id=$this->insertRow('hrms_rec_v2_jobs',array_merge($values,array(
                'brand_id'=>$brandId,'hiring_request_id'=>$requestId,'job_no'=>$jobNo,'department_id'=>$request['department_id'],'designation_id'=>$request['designation_id'],'branch_id'=>$request['branch_id'],'vacancies'=>$request['vacancies'],
                'status'=>'draft','public_token'=>$token,'published_at'=>null,'created_by_user_id'=>$userId,'created_at'=>$now,'updated_at'=>$now
            )));
            if($id<=0){throw new \RuntimeException('Job could not be created.');}
            $stages=$this->jobStagesFromInput($data);
            foreach($stages as $stage){$this->insertRow('hrms_rec_v2_job_stages',array('brand_id'=>$brandId,'job_id'=>$id,'stage_key'=>$stage['key'],'stage_type'=>$stage['type'],'label'=>$stage['label'],'sort_order'=>$stage['sort'],'is_required'=>isset($stage['required'])?(int)$stage['required']:1,'is_active'=>1,'created_at'=>$now,'updated_at'=>$now));}
            if($requestId>0){$this->updateRows('hrms_rec_v2_hiring_requests',array('status'=>'converted_to_job','updated_at'=>$now),array('id'=>$requestId,'brand_id'=>$brandId));}
            $this->activity($brandId,'job',$id,'created','Job draft prepared',$title,$userId);$this->db->commit();return $this->jobById($brandId,$id);
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
    }

    public function jobById($brandId,int $id): array
    {
        $job=$this->fetchOne("SELECT j.*,d.department_name,des.designation_name,b.branch_name,hm.display_name hiring_manager_name,ru.display_name recruiter_name
            FROM hrms_rec_v2_jobs j
            LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
            LEFT JOIN hrms_designations des ON des.id=j.designation_id AND des.brand_id=j.brand_id
            LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id=j.branch_id AND b.brand_id=j.brand_id
            LEFT JOIN hrms_users hm ON hm.id=j.hiring_manager_user_id AND hm.brand_id=j.brand_id
            LEFT JOIN hrms_users ru ON ru.id=j.recruiter_user_id AND ru.brand_id=j.brand_id
            WHERE j.brand_id=? AND j.id=? LIMIT 1",array($brandId,$id));
        if(empty($job)){return array();}
        $job['stages']=$this->fetchAll("SELECT * FROM hrms_rec_v2_job_stages WHERE brand_id=? AND job_id=? AND is_active=1 ORDER BY sort_order",array($brandId,$id));
        $job['stage_counts']=$this->fetchAll("SELECT stage_key,COUNT(*) total FROM hrms_rec_v2_applications WHERE brand_id=? AND job_id=? AND status='active' GROUP BY stage_key",array($brandId,$id));
        return $job;
    }

    public function updateJobStatus($brandId,int $jobId,string $action,int $userId): array
    {
        $this->db->begin_transaction();try{
        $job=$this->fetchOne('SELECT * FROM hrms_rec_v2_jobs WHERE brand_id=? AND id=? FOR UPDATE',array($brandId,$jobId));if(empty($job)){throw new \InvalidArgumentException('Job not found.');}$now=$this->now();$update=array('updated_at'=>$now);
        if(in_array($action,array('publish','reopen'),true)){
            $req=$this->fetchOne('SELECT * FROM hrms_rec_v2_hiring_requests WHERE brand_id=? AND id=?',array($brandId,(int)$job['hiring_request_id']));
            if(!$req||!in_array($req['status'],array('approved','converted_to_job'),true)){throw new \InvalidArgumentException('An approved hiring request is required to publish.');}
            $this->fetchOne('SELECT id FROM hrms_positions WHERE brand_id=? AND id=? FOR UPDATE',array($brandId,(int)$req['position_id']));
            $this->assertHiringCapacity($brandId,(int)$req['id']);$this->recruitmentJobInput($brandId,$job,true);
        }
        if($action==='pause'&&(string)$job['status']==='open'){$update['status']='paused';}
        elseif($action==='publish'&&(string)$job['status']==='draft'){$update['status']='open';$update['published_at']=$now;}
        elseif($action==='reopen'&&in_array((string)$job['status'],array('paused','closed'),true)){$update['status']='open';$update['published_at']=$now;$update['closed_at']=null;}
        elseif($action==='close'&&in_array((string)$job['status'],array('draft','open','paused'),true)){$update['status']='closed';$update['closed_at']=$now;}
        else{throw new \InvalidArgumentException('This job action is not valid for the current status.');}
        $this->updateRows('hrms_rec_v2_jobs',$update,array('brand_id'=>$brandId,'id'=>$jobId));$this->activity($brandId,'job',$jobId,$action,'Job '.RecruitmentStageService::humanStatus((string)$update['status']),(string)$job['title'],$userId);$this->db->commit();return $this->jobById($brandId,$jobId);
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
    }

    /* ---------------------------------------------------------------------
     * Candidate + application workflow
     * ------------------------------------------------------------------- */
    public function applications($brandId,int $jobId=0): array
    {
        $this->assertReady();
        $sql="SELECT a.*,c.candidate_no,c.full_name,c.email,c.mobile,c.location_text,c.current_company,c.current_designation,c.total_experience_years,c.skills_text,j.job_no,j.title job_title,j.department_id,j.location_text job_location,
                (SELECT COUNT(*) FROM hrms_rec_v2_interviews i WHERE i.brand_id=a.brand_id AND i.application_id=a.id) interview_count,
                (SELECT status FROM hrms_rec_v2_offers o WHERE o.brand_id=a.brand_id AND o.application_id=a.id ORDER BY o.id DESC LIMIT 1) offer_status
              FROM hrms_rec_v2_applications a
              JOIN hrms_rec_v2_candidates c ON c.id=a.candidate_id AND c.brand_id=a.brand_id
              JOIN hrms_rec_v2_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id WHERE a.brand_id=?";
        $params=array($brandId);if($jobId>0){$sql.=" AND a.job_id=?";$params[]=$jobId;}$sql.=" ORDER BY a.updated_at DESC LIMIT 500";return $this->fetchAll($sql,$params);
    }

    public function applicationDetail($brandId,int $id): array
    {
        $app=$this->fetchOne("SELECT a.*,c.candidate_no,c.full_name,c.email,c.mobile,c.location_text,c.current_company,c.current_designation,c.total_experience_years,c.skills_text,c.resume_path,j.job_no,j.title job_title,j.location_text job_location,j.employment_type,j.work_mode,j.department_id,j.designation_id,j.hiring_manager_user_id,j.recruiter_user_id,d.department_name,des.designation_name
            FROM hrms_rec_v2_applications a
            JOIN hrms_rec_v2_candidates c ON c.id=a.candidate_id AND c.brand_id=a.brand_id
            JOIN hrms_rec_v2_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
            LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
            LEFT JOIN hrms_designations des ON des.id=j.designation_id AND des.brand_id=j.brand_id
            WHERE a.brand_id=? AND a.id=? LIMIT 1",array($brandId,$id));
        if(empty($app)){return array();}
        $app['history']=$this->fetchAll("SELECT h.*,u.display_name actor_name FROM hrms_rec_v2_application_stage_history h LEFT JOIN hrms_users u ON u.id=h.actor_user_id AND u.brand_id=h.brand_id WHERE h.brand_id=? AND h.application_id=? ORDER BY h.created_at DESC",array($brandId,$id));
        $app['stages']=$this->fetchAll("SELECT stage_key,stage_type,label,sort_order,is_required FROM hrms_rec_v2_job_stages WHERE brand_id=? AND job_id=? AND is_active=1 ORDER BY sort_order",array($brandId,(int)$app['job_id']));
        $app['reviews']=$this->tableExists('hrms_rec_v2_application_reviews')?$this->fetchAll("SELECT r.*,u.display_name reviewer_name FROM hrms_rec_v2_application_reviews r LEFT JOIN hrms_users u ON u.id=r.reviewer_user_id AND u.brand_id=r.brand_id WHERE r.brand_id=? AND r.application_id=? ORDER BY r.submitted_at DESC",array($brandId,$id)):array();
        $app['interviews']=$this->interviewsForApplication($brandId,$id);
        $app['decision']=$this->tableExists('hrms_rec_v2_decisions')?$this->fetchOne("SELECT d.*,u.display_name decided_by_name FROM hrms_rec_v2_decisions d LEFT JOIN hrms_users u ON u.id=d.decided_by_user_id AND u.brand_id=d.brand_id WHERE d.brand_id=? AND d.application_id=? LIMIT 1",array($brandId,$id)):array();
        $app['offer']=$this->fetchOne("SELECT o.*,u.display_name approved_by_name FROM hrms_rec_v2_offers o LEFT JOIN hrms_users u ON u.id=o.approved_by_user_id AND u.brand_id=o.brand_id WHERE o.brand_id=? AND o.application_id=? ORDER BY o.id DESC LIMIT 1",array($brandId,$id));
        $app['onboarding']=$this->fetchOne("SELECT * FROM hrms_rec_v2_onboarding_cases WHERE brand_id=? AND application_id=? LIMIT 1",array($brandId,$id));
        $app['communications']=$this->tableExists('hrms_rec_v2_communication_events')?$this->fetchAll("SELECT * FROM hrms_rec_v2_communication_events WHERE brand_id=? AND application_id=? ORDER BY created_at DESC LIMIT 30",array($brandId,$id)):array();
        $app['activity']=$this->fetchAll("SELECT l.*,u.display_name actor_name FROM hrms_rec_v2_activity_log l LEFT JOIN hrms_users u ON u.id=l.actor_user_id AND u.brand_id=l.brand_id WHERE l.brand_id=? AND l.entity_type='application' AND l.entity_id=? ORDER BY l.created_at DESC LIMIT 50",array($brandId,$id));
        $app['next_action']=RecruitmentStageService::nextAction($app);
        return $app;
    }

    public function createApplication($brandId,int $userId,array $data,string $source='manual'): array
    {
        $this->assertReady();$jobId=(int)($data['job_id']??0);$job=$this->jobById($brandId,$jobId);if(empty($job)||(string)$job['status']!=='open'){throw new \InvalidArgumentException('Choose an open job.');}
        $name=trim((string)($data['full_name']??''));$email=strtolower(trim((string)($data['email']??'')));$mobile=trim((string)($data['mobile']??''));if($name===''){throw new \InvalidArgumentException('Candidate name is required.');}if($email===''&&$mobile===''){throw new \InvalidArgumentException('Candidate email or mobile is required.');}
        if($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL)){throw new \InvalidArgumentException('Enter a valid candidate email address.');}
        $mobile=preg_replace('/[^0-9]/','',$mobile);
        if($mobile!==''&&(strlen($mobile)<8||strlen($mobile)>15)){throw new \InvalidArgumentException('Enter a valid candidate mobile number.');}
        if((float)($data['total_experience_years']??0)<0){throw new \InvalidArgumentException('Experience cannot be negative.');}
        $now=$this->now();$this->db->begin_transaction();
        try{
            $candidate=array();if($email!==''){$candidate=$this->fetchOne("SELECT * FROM hrms_rec_v2_candidates WHERE brand_id=? AND LOWER(email)=LOWER(?) ORDER BY id LIMIT 1",array($brandId,$email));}if(empty($candidate)&&$mobile!==''){$candidate=$this->fetchOne("SELECT * FROM hrms_rec_v2_candidates WHERE brand_id=? AND mobile=? ORDER BY id LIMIT 1",array($brandId,$mobile));}
            if(empty($candidate)){$candidateNo='CAN-'.date('Ymd-His').'-'.strtoupper(substr(bin2hex(random_bytes(3)),0,6));$candidateId=$this->insertRow('hrms_rec_v2_candidates',array('brand_id'=>$brandId,'candidate_no'=>$candidateNo,'full_name'=>$name,'email'=>$email!==''?$email:null,'mobile'=>$mobile!==''?$mobile:null,'location_text'=>$this->nullIfEmpty($data['location_text']??''),'current_company'=>$this->nullIfEmpty($data['current_company']??''),'current_designation'=>$this->nullIfEmpty($data['current_designation']??''),'total_experience_years'=>$this->decimalOrNull($data['total_experience_years']??null),'skills_text'=>$this->nullIfEmpty($data['skills_text']??''),'status'=>'active','consent_at'=>$source==='public'?$now:null,'created_at'=>$now,'updated_at'=>$now));}else{$candidateId=(int)$candidate['id'];}
            $existing=$this->fetchOne("SELECT id FROM hrms_rec_v2_applications WHERE brand_id=? AND candidate_id=? AND job_id=? LIMIT 1",array($brandId,$candidateId,$jobId));if(!empty($existing)){throw new \InvalidArgumentException('This candidate already has an application for this job.');}
            $applicationNo='APP-'.date('Ymd-His').'-'.strtoupper(substr(bin2hex(random_bytes(3)),0,6));$appId=$this->insertRow('hrms_rec_v2_applications',array('brand_id'=>$brandId,'application_no'=>$applicationNo,'candidate_id'=>$candidateId,'job_id'=>$jobId,'stage_key'=>'new','status'=>'active','source_type'=>$source,'source_label'=>$this->nullIfEmpty($data['source_label']??''),'referred_by_user_id'=>$this->positiveIntOrNull($data['referred_by_user_id']??null),'recruiter_user_id'=>$this->positiveIntOrNull($data['recruiter_user_id']??($job['recruiter_user_id']??null)),'applied_at'=>$now,'last_stage_at'=>$now,'created_at'=>$now,'updated_at'=>$now));
            if($appId<=0){throw new \RuntimeException('Application could not be created.');}$this->insertRow('hrms_rec_v2_application_stage_history',array('brand_id'=>$brandId,'application_id'=>$appId,'from_stage_key'=>null,'to_stage_key'=>'new','note'=>'Application created','actor_user_id'=>$userId>0?$userId:null,'created_at'=>$now));$this->activity($brandId,'application',$appId,'created','Application received',$name.' — '.$job['title'],$userId);$this->db->commit();return $this->applicationDetail($brandId,$appId);
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
    }

    public function moveApplication($brandId,int $applicationId,string $toStage,int $userId,string $note=''): array
    {
        $this->assertReady();$toStage=RecruitmentStageService::normalizeStage($toStage);$app=$this->applicationDetail($brandId,$applicationId);if(empty($app)){throw new \InvalidArgumentException('Application not found.');}if((string)$app['status']!=='active'){throw new \InvalidArgumentException('Closed applications cannot be moved.');}
        $from=(string)$app['stage_key'];if(!RecruitmentStageService::canManualMove($from,$toStage)){throw new \InvalidArgumentException('Use the governed workflow action for this stage transition.');}
        if($toStage==='closed'){if(trim($note)===''){throw new \InvalidArgumentException('Add a reason before closing the application.');}$this->closeApplication($brandId,$applicationId,$userId,trim($note));return $this->applicationDetail($brandId,$applicationId);}
        return $this->moveApplicationInternal($brandId,$applicationId,$toStage,$userId,$note);
    }

    public function saveApplicationReview($brandId,int $applicationId,int $userId,array $data): array
    {
        $app=$this->applicationDetail($brandId,$applicationId);if(empty($app)){throw new \InvalidArgumentException('Application not found.');}if((string)$app['status']!=='active'){throw new \InvalidArgumentException('Closed applications cannot be reviewed.');}
        $score=$this->scoreOrNull($data['score']??null);$recommendation=$this->allowed((string)($data['recommendation']??'hold'),array('strong_yes','yes','hold','no','strong_no'),'hold');$summary=trim((string)($data['summary']??''));$now=$this->now();
        $existing=$this->fetchOne("SELECT id FROM hrms_rec_v2_application_reviews WHERE brand_id=? AND application_id=? AND review_type='recruiter' AND reviewer_user_id=? LIMIT 1",array($brandId,$applicationId,$userId));
        $row=array('score'=>$score,'recommendation'=>$recommendation,'summary'=>$this->nullIfEmpty($summary),'answers_json'=>$this->jsonOrNull($data['answers']??null),'submitted_at'=>$now,'updated_at'=>$now);
        if(empty($existing)){$row=array_merge($row,array('brand_id'=>$brandId,'application_id'=>$applicationId,'review_type'=>'recruiter','reviewer_user_id'=>$userId,'created_at'=>$now));$this->insertRow('hrms_rec_v2_application_reviews',$row);}else{$this->updateRows('hrms_rec_v2_application_reviews',$row,array('id'=>(int)$existing['id'],'brand_id'=>$brandId));}
        if((string)$app['stage_key']==='new'){$this->moveApplicationInternal($brandId,$applicationId,'review',$userId,'Recruiter review submitted');}
        $this->activity($brandId,'application',$applicationId,'review_submitted','Recruiter review submitted',$summary,$userId);return $this->applicationDetail($brandId,$applicationId);
    }

    public function scheduleInterview($brandId,int $applicationId,int $userId,array $data): array
    {
        $app=$this->applicationDetail($brandId,$applicationId);if(empty($app)){throw new \InvalidArgumentException('Application not found.');}if((string)$app['status']!=='active'){throw new \InvalidArgumentException('Closed applications cannot be interviewed.');}
        if(!in_array((string)$app['stage_key'],array('review','interview'),true)){throw new \InvalidArgumentException('Move the application through Review before scheduling an interview.');}
        $round=trim((string)($data['round_name']??''));if($round===''){throw new \InvalidArgumentException('Interview round name is required.');}$start=$this->dateTimeOrThrow($data['scheduled_start']??'');$end=$this->dateTimeOrNull($data['scheduled_end']??'');if($end!==null&&strtotime($end)<=strtotime($start)){throw new \InvalidArgumentException('Interview end time must be after the start time.');}
        $mode=$this->allowed((string)($data['mode']??'online'),array('online','in_person','phone'),'online');$panel=$data['panel_user_ids']??array();if(!is_array($panel)){$panel=explode(',',(string)$panel);}$panel=array_values(array_unique(array_filter(array_map('intval',$panel),function($v){return $v>0;})));if(empty($panel)){throw new \InvalidArgumentException('Add at least one interviewer.');}
        foreach($panel as $panelUser){$this->assertActiveRecruitmentUser($brandId,$panelUser);}
        $kitId=(int)($data['assessment_id']??0);
        if($kitId>0&&!$this->fetchOne('SELECT id FROM hrms_rec_v2_assessments WHERE brand_id=? AND id=? AND is_active=1',array($brandId,$kitId))){throw new \InvalidArgumentException('Choose an active interview kit from the current company.');}
        if(!in_array((string)($data['timezone']??'Asia/Kolkata'),\DateTimeZone::listIdentifiers(),true)){throw new \InvalidArgumentException('Choose a valid interview timezone.');}
        $now=$this->now();$this->db->begin_transaction();
        try{
            $id=$this->insertRow('hrms_rec_v2_interviews',array('brand_id'=>$brandId,'application_id'=>$applicationId,'round_name'=>$round,'assessment_id'=>$this->positiveIntOrNull($data['assessment_id']??null),'scheduled_start'=>$start,'scheduled_end'=>$end,'timezone'=>trim((string)($data['timezone']??'Asia/Kolkata'))?:'Asia/Kolkata','mode'=>$mode,'meeting_link'=>$this->nullIfEmpty($data['meeting_link']??''),'location_text'=>$this->nullIfEmpty($data['location_text']??''),'status'=>'scheduled','created_by_user_id'=>$userId,'created_at'=>$now,'updated_at'=>$now));
            if($id<=0){throw new \RuntimeException('Interview could not be scheduled.');}foreach($panel as $panelUser){$this->insertRow('hrms_rec_v2_interview_panel',array('brand_id'=>$brandId,'interview_id'=>$id,'user_id'=>$panelUser,'panel_role'=>'interviewer','scorecard_status'=>'pending','created_at'=>$now));}
            if((string)$app['stage_key']!=='interview'){$this->moveApplicationInternal($brandId,$applicationId,'interview',$userId,'Interview scheduled: '.$round);}
            $this->queueCommunication($brandId,$applicationId,'interview_scheduled','candidate',(string)($app['email']??''),'Interview scheduled: '.$round,array('interview_id'=>$id,'scheduled_start'=>$start));
            $this->activity($brandId,'application',$applicationId,'interview_scheduled','Interview scheduled',$round.' · '.$start,$userId);$this->db->commit();return $this->applicationDetail($brandId,$applicationId);
        }catch(\Throwable $e){$this->db->rollback();throw $e;}
    }

    public function updateInterviewStatus($brandId,int $interviewId,string $action,int $userId): array
    {
        $interview=$this->fetchOne("SELECT * FROM hrms_rec_v2_interviews WHERE brand_id=? AND id=? LIMIT 1",array($brandId,$interviewId));if(empty($interview)){throw new \InvalidArgumentException('Interview not found.');}$now=$this->now();
        if($action==='complete'&&(string)$interview['status']==='scheduled'){$status='completed';}elseif($action==='cancel'&&(string)$interview['status']==='scheduled'){$status='cancelled';}else{throw new \InvalidArgumentException('Interview action is not valid.');}
        $this->updateRows('hrms_rec_v2_interviews',array('status'=>$status,'updated_at'=>$now),array('brand_id'=>$brandId,'id'=>$interviewId));$this->activity($brandId,'application',(int)$interview['application_id'],'interview_'.$status,'Interview '.RecruitmentStageService::humanStatus($status),(string)$interview['round_name'],$userId);return $this->applicationDetail($brandId,(int)$interview['application_id']);
    }

    public function submitScorecard($brandId,int $interviewId,int $userId,array $data): array
    {
        $panel=$this->fetchOne("SELECT p.*,i.application_id,i.status interview_status,i.round_name FROM hrms_rec_v2_interview_panel p JOIN hrms_rec_v2_interviews i ON i.id=p.interview_id AND i.brand_id=p.brand_id WHERE p.brand_id=? AND p.interview_id=? AND p.user_id=? LIMIT 1",array($brandId,$interviewId,$userId));if(empty($panel)){throw new \InvalidArgumentException('You are not assigned to this interview panel.');}if((string)$panel['interview_status']==='cancelled'){throw new \InvalidArgumentException('Cancelled interviews cannot be scored.');}
        if((string)$panel['scorecard_status']==='submitted'){throw new \InvalidArgumentException('This scorecard has already been submitted and is read-only.');}
        $kit=$this->fetchOne('SELECT k.schema_json FROM hrms_rec_v2_interviews i JOIN hrms_rec_v2_assessments k ON k.id=i.assessment_id AND k.brand_id=i.brand_id WHERE i.brand_id=? AND i.id=?',array($brandId,$interviewId));
        $criteria=is_array($data['criteria']??null)?$data['criteria']:array();
        $kitSchema=$this->decodeJson((string)($kit['schema_json']??''),array());
        $ratings=array();
        foreach((array)($kitSchema['questions']??array()) as $criterion){$label=(string)($criterion['label']??'');$rating=$this->scoreOrNull($criteria[$label]??null);if(!empty($criterion['required'])&&$rating===null){throw new \InvalidArgumentException('Complete the required interview criterion: '.$label);}$ratings[$label]=$rating;}
        $score=$this->scoreOrNull($data['score']??null);if($score===null){throw new \InvalidArgumentException('Overall score is required.');}$recommendation=$this->allowed((string)($data['recommendation']??''),array('strong_hire','hire','hold','no_hire','strong_no_hire'),'hold');$now=$this->now();$feedback=array('strengths'=>trim((string)($data['strengths']??'')),'concerns'=>trim((string)($data['concerns']??'')),'notes'=>trim((string)($data['notes']??'')));
        $this->updateRows('hrms_rec_v2_interview_panel',array('scorecard_status'=>'submitted','score'=>$score,'recommendation'=>$recommendation,'feedback_json'=>json_encode(array_merge($feedback,array('criteria'=>$ratings,'kit_snapshot'=>$kitSchema))),'submitted_at'=>$now),array('brand_id'=>$brandId,'interview_id'=>$interviewId,'user_id'=>$userId));
        $pending=$this->countValue("SELECT COUNT(*) total FROM hrms_rec_v2_interview_panel WHERE brand_id=? AND interview_id=? AND scorecard_status<>'submitted'",array($brandId,$interviewId));if($pending===0){$this->updateRows('hrms_rec_v2_interviews',array('status'=>'completed','updated_at'=>$now),array('brand_id'=>$brandId,'id'=>$interviewId));}
        $this->activity($brandId,'application',(int)$panel['application_id'],'scorecard_submitted','Interview scorecard submitted',(string)$panel['round_name'],$userId);return $this->applicationDetail($brandId,(int)$panel['application_id']);
    }

    public function advanceToDecision($brandId,int $applicationId,int $userId): array
    {
        $app=$this->applicationDetail($brandId,$applicationId);if(empty($app)){throw new \InvalidArgumentException('Application not found.');}if((string)$app['stage_key']!=='interview'){throw new \InvalidArgumentException('Application is not in Interview.');}
        $panelCount=$this->countValue("SELECT COUNT(*) total FROM hrms_rec_v2_interview_panel p JOIN hrms_rec_v2_interviews i ON i.id=p.interview_id AND i.brand_id=p.brand_id WHERE p.brand_id=? AND i.application_id=? AND i.status<>'cancelled'",array($brandId,$applicationId));
        $pending=$this->countValue("SELECT COUNT(*) total FROM hrms_rec_v2_interview_panel p JOIN hrms_rec_v2_interviews i ON i.id=p.interview_id AND i.brand_id=p.brand_id WHERE p.brand_id=? AND i.application_id=? AND i.status<>'cancelled' AND p.scorecard_status<>'submitted'",array($brandId,$applicationId));
        if($panelCount===0){throw new \InvalidArgumentException('Schedule at least one interview before final decision.');}if($pending>0){throw new \InvalidArgumentException('All assigned interview scorecards must be submitted first.');}
        return $this->moveApplicationInternal($brandId,$applicationId,'decision',$userId,'All interview scorecards completed');
    }

    public function recordDecision($brandId,int $applicationId,int $userId,array $data): array
    {
        $app=$this->applicationDetail($brandId,$applicationId);if(empty($app)){throw new \InvalidArgumentException('Application not found.');}if((string)$app['stage_key']!=='decision'){throw new \InvalidArgumentException('Application must be in Decision.');}
        $decision=$this->allowed((string)($data['decision']??''),array('selected','rejected','hold'),'hold');$note=trim((string)($data['note']??''));if($decision==='rejected'&&$note===''){throw new \InvalidArgumentException('Add a rejection reason for the audit trail.');}$now=$this->now();$existing=$this->fetchOne("SELECT id FROM hrms_rec_v2_decisions WHERE brand_id=? AND application_id=? LIMIT 1",array($brandId,$applicationId));$row=array('decision'=>$decision,'note'=>$this->nullIfEmpty($note),'decided_by_user_id'=>$userId,'decided_at'=>$now,'updated_at'=>$now);
        if(empty($existing)){$row=array_merge($row,array('brand_id'=>$brandId,'application_id'=>$applicationId,'created_at'=>$now));$this->insertRow('hrms_rec_v2_decisions',$row);}else{$this->updateRows('hrms_rec_v2_decisions',$row,array('brand_id'=>$brandId,'id'=>(int)$existing['id']));}
        if($decision==='selected'){$this->moveApplicationInternal($brandId,$applicationId,'offer',$userId,'Candidate selected');}
        elseif($decision==='rejected'){$this->closeApplication($brandId,$applicationId,$userId,$note!==''?$note:'Rejected');}
        else{$this->activity($brandId,'application',$applicationId,'decision_hold','Candidate placed on hold',$note,$userId);}
        return $this->applicationDetail($brandId,$applicationId);
    }

    /* ---------------------------------------------------------------------
     * Offer workflow
     * ------------------------------------------------------------------- */
    public function saveOffer($brandId,int $applicationId,int $userId,array $data): array
    {
        $app=$this->applicationDetail($brandId,$applicationId);if(empty($app)){throw new \InvalidArgumentException('Application not found.');}if((string)$app['stage_key']!=='offer'){throw new \InvalidArgumentException('Candidate must be selected before creating an offer.');}
        $existing=$this->fetchOne("SELECT * FROM hrms_rec_v2_offers WHERE brand_id=? AND application_id=? ORDER BY id DESC LIMIT 1",array($brandId,$applicationId));if(!empty($existing)&&!in_array((string)$existing['status'],array('draft','pending_approval'),true)){throw new \InvalidArgumentException('This offer can no longer be edited.');}
        $now=$this->now();$row=array('designation_text'=>$this->nullIfEmpty($data['designation_text']??($app['designation_name']??'')),'annual_ctc'=>$this->decimalOrNull($data['annual_ctc']??null),'currency'=>strtoupper(substr(trim((string)($data['currency']??'INR')),0,8)),'joining_date'=>$this->dateOrNull($data['joining_date']??null),'updated_at'=>$now);
        if(empty($existing)){$offerNo='OFF-'.date('Ymd-His').'-'.strtoupper(substr(bin2hex(random_bytes(3)),0,6));$row=array_merge($row,array('brand_id'=>$brandId,'application_id'=>$applicationId,'offer_no'=>$offerNo,'status'=>'draft','public_token'=>bin2hex(random_bytes(24)),'created_by_user_id'=>$userId,'created_at'=>$now));$id=$this->insertRow('hrms_rec_v2_offers',$row);if($id<=0){throw new \RuntimeException('Offer could not be created.');}}
        else{$id=(int)$existing['id'];if((string)$existing['status']==='pending_approval'){$row['status']='draft';$row['approved_by_user_id']=null;$row['approved_at']=null;$row['approval_note']=null;}$this->updateRows('hrms_rec_v2_offers',$row,array('brand_id'=>$brandId,'id'=>$id));}
        $activityNote=!empty($existing)&&(string)$existing['status']==='pending_approval'?'Offer terms changed; approval request reset to draft.':'Offer terms updated';$this->activity($brandId,'application',$applicationId,'offer_saved','Offer draft saved',$activityNote,$userId);return $this->applicationDetail($brandId,$applicationId);
    }

    public function offerAction($brandId,int $offerId,string $action,int $userId,string $note=''): array
    {
        $offer=$this->fetchOne("SELECT * FROM hrms_rec_v2_offers WHERE brand_id=? AND id=? LIMIT 1",array($brandId,$offerId));if(empty($offer)){throw new \InvalidArgumentException('Offer not found.');}$now=$this->now();$status=(string)$offer['status'];$update=array('updated_at'=>$now);
        if($action==='request_approval'&&$status==='draft'){$update['status']='pending_approval';}
        elseif($action==='approve'&&$status==='pending_approval'){$update['status']='approved';$update['approved_by_user_id']=$userId;$update['approved_at']=$now;$update['approval_note']=$this->nullIfEmpty($note);}
        elseif($action==='return'&&$status==='pending_approval'){$update['status']='draft';$update['approval_note']=$this->nullIfEmpty($note);}
        elseif($action==='send'&&$status==='approved'){$update['status']='sent';$update['sent_at']=$now;}
        elseif($action==='accept'&&$status==='sent'){$update['status']='accepted';$update['responded_at']=$now;}
        elseif($action==='decline'&&$status==='sent'){$update['status']='declined';$update['responded_at']=$now;}
        else{throw new \InvalidArgumentException('This offer action is not valid for the current offer status.');}
        $this->updateRows('hrms_rec_v2_offers',$update,array('brand_id'=>$brandId,'id'=>$offerId));$applicationId=(int)$offer['application_id'];
        if($action==='send'){$app=$this->applicationDetail($brandId,$applicationId);$this->queueCommunication($brandId,$applicationId,'offer_sent','candidate',(string)($app['email']??''),'Offer from '.(string)($app['job_title']??'our team'),array('offer_id'=>$offerId));}
        if($action==='accept'){$this->moveApplicationInternal($brandId,$applicationId,'joining',$userId,'Offer accepted');$this->ensureOnboardingCase($brandId,$applicationId,$now,$offerId,$offer['joining_date']??null);}
        if($action==='decline'){$this->closeApplication($brandId,$applicationId,$userId,'Offer declined');}
        $this->activity($brandId,'application',$applicationId,'offer_'.$action,'Offer '.RecruitmentStageService::humanStatus((string)$update['status']),$note,$userId);return $this->applicationDetail($brandId,$applicationId);
    }

    /* ---------------------------------------------------------------------
     * Onboarding / Employee Master handoff
     * ------------------------------------------------------------------- */
    public function onboardingCases($brandId): array
    {
        $this->assertReady();$rows=$this->fetchAll("SELECT o.*,c.full_name,c.email,c.mobile,j.title job_title,j.job_no,a.application_no,
                CASE WHEN o.tasks_required>0 THEN ROUND((o.tasks_complete/o.tasks_required)*100) ELSE 0 END task_percent
                FROM hrms_rec_v2_onboarding_cases o
                JOIN hrms_rec_v2_candidates c ON c.id=o.candidate_id AND c.brand_id=o.brand_id
                JOIN hrms_rec_v2_jobs j ON j.id=o.job_id AND j.brand_id=o.brand_id
                JOIN hrms_rec_v2_applications a ON a.id=o.application_id AND a.brand_id=o.brand_id
                WHERE o.brand_id=? ORDER BY FIELD(o.status,'ready','joining','completed'),COALESCE(o.joining_date,'9999-12-31'),o.updated_at DESC",array($brandId));
        foreach($rows as &$row){$row['readiness_percent']=$this->readinessPercent($row);}unset($row);return $rows;
    }

    public function onboardingDetail($brandId,int $caseId): array
    {
        $case=$this->fetchOne("SELECT o.*,c.full_name,c.email,c.mobile,c.candidate_no,c.location_text,j.title job_title,j.job_no,j.department_id,j.designation_id,d.department_name,des.designation_name,a.application_no,a.stage_key,ofr.offer_no,ofr.annual_ctc,ofr.currency,ofr.status offer_status
                FROM hrms_rec_v2_onboarding_cases o
                JOIN hrms_rec_v2_candidates c ON c.id=o.candidate_id AND c.brand_id=o.brand_id
                JOIN hrms_rec_v2_jobs j ON j.id=o.job_id AND j.brand_id=o.brand_id
                JOIN hrms_rec_v2_applications a ON a.id=o.application_id AND a.brand_id=o.brand_id
                LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
                LEFT JOIN hrms_designations des ON des.id=j.designation_id AND des.brand_id=j.brand_id
                LEFT JOIN hrms_rec_v2_offers ofr ON ofr.id=o.offer_id AND ofr.brand_id=o.brand_id
                WHERE o.brand_id=? AND o.id=? LIMIT 1",array($brandId,$caseId));if(empty($case)){return array();}
        $case['tasks']=$this->fetchAll("SELECT t.*,u.display_name owner_name FROM hrms_rec_v2_onboarding_tasks t LEFT JOIN hrms_users u ON u.id=t.owner_user_id AND u.brand_id=t.brand_id WHERE t.brand_id=? AND t.onboarding_case_id=? ORDER BY FIELD(t.status,'pending','complete'),t.task_group,t.id",array($brandId,$caseId));
        $case['identity']=$this->tableExists('hrms_rec_v2_onboarding_identity_links')?$this->fetchOne("SELECT i.*,u.display_name verified_by_name FROM hrms_rec_v2_onboarding_identity_links i LEFT JOIN hrms_users u ON u.id=i.verified_by_user_id AND u.brand_id=i.brand_id WHERE i.brand_id=? AND i.onboarding_case_id=? LIMIT 1",array($brandId,$caseId)):array();
        $case['readiness_percent']=$this->readinessPercent($case);$case['ready_for_employee']=((string)$case['status']==='ready'&&(string)$case['identity_status']==='verified'&&(int)$case['tasks_complete']>=(int)$case['tasks_required']);
        return $case;
    }

    public function addOnboardingTask($brandId,int $caseId,int $userId,array $data): array
    {
        $case=$this->onboardingDetail($brandId,$caseId);if(empty($case)){throw new \InvalidArgumentException('Onboarding case not found.');}$title=trim((string)($data['title']??''));if($title===''){throw new \InvalidArgumentException('Task title is required.');}$now=$this->now();$this->insertRow('hrms_rec_v2_onboarding_tasks',array('brand_id'=>$brandId,'onboarding_case_id'=>$caseId,'task_group'=>$this->allowed((string)($data['task_group']??'hr'),array('hr','it','payroll','manager','admin'),'hr'),'title'=>$title,'owner_user_id'=>$this->positiveIntOrNull($data['owner_user_id']??null),'due_date'=>$this->dateOrNull($data['due_date']??null),'status'=>'pending','created_at'=>$now,'updated_at'=>$now));$this->syncOnboardingCase($brandId,$caseId);$this->activity($brandId,'onboarding',$caseId,'task_added','Onboarding task added',$title,$userId);return $this->onboardingDetail($brandId,$caseId);
    }

    public function setOnboardingTaskStatus($brandId,int $taskId,string $status,int $userId): array
    {
        $task=$this->fetchOne("SELECT * FROM hrms_rec_v2_onboarding_tasks WHERE brand_id=? AND id=? LIMIT 1",array($brandId,$taskId));if(empty($task)){throw new \InvalidArgumentException('Onboarding task not found.');}$status=$this->allowed($status,array('pending','complete'),'pending');$now=$this->now();$this->updateRows('hrms_rec_v2_onboarding_tasks',array('status'=>$status,'completed_at'=>$status==='complete'?$now:null,'updated_at'=>$now),array('brand_id'=>$brandId,'id'=>$taskId));$this->syncOnboardingCase($brandId,(int)$task['onboarding_case_id']);$this->activity($brandId,'onboarding',(int)$task['onboarding_case_id'],'task_'.$status,'Onboarding task '.RecruitmentStageService::humanStatus($status),(string)$task['title'],$userId);return $this->onboardingDetail($brandId,(int)$task['onboarding_case_id']);
    }

    public function verifyOnboardingIdentity($brandId,int $caseId,int $userId,string $factorUserId): array
    {
        $case=$this->onboardingDetail($brandId,$caseId);
        if(empty($case)){throw new \InvalidArgumentException('Onboarding case not found.');}
        if((string)$case['offer_status']!=='accepted'||(string)$case['status']==='completed'){throw new \InvalidArgumentException('Only an accepted, unfinished joining case can be verified.');}
        // Employee Master is the sole identity authority. Never trust a typed Factor ID.
        $verified=(new \App\Models\HRMS\HRMSEmployeeModel())->verifyEfactorUserByEmailMobile($brandId,(string)$case['email'],(string)$case['mobile']);
        $resolvedId=(int)($verified['user']['id']??0);
        if(empty($verified['found'])||empty($verified['usable'])||!empty($verified['duplicate'])||$resolvedId<=0){throw new \InvalidArgumentException('No available eFactor identity matches the candidate email and mobile. Ask the candidate to complete eFactor registration with the same details.');}
        if(trim($factorUserId)!==''&&(int)$factorUserId!==$resolvedId){throw new \InvalidArgumentException('The supplied identity does not match the candidate.');}
        $factorUserId=(string)$resolvedId;
        $now=$this->now();$existing=$this->fetchOne("SELECT id FROM hrms_rec_v2_onboarding_identity_links WHERE brand_id=? AND onboarding_case_id=? LIMIT 1",array($brandId,$caseId));$row=array('factor_user_id'=>$factorUserId,'verification_method'=>'employee_master_email_mobile','verified_by_user_id'=>$userId,'verified_at'=>$now);
        if(empty($existing)){$this->insertRow('hrms_rec_v2_onboarding_identity_links',array_merge($row,array('brand_id'=>$brandId,'onboarding_case_id'=>$caseId,'created_at'=>$now)));}else{$this->updateRows('hrms_rec_v2_onboarding_identity_links',$row,array('brand_id'=>$brandId,'id'=>(int)$existing['id']));}
        $this->updateRows('hrms_rec_v2_onboarding_cases',array('identity_status'=>'verified','updated_at'=>$now),array('brand_id'=>$brandId,'id'=>$caseId));$this->syncOnboardingCase($brandId,$caseId);$this->activity($brandId,'onboarding',$caseId,'identity_verified','eFactor identity verified',$factorUserId,$userId);return $this->onboardingDetail($brandId,$caseId);
    }

    public function employeeHandoffReadiness($brandId,int $caseId): array
    {
        $case=$this->onboardingDetail($brandId,$caseId);if(empty($case)){throw new \InvalidArgumentException('Onboarding case not found.');}$blockers=array();if((string)$case['identity_status']!=='verified'){$blockers[]='eFactor identity is not verified.';}if((int)$case['tasks_complete']<(int)$case['tasks_required']){$blockers[]='Required onboarding tasks are incomplete.';}if(empty($case['joining_date'])){$blockers[]='Joining date is missing.';}
        return array('ready'=>empty($blockers),'blockers'=>$blockers,'handoff'=>array('candidate_id'=>(int)$case['candidate_id'],'application_id'=>(int)$case['application_id'],'job_id'=>(int)$case['job_id'],'full_name'=>$case['full_name'],'email'=>$case['email'],'mobile'=>$case['mobile'],'department_id'=>$case['department_id'],'designation_id'=>$case['designation_id'],'joining_date'=>$case['joining_date'],'factor_user_id'=>$case['identity']['factor_user_id']??null));
    }

    /* ---------------------------------------------------------------------
     * Settings / kits / forms
     * ------------------------------------------------------------------- */
    public function settings($brandId): array
    {
        $this->assertReady();$row=$this->fetchOne("SELECT * FROM hrms_rec_v2_settings WHERE brand_id=? LIMIT 1",array($brandId));if(empty($row)){$now=$this->now();$token=bin2hex(random_bytes(24));$pipeline=json_encode(RecruitmentStageService::canonicalStages());$this->insertRow('hrms_rec_v2_settings',array('brand_id'=>$brandId,'careers_enabled'=>0,'careers_token'=>$token,'careers_title'=>'Build your career with us','careers_subtitle'=>'Find your next opportunity and grow with our team.','default_pipeline_json'=>$pipeline,'referral_enabled'=>0,'referral_reward_enabled'=>0,'referral_reward_amount'=>0,'referral_currency'=>'INR','referral_qualification_days'=>90,'created_at'=>$now,'updated_at'=>$now));$row=$this->fetchOne("SELECT * FROM hrms_rec_v2_settings WHERE brand_id=? LIMIT 1",array($brandId));}
        $row['default_pipeline']=$this->decodeJson((string)($row['default_pipeline_json']??''),RecruitmentStageService::canonicalStages());$row['assessments']=$this->assessments($brandId);$row['application_forms']=$this->applicationForms($brandId);return $row;
    }

    public function saveSettings($brandId,array $data): array
    {
        $current=$this->settings($brandId);$update=array('careers_enabled'=>!empty($data['careers_enabled'])?1:0,'careers_title'=>trim((string)($data['careers_title']??$current['careers_title'])),'careers_subtitle'=>$this->nullIfEmpty($data['careers_subtitle']??''),'referral_enabled'=>!empty($data['referral_enabled'])?1:0,'referral_reward_enabled'=>!empty($data['referral_reward_enabled'])?1:0,'referral_reward_amount'=>max(0,(float)($data['referral_reward_amount']??0)),'referral_currency'=>strtoupper(substr(trim((string)($data['referral_currency']??'INR')),0,8)),'referral_qualification_days'=>max(0,(int)($data['referral_qualification_days']??90)),'updated_at'=>$this->now());$this->updateRows('hrms_rec_v2_settings',$update,array('brand_id'=>$brandId));return $this->settings($brandId);
    }

    public function assessments($brandId): array
    {
        if(!$this->tableExists('hrms_rec_v2_assessments')){return array();}return $this->fetchAll("SELECT * FROM hrms_rec_v2_assessments WHERE brand_id=? AND is_active=1 ORDER BY name",array($brandId));
    }

    public function saveAssessment($brandId,array $data): array
    {
        $name=trim((string)($data['name']??''));if($name===''){throw new \InvalidArgumentException('Interview kit name is required.');}$type=$this->allowed((string)($data['assessment_type']??'interviewer'),array('interviewer','recruiter','candidate'),'interviewer');$questions=$data['questions']??array();if(!is_array($questions)){$questions=array();}$clean=array();foreach($questions as $q){$label=trim((string)($q['label']??$q));if($label!==''){$clean[]=array('label'=>$label,'type'=>'rating','required'=>1);}}if(empty($clean)){$clean=array(array('label'=>'Role fit','type'=>'rating','required'=>1),array('label'=>'Communication','type'=>'rating','required'=>1));}$now=$this->now();$id=(int)($data['id']??0);$row=array('name'=>$name,'assessment_type'=>$type,'schema_json'=>json_encode(array('questions'=>$clean)),'updated_at'=>$now);
        if($id>0){$this->updateRows('hrms_rec_v2_assessments',$row,array('brand_id'=>$brandId,'id'=>$id));}else{$id=$this->insertRow('hrms_rec_v2_assessments',array_merge($row,array('brand_id'=>$brandId,'job_id'=>null,'is_active'=>1,'created_at'=>$now)));}return $this->fetchOne("SELECT * FROM hrms_rec_v2_assessments WHERE brand_id=? AND id=? LIMIT 1",array($brandId,$id));
    }

    public function applicationForms($brandId): array
    {
        if(!$this->tableExists('hrms_rec_v2_application_forms')){return array();}return $this->fetchAll("SELECT * FROM hrms_rec_v2_application_forms WHERE brand_id=? AND is_active=1 ORDER BY is_default DESC,name",array($brandId));
    }

    public function saveApplicationForm($brandId,array $data): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if ($brandId === '') { throw new \InvalidArgumentException('Invalid HRMS company.'); }
        $name=trim((string)($data['name']??''));if($name===''){throw new \InvalidArgumentException('Application form name is required.');}$fields=$data['fields']??array();if(!is_array($fields)){$fields=array();}$clean=array();foreach($fields as $f){$label=trim((string)($f['label']??$f));if($label!==''){$clean[]=array('label'=>$label,'type'=>$this->allowed((string)($f['type']??'text'),array('text','textarea','number','yes_no','select'),'text'),'required'=>!empty($f['required'])?1:0);}}
        $now=$this->now();$default=!empty($data['is_default'])?1:0;
        if($default && !$this->executeStatement('UPDATE hrms_rec_v2_application_forms SET is_default=0 WHERE brand_id=?',array($brandId))){throw new \RuntimeException('Unable to update the default application form.');}
        $id=(int)($data['id']??0);$row=array('name'=>$name,'schema_json'=>json_encode(array('fields'=>$clean)),'is_default'=>$default,'is_active'=>1,'updated_at'=>$now);if($id>0){$this->updateRows('hrms_rec_v2_application_forms',$row,array('brand_id'=>$brandId,'id'=>$id));}else{$id=$this->insertRow('hrms_rec_v2_application_forms',array_merge($row,array('brand_id'=>$brandId,'created_at'=>$now)));}return $this->fetchOne("SELECT * FROM hrms_rec_v2_application_forms WHERE brand_id=? AND id=? LIMIT 1",array($brandId,$id));
    }

    /* ---------------------------------------------------------------------
     * Employee careers + public careers / referral attribution
     * ------------------------------------------------------------------- */
    public function employeeCareers($brandId,int $userId): array
    {
        $settings=$this->settings($brandId);$jobs=$this->publicJobs($brandId,true);$referrals=array();if($this->tableExists('hrms_rec_v2_referrals')){$referrals=$this->fetchAll("SELECT r.*,c.full_name,j.title job_title,a.stage_key,a.status application_status,rw.reward_amount,rw.currency reward_currency,rw.eligible_on,rw.status reward_status,rw.paid_at FROM hrms_rec_v2_referrals r JOIN hrms_rec_v2_candidates c ON c.id=r.candidate_id AND c.brand_id=r.brand_id JOIN hrms_rec_v2_jobs j ON j.id=r.job_id AND j.brand_id=r.brand_id JOIN hrms_rec_v2_applications a ON a.id=r.application_id AND a.brand_id=r.brand_id LEFT JOIN hrms_rec_v2_referral_rewards rw ON rw.referral_id=r.id AND rw.brand_id=r.brand_id WHERE r.brand_id=? AND r.referrer_user_id=? ORDER BY r.updated_at DESC",array($brandId,$userId));}return array('settings'=>$settings,'jobs'=>$jobs,'referrals'=>$referrals);
    }

    public function createReferralLink($brandId,int $userId,int $jobId=0): array
    {
        $this->assertActiveRecruitmentUser($brandId,$userId);
        $policy=$this->settings($brandId);
        if(empty($policy['referral_enabled'])){throw new \InvalidArgumentException('The employee referral program is disabled.');}
        $this->assertReady();if(!$this->tableExists('hrms_rec_v2_referral_links')){throw new \RuntimeException('Referral link table is not installed.');}if($jobId>0){$job=$this->jobById($brandId,$jobId);if(empty($job)||(string)$job['status']!=='open'){throw new \InvalidArgumentException('Choose an open job.');}}
        $existing=$this->fetchOne("SELECT * FROM hrms_rec_v2_referral_links WHERE brand_id=? AND referrer_user_id=? AND ".($jobId>0?"job_id=?":"job_id IS NULL")." AND is_active=1 ORDER BY id DESC LIMIT 1",$jobId>0?array($brandId,$userId,$jobId):array($brandId,$userId));if(!empty($existing)){return $existing;}$now=$this->now();$token=bin2hex(random_bytes(24));$id=$this->insertRow('hrms_rec_v2_referral_links',array('brand_id'=>$brandId,'referrer_user_id'=>$userId,'job_id'=>$jobId>0?$jobId:null,'token'=>$token,'is_active'=>1,'click_count'=>0,'created_at'=>$now,'updated_at'=>$now));if($id<=0){throw new \RuntimeException('Referral link could not be created.');}return $this->fetchOne("SELECT * FROM hrms_rec_v2_referral_links WHERE id=? AND brand_id=? LIMIT 1",array($id,$brandId));
    }

    public function resolveReferralLink($brandId,string $token,int $jobId=0): array
    {
        $token=trim($token);if($token===''||!$this->tableExists('hrms_rec_v2_referral_links')){return array();}$link=$this->fetchOne("SELECT * FROM hrms_rec_v2_referral_links WHERE brand_id=? AND token=? AND is_active=1 LIMIT 1",array($brandId,$token));if(empty($link)){return array();}$linkedJob=(int)($link['job_id']??0);if($linkedJob>0&&$jobId>0&&$linkedJob!==$jobId){return array();}return $link;
    }

    public function registerReferral($brandId,int $applicationId,array $link): void
    {
        if(empty($link)||!$this->tableExists('hrms_rec_v2_referrals')){return;}$app=$this->fetchOne("SELECT candidate_id,job_id FROM hrms_rec_v2_applications WHERE brand_id=? AND id=? LIMIT 1",array($brandId,$applicationId));if(empty($app)){return;}$existing=$this->fetchOne("SELECT id FROM hrms_rec_v2_referrals WHERE brand_id=? AND application_id=? LIMIT 1",array($brandId,$applicationId));if(!empty($existing)){return;}$now=$this->now();$referralId=$this->insertRow('hrms_rec_v2_referrals',array('brand_id'=>$brandId,'application_id'=>$applicationId,'candidate_id'=>(int)$app['candidate_id'],'job_id'=>(int)$app['job_id'],'referrer_user_id'=>(int)$link['referrer_user_id'],'referral_link_id'=>(int)$link['id'],'status'=>'in_recruitment','attributed_at'=>$now,'created_at'=>$now,'updated_at'=>$now));if($referralId<=0){return;}$settings=$this->settings($brandId);if((int)($settings['referral_reward_enabled']??0)!==1){return;}$snapshot=json_encode(array('amount'=>(float)$settings['referral_reward_amount'],'currency'=>(string)$settings['referral_currency'],'qualification_days'=>(int)$settings['referral_qualification_days'],'captured_at'=>$now));$this->insertRow('hrms_rec_v2_referral_rewards',array('brand_id'=>$brandId,'referral_id'=>$referralId,'reward_amount'=>(float)$settings['referral_reward_amount'],'currency'=>(string)$settings['referral_currency'],'qualification_days'=>(int)$settings['referral_qualification_days'],'status'=>'waiting','policy_snapshot_json'=>$snapshot,'created_at'=>$now,'updated_at'=>$now));
    }

    public function publicCareersByToken(string $token): array
    {
        if(!$this->tableExists('hrms_rec_v2_settings')){return array();}return $this->fetchOne("SELECT * FROM hrms_rec_v2_settings WHERE careers_token=? AND careers_enabled=1 LIMIT 1",array($token));
    }
    public function publicJobs($brandId,bool $internal=false): array
    {
        $channel=$internal?'j.publish_internal=1':'j.publish_public=1';
        return $this->fetchAll("SELECT j.id,j.job_no,j.title,j.location_text,j.employment_type,j.work_mode,j.experience_min_years,j.experience_max_years,j.summary,j.public_token,j.published_at,j.publish_referrals,d.department_name FROM hrms_rec_v2_jobs j LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id WHERE j.brand_id=? AND j.status='open' AND ".$channel." AND j.public_token IS NOT NULL ORDER BY j.published_at DESC",array($brandId));
    }
    public function publicJobByToken(string $token): array
    {
        return $this->fetchOne("SELECT j.*,d.department_name,des.designation_name,b.branch_name,s.careers_token FROM hrms_rec_v2_jobs j LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id LEFT JOIN hrms_designations des ON des.id=j.designation_id AND des.brand_id=j.brand_id LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id=j.branch_id AND b.brand_id=j.brand_id JOIN hrms_rec_v2_settings s ON s.brand_id=j.brand_id WHERE j.public_token=? AND j.status='open' AND j.publish_public=1 AND s.careers_enabled=1 LIMIT 1",array($token));
    }

    /**
     * Install the isolated Recruitment V2 schema in-place.
     * Uses CREATE TABLE IF NOT EXISTS only; legacy Recruitment tables are never touched.
     */
    public function installSchema($brandId): array
    {
        $status=$this->schemaStatus();
        if(!empty($status['ready'])){
            $this->settings($brandId);
            return $status;
        }

        $candidates=array(
            (defined('APPPATH')?APPPATH:'').'Databases/hrms_recruitment_v2_schema.sql',
            dirname(__DIR__,3).'/Databases/hrms_recruitment_v2_schema.sql',
            dirname(__DIR__,4).'/Databases/hrms_recruitment_v2_schema.sql'
        );
        $path='';
        foreach($candidates as $candidate){
            if($candidate!=='' && is_file($candidate)){ $path=$candidate; break; }
        }
        if($path===''){
            throw new \RuntimeException('Recruitment schema file is missing from the deployment package.');
        }

        $upgrade=dirname($path).'/hrms_recruitment_v2_upgrade.sql';
        if(!is_file($upgrade)){throw new \RuntimeException('Recruitment upgrade file is missing from the deployment package.');}
        $sql=(string)file_get_contents($path)."\n".(string)file_get_contents($upgrade);
        if(trim($sql)===''){
            throw new \RuntimeException('Recruitment schema file is empty.');
        }

        // Strip line comments before splitting. The shipped schema contains no procedures/triggers.
        $clean=preg_replace('/^\s*--.*$/m','',$sql);
        $statements=preg_split('/;\s*(?:\r?\n|$)/',$clean);
        foreach($statements as $statement){
            $statement=trim((string)$statement);
            if($statement===''){ continue; }
            if(!$this->db->query($statement)){
                throw new \RuntimeException('Recruitment schema installation failed: '.$this->db->error);
            }
        }

        $status=$this->schemaStatus();
        if(empty($status['ready'])){
            throw new \RuntimeException('Recruitment schema installation is incomplete. Missing: '.implode(', ',$status['missing_tables']));
        }
        $this->settings($brandId);
        return $status;
    }

    /* ---------------------------------------------------------------------
     * Internal helpers
     * ------------------------------------------------------------------- */
    private function interviewsForApplication($brandId,int $applicationId): array
    {
        if(!$this->tableExists('hrms_rec_v2_interviews')){return array();}$rows=$this->fetchAll("SELECT i.*,a.name assessment_name,a.schema_json assessment_schema_json FROM hrms_rec_v2_interviews i LEFT JOIN hrms_rec_v2_assessments a ON a.id=i.assessment_id AND a.brand_id=i.brand_id WHERE i.brand_id=? AND i.application_id=? ORDER BY i.scheduled_start DESC",array($brandId,$applicationId));foreach($rows as &$row){$row['panel']=$this->fetchAll("SELECT p.*,u.display_name user_name,COALESCE(u.work_email,u.personal_email) user_email FROM hrms_rec_v2_interview_panel p LEFT JOIN hrms_users u ON u.id=p.user_id AND u.brand_id=p.brand_id WHERE p.brand_id=? AND p.interview_id=? ORDER BY p.id",array($brandId,(int)$row['id']));}unset($row);return $rows;
    }

    private function moveApplicationInternal($brandId,int $applicationId,string $toStage,int $userId,string $note=''): array
    {
        $app=$this->fetchOne("SELECT * FROM hrms_rec_v2_applications WHERE brand_id=? AND id=? LIMIT 1",array($brandId,$applicationId));if(empty($app)){throw new \InvalidArgumentException('Application not found.');}$from=(string)$app['stage_key'];$now=$this->now();$this->updateRows('hrms_rec_v2_applications',array('stage_key'=>$toStage,'last_stage_at'=>$now,'updated_at'=>$now),array('brand_id'=>$brandId,'id'=>$applicationId));$this->insertRow('hrms_rec_v2_application_stage_history',array('brand_id'=>$brandId,'application_id'=>$applicationId,'from_stage_key'=>$from,'to_stage_key'=>$toStage,'note'=>$this->nullIfEmpty($note),'actor_user_id'=>$userId>0?$userId:null,'created_at'=>$now));if($toStage==='joining'){$this->ensureOnboardingCase($brandId,$applicationId,$now);} $this->activity($brandId,'application',$applicationId,'stage_changed','Moved to '.RecruitmentStageService::humanStatus($toStage),$note,$userId);return $this->applicationDetail($brandId,$applicationId);
    }

    private function closeApplication($brandId,int $applicationId,int $userId,string $reason): void
    {
        $app=$this->fetchOne("SELECT stage_key FROM hrms_rec_v2_applications WHERE brand_id=? AND id=? LIMIT 1",array($brandId,$applicationId));if(empty($app)){return;}$now=$this->now();$this->updateRows('hrms_rec_v2_applications',array('stage_key'=>'closed','status'=>'closed','closed_at'=>$now,'closed_reason'=>$reason,'last_stage_at'=>$now,'updated_at'=>$now),array('brand_id'=>$brandId,'id'=>$applicationId));$this->insertRow('hrms_rec_v2_application_stage_history',array('brand_id'=>$brandId,'application_id'=>$applicationId,'from_stage_key'=>(string)$app['stage_key'],'to_stage_key'=>'closed','note'=>$reason,'actor_user_id'=>$userId,'created_at'=>$now));$this->activity($brandId,'application',$applicationId,'closed','Application closed',$reason,$userId);
    }

    private function ensureOnboardingCase($brandId,int $applicationId,string $now,int $offerId=0,$joiningDate=null): void
    {
        $existing=$this->fetchOne("SELECT id FROM hrms_rec_v2_onboarding_cases WHERE brand_id=? AND application_id=? LIMIT 1",array($brandId,$applicationId));if(!empty($existing)){if($offerId>0||$joiningDate){$update=array('updated_at'=>$now);if($offerId>0){$update['offer_id']=$offerId;}if($joiningDate){$update['joining_date']=$joiningDate;}$this->updateRows('hrms_rec_v2_onboarding_cases',$update,array('brand_id'=>$brandId,'id'=>(int)$existing['id']));$this->syncOnboardingCase($brandId,(int)$existing['id']);}return;}
        $app=$this->fetchOne("SELECT candidate_id,job_id FROM hrms_rec_v2_applications WHERE brand_id=? AND id=? LIMIT 1",array($brandId,$applicationId));if(empty($app)){return;}$caseId=$this->insertRow('hrms_rec_v2_onboarding_cases',array('brand_id'=>$brandId,'application_id'=>$applicationId,'candidate_id'=>(int)$app['candidate_id'],'job_id'=>(int)$app['job_id'],'offer_id'=>$offerId>0?$offerId:null,'joining_date'=>$this->dateOrNull($joiningDate),'status'=>'joining','documents_required'=>0,'documents_complete'=>0,'tasks_required'=>0,'tasks_complete'=>0,'identity_status'=>'pending','created_at'=>$now,'updated_at'=>$now));if($caseId<=0){return;}
        $defaults=array(array('hr','Confirm joining date'),array('hr','Collect statutory / payroll information'),array('manager','Confirm reporting manager and first-day plan'),array('it','Prepare system access'),array('it','Prepare device / asset requirement'),array('payroll','Confirm payroll setup'));foreach($defaults as $task){$this->insertRow('hrms_rec_v2_onboarding_tasks',array('brand_id'=>$brandId,'onboarding_case_id'=>$caseId,'task_group'=>$task[0],'title'=>$task[1],'status'=>'pending','created_at'=>$now,'updated_at'=>$now));}$this->syncOnboardingCase($brandId,$caseId);
    }

    private function syncOnboardingCase($brandId,int $caseId): void
    {
        $counts=$this->fetchOne("SELECT COUNT(*) total,SUM(CASE WHEN status='complete' THEN 1 ELSE 0 END) complete FROM hrms_rec_v2_onboarding_tasks WHERE brand_id=? AND onboarding_case_id=?",array($brandId,$caseId));$case=$this->fetchOne("SELECT identity_status,joining_date,status FROM hrms_rec_v2_onboarding_cases WHERE brand_id=? AND id=? LIMIT 1",array($brandId,$caseId));if(empty($case)){return;}$total=(int)($counts['total']??0);$complete=(int)($counts['complete']??0);$ready=$total>0&&$complete>=$total&&(string)$case['identity_status']==='verified'&&!empty($case['joining_date']);$status=(string)$case['status']==='completed'?'completed':($ready?'ready':'joining');$this->updateRows('hrms_rec_v2_onboarding_cases',array('tasks_required'=>$total,'tasks_complete'=>$complete,'status'=>$status,'updated_at'=>$this->now()),array('brand_id'=>$brandId,'id'=>$caseId));
    }

    private function readinessPercent(array $case): int
    {
        $taskTotal=max(1,(int)($case['tasks_required']??0));$taskDone=(int)($case['tasks_complete']??0);$taskScore=min(70,(int)round(($taskDone/$taskTotal)*70));$identity=(string)($case['identity_status']??'pending')==='verified'?20:0;$joining=!empty($case['joining_date'])?10:0;return min(100,$taskScore+$identity+$joining);
    }

    private function queueCommunication($brandId,int $applicationId,string $type,string $recipientType,string $recipient,string $subject,array $metadata=array()): void
    {
        if(!$this->tableExists('hrms_rec_v2_communication_events')){return;}$now=$this->now();$this->insertRow('hrms_rec_v2_communication_events',array('brand_id'=>$brandId,'application_id'=>$applicationId>0?$applicationId:null,'event_type'=>$type,'recipient_type'=>$recipientType,'recipient'=>$this->nullIfEmpty($recipient),'subject'=>$this->nullIfEmpty($subject),'status'=>'queued','metadata_json'=>json_encode($metadata),'created_at'=>$now,'updated_at'=>$now));
    }

    private function jobStagesFromInput(array $data): array
    {
        $requested=$data['stages']??array();if(!is_array($requested)||empty($requested)){return RecruitmentStageService::canonicalStages();}$canonical=array();foreach(RecruitmentStageService::canonicalStages() as $s){$canonical[$s['key']]=$s;}$out=array();foreach($requested as $item){$key=is_array($item)?(string)($item['key']??''):(string)$item;if(isset($canonical[$key])){$s=$canonical[$key];if(is_array($item)&&isset($item['label'])&&trim((string)$item['label'])!==''){$s['label']=trim((string)$item['label']);}$out[]=$s;}}$required=array('new','review','interview','decision','offer','joining');$keys=array_column($out,'key');foreach($required as $key){if(!in_array($key,$keys,true)){$out[]=$canonical[$key];}}usort($out,function($a,$b){return (int)$a['sort']<=> (int)$b['sort'];});return $out;
    }

    private function activity($brandId,string $type,int $id,string $action,string $title,string $description,int $actor): void
    {
        if(!$this->tableExists('hrms_rec_v2_activity_log')){return;}$this->insertRow('hrms_rec_v2_activity_log',array('brand_id'=>$brandId,'entity_type'=>$type,'entity_id'=>$id,'action_key'=>$action,'title'=>$title,'description'=>$this->nullIfEmpty($description),'actor_user_id'=>$actor>0?$actor:null,'created_at'=>$this->now()));
    }

    private function assertActiveRecruitmentUser($brandId,int $userId): void
    {
        $user=$this->fetchOne("SELECT id FROM hrms_users WHERE brand_id=? AND id=? AND status='active'",array($brandId,$userId));
        if(empty($user)){throw new \InvalidArgumentException('Choose an active employee from the current company.');}
    }
    private function countValue(string $sql,array $params): int {$r=$this->fetchOne($sql,$params);return (int)($r['total']??0);}
    private function tableExists(string $table): bool {$r=$this->fetchOne("SELECT COUNT(*) total FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?",array($table));return (int)($r['total']??0)>0;}
    private function assertReady(): void {$s=$this->schemaStatus();if(!$s['ready']){throw new \RuntimeException('Recruitment V2 schema is not installed. Missing: '.implode(', ',$s['missing_tables']));}}
    private function positiveIntOrNull($v){$v=(int)$v;return $v>0?$v:null;}
    private function decimalOrNull($v){if($v===null||$v===''){return null;}return (float)$v;}
    private function scoreOrNull($v){if($v===null||$v===''){return null;}$n=(float)$v;if($n<0||$n>5){throw new \InvalidArgumentException('Score must be between 0 and 5.');}return $n;}
    private function dateOrNull($v){$v=trim((string)$v);if($v===''||!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/',$v,$m)||!checkdate((int)$m[2],(int)$m[3],(int)$m[1])){return null;}return $v;}
    private function dateTimeOrThrow($v): string {$d=$this->dateTimeOrNull($v);if($d===null){throw new \InvalidArgumentException('Valid date and time is required.');}return $d;}
    private function dateTimeOrNull($v){$v=trim((string)$v);if($v===''){return null;}$v=str_replace('T',' ',$v);if(preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/',$v)){$v.=':00';}if(!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/',$v)){return null;}return $v;}
    private function allowed(string $v,array $allowed,string $fallback): string {$v=strtolower(trim($v));return in_array($v,$allowed,true)?$v:$fallback;}
    private function decodeJson(string $v,$fallback){$d=json_decode($v,true);return is_array($d)?$d:$fallback;}
    private function jsonOrNull($v){if($v===null||$v===''){return null;}return json_encode(is_array($v)?$v:array('value'=>$v));}
}
