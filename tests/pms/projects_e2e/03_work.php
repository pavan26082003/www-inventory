<?php
/** Section 5: Project Work inside the Project Workspace. */
require __DIR__ . '/lib.php';

$state = e2e_state_load();
$projectId = (int) ($state['notes']['project_id'] ?? 0);
$prefix = (string) ($state['prefix'] ?? '');
if ($projectId <= 0) {
    exit("Run 02 first.\n");
}
$admin = e2e_make_session(177, 1, 'Praful Shah', 'prafulsshah@yahoo.com');
echo "project=$projectId\n";

$today = new DateTimeImmutable('today');

// =============================================================================
e2e_section('5. PROJECT WORK');
// =============================================================================

// --- create several work items covering the visible form fields -------------
$specs = array(
    array('title' => $prefix . ' WI-1 open task',   'work_type' => 'Task',  'status' => 'To Do',       'priority' => 'High',
          'assignee_user_id' => 177, 'start_date' => $today->format('Y-m-d'), 'due_date' => $today->modify('+10 days')->format('Y-m-d'),
          'estimate_text' => '8h', 'description' => 'Created by the Projects E2E acceptance run.'),
    array('title' => $prefix . ' WI-2 in progress', 'work_type' => 'Task',  'status' => 'In Progress', 'priority' => 'Normal',
          'assignee_user_id' => 177, 'due_date' => $today->modify('+3 days')->format('Y-m-d'), 'estimate_text' => '4h'),
    array('title' => $prefix . ' WI-3 overdue',     'work_type' => 'Issue', 'status' => 'To Do',       'priority' => 'Critical',
          'assignee_user_id' => 177, 'due_date' => $today->modify('-4 days')->format('Y-m-d')),
    array('title' => $prefix . ' WI-4 blocked',     'work_type' => 'Task',  'status' => 'Blocked',     'priority' => 'Normal'),
    array('title' => $prefix . ' WI-5 unscheduled', 'work_type' => 'Task',  'status' => 'To Do',       'priority' => 'Low'),
);
$workIds = array();
foreach ($specs as $i => $spec) {
    $r = e2e_http('work-items/store', $admin, 'POST', array_merge($spec, array('project_id' => $projectId)));
    $ok = e2e_check('WORK-01', 'create work item ' . ($i + 1) . ': ' . substr($spec['title'], -18), e2e_ok($r), e2e_peek($r, 42));
    if ($ok) {
        $row = e2e_one('pm', 'SELECT id FROM pm_work_items WHERE project_id=? AND title=?', array($projectId, $spec['title']));
        if (!empty($row['id'])) {
            $workIds[] = (int) $row['id'];
            e2e_track('pm_work_items', $row['id']);
        }
    }
}
e2e_note('work_ids', $workIds);
e2e_check('WORK-02', 'all five work items persisted', count($workIds) === 5, 'ids=' . implode(',', $workIds));
if (count($workIds) < 2) {
    e2e_drop_sessions();
    exit(e2e_summary('PROJECTS E2E 5 work'));
}
$w1 = $workIds[0];

// --- every submitted field round-trips --------------------------------------
$row = e2e_one('pm', 'SELECT * FROM pm_work_items WHERE id=?', array($w1));
$want = array(
    'title'         => $specs[0]['title'],
    'work_type'     => 'Task',
    'status'        => 'To Do',
    'priority'      => 'High',
    'start_date'    => $specs[0]['start_date'],
    'due_date'      => $specs[0]['due_date'],
    'estimate_text' => '8h',
    'description'   => $specs[0]['description'],
    'project_id'    => (string) $projectId,
);
foreach ($want as $f => $v) {
    e2e_check('WORK-03', "work item persisted $f", (string) ($row[$f] ?? '') === (string) $v, 'got=' . substr((string) ($row[$f] ?? ''), 0, 34));
}
// The API takes assignee_user_id; the row stores the resolved identity as owner_*.
e2e_check('WORK-04', 'assignee resolved and denormalised onto the work item',
    (int) ($row['owner_user_id'] ?? 0) === 177 && trim((string) ($row['owner_name'] ?? '')) !== '',
    'owner_user_id=' . ($row['owner_user_id'] ?? '-') . ' owner_name=' . ($row['owner_name'] ?? '-'));
e2e_check('WORK-05', 'work item code auto-generated', trim((string) ($row['item_code'] ?? '')) !== '', 'code=' . ($row['item_code'] ?? ''));

// --- validation --------------------------------------------------------------
$badWork = array(
    'missing title'      => array('project_id' => $projectId, 'work_type' => 'Task'),
    'unknown project'    => array('project_id' => 999999, 'title' => $prefix . ' orphan'),
    'invalid type'       => array('project_id' => $projectId, 'title' => $prefix . ' bad type', 'work_type' => 'NotAType'),
    'invalid status'     => array('project_id' => $projectId, 'title' => $prefix . ' bad status', 'status' => 'NotAStatus'),
    'invalid priority'   => array('project_id' => $projectId, 'title' => $prefix . ' bad priority', 'priority' => 'Urgentish'),
    'due before start'   => array('project_id' => $projectId, 'title' => $prefix . ' bad dates',
                                  'start_date' => $today->format('Y-m-d'), 'due_date' => $today->modify('-2 days')->format('Y-m-d')),
    'invalid assignee'   => array('project_id' => $projectId, 'title' => $prefix . ' bad assignee', 'assignee_user_id' => 999999),
    'non-member assignee'=> array('project_id' => $projectId, 'title' => $prefix . ' outsider', 'assignee_user_id' => 184),
);
$countBefore = (int) e2e_scalar('pm', 'SELECT COUNT(*) c FROM pm_work_items WHERE project_id=?', array($projectId));
foreach ($badWork as $label => $payload) {
    $r = e2e_http('work-items/store', $admin, 'POST', $payload);
    e2e_check('WORK-06', "rejected: $label", e2e_denied($r) && !e2e_ok($r), e2e_peek($r, 48));
}
e2e_check('WORK-07', 'no partial work item left by rejected creates',
    (int) e2e_scalar('pm', 'SELECT COUNT(*) c FROM pm_work_items WHERE project_id=?', array($projectId)) === $countBefore,
    'count=' . $countBefore);

// --- status change ------------------------------------------------------------
$r = e2e_http('work-items/update/' . $w1, $admin, 'POST', array('status' => 'In Progress'));
e2e_check('WORK-08', 'status change accepted', e2e_ok($r), e2e_peek($r, 40));
e2e_check('WORK-09', 'status change persisted',
    (string) e2e_scalar('pm', 'SELECT status FROM pm_work_items WHERE id=?', array($w1)) === 'In Progress',
    'status=' . e2e_scalar('pm', 'SELECT status FROM pm_work_items WHERE id=?', array($w1)));

$r = e2e_http('work-items/move/' . $w1, $admin, 'POST', array('status' => 'Review'));
e2e_check('WORK-10', 'board move endpoint accepts a valid column', e2e_ok($r), e2e_peek($r, 40));
$r = e2e_http('work-items/move/' . $w1, $admin, 'POST', array('status' => 'NotAColumn'));
e2e_check('WORK-11', 'board move rejects a column outside the project workflow', e2e_denied($r) && !e2e_ok($r), e2e_peek($r, 44));

// --- comment -------------------------------------------------------------------
$r = e2e_http('comments/store', $admin, 'POST', array(
    'object_type' => 'work_item', 'object_id' => $w1, 'project_id' => $projectId,
    'body' => $prefix . ' acceptance comment',
));
e2e_check('WORK-12', 'comment posted on a work item', e2e_ok($r), e2e_peek($r, 44));
$cmt = e2e_one('pm', "SELECT * FROM pm_comments WHERE object_type='work_item' AND object_id=? ORDER BY id DESC LIMIT 1", array($w1));
if (!empty($cmt['id'])) {
    e2e_track('pm_comments', $cmt['id']);
}
e2e_check('WORK-13', 'comment persisted and linked to the work item', !empty($cmt['id']), 'comment_id=' . ($cmt['id'] ?? '-'));
$r = e2e_http('comments/data?object_type=work_item&object_id=' . $w1 . '&project_id=' . $projectId, $admin);
e2e_check('WORK-13b', 'comment readable back through the API', e2e_ok($r), e2e_peek($r, 40));

// --- attachment ------------------------------------------------------------------
// Work-item attachments are carried by the comment thread; there is no separate
// work_item_attachments store in this schema.
$attachOk = false;
if (!empty($cmt['id'])) {
    $boundary = '----pmE2E' . bin2hex(random_bytes(6));
    $fileBody = "PMS Projects E2E temporary attachment.\n";
    $multipart = "--$boundary\r\n"
        . "Content-Disposition: form-data; name=\"file\"; filename=\"pms-e2e-attachment.txt\"\r\n"
        . "Content-Type: text/plain\r\n\r\n" . $fileBody . "\r\n"
        . "--$boundary--\r\n";
    $r = e2e_http('comments/attachments/upload/' . $cmt['id'], $admin, 'POST', $multipart,
        array('Content-Type: multipart/form-data; boundary=' . $boundary));
    $attachOk = e2e_ok($r);
    e2e_check('WORK-14', 'attachment uploaded against the work-item comment', $attachOk, e2e_peek($r, 44));
    foreach (e2e_rows('pm', 'SELECT * FROM pm_comment_attachments WHERE comment_id=?', array($cmt['id'])) as $a) {
        e2e_track('pm_comment_attachments', $a['id']);
        foreach ($a as $k => $v) {
            if (is_string($v) && $v !== '' && preg_match('/path|stored|file/i', $k) && strpos($v, '.') !== false) {
                $files = e2e_state_load()['notes']['extra_files'] ?? array();
                $files[] = $v;
                e2e_note('extra_files', array_values(array_unique($files)));
            }
        }
    }
    e2e_check('WORK-15', 'attachment row persisted',
        (int) e2e_scalar('pm', 'SELECT COUNT(*) c FROM pm_comment_attachments WHERE comment_id=?', array($cmt['id'])) > 0);
}

// --- checklist / acceptance criteria / definition of done ----------------------
$r = e2e_http('work-items/checklist/add/' . $w1, $admin, 'POST', array('item_text' => $prefix . ' checklist row'));
e2e_check('WORK-16', 'checklist row added', e2e_ok($r), e2e_peek($r, 44));
$r = e2e_http('work-items/criteria/add/' . $w1, $admin, 'POST', array('criteria_text' => $prefix . ' criteria row'));
e2e_check('WORK-17', 'acceptance criteria row added', e2e_ok($r), e2e_peek($r, 44));
$r = e2e_http('work-items/dod/add/' . $w1, $admin, 'POST', array('item_text' => $prefix . ' dod row'));
e2e_check('WORK-18', 'definition-of-done row added', e2e_ok($r), e2e_peek($r, 44));

// --- relationships ---------------------------------------------------------------
if (count($workIds) >= 2) {
    $r = e2e_http('work-items/' . $w1 . '/relationships/store', $admin, 'POST', array(
        'target_work_item_id' => $workIds[1], 'relationship_type' => 'blocks',
    ));
    e2e_check('WORK-19', 'work item relationship created', e2e_ok($r), e2e_peek($r, 44));
    $r = e2e_http('work-items/' . $w1 . '/relationships', $admin);
    e2e_check('WORK-20', 'relationships readable back', e2e_ok($r), e2e_peek($r, 40));

    // A real target id this time, so the refusal proves the self-link rule and
    // is not just the "target required" guard firing on a mistyped field.
    $r = e2e_http('work-items/' . $w1 . '/relationships/store', $admin, 'POST', array(
        'target_work_item_id' => $w1, 'relationship_type' => 'blocks',
    ));
    e2e_check('WORK-21', 'self-relationship rejected', e2e_denied($r) && !e2e_ok($r), e2e_peek($r, 44));
}

// --- watchers / tags: does the product actually have them? ------------------------
$jsSrc = file_get_contents(__DIR__ . '/../../../ProjectManagementAssets/js/project-management.js');
$hasWatcherTable = (int) e2e_scalar('pm', "SELECT COUNT(*) c FROM information_schema.tables
                                           WHERE table_schema='project_management_db' AND table_name LIKE '%watch%'") > 0;
$hasWatcherUi = strpos($jsSrc, '<span>Watchers</span>') !== false;
if ($hasWatcherUi && !$hasWatcherTable) {
    e2e_warn('WORK-22', 'Watchers is UI-only', 'JS renders a Watchers field but no table, route or model produces it');
}
e2e_check('WORK-22b', 'Watchers UI cannot display a false count',
    !$hasWatcherTable ? strpos($jsSrc, "(item.watcherCount || (item.watchers && item.watchers.length))") !== false : true,
    $hasWatcherTable ? 'table exists' : 'render is guarded by a truthy count, so it stays hidden');

$hasTagTable = (int) e2e_scalar('pm', "SELECT COUNT(*) c FROM information_schema.tables
                                       WHERE table_schema='project_management_db' AND table_name LIKE '%tag%'") > 0;
$hasTagUi = strpos($jsSrc, 'data-pm-action="add-tag"') !== false;
if (!$hasTagTable && !$hasTagUi) {
    e2e_warn('WORK-23', 'Tags are absent from Projects/Work', 'no table, no route, no UI - feature is MISSING rather than broken');
}

// --- Project Work vs global Work consistency --------------------------------------
$scoped = e2e_http('work-items/data?project_id=' . $projectId, $admin);
$scopedItems = $scoped['json']['data']['work_items'] ?? ($scoped['json']['data']['items'] ?? array());
e2e_check('WORK-20', 'global Work filtered by project returns only this project',
    e2e_ok($scoped) && count($scopedItems) > 0 && count(array_filter($scopedItems, fn($i) => (int) ($i['project_id'] ?? 0) !== $projectId)) === 0,
    'rows=' . count($scopedItems));

$detail = e2e_http('projects/' . $projectId, $admin);
$wsItems = $detail['json']['data']['work_items'] ?? array();
$dbCount = (int) e2e_scalar('pm', 'SELECT COUNT(*) c FROM pm_work_items WHERE project_id=? AND deleted_at IS NULL', array($projectId));
e2e_check('WORK-21', 'Project Work tab count matches the database', count($wsItems) === $dbCount, 'workspace=' . count($wsItems) . ' db=' . $dbCount);
e2e_check('WORK-22', 'Project Work and global Work agree on the same set',
    count($wsItems) === count($scopedItems), 'workspace=' . count($wsItems) . ' global=' . count($scopedItems));

// --- overdue / due display data is actually present -------------------------------
$overdue = array_filter($wsItems, function ($i) {
    $d = substr((string) ($i['due_date'] ?? ''), 0, 10);
    return $d !== '' && $d < date('Y-m-d') && !preg_match('/done|completed|cancelled/i', (string) ($i['status'] ?? ''));
});
e2e_check('WORK-23', 'workspace payload carries the data needed for overdue display', count($overdue) >= 1, 'overdue=' . count($overdue));

// --- project counters refresh after work creation ---------------------------------
$p = $detail['json']['data']['project'] ?? array();
e2e_check('WORK-24', 'project work_count refreshed', (int) ($p['work_count'] ?? 0) === $dbCount, 'work_count=' . ($p['work_count'] ?? '-') . ' db=' . $dbCount);
$dbBlocked = (int) e2e_scalar('pm', "SELECT COUNT(*) c FROM pm_work_items WHERE project_id=? AND deleted_at IS NULL AND LOWER(TRIM(status))='blocked'", array($projectId));
e2e_check('WORK-25', 'project blocked_count refreshed', (int) ($p['blocked_count'] ?? -1) === $dbBlocked, 'blocked=' . ($p['blocked_count'] ?? '-') . ' db=' . $dbBlocked);

// --- Open in Board routes to the global Board scoped to this project ---------------
$js = file_get_contents(__DIR__ . '/../../../ProjectManagementAssets/js/project-management.js');
e2e_check('WORK-26', 'Project Work exposes an Open in Board action', strpos($js, "data-pm-action=\"open-board\"") !== false);
$boardHandler = '';
if (preg_match("/case 'open-board':(.{0,600})/s", $js, $m)) {
    $boardHandler = $m[1];
}
e2e_check('WORK-27', 'Open in Board scopes the global Board to the current project',
    strpos($boardHandler, 'pm_board_project_id') !== false && strpos($boardHandler, "page: 'board'") !== false,
    'handler=' . (strlen($boardHandler) > 0 ? 'found' : 'missing'));

$board = e2e_http('page/board?pm_board_project_id=' . $projectId, $admin);
e2e_check('WORK-28', 'global Board page loads for the project scope', $board['status'] === 200, e2e_peek($board, 20));

// --- no duplicate project-level Kanban tab ------------------------------------------
$tabBlock = '';
if (preg_match('/fullProjectTab\(\'overview\'.{0,1200}/s', $js, $m)) {
    $tabBlock = $m[0];
}
preg_match_all("/fullProjectTab\('([a-z-]+)'/", $tabBlock, $tm);
$tabs = $tm[1] ?? array();
e2e_check('WORK-29', 'workspace has no project-level Board/Kanban tab',
    !in_array('board', $tabs, true) && !in_array('kanban', $tabs, true), 'tabs=' . implode(',', $tabs));
e2e_check('WORK-30', 'workspace tab set matches the intended Projects scope',
    $tabs === array('overview', 'work', 'plan', 'milestones', 'members', 'agile', 'meetings', 'documents', 'activity', 'settings'),
    'tabs=' . implode(',', $tabs));

e2e_drop_sessions();
exit(e2e_summary('PROJECTS E2E 5 work'));
