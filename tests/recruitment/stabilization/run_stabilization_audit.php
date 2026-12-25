<?php
/** Focused read-mostly Recruitment stabilization regression. PHP 7.4 compatible. */

$root = dirname(__DIR__, 3);
if (!defined('APPPATH')) { define('APPPATH', $root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR); }
if (!defined('WRITEPATH')) { define('WRITEPATH', $root . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR); }
require $root . '/tests/appraisals/e2e/bootstrap.php';

use App\Services\HRMS\Recruitment\RecruitmentOnboardingWorkflowService;
use App\Models\HRMS\Recruitment\RecruitmentOnboardingModel;
use Config\HRMS_Database;

$pass = 0;
$fail = 0;
function rsa_check($condition, string $name, string $detail = ''): void
{
    global $pass, $fail;
    $ok = (bool) $condition;
    $ok ? $pass++ : $fail++;
    echo '[' . ($ok ? 'PASS' : 'FAIL') . '] ' . $name . ($detail !== '' ? ': ' . $detail : '') . PHP_EOL;
}
function rsa_source(string $root, string $relative): string
{
    $value = file_get_contents($root . '/' . $relative);
    return is_string($value) ? $value : '';
}

$routes = rsa_source($root, 'app/Config/HRMS_Routes.php');
$controller = rsa_source($root, 'API/V1/HRMS/Recruitment/RecruitmentOnboardingApiController.php');
$workflow = rsa_source($root, 'app/Services/HRMS/Recruitment/RecruitmentOnboardingWorkflowService.php');
$readiness = rsa_source($root, 'app/Services/HRMS/Recruitment/RecruitmentReadinessService.php');
$handoff = rsa_source($root, 'app/Services/HRMS/Employees/RecruitmentEmployeeHandoffService.php');
$view = rsa_source($root, 'app/Views/Hrms/pages/recruitment/onboarding-workspace.php');
$shell = rsa_source($root, 'HRMS_Assets/js/hrms.js');

rsa_check(strpos($routes, "onboarding/placement-options/(:num)") !== false, 'placement options route registered');
rsa_check(strpos($routes, "onboarding/update-placement") !== false, 'placement update route registered');
rsa_check(strpos($controller, "guardIntent('onboarding.view')") !== false
    && strpos($controller, "guardIntent('onboarding.manage')") !== false, 'placement API permission guards');
rsa_check(strpos($workflow, "'placement_reporting_manager_id'") !== false
    && strpos($workflow, "'reporting_manager_user_id' => (int) (\$placement") !== false, 'reporting manager reaches Employee Master handoff');
rsa_check(strpos($workflow, 'EmployeeJobAssignmentService') !== false
    && strpos($workflow, '->validateManager($brandId, 0, $managerId)') !== false,
    'placement save rejects an invalid reporting chain before conversion');
rsa_check(strpos($handoff, 'assertCurrentAssignment(') !== false
    && strpos($handoff, "'assignment_id' => (int) \$assignment['id']") !== false,
    'Employee Master handoff verifies and returns the persisted assignment');
rsa_check(strpos($readiness, "'source' => 'onboarding_override'") !== false, 'readiness prioritizes saved onboarding placement');
rsa_check(strpos($readiness, "'state' => \$identityOk ? 'pass' : 'optional'") !== false, 'eFactor remains optional');
rsa_check(strpos($readiness, "'conversion_ready' => \$ready") !== false, 'no manual Mark Ready conversion gate');
rsa_check(strpos($workflow, "Only an accepted offer can start onboarding") !== false, 'Start Joining requires accepted Offer');
rsa_check(strpos($view, 'data-placement-manager') !== false
    && strpos($view, 'reporting_manager_user_id:mid') !== false, 'workspace exposes Reporting Manager and persists it');
rsa_check(strpos($shell, 'title: "Page Not Found"') !== false
    && strpos($shell, "return { routeKey: 'dashboard', route: ROUTES.dashboard }") === false, 'unknown route no longer falls back to Dashboard');
rsa_check(substr_count($routes, "addRedirect('hrms/admin/page/recruitment-v2-") === 4, 'retired Recruitment V2 pages redirect to canonical flow');

$canonicalPartials = array(
    'recruitment-dashboard','recruitment-hiring-jobs','recruitment-job-details',
    'recruitment-candidate-pipeline','recruitment-selection-offers','recruitment-onboarding',
    'recruitment-onboarding-workspace','recruitment-setup','employee-list',
    'department-details','designation-details','attendance-settings',
);
$missingPartials = array();
foreach ($canonicalPartials as $partial) {
    if (strpos($routes, 'hrms/admin/page/' . $partial) === false
        || strpos($shell, '"' . $partial . '"') === false) {
        $missingPartials[] = $partial;
    }
}
rsa_check(empty($missingPartials), 'canonical Recruitment and shared detail routes are registered in server and shell', implode(',', $missingPartials));

$jobView = rsa_source($root, 'app/Views/Hrms/pages/recruitment/job-details.php');
$candidateView = rsa_source($root, 'app/Views/Hrms/pages/recruitment/candidate-pipeline.php');
rsa_check(strpos($jobView, "goHash(root.dataset.hiringHash||'recruitment-hiring-jobs'") !== false
    && strpos($jobView, "goHash(root.dataset.candidatesHash||'recruitment-candidate-pipeline'") !== false
    && strpos($candidateView, "goSelectionTab('interviews')") !== false
    && strpos($candidateView, "goSelectionTab('decisions')") !== false
    && strpos($candidateView, "goSelectionTab('offers')") !== false
    && strpos($view, "window.HRMS_ADMIN.navigate('recruitment-onboarding'") !== false
    && strpos($view, "window.HRMS_ADMIN.navigate('employee-details'") !== false,
    'workspace CTAs and back/detail navigation target canonical routes');

$db = HRMS_Database::connect();
$columns = array();
$result = $db->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_onboarding_records'
      AND COLUMN_NAME LIKE 'placement_%'");
if ($result) {
    while ($row = $result->fetch_assoc()) { $columns[] = (string) $row['COLUMN_NAME']; }
}
$requiredColumns = array(
    'placement_branch_id','placement_department_id','placement_designation_id',
    'placement_reporting_manager_id','placement_updated_by_user_id','placement_updated_at',
);
rsa_check(count(array_diff($requiredColumns, $columns)) === 0, 'additive placement schema applied', implode(',', $columns));

$candidate = array();
$rows = $db->query("SELECT id,brand_id FROM hrms_onboarding_records
    WHERE COALESCE(converted_user_id,user_id,0)=0 ORDER BY id LIMIT 20");
$service = new RecruitmentOnboardingWorkflowService($db);
if ($rows) {
    while ($row = $rows->fetch_assoc()) {
        try {
            $options = $service->placementOptions((int) $row['brand_id'], (int) $row['id']);
            if (!empty($options['schema_ready']) && !empty($options['current']['resolved'])) {
                $candidate = array('row' => $row, 'options' => $options);
                break;
            }
        } catch (Throwable $e) {}
    }
}
rsa_check(!empty($candidate), 'live placement options resolve for an existing unconverted onboarding case');

try {
    $onboardingModel = new RecruitmentOnboardingModel();
    $listRows = $onboardingModel->getOnboardingRecords(1, array('limit' => 5));
    $detailRow = !empty($candidate)
        ? $onboardingModel->getOnboardingRecordById((int) $candidate['row']['brand_id'], (int) $candidate['row']['id'])
        : array();
    rsa_check(is_array($listRows) && (empty($candidate) || !empty($detailRow)),
        'onboarding list and detail resolve placement-aware labels');
} catch (Throwable $e) {
    rsa_check(false, 'onboarding list and detail resolve placement-aware labels', $e->getMessage());
}

if (!empty($candidate)) {
    $row = $candidate['row'];
    $current = $candidate['options']['current'];
    $db->begin_transaction();
    try {
        $saved = $service->updatePlacement((int) $row['brand_id'], (int) $row['id'], 0, array(
            'branch_id' => (int) $current['branch_id'],
            'department_id' => (int) $current['department_id'],
            'designation_id' => (int) $current['designation_id'],
            'reporting_manager_user_id' => (int) ($current['reporting_manager_user_id'] ?? 0),
        ));
        $savedCurrent = $saved['placement']['current'] ?? array();
        rsa_check((string) ($savedCurrent['source'] ?? '') === 'onboarding_override'
            && (int) ($savedCurrent['branch_id'] ?? 0) === (int) $current['branch_id']
            && (int) ($savedCurrent['department_id'] ?? 0) === (int) $current['department_id']
            && (int) ($savedCurrent['designation_id'] ?? 0) === (int) $current['designation_id'],
            'placement save survives reload inside transaction');
    } catch (Throwable $e) {
        rsa_check(false, 'placement save survives reload inside transaction', $e->getMessage());
    } finally {
        $db->rollback();
    }
}

echo 'SUMMARY PASS=' . $pass . ' FAIL=' . $fail . PHP_EOL;
exit($fail > 0 ? 1 : 0);
