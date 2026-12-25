<?php
/** Repeatable read-only audit against configured local HRMS persistence. */
$root = dirname(__DIR__, 3);
define('FCPATH', $root . DIRECTORY_SEPARATOR);
chdir($root);
require $root . '/app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . '/bootstrap.php';
$model = new App\Models\HRMS\RecruitmentV2\RecruitmentV2Model();
$db = Config\HRMS_Database::connect();
$results = array();
if(in_array('--workforce-schema',$argv,true)){
    foreach(array('hrms_org_units','hrms_positions','hrms_position_seats','hrms_employee_position_assignments') as $table){
        $fields=array();$result=$db->query('SHOW COLUMNS FROM '.$table);while($row=$result->fetch_assoc()){$fields[]=$row;}
        echo $table.': '.json_encode($fields).PHP_EOL;
    }
    exit(0);
}
$brand = (int) ($db->query('SELECT MIN(id) id FROM hrms_brands')->fetch_assoc()['id'] ?? 0);
foreach (array('schemaStatus', 'overview', 'lookups', 'hiringRequests', 'jobs', 'applications', 'onboardingCases') as $method) {
    try {
        $data = $method === 'schemaStatus' ? $model->$method() : $model->$method($brand);
        $results[$method] = array('status' => 'PASS', 'keys' => array_keys($data));
    } catch (Throwable $e) {
        $results[$method] = array('status' => 'FAIL', 'class' => get_class($e), 'message' => $e->getMessage());
    }
}
$results['schema_package'] = array('status' => is_file($root . '/app/Databases/hrms_recruitment_v2_schema.sql') ? 'PASS' : 'FAIL');
$results['employee_schema_contract'] = array('status' => $db->query("SHOW COLUMNS FROM hrms_users LIKE 'email'")->num_rows === 0 ? 'NO_EMAIL_COLUMN' : 'EMAIL_EXISTS');
echo json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
