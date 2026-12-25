<?php
/**
 * RETIRED (2026-12-09): Attendance Settings V1 UI.
 *
 * Canonical UI is attendance/settings-v2/index.php, served by
 * HRMSOrganizationApiController::attendance_settings() for #attendance-settings
 * (and the #attendance-settings-v2 bookmark alias).
 *
 * This file is kept on disk for emergency rollback only. It is no longer routed
 * from the HRMS sidebar or page endpoints.
 *
 * Former schedule/policy/holiday sections are covered by the current Attendance
 * Settings workspace. Employee sync and external punch tooling are intentionally
 * out of that settings surface.
 * PHP 7.4.33 compatible.
 */
if (!function_exists('ats2_e')) {
    function ats2_e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('ats2_time')) {
    function ats2_time($value)
    {
        $value = trim((string) $value);
        if ($value === '') return '—';
        $ts = strtotime('1970-01-01 ' . $value);
        return $ts ? date('h:i A', $ts) : substr($value, 0, 5);
    }
}
if (!function_exists('ats2_date')) {
    function ats2_date($value)
    {
        $value = trim((string) $value);
        if ($value === '') return '—';
        $ts = strtotime($value);
        return $ts ? date('d M Y', $ts) : $value;
    }
}
if (!function_exists('ats2_scope_label')) {
    function ats2_scope_label(array $set)
    {
        $scope = strtolower(trim((string) ($set['scope_type'] ?? 'company')));
        if ($scope === 'branch') return trim((string) ($set['branch_name'] ?? 'Branch')) ?: 'Branch';
        if ($scope === 'department') return trim((string) ($set['department_name'] ?? 'Department')) ?: 'Department';
        if ($scope === 'employee') return trim((string) ($set['employee_name'] ?? 'Employee')) ?: 'Employee';
        if ($scope === 'designation') return trim((string) ($set['designation_name'] ?? 'Designation')) ?: 'Designation';
        return 'Company';
    }
}
if (!function_exists('ats2_rule_payload')) {
    function ats2_rule_payload(array $rule, array $set)
    {
        return array(
            'id' => (int) ($rule['id'] ?? 0),
            'rule_set_id' => (int) ($rule['rule_set_id'] ?? 0),
            'rule_type' => (string) ($rule['rule_type'] ?? ''),
            'scope_type' => (string) ($set['scope_type'] ?? ($rule['scope_type'] ?? 'company')),
            'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($set['branch_id'] ?? ''),
            'department_id' => (int) ($set['department_id'] ?? 0),
            'effective_from' => (string) ($set['effective_from'] ?? ($rule['effective_from'] ?? '')),
            'effective_to' => (string) ($set['effective_to'] ?? ($rule['effective_to'] ?? '')),
            'status' => (string) ($rule['status'] ?? 'active'),
            'target_name' => ats2_scope_label($set),
            'config' => is_array($rule['config'] ?? null) ? $rule['config'] : array(),
        );
    }
}
if (!function_exists('ats2_json_attr')) {
    function ats2_json_attr(array $value)
    {
        return ats2_e(json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}

$rules = isset($rules) && is_array($rules) ? $rules : array();
$ruleSets = isset($rule_sets) && is_array($rule_sets) ? $rule_sets : array();
$events = isset($calendar_events) && is_array($calendar_events) ? $calendar_events : array();
$shifts = isset($shifts) && is_array($shifts) ? array_values($shifts) : array();
$shiftAssignments = isset($shift_scope_assignments) && is_array($shift_scope_assignments) ? array_values($shift_scope_assignments) : array();
$lookups = isset($lookups) && is_array($lookups) ? $lookups : array();
$endpoints = isset($organization_endpoints) && is_array($organization_endpoints) ? $organization_endpoints : array();
$canManage = !empty($can_manage_organization_rules);
$today = date('Y-m-d');

$setMap = array();
foreach ($ruleSets as $set) {
    $setMap[(int) ($set['id'] ?? 0)] = $set;
}

$policyTypes = array('attendance_policy', 'leave_cl_policy', 'overtime_policy', 'weekly_off_policy');
$companyPolicies = array();
$policyOverrides = array();
foreach ($rules as $rule) {
    $type = (string) ($rule['rule_type'] ?? '');
    if (!in_array($type, $policyTypes, true)) continue;
    $set = $setMap[(int) ($rule['rule_set_id'] ?? 0)] ?? array(
        'scope_type' => (string) ($rule['scope_type'] ?? 'company'),
        'effective_from' => (string) ($rule['effective_from'] ?? ''),
        'effective_to' => (string) ($rule['effective_to'] ?? ''),
    );
    $scope = strtolower((string) ($set['scope_type'] ?? 'company'));
    $record = ats2_rule_payload($rule, $set);
    $recordFrom = (string) ($record['effective_from'] ?? '');
    $recordTo = (string) ($record['effective_to'] ?? '');
    $recordCurrent = ($recordFrom === '' || $recordFrom <= $today) && ($recordTo === '' || $recordTo >= $today);
    if ($scope === 'company' && !isset($companyPolicies[$type]) && strtolower((string) ($rule['status'] ?? 'active')) === 'active' && $recordCurrent) {
        $companyPolicies[$type] = $record;
    } elseif (in_array($scope, array('branch', 'department'), true)) {
        $policyOverrides[] = $record;
    }
}

$activeShiftMap = array();
foreach ($shifts as $shift) {
    if (strtolower((string) ($shift['status'] ?? 'active')) === 'active') {
        $activeShiftMap[(int) ($shift['id'] ?? 0)] = $shift;
    }
}
$companyShift = array();
$shiftOverrides = array();
foreach ($shiftAssignments as $assignment) {
    $scope = strtolower((string) ($assignment['scope_type'] ?? 'company'));
    $status = strtolower((string) ($assignment['status'] ?? 'active'));
    $ruleStatus = strtolower((string) ($assignment['rule_status'] ?? 'active'));
    $assignmentFrom = (string) ($assignment['effective_from'] ?? '');
    $assignmentTo = (string) ($assignment['effective_to'] ?? '');
    $assignmentCurrent = ($assignmentFrom === '' || $assignmentFrom <= $today) && ($assignmentTo === '' || $assignmentTo >= $today);
    if ($scope === 'company' && empty($companyShift) && $status === 'active' && $ruleStatus === 'active' && $assignmentCurrent) {
        $companyShift = $assignment;
    } elseif (in_array($scope, array('branch', 'department'), true)) {
        $shiftOverrides[] = $assignment;
    }
}

$visibleEvents = array_values(array_filter($events, static function ($event) {
    return in_array(strtolower((string) ($event['event_type'] ?? 'holiday')), array('holiday', 'optional_holiday', 'restricted_holiday'), true);
}));

$attendanceDefault = $companyPolicies['attendance_policy'] ?? array();
$attendanceConfig = is_array($attendanceDefault['config'] ?? null) ? $attendanceDefault['config'] : array();
$leaveDefault = $companyPolicies['leave_cl_policy'] ?? array();
$leaveConfig = is_array($leaveDefault['config'] ?? null) ? $leaveDefault['config'] : array();
$otDefault = $companyPolicies['overtime_policy'] ?? array();
$otConfig = is_array($otDefault['config'] ?? null) ? $otDefault['config'] : array();
$weeklyDefault = $companyPolicies['weekly_off_policy'] ?? array();
$weeklyConfig = is_array($weeklyDefault['config'] ?? null) ? $weeklyDefault['config'] : array();

$policyLabels = array(
    'attendance_policy' => 'Attendance',
    'leave_cl_policy' => 'Leave',
    'overtime_policy' => 'Overtime',
    'weekly_off_policy' => 'Weekly Off',
);
?>
<section class="erp-page ats2-page att-v3"
    data-attendance-settings-page
    data-can-manage="<?= $canManage ? '1' : '0' ?>"
    data-attendance-db-health="<?= ats2_e(function_exists('site_url') ? site_url('hrms/admin/attendance/db-health') : '/hrms/admin/attendance/db-health') ?>"
    data-shift-store="<?= ats2_e($endpoints['shiftStore'] ?? '') ?>"
    data-shift-status-base="<?= ats2_e($endpoints['shiftStatusBase'] ?? '') ?>"
    data-shift-assignment-store="<?= ats2_e($endpoints['shiftAssignmentStore'] ?? '') ?>"
    data-shift-assignment-status-base="<?= ats2_e($endpoints['shiftAssignmentStatusBase'] ?? '') ?>"
    data-attendance-policy-store="<?= ats2_e($endpoints['attendancePolicyStore'] ?? '') ?>"
    data-rule-status-base="<?= ats2_e($endpoints['ruleStatusBase'] ?? '') ?>"
    data-calendar-store="<?= ats2_e($endpoints['calendarStore'] ?? '') ?>"
    data-calendar-status-base="<?= ats2_e($endpoints['calendarStatusBase'] ?? '') ?>"
    data-external-health="<?= ats2_e($endpoints['attendanceExternalHealth'] ?? '') ?>"
    data-external-preview="<?= ats2_e($endpoints['attendanceExternalPreview'] ?? '') ?>"
    data-external-sync="<?= ats2_e($endpoints['attendanceExternalSync'] ?? '') ?>"
    data-employee-sync-url="<?= ats2_e(function_exists('site_url') ? site_url('hrms/admin/attendance/employees/sync-all') : '/hrms/admin/attendance/employees/sync-all') ?>"
    data-csrf-name="<?= ats2_e(function_exists('csrf_token') ? csrf_token() : '') ?>"
    data-csrf-hash="<?= ats2_e(function_exists('csrf_hash') ? csrf_hash() : '') ?>">

    <?php $attActiveSlug = 'attendance-settings'; include __DIR__ . '/_att_v3_chrome.php'; ?>

    <?php
        $atsHolidayMonth = 0;
        $atsMonthPrefix = date('Y-m');
        foreach ($visibleEvents as $atsEvent) {
            if (strpos((string) ($atsEvent['event_date'] ?? ''), $atsMonthPrefix) === 0) {
                $atsHolidayMonth++;
            }
        }
        $atsActiveShifts = count($activeShiftMap);
        $atsSavedPolicies = count($companyPolicies);
    ?>
    <header class="att-v3-hero ats2-header">
        <div class="att-v3-hero-copy ats2-title-wrap">
            <span class="att-v3-hero-icon ats2-title-icon" aria-hidden="true"><i data-lucide="calendar-cog"></i></span>
            <div>
                <div class="att-v3-kicker">HRMS / Attendance</div>
                <h1>Attendance Settings</h1>
                <p>Set the company work schedule, attendance policies and holiday calendar.</p>
            </div>
        </div>
    </header>

    <section class="att-v3-summary" aria-label="Attendance settings summary">
        <article class="att-v3-metric">
            <span class="att-v3-metric-icon purple"><i data-lucide="clock-3"></i></span>
            <div class="att-v3-metric-copy"><span>Shift Templates</span><strong><?= (int) $atsActiveShifts ?></strong><small><?= count($shifts) ?> total · <?= (int) $atsActiveShifts ?> active</small></div>
            <span class="att-v3-bars purple" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></span>
        </article>
        <article class="att-v3-metric">
            <span class="att-v3-metric-icon green"><i data-lucide="sliders-horizontal"></i></span>
            <div class="att-v3-metric-copy"><span>Company Rules</span><strong><?= (int) $atsSavedPolicies ?></strong><small>Saved company policies</small></div>
            <span class="att-v3-bars green" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></span>
        </article>
        <article class="att-v3-metric">
            <span class="att-v3-metric-icon amber"><i data-lucide="calendar-range"></i></span>
            <div class="att-v3-metric-copy"><span>Holidays This Month</span><strong><?= (int) $atsHolidayMonth ?></strong><small><?= count($visibleEvents) ?> on the calendar</small></div>
            <span class="att-v3-bars amber" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></span>
        </article>
        <article class="att-v3-metric">
            <span class="att-v3-metric-icon blue"><i data-lucide="timer"></i></span>
            <div class="att-v3-metric-copy"><span>Overtime Rule</span><strong><?= !empty($otConfig['overtime_enabled']) ? 'On' : 'Off' ?></strong><small>Company overtime policy</small></div>
            <span class="att-v3-bars blue" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></span>
        </article>
    </section>

    <?php if (!$canManage): ?>
        <div class="ats2-readonly"><i data-lucide="lock-keyhole"></i><span>You have read-only access to Attendance Settings.</span></div>
    <?php endif; ?>

    <nav class="att-v3-tabs ats2-tabs" role="tablist" aria-label="Attendance settings sections">
        <button type="button" class="ats2-tab is-active" data-ats2-tab="schedule" role="tab" aria-selected="true"><i data-lucide="clock-3"></i><span>Work Schedule</span></button>
        <button type="button" class="ats2-tab" data-ats2-tab="policies" role="tab" aria-selected="false"><i data-lucide="sliders-horizontal"></i><span>Policies</span></button>
            <button type="button" class="ats2-tab" data-ats2-tab="calendar" role="tab" aria-selected="false"><i data-lucide="calendar-range"></i><span>Holidays &amp; Calendar</span></button>
            <button type="button" class="ats2-tab" data-ats2-tab="employees" role="tab" aria-selected="false"><i data-lucide="scan-face"></i><span>Employee &amp; Face</span></button>
        </nav>

        <div class="ats2-panel is-active" data-ats2-panel="schedule" role="tabpanel">
                    <div class="ats2-switch-bar ats2-schedule-nav" role="tablist" aria-label="Work schedule sections">
                        <button type="button" class="ats2-switch is-selected" data-ats2-schedule-choice="default" aria-pressed="true"><span class="ats2-choice-icon"><i data-lucide="calendar-clock"></i></span><span class="ats2-choice-copy"><strong>Default Schedule</strong><small>Company-wide working hours</small></span><i class="ats2-choice-arrow" data-lucide="chevron-right" aria-hidden="true"></i></button>
                        <button type="button" class="ats2-switch" data-ats2-schedule-choice="shifts" aria-pressed="false"><span class="ats2-choice-icon"><i data-lucide="clock-3"></i></span><span class="ats2-choice-copy"><strong>Shift Templates</strong><small>Manage named shifts</small></span><i class="ats2-choice-arrow" data-lucide="chevron-right" aria-hidden="true"></i></button>
                        <button type="button" class="ats2-switch" data-ats2-schedule-choice="overrides" aria-pressed="false"><span class="ats2-choice-icon"><i data-lucide="git-branch"></i></span><span class="ats2-choice-copy"><strong>Overrides</strong><small>Branch and department schedules</small></span><i class="ats2-choice-arrow" data-lucide="chevron-right" aria-hidden="true"></i></button>
                        <button type="button" class="ats2-switch" data-ats2-schedule-choice="weekly" aria-pressed="false"><span class="ats2-choice-icon"><i data-lucide="calendar-days"></i></span><span class="ats2-choice-copy"><strong>Weekly Off</strong><small>Weekly rest-day rules</small></span><i class="ats2-choice-arrow" data-lucide="chevron-right" aria-hidden="true"></i></button>
                    </div>
            <div class="ats2-policy-layout">
                <article class="ats2-card">
                    <div class="ats2-card-head">
                        <div><h3 data-ats2-schedule-register-title>Default Schedule</h3><p>The company schedule applies unless a branch or department override exists.</p></div>
                        <?php if ($canManage): ?>
                        <button type="button" class="ats2-btn ats2-btn-primary" data-ats2-head-action="default" data-ats2-focus-editor><i data-lucide="pencil"></i><span>Edit Default</span></button>
                        <button type="button" class="ats2-btn ats2-btn-primary" data-ats2-head-action="shifts" data-ats2-open-shift hidden><i data-lucide="plus"></i><span>Add Shift</span></button>
                        <button type="button" class="ats2-btn ats2-btn-primary" data-ats2-head-action="overrides" data-ats2-open-shift-override hidden><i data-lucide="plus"></i><span>Add Override</span></button>
                        <button type="button" class="ats2-btn ats2-btn-primary" data-ats2-head-action="weekly" data-ats2-weekly-seed data-ats2-open-policy="weekly_off_policy" data-policy-record="<?= ats2_json_attr($weeklyDefault) ?>" hidden><i data-lucide="pencil"></i><span>Edit Weekly Off</span></button>
                        <?php endif; ?>
                    </div>
            <div data-ats2-schedule-view="default">
                <div class="ats2-table-wrap"><table class="ats2-table"><thead><tr><th>Item</th><th>Current value</th></tr></thead><tbody>
                    <tr><td><strong>Current shift</strong></td><td><?= ats2_e($companyShift['shift_name'] ?? 'Not configured') ?></td></tr>
                    <tr><td><strong>Shift timing</strong></td><td><?= ats2_e(ats2_time($activeShiftMap[(int) ($companyShift['shift_id'] ?? 0)]['start_time'] ?? '') . ' – ' . ats2_time($activeShiftMap[(int) ($companyShift['shift_id'] ?? 0)]['end_time'] ?? '')) ?></td></tr>
                    <tr><td><strong>Weekly off</strong></td><td><?= ats2_e(ucfirst((string)($weeklyConfig['primary_weekly_off'] ?? 'See policy'))) ?></td></tr>
                    <tr><td><strong>Late grace</strong></td><td><?= isset($attendanceConfig['grace_minutes']) ? (int) $attendanceConfig['grace_minutes'] . ' minutes' : 'Not set' ?></td></tr>
                    <tr><td><strong>Full-day minimum</strong></td><td><?= isset($attendanceConfig['minimum_full_day_minutes']) ? (int) $attendanceConfig['minimum_full_day_minutes'] . ' minutes' : 'See policy' ?></td></tr>
                    <tr><td><strong>Half-day minimum</strong></td><td><?= isset($attendanceConfig['minimum_half_day_minutes']) ? (int) $attendanceConfig['minimum_half_day_minutes'] . ' minutes' : 'See policy' ?></td></tr>
                    <tr><td><strong>Repeated punch interval</strong></td><td><?= isset($attendanceConfig['repeat_punch_seconds']) ? (int) $attendanceConfig['repeat_punch_seconds'] . ' seconds' : '60 seconds' ?></td></tr>
                    <tr><td><strong>Overtime</strong></td><td><?= !empty($otConfig['overtime_enabled']) ? 'Per policy' : 'Not active' ?></td></tr>
                </tbody></table></div>
                <div class="ats2-holiday-footer"><span>Used unless a branch or department override exists.</span></div>
            </div>

            <div data-ats2-schedule-view="shifts" hidden>
                <div class="ats2-table-wrap">
                    <table class="ats2-table">
                        <thead><tr><th>Shift</th><th>Status</th><?php if ($canManage): ?><th class="ats2-actions-col">Actions</th><?php endif; ?></tr></thead>
                        <tbody>
                        <?php if (empty($shifts)): ?>
                            <tr><td colspan="<?= $canManage ? 3 : 2 ?>" class="ats2-empty">No shifts yet.</td></tr>
                        <?php else: foreach ($shifts as $shift):
                            $shiftId = (int) ($shift['id'] ?? 0);
                            $shiftStatus = strtolower((string) ($shift['status'] ?? 'active'));
                        ?>
                            <tr>
                                <td class="ats2-shift-list-name"><strong><?= ats2_e($shift['shift_name'] ?? 'Shift') ?></strong><small><?= ats2_e(ats2_time($shift['start_time'] ?? '') . ' – ' . ats2_time($shift['end_time'] ?? '')) ?><?= !empty($shift['is_overnight']) ? ' · Overnight' : '' ?></small></td>
                                <td><span class="ats2-status <?= $shiftStatus === 'active' ? 'is-active' : 'is-inactive' ?>"><?= ats2_e(ucfirst($shiftStatus)) ?></span></td>
                                <?php if ($canManage): ?><td class="ats2-row-actions">
                                    <button type="button" class="ats2-icon-btn" title="Edit shift" data-ats2-edit-shift
                                        data-id="<?= $shiftId ?>" data-name="<?= ats2_e($shift['shift_name'] ?? '') ?>" data-code="<?= ats2_e($shift['shift_code'] ?? '') ?>"
                                        data-start="<?= ats2_e(substr((string) ($shift['start_time'] ?? ''), 0, 5)) ?>" data-end="<?= ats2_e(substr((string) ($shift['end_time'] ?? ''), 0, 5)) ?>" data-status="<?= ats2_e($shiftStatus) ?>"><i data-lucide="pencil"></i></button>
                                    <button type="button" class="ats2-icon-btn" title="<?= $shiftStatus === 'active' ? 'Deactivate' : 'Activate' ?>" data-ats2-shift-status="<?= $shiftId ?>" data-next-status="<?= $shiftStatus === 'active' ? 'inactive' : 'active' ?>"><i data-lucide="<?= $shiftStatus === 'active' ? 'pause-circle' : 'play-circle' ?>"></i></button>
                                </td><?php endif; ?>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="ats2-holiday-footer"><span>A shift only defines start and end time.</span></div>
            </div>

            <div data-ats2-schedule-view="overrides" hidden>
                <div class="ats2-table-wrap">
                    <table class="ats2-table">
                        <thead><tr><th>Scope</th><th>Applies To</th><th>Shift</th><th>Effective</th><th>Status</th><?php if ($canManage): ?><th class="ats2-actions-col">Actions</th><?php endif; ?></tr></thead>
                        <tbody>
                        <?php if (empty($shiftOverrides)): ?>
                            <tr><td colspan="6" class="ats2-empty"><div class="ats2-empty-content"><i data-lucide="check-circle-2"></i><strong>Default schedule applies</strong><span>Only add an override when a branch or department has different hours.</span></div></td></tr>
                        <?php else: foreach ($shiftOverrides as $assignment):
                            $assignmentId = (int) ($assignment['id'] ?? 0);
                            $assignmentStatus = strtolower((string) ($assignment['status'] ?? 'active'));
                            $ruleStatus = strtolower((string) ($assignment['rule_status'] ?? 'active'));
                            $enabled = $assignmentStatus === 'active' && $ruleStatus === 'active';
                            $assignmentPayload = array(
                                'id' => $assignmentId,
                                'scope_type' => (string) ($assignment['scope_type'] ?? ''),
                                'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($assignment['branch_id'] ?? ''),
                                'department_id' => (int) ($assignment['department_id'] ?? 0),
                                'shift_id' => (int) ($assignment['shift_id'] ?? 0),
                                'effective_from' => (string) ($assignment['effective_from'] ?? ''),
                                'effective_to' => (string) ($assignment['effective_to'] ?? ''),
                            );
                        ?>
                            <tr>
                                <td><span class="ats2-chip"><?= ats2_e(ucfirst((string) ($assignment['scope_type'] ?? ''))) ?></span></td>
                                <td><strong><?= ats2_e($assignment['target_name'] ?? '—') ?></strong></td>
                                <td><?= ats2_e($assignment['shift_name'] ?? '—') ?></td>
                                <td><?= ats2_e(ats2_date($assignment['effective_from'] ?? '')) ?><?= !empty($assignment['effective_to']) ? ' → ' . ats2_e(ats2_date($assignment['effective_to'])) : '' ?></td>
                                <td><span class="ats2-status <?= $enabled ? 'is-active' : 'is-inactive' ?>"><?= $enabled ? 'Active' : 'Inactive' ?></span></td>
                                <?php if ($canManage): ?><td class="ats2-row-actions">
                                    <button type="button" class="ats2-icon-btn" title="Edit override" data-ats2-edit-shift-override data-record="<?= ats2_json_attr($assignmentPayload) ?>"><i data-lucide="pencil"></i></button>
                                    <?php if ($enabled): ?><button type="button" class="ats2-icon-btn" title="Disable override" data-ats2-assignment-status="<?= $assignmentId ?>"><i data-lucide="pause-circle"></i></button><?php endif; ?>
                                </td><?php endif; ?>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="ats2-holiday-footer"><span>Only branch and department exceptions belong here.</span></div>
            </div>

            <div data-ats2-schedule-view="weekly" hidden>
                <div class="ats2-table-wrap"><table class="ats2-table"><thead><tr><th>Item</th><th>Current value</th><th></th></tr></thead><tbody>
                    <tr><td><strong>Primary weekly off</strong></td><td><?= ats2_e(ucfirst((string) ($weeklyConfig['primary_weekly_off'] ?? 'Sunday'))) ?></td><td></td></tr>
                    <tr><td><strong>Saturday rule</strong></td><td><?php $sat = (string) ($weeklyConfig['saturday_rule'] ?? 'none'); echo ats2_e($sat === '2_4' ? '2nd & 4th Saturday' : ($sat === '1_3' ? '1st & 3rd Saturday' : ($sat === 'all' ? 'All Saturdays' : 'No Saturday Off'))); ?></td><td></td></tr>
                    <tr><td><strong>Paid weekly off</strong></td><td><?= !array_key_exists('paid_weekly_off', $weeklyConfig) || !empty($weeklyConfig['paid_weekly_off']) ? 'Yes' : 'No' ?></td><td></td></tr>
                    <?php $weeklyOverrides = array_values(array_filter($policyOverrides, static function ($r) { return ($r['rule_type'] ?? '') === 'weekly_off_policy'; })); ?>
                    <?php foreach ($weeklyOverrides as $override): ?>
                    <tr><td><strong><?= ats2_e(ucfirst($override['scope_type'])) ?></strong></td><td><?= ats2_e($override['target_name']) ?></td><td><?php if ($canManage): ?><button type="button" class="ats2-link-btn" data-ats2-open-policy="weekly_off_policy" data-policy-record="<?= ats2_json_attr($override) ?>">Edit</button><?php endif; ?></td></tr>
                    <?php endforeach; ?>
                </tbody></table></div>
                <div class="ats2-holiday-footer"><span>Weekly offs stay on the work schedule, not the holiday calendar.</span><?php if ($canManage): ?><button type="button" class="ats2-btn" data-ats2-add-policy-override="weekly_off_policy">Add Override</button><?php endif; ?></div>
            </div>
                </article>
                <aside class="ats2-policy-menu" aria-label="Work schedule editor">
                    <?php if ($canManage): ?>
                    <form class="ats2-holiday-editor" data-ats2-company-shift-form data-ats2-schedule-editor="default">
                        <div class="ats2-policy-menu-heading"><span class="ats2-kicker">Work Schedule</span><h2>Default Shift</h2><p>Used unless a branch or department override exists.</p></div>
                        <input type="hidden" name="id" value="<?= (int) ($companyShift['id'] ?? 0) ?>">
                        <input type="hidden" name="scope_type" value="company">
                        <input type="hidden" name="effective_from" value="<?= ats2_e($companyShift['effective_from'] ?? $today) ?>">
                        <div class="ats2-form-grid ats2-holiday-fields"><label class="ats2-field ats2-span-2"><span>Default shift</span><select name="shift_id" required><option value="">Select shift</option><?php foreach ($activeShiftMap as $shiftId => $shift): ?><option value="<?= (int) $shiftId ?>" <?= (int) ($companyShift['shift_id'] ?? 0) === (int) $shiftId ? 'selected' : '' ?> data-start="<?= ats2_e(ats2_time($shift['start_time'] ?? '')) ?>" data-end="<?= ats2_e(ats2_time($shift['end_time'] ?? '')) ?>"><?= ats2_e(($shift['shift_name'] ?? 'Shift') . ' · ' . ats2_time($shift['start_time'] ?? '') . '–' . ats2_time($shift['end_time'] ?? '')) ?></option><?php endforeach; ?></select></label></div>
                        <div class="ats2-schedule-summary" aria-live="polite"><div><span>Shift begins</span><strong data-ats2-shift-summary="start">—</strong></div><div><span>Shift ends</span><strong data-ats2-shift-summary="end">—</strong></div><small>Selected shift timings. Breaks and payable hours are governed by applicable attendance rules.</small></div>
                        <div class="ats2-dialog-actions"><button type="button" class="ats2-btn" data-ats2-reset-editor>Reset</button><button type="submit" class="ats2-btn ats2-btn-primary">Save Default</button></div>
                    </form>
                    <form class="ats2-holiday-editor" data-ats2-shift-form data-ats2-schedule-editor="shifts" hidden>
                        <div class="ats2-policy-menu-heading"><span class="ats2-kicker">Work Schedule</span><h2 data-ats2-shift-title>Add Shift</h2><p>Define working hours only.</p></div>
                        <input type="hidden" name="id" value="0">
                        <div class="ats2-form-grid ats2-holiday-fields"><label class="ats2-field ats2-span-2"><span>Shift Name *</span><input name="shift_name" maxlength="120" required placeholder="General Shift"></label><label class="ats2-field"><span>Shift Code</span><input name="shift_code" maxlength="50" placeholder="GENERAL"></label><label class="ats2-field"><span>Status</span><select name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select></label><label class="ats2-field"><span>Start Time *</span><input type="time" name="start_time" required></label><label class="ats2-field"><span>End Time *</span><input type="time" name="end_time" required></label></div>
                        <div class="ats2-note"><i data-lucide="info"></i><span>End time before start time = overnight shift.</span></div>
                        <div class="ats2-dialog-actions"><button type="button" class="ats2-btn" data-ats2-open-shift>Clear</button><button type="submit" class="ats2-btn ats2-btn-primary">Save Shift</button></div>
                    </form>
                    <form class="ats2-holiday-editor" data-ats2-shift-override-form data-ats2-schedule-editor="overrides" hidden>
                        <div class="ats2-policy-menu-heading"><span class="ats2-kicker">Work Schedule</span><h2 data-ats2-override-title>Add Override</h2><p>Use only when a branch or department works a different shift.</p></div>
                        <input type="hidden" name="id" value="0">
                        <div class="ats2-form-grid ats2-holiday-fields"><label class="ats2-field ats2-span-2"><span>Scope *</span><select name="scope_type" required data-ats2-schedule-scope><option value="branch">Branch</option><option value="department">Department</option></select></label><label class="ats2-field ats2-span-2"><span>Shift *</span><select name="shift_id" required><option value="">Select shift</option><?php foreach ($activeShiftMap as $shiftId => $shift): ?><option value="<?= (int) $shiftId ?>"><?= ats2_e(($shift['shift_name'] ?? 'Shift') . ' · ' . ats2_time($shift['start_time'] ?? '') . '–' . ats2_time($shift['end_time'] ?? '')) ?></option><?php endforeach; ?></select></label><label class="ats2-field ats2-span-2" data-ats2-schedule-target="branch"><span>Branch</span><select name="branch_id"><option value="">Select branch</option><?php foreach (($lookups['branches'] ?? array()) as $branch): if (strtolower((string) ($branch['status'] ?? 'active')) !== 'active') continue; ?><option value="<?= ats2_e(\App\Services\HRMS\Authorization\FactorBranchId::normalize($branch['id'] ?? '')) ?>"><?= ats2_e($branch['branch_name'] ?? 'Branch') ?></option><?php endforeach; ?></select></label><label class="ats2-field ats2-span-2" data-ats2-schedule-target="department" hidden><span>Department</span><select name="department_id"><option value="">Select department</option><?php foreach (($lookups['departments'] ?? array()) as $department): if (strtolower((string) ($department['status'] ?? 'active')) !== 'active') continue; ?><option value="<?= (int) ($department['id'] ?? 0) ?>"><?= ats2_e($department['department_name'] ?? 'Department') ?></option><?php endforeach; ?></select></label><label class="ats2-field"><span>Effective From *</span><input type="date" name="effective_from" value="<?= ats2_e($today) ?>" required></label><label class="ats2-field"><span>Effective To</span><input type="date" name="effective_to"></label></div>
                        <div class="ats2-dialog-actions"><button type="button" class="ats2-btn" data-ats2-open-shift-override>Clear</button><button type="submit" class="ats2-btn ats2-btn-primary">Save Override</button></div>
                    </form>
                    <div data-ats2-schedule-editor="weekly" data-ats2-weekly-host hidden>
                        <div class="ats2-policy-menu-heading" data-ats2-weekly-placeholder><span class="ats2-kicker">Work Schedule</span><h2>Weekly Off</h2><p>Set the company weekly off. Branch and department exceptions stay in the list.</p></div>
                    </div>
                    <?php else: ?>
                    <div class="ats2-policy-menu-heading"><h2>Work Schedule</h2><p>You can review the schedule. Saving changes needs manage permission.</p></div>
                    <?php endif; ?>
                </aside>
            </div>
        </div>

        <div class="ats2-panel ats2-policy-panel" data-ats2-panel="policies" role="tabpanel" hidden>
            <div class="ats2-policy-layout">
                <article class="ats2-card">
                    <div class="ats2-card-head">
                        <div><h3>Policy Categories</h3><p>Select a policy to review its rules, scope and effective dates.</p></div>
                        <?php if ($canManage): ?><button type="button" class="ats2-btn ats2-btn-primary" data-ats2-add-active-override><i data-lucide="plus"></i><span>Add Override</span></button><?php endif; ?>
                    </div>
                    <div class="ats2-switch-bar ats2-policy-choices" role="tablist" aria-label="Choose a policy">
                        <button type="button" class="ats2-switch ats2-policy-choice is-selected" data-ats2-policy-choice="attendance_policy" data-policy-record="<?= ats2_json_attr($attendanceDefault) ?>" aria-pressed="true"><span class="ats2-choice-icon is-purple"><i data-lucide="fingerprint"></i></span><span class="ats2-choice-copy"><strong>Attendance Rules</strong><small>Working hours, punctuality and punches</small></span><span class="ats2-rule-count">4 rules</span><i class="ats2-choice-arrow" data-lucide="chevron-right" aria-hidden="true"></i></button>
                        <button type="button" class="ats2-switch ats2-policy-choice" data-ats2-policy-choice="leave_cl_policy" data-policy-record="<?= ats2_json_attr($leaveDefault) ?>" aria-pressed="false"><span class="ats2-choice-icon is-green"><i data-lucide="calendar-heart"></i></span><span class="ats2-choice-copy"><strong>Leave Rules</strong><small>Entitlement, limits and LOP</small></span><span class="ats2-rule-count">4 rules</span><i class="ats2-choice-arrow" data-lucide="chevron-right" aria-hidden="true"></i></button>
                        <button type="button" class="ats2-switch ats2-policy-choice" data-ats2-policy-choice="overtime_policy" data-policy-record="<?= ats2_json_attr($otDefault) ?>" aria-pressed="false"><span class="ats2-choice-icon is-amber"><i data-lucide="timer"></i></span><span class="ats2-choice-copy"><strong>Overtime Rules</strong><small>Eligibility and payment</small></span><span class="ats2-rule-count">4 rules</span><i class="ats2-choice-arrow" data-lucide="chevron-right" aria-hidden="true"></i></button>
                        <button type="button" class="ats2-switch ats2-policy-choice" data-ats2-policy-choice="requests" aria-pressed="false"><span class="ats2-choice-icon is-blue"><i data-lucide="clipboard-check"></i></span><span class="ats2-choice-copy"><strong>Requests &amp; Approvals</strong><small>How approvals affect attendance</small></span><span class="ats2-rule-count">4 rules</span><i class="ats2-choice-arrow" data-lucide="chevron-right" aria-hidden="true"></i></button>
                    </div>
                    <?php $visiblePolicyOverrides = array_values(array_filter($policyOverrides, static function ($r) { return ($r['rule_type'] ?? '') !== 'weekly_off_policy'; })); ?>
                    <details class="ats2-min-details ats2-scope-overrides" data-ats2-overrides-details><summary><span class="ats2-scope-overrides-main"><i data-lucide="chevron-down" aria-hidden="true"></i><span><strong>Scoped Overrides <em><?= count($visiblePolicyOverrides) ?></em></strong><small>Organization, location or employee-specific rule overrides.</small></span></span><span class="ats2-scope-overrides-icon" aria-hidden="true"><i data-lucide="layers"></i></span></summary>
                    <div class="ats2-table-wrap"><table class="ats2-table"><thead><tr><th>Policy</th><th>Scope</th><th>Applies To</th><th>Effective</th><th>Status</th><?php if ($canManage): ?><th class="ats2-actions-col">Actions</th><?php endif; ?></tr></thead><tbody>
                    <?php if (empty($visiblePolicyOverrides)): ?><tr><td colspan="6" class="ats2-empty"><div class="ats2-empty-content"><i data-lucide="check-circle-2"></i><strong>Company defaults are in effect</strong><span>No branch or department policy overrides have been added.</span></div></td></tr><?php else: foreach ($visiblePolicyOverrides as $override): ?>
                        <tr data-ats2-policy-row data-rule-type="<?= ats2_e($override['rule_type']) ?>"><td><strong><?= ats2_e($policyLabels[$override['rule_type']] ?? 'Policy') ?></strong></td><td><span class="ats2-chip"><?= ats2_e(ucfirst($override['scope_type'])) ?></span></td><td><?= ats2_e($override['target_name']) ?></td><td><?= ats2_e(ats2_date($override['effective_from'])) ?><?= !empty($override['effective_to']) ? ' → ' . ats2_e(ats2_date($override['effective_to'])) : '' ?></td><td><span class="ats2-status <?= strtolower($override['status']) === 'active' ? 'is-active' : 'is-inactive' ?>"><?= ats2_e(ucfirst($override['status'])) ?></span></td>
                        <?php if ($canManage): ?><td class="ats2-row-actions"><button type="button" class="ats2-icon-btn" title="Edit override" data-ats2-open-policy="<?= ats2_e($override['rule_type']) ?>" data-policy-record="<?= ats2_json_attr($override) ?>"><i data-lucide="pencil"></i></button><?php if (strtolower($override['status']) === 'active'): ?><button type="button" class="ats2-icon-btn" title="Disable override" data-ats2-rule-status="<?= (int) $override['id'] ?>"><i data-lucide="pause-circle"></i></button><?php endif; ?></td><?php endif; ?></tr>
                    <?php endforeach; endif; ?></tbody></table></div>
                    <div class="ats2-holiday-footer"><button type="button" class="ats2-btn" data-ats2-review-default>Review Attendance Defaults</button></div></details>
                </article>
                <aside class="ats2-policy-menu ats2-policy-editor-column" aria-label="Policy editor">
                    <div data-ats2-policy-editor-host><?php if (!$canManage): ?><section class="ats2-approval-info"><header class="ats2-approval-heading"><span class="ats2-policy-leading-icon"><i data-lucide="lock-keyhole"></i></span><div><h2>Read-only Policy View</h2><p>Your HRMS role may review saved policy values but cannot change attendance, leave or overtime rules. Contact an authorized HRMS administrator for changes.</p></div></header></section><?php endif; ?></div>
                    <section class="ats2-approval-info" data-ats2-approval-info hidden>
                        <header class="ats2-approval-heading"><span class="ats2-policy-leading-icon"><i data-lucide="clipboard-check"></i></span><div><span class="ats2-kicker">Policies / Requests &amp; Approvals</span><h2>Requests &amp; Approvals</h2><p>What an authorized approval changes in Attendance and Payroll.</p></div></header>
                        <div class="ats2-approval-grid">
                            <article><i data-lucide="calendar-heart"></i><strong>Leave &amp; LOP</strong><p>Approved leave goes through balance and LOP review before Daily Attendance is updated.</p></article>
                            <article><i data-lucide="timer"></i><strong>Overtime</strong><p>OT authorization is checked against verified worked time before final payable hours are calculated.</p></article>
                            <article><i data-lucide="clipboard-pen-line"></i><strong>Attendance corrections</strong><p>Approved missed-punch changes are audited and attendance is recalculated for affected dates.</p></article>
                            <article><i data-lucide="house"></i><strong>Work From Home</strong><p>Approval authorizes WFH; attendance evidence and company policy still determine final attendance.</p></article>
                        </div>
                        <div class="ats2-policy-inline-help"><i data-lucide="info"></i><span>This explains current request effects. It does not create a new approval route.</span></div>
                    </section>
                </aside>
            </div>
        </div>

        <div class="ats2-panel" data-ats2-panel="calendar" role="tabpanel" hidden>
            <div class="ats2-policy-layout">
            <article class="ats2-card">
                <div class="ats2-card-head"><div><h3>Holiday Calendar</h3><p>Company holidays, optional holidays and branch or department exceptions. Weekly offs stay under Work Schedule.</p></div><?php if ($canManage): ?><button type="button" class="ats2-btn ats2-btn-primary" data-ats2-open-holiday><i data-lucide="plus"></i><span>New Holiday</span></button><?php endif; ?></div>
                <div class="ats2-holiday-tools">
                    <label class="ats2-field"><span>Year</span><select data-ats2-holiday-year><option value="">All years</option><?php $holidayYears = array_unique(array_filter(array_map(static function($event) { return substr((string)($event['event_date'] ?? ''),0,4); }, $visibleEvents))); rsort($holidayYears); foreach ($holidayYears as $year): ?><option value="<?= ats2_e($year) ?>" <?= $year === substr($today,0,4) ? 'selected' : '' ?>><?= ats2_e($year) ?></option><?php endforeach; ?></select></label>
                    <label class="ats2-field"><span>Type</span><select data-ats2-holiday-type><option value="">All types</option><option value="holiday">Company holiday</option><option value="optional">Optional / restricted</option></select></label>
                    <label class="ats2-field ats2-holiday-search"><span>Search holidays</span><input type="search" data-ats2-holiday-search placeholder="Search name or scope"></label>
                    <button type="button" class="ats2-btn" data-ats2-holiday-clear><i data-lucide="x"></i><span>Clear</span></button>
                </div>
                <div class="ats2-table-wrap"><table class="ats2-table ats2-holidays-table"><thead><tr><th>Date</th><th>Holiday</th><th>Applies To</th><th>Status</th><?php if ($canManage): ?><th class="ats2-actions-col">Actions</th><?php endif; ?></tr></thead><tbody>
                <?php if (empty($visibleEvents)): ?><tr><td colspan="<?= $canManage ? 5 : 4 ?>" class="ats2-empty">No holidays configured yet.</td></tr><?php else: foreach ($visibleEvents as $event):
                    $eventType = strtolower((string) ($event['event_type'] ?? 'holiday'));
                    $scopeLabel = !empty($event['department_id']) ? ('Department · ' . ($event['department_name'] ?? 'Department')) : (!empty($event['branch_id']) ? ('Branch · ' . ($event['branch_name'] ?? 'Branch')) : 'Company');
                    $eventStatus = strtolower((string) ($event['status'] ?? 'active'));
                    $editableEvent = in_array($eventType, array('holiday', 'optional_holiday'), true);
                    $eventPayload = array('id' => (int) ($event['id'] ?? 0), 'event_name' => (string) ($event['event_name'] ?? ''), 'event_date' => (string) ($event['event_date'] ?? ''), 'event_type' => $eventType === 'restricted_holiday' ? 'optional_holiday' : $eventType, 'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($event['branch_id'] ?? ''), 'department_id' => (int) ($event['department_id'] ?? 0), 'notes' => (string) ($event['notes'] ?? ''));
                ?>
                    <tr data-ats2-holiday-row data-year="<?= ats2_e(substr((string)($event['event_date'] ?? ''),0,4)) ?>" data-type="<?= ats2_e($eventType === 'holiday' ? 'holiday' : 'optional') ?>" data-search="<?= ats2_e(strtolower((string)($event['event_name'] ?? '').' '.$scopeLabel)) ?>"><td><strong><?= ats2_e(ats2_date($event['event_date'] ?? '')) ?></strong></td><td><strong><?= ats2_e($event['event_name'] ?? 'Holiday') ?></strong><?php if ($eventType !== 'holiday'): ?><small><?= $eventType === 'restricted_holiday' ? 'Legacy restricted holiday' : 'Optional holiday' ?></small><?php endif; ?></td><td><?= ats2_e($scopeLabel) ?></td><td><span class="ats2-status <?= $eventStatus === 'active' ? 'is-active' : 'is-inactive' ?>"><?= ats2_e(ucfirst($eventStatus)) ?></span></td>
                    <?php if ($canManage): ?><td class="ats2-row-actions"><?php if ($editableEvent): ?><button type="button" class="ats2-icon-btn" title="Edit holiday" data-ats2-edit-holiday data-record="<?= ats2_json_attr($eventPayload) ?>"><i data-lucide="pencil"></i></button><?php endif; ?><?php if ($eventStatus === 'active'): ?><button type="button" class="ats2-icon-btn" title="Deactivate holiday" data-ats2-calendar-status="<?= (int) ($event['id'] ?? 0) ?>"><i data-lucide="pause-circle"></i></button><?php endif; ?></td><?php endif; ?></tr>
                <?php endforeach; endif; ?></tbody></table></div>
                <div class="ats2-holiday-footer"><span data-ats2-holiday-count>Showing <?= count($visibleEvents) ?> holidays</span><span class="ats2-holiday-no-match" data-ats2-holiday-empty hidden>No holidays match these filters.</span></div>
    </article>
            <aside class="ats2-policy-menu" aria-label="Holiday editor">
                <?php if ($canManage): ?>
                <form class="ats2-holiday-editor" data-ats2-holiday-form>
                    <div class="ats2-policy-menu-heading"><span class="ats2-kicker">Calendar</span><h2 data-ats2-holiday-title>Add Holiday</h2><p>Choose where the holiday applies. Weekly offs are configured under Work Schedule.</p></div>
                    <input type="hidden" name="id" value="0">
                    <div class="ats2-form-grid ats2-holiday-fields"><label class="ats2-field ats2-span-2"><span>Holiday Name *</span><input name="event_name" maxlength="150" required placeholder="Diwali"></label><label class="ats2-field"><span>Date *</span><input type="date" name="event_date" required></label><label class="ats2-field"><span>Type</span><select name="event_type"><option value="holiday">Holiday</option><option value="optional_holiday">Optional Holiday</option></select></label><label class="ats2-field ats2-span-2"><span>Applies To</span><select name="scope_type" data-ats2-holiday-scope><option value="company">Company</option><option value="branch">Branch</option><option value="department">Department</option></select></label><label class="ats2-field ats2-span-2" data-ats2-holiday-target="branch" hidden><span>Branch</span><select name="branch_id"><option value="">Select branch</option><?php foreach (($lookups['branches'] ?? array()) as $branch): if (strtolower((string) ($branch['status'] ?? 'active')) !== 'active') continue; ?><option value="<?= ats2_e(\App\Services\HRMS\Authorization\FactorBranchId::normalize($branch['id'] ?? '')) ?>"><?= ats2_e($branch['branch_name'] ?? 'Branch') ?></option><?php endforeach; ?></select></label><label class="ats2-field ats2-span-2" data-ats2-holiday-target="department" hidden><span>Department</span><select name="department_id"><option value="">Select department</option><?php foreach (($lookups['departments'] ?? array()) as $department): if (strtolower((string) ($department['status'] ?? 'active')) !== 'active') continue; ?><option value="<?= (int) ($department['id'] ?? 0) ?>"><?= ats2_e($department['department_name'] ?? 'Department') ?></option><?php endforeach; ?></select></label><label class="ats2-field ats2-span-2"><span>Notes</span><textarea name="notes" rows="3" placeholder="Optional note"></textarea></label></div>
                    <div class="ats2-dialog-actions"><button type="button" class="ats2-btn" data-ats2-open-holiday>Clear</button><button type="submit" class="ats2-btn ats2-btn-primary">Save Holiday</button></div>
                </form>
                <?php else: ?>
                <div class="ats2-policy-menu-heading"><h2>Holiday Editor</h2><p>You can review holidays. Saving a holiday needs manage permission.</p></div>
                <?php endif; ?>
            </aside>
            </div>
        </div>

        <div class="ats2-panel" data-ats2-panel="employees" role="tabpanel" hidden>
            <article class="ats2-card">
                <div class="ats2-card-head">
                    <div>
                        <h3>Employee &amp; Face</h3>
                        <p>Register active employees in this company for attendance. Face enrollment stays on each employee record.</p>
                    </div>
                </div>
                <div class="ats2-note"><i data-lucide="info"></i><span>Retired settings surface. Face enrollment stays on each employee record; company-wide sync is not part of Attendance Settings.</span></div>
                <div class="ats2-holiday-footer">
                    <button type="button" class="ats2-btn ats2-btn-primary" data-ats2-sync-employees><i data-lucide="users"></i><span>Sync all employees</span></button>
                    <span data-ats2-sync-employees-message role="status"></span>
                </div>
            </article>
        </div>

    <?php if ($canManage): ?>
    <section class="ats2-drawer-shell ats2-inline-policy-editor" data-ats2-policy-drawer hidden aria-hidden="true">

        <div class="ats2-drawer" role="region" aria-labelledby="ats2-policy-drawer-title">
        <form class="ats2-drawer-form" data-ats2-policy-form>
            <div class="ats2-drawer-head ats2-selected-policy-head"><span class="ats2-policy-leading-icon" data-ats2-selected-icon><i data-lucide="timer"></i></span><div><span class="ats2-kicker" data-ats2-policy-breadcrumb>Policies / Overtime Rules</span><h3 id="ats2-policy-drawer-title" data-ats2-policy-title>Overtime Policy</h3><p data-ats2-policy-subtitle>Define when overtime applies, how hours are calculated and what is payable.</p></div><span class="ats2-current-scope" data-ats2-current-scope>Company Default</span></div>
            <div class="ats2-policy-subtabs" data-ats2-policy-subtabs role="tablist" aria-label="Policy sections"></div>
            <div class="ats2-drawer-body">
            <input type="hidden" name="id" value="0"><input type="hidden" name="rule_set_id" value="0"><input type="hidden" name="rule_type" value="attendance_policy">
            <div class="ats2-refine-group"><div class="ats2-refine-heading"><span>1</span><div><strong>Policy assignment</strong><small>Choose who this policy applies to and when it takes effect.</small></div></div><div class="ats2-scope-row"><label class="ats2-field"><span>Rule Scope *</span><select name="scope_type" data-ats2-policy-scope><option value="company">Company Default</option><option value="branch">Branch</option><option value="department">Department</option></select></label><label class="ats2-field" data-ats2-policy-target="branch" hidden><span>Branch (for branch scope)</span><select name="branch_id"><option value="">Select branch</option><?php foreach (($lookups['branches'] ?? array()) as $branch): if (strtolower((string) ($branch['status'] ?? 'active')) !== 'active') continue; ?><option value="<?= ats2_e(\App\Services\HRMS\Authorization\FactorBranchId::normalize($branch['id'] ?? '')) ?>"><?= ats2_e($branch['branch_name'] ?? 'Branch') ?></option><?php endforeach; ?></select></label><label class="ats2-field" data-ats2-policy-target="department" hidden><span>Department (for department scope)</span><select name="department_id"><option value="">Select department</option><?php foreach (($lookups['departments'] ?? array()) as $department): if (strtolower((string) ($department['status'] ?? 'active')) !== 'active') continue; ?><option value="<?= (int) ($department['id'] ?? 0) ?>"><?= ats2_e($department['department_name'] ?? 'Department') ?></option><?php endforeach; ?></select></label><label class="ats2-field"><span>Effective From</span><input type="date" name="effective_from" value="<?= ats2_e($today) ?>"></label><label class="ats2-field"><span>Effective To</span><input type="date" name="effective_to"></label></div></div>
            <div class="ats2-refine-group"><div class="ats2-refine-heading"><span>2</span><div><strong>Rule configuration</strong><small>Configure the selected policy section. Saving applies all sections of this policy.</small></div></div>
            <div data-ats2-policy-fields="attendance_policy" class="ats2-policy-fields">
                <section class="ats2-rule-subsection" data-ats2-subsection="att-grace"><h4><i data-lucide="clock-3"></i> Late Arrival</h4><p>Define how much grace applies after the shift begins.</p><div class="ats2-form-grid"><label class="ats2-field"><span>Late arrival grace</span><div class="ats2-unit-field"><input type="number" min="0" data-config-key="grace_minutes" value="0"><span>minutes</span></div></label></div><div class="ats2-note"><i data-lucide="info"></i><span>After grace, a late exception is recorded. This setting does not deduct leave or configure early exit.</span></div></section>
                <section class="ats2-rule-subsection" data-ats2-subsection="att-day" hidden>
                    <input type="hidden" data-config-key="minimum_full_day_minutes" value="480">
                    <input type="hidden" data-config-key="minimum_half_day_minutes" value="240">
                    <div class="ats2-threshold-row">
                        <div><strong>Full Day / Present threshold *</strong><p>Minimum worked duration to mark a day as Present.</p></div>
                        <div class="ats2-hm-pair">
                            <label class="ats2-field"><span>Hours</span><select data-ats2-hm="full" data-part="hours"><?php for ($atsHour = 0; $atsHour <= 24; $atsHour++): ?><option value="<?= $atsHour ?>" <?= $atsHour === 8 ? 'selected' : '' ?>><?= $atsHour ?></option><?php endfor; ?></select></label>
                            <label class="ats2-field"><span>Minutes</span><select data-ats2-hm="full" data-part="minutes"><?php for ($atsMinute = 0; $atsMinute < 60; $atsMinute++): ?><option value="<?= $atsMinute ?>"><?= str_pad((string) $atsMinute, 2, '0', STR_PAD_LEFT) ?></option><?php endfor; ?></select></label>
                        </div>
                    </div>
                    <div class="ats2-threshold-row">
                        <div><strong>Half Day threshold *</strong><p>Minimum worked duration to mark a day as Half Day.</p></div>
                        <div class="ats2-hm-pair">
                            <label class="ats2-field"><span>Hours</span><select data-ats2-hm="half" data-part="hours"><?php for ($atsHour = 0; $atsHour <= 24; $atsHour++): ?><option value="<?= $atsHour ?>" <?= $atsHour === 4 ? 'selected' : '' ?>><?= $atsHour ?></option><?php endfor; ?></select></label>
                            <label class="ats2-field"><span>Minutes</span><select data-ats2-hm="half" data-part="minutes"><?php for ($atsMinute = 0; $atsMinute < 60; $atsMinute++): ?><option value="<?= $atsMinute ?>"><?= str_pad((string) $atsMinute, 2, '0', STR_PAD_LEFT) ?></option><?php endfor; ?></select></label>
                        </div>
                    </div>
                    <aside class="ats2-day-summary" data-ats2-day-summary>
                        <header><i data-lucide="bar-chart-3"></i><div><strong>Rule Summary (Preview)</strong><p>How a day will be evaluated based on total worked duration.</p></div></header>
                        <div class="ats2-day-pills">
                            <span class="is-present"><i data-lucide="check-circle-2"></i><b data-ats2-sum="present">Present ≥ 8h 00m</b></span>
                            <span class="is-half"><i data-lucide="clock-3"></i><b data-ats2-sum="half">Half Day ≥ 4h 00m and &lt; 8h 00m</b></span>
                            <span class="is-absent"><i data-lucide="x-circle"></i><b data-ats2-sum="absent">Absent &lt; 4h 00m</b></span>
                        </div>
                    </aside>
                </section>
                <section class="ats2-rule-subsection" data-ats2-subsection="att-sessions" hidden><h4><i data-lucide="layers"></i> Sessions &amp; Breaks</h4><p>Several working sessions can occur in one shift. Break time is the actual gap between Check Out and the next Check In.</p><div class="ats2-form-grid"><label class="ats2-field"><span>Repeated-punch protection</span><div class="ats2-unit-field"><input type="number" min="0" data-config-key="repeat_punch_seconds" value="60"><span>seconds</span></div></label><label class="ats2-field"><span>Break calculation</span><select data-config-key="break_calculation"><option value="actual_gaps">Actual OUT-to-IN gaps</option></select></label><label class="ats2-field"><span>Authorized paid break</span><div class="ats2-unit-field"><input type="number" min="0" data-config-key="paid_break_minutes" value="0"><span>minutes</span></div></label></div><div class="ats2-note"><i data-lucide="info"></i><span>Paid break is added once, and only up to the actual break. It is not deducted again from worked time. Shift start and end stay in Work Schedule.</span></div></section>
                <section class="ats2-rule-subsection" data-ats2-subsection="att-missing" hidden><h4><i data-lucide="scan-line"></i> Missing Punches</h4><p>An open session stays in review. HRMS does not invent a Check Out or credit that time.</p><div class="ats2-form-grid"><label class="ats2-field"><span>If both punches are missing</span><select data-config-key="auto_mark_absent"><option value="1">Mark Absent</option><option value="0">Mark Missed Punch</option></select></label><label class="ats2-field"><span>Incomplete punch sequence</span><select data-config-key="missing_punch_handling"><option value="review">Keep in Attendance Workbench review</option></select></label></div><div class="ats2-note"><i data-lucide="info"></i><span>Approved leave and corrections may change the final status.</span></div></section>
            </div>

            <div data-ats2-policy-fields="weekly_off_policy" class="ats2-policy-fields" hidden>
                <div class="ats2-form-grid"><label class="ats2-field"><span>Primary Weekly Off</span><select data-config-key="primary_weekly_off"><option value="sunday">Sunday</option><option value="saturday">Saturday</option><option value="monday">Monday</option><option value="tuesday">Tuesday</option><option value="wednesday">Wednesday</option><option value="thursday">Thursday</option><option value="friday">Friday</option></select></label><label class="ats2-field"><span>Saturday Rule</span><select data-config-key="saturday_rule"><option value="none">No Saturday Off</option><option value="all">All Saturdays</option><option value="2_4">2nd &amp; 4th Saturday</option><option value="1_3">1st &amp; 3rd Saturday</option></select></label><label class="ats2-field"><span>Paid Weekly Off</span><select data-config-key="paid_weekly_off"><option value="1">Yes</option><option value="0">No</option></select></label></div>
  </div>

            <div data-ats2-policy-fields="overtime_policy" class="ats2-policy-fields" hidden>
                <section class="ats2-rule-subsection" data-ats2-subsection="ot-general">
                    <h4><i data-lucide="target"></i> OT Eligibility &amp; Calculation</h4><p>Define when extra working time becomes eligible for overtime review.</p>
                    <div class="ats2-form-grid">
                        <label class="ats2-field"><span>Hourly Overtime</span><select data-config-key="overtime_enabled"><option value="1">Enabled</option><option value="0">Disabled</option></select></label>
                        <label class="ats2-field"><span>Minimum eligible OT</span><div class="ats2-unit-field"><input type="number" min="0" step="15" data-config-key="minimum_overtime_minutes" value="60"><span>minutes</span></div></label>
                        <label class="ats2-field"><span>Round OT to</span><div class="ats2-unit-field"><input type="number" min="1" step="1" data-config-key="rounding_interval_minutes" value="30"><span>minutes</span></div></label>
                        <label class="ats2-field"><span>Rounding method</span><select data-config-key="rounding_method"><option value="down">Round Down</option><option value="nearest">Nearest</option><option value="up">Round Up</option></select></label>
                        <label class="ats2-field"><span>Max OT per day</span><div class="ats2-unit-field"><input type="number" min="0" step="30" data-config-key="max_overtime_minutes_per_day" value="240"><span>minutes</span></div></label>
                        <label class="ats2-field"><span>Hourly OT multiplier</span><input type="number" min="1" step="0.1" data-config-key="hourly_multiplier" value="1.5"></label>
                    </div>
                    <div class="ats2-note"><i data-lucide="info"></i><span>Payable overtime requires verified punches and approval.</span></div>
                </section>
                <section class="ats2-rule-subsection" data-ats2-subsection="ot-full" hidden>
                    <h4><i data-lucide="clock-8"></i> Full-Day Overtime</h4><p>Configure the existing full-day overtime thresholds.</p>
                    <div class="ats2-form-grid"><label class="ats2-field"><span>Full-day minimum work</span><div class="ats2-unit-field"><input type="number" min="1" step="1" data-config-key="full_day_min_minutes" value="420"><span>minutes</span></div></label><label class="ats2-field"><span>Full-day multiplier</span><input type="number" min="1" step="0.1" data-config-key="full_day_multiplier" value="1.5"></label></div>
                </section>
                <section class="ats2-rule-subsection" data-ats2-subsection="ot-holiday" hidden>
                    <h4><i data-lucide="calendar-days"></i> Holidays &amp; Weekly Off</h4><p>Allow or restrict the existing full-day OT treatment on these dates.</p>
                    <div class="ats2-form-grid"><label class="ats2-field"><span>Weekly-Off Full-Day OT</span><select data-config-key="full_day_allow_week_off"><option value="1">Allowed</option><option value="0">Not Allowed</option></select></label><label class="ats2-field"><span>Holiday Full-Day OT</span><select data-config-key="full_day_allow_holiday"><option value="1">Allowed</option><option value="0">Not Allowed</option></select></label></div>
                </section>
                <section class="ats2-rule-subsection" data-ats2-subsection="ot-approval" hidden>
                    <h4><i data-lucide="shield-check"></i> Approval &amp; Payroll</h4>
                    <p>Overtime is authorized in the existing Requests / Attendance Workbench workflow, then verified against actual work before Payroll consumes finalized hours.</p>
                    <div class="ats2-approval-steps"><div><i data-lucide="clipboard-list"></i><span>OT request reviewed</span></div><i data-lucide="arrow-right"></i><div><i data-lucide="fingerprint"></i><span>Verified punch time</span></div><i data-lucide="arrow-right"></i><div><i data-lucide="wallet"></i><span>Payable-hour eligibility</span></div></div>
                    <div class="ats2-note"><i data-lucide="info"></i><span>Changing this policy does not itself approve an OT request, create a payroll entry or alter closed payroll periods.</span></div>
                </section>
            </div>

            <div data-ats2-policy-fields="leave_cl_policy" class="ats2-policy-fields" hidden>
                <div class="ats2-leave-editor">
                    <?php foreach (array('casual_leave' => array('Casual Leave',12,1,1,12),'sick_leave' => array('Sick Leave',12,0,0,0),'earned_leave' => array('Earned Leave',18,1.5,1,45)) as $prefix => $leaveMeta): ?>
                    <section class="ats2-leave-row" data-ats2-subsection="<?= ats2_e($prefix) ?>"><div class="ats2-leave-row-title"><strong><?= ats2_e($leaveMeta[0]) ?></strong><label class="ats2-switch-label"><input type="checkbox" data-config-key="<?= ats2_e($prefix) ?>_enabled" value="1" checked><span>Enabled</span></label></div><h5 class="ats2-form-section-title">Entitlement &amp; accrual</h5><div class="ats2-form-grid ats2-form-grid-compact"><label class="ats2-field"><span>Annual entitlement (days)</span><input type="number" min="0" step="0.5" data-config-key="<?= ats2_e($prefix) ?>_annual_entitlement" value="<?= ats2_e($leaveMeta[1]) ?>"></label><label class="ats2-field"><span>Monthly credit (days)</span><input type="number" min="0" step="0.5" data-config-key="<?= ats2_e($prefix) ?>_monthly_accrual" value="<?= ats2_e($leaveMeta[2]) ?>"></label><label class="ats2-field"><span>Paid Leave</span><select data-config-key="<?= ats2_e($prefix) ?>_is_paid"><option value="1">Yes</option><option value="0">No / LOP</option></select></label><label class="ats2-field"><span>Carry Forward</span><select data-config-key="<?= ats2_e($prefix) ?>_carry_forward"><option value="<?= $leaveMeta[3] ? '1' : '0' ?>"><?= $leaveMeta[3] ? 'Allowed' : 'Not Allowed' ?></option><option value="<?= $leaveMeta[3] ? '0' : '1' ?>"><?= $leaveMeta[3] ? 'Not Allowed' : 'Allowed' ?></option></select></label><label class="ats2-field"><span>Max carry-forward (days)</span><input type="number" min="0" step="0.5" data-config-key="<?= ats2_e($prefix) ?>_max_carry_forward" value="<?= ats2_e($leaveMeta[4]) ?>"></label></div><h5 class="ats2-form-section-title ats2-form-section-divider">Duration &amp; request conditions</h5><div class="ats2-form-grid ats2-form-grid-compact">
                    <?php foreach (array('max_request_days'=>'Maximum working days per request','max_monthly_days'=>'Maximum working days per month','max_consecutive_days'=>'Maximum consecutive working days') as $limitKey=>$limitLabel): ?>
                    <label class="ats2-field"><span><?= ats2_e($limitLabel) ?></span><input type="number" min="0.5" max="366" step="0.5" required data-config-key="<?= ats2_e($prefix) ?>_<?= ats2_e($limitKey) ?>" value="<?= ats2_e(array('casual_leave'=>3,'sick_leave'=>5,'earned_leave'=>10,'unpaid_leave'=>5)[$prefix]) ?>"></label>
                    <?php endforeach; ?>
                    <label class="ats2-field"><span>Advance notice (calendar days)</span><input type="number" min="0" max="366" step="1" data-config-key="<?= ats2_e($prefix) ?>_minimum_notice_days" value="0"></label>
                    <label class="ats2-field"><span>Maximum retrospective days (0 = no backdating)</span><input type="number" min="0" max="366" step="1" data-config-key="<?= ats2_e($prefix) ?>_maximum_retroactive_days" value="366"></label>
                    <label class="ats2-field"><span>Half-day leave</span><select data-config-key="<?= ats2_e($prefix) ?>_allow_half_day"><option value="1">Allowed</option><option value="0">Not allowed</option></select></label>
                    <?php if ($prefix !== 'unpaid_leave'): ?><label class="ats2-field"><span>Insufficient paid balance</span><select data-config-key="<?= ats2_e($prefix) ?>_lop_after_exhaustion"><option value="0">Reject request</option><option value="1">Allow LOP within leave limits</option></select></label><?php endif; ?>
                    </div></section>
                    <?php endforeach; ?>
                    <section class="ats2-leave-row" data-ats2-subsection="unpaid_leave"><div class="ats2-leave-row-title"><strong>Unpaid Leave</strong><label class="ats2-switch-label"><input type="checkbox" data-config-key="unpaid_leave_enabled" value="1" checked><span>Enabled</span></label></div><p>Unpaid Leave is always treated as LOP and requires approval.</p><?php $prefix = 'unpaid_leave'; ?><h5 class="ats2-form-section-title">Duration &amp; request conditions</h5><div class="ats2-form-grid ats2-form-grid-compact">
                    <?php foreach (array('max_request_days'=>'Maximum working days per request','max_monthly_days'=>'Maximum working days per month','max_consecutive_days'=>'Maximum consecutive working days') as $limitKey=>$limitLabel): ?>
                    <label class="ats2-field"><span><?= ats2_e($limitLabel) ?></span><input type="number" min="0.5" max="366" step="0.5" required data-config-key="<?= ats2_e($prefix) ?>_<?= ats2_e($limitKey) ?>" value="<?= ats2_e(array('casual_leave'=>3,'sick_leave'=>5,'earned_leave'=>10,'unpaid_leave'=>5)[$prefix]) ?>"></label>
                    <?php endforeach; ?>
                    <label class="ats2-field"><span>Advance notice (calendar days)</span><input type="number" min="0" max="366" step="1" data-config-key="<?= ats2_e($prefix) ?>_minimum_notice_days" value="0"></label>
                    <label class="ats2-field"><span>Maximum retrospective days (0 = no backdating)</span><input type="number" min="0" max="366" step="1" data-config-key="<?= ats2_e($prefix) ?>_maximum_retroactive_days" value="366"></label>
                    <label class="ats2-field"><span>Half-day leave</span><select data-config-key="<?= ats2_e($prefix) ?>_allow_half_day"><option value="1">Allowed</option><option value="0">Not allowed</option></select></label>
                    <?php if ($prefix !== 'unpaid_leave'): ?><label class="ats2-field"><span>Insufficient paid balance</span><select data-config-key="<?= ats2_e($prefix) ?>_lop_after_exhaustion"><option value="0">Reject request</option><option value="1">Allow LOP within leave limits</option></select></label><?php endif; ?>
                    </div></section>
    </div>
  </div>

            </div>
                <details class="ats2-min-preview ats2-refine-group" data-ats2-min-preview hidden><summary><span class="ats2-refine-preview-number">3</span> Test policy — illustrative calculation</summary><section class="ats2-rule-preview" data-ats2-rule-preview hidden aria-live="polite">
                    <header><span class="ats2-kicker"><i data-lucide="eye"></i> Rule Preview (Example)</span><h4>See how this rule works</h4><p>Hypothetical example only. Final results use the server-side engine and approvals.</p></header>
                    <div data-ats2-preview-attendance hidden>
                        <div class="ats2-preview-controls">
                            <label class="ats2-field"><span>Example shift start</span><input type="time" value="09:00" data-ats2-example="shift"></label>
                            <label class="ats2-field"><span>Example check-in</span><input type="time" value="09:25" data-ats2-example="arrival"></label>
                            <label class="ats2-field"><span>Completed work (minutes)</span><input type="number" min="0" max="1440" step="1" value="480" data-ats2-example="worked"></label><label class="ats2-field"><span>Recorded break gap (minutes)</span><input type="number" min="0" max="1440" step="1" value="60" data-ats2-example="break"></label>
                        </div>
                        <div class="ats2-preview-result" data-ats2-preview-result="attendance"></div>
                        <small>Completed work excludes recorded break gaps. This example credits only the authorized paid portion of an actual gap. It previews external-session thresholds, not final attendance or payroll; self-attendance may use a different calculation.</small>
                    </div>
                    <div data-ats2-preview-leave hidden>
                        <div class="ats2-preview-controls">
                            <label class="ats2-field"><span>Example leave type</span><select data-ats2-example="leave_type"><option value="casual_leave">Casual Leave (CL)</option><option value="sick_leave">Sick Leave (SL)</option><option value="earned_leave">Earned Leave (EL)</option></select></label>
                            <label class="ats2-field"><span>Example current balance (days)</span><input type="number" value="5" data-ats2-example="balance"></label>
                            <label class="ats2-field"><span>Example requested days</span><input type="number" value="2" data-ats2-example="days"></label>
                        </div>
                        <div class="ats2-preview-result" data-ats2-preview-result="leave"></div>
                        <small>This is an illustrative preview, not a booked employee leave entry. The Workbench handles approvals, eligibility, LOP and attendance impact.</small>
                    </div>
                    <div data-ats2-preview-ot hidden>
                        <div class="ats2-preview-controls">
                            <label class="ats2-field"><span>Verified extra time (minutes)</span><input type="number" value="125" data-ats2-example="ot_actual"></label>
                            <label class="ats2-field"><span>Approved requested time (minutes)</span><input type="number" value="100" data-ats2-example="ot_approved"></label>
                        </div>
                        <div class="ats2-preview-result" data-ats2-preview-result="ot"></div>
                        <small>Illustrates minimum, cap and rounding on the smaller of verified and authorized durations. Final payable OT depends on Attendance Workbench authorization, payroll, and statutory rules.</small>
                    </div>
                </section></details>
            </div>
            <div class="ats2-drawer-actions"><button type="button" class="ats2-btn ats2-reset-link" data-ats2-reset-policy><i data-lucide="rotate-ccw"></i> Reset</button><button type="submit" class="ats2-btn ats2-btn-primary"><i data-lucide="save"></i> Save Changes</button></div>
        </form>
        </div>
    </section>

    <?php endif; ?>
</section>

<style>
.ats2-page{width:100%;max-width:1440px;min-width:0;margin:0 auto;display:grid;gap:1rem;color:var(--ems-text);overflow-x:hidden}
.ats2-header{margin:0}.ats2-title-wrap{display:flex;align-items:flex-start;gap:.8rem}.ats2-title-icon{width:42px;height:42px;border:1px solid var(--ems-border-control);border-radius:8px;background:var(--ems-surface-soft);display:grid;place-items:center;color:var(--ems-primary);flex:0 0 auto}.ats2-title-icon svg{width:20px;height:20px}
.ats2-readonly,.ats2-note{display:flex;gap:.55rem;align-items:flex-start;border:1px solid var(--ems-border-light);background:var(--ems-surface-soft);border-radius:8px;padding:.75rem .85rem;color:var(--ems-muted);font-size:.84rem}.ats2-readonly svg,.ats2-note svg{width:17px;height:17px;flex:0 0 auto;color:var(--ems-primary)}
.ats2-workspace{border:1px solid var(--ems-border-card);background:var(--ems-surface);border-radius:8px;min-width:0;overflow:hidden}.ats2-tabs{display:flex;align-items:center;gap:.35rem;padding:.45rem;border-bottom:1px solid var(--ems-border-light);overflow:auto}.ats2-tab{border:0;background:transparent;color:var(--ems-muted);font:inherit;font-weight:600;display:inline-flex;align-items:center;gap:.45rem;padding:.68rem .85rem;border-radius:6px;cursor:pointer;white-space:nowrap}.ats2-tab svg{width:17px;height:17px}.ats2-tab:hover{background:var(--ems-control-hover-bg);color:var(--ems-text)}.ats2-tab.is-active{background:var(--ems-primary);color:var(--ems-on-primary)}
.ats2-panel{padding:.8rem;display:grid;gap:.8rem}.ats2-panel[hidden]{display:none!important}.ats2-section-intro{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:.3rem .1rem}.ats2-section-intro>div{display:grid;gap:.18rem}.ats2-section-intro strong{font-size:1rem;color:var(--ems-text-deep)}.ats2-section-intro span{font-size:.82rem;color:var(--ems-muted)}
.ats2-card{border:1px solid var(--ems-border-card);background:var(--ems-surface);border-radius:8px;min-width:0;overflow:hidden}.ats2-card-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;padding:.9rem 1rem;border-bottom:1px solid var(--ems-border-light)}.ats2-card-head>div:first-child{display:grid;gap:.18rem}.ats2-card-head h3{margin:0;color:var(--ems-text-deep);font-size:.96rem}.ats2-card-head p{margin:0;color:var(--ems-muted);font-size:.8rem;line-height:1.45}.ats2-kicker{text-transform:uppercase;letter-spacing:.05em;font-size:.7rem;font-weight:600;color:var(--ems-muted)}.ats2-head-actions{display:flex;gap:.45rem;flex-wrap:wrap}
.ats2-default-head{align-items:center}.ats2-default-summary{display:flex;align-items:center;gap:.8rem;padding:1rem}.ats2-shift-mark{width:42px;height:42px;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft);display:grid;place-items:center;color:var(--ems-primary);flex:0 0 auto}.ats2-shift-mark svg{width:19px;height:19px}.ats2-default-copy{display:grid;gap:.13rem}.ats2-default-copy>span{font-size:.7rem;text-transform:uppercase;letter-spacing:.04em;color:var(--ems-muted);font-weight:600}.ats2-default-copy strong{font-size:1rem;color:var(--ems-text-deep);font-weight:600}.ats2-default-copy small{font-size:.78rem;color:var(--ems-muted)}.ats2-default-editor{display:grid;grid-template-columns:minmax(260px,1fr) auto;gap:.7rem;align-items:end;padding:.9rem 1rem;border-top:1px solid var(--ems-border-light);background:var(--ems-surface-soft)}.ats2-default-editor[hidden]{display:none!important}.ats2-editor-actions{display:flex;align-items:center;gap:.45rem}.ats2-summary-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.65rem;padding:1rem}.ats2-value-block{display:grid;gap:.2rem;padding:.75rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft)}.ats2-value-block>span{font-size:.72rem;text-transform:uppercase;letter-spacing:.04em;color:var(--ems-muted);font-weight:600}.ats2-value-block strong{font-size:.95rem;color:var(--ems-text-deep)}.ats2-value-block small{font-size:.76rem;color:var(--ems-muted)}
.ats2-table-wrap{width:100%;max-height:340px;overflow:auto}.ats2-table{width:100%;border-collapse:collapse;min-width:680px}.ats2-table th,.ats2-table td{padding:.72rem .8rem;border-bottom:1px solid var(--ems-border-light);text-align:left;vertical-align:middle;font-size:.8rem}.ats2-table th{position:sticky;top:0;z-index:1;font-size:.7rem;text-transform:uppercase;letter-spacing:.035em;color:var(--ems-muted);font-weight:600;background:var(--ems-surface-soft)}.ats2-table td strong{display:block;color:var(--ems-text-deep);font-weight:600}.ats2-table td small{display:block;color:var(--ems-muted);margin-top:.15rem}.ats2-table tbody tr:last-child td{border-bottom:0}.ats2-actions-col{width:92px}.ats2-row-actions{display:flex;gap:.35rem;align-items:center}.ats2-empty{text-align:center!important;color:var(--ems-muted)!important;padding:2rem!important}
.ats2-btn,.ats2-icon-btn,.ats2-link-btn,.ats2-text-action{font:inherit;cursor:pointer}.ats2-btn{min-height:38px;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text);display:inline-flex;align-items:center;justify-content:center;gap:.42rem;padding:.48rem .72rem;font-weight:600}.ats2-btn:hover{background:var(--ems-control-hover-bg)}.ats2-btn svg{width:16px;height:16px}.ats2-btn-primary{background:var(--ems-primary);border-color:var(--ems-primary);color:var(--ems-on-primary)}.ats2-icon-btn{width:36px;height:36px;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text);display:grid;place-items:center}.ats2-icon-btn:hover{background:var(--ems-control-hover-bg)}.ats2-icon-btn svg{width:16px;height:16px}.ats2-link-btn,.ats2-text-action{border:0;background:transparent;color:var(--ems-primary);font-weight:600;padding:.25rem}.ats2-text-action{display:inline-flex;align-items:center;gap:.3rem;margin:.15rem .9rem .9rem}.ats2-text-action svg{width:15px;height:15px}
.ats2-chip,.ats2-status{display:inline-flex;align-items:center;min-height:24px;padding:.18rem .45rem;border-radius:5px;font-size:.7rem;font-weight:600}.ats2-chip{background:var(--ems-surface-soft);color:var(--ems-muted);border:1px solid var(--ems-border-light)}.ats2-status.is-active{background:var(--ems-green-soft);color:var(--ems-green)}.ats2-status.is-inactive{background:var(--ems-surface-soft);color:var(--ems-muted);border:1px solid var(--ems-border-light)}
.ats2-policy-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.8rem}.ats2-policy-card{display:flex;flex-direction:column}.ats2-policy-summary,.ats2-leave-summary{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.55rem;padding:.9rem}.ats2-policy-summary>div,.ats2-leave-summary>div{display:grid;gap:.14rem;padding:.6rem;border-radius:8px;background:var(--ems-surface-soft);border:1px solid var(--ems-border-light)}.ats2-policy-summary span,.ats2-leave-summary span{font-size:.7rem;color:var(--ems-muted)}.ats2-policy-summary strong,.ats2-leave-summary strong{font-size:.84rem;color:var(--ems-text-deep)}.ats2-compact-list{display:grid;border-top:1px solid var(--ems-border-light)}.ats2-compact-list>div{display:flex;justify-content:space-between;align-items:center;gap:1rem;padding:.65rem .9rem;border-bottom:1px solid var(--ems-border-light);font-size:.78rem}.ats2-compact-list>div:last-child{border-bottom:0}
.ats2-dialog{border:0;padding:0;background:transparent;max-width:none;max-height:none;width:100vw;height:100vh;inset:0;margin:0}.ats2-dialog[open]{display:grid;place-items:center}.ats2-dialog::backdrop{background:color-mix(in srgb,var(--ems-text-deep) 32%,transparent);backdrop-filter:blur(6px)}.ats2-dialog-card{width:min(760px,calc(100vw - 32px));max-height:calc(100vh - 48px);overflow:auto;background:var(--ems-surface);border:1px solid var(--ems-border-card);border-radius:8px;box-shadow:var(--ems-shadow-lg);color:var(--ems-text)}.ats2-dialog-sm{width:min(680px,calc(100vw - 32px))}.ats2-dialog-lg{width:min(900px,calc(100vw - 32px))}.ats2-dialog-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;padding:1rem;border-bottom:1px solid var(--ems-border-light)}.ats2-dialog-head>div{display:grid;gap:.15rem}.ats2-dialog-head h3{margin:0;color:var(--ems-text-deep);font-size:1.05rem}.ats2-dialog-head p{margin:0;color:var(--ems-muted);font-size:.8rem}.ats2-dialog-close{width:38px;height:38px;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text);display:grid;place-items:center;cursor:pointer;flex:0 0 auto}.ats2-dialog-close svg{width:17px;height:17px}.ats2-dialog-actions{display:flex;justify-content:flex-end;gap:.5rem;padding:.85rem 1rem;border-top:1px solid var(--ems-border-light)}
.ats2-drawer-shell{position:fixed;inset:0;z-index:2100;display:flex;justify-content:flex-end;overflow:hidden}.ats2-drawer-shell[hidden]{display:none!important}.ats2-drawer-backdrop{position:absolute;inset:0;border:0;margin:0;padding:0;background:color-mix(in srgb,var(--ems-text-deep) 32%,transparent);backdrop-filter:blur(6px);cursor:default}.ats2-drawer{position:relative;width:min(540px,100vw);height:100%;background:var(--ems-surface);border-left:1px solid var(--ems-border-card);box-shadow:var(--ems-shadow-lg);color:var(--ems-text);display:flex;flex-direction:column;overflow:hidden}.ats2-drawer-form{height:100%;display:flex;flex-direction:column;min-height:0}.ats2-drawer-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;padding:1rem 1rem .9rem;border-bottom:1px solid var(--ems-border-light);background:var(--ems-surface);flex:0 0 auto}.ats2-drawer-head>div{display:grid;gap:.16rem}.ats2-drawer-head h3{margin:0;color:var(--ems-text-deep);font-size:1.05rem}.ats2-drawer-head p{margin:0;color:var(--ems-muted);font-size:.8rem;line-height:1.45}.ats2-drawer-body{overflow:auto;min-height:0;flex:1;background:var(--ems-surface)}.ats2-drawer-actions{display:flex;justify-content:flex-end;gap:.5rem;padding:.85rem 1rem;border-top:1px solid var(--ems-border-light);background:var(--ems-surface);flex:0 0 auto}.ats2-drawer .ats2-scope-row{grid-template-columns:1fr 1fr;padding:1rem}.ats2-drawer .ats2-form-grid{grid-template-columns:1fr 1fr}.ats2-drawer .ats2-form-grid-compact{grid-template-columns:1fr 1fr}.ats2-drawer .ats2-leave-editor{padding:.85rem 1rem 1rem}.ats2-drawer .ats2-note{margin:0 1rem 1rem}
.ats2-form-grid,.ats2-scope-row{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.75rem;padding:1rem}.ats2-scope-row{grid-template-columns:repeat(4,minmax(0,1fr));border-bottom:1px solid var(--ems-border-light)}.ats2-form-grid-compact{padding:0;grid-template-columns:repeat(5,minmax(0,1fr));gap:.55rem}.ats2-field{display:grid;gap:.3rem;min-width:0}.ats2-field>span{font-size:.73rem;font-weight:600;color:var(--ems-muted)}.ats2-field input,.ats2-field select,.ats2-field textarea{width:100%;min-height:40px;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text);font:inherit;padding:.5rem .65rem;outline:0}.ats2-field textarea{resize:vertical}.ats2-field input:focus,.ats2-field select:focus,.ats2-field textarea:focus{border-color:var(--ems-primary)}.ats2-span-2{grid-column:span 2}.ats2-policy-fields{padding:0}.ats2-policy-fields[hidden]{display:none!important}.ats2-note{margin:0 1rem 1rem}.ats2-leave-editor{display:grid;padding:.85rem 1rem;gap:.7rem}.ats2-leave-row{border:1px solid var(--ems-border-light);border-radius:8px;padding:.75rem;background:var(--ems-surface-soft)}.ats2-leave-row-title{display:flex;justify-content:space-between;align-items:center;gap:1rem;margin-bottom:.65rem}.ats2-leave-row-title strong{color:var(--ems-text-deep)}.ats2-leave-row p{margin:0;color:var(--ems-muted);font-size:.78rem}.ats2-switch-label{display:inline-flex;align-items:center;gap:.35rem;color:var(--ems-muted);font-size:.76rem}
.ats2-btn:focus-visible,.ats2-icon-btn:focus-visible,.ats2-tab:focus-visible{outline:2px solid var(--ems-primary);outline-offset:2px}.ats2-row-actions{white-space:nowrap}.ats2-default-editor{min-width:0}.ats2-default-editor .ats2-field{min-width:0}
@media(max-width:1100px){.ats2-policy-grid{grid-template-columns:1fr}.ats2-scope-row{grid-template-columns:repeat(2,minmax(0,1fr))}.ats2-form-grid-compact{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:720px){.ats2-panel{padding:.55rem}.ats2-tabs{padding:.35rem}.ats2-section-intro,.ats2-card-head{align-items:stretch;flex-direction:column}.ats2-default-editor,.ats2-summary-grid,.ats2-form-grid,.ats2-scope-row,.ats2-form-grid-compact{grid-template-columns:1fr}.ats2-span-2{grid-column:span 1}.ats2-policy-summary,.ats2-leave-summary{grid-template-columns:1fr}.ats2-dialog-card{width:calc(100vw - 18px)}.ats2-dialog-actions{position:sticky;bottom:0;background:var(--ems-surface)}.ats2-drawer{width:100vw;border-left:0}.ats2-drawer .ats2-scope-row,.ats2-drawer .ats2-form-grid,.ats2-drawer .ats2-form-grid-compact{grid-template-columns:1fr}.ats2-drawer-actions{position:sticky;bottom:0}}

/* Approved attendance settings redesign: only scoped theme variables */
.ats2-page{font-family:'Outfit',var(--ems-font,system-ui);max-width:none;gap:.85rem}
.ats2-page .ats2-header{border:1px solid var(--ems-border-card);background:var(--ems-surface);border-radius:8px;padding:1.15rem 1.25rem}
.ats2-page .ats2-title-icon{background:var(--ems-purple-soft);color:var(--ems-purple);border-color:var(--ems-border-light)}
.ats2-design-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.8rem}
.ats2-design-kpi{display:flex;flex-direction:row-reverse;align-items:center;justify-content:space-between;gap:.65rem;padding:1rem;background:var(--ems-surface);border:1px solid var(--ems-border-card);border-radius:8px;min-width:0}
.ats2-design-kpi>div{display:grid;gap:.17rem;min-width:0}
.ats2-design-kpi small{color:var(--ems-muted);font-size:.73rem}.ats2-design-kpi strong{font-size:1.28rem;font-weight:600;color:var(--ems-text-deep)}.ats2-design-kpi div span{color:var(--ems-muted);font-size:.66rem}
.ats2-design-icon{display:grid;place-items:center;height:43px;width:43px;flex:none;border-radius:8px}
.ats2-design-icon svg{height:21px;width:21px}
.ats2-design-kpi.purple .ats2-design-icon{background:var(--ems-purple-soft);color:var(--ems-purple)}
.ats2-design-kpi.green .ats2-design-icon{background:var(--ems-green-soft);color:var(--ems-green)}
.ats2-design-kpi.orange .ats2-design-icon{background:var(--ems-orange-soft);color:var(--ems-orange)}
.ats2-design-kpi.blue .ats2-design-icon{background:var(--ems-blue-soft);color:var(--ems-blue)}
.ats2-page .ats2-workspace{background:var(--ems-surface);border-radius:8px}
.ats2-page .ats2-tab{font-weight:500}.ats2-page .ats2-tab.is-active{background:var(--ems-text-deep);color:var(--ems-surface)}
.ats2-page .ats2-default-card{border-color:var(--ems-border-card);background:var(--ems-surface)}
.ats2-design-schedule-strip{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:0;margin:0 .85rem .85rem;padding:.8rem .3rem;background:var(--ems-purple-soft);border-radius:8px}
.ats2-design-schedule-strip>div{min-width:0;display:grid;gap:.18rem;padding:.2rem .72rem;border-right:1px solid var(--ems-border-control)}.ats2-design-schedule-strip>div:last-child{border-right:0}
.ats2-design-schedule-strip svg{width:18px;height:18px;color:var(--ems-purple)}.ats2-design-schedule-strip span{font-size:.67rem;color:var(--ems-muted)}.ats2-design-schedule-strip strong{font-size:.78rem;color:var(--ems-text-deep);font-weight:600;overflow-wrap:anywhere}
.ats2-page .ats2-card{border:1px solid var(--ems-border-card);border-radius:8px}.ats2-page .ats2-default-card .ats2-card-head{padding:1rem}
.ats2-page .ats2-table-wrap{overflow-x:auto;overflow-y:auto;max-height:370px;scrollbar-width:thin}
.ats2-page .ats2-table{min-width:730px}.ats2-page .ats2-table thead th{position:sticky;top:0;z-index:2;background:var(--ems-surface-soft)}
.ats2-page .ats2-code{font-size:.7rem;color:var(--ems-muted)}
.ats2-page .ats2-btn-primary{background:var(--ems-primary-gradient);color:var(--ems-on-primary)}
.ats2-page :is(button,select,input,textarea):focus-visible{outline:2px solid var(--ems-primary);outline-offset:2px}
@media(max-width:1040px){.ats2-design-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.ats2-design-schedule-strip{grid-template-columns:repeat(3,minmax(0,1fr));row-gap:.8rem}}
@media(max-width:620px){.ats2-design-kpis{grid-template-columns:1fr 1fr}.ats2-design-kpi{padding:.65rem}.ats2-design-schedule-strip{grid-template-columns:1fr 1fr}.ats2-design-schedule-strip>div{border:0}}

/* V4 Settings subpage polish: compact, informative, action-oriented layouts. */
.ats2-page,.ats2-page *{min-width:0;box-sizing:border-box}
.ats2-page .ats2-panel{padding:1rem;gap:.85rem}
.ats2-page .ats2-tabs{gap:.3rem;padding:.5rem .75rem}
.ats2-page .ats2-section-intro{padding:.25rem .2rem .45rem}
.ats2-page .ats2-card-head{padding:1rem;gap:.7rem}
.ats2-page .ats2-card-head h3{font-size:.98rem;font-weight:600}
.ats2-page .ats2-card-head p{font-size:.75rem}
.ats2-page .ats2-btn{font-size:.79rem;font-weight:500;white-space:nowrap}
.ats2-page .ats2-btn-primary{background:var(--ems-primary-gradient);border-color:var(--ems-primary);color:var(--ems-on-primary)}
.ats2-page .ats2-policy-grid{grid-template-columns:repeat(3,minmax(0,1fr));align-items:stretch;gap:.75rem}
.ats2-page .ats2-policy-card{position:relative;min-height:222px;display:flex;flex-direction:column}
.ats2-page .ats2-policy-card .ats2-card-head{border-bottom:0;align-items:flex-start;gap:.5rem}
.ats2-page .ats2-policy-card .ats2-card-head>div:first-child{display:grid;grid-template-columns:38px minmax(0,1fr);column-gap:.6rem;align-items:center}
.ats2-page .ats2-policy-card .ats2-policy-head-icon{grid-row:1/4;width:38px;height:38px;display:grid;place-items:center;border-radius:8px;background:var(--ems-purple-soft);color:var(--ems-purple)}
.ats2-page .ats2-policy-card .ats2-policy-head-icon svg{width:19px;height:19px}
.ats2-page .ats2-policy-card.is-leave .ats2-policy-head-icon{background:var(--ems-green-soft);color:var(--ems-green)}
.ats2-page .ats2-policy-card.is-overtime .ats2-policy-head-icon{background:var(--ems-blue-soft);color:var(--ems-blue)}
.ats2-page .ats2-policy-card .ats2-kicker{color:var(--ems-muted);font-size:.65rem}
.ats2-page .ats2-policy-card .ats2-card-head h3{font-size:.95rem}
.ats2-page .ats2-policy-card .ats2-card-head p{font-size:.72rem}
.ats2-page .ats2-policy-card .ats2-btn{flex:none;padding:.38rem .55rem;min-height:34px}
.ats2-page .ats2-policy-summary,.ats2-page .ats2-leave-summary{margin-top:auto;gap:.5rem;padding:0 1rem 1rem}
.ats2-page .ats2-policy-summary>div,.ats2-page .ats2-leave-summary>div{padding:.65rem .7rem;background:var(--ems-surface-soft);border:1px solid var(--ems-border-light);border-radius:6px}
.ats2-page .ats2-text-action{margin:.1rem .85rem .8rem;align-self:start;font-size:.76rem}
.ats2-page .ats2-table-wrap{min-width:0;max-height:420px;overflow:auto;overscroll-behavior:contain}
.ats2-page .ats2-table{min-width:680px}
.ats2-page .ats2-table td{padding:.66rem .75rem}
.ats2-page .ats2-table tr:last-child td{border-bottom:0}
.ats2-page .ats2-empty-content{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.25rem;padding:.45rem 0;color:var(--ems-muted)}
.ats2-page .ats2-empty-content svg{width:24px;height:24px;color:var(--ems-green)}
.ats2-page .ats2-empty-content strong{color:var(--ems-text);font-weight:600}
.ats2-page .ats2-empty-content span{font-size:.75rem}
.ats2-page .ats2-holiday-tools{padding:.75rem 1rem;display:grid;grid-template-columns:minmax(110px,.8fr) minmax(160px,1fr) minmax(200px,1.7fr) auto;align-items:end;gap:.65rem;background:var(--ems-surface-soft);border-bottom:1px solid var(--ems-border-light)}
.ats2-page .ats2-holiday-tools .ats2-field>span{font-size:.7rem}
.ats2-page .ats2-holiday-tools .ats2-field :is(input,select){min-height:37px;font-size:.78rem}
.ats2-page .ats2-holiday-tools .ats2-btn{height:37px}
.ats2-page .ats2-holidays-table{min-width:600px}
.ats2-page .ats2-holiday-footer{padding:.65rem 1rem;border-top:1px solid var(--ems-border-light);font-size:.72rem;color:var(--ems-muted);display:flex;justify-content:space-between;gap:.6rem;flex-wrap:wrap}
.ats2-page [data-ats2-holiday-row][hidden],.ats2-page [data-ats2-holiday-empty][hidden]{display:none!important}
.ats2-page .ats2-holiday-no-match{color:var(--ems-orange)}
.ats2-page .ats2-source-tools{padding:.75rem 1rem;display:grid;grid-template-columns:minmax(140px,.6fr) minmax(160px,.7fr);gap:.65rem;border-bottom:1px solid var(--ems-border-light)}
.ats2-page .ats2-source-result{padding:.85rem 1rem;color:var(--ems-text);font-size:.78rem;line-height:1.45}
.ats2-page .ats2-source-result dl{display:grid;grid-template-columns:9rem minmax(0,1fr);gap:.28rem .75rem;margin:0}
.ats2-page .ats2-source-result dt{color:var(--ems-muted)}
.ats2-page .ats2-source-result dd{margin:0;overflow-wrap:anywhere}
@media(max-width:740px){.ats2-page .ats2-source-tools{grid-template-columns:1fr}.ats2-page .ats2-source-result dl{grid-template-columns:1fr}}
@media(max-width:1150px){.ats2-page .ats2-policy-grid{grid-template-columns:1fr 1fr}.ats2-page .ats2-holiday-tools{grid-template-columns:1fr 1fr}.ats2-page .ats2-holiday-tools .ats2-btn{justify-self:start}}
@media(max-width:740px){.ats2-page .ats2-policy-grid{grid-template-columns:1fr}.ats2-page .ats2-holiday-tools{grid-template-columns:1fr 1fr}.ats2-page .ats2-holiday-search{grid-column:span 2}.ats2-page .ats2-panel{padding:.6rem}}
@media(max-width:450px){.ats2-page .ats2-holiday-tools{grid-template-columns:1fr}.ats2-page .ats2-holiday-search{grid-column:auto}}

/* Attendance Rules clarity update — uses the existing HRMS theme tokens. */
.ats2-page .ats2-policy-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
.ats2-page .ats2-policy-card{min-height:0}
.ats2-policy-guide{display:flex;align-items:center;gap:.85rem;padding:.9rem 1rem;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface-soft)}
.ats2-policy-guide .ats2-guide-icon{display:grid;place-items:center;flex:0 0 34px;height:34px;border-radius:8px;background:var(--ems-purple-soft);color:var(--ems-purple)}
.ats2-policy-guide>div{flex:1}.ats2-policy-guide strong{font-size:.86rem;color:var(--ems-text-deep)}.ats2-policy-guide p{font-size:.75rem;color:var(--ems-muted);margin:.2rem 0 0;line-height:1.55}
.ats2-policy-guide .ats2-btn{white-space:nowrap;text-decoration:none}
.ats2-policy-impact-list{display:grid;gap:.45rem;padding:0 1rem 1rem;font-size:.77rem;color:var(--ems-muted)}
.ats2-policy-impact-list span{padding:.5rem .65rem;background:var(--ems-surface-soft);border:1px solid var(--ems-border-light);border-radius:6px}
.ats2-page .ats2-policy-card.is-requests .ats2-policy-head-icon{background:var(--ems-purple-soft);color:var(--ems-purple)}
.ats2-page .ats2-policy-card.is-requests .ats2-text-action{margin:0 1rem 1rem;text-decoration:none}
.ats2-policy-explain-row{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.65rem}
.ats2-policy-explain-row>div{display:grid;grid-template-columns:20px minmax(0,1fr);gap:.2rem .5rem;padding:.85rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft)}
.ats2-policy-explain-row svg{width:18px;height:18px;grid-row:1 / span 2;color:var(--ems-primary)}
.ats2-policy-explain-row strong{color:var(--ems-text-deep);font-size:.8rem}.ats2-policy-explain-row span{font-size:.75rem;color:var(--ems-muted);line-height:1.5}
.ats2-page .ats2-drawer-shell{justify-content:center;align-items:center;padding:12px}
.ats2-page .ats2-drawer{width:min(990px,calc(100vw - 24px));height:auto;max-height:calc(100dvh - 24px);position:relative;border:1px solid var(--ems-border-card);border-radius:8px;box-shadow:var(--ems-shadow-md);overflow:hidden}
.ats2-page .ats2-drawer-form{max-height:calc(100dvh - 24px);display:flex;flex-direction:column}
.ats2-page .ats2-drawer-body{overflow-y:auto;min-height:0}
.ats2-policy-inline-help{margin:.8rem 1rem 0;display:flex;align-items:flex-start;gap:.5rem;font-size:.77rem;color:var(--ems-muted);padding:.7rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft)}
.ats2-policy-inline-help svg{width:17px;flex:0 0 17px;color:var(--ems-primary)}
.ats2-rule-preview{margin:.85rem 1rem 1rem;border:1px solid var(--ems-border-card);border-radius:8px;overflow:hidden}
.ats2-rule-preview[hidden],.ats2-rule-preview [hidden]{display:none!important}
.ats2-rule-preview header{padding:.85rem 1rem;background:var(--ems-surface-soft);border-bottom:1px solid var(--ems-border-light)}
.ats2-rule-preview h4{font-size:.9rem;color:var(--ems-text-deep);margin:.2rem 0}.ats2-rule-preview p{font-size:.76rem;color:var(--ems-muted);margin:0;line-height:1.5}
.ats2-preview-controls{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.65rem;padding:.85rem 1rem}
.ats2-preview-result{margin:0 1rem .7rem;padding:.75rem .85rem;border:1px solid var(--ems-border-light);background:var(--ems-surface-soft);border-radius:6px;font-size:.79rem;line-height:1.6;color:var(--ems-text-deep)}
.ats2-rule-preview small{display:block;margin:0 1rem .85rem;color:var(--ems-muted);font-size:.72rem;line-height:1.5}
@media(max-width:900px){.ats2-page .ats2-policy-grid{grid-template-columns:1fr}.ats2-policy-explain-row{grid-template-columns:1fr}.ats2-policy-guide{flex-wrap:wrap}.ats2-preview-controls{grid-template-columns:1fr 1fr}}
@media(max-width:600px){.ats2-preview-controls{grid-template-columns:1fr}.ats2-page .ats2-drawer-shell{padding:6px}.ats2-page .ats2-drawer{width:calc(100vw - 12px);max-height:calc(100dvh - 12px)}.ats2-page .ats2-drawer-form{max-height:calc(100dvh - 12px)}}


/* V5: full-width in-page policy editor. No overlay or side drawer. */
.ats2-inline-policy-editor [hidden]{display:none!important}
.ats2-advanced{margin:.2rem 1.25rem .8rem;border:1px solid var(--ems-border-light);border-radius:8px;overflow:hidden}
.ats2-advanced summary{display:flex;align-items:center;gap:.65rem;padding:.75rem .9rem;cursor:pointer;background:var(--ems-surface-soft);font-size:.82rem;font-weight:600;color:var(--ems-text-deep);list-style:none}
.ats2-advanced summary::-webkit-details-marker{display:none}.ats2-advanced summary svg{width:17px;height:17px;color:var(--ems-muted)}.ats2-advanced summary svg:last-child{margin-left:auto}
.ats2-advanced[open] summary{border-bottom:1px solid var(--ems-border-light)}
.ats2-inline-policy-editor .ats2-advanced .ats2-form-grid{padding:.9rem}

.ats2-page .ats2-inline-policy-editor{position:relative;inset:auto;z-index:auto;display:block;padding:0;margin:0;background:transparent;overflow:visible;scroll-margin-top:90px}
.ats2-page .ats2-inline-policy-editor[hidden]{display:none!important}
.ats2-page .ats2-inline-policy-editor .ats2-drawer{width:100%;max-height:none;height:auto;border:1px solid var(--ems-border-card);border-radius:8px;box-shadow:none;background:var(--ems-surface);display:block}
.ats2-page .ats2-inline-policy-editor .ats2-drawer-form{max-height:none;height:auto;display:block;overflow:visible}
.ats2-page .ats2-inline-policy-editor .ats2-drawer-body{overflow:visible;height:auto;display:block}
.ats2-page .ats2-inline-policy-editor .ats2-drawer-head{position:relative;padding:1.1rem 1.25rem}
.ats2-page .ats2-inline-policy-editor .ats2-drawer-actions{position:sticky;bottom:0;z-index:2;box-shadow:0 -2px 9px var(--ems-border-light)}
.ats2-page .ats2-inline-policy-editor .ats2-scope-row{grid-template-columns:repeat(2,minmax(0,1fr));padding:1.1rem 1.25rem}
.ats2-page .ats2-inline-policy-editor .ats2-form-grid{grid-template-columns:repeat(2,minmax(0,1fr));padding:1.1rem 1.25rem}
.ats2-page .ats2-inline-policy-editor .ats2-form-grid-compact{grid-template-columns:repeat(3,minmax(0,1fr));padding:0}
.ats2-page .ats2-inline-policy-editor .ats2-leave-editor{padding:1.1rem 1.25rem}
.ats2-page .ats2-inline-policy-editor .ats2-drawer-backdrop{display:none}
.ats2-editor-steps{display:flex;gap:.5rem;flex-wrap:wrap;padding:.8rem 1.25rem;border-bottom:1px solid var(--ems-border-light);background:var(--ems-surface-soft)}
.ats2-editor-steps span{display:flex;gap:.4rem;align-items:center;font-size:.74rem;color:var(--ems-muted)}.ats2-editor-steps span+span{margin-left:.5rem}.ats2-editor-steps svg{width:15px;height:15px}
.ats2-standard-banner{display:flex;justify-content:space-between;gap:1rem;border:1px solid var(--ems-border-card);background:var(--ems-surface-soft);border-radius:8px;padding:.85rem 1rem;margin-bottom:.85rem}
.ats2-standard-banner>div{display:grid;grid-template-columns:24px minmax(0,1fr);gap:.2rem .55rem}.ats2-standard-banner svg{width:20px;height:20px;grid-row:1/span 2;color:var(--ems-primary)}
.ats2-standard-banner strong{font-size:.84rem}.ats2-standard-banner p{grid-column:2;color:var(--ems-muted);margin:0;font-size:.75rem;line-height:1.5}
.ats2-standard-banner>span{white-space:nowrap;align-self:flex-start;border:1px solid var(--ems-border-control);border-radius:5px;padding:.25rem .45rem;font-size:.7rem;color:var(--ems-muted)}
@media(max-width:700px){.ats2-page .ats2-inline-policy-editor .ats2-scope-row,.ats2-page .ats2-inline-policy-editor .ats2-form-grid,.ats2-page .ats2-inline-policy-editor .ats2-form-grid-compact{grid-template-columns:1fr}.ats2-editor-steps span+span{margin-left:0}.ats2-standard-banner{flex-wrap:wrap}}

/* Selected design: two-panel Attendance Settings policy workspace. */
.ats2-page .ats2-policy-editor-column .ats2-btn-primary{background:var(--ems-primary-gradient,var(--ems-primary));color:var(--ems-on-primary)}
.ats2-page .ats2-design-kpis[hidden]{display:none!important}
.ats2-page .ats2-workspace{background:transparent;border:0;overflow:visible}
.ats2-page .ats2-tabs{background:transparent;padding:.3rem 0 .75rem;border-bottom:1px solid var(--ems-border-light);gap:.4rem}
.ats2-page .ats2-tab.is-active{background:var(--ems-purple-soft);color:var(--ems-primary);border-radius:6px}
.ats2-page .ats2-tab{font-size:.82rem}
.ats2-page .ats2-policy-panel{padding:.8rem 0;display:block}
.ats2-page .ats2-policy-panel[hidden]{display:none!important}
.ats2-page .ats2-policy-layout{display:grid;grid-template-columns:minmax(235px,.35fr) minmax(0,1fr);gap:1rem;align-items:stretch}
.ats2-policy-menu{min-width:0;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);padding:1rem;display:flex;flex-direction:column;gap:1.1rem}
.ats2-policy-menu-heading h2{font-size:1.06rem;color:var(--ems-text-deep);margin:0 0 .3rem;font-weight:600}.ats2-policy-menu-heading p{font-size:.78rem;color:var(--ems-muted);line-height:1.6;margin:0}
.ats2-policy-menu-list{display:grid;gap:.65rem}
.ats2-policy-choice{min-width:0;display:flex;align-items:center;text-align:left;gap:.75rem;border:1px solid var(--ems-border-card);background:var(--ems-surface);padding:.88rem .8rem;border-radius:8px;color:var(--ems-text);font:inherit;cursor:pointer;transition:border-color .15s,background .15s}
.ats2-policy-choice:hover,.ats2-policy-choice:focus-visible{background:var(--ems-surface-soft);border-color:var(--ems-primary);outline:0}
.ats2-policy-choice.is-selected{border-color:var(--ems-primary);background:var(--ems-purple-soft);box-shadow:inset 0 0 0 1px var(--ems-primary)}
.ats2-policy-choice .ats2-choice-icon{flex:0 0 30px;color:var(--ems-primary);display:grid;place-items:center}.ats2-policy-choice .ats2-choice-icon svg{height:21px;width:21px}
.ats2-choice-copy{display:grid;gap:.22rem;flex:1;min-width:0}.ats2-choice-copy strong{font-size:.85rem;font-weight:600;color:var(--ems-text-deep)}.ats2-choice-copy small{font-size:.71rem;color:var(--ems-muted);line-height:1.48}
.ats2-choice-arrow{height:17px;width:17px;color:var(--ems-muted);flex:0 0 17px}
.ats2-policy-preset{margin-top:auto;padding:.9rem;border:1px solid var(--ems-border-card);background:var(--ems-surface-soft);border-radius:8px;display:grid;gap:.65rem}
.ats2-policy-preset-header{display:flex;gap:.7rem}.ats2-policy-preset-header>svg{height:20px;width:20px;color:var(--ems-primary);flex:0 0 auto}.ats2-policy-preset strong{font-size:.85rem;color:var(--ems-text-deep)}.ats2-policy-preset p,.ats2-policy-preset small{color:var(--ems-muted);margin:.25rem 0 0;line-height:1.5;font-size:.72rem}
.ats2-policy-preset-bottom{display:flex;align-items:center;gap:.5rem;justify-content:space-between;flex-wrap:wrap}.ats2-preset-state{display:inline-flex;gap:.3rem;align-items:center;font-size:.72rem;font-weight:600;color:var(--ems-green);background:var(--ems-green-soft);border-radius:5px;padding:.4rem .5rem}.ats2-preset-state svg{width:15px;height:15px}
.ats2-policy-preset-bottom .ats2-btn{font-size:.73rem;padding:.4rem .6rem}
.ats2-policy-editor-column{min-width:0}
.ats2-page .ats2-policy-editor-column .ats2-inline-policy-editor,.ats2-page .ats2-policy-editor-column .ats2-drawer{margin:0;max-height:none;min-height:100%;overflow:hidden}
.ats2-page .ats2-inline-policy-editor .ats2-drawer-form{height:100%;display:flex;flex-direction:column}
.ats2-page .ats2-policy-editor-column .ats2-drawer-head{display:flex;align-items:center;gap:.8rem;padding:1rem 1.1rem .85rem;border-bottom:0}
.ats2-selected-policy-head>div{min-width:0;flex:1}.ats2-selected-policy-head h3{font-size:1.22rem!important;margin:.2rem 0!important}.ats2-selected-policy-head p{font-size:.78rem!important;margin:0!important}
.ats2-policy-leading-icon{width:40px;height:40px;border-radius:8px;background:var(--ems-purple-soft);color:var(--ems-primary);display:grid;place-items:center;flex:0 0 40px}.ats2-policy-leading-icon svg{width:21px;height:21px}
.ats2-current-scope{border:1px solid var(--ems-border-control);padding:.4rem .55rem;border-radius:5px;color:var(--ems-muted);font-size:.7rem;white-space:nowrap}
.ats2-policy-subtabs{display:flex;gap:.7rem;align-items:center;overflow-x:auto;border-bottom:1px solid var(--ems-border-light);padding:0 1.1rem}
.ats2-policy-subtabs[hidden]{display:none!important}
.ats2-policy-subtab{border:0;border-bottom:2px solid transparent;cursor:pointer;background:transparent;color:var(--ems-muted);padding:.7rem .3rem;font:inherit;font-weight:600;font-size:.78rem;white-space:nowrap}
.ats2-policy-subtab:hover{color:var(--ems-text-deep)}.ats2-policy-subtab.is-active{border-color:var(--ems-primary);color:var(--ems-primary)}
.ats2-page .ats2-policy-editor-column .ats2-drawer-body{display:grid;grid-template-columns:minmax(0,1fr) minmax(225px,.58fr);grid-template-rows:auto 1fr;align-items:start;gap:.7rem;padding:.9rem 1rem;flex:1}
.ats2-page .ats2-policy-editor-column .ats2-scope-row{grid-column:1/-1;display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.6rem;padding:.7rem;background:var(--ems-surface-soft);border:1px solid var(--ems-border-light);border-radius:8px;margin:0}
.ats2-page .ats2-policy-editor-column .ats2-policy-fields{grid-column:1;min-width:0;border:1px solid var(--ems-border-light);border-radius:8px;padding:.8rem;margin:0}
.ats2-page .ats2-policy-fields[hidden],.ats2-page .ats2-rule-subsection[hidden],.ats2-page .ats2-leave-row[hidden]{display:none!important}
.ats2-page .ats2-policy-editor-column .ats2-rule-preview{grid-column:2;grid-row:2;margin:0;min-width:0;border-radius:8px}
.ats2-rule-subsection h4{display:flex;align-items:center;gap:.5rem;margin:0 0 .3rem;color:var(--ems-text-deep);font-size:.9rem}.ats2-rule-subsection h4 svg{width:18px;height:18px;color:var(--ems-primary)}.ats2-rule-subsection>p{margin:0 0 .75rem;font-size:.75rem;color:var(--ems-muted);line-height:1.5}
.ats2-page .ats2-rule-subsection .ats2-form-grid{grid-template-columns:repeat(2,minmax(0,1fr));padding:0;gap:.7rem}
.ats2-unit-field{display:flex;align-items:center;border-radius:6px;border:1px solid var(--ems-border-control);overflow:hidden;background:var(--ems-surface)}.ats2-unit-field>input{min-width:0;width:100%;border:none!important;box-shadow:none!important;background:transparent!important}.ats2-unit-field>span{padding:.45rem .55rem;border-left:1px solid var(--ems-border-light);color:var(--ems-muted);background:var(--ems-surface-soft);font-size:.74rem}
.ats2-page .ats2-rule-subsection .ats2-note{margin-top:.75rem}
.ats2-page .ats2-policy-editor-column .ats2-leave-editor{padding:0}
.ats2-page .ats2-policy-editor-column .ats2-leave-row{border:0;padding:0}
.ats2-page .ats2-policy-editor-column .ats2-drawer-actions{position:relative;display:flex;justify-content:space-between;margin-top:auto;padding:.9rem 1.1rem;border-top:1px solid var(--ems-border-light);box-shadow:none}
.ats2-page .ats2-reset-link{margin-right:auto}
.ats2-page .ats2-policy-editor-column .ats2-rule-preview header{padding:.85rem .8rem;background:var(--ems-purple-soft)}
.ats2-page .ats2-rule-preview .ats2-kicker{display:flex;align-items:center;gap:.35rem;color:var(--ems-primary)}.ats2-page .ats2-rule-preview .ats2-kicker svg{width:15px;height:15px}
.ats2-preview-line{display:flex;justify-content:space-between;gap:.6rem;align-items:center;border-bottom:1px solid var(--ems-border-light);padding:.58rem 0;font-size:.72rem}.ats2-preview-line:last-child{border-bottom:0}.ats2-preview-line strong{white-space:nowrap;color:var(--ems-text-deep)}.ats2-preview-emphasis{background:var(--ems-purple-soft);margin:.4rem -.35rem -.3rem;padding:.65rem .4rem;border-radius:6px;color:var(--ems-primary)}
.ats2-page .ats2-preview-result{padding:.2rem .6rem;margin:.6rem .6rem;border:0;background:transparent;font-size:.76rem}
.ats2-page .ats2-preview-controls{grid-template-columns:1fr;gap:.5rem;padding:.7rem}
.ats2-page .ats2-approval-info{border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);min-height:100%;padding:1rem;display:grid;align-content:start;gap:1rem}.ats2-page .ats2-approval-info[hidden]{display:none!important}
.ats2-approval-heading{display:flex;align-items:center;gap:.7rem}.ats2-approval-heading h2{margin:.2rem 0;font-size:1.14rem}.ats2-approval-heading p{margin:0;color:var(--ems-muted);font-size:.77rem}
.ats2-approval-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.75rem}.ats2-approval-grid article{border:1px solid var(--ems-border-light);border-radius:8px;padding:.85rem;display:grid;align-content:start;gap:.45rem}.ats2-approval-grid svg{color:var(--ems-primary);height:20px;width:20px}.ats2-approval-grid strong{font-size:.82rem}.ats2-approval-grid p{margin:0;color:var(--ems-muted);font-size:.75rem;line-height:1.55}
.ats2-approval-footer{display:flex;justify-content:flex-end;gap:.55rem}.ats2-approval-footer a{text-decoration:none}
.ats2-approval-steps{display:flex;align-items:center;gap:.45rem;flex-wrap:wrap;margin:.85rem 0}.ats2-approval-steps>div{display:flex;align-items:center;gap:.35rem;padding:.5rem;border-radius:6px;background:var(--ems-surface-soft);font-size:.72rem}.ats2-approval-steps svg{width:16px;height:16px;color:var(--ems-primary)}
.ats2-page .ats2-overrides-disclosure{border:1px solid var(--ems-border-card);border-radius:8px;overflow:hidden;background:var(--ems-surface)}
.ats2-page .ats2-overrides-disclosure>summary{list-style:none;display:flex;align-items:center;justify-content:space-between;cursor:pointer;padding:.8rem 1rem;gap:.5rem}.ats2-page .ats2-overrides-disclosure>summary::-webkit-details-marker{display:none}
.ats2-page .ats2-overrides-disclosure>summary span{display:flex;align-items:center;gap:.55rem;flex-wrap:wrap}.ats2-page .ats2-overrides-disclosure>summary span svg{width:17px;height:17px;color:var(--ems-primary)}.ats2-page .ats2-overrides-disclosure>summary small{color:var(--ems-muted)}
.ats2-page .ats2-overrides-disclosure>summary>svg{width:17px;height:17px}.ats2-page .ats2-overrides-disclosure[open]>summary{border-bottom:1px solid var(--ems-border-light)}
.ats2-page .ats2-overrides-disclosure .ats2-card{border:0}
.ats2-employee-guidance{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem}.ats2-employee-guidance .ats2-card>.ats2-note{margin:1rem}.ats2-card-actions{display:flex;gap:.5rem;flex-wrap:wrap;padding:0 1rem 1rem}.ats2-card-actions a{text-decoration:none}.ats2-integration-state{margin:0 1rem 1rem;padding:.7rem .8rem;border:1px solid var(--ems-border-light);border-radius:6px;background:var(--ems-surface-soft);color:var(--ems-muted);font-size:.75rem;line-height:1.5}.ats2-integration-state.is-success{border-color:var(--ems-green);color:var(--ems-green);background:var(--ems-green-soft)}.ats2-integration-state.is-error{border-color:var(--ems-red);color:var(--ems-red);background:var(--ems-red-soft)}
@media(max-width:1250px){.ats2-page .ats2-policy-layout{grid-template-columns:minmax(210px,.42fr) minmax(0,1fr)}.ats2-page .ats2-policy-editor-column .ats2-drawer-body{grid-template-columns:minmax(0,1fr)}.ats2-page .ats2-policy-editor-column .ats2-rule-preview{grid-column:1;grid-row:auto}.ats2-page .ats2-policy-editor-column .ats2-scope-row{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:920px){.ats2-page .ats2-policy-layout{grid-template-columns:1fr}.ats2-page .ats2-policy-menu-list{grid-template-columns:repeat(2,minmax(0,1fr))}.ats2-page .ats2-policy-menu{gap:.75rem}}
@media(max-width:600px){.ats2-page .ats2-policy-menu-list,.ats2-approval-grid,.ats2-employee-guidance{grid-template-columns:1fr}.ats2-page .ats2-policy-editor-column .ats2-scope-row,.ats2-page .ats2-rule-subsection .ats2-form-grid{grid-template-columns:1fr}}


/* ERP UI refinement — token-driven, scoped to Attendance Settings only. */
.ats2-page{width:100%;max-width:none;min-width:0;gap:.75rem;font-family:"Outfit",var(--ems-font,system-ui);overflow-x:clip}
.ats2-page :is(button,input,select,textarea){font-family:inherit}
.ats2-page :is(.ats2-card,.ats2-workspace,.ats2-policy-menu,.ats2-policy-editor-column,.ats2-overrides-disclosure){min-width:0;max-width:100%}
.ats2-page .ats2-tabs{display:flex;flex-wrap:wrap;overflow:visible;gap:.2rem;padding:.45rem .65rem}
.ats2-page .ats2-tab{min-height:36px;padding:.48rem .65rem;white-space:normal;font-weight:500}
.ats2-page .ats2-header{min-width:0}
.ats2-page .ats2-panel{padding:.75rem;gap:.75rem;min-width:0}
.ats2-page .ats2-policy-layout{grid-template-columns:minmax(245px,.34fr) minmax(0,1fr);gap:.75rem;align-items:stretch}
.ats2-page .ats2-policy-menu{padding:.8rem;gap:.85rem;min-height:100%}
.ats2-page .ats2-policy-menu-list{gap:.45rem}
.ats2-page .ats2-policy-choice{min-height:72px;border-radius:8px;padding:.65rem .7rem;gap:.55rem;align-items:center}
.ats2-page .ats2-choice-copy{min-width:0}
.ats2-page .ats2-choice-copy strong{font-size:.82rem;font-weight:600}
.ats2-page .ats2-choice-copy small{font-size:.72rem;line-height:1.35}
.ats2-page .ats2-policy-preset{margin-top:auto;padding:.75rem;gap:.5rem;border-radius:8px}
.ats2-page .ats2-policy-preset-bottom{flex-wrap:wrap;gap:.4rem}
.ats2-page .ats2-policy-preset-bottom .ats2-btn{min-height:34px}
.ats2-page .ats2-policy-editor-column .ats2-drawer-head{padding:.85rem .95rem .75rem;gap:.7rem}
.ats2-page .ats2-policy-editor-column .ats2-drawer-body{grid-template-columns:minmax(0,1.15fr) minmax(220px,.75fr);gap:.65rem;padding:.75rem .85rem;align-content:start}
.ats2-page .ats2-policy-editor-column .ats2-scope-row{grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:.55rem;padding:.6rem}
.ats2-page .ats2-policy-editor-column .ats2-policy-fields{padding:.75rem}
.ats2-page .ats2-rule-subsection .ats2-form-grid{gap:.55rem}
.ats2-page .ats2-rule-subsection h4{font-weight:600;font-size:.86rem}
.ats2-page .ats2-rule-subsection .ats2-note{margin:.65rem 0 0}
.ats2-page .ats2-field>span{font-weight:500}
.ats2-page .ats2-field :is(input,select,textarea){min-height:36px;border-radius:6px;padding:.45rem .55rem;font-weight:400}
.ats2-page .ats2-rule-preview{max-width:100%;align-self:start}
.ats2-page .ats2-rule-preview header{padding:.7rem .75rem}
.ats2-page .ats2-preview-line{padding:.48rem 0;flex-wrap:wrap}
.ats2-page .ats2-policy-editor-column .ats2-drawer-actions{padding:.7rem .85rem;gap:.45rem;flex-wrap:wrap}
.ats2-page .ats2-btn{min-height:36px;font-weight:500;border-radius:6px}
.ats2-page .ats2-policy-menu :is(button,.ats2-policy-choice):focus-visible,
.ats2-page .ats2-policy-editor-column :is(button,select,input,textarea):focus-visible{outline:2px solid var(--ems-primary);outline-offset:2px}
.ats2-page .ats2-table-wrap{max-width:100%;max-height:350px;overflow-x:auto;overflow-y:auto}
.ats2-page .ats2-default-editor{grid-template-columns:minmax(0,1fr) auto}
@media(max-width:1360px){.ats2-page .ats2-policy-layout{grid-template-columns:minmax(225px,.38fr) minmax(0,1fr)}.ats2-page .ats2-policy-editor-column .ats2-drawer-body{grid-template-columns:1fr}.ats2-page .ats2-policy-editor-column .ats2-rule-preview{grid-column:1;grid-row:auto}.ats2-page .ats2-policy-editor-column .ats2-scope-row{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:980px){.ats2-page .ats2-policy-layout{grid-template-columns:1fr}.ats2-page .ats2-policy-menu{min-height:0}.ats2-page .ats2-policy-menu-list{grid-template-columns:repeat(2,minmax(0,1fr))}.ats2-page .ats2-policy-preset{margin-top:0}}
@media(max-width:620px){.ats2-page .ats2-policy-menu-list,.ats2-page .ats2-policy-editor-column .ats2-scope-row,.ats2-page .ats2-rule-subsection .ats2-form-grid{grid-template-columns:1fr}.ats2-page .ats2-panel{padding:.55rem}.ats2-page .ats2-policy-editor-column .ats2-drawer-head{flex-wrap:wrap}.ats2-page .ats2-default-editor{grid-template-columns:1fr}.ats2-page .ats2-tab{flex:1 1 auto;justify-content:center}.ats2-page .ats2-policy-editor-column .ats2-drawer-actions .ats2-btn{flex:1 1 120px}}


/* Mobile: keep header actions and policy section tabs accessible without page overflow. */
@media(max-width:620px){
.ats2-page .ats2-header{display:flex;flex-direction:column;align-items:stretch;gap:.65rem;padding:.85rem}
.ats2-page .ats2-header .erp-page-actions{display:flex;align-self:flex-start;max-width:100%}
.ats2-page .ats2-header .erp-page-actions .ats2-btn{white-space:normal;text-align:center}
.ats2-page .ats2-policy-subtabs{display:flex;flex-wrap:wrap;overflow:visible;gap:.15rem;padding:.3rem .5rem}
.ats2-page .ats2-policy-subtabs button{flex:1 1 auto;white-space:normal;min-height:33px;padding:.4rem .45rem}
}

/* Adaptive Attendance Settings workspace. Scoped to this view; theme tokens only. */
.ats2-page.att-v3 {max-width:none!important;gap:14px!important;min-width:0;overflow-x:clip}
.ats2-page.att-v3 [hidden]{display:none!important}
.ats2-page.att-v3 > .ats2-tabs{display:flex!important;gap:5px;padding:5px 7px!important;min-height:49px;align-items:center;flex-wrap:wrap;background:var(--ems-surface);border:1px solid var(--ems-border);border-radius:8px;overflow:visible}
.ats2-page.att-v3 > .ats2-tabs .ats2-tab{min-height:38px;padding:0 14px;border:0;border-radius:6px;background:transparent;color:var(--ems-muted);font-size:13px;font-weight:600;white-space:nowrap;flex:0 1 auto}
.ats2-page.att-v3 > .ats2-tabs .ats2-tab.is-active{background:var(--ems-primary)!important;color:var(--ems-on-primary)!important}
.ats2-page.att-v3 > .ats2-tabs .ats2-tab:not(.is-active):hover{background:var(--ems-control-hover-bg);color:var(--ems-text)}
.ats2-page.att-v3 > .ats2-panel{display:block;padding:0!important;background:transparent;border:0;min-width:0;container:ats-workspace / inline-size}
.ats2-page.att-v3 .ats2-policy-layout{display:grid;gap:14px;align-items:start;min-width:0;min-height:0}
.ats2-page.att-v3 [data-ats2-panel="schedule"] > .ats2-policy-layout{grid-template-columns:minmax(270px,2fr) minmax(0,3fr)}
.ats2-page.att-v3 [data-ats2-panel="policies"] > .ats2-policy-layout{grid-template-columns:minmax(240px,3fr) minmax(0,7fr)}
.ats2-page.att-v3 [data-ats2-panel="calendar"] > .ats2-policy-layout{grid-template-columns:minmax(0,13fr) minmax(310px,7fr)}
.ats2-page.att-v3 .ats2-policy-layout > :is(.ats2-card,.ats2-policy-menu){display:flex;flex-direction:column;gap:0;min-width:0;min-height:0;max-width:100%;height:auto;padding:0!important;overflow:hidden;background:var(--ems-surface);border:1px solid var(--ems-border);border-radius:8px;box-shadow:none}
.ats2-page.att-v3 .ats2-policy-layout > .ats2-card{container:ats-register / inline-size}
.ats2-page.att-v3 .ats2-policy-layout > .ats2-policy-menu{container:ats-editor / inline-size}
.ats2-page.att-v3 .ats2-card-head,.ats2-page.att-v3 .ats2-policy-menu-heading{padding:16px 18px!important;min-height:0;margin:0;display:flex;align-items:flex-start;gap:10px;flex-wrap:wrap;border-bottom:1px solid var(--ems-border);background:var(--ems-surface)}
.ats2-page.att-v3 .ats2-card-head>div:first-child{flex:1 1 160px;min-width:0}
.ats2-page.att-v3 .ats2-policy-menu-heading{display:grid;gap:4px}
.ats2-page.att-v3 .ats2-card-head h3,.ats2-page.att-v3 .ats2-policy-menu-heading h2,.ats2-page.att-v3 .ats2-selected-policy-head h3{font-size:18px!important;line-height:1.35;font-weight:650!important;color:var(--ems-text-deep);margin:0!important}
.ats2-page.att-v3 .ats2-card-head p,.ats2-page.att-v3 .ats2-policy-menu-heading p,.ats2-page.att-v3 .ats2-selected-policy-head p{font-size:12px!important;line-height:1.5;color:var(--ems-muted);margin:3px 0 0!important;overflow-wrap:anywhere}
.ats2-page.att-v3 .ats2-btn{min-height:36px;padding:7px 12px;border-radius:6px;font-size:12px;font-weight:600;line-height:1.35;white-space:normal}
.ats2-page.att-v3 .ats2-btn-primary{background:var(--ems-primary);border-color:var(--ems-primary);color:var(--ems-on-primary)}
.ats2-page.att-v3 .ats2-btn-primary:not(:disabled):hover{filter:brightness(.95)}
.ats2-page.att-v3 :is(button,input,select,textarea):focus-visible{outline:2px solid var(--ems-primary);outline-offset:2px}
.ats2-page.att-v3 .ats2-switch-bar{display:grid;grid-template-columns:1fr;gap:5px;padding:10px 12px;background:var(--ems-surface-soft);border-bottom:1px solid var(--ems-border)}
.ats2-page.att-v3 .ats2-switch-bar .ats2-switch{display:flex!important;align-items:center;justify-content:flex-start;gap:10px;text-align:left;width:100%!important;min-height:54px!important;padding:8px 10px!important;border-radius:6px;border:1px solid transparent!important;background:transparent!important;color:var(--ems-text)!important;box-shadow:none!important;font:inherit;cursor:pointer}
.ats2-page.att-v3 .ats2-switch-bar .ats2-switch:hover{background:var(--ems-control-hover-bg)!important}
.ats2-page.att-v3 .ats2-switch-bar .ats2-switch.is-selected{border-color:var(--ems-primary)!important;background:var(--ems-primary-soft)!important;color:var(--ems-primary)!important;box-shadow:inset 3px 0 0 var(--ems-primary)!important}
.ats2-page.att-v3 .ats2-choice-icon{width:32px;height:32px;display:grid;place-items:center;flex:0 0 32px;border-radius:6px;border:1px solid var(--ems-border-light);background:var(--ems-surface);color:var(--ems-primary)}
.ats2-page.att-v3 .ats2-choice-icon svg{width:17px;height:17px}
.ats2-page.att-v3 .ats2-choice-copy{display:grid;gap:2px;min-width:0;flex:1}
.ats2-page.att-v3 .ats2-choice-copy strong{font-size:13px;font-weight:600;line-height:1.3;color:inherit}
.ats2-page.att-v3 .ats2-choice-copy small{font-size:11px;font-weight:400;color:var(--ems-muted);line-height:1.4}
.ats2-page.att-v3 .ats2-choice-arrow{width:14px;height:14px;flex:0 0 auto;color:var(--ems-muted)}
.ats2-page.att-v3 .ats2-register-label{font-size:11px;font-weight:600;letter-spacing:.05em;text-transform:uppercase;color:var(--ems-muted);padding:12px 14px 8px;margin:0}
.ats2-page.att-v3 .ats2-table-wrap{max-height:clamp(220px,42vh,440px);width:100%;overflow:auto;min-height:0;scrollbar-gutter:stable}
.ats2-page.att-v3 .ats2-table{width:100%;min-width:0;table-layout:auto}
.ats2-page.att-v3 .ats2-table th{background:var(--ems-surface-soft);color:var(--ems-muted);font-size:10px!important;letter-spacing:.04em;text-transform:uppercase}
.ats2-page.att-v3 .ats2-table td{font-size:12px!important;line-height:1.45;overflow-wrap:anywhere}
.ats2-page.att-v3 .ats2-table :is(th,td){padding:10px 12px}
.ats2-page.att-v3 .ats2-table tbody tr:hover{background:var(--ems-surface-soft)}
.ats2-page.att-v3 .ats2-table tbody tr.ats2-record-selected{background:var(--ems-primary-soft);box-shadow:inset 3px 0 0 var(--ems-primary)}
.ats2-page.att-v3 .ats2-icon-btn{width:32px;height:32px;border-radius:6px;flex:0 0 32px}
.ats2-page.att-v3 .ats2-row-actions{flex-wrap:wrap}
.ats2-page.att-v3 .ats2-holiday-footer{display:flex;align-items:center;gap:8px;flex-wrap:wrap;padding:12px 14px;color:var(--ems-muted);font-size:12px;line-height:1.45;border-top:1px solid var(--ems-border);background:var(--ems-surface-soft)}
.ats2-page.att-v3 .ats2-holiday-footer .ats2-btn{min-height:32px}
.ats2-page.att-v3 [data-ats2-schedule-view]{display:flex;flex-direction:column;min-width:0}
.ats2-page.att-v3 [data-ats2-schedule-view="default"] .ats2-table{table-layout:fixed}
.ats2-page.att-v3 [data-ats2-schedule-view="default"] .ats2-table td:first-child{width:48%}
.ats2-page.att-v3 [data-ats2-schedule-editor],.ats2-page.att-v3 [data-ats2-holiday-form]{display:flex;flex-direction:column;gap:0;min-height:0;height:auto;max-height:none}
.ats2-page.att-v3 .ats2-holiday-fields{padding:16px 18px!important;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px 12px;align-content:start;min-height:0;overflow:auto}
.ats2-page.att-v3 .ats2-holiday-fields .ats2-span-2{grid-column:1/-1}
.ats2-page.att-v3 .ats2-field{min-width:0;gap:5px;align-content:start}
.ats2-page.att-v3 .ats2-field>span{font-size:12px;font-weight:500;color:var(--ems-muted);line-height:1.4;overflow-wrap:anywhere}
.ats2-page.att-v3 .ats2-field :is(input,select,textarea){box-sizing:border-box;max-width:100%;min-width:0;min-height:39px;font-size:13px;border-radius:6px;color:var(--ems-text);background:var(--ems-control-bg);border-color:var(--ems-border-control)}
.ats2-page.att-v3 .ats2-dialog-actions,.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-drawer-actions{position:relative;bottom:auto;display:flex;align-items:center;justify-content:flex-end;flex-wrap:wrap;gap:8px;flex:0 0 auto;padding:12px 16px!important;margin:0;box-shadow:none;background:var(--ems-surface);border-top:1px solid var(--ems-border)}
.ats2-page.att-v3 .ats2-policy-editor-column>[data-ats2-policy-editor-host]{min-width:0;min-height:0}
.ats2-page.att-v3 .ats2-inline-policy-editor,.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-drawer{display:block;position:relative;inset:auto;width:100%;min-width:0;min-height:0;height:auto;max-height:none;border:0!important;border-radius:0!important;box-shadow:none;background:var(--ems-surface);overflow:visible;margin:0;padding:0}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-drawer-form{display:flex;flex-direction:column;height:auto;max-height:none;min-height:0;overflow:visible}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-drawer-head{display:flex;flex-wrap:wrap;align-items:center;gap:10px;padding:16px 18px!important;border-bottom:1px solid var(--ems-border);background:var(--ems-surface)}
.ats2-page.att-v3 .ats2-selected-policy-head>div{flex:1 1 180px;min-width:0}
.ats2-page.att-v3 .ats2-current-scope{background:var(--ems-surface-soft);border-color:var(--ems-border);font-size:11px;border-radius:5px}
.ats2-page.att-v3 .ats2-policy-subtabs{flex:0 0 auto;display:flex;gap:6px;flex-wrap:wrap;padding:8px 14px;background:var(--ems-surface-soft);border-bottom:1px solid var(--ems-border);overflow:visible}
.ats2-page.att-v3 .ats2-policy-subtab{min-height:34px;border:1px solid transparent;border-radius:6px;padding:6px 10px;font-size:12px;font-weight:500;white-space:normal}
.ats2-page.att-v3 .ats2-policy-subtab.is-active{background:var(--ems-surface);color:var(--ems-primary);border-color:var(--ems-primary);font-weight:600}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-drawer-body{display:grid;grid-template-columns:minmax(0,1fr);grid-template-rows:auto;align-content:start;align-items:start;gap:12px;padding:14px 16px;min-height:0;overflow:auto;height:auto;flex:1 1 auto;scrollbar-gutter:stable}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-scope-row{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));grid-column:1/-1;gap:12px;padding:12px;background:var(--ems-surface-soft);border:1px solid var(--ems-border);border-radius:8px;margin:0}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-policy-fields{grid-column:1/-1;min-width:0;border:1px solid var(--ems-border);border-radius:8px;padding:14px;margin:0}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-policy-fields .ats2-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;padding:0}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-leave-editor{padding:0;gap:0}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-leave-row{padding:0;border:0;background:transparent}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-leave-row-title{padding-bottom:10px;margin-bottom:12px;border-bottom:1px solid var(--ems-border-light)}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-leave-row-title strong{font-size:15px}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-leave-row p{margin:0 0 12px}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-rule-subsection h4{font-size:15px;font-weight:600}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-rule-subsection>p{font-size:12px}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-rule-preview{grid-column:1/-1;grid-row:auto;min-width:0;margin:0;border-radius:8px}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-rule-preview header{background:var(--ems-surface-soft);padding:12px 14px}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-preview-controls{grid-template-columns:repeat(2,minmax(0,1fr));padding:12px 14px;gap:12px}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-reset-link{margin-right:auto}
.ats2-page.att-v3 .ats2-approval-info{border:0!important;min-height:0;padding:18px;gap:14px}
.ats2-page.att-v3 .ats2-approval-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
.ats2-page.att-v3 .ats2-holiday-tools{display:grid;grid-template-columns:minmax(90px,.7fr) minmax(120px,1fr) minmax(140px,1.5fr) auto;gap:8px;align-items:end;padding:12px 14px;background:var(--ems-surface-soft);border-bottom:1px solid var(--ems-border)}
.ats2-page.att-v3 .ats2-schedule-summary{margin:0 18px 16px;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;padding:12px;background:var(--ems-surface-soft);border:1px solid var(--ems-border);border-radius:8px}
.ats2-page.att-v3 .ats2-schedule-summary>div{display:grid;gap:3px;min-width:0}
.ats2-page.att-v3 .ats2-schedule-summary span{color:var(--ems-muted);font-size:11px}
.ats2-page.att-v3 .ats2-schedule-summary strong{color:var(--ems-text-deep);font-size:16px;font-weight:600}
.ats2-page.att-v3 .ats2-schedule-summary small{grid-column:1/-1;font-size:11px;color:var(--ems-muted)}
.ats2-page.att-v3 .ats2-form-section-title{font-size:12px;font-weight:600;color:var(--ems-text-deep);margin:0 0 10px;line-height:1.4}
.ats2-page.att-v3 .ats2-form-section-divider{margin-top:16px;padding-top:12px;border-top:1px solid var(--ems-border-light)}
/* On wide workspaces the editor body scrolls independently; header/actions remain visible. */
@container ats-workspace (min-width: 900px){
    .ats2-page.att-v3 .ats2-inline-policy-editor .ats2-drawer-form{max-height:max(480px,calc(100dvh - 150px))}
    .ats2-page.att-v3 [data-ats2-schedule-editor]:is(form),.ats2-page.att-v3 [data-ats2-holiday-form]{max-height:max(420px,calc(100dvh - 150px))}
}
/* Narrow registers keep every field visible in compact labelled rows instead of a squeezed table. */
@container ats-register (max-width: 580px){
    .ats2-page.att-v3 .ats2-compact-register thead{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
    .ats2-page.att-v3 .ats2-compact-register tbody{display:grid;gap:8px;padding:10px 12px}
    .ats2-page.att-v3 .ats2-compact-register tbody tr:not([hidden]){display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px 10px;padding:12px;border:1px solid var(--ems-border);border-radius:8px;background:var(--ems-surface)}
    .ats2-page.att-v3 .ats2-compact-register tbody tr.ats2-record-selected{background:var(--ems-primary-soft);border-color:var(--ems-primary)}
    .ats2-page.att-v3 .ats2-compact-register td{display:block;border:0!important;padding:0!important;min-width:0}
    .ats2-page.att-v3 .ats2-compact-register td[data-ats2-cell-label]::before{content:attr(data-ats2-cell-label);display:block;font-size:10px;color:var(--ems-muted);margin-bottom:3px;font-weight:500}
    .ats2-page.att-v3 .ats2-compact-register td.ats2-row-actions{display:flex;align-items:center;justify-content:flex-end;grid-column:1/-1;border-top:1px solid var(--ems-border-light)!important;padding-top:8px!important}
    .ats2-page.att-v3 .ats2-compact-register td.ats2-row-actions::before{margin:0 auto 0 0}
    .ats2-page.att-v3 .ats2-compact-register td[colspan]{grid-column:1/-1;padding:12px!important}
    .ats2-page.att-v3 .ats2-holiday-tools{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@container ats-editor (max-width: 385px){
    .ats2-page.att-v3 .ats2-holiday-fields,.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-scope-row,.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-policy-fields .ats2-form-grid,.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-preview-controls,.ats2-page.att-v3 .ats2-approval-grid{grid-template-columns:minmax(0,1fr)}
    .ats2-page.att-v3 .ats2-span-2{grid-column:1/-1}
}
@container ats-workspace (max-width: 899px){
    .ats2-page.att-v3 [data-ats2-panel] > .ats2-policy-layout{grid-template-columns:minmax(0,1fr)}
    .ats2-page.att-v3 .ats2-switch-bar{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@container ats-workspace (max-width: 480px){
    .ats2-page.att-v3 .ats2-switch-bar{grid-template-columns:1fr}
    .ats2-page.att-v3 .ats2-holiday-tools{grid-template-columns:1fr}
    .ats2-page.att-v3 .ats2-holiday-search{grid-column:1/-1}
    .ats2-page.att-v3 .ats2-dialog-actions .ats2-btn,.ats2-page.att-v3 .ats2-drawer-actions .ats2-btn{flex:1 1 auto}
}

/* Minimal settings workspace — existing fields, theme tokens and API contracts. */
.ats2-page.att-v3 {gap:14px;}
.ats2-page.att-v3 > .ats2-header{background:transparent!important;border:0!important;box-shadow:none!important;padding:2px 0!important;min-height:0!important;margin:0!important;}
.ats2-page.att-v3 .ats2-title-wrap{align-items:center;gap:12px;}
.ats2-page.att-v3 .ats2-title-wrap h1{margin:0!important;font-size:23px!important;line-height:1.35;font-weight:650;}
.ats2-page.att-v3 > .ats2-tabs{width:fit-content;max-width:100%;min-height:0;padding:4px!important;gap:3px;}
.ats2-page.att-v3 > .ats2-tabs .ats2-tab{min-height:38px;padding:0 14px;}
.ats2-page.att-v3 .ats2-policy-layout{gap:14px;align-items:start;}
.ats2-page.att-v3 [data-ats2-panel="schedule"]>.ats2-policy-layout{grid-template-columns:minmax(0, 5fr) minmax(0, 7fr);}
.ats2-page.att-v3 [data-ats2-panel="policies"]>.ats2-policy-layout{grid-template-columns:minmax(200px, 3fr) minmax(0, 7fr);}
.ats2-page.att-v3 [data-ats2-panel="calendar"]>.ats2-policy-layout{grid-template-columns:minmax(0, 11fr) minmax(0, 9fr);}
.ats2-page.att-v3 .ats2-card-head,.ats2-page.att-v3 .ats2-policy-menu-heading,.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-drawer-head{padding:14px 18px!important;min-height:54px;align-items:center;}
.ats2-page.att-v3 .ats2-card-head h3,.ats2-page.att-v3 .ats2-policy-menu-heading h2,.ats2-page.att-v3 .ats2-selected-policy-head h3{font-size:17px!important;}
.ats2-page.att-v3 .ats2-card-head p,.ats2-page.att-v3 form .ats2-policy-menu-heading p,.ats2-page.att-v3 .ats2-selected-policy-head p,.ats2-page.att-v3 .ats2-kicker,.ats2-page.att-v3 .ats2-choice-copy small,.ats2-page.att-v3 .ats2-current-scope,.ats2-page.att-v3 .ats2-selected-policy-head>.ats2-policy-leading-icon{display:none!important;}
.ats2-page.att-v3 .ats2-switch-bar{background:var(--ems-surface);padding:8px;gap:2px;border-bottom:0;}
.ats2-page.att-v3 .ats2-switch-bar .ats2-switch{min-height:44px!important;padding:8px 10px!important;border:0!important;border-radius:6px;gap:10px;}
.ats2-page.att-v3 .ats2-switch-bar .ats2-switch.is-selected{border:0!important;box-shadow:none!important;}
.ats2-page.att-v3 .ats2-choice-icon{background:transparent;border:0;width:23px;height:23px;flex-basis:23px;}
.ats2-page.att-v3 .ats2-choice-copy strong{font-size:13px;}
.ats2-page.att-v3 .ats2-switch-bar.ats2-schedule-nav{display:flex;flex-wrap:wrap;align-items:center;gap:5px;margin:0 0 12px;padding:0;background:transparent;}
.ats2-page.att-v3 .ats2-switch-bar.ats2-schedule-nav .ats2-switch{width:auto!important;min-height:35px!important;padding:7px 11px!important;background:var(--ems-surface)!important;border:1px solid var(--ems-border)!important;}
.ats2-page.att-v3 .ats2-switch-bar.ats2-schedule-nav .ats2-switch.is-selected{background:var(--ems-primary-soft)!important;border-color:var(--ems-primary)!important;}
.ats2-page.att-v3 .ats2-schedule-nav .ats2-choice-arrow{display:none;}
.ats2-page.att-v3 .ats2-table-wrap{max-height:none!important;height:auto!important;overflow-x:auto!important;overflow-y:visible;scrollbar-gutter:auto;}
.ats2-page.att-v3 .ats2-table th{position:static;}
.ats2-page.att-v3 .ats2-table :is(th,td){padding:10px 12px;}
.ats2-page.att-v3 .ats2-table tbody tr.ats2-record-selected{box-shadow:none;}
.ats2-page.att-v3 [data-ats2-schedule-view="shifts"] .ats2-table{display:table!important;min-width:0!important;}
.ats2-page.att-v3 [data-ats2-schedule-view="shifts"] .ats2-table thead{display:none!important;}
.ats2-page.att-v3 [data-ats2-schedule-view="shifts"] .ats2-table tbody{display:table-row-group!important;padding:0!important;}
.ats2-page.att-v3 [data-ats2-schedule-view="shifts"] .ats2-table tbody tr:not([hidden]){display:table-row!important;border:0!important;border-radius:0!important;}
.ats2-page.att-v3 [data-ats2-schedule-view="shifts"] .ats2-table td{display:table-cell!important;padding:12px 10px!important;border-bottom:1px solid var(--ems-border-light)!important;vertical-align:middle;}
.ats2-page.att-v3 [data-ats2-schedule-view="shifts"] .ats2-table td::before{display:none!important;}
.ats2-page.att-v3 .ats2-shift-list-name strong{font-size:13px;line-height:1.4;}
.ats2-page.att-v3 .ats2-shift-list-name small{display:block;color:var(--ems-muted);font-size:12px;line-height:1.5;margin-top:3px;}
.ats2-page.att-v3 .ats2-table tbody tr:has([data-ats2-edit-shift]),.ats2-page.att-v3 .ats2-table tbody tr:has([data-ats2-edit-holiday]),.ats2-page.att-v3 .ats2-table tbody tr:has([data-ats2-edit-shift-override]){cursor:pointer;}
.ats2-page.att-v3 [data-ats2-schedule-view] .ats2-holiday-footer>span{display:none;}
.ats2-page.att-v3 [data-ats2-schedule-view]:not([data-ats2-schedule-view="weekly"]) .ats2-holiday-footer{display:none!important;}
.ats2-page.att-v3 [data-ats2-schedule-editor]:is(form),.ats2-page.att-v3 [data-ats2-holiday-form],.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-drawer-form{max-height:none!important;height:auto!important;overflow:visible!important;}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-drawer-body,.ats2-page.att-v3 .ats2-holiday-fields{overflow:visible!important;max-height:none!important;scrollbar-gutter:auto;}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-drawer-body{display:block;padding:16px 18px!important;}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-scope-row{grid-template-columns:repeat(3,minmax(0,1fr));padding:0 0 16px!important;margin:0 0 16px!important;border:0;border-bottom:1px solid var(--ems-border);border-radius:0;background:transparent;gap:12px;}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-policy-fields{border:0!important;padding:0!important;border-radius:0;background:transparent;}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-rule-subsection{border:0!important;background:transparent!important;padding:0!important;margin:0 0 16px!important;}
.ats2-page.att-v3 [data-ats2-policy-fields="attendance_policy"] .ats2-rule-subsection+.ats2-rule-subsection{border-top:1px solid var(--ems-border-light)!important;padding-top:16px!important;}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-rule-subsection h4{margin:0 0 10px!important;font-size:14px;}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-rule-subsection h4 svg{display:none;}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-rule-subsection p{margin:0 0 8px!important;font-size:12px;}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-rule-subsection:not([data-ats2-subsection="ot-approval"])>p{display:none;}
.ats2-page.att-v3 .ats2-note{margin:12px 18px!important;padding:8px 10px;font-size:12px;background:transparent;border:0;}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-note{margin:8px 0 0!important;padding:6px 0;}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-policy-subtabs{background:transparent;padding:8px 18px;}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-policy-subtab.is-active{background:var(--ems-primary-soft);border-color:transparent;}
.ats2-page.att-v3 .ats2-min-details,.ats2-page.att-v3 .ats2-min-preview{border-top:1px solid var(--ems-border-light);margin:6px 0 0;min-width:0;}
.ats2-page.att-v3 .ats2-min-details summary,.ats2-page.att-v3 .ats2-min-preview summary{cursor:pointer;padding:12px 14px;color:var(--ems-muted);font-size:12px;font-weight:600;}
.ats2-page.att-v3 .ats2-min-details summary span{margin-left:6px;}
.ats2-page.att-v3 .ats2-min-preview summary{padding:12px 0;}
.ats2-page.att-v3 .ats2-min-preview .ats2-rule-preview{margin:0!important;}
.ats2-page.att-v3 .ats2-holiday-tools{background:transparent;grid-template-columns:minmax(80px,.7fr) minmax(100px,1fr) minmax(120px,1.4fr) auto;}
.ats2-page.att-v3 .ats2-holiday-tools .ats2-field>span{font-size:11px;}
.ats2-page.att-v3 .ats2-approval-grid{display:grid;grid-template-columns:1fr!important;gap:0;}
.ats2-page.att-v3 .ats2-approval-grid article{border:0!important;border-bottom:1px solid var(--ems-border-light)!important;background:transparent!important;border-radius:0!important;padding:12px 0!important;}
.ats2-page.att-v3 [hidden]{display:none!important;}
@container ats-register (max-width: 580px){.ats2-page.att-v3 .ats2-holiday-tools{grid-template-columns:repeat(2,minmax(0,1fr));}}
@container ats-editor (max-width: 530px){.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-scope-row{grid-template-columns:repeat(2,minmax(0,1fr));}}
@container ats-editor (max-width: 360px){.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-scope-row{grid-template-columns:1fr;}}
@container ats-workspace (max-width: 850px){.ats2-page.att-v3 [data-ats2-panel]>.ats2-policy-layout{grid-template-columns:minmax(0,1fr);}}
@container ats-workspace (max-width: 480px){.ats2-page.att-v3 .ats2-switch-bar.ats2-schedule-nav .ats2-switch{flex:1 1 44%;}.ats2-page.att-v3 .ats2-holiday-tools{grid-template-columns:1fr;}}


.ats2-page.att-v3 .ats2-row-actions{white-space:nowrap;min-width:74px;}
.ats2-page.att-v3 .ats2-table td.ats2-row-actions{display:table-cell;vertical-align:middle;white-space:nowrap;}
.ats2-page.att-v3 .ats2-table td.ats2-row-actions .ats2-icon-btn{display:inline-grid;vertical-align:middle;width:28px;height:28px;margin:0 2px 0 0;}
.ats2-page.att-v3 .ats2-holidays-table td small{display:block;color:var(--ems-muted);font-size:11px;}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-drawer-actions .ats2-reset-link{margin-right:0;}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-drawer-actions{justify-content:flex-end;}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-policy-fields .ats2-form-grid{gap:10px 12px;}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-policy-fields .ats2-form-grid .ats2-field>span{font-size:12px;}
@container ats-editor (min-width: 760px){.ats2-page.att-v3 [data-ats2-policy-fields="leave_cl_policy"] .ats2-form-grid{grid-template-columns:repeat(3,minmax(0,1fr));}}
@container ats-register (min-width: 450px){
 .ats2-page.att-v3 .ats2-holidays-table thead{display:table-header-group;position:static;width:auto;height:auto;clip-path:none;overflow:visible;}
 .ats2-page.att-v3 .ats2-holidays-table tbody{display:table-row-group;padding:0;}
 .ats2-page.att-v3 .ats2-holidays-table tbody tr:not([hidden]){display:table-row;border:0;border-radius:0;}
 .ats2-page.att-v3 .ats2-holidays-table td{display:table-cell;border-bottom:1px solid var(--ems-border-light)!important;padding:10px 8px!important;}
 .ats2-page.att-v3 .ats2-holidays-table td::before{display:none!important;}
}
@container ats-register (max-width: 449px){
 .ats2-page.att-v3 .ats2-holidays-table tbody tr:not([hidden]){gap:6px;padding:8px;}
 .ats2-page.att-v3 .ats2-holidays-table td.ats2-row-actions{display:flex;min-width:0;}
}

/* Codes & Labels frame: hero, metrics, navy tabs, panel heads and registry tables. */
.ats2-page.att-v3 > .ats2-header{
    background:var(--ems-surface)!important;
    border:1px solid var(--ems-border)!important;
    border-radius:8px!important;
    min-height:106px!important;
    padding:20px 22px!important;
    box-shadow:none!important;
}
.ats2-page.att-v3 .att-v3-kicker{display:block!important;margin-bottom:4px;font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--ems-muted)}
.ats2-page.att-v3 .att-v3-hero p{display:block!important;margin:6px 0 0;color:var(--ems-muted);font-size:12.5px}
.ats2-page.att-v3 .att-v3-hero h1{font-size:24px!important;line-height:1.1!important}
.ats2-page.att-v3 > .ats2-tabs{width:auto!important;max-width:none!important;min-height:49px!important;padding:5px 7px!important}
.ats2-page.att-v3 > .ats2-tabs .ats2-tab.is-active{background:#23276b!important;color:#fff!important}
.ats2-page.att-v3 .ats2-card,
.ats2-page.att-v3 .ats2-policy-menu{
    background:var(--ems-surface)!important;
    border:1px solid var(--ems-border)!important;
    border-radius:8px!important;
    box-shadow:none!important;
}
.ats2-page.att-v3 .ats2-card-head,
.ats2-page.att-v3 .ats2-policy-menu-heading{
    min-height:76px!important;
    padding:15px 18px!important;
}
.ats2-page.att-v3 .ats2-card-head h3,
.ats2-page.att-v3 .ats2-policy-menu-heading h2,
.ats2-page.att-v3 .ats2-selected-policy-head h3{font-size:20px!important;font-weight:650!important;color:var(--ems-text-deep)!important}
.ats2-page.att-v3 .ats2-card-head p,
.ats2-page.att-v3 .ats2-policy-menu-heading p,
.ats2-page.att-v3 .ats2-selected-policy-head p,
.ats2-page.att-v3 .ats2-kicker,
.ats2-page.att-v3 .ats2-choice-copy small{display:block!important;margin:5px 0 0;color:var(--ems-muted)!important;font-size:11.5px!important}
.ats2-page.att-v3 .ats2-switch-bar.ats2-schedule-nav{
    display:grid!important;
    grid-template-columns:repeat(4,minmax(0,1fr))!important;
    gap:12px!important;
    margin:0 0 14px!important;
    padding:0!important;
    background:transparent!important;
}
.ats2-page.att-v3 .ats2-switch-bar.ats2-schedule-nav .ats2-switch{
    width:auto!important;
    min-height:68px!important;
    padding:12px 14px!important;
    display:grid!important;
    grid-template-columns:38px minmax(0,1fr) 16px!important;
    align-items:center!important;
    gap:10px!important;
    text-align:left!important;
    background:var(--ems-surface)!important;
    border:1px solid var(--ems-border)!important;
    border-radius:8px!important;
    color:var(--ems-text)!important;
    box-shadow:none!important;
}
.ats2-page.att-v3 .ats2-switch-bar.ats2-schedule-nav .ats2-switch.is-selected{
    background:var(--ems-primary-soft)!important;
    border-color:var(--ems-primary)!important;
    color:var(--ems-text)!important;
}
.ats2-page.att-v3 .ats2-schedule-nav .ats2-choice-arrow{display:block!important;width:14px;height:14px;color:var(--ems-muted)}
.ats2-page.att-v3 .ats2-choice-icon{width:36px!important;height:36px!important;border-radius:10px!important;background:var(--ems-primary-soft)!important;color:var(--ems-primary)!important}
.ats2-page.att-v3 .ats2-choice-copy strong{font-size:11.5px!important}
.ats2-page.att-v3 .ats2-choice-copy small{margin-top:3px!important;font-size:9.8px!important;line-height:1.35}
.ats2-page.att-v3 .ats2-btn{min-height:39px!important;padding:0 13px!important;border-radius:8px!important;font-size:12px!important;font-weight:650!important}
.ats2-page.att-v3 .ats2-btn-primary{background:var(--ems-primary)!important;border-color:var(--ems-primary)!important;color:#fff!important}
.ats2-page.att-v3 .ats2-table th{background:var(--ems-surface-soft)!important;color:var(--ems-muted)!important;font-size:10px!important;letter-spacing:.03em;text-transform:uppercase}
.ats2-page.att-v3 .ats2-table td{font-size:11.5px!important}
.ats2-page.att-v3 .ats2-table tbody tr:hover{background:var(--ems-primary-soft)}
.ats2-page.att-v3 .ats2-holiday-tools{padding:10px 16px!important;background:var(--ems-surface)!important;border-bottom:1px solid var(--ems-border)!important}
.ats2-page.att-v3 .ats2-holiday-footer{min-height:48px;padding:8px 14px;color:var(--ems-muted);font-size:10.5px;border-top:1px solid var(--ems-border)}
@media (max-width:900px){
    .ats2-page.att-v3 .ats2-switch-bar.ats2-schedule-nav{grid-template-columns:1fr 1fr!important}
}
.ats2-page.att-v3 .ats2-policy-panel .ats2-switch{
    min-height:68px!important;
    padding:12px 14px!important;
    border:1px solid var(--ems-border)!important;
    border-radius:8px!important;
    background:var(--ems-surface)!important;
}
.ats2-page.att-v3 .ats2-policy-panel .ats2-switch.is-selected{
    background:var(--ems-primary-soft)!important;
    border-color:var(--ems-primary)!important;
    box-shadow:inset 3px 0 0 var(--ems-primary)!important;
    color:var(--ems-text)!important;
}
@media (max-width:600px){
    .ats2-page.att-v3 .ats2-switch-bar.ats2-schedule-nav{grid-template-columns:1fr!important}
}
/* Keep every settings pair the same height and the same width. */
.ats2-page.att-v3 [data-ats2-panel] > .ats2-policy-layout{
    align-items:stretch!important;
    grid-template-columns:minmax(0,1fr) minmax(0,1fr)!important;
}
.ats2-page.att-v3 .ats2-policy-layout > :is(.ats2-card,.ats2-policy-menu){
    height:auto!important;
    align-self:stretch!important;
    min-height:100%;
}
.ats2-page.att-v3 .ats2-policy-menu > :not([hidden]),
.ats2-page.att-v3 [data-ats2-schedule-editor]:not([hidden]),
.ats2-page.att-v3 [data-ats2-holiday-form],
.ats2-page.att-v3 .ats2-inline-policy-editor:not([hidden]) .ats2-drawer-form{
    display:flex!important;
    flex-direction:column!important;
    flex:1 1 auto;
    min-height:100%;
    height:auto!important;
}
.ats2-page.att-v3 .ats2-dialog-actions,
.ats2-page.att-v3 .ats2-drawer-actions,
.ats2-page.att-v3 .ats2-holiday-footer{margin-top:auto!important}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-scope-row,
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-policy-fields .ats2-form-grid,
.ats2-page.att-v3 .ats2-holiday-fields{
    grid-template-columns:repeat(2,minmax(0,1fr))!important;
}
.ats2-page.att-v3 .ats2-policy-fields .ats2-form-grid > .ats2-field:last-child:nth-child(odd){grid-column:1 / -1}
@container ats-workspace (max-width: 850px){
    .ats2-page.att-v3 [data-ats2-panel] > .ats2-policy-layout{grid-template-columns:minmax(0,1fr)!important}
}

/* Policies workspace — category list, section pills, duration thresholds and day summary. */
.ats2-page.att-v3 [data-ats2-panel="policies"] > .ats2-policy-layout{grid-template-columns:minmax(280px,.9fr) minmax(0,1.35fr)!important}
.ats2-page.att-v3 .ats2-policy-choices{display:grid!important;grid-template-columns:1fr!important;gap:10px!important;padding:12px 14px 8px!important;background:transparent!important;border-bottom:0!important}
.ats2-page.att-v3 .ats2-policy-choices .ats2-switch{display:grid!important;grid-template-columns:42px minmax(0,1fr) auto 16px!important;align-items:center!important;gap:12px!important;min-height:72px!important;padding:12px 14px!important;border:1px solid var(--ems-border)!important;border-radius:8px!important;background:var(--ems-surface)!important;box-shadow:none!important;color:var(--ems-text)!important}
.ats2-page.att-v3 .ats2-policy-choices .ats2-switch.is-selected{background:#f4f3ff!important;border:1px solid #4f46c8!important;box-shadow:none!important}
.ats2-page.att-v3 .ats2-policy-choices .ats2-choice-copy strong{font-size:13.5px!important;font-weight:650;color:var(--ems-text-deep)}
.ats2-page.att-v3 .ats2-policy-choices .ats2-choice-copy small{margin-top:2px!important;font-size:12px!important;line-height:1.35}
.ats2-page.att-v3 .ats2-policy-choices .ats2-choice-icon{display:grid!important;place-items:center;width:40px!important;height:40px!important;border-radius:10px!important}
.ats2-page.att-v3 .ats2-policy-choices .ats2-choice-icon svg,.ats2-page.att-v3 .ats2-scope-overrides-icon svg,.ats2-page.att-v3 .ats2-day-summary header>svg,.ats2-page.att-v3 .ats2-day-pills svg{width:18px!important;height:18px!important}
.ats2-page.att-v3 .ats2-policy-choices .ats2-choice-icon.is-purple{background:var(--ems-purple-soft)!important;color:var(--ems-purple)!important}
.ats2-page.att-v3 .ats2-policy-choices .ats2-choice-icon.is-green{background:var(--ems-green-soft)!important;color:var(--ems-green)!important}
.ats2-page.att-v3 .ats2-policy-choices .ats2-choice-icon.is-amber{background:var(--ems-orange-soft)!important;color:var(--ems-orange)!important}
.ats2-page.att-v3 .ats2-policy-choices .ats2-choice-icon.is-blue{background:var(--ems-blue-soft)!important;color:var(--ems-blue)!important}
.ats2-page.att-v3 .ats2-rule-count{display:inline-flex;align-items:center;min-height:26px;padding:0 8px;border-radius:6px;background:var(--ems-surface-soft);border:1px solid var(--ems-border-light);color:var(--ems-muted);font-size:11px;font-weight:600;white-space:nowrap}
.ats2-page.att-v3 .ats2-scope-overrides{margin:4px 14px 14px!important;border:1px solid var(--ems-border)!important;border-radius:8px!important;background:var(--ems-surface)!important}
.ats2-page.att-v3 .ats2-scope-overrides>summary{display:flex!important;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px!important;color:var(--ems-text)!important;list-style:none}
.ats2-page.att-v3 .ats2-scope-overrides>summary::-webkit-details-marker{display:none}
.ats2-page.att-v3 .ats2-scope-overrides-main{display:flex;align-items:flex-start;gap:10px;min-width:0}
.ats2-page.att-v3 .ats2-scope-overrides-main>svg{width:16px;height:16px;margin-top:3px;color:var(--ems-muted);flex:0 0 auto}
.ats2-page.att-v3 .ats2-scope-overrides-main strong{display:block;font-size:13px;font-weight:650;color:var(--ems-text-deep)}
.ats2-page.att-v3 .ats2-scope-overrides-main em{display:inline-flex;align-items:center;justify-content:center;min-width:18px;height:18px;margin-left:6px;padding:0 5px;border-radius:999px;background:var(--ems-surface-soft);color:var(--ems-muted);font-style:normal;font-size:11px}
.ats2-page.att-v3 .ats2-scope-overrides-main small{display:block!important;margin-top:2px!important;color:var(--ems-muted)!important;font-size:11.5px!important;font-weight:400}
.ats2-page.att-v3 .ats2-scope-overrides-icon{width:36px;height:36px;display:grid;place-items:center;border-radius:10px;background:var(--ems-purple-soft);color:var(--ems-purple);flex:0 0 auto}
.ats2-page.att-v3 .ats2-scope-overrides-icon svg{width:18px;height:18px}
.ats2-page.att-v3 .ats2-scope-overrides[open]>summary{border-bottom:1px solid var(--ems-border-light)}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-kicker{display:block!important;margin:0 0 4px!important;font-size:10px!important;letter-spacing:.08em;text-transform:uppercase;color:var(--ems-muted)!important}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-policy-subtabs{display:flex!important;gap:8px;flex-wrap:wrap;padding:0 18px 14px!important;background:transparent!important;border-bottom:0!important}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-policy-subtab{flex:0 0 auto!important;min-height:34px;padding:0 12px!important;border:0!important;border-radius:8px!important;background:transparent;color:var(--ems-muted);font-size:12.5px;font-weight:600}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-policy-subtab.is-active{background:#23276b!important;color:#fff!important;border-color:transparent!important}
.ats2-page.att-v3 .ats2-policy-panel .ats2-btn-primary,.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-btn-primary{background:#23276b!important;border-color:#23276b!important;color:#fff!important}
.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-scope-row{grid-template-columns:repeat(2,minmax(0,1fr))!important}
.ats2-page.att-v3 .ats2-threshold-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:16px;align-items:center;padding:4px 0 14px}
.ats2-page.att-v3 .ats2-threshold-row strong{display:block;font-size:13px;font-weight:650;color:var(--ems-text-deep)}
.ats2-page.att-v3 .ats2-threshold-row p{display:block!important;margin:4px 0 0!important;font-size:12px!important;line-height:1.45;color:var(--ems-muted)}
.ats2-page.att-v3 .ats2-hm-pair{display:grid;grid-template-columns:88px 88px;gap:10px}
.ats2-page.att-v3 .ats2-day-summary{margin-top:4px;padding:14px;border:1px solid var(--ems-border);border-radius:8px;background:var(--ems-surface-soft)}
.ats2-page.att-v3 .ats2-day-summary header{display:flex;align-items:flex-start;gap:10px}
.ats2-page.att-v3 .ats2-day-summary header>svg{width:18px;height:18px;margin-top:2px;color:var(--ems-primary);flex:0 0 auto}
.ats2-page.att-v3 .ats2-day-summary strong{display:block;font-size:13px;font-weight:650;color:var(--ems-text-deep)}
.ats2-page.att-v3 .ats2-day-summary p{display:block!important;margin:3px 0 0!important;font-size:12px!important;color:var(--ems-muted)}
.ats2-page.att-v3 .ats2-day-pills{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}
.ats2-page.att-v3 .ats2-day-pills span{display:inline-flex;align-items:center;gap:6px;min-height:32px;padding:6px 10px;border-radius:8px;background:var(--ems-surface);border:1px solid var(--ems-border-light);font-size:12px;font-weight:600;color:var(--ems-text)}
.ats2-page.att-v3 .ats2-day-pills svg{width:15px;height:15px;flex:0 0 auto}
.ats2-page.att-v3 .ats2-day-pills .is-present svg{color:var(--ems-green)}
.ats2-page.att-v3 .ats2-day-pills .is-half svg{color:var(--ems-orange)}
.ats2-page.att-v3 .ats2-day-pills .is-absent svg{color:var(--ems-red,#dc2626)}
.ats2-page.att-v3 .ats2-approval-info{padding:0 0 18px!important}
.ats2-page.att-v3 .ats2-approval-heading{display:block!important;padding:16px 18px 8px}
.ats2-page.att-v3 .ats2-approval-heading>.ats2-policy-leading-icon{display:none!important}
.ats2-page.att-v3 .ats2-approval-heading .ats2-kicker{margin:0 0 4px!important}
.ats2-page.att-v3 .ats2-approval-heading h2{margin:0;font-size:20px;font-weight:650;color:var(--ems-text-deep)}
.ats2-page.att-v3 .ats2-approval-heading p{display:block!important;margin:6px 0 0!important;color:var(--ems-muted)!important;font-size:12.5px}
.ats2-page.att-v3 .ats2-approval-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:12px!important;padding:8px 18px 0}
.ats2-page.att-v3 .ats2-approval-grid article{border:1px solid var(--ems-border)!important;border-radius:8px!important;padding:14px!important;background:var(--ems-surface-soft)!important}
.ats2-page.att-v3 .ats2-policy-inline-help{margin:14px 18px 0!important}
@container ats-editor (max-width: 640px){
    .ats2-page.att-v3 .ats2-threshold-row,.ats2-page.att-v3 .ats2-approval-grid{grid-template-columns:1fr!important}
}
@container ats-workspace (max-width: 850px){
    .ats2-page.att-v3 [data-ats2-panel="policies"] > .ats2-policy-layout{grid-template-columns:minmax(0,1fr)!important}
}

/* Inventory-inspired policy editor: shared form groups; scoped to Attendance Settings. */
.ats2-page.att-v3 [data-ats2-panel="policies"]>.ats2-policy-layout{grid-template-columns:minmax(250px, .72fr) minmax(0, 1.6fr)!important;gap:14px}
.ats2-page.att-v3 .ats2-policy-choices .ats2-switch{min-height:66px!important;gap:10px!important;padding:10px 12px!important}
.ats2-page.att-v3 .ats2-policy-choices .ats2-switch.is-selected{background:var(--ems-purple-soft)!important;border-color:var(--ems-purple)!important}
.ats2-page.att-v3 .ats2-refine-group{border:1px solid var(--ems-border)!important;border-radius:10px;padding:16px;margin:0 0 14px;background:var(--ems-surface);min-width:0}
.ats2-page.att-v3 .ats2-refine-heading{display:flex;align-items:flex-start;gap:10px;margin:0 0 16px}
.ats2-page.att-v3 .ats2-refine-heading>span,.ats2-page.att-v3 .ats2-refine-preview-number{display:inline-grid;place-items:center;flex:0 0 28px;width:28px;height:28px;border-radius:50%;background:var(--ems-purple-soft);color:var(--ems-purple);font-weight:650;font-size:13px}
.ats2-page.att-v3 .ats2-refine-heading strong{display:block;color:var(--ems-text-deep);font-size:14px;font-weight:650}
.ats2-page.att-v3 .ats2-refine-heading small{display:block;color:var(--ems-muted);font-size:12px;margin-top:3px;line-height:1.45}
.ats2-page.att-v3 .ats2-refine-group .ats2-scope-row{border:0!important;padding:0!important;margin:0!important;gap:12px!important;background:transparent!important}
.ats2-page.att-v3 .ats2-refine-group .ats2-policy-fields{margin:0!important}
.ats2-page.att-v3 .ats2-refine-group.ats2-min-preview{padding:12px 16px!important;margin:0!important}
.ats2-page.att-v3 .ats2-refine-group.ats2-min-preview>summary{padding:0!important;cursor:pointer;line-height:28px;color:var(--ems-text-deep);font-size:13px}
.ats2-page.att-v3 .ats2-refine-preview-number{margin-right:8px;vertical-align:middle}
.ats2-page.att-v3 .ats2-refine-group .ats2-preview-line{display:flex;justify-content:space-between;gap:12px;padding:8px 0;border-bottom:1px solid var(--ems-border-light)}
.ats2-page.att-v3 .ats2-refine-group .ats2-preview-line strong{text-align:right;overflow-wrap:anywhere}
@container ats-workspace (max-width: 850px){.ats2-page.att-v3 [data-ats2-panel="policies"]>.ats2-policy-layout{grid-template-columns:minmax(0,1fr)!important}}
@media(max-width:720px){.ats2-page.att-v3 [data-ats2-panel="policies"]>.ats2-policy-layout{grid-template-columns:minmax(0,1fr)!important}.ats2-page.att-v3 .ats2-refine-group{padding:12px}.ats2-page.att-v3 .ats2-refine-group .ats2-scope-row,.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-refine-group .ats2-form-grid{grid-template-columns:minmax(0,1fr)!important}.ats2-page.att-v3 .ats2-refine-group .ats2-field :is(input,select,textarea){min-height:44px}.ats2-page.att-v3 .ats2-inline-policy-editor .ats2-drawer-actions .ats2-btn{min-height:44px}.ats2-page.att-v3 .ats2-policy-subtab{min-height:44px!important}.ats2-page.att-v3 .ats2-policy-choices .ats2-switch{grid-template-columns:34px minmax(0,1fr) auto 12px!important}.ats2-page.att-v3 .ats2-policy-choices .ats2-choice-icon{width:34px!important;height:34px!important}}

</style>

<script>
(function(){
  'use strict';
  var root=document.querySelector('[data-attendance-settings-page]');
  if(!root)return;
    var canManage=root.getAttribute('data-can-manage')==='1';
    var endpoints={
        shiftStore:root.getAttribute('data-shift-store')||'',
        shiftStatusBase:root.getAttribute('data-shift-status-base')||'',
        shiftAssignmentStore:root.getAttribute('data-shift-assignment-store')||'',
        shiftAssignmentStatusBase:root.getAttribute('data-shift-assignment-status-base')||'',
        attendancePolicyStore:root.getAttribute('data-attendance-policy-store')||'',
        ruleStatusBase:root.getAttribute('data-rule-status-base')||'',
        calendarStore:root.getAttribute('data-calendar-store')||'',
        calendarStatusBase:root.getAttribute('data-calendar-status-base')||'',
        externalHealth:root.getAttribute('data-external-health')||'',
        externalPreview:root.getAttribute('data-external-preview')||'',
        externalSync:root.getAttribute('data-external-sync')||'',
        attendanceDbHealth:root.getAttribute('data-attendance-db-health')||''
    };
    function appendAuth(url){if(window.HRMS_ADMIN&&typeof window.HRMS_ADMIN.appendAuthQuery==='function')return window.HRMS_ADMIN.appendAuthQuery(url);return url;}
    function toast(message,type){if(window.HRMS_ADMIN&&typeof window.HRMS_ADMIN.showToast==='function'){window.HRMS_ADMIN.showToast(message,type||'info');return;}window.alert(message);}
    function parseRecord(value){if(!value)return{};try{return JSON.parse(value);}catch(e){return{};}}
    function localDateToday(){var d=new Date();return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0');}
    function openDialog(dialog){if(!dialog)return;if(typeof dialog.showModal==='function')dialog.showModal();else dialog.setAttribute('open','open');if(window.lucide)window.lucide.createIcons();}
    function closeDialog(dialog){if(!dialog)return;if(typeof dialog.close==='function')dialog.close();else dialog.removeAttribute('open');}
    function openDrawer(drawer){if(!drawer)return;drawer.hidden=false;drawer.setAttribute('aria-hidden','false');drawer.classList.add('is-open');if(window.lucide)window.lucide.createIcons();var focusTarget=drawer.querySelector('.ats2-drawer-body select,.ats2-drawer-body input')||drawer.querySelector('button');if(focusTarget)setTimeout(function(){try{if(focusTarget.getClientRects().length)focusTarget.focus({preventScroll:true});}catch(e){}},0);}
    function closeDrawer(drawer){if(!drawer)return;drawer.classList.remove('is-open');drawer.hidden=true;drawer.setAttribute('aria-hidden','true');}
    function postForm(url,formData){return fetch(appendAuth(url),{method:'POST',body:formData,credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(r){return r.json().catch(function(){return{};}).then(function(j){if(!r.ok||j.success===false)throw new Error(j.message||'Request failed.');return j;});});}
    function getJson(url){return fetch(appendAuth(url),{credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(r){return r.json().catch(function(){return{};}).then(function(j){if(!r.ok||j.success===false)throw new Error(j.message||'Request failed.');return j;});});}
    function sourceQuery(){var branch=root.querySelector('[data-ats2-source-branch]');var date=root.querySelector('[data-ats2-source-date]');var params=[];if(branch&&branch.value)params.push('branch_id='+encodeURIComponent(branch.value));if(date&&date.value)params.push('date='+encodeURIComponent(date.value));return params.length?'?'+params.join('&'):'';}
    function esc(value){return String(value==null?'':value).replace(/[&<>"']/g,function(ch){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch];});}
    function sourceRows(pairs){return '<dl>'+pairs.map(function(pair){return '<dt>'+esc(pair[0])+'</dt><dd>'+esc(pair[1])+'</dd>';}).join('')+'</dl>';}
    function showSource(html){var box=root.querySelector('[data-ats2-source-result]');if(box)box.innerHTML=html;}
    function postJson(url,payload){return fetch(appendAuth(url),{method:'POST',body:JSON.stringify(payload),credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest','Content-Type':'application/json'}}).then(function(r){return r.json().catch(function(){return{};}).then(function(j){if(!r.ok||j.success===false)throw new Error(j.message||'Request failed.');return j;});});}
    function reload(tab){try{sessionStorage.setItem('hrms_attendance_settings_tab',tab||'schedule');}catch(e){}setTimeout(function(){if(window.HRMS_ADMIN&&typeof window.HRMS_ADMIN.renderCurrentRoute==='function')window.HRMS_ADMIN.renderCurrentRoute();else window.location.reload();},250);}
    function setTab(name){if(name==='employee')name='employees';if(name==='source')name='schedule';name=['schedule','policies','calendar','employees'].indexOf(name)>=0?name:'schedule';root.querySelectorAll('[data-ats2-tab]').forEach(function(b){var on=b.getAttribute('data-ats2-tab')===name;b.classList.toggle('is-active',on);b.setAttribute('aria-selected',on?'true':'false');});root.querySelectorAll('[data-ats2-panel]').forEach(function(p){var on=p.getAttribute('data-ats2-panel')===name;p.hidden=!on;p.classList.toggle('is-active',on);});try{sessionStorage.setItem('hrms_attendance_settings_tab',name);}catch(e){}if(window.lucide)window.lucide.createIcons();}
    function showScheduleView(name){name=['default','shifts','overrides','weekly'].indexOf(name)>=0?name:'default';var registerTitle=root.querySelector('[data-ats2-schedule-register-title]');if(registerTitle)registerTitle.textContent={default:'Default Schedule',shifts:'Work Schedules',overrides:'Schedule Overrides',weekly:'Weekly Off'}[name];root.querySelectorAll('[data-ats2-schedule-choice]').forEach(function(btn){var on=btn.getAttribute('data-ats2-schedule-choice')===name;btn.classList.toggle('is-selected',on);btn.setAttribute('aria-pressed',on?'true':'false');});root.querySelectorAll('[data-ats2-schedule-view]').forEach(function(view){view.hidden=view.getAttribute('data-ats2-schedule-view')!==name;});root.querySelectorAll('[data-ats2-schedule-editor]').forEach(function(view){view.hidden=view.getAttribute('data-ats2-schedule-editor')!==name;});root.querySelectorAll('[data-ats2-head-action]').forEach(function(view){view.hidden=view.getAttribute('data-ats2-head-action')!==name;});if(name==='weekly'&&!showScheduleView.opening){var host=root.querySelector('[data-ats2-weekly-host]');if(host&&typeof policyDrawer!=='undefined'&&policyDrawer&&!host.contains(policyDrawer)){var seed=root.querySelector('[data-ats2-weekly-seed]');if(seed){showScheduleView.opening=true;openPolicy('weekly_off_policy',parseRecord(seed.getAttribute('data-policy-record')));showScheduleView.opening=false;}}}if(window.lucide)window.lucide.createIcons();}
    root.querySelectorAll('[data-ats2-tab]').forEach(function(b){b.addEventListener('click',function(){
        var name=b.getAttribute('data-ats2-tab');
        if(name==='policies'&&policyDrawer&&inlinePolicyHost&&!inlinePolicyHost.contains(policyDrawer)){
            var selected=root.querySelector('[data-ats2-policy-choice].is-selected');
            var previous='overtime_policy';try{previous=sessionStorage.getItem('hrms_attendance_settings_policy')||previous;}catch(e){}
            choosePolicy(selected?selected.getAttribute('data-ats2-policy-choice'):previous);
        }else if(name==='schedule'){
            var current=root.querySelector('[data-ats2-schedule-choice].is-selected');
            if(current&&current.getAttribute('data-ats2-schedule-choice')==='weekly')showScheduleView('weekly');
        }
        setTab(name);
    });});

    var shiftForm=root.querySelector('[data-ats2-shift-form]');
    function editShift(button){if(!canManage||!shiftForm)return;showScheduleView('shifts');shiftForm.reset();shiftForm.elements.id.value=button?button.getAttribute('data-id')||'0':'0';shiftForm.elements.shift_name.value=button?button.getAttribute('data-name')||'':'';shiftForm.elements.shift_code.value=button?button.getAttribute('data-code')||'':'';shiftForm.elements.start_time.value=button?button.getAttribute('data-start')||'':'';shiftForm.elements.end_time.value=button?button.getAttribute('data-end')||'':'';shiftForm.elements.status.value=button?button.getAttribute('data-status')||'active':'active';var title=shiftForm.querySelector('[data-ats2-shift-title]');if(title)title.textContent=button?'Edit Shift':'Add Shift';try{shiftForm.elements.shift_name.focus();}catch(err){}}
    if(shiftForm)shiftForm.addEventListener('submit',function(e){e.preventDefault();if(!shiftForm.reportValidity())return;var btn=shiftForm.querySelector('[type="submit"]');btn.disabled=true;postForm(endpoints.shiftStore,new FormData(shiftForm)).then(function(j){toast(j.message||'Shift saved.','success');reload('schedule');}).catch(function(err){toast(err.message,'error');}).finally(function(){btn.disabled=false;});});

    var companyShiftForm=root.querySelector('[data-ats2-company-shift-form]');
    function setCompanyShiftEditor(){if(!companyShiftForm)return;showScheduleView('default');var select=companyShiftForm.elements.shift_id;if(select)setTimeout(function(){try{select.focus();}catch(e){}},0);}
    if(companyShiftForm)companyShiftForm.addEventListener('submit',function(e){e.preventDefault();if(!companyShiftForm.reportValidity())return;var btn=companyShiftForm.querySelector('[type="submit"]');btn.disabled=true;postForm(endpoints.shiftAssignmentStore,new FormData(companyShiftForm)).then(function(j){toast(j.message||'Default shift saved.','success');reload('schedule');}).catch(function(err){toast(err.message,'error');}).finally(function(){btn.disabled=false;});});

    var scheduleForm=root.querySelector('[data-ats2-shift-override-form]');
    function scheduleScope(){if(!scheduleForm)return;var scope=scheduleForm.elements.scope_type.value; scheduleForm.querySelectorAll('[data-ats2-schedule-target]').forEach(function(w){var on=w.getAttribute('data-ats2-schedule-target')===scope;w.hidden=!on;var s=w.querySelector('select');if(s){s.disabled=!on;s.required=on;if(!on)s.value='';}});}
    function openScheduleOverride(record){if(!canManage||!scheduleForm)return;record=record||{};showScheduleView('overrides');scheduleForm.reset();scheduleForm.elements.id.value=record.id||'0';scheduleForm.elements.scope_type.value=record.scope_type||'branch';scheduleForm.elements.shift_id.value=record.shift_id||'';scheduleForm.elements.effective_from.value=record.effective_from||localDateToday();scheduleForm.elements.effective_to.value=record.effective_to||'';scheduleScope();if(record.branch_id)scheduleForm.elements.branch_id.value=String(record.branch_id);if(record.department_id)scheduleForm.elements.department_id.value=String(record.department_id);var title=scheduleForm.querySelector('[data-ats2-override-title]');if(title)title.textContent=record.id?'Edit Override':'Add Override';try{scheduleForm.elements.scope_type.focus();}catch(err){}}
    if(scheduleForm){scheduleForm.elements.scope_type.addEventListener('change',scheduleScope);scheduleForm.addEventListener('submit',function(e){e.preventDefault();scheduleScope();if(!scheduleForm.reportValidity())return;var btn=scheduleForm.querySelector('[type="submit"]');btn.disabled=true;postForm(endpoints.shiftAssignmentStore,new FormData(scheduleForm)).then(function(j){toast(j.message||'Schedule override saved.','success');reload('schedule');}).catch(function(err){toast(err.message,'error');}).finally(function(){btn.disabled=false;});});}

    var policyDrawer=root.querySelector('[data-ats2-policy-drawer]'),policyForm=root.querySelector('[data-ats2-policy-form]');
    // Place the policy editor in the Policies workspace, not in an overlay.
    var inlinePolicyHost=root.querySelector('[data-ats2-policy-editor-host]');
    if(policyDrawer&&inlinePolicyHost){inlinePolicyHost.appendChild(policyDrawer);}

    var policyMeta={attendance_policy:['Attendance Rules','Define how daily attendance is evaluated and when exceptions are created.','clock-3'],leave_cl_policy:['Leave Rules','Configure leave entitlements, duration limits and LOP treatment.','calendar-heart'],overtime_policy:['Overtime Rules','Define when overtime applies, how hours are calculated and what is payable.','timer'],weekly_off_policy:['Weekly Off','Set the normal weekly off pattern.','calendar-days']};
    function policyScope(){if(!policyForm)return;var scope=policyForm.elements.scope_type.value;var scopeBadge=policyDrawer&&policyDrawer.querySelector('[data-ats2-current-scope]');if(scopeBadge)scopeBadge.textContent=scope==='company'?'Company Default':(scope==='branch'?'Branch Override':'Department Override');policyForm.querySelectorAll('[data-ats2-policy-target]').forEach(function(w){var on=w.getAttribute('data-ats2-policy-target')===scope;w.hidden=!on;var s=w.querySelector('select');if(s){s.disabled=!on;s.required=on;if(!on)s.value='';}});}
    function setConfigValue(section,key,value){var el=section.querySelector('[data-config-key="'+key+'"]');if(!el)return;if(el.type==='checkbox'){el.checked=String(value)==='1'||value===1||value===true;}else if(value!==undefined&&value!==null){el.value=String(value);}}
    var policyActiveType='overtime_policy',policyActiveRecord={},policyActiveScope='',policyCurrentSubtab='';
    var policyTabs={
        attendance_policy:[['att-day','Working Hours'],['att-grace','Late & Grace'],['att-sessions','Sessions & Breaks'],['att-missing','Missing Punches']],
        leave_cl_policy:[['casual_leave','Casual Leave'],['sick_leave','Sick Leave'],['earned_leave','Earned Leave'],['unpaid_leave','Unpaid Leave']],
        overtime_policy:[['ot-general','General'],['ot-full','Full-Day OT'],['ot-holiday','Holiday / Weekly Off'],['ot-approval','Approval & Payroll']]
    };
    function selectPolicySubtab(key){
        policyCurrentSubtab=key;
        if(!policyForm)return;
        var type=policyForm.elements.rule_type.value;
        var section=policyForm.querySelector('[data-ats2-policy-fields="'+type+'"]');
        if(section)section.querySelectorAll('[data-ats2-subsection]').forEach(function(el){el.hidden=el.getAttribute('data-ats2-subsection')!==key;});
        root.querySelectorAll('[data-ats2-subnav-select]').forEach(function(btn){var active=btn.getAttribute('data-ats2-subnav-select')===key;btn.classList.toggle('is-active',active);btn.setAttribute('aria-selected',active?'true':'false');});
    }
    function drawPolicySubtabs(type){
        var bar=root.querySelector('[data-ats2-policy-subtabs]');if(!bar)return;
        bar.innerHTML='';(policyTabs[type]||[]).forEach(function(item){var btn=document.createElement('button');btn.type='button';btn.className='ats2-policy-subtab';btn.setAttribute('role','tab');btn.setAttribute('data-ats2-subnav-select',item[0]);btn.textContent=item[1];bar.appendChild(btn);});
        bar.hidden=!(policyTabs[type]||[]).length;
        if(policyTabs[type])selectPolicySubtab(policyTabs[type][0][0]);
    }
    function setPolicyMenuChoice(type){root.querySelectorAll('[data-ats2-policy-choice]').forEach(function(btn){var on=btn.getAttribute('data-ats2-policy-choice')===type;btn.classList.toggle('is-selected',on);btn.setAttribute('aria-pressed',on?'true':'false');});}
    function openPolicy(type,record,forcedScope){
        if(!policyForm||!policyDrawer)return;
        record=record||{};type=type||'attendance_policy';
        policyActiveType=type;policyActiveRecord=record;policyActiveScope=forcedScope||'';
        policyForm.reset();
        policyForm.elements.id.value=record.id||'0';policyForm.elements.rule_set_id.value=record.rule_set_id||'0';policyForm.elements.rule_type.value=type;
        policyForm.elements.scope_type.value=forcedScope||record.scope_type||'company';
        policyForm.elements.effective_from.value=record.effective_from||localDateToday();policyForm.elements.effective_to.value=record.effective_to||'';
        policyForm.querySelectorAll('[data-ats2-policy-fields]').forEach(function(el){el.hidden=el.getAttribute('data-ats2-policy-fields')!==type;});
        var meta=policyMeta[type]||policyMeta.attendance_policy;
        var title=type==='weekly_off_policy'?'Weekly Off Policy':meta[0];
        policyDrawer.querySelector('[data-ats2-policy-title]').textContent=title;
        policyDrawer.querySelector('[data-ats2-policy-subtitle]').textContent=meta[1];
        var crumb=policyDrawer.querySelector('[data-ats2-policy-breadcrumb]');if(crumb)crumb.textContent='Policies / '+meta[0];
        var icon=policyDrawer.querySelector('[data-ats2-selected-icon]');if(icon)icon.innerHTML='<i data-lucide="'+meta[2]+'"></i>';
        policyScope();
        if(record.branch_id)policyForm.elements.branch_id.value=String(record.branch_id);
        if(record.department_id)policyForm.elements.department_id.value=String(record.department_id);
        var section=policyForm.querySelector('[data-ats2-policy-fields="'+type+'"]');var config=Object.assign({},record.config||{});if(type==='leave_cl_policy'){var aliases={cl_per_year:'casual_leave_annual_entitlement',lop_after_cl_exhausted:'casual_leave_lop_after_exhaustion',cl_per_month:'casual_leave_monthly_accrual',carry_forward:'casual_leave_carry_forward',max_carry_forward:'casual_leave_max_carry_forward',lop_after_exhausted:'casual_leave_lop_after_exhaustion'};Object.keys(aliases).forEach(function(k){if(config[aliases[k]]===undefined&&config[k]!==undefined)config[aliases[k]]=config[k];});}
        if(section)Object.keys(config).forEach(function(k){setConfigValue(section,k,config[k]);});
        if(type==='weekly_off_policy'){
            showScheduleView.opening=true;showScheduleView('weekly');showScheduleView.opening=false;
            var weeklyHost=root.querySelector('[data-ats2-weekly-host]');if(weeklyHost)weeklyHost.appendChild(policyDrawer);
            var weeklyPlaceholder=root.querySelector('[data-ats2-weekly-placeholder]');if(weeklyPlaceholder)weeklyPlaceholder.hidden=true;
        }else if(inlinePolicyHost){inlinePolicyHost.appendChild(policyDrawer);}
        var approval=root.querySelector('[data-ats2-approval-info]');if(approval)approval.hidden=true;
        var host=root.querySelector('[data-ats2-policy-editor-host]');if(host)host.hidden=false;
        setPolicyMenuChoice(type);drawPolicySubtabs(type);syncHmFromMinutes();setTab(type==='weekly_off_policy'?'schedule':'policies');openDrawer(policyDrawer);
        var currentScope=policyDrawer.querySelector('[data-ats2-current-scope]');if(currentScope)currentScope.textContent=(policyForm.elements.scope_type.value==='company'?'Company Default':(policyForm.elements.scope_type.value==='branch'?'Branch Override':'Department Override'));
        renderPolicyPreview();if(window.lucide)window.lucide.createIcons();
    }
    function choosePolicy(type){
        try{sessionStorage.setItem('hrms_attendance_settings_policy',type);}catch(e){}
        var addBtn=root.querySelector('[data-ats2-add-active-override]');if(addBtn)addBtn.hidden=type==='requests';
        root.querySelectorAll('[data-ats2-policy-row]').forEach(function(row){row.hidden=type!=='requests'&&row.getAttribute('data-rule-type')!==type;});
        if(type==='requests'){
            var approval=root.querySelector('[data-ats2-approval-info]'),host=root.querySelector('[data-ats2-policy-editor-host]');
            if(host)host.hidden=true;if(approval)approval.hidden=false;
            setPolicyMenuChoice(type);setTab('policies');if(window.lucide)window.lucide.createIcons();return;
        }
        var btn=root.querySelector('[data-ats2-policy-choice="'+type+'"]');
        openPolicy(type,btn?parseRecord(btn.getAttribute('data-policy-record')):{});
    }
    function previewNumber(key,fallback){var el=policyForm&&policyForm.querySelector('[data-ats2-policy-fields="'+policyForm.elements.rule_type.value+'"] [data-config-key="'+key+'"]');var n=el?Number(el.value):NaN;return Number.isFinite(n)?n:fallback;}
    function formatHm(mins){mins=Math.max(0,Math.round(Number(mins)||0));return Math.floor(mins/60)+'h '+String(mins%60).padStart(2,'0')+'m';}
    function renderDaySummary(){
        if(!policyForm)return;
        var full=Math.max(0,previewNumber('minimum_full_day_minutes',480));
        var half=Math.max(0,previewNumber('minimum_half_day_minutes',240));
        var present=policyForm.querySelector('[data-ats2-sum="present"]');
        var mid=policyForm.querySelector('[data-ats2-sum="half"]');
        var absent=policyForm.querySelector('[data-ats2-sum="absent"]');
        if(present)present.textContent='Present ≥ '+formatHm(full);
        if(mid)mid.textContent='Half Day ≥ '+formatHm(half)+' and < '+formatHm(full);
        if(absent)absent.textContent='Absent < '+formatHm(half);
    }
    function writeHm(which){
        if(!policyForm)return;
        var hours=policyForm.querySelector('[data-ats2-hm="'+which+'"][data-part="hours"]');
        var minutes=policyForm.querySelector('[data-ats2-hm="'+which+'"][data-part="minutes"]');
        var key=which==='full'?'minimum_full_day_minutes':'minimum_half_day_minutes';
        var hidden=policyForm.querySelector('[data-config-key="'+key+'"]');
        if(!hours||!minutes||!hidden)return;
        hidden.value=String((Number(hours.value)||0)*60+(Number(minutes.value)||0));
        renderDaySummary();
    }
    function syncHmFromMinutes(){
        if(!policyForm)return;
        [['full','minimum_full_day_minutes',480],['half','minimum_half_day_minutes',240]].forEach(function(item){
            var hidden=policyForm.querySelector('[data-config-key="'+item[1]+'"]');
            var total=hidden?Number(hidden.value):item[2];
            if(!Number.isFinite(total)||total<0)total=item[2];
            var hours=Math.min(24,Math.floor(total/60)),mins=total%60;
            var hourSelect=policyForm.querySelector('[data-ats2-hm="'+item[0]+'"][data-part="hours"]');
            var minuteSelect=policyForm.querySelector('[data-ats2-hm="'+item[0]+'"][data-part="minutes"]');
            if(hourSelect)hourSelect.value=String(hours);
            if(minuteSelect){
                var matched=false;
                Array.prototype.forEach.call(minuteSelect.options,function(option){if(option.value===String(mins))matched=true;});
                if(!matched){var extra=document.createElement('option');extra.value=String(mins);extra.textContent=String(mins);minuteSelect.appendChild(extra);}
                minuteSelect.value=String(mins);
            }
        });
        renderDaySummary();
    }
    function previewExample(key,fallback){var el=policyForm?policyForm.querySelector('[data-ats2-example="'+key+'"]'):null;return el?el.value:fallback;}
    function minutesOf(hm){if(!/^\d{2}:\d{2}$/.test(String(hm||'')))return null;var a=hm.split(':');return Number(a[0])*60+Number(a[1]);}
    function renderPolicyPreview(){
        var block=root.querySelector('[data-ats2-rule-preview]');if(!block||!policyForm)return;
        var type=policyForm.elements.rule_type.value;
        block.hidden=type==='weekly_off_policy';var previewShell=root.querySelector('[data-ats2-min-preview]');if(previewShell)previewShell.hidden=block.hidden;
        ['attendance','leave','ot'].forEach(function(k){var panel=block.querySelector('[data-ats2-preview-'+k+']');if(panel)panel.hidden=!(type===(k==='attendance'?'attendance_policy':(k==='leave'?'leave_cl_policy':'overtime_policy')));});
        if(type==='attendance_policy'){
            var start=minutesOf(previewExample('shift','09:00')),arrival=minutesOf(previewExample('arrival','09:25'));
            var grace=Math.max(0,previewNumber('grace_minutes',15));
            var full=Math.max(0,previewNumber('minimum_full_day_minutes',480));
            var half=Math.max(0,previewNumber('minimum_half_day_minutes',240));
            var worked=Math.max(0,Number(previewExample('worked','480'))||0);
            var breakGap=Math.max(0,Number(previewExample('break','60'))||0);
            var paid=Math.min(breakGap,Math.max(0,previewNumber('paid_break_minutes',0)));
            var qualifying=worked+paid;
            var afterGrace=start!==null&&arrival!==null?Math.max(0,arrival-start-grace):null;
            var late=afterGrace===null?'Please enter valid times.':(afterGrace>0?'Check-in is '+afterGrace+' min beyond grace.':'Check-in is within grace.');
            var result=half<=0||full<=half||full>1440?'Invalid thresholds.':(qualifying>=full?'Meets Present threshold.':(qualifying>=half?'Meets Half Day threshold.':'Below Half Day threshold.'));
            var status=policyForm.querySelector('[data-config-key="auto_mark_absent"]');
            var missing=status&&String(status.value)==='1'?'Absent':'Missed Punch';
            var out=block.querySelector('[data-ats2-preview-result="attendance"]');
            if(out){out.textContent='';[['Completed work',formatHm(worked)],['Actual break gap',formatHm(breakGap)],['Paid break credited',formatHm(paid)],['Qualifying time',formatHm(qualifying)],['Threshold result',result],['Punctuality',late],['Both punches missing',missing]].forEach(function(pair){var row=document.createElement('div');row.className='ats2-preview-line';var label=document.createElement('span');label.textContent=pair[0];var value=document.createElement('strong');value.textContent=pair[1];row.appendChild(label);row.appendChild(value);out.appendChild(row);});}
        }else if(type==='leave_cl_policy'){
            var leaveType=previewExample('leave_type','casual_leave');var days=Math.max(0,Number(previewExample('days','2'))||0);var balance=Math.max(0,Number(previewExample('balance','5'))||0);
            var name={casual_leave:'CL',sick_leave:'SL',earned_leave:'Earned leave'}[leaveType]||'Leave';
            var isEnabled=policyForm.querySelector('[data-config-key="'+leaveType+'_enabled"]');
            var paid=policyForm.querySelector('[data-config-key="'+leaveType+'_is_paid"]');
            var forward=policyForm.querySelector('[data-config-key="'+leaveType+'_carry_forward"]');
            var annual=previewNumber(leaveType+'_annual_entitlement',0);
            var out=block.querySelector('[data-ats2-preview-result="leave"]');
            if(out)out.textContent=name+': policy '+(isEnabled&&!isEnabled.checked?'disabled':'enabled')+'; annual entitlement '+annual+' days; '+(paid&&paid.value==='0'?'unpaid':'paid')+'; carry-forward '+(forward&&forward.value==='1'?'allowed':'disabled')+'. Example balance '+balance+' − request '+days+' = '+Math.max(0,balance-days)+' days; '+Math.max(0,days-balance)+' day(s) need separate insufficient-balance / LOP review.';
        }else if(type==='overtime_policy'){
            var actual=Math.max(0,Number(previewExample('ot_actual','125'))||0),approved=Math.max(0,Number(previewExample('ot_approved','100'))||0);
            var proposed=Math.min(actual,approved),minimum=Math.max(0,previewNumber('minimum_overtime_minutes',60)),cap=Math.max(0,previewNumber('max_overtime_minutes_per_day',240));
            var interval=Math.max(1,previewNumber('rounding_interval_minutes',30));var rounding=policyForm.querySelector('[data-config-key="rounding_method"]');var method=rounding?rounding.value:'down';
            var enabled=policyForm.querySelector('[data-config-key="overtime_enabled"]');
            if(enabled&&enabled.value==='0')proposed=0;
            if(minimum>0&&proposed<minimum)proposed=0;
            if(cap>0)proposed=Math.min(proposed,cap);
            if(proposed>0)proposed=(method==='up'?Math.ceil(proposed/interval):(method==='nearest'?Math.round(proposed/interval):Math.floor(proposed/interval)))*interval;
            var out=block.querySelector('[data-ats2-preview-result="ot"]');
            if(out){var multiplier=previewNumber('hourly_multiplier',1.5);out.innerHTML='<div class="ats2-preview-line"><span>Verified extra time</span><strong>'+actual+' min</strong></div><div class="ats2-preview-line"><span>Authorized period</span><strong>'+approved+' min</strong></div><div class="ats2-preview-line"><span>Illustrative eligible OT</span><strong>'+proposed+' min</strong></div><div class="ats2-preview-line ats2-preview-emphasis"><span>Pay equivalent ('+multiplier+'×)</span><strong>'+(proposed*multiplier).toFixed(0)+' min equivalent</strong></div>';}
        }
    }
    if(policyForm){policyForm.addEventListener('input',renderPolicyPreview);policyForm.addEventListener('change',function(ev){var control=ev.target&&ev.target.getAttribute?ev.target.getAttribute('data-ats2-hm'):'';if(control)writeHm(control);renderPolicyPreview();});}
    if(policyForm){policyForm.elements.scope_type.addEventListener('change',policyScope);policyForm.addEventListener('submit',function(e){e.preventDefault();policyScope();if(!policyForm.reportValidity())return;if(policyForm.elements.effective_to.value&&policyForm.elements.effective_from.value&&policyForm.elements.effective_to.value<policyForm.elements.effective_from.value){toast('Effective To must not be earlier than Effective From.','error');return;}var type=policyForm.elements.rule_type.value,section=policyForm.querySelector('[data-ats2-policy-fields="'+type+'"]'),config={};if(section)section.querySelectorAll('[data-config-key]').forEach(function(el){var key=el.getAttribute('data-config-key');if(el.type==='checkbox')config[key]=el.checked?1:0;else config[key]=el.value;});if(type==='attendance_policy'){var full=Number(config.minimum_full_day_minutes),half=Number(config.minimum_half_day_minutes);if(!Number.isInteger(full)||!Number.isInteger(half)||half<1||full<=half||full>1440){toast('Set valid working-hour thresholds: 0 < Half Day < Present ≤ 24 hours.','error');return;}}var payload={id:parseInt(policyForm.elements.id.value||'0',10)||0,rule_set_id:parseInt(policyForm.elements.rule_set_id.value||'0',10)||0,rule_type:type,scope_type:policyForm.elements.scope_type.value,effective_from:policyForm.elements.effective_from.value,effective_to:policyForm.elements.effective_to.value,branch_id:policyForm.elements.branch_id&&!policyForm.elements.branch_id.disabled?policyForm.elements.branch_id.value:'',department_id:policyForm.elements.department_id&&!policyForm.elements.department_id.disabled?policyForm.elements.department_id.value:'',config:config};var btn=policyForm.querySelector('[type="submit"]');btn.disabled=true;postJson(endpoints.attendancePolicyStore,payload).then(function(j){toast(j.message||'Policy saved.','success');reload(type==='weekly_off_policy'?'schedule':'policies');}).catch(function(err){toast(err.message,'error');}).finally(function(){btn.disabled=false;});});}

    var holidayForm=root.querySelector('[data-ats2-holiday-form]');
    function holidayScope(){if(!holidayForm)return;var scope=holidayForm.elements.scope_type.value;holidayForm.querySelectorAll('[data-ats2-holiday-target]').forEach(function(w){var on=w.getAttribute('data-ats2-holiday-target')===scope;w.hidden=!on;var s=w.querySelector('select');if(s){s.disabled=!on;s.required=on;if(!on)s.value='';}});}
    function openHoliday(record){if(!canManage||!holidayForm)return;record=record||{};setTab('calendar');holidayForm.reset();holidayForm.elements.id.value=record.id||'0';holidayForm.elements.event_name.value=record.event_name||'';holidayForm.elements.event_date.value=record.event_date||'';holidayForm.elements.event_type.value=record.event_type||'holiday';var scope=record.department_id?'department':(record.branch_id?'branch':'company');holidayForm.elements.scope_type.value=scope;holidayScope();if(record.branch_id)holidayForm.elements.branch_id.value=String(record.branch_id);if(record.department_id)holidayForm.elements.department_id.value=String(record.department_id);holidayForm.elements.notes.value=record.notes||'';var title=holidayForm.querySelector('[data-ats2-holiday-title]');if(title)title.textContent=record.id?'Edit Holiday':'Add Holiday';try{holidayForm.elements.event_name.focus();}catch(err){}}
    if(holidayForm){holidayForm.elements.scope_type.addEventListener('change',holidayScope);holidayForm.addEventListener('submit',function(e){e.preventDefault();holidayScope();if(!holidayForm.reportValidity())return;var fd=new FormData();fd.append('id',holidayForm.elements.id.value||'0');fd.append('event_name',holidayForm.elements.event_name.value);fd.append('event_date',holidayForm.elements.event_date.value);fd.append('event_type',holidayForm.elements.event_type.value);fd.append('recurring_type','none');fd.append('is_paid',holidayForm.elements.event_type.value==='holiday'?'1':'0');fd.append('status','active');fd.append('visibility',holidayForm.elements.scope_type.value);fd.append('notes',holidayForm.elements.notes.value||'');if(holidayForm.elements.scope_type.value==='branch')fd.append('branch_id',holidayForm.elements.branch_id.value);if(holidayForm.elements.scope_type.value==='department')fd.append('department_id',holidayForm.elements.department_id.value);var btn=holidayForm.querySelector('[type="submit"]');btn.disabled=true;postForm(endpoints.calendarStore,fd).then(function(j){toast(j.message||'Holiday saved.','success');reload('calendar');}).catch(function(err){toast(err.message,'error');}).finally(function(){btn.disabled=false;});});}

    root.addEventListener('click',function(e){
        var attendanceHealth=e.target.closest('[data-ats2-attendance-health]');
        if(attendanceHealth){
            var healthResult=root.querySelector('[data-ats2-attendance-health-result]');
            attendanceHealth.disabled=true;
            if(healthResult){healthResult.classList.remove('is-success','is-error');healthResult.textContent='Checking the dedicated Attendance database and required tables...';}
            getJson(endpoints.attendanceDbHealth).then(function(j){
                var data=j.data||{},tables=data.tables||{},required=['users','face_enrollments','face_templates','face_images','face_data','attendance_events','attendance_devices','hrms_face_enrollment_audit'];
                var missing=required.filter(function(name){return tables[name]!==true;});
                if(!data.configured){throw new Error('Attendance database integration is not configured.');}
                if(!data.connected){throw new Error('Attendance database connection failed.');}
                if(missing.length){throw new Error('Required Attendance table(s) missing: '+missing.join(', ')+'.');}
                if(data.schema_ready===false){throw new Error('Attendance database is missing required integration columns.');}
                if(healthResult){healthResult.classList.add('is-success');healthResult.textContent='Connected. Employee registration, face enrollment, attendance events and enrollment audit tables are ready.';}
            }).catch(function(err){if(healthResult){healthResult.classList.add('is-error');healthResult.textContent=err.message||'Attendance integration check failed.';}}).finally(function(){attendanceHealth.disabled=false;});
            return;
        }
        var sourceHealth=e.target.closest('[data-ats2-source-health]');
        if(sourceHealth){
            sourceHealth.disabled=true;
            getJson(endpoints.externalHealth).then(function(j){
                var d=j.data||{};
                var mappings=(d.company_mappings||[]).map(function(m){return m.external_company_id;}).filter(Boolean).join(', ')||'None';
                var last=d.last_successful_sync&&d.last_successful_sync.finished_at?d.last_successful_sync.finished_at:'—';
                var failure=d.last_failure&&d.last_failure.reason?d.last_failure.reason:'—';
                showSource(sourceRows([
                    ['Source', d.source_name||'Attendance Filter API'],
                    ['Endpoint', d.resolved_base_url||'—'],
                    ['Type', d.integration_type||d.contract||'—'],
                    ['Authentication', d.authentication_mode||'none'],
                    ['Status', d.connection_state||'—'],
                    ['Mapped brands', mappings],
                    ['Last success', last],
                    ['Last failure', failure]
                ]));
            }).catch(function(err){showSource('<strong>'+esc(err.message||'Request failed.')+'</strong>');toast(err.message,'error');}).finally(function(){sourceHealth.disabled=false;});
            return;
        }
        var sourcePreview=e.target.closest('[data-ats2-source-preview]');
        if(sourcePreview){
            sourcePreview.disabled=true;
            getJson(endpoints.externalPreview+sourceQuery()).then(function(j){
                var d=j.data||{};
                var unmatched=(d.unmatched_employees||[]).map(function(row){return (row.employee_code||('ID '+row.api_employee_id))+' ('+row.reason+')';}).join(', ')||'None';
                showSource(sourceRows([
                    ['Employees', String(d.employee_count||0)],
                    ['Events', String(d.event_count||0)],
                    ['Mapped', String(d.mapped_employee_count||0)],
                    ['Unmatched', unmatched],
                    ['Branches', (d.branch_ids||[]).join(', ')||'—']
                ]));
            }).catch(function(err){showSource('<strong>'+esc(err.message||'Request failed.')+'</strong>');toast(err.message,'error');}).finally(function(){sourcePreview.disabled=false;});
            return;
        }
        var sourceSync=e.target.closest('[data-ats2-source-sync]');
        if(sourceSync){
            if(!window.confirm('Synchronize attendance punches for the selected date?'))return;
            sourceSync.disabled=true;
            var fd=new FormData();
            var branch=root.querySelector('[data-ats2-source-branch]');
            var date=root.querySelector('[data-ats2-source-date]');
            if(date&&date.value){fd.append('date',date.value);fd.append('date_from',date.value);fd.append('date_to',date.value);}
            if(branch&&branch.value)fd.append('branch_id',branch.value);
            postForm(endpoints.externalSync,fd).then(function(j){
                var d=j.data||j;
                showSource(sourceRows([
                    ['Result', j.message||'Sync completed.'],
                    ['Received', String(d.rows_received||0)],
                    ['Updated', String(d.updated_count||0)],
                    ['Imported', String(d.imported_count||0)],
                    ['Unmatched', String(d.unmatched_count||0)],
                    ['Failed', String(d.failed_count||0)]
                ]));
                toast(j.message||'Attendance synchronized.','success');
            }).catch(function(err){showSource('<strong>'+esc(err.message||'Request failed.')+'</strong>');toast(err.message,'error');}).finally(function(){sourceSync.disabled=false;});
            return;
        }
        var subnav=e.target.closest('[data-ats2-subnav-select]');if(subnav){selectPolicySubtab(subnav.getAttribute('data-ats2-subnav-select'));return;}
        var scheduleChoice=e.target.closest('[data-ats2-schedule-choice]');if(scheduleChoice){showScheduleView(scheduleChoice.getAttribute('data-ats2-schedule-choice'));return;}
        var focusEditor=e.target.closest('[data-ats2-focus-editor]');if(focusEditor){setCompanyShiftEditor();return;}
        var resetEditor=e.target.closest('[data-ats2-reset-editor]');if(resetEditor){var form=resetEditor.closest('form');if(form)form.reset();return;}
        var addActive=e.target.closest('[data-ats2-add-active-override]');if(addActive){if(!policyActiveType||policyActiveType==='requests'){choosePolicy('attendance_policy');return;}var base=root.querySelector('[data-ats2-policy-choice="'+policyActiveType+'"]');var source=base?parseRecord(base.getAttribute('data-policy-record')):{};openPolicy(policyActiveType,{config:source.config||{}},'branch');return;}
        var category=e.target.closest('[data-ats2-policy-choice]');if(category){choosePolicy(category.getAttribute('data-ats2-policy-choice'));return;}
        var resetPolicy=e.target.closest('[data-ats2-reset-policy]');if(resetPolicy){openPolicy(policyActiveType,policyActiveRecord,policyActiveScope);return;}
        var reviewDefaults=e.target.closest('[data-ats2-review-default]');if(reviewDefaults){choosePolicy('attendance_policy');return;}
        var drawerClose=e.target.closest('[data-ats2-drawer-close]');if(drawerClose){closeDrawer(policyDrawer);return;}
        var close=e.target.closest('[data-ats2-close]');if(close){closeDialog(close.closest('dialog'));return;}
        var editDefault=e.target.closest('[data-ats2-toggle-company-shift]');if(editDefault){setCompanyShiftEditor(true);return;}
        var cancelDefault=e.target.closest('[data-ats2-cancel-company-shift]');if(cancelDefault){setCompanyShiftEditor(false);return;}
        var addShift=e.target.closest('[data-ats2-open-shift]');if(addShift){editShift(null);return;}
        var editShiftBtn=e.target.closest('[data-ats2-edit-shift]');if(editShiftBtn){editShift(editShiftBtn);return;}
        var shiftStatus=e.target.closest('[data-ats2-shift-status]');if(shiftStatus){var id=shiftStatus.getAttribute('data-ats2-shift-status'),next=shiftStatus.getAttribute('data-next-status')||'inactive';if(next==='inactive'&&!window.confirm('Deactivate this shift?'))return;var fd=new FormData();fd.append('status',next);postForm(endpoints.shiftStatusBase+'/'+id,fd).then(function(j){toast(j.message||'Shift updated.','success');reload('schedule');}).catch(function(err){toast(err.message,'error');});return;}
        var addSchedule=e.target.closest('[data-ats2-open-shift-override]');if(addSchedule){openScheduleOverride({});return;}
        var editSchedule=e.target.closest('[data-ats2-edit-shift-override]');if(editSchedule){openScheduleOverride(parseRecord(editSchedule.getAttribute('data-record')));return;}
        var assignmentStatus=e.target.closest('[data-ats2-assignment-status]');if(assignmentStatus){if(!window.confirm('Disable this schedule override?'))return;var aid=assignmentStatus.getAttribute('data-ats2-assignment-status'),afd=new FormData();afd.append('status','inactive');postForm(endpoints.shiftAssignmentStatusBase+'/'+aid,afd).then(function(j){toast(j.message||'Override disabled.','success');reload('schedule');}).catch(function(err){toast(err.message,'error');});return;}
        var editPolicy=e.target.closest('[data-ats2-open-policy]');if(editPolicy){openPolicy(editPolicy.getAttribute('data-ats2-open-policy'),parseRecord(editPolicy.getAttribute('data-policy-record')));return;}
        var addPolicy=e.target.closest('[data-ats2-add-policy-override]');if(addPolicy){openPolicy(addPolicy.getAttribute('data-ats2-add-policy-override'),{},'branch');return;}
        var ruleStatus=e.target.closest('[data-ats2-rule-status]');if(ruleStatus){if(!window.confirm('Disable this policy override?'))return;var rid=ruleStatus.getAttribute('data-ats2-rule-status'),rfd=new FormData();rfd.append('status','inactive');postForm(endpoints.ruleStatusBase+'/'+rid,rfd).then(function(j){toast(j.message||'Override disabled.','success');reload('policies');}).catch(function(err){toast(err.message,'error');});return;}
        var addHoliday=e.target.closest('[data-ats2-open-holiday]');if(addHoliday){openHoliday({});return;}
        var editHoliday=e.target.closest('[data-ats2-edit-holiday]');if(editHoliday){openHoliday(parseRecord(editHoliday.getAttribute('data-record')));return;}
        var calendarStatus=e.target.closest('[data-ats2-calendar-status]');if(calendarStatus){if(!window.confirm('Deactivate this holiday?'))return;var cid=calendarStatus.getAttribute('data-ats2-calendar-status'),cfd=new FormData();cfd.append('status','inactive');postForm(endpoints.calendarStatusBase+'/'+cid,cfd).then(function(j){toast(j.message||'Holiday updated.','success');reload('calendar');}).catch(function(err){toast(err.message,'error');});return;}
    });


    // Holiday list filters operate on the rendered rows without touching holiday records.
    var holidayYear=root.querySelector('[data-ats2-holiday-year]'),holidayType=root.querySelector('[data-ats2-holiday-type]'),holidaySearch=root.querySelector('[data-ats2-holiday-search]');
    function filterHolidays(){
        var rows=Array.prototype.slice.call(root.querySelectorAll('[data-ats2-holiday-row]'));
        var year=holidayYear?holidayYear.value:'',type=holidayType?holidayType.value:'',search=holidaySearch?holidaySearch.value.trim().toLowerCase():'',shown=0;
        rows.forEach(function(row){var ok=(!year||row.dataset.year===year)&&(!type||row.dataset.type===type)&&(!search||(row.dataset.search||'').indexOf(search)!==-1);row.hidden=!ok;if(ok)shown++;});
        var count=root.querySelector('[data-ats2-holiday-count]'),empty=root.querySelector('[data-ats2-holiday-empty]');
        if(count)count.textContent='Showing '+shown+' of '+rows.length+' holidays';
        if(empty)empty.hidden=shown>0||rows.length===0;
    }
    [holidayYear,holidayType,holidaySearch].forEach(function(el){if(el)el.addEventListener(el===holidaySearch?'input':'change',filterHolidays);});
    var holidayClear=root.querySelector('[data-ats2-holiday-clear]');
    if(holidayClear)holidayClear.addEventListener('click',function(){if(holidayYear)holidayYear.value='';if(holidayType)holidayType.value='';if(holidaySearch)holidaySearch.value='';filterHolidays();});
    filterHolidays();

    // Preserve the requested top-level tab when initializing the policy editor.
    var initialTab='schedule',initialPolicy='attendance_policy';
    try{initialTab=sessionStorage.getItem('hrms_attendance_settings_tab')||initialTab;initialPolicy=sessionStorage.getItem('hrms_attendance_settings_policy')||initialPolicy;}catch(e){}
    if(['attendance_policy','leave_cl_policy','overtime_policy','requests'].indexOf(initialPolicy)<0)initialPolicy='overtime_policy';
    scheduleScope();holidayScope();
    choosePolicy(initialPolicy);setTab(initialTab);
    // Responsive register labels are sourced from the existing table headers.
    root.querySelectorAll('[data-ats2-schedule-view="shifts"] .ats2-table,[data-ats2-schedule-view="overrides"] .ats2-table,[data-ats2-panel="policies"] .ats2-table,.ats2-holidays-table').forEach(function(table){
        table.classList.add('ats2-compact-register');
        var headers=Array.prototype.map.call(table.querySelectorAll('thead th'),function(th){return th.textContent.trim();});
        table.querySelectorAll('tbody tr').forEach(function(row){Array.prototype.forEach.call(row.cells,function(cell,i){if(!cell.hasAttribute('colspan')&&headers[i])cell.setAttribute('data-ats2-cell-label',headers[i]);});});
    });
    function updateShiftSummary(){if(!companyShiftForm)return;var select=companyShiftForm.elements.shift_id,option=select.options[select.selectedIndex];['start','end'].forEach(function(key){var el=companyShiftForm.querySelector('[data-ats2-shift-summary="'+key+'"]');if(el)el.textContent=option&&option.getAttribute('data-'+key)||'—';});}
    if(companyShiftForm){companyShiftForm.elements.shift_id.addEventListener('change',updateShiftSummary);companyShiftForm.addEventListener('reset',function(){setTimeout(updateShiftSummary,0);});updateShiftSummary();}
    // Highlight the selected record without changing its existing edit/status actions.
    root.addEventListener('click',function(e){var edit=e.target.closest('[data-ats2-edit-holiday],[data-ats2-edit-shift],[data-ats2-edit-shift-override],[data-ats2-open-policy]');var row=edit&&edit.closest('tr');var add=e.target.closest('[data-ats2-open-holiday],[data-ats2-open-shift],[data-ats2-open-shift-override],[data-ats2-policy-choice],[data-ats2-add-active-override]');if(!row&&!add)return;var panel=(row||add).closest('[data-ats2-panel]');if(!panel)return;panel.querySelectorAll('.ats2-record-selected').forEach(function(r){r.classList.remove('ats2-record-selected');});if(row)row.classList.add('ats2-record-selected');});
    root.addEventListener('click',function(e){
        if(e.target.closest('button,a,input,select,textarea,label'))return;
        var row=e.target.closest('[data-ats2-schedule-view="shifts"] tbody tr, [data-ats2-holiday-row], [data-ats2-schedule-view="overrides"] tbody tr');
        var edit=row&&row.querySelector('[data-ats2-edit-shift],[data-ats2-edit-holiday],[data-ats2-edit-shift-override]');
        if(edit)edit.click();
    });
    root.addEventListener('click', function(event){
        var sync=event.target.closest('[data-ats2-sync-employees]');
        if(!sync)return;
        var url=root.getAttribute('data-employee-sync-url')||'';
        var message=root.querySelector('[data-ats2-sync-employees-message]');
        if(!url||sync.disabled)return;
        sync.disabled=true;
        if(message){message.textContent='Syncing active employees…';}
        var headers={'X-Requested-With':'XMLHttpRequest','Accept':'application/json'};
        var hash=root.getAttribute('data-csrf-hash')||'';
        if(hash)headers['X-CSRF-TOKEN']=hash;
        fetch(appendAuth(url),{method:'POST',credentials:'same-origin',headers:headers}).then(function(response){
            return response.text().then(function(text){
                var json=null;
                try{json=text?JSON.parse(text):{};}catch(e){json=null;}
                if(!json||json.success!==true)throw new Error((json&&json.message)||('Sync was not completed (HTTP '+response.status+').'));
                return json;
            });
        }).then(function(json){
            var data=json.data||{};
            var text=(json.message)||('Sync complete: '+(data.registered||0)+' registered, '+(data.synced||0)+' updated.');
            if(message)message.textContent=text;
            if(window.HRMS_ADMIN&&typeof window.HRMS_ADMIN.showToast==='function')window.HRMS_ADMIN.showToast(text,'success');
        }).catch(function(error){
            var text=error&&error.message?error.message:'Unable to sync employees.';
            if(message)message.textContent=text;
            if(window.HRMS_ADMIN&&typeof window.HRMS_ADMIN.showToast==='function')window.HRMS_ADMIN.showToast(text,'error');
        }).then(function(){sync.disabled=false;});
    });
    if(window.lucide)window.lucide.createIcons();
})();
</script>
