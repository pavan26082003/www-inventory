<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) { define('FCPATH', $root . DIRECTORY_SEPARATOR); }
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

$db = Config\HRMS_Database::connect();
$model = new App\Models\HRMS\Performance\PerformanceModel();
$brandId = 1;
$frameworks = $db->query("SELECT id,name,status,is_default FROM hrms_performance_frameworks WHERE brand_id=1 AND purpose='appraisal' ORDER BY is_default DESC,id")->fetch_all(MYSQLI_ASSOC);
$departments = $db->query("SELECT d.id,d.department_name,d.status,d.manager_user_id,hod.display_name AS hod_name,COUNT(u.id) AS active_employees FROM hrms_departments d LEFT JOIN hrms_users hod ON hod.id=d.manager_user_id AND hod.brand_id=d.brand_id LEFT JOIN hrms_users u ON u.department_id=d.id AND u.brand_id=d.brand_id AND u.status='active' AND u.user_type IN ('employee','contractor') WHERE d.brand_id=1 GROUP BY d.id,d.department_name,d.status,d.manager_user_id,hod.display_name ORDER BY d.department_name")->fetch_all(MYSQLI_ASSOC);
$employees = $db->query("SELECT u.id,u.employee_code,u.display_name,u.department_id,d.department_name,u.designation_id,g.designation_name,u.status,u.user_type,ja.id AS assignment_id,ja.reports_to_user_id AS manager_id,m.display_name AS manager_name FROM hrms_users u LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=u.brand_id LEFT JOIN hrms_designations g ON g.id=u.designation_id AND g.brand_id=u.brand_id LEFT JOIN hrms_employee_job_assignments ja ON ja.id=(SELECT j.id FROM hrms_employee_job_assignments j WHERE j.brand_id=u.brand_id AND j.user_id=u.id AND j.status='active' ORDER BY j.effective_from DESC,j.id DESC LIMIT 1) LEFT JOIN hrms_users m ON m.id=ja.reports_to_user_id AND m.brand_id=u.brand_id WHERE u.brand_id=1 AND u.status='active' AND u.user_type IN ('employee','contractor') ORDER BY d.department_name,u.display_name")->fetch_all(MYSQLI_ASSOC);
$readiness = array();
foreach ($frameworks as $framework) {
    if ($framework['status'] !== 'active') { continue; }
    $applicability = $model->frameworkApplicability($brandId, (int) $framework['id']);
    $readiness[] = array(
        'applicability'=>array('scope_type'=>$applicability['scope_type'] ?? 'all_active','employee_ids'=>$applicability['employee_ids'] ?? array()),
        'reviewer_policy'=>$model->frameworkReviewerPolicy($brandId, (int) $framework['id']),
        'launch'=>$model->appraisalLaunchReadiness($brandId, (int) $framework['id']),
    );
}
echo json_encode(array('frameworks'=>$frameworks,'readiness'=>$readiness,'departments'=>$departments,'employees'=>$employees), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
