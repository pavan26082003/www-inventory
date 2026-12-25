<?php
/**
 * Owner-only dashboard KPI for today's attendance events.
 * Compatible with PHP 7.4 and the existing attendance_db data model.
 * This endpoint is read-only and does not change attendance recording.
 */
require_once dirname(__DIR__) . '/config/auth.php';
require_once dirname(__DIR__) . '/Models/AttendanceModel.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

// Matches the dashboard's existing owner-only permissions.
requireOwner();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(array('success' => false, 'message' => 'Method not allowed.'));
    exit;
}

$model = null;
try {
    $appConfig = require dirname(__DIR__) . '/config/app.php';
    $timezoneName = isset($appConfig['timezone']) ? (string)$appConfig['timezone'] : 'Asia/Kolkata';
    $timezone = new DateTimeZone($timezoneName);
    $today = (new DateTimeImmutable('now', $timezone))->format('Y-m-d');

    $model = new AttendanceModel();
    $count = $model->countAttendance(array('date' => $today));

    echo json_encode(array(
        'success' => true,
        'today' => $today,
        'today_events' => $count
    ));
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(array(
        'success' => false,
        'message' => 'Unable to load today attendance count.'
    ));
} finally {
    if ($model !== null) {
        $model->close();
    }
}
