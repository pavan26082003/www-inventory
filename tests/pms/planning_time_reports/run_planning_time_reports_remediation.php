<?php
/**
 * PMS Planning / Timesheets / Reports remediation regression checks.
 *
 * PLAN-*, TIME-*, REPORT-*, EXPORT-* and LEAK-* cases.
 * Read-mostly. The TIME-08 lifecycle case writes real rows and removes them
 * again; PLAN-04 archives one project and restores its previous status.
 *
 * PHP 7.4 compatible. Run from the web root:
 *   php tests/pms/planning_time_reports/run_planning_time_reports_remediation.php
 */
define('FCPATH', dirname(__DIR__, 3) . DIRECTORY_SEPARATOR);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$app = require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app->initialize();

use App\Models\ProjectManagement\ProjectManagementModel;
use App\Models\ProjectManagement\ProjectManagementCalendarModel;
use App\Models\ProjectManagement\ProjectManagementTimelineModel;

$pass = 0; $fail = 0;
function check(string $id, string $what, bool $ok, string $detail = '') {
    global $pass, $fail;
    if ($ok) { $pass++; echo "  PASS  $id  $what" . ($detail !== '' ? "  [$detail]" : '') . PHP_EOL; }
    else     { $fail++; echo "  FAIL  $id  $what" . ($detail !== '' ? "  [$detail]" : '') . PHP_EOL; }
}

$db = Config\ProjectManagement_Database::connect();
$brandId = 1;

$admin = array(
    'brand_id' => $brandId,
    'external_user_id' => 1,
    'display_name' => 'Regression Admin',
    'can_login' => 1,
    'permissions' => array('*', 'project_management.admin', 'project_management.reports.view'),
);
$noReports = $admin;
$noReports['permissions'] = array('project_management.access', 'project_management.timesheets.view');

$model = new ProjectManagementModel();

echo PHP_EOL . "=== PLAN-01  PMS clock == PMS SQL clock (day boundary) ===" . PHP_EOL;
$sql = $db->query('SELECT CURDATE() d, NOW() n')->fetch_assoc();
$probe = new class extends App\Models\ProjectManagement\ProjectManagementBaseModel {
    public function p() { return array($this->today(), $this->now()); }
};
list($phpToday, $phpNow) = $probe->p();
check('PLAN-01a', 'today() matches SQL CURDATE()', $phpToday === $sql['d'], "php=$phpToday sql={$sql['d']}");
check('PLAN-01b', 'now() within 2s of SQL NOW()', abs(strtotime($phpNow) - strtotime($sql['n'])) <= 2, "php=$phpNow sql={$sql['n']}");
check('PLAN-01c', 'PHP app tz still untouched for the rest of the ERP', date_default_timezone_get() === 'America/Chicago', date_default_timezone_get());

echo PHP_EOL . "=== PLAN-02  Planning navigation exposes exactly four pages ===" . PHP_EOL;
$ctrlSrc = file_get_contents(FCPATH . 'app/Controllers/ProjectManagement/ProjectManagementBaseController.php');
preg_match("/'key' => 'planning'.*?'pages' => array\((.*?)\),\s*\),/s", $ctrlSrc, $m);
preg_match_all("/'slug' => '([a-z\-]+)'/", $m[1] ?? '', $slugs);
$planningPages = $slugs[1] ?? array();
check('PLAN-02a', 'Planning group = Overview, Calendar, Timeline, Milestones',
    $planningPages === array('planning', 'calendar', 'timeline', 'milestones'), implode(', ', $planningPages));
foreach ($planningPages as $slug) {
    check('PLAN-02b', "page '$slug' is registered in \$pmPages",
        (bool) preg_match("/^\s*'" . preg_quote($slug, '/') . "' => array\('label'/m", $ctrlSrc));
    check('PLAN-02c', "view file for '$slug' exists",
        is_file(FCPATH . 'app/Views/ProjectManagement/pages/' . $slug . '.php'));
}

echo PHP_EOL . "=== PLAN-03  Overview hero uses real data and one 7-day window ===" . PHP_EOL;
$dash = $model->getDashboard($admin);
$win = $dash['planning_window'] ?? array();
$expectedEnd = date('Y-m-d', strtotime($phpToday . ' +6 days'));
check('PLAN-03a', 'planning_window is a 7-day inclusive window', ($win['end_date'] ?? '') === $expectedEnd, ($win['start_date'] ?? '') . ' -> ' . ($win['end_date'] ?? ''));
check('PLAN-03b', 'due_this_week SQL window matches the advertised window',
    (bool) strpos(file_get_contents(FCPATH . 'app/Models/ProjectManagement/ProjectManagementModel.php'),
    "AND w.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 6 DAY)"));
check('PLAN-03c', 'hero counters come from the DB, not literals',
    isset($dash['summary']['total_projects'], $dash['summary']['blocked_work'], $dash['summary']['at_risk_milestones']),
    'projects=' . ($dash['summary']['total_projects'] ?? 'n/a'));
check('PLAN-03d', 'server publishes a de-duplicated decisions_required', isset($dash['summary']['decisions_required']),
    'decisions_required=' . ($dash['summary']['decisions_required'] ?? 'n/a'));

echo PHP_EOL . "=== PLAN-04  Archived projects excluded from all four Planning surfaces ===" . PHP_EOL;
$victim = (int) ($db->query('SELECT id FROM pm_projects WHERE brand_id=1 AND deleted_at IS NULL ORDER BY id ASC LIMIT 1')->fetch_assoc()['id'] ?? 0);
if ($victim <= 0) {
    echo "  SKIP  no project rows available" . PHP_EOL;
} else {
    $before = $db->query('SELECT status FROM pm_projects WHERE id=' . $victim)->fetch_assoc()['status'];
    $cal = new ProjectManagementCalendarModel();
    $tl  = new ProjectManagementTimelineModel();
    $baseDash = count((new ProjectManagementModel())->getDashboard($admin)['projects'] ?? array());
    $db->query("UPDATE pm_projects SET status='archived', deleted_at=NULL WHERE id=" . $victim);

    $afterDash = (new ProjectManagementModel())->getDashboard($admin);
    $afterIds = array_map(static function ($p) { return (int) $p['id']; }, $afterDash['projects'] ?? array());
    check('PLAN-04a', 'Overview drops the archived project', !in_array($victim, $afterIds, true), "project #$victim");
    check('PLAN-04b', 'Overview project_count drops', (int) ($afterDash['scope']['project_count'] ?? 0) < (int) ($dash['scope']['project_count'] ?? 0),
        ($dash['scope']['project_count'] ?? '?') . ' -> ' . ($afterDash['scope']['project_count'] ?? '?'));

    $tlData = $tl->timeline($admin, array('start' => date('Y-m-d', strtotime('-1 year')), 'end' => date('Y-m-d', strtotime('+1 year'))));
    $tlProjects = array_map(static function ($p) { return (int) $p['id']; }, $tlData['lookups']['projects'] ?? array());
    check('PLAN-04c', 'Timeline drops the archived project', !in_array($victim, $tlProjects, true));

    $calData = $cal->calendar($admin, array('start' => date('Y-m-d', strtotime('-150 days')), 'end' => date('Y-m-d', strtotime('+150 days'))));
    $calProjects = array_map(static function ($p) { return (int) $p['id']; }, $calData['lookups']['projects'] ?? array());
    check('PLAN-04d', 'Calendar drops the archived project', !in_array($victim, $calProjects, true));

    $ms = (new ProjectManagementModel())->getMilestones($admin, array('limit' => 250));
    $msProjects = array_map(static function ($r) { return (int) $r['project_id']; }, $ms);
    $rep = (new ProjectManagementModel())->getReports($admin, array('report_type' => 'project_health'));
    $repProjects = array_map(static function ($r) { return (int) $r['id']; }, $rep['rows'] ?? array());
    check('PLAN-04e', 'Reports drop the archived project', !in_array($victim, $repProjects, true));

    // Historical readability must be preserved (Prompt 2 contract).
    $rm = new ReflectionMethod(ProjectManagementModel::class, 'getReadableProjectIds');
    $rm->setAccessible(true);
    $readable = $rm->invoke(new ProjectManagementModel(), $admin);
    check('PLAN-04f', 'archived project stays readable for history', in_array($victim, $readable, true), 'getReadableProjectIds');

    $db->query("UPDATE pm_projects SET status='" . $db->real_escape_string($before) . "' WHERE id=" . $victim);
}

echo PHP_EOL . "=== PLAN-05  Unscheduled work is visible in the portfolio Timeline ===" . PHP_EOL;
$tlSrc = file_get_contents(FCPATH . 'app/Models/ProjectManagement/ProjectManagementTimelineModel.php');
check('PLAN-05a', 'unscheduled work is no longer gated on a single-project view',
    strpos($tlSrc, "\$range, true)") !== false && strpos($tlSrc, "\$range, \$requestedProjectId > 0)") === false);
$tl2 = new ProjectManagementTimelineModel();
$tlAll = $tl2->timeline($admin, array('start' => date('Y-m-d'), 'end' => date('Y-m-d', strtotime('+7 days'))));
check('PLAN-05b', 'Timeline reports an unscheduled_count key', isset($tlAll['summary']['unscheduled_count']),
    'unscheduled=' . ($tlAll['summary']['unscheduled_count'] ?? 'n/a'));

echo PHP_EOL . "=== PLAN-06  No silent clipping: every cap is disclosed ===" . PHP_EOL;
check('PLAN-06a', 'Timeline discloses the project cap', isset($tlAll['projects_truncated'], $tlAll['project_limit'], $tlAll['project_total']));
check('PLAN-06b', 'Timeline discloses the row cap', isset($tlAll['truncated'], $tlAll['row_limit']));
check('PLAN-06c', 'Timeline discloses the warning cap', isset($tlAll['warnings_truncated'], $tlAll['warning_total'], $tlAll['warning_limit']));
$msMeta = null;
$model->getMilestones($admin, array('limit' => 250), $msMeta);
check('PLAN-06d', 'Milestones return row_limit/total/truncated', isset($msMeta['row_limit'], $msMeta['total'], $msMeta['truncated']),
    json_encode($msMeta));
$repTrunc = $model->getReports($admin, array('report_type' => 'delayed_work'));
check('PLAN-06e', 'Reports return row_limit/truncated/row_count', isset($repTrunc['row_limit'], $repTrunc['truncated'], $repTrunc['row_count']));
$tsMeta = null;
$model->getTimesheets($admin, array('limit' => 250), $tsMeta);
check('PLAN-06f', 'Timesheets return row_limit/total/truncated', isset($tsMeta['row_limit'], $tsMeta['total'], $tsMeta['truncated']), json_encode($tsMeta));

echo PHP_EOL . "=== PLAN-07  Timeline filter options do not collapse to the selection ===" . PHP_EOL;
$statusesAll = $tlAll['lookups']['statuses'] ?? array();
if (count($statusesAll) >= 2) {
    $pick = $statusesAll[0];
    $tlFiltered = $tl2->timeline($admin, array('start' => date('Y-m-d'), 'end' => date('Y-m-d', strtotime('+7 days')), 'status' => $pick));
    check('PLAN-07', 'status list survives applying a status filter',
        count($tlFiltered['lookups']['statuses'] ?? array()) === count($statusesAll),
        'before=' . count($statusesAll) . ' after=' . count($tlFiltered['lookups']['statuses'] ?? array()));
} else {
    echo "  SKIP  fewer than two distinct statuses in range" . PHP_EOL;
}

echo PHP_EOL . "=== REPORT-01  Report endpoint enforces reports.view ===" . PHP_EOL;
$denied = $model->getReports($noReports, array('report_type' => 'timesheet_summary'));
check('REPORT-01a', 'user without reports.view is denied', isset($denied['error']) && empty($denied['rows']), $denied['error'] ?? '');
$allowed = $model->getReports($admin, array('report_type' => 'timesheet_summary'));
check('REPORT-01b', 'user with reports.view is served', !isset($allowed['error']));

echo PHP_EOL . "=== REPORT-02  brand context fails closed ===" . PHP_EOL;
try {
    $model->getReports(array_merge($admin, array('brand_id' => 0)), array());
    check('REPORT-02', 'unresolved brand throws instead of defaulting to brand 1', false);
} catch (\RuntimeException $e) {
    check('REPORT-02', 'unresolved brand throws instead of defaulting to brand 1', true, $e->getMessage());
}

echo PHP_EOL . "=== REPORT-03  Milestone status filter matches stored keys ===" . PHP_EOL;
$stored = $db->query("SELECT DISTINCT status FROM pm_milestones WHERE brand_id=1")->fetch_all(MYSQLI_ASSOC);
$hasUnderscore = false;
foreach ($stored as $r) { if (strpos((string) $r['status'], '_') !== false) { $hasUnderscore = true; $probeStatus = str_replace('_', ' ', $r['status']); } }
if ($hasUnderscore) {
    $r = $model->getReports($admin, array('report_type' => 'milestone_progress', 'status' => $probeStatus));
    check('REPORT-03', "spaced filter '$probeStatus' now matches the stored underscore key", count($r['rows'] ?? array()) > 0,
        count($r['rows'] ?? array()) . ' rows');
} else {
    echo "  SKIP  no underscore milestone statuses present" . PHP_EOL;
}

echo PHP_EOL . "=== REPORT-04  Planned -> approved actual -> variance ===" . PHP_EOL;
$health = $model->getReports($admin, array('report_type' => 'project_health'));
$row = $health['rows'][0] ?? array();
check('REPORT-04a', 'project_health exposes planned/actual/variance',
    array_key_exists('planned_minutes', $row) && array_key_exists('approved_actual_minutes', $row) && array_key_exists('variance_minutes', $row),
    json_encode(array_intersect_key($row, array_flip(array('planned_hours', 'approved_actual_hours', 'variance_hours')))));
check('REPORT-04b', 'variance == actual - planned',
    !$row || ((int) $row['variance_minutes'] === (int) $row['approved_actual_minutes'] - (int) $row['planned_minutes']));
check('REPORT-04c', 'partial planned estimate is disclosed, not hidden', array_key_exists('planned_is_partial', $row),
    'unestimated=' . ($row['planned_unestimated_items'] ?? 'n/a'));
$mSrc = file_get_contents(FCPATH . 'app/Models/ProjectManagement/ProjectManagementModel.php');
check('REPORT-04d', 'story points are never converted into hours',
    strpos($mSrc, "strpos(\$estimate, 'pt') !== false || strpos(\$estimate, 'story') !== false") !== false);
// Prove it numerically.
$estM = new ReflectionMethod(ProjectManagementModel::class, 'estimateTextMinutes');
$estM->setAccessible(true);
$estimate = static function (string $s) use ($estM, $model) { return $estM->invoke($model, $s); };
check('REPORT-04e', "'5 pts' parses to 0 minutes (no point-to-hour conversion)", $estimate('5 pts') === 0, (string) $estimate('5 pts'));
check('REPORT-04f', "'8 story points' parses to 0 minutes", $estimate('8 story points') === 0, (string) $estimate('8 story points'));
check('REPORT-04g', "'4h' parses to 240 minutes", $estimate('4h') === 240, (string) $estimate('4h'));
check('REPORT-04h', "'2d' parses to 960 minutes", $estimate('2d') === 960, (string) $estimate('2d'));

echo PHP_EOL . "=== REPORT-05  Approved-only actual effort everywhere ===" . PHP_EOL;
$approvedOnly = "LOWER(TRIM(COALESCE(ts.status,''))) = 'approved'";
check('REPORT-05a', 'report summary total_logged uses approved only', strpos($mSrc, $approvedOnly) !== false);
check('REPORT-05b', 'workload logged hours use approved only',
    strpos($mSrc, "\$timeWhere = array('ts.brand_id = ?', 'ts.project_id IN (' . \$ph . ')', \"" . $approvedOnly . "\");") !== false);
check('REPORT-05c', 'work-item logged_minutes uses approved only',
    strpos($mSrc, "AND LOWER(TRIM(COALESCE(status,''))) = 'approved'\",\n            array(\$brandId, \$workItemId)") !== false);
check('REPORT-05d', 'no actual-effort sum still uses the <> rejected shortcut',
    substr_count($mSrc, "LOWER(ts.status) <> 'rejected'") === 0, 'remaining=' . substr_count($mSrc, "LOWER(ts.status) <> 'rejected'"));
check('REPORT-05e', 'workload no longer double-indexes minutes by id AND name',
    strpos($mSrc, "\$timeByUser[\$uid] = (\$timeByUser[\$uid] ?? 0) + \$minutes;\n                continue;") !== false);

echo PHP_EOL . "=== TIME-01  Self-review is blocked in capability and in the mutation ===" . PHP_EOL;
check('TIME-01a', 'can_review is gated on !is_own', strpos($mSrc, "\$row['can_review'] = !\$row['is_own'] && \$this->canReviewTimesheet(") !== false);
check('TIME-01b', 'reviewTimesheet still rejects self-review', strpos($mSrc, 'You cannot approve or reject your own timesheet.') !== false);

echo PHP_EOL . "=== TIME-02  Timesheet writes are transactional ===" . PHP_EOL;
foreach (array('createTimesheet', 'updateTimesheet', 'submitTimesheet', 'reviewTimesheet') as $fn) {
    $start = strpos($mSrc, 'public function ' . $fn . '(');
    $end = strpos($mSrc, 'public function ', $start + 20);
    $body = substr($mSrc, $start, $end - $start);
    check('TIME-02', "$fn wraps its writes in a transaction",
        strpos($body, '$this->beginTransaction()') !== false && strpos($body, '$this->commit()') !== false);
}

echo PHP_EOL . "=== TIME-03  Draft privacy and state separation ===" . PHP_EOL;
check('TIME-03a', 'getTimesheets hides other people\'s drafts',
    strpos($mSrc, "(LOWER(TRIM(COALESCE(ts.status,''))) <> 'draft' OR ts.user_id = ?)") !== false);
check('TIME-03b', 'getTimesheetSummary applies the same draft scope',
    substr_count($mSrc, "(LOWER(TRIM(COALESCE(ts.status,''))) <> 'draft' OR ts.user_id = ?)") >= 2);
check('TIME-03c', 'edit is limited to draft/rejected', strpos($mSrc, 'Only Draft or Rejected timesheets can be edited.') !== false);
check('TIME-03d', 'submit is limited to draft/rejected', strpos($mSrc, 'Only Draft or Rejected timesheets can be submitted.') !== false);
check('TIME-03e', 'review is limited to submitted', strpos($mSrc, 'Only Submitted timesheets can be approved or rejected.') !== false);

echo PHP_EOL . "=== TIME-04  Fractional hours are exact ===" . PHP_EOL;
$minM = new ReflectionMethod(ProjectManagementModel::class, 'timesheetMinutesFromInput');
$minM->setAccessible(true);
foreach (array(array(0.25, 15), array(1.5, 90), array(7.75, 465), array(0.1, 6), array(8.25, 495)) as $case) {
    $got = $minM->invoke($model, array('hours' => $case[0]));
    check('TIME-04', "{$case[0]}h -> {$case[1]} minutes", $got === $case[1], (string) $got);
}
$col = $db->query("SHOW COLUMNS FROM pm_timesheets LIKE 'minutes'")->fetch_assoc();
check('TIME-04b', 'minutes stored as an integer (no float drift)', stripos($col['Type'], 'int') !== false, $col['Type']);

echo PHP_EOL . "=== TIME-05  Forged references are rejected ===" . PHP_EOL;
$other = $db->query('SELECT id, project_id FROM pm_work_items WHERE brand_id=1 AND deleted_at IS NULL ORDER BY id ASC LIMIT 2')->fetch_all(MYSQLI_ASSOC);
if (count($other) >= 2 && (int) $other[0]['project_id'] !== 0) {
    $r = $model->createTimesheet($admin, array(
        'project_id' => (int) $other[0]['project_id'],
        'work_item_id' => 999999999,
        'hours' => 1,
        'work_date' => $phpToday,
    ));
    check('TIME-05a', 'forged work_item_id is rejected', empty($r['success']), (string) ($r['message'] ?? ''));
}
$r = $model->createTimesheet($admin, array('project_id' => 999999999, 'hours' => 1, 'work_date' => $phpToday));
check('TIME-05b', 'forged project_id is rejected', empty($r['success']), (string) ($r['message'] ?? ''));
$r = $model->updateTimesheet($admin, 999999999, array('hours' => 1));
check('TIME-05c', 'forged timesheet_id is rejected', empty($r['success']), (string) ($r['message'] ?? ''));
$r = $model->reviewTimesheet($admin, 999999999, array('decision' => 'approved'));
check('TIME-05d', 'forged review target is rejected', empty($r['success']), (string) ($r['message'] ?? ''));

echo PHP_EOL . "=== TIME-06  Zero / negative hours rejected ===" . PHP_EOL;
if (!empty($other[0]['project_id'])) {
    foreach (array(0, -3, -0.5) as $bad) {
        $r = $model->createTimesheet($admin, array('project_id' => (int) $other[0]['project_id'], 'hours' => $bad, 'work_date' => $phpToday));
        check('TIME-06', "hours={$bad} rejected", empty($r['success']), (string) ($r['message'] ?? ''));
    }
}

echo PHP_EOL . "=== TIME-07  Export is complete, not the capped page ===" . PHP_EOL;
$exportMeta = null;
$model->getTimesheets($admin, array('export' => 1), $exportMeta);
check('TIME-07', 'export path raises the row ceiling above the 250 screen cap',
    (int) ($exportMeta['row_limit'] ?? 0) > 250, 'export limit=' . ($exportMeta['row_limit'] ?? 0));

echo PHP_EOL . "=== EXPORT-01  CSV formula injection is neutralised ===" . PHP_EOL;
foreach (array('reports', 'timesheets', 'milestones') as $page) {
    $src = file_get_contents(FCPATH . 'app/Views/ProjectManagement/pages/' . $page . '.php');
    check('EXPORT-01', "$page.php escapes leading = + - @ in CSV cells",
        strpos($src, "/^[=+\\-@\\t\\r]/") !== false);
}

echo PHP_EOL . "=== LEAK-01  Planning pages register teardown (Prompt 3 registry) ===" . PHP_EOL;
foreach (array('calendar', 'timeline', 'milestones') as $page) {
    $src = file_get_contents(FCPATH . 'app/Views/ProjectManagement/pages/' . $page . '.php');
    check('LEAK-01', "$page.php registers a page teardown", strpos($src, 'registerPageTeardown') !== false);
}
$msSrc = file_get_contents(FCPATH . 'app/Views/ProjectManagement/pages/milestones.php');
check('LEAK-01d', 'milestones removes its pm:milestone-changed listener',
    strpos($msSrc, "document.removeEventListener('pm:milestone-changed',load)") !== false);
$planSrc = file_get_contents(FCPATH . 'app/Views/ProjectManagement/pages/planning.php');
check('LEAK-01e', 'planning.php resolves its root by selector, not document.currentScript',
    strpos($planSrc, "var root=document.querySelector('[data-pm-page-root=\"planning\"]')") !== false
    && strpos($planSrc, 'var root=document.currentScript') === false);

echo PHP_EOL . "=== TIME-08  Full lifecycle: log -> submit -> approve -> actual effort ===" . PHP_EOL;
$memberRow = $db->query(
    "SELECT pm.project_id, pm.user_id, pm.display_name, pm.id AS member_id
     FROM pm_project_members pm
     INNER JOIN pm_projects p ON p.id = pm.project_id AND p.brand_id = pm.brand_id
     WHERE pm.brand_id = 1 AND pm.status = 'active' AND pm.user_id > 0 AND p.deleted_at IS NULL
     ORDER BY pm.id ASC LIMIT 1"
)->fetch_assoc();

if (empty($memberRow)) {
    echo "  SKIP  no active project member with an ERP user id" . PHP_EOL;
} else {
    $projectId = (int) $memberRow['project_id'];
    $ownerId = (int) $memberRow['user_id'];
    $ownerName = (string) $memberRow['display_name'];
    $workRow = $db->query('SELECT id, logged_minutes FROM pm_work_items WHERE brand_id=1 AND project_id=' . $projectId . ' AND deleted_at IS NULL ORDER BY id ASC LIMIT 1')->fetch_assoc();
    $workItemId = (int) ($workRow['id'] ?? 0);
    $originalLogged = (int) ($workRow['logged_minutes'] ?? 0);

    $ownerCtx = array(
        'brand_id' => 1, 'external_user_id' => $ownerId, 'display_name' => $ownerName, 'can_login' => 1,
        'permissions' => array('*', 'project_management.admin', 'project_management.reports.view'),
    );
    $reviewerCtx = array(
        'brand_id' => 1, 'external_user_id' => $ownerId + 90000, 'display_name' => 'Regression Reviewer', 'can_login' => 1,
        'permissions' => array('*', 'project_management.admin', 'project_management.reports.view'),
    );

    $created = $model->createTimesheet($ownerCtx, array(
        'project_id' => $projectId,
        'work_item_id' => $workItemId ?: null,
        'user_id' => $ownerId,
        'display_name' => $ownerName,
        'hours' => 2.5,
        'work_date' => $phpToday,
        'notes' => 'P4 regression entry',
        'status' => 'draft',
    ));
    check('TIME-08a', 'own project/work-item time logs as draft', !empty($created['success']), (string) ($created['message'] ?? ''));
    $tsId = (int) ($created['data']['timesheet_id'] ?? 0);

    if ($tsId > 0) {
        $stored = $db->query('SELECT * FROM pm_timesheets WHERE id=' . $tsId)->fetch_assoc();
        check('TIME-08b', '2.5h stored as exactly 150 minutes', (int) $stored['minutes'] === 150, $stored['minutes']);
        check('TIME-08c', 'draft state persisted', strtolower($stored['status']) === 'draft', $stored['status']);

        if ($workItemId > 0) {
            $lm = (int) $db->query('SELECT logged_minutes FROM pm_work_items WHERE id=' . $workItemId)->fetch_assoc()['logged_minutes'];
            check('TIME-08d', 'DRAFT time does NOT count as actual effort', $lm === 0, "logged_minutes=$lm");
        }

        // Draft privacy: a different user must not see it.
        $strangerCtx = array('brand_id' => 1, 'external_user_id' => $ownerId + 91000, 'display_name' => 'Regression Stranger', 'can_login' => 1,
            'permissions' => array('*', 'project_management.admin', 'project_management.reports.view'));
        $strangerRows = $model->getTimesheets($strangerCtx, array('limit' => 250));
        $seen = false; foreach ($strangerRows as $r) { if ((int) $r['id'] === $tsId) { $seen = true; } }
        check('TIME-08e', "another user cannot see someone else's draft", !$seen);
        $ownRows = $model->getTimesheets($ownerCtx, array('limit' => 250));
        $seenOwn = false; foreach ($ownRows as $r) { if ((int) $r['id'] === $tsId) { $seenOwn = true; } }
        check('TIME-08f', 'the author can see their own draft', $seenOwn);

        $edited = $model->updateTimesheet($ownerCtx, $tsId, array(
            'project_id' => $projectId, 'work_item_id' => $workItemId ?: null,
            'user_id' => $ownerId, 'display_name' => $ownerName,
            'hours' => 3.25, 'work_date' => $phpToday, 'notes' => 'P4 regression edited',
        ));
        check('TIME-08g', 'draft is editable', !empty($edited['success']), (string) ($edited['message'] ?? ''));
        check('TIME-08h', '3.25h stored as 195 minutes',
            (int) $db->query('SELECT minutes FROM pm_timesheets WHERE id=' . $tsId)->fetch_assoc()['minutes'] === 195);

        $submitted = $model->submitTimesheet($ownerCtx, $tsId);
        check('TIME-08i', 'draft submits', !empty($submitted['success']), (string) ($submitted['message'] ?? ''));
        $st = strtolower($db->query('SELECT status FROM pm_timesheets WHERE id=' . $tsId)->fetch_assoc()['status']);

        if ($st === 'submitted') {
            $editAfter = $model->updateTimesheet($ownerCtx, $tsId, array('project_id' => $projectId, 'hours' => 1, 'work_date' => $phpToday));
            check('TIME-08j', 'SUBMITTED entry can no longer be edited', empty($editAfter['success']), (string) ($editAfter['message'] ?? ''));

            $selfReview = $model->reviewTimesheet($ownerCtx, $tsId, array('decision' => 'approved'));
            check('TIME-08k', 'self-review is refused', empty($selfReview['success']), (string) ($selfReview['message'] ?? ''));

            if ($workItemId > 0) {
                $lm = (int) $db->query('SELECT logged_minutes FROM pm_work_items WHERE id=' . $workItemId)->fetch_assoc()['logged_minutes'];
                check('TIME-08l', 'SUBMITTED time does NOT count as actual effort', $lm === 0, "logged_minutes=$lm");
            }

            $rejected = $model->reviewTimesheet($reviewerCtx, $tsId, array('decision' => 'rejected', 'reason' => 'P4 regression rejection'));
            check('TIME-08m', 'a different user can reject', !empty($rejected['success']), (string) ($rejected['message'] ?? ''));
            check('TIME-08n', 'rejection reason is stored',
                (string) $db->query('SELECT rejection_reason FROM pm_timesheets WHERE id=' . $tsId)->fetch_assoc()['rejection_reason'] === 'P4 regression rejection');

            $revised = $model->updateTimesheet($ownerCtx, $tsId, array(
                'project_id' => $projectId, 'work_item_id' => $workItemId ?: null,
                'user_id' => $ownerId, 'display_name' => $ownerName,
                'hours' => 3.25, 'work_date' => $phpToday, 'notes' => 'P4 regression revised',
            ));
            check('TIME-08o', 'rejected entry can be revised', !empty($revised['success']), (string) ($revised['message'] ?? ''));
            check('TIME-08p', 'revision returns the entry to draft and clears review fields',
                strtolower($db->query('SELECT status FROM pm_timesheets WHERE id=' . $tsId)->fetch_assoc()['status']) === 'draft'
                && $db->query('SELECT rejection_reason FROM pm_timesheets WHERE id=' . $tsId)->fetch_assoc()['rejection_reason'] === null);

            $model->submitTimesheet($ownerCtx, $tsId);
            $approved = $model->reviewTimesheet($reviewerCtx, $tsId, array('decision' => 'approved'));
            check('TIME-08q', 'resubmitted entry can be approved', !empty($approved['success']), (string) ($approved['message'] ?? ''));

            if ($workItemId > 0) {
                $lm = (int) $db->query('SELECT logged_minutes FROM pm_work_items WHERE id=' . $workItemId)->fetch_assoc()['logged_minutes'];
                check('TIME-08r', 'APPROVED time becomes official actual effort', $lm === 195, "logged_minutes=$lm expected=195");
            }

            $summary = $model->getTimesheetSummary($ownerCtx, array());
            check('TIME-08s', 'weekly summary separates the four states',
                isset($summary['draft_minutes'], $summary['submitted_minutes'], $summary['approved_minutes'], $summary['rejected_minutes'])
                && (int) $summary['approved_minutes'] === 195,
                'approved=' . $summary['approved_minutes'] . ' draft=' . $summary['draft_minutes'] . ' submitted=' . $summary['submitted_minutes']);

            $pva = $model->getReports($admin, array('report_type' => 'project_health', 'project_id' => $projectId));
            $prow = null; foreach ($pva['rows'] ?? array() as $r) { if ((int) $r['id'] === $projectId) { $prow = $r; } }
            check('TIME-08t', 'planned vs actual now reflects the approved time',
                $prow !== null && (int) $prow['approved_actual_minutes'] === 195
                && (int) $prow['variance_minutes'] === 195 - (int) $prow['planned_minutes'],
                $prow ? ('planned=' . $prow['planned_hours'] . 'h actual=' . $prow['approved_actual_hours'] . 'h variance=' . $prow['variance_hours'] . 'h') : 'no row');

            $wl = $model->getReports($admin, array('report_type' => 'workload'));
            $wlTotal = 0; foreach ($wl['rows'] ?? array() as $r) { $wlTotal += (int) round(((float) $r['logged_hours']) * 60); }
            check('TIME-08u', 'workload attributes the approved minutes exactly once', $wlTotal === 195, "sum=$wlTotal expected=195");
        }
    }

    // Cleanup: remove the regression entry and restore the denormalized column.
    if (!empty($tsId)) {
        $db->query('DELETE FROM pm_timesheets WHERE id=' . (int) $tsId);
    }
    if ($workItemId > 0) {
        $db->query('UPDATE pm_work_items SET logged_minutes=' . $originalLogged . ' WHERE id=' . $workItemId);
    }
    $left = (int) $db->query('SELECT COUNT(*) c FROM pm_timesheets')->fetch_assoc()['c'];
    check('TIME-08z', 'regression data cleaned up', $left === 0, "pm_timesheets rows=$left");
}

echo PHP_EOL . str_repeat('=', 62) . PHP_EOL;
echo "PASS: $pass    FAIL: $fail" . PHP_EOL;
exit($fail > 0 ? 1 : 0);


