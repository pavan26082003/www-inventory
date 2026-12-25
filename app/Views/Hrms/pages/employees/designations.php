<?php

/**
 * HRMS Designations partial
 * File: app/Views/Hrms/pages/designations.php
 * Simplified Designation master backed by Recruitment headcount plans.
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

$canManageDesignations = !empty($canManageDesignations);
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
    $employeesCount = (int)hrms_desig_pick($designation, ['employees','employee_count','headcount'], 0);
    $approvedHeadcount = (int)hrms_desig_pick($designation, ['approved_headcount'], 0);
    $currentEmployees = (int)hrms_desig_pick($designation, ['current_employees','employees','employee_count'], $employeesCount);
    $joiningSoon = (int)hrms_desig_pick($designation, ['joining_soon'], 0);
    $availableVacancies = (int)hrms_desig_pick($designation, ['available_vacancies'], max(0, $approvedHeadcount - $currentEmployees - $joiningSoon));
    $status         = ucwords(str_replace('_', ' ', strtolower((string)hrms_desig_pick($designation, ['status'], 'Active'))));
    $description    = (string)hrms_desig_pick($designation, ['description','notes'], '');

    if ($departmentId > 0 && !isset($departmentOptions[$departmentId]) && $departmentName !== '' && strtolower($departmentName) !== 'not assigned')
        $departmentOptions[$departmentId] = ['id' => $departmentId, 'label' => $departmentName];
    if ($departmentName !== '' && strtolower($departmentName) !== 'not assigned') { $departmentFilterOptions[$departmentName] = $departmentName; $departmentNames[$departmentName] = true; }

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
        'employees'                => $employeesCount,
        'approved_headcount'       => $approvedHeadcount,
        'current_employees'        => $currentEmployees,
        'joining_soon'             => $joiningSoon,
        'available_vacancies'      => $availableVacancies,
        'status'                   => $status,
        'status_key'               => $statusKey,
        'description'              => $description,
        'search'                   => strtolower(trim(implode(' ', [$title, $code, $departmentName, $approvedHeadcount, $currentEmployees, $joiningSoon, $availableVacancies, $status]))),
    ];
    $designationRows[] = $row;
    if ($id > 0 && $statusKey === 'active') $designationOptions[$id] = ['id' => $id, 'label' => $title];
}

ksort($departmentFilterOptions); ksort($statusFilterOptions);
usort($departmentOptions, fn($a,$b) => strcasecmp((string)$a['label'], (string)$b['label']));
usort($designationOptions,fn($a,$b) => strcasecmp((string)$a['label'], (string)$b['label']));

$totalDesignations   = isset($totalDesignations)   ? (int)$totalDesignations   : count($designationRows);
$activeDesignations  = isset($activeDesignations)  ? (int)$activeDesignations  : $activeDesignationsCalculated;
$assignedEmployees   = isset($assignedEmployees)   ? (int)$assignedEmployees   : $assignedEmployeesCalculated;
$departmentsCovered  = isset($departmentsCovered)  ? (int)$departmentsCovered  : count($departmentNames);
$openVacancies = array_sum(array_map(static function (array $row): int { return (int)($row['available_vacancies'] ?? 0); }, $designationRows));

$designationRecords = [];
foreach ($designationRows as $row) {
    $key = $row['id'] > 0 ? (string)$row['id'] : $row['title'];
    $designationRecords[$key] = $row;
}
$designationRecordsJson = json_encode($designationRecords, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT);
?>

<section class="erp-page ems-desig-page" data-ems-desig-page>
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
    --g-on-primary:   var(--ems-surface);
    --g-shadow:       var(--ems-shadow-card);
    --g-shadow-hov:   var(--ems-shadow-card-hover);
    --g-shadow-focus: var(--ems-shadow-focus);
    --g-radius-xl:    8px;
    --g-radius-lg:    8px;
    --g-radius-md:    6px;
    --g-backdrop:     var(--ems-backdrop-bg);
    width: 100%;
    max-width: 100%;
    min-width: 0;
    overflow-x: hidden;
    color: var(--g-text);
}
.ems-desig-page *, .ems-desig-page *::before, .ems-desig-page *::after { box-sizing: border-box; }

/* ─── Shell ──────────────────────────────────────────── */
.desig-shell { display: grid; gap: 14px; width: 100%; min-width: 0; }

/* ─── Page header (Codes & Labels hero) ──────────────── */
.desig-head {
    min-height: 106px;
    padding: 20px 22px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    flex-wrap: wrap;
    background: var(--g-bg);
    border: 1px solid var(--g-border-card);
    border-radius: 8px;
    box-shadow: var(--g-shadow);
}
.desig-title-wrap { display: flex; align-items: center; gap: 14px; min-width: 0; flex: 1 1 240px; }
.desig-title-icon {
    width: 54px; height: 54px; flex: 0 0 54px;
    display: grid; place-items: center; border-radius: 10px;
    background: var(--g-primary-soft); color: var(--g-primary); border: 0;
}
.desig-title-icon svg { width: 26px; height: 26px; }
.desig-eyebrow {
    margin: 0 0 4px; font-size: 10px; font-weight: 700;
    letter-spacing: .08em; text-transform: uppercase; color: var(--g-muted);
}
.desig-head h1 {
    margin: 0; font-size: 24px; font-weight: 700; color: var(--g-deep); line-height: 1.1;
}
.desig-head p {
    margin: 6px 0 0; max-width: 52rem; font-size: 12.5px; font-weight: 450;
    line-height: 1.4; color: var(--g-muted); overflow-wrap: anywhere;
}
.desig-actions { display: flex; align-items: center; justify-content: flex-end; gap: 8px; flex-wrap: wrap; }

/* ─── Buttons ────────────────────────────────────────── */
.desig-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    min-height: 39px;
    padding: 0 13px;
    border: 1px solid var(--g-border-ctrl);
    border-radius: 8px;
    background: var(--g-bg);
    color: var(--g-deep);
    font-size: 12px;
    font-weight: 650;
    cursor: pointer;
    white-space: nowrap;
    outline: 0;
    transition: border-color 0.16s ease, background 0.16s ease, color 0.16s ease;
}
.desig-btn svg { width: 15px; height: 15px; }
.desig-btn:hover { border-color: var(--g-primary); color: var(--g-primary); background: var(--g-ctrl-hov); }
.desig-btn-primary { border-color: var(--g-primary); background: var(--g-primary); color: #fff; }
.desig-btn-primary:hover { filter: brightness(.96); color: #fff; border-color: var(--g-primary); }
.desig-btn-danger { color: var(--g-red); border-color: color-mix(in srgb, var(--g-red) 22%, var(--g-border-ctrl)); background: color-mix(in srgb, var(--g-red) 6%, var(--g-bg)); }

/* ─── Stat cards (Codes & Labels metrics) ────────────── */
.desig-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
}
.desig-stat {
    height: 83px;
    padding: 14px 16px;
    background: var(--g-bg);
    border: 1px solid var(--g-border-card);
    border-radius: 8px;
    box-shadow: var(--g-shadow);
    display: grid;
    grid-template-columns: 46px minmax(0, 1fr) auto;
    gap: 12px;
    align-items: center;
    min-width: 0;
}
.desig-stat-icon {
    width: 42px; height: 42px; border-radius: 10px;
    display: grid; place-items: center;
    background: var(--g-primary-soft); color: var(--g-primary);
}
.desig-stat-icon svg { width: 20px; height: 20px; }
.desig-stat-icon.green  { color: var(--g-green);  background: color-mix(in srgb, var(--g-green)  14%, var(--g-bg)); }
.desig-stat-icon.orange { color: var(--g-orange); background: color-mix(in srgb, var(--g-orange) 14%, var(--g-bg)); }
.desig-stat-icon.blue   { color: var(--g-blue);   background: color-mix(in srgb, var(--g-blue)   14%, var(--g-bg)); }
.desig-stat-body { min-width: 0; }
.desig-stat-label { display: block; font-size: 11px; font-weight: 500; color: var(--g-muted); line-height: 1.3; }
.desig-stat-value { display: block; margin-top: 3px; font-size: 24px; font-weight: 700; color: var(--g-deep); line-height: 1; font-variant-numeric: tabular-nums; }
.desig-stat-note  { display: block; margin-top: 4px; font-size: 9.5px; font-weight: 500; color: var(--g-muted); line-height: 1.3; overflow-wrap: anywhere; }
.desig-mini-bars { height: 38px; display: flex; align-items: end; gap: 3px; color: var(--g-primary); }
.desig-mini-bars.green { color: var(--g-green); }
.desig-mini-bars.orange { color: var(--g-orange); }
.desig-mini-bars.blue { color: var(--g-blue); }
.desig-mini-bars i { display: block; width: 5px; border-radius: 4px; background: currentColor; }
.desig-mini-bars i:nth-child(1){height:12px}.desig-mini-bars i:nth-child(2){height:20px}.desig-mini-bars i:nth-child(3){height:28px}.desig-mini-bars i:nth-child(4){height:36px}.desig-mini-bars i:nth-child(5){height:25px}

/* ─── Table card ─────────────────────────────────────── */
.desig-card {
    background: var(--g-bg);
    border: 1px solid var(--g-border-card);
    border-radius: var(--g-radius-xl);
    box-shadow: var(--g-shadow);
    overflow: hidden;
}

/* ─── Filter bar (ICL toolbar) ───────────────────────── */
.desig-filter-bar {
    display: grid;
    grid-template-columns: minmax(220px, 1fr) 160px 140px auto;
    gap: 8px;
    padding: 10px 16px;
    border-bottom: 1px solid var(--g-border);
    background: var(--g-bg);
    align-items: center;
}
.desig-search-wrap { position: relative; min-width: 0; }
.desig-search-wrap svg { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 15px; height: 15px; color: var(--g-muted); pointer-events: none; }
.desig-result-count { color: var(--g-muted); font-size: 12px; font-weight: 600; white-space: nowrap; justify-self: end; }
.desig-filter-input, .desig-filter-select {
    width: 100%; height: 39px;
    border: 1px solid var(--g-border-ctrl);
    border-radius: 8px;
    background: var(--g-bg);
    color: var(--g-deep);
    font-size: 11.5px; font-weight: 450;
    outline: 0;
    transition: border-color 0.16s ease, box-shadow 0.16s ease;
}
.desig-filter-input { padding: 0 12px 0 35px; }
.desig-filter-input::placeholder { color: var(--g-muted); }
.desig-filter-select {
    padding: 0 34px 0 11px;
    appearance: none; -webkit-appearance: none;
    background-image: linear-gradient(45deg, transparent 50%, var(--g-muted) 50%), linear-gradient(135deg, var(--g-muted) 50%, transparent 50%);
    background-position: calc(100% - 16px) 50%, calc(100% - 10px) 50%;
    background-size: 5px 5px; background-repeat: no-repeat;
}
.desig-filter-input:focus, .desig-filter-select:focus { border-color: var(--g-primary); box-shadow: var(--g-shadow-focus); }

/* ─── Table (Directory / Codes & Labels) ─────────────── */
.desig-table-wrap { width: 100%; max-height: 560px; overflow: auto; scrollbar-width: thin; }
.desig-table { width: 100%; min-width: 980px; border-collapse: collapse; table-layout: auto; }
.desig-table th, .desig-table td {
    padding: 11px 14px;
    text-align: left;
    vertical-align: middle;
    border-bottom: 1px solid var(--g-border);
    font-size: 11.5px;
    overflow: hidden;
}
.desig-table th {
    position: sticky; top: 0; z-index: 2;
    background: var(--g-bg-soft);
    color: var(--g-muted);
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .03em;
    white-space: nowrap;
}
.desig-table tbody tr { background: var(--g-bg); cursor: pointer; }
.desig-table tbody tr:hover { background: var(--g-primary-soft); }
.desig-table tbody tr[data-desig-row]:focus-visible { outline: none; box-shadow: inset 0 0 0 2px var(--g-primary); }
.desig-table td { color: var(--g-text); font-weight: 450; }
.desig-table tr:last-child td { border-bottom: 0; }
.desig-num-head, .desig-num-cell, .desig-actions-head { text-align: right; }
.desig-table td:last-child { text-align: right; }

/* ─── Cell content ───────────────────────────────────── */
.desig-title-cell { font-size: 13px; font-weight: 600; color: var(--g-deep); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.desig-code-cell  { font-size: 11px; font-weight: 450; color: var(--g-muted); margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.desig-cell-sub   { font-size: 11px; font-weight: 450; color: var(--g-muted); margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

/* ─── Badges / pills ─────────────────────────────────── */
.desig-count {
    display: inline-flex; align-items: center; height: 24px; padding: 0 10px;
    border-radius: 5px; font-size: 11.5px; font-weight: 550;
    color: var(--g-primary); background: var(--g-primary-soft);
    white-space: nowrap;
}
.desig-count { color: var(--g-blue); background: color-mix(in srgb, var(--g-blue) 12%, var(--g-bg)); }

.desig-status {
    display: inline-flex; align-items: center; gap: 6px;
    height: 24px; padding: 0 10px;
    border-radius: 5px; font-size: 11.5px; font-weight: 550;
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
    border-radius: 8px;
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

/* ─── Right drawer (Inventory / Employee Directory) ──── */
.desig-modal {
    position: fixed; inset: 0; z-index: 10000;
    display: none; padding: 0;
}
.desig-modal.is-open { display: block; }
.desig-modal-backdrop {
    position: absolute; inset: 0;
    background: rgba(9, 16, 30, .54);
}
.desig-modal-card {
    position: absolute; top: 0; right: 0; bottom: 0;
    width: min(560px, 100vw); max-width: 100vw;
    background: var(--g-bg);
    border: 0; border-left: 1px solid var(--g-border-card);
    border-radius: 0; overflow: hidden;
    display: flex; flex-direction: column;
    box-shadow: -18px 0 50px rgba(15, 23, 42, .18);
}
.desig-modal-head {
    display: flex; align-items: flex-start; justify-content: space-between; gap: 16px;
    padding: 18px 22px; border-bottom: 1px solid var(--g-border);
    background: var(--g-bg); flex-shrink: 0;
}
.desig-modal-kicker { font-size: 10px; font-weight: 700; color: var(--g-primary); letter-spacing: 0.08em; text-transform: uppercase; }
.desig-modal-head h2 { margin: 4px 0 0; font-size: 20px; font-weight: 700; color: var(--g-deep); line-height: 1.2; }
.desig-modal-head p  { margin: 4px 0 0; font-size: 13px; font-weight: 500; color: var(--g-muted); line-height: 1.45; }
.desig-modal-close { width: 36px; height: 36px; border: 1px solid var(--g-border-ctrl); border-radius: 8px; background: var(--g-bg); color: var(--g-deep); display: grid; place-items: center; cursor: pointer; outline: 0; flex-shrink: 0; }
.desig-modal-close svg { width: 16px; height: 16px; }
.desig-modal-close:hover { background: var(--g-ctrl-hov); border-color: var(--g-primary); color: var(--g-primary); }
html.has-desig-drawer { overflow: hidden; }

/* Form — sectioned inventory / Add Employee style */
.desig-form { overflow: hidden; flex: 1; min-height: 0; display: flex; flex-direction: column; }
.desig-form-body { padding: 18px 22px; display: grid; gap: 12px; overflow: auto; flex: 1; min-height: 0; align-content: start; }
.desig-section {
    padding: 14px; border: 1px solid var(--g-border-card); border-radius: 8px; background: var(--g-bg);
}
.desig-section-head {
    display: flex; align-items: center; gap: 10px; margin-bottom: 12px;
}
.desig-section-num {
    width: 28px; height: 28px; flex: 0 0 28px; border-radius: 50%;
    display: grid; place-items: center;
    background: var(--g-primary-soft); color: var(--g-primary);
    font-size: 12px; font-weight: 700;
}
.desig-section-head h3 {
    margin: 0; font-size: 13px; font-weight: 650; color: var(--g-deep);
}
.desig-section-copy {
    margin: -4px 0 12px; color: var(--g-muted); font-size: 12px; line-height: 1.45;
}
.desig-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 12px; }
.desig-field.full { grid-column: 1 / -1; }
.desig-field label { display: block; margin-bottom: 6px; font-size: 11.5px; font-weight: 650; color: var(--g-deep); }
.desig-field label b { color: var(--g-red); }
.desig-input, .desig-select, .desig-textarea {
    width: 100%; height: 39px; padding: 0 11px;
    border: 1px solid var(--g-border-ctrl); border-radius: 8px;
    background: var(--g-bg); color: var(--g-deep);
    font-size: 12px; font-weight: 450; outline: 0;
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
    display: flex; align-items: center; justify-content: flex-end; gap: 8px;
    padding: 14px 22px; border-top: 1px solid var(--g-border);
    background: var(--g-bg); flex-shrink: 0;
}

/* ─── Toast ──────────────────────────────────────────── */
.desig-toast {
    position: fixed; left: calc(var(--sidebar-w, 280px) + 20px); bottom: 20px; z-index: 10100;
    max-width: min(400px, calc(100vw - 48px)); padding: 12px 14px;
    border: 1px solid var(--g-border-card); border-radius: 8px;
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
    border-radius: 8px;
    box-shadow: 0 20px 60px color-mix(in srgb, var(--g-deep) 20%, transparent);
    padding: 28px 24px 22px;
    text-align: center;
}
.desig-confirm-icon {
    width: 52px;
    height: 52px;
    border-radius: 8px;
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
    color: var(--ems-surface);
    box-shadow: 0 4px 14px color-mix(in srgb, var(--g-red) 30%, transparent);
}
.desig-btn-danger:hover {
    background: color-mix(in srgb, var(--g-red) 88%, var(--ems-text-deep));
    transform: translateY(-1px);
}
@media (max-width: 1280px) {
    .desig-filter-bar { grid-template-columns: minmax(0,1.4fr) repeat(2, minmax(0,1fr)); }
}
@media (max-width: 1180px) {
    .desig-stats { grid-template-columns: repeat(2, minmax(0,1fr)); }
}
@media (max-width: 960px) {
    .desig-filter-bar { grid-template-columns: minmax(0,1fr) 140px 130px; }
    .desig-result-count { grid-column: 1 / -1; justify-self: start; }
}
@media (max-width: 768px) {
    .desig-head { flex-direction: column; align-items: stretch; min-height: 0; padding: 16px; gap: 12px; }
    .desig-title-wrap { align-items: flex-start; }
    .desig-title-icon { width: 44px; height: 44px; flex-basis: 44px; }
    .desig-title-icon svg { width: 22px; height: 22px; }
    .desig-head h1 { font-size: 22px; }
    .desig-actions { justify-content: flex-start; width: 100%; }
    .desig-actions .desig-btn { flex: 1 1 auto; min-height: 44px; }
    .desig-stats { grid-template-columns: 1fr 1fr; }
    .desig-stat { height: auto; min-height: 78px; }
    .desig-filter-bar { grid-template-columns: 1fr; }
    .desig-search-wrap { grid-column: auto; }
    .desig-toast { left: 14px; right: 14px; }
    .desig-form-grid { grid-template-columns: 1fr; }
    .desig-field.full { grid-column: auto; }
    .desig-modal-head, .desig-form-body, .desig-form-actions { padding-left: 16px; padding-right: 16px; }
    .desig-form-actions { flex-direction: column-reverse; align-items: stretch; }
    .desig-form-actions .desig-btn { justify-content: center; }
    .desig-modal-card { width: 100vw; }
    .desig-row-actions { justify-content: flex-end; }
}
@media (max-width: 480px) {
    .desig-filter-bar { grid-template-columns: 1fr; }
    .desig-search-wrap { grid-column: auto; }
}


.ems-desig-page .desig-open-hint,
.ems-desig-page .desig-staffing{display:none !important}
.ems-desig-page .desig-role-line{display:flex;align-items:center;gap:8px;min-width:0}
.ems-desig-page .desig-role-line .desig-title-cell{flex:1;min-width:0}
.ems-desig-page .desig-row-arrow{
    width:15px;height:15px;flex:0 0 15px;color:var(--g-muted);opacity:.25;
    transform:translateX(-3px);transition:opacity .15s ease,transform .15s ease,color .15s ease
}
.ems-desig-page .desig-table tbody tr:hover .desig-row-arrow{opacity:1;color:var(--g-primary);transform:translateX(0)}
.ems-desig-page .desig-number{
    display:inline-flex;align-items:center;justify-content:center;
    min-width:28px;min-height:24px;padding:0 8px;border-radius:7px;
    font-size:10.5px;font-weight:700;line-height:1;color:var(--g-deep);background:transparent
}
.ems-desig-page .desig-number.is-zero{color:var(--g-muted);font-weight:550}
.ems-desig-page .desig-number.has-value{color:var(--g-primary);background:var(--g-primary-soft)}
.ems-desig-page .desig-number.has-joining{color:var(--g-blue);background:color-mix(in srgb,var(--g-blue) 12%,var(--g-bg))}
.ems-desig-page .desig-number.has-vacancy{color:var(--g-orange);background:color-mix(in srgb,var(--g-orange) 12%,var(--g-bg))}
.ems-desig-page .desig-status{min-height:24px;height:auto;padding:0 9px;border-radius:7px;font-size:10.5px;font-weight:700}
.ems-desig-page .desig-icon-btn{width:31px;height:31px;border-radius:7px}
.ems-desig-page .desig-icon-btn:hover{transform:none;border-color:var(--g-primary);color:var(--g-primary)}
@media(max-width:820px){
    .ems-desig-page .desig-stats{grid-template-columns:repeat(2,minmax(0,1fr))}
    .ems-desig-page .desig-filter-bar{grid-template-columns:1fr 1fr}
    .ems-desig-page .desig-search-wrap{grid-column:1/-1}
}
@media(max-width:520px){
    .ems-desig-page .desig-stats{grid-template-columns:1fr}
    .ems-desig-page .desig-filter-bar{grid-template-columns:1fr}
    .ems-desig-page .desig-search-wrap{grid-column:auto}
}

</style>

<div class="desig-shell">
    <!-- ── Page header ── -->
    <header class="desig-head">
        <div class="desig-title-wrap">
            <div class="desig-title-icon"><i data-lucide="badge"></i></div>
            <div>
                <div class="desig-eyebrow">Employees / Master Data</div>
                <h1>Designations</h1>
                <p>Browse roles, staffing and hiring capacity. Open any designation to see assigned employees.</p>
            </div>
        </div>
        <div class="desig-actions">
            <button type="button" class="desig-btn" data-desig-action="reload"><i data-lucide="refresh-cw"></i>Reload</button>
            <?php if ($canManageDesignations): ?>
                <button type="button" class="desig-btn desig-btn-primary" data-desig-action="create"><i data-lucide="plus"></i>Add Designation</button>
            <?php endif; ?>
        </div>
    </header>

    <div class="desig-stats" aria-label="Designation summary">
        <article class="desig-stat">
            <span class="desig-stat-icon"><i data-lucide="badge-check"></i></span>
            <div class="desig-stat-body">
                <span class="desig-stat-label">Total Designations</span>
                <strong class="desig-stat-value"><?= number_format((int)$totalDesignations); ?></strong>
                <span class="desig-stat-note"><?= number_format((int)$activeDesignations); ?> active roles</span>
            </div>
            <span class="desig-mini-bars" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
        </article>
        <article class="desig-stat">
            <span class="desig-stat-icon green"><i data-lucide="circle-check-big"></i></span>
            <div class="desig-stat-body">
                <span class="desig-stat-label">Active Designations</span>
                <strong class="desig-stat-value"><?= number_format((int)$activeDesignations); ?></strong>
                <span class="desig-stat-note">Currently usable roles</span>
            </div>
            <span class="desig-mini-bars green" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
        </article>
        <article class="desig-stat">
            <span class="desig-stat-icon blue"><i data-lucide="users-round"></i></span>
            <div class="desig-stat-body">
                <span class="desig-stat-label">Employees Mapped</span>
                <strong class="desig-stat-value"><?= number_format((int)$assignedEmployees); ?></strong>
                <span class="desig-stat-note">Assigned employees</span>
            </div>
            <span class="desig-mini-bars blue" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
        </article>
        <article class="desig-stat">
            <span class="desig-stat-icon orange"><i data-lucide="briefcase-business"></i></span>
            <div class="desig-stat-body">
                <span class="desig-stat-label">Open Vacancies</span>
                <strong class="desig-stat-value"><?= number_format((int)$openVacancies); ?></strong>
                <span class="desig-stat-note">Available hiring capacity</span>
            </div>
            <span class="desig-mini-bars orange" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
        </article>
    </div>

    <!-- ── Table card ── -->
    <article class="desig-card">
        <!-- Filter bar -->
        <div class="desig-filter-bar">
            <label class="desig-search-wrap">
                <i data-lucide="search"></i>
                <input type="search" class="desig-filter-input" placeholder="Search designations or department…" data-desig-filter="search">
            </label>
            <select class="desig-filter-select" data-desig-filter="department" aria-label="Filter by department">
                <option value="">All Departments</option>
                <?php foreach ($departmentFilterOptions as $dl): ?><option value="<?= esc($dl); ?>"><?= esc($dl); ?></option><?php endforeach; ?>
            </select>
            <select class="desig-filter-select" data-desig-filter="status" aria-label="Filter by status">
                <option value="">All Statuses</option>
                <?php foreach ($statusFilterOptions as $key => $label): ?><option value="<?= esc($key); ?>"><?= esc($label); ?></option><?php endforeach; ?>
            </select>
            <span class="desig-result-count" data-desig-footer-info><?= count($designationRows); ?> designations</span>
        </div>

        <!-- Table -->
        <div class="desig-table-wrap">
            <table class="desig-table">
                <thead>
                    <tr>
                        <th>Designation</th>
                        <th>Department</th>
                        <th class="desig-num-head">Approved</th>
                        <th class="desig-num-head">Current</th>
                        <th class="desig-num-head">Joining</th>
                        <th class="desig-num-head">Vacancies</th>
                        <th>Status</th>
                        <th class="desig-actions-head">Actions</th>
                    </tr>
                </thead>
                <tbody data-desig-table-body>
                    <?php foreach ($designationRows as $row): ?>
                    <tr data-desig-row role="link" tabindex="0" title="Open <?= esc($row['title']); ?>"
                        data-desig-key="<?= esc($row['id'] > 0 ? $row['id'] : $row['title']); ?>"
                        data-department="<?= esc($row['department']); ?>"
                        data-status="<?= esc($row['status_key']); ?>"
                        data-search="<?= esc($row['search']); ?>">

                        <td class="desig-primary-cell">
                            <div class="org-person">
                                <span class="org-glyph"><i data-lucide="briefcase"></i></span>
                                <div class="org-copy">
                                    <div class="desig-title-cell"><?= esc($row['title']); ?></div>
                                    <div class="desig-code-cell"><?= esc($row['code'] !== '' ? $row['code'] : 'No code'); ?></div>
                                </div>
                            </div>
                        </td>

                        <td>
                            <div class="desig-title-cell desig-title-compact"><?= esc($row['department']); ?></div>
                            <div class="desig-cell-sub"><?= esc($row['reports_to'] !== '' && strtolower($row['reports_to']) !== 'not assigned' ? 'Reports to ' . $row['reports_to'] : 'Top-level role'); ?></div>
                        </td>

                        <td class="desig-num-cell"><span class="desig-number <?= (int)$row['approved_headcount'] > 0 ? 'has-value' : 'is-zero'; ?>"><?= number_format((int)$row['approved_headcount']); ?></span></td>
                        <td class="desig-num-cell"><span class="desig-number <?= (int)$row['current_employees'] > 0 ? 'has-value' : 'is-zero'; ?>"><?= number_format((int)$row['current_employees']); ?></span></td>
                        <td class="desig-num-cell"><span class="desig-number <?= (int)$row['joining_soon'] > 0 ? 'has-joining' : 'is-zero'; ?>"><?= number_format((int)$row['joining_soon']); ?></span></td>
                        <td class="desig-num-cell"><span class="desig-number <?= (int)$row['available_vacancies'] > 0 ? 'has-vacancy' : 'is-zero'; ?>"><?= number_format((int)$row['available_vacancies']); ?></span></td>

                        <td><span class="desig-status org-badge <?= in_array($row['status_key'], array('inactive', 'disabled'), true) ? 'danger' : ($row['status_key'] === 'pending' ? 'warning' : 'success'); ?>"><?= esc($row['status']); ?></span></td>

                        <td>
                            <div class="desig-row-actions">
                            <?php if ($canManageDesignations): ?>
                                <button type="button" class="desig-icon-btn" data-desig-action="edit" data-desig-id="<?= esc($row['id'] > 0 ? $row['id'] : $row['title']); ?>" title="Edit designation" aria-label="Edit <?= esc($row['title']); ?>"><i data-lucide="pencil"></i></button>
                                <button type="button" class="desig-icon-btn danger" data-desig-action="delete" data-desig-id="<?= esc($row['id'] > 0 ? $row['id'] : $row['title']); ?>" title="Deactivate designation" aria-label="Deactivate <?= esc($row['title']); ?>"><i data-lucide="power"></i></button>
                            <?php endif; ?>
                                <span class="org-chevron" aria-hidden="true"><i data-lucide="chevron-right"></i></span>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <div class="desig-empty" data-desig-empty>No designations found for the selected filters.</div>
        </div>

        <footer class="desig-foot">
            <div data-desig-foot-copy>Showing <?= count($designationRows); ?> of <?= (int)$totalDesignations; ?> designations</div>
        </footer>
    </article>
</div>

<!-- ── Add / Edit modal ── -->
<div class="desig-modal" data-desig-modal aria-hidden="true">
    <div class="desig-modal-backdrop" data-desig-close></div>
    <div class="desig-modal-card" role="dialog" aria-modal="true" aria-labelledby="desigModalTitle">
        <div class="desig-modal-head">
            <div>
                <div class="desig-modal-kicker">Employee Master</div>
                <h2 id="desigModalTitle" data-desig-modal-title>Add Designation</h2>
                <p>Configure the department, approved headcount and lifecycle status.</p>
            </div>
            <button type="button" class="desig-modal-close" data-desig-close aria-label="Close designation form"><i data-lucide="x"></i></button>
        </div>
        <form class="desig-form" method="post" action="<?= esc($designationCreateUrl); ?>" data-desig-form
              data-create-action="<?= esc($designationCreateUrl); ?>"
              data-update-base="<?= esc($designationUpdateBase); ?>">
            <input type="hidden" name="id" data-desig-form-field="id">
            <div class="desig-form-body">
                <section class="desig-section">
                    <div class="desig-section-head">
                        <span class="desig-section-num">1</span>
                        <h3>Role details</h3>
                    </div>
                    <p class="desig-section-copy">Name and code used when assigning employees to this designation.</p>
                    <div class="desig-form-grid">
                        <div class="desig-field"><label>Designation Name <b>*</b></label><input class="desig-input" type="text" name="designation_name" data-desig-form-field="title" required maxlength="150" autocomplete="off" placeholder="e.g. Senior Engineer"></div>
                        <div class="desig-field"><label>Designation Code</label><input class="desig-input" type="text" name="designation_code" data-desig-form-field="code" maxlength="50" autocomplete="off" placeholder="e.g. SE-001"></div>
                        <div class="desig-field full"><label>Description</label><textarea class="desig-textarea" name="description" data-desig-form-field="description" placeholder="Optional designation notes…"></textarea></div>
                    </div>
                </section>
                <section class="desig-section">
                    <div class="desig-section-head">
                        <span class="desig-section-num">2</span>
                        <h3>Assignment &amp; capacity</h3>
                    </div>
                    <p class="desig-section-copy">Department link, reporting role, approved headcount and status.</p>
                    <div class="desig-form-grid">
                        <div class="desig-field"><label>Department <b>*</b></label>
                            <select class="desig-select" name="department_id" data-desig-form-field="department_id" required>
                                <option value="">Select Department</option>
                                <?php foreach ($departmentOptions as $o): ?><option value="<?= (int)$o['id']; ?>"><?= esc($o['label']); ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="desig-field"><label>Reports-to Designation</label>
                            <select class="desig-select" name="reports_to_designation_id" data-desig-form-field="reports_to_designation_id">
                                <option value="">Top level / No parent designation</option>
                                <?php foreach ($designationOptions as $o): ?><option value="<?= (int)$o['id']; ?>"><?= esc($o['label']); ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="desig-field"><label>Approved Headcount <b>*</b></label><input class="desig-input" type="number" min="0" max="100000" name="approved_headcount" data-desig-form-field="approved_headcount" required value="0"></div>
                        <div class="desig-field"><label>Status</label><select class="desig-select" name="status" data-desig-form-field="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
                    </div>
                </section>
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
        <h3 class="desig-confirm-title" id="desigConfirmTitle">Deactivate Designation?</h3>
        <p class="desig-confirm-msg" data-desig-confirm-msg>This designation will be permanently removed. If employees are assigned to it, your backend may block this action.</p>
        <div class="desig-confirm-btns">
            <button type="button" class="desig-btn" data-desig-confirm-cancel>Cancel</button>
            <button type="button" class="desig-btn desig-btn-danger" data-desig-confirm-ok><i data-lucide="power"></i>Deactivate</button>
        </div>
    </div>
</div>

<!-- ── Toast ── -->
<div class="desig-toast" data-desig-toast></div>


<style>
.ems-desig-page{max-width:1440px;margin:0 auto}
.ems-desig-page .desig-shell{gap:14px}
.ems-desig-page .desig-card{border-radius:8px;overflow:hidden}
.ems-desig-page .desig-num-head,
.ems-desig-page .desig-num-cell{text-align:center}
.ems-desig-page .desig-title-cell{font-size:12px;font-weight:650;line-height:1.25}
.ems-desig-page .desig-code-cell,
.ems-desig-page .desig-cell-sub{margin-top:3px;font-size:10px;line-height:1.25;color:var(--g-muted)}
.ems-desig-page .desig-foot{background:var(--g-bg-soft)}
</style>

<!-- ── Records JSON ── -->
<script type="application/json" data-desig-records><?= $designationRecordsJson ?: '{}'; ?></script>

<script>
(function () {
    const root          = document.currentScript.closest('[data-ems-desig-page]');
    if (!root) return;
    const rows          = Array.from(root.querySelectorAll('[data-desig-row]'));
    const searchInput   = root.querySelector('[data-desig-filter="search"]');
    const deptFilter    = root.querySelector('[data-desig-filter="department"]');
    const statusFilter  = root.querySelector('[data-desig-filter="status"]');
    const emptyState    = root.querySelector('[data-desig-empty]');
    const footerInfo    = root.querySelector('[data-desig-footer-info]');
    const footCopy      = root.querySelector('[data-desig-foot-copy]');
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
        if (!confirmEl) { return window.confirm('Deactivate this designation?') ? Promise.resolve() : Promise.reject(); }
        pendingDeleteId = id;
        const msg = confirmEl.querySelector('[data-desig-confirm-msg]');
        if (msg) msg.textContent = 'Deactivate "' + (name || 'this designation') + '"? Existing employee and recruitment history will be preserved.';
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
    function openDesignation(id) {
        id = parseInt(id || '0', 10) || 0;
        if (id <= 0) return;
        if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.navigate === 'function') {
            window.HRMS_ADMIN.navigate('designation-details', { designation_id: id, department_id: null, employee_id: null });
            return;
        }
        const url = new URL(window.location.href);
        url.searchParams.set('designation_id', String(id));
        url.searchParams.delete('department_id');
        url.hash = 'designation-details';
        window.location.href = url.toString();
    }

    function refreshPage() {
        if (window.HRMS && typeof window.HRMS.loadPage === 'function') { window.HRMS.loadPage('designations'); return; }
        if (typeof window.loadHrmsPage === 'function') { window.loadHrmsPage('designations'); return; }
        window.location.reload();
    }

    function showToast(msg, err) {
        if (!toast) { alert(msg); return; }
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
        const st = statusFilter ? statusFilter.value : '';
        let count = 0;
        rows.forEach(r => {
            const show = (!q || normalize(r.dataset.search).includes(q))
                      && (!d || r.dataset.department === d)
                      && (!st || r.dataset.status === st);
            r.style.display = show ? '' : 'none';
            if (show) count++;
        });
        if (emptyState) emptyState.classList.toggle('is-visible', count === 0);
        if (footerInfo) footerInfo.textContent = count + ' designation' + (count === 1 ? '' : 's');
        if (footCopy) {
            footCopy.textContent = count
                ? 'Showing ' + count + ' of ' + rows.length + ' designations'
                : 'No designations found';
        }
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
        setField('approved_headcount',       isEdit ? rec.approved_headcount : '0');
        setField('status',                   isEdit ? String(rec.status || 'active').toLowerCase() : 'active');
        setField('description',              isEdit ? rec.description : '');
        const reportsTo = form.querySelector('[data-desig-form-field="reports_to_designation_id"]');
        if (reportsTo) Array.from(reportsTo.options).forEach(function(opt){ opt.disabled = !!(isEdit && String(opt.value) === String(rec.id)); });
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.documentElement.classList.add('has-desig-drawer');
        setTimeout(() => { const f = form.querySelector('input:not([type="hidden"])'); if (f) f.focus(); }, 80);
        if (window.lucide) lucide.createIcons({ attrs: { 'stroke-width': 2 } });
    }

    function closeModal() {
        if (!modal) return;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.documentElement.classList.remove('has-desig-drawer');
    }

    async function post(url, data) {
        const res = await fetch(url, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, body: data });
        const text = await res.text();
        let payload = null;
        try { payload = text ? JSON.parse(text) : null; } catch {}
        if (!res.ok || (payload && payload.success === false)) throw new Error((payload && payload.message) || text || 'Request failed.');
        return payload || { success: true, message: 'Saved.' };
    }

    [searchInput, deptFilter, statusFilter].forEach(f => {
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
                showToast((p && p.message) || 'Designation deactivated.', false);
                setTimeout(refreshPage, 650);
            } catch (err) { showToast(err.message || 'Deactivate failed.', true); }
            return;
        }

        /* Clicking backdrop of confirm closes it */
        if (e.target === confirmEl) { closeConfirm(); return; }

        const btn    = e.target.closest('[data-desig-action]');
        if (!btn) {
            const row = e.target.closest('[data-desig-row]');
            if (row && root.contains(row)) openDesignation(row.dataset.desigKey);
            return;
        }
        if (!root.contains(btn)) return;
        const action = btn.dataset.desigAction;
        const key    = btn.dataset.desigId;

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
        if (action === 'delete') {
            const rec = records[key];
            const id  = rec ? rec.id : parseInt(key, 10);
            if (!id || isNaN(id)) { showToast('No database ID for this designation.', true); return; }
            openConfirm(id, rec ? rec.title : key);
        }
    });

    root.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter' && e.key !== ' ') return;
        if (e.target.closest('[data-desig-action]')) return;
        const row = e.target.closest('[data-desig-row]');
        if (!row || !root.contains(row)) return;
        e.preventDefault();
        openDesignation(row.dataset.desigKey);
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
<link rel="stylesheet" href="<?= esc(base_url('HRMS_Assets/css/org-tables-v2.css')); ?>?v=<?= defined('FCPATH') ? (int) @filemtime(FCPATH . 'HRMS_Assets/css/org-tables-v2.css') : 20261214; ?>">
