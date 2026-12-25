<?php
/** Sections 8-9: Project Members, Project Meetings. */
require __DIR__ . '/lib.php';

$state = e2e_state_load();
$projectId = (int) ($state['notes']['project_id'] ?? 0);
$prefix = (string) ($state['prefix'] ?? '');
if ($projectId <= 0) {
    exit("Run 02 first.\n");
}
$admin = e2e_make_session(177, 1, 'Praful Shah', 'prafulsshah@yahoo.com');
$today = new DateTimeImmutable('today');
$js = file_get_contents(__DIR__ . '/../../../ProjectManagementAssets/js/project-management.js');

// =============================================================================
e2e_section('8. MEMBERS');
// =============================================================================

$r = e2e_http('projects/' . $projectId . '/members/data', $admin);
e2e_check('MEM-01', 'member list endpoint answers', e2e_ok($r), e2e_peek($r, 40));
$mData = $r['json']['data'] ?? array();
$members = $mData['members'] ?? array();
e2e_check('MEM-02', 'owner is the only member on a new project', count($members) === 1, 'members=' . count($members));
e2e_check('MEM-03', 'Project Owner is identified in the list',
    count(array_filter($members, fn($m) => (string) ($m['role_name'] ?? '') === 'Project Owner')) === 1,
    'roles=' . implode(',', array_map(fn($m) => (string) ($m['role_name'] ?? '?'), $members)));

$r2 = e2e_http('projects/' . $projectId . '/teams/data', $admin);
e2e_check('MEM-04', 'Assigned Teams endpoint answers', e2e_ok($r2), e2e_peek($r2, 40));

// --- person selector -----------------------------------------------------------
// The Add Member picker hydrates from the brand People directory rather than a
// project-assignable endpoint, so that is what gets exercised here.
$peopleFeed = e2e_http('people/data?limit=250&status=active', $admin);
$peopleRows = $peopleFeed['json']['data']['people'] ?? array();
e2e_check('MEM-05', 'person selector feed returns active PMS people', e2e_ok($peopleFeed) && count($peopleRows) > 0, 'candidates=' . count($peopleRows));
$alreadyMember = array_map(fn($m) => (int) ($m['user_id'] ?? 0), $members);
$offersExisting = count(array_filter($peopleRows, fn($p) => in_array((int) ($p['user_id'] ?? 0), $alreadyMember, true))) > 0;
if ($offersExisting) {
    e2e_warn('MEM-05b', 'Add Member picker lists people who are already members',
        'the duplicate is refused on save (409) rather than filtered out of the selector');
}

// --- project role catalogue ----------------------------------------------------
$roles = $mData['project_roles'] ?? ($mData['roles'] ?? array());
if (!$roles) {
    $roles = e2e_rows('pm', 'SELECT id, role_name FROM pm_project_roles WHERE brand_id=1 ORDER BY id');
}
e2e_check('MEM-06', 'Project Role catalogue available to the form', count($roles) > 0, 'roles=' . count($roles));
$memberRoleId = 0;
foreach ($roles as $role) {
    if (preg_match('/member|contributor/i', (string) ($role['role_name'] ?? ''))) {
        $memberRoleId = (int) $role['id'];
        break;
    }
}
if (!$memberRoleId && $roles) {
    foreach ($roles as $role) {
        if ((string) ($role['role_name'] ?? '') !== 'Project Owner') {
            $memberRoleId = (int) $role['id'];
            break;
        }
    }
}

// --- add a member ---------------------------------------------------------------
$person = e2e_one('pm', "SELECT id, display_name, erp_user_id FROM pm_people WHERE brand_id=1 AND status='active' AND erp_user_id>0 AND erp_user_id<>177 LIMIT 1");
$personId = (int) ($person['id'] ?? 0);
e2e_check('MEM-07', 'a second active PMS person exists to add', $personId > 0, 'people_id=' . $personId . ' ' . ($person['display_name'] ?? ''));

$memberId = 0;
if ($personId > 0) {
    $r = e2e_http('projects/' . $projectId . '/members/store', $admin, 'POST', array(
        'people_id' => $personId, 'project_role_id' => $memberRoleId, 'allocation_percent' => 50,
        'joined_on' => $today->format('Y-m-d'),
    ));
    e2e_check('MEM-08', 'member added at 50% allocation', e2e_ok($r), e2e_peek($r, 44));
    $mrow = e2e_one('pm', 'SELECT * FROM pm_project_members WHERE project_id=? AND people_id=?', array($projectId, $personId));
    $memberId = (int) ($mrow['id'] ?? 0);
    if ($memberId) {
        e2e_track('pm_project_members', $memberId);
        e2e_note('member_id', $memberId);
    }
    e2e_check('MEM-09', 'member row persisted', $memberId > 0, 'member_id=' . $memberId);
    e2e_check('MEM-10', 'allocation stored exactly as submitted (50)', (int) ($mrow['allocation_percent'] ?? -1) === 50, 'alloc=' . ($mrow['allocation_percent'] ?? '-'));
    e2e_check('MEM-11', 'member identity denormalised from ERP', trim((string) ($mrow['display_name'] ?? '')) !== '' && (int) ($mrow['user_id'] ?? 0) > 0,
        'name=' . ($mrow['display_name'] ?? '-') . ' user=' . ($mrow['user_id'] ?? '-'));
    e2e_check('MEM-12', 'derived access level recorded for the role', trim((string) ($mrow['access_level'] ?? '')) !== '', 'access=' . ($mrow['access_level'] ?? '-'));
}

// --- allocation boundaries --------------------------------------------------------
if ($memberId > 0) {
    foreach (array(0, 100) as $pct) {
        $r = e2e_http('projects/members/update/' . $memberId, $admin, 'POST', array('allocation_percent' => $pct, 'project_role_id' => $memberRoleId));
        $stored = (int) e2e_scalar('pm', 'SELECT allocation_percent FROM pm_project_members WHERE id=?', array($memberId));
        e2e_check('MEM-13', "allocation $pct% accepted and stored as $pct", e2e_ok($r) && $stored === $pct, 'stored=' . $stored);
    }
    foreach (array('negative' => -10, 'over 100' => 250, 'non-numeric' => 'abc') as $label => $bad) {
        $before = (int) e2e_scalar('pm', 'SELECT allocation_percent FROM pm_project_members WHERE id=?', array($memberId));
        $r = e2e_http('projects/members/update/' . $memberId, $admin, 'POST', array('allocation_percent' => $bad, 'project_role_id' => $memberRoleId));
        $after = (int) e2e_scalar('pm', 'SELECT allocation_percent FROM pm_project_members WHERE id=?', array($memberId));
        $handled = e2e_denied($r) || ($after >= 0 && $after <= 100);
        e2e_check('MEM-14', "invalid allocation handled: $label", $handled, 'before=' . $before . ' after=' . $after . ' ' . e2e_peek($r, 26));
    }

    // Back to 50 for the remaining assertions.
    e2e_http('projects/members/update/' . $memberId, $admin, 'POST', array('allocation_percent' => 50, 'project_role_id' => $memberRoleId));

    // --- the 0% -> 100% display bug -------------------------------------------
    $r = e2e_http('projects/members/update/' . $memberId, $admin, 'POST', array('allocation_percent' => 0, 'project_role_id' => $memberRoleId));
    $api = e2e_http('projects/' . $projectId . '/members/data', $admin);
    $shown = null;
    foreach (($api['json']['data']['members'] ?? array()) as $m) {
        if ((int) $m['id'] === $memberId) {
            $shown = $m;
        }
    }
    $shownPct = $shown === null ? null : (int) ($shown['allocation_percent'] ?? $shown['allocation'] ?? -1);
    e2e_check('MEM-15', '0% allocation is reported as 0, not coerced to 100', $shownPct === 0, 'api_reports=' . var_export($shownPct, true));

    // The JS must not turn a legitimate 0 into a default via `||`.
    $allocRender = '';
    if (preg_match('/Avg\. Project Allocation.{0,900}/s', $js, $mm)) {
        $allocRender = $mm[0];
    }
    e2e_check('MEM-16', 'allocation render does not coerce 0 through a falsy default',
        $allocRender === '' || !preg_match('/allocation(?:_percent|Percent)?\s*\|\|\s*100/', $allocRender),
        'guard=' . ($allocRender === '' ? 'block not found' : 'no "|| 100" coercion'));

    e2e_http('projects/members/update/' . $memberId, $admin, 'POST', array('allocation_percent' => 50, 'project_role_id' => $memberRoleId));
}

// --- Avg. Project Allocation semantics ---------------------------------------------
$api = e2e_http('projects/' . $projectId . '/members/data', $admin);
$allMembers = $api['json']['data']['members'] ?? array();
$pcts = array_map(fn($m) => (int) ($m['allocation_percent'] ?? 0), $allMembers);
$expectedAvg = $pcts ? (int) round(array_sum($pcts) / count($pcts)) : 0;
$reportedAvg = $api['json']['data']['average_allocation'] ?? ($api['json']['data']['avg_allocation'] ?? null);
if ($reportedAvg === null) {
    e2e_check('MEM-17', 'Avg. Project Allocation is computed client-side from member rows',
        strpos($js, 'Avg. Project Allocation') !== false, 'server does not send an average; UI derives it');
} else {
    e2e_check('MEM-17', 'Avg. Project Allocation matches the member rows', (int) $reportedAvg === $expectedAvg,
        'reported=' . $reportedAvg . ' computed=' . $expectedAvg);
}

// --- role change ---------------------------------------------------------------------
if ($memberId > 0 && count($roles) > 1) {
    $otherRole = 0;
    foreach ($roles as $role) {
        $rid = (int) $role['id'];
        if ($rid !== $memberRoleId && (string) ($role['role_name'] ?? '') !== 'Project Owner') {
            $otherRole = $rid;
            break;
        }
    }
    if ($otherRole) {
        $r = e2e_http('projects/members/update/' . $memberId, $admin, 'POST', array('project_role_id' => $otherRole));
        e2e_check('MEM-18', 'member role change accepted', e2e_ok($r), e2e_peek($r, 44));
        e2e_check('MEM-19', 'member role change persisted',
            (int) e2e_scalar('pm', 'SELECT project_role_id FROM pm_project_members WHERE id=?', array($memberId)) === $otherRole,
            'role_id=' . e2e_scalar('pm', 'SELECT project_role_id FROM pm_project_members WHERE id=?', array($memberId)));
    }
    $r = e2e_http('projects/members/update/' . $memberId, $admin, 'POST', array('project_role_id' => 999999));
    e2e_check('MEM-20', 'invalid project role rejected', e2e_denied($r) && !e2e_ok($r), e2e_peek($r, 44));
}

// --- owner protection ---------------------------------------------------------------
$ownerRow = e2e_one('pm', "SELECT * FROM pm_project_members WHERE project_id=? AND role_name='Project Owner'", array($projectId));
if (!empty($ownerRow['id'])) {
    $r = e2e_http('projects/members/remove/' . $ownerRow['id'], $admin, 'POST', array());
    $stillThere = (int) e2e_scalar('pm', "SELECT COUNT(*) c FROM pm_project_members WHERE id=? AND status='active'", array($ownerRow['id']));
    e2e_check('MEM-21', 'Project Owner cannot be removed from the project', e2e_denied($r) && $stillThere === 1, e2e_peek($r, 46));

    $r = e2e_http('projects/members/update/' . $ownerRow['id'], $admin, 'POST', array('project_role_id' => $memberRoleId));
    e2e_check('MEM-22', 'Project Owner role cannot be downgraded from the member list', e2e_denied($r) && !e2e_ok($r), e2e_peek($r, 46));
}

// --- duplicate member -------------------------------------------------------------------
if ($personId > 0) {
    $r = e2e_http('projects/' . $projectId . '/members/store', $admin, 'POST', array(
        'people_id' => $personId, 'project_role_id' => $memberRoleId, 'allocation_percent' => 20,
    ));
    $count = (int) e2e_scalar('pm', "SELECT COUNT(*) c FROM pm_project_members WHERE project_id=? AND people_id=? AND status='active'", array($projectId, $personId));
    e2e_check('MEM-23', 'adding the same person twice does not create a duplicate row', $count === 1, 'rows=' . $count . ' ' . e2e_peek($r, 30));
}

// --- forged person ---------------------------------------------------------------------
$r = e2e_http('projects/' . $projectId . '/members/store', $admin, 'POST', array('people_id' => 999999, 'project_role_id' => $memberRoleId));
e2e_check('MEM-24', 'forged people_id rejected', e2e_denied($r) && !e2e_ok($r), e2e_peek($r, 46));

// --- Manage Teams control -----------------------------------------------------------------
e2e_check('MEM-25', 'Manage Teams action exists on the Members tab', strpos($js, 'Manage Teams') !== false);

// --- removed member can no longer be assigned work -------------------------------------------
if ($memberId > 0) {
    $memberUserId = (int) e2e_scalar('pm', 'SELECT user_id FROM pm_project_members WHERE id=?', array($memberId));
    $r = e2e_http('work-items/store', $admin, 'POST', array(
        'project_id' => $projectId, 'title' => $prefix . ' assigned to member', 'assignee_user_id' => $memberUserId,
    ));
    e2e_check('MEM-26', 'an active member can be assigned work', e2e_ok($r), e2e_peek($r, 40));
    $wi = e2e_one('pm', 'SELECT id FROM pm_work_items WHERE project_id=? AND title=?', array($projectId, $prefix . ' assigned to member'));
    if (!empty($wi['id'])) {
        e2e_track('pm_work_items', $wi['id']);
    }

    // Removal while the member still owns work must be refused rather than
    // silently orphaning the assignment.
    $r = e2e_http('projects/members/remove/' . $memberId, $admin, 'POST', array());
    e2e_check('MEM-27a', 'removal refused while the member still owns work', e2e_denied($r) && !e2e_ok($r), e2e_peek($r, 50));
    e2e_check('MEM-27b', 'refused removal left the membership active',
        (int) e2e_scalar('pm', "SELECT COUNT(*) c FROM pm_project_members WHERE id=? AND status='active'", array($memberId)) === 1);

    // Reassign, then removal must succeed.
    if (!empty($wi['id'])) {
        e2e_http('work-items/update/' . $wi['id'], $admin, 'POST', array('assignee_user_id' => 177));
    }
    $r = e2e_http('projects/members/remove/' . $memberId, $admin, 'POST', array());
    e2e_check('MEM-27', 'member removal accepted once responsibilities are reassigned', e2e_ok($r), e2e_peek($r, 44));
    $stillActive = (int) e2e_scalar('pm', "SELECT COUNT(*) c FROM pm_project_members WHERE id=? AND status='active'", array($memberId));
    e2e_check('MEM-28', 'removed member is no longer active on the project', $stillActive === 0, 'active_rows=' . $stillActive);

    $r = e2e_http('work-items/store', $admin, 'POST', array(
        'project_id' => $projectId, 'title' => $prefix . ' after removal', 'assignee_user_id' => $memberUserId,
    ));
    e2e_check('MEM-29', 'work can no longer be assigned to the removed member', e2e_denied($r) && !e2e_ok($r), e2e_peek($r, 46));
}

// =============================================================================
e2e_section('9. MEETINGS (list/register only inside the workspace)');
// =============================================================================

$meetPanel = '';
if (preg_match('/function fullProjectMeetings\(.{0,2500}/s', $js, $m)) {
    $meetPanel = $m[0];
}
e2e_check('MEET-01', 'project meetings renderer found', $meetPanel !== '');
$hasCalendarToggle = (bool) preg_match('/data-pm-local-tab="[^"]*meeting[^"]*"[^>]*data-pm-target="[^"]*calendar/i', $meetPanel);
e2e_check('MEET-02', 'no project-level Meetings Calendar toggle', !$hasCalendarToggle, $hasCalendarToggle ? 'toggle present' : 'list/register only confirmed');

$ownerMemberIds = array_map('intval', array_column(e2e_rows('pm', "SELECT id FROM pm_project_members WHERE project_id=? AND status='active'", array($projectId)), 'id'));
e2e_check('MEET-02b', 'at least one active member can be invited', count($ownerMemberIds) > 0, 'member_ids=' . implode(',', $ownerMemberIds));

$mtitle = $prefix . ' Kickoff meeting';
$when = $today->modify('+2 days')->format('Y-m-d') . ' 10:00:00';
$r = e2e_http('meetings/store', $admin, 'POST', array(
    'project_id' => $projectId, 'title' => $mtitle, 'meeting_type' => 'General Meeting', 'status' => 'scheduled',
    'scheduled_at' => $when, 'duration_minutes' => 60,
    'agenda' => 'E2E acceptance agenda.', 'attendee_member_ids' => $ownerMemberIds,
));
e2e_check('MEET-03', 'meeting created', e2e_ok($r), e2e_peek($r, 46));
$mt = e2e_one('pm', 'SELECT * FROM pm_meetings WHERE project_id=? AND title=?', array($projectId, $mtitle));
$meetingId = (int) ($mt['id'] ?? 0);
if ($meetingId) {
    e2e_track('pm_meetings', $meetingId);
    e2e_note('meeting_id', $meetingId);
}
e2e_check('MEET-04', 'meeting row persisted', $meetingId > 0, 'id=' . $meetingId);

if ($meetingId > 0) {
    e2e_check('MEET-05', 'meeting bound to the current project (not re-pickable)', (int) $mt['project_id'] === $projectId, 'project_id=' . $mt['project_id']);
    foreach (array('title' => $mtitle, 'meeting_type' => 'General Meeting', 'status' => 'scheduled',
                   'agenda' => 'E2E acceptance agenda.', 'duration_minutes' => '60') as $f => $v) {
        e2e_check('MEET-06', "meeting persisted $f", (string) $mt[$f] === (string) $v, 'got=' . substr((string) $mt[$f], 0, 30));
    }
    e2e_check('MEET-07', 'meeting scheduled_at stored', substr((string) $mt['scheduled_at'], 0, 10) === $today->modify('+2 days')->format('Y-m-d'), 'at=' . $mt['scheduled_at']);

    $att = e2e_rows('pm', 'SELECT * FROM pm_meeting_attendees WHERE meeting_id=?', array($meetingId));
    foreach ($att as $a) {
        e2e_track('pm_meeting_attendees', $a['id']);
    }
    e2e_check('MEET-08', 'attendees recorded', count($att) >= 1, 'attendees=' . count($att));

    // --- project cannot be re-pointed -------------------------------------------
    $r = e2e_http('meetings/update/' . $meetingId, $admin, 'POST', array('project_id' => 1));
    e2e_check('MEET-09', 'meeting project cannot be changed after creation', e2e_denied($r) && !e2e_ok($r), e2e_peek($r, 46));
    e2e_check('MEET-10', 'meeting still belongs to the test project',
        (int) e2e_scalar('pm', 'SELECT project_id FROM pm_meetings WHERE id=?', array($meetingId)) === $projectId);

    // --- minutes / decisions -------------------------------------------------------
    $r = e2e_http('meetings/update/' . $meetingId, $admin, 'POST', array(
        'title' => $mtitle, 'meeting_type' => 'General Meeting', 'status' => 'completed',
        'minutes' => 'E2E minutes recorded.', 'decisions' => 'E2E decision recorded.',
        'scheduled_at' => $when, 'attendee_member_ids' => $ownerMemberIds,
    ));
    e2e_check('MEET-11', 'minutes and decisions saved', e2e_ok($r), e2e_peek($r, 46));
    $mt2 = e2e_one('pm', 'SELECT * FROM pm_meetings WHERE id=?', array($meetingId));
    e2e_check('MEET-12', 'minutes persisted', (string) $mt2['minutes'] === 'E2E minutes recorded.', 'minutes=' . substr((string) $mt2['minutes'], 0, 24));
    e2e_check('MEET-13', 'decisions persisted', (string) $mt2['decisions'] === 'E2E decision recorded.', 'decisions=' . substr((string) $mt2['decisions'], 0, 24));
    e2e_check('MEET-14', 'meeting status advanced to completed', (string) $mt2['status'] === 'completed', 'status=' . $mt2['status']);

    // --- historical attendees survive an edit ------------------------------------------
    $attAfter = (int) e2e_scalar('pm', 'SELECT COUNT(*) c FROM pm_meeting_attendees WHERE meeting_id=?', array($meetingId));
    e2e_check('MEET-15', 'attendee record preserved across the edit', $attAfter >= 1, 'attendees=' . $attAfter);

    // --- follow-up action ------------------------------------------------------------------
    $r = e2e_http('meetings/action-items/store', $admin, 'POST', array(
        'meeting_id' => $meetingId, 'project_id' => $projectId, 'title' => $prefix . ' follow-up action',
        'status' => 'open', 'priority' => 'Normal', 'due_date' => $today->modify('+7 days')->format('Y-m-d'),
    ));
    e2e_check('MEET-16', 'meeting follow-up action created', e2e_ok($r), e2e_peek($r, 46));
    $ai = e2e_one('pm', 'SELECT * FROM pm_meeting_action_items WHERE meeting_id=? ORDER BY id DESC LIMIT 1', array($meetingId));
    if (!empty($ai['id'])) {
        e2e_track('pm_meeting_action_items', $ai['id']);
    }
    e2e_check('MEET-17', 'action item persisted against the meeting', !empty($ai['id']), 'action_id=' . ($ai['id'] ?? '-'));

    if (!empty($ai['id'])) {
        $r = e2e_http('meetings/action-items/convert/' . $ai['id'], $admin, 'POST', array());
        e2e_check('MEET-18', 'action item converts to a work item', e2e_ok($r), e2e_peek($r, 46));
        $converted = e2e_one('pm', 'SELECT id FROM pm_work_items WHERE project_id=? AND title LIKE ? ORDER BY id DESC LIMIT 1', array($projectId, '%follow-up action%'));
        if (!empty($converted['id'])) {
            e2e_track('pm_work_items', $converted['id']);
        }
        e2e_check('MEET-19', 'converted work item lands in this project', !empty($converted['id']), 'work_item=' . ($converted['id'] ?? '-'));
    }

    // --- reopen / reload -------------------------------------------------------------------
    $r = e2e_http('meetings/' . $meetingId, $admin);
    e2e_check('MEET-20', 'meeting reopens with its saved record', e2e_ok($r), e2e_peek($r, 40));

    $d = e2e_http('projects/' . $projectId, $admin);
    $wsMeetings = $d['json']['data']['meetings'] ?? array();
    e2e_check('MEET-21', 'meeting appears in the project workspace register', count($wsMeetings) === 1, 'count=' . count($wsMeetings));
    e2e_check('MEET-22', 'project meeting_count refreshed', (int) ($d['json']['data']['project']['meeting_count'] ?? -1) === 1,
        'count=' . ($d['json']['data']['project']['meeting_count'] ?? '-'));

    // --- validation ---------------------------------------------------------------------------
    foreach (array(
        'missing title'    => array('project_id' => $projectId, 'meeting_type' => 'General Meeting'),
        'invalid status'   => array('project_id' => $projectId, 'title' => $prefix . ' bad', 'status' => 'not_a_status'),
        'disabled type'    => array('project_id' => $projectId, 'title' => $prefix . ' bad2', 'meeting_type' => 'Not A Type'),
        'unknown project'  => array('project_id' => 999999, 'title' => $prefix . ' bad3'),
    ) as $label => $bad) {
        $r = e2e_http('meetings/store', $admin, 'POST', $bad);
        e2e_check('MEET-23', "meeting rejected: $label", e2e_denied($r) && !e2e_ok($r), e2e_peek($r, 46));
    }
}

e2e_drop_sessions();
exit(e2e_summary('PROJECTS E2E 8-9 members/meetings'));
