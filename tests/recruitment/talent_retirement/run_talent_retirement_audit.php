<?php

/** Repeatable static acceptance checks for Talent retirement and domain cutover. */

$root = dirname(__DIR__, 3);
$results = array();
$counts = array('PASS' => 0, 'FAIL' => 0, 'WARN' => 0, 'NOT RUN' => 0);

function tr_record(array &$results, array &$counts, string $id, string $status, string $detail): void
{
    $results[] = array('id' => $id, 'status' => $status, 'detail' => $detail);
    if (!isset($counts[$status])) { $counts[$status] = 0; }
    $counts[$status]++;
    echo $status . ' ' . $id . ' - ' . $detail . PHP_EOL;
}

function tr_source(string $root, string $relative): string
{
    $path = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
    return is_file($path) ? (string) file_get_contents($path) : '';
}

$deleted = array(
    'API/V1/HRMS/HRMSTalentApiController.php',
    'API/V1/HRMS/HRMSPublicTalentApiController.php',
    'app/Models/HRMS/HRMSTalentModel.php',
    'app/Models/HRMS/HRMSPublicTalentModel.php',
    'app/Views/Hrms/pages/talent/overview.php',
    'app/Views/Hrms/pages/talent/hiring-requests.php',
    'app/Views/Hrms/pages/talent/job-openings.php',
    'app/Views/Hrms/pages/talent/candidates.php',
    'app/Views/Hrms/pages/talent/interviews.php',
    'app/Views/Hrms/pages/talent/offers.php',
    'app/Views/Hrms/pages/talent/onboarding.php',
    'app/Views/Hrms/pages/talent/exit-management.php',
    'app/Views/Hrms/pages/talent/employee-sync.php',
    'app/Views/Hrms/pages/talent/public-form.php',
    'app/Views/Hrms/pages/talent/public-forms.php',
    'app/Views/Hrms/public/talent-public-form.php',
    'app/Views/Hrms/public/talent-career-job.php',
    'app/Views/Hrms/pages/recruitment/candidates/candidates.php',
    'app/Views/Hrms/pages/recruitment/setup/public-forms.php',
    'app/Views/Hrms/pages/recruitment/sourcing.php',
    'app/Views/Hrms/pages/onboarding.php',
);
$remainingDeleted = array();
foreach ($deleted as $relative) {
    if (file_exists($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative))) {
        $remainingDeleted[] = $relative;
    }
}
tr_record($results, $counts, 'OBSOLETE_FILES_ABSENT', empty($remainingDeleted) ? 'PASS' : 'FAIL', empty($remainingDeleted) ? count($deleted) . ' obsolete runtime files are absent.' : implode(', ', $remainingDeleted));

$canonical = array(
    'API/V1/HRMS/Recruitment/RecruitmentOnboardingApiController.php',
    'API/V1/HRMS/Exit/ExitManagementApiController.php',
    'app/Models/HRMS/Recruitment/RecruitmentOnboardingModel.php',
    'app/Models/HRMS/Recruitment/RecruitmentApplicationFormModel.php',
    'app/Models/HRMS/Recruitment/RecruitmentSourcingModel.php',
    'app/Models/HRMS/Exit/ExitManagementModel.php',
    'app/Services/HRMS/Employees/RecruitmentEmployeeHandoffService.php',
    'app/Services/HRMS/Employees/ExitEmployeeHandoffService.php',
    'app/Views/Hrms/pages/recruitment/onboarding.php',
    'app/Views/Hrms/pages/exit/dashboard.php',
);
$missingCanonical = array();
foreach ($canonical as $relative) {
    if (!is_file($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative))) {
        $missingCanonical[] = $relative;
    }
}
tr_record($results, $counts, 'CANONICAL_OWNERS_PRESENT', empty($missingCanonical) ? 'PASS' : 'FAIL', empty($missingCanonical) ? count($canonical) . ' canonical ownership files are present.' : implode(', ', $missingCanonical));

$routes = tr_source($root, 'app/Config/HRMS_Routes.php');
$legacyMutationAbsent = strpos($routes, "hrms/admin/talent/") === false
    && strpos($routes, 'HRMSTalentApiController') === false
    && strpos($routes, 'HRMSPublicTalentApiController') === false;
tr_record($results, $counts, 'LEGACY_MUTATION_ROUTES_ABSENT', $legacyMutationAbsent ? 'PASS' : 'FAIL', $legacyMutationAbsent ? 'No legacy admin Talent API route/controller remains.' : 'A legacy Talent mutation route or controller target remains.');

$canonicalRoutes = array(
    'hrms/admin/recruitment/onboarding',
    'hrms/admin/recruitment/candidate-pool/update',
    'hrms/admin/exit/cases',
    'hrms/admin/exit/tasks/update',
    'RecruitmentOnboardingApiController::onboarding',
    'CandidatePipelineApiController::updateCandidatePool',
    'ExitManagementApiController::exits',
);
$missingRoutes = array();
foreach ($canonicalRoutes as $needle) {
    if (strpos($routes, $needle) === false) { $missingRoutes[] = $needle; }
}
tr_record($results, $counts, 'CANONICAL_ROUTES_PRESENT', empty($missingRoutes) ? 'PASS' : 'FAIL', empty($missingRoutes) ? 'Canonical Recruitment and Exit targets are declared.' : implode(', ', $missingRoutes));

$routeTargetFailures = array();
if (preg_match_all("/[\"']\\\\Api\\\\V1\\\\HRMS\\\\(Recruitment|Exit)\\\\([A-Za-z0-9_]+)::([A-Za-z0-9_]+)/", $routes, $targetMatches, PREG_SET_ORDER)) {
    foreach ($targetMatches as $match) {
        $relative = 'API/V1/HRMS/' . $match[1] . '/' . $match[2] . '.php';
        $source = tr_source($root, $relative);
        if ($source === '' || !preg_match('/function\\s+' . preg_quote($match[3], '/') . '\\s*\\(/', $source)) {
            $routeTargetFailures[] = $relative . '::' . $match[3];
        }
    }
}
$routeTargetFailures = array_values(array_unique($routeTargetFailures));
tr_record($results, $counts, 'ROUTE_TARGETS_RESOLVE', empty($routeTargetFailures) ? 'PASS' : 'FAIL', empty($routeTargetFailures) ? 'Every canonical Recruitment and Exit API route resolves to a declared controller method.' : implode(', ', $routeTargetFailures));

$redirects = array(
    'talent-job-openings' => 'recruitment-hiring-jobs',
    'talent-candidates' => 'recruitment-candidate-pipeline',
    'talent-interviews' => 'recruitment-selection-offers',
    'talent-offers' => 'recruitment-selection-offers',
    'talent-onboarding' => 'recruitment-onboarding',
    'talent-exit-management' => 'exit-dashboard',
);
$missingRedirects = array();
foreach ($redirects as $old => $new) {
    if (strpos($routes, "page/{$old}") === false || strpos($routes, "page/{$new}") === false) {
        $missingRedirects[] = $old;
    }
}
tr_record($results, $counts, 'BROWSER_REDIRECTS_PRESENT', empty($missingRedirects) ? 'PASS' : 'FAIL', empty($missingRedirects) ? 'All required browser compatibility redirects are declared.' : implode(', ', $missingRedirects));

require_once $root . '/app/Services/HRMS/Recruitment/RecruitmentPermissionResolver.php';
require_once $root . '/app/Services/HRMS/Exit/ExitPermissionResolver.php';
$recruitmentWrites = array('hiring_requests.create', 'jobs.manage', 'candidates.manage', 'interviews.manage', 'offers.manage', 'onboarding.manage', 'onboarding.convert');
$legacyWrite = false;
$viewWrite = false;
foreach ($recruitmentWrites as $intent) {
    $legacyWrite = $legacyWrite || \App\Services\HRMS\Recruitment\RecruitmentPermissionResolver::can(array('talent.view'), $intent);
    $viewWrite = $viewWrite || \App\Services\HRMS\Recruitment\RecruitmentPermissionResolver::can(array('recruitment.view'), $intent);
}
tr_record($results, $counts, 'RECRUITMENT_VIEW_WRITE_DENIAL', (!$legacyWrite && !$viewWrite) ? 'PASS' : 'FAIL', (!$legacyWrite && !$viewWrite) ? 'Legacy and canonical view-only grants cannot mutate Recruitment.' : 'A view-only grant authorizes a Recruitment write.');

$exitWrites = array('exit.cases.create', 'exit.cases.approve', 'exit.clearance.manage', 'exit.tasks.manage', 'exit.settlement.manage', 'exit.cases.complete', 'exit.settings.manage');
$exitViewWrite = false;
foreach ($exitWrites as $intent) {
    $exitViewWrite = $exitViewWrite || \App\Services\HRMS\ExitManagement\ExitPermissionResolver::can(array('exit.view'), $intent);
}
$departmentCannotComplete = !\App\Services\HRMS\ExitManagement\ExitPermissionResolver::can(array('exit.department_tasks.manage'), 'exit.cases.complete');
tr_record($results, $counts, 'EXIT_VIEW_AND_TASK_SCOPE_DENIAL', (!$exitViewWrite && $departmentCannotComplete) ? 'PASS' : 'FAIL', (!$exitViewWrite && $departmentCannotComplete) ? 'Exit view and department-task grants cannot complete or administer cases.' : 'Exit view/task permission escalation detected.');

$exitModel = tr_source($root, 'app/Models/HRMS/Exit/ExitManagementModel.php');
$employeeHandoff = tr_source($root, 'app/Services/HRMS/Employees/ExitEmployeeHandoffService.php');
$handoffBoundary = strpos($exitModel, 'ExitEmployeeHandoffService') !== false
    && strpos($exitModel, "updateRows('hrms_users'") === false
    && strpos($employeeHandoff, "updateRows('hrms_users'") !== false
    && strpos($employeeHandoff, 'hrms_employee_position_assignments') !== false;
tr_record($results, $counts, 'EXIT_EMPLOYEE_MASTER_HANDOFF', $handoffBoundary ? 'PASS' : 'FAIL', $handoffBoundary ? 'Exit delegates employee lifecycle and authoritative seat release to Employee Master.' : 'Exit still mutates Employee Master directly or omits seat release.');

$clearanceGuards = strpos($exitModel, "status NOT IN ('completed','waived')") !== false
    && strpos($exitModel, 'already has an active Exit case') !== false
    && strpos($exitModel, "array('final_settlement_pending', 'ready_to_exit')") !== false;
tr_record($results, $counts, 'EXIT_COMPLETION_GUARDS', $clearanceGuards ? 'PASS' : 'FAIL', $clearanceGuards ? 'Duplicate active cases, incomplete clearance, and premature completion are rejected.' : 'One or more Exit completion guards are missing.');

$exitTimelineReady = strpos($exitModel, 'public function createTimeline(') !== false
    && strpos($exitModel, "'hrms_talent_activity_timeline'") !== false;
tr_record($results, $counts, 'EXIT_TIMELINE_OWNER', $exitTimelineReady ? 'PASS' : 'FAIL', $exitTimelineReady ? 'Canonical Exit owns exit_record writes to the retained historical lifecycle ledger.' : 'Exit controller timeline calls do not have a canonical model implementation.');

$runtimeFiles = array(
    'app/Services/HRMS/Recruitment/RecruitmentPermissionResolver.php',
    'app/Services/HRMS/Exit/ExitPermissionResolver.php',
    'app/Views/Hrms/index.php',
    'app/Controllers/HRMS/HRMSController.php',
    'API/V1/HRMS/Recruitment/RecruitmentOnboardingApiController.php',
    'API/V1/HRMS/Exit/ExitManagementApiController.php',
);
$runtimeLegacy = array();
foreach ($runtimeFiles as $relative) {
    $source = tr_source($root, $relative);
    if (preg_match('/talent\.(view|hiring|jobs|candidates|interviews|offers|onboarding|exit|public_forms)/i', $source)) {
        $runtimeLegacy[] = $relative;
    }
}
tr_record($results, $counts, 'ACTIVE_PERMISSION_DEPENDENCIES_RETIRED', empty($runtimeLegacy) ? 'PASS' : 'FAIL', empty($runtimeLegacy) ? 'Canonical runtime authorization has no Talent permission dependency.' : implode(', ', $runtimeLegacy));

$uiFiles = array(
    'app/Views/Hrms/pages/recruitment/candidate-pipeline.php',
    'app/Views/Hrms/pages/recruitment/hiring/job-openings.php',
    'app/Views/Hrms/pages/recruitment/selection/interviews.php',
    'app/Views/Hrms/pages/recruitment/onboarding.php',
    'app/Views/Hrms/pages/exit/dashboard.php',
);
$uiViolations = array();
foreach ($uiFiles as $relative) {
    $source = tr_source($root, $relative);
    if (preg_match('/(?:linear|radial)-gradient|rgba\s*\(|border-radius\s*:\s*(?:1[0-9]|2[0-9]|999)px/i', $source)) {
        $uiViolations[] = $relative;
    }
}
tr_record($results, $counts, 'TOUCHED_UI_TOKEN_POLICY', empty($uiViolations) ? 'PASS' : 'FAIL', empty($uiViolations) ? 'Touched Recruitment/Exit UI uses solid tokens and 5/6/8px radii.' : implode(', ', $uiViolations));

$dms = tr_source($root, 'app/Controllers/DMS/DMSBaseController.php');
tr_record($results, $counts, 'EXTERNAL_DMS_PERMISSION_ALIAS', strpos($dms, 'talent.onboarding') !== false ? 'WARN' : 'PASS', strpos($dms, 'talent.onboarding') !== false ? 'DMS still references inactive legacy onboarding grants; owning module was not modified.' : 'No DMS legacy permission alias found.');

$phpVersion = PHP_VERSION;
tr_record($results, $counts, 'PHP_7_4_33_RUNTIME', $phpVersion === '7.4.33' ? 'PASS' : 'NOT RUN', $phpVersion === '7.4.33' ? 'Executed on PHP 7.4.33.' : 'Exact PHP 7.4.33 runtime unavailable; current CLI is ' . $phpVersion . '.');

$output = array(
    'generated_at' => date(DATE_ATOM),
    'php_version' => $phpVersion,
    'counts' => $counts,
    'results' => $results,
);
$outputDir = $root . '/writable/talent-retirement-audit';
if (!is_dir($outputDir)) { mkdir($outputDir, 0775, true); }
file_put_contents($outputDir . '/latest.json', json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

echo 'SUMMARY ' . json_encode($counts) . PHP_EOL;
exit(($counts['FAIL'] ?? 0) > 0 ? 1 : 0);
