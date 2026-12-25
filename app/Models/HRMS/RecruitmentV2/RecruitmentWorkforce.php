<?php
namespace App\Models\HRMS\RecruitmentV2;

/** Recruitment reads workforce authority. It never creates positions or seats. */
trait RecruitmentWorkforce
{
    private function recruitmentColumnExists(string $table, string $column): bool
    {
        return $this->countValue('SELECT COUNT(*) total FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?', array($table,$column)) > 0;
    }

    public function recruitmentPositions($brandId): array
    {
        foreach (array('hrms_positions','hrms_org_units','hrms_position_seats','hrms_employee_position_assignments') as $table) {
            if (!$this->tableExists($table)) { return array(); }
        }
        return $this->fetchAll("SELECT p.id,p.position_name name,p.position_code,p.approved_headcount,p.designation_id,p.branch_id,
                ou.legacy_department_id department_id,ou.name org_unit_name
            FROM hrms_positions p JOIN hrms_org_units ou ON ou.id=p.org_unit_id AND ou.brand_id=p.brand_id
            WHERE p.brand_id=? AND p.status='active' AND ou.status='active'
              AND (p.effective_from IS NULL OR p.effective_from<=CURRENT_DATE()) AND (p.effective_to IS NULL OR p.effective_to>=CURRENT_DATE())
              AND (ou.effective_from IS NULL OR ou.effective_from<=CURRENT_DATE()) AND (ou.effective_to IS NULL OR ou.effective_to>=CURRENT_DATE())
            ORDER BY p.position_name,p.id", array($brandId));
    }

    private function recruitmentPosition($brandId, int $positionId): array
    {
        foreach ($this->recruitmentPositions($brandId) as $position) {
            if ((int)$position['id'] === $positionId) { return $position; }
        }
        throw new \InvalidArgumentException('Choose an active, effective Employee Master position in this company.');
    }

    public function workforceContext($brandId, int $requestId): array
    {
        $request=$this->fetchOne('SELECT * FROM hrms_rec_v2_hiring_requests WHERE brand_id=? AND id=?',array($brandId,$requestId));
        $result=array('authority'=>'positions','plan_found'=>false,'within_plan'=>false,'planned_headcount'=>0,'active_headcount'=>0,'committed_hiring'=>0,'available_capacity'=>0,'requested_vacancies'=>(int)($request['vacancies']??0),'excess_vacancies'=>(int)($request['vacancies']??0),'message'=>'Select an approved Employee Master position before submitting this request.');
        if (empty($request['position_id'])) { return $result; }
        try { $position=$this->recruitmentPosition($brandId,(int)$request['position_id']); }
        catch (\InvalidArgumentException $e) { $result['message']=$e->getMessage();return $result; }
        $positionId=(int)$position['id'];
        $active=$this->countValue("SELECT COUNT(DISTINCT employee_id) total FROM hrms_employee_position_assignments WHERE brand_id=? AND position_id=? AND status='active' AND is_primary=1",array($brandId,$positionId));
        $vacantSql="SELECT COUNT(*) total FROM hrms_position_seats s WHERE s.brand_id=? AND s.position_id=? AND s.control_status='active'
            AND (s.effective_from IS NULL OR s.effective_from<=CURRENT_DATE()) AND (s.effective_to IS NULL OR s.effective_to>=CURRENT_DATE())
            AND NOT EXISTS (SELECT 1 FROM hrms_employee_position_assignments a WHERE a.brand_id=s.brand_id AND a.seat_id=s.id AND a.status='active' AND a.is_primary=1)";
        // Retained legacy offers may still own real reservations. Read, never mutate them.
        if ($this->recruitmentColumnExists('hrms_recruitment_offers','offered_seat_id')) {
            $vacantSql.=" AND NOT EXISTS (SELECT 1 FROM hrms_recruitment_offers o WHERE o.brand_id=s.brand_id AND o.offered_seat_id=s.id AND o.offer_status IN ('draft','sent','accepted'))";
        }
        $vacant=$this->countValue($vacantSql,array($brandId,$positionId));
        $committed=0;
        $requests=$this->fetchAll("SELECT r.id,r.vacancies,r.status,j.id job_id,j.status job_status FROM hrms_rec_v2_hiring_requests r LEFT JOIN hrms_rec_v2_jobs j ON j.hiring_request_id=r.id AND j.brand_id=r.brand_id WHERE r.brand_id=? AND r.position_id=? AND r.id<>? AND r.status IN ('approved','converted_to_job')",array($brandId,$positionId,$requestId));
        foreach ($requests as $claim) {
            $hired=empty($claim['job_id'])?0:$this->countValue("SELECT COUNT(*) total FROM hrms_rec_v2_applications WHERE brand_id=? AND job_id=? AND status='hired'",array($brandId,(int)$claim['job_id']));
            if (($claim['job_status']??'')==='closed') {
                $committed+=$this->countValue("SELECT COUNT(*) total FROM hrms_rec_v2_onboarding_cases WHERE brand_id=? AND job_id=? AND status IN ('joining','ready')",array($brandId,(int)$claim['job_id']));
            } else { $committed+=max(0,(int)$claim['vacancies']-$hired); }
        }
        $available=max(0,min($vacant,max(0,(int)$position['approved_headcount']-$active))-$committed);
        $excess=max(0,(int)$request['vacancies']-$available);
        return array_merge($result,array('plan_found'=>true,'position_id'=>$positionId,'position_name'=>$position['name'],'planned_headcount'=>(int)$position['approved_headcount'],'active_headcount'=>$active,'vacant_seats'=>$vacant,'committed_hiring'=>$committed,'available_capacity'=>$available,'excess_vacancies'=>$excess,'within_plan'=>$excess===0,
            'message'=>$excess===0?'This request fits the approved position and its available vacant seats.':'Not enough approved vacant seats. Ask the Employee Master workforce owner to release or approve capacity before proceeding. Recruitment cannot create extra headcount.'));
    }

    private function hiringInput($brandId, array $data, bool $submitting=false): array
    {
        $title=trim((string)($data['title']??''));
        if ($title==='' || strlen($title)>180) { throw new \InvalidArgumentException('Enter a position title of at most 180 characters.'); }
        $vacancies=filter_var($data['vacancies']??1,FILTER_VALIDATE_INT,array('options'=>array('min_range'=>1,'max_range'=>10000)));
        if ($vacancies===false) { throw new \InvalidArgumentException('Vacancies must be a positive whole number.'); }
        $positionId=(int)($data['position_id']??0);$position=array();
        if ($positionId>0) { $position=$this->recruitmentPosition($brandId,$positionId); }
        if ($submitting && !$position) { throw new \InvalidArgumentException('Select an approved Employee Master position before submitting.'); }
        $type=(string)($data['request_type']??'new');
        if (!in_array($type,array('new','replacement'),true)) { throw new \InvalidArgumentException('Choose a valid request type.'); }
        $replacement=$type==='replacement'?(int)($data['replacement_for_user_id']??0):0;
        if ($replacement>0 && !$this->fetchOne('SELECT id FROM hrms_users WHERE brand_id=? AND id=?',array($brandId,$replacement))) { throw new \InvalidArgumentException('Replacement employee must belong to this company.'); }
        if ($submitting && $type==='replacement' && $replacement<=0) { throw new \InvalidArgumentException('Choose the employee being replaced.'); }
        $manager=(int)($data['hiring_manager_user_id']??0);
        if ($manager>0) { $this->assertActiveRecruitmentUser($brandId,$manager); }
        $required=$this->dateOrNull($data['required_by']??null);
        if (!empty($data['required_by']) && !$required) { throw new \InvalidArgumentException('Enter a valid required-by date.'); }
        $reason=trim((string)($data['reason']??''));
        if ($submitting && (!$required || $reason==='')) { throw new \InvalidArgumentException('Required-by date and business reason are needed before submitting.'); }
        $factorBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($position['branch_id'] ?? null);
        if (!empty($position['branch_id']) && $factorBranch === '') { throw new \InvalidArgumentException('The position has an invalid Factor branch.'); }
        return array('title'=>$title,'position_id'=>$positionId?:null,'department_id'=>$this->positiveIntOrNull($position['department_id']??null),'designation_id'=>$this->positiveIntOrNull($position['designation_id']??null),'branch_id'=>$factorBranch?:null,'vacancies'=>$vacancies,'request_type'=>$type,'replacement_for_user_id'=>$replacement?:null,'hiring_manager_user_id'=>$manager?:null,'required_by'=>$required,'reason'=>$reason?:null);
    }

    public function updateHiringRequest($brandId, int $requestId, int $userId, array $data): array
    {
        $this->db->begin_transaction();
        try {
            $row=$this->fetchOne('SELECT * FROM hrms_rec_v2_hiring_requests WHERE brand_id=? AND id=? FOR UPDATE',array($brandId,$requestId));
            if (!$row || !in_array($row['status'],array('draft','returned'),true)) { throw new \InvalidArgumentException('Only draft or returned requests can be edited.'); }
            $values=$this->hiringInput($brandId,array_merge($row,$data));$values['updated_at']=$this->now();
            $this->updateRows('hrms_rec_v2_hiring_requests',$values,array('brand_id'=>$brandId,'id'=>$requestId));
            $this->activity($brandId,'hiring_request',$requestId,'updated','Hiring request updated',(string)$values['title'],$userId);
            $this->db->commit();return $this->hiringRequestById($brandId,$requestId);
        } catch (\Throwable $e) { $this->db->rollback();throw $e; }
    }

    private function assertHiringCapacity($brandId, int $requestId): void
    {
        $context=$this->workforceContext($brandId,$requestId);
        if (empty($context['plan_found']) || empty($context['within_plan'])) { throw new \InvalidArgumentException($context['message']); }
    }

    private function recruitmentJobInput($brandId, array $data, bool $publishing=false): array
    {
        $title=trim((string)($data['title']??''));
        if ($title==='' || strlen($title)>180) { throw new \InvalidArgumentException('Enter a job title of at most 180 characters.'); }
        $values=array('title'=>$title);
        foreach (array('summary','responsibilities','requirements','preferred_qualifications','benefits','location_text') as $field) {
            $values[$field]=$this->nullIfEmpty($data[$field]??'');
        }
        foreach (array('recruiter_user_id','hiring_manager_user_id') as $field) {
            $values[$field]=$this->positiveIntOrNull($data[$field]??null);
            if ($values[$field]) { $this->assertActiveRecruitmentUser($brandId,$values[$field]); }
        }
        $values['employment_type']=$this->allowed((string)($data['employment_type']??'full_time'),array('full_time','part_time','contract','internship','temporary'),'full_time');
        $values['work_mode']=$this->allowed((string)($data['work_mode']??'onsite'),array('onsite','hybrid','remote'),'onsite');
        foreach (array('experience_min_years','experience_max_years') as $field) {
            $raw=$data[$field]??null;
            if ($raw!==null && $raw!=='' && (!is_numeric($raw) || (float)$raw<0 || (float)$raw>80)) { throw new \InvalidArgumentException('Experience must be between 0 and 80 years.'); }
            $values[$field]=$this->decimalOrNull($raw);
        }
        if ($values['experience_max_years']!==null && $values['experience_min_years']!==null && $values['experience_max_years']<$values['experience_min_years']) { throw new \InvalidArgumentException('Maximum experience must not be less than minimum experience.'); }
        $values['target_hire_date']=$this->dateOrNull($data['target_hire_date']??null);
        if (!empty($data['target_hire_date']) && !$values['target_hire_date']) { throw new \InvalidArgumentException('Enter a valid target hire date.'); }
        $formId=(int)($data['application_form_id']??0);
        if ($formId>0 && !$this->fetchOne('SELECT id FROM hrms_rec_v2_application_forms WHERE brand_id=? AND id=? AND is_active=1',array($brandId,$formId))) { throw new \InvalidArgumentException('Choose an active application form in this company.'); }
        $values['application_form_id']=$formId?:null;
        foreach (array('publish_public','publish_internal','publish_referrals') as $field) { $values[$field]=!empty($data[$field])?1:0; }
        if ($publishing) {
            if (!$values['publish_public'] && !$values['publish_internal']) { throw new \InvalidArgumentException('Select at least one publishing channel.'); }
            if ($values['publish_referrals'] && !$values['publish_public']) { throw new \InvalidArgumentException('Employee referral links require the public job channel.'); }
            foreach (array('summary','responsibilities','requirements','location_text','recruiter_user_id','hiring_manager_user_id','target_hire_date') as $field) {
                if (empty($values[$field])) { throw new \InvalidArgumentException('Complete role details, responsibilities, requirements, location, owners and target hire date before publishing.'); }
            }
        }
        return $values;
    }

    public function updateJobDraft($brandId, int $jobId, int $userId, array $data): array
    {
        $this->db->begin_transaction();
        try {
            $job=$this->fetchOne('SELECT * FROM hrms_rec_v2_jobs WHERE brand_id=? AND id=? FOR UPDATE',array($brandId,$jobId));
            if (!$job || !in_array($job['status'],array('draft','paused'),true)) { throw new \InvalidArgumentException('Only draft or paused jobs can be edited.'); }
            $values=$this->recruitmentJobInput($brandId,array_merge($job,$data));$values['updated_at']=$this->now();
            $this->updateRows('hrms_rec_v2_jobs',$values,array('brand_id'=>$brandId,'id'=>$jobId));
            $this->activity($brandId,'job',$jobId,'updated','Job preparation saved',(string)$values['title'],$userId);
            $this->db->commit();return $this->jobById($brandId,$jobId);
        } catch (\Throwable $e) { $this->db->rollback();throw $e; }
    }
}
