<?php
/** Disposable local-only Employee Master identity/access state regression. */
$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) { define('FCPATH', $root . DIRECTORY_SEPARATOR); }
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Services\HRMS\Employees\EmployeeProfileService;
use App\Services\HRMS\Employees\EmployeeDigitalAccessService;
use Config\HRMS_Database;
use Config\ERP_Database;
use Config\Database;

if (!in_array('--write-fixture', $argv, true)) {
    echo "NOT RUN: pass --write-fixture to create and remove access fixtures.\n";
    exit(0);
}
$hrms = HRMS_Database::connect();
$erp = ERP_Database::connect();
$factor = Database::connect('default', false);
$key = 'ACCESS-FIXTURE-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
$email = strtolower($key) . '@example.invalid';
$employeeId = 0;
$factorId = 0;
$pass = 0;
$fail = 0;
function accessCheck(string $name, bool $ok): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo '[' . ($ok ? 'PASS' : 'FAIL') . '] ' . $name . PHP_EOL;
}
function accessCount(\mysqli $db, string $table): int
{
    return (int) $db->query('SELECT COUNT(*) total FROM ' . $table)->fetch_assoc()['total'];
}
$before = array();
foreach (array('hrms_users','hrms_user_roles','hrms_audit_logs','hrms_employee_invitations') as $table) {
    $before['hrms.' . $table] = accessCount($hrms, $table);
}
foreach (array('erp_users','erp_brand_members','erp_user_module_access','erp_user_roles') as $table) {
    $before['erp.' . $table] = accessCount($erp, $table);
}
$before['factor.users'] = (int) $factor->table('users')->countAllResults();
try {
    $org = $hrms->query("SELECT b.id branch_id,d.id department_id,g.id designation_id
        FROM hrms_branches b JOIN hrms_departments d ON d.brand_id=b.brand_id AND d.status='active'
        JOIN hrms_designations g ON g.brand_id=d.brand_id AND g.department_id=d.id AND g.status='active'
        WHERE b.brand_id=1 AND b.status='active' ORDER BY b.id,d.id,g.id LIMIT 1")->fetch_assoc();
    if (!$org) { throw new RuntimeException('No active brand-1 organization.'); }
    $created = (new EmployeeProfileService())->createEmployee(1, array(
        'employee_code' => $key, 'first_name' => 'Access', 'last_name' => 'Fixture',
        'work_email' => $email, 'mobile' => '9999999988', 'joining_date' => date('Y-m-d'),
        'branch_id' => (int) $org['branch_id'], 'department_id' => (int) $org['department_id'],
        'designation_id' => (int) $org['designation_id'], 'status' => 'active',
    ));
    $employeeId = (int) ($created['employee_id'] ?? 0);
    if ($employeeId <= 0) { throw new RuntimeException((string) ($created['message'] ?? 'Employee creation failed.')); }
    $access = new EmployeeDigitalAccessService();
    $status = $access->status(1, $employeeId);
    accessCheck('OFFLINE_START', $status['identity_status'] === 'not_linked' && $status['hrms_access_status'] === 'no_access');
    accessCheck('CROSS_BRAND_STATUS_DENIED', $access->status(3, $employeeId) === array());
    $status = $access->recordInvitation(1, $employeeId, $email, 0);
    accessCheck('INVITATION_SENT', $status['identity_status'] === 'sent');
    $status = $access->recordInvitation(1, $employeeId, $email, 0);
    accessCheck('INVITATION_RESENT', $status['identity_status'] === 'resent' && (int) $status['invitation']['resend_count'] === 1);
    $access->markRegistered(1, $employeeId);
    accessCheck('REGISTERED', $access->status(1, $employeeId)['identity_status'] === 'registered');
    $factor->table('users')->insert(array(
        'first_name' => 'Access', 'last_name' => 'Fixture', 'email' => $email,
        'phone' => '9999999988', 'password' => password_hash(bin2hex(random_bytes(20)), PASSWORD_BCRYPT),
        'status' => 'active', 'disable_login' => 1, 'deleted' => 0,
    ));
    $factorId = (int) $factor->insertID();
    if ($factorId <= 0) { throw new RuntimeException('Factor fixture insert failed.'); }
    $stmt = $erp->prepare("INSERT INTO erp_users (id,external_user_id,identity_source,email,external_email,
        display_name,user_type,status) VALUES (?,?,'efactor',?,?,'Access Fixture','employee','active')");
    $stmt->bind_param('iiss', $factorId, $factorId, $email, $email);
    if (!$stmt->execute()) { throw new RuntimeException('ERP identity fixture insert failed: ' . $stmt->error); }
    $stmt->close();
    $stmt = $erp->prepare("INSERT INTO erp_brand_members (brand_id,user_id,member_type,member_status)
        VALUES (1,?,'staff','active')");
    $stmt->bind_param('i', $factorId);
    if (!$stmt->execute()) { throw new RuntimeException('ERP member fixture insert failed: ' . $stmt->error); }
    $stmt->close();
    $stmt = $hrms->prepare('UPDATE hrms_users SET factor_user_id=?,external_user_id=?,factor_verified_at=NOW()
        WHERE id=? AND brand_id=1');
    $stmt->bind_param('iii', $factorId, $factorId, $employeeId);
    if (!$stmt->execute()) { throw new RuntimeException('Fixture identity link failed: ' . $stmt->error); }
    $stmt->close();
    $access->markLinked(1, $employeeId);
    $status = $access->status(1, $employeeId);
    accessCheck('LINK_WITHOUT_ACCESS', $status['identity_status'] === 'linked' && $status['hrms_access_status'] === 'no_access');
    $crossBrandDenied = false;
    try { $access->setAccess(3, $employeeId, 'employee', 0); }
    catch (InvalidArgumentException $e) { $crossBrandDenied = true; }
    accessCheck('CROSS_BRAND_WRITE_DENIED', $crossBrandDenied);
    $generalUpdate = (new EmployeeProfileService())->updateEmployee(1, $employeeId,
        array('can_login' => 1, 'factor_user_id' => 987654321, 'first_name' => 'Access'), 0);
    $afterEdit = $access->employee(1, $employeeId);
    accessCheck('GENERAL_EDIT_CANNOT_GRANT_ACCESS_OR_RELINK', !empty($generalUpdate['success'])
        && (int) $afterEdit['can_login'] === 0 && (int) $afterEdit['factor_user_id'] === $factorId);
    $rejected = false;
    try { $access->setAccess(1, $employeeId, 'employee', 0); }
    catch (InvalidArgumentException $e) { $rejected = true; }
    accessCheck('LOGIN_DISABLED_IDENTITY_CANNOT_SIGN_IN', $rejected);
    $factor->table('users')->where('id', $factorId)->update(array('disable_login' => 0));
    $status = $access->setAccess(1, $employeeId, 'employee', 0);
    accessCheck('SELF_SERVICE_ENABLED', $status['hrms_access_status'] === 'employee_self_service');
    $status = $access->setAccess(1, $employeeId, 'manager', 0);
    accessCheck('MANAGER_ENABLED', $status['hrms_access_status'] === 'manager');
    $status = $access->setAccess(1, $employeeId, 'employee', 0);
    $managerActive = $hrms->query("SELECT COUNT(*) total FROM hrms_user_roles ur JOIN hrms_roles r ON r.id=ur.role_id
        WHERE ur.brand_id=1 AND ur.user_id=" . $employeeId . " AND ur.status='active' AND r.role_key='manager'")->fetch_assoc();
    accessCheck('MANAGER_DOWNGRADE_REVOKES_ROLE', $status['hrms_access_status'] === 'employee_self_service'
        && (int) $managerActive['total'] === 0);
    $status = $access->setAccess(1, $employeeId, 'none', 0);
    $erpActive = $erp->query("SELECT COUNT(*) total FROM erp_user_module_access WHERE brand_id=1
        AND user_id=" . $factorId . " AND module_key='hrms' AND access_status='active'")->fetch_assoc();
    accessCheck('DISABLE_PRESERVES_EMPLOYMENT_IDENTITY', $status['employment_status'] === 'active'
        && $status['identity_status'] === 'linked' && $status['hrms_access_status'] === 'no_access'
        && (int) $erpActive['total'] === 0);
} catch (Throwable $e) {
    accessCheck('EXECUTION', false);
    echo $e->getMessage() . PHP_EOL;
} finally {
    if ($employeeId > 0) {
        $hrms->query('DELETE FROM hrms_employee_invitations WHERE brand_id=1 AND employee_id=' . $employeeId);
        $hrms->query("DELETE FROM hrms_audit_logs WHERE brand_id=1 AND record_table IN ('hrms_users','users') AND record_id=" . $employeeId);
        $hrms->query('DELETE FROM hrms_user_roles WHERE brand_id=1 AND user_id=' . $employeeId);
        $hrms->query('DELETE FROM hrms_users WHERE brand_id=1 AND id=' . $employeeId . " AND employee_code='" . $hrms->real_escape_string($key) . "'");
    }
    if ($factorId > 0) {
        $erp->query('DELETE FROM erp_user_roles WHERE brand_id=1 AND user_id=' . $factorId . " AND module_key='hrms'");
        $erp->query('DELETE FROM erp_user_module_access WHERE brand_id=1 AND user_id=' . $factorId . " AND module_key='hrms'");
        $erp->query('DELETE FROM erp_brand_members WHERE brand_id=1 AND user_id=' . $factorId);
        $erp->query('DELETE FROM erp_users WHERE id=' . $factorId . " AND external_email='" . $erp->real_escape_string($email) . "'");
        $factor->table('users')->where('id', $factorId)->where('email', $email)->delete();
    }
    foreach ($before as $keyName => $count) {
        list($database, $table) = explode('.', $keyName, 2);
        $after = $database === 'factor' ? (int) $factor->table('users')->countAllResults()
            : accessCount($database === 'erp' ? $erp : $hrms, $table);
        accessCheck('CLEANUP_' . strtoupper(str_replace('.', '_', $keyName)), $after === $count);
    }
}
echo json_encode(array('PASS' => $pass, 'FAIL' => $fail), JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($fail ? 1 : 0);
