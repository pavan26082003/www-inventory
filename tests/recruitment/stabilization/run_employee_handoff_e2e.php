<?php
/**
 * Controlled live-local Employee Master handoff regression.
 *
 * Creates one disposable Recruitment candidate and one employee, verifies the
 * current assignment/reporting manager and idempotent replay, then removes all
 * fixture-owned rows. Nothing is written unless both confirmation flags exist.
 * PHP 7.4 compatible.
 */

$root = dirname(__DIR__, 3);
if (!defined('FCPATH')) { define('FCPATH', $root . DIRECTORY_SEPARATOR); }
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Services\HRMS\Employees\RecruitmentEmployeeHandoffService;
use Config\HRMS_Database;

$write = in_array('--write-fixtures', $argv, true);
$confirmed = in_array('--confirm-live-local', $argv, true);
if (!$write || !$confirmed) {
    fwrite(STDERR, "Refusing database writes. Use --write-fixtures --confirm-live-local.\n");
    exit(2);
}

function rhe_one(mysqli $db, string $sql, array $params = array()): array
{
    $stmt = $db->prepare($sql);
    if (!$stmt) { throw new RuntimeException('Unable to prepare fixture query.'); }
    if (!empty($params)) {
        $values = array_values($params);
        $types = str_repeat('s', count($values));
        $bind = array($types);
        foreach ($values as $index => $value) { $bind[] = &$values[$index]; }
        call_user_func_array(array($stmt, 'bind_param'), $bind);
    }
    if (!$stmt->execute()) { $message = $stmt->error; $stmt->close(); throw new RuntimeException($message); }
    $result = $stmt->get_result();
    $row = $result ? ($result->fetch_assoc() ?: array()) : array();
    $stmt->close();
    return $row;
}

function rhe_exec(mysqli $db, string $sql, array $params = array()): int
{
    $stmt = $db->prepare($sql);
    if (!$stmt) { throw new RuntimeException('Unable to prepare fixture statement.'); }
    if (!empty($params)) {
        $values = array_values($params);
        $types = str_repeat('s', count($values));
        $bind = array($types);
        foreach ($values as $index => $value) { $bind[] = &$values[$index]; }
        call_user_func_array(array($stmt, 'bind_param'), $bind);
    }
    if (!$stmt->execute()) { $message = $stmt->error; $stmt->close(); throw new RuntimeException($message); }
    $affected = (int) $stmt->affected_rows;
    $stmt->close();
    return $affected;
}

function rhe_check(bool $condition, string $label): void
{
    if (!$condition) { throw new RuntimeException($label); }
    echo '[PASS] ' . $label . PHP_EOL;
}

$db = HRMS_Database::connect();
$suffix = strtolower(bin2hex(random_bytes(5)));
$candidateId = 0;
$employeeId = 0;
$failed = false;

try {
    $org = rhe_one($db,
        "SELECT u.brand_id,u.id manager_id,u.branch_id,u.department_id,u.designation_id
         FROM hrms_users u
         JOIN hrms_branches b ON b.id=u.branch_id AND b.brand_id=u.brand_id AND b.status='active'
         JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id AND d.status='active'
         JOIN hrms_designations g ON g.id=u.designation_id AND g.brand_id=u.brand_id AND g.status='active'
         WHERE u.user_type='employee' AND u.status='active'
           AND NOT EXISTS (
               SELECT 1 FROM hrms_employee_job_assignments ja
               WHERE ja.brand_id=u.brand_id AND ja.user_id=u.id AND ja.status='active'
           )
         ORDER BY u.id LIMIT 1"
    );
    rhe_check(!empty($org['manager_id']), 'active same-brand manager and placement fixture found');

    $email = 'recruit-handoff-' . $suffix . '@example.invalid';
    rhe_exec($db,
        "INSERT INTO hrms_recruitment_candidates
         (brand_id,first_name,last_name,display_name,email,mobile,source,candidate_status,candidate_lifecycle_status,created_by_user_id,created_at)
         VALUES (?,?,?,?,?,?,'manual','onboarding','active',?,NOW())",
        array((int) $org['brand_id'], 'Recruit', 'Handoff ' . $suffix, 'Recruit Handoff ' . $suffix,
            $email, '900' . substr(preg_replace('/[^0-9]/', '', (string) hexdec(substr($suffix, 0, 7))), 0, 7),
            (int) $org['manager_id'])
    );
    $candidateId = (int) $db->insert_id;
    rhe_check($candidateId > 0, 'disposable Recruitment candidate created');

    $payload = array(
        'candidate_id' => $candidateId,
        'application_id' => 900000 + $candidateId,
        'offer_id' => 910000 + $candidateId,
        'onboarding_id' => 920000 + $candidateId,
        'handoff_id' => 930000 + $candidateId,
        'factor_user_id' => 0,
        'erp_user_id' => 0,
        'branch_id' => (int) $org['branch_id'],
        'department_id' => (int) $org['department_id'],
        'designation_id' => (int) $org['designation_id'],
        'reporting_manager_user_id' => (int) $org['manager_id'],
        'idempotency_key' => hash('sha256', 'recruit-handoff-' . $suffix),
        'employee_code' => 'RH-' . strtoupper($suffix),
        'first_name' => 'Recruit',
        'last_name' => 'Handoff ' . $suffix,
        'display_name' => 'Recruit Handoff ' . $suffix,
        'work_email' => $email,
        'personal_email' => $email,
        'mobile' => '9000000000',
        'joining_date' => date('Y-m-d'),
        'employment_type' => 'full_time',
        'employment_stage' => 'onboarding',
    );

    $service = new RecruitmentEmployeeHandoffService();
    $created = $service->createEmployeeFromRecruitment((int) $org['brand_id'], $payload, (int) $org['manager_id']);
    $employeeId = (int) ($created['employee_id'] ?? 0);
    rhe_check(!empty($created['success']) && !empty($created['created']) && $employeeId > 0,
        'Recruitment handoff creates Employee Master record without eFactor identity');
    rhe_check((int) ($created['assignment_id'] ?? 0) > 0, 'handoff returns persisted assignment id');

    $employee = rhe_one($db,
        "SELECT id,brand_id,branch_id,department_id,designation_id,recruited_from_candidate_id,
                factor_user_id,external_user_id,can_login,status
         FROM hrms_users WHERE id=? AND brand_id=? LIMIT 1",
        array($employeeId, (int) $org['brand_id'])
    );
    rhe_check((int) ($employee['recruited_from_candidate_id'] ?? 0) === $candidateId
        && (int) ($employee['branch_id'] ?? 0) === (int) $org['branch_id']
        && (int) ($employee['department_id'] ?? 0) === (int) $org['department_id']
        && (int) ($employee['designation_id'] ?? 0) === (int) $org['designation_id']
        && (int) ($employee['factor_user_id'] ?? 0) === 0
        && (int) ($employee['external_user_id'] ?? 0) === 0
        && (int) ($employee['can_login'] ?? 1) === 0
        && (string) ($employee['status'] ?? '') === 'active',
        'Employee Master preserves governed placement and keeps digital access disabled');

    $assignment = rhe_one($db,
        "SELECT id,branch_id,department_id,designation_id,reports_to_user_id,status
         FROM hrms_employee_job_assignments
         WHERE brand_id=? AND user_id=? AND status='active'
         ORDER BY effective_from DESC,id DESC LIMIT 1",
        array((int) $org['brand_id'], $employeeId)
    );
    rhe_check((int) ($assignment['id'] ?? 0) === (int) ($created['assignment_id'] ?? 0)
        && (int) ($assignment['reports_to_user_id'] ?? 0) === (int) $org['manager_id'],
        'current assignment preserves reporting manager');

    $replayed = $service->createEmployeeFromRecruitment((int) $org['brand_id'], $payload, (int) $org['manager_id']);
    rhe_check(!empty($replayed['success']) && !empty($replayed['idempotent'])
        && empty($replayed['created']) && (int) ($replayed['employee_id'] ?? 0) === $employeeId
        && (int) ($replayed['assignment_id'] ?? 0) === (int) ($assignment['id'] ?? 0),
        'replayed handoff is idempotent and returns the same employee/assignment');
} catch (Throwable $e) {
    $failed = true;
    fwrite(STDERR, '[FAIL] ' . $e->getMessage() . PHP_EOL);
} finally {
    try {
        if ($employeeId > 0) {
            rhe_exec($db, 'DELETE FROM hrms_employee_job_assignments WHERE user_id=?', array($employeeId));
            rhe_exec($db, 'DELETE FROM hrms_user_roles WHERE user_id=?', array($employeeId));
            rhe_exec($db, "DELETE FROM hrms_audit_logs WHERE record_table='hrms_users' AND record_id=?", array($employeeId));
            rhe_exec($db, 'DELETE FROM hrms_users WHERE id=?', array($employeeId));
        }
        if ($candidateId > 0) {
            rhe_exec($db, 'DELETE FROM hrms_recruitment_candidates WHERE id=?', array($candidateId));
        }
        $residue = rhe_one($db,
            "SELECT
               (SELECT COUNT(*) FROM hrms_users WHERE work_email=?) employee_count,
               (SELECT COUNT(*) FROM hrms_recruitment_candidates WHERE email=?) candidate_count",
            array(isset($email) ? $email : '', isset($email) ? $email : '')
        );
        rhe_check((int) ($residue['employee_count'] ?? 1) === 0
            && (int) ($residue['candidate_count'] ?? 1) === 0,
            'fixture cleanup left no employee or candidate residue');
    } catch (Throwable $cleanupError) {
        $failed = true;
        fwrite(STDERR, '[FAIL] cleanup: ' . $cleanupError->getMessage() . PHP_EOL);
    }
}

exit($failed ? 1 : 0);
