<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/ui_shell.php';
startAttendanceSession();
if (empty($_SESSION['admin_id']) || !in_array($_SESSION['admin_role'] ?? '', ['owner','admin'], true)) {
    header('Location: login.php'); exit;
}
$isOwner = ($_SESSION['admin_role'] ?? '') === 'owner';
if (!$isOwner) { header('Location: live_attendance.php'); exit; }
attendanceUiOpen('Attendance events', 'ATTENDANCE MANAGEMENT', 'Filter attendance by employee, brand, branch, date, event or location.', 'attendance', true, (string)($_SESSION['admin_name'] ?? 'Owner'));
?>
<main class="workspace-main dashboard-main page-attendance" data-dashboard-page="attendance">
<section class="card dashboard-panel attendance-panel" id="attendancePanel"><div class="card-head"><div><h2>Attendance events</h2><p class="muted">Search or narrow events using the filters below.</p></div><div class="panel-actions"><button id="todayFilter" class="btn btn-light" type="button"><i data-lucide="calendar-days"></i> Today</button><button id="clearFilters" class="btn btn-light" type="button"><i data-lucide="rotate-ccw"></i> Reset</button><button id="applyFilter" class="btn btn-primary" type="button"><i data-lucide="filter"></i> Apply filters</button></div></div>
<div class="filter-bar">
 <label>Employee Code<input id="filterEmployee" placeholder="e.g. EMP002" autocomplete="off" spellcheck="false"></label>
 <label>Brand ID<input id="filterBrand" placeholder="Any brand ID"></label>
 <label>Branch ID<input id="filterBranch" placeholder="Any branch ID"></label>
 <label>Event type<select id="filterType"><option value="">All events</option><option value="check_in">Check in</option><option value="check_out">Check out</option></select></label>
 <label>Location<input id="filterLocation" placeholder="Location name"></label>
 <label>From date<input id="filterFromDate" type="date" aria-label="From date"></label>
 <label>To date<input id="filterToDate" type="date" aria-label="To date"></label>
</div>
<div class="table-wrap"><table><thead><tr><th>Employee</th><th>Brand ID</th><th>Branch ID</th><th>Date / Time</th><th>Event</th><th>Confidence</th><th>Latitude</th><th>Longitude</th><th>Location</th></tr></thead><tbody id="dashboardBody"><tr><td colspan="9" class="empty-cell">Loading attendance records…</td></tr></tbody></table></div>
<div class="table-footer"><div class="page-size"><label for="attendancePageSize">Rows</label><select id="attendancePageSize"><option value="10">10</option><option value="25" selected>25</option><option value="50">50</option><option value="100">100</option></select></div><span id="attendancePageInfo" aria-live="polite">Page 1 of 1</span><div class="pager"><button id="attendancePrevious" class="btn btn-light" type="button" disabled><i data-lucide="chevron-left"></i> Previous</button><button id="attendanceNext" class="btn btn-light" type="button" disabled>Next <i data-lucide="chevron-right"></i></button></div></div>
</section>

</main>
<script src="assets/js/dashboard.js?v=<?= (int)filemtime(__DIR__ . '/assets/js/dashboard.js') ?>"></script>
<?php attendanceUiClose(); ?>
