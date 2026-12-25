<?php

/**
 * Employee Master V1 - Employee Movements
 *
 * Simple immediate movement workflow. No organogram, approval queue or fake
 * scheduling layer is introduced.
 *
 * PHP target: 7.4.33
 */

if (!function_exists('emv1_esc')) {
    function emv1_esc($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('emv1_label')) {
    function emv1_label($value, $fallback = 'Not set')
    {
        $value = trim((string) $value);
        return $value !== ''
            ? ucwords(str_replace(array('_', '-'), ' ', $value))
            : $fallback;
    }
}

if (!function_exists('emv1_date')) {
    function emv1_date($value, $fallback = 'Not recorded')
    {
        $value = trim((string) $value);
        if ($value === '') {
            return $fallback;
        }

        $time = strtotime($value);
        return $time ? date('M d, Y', $time) : $fallback;
    }
}

if (!function_exists('emv1_datetime')) {
    function emv1_datetime($value, $fallback = 'Not recorded')
    {
        $value = trim((string) $value);
        if ($value === '') {
            return $fallback;
        }

        $time = strtotime($value);
        return $time ? date('M d, Y · h:i A', $time) : $fallback;
    }
}

$employees = is_array($employees ?? null) ? $employees : array();
$branches = is_array($branches ?? null) ? $branches : array();
$departments = is_array($departments ?? null) ? $departments : array();
$designations = is_array($designations ?? null) ? $designations : array();
$positions = is_array($positions ?? null) ? $positions : array();
$history = is_array($history ?? null) ? $history : array();
$summary = is_array($summary ?? null) ? $summary : array();
$typeLabels = is_array($type_labels ?? null) ? $type_labels : array();
$capabilities = is_array($capabilities ?? null) ? $capabilities : array();
$canManage = !empty($can_manage_movements);

$applyUrl = trim((string) ($apply_url ?? ''));
if ($applyUrl === '') {
    $applyUrl = function_exists('site_url')
        ? site_url('hrms/admin/employees/movements/apply')
        : '/hrms/admin/employees/movements/apply';
}

$csrfName = function_exists('csrf_token') ? (string) csrf_token() : '';
$csrfHash = function_exists('csrf_hash') ? (string) csrf_hash() : '';
?>

<section
    class="erp-page employee-movements-v1"
    data-employee-movements-v1
    data-apply-url="<?= emv1_esc($applyUrl); ?>"
    data-csrf-name="<?= emv1_esc($csrfName); ?>"
    data-csrf-hash="<?= emv1_esc($csrfHash); ?>"
    data-can-manage="<?= $canManage ? '1' : '0'; ?>"
>
    <style>
        .employee-movements-v1 {
            --mv-surface: var(--ems-surface);
            --mv-surface-soft: var(--ems-surface-soft);
            --mv-control: var(--ems-control-bg);
            --mv-control-hover: var(--ems-control-hover-bg);
            --mv-text: var(--ems-text);
            --mv-text-deep: var(--ems-text-deep);
            --mv-muted: var(--ems-muted);
            --mv-border: var(--ems-border);
            --mv-border-card: var(--ems-border-card);
            --mv-border-control: var(--ems-border-control);
            --mv-primary: var(--ems-primary);
            --mv-primary-dark: var(--ems-primary-dark);
            --mv-primary-soft: var(--ems-primary-soft);
            --mv-success: var(--ems-green);
            --mv-warning: var(--ems-orange);
            --mv-danger: var(--ems-red);
            --mv-info: var(--ems-blue);
            --mv-shadow: var(--ems-shadow-card);
            --mv-shadow-focus: var(--ems-shadow-focus);
            width: 100%;
            max-width: 100%;
            min-width: 0;
            overflow-x: clip;
            color: var(--mv-text);
        }

        .employee-movements-v1 *,
        .employee-movements-v1 *::before,
        .employee-movements-v1 *::after {
            box-sizing: border-box;
        }

        .mv-shell {
            display: grid;
            gap: 14px;
            min-width: 0;
        }

        .mv-header,
        .mv-metric,
        .mv-card {
            border: 1px solid var(--mv-border-card);
            border-radius: 8px;
            background: var(--mv-surface);
            box-shadow: var(--mv-shadow);
        }

        .mv-header {
            padding: 17px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
        }

        .mv-heading {
            min-width: 0;
            display: flex;
            align-items: center;
            gap: 11px;
        }

        .mv-heading-icon {
            width: 38px;
            height: 38px;
            flex: 0 0 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--mv-border-card);
            border-radius: 8px;
            background: var(--mv-primary-soft);
            color: var(--mv-primary);
        }

        .mv-heading-icon svg {
            width: 18px;
            height: 18px;
        }

        .mv-heading h2 {
            margin: 0;
            color: var(--mv-text-deep);
            font-size: 21px;
            line-height: 1.2;
            font-weight: 600;
        }

        .mv-heading p {
            margin: 4px 0 0;
            color: var(--mv-muted);
            font-size: 12.5px;
            line-height: 1.45;
        }

        .mv-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .mv-btn {
            min-height: 36px;
            padding: 8px 11px;
            border: 1px solid var(--mv-border-control);
            border-radius: 6px;
            background: var(--mv-control);
            color: var(--mv-text);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            font: inherit;
            font-size: 12.5px;
            font-weight: 500;
            cursor: pointer;
        }

        .mv-btn:hover {
            border-color: var(--mv-primary);
            background: var(--mv-control-hover);
        }

        .mv-btn.is-primary {
            border-color: var(--mv-primary);
            background: var(--mv-primary);
            color: var(--ems-surface);
        }

        .mv-btn.is-primary:hover {
            border-color: var(--mv-primary-dark);
            background: var(--mv-primary-dark);
        }

        .mv-btn:focus-visible,
        .mv-input:focus-visible,
        .mv-select:focus-visible,
        .mv-textarea:focus-visible {
            outline: none;
            box-shadow: var(--mv-shadow-focus);
            border-color: var(--mv-primary);
        }

        .mv-btn svg {
            width: 15px;
            height: 15px;
        }

        .mv-metrics {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 9px;
        }

        .mv-metric {
            padding: 12px 13px;
        }

        .mv-metric span {
            display: block;
            color: var(--mv-muted);
            font-size: 11px;
            font-weight: 500;
        }

        .mv-metric strong {
            display: block;
            margin-top: 5px;
            color: var(--mv-text-deep);
            font-size: 20px;
            line-height: 1;
            font-weight: 600;
        }

        .mv-card {
            overflow: hidden;
        }

        .mv-card-head {
            padding: 13px 14px;
            border-bottom: 1px solid var(--mv-border);
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
        }

        .mv-card-head h3 {
            margin: 0;
            color: var(--mv-text-deep);
            font-size: 14px;
            font-weight: 600;
        }

        .mv-card-head p {
            margin: 3px 0 0;
            color: var(--mv-muted);
            font-size: 11.5px;
            line-height: 1.4;
        }

        .mv-filter-grid {
            padding: 12px 14px;
            border-bottom: 1px solid var(--mv-border);
            display: grid;
            grid-template-columns: minmax(0, 1.5fr) repeat(2, minmax(160px, .5fr));
            gap: 8px;
        }

        .mv-input,
        .mv-select,
        .mv-textarea {
            width: 100%;
            min-height: 36px;
            padding: 8px 9px;
            border: 1px solid var(--mv-border-control);
            border-radius: 6px;
            background: var(--mv-control);
            color: var(--mv-text);
            font: inherit;
            font-size: 12.5px;
        }

        .mv-textarea {
            min-height: 88px;
            resize: vertical;
        }

        .mv-table-wrap {
            width: 100%;
            max-height: 540px;
            overflow: auto;
            scrollbar-width: thin;
            scrollbar-color: var(--mv-border-control) var(--mv-surface-soft);
        }

        .mv-table {
            width: 100%;
            min-width: 960px;
            border-collapse: collapse;
        }

        .mv-table th,
        .mv-table td {
            padding: 10px 11px;
            border-bottom: 1px solid var(--mv-border);
            text-align: left;
            vertical-align: middle;
            font-size: 12px;
        }

        .mv-table th {
            position: sticky;
            top: 0;
            z-index: 2;
            background: var(--mv-surface-soft);
            color: var(--mv-muted);
            font-weight: 600;
            white-space: nowrap;
        }

        .mv-table tbody tr:hover {
            background: var(--mv-surface-soft);
        }

        .mv-person strong,
        .mv-main {
            display: block;
            color: var(--mv-text-deep);
            font-weight: 600;
        }

        .mv-person span,
        .mv-sub {
            display: block;
            margin-top: 2px;
            color: var(--mv-muted);
            font-size: 11px;
            line-height: 1.35;
        }

        .mv-chip {
            min-height: 23px;
            padding: 3px 7px;
            border: 1px solid var(--mv-border);
            border-radius: 5px;
            background: var(--mv-surface-soft);
            color: var(--mv-muted);
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 10.5px;
            font-weight: 500;
            white-space: nowrap;
        }

        .mv-chip.is-success {
            color: var(--mv-success);
            border-color: var(--ems-green-border);
            background: var(--ems-green-soft);
        }

        .mv-chip.is-info {
            color: var(--mv-info);
            border-color: var(--ems-blue-border);
            background: var(--ems-blue-soft);
        }

        .mv-empty {
            padding: 34px 16px;
            text-align: center;
            color: var(--mv-muted);
            font-size: 12px;
        }

        .mv-empty strong {
            display: block;
            margin-bottom: 4px;
            color: var(--mv-text-deep);
            font-weight: 600;
        }

        .mv-backdrop {
            position: fixed;
            inset: 0;
            z-index: 9997;
            background: var(--ems-overlay);
        }

        .mv-drawer {
            position: fixed;
            top: 0;
            right: 0;
            bottom: 0;
            z-index: 9998;
            width: min(570px, 100vw);
            display: grid;
            grid-template-rows: auto minmax(0, 1fr) auto;
            border-left: 1px solid var(--mv-border-card);
            background: var(--mv-surface);
            box-shadow: var(--ems-shadow-drawer);
        }

        .mv-backdrop[hidden],
        .mv-drawer[hidden] {
            display: none;
        }

        html.has-employee-movement-drawer {
            overflow: hidden;
        }

        .mv-drawer > form[data-mv-form] {
            min-height: 0;
            overflow: hidden;
            display: grid;
            grid-template-rows: minmax(0, 1fr) auto;
        }

        .mv-drawer-body {
            min-height: 0;
            overflow-y: auto;
            overscroll-behavior: contain;
        }

        .mv-drawer-head,
        .mv-drawer-foot {
            padding: 14px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            border-bottom: 1px solid var(--mv-border);
        }

        .mv-drawer-foot {
            justify-content: flex-end;
            border-top: 1px solid var(--mv-border);
            border-bottom: 0;
        }

        .mv-drawer-head h3 {
            margin: 0;
            color: var(--mv-text-deep);
            font-size: 17px;
            font-weight: 600;
        }

        .mv-drawer-head p {
            margin: 3px 0 0;
            color: var(--mv-muted);
            font-size: 11.5px;
        }

        .mv-drawer-body {
            padding: 15px 16px;
            overflow: auto;
            display: grid;
            align-content: start;
            gap: 12px;
            scrollbar-width: thin;
            scrollbar-color: var(--mv-border-control) var(--mv-surface-soft);
        }

        .mv-section {
            padding: 12px;
            border: 1px solid var(--mv-border);
            border-radius: 8px;
            background: var(--mv-surface);
        }

        .mv-section h4 {
            margin: 0 0 9px;
            color: var(--mv-text-deep);
            font-size: 12.5px;
            font-weight: 600;
        }

        .mv-form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 9px;
        }

        .mv-field {
            min-width: 0;
            display: grid;
            gap: 5px;
        }

        .mv-field.is-full {
            grid-column: 1 / -1;
        }

        .mv-field label {
            color: var(--mv-muted);
            font-size: 11.5px;
            font-weight: 500;
        }

        .mv-current {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 7px;
        }

        .mv-current-item {
            padding: 9px;
            border: 1px solid var(--mv-border);
            border-radius: 6px;
            background: var(--mv-surface-soft);
        }

        .mv-current-item span {
            display: block;
            color: var(--mv-muted);
            font-size: 10.5px;
        }

        .mv-current-item strong {
            display: block;
            margin-top: 3px;
            color: var(--mv-text-deep);
            font-size: 12px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .mv-target[hidden] {
            display: none;
        }

        .mv-note {
            padding: 9px 10px;
            border: 1px solid var(--mv-border);
            border-radius: 6px;
            background: var(--mv-surface-soft);
            color: var(--mv-muted);
            font-size: 11.5px;
            line-height: 1.45;
        }

        .mv-note.is-warning {
            color: var(--mv-warning);
            border-color: var(--ems-orange-border);
            background: var(--ems-orange-soft);
        }

        @media (max-width: 1000px) {
            .mv-metrics {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .mv-filter-grid {
                grid-template-columns: 1fr 1fr;
            }

            .mv-filter-grid .mv-input {
                grid-column: 1 / -1;
            }
        }

        @media (max-width: 720px) {
            .mv-header,
            .mv-card-head {
                flex-direction: column;
            }

            .mv-actions,
            .mv-actions .mv-btn {
                width: 100%;
            }

            .mv-form-grid,
            .mv-current,
            .mv-filter-grid {
                grid-template-columns: 1fr;
            }

            .mv-filter-grid .mv-input,
            .mv-field.is-full {
                grid-column: auto;
            }
        }

        @media (max-width: 480px) {
            .mv-metrics {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="mv-shell">
        <header class="mv-header">
            <div class="mv-heading">
                <span class="mv-heading-icon"><i data-lucide="arrow-right-left"></i></span>
                <div>
                    <h2>Employee Movements</h2>
                    <p>Apply internal employee changes with clear before/after history. Exit and onboarding stay separate.</p>
                </div>
            </div>

            <?php if ($canManage): ?>
                <div class="mv-actions">
                    <button type="button" class="mv-btn is-primary" data-mv-action="new">
                        <i data-lucide="plus"></i>
                        New Movement
                    </button>
                </div>
            <?php endif; ?>
        </header>

        <div class="mv-metrics">
            <article class="mv-metric"><span>Total Movements</span><strong><?= (int) ($summary['total'] ?? 0); ?></strong></article>
            <article class="mv-metric"><span>Transfers / Department</span><strong><?= (int) ($summary['transfers'] ?? 0); ?></strong></article>
            <article class="mv-metric"><span>Promotions / Position</span><strong><?= (int) ($summary['promotions'] ?? 0); ?></strong></article>
            <article class="mv-metric"><span>Manager Changes</span><strong><?= (int) ($summary['manager_changes'] ?? 0); ?></strong></article>
        </div>

        <article class="mv-card">
            <div class="mv-card-head">
                <div>
                    <h3>Movement History</h3>
                    <p>Exact before/after movement snapshots from the HRMS audit trail.</p>
                </div>
            </div>

            <div class="mv-filter-grid">
                <input class="mv-input" type="search" placeholder="Search employee, reason, from or to" data-mv-filter="search">
                <select class="mv-select" data-mv-filter="type">
                    <option value="">All movement types</option>
                    <?php foreach ($typeLabels as $value => $label): ?>
                        <option value="<?= emv1_esc($value); ?>"><?= emv1_esc($label); ?></option>
                    <?php endforeach; ?>
                </select>
                <select class="mv-select" data-mv-filter="employee">
                    <option value="">All employees</option>
                    <?php foreach ($employees as $employee): ?>
                        <option value="<?= (int) ($employee['id'] ?? 0); ?>">
                            <?= emv1_esc($employee['display_name'] ?? 'Employee'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mv-table-wrap">
                <table class="mv-table">
                    <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Movement</th>
                            <th>From</th>
                            <th>To</th>
                            <th>Effective</th>
                            <th>Reason</th>
                            <th>Changed By</th>
                        </tr>
                    </thead>
                    <tbody data-mv-history>
                        <?php foreach ($history as $row): ?>
                            <?php
                                $searchText = strtolower(
                                    (string) ($row['employee_name'] ?? '') . ' ' .
                                    (string) ($row['employee_code'] ?? '') . ' ' .
                                    (string) ($row['movement_label'] ?? '') . ' ' .
                                    (string) ($row['from_label'] ?? '') . ' ' .
                                    (string) ($row['to_label'] ?? '') . ' ' .
                                    (string) ($row['reason'] ?? '')
                                );
                            ?>
                            <tr
                                data-mv-history-row
                                data-search="<?= emv1_esc($searchText); ?>"
                                data-type="<?= emv1_esc($row['movement_type'] ?? ''); ?>"
                                data-employee="<?= (int) ($row['employee_id'] ?? 0); ?>"
                            >
                                <td>
                                    <div class="mv-person">
                                        <strong><?= emv1_esc($row['employee_name'] ?? 'Employee'); ?></strong>
                                        <span><?= emv1_esc($row['employee_code'] ?? ''); ?></span>
                                    </div>
                                </td>
                                <td><span class="mv-chip is-info"><?= emv1_esc($row['movement_label'] ?? 'Movement'); ?></span></td>
                                <td><?= emv1_esc($row['from_label'] ?? 'Not assigned'); ?></td>
                                <td><?= emv1_esc($row['to_label'] ?? 'Not assigned'); ?></td>
                                <td><?= emv1_esc(emv1_date($row['effective_date'] ?? '')); ?></td>
                                <td>
                                    <span class="mv-main"><?= emv1_esc($row['reason'] ?? 'No reason'); ?></span>
                                    <span class="mv-sub"><?= emv1_esc(emv1_datetime($row['created_at'] ?? '')); ?></span>
                                </td>
                                <td><?= emv1_esc($row['actor_name'] ?? 'HRMS user'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="mv-empty" data-mv-empty <?= empty($history) ? '' : 'hidden'; ?>>
                    <strong>No movement history yet</strong>
                    The first completed movement will appear here.
                </div>
            </div>
        </article>
    </div>

    <?php if ($canManage): ?>
        <div class="mv-backdrop" data-mv-backdrop hidden></div>

        <aside class="mv-drawer" data-mv-drawer hidden aria-label="New employee movement">
            <div class="mv-drawer-head">
                <div>
                    <h3>New Employee Movement</h3>
                    <p>Choose the employee, movement type and target. Changes apply immediately in V1.</p>
                </div>
                <button type="button" class="mv-btn" data-mv-action="close"><i data-lucide="x"></i></button>
            </div>

            <form data-mv-form>
                <div class="mv-drawer-body">
                    <section class="mv-section">
                        <h4>Employee & Movement</h4>
                        <div class="mv-form-grid">
                            <div class="mv-field is-full">
                                <label>Employee</label>
                                <select class="mv-select" name="employee_id" required data-mv-employee>
                                    <option value="">Select employee</option>
                                    <?php foreach ($employees as $employee): ?>
                                        <?php if (strtolower((string) ($employee['status'] ?? '')) !== 'active') continue; ?>
                                        <option
                                            value="<?= (int) ($employee['id'] ?? 0); ?>"
                                            data-branch="<?= \App\Services\HRMS\FactorOrganizationKey::id($employee['branch_id'] ?? ''); ?>"
                                            data-branch-name="<?= emv1_esc($employee['branch_name'] ?? ''); ?>"
                                            data-department="<?= (int) ($employee['department_id'] ?? 0); ?>"
                                            data-department-name="<?= emv1_esc($employee['department_name'] ?? ''); ?>"
                                            data-designation="<?= (int) ($employee['designation_id'] ?? 0); ?>"
                                            data-designation-name="<?= emv1_esc($employee['designation_name'] ?? ''); ?>"
                                            data-position="<?= (int) ($employee['position_id'] ?? 0); ?>"
                                            data-position-name="<?= emv1_esc($employee['position_name'] ?? ''); ?>"
                                            data-manager="<?= (int) ($employee['manager_user_id'] ?? 0); ?>"
                                            data-manager-name="<?= emv1_esc($employee['manager_name'] ?? ''); ?>"
                                        >
                                            <?= emv1_esc($employee['display_name'] ?? 'Employee'); ?>
                                            <?= !empty($employee['employee_code']) ? ' · ' . emv1_esc($employee['employee_code']) : ''; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mv-field is-full">
                                <label>Movement Type</label>
                                <select class="mv-select" name="movement_type" required data-mv-type>
                                    <option value="">Select movement</option>
                                    <option value="transfer">Transfer</option>
                                    <option value="promotion">Promotion</option>
                                    <option value="department_change">Department Change</option>
                                    <option
                                        value="position_designation_change"
                                        <?= empty($capabilities['position_change']) ? 'disabled' : ''; ?>
                                    >Position / Designation Change<?= empty($capabilities['position_change']) ? ' — unavailable' : ''; ?></option>
                                    <option
                                        value="manager_change"
                                        <?= empty($capabilities['manager_change']) ? 'disabled' : ''; ?>
                                    >Reporting Manager Change<?= empty($capabilities['manager_change']) ? ' — unavailable' : ''; ?></option>
                                </select>
                            </div>
                        </div>
                    </section>

                    <section class="mv-section">
                        <h4>Current Assignment</h4>
                        <div class="mv-current">
                            <div class="mv-current-item"><span>Branch</span><strong data-mv-current="branch">Select employee</strong></div>
                            <div class="mv-current-item"><span>Department</span><strong data-mv-current="department">Select employee</strong></div>
                            <div class="mv-current-item"><span>Designation</span><strong data-mv-current="designation">Select employee</strong></div>
                            <div class="mv-current-item"><span>Position</span><strong data-mv-current="position">Select employee</strong></div>
                            <div class="mv-current-item"><span>Reporting Manager</span><strong data-mv-current="manager">Select employee</strong></div>
                            <div class="mv-current-item"><span>Effective Date</span><strong><?= emv1_esc(date('M d, Y')); ?></strong></div>
                        </div>
                    </section>

                    <section class="mv-section">
                        <h4>Target</h4>

                        <div class="mv-target" data-mv-target="transfer" hidden>
                            <div class="mv-form-grid">
                                <div class="mv-field">
                                    <label>Target Branch</label>
                                    <select class="mv-select" name="branch_id" data-mv-target-field="branch">
                                        <option value="">Select branch</option>
                                        <?php foreach ($branches as $branch): ?>
                                            <?php if (($branch['status'] ?? '') !== 'active') continue; ?>
                                            <option value="<?= emv1_esc(\App\Services\HRMS\Authorization\FactorBranchId::normalize($branch['id'] ?? '')); ?>"><?= emv1_esc($branch['branch_name'] ?? 'Branch'); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mv-field">
                                    <label>Target Department</label>
                                    <select class="mv-select" name="transfer_department_id" data-mv-target-field="transfer-department">
                                        <option value="">Select department</option>
                                        <?php foreach ($departments as $department): ?>
                                            <?php if (($department['status'] ?? '') !== 'active') continue; ?>
                                            <option
                                                value="<?= (int) ($department['id'] ?? 0); ?>"
                                                data-branch="<?= \App\Services\HRMS\FactorOrganizationKey::id($department['branch_id'] ?? ''); ?>"
                                            ><?= emv1_esc($department['department_name'] ?? 'Department'); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mv-field is-full">
                                    <label>Target Designation</label>
                                    <select class="mv-select" name="transfer_designation_id" data-mv-target-field="transfer-designation">
                                        <option value="">Select designation</option>
                                        <?php foreach ($designations as $designation): ?>
                                            <?php if (($designation['status'] ?? '') !== 'active') continue; ?>
                                            <option
                                                value="<?= (int) ($designation['id'] ?? 0); ?>"
                                                data-department="<?= (int) ($designation['department_id'] ?? 0); ?>"
                                            ><?= emv1_esc($designation['designation_name'] ?? 'Designation'); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="mv-target" data-mv-target="promotion" hidden>
                            <div class="mv-field">
                                <label>New Designation</label>
                                <select class="mv-select" name="promotion_designation_id" data-mv-target-field="promotion-designation">
                                    <option value="">Select designation</option>
                                    <?php foreach ($designations as $designation): ?>
                                        <?php if (($designation['status'] ?? '') !== 'active') continue; ?>
                                        <option value="<?= (int) ($designation['id'] ?? 0); ?>">
                                            <?= emv1_esc($designation['designation_name'] ?? 'Designation'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="mv-target" data-mv-target="department_change" hidden>
                            <div class="mv-form-grid">
                                <div class="mv-field">
                                    <label>New Department</label>
                                    <select class="mv-select" name="department_change_department_id" data-mv-target-field="department-change-department">
                                        <option value="">Select department</option>
                                        <?php foreach ($departments as $department): ?>
                                            <?php if (($department['status'] ?? '') !== 'active') continue; ?>
                                            <option value="<?= (int) ($department['id'] ?? 0); ?>"><?= emv1_esc($department['department_name'] ?? 'Department'); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mv-field">
                                    <label>Designation in Department</label>
                                    <select class="mv-select" name="department_change_designation_id" data-mv-target-field="department-change-designation">
                                        <option value="">Select designation</option>
                                        <?php foreach ($designations as $designation): ?>
                                            <?php if (($designation['status'] ?? '') !== 'active') continue; ?>
                                            <option
                                                value="<?= (int) ($designation['id'] ?? 0); ?>"
                                                data-department="<?= (int) ($designation['department_id'] ?? 0); ?>"
                                            ><?= emv1_esc($designation['designation_name'] ?? 'Designation'); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="mv-target" data-mv-target="position_designation_change" hidden>
                            <div class="mv-field">
                                <label>Target Position</label>
                                <select class="mv-select" name="position_id" data-mv-target-field="position">
                                    <option value="">Select position</option>
                                    <?php foreach ($positions as $position): ?>
                                        <?php
                                            $vacancy = (int) ($position['vacancy_count'] ?? 0);
                                            $disabled = $vacancy <= 0;
                                        ?>
                                        <option
                                            value="<?= (int) ($position['id'] ?? 0); ?>"
                                            <?= $disabled ? 'disabled' : ''; ?>
                                        >
                                            <?= emv1_esc($position['position_name'] ?? 'Position'); ?>
                                            · <?= emv1_esc($position['department_name'] ?? 'No department'); ?>
                                            · <?= $vacancy; ?> available
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="mv-note">Only positions with a vacant approved seat can receive a movement.</div>
                            </div>
                        </div>

                        <div class="mv-target" data-mv-target="manager_change" hidden>
                            <div class="mv-field">
                                <label>New Reporting Manager</label>
                                <select class="mv-select" name="manager_user_id" data-mv-target-field="manager">
                                    <option value="">Select manager</option>
                                    <?php foreach ($employees as $employee): ?>
                                        <?php if (strtolower((string) ($employee['status'] ?? '')) !== 'active') continue; ?>
                                        <option value="<?= (int) ($employee['id'] ?? 0); ?>">
                                            <?= emv1_esc($employee['display_name'] ?? 'Employee'); ?>
                                            <?= !empty($employee['designation_name']) ? ' · ' . emv1_esc($employee['designation_name']) : ''; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="mv-note" data-mv-no-target>
                            Select a movement type to choose the target assignment.
                        </div>
                    </section>

                    <section class="mv-section">
                        <h4>Reason</h4>
                        <div class="mv-form-grid">
                            <div class="mv-field">
                                <label>Effective Date</label>
                                <input class="mv-input" type="date" name="effective_date" value="<?= emv1_esc(date('Y-m-d')); ?>" readonly>
                            </div>

                            <div class="mv-field is-full">
                                <label>Reason / Note</label>
                                <textarea class="mv-textarea" name="reason" required maxlength="1500" placeholder="Why is this movement being made?"></textarea>
                            </div>
                        </div>
                    </section>

                    <div class="mv-note is-warning">
                        Employee Master V1 applies movements immediately. Future-dated scheduling and Exit actions are intentionally not handled here.
                    </div>
                </div>

                <div class="mv-drawer-foot">
                    <button type="button" class="mv-btn" data-mv-action="close">Cancel</button>
                    <button type="submit" class="mv-btn is-primary" data-mv-save>
                        <i data-lucide="check"></i>
                        Apply Movement
                    </button>
                </div>
            </form>
        </aside>
    <?php endif; ?>

    <script>
        (function () {
            "use strict";

            var root = document.querySelector("[data-employee-movements-v1]");
            if (!root || root.dataset.bound === "1") return;
            root.dataset.bound = "1";

            var historyRows = Array.prototype.slice.call(root.querySelectorAll("[data-mv-history-row]"));
            var historyEmpty = root.querySelector("[data-mv-empty]");
            var searchFilter = root.querySelector('[data-mv-filter="search"]');
            var typeFilter = root.querySelector('[data-mv-filter="type"]');
            var employeeFilter = root.querySelector('[data-mv-filter="employee"]');

            var drawer = root.querySelector("[data-mv-drawer]");
            var backdrop = root.querySelector("[data-mv-backdrop]");
            var form = root.querySelector("[data-mv-form]");
            var employeeSelect = root.querySelector("[data-mv-employee]");
            var typeSelect = root.querySelector("[data-mv-type]");
            var saveButton = root.querySelector("[data-mv-save]");
            var noTarget = root.querySelector("[data-mv-no-target]");

            function refreshIcons() {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.refreshIcons === "function") {
                    window.HRMS_ADMIN.refreshIcons();
                } else if (window.lucide && typeof window.lucide.createIcons === "function") {
                    window.lucide.createIcons();
                }
            }

            function toast(message, type) {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === "function") {
                    window.HRMS_ADMIN.showToast(message, type || "info");
                } else if (window.console) {
                    console.log(message);
                }
            }

            function appendAuth(url) {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.appendAuthQuery === "function") {
                    return window.HRMS_ADMIN.appendAuthQuery(url);
                }
                return url;
            }

            function normalize(value) {
                return String(value == null ? "" : value).toLowerCase().trim();
            }

            function applyHistoryFilters() {
                var q = normalize(searchFilter ? searchFilter.value : "");
                var type = typeFilter ? typeFilter.value : "";
                var employee = employeeFilter ? employeeFilter.value : "";
                var visible = 0;

                historyRows.forEach(function (row) {
                    var matches =
                        (!q || normalize(row.getAttribute("data-search")).indexOf(q) !== -1) &&
                        (!type || row.getAttribute("data-type") === type) &&
                        (!employee || row.getAttribute("data-employee") === employee);

                    row.hidden = !matches;
                    if (matches) visible++;
                });

                if (historyEmpty) {
                    historyEmpty.hidden = visible !== 0;
                }
            }

            [searchFilter, typeFilter, employeeFilter].forEach(function (field) {
                if (!field) return;
                field.addEventListener(field === searchFilter ? "input" : "change", applyHistoryFilters);
            });

            function openDrawer() {
                if (!drawer || !backdrop || !form) return;
                form.reset();

                var dateField = form.elements.effective_date;
                if (dateField) {
                    var now = new Date();
                    var local = new Date(now.getTime() - now.getTimezoneOffset() * 60000);
                    dateField.value = local.toISOString().slice(0, 10);
                }

                drawer.hidden = false;
                backdrop.hidden = false;
                document.documentElement.classList.add("has-employee-movement-drawer");
                renderCurrent();
                renderTarget();
                refreshIcons();
            }

            function closeDrawer() {
                if (drawer) drawer.hidden = true;
                if (backdrop) backdrop.hidden = true;
                document.documentElement.classList.remove("has-employee-movement-drawer");
            }

            function selectedEmployeeOption() {
                if (!employeeSelect || employeeSelect.selectedIndex < 0) return null;
                return employeeSelect.options[employeeSelect.selectedIndex] || null;
            }

            function currentValue(key, fallback) {
                var option = selectedEmployeeOption();
                if (!option || !option.value) return fallback || "Select employee";
                return option.getAttribute("data-" + key) || fallback || "Not assigned";
            }

            function renderCurrent() {
                var values = {
                    branch: currentValue("branch-name", "Not assigned"),
                    department: currentValue("department-name", "Not assigned"),
                    designation: currentValue("designation-name", "Not assigned"),
                    position: currentValue("position-name", "Not assigned"),
                    manager: currentValue("manager-name", "Not assigned")
                };

                Object.keys(values).forEach(function (key) {
                    var target = root.querySelector('[data-mv-current="' + key + '"]');
                    if (target) target.textContent = values[key];
                });

                filterManagers();
            }

            function renderTarget() {
                var type = typeSelect ? typeSelect.value : "";

                root.querySelectorAll("[data-mv-target]").forEach(function (section) {
                    section.hidden = section.getAttribute("data-mv-target") !== type;
                });

                if (noTarget) noTarget.hidden = !!type;

                root.querySelectorAll("[data-mv-target-field]").forEach(function (field) {
                    field.required = false;
                });

                var requiredMap = {
                    transfer: ["branch", "transfer-department", "transfer-designation"],
                    promotion: ["promotion-designation"],
                    department_change: ["department-change-department", "department-change-designation"],
                    position_designation_change: ["position"],
                    manager_change: ["manager"]
                };

                (requiredMap[type] || []).forEach(function (key) {
                    var field = root.querySelector('[data-mv-target-field="' + key + '"]');
                    if (field) field.required = true;
                });

                if (type === "transfer") filterTransferDepartments();
                if (type === "department_change") filterDepartmentDesignations();
                filterManagers();
            }

            function filterTransferDepartments() {
                var branch = root.querySelector('[data-mv-target-field="branch"]');
                var department = root.querySelector('[data-mv-target-field="transfer-department"]');
                if (!branch || !department) return;

                var branchId = branch.value;

                Array.prototype.forEach.call(department.options, function (option, index) {
                    if (index === 0) return;
                    var owner = option.getAttribute("data-branch") || "";
                    option.hidden = !!branchId && !!owner && owner !== branchId;
                });

                if (department.selectedOptions.length && department.selectedOptions[0].hidden) {
                    department.value = "";
                }

                filterTransferDesignations();
            }

            function filterTransferDesignations() {
                var department = root.querySelector('[data-mv-target-field="transfer-department"]');
                var designation = root.querySelector('[data-mv-target-field="transfer-designation"]');
                if (!department || !designation) return;

                var departmentId = department.value;

                Array.prototype.forEach.call(designation.options, function (option, index) {
                    if (index === 0) return;
                    option.hidden = !!departmentId && option.getAttribute("data-department") !== departmentId;
                });

                if (designation.selectedOptions.length && designation.selectedOptions[0].hidden) {
                    designation.value = "";
                }
            }

            function filterDepartmentDesignations() {
                var department = root.querySelector('[data-mv-target-field="department-change-department"]');
                var designation = root.querySelector('[data-mv-target-field="department-change-designation"]');
                if (!department || !designation) return;

                var departmentId = department.value;

                Array.prototype.forEach.call(designation.options, function (option, index) {
                    if (index === 0) return;
                    option.hidden = !!departmentId && option.getAttribute("data-department") !== departmentId;
                });

                if (designation.selectedOptions.length && designation.selectedOptions[0].hidden) {
                    designation.value = "";
                }
            }

            function filterManagers() {
                var manager = root.querySelector('[data-mv-target-field="manager"]');
                if (!manager || !employeeSelect) return;

                var employeeId = employeeSelect.value;

                Array.prototype.forEach.call(manager.options, function (option, index) {
                    if (index === 0) return;
                    option.disabled = !!employeeId && option.value === employeeId;
                });

                if (manager.selectedOptions.length && manager.selectedOptions[0].disabled) {
                    manager.value = "";
                }
            }

            function buildPayload() {
                var data = new FormData(form);
                var type = data.get("movement_type") || "";

                data.delete("transfer_department_id");
                data.delete("transfer_designation_id");
                data.delete("promotion_designation_id");
                data.delete("department_change_department_id");
                data.delete("department_change_designation_id");

                if (type === "transfer") {
                    data.set(
                        "department_id",
                        root.querySelector('[data-mv-target-field="transfer-department"]').value
                    );
                    data.set(
                        "designation_id",
                        root.querySelector('[data-mv-target-field="transfer-designation"]').value
                    );
                } else if (type === "promotion") {
                    data.set(
                        "designation_id",
                        root.querySelector('[data-mv-target-field="promotion-designation"]').value
                    );
                } else if (type === "department_change") {
                    data.set(
                        "department_id",
                        root.querySelector('[data-mv-target-field="department-change-department"]').value
                    );
                    data.set(
                        "designation_id",
                        root.querySelector('[data-mv-target-field="department-change-designation"]').value
                    );
                }

                var csrfName = root.getAttribute("data-csrf-name") || "";
                var csrfHash = root.getAttribute("data-csrf-hash") || "";
                if (csrfName && csrfHash && !data.has(csrfName)) {
                    data.append(csrfName, csrfHash);
                }

                return data;
            }

            function parseResponse(response) {
                return response.text().then(function (text) {
                    var json = null;

                    try {
                        json = text ? JSON.parse(text) : {};
                    } catch (e) {
                        json = null;
                    }

                    if (!response.ok || !json || json.success === false) {
                        throw new Error(
                            json && json.message
                                ? json.message
                                : "Request failed with status " + response.status
                        );
                    }

                    return json;
                });
            }

            function reloadWorkspace() {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === "function") {
                    window.HRMS_ADMIN.renderCurrentRoute();
                } else {
                    window.location.reload();
                }
            }

            root.addEventListener("click", function (event) {
                var button = event.target.closest("[data-mv-action]");
                if (!button) return;

                var action = button.getAttribute("data-mv-action");

                if (action === "new") {
                    openDrawer();
                } else if (action === "close") {
                    closeDrawer();
                }
            });

            if (backdrop) backdrop.addEventListener("click", closeDrawer);

            if (employeeSelect) {
                employeeSelect.addEventListener("change", renderCurrent);
            }

            if (typeSelect) {
                typeSelect.addEventListener("change", renderTarget);
            }

            var transferBranch = root.querySelector('[data-mv-target-field="branch"]');
            var transferDepartment = root.querySelector('[data-mv-target-field="transfer-department"]');
            var departmentChange = root.querySelector('[data-mv-target-field="department-change-department"]');

            if (transferBranch) transferBranch.addEventListener("change", filterTransferDepartments);
            if (transferDepartment) transferDepartment.addEventListener("change", filterTransferDesignations);
            if (departmentChange) departmentChange.addEventListener("change", filterDepartmentDesignations);

            if (form) {
                form.addEventListener("submit", function (event) {
                    event.preventDefault();

                    if (!form.checkValidity()) {
                        form.reportValidity();
                        return;
                    }

                    if (saveButton) saveButton.disabled = true;

                    fetch(appendAuth(root.getAttribute("data-apply-url")), {
                        method: "POST",
                        credentials: "same-origin",
                        headers: {
                            "X-Requested-With": "XMLHttpRequest",
                            "Accept": "application/json"
                        },
                        body: buildPayload()
                    })
                        .then(parseResponse)
                        .then(function (json) {
                            toast(json.message || "Employee movement applied.", "success");
                            closeDrawer();
                            reloadWorkspace();
                        })
                        .catch(function (error) {
                            if (saveButton) saveButton.disabled = false;
                            toast(error && error.message ? error.message : "Unable to apply movement.", "error");
                        });
                });
            }

            document.addEventListener("keydown", function (event) {
                if (event.key === "Escape" && drawer && !drawer.hidden) {
                    closeDrawer();
                }
            });

            applyHistoryFilters();
            refreshIcons();
        })();
    </script>
</section>
