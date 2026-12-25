<?php
require_once __DIR__ . '/config/auth.php';
startAttendanceSession();
if (empty($_SESSION['admin_id']) || !in_array($_SESSION['admin_role'] ?? '', ['owner','admin'], true)) {
    header('Location: login.php'); exit;
}
$view = (string)($_GET['view'] ?? 'kiosk');
$destinations = ['kiosk'=>'live_attendance.php','employees'=>'employee_management.php','import'=>'bulk_import.php','today'=>'attendance_events.php'];
$destination = $destinations[$view] ?? 'live_attendance.php';
if (($_SESSION['admin_role'] ?? '') !== 'owner' && $view !== 'kiosk') { $destination = 'live_attendance.php'; }
header('Location: ' . $destination, true, 302);
exit;
