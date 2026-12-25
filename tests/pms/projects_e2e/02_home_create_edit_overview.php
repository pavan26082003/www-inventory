<?php
/**
 * Sections 1-4: Projects home, Create Project, Edit Project, Project Overview.
 *
 * Every write goes through the same HTTP/controller/model/CSRF path the browser
 * uses; every result is then re-read from the database so a "saved" toast can
 * never be mistaken for persistence.
 */
require __DIR__ . '/lib.php';

$state = e2e_state_load();
$prefix = $state['prefix'] ?? '';
if ($prefix === '') {
    exit("Run 01_snapshot.php first.\n");
}

$admin = e2e_make_session(177, 1, 'Praful Shah', 'prafulsshah@yahoo.com');
echo "Prefix : $prefix\nSession: $admin\n";

// =============================================================================
e2e_section('1. PROJECTS HOME / PORTFOLIO');
// =============================================================================

$shell = e2e_http('page/projects', $admin);
e2e_check('HOME-01', 'Projects page loads', $shell['status'] === 200 && stripos($shell['body'], 'data-pm-page-root="projects"') !== false, e2e_peek($shell, 20));

$list = e2e_http('projects/data', $admin);
e2e_check('HOME-02', 'projects/data returns real portfolio', e2e_ok($list), e2e_peek($list));
$projects = $list['json']['data']['projects'] ?? array();
$dbActive = (int) e2e_scalar('pm', "SELECT COUNT(*) c FROM pm_projects WHERE brand_id=1 AND deleted_at IS NULL AND LOWER(TRIM(COALESCE(status,'')))<>'archived'");
e2e_check('HOME-03', 'list count matches non-archived rows in DB', count($projects) === $dbActive, 'api=' . count($projects) . ' db=' . $dbActive);

// --- KPI semantics ----------------------------------------------------------
$kpiTotal   = count($projects);
$kpiActive  = count(array_filter($projects, fn($p) => strtolower((string) $p['status']) === 'active'));
$kpiBlocked = array_sum(array_map(fn($p) => (int) ($p['blocked_count'] ?? 0), $projects));
$today = new DateTimeImmutable('today');
$horizon = $today->modify('+7 days');
$kpiDueSoon = count(array_filter($projects, function ($p) use ($today, $horizon) {
    if (in_array(strtolower((string) $p['status']), array('completed', 'cancelled', 'archived'), true)) {
        return false;
    }
    $d = trim((string) ($p['due_date'] ?? ''));
    if ($d === '') {
        return false;
    }
    $due = DateTimeImmutable::createFromFormat('Y-m-d', substr($d, 0, 10));
    return $due && $due >= $today && $due <= $horizon;
}));
$dbBlocked = (int) e2e_scalar('pm', "SELECT COUNT(*) c FROM pm_work_items wi JOIN pm_projects p ON p.id=wi.project_id
                                     WHERE wi.brand_id=1 AND wi.deleted_at IS NULL AND LOWER(TRIM(COALESCE(wi.status,'')))='blocked'
                                       AND LOWER(TRIM(COALESCE(p.status,'')))<>'archived' AND p.deleted_at IS NULL");
e2e_check('HOME-04', 'Blocked KPI matches blocked work items in DB', $kpiBlocked === $dbBlocked, "kpi=$kpiBlocked db=$dbBlocked");
printf("       KPIs from live data -> Total=%d Active=%d Blocked=%d DueSoon=%d\n", $kpiTotal, $kpiActive, $kpiBlocked, $kpiDueSoon);

// KPIs are recomputed from every rendered card, not from the filtered subset.
$js = file_get_contents(__DIR__ . '/../../../ProjectManagementAssets/js/project-management.js');
$kpiFn = '';
if (preg_match('/function updateProjectCounts\(root\)\s*\{(.+?)\n\}/s', $js, $m)) {
    $kpiFn = $m[1];
}
$kpiUsesVisible = strpos($kpiFn, 'visibleCards.filter') !== false || strpos($kpiFn, 'String(visibleCards.length))') !== false;
$kpiCountsAll = preg_match('/data-pm-project-active-count[^\n]*String\(active\)/', $kpiFn) && strpos($kpiFn, 'var active = cards.filter') !== false;
e2e_check('HOME-05', 'KPI recompute function exists and is wired', $kpiFn !== '' && $kpiCountsAll, 'found=' . ($kpiFn !== '' ? 'yes' : 'no'));
if ($kpiCountsAll && !$kpiUsesVisible) {
    e2e_warn('HOME-05b', 'KPI row ignores active filters', 'Total/Active/Blocked/Due Soon count all cards, not the filtered set');
}

// --- filters ----------------------------------------------------------------
$filterCases = array(
    'search'         => array('search' => 'Warehouse'),
    'status'         => array('status' => 'active'),
    'priority'       => array('priority' => 'high'),
    'health'         => array('health' => 'healthy'),
    'owner'          => array('owner_user_id' => 177),
    'preset/template'=> array('template_key' => 'internal_company'),
);
foreach ($filterCases as $label => $qs) {
    $r = e2e_http('projects/data?' . http_build_query($qs), $admin);
    $rows = $r['json']['data']['projects'] ?? array();
    $key = array_key_first($qs);
    $val = $qs[$key];
    $honoured = true;
    foreach ($rows as $row) {
        if ($key === 'search') {
            $hay = strtolower(($row['title'] ?? '') . ' ' . ($row['project_code'] ?? '') . ' ' . ($row['owner_name'] ?? '') . ' ' . ($row['summary'] ?? ''));
            if (strpos($hay, strtolower((string) $val)) === false) {
                $honoured = false;
            }
        } elseif ($key === 'template_key') {
            if ((string) $row['template_key'] !== (string) $val) {
                $honoured = false;
            }
        } elseif ((string) $row[$key === 'owner_user_id' ? 'owner_user_id' : $key] !== (string) $val) {
            $honoured = false;
        }
    }
    e2e_check('HOME-06', "filter honoured server-side: $label", e2e_ok($r) && $honoured, 'rows=' . count($rows));
}

$reset = e2e_http('projects/data', $admin);
e2e_check('HOME-07', 'reset (no filters) returns the full portfolio again',
    count($reset['json']['data']['projects'] ?? array()) === $kpiTotal, 'rows=' . count($reset['json']['data']['projects'] ?? array()));

// --- home controls present in markup ---------------------------------------
$homeControls = array(
    'New Project'      => 'data-pm-action="open-new-project"',
    'Project Presets'  => 'data-pm-action="open-template-preview"',
    'Cards/Table'      => 'data-pm-local-tabs="project-view"',
    'Saved views'      => 'data-pm-saved-views="projects"',
    'Reset'            => 'data-pm-filter-reset="projects"',
    'Search filter'    => 'data-pm-local-filter="project-text"',
    'Status filter'    => 'data-pm-local-filter="project-status"',
    'Owner filter'     => 'data-pm-local-filter="project-owner"',
    'Priority filter'  => 'data-pm-local-filter="project-priority"',
    'Health filter'    => 'data-pm-local-filter="project-health"',
    'Preset filter'    => 'data-pm-local-filter="project-template"',
);
foreach ($homeControls as $label => $needle) {
    e2e_check('HOME-08', "control present: $label", strpos($shell['body'], $needle) !== false);
}

$sv = e2e_http('saved-views?scope=projects', $admin);
e2e_check('HOME-09', 'saved views endpoint answers', $sv['status'] === 200, e2e_peek($sv));

$presets = e2e_http('lookups', $admin);
$presetList = $presets['json']['data']['presets'] ?? array();
e2e_check('HOME-10', 'Project Presets catalogue is populated', count($presetList) > 0, 'presets=' . count($presetList));

// --- deep link / refresh persistence ---------------------------------------
$deep = e2e_http('projects/view/1', $admin);
e2e_check('HOME-11', 'deep link projects/view/1 renders the workspace', $deep['status'] === 200 && stripos($deep['body'], 'project') !== false, e2e_peek($deep, 20));
$deep2 = e2e_http('projects/view/1', $admin);
e2e_check('HOME-12', 'deep link is stable on refresh', $deep2['status'] === $deep['status'], 'status=' . $deep2['status']);
$deepBad = e2e_http('projects/view/999999', $admin);
e2e_check('HOME-13', 'unknown project id does not leak or 500', in_array($deepBad['status'], array(200, 302, 404), true) && stripos($deepBad['body'], 'fatal error') === false, 'status=' . $deepBad['status']);

// =============================================================================
e2e_section('2. CREATE PROJECT');
// =============================================================================

$code = 'PMSTEST-E2E-' . substr($prefix, -14);
$title = $prefix;
$startDate = $today->format('Y-m-d');
$dueDate = $today->modify('+45 days')->format('Y-m-d');

// --- controlled validation failure first, to prove no orphan is left --------
$before = array(
    'projects'  => (int) e2e_scalar('pm', 'SELECT COUNT(*) c FROM pm_projects'),
    'config'    => (int) e2e_scalar('pm', 'SELECT COUNT(*) c FROM pm_project_configurations'),
    'members'   => (int) e2e_scalar('pm', 'SELECT COUNT(*) c FROM pm_project_members'),
);

$badCases = array(
    'missing title'        => array('project_code' => $code . '-BAD', 'owner_user_id' => 177),
    'due before start'     => array('title' => $prefix . '-BAD', 'project_code' => $code . '-BAD2', 'owner_user_id' => 177,
                                    'start_date' => $today->format('Y-m-d'), 'due_date' => $today->modify('-5 days')->format('Y-m-d')),
    'illegal project code' => array('title' => $prefix . '-BAD3', 'project_code' => 'bad code!!', 'owner_user_id' => 177),
    'non-member owner'     => array('title' => $prefix . '-BAD4', 'project_code' => $code . '-BAD4', 'owner_user_id' => 999999),
    'disabled preset'      => array('title' => $prefix . '-BAD5', 'project_code' => $code . '-BAD5', 'owner_user_id' => 177, 'template_key' => 'not_a_preset'),
);
foreach ($badCases as $label => $payload) {
    $r = e2e_http('projects/store', $admin, 'POST', $payload);
    e2e_check('CREATE-01', "validation rejects: $label", e2e_denied($r) && !e2e_ok($r), e2e_peek($r, 52));
}

$after = array(
    'projects'  => (int) e2e_scalar('pm', 'SELECT COUNT(*) c FROM pm_projects'),
    'config'    => (int) e2e_scalar('pm', 'SELECT COUNT(*) c FROM pm_project_configurations'),
    'members'   => (int) e2e_scalar('pm', 'SELECT COUNT(*) c FROM pm_project_members'),
);
e2e_check('CREATE-02', 'no orphan project/config/member left by failed creates',
    $before === $after, 'before=' . json_encode($before) . ' after=' . json_encode($after));

// --- the real create --------------------------------------------------------
$payload = array(
    'title'          => $title,
    'project_code'   => $code,
    'summary'        => 'Temporary end-to-end acceptance project. Safe to delete.',
    'template_key'   => 'internal_company',
    'owner_user_id'  => 177,
    'status'         => 'active',
    'health'         => 'healthy',
    'priority'       => 'high',
    'start_date'     => $startDate,
    'due_date'       => $dueDate,
    'progress'       => 0,
);
$r = e2e_http('projects/store', $admin, 'POST', $payload);
e2e_check('CREATE-03', 'project created through the real API', e2e_ok($r), e2e_peek($r, 40));

$row = e2e_one('pm', 'SELECT * FROM pm_projects WHERE project_code=?', array($code));
$projectId = (int) ($row['id'] ?? 0);
e2e_check('CREATE-04', 'project row exists in pm_projects', $projectId > 0, "id=$projectId");
if ($projectId <= 0) {
    e2e_drop_sessions();
    exit(e2e_summary('PROJECTS E2E 1-4'));
}
e2e_track('pm_projects', $projectId);
e2e_note('project_id', $projectId);
e2e_note('project_code', $code);
e2e_note('project_title', $title);

// --- every submitted field must be exactly what was persisted ---------------
$expect = array(
    'project_code' => $code,
    'title'        => $title,
    'summary'      => 'Temporary end-to-end acceptance project. Safe to delete.',
    'template_key' => 'internal_company',
    'status'       => 'active',
    'health'       => 'healthy',
    'priority'     => 'high',
    'owner_user_id'=> '177',
    'start_date'   => $startDate,
    'due_date'     => $dueDate,
    'progress'     => '0',
    'brand_id'     => '1',
);
foreach ($expect as $field => $want) {
    $got = (string) ($row[$field] ?? '');
    e2e_check('CREATE-05', "persisted $field", $got === (string) $want, "want=$want got=$got");
}
e2e_check('CREATE-06', 'owner_name denormalised from ERP identity', trim((string) $row['owner_name']) !== '', 'owner_name=' . $row['owner_name']);
e2e_check('CREATE-07', 'created_by recorded', (int) $row['created_by_id'] === 177, 'created_by=' . $row['created_by_id']);

// --- configuration snapshot + owner membership ------------------------------
$cfg = e2e_one('pm', 'SELECT * FROM pm_project_configurations WHERE project_id=?', array($projectId));
e2e_check('CREATE-08', 'configuration snapshot row created', !empty($cfg), 'cfg_id=' . ($cfg['id'] ?? '-'));
if (!empty($cfg)) {
    e2e_track('pm_project_configurations', $cfg['id']);
    e2e_check('CREATE-09', 'configuration inherits the chosen preset', (string) ($cfg['source_preset_key'] ?? '') === 'internal_company', 'preset=' . ($cfg['source_preset_key'] ?? ''));
}

$owner = e2e_one('pm', "SELECT * FROM pm_project_members WHERE project_id=? AND user_id=177", array($projectId));
e2e_check('CREATE-10', 'creator/owner auto-added as project member', !empty($owner), 'member_id=' . ($owner['id'] ?? '-'));
if (!empty($owner)) {
    e2e_track('pm_project_members', $owner['id']);
    e2e_check('CREATE-11', 'owner gets the Project Owner role', (string) ($owner['role_name'] ?? '') === 'Project Owner', 'role=' . ($owner['role_name'] ?? ''));
    e2e_check('CREATE-12', 'owner has full access level', (string) ($owner['access_level'] ?? '') === 'full', 'access=' . ($owner['access_level'] ?? ''));
    e2e_check('CREATE-13', 'owner allocation defaults to 100%', (int) ($owner['allocation_percent'] ?? -1) === 100, 'alloc=' . ($owner['allocation_percent'] ?? '-'));
    e2e_check('CREATE-14', 'owner membership links a project_role_id', (int) ($owner['project_role_id'] ?? 0) > 0, 'role_id=' . ($owner['project_role_id'] ?? 0));
}

// --- duplicate code rejected ------------------------------------------------
$dup = e2e_http('projects/store', $admin, 'POST', $payload);
e2e_check('CREATE-15', 'duplicate project code rejected', e2e_denied($dup) && !e2e_ok($dup), e2e_peek($dup, 46));
e2e_check('CREATE-16', 'duplicate attempt created no second row',
    (int) e2e_scalar('pm', 'SELECT COUNT(*) c FROM pm_projects WHERE project_code=?', array($code)) === 1);

// --- visibility -------------------------------------------------------------
$list2 = e2e_http('projects/data', $admin);
$ids = array_map(fn($p) => (int) $p['id'], $list2['json']['data']['projects'] ?? array());
e2e_check('CREATE-17', 'new project appears on Projects home', in_array($projectId, $ids, true), 'ids=' . implode(',', $ids));

$ws = e2e_http('projects/view/' . $projectId, $admin);
e2e_check('CREATE-18', 'Project Workspace opens immediately', $ws['status'] === 200, e2e_peek($ws, 20));

$detail = e2e_http('projects/' . $projectId, $admin);
e2e_check('CREATE-19', 'project detail API returns the new project', e2e_ok($detail) && (int) ($detail['json']['data']['project']['id'] ?? 0) === $projectId, e2e_peek($detail, 30));

// Reload must show exactly the saved values.
$dp = $detail['json']['data']['project'] ?? array();
$reloadOk = (string) ($dp['title'] ?? '') === $title
    && (string) ($dp['project_code'] ?? '') === $code
    && (string) ($dp['priority'] ?? '') === 'high'
    && substr((string) ($dp['due_date'] ?? ''), 0, 10) === $dueDate;
e2e_check('CREATE-20', 'reload shows exactly the saved values', $reloadOk,
    'title/code/priority/due = ' . ($dp['title'] ?? '?') . '|' . ($dp['project_code'] ?? '?') . '|' . ($dp['priority'] ?? '?') . '|' . substr((string) ($dp['due_date'] ?? '?'), 0, 10));

// =============================================================================
e2e_section('3. EDIT PROJECT');
// =============================================================================

$newTitle = $title . ' (edited)';
$newDue = $today->modify('+60 days')->format('Y-m-d');
$edit = array(
    'title'      => $newTitle,
    'summary'    => 'Edited summary for acceptance verification.',
    'priority'   => 'critical',
    'health'     => 'watch',
    'status'     => 'active',
    'start_date' => $startDate,
    'due_date'   => $newDue,
);
$r = e2e_http('projects/update/' . $projectId, $admin, 'POST', $edit);
e2e_check('EDIT-01', 'edit saved through the real API', e2e_ok($r), e2e_peek($r, 40));

$row2 = e2e_one('pm', 'SELECT * FROM pm_projects WHERE id=?', array($projectId));
foreach (array('title' => $newTitle, 'priority' => 'critical', 'health' => 'watch', 'due_date' => $newDue,
               'summary' => 'Edited summary for acceptance verification.') as $f => $want) {
    e2e_check('EDIT-02', "edit persisted $f", (string) $row2[$f] === (string) $want, 'got=' . substr((string) $row2[$f], 0, 40));
}
e2e_check('EDIT-03', 'unedited fields are not clobbered', (string) $row2['project_code'] === $code && (string) $row2['template_key'] === 'internal_company',
    'code=' . $row2['project_code'] . ' template=' . $row2['template_key']);
e2e_check('EDIT-04', 'updated_at advanced', !empty($row2['updated_at']) && $row2['updated_at'] !== $row['updated_at'], 'updated_at=' . $row2['updated_at']);

// --- reload reflects the edit (no stale read model) -------------------------
$detail2 = e2e_http('projects/' . $projectId, $admin);
e2e_check('EDIT-05', 'reload reflects the edit without stale values',
    (string) ($detail2['json']['data']['project']['title'] ?? '') === $newTitle, 'title=' . ($detail2['json']['data']['project']['title'] ?? '?'));

// --- invalid edits rejected, and reject without corrupting the row ----------
$invalidEdits = array(
    'due before start'   => array('start_date' => $newDue, 'due_date' => $startDate),
    'empty title'        => array('title' => ''),
    'over-long title'    => array('title' => str_repeat('X', 200)),
    'invalid priority'   => array('priority' => 'not_a_priority'),
    'invalid health'     => array('health' => 'not_a_health'),
    'invalid status'     => array('status' => 'not_a_status'),
);
foreach ($invalidEdits as $label => $bad) {
    $r = e2e_http('projects/update/' . $projectId, $admin, 'POST', $bad);
    e2e_check('EDIT-06', "invalid edit rejected: $label", e2e_denied($r) && !e2e_ok($r), e2e_peek($r, 46));
}
$row3 = e2e_one('pm', 'SELECT * FROM pm_projects WHERE id=?', array($projectId));
e2e_check('EDIT-07', 'rejected edits left the row unchanged',
    (string) $row3['title'] === $newTitle && (string) $row3['priority'] === 'critical' && (string) $row3['due_date'] === $newDue,
    'title=' . substr($row3['title'], -12) . ' priority=' . $row3['priority']);

// --- forged id ---------------------------------------------------------------
$forge = e2e_http('projects/update/999999', $admin, 'POST', array('title' => 'should not exist'));
e2e_check('EDIT-08', 'update against an unknown project id refused', e2e_denied($forge) && !e2e_ok($forge), e2e_peek($forge, 40));

// =============================================================================
e2e_section('4. PROJECT OVERVIEW');
// =============================================================================

$d = e2e_http('projects/' . $projectId, $admin);
e2e_check('OVR-01', 'overview payload loads for a brand-new project', e2e_ok($d), e2e_peek($d, 30));
$data = $d['json']['data'] ?? array();

foreach (array('project', 'configuration', 'plan', 'members', 'work_items', 'milestones', 'meetings', 'documents', 'activity', 'timesheet_summary', 'permissions', 'project_statuses') as $sectionKey) {
    e2e_check('OVR-02', "detail payload exposes: $sectionKey", array_key_exists($sectionKey, $data));
}

$p = $data['project'] ?? array();
e2e_check('OVR-03', 'progress is 0 on an empty project', (int) ($p['progress'] ?? -1) === 0, 'progress=' . ($p['progress'] ?? '-'));
e2e_check('OVR-04', 'work/milestone/meeting/document counts start at zero',
    (int) ($p['work_count'] ?? -1) === 0 && (int) ($p['milestone_count'] ?? -1) === 0 && (int) ($p['meeting_count'] ?? -1) === 0 && (int) ($p['document_count'] ?? -1) === 0,
    sprintf('work=%s ms=%s meet=%s docs=%s', $p['work_count'] ?? '-', $p['milestone_count'] ?? '-', $p['meeting_count'] ?? '-', $p['document_count'] ?? '-'));
e2e_check('OVR-05', 'member count reflects the single owner', (int) ($p['member_count'] ?? -1) === 1, 'members=' . ($p['member_count'] ?? '-'));
e2e_check('OVR-06', 'empty project reports no next milestone', trim((string) ($p['next_milestone'] ?? '')) === '', 'next=' . ($p['next_milestone'] ?? ''));

// Creation must be journalled.
$act = e2e_rows('pm', 'SELECT * FROM pm_activity_logs WHERE project_id=? ORDER BY id', array($projectId));
e2e_check('OVR-07', 'project creation recorded in the activity log', count($act) > 0, 'rows=' . count($act));
foreach ($act as $a) {
    e2e_track('pm_activity_logs', $a['id']);
}

e2e_drop_sessions();
exit(e2e_summary('PROJECTS E2E 1-4 home/create/edit/overview'));
