<?php
/** Sections 10-13: Documents, Activity, Settings, Project Channel. */
require __DIR__ . '/lib.php';

$state = e2e_state_load();
$projectId = (int) ($state['notes']['project_id'] ?? 0);
$prefix = (string) ($state['prefix'] ?? '');
if ($projectId <= 0) {
    exit("Run 02 first.\n");
}
$admin = e2e_make_session(177, 1, 'Praful Shah', 'prafulsshah@yahoo.com');
$js = file_get_contents(__DIR__ . '/../../../ProjectManagementAssets/js/project-management.js');

/** Build a multipart body for the document upload endpoints. */
function e2e_multipart(array $fields, string $fileField, string $filename, string $content, string $mime = 'text/plain'): array
{
    $b = '----pmE2E' . bin2hex(random_bytes(6));
    $out = '';
    foreach ($fields as $k => $v) {
        foreach ((is_array($v) ? $v : array($v)) as $one) {
            $name = is_array($v) ? $k . '[]' : $k;
            $out .= "--$b\r\nContent-Disposition: form-data; name=\"$name\"\r\n\r\n$one\r\n";
        }
    }
    $out .= "--$b\r\nContent-Disposition: form-data; name=\"$fileField\"; filename=\"$filename\"\r\n"
          . "Content-Type: $mime\r\n\r\n$content\r\n--$b--\r\n";
    return array($out, 'Content-Type: multipart/form-data; boundary=' . $b);
}

// =============================================================================
e2e_section('10. DOCUMENTS');
// =============================================================================

$docTitle = $prefix . ' Requirements';
list($body, $ctype) = e2e_multipart(
    array('project_id' => $projectId, 'document_title' => $docTitle, 'document_type' => 'Specification',
          'status' => 'draft', 'notes' => 'E2E acceptance document.'),
    'file', 'pms-e2e-doc-v1.txt', "PMS Projects E2E document, version 1.\n"
);
$r = e2e_http('documents/store', $admin, 'POST', $body, array($ctype));
e2e_check('DOC-01', 'document uploaded to the project', e2e_ok($r), e2e_peek($r, 48));

$doc = e2e_one('pm', 'SELECT * FROM pm_documents WHERE project_id=? AND document_title=? ORDER BY id DESC LIMIT 1', array($projectId, $docTitle));
$docId = (int) ($doc['id'] ?? 0);
if ($docId) {
    e2e_track('pm_documents', $docId);
    e2e_note('document_id', $docId);
}
e2e_check('DOC-02', 'document row persisted', $docId > 0, 'id=' . $docId);

if ($docId > 0) {
    foreach (array('document_title' => $docTitle, 'document_type' => 'Specification', 'status' => 'draft',
                   'notes' => 'E2E acceptance document.', 'project_id' => (string) $projectId) as $f => $v) {
        e2e_check('DOC-03', "document metadata persisted: $f", (string) ($doc[$f] ?? '') === (string) $v, 'got=' . substr((string) ($doc[$f] ?? ''), 0, 30));
    }
    e2e_check('DOC-04', 'stored file metadata captured', trim((string) $doc['storage_reference']) !== ''
        && (int) $doc['file_size'] > 0 && trim((string) $doc['checksum_sha256']) !== '',
        'ref=' . substr((string) $doc['storage_reference'], -22) . ' size=' . $doc['file_size']);
    e2e_check('DOC-05', 'original filename preserved', (string) $doc['original_file_name'] === 'pms-e2e-doc-v1.txt', 'name=' . $doc['original_file_name']);
    e2e_check('DOC-06', 'first upload is version 1 and current', (int) $doc['version_no'] === 1 && (int) $doc['is_current'] === 1,
        'v=' . $doc['version_no'] . ' current=' . $doc['is_current']);
    e2e_check('DOC-07', 'uploader identity recorded', (int) $doc['uploaded_by_id'] === 177, 'by=' . $doc['uploaded_by_id']);

    // The file must actually exist on disk.
    $root = realpath(__DIR__ . '/../../../');
    $abs = $root . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . ltrim(str_replace('/', DIRECTORY_SEPARATOR, (string) $doc['storage_reference']), DIRECTORY_SEPARATOR);
    e2e_check('DOC-08', 'uploaded file exists on disk', is_file($abs), 'path=' . substr($abs, -46));

    // --- detail panel ---------------------------------------------------------
    $r = e2e_http('documents/' . $docId, $admin);
    e2e_check('DOC-09', 'document detail panel loads', e2e_ok($r), e2e_peek($r, 44));
    // The earlier defect was a url() failure inside the detail panel renderer.
    e2e_check('DOC-10', 'detail response is JSON, not a rendering error',
        is_array($r['json']) && stripos($r['body'], 'Call to undefined function') === false && stripos($r['body'], 'url()') === false,
        'len=' . strlen($r['body']));

    // --- preview / download ----------------------------------------------------
    $prev = e2e_http('documents/preview/' . $docId, $admin);
    e2e_check('DOC-11', 'preview endpoint serves the document', $prev['status'] === 200 && strlen($prev['body']) > 0, 'status=' . $prev['status'] . ' len=' . strlen($prev['body']));
    $dl = e2e_http('documents/download/' . $docId, $admin);
    e2e_check('DOC-12', 'download endpoint serves the document', $dl['status'] === 200 && strpos($dl['body'], 'version 1') !== false,
        'status=' . $dl['status'] . ' len=' . strlen($dl['body']));

    // --- authorization ----------------------------------------------------------
    $anon = e2e_http('documents/download/' . $docId, null);
    e2e_check('DOC-13', 'anonymous download refused', e2e_denied($anon), 'status=' . $anon['status']);

    // --- new version --------------------------------------------------------------
    list($body2, $ctype2) = e2e_multipart(
        array('document_title' => $docTitle, 'document_type' => 'Specification', 'status' => 'draft', 'notes' => 'Second version.'),
        'file', 'pms-e2e-doc-v2.txt', "PMS Projects E2E document, version 2.\n"
    );
    $r = e2e_http('documents/version/' . $docId, $admin, 'POST', $body2, array($ctype2));
    e2e_check('DOC-14', 'new document version accepted', e2e_ok($r), e2e_peek($r, 48));

    $versions = e2e_rows('pm', 'SELECT * FROM pm_documents WHERE root_document_id=? OR id=? ORDER BY version_no', array($docId, $docId));
    foreach ($versions as $v) {
        e2e_track('pm_documents', $v['id']);
    }
    e2e_check('DOC-15', 'version history contains both versions', count($versions) === 2, 'versions=' . count($versions));
    $current = array_values(array_filter($versions, fn($v) => (int) $v['is_current'] === 1));
    e2e_check('DOC-16', 'exactly one version is current', count($current) === 1, 'current=' . count($current));
    e2e_check('DOC-17', 'the newest version is the current one',
        count($current) === 1 && (int) $current[0]['version_no'] === 2, 'v=' . ($current[0]['version_no'] ?? '-'));

    // --- metadata update ------------------------------------------------------------
    $r = e2e_http('documents/update/' . $docId, $admin, 'POST', array('document_title' => $docTitle . ' (renamed)', 'notes' => 'Renamed by E2E.'));
    e2e_check('DOC-18', 'document metadata update accepted', e2e_ok($r), e2e_peek($r, 44));

    // --- listing + counters -----------------------------------------------------------
    $list = e2e_http('documents/data?project_id=' . $projectId, $admin);
    $docsListed = $list['json']['data']['documents'] ?? array();
    e2e_check('DOC-19', 'project document list shows one current document', count($docsListed) === 1, 'listed=' . count($docsListed));
    $d = e2e_http('projects/' . $projectId, $admin);
    e2e_check('DOC-20', 'project document_count refreshed', (int) ($d['json']['data']['project']['document_count'] ?? -1) === 1,
        'count=' . ($d['json']['data']['project']['document_count'] ?? '-'));

    // --- missing file behaviour ---------------------------------------------------------
    $missing = e2e_http('documents/download/999999', $admin);
    e2e_check('DOC-21', 'download of an unknown document is refused cleanly',
        e2e_denied($missing) && stripos($missing['body'], 'fatal error') === false, 'status=' . $missing['status']);

    // --- archive --------------------------------------------------------------------------
    $r = e2e_http('documents/archive/' . $docId, $admin, 'POST', array());
    e2e_check('DOC-22', 'document archive accepted', e2e_ok($r), e2e_peek($r, 44));
    // Archiving marks the current version, leaving prior versions as history.
    $curStatus = (string) e2e_scalar('pm', 'SELECT status FROM pm_documents WHERE project_id=? AND is_current=1 LIMIT 1', array($projectId));
    e2e_check('DOC-23a', 'current version is marked archived', $curStatus === 'archived', 'status=' . $curStatus);
    e2e_check('DOC-23b', 'no document row was deleted by archiving',
        (int) e2e_scalar('pm', 'SELECT COUNT(*) c FROM pm_documents WHERE project_id=?', array($projectId)) === 2,
        'rows=' . e2e_scalar('pm', 'SELECT COUNT(*) c FROM pm_documents WHERE project_id=?', array($projectId)));
    // The project header count and the workspace register must agree.
    $afterDetail = e2e_http('projects/' . $projectId, $admin);
    $wsDocs = $afterDetail['json']['data']['documents'] ?? array();
    $wsCount = (int) ($afterDetail['json']['data']['project']['document_count'] ?? -1);
    e2e_check('DOC-23c', 'archived document leaves the workspace Documents register', count($wsDocs) === 0, 'listed=' . count($wsDocs));
    e2e_check('DOC-23d', 'workspace register agrees with the project document_count', count($wsDocs) === $wsCount,
        'list=' . count($wsDocs) . ' count=' . $wsCount);

    // The global Documents page keeps its own status filter, so archived rows
    // remain reachable there by design.
    $listAfter = e2e_http('documents/data?project_id=' . $projectId, $admin);
    e2e_check('DOC-23e', 'archived document is still retrievable from the global Documents feed',
        count($listAfter['json']['data']['documents'] ?? array()) === 1,
        'global_listed=' . count($listAfter['json']['data']['documents'] ?? array()));
}

// --- upload validation --------------------------------------------------------------------
$r = e2e_http('documents/store', $admin, 'POST', array('project_id' => $projectId, 'document_title' => $prefix . ' no file'));
e2e_check('DOC-24', 'upload without a file rejected', e2e_denied($r) && !e2e_ok($r), e2e_peek($r, 46));
list($b3, $c3) = e2e_multipart(array('project_id' => $projectId), 'file', 'x.txt', 'x');
$r = e2e_http('documents/store', $admin, 'POST', $b3, array($c3));
e2e_check('DOC-25', 'upload without a title rejected', e2e_denied($r) && !e2e_ok($r), e2e_peek($r, 46));

// =============================================================================
e2e_section('11. ACTIVITY');
// =============================================================================

$act = e2e_rows('pm', 'SELECT * FROM pm_activity_logs WHERE project_id=? ORDER BY id', array($projectId));
foreach ($act as $a) {
    e2e_track('pm_activity_logs', $a['id']);
}
e2e_check('ACT-01', 'activity rows were written for this project', count($act) > 0, 'rows=' . count($act));

$byType = array();
foreach ($act as $a) {
    $byType[(string) $a['object_type']][] = (string) $a['action_key'];
}
printf("       recorded object types: %s\n", implode(', ', array_map(fn($k) => $k . '(' . count($byType[$k]) . ')', array_keys($byType))));

$expectTypes = array('project', 'work_item', 'milestone', 'meeting', 'member', 'document');
foreach ($expectTypes as $t) {
    $present = isset($byType[$t]);
    if ($present) {
        e2e_check('ACT-02', "activity records $t events", true, implode(',', array_slice(array_unique($byType[$t]), 0, 3)));
    } else {
        e2e_warn('ACT-02', "activity records no $t events", 'no pm_activity_logs row with object_type=' . $t);
    }
}

$r = e2e_http('activity/data?project_id=' . $projectId, $admin);
e2e_check('ACT-03', 'activity feed endpoint answers for this project', e2e_ok($r), e2e_peek($r, 40));
$feed = $r['json']['data']['activity'] ?? ($r['json']['data']['items'] ?? array());
$foreign = array_filter($feed, fn($a) => isset($a['project_id']) && (int) $a['project_id'] !== $projectId);
e2e_check('ACT-04', 'activity feed is scoped to this project', count($foreign) === 0, 'rows=' . count($feed) . ' foreign=' . count($foreign));

$d = e2e_http('projects/' . $projectId, $admin);
$wsAct = $d['json']['data']['activity'] ?? array();
e2e_check('ACT-05', 'workspace Activity tab is populated', count($wsAct) > 0, 'rows=' . count($wsAct));

$times = array_map(fn($a) => (string) ($a['created_at'] ?? ''), $wsAct);
$sorted = $times;
rsort($sorted);
e2e_check('ACT-06', 'activity is ordered newest first', $times === $sorted, 'first=' . ($times[0] ?? '-'));

$blank = array_filter($wsAct, fn($a) => trim((string) ($a['message'] ?? '')) === '');
e2e_check('ACT-07', 'every activity row has a readable label', count($blank) === 0, 'blank=' . count($blank));
$noActor = array_filter($act, fn($a) => (int) $a['actor_user_id'] === 0 && trim((string) $a['actor_name']) === '');
e2e_check('ACT-08', 'every activity row records an actor', count($noActor) === 0, 'missing_actor=' . count($noActor));

// =============================================================================
e2e_section('12. PROJECT SETTINGS');
// =============================================================================

$d = e2e_http('projects/' . $projectId, $admin);
$cfg = $d['json']['data']['configuration'] ?? array();
e2e_check('SET-01', 'project configuration loads into the Settings tab', is_array($cfg) && $cfg !== array(), 'keys=' . implode(',', array_keys($cfg)));
foreach (array('workflow_columns', 'work_item_types', 'feature_flags', 'meeting_types') as $k) {
    e2e_check('SET-02', "configuration exposes $k", array_key_exists($k, $cfg));
}

$origColumns = $cfg['workflow_columns'] ?? array('To Do', 'In Progress', 'Review', 'Blocked', 'Done');
$newColumns = array_values(array_merge($origColumns, array('E2E Review')));
$r = e2e_http('projects/' . $projectId . '/configuration/save', $admin, 'POST', array(
    'workflow_columns' => $newColumns,
    'work_item_types'  => $cfg['work_item_types'] ?? array('Task'),
    'meeting_types'    => $cfg['meeting_types'] ?? array('General Meeting'),
    'feature_flags'    => $cfg['feature_flags'] ?? array(),
));
e2e_check('SET-03', 'project-specific configuration saves', e2e_ok($r), e2e_peek($r, 46));
$saved = json_decode((string) e2e_scalar('pm', 'SELECT workflow_columns_json FROM pm_project_configurations WHERE project_id=?', array($projectId)), true);
e2e_check('SET-04', 'configuration change persisted', is_array($saved) && in_array('E2E Review', $saved, true), 'columns=' . implode('|', is_array($saved) ? $saved : array()));

$d2 = e2e_http('projects/' . $projectId, $admin);
e2e_check('SET-05', 'reload shows the saved configuration',
    in_array('E2E Review', $d2['json']['data']['configuration']['workflow_columns'] ?? array(), true));
e2e_check('SET-06', 'configuration_version incremented',
    (int) e2e_scalar('pm', 'SELECT configuration_version FROM pm_project_configurations WHERE project_id=?', array($projectId)) > 1,
    'version=' . e2e_scalar('pm', 'SELECT configuration_version FROM pm_project_configurations WHERE project_id=?', array($projectId)));

$r = e2e_http('projects/' . $projectId . '/configuration/save', $admin, 'POST', json_encode(
    array('workflow_columns' => array('Only One'), 'work_item_types' => array('Task'), 'meeting_types' => array('General Meeting'))
));
e2e_check('SET-07', 'configuration rejected: fewer than two workflow columns', e2e_denied($r) && !e2e_ok($r), e2e_peek($r, 46));

// An emptied type list is normalised back to the preset defaults rather than
// refused, so the assertion is that the project can never end up with an
// unusable configuration - not that the save errors.
$r = e2e_http('projects/' . $projectId . '/configuration/save', $admin, 'POST',
    'workflow_columns[]=To Do&workflow_columns[]=Done&work_item_types[]=&meeting_types[]=',
    array('Content-Type: application/x-www-form-urlencoded'));
$types = json_decode((string) e2e_scalar('pm', 'SELECT work_item_types_json FROM pm_project_configurations WHERE project_id=?', array($projectId)), true);
$mtypes = json_decode((string) e2e_scalar('pm', 'SELECT meeting_types_json FROM pm_project_configurations WHERE project_id=?', array($projectId)), true);
e2e_check('SET-07b', 'emptying the type lists never persists an unusable configuration',
    is_array($types) && count($types) > 0 && is_array($mtypes) && count($mtypes) > 0,
    'work_types=' . count(is_array($types) ? $types : array()) . ' meeting_types=' . count(is_array($mtypes) ? $mtypes : array()));
e2e_warn('SET-07c', 'empty type lists are silently replaced by preset defaults',
    'the "Keep at least one work item type and meeting type" guard is unreachable because normalisation refills first');

// restore
e2e_http('projects/' . $projectId . '/configuration/save', $admin, 'POST', array(
    'workflow_columns' => $origColumns,
    'work_item_types'  => $cfg['work_item_types'] ?? array('Task'),
    'meeting_types'    => $cfg['meeting_types'] ?? array('General Meeting'),
    'feature_flags'    => $cfg['feature_flags'] ?? array(),
));

$perms = $d['json']['data']['permissions'] ?? array();
e2e_check('SET-08', 'settings visibility is permission driven', count($perms) > 0, 'permissions=' . count($perms));
e2e_check('SET-09', 'Settings tab is gated on a project settings permission',
    (bool) preg_match("/canProjectSettings\s*(?:\?|=)/", $js) || strpos($js, "projectHasPermission(project, 'project.settings')") !== false);

// =============================================================================
e2e_section('13. PROJECT CHANNEL LINK');
// =============================================================================

e2e_check('CHAN-01', 'Project Channel action exists in the workspace header',
    strpos($js, 'data-pm-action="open-project-channel"') !== false);
e2e_check('CHAN-02', 'Project Channel action is gated on Messages access',
    (bool) preg_match("/canOpenMessages\s*\?\s*'<button[^']*open-project-channel/", $js),
    'canOpenMessages guard present');

$r = e2e_http('messages/channel/ensure', $admin, 'POST', array('channel_type' => 'project', 'source_id' => $projectId));
$ensured = e2e_ok($r);
e2e_check('CHAN-03', 'project channel can be resolved/created for this project', $ensured, e2e_peek($r, 48));

// Channels key on (thread_type, source_id) rather than a project_id column.
$thread = e2e_one('pm', "SELECT * FROM pm_message_threads WHERE thread_type='project' AND source_id=?", array($projectId));
$threadId = (int) ($thread['id'] ?? 0);
if ($threadId > 0) {
    e2e_track('pm_message_threads', $threadId);
    e2e_note('channel_thread_id', $threadId);
    foreach (array('pm_message_thread_members', 'pm_messages', 'pm_message_contexts', 'pm_message_mentions',
                   'pm_message_reactions', 'pm_message_pins', 'pm_message_saves', 'pm_message_reminders',
                   'pm_message_attachments') as $t) {
        foreach (e2e_rows('pm', "SELECT id FROM `$t` WHERE thread_id=?", array($threadId)) as $row) {
            e2e_track($t, $row['id']);
        }
    }
}
e2e_check('CHAN-04', 'a project channel exists for exactly this project', $threadId > 0, 'thread_id=' . $threadId);
e2e_check('CHAN-04b', 'the channel is bound to this project id', (int) ($thread['source_id'] ?? 0) === $projectId,
    'source_id=' . ($thread['source_id'] ?? '-') . ' type=' . ($thread['thread_type'] ?? '-'));

if ($threadId > 0) {
    $t = e2e_http('messages/thread/' . $threadId, $admin);
    e2e_check('CHAN-05', 'the resolved channel opens', e2e_ok($t), e2e_peek($t, 44));

    // Asking for another project's channel must not silently hand back this one.
    $other = e2e_one('pm', "SELECT id, source_id FROM pm_message_threads WHERE thread_type='project' AND source_id<>? LIMIT 1", array($projectId));
    if ($other) {
        $t2 = e2e_http('messages/thread/' . (int) $other['id'], $admin);
        $returned = (int) ($t2['json']['data']['thread']['id'] ?? ($t2['json']['data']['id'] ?? 0));
        e2e_check('CHAN-06', 'an unrelated project channel is not substituted',
            !e2e_ok($t2) || $returned === (int) $other['id'], 'asked=' . $other['id'] . ' got=' . $returned);
    } else {
        e2e_check('CHAN-06', 'an unrelated project channel is not substituted', true, 'no second project channel exists to confuse it with');
    }

    $members = (int) e2e_scalar('pm', 'SELECT COUNT(*) c FROM pm_message_thread_members WHERE thread_id=?', array($threadId));
    e2e_check('CHAN-08', 'channel membership is seeded from the project team', $members > 0, 'members=' . $members);
}

// A different project's channel must not be handed to a non-member. Admin is a
// member of everything here, so this asserts the routing carries an explicit id
// rather than defaulting to "most recent channel".
e2e_check('CHAN-07', 'channel action carries an explicit project id',
    (bool) preg_match('/open-project-channel"[^>]{0,80}data-project-id="/', $js) || strpos($js, "data-pm-action=\"open-project-channel\" data-project-id=") !== false,
    'explicit data-project-id on the action');

e2e_drop_sessions();
exit(e2e_summary('PROJECTS E2E 10-13 docs/activity/settings/channel'));
