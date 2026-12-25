<?php

declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';

function tracking_health_probe(mysqli $db, string $sql): bool
{
    try {
        $result = @$db->query($sql);
        if ($result instanceof mysqli_result) { $result->free(); return true; }
    } catch (Throwable $ignored) {}
    return false;
}
$db = tracking_db();
$dbOk = $db instanceof mysqli && @$db->ping();
$tableOk = $dbOk && tracking_health_probe($db,'SELECT last_capture_at_utc,grid_id FROM tracking_sessions LIMIT 0');
$locationOk = $dbOk && tracking_health_probe($db,'SELECT client_uuid,captured_at_utc,grid_id FROM tracking_location_points LIMIT 0');
$authOk = $dbOk && tracking_health_probe($db,'SELECT grid_id,consumed_session_id FROM tracking_authorizations LIMIT 0');
$heartbeatOk = $dbOk && tracking_health_probe($db,'SELECT grid_id FROM tracking_heartbeats LIMIT 0');
$ready = $dbOk && $tableOk && $locationOk && $authOk && $heartbeatOk;
tracking_json_response($ready, $ready ? 'Tracking services are available.' : 'Tracking storage is not ready.', array(
    'api'=>'tracking_health', 'tracking_database'=>$dbOk?'connected':'unavailable',
    'tracking_sessions'=>$tableOk?'available':'unavailable', 'authorization_store'=>$authOk?'available':'unavailable',
    'location_service'=>$locationOk?'available':'unavailable','heartbeat_service'=>$heartbeatOk?'available':'unavailable',
    'time'=>tracking_now(),
), $ready?200:503);
