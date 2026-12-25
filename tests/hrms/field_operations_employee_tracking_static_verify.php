<?php
/**
 * Static contract checks for the employee Field Operations lifecycle and
 * manager-visible Tracking scope. No database or browser GPS is required.
 */
$root = dirname(__DIR__, 2);
$pass = 0;
$fail = 0;

function check($condition, $label, &$pass, &$fail)
{
    if ($condition) {
        $pass++;
        echo "PASS  {$label}\n";
    } else {
        $fail++;
        echo "FAIL  {$label}\n";
    }
}

$model = file_get_contents($root . '/app/Models/HRMS/HRMSFieldOperationsModel.php');
$controller = file_get_contents($root . '/API/V1/HRMS/HRMSFieldOperationsApiController.php');
$routes = file_get_contents($root . '/app/Config/HRMS_Routes.php');
$self = file_get_contents($root . '/app/Views/Hrms/pages/field-operations-self.php');
$tracking = file_get_contents($root . '/TrackingAssets/js/tracking-client.js');
$bootstrap = file_get_contents($root . '/API/V1/Tracking/_bootstrap.php');
$manager = file_get_contents($root . '/app/Views/Hrms/pages/field-operations.php');

check(strpos($model, 'function employeeStartTravel') !== false, 'model has Start Travel lifecycle', $pass, $fail);
check(strpos($model, 'function employeeCheckIn') !== false, 'model has explicit Check In', $pass, $fail);
check(strpos($model, 'travel_started_at') !== false && strpos($model, 'checked_in_at') !== false && strpos($model, 'work_started_at') !== false, 'lifecycle evidence is persisted', $pass, $fail);
check(strpos($model, 'outside_geofence') !== false && strpos($model, 'location_required') !== false, 'check-in rejects invalid real GPS evidence', $pass, $fail);
check(strpos($model, "'status' => 'tracking_active'") !== false, 'legacy manager status compatibility retained', $pass, $fail);
check(strpos($controller, 'function start_travel') !== false && strpos($controller, 'function check_in') !== false, 'controller lifecycle actions exist', $pass, $fail);
check(strpos($routes, 'field-operations/start-travel') !== false && strpos($routes, 'field-operations/check-in') !== false, 'lifecycle routes registered', $pass, $fail);
check(strpos($self, 'Start Travel') !== false && strpos($self, 'Check In') !== false && strpos($self, 'Start Work') !== false, 'employee UI shows action progression', $pass, $fail);
check(strpos($self, 'Map') !== false && strpos($self, 'Assignments') !== false && strpos($self, 'fo-self-drawer') !== false, 'employee desktop workbench keeps map and assignments with a selected-assignment drawer', $pass, $fail);
check(strpos($self, 'captureOnce()') !== false && strpos($self, 'location is pending') !== false, 'first GPS capture uses honest pending state', $pass, $fail);
check(strpos($tracking, 'return capture;') !== false && strpos($tracking, 'return jsonFetch(options.locationEndpoint') !== false, 'tracking client exposes awaited GPS capture', $pass, $fail);
check(strpos($bootstrap, 'hrms_field_assignments') !== false && strpos($bootstrap, 'manager_user_id = ?') !== false, 'live tracking scope includes assignment manager', $pass, $fail);
check(strpos($bootstrap, 'field_lifecycle_stage') !== false, 'live payload carries persisted lifecycle stage', $pass, $fail);
check(strpos($manager, 'field_lifecycle_stage || session.live_status') !== false, 'manager Live Tracking presents real lifecycle stage', $pass, $fail);
check(strpos($manager, 'fo-self-page') === false, 'manager workspace remains separate from employee UI', $pass, $fail);

echo "\nRESULT pass={$pass} fail={$fail}\n";
exit($fail > 0 ? 1 : 0);
