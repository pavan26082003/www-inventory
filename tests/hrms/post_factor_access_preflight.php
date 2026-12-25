<?php
/** Read-only ESS authorization preflight; never calls provision or restore. */
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$bootstrap = rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app = require realpath($bootstrap) ?: $bootstrap;
$app->initialize();

$brand = 'BR26W3Z5V8AD';
$service = new App\Services\HRMS\Employees\EmployeeAccessReverificationService();
foreach (array(3304, 91) as $employeeId) {
    try {
        $state = $service->inspect($brand, $employeeId);
        echo json_encode(array(
            'employee_id' => $employeeId,
            'state' => $state['state'] ?? '',
            'membership_state' => $state['membership_state'] ?? '',
            'grant_state' => $state['grant_state'] ?? '',
            'can_enable' => !empty($state['can_enable']),
            'can_restore' => !empty($state['can_restore']),
            'scope_conflict' => !empty($state['scope_conflict']),
            'review_reason' => $state['review_reason'] ?? '',
        )) . PHP_EOL;
    } catch (Throwable $error) {
        echo 'BLOCKED employee ' . $employeeId . ' preflight: ' . get_class($error) . PHP_EOL;
    }
}
$owned = (new App\Services\ERP\ErpOrganizationService())->branchBelongsToCompany(185, $brand, 'BH26NDX76FG5');
echo 'FACTOR_185_BRANCH ' . json_encode(array('ok' => !empty($owned['ok']),
    'code' => (string) ($owned['error']['code'] ?? ''))) . PHP_EOL;
