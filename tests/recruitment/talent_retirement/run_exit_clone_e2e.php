<?php

/**
 * Canonical Exit fixture test. Refuses production and writes only to a
 * disposable codex_recruitment_offer_* clone. PHP 7.4 compatible.
 */

$root = dirname(__DIR__, 3);
if (!defined('APPPATH')) { define('APPPATH', $root . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR); }
if (!defined('WRITEPATH')) { define('WRITEPATH', $root . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR); }
require $root . '/tests/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\ExitManagement\ExitManagementModel;
use Config\HRMS_Database;

function tex_record(array &$results, array &$counts, string $case, string $status, string $message, array $evidence = array()): void
{
    $results[] = array('case' => $case, 'status' => $status, 'message' => $message, 'evidence' => $evidence);
    if (!isset($counts[$status])) { $counts[$status] = 0; }
    $counts[$status]++;
    echo '[' . $status . '] ' . $case . ': ' . $message . PHP_EOL;
}

function tex_one(mysqli $db, string $sql, array $params = array()): array
{
    $stmt = $db->prepare($sql);
    if (!$stmt) { throw new RuntimeException('Fixture query could not be prepared.'); }
    if ($params) {
        $values = array_values($params);
        $bind = array(str_repeat('s', count($values)));
        foreach ($values as $index => $value) { $bind[] = &$values[$index]; }
        call_user_func_array(array($stmt, 'bind_param'), $bind);
    }
    if (!$stmt->execute()) { $message = $stmt->error; $stmt->close(); throw new RuntimeException('Fixture query failed: ' . $message); }
    $result = $stmt->get_result();
    $row = $result ? ($result->fetch_assoc() ?: array()) : array();
    $stmt->close();
    return $row;
}

function tex_all(mysqli $db, string $sql, array $params = array()): array
{
    $stmt = $db->prepare($sql);
    if (!$stmt) { throw new RuntimeException('Fixture list query could not be prepared.'); }
    if ($params) {
        $values = array_values($params);
        $bind = array(str_repeat('s', count($values)));
        foreach ($values as $index => $value) { $bind[] = &$values[$index]; }
        call_user_func_array(array($stmt, 'bind_param'), $bind);
    }
    if (!$stmt->execute()) { $message = $stmt->error; $stmt->close(); throw new RuntimeException('Fixture list query failed: ' . $message); }
    $result = $stmt->get_result();
    $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : array();
    $stmt->close();
    return $rows;
}

function tex_exec(mysqli $db, string $sql, array $params = array()): void
{
    $stmt = $db->prepare($sql);
    if (!$stmt) { throw new RuntimeException('Fixture statement could not be prepared.'); }
    if ($params) {
        $values = array_values($params);
        $bind = array(str_repeat('s', count($values)));
        foreach ($values as $index => $value) { $bind[] = &$values[$index]; }
        call_user_func_array(array($stmt, 'bind_param'), $bind);
    }
    if (!$stmt->execute()) { $message = $stmt->error; $stmt->close(); throw new RuntimeException('Fixture statement failed: ' . $message); }
    $stmt->close();
}

function tex_count(mysqli $db, string $table): int
{
    return (int) (tex_one($db, 'SELECT COUNT(*) total FROM `' . str_replace('`', '``', $table) . '`')['total'] ?? 0);
}

function tex_restore(mysqli $db, string $table, int $id, array $row, array $columns): void
{
    $sets = array();
    $values = array();
    foreach ($columns as $column) {
        if (!array_key_exists($column, $row)) { continue; }
        $sets[] = '`' . str_replace('`', '``', $column) . '` = ?';
        $values[] = $row[$column];
    }
    if (!$sets) { return; }
    $values[] = $id;
    tex_exec($db, 'UPDATE `' . str_replace('`', '``', $table) . '` SET ' . implode(', ', $sets) . ' WHERE id = ?', $values);
}

$database = trim((string) getenv('HRMS_DB_DATABASE'));
if (!in_array('--write-fixtures', $argv, true) || strpos($database, 'codex_recruitment_offer_') !== 0 || $database === 'hrms_db') {
    fwrite(STDERR, "Refusing write mode. Use --write-fixtures with a codex_recruitment_offer_* disposable database.\n");
    exit(2);
}

$db = HRMS_Database::connect();
$actual = (string) (tex_one($db, 'SELECT DATABASE() database_name')['database_name'] ?? '');
if ($actual !== $database) { throw new RuntimeException('Disposable database context mismatch.'); }

$results = array();
$counts = array('PASS' => 0, 'FAIL' => 0, 'NOT_RUN' => 0);
$tables = array('hrms_exit_records', 'hrms_exit_checklist_items', 'hrms_audit_logs', 'hrms_talent_activity_timeline');
$baseline = array();
foreach ($tables as $table) { $baseline[$table] = tex_count($db, $table); }
$auditFloor = (int) (tex_one($db, 'SELECT COALESCE(MAX(id),0) max_id FROM hrms_audit_logs')['max_id'] ?? 0);
$exitId = 0;
$employee = array();
$assignments = array();
$cleanupError = '';
$startedAt = date('Y-m-d H:i:s');

try {
    $columnReady = (int) (tex_one($db, "SELECT COUNT(*) total FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_checklist_items' AND COLUMN_NAME='assigned_department_id'")['total'] ?? 0) === 1;
    if (!$columnReady) { throw new RuntimeException('Reviewed Exit department-assignment SQL is not applied to the disposable clone.'); }

    $employee = tex_one($db, "SELECT u.* FROM hrms_users u
        WHERE u.brand_id=1 AND u.user_type='employee' AND u.status='active'
          AND EXISTS (SELECT 1 FROM hrms_employee_position_assignments a WHERE a.brand_id=u.brand_id AND a.employee_id=u.id AND a.status='active' AND a.is_primary=1)
          AND NOT EXISTS (SELECT 1 FROM hrms_exit_records e WHERE e.brand_id=u.brand_id AND e.user_id=u.id AND e.status NOT IN ('completed','rejected','cancelled'))
        ORDER BY u.id LIMIT 1");
    $employeeId = (int) ($employee['id'] ?? 0);
    $departmentId = (int) ($employee['department_id'] ?? 0);
    if ($employeeId <= 0 || $departmentId <= 0) { throw new RuntimeException('Clone lacks an eligible assigned employee fixture.'); }
    $assignments = tex_all($db, "SELECT * FROM hrms_employee_position_assignments WHERE brand_id=1 AND employee_id=? AND status='active' AND is_primary=1 ORDER BY id", array($employeeId));
    $otherDepartment = tex_one($db, 'SELECT id FROM hrms_departments WHERE brand_id=1 AND id<>? ORDER BY id LIMIT 1', array($departmentId));
    $otherDepartmentId = (int) ($otherDepartment['id'] ?? 0);
    if ($otherDepartmentId <= 0) { throw new RuntimeException('Clone lacks a second department for isolation testing.'); }

    $model = new ExitManagementModel();
    $nonEmployee = tex_one($db, "SELECT id FROM hrms_users WHERE brand_id=1 AND user_type<>'employee' AND status='active' ORDER BY id LIMIT 1");
    $nonEmployeeBlocked = true;
    if (!empty($nonEmployee['id'])) {
        $nonEmployeeBlocked = false;
        try { $model->createExitRecord(1, $employeeId, array('user_id' => (int) $nonEmployee['id'], 'requested_last_working_date' => date('Y-m-d', strtotime('+30 days')))); }
        catch (InvalidArgumentException $e) { $nonEmployeeBlocked = true; }
    }
    tex_record($results, $counts, 'EMPLOYEE_ONLY_CASE_CREATION', $nonEmployeeBlocked ? 'PASS' : 'FAIL', $nonEmployeeBlocked ? 'Non-employee accounts cannot enter the Exit workflow.' : 'A non-employee Exit case was accepted.');

    $crossBrandBlocked = false;
    try { $model->createExitRecord(2, $employeeId, array('user_id' => $employeeId, 'requested_last_working_date' => date('Y-m-d', strtotime('+30 days')))); }
    catch (InvalidArgumentException $e) { $crossBrandBlocked = true; }
    tex_record($results, $counts, 'EXIT_CROSS_BRAND_CREATE', $crossBrandBlocked ? 'PASS' : 'FAIL', $crossBrandBlocked ? 'A brand-1 employee could not be referenced by brand 2.' : 'Cross-brand employee reference was accepted.');

    $lastWorkingDate = date('Y-m-d', strtotime('+30 days'));
    $created = $model->createExitRecord(1, $employeeId, array(
        'user_id' => $employeeId,
        'exit_type' => 'resignation',
        'requested_last_working_date' => $lastWorkingDate,
        'reason' => 'CODX_EXIT disposable clone fixture.',
    ));
    $exitId = (int) ($created['id'] ?? 0);
    if ($exitId <= 0) { throw new RuntimeException('Canonical Exit model did not return a fixture ID.'); }
    $timelineWritten = $model->createTimeline(1, 'exit_record', $exitId, 'exit.created', 'Exit record created', 'Disposable clone fixture.', $employeeId);
    tex_record($results, $counts, 'EXIT_TIMELINE_OWNER', $timelineWritten ? 'PASS' : 'FAIL', $timelineWritten ? 'Canonical Exit writes its retained lifecycle timeline entry.' : 'Exit timeline write failed.');

    $duplicateBlocked = false;
    try { $model->createExitRecord(1, $employeeId, array('user_id' => $employeeId, 'requested_last_working_date' => $lastWorkingDate)); }
    catch (LogicException $e) { $duplicateBlocked = true; }
    tex_record($results, $counts, 'DUPLICATE_ACTIVE_EXIT', $duplicateBlocked ? 'PASS' : 'FAIL', $duplicateBlocked ? 'A second active case for the employee was rejected.' : 'Duplicate active Exit case was accepted.');

    $prematureBlocked = false;
    try { $model->completeExitRecord(1, $exitId, $employeeId, array()); }
    catch (LogicException $e) { $prematureBlocked = true; }
    tex_record($results, $counts, 'PREMATURE_EXIT_COMPLETION', $prematureBlocked ? 'PASS' : 'FAIL', $prematureBlocked ? 'Completion before clearance/settlement was rejected.' : 'Premature completion was accepted.');

    $items = $model->getExitChecklist(1, $exitId);
    if (count($items) < 2) { throw new RuntimeException('Exit fixture requires at least two checklist tasks.'); }
    $assignedItemId = (int) $items[0]['id'];
    $otherItemId = (int) $items[1]['id'];
    tex_exec($db, 'UPDATE hrms_exit_checklist_items SET assigned_to_user_id=NULL, assigned_department_id=? WHERE exit_record_id=? AND brand_id=1', array($otherDepartmentId, $exitId));
    tex_exec($db, 'UPDATE hrms_exit_checklist_items SET assigned_department_id=? WHERE id=? AND brand_id=1', array($departmentId, $assignedItemId));
    $taskCases = $model->getDepartmentTaskCases(1, $employeeId, $departmentId);
    $onlyAssigned = count($taskCases) === 1 && count((array) ($taskCases[0]['checklist'] ?? array())) === 1
        && (int) $taskCases[0]['checklist'][0]['id'] === $assignedItemId
        && $model->canManageDepartmentTask(1, $assignedItemId, $employeeId, $departmentId)
        && !$model->canManageDepartmentTask(1, $otherItemId, $employeeId, $departmentId);
    $sensitiveKeys = array('exit_type','reason','requested_last_working_date','approved_last_working_date','rehire_eligibility','rehire_note','work_email','mobile');
    $sensitiveAbsent = true;
    foreach ($sensitiveKeys as $key) { if (array_key_exists($key, $taskCases[0] ?? array())) { $sensitiveAbsent = false; } }
    tex_record($results, $counts, 'DEPARTMENT_TASK_ISOLATION', ($onlyAssigned && $sensitiveAbsent) ? 'PASS' : 'FAIL', ($onlyAssigned && $sensitiveAbsent) ? 'Department portal returned only its assigned task and no resignation, investigation, rehire, or contact details.' : 'Department task scope leaked a task or sensitive Exit field.', array('only_assigned' => $onlyAssigned, 'sensitive_absent' => $sensitiveAbsent, 'case_count' => count($taskCases), 'checklist_count' => count((array) ($taskCases[0]['checklist'] ?? array())), 'returned_keys' => array_keys($taskCases[0] ?? array())));

    $model->approveExitRecord(1, $exitId, $employeeId, array('approved_last_working_date' => $lastWorkingDate));
    $model->startExitClearance(1, $exitId, $employeeId, array());
    foreach ($model->getExitChecklist(1, $exitId) as $item) {
        $model->updateExitChecklistItem(1, (int) $item['id'], $employeeId, array('status' => 'completed', 'notes' => 'CODX_EXIT fixture complete.'));
    }
    $model->markExitSettlementPending(1, $exitId, $employeeId, array());
    $completed = $model->completeExitRecord(1, $exitId, $employeeId, array('approved_last_working_date' => $lastWorkingDate));
    $employeeAfter = tex_one($db, 'SELECT * FROM hrms_users WHERE id=? AND brand_id=1', array($employeeId));
    $assignmentAfter = tex_all($db, 'SELECT * FROM hrms_employee_position_assignments WHERE brand_id=1 AND employee_id=? AND is_primary=1 ORDER BY id', array($employeeId));
    $released = true;
    foreach ($assignments as $before) {
        $matched = array();
        foreach ($assignmentAfter as $candidate) { if ((int) $candidate['id'] === (int) $before['id']) { $matched = $candidate; break; } }
        if (($matched['status'] ?? '') !== 'ended' || ($matched['effective_to'] ?? '') !== $lastWorkingDate) { $released = false; }
    }
    $handoffOk = (string) ($completed['status'] ?? '') === 'completed'
        && (string) ($employeeAfter['status'] ?? '') === 'resigned'
        && (!array_key_exists('employment_stage', $employeeAfter) || (string) $employeeAfter['employment_stage'] === 'exited')
        && $released;
    tex_record($results, $counts, 'EXIT_EMPLOYEE_MASTER_HANDOFF', $handoffOk ? 'PASS' : 'FAIL', $handoffOk ? 'Exit completed only after all tasks and Employee Master ended active primary assignments.' : 'Employee lifecycle or assignment release did not complete correctly.');

    $crossBrandRead = $model->getExitById(2, $exitId);
    tex_record($results, $counts, 'EXIT_CROSS_BRAND_READ', empty($crossBrandRead) ? 'PASS' : 'FAIL', empty($crossBrandRead) ? 'Brand 2 could not read the brand-1 Exit fixture.' : 'Cross-brand Exit read returned data.');
} catch (Throwable $e) {
    tex_record($results, $counts, 'EXIT_CLONE_E2E', 'FAIL', 'Unexpected Exit fixture exception.', array('exception' => get_class($e), 'message' => $e->getMessage()));
} finally {
    try {
        if ($exitId > 0) {
            tex_exec($db, "DELETE FROM hrms_talent_activity_timeline WHERE brand_id=1 AND entity_type='exit_record' AND entity_id=?", array($exitId));
            tex_exec($db, 'DELETE FROM hrms_exit_checklist_items WHERE brand_id=1 AND exit_record_id=?', array($exitId));
            tex_exec($db, 'DELETE FROM hrms_exit_records WHERE brand_id=1 AND id=?', array($exitId));
        }
        if (!empty($employee['id'])) {
            tex_restore($db, 'hrms_users', (int) $employee['id'], $employee, array('status','employment_stage','exit_date','updated_at'));
        }
        foreach ($assignments as $assignment) {
            tex_restore($db, 'hrms_employee_position_assignments', (int) $assignment['id'], $assignment, array('status','effective_to','reason','updated_by_user_id','updated_at'));
        }
        tex_exec($db, "DELETE FROM hrms_audit_logs WHERE id>? AND brand_id=1 AND created_at>=? AND action_key IN ('employee.position_assignment_ended','employee.lifecycle.exited')", array($auditFloor, $startedAt));
    } catch (Throwable $e) {
        $cleanupError = get_class($e) . ': ' . $e->getMessage();
    }
}

$after = array();
foreach ($tables as $table) { $after[$table] = tex_count($db, $table); }
$employeeRestored = true;
if (!empty($employee['id'])) {
    $restored = tex_one($db, 'SELECT * FROM hrms_users WHERE id=? AND brand_id=1', array((int) $employee['id']));
    foreach (array('status','employment_stage','exit_date') as $column) {
        if (array_key_exists($column, $employee) && (string) ($restored[$column] ?? '') !== (string) ($employee[$column] ?? '')) { $employeeRestored = false; }
    }
}
$cleanupOk = $cleanupError === '' && $baseline === $after && $employeeRestored;
tex_record($results, $counts, 'EXIT_FIXTURE_CLEANUP', $cleanupOk ? 'PASS' : 'FAIL', $cleanupOk ? 'Exit fixture counts and Employee Master state returned to clone baseline.' : 'Exit fixture cleanup did not restore the clone baseline.', array('cleanup_error' => $cleanupError, 'baseline' => $baseline, 'after' => $after, 'employee_restored' => $employeeRestored));

$payload = array('generated_at' => date(DATE_ATOM), 'database' => $actual, 'counts' => $counts, 'results' => $results, 'baseline' => $baseline, 'after_cleanup' => $after);
$outputDir = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'talent-retirement-audit';
if (!is_dir($outputDir)) { mkdir($outputDir, 0775, true); }
$output = $outputDir . DIRECTORY_SEPARATOR . 'exit-clone-e2e-latest.json';
file_put_contents($output, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo json_encode(array('counts' => $counts, 'evidence' => $output), JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit(($counts['FAIL'] ?? 0) > 0 ? 1 : 0);
