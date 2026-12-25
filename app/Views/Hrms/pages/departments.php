<?php

/**
 * HRMS Departments partial
 * File: app/Views/Hrms/pages/departments.php
 * Status removed per product decision. Delete action added.
 */

if (!function_exists('esc')) {
    function esc($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('hrms_dept_site_url')) {
    function hrms_dept_site_url($path) {
        return function_exists('site_url') ? site_url($path) : '/' . ltrim((string)$path, '/');
    }
}
if (!function_exists('hrms_dept_pick')) {
    function hrms_dept_pick(array $row, array $keys, $default = '') {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row) && $row[$key] !== null && $row[$key] !== '') return $row[$key];
        }
        return $default;
    }
}
if (!function_exists('hrms_dept_initials')) {
    function hrms_dept_initials($name) {
        $name = trim((string)$name);
        if ($name === '' || strtolower($name) === 'not assigned') return 'NA';
        $parts = preg_split('/\s+/', $name);
        $initials = '';
        foreach ($parts as $part) { if ($part !== '') $initials .= strtoupper(substr($part, 0, 1)); if (strlen($initials) >= 2) break; }
        return $initials !== '' ? $initials : 'NA';
    }
}
if (!function_exists('hrms_dept_option_label')) {
    function hrms_dept_option_label(array $row, array $keys, $fallback) {
        $label = trim((string)hrms_dept_pick($row, $keys, ''));
        return $label !== '' ? $label : $fallback;
    }
}

$departmentsRaw   = is_array($departments     ?? null) ? $departments     : [];
$branchesRaw      = is_array($branchesRaw     ?? null) ? $branchesRaw     : [];
$managerUsersRaw  = is_array($managerUsersRaw ?? null) ? $managerUsersRaw : [];

$departmentCreateUrl = $departmentCreateUrl ?? hrms_dept_site_url('hrms/admin/departments/store');
$departmentUpdateBase= $departmentUpdateBase ?? hrms_dept_site_url('hrms/admin/departments/update');
$departmentDeleteBase= $departmentDeleteBase ?? hrms_dept_site_url('hrms/admin/departments/delete');

$branchOptions = [];
foreach ($branchesRaw as $b) {
    $id = (int)hrms_dept_pick($b, ['id','branch_id'], 0);
    if ($id > 0) $branchOptions[$id] = ['id' => $id, 'label' => hrms_dept_option_label($b, ['branch_name','name','title'], 'Branch #'.$id)];
}

$managerOptions = [];
foreach ($managerUsersRaw as $m) {
    $id = (int)hrms_dept_pick($m, ['id','user_id','employee_id'], 0);
    if ($id > 0) $managerOptions[$id] = ['id' => $id, 'label' => hrms_dept_option_label($m, ['display_name','name','full_name','first_name'], 'User #'.$id)];
}

$departmentRows              = [];
$branchFilterOptions         = [];
$totalEmployeesCalculated    = 0;
$activeShiftsCalculated      = 0;
$activeDepartmentsCalculated = 0;

foreach ($departmentsRaw as $department) {
    $id          = (int)hrms_dept_pick($department, ['id','department_id','db_id'], 0);
    $name        = trim((string)hrms_dept_pick($department, ['department_name','name','title'], 'Untitled Department'));
    $code        = trim((string)hrms_dept_pick($department, ['department_code','code'], ''));
    $branchId    = (int)hrms_dept_pick($department, ['branch_id'], 0);
    $branchName  = trim((string)hrms_dept_pick($department, ['branch_name','branch'], 'Not Assigned'));
    $managerId   = (int)hrms_dept_pick($department, ['manager_user_id','manager_id'], 0);
    $managerName = trim((string)hrms_dept_pick($department, ['manager_name','manager','manager_display_name'], 'Not assigned'));
    $headcount   = (int)hrms_dept_pick($department, ['headcount','employees','employee_count'], 0);
    $activeShifts= (int)hrms_dept_pick($department, ['active_shifts','activeShifts','shift_count'], 0);
    $description = (string)hrms_dept_pick($department, ['description','notes'], '');

    if ($branchId > 0 && !isset($branchOptions[$branchId]) && $branchName !== '' && strtolower($branchName) !== 'not assigned')
        $branchOptions[$branchId] = ['id' => $branchId, 'label' => $branchName];
    if ($managerId > 0 && !isset($managerOptions[$managerId]) && $managerName !== '' && strtolower($managerName) !== 'not assigned')
        $managerOptions[$managerId] = ['id' => $managerId, 'label' => $managerName];
    if ($branchName !== '' && strtolower($branchName) !== 'not assigned') $branchFilterOptions[$branchName] = $branchName;

    $totalEmployeesCalculated += $headcount;
    $activeShiftsCalculated   += $activeShifts;
    $activeDepartmentsCalculated++;

    $departmentRows[] = [
        'id'              => $id,
        'name'            => $name,
        'code'            => $code,
        'branch_id'       => $branchId,
        'branch_name'     => $branchName,
        'manager_user_id' => $managerId,
        'manager_name'    => $managerName,
        'manager_avatar'  => hrms_dept_initials($managerName),
        'headcount'       => $headcount,
        'active_shifts'   => $activeShifts,
        'description'     => $description,
        'search'          => strtolower(trim(implode(' ', [$name, $code, $branchName, $managerName, $headcount, $activeShifts]))),
    ];
}

ksort($branchFilterOptions);
usort($branchOptions, fn($a,$b) => strcasecmp((string)$a['label'], (string)$b['label']));
usort($managerOptions,fn($a,$b) => strcasecmp((string)$a['label'], (string)$b['label']));

$totalDepartments = isset($totalDepartments) ? (int)$totalDepartments : count($departmentRows);
$totalEmployees   = isset($totalEmployees)   ? (int)$totalEmployees   : $totalEmployeesCalculated;
$activeShifts     = isset($activeShifts)     ? (int)$activeShifts     : $activeShiftsCalculated;
$avgHeadcount     = isset($avgHeadcount)     ? (int)$avgHeadcount     : ($totalDepartments > 0 ? (int)round($totalEmployees / $totalDepartments) : 0);

$departmentRecords = [];
foreach ($departmentRows as $row) {
    $key = $row['id'] > 0 ? (string)$row['id'] : $row['name'];
    $departmentRecords[$key] = $row;
}
$departmentRecordsJson = json_encode($departmentRecords, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT);
?>

<section class="ems-dept-page" data-ems-dept-page>
<style>
/* ─── Root local aliases ─────────────────────────────── */
.ems-dept-page {
    --d-bg:           var(--ems-surface);
    --d-bg-soft:      var(--ems-surface-soft);
    --d-ctrl:         var(--ems-control-bg);
    --d-ctrl-hov:     var(--ems-control-hover-bg);
    --d-text:         var(--ems-text);
    --d-deep:         var(--ems-text-deep);
    --d-muted:        var(--ems-muted);
    --d-muted2:       var(--ems-muted-2);
    --d-border:       var(--ems-border);
    --d-border-card:  var(--ems-border-card);
    --d-border-ctrl:  var(--ems-border-control);
    --d-border-hov:   var(--ems-border-control-hover);
    --d-primary:      var(--ems-primary);
    --d-primary-soft: var(--ems-primary-soft);
    --d-primary-grad: var(--ems-primary-gradient);
    --d-green:        var(--ems-green);
    --d-red:          var(--ems-red);
    --d-orange:       var(--ems-orange);
    --d-blue:         var(--ems-blue);
    --d-on-primary:   var(--ems-on-primary, #fff);
    --d-shadow:       var(--ems-shadow-card);
    --d-shadow-hov:   var(--ems-shadow-card-hover);
    --d-shadow-focus: var(--ems-shadow-focus);
    --d-radius-xl:    var(--ems-radius-xl);
    --d-radius-lg:    var(--ems-radius-lg);
    --d-radius-md:    var(--ems-radius-md);
    --d-backdrop:     var(--ems-backdrop-bg);
    width: 100%;
    max-width: 100%;
    min-width: 0;
    overflow-x: hidden;
    color: var(--d-text);
}
.ems-dept-page *, .ems-dept-page *::before, .ems-dept-page *::after { box-sizing: border-box; }

/* ─── Shell ──────────────────────────────────────────── */
.dept-shell { display: grid; gap: 16px; width: 100%; min-width: 0; }

/* ─── Page header ────────────────────────────────────── */
.dept-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
}
.dept-head h1 {
    margin: 0;
    font-size: clamp(22px, 2vw, 28px);
    font-weight: 600;
    color: var(--d-deep);
    letter-spacing: -0.03em;
    line-height: 1.1;
}
.dept-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

/* ─── Buttons ────────────────────────────────────────── */
.dept-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    min-height: 40px;
    padding: 0 14px;
    border: 1px solid var(--d-border-ctrl);
    border-radius: var(--d-radius-md);
    background: var(--d-bg);
    color: var(--d-deep);
    font-size: 12.5px;
    font-weight: 550;
    cursor: pointer;
    white-space: nowrap;
    outline: 0;
    transition: transform 0.16s ease, border-color 0.16s ease, background 0.16s ease, box-shadow 0.16s ease;
}
.dept-btn svg { width: 16px; height: 16px; }
.dept-btn:hover { transform: translateY(-1px); border-color: var(--d-border-hov); background: var(--d-ctrl-hov); }
.dept-btn-primary { border-color: transparent; background: var(--d-primary-grad); color: var(--d-on-primary); box-shadow: 0 6px 20px color-mix(in srgb, var(--d-primary) 25%, transparent); }
.dept-btn-primary:hover { background: var(--d-primary-grad); }
.dept-btn-danger { color: var(--d-red); border-color: color-mix(in srgb, var(--d-red) 22%, var(--d-border-ctrl)); background: color-mix(in srgb, var(--d-red) 6%, var(--d-bg)); }
.dept-btn-danger:hover { background: color-mix(in srgb, var(--d-red) 10%, var(--d-bg)); border-color: color-mix(in srgb, var(--d-red) 32%, var(--d-border-ctrl)); }

/* ─── Stat cards ─────────────────────────────────────── */
.dept-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}
.dept-stat {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 20px;
    background: var(--d-bg);
    border: 1px solid var(--d-border-card);
    border-radius: var(--d-radius-xl);
    box-shadow: var(--d-shadow);
    transition: transform 0.18s ease, box-shadow 0.18s ease;
    min-width: 0;
}
.dept-stat:hover { transform: translateY(-2px); box-shadow: var(--d-shadow-hov); }
.dept-stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 16px;
    display: grid;
    place-items: center;
    flex: 0 0 50px;
    background: var(--d-primary-soft);
    color: var(--d-primary);
}
.dept-stat-icon svg { width: 24px; height: 24px; }
.dept-stat-icon.green  { color: var(--d-green);  background: color-mix(in srgb, var(--d-green)  14%, var(--d-bg)); }
.dept-stat-icon.orange { color: var(--d-orange); background: color-mix(in srgb, var(--d-orange) 14%, var(--d-bg)); }
.dept-stat-icon.blue   { color: var(--d-blue);   background: color-mix(in srgb, var(--d-blue)   14%, var(--d-bg)); }
.dept-stat-body { min-width: 0; }
.dept-stat-label { display: block; font-size: 11px; font-weight: 550; color: var(--d-muted); text-transform: uppercase; letter-spacing: 0.05em; }
.dept-stat-value { display: block; font-size: 30px; font-weight: 650; color: var(--d-deep); letter-spacing: -0.04em; line-height: 1.1; margin-top: 4px; }
.dept-stat-note  { display: block; font-size: 11.5px; font-weight: 450; color: var(--d-muted); margin-top: 4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

/* ─── Table card ─────────────────────────────────────── */
.dept-card {
    background: var(--d-bg);
    border: 1px solid var(--d-border-card);
    border-radius: var(--d-radius-xl);
    box-shadow: var(--d-shadow);
    overflow: hidden;
}

/* ─── Filter bar ─────────────────────────────────────── */
.dept-filter-bar {
    display: grid;
    grid-template-columns: minmax(0, 1.8fr) minmax(0, 1fr);
    gap: 10px;
    padding: 16px;
    border-bottom: 1px solid var(--d-border);
    background: var(--d-bg-soft);
}
.dept-search-wrap { position: relative; min-width: 0; }
.dept-search-wrap svg { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: var(--d-muted); pointer-events: none; }
.dept-filter-input, .dept-filter-select {
    width: 100%;
    height: 40px;
    border: 1px solid var(--d-border-ctrl);
    border-radius: var(--d-radius-md);
    background: var(--d-bg);
    color: var(--d-deep);
    font-size: 12.5px;
    font-weight: 450;
    outline: 0;
    transition: border-color 0.16s ease, box-shadow 0.16s ease;
}
.dept-filter-input { padding: 0 12px 0 36px; }
.dept-filter-input::placeholder { color: var(--d-muted); }
.dept-filter-select {
    padding: 0 34px 0 12px;
    appearance: none; -webkit-appearance: none;
    background-image: linear-gradient(45deg, transparent 50%, var(--d-muted) 50%), linear-gradient(135deg, var(--d-muted) 50%, transparent 50%);
    background-position: calc(100% - 16px) 50%, calc(100% - 10px) 50%;
    background-size: 5px 5px; background-repeat: no-repeat;
}
.dept-filter-input:focus, .dept-filter-select:focus { border-color: var(--d-primary); box-shadow: var(--d-shadow-focus); }

/* ─── Table ──────────────────────────────────────────── */
.dept-table-wrap { padding: 12px; }
.dept-table { display: block; width: 100%; min-width: 0; }
.dept-table thead, .dept-table tbody { display: block; width: 100%; min-width: 0; }
.dept-table thead tr, .dept-table tbody tr {
    display: grid;
    grid-template-columns: minmax(0,1.5fr) minmax(0,1fr) minmax(0,1.2fr) 90px 90px 88px;
    align-items: center;
    width: 100%; min-width: 0; gap: 0;
}
.dept-table thead { padding: 0 4px 4px; }
.dept-table thead tr { height: 36px; }
.dept-table th {
    display: flex;
    align-items: center;
    padding: 0 12px;
    font-size: 10.5px;
    font-weight: 550;
    color: var(--d-muted);
    text-transform: uppercase;
    letter-spacing: 0.05em;
    white-space: nowrap;
    overflow: hidden;
}
.dept-table tbody { display: grid; gap: 6px; }
.dept-table tbody tr {
    background: var(--d-bg);
    border: 1px solid var(--d-border-card);
    border-radius: 14px;
    transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
    overflow: visible;
}
.dept-table tbody tr:hover { transform: translateY(-1px); box-shadow: var(--d-shadow-hov); border-color: var(--d-border-hov); }
.dept-table td { display: block; padding: 13px 12px; min-width: 0; overflow: hidden; font-size: 12.5px; font-weight: 450; color: var(--d-text); }

/* ─── Dept name cell ─────────────────────────────────── */
.dept-name-cell { font-size: 13px; font-weight: 600; color: var(--d-deep); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.dept-code-cell { font-size: 11px; font-weight: 450; color: var(--d-muted); margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

/* ─── Manager cell ───────────────────────────────────── */
.dept-manager-cell { display: flex; align-items: center; gap: 10px; min-width: 0; }
.dept-avatar {
    width: 32px; height: 32px; flex: 0 0 32px;
    border-radius: 999px;
    display: grid; place-items: center;
    background: var(--d-primary-soft);
    color: var(--d-primary);
    border: 1px solid color-mix(in srgb, var(--d-primary) 18%, var(--d-border-card));
    font-size: 10.5px; font-weight: 600;
}
.dept-manager-name { font-size: 12.5px; font-weight: 550; color: var(--d-deep); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.dept-manager-role { font-size: 11px; font-weight: 450; color: var(--d-muted); }

/* ─── Count cell ─────────────────────────────────────── */
.dept-count {
    display: inline-flex; align-items: center; height: 24px; padding: 0 10px;
    border-radius: 999px; font-size: 11.5px; font-weight: 550;
    color: var(--d-primary); background: var(--d-primary-soft);
}

/* ─── Row actions ────────────────────────────────────── */
.dept-row-actions { display: flex; align-items: center; justify-content: flex-end; gap: 6px; flex-wrap: nowrap; }
.dept-icon-btn {
    width: 32px; height: 32px;
    border: 1px solid var(--d-border-ctrl);
    border-radius: 10px;
    background: var(--d-bg);
    color: var(--d-deep);
    display: grid; place-items: center;
    cursor: pointer; outline: 0; flex-shrink: 0;
    transition: background 0.16s ease, border-color 0.16s ease, transform 0.16s ease;
}
.dept-icon-btn svg { width: 14px; height: 14px; }
.dept-icon-btn:hover { background: var(--d-ctrl-hov); border-color: var(--d-border-hov); transform: translateY(-1px); }
.dept-icon-btn.danger { color: var(--d-red); border-color: color-mix(in srgb, var(--d-red) 22%, var(--d-border-ctrl)); background: color-mix(in srgb, var(--d-red) 5%, var(--d-bg)); }
.dept-icon-btn.danger:hover { background: color-mix(in srgb, var(--d-red) 10%, var(--d-bg)); }

/* ─── Empty state ────────────────────────────────────── */
.dept-empty { display: none; padding: 48px 24px; text-align: center; color: var(--d-muted); font-size: 13px; font-weight: 450; }
.dept-empty.is-visible { display: block; }

/* ─── Footer ─────────────────────────────────────────── */
.dept-foot {
    display: flex; align-items: center; justify-content: space-between;
    gap: 14px; padding: 14px 16px; border-top: 1px solid var(--d-border);
    color: var(--d-muted); font-size: 12px; font-weight: 450; flex-wrap: wrap;
}

/* ─── Modal ──────────────────────────────────────────── */
.dept-modal {
    position: fixed;
    top: var(--ems-navbar-h, 78px); left: var(--sidebar-w, 280px); right: 0; bottom: 0;
    z-index: 10000; display: none; align-items: center; justify-content: center;
    padding: clamp(12px, 3vw, 30px); overflow: auto;
}
.dept-modal.is-open { display: flex; }
.dept-modal-backdrop {
    position: fixed;
    top: var(--ems-navbar-h, 78px); left: var(--sidebar-w, 280px); right: 0; bottom: 0;
    background: var(--d-backdrop); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);
}
.dept-modal-card {
    position: relative; z-index: 1;
    width: min(780px, 100%); max-height: min(86vh, 720px);
    background: var(--d-bg); border: 1px solid var(--d-border-card);
    border-radius: 22px; overflow: hidden; display: flex; flex-direction: column;
    box-shadow: 0 24px 70px color-mix(in srgb, var(--d-deep) 18%, transparent);
}
.dept-modal-head {
    display: flex; align-items: flex-start; justify-content: space-between; gap: 16px;
    padding: 22px 24px 18px; border-bottom: 1px solid var(--d-border);
    background: linear-gradient(135deg, var(--d-bg), var(--d-bg-soft)); flex-shrink: 0;
}
.dept-modal-kicker { font-size: 10.5px; font-weight: 650; color: var(--d-primary); letter-spacing: 0.08em; text-transform: uppercase; }
.dept-modal-head h2 { margin: 5px 0 0; font-size: clamp(20px, 2vw, 24px); font-weight: 600; color: var(--d-deep); letter-spacing: -0.03em; }
.dept-modal-head p  { margin: 6px 0 0; font-size: 12.5px; font-weight: 450; color: var(--d-muted); line-height: 1.5; }
.dept-modal-close { width: 38px; height: 38px; border: 1px solid var(--d-border-ctrl); border-radius: 12px; background: var(--d-bg); color: var(--d-deep); display: grid; place-items: center; cursor: pointer; outline: 0; flex-shrink: 0; transition: background 0.14s ease; }
.dept-modal-close svg { width: 16px; height: 16px; }
.dept-modal-close:hover { background: var(--d-ctrl-hov); }

/* Form */
.dept-form { overflow: auto; flex: 1; }
.dept-form-body { padding: 22px 24px 8px; }
.dept-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
.dept-field.full { grid-column: 1 / -1; }
.dept-field label { display: block; margin-bottom: 7px; font-size: 11.5px; font-weight: 550; color: var(--d-muted); }
.dept-field label b { color: var(--d-red); }
.dept-input, .dept-select, .dept-textarea {
    width: 100%; height: 40px; padding: 0 12px;
    border: 1px solid var(--d-border-ctrl); border-radius: var(--d-radius-md);
    background: var(--d-bg); color: var(--d-deep);
    font-size: 12.5px; font-weight: 450; outline: 0;
    transition: border-color 0.16s ease, box-shadow 0.16s ease;
}
.dept-select {
    appearance: none; padding-right: 32px;
    background-image: linear-gradient(45deg, transparent 50%, var(--d-muted) 50%), linear-gradient(135deg, var(--d-muted) 50%, transparent 50%);
    background-position: calc(100% - 14px) 50%, calc(100% - 8px) 50%;
    background-size: 5px 5px; background-repeat: no-repeat;
}
.dept-textarea { height: auto; min-height: 90px; padding: 10px 12px; resize: vertical; line-height: 1.5; }
.dept-input:focus, .dept-select:focus, .dept-textarea:focus { border-color: var(--d-primary); box-shadow: var(--d-shadow-focus); }

.dept-form-actions {
    position: sticky; bottom: 0; z-index: 3;
    display: flex; align-items: center; justify-content: flex-end; gap: 8px;
    padding: 16px 24px; border-top: 1px solid var(--d-border);
    background: color-mix(in srgb, var(--d-bg) 94%, transparent); backdrop-filter: blur(12px); flex-shrink: 0;
}

/* ─── Toast ──────────────────────────────────────────── */
.dept-toast {
    position: fixed; left: calc(var(--sidebar-w, 280px) + 20px); bottom: 20px; z-index: 10100;
    max-width: min(400px, calc(100vw - 48px)); padding: 12px 14px;
    border: 1px solid var(--d-border-card); border-radius: 14px;
    background: var(--d-bg); box-shadow: var(--d-shadow-hov);
    color: var(--d-deep); font-size: 12.5px; font-weight: 550;
    display: none; align-items: center; gap: 9px;
}
.dept-toast.is-visible { display: flex; }
.dept-toast.is-error   { color: var(--d-red); }
.dept-toast svg        { width: 16px; height: 16px; flex-shrink: 0; }

/* ─── Responsive ─────────────────────────────────────── */
@media (max-width: 1180px) {
    .dept-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .dept-table thead tr, .dept-table tbody tr {
        grid-template-columns: minmax(0,1.5fr) minmax(0,1fr) minmax(0,1.2fr) 90px 90px 88px;
    }
}
@media (max-width: 900px) {
    .dept-table thead tr, .dept-table tbody tr {
        grid-template-columns: minmax(0,1.6fr) minmax(0,1.2fr) minmax(0,1.2fr) 88px 88px;
    }
    .dept-table .dept-col-branch { display: none; }
    .dept-table thead th:nth-child(2) { display: none; }
}
@media (max-width: 768px) {
    .dept-head { flex-direction: column; align-items: stretch; }
    .dept-actions { justify-content: flex-start; }
    .dept-stats { grid-template-columns: 1fr; }
    .dept-filter-bar { grid-template-columns: 1fr; }
    .dept-modal, .dept-modal-backdrop { left: 0; top: var(--ems-navbar-mobile-h, 72px); }
    .dept-toast { left: 14px; right: 14px; }
    .dept-form-grid { grid-template-columns: 1fr; }
    .dept-field.full { grid-column: auto; }
    .dept-modal-head, .dept-form-body, .dept-form-actions { padding-left: 18px; padding-right: 18px; }
    .dept-form-actions { flex-direction: column-reverse; align-items: stretch; }
    .dept-form-actions .dept-btn { text-align: center; justify-content: center; }

    .dept-table thead { display: none; }
    .dept-table tbody { gap: 10px; }
    .dept-table tbody tr {
        grid-template-columns: 1fr 1fr;
        padding: 14px; gap: 10px;
    }
    .dept-table td { padding: 0; overflow: visible; }
    .dept-table td:first-child { grid-column: 1 / -1; }
    .dept-table td:last-child  { grid-column: 1 / -1; }
    .dept-table .dept-col-branch { display: block; }
    .dept-table td[data-mobile-label]::before {
        content: attr(data-mobile-label);
        display: block; margin-bottom: 4px;
        font-size: 10px; font-weight: 550; color: var(--d-muted);
        text-transform: uppercase; letter-spacing: 0.04em;
    }
    .dept-row-actions { justify-content: flex-start; }
}
@media (max-width: 480px) {
    .dept-table tbody tr { grid-template-columns: 1fr; }
}
</style>

<div class="dept-shell">
    <!-- ── Page header ── -->
    <header class="dept-head">
        <div><h1>Departments</h1></div>
        <div class="dept-actions">
            <button type="button" class="dept-btn dept-btn-primary" data-dept-action="create">
                <i data-lucide="plus"></i>Add Department
            </button>
        </div>
    </header>

    <!-- ── Stat cards ── -->
    <div class="dept-stats">
        <div class="dept-stat">
            <span class="dept-stat-icon primary"><i data-lucide="building-2"></i></span>
            <div class="dept-stat-body">
                <span class="dept-stat-label">Total Departments</span>
                <strong class="dept-stat-value"><?= number_format((int)$totalDepartments); ?></strong>
                <span class="dept-stat-note">All departments</span>
            </div>
        </div>
        <div class="dept-stat">
            <span class="dept-stat-icon green"><i data-lucide="users-round"></i></span>
            <div class="dept-stat-body">
                <span class="dept-stat-label">Total Employees</span>
                <strong class="dept-stat-value"><?= number_format((int)$totalEmployees); ?></strong>
                <span class="dept-stat-note">Across all departments</span>
            </div>
        </div>
        <div class="dept-stat">
            <span class="dept-stat-icon orange"><i data-lucide="calendar-clock"></i></span>
            <div class="dept-stat-body">
                <span class="dept-stat-label">Active Shifts</span>
                <strong class="dept-stat-value"><?= number_format((int)$activeShifts); ?></strong>
                <span class="dept-stat-note">Running shifts</span>
            </div>
        </div>
        <div class="dept-stat">
            <span class="dept-stat-icon blue"><i data-lucide="chart-bar"></i></span>
            <div class="dept-stat-body">
                <span class="dept-stat-label">Avg. Headcount</span>
                <strong class="dept-stat-value"><?= number_format((int)$avgHeadcount); ?></strong>
                <span class="dept-stat-note">Per department</span>
            </div>
        </div>
    </div>

    <!-- ── Table card ── -->
    <article class="dept-card">
        <!-- Filter bar (search + branch only — no status) -->
        <div class="dept-filter-bar">
            <label class="dept-search-wrap">
                <i data-lucide="search"></i>
                <input type="search" class="dept-filter-input" placeholder="Search departments, branch, manager…" data-dept-filter="search">
            </label>
            <select class="dept-filter-select" data-dept-filter="branch" aria-label="Filter by branch">
                <option value="">All Branches</option>
                <?php foreach ($branchFilterOptions as $bl): ?><option value="<?= esc($bl); ?>"><?= esc($bl); ?></option><?php endforeach; ?>
            </select>
        </div>

        <!-- Table -->
        <div class="dept-table-wrap">
            <table class="dept-table">
                <thead>
                    <tr>
                        <th>Department</th>
                        <th class="dept-col-branch">Branch</th>
                        <th>Manager</th>
                        <th>Headcount</th>
                        <th>Shifts</th>
                        <th style="text-align:right">Actions</th>
                    </tr>
                </thead>
                <tbody data-dept-table-body>
                    <?php foreach ($departmentRows as $row): ?>
                    <tr data-dept-row
                        data-dept-key="<?= esc($row['id'] > 0 ? $row['id'] : $row['name']); ?>"
                        data-branch="<?= esc($row['branch_name']); ?>"
                        data-search="<?= esc($row['search']); ?>">

                        <!-- Department name + code -->
                        <td>
                            <div class="dept-name-cell"><?= esc($row['name']); ?></div>
                            <div class="dept-code-cell"><?= esc($row['code'] !== '' ? $row['code'] : 'No code'); ?></div>
                        </td>

                        <!-- Branch -->
                        <td class="dept-col-branch" data-mobile-label="Branch">
                            <span class="dept-name-cell"><?= esc($row['branch_name']); ?></span>
                        </td>

                        <!-- Manager -->
                        <td data-mobile-label="Manager">
                            <div class="dept-manager-cell">
                                <div class="dept-avatar"><?= esc($row['manager_avatar']); ?></div>
                                <div style="min-width:0">
                                    <div class="dept-manager-name"><?= esc($row['manager_name']); ?></div>
                                    <div class="dept-manager-role">Manager</div>
                                </div>
                            </div>
                        </td>

                        <!-- Headcount -->
                        <td data-mobile-label="Headcount">
                            <span class="dept-count"><?= number_format((int)$row['headcount']); ?></span>
                        </td>

                        <!-- Shifts -->
                        <td data-mobile-label="Active Shifts">
                            <span class="dept-count" style="color:var(--d-orange);background:color-mix(in srgb,var(--d-orange) 12%,var(--d-bg))"><?= number_format((int)$row['active_shifts']); ?></span>
                        </td>

                        <!-- Actions -->
                        <td data-mobile-label="Actions">
                            <div class="dept-row-actions">
                                <button type="button" class="dept-icon-btn"
                                    data-dept-action="edit"
                                    data-dept-id="<?= esc($row['id'] > 0 ? $row['id'] : $row['name']); ?>"
                                    title="Edit department">
                                    <i data-lucide="pencil"></i>
                                </button>
                                <button type="button" class="dept-icon-btn danger"
                                    data-dept-action="delete"
                                    data-dept-id="<?= esc($row['id'] > 0 ? $row['id'] : $row['name']); ?>"
                                    title="Delete department">
                                    <i data-lucide="trash-2"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="dept-empty" data-dept-empty>No departments found for the selected filters.</div>
        </div>

        <footer class="dept-foot">
            <div data-dept-footer-info>Showing <?= count($departmentRows); ?> of <?= (int)$totalDepartments; ?> departments</div>
        </footer>
    </article>
</div>

<!-- ── Add / Edit modal ── -->
<div class="dept-modal" data-dept-modal aria-hidden="true">
    <div class="dept-modal-backdrop" data-dept-close></div>
    <div class="dept-modal-card" role="dialog" aria-modal="true" aria-labelledby="deptModalTitle">
        <div class="dept-modal-head">
            <div>
                <div class="dept-modal-kicker">Organization Setup</div>
                <h2 id="deptModalTitle" data-dept-modal-title>Add Department</h2>
                <p>Fill in the department name, branch, and manager. Description is optional.</p>
            </div>
            <button type="button" class="dept-modal-close" data-dept-close aria-label="Close"><i data-lucide="x"></i></button>
        </div>
        <form class="dept-form" method="post" action="<?= esc($departmentCreateUrl); ?>" data-dept-form
              data-create-action="<?= esc($departmentCreateUrl); ?>"
              data-update-base="<?= esc($departmentUpdateBase); ?>">
            <input type="hidden" name="id" data-dept-form-field="id">
            <div class="dept-form-body">
                <div class="dept-form-grid">
                    <div class="dept-field"><label>Department Name <b>*</b></label><input class="dept-input" type="text" name="department_name" data-dept-form-field="name" required maxlength="150" autocomplete="off" placeholder="e.g. Engineering"></div>
                    <div class="dept-field"><label>Department Code</label><input class="dept-input" type="text" name="department_code" data-dept-form-field="code" maxlength="50" autocomplete="off" placeholder="e.g. ENG-01"></div>
                    <div class="dept-field"><label>Branch</label>
                        <select class="dept-select" name="branch_id" data-dept-form-field="branch_id">
                            <option value="">Select Branch</option>
                            <?php foreach ($branchOptions as $o): ?><option value="<?= (int)$o['id']; ?>"><?= esc($o['label']); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="dept-field"><label>Manager</label>
                        <select class="dept-select" name="manager_user_id" data-dept-form-field="manager_user_id">
                            <option value="">Select Manager</option>
                            <?php foreach ($managerOptions as $o): ?><option value="<?= (int)$o['id']; ?>"><?= esc($o['label']); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="dept-field full"><label>Description</label><textarea class="dept-textarea" name="description" data-dept-form-field="description" placeholder="Optional notes about this department…"></textarea></div>
                </div>
            </div>
            <div class="dept-form-actions">
                <button type="button" class="dept-btn" data-dept-close>Cancel</button>
                <button type="submit" class="dept-btn dept-btn-primary" data-dept-submit>Save Department</button>
            </div>
        </form>
    </div>
</div>

<!-- ── Toast ── -->
<div class="dept-toast" data-dept-toast></div>

<!-- ── Records JSON ── -->
<script type="application/json" data-dept-records><?= $departmentRecordsJson ?: '{}'; ?></script>

<script>
(function () {
    const root       = document.currentScript.closest('[data-ems-dept-page]');
    if (!root) return;
    const rows       = Array.from(root.querySelectorAll('[data-dept-row]'));
    const searchInput= root.querySelector('[data-dept-filter="search"]');
    const branchFilter=root.querySelector('[data-dept-filter="branch"]');
    const emptyState = root.querySelector('[data-dept-empty]');
    const footerInfo = root.querySelector('[data-dept-footer-info]');
    const modal      = root.querySelector('[data-dept-modal]');
    const form       = root.querySelector('[data-dept-form]');
    const modalTitle = root.querySelector('[data-dept-modal-title]');
    const submitBtn  = root.querySelector('[data-dept-submit]');
    const toast      = root.querySelector('[data-dept-toast]');
    const recordsNode= root.querySelector('[data-dept-records]');
    const records    = recordsNode ? JSON.parse(recordsNode.textContent || '{}') : {};
    const deleteBase = <?= json_encode($departmentDeleteBase, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT); ?>;

    function normalize(v) { return String(v||'').toLowerCase().trim(); }
    function buildUrl(base, id) { return String(base||'').replace(/\/+$/, '') + '/' + encodeURIComponent(String(id||'')); }

    function refreshPage() {
        if (window.HRMS && typeof window.HRMS.loadPage === 'function') { window.HRMS.loadPage('departments'); return; }
        if (typeof window.loadHrmsPage === 'function') { window.loadHrmsPage('departments'); return; }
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
        toast.className = 'dept-toast is-visible' + (err ? ' is-error' : '');
        toast.innerHTML = '<i data-lucide="' + (err ? 'circle-alert' : 'circle-check') + '"></i><span>' + msg + '</span>';
        if (window.lucide) lucide.createIcons({ attrs: { 'stroke-width': 2 } });
        clearTimeout(root.__deptTimer);
        root.__deptTimer = setTimeout(() => { toast.className = 'dept-toast'; toast.textContent = ''; }, 3000);
    }

    function setField(name, value) {
        const f = form ? form.querySelector('[data-dept-form-field="' + name + '"]') : null;
        if (f) f.value = value == null ? '' : String(value);
    }

    function filterRows() {
        const q = normalize(searchInput ? searchInput.value : '');
        const b = branchFilter ? branchFilter.value : '';
        let count = 0;
        rows.forEach(r => {
            const show = (!q || normalize(r.dataset.search).includes(q)) && (!b || r.dataset.branch === b);
            r.style.display = show ? '' : 'none';
            if (show) count++;
        });
        if (emptyState) emptyState.classList.toggle('is-visible', count === 0);
        if (footerInfo) footerInfo.textContent = count
            ? 'Showing ' + count + ' of ' + rows.length + ' departments'
            : 'No departments found';
    }

    function openModal(mode, key) {
        if (!modal || !form) return;
        form.reset();
        const rec    = key ? records[key] : null;
        const isEdit = mode === 'edit' && rec;
        form.action  = isEdit ? buildUrl(form.dataset.updateBase, rec.id) : form.dataset.createAction;
        if (modalTitle) modalTitle.textContent = isEdit ? 'Edit Department' : 'Add Department';
        if (submitBtn)  submitBtn.textContent  = isEdit ? 'Update Department' : 'Save Department';
        setField('id',              isEdit ? rec.id          : '');
        setField('name',            isEdit ? rec.name        : '');
        setField('code',            isEdit ? rec.code        : '');
        setField('branch_id',       isEdit ? rec.branch_id   : '');
        setField('manager_user_id', isEdit ? rec.manager_user_id : '');
        setField('description',     isEdit ? rec.description : '');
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

    [searchInput, branchFilter].forEach(f => {
        if (f) f.addEventListener(f.tagName === 'INPUT' ? 'input' : 'change', filterRows);
    });

    root.addEventListener('click', async function (e) {
        if (e.target.closest('[data-dept-close]') && root.contains(e.target)) { closeModal(); return; }
        const btn = e.target.closest('[data-dept-action]');
        if (!btn || !root.contains(btn)) return;
        const action = btn.dataset.deptAction;
        const key    = btn.dataset.deptId;

        if (action === 'create') { openModal('create'); return; }
        if (action === 'edit')   { openModal('edit', key); return; }
        if (action === 'delete') {
            const rec = records[key];
            const id  = rec ? rec.id : parseInt(key, 10);
            if (!id || isNaN(id)) { showToast('No database ID for this department.', true); return; }
            if (!confirm('Delete this department? Employees assigned to it may block deletion.')) return;
            const fd = new FormData(); fd.append('id', id);
            try {
                const p = await post(buildUrl(deleteBase, id), fd);
                showToast((p && p.message) || 'Department deleted.', false);
                setTimeout(refreshPage, 650);
            } catch (err) { showToast(err.message || 'Delete failed.', true); }
        }
    });

    if (form) {
        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            const orig = submitBtn ? submitBtn.textContent : '';
            if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Saving…'; }
            try {
                const p = await post(form.action, new FormData(form));
                showToast((p && p.message) || 'Department saved.', false);
                closeModal(); setTimeout(refreshPage, 650);
            } catch (err) { showToast(err.message || 'Save failed.', true); }
            finally { if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = orig; } }
        });
    }

    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });
    filterRows();
    if (window.lucide) lucide.createIcons({ attrs: { 'stroke-width': 2 } });
})();
</script>
</section>
