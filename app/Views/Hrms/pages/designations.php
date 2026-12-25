<?php

/**
 * HRMS Designations partial
 * File: app/Views/Hrms/pages/designations.php
 * Premium redesign — delete action added to rows.
 */

if (!function_exists('esc')) {
    function esc($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('hrms_desig_site_url')) {
    function hrms_desig_site_url($path) {
        return function_exists('site_url') ? site_url($path) : '/' . ltrim((string)$path, '/');
    }
}
if (!function_exists('hrms_desig_pick')) {
    function hrms_desig_pick(array $row, array $keys, $default = '') {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row) && $row[$key] !== null && $row[$key] !== '') return $row[$key];
        }
        return $default;
    }
}
if (!function_exists('hrms_desig_status_key')) {
    function hrms_desig_status_key($value) {
        $value = strtolower(trim((string)$value));
        $value = str_replace([' ', '/', '_'], '-', $value);
        return preg_replace('/[^a-z0-9\-]/', '', $value) ?: 'active';
    }
}
if (!function_exists('hrms_desig_option_label')) {
    function hrms_desig_option_label(array $row, array $keys, $fallback) {
        $label = trim((string)hrms_desig_pick($row, $keys, ''));
        return $label !== '' ? $label : $fallback;
    }
}

$designationsRaw = is_array($designations   ?? null) ? $designations   : [];
$departmentsRaw  = is_array($departmentsRaw ?? null) ? $departmentsRaw : [];

$designationCreateUrl = $designationCreateUrl ?? hrms_desig_site_url('hrms/admin/designations/store');
$designationUpdateBase= $designationUpdateBase ?? hrms_desig_site_url('hrms/admin/designations/update');
$designationDeleteBase= $designationDeleteBase ?? hrms_desig_site_url('hrms/admin/designations/delete');

$departmentOptions = [];
foreach ($departmentsRaw as $department) {
    $id = (int)hrms_desig_pick($department, ['id','department_id'], 0);
    if ($id > 0) $departmentOptions[$id] = ['id' => $id, 'label' => hrms_desig_option_label($department, ['department_name','name','title'], 'Department #'.$id)];
}

$designationRows              = [];
$designationOptions           = [];
$departmentFilterOptions      = [];
$gradeFilterOptions           = [];
$statusFilterOptions          = [];
$assignedEmployeesCalculated  = 0;
$activeDesignationsCalculated = 0;
$departmentNames              = [];

foreach ($designationsRaw as $designation) {
    $id             = (int)hrms_desig_pick($designation, ['id','designation_id','db_id'], 0);
    $title          = trim((string)hrms_desig_pick($designation, ['designation_name','title','name'], 'Untitled Designation'));
    $code           = trim((string)hrms_desig_pick($designation, ['designation_code','code'], ''));
    $departmentId   = (int)hrms_desig_pick($designation, ['department_id'], 0);
    $departmentName = trim((string)hrms_desig_pick($designation, ['department_name','department'], 'Not Assigned'));
    $reportsToId    = (int)hrms_desig_pick($designation, ['reports_to_designation_id','reports_to_id'], 0);
    $reportsToName  = trim((string)hrms_desig_pick($designation, ['reports_to_name','reports_to'], 'Not Assigned'));
    $grade          = trim((string)hrms_desig_pick($designation, ['pay_grade','grade'], 'Not Set'));
    $level          = trim((string)hrms_desig_pick($designation, ['level_name','level'], ''));
    $employeesCount = (int)hrms_desig_pick($designation, ['employees','employee_count','headcount'], 0);
    $status         = ucwords(str_replace('_', ' ', strtolower((string)hrms_desig_pick($designation, ['status'], 'Active'))));
    $description    = (string)hrms_desig_pick($designation, ['description','notes'], '');

    if ($departmentId > 0 && !isset($departmentOptions[$departmentId]) && $departmentName !== '' && strtolower($departmentName) !== 'not assigned')
        $departmentOptions[$departmentId] = ['id' => $departmentId, 'label' => $departmentName];
    if ($departmentName !== '' && strtolower($departmentName) !== 'not assigned') { $departmentFilterOptions[$departmentName] = $departmentName; $departmentNames[$departmentName] = true; }
    if ($grade !== '' && strtolower($grade) !== 'not set') $gradeFilterOptions[$grade] = $grade;

    $statusKey = hrms_desig_status_key($status);
    $statusFilterOptions[$statusKey] = $status;
    if ($statusKey === 'active') $activeDesignationsCalculated++;

    $assignedEmployeesCalculated += $employeesCount;

    $row = [
        'id'                       => $id,
        'title'                    => $title,
        'code'                     => $code,
        'department_id'            => $departmentId,
        'department'               => $departmentName,
        'reports_to_designation_id'=> $reportsToId,
        'reports_to'               => $reportsToName,
        'grade'                    => $grade,
        'level'                    => $level,
        'employees'                => $employeesCount,
        'status'                   => $status,
        'status_key'               => $statusKey,
        'description'              => $description,
        'search'                   => strtolower(trim(implode(' ', [$title, $code, $departmentName, $reportsToName, $grade, $level, $employeesCount, $status]))),
    ];
    $designationRows[] = $row;
    if ($id > 0) $designationOptions[$id] = ['id' => $id, 'label' => $title];
}

ksort($departmentFilterOptions); ksort($gradeFilterOptions); ksort($statusFilterOptions);
usort($departmentOptions, fn($a,$b) => strcasecmp((string)$a['label'], (string)$b['label']));
usort($designationOptions,fn($a,$b) => strcasecmp((string)$a['label'], (string)$b['label']));

$totalDesignations   = isset($totalDesignations)   ? (int)$totalDesignations   : count($designationRows);
$activeDesignations  = isset($activeDesignations)  ? (int)$activeDesignations  : $activeDesignationsCalculated;
$assignedEmployees   = isset($assignedEmployees)   ? (int)$assignedEmployees   : $assignedEmployeesCalculated;
$departmentsCovered  = isset($departmentsCovered)  ? (int)$departmentsCovered  : count($departmentNames);

$designationRecords = [];
foreach ($designationRows as $row) {
    $key = $row['id'] > 0 ? (string)$row['id'] : $row['title'];
    $designationRecords[$key] = $row;
}
$designationRecordsJson = json_encode($designationRecords, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT);
?>

<section class="ems-desig-page" data-ems-desig-page>
<style>
/* ─── Root local aliases ─────────────────────────────── */
.ems-desig-page {
    --g-bg:           var(--ems-surface);
    --g-bg-soft:      var(--ems-surface-soft);
    --g-ctrl:         var(--ems-control-bg);
    --g-ctrl-hov:     var(--ems-control-hover-bg);
    --g-text:         var(--ems-text);
    --g-deep:         var(--ems-text-deep);
    --g-muted:        var(--ems-muted);
    --g-muted2:       var(--ems-muted-2);
    --g-border:       var(--ems-border);
    --g-border-card:  var(--ems-border-card);
    --g-border-ctrl:  var(--ems-border-control);
    --g-border-hov:   var(--ems-border-control-hover);
    --g-primary:      var(--ems-primary);
    --g-primary-soft: var(--ems-primary-soft);
    --g-primary-grad: var(--ems-primary-gradient);
    --g-green:        var(--ems-green);
    --g-red:          var(--ems-red);
    --g-orange:       var(--ems-orange);
    --g-blue:         var(--ems-blue);
    --g-on-primary:   var(--ems-on-primary, #fff);
    --g-shadow:       var(--ems-shadow-card);
    --g-shadow-hov:   var(--ems-shadow-card-hover);
    --g-shadow-focus: var(--ems-shadow-focus);
    --g-radius-xl:    var(--ems-radius-xl);
    --g-radius-lg:    var(--ems-radius-lg);
    --g-radius-md:    var(--ems-radius-md);
    --g-backdrop:     var(--ems-backdrop-bg);
    width: 100%;
    max-width: 100%;
    min-width: 0;
    overflow-x: hidden;
    color: var(--g-text);
}
.ems-desig-page *, .ems-desig-page *::before, .ems-desig-page *::after { box-sizing: border-box; }

/* ─── Shell ──────────────────────────────────────────── */
.desig-shell { display: grid; gap: 16px; width: 100%; min-width: 0; }

/* ─── Page header ────────────────────────────────────── */
.desig-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
}
.desig-head h1 {
    margin: 0;
    font-size: clamp(22px, 2vw, 28px);
    font-weight: 600;
    color: var(--g-deep);
    letter-spacing: -0.03em;
    line-height: 1.1;
}
.desig-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

/* ─── Buttons ────────────────────────────────────────── */
.desig-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    min-height: 40px;
    padding: 0 14px;
    border: 1px solid var(--g-border-ctrl);
    border-radius: var(--g-radius-md);
    background: var(--g-bg);
    color: var(--g-deep);
    font-size: 12.5px;
    font-weight: 550;
    cursor: pointer;
    white-space: nowrap;
    outline: 0;
    transition: transform 0.16s ease, border-color 0.16s ease, background 0.16s ease, box-shadow 0.16s ease;
}
.desig-btn svg { width: 16px; height: 16px; }
.desig-btn:hover { transform: translateY(-1px); border-color: var(--g-border-hov); background: var(--g-ctrl-hov); }
.desig-btn-primary { border-color: transparent; background: var(--g-primary-grad); color: var(--g-on-primary); box-shadow: 0 6px 20px color-mix(in srgb, var(--g-primary) 25%, transparent); }
.desig-btn-primary:hover { background: var(--g-primary-grad); }

/* ─── Stat cards ─────────────────────────────────────── */
.desig-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}
.desig-stat {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 20px;
    background: var(--g-bg);
    border: 1px solid var(--g-border-card);
    border-radius: var(--g-radius-xl);
    box-shadow: var(--g-shadow);
    transition: transform 0.18s ease, box-shadow 0.18s ease;
    min-width: 0;
}
.desig-stat:hover { transform: translateY(-2px); box-shadow: var(--g-shadow-hov); }
.desig-stat-icon {
    width: 50px; height: 50px;
    border-radius: 16px;
    display: grid; place-items: center;
    flex: 0 0 50px;
    background: var(--g-primary-soft);
    color: var(--g-primary);
}
.desig-stat-icon svg { width: 24px; height: 24px; }
.desig-stat-icon.green  { color: var(--g-green);  background: color-mix(in srgb, var(--g-green)  14%, var(--g-bg)); }
.desig-stat-icon.orange { color: var(--g-orange); background: color-mix(in srgb, var(--g-orange) 14%, var(--g-bg)); }
.desig-stat-icon.blue   { color: var(--g-blue);   background: color-mix(in srgb, var(--g-blue)   14%, var(--g-bg)); }
.desig-stat-body { min-width: 0; }
.desig-stat-label { display: block; font-size: 11px; font-weight: 550; color: var(--g-muted); text-transform: uppercase; letter-spacing: 0.05em; }
.desig-stat-value { display: block; font-size: 30px; font-weight: 650; color: var(--g-deep); letter-spacing: -0.04em; line-height: 1.1; margin-top: 4px; }
.desig-stat-note  { display: block; font-size: 11.5px; font-weight: 450; color: var(--g-muted); margin-top: 4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

/* ─── Table card ─────────────────────────────────────── */
.desig-card {
    background: var(--g-bg);
    border: 1px solid var(--g-border-card);
    border-radius: var(--g-radius-xl);
    box-shadow: var(--g-shadow);
    overflow: hidden;
}

/* ─── Filter bar ─────────────────────────────────────── */
.desig-filter-bar {
    display: grid;
    grid-template-columns: minmax(0,1.8fr) minmax(0,1fr) minmax(0,1fr);
    gap: 10px;
    padding: 16px;
    border-bottom: 1px solid var(--g-border);
    background: var(--g-bg-soft);
}
.desig-search-wrap { position: relative; min-width: 0; }
.desig-search-wrap svg { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: var(--g-muted); pointer-events: none; }
.desig-filter-input, .desig-filter-select {
    width: 100%; height: 40px;
    border: 1px solid var(--g-border-ctrl);
    border-radius: var(--g-radius-md);
    background: var(--g-bg);
    color: var(--g-deep);
    font-size: 12.5px; font-weight: 450;
    outline: 0;
    transition: border-color 0.16s ease, box-shadow 0.16s ease;
}
.desig-filter-input { padding: 0 12px 0 36px; }
.desig-filter-input::placeholder { color: var(--g-muted); }
.desig-filter-select {
    padding: 0 34px 0 12px;
    appearance: none; -webkit-appearance: none;
    background-image: linear-gradient(45deg, transparent 50%, var(--g-muted) 50%), linear-gradient(135deg, var(--g-muted) 50%, transparent 50%);
    background-position: calc(100% - 16px) 50%, calc(100% - 10px) 50%;
    background-size: 5px 5px; background-repeat: no-repeat;
}
.desig-filter-input:focus, .desig-filter-select:focus { border-color: var(--g-primary); box-shadow: var(--g-shadow-focus); }

/* ─── Table ──────────────────────────────────────────── */
.desig-table-wrap { padding: 12px; }
.desig-table { display: block; width: 100%; min-width: 0; }
.desig-table thead, .desig-table tbody { display: block; width: 100%; min-width: 0; }
.desig-table thead tr, .desig-table tbody tr {
    display: grid;
    grid-template-columns: minmax(0,1.4fr) minmax(0,1fr) 100px minmax(0,1fr) 90px 88px;
    align-items: center;
    width: 100%; min-width: 0; gap: 0;
}
.desig-table thead { padding: 0 4px 4px; }
.desig-table thead tr { height: 36px; }
.desig-table th {
    display: flex;
    align-items: center;
    padding: 0 12px;
    font-size: 10.5px;
    font-weight: 550;
    color: var(--g-muted);
    text-transform: uppercase;
    letter-spacing: 0.05em;
    white-space: nowrap;
    overflow: hidden;
}
.desig-table tbody { display: grid; gap: 6px; }
.desig-table tbody tr {
    background: var(--g-bg);
    border: 1px solid var(--g-border-card);
    border-radius: 14px;
    transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
    overflow: visible;
}
.desig-table tbody tr:hover { transform: translateY(-1px); box-shadow: var(--g-shadow-hov); border-color: var(--g-border-hov); }
.desig-table td { display: block; padding: 13px 12px; min-width: 0; overflow: hidden; font-size: 12.5px; font-weight: 450; color: var(--g-text); }

/* ─── Cell content ───────────────────────────────────── */
.desig-title-cell { font-size: 13px; font-weight: 600; color: var(--g-deep); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.desig-code-cell  { font-size: 11px; font-weight: 450; color: var(--g-muted); margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.desig-cell-sub   { font-size: 11px; font-weight: 450; color: var(--g-muted); margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

/* ─── Badges / pills ─────────────────────────────────── */
.desig-grade, .desig-count {
    display: inline-flex; align-items: center; height: 24px; padding: 0 10px;
    border-radius: 999px; font-size: 11.5px; font-weight: 550;
    color: var(--g-primary); background: var(--g-primary-soft);
    white-space: nowrap;
}
.desig-count { color: var(--g-blue); background: color-mix(in srgb, var(--g-blue) 12%, var(--g-bg)); }

.desig-status {
    display: inline-flex; align-items: center; gap: 6px;
    height: 24px; padding: 0 10px;
    border-radius: 999px; font-size: 11.5px; font-weight: 550;
    color: var(--g-green); background: color-mix(in srgb, var(--g-green) 12%, var(--g-bg));
    white-space: nowrap;
}
.desig-status::before { content: ''; width: 6px; height: 6px; border-radius: 999px; background: currentColor; flex-shrink: 0; }
.desig-status.inactive, .desig-status.disabled { color: var(--g-red); background: color-mix(in srgb, var(--g-red) 10%, var(--g-bg)); }
.desig-status.pending  { color: var(--g-orange); background: color-mix(in srgb, var(--g-orange) 12%, var(--g-bg)); }

/* ─── Row actions ────────────────────────────────────── */
.desig-row-actions { display: flex; align-items: center; justify-content: flex-end; gap: 6px; flex-wrap: nowrap; }
.desig-icon-btn {
    width: 32px; height: 32px;
    border: 1px solid var(--g-border-ctrl);
    border-radius: 10px;
    background: var(--g-bg);
    color: var(--g-deep);
    display: grid; place-items: center;
    cursor: pointer; outline: 0; flex-shrink: 0;
    transition: background 0.16s ease, border-color 0.16s ease, transform 0.16s ease;
}
.desig-icon-btn svg { width: 14px; height: 14px; }
.desig-icon-btn:hover { background: var(--g-ctrl-hov); border-color: var(--g-border-hov); transform: translateY(-1px); }
.desig-icon-btn.danger { color: var(--g-red); border-color: color-mix(in srgb, var(--g-red) 22%, var(--g-border-ctrl)); background: color-mix(in srgb, var(--g-red) 5%, var(--g-bg)); }
.desig-icon-btn.danger:hover { background: color-mix(in srgb, var(--g-red) 10%, var(--g-bg)); }

/* ─── Empty state ────────────────────────────────────── */
.desig-empty { display: none; padding: 48px 24px; text-align: center; color: var(--g-muted); font-size: 13px; font-weight: 450; }
.desig-empty.is-visible { display: block; }

/* ─── Footer ─────────────────────────────────────────── */
.desig-foot {
    display: flex; align-items: center; justify-content: space-between;
    gap: 14px; padding: 14px 16px; border-top: 1px solid var(--g-border);
    color: var(--g-muted); font-size: 12px; font-weight: 450; flex-wrap: wrap;
}

/* ─── Modal ──────────────────────────────────────────── */
.desig-modal {
    position: fixed;
    top: var(--ems-navbar-h, 78px); left: var(--sidebar-w, 280px); right: 0; bottom: 0;
    z-index: 10000; display: none; align-items: center; justify-content: center;
    padding: clamp(12px, 3vw, 30px); overflow: auto;
}
.desig-modal.is-open { display: flex; }
.desig-modal-backdrop {
    position: fixed;
    top: var(--ems-navbar-h, 78px); left: var(--sidebar-w, 280px); right: 0; bottom: 0;
    background: var(--g-backdrop); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);
}
.desig-modal-card {
    position: relative; z-index: 1;
    width: min(860px, 100%); max-height: min(86vh, 780px);
    background: var(--g-bg); border: 1px solid var(--g-border-card);
    border-radius: 22px; overflow: hidden; display: flex; flex-direction: column;
    box-shadow: 0 24px 70px color-mix(in srgb, var(--g-deep) 18%, transparent);
}
.desig-modal-head {
    display: flex; align-items: flex-start; justify-content: space-between; gap: 16px;
    padding: 22px 24px 18px; border-bottom: 1px solid var(--g-border);
    background: linear-gradient(135deg, var(--g-bg), var(--g-bg-soft)); flex-shrink: 0;
}
.desig-modal-kicker { font-size: 10.5px; font-weight: 650; color: var(--g-primary); letter-spacing: 0.08em; text-transform: uppercase; }
.desig-modal-head h2 { margin: 5px 0 0; font-size: clamp(20px, 2vw, 24px); font-weight: 600; color: var(--g-deep); letter-spacing: -0.03em; }
.desig-modal-head p  { margin: 6px 0 0; font-size: 12.5px; font-weight: 450; color: var(--g-muted); line-height: 1.5; }
.desig-modal-close { width: 38px; height: 38px; border: 1px solid var(--g-border-ctrl); border-radius: 12px; background: var(--g-bg); color: var(--g-deep); display: grid; place-items: center; cursor: pointer; outline: 0; flex-shrink: 0; transition: background 0.14s ease; }
.desig-modal-close svg { width: 16px; height: 16px; }
.desig-modal-close:hover { background: var(--g-ctrl-hov); }

/* Form */
.desig-form { overflow: auto; flex: 1; }
.desig-form-body { padding: 22px 24px 8px; }
.desig-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 14px; }
.desig-field.full { grid-column: 1 / -1; }
.desig-field label { display: block; margin-bottom: 7px; font-size: 11.5px; font-weight: 550; color: var(--g-muted); }
.desig-field label b { color: var(--g-red); }
.desig-input, .desig-select, .desig-textarea {
    width: 100%; height: 40px; padding: 0 12px;
    border: 1px solid var(--g-border-ctrl); border-radius: var(--g-radius-md);
    background: var(--g-bg); color: var(--g-deep);
    font-size: 12.5px; font-weight: 450; outline: 0;
    transition: border-color 0.16s ease, box-shadow 0.16s ease;
}
.desig-select {
    appearance: none; padding-right: 32px;
    background-image: linear-gradient(45deg, transparent 50%, var(--g-muted) 50%), linear-gradient(135deg, var(--g-muted) 50%, transparent 50%);
    background-position: calc(100% - 14px) 50%, calc(100% - 8px) 50%;
    background-size: 5px 5px; background-repeat: no-repeat;
}
.desig-textarea { height: auto; min-height: 90px; padding: 10px 12px; resize: vertical; line-height: 1.5; }
.desig-input:focus, .desig-select:focus, .desig-textarea:focus { border-color: var(--g-primary); box-shadow: var(--g-shadow-focus); }

.desig-form-actions {
    position: sticky; bottom: 0; z-index: 3;
    display: flex; align-items: center; justify-content: flex-end; gap: 8px;
    padding: 16px 24px; border-top: 1px solid var(--g-border);
    background: color-mix(in srgb, var(--g-bg) 94%, transparent); backdrop-filter: blur(12px); flex-shrink: 0;
}

/* ─── Toast ──────────────────────────────────────────── */
.desig-toast {
    position: fixed; left: calc(var(--sidebar-w, 280px) + 20px); bottom: 20px; z-index: 10100;
    max-width: min(400px, calc(100vw - 48px)); padding: 12px 14px;
    border: 1px solid var(--g-border-card); border-radius: 14px;
    background: var(--g-bg); box-shadow: var(--g-shadow-hov);
    color: var(--g-deep); font-size: 12.5px; font-weight: 550;
    display: none; align-items: center; gap: 9px;
}
.desig-toast.is-visible { display: flex; }
.desig-toast.is-error   { color: var(--g-red); }
.desig-toast svg        { width: 16px; height: 16px; flex-shrink: 0; }

/* ─── Confirm popup ──────────────────────────────────── */
.desig-confirm {
    position: fixed;
    inset: 0;
    z-index: 10200;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: var(--g-backdrop);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
}
.desig-confirm.is-open { display: flex; }
.desig-confirm-card {
    width: min(380px, 100%);
    background: var(--g-bg);
    border: 1px solid var(--g-border-card);
    border-radius: 20px;
    box-shadow: 0 20px 60px color-mix(in srgb, var(--g-deep) 20%, transparent);
    padding: 28px 24px 22px;
    text-align: center;
}
.desig-confirm-icon {
    width: 52px;
    height: 52px;
    border-radius: 16px;
    display: grid;
    place-items: center;
    margin: 0 auto 16px;
    background: color-mix(in srgb, var(--g-red) 10%, var(--g-bg));
    color: var(--g-red);
    border: 1px solid color-mix(in srgb, var(--g-red) 20%, var(--g-border-card));
}
.desig-confirm-icon svg { width: 24px; height: 24px; }
.desig-confirm-title {
    margin: 0 0 8px;
    font-size: 17px;
    font-weight: 600;
    color: var(--g-deep);
    letter-spacing: -0.02em;
}
.desig-confirm-msg {
    margin: 0 0 22px;
    font-size: 13px;
    font-weight: 450;
    color: var(--g-muted);
    line-height: 1.55;
}
.desig-confirm-btns {
    display: flex;
    gap: 8px;
}
.desig-confirm-btns .desig-btn {
    flex: 1;
    justify-content: center;
}
.desig-btn-danger {
    border-color: transparent;
    background: var(--g-red);
    color: #fff;
    box-shadow: 0 4px 14px color-mix(in srgb, var(--g-red) 30%, transparent);
}
.desig-btn-danger:hover {
    background: color-mix(in srgb, var(--g-red) 88%, #000);
    transform: translateY(-1px);
}
@media (max-width: 1280px) {
    .desig-filter-bar { grid-template-columns: minmax(0,1.4fr) repeat(2, minmax(0,1fr)); }
}
@media (max-width: 1180px) {
    .desig-stats { grid-template-columns: repeat(2, minmax(0,1fr)); }
    .desig-table thead tr, .desig-table tbody tr {
        grid-template-columns: minmax(0,1.4fr) minmax(0,1fr) 90px minmax(0,1fr) 90px 88px;
    }
}
@media (max-width: 960px) {
    /* Drop Reports To column */
    .desig-table thead tr, .desig-table tbody tr {
        grid-template-columns: minmax(0,1.4fr) minmax(0,1fr) 90px 90px 88px;
    }
    .desig-table .desig-col-reports { display: none; }
    .desig-table thead th:nth-child(4) { display: none; }
}
@media (max-width: 768px) {
    .desig-head { flex-direction: column; align-items: stretch; }
    .desig-actions { justify-content: flex-start; }
    .desig-stats { grid-template-columns: 1fr; }
    .desig-filter-bar { grid-template-columns: 1fr 1fr; }
    .desig-search-wrap { grid-column: 1 / -1; }
    .desig-modal, .desig-modal-backdrop { left: 0; top: var(--ems-navbar-mobile-h, 72px); }
    .desig-toast { left: 14px; right: 14px; }
    .desig-form-grid { grid-template-columns: 1fr; }
    .desig-field.full { grid-column: auto; }
    .desig-modal-head, .desig-form-body, .desig-form-actions { padding-left: 18px; padding-right: 18px; }
    .desig-form-actions { flex-direction: column-reverse; align-items: stretch; }
    .desig-form-actions .desig-btn { justify-content: center; }

    .desig-table thead { display: none; }
    .desig-table tbody { gap: 10px; }
    .desig-table tbody tr {
        grid-template-columns: 1fr 1fr;
        padding: 14px; gap: 10px;
    }
    .desig-table td { padding: 0; overflow: visible; }
    .desig-table td:first-child { grid-column: 1 / -1; }
    .desig-table td:last-child  { grid-column: 1 / -1; }
    .desig-table .desig-col-reports { display: block; }
    .desig-table td[data-mobile-label]::before {
        content: attr(data-mobile-label);
        display: block; margin-bottom: 4px;
        font-size: 10px; font-weight: 550; color: var(--g-muted);
        text-transform: uppercase; letter-spacing: 0.04em;
    }
    .desig-row-actions { justify-content: flex-start; }
}
@media (max-width: 480px) {
    .desig-table tbody tr { grid-template-columns: 1fr; }
    .desig-filter-bar { grid-template-columns: 1fr; }
    .desig-search-wrap { grid-column: auto; }
}
</style>

<div class="desig-shell">
    <!-- ── Page header ── -->
    <header class="desig-head">
        <div><h1>Designations</h1></div>
        <div class="desig-actions">
            <button type="button" class="desig-btn desig-btn-primary" data-desig-action="create">
                <i data-lucide="plus"></i>Add Designation
            </button>
        </div>
    </header>

    <!-- ── Stat cards ── -->
    <div class="desig-stats">
        <div class="desig-stat">
            <span class="desig-stat-icon primary"><i data-lucide="badge-check"></i></span>
            <div class="desig-stat-body">
                <span class="desig-stat-label">Total Designations</span>
                <strong class="desig-stat-value"><?= number_format((int)$totalDesignations); ?></strong>
                <span class="desig-stat-note"><?= number_format((int)$activeDesignations); ?> active roles</span>
            </div>
        </div>
        <div class="desig-stat">
            <span class="desig-stat-icon green"><i data-lucide="circle-check-big"></i></span>
            <div class="desig-stat-body">
                <span class="desig-stat-label">Active Designations</span>
                <strong class="desig-stat-value"><?= number_format((int)$activeDesignations); ?></strong>
                <span class="desig-stat-note">Currently usable roles</span>
            </div>
        </div>
        <div class="desig-stat">
            <span class="desig-stat-icon blue"><i data-lucide="users-round"></i></span>
            <div class="desig-stat-body">
                <span class="desig-stat-label">Employees Mapped</span>
                <strong class="desig-stat-value"><?= number_format((int)$assignedEmployees); ?></strong>
                <span class="desig-stat-note">Assigned employees</span>
            </div>
        </div>
        <div class="desig-stat">
            <span class="desig-stat-icon orange"><i data-lucide="building-2"></i></span>
            <div class="desig-stat-body">
                <span class="desig-stat-label">Departments Covered</span>
                <strong class="desig-stat-value"><?= number_format((int)$departmentsCovered); ?></strong>
                <span class="desig-stat-note">Departments with roles</span>
            </div>
        </div>
    </div>

    <!-- ── Table card ── -->
    <article class="desig-card">
        <!-- Filter bar -->
        <div class="desig-filter-bar">
            <label class="desig-search-wrap">
                <i data-lucide="search"></i>
                <input type="search" class="desig-filter-input" placeholder="Search designations, grade, department…" data-desig-filter="search">
            </label>
            <select class="desig-filter-select" data-desig-filter="department" aria-label="Filter by department">
                <option value="">All Departments</option>
                <?php foreach ($departmentFilterOptions as $dl): ?><option value="<?= esc($dl); ?>"><?= esc($dl); ?></option><?php endforeach; ?>
            </select>
            <select class="desig-filter-select" data-desig-filter="grade" aria-label="Filter by grade">
                <option value="">All Grades</option>
                <?php foreach ($gradeFilterOptions as $gl): ?><option value="<?= esc($gl); ?>"><?= esc($gl); ?></option><?php endforeach; ?>
            </select>
        </div>

        <!-- Table -->
        <div class="desig-table-wrap">
            <table class="desig-table">
                <thead>
                    <tr>
                        <th>Designation</th>
                        <th>Department</th>
                        <th>Grade</th>
                        <th class="desig-col-reports">Reports To</th>
                        <th>Employees</th>
                        <th style="text-align:right">Actions</th>
                    </tr>
                </thead>
                <tbody data-desig-table-body>
                    <?php foreach ($designationRows as $row): ?>
                    <tr data-desig-row
                        data-desig-key="<?= esc($row['id'] > 0 ? $row['id'] : $row['title']); ?>"
                        data-department="<?= esc($row['department']); ?>"
                        data-grade="<?= esc($row['grade']); ?>"
                        data-search="<?= esc($row['search']); ?>">

                        <!-- Designation + code -->
                        <td>
                            <div class="desig-title-cell"><?= esc($row['title']); ?></div>
                            <div class="desig-code-cell"><?= esc($row['code'] !== '' ? $row['code'] : 'No code'); ?><?= $row['level'] !== '' ? ' · ' . esc($row['level']) : ''; ?></div>
                        </td>

                        <!-- Department -->
                        <td data-mobile-label="Department">
                            <span class="desig-title-cell" style="font-size:12.5px;font-weight:550"><?= esc($row['department']); ?></span>
                        </td>

                        <!-- Grade -->
                        <td data-mobile-label="Grade">
                            <span class="desig-grade"><?= esc($row['grade']); ?></span>
                        </td>

                        <!-- Reports To -->
                        <td class="desig-col-reports" data-mobile-label="Reports To">
                            <span style="font-size:12.5px;font-weight:500;color:var(--g-deep);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:block"><?= esc($row['reports_to']); ?></span>
                        </td>

                        <!-- Employees -->
                        <td data-mobile-label="Employees">
                            <span class="desig-count"><?= number_format((int)$row['employees']); ?></span>
                        </td>

                        <!-- Actions -->
                        <td data-mobile-label="Actions">
                            <div class="desig-row-actions">
                                <button type="button" class="desig-icon-btn"
                                    data-desig-action="edit"
                                    data-desig-id="<?= esc($row['id'] > 0 ? $row['id'] : $row['title']); ?>"
                                    title="Edit designation">
                                    <i data-lucide="pencil"></i>
                                </button>
                                <button type="button" class="desig-icon-btn danger"
                                    data-desig-action="delete"
                                    data-desig-id="<?= esc($row['id'] > 0 ? $row['id'] : $row['title']); ?>"
                                    title="Delete designation">
                                    <i data-lucide="trash-2"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="desig-empty" data-desig-empty>No designations found for the selected filters.</div>
        </div>

        <footer class="desig-foot">
            <div data-desig-footer-info>Showing <?= count($designationRows); ?> of <?= (int)$totalDesignations; ?> designations</div>
        </footer>
    </article>
</div>

<!-- ── Add / Edit modal ── -->
<div class="desig-modal" data-desig-modal aria-hidden="true">
    <div class="desig-modal-backdrop" data-desig-close></div>
    <div class="desig-modal-card" role="dialog" aria-modal="true" aria-labelledby="desigModalTitle">
        <div class="desig-modal-head">
            <div>
                <div class="desig-modal-kicker">Organization Setup</div>
                <h2 id="desigModalTitle" data-desig-modal-title>Add Designation</h2>
                <p>Title, department, reporting line, grade, and level.</p>
            </div>
            <button type="button" class="desig-modal-close" data-desig-close aria-label="Close designation form"><i data-lucide="x"></i></button>
        </div>
        <form class="desig-form" method="post" action="<?= esc($designationCreateUrl); ?>" data-desig-form
              data-create-action="<?= esc($designationCreateUrl); ?>"
              data-update-base="<?= esc($designationUpdateBase); ?>">
            <input type="hidden" name="id" data-desig-form-field="id">
            <div class="desig-form-body">
                <div class="desig-form-grid">
                    <div class="desig-field"><label>Designation Name <b>*</b></label><input class="desig-input" type="text" name="designation_name" data-desig-form-field="title" required maxlength="150" autocomplete="off" placeholder="e.g. Senior Engineer"></div>
                    <div class="desig-field"><label>Designation Code</label><input class="desig-input" type="text" name="designation_code" data-desig-form-field="code" maxlength="50" autocomplete="off" placeholder="e.g. SE-001"></div>
                    <div class="desig-field"><label>Department <b>*</b></label>
                        <select class="desig-select" name="department_id" data-desig-form-field="department_id" required>
                            <option value="">Select Department</option>
                            <?php foreach ($departmentOptions as $o): ?><option value="<?= (int)$o['id']; ?>"><?= esc($o['label']); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="desig-field"><label>Reports To</label>
                        <select class="desig-select" name="reports_to_designation_id" data-desig-form-field="reports_to_designation_id">
                            <option value="">No Reporting Designation</option>
                            <?php foreach ($designationOptions as $o): ?><option value="<?= (int)$o['id']; ?>"><?= esc($o['label']); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="desig-field"><label>Pay Grade</label><input class="desig-input" type="text" name="pay_grade" data-desig-form-field="grade" maxlength="60" autocomplete="off" placeholder="e.g. L4"></div>
                    <div class="desig-field"><label>Level</label><input class="desig-input" type="text" name="level_name" data-desig-form-field="level" maxlength="80" autocomplete="off" placeholder="e.g. Mid-Senior"></div>
                    <div class="desig-field full"><label>Description</label><textarea class="desig-textarea" name="description" data-desig-form-field="description" placeholder="Optional designation notes…"></textarea></div>
                </div>
            </div>
            <div class="desig-form-actions">
                <button type="button" class="desig-btn" data-desig-close>Cancel</button>
                <button type="submit" class="desig-btn desig-btn-primary" data-desig-submit>Save Designation</button>
            </div>
        </form>
    </div>
</div>

<!-- ── Delete confirm popup ── -->
<div class="desig-confirm" data-desig-confirm aria-hidden="true">
    <div class="desig-confirm-card" role="dialog" aria-modal="true" aria-labelledby="desigConfirmTitle">
        <div class="desig-confirm-icon"><i data-lucide="trash-2"></i></div>
        <h3 class="desig-confirm-title" id="desigConfirmTitle">Delete Designation?</h3>
        <p class="desig-confirm-msg" data-desig-confirm-msg>This designation will be permanently removed. If employees are assigned to it, your backend may block this action.</p>
        <div class="desig-confirm-btns">
            <button type="button" class="desig-btn" data-desig-confirm-cancel>Cancel</button>
            <button type="button" class="desig-btn desig-btn-danger" data-desig-confirm-ok><i data-lucide="trash-2"></i>Delete</button>
        </div>
    </div>
</div>

<!-- ── Toast ── -->
<div class="desig-toast" data-desig-toast></div>

<!-- ── Records JSON ── -->
<script type="application/json" data-desig-records><?= $designationRecordsJson ?: '{}'; ?></script>

<script>
(function () {
    const root          = document.currentScript.closest('[data-ems-desig-page]');
    if (!root) return;
    const rows          = Array.from(root.querySelectorAll('[data-desig-row]'));
    const searchInput   = root.querySelector('[data-desig-filter="search"]');
    const deptFilter    = root.querySelector('[data-desig-filter="department"]');
    const gradeFilter   = root.querySelector('[data-desig-filter="grade"]');
    const emptyState    = root.querySelector('[data-desig-empty]');
    const footerInfo    = root.querySelector('[data-desig-footer-info]');
    const modal         = root.querySelector('[data-desig-modal]');
    const form          = root.querySelector('[data-desig-form]');
    const modalTitle    = root.querySelector('[data-desig-modal-title]');
    const submitBtn     = root.querySelector('[data-desig-submit]');
    const toast         = root.querySelector('[data-desig-toast]');
    const confirmEl     = root.querySelector('[data-desig-confirm]');
    const recordsNode   = root.querySelector('[data-desig-records]');
    const records       = recordsNode ? JSON.parse(recordsNode.textContent || '{}') : {};
    const deleteBase    = <?= json_encode($designationDeleteBase, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT); ?>;

    let pendingDeleteId = null;

    function openConfirm(id, name) {
        if (!confirmEl) { return window.confirm('Delete this designation?') ? Promise.resolve() : Promise.reject(); }
        pendingDeleteId = id;
        const msg = confirmEl.querySelector('[data-desig-confirm-msg]');
        if (msg) msg.textContent = 'Delete "' + (name || 'this designation') + '"? If employees are assigned, your backend may block this action.';
        confirmEl.classList.add('is-open');
        confirmEl.setAttribute('aria-hidden', 'false');
        if (window.lucide) lucide.createIcons({ attrs: { 'stroke-width': 2 } });
    }

    function closeConfirm() {
        if (!confirmEl) return;
        confirmEl.classList.remove('is-open');
        confirmEl.setAttribute('aria-hidden', 'true');
        pendingDeleteId = null;
    }

    function normalize(v) { return String(v||'').toLowerCase().trim(); }
    function buildUrl(base, id) { return String(base||'').replace(/\/+$/, '') + '/' + encodeURIComponent(String(id||'')); }

    function refreshPage() {
        if (window.HRMS && typeof window.HRMS.loadPage === 'function') { window.HRMS.loadPage('designations'); return; }
        if (typeof window.loadHrmsPage === 'function') { window.loadHrmsPage('designations'); return; }
        window.location.reload();
    }

    function showToast(msg, err) {
        if (!toast) {
            if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === 'function') {
                window.HRMS_ADMIN.showToast(msg, err ? 'error' : 'info');
                return;
            }
            var host = document.getElementById('hrmsSoftToastHost');
            if (!host) {
                host = document.createElement('div');
                host.id = 'hrmsSoftToastHost';
                host.style.cssText = 'position:fixed;top:18px;right:18px;z-index:99999;display:grid;gap:8px;width:min(360px,calc(100vw - 28px));pointer-events:none;';
                document.body.appendChild(host);
            }
            var el = document.createElement('div');
            el.style.cssText = 'background:' + (err ? '#b91c1c' : '#047857') + ';color:#fff;border-radius:10px;padding:10px 12px;font:600 12.5px/1.4 Outfit,system-ui,sans-serif;box-shadow:0 10px 30px rgba(15,23,42,.18);';
            el.textContent = String(msg || '');
            host.appendChild(el);
            setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 3000);
            return;
        }
        toast.className = 'desig-toast is-visible' + (err ? ' is-error' : '');
        toast.innerHTML = '<i data-lucide="' + (err ? 'circle-alert' : 'circle-check') + '"></i><span>' + msg + '</span>';
        if (window.lucide) lucide.createIcons({ attrs: { 'stroke-width': 2 } });
        clearTimeout(root.__desigTimer);
        root.__desigTimer = setTimeout(() => { toast.className = 'desig-toast'; toast.textContent = ''; }, 3000);
    }

    function setField(name, value) {
        const f = form ? form.querySelector('[data-desig-form-field="' + name + '"]') : null;
        if (f) f.value = value == null ? '' : String(value);
    }

    function filterRows() {
        const q = normalize(searchInput ? searchInput.value : '');
        const d = deptFilter   ? deptFilter.value   : '';
        const g = gradeFilter  ? gradeFilter.value  : '';
        let count = 0;
        rows.forEach(r => {
            const show = (!q || normalize(r.dataset.search).includes(q))
                      && (!d || r.dataset.department === d)
                      && (!g || r.dataset.grade === g);
            r.style.display = show ? '' : 'none';
            if (show) count++;
        });
        if (emptyState) emptyState.classList.toggle('is-visible', count === 0);
        if (footerInfo) footerInfo.textContent = count
            ? 'Showing ' + count + ' of ' + rows.length + ' designations'
            : 'No designations found';
    }

    function openModal(mode, key) {
        if (!modal || !form) return;
        form.reset();
        const rec    = key ? records[key] : null;
        const isEdit = mode === 'edit' && rec;
        form.action  = isEdit ? buildUrl(form.dataset.updateBase, rec.id) : form.dataset.createAction;
        if (modalTitle) modalTitle.textContent = isEdit ? 'Edit Designation' : 'Add Designation';
        if (submitBtn)  submitBtn.textContent  = isEdit ? 'Update Designation' : 'Save Designation';
        setField('id',                       isEdit ? rec.id : '');
        setField('title',                    isEdit ? rec.title : '');
        setField('code',                     isEdit ? rec.code : '');
        setField('department_id',            isEdit ? rec.department_id : '');
        setField('reports_to_designation_id',isEdit ? rec.reports_to_designation_id : '');
        setField('grade',                    isEdit ? rec.grade : '');
        setField('level',                    isEdit ? rec.level : '');
        setField('description',              isEdit ? rec.description : '');
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        setTimeout(() => { const f = form.querySelector('input:not([type="hidden"])'); if (f) f.focus(); }, 80);
        if (window.lucide) lucide.createIcons({ attrs: { 'stroke-width': 2 } });
    }

    function closeModal() {
        if (!modal) return;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
    }

    async function post(url, data) {
        const res = await fetch(url, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, body: data });
        const text = await res.text();
        let payload = null;
        try { payload = text ? JSON.parse(text) : null; } catch {}
        if (!res.ok || (payload && payload.success === false)) throw new Error((payload && payload.message) || text || 'Request failed.');
        return payload || { success: true, message: 'Saved.' };
    }

    [searchInput, deptFilter, gradeFilter].forEach(f => {
        if (f) f.addEventListener(f.tagName === 'INPUT' ? 'input' : 'change', filterRows);
    });

    root.addEventListener('click', async function (e) {
        if (e.target.closest('[data-desig-close]') && root.contains(e.target)) { closeModal(); return; }

        /* Confirm popup buttons */
        if (e.target.closest('[data-desig-confirm-cancel]') && root.contains(e.target)) { closeConfirm(); return; }
        if (e.target.closest('[data-desig-confirm-ok]') && root.contains(e.target)) {
            const id = pendingDeleteId;
            closeConfirm();
            if (!id) return;
            const fd = new FormData(); fd.append('id', id);
            try {
                const p = await post(buildUrl(deleteBase, id), fd);
                showToast((p && p.message) || 'Designation deleted.', false);
                setTimeout(refreshPage, 650);
            } catch (err) { showToast(err.message || 'Delete failed.', true); }
            return;
        }

        /* Clicking backdrop of confirm closes it */
        if (e.target === confirmEl) { closeConfirm(); return; }

        const btn    = e.target.closest('[data-desig-action]');
        if (!btn || !root.contains(btn)) return;
        const action = btn.dataset.desigAction;
        const key    = btn.dataset.desigId;

        if (action === 'create') { openModal('create'); return; }
        if (action === 'edit')   { openModal('edit', key); return; }
        if (action === 'delete') {
            const rec = records[key];
            const id  = rec ? rec.id : parseInt(key, 10);
            if (!id || isNaN(id)) { showToast('No database ID for this designation.', true); return; }
            openConfirm(id, rec ? rec.title : key);
        }
    });

    if (form) {
        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            const orig = submitBtn ? submitBtn.textContent : '';
            if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Saving…'; }
            try {
                const p = await post(form.action, new FormData(form));
                showToast((p && p.message) || 'Designation saved.', false);
                closeModal(); setTimeout(refreshPage, 650);
            } catch (err) { showToast(err.message || 'Save failed.', true); }
            finally { if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = orig; } }
        });
    }

    document.addEventListener('keydown', e => { if (e.key === 'Escape') { closeModal(); closeConfirm(); } });
    filterRows();
    if (window.lucide) lucide.createIcons({ attrs: { 'stroke-width': 2 } });
})();
</script>
</section>