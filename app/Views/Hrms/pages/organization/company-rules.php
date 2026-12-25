<?php
/**
 * HRMS Company Rules partial
 * File: app/Views/Hrms/pages/company-rules.php
 * PHP 7.4 compatible. DB-driven from HRMS_OrganizationController.
 */

if (!function_exists('esc')) {
    function esc($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
}

if (!function_exists('hrms_org_cfg')) {
    function hrms_org_cfg(array $rule, string $key, $default = '') {
        $cfg = isset($rule['config']) && is_array($rule['config']) ? $rule['config'] : [];
        return array_key_exists($key, $cfg) ? $cfg[$key] : $default;
    }
}

if (!function_exists('hrms_org_cfg_path')) {
    function hrms_org_cfg_path(array $rule, string $path, $default = '') {
        $cfg = isset($rule['config']) && is_array($rule['config']) ? $rule['config'] : [];
        $parts = explode('.', $path);
        $value = $cfg;
        foreach ($parts as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }
}

if (!function_exists('hrms_org_first_cfg')) {
    function hrms_org_first_cfg(array $rule, array $keys, $default = '') {
        foreach ($keys as $key) {
            if (strpos($key, '.') !== false) {
                $value = hrms_org_cfg_path($rule, $key, null);
            } else {
                $value = hrms_org_cfg($rule, $key, null);
            }
            if ($value !== null && $value !== '') {
                return $value;
            }
        }
        return $default;
    }
}

if (!function_exists('hrms_org_date')) {
    function hrms_org_date($value) {
        $ts = strtotime((string) $value);
        return $ts ? date('M d, Y', $ts) : 'Not set';
    }
}

if (!function_exists('hrms_org_scope_label')) {
    function hrms_org_scope_label(array $set) {
        $scope = (string) ($set['scope_type'] ?? 'company');
        if ($scope === 'branch' && !empty($set['branch_name'])) {
            return 'Branch: ' . $set['branch_name'];
        }
        if ($scope === 'department' && !empty($set['department_name'])) {
            return 'Department: ' . $set['department_name'];
        }
        if ($scope === 'designation' && !empty($set['designation_name'])) {
            return 'Designation: ' . $set['designation_name'];
        }
        if ($scope === 'employee' && !empty($set['employee_name'])) {
            return 'Employee: ' . $set['employee_name'];
        }
        return ucwords(str_replace('_', ' ', $scope));
    }
}

if (!function_exists('hrms_org_render_rule_table')) {
    function hrms_org_render_rule_table(array $rules, $title = 'Saved Rules') {
        ob_start();
        ?>
        <div class="org-card org-list-card">
            <div class="org-card-head">
                <div>
                    <h3><?= esc($title); ?></h3>
                    <span><?= count($rules); ?> record<?= count($rules) === 1 ? '' : 's'; ?></span>
                </div>
            </div>
            <div class="org-card-body org-table-wrap">
                <?php if (empty($rules)): ?>
                    <div class="org-empty">No saved records.</div>
                <?php else: ?>
                    <table class="org-table">
                        <thead>
                            <tr>
                                <th>Rule</th>
                                <th>Scope</th>
                                <th>Effective</th>
                                <th>Status</th>
                                <th class="org-actions-col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rules as $rule): ?>
                                <tr data-org-row="rule" data-org-id="<?= (int) ($rule['id'] ?? 0); ?>">
                                    <td>
                                        <strong><?= esc($rule['rule_name'] ?? 'Untitled'); ?></strong>
                                        <small><?= esc($rule['rule_code'] ?? ''); ?></small>
                                    </td>
                                    <td><?= esc($rule['rule_set_name'] ?? '-'); ?></td>
                                    <td><?= esc(hrms_org_date($rule['effective_from'] ?? null)); ?></td>
                                    <td>
                                        <span class="org-badge <?= esc($rule['status'] ?? 'active'); ?>">
                                            <?= esc(ucwords((string) ($rule['status'] ?? 'active'))); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="org-row-actions">
                                            <button type="button" class="org-icon-btn" data-org-action="edit" data-org-kind="rule" data-org-id="<?= (int) ($rule['id'] ?? 0); ?>" title="Edit" aria-label="Edit"><i data-lucide="pencil"></i></button>
                                            <button type="button" class="org-icon-btn org-danger-btn" data-org-action="archive" data-org-kind="rule" data-org-id="<?= (int) ($rule['id'] ?? 0); ?>" title="Archive" aria-label="Archive"><i data-lucide="trash-2"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

$ruleSets = is_array($rule_sets ?? null) ? $rule_sets : [];
$rulesByType = is_array($rules_by_type ?? null) ? $rules_by_type : [];
$auditLogs = is_array($audit_logs ?? null) ? $audit_logs : [];
$stats = is_array($stats ?? null) ? $stats : [];
$lookups = is_array($lookups ?? null) ? $lookups : [];
$endpoints = is_array($organization_endpoints ?? null) ? $organization_endpoints : [];
$branches = is_array($lookups['branches'] ?? null) ? $lookups['branches'] : [];
$departments = is_array($lookups['departments'] ?? null) ? $lookups['departments'] : [];
$designations = is_array($lookups['designations'] ?? null) ? $lookups['designations'] : [];
$employees = is_array($lookups['employees'] ?? null) ? $lookups['employees'] : [];

$companyRules = $rulesByType['company_policy'] ?? [];
$payrollRules = $rulesByType['payroll_policy'] ?? [];
$defaultRuleSetId = (int) ($ruleSets[0]['id'] ?? 0);
$activeCompanyRule = $companyRules[0] ?? [];
$activePayrollRule = $payrollRules[0] ?? [];

$salaryDay = hrms_org_first_cfg($activePayrollRule, ['salary_day', 'salary_payment.salary_day'], 15);
$lockDay = hrms_org_first_cfg($activePayrollRule, ['attendance_lock_day', 'attendance_lock.lock_after_day'], 7);
$workMinutes = hrms_org_first_cfg($activeCompanyRule, ['standard_daily_minutes', 'working_day.standard_daily_minutes'], 540);
$graceMinutes = hrms_org_first_cfg($activeCompanyRule, ['grace_minutes', 'working_day.grace_minutes'], 15);

$recordsJson = json_encode([
    'ruleSets' => $ruleSets,
    'companyRules' => $companyRules,
    'payrollRules' => $payrollRules,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
$endpointsJson = json_encode($endpoints, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
?>

<section class="org-page org-company-page" data-org-page="company-rules">
    <style>
.org-page {
    --org-font: "Outfit", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    --org-card: var(--ems-surface);
    --org-soft: var(--ems-surface-soft);
    --org-text: var(--ems-text);
    --org-deep: var(--ems-text-deep);
    --org-muted: var(--ems-muted);
    --org-border: var(--ems-border);
    --org-border-card: var(--ems-border-card);
    --org-border-control: var(--ems-border-control);
    --org-border-control-hover: var(--ems-border-control-hover);
    --org-control-bg: var(--ems-control-bg);
    --org-control-hover-bg: var(--ems-control-hover-bg);
    --org-primary: var(--ems-primary);
    --org-primary-gradient: var(--ems-primary-gradient);
    --org-green: var(--ems-green);
    --org-red: var(--ems-red);
    --org-orange: var(--ems-orange);
    --org-blue: var(--ems-blue);
    --org-shadow: var(--ems-shadow-card);
    --org-shadow-hover: var(--ems-shadow-card-hover);
    --org-focus: var(--ems-shadow-focus);
    --org-radius-chip: 5px;
    --org-radius-control: 6px;
    --org-radius-card: 8px;
    width: 100%;
    max-width: 100%;
    min-width: 0;
    display: grid;
    gap: 0.875rem;
    color: var(--org-text);
    font-family: var(--org-font);
    overflow-x: hidden;
}

.org-page,
.org-page * {
    box-sizing: border-box;
    min-width: 0;
}

.org-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.875rem;
    max-width: 100%;
    border: 1px solid var(--org-border-card);
    border-radius: var(--org-radius-card);
    background: var(--org-card);
    box-shadow: var(--org-shadow);
    padding: 1rem;
}

.org-title h1 {
    margin: 0;
    color: var(--org-deep);
    font-size: clamp(1.25rem, 2vw, 1.65rem);
    font-weight: 600;
    letter-spacing: -0.03em;
    line-height: 1.12;
}

.org-title p {
    margin: 0.375rem 0 0;
    color: var(--org-muted);
    font-size: 0.8125rem;
    font-weight: 500;
    line-height: 1.45;
}

.org-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 0.625rem;
    flex-wrap: wrap;
    min-width: 0;
}

.org-btn,
.org-tab {
    min-height: 2.5rem;
    border: 1px solid var(--org-border-control);
    border-radius: var(--org-radius-control);
    background: var(--org-card);
    color: var(--org-deep);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 0 0.875rem;
    font-size: 0.8125rem;
    font-weight: 500;
    line-height: 1.2;
    cursor: pointer;
    transition: background 0.18s ease, border-color 0.18s ease, color 0.18s ease, transform 0.18s ease;
    text-decoration: none;
    white-space: nowrap;
}

.org-btn:hover,
.org-tab:hover,
.org-icon-btn:hover {
    transform: translateY(-1px);
    border-color: var(--org-border-control-hover);
    background: var(--org-control-hover-bg);
}

.org-btn-primary,
.org-tab.is-active {
    border-color: transparent;
    background: var(--org-primary-gradient);
    color: var(--ems-surface);
    box-shadow: var(--ems-shadow-pro);
}

.org-btn svg,
.org-tab svg {
    width: 1rem;
    height: 1rem;
    flex: 0 0 auto;
}

.org-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0.75rem;
    max-width: 100%;
}

.org-stat {
    min-height: 6.25rem;
    padding: 1rem;
    border: 1px solid var(--org-border-card);
    border-radius: var(--org-radius-card);
    background: var(--org-card);
    box-shadow: var(--org-shadow);
    overflow: hidden;
    position: relative;
    transition: background 0.18s ease, border-color 0.18s ease, transform 0.18s ease, box-shadow 0.18s ease;
    cursor: pointer;
}

.org-stat:hover {
    transform: translateY(-2px);
    box-shadow: var(--org-shadow-hover);
}

.org-stat::after {
    content: "";
    position: absolute;
    right: -2rem;
    top: -2.5rem;
    width: 7rem;
    height: 7rem;
    border-radius: var(--org-radius-card);
    background: color-mix(in srgb, var(--org-primary) 7%, transparent);
    pointer-events: none;
    transform: rotate(12deg);
}

.org-stat:nth-child(2)::after { background: color-mix(in srgb, var(--org-green) 7%, transparent); }
.org-stat:nth-child(3)::after { background: color-mix(in srgb, var(--org-orange) 8%, transparent); }
.org-stat:nth-child(4)::after { background: color-mix(in srgb, var(--org-blue) 7%, transparent); }

.org-stat span {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    gap: 0.5625rem;
    color: var(--org-muted);
    font-size: 0.75rem;
    font-weight: 500;
    line-height: 1.35;
}

.org-stat span i,
.org-stat span svg {
    width: 2.25rem;
    height: 2.25rem;
    padding: 0.5625rem;
    border-radius: var(--org-radius-control);
    color: var(--org-primary);
    background: color-mix(in srgb, var(--org-primary) 10%, var(--org-card));
    flex: 0 0 auto;
}

.org-stat:nth-child(2) span svg { color: var(--org-green); background: color-mix(in srgb, var(--org-green) 10%, var(--org-card)); }
.org-stat:nth-child(3) span svg { color: var(--org-orange); background: color-mix(in srgb, var(--org-orange) 11%, var(--org-card)); }
.org-stat:nth-child(4) span svg { color: var(--org-blue); background: color-mix(in srgb, var(--org-blue) 10%, var(--org-card)); }

.org-stat strong {
    position: relative;
    z-index: 1;
    display: block;
    margin-top: 0.75rem;
    color: var(--org-deep);
    font-size: 1.625rem;
    font-weight: 600;
    letter-spacing: -0.04em;
    line-height: 1;
}

.org-stat small {
    position: relative;
    z-index: 1;
    display: block;
    margin-top: 0.375rem;
    color: var(--org-muted);
    font-size: 0.75rem;
    font-weight: 500;
    line-height: 1.35;
}

.org-workspace {
    width: 100%;
    max-width: 100%;
    min-width: 0;
    border: 1px solid var(--org-border-card);
    border-radius: var(--org-radius-card);
    background: var(--org-card);
    box-shadow: var(--org-shadow);
    overflow: hidden;
}

.org-tabs,
.org-top-nav {
    position: sticky;
    top: 0;
    z-index: 3;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
    padding: 0.75rem;
    border-bottom: 1px solid var(--org-border);
    background: var(--org-card);
    max-width: 100%;
    overflow: visible;
}

.org-tab {
    flex: 1 1 9rem;
    color: var(--org-muted);
    text-align: center;
    white-space: normal;
}

.org-tab:hover { color: var(--org-deep); }

.org-panel {
    display: none;
    padding: 0.875rem;
    max-width: 100%;
}

.org-panel.is-active { display: block; }

.org-grid {
    min-width: 0;
    height: clamp(31.25rem, calc(100vh - 22.5rem), 41.25rem);
    min-height: 31.25rem;
    display: grid;
    grid-template-columns: minmax(0, 1.15fr) minmax(20rem, 0.85fr);
    gap: 0.875rem;
    align-items: stretch;
    max-width: 100%;
}

.org-card {
    min-width: 0;
    min-height: 0;
    height: 100%;
    border: 1px solid var(--org-border-card);
    border-radius: var(--org-radius-card);
    background: var(--org-card);
    box-shadow: var(--org-shadow);
    overflow: hidden;
    max-width: 100%;
    display: flex;
    flex-direction: column;
}

.org-card-head {
    flex: 0 0 auto;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.875rem 1rem;
    border-bottom: 1px solid var(--org-border);
    background: var(--org-soft);
    flex-wrap: wrap;
}

.org-card-head h3 {
    margin: 0;
    color: var(--org-deep);
    font-size: 0.9rem;
    font-weight: 600;
    letter-spacing: -0.01em;
}

.org-card-head span {
    display: block;
    margin-top: 0.25rem;
    color: var(--org-muted);
    font-size: 0.75rem;
    font-weight: 500;
}

.org-card-body {
    flex: 1 1 auto;
    min-height: 0;
    padding: 0.875rem;
    max-width: 100%;
    overflow-y: auto;
    overflow-x: auto;
    scrollbar-width: thin;
    scrollbar-color: var(--org-border-control-hover) transparent;
}

.org-table-wrap {
    width: 100%;
    max-width: 100%;
    min-height: 0;
    overflow-x: auto;
    overflow-y: auto;
}

.org-table {
    width: 100%;
    min-width: 38rem;
    border-collapse: collapse;
    table-layout: fixed;
}

.org-table th {
    padding: 0.625rem 0.75rem;
    background: var(--org-soft);
    color: var(--org-muted);
    font-size: 0.72rem;
    font-weight: 600;
    text-align: left;
    line-height: 1.3;
    white-space: normal;
    overflow-wrap: anywhere;
    position: sticky;
    top: 0;
    z-index: 1;
}

.org-table td {
    padding: 0.6875rem 0.75rem;
    border-top: 1px solid var(--org-border);
    font-size: 0.8125rem;
    font-weight: 400;
    line-height: 1.45;
    vertical-align: middle;
    word-break: break-word;
    overflow-wrap: anywhere;
    color: var(--org-text);
}

.org-table td strong {
    display: block;
    color: var(--org-deep);
    font-size: 0.8125rem;
    font-weight: 600;
    line-height: 1.35;
}

.org-table td small {
    display: block;
    margin-top: 0.1875rem;
    color: var(--org-muted);
    font-size: 0.72rem;
    font-weight: 500;
    overflow-wrap: anywhere;
}

.org-actions-col { width: 6rem; text-align: right !important; }
.org-actions-cell { text-align: right; }

.org-row-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 0.4375rem;
    flex-wrap: wrap;
}

.org-icon-btn {
    width: 2.125rem;
    height: 2.125rem;
    min-width: 2.125rem;
    border: 1px solid var(--org-border-control);
    border-radius: var(--org-radius-control);
    background: var(--org-card);
    color: var(--org-deep);
    display: inline-grid;
    place-items: center;
    cursor: pointer;
    transition: background 0.18s ease, border-color 0.18s ease, color 0.18s ease, transform 0.18s ease;
}

.org-icon-btn:hover { color: var(--org-primary); }
.org-icon-btn svg { width: 0.95rem; height: 0.95rem; }

.org-danger-btn {
    color: var(--org-red);
    background: color-mix(in srgb, var(--org-red) 7%, var(--org-card));
    border-color: color-mix(in srgb, var(--org-red) 18%, var(--org-border));
}

.org-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 1.5rem;
    border-radius: var(--org-radius-chip);
    padding: 0 0.5rem;
    font-size: 0.7rem;
    font-weight: 500;
    color: var(--org-green);
    background: color-mix(in srgb, var(--org-green) 12%, var(--org-card));
    text-transform: capitalize;
    white-space: nowrap;
}

.org-badge.inactive,
.org-badge.archived {
    color: var(--org-red);
    background: color-mix(in srgb, var(--org-red) 10%, var(--org-card));
}

.org-badge.draft {
    color: var(--org-orange);
    background: color-mix(in srgb, var(--org-orange) 12%, var(--org-card));
}

.org-form {
    display: grid;
    gap: 0.75rem;
    max-width: 100%;
}

.org-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.75rem;
    max-width: 100%;
}

.org-field.full { grid-column: 1 / -1; }

.org-field label {
    display: block;
    margin-bottom: 0.375rem;
    color: var(--org-muted);
    font-size: 0.75rem;
    font-weight: 500;
    line-height: 1.35;
}

.org-input,
.org-select,
.org-textarea {
    width: 100%;
    max-width: 100%;
    min-height: 2.5rem;
    border: 1px solid var(--org-border-control);
    border-radius: var(--org-radius-control);
    background: var(--org-control-bg);
    color: var(--org-deep);
    padding: 0 0.75rem;
    font-size: 0.8125rem;
    font-weight: 400;
    outline: 0;
}

.org-textarea {
    min-height: 4.875rem;
    padding: 0.6875rem 0.75rem;
    resize: vertical;
    line-height: 1.45;
}

.org-input:focus,
.org-select:focus,
.org-textarea:focus {
    border-color: var(--org-primary);
    box-shadow: var(--org-focus);
    background: var(--org-card);
}

.org-form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 0.5625rem;
    margin-top: 0.125rem;
    flex-wrap: wrap;
}

.org-empty {
    min-height: 12rem;
    display: grid;
    place-items: center;
    padding: 1rem;
    border: 1px dashed var(--org-border-card);
    border-radius: var(--org-radius-card);
    background: var(--org-soft);
    color: var(--org-muted);
    font-size: 0.8125rem;
    font-weight: 500;
    text-align: center;
}

.org-form.is-editing {
    border: 1px solid color-mix(in srgb, var(--org-primary) 22%, var(--org-border-card));
    border-radius: var(--org-radius-card);
    padding: 0.75rem;
    background: color-mix(in srgb, var(--org-primary) 3%, transparent);
}

.org-edit-note {
    margin: 0 0 0.5rem;
    color: var(--org-primary);
    font-size: 0.75rem;
    font-weight: 600;
}

.org-toast {
    position: fixed;
    right: 1.5rem;
    bottom: 1.5rem;
    z-index: 10020;
    display: none;
    max-width: min(22.5rem, calc(100vw - 2rem));
    padding: 0.75rem 0.875rem;
    border: 1px solid var(--org-border-card);
    border-radius: var(--org-radius-card);
    background: var(--org-card);
    box-shadow: var(--org-shadow-hover);
    font-size: 0.8125rem;
    font-weight: 500;
    color: var(--org-deep);
}

.org-toast.is-visible { display: block; }
.org-toast.is-error { color: var(--org-red); }

.org-scope-preview {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.625rem;
}

.org-scope-chip {
    padding: 0.75rem;
    border: 1px solid var(--org-border-card);
    border-radius: var(--org-radius-card);
    background: var(--org-soft);
}

.org-scope-chip span {
    display: block;
    color: var(--org-muted);
    font-size: 0.72rem;
    font-weight: 500;
}

.org-scope-chip strong {
    display: block;
    margin-top: 0.25rem;
    color: var(--org-deep);
    font-size: 0.8125rem;
    font-weight: 600;
}

.org-hidden { display: none !important; }

@media (max-width: 1180px) {
    .org-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .org-grid { grid-template-columns: 1fr; height: auto; min-height: 0; }
    .org-card { height: auto; min-height: 26.25rem; max-height: 38.75rem; }
}

@media (max-width: 720px) {
    .org-page { gap: 0.75rem; }
    .org-head { align-items: stretch; flex-direction: column; padding: 0.875rem; }
    .org-actions { justify-content: flex-start; }
    .org-actions .org-btn { flex: 1 1 auto; }
    .org-stats { grid-template-columns: 1fr; }
    .org-stat { min-height: 5.75rem; }
    .org-workspace { overflow: hidden; }
    .org-tabs,
    .org-top-nav { overflow-x: auto; flex-wrap: nowrap; scrollbar-width: none; }
    .org-tabs::-webkit-scrollbar,
    .org-top-nav::-webkit-scrollbar { display: none; }
    .org-tab { flex: 0 0 auto; min-width: 9.5rem; }
    .org-panel { padding: 0.75rem; }
    .org-grid { display: grid; grid-template-columns: 1fr; gap: 0.75rem; }
    .org-card { min-height: 23.75rem; max-height: 38.75rem; }
    .org-card-body { padding: 0.75rem; }
    .org-form-grid,
    .org-scope-preview { grid-template-columns: 1fr; }
    .org-table { min-width: 0; }
    .org-table thead { display: none; }
    .org-table,
    .org-table tbody,
    .org-table tr,
    .org-table td { display: block; width: 100%; }
    .org-table tr {
        border: 1px solid var(--org-border-card);
        border-radius: var(--org-radius-card);
        margin-bottom: 0.625rem;
        padding: 0.5rem;
        background: var(--org-card);
    }
    .org-table td {
        border-top: 0;
        padding: 0.45rem 0.5rem;
        text-align: left !important;
    }
    .org-table td[data-label]::before {
        content: attr(data-label);
        display: block;
        margin-bottom: 0.1875rem;
        color: var(--org-muted);
        font-size: 0.6875rem;
        font-weight: 600;
    }
    .org-actions-col,
    .org-actions-cell { text-align: left !important; }
    .org-row-actions { justify-content: flex-start; }
    .org-form-actions { flex-direction: column; }
    .org-form-actions .org-btn { width: 100%; }
}
</style>


    <header class="org-head">
        <div class="org-title">
            <h1>Company Rules</h1>
            <p>Default workday and payroll cycle rules used by attendance and payroll.</p>
        </div>
        <div class="org-actions">
            <button type="button" class="org-btn" data-org-tab-target="scope"><i data-lucide="git-branch"></i>Policy Scope</button>
            <button type="button" class="org-btn org-btn-primary" data-org-tab-target="payroll"><i data-lucide="wallet-cards"></i>Payroll Cycle</button>
        </div>
    </header>

    <div class="org-stats">
        <article class="org-stat" data-org-tab-target="workday"><span><i data-lucide="timer"></i>Work Minutes</span><strong><?= esc($workMinutes); ?></strong><small>Default daily target</small></article>
        <article class="org-stat" data-org-tab-target="workday"><span><i data-lucide="clock-3"></i>Grace Minutes</span><strong><?= esc($graceMinutes); ?></strong><small>Default late grace</small></article>
        <article class="org-stat" data-org-tab-target="payroll"><span><i data-lucide="calendar-clock"></i>Salary Day</span><strong><?= esc($salaryDay); ?></strong><small>Payroll payment date</small></article>
        <article class="org-stat" data-org-tab-target="payroll"><span><i data-lucide="lock-keyhole"></i>Lock Day</span><strong><?= esc($lockDay); ?></strong><small>Attendance correction cut-off</small></article>
    </div>

    <article class="org-workspace">
        <nav class="org-top-nav" aria-label="Company rule sections">
            <button type="button" class="org-tab is-active" data-org-tab="workday"><i data-lucide="briefcase-business"></i>Workday Rules</button>
            <button type="button" class="org-tab" data-org-tab="payroll"><i data-lucide="wallet-cards"></i>Payroll Cycle</button>
            <button type="button" class="org-tab" data-org-tab="scope"><i data-lucide="git-branch"></i>Policy Scope</button>
            <button type="button" class="org-tab" data-org-tab="audit"><i data-lucide="history"></i>Change History</button>
        </nav>

        <div class="org-panel is-active" data-org-panel="workday">
            <div class="org-grid">
                <?= hrms_org_render_rule_table($companyRules, 'Saved Workday Rules'); ?>
                <div class="org-card">
                    <div class="org-card-head"><div><h3>Workday Rule Form</h3><span>Used for full-day, half-day and late calculation.</span></div></div>
                    <div class="org-card-body">
                        <form class="org-form" data-org-form="rule">
                            <input type="hidden" name="id" value="">
                            <input type="hidden" name="rule_code" value="">
                            <input type="hidden" name="rule_type" value="company_policy">
                            <div class="org-form-grid">
                                <div class="org-field"><label>Policy Scope</label><select class="org-select" name="rule_set_id" required><?php foreach ($ruleSets as $set): ?><option value="<?= (int) $set['id']; ?>" <?= (int) $set['id'] === $defaultRuleSetId ? 'selected' : ''; ?>><?= esc($set['rule_set_name']); ?></option><?php endforeach; ?></select></div>
                                <div class="org-field"><label>Rule Name</label><input class="org-input" name="rule_name" required placeholder="Default Workday Rule"></div>
                                <div class="org-field"><label>Default Check-In</label><input class="org-input" type="time" name="config[default_check_in]" value="09:00"></div>
                                <div class="org-field"><label>Default Check-Out</label><input class="org-input" type="time" name="config[default_check_out]" value="18:00"></div>
                                <div class="org-field"><label>Break Minutes</label><input class="org-input" type="number" name="config[default_break_minutes]" min="0" value="60"></div>
                                <div class="org-field"><label>No-Punch Result</label><select class="org-select" name="config[auto_mark_absent]"><option value="1">Mark Absent</option><option value="0">Mark Missed Punch</option></select></div>
                                <div class="org-field"><label>Full-Day Minimum</label><input class="org-input" type="number" name="config[full_day_minimum_minutes]" min="1" value="480"></div>
                                <div class="org-field"><label>Half-Day Minimum</label><input class="org-input" type="number" name="config[half_day_minimum_minutes]" min="1" value="270"></div>
                                <div class="org-field"><label>Grace Minutes</label><input class="org-input" type="number" name="config[grace_minutes]" min="0" value="15"></div>
                                <div class="org-field"><label>Status</label><select class="org-select" name="status"><option value="active">Active</option><option value="draft">Draft</option><option value="inactive">Inactive</option></select></div>
                                <div class="org-field full"><label>Notes</label><textarea class="org-textarea" name="notes"></textarea></div>
                            </div>
                            <div class="org-form-actions"><button type="reset" class="org-btn">Clear</button><button type="submit" class="org-btn org-btn-primary">Save Workday Rule</button></div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="org-panel" data-org-panel="payroll">
            <div class="org-grid">
                <?= hrms_org_render_rule_table($payrollRules, 'Saved Payroll Cycles'); ?>
                <div class="org-card">
                    <div class="org-card-head"><div><h3>Payroll Cycle Form</h3><span>HRMS prepares payroll input. ERP handles payment/statutory processing.</span></div></div>
                    <div class="org-card-body">
                        <form class="org-form" data-org-form="rule">
                            <input type="hidden" name="id" value="">
                            <input type="hidden" name="rule_code" value="">
                            <input type="hidden" name="rule_type" value="payroll_policy">
                            <div class="org-form-grid">
                                <div class="org-field"><label>Policy Scope</label><select class="org-select" name="rule_set_id" required><?php foreach ($ruleSets as $set): ?><option value="<?= (int) $set['id']; ?>" <?= (int) $set['id'] === $defaultRuleSetId ? 'selected' : ''; ?>><?= esc($set['rule_set_name']); ?></option><?php endforeach; ?></select></div>
                                <div class="org-field"><label>Rule Name</label><input class="org-input" name="rule_name" required placeholder="Monthly Payroll Cycle"></div>
                                <div class="org-field"><label>Attendance Start Day</label><input class="org-input" type="number" name="config[attendance_start_day]" min="1" max="28" value="1"></div>
                                <div class="org-field"><label>Attendance Lock Day</label><input class="org-input" type="number" name="config[attendance_lock_day]" min="1" max="28" value="7"></div>
                                <div class="org-field"><label>Payroll Prepare Day</label><input class="org-input" type="number" name="config[processing_day]" min="1" max="28" value="10"></div>
                                <div class="org-field"><label>Salary Day</label><input class="org-input" type="number" name="config[salary_day]" min="1" max="28" value="15"></div>
                                <div class="org-field"><label>Salary Day Holiday</label><select class="org-select" name="config[holiday_action]"><option value="previous_working_day">Previous Working Day</option><option value="next_working_day">Next Working Day</option><option value="same_day">Same Day</option><option value="manual">Manual Review</option></select></div>
                                <div class="org-field"><label>ERP Handoff</label><select class="org-select" name="config[erp_handoff_enabled]"><option value="1">Enabled</option><option value="0">Disabled</option></select></div>
                                <div class="org-field"><label>Status</label><select class="org-select" name="status"><option value="active">Active</option><option value="draft">Draft</option><option value="inactive">Inactive</option></select></div>
                                <div class="org-field full"><label>Notes</label><textarea class="org-textarea" name="notes"></textarea></div>
                            </div>
                            <div class="org-form-actions"><button type="reset" class="org-btn">Clear</button><button type="submit" class="org-btn org-btn-primary">Save Payroll Cycle</button></div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="org-panel" data-org-panel="scope">
            <div class="org-grid">
                <div class="org-card org-list-card">
                    <div class="org-card-head"><div><h3>Saved Policy Scopes</h3><span><?= count($ruleSets); ?> record<?= count($ruleSets) === 1 ? '' : 's'; ?></span></div></div>
                    <div class="org-card-body org-table-wrap">
                        <?php if (empty($ruleSets)): ?>
                            <div class="org-empty">No policy scopes.</div>
                        <?php else: ?>
                            <table class="org-table">
                                <thead><tr><th>Name</th><th>Applies To</th><th>Priority</th><th>Effective</th><th>Status</th><th class="org-actions-col">Actions</th></tr></thead>
                                <tbody>
                                    <?php foreach ($ruleSets as $set): ?>
                                        <tr data-org-row="rule-set" data-org-id="<?= (int) $set['id']; ?>" data-scope-type="<?= esc($set['scope_type'] ?? 'company'); ?>">
                                            <td><strong><?= esc($set['rule_set_name'] ?? 'Untitled'); ?></strong><small><?= esc($set['rule_set_code'] ?? ''); ?></small></td>
                                            <td><?= esc(hrms_org_scope_label($set)); ?></td>
                                            <td><?= (int) ($set['priority'] ?? 0); ?></td>
                                            <td><?= esc(hrms_org_date($set['effective_from'] ?? null)); ?></td>
                                            <td><span class="org-badge <?= esc($set['status'] ?? 'active'); ?>"><?= esc(ucwords((string) ($set['status'] ?? 'active'))); ?></span></td>
                                            <td><div class="org-row-actions"><button type="button" class="org-icon-btn" data-org-action="edit" data-org-kind="rule-set" data-org-id="<?= (int) $set['id']; ?>" title="Edit" aria-label="Edit"><i data-lucide="pencil"></i></button><button type="button" class="org-icon-btn org-danger-btn" data-org-action="archive" data-org-kind="rule-set" data-org-id="<?= (int) $set['id']; ?>" title="Archive" aria-label="Archive"><i data-lucide="trash-2"></i></button></div></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="org-card">
                    <div class="org-card-head"><div><h3>Policy Scope Form</h3><span>Higher priority wins. Default priorities favor Employee → Designation → Department → Branch → Company.</span></div></div>
                    <div class="org-card-body">
                        <form class="org-form" data-org-form="rule-set">
                            <input type="hidden" name="id" value="">
                            <div class="org-form-grid">
                                <div class="org-field"><label>Scope Name</label><input class="org-input" name="rule_set_name" required placeholder="Default Company Policy"></div>
                                <div class="org-field"><label>Scope Code</label><input class="org-input" name="rule_set_code" placeholder="Auto if empty"></div>
                                <div class="org-field"><label>Applies To</label><select class="org-select" name="scope_type" data-scope-type><option value="company">Company</option><option value="branch">Branch</option><option value="department">Department</option><option value="designation">Designation</option><option value="employee">Employee</option></select></div>
                                <div class="org-field"><label>Priority</label><input class="org-input" type="number" name="priority" value="10"></div>
                                <div class="org-field" data-scope-field="branch"><label>Branch</label><select class="org-select" name="branch_id"><option value="">All Branches</option><?php foreach ($branches as $row): ?><option value="<?= esc(\App\Services\HRMS\Authorization\FactorBranchId::normalize($row['id'] ?? '')); ?>"><?= esc($row['branch_name']); ?></option><?php endforeach; ?></select></div>
                                <div class="org-field" data-scope-field="department"><label>Department</label><select class="org-select" name="department_id"><option value="">All Departments</option><?php foreach ($departments as $row): ?><option value="<?= (int) $row['id']; ?>"><?= esc($row['department_name']); ?></option><?php endforeach; ?></select></div>
                                <div class="org-field" data-scope-field="designation"><label>Designation</label><select class="org-select" name="designation_id"><option value="">All Designations</option><?php foreach ($designations as $row): ?><option value="<?= (int) $row['id']; ?>"><?= esc($row['designation_name']); ?></option><?php endforeach; ?></select></div>
                                <div class="org-field" data-scope-field="employee"><label>Employee</label><select class="org-select" name="user_id"><option value="">Select Employee</option><?php foreach ($employees as $row): ?><option value="<?= (int) $row['id']; ?>"><?= esc(($row['employee_code'] ?? '') . ' - ' . ($row['display_name'] ?? '')); ?></option><?php endforeach; ?></select></div>
                                <div class="org-field"><label>Effective From</label><input class="org-input" type="date" name="effective_from" value="<?= esc(date('Y-m-d')); ?>"></div>
                                <div class="org-field"><label>Effective To</label><input class="org-input" type="date" name="effective_to"></div>
                                <div class="org-field"><label>Status</label><select class="org-select" name="status"><option value="active">Active</option><option value="draft">Draft</option><option value="inactive">Inactive</option></select></div>
                                <div class="org-field full"><label>Notes</label><textarea class="org-textarea" name="notes"></textarea></div>
                            </div>
                            <div class="org-form-actions"><button type="reset" class="org-btn">Clear</button><button type="submit" class="org-btn org-btn-primary">Save Policy Scope</button></div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="org-panel" data-org-panel="audit">
            <div class="org-card">
                <div class="org-card-head"><div><h3>Recent Changes</h3><span>System-generated rule audit trail.</span></div></div>
                <div class="org-card-body org-table-wrap">
                    <?php if (empty($auditLogs)): ?>
                        <div class="org-empty">No change history.</div>
                    <?php else: ?>
                        <table class="org-table">
                            <thead><tr><th>Action</th><th>Changed By</th><th>Date</th><th>Reason</th></tr></thead>
                            <tbody>
                                <?php foreach ($auditLogs as $log): ?>
                                    <tr>
                                        <td><strong><?= esc(ucwords(str_replace('_', ' ', (string) ($log['action_type'] ?? '-')))); ?></strong></td>
                                        <td><?= esc($log['changed_by_name'] ?? 'System'); ?></td>
                                        <td><?= esc(hrms_org_date($log['changed_at'] ?? null)); ?></td>
                                        <td><?= esc($log['reason'] ?? '-'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </article>

    <div class="org-toast" data-org-toast></div>
    <script type="application/json" data-org-records><?= $recordsJson ?: '{}'; ?></script>
    <script type="application/json" data-org-endpoints><?= $endpointsJson ?: '{}'; ?></script>
    <script>
        (function(){
            const root = document.currentScript.closest('[data-org-page]');
            if (!root) return;
            const endpointsNode = root.querySelector('[data-org-endpoints]');
            const recordsNode = root.querySelector('[data-org-records]');
            const endpoints = endpointsNode ? JSON.parse(endpointsNode.textContent || '{}') : {};
            const records = recordsNode ? JSON.parse(recordsNode.textContent || '{}') : {};
            const toast = root.querySelector('[data-org-toast]');
            const index = { rule:{}, ruleSet:{}, calendar:{}, profile:{} };

            function showToast(msg, err) {
                if (!toast) {
            if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === 'function') { window.HRMS_ADMIN.showToast(msg, err ? 'error' : 'success'); }
            else { console[err ? 'error' : 'log'](msg); }
            return;
        }
                toast.textContent = msg;
                toast.className = 'org-toast is-visible' + (err ? ' is-error' : '');
                clearTimeout(showToast.t);
                showToast.t = setTimeout(function(){ toast.className = 'org-toast'; }, 3200);
            }

            function activate(name) {
                if (!name) return;
                root.querySelectorAll('[data-org-tab]').forEach(function(btn){ btn.classList.toggle('is-active', btn.dataset.orgTab === name); });
                root.querySelectorAll('[data-org-panel]').forEach(function(panel){ panel.classList.toggle('is-active', panel.dataset.orgPanel === name); });
            }

            function eachRecord(value) {
                if (Array.isArray(value)) { value.forEach(eachRecord); return; }
                if (!value || typeof value !== 'object') return;
                const id = String(value.id || '');
                if (!id) { Object.keys(value).forEach(function(k){ eachRecord(value[k]); }); return; }
                if (value.rule_type) index.rule[id] = value;
                else if (value.rule_set_name) index.ruleSet[id] = value;
                else if (value.event_name) index.calendar[id] = value;
                else if (value.profile_name) index.profile[id] = value;
            }
            eachRecord(records);

            function reloadPage() {
                setTimeout(function(){
                    if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === 'function') window.HRMS_ADMIN.renderCurrentRoute();
                    else location.reload();
                }, 650);
            }

            function appendHrmsAuthToUrl(url) {
                if (!url) return url;
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.appendAuthQuery === 'function') {
                    return window.HRMS_ADMIN.appendAuthQuery(url);
                }
                const out = new URL(url, window.location.origin);
                const current = new URLSearchParams(window.location.search || '');
                ['user_id', 'appuser', 'brand_id', 'hrms_brand_id'].forEach(function(key){
                    const value = current.get(key) || (document.body ? document.body.getAttribute(key === 'user_id' ? 'data-user-id' : (key === 'appuser' ? 'data-appuser' : 'data-brand-id')) : '');
                    if (value && !out.searchParams.has(key)) out.searchParams.set(key, value);
                });
                return out.toString();
            }

            async function post(url, fd) {
                if (!url) throw new Error('Endpoint is not configured.');
                url = appendHrmsAuthToUrl(url);
                const response = await fetch(url, { method:'POST', credentials:'same-origin', headers:{ 'X-Requested-With':'XMLHttpRequest', 'Accept':'application/json' }, body: fd });
                const text = await response.text();
                let json = null;
                try { json = text ? JSON.parse(text) : null; } catch(e) {}
                if (!response.ok || (json && json.success === false)) throw new Error((json && json.message) || text || 'Request failed');
                return json || { success:true, message:'Saved successfully.' };
            }

            function getEndpointForForm(kind) {
                if (kind === 'rule-set') return endpoints.ruleSetStore;
                if (kind === 'calendar') return endpoints.calendarStore;
                if (kind === 'profile') return endpoints.profileStore;
                return endpoints.ruleStore;
            }

            function statusUrl(kind, id) {
                let base = '';
                if (kind === 'rule') base = endpoints.ruleStatusBase;
                else if (kind === 'rule-set') base = endpoints.ruleSetStatusBase;
                else if (kind === 'calendar') base = endpoints.calendarStatusBase;
                else if (kind === 'profile') base = endpoints.profileStatusBase;
                return String(base || '').replace(/\/+$/, '') + '/' + encodeURIComponent(String(id));
            }

            function getFormForKind(kind, record) {
                if (kind === 'rule') {
                    const type = record && record.rule_type ? record.rule_type : '';
                    const forms = Array.from(root.querySelectorAll('[data-org-form="rule"]'));
                    return forms.find(function(form){ const field = form.elements['rule_type']; return field && field.value === type; }) || forms[0] || null;
                }
                return root.querySelector('[data-org-form="' + kind + '"]');
            }

            function setField(form, name, value) {
                if (!form) return;
                const field = form.elements[name];
                if (!field) return;
                const finalValue = value == null ? '' : String(value);
                if (field.length && !field.tagName) {
                    Array.prototype.forEach.call(field, function(item){
                        if (item.type === 'radio' || item.type === 'checkbox') item.checked = String(item.value) === finalValue;
                        else item.value = finalValue;
                    });
                    return;
                }
                if (field.type === 'checkbox') field.checked = finalValue === '1' || finalValue === 'true' || finalValue === 'yes';
                else field.value = finalValue;
            }

            function normalizeConfig(config) {
                if (!config || typeof config !== 'object') return {};
                const c = Object.assign({}, config);
                if (!c.attendance_start_day && config.attendance_cycle && config.attendance_cycle.start_day) c.attendance_start_day = config.attendance_cycle.start_day;
                if (!c.attendance_start_day && config.payroll_cycle && config.payroll_cycle.start_day) c.attendance_start_day = config.payroll_cycle.start_day;
                if (!c.attendance_lock_day && config.attendance_lock && config.attendance_lock.lock_after_day) c.attendance_lock_day = config.attendance_lock.lock_after_day;
                if (!c.processing_day && config.salary_processing && config.salary_processing.processing_day) c.processing_day = config.salary_processing.processing_day;
                if (!c.salary_day && config.salary_payment && config.salary_payment.salary_day) c.salary_day = config.salary_payment.salary_day;
                if (!c.holiday_action && config.salary_payment && config.salary_payment.if_holiday_action) c.holiday_action = config.salary_payment.if_holiday_action;
                if (typeof c.erp_handoff_enabled === 'undefined' && config.salary_payment && typeof config.salary_payment.handoff_to_erp !== 'undefined') c.erp_handoff_enabled = config.salary_payment.handoff_to_erp ? 1 : 0;
                return c;
            }

            function fillConfig(form, config) {
                const finalConfig = normalizeConfig(config);
                Object.keys(finalConfig).forEach(function(key){ setField(form, 'config[' + key + ']', finalConfig[key]); });
            }

            function syncScopeFields(form) {
                if (!form) return;
                const typeField = form.querySelector('[data-scope-type]');
                if (!typeField) return;
                const scope = typeField.value || 'company';
                form.querySelectorAll('[data-scope-field]').forEach(function(wrap){
                    const key = wrap.dataset.scopeField;
                    const visible = key === scope;
                    wrap.classList.toggle('org-hidden', !visible);
                    wrap.querySelectorAll('select,input,textarea').forEach(function(field){ field.disabled = !visible; if (!visible) field.value = ''; });
                });
            }

            function startEdit(kind, id) {
                const bucket = kind === 'rule-set' ? 'ruleSet' : kind;
                const record = index[bucket] && index[bucket][String(id)];
                if (!record) { showToast('Unable to find this record for editing. Refresh the page and try again.', true); return; }
                const form = getFormForKind(kind, record);
                if (!form) { showToast('Edit form not found for this record.', true); return; }
                form.reset();
                form.classList.add('is-editing');
                if (!form.querySelector('.org-edit-note')) {
                    const note = document.createElement('div');
                    note.className = 'org-edit-note';
                    note.textContent = 'Editing existing record. Save to update it.';
                    form.insertBefore(note, form.firstChild);
                }

                if (kind === 'rule') {
                    setField(form, 'id', record.id);
                    setField(form, 'rule_set_id', record.rule_set_id);
                    setField(form, 'rule_type', record.rule_type);
                    setField(form, 'rule_code', record.rule_code || '');
                    setField(form, 'rule_name', record.rule_name || '');
                    setField(form, 'status', record.status || 'active');
                    setField(form, 'notes', record.notes || '');
                    fillConfig(form, record.config || {});
                    activate(record.rule_type === 'payroll_policy' ? 'payroll' : 'workday');
                } else if (kind === 'rule-set') {
                    ['id','rule_set_name','rule_set_code','scope_type','priority','branch_id','department_id','designation_id','user_id','effective_from','effective_to','status','notes'].forEach(function(name){ setField(form, name, record[name]); });
                    syncScopeFields(form);
                    ['branch_id','department_id','designation_id','user_id'].forEach(function(name){ setField(form, name, record[name]); });
                    activate('scope');
                }
                form.scrollIntoView({ behavior:'smooth', block:'center' });
                if (window.lucide) lucide.createIcons({ attrs:{ 'stroke-width':2 } });
            }

            async function archiveRecord(kind, id) {
                if (!id) return;
                const label = kind === 'rule-set' ? 'policy scope' : 'rule';
                if (!confirm('Archive this ' + label + '?')) return;
                const fd = new FormData();
                fd.append('status', 'archived');
                try {
                    const res = await post(statusUrl(kind, id), fd);
                    showToast((res && res.message) || 'Record archived.');
                    reloadPage();
                } catch (e) {
                    showToast(e.message || 'Unable to archive record.', true);
                }
            }

            root.querySelectorAll('[data-org-tab],[data-org-tab-target]').forEach(function(btn){
                btn.addEventListener('click', function(){ activate(btn.dataset.orgTab || btn.dataset.orgTabTarget); });
            });

            root.querySelectorAll('[data-org-form]').forEach(function(form){
                syncScopeFields(form);
                const scopeType = form.querySelector('[data-scope-type]');
                if (scopeType) scopeType.addEventListener('change', function(){ syncScopeFields(form); });

                form.addEventListener('submit', async function(e){
                    e.preventDefault();
                    const kind = form.dataset.orgForm;
                    const btn = form.querySelector('[type="submit"]');
                    const old = btn ? btn.textContent : '';
                    if (btn) { btn.disabled = true; btn.textContent = 'Saving...'; }
                    try {
                        form.querySelectorAll('[data-scope-field] select:disabled,[data-scope-field] input:disabled,[data-scope-field] textarea:disabled').forEach(function(field){ field.disabled = false; field.value = ''; });
                        const fd = new FormData(form);
                        syncScopeFields(form);
                        const res = await post(getEndpointForForm(kind), fd);
                        showToast((res && res.message) || 'Saved successfully.');
                        reloadPage();
                    } catch (err) {
                        showToast(err.message || 'Unable to save.', true);
                    } finally {
                        if (btn) { btn.disabled = false; btn.textContent = old; }
                    }
                });

                form.addEventListener('reset', function(){
                    window.setTimeout(function(){
                        setField(form, 'id', '');
                        setField(form, 'rule_code', '');
                        form.classList.remove('is-editing');
                        syncScopeFields(form);
                    }, 0);
                });
            });

            root.addEventListener('click', function(event){
                const btn = event.target.closest('[data-org-action]');
                if (!btn || !root.contains(btn)) return;
                const action = btn.dataset.orgAction;
                const kind = btn.dataset.orgKind;
                const id = btn.dataset.orgId;
                if (action === 'edit') startEdit(kind, id);
                if (action === 'archive') archiveRecord(kind, id);
            });

            if (window.lucide) lucide.createIcons({ attrs:{ 'stroke-width':2 } });
        })();
    </script>
</section>
