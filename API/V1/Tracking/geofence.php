<?php

declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

$payload = tracking_request_payload();
$action = tracking_action('list');
$actor = tracking_require_actor($payload);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'check') {
    $lat = tracking_nullable_float($payload, 'latitude');
    $lng = tracking_nullable_float($payload, 'longitude');
    $centerLat = tracking_nullable_float($payload, 'center_lat');
    $centerLng = tracking_nullable_float($payload, 'center_lng');
    $radius = tracking_nullable_float($payload, 'radius_meters');

    if ($lat === null || $lng === null || $centerLat === null || $centerLng === null || $radius === null) {
        tracking_json_response(false, 'Missing latitude, longitude, center_lat, center_lng, or radius_meters.', array(), 400);
    }

    $distance = tracking_distance_meters($lat, $lng, $centerLat, $centerLng);
    tracking_json_response(true, 'Geofence checked.', array(
        'inside' => $distance <= $radius,
        'distance_meters' => round($distance, 2),
        'radius_meters' => $radius,
    ));
}

// Geographic calculation above is generic. Stored geofences have no source-module
// ownership in the existing schema. Fail closed until application-owned scope
// is implemented; do not expose another application's saved boundaries.
tracking_json_response(false, 'Stored geofence management requires an application-owned authorization contract.', array('reason'=>'geofence_scope_required'), 403);
