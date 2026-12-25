<?php
/** HRMS Attendance Rules partial - PHP 7.4 compatible, DB-driven. */
if (!function_exists('esc')) {
    function esc($value) {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('hrms_org_cfg')) {
    function hrms_org_cfg(array $rule, string $key, $default = '') {
        $cfg = isset($rule['config']) && is_array($rule['config']) ? $rule['config'] : [];
        return array_key_exists($key, $cfg) ? $cfg[$key] : $default;
    }
}
if (!function_exists('hrms_org_date')) {
    function hrms_org_date($value) {
        $ts = strtotime((string) $value);
        return $ts ? date('M d, Y', $ts) : 'Not set';
    }
}
if (!function_exists('hrms_org_render_rule_set_options')) {
    function hrms_org_render_rule_set_options(array $ruleSets, int $defaultRuleSetId = 0) {
        ob_start();
        foreach ($ruleSets as $set):
            $id = (int) ($set['id'] ?? 0);
            ?>
            <option value="<?= $id; ?>" <?= $id === $defaultRuleSetId ? 'selected' : ''; ?>><?= esc($set['rule_set_name'] ?? 'Default Policy'); ?></option>
            <?php
        endforeach;
        return ob_get_clean();
    }
}
if (!function_exists('hrms_org_render_rule_table')) {
    function hrms_org_render_rule_table(array $rules, $title = 'Rules') {
        ob_start();
        ?>
        <div class="org-card org-list-card">
            <div class="org-card-head">
                <h3><?= esc($title); ?></h3>
            </div>
            <div class="org-card-body">
                <?php if (empty($rules)): ?>
                    <div class="org-empty">No records found.</div>
                <?php else: ?>
                    <div class="org-table-wrap">
                        <table class="org-table">
                            <thead>
                                <tr>
                                    <th>Rule</th>
                                    <th>Policy Scope</th>
                                    <th>Effective</th>
                                    <th>Status</th>
                                    <th class="org-actions-col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rules as $rule): ?>
                                    <tr data-org-row="rule" data-org-id="<?= (int) ($rule['id'] ?? 0); ?>">
                                        <td data-label="Rule">
                                            <strong><?= esc($rule['rule_name'] ?? 'Untitled'); ?></strong>
                                            <small><?= esc($rule['rule_code'] ?? ''); ?></small>
                                        </td>
                                        <td data-label="Policy Scope"><?= esc($rule['rule_set_name'] ?? '-'); ?></td>
                                        <td data-label="Effective"><?= esc(hrms_org_date($rule['effective_from'] ?? null)); ?></td>
                                        <td data-label="Status"><span class="org-badge <?= esc($rule['status'] ?? 'active'); ?>"><?= esc($rule['status'] ?? 'active'); ?></span></td>
                                        <td data-label="Actions" class="org-actions-cell">
                                            <div class="org-row-actions">
                                                <button type="button" class="org-icon-btn" data-org-action="edit" data-org-kind="rule" data-org-id="<?= (int) ($rule['id'] ?? 0); ?>" title="Edit rule" aria-label="Edit rule"><i data-lucide="pencil"></i></button>
                                                <button type="button" class="org-icon-btn org-danger-btn" data-org-action="archive" data-org-kind="rule" data-org-id="<?= (int) ($rule['id'] ?? 0); ?>" title="Archive rule" aria-label="Archive rule"><i data-lucide="trash-2"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

$ruleSets = is_array($rule_sets ?? null) ? $rule_sets : [];
$rulesByType = is_array($rules_by_type ?? null) ? $rules_by_type : [];
$profiles = is_array($profiles ?? null) ? $profiles : [];
$auditLogs = is_array($audit_logs ?? null) ? $audit_logs : [];
$stats = is_array($stats ?? null) ? $stats : [];
$lookups = is_array($lookups ?? null) ? $lookups : [];
$endpoints = is_array($organization_endpoints ?? null) ? $organization_endpoints : [];
$employees = is_array($lookups['employees'] ?? null) ? $lookups['employees'] : [];

$shiftRules = $rulesByType['shift_policy'] ?? [];
$attendanceRules = $rulesByType['attendance_policy'] ?? [];
$clRules = $rulesByType['leave_cl_policy'] ?? [];
$overtimeRules = $rulesByType['overtime_policy'] ?? [];
$modeRules = $rulesByType['attendance_mode_policy'] ?? [];
$defaultRuleSetId = (int) ($ruleSets[0]['id'] ?? 0);
$ruleSetOptions = hrms_org_render_rule_set_options($ruleSets, $defaultRuleSetId);

$recordsJson = json_encode([
    'shiftRules' => $shiftRules,
    'attendanceRules' => $attendanceRules,
    'clRules' => $clRules,
    'overtimeRules' => $overtimeRules,
    'modeRules' => $modeRules,
    'profiles' => $profiles,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
$endpointsJson = json_encode($endpoints, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
?>
<section class="org-page org-attendance-rules" data-org-page="attendance-rules">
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
        <h1>Attendance Rules</h1>
        <p>Control late, half-day, CL, overtime and field-work attendance calculation.</p>
    </div>
    <div class="org-actions">
        <button class="org-btn" data-org-tab-target="profiles" type="button"><i data-lucide="route"></i>Special Profiles</button>
        <button class="org-btn org-btn-primary" data-org-tab-target="attendance" type="button"><i data-lucide="timer-reset"></i>Late Rules</button>
    </div>
</header>

<div class="org-stats">
    <article class="org-stat" data-org-tab-target="shift"><span><i data-lucide="clock-3"></i>Shift Policies</span><strong><?= count($shiftRules); ?></strong></article>
    <article class="org-stat" data-org-tab-target="attendance"><span><i data-lucide="timer-reset"></i>Late Rules</span><strong><?= count($attendanceRules); ?></strong></article>
    <article class="org-stat" data-org-tab-target="cl"><span><i data-lucide="calendar-heart"></i>CL Rules</span><strong><?= count($clRules); ?></strong></article>
    <article class="org-stat" data-org-tab-target="overtime"><span><i data-lucide="badge-indian-rupee"></i>OT Rules</span><strong><?= count($overtimeRules); ?></strong></article>
</div>

<article class="org-workspace">
    <nav class="org-tabs" aria-label="Attendance rule sections">
        <button class="org-tab is-active" data-org-tab="attendance" type="button"><i data-lucide="timer-reset"></i>Late / Half-Day</button>
        <button class="org-tab" data-org-tab="shift" type="button"><i data-lucide="clock-3"></i>Shift Policy</button>
        <button class="org-tab" data-org-tab="cl" type="button"><i data-lucide="calendar-heart"></i>CL & Rewards</button>
        <button class="org-tab" data-org-tab="overtime" type="button"><i data-lucide="badge-plus"></i>Overtime</button>
        <button class="org-tab" data-org-tab="profiles" type="button"><i data-lucide="route"></i>Special Profiles</button>
        <button class="org-tab" data-org-tab="history" type="button"><i data-lucide="history"></i>Change History</button>
    </nav>

    <div class="org-panel is-active" data-org-panel="attendance">
        <div class="org-grid">
            <?= hrms_org_render_rule_table($attendanceRules, 'Late / Half-Day Rules'); ?>
            <div class="org-card">
                <div class="org-card-head"><h3>Late / Half-Day Form</h3></div>
                <div class="org-card-body">
                    <form class="org-form" data-org-form="rule">
                        <input type="hidden" name="id" value="">
                        <input type="hidden" name="rule_type" value="attendance_policy">
                        <input type="hidden" name="status" value="active">
                        <div class="org-form-grid">
                            <div class="org-field"><label>Policy Scope</label><select class="org-select" name="rule_set_id" required><?= $ruleSetOptions; ?></select></div>
                            <div class="org-field"><label>Rule Name</label><input class="org-input" name="rule_name" required placeholder="Standard Attendance Rule"></div>
                            <div class="org-field"><label>Grace Minutes</label><input class="org-input" type="number" min="0" name="config[grace_minutes]" value="15"></div>
                            <div class="org-field"><label>Max Late / Month</label><input class="org-input" type="number" min="0" name="config[max_late_allowed_per_month]" value="3"></div>
                            <div class="org-field"><label>After Limit Action</label><select class="org-select" name="config[after_limit_action]"><option value="warning">Warning</option><option value="half_day">Half Day</option><option value="lop">LOP</option><option value="absent">Absent</option></select></div>
                            <div class="org-field"><label>Absent After Minutes</label><input class="org-input" type="number" min="0" name="config[absent_after_minutes]" value="240"></div>
                            <div class="org-field"><label>Full-Day Min Minutes</label><input class="org-input" type="number" min="0" name="config[minimum_full_day_minutes]" value="480"></div>
                            <div class="org-field"><label>Half-Day Min Minutes</label><input class="org-input" type="number" min="0" name="config[minimum_half_day_minutes]" value="240"></div>
                            <div class="org-field full"><label>Notes</label><textarea class="org-textarea" name="notes"></textarea></div>
                        </div>
                        <div class="org-form-actions"><button type="reset" class="org-btn">Clear</button><button type="submit" class="org-btn org-btn-primary">Save Rule</button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="org-panel" data-org-panel="shift">
        <div class="org-grid">
            <?= hrms_org_render_rule_table($shiftRules, 'Shift Policies'); ?>
            <div class="org-card">
                <div class="org-card-head"><h3>Shift Policy Form</h3></div>
                <div class="org-card-body">
                    <form class="org-form" data-org-form="rule">
                        <input type="hidden" name="id" value="">
                        <input type="hidden" name="rule_type" value="shift_policy">
                        <input type="hidden" name="status" value="active">
                        <div class="org-form-grid">
                            <div class="org-field"><label>Policy Scope</label><select class="org-select" name="rule_set_id" required><?= $ruleSetOptions; ?></select></div>
                            <div class="org-field"><label>Shift Name</label><input class="org-input" name="rule_name" required placeholder="General Day Shift"></div>
                            <div class="org-field"><label>Start Time</label><input class="org-input" type="time" name="config[start_time]" value="09:00"></div>
                            <div class="org-field"><label>End Time</label><input class="org-input" type="time" name="config[end_time]" value="18:00"></div>
                            <div class="org-field"><label>Break Minutes</label><input class="org-input" type="number" min="0" name="config[break_minutes]" value="60"></div>
                            <div class="org-field"><label>Grace Minutes</label><input class="org-input" type="number" min="0" name="config[grace_minutes]" value="15"></div>
                            <div class="org-field"><label>Full-Day Min Minutes</label><input class="org-input" type="number" min="0" name="config[minimum_full_day_minutes]" value="480"></div>
                            <div class="org-field"><label>Half-Day Min Minutes</label><input class="org-input" type="number" min="0" name="config[minimum_half_day_minutes]" value="270"></div>
                            <div class="org-field full"><label>Notes</label><textarea class="org-textarea" name="notes"></textarea></div>
                        </div>
                        <div class="org-form-actions"><button type="reset" class="org-btn">Clear</button><button type="submit" class="org-btn org-btn-primary">Save Shift Policy</button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="org-panel" data-org-panel="cl">
        <div class="org-grid">
            <?= hrms_org_render_rule_table($clRules, 'CL & Reward Rules'); ?>
            <div class="org-card">
                <div class="org-card-head"><h3>CL & Reward Form</h3></div>
                <div class="org-card-body">
                    <form class="org-form" data-org-form="rule">
                        <input type="hidden" name="id" value="">
                        <input type="hidden" name="rule_type" value="leave_cl_policy">
                        <input type="hidden" name="status" value="active">
                        <div class="org-form-grid">
                            <div class="org-field"><label>Policy Scope</label><select class="org-select" name="rule_set_id" required><?= $ruleSetOptions; ?></select></div>
                            <div class="org-field"><label>Rule Name</label><input class="org-input" name="rule_name" required placeholder="Standard CL Rule"></div>
                            <div class="org-field"><label>CL Per Month</label><input class="org-input" type="number" min="0" step="0.5" name="config[cl_per_month]" value="1"></div>
                            <div class="org-field"><label>Carry Forward</label><select class="org-select" name="config[carry_forward]"><option value="1">Allowed</option><option value="0">Not Allowed</option></select></div>
                            <div class="org-field"><label>Max Carry Forward</label><input class="org-input" type="number" min="0" name="config[max_carry_forward]" value="12"></div>
                            <div class="org-field"><label>LOP After Exhausted</label><select class="org-select" name="config[lop_after_exhausted]"><option value="1">Yes</option><option value="0">No</option></select></div>
                            <div class="org-field"><label>Unused CL Reward</label><select class="org-select" name="config[unused_cl_reward_enabled]"><option value="1">Enabled</option><option value="0">Disabled</option></select></div>
                            <div class="org-field"><label>Reward Amount</label><input class="org-input" type="number" min="0" name="config[unused_cl_reward_value]" value="500"></div>
                            <div class="org-field full"><label>Notes</label><textarea class="org-textarea" name="notes"></textarea></div>
                        </div>
                        <div class="org-form-actions"><button type="reset" class="org-btn">Clear</button><button type="submit" class="org-btn org-btn-primary">Save CL Rule</button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="org-panel" data-org-panel="overtime">
        <div class="org-grid">
            <?= hrms_org_render_rule_table($overtimeRules, 'Overtime Rules'); ?>
            <div class="org-card">
                <div class="org-card-head"><h3>Overtime Form</h3></div>
                <div class="org-card-body">
                    <form class="org-form" data-org-form="rule">
                        <input type="hidden" name="id" value="">
                        <input type="hidden" name="rule_type" value="overtime_policy">
                        <input type="hidden" name="status" value="active">
                        <div class="org-form-grid">
                            <div class="org-field"><label>Policy Scope</label><select class="org-select" name="rule_set_id" required><?= $ruleSetOptions; ?></select></div>
                            <div class="org-field"><label>Rule Name</label><input class="org-input" name="rule_name" required placeholder="Standard Overtime Rule"></div>
                            <div class="org-field"><label>OT Enabled</label><select class="org-select" name="config[overtime_enabled]"><option value="1">Enabled</option><option value="0">Disabled</option></select></div>
                            <div class="org-field"><label>OT After Minutes</label><input class="org-input" type="number" min="0" name="config[overtime_after_minutes]" value="540"></div>
                            <div class="org-field"><label>Minimum OT Minutes</label><input class="org-input" type="number" min="0" name="config[minimum_ot_minutes]" value="30"></div>
                            <div class="org-field"><label>Multiplier</label><input class="org-input" type="number" min="0" step="0.1" name="config[overtime_multiplier]" value="1.5"></div>
                            <div class="org-field"><label>Approval Required</label><select class="org-select" name="config[requires_approval]"><option value="1">Yes</option><option value="0">No</option></select></div>
                            <div class="org-field"><label>Week-Off OT</label><select class="org-select" name="config[week_off_overtime]"><option value="1">Allowed</option><option value="0">Not Allowed</option></select></div>
                            <div class="org-field full"><label>Notes</label><textarea class="org-textarea" name="notes"></textarea></div>
                        </div>
                        <div class="org-form-actions"><button type="reset" class="org-btn">Clear</button><button type="submit" class="org-btn org-btn-primary">Save OT Rule</button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="org-panel" data-org-panel="profiles">
        <div class="org-grid">
            <div class="org-card org-list-card">
                <div class="org-card-head"><h3>Special Profiles</h3></div>
                <div class="org-card-body">
                    <?php if (empty($profiles)): ?>
                        <div class="org-empty">No special profiles found.</div>
                    <?php else: ?>
                        <div class="org-table-wrap">
                            <table class="org-table">
                                <thead>
                                    <tr><th>Employee</th><th>Type</th><th>Mode</th><th>Status</th><th class="org-actions-col">Actions</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($profiles as $profile): ?>
                                        <tr data-org-row="profile" data-org-id="<?= (int) ($profile['id'] ?? 0); ?>">
                                            <td data-label="Employee"><strong><?= esc($profile['display_name'] ?? '-'); ?></strong><small><?= esc($profile['employee_code'] ?? ''); ?></small></td>
                                            <td data-label="Type"><?= esc($profile['profile_type'] ?? '-'); ?></td>
                                            <td data-label="Mode"><?= esc($profile['calculation_mode'] ?? '-'); ?></td>
                                            <td data-label="Status"><span class="org-badge <?= esc($profile['status'] ?? 'active'); ?>"><?= esc($profile['status'] ?? 'active'); ?></span></td>
                                            <td data-label="Actions" class="org-actions-cell">
                                                <div class="org-row-actions">
                                                    <button type="button" class="org-icon-btn" data-org-action="edit" data-org-kind="profile" data-org-id="<?= (int) ($profile['id'] ?? 0); ?>" title="Edit profile" aria-label="Edit profile"><i data-lucide="pencil"></i></button>
                                                    <button type="button" class="org-icon-btn org-danger-btn" data-org-action="archive" data-org-kind="profile" data-org-id="<?= (int) ($profile['id'] ?? 0); ?>" title="Archive profile" aria-label="Archive profile"><i data-lucide="trash-2"></i></button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="org-card">
                <div class="org-card-head"><h3>Special Profile Form</h3></div>
                <div class="org-card-body">
                    <form class="org-form" data-org-form="profile">
                        <input type="hidden" name="id" value="">
                        <input type="hidden" name="status" value="active">
                        <div class="org-form-grid">
                            <div class="org-field"><label>Employee</label><select class="org-select" name="user_id" required><option value="">Select employee</option><?php foreach ($employees as $emp): ?><option value="<?= (int) ($emp['id'] ?? 0); ?>"><?= esc($emp['display_name'] ?? 'Employee'); ?><?= !empty($emp['employee_code']) ? ' · ' . esc($emp['employee_code']) : ''; ?></option><?php endforeach; ?></select></div>
                            <div class="org-field"><label>Profile Name</label><input class="org-input" name="profile_name" required placeholder="Field Work Profile"></div>
                            <div class="org-field"><label>Profile Type</label><select class="org-select" name="profile_type"><option value="field_work">Field Work</option><option value="out_of_office">Out of Office</option><option value="remote">Remote</option><option value="flexible">Flexible</option><option value="regular">Regular</option></select></div>
                            <div class="org-field"><label>Calculation Mode</label><select class="org-select" name="calculation_mode"><option value="first_in_last_out">First In / Last Out</option><option value="standard_shift">Standard Shift</option><option value="flexible_hours">Flexible Hours</option></select></div>
                            <div class="org-field"><label>Minimum Present Span</label><input class="org-input" type="number" min="0" name="config[minimum_span_minutes_for_present]" value="480"></div>
                            <div class="org-field"><label>Ignore Middle Punches</label><select class="org-select" name="config[ignore_middle_punches]"><option value="1">Yes</option><option value="0">No</option></select></div>
                            <div class="org-field"><label>Late Penalty Applies</label><select class="org-select" name="config[late_penalty_applicable]"><option value="0">No</option><option value="1">Yes</option></select></div>
                            <div class="org-field"><label>Effective From</label><input class="org-input" type="date" name="effective_from" value="<?= esc(date('Y-m-d')); ?>"></div>
                            <div class="org-field full"><label>Notes</label><textarea class="org-textarea" name="notes"></textarea></div>
                        </div>
                        <div class="org-form-actions"><button type="reset" class="org-btn">Clear</button><button type="submit" class="org-btn org-btn-primary">Save Profile</button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="org-panel" data-org-panel="history">
        <div class="org-card">
            <div class="org-card-head"><h3>Change History</h3></div>
            <div class="org-card-body">
                <?php if (empty($auditLogs)): ?>
                    <div class="org-empty">No change history found.</div>
                <?php else: ?>
                    <div class="org-table-wrap">
                        <table class="org-table">
                            <thead><tr><th>Action</th><th>Changed By</th><th>Date</th><th>Reason</th></tr></thead>
                            <tbody>
                                <?php foreach ($auditLogs as $log): ?>
                                    <tr>
                                        <td data-label="Action"><?= esc($log['action_type'] ?? '-'); ?></td>
                                        <td data-label="Changed By"><?= esc($log['changed_by_name'] ?? 'System'); ?></td>
                                        <td data-label="Date"><?= esc(hrms_org_date($log['changed_at'] ?? null)); ?></td>
                                        <td data-label="Reason"><?= esc($log['reason'] ?? '-'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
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
        if (Array.isArray(value)) {
            value.forEach(eachRecord);
            return;
        }
        if (!value || typeof value !== 'object') return;
        const id = String(value.id || '');
        if (!id) {
            Object.keys(value).forEach(function(k){ eachRecord(value[k]); });
            return;
        }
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

    async function post(url, fd) {
        if (!url) throw new Error('Endpoint is not configured.');
        const response = await fetch(url, { method:'POST', headers:{ 'X-Requested-With':'XMLHttpRequest', 'Accept':'application/json' }, body: fd });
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

    function fillConfig(form, config) {
        if (!config || typeof config !== 'object') return;
        Object.keys(config).forEach(function(key){ setField(form, 'config[' + key + ']', config[key]); });
    }

    function startEdit(kind, id) {
        const bucket = kind === 'rule-set' ? 'ruleSet' : kind;
        const record = index[bucket] && index[bucket][String(id)];
        if (!record) { showToast('Unable to find this record for editing. Refresh the page and try again.', true); return; }
        const form = getFormForKind(kind, record);
        if (!form) { showToast('Edit form not found for this record.', true); return; }
        form.reset();
        form.classList.add('is-editing');
        let note = form.querySelector('.org-edit-note');
        if (!note) {
            note = document.createElement('div');
            note.className = 'org-edit-note';
            form.insertBefore(note, form.firstChild);
        }
        note.textContent = 'Editing existing record. Save to update it.';

        if (kind === 'rule') {
            activate(record.rule_type === 'shift_policy' ? 'shift' : (record.rule_type === 'leave_cl_policy' ? 'cl' : (record.rule_type === 'overtime_policy' ? 'overtime' : 'attendance')));
            setField(form, 'id', record.id);
            setField(form, 'rule_set_id', record.rule_set_id);
            setField(form, 'rule_type', record.rule_type);
            setField(form, 'rule_code', record.rule_code || '');
            setField(form, 'rule_name', record.rule_name || '');
            setField(form, 'status', record.status || 'active');
            setField(form, 'notes', record.notes || '');
            fillConfig(form, record.config || {});
        } else if (kind === 'rule-set') {
            ['id','rule_set_name','rule_set_code','scope_type','priority','branch_id','department_id','designation_id','user_id','effective_from','effective_to','status','notes'].forEach(function(name){ setField(form, name, record[name]); });
        } else if (kind === 'calendar') {
            ['id','event_name','event_code','event_type','event_date','recurring_type','branch_id','department_id','is_paid','visibility','color_label','status','notes'].forEach(function(name){ setField(form, name, record[name]); });
        } else if (kind === 'profile') {
            activate('profiles');
            ['id','user_id','profile_name','profile_code','profile_type','calculation_mode','effective_from','effective_to','status','notes'].forEach(function(name){ setField(form, name, record[name]); });
            fillConfig(form, record.config || {});
        }
        form.scrollIntoView({ behavior:'smooth', block:'center' });
        if (window.lucide) lucide.createIcons({ attrs:{ 'stroke-width':2 } });
    }

    async function archiveRecord(kind, id) {
        if (!id) return;
        const label = kind === 'rule-set' ? 'rule set' : (kind === 'calendar' ? 'calendar event' : kind);
        if (!confirm('Archive this ' + label + '? Existing history will be preserved.')) return;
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
        form.addEventListener('submit', async function(e){
            e.preventDefault();
            const kind = form.dataset.orgForm;
            const btn = form.querySelector('[type="submit"]');
            const old = btn ? btn.textContent : '';
            if (btn) { btn.disabled = true; btn.textContent = 'Saving...'; }
            try {
                const res = await post(getEndpointForForm(kind), new FormData(form));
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
                form.classList.remove('is-editing');
                const note = form.querySelector('.org-edit-note');
                if (note) note.remove();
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
