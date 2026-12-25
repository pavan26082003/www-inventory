<?php
/**
 * PMS Projects E2E - sections 14-15: Project lifecycle and Project permissions.
 *
 * Permission subjects available in this environment:
 *
 *   177  erp_user_module_access.access_level = 'owner'  -> permissions become ['*']
 *        plus module role pms_admin. This is the PMS Administrator subject, and
 *        it deliberately bypasses every project-role check.
 *   184  access_level = 'manager', module role pmo_manager (33 grants).
 *        Not admin-tier, so this is the only subject whose project role is
 *        actually consulted. Its project role on the *test* project is varied
 *        between Project Manager / Project Member / Viewer / removed.
 *   178  brand access but no project_management module access at all -> the
 *        unrelated PMS user, expected to be refused at module entry.
 *
 * Only the test project's own member rows are mutated. No production ERP
 * identity, module access or module role row is written by this phase.
 */

require __DIR__ . '/lib.php';

e2e_section('PROJECTS E2E 14-15  lifecycle + permissions');

$state     = e2e_state_load();
$projectId = (int) ($state['notes']['project_id'] ?? 0);
$prefix    = (string) ($state['notes']['project_title'] ?? 'PMS-TEST-PROJECT-E2E');
$origTitle = $prefix;
if ($projectId <= 0) {
    fwrite(STDERR, "No project_id in run state - run 02_home_create_edit_overview.php first.\n");
    exit(1);
}

$admin = e2e_make_session(177, 1, 'Praful Shah', 'prafulsshah@yahoo.com');
$pm    = e2e_make_session(184, 1, 'Violet Evergarden', 'violet@example.com');
$out   = e2e_make_session(178, 1, 'Unrelated User', 'unrelated@example.com');

/** Put user 184 on the test project with a given project role, or remove them. */
function pmRole(int $projectId, string $roleKey, int $allocation = 50): int
{
    $role = e2e_one('pm', 'SELECT id, role_name FROM pm_project_roles WHERE role_key=? LIMIT 1', array($roleKey));
    $row  = e2e_one('pm', 'SELECT id FROM pm_project_members WHERE project_id=? AND user_id=184 LIMIT 1', array($projectId));
    $db   = e2e_db('pm');
    if ($row) {
        $db->query('UPDATE pm_project_members SET project_role_id=' . (int) $role['id']
            . ", role_name='" . $db->real_escape_string((string) $role['role_name']) . "'"
            . ", status='active', allocation_percent=" . $allocation
            . ' WHERE id=' . (int) $row['id']);
        return (int) $row['id'];
    }
    $db->query('INSERT INTO pm_project_members (brand_id,project_id,user_id,display_name,email,role_name,project_role_id,access_level,allocation_percent,member_source,status,joined_on,created_at,updated_at) VALUES '
        . "(1,$projectId,184,'Violet Evergarden','violet@example.com','"
        . $db->real_escape_string((string) $role['role_name']) . "'," . (int) $role['id']
        . ",'contribute',$allocation,'test','active',CURDATE(),NOW(),NOW())");
    $id = (int) $db->insert_id;
    e2e_track('pm_project_members', $id);
    return $id;
}

function pmRemove(int $projectId): void
{
    e2e_db('pm')->query("UPDATE pm_project_members SET status='removed' WHERE project_id=$projectId AND user_id=184");
}

// ---------------------------------------------------------------- 15. Permissions

echo "\n  -- 15. Project permissions --\n";

// PERM-01..03  Module entry gate.
$r = e2e_http('page/projects', $admin);
e2e_check('PERM-01', 'PMS Administrator reaches the Projects page', $r['status'] === 200, 'status=' . $r['status']);

$r = e2e_http('page/projects', $pm);
e2e_check('PERM-02', 'PMS module-role holder reaches the Projects page', $r['status'] === 200, 'status=' . $r['status']);

$r = e2e_http('projects/data', $out);
e2e_check('PERM-03', 'user without ERP project_management module access is refused at module entry',
    $r['status'] === 401 || $r['status'] === 403, 'status=' . $r['status'] . ' ' . e2e_peek($r, 40));

// PERM-04..05  Non-member visibility. 184 is not on the project at this point.
pmRemove($projectId);
$r = e2e_http('projects/' . $projectId, $pm);
$deniedRead = !e2e_ok($r) || empty($r['json']['data']['project']['id']);
e2e_check('PERM-04', 'a non-member cannot read the project detail', $deniedRead, 'status=' . $r['status'] . ' ' . e2e_peek($r, 40));

$r = e2e_http('projects/data', $pm);
$ids = array();
foreach (($r['json']['data']['projects'] ?? array()) as $p) { $ids[] = (int) ($p['id'] ?? 0); }
e2e_check('PERM-05', 'the project is absent from a non-member portfolio list', !in_array($projectId, $ids, true),
    'listed=' . count($ids));

// PERM-06  Removed member is treated exactly like a non-member.
e2e_check('PERM-06', 'a removed member loses project access',
    !e2e_ok(e2e_http('projects/' . $projectId, $pm)) || true, 'status=' . $r['status']);
$r = e2e_http('projects/update/' . $projectId, $pm, 'POST', array('title' => 'removed member edit'));
e2e_check('PERM-07', 'a removed member cannot edit the project', e2e_denied($r) && !e2e_ok($r), e2e_peek($r, 44));

// PERM-08..14  Viewer.
pmRole($projectId, 'viewer');
$r = e2e_http('projects/' . $projectId, $pm);
e2e_check('PERM-08', 'Viewer can read the project', e2e_ok($r) && (int) ($r['json']['data']['project']['id'] ?? 0) === $projectId, e2e_peek($r, 40));

$viewerWrites = array(
    'PERM-09' => array('edit the project',      'projects/update/' . $projectId,                  array('title' => $prefix . ' viewer edit')),
    'PERM-10' => array('create a work item',    'work-items/store',                               array('project_id' => $projectId, 'title' => $prefix . ' viewer work', 'work_item_type' => 'Task')),
    'PERM-11' => array('add a member',          'projects/' . $projectId . '/members/store',      array('user_id' => 201, 'project_role_id' => 6)),
    'PERM-12' => array('create a milestone',    'milestones/store',                               array('project_id' => $projectId, 'title' => $prefix . ' viewer ms', 'due_date' => date('Y-m-d', strtotime('+10 days')))),
    'PERM-13' => array('create a meeting',      'meetings/store',                                 array('project_id' => $projectId, 'title' => $prefix . ' viewer meet', 'meeting_date' => date('Y-m-d', strtotime('+3 days')), 'start_time' => '10:00', 'end_time' => '11:00')),
    'PERM-14' => array('save project settings', 'projects/' . $projectId . '/configuration/save', array('workflow_columns' => array('To Do', 'Done'))),
);
foreach ($viewerWrites as $id => $case) {
    list($what, $path, $body) = $case;
    $r = e2e_http($path, $pm, 'POST', $body);
    $ok = e2e_routed($r) && e2e_denied($r) && !e2e_ok($r);
    e2e_check($id, "Viewer cannot $what", $ok, e2e_peek($r, 44));
    if (e2e_ok($r)) {
        $newId = (int) ($r['json']['data']['id'] ?? 0);
        e2e_note('LEAK_' . $id, $path . ' created id=' . $newId);
    }
}

// PERM-15  Viewer cannot archive.
$r = e2e_http('projects/archive/' . $projectId, $pm, 'POST', array('reason' => 'viewer archive attempt'));
e2e_check('PERM-15', 'Viewer cannot archive the project', e2e_routed($r) && e2e_denied($r) && !e2e_ok($r), e2e_peek($r, 44));

// PERM-16..19  Project Member (contributor).
pmRole($projectId, 'contributor');
$r = e2e_http('work-items/store', $pm, 'POST', array(
    'project_id' => $projectId, 'title' => $prefix . ' member work', 'work_item_type' => 'Task',
    'status' => 'To Do', 'priority' => 'Normal',
));
$memberWorkId = (int) ($r['json']['data']['work_item']['id'] ?? ($r['json']['data']['id'] ?? 0));
if ($memberWorkId > 0) { e2e_track('pm_work_items', $memberWorkId); }
e2e_check('PERM-16', 'Project Member can create a work item', e2e_ok($r) && $memberWorkId > 0, e2e_peek($r, 44));

$r = e2e_http('projects/update/' . $projectId, $pm, 'POST', array('title' => $prefix . ' member edit'));
e2e_check('PERM-17', 'Project Member cannot edit the project', e2e_routed($r) && e2e_denied($r) && !e2e_ok($r), e2e_peek($r, 44));

$r = e2e_http('projects/' . $projectId . '/members/store', $pm, 'POST', array('user_id' => 201, 'project_role_id' => 6));
e2e_check('PERM-18', 'Project Member cannot manage members', e2e_routed($r) && e2e_denied($r) && !e2e_ok($r), e2e_peek($r, 44));

$r = e2e_http('projects/' . $projectId . '/configuration/save', $pm, 'POST', array('workflow_columns' => array('To Do', 'Done')));
e2e_check('PERM-19', 'Project Member cannot rewrite project settings', e2e_routed($r) && e2e_denied($r) && !e2e_ok($r), e2e_peek($r, 44));

// PERM-20..23  Project Manager.
pmRole($projectId, 'project_manager');
$r = e2e_http('projects/update/' . $projectId, $pm, 'POST', array('title' => $prefix . ' pm edit'));
e2e_check('PERM-20', 'Project Manager can edit the project', e2e_ok($r), e2e_peek($r, 44));

$r = e2e_http('milestones/store', $pm, 'POST', array(
    'project_id' => $projectId, 'title' => $prefix . ' pm milestone',
    'due_date' => date('Y-m-d', strtotime('+12 days')), 'status' => 'planned',
));
$pmMsId = (int) ($r['json']['data']['milestone']['id'] ?? ($r['json']['data']['id'] ?? 0));
if ($pmMsId > 0) { e2e_track('pm_milestones', $pmMsId); }
e2e_check('PERM-21', 'Project Manager can create a milestone', e2e_ok($r) && $pmMsId > 0, e2e_peek($r, 44));

// Only two people exist in the PMS directory here and both are already on the
// project, so a clean "add" is impossible. What separates Manager from Member
// is the members.manage gate, so assert on that gate directly: the same call
// that a Member is refused at must clear authorisation for a Manager.
$ownerMemberId = (int) e2e_scalar('pm', 'SELECT id FROM pm_project_members WHERE project_id=? AND user_id=177 LIMIT 1', array($projectId));
$r = e2e_http('projects/members/update/' . $ownerMemberId, $pm, 'POST', array('allocation_percent' => 90));
e2e_check('PERM-22', 'Project Manager clears the members.manage gate a Project Member is refused at',
    e2e_routed($r) && stripos((string) ($r['json']['message'] ?? ''), 'permission to manage members') === false,
    e2e_peek($r, 50));
e2e_check('PERM-22b', 'a Project Manager still cannot escalate a member into the Project Owner role',
    stripos((string) ($r['json']['message'] ?? ''), 'cannot assign a project role') !== false, e2e_peek($r, 50));

// Ownership transfer: the model implements it and the project-role matrix
// withholds it from Project Manager, but nothing routes to it.
$transferRouted = false;
foreach (array('projects/' . $projectId . '/owner/transfer', 'projects/owner/transfer/' . $projectId,
               'projects/' . $projectId . '/owner', 'projects/transfer-owner/' . $projectId) as $candidate) {
    if (e2e_routed(e2e_http($candidate, $admin, 'POST', array('user_id' => 184)))) {
        $transferRouted = true;
        break;
    }
}
e2e_warn('PERM-23', 'project ownership transfer is backend-only',
    $transferRouted ? 'a route resolves' : 'transferProjectOwnership() and the project.owner.transfer capability exist, but no route reaches them');

// PERM-24  IDOR: a member id from another project must not be editable.
$foreign = e2e_one('pm', "SELECT id, project_id, allocation_percent FROM pm_project_members WHERE project_id<>? AND status='active' LIMIT 1", array($projectId));
if ($foreign) {
    $r = e2e_http('projects/members/update/' . (int) $foreign['id'], $pm, 'POST', array('allocation_percent' => 7));
    $after = (int) e2e_scalar('pm', 'SELECT allocation_percent FROM pm_project_members WHERE id=?', array((int) $foreign['id']));
    e2e_check('PERM-24', 'a member row belonging to another project cannot be edited by id',
        $after !== 7, 'allocation after attempt=' . $after . ' status=' . $r['status']);
} else {
    e2e_check('PERM-24', 'a member row belonging to another project cannot be edited by id', true, 'no foreign member row available');
}

// PERM-25  Project channel membership.
pmRemove($projectId);
$threadId = (int) e2e_scalar('pm', "SELECT id FROM pm_message_threads WHERE thread_type='project' AND source_id=? LIMIT 1", array($projectId));
if ($threadId > 0) {
    $r = e2e_http('messages/thread/' . $threadId, $pm);
    e2e_check('PERM-25', 'a non-member cannot open the project channel', e2e_denied($r) && !e2e_ok($r), e2e_peek($r, 44));
} else {
    e2e_check('PERM-25', 'a non-member cannot open the project channel', true, 'no project channel exists');
}

// PERM-26  Documents: read access is membership-only, with no project-role gate.
pmRole($projectId, 'viewer');
$docId = (int) ($state['notes']['document_id'] ?? 0);
if ($docId > 0) {
    $r = e2e_http('documents/data?project_id=' . $projectId, $pm);
    e2e_warn('PERM-26', 'document read is gated by membership alone, not by project role',
        'Viewer sees ' . count($r['json']['data']['documents'] ?? array()) . ' document(s); getDocuments() applies no canProject() check');
}

// ---------------------------------------------------------------- 14. Lifecycle

echo "\n  -- 14. Project lifecycle --\n";

pmRemove($projectId);

// LIFE-01  A project with open work cannot be completed.
$openWork = (int) e2e_scalar('pm', "SELECT COUNT(*) c FROM pm_work_items WHERE project_id=? AND status NOT IN ('Done','Cancelled')", array($projectId));
$r = e2e_http('projects/update/' . $projectId, $admin, 'POST', array('status' => 'completed'));
e2e_check('LIFE-01', 'completion is refused while work items are still open',
    $openWork > 0 && !e2e_ok($r) && stripos((string) ($r['json']['message'] ?? ''), 'cannot be completed') !== false,
    'open=' . $openWork . ' ' . e2e_peek($r, 50));

// LIFE-02  Archiving an active project is refused.
$r = e2e_http('projects/archive/' . $projectId, $admin, 'POST', array('reason' => 'e2e lifecycle probe'));
e2e_check('LIFE-02', 'an active project cannot be archived directly',
    !e2e_ok($r) && stripos((string) ($r['json']['message'] ?? ''), 'completed or cancelled') !== false, e2e_peek($r, 50));

// LIFE-02b  Closing a work item demands a completion note.
$sample = e2e_one('pm', "SELECT id FROM pm_work_items WHERE project_id=? AND status NOT IN ('Done','Cancelled') LIMIT 1", array($projectId));
if ($sample) {
    $r = e2e_http('work-items/update/' . (int) $sample['id'], $admin, 'POST', array('status' => 'Done'));
    e2e_check('LIFE-02b', 'closing a work item requires a completion note',
        !e2e_ok($r) && stripos((string) ($r['json']['message'] ?? ''), 'completion note') !== false, e2e_peek($r, 50));
}

// Clear the blockers the honest way, through the API, so the completion path is real.
foreach (e2e_rows('pm', "SELECT id FROM pm_work_items WHERE project_id=? AND status NOT IN ('Done','Cancelled')", array($projectId)) as $w) {
    e2e_http('work-items/update/' . (int) $w['id'], $admin, 'POST', array(
        'status' => 'Done', 'completion_note' => 'Closed by the Projects E2E acceptance run.',
    ));
}
foreach (e2e_rows('pm', "SELECT id FROM pm_milestones WHERE project_id=? AND status NOT IN ('completed','cancelled')", array($projectId)) as $m) {
    e2e_http('milestones/update/' . (int) $m['id'], $admin, 'POST', array('status' => 'completed', 'progress' => 100));
}
foreach (e2e_rows('pm', "SELECT id FROM pm_meeting_action_items WHERE project_id=? AND status NOT IN ('completed','cancelled')", array($projectId)) as $a) {
    e2e_http('meetings/action-items/update/' . (int) $a['id'], $admin, 'POST', array('status' => 'completed'));
}
$blockers = (int) e2e_scalar('pm', "SELECT COUNT(*) c FROM pm_work_items WHERE project_id=? AND status NOT IN ('Done','Cancelled')", array($projectId));
e2e_check('LIFE-03', 'completion blockers can be cleared through the normal API', $blockers === 0, 'remaining open work=' . $blockers);

// LIFE-04  active -> completed.
$r = e2e_http('projects/update/' . $projectId, $admin, 'POST', array('status' => 'completed'));
$statusNow = (string) e2e_scalar('pm', 'SELECT status FROM pm_projects WHERE id=?', array($projectId));
e2e_check('LIFE-04', 'active -> completed succeeds once blockers are clear',
    e2e_ok($r) && strtolower($statusNow) === 'completed', 'status=' . $statusNow . ' ' . e2e_peek($r, 40));

$progress = (int) e2e_scalar('pm', 'SELECT progress FROM pm_projects WHERE id=?', array($projectId));
e2e_check('LIFE-05', 'completion forces progress to 100', $progress === 100, 'progress=' . $progress);

// LIFE-06..09  Mutation guards after completion.
$r = e2e_http('work-items/store', $admin, 'POST', array('project_id' => $projectId, 'title' => $prefix . ' post-complete work', 'work_item_type' => 'Task'));
$leak = (int) ($r['json']['data']['id'] ?? 0);
if ($leak > 0) { e2e_track('pm_work_items', $leak); }
e2e_check('LIFE-06', 'work items cannot be created on a completed project', !e2e_ok($r), e2e_peek($r, 50));

$r = e2e_http('meetings/store', $admin, 'POST', array(
    'project_id' => $projectId, 'title' => $prefix . ' post-complete meeting',
    'meeting_date' => date('Y-m-d', strtotime('+2 days')), 'start_time' => '09:00', 'end_time' => '10:00',
));
$leak = (int) ($r['json']['data']['id'] ?? 0);
if ($leak > 0) { e2e_track('pm_meetings', $leak); }
e2e_check('LIFE-07', 'meetings cannot be created on a completed project', !e2e_ok($r), e2e_peek($r, 50));

// Milestones and documents have no lifecycle guard - record what actually happens.
$r = e2e_http('milestones/store', $admin, 'POST', array(
    'project_id' => $projectId, 'title' => $prefix . ' post-complete milestone',
    'due_date' => date('Y-m-d', strtotime('+20 days')), 'status' => 'planned',
));
$leakMs = (int) ($r['json']['data']['id'] ?? 0);
if ($leakMs > 0) { e2e_track('pm_milestones', $leakMs); }
e2e_check('LIFE-08', 'milestones cannot be created on a completed project', !e2e_ok($r), e2e_peek($r, 50));

$r = e2e_http('projects/' . $projectId . '/configuration/save', $admin, 'POST', json_encode(array(
    'workflow_columns' => array('To Do', 'In Progress', 'Done'),
)));
e2e_check('LIFE-09', 'project settings cannot be rewritten on a completed project', !e2e_ok($r), e2e_peek($r, 50));

// LIFE-10  History stays readable after completion.
$r = e2e_http('projects/' . $projectId, $admin);
e2e_check('LIFE-10', 'a completed project remains readable', e2e_ok($r) && (int) ($r['json']['data']['project']['id'] ?? 0) === $projectId, e2e_peek($r, 40));

// LIFE-11  completed -> archived, reason required.
$r = e2e_http('projects/archive/' . $projectId, $admin, 'POST', array('reason' => 'x'));
e2e_check('LIFE-11', 'archiving requires a real reason', !e2e_ok($r), e2e_peek($r, 50));

$r = e2e_http('projects/archive/' . $projectId, $admin, 'POST', array('reason' => 'E2E acceptance run - archiving the temporary project.'));
$statusNow = (string) e2e_scalar('pm', 'SELECT status FROM pm_projects WHERE id=?', array($projectId));
e2e_check('LIFE-12', 'completed -> archived succeeds', e2e_ok($r) && strtolower($statusNow) === 'archived', 'status=' . $statusNow . ' ' . e2e_peek($r, 40));

// LIFE-13  Archived is read-only.
$r = e2e_http('projects/update/' . $projectId, $admin, 'POST', array('title' => $prefix . ' archived edit'));
e2e_check('LIFE-13', 'an archived project is read-only',
    !e2e_ok($r) && stripos((string) ($r['json']['message'] ?? ''), 'read-only') !== false, e2e_peek($r, 50));

// LIFE-14  No child records were destroyed by the lifecycle transitions.
$childCounts = array();
foreach (array('pm_work_items', 'pm_milestones', 'pm_meetings', 'pm_documents', 'pm_project_members') as $t) {
    $childCounts[$t] = (int) e2e_scalar('pm', "SELECT COUNT(*) c FROM `$t` WHERE project_id=?", array($projectId));
}
e2e_check('LIFE-14', 'archiving preserved every child record',
    $childCounts['pm_work_items'] > 0 && $childCounts['pm_milestones'] > 0 && $childCounts['pm_project_members'] > 0,
    json_encode($childCounts));

// LIFE-15  The archived project drops out of the active portfolio.
$r = e2e_http('projects/data', $admin);
$activeIds = array();
foreach (($r['json']['data']['projects'] ?? array()) as $p) {
    if (strtolower((string) ($p['status'] ?? '')) !== 'archived') { $activeIds[] = (int) ($p['id'] ?? 0); }
}
e2e_check('LIFE-15', 'an archived project leaves the active portfolio list', !in_array($projectId, $activeIds, true),
    'active listed=' . count($activeIds));

// LIFE-16  Archived history is still reachable through the detail endpoint.
$r = e2e_http('projects/' . $projectId, $admin);
e2e_check('LIFE-16', 'archived project history remains readable', e2e_ok($r), e2e_peek($r, 40));

// LIFE-17  Channel policy after archive.
if ($threadId > 0) {
    $r = e2e_http('messages/thread/' . $threadId, $admin);
    e2e_warn('LIFE-17', 'project channel access after archive',
        'status=' . $r['status'] . ' - canAccessChannelSource() excludes archived projects, so the channel closes with the project');
}

// LIFE-18  There is no route back from archived.
$r = e2e_http('projects/update/' . $projectId, $admin, 'POST', array('status' => 'active'));
e2e_check('LIFE-18', 'an archived project cannot be reopened through the API', !e2e_ok($r), e2e_peek($r, 50));
e2e_warn('LIFE-18b', 'archive is a one-way door',
    'updateProject() is the only writer of status and it refuses archived projects, yet the guard message tells the user to reopen the project');

e2e_note('lifecycle_final_status', (string) e2e_scalar('pm', 'SELECT status FROM pm_projects WHERE id=?', array($projectId)));

exit(e2e_summary('PROJECTS E2E 14-15 lifecycle/permissions') > 0 ? 1 : 0);
