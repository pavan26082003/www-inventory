<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/ui_shell.php';
startAttendanceSession();
if (empty($_SESSION['admin_id']) || !in_array($_SESSION['admin_role'] ?? '', ['owner','admin'], true)) {
    header('Location: login.php'); exit;
}
$isOwner = ($_SESSION['admin_role'] ?? '') === 'owner';
if (!$isOwner) { header('Location: live_attendance.php'); exit; }
if (($_GET['view'] ?? '') === 'attendance') { header('Location: attendance_events.php'); exit; }
if (($_GET['view'] ?? '') === 'recognition') { header('Location: recognition_logs.php'); exit; }
attendanceUiOpen('Dashboard', 'WORKSPACE OVERVIEW', 'Enrollment, attendance and face recognition at a glance.', 'overview', true, (string)($_SESSION['admin_name'] ?? 'Owner'));
?>
<main class="workspace-main dashboard-main page-overview" data-dashboard-page="overview">
<div class="dashboard-stats">
  <section class="stat-card"><div class="stat-head"><span>Total employees</span><i data-lucide="users"></i></div><strong id="totalEmployees">—</strong><small>Profiles in the system</small></section>
  <section class="stat-card"><div class="stat-head"><span>Face registered</span><i data-lucide="scan-face"></i></div><strong id="faceRegistered">—</strong><small>Employees with enrolled faces</small></section>
  <section class="stat-card"><div class="stat-head"><span>Attendance events</span><i data-lucide="calendar-check-2"></i></div><strong id="todayEvents">—</strong><small>Check-ins and Check-outs</small></section>
  <section class="stat-card"><div class="stat-head"><span>Recognition logs</span><i data-lucide="scan-search"></i></div><strong id="recognitionLogs">—</strong><small>Total comparisons recorded</small></section>
</div>

<section class="card dashboard-panel attendance-panel" id="recentAttendancePanel"><div class="card-head"><div><h2>Recent attendance</h2><p class="muted">Latest recorded events — showing the five most recent.</p></div><a class="btn btn-light" href="attendance_events.php">View all events <i data-lucide="arrow-up-right"></i></a></div>
<div class="table-wrap"><table><thead><tr><th>Employee</th><th>Brand ID</th><th>Branch ID</th><th>Date / Time</th><th>Event</th><th>Confidence</th><th>Latitude</th><th>Longitude</th><th>Location</th></tr></thead><tbody id="dashboardBody"><tr><td colspan="9" class="empty-cell">Loading attendance records…</td></tr></tbody></table></div>
</section>
<section class="card dashboard-panel recognition-panel" id="recentRecognitionPanel"><div class="card-head"><div><h2>Recent recognitions</h2><p class="muted">Five most recent face comparisons.</p></div><a class="btn btn-light" href="recognition_logs.php">View all logs <i data-lucide="arrow-up-right"></i></a></div>
<div class="table-wrap"><table><thead><tr><th>Employee</th><th>Compared at</th><th>Similarity</th><th>Match</th><th>Mode</th></tr></thead><tbody id="recognitionBody"><tr><td colspan="5" class="empty-cell">Loading recognition records…</td></tr></tbody></table></div>
</section>

</main>
<script src="assets/js/dashboard.js?v=<?= (int)filemtime(__DIR__ . '/assets/js/dashboard.js') ?>"></script>
<?php attendanceUiClose(); ?>
