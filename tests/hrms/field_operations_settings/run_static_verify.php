<?php
/** Static contract checks for the Field Operations Settings card hub. */
$root = dirname(__DIR__, 3);
$view = $root . '/app/Views/Hrms/pages/field-operations.php';
$routes = $root . '/app/Config/HRMS_Routes.php';
$model = $root . '/app/Models/HRMS/HRMSFieldOperationsModel.php';
$viewText = is_file($view) ? file_get_contents($view) : '';
$routeText = is_file($routes) ? file_get_contents($routes) : '';
$modelText = is_file($model) ? file_get_contents($model) : '';
$pass = 0; $fail = 0;
function fo_settings_check($name, $ok) { global $pass, $fail; echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL; $ok ? $pass++ : $fail++; }
fo_settings_check('VIEW_PRESENT', $viewText !== '');
fo_settings_check('SETTINGS_ROUTE_PRESENT', strpos($routeText, 'field-operations-settings') !== false);
fo_settings_check('CARD_HUB_PRESENT', strpos($viewText, 'fo-settings-hub') !== false && strpos($viewText, 'data-fieldops-panel="configs"') !== false);
foreach (array('Field Team', 'Work Types', 'Tracking Policy', 'Travel &amp; Claims', 'Proof &amp; Completion', 'Approvals', 'Attendance Integration', 'Permissions') as $label) {
    fo_settings_check('CARD_' . strtoupper(str_replace(array(' ', '&amp;'), array('_', 'AND'), $label)), strpos($viewText, $label) !== false);
}
fo_settings_check('CLIENT_SEARCH', strpos($viewText, 'data-fo-settings-search') !== false && strpos($viewText, 'data-fo-settings-card') !== false);
fo_settings_check('FOCUSED_REAL_WORKFLOWS', strpos($viewText, 'data-fieldops-drawer="fieldProfile"') !== false && strpos($viewText, 'data-fieldops-drawer="workType"') !== false && strpos($viewText, 'data-fieldops-drawer="travelPolicy"') !== false);
fo_settings_check('NO_NEW_SETTINGS_SCHEMA', strpos($viewText, 'CREATE TABLE hrms_field_') === false);
fo_settings_check('EXISTING_PERMISSION_GUARD', strpos($modelText, "in_array('field_operations.manage'") !== false && strpos($modelText, "'can_configure_profiles' => \$canManage") !== false);
fo_settings_check('OTHER_WORKSPACE_GUARDS_REMAIN', strpos($viewText, 'data-fieldops-page-mode="overview"') !== false && strpos($viewText, 'data-fieldops-page-mode="fieldwork"') !== false && strpos($viewText, 'data-fieldops-page-mode="live"') !== false && strpos($viewText, 'data-fieldops-page-mode="travelbudget"') !== false);
echo 'TOTAL pass=' . $pass . ' fail=' . $fail . PHP_EOL;
exit($fail ? 1 : 0);
