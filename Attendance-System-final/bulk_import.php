<?php
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/ui_shell.php';
startAttendanceSession();
if (empty($_SESSION['admin_id']) || !in_array($_SESSION['admin_role'] ?? '', ['owner','admin'], true)) {
    header('Location: login.php'); exit;
}
$isOwner = ($_SESSION['admin_role'] ?? '') === 'owner';
if (!$isOwner) { header('Location: live_attendance.php'); exit; }
attendanceUiOpen('Bulk employee import', 'DATA MANAGEMENT', 'Import and update employees from mapped CSV or Excel files.', 'import', $isOwner, (string)($_SESSION['admin_name'] ?? 'Administrator'));
?>
<main class="workspace-main page-import" data-active-view="import">
<section class="card import-card"><div class="card-head"><div><h2>Import employees</h2><p class="muted">Map any uploaded CSV or Excel columns to employee fields, preview five rows, then confirm the import.</p></div><span class="badge badge-muted">CSV / XLSX</span></div><div class="bulk-import-box">
      <div class="bulk-import-head">
        <div>
          <h3>Upload source data</h3>
          <p class="muted">Upload a CSV or Excel (.xlsx) file, map its columns, review sample values, then import. Existing employee codes are updated; new employee codes are inserted. Full Name also updates Display Name.</p>
        </div>
        <span class="badge badge-muted">STEP 1 OF 2</span>
      </div>
      <div class="bulk-import-brand">
        <div class="bulk-import-fallback"><label for="employeeImportBrand">Fallback Brand ID <span class="muted">(if CSV has none)</span></label><input id="employeeImportBrand" type="text" maxlength="180" placeholder="e.g. 0012 or EFACTOR" autocomplete="off"></div>
        <div class="bulk-import-fallback"><label for="employeeImportBranch">Fallback Branch ID <span class="muted">(if CSV has none)</span></label><input id="employeeImportBranch" type="text" maxlength="180" placeholder="e.g. HYD-01 or 101" autocomplete="off"></div>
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
        <p class="import-hint">Employee Code, Full Name, Brand ID, and Branch ID are required. Email and Employment Type are optional. Imported User Type is always employee. Display Name follows Full Name.</p>
      </div>
      <div class="bulk-import-note">Required: <strong>employee_code</strong>, <strong>name</strong>, <strong>brand_id</strong>, and <strong>branch_id</strong> (from mapped columns or explicit ID fallback inputs). Email and Employment Type are optional. Existing employee codes update matching employee records. Name also updates Display Name. IDs are stored exactly as text, including leading zeros.</div>
      <div id="employeeImportStatus" class="status-message"></div>
      <div id="employeeImportResult" class="bulk-import-result" hidden></div>
    </div></section>
</main>
<script src="assets/js/app.js?v=<?= (int)filemtime(__DIR__ . '/assets/js/app.js') ?>"></script>
<?php attendanceUiClose(); ?>
