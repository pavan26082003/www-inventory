<?php
// Minimal verification without full CI bootstrap
spl_autoload_register(function ($class) {
    $prefix = 'App\\Models\\HRMS\\';
    if (strpos($class, $prefix) === 0) {
        $file = 'c:/Program Files/Ampps/www/app/Models/HRMS/' . substr($class, strlen($prefix)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
    $prefix2 = 'Config\\';
    if (strpos($class, $prefix2) === 0) {
        $file = 'c:/Program Files/Ampps/www/app/Config/' . substr($class, strlen($prefix2)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

if (!function_exists('log_message')) {
    function log_message($level, $message) {}
}

require 'c:/Program Files/Ampps/www/app/Models/HRMS/HRMSBaseModel.php';
require 'c:/Program Files/Ampps/www/app/Models/HRMS/HRMSPerformanceRulesModel.php';
require 'c:/Program Files/Ampps/www/app/Models/HRMS/HRMSAppraisalsModel.php';

$model = new \App\Models\HRMS\HRMSAppraisalsModel();

$violetContext = [
    'hrms_user_id' => 90,
    'user_id' => 90,
    'brand_id' => 1,
    'department_id' => 9,
    'role_key' => 'employee',
    'role_keys' => ['employee'],
    'user_type' => 'employee',
    'permissions' => ['dashboard.view'],
];

$data = $model->getLeaderboardPageData(1, [
    'period_type' => 'monthly',
    'period_month' => '2026-06',
    'category' => 'overall',
    'top_count' => 25,
    'department_id' => 9,
], $violetContext);

echo "WITH stale department_id=9 in request:\n";
echo 'employee_count=' . ($data['summary']['employee_count'] ?? 0) . PHP_EOL;
echo 'leaderboard_rows=' . count($data['leaderboardRows'] ?? []) . PHP_EOL;
echo 'filters_department=' . ($data['filters']['department_id'] ?? 'n/a') . PHP_EOL;
echo 'scope_label=' . ($data['leaderboard_scope_label'] ?? '') . PHP_EOL;
echo 'my_performance=' . ($data['my_performance']['display_name'] ?? 'NONE') . PHP_EOL;
echo 'missing_attendance=' . (!empty($data['my_performance']['missing_attendance_data']) ? 'yes' : 'no') . PHP_EOL;
echo 'company_rank=#' . ($data['my_performance']['company_rank_no'] ?? 0) . PHP_EOL;
