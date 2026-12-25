<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) { define('FCPATH', $root . DIRECTORY_SEPARATOR); }
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Models\HRMS\Performance\PerformanceModel;
use Config\ERP_Database;
use Config\HRMS_Database;

function pfodRows(mysqli $db, string $sql): array
{
    $result = $db->query($sql);
    if (!$result) { throw new RuntimeException($db->error); }
    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
    return $rows;
}

function pfodPass(string $label, bool $passed, string $detail = ''): void
{
    if (!$passed) { throw new RuntimeException($label . ($detail !== '' ? ': ' . $detail : '')); }
    echo 'PASS ' . $label . ($detail !== '' ? ' - ' . $detail : '') . PHP_EOL;
}

try {
    $brandId = 1;
    $hrms = HRMS_Database::connect();
    $erp = ERP_Database::connect();
    $factor = new mysqli('127.0.0.1', 'root', getenv('HRMS_DB_PASSWORD') !== false ? (string) getenv('HRMS_DB_PASSWORD') : 'mysql', 'factor_db2', 3306);
    if ($factor->connect_errno) { throw new RuntimeException($factor->connect_error); }
    $factor->set_charset('utf8mb4');
    $model = new PerformanceModel();

    $factorRows = pfodRows($factor, "SELECT id,email,status,deleted,disable_login FROM users WHERE id IN (240,303,304,305) ORDER BY id");
    pfodPass('four exact Factor identities are login-active', count($factorRows) === 4
        && count(array_filter($factorRows, static function ($row) {
            return (string) $row['status'] === 'active' && (int) $row['deleted'] === 0 && (int) $row['disable_login'] === 0;
        })) === 4);

    $employees = pfodRows($hrms, "SELECT u.id,u.factor_user_id,u.display_name,u.employee_code,u.department_id,u.designation_id,u.can_login,u.status,
            d.manager_user_id AS hod_id,ja.reports_to_user_id AS manager_id
        FROM hrms_users u
        INNER JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id
        LEFT JOIN hrms_employee_job_assignments ja ON ja.brand_id=u.brand_id AND ja.user_id=u.id AND ja.status='active'
        WHERE u.brand_id=1 AND u.factor_user_id IN (240,303,304,305)
        ORDER BY u.factor_user_id");
    pfodPass('four HRMS Employee Master identities resolve once', count($employees) === 4);

    $erpRows = pfodRows($erp, "SELECT u.id,u.external_user_id,u.status,
            bm.member_status,ba.access_status AS brand_access,ma.access_status AS module_access,
            ma.access_level,r.role_key
        FROM erp_users u
        INNER JOIN erp_brand_members bm ON bm.user_id=u.id AND bm.brand_id=1
        INNER JOIN erp_user_brand_access ba ON ba.user_id=u.id AND ba.brand_id=1 AND ba.branch_id=1
        INNER JOIN erp_user_module_access ma ON ma.user_id=u.id AND ma.brand_id=1 AND ma.module_key='hrms' AND ma.branch_id=1
        INNER JOIN erp_user_roles ur ON ur.user_id=u.id AND ur.brand_id=1 AND ur.module_key='hrms' AND ur.status='active'
        INNER JOIN erp_roles r ON r.id=ur.role_id AND r.role_key IN ('hrms_employee','employee')
        WHERE u.id IN (240,303,304,305) AND u.identity_source='efactor'
        GROUP BY u.id,u.external_user_id,u.status,bm.member_status,ba.access_status,ma.access_status,ma.access_level,r.role_key
        ORDER BY u.id");
    pfodPass('ERP brand, branch, HRMS module and employee-role access resolve', count($erpRows) === 4
        && count(array_filter($erpRows, static function ($row) {
            return (string) $row['status'] === 'active'
                && (string) $row['member_status'] === 'active'
                && (string) $row['brand_access'] === 'active'
                && (string) $row['module_access'] === 'active'
                && (string) $row['access_level'] === 'viewer';
        })) === 4);

    $frameworkRows = pfodRows($hrms, "SELECT id FROM hrms_performance_frameworks WHERE brand_id=1 AND purpose='appraisal' AND status='active' ORDER BY is_default DESC,id LIMIT 1");
    pfodPass('active Appraisal framework resolves', count($frameworkRows) === 1);
    $frameworkId = (int) $frameworkRows[0]['id'];

    $expectedManager = 1;
    $expectedHod = 94;
    foreach ($employees as $employee) {
        $employeeId = (int) $employee['id'];
        pfodPass('HRMS login enabled for ' . $employee['display_name'], (int) $employee['can_login'] === 1 && (string) $employee['status'] === 'active');
        if ((int) $employee['factor_user_id'] === 240) {
            pfodPass('Levi is the Field Operations HOD without self-reporting', (int) $employee['hod_id'] === $employeeId
                && (int) $employee['manager_id'] === $expectedManager && $employeeId !== $expectedManager);
            continue;
        }
        pfodPass('manager resolves from Employee Master for ' . $employee['display_name'], $model->reportingManagerId($brandId, $employeeId) === $expectedManager);
        pfodPass('HOD resolves to Levi for ' . $employee['display_name'], (int) $employee['hod_id'] === $expectedHod && $employeeId !== $expectedHod);
        pfodPass('Appraisal applies to ' . $employee['display_name'], $model->isEmployeeApplicableToFramework($brandId, $frameworkId, $employeeId));
        $issues = $model->appraisalLaunchIssues($brandId, $employeeId, $frameworkId, 0);
        pfodPass('PMS launch structure ready for ' . $employee['display_name'], count($issues) === 0, count($issues) ? json_encode($issues) : 'ready');
    }

    $profiles = pfodRows($hrms, "SELECT u.factor_user_id,fp.status FROM hrms_users u INNER JOIN hrms_field_employee_profiles fp ON fp.user_id=u.id AND fp.brand_id=u.brand_id WHERE u.brand_id=1 AND u.factor_user_id IN (303,304,305) AND fp.status='active'");
    pfodPass('three employees have Field Operations employee access', count($profiles) === 3);

    $resultCounts = pfodRows($hrms, "SELECT
        (SELECT COUNT(*) FROM hrms_performance_objectives WHERE brand_id=1 AND employee_id IN (SELECT id FROM hrms_users WHERE brand_id=1 AND factor_user_id IN (303,304,305))) AS kras,
        (SELECT COUNT(*) FROM hrms_performance_reviews WHERE brand_id=1 AND employee_id IN (SELECT id FROM hrms_users WHERE brand_id=1 AND factor_user_id IN (303,304,305))) AS appraisals,
        (SELECT COUNT(*) FROM hrms_performance_recommendations WHERE brand_id=1 AND employee_id IN (SELECT id FROM hrms_users WHERE brand_id=1 AND factor_user_id IN (303,304,305))) AS recommendations");
    pfodPass('no PMS result data was seeded', (int) $resultCounts[0]['kras'] === 0
        && (int) $resultCounts[0]['appraisals'] === 0
        && (int) $resultCounts[0]['recommendations'] === 0);

    $factor->close();
    echo 'RESULT PMS DEMO USERS READY' . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'RESULT PMS DEMO USERS BLOCKED - ' . get_class($e) . ': ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
