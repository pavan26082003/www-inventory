<?php

/**
 * Employee Master V1 - Setup
 *
 * Tabs:
 * - Departments
 * - Designations
 * - Positions & Headcount
 * - Employment Types
 * - Employee Statuses
 *
 * PHP target: 7.4.33
 */

if (!function_exists('es1_esc')) {
    function es1_esc($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('es1_label')) {
    function es1_label($value, $fallback = 'Not set')
    {
        $value = trim((string) $value);
        if ($value === '') {
            return $fallback;
        }
        return ucwords(str_replace(array('_', '-'), ' ', $value));
    }
}

$branches = is_array($branches ?? null) ? $branches : array();
$departments = is_array($departments ?? null) ? $departments : array();
$designations = is_array($designations ?? null) ? $designations : array();
$positions = is_array($positions ?? null) ? $positions : array();
$capacity = is_array($capacity ?? null) ? $capacity : array();
$organizationUnits = is_array($organization_units ?? null) ? $organization_units : array();
$attendanceProfiles = is_array($attendance_profiles ?? null) ? $attendance_profiles : array();
$employees = is_array($employees ?? null) ? $employees : array();
$summary = is_array($summary ?? null) ? $summary : array();
$employmentTypes = is_array($employment_types ?? null) ? $employment_types : array();
$employeeStatuses = is_array($employee_statuses ?? null) ? $employee_statuses : array();
$permissions = is_array($setup_permissions ?? null) ? $setup_permissions : array();
$urls = is_array($urls ?? null) ? $urls : array();
$configurationWarnings = is_array($configuration_warnings ?? null) ? $configuration_warnings : array();

$canManageDepartments = !empty($permissions['can_manage_departments']);
$canManageDesignations = !empty($permissions['can_manage_designations']);
$canManageWorkforce = !empty($permissions['can_manage_workforce']);
$canManageOrganization = !empty($permissions['can_manage_organization']);
$canManageAttendanceProfiles = !empty($permissions['can_manage_attendance_profiles']);

$csrfName = function_exists('csrf_token') ? (string) csrf_token() : '';
$csrfHash = function_exists('csrf_hash') ? (string) csrf_hash() : '';
?>

<section
    class="erp-page employee-setup-v1"
    data-employee-setup-v1
    data-department-store="<?= es1_esc($urls['department_store'] ?? ''); ?>"
    data-department-update-base="<?= es1_esc($urls['department_update_base'] ?? ''); ?>"
    data-designation-store="<?= es1_esc($urls['designation_store'] ?? ''); ?>"
    data-designation-update-base="<?= es1_esc($urls['designation_update_base'] ?? ''); ?>"
    data-headcount-save="<?= es1_esc($urls['headcount_save'] ?? ''); ?>"
    data-org-store="<?= es1_esc($urls['organization_store'] ?? ''); ?>"
    data-org-update-base="<?= es1_esc($urls['organization_update_base'] ?? ''); ?>"
    data-org-move-base="<?= es1_esc($urls['organization_move_base'] ?? ''); ?>"
    data-attendance-profile-store="<?= es1_esc($urls['attendance_profile_store'] ?? ''); ?>"
    data-csrf-name="<?= es1_esc($csrfName); ?>"
    data-csrf-hash="<?= es1_esc($csrfHash); ?>"
>
    <style>
        .employee-setup-v1 {
            --es-surface: var(--ems-surface);
            --es-surface-soft: var(--ems-surface-soft);
            --es-control: var(--ems-control-bg);
            --es-control-hover: var(--ems-control-hover-bg);
            --es-text: var(--ems-text);
            --es-text-deep: var(--ems-text-deep);
            --es-muted: var(--ems-muted);
            --es-border: var(--ems-border);
            --es-border-card: var(--ems-border-card);
            --es-border-control: var(--ems-border-control);
            --es-primary: var(--ems-primary);
            --es-primary-dark: var(--ems-primary-dark);
            --es-primary-soft: var(--ems-primary-soft);
            --es-success: var(--ems-green);
            --es-warning: var(--ems-orange);
            --es-danger: var(--ems-red);
            --es-info: var(--ems-blue);
            --es-shadow: var(--ems-shadow-card);
            --es-shadow-focus: var(--ems-shadow-focus);
            width: 100%;
            max-width: 100%;
            min-width: 0;
            overflow-x: clip;
            color: var(--es-text);
        }

        .employee-setup-v1 *,
        .employee-setup-v1 *::before,
        .employee-setup-v1 *::after {
            box-sizing: border-box;
        }

        .es-shell {
            display: grid;
            gap: 14px;
            min-width: 0;
        }

        .es-header,
        .es-panel,
        .es-metric {
            border: 1px solid var(--es-border-card);
            border-radius: 8px;
            background: var(--es-surface);
            box-shadow: var(--es-shadow);
        }

        .es-header {
            padding: 17px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
        }

        .es-title {
            display: flex;
            align-items: center;
            gap: 11px;
            min-width: 0;
        }

        .es-title-icon {
            width: 38px;
            height: 38px;
            flex: 0 0 38px;
            border-radius: 8px;
            border: 1px solid var(--es-border-card);
            background: var(--es-primary-soft);
            color: var(--es-primary);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .es-title-icon svg {
            width: 18px;
            height: 18px;
        }

        .es-title h2 {
            margin: 0;
            color: var(--es-text-deep);
            font-size: 21px;
            font-weight: 600;
        }

        .es-title p {
            margin: 4px 0 0;
            color: var(--es-muted);
            font-size: 12.5px;
            line-height: 1.45;
        }

        .es-metrics {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 9px;
        }

        .es-metric {
            padding: 12px 13px;
        }

        .es-metric span {
            display: block;
            color: var(--es-muted);
            font-size: 11px;
            font-weight: 500;
        }

        .es-metric strong {
            display: block;
            margin-top: 5px;
            color: var(--es-text-deep);
            font-size: 20px;
            line-height: 1;
            font-weight: 600;
        }

        .es-tabs {
            display: flex;
            gap: 3px;
            border-bottom: 1px solid var(--es-border);
            overflow-x: auto;
            scrollbar-width: thin;
            scrollbar-color: var(--es-border-control) var(--es-surface);
        }

        .es-tab {
            min-height: 40px;
            flex: 0 0 auto;
            padding: 8px 12px;
            border: 0;
            border-bottom: 2px solid transparent;
            background: transparent;
            color: var(--es-muted);
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font: inherit;
            font-size: 12.5px;
            font-weight: 500;
            cursor: pointer;
        }

        .es-tab:hover {
            background: var(--es-surface-soft);
            color: var(--es-text-deep);
        }

        .es-tab.is-active {
            color: var(--es-primary);
            border-bottom-color: var(--es-primary);
        }

        .es-tab svg,
        .es-btn svg {
            width: 15px;
            height: 15px;
        }

        .es-panel {
            overflow: hidden;
        }

        .es-panel-body {
            padding: 14px;
        }

        .es-tab-panel[hidden] {
            display: none;
        }

        .es-section-head {
            margin-bottom: 11px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }

        .es-section-head h3 {
            margin: 0;
            color: var(--es-text-deep);
            font-size: 14px;
            font-weight: 600;
        }

        .es-section-head p {
            margin: 3px 0 0;
            color: var(--es-muted);
            font-size: 11.5px;
            line-height: 1.4;
        }

        .es-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .es-btn {
            min-height: 34px;
            padding: 7px 10px;
            border: 1px solid var(--es-border-control);
            border-radius: 6px;
            background: var(--es-control);
            color: var(--es-text);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            font: inherit;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
        }

        .es-btn:hover {
            border-color: var(--es-primary);
            background: var(--es-control-hover);
        }

        .es-btn.is-primary {
            background: var(--es-primary);
            border-color: var(--es-primary);
            color: var(--ems-surface);
        }

        .es-btn.is-primary:hover {
            background: var(--es-primary-dark);
        }

        .es-btn:focus-visible,
        .es-input:focus-visible,
        .es-select:focus-visible,
        .es-tab:focus-visible {
            outline: none;
            box-shadow: var(--es-shadow-focus);
        }

        .es-table-wrap {
            width: 100%;
            max-height: 520px;
            overflow: auto;
            border: 1px solid var(--es-border);
            border-radius: 8px;
            scrollbar-width: thin;
            scrollbar-color: var(--es-border-control) var(--es-surface-soft);
        }

        .es-table {
            width: 100%;
            min-width: 780px;
            border-collapse: collapse;
        }

        .es-table th,
        .es-table td {
            padding: 10px 11px;
            border-bottom: 1px solid var(--es-border);
            text-align: left;
            vertical-align: middle;
            font-size: 12px;
        }

        .es-table th {
            position: sticky;
            top: 0;
            z-index: 2;
            background: var(--es-surface-soft);
            color: var(--es-muted);
            font-weight: 600;
            white-space: nowrap;
        }

        .es-table tbody tr:hover {
            background: var(--es-surface-soft);
        }

        .es-main {
            color: var(--es-text-deep);
            font-weight: 600;
        }

        .es-sub {
            margin-top: 2px;
            color: var(--es-muted);
            font-size: 11px;
        }

        .es-chip {
            display: inline-flex;
            align-items: center;
            min-height: 23px;
            padding: 3px 7px;
            border: 1px solid var(--es-border);
            border-radius: 5px;
            background: var(--es-surface-soft);
            color: var(--es-muted);
            font-size: 10.5px;
            font-weight: 500;
            white-space: nowrap;
        }

        .es-chip.is-success {
            color: var(--es-success);
            background: var(--ems-green-soft);
            border-color: var(--ems-green-border);
        }

        .es-chip.is-warning {
            color: var(--es-warning);
            background: var(--ems-orange-soft);
            border-color: var(--ems-orange-border);
        }

        .es-chip.is-info {
            color: var(--es-info);
            background: var(--ems-blue-soft);
            border-color: var(--ems-blue-border);
        }

        .es-capacity-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 8px;
            margin-bottom: 12px;
        }

        .es-capacity-card {
            padding: 10px 11px;
            border: 1px solid var(--es-border);
            border-radius: 8px;
            background: var(--es-surface-soft);
        }

        .es-capacity-card span {
            display: block;
            color: var(--es-muted);
            font-size: 10.5px;
        }

        .es-capacity-card strong {
            display: block;
            margin-top: 4px;
            color: var(--es-text-deep);
            font-size: 14px;
            font-weight: 600;
        }

        .es-divider {
            margin: 14px 0;
            border: 0;
            border-top: 1px solid var(--es-border);
        }

        .es-reference-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 9px;
        }

        .es-reference {
            padding: 12px;
            border: 1px solid var(--es-border);
            border-radius: 8px;
            background: var(--es-surface);
        }

        .es-reference strong {
            display: block;
            color: var(--es-text-deep);
            font-size: 12.5px;
            font-weight: 600;
        }

        .es-reference p {
            margin: 4px 0 0;
            color: var(--es-muted);
            font-size: 11.5px;
            line-height: 1.45;
        }

        .es-empty {
            padding: 28px 14px;
            color: var(--es-muted);
            text-align: center;
            font-size: 12px;
        }

        .es-empty strong {
            display: block;
            margin-bottom: 4px;
            color: var(--es-text-deep);
            font-weight: 600;
        }

        .es-backdrop {
            position: fixed;
            inset: 0;
            z-index: 9997;
            background: var(--ems-overlay);
        }

        .es-drawer {
            position: fixed;
            top: 0;
            right: 0;
            bottom: 0;
            z-index: 9998;
            width: min(520px, 100vw);
            display: grid;
            grid-template-rows: auto minmax(0, 1fr) auto;
            background: var(--es-surface);
            border-left: 1px solid var(--es-border-card);
            box-shadow: var(--ems-shadow-drawer);
        }

        .es-backdrop[hidden],
        .es-drawer[hidden] {
            display: none;
        }

        html.has-employee-setup-drawer {
            overflow: hidden;
        }

        .es-drawer > form[data-es-form] {
            min-height: 0;
            overflow: hidden;
            display: grid;
            grid-template-rows: minmax(0, 1fr) auto;
        }

        .es-drawer-body {
            min-height: 0;
            overflow-y: auto;
            overscroll-behavior: contain;
        }

        .es-drawer-head,
        .es-drawer-foot {
            padding: 13px 15px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            border-bottom: 1px solid var(--es-border);
        }

        .es-drawer-foot {
            border-top: 1px solid var(--es-border);
            border-bottom: 0;
            justify-content: flex-end;
        }

        .es-drawer-head h3 {
            margin: 0;
            color: var(--es-text-deep);
            font-size: 16px;
            font-weight: 600;
        }

        .es-drawer-body {
            padding: 15px;
            overflow: auto;
            display: grid;
            align-content: start;
            gap: 10px;
        }

        .es-form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 9px;
        }

        .es-field {
            display: grid;
            gap: 5px;
        }

        .es-field.is-full {
            grid-column: 1 / -1;
        }

        .es-field label {
            color: var(--es-muted);
            font-size: 11.5px;
            font-weight: 500;
        }

        .es-input,
        .es-select {
            width: 100%;
            min-height: 36px;
            padding: 8px 9px;
            border: 1px solid var(--es-border-control);
            border-radius: 6px;
            background: var(--es-control);
            color: var(--es-text);
            font: inherit;
            font-size: 12.5px;
        }

        textarea.es-input {
            min-height: 86px;
            resize: vertical;
        }

        .es-note {
            padding: 9px 10px;
            border: 1px solid var(--es-border);
            border-radius: 6px;
            background: var(--es-surface-soft);
            color: var(--es-muted);
            font-size: 11.5px;
            line-height: 1.45;
        }

        @media (max-width: 1000px) {
            .es-metrics {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .es-capacity-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 720px) {
            .es-header,
            .es-section-head {
                flex-direction: column;
            }

            .es-actions,
            .es-actions .es-btn {
                width: 100%;
            }

            .es-capacity-grid,
            .es-reference-grid,
            .es-form-grid {
                grid-template-columns: 1fr;
            }

            .es-field.is-full {
                grid-column: auto;
            }
        }

        @media (max-width: 480px) {
            .es-metrics {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="es-shell">
        <header class="es-header">
            <div class="es-title">
                <span class="es-title-icon"><i data-lucide="settings-2"></i></span>
                <div>
                    <h2>Employee Configuration</h2>
                    <p>Organization structure, employee masters, headcount and Field/WFH attendance modes in one simple workspace.</p>
                </div>
            </div>
        </header>

        <div class="es-metrics">
            <article class="es-metric"><span>Departments</span><strong><?= (int) ($summary['departments'] ?? 0); ?></strong></article>
            <article class="es-metric"><span>Designations</span><strong><?= (int) ($summary['designations'] ?? 0); ?></strong></article>
            <article class="es-metric"><span>Positions</span><strong><?= (int) ($summary['positions'] ?? 0); ?></strong></article>
            <article class="es-metric"><span>Available Hiring Capacity</span><strong><?= (int) ($summary['available_headcount'] ?? 0); ?></strong></article>
        </div>

        <?php if (!empty($configurationWarnings)): ?>
            <div class="es-note">
                <strong style="display:block;margin-bottom:4px;">Some optional configuration data could not be loaded.</strong>
                <?php foreach ($configurationWarnings as $warning): ?>
                    <div><?= es1_esc($warning); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <article class="es-panel">
            <nav class="es-tabs" aria-label="Employee Setup sections">
                <button type="button" class="es-tab is-active" data-es-tab="organization"><i data-lucide="network"></i>Organization</button>
                <button type="button" class="es-tab" data-es-tab="designations"><i data-lucide="badge"></i>Designations</button>
                <button type="button" class="es-tab" data-es-tab="positions"><i data-lucide="briefcase-business"></i>Positions & Headcount</button>
                <button type="button" class="es-tab" data-es-tab="attendance"><i data-lucide="map-pin-check"></i>Attendance Modes</button>
                <button type="button" class="es-tab" data-es-tab="employment-types"><i data-lucide="clock-3"></i>Employment Types</button>
                <button type="button" class="es-tab" data-es-tab="employee-statuses"><i data-lucide="circle-dot"></i>Employee Statuses</button>
            </nav>

            <div class="es-panel-body">
                <section data-es-panel="organization">
                    <div class="es-section-head">
                        <div>
                            <h3>Organization Hierarchy</h3>
                            <p>Simple reporting structure for departments, divisions, teams and organization heads.</p>
                        </div>
                        <?php if ($canManageOrganization && !empty($organization_available)): ?>
                            <div class="es-actions">
                                <button type="button" class="es-btn is-primary" data-es-action="add-org-unit"><i data-lucide="plus"></i>Add Unit</button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if (empty($organization_available)): ?>
                        <div class="es-note">Organization hierarchy is not installed in this database. Departments remain usable.</div>
                    <?php else: ?>
                        <div class="es-table-wrap" style="margin-bottom:14px;">
                            <table class="es-table">
                                <thead><tr><th>Unit</th><th>Type</th><th>Parent</th><th>Linked Department</th><th>Head</th><th>Branch</th><th>Status</th><?php if ($canManageOrganization): ?><th>Action</th><?php endif; ?></tr></thead>
                                <tbody>
                                <?php foreach ($organizationUnits as $unit): ?>
                                    <tr>
                                        <td>
                                            <div class="es-main" style="padding-left:<?= min(6, (int) ($unit['depth'] ?? 0)) * 14; ?>px;">
                                                <?= ((int) ($unit['depth'] ?? 0) > 0) ? '↳ ' : ''; ?><?= es1_esc($unit['name'] ?? 'Unit'); ?>
                                            </div>
                                            <div class="es-sub"><?= es1_esc($unit['code'] ?? ''); ?></div>
                                        </td>
                                        <td><?= es1_esc(es1_label($unit['unit_type'] ?? 'department')); ?></td>
                                        <td><?= es1_esc($unit['parent_name'] ?? 'Top level'); ?></td>
                                        <td><?= es1_esc($unit['linked_department_name'] ?? 'Not linked'); ?></td>
                                        <td><?= es1_esc($unit['head_employee_name'] ?? 'Not assigned'); ?></td>
                                        <td><?= es1_esc($unit['branch_name'] ?? 'Company-wide'); ?></td>
                                        <td><span class="es-chip <?= (($unit['status'] ?? '') === 'active') ? 'is-success' : 'is-warning'; ?>"><?= es1_esc(es1_label($unit['status'] ?? '')); ?></span></td>
                                        <?php if ($canManageOrganization): ?>
                                        <td>
                                            <button
                                                type="button"
                                                class="es-btn"
                                                data-es-action="edit-org-unit"
                                                data-id="<?= (int) ($unit['id'] ?? 0); ?>"
                                                data-name="<?= es1_esc($unit['name'] ?? ''); ?>"
                                                data-code="<?= es1_esc($unit['code'] ?? ''); ?>"
                                                data-type="<?= es1_esc($unit['unit_type'] ?? 'department'); ?>"
                                                data-parent="<?= (int) ($unit['parent_id'] ?? 0); ?>"
                                                data-department="<?= (int) ($unit['legacy_department_id'] ?? 0); ?>"
                                                data-branch="<?= \App\Services\HRMS\FactorOrganizationKey::id($unit['branch_id'] ?? ''); ?>"
                                                data-head="<?= (int) ($unit['head_employee_id'] ?? 0); ?>"
                                                data-description="<?= es1_esc($unit['description'] ?? ''); ?>"
                                                data-status="<?= es1_esc($unit['status'] ?? 'active'); ?>"
                                            >Edit</button>
                                        </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php if (empty($organizationUnits)): ?><div class="es-empty"><strong>No hierarchy configured</strong>Add the first unit or keep using departments only.</div><?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="es-section-head">
                        <div>
                            <h3>Departments</h3>
                            <p>Operational departments used by employees, Recruitment, Attendance and other HRMS workflows.</p>
                        </div>
                        <?php if ($canManageDepartments): ?>
                            <div class="es-actions">
                                <button type="button" class="es-btn is-primary" data-es-action="add-department"><i data-lucide="plus"></i>Add Department</button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="es-table-wrap">
                        <table class="es-table">
                            <thead><tr><th>Department</th><th>Branch</th><th>Manager</th><th>Employees</th><th>Approved Capacity</th><th>Status</th><?php if ($canManageDepartments): ?><th>Action</th><?php endif; ?></tr></thead>
                            <tbody>
                            <?php foreach ($departments as $row): ?>
                                <tr>
                                    <td><div class="es-main"><?= es1_esc($row['department_name'] ?? 'Department'); ?></div><div class="es-sub"><?= es1_esc($row['department_code'] ?? ''); ?></div></td>
                                    <td><?= es1_esc($row['branch_name'] ?? 'Company-wide'); ?></td>
                                    <td><?= es1_esc($row['manager_name'] ?? 'Not assigned'); ?></td>
                                    <td><?= (int) ($row['active_employees'] ?? 0); ?></td>
                                    <td><?= (int) ($row['approved_headcount'] ?? 0); ?></td>
                                    <td><span class="es-chip <?= (($row['status'] ?? '') === 'active') ? 'is-success' : 'is-warning'; ?>"><?= es1_esc(es1_label($row['status'] ?? '')); ?></span></td>
                                    <?php if ($canManageDepartments): ?>
                                    <td>
                                        <button
                                            type="button"
                                            class="es-btn"
                                            data-es-action="edit-department"
                                            data-id="<?= (int) ($row['id'] ?? 0); ?>"
                                            data-name="<?= es1_esc($row['department_name'] ?? ''); ?>"
                                            data-code="<?= es1_esc($row['department_code'] ?? ''); ?>"
                                            data-branch="<?= \App\Services\HRMS\FactorOrganizationKey::id($row['branch_id'] ?? ''); ?>"
                                            data-description="<?= es1_esc($row['description'] ?? ''); ?>"
                                            data-status="<?= es1_esc($row['status'] ?? 'active'); ?>"
                                        >Edit</button>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php if (empty($departments)): ?><div class="es-empty"><strong>No departments yet</strong>Add the first department to continue.</div><?php endif; ?>
                    </div>
                </section>

                <section data-es-panel="designations" hidden>
                    <div class="es-section-head">
                        <div>
                            <h3>Designations</h3>
                            <p>Job classifications used for employee assignments and hiring plans.</p>
                        </div>
                        <?php if ($canManageDesignations): ?>
                            <div class="es-actions">
                                <button type="button" class="es-btn is-primary" data-es-action="add-designation"><i data-lucide="plus"></i>Add Designation</button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="es-table-wrap">
                        <table class="es-table">
                            <thead><tr><th>Designation</th><th>Department</th><th>Grade</th><th>Level</th><th>Employees</th><th>Approved Capacity</th><th>Status</th><?php if ($canManageDesignations): ?><th>Action</th><?php endif; ?></tr></thead>
                            <tbody>
                            <?php foreach ($designations as $row): ?>
                                <tr>
                                    <td><div class="es-main"><?= es1_esc($row['designation_name'] ?? 'Designation'); ?></div><div class="es-sub"><?= es1_esc($row['designation_code'] ?? ''); ?></div></td>
                                    <td><?= es1_esc($row['department_name'] ?? 'Not assigned'); ?></td>
                                    <td><?= es1_esc($row['pay_grade'] ?? '—'); ?></td>
                                    <td><?= es1_esc($row['level_name'] ?? '—'); ?></td>
                                    <td><?= (int) ($row['active_employees'] ?? 0); ?></td>
                                    <td><?= (int) ($row['approved_headcount'] ?? 0); ?></td>
                                    <td><span class="es-chip <?= (($row['status'] ?? '') === 'active') ? 'is-success' : 'is-warning'; ?>"><?= es1_esc(es1_label($row['status'] ?? '')); ?></span></td>
                                    <?php if ($canManageDesignations): ?>
                                    <td>
                                        <button
                                            type="button"
                                            class="es-btn"
                                            data-es-action="edit-designation"
                                            data-id="<?= (int) ($row['id'] ?? 0); ?>"
                                            data-name="<?= es1_esc($row['designation_name'] ?? ''); ?>"
                                            data-code="<?= es1_esc($row['designation_code'] ?? ''); ?>"
                                            data-department="<?= (int) ($row['department_id'] ?? 0); ?>"
                                            data-grade="<?= es1_esc($row['pay_grade'] ?? ''); ?>"
                                            data-level="<?= es1_esc($row['level_name'] ?? ''); ?>"
                                            data-description="<?= es1_esc($row['description'] ?? ''); ?>"
                                            data-status="<?= es1_esc($row['status'] ?? 'active'); ?>"
                                        >Edit</button>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php if (empty($designations)): ?><div class="es-empty"><strong>No designations yet</strong>Add a designation after creating a department.</div><?php endif; ?>
                    </div>
                </section>

                <section data-es-panel="positions" hidden>
                    <div class="es-section-head">
                        <div>
                            <h3>Positions & Headcount</h3>
                            <p>Existing positions stay visible here; Recruitment capacity is managed below without requiring an organogram.</p>
                        </div>
                        <?php if ($canManageWorkforce && !empty($headcount_available)): ?>
                            <div class="es-actions">
                                <button type="button" class="es-btn is-primary" data-es-action="add-capacity"><i data-lucide="plus"></i>Set Hiring Capacity</button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="es-capacity-grid">
                        <article class="es-capacity-card"><span>Approved</span><strong><?= (int) ($summary['approved_headcount'] ?? 0); ?></strong></article>
                        <article class="es-capacity-card"><span>Active Employees</span><strong><?= (int) ($summary['filled_headcount'] ?? 0); ?></strong></article>
                        <article class="es-capacity-card"><span>Joining</span><strong><?= (int) ($summary['joining_headcount'] ?? 0); ?></strong></article>
                        <article class="es-capacity-card"><span>Recruiting</span><strong><?= (int) ($summary['recruiting_headcount'] ?? 0); ?></strong></article>
                        <article class="es-capacity-card"><span>Available</span><strong><?= (int) ($summary['available_headcount'] ?? 0); ?></strong></article>
                    </div>
                    <div class="es-note" style="margin-bottom:12px;">
                        Available = Approved − Active Employees − Joining − Recruiting − Pending Hiring Requests.
                        Recruitment uses this same calculation when a hiring request is created or approved.
                    </div>

                    <div class="es-table-wrap">
                        <table class="es-table">
                            <thead><tr><th>Position</th><th>Department</th><th>Designation</th><th>Employment</th><th>Approved</th><th>Filled</th><th>Available</th><th>Status</th></tr></thead>
                            <tbody>
                            <?php foreach ($positions as $row): ?>
                                <tr>
                                    <td><div class="es-main"><?= es1_esc($row['position_name'] ?? 'Position'); ?></div><div class="es-sub"><?= es1_esc($row['position_code'] ?? ''); ?></div></td>
                                    <td><?= es1_esc($row['department_name'] ?? 'Not assigned'); ?></td>
                                    <td><?= es1_esc($row['designation_name'] ?? 'Not assigned'); ?></td>
                                    <td><?= es1_esc(es1_label($row['employment_type'] ?? '')); ?></td>
                                    <td><?= (int) ($row['approved_headcount'] ?? 0); ?></td>
                                    <td><?= (int) ($row['filled_headcount'] ?? 0); ?></td>
                                    <td><?= (int) ($row['available_headcount'] ?? 0); ?></td>
                                    <td><span class="es-chip <?= (($row['status'] ?? '') === 'active') ? 'is-success' : 'is-warning'; ?>"><?= es1_esc(es1_label($row['status'] ?? '')); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php if (empty($positions)): ?><div class="es-empty"><strong>No simple positions available</strong>The Employee Master still works without position records.</div><?php endif; ?>
                    </div>

                    <hr class="es-divider">

                    <div class="es-section-head">
                        <div>
                            <h3>Recruitment Hiring Capacity</h3>
                            <p>Approved headcount by department, designation and employment type, with live Recruitment reservations included.</p>
                        </div>
                    </div>

                    <?php if (empty($headcount_available)): ?>
                        <div class="es-note">Headcount planning is not available in this database. Employee Master remains usable; no table is created automatically.</div>
                    <?php else: ?>
                        <div class="es-table-wrap">
                            <table class="es-table">
                                <thead><tr><th>Department / Designation</th><th>Branch</th><th>Employment</th><th>Approved</th><th>Active</th><th>Joining</th><th>Recruiting</th><th>Pending</th><th>Available</th><th>Plan Status</th><?php if ($canManageWorkforce): ?><th>Action</th><?php endif; ?></tr></thead>
                                <tbody>
                                <?php foreach ($capacity as $row): ?>
                                    <tr>
                                        <td><div class="es-main"><?= es1_esc($row['designation_name'] ?? 'Designation'); ?></div><div class="es-sub"><?= es1_esc($row['department_name'] ?? 'Department'); ?></div></td>
                                        <td><?= es1_esc($row['branch_name'] ?? 'Company-wide'); ?></td>
                                        <td><?= es1_esc(es1_label($row['employment_type'] ?? '')); ?></td>
                                        <td><?= (int) ($row['planned_headcount'] ?? 0); ?></td>
                                        <td><?= (int) ($row['filled_headcount'] ?? 0); ?></td>
                                        <td><?= (int) ($row['joining_soon'] ?? 0); ?></td>
                                        <td><?= (int) ($row['remaining_recruiting'] ?? 0); ?></td>
                                        <td><?= (int) ($row['pending_requests'] ?? 0); ?></td>
                                        <td><strong><?= (int) ($row['available_headcount'] ?? 0); ?></strong></td>
                                        <td><span class="es-chip <?= (($row['status'] ?? '') === 'active') ? 'is-success' : 'is-warning'; ?>"><?= es1_esc(es1_label($row['status'] ?? '')); ?></span></td>
                                        <?php if ($canManageWorkforce): ?>
                                        <td>
                                            <button
                                                type="button"
                                                class="es-btn"
                                                data-es-action="edit-capacity"
                                                data-id="<?= (int) ($row['id'] ?? 0); ?>"
                                                data-branch="<?= \App\Services\HRMS\FactorOrganizationKey::id($row['branch_id'] ?? ''); ?>"
                                                data-department="<?= (int) ($row['department_id'] ?? 0); ?>"
                                                data-designation="<?= (int) ($row['designation_id'] ?? 0); ?>"
                                                data-employment="<?= es1_esc($row['employment_type'] ?? 'full_time'); ?>"
                                                data-planned="<?= (int) ($row['planned_headcount'] ?? 0); ?>"
                                                data-minimum="<?= (int) ($row['minimum_headcount'] ?? 0); ?>"
                                                data-status="<?= es1_esc($row['status'] ?? 'active'); ?>"
                                            >Edit</button>
                                        </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php if (empty($capacity)): ?><div class="es-empty"><strong>No hiring capacity set</strong>Create a capacity rule when Recruitment needs a hiring cap.</div><?php endif; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <section data-es-panel="attendance" hidden>
                    <div class="es-section-head">
                        <div>
                            <h3>Attendance Modes</h3>
                            <p>Assign self-attendance eligibility for Field, WFH/Remote and Hybrid employees.</p>
                        </div>
                        <?php if ($canManageAttendanceProfiles && !empty($attendance_profiles_available)): ?>
                            <div class="es-actions">
                                <button type="button" class="es-btn is-primary" data-es-action="add-attendance-profile"><i data-lucide="plus"></i>Assign Attendance Mode</button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="es-note" style="margin-bottom:10px;">
                        This reuses the existing HRMS Self Attendance engine. GPS and live-photo evidence remain enforced by Attendance; Employee Configuration only controls eligibility and proof policy.
                    </div>

                    <?php if (empty($attendance_profiles_available)): ?>
                        <div class="es-empty"><strong>Attendance profiles unavailable</strong>The required attendance profile table is not installed.</div>
                    <?php else: ?>
                        <div class="es-table-wrap">
                            <table class="es-table">
                                <thead><tr><th>Employee</th><th>Mode</th><th>Calculation</th><th>Proof</th><th>Effective</th><th>Status</th><?php if ($canManageAttendanceProfiles): ?><th>Action</th><?php endif; ?></tr></thead>
                                <tbody>
                                <?php foreach ($attendanceProfiles as $row): ?>
                                    <?php $cfg = is_array($row['config'] ?? null) ? $row['config'] : array(); ?>
                                    <tr>
                                        <td><div class="es-main"><?= es1_esc($row['display_name'] ?? 'Employee'); ?></div><div class="es-sub"><?= es1_esc($row['employee_code'] ?? ''); ?> · <?= es1_esc($row['department_name'] ?? ''); ?></div></td>
                                        <td><span class="es-chip is-info"><?= es1_esc(es1_label($row['profile_type'] ?? 'regular')); ?></span></td>
                                        <td><?= es1_esc(es1_label($row['calculation_mode'] ?? 'standard_shift')); ?></td>
                                        <td><?= !empty($cfg['live_photo_required']) ? 'GPS + Photo' : 'GPS'; ?></td>
                                        <td><?= es1_esc($row['effective_from'] ?? ''); ?><?= !empty($row['effective_to']) ? ' → ' . es1_esc($row['effective_to']) : ' → Current'; ?></td>
                                        <td><span class="es-chip <?= (($row['status'] ?? '') === 'active') ? 'is-success' : 'is-warning'; ?>"><?= es1_esc(es1_label($row['status'] ?? '')); ?></span></td>
                                        <?php if ($canManageAttendanceProfiles): ?>
                                        <td>
                                            <button
                                                type="button"
                                                class="es-btn"
                                                data-es-action="edit-attendance-profile"
                                                data-id="<?= (int) ($row['id'] ?? 0); ?>"
                                                data-user="<?= (int) ($row['user_id'] ?? 0); ?>"
                                                data-name="<?= es1_esc($row['profile_name'] ?? ''); ?>"
                                                data-code="<?= es1_esc($row['profile_code'] ?? ''); ?>"
                                                data-type="<?= es1_esc($row['profile_type'] ?? 'field_work'); ?>"
                                                data-calculation="<?= es1_esc($row['calculation_mode'] ?? 'standard_shift'); ?>"
                                                data-from="<?= es1_esc($row['effective_from'] ?? ''); ?>"
                                                data-to="<?= es1_esc($row['effective_to'] ?? ''); ?>"
                                                data-status="<?= es1_esc($row['status'] ?? 'active'); ?>"
                                                data-notes="<?= es1_esc($row['notes'] ?? ''); ?>"
                                                data-photo="<?= !array_key_exists('live_photo_required', $cfg) || !empty($cfg['live_photo_required']) ? '1' : '0'; ?>"
                                                data-checkin-photo="<?= !array_key_exists('check_in_photo_required', $cfg) || !empty($cfg['check_in_photo_required']) ? '1' : '0'; ?>"
                                                data-checkout-photo="<?= !array_key_exists('check_out_photo_required', $cfg) || !empty($cfg['check_out_photo_required']) ? '1' : '0'; ?>"
                                                data-accuracy="<?= es1_esc($cfg['maximum_accuracy_meters'] ?? '150'); ?>"
                                                data-remote-without-request="<?= !empty($cfg['allow_remote_without_request']) ? '1' : '0'; ?>"
                                            >Edit</button>
                                        </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                            <?php if (empty($attendanceProfiles)): ?><div class="es-empty"><strong>No special attendance profiles yet</strong>Assign Field, WFH/Remote or Hybrid mode to an employee when required.</div><?php endif; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <section data-es-panel="employment-types" hidden>
                    <div class="es-section-head">
                        <div>
                            <h3>Employment Types</h3>
                            <p>Current Employee Master employment categories.</p>
                        </div>
                    </div>
                    <div class="es-reference-grid">
                        <?php foreach ($employmentTypes as $row): ?>
                            <article class="es-reference">
                                <strong><?= es1_esc($row['label'] ?? 'Employment Type'); ?></strong>
                                <p><?= es1_esc($row['description'] ?? ''); ?></p>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <div class="es-note">These values remain system-defined in V1 so existing Attendance, Payroll, Recruitment and Exit workflows are not changed by this rebuild.</div>
                </section>

                <section data-es-panel="employee-statuses" hidden>
                    <div class="es-section-head">
                        <div>
                            <h3>Employee Statuses</h3>
                            <p>Lifecycle states already used by the current HRMS database.</p>
                        </div>
                    </div>
                    <div class="es-reference-grid">
                        <?php foreach ($employeeStatuses as $row): ?>
                            <article class="es-reference">
                                <strong><?= es1_esc($row['label'] ?? 'Employee Status'); ?></strong>
                                <p><?= es1_esc($row['description'] ?? ''); ?></p>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <div class="es-note">Statuses are shown here as a controlled reference in V1. Exit and other lifecycle workflows keep their existing status rules.</div>
                </section>
            </div>
        </article>
    </div>

    <div class="es-backdrop" data-es-backdrop hidden></div>
    <aside class="es-drawer" data-es-drawer hidden>
        <div class="es-drawer-head">
            <h3 data-es-drawer-title>Setup</h3>
            <button type="button" class="es-btn" data-es-action="close-drawer"><i data-lucide="x"></i></button>
        </div>

        <form data-es-form>
            <div class="es-drawer-body" data-es-form-body></div>
            <div class="es-drawer-foot">
                <button type="button" class="es-btn" data-es-action="close-drawer">Cancel</button>
                <button type="submit" class="es-btn is-primary" data-es-save>Save</button>
            </div>
        </form>
    </aside>

    <template data-es-template="department">
        <input type="hidden" name="id" value="">
        <div class="es-form-grid">
            <div class="es-field"><label>Department Name</label><input class="es-input" name="department_name" required></div>
            <div class="es-field"><label>Code</label><input class="es-input" name="department_code"></div>
            <div class="es-field"><label>Branch</label><select class="es-select" name="branch_id"><option value="">Company-wide</option><?php foreach ($branches as $branch): ?><option value="<?= es1_esc(\App\Services\HRMS\Authorization\FactorBranchId::normalize($branch['id'] ?? '')); ?>"><?= es1_esc($branch['branch_name'] ?? 'Branch'); ?></option><?php endforeach; ?></select></div>
            <div class="es-field"><label>Status</label><select class="es-select" name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
            <div class="es-field is-full"><label>Description</label><textarea class="es-input" name="description"></textarea></div>
        </div>
    </template>

    <template data-es-template="designation">
        <input type="hidden" name="id" value="">
        <div class="es-form-grid">
            <div class="es-field"><label>Designation Name</label><input class="es-input" name="designation_name" required></div>
            <div class="es-field"><label>Code</label><input class="es-input" name="designation_code"></div>
            <div class="es-field"><label>Department</label><select class="es-select" name="department_id" required><option value="">Select department</option><?php foreach ($departments as $department): ?><option value="<?= (int) ($department['id'] ?? 0); ?>"><?= es1_esc($department['department_name'] ?? 'Department'); ?></option><?php endforeach; ?></select></div>
            <div class="es-field"><label>Status</label><select class="es-select" name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
            <div class="es-field"><label>Pay Grade</label><input class="es-input" name="pay_grade"></div>
            <div class="es-field"><label>Level</label><input class="es-input" name="level_name"></div>
            <div class="es-field is-full"><label>Description</label><textarea class="es-input" name="description"></textarea></div>
        </div>
    </template>

    <template data-es-template="capacity">
        <input type="hidden" name="id" value="">
        <div class="es-form-grid">
            <div class="es-field"><label>Branch</label><select class="es-select" name="branch_id"><option value="">Company-wide</option><?php foreach ($branches as $branch): ?><option value="<?= es1_esc(\App\Services\HRMS\Authorization\FactorBranchId::normalize($branch['id'] ?? '')); ?>"><?= es1_esc($branch['branch_name'] ?? 'Branch'); ?></option><?php endforeach; ?></select></div>
            <div class="es-field"><label>Department</label><select class="es-select" name="department_id" required data-es-capacity-department><option value="">Select department</option><?php foreach ($departments as $department): ?><option value="<?= (int) ($department['id'] ?? 0); ?>"><?= es1_esc($department['department_name'] ?? 'Department'); ?></option><?php endforeach; ?></select></div>
            <div class="es-field"><label>Designation</label><select class="es-select" name="designation_id" required data-es-capacity-designation><option value="">Select designation</option><?php foreach ($designations as $designation): ?><option value="<?= (int) ($designation['id'] ?? 0); ?>" data-department-id="<?= (int) ($designation['department_id'] ?? 0); ?>"><?= es1_esc($designation['designation_name'] ?? 'Designation'); ?></option><?php endforeach; ?></select></div>
            <div class="es-field"><label>Employment Type</label><select class="es-select" name="employment_type"><?php foreach ($employmentTypes as $type): ?><option value="<?= es1_esc($type['value'] ?? 'full_time'); ?>"><?= es1_esc($type['label'] ?? 'Full Time'); ?></option><?php endforeach; ?></select></div>
            <div class="es-field"><label>Approved Headcount</label><input class="es-input" type="number" min="0" name="planned_headcount" required></div>
            <div class="es-field"><label>Minimum Headcount</label><input class="es-input" type="number" min="0" name="minimum_headcount" value="0"></div>
            <div class="es-field"><label>Status</label><select class="es-select" name="status"><option value="active">Active</option><option value="draft">Draft</option><option value="inactive">Inactive</option></select></div>
            <div class="es-field"><label>Effective From</label><input class="es-input" type="date" name="effective_from" value="<?= date('Y-m-d'); ?>"></div>
        </div>
        <div class="es-note">Recruitment uses this existing headcount-plan contract. This rebuild does not create a second workforce database.</div>
    </template>


    <template data-es-template="org-unit">
        <input type="hidden" name="id">
        <input type="hidden" name="previous_parent_id">
        <div class="es-form-grid">
            <div class="es-field"><label>Unit Name</label><input class="es-input" name="name" required></div>
            <div class="es-field"><label>Code</label><input class="es-input" name="code" required></div>
            <div class="es-field"><label>Type</label><select class="es-select" name="unit_type"><option value="department">Department</option><option value="division">Division</option><option value="team">Team</option><option value="business_unit">Business Unit</option><option value="custom">Custom</option></select></div>
            <div class="es-field"><label>Parent Unit</label><select class="es-select" name="parent_id"><option value="">Top level</option><?php foreach ($organizationUnits as $unit): ?><option value="<?= (int) ($unit['id'] ?? 0); ?>"><?= es1_esc(str_repeat('— ', min(4, (int) ($unit['depth'] ?? 0))) . ($unit['name'] ?? 'Unit')); ?></option><?php endforeach; ?></select></div>
            <div class="es-field"><label>Linked Department</label><select class="es-select" name="legacy_department_id"><option value="">Not linked</option><?php foreach ($departments as $department): ?><option value="<?= (int) ($department['id'] ?? 0); ?>"><?= es1_esc($department['department_name'] ?? 'Department'); ?></option><?php endforeach; ?></select></div>
            <div class="es-field"><label>Branch</label><select class="es-select" name="branch_id"><option value="">Company-wide</option><?php foreach ($branches as $branch): ?><option value="<?= es1_esc(\App\Services\HRMS\Authorization\FactorBranchId::normalize($branch['id'] ?? '')); ?>"><?= es1_esc($branch['branch_name'] ?? 'Branch'); ?></option><?php endforeach; ?></select></div>
            <div class="es-field"><label>Organization Head</label><select class="es-select" name="head_employee_id"><option value="">Not assigned</option><?php foreach ($employees as $employee): ?><?php if (($employee['status'] ?? '') !== 'active') continue; ?><option value="<?= (int) ($employee['id'] ?? 0); ?>"><?= es1_esc($employee['display_name'] ?? 'Employee'); ?></option><?php endforeach; ?></select></div>
            <div class="es-field"><label>Status</label><select class="es-select" name="status"><option value="active">Active</option><option value="planned">Planned</option><option value="inactive">Inactive</option></select></div>
            <div class="es-field is-full"><label>Description</label><textarea class="es-input" name="description"></textarea></div>
        </div>
    </template>

    <template data-es-template="attendance-profile">
        <input type="hidden" name="id">
        <div class="es-form-grid">
            <div class="es-field is-full"><label>Employee</label><select class="es-select" name="user_id" required><option value="">Select employee</option><?php foreach ($employees as $employee): ?><?php if (($employee['status'] ?? '') !== 'active') continue; ?><option value="<?= (int) ($employee['id'] ?? 0); ?>"><?= es1_esc($employee['display_name'] ?? 'Employee'); ?><?= !empty($employee['employee_code']) ? ' · ' . es1_esc($employee['employee_code']) : ''; ?></option><?php endforeach; ?></select></div>
            <div class="es-field"><label>Profile Name</label><input class="es-input" name="profile_name" placeholder="Field Attendance" required></div>
            <div class="es-field"><label>Profile Code</label><input class="es-input" name="profile_code" placeholder="Auto if blank"></div>
            <div class="es-field"><label>Attendance Mode</label><select class="es-select" name="profile_type" required><option value="field_work">Field Work</option><option value="remote">Work From Home / Remote</option><option value="hybrid">Hybrid</option><option value="regular">Regular / Office</option></select></div>
            <div class="es-field"><label>Calculation</label><select class="es-select" name="calculation_mode"><option value="standard_shift">Standard Shift</option><option value="duration">Duration Based</option><option value="first_last_punch">First / Last Punch</option></select></div>
            <div class="es-field"><label>Maximum GPS Accuracy (m)</label><input class="es-input" type="number" min="20" max="1000" name="config[maximum_accuracy_meters]" value="150"></div>
            <div class="es-field"><label>Live Photo</label><select class="es-select" name="config[live_photo_required]"><option value="1">Required</option><option value="0">Not Required</option></select></div>
            <div class="es-field"><label>Check-In Photo</label><select class="es-select" name="config[check_in_photo_required]"><option value="1">Required</option><option value="0">Not Required</option></select></div>
            <div class="es-field"><label>Check-Out Photo</label><select class="es-select" name="config[check_out_photo_required]"><option value="1">Required</option><option value="0">Not Required</option></select></div>
            <div class="es-field"><label>Remote Without WFH Request</label><select class="es-select" name="config[allow_remote_without_request]"><option value="0">No</option><option value="1">Yes</option></select></div>
            <div class="es-field"><label>Status</label><select class="es-select" name="status"><option value="active">Active</option><option value="inactive">Inactive</option><option value="archived">Archived</option></select></div>
            <div class="es-field"><label>Effective From</label><input class="es-input" type="date" name="effective_from" value="<?= date('Y-m-d'); ?>" required></div>
            <div class="es-field"><label>Effective To</label><input class="es-input" type="date" name="effective_to"></div>
            <div class="es-field is-full"><label>Notes</label><textarea class="es-input" name="notes"></textarea></div>
        </div>
        <div class="es-note">Field/WFH/Hybrid employees can use Self Attendance from their own Employee Record after this profile is active.</div>
    </template>

    <script>
        (function () {
            "use strict";

            var root = document.querySelector("[data-employee-setup-v1]");
            if (!root || root.dataset.bound === "1") return;
            root.dataset.bound = "1";

            var drawer = root.querySelector("[data-es-drawer]");
            var backdrop = root.querySelector("[data-es-backdrop]");
            var form = root.querySelector("[data-es-form]");
            var formBody = root.querySelector("[data-es-form-body]");
            var drawerTitle = root.querySelector("[data-es-drawer-title]");
            var mode = "";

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

            function reloadSetup() {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === "function") {
                    window.HRMS_ADMIN.renderCurrentRoute();
                } else {
                    window.location.reload();
                }
            }

            function activateTab(button) {
                var key = button.getAttribute("data-es-tab");
                if (!key) return;

                root.querySelectorAll("[data-es-tab]").forEach(function (tab) {
                    tab.classList.toggle("is-active", tab === button);
                });

                root.querySelectorAll("[data-es-panel]").forEach(function (panel) {
                    panel.hidden = panel.getAttribute("data-es-panel") !== key;
                });

                try {
                    sessionStorage.setItem("hrms_employee_setup_tab", key);
                } catch (e) {}

                var strip = button.parentElement;
                if (strip) {
                    strip.scrollLeft = Math.max(
                        0,
                        button.offsetLeft - Math.max(0, (strip.clientWidth - button.offsetWidth) / 2)
                    );
                }

                refreshIcons();
            }

            function openDrawer(kind, title, values) {
                var template = root.querySelector('[data-es-template="' + kind + '"]');
                if (!template || !drawer || !backdrop || !formBody) return;

                mode = kind;
                formBody.innerHTML = "";
                formBody.appendChild(template.content.cloneNode(true));
                if (drawerTitle) drawerTitle.textContent = title || "Setup";

                values = values || {};
                Object.keys(values).forEach(function (name) {
                    var field = form.elements[name];
                    if (field) field.value = values[name] == null ? "" : String(values[name]);
                });

                if (kind === "capacity") {
                    filterCapacityDesignations();
                }

                drawer.hidden = false;
                backdrop.hidden = false;
                document.documentElement.classList.add("has-employee-setup-drawer");
                refreshIcons();
            }

            function closeDrawer() {
                if (drawer) drawer.hidden = true;
                if (backdrop) backdrop.hidden = true;
                document.documentElement.classList.remove("has-employee-setup-drawer");
                mode = "";
            }

            function filterCapacityDesignations() {
                if (!form) return;
                var department = form.querySelector("[data-es-capacity-department]");
                var designation = form.querySelector("[data-es-capacity-designation]");
                if (!department || !designation) return;

                var departmentId = department.value;

                Array.prototype.forEach.call(designation.options, function (option, index) {
                    if (index === 0) return;
                    var owner = option.getAttribute("data-department-id") || "";
                    option.hidden = !!departmentId && owner !== departmentId;
                });

                if (designation.selectedOptions.length && designation.selectedOptions[0].hidden) {
                    designation.value = "";
                }
            }

            function formData() {
                var data = new FormData(form);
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
                    try { json = text ? JSON.parse(text) : {}; } catch (e) { json = null; }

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

            function submit(event) {
                event.preventDefault();
                if (!form || !form.checkValidity()) {
                    if (form) form.reportValidity();
                    return;
                }

                var data = formData();
                var id = parseInt(data.get("id") || "0", 10) || 0;
                var url = "";

                if (mode === "department") {
                    url = id > 0
                        ? root.getAttribute("data-department-update-base") + "/" + id
                        : root.getAttribute("data-department-store");
                } else if (mode === "designation") {
                    url = id > 0
                        ? root.getAttribute("data-designation-update-base") + "/" + id
                        : root.getAttribute("data-designation-store");
                } else if (mode === "capacity") {
                    url = root.getAttribute("data-headcount-save");
                } else if (mode === "attendance-profile") {
                    url = root.getAttribute("data-attendance-profile-store");
                } else if (mode === "org-unit") {
                    var parentId = data.get("parent_id") || "";
                    var previousParentId = data.get("previous_parent_id") || "";
                    data.delete("previous_parent_id");

                    if (id > 0) {
                        data.delete("parent_id");
                        url = root.getAttribute("data-org-update-base") + "/" + id;
                        data.set("_move_parent_id", parentId);
                        data.set("_previous_parent_id", previousParentId);
                    } else {
                        url = root.getAttribute("data-org-store");
                    }
                }

                if (!url) {
                    toast("This setup action is not available.", "error");
                    return;
                }

                var save = root.querySelector("[data-es-save]");
                if (save) save.disabled = true;

                var moveParentId = data.get("_move_parent_id");
                var previousParentId = data.get("_previous_parent_id");
                data.delete("_move_parent_id");
                data.delete("_previous_parent_id");

                fetch(appendAuth(url), {
                    method: "POST",
                    credentials: "same-origin",
                    headers: {
                        "X-Requested-With": "XMLHttpRequest",
                        "Accept": "application/json"
                    },
                    body: data
                })
                    .then(parseResponse)
                    .then(function (json) {
                        if (mode === "org-unit" && id > 0 && String(moveParentId || "") !== String(previousParentId || "")) {
                            var move = new FormData();
                            move.append("parent_id", moveParentId || "");
                            move.append("reason", "Organization hierarchy updated from Employee Configuration.");

                            var csrfName = root.getAttribute("data-csrf-name") || "";
                            var csrfHash = root.getAttribute("data-csrf-hash") || "";
                            if (csrfName && csrfHash) move.append(csrfName, csrfHash);

                            return fetch(
                                appendAuth(root.getAttribute("data-org-move-base") + "/" + id),
                                {
                                    method: "POST",
                                    credentials: "same-origin",
                                    headers: {
                                        "X-Requested-With": "XMLHttpRequest",
                                        "Accept": "application/json"
                                    },
                                    body: move
                                }
                            ).then(parseResponse).then(function () { return json; });
                        }

                        return json;
                    })
                    .then(function (json) {
                        toast(json.message || "Saved successfully.", "success");
                        closeDrawer();
                        reloadSetup();
                    })
                    .catch(function (error) {
                        if (save) save.disabled = false;
                        toast(error && error.message ? error.message : "Unable to save.", "error");
                    });
            }

            root.addEventListener("click", function (event) {
                var tab = event.target.closest("[data-es-tab]");
                if (tab) {
                    activateTab(tab);
                    return;
                }

                var button = event.target.closest("[data-es-action]");
                if (!button) return;

                var action = button.getAttribute("data-es-action");

                if (action === "close-drawer") {
                    closeDrawer();
                    return;
                }

                if (action === "add-department") {
                    openDrawer("department", "Add Department", { status: "active" });
                    return;
                }

                if (action === "edit-department") {
                    openDrawer("department", "Edit Department", {
                        id: button.getAttribute("data-id"),
                        department_name: button.getAttribute("data-name"),
                        department_code: button.getAttribute("data-code"),
                        branch_id: button.getAttribute("data-branch"),
                        description: button.getAttribute("data-description"),
                        status: button.getAttribute("data-status")
                    });
                    return;
                }

                if (action === "add-designation") {
                    openDrawer("designation", "Add Designation", { status: "active" });
                    return;
                }

                if (action === "edit-designation") {
                    openDrawer("designation", "Edit Designation", {
                        id: button.getAttribute("data-id"),
                        designation_name: button.getAttribute("data-name"),
                        designation_code: button.getAttribute("data-code"),
                        department_id: button.getAttribute("data-department"),
                        pay_grade: button.getAttribute("data-grade"),
                        level_name: button.getAttribute("data-level"),
                        description: button.getAttribute("data-description"),
                        status: button.getAttribute("data-status")
                    });
                    return;
                }

                if (action === "add-capacity") {
                    openDrawer("capacity", "Set Hiring Capacity", { status: "active" });
                    return;
                }

                if (action === "edit-capacity") {
                    openDrawer("capacity", "Edit Hiring Capacity", {
                        id: button.getAttribute("data-id"),
                        branch_id: button.getAttribute("data-branch"),
                        department_id: button.getAttribute("data-department"),
                        designation_id: button.getAttribute("data-designation"),
                        employment_type: button.getAttribute("data-employment"),
                        planned_headcount: button.getAttribute("data-planned"),
                        minimum_headcount: button.getAttribute("data-minimum"),
                        status: button.getAttribute("data-status")
                    });
                    return;
                }

                if (action === "add-org-unit") {
                    openDrawer("org-unit", "Add Organization Unit", {
                        unit_type: "department",
                        status: "active"
                    });
                    return;
                }

                if (action === "edit-org-unit") {
                    openDrawer("org-unit", "Edit Organization Unit", {
                        id: button.getAttribute("data-id"),
                        name: button.getAttribute("data-name"),
                        code: button.getAttribute("data-code"),
                        unit_type: button.getAttribute("data-type"),
                        parent_id: button.getAttribute("data-parent"),
                        previous_parent_id: button.getAttribute("data-parent"),
                        legacy_department_id: button.getAttribute("data-department"),
                        branch_id: button.getAttribute("data-branch"),
                        head_employee_id: button.getAttribute("data-head"),
                        description: button.getAttribute("data-description"),
                        status: button.getAttribute("data-status")
                    });
                    return;
                }

                if (action === "add-attendance-profile") {
                    openDrawer("attendance-profile", "Assign Attendance Mode", {
                        profile_type: "field_work",
                        calculation_mode: "standard_shift",
                        status: "active",
                        effective_from: new Date().toISOString().slice(0, 10),
                        "config[maximum_accuracy_meters]": "150",
                        "config[live_photo_required]": "1",
                        "config[check_in_photo_required]": "1",
                        "config[check_out_photo_required]": "1",
                        "config[allow_remote_without_request]": "0"
                    });
                    return;
                }

                if (action === "edit-attendance-profile") {
                    openDrawer("attendance-profile", "Edit Attendance Mode", {
                        id: button.getAttribute("data-id"),
                        user_id: button.getAttribute("data-user"),
                        profile_name: button.getAttribute("data-name"),
                        profile_code: button.getAttribute("data-code"),
                        profile_type: button.getAttribute("data-type"),
                        calculation_mode: button.getAttribute("data-calculation"),
                        effective_from: button.getAttribute("data-from"),
                        effective_to: button.getAttribute("data-to"),
                        status: button.getAttribute("data-status"),
                        notes: button.getAttribute("data-notes"),
                        "config[maximum_accuracy_meters]": button.getAttribute("data-accuracy"),
                        "config[live_photo_required]": button.getAttribute("data-photo"),
                        "config[check_in_photo_required]": button.getAttribute("data-checkin-photo"),
                        "config[check_out_photo_required]": button.getAttribute("data-checkout-photo"),
                        "config[allow_remote_without_request]": button.getAttribute("data-remote-without-request")
                    });
                }
            });

            if (backdrop) backdrop.addEventListener("click", closeDrawer);
            if (form) {
                form.addEventListener("submit", submit);
                form.addEventListener("change", function (event) {
                    if (event.target && event.target.hasAttribute("data-es-capacity-department")) {
                        filterCapacityDesignations();
                    }
                });
            }

            document.addEventListener("keydown", function (event) {
                if (event.key === "Escape" && drawer && !drawer.hidden) {
                    closeDrawer();
                }
            });

            var savedTab = "";
            try { savedTab = sessionStorage.getItem("hrms_employee_setup_tab") || ""; } catch (e) {}
            if (savedTab) {
                var savedButton = root.querySelector('[data-es-tab="' + savedTab.replace(/"/g, "") + '"]');
                if (savedButton) activateTab(savedButton);
            }

            refreshIcons();
        })();
    </script>
</section>
