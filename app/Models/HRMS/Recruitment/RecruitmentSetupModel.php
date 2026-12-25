<?php

namespace App\Models\HRMS\Recruitment;

use App\Services\HRMS\Support\RichTextSanitizer;
use App\Services\HRMS\Recruitment\OfferTemplateRenderer;
use App\Services\HRMS\Recruitment\OnboardingAcknowledgementTemplateRenderer;
use App\Services\HRMS\Recruitment\RecruitmentTemplateFieldRegistry;

/**
 * Recruitment Setup persistence.
 * Owns reusable Recruitment configuration; business workflows remain in services.
 * PHP 7.4 compatible.
 */
class RecruitmentSetupModel extends RecruitmentBaseModel
{
    public function overview($brandId): array
    {
        $warnings = array();
        $data = array();

        $data['careers'] = $this->safeOverviewSection(
            'careers',
            function () use ($brandId) { return $this->careersSettings($brandId); },
            array(
                'enabled' => false,
                'public_token' => '',
                'headline' => 'Build your career with us',
                'intro' => '',
                'company_name' => '',
                'contact_email' => '',
                'show_department' => true,
                'show_location' => true,
                'show_salary' => false,
            ),
            $warnings
        );
        $data['workflows'] = $this->safeOverviewSection(
            'workflow templates',
            function () use ($brandId) { return $this->workflowTemplates($brandId); },
            array(),
            $warnings
        );
        $data['interview_kits'] = $this->safeOverviewSection(
            'interview kits',
            function () use ($brandId) { return $this->interviewKits($brandId); },
            array(),
            $warnings
        );
        $data['offer_templates'] = $this->safeOverviewSection(
            'offer templates',
            function () use ($brandId) { return $this->offerTemplates($brandId); },
            array(),
            $warnings
        );
        $data['supported_offer_fields'] = $this->safeOverviewSection(
            'offer merge fields',
            function () {
                if (!class_exists(OfferTemplateRenderer::class)) {
                    throw new \RuntimeException('Offer template renderer is unavailable.');
                }
                return (new OfferTemplateRenderer())->supportedFields();
            },
            array(),
            $warnings
        );
        $data['communication_events'] = $this->safeOverviewSection(
            'communication events',
            function () {
                if (!class_exists(RecruitmentTemplateFieldRegistry::class)) {
                    throw new \RuntimeException('Communication field registry is unavailable.');
                }
                return (new RecruitmentTemplateFieldRegistry())->communicationEvents();
            },
            array(),
            $warnings
        );
        $data['supported_communication_fields'] = $this->safeOverviewSection(
            'communication merge fields',
            function () {
                if (!class_exists(RecruitmentTemplateFieldRegistry::class)) {
                    throw new \RuntimeException('Communication field registry is unavailable.');
                }
                return (new RecruitmentTemplateFieldRegistry())->allCommunicationFields();
            },
            array(),
            $warnings
        );
        $data['communications'] = $this->safeOverviewSection(
            'communication templates',
            function () use ($brandId) { return $this->communicationTemplates($brandId); },
            array(),
            $warnings
        );
        $data['onboarding_ack_templates'] = $this->safeOverviewSection(
            'onboarding letters',
            function () use ($brandId) { return $this->onboardingAcknowledgementTemplates($brandId); },
            array(),
            $warnings
        );
        $data['supported_onboarding_ack_fields'] = $this->safeOverviewSection(
            'onboarding merge fields',
            function () { return $this->supportedOnboardingAcknowledgementFields(); },
            array(),
            $warnings
        );
        $data['referral_policy'] = $this->safeOverviewSection(
            'referral policy',
            function () use ($brandId) { return $this->referralPolicy($brandId); },
            array(
                'enabled' => false,
                'eligibility' => 'all_active_employees',
                'eligible_department_ids' => array(),
                'allow_self_referral' => false,
                'duplicate_window_days' => 180,
                'reward_enabled' => false,
                'reward_note' => '',
                'terms' => '',
            ),
            $warnings
        );
        $data['departments'] = $this->safeOverviewSection(
            'referral departments',
            function () use ($brandId) { return $this->referralDepartments($brandId); },
            array(),
            $warnings
        );
        $data['branches'] = $this->safeOverviewSection(
            'onboarding template branches',
            function () use ($brandId) { return $this->onboardingTemplateBranches($brandId); },
            array(),
            $warnings
        );
        $data['sources'] = $this->safeOverviewSection(
            'recruitment sources',
            function () use ($brandId) { return $this->sources($brandId); },
            array(),
            $warnings
        );
        $data['sla_rules'] = $this->safeOverviewSection(
            'SLA rules',
            function () use ($brandId) { return $this->slaRules($brandId); },
            array(),
            $warnings
        );
        $data['_warnings'] = $warnings;

        return $data;
    }

    public function careersSettings($brandId): array
    {
        $defaults = array(
            'enabled' => true,
            'public_token' => '',
            'headline' => 'Build your career with us',
            'intro' => 'Explore current opportunities and apply securely through our careers page.',
            'company_name' => '',
            'contact_email' => '',
            'show_department' => true,
            'show_location' => true,
            'show_salary' => false,
        );
        $saved = $this->getSetting($brandId, 'careers', 'page');
        return array_merge($defaults, is_array($saved) ? $saved : array());
    }

    public function saveCareersSettings($brandId, int $actorUserId, array $payload): array
    {
        $current = $this->careersSettings($brandId);
        $token = trim((string) ($current['public_token'] ?? ''));
        if ($token === '') {
            $token = bin2hex(random_bytes(24));
        }
        $data = array(
            'enabled' => !array_key_exists('enabled', $payload) || !empty($payload['enabled']),
            'public_token' => $token,
            'headline' => $this->valueOrFallback($payload['headline'] ?? '', 'Build your career with us'),
            'intro' => $this->nullIfEmpty($payload['intro'] ?? ''),
            'company_name' => $this->nullIfEmpty($payload['company_name'] ?? ''),
            'contact_email' => $this->nullIfEmpty($payload['contact_email'] ?? ''),
            'show_department' => !empty($payload['show_department']),
            'show_location' => !empty($payload['show_location']),
            'show_salary' => !empty($payload['show_salary']),
        );
        $this->saveSetting($brandId, 'careers', 'page', $data, $actorUserId);
        $this->createTimeline($brandId, 'recruitment_setup', 1, 'recruitment.setup.careers_saved', 'Careers page settings updated', 'Recruitment public careers settings were updated.', $actorUserId);
        return $data;
    }

    public function workflowTemplates($brandId): array
    {
        if (!$this->tableExists('hrms_recruitment_workflow_templates')) { return array(); }
        $rows = $this->fetchAll("SELECT * FROM hrms_recruitment_workflow_templates WHERE brand_id=? AND status<>'archived' ORDER BY is_default DESC, template_name ASC", array($brandId));
        foreach ($rows as &$row) {
            $row['stages'] = $this->decodeJson($row['stages_json'] ?? '[]', array());
        }
        unset($row);
        return $rows;
    }

    public function saveWorkflowTemplate($brandId, int $actorUserId, array $payload): array
    {
        $id = (int) ($payload['id'] ?? 0);
        $name = $this->safeString($payload['template_name'] ?? '');
        if ($name === '') { throw new \InvalidArgumentException('Workflow template name is required.'); }
        $stages = $this->normalizeStages($payload['stages'] ?? array());
        if (count($stages) < 2) { throw new \InvalidArgumentException('Add at least two workflow stages.'); }
        $isDefault = !empty($payload['is_default']) ? 1 : 0;
        if ($isDefault) {
            $this->updateRows('hrms_recruitment_workflow_templates', array('is_default'=>0,'updated_at'=>$this->now()), array('brand_id'=>$brandId));
        }
        $data = array(
            'template_name'=>$name,
            'description'=>$this->nullIfEmpty($payload['description'] ?? ''),
            'stages_json'=>json_encode($stages),
            'status'=>$this->pickValue($payload['status'] ?? 'active', array('active','inactive','archived'),'active'),
            'is_default'=>$isDefault,
            'updated_by_user_id'=>$actorUserId>0?$actorUserId:null,
            'updated_at'=>$this->now(),
        );
        if ($id > 0) {
            $existing=$this->fetchOne('SELECT id FROM hrms_recruitment_workflow_templates WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$id));
            if(empty($existing)){throw new \InvalidArgumentException('Workflow template was not found.');}
            $this->updateRows('hrms_recruitment_workflow_templates',$data,array('brand_id'=>$brandId,'id'=>$id));
        } else {
            $data['brand_id']=$brandId;$data['created_by_user_id']=$actorUserId>0?$actorUserId:null;$data['created_at']=$this->now();
            $id=$this->insertRow('hrms_recruitment_workflow_templates',$data);
        }
        $row=$this->fetchOne('SELECT * FROM hrms_recruitment_workflow_templates WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$id));
        $row['stages']=$this->decodeJson($row['stages_json'] ?? '[]',array());
        return $row;
    }

    public function interviewKits($brandId): array
    {
        if(!$this->tableExists('hrms_recruitment_interview_kits')){return array();}
        $rows=$this->fetchAll("SELECT * FROM hrms_recruitment_interview_kits WHERE brand_id=? AND status<>'archived' ORDER BY is_default DESC,kit_name ASC",array($brandId));
        foreach($rows as &$row){$row['criteria']=$this->decodeJson($row['criteria_json'] ?? '[]',array());}unset($row);return $rows;
    }

    public function saveInterviewKit($brandId,int $actorUserId,array $payload): array
    {
        $id=(int)($payload['id'] ?? 0);$name=$this->safeString($payload['kit_name'] ?? '');if($name===''){throw new \InvalidArgumentException('Interview kit name is required.');}
        $criteria=$this->normalizeCriteria($payload['criteria'] ?? array());if(empty($criteria)){throw new \InvalidArgumentException('Add at least one scorecard criterion.');}
        $isDefault=!empty($payload['is_default'])?1:0;if($isDefault){$this->updateRows('hrms_recruitment_interview_kits',array('is_default'=>0,'updated_at'=>$this->now()),array('brand_id'=>$brandId));}
        $data=array('kit_name'=>$name,'description'=>$this->nullIfEmpty($payload['description'] ?? ''),'criteria_json'=>json_encode($criteria),'status'=>$this->pickValue($payload['status'] ?? 'active',array('active','inactive','archived'),'active'),'is_default'=>$isDefault,'updated_by_user_id'=>$actorUserId>0?$actorUserId:null,'updated_at'=>$this->now());
        if($id>0){$this->updateRows('hrms_recruitment_interview_kits',$data,array('brand_id'=>$brandId,'id'=>$id));}else{$data['brand_id']=$brandId;$data['created_by_user_id']=$actorUserId>0?$actorUserId:null;$data['created_at']=$this->now();$id=$this->insertRow('hrms_recruitment_interview_kits',$data);}if($id<=0){throw new \RuntimeException('Unable to save interview kit.');}
        $row=$this->fetchOne('SELECT * FROM hrms_recruitment_interview_kits WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$id));$row['criteria']=$this->decodeJson($row['criteria_json'] ?? '[]',array());return $row;
    }

    public function offerTemplates($brandId): array
    {
        if(!$this->tableExists('hrms_offer_letter_templates')){return array();}
        $rows=$this->fetchAll("SELECT * FROM hrms_offer_letter_templates WHERE brand_id=? AND status<>'archived' ORDER BY is_default DESC,template_name ASC",array($brandId));
        $renderer=new OfferTemplateRenderer();
        foreach($rows as &$row){
            try{
                $row['preview_html']=$renderer->sanitize((string)($row['template_html'] ?? ''));
                $row['preview_available']=true;
            }catch(\Throwable $e){
                $row['preview_html']='';
                $row['preview_available']=false;
            }
        }
        unset($row);
        return $rows;
    }

    public function saveOfferTemplate($brandId,int $actorUserId,array $payload): array
    {
        if(!$this->tableExists('hrms_offer_letter_templates')){throw new \InvalidArgumentException('Offer template table is missing.');}
        $id=(int)($payload['id'] ?? 0);$name=$this->safeString($payload['template_name'] ?? '');$html=trim((string)($payload['template_html'] ?? ''));
        if($name===''){throw new \InvalidArgumentException('Offer template name is required.');}if($html===''){throw new \InvalidArgumentException('Offer template content is required.');}
        $html=(new OfferTemplateRenderer())->sanitize($html);
        $existing=array();
        if($id>0){
            $existing=$this->fetchOne('SELECT id,status FROM hrms_offer_letter_templates WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$id));
            if(empty($existing)){throw new \InvalidArgumentException('Offer template was not found.');}
        }
        $isDefault=!empty($payload['is_default'])?1:0;if($isDefault){$this->updateRows('hrms_offer_letter_templates',array('is_default'=>0,'updated_at'=>$this->now()),array('brand_id'=>$brandId));}
        $status=array_key_exists('status',$payload)?$payload['status']:($existing['status'] ?? 'active');
        $data=array('template_name'=>$name,'template_type'=>$this->pickValue($payload['template_type'] ?? 'general',array('full_time','intern','contract','probation','consultant','general'),'general'),'template_html'=>$html,'status'=>$this->pickValue($status,array('active','inactive','archived'),'active'),'is_default'=>$isDefault,'updated_at'=>$this->now());
        if($id>0){$this->updateRows('hrms_offer_letter_templates',$data,array('brand_id'=>$brandId,'id'=>$id));}else{$data['brand_id']=$brandId;$data['created_by_user_id']=$actorUserId>0?$actorUserId:null;$data['created_at']=$this->now();$id=$this->insertRow('hrms_offer_letter_templates',$data);}if($id<=0){throw new \RuntimeException('Unable to save offer template.');}
        return $this->fetchOne('SELECT * FROM hrms_offer_letter_templates WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$id));
    }

    public function communicationTemplates($brandId): array
    {
        if(!$this->tableExists('hrms_recruitment_communication_templates')){return array();}
        $rows=$this->fetchAll("SELECT * FROM hrms_recruitment_communication_templates WHERE brand_id=? AND status<>'archived' ORDER BY event_key, is_default DESC, template_name",array($brandId));
        $active=array_fill_keys(array_keys((new RecruitmentTemplateFieldRegistry())->communicationEvents()),true);
        return array_values(array_filter($rows,function($row) use ($active){
            return !empty($active[(string)($row['event_key'] ?? '')]);
        }));
    }

    public function saveCommunicationTemplate($brandId,int $actorUserId,array $payload): array
    {
        if(!$this->tableExists('hrms_recruitment_communication_templates')){
            throw new \InvalidArgumentException('Communication template table is missing.');
        }
        $id=(int)($payload['id'] ?? 0);
        $name=$this->safeString($payload['template_name'] ?? '');
        $event=$this->safeKey($payload['event_key'] ?? '');
        $registry=new RecruitmentTemplateFieldRegistry();
        $events=$registry->communicationEvents();
        if($name===''){throw new \InvalidArgumentException('Template name is required.');}
        if($event===''||!isset($events[$event])){throw new \InvalidArgumentException('Choose a supported communication event.');}
        $allowedFields=array_keys($registry->communicationFields($event));
        $sanitizer=new RichTextSanitizer();
        $subject=$sanitizer->sanitizeSubject((string)($payload['subject'] ?? ''),$allowedFields,240);
        $body=$sanitizer->sanitize(
            (string)($payload['body_html'] ?? ''),
            $allowedFields,
            array('max_length'=>300000,'required_message'=>'Communication template body is required.')
        );
        $existing=array();
        if($id>0){
            $existing=$this->fetchOne('SELECT * FROM hrms_recruitment_communication_templates WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$id));
            if(empty($existing)){throw new \InvalidArgumentException('Communication template was not found.');}
        }
        $isDefault=!empty($payload['is_default'])?1:0;
        if($isDefault){
            $this->executeStatement("UPDATE hrms_recruitment_communication_templates SET is_default=0,updated_at=? WHERE brand_id=? AND event_key=?",array($this->now(),$brandId,$event));
        }
        $status=array_key_exists('status',$payload)?$payload['status']:($existing['status'] ?? 'active');
        $data=array(
            'template_name'=>$name,
            'event_key'=>$event,
            'subject'=>$subject,
            'body_html'=>$body,
            'status'=>$this->pickValue($status,array('active','inactive','archived'),'active'),
            'is_default'=>$isDefault,
            'version_no'=>!empty($existing)?max(1,(int)($existing['version_no'] ?? 1))+1:1,
            'candidate_email_enabled'=>array_key_exists('candidate_email_enabled',$payload)?(!empty($payload['candidate_email_enabled'])?1:0):(int)($existing['candidate_email_enabled'] ?? 1),
            'panel_email_enabled'=>array_key_exists('panel_email_enabled',$payload)?(!empty($payload['panel_email_enabled'])?1:0):(int)($existing['panel_email_enabled'] ?? 0),
            'recruiter_email_enabled'=>array_key_exists('recruiter_email_enabled',$payload)?(!empty($payload['recruiter_email_enabled'])?1:0):(int)($existing['recruiter_email_enabled'] ?? 0),
            'send_immediately'=>array_key_exists('send_immediately',$payload)?(!empty($payload['send_immediately'])?1:0):(int)($existing['send_immediately'] ?? 1),
            'delay_minutes'=>max(0,min(525600,(int)($payload['delay_minutes'] ?? $existing['delay_minutes'] ?? 0))),
            'stage_filter_json'=>$this->normalizeCommunicationListJson($payload['stage_filters'] ?? $payload['stage_filter_json'] ?? $existing['stage_filter_json'] ?? null,false),
            'job_filter_json'=>$this->normalizeCommunicationListJson($payload['job_filters'] ?? $payload['job_filter_json'] ?? $existing['job_filter_json'] ?? null,true),
            'branch_filter_json'=>$this->normalizeCommunicationListJson($payload['branch_filters'] ?? $payload['branch_filter_json'] ?? $existing['branch_filter_json'] ?? null,true),
            'employment_type_filter_json'=>$this->normalizeCommunicationListJson($payload['employment_type_filters'] ?? $payload['employment_type_filter_json'] ?? $existing['employment_type_filter_json'] ?? null,false),
            'cc_rules_json'=>$this->normalizeCommunicationEmailJson($payload['cc_rules'] ?? $payload['cc_rules_json'] ?? $existing['cc_rules_json'] ?? null),
            'bcc_rules_json'=>$this->normalizeCommunicationEmailJson($payload['bcc_rules'] ?? $payload['bcc_rules_json'] ?? $existing['bcc_rules_json'] ?? null),
            'max_attempts'=>max(1,min(10,(int)($payload['max_attempts'] ?? $existing['max_attempts'] ?? 3))),
            'retry_delay_minutes'=>max(1,min(1440,(int)($payload['retry_delay_minutes'] ?? $existing['retry_delay_minutes'] ?? 15))),
            'internal_only'=>array_key_exists('internal_only',$payload)?(!empty($payload['internal_only'])?1:0):(int)($existing['internal_only'] ?? 0),
            'candidate_visible'=>array_key_exists('candidate_visible',$payload)?(!empty($payload['candidate_visible'])?1:0):(int)($existing['candidate_visible'] ?? 1),
            'updated_by_user_id'=>$actorUserId>0?$actorUserId:null,
            'updated_at'=>$this->now(),
        );
        if($id>0){
            $this->updateRows('hrms_recruitment_communication_templates',$data,array('brand_id'=>$brandId,'id'=>$id));
        }else{
            $data['brand_id']=$brandId;
            $data['created_by_user_id']=$actorUserId>0?$actorUserId:null;
            $data['created_at']=$this->now();
            $id=$this->insertRow('hrms_recruitment_communication_templates',$data);
        }
        if($id<=0){throw new \RuntimeException('Unable to save communication template.');}
        return $this->fetchOne('SELECT * FROM hrms_recruitment_communication_templates WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$id));
    }


    public function onboardingAcknowledgementTemplates($brandId): array
    {
        if(!$this->tableExists('hrms_onboarding_ack_templates')){return array();}
        $defaultOrder=$this->hasColumn('hrms_onboarding_ack_templates','is_default') ? 'is_default DESC,' : '';
        $rows=$this->fetchAll(
            "SELECT * FROM hrms_onboarding_ack_templates
             WHERE brand_id IN (0,?) AND status<>'archived'
             ORDER BY brand_id DESC, {$defaultOrder} sort_order ASC, template_name ASC",
            array($brandId)
        );
        $renderer=new OnboardingAcknowledgementTemplateRenderer();
        foreach($rows as &$row){
            try{
                $row['preview_html']=$renderer->sanitize((string)($row['body_html'] ?? ''));
                $row['preview_available']=true;
            }catch(\Throwable $e){
                $row['preview_html']='';
                $row['preview_available']=false;
            }
            $row['is_system_template']=(string)($row['brand_id'] ?? '')==='0' ? 1 : 0;
            $row['is_required']=array_key_exists('is_required',$row)?(int)$row['is_required']:1;
            $row['blocks_conversion']=array_key_exists('blocks_conversion',$row)?(int)$row['blocks_conversion']:1;
            $row['signature_mode']=$this->pickValue(
                $row['signature_mode'] ?? 'witnessed_acceptance',
                $this->acknowledgementSignatureModes(),
                'witnessed_acceptance'
            );
            $row['applicable_employment_types']=$this->decodeJson($row['applicable_employment_types_json'] ?? '[]',array());
            $row['applicable_branch_ids']=$this->factorBranchIds($row['applicable_branch_ids_json'] ?? '[]');
            $row['version_no']=max(1,(int)($row['version_no'] ?? 1));
        }
        unset($row);
        return $rows;
    }

    public function saveOnboardingAcknowledgementTemplate($brandId,int $actorUserId,array $payload): array
    {
        if(!$this->tableExists('hrms_onboarding_ack_templates')){
            throw new \InvalidArgumentException('Onboarding acknowledgement template table is missing.');
        }
        foreach(array('description','is_default','is_required','blocks_conversion','signature_mode','applicable_employment_types_json','applicable_branch_ids_json','version_no','effective_from') as $requiredColumn){
            if(!$this->hasColumn('hrms_onboarding_ack_templates',$requiredColumn)){
                throw new \RuntimeException('Run the onboarding letter governance migration before saving templates. Missing column: '.$requiredColumn.'.');
            }
        }
        $id=(int)($payload['id'] ?? 0);
        $name=$this->safeString($payload['template_name'] ?? '');
        $key=$this->safeKey($payload['template_key'] ?? '');
        $type=$this->pickValue(
            $payload['template_type'] ?? 'general',
            array('asset_handover','it_access','policy','confidentiality','joining_confirmation','document_declaration','code_of_conduct','data_privacy','background_verification','intellectual_property','remote_work','general'),
            'general'
        );
        $subject=$this->safeString($payload['subject'] ?? '');
        $html=trim((string)($payload['body_html'] ?? ''));
        if($name===''){throw new \InvalidArgumentException('Onboarding letter template name is required.');}
        if($key===''){$key=$this->safeKey($name);}
        if($key===''){throw new \InvalidArgumentException('Onboarding template key is required.');}
        if($html===''){throw new \InvalidArgumentException('Onboarding letter content is required.');}
        $renderer=new OnboardingAcknowledgementTemplateRenderer();
        $html=$renderer->sanitize($html);
        $signatureMode=$this->pickValue(
            $payload['signature_mode'] ?? 'witnessed_acceptance',
            $this->acknowledgementSignatureModes(),
            'witnessed_acceptance'
        );
        $existing=array();
        if($id>0){
            $existing=$this->fetchOne(
                'SELECT * FROM hrms_onboarding_ack_templates WHERE id=? AND brand_id=? LIMIT 1',
                array($id,$brandId)
            );
            if(empty($existing)){
                throw new \InvalidArgumentException('Onboarding letter template was not found or is a protected system template.');
            }
        }
        $isDefault=!empty($payload['is_default'])?1:0;
        if($isDefault && $this->hasColumn('hrms_onboarding_ack_templates','is_default')){
            $this->executeStatement(
                'UPDATE hrms_onboarding_ack_templates SET is_default=0,updated_at=? WHERE brand_id=? AND template_type=?',
                array($this->now(),$brandId,$type)
            );
        }
        $status=array_key_exists('status',$payload)?$payload['status']:($existing['status'] ?? 'active');
        $description=substr($this->safeString($payload['description'] ?? ($existing['description'] ?? '')),0,600);
        $employmentTypes=$this->normalizeStringList(
            $payload['applicable_employment_types'] ?? ($payload['applicable_employment_types_json'] ?? ($existing['applicable_employment_types_json'] ?? array())),
            array('full_time','part_time','contract','intern','consultant')
        );
        $branchIds=$this->factorBranchIds(
            $payload['applicable_branch_ids'] ?? ($payload['applicable_branch_ids_json'] ?? ($existing['applicable_branch_ids_json'] ?? array()))
        );
        if(!empty($branchIds)){
            $marks=implode(',',array_fill(0,count($branchIds),'?'));
            $validBranches=$this->fetchAll(
                "SELECT id FROM " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches WHERE brand_id=? AND status='active' AND id IN ({$marks})",
                array_merge(array($brandId),$branchIds)
            );
            if (count($validBranches) !== count($branchIds)) {
                throw new \InvalidArgumentException('All selected branches must belong to the active Factor company.');
            }
            $branchIds=array_column($validBranches,'id');
        }
        $effectiveFrom=trim((string)($payload['effective_from'] ?? ($existing['effective_from'] ?? '')));
        if($effectiveFrom!==''&&!preg_match('/^\d{4}-\d{2}-\d{2}$/',$effectiveFrom)){
            throw new \InvalidArgumentException('Effective date must use YYYY-MM-DD.');
        }
        $data=array(
            'template_key'=>$key,
            'template_name'=>$name,
            'template_type'=>$type,
            'description'=>$description!==''?$description:null,
            'subject'=>$subject!==''?$subject:null,
            'body_html'=>$html,
            'status'=>$this->pickValue($status,array('active','inactive','archived'),'active'),
            'sort_order'=>max(1,(int)($payload['sort_order'] ?? ($existing['sort_order'] ?? 100))),
            'applicable_employment_types_json'=>json_encode(array_values($employmentTypes)),
            'applicable_branch_ids_json'=>json_encode(array_values($branchIds)),
            'effective_from'=>$effectiveFrom!==''?$effectiveFrom:null,
            'updated_at'=>$this->now(),
        );
        $isRequired=!array_key_exists('is_required',$payload)||!empty($payload['is_required'])?1:0;
        $blocksConversion=!array_key_exists('blocks_conversion',$payload)||!empty($payload['blocks_conversion'])?1:0;
        if($signatureMode==='none'){
            $isRequired=0;
            $blocksConversion=0;
        }
        if($blocksConversion){$isRequired=1;}
        $versionNo=max(1,(int)($existing['version_no'] ?? 1));
        if(!empty($existing)){
            $versionFields=array('template_name','template_type','description','subject','body_html','is_required','blocks_conversion','signature_mode','applicable_employment_types_json','applicable_branch_ids_json','effective_from');
            foreach($versionFields as $versionField){
                $newValue=array_key_exists($versionField,$data)?$data[$versionField]:null;
                $oldValue=array_key_exists($versionField,$existing)?$existing[$versionField]:null;
                if((string)$newValue!==(string)$oldValue){$versionNo++;break;}
            }
        }
        $data['version_no']=$versionNo;
        if($this->hasColumn('hrms_onboarding_ack_templates','is_default')){$data['is_default']=$isDefault;}
        if($this->hasColumn('hrms_onboarding_ack_templates','is_required')){$data['is_required']=$isRequired;}
        if($this->hasColumn('hrms_onboarding_ack_templates','blocks_conversion')){$data['blocks_conversion']=$blocksConversion;}
        if($this->hasColumn('hrms_onboarding_ack_templates','signature_mode')){$data['signature_mode']=$signatureMode;}
        if($this->hasColumn('hrms_onboarding_ack_templates','updated_by_user_id')){$data['updated_by_user_id']=$actorUserId>0?$actorUserId:null;}
        if($id>0){
            $this->updateRows('hrms_onboarding_ack_templates',$data,array('brand_id'=>$brandId,'id'=>$id));
        }else{
            $duplicate=$this->fetchOne(
                'SELECT id FROM hrms_onboarding_ack_templates WHERE brand_id=? AND template_key=? LIMIT 1',
                array($brandId,$key)
            );
            if(!empty($duplicate)){throw new \InvalidArgumentException('An onboarding template already uses this key.');}
            $data['brand_id']=$brandId;
            if($this->hasColumn('hrms_onboarding_ack_templates','created_by_user_id')){$data['created_by_user_id']=$actorUserId>0?$actorUserId:null;}
            $data['created_at']=$this->now();
            $id=$this->insertRow('hrms_onboarding_ack_templates',$data);
        }
        if($id<=0){throw new \RuntimeException('Unable to save onboarding letter template.');}
        return $this->fetchOne('SELECT * FROM hrms_onboarding_ack_templates WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$id));
    }

    public function supportedOnboardingAcknowledgementFields(): array
    {
        return (new OnboardingAcknowledgementTemplateRenderer())->supportedFields();
    }

    public function onboardingTemplateBranches($brandId): array
    {
        return $this->fetchAll(
            "SELECT id,branch_name FROM " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches WHERE brand_id=? AND status='active' ORDER BY branch_name",
            array($brandId)
        );
    }

    public function referralPolicy($brandId): array
    {
        $defaults=array('enabled'=>true,'eligibility'=>'all_active_employees','eligible_department_ids'=>array(),'allow_self_referral'=>false,'duplicate_window_days'=>180,'reward_enabled'=>false,'reward_note'=>'','terms'=>'');
        $saved=$this->getSetting($brandId,'referrals','policy');return array_merge($defaults,is_array($saved)?$saved:array());
    }

    public function saveReferralPolicy($brandId,int $actorUserId,array $payload): array
    {
        $eligibility=$this->pickValue($payload['eligibility'] ?? 'all_active_employees',array('all_active_employees','selected_departments','hr_only'),'all_active_employees');
        $departmentIds=array();
        $rawIds=is_array($payload['eligible_department_ids'] ?? null)?$payload['eligible_department_ids']:array();
        foreach($rawIds as $rawId){$id=(int)$rawId;if($id>0&&!in_array($id,$departmentIds,true)){$departmentIds[]=$id;}}
        if(!empty($departmentIds)){
            $marks=implode(',',array_fill(0,count($departmentIds),'?'));$params=array_merge(array($brandId),$departmentIds);
            $rows=$this->fetchAll("SELECT id FROM hrms_departments WHERE brand_id=? AND id IN ({$marks})",$params);
            $departmentIds=array_map('intval',array_column($rows,'id'));
        }
        if($eligibility==='selected_departments'&&empty($departmentIds)){throw new \InvalidArgumentException('Select at least one eligible department.');}
        if($eligibility!=='selected_departments'){$departmentIds=array();}
        $data=array('enabled'=>!array_key_exists('enabled',$payload)||!empty($payload['enabled']),'eligibility'=>$eligibility,'eligible_department_ids'=>$departmentIds,'allow_self_referral'=>!empty($payload['allow_self_referral']),'duplicate_window_days'=>max(0,(int)($payload['duplicate_window_days'] ?? 180)),'reward_enabled'=>!empty($payload['reward_enabled']),'reward_note'=>$this->nullIfEmpty($payload['reward_note'] ?? ''),'terms'=>$this->nullIfEmpty($payload['terms'] ?? ''));
        $this->saveSetting($brandId,'referrals','policy',$data,$actorUserId);return $data;
    }

    public function referralDepartments($brandId): array
    {
        return $this->fetchAll("SELECT id,department_name FROM hrms_departments WHERE brand_id=? AND status='active' ORDER BY department_name",array($brandId));
    }

    public function sources($brandId): array
    {
        if(!$this->tableExists('hrms_recruitment_sources')){return array();}
        return $this->fetchAll("SELECT * FROM hrms_recruitment_sources WHERE brand_id=? ORDER BY FIELD(status,'active','inactive'),source_label",array($brandId));
    }

    public function saveSource($brandId,int $actorUserId,array $payload): array
    {
        $id=(int)($payload['id'] ?? 0);$key=$this->safeKey($payload['source_key'] ?? '');$label=$this->safeString($payload['source_label'] ?? '');if($label===''){throw new \InvalidArgumentException('Source label is required.');}if($key===''){$key=$this->safeKey($label);}if($key===''){throw new \InvalidArgumentException('Source key is required.');}
        $data=array('source_key'=>$key,'source_label'=>$label,'source_type'=>$this->pickValue($payload['source_type'] ?? 'other',array('owned','job_board','referral','agency','social','direct','other'),'other'),'status'=>$this->pickValue($payload['status'] ?? 'active',array('active','inactive'),'active'),'updated_by_user_id'=>$actorUserId>0?$actorUserId:null,'updated_at'=>$this->now());
        if($id>0){$this->updateRows('hrms_recruitment_sources',$data,array('brand_id'=>$brandId,'id'=>$id));}else{$exists=$this->fetchOne('SELECT id FROM hrms_recruitment_sources WHERE brand_id=? AND source_key=? LIMIT 1',array($brandId,$key));if(!empty($exists)){$id=(int)$exists['id'];$this->updateRows('hrms_recruitment_sources',$data,array('brand_id'=>$brandId,'id'=>$id));}else{$data['brand_id']=$brandId;$data['created_by_user_id']=$actorUserId>0?$actorUserId:null;$data['created_at']=$this->now();$id=$this->insertRow('hrms_recruitment_sources',$data);}}if($id<=0){throw new \RuntimeException('Unable to save source.');}
        return $this->fetchOne('SELECT * FROM hrms_recruitment_sources WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$id));
    }

    public function slaRules($brandId): array
    {
        if(!$this->tableExists('hrms_recruitment_sla_rules')){return array();}
        return $this->fetchAll("SELECT * FROM hrms_recruitment_sla_rules WHERE brand_id=? ORDER BY FIELD(stage_key,'applied','screening','shortlisted','assessment','interview_scheduled','interview_completed','final_review','selected'),id",array($brandId));
    }

    public function saveSlaRule($brandId,int $actorUserId,array $payload): array
    {
        $id=(int)($payload['id'] ?? 0);$key=$this->safeKey($payload['stage_key'] ?? '');$label=$this->safeString($payload['stage_label'] ?? '');$target=max(1,(int)($payload['target_hours'] ?? 72));$warning=max(0,(int)($payload['warning_hours'] ?? 48));if($key===''||$label===''){throw new \InvalidArgumentException('Stage key and label are required.');}if($warning>$target){$warning=$target;}
        $data=array('stage_key'=>$key,'stage_label'=>$label,'target_hours'=>$target,'warning_hours'=>$warning,'status'=>$this->pickValue($payload['status'] ?? 'active',array('active','inactive'),'active'),'updated_by_user_id'=>$actorUserId>0?$actorUserId:null,'updated_at'=>$this->now());
        if($id>0){$this->updateRows('hrms_recruitment_sla_rules',$data,array('brand_id'=>$brandId,'id'=>$id));}else{$exists=$this->fetchOne('SELECT id FROM hrms_recruitment_sla_rules WHERE brand_id=? AND stage_key=? LIMIT 1',array($brandId,$key));if(!empty($exists)){$id=(int)$exists['id'];$this->updateRows('hrms_recruitment_sla_rules',$data,array('brand_id'=>$brandId,'id'=>$id));}else{$data['brand_id']=$brandId;$data['created_by_user_id']=$actorUserId>0?$actorUserId:null;$data['created_at']=$this->now();$id=$this->insertRow('hrms_recruitment_sla_rules',$data);}}if($id<=0){throw new \RuntimeException('Unable to save SLA rule.');}
        return $this->fetchOne('SELECT * FROM hrms_recruitment_sla_rules WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$id));
    }

    public function setRowStatus($brandId,string $type,int $id,string $status,int $actorUserId): array
    {
        $map=array(
            'workflow'=>array('hrms_recruitment_workflow_templates',array('active','inactive','archived')),
            'interview_kit'=>array('hrms_recruitment_interview_kits',array('active','inactive','archived')),
            'offer_template'=>array('hrms_offer_letter_templates',array('active','inactive','archived')),
            'communication'=>array('hrms_recruitment_communication_templates',array('active','inactive','archived')),
            'onboarding_ack_template'=>array('hrms_onboarding_ack_templates',array('active','inactive','archived')),
            'source'=>array('hrms_recruitment_sources',array('active','inactive')),
            'sla'=>array('hrms_recruitment_sla_rules',array('active','inactive')),
        );
        if(!isset($map[$type])||$id<=0){throw new \InvalidArgumentException('Invalid setup item.');}
        $allowed=$map[$type][1];if(!in_array($status,$allowed,true)){throw new \InvalidArgumentException('Invalid status.');}$table=$map[$type][0];
        $ok=$this->updateRows($table,array('status'=>$status,'updated_at'=>$this->now()),array('brand_id'=>$brandId,'id'=>$id));if(!$ok){throw new \RuntimeException('Unable to update setup item status.');}
        return array('id'=>$id,'type'=>$type,'status'=>$status);
    }

    /**
     * Load one optional setup section without allowing a missing migration,
     * malformed legacy template, or unavailable optional service to fail
     * the entire Recruitment Setup overview.
     *
     * @param mixed $fallback
     * @param array<int,array<string,string>> $warnings
     * @return mixed
     */
    private function safeOverviewSection(string $section, callable $loader, $fallback, array &$warnings)
    {
        try {
            return $loader();
        } catch (\Throwable $exception) {
            if (function_exists('log_message')) {
                try {
                    log_message(
                        'error',
                        'Recruitment Setup overview section failed: ' . $section . '. ' . $exception->getMessage()
                    );
                } catch (\Throwable $ignored) {
                    // Optional section failures must never be promoted to HTTP 500 by logging.
                }
            }
            $warnings[] = array(
                'section' => $section,
                'message' => ucfirst($section) . ' are temporarily unavailable. Review the HRMS log or pending migration.',
            );
            return $fallback;
        }
    }

    private function getSetting($brandId,string $group,string $key): array
    {
        if(!$this->tableExists('hrms_recruitment_settings')){return array();}
        $row=$this->fetchOne("SELECT value_json FROM hrms_recruitment_settings WHERE brand_id=? AND setting_group=? AND setting_key=? AND status='active' LIMIT 1",array($brandId,$group,$key));
        return $this->decodeJson($row['value_json'] ?? '{}',array());
    }

    private function saveSetting($brandId,string $group,string $key,array $value,int $actorUserId): void
    {
        if(!$this->tableExists('hrms_recruitment_settings')){throw new \InvalidArgumentException('Recruitment Setup tables are missing. Run recruitment_setup_v1.sql.');}
        $existing=$this->fetchOne('SELECT id FROM hrms_recruitment_settings WHERE brand_id=? AND setting_group=? AND setting_key=? LIMIT 1',array($brandId,$group,$key));
        $data=array('value_json'=>json_encode($value),'status'=>'active','updated_by_user_id'=>$actorUserId>0?$actorUserId:null,'updated_at'=>$this->now());
        if(!empty($existing)){$this->updateRows('hrms_recruitment_settings',$data,array('brand_id'=>$brandId,'id'=>(int)$existing['id']));return;}
        $data['brand_id']=$brandId;$data['setting_group']=$group;$data['setting_key']=$key;$data['created_by_user_id']=$actorUserId>0?$actorUserId:null;$data['created_at']=$this->now();$this->insertRow('hrms_recruitment_settings',$data);
    }

    private function normalizeStages($input): array
    {
        if(is_string($input)){$decoded=json_decode($input,true);$input=is_array($decoded)?$decoded:preg_split('/[\r\n,]+/',$input);}
        if(!is_array($input)){return array();}$out=array();$used=array();$order=1;
        foreach($input as $stage){$label=is_array($stage)?$this->safeString($stage['label'] ?? $stage['name'] ?? ''):$this->safeString($stage);if($label===''){continue;}$key=is_array($stage)?$this->safeKey($stage['key'] ?? ''):'';if($key===''){$key=$this->safeKey($label);}if($key===''||isset($used[$key])){continue;}$out[]=array('key'=>$key,'label'=>$label,'order'=>$order++,'required'=>is_array($stage)?!empty($stage['required']):true);$used[$key]=true;}
        return $out;
    }

    private function normalizeCriteria($input): array
    {
        if(is_string($input)){$decoded=json_decode($input,true);$input=is_array($decoded)?$decoded:preg_split('/[\r\n,]+/',$input);}
        if(!is_array($input)){return array();}$out=array();$order=1;
        foreach($input as $criterion){$label=is_array($criterion)?$this->safeString($criterion['label'] ?? ''):$this->safeString($criterion);if($label===''){continue;}$weight=is_array($criterion)?max(0,min(100,(int)($criterion['weight'] ?? 0))):0;$out[]=array('label'=>$label,'weight'=>$weight,'order'=>$order++);}
        return $out;
    }

    private function decodeJson($value,array $fallback): array
    {
        if(is_array($value)){return $value;}$decoded=json_decode((string)$value,true);return is_array($decoded)?$decoded:$fallback;
    }

    /** @param mixed $input */
    private function normalizePositiveIds($input): array
    {
        if(is_string($input)){$decoded=json_decode($input,true);$input=is_array($decoded)?$decoded:preg_split('/[\s,]+/',$input);}
        if(!is_array($input)){return array();}
        $out=array();
        foreach($input as $value){$id=(int)$value;if($id>0&&!in_array($id,$out,true)){$out[]=$id;}}
        sort($out,SORT_NUMERIC);
        return $out;
    }

    /** @param mixed $input */
    private function factorBranchIds($input): array
    {
        if (is_string($input)) {
            $decoded = json_decode($input, true);
            $input = is_array($decoded) ? $decoded : preg_split('/[\s,]+/', trim($input), -1, PREG_SPLIT_NO_EMPTY);
        }
        if (!is_array($input)) { return array(); }
        $out = array();
        foreach ($input as $value) {
            $branch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($value);
            if ($branch === '') { throw new \InvalidArgumentException('A Factor branch scope contains an invalid branch ID.'); }
            $out[$branch] = $branch;
        }
        return array_values($out);
    }

    /** @param mixed $input */
    private function normalizeStringList($input,array $allowed): array
    {
        if(is_string($input)){$decoded=json_decode($input,true);$input=is_array($decoded)?$decoded:preg_split('/[\s,]+/',$input);}
        if(!is_array($input)){return array();}
        $out=array();
        foreach($input as $value){$value=trim((string)$value);if(in_array($value,$allowed,true)&&!in_array($value,$out,true)){$out[]=$value;}}
        return $out;
    }

    /** @param mixed $input */
    private function normalizeCommunicationListJson($input,bool $positiveIds): ?string
    {
        if($input===null || $input===''){return null;}
        if(is_string($input)){$decoded=json_decode($input,true);$input=is_array($decoded)?$decoded:preg_split('/[\r\n,]+/',$input,-1,PREG_SPLIT_NO_EMPTY);}
        if(!is_array($input)){return null;}
        $out=array();
        foreach($input as $value){$value=trim((string)$value);if($positiveIds){$id=(int)$value;if($id>0){$out[(string)$id]=true;}}elseif($value!==''){$out[$this->safeKey($value)]=true;}}
        return empty($out)?null:json_encode(array_keys($out));
    }

    /** @param mixed $input */
    private function normalizeCommunicationEmailJson($input): ?string
    {
        if($input===null || $input===''){return null;}
        if(is_string($input)){$decoded=json_decode($input,true);$input=is_array($decoded)?$decoded:preg_split('/[\r\n,;]+/',$input,-1,PREG_SPLIT_NO_EMPTY);}
        if(!is_array($input)){return null;}
        $out=array();
        foreach($input as $value){$email=strtolower(trim((string)$value));if(filter_var($email,FILTER_VALIDATE_EMAIL)){$out[$email]=true;}}
        return empty($out)?null:json_encode(array_keys($out));
    }

    private function acknowledgementSignatureModes(): array
    {
        return array('candidate_portal','witnessed_acceptance','signed_upload','portal_or_upload','witnessed_or_upload','none');
    }

    private function safeKey($value): string
    {
        $value=strtolower(trim((string)$value));$value=preg_replace('/[^a-z0-9_\-]+/','_',$value);$value=str_replace('-','_',$value);return trim((string)$value,'_');
    }
}
