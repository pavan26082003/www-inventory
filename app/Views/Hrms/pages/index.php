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


if (!function_exists('hrms_is_admin_context')) {
  function hrms_is_admin_context($context, $role_keys, $permissions)
  {
    $context = is_array($context) ? $context : array();
    $role_keys = is_array($role_keys) ? $role_keys : array();
    $permissions = is_array($permissions) ? $permissions : array();

    // Factor is the only Owner/Admin authority. Local user_type=system (including
    // historical "Owner" display_name rows) must never imply current company Owner.
    if (\App\Services\HRMS\Authorization\HrmsAccessDecision::isFactorConfirmedOwner($context)) {
      return true;
    }
    $erpLevel = strtolower(trim((string) ($context['erp_access_level'] ?? '')));
    if (in_array($erpLevel, array('owner', 'admin'), true)) {
      return true;
    }

    foreach ($role_keys as $role_key_item) {
      $role_key_item = strtolower(trim((string) $role_key_item));
      if (in_array($role_key_item, array('admin', 'brand_admin', 'owner', 'super_admin', 'system_admin'), true)) {
        return true;
      }
    }

    return in_array('*', $permissions, true);
  }
}

$isHrmsAdmin = hrms_is_admin_context($hrms_context, $role_keys, $permissions);

$canNavDashboard = hrms_can_view_any($permissions, array('dashboard.view'));

$canNavEmployeeList = hrms_can_view_any($permissions, array('users.view'));
$canNavDepartments = hrms_can_view_any($permissions, array('departments.view'));
$canNavDesignations = hrms_can_view_any($permissions, array('designations.view'));
$canNavEmployeesGroup = ($canNavEmployeeList || $canNavDepartments || $canNavDesignations);

$canNavDailyAttendance = hrms_can_view_any($permissions, array('attendance.daily.view'));
$canNavMonthlyAttendance = hrms_can_view_any($permissions, array('attendance.monthly.view'));
$canNavManualAttendance = hrms_can_view_any($permissions, array('attendance.manual.view'));
$canNavAttendanceCorrections = hrms_can_view_any($permissions, array('attendance.corrections.view'));
$canNavAttendanceGroup = ($canNavDailyAttendance || $canNavMonthlyAttendance || $canNavManualAttendance);
$canNavDeviceLogs = hrms_can_view_any($permissions, array('device_logs.view', 'logs.device.view'));
$canNavFaceLogs = hrms_can_view_any($permissions, array('face_logs.view', 'logs.face.view'));
$canNavActivityLogs = hrms_can_view_any($permissions, array('activity_logs.view', 'user_activity_logs.view', 'logs.activity.view'));
$canNavLogsGroup = ($canNavDeviceLogs || $canNavFaceLogs || $canNavActivityLogs);

$canNavOrganization = hrms_can_view_any($permissions, array('organization_rules.view'));
$canNavOrganizationGroup = $canNavOrganization;

$canNavPayrollOverview = hrms_can_view_any($permissions, array('payroll.view'));
$canNavProcessPayroll = hrms_can_view_any($permissions, array('payroll.process'));
$canNavPayrollGroup = ($canNavPayrollOverview || $canNavProcessPayroll);
// Talent Management navigation.
// Supports new talent.* permissions and old recruitment.* permissions for backward compatibility.
$canNavTalentOverview = hrms_can_view_any($permissions, array('talent.view', 'recruitment.view', 'recruitment.manage'));
$canNavTalentHiringRequests = hrms_can_view_any($permissions, array('talent.hiring_requests.view', 'talent.hiring_requests.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
$canNavTalentJobOpenings = hrms_can_view_any($permissions, array('talent.jobs.view', 'talent.jobs.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
$canNavTalentCandidates = hrms_can_view_any($permissions, array('talent.candidates.view', 'talent.candidates.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
$canNavTalentInterviews = hrms_can_view_any($permissions, array('talent.interviews.view', 'talent.interviews.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
$canNavTalentOffers = hrms_can_view_any($permissions, array('talent.offers.view', 'talent.offers.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
$canNavTalentOnboarding = hrms_can_view_any($permissions, array('talent.onboarding.view', 'talent.onboarding.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
$canNavTalentEmployeeSync = hrms_can_view_any($permissions, array('talent.employee_sync.view', 'talent.employee_sync.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
$canNavTalentExit = hrms_can_view_any($permissions, array('talent.exit.view', 'talent.exit.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
$canNavTalentPublicForms = hrms_can_view_any($permissions, array('talent.public_forms.view', 'talent.public_forms.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
$canNavWorkHive = hrms_can_view_any($permissions, array('work_hive.view', 'work_hive.sync', 'work_hive.approve', 'talent.view', 'recruitment.view', 'recruitment.manage'));

$canNavTalent = (
  $canNavTalentOverview
  || $canNavTalentHiringRequests
  || $canNavTalentJobOpenings
  || $canNavTalentCandidates
  || $canNavTalentInterviews
  || $canNavTalentOffers
  || $canNavTalentOnboarding
  || $canNavTalentEmployeeSync
  || $canNavTalentExit
  || $canNavTalentPublicForms
  || $canNavWorkHive
);

$canNavAppraisals = !empty($hrms_user_id) || hrms_can_view_any($permissions, array(
  'appraisals.view',
  'appraisals.manage',
  'appreciation.view'
));

$canNavMessages = hrms_can_view_any($permissions, array('messages.view'));
$canNavSettings = hrms_can_view_any($permissions, array('settings.view'));
$canNavPerformanceRules = hrms_can_view_any($permissions, array(
  'settings.view',
  'settings.manage',
  'work_hive.sync',
  'work_hive.approve',
  'appraisals.manage'
));
$canNavRolesPermissions = $isHrmsAdmin;

// added this for requests main module //start
$canNavRequests = hrms_can_view_any($permissions, array(
  'requests.view',
  'requests.manage',
  'attendance.corrections.view'
));
// end
// end
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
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
      border-radius: 14px;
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
      border-radius: 9px;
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
      background: #0d1a16;
      border-color: rgba(237, 253, 245, .12);
      color: #ffffff;
    }

    body[data-theme="dark"] #hrmsThemeToggle:hover {
      background: #16352b;
      border-color: rgba(237, 253, 245, .20);
    }

    body[data-theme="dark"] #hrmsThemeToggle [data-theme-icon] {
      background: rgba(0, 200, 150, .15);
      color: #00c896;
    }
  </style>

  <!-- Main shell stylesheet (replace hrms.css with the new file) -->
  <link rel="stylesheet" href="<?= base_url('HRMS_Assets/css/hrms.css') . '?v=' . $asset_version; ?>">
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



    /* end */
  </style>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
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
  data-role-key="<?= hrms_e($role_key); ?>"
  data-auth-query="<?= hrms_e($hrms_auth_query); ?>"
  data-base-url="<?= hrms_e(base_url()); ?>">

  <div class="app-shell">

    <!-- ══════════════════════════════════════════════════
             SIDEBAR
        ══════════════════════════════════════════════════ -->
    <aside class="sidebar" id="sidebar" aria-label="Primary navigation">

      <div class="brand-box" style="position:relative">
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
        <div class="dude_logo" style="display:flex;position:absolute;top:-27px;right:3px;align-items:center;justify-content:center;padding-left:3px">
          <img src="<?= base_url('HRMS_Assets/images/dude.png') . '?v=' . $asset_version; ?>" alt="Dude logo">
          <span style="font-size:12px;color:#000;font-family:'Lucida Sans',sans-serif;font-weight:800">Dude</span>
        </div>
      </div>

      <nav class="sidebar-nav">

        <!-- added this for role and permission //start -->
        <?php if ($canNavDashboard): ?>
          <a href="#dashboard" class="nav-item" data-route="dashboard">
            <i data-lucide="layout-dashboard"></i>
            <span>Dashboard</span>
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
              <?php if ($canNavEmployeeList): ?><a href="#employee-list" data-route="employee-list">Employee List</a><?php endif; ?>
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
              <?php if ($canNavFaceLogs): ?><a href="#face-logs" data-route="face-logs">Face Logs</a><?php endif; ?>
              <?php if ($canNavActivityLogs): ?><a href="#activity-logs" data-route="activity-logs">Admin Activity Logs</a><?php endif; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($canNavOrganizationGroup): ?>
          <div class="nav-group">
            <button type="button" class="nav-item nav-parent" data-group="organization" aria-expanded="false">
              <i data-lucide="building-2"></i>
              <span>Organization</span>
              <i data-lucide="chevron-down" class="chevron"></i>
            </button>
            <div class="nav-sub" id="group-organization">
              <a href="#company-rules" data-route="company-rules">Company Rules</a>
              <a href="#attendance-rules" data-route="attendance-rules">Attendance Rules</a>
              <a href="#calendar-off-days" data-route="calendar-off-days">Calendar & Off Days</a>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($canNavPayrollGroup): ?>
          <a href="#payroll" class="nav-item" data-route="payroll">
            <i data-lucide="wallet-cards"></i>
            <span>Payroll</span>
          </a>
        <?php endif; ?>

        <?php if ($canNavTalent): ?>
          <div class="nav-group">
            <button type="button" class="nav-item nav-parent" data-group="talent" aria-expanded="false">
              <i data-lucide="sparkles"></i>
              <span>Talent Management</span>
              <i data-lucide="chevron-down" class="chevron"></i>
            </button>
            <div class="nav-sub" id="group-talent">
              <?php if ($canNavTalentOverview): ?><a href="#talent-overview" data-route="talent-overview">Overview</a><?php endif; ?>
              <?php if ($canNavTalentHiringRequests): ?><a href="#talent-hiring-requests" data-route="talent-hiring-requests">Hiring Requests</a><?php endif; ?>
              <?php if ($canNavTalentJobOpenings): ?><a href="#talent-job-openings" data-route="talent-job-openings">Job Openings</a><?php endif; ?>
              <?php if ($canNavTalentCandidates): ?><a href="#talent-candidates" data-route="talent-candidates">Candidates</a><?php endif; ?>
              <?php if ($canNavTalentInterviews): ?><a href="#talent-interviews" data-route="talent-interviews">Interviews</a><?php endif; ?>
              <?php if ($canNavTalentOffers): ?><a href="#talent-offers" data-route="talent-offers">Offers</a><?php endif; ?>
              <?php if ($canNavTalentOnboarding): ?><a href="#talent-onboarding" data-route="talent-onboarding">Onboarding</a><?php endif; ?>
              <?php if ($canNavWorkHive): ?><a href="#work-hive" data-route="work-hive">Work Hive</a><?php endif; ?>

              <?php if ($canNavTalentPublicForms): ?><a href="#talent-public-forms" data-route="talent-public-forms">Public Forms</a><?php endif; ?>
              <?php if ($canNavTalentExit): ?><a href="#talent-exit-management" data-route="talent-exit-management">Exit Management</a><?php endif; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($canNavRequests): ?>
          <a href="#requests" class="nav-item" data-route="requests">
            <i data-lucide="send"></i>
            <span>Requests</span>
          </a>
        <?php endif; ?>

        <?php if ($canNavAppraisals): ?>
          <a href="#appraisals" class="nav-item" data-route="appraisals">
            <i data-lucide="trophy"></i>
            <span>Appraisals</span>
          </a>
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

        <?php if ($canNavPerformanceRules): ?>
          <a href="#performance-rules" class="nav-item" data-route="performance-rules">
            <i data-lucide="sliders-horizontal"></i>
            <span>Performance Rules</span>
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

      <div class="sidebar-powered" style="display:flex;gap:20px;align-items:center;justify-content:center">
        <span class="powered-label">Powered by</span>
        <div class="powered-brand">
          <img src="<?= base_url('HRMS_Assets/images/Efactor-logo.png') . '?v=' . $asset_version; ?>" alt="Efactor Logo">
        </div>
      </div>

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

        <div class="nav-center">
          <label class="search-box" aria-label="Search">
            <i data-lucide="search"></i>
            <input type="text" placeholder="Search here..." />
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
            aria-pressed="false"
            aria-label="Switch to dark mode">
            <span data-theme-icon><i data-lucide="sun"></i></span>
            <span data-theme-label>Light</span>
          </button>

          <button type="button" class="language-pill" aria-label="Change language">
            <i data-lucide="globe-2"></i>
            <span class="language-text">English</span>
            <small>US</small>
            <i data-lucide="chevron-down" class="chevron-icon"></i>
          </button>

          <button type="button" class="icon-button notification" aria-label="Notifications">
            <i data-lucide="bell"></i>
            <span></span>
          </button>

          <!-- added this for user profile popup //start -->
          <button
            type="button"
            class="admin-chip"
            aria-label="Admin profile"
            data-topbar-user-chip
            data-hrms-user-profile="<?= (int) $hrms_user_id; ?>"
            data-hrms-profile-user-id="<?= (int) $hrms_user_id; ?>"
            data-hrms-profile-user-name="<?= hrms_e($appusername); ?>">
            <!-- end -->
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
        <main class="content" id="appContent">
          
        </main>
      </div>

    </section>
  </div>
  <!-- added this for user profile popup //start -->
  <div class="hrms-profile-modal" data-hrms-profile-modal aria-hidden="true">
    <div class="hrms-profile-backdrop" data-hrms-profile-close></div>

    <article class="hrms-profile-dialog" role="dialog" aria-modal="true" aria-labelledby="hrmsProfileTitle">
      <header class="hrms-profile-head">
        <div class="hrms-profile-person">
          <div class="hrms-profile-avatar" data-hrms-profile-avatar>U</div>
          <div class="hrms-profile-title">
            <h3 id="hrmsProfileTitle" data-hrms-profile-name>Profile Overview</h3>
            <p data-hrms-profile-subtitle>Employee details</p>
          </div>
        </div>

        <button type="button" class="hrms-profile-close" data-hrms-profile-close aria-label="Close profile popup">
          <i data-lucide="x"></i>
        </button>
      </header>

      <div class="hrms-profile-state" data-hrms-profile-state hidden></div>

      <div class="hrms-profile-body" data-hrms-profile-body>
        <div class="hrms-profile-grid" data-hrms-profile-grid></div>
      </div>
    </article>
  </div>
  <!-- end -->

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
        brandId: <?= json_encode($brand_id, JSON_UNESCAPED_SLASHES); ?>,
        appuser: "<?= hrms_e($appusername); ?>",
        appuserPhoto: "<?= hrms_e($user_photo_url); ?>",
        roleKey: "<?= hrms_e($role_key); ?>",
        roleName: "<?= hrms_e($role_name); ?>",
        isHrmsAdmin: <?= $isHrmsAdmin ? 'true' : 'false'; ?>
      },
      endpoints: {
        page: "<?= hrms_e(site_url('hrms/admin/page')); ?>",
        context: "<?= hrms_e(site_url('hrms/admin/context')); ?>",
        summary: "<?= hrms_e(site_url('hrms/admin/summary')); ?>",

        // added this for user profile popup //start
        userProfile: "<?= hrms_e(site_url('hrms/admin/users/profile')); ?>"
        // end
      }
    };
  </script>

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
    })();
  </script>

  <!-- Lucide init on load (hrms.js also calls refreshIcons, this is a safety net) -->
  <script>
    document.addEventListener("DOMContentLoaded", function() {
      if (window.lucide) lucide.createIcons();
    });
  </script>

  <!-- Main shell JS -->
  <script src="<?= base_url('HRMS_Assets/js/hrms.js') . '?v=' . $asset_version; ?>"></script>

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
