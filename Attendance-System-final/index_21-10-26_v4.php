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
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=20261021-mapping-ui-2">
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
          <div><label>Employee Code <span id="employeeCodeRequirement">*</span></label><input id="employee_code" placeholder="Enter employee code (e.g. EMP006)" maxlength="80" required autocomplete="off"></div>
          <div><label>eFactor ID <span class="muted">(optional)</span></label><input id="efactor_id" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="20" placeholder="Enter eFactor ID"></div>
          <div><label>Full Name *</label><input id="name" required></div>
          <div><label>Email <span class="muted">(optional for employees)</span></label><input id="emp_email" type="email"></div>
          <div><label>Phone</label><input id="phone"></div>
          <div><label>Department</label><input id="department"></div>
          <div><label>Designation</label><input id="designation"></div>
          <div><label>Employment Type <span class="muted">(optional)</span></label><input id="employement_type" maxlength="80" placeholder="e.g. full_time"></div>
          <div><label>User Type</label><select id="user_type"><option>employee</option><option>admin</option><option>owner</option><option>vendor</option><option>customer</option><option>external</option><option>system</option></select></div>
          <div><label>Password <span id="passwordRequiredLabel" class="muted">(owner/admin only)</span></label><input id="user_password" type="password" autocomplete="new-password" placeholder="Required for owner/admin"></div>
          <div><label for="brand">Brand *</label><input id="brand" type="text" list="brandSuggestions" maxlength="180" placeholder="Enter or select brand" required><datalist id="brandSuggestions"></datalist></div>
          <div><label for="brand_id">Brand ID (optional)</label><input id="brand_id" type="text" maxlength="180" placeholder="Name or alphanumeric code"></div>
          <div><label for="branch">Branch *</label><input id="branch" type="text" list="branchSuggestions" maxlength="180" placeholder="Enter or select branch" required><datalist id="branchSuggestions"></datalist></div>
          <div><label for="branch_id">Branch ID (optional)</label><input id="branch_id" type="text" maxlength="180" placeholder="Name or alphanumeric code"></div>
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
          <p class="muted">Upload a CSV or Excel (.xlsx) file, map its columns, review sample values, then import. Existing employee codes are updated; new employee codes are inserted. Full Name also updates Display Name.</p>
        </div>
        <span class="badge">BULK IMPORT</span>
      </div>
      <div class="bulk-import-brand stack-form">
        <label for="employeeImportBrand">Brand for this import (if CSV has no brand column)</label>
        <input id="employeeImportBrand" type="text" maxlength="180" placeholder="Enter brand name, e.g. Efactor" autocomplete="organization">
        <label for="employeeImportBranch">Branch for rows with a blank branch (optional)</label>
        <input id="employeeImportBranch" type="text" maxlength="180" placeholder="e.g. Main Factory">
      </div>
      <div class="bulk-import-controls">
        <input id="employeeImportFile" type="file" accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
        <button id="importEmployeesBtn" class="btn btn-success" type="button" disabled>Import Employees</button>
        <button id="downloadImportTemplateBtn" class="btn btn-light" type="button">Download Template</button>
      </div>
      <div id="employeeColumnMapping" class="import-mapping" hidden>
        <div class="import-mapping-title">
          <div><h4>Map uploaded columns</h4><p>Choose the CSV / Excel column for each employee field. Suggested matches can be changed.</p></div>
          <div class="import-mapping-meta">
            <span id="employeeImportMappedCount" class="import-mapping-count" aria-live="polite"></span>
            <span id="employeeImportRowCount" class="import-mapping-count"></span>
          </div>
        </div>
        <div id="employeeMappingGrid" class="import-mapping-grid"></div>
        <div id="employeeMappingValidation" class="import-map-validation" role="status"></div>
        <div class="import-preview-header">
          <div>
            <h5 class="import-preview-heading">Data preview</h5>
            <p class="import-preview-subtitle">First 5 employees · Preview updates when you change a mapping</p>
          </div>
          <button id="employeePreviewColumnsToggle" class="import-preview-toggle" type="button" aria-pressed="false">Show all CSV columns</button>
        </div>
        <div class="import-preview-scroll" role="region" aria-label="First five employee records" tabindex="0">
          <table id="employeeImportPreviewTable"><caption class="visually-hidden">First five rows of the uploaded file</caption></table>
        </div>
        <p class="import-hint">Employee Code, Full Name, Brand, and Branch are required. Email and Employment Type are optional. Imported User Type is always employee. Display Name follows Full Name.</p>
      </div>
      <div class="bulk-import-note">Required: <strong>employee_code</strong>, <strong>name</strong>, <strong>brand</strong> (or brand_id / import brand), and <strong>branch</strong> (or branch_id / import fallback). <strong>Email and Employment Type are optional</strong>; the employment_type CSV column maps to users.employement_type. Imported User Type always defaults to employee. Brand and branch values are stored directly on each user; no separate brand or branch master is created. Existing employee codes are updated; new employee codes are inserted. Full Name also updates Display Name.</div>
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
<script src="assets/js/app.js?v=20261021-flat-brand-v5"></script>
</body>
</html>
