<?php
/** HRMS Calendar & Off Days partial - PHP 7.4 compatible, DB-driven. */
if (!function_exists('esc')) { function esc($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); } }
if (!function_exists('hrms_org_date')) { function hrms_org_date($value) { $ts = strtotime((string) $value); return $ts ? date('M d, Y', $ts) : 'Not set'; } }

if (!function_exists('hrms_org_render_rule_table')) {
    function hrms_org_render_rule_table(array $rules, $title = 'Rules') {
        ob_start();
        ?>
        <div class="org-card">
            <div class="org-card-head"><h3><?= esc($title); ?></h3></div>
            <div class="org-card-body">
                <?php if (empty($rules)): ?>
                    <div class="org-empty">No records found yet.</div>
                <?php else: ?>
                    <table class="org-table">
                        <thead>
                            <tr>
                                <th>Rule</th>
                                <th>Rule Set</th>
                                <th>Effective</th>
                                <th>Status</th>
                                <th class="org-actions-col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rules as $rule): ?>
                                <tr data-org-row="rule" data-org-id="<?= (int) ($rule['id'] ?? 0); ?>">
                                    <td>
                                        <strong><?= esc($rule['rule_name'] ?? 'Untitled'); ?></strong><br>
                                        <small><?= esc($rule['rule_code'] ?? ''); ?></small>
                                    </td>
                                    <td><?= esc($rule['rule_set_name'] ?? '-'); ?></td>
                                    <td><?= esc(hrms_org_date($rule['effective_from'] ?? null)); ?></td>
                                    <td>
                                        <span class="org-badge <?= esc($rule['status'] ?? 'active'); ?>">
                                            <?= esc($rule['status'] ?? 'active'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="org-row-actions">
                                            <button type="button" class="org-icon-btn" data-org-action="edit" data-org-kind="rule" data-org-id="<?= (int) ($rule['id'] ?? 0); ?>" title="Edit rule" aria-label="Edit rule"><i data-lucide="pencil"></i></button>
                                            <button type="button" class="org-icon-btn org-danger-btn" data-org-action="archive" data-org-kind="rule" data-org-id="<?= (int) ($rule['id'] ?? 0); ?>" title="Delete / archive rule" aria-label="Delete rule"><i data-lucide="trash-2"></i></button>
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

if (!function_exists('hrms_org_render_calendar_form')) {
    function hrms_org_render_calendar_form(array $branches, array $departments, $eventType = 'holiday') {
        ob_start();
        ?>
        <div class="org-card">
            <div class="org-card-head"><h3>Holiday Form</h3></div>
            <div class="org-card-body">
                <form class="org-form" data-org-form="calendar">
                    <input type="hidden" name="id" value="">
                    <input type="hidden" name="status" value="active">
                    <div class="org-form-grid">
                        <div class="org-field">
                            <label>Event Name</label>
                            <input class="org-input" name="event_name" required placeholder="Holiday / Off-day name">
                        </div>
                        <div class="org-field">
                            <label>Event Code</label>
                            <input class="org-input" name="event_code" placeholder="AUTO if empty">
                        </div>
                        <div class="org-field">
                            <label>Event Type</label>
                            <select class="org-select" name="event_type">
                                <option value="holiday" <?= $eventType === 'holiday' ? 'selected' : ''; ?>>Holiday</option>
                                <option value="optional_holiday" <?= $eventType === 'optional_holiday' ? 'selected' : ''; ?>>Optional Holiday</option>
                                <option value="weekly_off" <?= $eventType === 'weekly_off' ? 'selected' : ''; ?>>Weekly Off</option>
                                <option value="company_event" <?= $eventType === 'company_event' ? 'selected' : ''; ?>>Company Event</option>
                                <option value="restricted_holiday" <?= $eventType === 'restricted_holiday' ? 'selected' : ''; ?>>Restricted Holiday</option>
                            </select>
                        </div>
                        <div class="org-field">
                            <label>Date</label>
                            <input class="org-input" type="date" name="event_date" value="<?= esc(date('Y-m-d')); ?>" required>
                        </div>
                        <div class="org-field">
                            <label>Recurring</label>
                            <select class="org-select" name="recurring_type">
                                <option value="none">None</option>
                                <option value="yearly">Yearly</option>
                                <option value="monthly">Monthly</option>
                            </select>
                        </div>
                        <div class="org-field">
                            <label>Paid</label>
                            <select class="org-select" name="is_paid">
                                <option value="1">Paid</option>
                                <option value="0">Unpaid</option>
                            </select>
                        </div>
                        <div class="org-field">
                            <label>Branch</label>
                            <select class="org-select" name="branch_id">
                                <option value="">All Branches</option>
                                <?php foreach ($branches as $row): ?>
                                    <option value="<?= esc(\App\Services\HRMS\Authorization\FactorBranchId::normalize($row['id'] ?? '')); ?>"><?= esc($row['branch_name'] ?? $row['name'] ?? ('Branch ' . \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['id'] ?? ''))); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="org-field">
                            <label>Department</label>
                            <select class="org-select" name="department_id">
                                <option value="">All Departments</option>
                                <?php foreach ($departments as $row): ?>
                                    <option value="<?= (int) $row['id']; ?>"><?= esc($row['department_name'] ?? $row['name'] ?? ('Department #' . (int) $row['id'])); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="org-field">
                            <label>Visibility</label>
                            <select class="org-select" name="visibility">
                                <option value="company">Company</option>
                                <option value="branch">Branch</option>
                                <option value="department">Department</option>
                                <option value="hr_admin">HR/Admin Only</option>
                            </select>
                        </div>
                        <div class="org-field full">
                            <label>Notes</label>
                            <textarea class="org-textarea" name="notes" placeholder="Holiday policy notes"></textarea>
                        </div>
                    </div>
                    <div class="org-form-actions">
                        <button type="reset" class="org-btn">Clear</button>
                        <button type="submit" class="org-btn org-btn-primary">Save Holiday</button>
                    </div>
                </form>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

$rulesByType = is_array($rules_by_type ?? null) ? $rules_by_type : [];
$calendarEvents = is_array($calendar_events ?? null) ? $calendar_events : [];
$auditLogs = is_array($audit_logs ?? null) ? $audit_logs : [];
$stats = is_array($stats ?? null) ? $stats : [];
$lookups = is_array($lookups ?? null) ? $lookups : [];
$endpoints = is_array($organization_endpoints ?? null) ? $organization_endpoints : [];
$branches = is_array($lookups['branches'] ?? null) ? $lookups['branches'] : [];
$departments = is_array($lookups['departments'] ?? null) ? $lookups['departments'] : [];
$weeklyOffRules = $rulesByType['weekly_off_policy'] ?? [];
$holidayPolicyRules = $rulesByType['holiday_policy'] ?? [];
$defaultRuleSetId = (int) ($ruleSets[0]['id'] ?? 0);
$holidays = array_values(array_filter($calendarEvents, function($row){ return in_array($row['event_type'] ?? '', ['holiday','company_event','restricted_holiday'], true); }));
$optional = array_values(array_filter($calendarEvents, function($row){ return ($row['event_type'] ?? '') === 'optional_holiday'; }));
$branchEvents = array_values(array_filter($calendarEvents, function($row){ return !empty($row['branch_id']) || !empty($row['department_id']); }));
$recordsJson = json_encode([
    'calendarEvents' => $calendarEvents,
    'holidays' => $holidays,
    'optional' => $optional,
    'branchEvents' => $branchEvents,
    'weeklyOffRules' => $weeklyOffRules,
    'holidayPolicyRules' => $holidayPolicyRules,
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
$endpointsJson = json_encode($endpoints, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
?>
<section class="org-page org-calendar-page" data-org-page="calendar-off-days">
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

<header class="org-head"><div class="org-title"><h1>Holiday Rules</h1><p>Manage paid holidays, weekly offs and branch-wise calendar rules.</p></div><div class="org-actions"><button class="org-btn" data-org-tab-target="weekly" type="button"><i data-lucide="calendar-days"></i>Weekly Off</button><button class="org-btn org-btn-primary" data-org-tab-target="holiday" type="button"><i data-lucide="calendar-plus"></i>Add Holiday</button></div></header>
<div class="org-stats"><article class="org-stat" data-org-tab-target="holiday"><span><i data-lucide="party-popper"></i>Holidays</span><strong><?= count($holidays); ?></strong><small>Paid and company holidays</small></article><article class="org-stat" data-org-tab-target="optional"><span><i data-lucide="calendar-heart"></i>Optional</span><strong><?= count($optional); ?></strong><small>Restricted or optional days</small></article><article class="org-stat" data-org-tab-target="weekly"><span><i data-lucide="calendar-days"></i>Weekly Off</span><strong><?= count($weeklyOffRules); ?></strong><small>Weekly off policies</small></article><article class="org-stat" data-org-tab-target="overrides"><span><i data-lucide="building-2"></i>Overrides</span><strong><?= count($branchEvents); ?></strong><small>Branch / department rules</small></article></div>
<article class="org-workspace"><nav class="org-tabs" aria-label="Holiday rule sections"><button class="org-tab is-active" data-org-tab="holiday" type="button"><i data-lucide="party-popper"></i>Holiday Calendar</button><button class="org-tab" data-org-tab="weekly" type="button"><i data-lucide="calendar-days"></i>Weekly Off Rules</button><button class="org-tab" data-org-tab="optional" type="button"><i data-lucide="calendar-heart"></i>Optional Holidays</button><button class="org-tab" data-org-tab="overrides" type="button"><i data-lucide="building-2"></i>Overrides</button><button class="org-tab" data-org-tab="history" type="button"><i data-lucide="history"></i>Change History</button></nav>
<div class="org-panel is-active" data-org-panel="holiday"><div class="org-grid"><div class="org-card"><div class="org-card-head"><h3>Holiday Calendar</h3></div><div class="org-card-body"><?php if(empty($holidays)): ?><div class="org-empty">No holidays added yet.</div><?php else: ?><table class="org-table"><thead><tr><th>Event</th><th>Date</th><th>Paid</th><th>Status</th><th class="org-actions-col">Actions</th></tr></thead><tbody><?php foreach($holidays as $event): ?><tr data-org-row="calendar" data-org-id="<?= (int) $event['id']; ?>"><td><strong><?= esc($event['event_name']); ?></strong><br><small><?= esc($event['event_type']); ?></small></td><td><?= esc(hrms_org_date($event['event_date'])); ?></td><td><?= !empty($event['is_paid'])?'Paid':'Unpaid'; ?></td><td><span class="org-badge <?= esc($event['status']); ?>"><?= esc($event['status']); ?></span></td><td><div class="org-row-actions"><button type="button" class="org-icon-btn" data-org-action="edit" data-org-kind="calendar" data-org-id="<?= (int) $event['id']; ?>" title="Edit event"><i data-lucide="pencil"></i></button><button type="button" class="org-icon-btn org-danger-btn" data-org-action="archive" data-org-kind="calendar" data-org-id="<?= (int) $event['id']; ?>" title="Delete / archive event"><i data-lucide="trash-2"></i></button></div></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div></div><?= hrms_org_render_calendar_form($branches, $departments, 'holiday'); ?></div></div>
<div class="org-panel" data-org-panel="optional"><div class="org-grid"><div class="org-card"><div class="org-card-head"><div><h3>Optional Holidays</h3><span>Reference calendar days only; they do not automatically mark attendance as Holiday.</span></div></div><div class="org-card-body"><?php if(empty($optional)): ?><div class="org-empty">No optional holidays added yet.</div><?php else: ?><table class="org-table"><thead><tr><th>Event</th><th>Date</th><th>Visibility</th><th>Status</th><th class="org-actions-col">Actions</th></tr></thead><tbody><?php foreach($optional as $event): ?><tr data-org-row="calendar" data-org-id="<?= (int) $event['id']; ?>"><td><strong><?= esc($event['event_name']); ?></strong></td><td><?= esc(hrms_org_date($event['event_date'])); ?></td><td><?= esc($event['visibility']); ?></td><td><span class="org-badge <?= esc($event['status']); ?>"><?= esc($event['status']); ?></span></td><td><div class="org-row-actions"><button type="button" class="org-icon-btn" data-org-action="edit" data-org-kind="calendar" data-org-id="<?= (int) $event['id']; ?>" title="Edit event"><i data-lucide="pencil"></i></button><button type="button" class="org-icon-btn org-danger-btn" data-org-action="archive" data-org-kind="calendar" data-org-id="<?= (int) $event['id']; ?>" title="Delete / archive event"><i data-lucide="trash-2"></i></button></div></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div></div><?= hrms_org_render_calendar_form($branches, $departments, 'optional_holiday'); ?></div></div>
<div class="org-panel" data-org-panel="overrides"><div class="org-grid"><div class="org-card"><div class="org-card-head"><h3>Branch / Department Overrides</h3></div><div class="org-card-body"><?php if(empty($branchEvents)): ?><div class="org-empty">No branch or department overrides yet.</div><?php else: ?><table class="org-table"><thead><tr><th>Event</th><th>Scope</th><th>Date</th><th>Status</th><th class="org-actions-col">Actions</th></tr></thead><tbody><?php foreach($branchEvents as $event): ?><tr data-org-row="calendar" data-org-id="<?= (int) $event['id']; ?>"><td><strong><?= esc($event['event_name']); ?></strong></td><td><?= esc($event['branch_name'] ?? $event['department_name'] ?? 'Company'); ?></td><td><?= esc(hrms_org_date($event['event_date'])); ?></td><td><span class="org-badge <?= esc($event['status']); ?>"><?= esc($event['status']); ?></span></td><td><div class="org-row-actions"><button type="button" class="org-icon-btn" data-org-action="edit" data-org-kind="calendar" data-org-id="<?= (int) $event['id']; ?>" title="Edit event"><i data-lucide="pencil"></i></button><button type="button" class="org-icon-btn org-danger-btn" data-org-action="archive" data-org-kind="calendar" data-org-id="<?= (int) $event['id']; ?>" title="Delete / archive event"><i data-lucide="trash-2"></i></button></div></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div></div><?= hrms_org_render_calendar_form($branches, $departments, 'holiday'); ?></div></div>
<div class="org-panel" data-org-panel="weekly"><div class="org-grid"><?= hrms_org_render_rule_table($weeklyOffRules, 'Weekly Off Policies'); ?><div class="org-card"><div class="org-card-head"><h3>Weekly Off Rule Form</h3></div><div class="org-card-body"><form class="org-form" data-org-form="rule"><input type="hidden" name="id" value=""><input type="hidden" name="rule_type" value="weekly_off_policy"><input type="hidden" name="status" value="active"><div class="org-form-grid"><div class="org-field"><label>Policy Scope</label><select class="org-select" name="rule_set_id" required><?php foreach($ruleSets as $set): ?><option value="<?= (int)$set['id']; ?>" <?= (int)$set['id']===$defaultRuleSetId?'selected':''; ?>><?= esc($set['rule_set_name']); ?></option><?php endforeach; ?></select></div><div class="org-field"><label>Rule Name</label><input class="org-input" name="rule_name" required placeholder="Sunday + 2nd/4th Saturday"></div><div class="org-field"><label>Primary Weekly Off</label><select class="org-select" name="config[primary_weekly_off]"><option value="sunday">Sunday</option><option value="saturday">Saturday</option><option value="monday">Monday</option></select></div><div class="org-field"><label>Saturday Rule</label><select class="org-select" name="config[saturday_rule]"><option value="none">No Saturday Off</option><option value="all">All Saturdays</option><option value="2_4">2nd and 4th Saturday</option><option value="1_3">1st and 3rd Saturday</option></select></div><div class="org-field"><label>Paid Weekly Off</label><select class="org-select" name="config[paid_weekly_off]"><option value="1">Yes</option><option value="0">No</option></select></div><div class="org-field full"><label>Notes</label><textarea class="org-textarea" name="notes"></textarea></div></div><div class="org-form-actions"><button type="reset" class="org-btn">Clear</button><button type="submit" class="org-btn org-btn-primary">Save Weekly Rule</button></div></form></div></div></div></div>
<div class="org-panel" data-org-panel="history"><div class="org-card"><div class="org-card-head"><h3>Change History</h3></div><div class="org-card-body"><?php if(empty($auditLogs)): ?><div class="org-empty">No audit logs yet.</div><?php else: ?><table class="org-table"><thead><tr><th>Action</th><th>By</th><th>Date</th><th>Reason</th></tr></thead><tbody><?php foreach($auditLogs as $log): ?><tr><td><?= esc($log['action_type']); ?></td><td><?= esc($log['changed_by_name'] ?? 'System'); ?></td><td><?= esc(hrms_org_date($log['changed_at'])); ?></td><td><?= esc($log['reason'] ?? '-'); ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?></div></div></div>
</article><div class="org-toast" data-org-toast></div><script type="application/json" data-org-records><?= $recordsJson ?: '{}'; ?></script><script type="application/json" data-org-endpoints><?= $endpointsJson ?: '{}'; ?></script><script>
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
                } else if (kind === 'rule-set') {
                    ['id','rule_set_name','rule_set_code','scope_type','priority','branch_id','department_id','designation_id','user_id','effective_from','effective_to','status','notes'].forEach(function(name){ setField(form, name, record[name]); });
                } else if (kind === 'calendar') {
                    ['id','event_name','event_code','event_type','event_date','recurring_type','branch_id','department_id','is_paid','visibility','color_label','status','notes'].forEach(function(name){ setField(form, name, record[name]); });
                } else if (kind === 'profile') {
                    ['id','user_id','profile_name','profile_code','profile_type','calculation_mode','effective_from','effective_to','status','notes'].forEach(function(name){ setField(form, name, record[name]); });
                    fillConfig(form, record.config || {});
                }
                form.scrollIntoView({ behavior:'smooth', block:'center' });
                if (window.lucide) lucide.createIcons({ attrs:{ 'stroke-width':2 } });
            }

            async function archiveRecord(kind, id) {
                if (!id) return;
                const label = kind === 'rule-set' ? 'rule set' : (kind === 'calendar' ? 'calendar event' : kind);
                if (!confirm('Delete/archive this ' + label + '? Existing audit history will be preserved.')) return;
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
