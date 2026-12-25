<?php
/** Static regression checks for Field Operations Settings routing and Overview map fallback. */
$root = dirname(__DIR__, 3);
$files = array(
    'settings_wrapper' => $root . '/app/Views/Hrms/pages/field-operations-settings.php',
    'overview_wrapper' => $root . '/app/Views/Hrms/pages/field-operations-overview.php',
    'view' => $root . '/app/Views/Hrms/pages/field-operations.php',
    'controller' => $root . '/API/V1/HRMS/HRMSFieldOperationsApiController.php',
    'routes' => $root . '/app/Config/HRMS_Routes.php',
    'router' => $root . '/HRMS_Assets/js/hrms.js',
);
$text = array(); $pass = 0; $fail = 0;
function fo_route_map_check($name, $ok) { global $pass, $fail; echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL; $ok ? $pass++ : $fail++; }
foreach ($files as $key => $file) { $text[$key] = is_file($file) ? file_get_contents($file) : ''; fo_route_map_check('FILE_' . strtoupper($key), $text[$key] !== ''); }
fo_route_map_check('SETTINGS_WRAPPER_CONFIGS_MODE', strpos($text['settings_wrapper'], "\$field_operations_page_mode = 'configs'") !== false && strpos($text['settings_wrapper'], "\$field_operations_page_mode = 'settings'") === false);
fo_route_map_check('OVERVIEW_WRAPPER_OVERVIEW_MODE', strpos($text['overview_wrapper'], "\$field_operations_page_mode = 'overview'") !== false);
fo_route_map_check('CONTROLLER_SETTINGS_CONFIGS_MODE', strpos($text['controller'], "'Field Operations Settings',\n            'configs'") !== false);
fo_route_map_check('SETTINGS_ROUTE_AND_CLIENT_PARTIAL', strpos($text['routes'], 'field-operations-settings') !== false && strpos($text['router'], 'partial: "field-operations-settings"') !== false);
fo_route_map_check('ONE_OVERVIEW_MAP_ID', substr_count($text['view'], 'id="fieldopsOverviewMap"') === 1);
fo_route_map_check('MAP_ALWAYS_INITIALIZED', strpos($text['view'], 'initOverviewMap(overviewMapInitialCenter([]));') !== false && strpos($text['view'], 'initOverviewMap(overviewMapInitialCenter(withLocation.length ? withLocation : team));') !== false);
fo_route_map_check('ZERO_LOCATION_OVERLAY_NOT_MAP_REPLACEMENT', strpos($text['view'], 'No active field locations for the selected date.') !== false && strpos($text['view'], '.fo-overview-map-empty { position: absolute; right: .75rem; bottom: .75rem; left: .75rem;') !== false);
fo_route_map_check('NO_OVERVIEW_HYDERABAD_FALLBACK', strpos($text['view'], '[17.385044, 78.486671]') === false && strpos($text['view'], 'return [20.5937, 78.9629];') !== false);
fo_route_map_check('DESTINATION_BEFORE_NEUTRAL_FALLBACK', strpos($text['view'], 'row.destination_lat, row.destination_lng') !== false && strpos($text['view'], 'configuredLocations') !== false);
echo 'TOTAL pass=' . $pass . ' fail=' . $fail . PHP_EOL;
exit($fail ? 1 : 0);
