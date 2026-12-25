<?php
/**
 * Cleanup + verification for the Projects end-to-end run.
 *
 * Scope discipline: nothing is deleted by date, name pattern or "recently
 * created". Deletion is driven by the temporary project id this run created and
 * by ids explicitly tracked in run_state.json. Rows belonging to the three
 * pre-existing projects are never touched, and the pre-test snapshot is
 * re-compared afterwards to prove it.
 */
require __DIR__ . '/lib.php';

$state = e2e_state_load();
$projectId = (int) ($state['notes']['project_id'] ?? 0);
$code = (string) ($state['notes']['project_code'] ?? '');
$baseline = $state['baseline_projects'] ?? array();

echo "=== PMS Projects E2E - cleanup ===\n";
echo 'prefix     : ' . ($state['prefix'] ?? '?') . "\n";
echo "project id : $projectId  ($code)\n";
echo 'baseline   : projects ' . implode(',', $baseline) . " must survive\n\n";

if ($projectId <= 0) {
    echo "No temporary project recorded; only sessions will be dropped.\n";
}
if ($projectId > 0 && in_array($projectId, array_map('intval', $baseline), true)) {
    exit("REFUSING: tracked id $projectId is a pre-existing project.\n");
}

$deleted = array();
$db = e2e_db('pm');

// ---------------------------------------------------------------------------
// 1. Child rows reachable from the temporary project.
//
// Work item children key on work_item_id, so resolve those ids first; the same
// for meetings, documents and milestones. Order matters only for readability -
// there are no FK cascades to rely on here.
// ---------------------------------------------------------------------------
function e2e_ids(string $sql, array $p = array()): array
{
    return array_map('intval', array_column(e2e_rows('pm', $sql, $p), 'id'));
}

function e2e_del(string $table, string $column, array $ids, array &$deleted): void
{
    if (!$ids) {
        return;
    }
    $exists = e2e_scalar('pm', "SELECT COUNT(*) c FROM information_schema.tables
                                WHERE table_schema='project_management_db' AND table_name=?", array($table));
    if (!$exists) {
        return;
    }
    $col = e2e_scalar('pm', "SELECT COUNT(*) c FROM information_schema.columns
                             WHERE table_schema='project_management_db' AND table_name=? AND column_name=?", array($table, $column));
    if (!$col) {
        return;
    }
    $in = implode(',', array_map('intval', $ids));
    $db = e2e_db('pm');
    $db->query("DELETE FROM `$table` WHERE `$column` IN ($in)");
    if ($db->affected_rows > 0) {
        $deleted[$table] = ($deleted[$table] ?? 0) + $db->affected_rows;
    }
}

if ($projectId > 0) {
    $workIds     = e2e_ids('SELECT id FROM pm_work_items WHERE project_id=?', array($projectId));
    $milestoneIds= e2e_ids('SELECT id FROM pm_milestones WHERE project_id=?', array($projectId));
    $meetingIds  = e2e_ids('SELECT id FROM pm_meetings WHERE project_id=?', array($projectId));
    $documentIds = e2e_ids('SELECT id FROM pm_documents WHERE project_id=?', array($projectId));

    printf("resolved children: work=%d milestones=%d meetings=%d documents=%d\n\n",
        count($workIds), count($milestoneIds), count($meetingIds), count($documentIds));

    // Files on disk, captured before the owning rows disappear. Uploads land
    // under files/users/<id>/pms/... and are keyed by storage_reference; the
    // document tree versions itself in pm_documents rather than a side table.
    $files = array();
    foreach ($documentIds as $did) {
        foreach (e2e_rows('pm', 'SELECT storage_reference FROM pm_documents WHERE id=? OR root_document_id=?', array($did, $did)) as $v) {
            if (trim((string) $v['storage_reference']) !== '') {
                $files[] = $v['storage_reference'];
            }
        }
    }
    $commentIds = e2e_ids('SELECT id FROM pm_comments WHERE project_id=?', array($projectId));
    if ($commentIds) {
        $in = implode(',', $commentIds);
        foreach (e2e_rows('pm', "SELECT storage_reference FROM pm_comment_attachments WHERE comment_id IN ($in) OR project_id=" . $projectId) as $v) {
            if (trim((string) $v['storage_reference']) !== '') {
                $files[] = $v['storage_reference'];
            }
        }
    }
    $files = array_values(array_unique($files));
    e2e_note('files_to_remove', $files);

    // Work-item children.
    foreach (array('pm_work_item_comments', 'pm_work_item_attachments', 'pm_work_item_checklists',
                   'pm_work_item_checklist_items', 'pm_work_item_watchers', 'pm_work_item_tags',
                   'pm_work_item_labels', 'pm_work_item_acceptance_criteria', 'pm_work_item_definition_of_done',
                   'pm_work_item_relationships', 'pm_work_item_history', 'pm_work_item_custom_field_values',
                   'pm_timesheet_entries', 'pm_timesheets') as $t) {
        e2e_del($t, 'work_item_id', $workIds, $deleted);
    }
    foreach (array('pm_work_item_relationships') as $t) {
        e2e_del($t, 'related_work_item_id', $workIds, $deleted);
    }

    // Meeting children.
    foreach (array('pm_meeting_attendees', 'pm_meeting_action_items', 'pm_meeting_decisions',
                   'pm_meeting_minutes', 'pm_meeting_notes') as $t) {
        e2e_del($t, 'meeting_id', $meetingIds, $deleted);
    }

    // Document children.
    foreach (array('pm_document_versions', 'pm_document_access_log', 'pm_document_shares') as $t) {
        e2e_del($t, 'document_id', $documentIds, $deleted);
    }

    // Milestone children.
    foreach (array('pm_milestone_work_items', 'pm_milestone_history') as $t) {
        e2e_del($t, 'milestone_id', $milestoneIds, $deleted);
    }

    // Everything else that keys directly on project_id.
    $projectScoped = e2e_rows('pm', "SELECT c.table_name AS t FROM information_schema.columns c
                                     JOIN information_schema.tables tb
                                       ON tb.table_schema=c.table_schema AND tb.table_name=c.table_name
                                     WHERE c.table_schema='project_management_db'
                                       AND c.column_name='project_id' AND c.table_name LIKE 'pm\\_%'
                                     ORDER BY c.table_name");
    foreach ($projectScoped as $row) {
        $t = $row['t'];
        if ($t === 'pm_projects') {
            continue;
        }
        e2e_del($t, 'project_id', array($projectId), $deleted);
    }

    // Messaging: the project channel is created lazily and keys on
    // (thread_type='project', source_id), not a project_id column.
    $threadIds = e2e_ids("SELECT id FROM pm_message_threads WHERE thread_type='project' AND source_id=?", array($projectId));
    if ($threadIds) {
        foreach (array('pm_message_thread_members', 'pm_message_contexts', 'pm_message_mentions',
                       'pm_message_reactions', 'pm_message_pins', 'pm_message_saves',
                       'pm_message_reminders', 'pm_message_attachments', 'pm_messages') as $t) {
            e2e_del($t, 'thread_id', $threadIds, $deleted);
        }
        // last_message_id points into pm_messages, so clear the thread last.
        $in = implode(',', $threadIds);
        $db->query("DELETE FROM pm_message_threads WHERE id IN ($in)");
        if ($db->affected_rows > 0) {
            $deleted['pm_message_threads'] = $db->affected_rows;
        }
    }

    // Finally the project itself.
    $db->query('DELETE FROM pm_projects WHERE id=' . $projectId);
    if ($db->affected_rows > 0) {
        $deleted['pm_projects'] = $db->affected_rows;
    }

    // Files on disk, plus the now-empty per-comment attachment directories the
    // upload path creates.
    $root = realpath(__DIR__ . '/../../../');
    $removedFiles = 0;
    $dirs = array();
    foreach ($files as $rel) {
        // storage_reference is stored relative to the files/ upload root, but
        // older rows may already include it, so try both shapes.
        $norm = ltrim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, $rel), DIRECTORY_SEPARATOR);
        $candidates = array(
            $root . DIRECTORY_SEPARATOR . 'files' . DIRECTORY_SEPARATOR . $norm,
            $root . DIRECTORY_SEPARATOR . $norm,
            $rel,
        );
        foreach ($candidates as $cand) {
            if (is_file($cand)) {
                $dirs[] = dirname($cand);
                @unlink($cand);
                $removedFiles++;
                break;
            }
        }
    }
    // Remove directories only while they are empty, deepest first, and never
    // above the uploads root.
    foreach (array_unique($dirs) as $dir) {
        for ($i = 0; $i < 3; $i++) {
            if (!is_dir($dir) || strpos($dir, $root . DIRECTORY_SEPARATOR . 'files') !== 0) {
                break;
            }
            if (count(scandir($dir)) > 2) {
                break;
            }
            @rmdir($dir);
            $dir = dirname($dir);
        }
    }
    e2e_note('files_removed', $removedFiles);
}

$droppedSessions = e2e_drop_sessions();

// ---------------------------------------------------------------------------
echo "=== rows deleted ===\n";
if (!$deleted) {
    echo "  (none)\n";
}
$totalDeleted = 0;
foreach ($deleted as $t => $n) {
    printf("  %-42s %d\n", $t, $n);
    $totalDeleted += $n;
}
printf("  %-42s %d\n", 'TOTAL', $totalDeleted);
printf("  %-42s %d\n", 'forged sessions dropped', $droppedSessions);
printf("  %-42s %d\n", 'files removed from disk', (int) (e2e_state_load()['notes']['files_removed'] ?? 0));

// ---------------------------------------------------------------------------
echo "\n=== verification against the pre-test snapshot ===\n";
$snapshot = $state['snapshot'] ?? array();
$drift = array();
foreach ($snapshot as $table => $before) {
    $now = (int) e2e_scalar('pm', "SELECT COUNT(*) c FROM `$table`");
    if ($now !== (int) $before['count']) {
        $drift[$table] = array('before' => (int) $before['count'], 'after' => $now);
    }
}
if (!$drift) {
    echo "  every pm_ table matches its pre-test row count\n";
} else {
    foreach ($drift as $t => $d) {
        printf("  DRIFT  %-40s before=%d after=%d (%+d)\n", $t, $d['before'], $d['after'], $d['after'] - $d['before']);
    }
}

$codeGone = $code === '' || (int) e2e_scalar('pm', 'SELECT COUNT(*) c FROM pm_projects WHERE project_code=?', array($code)) === 0;
$titleGone = (int) e2e_scalar('pm', 'SELECT COUNT(*) c FROM pm_projects WHERE title LIKE ?', array('PMS-TEST-PROJECT-E2E-%')) === 0;
$projGone = $projectId <= 0 || (int) e2e_scalar('pm', 'SELECT COUNT(*) c FROM pm_projects WHERE id=?', array($projectId)) === 0;
$survivors = e2e_ids('SELECT id FROM pm_projects ORDER BY id');

printf("  temporary project code absent : %s\n", $codeGone ? 'yes' : 'NO');
printf("  temporary project title absent: %s\n", $titleGone ? 'yes' : 'NO');
printf("  temporary project row absent  : %s\n", $projGone ? 'yes' : 'NO');
printf("  surviving projects            : %s (baseline %s)\n", implode(',', $survivors), implode(',', $baseline));

// Orphan sweep: any child row still pointing at the deleted project id.
$orphans = array();
if ($projectId > 0) {
    $scoped = e2e_rows('pm', "SELECT table_name AS t FROM information_schema.columns
                              WHERE table_schema='project_management_db' AND column_name='project_id' AND table_name LIKE 'pm\\_%'");
    foreach ($scoped as $row) {
        if ($row['t'] === 'pm_projects') {
            continue;
        }
        $n = (int) e2e_scalar('pm', "SELECT COUNT(*) c FROM `{$row['t']}` WHERE project_id=" . $projectId);
        if ($n > 0) {
            $orphans[$row['t']] = $n;
        }
    }
}
if ($orphans) {
    echo "  ORPHANS still referencing the deleted project:\n";
    foreach ($orphans as $t => $n) {
        printf("    %-40s %d\n", $t, $n);
    }
} else {
    echo "  no orphan rows reference the deleted project\n";
}

// Storage comparison.
echo "\n=== storage ===\n";
$storageClean = true;
foreach (($state['storage'] ?? array()) as $rel => $info) {
    $n = 0;
    if (is_dir($info['path'])) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($info['path'], FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile()) {
                $n++;
            }
        }
    }
    printf("  %-34s before=%d after=%d %s\n", $rel, $info['files'], $n, $n === (int) $info['files'] ? '' : '<- DRIFT');
    if ($n !== (int) $info['files']) {
        $storageClean = false;
    }
}

$clean = !$drift && $codeGone && $titleGone && $projGone && !$orphans && $storageClean
    && array_map('intval', $survivors) === array_map('intval', $baseline);

echo "\n" . str_repeat('=', 100) . "\n";
echo 'CLEANUP RESULT: ' . ($clean ? 'CLEAN' : 'NOT CLEAN') . "\n";
echo str_repeat('=', 100) . "\n";

$final = e2e_state_load();
$final['cleanup'] = array(
    'deleted'   => $deleted,
    'total'     => $totalDeleted,
    'drift'     => $drift,
    'orphans'   => $orphans,
    'survivors' => $survivors,
    'clean'     => $clean,
    'at'        => date('c'),
);
e2e_state_save($final);

exit($clean ? 0 : 1);
