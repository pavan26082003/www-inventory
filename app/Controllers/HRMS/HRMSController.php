<?php

namespace App\Controllers\HRMS;

use App\Models\HRMS\HRMSEmployeeModel;
use App\Models\HRMS\HRMSDashboardModel;
use App\Models\HRMS\HRMSAppraisalsModel;
use App\Models\HRMS\HRMSLogsMonitoringModel;
use App\Models\HRMS\HRMSPerformanceRulesModel;
use App\Models\HRMS\HRMSWorkHiveModel;
use App\Models\HRMS\Recruitment\WorkforcePlanModel;
use App\Models\HRMS\Recruitment\JobOpeningModel;
use App\Services\HRMS\Recruitment\RecruitmentPermissionResolver;
use App\Services\HRMS\ExitManagement\ExitPermissionResolver;

class HRMSController extends HRMSBaseController
{
    protected HRMSEmployeeModel $employeeModel;
    protected HRMSDashboardModel $dashboardModel;

    public function __construct()
    {
        parent::__construct();
        $this->employeeModel = new HRMSEmployeeModel();
        $this->dashboardModel = new HRMSDashboardModel();
    }

    public function index()
    {
        $loginResult = $this->requireHrmsLogin();

        if ($loginResult !== true) {
            return $loginResult;
        }

        $brandId = $this->getHrmsBrandId();
        $userId = $this->getHrmsUserId();

        $summary = $this->employeeModel->get_dashboard_summary($userId, $brandId);

        return $this->renderHrmsShell(
            $this->getHrmsBaseViewData([
                "page_title"        => "HRMS Admin",
                "active_module"     => "dashboard",
                "dashboard_summary" => $summary,
            ])
        );
    }

    public function admin()
    {
        return $this->index();
    }

    /**
     * One bounded batch after this request's Factor and HRMS access checks.
     * The response has no identity rows.
     */
    public function gridSyncContinue()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->hrmsJsonError('GRID synchronization must be a POST.', 405);
        }
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }
        $csrfError = $this->requireGridSyncCsrf();
        if ($csrfError) {
            return $csrfError;
        }
        $denied = $this->requireAnyHrmsPermission(array('users.identity.view', 'factor_assets.manage'));
        if ($denied) {
            return $denied;
        }
        $scope = $this->gridManualScope(true);
        if ($scope === null) {
            return $this->hrmsJsonError('Your Factor authorization does not include a company branch for GRID synchronization.', 403);
        }
        try {
            $step = \App\Services\Grid\GridIdentitySync::scopedBatch($scope, false);
        } catch (\Throwable $e) {
            log_message('error', 'HRMS GRID sync continue failed: ' . $e->getMessage());
            return $this->hrmsJsonError('GRID synchronization could not run.', 500);
        }
        return $this->hrmsJsonSuccess(array(
            'pending' => !empty($step['pending']),
            'retry_after' => (int) ($step['retry_after'] ?? 0),
            'result' => (string) ($step['result'] ?? ''),
        ), 'GRID synchronization continued.');
    }

    /** Counts for an identity administrator. Ordinary employees are refused. */
    public function gridSyncStatus()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }
        $denied = $this->requireAnyHrmsPermission(array('users.identity.view', 'factor_assets.manage'));
        if ($denied) {
            return $denied;
        }
        $scope = $this->gridManualScope(true);
        if ($scope === null) {
            return $this->hrmsJsonError('Your Factor authorization does not include a company branch for GRID synchronization.', 403);
        }
        $state = \App\Services\Grid\GridIdentitySync::manualSnapshot($scope);
        unset($state['last_batch_ids'], $state['conflicts']);
        return $this->hrmsJsonSuccess($state, 'GRID synchronization status.');
    }

    /** Clears temporary holds. Identity administrators and the service API only. */
    public function gridSyncRetry()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->hrmsJsonError('GRID synchronization retry must be a POST.', 405);
        }
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }
        $csrfError = $this->requireGridSyncCsrf();
        if ($csrfError) {
            return $csrfError;
        }
        $denied = $this->requireAnyHrmsPermission(array('users.identity.view', 'factor_assets.manage'));
        if ($denied) {
            return $denied;
        }
        $scope = $this->gridManualScope(false);
        if ($scope === null) {
            return $this->hrmsJsonError('Your Factor authorization does not include a company branch for GRID synchronization.', 403);
        }
        try {
            $step = \App\Services\Grid\GridIdentitySync::scopedBatch($scope, true);
        } catch (\Throwable $e) {
            log_message('error', 'HRMS GRID sync retry failed: ' . $e->getMessage());
            return $this->hrmsJsonError('GRID synchronization retry could not run.', 500);
        }
        return $this->hrmsJsonSuccess(array(
            'pending' => !empty($step['pending']),
            'retry_after' => (int) ($step['retry_after'] ?? 0),
            'result' => (string) ($step['result'] ?? ''),
            'filled' => (int) ($step['last_filled'] ?? 0),
            'conflict_count' => (int) ($step['conflict_count'] ?? 0),
            'last_error' => (string) ($step['last_error'] ?? ''),
        ), 'GRID synchronization retry finished.');
    }

    /**
     * @param bool $allowCached
     * @return array<string,mixed>|null
     */
    private function gridManualScope($allowCached)
    {
        $context = $this->getHrmsContext();
        if (empty($context['can_login'])) {
            return null;
        }
        $actorId = (int) ($context['hrms_user_id'] ?? 0);
        $factorId = (int) ($context['factor_user_id'] ?? 0);
        $platform = false;
        if ($factorId > 0) {
            try {
                $platform = (new \App\Services\HRMS\Authorization\FactorApiV1Client())->isControlCenterSuperAdmin($factorId);
            } catch (\Throwable $e) {
                log_message('error', 'GRID platform authorization could not be verified.');
                $platform = false;
            }
        }
        if ($allowCached && function_exists('session')) {
            $cached = session()->get('hrms_grid_manual_scope');
            if (is_array($cached)
                && (int) ($cached['actor_id'] ?? 0) === $actorId
                && !empty($cached['platform']) === $platform
                && (int) ($cached['expires'] ?? 0) > time()) {
                return array(
                    'platform' => $platform,
                    'brand_id' => (string) ($cached['brand_id'] ?? ''),
                    'branches' => isset($cached['branches']) && is_array($cached['branches']) ? $cached['branches'] : array(),
                );
            }
        }
        if ($platform) {
            $scope = array('platform' => true, 'brand_id' => '', 'branches' => array());
        } else {
            $brand = \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? $this->getHrmsBrandId());
            $branch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($context['branch_id'] ?? '');
            $assignment = (new \App\Services\HRMS\Employees\EmployeeAssignmentScopeService())
                ->resolve($brand, $actorId, $branch);
            if (empty($assignment['ok'])) {
                return null;
            }
            $branches = array();
            foreach ((array) ($assignment['authorized_branch_ids'] ?? array()) as $branchId) {
                $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($branchId);
                if ($branchId !== '') {
                    $branches[$branchId] = $branchId;
                }
            }
            if (!$branches) {
                return null;
            }
            $scope = array(
                'platform' => false,
                'brand_id' => (string) ($assignment['brand_id'] ?? $brand),
                'branches' => array_values($branches),
            );
        }
        if (function_exists('session')) {
            session()->set('hrms_grid_manual_scope', array(
                'actor_id' => $actorId,
                'platform' => !empty($scope['platform']),
                'brand_id' => (string) ($scope['brand_id'] ?? ''),
                'branches' => $scope['branches'],
                'expires' => time() + 600,
            ));
        }
        return $scope;
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|null
     */
    private function requireGridSyncCsrf()
    {
        try {
            \Config\Services::security()->verify($this->request);
        } catch (\Throwable $e) {
            return $this->hrmsJsonError('CSRF token is invalid.', 403);
        }
        return null;
    }

    /**
     * Lists companies Factor already authorized for this signed-in user.
     * Selecting one returns to HRMS with a validated brand hint.
     */
    public function companies()
    {
        if (!$this->login_user || empty($this->login_user->id)) {
            return $this->requireHrmsLogin();
        }

        $context = $this->getHrmsContext();
        $companies = array();
        foreach ((array) ($context['accessible_brands'] ?? array()) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $brandId = \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? '');
            if ($brandId === '' || isset($companies[$brandId])) {
                continue;
            }
            $label = trim((string) ($row['brand_name'] ?? ''));
            $companies[$brandId] = $label !== '' ? $label : $brandId;
        }

        if (!$companies) {
            return $this->hrmsAccessDeniedPage($context);
        }

        $links = array();
        foreach ($companies as $brandId => $label) {
            $links[] = array(
                'label' => $label,
                'url' => function_exists('get_uri')
                    ? get_uri('hrms/admin') . '?brand_id=' . rawurlencode($brandId)
                    : '/index.php/hrms/admin?brand_id=' . rawurlencode($brandId),
            );
        }

        return $this->response->setBody(view('Hrms/pages/access_companies', array(
            'companies' => $links,
            'home_url' => function_exists('get_uri') ? get_uri('') : '/',
        )));
    }

    public function context()
    {
        $loginError = $this->requireHrmsAjaxLogin();

        if ($loginError) {
            return $loginError;
        }

        return $this->hrmsJsonSuccess($this->getHrmsContext(), 'HRMS context loaded.');
    }

    public function page($page = "dashboard")
    {
        $loginError = $this->requireHrmsAjaxLogin();

        if ($loginError) {
            return $loginError;
        }

        $page = $this->normalizeHrmsPageKey($page);
        if ($page === 'company-setup') {
            $page = 'dashboard';
        }

        // Recruitment V2 preview hashes render their isolated V2 views.

        $allowedPages = [
            "dashboard",
            "employee-list",
            "employee-details",
            "department-details",
            "designation-details",
            "departments",
            "designations",
            "attendance-settings",
            "daily-attendance",
            "monthly-attendance",
            "manual-attendance",
            "attendance-workbench",
            "attendance-corrections",
            "device-logs",
            "face-logs",
            "activity-logs",
            "company-rules",
            "attendance-rules",
            "calendar-off-days",
            "payroll",
            "payroll-overview",
            "process-payroll",
            "process-payroll-v2",
            "salary-structure",
            "payroll-records",
            "attendance-reports",
            "employee-reports",
            "payroll-reports",
            "late-leave-reports",
            "messages",
            "settings",
            "roles-permissions",
            "employee-careers",
            "my-interviews",
            "recruitment-v2-overview",
            "recruitment-v2-hiring",
            "recruitment-v2-candidates",
            "recruitment-v2-employee-careers",
            "recruitment-dashboard",
            "recruitment-jobs",
            "recruitment-candidates",
            "recruitment-onboarding",
            "recruitment-onboarding-workspace",
            "recruitment-hiring-jobs",
            "recruitment-job-details",
            "recruitment-candidate-pipeline",
            "recruitment-selection-offers",
            "recruitment-setup",
            "exit-management-v2",
            "employee-relations-v2",

            "hr-cases-overview",
            "hr-cases-cases",
            "hr-cases-my-actions",
            "hr-cases-investigations",
            "hr-cases-decisions",
            "hr-cases-administration",
            // Legacy hashes → same dashboard (compatibility)
            "hr-cases-my",
            "hr-cases-manager",
            "hr-cases-inbox",
            "hr-cases-insights",
            "hr-cases-settings",
            "hr-cases-audit",

            "appraisals", // legacy leaderboard route kept temporarily
            "appraisal-overview",
            "appraisal-self-review",
            "appraisal-team-reviews",
            "appraisal-approval-desk",
            "appraisal-cycles",
            "appraisal-form-templates",
            "appraisal-calibration",
            "appraisal-final-results",
            "appraisal-history",
            "appraisal-reports",
            "appraisal-settings",
            "appraisal-dashboard",
            "my-appraisal",
            "team-appraisals",
            "appraisal-setup",
            "review-finalize",
            "appreciation",
            "work-hive",
            "field-operations",
            "performance-rules",
        ];
        if (!in_array($page, $allowedPages, true)) {
            return $this->hrmsHtmlError("HRMS page not found: " . $page, 404);
        }

        // added this for role and permission //start
        $pagePermissionMap = array(
            'dashboard'              => array('dashboard.view'),
            'employee-list'          => array('users.view'),
            'employee-details'       => array('users.view'),
            'department-details'     => array('departments.view'),
            'designation-details'    => array('designations.view'),
            'departments'            => array('departments.view'),
            'designations'           => array('designations.view'),
            'attendance-settings'    => array('organization_rules.view', 'attendance.settings.view', 'settings.view'),
            'branches'               => array('branches.view'),
            'daily-attendance'       => array('attendance.daily.view'),
            'monthly-attendance'     => array('attendance.monthly.view'),
            'manual-attendance'      => array('attendance.manual.view'),
            'attendance-workbench' => array('attendance.corrections.view', 'attendance.workbench.view'),
            'attendance-corrections' => array('attendance.corrections.view'),
            'device-logs'            => array('device_logs.view', 'logs.device.view'),
            'face-logs'              => array('face_logs.view', 'logs.face.view'),
            'activity-logs'          => array('activity_logs.view', 'user_activity_logs.view', 'logs.activity.view'),
            'company-rules'          => array('organization_rules.view'),
            'attendance-rules'       => array('organization_rules.view'),
            'calendar-off-days'      => array('organization_rules.view'),
            'payroll'                => array('payroll.view', 'payroll.process'),
            'payroll-overview'       => array('payroll.view'),
            'process-payroll'        => array('payroll.process'),
            'process-payroll-v2'     => array('payroll.process'),
            'salary-structure'       => array('payroll.view'),
            'payroll-records'        => array('payroll.view'),
            'attendance-reports'     => array('attendance.reports.view', 'attendance.reports.download'),
            'employee-reports'       => array('reports.employee.view', 'employee.reports.view'),
            'payroll-reports'        => array('payroll.reports.view', 'payroll.reports.download'),
            'late-leave-reports'     => array('attendance.reports.view', 'late_leave_reports.view'),
            'messages'               => array('messages.view'),
            'settings'               => array('settings.view'),
            'roles-permissions'      => array('roles_permissions.view'),
            'recruitment-v2-overview' => array('recruitment.dashboard.view','recruitment.view','recruitment.manage'),
            'recruitment-v2-hiring' => array('recruitment.jobs.view','recruitment.workforce.view','recruitment.sourcing.view','recruitment.view','recruitment.manage'),
            'recruitment-v2-candidates' => array('recruitment.candidates.view','recruitment.candidates.manage','recruitment.applications.view','recruitment.applications.manage','recruitment.view','recruitment.manage'),
            'recruitment-dashboard'  => array('recruitment.dashboard.view','recruitment.workforce.view','recruitment.workforce.manage','recruitment.jobs.view','recruitment.jobs.manage','recruitment.applications.view','recruitment.applications.manage','recruitment.candidates.view','recruitment.candidates.manage','recruitment.interviews.view','recruitment.interviews.manage','recruitment.decisions.view','recruitment.decisions.manage','recruitment.offers.view','recruitment.offers.manage','recruitment.setup.view','recruitment.setup.manage','recruitment.view','recruitment.manage'),
            'recruitment-jobs'       => array('recruitment.jobs.view', 'recruitment.jobs.manage', 'recruitment.view', 'recruitment.manage'),
            'recruitment-candidates' => array('recruitment.candidates.view', 'recruitment.candidates.manage', 'recruitment.applications.view', 'recruitment.applications.manage', 'recruitment.view', 'recruitment.manage'),
            'recruitment-onboarding' => array('recruitment.onboarding.view', 'recruitment.onboarding.manage', 'recruitment.documents.verify', 'recruitment.identity.verify', 'recruitment.requirements.waive', 'recruitment.employee.convert', 'recruitment.onboarding.documents.verify', 'recruitment.onboarding.identity.verify', 'recruitment.onboarding.readiness.approve', 'recruitment.onboarding.convert', 'recruitment.view', 'recruitment.manage'),
            'recruitment-onboarding-workspace' => array('recruitment.onboarding.view', 'recruitment.onboarding.manage', 'recruitment.documents.verify', 'recruitment.identity.verify', 'recruitment.requirements.waive', 'recruitment.employee.convert', 'recruitment.onboarding.documents.verify', 'recruitment.onboarding.identity.verify', 'recruitment.onboarding.readiness.approve', 'recruitment.onboarding.convert', 'recruitment.view', 'recruitment.manage'),
            'recruitment-hiring-jobs' => array(
                'recruitment.view',
                'recruitment.manage',
                'departments.view',
                'departments.manage'
            ),
            'recruitment-job-details' => array(
                'recruitment.jobs.view',
                'recruitment.jobs.manage',
                'recruitment.view',
                'recruitment.manage'
            ),

            'recruitment-candidate-pipeline' => array('recruitment.candidates.view', 'recruitment.candidates.manage', 'recruitment.applications.view', 'recruitment.applications.manage', 'recruitment.interviews.view', 'recruitment.interviews.manage', 'recruitment.decisions.view', 'recruitment.decisions.manage', 'recruitment.offers.view', 'recruitment.offers.manage', 'recruitment.candidate_pool.view', 'recruitment.candidate_pool.manage', 'recruitment.view', 'recruitment.manage'),
            'recruitment-selection-offers' => array('recruitment.interviews.view','recruitment.interviews.manage','recruitment.interviews.scorecard','recruitment.decisions.view','recruitment.decisions.manage','recruitment.offers.view','recruitment.offers.manage','recruitment.offers.approve','recruitment.offers.send','recruitment.view','recruitment.manage'),
            'recruitment-setup' => array('recruitment.setup.view','recruitment.setup.manage','recruitment.forms.manage','recruitment.careers.manage','recruitment.workflows.manage','recruitment.interview_kits.manage','recruitment.templates.manage','recruitment.offer_templates.manage','recruitment.communications.manage','recruitment.referrals.manage','recruitment.sources.manage','recruitment.sla.manage','recruitment.view','recruitment.manage'),
            'exit-management-v2' => array('exit.view','exit.manage','exit.cases.view','exit.cases.create','exit.cases.approve','exit.cases.complete','exit.workbench.view','exit.clearance.manage','exit.settlement.manage','exit.settings.view','exit.settings.manage','exit.insights.view'),
            'employee-relations-v2' => array('hr_cases.manage','hr_cases.triage','hr_cases.assign','hr_cases.investigate','hr_cases.decide','hr_cases.view','hr_cases.insights.view'),

            'hr-cases-overview' => array('hr_cases.manage','hr_cases.triage','hr_cases.assign','hr_cases.insights.view'),
            'hr-cases-cases' => array('hr_cases.self.view','hr_cases.self.create','hr_cases.manager.view','hr_cases.manager.create','hr_cases.view','hr_cases.triage','hr_cases.assign','hr_cases.manage'),
            'hr-cases-my-actions' => array('hr_cases.view','hr_cases.triage','hr_cases.assign','hr_cases.investigate','hr_cases.evidence.manage','hr_cases.findings.manage','hr_cases.decide','hr_cases.approve','hr_cases.manage'),
            'hr-cases-investigations' => array('hr_cases.investigate','hr_cases.evidence.manage','hr_cases.findings.manage','hr_cases.view','hr_cases.manage'),
            'hr-cases-decisions' => array('hr_cases.decide','hr_cases.approve','hr_cases.view','hr_cases.manage'),
            'hr-cases-administration' => array('hr_cases.settings.manage','hr_cases.audit.view','hr_cases.manage'),
            // Legacy page ACL (bookmarks / old links)
            'hr-cases-my' => array('hr_cases.self.view','hr_cases.self.create','hr_cases.view','hr_cases.manage'),
            'hr-cases-manager' => array('hr_cases.manager.view','hr_cases.manager.create','hr_cases.view','hr_cases.manage'),
            'hr-cases-inbox' => array('hr_cases.triage','hr_cases.assign','hr_cases.view','hr_cases.manage'),
            'hr-cases-insights' => array('hr_cases.insights.view','hr_cases.view','hr_cases.manage','hr_cases.triage','hr_cases.assign'),
            'hr-cases-settings' => array('hr_cases.settings.manage','hr_cases.manage'),
            'hr-cases-audit' => array('hr_cases.audit.view','hr_cases.manage'),

            'appraisals'             => array('appraisals.view', 'appraisals.manage', 'appreciation.view'), // legacy leaderboard
            'appraisal-dashboard'    => array('appraisals.overview.view', 'appraisals.results.view_all', 'appraisals.results.publish', 'appraisals.cycles.view', 'appraisals.manage'),
            'my-appraisal'           => array('appraisals.self_review.view', 'appraisals.results.view_own', 'appraisals.overview.view'),
            'team-appraisals'        => array('appraisals.team_reviews.view', 'appraisals.team_reviews.manage', 'appraisals.results.view_team', 'appraisals.results.view_all'),
            'appraisal-setup'        => array('appraisals.cycles.view', 'appraisals.cycles.manage', 'appraisals.templates.view', 'appraisals.templates.manage', 'appraisals.settings.view', 'appraisals.settings.manage', 'appraisals.manage'),
            'review-finalize'        => array('appraisals.approvals.view', 'appraisals.approvals.manage', 'appraisals.approvals.department.manage', 'appraisals.approvals.management.manage', 'appraisals.calibration.view', 'appraisals.calibration.manage', 'appraisals.results.publish', 'appraisals.results.manage', 'appraisals.results.view_all', 'appraisals.manage'),
            'appraisal-overview'     => array('appraisals.overview.view'),
            'appraisal-self-review'  => array('appraisals.self_review.view'),
            'appraisal-team-reviews' => array('appraisals.team_reviews.view', 'appraisals.team_reviews.manage'),
            'appraisal-approval-desk' => array('appraisals.approvals.view', 'appraisals.approvals.manage', 'appraisals.approvals.department.manage', 'appraisals.approvals.management.manage', 'appraisals.calibration.view', 'appraisals.calibration.manage', 'appraisals.results.publish', 'appraisals.manage'),
            'appraisal-cycles'       => array('appraisals.cycles.view', 'appraisals.cycles.manage'),
            'appraisal-form-templates' => array('appraisals.templates.view', 'appraisals.templates.manage'),
            'appraisal-calibration'  => array('appraisals.calibration.view', 'appraisals.calibration.manage'),
            'appraisal-final-results' => array('appraisals.results.view_own', 'appraisals.results.view_team', 'appraisals.results.view_all', 'appraisals.results.publish'),
            'appraisal-history' => array('appraisals.results.view_own', 'appraisals.results.view_team', 'appraisals.results.view_all', 'appraisals.overview.view', 'appraisals.manage'),
            'appraisal-reports' => array('appraisals.results.view_all', 'appraisals.results.publish', 'appraisals.cycles.view', 'appraisals.manage'),
            'appraisal-settings'     => array('appraisals.settings.view', 'appraisals.settings.manage'),
            'appreciation'           => array('appreciation.view', 'appraisals.view', 'appraisals.manage'),
            'work-hive'              => array('work_hive.view', 'work_hive.sync', 'work_hive.approve', 'recruitment.manage'),
            'field-operations'       => array('field_operations.view', 'field_operations.manage'),
            'performance-rules'      => array('settings.view', 'settings.manage', 'work_hive.sync', 'work_hive.approve', 'appraisals.manage'),
        );

        // Recruitment pages use the exact same intent aliases as their APIs.
        // This prevents direct page gates from disagreeing with
        // RecruitmentPermissionResolver for scoped/non-admin personas.
        $recruitmentPageIntentMap=array(
            'recruitment-v2-overview'=>array('dashboard.view','jobs.view','applications.view','candidates.view'),
            'recruitment-v2-hiring'=>array('jobs.view','workforce.view','sourcing.view'),
            'recruitment-v2-candidates'=>array('candidates.view','applications.view'),
            'recruitment-dashboard'=>array('dashboard.view','workforce.view','jobs.view','applications.view','candidates.view','interviews.view','decisions.view','offers.view','setup.view'),
            'recruitment-jobs'=>array('jobs.view'),
            'recruitment-candidates'=>array('candidates.view','applications.view'),
            'recruitment-onboarding'=>array('onboarding.view'),
            'recruitment-onboarding-workspace'=>array('onboarding.view'),
            'recruitment-hiring-jobs'=>array('workforce.view','jobs.view','sourcing.view'),
            'recruitment-job-details'=>array('jobs.view'),
            'recruitment-candidate-pipeline'=>array('candidates.view','applications.view','interviews.view','decisions.view','offers.view','candidate_pool.view'),
            'recruitment-selection-offers'=>array('interviews.view','decisions.view','offers.view'),
            'recruitment-setup'=>array('setup.view'),
        );
        $recruitmentPageAllowed=null;
        if(isset($recruitmentPageIntentMap[$page])){
            $recruitmentPageAllowed=false;$permissions=$this->getHrmsPermissions();
            foreach($recruitmentPageIntentMap[$page] as $intent){if(RecruitmentPermissionResolver::can($permissions,$intent)){$recruitmentPageAllowed=true;break;}}
        }

        if (isset($pagePermissionMap[$page]) && ($recruitmentPageAllowed===false || ($recruitmentPageAllowed===null && !$this->hrmsPageHasAnyPermission($pagePermissionMap[$page])))) {
            $selfServicePages = array(
                'appraisal-dashboard',
                'my-appraisal',
                'appraisal-overview',
                'appraisal-self-review',
                'appraisal-final-results',
                'appraisal-history',
                'appraisals',
                'employee-details',
            );
            if (!in_array($page, $selfServicePages, true) || (int) $this->getHrmsUserId() <= 0) {
                return $this->hrmsHtmlError('You do not have permission to open this HRMS page.', 403);
            }
        }
        // end

        $viewData = $this->getHrmsBaseViewData([
            "page_title"  => ucwords(str_replace("-", " ", $page)),
            "active_page" => $page,
            "module_key"  => $page,
        ]);

        $appraisalWorkspaces = $this->appraisalWorkspaceRegistry();
        $legacyCompat = $this->appraisalLegacyCompatMap();

        // Five consolidated appraisal workspaces (canonical Appraisals UI).
        if (isset($appraisalWorkspaces[$page])) {
            $workspaceData = $this->buildAppraisalWorkspaceData($page, $appraisalWorkspaces[$page]);
            if (empty($workspaceData['appraisal_workspace']['tabs'])) {
                return $this->hrmsHtmlError('You do not have permission to open any section in this appraisal workspace.', 403);
            }
            $viewData = $this->getHrmsBaseViewData(array_merge($viewData, $workspaceData, array('workspace_embed' => true)));
            return $this->renderHrmsPartial((string) $appraisalWorkspaces[$page]['view'], $viewData);
        }

        // Legacy appraisal hashes open the matching consolidated workspace + tab.
        $compat = null;
        if ($page === 'appraisal-final-results') {
            $compat = $this->resolveFinalResultsCompatWorkspace();
        } elseif (isset($legacyCompat[$page])) {
            $compat = $legacyCompat[$page];
        }
        if (is_array($compat) && isset($appraisalWorkspaces[$compat['workspace']])) {
            $wsKey = (string) $compat['workspace'];
            $workspaceData = $this->buildAppraisalWorkspaceData($wsKey, $appraisalWorkspaces[$wsKey], (string) ($compat['tab'] ?? ''));
            if (!empty($workspaceData['appraisal_workspace']['tabs'])) {
                $viewData = $this->getHrmsBaseViewData(array_merge($viewData, $workspaceData, array('workspace_embed' => true)));
                return $this->renderHrmsPartial((string) $appraisalWorkspaces[$wsKey]['view'], $viewData);
            }
        }

        $appraisalWorkflowPages = $this->appraisalWorkflowPageRegistry();
        if (isset($appraisalWorkflowPages[$page])) {
            $definition = $appraisalWorkflowPages[$page];
            $viewData = $this->getHrmsBaseViewData(array_merge(
                $viewData,
                $this->buildAppraisalWorkflowPageData($page, $definition)
            ));

            return $this->renderHrmsPartial((string) $definition['view'], $viewData);
        }

        // Recruitment V2: clean isolated views. All data loads through /recruitment-v2 APIs.
        $recruitmentV2Views = array(
            'recruitment-v2-overview' => array('title' => 'Recruitment', 'view' => 'recruitment-v2/overview'),
            'recruitment-v2-hiring' => array('title' => 'Hiring', 'view' => 'recruitment-v2/hiring'),
            'recruitment-v2-candidates' => array('title' => 'Candidates', 'view' => 'recruitment-v2/candidates'),
            'recruitment-v2-onboarding' => array('title' => 'Onboarding', 'view' => 'recruitment-v2/onboarding'),
            'recruitment-v2-settings' => array('title' => 'Recruitment Settings', 'view' => 'recruitment-v2/settings'),
            'recruitment-v2-employee-careers' => array('title' => 'Internal Careers', 'view' => 'recruitment-v2/employee-careers'),
        );
        if (isset($recruitmentV2Views[$page])) {
            $definition = $recruitmentV2Views[$page];
            $viewData = $this->getHrmsBaseViewData(array_merge($viewData, array(
                'page_title' => $definition['title'],
                'active_page' => $page,
                'module_key' => 'recruitment',
            )));
            return $this->renderHrmsPartial($definition['view'], $viewData);
        }

        if ($page === "my-interviews") {
            $viewData = $this->getHrmsBaseViewData(array_merge($viewData, array(
                'page_title' => 'My Interviews',
                'active_page' => 'my-interviews',
                'module_key' => 'recruitment',
            )));
            return $this->renderHrmsPartial('recruitment/my-interviews', $viewData);
        }
        if ($page === "employee-careers") {
            $viewData = $this->getHrmsBaseViewData(array_merge($viewData, array(
                'page_title' => 'Careers',
                'active_page' => 'employee-careers',
                'module_key' => 'recruitment',
            )));
            return $this->renderHrmsPartial('recruitment/employee-careers', $viewData);
        }

        if ($page === "recruitment-dashboard") {
            $recruitmentPermissions = $this->getHrmsPermissions();
            $viewData = $this->getHrmsBaseViewData(array_merge($viewData, array(
                'page_title' => 'Recruitment Dashboard',
                'active_page' => 'recruitment-dashboard',
                'module_key' => 'recruitment',
                'recruitment_dashboard_access' => array(
                    'workforce' => RecruitmentPermissionResolver::can($recruitmentPermissions, 'workforce.view'),
                    'jobs' => RecruitmentPermissionResolver::can($recruitmentPermissions, 'jobs.view'),
                    'applications' => RecruitmentPermissionResolver::can($recruitmentPermissions, 'applications.view'),
                    'interviews' => RecruitmentPermissionResolver::can($recruitmentPermissions, 'interviews.view'),
                    'decisions' => RecruitmentPermissionResolver::can($recruitmentPermissions, 'decisions.view'),
                    'offers' => RecruitmentPermissionResolver::can($recruitmentPermissions, 'offers.view'),
                    'setup' => RecruitmentPermissionResolver::can($recruitmentPermissions, 'setup.view'),
                ),
            )));
            return $this->renderHrmsPartial('recruitment/dashboard', $viewData);
        }

        if ($page === "recruitment-candidate-pipeline") {
            // Canonical Candidates: Pipeline / Inbox / Talent Pool. Keep API permissions authoritative.
            $requestedTab = strtolower(trim((string) ($this->request->getGet('tab') ?? 'pipeline')));
            $userPermissions = $this->getHrmsPermissions();
            $canApplications = RecruitmentPermissionResolver::can($userPermissions, 'applications.view')
                || RecruitmentPermissionResolver::can($userPermissions, 'candidates.view');
            $canPool = RecruitmentPermissionResolver::can($userPermissions, 'candidate_pool.view')
                || RecruitmentPermissionResolver::can($userPermissions, 'candidate_pool.manage');
            $candidateTabs = array();
            if ($canApplications) { $candidateTabs[] = 'pipeline'; $candidateTabs[] = 'inbox'; }
            if ($canPool) { $candidateTabs[] = 'talent-pool'; }
            if (!$candidateTabs) { return $this->hrmsHtmlError('You do not have permission to open Candidates.', 403); }
            // Old interview/decision/offer deep links intentionally land in the unified Pipeline.
            $activeCandidateTab = in_array($requestedTab, $candidateTabs, true) ? $requestedTab : $candidateTabs[0];
            $viewData = $this->getHrmsBaseViewData(array_merge($viewData, array(
                'page_title' => 'Candidates',
                'active_page' => 'recruitment-candidate-pipeline',
                'module_key' => 'recruitment',
                'recruitment_candidates_tab' => $activeCandidateTab,
                'recruitment_candidates_tabs' => $candidateTabs,
            )));
            return $this->renderHrmsPartial('recruitment/candidates-workspace', $viewData);
        }

        if ($page === "recruitment-onboarding-workspace") {
            $onboardingId = (int) ($this->request->getGet('id') ?? 0);
            if ($onboardingId <= 0) {
                return $this->hrmsHtmlError('Select an onboarding case to open its workspace.', 400);
            }

            $viewData = $this->getHrmsBaseViewData(array_merge($viewData, array(
                'page_title' => 'Candidate Onboarding',
                'active_page' => 'recruitment-onboarding',
                'module_key' => 'recruitment',
                'onboarding_id' => $onboardingId,
            )));
            return $this->renderHrmsPartial('recruitment/onboarding-workspace', $viewData);
        }

        if ($page === "recruitment-selection-offers") {
            // Backward-compatible page ID: legacy tabs are removed from the UI.
            // Reuse the same guarded Candidate list instead of a second workflow.
            $userPermissions = $this->getHrmsPermissions();
            if (!RecruitmentPermissionResolver::can($userPermissions, 'applications.view')
                && !RecruitmentPermissionResolver::can($userPermissions, 'candidates.view')) {
                return $this->hrmsHtmlError('You do not have permission to open Candidates.', 403);
            }
            $viewData = $this->getHrmsBaseViewData(array_merge($viewData, array(
                'page_title' => 'Candidates',
                'active_page' => 'recruitment-candidate-pipeline',
                'module_key' => 'recruitment',
                'recruitment_candidates_tab' => 'pipeline',
            )));
            return $this->renderHrmsPartial('recruitment/candidates-workspace', $viewData);
        }

        if ($page === "recruitment-setup") {
            $setupPermissions = $this->getHrmsPermissions();
            $viewData = $this->getHrmsBaseViewData(array_merge($viewData, array(
                'page_title' => 'Recruitment Setup',
                'active_page' => 'recruitment-setup',
                'module_key' => 'recruitment',
                'can_manage_recruitment_setup' => RecruitmentPermissionResolver::can($setupPermissions, 'setup.manage'),
                'can_manage_recruitment_forms' => RecruitmentPermissionResolver::can($setupPermissions, 'forms.manage'),
                'can_manage_recruitment_careers' => RecruitmentPermissionResolver::can($setupPermissions, 'careers.manage'),
                'can_manage_recruitment_workflows' => RecruitmentPermissionResolver::can($setupPermissions, 'workflows.manage'),
                'can_manage_recruitment_interview_kits' => RecruitmentPermissionResolver::can($setupPermissions, 'interview_kits.manage'),
                'can_manage_recruitment_offer_templates' => RecruitmentPermissionResolver::can($setupPermissions, 'offer_templates.manage'),
                'can_manage_recruitment_communications' => RecruitmentPermissionResolver::can($setupPermissions, 'communications.manage'),
                'can_manage_recruitment_referrals' => RecruitmentPermissionResolver::can($setupPermissions, 'referrals.manage'),
                'can_manage_recruitment_sources' => RecruitmentPermissionResolver::can($setupPermissions, 'sources.manage'),
                'can_manage_recruitment_sla' => RecruitmentPermissionResolver::can($setupPermissions, 'sla.manage'),
            )));
            return $this->renderHrmsPartial('recruitment/setup', $viewData);
        }

        if ($page === "recruitment-hiring-jobs") {
            $requestedTab = strtolower(trim((string) ($this->request->getGet('tab') ?? '')));
            // Capacity and Job Openings are now one operational Hiring Board.
            if (in_array($requestedTab, array('workforce', 'jobs', 'capacity', 'job_openings', 'requests'), true)) {
                $requestedTab = 'board';
            }

            $userPermissions = $this->getHrmsPermissions();
            $canViewWorkforce = RecruitmentPermissionResolver::can($userPermissions, 'workforce.view');
            $canViewJobs = RecruitmentPermissionResolver::can($userPermissions, 'jobs.view');
            $canViewSourcing = RecruitmentPermissionResolver::can($userPermissions, 'sourcing.view');

            $availableTabs = array();
            if ($canViewWorkforce || $canViewJobs) {
                $availableTabs[] = array('id' => 'board', 'label' => 'Hiring Board');
            }
            if ($canViewSourcing) {
                $availableTabs[] = array('id' => 'sourcing', 'label' => 'Publishing');
            }

            if (empty($availableTabs)) {
                return $this->hrmsHtmlError('You do not have permission to open the Hiring workspace.', 403);
            }

            $availableIds = array_column($availableTabs, 'id');
            $activeTab = in_array($requestedTab, $availableIds, true) ? $requestedTab : (string) $availableIds[0];
            $canManageWorkforce = RecruitmentPermissionResolver::can($userPermissions, 'workforce.manage');
            $canManageSourcing = RecruitmentPermissionResolver::can($userPermissions, 'sourcing.manage');
            $canManageJobs = RecruitmentPermissionResolver::can($userPermissions, 'jobs.manage');
            $canViewCandidates = RecruitmentPermissionResolver::can($userPermissions, 'applications.view')
                || RecruitmentPermissionResolver::can($userPermissions, 'candidates.view');

            $workspaceData = array(
                'tabs' => $availableTabs,
                'active_tab' => $activeTab,
                'can_manage_workforce' => $canManageWorkforce,
                'can_manage_sourcing' => $canManageSourcing,
                'can_manage_jobs' => $canManageJobs,
                'can_create_capacity_job' => $canManageJobs,
                'can_view_candidates' => $canViewCandidates,
            );

            $workspacePayload = array(
                'page_title' => 'Hiring',
                'active_page' => 'recruitment-hiring-jobs',
                'module_key' => 'recruitment',
                'recruitment_workspace' => $workspaceData,
            );

            if ($activeTab === 'board') {
                if ($canViewWorkforce) {
                    $headcountData = (new WorkforcePlanModel())->getPageData($this->getHrmsBrandId());
                    $workspacePayload = array_merge($workspacePayload, $headcountData);
                } else {
                    $workspacePayload['role_pipeline'] = array('summary' => array(), 'rows' => array());
                    $workspacePayload['coverage'] = array('summary' => array(), 'rows' => array());
                }

                if ($canViewJobs) {
                    $workspacePayload['hiring_jobs'] = (new JobOpeningModel())->getJobs(
                        $this->getHrmsBrandId(),
                        array('limit' => 200)
                    );
                } else {
                    $workspacePayload['hiring_jobs'] = array();
                }

                // Used only by the direct-from-approved-capacity job modal.
                $workspacePayload['recruitment_lookups'] = (new WorkforcePlanModel())->getLookups($this->getHrmsBrandId());
            }

            $viewData = $this->getHrmsBaseViewData(array_merge($viewData, $workspacePayload));
            return $this->renderHrmsPartial('recruitment/hiring-jobs', $viewData);
        }

        if ($page === "recruitment-job-details") {
            $jobId = (int) ($this->request->getGet('id') ?? $this->request->getGet('job_id') ?? 0);
            if ($jobId <= 0) {
                return $this->hrmsHtmlError('Select a job opening to view its details.', 400);
            }

            $jobDetail = (new JobOpeningModel())->getJobDetail($this->getHrmsBrandId(), $jobId);
            if (empty($jobDetail['job'])) {
                return $this->hrmsHtmlError('The requested job opening was not found.', 404);
            }

            $jobPermissions = $this->getHrmsPermissions();
            $viewData = $this->getHrmsBaseViewData(array_merge($viewData, array(
                'page_title' => 'Job Details',
                'active_page' => 'recruitment-hiring-jobs',
                'module_key' => 'recruitment',
                'job_detail' => $jobDetail,
                'can_manage_job' => RecruitmentPermissionResolver::can($jobPermissions, 'jobs.manage'),
                'can_manage_sourcing' => RecruitmentPermissionResolver::can($jobPermissions, 'sourcing.manage'),
                'can_view_candidates' => RecruitmentPermissionResolver::can($jobPermissions, 'applications.view')
                    || RecruitmentPermissionResolver::can($jobPermissions, 'candidates.view'),
            )));
            return $this->renderHrmsPartial('recruitment/job-details', $viewData);
        }


        if ($page === "department-details") {
            $departmentId = (int) ($this->request->getGet('department_id') ?? 0);
            $brandId = $this->getHrmsBrandId();
            $detailData = $this->employeeModel->getDepartmentDetailsPageData($brandId, $departmentId);
            $context = $this->getHrmsContext();
            $isHrStaff = in_array(strtolower((string) ($context['user_type'] ?? '')), array('hr', 'hr_admin'), true)
                || (bool) array_intersect(array_map('strtolower', (array) ($context['role_keys'] ?? array())), array('hr', 'hr_admin', 'human_resources'));
            $canManageDepartment = $this->hasHrmsPermission('departments.manage');
            $canAssignFromDepartment = $this->hasHrmsPermission('movements.manage')
                && ($this->isHrmsBrandAdminContext($context) || $isHrStaff);
            $staffOptions = ($canManageDepartment || $canAssignFromDepartment)
                ? $this->employeeModel->getDepartmentStaffOptions($brandId) : array();
            $viewData = $this->getHrmsBaseViewData(array_merge($viewData, $detailData, array(
                'page_title' => 'Department Details',
                'active_page' => 'departments',
                'module_key' => 'employees',
                'branchesRaw' => $this->employeeModel->getBranchesRaw($brandId),
                'allDesignations' => $this->employeeModel->getDesignationsRaw($brandId),
                'managerUsersRaw' => $staffOptions,
                'departmentStaffOptions' => $staffOptions,
                'reportingAssignmentsAvailable' => $this->employeeModel->hasReportingAssignmentHistory(),
                'detailPermissions' => array(
                    'can_manage_department' => $canManageDepartment,
                    'can_manage_designations' => $this->hasHrmsPermission('designations.manage'),
                    'can_assign_employees' => $canAssignFromDepartment,
                ),
            )));
            return $this->renderHrmsPartial('employees/department-details', $viewData);
        }

        if ($page === "designation-details") {
            $designationId = (int) ($this->request->getGet('designation_id') ?? 0);
            $brandId = $this->getHrmsBrandId();
            $detailData = $this->employeeModel->getDesignationDetailsPageData($brandId, $designationId);
            $departmentId = (int) ($detailData['designationDetail']['department_id'] ?? 0);
            $context = $this->getHrmsContext();
            $isHrStaff = in_array(strtolower((string) ($context['user_type'] ?? '')), array('hr', 'hr_admin'), true)
                || (bool) array_intersect(array_map('strtolower', (array) ($context['role_keys'] ?? array())), array('hr', 'hr_admin', 'human_resources'));
            $canAssignReporting = $this->hasHrmsPermission('movements.manage')
                && ($this->isHrmsBrandAdminContext($context) || $isHrStaff);
            $canManageDesignation = $this->hasHrmsPermission('designations.manage');
            $viewData = $this->getHrmsBaseViewData(array_merge($viewData, $detailData, array(
                'page_title' => 'Designation Details',
                'active_page' => 'designations',
                'module_key' => 'employees',
                'departmentsRaw' => $canManageDesignation ? $this->employeeModel->getDepartmentsRaw($brandId) : array(),
                'designationsRaw' => $canManageDesignation ? $this->employeeModel->getDesignationsRaw($brandId) : array(),
                'departmentStaffOptions' => $canAssignReporting ? $this->employeeModel->getActiveDepartmentEmployees($brandId, $departmentId) : array(),
                'departmentReportingLines' => $this->employeeModel->getDepartmentReportingLines($brandId, $departmentId),
                'reportingAssignmentsAvailable' => $this->employeeModel->hasReportingAssignmentHistory(),
                'detailPermissions' => array(
                    'can_manage_designation' => $canManageDesignation,
                    'can_manage_headcount' => $canManageDesignation,
                    'can_recruit' => $this->hasHrmsPermission('recruitment.jobs.manage'),
                    'can_assign_reporting' => $canAssignReporting,
                ),
            )));
            return $this->renderHrmsPartial('employees/designation-details', $viewData);
        }

        if ($page === "dashboard") {
            // Dashboard is an aggregation surface. A stale optional module must not
            // turn the whole HRMS landing page into a 500 for one audience.
            // The period filter (Today / This week / This month / Custom) arrives as ?period=&from=&to=.
            $dashboardContext = $this->getHrmsContext();
            $dashboardPeriod = strtolower(trim((string) ($this->request->getGet('period') ?? 'today')));
            if (!in_array($dashboardPeriod, array('today', 'week', 'month', 'custom'), true)) {
                $dashboardPeriod = 'today';
            }
            $dashboardContext['dashboard_period'] = $dashboardPeriod;
            $dashboardContext['dashboard_from'] = (string) ($this->request->getGet('from') ?? '');
            $dashboardContext['dashboard_to'] = (string) ($this->request->getGet('to') ?? '');
            try {
                $dashboardData = $this->dashboardModel->getDashboardData($dashboardContext);
            } catch (\Throwable $e) {
                log_message('error', 'HRMS role-aware dashboard failed: ' . $e->getMessage());
                $dashboardData = $this->dashboardModel->getFallbackDashboardData($dashboardContext);
            }

            $viewData["dashboard_data"] = $dashboardData;
            $viewData["dashboard_role"] = isset($dashboardData["audience"]) ? $dashboardData["audience"] : "admin";
            $viewData["dashboard_summary"] = isset($dashboardData["counts"]) ? $dashboardData["counts"] : array();
            $viewData["dashboard"] = $dashboardData;

            // Backward-compatible variables used directly by the existing dashboard.php view.
            $viewData["dashboardRange"] = isset($dashboardData["range_label"]) ? $dashboardData["range_label"] : "";
            $viewData["kpis"] = isset($dashboardData["kpis"]) ? $dashboardData["kpis"] : array();
            $viewData["quickActions"] = isset($dashboardData["quick_actions"]) ? $dashboardData["quick_actions"] : array();
            $viewData["requestActions"] = isset($dashboardData["request_actions"]) ? $dashboardData["request_actions"] : array();
            $viewData["leaveRequests"] = isset($dashboardData["leave_requests"]) ? $dashboardData["leave_requests"] : array();
            $viewData["corrections"] = isset($dashboardData["corrections"]) ? $dashboardData["corrections"] : array();
            $viewData["activities"] = isset($dashboardData["activities"]) ? $dashboardData["activities"] : array();
            $viewData["trend"] = isset($dashboardData["trend"]) ? $dashboardData["trend"] : array();
            $viewData["absence"] = isset($dashboardData["absence"]) ? $dashboardData["absence"] : array();
        }

        if ($page === "appraisals") {
            $appraisalsModel = new HRMSAppraisalsModel();
            $appraisalData = $appraisalsModel->getLeaderboardPageData(
                $this->getHrmsBrandId(),
                $this->appraisalFiltersFromRequest(),
                $this->getHrmsContext()
            );
            $viewData = $this->getHrmsBaseViewData(array_merge($viewData, $appraisalData));
        }

        if ($page === "work-hive") {
            $workHiveModel = new HRMSWorkHiveModel();
            $period = trim((string) ($this->request->getGet('period') ?? date('Y-m')));
            $workHiveData = $workHiveModel->getQueuePageData($this->getHrmsBrandId(), [
                'period' => $period,
                'status' => 'pending',
                'exclude_snapshots' => true,
            ]);
            $workHiveData['endpoints'] = [
                'queue_data' => site_url('hrms/admin/work-hive/queue-data'),
                'queue_detail' => site_url('hrms/admin/work-hive/queue-detail'),
                'sync' => site_url('hrms/admin/work-hive/sync'),
                'approve' => site_url('hrms/admin/work-hive/approve'),
                'reject' => site_url('hrms/admin/work-hive/reject'),
            ];
            $viewData = $this->getHrmsBaseViewData(array_merge($viewData, $workHiveData));
        }

        if ($page === "performance-rules") {
            $rulesModel = new HRMSPerformanceRulesModel();
            $rulesData = $rulesModel->getPageData($this->getHrmsBrandId());
            $rulesData['endpoints'] = [
                'data' => site_url('hrms/admin/performance-rules/data'),
                'save' => site_url('hrms/admin/performance-rules/save'),
            ];
            $viewData = $this->getHrmsBaseViewData(array_merge($viewData, $rulesData));
        }

        if ($page === "face-logs") {
            $logsModel = new HRMSLogsMonitoringModel();
            $logsData = $logsModel->getFaceLogsPageData($this->getHrmsBrandId(), $this->logsFiltersFromRequest('face'));
            $logsData['endpoints'] = [
                'data' => site_url('hrms/admin/logs/face/data'),
                'sync' => site_url('hrms/admin/attendance/device-db-sync'),
            ];
            $viewData = $this->getHrmsBaseViewData(array_merge($viewData, $logsData));
        }

        if ($page === "device-logs") {
            $logsModel = new HRMSLogsMonitoringModel();
            $logsData = $logsModel->getDeviceLogsPageData($this->getHrmsBrandId());
            $logsData['endpoints'] = [
                'data' => site_url('hrms/admin/logs/device/data'),
                'sync' => site_url('hrms/admin/attendance/device-db-sync'),
            ];
            $viewData = $this->getHrmsBaseViewData(array_merge($viewData, $logsData));
        }

        if ($page === "activity-logs") {
            $logsModel = new HRMSLogsMonitoringModel();
            $logsData = $logsModel->getActivityLogsPageData($this->getHrmsBrandId(), $this->logsFiltersFromRequest('activity'));
            $logsData['endpoints'] = [
                'data' => site_url('hrms/admin/logs/activity/data'),
            ];
            $viewData = $this->getHrmsBaseViewData(array_merge($viewData, $logsData));
        }

        return $this->renderHrmsPartial($page, $viewData);
    }



    /**
     * Five consolidated appraisal workspaces (canonical Appraisals UI).
     */
    private function appraisalWorkspaceRegistry(): array
    {
        return array(
            'appraisal-dashboard' => array(
                'title' => 'Appraisal Dashboard',
                'eyebrow' => 'Monitoring & Analytics',
                'description' => 'Operational monitoring, bottlenecks, and appraisal analytics in one workspace.',
                'view' => 'appraisals/appraisal-dashboard',
                'icon' => 'layout-dashboard',
                'tabs' => array(
                    array(
                        'id' => 'overview',
                        'label' => 'Overview',
                        'icon' => 'gauge',
                        'partial' => 'appraisal-overview',
                        'permissions' => array('appraisals.overview.view', 'appraisals.view', 'appraisals.manage'),
                        'self_service' => true,
                    ),
                    array(
                        'id' => 'analytics',
                        'label' => 'Analytics',
                        'icon' => 'chart-column',
                        'partial' => 'appraisal-reports',
                        'permissions' => array('appraisals.results.view_all', 'appraisals.results.publish', 'appraisals.cycles.view', 'appraisals.manage'),
                        'self_service' => false,
                    ),
                ),
            ),
            'my-appraisal' => array(
                'title' => 'My Appraisal',
                'eyebrow' => 'Employee Journey',
                'description' => 'Complete your current review, view published results, and browse appraisal history.',
                'view' => 'appraisals/my-appraisal',
                'icon' => 'clipboard-pen-line',
                'tabs' => array(
                    array(
                        'id' => 'current',
                        'label' => 'Current Review',
                        'icon' => 'file-pen-line',
                        'partial' => 'appraisal-self-review',
                        'permissions' => array('appraisals.self_review.view', 'appraisals.view', 'appraisals.manage'),
                        'self_service' => true,
                    ),
                    array(
                        'id' => 'result',
                        'label' => 'My Result',
                        'icon' => 'badge-check',
                        'partial' => 'appraisal-final-results',
                        'permissions' => array('appraisals.results.view_own', 'appraisals.results.view_team', 'appraisals.results.view_all', 'appraisals.results.publish', 'appraisals.view', 'appraisals.manage'),
                        'self_service' => true,
                    ),
                    array(
                        'id' => 'history',
                        'label' => 'History',
                        'icon' => 'history',
                        'partial' => 'appraisal-history',
                        'permissions' => array('appraisals.results.view_own', 'appraisals.results.view_team', 'appraisals.results.view_all', 'appraisals.overview.view', 'appraisals.manage'),
                        'self_service' => true,
                    ),
                ),
            ),
            'team-appraisals' => array(
                'title' => 'Team Appraisals',
                'eyebrow' => 'Manager Workspace',
                'description' => 'Review team submissions, complete manager reviews, and view team results.',
                'view' => 'appraisals/team-appraisals',
                'icon' => 'users-round',
                'tabs' => array(
                    array(
                        'id' => 'queue',
                        'label' => 'Review Queue',
                        'icon' => 'list-checks',
                        'partial' => 'appraisal-team-reviews',
                        'permissions' => array('appraisals.team_reviews.view', 'appraisals.team_reviews.manage', 'appraisals.manage'),
                        'self_service' => false,
                    ),
                    array(
                        'id' => 'results',
                        'label' => 'Team Results',
                        'icon' => 'award',
                        'partial' => 'appraisal-final-results',
                        'permissions' => array('appraisals.results.view_team', 'appraisals.results.view_all', 'appraisals.results.publish', 'appraisals.team_reviews.view', 'appraisals.manage'),
                        'self_service' => false,
                    ),
                ),
            ),
            'appraisal-setup' => array(
                'title' => 'Appraisal Setup',
                'eyebrow' => 'HR Configuration',
                'description' => 'Prepare cycles, form templates, and appraisal rules before publishing a cycle.',
                'view' => 'appraisals/appraisal-setup',
                'icon' => 'sliders-horizontal',
                'tabs' => array(
                    array(
                        'id' => 'cycles',
                        'label' => 'Cycles',
                        'icon' => 'calendar-range',
                        'partial' => 'appraisal-cycles',
                        'permissions' => array('appraisals.cycles.view', 'appraisals.cycles.manage', 'appraisals.manage'),
                        'self_service' => false,
                    ),
                    array(
                        'id' => 'templates',
                        'label' => 'Templates',
                        'icon' => 'layout-template',
                        'partial' => 'appraisal-form-templates',
                        'permissions' => array('appraisals.templates.view', 'appraisals.templates.manage', 'appraisals.manage'),
                        'self_service' => false,
                    ),
                    array(
                        'id' => 'settings',
                        'label' => 'Rules & Settings',
                        'icon' => 'settings-2',
                        'partial' => 'appraisal-settings',
                        'permissions' => array('appraisals.settings.view', 'appraisals.settings.manage', 'appraisals.manage'),
                        'self_service' => false,
                    ),
                ),
            ),
            'review-finalize' => array(
                'title' => 'Review & Finalize',
                'eyebrow' => 'Approval · Calibration · Results',
                'description' => 'Approve, calibrate, finalize, and publish appraisal outcomes from one queue-aware workspace.',
                'view' => 'appraisals/review-finalize',
                'icon' => 'shield-check',
                'tabs' => array(
                    array(
                        'id' => 'approval',
                        'label' => 'Approval',
                        'icon' => 'stamp',
                        'partial' => 'appraisal-approval-desk',
                        'permissions' => array('appraisals.approvals.view', 'appraisals.approvals.manage', 'appraisals.approvals.department.manage', 'appraisals.approvals.management.manage', 'appraisals.manage'),
                        'self_service' => false,
                    ),
                    array(
                        'id' => 'calibration',
                        'label' => 'Calibration',
                        'icon' => 'scale',
                        'partial' => 'appraisal-calibration',
                        'permissions' => array('appraisals.calibration.view', 'appraisals.calibration.manage', 'appraisals.manage'),
                        'self_service' => false,
                    ),
                    array(
                        'id' => 'results',
                        'label' => 'Finalize & Publish',
                        'icon' => 'lock',
                        'partial' => 'appraisal-final-results',
                        'permissions' => array('appraisals.results.publish', 'appraisals.results.manage', 'appraisals.results.view_all', 'appraisals.manage'),
                        'self_service' => false,
                    ),
                ),
            ),
        );
    }

    private function appraisalLegacyCompatMap(): array
    {
        return array(
            'appraisal-overview' => array('workspace' => 'appraisal-dashboard', 'tab' => 'overview'),
            'appraisal-reports' => array('workspace' => 'appraisal-dashboard', 'tab' => 'analytics'),
            'appraisal-self-review' => array('workspace' => 'my-appraisal', 'tab' => 'current'),
            'appraisal-history' => array('workspace' => 'my-appraisal', 'tab' => 'history'),
            'appraisal-team-reviews' => array('workspace' => 'team-appraisals', 'tab' => 'queue'),
            'appraisal-cycles' => array('workspace' => 'appraisal-setup', 'tab' => 'cycles'),
            'appraisal-form-templates' => array('workspace' => 'appraisal-setup', 'tab' => 'templates'),
            'appraisal-settings' => array('workspace' => 'appraisal-setup', 'tab' => 'settings'),
            'appraisal-approval-desk' => array('workspace' => 'review-finalize', 'tab' => 'approval'),
            'appraisal-calibration' => array('workspace' => 'review-finalize', 'tab' => 'calibration'),
        );
    }

    private function resolveFinalResultsCompatWorkspace(): array
    {
        if ($this->hrmsPageHasAnyPermission(array('appraisals.results.publish', 'appraisals.results.manage', 'appraisals.results.view_all', 'appraisals.manage'))) {
            return array('workspace' => 'review-finalize', 'tab' => 'results');
        }
        if ($this->hrmsPageHasAnyPermission(array('appraisals.results.view_team', 'appraisals.team_reviews.view', 'appraisals.team_reviews.manage'))) {
            return array('workspace' => 'team-appraisals', 'tab' => 'results');
        }
        return array('workspace' => 'my-appraisal', 'tab' => 'result');
    }

    private function buildAppraisalWorkspaceData(string $workspaceKey, array $definition, string $forcedTab = ''): array
    {
        $requestedTab = trim((string) ($this->request->getGet('tab') ?? $this->request->getGet('stage') ?? ''));
        if ($forcedTab !== '') {
            $requestedTab = $forcedTab;
        }

        $tabs = array();
        foreach ((array) ($definition['tabs'] ?? array()) as $tab) {
            if (!is_array($tab) || empty($tab['id']) || empty($tab['partial'])) {
                continue;
            }
            $perms = isset($tab['permissions']) && is_array($tab['permissions']) ? $tab['permissions'] : array();
            $allowed = empty($perms) || $this->hrmsPageHasAnyPermission($perms);
            if (!$allowed && !empty($tab['self_service']) && (int) $this->getHrmsUserId() > 0) {
                $allowed = true;
            }
            if (!$allowed) {
                continue;
            }
            $tabs[] = array(
                'id' => (string) $tab['id'],
                'label' => (string) ($tab['label'] ?? $tab['id']),
                'icon' => (string) ($tab['icon'] ?? ''),
                'partial' => (string) $tab['partial'],
            );
        }

        $activeTab = '';
        foreach ($tabs as $tab) {
            if ($requestedTab !== '' && $tab['id'] === $requestedTab) {
                $activeTab = $tab['id'];
                break;
            }
        }
        if ($activeTab === '' && !empty($tabs[0]['id'])) {
            $activeTab = (string) $tabs[0]['id'];
        }

        $out = array(
            'appraisal_workspace' => array(
                'key' => $workspaceKey,
                'title' => (string) ($definition['title'] ?? 'Appraisals'),
                'eyebrow' => (string) ($definition['eyebrow'] ?? 'Appraisals'),
                'description' => (string) ($definition['description'] ?? ''),
                'icon' => (string) ($definition['icon'] ?? 'layout-dashboard'),
                'tabs' => $tabs,
                'active_tab' => $activeTab,
            ),
            'workspace_embed' => true,
        );

        // Settings section needs server boot data (other sections load via their own APIs).
        if ($workspaceKey === 'appraisal-setup' && $activeTab === 'settings') {
            $registry = $this->appraisalWorkflowPageRegistry();
            $settingsDef = isset($registry['appraisal-settings']) ? $registry['appraisal-settings'] : array(
                'title' => 'Appraisal Settings',
                'eyebrow' => 'Workflow Settings',
                'description' => 'Configure appraisal workflow rules.',
            );
            $out = array_merge($out, $this->buildAppraisalWorkflowPageData('appraisal-settings', $settingsDef));
        }

        return $out;
    }

    /**
     * Appraisals are now controller-registered workflow pages.
     * The browser sends a route key; the controller decides the safe nested view path.
     */
    private function appraisalWorkflowPageRegistry(): array
    {
        return array(
            'appraisal-overview' => array(
                'title' => 'Appraisal Overview',
                'eyebrow' => 'Company Appraisals',
                'description' => 'Common appraisal landing page for employees, managers, HR and admins.',
                'view' => 'appraisals/appraisal-dashboard',
                'status_label' => 'Visible to all active HRMS users',
                'intent' => 'See the active cycle, your pending actions, team review progress and published results status.',
            ),
            'appraisal-self-review' => array(
                'title' => 'My Self Review',
                'eyebrow' => 'Employee Review',
                'description' => 'Employees complete their own review for the active appraisal cycle.',
                'view' => 'appraisals/my-appraisal',
                'status_label' => 'Employee self-service',
                'intent' => 'Fill ratings, comments, achievements, blockers and proof before submitting to the reviewer.',
            ),
            'appraisal-team-reviews' => array(
                'title' => 'Team Reviews',
                'eyebrow' => 'Manager Review',
                'description' => 'Managers review submitted employee self-reviews and send them to HR.',
                'view' => 'appraisals/team-appraisals',
                'status_label' => 'Manager scoped',
                'intent' => 'Review team submissions, send back changes, save manager ratings and submit to HR.',
            ),
            'appraisal-cycles' => array(
                'title' => 'Appraisal Cycles',
                'eyebrow' => 'Cycle Control',
                'description' => 'HR creates, publishes, closes and archives appraisal cycles.',
                'view' => 'appraisals/appraisal-setup',
                'status_label' => 'HR / Admin',
                'intent' => 'Create cycles with review dates, template, assignment scope and reviewer assignment rules.',
            ),
            'appraisal-form-templates' => array(
                'title' => 'Form Templates',
                'eyebrow' => 'Review Forms',
                'description' => 'Build reusable appraisal sections, questions, rating scales and weightage.',
                'view' => 'appraisals/appraisal-setup',
                'status_label' => 'HR / Admin',
                'intent' => 'Maintain templates for KRAs, competencies, behaviour, attendance and manager/HR questions.',
            ),
            'appraisal-calibration' => array(
                'title' => 'HR Calibration',
                'eyebrow' => 'Fairness Review',
                'description' => 'HR compares manager ratings and adjusts final ratings before publication.',
                'view' => 'appraisals/review-finalize',
                'status_label' => 'HR / Admin',
                'intent' => 'Normalize ratings, detect rating skew, finalize grades and approve recommendations.',
            ),
            'appraisal-final-results' => array(
                'title' => 'Final Results',
                'eyebrow' => 'Published Outcomes',
                'description' => 'Employees see own published results; managers see team results; HR sees all.',
                'view' => 'appraisals/review-finalize',
                'status_label' => 'Scoped visibility',
                'intent' => 'View final rating, grade, comments, promotion/PIP decisions and exported result records.',
            ),
            'appraisal-settings' => array(
                'title' => 'Appraisal Settings',
                'eyebrow' => 'Workflow Settings',
                'description' => 'Configure rating scales, default weights, grade mapping, PIP thresholds and visibility rules.',
                'view' => 'appraisals/appraisal-setup',
                'status_label' => 'HR / Admin',
                'intent' => 'Control appraisal behaviour independently from legacy WorkHive performance rules.',
            ),
        );
    }

    private function buildAppraisalWorkflowPageData(string $page, array $definition): array
    {
        $dbStatus = $this->appraisalWorkflowDbStatus();
        $nav = array();
        foreach ($this->appraisalWorkflowPageRegistry() as $route => $item) {
            $nav[] = array(
                'route' => $route,
                'label' => (string) ($item['title'] ?? ucwords(str_replace('-', ' ', $route))),
                'active' => $route === $page,
            );
        }

        $cards = $this->appraisalWorkflowCards($page, $dbStatus);
        $process = $this->appraisalWorkflowProcess($page);
        $settingsPageData = array();
        $settingsPayload = array();

        if ($page === 'appraisal-settings') {
            $appraisalsModel = new HRMSAppraisalsModel();
            $settingsPageData = $appraisalsModel->getSettingsPageData($this->getHrmsBrandId(), $this->getHrmsContext());
            if (!empty($settingsPageData['cards'])) {
                $cards = $settingsPageData['cards'];
            }
            $settingsPayload = $settingsPageData;
        }

        $appraisalPage = array(
            'route' => $page,
            'title' => (string) ($definition['title'] ?? 'Appraisals'),
            'eyebrow' => (string) ($definition['eyebrow'] ?? 'Appraisals'),
            'description' => (string) ($definition['description'] ?? ''),
            'status_label' => (string) ($definition['status_label'] ?? 'Workflow'),
            'intent' => (string) ($definition['intent'] ?? ''),
            'nav' => $nav,
            'cards' => $cards,
            'process' => $process,
            'db_status' => $dbStatus,
            'empty_title' => $dbStatus['schema_ready'] ? 'No appraisal records yet' : 'Appraisal workflow schema is not installed yet',
            'empty_note' => $dbStatus['schema_ready']
                ? 'Create an appraisal cycle and assign employees to begin the workflow.'
                : 'Run database/hrms_appraisals_workflow_schema.sql, then reload this page.',
            'can_manage' => $this->hasHrmsPermission('*') || $this->hasHrmsPermission('appraisals.settings.manage'),
            'endpoints' => array(
                'settings_data' => site_url('hrms/admin/appraisals/settings-data'),
                'settings_save' => site_url('hrms/admin/appraisals/settings/save'),
            ),
        );

        return array(
            'page_title' => (string) ($definition['title'] ?? 'Appraisals'),
            'active_page' => $page,
            'module_key' => 'appraisals',
            'appraisal_page' => $appraisalPage,
            'appraisal_settings_payload' => $settingsPayload,
            'appraisal_settings' => is_array($settingsPayload['settings'] ?? null) ? $settingsPayload['settings'] : array(),
            'appraisal_settings_can_manage' => !empty($settingsPayload['can_manage']) || $this->hasHrmsPermission('*') || $this->hasHrmsPermission('appraisals.settings.manage'),
        );
    }

    private function appraisalWorkflowDbStatus(): array
    {
        $required = array(
            'hrms_appraisal_cycles',
            'hrms_appraisal_templates',
            'hrms_appraisal_questions',
            'hrms_appraisal_assignments',
            'hrms_appraisal_reviews',
            'hrms_appraisal_review_answers',
            'hrms_appraisal_calibrations',
            'hrms_appraisal_final_results',
            'hrms_appraisal_settings',
            'hrms_appraisal_audit_logs',
        );

        $existing = array();
        try {
            $db = \Config\HRMS_Database::ci();
            foreach ($required as $table) {
                $existing[$table] = method_exists($db, 'tableExists') ? (bool) $db->tableExists($table) : false;
            }
        } catch (\Throwable $e) {
            foreach ($required as $table) {
                $existing[$table] = false;
            }
        }

        $missing = array();
        foreach ($existing as $table => $ok) {
            if (!$ok) {
                $missing[] = $table;
            }
        }

        return array(
            'schema_ready' => empty($missing),
            'required_tables' => $required,
            'missing_tables' => $missing,
            'existing_tables' => $existing,
        );
    }

    private function appraisalWorkflowCards(string $page, array $dbStatus): array
    {
        if (empty($dbStatus['schema_ready'])) {
            return array(
                array('label' => 'Schema Status', 'value' => 'Pending', 'note' => 'Install workflow tables'),
                array('label' => 'Missing Tables', 'value' => (string) count($dbStatus['missing_tables']), 'note' => 'SQL patch required'),
                array('label' => 'Active Cycle', 'value' => '—', 'note' => 'Unavailable until schema exists'),
                array('label' => 'Pending Actions', 'value' => '—', 'note' => 'Unavailable until schema exists'),
            );
        }

        return array(
            array('label' => 'Active Cycle', 'value' => '0', 'note' => 'No active cycle created yet'),
            array('label' => 'Assigned Employees', 'value' => '0', 'note' => 'Waiting for cycle assignment'),
            array('label' => 'Pending Reviews', 'value' => '0', 'note' => 'No submitted reviews yet'),
            array('label' => 'Published Results', 'value' => '0', 'note' => 'No published result yet'),
        );
    }

    private function appraisalWorkflowProcess(string $page): array
    {
        $common = array(
            array('label' => 'Cycle published', 'state' => 'Start'),
            array('label' => 'Employee self review', 'state' => 'Employee'),
            array('label' => 'Manager review', 'state' => 'Manager'),
            array('label' => 'HR calibration', 'state' => 'HR'),
            array('label' => 'Final result published', 'state' => 'Done'),
        );

        $map = array(
            'appraisal-overview' => $common,
            'appraisal-self-review' => array(
                array('label' => 'Open assigned cycle', 'state' => 'Step 1'),
                array('label' => 'Save draft answers', 'state' => 'Step 2'),
                array('label' => 'Submit to manager', 'state' => 'Step 3'),
                array('label' => 'Wait for final result', 'state' => 'Step 4'),
            ),
            'appraisal-team-reviews' => array(
                array('label' => 'Review submitted self reviews', 'state' => 'Step 1'),
                array('label' => 'Rate employee performance', 'state' => 'Step 2'),
                array('label' => 'Send back or submit to HR', 'state' => 'Step 3'),
            ),
            'appraisal-cycles' => array(
                array('label' => 'Create draft cycle', 'state' => 'Draft'),
                array('label' => 'Attach template and scope', 'state' => 'Setup'),
                array('label' => 'Assign employees and reviewers', 'state' => 'Assign'),
                array('label' => 'Publish cycle', 'state' => 'Live'),
            ),
            'appraisal-form-templates' => array(
                array('label' => 'Create template', 'state' => 'Draft'),
                array('label' => 'Add sections and questions', 'state' => 'Build'),
                array('label' => 'Set ratings and weights', 'state' => 'Rules'),
                array('label' => 'Activate template', 'state' => 'Ready'),
            ),
            'appraisal-calibration' => array(
                array('label' => 'Compare manager ratings', 'state' => 'Review'),
                array('label' => 'Adjust final rating', 'state' => 'Calibrate'),
                array('label' => 'Finalize grade', 'state' => 'Finalize'),
            ),
            'appraisal-final-results' => array(
                array('label' => 'HR finalizes result', 'state' => 'Final'),
                array('label' => 'Publish to employee/team', 'state' => 'Publish'),
                array('label' => 'Lock and archive result', 'state' => 'Archive'),
            ),
            'appraisal-settings' => array(
                array('label' => 'Rating scale', 'state' => 'Config'),
                array('label' => 'Weightage and grade mapping', 'state' => 'Rules'),
                array('label' => 'Visibility and reminders', 'state' => 'Policy'),
            ),
        );

        return isset($map[$page]) ? $map[$page] : $common;
    }


    private function logsFiltersFromRequest(string $type): array
    {
        $get = $this->request->getGet();
        $payload = is_array($get) ? $get : array();

        if ($type === 'face') {
            return array(
                'date' => trim((string) ($payload['date'] ?? '')),
                'status' => trim((string) ($payload['status'] ?? '')),
                'search' => trim((string) ($payload['search'] ?? '')),
                'limit' => (int) ($payload['limit'] ?? 100),
            );
        }

        return array(
            'module' => trim((string) ($payload['module'] ?? '')),
            'search' => trim((string) ($payload['search'] ?? '')),
            'limit' => (int) ($payload['limit'] ?? 50),
        );
    }


    private function appraisalFiltersFromRequest(): array
    {
        $get = $this->request->getGet();
        $post = $this->request->getPost();
        $payload = is_array($get) ? $get : array();

        if (is_array($post) && !empty($post)) {
            $payload = array_merge($payload, $post);
        }

        if (empty($payload)) {
            $raw = $this->request->getBody();
            $json = json_decode((string) $raw, true);
            if (is_array($json)) {
                $payload = $json;
            }
        }

        $appraisalsModel = new HRMSAppraisalsModel();
        $rulesModel = new HRMSPerformanceRulesModel();
        $defaultMonth = isset($payload['period_month']) && $payload['period_month'] !== ''
            ? trim((string) $payload['period_month'])
            : $appraisalsModel->getLatestAvailableMonth($this->getHrmsBrandId());
        $defaultPeriodType = (string) ($rulesModel->getRulesForBrand($this->getHrmsBrandId())['default_appraisal_period_type'] ?? 'monthly');

        return array(
            'period_type' => isset($payload['period_type']) && $payload['period_type'] !== ''
                ? trim((string) $payload['period_type'])
                : $defaultPeriodType,
            'period_month' => $defaultMonth,
            'period_year' => isset($payload['period_year']) ? trim((string) $payload['period_year']) : date('Y'),
            'quarter' => isset($payload['quarter']) ? (int) $payload['quarter'] : 0,
            'half' => isset($payload['half']) ? (int) $payload['half'] : 0,
            'period_start' => isset($payload['period_start']) ? trim((string) $payload['period_start']) : '',
            'period_end' => isset($payload['period_end']) ? trim((string) $payload['period_end']) : '',
            'branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($payload['branch_id'] ?? ''),
            'department_id' => isset($payload['department_id']) ? (int) $payload['department_id'] : 0,
            'designation_id' => isset($payload['designation_id']) ? (int) $payload['designation_id'] : 0,
            'category' => isset($payload['category']) ? trim((string) $payload['category']) : 'overall',
            'top_count' => isset($payload['top_count']) ? (int) $payload['top_count'] : 25,
        );
    }

    public function summary()
    {
        $loginError = $this->requireHrmsAjaxLogin();

        if ($loginError) {
            return $loginError;
        }

        // added this for role and permission //start
        if (!$this->hrmsPageHasAnyPermission(array('dashboard.view'))) {
            return $this->hrmsJsonError('You do not have permission to load dashboard summary.', 403);
        }
        // end

        try {
            $projection = $this->dashboardModel->getSummary($this->getHrmsContext());
            // Keep legacy summary keys, but unavailable metrics are null rather than fabricated zeros.
            $summary = array_replace(array_fill_keys(['total_employees', 'active_employees', 'login_users', 'departments', 'designations', 'branches', 'present_today', 'absent_today', 'late_today', 'on_leave', 'overtime_today', 'pending_corrections', 'payroll_pending'], null), $projection['counts'] ?? []);
            $summary['user_id'] = $this->getHrmsUserId();
            $summary['brand_id'] = $this->getHrmsBrandId();
            $summary['availability'] = $projection['availability'] ?? [];

            return $this->hrmsJsonSuccess($summary, "Dashboard summary loaded.");
        } catch (\Throwable $e) {
            log_message("error", "HRMS summary failed: " . $e->getMessage());
            return $this->hrmsJsonError("Unable to load dashboard summary.", 500);
        }
    }

    public function db_test()
    {
        if (!defined('ENVIRONMENT') || ENVIRONMENT !== 'development') {
            return $this->hrmsJsonError('Not found.', 404);
        }

        $loginError = $this->requireHrmsAjaxLogin();

        if ($loginError) {
            return $loginError;
        }

        if (!$this->isHrmsBrandAdminContext($this->getHrmsContext())) {
            return $this->hrmsJsonError('Not found.', 404);
        }

        return $this->hrmsJsonSuccess([
            "status"       => "connected",
            "brand_id"     => $this->getHrmsBrandId(),
            "hrms_user_id" => $this->getHrmsUserId(),
            "context"      => $this->getHrmsContext(),
        ], "HRMS controller and context are working.");
    }

    // added this for role and permission //start
    private function hrmsPageHasAnyPermission(array $permissionKeys): bool
    {
        foreach ($permissionKeys as $permissionKey) {
            $permissionKey = trim((string) $permissionKey);

            if ($permissionKey !== '' && $this->hasHrmsPermission($permissionKey)) {
                return true;
            }
        }

        return false;
    }
    // end

}
