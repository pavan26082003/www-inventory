<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) { define('FCPATH', $root . DIRECTORY_SEPARATOR); }
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

$brandId = 1;
$db = Config\HRMS_Database::connect();
$model = new App\Models\HRMS\HRMSEmployeeModel();
$rows = $db->query("SELECT id,branch_id,manager_user_id FROM hrms_departments WHERE brand_id=1 AND status='active' ORDER BY id LIMIT 3")->fetch_all(MYSQLI_ASSOC);
if (!$rows) { throw new RuntimeException('No active departments available for smoke test.'); }
foreach ($rows as $row) {
    $payload = $model->getDepartmentDetailsPageData($brandId, (int) $row['id']);
    $detail = $payload['departmentDetail'] ?? array();
    if (!empty($payload['notFound']) || (int) ($detail['branch_id'] ?? 0) !== (int) $row['branch_id'] || (int) ($detail['manager_user_id'] ?? 0) !== (int) $row['manager_user_id']) {
        throw new RuntimeException('Department detail failed to resolve authoritative branch/HOD for department ' . $row['id']);
    }
}
$options = $model->getDepartmentStaffOptions($brandId);
if (!$options) { throw new RuntimeException('Active department staff options are unavailable.'); }
$active = $model->getDepartmentDetailsPageData($brandId, (int) $rows[0]['id']);
$active['departmentStaffOptions'] = $options;
$active['managerUsersRaw'] = $options;
$active['branchesRaw'] = $model->getBranchesRaw($brandId);
$active['allDesignations'] = $model->getDesignationsRaw($brandId);
$active['detailPermissions'] = array('can_manage_department'=>true,'can_manage_designations'=>true,'can_assign_employees'=>true);
extract($active);
ob_start();
include FCPATH . 'app/Views/Hrms/pages/employees/department-details.php';
$html = ob_get_clean();
if (strpos($html, 'data-md-modal="employee"') === false || strpos($html, 'data-md-hod') === false || strpos($html, 'data-md-target-designation') === false) {
    throw new RuntimeException('Department detail assignment/HOD controls did not render.');
}
echo 'PASS department detail resolves authoritative branch/HOD and active staff options' . PHP_EOL;
echo 'PASS department detail renders HOD, designation and employee assignment controls' . PHP_EOL;
