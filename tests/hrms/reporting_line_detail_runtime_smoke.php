<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) define('FCPATH', $root . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

$brandId = 1;
$db = Config\HRMS_Database::connect();
$model = new App\Models\HRMS\HRMSEmployeeModel();
$row = $db->query("SELECT d.id AS department_id, g.id AS designation_id
    FROM hrms_departments d
    JOIN hrms_users hod ON hod.id = d.manager_user_id AND hod.brand_id = d.brand_id
        AND hod.department_id = d.id AND hod.status = 'active'
    JOIN hrms_designations g ON g.department_id = d.id AND g.brand_id = d.brand_id AND g.status = 'active'
    JOIN hrms_users staff ON staff.designation_id = g.id AND staff.brand_id = g.brand_id
        AND staff.id <> hod.id AND staff.status = 'active' AND staff.user_type = 'employee'
    WHERE d.brand_id = 1 AND d.status = 'active' LIMIT 1")->fetch_assoc();
if (!$row) {
    echo 'SKIP no active designation with staff and a same-department HOD' . PHP_EOL;
    exit(0);
}
$departmentId = (int) $row['department_id'];
$designationId = (int) $row['designation_id'];
$department = $model->getDepartmentDetailsPageData($brandId, $departmentId);
$department['reportingAssignmentsAvailable'] = $model->hasReportingAssignmentHistory();
$department['detailPermissions'] = array('can_manage_department' => true, 'can_manage_designations' => true, 'can_assign_employees' => true);
$department['departmentStaffOptions'] = $model->getDepartmentStaffOptions($brandId);
$department['managerUsersRaw'] = $department['departmentStaffOptions'];
$department['branchesRaw'] = $model->getBranchesRaw($brandId);
$department['allDesignations'] = $model->getDesignationsRaw($brandId);
extract($department);
ob_start();
include FCPATH . 'app/Views/Hrms/pages/employees/department-details.php';
$html = ob_get_clean();
if (strpos($html, 'data-md-reporting-form') === false || strpos($html, 'data-md-assign-manager') === false) {
    throw new RuntimeException('Department reporting assignment controls did not render.');
}

$designation = $model->getDesignationDetailsPageData($brandId, $designationId);
$designation['reportingAssignmentsAvailable'] = $model->hasReportingAssignmentHistory();
$designation['detailPermissions'] = array('can_assign_reporting' => true);
$designation['departmentStaffOptions'] = $model->getActiveDepartmentEmployees($brandId, $departmentId);
$designation['departmentReportingLines'] = $model->getDepartmentReportingLines($brandId, $departmentId);
extract($designation);
ob_start();
include FCPATH . 'app/Views/Hrms/pages/employees/designation-details.php';
$html = ob_get_clean();
if (strpos($html, 'data-vd-reporting-form') === false || strpos($html, 'data-vd-assign-manager') === false) {
    throw new RuntimeException('Designation reporting assignment controls did not render.');
}
echo 'PASS department and designation reporting assignment controls render for an active HOD' . PHP_EOL;
