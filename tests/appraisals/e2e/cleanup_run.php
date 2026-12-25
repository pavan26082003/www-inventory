<?php
/**
 * Delete ONLY manifest-tracked E2E rows when --clean is passed.
 * Default: --dry-run prints candidates.
 */
declare(strict_types=1);

$root = require __DIR__ . '/bootstrap.php';

use Config\HRMS_Database;

$argv = $_SERVER['argv'] ?? array();
$dryRun = !in_array('--clean', $argv, true);
$runIdArg = '';
foreach ($argv as $i => $arg) {
    if ($arg === '--run-id' && isset($argv[$i + 1])) {
        $runIdArg = trim((string) $argv[$i + 1]);
    }
}

$runIdFile = $root . '/writable/appraisals-e2e/CURRENT_RUN_ID.txt';
$runId = $runIdArg !== '' ? $runIdArg : (is_file($runIdFile) ? trim((string) file_get_contents($runIdFile)) : '');
if ($runId === '') {
    fwrite(STDERR, "RUN_ID not found.\n");
    exit(1);
}

$manifestPath = $root . '/writable/appraisals-e2e/' . $runId . '/manifest.json';
if (!is_file($manifestPath)) {
    fwrite(STDERR, "Manifest not found: {$manifestPath}\n");
    exit(1);
}

$manifest = json_decode((string) file_get_contents($manifestPath), true);
if (!is_array($manifest)) {
    fwrite(STDERR, "Invalid manifest JSON.\n");
    exit(1);
}

$db = HRMS_Database::connect();

function ids(array $manifest, string $key): array
{
    $value = $manifest[$key] ?? array();
    if (!is_array($value)) {
        $value = array($value);
    }
    $out = array();
    foreach ($value as $id) {
        $id = (int) $id;
        if ($id > 0) {
            $out[$id] = $id;
        }
    }
    return array_values($out);
}

function inList(array $ids): string
{
    if (empty($ids)) {
        return '0';
    }
    return implode(',', array_map('intval', $ids));
}

function countBy(mysqli $db, string $table, string $where): int
{
    $sql = "SELECT COUNT(*) AS c FROM {$table} WHERE {$where}";
    $result = $db->query($sql);
    if (!$result) {
        return -1;
    }
    $row = $result->fetch_assoc();
    $result->free();
    return (int) ($row['c'] ?? 0);
}

function deleteBy(mysqli $db, string $table, string $where): int
{
    $sql = "DELETE FROM {$table} WHERE {$where}";
    if (!$db->query($sql)) {
        throw new RuntimeException($db->error . ' SQL: ' . $sql);
    }
    return (int) $db->affected_rows;
}

$groups = array(
    'notification_ids' => array('hrms_appraisal_notifications', 'id'),
    'action_request_ids' => array('hrms_appraisal_action_requests', 'id'),
    'letter_ids' => array('hrms_appraisal_letters', 'id'),
    'acknowledgement_ids' => array('hrms_appraisal_acknowledgements', 'id'),
    'final_result_ids' => array('hrms_appraisal_final_results', 'id'),
    'calibration_adjustment_ids' => array('hrms_appraisal_calibration_adjustments', 'id'),
    'calibration_ids' => array('hrms_appraisal_calibrations', 'id'),
    'approval_step_ids' => array('hrms_appraisal_approval_steps', 'id'),
    'review_answer_ids' => array('hrms_appraisal_review_answers', 'id'),
    'review_ids' => array('hrms_appraisal_reviews', 'id'),
    'evidence_file_ids' => array('hrms_appraisal_evidence_files', 'id'),
    'assignment_ids' => array('hrms_appraisal_assignments', 'id'),
    'reviewer_override_ids' => array('hrms_appraisal_reviewer_overrides', 'id'),
    'cycle_ids' => array('hrms_appraisal_cycles', 'id'),
    'template_question_ids' => array('hrms_appraisal_template_questions', 'id'),
    'question_ids' => array('hrms_appraisal_questions', 'id'),
    'template_section_ids' => array('hrms_appraisal_template_sections', 'id'),
    'template_ids' => array('hrms_appraisal_templates', 'id'),
    'rating_scale_ids' => array('hrms_appraisal_rating_scales', 'id'),
    'weight_profile_ids' => array('hrms_appraisal_weight_profiles', 'id'),
    'user_ids' => array('hrms_users', 'id'),
    'department_ids' => array('hrms_departments', 'id'),
);

$plan = array();
foreach ($groups as $manifestKey => $meta) {
    $list = ids($manifest, $manifestKey);
    if (empty($list)) {
        continue;
    }
    $table = $meta[0];
    $column = $meta[1];
    $where = "{$column} IN (" . inList($list) . ")";
    $plan[] = array(
        'manifest_key' => $manifestKey,
        'table' => $table,
        'where' => $where,
        'count' => countBy($db, $table, $where),
        'ids' => $list,
    );
}

// User roles for manifest users (not listed separately in manifest)
$userIds = ids($manifest, 'user_ids');
if (!empty($userIds)) {
    $where = 'user_id IN (' . inList($userIds) . ')';
    array_splice($plan, -2, 0, array(array(
        'manifest_key' => 'user_role_rows',
        'table' => 'hrms_user_roles',
        'where' => $where,
        'count' => countBy($db, 'hrms_user_roles', $where),
        'ids' => $userIds,
    )));
}

// Recommendation rows tied to assignments
$assignmentIds = ids($manifest, 'assignment_ids');
if (!empty($assignmentIds)) {
    $where = 'assignment_id IN (' . inList($assignmentIds) . ')';
    array_splice($plan, 6, 0, array(array(
        'manifest_key' => 'recommendation_rows',
        'table' => 'hrms_appraisal_recommendations',
        'where' => $where,
        'count' => countBy($db, 'hrms_appraisal_recommendations', $where),
        'ids' => $assignmentIds,
    )));
}

echo ($dryRun ? 'DRY-RUN' : 'CLEAN') . " manifest cleanup for RUN_ID={$runId}\n";
echo str_repeat('-', 60) . "\n";
$totalCandidates = 0;
foreach ($plan as $step) {
    $count = (int) $step['count'];
    $totalCandidates += max(0, $count);
    echo sprintf("%-28s %-36s %6d\n", $step['manifest_key'], $step['table'], $count);
}
echo str_repeat('-', 60) . "\n";
echo "Total candidate rows: {$totalCandidates}\n";

if ($dryRun) {
    echo "Pass --clean to delete manifest IDs only.\n";
    exit(0);
}

$deleted = 0;
$db->begin_transaction();
try {
    foreach ($plan as $step) {
        if ((int) $step['count'] <= 0) {
            continue;
        }
        $deleted += deleteBy($db, $step['table'], $step['where']);
    }
    $db->commit();
} catch (Throwable $e) {
    $db->rollback();
    fwrite(STDERR, 'Cleanup failed: ' . $e->getMessage() . "\n");
    exit(1);
}

echo "Deleted rows: {$deleted}\n";

// Verify no RUN_ID-tagged leftovers in core tables
$patterns = array(
    "SELECT COUNT(*) AS c FROM hrms_departments WHERE department_name LIKE '%{$runId}%' OR department_code LIKE '%{$runId}%'",
    "SELECT COUNT(*) AS c FROM hrms_users WHERE display_name LIKE '%{$runId}%' OR employee_code LIKE '%{$runId}%' OR work_email LIKE '%{$runId}%'",
    "SELECT COUNT(*) AS c FROM hrms_appraisal_cycles WHERE cycle_name LIKE '%{$runId}%' OR cycle_code LIKE '%{$runId}%'",
    "SELECT COUNT(*) AS c FROM hrms_appraisal_templates WHERE template_name LIKE '%{$runId}%' OR template_code LIKE '%{$runId}%'",
);
$leftover = 0;
foreach ($patterns as $sql) {
    $result = $db->query($sql);
    if ($result) {
        $row = $result->fetch_assoc();
        $leftover += (int) ($row['c'] ?? 0);
        $result->free();
    }
}
echo "RUN_ID leftover probe count: {$leftover}\n";
exit($leftover > 0 ? 2 : 0);
