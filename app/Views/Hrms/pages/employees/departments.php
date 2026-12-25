<?php

/**
 * HRMS Departments partial
 * File: app/Views/Hrms/pages/departments.php
 * Simplified Department master with branch, HOD and lifecycle status.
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

$canManageDepartments = !empty($canManageDepartments);
$canDeactivateDepartmentEmployees = !empty($canDeactivateDepartmentEmployees);
$canRestoreDepartmentEmployees = !empty($canRestoreDepartmentEmployees);
$departmentReconciliation = is_array($departmentReconciliation ?? null) ? $departmentReconciliation : array();
$departmentCreateUrl = $departmentCreateUrl ?? hrms_dept_site_url('hrms/admin/departments/store');
$departmentUpdateBase= $departmentUpdateBase ?? hrms_dept_site_url('hrms/admin/departments/update');
$departmentDeleteBase= $departmentDeleteBase ?? hrms_dept_site_url('hrms/admin/departments/delete');
$departmentLifecycleBase = $departmentLifecycleUrl ?? hrms_dept_site_url('hrms/admin/departments/lifecycle');

$branchOptions = [];
foreach ($branchesRaw as $b) {
    $id = \App\Services\HRMS\Authorization\FactorBranchId::normalize(hrms_dept_pick($b, ['id','branch_id'], ''));
    if ($id !== '') $branchOptions[$id] = ['id' => $id, 'label' => hrms_dept_option_label($b, ['branch_name','name','title'], 'Branch '.$id)];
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
    $branchId    = \App\Services\HRMS\Authorization\FactorBranchId::normalize(hrms_dept_pick($department, ['branch_id'], ''));
    $branchName  = trim((string)hrms_dept_pick($department, ['branch_name','branch'], 'Not Assigned'));
    $managerId   = (int)hrms_dept_pick($department, ['manager_user_id','manager_id'], 0);
    $managerName = trim((string)hrms_dept_pick($department, ['manager_name','manager','manager_display_name'], 'Not assigned'));
    $headcount   = (int)hrms_dept_pick($department, ['headcount','employees','employee_count'], 0);
    $activeShifts= (int)hrms_dept_pick($department, ['active_shifts','activeShifts','shift_count'], 0);
    $description = (string)hrms_dept_pick($department, ['description','notes'], '');
    $status      = strtolower((string)hrms_dept_pick($department, ['status'], 'active'));

    if (\App\Services\HRMS\FactorOrganizationKey::id($branchId) !== '' && !isset($branchOptions[$branchId]) && $branchName !== '' && strtolower($branchName) !== 'not assigned')
        $branchOptions[$branchId] = ['id' => $branchId, 'label' => $branchName];
    if ($managerId > 0 && !isset($managerOptions[$managerId]) && $managerName !== '' && strtolower($managerName) !== 'not assigned')
        $managerOptions[$managerId] = ['id' => $managerId, 'label' => $managerName];
    if ($branchName !== '' && strtolower($branchName) !== 'not assigned') $branchFilterOptions[$branchName] = $branchName;

    $totalEmployeesCalculated += $headcount;
    $activeShiftsCalculated   += $activeShifts;
    if ($status === 'active') $activeDepartmentsCalculated++;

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
        'status'          => $status,
        'search'          => strtolower(trim(implode(' ', [$name, $code, $branchName, $managerName, $headcount, $activeShifts, $status]))),
    ];
}

ksort($branchFilterOptions);
usort($branchOptions, fn($a,$b) => strcasecmp((string)$a['label'], (string)$b['label']));
usort($managerOptions,fn($a,$b) => strcasecmp((string)$a['label'], (string)$b['label']));

$totalDepartments = isset($totalDepartments) ? (int)$totalDepartments : count($departmentRows);
$totalEmployees   = isset($totalEmployees)   ? (int)$totalEmployees   : $totalEmployeesCalculated;
$activeDepartments = count(array_filter($departmentRows, static function (array $row): bool {
    return strtolower((string)($row['status'] ?? 'active')) === 'active';
}));
$avgHeadcount     = isset($avgHeadcount)     ? (int)$avgHeadcount     : ($totalDepartments > 0 ? (int)round($totalEmployees / $totalDepartments) : 0);

$departmentRecords = [];
foreach ($departmentRows as $row) {
    $key = $row['id'] > 0 ? (string)$row['id'] : $row['name'];
    $departmentRecords[$key] = $row;
}
$departmentRecordsJson = json_encode($departmentRecords, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT);
?>

<section class="erp-page ems-dept-page" data-ems-dept-page>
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
    --d-on-primary:   var(--ems-surface);
    --d-shadow:       var(--ems-shadow-card);
    --d-shadow-hov:   var(--ems-shadow-card-hover);
    --d-shadow-focus: var(--ems-shadow-focus);
    --d-radius-xl:    8px;
    --d-radius-lg:    8px;
    --d-radius-md:    6px;
    --d-backdrop:     var(--ems-backdrop-bg);
    width: 100%;
    max-width: 100%;
    min-width: 0;
    overflow-x: hidden;
    color: var(--d-text);
}
.ems-dept-page *, .ems-dept-page *::before, .ems-dept-page *::after { box-sizing: border-box; }

/* ─── Shell ──────────────────────────────────────────── */
.dept-shell { display: grid; gap: 14px; width: 100%; min-width: 0; }

/* ─── Page header (Codes & Labels hero) ──────────────── */
.dept-head {
    min-height: 106px;
    padding: 20px 22px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    flex-wrap: wrap;
    background: var(--d-bg);
    border: 1px solid var(--d-border-card);
    border-radius: 8px;
    box-shadow: var(--d-shadow);
}
.dept-title-wrap { display: flex; align-items: center; gap: 14px; min-width: 0; flex: 1 1 240px; }
.dept-title-icon {
    width: 54px; height: 54px; flex: 0 0 54px;
    display: grid; place-items: center; border-radius: 10px;
    background: var(--d-primary-soft); color: var(--d-primary); border: 0;
}
.dept-title-icon svg { width: 26px; height: 26px; }
.dept-eyebrow {
    margin: 0 0 4px; font-size: 10px; font-weight: 700;
    letter-spacing: .08em; text-transform: uppercase; color: var(--d-muted);
}
.dept-head h1 {
    margin: 0; font-size: 24px; font-weight: 700; color: var(--d-deep); line-height: 1.1;
}
.dept-head p {
    margin: 6px 0 0; max-width: 52rem; font-size: 12.5px; font-weight: 450;
    line-height: 1.4; color: var(--d-muted); overflow-wrap: anywhere;
}
.dept-actions { display: flex; align-items: center; justify-content: flex-end; gap: 8px; flex-wrap: wrap; }

/* ─── Buttons ────────────────────────────────────────── */
.dept-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    min-height: 39px;
    padding: 0 13px;
    border: 1px solid var(--d-border-ctrl);
    border-radius: 8px;
    background: var(--d-bg);
    color: var(--d-deep);
    font-size: 12px;
    font-weight: 650;
    cursor: pointer;
    white-space: nowrap;
    outline: 0;
    transition: border-color 0.16s ease, background 0.16s ease, color 0.16s ease;
}
.dept-btn svg { width: 15px; height: 15px; }
.dept-btn:hover { border-color: var(--d-primary); color: var(--d-primary); background: var(--d-ctrl-hov); }
.dept-btn-primary { border-color: var(--d-primary); background: var(--d-primary); color: #fff; }
.dept-btn-primary:hover { filter: brightness(.96); color: #fff; border-color: var(--d-primary); }
.dept-btn-danger { color: var(--d-red); border-color: color-mix(in srgb, var(--d-red) 22%, var(--d-border-ctrl)); background: color-mix(in srgb, var(--d-red) 6%, var(--d-bg)); }
.dept-btn-danger:hover { background: color-mix(in srgb, var(--d-red) 10%, var(--d-bg)); border-color: color-mix(in srgb, var(--d-red) 32%, var(--d-border-ctrl)); color: var(--d-red); }

/* ─── Stat cards (Codes & Labels metrics) ────────────── */
.dept-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
}
.dept-stat {
    height: 83px;
    padding: 14px 16px;
    background: var(--d-bg);
    border: 1px solid var(--d-border-card);
    border-radius: 8px;
    box-shadow: var(--d-shadow);
    display: grid;
    grid-template-columns: 46px minmax(0, 1fr) auto;
    gap: 12px;
    align-items: center;
    min-width: 0;
}
.dept-stat-icon {
    width: 42px; height: 42px; border-radius: 10px;
    display: grid; place-items: center;
    background: var(--d-primary-soft); color: var(--d-primary);
}
.dept-stat-icon svg { width: 20px; height: 20px; }
.dept-stat-icon.green  { color: var(--d-green);  background: color-mix(in srgb, var(--d-green)  14%, var(--d-bg)); }
.dept-stat-icon.orange { color: var(--d-orange); background: color-mix(in srgb, var(--d-orange) 14%, var(--d-bg)); }
.dept-stat-icon.blue   { color: var(--d-blue);   background: color-mix(in srgb, var(--d-blue)   14%, var(--d-bg)); }
.dept-stat-body { min-width: 0; }
.dept-stat-label { display: block; font-size: 11px; font-weight: 500; color: var(--d-muted); line-height: 1.3; }
.dept-stat-value { display: block; margin-top: 3px; font-size: 24px; font-weight: 700; color: var(--d-deep); line-height: 1; font-variant-numeric: tabular-nums; }
.dept-stat-note  { display: block; margin-top: 4px; font-size: 9.5px; font-weight: 500; color: var(--d-muted); line-height: 1.3; overflow-wrap: anywhere; }
.dept-mini-bars { height: 38px; display: flex; align-items: end; gap: 3px; color: var(--d-primary); }
.dept-mini-bars.green { color: var(--d-green); }
.dept-mini-bars.orange { color: var(--d-orange); }
.dept-mini-bars.blue { color: var(--d-blue); }
.dept-mini-bars i { display: block; width: 5px; border-radius: 4px; background: currentColor; }
.dept-mini-bars i:nth-child(1){height:12px}.dept-mini-bars i:nth-child(2){height:20px}.dept-mini-bars i:nth-child(3){height:28px}.dept-mini-bars i:nth-child(4){height:36px}.dept-mini-bars i:nth-child(5){height:25px}

/* ─── Table card ─────────────────────────────────────── */
.dept-card {
    background: var(--d-bg);
    border: 1px solid var(--d-border-card);
    border-radius: var(--d-radius-xl);
    box-shadow: var(--d-shadow);
    overflow: hidden;
}

/* ─── Filter bar (ICL toolbar) ───────────────────────── */
.dept-filter-bar {
    display: grid;
    grid-template-columns: minmax(240px, 1fr) 180px auto;
    gap: 8px;
    padding: 10px 16px;
    border-bottom: 1px solid var(--d-border);
    background: var(--d-bg);
    align-items: center;
}
.dept-search-wrap { position: relative; min-width: 0; }
.dept-search-wrap svg { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 15px; height: 15px; color: var(--d-muted); pointer-events: none; }
.dept-filter-input, .dept-filter-select {
    width: 100%;
    height: 39px;
    border: 1px solid var(--d-border-ctrl);
    border-radius: 8px;
    background: var(--d-bg);
    color: var(--d-deep);
    font-size: 11.5px;
    font-weight: 450;
    outline: 0;
    transition: border-color 0.16s ease, box-shadow 0.16s ease;
}
.dept-filter-input { padding: 0 12px 0 35px; }
.dept-filter-input::placeholder { color: var(--d-muted); }
.dept-filter-select {
    padding: 0 34px 0 11px;
    appearance: none; -webkit-appearance: none;
    background-image: linear-gradient(45deg, transparent 50%, var(--d-muted) 50%), linear-gradient(135deg, var(--d-muted) 50%, transparent 50%);
    background-position: calc(100% - 16px) 50%, calc(100% - 10px) 50%;
    background-size: 5px 5px; background-repeat: no-repeat;
}
.dept-filter-input:focus, .dept-filter-select:focus { border-color: var(--d-primary); box-shadow: var(--d-shadow-focus); }
.dept-result-count { color: var(--d-muted); font-size: 12px; font-weight: 600; white-space: nowrap; justify-self: end; }

/* ─── Table (Directory / Codes & Labels) ─────────────── */
.dept-table-wrap { width: 100%; max-height: 560px; overflow: auto; scrollbar-width: thin; }
.dept-table { width: 100%; min-width: 860px; border-collapse: collapse; table-layout: auto; }
.dept-table th, .dept-table td {
    padding: 11px 14px;
    text-align: left;
    vertical-align: middle;
    border-bottom: 1px solid var(--d-border);
    font-size: 11.5px;
    overflow: hidden;
}
.dept-table th {
    position: sticky; top: 0; z-index: 2;
    background: var(--d-bg-soft);
    color: var(--d-muted);
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .03em;
    white-space: nowrap;
}
.dept-table tbody tr { background: var(--d-bg); cursor: pointer; }
.dept-table tbody tr:hover { background: var(--d-primary-soft); }
.dept-table tbody tr[data-dept-row]:focus-visible { outline: none; box-shadow: inset 0 0 0 2px var(--d-primary); }
.dept-table td { color: var(--d-text); font-weight: 450; }
.dept-table tr:last-child td { border-bottom: 0; }
.dept-actions-head { text-align: right; }
.dept-table td:last-child { text-align: right; }

/* ─── Dept name cell ─────────────────────────────────── */
.dept-name-cell { font-size: 13px; font-weight: 600; color: var(--d-deep); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.dept-code-cell { font-size: 11px; font-weight: 450; color: var(--d-muted); margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

/* ─── Manager cell ───────────────────────────────────── */
.dept-manager-cell { display: flex; align-items: center; gap: 10px; min-width: 0; }
.dept-avatar {
    width: 32px; height: 32px; flex: 0 0 32px;
    border-radius: 8px;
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
    border-radius: 5px; font-size: 11.5px; font-weight: 550;
    color: var(--d-primary); background: var(--d-primary-soft);
}

/* ─── Row actions ────────────────────────────────────── */
.dept-row-actions { display: flex; align-items: center; justify-content: flex-end; gap: 6px; flex-wrap: nowrap; }
.dept-icon-btn {
    width: 32px; height: 32px;
    border: 1px solid var(--d-border-ctrl);
    border-radius: 8px;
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

/* ─── Right drawer (Inventory / Employee Directory) ──── */
.dept-modal {
    position: fixed; inset: 0; z-index: 10000;
    display: none; padding: 0;
}
.dept-modal.is-open { display: block; }
.dept-modal-backdrop {
    position: absolute; inset: 0;
    background: rgba(9, 16, 30, .54);
}
.dept-modal-card {
    position: absolute; top: 0; right: 0; bottom: 0;
    width: min(560px, 100vw); max-width: 100vw;
    background: var(--d-bg);
    border: 0; border-left: 1px solid var(--d-border-card);
    border-radius: 0; overflow: hidden;
    display: flex; flex-direction: column;
    box-shadow: -18px 0 50px rgba(15, 23, 42, .18);
}
.dept-modal[data-dept-confirm] .dept-modal-card {
    top: 50%; left: 50%; right: auto; bottom: auto;
    transform: translate(-50%, -50%);
    width: min(480px, calc(100vw - 32px));
    max-height: min(80vh, 560px);
    border: 1px solid var(--d-border-card);
    border-radius: 8px;
    box-shadow: 0 24px 70px rgba(15, 23, 42, .22);
}
.dept-modal-head {
    display: flex; align-items: flex-start; justify-content: space-between; gap: 16px;
    padding: 18px 22px; border-bottom: 1px solid var(--d-border);
    background: var(--d-bg); flex-shrink: 0;
}
.dept-modal-kicker { font-size: 10px; font-weight: 700; color: var(--d-primary); letter-spacing: 0.08em; text-transform: uppercase; }
.dept-modal-head h2 { margin: 4px 0 0; font-size: 20px; font-weight: 700; color: var(--d-deep); line-height: 1.2; }
.dept-modal-head p  { margin: 4px 0 0; font-size: 13px; font-weight: 500; color: var(--d-muted); line-height: 1.45; }
.dept-modal-close { width: 36px; height: 36px; border: 1px solid var(--d-border-ctrl); border-radius: 8px; background: var(--d-bg); color: var(--d-deep); display: grid; place-items: center; cursor: pointer; outline: 0; flex-shrink: 0; }
.dept-modal-close svg { width: 16px; height: 16px; }
.dept-modal-close:hover { background: var(--d-ctrl-hov); border-color: var(--d-primary); color: var(--d-primary); }
html.has-dept-drawer { overflow: hidden; }

/* Form — sectioned inventory / Add Employee style */
.dept-form { overflow: hidden; flex: 1; min-height: 0; display: flex; flex-direction: column; }
.dept-form-body { padding: 18px 22px; display: grid; gap: 12px; overflow: auto; flex: 1; min-height: 0; align-content: start; }
.dept-section {
    padding: 14px; border: 1px solid var(--d-border-card); border-radius: 8px; background: var(--d-bg);
}
.dept-section-head {
    display: flex; align-items: center; gap: 10px; margin-bottom: 12px;
}
.dept-section-num {
    width: 28px; height: 28px; flex: 0 0 28px; border-radius: 50%;
    display: grid; place-items: center;
    background: var(--d-primary-soft); color: var(--d-primary);
    font-size: 12px; font-weight: 700;
}
.dept-section-head h3 {
    margin: 0; font-size: 13px; font-weight: 650; color: var(--d-deep);
}
.dept-section-copy {
    margin: -4px 0 12px; color: var(--d-muted); font-size: 12px; line-height: 1.45;
}
.dept-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
.dept-field.full { grid-column: 1 / -1; }
.dept-field label { display: block; margin-bottom: 6px; font-size: 11.5px; font-weight: 650; color: var(--d-deep); }
.dept-field label b { color: var(--d-red); }
.dept-input, .dept-select, .dept-textarea {
    width: 100%; height: 39px; padding: 0 11px;
    border: 1px solid var(--d-border-ctrl); border-radius: 8px;
    background: var(--d-bg); color: var(--d-deep);
    font-size: 12px; font-weight: 450; outline: 0;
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
    display: flex; align-items: center; justify-content: flex-end; gap: 8px;
    padding: 14px 22px; border-top: 1px solid var(--d-border);
    background: var(--d-bg); flex-shrink: 0;
}

/* ─── Toast ──────────────────────────────────────────── */
.dept-toast {
    position: fixed; left: calc(var(--sidebar-w, 280px) + 20px); bottom: 20px; z-index: 10100;
    max-width: min(400px, calc(100vw - 48px)); padding: 12px 14px;
    border: 1px solid var(--d-border-card); border-radius: 8px;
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
}
@media (max-width: 900px) {
    .dept-filter-bar { grid-template-columns: minmax(0, 1fr) 150px; }
    .dept-result-count { grid-column: 1 / -1; justify-self: start; }
}
@media (max-width: 768px) {
    .dept-head { flex-direction: column; align-items: stretch; min-height: 0; padding: 16px; gap: 12px; }
    .dept-title-wrap { align-items: flex-start; }
    .dept-title-icon { width: 44px; height: 44px; flex-basis: 44px; }
    .dept-title-icon svg { width: 22px; height: 22px; }
    .dept-head h1 { font-size: 22px; }
    .dept-actions { justify-content: flex-start; width: 100%; }
    .dept-actions .dept-btn { flex: 1 1 auto; min-height: 44px; }
    .dept-stats { grid-template-columns: 1fr 1fr; }
    .dept-stat { height: auto; min-height: 78px; }
    .dept-filter-bar { grid-template-columns: 1fr; }
    .dept-toast { left: 14px; right: 14px; }
    .dept-form-grid { grid-template-columns: 1fr; }
    .dept-field.full { grid-column: auto; }
    .dept-modal-head, .dept-form-body, .dept-form-actions { padding-left: 16px; padding-right: 16px; }
    .dept-form-actions { flex-direction: column-reverse; align-items: stretch; }
    .dept-form-actions .dept-btn { text-align: center; justify-content: center; }
    .dept-modal-card { width: 100vw; }
    .dept-row-actions { justify-content: flex-end; }
}
</style>

<div class="dept-shell">
    <!-- ── Page header ── -->
    <header class="dept-head">
        <div class="dept-title-wrap">
            <div class="dept-title-icon"><i data-lucide="network"></i></div>
            <div>
                <div class="dept-eyebrow">Employees / Configuration</div>
                <h1>Departments</h1>
                <p>Maintain department classifications used by employee records and existing HRMS workflows.</p>
            </div>
        </div>
        <div class="dept-actions">
            <button type="button" class="dept-btn" data-dept-action="reload"><i data-lucide="refresh-cw"></i>Reload</button>
            <?php if ($canManageDepartments): ?>
                <button type="button" class="dept-btn dept-btn-primary" data-dept-action="create"><i data-lucide="plus"></i>Add Department</button>
            <?php endif; ?>
        </div>
    </header>

    <div class="dept-stats" aria-label="Department summary">
        <article class="dept-stat">
            <span class="dept-stat-icon"><i data-lucide="building-2"></i></span>
            <div class="dept-stat-body">
                <span class="dept-stat-label">Total Departments</span>
                <strong class="dept-stat-value"><?= number_format((int)$totalDepartments); ?></strong>
                <span class="dept-stat-note">All departments</span>
            </div>
            <span class="dept-mini-bars" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
        </article>
        <article class="dept-stat">
            <span class="dept-stat-icon green"><i data-lucide="circle-check"></i></span>
            <div class="dept-stat-body">
                <span class="dept-stat-label">Active Departments</span>
                <strong class="dept-stat-value"><?= number_format((int)$activeDepartments); ?></strong>
                <span class="dept-stat-note">Available for assignment</span>
            </div>
            <span class="dept-mini-bars green" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
        </article>
        <article class="dept-stat">
            <span class="dept-stat-icon orange"><i data-lucide="users-round"></i></span>
            <div class="dept-stat-body">
                <span class="dept-stat-label">Total Employees</span>
                <strong class="dept-stat-value"><?= number_format((int)$totalEmployees); ?></strong>
                <span class="dept-stat-note">Across all departments</span>
            </div>
            <span class="dept-mini-bars orange" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
        </article>
        <article class="dept-stat">
            <span class="dept-stat-icon blue"><i data-lucide="chart-bar"></i></span>
            <div class="dept-stat-body">
                <span class="dept-stat-label">Avg. Headcount</span>
                <strong class="dept-stat-value"><?= number_format((int)$avgHeadcount); ?></strong>
                <span class="dept-stat-note">Per department</span>
            </div>
            <span class="dept-mini-bars blue" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
        </article>
    </div>

    <?php if (!empty($departmentReconciliation)): ?>
    <article class="dept-card" data-dept-reconcile>
        <div class="dept-filter-bar"><strong>Inactive departments with active employees</strong></div>
        <div class="dept-table-wrap">
            <table class="dept-table">
                <thead><tr><th>Department</th><th>Active employees</th><th class="dept-actions-head">Repair</th></tr></thead>
                <tbody>
                <?php foreach ($departmentReconciliation as $gap): ?>
                    <tr>
                        <td><div class="dept-name-cell"><?= esc((string) ($gap['department_name'] ?? 'Department')); ?></div><div class="dept-code-cell"><?= esc((string) ($gap['department_code'] ?? '')); ?></div></td>
                        <td><?= number_format((int) ($gap['active_employees'] ?? 0)); ?></td>
                        <td><?php if ($canManageDepartments && $canDeactivateDepartmentEmployees): ?><button type="button" class="dept-btn" data-dept-action="repair" data-dept-id="<?= (int) ($gap['department_id'] ?? 0); ?>" data-dept-active-count="<?= (int) ($gap['active_employees'] ?? 0); ?>">Repair</button><?php else: ?>Review only<?php endif; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </article>
    <?php endif; ?>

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
            <span class="dept-result-count" data-dept-footer-info><?= count($departmentRows); ?> departments</span>
        </div>

        <!-- Table -->
        <div class="dept-table-wrap">
            <table class="dept-table">
                <thead>
                    <tr>
                        <th>Department</th>
                        <th class="dept-col-branch">Branch</th>
                        <th>HOD</th>
                        <th>Headcount</th>
                        <th>Status</th>
                        <th class="dept-actions-head">Actions</th>
                    </tr>
                </thead>
                <tbody data-dept-table-body>
                    <?php foreach ($departmentRows as $row): ?>
                    <tr data-dept-row role="link" tabindex="0" title="Open department details"
                        data-dept-key="<?= esc($row['id'] > 0 ? $row['id'] : $row['name']); ?>"
                        data-branch="<?= esc($row['branch_name']); ?>"
                        data-search="<?= esc($row['search']); ?>">

                        <!-- Department name + code -->
                        <td>
                            <div class="org-person">
                                <span class="org-glyph"><i data-lucide="building-2"></i></span>
                                <div class="org-copy">
                                    <div class="dept-name-cell"><?= esc($row['name']); ?></div>
                                    <div class="dept-code-cell"><?= esc($row['code'] !== '' ? $row['code'] : 'No code'); ?></div>
                                </div>
                            </div>
                        </td>

                        <!-- Branch -->
                        <td class="dept-col-branch" data-mobile-label="Branch">
                            <span class="dept-name-cell"><?= esc($row['branch_name']); ?></span>
                        </td>

                        <!-- Manager -->
                        <td data-mobile-label="HOD">
                            <div class="dept-manager-cell">
                                <div class="dept-avatar"><?= esc($row['manager_avatar']); ?></div>
                                <div class="dept-manager-copy">
                                    <div class="dept-manager-name"><?= esc($row['manager_name']); ?></div>
                                    <div class="dept-manager-role">Department HOD</div>
                                </div>
                            </div>
                        </td>

                        <!-- Headcount -->
                        <td data-mobile-label="Headcount">
                            <div class="org-cell"><strong><?= number_format((int)$row['headcount']); ?></strong><small>employee<?= (int)$row['headcount'] === 1 ? '' : 's'; ?></small></div>
                        </td>

                        <!-- Status -->
                        <td data-mobile-label="Status">
                            <span class="org-badge <?= strtolower((string) $row['status']) === 'active' ? 'success' : 'danger'; ?>"><?= esc(ucfirst($row['status'])); ?></span>
                        </td>

                        <!-- Actions -->
                        <td data-mobile-label="Actions">
                            <div class="dept-row-actions">
                            <?php if ($canManageDepartments): ?>
                                <button type="button" class="dept-icon-btn"
                                    data-dept-action="edit"
                                    data-dept-id="<?= esc($row['id'] > 0 ? $row['id'] : $row['name']); ?>"
                                    title="Edit department">
                                    <i data-lucide="pencil"></i>
                                </button>
                                <?php $rowActive = strtolower((string) $row['status']) === 'active'; ?>
                                <button type="button" class="dept-icon-btn<?= $rowActive ? ' danger' : ''; ?>"
                                    data-dept-action="<?= $rowActive ? 'deactivate' : 'activate'; ?>"
                                    data-dept-id="<?= esc($row['id'] > 0 ? $row['id'] : $row['name']); ?>"
                                    data-dept-active-count="<?= (int) $row['headcount']; ?>"
                                    title="<?= $rowActive ? 'Deactivate department' : 'Activate department'; ?>"
                                    aria-label="<?= $rowActive ? 'Deactivate' : 'Activate'; ?> <?= esc($row['name']); ?>">
                                    <i data-lucide="power"></i>
                                </button>
                            <?php endif; ?>
                                <span class="org-chevron" aria-hidden="true"><i data-lucide="chevron-right"></i></span>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="dept-empty" data-dept-empty>No departments found for the selected filters.</div>
        </div>

        <footer class="dept-foot">
            <div data-dept-foot-copy>Showing <?= count($departmentRows); ?> of <?= (int)$totalDepartments; ?> departments</div>
        </footer>
    </article>
</div>

<!-- ── Add / Edit modal ── -->
<div class="dept-modal" data-dept-modal aria-hidden="true">
    <div class="dept-modal-backdrop" data-dept-close></div>
    <div class="dept-modal-card" role="dialog" aria-modal="true" aria-labelledby="deptModalTitle">
        <div class="dept-modal-head">
            <div>
                <div class="dept-modal-kicker">Employee Master</div>
                <h2 id="deptModalTitle" data-dept-modal-title>Add Department</h2>
                <p>Configure the branch, Department HOD and lifecycle status.</p>
            </div>
            <button type="button" class="dept-modal-close" data-dept-close aria-label="Close"><i data-lucide="x"></i></button>
        </div>
        <form class="dept-form" method="post" action="<?= esc($departmentCreateUrl); ?>" data-dept-form
              data-create-action="<?= esc($departmentCreateUrl); ?>"
              data-update-base="<?= esc($departmentUpdateBase); ?>">
            <input type="hidden" name="id" data-dept-form-field="id">
            <div class="dept-form-body">
                <section class="dept-section">
                    <div class="dept-section-head">
                        <span class="dept-section-num">1</span>
                        <h3>Department details</h3>
                    </div>
                    <p class="dept-section-copy">Name and code used across employee records and HRMS workflows.</p>
                    <div class="dept-form-grid">
                        <div class="dept-field"><label>Department Name <b>*</b></label><input class="dept-input" type="text" name="department_name" data-dept-form-field="name" required maxlength="150" autocomplete="off" placeholder="e.g. Engineering"></div>
                        <div class="dept-field"><label>Department Code</label><input class="dept-input" type="text" name="department_code" data-dept-form-field="code" maxlength="50" autocomplete="off" placeholder="e.g. ENG-01"></div>
                        <div class="dept-field full"><label>Description</label><textarea class="dept-textarea" name="description" data-dept-form-field="description" placeholder="Optional notes about this department…"></textarea></div>
                    </div>
                </section>
                <section class="dept-section">
                    <div class="dept-section-head">
                        <span class="dept-section-num">2</span>
                        <h3>Assignment &amp; status</h3>
                    </div>
                    <p class="dept-section-copy">Branch, Department HOD and lifecycle status for this department.</p>
                    <div class="dept-form-grid">
                        <div class="dept-field"><label>Branch</label>
                            <select class="dept-select" name="branch_id" data-dept-form-field="branch_id">
                                <option value="">Select Branch</option>
                                <?php foreach ($branchOptions as $o): ?><option value="<?= esc((string) $o['id']); ?>"><?= esc($o['label']); ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="dept-field"><label>Department HOD</label>
                            <select class="dept-select" name="manager_user_id" data-dept-form-field="manager_user_id">
                                <option value="">No HOD assigned</option>
                                <?php foreach ($managerOptions as $o): ?><option value="<?= (int)$o['id']; ?>"><?= esc($o['label']); ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="dept-field"><label>Status</label>
                            <select class="dept-select" name="status" data-dept-form-field="status">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </section>
            </div>
            <div class="dept-form-actions">
                <button type="button" class="dept-btn" data-dept-close>Cancel</button>
                <button type="submit" class="dept-btn dept-btn-primary" data-dept-submit>Save Department</button>
            </div>
        </form>
    </div>
</div>

<div class="dept-modal" data-dept-confirm aria-hidden="true">
    <div class="dept-modal-backdrop" data-dept-confirm-close></div>
    <div class="dept-modal-card" role="dialog" aria-modal="true" aria-labelledby="deptConfirmTitle" style="width:min(520px,100%)">
        <div class="dept-modal-head">
            <div>
                <div class="dept-modal-kicker">Department lifecycle</div>
                <h2 id="deptConfirmTitle" data-dept-confirm-title>Confirm department change</h2>
                <p data-dept-confirm-copy></p>
            </div>
            <button type="button" class="dept-modal-close" data-dept-confirm-close aria-label="Close"><i data-lucide="x"></i></button>
        </div>
        <form class="dept-form" data-dept-confirm-form>
            <div class="dept-form-body">
                <div class="dept-form-grid">
                    <div class="dept-field full" data-dept-confirm-choices hidden>
                        <label><input type="radio" name="restore_mode" value="department_only" checked> Activate department only</label>
                        <label style="display:block;margin-top:8px"><input type="radio" name="restore_mode" value="restore_eligible"> Activate department and restore eligible employees</label>
                    </div>
                    <div class="dept-field full"><label>Reason</label><textarea class="dept-textarea" data-dept-confirm-reason required minlength="8" maxlength="250" placeholder="Why is this department status changing?"></textarea></div>
                </div>
            </div>
            <div class="dept-form-actions">
                <button type="button" class="dept-btn" data-dept-confirm-close>Cancel</button>
                <button type="submit" class="dept-btn dept-btn-primary" data-dept-confirm-ok>Confirm</button>
            </div>
        </form>
    </div>
</div>

<!-- ── Toast ── -->
<div class="dept-toast" data-dept-toast></div>


<style>
/* Appraisals-scale normalization: preserve page workflow, normalize density and shared HRMS rhythm. */
.ems-dept-page{
    max-width:1440px;
    margin:0 auto;
    gap:1rem;
}
.ems-dept-page .dept-shell{gap:14px}
.ems-dept-page .dept-head{align-items:center}
.ems-dept-page .dept-btn{min-height:39px;border-radius:8px;font-size:12px;font-weight:650}
.ems-dept-page .dept-stats{gap:12px}
.ems-dept-page .dept-stat{height:83px;padding:14px 16px;border-radius:8px}
.ems-dept-page .dept-stat-icon{width:42px;height:42px;border-radius:10px}
.ems-dept-page .dept-stat-icon svg{width:20px;height:20px}
.ems-dept-page .dept-stat-label{font-size:11px;font-weight:500;text-transform:none;letter-spacing:0}
.ems-dept-page .dept-stat-value{margin-top:3px;font-size:24px;font-weight:700;line-height:1}
.ems-dept-page .dept-stat-note{margin-top:4px;font-size:9.5px;font-weight:500}

.ems-dept-page .dept-card{border-radius:8px;overflow:hidden}
.ems-dept-page .dept-filter-bar{padding:10px 16px;gap:8px;background:var(--d-bg)}
.ems-dept-page .dept-filter-input,
.ems-dept-page .dept-filter-select{height:39px;border-radius:8px;font-size:11.5px}
.ems-dept-page .dept-filter-input{padding-left:35px}
.ems-dept-page .dept-search-wrap svg{left:12px;width:15px;height:15px}
.ems-dept-page .dept-table-wrap{max-height:560px;overflow:auto}
.ems-dept-page .dept-table th{
    position:sticky;top:0;z-index:2;background:var(--d-bg-soft);
    font-size:10px;font-weight:700;letter-spacing:.03em;text-transform:uppercase
}
.ems-dept-page .dept-table td{font-size:11.5px}
.ems-dept-page .dept-name-cell,
.ems-dept-page .dept-manager-name{font-size:12px;font-weight:650}
.ems-dept-page .dept-code-cell,
.ems-dept-page .dept-manager-role{font-size:10px;color:var(--d-muted)}
.ems-dept-page .dept-avatar{width:32px;height:32px;border-radius:8px;font-size:10px}
.ems-dept-page .dept-count{min-height:24px;border-radius:7px;font-size:10.5px;font-weight:700}
.ems-dept-page .dept-icon-btn{width:31px;height:31px;border-radius:7px}
.ems-dept-page .dept-icon-btn svg{width:14px;height:14px}
.ems-dept-page .dept-foot{min-height:48px;padding:8px 14px;font-size:10.5px}

.ems-dept-page .dept-modal-card{border-radius:0;width:min(560px,100vw)}
.ems-dept-page .dept-modal[data-dept-confirm] .dept-modal-card{border-radius:8px;width:min(480px,calc(100vw - 32px))}
.ems-dept-page .dept-modal-head{padding:18px 22px}
.ems-dept-page .dept-modal-head h2{font-size:20px;font-weight:700}
.ems-dept-page .dept-modal-head p{font-size:13px}
.ems-dept-page .dept-modal-kicker{font-size:10px;font-weight:700}
.ems-dept-page .dept-form-body{padding:18px 22px;gap:12px}
.ems-dept-page .dept-section{padding:14px}
.ems-dept-page .dept-field label{font-size:11.5px;font-weight:650;color:var(--d-deep)}
.ems-dept-page .dept-input,
.ems-dept-page .dept-select{min-height:39px;border-radius:8px;font-size:12px}
.ems-dept-page .dept-textarea{border-radius:8px;font-size:12px}
.ems-dept-page .dept-form-actions{padding:14px 22px;background:var(--d-bg)}
.ems-dept-page .dept-confirm-card{border-radius:8px}

@media(max-width:980px){
    .ems-dept-page .dept-stats{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media(max-width:720px){
    .ems-dept-page .dept-title-wrap{width:100%}
    .ems-dept-page .dept-actions{width:100%}
    .ems-dept-page .dept-actions .dept-btn{flex:1;justify-content:center}
}
@media(max-width:560px){
    .ems-dept-page .dept-stats{grid-template-columns:1fr}
}
</style>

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
    const footCopy = root.querySelector('[data-dept-foot-copy]');
    const modal      = root.querySelector('[data-dept-modal]');
    const form       = root.querySelector('[data-dept-form]');
    const modalTitle = root.querySelector('[data-dept-modal-title]');
    const submitBtn  = root.querySelector('[data-dept-submit]');
    const toast      = root.querySelector('[data-dept-toast]');
    const recordsNode= root.querySelector('[data-dept-records]');
    const records    = recordsNode ? JSON.parse(recordsNode.textContent || '{}') : {};
    const deleteBase = <?= json_encode($departmentDeleteBase, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT); ?>;
    const lifecycleBase = <?= json_encode($departmentLifecycleBase, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT); ?>;
    const canDeactivateEmployees = <?= $canDeactivateDepartmentEmployees ? 'true' : 'false'; ?>;
    const canRestoreEmployees = <?= $canRestoreDepartmentEmployees ? 'true' : 'false'; ?>;
    const confirmModal = root.querySelector('[data-dept-confirm]');
    let pendingLifecycle = null;

    function normalize(v) { return String(v||'').toLowerCase().trim(); }
    function buildUrl(base, id) { return String(base||'').replace(/\/+$/, '') + '/' + encodeURIComponent(String(id||'')); }
    function openDepartment(id) {
        id = parseInt(id || '0', 10) || 0;
        if (id <= 0) return;
        if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.navigate === 'function') {
            window.HRMS_ADMIN.navigate('department-details', { department_id: id, designation_id: null, employee_id: null });
            return;
        }
        const url = new URL(window.location.href);
        url.searchParams.set('department_id', String(id));
        url.searchParams.delete('designation_id');
        url.hash = 'department-details';
        window.location.href = url.toString();
    }

    function refreshPage() {
        if (window.HRMS && typeof window.HRMS.loadPage === 'function') { window.HRMS.loadPage('departments'); return; }
        if (typeof window.loadHrmsPage === 'function') { window.loadHrmsPage('departments'); return; }
        window.location.reload();
    }

    function showToast(msg, err) {
        if (!toast) { alert(msg); return; }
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
        if (footerInfo) footerInfo.textContent = count + ' department' + (count === 1 ? '' : 's');
        if (footCopy) {
            footCopy.textContent = count
                ? 'Showing ' + count + ' of ' + rows.length + ' departments'
                : 'No departments found';
        }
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
        setField('status', isEdit ? rec.status : 'active');
        setField('description',     isEdit ? rec.description : '');
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.documentElement.classList.add('has-dept-drawer');
        setTimeout(() => { const f = form.querySelector('input:not([type="hidden"])'); if (f) f.focus(); }, 80);
        if (window.lucide) lucide.createIcons({ attrs: { 'stroke-width': 2 } });
    }

    function closeModal() {
        if (!modal) return;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.documentElement.classList.remove('has-dept-drawer');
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
        if (!btn) {
            const row = e.target.closest('[data-dept-row]');
            if (row && root.contains(row)) openDepartment(row.dataset.deptKey);
            return;
        }
        if (!root.contains(btn)) return;
        const action = btn.dataset.deptAction;
        const key    = btn.dataset.deptId;

        if (action === 'reload') {
            if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === 'function') {
                window.HRMS_ADMIN.renderCurrentRoute();
            } else {
                window.location.reload();
            }
            return;
        }
        if (action === 'create') { openModal('create'); return; }
        if (action === 'edit')   { openModal('edit', key); return; }
        if (action === 'deactivate' || action === 'activate' || action === 'repair') {
            const rec = records[key] || {};
            const id = rec.id || parseInt(key, 10);
            if (!id || isNaN(id)) { showToast('No database ID for this department.', true); return; }
            const count = parseInt(btn.dataset.deptActiveCount || rec.headcount || '0', 10) || 0;
            openLifecycle(action, id, rec.name || 'this department', count);
        }
    });

    root.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter' && e.key !== ' ') return;
        if (e.target.closest('[data-dept-action]')) return;
        const row = e.target.closest('[data-dept-row]');
        if (!row || !root.contains(row)) return;
        e.preventDefault();
        openDepartment(row.dataset.deptKey);
    });

    function openLifecycle(action, id, name, count) {
        pendingLifecycle = { action: action, id: id, name: name, count: count };
        const title = root.querySelector('[data-dept-confirm-title]');
        const copy = root.querySelector('[data-dept-confirm-copy]');
        const choices = root.querySelector('[data-dept-confirm-choices]');
        const reason = root.querySelector('[data-dept-confirm-reason]');
        if (title) title.textContent = action === 'activate' ? 'Activate department' : (action === 'repair' ? 'Repair department' : 'Deactivate department');
        if (copy) {
            copy.textContent = action === 'activate'
                ? name + ' will become active. Choose whether eligible employees deactivated by this department should be restored. People who were already inactive, blocked, resigned, or terminated stay unchanged.'
                : count + ' active employee' + (count === 1 ? '' : 's') + ' in ' + name + ' will become inactive and lose HRMS login. Employees who are already inactive, blocked, resigned, or terminated stay unchanged. History is kept.';
        }
        if (choices) choices.hidden = action !== 'activate';
        if (reason) reason.value = '';
        if (confirmModal) { confirmModal.classList.add('is-open'); confirmModal.setAttribute('aria-hidden', 'false'); }
        if (window.lucide) lucide.createIcons({ attrs: { 'stroke-width': 2 } });
    }
    function closeLifecycle() {
        pendingLifecycle = null;
        if (confirmModal) { confirmModal.classList.remove('is-open'); confirmModal.setAttribute('aria-hidden', 'true'); }
    }
    root.querySelectorAll('[data-dept-confirm-close]').forEach(function (node) {
        node.addEventListener('click', closeLifecycle);
    });
    const confirmForm = root.querySelector('[data-dept-confirm-form]');
    if (confirmForm) {
        confirmForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            if (!pendingLifecycle) return;
            const action = pendingLifecycle.action === 'activate' ? 'activate' : (pendingLifecycle.action === 'repair' ? 'repair' : 'deactivate');
            if ((action === 'deactivate' || action === 'repair') && pendingLifecycle.count > 0 && !canDeactivateEmployees) {
                showToast('Employee deactivation permission is required for this department.', true);
                return;
            }
            const mode = (confirmForm.querySelector('input[name="restore_mode"]:checked') || {}).value || 'department_only';
            if (action === 'activate' && mode === 'restore_eligible' && !canRestoreEmployees) {
                showToast('Employee lifecycle permission is required to restore employees.', true);
                return;
            }
            const fd = new FormData();
            fd.append('id', String(pendingLifecycle.id));
            fd.append('action', action);
            fd.append('reason', (root.querySelector('[data-dept-confirm-reason]') || {}).value || '');
            fd.append('restore_employees', mode === 'restore_eligible' ? '1' : '0');
            if (action === 'repair') fd.append('repair', '1');
            const ok = confirmForm.querySelector('[data-dept-confirm-ok]');
            if (ok) ok.disabled = true;
            try {
                const p = await post(buildUrl(lifecycleBase, pendingLifecycle.id), fd);
                if (form && form.dataset.pendingStatusSave === '1') {
                    form.dataset.pendingStatusSave = '';
                    const body = new FormData(form);
                    body.delete('status');
                    await post(form.action, body);
                }
                const incomplete = p && p.data && p.data.attendance_synchronized === false;
                showToast((p && p.message) || 'Department updated.', incomplete);
                closeLifecycle();
                setTimeout(refreshPage, 700);
            } catch (err) {
                showToast(err.message || 'Department update failed.', true);
            } finally { if (ok) ok.disabled = false; }
        });
    }

    if (form) {
        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            const statusField = form.querySelector('[data-dept-form-field="status"]');
            const idField = form.querySelector('[data-dept-form-field="id"]');
            const currentId = idField ? idField.value : '';
            const rec = currentId ? records[currentId] : null;
            if (rec && statusField && String(statusField.value) !== String(rec.status || 'active')) {
                form.dataset.pendingStatusSave = '1';
                closeModal();
                openLifecycle(statusField.value === 'inactive' ? 'deactivate' : 'activate', rec.id, rec.name || 'this department', parseInt(rec.headcount || '0', 10) || 0);
                return;
            }
            const orig = submitBtn ? submitBtn.textContent : '';
            if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Saving…'; }
            try {
                const body = new FormData(form);
                if (rec) body.delete('status');
                const p = await post(form.action, body);
                const incomplete = p && p.data && p.data.attendance_synchronized === false;
                showToast((p && p.message) || 'Department saved.', incomplete);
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
<link rel="stylesheet" href="<?= esc(base_url('HRMS_Assets/css/org-tables-v2.css')); ?>?v=<?= defined('FCPATH') ? (int) @filemtime(FCPATH . 'HRMS_Assets/css/org-tables-v2.css') : 20261214; ?>">
