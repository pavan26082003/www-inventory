<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/ui_shell.php';
startAttendanceSession();
if (empty($_SESSION['admin_id']) || !in_array($_SESSION['admin_role'] ?? '', ['owner','admin'], true)) {
    header('Location: login.php'); exit;
}
$isOwner = ($_SESSION['admin_role'] ?? '') === 'owner';
attendanceUiOpen('Live attendance', 'FACE RECOGNITION', 'Secure camera-based check-in and check-out.', 'kiosk', $isOwner, (string)($_SESSION['admin_name'] ?? 'Administrator'));
?>
<main class="workspace-main page-kiosk" data-active-view="kiosk">
<section class="card kiosk-card">
    <div class="card-head">
      <div>
        <h2>Face verification</h2>
        <p class="muted">Verify an enrolled employee and securely record their next check-in or check-out.</p>
      </div>
      <span class="badge badge-success"><span class="live-indicator"></span> LIVE CAMERA</span>
    </div>

    <div class="kiosk-layout">
      <div>
        <div class="video-container">
          <video id="video" autoplay muted playsinline></video>
          <canvas id="canvas"></canvas>
          <div id="videoOverlay" class="video-overlay">Position one face inside the frame</div>
          <div class="video-status"><span class="dot"></span> Camera Live</div>
        </div>
        <div id="kioskStatus" class="status-message"></div>
        <button id="attendanceBtn" class="btn btn-primary btn-large" disabled>Verify Face &amp; Record Attendance</button>
        <p class="tiny-note">The server determines Check-In or Check-Out from the employee's latest valid event for today.</p>
      </div>

      <div id="resultCard" class="result-panel empty-panel">
        <div class="panel-icon">◎</div>
        <h3>Ready for verification</h3>
        <p class="muted">The recognized employee and attendance action will appear here.</p>
      </div>
    </div>
  </section>
</main>
<script src="assets/js/face-api.min.js"></script>
<script src="assets/js/app.js?v=<?= (int)filemtime(__DIR__ . '/assets/js/app.js') ?>"></script>
<?php attendanceUiClose(); ?>
