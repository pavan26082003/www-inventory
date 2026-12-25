<?php

namespace App\Models\HRMS\Recruitment;

use App\Services\HRMS\Recruitment\WorkforcePlanningService;

/**
 * Read-only Recruitment dashboard aggregation model.
 *
 * The dashboard never owns workflow mutations. It only composes operational
 * read models across Hiring & Jobs, Candidate Pipeline and Selection & Offers.
 * PHP 7.4 compatible.
 */
class RecruitmentDashboardModel extends RecruitmentBaseModel
{
    public function getDashboard($brandId, int $actorUserId, array $access): array
    {
        $data = array(
            'meta' => array(
                'brand_id' => $brandId,
                'generated_at' => $this->now(),
                'scope' => array(
                    'hiring' => (string) ($access['hiring_scope'] ?? 'own'),
                    'candidates' => (string) ($access['candidate_scope'] ?? 'assigned'),
                    'selection' => (string) ($access['selection_scope'] ?? 'assigned'),
                ),
            ),
            'access' => $this->publicAccess($access),
            'kpis' => array(),
            'workforce' => array('summary' => array(), 'needs' => array()),
            'requests' => array('summary' => array(), 'items' => array()),
            'jobs' => array('summary' => array(), 'items' => array()),
            'pipeline' => array('summary' => array(), 'funnel' => array()),
            'attention' => array(),
            'upcoming_interviews' => array(),
            'interview_summary' => array(),
            'trend' => array(),
            'decisions' => array('summary' => array(), 'items' => array()),
            'offers' => array('summary' => array(), 'items' => array()),
            'sla' => array('summary' => array(), 'risks' => array()),
            'sources' => array(),
            'recruiters' => array(),
            'activity' => array(),
        );

        if (!empty($access['workforce'])) {
            $coverage = (new WorkforcePlanningService())->getWorkforceCoverage($brandId);
            $rows = isset($coverage['rows']) && is_array($coverage['rows']) ? $coverage['rows'] : array();
            $data['workforce']['summary'] = isset($coverage['summary']) && is_array($coverage['summary']) ? $coverage['summary'] : array();
            $data['workforce']['needs'] = array_slice(array_values(array_filter($rows, function ($row) {
                return (int) ($row['unallocated_hiring_need'] ?? 0) > 0;
            })), 0, 8);
        }

        if (!empty($access['requests']) && $this->tableExists('hrms_hiring_requests')) {
            $data['requests'] = $this->requestHealth(
                $brandId,
                $actorUserId,
                (string) ($access['hiring_scope'] ?? 'own')
            );
        }

        if (!empty($access['jobs']) && $this->tableExists('hrms_recruitment_jobs')) {
            $data['jobs'] = $this->jobHealth($brandId, $actorUserId, !empty($access['jobs_all']));
        }

        if (!empty($access['applications']) && $this->tableExists('hrms_recruitment_applications')) {
            $data['pipeline'] = $this->pipelineHealth(
                $brandId,
                $actorUserId,
                (string) ($access['candidate_scope'] ?? 'assigned')
            );
            $data['sources'] = $this->sourcePerformance(
                $brandId,
                $actorUserId,
                (string) ($access['candidate_scope'] ?? 'assigned')
            );
            $data['sla'] = $this->slaHealth(
                $brandId,
                $actorUserId,
                (string) ($access['candidate_scope'] ?? 'assigned')
            );
            $data['recruiters'] = $this->recruiterWorkload(
                $brandId,
                $actorUserId,
                (string) ($access['candidate_scope'] ?? 'assigned')
            );
            $data['trend'] = $this->hiringTrend(
                $brandId,
                $actorUserId,
                (string) ($access['candidate_scope'] ?? 'assigned')
            );
        }

        if (!empty($access['interviews']) && $this->tableExists('hrms_recruitment_interviews')) {
            $data['upcoming_interviews'] = $this->upcomingInterviews(
                $brandId,
                $actorUserId,
                (string) ($access['selection_scope'] ?? 'assigned')
            );
            $data['interview_summary'] = $this->interviewSummary(
                $brandId,
                $actorUserId,
                (string) ($access['selection_scope'] ?? 'assigned')
            );
        }

        if (!empty($access['decisions']) && $this->tableExists('hrms_recruitment_selection_decisions')) {
            $data['decisions'] = $this->decisionHealth(
                $brandId,
                $actorUserId,
                (string) ($access['selection_scope'] ?? 'assigned')
            );
        }

        if (!empty($access['offers']) && $this->tableExists('hrms_recruitment_offers')) {
            $data['offers'] = $this->offerHealth(
                $brandId,
                $actorUserId,
                (string) ($access['selection_scope'] ?? 'assigned')
            );
        }

        $data['attention'] = $this->attentionQueue($data);
        $data['kpis'] = $this->buildKpis($data);

        if ($this->tableExists('hrms_talent_activity_timeline')) {
            $data['activity'] = $this->recentActivity($brandId, $actorUserId, $access);
        }

        return $data;
    }

    private function publicAccess(array $access): array
    {
        $keys = array('workforce','requests','jobs','applications','candidates','interviews','decisions','offers','setup');
        $out = array();
        foreach ($keys as $key) {
            $out[$key] = !empty($access[$key]);
        }
        return $out;
    }

    private function requestHealth($brandId, int $actorUserId, string $scopeMode): array
    {
        $params = array($brandId);
        $where = 'hr.brand_id=?' . $this->hiringScopeSql($scopeMode, $actorUserId, $params, 'hr');
        $summary = $this->fetchOne(
            "SELECT COUNT(*) total,
                    SUM(hr.status='draft') draft,
                    SUM(hr.status='submitted') submitted,
                    SUM(hr.status='under_review') under_review,
                    SUM(hr.status='approved') approved,
                    SUM(hr.status='approved' AND hr.intake_completed_at IS NULL) awaiting_intake,
                    SUM(hr.status='approved' AND hr.intake_completed_at IS NOT NULL AND NOT EXISTS(
                        SELECT 1 FROM hrms_recruitment_jobs j WHERE j.brand_id=hr.brand_id AND j.hiring_request_id=hr.id
                    )) ready_to_convert,
                    SUM(hr.status='rejected') rejected,
                    SUM(hr.status='cancelled') cancelled,
                    SUM(hr.status IN ('submitted','under_review','approved') AND hr.required_by_date IS NOT NULL AND hr.required_by_date < CURDATE()) overdue
             FROM hrms_hiring_requests hr WHERE {$where}",
            $params
        );

        $params = array($brandId);
        $where = 'hr.brand_id=? AND hr.status IN (\'submitted\',\'under_review\',\'approved\')' . $this->hiringScopeSql($scopeMode, $actorUserId, $params, 'hr');
        $items = $this->fetchAll(
            "SELECT hr.id,hr.request_title,hr.status,hr.vacancies,hr.required_by_date,hr.created_at,
                    hr.intake_completed_at,hr.is_plan_exception,hr.exception_type,
                    d.department_name,des.designation_name,u.display_name requested_by_name
             FROM hrms_hiring_requests hr
             LEFT JOIN hrms_departments d ON d.id=hr.department_id AND d.brand_id=hr.brand_id
             LEFT JOIN hrms_designations des ON des.id=hr.designation_id AND des.brand_id=hr.brand_id
             LEFT JOIN hrms_users u ON u.id=hr.requested_by_user_id AND u.brand_id=hr.brand_id
             WHERE {$where}
             ORDER BY CASE hr.status WHEN 'submitted' THEN 0 WHEN 'under_review' THEN 1 ELSE 2 END,
                      COALESCE(hr.required_by_date,'9999-12-31') ASC, hr.created_at ASC
             LIMIT 8",
            $params
        );

        return array('summary' => $summary ?: array(), 'items' => $items);
    }

    private function jobHealth($brandId, int $actorUserId, bool $all): array
    {
        $params = array($brandId);
        $where = 'j.brand_id=?' . $this->jobScopeSql($all, $actorUserId, $params, 'j');
        $summary = $this->fetchOne(
            "SELECT COUNT(*) total,
                    SUM(j.status='draft') draft,
                    SUM(j.status='open') open,
                    SUM(j.status='paused') paused,
                    SUM(j.status='closed') closed,
                    SUM(j.is_unplanned=1) unplanned,
                    SUM(CASE WHEN j.status IN ('open','paused') THEN j.openings ELSE 0 END) active_openings,
                    SUM(CASE WHEN j.status IN ('open','paused') THEN j.hired_count ELSE 0 END) filled
             FROM hrms_recruitment_jobs j WHERE {$where}",
            $params
        );

        $params = array($brandId);
        $where = "j.brand_id=? AND j.status IN ('open','paused')" . $this->jobScopeSql($all, $actorUserId, $params, 'j');
        $items = $this->fetchAll(
            "SELECT j.id,j.job_title,j.job_code,j.status,j.openings,j.hired_count,j.target_hire_date,j.created_at,j.is_unplanned,
                    d.department_name,rec.display_name recruiter_name,hm.display_name hiring_manager_name,
                    (SELECT COUNT(*) FROM hrms_recruitment_applications a WHERE a.brand_id=j.brand_id AND a.job_id=j.id) applications,
                    (SELECT COUNT(*) FROM hrms_recruitment_applications a WHERE a.brand_id=j.brand_id AND a.job_id=j.id AND a.application_status IN ('offer_accepted','onboarding')) joining,
                    (SELECT COUNT(*) FROM hrms_recruitment_applications a WHERE a.brand_id=j.brand_id AND a.job_id=j.id AND a.application_status='hired') application_hired
             FROM hrms_recruitment_jobs j
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             LEFT JOIN hrms_users rec ON rec.id=j.recruiter_user_id AND rec.brand_id=j.brand_id
             LEFT JOIN hrms_users hm ON hm.id=j.hiring_manager_user_id AND hm.brand_id=j.brand_id
             WHERE {$where}
             ORDER BY CASE WHEN j.target_hire_date IS NULL THEN 1 ELSE 0 END, j.target_hire_date ASC, applications DESC, j.created_at ASC
             LIMIT 8",
            $params
        );

        foreach ($items as &$item) {
            $openings = max(0, (int) ($item['openings'] ?? 0));
            $filled = max((int) ($item['hired_count'] ?? 0), (int) ($item['application_hired'] ?? 0));
            $joining = min(max(0, (int) ($item['joining'] ?? 0)), max(0, $openings - $filled));
            $item['filled_seats'] = $filled;
            $item['joining_seats'] = $joining;
            $item['recruiting_seats'] = max(0, $openings - $filled - $joining);
        }
        unset($item);

        return array('summary' => $summary ?: array(), 'items' => $items);
    }

    private function pipelineHealth($brandId, int $actorUserId, string $scopeMode): array
    {
        $params = array($brandId);
        $where = 'a.brand_id=?' . $this->applicationScopeSql($scopeMode, $actorUserId, $params, 'j');
        $summary = $this->fetchOne(
            "SELECT COUNT(*) total,
                    SUM(a.inbox_status='new') inbox_new,
                    SUM(a.application_status='applied') applied,
                    SUM(a.application_status='screening') screening,
                    SUM(a.application_status='shortlisted') shortlisted,
                    SUM(a.application_status='assessment') assessment,
                    SUM(a.application_status='interview_scheduled') interview_scheduled,
                    SUM(a.application_status='interview_completed') interview_completed,
                    SUM(a.application_status='final_review') final_review,
                    SUM(a.application_status='selected') selected,
                    SUM(a.application_status='offered') offers,
                    SUM(a.application_status IN ('offer_accepted','onboarding')) joining,
                    SUM(a.application_status='hired') hired,
                    SUM(a.application_status='on_hold') on_hold,
                    SUM(a.application_status='rejected') rejected,
                    SUM(a.application_status='withdrawn') withdrawn,
                    SUM(a.application_status NOT IN ('rejected','withdrawn','hired')) active
             FROM hrms_recruitment_applications a
             INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
             WHERE {$where}",
            $params
        );
        $summary = $summary ?: array();

        $funnel = array(
            array('key'=>'applied','label'=>'Applied','count'=>(int)($summary['applied'] ?? 0)),
            array('key'=>'review','label'=>'Under Review','count'=>(int)($summary['screening'] ?? 0)+(int)($summary['assessment'] ?? 0)),
            array('key'=>'shortlisted','label'=>'Shortlisted','count'=>(int)($summary['shortlisted'] ?? 0)),
            array('key'=>'interview','label'=>'Interview','count'=>(int)($summary['interview_scheduled'] ?? 0)+(int)($summary['interview_completed'] ?? 0)+(int)($summary['final_review'] ?? 0)),
            array('key'=>'selected','label'=>'Selected','count'=>(int)($summary['selected'] ?? 0)),
            array('key'=>'offers','label'=>'Offer','count'=>(int)($summary['offers'] ?? 0)),
            array('key'=>'joining','label'=>'Joining','count'=>(int)($summary['joining'] ?? 0)),
            array('key'=>'hired','label'=>'Hired','count'=>(int)($summary['hired'] ?? 0)),
        );
        return array('summary'=>$summary,'funnel'=>$funnel);
    }

    /**
     * Six-month recruitment trend used by the minimal analytics overview.
     * Applications are grouped by applied month; hires are grouped by the
     * stage-change month that moved the application into hired.
     */
    private function hiringTrend($brandId, int $actorUserId, string $scopeMode): array
    {
        $start = (new \DateTimeImmutable('first day of this month'))
            ->modify('-5 months')
            ->format('Y-m-01 00:00:00');

        $params = array($brandId, $start);
        $scope = $this->applicationScopeSql($scopeMode, $actorUserId, $params, 'j');
        $applicationRows = $this->fetchAll(
            "SELECT DATE_FORMAT(a.applied_at,'%Y-%m') month_key,COUNT(*) total
             FROM hrms_recruitment_applications a
             INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
             WHERE a.brand_id=? AND a.applied_at>=? {$scope}
             GROUP BY DATE_FORMAT(a.applied_at,'%Y-%m')
             ORDER BY month_key ASC",
            $params
        );

        $params = array($brandId, $start);
        $scope = $this->applicationScopeSql($scopeMode, $actorUserId, $params, 'j');
        $hireRows = $this->fetchAll(
            "SELECT DATE_FORMAT(COALESCE(a.stage_changed_at,a.updated_at,a.selected_at,a.applied_at),'%Y-%m') month_key,COUNT(*) total
             FROM hrms_recruitment_applications a
             INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
             WHERE a.brand_id=? AND a.application_status='hired'
               AND COALESCE(a.stage_changed_at,a.updated_at,a.selected_at,a.applied_at)>=? {$scope}
             GROUP BY DATE_FORMAT(COALESCE(a.stage_changed_at,a.updated_at,a.selected_at,a.applied_at),'%Y-%m')
             ORDER BY month_key ASC",
            $params
        );

        $applications = array();
        foreach ($applicationRows as $row) {
            $applications[(string) ($row['month_key'] ?? '')] = (int) ($row['total'] ?? 0);
        }

        $hires = array();
        foreach ($hireRows as $row) {
            $hires[(string) ($row['month_key'] ?? '')] = (int) ($row['total'] ?? 0);
        }

        $months = array();
        $cursor = (new \DateTimeImmutable('first day of this month'))->modify('-5 months');
        for ($i = 0; $i < 6; $i++) {
            $key = $cursor->format('Y-m');
            $months[] = array(
                'month_key' => $key,
                'label' => $cursor->format('M'),
                'applications' => (int) ($applications[$key] ?? 0),
                'hired' => (int) ($hires[$key] ?? 0),
            );
            $cursor = $cursor->modify('+1 month');
        }

        return $months;
    }

    private function interviewSummary($brandId, int $actorUserId, string $scopeMode): array
    {
        $params = array($brandId);
        $where = "i.brand_id=? AND i.status IN ('scheduled','rescheduled')";
        $where .= $this->selectionScopeSql($scopeMode, $actorUserId, $params, 'j', 'i');

        $row = $this->fetchOne(
            "SELECT
                SUM(YEARWEEK(i.interview_at,1)=YEARWEEK(CURDATE(),1)) this_week,
                SUM(DATE(i.interview_at)=CURDATE()) today
             FROM hrms_recruitment_interviews i
             INNER JOIN hrms_recruitment_jobs j ON j.id=i.job_id AND j.brand_id=i.brand_id
             WHERE {$where}",
            $params
        );

        return $row ?: array('this_week' => 0, 'today' => 0);
    }

    private function upcomingInterviews($brandId, int $actorUserId, string $scopeMode): array
    {
        $params = array($brandId);
        $where = "i.brand_id=? AND i.status IN ('scheduled','rescheduled') AND i.interview_at>=NOW() AND i.interview_at<DATE_ADD(NOW(),INTERVAL 14 DAY)";
        $where .= $this->selectionScopeSql($scopeMode, $actorUserId, $params, 'j', 'i');
        $panelCount = $this->tableExists('hrms_recruitment_interview_panelists')
            ? "(SELECT COUNT(*) FROM hrms_recruitment_interview_panelists p WHERE p.brand_id=i.brand_id AND p.interview_id=i.id AND p.status<>'removed')"
            : "CASE WHEN i.interviewer_user_id IS NULL THEN 0 ELSE 1 END";
        $scoreCount = $this->tableExists('hrms_recruitment_interview_scorecards')
            ? "(SELECT COUNT(*) FROM hrms_recruitment_interview_scorecards s WHERE s.brand_id=i.brand_id AND s.interview_id=i.id AND s.status='submitted')"
            : "CASE WHEN i.feedback IS NULL THEN 0 ELSE 1 END";

        return $this->fetchAll(
            "SELECT i.id,i.round_name,i.interview_at,i.mode,i.status,i.scorecard_due_at,
                    c.display_name candidate_name,j.job_title,d.department_name,
                    {$panelCount} panel_count,{$scoreCount} scorecard_count
             FROM hrms_recruitment_interviews i
             INNER JOIN hrms_recruitment_applications a ON a.id=i.application_id AND a.brand_id=i.brand_id
             INNER JOIN hrms_recruitment_candidates c ON c.id=i.candidate_id AND c.brand_id=i.brand_id
             INNER JOIN hrms_recruitment_jobs j ON j.id=i.job_id AND j.brand_id=i.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             WHERE {$where}
             ORDER BY i.interview_at ASC LIMIT 8",
            $params
        );
    }

    private function decisionHealth($brandId, int $actorUserId, string $scopeMode): array
    {
        $params = array($brandId);
        $scope = $this->selectionScopeSql($scopeMode, $actorUserId, $params, 'j', null);
        $summary = $this->fetchOne(
            "SELECT COUNT(*) total_ready,
                    SUM(sd.id IS NULL OR sd.decision_status='pending') pending,
                    SUM(sd.decision_status='select') selected,
                    SUM(sd.decision_status='hold') held,
                    SUM(sd.decision_status='reject') rejected
             FROM hrms_recruitment_applications a
             INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
             LEFT JOIN hrms_recruitment_selection_decisions sd ON sd.brand_id=a.brand_id AND sd.application_id=a.id
             WHERE a.brand_id=? {$scope}
               AND a.application_status IN ('interview_completed','final_review','selected')",
            $params
        );

        $params = array($brandId);
        $scope = $this->selectionScopeSql($scopeMode, $actorUserId, $params, 'j', null);
        $items = $this->fetchAll(
            "SELECT a.id application_id,a.application_status,c.display_name candidate_name,j.job_title,d.department_name,
                    COALESCE(sd.decision_status,'pending') decision_status,a.stage_changed_at
             FROM hrms_recruitment_applications a
             INNER JOIN hrms_recruitment_candidates c ON c.id=a.candidate_id AND c.brand_id=a.brand_id
             INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             LEFT JOIN hrms_recruitment_selection_decisions sd ON sd.brand_id=a.brand_id AND sd.application_id=a.id
             WHERE a.brand_id=? {$scope}
               AND a.application_status IN ('interview_completed','final_review')
               AND (sd.id IS NULL OR sd.decision_status='pending')
             ORDER BY COALESCE(a.stage_changed_at,a.updated_at,a.applied_at) ASC LIMIT 8",
            $params
        );
        return array('summary'=>$summary ?: array(),'items'=>$items);
    }

    private function offerHealth($brandId, int $actorUserId, string $scopeMode): array
    {
        $params = array($brandId);
        $where = 'o.brand_id=?' . $this->selectionScopeSql($scopeMode, $actorUserId, $params, 'j', null);
        $summary = $this->fetchOne(
            "SELECT COUNT(*) total,
                    SUM(o.offer_status='draft') draft,
                    SUM(o.approval_status='pending') pending_approval,
                    SUM(o.offer_status='sent') awaiting_response,
                    SUM(o.offer_status='sent' AND o.expires_on IS NOT NULL AND o.expires_on BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 7 DAY)) expiring_soon,
                    SUM(o.offer_status='accepted') accepted,
                    SUM(o.offer_status='rejected') rejected,
                    SUM(o.offer_status='expired') expired,
                    SUM(o.offer_status='cancelled') cancelled
             FROM hrms_recruitment_offers o
             INNER JOIN hrms_recruitment_jobs j ON j.id=o.job_id AND j.brand_id=o.brand_id
             WHERE {$where}",
            $params
        );

        $params = array($brandId);
        $where = "o.brand_id=? AND (o.approval_status='pending' OR o.offer_status='sent')" . $this->selectionScopeSql($scopeMode, $actorUserId, $params, 'j', null);
        $items = $this->fetchAll(
            "SELECT o.id,o.offer_status,o.approval_status,o.offered_ctc,o.joining_date,o.expires_on,o.offer_sent_at,
                    c.display_name candidate_name,j.job_title,d.department_name
             FROM hrms_recruitment_offers o
             INNER JOIN hrms_recruitment_candidates c ON c.id=o.candidate_id AND c.brand_id=o.brand_id
             INNER JOIN hrms_recruitment_jobs j ON j.id=o.job_id AND j.brand_id=o.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             WHERE {$where}
             ORDER BY CASE WHEN o.approval_status='pending' THEN 0 ELSE 1 END,
                      COALESCE(o.expires_on,'9999-12-31') ASC, o.created_at ASC LIMIT 8",
            $params
        );
        return array('summary'=>$summary ?: array(),'items'=>$items);
    }

    private function slaHealth($brandId, int $actorUserId, string $scopeMode): array
    {
        if (!$this->tableExists('hrms_recruitment_sla_rules')) {
            return array('summary'=>array('warning'=>0,'breached'=>0),'risks'=>array());
        }

        $params = array($brandId);
        $scope = $this->applicationScopeSql($scopeMode, $actorUserId, $params, 'j');
        $rows = $this->fetchAll(
            "SELECT a.id application_id,a.application_status,a.applied_at,a.stage_changed_at,
                    TIMESTAMPDIFF(HOUR,COALESCE(a.stage_changed_at,a.applied_at),NOW()) age_hours,
                    r.stage_label,r.warning_hours,r.target_hours,
                    c.display_name candidate_name,j.job_title,d.department_name
             FROM hrms_recruitment_applications a
             INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
             INNER JOIN hrms_recruitment_candidates c ON c.id=a.candidate_id AND c.brand_id=a.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             INNER JOIN hrms_recruitment_sla_rules r ON r.brand_id=a.brand_id AND r.stage_key=a.application_status AND r.status='active'
             WHERE a.brand_id=? {$scope}
               AND a.application_status NOT IN ('rejected','withdrawn','hired','offer_accepted')
               AND TIMESTAMPDIFF(HOUR,COALESCE(a.stage_changed_at,a.applied_at),NOW())>=r.warning_hours
             ORDER BY (TIMESTAMPDIFF(HOUR,COALESCE(a.stage_changed_at,a.applied_at),NOW())-r.target_hours) DESC,
                      COALESCE(a.stage_changed_at,a.applied_at) ASC LIMIT 12",
            $params
        );
        $warning=0; $breached=0;
        foreach($rows as &$row){
            $row['severity'] = (int)($row['age_hours'] ?? 0) >= (int)($row['target_hours'] ?? 0) ? 'breached' : 'warning';
            if($row['severity']==='breached'){$breached++;}else{$warning++;}
        }
        unset($row);
        return array('summary'=>array('warning'=>$warning,'breached'=>$breached),'risks'=>array_slice($rows,0,8));
    }

    private function sourcePerformance($brandId, int $actorUserId, string $scopeMode): array
    {
        $params = array($brandId);
        $scope = $this->applicationScopeSql($scopeMode, $actorUserId, $params, 'j');
        return $this->fetchAll(
            "SELECT COALESCE(NULLIF(a.source_channel,''),'unknown') source_key,
                    COUNT(*) applications,
                    SUM(a.application_status IN ('selected','offered','offer_accepted','hired')) progressed,
                    SUM(a.application_status='hired') hired
             FROM hrms_recruitment_applications a
             INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
             WHERE a.brand_id=? {$scope}
             GROUP BY COALESCE(NULLIF(a.source_channel,''),'unknown')
             ORDER BY applications DESC, progressed DESC LIMIT 8",
            $params
        );
    }

    private function recruiterWorkload($brandId, int $actorUserId, string $scopeMode): array
    {
        $params = array($brandId);
        $scope = $this->applicationScopeSql($scopeMode, $actorUserId, $params, 'j');
        return $this->fetchAll(
            "SELECT COALESCE(j.recruiter_user_id,0) recruiter_user_id,
                    COALESCE(u.display_name,'Unassigned') recruiter_name,
                    COUNT(DISTINCT CASE WHEN j.status IN ('open','paused') THEN j.id END) open_jobs,
                    COUNT(DISTINCT CASE WHEN a.application_status NOT IN ('rejected','withdrawn','hired') THEN a.id END) active_applications,
                    SUM(CASE WHEN a.inbox_status='new' THEN 1 ELSE 0 END) inbox_new,
                    SUM(CASE WHEN a.application_status IN ('interview_scheduled','interview_completed','final_review') THEN 1 ELSE 0 END) selection_load
             FROM hrms_recruitment_jobs j
             LEFT JOIN hrms_users u ON u.id=j.recruiter_user_id AND u.brand_id=j.brand_id
             LEFT JOIN hrms_recruitment_applications a ON a.job_id=j.id AND a.brand_id=j.brand_id
             WHERE j.brand_id=? {$scope}
             GROUP BY j.recruiter_user_id,u.display_name
             HAVING open_jobs>0 OR active_applications>0
             ORDER BY active_applications DESC,open_jobs DESC LIMIT 8",
            $params
        );
    }

    private function recentActivity($brandId, int $actorUserId, array $access): array
    {
        $types = array();
        if (!empty($access['requests'])) { $types[] = 'hiring_request'; }
        if (!empty($access['jobs'])) { $types[] = 'job'; $types[]='job_opening'; }
        if (!empty($access['applications'])) { $types[]='application'; $types[]='candidate'; }
        if (!empty($access['interviews'])) { $types[]='interview'; }
        if (!empty($access['offers'])) { $types[]='offer'; $types[]='recruitment_handoff'; }
        $types = array_values(array_unique($types));
        if (empty($types)) { return array(); }
        $marks = implode(',', array_fill(0,count($types),'?'));
        $params = array_merge(array($brandId),$types);
        $restricted = (($access['hiring_scope'] ?? 'own') !== 'all') || (($access['candidate_scope'] ?? 'assigned') !== 'all') || (($access['selection_scope'] ?? 'assigned') !== 'all');
        $actorFilter = '';
        if ($restricted) {
            if ($actorUserId <= 0) { return array(); }
            $actorFilter = ' AND t.created_by_user_id=?';
            $params[] = $actorUserId;
        }
        return $this->fetchAll(
            "SELECT t.id,t.entity_type,t.entity_id,t.action_key,t.title,t.description,t.created_at,u.display_name created_by_name
             FROM hrms_talent_activity_timeline t
             LEFT JOIN hrms_users u ON u.id=t.created_by_user_id AND u.brand_id=t.brand_id
             WHERE t.brand_id=? AND t.entity_type IN ({$marks}){$actorFilter}
             ORDER BY t.created_at DESC,t.id DESC LIMIT 12",
            $params
        );
    }

    private function attentionQueue(array $data): array
    {
        $items=array();
        $push=function($key,$label,$count,$tone,$workspace,$tab,$note) use (&$items){
            $count=(int)$count; if($count<=0){return;}
            $items[]=array('key'=>$key,'label'=>$label,'count'=>$count,'tone'=>$tone,'workspace'=>$workspace,'tab'=>$tab,'note'=>$note);
        };
        $r=$data['requests']['summary'] ?? array();
        $p=$data['pipeline']['summary'] ?? array();
        $d=$data['decisions']['summary'] ?? array();
        $o=$data['offers']['summary'] ?? array();
        $sla=$data['sla']['summary'] ?? array();
        $push('request_review','Hiring requests waiting review',(int)($r['submitted'] ?? 0)+(int)($r['under_review'] ?? 0),'warning','recruitment-hiring-jobs','requests','Review submitted hiring needs.');
        $push('intake','Approved requests awaiting intake',(int)($r['awaiting_intake'] ?? 0),'info','recruitment-hiring-jobs','requests','Complete hiring ownership and selection plan.');
        $push('inbox','New applications in inbox',(int)($p['inbox_new'] ?? 0),'info','recruitment-candidate-pipeline','inbox','Review incoming applications before progressing them.');
        $push('sla','SLA breaches',(int)($sla['breached'] ?? 0),'danger','recruitment-candidate-pipeline','pipeline','Applications have exceeded configured stage targets.');
        $push('decisions','Decision / debrief backlog',(int)($d['pending'] ?? 0),'warning','recruitment-selection-offers','decisions','Interview evidence is waiting for a final hiring decision.');
        $scorecardDue=0;
        foreach(($data['upcoming_interviews'] ?? array()) as $interview){ if((int)($interview['panel_count'] ?? 0)>(int)($interview['scorecard_count'] ?? 0)){$scorecardDue++;} }
        $push('scorecards','Upcoming interviews with feedback pending',$scorecardDue,'info','recruitment-selection-offers','interviews','Panel feedback is not complete for upcoming rounds.');
        $push('offer_approval','Offers awaiting approval',(int)($o['pending_approval'] ?? 0),'warning','recruitment-selection-offers','offers','Approval is required before sending.');
        $push('offer_expiry','Offers expiring within 7 days',(int)($o['expiring_soon'] ?? 0),'danger','recruitment-selection-offers','offers','Follow up before the response deadline.');
        usort($items,function($a,$b){$rank=array('danger'=>0,'warning'=>1,'info'=>2);$ra=$rank[$a['tone']]??3;$rb=$rank[$b['tone']]??3;return $ra===$rb?($b['count']<=>$a['count']):($ra<=>$rb);});
        return array_slice($items,0,8);
    }

    private function buildKpis(array $data): array
    {
        $w=$data['workforce']['summary'] ?? array();
        $r=$data['requests']['summary'] ?? array();
        $j=$data['jobs']['summary'] ?? array();
        $p=$data['pipeline']['summary'] ?? array();
        $i=$data['interview_summary'] ?? array();
        $o=$data['offers']['summary'] ?? array();
        $k=array();
        if(!empty($data['access']['workforce'])){$k[]=array('key'=>'need','label'=>'Unallocated Need','value'=>(int)($w['unallocated_hiring_need'] ?? 0),'note'=>'Planned seats not yet covered','icon'=>'target','tone'=>'warning','workspace'=>'recruitment-hiring-jobs','tab'=>'workforce');}
        if(!empty($data['access']['requests'])){$k[]=array('key'=>'requests','label'=>'Pending Requests','value'=>(int)($r['submitted'] ?? 0)+(int)($r['under_review'] ?? 0),'note'=>'Waiting for Recruitment review','icon'=>'inbox','tone'=>'info','workspace'=>'recruitment-hiring-jobs','tab'=>'requests');}
        if(!empty($data['access']['jobs'])){$k[]=array('key'=>'jobs','label'=>'Open Jobs','value'=>(int)($j['open'] ?? 0)+(int)($j['paused'] ?? 0),'note'=>(int)($j['active_openings'] ?? 0).' active seats','icon'=>'briefcase-business','tone'=>'primary','workspace'=>'recruitment-hiring-jobs','tab'=>'jobs');}
        if(!empty($data['access']['applications'])){$k[]=array('key'=>'pipeline','label'=>'Active Candidates','value'=>(int)($p['active'] ?? 0),'note'=>(int)($p['inbox_new'] ?? 0).' new in inbox','icon'=>'users','tone'=>'success','workspace'=>'recruitment-candidate-pipeline','tab'=>'pipeline');}
        if(!empty($data['access']['interviews'])){$k[]=array('key'=>'interviews','label'=>'Interviews','value'=>(int)($i['this_week'] ?? 0),'note'=>(int)($i['today'] ?? 0).' scheduled today','icon'=>'calendar-check-2','tone'=>'info','workspace'=>'recruitment-selection-offers','tab'=>'interviews');}
        if(!empty($data['access']['offers'])){$k[]=array('key'=>'offers','label'=>'Offers in Motion','value'=>(int)($o['pending_approval'] ?? 0)+(int)($o['awaiting_response'] ?? 0),'note'=>(int)($o['accepted'] ?? 0).' accepted','icon'=>'file-check-2','tone'=>'purple','workspace'=>'recruitment-selection-offers','tab'=>'offers');}
        return array_slice($k,0,6);
    }

    private function hiringScopeSql(string $scopeMode,int $actorUserId,array &$params,string $alias): string
    {
        if($scopeMode==='all'){return '';}
        if($actorUserId<=0){return ' AND 1=0';}
        $params[]=$actorUserId;$params[]=$actorUserId;$params[]=$actorUserId;
        return " AND ({$alias}.requested_by_user_id=? OR {$alias}.hiring_manager_user_id=? OR {$alias}.recruiter_user_id=?)";
    }

    private function jobScopeSql(bool $all,int $actorUserId,array &$params,string $alias): string
    {
        if($all){return '';}
        if($actorUserId<=0){return ' AND 1=0';}
        $params[]=$actorUserId;$params[]=$actorUserId;$params[]=$actorUserId;
        return " AND ({$alias}.recruiter_user_id=? OR {$alias}.hiring_manager_user_id=? OR {$alias}.created_by_user_id=?)";
    }

    private function applicationScopeSql(string $scopeMode,int $actorUserId,array &$params,string $jobAlias): string
    {
        if($scopeMode==='all'){return '';}
        if($actorUserId<=0){return ' AND 1=0';}
        if($scopeMode==='department'){
            $params[]=$actorUserId;
            return " AND {$jobAlias}.department_id=(SELECT hu.department_id FROM hrms_users hu WHERE hu.id=? AND hu.brand_id={$jobAlias}.brand_id LIMIT 1)";
        }
        $params[]=$actorUserId;$params[]=$actorUserId;
        return " AND ({$jobAlias}.recruiter_user_id=? OR {$jobAlias}.hiring_manager_user_id=?)";
    }

    private function selectionScopeSql(string $scopeMode,int $actorUserId,array &$params,string $jobAlias,?string $interviewAlias): string
    {
        if($scopeMode==='all'){return '';}
        if($actorUserId<=0){return ' AND 1=0';}
        if($scopeMode==='department'){
            $params[]=$actorUserId;
            return " AND {$jobAlias}.department_id=(SELECT hu.department_id FROM hrms_users hu WHERE hu.id=? AND hu.brand_id={$jobAlias}.brand_id LIMIT 1)";
        }
        if($interviewAlias!==null && $this->tableExists('hrms_recruitment_interview_panelists')){
            $params[]=$actorUserId;$params[]=$actorUserId;$params[]=$actorUserId;
            return " AND ({$jobAlias}.recruiter_user_id=? OR {$jobAlias}.hiring_manager_user_id=? OR EXISTS(SELECT 1 FROM hrms_recruitment_interview_panelists rp WHERE rp.brand_id={$interviewAlias}.brand_id AND rp.interview_id={$interviewAlias}.id AND rp.user_id=? AND rp.status<>'removed'))";
        }
        $params[]=$actorUserId;$params[]=$actorUserId;
        return " AND ({$jobAlias}.recruiter_user_id=? OR {$jobAlias}.hiring_manager_user_id=?)";
    }
}
