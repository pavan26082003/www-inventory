<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/ui_shell.php';
startAttendanceSession();
if (empty($_SESSION['admin_id']) || !in_array($_SESSION['admin_role'] ?? '', ['owner','admin'], true)) {
    header('Location: login.php'); exit;
}
$isOwner = ($_SESSION['admin_role'] ?? '') === 'owner';
if (!$isOwner) { header('Location: live_attendance.php'); exit; }
attendanceUiOpen('Recognition logs', 'RECOGNITION AUDIT', 'Review facial comparison history and match results.', 'recognition', true, (string)($_SESSION['admin_name'] ?? 'Owner'));
?>
<main class="workspace-main dashboard-main page-recognition" data-dashboard-page="recognition">
<section class="card dashboard-panel recognition-panel" id="recognitionPanel"><div class="card-head"><div><h2>Recognition history</h2><p class="muted">Face comparison outcomes and matching confidence.</p></div></div>
<div class="table-wrap"><table><thead><tr><th>Employee</th><th>Compared at</th><th>Similarity</th><th>Match</th><th>Mode</th></tr></thead><tbody id="recognitionBody"><tr><td colspan="5" class="empty-cell">Loading recognition records…</td></tr></tbody></table></div>
<div class="table-footer"><div class="page-size"><label for="recognitionPageSize">Rows</label><select id="recognitionPageSize"><option value="10" selected>10</option><option value="25">25</option><option value="50">50</option><option value="100">100</option></select></div><span id="recognitionPageInfo" aria-live="polite">Page 1</span><div class="pager"><button id="recognitionPrevious" class="btn btn-light" type="button" disabled><i data-lucide="chevron-left"></i> Previous</button><button id="recognitionNext" class="btn btn-light" type="button" disabled>Next <i data-lucide="chevron-right"></i></button></div></div>
</section>

</main>
<script src="assets/js/dashboard.js?v=<?= (int)filemtime(__DIR__ . '/assets/js/dashboard.js') ?>"></script>
<?php attendanceUiClose(); ?>
