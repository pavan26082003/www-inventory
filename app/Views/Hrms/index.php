<?php

if (!function_exists('hrms_e')) {
  function hrms_e($value)
  {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
  }
}

if (!function_exists('hrms_public_url')) {
  function hrms_public_url($path, $fallback)
  {
    $path = trim((string) $path);
    if ($path === '') {
      $path = (string) $fallback;
    }
    if (preg_match('/^(https?:)?\/\//i', $path) || strpos($path, 'data:') === 0) {
      return $path;
    }
    return base_url(ltrim($path, '/'));
  }
}

$hrms_context     = (isset($hrms_context) && is_array($hrms_context)) ? $hrms_context : [];
$permissions      = (isset($permissions) && is_array($permissions)) ? $permissions : ($hrms_context['permissions'] ?? []);
$role_keys        = (isset($role_keys) && is_array($role_keys)) ? $role_keys : ($hrms_context['role_keys'] ?? []);

$external_user_id = (int) ($external_user_id ?? ($hrms_context['external_user_id'] ?? ($login_user->id ?? 0)));
$hrms_user_id     = (int) ($hrms_user_id ?? ($hrms_context['hrms_user_id'] ?? 0));
$brand_id         = \App\Services\HRMS\FactorOrganizationKey::id($brand_id ?? ($hrms_context['brand_id'] ?? ''));
$erp_brand_id     = \App\Services\HRMS\FactorOrganizationKey::id($hrms_context['erp_brand_id'] ?? $brand_id);

$appusername = $appusername ?? ($hrms_context['display_name'] ?? ($login_user->email ?? $login_user->first_name ?? 'Admin'));
$brand_name  = trim((string) ($brand_name ?? ($hrms_context['brand_name'] ?? ($hrms_context['erp_brand_name'] ?? ''))));
if ($brand_name === '' || strcasecmp($brand_name, 'HRMS') === 0) {
  $brand_name = trim((string) ($hrms_context['erp_brand_name'] ?? ''));
}
if ($brand_name === '') {
  $brand_name = 'Company';
}
$brand_code  = trim((string) ($brand_code ?? ($hrms_context['brand_code'] ?? '')));
$role_name   = trim((string) ($role_name ?? ($hrms_context['role_name'] ?? 'User')));
$role_key    = trim((string) ($role_key ?? ($hrms_context['role_key'] ?? 'employee')));
$page_title  = $page_title ?? ($brand_name !== '' ? $brand_name . ' · HRMS' : 'HRMS Admin');

$dashboard_summary = $dashboard_summary ?? [];
$total_employees   = (int) ($dashboard_summary['total_employees'] ?? 0);
$present_today     = (int) ($dashboard_summary['present_today']   ?? 0);
$absent_today      = (int) ($dashboard_summary['absent_today']    ?? 0);
$late_today        = (int) ($dashboard_summary['late_today']      ?? 0);
$on_leave          = (int) ($dashboard_summary['on_leave']        ?? 0);
$overtime_today    = (int) ($dashboard_summary['overtime_today']  ?? 0);

$asset_version = time();

$brand_logo_path = trim((string) ($hrms_context['brand_logo_path'] ?? ''));
$brand_logo_url  = $brand_logo_path !== '' ? hrms_public_url($brand_logo_path, '') : '';
$brand_initial   = strtoupper(substr($brand_name !== '' ? $brand_name : 'H', 0, 1));

$user_photo_path = trim((string) (
  $user_photo_path
  ?? ($hrms_context['profile_photo_url']
    ?? ($hrms_context['profile_photo_path']
      ?? ($hrms_context['photo_url']
        ?? ($hrms_context['avatar_url'] ?? ''))))
));

$user_photo_url = $user_photo_path !== '' ? hrms_public_url($user_photo_path, '') : '';
$user_initial   = strtoupper(substr(trim((string) $appusername) !== '' ? trim((string) $appusername) : 'A', 0, 1));

$hrms_auth_query = $hrms_auth_query ?? http_build_query([
  'user_id' => $external_user_id,
  'appuser' => (string) $appusername,
  // ERP is the access scope; HRMS is the operational data scope.
  'erp_brand_id' => $erp_brand_id,
  'hrms_brand_id' => $brand_id,
]);


// added this for role and permission //start
if (!function_exists('hrms_can_view_any')) {
  function hrms_can_view_any($permissions, $keys)
  {
    $permissions = is_array($permissions) ? $permissions : array();
    $keys = is_array($keys) ? $keys : array($keys);

    if (in_array('*', $permissions, true)) {
      return true;
    }

    foreach ($keys as $key) {
      $key = trim((string) $key);
      if ($key !== '' && in_array($key, $permissions, true)) {
        return true;
      }
    }

    return false;
  }
}

if (!function_exists('hrms_can_recruitment_intent')) {
  function hrms_can_recruitment_intent($permissions, $intents)
  {
    foreach ((array) $intents as $intent) {
      if (\App\Services\HRMS\Recruitment\RecruitmentPermissionResolver::can((array) $permissions, (string) $intent)) {
        return true;
      }
    }
    return false;
  }
}

$canNavDashboard = hrms_can_view_any($permissions, array('dashboard.view'));

$canNavEmployeeList = hrms_can_view_any($permissions, array('users.view'));
/* Employee Directory / Employee Master: permission-gated. Normal employees use My Profile only. */
$canNavDepartments = hrms_can_view_any($permissions, array('departments.view'));
$canNavDesignations = hrms_can_view_any($permissions, array('designations.view'));
$canNavEmployeesGroup = ($canNavEmployeeList || $canNavDepartments || $canNavDesignations);

$canNavDailyAttendance = hrms_can_view_any($permissions, array('attendance.daily.view'));
$fieldOperationsAccess = (isset($field_operations_access) && is_array($field_operations_access))
  ? $field_operations_access
  : (is_array($hrms_context['field_operations_access'] ?? null) ? $hrms_context['field_operations_access'] : array());
/*
 * Field Operations sidebar visibility — permission/participation based (not display role names).
 * Employee self-service: active field profile and/or assigned field work only.
 * Manager workspaces: manage / view / review / managed-work scope.
 * Settings: field_operations.manage (configure) only.
 * Admins do not get My Field Work merely because they can manage.
 */
$foShowEmployeeSelfNav = !empty($fieldOperationsAccess['is_field_agent'])
  || !empty($fieldOperationsAccess['has_assigned_work']);
$foShowManagerNav = !empty($fieldOperationsAccess['can_manage'])
  || !empty($fieldOperationsAccess['can_create_assignments'])
  || !empty($fieldOperationsAccess['can_review'])
  || !empty($fieldOperationsAccess['has_managed_work'])
  || hrms_can_view_any($permissions, array('field_operations.view', 'field_operations.manage'));
$canNavFieldOperationsSettings = !empty($fieldOperationsAccess['can_manage'])
  || !empty($fieldOperationsAccess['can_configure_profiles'])
  || hrms_can_view_any($permissions, array('field_operations.manage'));
$canNavFieldOperations = $foShowEmployeeSelfNav || $foShowManagerNav || $canNavFieldOperationsSettings;
$foShowDualFoNav = $foShowEmployeeSelfNav && $foShowManagerNav;

$canNavMonthlyAttendance = hrms_can_view_any($permissions, array('attendance.monthly.view'));
$canNavManualAttendance = hrms_can_view_any($permissions, array('attendance.manual.view'));
$canNavAttendanceCorrections = hrms_can_view_any($permissions, array('attendance.corrections.view'));
$canNavAttendanceSettings = hrms_can_view_any($permissions, array('organization_rules.view'));
$canNavAttendanceGroup = (
  $canNavDailyAttendance
  || $canNavMonthlyAttendance
  || $canNavManualAttendance
  || $canNavAttendanceCorrections
  || $canNavAttendanceSettings
);
$canNavDeviceLogs = hrms_can_view_any($permissions, array('device_logs.view', 'logs.device.view'));
$canNavSyncRuns = hrms_can_view_any($permissions, array('logs.sync_runs.view', 'sync_runs.view', 'device_logs.view', 'logs.device.view'));
$canNavFaceLogs = hrms_can_view_any($permissions, array('face_logs.view', 'logs.face.view'));
$canNavActivityLogs = hrms_can_view_any($permissions, array('activity_logs.view', 'user_activity_logs.view', 'logs.activity.view'));
$showLogsMonitoring = filter_var((string) (getenv('HRMS_SHOW_LOGS_MONITORING') ?: 'false'), FILTER_VALIDATE_BOOLEAN);
$canNavLogsGroup = $showLogsMonitoring && ($canNavDeviceLogs || $canNavSyncRuns || $canNavFaceLogs || $canNavActivityLogs);

$canNavPayrollOverview = hrms_can_view_any($permissions, array('payroll.view'));
$canNavProcessPayroll = hrms_can_view_any($permissions, array('payroll.process'));
$canNavPayrollGroup = ($canNavPayrollOverview || $canNavProcessPayroll);
// Employee Careers is self-service for every authenticated HRMS user.
$canNavEmployeeCareers = ((int) ($hrms_user_id ?? 0) > 0);
// My Interviews is shown only to employees assigned as an interviewer.
$canNavMyInterviews = !empty($hrms_is_interviewer);

// Recruitment navigation.
// Canonical Recruitment workspaces are separate from Exit Management and other employee-lifecycle domains.
$canNavRecruitmentDashboard = hrms_can_recruitment_intent($permissions,array('dashboard.view','workforce.view','hiring_requests.view','jobs.view','applications.view','candidates.view','interviews.view','decisions.view','offers.view','setup.view'));
$canNavRecruitmentHiringJobs = hrms_can_recruitment_intent($permissions,array('workforce.view','hiring_requests.view','jobs.view','sourcing.view'));
$canNavRecruitmentCandidatePipeline = hrms_can_recruitment_intent($permissions,array('candidates.view','applications.view','candidate_pool.view'));
$canNavRecruitmentSelectionOffers = hrms_can_recruitment_intent($permissions,array('interviews.view','decisions.view','offers.view'));
$canNavRecruitmentCandidatesWorkspace = ($canNavRecruitmentCandidatePipeline || $canNavRecruitmentSelectionOffers);
$canNavRecruitmentOnboarding = hrms_can_recruitment_intent($permissions,array('onboarding.view'));
$canNavRecruitmentSetup = hrms_can_recruitment_intent($permissions,array('setup.view'));
$canNavRecruitment = (
  $canNavRecruitmentDashboard
  || $canNavRecruitmentHiringJobs
  || $canNavRecruitmentCandidatesWorkspace
  || $canNavRecruitmentOnboarding
  || $canNavRecruitmentSetup
);

$canNavExitOverview = hrms_can_view_any($permissions, array(
  'exit.view', 'exit.manage', 'exit.cases.view', 'exit.workbench.view', 'exit.insights.view'
));
$canNavExitMyExitPerm = hrms_can_view_any($permissions, array(
  'exit.self.view', 'exit.self.create', 'exit.self.withdraw', 'exit.manage'
));
/* Exit Management V1 (including its My Exit page) was retired; Exit Management V2 is the only Exit workspace. */
$canNavExitMyExit = false;
$canNavExitQueues = hrms_can_view_any($permissions, array(
  'exit.manager.view', 'exit.manager.review', 'exit.cases.view', 'exit.cases.approve', 'exit.view', 'exit.manage'
));
$canNavExitOffboarding = hrms_can_view_any($permissions, array(
  'exit.workbench.view', 'exit.clearance.manage', 'exit.department_tasks.view', 'exit.department_tasks.manage', 'exit.tasks.manage', 'exit.manage'
));
$canNavExitClearanceTasks = hrms_can_view_any($permissions, array(
  'exit.department_tasks.view', 'exit.department_tasks.manage'
));
$canNavExitTaskOnly = $canNavExitClearanceTasks && !hrms_can_view_any($permissions, array(
  'exit.view', 'exit.manage', 'exit.cases.view', 'exit.cases.approve',
  'exit.clearance.manage', 'exit.workbench.view', 'exit.settlement.manage',
  'exit.settings.view', 'exit.settings.manage'
));
$canNavExitSettlement = hrms_can_view_any($permissions, array(
  'exit.settlement.manage', 'exit.view', 'exit.manage'
)) || (
  hrms_can_view_any($permissions, array('exit.documents.view'))
  && hrms_can_view_any($permissions, array('exit.cases.view', 'exit.workbench.view'))
);
$canNavExitSetup = hrms_can_view_any($permissions, array(
  'exit.settings.view', 'exit.settings.manage', 'exit.audit.view', 'exit.manage'
));
$canNavExitV2 = hrms_can_view_any($permissions, array(
  'exit.view', 'exit.manage', 'exit.cases.view', 'exit.cases.approve', 'exit.cases.complete',
  'exit.workbench.view', 'exit.clearance.manage', 'exit.settlement.manage',
  'exit.settings.view', 'exit.settings.manage', 'exit.insights.view'
));
$canNavExit = (
  $canNavExitOverview
  || $canNavExitMyExit
  || $canNavExitQueues
  || $canNavExitOffboarding
  || $canNavExitClearanceTasks
  || $canNavExitSettlement
  || $canNavExitSetup
  || hrms_can_view_any($permissions, array(
    'exit.view', 'exit.manage', 'exit.cases.create', 'exit.cases.approve',
    'exit.clearance.manage', 'exit.tasks.manage', 'exit.settlement.manage',
    'exit.cases.complete', 'exit.settings.view', 'exit.settings.manage',
    'exit.department_tasks.view', 'exit.department_tasks.manage'
  ))
);

/* Employee Relations — consolidated 3-area nav */
$canNavHrCasesOverview = hrms_can_view_any($permissions, array(
  'hr_cases.manage', 'hr_cases.triage', 'hr_cases.assign', 'hr_cases.insights.view'
));
$canNavHrCasesCases = hrms_can_view_any($permissions, array(
  'hr_cases.self.view', 'hr_cases.self.create',
  'hr_cases.manager.view', 'hr_cases.manager.create',
  'hr_cases.view', 'hr_cases.triage', 'hr_cases.assign',
  'hr_cases.investigate', 'hr_cases.evidence.manage', 'hr_cases.findings.manage',
  'hr_cases.decide', 'hr_cases.approve', 'hr_cases.manage'
));
$canNavHrCasesMyActions = hrms_can_view_any($permissions, array(
  'hr_cases.view', 'hr_cases.triage', 'hr_cases.assign',
  'hr_cases.investigate', 'hr_cases.evidence.manage', 'hr_cases.findings.manage',
  'hr_cases.decide', 'hr_cases.approve', 'hr_cases.manage'
));
$canNavHrCasesInvestigations = hrms_can_view_any($permissions, array(
  'hr_cases.investigate', 'hr_cases.evidence.manage', 'hr_cases.findings.manage', 'hr_cases.manage'
));
$canNavHrCasesDecisions = hrms_can_view_any($permissions, array(
  'hr_cases.decide', 'hr_cases.approve', 'hr_cases.manage'
));
$canNavHrCasesAdmin = hrms_can_view_any($permissions, array(
  'hr_cases.settings.manage', 'hr_cases.audit.view', 'hr_cases.manage'
));
/* Self-only employees: show Employee Relations only for governed self-service reasons
   (pending statement, draft own report, pending warning acknowledgement) — not case membership. */
$canNavHrCasesSelfOnly = (
  $canNavHrCasesCases
  && !$canNavHrCasesOverview
  && !$canNavHrCasesInvestigations
  && !$canNavHrCasesDecisions
  && !$canNavHrCasesAdmin
  && !hrms_can_view_any($permissions, array('hr_cases.manager.view', 'hr_cases.manager.create', 'hr_cases.view', 'hr_cases.triage', 'hr_cases.assign'))
);
if ($canNavHrCasesSelfOnly && $hrms_user_id > 0 && $brand_id !== '') {
  $showErSelf = (new \App\Services\HRMS\HrmsEmployeeSelfServiceNavService())
    ->canShowEmployeeRelationsSelfService($brand_id, $hrms_user_id);
  if (!$showErSelf) {
    $canNavHrCasesCases = false;
  }
}
$canNavHrCases = (
  $canNavHrCasesOverview
  || $canNavHrCasesCases
  || $canNavHrCasesMyActions
  || $canNavHrCasesInvestigations
  || $canNavHrCasesDecisions
  || $canNavHrCasesAdmin
);
$canNavHrCasesV2 = (
  $canNavHrCasesOverview
  || $canNavHrCasesInvestigations
  || $canNavHrCasesDecisions
  || $canNavHrCasesAdmin
  || hrms_can_view_any($permissions, array('hr_cases.triage', 'hr_cases.manage'))
);

$canNavWorkHive = hrms_can_view_any($permissions, array(
  'work_hive.view',
  'work_hive.team.view',
  'work_hive.transitions.view',
  'work_hive.manual_transition.create',
  'work_hive.transitions.review',
  'work_hive.transitions.apply',
  'work_hive.sync',
  'work_hive.audit.view'
));

$canNavAppraisalOverview = !empty($hrms_user_id) || hrms_can_view_any($permissions, array('appraisals.overview.view', 'appraisals.view', 'appraisals.manage'));
$canNavAppraisalSelfReview = !empty($hrms_user_id) || hrms_can_view_any($permissions, array('appraisals.self_review.view', 'appraisals.view', 'appraisals.manage'));
$canNavAppraisalTeamReviews = hrms_can_view_any($permissions, array('appraisals.team_reviews.view', 'appraisals.team_reviews.manage', 'appraisals.manage'));
$canNavAppraisalApprovalDesk = hrms_can_view_any($permissions, array(
  'appraisals.approvals.view',
  'appraisals.approvals.manage',
  'appraisals.approvals.department.manage',
  'appraisals.approvals.management.manage',
  'appraisals.calibration.view',
  'appraisals.calibration.manage',
  'appraisals.results.publish',
  'appraisals.results.manage',
  'appraisals.results.view_all',
  'appraisals.manage'
));
$canNavAppraisalCycles = hrms_can_view_any($permissions, array('appraisals.cycles.view', 'appraisals.cycles.manage', 'appraisals.manage'));
$canNavAppraisalTemplates = hrms_can_view_any($permissions, array('appraisals.templates.view', 'appraisals.templates.manage', 'appraisals.manage'));
$canNavAppraisalCalibration = hrms_can_view_any($permissions, array('appraisals.calibration.view', 'appraisals.calibration.manage', 'appraisals.manage'));
$canNavAppraisalResults = !empty($hrms_user_id) || hrms_can_view_any($permissions, array('appraisals.results.view_own', 'appraisals.results.view_team', 'appraisals.results.view_all', 'appraisals.results.publish', 'appraisals.view', 'appraisals.manage'));
$canNavAppraisalHistory = !empty($hrms_user_id) || hrms_can_view_any($permissions, array('appraisals.results.view_own', 'appraisals.results.view_team', 'appraisals.results.view_all', 'appraisals.overview.view', 'appraisals.manage'));
$canNavAppraisalReports = hrms_can_view_any($permissions, array('appraisals.results.view_all', 'appraisals.results.publish', 'appraisals.cycles.view', 'appraisals.manage'));
$canNavAppraisalSettings = hrms_can_view_any($permissions, array('appraisals.settings.view', 'appraisals.settings.manage', 'appraisals.manage'));

$canNavAppraisalDashboard = $canNavAppraisalOverview || $canNavAppraisalReports;
$canNavMyAppraisal = $canNavAppraisalSelfReview || $canNavAppraisalResults || $canNavAppraisalHistory;
$canNavTeamAppraisals = $canNavAppraisalTeamReviews || hrms_can_view_any($permissions, array('appraisals.results.view_team', 'appraisals.results.view_all'));
$canNavAppraisalSetup = $canNavAppraisalCycles || $canNavAppraisalTemplates || $canNavAppraisalSettings;
$canNavReviewFinalize = $canNavAppraisalApprovalDesk || $canNavAppraisalCalibration || hrms_can_view_any($permissions, array('appraisals.results.publish', 'appraisals.results.manage', 'appraisals.results.view_all'));

$canNavAppraisals = (
  $canNavAppraisalDashboard
  || $canNavMyAppraisal
  || $canNavTeamAppraisals
  || $canNavAppraisalSetup
  || $canNavReviewFinalize
);

// Performance follows the permission matrix. Own pages need performance.view.
// Team and Workbench need a team key. Settings needs performance.settings.manage.
$canNavPerformanceOwn = hrms_can_view_any($permissions, array('performance.view'));
$canNavPerformanceTeam = hrms_can_view_any($permissions, array(
  'performance.team.view',
  'performance.objectives.manage',
  'performance.objectives.verify',
  'performance.reviews.manage',
  'performance.recommendations.manage',
  'performance.outcomes.manage',
  'performance.periods.manage',
  'performance.settings.manage'
));
$canNavPerformanceSettings = hrms_can_view_any($permissions, array('performance.settings.manage'));
$canNavPerformanceWorkbench = $canNavPerformanceTeam;
$canNavPerformance = $canNavPerformanceOwn || $canNavPerformanceTeam || $canNavPerformanceSettings;
$showLegacyAppraisalsNav = false;

$canNavMyProfile = !empty($hrms_user_id) && !$canNavEmployeeList;

$canNavMessages = hrms_can_view_any($permissions, array('messages.view'));
$canNavSettings = hrms_can_view_any($permissions, array('settings.view'));
$canNavPerformanceRules = hrms_can_view_any($permissions, array(
  'work_hive.performance_rules.view',
  'work_hive.performance_rules.manage',
  'performance_rules.view',
  'performance_rules.manage',
  'appraisals.manage'
));
$canNavWorkHiveGroup = false; // Hidden from HRMS sidebar while Appraisals is being rebuilt as the production workflow.
// Roles & Permissions navigation is permission-based, not role-name based.
// This lets custom access roles such as Security Admin / Access Manager open the module
// without forcing them to be full Admin/Owner users.
$canNavRolesPermissions = hrms_can_view_any($permissions, array(
  'roles.manage',
  'roles_permissions.view'
));

// added this for requests main module //start
$canNavRequests = hrms_can_view_any($permissions, array(
  'requests.view',
  'requests.manage',
  'attendance.corrections.view'
));
// end
// end

$accountRoleKeys = array_map('strtolower', array_map('strval', $role_keys));
$accountRoleKey = strtolower($role_key);
$accountUserType = strtolower(trim((string) ($hrms_context['user_type'] ?? '')));
$accountAudience = 'employee';
if (
  in_array('*', $permissions, true)
  || in_array($accountUserType, array('admin', 'brand_admin', 'owner'), true)
  || array_intersect($accountRoleKeys, array('admin', 'brand_admin', 'owner', 'super_admin'))
  || in_array($accountRoleKey, array('admin', 'brand_admin', 'owner'), true)
) {
  $accountAudience = 'admin';
} elseif (
  in_array($accountUserType, array('hr', 'hr_admin'), true)
  || array_intersect($accountRoleKeys, array('hr', 'hr_admin', 'human_resources'))
  || strpos($accountRoleKey, 'hr') === 0
) {
  $accountAudience = 'hr';
} elseif (
  $accountUserType === 'payroll'
  || in_array('payroll', $accountRoleKeys, true)
  || $accountRoleKey === 'payroll'
) {
  $accountAudience = 'payroll';
} elseif (
  $accountUserType === 'viewer'
  || in_array('viewer', $accountRoleKeys, true)
  || $accountRoleKey === 'viewer'
) {
  $accountAudience = 'viewer';
} elseif (
  in_array($accountUserType, array('manager', 'department_manager', 'team_lead', 'hod'), true)
  || array_intersect($accountRoleKeys, array('manager', 'department_manager', 'team_lead', 'supervisor', 'hod', 'department_head'))
  || in_array($accountRoleKey, array('manager', 'hod', 'supervisor'), true)
) {
  $accountAudience = 'manager';
}

$hrmsAccountItems = array();
if ($hrms_user_id > 0) {
  $hrmsAccountItems[] = array('route' => 'my-profile', 'icon' => 'user-round', 'label' => 'My Profile', 'hint' => 'Your employee record');
}
if ($canNavDailyAttendance) {
  $hrmsAccountItems[] = array(
    'route' => 'daily-attendance',
    'icon' => 'calendar-days',
    'label' => $accountAudience === 'manager' ? 'Team Attendance' : 'My Attendance',
    'hint' => $accountAudience === 'manager' ? 'Today attendance' : 'Daily attendance',
  );
} elseif ($canNavMonthlyAttendance) {
  $hrmsAccountItems[] = array(
    'route' => 'monthly-attendance',
    'icon' => 'calendar-days',
    'label' => $accountAudience === 'manager' ? 'Team Attendance' : 'My Attendance',
    'hint' => 'Monthly attendance',
  );
}
if ($canNavMessages) {
  $hrmsAccountItems[] = array('route' => 'messages', 'icon' => 'message-circle', 'label' => 'Messages', 'hint' => 'Conversations');
}
if ($canNavEmployeeCareers) {
  $hrmsAccountItems[] = array('route' => 'employee-careers', 'icon' => 'briefcase', 'label' => 'Careers', 'hint' => 'Internal openings');
}
if ($canNavMyInterviews) {
  $hrmsAccountItems[] = array('route' => 'my-interviews', 'icon' => 'calendar-check', 'label' => 'My Interviews', 'hint' => 'Interviews to conduct');
}

$hrmsShortcutPool = array();
if ($accountAudience === 'admin') {
  $hrmsShortcutPool = array(
    array('show' => $canNavAttendanceCorrections, 'route' => 'attendance-workbench', 'icon' => 'calendar-check-2', 'label' => 'Attendance Workbench', 'hint' => 'Corrections, leave, and OT'),
    array('show' => $canNavRequests, 'route' => 'requests', 'icon' => 'inbox', 'label' => 'Requests', 'hint' => 'Pending inbox'),
    array('show' => $canNavRolesPermissions, 'route' => 'roles-permissions', 'icon' => 'shield-check', 'label' => 'Roles & Permissions', 'hint' => 'Access matrix'),
    array('show' => $canNavSettings, 'route' => 'settings', 'icon' => 'settings', 'label' => 'Settings', 'hint' => 'Company settings'),
  );
} elseif ($accountAudience === 'hr') {
  $hrmsShortcutPool = array(
    array('show' => $canNavEmployeeList, 'route' => 'employee-list', 'icon' => 'users-round', 'label' => 'Employee Directory', 'hint' => 'People records'),
    array('show' => $canNavAttendanceCorrections, 'route' => 'attendance-workbench', 'icon' => 'calendar-check-2', 'label' => 'Attendance Workbench', 'hint' => 'Corrections, leave, and OT'),
    array('show' => $canNavRequests, 'route' => 'requests', 'icon' => 'inbox', 'label' => 'Requests', 'hint' => 'Pending inbox'),
    array('show' => $canNavExitV2, 'route' => 'exit-management-v2', 'icon' => 'log-out', 'label' => 'Exit Cases', 'hint' => 'Exit and handover'),
    array('show' => $canNavRolesPermissions, 'route' => 'roles-permissions', 'icon' => 'shield-check', 'label' => 'Roles & Permissions', 'hint' => 'Access matrix'),
    array('show' => $canNavProcessPayroll || $canNavPayrollOverview, 'route' => 'payroll', 'icon' => 'wallet-cards', 'label' => 'Payroll', 'hint' => 'Monthly payroll'),
  );
} elseif ($accountAudience === 'manager') {
  $hrmsShortcutPool = array(
    array('show' => $canNavRequests, 'route' => 'requests', 'icon' => 'inbox', 'label' => 'Requests', 'hint' => 'Leave, OT, and claims'),
    array('show' => $canNavPerformanceTeam, 'route' => 'performance-team', 'icon' => 'chart-no-axes-combined', 'label' => 'Team Performance', 'hint' => 'KRAs, KPIs, and reviews'),
    array('show' => $foShowManagerNav, 'route' => 'field-operations-overview', 'icon' => 'map-pinned', 'label' => 'Field Operations', 'hint' => 'Field work and claims'),
  );
} elseif ($accountAudience === 'payroll') {
  $hrmsShortcutPool = array(
    array('show' => $canNavProcessPayroll || $canNavPayrollOverview, 'route' => 'payroll', 'icon' => 'wallet-cards', 'label' => 'Payroll', 'hint' => 'Monthly payroll'),
    array('show' => $canNavMonthlyAttendance && $canNavDailyAttendance, 'route' => 'monthly-attendance', 'icon' => 'calendar-range', 'label' => 'Monthly Attendance', 'hint' => 'Month register'),
    array('show' => $canNavRolesPermissions, 'route' => 'roles-permissions', 'icon' => 'shield-check', 'label' => 'Roles & Permissions', 'hint' => 'Access matrix'),
  );
} elseif ($accountAudience === 'viewer') {
  $hrmsShortcutPool = array(
    array('show' => $canNavEmployeeList, 'route' => 'employee-list', 'icon' => 'users-round', 'label' => 'Employee Directory', 'hint' => 'People records'),
  );
} else {
  $hrmsShortcutPool = array(
    array('show' => $canNavRequests, 'route' => 'requests', 'icon' => 'send', 'label' => 'Raise Request', 'hint' => 'Leave, OT, and other requests'),
  );
}

$hrmsAccountShortcuts = array();
foreach ($hrmsShortcutPool as $hrmsShortcut) {
  if (empty($hrmsShortcut['show'])) {
    continue;
  }
  unset($hrmsShortcut['show']);
  $hrmsAccountShortcuts[] = $hrmsShortcut;
  if (count($hrmsAccountShortcuts) >= 4) {
    break;
  }
}

$hrms_account_menu = array(
  'account' => $hrmsAccountItems,
  'shortcuts' => $hrmsAccountShortcuts,
  'exit_url' => function_exists('get_uri') ? get_uri('dashboard/applications') : site_url('dashboard/applications'),
);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
  <script>
    // Phone layouts are selected by viewport, not by an untrusted auth flag.
    // Android WebView already sits below the status bar. viewport-fit=cover
    // makes that WebView report a second top inset, which paints as a blank
    // band above the navigation. Browsers and iOS keep cover so real notches
    // still receive env(safe-area-inset-*).
    (function () {
      var phone = window.matchMedia('(max-width: 767px), (max-width: 980px) and (pointer: coarse)');
      var viewport = document.querySelector('meta[name="viewport"]');
      var ua = navigator.userAgent || '';
      var androidWebView = /Android/i.test(ua) && (/\bwv\b/.test(ua) || (/Version\/\d+/i.test(ua) && /Chrome\//.test(ua) && !/SamsungBrowser/i.test(ua)));
      if (androidWebView) document.documentElement.classList.add('hrms-native-webview');
      function update() {
        document.documentElement.classList.toggle('hrms-phone-view', phone.matches);
        var fit = androidWebView ? '' : ', viewport-fit=cover';
        viewport.setAttribute('content', 'width=device-width, initial-scale=1.0' + fit + (phone.matches ? ', minimum-scale=1.0, maximum-scale=1.0, user-scalable=no' : ', user-scalable=yes'));
      }
      update();
      if (phone.addEventListener) phone.addEventListener('change', update); else phone.addListener(update);
    })();
  </script>
  <title><?= hrms_e($page_title); ?></title>

  <!-- Lucide icons -->
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>

  <!--
        THEME FLASH PREVENTION
        Runs synchronously before anything renders so the page never
        flashes the wrong colour scheme. Sets data-theme on <html>
        only — the JS shell sets it on <body> after DOMContentLoaded.
        The <body> tag below does NOT hard-code data-theme from PHP
        so it never conflicts with the user's saved preference.
    -->
  <script>
    (function() {
      try {
        var m = localStorage.getItem('hrms_theme_mode');
        m = (m === 'dark') ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', m);
        document.documentElement.setAttribute('data-ems-theme', m);
        var palette = localStorage.getItem('hrms_theme_palette') || localStorage.getItem('hrms_dark_palette');
        var chosen = /^(neutral-graphite|inv-magenta|inv-lavender|inv-red|inv-indigo|inv-midnight|inv-coral|inv-apricot|inv-charcoal|inv-royal|inv-slate|inv-teal|inv-violet|inv-rose)$/.test(palette || '');
        if (!chosen) palette = 'inv-charcoal'; // Charcoal is the default theme for everyone who has not chosen one
        document.documentElement.setAttribute('data-hrms-dark-palette', palette);
        if (chosen || palette !== 'neutral-graphite') document.documentElement.setAttribute('data-hrms-light-palette', palette);
        document.documentElement.classList.toggle('dark', m === 'dark');
        document.documentElement.classList.toggle('ems-theme-dark', m === 'dark');
      } catch (e) {}
    })();
  </script>

  <style>
    #hrmsThemeToggle {
      height: 46px;
      padding: 0 14px 0 10px;
      display: inline-flex;
      align-items: center;
      gap: 9px;
      border: 1px solid rgba(15, 35, 29, .12);
      border-radius: 999px;
      background: #ffffff;
      color: #071812;
      font-family: inherit;
      font-size: 13px;
      font-weight: 800;
      letter-spacing: -.01em;
      white-space: nowrap;
      cursor: pointer;
      transition: background .2s, border-color .2s, box-shadow .2s, transform .18s;
    }

    #hrmsThemeToggle:hover {
      background: #edf7f1;
      border-color: rgba(15, 35, 29, .20);
      transform: translateY(-1px);
      box-shadow: 0 8px 26px rgba(15, 35, 29, .10);
    }

    #hrmsThemeToggle [data-theme-icon] {
      width: 28px;
      height: 28px;
      display: inline-grid;
      place-items: center;
      border-radius: 999px;
      background: #dff4eb;
      color: #00966c;
      flex-shrink: 0;
      transition: transform .35s;
    }

    #hrmsThemeToggle [data-theme-icon] svg,
    #hrmsThemeToggle [data-theme-icon] i svg {
      width: 15px;
      height: 15px;
      stroke-width: 2.4;
      display: block;
    }

    #hrmsThemeToggle.ems-icon-spin [data-theme-icon] {
      transform: rotate(360deg);
    }

    body[data-theme="dark"] #hrmsThemeToggle {
      background: var(--ems-surface);
      border-color: var(--ems-border);
      color: var(--ems-text);
    }

    body[data-theme="dark"] #hrmsThemeToggle:hover {
      background: var(--ems-surface-soft);
      border-color: var(--ems-border-control-hover);
    }

    body[data-theme="dark"] #hrmsThemeToggle [data-theme-icon] {
      background: var(--ems-primary-soft);
      color: var(--ems-primary);
    }


    /* HRMS Premium Account Dropdown + Employee Quick Card */
    .hrms-account-menu,
    .hrms-employee-popover {
      position: fixed;
      z-index: 2400;
      width: min(360px, calc(100vw - 24px));
      border: 1px solid var(--ems-border-card);
      border-radius: 20px;
      background: var(--ems-surface);
      box-shadow: var(--ems-shadow-card-hover);
      color: var(--ems-text);
      overflow: hidden;
      transform-origin: top right;
    }

    .hrms-account-menu {
      width: min(340px, calc(100vw - 24px));
      border-radius: 8px;
      box-shadow: var(--ems-shadow-card);
    }

    .hrms-account-menu[hidden],
    .hrms-employee-popover[hidden] {
      display: none !important;
    }

    .hrms-account-menu.is-open,
    .hrms-employee-popover.is-open {
      animation: hrmsPopoverIn 0.16s ease both;
    }

    @keyframes hrmsPopoverIn {
      from {
        opacity: 0;
        transform: translateY(-6px) scale(0.985);
      }

      to {
        opacity: 1;
        transform: translateY(0) scale(1);
      }
    }

    .hm-account-panel,
    .hm-quick-card {
      padding: 14px;
    }

    .hm-account-head,
    .hm-quick-head {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 12px;
      border-radius: 16px;
      background:
        radial-gradient(circle at 12% 15%, color-mix(in srgb, var(--ems-primary) 16%, transparent), transparent 42%),
        linear-gradient(135deg, color-mix(in srgb, var(--ems-primary) 10%, var(--ems-surface)), var(--ems-surface-soft));
      border: 1px solid var(--ems-border-light);
    }

    .hm-account-avatar,
    .hm-quick-avatar {
      width: 56px;
      height: 56px;
      flex: 0 0 56px;
      border-radius: 16px;
      display: grid;
      place-items: center;
      overflow: hidden;
      color: var(--ems-surface);
      background: var(--ems-primary-gradient);
      font-size: 18px;
      font-weight: 600;
      box-shadow: 0 14px 28px color-mix(in srgb, var(--ems-primary) 20%, transparent);
    }

    .hm-quick-avatar {
      width: 72px;
      height: 88px;
      flex-basis: 72px;
      border-radius: 18px;
      font-size: 21px;
    }

    .hm-account-avatar img,
    .hm-quick-avatar img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .hm-account-id,
    .hm-quick-id {
      min-width: 0;
      flex: 1;
    }

    .hm-account-id strong,
    .hm-quick-id strong {
      display: block;
      color: var(--ems-text-deep);
      font-size: 15px;
      line-height: 1.15;
      font-weight: 600;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .hm-quick-id strong {
      font-size: 17px;
    }

    .hm-account-id span,
    .hm-quick-id span {
      display: block;
      margin-top: 5px;
      color: var(--ems-muted);
      font-size: 12px;
      font-weight: 550;
      line-height: 1.35;
    }

    .hm-menu-section {
      margin-top: 10px;
      padding-top: 10px;
      border-top: 1px solid var(--ems-border-light);
    }

    .hm-menu-item,
    .hm-quick-action {
      width: 100%;
      min-height: 42px;
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 12px;
      border-radius: 14px;
      background: transparent;
      color: var(--ems-text-soft);
      text-align: left;
      font-size: 13px;
      font-weight: 560;
      transition: background 0.16s ease, color 0.16s ease, transform 0.16s ease;
    }

    .hm-menu-item:hover,
    .hm-quick-action:hover {
      background: var(--ems-control-hover-bg);
      color: var(--ems-primary);
      transform: translateX(2px);
    }

    .hm-menu-item svg,
    .hm-quick-action svg {
      width: 18px;
      height: 18px;
      flex: 0 0 auto;
      stroke-width: 2.1;
      color: var(--ems-primary);
    }

    .hm-menu-grid,
    .hm-quick-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px;
      margin-top: 10px;
    }

    .hm-quick-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .hm-quick-action {
      min-height: 58px;
      align-items: flex-start;
      flex-direction: column;
      gap: 8px;
      background: var(--ems-surface-soft);
      border: 1px solid var(--ems-border-light);
    }

    .hm-quick-action span {
      display: block;
      line-height: 1.2;
    }

    .hm-quick-meta {
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      margin-top: 10px;
    }

    .hm-chip {
      display: inline-flex;
      align-items: center;
      min-height: 26px;
      padding: 0 9px;
      border-radius: 999px;
      background: color-mix(in srgb, var(--ems-primary) 9%, var(--ems-surface));
      border: 1px solid var(--ems-border-light);
      color: var(--ems-text-soft);
      font-size: 11.5px;
      font-weight: 550;
      max-width: 100%;
    }

    .hm-chip.is-green {
      background: color-mix(in srgb, var(--ems-green) 12%, var(--ems-surface));
      color: var(--ems-green);
    }

    .hm-chip.is-blue {
      background: color-mix(in srgb, var(--ems-blue) 12%, var(--ems-surface));
      color: var(--ems-blue);
    }

    .hm-chip.is-orange {
      background: color-mix(in srgb, var(--ems-orange) 14%, var(--ems-surface));
      color: var(--ems-orange);
    }

    .hm-chip.is-purple {
      background: color-mix(in srgb, var(--ems-purple) 14%, var(--ems-surface));
      color: var(--ems-purple);
    }

    .hm-quick-note {
      margin-top: 10px;
      padding: 10px 12px;
      border-radius: 14px;
      background: var(--ems-control-bg);
      border: 1px solid var(--ems-border-light);
      color: var(--ems-muted);
      font-size: 12px;
      font-weight: 550;
      line-height: 1.45;
    }

    .hrms-popover-state {
      padding: 18px;
      color: var(--ems-muted);
      font-size: 13px;
      font-weight: 550;
    }

    .hrms-popover-state[data-state="error"] {
      color: var(--ems-red);
    }

    .hrms-account-menu .hm-account-panel {
      padding: 0;
    }

    .hrms-account-menu .hm-account-head {
      margin: 0;
      padding: 14px;
      border: 0;
      border-bottom: 1px solid var(--ems-border-light);
      border-radius: 0;
      background: var(--ems-surface);
    }

    .hrms-account-menu .hm-account-avatar {
      width: 40px;
      height: 40px;
      flex-basis: 40px;
      border-radius: 8px;
      box-shadow: none;
      font-size: 14px;
      color: var(--ems-on-primary);
    }

    .hrms-account-menu .hm-account-id strong {
      font-size: 14px;
    }

    .hrms-account-menu .hm-account-id span {
      margin-top: 2px;
      font-size: 12px;
      font-weight: 500;
    }

    .hrms-account-menu .hm-account-section {
      padding: 4px 6px 8px;
    }

    .hrms-account-menu .hm-account-section + .hm-account-section {
      border-top: 1px solid var(--ems-border-light);
    }

    .hrms-account-menu .hm-account-section h4 {
      margin: 0;
      padding: 8px 8px 4px;
      color: var(--ems-muted);
      font-size: 11px;
      font-weight: 600;
      letter-spacing: .04em;
      text-transform: uppercase;
    }

    .hrms-account-menu .hm-menu-item {
      min-height: 0;
      padding: 8px;
      border: 0;
      border-radius: 8px;
      gap: 10px;
      cursor: pointer;
      font-weight: 500;
    }

    .hrms-account-menu .hm-menu-item:hover {
      transform: none;
      background: var(--ems-surface-soft);
      color: var(--ems-text);
    }

    .hrms-account-menu .hm-account-exit {
      padding: 6px;
      border-top: 1px solid var(--ems-border-light);
    }

    .hrms-account-menu a.hm-menu-exit {
      display: flex;
      align-items: center;
      width: 100%;
      min-height: 44px;
      text-decoration: none;
      color: inherit;
      box-sizing: border-box;
    }

    .hrms-account-menu .hm-menu-icon {
      width: 32px;
      height: 32px;
      flex: 0 0 32px;
      display: grid;
      place-items: center;
      border-radius: 8px;
      background: var(--ems-blue-soft);
      color: var(--ems-blue);
    }

    .hrms-account-menu .hm-menu-icon svg {
      width: 16px;
      height: 16px;
      color: var(--ems-blue);
    }

    .hrms-account-menu .hm-menu-copy {
      min-width: 0;
      flex: 1;
    }

    .hrms-account-menu .hm-menu-copy strong {
      display: block;
      color: var(--ems-text-deep);
      font-size: 13px;
      font-weight: 600;
      line-height: 1.25;
    }

    .hrms-account-menu .hm-menu-copy span {
      display: block;
      margin-top: 2px;
      color: var(--ems-muted);
      font-size: 12px;
      font-weight: 500;
      line-height: 1.3;
    }

    @media (max-width: 640px) {

      .hrms-account-menu,
      .hrms-employee-popover {
        left: 12px !important;
        right: 12px !important;
        bottom: calc(12px + env(safe-area-inset-bottom, 0px)) !important;
        top: auto !important;
        width: auto !important;
        max-height: min(78vh, 640px);
        overflow: auto;
        transform-origin: bottom center;
        border-radius: 22px;
      }

      .hrms-account-menu {
        border-radius: 8px;
      }

      .hrms-account-menu .hm-account-exit {
        position: sticky;
        bottom: 0;
        background: var(--ems-surface);
        padding-bottom: calc(6px + env(safe-area-inset-bottom, 0px));
      }

      .hrms-account-menu a.hm-menu-exit,
      .hrms-account-menu .hm-menu-item {
        min-height: 48px;
      }

      .hm-menu-grid,
      .hm-quick-grid {
        grid-template-columns: 1fr;
      }
    }

    /* Premium navbar theme switch - icon only */
    .hrms-theme-switch {
      width: 80px !important;
      min-width: 80px !important;
      height: 46px !important;
      padding: 0 !important;
      display: inline-flex !important;
      align-items: center !important;
      justify-content: center !important;
      border-radius: 999px !important;
      border: 1px solid var(--ems-border-control) !important;
      background: var(--ems-surface) !important;
      color: var(--ems-text-deep) !important;
      box-shadow: var(--ems-shadow-card);
      overflow: hidden;
      transition: background .22s ease, border-color .22s ease, transform .22s ease, box-shadow .22s ease;
    }

    .hrms-theme-switch:hover {
      background: var(--ems-control-hover-bg) !important;
      border-color: var(--ems-border-control-hover) !important;
      transform: translateY(-1px);
      box-shadow: var(--ems-shadow-card-hover);
    }

    .hrms-theme-track {
      position: relative;
      width: 68px;
      height: 34px;
      display: inline-flex;
      align-items: center;
      justify-content: space-between;
      padding: 0 8px;
      border-radius: 999px;
      background: color-mix(in srgb, var(--ems-primary) 9%, var(--ems-surface));
      flex: 0 0 auto;
      transition: background .28s ease, box-shadow .28s ease;
    }

    .hrms-theme-option {
      width: 24px;
      height: 24px;
      display: grid;
      place-items: center;
      color: color-mix(in srgb, var(--ems-text-muted) 68%, transparent);
      z-index: 1;
      transition: color .26s ease, transform .26s ease, opacity .26s ease;
    }

    .hrms-theme-option svg {
      width: 16px;
      height: 16px;
      stroke-width: 2.35;
    }

    .hrms-theme-thumb {
      position: absolute;
      top: 4px;
      left: 4px;
      width: 26px !important;
      height: 26px !important;
      display: grid !important;
      place-items: center;
      border-radius: 999px !important;
      background: var(--ems-primary-gradient) !important;
      color: #fff !important;
      box-shadow: 0 10px 18px color-mix(in srgb, var(--ems-primary) 28%, transparent);
      transition: transform .34s cubic-bezier(.2, .85, .25, 1), background .26s ease, color .26s ease, box-shadow .26s ease;
      z-index: 2;
    }

    .hrms-theme-thumb svg {
      width: 15px;
      height: 15px;
      stroke-width: 2.5;
    }

    .hrms-theme-copy {
      display: none !important;
    }

    body[data-theme="dark"] .hrms-theme-switch {
      background: var(--ems-surface) !important;
    }

    body[data-theme="dark"] .hrms-theme-switch .hrms-theme-track {
      background: var(--ems-surface-soft);
    }

    body[data-theme="dark"] .hrms-theme-switch .hrms-theme-thumb {
      transform: translateX(34px);
      background: var(--ems-primary) !important;
      color: var(--ems-on-primary) !important;
      box-shadow: 0 12px 22px var(--ems-primary-soft);
    }

    body[data-theme="dark"] .hrms-theme-switch .hrms-theme-sun {
      color: rgba(255, 255, 255, .36);
    }

    body[data-theme="dark"] .hrms-theme-switch .hrms-theme-moon {
      color: rgba(255, 255, 255, .82);
    }

    .hrms-global-search {
      position: relative;
    }

    .hrms-global-search input,
    .language-pill:focus,
    .notification:focus,
    .admin-chip:focus {
      outline: 0 !important;
      box-shadow: none !important;
    }

    .hrms-global-search:focus-within,
    .language-pill[aria-expanded="true"],
    .notification[aria-expanded="true"] {
      background: var(--ems-surface) !important;
      border-color: var(--ems-border-focus) !important;
      box-shadow: var(--ems-shadow-focus) !important;
    }

    .hrms-language-menu,
    .hrms-notification-menu,
    .hrms-global-search-results {
      position: fixed;
      z-index: 2450;
      width: min(390px, calc(100vw - 24px));
      border: 1px solid var(--ems-border-card);
      border-radius: 20px;
      background: var(--ems-surface);
      box-shadow: var(--ems-shadow-card-hover);
      color: var(--ems-text);
      overflow: hidden;
      transform-origin: top center;
    }

    .hrms-language-menu[hidden],
    .hrms-notification-menu[hidden],
    .hrms-global-search-results[hidden] {
      display: none !important;
    }

    .hrms-language-menu.is-open,
    .hrms-notification-menu.is-open,
    .hrms-global-search-results.is-open {
      animation: hrmsPopoverIn .16s ease both;
    }

    .hrms-language-panel,
    .hrms-notification-panel,
    .hrms-search-panel {
      padding: 12px;
    }

    .hrms-language-title,
    .hrms-notification-title,
    .hrms-search-title {
      padding: 8px 10px 10px;
      color: var(--ems-text-deep);
      font-size: 13px;
      font-weight: 600;
    }

    .hrms-language-option,
    .hrms-notification-item,
    .hrms-search-result {
      width: 100%;
      min-height: 48px;
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px;
      border: 1px solid transparent;
      border-radius: 14px;
      background: transparent;
      color: var(--ems-text-soft);
      text-align: left;
      transition: background .16s ease, border-color .16s ease, transform .16s ease;
    }

    .hrms-language-option:hover,
    .hrms-notification-item:hover,
    .hrms-search-result:hover {
      background: var(--ems-control-hover-bg);
      border-color: var(--ems-border-light);
      transform: translateX(2px);
    }

    .hrms-language-option.is-active {
      background: var(--ems-primary-soft);
      color: var(--ems-primary);
      border-color: color-mix(in srgb, var(--ems-primary) 22%, var(--ems-border-light));
    }

    .hrms-language-code,
    .hrms-notification-icon,
    .hrms-search-avatar {
      width: 38px;
      height: 38px;
      flex: 0 0 38px;
      border-radius: 13px;
      display: grid;
      place-items: center;
      background: var(--ems-primary-soft);
      color: var(--ems-primary);
      font-size: 12px;
      font-weight: 600;
    }

    .hrms-notification-icon.is-orange {
      background: color-mix(in srgb, var(--ems-orange) 12%, var(--ems-surface));
      color: var(--ems-orange);
    }

    .hrms-notification-icon.is-blue {
      background: color-mix(in srgb, var(--ems-blue) 12%, var(--ems-surface));
      color: var(--ems-blue);
    }

    .hrms-notification-icon.is-purple {
      background: color-mix(in srgb, var(--ems-purple) 12%, var(--ems-surface));
      color: var(--ems-purple);
    }

    .hrms-language-copy,
    .hrms-notification-copy,
    .hrms-search-copy {
      flex: 1;
      min-width: 0;
    }

    .hrms-language-copy strong,
    .hrms-notification-copy strong,
    .hrms-search-copy strong {
      display: block;
      color: var(--ems-text-deep);
      font-size: 13px;
      font-weight: 600;
      line-height: 1.25;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .hrms-language-copy span,
    .hrms-notification-copy span,
    .hrms-search-copy span {
      display: block;
      margin-top: 3px;
      color: var(--ems-muted);
      font-size: 12px;
      font-weight: 550;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .hrms-notification-menu {
      width: min(380px, calc(100vw - 24px));
      border-radius: 8px;
      box-shadow: var(--ems-shadow-card);
    }

    .hrms-notification-panel {
      display: flex;
      flex-direction: column;
      max-height: min(520px, calc(100vh - 88px));
      padding: 0;
    }

    .hrms-notification-head {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 12px;
      padding: 14px 14px 12px;
      border-bottom: 1px solid var(--ems-border-light);
    }

    .hrms-notification-head .hrms-notification-title {
      padding: 0;
      font-size: 14px;
      line-height: 1.2;
    }

    .hrms-notification-head .hrms-notification-title span {
      display: block;
      margin-top: 3px;
      color: var(--ems-muted);
      font-size: 12px;
      font-weight: 500;
      letter-spacing: 0;
      text-transform: none;
    }

    .hrms-notification-total {
      min-width: 22px;
      height: 22px;
      padding: 0 6px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 999px;
      background: var(--ems-primary);
      color: var(--ems-on-primary);
      font-size: 11px;
      font-weight: 600;
      line-height: 1;
    }

    .hrms-notification-sections {
      flex: 1 1 auto;
      max-height: none;
      overflow-y: auto;
      padding: 4px 6px 8px;
    }

    .hrms-notification-sections::-webkit-scrollbar,
    .hrms-search-list::-webkit-scrollbar {
      width: 4px;
    }

    .hrms-notification-sections::-webkit-scrollbar-thumb,
    .hrms-search-list::-webkit-scrollbar-thumb {
      background: var(--ems-border-control-hover);
      border-radius: 999px;
    }

    .hrms-notification-section {
      padding: 4px 0 8px;
    }

    .hrms-notification-section+.hrms-notification-section {
      border-top: 1px solid var(--ems-border-light);
    }

    .hrms-notification-section h4 {
      margin: 0;
      padding: 8px 8px 4px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      color: var(--ems-muted);
      font-size: 11px;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: .04em;
    }

    .hrms-notification-section h4 em {
      min-width: 18px;
      height: 18px;
      padding: 0 5px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 999px;
      background: var(--ems-surface-soft);
      color: var(--ems-text);
      font-style: normal;
      font-size: 11px;
      font-weight: 600;
      letter-spacing: 0;
    }

    .hrms-notification-item {
      align-items: center;
      min-height: 0;
      padding: 8px;
      border-radius: 8px;
      cursor: pointer;
    }

    .hrms-notification-item:hover {
      transform: none;
      background: var(--ems-surface-soft);
      border-color: transparent;
    }

    .hrms-notification-icon {
      width: 32px;
      height: 32px;
      flex-basis: 32px;
      border-radius: 8px;
    }

    .hrms-notification-icon svg {
      width: 16px;
      height: 16px;
    }

    .hrms-notification-icon.is-orange {
      background: var(--ems-orange-soft);
      color: var(--ems-orange);
    }

    .hrms-notification-icon.is-blue {
      background: var(--ems-blue-soft);
      color: var(--ems-blue);
    }

    .hrms-notification-icon.is-purple {
      background: var(--ems-purple-soft);
      color: var(--ems-purple);
    }

    .hrms-notification-time {
      flex: 0 0 auto;
      color: var(--ems-muted);
      font-size: 11px;
      font-weight: 500;
      line-height: 1.2;
      text-align: right;
      white-space: nowrap;
    }

    .hrms-notification-foot {
      display: flex;
      gap: 8px;
      padding: 10px;
      border-top: 1px solid var(--ems-border-light);
    }

    .hrms-notification-link {
      flex: 1 1 0;
      height: 32px;
      border: 1px solid var(--ems-border-control);
      border-radius: 6px;
      background: var(--ems-control-bg, var(--ems-surface));
      color: var(--ems-text);
      font-size: 12px;
      font-weight: 600;
      font-family: "Outfit", var(--ems-font, sans-serif);
      cursor: pointer;
    }

    .hrms-notification-link:hover {
      background: var(--ems-surface-soft);
      border-color: var(--ems-border-focus);
    }

    .notification [data-hrms-notification-dot].has-count {
      top: 2px;
      right: 2px;
      width: auto;
      min-width: 16px;
      height: 16px;
      padding: 0 4px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 999px;
      background: var(--ems-danger-dot);
      color: #fff;
      font-size: 10px;
      font-weight: 600;
      line-height: 1;
    }

    .hrms-notification-count {
      min-width: 20px;
      height: 20px;
      padding: 0 6px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border-radius: 999px;
      background: var(--ems-primary);
      color: #fff;
      font-size: 11px;
      font-weight: 600;
    }

    /* Plain dot (no number). Numbered badges are styled by .has-count above. */
    .notification [data-hrms-notification-dot]:not([hidden]):not(.has-count) {
      display: block;
      top: 8px;
      right: 9px;
      width: 9px;
      height: 9px;
      border: 2px solid var(--ems-surface);
    }

    .notification [data-hrms-notification-dot].has-count:not([hidden]) {
      display: inline-flex;
      box-sizing: border-box;
      top: 3px;
      right: 3px;
      width: auto;
      min-width: 18px;
      height: 18px;
      padding: 0 4px;
      border: 2px solid var(--ems-surface);
      font-size: 10px;
      font-weight: 700;
      line-height: 1;
      letter-spacing: 0;
    }

    .hrms-search-panel {
      padding: 10px;
    }

    .hrms-search-list {
      max-height: 390px;
      overflow-y: auto;
      padding-right: 2px;
    }

    .hrms-search-avatar img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      border-radius: inherit;
    }

    .hrms-search-empty,
    .hrms-notification-empty {
      padding: 16px 12px;
      color: var(--ems-muted);
      font-size: 13px;
      font-weight: 550;
      text-align: center;
    }

    .hrms-notification-empty {
      padding: 4px 8px 10px;
      font-size: 12px;
      font-weight: 500;
      text-align: left;
    }

    .hrms-notification-empty.is-error {
      color: var(--ems-red);
    }
  </style>

  <!-- Main shell stylesheet (replace hrms.css with the new file) -->
  <link rel="stylesheet" href="<?= base_url('HRMS_Assets/css/hrms.css') . '?v=' . $asset_version; ?>">
  <link rel="stylesheet" href="<?= base_url('HRMS_Assets/css/hrms-dark-palettes.css') . '?v=' . $asset_version; ?>">
  <link rel="stylesheet" href="<?= base_url('HRMS_Assets/css/erp-scrollbars.css') . '?v=' . $asset_version; ?>">
  <link rel="stylesheet" href="<?= base_url('HRMS_Assets/css/exit-v2.css') . '?v=' . $asset_version; ?>">
  <link rel="stylesheet" href="<?= base_url('HRMS_Assets/css/employee-relations-v2.css') . '?v=' . $asset_version; ?>">
  <link rel="stylesheet" href="<?= base_url('HRMS_Assets/css/recruitment-onboarding-v2.css') . '?v=' . $asset_version; ?>">
  <link rel="stylesheet" href="<?= base_url('HRMS_Assets/css/requests-v2.css') . '?v=' . $asset_version; ?>">
  <link rel="stylesheet" href="<?= base_url('HRMS_Assets/css/careers-v2.css') . '?v=' . $asset_version; ?>">
  <link rel="stylesheet" href="<?= base_url('HRMS_Assets/css/recruitment-overview-v2.css') . '?v=' . $asset_version; ?>">
  <link rel="stylesheet" href="<?= base_url('HRMS_Assets/css/hiring-v2.css') . '?v=' . $asset_version; ?>">
  <link rel="stylesheet" href="<?= base_url('HRMS_Assets/css/candidates-v2.css') . '?v=' . $asset_version; ?>">
  <link rel="stylesheet" href="<?= base_url('HRMS_Assets/css/recruitment-v2.css') . '?v=' . $asset_version; ?>">
  <style>
    /* Avatar image / initial helper — keep here, it's tiny & page-specific */
    .admin-avatar {
      overflow: hidden;
      position: relative;
      flex-shrink: 0;
    }

    .admin-avatar img,
    .admin-avatar-initial {
      width: 100%;
      height: 100%;
      display: grid;
      place-items: center;
      border-radius: inherit;
    }

    .admin-avatar img {
      object-fit: cover;
    }

    .hrms-user-profile-link {
      cursor: pointer;
      color: inherit;
      font-weight: 900;
      text-decoration: none;
      border-bottom: 1px dashed transparent;
      transition: color .18s ease, border-color .18s ease, transform .18s ease;
    }

    .hrms-user-profile-link:hover {
      color: var(--ems-primary, #0f766e);
      border-bottom-color: currentColor;
    }

    /* added this for user profile popup //start */
    .hrms-profile-modal {
      position: fixed;
      inset: 0;
      z-index: 99999;
      display: none;
      padding: 22px;
      background: rgba(15, 23, 42, 0.42);
      backdrop-filter: blur(12px);
    }

    .hrms-profile-modal.is-open {
      display: block;
    }

    .hrms-profile-backdrop {
      position: absolute;
      inset: 0;
    }

    .hrms-profile-dialog {
      position: relative;
      z-index: 2;
      width: min(1240px, 100%);
      height: calc(100vh - 44px);
      margin: 0 auto;
      overflow: hidden;
      display: flex;
      flex-direction: column;
      border-radius: 28px;
      background: #ffffff;
      border: 1px solid rgba(15, 23, 42, 0.10);
      box-shadow: 0 32px 100px rgba(15, 23, 42, 0.30);
    }

    .hrms-profile-head {
      padding: 18px 22px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-bottom: 1px solid rgba(15, 23, 42, 0.08);
      background: linear-gradient(135deg, rgba(248, 250, 252, 0.96), rgba(255, 255, 255, 0.96));
    }

    .hrms-profile-person {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .hrms-profile-avatar {
      width: 44px;
      height: 44px;
      border-radius: 16px;
      display: grid;
      place-items: center;
      overflow: hidden;
      background: linear-gradient(135deg, #d9f99d, #2dd4bf);
      color: #064e3b;
      font-weight: 900;
    }

    .hrms-profile-avatar img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .hrms-profile-title h3 {
      margin: 0;
      font-size: 18px;
      font-weight: 900;
      color: #0f172a;
    }

    .hrms-profile-title p {
      margin: 4px 0 0;
      color: #64748b;
      font-size: 13px;
      font-weight: 700;
    }

    .hrms-profile-close {
      width: 40px;
      height: 40px;
      border: 0;
      border-radius: 14px;
      cursor: pointer;
      display: grid;
      place-items: center;
      background: rgba(15, 23, 42, 0.06);
      color: #0f172a;
    }

    .hrms-profile-close:hover {
      background: rgba(15, 23, 42, 0.12);
    }

    .hrms-profile-state {
      margin: 22px;
      padding: 18px;
      border-radius: 18px;
      background: rgba(15, 23, 42, 0.05);
      color: #0f172a;
      font-weight: 800;
    }

    .hrms-profile-state[data-state="error"] {
      background: rgba(239, 68, 68, 0.10);
      color: #991b1b;
    }

    .hrms-profile-body {
      flex: 1;
      overflow: auto;
      padding: 22px;
      background:
        radial-gradient(circle at top left, rgba(16, 185, 129, 0.08), transparent 34%),
        linear-gradient(180deg, #f8fafc, #ffffff);
    }

    .hrms-profile-grid {
      display: flex;
      flex-direction: column;
      gap: 18px;
    }

    .hrms-profile-hero-card {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 18px;
      padding: 22px;
      border-radius: 26px;
      background: linear-gradient(135deg, rgba(209, 250, 229, 0.96), rgba(255, 255, 255, 0.94));
      border: 1px solid rgba(16, 185, 129, 0.16);
    }

    .hrms-profile-hero-main {
      display: flex;
      align-items: center;
      gap: 18px;
    }

    .hrms-profile-big-avatar {
      width: 112px;
      height: 112px;
      border-radius: 30px;
      display: grid;
      place-items: center;
      overflow: hidden;
      background: linear-gradient(135deg, #dcfce7, #14b8a6);
      color: #064e3b;
      font-size: 34px;
      font-weight: 900;
    }

    .hrms-profile-big-avatar img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .hrms-profile-kicker {
      margin: 0 0 6px;
      color: #059669;
      font-size: 12px;
      font-weight: 900;
      letter-spacing: .08em;
      text-transform: uppercase;
    }

    .hrms-profile-hero-card h2 {
      margin: 0;
      font-size: clamp(26px, 3vw, 38px);
      color: #0f172a;
    }

    .hrms-profile-hero-sub {
      margin: 8px 0 0;
      color: #64748b;
      font-size: 14px;
      font-weight: 700;
    }

    .hrms-profile-tags {
      margin-top: 12px;
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
    }

    .hrms-profile-tags span {
      padding: 7px 11px;
      border-radius: 999px;
      background: rgba(15, 23, 42, 0.06);
      color: #334155;
      font-size: 12px;
      font-weight: 900;
    }

    .hrms-profile-tags .is-success {
      background: rgba(16, 185, 129, 0.14);
      color: #047857;
    }

    .hrms-profile-dashboard-grid {
      display: grid;
      grid-template-columns: minmax(240px, .85fr) minmax(340px, 1.4fr) minmax(260px, .95fr);
      gap: 18px;
    }

    .hrms-profile-card {
      padding: 18px;
      border-radius: 22px;
      background: rgba(255, 255, 255, 0.92);
      border: 1px solid rgba(15, 23, 42, 0.08);
      box-shadow: 0 12px 32px rgba(15, 23, 42, 0.06);
    }

    .hrms-profile-card-wide {
      grid-column: span 2;
    }

    .hrms-profile-card h3 {
      margin: 0 0 14px;
      font-size: 16px;
      font-weight: 900;
      color: #0f172a;
    }

    .hrms-profile-card-head {
      display: flex;
      justify-content: space-between;
      gap: 12px;
      align-items: center;
      margin-bottom: 14px;
    }

    .hrms-profile-card-head h3 {
      margin: 0;
    }

    .hrms-profile-card-head span {
      color: #64748b;
      font-size: 12px;
      font-weight: 900;
    }

    .hrms-profile-row,
    .hrms-profile-list-item {
      display: flex;
      justify-content: space-between;
      gap: 14px;
      padding: 11px 0;
      border-top: 1px solid rgba(15, 23, 42, 0.07);
    }

    .hrms-profile-row:first-of-type {
      border-top: 0;
    }

    .hrms-profile-row span,
    .hrms-profile-list-item span {
      color: #64748b;
      font-size: 12px;
      font-weight: 800;
    }

    .hrms-profile-row strong,
    .hrms-profile-list-item strong {
      color: #0f172a;
      font-size: 13px;
      text-align: right;
    }

    .hrms-profile-stat-grid {
      display: grid;
      grid-template-columns: repeat(6, minmax(92px, 1fr));
      gap: 12px;
    }

    .hrms-profile-stat {
      padding: 14px;
      border-radius: 18px;
      background: rgba(16, 185, 129, 0.09);
    }

    .hrms-profile-stat strong {
      display: block;
      font-size: 22px;
      color: #0f172a;
    }

    .hrms-profile-stat span {
      display: block;
      margin-top: 4px;
      color: #64748b;
      font-size: 12px;
      font-weight: 900;
    }

    .hrms-profile-chart-title {
      margin-top: 20px;
      display: flex;
      align-items: end;
      justify-content: space-between;
      gap: 12px;
    }

    .hrms-profile-chart-title strong {
      font-size: 14px;
      color: #0f172a;
    }

    .hrms-profile-chart-title span {
      color: #64748b;
      font-size: 12px;
      font-weight: 900;
    }

    .hrms-profile-mini-chart {
      height: 150px;
      display: flex;
      align-items: end;
      gap: 12px;
      margin-top: 18px;
      padding-top: 10px;
    }

    .hrms-profile-chart-bar {
      flex: 1;
      height: 100%;
      display: flex;
      flex-direction: column;
      justify-content: end;
      gap: 8px;
      text-align: center;
    }

    .hrms-profile-chart-bar em {
      font-style: normal;
      font-size: 11px;
      font-weight: 900;
      color: #0f766e;
    }

    .hrms-profile-chart-bar span {
      display: block;
      min-height: 8px;
      border-radius: 12px 12px 4px 4px;
      background: linear-gradient(180deg, #34d399, #0f766e);
    }

    .hrms-profile-chart-bar small {
      color: #64748b;
      font-size: 11px;
      font-weight: 900;
    }

    .hrms-profile-activity-list {
      display: grid;
      grid-template-columns: repeat(2, minmax(220px, 1fr));
      gap: 10px;
    }

    .hrms-profile-activity-item {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
      padding: 13px;
      border-radius: 16px;
      background: rgba(15, 23, 42, 0.035);
      border: 1px solid rgba(15, 23, 42, 0.06);
    }

    .hrms-profile-activity-item strong {
      display: block;
      font-size: 13px;
      color: #0f172a;
    }

    .hrms-profile-activity-item span {
      display: block;
      margin-top: 3px;
      color: #64748b;
      font-size: 12px;
    }

    .hrms-profile-activity-item time {
      white-space: nowrap;
      font-size: 11px;
      font-weight: 900;
      color: #64748b;
    }

    @media (max-width: 1100px) {
      .hrms-profile-dashboard-grid {
        grid-template-columns: 1fr 1fr;
      }

      .hrms-profile-card-wide {
        grid-column: span 2;
      }

      .hrms-profile-stat-grid {
        grid-template-columns: repeat(3, 1fr);
      }
    }

    @media (max-width: 720px) {
      .hrms-profile-modal {
        padding: 0;
      }

      .hrms-profile-dialog {
        height: 100vh;
        border-radius: 0;
      }

      .hrms-profile-hero-card,
      .hrms-profile-hero-main {
        align-items: flex-start;
        flex-direction: column;
      }

      .hrms-profile-dashboard-grid,
      .hrms-profile-activity-list {
        grid-template-columns: 1fr;
      }

      .hrms-profile-card-wide {
        grid-column: auto;
      }

      .hrms-profile-stat-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

.hrms-datetime-pill {
  min-width: 132px;
  height: 46px;
  padding: 0 12px 0 6px;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  border: 1px solid var(--ems-border-control);
  border-radius: 16px;
  background: var(--ems-surface);
  color: var(--ems-text-deep);
  box-shadow: var(--ems-shadow-card);
  transition: background .22s ease, border-color .22s ease, transform .22s ease, box-shadow .22s ease;
}

.hrms-datetime-pill:hover {
  background: var(--ems-control-hover-bg);
  border-color: var(--ems-border-control-hover);
  transform: translateY(-1px);
  box-shadow: var(--ems-shadow-card-hover);
}

.hrms-datetime-icon {
  width: 32px;
  height: 32px;
  flex: 0 0 32px;
  display: grid;
  place-items: center;
  border-radius: 12px;
  background: var(--ems-text-deep);
  color: var(--ems-surface);
}

.hrms-datetime-icon img {
  width: 19px;
  height: 19px;
  display: block;
  filter: brightness(0) invert(1);
}

.hrms-datetime-copy {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  line-height: 1.08;
}

.hrms-datetime-copy strong {
  font-size: 13px;
  font-weight: 600;
  color: var(--ems-text-deep);
  letter-spacing: -0.02em;
}

.hrms-datetime-copy small {
  margin-top: 2px;
  font-size: 11px;
  font-weight: 560;
  color: var(--ems-text-muted);
  letter-spacing: -0.01em;
}

body[data-theme="dark"] .hrms-datetime-icon {
  background: #ffffff;
  color: #071812;
}

@media (max-width: 768px) {
  .hrms-global-search {
    display: none !important;
  }

  .main-navbar {
    padding-left: 12px !important;
    padding-right: 12px !important;
    gap: 8px !important;
    overflow: hidden;
  }

  .nav-right {
    flex: 1 1 auto !important;
    gap: 8px !important;
    min-width: 0 !important;
    justify-content: flex-end !important;
  }

  .hrms-datetime-pill {
    display: inline-flex !important;
    order: -1;
    flex: 0 1 auto;
    min-width: 0 !important;
    width: auto;
    max-width: 100%;
    height: 40px;
    margin-right: auto;
    padding: 0 10px 0 5px;
    gap: 6px;
    border-radius: 12px;
  }

  .hrms-datetime-pill:hover {
    transform: none;
  }

  .hrms-datetime-icon {
    width: 26px;
    height: 26px;
    flex-basis: 26px;
    border-radius: 8px;
  }

  .hrms-datetime-icon img {
    width: 15px;
    height: 15px;
  }

  .hrms-datetime-copy {
    min-width: 0;
    max-width: 100%;
  }

  .hrms-datetime-copy strong,
  .hrms-datetime-copy small {
    display: block;
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
}

body[data-theme="dark"] .hrms-datetime-icon img {
  filter: brightness(0);
}

    /* end */
  </style>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="<?= base_url('HRMS_Assets/css/hrms-mobile-shell.css') . '?v=20261203webview1'; ?>">
  <link rel="stylesheet" href="<?= base_url('HRMS_Assets/css/hrms-employee-self.css') . '?v=20261209sa11'; ?>">
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
</head>

<!--
    IMPORTANT: data-theme is intentionally omitted here.
    The inline <script> above already set it on <html>.
    The JS shell (hrms.js → initThemeToggle) will set it on <body>
    after DOMContentLoaded using the same localStorage value.
    Hard-coding it from PHP would override the user's saved preference
    with whatever the server thinks (always 'light'), causing a mismatch.
-->

<body
  data-user-id="<?= hrms_e((string) $external_user_id); ?>"
  data-hrms-user-id="<?= hrms_e((string) $hrms_user_id); ?>"
  data-brand-id="<?= hrms_e((string) $brand_id); ?>"
  data-erp-brand-id="<?= hrms_e((string) $erp_brand_id); ?>"
  data-role-key="<?= hrms_e($role_key); ?>"
  data-auth-query="<?= hrms_e($hrms_auth_query); ?>"
  data-base-url="<?= hrms_e(base_url()); ?>">

  <div class="app-shell">

    <!-- ══════════════════════════════════════════════════
             SIDEBAR
        ══════════════════════════════════════════════════ -->
    <aside class="sidebar" id="sidebar" aria-label="Primary navigation">

      <div class="brand-box">
        <div class="brand-logo" aria-label="<?= hrms_e($brand_name !== '' ? $brand_name : 'HRMS'); ?> logo">
          <?php if ($brand_logo_url !== ''): ?>
            <img
              src="<?= hrms_e($brand_logo_url . (strpos($brand_logo_url, '?') === false ? '?v=' . $asset_version : '&v=' . $asset_version)); ?>"
              alt="<?= hrms_e($brand_name); ?> Logo">
          <?php else: ?>
            <span class="brand-logo-letter" aria-hidden="true"><?= hrms_e($brand_initial); ?></span>
          <?php endif; ?>
        </div>
        <div class="brand-text">
          <div class="brand-title" title="<?= hrms_e($brand_name); ?>"><?= hrms_e($brand_name); ?></div>
          <div class="brand-subtitle">HRMS</div>
        </div>
      </div>

      <nav class="sidebar-nav" data-erp-scroll="main">

        <!-- added this for role and permission //start -->
        <?php if ($canNavDashboard): ?>
          <a href="#dashboard" class="nav-item" data-route="dashboard">
            <i data-lucide="layout-dashboard"></i>
            <span>Dashboard</span>
          </a>
        <?php endif; ?>

        <?php if ($canNavMyProfile): ?>
          <a href="#my-profile" class="nav-item" data-route="my-profile" data-hrms-profile-nav>
            <i data-lucide="user-round"></i>
            <span>My Profile</span>
          </a>
        <?php endif; ?>

        <?php if ($canNavEmployeesGroup): ?>
          <div class="nav-group">
            <button type="button" class="nav-item nav-parent" data-group="employees" aria-expanded="false">
              <i data-lucide="users"></i>
              <span>Employees</span>
              <i data-lucide="chevron-down" class="chevron"></i>
            </button>
            <div class="nav-sub" id="group-employees">
              <?php if ($canNavEmployeeList): ?><a href="#employee-list" data-route="employee-list">Employee Directory</a><?php endif; ?>
              <?php if ($canNavDepartments): ?><a href="#departments" data-route="departments">Departments</a><?php endif; ?>
              <?php if ($canNavDesignations): ?><a href="#designations" data-route="designations">Designations</a><?php endif; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($canNavAttendanceGroup): ?>
          <div class="nav-group">
            <button type="button" class="nav-item nav-parent" data-group="attendance" aria-expanded="false">
              <i data-lucide="calendar-check"></i>
              <span>Attendance</span>
              <i data-lucide="chevron-down" class="chevron"></i>
            </button>
            <div class="nav-sub" id="group-attendance">
              <?php if ($canNavDailyAttendance): ?><a href="#daily-attendance" data-route="daily-attendance">Daily Attendance</a><?php endif; ?>
              <?php if ($canNavMonthlyAttendance): ?><a href="#monthly-attendance" data-route="monthly-attendance">Monthly Attendance</a><?php endif; ?>
              <?php if ($canNavManualAttendance): ?><a href="#manual-attendance" data-route="manual-attendance">Manual Attendance</a><?php endif; ?>
              <?php if ($canNavAttendanceCorrections): ?><a href="#attendance-workbench" data-route="attendance-workbench">Attendance Workbench</a><?php endif; ?>
              <?php if ($canNavAttendanceSettings): ?><a href="#attendance-settings" data-route="attendance-settings">Attendance Settings</a><?php endif; ?>
            </div>
          </div>  
        <?php endif; ?>





        <?php if ($canNavFieldOperations): ?>
          <div class="nav-group">
            <button type="button" class="nav-item nav-parent" data-group="field-operations" aria-expanded="false">
              <i data-lucide="map-pinned"></i>
              <span>Field Operations</span>
              <i data-lucide="chevron-down" class="chevron"></i>
            </button>
            <div class="nav-sub" id="group-field-operations">
              <?php if ($foShowEmployeeSelfNav): ?>
              <?php if ($foShowDualFoNav): ?><div class="nav-sub-label">My Work</div><?php endif; ?>
              <a href="#field-operations-my-work" data-route="field-operations-my-work">My Field Work</a>
              <a href="#field-operations-my-claims" data-route="field-operations-my-claims">My Claims</a>
              <?php endif; ?>
              <?php if ($foShowManagerNav): ?>
              <?php if ($foShowDualFoNav): ?><div class="nav-sub-label">Management</div><?php endif; ?>
              <a href="#field-operations-overview" data-route="field-operations-overview">Overview</a>
              <a href="#field-operations-field-work" data-route="field-operations-field-work">Field Work</a>
              <a href="#field-operations-travel-claims" data-route="field-operations-travel-claims">Expense Claims</a>
              <?php endif; ?>
              <?php if ($canNavFieldOperationsSettings): ?>
              <?php if ($foShowDualFoNav): ?><div class="nav-sub-label">Administration</div><?php endif; ?>
              <a href="#field-operations-settings" data-route="field-operations-settings">Settings</a>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($canNavLogsGroup): ?>
          <div class="nav-group">
            <button type="button" class="nav-item nav-parent" data-group="logs" aria-expanded="false">
              <i data-lucide="scroll-text"></i>
              <span>Logs & Monitoring</span>
              <i data-lucide="chevron-down" class="chevron"></i>
            </button>
            <div class="nav-sub" id="group-logs">
              <?php if ($canNavDeviceLogs): ?><a href="#device-logs" data-route="device-logs">Device Logs & Health</a><?php endif; ?>
              <?php if ($canNavSyncRuns): ?><a href="#sync-runs" data-route="sync-runs">Sync Runs</a><?php endif; ?>
              <?php if ($canNavFaceLogs): ?><a href="#face-logs" data-route="face-logs">Face Logs</a><?php endif; ?>
              <?php if ($canNavActivityLogs): ?><a href="#activity-logs" data-route="activity-logs">Admin Activity Logs</a><?php endif; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($canNavPayrollGroup): ?>
          <a href="#payroll" class="nav-item" data-route="payroll">
            <i data-lucide="wallet-cards"></i>
            <span>Payroll</span>
          </a>
        <?php endif; ?>

        <?php if ($canNavEmployeeCareers): ?>
          <a href="#employee-careers" class="nav-item" data-route="employee-careers">
            <i data-lucide="heart-handshake"></i>
            <span>Careers</span>
          </a>
        <?php endif; ?>

        <?php if ($canNavMyInterviews): ?>
          <a href="#my-interviews" class="nav-item" data-route="my-interviews">
            <i data-lucide="calendar-check"></i>
            <span>My Interviews</span>
          </a>
        <?php endif; ?>
        <?php if ($canNavRecruitment): ?>
          <div class="nav-group">
            <button type="button" class="nav-item nav-parent" data-group="recruitment" aria-expanded="false">
              <i data-lucide="briefcase-business"></i>
              <span>Recruitment</span>
              <i data-lucide="chevron-down" class="chevron"></i>
            </button>
            <div class="nav-sub" id="group-recruitment">
              <?php if ($canNavRecruitmentDashboard): ?><a href="#recruitment-dashboard" data-route="recruitment-dashboard">Overview</a><?php endif; ?>
              <?php if ($canNavRecruitmentHiringJobs): ?><a href="#recruitment-hiring-jobs" data-route="recruitment-hiring-jobs">Hiring</a><?php endif; ?>
              <?php if ($canNavRecruitmentCandidatesWorkspace): ?>
                <?php $recruitmentCandidatesRoute = $canNavRecruitmentCandidatePipeline ? 'recruitment-candidate-pipeline' : 'recruitment-selection-offers'; ?>
                <a href="#<?= esc($recruitmentCandidatesRoute) ?>" data-route="recruitment-candidate-pipeline">Candidates</a>
              <?php endif; ?>
              <?php if ($canNavRecruitmentOnboarding): ?><a href="#recruitment-onboarding" data-route="recruitment-onboarding">Onboarding</a><?php endif; ?>
              <?php if ($canNavRecruitmentSetup): ?><a href="#recruitment-setup" data-route="recruitment-setup">Settings</a><?php endif; ?>
            </div>
          </div>
          <?php endif; ?>

          <?php if (!empty($canNavExitV2)): ?>
            <a href="#exit-management-v2" class="nav-item" data-route="exit-management-v2">
              <i data-lucide="log-out"></i>
              <span>Exit Management</span>
            </a>
          <?php endif; ?>

          <?php if ($canNavHrCases): ?>
            <?php if ($canNavHrCasesV2): ?>
              <a href="#employee-relations-v2" class="nav-item" data-route="employee-relations-v2">
                <i data-lucide="shield-alert"></i>
                <span>Employee Relations</span>
              </a>
            <?php else: ?>
              <div class="nav-group">
                <button type="button" class="nav-item nav-parent" data-group="hr-cases" aria-expanded="false">
                  <i data-lucide="shield-alert"></i>
                  <span>Employee Relations</span>
                  <i data-lucide="chevron-down" class="chevron"></i>
                </button>
                <div class="nav-sub" id="group-hr-cases">
                  <?php if ($canNavHrCasesSelfOnly): ?>
                    <?php if ($canNavHrCasesCases): ?><a href="#hr-cases-my-actions" data-route="hr-cases-my-actions">My ER Actions</a><?php endif; ?>
                  <?php else: ?>
                    <?php if ($canNavHrCasesCases): ?><a href="#hr-cases-cases" data-route="hr-cases-cases">ER Cases</a><?php endif; ?>
                  <?php endif; ?>
                </div>
              </div>
            <?php endif; ?>
          <?php endif; ?>

          <?php if ($canNavWorkHiveGroup): ?>
          <div class="nav-group">
            <button type="button" class="nav-item nav-parent" data-group="workhive" aria-expanded="false">
              <i data-lucide="activity-square"></i>
              <span>WorkHive</span>
              <i data-lucide="chevron-down" class="chevron"></i>
            </button>
            <div class="nav-sub" id="group-workhive">
              <?php if ($canNavWorkHive): ?><a href="#work-hive" data-route="work-hive">WorkHive</a><?php endif; ?>
              <?php if ($canNavPerformanceRules): ?><a href="#performance-rules" data-route="performance-rules">Performance Rules</a><?php endif; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($canNavRequests): ?>
          <a href="#requests" class="nav-item" data-route="requests">
            <i data-lucide="send"></i>
            <span>Requests</span>
          </a>
        <?php endif; ?>

        <?php if ($canNavPerformance): ?>
          <div class="nav-group">
            <button type="button" class="nav-item nav-parent" data-group="performance" aria-expanded="false">
              <i data-lucide="chart-no-axes-combined"></i>
              <span>Performance</span>
              <i data-lucide="chevron-down" class="chevron"></i>
            </button>
            <div class="nav-sub" id="group-performance">
              <?php if ($canNavPerformanceOwn || $canNavPerformanceTeam): ?><a href="#performance-overview" data-route="performance-overview">Overview</a><?php endif; ?>
              <?php if ($canNavPerformanceOwn || $canNavPerformanceTeam): ?><a href="#performance-objectives" data-route="performance-objectives">KRAs &amp; KPIs</a><?php endif; ?>
              <?php if ($canNavPerformanceTeam): ?><a href="#performance-team" data-route="performance-team">Team Performance</a><?php endif; ?>
              <?php if ($canNavPerformanceOwn || $canNavPerformanceTeam): ?><a href="#performance-appraisals" data-route="performance-appraisals">Appraisals</a><?php endif; ?>
              <?php if ($canNavPerformanceWorkbench): ?><a href="#performance-workbench" data-route="performance-workbench">Workbench</a><?php endif; ?>
              <?php if ($canNavPerformanceSettings): ?><a href="#performance-settings" data-route="performance-settings">Settings</a><?php endif; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($showLegacyAppraisalsNav && $canNavAppraisals): ?>
          <div class="nav-group">
            <button type="button" class="nav-item nav-parent" data-group="appraisals" aria-expanded="false">
              <i data-lucide="trophy"></i>
              <span>Appraisals</span>
              <i data-lucide="chevron-down" class="chevron"></i>
            </button>
            <div class="nav-sub" id="group-appraisals">
              <?php if ($canNavAppraisalDashboard): ?><a href="#appraisal-dashboard" data-route="appraisal-dashboard">Appraisal Dashboard</a><?php endif; ?>
              <?php if ($canNavMyAppraisal): ?><a href="#my-appraisal" data-route="my-appraisal">My Appraisal</a><?php endif; ?>
              <?php if ($canNavTeamAppraisals): ?><a href="#team-appraisals" data-route="team-appraisals">Team Appraisals</a><?php endif; ?>
              <?php if ($canNavAppraisalSetup): ?><a href="#appraisal-setup" data-route="appraisal-setup">Appraisal Setup</a><?php endif; ?>
              <?php if ($canNavReviewFinalize): ?><a href="#review-finalize" data-route="review-finalize">Review &amp; Finalize</a><?php endif; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($canNavMessages): ?>
          <a href="#messages" class="nav-item" data-route="messages">
            <i data-lucide="message-square-text"></i>
            <span>Messages</span>
          </a>
        <?php endif; ?>

        <?php if ($canNavSettings): ?>
          <a href="#settings" class="nav-item" data-route="settings">
            <i data-lucide="settings"></i>
            <span>Settings</span>
          </a>
        <?php endif; ?>

        <?php if ($canNavRolesPermissions): ?>
          <a href="#roles-permissions" class="nav-item" data-route="roles-permissions">
            <i data-lucide="shield-check"></i>
            <span>Roles & Permissions</span>
          </a>
        <?php endif; ?>
        <!-- end -->

      </nav>

    </aside>

    <div class="mobile-backdrop" id="mobileBackdrop"></div>

    <!-- ══════════════════════════════════════════════════
             MAIN AREA
        ══════════════════════════════════════════════════ -->
    <section class="main-area">

      <header class="main-navbar">

        <div class="nav-left">
          <button type="button" class="icon-button menu-button" id="menuToggle" aria-label="Open menu">
            <i data-lucide="menu"></i>
          </button>
        </div>

        <div class="hrms-mobile-brand"><strong><?= hrms_e($brand_name); ?></strong><small>HRMS</small></div>
        <div class="nav-center">
          <label class="search-box hrms-global-search" aria-label="Search employees" data-hrms-global-search>
            <i data-lucide="search"></i>
            <input type="search" placeholder="Search employee by name, ID, code, email..." autocomplete="off" data-hrms-global-search-input />
          </label>
        </div>

        <div class="nav-right">

          <!--
                        THEME TOGGLE
                        id="hrmsThemeToggle"  — targeted by CSS and JS.
                        data-theme-icon       — JS swaps the Lucide icon here.
                        data-theme-label      — JS updates the text here.
                        No extra wrapper divs or class names needed.
                    -->
          <button
            id="hrmsThemeToggle"
            type="button"
            class="hrms-theme-switch"
            aria-pressed="false"
            aria-label="Switch to dark mode">
            <span class="hrms-theme-track" aria-hidden="true">
              <span class="hrms-theme-option hrms-theme-sun"><i data-lucide="sun"></i></span>
              <span class="hrms-theme-option hrms-theme-moon"><i data-lucide="moon"></i></span>
              <span class="hrms-theme-thumb" data-theme-icon><i data-lucide="sun"></i></span>
            </span>

          </button>

         <button
  type="button"
  class="hrms-datetime-pill"
  aria-label="Current date and time">
  <span class="hrms-datetime-icon">
    <img
      src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIyNCIgaGVpZ2h0PSIyNCIgdmlld0JveD0iMCAwIDI0IDI0IiBmaWxsPSJub25lIiBzdHJva2U9ImN1cnJlbnRDb2xvciIgc3Ryb2tlLXdpZHRoPSIyIiBzdHJva2UtbGluZWNhcD0icm91bmQiIHN0cm9rZS1saW5lam9pbj0icm91bmQiIGNsYXNzPSJsdWNpZGUgbHVjaWRlLWNsb2NrLWZhZGluZy1pY29uIGx1Y2lkZS1jbG9jay1mYWRpbmciPjxwYXRoIGQ9Ik0xMiAyYTEwIDEwIDAgMCAxIDcuMzggMTYuNzUiLz48cGF0aCBkPSJNMTIgNnY2bDQgMiIvPjxwYXRoIGQ9Ik0yLjUgOC44NzVhMTAgMTAgMCAwIDAtLjUgMyIvPjxwYXRoIGQ9Ik0yLjgzIDE2YTEwIDEwIDAgMCAwIDIuNDMgMy40Ii8+PHBhdGggZD0iTTQuNjM2IDUuMjM1YTEwIDEwIDAgMCAxIC44OTEtLjg1NyIvPjxwYXRoIGQ9Ik04LjY0NCAyMS40MmExMCAxMCAwIDAgMCA3LjYzMS0uMzgiLz48L3N2Zz4="
      alt=""
      aria-hidden="true">
  </span>
  <span class="hrms-datetime-copy">
    <strong id="hrmsNowTime"><?= date('g:i A'); ?></strong>
    <small id="hrmsNowDate"><?= date('M j, Y'); ?></small>
  </span>
</button>

          <button type="button" class="icon-button notification" aria-label="Notifications" aria-haspopup="menu" aria-expanded="false" data-hrms-notification-trigger>
            <i data-lucide="bell"></i>
            <span data-hrms-notification-dot hidden></span>
          </button>

          <button
            type="button"
            class="admin-chip"
            aria-label="Open account menu"
            aria-haspopup="menu"
            aria-expanded="false"
            data-topbar-user-chip
            data-hrms-account-trigger
            data-hrms-account-user-id="<?= (int) $hrms_user_id; ?>"
            data-hrms-account-user-name="<?= hrms_e($appusername); ?>">
            <span class="admin-avatar" id="topbarUserAvatar" data-initial="<?= hrms_e($user_initial); ?>">
              <?php if ($user_photo_url !== ''): ?>
                <img
                  src="<?= hrms_e($user_photo_url . (strpos($user_photo_url, '?') === false ? '?v=' . $asset_version : '&v=' . $asset_version)); ?>"
                  alt="<?= hrms_e($appusername); ?> profile photo">
              <?php else: ?>
                <span class="admin-avatar-initial"><?= hrms_e($user_initial); ?></span>
              <?php endif; ?>
            </span>
            <span class="admin-copy">
              <strong id="topbarUserName"><?= hrms_e($appusername); ?></strong>
              <small id="topbarUserRole"><?= hrms_e($role_name); ?></small>
            </span>
            <i data-lucide="chevron-down" class="chevron-icon"></i>
          </button>

        </div>
      </header>

      <div class="container">
        <main class="content" id="appContent" data-erp-scroll="main">

        </main>
      </div>

    </section>
  </div>
  <!-- HRMS account dropdown + employee quick profile popover -->
  <div class="hrms-account-menu" data-hrms-account-menu hidden aria-hidden="true"></div>
  <div class="hrms-employee-popover" data-hrms-employee-popover hidden aria-hidden="true">
    <div class="hrms-popover-state" data-hrms-employee-card-state hidden></div>
    <div class="hrms-popover-body" data-hrms-employee-card-body></div>
  </div>
  <div class="hrms-language-menu" data-hrms-language-menu hidden aria-hidden="true"></div>
  <div class="hrms-notification-menu" data-hrms-notification-menu hidden aria-hidden="true"></div>
  <div class="hrms-global-search-results" data-hrms-global-search-results hidden aria-hidden="true"></div>

  <!-- ══════════════════════════════════════════════════
         GLOBAL JS CONTEXT
    ══════════════════════════════════════════════════ -->
  <script>
    window.HRMS_ADMIN = {
      baseUrl: "<?= hrms_e(base_url()); ?>",
      authQuery: "<?= hrms_e($hrms_auth_query); ?>",
      context: {
        externalUserId: <?= (int) $external_user_id; ?>,
        hrmsUserId: <?= (int) $hrms_user_id; ?>,
        brandId: <?= json_encode((string) $brand_id, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
        erpBrandId: <?= json_encode((string) $erp_brand_id, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
        appuser: "<?= hrms_e($appusername); ?>",
        appuserPhoto: "<?= hrms_e($user_photo_url); ?>",
        roleKey: "<?= hrms_e($role_key); ?>",
        roleName: "<?= hrms_e($role_name); ?>"
      },
      accountMenu: <?= json_encode($hrms_account_menu, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
      csrf: {
        name: <?= json_encode(function_exists('csrf_token') ? (string) csrf_token() : 'rise_csrf_token'); ?>,
        hash: <?= json_encode(function_exists('csrf_hash') ? (string) csrf_hash() : ''); ?>,
        header: <?= json_encode(function_exists('csrf_header') ? (string) csrf_header() : 'X-CSRF-TOKEN'); ?>
      },
      endpoints: {
        page: "<?= hrms_e(site_url('hrms/admin/page')); ?>",
        context: "<?= hrms_e(site_url('hrms/admin/context')); ?>",
        summary: "<?= hrms_e(site_url('hrms/admin/summary')); ?>",
        attendanceDefaultsInitialize: "<?= hrms_e((!empty($hrms_context['can_login']) && \App\Services\HRMS\Authorization\FactorBranchId::normalize($hrms_context['branch_id'] ?? '') === '' && (in_array('*', $permissions, true) || in_array('organization_rules.manage', $permissions, true))) ? site_url('hrms/admin/organization/defaults-initialize') : ''); ?>",

        // added this for user profile popup //start
        userProfile: "<?= hrms_e(site_url('hrms/admin/users/profile')); ?>",
        // end
        userSearch: "<?= hrms_e(site_url('hrms/messages/users/search')); ?>",
        employeeQuickSearch: "<?= hrms_e(site_url('hrms/admin/employees-quick-search')); ?>",
        messagesInit: "<?= hrms_e(site_url('hrms/messages/init')); ?>",
        announcementsList: "<?= hrms_e(site_url('hrms/announcements/list')); ?>",
        announcementCounts: "<?= hrms_e(site_url('hrms/announcements/counts')); ?>",
        requestsData: "<?= hrms_e(site_url('hrms/admin/requests/data')); ?>",
        gridSyncContinue: "<?= hrms_e((in_array('*', $permissions, true) || in_array('users.identity.view', $permissions, true) || in_array('factor_assets.manage', $permissions, true)) ? site_url('hrms/admin/grid-sync/continue') : ''); ?>"
      }
    };
    window.HRMS_SHELL_REALTIME = <?= json_encode((function () use ($hrms_context) {
        $factorUserId = (int) ($hrms_context['factor_user_id'] ?? 0);
        $config = array(
            'realtimeEnabled' => false,
            'websocketUrl' => 'wss://efactor.tech:33060',
            'factorUserId' => $factorUserId,
            'gridId' => '',
            'gridDirectory' => array(),
            'realtimeDisabledReason' => '',
        );
        try {
            if (class_exists('\\App\\Services\\Messaging\\MessagingRealtimeService')) {
                $loaded = (new \App\Services\Messaging\MessagingRealtimeService())->clientConfig($factorUserId);
                if (is_array($loaded)) {
                    $config = array_merge($config, $loaded);
                }
            }
        } catch (\Throwable $e) {
            $config['realtimeEnabled'] = false;
            $config['realtimeDisabledReason'] = 'Realtime is off because the messaging setup could not be read.';
        }
        $config['factorUserId'] = $factorUserId;
        return $config;
    })(), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
  </script>
  <script src="<?= base_url('HRMS_Assets/js/hrms-messaging-realtime.js') . '?v=' . $asset_version; ?>"></script>

  <!-- Topbar user chip updater (called from page partials) -->
  <script>
    (function() {
      "use strict";

      function escapeHtml(v) {
        return String(v == null ? "" : v)
          .replace(/&/g, "&amp;").replace(/</g, "&lt;")
          .replace(/>/g, "&gt;").replace(/"/g, "&quot;")
          .replace(/'/g, "&#039;");
      }

      function initialFromName(name) {
        var c = String(name || "").trim();
        return c ? c.charAt(0).toUpperCase() : "A";
      }

      function cacheBust(url) {
        if (!url) return "";
        return url + (url.indexOf("?") === -1 ? "?v=" : "&v=") + Date.now();
      }

      function setTopbarAvatar(photoUrl, displayName) {
        var avatar = document.getElementById("topbarUserAvatar");
        if (!avatar) return;
        var initial = initialFromName(displayName || avatar.dataset.initial || "A");
        avatar.dataset.initial = initial;
        avatar.innerHTML = photoUrl ?
          '<img src="' + escapeHtml(cacheBust(photoUrl)) + '" alt="' + escapeHtml(displayName || "User") + ' profile photo">' :
          '<span class="admin-avatar-initial">' + escapeHtml(initial) + '</span>';
      }

      function updateTopbarUser(profile) {
        profile = profile || {};
        var name = profile.display_name || profile.name || profile.appuser || "";
        var role = profile.role_name || profile.roleName || "";
        var photo = profile.profile_photo_url || profile.profile_photo_path || profile.photo_url || profile.avatar_url || "";

        var nameEl = document.getElementById("topbarUserName");
        var roleEl = document.getElementById("topbarUserRole");
        if (name && nameEl) nameEl.textContent = name;
        if (role && roleEl) roleEl.textContent = role;

        setTopbarAvatar(photo, name || (nameEl ? nameEl.textContent : "User"));

        window.HRMS_ADMIN = window.HRMS_ADMIN || {};
        window.HRMS_ADMIN.context = window.HRMS_ADMIN.context || {};
        if (name) window.HRMS_ADMIN.context.appuser = name;
        if (role) window.HRMS_ADMIN.context.roleName = role;
        if (photo) window.HRMS_ADMIN.context.appuserPhoto = photo;
      }

      window.HRMS_ADMIN = window.HRMS_ADMIN || {};
      window.HRMS_ADMIN.updateTopbarUser = updateTopbarUser;

      document.addEventListener("hrms:admin-profile-updated", function(e) {
        updateTopbarUser(e.detail || {});
      });

      function updateTopbarClock() {
        var now = new Date();
        var timeEl = document.getElementById("hrmsNowTime");
        var dateEl = document.getElementById("hrmsNowDate");
        if (timeEl) {
          timeEl.textContent = now.toLocaleTimeString([], { hour: "numeric", minute: "2-digit" });
        }
        if (dateEl) {
          dateEl.textContent = now.toLocaleDateString([], { month: "short", day: "numeric", year: "numeric" });
        }
      }

      updateTopbarClock();
      window.setInterval(updateTopbarClock, 30000);
    })();
  </script>

  <!-- Lucide init on load (hrms.js also calls refreshIcons, this is a safety net) -->
  <script>
    document.addEventListener("DOMContentLoaded", function() {
      if (window.lucide) lucide.createIcons();
    });
  </script>

  <script>
    (function () {
      var endpoint = window.HRMS_ADMIN && window.HRMS_ADMIN.endpoints && window.HRMS_ADMIN.endpoints.gridSyncContinue;
      if (!endpoint) return;
      var stopped = false;
      function step() {
        if (stopped || document.hidden) return;
        var xhr = new XMLHttpRequest();
        xhr.open("POST", endpoint, true);
        xhr.setRequestHeader("X-Requested-With", "XMLHttpRequest");
        xhr.setRequestHeader("Accept", "application/json");
        var csrf = window.HRMS_ADMIN && window.HRMS_ADMIN.csrf ? window.HRMS_ADMIN.csrf : null;
        var body = "";
        if (csrf && csrf.name && csrf.hash) {
          xhr.setRequestHeader(csrf.header || "X-CSRF-TOKEN", csrf.hash);
          xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded; charset=UTF-8");
          body = encodeURIComponent(csrf.name) + "=" + encodeURIComponent(csrf.hash);
        }
        xhr.onreadystatechange = function () {
          if (xhr.readyState !== 4 || stopped) return;
          var payload = null;
          try { payload = JSON.parse(xhr.responseText || ""); } catch (e) { payload = null; }
          var data = payload && payload.success && payload.data ? payload.data : null;
          if (!data || !data.pending) {
            if (xhr.status >= 500) window.setTimeout(step, 30000);
            return;
          }
          var wait = parseInt(data.retry_after, 10);
          if (!wait || wait < 1) wait = 1;
          window.setTimeout(step, wait * 1000);
        };
        xhr.send(body);
      }
      document.addEventListener("visibilitychange", function () {
        if (!document.hidden && !stopped) window.setTimeout(step, 1000);
      });
      window.setTimeout(step, 400);
    })();
  </script>
  <!-- Main shell JS -->
  <script src="<?= base_url('HRMS_Assets/js/exit-v2.js') . '?v=' . $asset_version; ?>"></script>
  <script src="<?= base_url('HRMS_Assets/js/employee-relations-v2.js') . '?v=' . $asset_version; ?>"></script>
  <script src="<?= base_url('HRMS_Assets/js/recruitment-v2.js') . '?v=' . $asset_version; ?>"></script>
  <script src="<?= base_url('HRMS_Assets/js/hrms.js') . '?v=' . $asset_version; ?>"></script>
  <script src="<?= base_url('HRMS_Assets/js/hrms-self-attendance.js') . '?v=20261209sa11'; ?>"></script>
  <script src="<?= base_url('HRMS_Assets/js/erp-scrollbars.js') . '?v=' . $asset_version; ?>"></script>

</body>

</html>

<?php
function view_cell_placeholder($title, $description)
{
  ob_start(); ?>
  <div class="attendance-placeholder">
    <span><i class="fas fa-sparkles"></i> Module Ready</span>
    <h2><?= htmlspecialchars($title, ENT_QUOTES, "UTF-8"); ?></h2>
    <p><?= htmlspecialchars($description, ENT_QUOTES, "UTF-8"); ?></p>
    <div class="attendance-placeholder-note">
      This page is connected in the UI. Next we can attach database APIs safely.
    </div>
  </div>
<?php
  return ob_get_clean();
}
