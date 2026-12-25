<?php
require_once __DIR__ . '/config/auth.php';
startAttendanceSession();
if (empty($_SESSION['admin_id']) || !in_array($_SESSION['admin_role'] ?? '', ['owner', 'admin'], true)) {
    header('Location: login.php');
    exit;
}
$adminName = htmlspecialchars($_SESSION['admin_name'] ?? 'Administrator', ENT_QUOTES, 'UTF-8');
$isOwner = (($_SESSION['admin_role'] ?? '') === 'owner');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Attendance System</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-shell">
<header class="topbar">
  <div>
    <div class="eyebrow">FACE RECOGNITION</div>
    <h1>Attendance System</h1>
  </div>
  <div class="topbar-actions">
    <span class="admin-chip"><?= htmlspecialchars($_SESSION['admin_role'] ?? 'admin', ENT_QUOTES, 'UTF-8') ?>: <?= $adminName ?></span>
    <?php if ($isOwner): ?><a class="btn btn-light" href="dashboard.php">Dashboard</a><?php endif; ?>
    <button id="logoutBtn" class="btn btn-danger">Logout</button>
  </div>
</header>

<main class="page-grid">
  <section class="card kiosk-card">
    <div class="card-head">
      <div>
        <h2>Face Attendance Kiosk</h2>
        <p class="muted">Employees do not log in. Verify the face to record the next attendance event.</p>
      </div>
      <span class="badge">LIVE</span>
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

  <?php if ($isOwner): ?>
  <section class="card admin-card">
    <div class="card-head">
      <div>
        <h2>Owner — Employee Management</h2>
        <p class="muted">Owners can register users, update user details, and register or update faces.</p>
      </div>
      <span class="badge">OWNER ONLY</span>
    </div>

    <div class="two-col">
      <form id="employeeForm" class="stack-form compact">
        <input id="editing_user_id" type="hidden" value="">
        <div class="form-grid">
          <div><label>Employee Code *</label><input id="employee_code" placeholder="Enter employee code (e.g. EMP006)" maxlength="80" required autocomplete="off"></div>
          <div><label>eFactor ID <span class="muted">(optional)</span></label><input id="efactor_id" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="20" placeholder="Enter eFactor ID"></div>
          <div><label>Full Name *</label><input id="name" required></div>
          <div><label>Email *</label><input id="emp_email" type="email" required></div>
          <div><label>Phone</label><input id="phone"></div>
          <div><label>Department</label><input id="department"></div>
          <div><label>Designation</label><input id="designation"></div>
          <div><label>User Type</label><select id="user_type"><option>employee</option><option>admin</option><option>owner</option><option>vendor</option><option>customer</option><option>external</option><option>system</option></select></div>
          <div><label>Password <span id="passwordRequiredLabel" class="muted">(owner/admin only)</span></label><input id="user_password" type="password" autocomplete="new-password" placeholder="Required for owner/admin"></div>
          <div><label>Brand *</label><select id="brand_id" required><option value="1">Loading brands...</option></select></div>
          <div><label>Branch *</label><select id="branch_id" required><option value="1">Loading branches...</option></select></div>
          <div><label>Status</label><select id="status"><option>active</option><option>inactive</option><option>suspended</option><option>archived</option></select></div>
        </div>
        <div class="topbar-actions">
          <button id="createEmployeeBtn" class="btn btn-secondary" type="submit">Create Employee</button>
          <button id="updateEmployeeBtn" class="btn btn-primary" type="button" style="display:none;">Update Employee</button>
          <button id="clearEmployeeBtn" class="btn btn-light" type="button">Clear</button>
        </div>
        <div id="employeeStatus" class="status-message"></div>
      </form>

      <div class="face-register-box">
        <label>Existing Employee</label>
        <select id="employeeSelect"><option value="">Select employee</option></select>
        <button id="loadEmployeeBtn" class="btn btn-light" type="button">Load Details</button>
        <div class="mini-video-wrap"><video id="registerVideo" autoplay muted playsinline></video><canvas id="registerCanvas"></canvas></div>
          <div class="topbar-actions">
            <button id="captureFaceBtn" class="btn btn-success">Capture / Update Face</button>
            <button id="deleteFaceBtn" class="btn btn-danger" type="button" disabled>Delete Face</button>
          </div>
        <div id="faceRegisterStatus" class="status-message"></div>
      </div>
    </div>

    <div class="bulk-import-box">
      <div class="bulk-import-head">
        <div>
          <h3>Bulk Employee Import</h3>
          <p class="muted">Owner can upload a CSV or Excel (.xlsx) file. Existing employees with the same Employee Code or Email are skipped and returned together as warnings.</p>
        </div>
        <span class="badge">BULK IMPORT</span>
      </div>
      <div class="bulk-import-controls">
        <input id="employeeImportFile" type="file" accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
        <button id="importEmployeesBtn" class="btn btn-success" type="button">Import Employees</button>
        <button id="downloadImportTemplateBtn" class="btn btn-light" type="button">Download Template</button>
      </div>
      <div class="bulk-import-note">Required columns: <strong>employee_code</strong>, <strong>name</strong>, <strong>email</strong>. Optional columns include efactor_id, phone, department, designation, user_type, status, password, brand_id, branch_id, display_name, first_name, last_name, joined_at and notes.</div>
      <div id="employeeImportStatus" class="status-message"></div>
      <div id="employeeImportResult" class="bulk-import-result" style="display:none;"></div>
    </div>
  </section>
  <?php endif; ?>

  <?php if ($isOwner): ?>
  <section class="card logs-card">
    <div class="card-head"><div><h2>Today’s Recognition &amp; Attendance</h2><p class="muted">Live records stored in attendance_db.</p></div><button id="refreshBtn" class="btn btn-light">Refresh</button></div>
    <div class="table-wrap"><table><thead><tr><th>Employee</th><th>Event</th><th>Time</th><th>Confidence</th><th>Location</th></tr></thead><tbody id="eventsBody"><tr><td colspan="5" class="empty-cell">Loading...</td></tr></tbody></table></div>
  </section>
  <?php endif; ?>
</main>
</div>
<script src="assets/js/face-api.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
