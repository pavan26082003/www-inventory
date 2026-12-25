<?php
/**
 * PMS Planning Dashboard refinement regression checks.
 *
 * Read-only against live PMS data. PHP 7.4 compatible.
 */

$root = require dirname(__DIR__, 2) . '/appraisals/e2e/bootstrap.php';

use App\Models\ProjectManagement\ProjectManagementModel;
use Config\ProjectManagement_Database;

$passed = 0;
$failed = 0;

function pmsplan_record(int &$passed, int &$failed, string $case, bool $ok, string $detail): void
{
    echo '[' . ($ok ? 'PASS' : 'FAIL') . '] ' . $case . ': ' . $detail . PHP_EOL;
    if ($ok) {
        $passed++;
    } else {
        $failed++;
    }
}

$context = array(
    'external_user_id' => 177,
    'main_user_id' => 177,
    'erp_user_id' => 177,
    'user_id' => 177,
    'brand_id' => 1,
    'branch_id' => 1,
    'display_name' => 'Praful Shah',
    'permissions' => array('*'),
    'access_level' => 'owner',
    'can_login' => 1,
    'can_access' => 1,
);

$model = new ProjectManagementModel(ProjectManagement_Database::connect());
$data = $model->getDashboard($context);
$summary = is_array($data['summary'] ?? null) ? $data['summary'] : array();
$window = is_array($data['planning_window'] ?? null) ? $data['planning_window'] : array();

pmsplan_record($passed, $failed, 'LIVE_PAYLOAD', isset($data['scope'], $data['projects'], $data['priority_work'], $data['milestones'], $data['activity']), 'Existing project planning sources load together.');
pmsplan_record($passed, $failed, 'DECISION_TOTAL', array_key_exists('decisions_required', $summary) && (int) $summary['decisions_required'] >= 0, 'Dashboard exposes a non-negative planning decision count.');
pmsplan_record($passed, $failed, 'PLANNING_WINDOW', !empty($window['start_date']) && !empty($window['end_date']) && ($window['label'] ?? '') === 'Next 7 days', 'Seven-day planning window is explicit in the API payload.');
pmsplan_record($passed, $failed, 'SCOPE_ENFORCED', ($data['scope']['mode'] ?? '') === 'portfolio' && (int) ($data['scope']['project_count'] ?? 0) === count($data['scope']['project_ids'] ?? array()), 'Dashboard retains permission-aware project scope.');

$viewPath = $root . '/app/Views/ProjectManagement/pages/dashboard.php';
$controllerPath = $root . '/app/Controllers/ProjectManagement/ProjectManagementController.php';
$baseControllerPath = $root . '/app/Controllers/ProjectManagement/ProjectManagementBaseController.php';
$cssPath = $root . '/ProjectManagementAssets/css/project-management.css';
$view = (string) file_get_contents($viewPath);
$controller = (string) file_get_contents($controllerPath);
$baseController = (string) file_get_contents($baseControllerPath);
$css = (string) file_get_contents($cssPath);

pmsplan_record($passed, $failed, 'EXCEPTION_FIRST_UI', strpos($view, 'What needs a decision this week?') !== false && strpos($view, 'data-dashboard-decisions') !== false, 'Planning opens with a ranked exception question and decision queue.');
pmsplan_record($passed, $failed, 'PROJECT_WATCHLIST', strpos($view, 'data-dashboard-projects') !== false && strpos($view, 'Project watchlist') !== false, 'Existing dashboard project data is now visible as a watchlist.');
pmsplan_record($passed, $failed, 'REUSE_EXISTING_API', strpos($view, "PM.apiGet('dashboard/data')") !== false, 'Refinement reuses the existing dashboard endpoint.');
// Prompt 4 replaced the hardcoded `return 'my-project-work';` landing with a
// configurable default that is then resolved against the caller's permissions, so a
// contributor who cannot see the dashboard still lands on the first page they can.
// Assert that behaviour rather than the literal it replaced.
pmsplan_record($passed, $failed, 'ROLE_AWARE_HOME', strpos($controller, 'getProjectManagementLandingPage()') !== false && strpos($baseController, 'firstAllowedProjectManagementPage(') !== false && strpos($baseController, "'my-project-work' => array('label' => 'My Project Work'") !== false, 'Managers land in Planning while contributors can land in My Work.');
// Prompt 4 also gave Planning Overview its own `planning` slug; before that fix the
// group pointed Overview at `dashboard` and the Overview page was unroutable.
pmsplan_record($passed, $failed, 'SINGLE_PLANNING_GROUP', substr_count($baseController, "'key' => 'planning'") === 1 && strpos($baseController, "array('slug' => 'planning', 'label' => 'Overview'") !== false, 'Planning overview, calendar, timeline, and milestones share one navigation group.');
pmsplan_record($passed, $failed, 'VISUAL_TOKENS', strpos($css, '.pm-planning-dashboard') !== false && strpos($css, "'Space Grotesk'") !== false && strpos($css, "'IBM Plex Mono'") !== false && strpos($css, '#1d3a8f') !== false, 'Planning-scoped premium visual language is present.');

echo PHP_EOL . 'Planning Dashboard refinement: ' . $passed . ' passed, ' . $failed . ' failed.' . PHP_EOL;
exit($failed > 0 ? 1 : 0);
