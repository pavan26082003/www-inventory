<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/ui_shell.php';
startAttendanceSession();
if (empty($_SESSION['admin_id']) || !in_array($_SESSION['admin_role'] ?? '', ['owner','admin'], true)) {
    header('Location: login.php'); exit;
}
$isOwner = ($_SESSION['admin_role'] ?? '') === 'owner';
if (!$isOwner) { header('Location: live_attendance.php'); exit; }
attendanceUiOpen('Employee management', 'PEOPLE & ENROLLMENT', 'Manage employee details and face registrations.', 'employees', $isOwner, (string)($_SESSION['admin_name'] ?? 'Administrator'));
?>
<main class="workspace-main page-employees" data-active-view="employees">
<section class="card admin-card">
    <div class="card-head">
      <div>
        <h2>Employee management</h2>
        <p class="muted">Create and update employee profiles. Manage face enrollment using the camera panel.</p>
      </div>
      <span class="badge">OWNER ACCESS</span>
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
          <div><label for="brand_id">Brand ID *</label><input id="brand_id" type="text" maxlength="180" placeholder="e.g. 0012 or BR-001" required></div>
          <div><label for="branch_id">Branch ID *</label><input id="branch_id" type="text" maxlength="180" placeholder="e.g. 101 or HYD-01" required></div>
          <div><label>Status</label><select id="status"><option>active</option><option>inactive</option><option>suspended</option><option>archived</option></select></div>
        </div>
        <div class="topbar-actions">
          <button id="createEmployeeBtn" class="btn btn-secondary" type="submit">Create Employee</button>
          <button id="updateEmployeeBtn" class="btn btn-primary is-hidden" type="button">Update Employee</button>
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
  </section>
</main>
<script src="assets/js/face-api.min.js"></script>
<script src="assets/js/app.js?v=<?= (int)filemtime(__DIR__ . '/assets/js/app.js') ?>"></script>
<?php attendanceUiClose(); ?>
