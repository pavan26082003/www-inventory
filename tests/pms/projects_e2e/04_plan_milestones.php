<?php
/** Sections 6-7: Plan & Timeline, Milestones. */
require __DIR__ . '/lib.php';

$state = e2e_state_load();
$projectId = (int) ($state['notes']['project_id'] ?? 0);
$prefix = (string) ($state['prefix'] ?? '');
$workIds = array_map('intval', $state['notes']['work_ids'] ?? array());
if ($projectId <= 0) {
    exit("Run 02/03 first.\n");
}
$admin = e2e_make_session(177, 1, 'Praful Shah', 'prafulsshah@yahoo.com');
$today = new DateTimeImmutable('today');
$js = file_get_contents(__DIR__ . '/../../../ProjectManagementAssets/js/project-management.js');

// =============================================================================
e2e_section('6. PLAN & TIMELINE (project-scoped)');
// =============================================================================

$detail = e2e_http('projects/' . $projectId, $admin);
$plan = $detail['json']['data']['plan'] ?? array();
e2e_check('PLAN-01', 'project plan is part of the workspace payload', is_array($plan) && $plan !== array(), 'keys=' . implode(',', array_keys($plan)));

$planPayload = array(
    'scope_summary'    => $prefix . ' scope',
    'primary_goal'     => $prefix . ' goal',
    'success_criteria' => 'Acceptance run completes.',
    'review_cadence'   => 'weekly',
    'deliverables'     => array('Deliverable A'),
    'risks'            => array('Risk A'),
    'dependencies'     => array('Dependency A'),
    'assumptions'      => array('Assumption A'),
    'constraints'      => array('Constraint A'),
);
$r = e2e_http('projects/' . $projectId . '/plan/save', $admin, 'POST', $planPayload);
e2e_check('PLAN-02', 'project plan saves', e2e_ok($r), e2e_peek($r, 44));
$planRow = e2e_one('pm', 'SELECT * FROM pm_project_plans WHERE project_id=?', array($projectId));
if (!empty($planRow['id'])) {
    e2e_track('pm_project_plans', $planRow['id']);
}
e2e_check('PLAN-03', 'plan persisted with the submitted values',
    (string) ($planRow['scope_summary'] ?? '') === $prefix . ' scope' && (string) ($planRow['primary_goal'] ?? '') === $prefix . ' goal',
    'scope=' . substr((string) ($planRow['scope_summary'] ?? '-'), -12));

$detail2 = e2e_http('projects/' . $projectId, $admin);
e2e_check('PLAN-04', 'plan reload shows the saved values, not stale ones',
    (string) ($detail2['json']['data']['plan']['scope_summary'] ?? '') === $prefix . ' scope',
    'scope=' . substr((string) ($detail2['json']['data']['plan']['scope_summary'] ?? '-'), -12));

// --- project-scoped timeline ------------------------------------------------
$tl = e2e_http('timeline/data?project_id=' . $projectId, $admin);
e2e_check('PLAN-05', 'timeline data endpoint answers for this project', e2e_ok($tl), e2e_peek($tl, 40));
$tlData = $tl['json']['data'] ?? array();
$tlRows = $tlData['items'] ?? ($tlData['rows'] ?? ($tlData['work_items'] ?? array()));
$foreign = array_filter($tlRows, fn($i) => isset($i['project_id']) && (int) $i['project_id'] !== $projectId);
e2e_check('PLAN-06', 'timeline stays scoped to this project', count($foreign) === 0,
    'rows=' . count($tlRows) . ' foreign=' . count($foreign));

// --- project dates bound the plan view --------------------------------------
$p = $detail2['json']['data']['project'] ?? array();
e2e_check('PLAN-07', 'project start/due are available to the plan view',
    substr((string) ($p['start_date'] ?? ''), 0, 10) !== '' && substr((string) ($p['due_date'] ?? ''), 0, 10) !== '',
    'start=' . substr((string) ($p['start_date'] ?? '-'), 0, 10) . ' due=' . substr((string) ($p['due_date'] ?? '-'), 0, 10));

// --- scheduled vs unscheduled work is distinguishable ------------------------
$wsItems = $detail2['json']['data']['work_items'] ?? array();
$unscheduled = array_filter($wsItems, fn($i) => substr((string) ($i['due_date'] ?? ''), 0, 10) === '' && substr((string) ($i['start_date'] ?? ''), 0, 10) === '');
e2e_check('PLAN-08', 'unscheduled work is identifiable in the plan payload', count($unscheduled) >= 1, 'unscheduled=' . count($unscheduled));

// --- dependency visibility ---------------------------------------------------
$relCount = (int) e2e_scalar('pm', 'SELECT COUNT(*) c FROM pm_work_item_relationships WHERE brand_id=1 AND source_work_item_id IN (' . (implode(',', $workIds) ?: '0') . ')');
e2e_check('PLAN-09', 'the dependency created in section 5 is stored for the plan view', $relCount >= 1, 'relationships=' . $relCount);

// --- date change propagates ---------------------------------------------------
if ($workIds) {
    $newDue = $today->modify('+21 days')->format('Y-m-d');
    $r = e2e_http('work-items/update/' . $workIds[0], $admin, 'POST', array('due_date' => $newDue));
    e2e_check('PLAN-10', 'work item date change accepted', e2e_ok($r), e2e_peek($r, 40));
    $after = e2e_http('projects/' . $projectId, $admin);
    $item = null;
    foreach (($after['json']['data']['work_items'] ?? array()) as $i) {
        if ((int) $i['id'] === $workIds[0]) {
            $item = $i;
        }
    }
    e2e_check('PLAN-11', 'plan/timeline payload reflects the new date immediately',
        $item && substr((string) $item['due_date'], 0, 10) === $newDue, 'due=' . substr((string) ($item['due_date'] ?? '-'), 0, 10));
}

// --- the project plan tab is not a second copy of global Planning -------------
$planPanel = '';
if (preg_match('/function fullProjectPlanWorkspace\(.{0,4000}/s', $js, $m)) {
    $planPanel = $m[0];
}
e2e_check('PLAN-12', 'project Plan tab is a project-scoped view, not the global Planning page',
    $planPanel !== '' && strpos($planPanel, "loadPage('planning'") === false, 'panel=' . ($planPanel !== '' ? 'found' : 'missing'));

// =============================================================================
e2e_section('7. MILESTONES (list-only inside the workspace)');
// =============================================================================

// --- list-only: no project-level Timeline toggle ------------------------------
$msPanel = '';
if (preg_match('/function renderProjectMilestonesWorkspace\(.{0,7000}/s', $js, $m)) {
    $msPanel = $m[0];
}
e2e_check('MS-01', 'milestones workspace renderer found', $msPanel !== '');
$hasTimelineToggle = (bool) preg_match('/data-pm-local-tab="[^"]*milestone[^"]*"[^>]*data-pm-target="[^"]*timeline/i', $msPanel)
    || (bool) preg_match('/milestone-view[^>]{0,200}timeline/i', $msPanel);
e2e_check('MS-02', 'no project-level Milestones Timeline toggle', !$hasTimelineToggle, $hasTimelineToggle ? 'toggle still present' : 'list-only confirmed');

// --- create ------------------------------------------------------------------
$msTitle = $prefix . ' MS-1 checkpoint';
$r = e2e_http('milestones/store', $admin, 'POST', array(
    'project_id' => $projectId, 'title' => $msTitle, 'status' => 'planned', 'health' => 'healthy',
    'start_date' => $today->format('Y-m-d'), 'due_date' => $today->modify('+20 days')->format('Y-m-d'),
    'progress' => 0, 'description' => 'E2E acceptance milestone.',
));
e2e_check('MS-03', 'milestone created', e2e_ok($r), e2e_peek($r, 44));
$ms = e2e_one('pm', 'SELECT * FROM pm_milestones WHERE project_id=? AND title=?', array($projectId, $msTitle));
$msId = (int) ($ms['id'] ?? 0);
if ($msId) {
    e2e_track('pm_milestones', $msId);
    e2e_note('milestone_id', $msId);
}
e2e_check('MS-04', 'milestone row persisted', $msId > 0, 'id=' . $msId);

if ($msId > 0) {
    foreach (array('title' => $msTitle, 'status' => 'planned', 'health' => 'healthy', 'progress' => '0') as $f => $v) {
        e2e_check('MS-05', "milestone persisted $f", (string) $ms[$f] === (string) $v, 'got=' . substr((string) $ms[$f], 0, 30));
    }
    // pm_milestones carries owner_user_id/owner_name and the register renders an
    // owner slot, but neither createMilestone nor updateMilestone reads an owner
    // input, so the column can never be filled through the product.
    $ownerSet = (int) ($ms['owner_user_id'] ?? 0) > 0 || trim((string) ($ms['owner_name'] ?? '')) !== '';
    $modelSrc = file_get_contents(__DIR__ . '/../../../app/Models/ProjectManagement/ProjectManagementModel.php');
    $createBody = '';
    if (preg_match('/public function createMilestone\(.{0,7000}?public function updateMilestone/s', $modelSrc, $mm)) {
        $createBody = $mm[0];
    }
    $acceptsOwner = strpos($createBody, "input['owner_user_id']") !== false || strpos($createBody, "input['owner_people_id']") !== false;
    e2e_check('MS-06', 'milestone owner behaviour is consistent between API and UI',
        $ownerSet === $acceptsOwner, 'stored=' . ($ownerSet ? 'yes' : 'no') . ' api_accepts_owner=' . ($acceptsOwner ? 'yes' : 'no'));
    if (!$acceptsOwner) {
        e2e_warn('MS-06b', 'Milestone owner is display-only',
            'register renders "Unassigned"; no create/update input exists to set owner_user_id');
    }
    e2e_check('MS-07', 'milestone due date stored', substr((string) $ms['due_date'], 0, 10) === $today->modify('+20 days')->format('Y-m-d'), 'due=' . $ms['due_date']);

    // --- update --------------------------------------------------------------
    $r = e2e_http('milestones/update/' . $msId, $admin, 'POST', array(
        'title' => $msTitle . ' (revised)', 'status' => 'in_progress', 'health' => 'at_risk', 'progress' => 45,
        'work_item_ids' => $workIds ? array($workIds[0]) : array(),
    ));
    e2e_check('MS-08', 'milestone update accepted', e2e_ok($r), e2e_peek($r, 44));
    $ms2 = e2e_one('pm', 'SELECT * FROM pm_milestones WHERE id=?', array($msId));
    e2e_check('MS-09', 'milestone update persisted',
        (string) $ms2['title'] === $msTitle . ' (revised)' && (int) $ms2['progress'] === 45 && (string) $ms2['health'] === 'at_risk',
        'title/progress/health=' . substr($ms2['title'], -10) . '|' . $ms2['progress'] . '|' . $ms2['health']);

    // --- linked work ----------------------------------------------------------
    $linkTable = (int) e2e_scalar('pm', "SELECT COUNT(*) c FROM information_schema.tables
                                         WHERE table_schema='project_management_db' AND table_name='pm_milestone_work_items'");
    if ($linkTable) {
        $links = e2e_rows('pm', 'SELECT * FROM pm_milestone_work_items WHERE milestone_id=?', array($msId));
        foreach ($links as $l) {
            e2e_track('pm_milestone_work_items', $l['id']);
        }
        e2e_check('MS-10', 'linked work item recorded against the milestone', count($links) >= 1, 'links=' . count($links));
    } else {
        $linked = (int) e2e_scalar('pm', 'SELECT COUNT(*) c FROM pm_work_items WHERE milestone_id=?', array($msId));
        e2e_check('MS-10', 'linked work item recorded against the milestone', $linked >= 1, 'work_items.milestone_id=' . $linked);
    }

    // --- validation -----------------------------------------------------------
    foreach (array(
        'empty title'      => array('title' => ''),
        'invalid status'   => array('status' => 'not_a_status'),
        'invalid health'   => array('health' => 'not_a_health'),
        'due before start' => array('start_date' => $today->modify('+10 days')->format('Y-m-d'), 'due_date' => $today->format('Y-m-d')),
    ) as $label => $bad) {
        $r = e2e_http('milestones/update/' . $msId, $admin, 'POST', $bad);
        e2e_check('MS-11', "milestone edit rejected: $label", e2e_denied($r) && !e2e_ok($r), e2e_peek($r, 44));
    }

    // --- detail + reload -------------------------------------------------------
    $r = e2e_http('milestones/' . $msId, $admin);
    e2e_check('MS-12', 'milestone detail panel data loads', e2e_ok($r), e2e_peek($r, 40));

    $d3 = e2e_http('projects/' . $projectId, $admin);
    $wsMs = $d3['json']['data']['milestones'] ?? array();
    e2e_check('MS-13', 'milestone appears in the workspace list after reload', count($wsMs) === 1, 'count=' . count($wsMs));
    e2e_check('MS-14', 'project milestone_count refreshed', (int) ($d3['json']['data']['project']['milestone_count'] ?? -1) === 1,
        'count=' . ($d3['json']['data']['project']['milestone_count'] ?? '-'));

    // --- the "next milestone" value is now real, not fabricated ----------------
    $listRow = null;
    foreach ((e2e_http('projects/data', $admin)['json']['data']['projects'] ?? array()) as $row) {
        if ((int) $row['id'] === $projectId) {
            $listRow = $row;
        }
    }
    e2e_check('MS-15', 'portfolio next-milestone now names the real milestone',
        $listRow && (string) $listRow['next_milestone'] === $msTitle . ' (revised)',
        'next=' . ($listRow['next_milestone'] ?? '-'));

    // --- overdue behaviour ------------------------------------------------------
    $r = e2e_http('milestones/update/' . $msId, $admin, 'POST', array('due_date' => $today->modify('-3 days')->format('Y-m-d'), 'start_date' => $today->modify('-10 days')->format('Y-m-d')));
    e2e_check('MS-16', 'milestone can be moved into the past', e2e_ok($r), e2e_peek($r, 40));
    $d4 = e2e_http('projects/' . $projectId, $admin);
    $overdueMs = $d4['json']['data']['milestones'][0] ?? array();
    e2e_check('MS-17', 'overdue milestone still carries a past due date the UI can flag',
        substr((string) ($overdueMs['due_date'] ?? ''), 0, 10) < $today->format('Y-m-d'),
        'due=' . substr((string) ($overdueMs['due_date'] ?? '-'), 0, 10));

    // Health is an explicit field: an overdue milestone must not silently
    // rewrite the project's health, but the two must be reconcilable.
    $projHealth = (string) ($d4['json']['data']['project']['health'] ?? '');
    e2e_warn('MS-18', 'project health vs overdue milestone', "project health stayed '$projHealth' while a milestone is overdue - health is author-set, not derived");

    // --- Activity / Planning consistency ----------------------------------------
    $msActivity = (int) e2e_scalar('pm', "SELECT COUNT(*) c FROM pm_activity_logs WHERE project_id=? AND object_type='milestone'", array($projectId));
    e2e_check('MS-19', 'milestone changes are journalled to Activity', $msActivity >= 1, 'rows=' . $msActivity);

    $globalMs = e2e_http('milestones/data?project_id=' . $projectId, $admin);
    $gRows = $globalMs['json']['data']['milestones'] ?? array();
    e2e_check('MS-20', 'global Milestones view agrees with the project workspace', count($gRows) === 1, 'global=' . count($gRows));
}

e2e_drop_sessions();
exit(e2e_summary('PROJECTS E2E 6-7 plan/milestones'));
