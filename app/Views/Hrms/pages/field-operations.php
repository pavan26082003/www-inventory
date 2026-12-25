<?php
/** HRMS Field Operations partial — tracking integration foundation. PHP 7.4 compatible. */
if (!function_exists('hrms_field_e')) {
    function hrms_field_e($value) {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('hrms_field_date')) {
    function hrms_field_date($value) {
        $ts = strtotime((string) $value);
        return $ts ? date('M d, Y', $ts) : 'Not set';
    }
}
if (!function_exists('hrms_field_badge_class')) {
    function hrms_field_badge_class($status) {
        $status = strtolower(trim((string) $status));
        if (in_array($status, array('approved', 'completed', 'active', 'present', 'ready', 'live', 'reached'), true)) return 'success';
        if (in_array($status, array('tracking_active', 'submitted', 'manager_review', 'weak_signal', 'work_completed'), true)) return 'warning';
        if (in_array($status, array('rejected', 'cancelled', 'failed', 'unreachable', 'exception'), true)) return 'danger';
        if (in_array($status, array('assigned', 'accepted', 'draft'), true)) return 'info';
        return 'neutral';
    }
}
if (!function_exists('hrms_field_work_status_group')) {
    function hrms_field_work_status_group($status) {
        $status = strtolower(trim((string) $status));
        if (in_array($status, array('submitted', 'manager_review'), true)) return 'review';
        if (in_array($status, array('approved', 'completed'), true)) return 'completed';
        if (in_array($status, array('tracking_active', 'reached', 'work_completed'), true)) return 'active';
        return 'upcoming';
    }
}
if (!function_exists('hrms_field_work_status_label')) {
    function hrms_field_work_status_label($status) {
        $status = strtolower(trim((string) $status));
        $labels = array(
            'draft' => 'Draft',
            'assigned' => 'Assigned',
            'accepted' => 'Accepted',
            'tracking_active' => 'Travelling',
            'reached' => 'Checked In',
            'work_completed' => 'In Progress',
            'submitted' => 'Submitted',
            'manager_review' => 'Awaiting Review',
            'approved' => 'Completed',
            'completed' => 'Completed',
            'rejected' => 'Rejected',
            'cancelled' => 'Cancelled',
        );
        return isset($labels[$status]) ? $labels[$status] : ucwords(str_replace('_', ' ', $status));
    }
}
if (!function_exists('hrms_field_work_initials')) {
    function hrms_field_work_initials($name) {
        $name = trim(preg_replace('/\s+/', ' ', (string) $name));
        if ($name === '') return '?';
        $parts = explode(' ', $name);
        $first = isset($parts[0][0]) ? strtoupper($parts[0][0]) : '';
        $last = count($parts) > 1 && isset($parts[count($parts) - 1][0]) ? strtoupper($parts[count($parts) - 1][0]) : '';
        $initials = $first . $last;
        return $initials !== '' ? $initials : substr(strtoupper($name), 0, 2);
    }
}
if (!function_exists('hrms_field_work_priority_label')) {
    function hrms_field_work_priority_label($priority) {
        $priority = strtolower(trim((string) $priority));
        if ($priority === '') return '';
        if ($priority === 'normal') return 'Medium';
        return ucfirst($priority);
    }
}
if (!function_exists('hrms_field_mywork_display_status')) {
    function hrms_field_mywork_display_status(array $assignment, array $tracking = array()) {
        $status = (string) ($assignment['status'] ?? 'assigned');
        $proofCount = (int) ($assignment['proof_count'] ?? 0);
        $proofRequired = (int) ($assignment['proof_required'] ?? 0) === 1;
        $live = (string) ($tracking['live_status'] ?? '');
        $isActive = $status === 'tracking_active' || in_array($live, array('live', 'active', 'weak_signal', 'waiting', 'paused'), true);

        if (in_array($status, array('manager_review', 'submitted'), true)) {
            return array('label' => 'Manager Review', 'class' => 'warning');
        }
        if (in_array($status, array('approved', 'completed'), true)) {
            return array('label' => 'Completed', 'class' => 'success');
        }
        if (in_array($status, array('rejected', 'cancelled'), true)) {
            return array('label' => ucfirst($status), 'class' => 'danger');
        }
        if ($isActive && $proofRequired && $proofCount === 0) {
            return array('label' => 'Proof Needed', 'class' => 'warning');
        }
        if ($isActive) {
            return array('label' => 'On Field Work', 'class' => 'success');
        }
        if (in_array($status, array('reached', 'work_completed'), true)) {
            return array('label' => 'Continue Tomorrow', 'class' => 'info');
        }
        if ($status === 'accepted') {
            return array('label' => 'Assigned', 'class' => 'info');
        }
        if ($status === 'assigned') {
            return array('label' => 'Not Started', 'class' => 'neutral');
        }
        return array('label' => ucwords(str_replace('_', ' ', $status)), 'class' => hrms_field_badge_class($status));
    }
}
if (!function_exists('hrms_field_mywork_multiday_summary')) {
    function hrms_field_mywork_multiday_summary(array $assignment) {
        if (empty($assignment['multi_day_enabled'])) {
            return '';
        }
        $start = (string) ($assignment['assignment_start_date'] ?? ($assignment['assignment_date'] ?? ''));
        $end = (string) ($assignment['assignment_end_date'] ?? $start);
        $dayRecords = is_array($assignment['day_records'] ?? null) ? $assignment['day_records'] : array();
        $totalDays = 1;
        if ($start !== '' && $end !== '' && $end >= $start) {
            $totalDays = max(1, (int) floor((strtotime($end) - strtotime($start)) / 86400) + 1);
        }
        $today = date('Y-m-d');
        $currentDay = 1;
        if ($start !== '' && $today >= $start) {
            $currentDay = min($totalDays, max(1, (int) floor((strtotime($today) - strtotime($start)) / 86400) + 1));
        }
        $parts = array();
        if ($totalDays > 1) {
            $parts[] = $totalDays . '-day visit';
            $parts[] = 'Day ' . $currentDay . ' of ' . $totalDays;
        }
        if (count($dayRecords) > 0) {
            $parts[] = count($dayRecords) . ' day record' . (count($dayRecords) === 1 ? '' : 's');
        }
        return implode(' · ', $parts);
    }
}
if (!function_exists('hrms_field_mywork_summary_stats')) {
    function hrms_field_mywork_summary_stats(array $assignments) {
        $stats = array('open' => 0, 'active' => 0, 'pending_proof' => 0);
        foreach ($assignments as $assignment) {
            if (!is_array($assignment)) {
                continue;
            }
            $status = (string) ($assignment['status'] ?? '');
            if (!in_array($status, array('approved', 'completed', 'rejected', 'cancelled'), true)) {
                $stats['open']++;
            }
            $tracking = is_array($assignment['tracking'] ?? null) ? $assignment['tracking'] : array();
            $live = (string) ($tracking['live_status'] ?? '');
            $isActive = $status === 'tracking_active' || in_array($live, array('live', 'active', 'weak_signal', 'waiting', 'paused'), true);
            if ($isActive) {
                $stats['active']++;
            }
            $proofRequired = (int) ($assignment['proof_required'] ?? 0) === 1;
            $proofCount = (int) ($assignment['proof_count'] ?? 0);
            if ($proofRequired && $proofCount === 0 && ($isActive || in_array($status, array('assigned', 'accepted', 'tracking_active'), true))) {
                $stats['pending_proof']++;
            }
        }
        return $stats;
    }
}

$stats = is_array($stats ?? null) ? $stats : array();
$workTypes = is_array($work_types ?? null) ? $work_types : array();
$assignments = is_array($assignments ?? null) ? $assignments : array();
$myAssignments = is_array($my_assignments ?? null) ? $my_assignments : array();
$historyAssignments = is_array($history_assignments ?? null) ? $history_assignments : array();
$myHistoryAssignments = is_array($my_history_assignments ?? null) ? $my_history_assignments : array();
$archivedAssignments = is_array($archived_assignments ?? null) ? $archived_assignments : array();
$reviewQueue = is_array($review_queue ?? null) ? $review_queue : array();
$fieldAccess = is_array($field_operations_access ?? null) ? $field_operations_access : array();
$canManageFieldOps = !empty($fieldAccess['can_manage']);
$canCreateAssignments = !empty($fieldAccess['can_create_assignments']);
$canConfigureProfiles = !empty($fieldAccess['can_configure_profiles']);
$canReviewFieldOps = !empty($fieldAccess['can_review']);
$isFieldAgent = !empty($fieldAccess['is_field_agent']) || !empty($fieldAccess['has_assigned_work']);
$showFieldTeamTab = $canManageFieldOps || !empty($fieldAccess['has_managed_work']);
$showTravelBudgetTab = $canManageFieldOps || !empty($fieldAccess['has_managed_work']);
$defaultFieldOpsTab = (string) ($fieldAccess['default_tab'] ?? 'assignments');
if (!in_array($defaultFieldOpsTab, array('assignments', 'live', 'mywork', 'fieldteam', 'configs', 'travelbudget', 'worktypes', 'history', 'review'), true)) { $defaultFieldOpsTab = 'assignments'; }
// Agent and manager are independent roles. Someone who is both (a field agent who also
// manages a team or has been given manager access) keeps the manager workspaces and their
// own work under My Field Work; "agent only" applies only when they manage nothing.
$hasFieldManagerRole = $canManageFieldOps || $canCreateAssignments || $canConfigureProfiles
    || !empty($fieldAccess['has_managed_work']) || !empty($fieldAccess['is_manager']);
$isFieldAgentOnly = $isFieldAgent && !$hasFieldManagerRole;
$canReassignWork = !empty($fieldAccess['can_reassign']);
$currentHrmsUserId = (int) ($hrms_user_id ?? ($hrms_context['hrms_user_id'] ?? 0));
if (!function_exists('hrms_field_can_reassign_row')) {
    function hrms_field_can_reassign_row(array $row, bool $allowed, bool $isAdmin, int $currentUserId): bool {
        if (!$allowed) return false;
        if (!in_array((string) ($row['status'] ?? ''), array('draft', 'assigned', 'accepted'), true)) return false;
        if (!empty($row['tracking_session_id']) || !empty($row['archived_at']) || !empty($row['check_in_at']) || (int) ($row['proof_count'] ?? 0) > 0) return false;
        if (!$isAdmin && $currentUserId > 0 && (int) ($row['employee_user_id'] ?? 0) === $currentUserId) return false;
        return true;
    }
}$showAssignmentsTab = !$isFieldAgentOnly;
if (!$showAssignmentsTab && $defaultFieldOpsTab === 'assignments') { $defaultFieldOpsTab = 'mywork'; }
$fieldOperationsPageMode = strtolower(trim((string) ($field_operations_page_mode ?? 'overview')));
$fieldOperationsModeTabs = array(
    'overview' => 'overview',
    'fieldwork' => 'fieldwork',
    'workdetail' => 'workdetail',
    'newassignment' => 'newassignment',
    'live' => 'overview',
    'travelbudget' => 'travelbudget',
    'configs' => 'configs',
    'review' => 'review',
    'history' => 'history',
    'mywork' => 'mywork',
);
if (!isset($fieldOperationsModeTabs[$fieldOperationsPageMode])) { $fieldOperationsPageMode = 'overview'; }
$defaultFieldOpsTab = $fieldOperationsModeTabs[$fieldOperationsPageMode];
$fieldOperationsHeadings = array(
    'overview' => array('Operational Overview', 'See today\'s field work, exceptions, live status, and reimbursement activity at a glance.'),
    'fieldwork' => array('Field Work', 'Manage assignments, employees, schedules and field progress.'),
    'workdetail' => array('Field Work', 'Review the assignment, evidence, tracking, and attendance.'),
    'newassignment' => array('New Assignment', 'Create a field assignment using the existing Field Operations workflow.'),
    'live' => array('Live Tracking', 'Authorized live locations and field-work tracking activity.'),
    'travelbudget' => array('Expense Claims', 'Review employee expenses and attached bills. No finance or settlement workflow is used here.'),
    'configs' => array('Field Operations Settings', 'Configure field-agent rules, work types, tracking, proof, and review defaults.'),
    'review' => array('Field Work Reviews', 'Review submitted field work and its supporting evidence.'),
    'history' => array('Field Work Records', 'Find completed work, route evidence, and proof history.'),
    'mywork' => array('My Field Work', 'Start, complete, and evidence only the field work assigned to you.'),
);
$fieldOperationsHeading = $fieldOperationsHeadings[$fieldOperationsPageMode];
$fieldProfiles = is_array($field_profiles ?? null) ? $field_profiles : array();
$lookups = is_array($lookups ?? null) ? $lookups : array();
$endpoints = is_array($field_operations_endpoints ?? null) ? $field_operations_endpoints : array();
$context = is_array($hrms_context ?? null) ? $hrms_context : array();
$employees = is_array($lookups['employees'] ?? null) ? $lookups['employees'] : array();
$fieldEmployees = is_array($lookups['field_employees'] ?? null) ? $lookups['field_employees'] : array();
$managers = is_array($lookups['managers'] ?? null) ? $lookups['managers'] : array();
$branches = is_array($lookups['branches'] ?? null) ? $lookups['branches'] : array();
$departments = is_array($lookups['departments'] ?? null) ? $lookups['departments'] : array();
$activeFilters = is_array($filters ?? null) ? $filters : array();
$overviewSelectedDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($activeFilters['date'] ?? '')) ? (string) $activeFilters['date'] : date('Y-m-d');
$fieldWorkActiveItems = $isFieldAgentOnly ? $myAssignments : $assignments;
$fieldWorkHistoryItems = $isFieldAgentOnly ? $myHistoryAssignments : $historyAssignments;
$fieldWorkItems = array();
$fieldWorkItemIds = array();
foreach (array_merge($fieldWorkActiveItems, $fieldWorkHistoryItems) as $fieldWorkItem) {
    if (!is_array($fieldWorkItem)) {
        continue;
    }
    $fieldWorkItemId = (int) ($fieldWorkItem['id'] ?? 0);
    if ($fieldWorkItemId <= 0 || isset($fieldWorkItemIds[$fieldWorkItemId])) {
        continue;
    }
    $fieldWorkItemIds[$fieldWorkItemId] = true;
    $fieldWorkItems[] = $fieldWorkItem;
}

$fieldWorkKpis = array(
    'total' => count($fieldWorkItems),
    'active' => 0,
    'review' => 0,
    'completed' => 0,
    'upcoming' => 0,
    'closed' => 0,
    'open' => 0,
);
foreach ($fieldWorkItems as $fieldWorkKpiRow) {
    if (!is_array($fieldWorkKpiRow)) {
        continue;
    }
    $fieldWorkKpiStatus = strtolower(trim((string) ($fieldWorkKpiRow['status'] ?? 'assigned')));
    $fieldWorkKpiGroup = in_array($fieldWorkKpiStatus, array('cancelled', 'rejected'), true) ? 'closed' : hrms_field_work_status_group($fieldWorkKpiStatus);
    if (isset($fieldWorkKpis[$fieldWorkKpiGroup])) {
        $fieldWorkKpis[$fieldWorkKpiGroup]++;
    }
    if ($fieldWorkKpiGroup === 'active' || $fieldWorkKpiGroup === 'upcoming' || $fieldWorkKpiGroup === 'review') {
        $fieldWorkKpis['open']++;
    }
}

/*
 * Overview is deliberately composed from the same scoped assignment payload
 * used by Field Work. Do not turn these into a second operational data source:
 * assignment state, review state, proof state, and tracking freshness remain
 * authoritative in the existing models and tracking API.
 */
$overviewAttention = array();
$overviewAttentionSeen = array();
$overviewActivity = array();
$overviewToday = date('Y-m-d');
foreach ($assignments as $overviewAssignment) {
    if (!is_array($overviewAssignment)) {
        continue;
    }
    $overviewAssignmentId = (int) ($overviewAssignment['id'] ?? 0);
    $overviewStatus = (string) ($overviewAssignment['status'] ?? 'assigned');
    $overviewTracking = is_array($overviewAssignment['tracking'] ?? null) ? $overviewAssignment['tracking'] : array();
    $overviewLiveStatus = (string) ($overviewTracking['live_status'] ?? '');
    $overviewTitle = (string) ($overviewAssignment['title'] ?? ($overviewAssignment['assignment_no'] ?? 'Field work'));
    $overviewPerson = (string) ($overviewAssignment['employee_name'] ?? 'Unassigned employee');
    $overviewSite = (string) (($overviewAssignment['site_name'] ?? '') ?: ($overviewAssignment['destination_address'] ?? 'Destination not set'));
    $overviewUpdated = (string) (($overviewTracking['last_seen_at'] ?? '') ?: ($overviewAssignment['updated_at'] ?? '') ?: ($overviewAssignment['created_at'] ?? '') ?: ($overviewAssignment['assignment_date'] ?? ''));

    $overviewIssue = '';
    $overviewIssueClass = 'warning';
    if (in_array($overviewStatus, array('submitted', 'manager_review'), true)) {
        $overviewIssue = 'Review required';
    } elseif ((int) ($overviewAssignment['proof_required'] ?? 0) === 1 && (int) ($overviewAssignment['proof_count'] ?? 0) === 0 && in_array($overviewStatus, array('assigned', 'accepted', 'tracking_active', 'reached', 'work_completed'), true)) {
        $overviewIssue = 'Missing proof';
    } elseif (in_array($overviewLiveStatus, array('weak_signal', 'unreachable'), true)) {
        $overviewIssue = $overviewLiveStatus === 'weak_signal' ? 'Tracking signal needs attention' : 'Tracking gap detected';
        $overviewIssueClass = $overviewLiveStatus === 'unreachable' ? 'danger' : 'warning';
    }
    if ($overviewIssue !== '' && $overviewAssignmentId > 0 && !isset($overviewAttentionSeen[$overviewAssignmentId])) {
        $overviewAttentionSeen[$overviewAssignmentId] = true;
        $overviewAttention[] = array(
            'id' => $overviewAssignmentId,
            'title' => $overviewTitle,
            'person' => $overviewPerson,
            'site' => $overviewSite,
            'issue' => $overviewIssue,
            'class' => $overviewIssueClass,
            'at' => $overviewUpdated,
        );
    }

    $overviewActivityAt = $overviewUpdated;
    if ($overviewActivityAt !== '' && (($overviewAssignment['assignment_date'] ?? '') === $overviewToday || in_array($overviewStatus, array('tracking_active', 'submitted', 'manager_review'), true))) {
        $overviewEvent = 'Assignment updated';
        if ($overviewStatus === 'tracking_active') {
            $overviewEvent = 'Tracking active';
        } elseif (in_array($overviewStatus, array('submitted', 'manager_review'), true)) {
            $overviewEvent = 'Submitted for review';
        } elseif (in_array($overviewStatus, array('approved', 'completed'), true)) {
            $overviewEvent = 'Work completed';
        } elseif ($overviewStatus === 'assigned') {
            $overviewEvent = 'Field work scheduled';
        }
        $overviewActivity[] = array(
            'id' => $overviewAssignmentId,
            'title' => $overviewTitle,
            'person' => $overviewPerson,
            'event' => $overviewEvent,
            'at' => $overviewActivityAt,
            'status' => $overviewStatus,
        );
    }
}
foreach ($reviewQueue as $overviewReview) {
    if (!is_array($overviewReview)) {
        continue;
    }
    $overviewReviewId = (int) ($overviewReview['id'] ?? 0);
    if ($overviewReviewId <= 0 || isset($overviewAttentionSeen[$overviewReviewId])) {
        continue;
    }
    $overviewAttentionSeen[$overviewReviewId] = true;
    $overviewAttention[] = array(
        'id' => $overviewReviewId,
        'title' => (string) ($overviewReview['title'] ?? ($overviewReview['assignment_no'] ?? 'Field work')),
        'person' => (string) ($overviewReview['employee_name'] ?? 'Employee'),
        'site' => (string) (($overviewReview['site_name'] ?? '') ?: ($overviewReview['destination_address'] ?? 'Destination not set')),
        'issue' => 'Review required',
        'class' => 'warning',
        'at' => (string) (($overviewReview['updated_at'] ?? '') ?: ($overviewReview['assignment_date'] ?? '')),
    );
}
usort($overviewAttention, function ($left, $right) { return strcmp((string) ($right['at'] ?? ''), (string) ($left['at'] ?? '')); });
usort($overviewActivity, function ($left, $right) { return strcmp((string) ($right['at'] ?? ''), (string) ($left['at'] ?? '')); });
$overviewAttention = array_slice($overviewAttention, 0, 5);
$overviewActivity = array_slice($overviewActivity, 0, 6);

$config = array(
    'endpoints' => $endpoints,
    'csrf' => array(
        'tokenName' => function_exists('csrf_token') ? csrf_token() : '',
        'hash' => function_exists('csrf_hash') ? csrf_hash() : '',
        'headerName' => function_exists('csrf_header') ? csrf_header() : 'X-CSRF-TOKEN',
        'cookieName' => function_exists('csrf_cookie') ? csrf_cookie() : 'rise_csrf_cookie',
    ),
    'context' => array(
        'brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($brand_id ?? ($context['brand_id'] ?? '')),
        'branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($branch_id ?? ($context['branch_id'] ?? '')),
        'main_user_id' => (int) ($external_user_id ?? ($context['external_user_id'] ?? 0)),
        'hrms_user_id' => (int) ($hrms_user_id ?? ($context['hrms_user_id'] ?? 0)),
        'display_name' => (string) ($appusername ?? ($context['display_name'] ?? 'HRMS User')),
        'email' => (string) ($context['email'] ?? ''),
    ),
    'workTypes' => $workTypes,
    'assignments' => $assignments,
    'myAssignments' => $myAssignments,
    'historyAssignments' => $historyAssignments,
    'myHistoryAssignments' => $myHistoryAssignments,
    'archivedAssignments' => $archivedAssignments,
    'fieldWorkItems' => $fieldWorkItems,
    'profiles' => $fieldProfiles,
    'travelPolicies' => is_array($travel_policies ?? null) ? $travel_policies : array(),
    'access' => $fieldAccess,
    'defaultTab' => $defaultFieldOpsTab,
    'pageMode' => $fieldOperationsPageMode,
);
$configJson = json_encode($config, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
?>
<section class="erp-page fieldops-page" data-field-ops-page data-fieldops-page-mode="<?= hrms_field_e($fieldOperationsPageMode); ?>" data-field-ops-config='<?= $configJson; ?>'>
<style>
.fieldops-page {
    --fo-font: "Outfit", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    --fo-card: var(--ems-surface);
    --fo-soft: var(--ems-surface-soft);
    --fo-control: var(--ems-control-bg);
    --fo-control-hover: var(--ems-control-hover-bg);
    --fo-text: var(--ems-text);
    --fo-deep: var(--ems-text-deep);
    --fo-muted: var(--ems-muted);
    --fo-border: var(--ems-border);
    --fo-border-light: var(--ems-border-light);
    --fo-border-card: var(--ems-border-card);
    --fo-border-control: var(--ems-border-control);
    --fo-border-control-hover: var(--ems-border-control-hover);
    --fo-primary: var(--ems-primary);
    --fo-primary-soft: var(--ems-primary-soft);
    --fo-primary-gradient: var(--ems-primary-gradient);
    --fo-green: var(--ems-green);
    --fo-green-soft: var(--ems-green-soft);
    --fo-red: var(--ems-red);
    --fo-red-soft: var(--ems-red-soft);
    --fo-orange: var(--ems-orange);
    --fo-orange-soft: var(--ems-orange-soft);
    --fo-blue: var(--ems-blue);
    --fo-blue-soft: var(--ems-blue-soft);
    --fo-purple: var(--ems-purple);
    --fo-purple-soft: var(--ems-purple-soft);
    --fo-cyan: var(--ems-cyan);
    --fo-cyan-soft: var(--ems-cyan-soft);
    --fo-slate-soft: var(--ems-slate-soft);
    --fo-shadow: var(--ems-shadow-card);
    --fo-shadow-hover: var(--ems-shadow-card-hover);
    --fo-focus: var(--ems-shadow-focus);
    --fo-chip-radius: 5px;
    --fo-control-radius: 6px;
    --fo-card-radius: 8px;
    width: 100%;
    max-width: 1440px;
    margin: 0 auto;
    display: grid;
    gap: 0.875rem;
    color: var(--fo-text);
    font-family: var(--fo-font);
    overflow-x: hidden;
}
.fieldops-page,
.fieldops-page * { box-sizing: border-box; min-width: 0; }
.fieldops-map-agent-marker {
    width: 16px;
    height: 16px;
    border: 2px solid var(--fo-card);
    border-radius: 50%;
    background: var(--fieldops-marker, var(--fo-muted));
    box-shadow: var(--fo-shadow);
}
.fieldops-map-popup { min-width: 160px; font-family: var(--fo-font); font-size: 13px; color: var(--fo-text); }
.fieldops-map-popup strong { color: var(--fo-deep); }
.fieldops-map-popup small { display: block; margin-top: 2px; color: var(--fo-muted); }
.fieldops-map-popup-status {
    display: inline-flex;
    margin-top: 5px;
    padding: 2px 6px;
    border-radius: var(--fo-chip-radius);
    color: var(--fo-card);
    background: var(--fieldops-marker, var(--fo-muted));
    font-size: 11px;
    font-weight: 600;
}
.fieldops-map-popup .fieldops-map-assign-btn { margin-top: 7px; }
.fieldops-page i[data-lucide],
.fieldops-page svg { width: 1rem; height: 1rem; stroke-width: 2.1; flex: 0 0 auto; }

/* Leaflet fix: do not let HRMS icon SVG rules shrink Leaflet overlay SVGs.
   The route polyline/circle layers are SVG inside .leaflet-overlay-pane. */
.fieldops-page .leaflet-container svg,
.fieldops-page .leaflet-overlay-pane svg,
.fieldops-page .leaflet-marker-pane svg {
    width: auto !important;
    height: auto !important;
    max-width: none !important;
    max-height: none !important;
    flex: initial !important;
}
.fieldops-page .leaflet-overlay-pane path,
.fieldops-page .leaflet-interactive {
    vector-effect: none;
}

.fieldops-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
    padding: 1.125rem 1.25rem;
    border: 1px solid var(--fo-border-card);
    border-radius: var(--fo-card-radius);
    background: var(--fo-card);
    box-shadow: var(--fo-shadow);
}
.fieldops-head-main {
    min-width: 0;
    display: grid;
    grid-template-columns: auto minmax(0, 1fr);
    align-items: start;
    gap: 0.75rem;
}
.fieldops-hero-icon,
.fieldops-stat-icon,
.fieldops-rule-icon,
.fieldops-mini-icon,
.fieldops-detail-icon {
    display: grid;
    place-items: center;
    flex: 0 0 auto;
    border-radius: var(--fo-control-radius);
}
.fieldops-hero-icon { width: 2.5rem; height: 2.5rem; color: var(--fo-blue); background: var(--fo-blue-soft); }
.fieldops-hero-text { min-width: 0; display: grid; gap: 0.35rem; }
.fieldops-eyebrow { margin: 0; color: var(--fo-muted); font-size: 0.6875rem; font-weight: 600; letter-spacing: 0.06em; text-transform: uppercase; }
.fieldops-head h2 { margin: 0; color: var(--fo-deep); font-size: clamp(1.25rem, 2vw, 1.5rem); font-weight: 600; letter-spacing: -0.02em; line-height: 1.2; }
.fieldops-head p { margin: 0; color: var(--fo-muted); font-size: 0.8125rem; line-height: 1.55; max-width: 54rem; font-weight: 500; }
.fieldops-actions { display: flex; gap: 0.5rem; align-items: center; justify-content: flex-end; flex-wrap: wrap; }
.fieldops-btn {
    min-height: 2.5rem;
    border: 1px solid var(--fo-border-control);
    border-radius: var(--fo-control-radius);
    background: var(--fo-card);
    color: var(--fo-deep);
    padding: 0 0.875rem;
    font: inherit;
    font-size: 0.8125rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    cursor: pointer;
    text-decoration: none;
    white-space: nowrap;
    transition: background 0.15s ease, border-color 0.15s ease, transform 0.15s ease;
}
.fieldops-btn:hover { background: var(--fo-control-hover); border-color: var(--fo-border-control-hover); }
.fieldops-btn.primary { background: var(--fo-primary-gradient); color: var(--ems-surface); border-color: transparent; box-shadow: var(--ems-shadow-pro); }
.fieldops-btn.danger { color: var(--fo-red); }
.fieldops-btn:disabled { cursor: not-allowed; opacity: 0.58; }
.fieldops-stats { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 0.75rem; }
.fieldops-stat {
    min-width: 0;
    min-height: 5.4rem;
    padding: 0.875rem 0.95rem;
    border: 1px solid var(--fo-border-card);
    border-radius: var(--fo-card-radius);
    background: var(--fo-card);
    box-shadow: var(--fo-shadow);
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 0.75rem;
    align-items: start;
}
.fieldops-stat span { color: var(--fo-muted); font-size: 0.6875rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; }
.fieldops-stat strong { display: block; margin-top: 0.35rem; color: var(--fo-deep); font-size: 1.45rem; font-weight: 600; letter-spacing: -0.03em; line-height: 1; }
.fieldops-stat small { display: block; margin-top: 0.35rem; color: var(--fo-muted); font-size: 0.75rem; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.fieldops-stat-icon { width: 2.25rem; height: 2.25rem; }
.fieldops-stat-icon.blue { color: var(--fo-blue); background: var(--fo-blue-soft); }
.fieldops-stat-icon.green { color: var(--fo-green); background: var(--fo-green-soft); }
.fieldops-stat-icon.orange { color: var(--fo-orange); background: var(--fo-orange-soft); }
.fieldops-stat-icon.purple { color: var(--fo-purple); background: var(--fo-purple-soft); }
.fieldops-stat-icon.cyan { color: var(--fo-cyan); background: var(--fo-cyan-soft); }
.fieldops-rule-card { padding: 0.875rem; display: grid; gap: 0.75rem; border: 1px solid var(--fo-border-card); border-radius: var(--fo-card-radius); background: var(--fo-card); box-shadow: var(--fo-shadow); }
.fieldops-rule-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap; }
.fieldops-rule-head h3,
.fieldops-card-head h3 { margin: 0; color: var(--fo-deep); font-size: 0.875rem; font-weight: 600; display: inline-flex; align-items: center; gap: 0.5rem; }
.fieldops-rule-head p,
.fieldops-card-head p { margin: 0.25rem 0 0; color: var(--fo-muted); font-size: 0.75rem; font-weight: 500; line-height: 1.5; }
.fieldops-rule-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.625rem; }
.fieldops-rule-box { min-width: 0; border: 1px solid var(--fo-border-card); border-radius: var(--fo-card-radius); background: var(--fo-soft); padding: 0.75rem; display: flex; gap: 0.625rem; align-items: flex-start; }
.fieldops-rule-icon { width: 2.1rem; height: 2.1rem; color: var(--fo-blue); background: var(--fo-blue-soft); }
.fieldops-rule-icon.green { color: var(--fo-green); background: var(--fo-green-soft); }
.fieldops-rule-icon.orange { color: var(--fo-orange); background: var(--fo-orange-soft); }
.fieldops-rule-box strong { display: block; color: var(--fo-deep); font-size: 0.8125rem; font-weight: 600; }
.fieldops-rule-box p { margin: 0.15rem 0 0; color: var(--fo-muted); font-size: 0.72rem; font-weight: 500; line-height: 1.45; }
.fieldops-toolbar { display: grid; grid-template-columns: minmax(220px, 1.3fr) minmax(160px, 0.7fr) minmax(170px, 0.8fr) auto; gap: 0.625rem; align-items: end; padding: 0.875rem; border: 1px solid var(--fo-border-card); border-radius: var(--fo-card-radius); background: var(--fo-card); box-shadow: var(--fo-shadow); }
.fieldops-tabs { display: flex; gap: 0.25rem; flex-wrap: wrap; padding: 0.25rem; border: 1px solid var(--fo-border-card); border-radius: var(--fo-control-radius); background: var(--fo-soft); }
.fieldops-tab { height: 2rem; border: 0; border-radius: 6px; background: transparent; color: var(--fo-muted); padding: 0 0.75rem; font: inherit; font-size: 0.8125rem; font-weight: 600; cursor: pointer; white-space: nowrap; line-height: 2rem; display: inline-flex; align-items: center; justify-content: center; }
.fieldops-primary-nav .fieldops-tab { text-decoration: none; }
.fieldops-overview-actions { margin-top: 0.75rem; }
.fieldops-tab:hover { color: var(--fo-deep); }
.fieldops-tab:focus-visible { outline: 2px solid var(--fo-accent, #3b82f6); outline-offset: 1px; }

/* Operational Overview: a standalone, dense control surface. */
.fo-overview { display: grid; gap: 0.875rem; min-width: 0; }
.fo-overview-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 1rem; min-width: 0; padding: 0.25rem 0; }
.fo-overview-heading { min-width: 0; display: grid; gap: 0.25rem; }
.fo-overview-crumb { margin: 0; color: var(--fo-primary); font-size: 0.6875rem; font-weight: 600; letter-spacing: 0.055em; text-transform: uppercase; }
.fo-overview-heading h2 { margin: 0; color: var(--fo-deep); font-size: clamp(1.25rem, 2vw, 1.55rem); line-height: 1.18; font-weight: 600; letter-spacing: -0.025em; }
.fo-overview-heading p { margin: 0; color: var(--fo-muted); font-size: 0.8125rem; line-height: 1.45; }
.fo-overview-head-actions { display: flex; align-items: end; justify-content: flex-end; gap: 0.5rem; flex-wrap: wrap; }
.fo-overview-date { display: grid; gap: 0.25rem; min-width: 8.4rem; }
.fo-overview-date span { color: var(--fo-muted); font-size: 0.675rem; font-weight: 600; letter-spacing: 0.035em; text-transform: uppercase; }
.fo-overview-date input { width: 100%; height: 2.25rem; border: 1px solid var(--fo-border-control); border-radius: var(--fo-control-radius); background: var(--fo-control); color: var(--fo-text); font: inherit; font-size: 0.78rem; font-weight: 500; padding: 0 0.55rem; }
.fo-overview-kpis { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 0.625rem; }
.fo-overview-kpi { min-width: 0; min-height: 5.35rem; display: flex; align-items: flex-start; justify-content: space-between; gap: 0.6rem; padding: 0.75rem; border: 1px solid var(--fo-border-card); border-radius: var(--fo-card-radius); background: var(--fo-card); box-shadow: var(--fo-shadow); }
.fo-overview-kpi-copy { min-width: 0; display: grid; gap: 0.15rem; }
.fo-overview-kpi-copy span { color: var(--fo-muted); font-size: 0.7rem; font-weight: 600; line-height: 1.2; }
.fo-overview-kpi-copy strong { color: var(--fo-deep); font-size: 1.35rem; font-weight: 600; line-height: 1.15; }
.fo-overview-kpi-copy small { color: var(--fo-muted); font-size: 0.665rem; line-height: 1.25; }
.fo-overview-kpi-icon { width: 2rem; height: 2rem; flex: 0 0 auto; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--fo-control-radius); background: var(--fo-primary-soft); color: var(--fo-primary); }
.fo-overview-kpi-icon i { width: 1rem; height: 1rem; }
.fo-overview-primary-grid { display: grid; grid-template-columns: minmax(0, 1.68fr) minmax(19rem, 0.92fr); gap: 0.875rem; align-items: stretch; }
.fo-overview-secondary-grid { display: grid; grid-template-columns: minmax(0, 1.08fr) minmax(18rem, 0.92fr); gap: 0.875rem; align-items: stretch; }
.fo-overview-card { min-width: 0; border: 1px solid var(--fo-border-card); border-radius: var(--fo-card-radius); background: var(--fo-card); box-shadow: var(--fo-shadow); overflow: hidden; }
.fo-overview-card-head { min-height: 3.9rem; display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; padding: 0.75rem 0.875rem; border-bottom: 1px solid var(--fo-border-light); }
.fo-overview-card-head > div { min-width: 0; }
.fo-overview-card-head h3 { margin: 0; color: var(--fo-deep); font-size: 0.9rem; font-weight: 600; line-height: 1.25; }
.fo-overview-card-head p { margin: 0.15rem 0 0; color: var(--fo-muted); font-size: 0.72rem; line-height: 1.35; }
.fo-overview-text-link { border: 0; background: transparent; color: var(--fo-primary); cursor: pointer; font: inherit; font-size: 0.72rem; font-weight: 600; text-decoration: none; white-space: nowrap; }
.fo-overview-text-link:hover { text-decoration: underline; }
.fo-overview-map { position: relative; min-height: 18.5rem; height: 18.5rem; background: var(--fo-soft); }
.fo-overview-map > .leaflet-container { width: 100%; height: 100%; background: var(--fo-soft); }
.fo-overview-map-empty { position: absolute; right: .75rem; bottom: .75rem; left: .75rem; z-index: 500; display: block; padding: .5rem .65rem; border: 1px solid var(--fo-border-card); border-radius: var(--fo-control-radius); background: var(--fo-card); box-shadow: var(--fo-shadow); color: var(--fo-muted); text-align: center; font-size: .72rem; line-height: 1.4; pointer-events: none; }
.fo-overview-map-empty[hidden] { display: none; }
.fo-overview-map-pin { width: 1rem; height: 1rem; display: block; border: 3px solid var(--fo-card); border-radius: 50%; background: var(--fo-primary); box-shadow: 0 0 0 1px var(--fo-primary); }
.fo-overview-map-pin.is-warning { background: var(--fo-orange); box-shadow: 0 0 0 1px var(--fo-orange); }
.fo-overview-map-pin.is-danger { background: var(--fo-red); box-shadow: 0 0 0 1px var(--fo-red); }
.fo-overview-map-pin.is-success { background: var(--fo-green); box-shadow: 0 0 0 1px var(--fo-green); }
.fo-overview-map-meta { display: flex; align-items: center; gap: 0.4rem; min-width: 0; padding: 0.625rem 0.875rem; border-top: 1px solid var(--fo-border-light); color: var(--fo-muted); font-size: 0.7rem; line-height: 1.35; }
.fo-overview-map-meta i { width: 0.875rem; height: 0.875rem; flex: 0 0 auto; color: var(--fo-primary); }
.fo-overview-activity, .fo-overview-attention { max-height: 22.65rem; overflow: auto; }
.fo-overview-activity-item, .fo-overview-attention-item { width: 100%; display: grid; grid-template-columns: auto minmax(0, 1fr) auto; align-items: start; gap: 0.625rem; border: 0; border-bottom: 1px solid var(--fo-border-light); background: transparent; color: inherit; padding: 0.75rem 0.875rem; text-align: left; font: inherit; cursor: pointer; }
.fo-overview-activity-item:hover, .fo-overview-attention-item:hover { background: var(--fo-soft); }
.fo-overview-activity-item:last-child, .fo-overview-attention-item:last-child { border-bottom: 0; }
.fo-overview-activity-mark { width: 1.75rem; height: 1.75rem; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--fo-control-radius); background: var(--fo-primary-soft); color: var(--fo-primary); }
.fo-overview-activity-mark i { width: 0.875rem; height: 0.875rem; }
.fo-overview-item-copy { min-width: 0; display: grid; gap: 0.13rem; }
.fo-overview-item-copy strong { overflow: hidden; color: var(--fo-deep); font-size: 0.765rem; font-weight: 600; line-height: 1.25; text-overflow: ellipsis; white-space: nowrap; }
.fo-overview-item-copy span { overflow: hidden; color: var(--fo-muted); font-size: 0.705rem; line-height: 1.3; text-overflow: ellipsis; white-space: nowrap; }
.fo-overview-item-time { color: var(--fo-muted); font-size: 0.66rem; line-height: 1.3; text-align: right; white-space: nowrap; }
.fo-overview-attention-item { grid-template-columns: minmax(0, 1fr) auto; }
.fo-overview-attention-item .fieldops-badge { align-self: center; }
.fo-overview-summary { min-height: 16.8rem; display: grid; grid-template-rows: auto 1fr auto; }
.fo-overview-travel-metrics { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.625rem; padding: 0.875rem; }
.fo-overview-travel-metric { min-width: 0; display: grid; gap: 0.18rem; padding: 0.7rem; border: 1px solid var(--fo-border-light); border-radius: var(--fo-control-radius); background: var(--fo-soft); }
.fo-overview-travel-metric span { color: var(--fo-muted); font-size: 0.675rem; font-weight: 600; }
.fo-overview-travel-metric strong { overflow: hidden; color: var(--fo-deep); font-size: 0.94rem; font-weight: 600; line-height: 1.25; text-overflow: ellipsis; white-space: nowrap; }
.fo-overview-travel-note { margin: 0; padding: 0 0.875rem 0.875rem; color: var(--fo-muted); font-size: 0.7rem; line-height: 1.4; }
.fo-overview-team { min-width: 0; border: 1px solid var(--fo-border-card); border-radius: var(--fo-card-radius); background: var(--fo-card); box-shadow: var(--fo-shadow); overflow: hidden; }
.fo-overview-team-list { display: grid; grid-auto-flow: column; grid-auto-columns: minmax(13rem, 1fr); grid-template-rows: 1fr; gap: 0; overflow-x: auto; overscroll-behavior-x: contain; }
.fo-overview-team-item { min-width: 0; display: grid; grid-template-columns: auto minmax(0, 1fr); gap: 0.6rem; align-items: start; padding: 0.8rem 0.875rem; border-right: 1px solid var(--fo-border-light); }
.fo-overview-team-item:last-child { border-right: 0; }
.fo-overview-avatar { width: 2rem; height: 2rem; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--fo-control-radius); background: var(--fo-primary-soft); color: var(--fo-primary); font-size: 0.72rem; font-weight: 600; }
.fo-overview-team-copy { min-width: 0; display: grid; gap: 0.16rem; }
.fo-overview-team-title { display: flex; align-items: center; justify-content: space-between; gap: 0.4rem; min-width: 0; }
.fo-overview-team-title strong { overflow: hidden; color: var(--fo-deep); font-size: 0.75rem; font-weight: 600; text-overflow: ellipsis; white-space: nowrap; }
.fo-overview-team-copy span { overflow: hidden; color: var(--fo-muted); font-size: 0.67rem; line-height: 1.3; text-overflow: ellipsis; white-space: nowrap; }
.fo-overview-team-actions { display: flex; align-items: center; gap: 0.4rem; margin-top: 0.18rem; }
.fo-overview-team-actions .fieldops-btn { min-height: 1.75rem; padding: 0.25rem 0.5rem; font-size: 0.68rem; }
.fo-overview-empty { min-height: 6rem; display: grid; place-items: center; padding: 1rem; color: var(--fo-muted); font-size: 0.75rem; line-height: 1.45; text-align: center; }
.fieldops-page[data-fieldops-page-mode="overview"] > .fieldops-primary-nav,
.fieldops-page[data-fieldops-page-mode="overview"] > [data-fieldops-filter-form],
.fieldops-page[data-fieldops-page-mode="overview"] > .fieldops-tabs:not(.fieldops-primary-nav) { display: none; }

/* Field Work is a persistent master-detail workspace, not an assignment table. */
.fo-work-head { display:flex; align-items:flex-end; justify-content:space-between; gap:1rem; padding:0.25rem 0; }
.fo-work-head > div:first-child { min-width:0; display:grid; gap:0.22rem; }
.fo-work-crumb { margin:0; color:var(--fo-primary); font-size:0.6875rem; font-weight:600; letter-spacing:0.055em; text-transform:uppercase; }
.fo-work-head h2 { margin:0; color:var(--fo-deep); font-size:clamp(1.25rem,2vw,1.55rem); font-weight:600; letter-spacing:-0.025em; line-height:1.18; }
.fo-work-head p:not(.fo-work-crumb) { margin:0; color:var(--fo-muted); font-size:0.8125rem; line-height:1.45; }
.fo-work-head-actions { display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap; }
.fo-work-filters { display:grid; grid-template-columns:minmax(13rem,1.35fr) minmax(8rem,.72fr) minmax(9rem,.9fr) minmax(8rem,.78fr) minmax(8rem,.78fr); gap:0.55rem; padding:0.75rem; border:1px solid var(--fo-border-card); border-radius:var(--fo-card-radius); background:var(--fo-card); box-shadow:var(--fo-shadow); }
.fo-work-filter { min-width:0; display:grid; gap:0.25rem; }
.fo-work-filter label { color:var(--fo-muted); font-size:0.66rem; font-weight:600; letter-spacing:.035em; text-transform:uppercase; }
.fo-work-filter input,.fo-work-filter select { width:100%; min-width:0; height:2.2rem; border:1px solid var(--fo-border-control); border-radius:var(--fo-control-radius); background:var(--fo-control); color:var(--fo-text); font:inherit; font-size:.76rem; padding:0 .55rem; }
.fo-work-status-tabs { display:flex; align-items:center; gap:.3rem; flex-wrap:wrap; min-width:0; }
.fo-work-status-tab { min-height:2rem; border:1px solid var(--fo-border-light); border-radius:var(--fo-control-radius); background:var(--fo-card); color:var(--fo-muted); padding:.32rem .7rem; cursor:pointer; font:inherit; font-size:.72rem; font-weight:600; }
.fo-work-status-tab.active,.fo-work-status-tab:hover { border-color:var(--fo-primary); background:var(--fo-primary-soft); color:var(--fo-primary); }
.fo-work-split { min-width:0; height:clamp(34rem,calc(100vh - 18rem),46rem); display:grid; grid-template-columns:minmax(19rem,.61fr) minmax(0,1fr); border:1px solid var(--fo-border-card); border-radius:var(--fo-card-radius); background:var(--fo-card); box-shadow:var(--fo-shadow); overflow:hidden; }
.fo-work-list-panel,.fo-work-detail-panel { min-width:0; min-height:0; display:flex; flex-direction:column; }
.fo-work-list-panel { border-right:1px solid var(--fo-border-light); background:var(--fo-card); }
.fo-work-panel-head { min-height:3.75rem; display:flex; align-items:center; justify-content:space-between; gap:.65rem; padding:.75rem .875rem; border-bottom:1px solid var(--fo-border-light); }
.fo-work-panel-head h3 { margin:0; color:var(--fo-deep); font-size:.88rem; font-weight:600; }
.fo-work-panel-head p { margin:.13rem 0 0; color:var(--fo-muted); font-size:.7rem; line-height:1.35; }
.fo-work-list { flex:1 1 auto; min-height:0; overflow:auto; }
.fo-work-list-item { width:100%; display:grid; grid-template-columns:auto minmax(0,1fr) auto; align-items:start; gap:.6rem; border:0; border-bottom:1px solid var(--fo-border-light); background:transparent; color:inherit; padding:.75rem .8rem; text-align:left; font:inherit; cursor:pointer; }
.fo-work-list-item:hover,.fo-work-list-item.active { background:var(--fo-primary-soft); }
.fo-work-list-item.active { box-shadow:inset 2px 0 0 var(--fo-primary); }
.fo-work-list-icon { width:1.9rem; height:1.9rem; display:inline-flex; align-items:center; justify-content:center; border-radius:var(--fo-control-radius); background:var(--fo-soft); color:var(--fo-primary); }
.fo-work-list-icon i { width:.9rem; height:.9rem; }
.fo-work-list-copy { min-width:0; display:grid; gap:.14rem; }
.fo-work-list-title { overflow:hidden; color:var(--fo-deep); font-size:.77rem; font-weight:600; line-height:1.25; text-overflow:ellipsis; white-space:nowrap; }
.fo-work-list-copy span { overflow:hidden; color:var(--fo-muted); font-size:.69rem; line-height:1.32; text-overflow:ellipsis; white-space:nowrap; }
.fo-work-list-state { display:grid; justify-items:end; gap:.3rem; }
.fo-work-list-state small { color:var(--fo-muted); font-size:.64rem; white-space:nowrap; }
.fo-work-detail-panel { background:var(--fo-card); }
.fo-work-detail-empty { flex:1; display:grid; place-items:center; padding:1.5rem; color:var(--fo-muted); font-size:.78rem; text-align:center; }
.fo-work-detail-header { display:flex; align-items:flex-start; justify-content:space-between; gap:.8rem; padding:.9rem 1rem .75rem; border-bottom:1px solid var(--fo-border-light); }
.fo-work-detail-title { min-width:0; display:grid; gap:.18rem; }
.fo-work-detail-title strong { color:var(--fo-deep); font-size:.95rem; font-weight:600; }
.fo-work-detail-title span { color:var(--fo-muted); font-size:.72rem; line-height:1.35; }
.fo-work-detail-actions { display:flex; justify-content:flex-end; gap:.4rem; flex-wrap:wrap; }
.fo-work-detail-actions .fieldops-btn { min-height:1.95rem; padding:.3rem .55rem; font-size:.7rem; }
.fo-work-detail-tabs { display:flex; gap:.15rem; overflow-x:auto; border-bottom:1px solid var(--fo-border-light); padding:0 .65rem; }
.fo-work-detail-tab { flex:0 0 auto; min-height:2.45rem; border:0; border-bottom:2px solid transparent; background:transparent; color:var(--fo-muted); padding:0 .5rem; cursor:pointer; font:inherit; font-size:.7rem; font-weight:600; }
.fo-work-detail-tab.active { border-bottom-color:var(--fo-primary); color:var(--fo-primary); }
.fo-work-detail-body { flex:1 1 auto; min-height:0; overflow:auto; padding:1rem; }
.fo-work-detail-section { display:grid; gap:.75rem; }
.fo-work-facts { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.6rem; }
.fo-work-fact { min-width:0; display:grid; gap:.18rem; padding:.65rem; border:1px solid var(--fo-border-light); border-radius:var(--fo-control-radius); background:var(--fo-soft); }
.fo-work-fact span { color:var(--fo-muted); font-size:.65rem; font-weight:600; text-transform:uppercase; letter-spacing:.035em; }
.fo-work-fact strong { overflow:hidden; color:var(--fo-deep); font-size:.75rem; font-weight:600; line-height:1.35; text-overflow:ellipsis; }
.fo-work-copy-block { padding:.72rem; border:1px solid var(--fo-border-light); border-radius:var(--fo-control-radius); background:var(--fo-card); }
.fo-work-copy-block h4 { margin:0 0 .28rem; color:var(--fo-deep); font-size:.76rem; font-weight:600; }
.fo-work-copy-block p { margin:0; color:var(--fo-muted); font-size:.73rem; line-height:1.5; white-space:pre-line; }
.fo-work-timeline { display:grid; gap:.45rem; }
.fo-work-timeline-item { display:grid; grid-template-columns:auto minmax(0,1fr); gap:.55rem; align-items:start; padding:.6rem; border:1px solid var(--fo-border-light); border-radius:var(--fo-control-radius); }
.fo-work-timeline-item i { width:.85rem; height:.85rem; color:var(--fo-primary); }
.fo-work-timeline-item strong { display:block; color:var(--fo-deep); font-size:.73rem; font-weight:600; }
.fo-work-timeline-item span { display:block; color:var(--fo-muted); font-size:.68rem; line-height:1.35; }
.fo-work-location-map { height:13rem; border:1px solid var(--fo-border-light); border-radius:var(--fo-control-radius); background:var(--fo-soft); overflow:hidden; }
.fo-work-location-map .leaflet-container { width:100%; height:100%; background:var(--fo-soft); }
.fo-route-board { display:grid; gap:.75rem; }
.fo-route-legend { display:flex; flex-wrap:wrap; gap:.4rem .9rem; margin:0; color:var(--fo-muted); font-size:.68rem; font-weight:600; }
.fo-route-legend span { display:inline-flex; align-items:center; gap:.4rem; }
.fo-route-swatch { display:inline-block; width:1.15rem; height:.22rem; border-radius:99px; background:var(--fo-green); }
.fo-route-swatch.is-planned { height:0; border-top:2px dashed var(--fo-blue); background:transparent; }
.fo-route-swatch.is-start,.fo-route-swatch.is-end { width:.55rem; height:.55rem; border-radius:50%; }
.fo-route-swatch.is-start { background:var(--fo-blue); }
.fo-route-swatch.is-end { background:var(--fo-orange); }
.fo-route-inspector { display:grid; gap:.15rem; padding:.7rem .8rem; border:1px solid var(--fo-border-light); border-radius:8px; background:var(--fo-soft); }
.fo-route-inspector strong { color:var(--fo-deep); font-size:.75rem; font-weight:600; }
.fo-route-inspector span { color:var(--fo-muted); font-size:.7rem; line-height:1.45; }
.fo-route-log { display:grid; gap:.45rem; }
.fo-route-log-head { display:flex; justify-content:space-between; gap:.75rem; align-items:baseline; }
.fo-route-log-head h4 { margin:0; color:var(--fo-deep); font-size:.76rem; font-weight:600; }
.fo-route-log-head span,.fo-route-note { color:var(--fo-muted); font-size:.68rem; line-height:1.4; }
.fo-route-note { margin:0; }
.fo-route-log-list { display:grid; max-height:18rem; overflow:auto; border:1px solid var(--fo-border-light); border-radius:8px; background:var(--fo-card); }
.fo-route-stop { display:grid; grid-template-columns:2rem minmax(0,1fr) minmax(0,1.15fr); gap:.55rem; align-items:center; width:100%; padding:.55rem .7rem; border:0; border-bottom:1px solid var(--fo-border-light); background:transparent; color:inherit; text-align:left; cursor:pointer; font:inherit; }
.fo-route-stop:last-child { border-bottom:0; }
.fo-route-stop:hover,.fo-route-stop.is-active { background:var(--fo-soft); }
.fo-route-stop-index { display:grid; place-items:center; width:1.6rem; height:1.6rem; border-radius:50%; background:var(--fo-primary-soft); color:var(--fo-deep); font-size:.68rem; font-weight:700; }
.fo-route-stop.is-start .fo-route-stop-index { background:var(--fo-blue); color:var(--ems-on-primary); }
.fo-route-stop.is-end .fo-route-stop-index { background:var(--fo-green); color:var(--ems-on-primary); }
.fo-route-stop strong { display:block; color:var(--fo-deep); font-size:.73rem; font-weight:600; }
.fo-route-stop small,.fo-route-stop em { display:block; color:var(--fo-muted); font-size:.66rem; font-style:normal; line-height:1.35; }
.fo-route-pin { background:transparent !important; border:0 !important; }
.fo-route-pin span { display:grid; place-items:center; width:26px; height:26px; border-radius:50%; background:var(--fo-card); color:var(--fo-deep); border:2px solid var(--fo-green); font-size:11px; font-weight:700; box-shadow:0 1px 3px rgba(15,23,42,.18); }
.fo-route-pin.is-start span { background:var(--fo-blue); color:var(--ems-on-primary); border-color:var(--fo-card); }
.fo-route-pin.is-end span { background:var(--fo-green); color:var(--ems-on-primary); border-color:var(--fo-card); }
.fo-route-popup { display:grid; gap:.15rem; max-width:16rem; }
.fo-route-popup strong { font-size:.75rem; }
.fo-route-popup span { font-size:.68rem; line-height:1.35; }
@media(max-width:680px){.fo-route-stop{grid-template-columns:2rem minmax(0,1fr)}.fo-route-stop > span:last-child{grid-column:2}}
.fo-work-inline-actions { display:flex; gap:.45rem; flex-wrap:wrap; padding-top:.75rem; border-top:1px solid var(--fo-border-light); }
.fo-work-inline-actions .fieldops-btn { min-height:2rem; padding:.35rem .62rem; font-size:.71rem; }
.fieldops-page[data-fieldops-page-mode="fieldwork"] > .fieldops-primary-nav,
.fieldops-page[data-fieldops-page-mode="fieldwork"] > [data-fieldops-filter-form],
.fieldops-page[data-fieldops-page-mode="fieldwork"] > .fieldops-tabs:not(.fieldops-primary-nav),
.fieldops-page[data-fieldops-page-mode="newassignment"] > .fieldops-primary-nav,
.fieldops-page[data-fieldops-page-mode="newassignment"] > [data-fieldops-filter-form],
.fieldops-page[data-fieldops-page-mode="newassignment"] > .fieldops-tabs:not(.fieldops-primary-nav),
.fieldops-page[data-fieldops-page-mode="workdetail"] > .fieldops-primary-nav,
.fieldops-page[data-fieldops-page-mode="workdetail"] > [data-fieldops-filter-form],
.fieldops-page[data-fieldops-page-mode="workdetail"] > .fieldops-tabs:not(.fieldops-primary-nav) { display:none; }

/* Live Tracking is a map-first workspace. It deliberately uses the existing
   tracking session feed; no location, route, or employee state is fabricated. */
.fo-live-head { display:flex; align-items:flex-end; justify-content:space-between; gap:1rem; padding:.25rem 0; }
.fo-live-heading { min-width:0; display:grid; gap:.22rem; }
.fo-live-crumb { margin:0; color:var(--fo-primary); font-size:.6875rem; font-weight:600; letter-spacing:.055em; text-transform:uppercase; }
.fo-live-heading h2 { margin:0; color:var(--fo-deep); font-size:clamp(1.25rem,2vw,1.55rem); font-weight:600; letter-spacing:-.025em; line-height:1.18; }
.fo-live-heading > p:not(.fo-live-crumb) { margin:0; color:var(--fo-muted); font-size:.8125rem; line-height:1.45; }
.fo-live-head-controls { display:flex; align-items:end; justify-content:flex-end; gap:.5rem; flex-wrap:wrap; }
.fo-live-state { min-height:2.25rem; display:inline-flex; align-items:center; gap:.38rem; border:1px solid var(--fo-border-light); border-radius:var(--fo-control-radius); background:var(--fo-soft); color:var(--fo-muted); padding:0 .65rem; font-size:.71rem; font-weight:600; white-space:nowrap; }
.fo-live-state::before { width:.5rem; height:.5rem; border-radius:50%; background:var(--fo-green); content:""; }
.fo-live-filter { display:grid; gap:.25rem; min-width:12rem; }
.fo-live-filter label { color:var(--fo-muted); font-size:.66rem; font-weight:600; letter-spacing:.035em; text-transform:uppercase; }
.fo-live-filter select { width:100%; min-width:0; height:2.25rem; border:1px solid var(--fo-border-control); border-radius:var(--fo-control-radius); background:var(--fo-control); color:var(--fo-text); font:inherit; font-size:.76rem; padding:0 .55rem; }
.fo-live-kpis { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:.625rem; }
.fo-live-kpi { min-width:0; min-height:5.2rem; display:flex; align-items:flex-start; justify-content:space-between; gap:.55rem; padding:.75rem; border:1px solid var(--fo-border-card); border-radius:var(--fo-card-radius); background:var(--fo-card); box-shadow:var(--fo-shadow); }
.fo-live-kpi-copy { min-width:0; display:grid; gap:.16rem; }
.fo-live-kpi-copy span { color:var(--fo-muted); font-size:.69rem; font-weight:600; line-height:1.2; }
.fo-live-kpi-copy strong { color:var(--fo-deep); font-size:1.35rem; font-weight:600; line-height:1.1; }
.fo-live-kpi-copy small { overflow:hidden; color:var(--fo-muted); font-size:.65rem; line-height:1.25; text-overflow:ellipsis; white-space:nowrap; }
.fo-live-kpi-icon { width:2rem; height:2rem; display:inline-flex; align-items:center; justify-content:center; flex:0 0 auto; border-radius:var(--fo-control-radius); background:var(--fo-primary-soft); color:var(--fo-primary); }
.fo-live-kpi-icon.success { background:var(--fo-green-soft); color:var(--fo-green); }
.fo-live-kpi-icon.warning { background:var(--fo-orange-soft); color:var(--fo-orange); }
.fo-live-kpi-icon.muted { background:var(--fo-slate-soft); color:var(--fo-muted); }
.fo-live-workspace { min-width:0; min-height:clamp(33rem,calc(100vh - 17rem),46rem); display:grid; grid-template-columns:minmax(0,2.05fr) minmax(19rem,.95fr); border:1px solid var(--fo-border-card); border-radius:var(--fo-card-radius); background:var(--fo-card); box-shadow:var(--fo-shadow); overflow:hidden; }
.fo-live-map-panel,.fo-live-side-panel { min-width:0; min-height:0; display:flex; flex-direction:column; }
.fo-live-map-panel { border-right:1px solid var(--fo-border-light); }
.fo-live-panel-head { min-height:4rem; display:flex; align-items:center; justify-content:space-between; gap:.75rem; padding:.75rem .875rem; border-bottom:1px solid var(--fo-border-light); }
.fo-live-panel-head > div { min-width:0; }
.fo-live-panel-head h3 { margin:0; color:var(--fo-deep); font-size:.88rem; font-weight:600; }
.fo-live-panel-head p { margin:.14rem 0 0; color:var(--fo-muted); font-size:.7rem; line-height:1.36; }
.fo-live-legend { display:flex; align-items:center; gap:.45rem; flex-wrap:wrap; color:var(--fo-muted); font-size:.64rem; font-weight:600; }
.fo-live-legend span { display:inline-flex; align-items:center; gap:.22rem; white-space:nowrap; }
.fo-live-legend i { width:.45rem; height:.45rem; border-radius:50%; background:var(--fo-primary); }
.fo-live-legend .success { background:var(--fo-green); }
.fo-live-legend .warning { background:var(--fo-orange); }
.fo-live-legend .muted { background:var(--fo-muted); }
.fo-live-map-wrap { position:relative; min-width:0; min-height:0; flex:1 1 auto; background:var(--fo-soft); }
.fo-live-map { width:100%; height:100%; min-height:31rem; background:var(--fo-soft); }
.fo-live-map > .leaflet-container { width:100%; height:100%; background:var(--fo-soft); }
.fo-live-map-empty { position:absolute; inset:0; z-index:2; display:grid; place-items:center; padding:1rem; background:var(--fo-soft); color:var(--fo-muted); font-size:.77rem; line-height:1.45; text-align:center; }
.fo-live-map-empty[hidden] { display:none; }
.fo-live-map-meta { display:flex; align-items:center; gap:.42rem; padding:.6rem .875rem; border-top:1px solid var(--fo-border-light); color:var(--fo-muted); font-size:.68rem; line-height:1.35; }
.fo-live-map-meta i { width:.85rem; height:.85rem; color:var(--fo-primary); }
.fo-live-side-tabs { display:flex; gap:.15rem; padding:0 .7rem; border-bottom:1px solid var(--fo-border-light); }
.fo-live-side-tab { min-height:2.55rem; border:0; border-bottom:2px solid transparent; background:transparent; color:var(--fo-muted); padding:0 .52rem; cursor:pointer; font:inherit; font-size:.72rem; font-weight:600; }
.fo-live-side-tab.active { color:var(--fo-primary); border-bottom-color:var(--fo-primary); }
.fo-live-side-content { min-height:0; flex:1 1 auto; overflow:auto; }
.fo-live-stream { display:grid; align-content:start; }
.fo-live-event { width:100%; display:grid; grid-template-columns:auto minmax(0,1fr) auto; align-items:start; gap:.6rem; border:0; border-bottom:1px solid var(--fo-border-light); background:transparent; color:inherit; padding:.75rem .8rem; text-align:left; font:inherit; cursor:pointer; }
.fo-live-event:hover { background:var(--fo-soft); }
.fo-live-event-mark { width:1.8rem; height:1.8rem; display:inline-flex; align-items:center; justify-content:center; border-radius:var(--fo-control-radius); background:var(--fo-primary-soft); color:var(--fo-primary); }
.fo-live-event.alert .fo-live-event-mark { background:var(--fo-orange-soft); color:var(--fo-orange); }
.fo-live-event.danger .fo-live-event-mark { background:var(--fo-red-soft); color:var(--fo-red); }
.fo-live-event-copy { min-width:0; display:grid; gap:.14rem; }
.fo-live-event-copy strong { overflow:hidden; color:var(--fo-deep); font-size:.75rem; font-weight:600; line-height:1.28; text-overflow:ellipsis; white-space:nowrap; }
.fo-live-event-copy span { overflow:hidden; color:var(--fo-muted); font-size:.68rem; line-height:1.35; text-overflow:ellipsis; white-space:nowrap; }
.fo-live-event time { color:var(--fo-muted); font-size:.64rem; line-height:1.3; white-space:nowrap; }
.fo-live-empty { min-height:10rem; display:grid; place-items:center; padding:1rem; color:var(--fo-muted); font-size:.75rem; line-height:1.45; text-align:center; }
.fo-live-detail { display:grid; gap:.75rem; }
.fo-live-detail-summary { display:grid; gap:.18rem; padding:.75rem; border:1px solid var(--fo-border-light); border-radius:var(--fo-control-radius); background:var(--fo-soft); }
.fo-live-detail-summary strong { color:var(--fo-deep); font-size:.9rem; font-weight:600; }
.fo-live-detail-summary span { color:var(--fo-muted); font-size:.72rem; line-height:1.4; }
.fo-live-detail-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.6rem; }
.fo-live-detail-fact { min-width:0; display:grid; gap:.17rem; padding:.65rem; border:1px solid var(--fo-border-light); border-radius:var(--fo-control-radius); background:var(--fo-card); }
.fo-live-detail-fact span { color:var(--fo-muted); font-size:.64rem; font-weight:600; letter-spacing:.035em; text-transform:uppercase; }
.fo-live-detail-fact strong { overflow:hidden; color:var(--fo-deep); font-size:.74rem; font-weight:600; line-height:1.35; text-overflow:ellipsis; white-space:nowrap; }
.fo-live-detail-actions { display:flex; gap:.45rem; flex-wrap:wrap; padding-top:.15rem; }
.fo-live-detail-actions .fieldops-btn { min-height:2.05rem; padding:.35rem .62rem; font-size:.72rem; }
.fieldops-page[data-fieldops-page-mode="live"] > .fieldops-primary-nav,
.fieldops-page[data-fieldops-page-mode="live"] > [data-fieldops-filter-form],
.fieldops-page[data-fieldops-page-mode="live"] > .fieldops-tabs:not(.fieldops-primary-nav) { display:none; }
.fieldops-tab.active { background: var(--fo-card); color: var(--fo-deep); box-shadow: var(--fo-shadow); }
.fieldops-panel { display: none; }
.fieldops-panel.active { display: grid; gap: 0.875rem; }
.fieldops-workspace { display: grid; grid-template-columns: 1fr; gap: 0.875rem; align-items: stretch; min-width: 0; }
.fieldops-workspace > .fieldops-card { height: clamp(540px, 62vh, 690px); min-height: 0; display: flex; flex-direction: column; overflow: hidden; }
.fieldops-card { border: 1px solid var(--fo-border-card); border-radius: var(--fo-card-radius); background: var(--fo-card); box-shadow: var(--fo-shadow); overflow: hidden; }
.fieldops-card-head { flex: 0 0 auto; display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem; padding: 0.875rem 1rem; border-bottom: 1px solid var(--fo-border-light); background: var(--fo-card); }
.fieldops-card-body { min-height: 0; flex: 1 1 auto; padding: 0.95rem; overflow: auto; }
.fieldops-table-wrap { width: 100%; max-width: 100%; overflow-x: auto; overflow-y: visible; }
.fieldops-table { width: 100%; border-collapse: collapse; min-width: 760px; }
.fieldops-table th { text-align: left; color: var(--fo-muted); background: var(--fo-soft); font-size: 0.6875rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; padding: 0.75rem; border-bottom: 1px solid var(--fo-border-light); }
.fieldops-table td { padding: 0.75rem; border-bottom: 1px solid var(--fo-border-light); color: var(--fo-text); font-size: 0.8125rem; font-weight: 500; vertical-align: top; }
.fieldops-table td strong { display: block; color: var(--fo-deep); font-weight: 600; }
.fieldops-table td small { display: block; margin-top: 0.15rem; color: var(--fo-muted); font-size: 0.75rem; font-weight: 500; }
.fieldops-row-hidden { display: none !important; }
.fieldops-row-actions { display: flex; gap: 0.35rem; align-items: center; flex-wrap: wrap; }
.fieldops-icon-btn { width: 2.125rem; height: 2.125rem; border-radius: var(--fo-control-radius); border: 1px solid var(--fo-border-control); background: var(--fo-card); color: var(--fo-muted); display: inline-grid; place-items: center; cursor: pointer; }
.fieldops-icon-btn:hover { background: var(--fo-control-hover); border-color: var(--fo-border-control-hover); color: var(--fo-deep); }
.fieldops-badge { display: inline-flex; align-items: center; gap: 0.25rem; border-radius: var(--fo-chip-radius); padding: 0.18rem 0.48rem; font-size: 0.72rem; font-weight: 600; border: 1px solid transparent; background: var(--fo-soft); color: var(--fo-muted); text-transform: capitalize; }
.fieldops-badge.success { color: var(--fo-green); background: var(--fo-green-soft); }
.fieldops-badge.warning { color: var(--fo-orange); background: var(--fo-orange-soft); }
.fieldops-badge.danger { color: var(--fo-red); background: var(--fo-red-soft); }
.fieldops-badge.info { color: var(--fo-blue); background: var(--fo-blue-soft); }
.fieldops-badge.neutral { color: var(--fo-muted); background: var(--fo-soft); }

.fieldops-live-grid { display: grid; grid-template-columns: minmax(0, 1.35fr) minmax(300px, 0.65fr); gap: 0.875rem; align-items: stretch; min-width: 0; }
.fieldops-map-card, .fieldops-live-list-card { height: clamp(540px, 62vh, 690px); min-height: 0; display: flex; flex-direction: column; overflow: hidden; }
.fieldops-live-list { display: grid; align-content: start; gap: 0.625rem; min-height: 0; overflow-y: auto; padding-right: 0.25rem; }
.fieldops-live-item { border: 1px solid var(--fo-border-card); border-radius: var(--fo-card-radius); background: var(--fo-soft); padding: 0.75rem; display: grid; gap: 0.45rem; }
.fieldops-live-item-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 0.625rem; }
.fieldops-live-item strong { color: var(--fo-deep); font-size: 0.875rem; font-weight: 600; }
.fieldops-live-item small { color: var(--fo-muted); font-size: 0.72rem; font-weight: 500; line-height: 1.45; }
.fieldops-inline-map-note { color: var(--fo-muted); font-size: 0.75rem; font-weight: 500; }

.fieldops-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.75rem; }
.fieldops-field { display: grid; gap: 0.35rem; min-width: 0; }
.fieldops-field.full { grid-column: 1 / -1; }
.fieldops-field label { color: var(--fo-muted); font-size: 0.75rem; font-weight: 500; }
.fieldops-field input,
.fieldops-field select,
.fieldops-field textarea {
    width: 100%;
    min-width: 0;
    min-height: 2.5rem;
    border: 1px solid var(--fo-border-control);
    border-radius: var(--fo-control-radius);
    background: var(--fo-control);
    color: var(--fo-deep);
    padding: 0 0.75rem;
    font: inherit;
    font-size: 0.8125rem;
    font-weight: 500;
    outline: none;
}
.fieldops-field textarea { min-height: 5rem; padding: 0.625rem 0.75rem; resize: vertical; }
.fieldops-field input:focus,
.fieldops-field select:focus,
.fieldops-field textarea:focus { border-color: var(--ems-border-focus); box-shadow: var(--fo-focus); background: var(--fo-card); }
.fieldops-checks { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.5rem; }
.fieldops-check { min-height: 2.25rem; padding: 0.4rem 0.625rem; border: 1px solid var(--fo-border-card); border-radius: var(--fo-control-radius); background: var(--fo-soft); display: flex; align-items: center; gap: 0.5rem; color: var(--fo-deep); font-size: 0.8125rem; font-weight: 500; }
.fieldops-check input { width: 1rem; height: 1rem; min-height: auto; accent-color: var(--fo-blue); }

.fieldops-location-picker { grid-column: 1 / -1; border: 1px solid var(--fo-border-card); border-radius: var(--fo-card-radius); background: var(--fo-soft); padding: 0.75rem; display: grid; gap: 0.75rem; }
.fieldops-location-search-row { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 0.5rem; align-items: end; }
.fieldops-location-search-row .fieldops-btn { min-height: 2.5rem; }
.fieldops-location-actions { display: flex; flex-wrap: wrap; gap: 0.5rem; }
.fieldops-location-actions .fieldops-btn { min-height: 2.5rem; }
.fieldops-location-map-compact { min-height: 240px; }
.fieldops-travel-kpis { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 0.5rem; }
.fieldops-travel-kpi { border: 1px solid var(--fo-border-card); border-radius: 8px; background: var(--fo-soft); padding: 0.65rem 0.75rem; display: grid; gap: 0.2rem; }
.fieldops-travel-kpi span { color: var(--fo-muted); font-size: 0.72rem; font-weight: 500; }
.fieldops-travel-kpi strong { color: var(--fo-deep); font-size: 0.95rem; font-weight: 650; }
@media (max-width: 1100px) {
  .fieldops-travel-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (max-width: 720px) {
  .fieldops-travel-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
.fieldops-location-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(260px, 0.7fr); gap: 0.75rem; align-items: stretch; }
.fieldops-location-map { min-height: 300px; border: 1px solid var(--fo-border-light); border-radius: var(--fo-card-radius); background: var(--fo-card); overflow: hidden; }
.fieldops-location-map .leaflet-marker-icon { z-index: 800 !important; }
.fieldops-destination-pin { width: 2rem; height: 2rem; display: grid; place-items: center; transform: translate(-50%, -100%); pointer-events: auto; }
.fieldops-destination-pin::before { content: ''; width: 1.35rem; height: 1.35rem; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); background: var(--fo-red); border: 3px solid var(--fo-card); box-shadow: 0 10px 24px rgba(15,23,42,.26); display: block; }
.fieldops-destination-pin::after { content: ''; position: absolute; width: .42rem; height: .42rem; border-radius: 999px; background: var(--fo-card); top: .44rem; left: .44rem; box-shadow: 0 0 0 1px rgba(15,23,42,.08); }
.fieldops-location-help { color: var(--fo-muted); font-size: 0.72rem; font-weight: 500; line-height: 1.45; }
.fieldops-location-results { min-height: 300px; max-height: 300px; overflow: auto; display: grid; align-content: start; gap: 0.5rem; padding-right: 0.15rem; }
.fieldops-location-result { width: 100%; border: 1px solid var(--fo-border-card); border-radius: var(--fo-card-radius); background: var(--fo-card); color: var(--fo-text); text-align: left; padding: 0.65rem 0.7rem; cursor: pointer; display: grid; gap: 0.25rem; font: inherit; }
.fieldops-location-result:hover { border-color: var(--fo-border-control-hover); background: var(--fo-control-hover); }
.fieldops-location-result strong { color: var(--fo-deep); font-size: 0.8rem; font-weight: 600; }
.fieldops-location-result span { color: var(--fo-muted); font-size: 0.72rem; font-weight: 500; line-height: 1.4; }
.fieldops-location-selected { border: 1px solid var(--fo-border-card); border-radius: var(--fo-control-radius); background: var(--fo-card); padding: 0.65rem 0.75rem; display: flex; justify-content: space-between; gap: 0.75rem; align-items: flex-start; flex-wrap: wrap; }
.fieldops-location-selected strong { color: var(--fo-deep); font-size: 0.82rem; font-weight: 600; }
.fieldops-location-selected span { color: var(--fo-muted); font-size: 0.72rem; font-weight: 500; line-height: 1.45; }
.fieldops-advanced-location { grid-column: 1 / -1; border: 1px dashed var(--fo-border-control); border-radius: var(--fo-card-radius); background: var(--fo-card); padding: 0.625rem; }
.fieldops-advanced-location summary { color: var(--fo-muted); font-size: 0.78rem; font-weight: 600; cursor: pointer; }
.fieldops-advanced-location .fieldops-form-grid { margin-top: 0.625rem; }
@media (max-width: 900px) {
    .fieldops-location-grid { grid-template-columns: 1fr; }
    .fieldops-location-map,
    .fieldops-location-results { min-height: 260px; max-height: none; }
}
@media (max-width: 560px) {
    .fieldops-location-search-row { grid-template-columns: 1fr; }
    .fieldops-location-search-row .fieldops-btn { width: 100%; }
    .fieldops-location-map { min-height: 240px; }
}


/* Phase 3A: compact My Field Work queue */
.fieldops-mywork-summary {
    display: flex;
    flex-wrap: wrap;
    gap: 0.45rem;
    margin-bottom: 0.75rem;
}
.fieldops-mywork-summary span {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    min-height: 1.75rem;
    padding: 0 0.55rem;
    border-radius: var(--fo-chip-radius);
    border: 1px solid var(--fo-border-card);
    background: var(--fo-soft);
    color: var(--fo-muted);
    font-size: 0.72rem;
    font-weight: 600;
}
.fieldops-mywork-summary span strong { color: var(--fo-deep); font-weight: 600; }

.fieldops-my-travel-budget {
    margin-bottom: 0.75rem;
    border: 1px solid var(--fo-border-card);
    border-radius: var(--fo-card-radius);
    background: var(--fo-soft);
    overflow: hidden;
}
.fieldops-my-travel-head {
    min-height: 2.75rem;
    padding: 0.65rem 0.75rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    border-bottom: 1px solid var(--fo-border-light);
}
.fieldops-my-travel-head > div { min-width: 0; display: grid; gap: 0.1rem; }
.fieldops-my-travel-head strong { color: var(--fo-deep); font-size: 0.84rem; font-weight: 600; }
.fieldops-my-travel-head small { color: var(--fo-muted); font-size: 0.7rem; font-weight: 500; line-height: 1.35; }
.fieldops-my-travel-totals { display: flex; flex-wrap: wrap; gap: 0.35rem; justify-content: flex-end; }
.fieldops-my-travel-totals span {
    min-height: 1.65rem;
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0 0.5rem;
    border: 1px solid var(--fo-border-card);
    border-radius: var(--fo-chip-radius);
    background: var(--fo-card);
    color: var(--fo-muted);
    font-size: 0.68rem;
    font-weight: 600;
}
.fieldops-my-travel-totals strong { color: var(--fo-deep); font-size: 0.7rem; }
.fieldops-my-travel-list { display: grid; }
.fieldops-my-travel-row {
    min-width: 0;
    padding: 0.58rem 0.75rem;
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto auto;
    gap: 0.65rem;
    align-items: center;
    border-bottom: 1px solid var(--fo-border-light);
}
.fieldops-my-travel-row:last-child { border-bottom: 0; }
.fieldops-my-travel-row-main { min-width: 0; display: grid; gap: 0.12rem; }
.fieldops-my-travel-row-main strong { color: var(--fo-deep); font-size: 0.76rem; font-weight: 600; overflow-wrap: anywhere; }
.fieldops-my-travel-row-main span { color: var(--fo-muted); font-size: 0.68rem; font-weight: 500; }
.fieldops-my-travel-amount { color: var(--fo-deep); font-size: 0.76rem; font-weight: 600; white-space: nowrap; }
.fieldops-my-travel-empty { padding: 0.65rem 0.75rem; color: var(--fo-muted); font-size: 0.72rem; font-weight: 500; }
.fieldops-my-travel-actions { display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap; justify-content: flex-end; }
.fieldops-my-travel-actions .fieldops-btn { min-height: 2rem; }
.fieldops-my-travel-table { margin-top: 0; border-top: 1px solid var(--fo-border-light); }
.fieldops-my-travel-table .fieldops-table th { font-size: 0.65rem; }
.fieldops-my-travel-table .fieldops-table td { font-size: 0.72rem; vertical-align: middle; }
.fieldops-my-travel-table .fieldops-table td strong { display: block; color: var(--fo-deep); font-size: 0.74rem; font-weight: 600; }
.fieldops-my-request-history { display: grid; gap: 0.45rem; }
.fieldops-my-request-history-row { display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem; padding: 0.5rem 0; border-bottom: 1px solid var(--fo-border-light); }
.fieldops-my-request-history-row:last-child { border-bottom: 0; }
.fieldops-my-request-history-row strong { color: var(--fo-deep); font-size: 0.72rem; font-weight: 600; }
.fieldops-my-request-history-row span { color: var(--fo-muted); font-size: 0.66rem; white-space: nowrap; }
.fieldops-my-travel-table .fieldops-table td small { display: block; margin-top: 0.12rem; color: var(--fo-muted); font-size: 0.66rem; }
.fieldops-request-preview { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.65rem; grid-column: 1 / -1; }
.fieldops-request-preview-card { min-width: 0; padding: 0.65rem 0.7rem; border: 1px solid var(--fo-border-card); border-radius: var(--fo-control-radius); background: var(--fo-soft); }
.fieldops-request-preview-card span { display: block; color: var(--fo-muted); font-size: 0.65rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.03em; }
.fieldops-request-preview-card strong { display: block; margin-top: 0.22rem; color: var(--fo-deep); font-size: 0.76rem; font-weight: 600; line-height: 1.35; overflow-wrap: anywhere; }
.fieldops-request-state { grid-column: 1 / -1; padding: 0.6rem 0.7rem; border: 1px solid var(--fo-border-card); border-radius: var(--fo-control-radius); background: var(--fo-card); color: var(--fo-muted); font-size: 0.72rem; font-weight: 500; }
.fieldops-request-state.is-warning { border-color: color-mix(in srgb, var(--fo-orange) 45%, var(--fo-border-card)); background: var(--fo-orange-soft); color: var(--fo-deep); }
.fieldops-my-request-detail { display: grid; gap: 0.75rem; }
.fieldops-my-request-statusbar { display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap; padding: 0.75rem; border: 1px solid var(--fo-border-card); border-radius: var(--fo-card-radius); background: var(--fo-soft); }
.fieldops-my-request-amounts { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.65rem; }
.fieldops-my-request-amounts > div { padding: 0.7rem; border: 1px solid var(--fo-border-card); border-radius: var(--fo-control-radius); background: var(--fo-card); }
.fieldops-my-request-amounts span { display: block; color: var(--fo-muted); font-size: 0.65rem; font-weight: 600; }
.fieldops-my-request-amounts strong { display: block; margin-top: 0.2rem; color: var(--fo-deep); font-size: 0.84rem; font-weight: 600; }
@media (max-width: 720px) {
    .fieldops-request-preview, .fieldops-my-request-amounts { grid-template-columns: 1fr; }
    .fieldops-my-travel-actions { width: 100%; justify-content: flex-start; }
}
.fieldops-work-budget-slot { display: none; }
.fieldops-work-budget-slot .fieldops-btn { min-height: 1.8rem; padding: 0 0.55rem; font-size: 0.68rem; }
.fieldops-work-budget-copy { color: var(--fo-muted); font-size: 0.7rem; font-weight: 500; }
@media (max-width: 720px) {
    .fieldops-my-travel-head { align-items: flex-start; flex-direction: column; }
    .fieldops-my-travel-totals { justify-content: flex-start; }
    .fieldops-my-travel-row { grid-template-columns: minmax(0, 1fr) auto; }
    .fieldops-my-travel-row .fieldops-badge { grid-column: 1 / -1; justify-self: start; }
}
.fieldops-active-work-banner { margin-bottom: 0.75rem; }
.fieldops-active-work-status {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    padding: 0.65rem 0.8rem;
    border: 1px solid color-mix(in srgb, var(--fo-green) 48%, var(--fo-border-card));
    border-radius: var(--fo-card-radius);
    background: var(--fo-green-soft);
    color: var(--fo-deep);
    font-size: 0.78rem;
    font-weight: 500;
}
.fieldops-active-work-status > svg { width: 16px; height: 16px; color: var(--fo-green); flex: 0 0 auto; }
.fieldops-active-work-status .fieldops-btn { margin-left: auto; flex-shrink: 0; }
.fieldops-mywork-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.75rem;
    align-items: stretch;
}
.fieldops-work-card {
    min-width: 0;
    border: 1px solid var(--fo-border-card);
    border-radius: var(--fo-card-radius);
    background: var(--fo-card);
    box-shadow: var(--fo-shadow);
    overflow: hidden;
    display: grid;
    grid-template-rows: auto minmax(0, 1fr) auto;
}
.fieldops-work-card.is-active-work {
    border-color: color-mix(in srgb, var(--fo-green) 55%, var(--fo-border-card));
    box-shadow: 0 0 0 1px color-mix(in srgb, var(--fo-green) 18%, transparent);
}
.fieldops-work-card-head {
    padding: 0.75rem 0.8rem;
    border-bottom: 1px solid var(--fo-border-light);
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.65rem;
}
.fieldops-work-card-title { min-width: 0; display: grid; gap: 0.2rem; }
.fieldops-work-card-title strong {
    color: var(--fo-deep);
    font-size: 0.94rem;
    font-weight: 600;
    line-height: 1.25;
    overflow-wrap: anywhere;
}
.fieldops-work-card-title small {
    color: var(--fo-muted);
    font-size: 0.72rem;
    font-weight: 500;
    line-height: 1.35;
    overflow-wrap: anywhere;
}
.fieldops-work-card-body {
    padding: 0.75rem 0.8rem;
    display: grid;
    gap: 0.55rem;
    align-content: start;
}
.fieldops-work-destination-compact {
    display: grid;
    gap: 0.15rem;
}
.fieldops-work-destination-compact span {
    color: var(--fo-muted);
    font-size: 0.62rem;
    font-weight: 600;
    letter-spacing: 0.04em;
    text-transform: uppercase;
}
.fieldops-work-destination-compact strong {
    color: var(--fo-deep);
    font-size: 0.82rem;
    font-weight: 600;
    line-height: 1.35;
    overflow-wrap: anywhere;
}
.fieldops-work-destination-compact small {
    color: var(--fo-muted);
    font-size: 0.72rem;
    font-weight: 500;
    line-height: 1.35;
    overflow-wrap: anywhere;
}
.fieldops-work-meta-line {
    color: var(--fo-muted);
    font-size: 0.73rem;
    font-weight: 500;
    line-height: 1.45;
    overflow-wrap: anywhere;
}
.fieldops-work-meta-line em {
    font-style: normal;
    color: var(--fo-deep);
    font-weight: 600;
}
.fieldops-work-multiday {
    color: var(--fo-muted);
    font-size: 0.72rem;
    font-weight: 500;
    line-height: 1.4;
}
.fieldops-work-expand {
    border: 1px solid var(--fo-border-card);
    border-radius: var(--fo-control-radius);
    background: var(--fo-soft);
    overflow: hidden;
}
.fieldops-work-expand > summary {
    list-style: none;
    cursor: pointer;
    padding: 0.45rem 0.55rem;
    color: var(--fo-deep);
    font-size: 0.72rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
}
.fieldops-work-expand > summary::-webkit-details-marker { display: none; }
.fieldops-work-expand > summary::after {
    content: 'Show';
    color: var(--fo-blue);
    font-size: 0.65rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.fieldops-work-expand[open] > summary::after { content: 'Hide'; }
.fieldops-work-expand-body {
    border-top: 1px solid var(--fo-border-light);
    padding: 0.55rem;
    display: grid;
    gap: 0.35rem;
}
.fieldops-work-day-mini {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.45rem;
    font-size: 0.7rem;
    color: var(--fo-muted);
}
.fieldops-work-day-mini strong { color: var(--fo-deep); font-weight: 600; }
.fieldops-work-actions {
    padding: 0.65rem 0.8rem;
    border-top: 1px solid var(--fo-border-light);
    background: var(--fo-soft);
    display: flex;
    flex-wrap: wrap;
    gap: 0.45rem;
}
.fieldops-work-actions .fieldops-btn {
    min-height: 2.35rem;
    font-size: 0.78rem;
}
.fieldops-work-actions .fieldops-btn.primary,
.fieldops-work-actions .fieldops-btn.danger,
.fieldops-work-actions .fieldops-btn.warning {
    flex: 1 1 100%;
}
.fieldops-work-actions .fieldops-btn:not(.primary):not(.danger):not(.warning) {
    flex: 1 1 calc(50% - 0.25rem);
    min-width: 0;
}
@media (max-width: 960px) {
    .fieldops-mywork-grid { grid-template-columns: 1fr; }
}
@media (max-width: 560px) {
    .fieldops-mywork-grid { gap: 0.65rem; }
    .fieldops-work-card-head,
    .fieldops-work-card-body,
    .fieldops-work-actions { padding-left: 0.7rem; padding-right: 0.7rem; }
    .fieldops-work-actions .fieldops-btn:not(.primary):not(.danger):not(.warning) {
        flex: 1 1 100%;
    }
}

.fieldops-fieldteam-map-card { overflow: hidden; }
.fieldops-fieldteam-map-card .fieldops-card-head { padding: .75rem 1rem; border-bottom: 1px solid var(--fo-border-light); }
.fieldops-fieldteam-map { height: 380px; width: 100%; background: var(--fo-bg-page); z-index: 0; }
.fieldops-map-legend { display: inline-flex; align-items: center; gap: .3rem; font-size: .75rem; color: var(--fo-text-muted); }
.fo-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; }
.fo-dot-on_field_work,.fo-dot-at_site { background: #22c55e; }
.fo-dot-available     { background: #3b82f6; }
.fo-dot-assigned      { background: #f59e0b; }
.fo-dot-busy          { background: #ef4444; }
.fo-dot-offline,.fo-dot-unavailable,.fo-dot-unknown { background: #9ca3af; }
.active-field-work { border: 1.5px solid var(--fo-green) !important; }


/* Phase 3B: History / Work Proof / Archive */
.fieldops-history-hero { border: 1px solid var(--fo-border-card); border-radius: var(--fo-card-radius); background: var(--fo-soft); padding: 0.875rem; display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem; margin-bottom: 0.875rem; }
.fieldops-history-hero strong { display: block; color: var(--fo-deep); font-size: 0.95rem; font-weight: 600; }
.fieldops-history-hero p { margin: 0.25rem 0 0; color: var(--fo-muted); font-size: 0.78rem; font-weight: 500; line-height: 1.5; }
.fieldops-history-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(310px, 1fr)); gap: 0.875rem; align-items: stretch; }
.fieldops-history-card { border: 1px solid var(--fo-border-card); border-radius: var(--fo-card-radius); background: var(--fo-card); box-shadow: var(--fo-shadow); overflow: hidden; display: grid; grid-template-rows: auto minmax(0, 1fr) auto; }
.fieldops-history-card.archived { opacity: 0.92; }
.fieldops-history-head { padding: 0.85rem; border-bottom: 1px solid var(--fo-border-light); display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem; }
.fieldops-history-head strong { color: var(--fo-deep); font-size: 0.94rem; font-weight: 600; overflow-wrap: anywhere; }
.fieldops-history-head small { display: block; margin-top: 0.2rem; color: var(--fo-muted); font-size: 0.72rem; font-weight: 500; overflow-wrap: anywhere; }
.fieldops-history-body { padding: 0.85rem; display: grid; gap: 0.6rem; }
.fieldops-history-meta { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.5rem; }
.fieldops-history-meta div { border: 1px solid var(--fo-border-card); border-radius: var(--fo-control-radius); background: var(--fo-soft); padding: 0.55rem; display: grid; gap: 0.2rem; }
.fieldops-history-meta span { color: var(--fo-muted); font-size: 0.64rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; }
.fieldops-history-meta strong { color: var(--fo-deep); font-size: 0.78rem; font-weight: 600; overflow-wrap: anywhere; }
.fieldops-history-actions { padding: 0.8rem 0.85rem; border-top: 1px solid var(--fo-border-light); background: var(--fo-soft); display: flex; align-items: center; justify-content: flex-end; gap: 0.45rem; flex-wrap: wrap; }
@media (max-width: 760px) { .fieldops-history-hero { display: grid; } .fieldops-history-grid { grid-template-columns: 1fr; } }
@media (max-width: 560px) { .fieldops-history-meta { grid-template-columns: 1fr; } .fieldops-history-actions { display: grid; grid-template-columns: 1fr; } .fieldops-history-actions .fieldops-btn { width: 100%; } }

.fieldops-side-list { min-height: 0; display: grid; align-content: start; gap: 0.55rem; max-height: none; overflow-y: auto; padding-right: 0.15rem; }
.fieldops-mini-item { border: 1px solid var(--fo-border-card); border-radius: var(--fo-card-radius); padding: 0.72rem; background: var(--fo-soft); display: flex; gap: 0.625rem; align-items: flex-start; }
.fieldops-mini-icon { width: 2rem; height: 2rem; color: var(--fo-purple); background: var(--fo-purple-soft); }
.fieldops-mini-item strong { color: var(--fo-deep); font-size: 0.86rem; font-weight: 600; }
.fieldops-mini-item span { display: block; margin-top: 0.2rem; color: var(--fo-muted); font-size: 0.78rem; font-weight: 500; }
.fieldops-empty { min-height: 3.6rem; border: 1px dashed var(--fo-border-control); border-radius: var(--fo-card-radius); background: var(--fo-soft); color: var(--fo-muted); padding: 1rem; font-size: 0.8125rem; font-weight: 500; display: grid; place-items: center; text-align: center; }
.fieldops-detail-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0.75rem; }
.fieldops-detail-card { border: 1px solid var(--fo-border-card); border-radius: var(--fo-card-radius); background: var(--fo-soft); padding: 0.8rem; display: grid; gap: 0.35rem; }
.fieldops-detail-card span { color: var(--fo-muted); font-size: 0.6875rem; font-weight: 600; letter-spacing: 0.04em; text-transform: uppercase; }
.fieldops-detail-card strong { color: var(--fo-deep); font-size: 0.9rem; font-weight: 600; overflow-wrap: anywhere; }
.fieldops-detail-section { margin-top: 0.875rem; border: 1px solid var(--fo-border-card); border-radius: var(--fo-card-radius); background: var(--fo-card); overflow: hidden; }
.fieldops-detail-section h4 { margin: 0; padding: 0.75rem 0.875rem; border-bottom: 1px solid var(--fo-border-light); background: var(--fo-soft); color: var(--fo-deep); font-size: 0.8125rem; font-weight: 600; display: flex; align-items: center; gap: 0.5rem; }
.fieldops-detail-section p { margin: 0; padding: 0.875rem; color: var(--fo-muted); font-size: 0.8125rem; font-weight: 500; line-height: 1.55; }


/* Phase 4C: Manager Review decision UX cleanup */
.fieldops-review-shell { display:grid; gap:0.75rem; }
.fieldops-review-hero { border:1px solid var(--fo-border-card); border-radius:var(--fo-card-radius); background:var(--fo-card); padding:0.75rem; display:grid; gap:0.6rem; }
.fieldops-review-title { display:flex; align-items:flex-start; justify-content:space-between; gap:0.75rem; }
.fieldops-review-title strong { display:block; color:var(--fo-deep); font-size:0.98rem; font-weight:600; line-height:1.25; }
.fieldops-review-title span { display:block; margin-top:0.15rem; color:var(--fo-muted); font-size:0.73rem; font-weight:500; line-height:1.4; }
.fieldops-review-summary { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:0.5rem; }
.fieldops-review-summary-card { border:1px solid var(--fo-border-card); border-radius:var(--fo-control-radius); background:var(--fo-soft); padding:0.6rem; display:grid; grid-template-columns:auto minmax(0,1fr); gap:0.5rem; align-items:start; min-height:4.1rem; }
.fieldops-review-summary-card em { width:1.75rem; height:1.75rem; border-radius:var(--fo-control-radius); display:grid; place-items:center; background:var(--fo-blue-soft); color:var(--fo-blue); font-style:normal; }
.fieldops-review-summary-card em.success { background:var(--fo-green-soft); color:var(--fo-green); }
.fieldops-review-summary-card em.warning { background:var(--fo-orange-soft); color:var(--fo-orange); }
.fieldops-review-summary-card em.danger { background:var(--fo-red-soft); color:var(--fo-red); }
.fieldops-review-summary-card span { display:block; color:var(--fo-muted); font-size:.62rem; font-weight:600; letter-spacing:.045em; text-transform:uppercase; }
.fieldops-review-summary-card strong { display:block; margin-top:.08rem; color:var(--fo-deep); font-size:.82rem; font-weight:600; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.fieldops-review-summary-card small { display:block; margin-top:.08rem; color:var(--fo-muted); font-size:.68rem; font-weight:500; line-height:1.32; }
.fieldops-review-focus { border:1px solid var(--fo-border-card); border-radius:var(--fo-control-radius); background:var(--fo-blue-soft); color:var(--fo-deep); padding:0.65rem 0.7rem; display:flex; gap:0.5rem; align-items:flex-start; font-size:0.76rem; font-weight:500; line-height:1.45; }
.fieldops-review-focus strong { font-weight:600; }
.fieldops-review-focus i { margin-top:0.08rem; color:var(--fo-blue); }
.fieldops-review-main-grid { display:grid; grid-template-columns:minmax(0,1.18fr) minmax(300px,.82fr); gap:0.75rem; align-items:start; }
.fieldops-review-side-stack { display:grid; gap:0.75rem; min-width:0; }
.fieldops-review-map-card { border:1px solid var(--fo-border-card); border-radius:var(--fo-card-radius); background:var(--fo-card); overflow:hidden; }
.fieldops-review-map-head { padding:.65rem .75rem; border-bottom:1px solid var(--fo-border-light); display:flex; align-items:flex-start; justify-content:space-between; gap:.7rem; }
.fieldops-review-map-head strong { display:block; color:var(--fo-deep); font-size:.82rem; font-weight:600; }
.fieldops-review-map-head small { display:block; margin-top:.1rem; color:var(--fo-muted); font-size:.69rem; font-weight:500; line-height:1.32; }
.fieldops-review-map { width:100%; height:clamp(245px, 34vh, 335px); min-height:245px; background:var(--fo-soft); }
.fieldops-review-map.is-empty { display:grid; place-items:center; padding:1rem; color:var(--fo-muted); font-size:.78rem; font-weight:500; text-align:center; }
.fieldops-review-list { display:grid; gap:0.45rem; padding:0.75rem; }
.fieldops-review-item { border:1px solid var(--fo-border-card); border-radius:var(--fo-control-radius); background:var(--fo-soft); padding:0.6rem 0.65rem; display:grid; grid-template-columns:auto minmax(0,1fr); gap:0.5rem; align-items:start; }
.fieldops-review-dot { width:1.62rem; height:1.62rem; border-radius:var(--fo-control-radius); display:grid; place-items:center; background:var(--fo-blue-soft); color:var(--fo-blue); }
.fieldops-review-dot.warning { background:var(--fo-orange-soft); color:var(--fo-orange); }
.fieldops-review-dot.success { background:var(--fo-green-soft); color:var(--fo-green); }
.fieldops-review-dot.danger { background:var(--fo-red-soft); color:var(--fo-red); }
.fieldops-review-item strong { display:block; color:var(--fo-deep); font-size:0.77rem; font-weight:600; }
.fieldops-review-item span { display:block; margin-top:0.15rem; color:var(--fo-muted); font-size:0.69rem; font-weight:500; line-height:1.38; }
.fieldops-review-decision { position:sticky; top:0.75rem; z-index:5; margin:0; border:1px solid var(--fo-border-card); border-radius:var(--fo-card-radius); background:var(--fo-card); padding:0.75rem; box-shadow:var(--fo-shadow); }
.fieldops-review-decision-head { display:flex; align-items:flex-start; justify-content:space-between; gap:.65rem; margin-bottom:.65rem; }
.fieldops-review-decision-head strong { display:block; color:var(--fo-deep); font-size:.86rem; font-weight:600; }
.fieldops-review-decision-head small { display:block; margin-top:.1rem; color:var(--fo-muted); font-size:.7rem; font-weight:500; line-height:1.35; }
.fieldops-review-decision .fieldops-form-grid { grid-template-columns:1fr; gap:.6rem; }
.fieldops-review-decision textarea { min-height:4.2rem; }
.fieldops-review-actions { margin-top:0.65rem; display:grid; grid-template-columns:1fr; gap:0.45rem; }
.fieldops-review-actions .fieldops-btn { width:100%; min-height:2.35rem; }
.fieldops-route-time-details { border-top:1px solid var(--fo-border-light); background:var(--fo-soft); }
.fieldops-route-time-details > summary { list-style:none; cursor:pointer; padding:.62rem .75rem; display:flex; align-items:center; justify-content:space-between; gap:.75rem; color:var(--fo-deep); font-size:.78rem; font-weight:600; }
.fieldops-route-time-details > summary::-webkit-details-marker { display:none; }
.fieldops-route-time-details > summary::after { content:'Open'; color:var(--fo-blue); font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; }
.fieldops-route-time-details[open] > summary::after { content:'Hide'; }
.fieldops-route-time-inspector { border-top:1px solid var(--fo-border-light); background:var(--fo-soft); padding:.7rem .75rem; display:grid; gap:.62rem; }
.fieldops-route-time-inspector.is-empty { color:var(--fo-muted); font-size:.76rem; font-weight:500; }
.fieldops-route-time-head { display:flex; align-items:flex-start; justify-content:space-between; gap:.65rem; flex-wrap:wrap; }
.fieldops-route-time-head strong { display:flex; align-items:center; gap:.42rem; color:var(--fo-deep); font-size:.78rem; font-weight:600; }
.fieldops-route-time-head small { display:block; margin-top:.1rem; color:var(--fo-muted); font-size:.68rem; font-weight:500; line-height:1.32; }
.fieldops-route-time-grid { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:.45rem; }
.fieldops-route-time-box { border:1px solid var(--fo-border-card); border-radius:var(--fo-control-radius); background:var(--fo-card); padding:.48rem .55rem; display:grid; gap:.12rem; min-width:0; }
.fieldops-route-time-box span { color:var(--fo-muted); font-size:.58rem; font-weight:600; letter-spacing:.04em; text-transform:uppercase; }
.fieldops-route-time-box strong { color:var(--fo-deep); font-size:.72rem; font-weight:600; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.fieldops-route-time-controls { display:grid; grid-template-columns:auto minmax(0,1fr); gap:.55rem; align-items:center; }
.fieldops-route-time-slider { width:100%; accent-color:var(--fo-blue); }
.fieldops-route-time-note { color:var(--fo-muted); font-size:.68rem; font-weight:500; line-height:1.35; grid-column:1 / -1; }
.fieldops-route-checkpoint-tooltip { font:12px Outfit,system-ui,sans-serif; line-height:1.45; }
.fieldops-route-checkpoint-tooltip strong { display:block; font-weight:600; margin-bottom:2px; }
.fieldops-advanced-audit { border:1px solid var(--fo-border-card); border-radius:var(--fo-card-radius); background:var(--fo-card); overflow:hidden; }
.fieldops-advanced-audit > summary { cursor:pointer; padding:.72rem .8rem; display:flex; align-items:center; justify-content:space-between; gap:.75rem; color:var(--fo-deep); font-size:.8rem; font-weight:600; background:var(--fo-soft); }
.fieldops-advanced-audit > summary::after { content:'Open audit'; color:var(--fo-blue); font-size:.66rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; }
.fieldops-advanced-audit[open] > summary::after { content:'Hide audit'; }
.fieldops-help-note { border:1px solid var(--fo-border-card); border-radius:var(--fo-card-radius); background:var(--fo-blue-soft); color:var(--fo-deep); padding:0.7rem; font-size:0.75rem; font-weight:500; line-height:1.45; }
.fieldops-help-note strong { font-weight:600; }
.fieldops-drawer[data-fieldops-drawer="reviewDetail"] .fieldops-drawer-panel { width:min(940px, calc(100vw - 3rem)); }
.fieldops-drawer[data-fieldops-drawer="reviewDetail"] .fieldops-drawer-body { padding:.85rem; }
@media (max-width:1180px) {
    .fieldops-drawer[data-fieldops-drawer="reviewDetail"] .fieldops-drawer-panel { width:min(860px, calc(100vw - 1.25rem)); }
    .fieldops-review-summary { grid-template-columns:repeat(2,minmax(0,1fr)); }
    .fieldops-review-main-grid { grid-template-columns:1fr; }
    .fieldops-review-decision { position:static; }
}
@media (max-width:760px) {
    .fieldops-review-title,
    .fieldops-review-map-head,
    .fieldops-review-decision-head { display:grid; grid-template-columns:1fr; }
    .fieldops-review-summary,
    .fieldops-review-main-grid,
    .fieldops-review-decision .fieldops-form-grid { grid-template-columns:1fr; }
    .fieldops-review-map { height:280px; min-height:280px; }
    .fieldops-route-time-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
    .fieldops-route-time-controls { grid-template-columns:1fr; }
    .fieldops-drawer[data-fieldops-drawer="reviewDetail"] .fieldops-drawer-panel { width:100%; height:100dvh; }
    .fieldops-drawer[data-fieldops-drawer="reviewDetail"] .fieldops-drawer-body { padding:.75rem; }
}
@media (max-width:480px) {
    .fieldops-review-hero,
    .fieldops-review-decision { padding:.65rem; }
    .fieldops-review-map { height:250px; min-height:250px; }
    .fieldops-route-time-grid { grid-template-columns:1fr; }
}

.fieldops-drawer { position: fixed; inset: 0; z-index: var(--ems-drawer-z, 2600); display: none; }
.fieldops-drawer.open { display: block; }
.fieldops-drawer-backdrop { position: absolute; inset: 0; background: var(--ems-backdrop-bg); }
.fieldops-drawer-panel { position: absolute; top: 0; right: 0; width: min(760px, 100%); height: 100%; min-height: 0; background: var(--fo-card); border-left: 1px solid var(--fo-border-card); box-shadow: var(--fo-shadow-hover); display: grid; grid-template-rows: auto minmax(0, 1fr); overflow: hidden; }
.fieldops-drawer-panel > form { min-height: 0; height: 100%; display: grid; grid-template-rows: minmax(0, 1fr) auto; }
.fieldops-drawer-head,
.fieldops-drawer-foot { padding: 0.875rem 1rem; border-bottom: 1px solid var(--fo-border-light); display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem; background: var(--fo-card); }
.fieldops-drawer-foot { border-top: 1px solid var(--fo-border-light); border-bottom: 0; justify-content: flex-end; }
.fieldops-drawer-head h3 { margin: 0; color: var(--fo-deep); font-size: 0.9375rem; font-weight: 600; }
.fieldops-drawer-head p { margin: 0.25rem 0 0; color: var(--fo-muted); font-size: 0.75rem; font-weight: 500; }
.fieldops-drawer-body { min-height: 0; padding: 1rem; overflow-y: auto; overflow-x: hidden; overscroll-behavior: contain; }
.fieldops-toast { position: fixed; right: 1rem; bottom: 1rem; z-index: var(--ems-toast-z, 2800); display: none; max-width: min(420px, calc(100vw - 2rem)); border: 1px solid var(--fo-border-card); border-radius: var(--fo-control-radius); background: var(--fo-card); color: var(--fo-text); box-shadow: var(--fo-shadow-hover); padding: 0.75rem 0.9rem; font-size: 0.8125rem; font-weight: 500; }
.fieldops-toast.show { display: block; }
.fieldops-side-list,
.fieldops-card-body,
.fieldops-drawer-body { scrollbar-width: thin; scrollbar-color: var(--fo-border-control) transparent; }
.fieldops-side-list::-webkit-scrollbar,
.fieldops-card-body::-webkit-scrollbar,
.fieldops-drawer-body::-webkit-scrollbar { width: 6px; height: 6px; }
.fieldops-side-list::-webkit-scrollbar-track,
.fieldops-card-body::-webkit-scrollbar-track,
.fieldops-drawer-body::-webkit-scrollbar-track { background: transparent; }
.fieldops-side-list::-webkit-scrollbar-thumb,
.fieldops-card-body::-webkit-scrollbar-thumb,
.fieldops-drawer-body::-webkit-scrollbar-thumb { background: var(--fo-border-control); border-radius: 8px; }
.fieldops-side-list::-webkit-scrollbar-thumb:hover,
.fieldops-card-body::-webkit-scrollbar-thumb:hover,
.fieldops-drawer-body::-webkit-scrollbar-thumb:hover { background: var(--fo-border-control-hover); }
@media (max-width: 1180px) {
    .fieldops-stats,
    .fieldops-rule-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .fieldops-toolbar { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .fieldops-workspace { grid-template-columns: 1fr; }
    .fieldops-workspace > .fieldops-card { height: auto; min-height: 520px; }
}
@media (max-width: 760px) {
    .fieldops-head,
    .fieldops-rule-head { flex-direction: column; }
    .fieldops-head-main,
    .fieldops-stats,
    .fieldops-rule-grid,
    .fieldops-toolbar,
    .fieldops-detail-grid,
    .fieldops-form-grid,
    .fieldops-checks { grid-template-columns: 1fr; }
    .fieldops-actions,
    .fieldops-actions .fieldops-btn { width: 100%; }
    .fieldops-actions .fieldops-btn { justify-content: center; }
    .fieldops-drawer-panel { width: 100%; }
}

/* Phase 2A responsive hardening: employee mobile cards, manager drawer, review evidence */
@media (max-width: 560px) {
    .fieldops-page { padding: 0.75rem; }
    .fieldops-head { gap: 0.875rem; }
    .fieldops-head h2 { font-size: 1.2rem; }
    .fieldops-tabs { overflow-x: visible; gap: 0.375rem; padding-bottom: 0; scroll-snap-type: none; flex-wrap: wrap; }
    .fieldops-tab { min-width: 0; scroll-snap-align: none; }
    .fieldops-card-head { flex-direction: column; align-items: flex-start; }
    .fieldops-card-body { padding: 0.75rem; }
    .fieldops-table { min-width: 760px; }
    .fieldops-map-shell { min-height: 360px; }
    .fieldops-drawer-panel { width: 100%; border-radius: 0; max-height: 100dvh; }
    .fieldops-review-grid,
    .fieldops-review-two { grid-template-columns: 1fr; }
    .fieldops-review-actions { display: grid; grid-template-columns: 1fr; }
    .fieldops-review-actions .fieldops-btn { width: 100%; justify-content: center; }
    .fieldops-review-decision { margin-left: 0; margin-right: 0; }
}


/* Phase 2A+ full-page responsive hardening.
   Keeps admin tables usable on desktop, turns them into readable cards on mobile,
   and prevents drawer/map overflow on tablet/mobile screens. */
@media (max-width: 1280px) {
    .fieldops-page { max-width: 100%; }
    .fieldops-live-grid { grid-template-columns: minmax(0, 1fr); }
    .fieldops-map-card,
    .fieldops-live-list-card { height: auto; min-height: 420px; }
    .fieldops-live-list-card { min-height: 320px; }
}
@media (max-width: 980px) {
    .fieldops-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .fieldops-toolbar { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
    .fieldops-head { align-items: stretch; }
    .fieldops-actions { justify-content: flex-start; }
    .fieldops-drawer-panel { width: min(720px, 100%); }
    .fieldops-drawer[data-fieldops-drawer="reviewDetail"] .fieldops-drawer-panel { width: min(920px, 100%); }
}
@media (max-width: 700px) {
    .fieldops-page { gap: 0.75rem; }
    .fieldops-head { padding: 0.875rem; }
    .fieldops-head-main { grid-template-columns: 1fr; }
    .fieldops-hero-icon { width: 2.25rem; height: 2.25rem; }
    .fieldops-stats,
    .fieldops-toolbar,
    .fieldops-rule-grid,
    .fieldops-form-grid,
    .fieldops-detail-grid,
    .fieldops-review-grid,
    .fieldops-review-two { grid-template-columns: 1fr; }
    .fieldops-stat { min-height: 0; }
    .fieldops-tabs { display: flex; flex-wrap: wrap; overflow-x: visible; -webkit-overflow-scrolling: auto; scroll-snap-type: none; }
    .fieldops-tab { flex: 0 0 auto; scroll-snap-align: none; }
    .fieldops-card-head { padding: 0.8rem; }
    .fieldops-card-body { padding: 0.75rem; }
    .fieldops-workspace > .fieldops-card,
    .fieldops-map-card,
    .fieldops-live-list-card { height: auto; min-height: 0; }
    .fieldops-drawer-panel { width: 100%; max-width: 100%; height: 100dvh; border-left: 0; }
    .fieldops-drawer-head,
    .fieldops-drawer-foot { padding: 0.8rem; }
    .fieldops-drawer-body { padding: 0.8rem; }
    .fieldops-drawer-panel > form { grid-template-rows: minmax(0, 1fr) auto; }
    .fieldops-review-decision { position: static; margin: 0; padding: 0.8rem 0 0; box-shadow: none; border-top: 1px solid var(--fo-border-light); }
    .fieldops-review-actions { display: grid; grid-template-columns: 1fr; }
    .fieldops-review-actions .fieldops-btn { width: 100%; justify-content: center; }
    .fieldops-review-map { height: 320px; min-height: 320px; }
}
@media (max-width: 640px) {
    .fieldops-table-wrap { overflow: visible; }
    .fieldops-table { min-width: 0; width: 100%; border-collapse: separate; border-spacing: 0 0.625rem; }
    .fieldops-table thead { display: none; }
    .fieldops-table tbody,
    .fieldops-table tr,
    .fieldops-table td { display: block; width: 100%; }
    .fieldops-table tr { border: 1px solid var(--fo-border-card); border-radius: var(--fo-card-radius); background: var(--fo-card); box-shadow: var(--fo-shadow); overflow: hidden; }
    .fieldops-table td { position: relative; min-height: 2.65rem; padding: 0.7rem 0.75rem 0.7rem 7rem; border-bottom: 1px solid var(--fo-border-light); }
    .fieldops-table td:last-child { border-bottom: 0; }
    .fieldops-table td::before { position: absolute; left: 0.75rem; top: 0.78rem; width: 5.6rem; color: var(--fo-muted); font-size: 0.66rem; font-weight: 600; letter-spacing: 0.04em; text-transform: uppercase; content: 'Detail'; }
    .fieldops-table td:nth-child(1)::before { content: 'Item'; }
    .fieldops-table td:nth-child(2)::before { content: 'Person'; }
    .fieldops-table td:nth-child(3)::before { content: 'Info'; }
    .fieldops-table td:nth-child(4)::before { content: 'Status'; }
    .fieldops-table td:nth-child(5)::before { content: 'Action'; }
    .fieldops-table td:nth-child(6)::before { content: 'Action'; }
    .fieldops-row-actions { gap: 0.45rem; }
    .fieldops-icon-btn { width: 2.35rem; height: 2.35rem; }
    .fieldops-live-grid { gap: 0.75rem; }
    .fieldops-live-item { padding: 0.75rem; }
}
@media (max-width: 480px) {
    .fieldops-page { padding: 0.5rem; }
    .fieldops-stats { grid-template-columns: 1fr; }
    .fieldops-btn { width: 100%; }
    .fieldops-row-actions .fieldops-btn,
    .fieldops-row-actions .fieldops-icon-btn { width: 2.45rem; }
    .fieldops-table td { padding-left: 6.25rem; }
    .fieldops-table td::before { width: 4.95rem; }
    .fieldops-review-map { height: 280px; min-height: 280px; }
    .fieldops-review-title { display: grid; grid-template-columns: 1fr; }
    .fieldops-review-metric { padding: 0.7rem; }
    .fieldops-drawer-head h3 { font-size: 0.9rem; }
}

@media (max-width: 1180px) {
    .fo-overview-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .fo-overview-primary-grid { grid-template-columns: minmax(0, 1.45fr) minmax(17rem, 0.9fr); }
    .fo-work-filters { grid-template-columns:repeat(3,minmax(0,1fr)); }
    .fo-live-kpis { grid-template-columns:repeat(3,minmax(0,1fr)); }
}
@media (max-width: 900px) {
    .fo-overview-head { align-items: flex-start; flex-direction: column; }
    .fo-overview-head-actions { justify-content: flex-start; }
    .fo-overview-primary-grid,
    .fo-overview-secondary-grid { grid-template-columns: 1fr; }
    .fo-overview-map { min-height: 17rem; height: 17rem; }
    .fo-work-split { height:auto; min-height:0; grid-template-columns:1fr; overflow:visible; }
    .fo-work-list-panel { border-right:0; border-bottom:1px solid var(--fo-border-light); }
    .fo-work-list { max-height:24rem; }
    .fo-work-detail-panel { min-height:34rem; }
    .fo-live-head { align-items:flex-start; flex-direction:column; }
    .fo-live-head-controls { justify-content:flex-start; }
    .fo-live-workspace { min-height:0; grid-template-columns:1fr; overflow:visible; }
    .fo-live-map-panel { min-height:31rem; border-right:0; border-bottom:1px solid var(--fo-border-light); }
    .fo-live-side-panel { min-height:25rem; }
}
@media (max-width: 620px) {
    .fo-overview-head-actions { width: 100%; align-items: stretch; }
    .fo-overview-date { flex: 1 1 100%; }
    .fo-overview-head-actions .fieldops-btn { flex: 1 1 auto; }
    .fo-overview-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .fo-overview-kpi { min-height: 4.85rem; }
    .fo-overview-card-head { align-items: flex-start; }
    .fo-overview-card-head .fieldops-btn { min-height: 1.9rem; padding: 0.35rem 0.55rem; font-size: 0.7rem; }
    .fo-overview-map { min-height: 15rem; height: 15rem; }
    .fo-work-head { align-items:flex-start; flex-direction:column; }
    .fo-work-head-actions { width:100%; }
    .fo-work-head-actions .fieldops-btn { flex:1 1 auto; }
    .fo-work-filters { grid-template-columns:repeat(2,minmax(0,1fr)); }
    .fo-work-filter:first-child { grid-column:1 / -1; }
    .fo-work-detail-header { flex-direction:column; }
    .fo-work-detail-actions { justify-content:flex-start; }
    .fo-live-head-controls { width:100%; align-items:stretch; }
    .fo-live-filter { flex:1 1 100%; }
    .fo-live-head-controls .fieldops-btn { flex:1 1 auto; }
    .fo-live-kpis { grid-template-columns:repeat(2,minmax(0,1fr)); }
    .fo-live-map-panel { min-height:24rem; }
    .fo-live-map { min-height:24rem; }
}
@media (max-width: 390px) {
    .fo-overview-kpis { grid-template-columns: 1fr; }
    .fo-overview-head-actions .fieldops-btn { width: 100%; }
    .fo-work-filters,.fo-work-facts { grid-template-columns:1fr; }
    .fo-live-kpis,.fo-live-detail-grid { grid-template-columns:1fr; }
}

.fieldops-page[data-fieldops-page-mode="travelbudget"] > .fieldops-primary-nav,
.fieldops-page[data-fieldops-page-mode="travelbudget"] > [data-fieldops-filter-form],
.fieldops-page[data-fieldops-page-mode="travelbudget"] > .fieldops-tabs:not(.fieldops-primary-nav) { display:none; }
.fieldops-page[data-fieldops-page-mode="configs"] > .fieldops-primary-nav,
.fieldops-page[data-fieldops-page-mode="configs"] > .fieldops-stats,
.fieldops-page[data-fieldops-page-mode="configs"] > [data-fieldops-filter-form],
.fieldops-page[data-fieldops-page-mode="configs"] > .fieldops-tabs:not(.fieldops-primary-nav) { display:none; }
.fo-settings-head { display:flex; align-items:flex-end; justify-content:space-between; gap:1rem; padding:.15rem 0; }
.fo-settings-heading { min-width:0; }
.fo-settings-eyebrow { display:inline-flex; align-items:center; gap:.35rem; color:var(--fo-blue); font-size:.7rem; font-weight:600; letter-spacing:.04em; text-transform:uppercase; }
.fo-settings-eyebrow svg { width:.9rem; height:.9rem; }
.fo-settings-heading h2 { margin:.22rem 0 .18rem; color:var(--fo-deep); font-size:1.34rem; font-weight:650; letter-spacing:-.025em; }
.fo-settings-heading p { margin:0; color:var(--fo-muted); font-size:.81rem; line-height:1.5; }
.fo-settings-search { display:flex; align-items:center; gap:.45rem; min-width:min(100%,21rem); min-height:2.45rem; padding:0 .72rem; border:1px solid var(--fo-border-card); border-radius:var(--fo-control-radius); background:var(--fo-card); box-shadow:var(--fo-shadow); color:var(--fo-muted); }
.fo-settings-search:focus-within { border-color:var(--fo-blue); box-shadow:0 0 0 3px color-mix(in srgb, var(--fo-blue) 15%, transparent); }
.fo-settings-search input { width:100%; min-width:0; border:0; outline:0; background:transparent; color:var(--fo-deep); font:inherit; font-size:.8rem; }
.fo-settings-search input::placeholder { color:var(--fo-muted); }
.fo-settings-hub { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.75rem; min-width:0; }
.fo-settings-card { display:grid; grid-template-columns:auto minmax(0,1fr) auto; align-items:start; gap:.75rem; min-height:8.25rem; padding:.9rem; border:1px solid var(--fo-border-card); border-radius:var(--fo-card-radius); background:var(--fo-card); box-shadow:var(--fo-shadow); text-align:left; color:var(--fo-deep); font:inherit; cursor:pointer; transition:border-color .16s ease, transform .16s ease, box-shadow .16s ease; }
.fo-settings-card:hover { border-color:var(--fo-blue); box-shadow:var(--fo-shadow-hover); transform:translateY(-1px); }
.fo-settings-card:focus-visible { outline:2px solid var(--fo-blue); outline-offset:2px; }
.fo-settings-card[hidden] { display:none; }
.fo-settings-icon { display:grid; width:2.2rem; height:2.2rem; place-items:center; border-radius:var(--fo-control-radius); background:var(--fo-soft); color:var(--fo-blue); }
.fo-settings-icon svg { width:1.08rem; height:1.08rem; }
.fo-settings-copy h3 { margin:.05rem 0 .24rem; color:var(--fo-deep); font-size:.89rem; font-weight:650; line-height:1.3; }
.fo-settings-copy p { margin:0; color:var(--fo-muted); font-size:.74rem; line-height:1.48; }
.fo-settings-meta { display:block; margin-top:.55rem; color:var(--fo-deep); font-size:.7rem; font-weight:600; line-height:1.35; }
.fo-settings-chevron { color:var(--fo-muted); margin-top:.17rem; }
.fo-settings-empty { grid-column:1 / -1; min-height:8rem; display:grid; place-items:center; padding:1rem; border:1px dashed var(--fo-border-card); border-radius:var(--fo-card-radius); color:var(--fo-muted); text-align:center; font-size:.8rem; }
.fo-settings-info { display:grid; gap:.75rem; }
.fo-settings-info-section { display:none; }
.fo-settings-info-section.is-active { display:block; }
.fo-settings-info-section h4 { margin:0 0 .4rem; color:var(--fo-deep); font-size:.88rem; font-weight:650; }
.fo-settings-info-section p { margin:0; color:var(--fo-muted); font-size:.79rem; line-height:1.55; }
.fo-settings-facts { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.5rem; margin-top:.75rem; }
.fo-settings-fact { padding:.62rem; border:1px solid var(--fo-border-light); border-radius:var(--fo-control-radius); background:var(--fo-soft); }
.fo-settings-fact span { display:block; color:var(--fo-muted); font-size:.66rem; }
.fo-settings-fact strong { display:block; margin-top:.15rem; color:var(--fo-deep); font-size:.76rem; font-weight:600; }
@media (max-width:760px) { .fo-settings-head { align-items:stretch; flex-direction:column; } .fo-settings-search { min-width:0; width:100%; } .fo-settings-hub { grid-template-columns:1fr; } }
@media (max-width:480px) { .fo-settings-card { grid-template-columns:auto minmax(0,1fr); } .fo-settings-chevron { display:none; } .fo-settings-facts { grid-template-columns:1fr; } }
.fo-claims-page { display:grid; gap:.75rem; min-width:0; }
.fo-claims-header { display:flex; align-items:flex-end; justify-content:space-between; gap:1rem; padding:.15rem 0; }
.fo-eyebrow { display:inline-flex; align-items:center; gap:.35rem; color:var(--fo-blue); font-size:.68rem; font-weight:600; letter-spacing:.04em; text-transform:uppercase; }
.fo-eyebrow svg { width:.9rem; height:.9rem; }
.fo-claims-header h2 { margin:.15rem 0; color:var(--fo-deep); font-size:1.22rem; font-weight:650; }
.fo-claims-header p { margin:0; color:var(--fo-muted); font-size:.78rem; line-height:1.45; }
.fo-claims-header-actions { display:flex; align-items:flex-end; justify-content:flex-end; gap:.45rem; flex-wrap:wrap; }
.fo-claims-header-actions label { display:grid; gap:.18rem; min-width:8rem; color:var(--fo-muted); font-size:.65rem; font-weight:600; letter-spacing:.02em; }
.fo-claims-header-actions input,.fo-claims-header-actions select { min-height:2.25rem; border:1px solid var(--fo-border-control); border-radius:var(--fo-control-radius); background:var(--fo-control); color:var(--fo-deep); padding:0 .55rem; font:inherit; font-size:.76rem; }
.fo-claims-header-actions .fieldops-btn { min-height:2.25rem; padding:.35rem .65rem; font-size:.75rem; }
.fo-claims-summary { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:.5rem; }
.fo-claims-summary > div { min-height:4.4rem; display:grid; align-content:center; gap:.18rem; padding:.6rem .72rem; border:1px solid var(--fo-border-card); border-radius:var(--fo-card-radius); background:var(--fo-card); box-shadow:var(--fo-shadow); }
.fo-claims-summary span { color:var(--fo-muted); font-size:.67rem; font-weight:600; letter-spacing:.025em; text-transform:uppercase; }
.fo-claims-summary strong { color:var(--fo-deep); font-size:.98rem; font-weight:650; }
.fo-claims-grid { display:grid; grid-template-columns:minmax(16rem,.82fr) minmax(22rem,1.08fr) minmax(18rem,.94fr); min-height:clamp(33rem,62vh,43rem); gap:.75rem; min-width:0; }
.fo-claims-grid > .fieldops-card { min-width:0; min-height:0; display:flex; flex-direction:column; overflow:hidden; }
.fo-claims-tabs,.fo-claims-detail-tabs { display:flex; gap:.1rem; padding:.45rem .65rem 0; border-bottom:1px solid var(--fo-border-light); background:var(--fo-card); overflow-x:auto; }
.fo-claims-tabs button,.fo-claims-detail-tabs button { flex:0 0 auto; border:0; border-bottom:2px solid transparent; border-radius:0; background:transparent; color:var(--fo-muted); cursor:pointer; padding:.45rem .5rem; font:inherit; font-size:.73rem; font-weight:600; }
.fo-claims-tabs button.is-active,.fo-claims-detail-tabs button.is-active { border-bottom-color:var(--fo-blue); color:var(--fo-blue); }
.fo-claims-list { display:grid; align-content:start; gap:.45rem; min-height:0; max-height:100%; overflow:auto; padding-right:.1rem; }
.fo-claim-row { width:100%; display:grid; gap:.35rem; border:1px solid var(--fo-border-light); border-radius:var(--fo-control-radius); background:var(--fo-soft); color:var(--fo-text); padding:.65rem; text-align:left; cursor:pointer; font:inherit; }
.fo-claim-row:hover,.fo-claim-row.is-selected { border-color:var(--fo-border-control-hover); background:var(--fo-control-hover); }
.fo-claim-row-head,.fo-claim-row-meta { display:flex; align-items:flex-start; justify-content:space-between; gap:.5rem; }
.fo-claim-row strong { color:var(--fo-deep); font-size:.78rem; font-weight:650; line-height:1.3; }
.fo-claim-row small,.fo-claim-row-meta { color:var(--fo-muted); font-size:.68rem; font-weight:500; line-height:1.4; }
.fo-claims-map { flex:1 1 auto; min-height:18rem; background:var(--fo-soft); }
.fo-claims-map .leaflet-container { width:100%; height:100%; background:var(--fo-soft); }
.fo-claims-map-facts { display:flex; gap:.5rem; flex-wrap:wrap; padding:.55rem .7rem; border-top:1px solid var(--fo-border-light); color:var(--fo-muted); font-size:.68rem; font-weight:500; }
.fo-claims-detail-card .fieldops-card-body { overflow:auto; }
.fo-claims-facts { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.5rem; }
.fo-claims-fact { display:grid; gap:.16rem; min-width:0; padding:.55rem; border:1px solid var(--fo-border-light); border-radius:var(--fo-control-radius); background:var(--fo-soft); }
.fo-claims-fact span { color:var(--fo-muted); font-size:.62rem; font-weight:600; letter-spacing:.03em; text-transform:uppercase; }
.fo-claims-fact strong { color:var(--fo-deep); font-size:.75rem; font-weight:600; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.fo-claims-detail-section { display:grid; gap:.6rem; }
.fo-claims-detail-section h4 { margin:0; color:var(--fo-deep); font-size:.8rem; font-weight:650; }
.fo-claims-detail-section p { margin:0; color:var(--fo-muted); font-size:.72rem; line-height:1.45; }
.fo-claims-adjust { display:grid; grid-template-columns:minmax(0,1fr) 6rem; gap:.4rem; align-items:end; padding:.55rem; border:1px solid var(--fo-border-light); border-radius:var(--fo-control-radius); background:var(--fo-soft); }
.fo-claims-adjust label { display:grid; gap:.18rem; color:var(--fo-muted); font-size:.65rem; font-weight:600; }
.fo-claims-adjust input { min-height:2rem; border:1px solid var(--fo-border-control); border-radius:var(--fo-control-radius); background:var(--fo-control); color:var(--fo-deep); padding:0 .45rem; font:inherit; font-size:.74rem; }
.fo-claims-finance-boundary { display:flex; align-items:flex-start; gap:.42rem; margin:0; padding:.55rem .7rem; border:1px solid var(--fo-border-light); border-radius:var(--fo-control-radius); background:var(--fo-soft); color:var(--fo-muted); font-size:.7rem; line-height:1.4; }
.fo-claims-finance-boundary svg { flex:0 0 auto; width:.9rem; height:.9rem; color:var(--fo-blue); }
@media (max-width:1200px) { .fo-claims-grid { grid-template-columns:minmax(15rem,.85fr) minmax(22rem,1.15fr); } .fo-claims-detail-card { grid-column:1 / -1; min-height:24rem !important; } .fo-claims-header { align-items:flex-start; flex-direction:column; } .fo-claims-header-actions { justify-content:flex-start; } }
@media (max-width:820px) { .fo-claims-grid { grid-template-columns:1fr; min-height:0; } .fo-claims-grid > .fieldops-card { min-height:26rem; } .fo-claims-summary { grid-template-columns:repeat(2,minmax(0,1fr)); } .fo-claims-header-actions { width:100%; } .fo-claims-header-actions label { flex:1 1 9rem; } }
@media (max-width:520px) { .fo-claims-summary { grid-template-columns:1fr 1fr; } .fo-claims-header-actions .fieldops-btn { flex:1 1 auto; } .fo-claims-facts { grid-template-columns:1fr; } }

/* Option A visual alignment: premium, responsive, token-driven manager workspace. */
.fieldops-page{font-family:"Outfit",system-ui,sans-serif;max-width:100%;min-width:0;overflow-x:clip}
.fieldops-page *{box-sizing:border-box}
.fieldops-page .fieldops-panel{min-width:0}
.fieldops-page .fo-overview-head,.fieldops-page .fo-work-head,.fieldops-page .fo-live-head,.fieldops-page .fo-settings-head{padding:5px 1px 14px;border-bottom:1px solid var(--fo-border-light);margin-bottom:14px}
.fieldops-page .fo-overview-heading h2,.fieldops-page .fo-work-head h2,.fieldops-page .fo-live-head h2,.fieldops-page .fo-settings-heading h2{font-size:clamp(20px,2vw,26px);font-weight:650;letter-spacing:-.03em;color:var(--fo-deep)}
.fieldops-page .fo-overview-heading p,.fieldops-page .fo-work-head p,.fieldops-page .fo-live-heading p,.fieldops-page .fo-settings-heading p{line-height:1.5}
.fieldops-page .fieldops-btn{border-radius:6px;font-weight:550;transition:background .15s ease,border-color .15s ease}
.fieldops-page .fieldops-btn.primary{color:var(--ems-on-primary)}
.fieldops-page .fo-overview-kpis{grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.fieldops-page .fo-overview-kpi,.fieldops-page .fo-live-kpi{padding:15px 16px;min-height:92px;border-radius:8px;box-shadow:none}
.fieldops-page .fo-overview-kpi-copy strong,.fieldops-page .fo-live-kpi-copy strong{font-size:25px;letter-spacing:-.035em;font-weight:650}
.fieldops-page .fo-overview-primary-grid{grid-template-columns:minmax(0,1.55fr) minmax(280px,.88fr);gap:14px}
.fieldops-page .fo-overview-secondary-grid{gap:14px}
.fieldops-page .fo-overview-card,.fieldops-page .fo-overview-team,.fieldops-page .fo-live-workspace,.fieldops-page .fo-work-split,.fieldops-page .fo-settings-card{border-radius:8px;box-shadow:none}
.fieldops-page .fo-overview-card-head{padding:15px 16px;min-height:65px}
.fieldops-page .fo-overview-card-head h3,.fieldops-page .fo-work-panel-head h3,.fieldops-page .fo-live-panel-head h3{font-size:14px;font-weight:650}
.fieldops-page .fo-overview-map{min-height:330px;height:330px}
.fieldops-page .fo-overview-attention-item,.fieldops-page .fo-overview-activity-item{padding:13px 16px}
.fieldops-page .fo-work-filters{gap:10px;padding:12px;border:1px solid var(--fo-border-card);background:var(--fo-card);border-radius:8px}
.fieldops-page .fo-work-status-tabs{margin:12px 0 10px}
.fieldops-page .fo-work-split{grid-template-columns:minmax(0,1fr);height:auto}
.fieldops-page .fo-work-list{max-height:none}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-record{display:grid;gap:.875rem}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-record-hero{display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;padding:1rem 1.1rem;border:1px solid var(--fo-border-card);border-radius:8px;background:var(--fo-card)}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-record-title{min-width:0;display:grid;gap:.2rem}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-record-kicker{margin:0;color:var(--fo-primary);font-size:.6875rem;font-weight:600;letter-spacing:.055em;text-transform:uppercase}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-record-title h2{margin:0;display:flex;align-items:center;gap:.55rem;flex-wrap:wrap;color:var(--fo-deep);font-size:clamp(1.2rem,2vw,1.45rem);font-weight:600;letter-spacing:-.02em;line-height:1.2}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-record-title span{color:var(--fo-muted);font-size:.78rem;line-height:1.4}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-record-actions{display:flex;justify-content:flex-end;gap:.45rem;flex-wrap:wrap}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-record-back{display:inline-flex;align-items:center;gap:.35rem;margin:0 0 .55rem;border:0;background:transparent;color:var(--fo-primary);padding:0;cursor:pointer;font:inherit;font-size:.75rem;font-weight:600}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-record-back svg{width:.9rem;height:.9rem}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-work-detail-tabs{border:1px solid var(--fo-border-card);border-bottom:0;border-radius:8px 8px 0 0;background:var(--fo-card);padding:0 .75rem}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-work-detail-tab{min-height:2.6rem;font-size:.75rem}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-record-body{border:1px solid var(--fo-border-card);border-radius:0 0 8px 8px;background:var(--fo-card);padding:1rem}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-work-facts{grid-template-columns:repeat(4,minmax(0,1fr))}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-work-fact{background:var(--fo-soft);border-radius:8px}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-work-copy-block,.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-work-timeline-item{border-radius:8px}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-work-location-map{height:22rem;border-radius:8px}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-review{display:grid;gap:.75rem;padding:1rem 1.1rem;border:1px solid var(--fo-border-card);border-radius:8px;background:var(--fo-card)}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-review-head{display:grid;gap:.15rem}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-review-head h3{margin:0;color:var(--fo-deep);font-size:.95rem;font-weight:600}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-review-head span{color:var(--fo-muted);font-size:.75rem;line-height:1.4}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-review-warning{margin:0;padding:.7rem .8rem;border-radius:8px;background:var(--fo-orange-soft);color:var(--fo-deep);font-size:.75rem;line-height:1.45}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-review-warning.is-clear{background:var(--fo-green-soft)}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-review-statement{display:grid;gap:.2rem;padding:.7rem .8rem;border:1px solid var(--fo-border-light);border-radius:8px;background:var(--fo-soft)}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-review-statement span,.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-review-field > span{color:var(--fo-muted);font-size:.65rem;font-weight:600;letter-spacing:.035em;text-transform:uppercase}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-review-statement p{margin:0;color:var(--fo-deep);font-size:.75rem;line-height:1.45;white-space:pre-line}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-review-field{display:grid;gap:.35rem}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-review-field textarea{width:100%;min-height:5.5rem;box-sizing:border-box;border:1px solid var(--fo-border-control);border-radius:8px;background:var(--fo-control);color:var(--fo-text);font:inherit;font-size:.78rem;line-height:1.45;padding:.65rem .75rem;resize:vertical}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-review-field textarea:focus{outline:none;border-color:var(--ems-border-focus)}
.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-review-actions{display:flex;flex-wrap:wrap;gap:.45rem}
@media(max-width:680px){.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-review-actions .fieldops-btn{flex:1 1 auto}}
@media(max-width:980px){.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-record-hero{flex-direction:column}.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-work-facts{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:680px){.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-work-facts{grid-template-columns:1fr}.fieldops-page[data-fieldops-page-mode="workdetail"] .fo-work-location-map{height:16rem}}
.fieldops-page .fo-work-list-columns{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(130px,.9fr) minmax(95px,.7fr);gap:12px;padding:9px 16px;border-bottom:1px solid var(--fo-border-light);font-size:11px;font-weight:600;letter-spacing:.02em;color:var(--fo-muted);background:var(--fo-soft)}
.fieldops-page .fo-work-list-item{grid-template-columns:minmax(0,1.6fr) minmax(130px,.9fr) minmax(95px,.7fr);align-items:center;gap:12px}
.fieldops-page .fo-work-list-icon{display:none}
.fieldops-page .fo-work-list-owner{min-width:0;display:grid;gap:5px}
.fieldops-page .fo-work-list-owner strong{overflow:hidden;white-space:nowrap;text-overflow:ellipsis;color:var(--fo-deep);font-size:12px;font-weight:550}
.fieldops-page .fo-work-list-owner small{overflow:hidden;white-space:nowrap;text-overflow:ellipsis;color:var(--fo-muted);font-size:11px}
.fieldops-page .fo-work-list-state{min-width:0}
.fieldops-page .fo-work-list-state .fieldops-badge{max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.fieldops-page .fo-work-list-item{padding:15px 16px;transition:background .15s ease}
.fieldops-page .fo-work-list-item:hover{background:var(--fo-soft)}
.fieldops-page .fo-live-workspace{grid-template-columns:minmax(0,1.75fr) minmax(270px,.9fr)}
.fieldops-page .fo-settings-hub{grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
.fieldops-page .fo-settings-card{min-height:150px;padding:17px}
.fieldops-page .fo-claims-grid{grid-template-columns:minmax(230px,.85fr) minmax(0,1.2fr) minmax(250px,.95fr)}
.fieldops-page :is(button,a,input,select,textarea):focus-visible{outline:2px solid var(--fo-primary);outline-offset:2px}
@media(max-width:1250px){.fieldops-page .fo-settings-hub{grid-template-columns:repeat(2,minmax(0,1fr))}.fieldops-page .fo-claims-grid{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}.fieldops-page .fo-claims-detail-card{grid-column:1/-1}}
@media(max-width:980px){.fieldops-page .fo-overview-primary-grid,.fieldops-page .fo-overview-secondary-grid{grid-template-columns:1fr}.fieldops-page .fo-work-split,.fieldops-page .fo-live-workspace{grid-template-columns:1fr;height:auto;min-height:0}.fieldops-page .fo-work-list{max-height:400px}.fieldops-page .fo-work-list-columns{display:none}.fieldops-page .fo-work-list-item{grid-template-columns:minmax(0,1fr) minmax(110px,.7fr) auto}.fieldops-page .fo-work-list-owner{display:none}.fieldops-page .fo-overview-map{height:300px;min-height:300px}.fieldops-page .fo-live-map-panel{min-height:370px}}
@media(max-width:680px){.fieldops-page{padding:10px}.fieldops-page .fo-overview-kpis,.fieldops-page .fo-live-kpis{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.fieldops-page .fo-overview-kpi,.fieldops-page .fo-live-kpi{padding:12px;min-height:80px}.fieldops-page .fo-overview-map{height:245px;min-height:245px}.fieldops-page .fo-overview-head-actions,.fieldops-page .fo-work-head-actions{width:100%;display:flex;flex-wrap:wrap}.fieldops-page .fo-work-filters{grid-template-columns:repeat(2,minmax(0,1fr))}.fieldops-page .fo-work-split{display:flex;flex-direction:column}.fieldops-page .fo-work-list-panel{max-height:340px}.fieldops-page .fo-work-detail-panel{min-height:0}.fieldops-page .fo-settings-hub,.fieldops-page .fo-claims-grid{grid-template-columns:1fr}.fieldops-page .fo-settings-card{min-height:110px}.fieldops-page .fo-work-head-actions .fieldops-btn{flex:1}.fieldops-page .fo-overview-activity-item,.fieldops-page .fo-overview-attention-item{grid-template-columns:1fr;gap:6px}}
@media(max-width:430px){.fieldops-page .fo-overview-kpis,.fieldops-page .fo-live-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.fieldops-page .fo-overview-kpi-copy strong,.fieldops-page .fo-live-kpi-copy strong{font-size:21px}.fieldops-page .fo-work-filters{grid-template-columns:1fr}}
.fieldops-page[data-fieldops-page-mode="fieldwork"] .fo-work-list-panel,.fieldops-page[data-fieldops-page-mode="fieldwork"] .fo-work-list{max-height:none}
@media (max-width: 760px) {
  .fieldops-page { padding: 10px; overflow-x: clip; }
  .fieldops-page .fieldops-head,
  .fieldops-page .fo-overview-head,
  .fieldops-page .fo-work-head,
  .fieldops-page .fo-live-head,
  .fieldops-page .fo-settings-head,
  .fieldops-page .fo-claims-header,
  .fieldops-page .fo-overview-card-head {
    align-items: stretch;
    flex-direction: column;
  }
  .fieldops-page .fieldops-actions,
  .fieldops-page .fo-overview-head-actions,
  .fieldops-page .fo-work-head-actions,
  .fieldops-page .fo-live-head-controls,
  .fieldops-page .fo-claims-header-actions,
  .fieldops-page .fo-settings-search {
    width: 100%;
    justify-content: stretch;
  }
  .fieldops-page .fieldops-actions .fieldops-btn,
  .fieldops-page .fo-overview-head-actions .fieldops-btn,
  .fieldops-page .fo-work-head-actions .fieldops-btn,
  .fieldops-page .fo-live-head-controls .fieldops-btn {
    flex: 1 1 auto;
  }
  .fieldops-page .fo-overview-date,
  .fieldops-page .fo-live-filter,
  .fieldops-page .fieldops-toolbar,
  .fieldops-page .fo-work-filters { width: 100%; min-width: 0; }
  .fieldops-page .fieldops-toolbar,
  .fieldops-page .fo-work-filters,
  .fieldops-page .fieldops-stats,
  .fieldops-page .fo-overview-kpis,
  .fieldops-page .fo-live-kpis,
  .fieldops-page .fo-overview-primary-grid,
  .fieldops-page .fo-overview-secondary-grid,
  .fieldops-page .fo-work-split,
  .fieldops-page .fo-live-workspace,
  .fieldops-page .fo-settings-hub,
  .fieldops-page .fo-claims-grid,
  .fieldops-page .fo-claims-summary,
  .fieldops-page .fo-work-facts,
  .fieldops-page[data-fieldops-page-mode="workdetail"] .fo-work-facts {
    grid-template-columns: 1fr;
  }
  .fieldops-page .fo-overview-kpis,
  .fieldops-page .fo-live-kpis,
  .fieldops-page .fieldops-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .fieldops-page .fo-work-list-columns { display: none; }
  .fieldops-page .fo-work-list-item {
    grid-template-columns: minmax(0, 1fr);
    align-items: start;
    gap: 6px;
  }
  .fieldops-page .fo-work-list-owner { display: grid; }
  .fieldops-page .fo-overview-map,
  .fieldops-page .fo-live-map,
  .fieldops-page .fo-work-location-map { height: 220px; min-height: 220px; }
  .fieldops-page .fieldops-drawer-panel,
  .fieldops-page .fieldops-drawer[data-fieldops-drawer="reviewDetail"] .fieldops-drawer-panel {
    width: 100%;
    max-width: 100vw;
    border-left: 0;
  }
  .fieldops-page .fieldops-table-wrap,
  .fieldops-page .fieldops-table-scroll { max-width: 100%; overflow-x: auto; }
  .fieldops-page .fieldops-btn { min-height: 40px; }
}
</style>

    <?php if ($fieldOperationsPageMode === 'workdetail'): ?>
    <link rel="stylesheet" href="<?= base_url('HRMS_Assets/css/field-operations-v1-assignment-workspace.css'); ?>?v=20261207map2" />
    <?php elseif ($fieldOperationsPageMode === 'fieldwork'): ?>
    <header class="fo-work-head fwr-icl-hero">
        <div class="fo-work-head-main fwr-icl-hero-copy">
            <span class="fo-work-head-icon fwr-icl-hero-icon" aria-hidden="true"><i data-lucide="briefcase-business"></i></span>
            <div>
                <p class="fo-work-crumb fwr-icl-kicker">HRMS / Field Operations / Field Work</p>
                <div class="fwr-icl-title-row">
                    <h2>Field Work</h2>
                    <span class="fwr-icl-chip info"><i data-lucide="circle"></i> Register</span>
                </div>
                <p>Manage assignments, employees, schedules and field progress.</p>
            </div>
        </div>
        <div class="fo-work-head-actions fwr-icl-hero-actions">
            <button type="button" class="fieldops-btn fwr-icl-btn" data-fieldops-action="reload"><i data-lucide="refresh-cw"></i>Refresh</button>
            <?php if ($canCreateAssignments): ?>
            <a class="fieldops-btn primary fwr-icl-btn" href="#field-operations-new-assignment" data-route="field-operations-new-assignment"><i data-lucide="plus"></i>New Assignment</a>
            <?php elseif ($isFieldAgent || $canManageFieldOps): ?>
            <button type="button" class="fieldops-btn primary fwr-icl-btn" data-fieldops-open="selfAssignment"><i data-lucide="plus"></i>New Assignment</button>
            <?php endif; ?>
        </div>
    </header>
    <?php elseif ($fieldOperationsPageMode === 'newassignment'): ?>
    <header class="fo-work-head">
        <div class="fo-work-head-main">
            <span class="fo-work-head-icon" aria-hidden="true"><i data-lucide="plus-circle"></i></span>
            <div>
                <p class="fo-work-crumb">HRMS / Field Operations / Field Work</p>
                <h2>New Assignment</h2>
                <p>Create a field assignment with employee, destination, schedule and work rules.</p>
            </div>
        </div>
        <div class="fo-work-head-actions">
            <a class="fieldops-btn" href="#field-operations-field-work" data-route="field-operations-field-work"><i data-lucide="arrow-left"></i>Back to Field Work</a>
        </div>
    </header>
    <?php elseif ($fieldOperationsPageMode === 'live'): ?>
    <header class="fo-live-head">
        <div class="fo-live-heading">
            <p class="fo-live-crumb">HRMS / Field Operations / Live Tracking</p>
            <h2>Live Tracking</h2>
            <p>Real-time view of field employee locations and activity.</p>
        </div>
        <div class="fo-live-head-controls">
            <span class="fo-live-state" data-fo-live-state>Live data &middot; refreshes every 20s</span>
            <label class="fo-live-filter"><span>Team member</span><select data-fo-live-employee-filter aria-label="Filter live tracking by field employee"><option value="">All field employees</option></select></label>
            <button type="button" class="fieldops-btn" data-fieldops-live-refresh><i data-lucide="refresh-cw"></i>Refresh map</button>
        </div>
    </header>
    <?php elseif ($fieldOperationsPageMode === 'configs'): ?>
    <header class="fo-settings-head">
        <span class="fo-set-head-icon"><i data-lucide="sliders-horizontal"></i></span>
        <div class="fo-settings-heading">
            <span class="fo-settings-eyebrow">HRMS / Field Operations</span>
            <h2>Field Operations Settings</h2>
            <p>Manage configuration for field operations, including field-team rules, operational defaults, and existing policies.</p>
        </div>
        <label class="fo-settings-search"><i data-lucide="search"></i><input type="search" data-fo-settings-search placeholder="Search settings" aria-label="Search Field Operations settings"></label>
    </header>
    <?php elseif ($fieldOperationsPageMode === 'overview'): ?>
    <?php /* Overview uses .fo-command-hero inside the Command Center panel — no legacy fieldops-head. */ ?>
    <?php else: ?>
    <header class="fieldops-head">
        <div class="fieldops-head-main">
            <span class="fieldops-hero-icon"><i data-lucide="route"></i></span>
            <div class="fieldops-hero-text">
                <p class="fieldops-eyebrow">HRMS / Field Operations</p>
                <h2><?= hrms_field_e($fieldOperationsHeading[0]); ?></h2>
                <p><?= hrms_field_e($fieldOperationsHeading[1]); ?></p>
            </div>
        </div>
        <div class="fieldops-actions">
            <button type="button" class="fieldops-btn" data-fieldops-action="reload"><i data-lucide="refresh-cw"></i>Refresh</button>
            <?php if ($showFieldTeamTab): ?><button type="button" class="fieldops-btn" data-fieldops-tab-go="fieldteam"><i data-lucide="users"></i>Field Team</button><?php endif; ?>
            <?php if ($canCreateAssignments): ?><button type="button" class="fieldops-btn primary" data-fieldops-open="assignment"><i data-lucide="plus-circle"></i>New Assignment</button><?php elseif ($isFieldAgent): ?><button type="button" class="fieldops-btn primary" data-fieldops-open="selfAssignment"><i data-lucide="plus-circle"></i>New Visit</button><?php endif; ?>
            <?php if ($canManageFieldOps): ?><button type="button" class="fieldops-btn" data-fieldops-open="workType"><i data-lucide="settings-2"></i>Work Type</button><?php endif; ?>
        </div>
    </header>
    <?php endif; ?>

    <?php if (!in_array($fieldOperationsPageMode, array('overview', 'fieldwork', 'live'), true)): ?>
    <nav class="fieldops-tabs fieldops-primary-nav" aria-label="Field Operations workspaces">
        <a class="fieldops-tab<?= $fieldOperationsPageMode === 'overview' ? ' active' : ''; ?>" href="#field-operations-overview" data-route="field-operations-overview"><i data-lucide="layout-dashboard"></i>Overview</a>
        <a class="fieldops-tab<?= $fieldOperationsPageMode === 'fieldwork' ? ' active' : ''; ?>" href="#field-operations-field-work" data-route="field-operations-field-work"><i data-lucide="briefcase-business"></i>Field Work</a>
        <?php if ($showTravelBudgetTab || $isFieldAgent): ?><a class="fieldops-tab<?= $fieldOperationsPageMode === 'travelbudget' ? ' active' : ''; ?>" href="#field-operations-travel-claims" data-route="field-operations-travel-claims"><i data-lucide="wallet-cards"></i>Expense Claims</a><?php endif; ?>
        <?php if ($canConfigureProfiles): ?><a class="fieldops-tab<?= $fieldOperationsPageMode === 'configs' ? ' active' : ''; ?>" href="#field-operations-settings" data-route="field-operations-settings"><i data-lucide="settings-2"></i>Settings</a><?php endif; ?>
    </nav>

    <?php if ($fieldOperationsPageMode !== 'workdetail'): ?>
    <section class="fieldops-stats" aria-label="Field operations summary">
        <article class="fieldops-stat"><div><span>Today</span><strong data-stat="today_assignments"><?= (int) ($stats['today_assignments'] ?? 0); ?></strong><small>Assigned visits</small></div><em class="fieldops-stat-icon blue"><i data-lucide="calendar-check"></i></em></article>
        <article class="fieldops-stat"><div><span>Open</span><strong data-stat="open_assignments"><?= (int) ($stats['open_assignments'] ?? 0); ?></strong><small>Needs action</small></div><em class="fieldops-stat-icon green"><i data-lucide="list-checks"></i></em></article>
        <article class="fieldops-stat"><div><span>Tracking Active</span><strong data-stat="tracking_active"><?= (int) ($stats['tracking_active'] ?? 0); ?></strong><small>Live sessions</small></div><em class="fieldops-stat-icon purple"><i data-lucide="navigation"></i></em></article>
        <article class="fieldops-stat"><div><span>Pending Review</span><strong data-stat="pending_review"><?= (int) ($stats['pending_review'] ?? 0); ?></strong><small>Manager queue</small></div><em class="fieldops-stat-icon orange"><i data-lucide="clipboard-check"></i></em></article>
        <article class="fieldops-stat"><div><span>Field Profiles</span><strong data-stat="field_profiles"><?= (int) ($stats['field_profiles'] ?? 0); ?></strong><small>Configured employees</small></div><em class="fieldops-stat-icon cyan"><i data-lucide="users-round"></i></em></article>
    </section>
    <?php endif; ?>

    <form class="fieldops-toolbar" data-fieldops-filter-form>
        <div class="fieldops-field">
            <label>Search assignments</label>
            <input type="search" data-fieldops-filter="q" placeholder="Search title, employee, site, assignment no..." aria-label="Search assignment">
        </div>
        <div class="fieldops-field">
            <label>Date</label>
            <input type="date" data-fieldops-filter="date" value="<?= date('Y-m-d'); ?>">
        </div>
        <div class="fieldops-field">
            <label>Status</label>
            <select data-fieldops-filter="status"><option value="">All status</option><option value="assigned">Assigned</option><option value="tracking_active">Tracking Active</option><option value="submitted,manager_review">Pending Review</option><option value="approved,completed">Completed</option></select>
        </div>
        <div class="fieldops-actions">
            <button type="button" class="fieldops-btn" data-fieldops-action="reload"><i data-lucide="refresh-cw"></i>Refresh</button>
        </div>
    </form>

    <nav class="fieldops-tabs" aria-label="Field operations tabs">
        <?php if ($isFieldAgent || $canManageFieldOps): ?><a class="fieldops-tab" href="#field-operations-my-work" data-route="field-operations-my-work">My Field Work</a><?php endif; ?>
        <?php if ($showFieldTeamTab): ?><button type="button" class="fieldops-tab" data-fieldops-tab="fieldteam">Field Team</button><?php endif; ?>
        <?php if ($showAssignmentsTab): ?><button type="button" class="fieldops-tab" data-fieldops-tab="assignments">Assignments</button><?php endif; ?>
        <?php if ($canConfigureProfiles): ?><button type="button" class="fieldops-tab" data-fieldops-tab="configs">Field Profiles</button><?php endif; ?>
        <?php if ($showTravelBudgetTab): ?><a class="fieldops-tab" href="#field-operations-travel-claims" data-route="field-operations-travel-claims">Expense Claims</a><?php endif; ?>
        <?php if ($canManageFieldOps): ?><button type="button" class="fieldops-tab" data-fieldops-tab="worktypes">Work Types</button><?php endif; ?>
        <button type="button" class="fieldops-tab" data-fieldops-tab="history">History / Work Proof</button>
        <?php if ($canReviewFieldOps): ?><button type="button" class="fieldops-tab" data-fieldops-tab="review">Review Queue</button><?php endif; ?>
    </nav>
    <?php endif; ?>

    <?php
    // These cards reuse the already-authorized V1 assignment result. No demo record
    // is inserted into the underlying models, Tracking APIs or database.
    $overviewWorkCards = array();
    foreach ($assignments as $workRow) {
        if (!is_array($workRow)) continue;
        $workDate = substr((string) ($workRow['assignment_date'] ?? ''), 0, 10);
        if ($workDate !== $overviewSelectedDate) continue;
        $overviewWorkCards[] = $workRow;
        if (count($overviewWorkCards) >= 5) break;
    }
    ?>
    <section class="fo-overview fo-command fieldops-panel" data-fieldops-panel="overview" aria-label="Field Command Center">
      <header class="fo-command-hero" data-fo-overview-hero>
        <div class="fo-command-hero-copy">
          <p class="fo-command-hero-crumb">HRMS / FIELD OPERATIONS / OVERVIEW</p>
          <div class="fo-command-hero-title-row">
            <span class="fo-command-hero-icon" aria-hidden="true"><i data-lucide="map-pinned"></i></span>
            <div class="fo-command-hero-titles">
              <h2>Field Command Center</h2>
              <p>Monitor your field team, locations, assignments and activity.</p>
            </div>
          </div>
        </div>
        <div class="fo-command-hero-status" data-fo-overview-monitor-status data-state="loading" aria-live="polite">
          <span class="fo-command-hero-status-dot" aria-hidden="true"></span>
          <span data-fo-overview-monitor-label>Checking field locations…</span>
        </div>
      </header>
      <div class="fo-command-workspace">
        <header class="fo-overview-head fo-stage-toolbar" data-fo-overview-toolbar>
          <button type="button" class="fo-stage-team-toggle" data-fo-overview-roster-toggle aria-pressed="true" aria-controls="foOverviewRoster" title="Toggle Field Team">
            <i data-lucide="users"></i>
            <span data-fo-overview-roster-toggle-label>Hide Team</span>
          </button>
          <div class="fo-stage-locate" data-fo-overview-locate>
            <div class="fo-stage-locate-bar">
              <label class="fo-stage-locate-field">
                <i data-lucide="search"></i>
                <input type="search" data-fo-overview-locate-query placeholder="Search location, area, address, landmark or client site..." aria-label="Search map location" autocomplete="off">
                <button type="button" class="fo-stage-locate-clear" data-fo-overview-locate-clear hidden aria-label="Clear location search"><i data-lucide="x"></i></button>
              </label>
            </div>
            <div class="fo-stage-locate-results" data-fo-overview-locate-results hidden></div>
          </div>
          <div class="fo-overview-head-actions">
            <span class="fo-command-mode-label fo-stage-mode" data-fo-command-mode-label hidden>Live</span>
            <label class="fo-overview-date fo-stage-date"><i data-lucide="calendar-days"></i><span data-fo-overview-date-label><?= hrms_field_e(date('m/d/Y', strtotime($overviewSelectedDate))); ?></span><input type="date" value="<?= hrms_field_e($overviewSelectedDate); ?>" data-fieldops-overview-date aria-label="Operational date"></label>
            <?php if ($canCreateAssignments): ?><a class="fieldops-btn primary" href="#field-operations-new-assignment" data-route="field-operations-new-assignment"><i data-lucide="plus"></i>New Assignment</a><?php elseif ($isFieldAgent): ?><button type="button" class="fieldops-btn primary" data-fieldops-open="selfAssignment"><i data-lucide="plus"></i>New Visit</button><?php else: ?><button type="button" class="fieldops-btn primary" data-fo-demo-new-assignment><i data-lucide="plus"></i>New Assignment</button><?php endif; ?>
          </div>
        </header>
        <aside class="fo-command-roster fo-overview-team" id="foOverviewRoster" data-fo-overview-roster aria-label="Field team roster">
          <div class="fo-command-roster-top">
            <div class="fo-command-roster-heading">
              <div><h3>Field Team</h3><p>Authorized positions · <span data-fo-overview-team-count>—</span></p></div>
              <div class="fo-command-roster-actions">
                <a class="fo-command-icon-btn" href="#field-operations-field-work" data-route="field-operations-field-work" title="Manage field work" aria-label="Manage field work"><i data-lucide="sliders-horizontal"></i></a>
                <button type="button" class="fo-command-icon-btn" data-fo-overview-roster-hide title="Hide Field Team" aria-label="Hide Field Team"><i data-lucide="panel-left-close"></i></button>
              </div>
            </div>
            <label class="fo-command-search"><i data-lucide="search"></i><input type="search" data-fo-overview-search placeholder="Search employee or assignment..." aria-label="Search field employees or assignments"></label>
            <div class="fo-command-segments" role="group" aria-label="Field team status filter">
              <button type="button" class="active" data-fo-overview-filter="all" aria-pressed="true">All <b data-fo-stage-count="all">0</b></button>
              <button type="button" data-fo-overview-filter="active" aria-pressed="false">On Site <b data-fo-stage-count="active">0</b></button>
              <button type="button" data-fo-overview-filter="travelling" aria-pressed="false">Travelling <b data-fo-stage-count="travelling">0</b></button>
              <button type="button" data-fo-overview-filter="attention" aria-pressed="false">Attention <b data-fo-stage-count="attention">0</b></button>
            </div>
          </div>
          <div class="fo-overview-team-list" data-fo-overview-team><div class="fo-overview-empty">Loading your authorized team&hellip;</div></div>
          <footer class="fo-command-roster-foot"><i data-lucide="shield-check"></i><span data-fo-roster-foot-note>Only staff in your authorized scope are listed.</span></footer>
        </aside>

        <div class="fo-command-main">
          <section class="fo-command-map-shell" aria-label="Field team map">
            <div id="fieldopsOverviewMap" class="fo-overview-map" data-fo-overview-map>
              <div class="fo-overview-map-empty fo-stage-map-status" data-fo-overview-map-empty data-state="loading" hidden>Checking authorized GPS…</div>
            </div>
            <button type="button" class="fo-mobile-map-expand" data-fo-mobile-map-expand aria-label="Expand map" aria-pressed="false" title="Expand map"><span data-fo-mobile-expand-icon aria-hidden="true">⛶</span><span data-fo-mobile-exit-icon aria-hidden="true" hidden>×</span></button>
            <div class="fo-command-map-toolbar fo-stage-map-tools">
              <div class="fo-command-map-toolbar-left"><i data-lucide="map-pin"></i><strong>Field Team Locations</strong><span class="fo-command-map-location" data-fo-overview-location-summary>Current positions</span></div>
              <div class="fo-command-map-toolbar-right fo-stage-tool-cluster">
                <button type="button" class="fo-stage-tool" data-fo-overview-map-refresh aria-label="Refresh map" title="Refresh map"><i data-lucide="refresh-cw"></i><span>Refresh</span></button>
                <button type="button" class="fo-stage-tool" data-fo-overview-demo-toggle aria-pressed="false" title="Toggle sample map preview"><i data-lucide="layers"></i><span>Layers</span></button>
              </div>
            </div>
            <div class="fo-mobile-map-monitor" data-fo-mobile-map-monitor data-state="loading" aria-live="polite">Checking field locations…</div>
            <div class="fo-command-map-selected" data-fo-overview-selected hidden aria-live="polite"></div>
            <div class="fo-command-map-legend" aria-label="Marker legend"><span><i class="fo-command-legend-dot on-site"></i> On site</span><span><i class="fo-command-legend-dot travelling"></i> Travelling</span><span><i class="fo-command-legend-dot attention"></i> Attention</span></div>
            <div class="fo-command-map-caption"><i data-lucide="radio-tower"></i><span data-fo-overview-map-caption>GPS locations are shown only when available and authorized.</span></div>
          </section>
          <div class="fo-command-under-map">
            <div class="fo-overview-kpis fo-stage-activity" aria-label="Today's field operations summary">
              <p class="fo-stage-activity-title">Today's Team Activity</p>
              <article class="fo-overview-kpi fo-stage-metric"><span class="fo-overview-kpi-icon fo-mobile-kpi-icon" aria-hidden="true"><i data-lucide="users"></i></span><div class="fo-overview-kpi-copy"><strong data-fo-command-stat="active" data-stat="tracking_active"><?= (int) ($stats['tracking_active'] ?? 0); ?></strong><span>Active</span></div></article>
              <article class="fo-overview-kpi fo-stage-metric"><span class="fo-overview-kpi-icon fo-mobile-kpi-icon" aria-hidden="true"><i data-lucide="map-pin"></i></span><div class="fo-overview-kpi-copy"><strong data-fo-command-stat="today" data-stat="today_assignments"><?= (int) ($stats['today_assignments'] ?? 0); ?></strong><span>Visits</span></div></article>
              <article class="fo-overview-kpi fo-stage-metric"><span class="fo-overview-kpi-icon fo-mobile-kpi-icon" aria-hidden="true"><i data-lucide="triangle-alert"></i></span><div class="fo-overview-kpi-copy"><strong data-fo-command-stat="attention"><?= count($overviewAttention); ?></strong><span>Alerts</span></div></article>
              <article class="fo-overview-kpi fo-stage-metric"><span class="fo-overview-kpi-icon fo-mobile-kpi-icon" aria-hidden="true"><i data-lucide="circle-check"></i></span><div class="fo-overview-kpi-copy"><strong data-fo-command-stat="completed" data-stat="completed_assignments"><?= (int) ($stats['completed_assignments'] ?? 0); ?></strong><span>Done</span></div></article>
            </div>
            <div class="fo-command-summary-grid">
              <article class="fo-command-summary-card fo-command-attention">
                <header class="fo-command-card-head"><div class="fo-command-head-label"><span class="fo-command-icon-warn"><i data-lucide="triangle-alert"></i></span><h3>Needs Attention <small data-fo-command-count="attention">(<?= count($overviewAttention); ?>)</small></h3></div><a href="#field-operations-field-work" data-route="field-operations-field-work">View all</a></header>
                <div class="fo-command-card-content" data-fo-command-real-attention>
                  <?php if (empty($overviewAttention)): ?><p class="fo-command-empty">No active exceptions need attention.</p><?php else: foreach ($overviewAttention as $overviewIssue): ?>
                  <button type="button" class="fo-command-queue-row" data-fieldops-detail="<?= (int) $overviewIssue['id']; ?>"><span class="fo-command-row-icon"><i data-lucide="alert-circle"></i></span><span class="fo-command-row-main"><strong><?= hrms_field_e($overviewIssue['issue']); ?></strong><small><?= hrms_field_e($overviewIssue['person'] . ' · ' . $overviewIssue['title']); ?></small></span><i data-lucide="chevron-right"></i></button>
                  <?php endforeach; endif; ?>
                </div>
                <div class="fo-command-card-content" data-fo-command-demo-attention hidden>
                  <div class="fo-command-queue-row"><span class="fo-command-row-icon"><i data-lucide="file-warning"></i></span><span class="fo-command-row-main"><strong>Missing evidence</strong><small>DEMO-1047 · Access Control Installation</small></span><span class="fo-command-pill attention">Review</span></div>
                  <div class="fo-command-queue-row"><span class="fo-command-row-icon"><i data-lucide="clock-3"></i></span><span class="fo-command-row-main"><strong>Delayed arrival</strong><small>DEMO-1050 · Site Inspection</small></span><span class="fo-command-pill attention">Attention</span></div>
                </div>
              </article>
              <article class="fo-command-summary-card fo-command-work">
                <header class="fo-command-card-head"><div class="fo-command-head-label"><span class="fo-command-icon-accent"><i data-lucide="calendar-check"></i></span><h3>Today's Work <small data-fo-command-count="work">(<?= count($overviewWorkCards); ?>)</small></h3></div><a href="#field-operations-field-work" data-route="field-operations-field-work">View all</a></header>
                <div class="fo-command-card-content" data-fo-command-real-work>
                  <?php if (empty($overviewWorkCards)): ?><p class="fo-command-empty">No assignments for the selected operational date.</p><?php else: foreach ($overviewWorkCards as $workRow): ?>
                  <button type="button" class="fo-command-work-row" data-fieldops-detail="<?= (int) ($workRow['id'] ?? 0); ?>"><span class="fo-command-work-id"><?= hrms_field_e($workRow['assignment_no'] ?? ('#' . ($workRow['id'] ?? 0))); ?></span><span class="fo-command-work-title"><?= hrms_field_e($workRow['title'] ?? 'Field work'); ?></span><span class="fo-command-work-owner"><?= hrms_field_e($workRow['employee_name'] ?? 'Unassigned'); ?></span><span class="fo-command-pill"><?= hrms_field_e(ucwords(str_replace('_', ' ', (string) ($workRow['status'] ?? 'assigned')))); ?></span><i data-lucide="chevron-right"></i></button>
                  <?php endforeach; endif; ?>
                </div>
                <div class="fo-command-card-content" data-fo-command-demo-work hidden>
                  <div class="fo-command-work-row"><span class="fo-command-work-id">DEMO-1048</span><span class="fo-command-work-title">HVAC Installation · HITEC City</span><span class="fo-command-work-owner">Ravi Kumar</span><span class="fo-command-pill travelling">Travelling</span></div>
                  <div class="fo-command-work-row"><span class="fo-command-work-id">DEMO-1046</span><span class="fo-command-work-title">Preventive Maintenance</span><span class="fo-command-work-owner">Suresh Patil</span><span class="fo-command-pill on-site">On site</span></div>
                  <div class="fo-command-work-row"><span class="fo-command-work-id">DEMO-1050</span><span class="fo-command-work-title">Site Inspection · Kondapur</span><span class="fo-command-work-owner">Priya Desai</span><span class="fo-command-pill travelling">Travelling</span></div>
                </div>
              </article>
            </div>
            <details class="fo-command-auxiliary">
              <summary><span><i data-lucide="history"></i> Recent activity &amp; expense summary</span><i data-lucide="chevron-down"></i></summary>
              <div class="fo-command-aux-grid">
                <article class="fo-command-summary-card"><header class="fo-command-card-head"><div class="fo-command-head-label"><h3>Recent Activity</h3></div><a href="#field-operations-field-work" data-route="field-operations-field-work">View all</a></header><div class="fo-overview-activity">
                  <?php if (empty($overviewActivity)): ?><p class="fo-command-empty">No activity for this operational view.</p><?php else: foreach ($overviewActivity as $overviewEvent): ?>
                  <button type="button" class="fo-overview-activity-item" data-fieldops-detail="<?= (int) $overviewEvent['id']; ?>"><span class="fo-overview-activity-mark"><i data-lucide="activity"></i></span><span class="fo-overview-item-copy"><strong><?= hrms_field_e($overviewEvent['event']); ?></strong><span><?= hrms_field_e($overviewEvent['person'] . ' · ' . $overviewEvent['title']); ?></span></span><time class="fo-overview-item-time"><?= hrms_field_e($overviewEvent['at']); ?></time></button>
                  <?php endforeach; endif; ?>
                </div></article>
                <article class="fo-command-summary-card" data-fo-overview-travel-summary><header class="fo-command-card-head"><div class="fo-command-head-label"><h3>Expense Claims</h3></div><a href="#field-operations-travel-claims" data-route="field-operations-travel-claims">View all</a></header>
                  <div class="fo-overview-travel-metrics"><div class="fo-overview-travel-metric"><span>Total claims</span><strong data-fo-overview-travel="claims">—</strong></div><div class="fo-overview-travel-metric"><span>Pending review</span><strong data-fo-overview-travel="pending">—</strong></div><div class="fo-overview-travel-metric"><span>Returned</span><strong data-fo-overview-travel="returned">—</strong></div><div class="fo-overview-travel-metric"><span>Done amount</span><strong data-fo-overview-travel="done">—</strong></div></div><p class="fo-overview-travel-note" data-fo-overview-travel-note>Loading expense claim activity&hellip;</p></article>
              </div>
            </details>
          </div>
        </div>
      </div>
    </section>

    <?php if ($fieldOperationsPageMode === 'fieldwork'): ?>
    <section class="fieldops-panel fo-workspace-panel fwr-icl" data-fieldops-panel="fieldwork" aria-label="Field Work assignment register">
        <div class="fwr-metrics" aria-label="Assignment summary">
            <button type="button" class="fwr-metric" data-fwr-status-shortcut="">
                <span class="fwr-metric-icon purple"><i data-lucide="layers-3"></i></span>
                <div class="fwr-metric-copy">
                    <span>Total Assignments</span>
                    <strong data-fwr-kpi="total"><?= (int) $fieldWorkKpis['total']; ?></strong>
                    <small><span data-fwr-kpi="open"><?= (int) $fieldWorkKpis['open']; ?></span> open · <span data-fwr-kpi="completed-inline"><?= (int) $fieldWorkKpis['completed']; ?></span> completed</small>
                </div>
                <span class="fwr-icl-mini-bars purple" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
            </button>
            <button type="button" class="fwr-metric" data-fwr-status-shortcut="active">
                <span class="fwr-metric-icon blue"><i data-lucide="navigation"></i></span>
                <div class="fwr-metric-copy">
                    <span>In Progress</span>
                    <strong data-fwr-kpi="active"><?= (int) $fieldWorkKpis['active']; ?></strong>
                    <small>Travelling, checked in, or working</small>
                </div>
                <span class="fwr-icl-mini-bars blue" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
            </button>
            <button type="button" class="fwr-metric" data-fwr-status-shortcut="review">
                <span class="fwr-metric-icon amber"><i data-lucide="clipboard-check"></i></span>
                <div class="fwr-metric-copy">
                    <span>Needs Review</span>
                    <strong data-fwr-kpi="review"><?= (int) $fieldWorkKpis['review']; ?></strong>
                    <small>Submitted work awaiting decision</small>
                </div>
                <span class="fwr-icl-mini-bars amber" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
            </button>
            <button type="button" class="fwr-metric" data-fwr-status-shortcut="completed">
                <span class="fwr-metric-icon green"><i data-lucide="check-circle-2"></i></span>
                <div class="fwr-metric-copy">
                    <span>Completed</span>
                    <strong data-fwr-kpi="completed"><?= (int) $fieldWorkKpis['completed']; ?></strong>
                    <small>Reviewed and completed assignments</small>
                </div>
                <span class="fwr-icl-mini-bars green" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
            </button>
        </div>

        <div class="fwr-icl-shortcuts">
            <button type="button" data-fwr-status-shortcut="" aria-pressed="true"><span class="fwr-icl-shortcut-icon"><i data-lucide="layers-3"></i></span><span><strong>All assignments</strong></span></button>
            <button type="button" data-fwr-status-shortcut="upcoming"><span class="fwr-icl-shortcut-icon purple"><i data-lucide="calendar-check"></i></span><span><strong>Assigned</strong><small>Queued visits ready to start.</small></span><i data-lucide="arrow-up-right"></i></button>
            <button type="button" data-fwr-status-shortcut="active"><span class="fwr-icl-shortcut-icon blue"><i data-lucide="navigation"></i></span><span><strong>In progress</strong><small>Travelling, checked in, or working.</small></span><i data-lucide="arrow-up-right"></i></button>
            <button type="button" data-fwr-status-shortcut="review"><span class="fwr-icl-shortcut-icon amber"><i data-lucide="clipboard-check"></i></span><span><strong>Needs review</strong><small>Submitted work awaiting decision.</small></span><i data-lucide="arrow-up-right"></i></button>
            <button type="button" data-fwr-status-shortcut="completed"><span class="fwr-icl-shortcut-icon green"><i data-lucide="badge-check"></i></span><span><strong>Completed</strong><small>Closed and reviewed assignments.</small></span><i data-lucide="arrow-up-right"></i></button>
        </div>

        <article class="fwr-register-card">
            <div class="fwr-icl-panel-head">
                <div>
                    <h2>Assignment Register</h2>
                    <p>Search, filter and open field assignments in your authorized scope.</p>
                </div>
                <span class="fwr-icl-count" data-fo-work-list-count data-fwr-summary aria-live="polite"><?= (int) $fieldWorkKpis['total']; ?> assignment<?= (int) $fieldWorkKpis['total'] === 1 ? '' : 's'; ?></span>
            </div>
            <div class="fwr-directory-filters">
                <form class="fwr-filter-form" data-fo-work-filter-form onsubmit="return false;">
                    <div class="fwr-search-row">
                        <div class="fwr-search-wrap">
                            <i data-lucide="search"></i>
                            <input id="fo-work-search" type="search" data-fo-work-filter="q" placeholder="Search assignment ID, employee, client, site or work type..." aria-label="Search field assignments" autocomplete="off">
                            <button type="button" class="fwr-search-clear" data-fwr-clear-search hidden aria-label="Clear search"><i data-lucide="x"></i></button>
                        </div>
                        <button type="button" class="fwr-phone-filters" data-fwr-phone-filters aria-expanded="false" aria-controls="fwr-filter-grid"><i data-lucide="sliders-horizontal"></i><span>Filters</span><span data-fwr-phone-filter-count hidden></span></button>
                    </div>
                    <div class="fwr-filter-grid" id="fwr-filter-grid">
                        <label class="fwr-filter fwr-filter-date"><span>From date</span><input type="date" data-fo-work-filter="date_from" aria-label="From date"></label>
                        <label class="fwr-filter fwr-filter-date"><span>To date</span><input type="date" data-fo-work-filter="date_to" aria-label="To date"></label>
                        <label class="fwr-filter fwr-filter-select"><span class="fwr-sr-only">Employee</span><select data-fo-work-filter="employee" aria-label="Filter by employee"><option value="">All employees</option>
                            <?php foreach ($fieldEmployees as $fieldEmployee): ?>
                            <option value="<?= (int) ($fieldEmployee['id'] ?? 0); ?>"><?= hrms_field_e($fieldEmployee['display_name'] ?? 'Employee'); ?></option>
                            <?php endforeach; ?>
                        </select></label>
                        <label class="fwr-filter fwr-filter-select"><span class="fwr-sr-only">Status</span><select data-fo-work-filter="status" aria-label="Filter by status">
                            <option value="">All statuses</option>
                            <option value="upcoming">Assigned</option>
                            <option value="active">In Progress</option>
                            <option value="review">Needs Review</option>
                            <option value="completed">Completed</option>
                            <option value="closed">Cancelled / Rejected</option>
                        </select></label>
                        <label class="fwr-filter fwr-filter-select"><span class="fwr-sr-only">Work type</span><select data-fo-work-filter="type" aria-label="Filter by work type"><option value="">All work types</option>
                            <?php foreach ($workTypes as $workType): ?>
                            <option value="<?= (int) ($workType['id'] ?? 0); ?>"><?= hrms_field_e($workType['type_name'] ?? 'Work type'); ?></option>
                            <?php endforeach; ?>
                        </select></label>
                        <label class="fwr-filter fwr-filter-select"><span class="fwr-sr-only">Priority</span><select data-fo-work-filter="priority" aria-label="Filter by priority">
                            <option value="">All priorities</option>
                            <option value="low">Low</option>
                            <option value="normal">Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select></label>
                        <button type="button" class="fwr-filter-reset" data-fwr-clear-filters><i data-lucide="rotate-ccw"></i>Clear</button>
                    </div>
                </form>
            </div>

            <div class="fwr-table-frame">
                <table class="fwr-table" data-fwr-table>
                    <thead>
                        <tr>
                            <th style="width:21%">Assignment</th>
                            <th style="width:14%">Employee</th>
                            <th style="width:18%">Customer / Destination</th>
                            <th style="width:12%">Schedule</th>
                            <th style="width:11%">Status</th>
                            <th style="width:8%">Priority</th>
                            <th style="width:9%">Progress</th>
                            <th style="width:7%">Actions</th>
                        </tr>
                    </thead>
                    <tbody data-fo-work-list data-fwr-tbody>
                    <?php if (empty($fieldWorkItems)): ?>
                        <tr class="fwr-empty-row" data-fwr-empty-scope>
                            <td colspan="8">
                                <div class="fwr-empty">
                                    <strong>No field assignments yet</strong>
                                    <p>No assignments are available in your authorized scope.</p>
                                    <div class="fwr-empty-actions">
                                        <?php if ($canCreateAssignments): ?><a class="fieldops-btn primary" href="#field-operations-new-assignment" data-route="field-operations-new-assignment"><i data-lucide="plus"></i>New Assignment</a><?php endif; ?>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php else: foreach ($fieldWorkItems as $fieldWorkItem):
                        $fieldWorkId = (int) ($fieldWorkItem['id'] ?? 0);
                        $fieldWorkStatus = (string) ($fieldWorkItem['status'] ?? 'assigned');
                        $fieldWorkGroup = in_array($fieldWorkStatus, array('cancelled', 'rejected'), true) ? 'closed' : hrms_field_work_status_group($fieldWorkStatus);
                        $fieldWorkPriority = strtolower(trim((string) ($fieldWorkItem['priority'] ?? 'normal')));
                        $fieldWorkEmployee = trim((string) ($fieldWorkItem['employee_name'] ?? ''));
                        $fieldWorkSite = trim((string) (($fieldWorkItem['site_name'] ?? '') ?: ($fieldWorkItem['client_name'] ?? '')));
                        $fieldWorkAddress = trim((string) ($fieldWorkItem['destination_address'] ?? ''));
                        $fieldWorkDestination = $fieldWorkSite !== '' ? $fieldWorkSite : ($fieldWorkAddress !== '' ? $fieldWorkAddress : 'No Location');
                        $fieldWorkDate = substr((string) ($fieldWorkItem['assignment_date'] ?? ''), 0, 10);
                        $fieldWorkStart = (string) ($fieldWorkItem['expected_start_at'] ?? '');
                        $fieldWorkEnd = (string) ($fieldWorkItem['expected_end_at'] ?? '');
                        $fieldWorkOverdue = false;
                        if ($fieldWorkDate !== '' && !in_array($fieldWorkGroup, array('completed', 'review'), true) && $fieldWorkDate < date('Y-m-d')) {
                            $fieldWorkOverdue = true;
                        }
                        $fieldWorkProofRequired = (int) ($fieldWorkItem['proof_required'] ?? 0) === 1;
                        $fieldWorkProofCount = (int) ($fieldWorkItem['proof_count'] ?? 0);
                        // Do not manufacture completion percentages from workflow status.
                        // The current V1 list payload has no verified progress percentage.
                        $fieldWorkProgressLabel = 'Not started';
                        $fieldWorkProgressPct = null;
                        if ($fieldWorkGroup === 'completed') {
                            $fieldWorkProgressPct = 100;
                            $fieldWorkProgressLabel = 'Completed';
                        } elseif ($fieldWorkGroup === 'review') {
                            $fieldWorkProgressLabel = 'Awaiting review';
                        } elseif ($fieldWorkGroup === 'active') {
                            $fieldWorkProgressLabel = 'In progress';
                        } elseif (in_array($fieldWorkStatus, array('cancelled', 'rejected'), true)) {
                            $fieldWorkProgressLabel = hrms_field_work_status_label($fieldWorkStatus);
                        }
                        // Evidence is a separate factual indicator, not a completion percentage.
                        $fieldWorkSearch = strtolower(implode(' ', array(
                            $fieldWorkItem['assignment_no'] ?? '',
                            $fieldWorkItem['title'] ?? '',
                            $fieldWorkEmployee,
                            $fieldWorkSite,
                            $fieldWorkAddress,
                            $fieldWorkItem['client_name'] ?? '',
                            $fieldWorkItem['work_type_name'] ?? '',
                            (string) $fieldWorkId,
                        )));
                        $fieldWorkScheduleLabel = $fieldWorkDate !== '' ? hrms_field_date($fieldWorkDate) : 'Not Scheduled';
                        if ($fieldWorkStart !== '') {
                            $fieldWorkScheduleLabel .= ' · ' . date('H:i', strtotime($fieldWorkStart));
                            if ($fieldWorkEnd !== '') {
                                $fieldWorkScheduleLabel .= '–' . date('H:i', strtotime($fieldWorkEnd));
                            }
                        }
                        ?>
                        <tr class="fwr-row" tabindex="0" role="link" aria-label="Open assignment <?= hrms_field_e($fieldWorkItem['assignment_no'] ?? ('#' . $fieldWorkId)); ?>" data-fo-work-item="<?= $fieldWorkId; ?>" data-fw-status="<?= hrms_field_e($fieldWorkGroup); ?>" data-fw-employee="<?= (int) ($fieldWorkItem['employee_user_id'] ?? 0); ?>" data-fw-type="<?= (int) ($fieldWorkItem['work_type_id'] ?? 0); ?>" data-fw-date="<?= hrms_field_e($fieldWorkDate); ?>" data-fw-priority="<?= hrms_field_e($fieldWorkPriority); ?>" data-fw-search="<?= hrms_field_e($fieldWorkSearch); ?>">
                            <td>
                                <div class="fwr-cell-main">
                                    <strong><?= hrms_field_e($fieldWorkItem['title'] ?? 'Field work'); ?></strong>
                                    <span><?= hrms_field_e(($fieldWorkItem['assignment_no'] ?? ('#' . $fieldWorkId)) . (($fieldWorkItem['work_type_name'] ?? '') !== '' ? ' · ' . $fieldWorkItem['work_type_name'] : '')); ?></span>
                                </div>
                            </td>
                            <td>
                                <div class="fwr-person">
                                    <span class="fwr-avatar" aria-hidden="true"><?= hrms_field_e(hrms_field_work_initials($fieldWorkEmployee !== '' ? $fieldWorkEmployee : 'Unassigned')); ?></span>
                                    <div class="fwr-cell-main">
                                        <strong><?= hrms_field_e($fieldWorkEmployee !== '' ? $fieldWorkEmployee : 'Unassigned'); ?></strong>
                                        <span class="fwr-cell-sub"><?= hrms_field_e(($fieldWorkItem['employee_code'] ?? '') !== '' ? $fieldWorkItem['employee_code'] : '—'); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="fwr-cell-main">
                                    <strong><?= hrms_field_e($fieldWorkDestination); ?></strong>
                                    <span><?= hrms_field_e($fieldWorkSite !== '' && $fieldWorkAddress !== '' && $fieldWorkAddress !== $fieldWorkSite ? $fieldWorkAddress : (($fieldWorkItem['client_name'] ?? '') !== '' ? $fieldWorkItem['client_name'] : '—')); ?></span>
                                </div>
                            </td>
                            <td>
                                <div class="fwr-cell-main">
                                    <strong class="<?= $fieldWorkOverdue ? 'fwr-overdue' : ''; ?>"><?= hrms_field_e($fieldWorkScheduleLabel); ?></strong>
                                    <span><?= $fieldWorkOverdue ? 'Overdue' : hrms_field_e(($fieldWorkItem['multi_day_enabled'] ?? 0) ? 'Multi-day' : 'Scheduled'); ?></span>
                                </div>
                            </td>
                            <td><span class="fwr-chip <?= hrms_field_e(hrms_field_badge_class($fieldWorkStatus)); ?>"><?= hrms_field_e(hrms_field_work_status_label($fieldWorkStatus)); ?></span></td>
                            <td><?php if ($fieldWorkPriority !== ''): ?><span class="fwr-chip priority-<?= hrms_field_e($fieldWorkPriority); ?>"><?= hrms_field_e(hrms_field_work_priority_label($fieldWorkPriority)); ?></span><?php else: ?><span class="fwr-cell-sub">—</span><?php endif; ?></td>
                            <td>
                                <div class="fwr-progress">
                                    <?php if ($fieldWorkProgressPct !== null): ?>
                                    <div class="fwr-progress-track" aria-hidden="true"><div class="fwr-progress-bar" style="width:<?= (int) $fieldWorkProgressPct; ?>%"></div></div>
                                    <?php endif; ?>
                                    <span class="fwr-cell-sub" title="<?= hrms_field_e($fieldWorkProgressLabel); ?>"><?= hrms_field_e($fieldWorkProgressLabel); ?></span>
                                    <?php if ($fieldWorkProofRequired && ($fieldWorkProofCount > 0 || in_array($fieldWorkGroup, array('active', 'review'), true))): ?>
                                    <span class="fwr-proof-indicator <?= $fieldWorkProofCount > 0 ? 'has-proof' : 'missing-proof'; ?>" title="<?= $fieldWorkProofCount > 0 ? 'Evidence attached' : 'Evidence required'; ?>"><?= $fieldWorkProofCount > 0 ? ($fieldWorkProofCount . ' proof' . ($fieldWorkProofCount === 1 ? '' : 's')) : 'Proof needed'; ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div class="fwr-actions">
                                    <button type="button" class="fieldops-btn fwr-action-trigger" data-fwr-actions="<?= $fieldWorkId; ?>" data-fwr-can-reassign="<?= hrms_field_can_reassign_row($fieldWorkItem, $canReassignWork, $canManageFieldOps, $currentHrmsUserId) ? '1' : '0'; ?>" aria-haspopup="dialog" aria-expanded="false" aria-label="Actions for assignment <?= hrms_field_e($fieldWorkItem['assignment_no'] ?? ('#' . $fieldWorkId)); ?>" title="Assignment actions"><i data-lucide="ellipsis"></i></button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="fwr-mobile-list" data-fwr-mobile-list>
                <?php if (!empty($fieldWorkItems)): foreach ($fieldWorkItems as $fieldWorkItem):
                    $fieldWorkId = (int) ($fieldWorkItem['id'] ?? 0);
                    $fieldWorkStatus = (string) ($fieldWorkItem['status'] ?? 'assigned');
                    $fieldWorkGroup = in_array($fieldWorkStatus, array('cancelled', 'rejected'), true) ? 'closed' : hrms_field_work_status_group($fieldWorkStatus);
                    $fieldWorkPriority = strtolower(trim((string) ($fieldWorkItem['priority'] ?? 'normal')));
                    $fieldWorkEmployee = trim((string) ($fieldWorkItem['employee_name'] ?? ''));
                    $fieldWorkSite = trim((string) (($fieldWorkItem['site_name'] ?? '') ?: ($fieldWorkItem['client_name'] ?? '') ?: ($fieldWorkItem['destination_address'] ?? 'No Location')));
                    $fieldWorkDate = substr((string) ($fieldWorkItem['assignment_date'] ?? ''), 0, 10);
                    $fieldWorkSearch = strtolower(implode(' ', array($fieldWorkItem['assignment_no'] ?? '', $fieldWorkItem['title'] ?? '', $fieldWorkEmployee, $fieldWorkSite, $fieldWorkItem['work_type_name'] ?? '', (string) $fieldWorkId)));
                    ?>
                    <div role="button" tabindex="0" class="fwr-mobile-card" data-fo-work-item="<?= $fieldWorkId; ?>" data-fw-status="<?= hrms_field_e($fieldWorkGroup); ?>" data-fw-employee="<?= (int) ($fieldWorkItem['employee_user_id'] ?? 0); ?>" data-fw-type="<?= (int) ($fieldWorkItem['work_type_id'] ?? 0); ?>" data-fw-date="<?= hrms_field_e($fieldWorkDate); ?>" data-fw-priority="<?= hrms_field_e($fieldWorkPriority); ?>" data-fw-search="<?= hrms_field_e($fieldWorkSearch); ?>">
                        <div class="fwr-cell-main">
                            <strong><?= hrms_field_e($fieldWorkItem['title'] ?? 'Field work'); ?></strong>
                            <span><?= hrms_field_e(($fieldWorkItem['assignment_no'] ?? ('#' . $fieldWorkId)) . ' · ' . ($fieldWorkEmployee !== '' ? $fieldWorkEmployee : 'Unassigned')); ?></span>
                        </div>
                        <div class="fwr-cell-main">
                            <span><?= hrms_field_e($fieldWorkSite); ?></span>
                            <span><?= hrms_field_e($fieldWorkDate !== '' ? hrms_field_date($fieldWorkDate) : 'Not Scheduled'); ?></span>
                        </div>
                        <div class="fwr-actions" style="justify-content:flex-start">
                            <span class="fwr-chip <?= hrms_field_e(hrms_field_badge_class($fieldWorkStatus)); ?>"><?= hrms_field_e(hrms_field_work_status_label($fieldWorkStatus)); ?></span>
                            <?php if ($fieldWorkPriority !== ''): ?><span class="fwr-chip priority-<?= hrms_field_e($fieldWorkPriority); ?>"><?= hrms_field_e(hrms_field_work_priority_label($fieldWorkPriority)); ?></span><?php endif; ?>
                            <button type="button" class="fieldops-btn fwr-action-trigger" data-fwr-actions="<?= $fieldWorkId; ?>" data-fwr-can-reassign="<?= hrms_field_can_reassign_row($fieldWorkItem, $canReassignWork, $canManageFieldOps, $currentHrmsUserId) ? '1' : '0'; ?>" aria-haspopup="dialog" aria-expanded="false" aria-label="Actions for assignment <?= hrms_field_e($fieldWorkItem['assignment_no'] ?? ('#' . $fieldWorkId)); ?>" title="Assignment actions"><i data-lucide="ellipsis"></i></button>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>

            <?php if (empty($fieldWorkItems)): ?>
            <div class="fwr-mobile-scope-empty"><i data-lucide="clipboard-list"></i><strong>No assignments in this scope</strong><span>Field assignments will appear here when available.</span></div>
            <?php endif; ?>

            <div class="fwr-empty" data-fwr-empty-filtered hidden>
                <strong>No matching assignments</strong>
                <p>No assignments match the current search and filters.</p>
                <div class="fwr-empty-actions">
                    <button type="button" class="fieldops-btn" data-fwr-clear-filters><i data-lucide="rotate-ccw"></i>Clear Filters</button>
                    <?php if ($canCreateAssignments): ?><a class="fieldops-btn primary" href="#field-operations-new-assignment" data-route="field-operations-new-assignment"><i data-lucide="plus"></i>New Assignment</a><?php endif; ?>
                </div>
            </div>

            <footer class="fwr-footer">
                <span data-fwr-page-label>Page 1</span>
                <div class="fwr-pagination">
                    <button type="button" class="fwr-page-btn" data-fwr-page="prev" disabled aria-label="Previous page"><i data-lucide="chevron-left"></i></button>
                    <button type="button" class="fwr-page-btn" data-fwr-page="next" disabled aria-label="Next page"><i data-lucide="chevron-right"></i></button>
                </div>
            </footer>
        </article>
        <dialog class="fwr-action-menu" data-fwr-action-menu aria-label="Assignment actions">
            <p class="fwr-action-menu-label">Assignment actions</p>
            <button type="button" data-fwr-action-choice="open"><i data-lucide="arrow-up-right"></i>Open assignment</button>
            <button type="button" data-fwr-action-choice="reassign" hidden><i data-lucide="user-round-cog"></i>Reassign employee</button>
            <button type="button" data-fwr-action-choice="close"><i data-lucide="x"></i>Close</button>
        </dialog>
    </section>
    <?php endif; ?>

    <?php if ($fieldOperationsPageMode === 'newassignment'): ?>
    <?php require __DIR__ . '/field-operations-new-assignment-wizard.php'; ?>
    <?php endif; ?>

    <?php if ($fieldOperationsPageMode === 'workdetail'): ?>
    <section class="fieldops-panel" data-fieldops-panel="workdetail" aria-label="Field work assignment">
        <section class="fo-work-detail-panel" data-fo-work-detail aria-live="polite"><?= view('Hrms/partials/route-loader', ['loader_compact' => true, 'loader_label' => 'Loading field work']); ?></section>
    </section>
    <?php endif; ?>

    <?php if ($showAssignmentsTab): ?>
    <section class="fieldops-panel" data-fieldops-panel="assignments">
        <div class="fieldops-workspace">
            <article class="fieldops-card">
                <div class="fieldops-card-head">
                    <div><h3><i data-lucide="layers-3"></i> Assignments</h3><p>Create, inspect, and review field assignments. Employees start and end their own work sessions from My Field Work.</p></div>
                    <span class="fieldops-badge info"><?= count($assignments); ?> shown</span>
                </div>
                <div class="fieldops-card-body">
                    <?php if (empty($assignments)): ?>
                        <div class="fieldops-empty">No field assignments yet. Create the first assignment to link HRMS field work with tracking.</div>
                    <?php else: ?>
                        <div class="fieldops-table-wrap">
                            <table class="fieldops-table" data-fieldops-table="assignments">
                                <thead><tr><th>Assignment</th><th>Employee</th><th>Date / Site</th><th>Tracking</th><th>Status</th><th>Actions</th></tr></thead>
                                <tbody>
                                <?php foreach ($assignments as $assignment):
                                    $id = (int) ($assignment['id'] ?? 0);
                                    $tracking = is_array($assignment['tracking'] ?? null) ? $assignment['tracking'] : array();
                                    $status = (string) ($assignment['status'] ?? 'assigned');
                                    ?>
                                    <tr data-assignment-row data-assignment-id="<?= $id; ?>">
                                        <td><strong><?= hrms_field_e($assignment['title'] ?? 'Field Assignment'); ?></strong><small><?= hrms_field_e($assignment['assignment_no'] ?? ''); ?> · <?= hrms_field_e($assignment['work_type_name'] ?? 'General'); ?></small></td>
                                        <td><strong><?= hrms_field_e($assignment['employee_name'] ?? '-'); ?></strong><small><?= hrms_field_e($assignment['employee_code'] ?? ''); ?></small></td>
                                        <td><strong><?= hrms_field_e(hrms_field_date($assignment['assignment_date'] ?? null)); ?></strong><small><?= hrms_field_e(($assignment['site_name'] ?? '') ?: ($assignment['destination_address'] ?? 'Destination not set')); ?></small></td>
                                        <td><span class="fieldops-badge <?= hrms_field_e(hrms_field_badge_class($tracking['live_status'] ?? ($assignment['tracking_session_id'] ? 'linked' : 'not_started'))); ?>"><?= hrms_field_e($tracking['live_status'] ?? ($assignment['tracking_session_id'] ? 'linked' : 'not started')); ?></span><small><?= !empty($assignment['tracking_session_id']) ? 'Session #' . (int) $assignment['tracking_session_id'] : 'No session'; ?></small></td>
                                        <td><span class="fieldops-badge <?= hrms_field_e(hrms_field_badge_class($status)); ?>"><?= hrms_field_e(str_replace('_', ' ', $status)); ?></span></td>
                                        <td>
                                            <div class="fieldops-row-actions">
                                                <button type="button" class="fieldops-icon-btn" data-fieldops-detail="<?= $id; ?>" title="Details"><i data-lucide="panel-right-open"></i></button>
                                                <?php if (hrms_field_can_reassign_row($assignment, $canReassignWork, $canManageFieldOps, $currentHrmsUserId)): ?><button type="button" class="fieldops-icon-btn" data-fo-reassign="<?= $id; ?>" title="Reassign to another employee" aria-label="Reassign to another employee"><i data-lucide="user-round-cog"></i></button><?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </article>
        </div>
    </section>
    <?php endif; ?>


    <?php // Live Tracking map retired; team map stays in Overview, session details moved to Assignment > Location. ?>

    <section class="fieldops-panel" data-fieldops-panel="mywork">
        <?php $myworkStats = hrms_field_mywork_summary_stats($myAssignments); ?>
        <article class="fieldops-card">
            <div class="fieldops-card-head">
                <div><h3><i data-lucide="briefcase-business"></i> My Field Work</h3></div>
            </div>
            <div class="fieldops-card-body">
                <?php if (!empty($myAssignments)): ?>
                    <div class="fieldops-mywork-summary" aria-label="My field work summary">
                        <span><strong><?= (int) $myworkStats['open']; ?></strong> open assignment<?= (int) $myworkStats['open'] === 1 ? '' : 's'; ?></span>
                        <?php if ((int) $myworkStats['active'] > 0): ?>
                            <span><strong><?= (int) $myworkStats['active']; ?></strong> active work session<?= (int) $myworkStats['active'] === 1 ? '' : 's'; ?></span>
                        <?php endif; ?>
                        <?php if ((int) $myworkStats['pending_proof'] > 0): ?>
                            <span><strong><?= (int) $myworkStats['pending_proof']; ?></strong> pending proof</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <?php if ($isFieldAgent): ?>
                    <?php
                        $travelRequestAssignments = array_values(array_filter($myAssignments, static function ($row) {
                            $travelStatus = (string) ($row['status'] ?? '');
                            return !in_array($travelStatus, array('cancelled', 'rejected'), true);
                        }));
                    ?>
                    <section class="fieldops-my-travel-budget" data-fieldops-my-travel-budget aria-label="My travel budget requests">
                        <div class="fieldops-my-travel-head">
                            <div>
                                <strong>Travel Budget Requests</strong>
                                <small>Send a request for one of your field assignments and follow manager approval through Budget Allocated.</small>
                            </div>
                            <div class="fieldops-my-travel-actions">
                                <div class="fieldops-my-travel-totals" data-fieldops-my-travel-totals><span>Loading requests…</span></div>
                                <button type="button" class="fieldops-btn primary" data-fieldops-new-travel-request <?= empty($travelRequestAssignments) ? 'disabled' : ''; ?>><i data-lucide="plus"></i>New Request</button>
                            </div>
                        </div>
                        <div class="fieldops-my-travel-table fieldops-table-wrap">
                            <table class="fieldops-table">
                                <thead><tr><th>Assignment</th><th>Distance basis</th><th>Requested</th><th>Approved / Allocated</th><th>Status</th><th>Updated</th><th>Action</th></tr></thead>
                                <tbody data-fieldops-my-travel-list><tr><td colspan="7"><div class="fieldops-empty">Loading your travel budget requests…</div></td></tr></tbody>
                            </table>
                        </div>
                    </section>
                <?php endif; ?>
                <div id="fo-active-work-banner" class="fieldops-active-work-banner" style="display:none" aria-live="polite"></div>
                <?php if (empty($myAssignments)): ?>
                    <div class="fieldops-empty">No field work assigned.</div>
                <?php else: ?>
                    <div class="fieldops-mywork-grid" aria-label="My field work assignments">
                        <?php foreach ($myAssignments as $assignment):
                            $id = (int) ($assignment['id'] ?? 0);
                            $tracking = is_array($assignment['tracking'] ?? null) ? $assignment['tracking'] : array();
                            $status = (string) ($assignment['status'] ?? 'assigned');
                            $displayStatus = hrms_field_mywork_display_status($assignment, $tracking);
                            $destinationLabel = (string) (($assignment['site_name'] ?? '') ?: (($assignment['destination_address'] ?? '') ?: 'Destination not set'));
                            $destinationAddress = trim((string) ($assignment['destination_address'] ?? ''));
                            if ($destinationAddress !== '' && $destinationAddress === $destinationLabel) {
                                $destinationAddress = '';
                            }
                            $workTypeLabel = (string) (($assignment['work_type_name'] ?? '') ?: 'General field work');
                            $proofCount = (int) ($assignment['proof_count'] ?? 0);
                            $proofRequired = (int) ($assignment['proof_required'] ?? 0) === 1;
                            $hasDestination = !empty($assignment['destination_lat']) && !empty($assignment['destination_lng']);
                            $dayRecords = is_array($assignment['day_records'] ?? null) ? $assignment['day_records'] : array();
                            $isClosed = in_array($status, array('approved', 'completed', 'rejected', 'cancelled'), true);
                            $live = (string) ($tracking['live_status'] ?? '');
                            $isActive = $status === 'tracking_active' || in_array($live, array('live', 'active', 'weak_signal', 'waiting', 'paused'), true);
                            $isReview = in_array($status, array('submitted', 'manager_review'), true);
                            $canStartWork = in_array($status, array('assigned', 'accepted'), true) && !$isClosed;
                            $canEndWork = $isActive;
                            $isMultiDay = !empty($assignment['multi_day_enabled']);
                            $needsProof = $proofRequired && $proofCount === 0 && ($isActive || in_array($status, array('assigned', 'accepted', 'tracking_active'), true));
                            $multidaySummary = hrms_field_mywork_multiday_summary($assignment);
                            $proofLabel = $proofCount === 0 ? '0 proofs' : ($proofCount === 1 ? '1 proof uploaded' : $proofCount . ' proofs uploaded');
                            $metaParts = array(hrms_field_date($assignment['assignment_date'] ?? null), $displayStatus['label'], $proofLabel);
                            if ($isActive && !empty($assignment['tracking_started_at'])) {
                                $metaParts[] = 'Started ' . date('g:i A', strtotime((string) $assignment['tracking_started_at']));
                            }
                            if ($isActive && in_array($live, array('live', 'active'), true)) {
                                $metaParts[] = 'GPS live';
                            }
                            $cardClasses = 'fieldops-work-card' . ($isActive ? ' is-active-work active-field-work' : '');
                        ?>
                            <article class="<?= hrms_field_e($cardClasses); ?>" data-assignment-row data-assignment-id="<?= $id; ?>">
                                <div class="fieldops-work-card-head">
                                    <div class="fieldops-work-card-title">
                                        <strong><?= hrms_field_e($assignment['title'] ?? 'Field Assignment'); ?></strong>
                                        <small><?= hrms_field_e($workTypeLabel); ?><?= !empty($assignment['assignment_no']) ? ' · ' . hrms_field_e($assignment['assignment_no']) : ''; ?></small>
                                    </div>
                                    <span class="fieldops-badge <?= hrms_field_e($displayStatus['class']); ?>"><?= hrms_field_e($displayStatus['label']); ?></span>
                                </div>
                                <div class="fieldops-work-card-body">
                                    <div class="fieldops-work-destination-compact">
                                        <span>Destination<?php if ($hasDestination): ?> · <span class="fieldops-badge success" style="display:inline-flex;vertical-align:middle;">Mapped</span><?php endif; ?></span>
                                        <strong><?= hrms_field_e($destinationLabel); ?></strong>
                                        <?php if ($destinationAddress !== ''): ?><small><?= hrms_field_e($destinationAddress); ?></small><?php endif; ?>
                                    </div>
                                    <div class="fieldops-work-meta-line"><?= hrms_field_e(implode(' · ', $metaParts)); ?></div>
                                    <?php if ($multidaySummary !== ''): ?>
                                        <div class="fieldops-work-multiday"><?= hrms_field_e($multidaySummary); ?></div>
                                    <?php endif; ?>
                                    <?php if ($isMultiDay && !empty($dayRecords)): ?>
                                        <details class="fieldops-work-expand">
                                            <summary>Day history</summary>
                                            <div class="fieldops-work-expand-body">
                                                <?php foreach ($dayRecords as $day): ?>
                                                    <div class="fieldops-work-day-mini">
                                                        <strong><?= hrms_field_e(hrms_field_date($day['assignment_date'] ?? null)); ?></strong>
                                                        <span><?= hrms_field_e(str_replace('_', ' ', (string) ($day['day_status'] ?? 'planned'))); ?></span>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </details>
                                    <?php endif; ?>
                                    <div class="fieldops-work-budget-slot" data-fieldops-budget-slot="<?= $id; ?>" data-assignment-id="<?= $id; ?>">
                                        <span class="fieldops-work-budget-copy">Travel budget status loading…</span>
                                    </div>
                                </div>
                                <div class="fieldops-work-actions">
                                    <a class="fieldops-btn primary" href="#field-operations-my-work" data-route="field-operations-my-work"><i data-lucide="arrow-up-right"></i><?= $isReview || $isClosed ? 'View Visit' : 'Continue Visit'; ?></a>
                                    <?php if ($hasDestination): ?>
                                        <button type="button" class="fieldops-btn" data-fieldops-nav-lat="<?= hrms_field_e($assignment['destination_lat'] ?? ''); ?>" data-fieldops-nav-lng="<?= hrms_field_e($assignment['destination_lng'] ?? ''); ?>"><i data-lucide="map"></i>Navigate</button>
                                    <?php endif; ?>
                                    <?php if (!$isReview && !$isClosed): ?>
                                        <button type="button" class="fieldops-btn" data-fieldops-detail="<?= $id; ?>"><i data-lucide="panel-right-open"></i>Details</button>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </article>
    </section>

    <!-- ================================================================
         Phase 1: Field Team tab (Manager / Admin)
         ================================================================ -->
    <?php if ($showFieldTeamTab): ?>
    <section class="fieldops-panel" data-fieldops-panel="fieldteam">
        <!-- Field Team Map -->
        <article class="fieldops-card fieldops-fieldteam-map-card">
            <div class="fieldops-card-head">
                <div><h3><i data-lucide="map-pin"></i> Field Team Map</h3><p>Live positions of your field team. Select a pin to assign work.</p></div>
                <div style="display:flex;gap:.5rem;align-items:center;">
                    <span class="fieldops-map-legend"><span class="fo-dot fo-dot-on_field_work"></span>On Field</span>
                    <span class="fieldops-map-legend"><span class="fo-dot fo-dot-available"></span>Available</span>
                    <span class="fieldops-map-legend"><span class="fo-dot fo-dot-offline"></span>Offline</span>
                    <button type="button" class="fieldops-btn" data-fieldops-action="reloadFieldTeam"><i data-lucide="refresh-cw"></i>Refresh map</button>
                </div>
            </div>
            <div id="fo-fieldteam-map" class="fieldops-fieldteam-map"></div>
        </article>

        <!-- Field Team Cards -->
        <article class="fieldops-card" style="margin-top:.875rem">
            <div class="fieldops-card-head">
                <div><h3><i data-lucide="users"></i> Field Team</h3><p>Availability, assignment, last location. Click <strong>Assign Work</strong> to dispatch.</p></div>
            </div>
            <div class="fieldops-card-body">
                <div id="fo-fieldteam-list" class="fieldops-mywork-grid" data-fieldteam-container>
                    <div class="fieldops-empty">Loading field team…</div>
                </div>
            </div>
        </article>
    </section>
    <?php endif; ?>

    <?php if (false): /* Retired Settings landing markup. The active workspace is the card hub below. */ ?>
    <section class="fieldops-panel" data-fieldops-panel="configs-legacy">
        <div class="fieldops-workspace">
            <article class="fieldops-card">
                <div class="fieldops-card-head">
                    <div>
                        <h3>Field Agent Profiles</h3>
                        <p>Field Agent setup and travel policy assignment. Team travel totals live under Travel Budget.</p>
                    </div>
                    <?php if ($canConfigureProfiles): ?>
                        <div class="fieldops-actions">
                            <button type="button" class="fieldops-btn" data-fieldops-open="travelPolicy"><i data-lucide="settings-2"></i>Configure Travel Policies</button>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="fieldops-card-body">
                    <?php
                        $activePolicyCount = 0;
                        foreach ((is_array($travel_policies ?? null) ? $travel_policies : array()) as $_tp) {
                            if ((string) ($_tp['status'] ?? '') === 'active') { $activePolicyCount++; }
                        }
                        $activeAgentCount = 0;
                        foreach ($fieldProfiles as $_fp) {
                            if ((string) ($_fp['status'] ?? '') === 'active') { $activeAgentCount++; }
                        }
                    ?>
                    <div class="fieldops-mywork-summary" style="margin-bottom:0.75rem;">
                        <span><strong><?= (int) $activeAgentCount; ?></strong> Field Agent<?= $activeAgentCount === 1 ? '' : 's'; ?></span>
                        <span><strong><?= (int) $activePolicyCount; ?></strong> travel polic<?= $activePolicyCount === 1 ? 'y' : 'ies'; ?> configured</span>
                    </div>
                    <?php if (empty($fieldProfiles)): ?>
                        <div class="fieldops-empty">No field agents configured. Use the form on the right to enable an employee for Field Operations.</div>
                    <?php else: ?>
                        <div class="fieldops-table-wrap">
                            <table class="fieldops-table">
                                <thead><tr><th>Employee</th><th>Department / Manager</th><th>Work Rules</th><th>Radius</th><th>Travel Policy</th><th>Field Work Enabled</th></tr></thead>
                                <tbody>
                                <?php foreach ($fieldProfiles as $profile): ?>
                                    <?php
                                        $tpName = trim((string) ($profile['travel_policy_name'] ?? ''));
                                        $tpVehicle = trim((string) ($profile['travel_policy_vehicle'] ?? ''));
                                        $tpFuel = trim((string) ($profile['travel_policy_fuel'] ?? ''));
                                        $tpMethod = trim((string) ($profile['travel_policy_method'] ?? ''));
                                        $tpRate = $profile['travel_policy_rate'] ?? null;
                                        $tpMileage = $profile['travel_policy_mileage'] ?? null;
                                        $tpFuelPrice = $profile['travel_policy_fuel_price'] ?? null;
                                        $tpCurrency = (string) ($profile['travel_policy_currency'] ?? 'INR');
                                        if ($tpName !== '') {
                                            $tpLabel = ($tpVehicle !== '' ? $tpVehicle : $tpName) . ($tpFuel !== '' ? (' — ' . ucfirst($tpFuel)) : '');
                                            if ($tpMethod === 'fuel_formula') {
                                                $tpSub = 'Fuel formula · ' . ($tpMileage !== null && $tpMileage !== '' ? ($tpMileage . ' km/L') : '—') . ' · ' . $tpCurrency . ' ' . ($tpFuelPrice !== null && $tpFuelPrice !== '' ? $tpFuelPrice : '—') . '/L';
                                            } else {
                                                $tpSub = $tpRate !== null && $tpRate !== '' ? ($tpCurrency . ' ' . $tpRate . ' / km') : 'Configured';
                                            }
                                        } else {
                                            $tpLabel = 'Travel policy not configured';
                                            $tpSub = 'Uses brand default when available';
                                        }
                                    ?>
                                    <tr>
                                        <td><strong><?= hrms_field_e($profile['display_name'] ?? '-'); ?></strong><small><?= hrms_field_e($profile['employee_code'] ?? ''); ?></small></td>
                                        <td><strong><?= hrms_field_e(($profile['department_name'] ?? '') !== '' ? $profile['department_name'] : '—'); ?></strong><small><?= hrms_field_e(($profile['manager_name'] ?? '') !== '' ? ('Manager: ' . $profile['manager_name']) : 'Manager: —'); ?></small></td>
                                        <td><small>Tracking: <?= !empty($profile['tracking_required']) ? 'Yes' : 'No'; ?> · Proof: <?= !empty($profile['proof_required']) ? 'Yes' : 'No'; ?> · Geofence: <?= !empty($profile['geofence_required']) ? 'Yes' : 'No'; ?> · Manager review: <?= !empty($profile['manager_review_required']) ? 'Yes' : 'No'; ?></small></td>
                                        <td><?= hrms_field_e($profile['default_radius_meters'] ?? '100'); ?> m</td>
                                        <td>
                                            <strong><?= hrms_field_e($tpLabel); ?></strong>
                                            <small><?= hrms_field_e($tpSub); ?></small>
                                            <?php if ($canConfigureProfiles): ?>
                                                
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="fieldops-badge <?= hrms_field_e(hrms_field_badge_class($profile['status'] ?? 'active')); ?>"><?= ((string) ($profile['status'] ?? '') === 'active') ? 'Yes' : 'No'; ?></span>
                                            <?php if ($canConfigureProfiles): ?>
                                                <?php $isActive = ((string) ($profile['status'] ?? 'inactive') === 'active'); ?>
                                                <button type="button" class="fieldops-btn" data-fieldops-profile-status-id="<?= (int) ($profile['id'] ?? 0); ?>" data-fieldops-profile-status-value="<?= $isActive ? 'inactive' : 'active'; ?>"><?= $isActive ? 'Disable' : 'Enable'; ?></button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </article>

            <aside class="fieldops-card">
                <div class="fieldops-card-head"><div><h3>Configure Field Agent</h3><p>Enables an employee for field assignments and defines Field Operations evidence rules only.</p></div></div>
                <div class="fieldops-card-body">
                    <form data-fieldops-form="profile" class="fieldops-form-grid">
                        <div class="fieldops-field full"><label>Employee</label><select name="user_id" required><option value="">Select employee</option><?php foreach ($employees as $emp): ?><option value="<?= (int) ($emp['id'] ?? 0); ?>"><?= hrms_field_e($emp['display_name'] ?? '-'); ?> <?= !empty($emp['employee_code']) ? '(' . hrms_field_e($emp['employee_code']) . ')' : ''; ?></option><?php endforeach; ?></select></div>
                        <div class="fieldops-field"><label>Profile Name</label><input name="profile_name" value="Field Agent" required></div>
                        <div class="fieldops-field"><label>Default Geofence Radius (m)</label><input type="number" min="10" max="5000" name="default_radius_meters" value="100"></div>
                        <div class="fieldops-field full"><label>Travel Policy</label>
                            <select name="travel_policy_id">
                                <option value="">Brand default / not configured</option>
                                <?php foreach ((is_array($travel_policies ?? null) ? $travel_policies : array()) as $tp): if ((string) ($tp['status'] ?? '') !== 'active') continue; ?>
                                    <option value="<?= (int) ($tp['id'] ?? 0); ?>"><?= hrms_field_e($tp['policy_name'] ?? 'Policy'); ?><?= !empty($tp['is_default']) ? ' (Default)' : ''; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="fieldops-field full fieldops-checks">
                            <label class="fieldops-check"><input type="checkbox" name="tracking_required" value="1" checked> Tracking required</label>
                            <label class="fieldops-check"><input type="checkbox" name="proof_required" value="1" checked> Proof required</label>
                            <label class="fieldops-check"><input type="checkbox" name="geofence_required" value="1" checked> Geofence required</label>
                            <label class="fieldops-check"><input type="checkbox" name="manager_review_required" value="1" checked> Manager review required</label>
                            <label class="fieldops-check"><input type="checkbox" name="field_work_enabled" value="1" checked> Field Operations Enabled</label>
                        </div>
                        <div class="fieldops-field full"><label>Notes</label><textarea name="notes" placeholder="Optional field-agent configuration note"></textarea></div>
                        <input type="hidden" name="status" value="inactive">
                        <div class="fieldops-actions full"><button type="submit" class="fieldops-btn primary"><i data-lucide="save"></i>Save Field Agent</button></div>
                    </form>
                </div>
            </aside>
        </div>
    </section>

    <?php endif; ?>
    <?php
        $foActiveProfiles = 0;
        $foTrackingProfiles = 0;
        $foProofProfiles = 0;
        $foReviewProfiles = 0;
        foreach ($fieldProfiles as $foProfile) {
            if ((string) ($foProfile['status'] ?? '') !== 'active') { continue; }
            $foActiveProfiles++;
            if (!empty($foProfile['tracking_required'])) { $foTrackingProfiles++; }
            if (!empty($foProfile['proof_required'])) { $foProofProfiles++; }
            if (!empty($foProfile['manager_review_required'])) { $foReviewProfiles++; }
        }
        $foActiveWorkTypes = 0;
        foreach ($workTypes as $foWorkType) {
            if ((string) ($foWorkType['status'] ?? 'active') === 'active') { $foActiveWorkTypes++; }
        }
        $foActiveTravelPolicies = 0;
        foreach ((is_array($travel_policies ?? null) ? $travel_policies : array()) as $foTravelPolicy) {
            if ((string) ($foTravelPolicy['status'] ?? '') === 'active') { $foActiveTravelPolicies++; }
        }
    ?>
    <section class="fieldops-panel fo-settings-page" data-fieldops-panel="configs" aria-label="Field Operations settings">
        <div class="fo-set-split" data-fo-settings-split>
            <aside class="fo-set-pane fo-set-list" aria-label="Settings">
                <header class="fo-set-pane-head"><div><h2>Configuration</h2><p>Choose a setting to view or manage its existing rules.</p></div><span class="fo-set-count">7 settings</span></header>
                <div class="fo-set-records" data-fo-settings-hub>
                    <button type="button" class="fo-settings-card fo-set-record is-active" data-fo-settings-pick="fieldteam" data-fo-settings-card="field team">
                        <span class="fo-settings-icon"><i data-lucide="users-round"></i></span><span class="fo-set-record-main"><strong>Field Team</strong><small><?= (int) $foActiveProfiles; ?> active field profile<?= $foActiveProfiles === 1 ? '' : 's'; ?></small></span><i class="fo-set-chevron" data-lucide="chevron-right"></i>
                    </button>
                    <button type="button" class="fo-settings-card fo-set-record" data-fo-settings-pick="worktypes" data-fo-settings-card="work types">
                        <span class="fo-settings-icon"><i data-lucide="briefcase-business"></i></span><span class="fo-set-record-main"><strong>Work Types</strong><small><?= (int) $foActiveWorkTypes; ?> active work type<?= $foActiveWorkTypes === 1 ? '' : 's'; ?></small></span><i class="fo-set-chevron" data-lucide="chevron-right"></i>
                    </button>
                    <button type="button" class="fo-settings-card fo-set-record" data-fo-settings-pick="tracking" data-fo-settings-card="tracking policy">
                        <span class="fo-settings-icon"><i data-lucide="radar"></i></span><span class="fo-set-record-main"><strong>Tracking Policy</strong><small><?= (int) $foTrackingProfiles; ?> profile<?= $foTrackingProfiles === 1 ? '' : 's'; ?> require tracking</small></span><i class="fo-set-chevron" data-lucide="chevron-right"></i>
                    </button>
                    <button type="button" class="fo-settings-card fo-set-record" data-fo-settings-pick="proof" data-fo-settings-card="proof completion">
                        <span class="fo-settings-icon"><i data-lucide="file-check-2"></i></span><span class="fo-set-record-main"><strong>Proof &amp; Completion</strong><small><?= (int) $foProofProfiles; ?> profile<?= $foProofProfiles === 1 ? '' : 's'; ?> require proof</small></span><i class="fo-set-chevron" data-lucide="chevron-right"></i>
                    </button>
                    <button type="button" class="fo-settings-card fo-set-record" data-fo-settings-pick="approvals" data-fo-settings-card="approvals">
                        <span class="fo-settings-icon"><i data-lucide="badge-check"></i></span><span class="fo-set-record-main"><strong>Approvals</strong><small><?= (int) $foReviewProfiles; ?> profile<?= $foReviewProfiles === 1 ? '' : 's'; ?> require manager review</small></span><i class="fo-set-chevron" data-lucide="chevron-right"></i>
                    </button>
                    <button type="button" class="fo-settings-card fo-set-record" data-fo-settings-pick="attendance" data-fo-settings-card="attendance integration">
                        <span class="fo-settings-icon"><i data-lucide="calendar-check-2"></i></span><span class="fo-set-record-main"><strong>Attendance Integration</strong><small>No Field Operations override</small></span><i class="fo-set-chevron" data-lucide="chevron-right"></i>
                    </button>
                    <button type="button" class="fo-settings-card fo-set-record" data-fo-settings-pick="permissions" data-fo-settings-card="permissions">
                        <span class="fo-settings-icon"><i data-lucide="shield-check"></i></span><span class="fo-set-record-main"><strong>Permissions</strong><small>Managed by HRMS roles</small></span><i class="fo-set-chevron" data-lucide="chevron-right"></i>
                    </button>
                    <div class="fo-settings-empty" data-fo-settings-empty hidden>No settings match your search.</div>
                </div>
            </aside>

            <div class="fo-set-pane fo-set-detail-pane" data-fo-settings-detail-pane>
                <section class="fo-set-detail" data-fo-settings-detail="fieldteam">
                    <header class="fo-set-detail-head">
                        <span class="fo-set-hero-icon"><i data-lucide="users-round"></i></span>
                        <div class="fo-set-detail-title"><h3>Field Team</h3><p>Enable employees for field work and set their core operating rules. Identity, department, manager and field access come from Employee Master.</p></div>
                        <div class="fo-set-detail-actions"><?php if ($canConfigureProfiles): ?><button type="button" class="fieldops-btn primary" data-fieldops-open="fieldProfile"><i data-lucide="user-plus"></i>Configure member</button><?php endif; ?></div>
                    </header>
                    <div class="fo-set-detail-body">
                        <div class="fo-set-kpis">
                            <div class="fo-set-kpi"><span class="fo-set-kpi-icon"><i data-lucide="user-check"></i></span><div><b><?= (int) $foActiveProfiles; ?></b><small>Active profiles</small></div></div>
                            <div class="fo-set-kpi"><span class="fo-set-kpi-icon"><i data-lucide="radar"></i></span><div><b><?= (int) $foTrackingProfiles; ?></b><small>Require tracking</small></div></div>
                            <div class="fo-set-kpi"><span class="fo-set-kpi-icon"><i data-lucide="file-check-2"></i></span><div><b><?= (int) $foProofProfiles; ?></b><small>Require proof</small></div></div>
                        </div>
                        <section class="fo-set-sec">
                            <div class="fo-set-sec-head"><span class="fo-set-sec-no"></span><h4>Field team profiles</h4></div>
                            <div class="fo-set-filter"><input type="search" data-fo-profile-search placeholder="Search employees…" aria-label="Search employees"><select data-fo-profile-filter aria-label="Profile status"><option value="">All statuses</option><option value="active">Active</option><option value="inactive">Inactive</option><option value="archived">Archived</option></select></div>
                            <?php if (empty($fieldProfiles)): ?><div class="fieldops-empty">No employees are enabled for Field Operations.</div><?php else: ?>
                            <div class="fo-set-table-wrap"><table class="fo-set-table"><thead><tr><th>Employee</th><th>Team / manager</th><th>Field rules</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                            <?php foreach ($fieldProfiles as $profile): $foProfileActive = (string) ($profile['status'] ?? '') === 'active'; ?>
                                <tr data-fo-profile-row data-profile-status="<?= hrms_field_e($profile['status'] ?? 'inactive'); ?>">
                                    <td><div class="fo-set-person"><span class="fo-set-glyph"><i data-lucide="user-round"></i></span><div class="fo-set-cell"><strong><?= hrms_field_e($profile['display_name'] ?? '-'); ?></strong><small><?= hrms_field_e($profile['employee_code'] ?? ''); ?></small></div></div></td>
                                    <td><div class="fo-set-cell"><strong><?= hrms_field_e($profile['department_name'] ?? '—'); ?></strong><small><?= !empty($profile['manager_name']) ? 'Manager: ' . hrms_field_e($profile['manager_name']) : 'Manager not set'; ?></small></div></td>
                                    <td><div class="fo-set-chips"><span class="fo-set-chip"><?= !empty($profile['tracking_required']) ? 'Tracking' : 'No tracking'; ?></span><span class="fo-set-chip"><?= !empty($profile['proof_required']) ? 'Proof' : 'No proof'; ?></span><span class="fo-set-chip"><?= hrms_field_e(rtrim(rtrim(number_format((float) ($profile['default_radius_meters'] ?? 100), 2, '.', ''), '0'), '.')); ?> m</span></div></td>
                                    <td><span class="fieldops-badge <?= hrms_field_e(hrms_field_badge_class($profile['status'] ?? 'inactive')); ?>"><?= hrms_field_e(ucfirst($profile['status'] ?? 'inactive')); ?></span></td><td class="fo-set-actions"><?php if ($canConfigureProfiles): ?><button type="button" class="fieldops-btn fo-set-menu-trigger" data-fo-profile-menu="<?= (int) ($profile['id'] ?? 0); ?>" aria-label="Profile actions" aria-haspopup="dialog" aria-expanded="false"><i data-lucide="ellipsis"></i></button><?php endif; ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr data-fo-profile-empty hidden><td colspan="5" class="fo-set-no-results">No field profiles match your filters.</td></tr>
                            </tbody></table></div>
                            <?php endif; ?>
                        </section>
                    </div>
                </section>

                <section class="fo-set-detail" data-fo-settings-detail="worktypes" hidden>
                    <header class="fo-set-detail-head">
                        <span class="fo-set-hero-icon"><i data-lucide="briefcase-business"></i></span>
                        <div class="fo-set-detail-title"><h3>Work Types</h3><p>Define assignment defaults for duration, location radius, and work evidence. Edit only the defaults supported by the current assignment model.</p></div>
                        <div class="fo-set-detail-actions"><button type="button" class="fieldops-btn primary" data-fieldops-open="workType"><i data-lucide="plus"></i>New work type</button></div>
                    </header>
                    <div class="fo-set-detail-body">
                        <div class="fo-set-kpis">
                            <div class="fo-set-kpi"><span class="fo-set-kpi-icon"><i data-lucide="briefcase-business"></i></span><div><b><?= (int) $foActiveWorkTypes; ?></b><small>Active work types</small></div></div>
                            <div class="fo-set-kpi"><span class="fo-set-kpi-icon"><i data-lucide="layers"></i></span><div><b><?= (int) count($workTypes); ?></b><small>Total work types</small></div></div>
                        </div>
                        <section class="fo-set-sec">
                            <div class="fo-set-sec-head"><span class="fo-set-sec-no"></span><h4>Existing work types</h4></div>
                            <?php if (empty($workTypes)): ?><div class="fieldops-empty">No work types are configured yet.</div><?php else: ?>
                            <div class="fo-set-table-wrap"><table class="fo-set-table"><thead><tr><th>Work type</th><th>Defaults</th><th>Status</th><th></th></tr></thead><tbody>
                            <?php foreach ($workTypes as $type): ?>
                                <tr>
                                    <td><div class="fo-set-person"><span class="fo-set-glyph"><i data-lucide="briefcase-business"></i></span><div class="fo-set-cell"><strong><?= hrms_field_e($type['type_name'] ?? '-'); ?></strong><small><?= hrms_field_e($type['type_code'] ?? ''); ?></small></div></div></td>
                                    <td><div class="fo-set-chips"><span class="fo-set-chip"><?= !empty($type['default_tracking_required']) ? 'Tracking' : 'No tracking'; ?></span><span class="fo-set-chip"><?= !empty($type['default_proof_required']) ? 'Proof' : 'No proof'; ?></span><span class="fo-set-chip"><?= hrms_field_e(rtrim(rtrim(number_format((float) ($type['default_radius_meters'] ?? 100), 2, '.', ''), '0'), '.')); ?> m</span></div></td>
                                    <td><span class="fieldops-badge <?= hrms_field_e(hrms_field_badge_class($type['status'] ?? 'active')); ?>"><?= hrms_field_e($type['status'] ?? 'active'); ?></span></td>
                                    <td class="fo-set-actions"><button type="button" class="fieldops-btn" data-fieldops-edit-work-type="<?= (int) ($type['id'] ?? 0); ?>"><i data-lucide="pencil"></i>Edit</button></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody></table></div>
                            <?php endif; ?>
                        </section>
                    </div>
                </section>

                <section class="fo-set-detail" data-fo-settings-detail="tracking" hidden>
                    <header class="fo-set-detail-head"><span class="fo-set-hero-icon"><i data-lucide="radar"></i></span><div class="fo-set-detail-title"><h3>Tracking Policy</h3><p>How existing field-work rules require live tracking.</p></div><div class="fo-set-detail-actions"><button type="button" class="fieldops-btn" data-fo-settings-pick="fieldteam"><i data-lucide="users-round"></i>Open Field Team</button></div></header>
                    <div class="fo-set-detail-body"><section class="fo-set-sec"><div class="fo-set-sec-head"><span class="fo-set-sec-no"></span><h4>Tracking policy is profile and work-type based</h4></div><div class="fo-set-sec-body"><p>Tracking is required only when the selected Field Team profile or work type requires it. Assignment Location uses the existing authorized tracking service; this page does not create a second tracking policy store.</p><div class="fo-settings-facts"><div class="fo-settings-fact"><span>Profiles requiring tracking</span><strong><?= (int) $foTrackingProfiles; ?></strong></div><div class="fo-settings-fact"><span>Where to change it</span><strong>Field Team or Work Types</strong></div></div></div></section></div>
                </section>

                <section class="fo-set-detail" data-fo-settings-detail="proof" hidden>
                    <header class="fo-set-detail-head"><span class="fo-set-hero-icon"><i data-lucide="file-check-2"></i></span><div class="fo-set-detail-title"><h3>Proof &amp; Completion</h3><p>How existing field-work rules require proof.</p></div><div class="fo-set-detail-actions"><button type="button" class="fieldops-btn" data-fo-settings-pick="worktypes"><i data-lucide="briefcase-business"></i>Open Work Types</button></div></header>
                    <div class="fo-set-detail-body"><section class="fo-set-sec"><div class="fo-set-sec-head"><span class="fo-set-sec-no"></span><h4>Proof requirements remain assignment-specific</h4></div><div class="fo-set-sec-body"><p>Field-team profiles and work types provide the default proof requirement. Completed work follows the existing proof upload and review workflow; no separate document store is created here.</p><div class="fo-settings-facts"><div class="fo-settings-fact"><span>Profiles requiring proof</span><strong><?= (int) $foProofProfiles; ?></strong></div><div class="fo-settings-fact"><span>Where to change it</span><strong>Field Team or Work Types</strong></div></div></div></section></div>
                </section>

                <section class="fo-set-detail" data-fo-settings-detail="approvals" hidden>
                    <header class="fo-set-detail-head"><span class="fo-set-hero-icon"><i data-lucide="badge-check"></i></span><div class="fo-set-detail-title"><h3>Approvals</h3><p>How existing work rules require manager review.</p></div><div class="fo-set-detail-actions"><button type="button" class="fieldops-btn" data-fo-settings-pick="worktypes"><i data-lucide="briefcase-business"></i>Open Work Types</button></div></header>
                    <div class="fo-set-detail-body"><section class="fo-set-sec"><div class="fo-set-sec-head"><span class="fo-set-sec-no"></span><h4>Manager review follows existing work rules</h4></div><div class="fo-set-sec-body"><p>Profiles and work types can require manager review. The existing Field Work review queue remains the operational approval surface; expense claims are reviewed separately in Expense Claims.</p><div class="fo-settings-facts"><div class="fo-settings-fact"><span>Profiles requiring review</span><strong><?= (int) $foReviewProfiles; ?></strong></div><div class="fo-settings-fact"><span>Review workspace</span><strong>Field Work Reviews</strong></div></div></div></section></div>
                </section>

                <section class="fo-set-detail" data-fo-settings-detail="attendance" hidden>
                    <header class="fo-set-detail-head"><span class="fo-set-hero-icon"><i data-lucide="calendar-check-2"></i></span><div class="fo-set-detail-title"><h3>Attendance Integration</h3><p>The intentional boundary between Field Operations and Attendance.</p></div></header>
                    <div class="fo-set-detail-body"><section class="fo-set-sec"><div class="fo-set-sec-head"><span class="fo-set-sec-no"></span><h4>Attendance stays independent by design</h4></div><div class="fo-set-sec-body"><p>Field Operations does not override attendance, GPS/photo attendance validation, or attendance policy. Those checks continue in the Attendance module, preventing duplicate records and conflicting policy sources.</p><div class="fo-settings-facts"><div class="fo-settings-fact"><span>Field Operations setting</span><strong>None</strong></div><div class="fo-settings-fact"><span>System owner</span><strong>Attendance</strong></div></div></div></section></div>
                </section>

                <section class="fo-set-detail" data-fo-settings-detail="permissions" hidden>
                    <header class="fo-set-detail-head"><span class="fo-set-hero-icon"><i data-lucide="shield-check"></i></span><div class="fo-set-detail-title"><h3>Permissions</h3><p>The existing HRMS permissions that govern this workspace.</p></div></header>
                    <div class="fo-set-detail-body"><section class="fo-set-sec"><div class="fo-set-sec-head"><span class="fo-set-sec-no"></span><h4>Configuration is protected by existing HRMS permissions</h4></div><div class="fo-set-sec-body"><p>Only users with <code>field_operations.manage</code> (or the existing wildcard) can configure field profiles and work types. Role and user-permission assignment remain in the HRMS Roles &amp; Permissions workflow.</p><div class="fo-settings-facts"><div class="fo-settings-fact"><span>Workspace access</span><strong><code>field_operations.view</code></strong></div><div class="fo-settings-fact"><span>Configuration access</span><strong><code>field_operations.manage</code></strong></div></div></div></section></div>
                </section>
            </div>
        </div>
    </section>

    <?php if (false && $showTravelBudgetTab): /* legacy assignment-level budget workspace retained only as source compatibility */ ?>
    <section class="fieldops-panel" data-fieldops-panel="travelbudget">
        <article class="fieldops-card" data-fieldops-travel-budget>
            <div class="fieldops-card-head">
                <div>
                    <h3>Travel &amp; Fuel Budget</h3>
                    <p>Tracked field travel, budget requests, approvals, and manual allocations.</p>
                </div>
                <div class="fieldops-actions">
                    <?php if ($canConfigureProfiles): ?>
                        <button type="button" class="fieldops-btn" data-fieldops-open="travelPolicy"><i data-lucide="settings-2"></i>Travel Policies</button>
                    <?php endif; ?>
                    <button type="button" class="fieldops-btn" data-fieldops-travel-refresh><i data-lucide="refresh-cw"></i>Refresh</button>
                </div>
            </div>
            <div class="fieldops-card-body">
                <form class="fieldops-form-grid" data-fieldops-travel-filters style="margin-bottom:0.75rem;">
                    <div class="fieldops-field"><label>Period</label>
                        <select name="period" data-fieldops-travel-period>
                            <option value="today">Today</option>
                            <option value="week">This Week</option>
                            <option value="month" selected>This Month</option>
                            <option value="custom">Custom Range</option>
                        </select>
                    </div>
                    <div class="fieldops-field" data-fieldops-travel-custom hidden><label>Start</label><input type="date" name="start_date" data-fieldops-travel-start></div>
                    <div class="fieldops-field" data-fieldops-travel-custom hidden><label>End</label><input type="date" name="end_date" data-fieldops-travel-end></div>
                    <div class="fieldops-field"><label>Employee</label>
                        <select name="employee_user_id" data-fieldops-travel-employee>
                            <option value="">All field agents</option>
                            <?php foreach ($fieldProfiles as $profile): if ((string) ($profile['status'] ?? '') !== 'active') continue; ?>
                                <option value="<?= (int) ($profile['user_id'] ?? 0); ?>"><?= hrms_field_e($profile['display_name'] ?? '-'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="fieldops-field"><label>Request Status</label>
                        <select name="request_status" data-fieldops-travel-status>
                            <option value="">All</option>
                            <option value="submitted">Submitted</option>
                            <option value="approved">Approved</option>
                            <option value="allocated">Allocated</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                </form>
                <div class="fieldops-travel-kpis" data-fieldops-travel-kpis>
                    <div class="fieldops-travel-kpi"><span>Eligible Distance</span><strong data-k="distance">—</strong></div>
                    <div class="fieldops-travel-kpi"><span>Estimated Cost</span><strong data-k="estimated">—</strong></div>
                    <div class="fieldops-travel-kpi"><span>Requested</span><strong data-k="requested">—</strong></div>
                    <div class="fieldops-travel-kpi"><span>Approved</span><strong data-k="approved">—</strong></div>
                    <div class="fieldops-travel-kpi"><span>Allocated</span><strong data-k="allocated">—</strong></div>
                    <div class="fieldops-travel-kpi"><span>Pending</span><strong data-k="pending">—</strong></div>
                </div>
                <div class="fieldops-card-head" style="margin-top:1rem;padding:0;">
                    <div><h3 style="font-size:0.95rem;">Travel Budget Requests</h3><p>Employee requests waiting for approval, allocation, or final review.</p></div>
                    <span class="fieldops-badge info" data-fieldops-travel-request-count>0 requests</span>
                </div>
                <div class="fieldops-table-wrap">
                    <table class="fieldops-table">
                        <thead><tr><th>Employee</th><th>Assignment</th><th>Request date</th><th>Distance basis</th><th>Estimated</th><th>Requested</th><th>Approved</th><th>Status</th><th>Actions</th></tr></thead>
                        <tbody data-fieldops-travel-requests><tr><td colspan="9"><div class="fieldops-empty">No travel budget requests in this period.</div></td></tr></tbody>
                    </table>
                </div>
                <div class="fieldops-card-head" style="margin-top:1rem;padding:0;">
                    <div><h3 style="font-size:0.95rem;">Team Travel Summary</h3><p>Distance and budget totals for Field Agents in the selected period.</p></div>
                </div>
                <div class="fieldops-table-wrap">
                    <table class="fieldops-table">
                        <thead><tr><th>Employee</th><th>Distance</th><th>Est. Cost</th><th>Requested</th><th>Approved</th><th>Allocated</th><th>Pending</th><th>Action</th></tr></thead>
                        <tbody data-fieldops-travel-employees><tr><td colspan="8"><div class="fieldops-empty">No eligible field travel in this period.</div></td></tr></tbody>
                    </table>
                </div>
            </div>
        </article>
    </section>
    <?php endif; ?>

    <?php if ($showTravelBudgetTab || $isFieldAgent): ?>
    <section class="fieldops-panel" data-fieldops-panel="travelbudget">
        <div class="fo-claims-page" data-fo-claims-workspace>
            <header class="fo-claims-header">
                <div><span class="fo-eyebrow"><i data-lucide="wallet-cards"></i> Field reimbursement</span><h2>Travel &amp; Claims</h2><p>Review field travel, distance evidence and monthly reimbursement claims.</p></div>
                <div class="fo-claims-header-actions">
                    <label><span>Month</span><input type="month" data-fo-claims-month></label>
                    <label><span>Employee</span><select data-fo-claims-employee><option value="">My / team scope</option><?php foreach ($fieldProfiles as $profile): if ((string) ($profile['status'] ?? '') !== 'active') continue; ?><option value="<?= (int) ($profile['user_id'] ?? 0); ?>"><?= hrms_field_e($profile['display_name'] ?? '-'); ?></option><?php endforeach; ?></select></label>
                    <label><span>Claim status</span><select data-fo-claims-status><option value="">All claims</option><option value="submitted">Submitted</option><option value="manager_review">Manager review</option><option value="needs_clarification">Needs clarification</option><option value="approved">Approved</option><option value="rejected">Rejected</option><option value="sent_to_finance">Sent to Finance</option></select></label>
                    <button type="button" class="fieldops-btn" data-fo-claims-refresh><i data-lucide="refresh-cw"></i>Refresh</button>
                    <button type="button" class="fieldops-btn primary" data-fo-claims-submit><i data-lucide="send"></i>Submit Monthly Claim</button>
                </div>
            </header>
            <div class="fo-claims-summary" data-fo-claims-summary><div><span>Trips</span><strong data-k="trips">—</strong></div><div><span>GPS tracked</span><strong data-k="tracked">—</strong></div><div><span>Eligible</span><strong data-k="eligible">—</strong></div><div><span>Pending review</span><strong data-k="review">—</strong></div><div><span>Monthly claims</span><strong data-k="claims">—</strong></div></div>
            <div class="fo-claims-grid">
                <aside class="fieldops-card fo-claims-list-card"><div class="fieldops-card-head"><div><h3>Trips &amp; Claims</h3><p>Monthly field-travel evidence and submitted claims.</p></div></div><div class="fo-claims-tabs" role="tablist"><button type="button" class="is-active" data-fo-claims-list-tab="trips">Trips</button><button type="button" data-fo-claims-list-tab="claims">Claims</button></div><div class="fieldops-card-body"><div class="fo-claims-list" data-fo-claims-list><div class="fieldops-empty">Loading monthly travel…</div></div></div></aside>
                <section class="fieldops-card fo-claims-map-card"><div class="fieldops-card-head"><div><h3>Route &amp; evidence</h3><p data-fo-claims-route-caption>Select a field trip to inspect its authorized tracking evidence.</p></div><div><span class="fieldops-badge neutral" data-fo-claims-route-state>Route unavailable</span><button type="button" class="fieldops-btn" data-fo-claims-map-refresh><i data-lucide="refresh-cw"></i>Refresh map</button></div></div><div class="fo-claims-map" data-fo-claims-map></div><div class="fo-claims-map-facts" data-fo-claims-map-facts><span>GPS points: —</span><span>Tracked distance: —</span><span>Destination: —</span></div></section>
                <aside class="fieldops-card fo-claims-detail-card"><div class="fieldops-card-head"><div><h3 data-fo-claims-detail-title>Travel detail</h3><p data-fo-claims-detail-subtitle>Select a trip or claim.</p></div></div><nav class="fo-claims-detail-tabs" role="tablist"><button type="button" class="is-active" data-fo-claims-detail-tab="overview">Overview</button><button type="button" data-fo-claims-detail-tab="route">Route</button><button type="button" data-fo-claims-detail-tab="expenses">Expenses</button><button type="button" data-fo-claims-detail-tab="proof">Proof</button><button type="button" data-fo-claims-detail-tab="claim">Claim</button></nav><div class="fieldops-card-body"><div data-fo-claims-detail-body><div class="fieldops-empty">Select a trip to view distance evidence, proof, and claim context.</div></div></div></aside>
            </div>
            <p class="fo-claims-finance-boundary"><i data-lucide="landmark"></i> Field Operations verifies evidence and reimbursement basis. Finance remains responsible for payment, accounting, and settlement posting.</p>
        </div>
    </section>
    <?php endif; ?>

    <section class="fieldops-panel" data-fieldops-panel="worktypes">
        <article class="fieldops-card">
            <div class="fieldops-card-head"><div><h3>Field Work Types</h3><p>Default tracking/proof/geofence behavior can be inherited by assignments.</p></div></div>
            <div class="fieldops-card-body">
                <?php if (empty($workTypes)): ?><div class="fieldops-empty">No work types available. Add one from the page header.</div><?php else: ?>
                    <div class="fieldops-table-wrap"><table class="fieldops-table"><thead><tr><th>Type</th><th>Defaults</th><th>Radius</th><th>Status</th></tr></thead><tbody>
                    <?php foreach ($workTypes as $type): ?>
                        <tr><td><strong><?= hrms_field_e($type['type_name'] ?? '-'); ?></strong><small><?= hrms_field_e($type['type_code'] ?? ''); ?></small></td><td><small>Tracking <?= !empty($type['default_tracking_required']) ? 'Yes' : 'No'; ?> · Proof <?= !empty($type['default_proof_required']) ? 'Yes' : 'No'; ?> · Geofence <?= !empty($type['default_geofence_required']) ? 'Yes' : 'No'; ?></small></td><td><?= hrms_field_e($type['default_radius_meters'] ?? '-'); ?> m</td><td><span class="fieldops-badge <?= hrms_field_e(hrms_field_badge_class($type['status'] ?? 'active')); ?>"><?= hrms_field_e($type['status'] ?? 'active'); ?></span></td></tr>
                    <?php endforeach; ?>
                    </tbody></table></div>
                <?php endif; ?>
            </div>
        </article>
    </section>

    <section class="fieldops-panel" data-fieldops-panel="history">
        <article class="fieldops-card">
            <div class="fieldops-card-head">
                <div><h3><i data-lucide="archive"></i> History / Work Proof</h3><p>Finished assignments are retained as work, route, proof, policy, and manager-review evidence. They are hidden from active work by default.</p></div>
                <span class="fieldops-badge info"><?= count($historyAssignments) + ($canManageFieldOps ? count($archivedAssignments) : 0); ?> records</span>
            </div>
            <div class="fieldops-card-body">
                <div class="fieldops-history-hero">
                    <div><strong>Do not delete finished work by default</strong><p>Completed/rejected/cancelled assignments stay here as audit proof. Use Archive only to hide old finished records from normal history; evidence remains in the database.</p></div>
                    <span class="fieldops-agent-chip"><i data-lucide="shield-check"></i> Proof preserved</span>
                </div>
                <?php
                    $historySource = $isFieldAgentOnly && !empty($myHistoryAssignments) ? $myHistoryAssignments : $historyAssignments;
                    $historyCards = array_merge($historySource, $canManageFieldOps ? $archivedAssignments : array());
                ?>
                <?php if (empty($historyCards)): ?>
                    <div class="fieldops-empty">No completed work proof yet. Finished assignments will move here automatically.</div>
                <?php else: ?>
                    <div class="fieldops-history-grid">
                    <?php foreach ($historyCards as $assignment):
                        $id = (int) ($assignment['id'] ?? 0);
                        $tracking = is_array($assignment['tracking'] ?? null) ? $assignment['tracking'] : array();
                        $status = (string) ($assignment['status'] ?? 'completed');
                        $archivedAt = (string) ($assignment['archived_at'] ?? '');
                        $isArchived = $archivedAt !== '';
                        $reviewedAt = (string) ($assignment['reviewed_at'] ?? '');
                        $workEvidenceStatus = (string) (($assignment['work_evidence_status'] ?? '') ?: ($assignment['status'] ?? 'completed'));
                    ?>
                        <article class="fieldops-history-card <?= $isArchived ? 'archived' : ''; ?>" data-assignment-row data-assignment-id="<?= $id; ?>">
                            <div class="fieldops-history-head">
                                <div><strong><?= hrms_field_e($assignment['title'] ?? 'Field Assignment'); ?></strong><small><?= hrms_field_e($assignment['assignment_no'] ?? ''); ?> · <?= hrms_field_e($assignment['employee_name'] ?? '-'); ?></small></div>
                                <span class="fieldops-badge <?= hrms_field_e(hrms_field_badge_class($isArchived ? 'neutral' : $status)); ?>"><?= $isArchived ? 'Archived' : hrms_field_e(str_replace('_', ' ', $status)); ?></span>
                            </div>
                            <div class="fieldops-history-body">
                                <div class="fieldops-history-meta">
                                    <div><span>Date</span><strong><?= hrms_field_e(hrms_field_date($assignment['assignment_date'] ?? null)); ?></strong></div>
                                    <div><span>Tracking</span><strong><?= !empty($assignment['tracking_session_id']) ? 'Session #' . (int) $assignment['tracking_session_id'] : 'No session'; ?></strong></div>
                                    <div><span>Proof</span><strong><?= (int) ($assignment['proof_count'] ?? 0); ?> item(s)</strong></div>
                                    <div><span>Work Evidence</span><strong><?= hrms_field_e($workEvidenceStatus !== '' ? str_replace('_', ' ', $workEvidenceStatus) : 'not reviewed'); ?></strong></div>
                                    <div><span>Review</span><strong><?= $reviewedAt !== '' ? hrms_field_e($reviewedAt) : 'not reviewed'; ?></strong></div>
                                    <div><span>Site</span><strong><?= hrms_field_e(($assignment['site_name'] ?? '') ?: (($assignment['client_name'] ?? '') ?: 'Not set')); ?></strong></div>
                                </div>
                                <div class="fieldops-work-note"><i data-lucide="file-check-2"></i><span><?= hrms_field_e(($assignment['recommendation_reason'] ?? '') ?: 'Route, proof, employee notes, and manager decision remain available in details.'); ?></span></div>
                            </div>
                            <div class="fieldops-history-actions">
                                <button type="button" class="fieldops-btn" data-fieldops-detail="<?= $id; ?>"><i data-lucide="panel-right-open"></i>Details</button>
                                <?php if (!empty($assignment['tracking_session_id'])): ?><button type="button" class="fieldops-btn" data-fieldops-route="<?= $id; ?>"><i data-lucide="route"></i>Route</button><?php endif; ?>
                                <?php if ($canManageFieldOps && !$isArchived): ?><button type="button" class="fieldops-btn" data-fieldops-archive="<?= $id; ?>"><i data-lucide="archive"></i>Archive</button><?php endif; ?>
                                <?php if ($canManageFieldOps && $isArchived): ?><button type="button" class="fieldops-btn" data-fieldops-restore="<?= $id; ?>"><i data-lucide="archive-restore"></i>Restore</button><?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </article>
    </section>

    <section class="fieldops-panel" data-fieldops-panel="review">
        <article class="fieldops-card">
            <div class="fieldops-card-head"><div><h3>Manager Review Queue</h3><p>Review route, proof, exceptions, and employee statements to approve, clarify, or reject field work.</p></div></div>
            <div class="fieldops-card-body">
                <?php if (empty($reviewQueue)): ?><div class="fieldops-empty">No field assignments waiting for review.</div><?php else: ?>
                    <div class="fieldops-table-wrap"><table class="fieldops-table"><thead><tr><th>Assignment</th><th>Employee</th><th>Tracking</th><th>Proof</th><th>Review</th></tr></thead><tbody>
                    <?php foreach ($reviewQueue as $assignment): $id = (int) ($assignment['id'] ?? 0); $tracking = is_array($assignment['tracking'] ?? null) ? $assignment['tracking'] : array(); ?>
                        <tr data-fieldops-review-row="<?= $id; ?>"><td><strong><?= hrms_field_e($assignment['title'] ?? '-'); ?></strong><small><?= hrms_field_e($assignment['assignment_no'] ?? ''); ?></small></td><td><?= hrms_field_e($assignment['employee_name'] ?? '-'); ?></td><td><span class="fieldops-badge <?= hrms_field_e(hrms_field_badge_class($tracking['live_status'] ?? 'not linked')); ?>"><?= hrms_field_e($tracking['live_status'] ?? 'not linked'); ?></span></td><td><?= (int) ($assignment['proof_count'] ?? 0); ?></td><td><button type="button" class="fieldops-btn" data-fieldops-review="<?= $id; ?>" data-assignment-id="<?= $id; ?>"><i data-lucide="check-circle"></i>Review</button></td></tr>
                    <?php endforeach; ?>
                    </tbody></table></div>
                <?php endif; ?>
            </div>
        </article>
    </section>

    <div class="fieldops-drawer" data-fieldops-drawer="detail" aria-hidden="true">
        <div class="fieldops-drawer-backdrop" data-fieldops-close></div>
        <div class="fieldops-drawer-panel" role="dialog" aria-modal="true" aria-label="Field assignment details">
            <div class="fieldops-drawer-head">
                <div><h3>Assignment Detail</h3><p>Tracking evidence, proof count, and review context for this HRMS field assignment.</p></div>
                <button type="button" class="fieldops-icon-btn" data-fieldops-close><i data-lucide="x"></i></button>
            </div>
            <div class="fieldops-drawer-body" data-fieldops-detail-body>
                <div class="fieldops-empty">Select an assignment to view details.</div>
            </div>
            <div class="fieldops-drawer-foot" data-fieldops-detail-travel-actions style="display:none;">
                <button type="button" class="fieldops-btn primary" data-fieldops-request-travel-budget><i data-lucide="wallet"></i>Request Travel Budget</button>
            </div>
        </div>
    </div>

    <div class="fieldops-drawer" data-fieldops-drawer="travelBudgetRequest" aria-hidden="true">
        <div class="fieldops-drawer-backdrop" data-fieldops-close></div>
        <div class="fieldops-drawer-panel" role="dialog" aria-modal="true" aria-label="Request travel budget">
            <div class="fieldops-drawer-head">
                <div><h3>Request Travel Budget</h3><p>Assignment-linked travel budget. Before work uses Planned Distance; after work uses Actual Tracked / Eligible Distance.</p></div>
                <button type="button" class="fieldops-icon-btn" data-fieldops-close><i data-lucide="x"></i></button>
            </div>
            <form data-fieldops-form="travelBudgetRequest">
                <input type="hidden" name="request_id" value="">
                <input type="hidden" name="assignment_id" value="">
                <div class="fieldops-drawer-body"><div class="fieldops-form-grid">
                    <div class="fieldops-field full"><label>Assignment <span style="color:var(--fo-red)">*</span></label>
                        <select data-travel-assignment-picker required>
                            <option value="">Select one of your field assignments</option>
                            <?php foreach ($travelRequestAssignments ?? array() as $travelAssignment): ?>
                                <option value="<?= (int) ($travelAssignment['id'] ?? 0); ?>"><?= hrms_field_e(($travelAssignment['title'] ?? 'Assignment') . (!empty($travelAssignment['assignment_no']) ? (' · ' . $travelAssignment['assignment_no']) : '') . (!empty($travelAssignment['assignment_date']) ? (' · ' . hrms_field_date($travelAssignment['assignment_date'])) : '')); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="fieldops-request-state" data-travel-request-state>Select an assignment to calculate the available travel budget.</div>
                    <div class="fieldops-actions" data-travel-existing-request-wrap style="display:none;">
                        <button type="button" class="fieldops-btn" data-travel-existing-request><i data-lucide="eye"></i>View Existing Request</button>
                    </div>
                    <div class="fieldops-request-preview">
                        <div class="fieldops-request-preview-card"><span>Destination</span><strong data-travel-destination>—</strong></div>
                        <div class="fieldops-request-preview-card"><span>Distance Basis</span><strong data-travel-distance>—</strong></div>
                        <div class="fieldops-request-preview-card"><span>Travel Policy</span><strong data-travel-policy>—</strong></div>
                        <div class="fieldops-request-preview-card"><span>Estimated Budget</span><strong data-travel-estimated>—</strong></div>
                    </div>
                    <div class="fieldops-field"><label>Requested Amount <span style="color:var(--fo-red)">*</span></label><input type="number" min="0.01" step="0.01" name="requested_amount" required disabled></div>
                    <div class="fieldops-field full"><label>Reason / Notes</label><textarea name="reason" rows="3" placeholder="Why do you need this travel budget? (optional)"></textarea></div>
                </div></div>
                <div class="fieldops-drawer-foot">
                    <button type="button" class="fieldops-btn" data-fieldops-close>Cancel</button>
                    <button type="submit" class="fieldops-btn primary" data-travel-request-submit disabled><i data-lucide="send"></i>Submit Request</button>
                </div>
            </form>
        </div>
    </div>

    <div class="fieldops-drawer" data-fieldops-drawer="myTravelRequestDetail" aria-hidden="true">
        <div class="fieldops-drawer-backdrop" data-fieldops-close></div>
        <div class="fieldops-drawer-panel" role="dialog" aria-modal="true" aria-label="Travel budget request details">
            <div class="fieldops-drawer-head">
                <div><h3>Travel Budget Request</h3><p>Track your submitted amount, manager decision, and budget allocation status.</p></div>
                <button type="button" class="fieldops-icon-btn" data-fieldops-close><i data-lucide="x"></i></button>
            </div>
            <div class="fieldops-drawer-body" data-fieldops-my-travel-request-detail><div class="fieldops-empty">Select a request to view details.</div></div>
            <div class="fieldops-drawer-foot"><div class="fieldops-actions" style="margin-right:auto;"><button type="button" class="fieldops-btn" data-fieldops-my-travel-edit style="display:none;"><i data-lucide="pencil"></i>Edit Request</button><button type="button" class="fieldops-btn danger" data-fieldops-my-travel-cancel style="display:none;"><i data-lucide="x-circle"></i>Cancel Request</button></div><button type="button" class="fieldops-btn" data-fieldops-close>Close</button></div>
        </div>
    </div>

    <div class="fieldops-drawer" data-fieldops-drawer="travelPolicy" aria-hidden="true">
        <div class="fieldops-drawer-backdrop" data-fieldops-close></div>
        <div class="fieldops-drawer-panel" role="dialog" aria-modal="true" aria-label="Travel budget settings">
            <div class="fieldops-drawer-head">
                <div><h3>Travel Budget Settings</h3><p>Create brand-scoped per-km or fuel-formula policies.</p></div>
                <button type="button" class="fieldops-icon-btn" data-fieldops-close><i data-lucide="x"></i></button>
            </div>
            <form data-fieldops-form="travelPolicy">
                <input type="hidden" name="id" value="">
                <div class="fieldops-drawer-body"><div class="fieldops-form-grid">
                    <div class="fieldops-field full"><label>Policy Name</label><input name="policy_name" required placeholder="Bike — Petrol"></div>
                    <div class="fieldops-field"><label>Calculation Method</label>
                        <select name="calculation_method" data-travel-method>
                            <option value="per_km">Cost per km</option>
                            <option value="fuel_formula">Fuel consumption</option>
                            <option value="manual">Manual / other</option>
                        </select>
                    </div>
                    <div class="fieldops-field"><label>Fuel / Energy Type</label>
                        <select name="fuel_energy_type">
                            <option value="petrol">Petrol</option>
                            <option value="diesel">Diesel</option>
                            <option value="cng">CNG</option>
                            <option value="electric">Electric</option>
                            <option value="hybrid">Hybrid</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="fieldops-field"><label>Vehicle Type</label><input name="vehicle_type" placeholder="Bike / Car / Company vehicle"></div>
                    <div class="fieldops-field"><label>Currency</label><input name="currency" value="INR" maxlength="8"></div>
                    <div class="fieldops-field" data-travel-perkm><label>Rate per km</label><input type="number" min="0" step="0.0001" name="rate_per_km" placeholder="4.00"></div>
                    <div class="fieldops-field" data-travel-fuel hidden><label>Mileage (km/L)</label><input type="number" min="0" step="0.0001" name="mileage_km_per_liter" placeholder="40"></div>
                    <div class="fieldops-field" data-travel-fuel hidden><label>Fuel price / L</label><input type="number" min="0" step="0.0001" name="fuel_price_per_liter" placeholder="105"></div>
                    <div class="fieldops-field full fieldops-checks">
                        <label class="fieldops-check"><input type="checkbox" name="is_default" value="1"> Default brand policy</label>
                        <label class="fieldops-check"><input type="checkbox" name="status_active" value="1" checked> Active</label>
                    </div>
                    <div class="fieldops-field full"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
                    <div class="fieldops-field full"><label>Existing Policies</label><div data-fieldops-travel-policy-list class="fieldops-empty">Loading…</div></div>
                </div></div>
                <div class="fieldops-drawer-foot">
                    <button type="button" class="fieldops-btn" data-fieldops-close>Close</button>
                    <button type="submit" class="fieldops-btn primary"><i data-lucide="save"></i>Save Policy</button>
                </div>
            </form>
        </div>
    </div>

    <div class="fieldops-drawer" data-fieldops-drawer="travelAssignPolicy" aria-hidden="true">
        <div class="fieldops-drawer-backdrop" data-fieldops-close></div>
        <div class="fieldops-drawer-panel" role="dialog" aria-modal="true" aria-label="Assign travel policy">
            <div class="fieldops-drawer-head"><div><h3>Assign Travel Policy</h3><p data-travel-assign-employee>Field Agent</p></div><button type="button" class="fieldops-icon-btn" data-fieldops-close><i data-lucide="x"></i></button></div>
            <form data-fieldops-form="travelAssignPolicy">
                <input type="hidden" name="employee_user_id" value="">
                <div class="fieldops-drawer-body">
                    <div data-travel-assign-empty class="fieldops-empty" hidden>
                        <strong>No travel policies configured.</strong>
                        <p style="margin-top:0.35rem;">Create a travel policy before assigning one to this employee.</p>
                        <div class="fieldops-actions" style="margin-top:0.75rem;justify-content:center;">
                            <button type="button" class="fieldops-btn primary" data-fieldops-open="travelPolicy"><i data-lucide="settings-2"></i>Configure Travel Policies</button>
                        </div>
                    </div>
                    <div class="fieldops-form-grid" data-travel-assign-fields>
                        <div class="fieldops-field full"><label>Travel Policy</label>
                            <select name="travel_policy_id" data-travel-assign-select>
                                <option value="">Brand default / not configured</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="fieldops-drawer-foot" data-travel-assign-foot>
                    <button type="button" class="fieldops-btn" data-fieldops-close>Cancel</button>
                    <button type="submit" class="fieldops-btn primary">Save</button>
                </div>
            </form>
        </div>
    </div>

    <div class="fieldops-drawer" data-fieldops-drawer="travelEmployeeDetail" aria-hidden="true">
        <div class="fieldops-drawer-backdrop" data-fieldops-close></div>
        <div class="fieldops-drawer-panel" role="dialog" aria-modal="true" aria-label="Employee travel summary">
            <div class="fieldops-drawer-head">
                <div><h3>Employee Travel Summary</h3><p data-travel-emp-detail-subtitle>Selected period</p></div>
                <button type="button" class="fieldops-icon-btn" data-fieldops-close><i data-lucide="x"></i></button>
            </div>
            <div class="fieldops-drawer-body" data-travel-emp-detail-body>
                <div class="fieldops-empty">Select an employee.</div>
            </div>
        </div>
    </div>

    <div class="fieldops-drawer" data-fieldops-drawer="travelApprove" aria-hidden="true">
        <div class="fieldops-drawer-backdrop" data-fieldops-close></div>
        <div class="fieldops-drawer-panel" role="dialog" aria-modal="true" aria-label="Review travel budget request">
            <div class="fieldops-drawer-head">
                <div><h3>Review Travel Budget</h3><p>Approve or reject a submitted request. Changing the approved amount requires a manager note.</p></div>
                <button type="button" class="fieldops-icon-btn" data-fieldops-close><i data-lucide="x"></i></button>
            </div>
            <form data-fieldops-form="travelApprove">
                <input type="hidden" name="request_id" value="">
                <input type="hidden" name="decision" value="approved">
                <div class="fieldops-drawer-body"><div class="fieldops-form-grid">
                    <div class="fieldops-field"><label>Employee</label><input data-approve-employee readonly></div>
                    <div class="fieldops-field"><label>Assignment</label><input data-approve-assignment readonly></div>
                    <div class="fieldops-field full"><label>Destination</label><input data-approve-destination readonly></div>
                    <div class="fieldops-field"><label>Planned Distance</label><input data-approve-planned readonly></div>
                    <div class="fieldops-field"><label>Actual Tracked</label><input data-approve-actual readonly></div>
                    <div class="fieldops-field full"><label>Policy</label><input data-approve-policy readonly></div>
                    <div class="fieldops-field"><label>Estimated Cost</label><input data-approve-estimated readonly></div>
                    <div class="fieldops-field"><label>Requested Amount</label><input data-approve-requested readonly></div>
                    <div class="fieldops-field"><label>Approved Amount</label><input type="number" min="0" step="0.01" name="approved_amount" data-approve-amount required></div>
                    <div class="fieldops-field full"><label>Manager Note</label><textarea name="manager_note" rows="2" placeholder="Required when approved amount differs from requested"></textarea></div>
                </div></div>
                <div class="fieldops-drawer-foot">
                    <button type="button" class="fieldops-btn" data-fieldops-close>Cancel</button>
                    <button type="button" class="fieldops-btn" data-fieldops-travel-approve-reject>Reject</button>
                    <button type="submit" class="fieldops-btn primary">Approve</button>
                </div>
            </form>
        </div>
    </div>

    <div class="fieldops-drawer" data-fieldops-drawer="travelAllocate" aria-hidden="true">
        <div class="fieldops-drawer-backdrop" data-fieldops-close></div>
        <div class="fieldops-drawer-panel" role="dialog" aria-modal="true" aria-label="Mark budget allocated">
            <div class="fieldops-drawer-head"><div><h3>Mark Budget Allocated</h3><p>Confirm after cash/payment was credited outside HRMS. No Finance posting is created.</p></div><button type="button" class="fieldops-icon-btn" data-fieldops-close><i data-lucide="x"></i></button></div>
            <form data-fieldops-form="travelAllocate">
                <input type="hidden" name="request_id" value="">
                <div class="fieldops-drawer-body"><div class="fieldops-form-grid">
                    <div class="fieldops-field full"><label>Employee</label><input data-alloc-employee readonly></div>
                    <div class="fieldops-field full"><label>Assignment</label><input data-alloc-assignment readonly></div>
                    <div class="fieldops-field"><label>Approved Amount</label><input data-alloc-approved readonly></div>
                    <div class="fieldops-field"><label>Allocated Amount</label><input type="number" min="0" step="0.01" name="allocated_amount" required></div>
                    <div class="fieldops-field"><label>Allocation Date</label><input type="datetime-local" name="allocated_at"></div>
                    <div class="fieldops-field"><label>Payment / Reference No.</label><input name="allocation_reference" placeholder="Optional"></div>
                    <div class="fieldops-field full"><label>Note</label><textarea name="allocation_note" rows="2"></textarea></div>
                </div></div>
                <div class="fieldops-drawer-foot">
                    <button type="button" class="fieldops-btn" data-fieldops-close>Cancel</button>
                    <button type="submit" class="fieldops-btn primary">Confirm Allocated</button>
                </div>
            </form>
        </div>
    </div>

    <div class="fieldops-drawer" data-fieldops-drawer="reviewDetail" aria-hidden="true">
        <div class="fieldops-drawer-backdrop" data-fieldops-close></div>
        <div class="fieldops-drawer-panel" role="dialog" aria-modal="true" aria-label="Manager field review">
            <div class="fieldops-drawer-head">
                <div><h3>Manager Review</h3><p>Review route, proof, exceptions, and work-policy evidence before the final work decision.</p></div>
                <button type="button" class="fieldops-icon-btn" data-fieldops-close><i data-lucide="x"></i></button>
            </div>
            <div class="fieldops-drawer-body" data-fieldops-review-body>
                <div class="fieldops-empty">Select a review item.</div>
            </div>
        </div>
    </div>

    <div class="fieldops-drawer" data-fieldops-drawer="completion" aria-hidden="true">
        <div class="fieldops-drawer-backdrop" data-fieldops-close></div>
        <div class="fieldops-drawer-panel" role="dialog" aria-modal="true" aria-label="Complete field work day">
            <div class="fieldops-drawer-head">
                <div><h3>Complete Field Work</h3><p>Field agent notes help the manager understand delays, GPS gaps, battery issues, customer changes, or travel problems.</p></div>
                <button type="button" class="fieldops-icon-btn" data-fieldops-close><i data-lucide="x"></i></button>
            </div>
            <form data-fieldops-completion-form>
                <input type="hidden" name="work_date" data-fieldops-work-date value="<?= date('Y-m-d'); ?>">
                <div class="fieldops-drawer-body">
                    <div class="fieldops-review-hero">
                        <div class="fieldops-review-title"><div><strong data-fieldops-completion-title>Field assignment</strong><span data-fieldops-completion-subtitle>Complete the workday/session before manager review.</span></div><span class="fieldops-badge warning">Employee Input</span></div>
                    </div>
                    <div class="fieldops-detail-section">
                        <h4><i data-lucide="message-square-warning"></i> Journey / Work Notes</h4>
                        <div class="fieldops-review-list">
                            <div class="fieldops-form-grid">
                                <div class="fieldops-field">
                                    <label>Completion state</label>
                                    <select name="completion_state" data-fieldops-completion-state>
                                        <option value="completed">Work completed</option>
                                        <option value="partially_completed">Partially completed</option>
                                        <option value="not_completed">Could not complete</option>
                                    </select>
                                </div>
                                <div class="fieldops-field">
                                    <label>Issue / delay reason</label>
                                    <select name="issue_reason" data-fieldops-issue-reason>
                                        <option value="none">No issue</option>
                                        <option value="traffic_delay">Traffic delay</option>
                                        <option value="customer_delay">Customer not available / delayed</option>
                                        <option value="phone_dead">Phone battery dead</option>
                                        <option value="network_issue">Network/GPS issue</option>
                                        <option value="vehicle_issue">Vehicle/travel issue</option>
                                        <option value="weather_issue">Weather issue</option>
                                        <option value="site_closed">Site closed / access denied</option>
                                        <option value="emergency">Emergency</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                                <div class="fieldops-field">
                                    <label>Delay minutes</label>
                                    <input type="number" min="0" step="5" name="delay_minutes" data-fieldops-delay-minutes placeholder="0">
                                </div>
                                <div class="fieldops-field">
                                    <label>Manager review required?</label>
                                    <select name="manager_review_required" data-fieldops-completion-review>
                                        <option value="auto">Auto based on issue</option>
                                        <option value="yes">Yes, manager should review</option>
                                        <option value="no">No issue, normal completion</option>
                                    </select>
                                </div>
                                <div class="fieldops-field full">
                                    <label>After submitting this day</label>
                                    <select name="day_action" data-fieldops-day-action>
                                        <option value="continue_tomorrow">Continue tomorrow / keep assignment open</option>
                                        <option value="final_submit">Final submit this assignment</option>
                                    </select>
                                </div>
                                <div class="fieldops-field full">
                                    <label>Employee completion notes</label>
                                    <textarea name="employee_notes" data-fieldops-employee-notes placeholder="Example: reached customer site, work completed, proof uploaded, return not required."></textarea>
                                </div>
                                <div class="fieldops-field full">
                                    <label>Issue explanation</label>
                                    <textarea name="issue_notes" data-fieldops-issue-notes placeholder="Example: phone battery died during travel, GPS gap happened from 2:15 PM to 3:05 PM, customer confirmed visit by phone."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="fieldops-detail-section">
                        <h4><i data-lucide="calendar-days"></i> Multi-day guidance</h4>
                        <p>For 2–3 day client journeys, end the tracking session at the end of each working day. Select Continue Tomorrow when the trip is not finished. Select Final Submit only on the last day. Each day keeps its own work-session evidence while the assignment can remain open until final completion.</p>
                    </div>
                </div>
                <div class="fieldops-drawer-foot">
                    <button type="button" class="fieldops-btn" data-fieldops-close>Cancel</button>
                    <button type="submit" class="fieldops-btn primary"><i data-lucide="square-check-big"></i>End Work & Submit</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ================================================================
         Phase 1: Employee Self-Create Field Work Drawer
         ================================================================ -->
    <div class="fieldops-drawer" data-fieldops-drawer="selfAssignment" aria-hidden="true">
        <div class="fieldops-drawer-backdrop" data-fieldops-close></div>
        <div class="fieldops-drawer-panel" role="dialog" aria-modal="true" aria-label="Create your field work">
            <div class="fieldops-drawer-head">
                <div><h3><i data-lucide="plus-circle"></i> Create Field Work</h3><p>Your account will be automatically assigned. Manager is determined from your reporting line.</p></div>
                <button type="button" class="fieldops-icon-btn" data-fieldops-close><i data-lucide="x"></i></button>
            </div>
            <form data-fieldops-form="selfAssignment">
                <div class="fieldops-drawer-body"><div class="fieldops-form-grid">
                    <div class="fieldops-field full"><label>Title / Purpose <span style="color:var(--fo-red)">*</span></label><input name="title" placeholder="Client visit / site inspection / delivery verification" required></div>
                    <div class="fieldops-field"><label>Work Type</label><select name="work_type_id"><option value="">General</option><?php foreach ($workTypes as $type): ?><option value="<?= (int) ($type['id'] ?? 0); ?>"><?= hrms_field_e($type['type_name'] ?? '-'); ?></option><?php endforeach; ?></select></div>
                    <div class="fieldops-field"><label>Date <span style="color:var(--fo-red)">*</span></label><input type="date" name="assignment_date" value="<?= date('Y-m-d'); ?>" required></div>
                    <div class="fieldops-field"><label>Site / Destination Name</label><input name="site_name" placeholder="Client site / branch / destination"></div>
                    <div class="fieldops-field"><label>Client / Contact Name</label><input name="client_name" placeholder="Optional"></div>
                    <div class="fieldops-location-picker" data-fieldops-location-picker>
                        <div class="fieldops-location-search-row">
                            <div class="fieldops-field"><label>Search address, landmark, or customer location</label><input type="search" data-fieldops-location-query placeholder="Example: Hitec City Hyderabad, Cyber Towers, client office..."></div>
                            <button type="button" class="fieldops-btn" data-fieldops-location-search><i data-lucide="search"></i>Search</button>
                        </div>
                        <div class="fieldops-location-actions">
                            <button type="button" class="fieldops-btn" data-fieldops-location-current><i data-lucide="locate-fixed"></i>Use My Current Location</button>
                        </div>
                        <div class="fieldops-location-selected" data-fieldops-location-selected>
                            <div><strong>No destination selected</strong><span>Search a landmark, use your current location, click a result, or click/drag the map pin to set the exact destination.</span></div>
                            <span class="fieldops-badge neutral">Map Picker</span>
                        </div>
                        <div class="fieldops-location-grid">
                            <div class="fieldops-location-map fieldops-location-map-compact" data-fieldops-destination-map></div><button type="button" class="fieldops-btn" data-fieldops-map-refresh><i data-lucide="refresh-cw"></i>Refresh map</button>
                            <div class="fieldops-location-results" data-fieldops-location-results><div class="fieldops-empty">Search to show nearby landmark/address results.</div></div>
                        </div>
                        <div class="fieldops-location-help"><i data-lucide="move"></i> Tip: click anywhere on the map or drag the red pin to adjust the exact gate/building location.</div>
                        <div class="fieldops-field full"><label>Destination Address</label><textarea name="destination_address" data-fieldops-destination-address rows="2" placeholder="Address fills automatically. You can add gate/building/client label here."></textarea></div>
                        <input type="hidden" name="destination_lat" data-fieldops-destination-lat>
                        <input type="hidden" name="destination_lng" data-fieldops-destination-lng>
                        <input type="hidden" name="destination_radius_meters" value="100">
                        <input type="hidden" name="geofence_required" value="1">
                    </div>
                    <div class="fieldops-field"><label>Expected Start Time</label><input type="time" name="expected_start_time"></div>
                    <div class="fieldops-field"><label>Expected End Time</label><input type="time" name="expected_end_time"></div>
                    <div class="fieldops-field full"><label>Notes / Instructions</label><textarea name="instructions" rows="2" placeholder="What you plan to do at this visit"></textarea></div>
                    <div class="fieldops-field full fieldops-checks">
                        <label class="fieldops-check"><input type="checkbox" name="is_adhoc" value="1"> This is an ad-hoc / unplanned visit</label>
                    </div>
                    <input type="hidden" name="assignment_source" value="employee_self">
                </div></div>
                <div class="fieldops-drawer-foot">
                    <button type="button" class="fieldops-btn" data-fieldops-close>Cancel</button>
                    <button type="submit" class="fieldops-btn primary"><i data-lucide="save"></i>Create &amp; Schedule</button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($fieldOperationsPageMode !== 'newassignment'): ?>
    <div class="fieldops-drawer" data-fieldops-drawer="assignment" aria-hidden="true">
        <div class="fieldops-drawer-backdrop" data-fieldops-close></div>
        <div class="fieldops-drawer-panel" role="dialog" aria-modal="true" aria-label="Create field assignment">
            <div class="fieldops-drawer-head"><h3>New Field Assignment</h3><button type="button" class="fieldops-icon-btn" data-fieldops-close><i data-lucide="x"></i></button></div>
            <form data-fieldops-form="assignment">
                <div class="fieldops-drawer-body"><div class="fieldops-form-grid">
                    <div class="fieldops-field"><label>Employee</label><select name="employee_user_id" required><option value="">Select employee</option><?php foreach ($fieldEmployees as $emp): ?><option value="<?= (int) ($emp['id'] ?? 0); ?>"><?= hrms_field_e($emp['display_name'] ?? '-'); ?> <?= !empty($emp['employee_code']) ? '(' . hrms_field_e($emp['employee_code']) . ')' : ''; ?></option><?php endforeach; ?></select></div>
                    <div class="fieldops-field"><label>Manager</label><select name="manager_user_id"><option value="">Select manager</option><?php foreach ($managers as $mgr): ?><option value="<?= (int) ($mgr['id'] ?? 0); ?>"><?= hrms_field_e($mgr['display_name'] ?? '-'); ?></option><?php endforeach; ?></select></div>
                    <div class="fieldops-field"><label>Work Type</label><select name="work_type_id"><option value="">General</option><?php foreach ($workTypes as $type): ?><option value="<?= (int) ($type['id'] ?? 0); ?>"><?= hrms_field_e($type['type_name'] ?? '-'); ?></option><?php endforeach; ?></select></div>
                    <div class="fieldops-field"><label>Main Date</label><input type="date" name="assignment_date" value="<?= date('Y-m-d'); ?>" required></div>
                    <div class="fieldops-field"><label>Trip End Date</label><input type="date" name="assignment_end_date" value="<?= date('Y-m-d'); ?>"></div>
                    <input type="hidden" name="assignment_start_date" value="<?= date('Y-m-d'); ?>">
                    <div class="fieldops-field full"><label>Title</label><input name="title" placeholder="Client visit / site inspection / delivery verification" required></div>
                    <div class="fieldops-field"><label>Site Name</label><input name="site_name" placeholder="Client site / branch / destination"></div>
                    <div class="fieldops-field"><label>Client Name</label><input name="client_name" placeholder="Optional"></div>
                    <div class="fieldops-location-picker" data-fieldops-location-picker>
                        <div class="fieldops-location-search-row">
                            <div class="fieldops-field"><label>Search landmark / client / address</label><input type="search" data-fieldops-location-query placeholder="Example: Hitec City Hyderabad, Cyber Towers, client office..."></div>
                            <button type="button" class="fieldops-btn" data-fieldops-location-search><i data-lucide="search"></i>Search</button>
                        </div>
                        <div class="fieldops-location-selected" data-fieldops-location-selected>
                            <div><strong>No destination selected</strong><span>Search a landmark, click a result, or click/drag the map pin to set the exact destination.</span></div>
                            <span class="fieldops-badge neutral">Map Picker</span>
                        </div>
                        <div class="fieldops-location-grid">
                            <div class="fieldops-location-map" id="fieldopsDestinationPickerMap" data-fieldops-destination-map></div><button type="button" class="fieldops-btn" data-fieldops-map-refresh><i data-lucide="refresh-cw"></i>Refresh map</button>
                            <div class="fieldops-location-results" data-fieldops-location-results><div class="fieldops-empty">Search to show nearby landmark/address results.</div></div>
                        </div>
                        <div class="fieldops-location-help"><i data-lucide="move"></i> Tip: click anywhere on the map or drag the red pin to adjust the exact gate/building location.</div>
                        <div class="fieldops-field full"><label>Destination Address / Manual Label</label><textarea name="destination_address" data-fieldops-destination-address placeholder="Address fills automatically. You can add gate/building/client label here."></textarea></div>
                        <details class="fieldops-advanced-location">
                            <summary>Advanced coordinates fallback</summary>
                            <div class="fieldops-form-grid">
                                <div class="fieldops-field"><label>Destination Latitude</label><input name="destination_lat" data-fieldops-destination-lat placeholder="17.4312283"></div>
                                <div class="fieldops-field"><label>Destination Longitude</label><input name="destination_lng" data-fieldops-destination-lng placeholder="78.5440936"></div>
                            </div>
                        </details>
                    </div>
                    <div class="fieldops-field"><label>Radius Meters</label><input type="number" name="destination_radius_meters" value="100"></div>
                    <div class="fieldops-field"><label>Priority</label><select name="priority"><option value="normal">Normal</option><option value="high">High</option><option value="urgent">Urgent</option><option value="low">Low</option></select></div>
                    <div class="fieldops-field full fieldops-checks"><label class="fieldops-check"><input type="checkbox" name="tracking_required" value="1" checked> Tracking required</label><label class="fieldops-check"><input type="checkbox" name="proof_required" value="1" checked> Proof required</label><label class="fieldops-check"><input type="checkbox" name="geofence_required" value="1" checked> Geofence required</label><label class="fieldops-check"><input type="checkbox" name="manager_review_required" value="1" checked> Manager review required</label></div>
                    <div class="fieldops-field full"><label>Checklist</label><textarea name="checklist" placeholder="One checklist item per line"></textarea></div>
                    <div class="fieldops-field full"><label>Instructions</label><textarea name="instructions" placeholder="Employee instructions"></textarea></div>
                </div></div>
                <div class="fieldops-drawer-foot"><button type="button" class="fieldops-btn" data-fieldops-close>Cancel</button><button type="submit" class="fieldops-btn primary"><i data-lucide="save"></i>Save Assignment</button></div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div class="fieldops-drawer" data-fieldops-drawer="workType" aria-hidden="true">
        <div class="fieldops-drawer-backdrop" data-fieldops-close></div>
        <div class="fieldops-drawer-panel" role="dialog" aria-modal="true" aria-label="Create field work type">
            <div class="fieldops-drawer-head"><h3>New Field Work Type</h3><button type="button" class="fieldops-icon-btn" data-fieldops-close><i data-lucide="x"></i></button></div>
            <form data-fieldops-form="workType"><div class="fieldops-drawer-body"><div class="fieldops-form-grid">
                <input type="hidden" name="id" value="">
                <div class="fieldops-field"><label>Type Code</label><input name="type_code" placeholder="CLIENT-VISIT"></div>
                <div class="fieldops-field"><label>Type Name</label><input name="type_name" placeholder="Client Visit" required></div>
                <div class="fieldops-field full"><label>Description</label><textarea name="description"></textarea></div>
                <div class="fieldops-field"><label>Default Radius</label><input type="number" name="default_radius_meters" value="100"></div>
                <div class="fieldops-field"><label>Default Duration Minutes</label><input type="number" name="default_duration_minutes" value="60"></div>
                <div class="fieldops-field"><label>Status</label><select name="status"><option value="active">Active</option><option value="inactive">Inactive</option><option value="archived">Archived</option></select></div>
                <div class="fieldops-field full fieldops-checks"><label class="fieldops-check"><input type="checkbox" name="default_tracking_required" value="1" checked> Tracking required</label><label class="fieldops-check"><input type="checkbox" name="default_proof_required" value="1" checked> Proof required</label><label class="fieldops-check"><input type="checkbox" name="default_geofence_required" value="1" checked> Geofence required</label><label class="fieldops-check"><input type="checkbox" name="default_manager_review_required" value="1" checked> Manager review required</label></div>
            </div></div><div class="fieldops-drawer-foot"><button type="button" class="fieldops-btn" data-fieldops-close>Cancel</button><button type="submit" class="fieldops-btn primary"><i data-lucide="save"></i>Save Work Type</button></div></form>
        </div>
    </div>

    <div class="fieldops-drawer" data-fieldops-drawer="fieldProfile" aria-hidden="true">
        <div class="fieldops-drawer-backdrop" data-fieldops-close></div>
        <div class="fieldops-drawer-panel" role="dialog" aria-modal="true" aria-label="Configure field team member">
            <div class="fieldops-drawer-head"><div><h3>Configure Field Team Member</h3><p>Enable an employee for Field Operations and set their default field-work rules.</p></div><button type="button" class="fieldops-icon-btn" data-fieldops-close><i data-lucide="x"></i></button></div>
            <form data-fieldops-form="profile">
                <div class="fieldops-drawer-body"><div class="fieldops-form-grid">
                    <div class="fieldops-field full"><label>Employee</label><select name="user_id" required><option value="">Select employee</option><?php foreach ($employees as $emp): ?><option value="<?= (int) ($emp['id'] ?? 0); ?>"><?= hrms_field_e($emp['display_name'] ?? '-'); ?><?= !empty($emp['employee_code']) ? ' (' . hrms_field_e($emp['employee_code']) . ')' : ''; ?></option><?php endforeach; ?></select></div>
                    <div class="fieldops-field"><label>Profile Name</label><input name="profile_name" value="Field Agent" required></div>
                    <div class="fieldops-field"><label>Default Geofence Radius (m)</label><input type="number" min="10" max="5000" name="default_radius_meters" value="100"></div>
                    
                    <div class="fieldops-field full fieldops-checks"><label class="fieldops-check"><input type="checkbox" name="tracking_required" value="1" checked> Tracking required</label><label class="fieldops-check"><input type="checkbox" name="proof_required" value="1" checked> Proof required</label><label class="fieldops-check"><input type="checkbox" name="geofence_required" value="1" checked> Geofence required</label><label class="fieldops-check"><input type="checkbox" name="manager_review_required" value="1" checked> Manager review required</label><label class="fieldops-check"><input type="checkbox" name="field_work_enabled" value="1" checked> Field Operations enabled</label></div>
                    <div class="fieldops-field full"><label>Notes</label><textarea name="notes" placeholder="Optional field-agent configuration note"></textarea></div>
                    <input type="hidden" name="status" value="inactive">
                </div></div>
                <div class="fieldops-drawer-foot"><button type="button" class="fieldops-btn" data-fieldops-close>Cancel</button><button type="submit" class="fieldops-btn primary"><i data-lucide="save"></i>Save Field Team Member</button></div>
            </form>
        </div>
    </div>

    <input type="file" data-fieldops-proof-file accept="image/*,.pdf" hidden>
    <div class="fieldops-toast" data-fieldops-toast></div>

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="<?= base_url('TrackingAssets/js/tracking-map.js'); ?>"></script>
    <?= view('Hrms/partials/tracking-client-stable'); ?>
    <script src="<?= base_url('TrackingAssets/js/tracking-proof.js'); ?>?v=20261012"></script>
    <script>
(function (window, document) {
  'use strict';

  function ready(fn) {
    if (document.readyState !== 'loading') fn();
    else document.addEventListener('DOMContentLoaded', fn);
  }

  function parseConfig(root) {
    try {
      return JSON.parse(root.getAttribute('data-field-ops-config') || '{}');
    } catch (e) {
      return {};
    }
  }

  function readCookie(name) {
    if (!name || !document.cookie) return '';
    var parts = document.cookie.split(';');
    for (var i = 0; i < parts.length; i += 1) {
      var part = parts[i].trim();
      if (part.indexOf(name + '=') === 0) {
        return decodeURIComponent(part.substring(name.length + 1));
      }
    }
    return '';
  }

  function currentCsrf() {
    var page = document.querySelector('[data-field-ops-page]');
    var config = page ? parseConfig(page) : {};
    var csrf = config.csrf || {};
    var cookieValue = csrf.cookieName ? readCookie(csrf.cookieName) : '';
    var hash = cookieValue || csrf.hash || '';
    return {
      tokenName: csrf.tokenName || '',
      hash: hash,
      headerName: csrf.headerName || 'X-CSRF-TOKEN'
    };
  }

  function parseJsonResponse(response) {
    return response.text().then(function (text) {
      var json = {};
      if (text) {
        try {
          json = JSON.parse(text);
        } catch (e) {
          var snippet = text.replace(/\s+/g, ' ').slice(0, 180);
          throw new Error('Server returned non-JSON response. HTTP ' + response.status + (snippet ? ': ' + snippet : ''));
        }
      }
      if (!response.ok || !json.success) {
        throw new Error((json && json.message) || ('Request failed with status ' + response.status));
      }
      return json;
    });
  }

  function postJson(url, payload) {
    payload = payload || {};
    var csrf = currentCsrf();
    var body = Object.assign({}, payload);
    var headers = {
      'Content-Type': 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      'Accept': 'application/json'
    };

    if (csrf.hash) {
      headers[csrf.headerName || 'X-CSRF-TOKEN'] = csrf.hash;
      headers['X-CSRF-TOKEN'] = csrf.hash;
      if (csrf.tokenName) {
        body[csrf.tokenName] = csrf.hash;
      }
    }

    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: headers,
      body: JSON.stringify(body)
    }).then(parseJsonResponse);
  }

  function getJson(url, payload) {
    payload = payload || {};
    var query = [];
    Object.keys(payload).forEach(function (key) {
      if (payload[key] !== undefined && payload[key] !== null && String(payload[key]) !== '') {
        query.push(encodeURIComponent(key) + '=' + encodeURIComponent(payload[key]));
      }
    });
    var fullUrl = url || '';
    if (query.length) {
      fullUrl += (fullUrl.indexOf('?') === -1 ? '?' : '&') + query.join('&');
    }
    return fetch(fullUrl, {
      method: 'GET',
      credentials: 'same-origin', cache: 'no-store',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json'
      }
    }).then(function (response) {
      return response.json().then(function (json) {
        if (!response.ok || !json.success) {
          throw new Error((json && json.message) || ('Request failed with status ' + response.status));
        }
        return json;
      });
    });
  }

  function formPayload(form) {
    var payload = {};
    Array.prototype.forEach.call(form.elements, function (el) {
      if (!el.name || el.disabled) return;
      if (el.type === 'checkbox') {
        payload[el.name] = el.checked ? '1' : '0';
        return;
      }
      payload[el.name] = el.value;
    });
    return payload;
  }

  function assignmentById(config, id) {
    var lists = [config.assignments || [], config.myAssignments || [], config.reviewQueue || []];
    id = parseInt(id, 10);
    for (var l = 0; l < lists.length; l += 1) {
      var list = lists[l] || [];
      for (var i = 0; i < list.length; i += 1) {
        if (parseInt(list[i].id, 10) === id) return list[i];
      }
    }
    return null;
  }

  function mysqlNow() {
    var d = new Date();
    var p = function (n) { return String(n).padStart(2, '0'); };
    return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate()) + ' ' + p(d.getHours()) + ':' + p(d.getMinutes()) + ':' + p(d.getSeconds());
  }

  function localDateOnly() {
    var d = new Date();
    var p = function (n) { return String(n).padStart(2, '0'); };
    return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate());
  }

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/\"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function textValue(value, fallback) {
    value = String(value == null ? '' : value).trim();
    return value !== '' ? value : (fallback || '-');
  }

  function start(root) {
    var config = parseConfig(root);
    var endpoints = config.endpoints || {};
    var context = config.context || {};
    var activeClient = null;
    var activeAssignmentId = 0;
    var liveMap = null;
    var liveMarkers = [];
    var liveSessions = [];
    var livePollTimer = null;
    var liveFetchPending = false;
    var liveFieldTeam = [];
    var liveFieldTeamLoaded = false;
    var liveSelectedSession = null;
    var overviewMap = null;
    var overviewMobileRosterBeforeExpand = true;
    var overviewMobilePageScroll = 0;
    var overviewMobilePreserveMapView = false;
    var overviewManualRefresh = false;
    function syncOverviewMobilePlaceholder() {
      var input = root.querySelector('[data-fo-overview-locate-query]');
      if (input) input.placeholder = document.documentElement.classList.contains('hrms-phone-view') ? 'Search location...' : 'Search location, area, address, landmark or client site...';
    }
    function setOverviewMobileExpanded(expanded) {
      var button = root.querySelector('[data-fo-mobile-map-expand]');
      if (!button) return;
      expanded = !!expanded && document.documentElement.classList.contains('hrms-phone-view');
      if (expanded === root.classList.contains('fo-mobile-map-full')) return;
      var center = overviewMap && overviewMap.getCenter(), zoom = overviewMap && overviewMap.getZoom();
      var scrollOwner = root.closest('.content');
      if (expanded) {
        overviewMobileRosterBeforeExpand = overviewRosterVisible;
        overviewMobilePageScroll = scrollOwner ? scrollOwner.scrollTop : 0;
        overviewMobilePreserveMapView = !!overviewMap;
      }
      root.classList.toggle('fo-mobile-map-full', expanded);
      setOverviewRosterVisible(expanded ? false : overviewMobileRosterBeforeExpand);
      button.setAttribute('aria-pressed', expanded ? 'true' : 'false');
      button.setAttribute('aria-label', expanded ? 'Exit full-screen map' : 'Expand map');
      button.title = expanded ? 'Exit full-screen map' : 'Expand map';
      button.querySelector('[data-fo-mobile-expand-icon]').hidden = expanded;
      button.querySelector('[data-fo-mobile-exit-icon]').hidden = !expanded;
      window.requestAnimationFrame(function () {
        if (!root.isConnected) return;
        if (!expanded && scrollOwner) scrollOwner.scrollTop = overviewMobilePageScroll;
        if (!overviewMap) return;
        overviewMap.invalidateSize({pan:false, animate:false});
        if (center) overviewMap.setView(center, zoom, {animate:false});
      });
    }
    var overviewMapMarkers = [];
    var overviewRealTeam = [];
    var overviewTeamShown = [];
    var overviewDemoMode = false;
    var overviewSelectedId = null;
    var overviewFilter = 'all';
    var overviewQuery = '';
    var overviewDemoRoute = null;
    var overviewRealKpis = null;
    var overviewRealQueueCounts = null;
    var overviewRosterVisible = true;
    var overviewRosterScrollTop = 0;
    var overviewAreaFilter = null;
    var overviewAreaCircle = null;
    var overviewSearchMarker = null;
    var overviewLocateResults = [];
    var overviewLocateTimer = null;
    var OVERVIEW_RECENT_GPS_SECONDS = 1800;
    var overviewSampleTeam = [
      {id: 'demo-ravi', is_demo: true, display_name: 'Ravi Kumar', role: 'Field Engineer', availability: 'travelling', tracking: {last_lat:17.4515,last_lng:78.3833,freshness_label:'Sample · 2 min ago'}, current_assignment:{assignment_no:'DEMO-1048',title:'HVAC Installation',site_name:'HITEC City',progress:60}},
      {id: 'demo-ananya', is_demo: true, display_name: 'Ananya Reddy', role: 'Service Engineer', availability: 'at_site', tracking: {last_lat:17.4274,last_lng:78.4074,freshness_label:'Sample · 1 min ago'}, current_assignment:{assignment_no:'DEMO-1047',title:'Access Control Installation',site_name:'Banjara Hills',progress:45}},
      {id: 'demo-suresh', is_demo: true, display_name: 'Suresh Patil', role: 'Field Executive', availability: 'at_site', tracking: {last_lat:17.4435,last_lng:78.3474,freshness_label:'Sample · 3 min ago'}, current_assignment:{assignment_no:'DEMO-1046',title:'Preventive Maintenance',site_name:'Gachibowli',progress:85}},
      {id: 'demo-vikram', is_demo: true, display_name: 'Vikram Singh', role: 'Technician', availability: 'available', tracking: {last_lat:17.4145,last_lng:78.4667,freshness_label:'Sample · 8 min ago'}, current_assignment:{}},
      {id: 'demo-priya', is_demo: true, display_name: 'Priya Desai', role: 'Service Engineer', availability: 'travelling', tracking: {last_lat:17.4855,last_lng:78.4014,freshness_label:'Sample · 4 min ago'}, current_assignment:{assignment_no:'DEMO-1050',title:'Site Inspection',site_name:'Kondapur',progress:30}}
    ];
    var fieldWorkMap = null;
    var fieldWorkMapLayers = [];
    var fieldWorkMapLayerMode = 'both';
    var fieldWorkPlannedGroup = null;
    var fieldWorkActualGroup = null;
    var fieldWorkMapPreserveView = false;
    var fieldWorkMapLastCenter = null;
    var fieldWorkMapLastZoom = null;
    var fieldWorkDestinationLatLng = null;
    var fieldWorkLatestLatLng = null;
    var fieldWorkStopMarkers = {};
    var selectedFieldWorkId = 0;
    var selectedFieldWork = null;
    var selectedFieldWorkRoute = null;
    var selectedFieldWorkTab = 'overview';
    var assignmentSessions = [];
    var assignmentSessionsOwner = 0;
    var assignmentSessionsLoaded = false;
    var assignmentSessionsFetching = false;
    var assignmentSessionsError = '';
    var assignmentSessionsTimer = null;
    var assignmentSessionMapMarker = null;
    var selectedAssignmentSessionId = '';
    var liveRouteLayers = [];
    var reviewMap = null;
    var reviewMapLayers = [];
    var monthlyClaimsMap = null;
    var monthlyClaimsLayers = [];
    var monthlyClaimsData = null;
    var monthlyClaimsListTab = 'trips';
    var monthlyClaimsDetailTab = 'overview';
    var monthlyClaimsSelectedTrip = null;
    var monthlyClaimsSelectedClaim = null;
    var reviewPlaybackMarker = null;
    var reviewPlaybackTimer = null;
    var reviewRouteInspectorPoints = [];
    var destinationPickerState = {};

    function toast(message) {
      var el = root.querySelector('[data-fieldops-toast]');
      if (!el) return;
      el.textContent = message;
      el.classList.add('show');
      window.clearTimeout(el._timer);
      el._timer = window.setTimeout(function () { el.classList.remove('show'); }, 3600);
    }

    function reload() {
      if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.reloadCurrentPage === 'function') {
        window.HRMS_ADMIN.reloadCurrentPage();
        return;
      }
      window.location.reload();
    }

    function setTab(tab) {
      root.querySelectorAll('[data-fieldops-tab]').forEach(function (btn) {
        btn.classList.toggle('active', btn.getAttribute('data-fieldops-tab') === tab);
      });
      root.querySelectorAll('[data-fieldops-panel]').forEach(function (panel) {
        panel.classList.toggle('active', panel.getAttribute('data-fieldops-panel') === tab);
      });
      if (tab === 'overview') {
        window.setTimeout(function () {
          initOverviewMap(overviewMapInitialCenter([]));
          loadOverviewFieldTeam();
          loadOverviewTravelSummary();
        }, 40);
      }
      if (tab === 'fieldwork') {
        window.setTimeout(function () { filterFieldWorkList(); }, 30);
      }
      if (tab === 'newassignment') {
        window.setTimeout(function () {
          var formEl = root.querySelector('[data-fieldops-panel="newassignment"] form[data-fieldops-form="assignment"]');
          if (formEl && typeof initDestinationPickerMap === 'function') initDestinationPickerMap(formEl);
          if (window.lucide && typeof window.lucide.createIcons === 'function') {
            try { window.lucide.createIcons(); } catch (e) {}
          }
        }, 80);
      }
      if (tab === 'workdetail') {
        window.setTimeout(function () {
          var assignmentId = 0;
          try {
            assignmentId = parseInt(new URLSearchParams(window.location.search || '').get('assignment_id') || '0', 10) || 0;
          } catch (openError) {
            assignmentId = 0;
          }
          if (!assignmentId) {
            try {
              var hashMatch = String(window.location.hash || '').match(/assignment_id=(\d+)/);
              if (hashMatch) assignmentId = parseInt(hashMatch[1], 10) || 0;
            } catch (hashError) {}
          }
          try {
            if (assignmentId) selectFieldWork(assignmentId);
            else {
              var panel = root.querySelector('[data-fo-work-detail]');
              if (panel) panel.innerHTML = '<div class="fo-work-detail-empty">Choose a field work item from the list.</div>';
            }
          } catch (bootError) {
            var failPanel = root.querySelector('[data-fo-work-detail]');
            if (failPanel) {
              failPanel.innerHTML = '<div class="fo-work-detail-empty"><strong>Unable to open assignment</strong><p>' +
                escapeHtml((bootError && bootError.message) || 'Assignment workspace failed to start.') +
                '</p><button type="button" class="fieldops-btn" data-fo-work-back><i data-lucide="arrow-left"></i>Back to Field Work</button></div>';
            }
          }
        }, 30);
      }
      // The former standalone Live Tracking workspace is retired.
      // Its authorized session feed is now polled only inside an assignment Location view.
      if (tab === 'fieldteam') {
        window.setTimeout(function () { loadFieldTeam(); }, 80);
      }
      if (tab === 'travelbudget') {
        window.setTimeout(function () { loadMonthlyClaimsWorkspace(); }, 80);
      }
    }

    var workTypeEditing = false;

    function openDrawer(name) {
      var drawer = root.querySelector('[data-fieldops-drawer="' + name + '"]');
      if (!drawer) return;
      if (name === 'fieldProfile') {
        var pf = drawer.querySelector('form[data-fieldops-form="profile"]');
        if (pf) { pf.reset(); fillProfileForm(pf, pf.dataset.profileUser || ''); delete pf.dataset.profileUser; }
      }
      if (name === 'workType') {
        // "New" starts clean; "Edit" has already filled the form before opening.
        var wtForm = drawer.querySelector('form[data-fieldops-form="workType"]');
        if (wtForm && !workTypeEditing) wtForm.reset();
        var wtTitle = drawer.querySelector('.fieldops-drawer-head h3');
        if (wtTitle) wtTitle.textContent = workTypeEditing ? 'Edit Field Work Type' : 'New Field Work Type';
        workTypeEditing = false;
      }
      root.querySelectorAll('[data-fieldops-drawer]').forEach(function (other) {
        if (other === drawer) return;
        other.classList.remove('open');
        other.setAttribute('aria-hidden', 'true');
      });
      drawer.classList.add('open');
      drawer.setAttribute('aria-hidden', 'false');
      if (name === 'assignment' || name === 'selfAssignment') {
        window.setTimeout(function () {
          var drawerEl = root.querySelector('[data-fieldops-drawer="' + name + '"]');
          var formEl = drawerEl ? drawerEl.querySelector('form[data-fieldops-form]') : null;
          if (formEl) {
            if (name === 'selfAssignment') syncSelfAssignmentWorkTypeDefaults(formEl);
            initDestinationPickerMap(formEl);
          }
        }, 80);
      }
      if (name === 'travelPolicy') {
        window.setTimeout(function () { loadTravelPoliciesIntoUi(); syncTravelPolicyMethodFields(); }, 40);
      }
      if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
    }

    function openSettingsInfo(kind) {
      var drawer = root.querySelector('[data-fieldops-drawer="settingsInfo"]');
      if (!drawer) return;
      var labels = {
        tracking: { title: 'Tracking Policy', subtitle: 'How existing field-work rules require live tracking.', related: 'fieldProfile', relatedLabel: 'Open Field Team' },
        proof: { title: 'Proof & Completion', subtitle: 'How existing field-work rules require proof.', related: 'workType', relatedLabel: 'Open Work Types' },
        approvals: { title: 'Approvals', subtitle: 'How existing work rules require manager review.', related: 'workType', relatedLabel: 'Open Work Types' },
        attendance: { title: 'Attendance Integration', subtitle: 'The intentional boundary between Field Operations and Attendance.', related: '', relatedLabel: '' },
        permissions: { title: 'Permissions', subtitle: 'The existing HRMS permissions that govern this workspace.', related: '', relatedLabel: '' }
      };
      var detail = labels[kind] || labels.tracking;
      drawer.querySelectorAll('[data-fo-settings-info-section]').forEach(function (section) {
        section.classList.toggle('is-active', section.getAttribute('data-fo-settings-info-section') === kind);
      });
      var title = drawer.querySelector('[data-fo-settings-info-title]');
      var subtitle = drawer.querySelector('[data-fo-settings-info-subtitle]');
      var related = drawer.querySelector('[data-fo-settings-open-related]');
      if (title) title.textContent = detail.title;
      if (subtitle) subtitle.textContent = detail.subtitle;
      if (related) {
        related.hidden = !detail.related;
        related.setAttribute('data-fo-settings-open-related', detail.related || '');
        related.textContent = detail.relatedLabel || '';
      }
      openDrawer('settingsInfo');
    }

    function closeDrawers() {
      root.querySelectorAll('[data-fieldops-drawer]').forEach(function (drawer) {
        drawer.classList.remove('open');
        drawer.setAttribute('aria-hidden', 'true');
      });
      clearReviewMap();
    }


    function initLiveMap() {
      if (liveMap || !root.querySelector('[data-fieldops-live-map]')) return;
      if (!window.L || !window.ERPTrackingMap) {
        var empty = root.querySelector('[data-fo-live-map-empty]');
        if (empty) {
          empty.textContent = 'Map library is not loaded yet. Refresh the page and try again.';
          empty.hidden = false;
        }
        return;
      }
      liveMap = window.ERPTrackingMap.createMap('fieldopsLiveMap', { center: liveMapInitialCenter(), zoom: 12 });
      if (liveMap && liveMap.attributionControl && typeof liveMap.attributionControl.setPrefix === 'function') {
        liveMap.attributionControl.setPrefix('');
      }
    }

    function liveMapInitialCenter() {
      var assignmentLists = [config.assignments || [], config.myAssignments || [], config.fieldWorkItems || []];
      for (var listIndex = 0; listIndex < assignmentLists.length; listIndex += 1) {
        var rows = assignmentLists[listIndex];
        for (var rowIndex = 0; rowIndex < rows.length; rowIndex += 1) {
          var row = rows[rowIndex] || {};
          var lat = parseFloat(row.destination_lat);
          var lng = parseFloat(row.destination_lng);
          if (isFinite(lat) && isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
            return [lat, lng];
          }
        }
      }
      return [20.5937, 78.9629];
    }

    function clearLiveMarkers() {
      if (!liveMap) return;
      liveMarkers.forEach(function (marker) { try { liveMap.removeLayer(marker); } catch (e) {} });
      liveMarkers = [];
    }

    function overviewAvailabilityMeta(availability) {
      var value = String(availability || 'available');
      var labels = {
        available: 'Available', assigned: 'Assigned', on_field_work: 'On Field Work', at_site: 'At Site',
        busy: 'Busy', travelling: 'Travelling', idle: 'Idle', offline: 'Offline', location_unavailable: 'Location unavailable', unavailable: 'Unavailable'
      };
      var classes = {
        available: 'info', assigned: 'info', on_field_work: 'success', at_site: 'success', travelling: 'info', idle: 'warning', busy: 'warning',
        offline: 'danger', location_unavailable: 'danger', unavailable: 'danger'
      };
      return { label: labels[value] || value.replace(/_/g, ' '), className: classes[value] || 'neutral' };
    }

    function clearOverviewMapMarkers() {
      if (!overviewMap) return;
      overviewMapMarkers.forEach(function (marker) { try { overviewMap.removeLayer(marker); } catch (e) {} });
      overviewMapMarkers = [];
    }

    function validOverviewCoordinate(lat, lng) {
      lat = parseFloat(lat);
      lng = parseFloat(lng);
      return isFinite(lat) && isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180 && !(lat === 0 && lng === 0);
    }

    function overviewMapInitialCenter(team) {
      var members = Array.isArray(team) ? team : [];
      for (var memberIndex = 0; memberIndex < members.length; memberIndex += 1) {
        var tracking = (members[memberIndex] || {}).tracking || {};
        if (validOverviewCoordinate(tracking.last_lat, tracking.last_lng)) return [parseFloat(tracking.last_lat), parseFloat(tracking.last_lng)];
      }
      var assignmentLists = [config.assignments || [], config.fieldWorkItems || [], config.myAssignments || []];
      for (var listIndex = 0; listIndex < assignmentLists.length; listIndex += 1) {
        var rows = assignmentLists[listIndex] || [];
        for (var rowIndex = 0; rowIndex < rows.length; rowIndex += 1) {
          var row = rows[rowIndex] || {};
          if (validOverviewCoordinate(row.destination_lat, row.destination_lng)) return [parseFloat(row.destination_lat), parseFloat(row.destination_lng)];
        }
      }
      var configuredLocations = [config.context || {}, config.companyLocation || {}, config.branchLocation || {}];
      var coordinateKeys = [['branch_lat', 'branch_lng'], ['company_lat', 'company_lng'], ['default_lat', 'default_lng'], ['latitude', 'longitude'], ['lat', 'lng']];
      for (var sourceIndex = 0; sourceIndex < configuredLocations.length; sourceIndex += 1) {
        var source = configuredLocations[sourceIndex] || {};
        for (var keyIndex = 0; keyIndex < coordinateKeys.length; keyIndex += 1) {
          var pair = coordinateKeys[keyIndex];
          if (validOverviewCoordinate(source[pair[0]], source[pair[1]])) return [parseFloat(source[pair[0]]), parseFloat(source[pair[1]])];
        }
      }
      // Neutral application fallback. It is used only when no authorized or configured point exists.
      return [20.5937, 78.9629];
    }

    function initOverviewMap(center) {
      var mapNode = root.querySelector('[data-fo-overview-map]');
      if (!mapNode || overviewMap || !center || !window.L || !window.ERPTrackingMap) return;
      overviewMap = window.ERPTrackingMap.createMap('fieldopsOverviewMap', { center: center, zoom: 13 });
      if (overviewMap && overviewMap.attributionControl && typeof overviewMap.attributionControl.setPrefix === 'function') {
        overviewMap.attributionControl.setPrefix('');
      }
    }

    function overviewInitials(value) {
      var words = String(value || '').trim().split(/\s+/).filter(function (word) { return word; });
      if (!words.length) return 'FT';
      return words.slice(0, 2).map(function (word) { return word.charAt(0); }).join('').toUpperCase();
    }

    function overviewTeamAction(emp) {
      var assignment = emp.current_assignment || {};
      if (emp.is_demo) return '<span class="fo-command-demo-only">Sample only</span>';
      var assignmentId = parseInt(assignment.id || 0, 10);
      if (assignmentId > 0) return '<button type="button" class="fieldops-btn" data-fieldops-detail="' + assignmentId + '">View work</button>';
      if (config.access && config.access.can_create_assignments) {
        return '<button type="button" class="fieldops-btn" data-fo-overview-assign="' + escapeHtml(emp.id || 0) + '" data-fo-overview-assign-name="' + escapeHtml(emp.display_name || '') + '">Assign work</button>';
      }
      return '';
    }

    function overviewTeamState(emp) {
      var a = String(emp.availability || '').toLowerCase();
      if (a === 'travelling') return 'travelling';
      if (a === 'at_site' || a === 'on_field_work') return 'active';
      if (a === 'offline' || a === 'unavailable' || a === 'location_unavailable' || a === 'busy') return 'attention';
      return 'other';
    }

    function overviewFilteredTeam() {
      var team = overviewDemoMode ? overviewSampleTeam : overviewRealTeam;
      return team.filter(function (emp) {
        if (overviewAreaFilter && !overviewInArea(emp)) return false;
        if (overviewFilter !== 'all' && overviewTeamState(emp) !== overviewFilter) return false;
        if (!overviewQuery) return true;
        var assign = emp.current_assignment || {};
        var haystack = [emp.display_name, emp.role, assign.title, assign.site_name, assign.assignment_no].join(' ').toLowerCase();
        return haystack.indexOf(overviewQuery) !== -1;
      });
    }

    function overviewClearRoute() {
      if (overviewDemoRoute && overviewMap) {
        try { overviewMap.removeLayer(overviewDemoRoute); } catch (e) {}
      }
      overviewDemoRoute = null;
    }

    function overviewClearSearchMarker() {
      if (overviewSearchMarker && overviewMap) {
        try { overviewMap.removeLayer(overviewSearchMarker); } catch (e) {}
      }
      overviewSearchMarker = null;
      if (overviewAreaCircle && overviewMap) {
        try { overviewMap.removeLayer(overviewAreaCircle); } catch (e) {}
      }
      overviewAreaCircle = null;
    }

    function overviewClearAreaCircle() {
      /* Area radius overlay removed from Overview search UI. */
    }

    function overviewDistanceKm(lat1, lng1, lat2, lng2) {
      var toRad = function (value) { return value * Math.PI / 180; };
      var dLat = toRad(lat2 - lat1);
      var dLng = toRad(lng2 - lng1);
      var a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
        Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
        Math.sin(dLng / 2) * Math.sin(dLng / 2);
      return 2 * 6371 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    function overviewLocationAgeSeconds(emp) {
      var tracking = (emp && emp.tracking) || {};
      if (tracking.location_age_seconds !== undefined && tracking.location_age_seconds !== null && tracking.location_age_seconds !== '') {
        var age = parseInt(tracking.location_age_seconds, 10);
        if (isFinite(age)) return age;
      }
      return null;
    }

    function overviewHasRecentGps(emp) {
      if (!overviewHasGps(emp)) return false;
      var age = overviewLocationAgeSeconds(emp);
      if (age === null) return false;
      return age <= OVERVIEW_RECENT_GPS_SECONDS;
    }

    function overviewHasGps(emp) {
      var tracking = (emp && emp.tracking) || {};
      return validOverviewCoordinate(tracking.last_lat, tracking.last_lng);
    }

    function overviewInArea(emp) {
      if (!overviewAreaFilter || !overviewHasGps(emp)) return false;
      var tracking = emp.tracking || {};
      return overviewDistanceKm(
        overviewAreaFilter.lat,
        overviewAreaFilter.lng,
        parseFloat(tracking.last_lat),
        parseFloat(tracking.last_lng)
      ) <= overviewAreaFilter.radiusKm;
    }

    function overviewLocalSiteSuggestions(query) {
      var q = String(query || '').toLowerCase().trim();
      if (q.length < 3) return [];
      var seen = {};
      var results = [];
      var lists = [config.assignments || [], config.fieldWorkItems || [], config.myAssignments || []];
      lists.forEach(function (rows) {
        (rows || []).forEach(function (row) {
          if (!row || !validOverviewCoordinate(row.destination_lat, row.destination_lng)) return;
          var name = textValue(row.site_name || row.client_name || row.title, '');
          var address = textValue(row.destination_address, '');
          var haystack = [name, address, row.assignment_no, row.title].join(' ').toLowerCase();
          if (haystack.indexOf(q) === -1) return;
          var key = String(row.destination_lat) + ',' + String(row.destination_lng) + '|' + name;
          if (seen[key]) return;
          seen[key] = true;
          results.push({
            name: name || 'Client site',
            short_address: name || 'Client site',
            display_name: address || name || 'Assigned destination',
            lat: parseFloat(row.destination_lat),
            lng: parseFloat(row.destination_lng),
            source: 'assignment',
            category: 'client_site'
          });
        });
      });
      return results.slice(0, 6);
    }

    function setOverviewRosterVisible(visible) {
      overviewRosterVisible = !!visible;
      var roster = root.querySelector('[data-fo-overview-roster]');
      var toggle = root.querySelector('[data-fo-overview-roster-toggle]');
      var toggleLabel = root.querySelector('[data-fo-overview-roster-toggle-label]');
      var list = root.querySelector('[data-fo-overview-team]');
      if (roster && !overviewRosterVisible && list) {
        overviewRosterScrollTop = list.scrollTop || 0;
      }
      root.classList.toggle('fo-roster-collapsed', !overviewRosterVisible);
      if (roster) {
        if (overviewRosterVisible) {
          roster.hidden = false;
          roster.removeAttribute('hidden');
          roster.setAttribute('aria-hidden', 'false');
        } else {
          roster.hidden = true;
          roster.setAttribute('hidden', 'hidden');
          roster.setAttribute('aria-hidden', 'true');
        }
      }
      if (toggle) {
        toggle.setAttribute('aria-pressed', overviewRosterVisible ? 'true' : 'false');
        toggle.setAttribute('title', overviewRosterVisible ? 'Hide Field Team' : 'Show Field Team');
      }
      if (toggleLabel) toggleLabel.textContent = overviewRosterVisible ? 'Hide Team' : 'Show Team';
      window.setTimeout(function () {
        if (overviewRosterVisible && list) list.scrollTop = overviewRosterScrollTop || 0;
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
          try { window.lucide.createIcons(); } catch (e) {}
        }
      }, 40);
    }

    function syncOverviewLocateClearButton() {
      var input = root.querySelector('[data-fo-overview-locate-query]');
      var clearBtn = root.querySelector('[data-fo-overview-locate-clear]');
      if (!clearBtn) return;
      var hasValue = !!(input && String(input.value || '').trim()) || !!overviewSearchMarker;
      if (hasValue) {
        clearBtn.hidden = false;
        clearBtn.removeAttribute('hidden');
      } else {
        clearBtn.hidden = true;
        clearBtn.setAttribute('hidden', 'hidden');
      }
    }

    function renderOverviewAreaSummary() {
      root.classList.remove('fo-area-filter-on');
      syncOverviewLocateClearButton();
    }

    function drawOverviewAreaCircle() {
      /* no-op: Overview location search only pans the map */
    }

    function applyOverviewLocation(location) {
      if (!location || !validOverviewCoordinate(location.lat || location.latitude, location.lng || location.longitude)) {
        toast('Selected location has no usable coordinates.');
        return;
      }
      var lat = parseFloat(location.lat || location.latitude);
      var lng = parseFloat(location.lng || location.longitude);
      var label = textValue(location.short_address || location.name || location.display_name, 'Selected location');
      overviewAreaFilter = null;
      var results = root.querySelector('[data-fo-overview-locate-results]');
      var input = root.querySelector('[data-fo-overview-locate-query]');
      if (results) { results.hidden = true; results.innerHTML = ''; }
      if (input) input.value = label;
      initOverviewMap([lat, lng]);
      overviewClearSearchMarker();
      if (overviewMap) {
        overviewMap.setView([lat, lng], 15);
        if (window.L) {
          overviewSearchMarker = window.L.marker([lat, lng], {
            title: label,
            icon: window.L.divIcon({
              className: 'fo-command-marker-wrap',
              html: '<span class="fo-stage-search-pin" title="' + escapeHtml(label) + '"></span>',
              iconSize: [28, 36],
              iconAnchor: [14, 34]
            })
          }).addTo(overviewMap);
          overviewSearchMarker.bindPopup('<strong>' + escapeHtml(label) + '</strong>');
        }
      }
      syncOverviewLocateClearButton();
      overviewApplyFilters();
    }

    function clearOverviewLocationFilter() {
      overviewAreaFilter = null;
      overviewLocateResults = [];
      overviewClearSearchMarker();
      var input = root.querySelector('[data-fo-overview-locate-query]');
      var results = root.querySelector('[data-fo-overview-locate-results]');
      if (input) input.value = '';
      if (results) { results.hidden = true; results.innerHTML = ''; }
      syncOverviewLocateClearButton();
      overviewApplyFilters();
    }

    function renderOverviewLocateResults(locations) {
      var panel = root.querySelector('[data-fo-overview-locate-results]');
      if (!panel) return;
      overviewLocateResults = Array.isArray(locations) ? locations : [];
      if (!overviewLocateResults.length) {
        panel.hidden = false;
        panel.innerHTML = '<div class="fo-stage-locate-empty">No matching locations found.</div>';
        return;
      }
      panel.hidden = false;
      panel.innerHTML = overviewLocateResults.map(function (location, index) {
        var sourceLabel = location.source === 'assignment' ? 'Client site' : 'Map location';
        return '<button type="button" class="fo-stage-locate-result" data-fo-overview-locate-pick="' + index + '">' +
          '<strong>' + escapeHtml(textValue(location.short_address || location.name, 'Location')) + '</strong>' +
          '<span>' + escapeHtml(textValue(location.display_name, '')) + '</span>' +
          '<em>' + escapeHtml(sourceLabel) + '</em></button>';
      }).join('');
    }

    function searchOverviewLocations() {
      var input = root.querySelector('[data-fo-overview-locate-query]');
      var query = input ? String(input.value || '').trim() : '';
      if (query.length < 3) {
        toast('Search at least 3 characters.');
        return;
      }
      var panel = root.querySelector('[data-fo-overview-locate-results]');
      var localResults = overviewLocalSiteSuggestions(query);
      if (panel) {
        panel.hidden = false;
        panel.innerHTML = '<div class="fo-stage-locate-empty">Searching locations&hellip;</div>';
      }
      var center = overviewMap ? overviewMap.getCenter() : null;
      var payload = { q: query };
      if (center && validOverviewCoordinate(center.lat, center.lng)) {
        payload.lat = center.lat;
        payload.lng = center.lng;
      }
      var finish = function (remote) {
        var merged = localResults.concat(Array.isArray(remote) ? remote : []);
        var deduped = [];
        var seen = {};
        merged.forEach(function (item) {
          if (!item || !validOverviewCoordinate(item.lat || item.latitude, item.lng || item.longitude)) return;
          var key = String(item.lat || item.latitude).slice(0, 8) + ',' + String(item.lng || item.longitude).slice(0, 8) + '|' + String(item.name || item.display_name || '');
          if (seen[key]) return;
          seen[key] = true;
          deduped.push(item);
        });
        renderOverviewLocateResults(deduped.slice(0, 10));
      };
      if (!endpoints.locationSearch) {
        if (!localResults.length) {
          toast('Location search endpoint is not configured.');
          if (panel) panel.innerHTML = '<div class="fo-stage-locate-empty">Location search is unavailable.</div>';
          return;
        }
        finish([]);
        return;
      }
      getJson(endpoints.locationSearch, payload).then(function (result) {
        finish(result && result.data && Array.isArray(result.data.results) ? result.data.results : []);
      }).catch(function (error) {
        if (localResults.length) {
          finish([]);
          toast((error && error.message) ? (error.message + ' Showing client sites only.') : 'Showing client sites only.');
          return;
        }
        if (panel) panel.innerHTML = '<div class="fo-stage-locate-empty">Unable to search locations.</div>';
        toast((error && error.message) || 'Unable to search locations.');
      });
    }

    function renderOverviewSelection(emp) {
      var panel = root.querySelector('[data-fo-overview-selected]');
      if (!panel) return;
      if (!emp) { panel.hidden = true; panel.innerHTML = ''; return; }
      var a = emp.current_assignment || {};
      var tr = emp.tracking || {};
      var meta = overviewAvailabilityMeta(emp.availability);
      var assignmentId = parseInt(a.id || 0, 10);
      panel.hidden = false;
      var place = a.site_name || a.title || 'No destination assigned';
      var when = tr.freshness_label || tr.last_seen_at || 'Location not reported';
      panel.innerHTML = '<button type="button" class="fo-stage-pop-close" data-fo-overview-close-selected aria-label="Close employee detail">×</button>' +
        '<div class="fo-stage-pop-person"><span class="fo-command-selected-avatar">' + escapeHtml(overviewInitials(emp.display_name)) + '</span>' +
        '<span><strong>' + escapeHtml(textValue(emp.display_name,'Field employee')) + '</strong><small>' + escapeHtml(emp.role || 'Field employee') + '</small></span>' +
        '<em class="fo-command-pill ' + overviewTeamState(emp) + '">' + escapeHtml(meta.label) + '</em></div>' +
        '<p class="fo-stage-pop-live">' + escapeHtml(when) + '</p>' +
        '<div class="fo-stage-pop-site"><span>Assignment</span><strong>' + escapeHtml(a.assignment_no || (emp.is_demo ? 'Sample profile' : 'No active assignment')) + '</strong><small>' + escapeHtml(a.title || place) + '</small></div>' +
        '<div class="fo-stage-pop-site"><span>Location</span><strong>' + escapeHtml(place) + '</strong></div>' +
        (assignmentId > 0 && !emp.is_demo ? '<button type="button" class="fo-stage-pop-link" data-fieldops-detail="' + assignmentId + '">View assignment</button>' : '<span class="fo-stage-pop-note">' + (emp.is_demo ? 'Sample route, not live GPS' : 'Scoped location data') + '</span>');
    }

    function overviewSelectMember(id, moveMap) {
      overviewSelectedId = String(id || '');
      var team = overviewDemoMode ? overviewSampleTeam : overviewRealTeam;
      var member = team.filter(function (emp) { return String(emp.id) === overviewSelectedId; })[0] || null;
      renderOverviewSelection(member);
      root.querySelectorAll('[data-fo-overview-focus]').forEach(function (b) {
        b.closest('.fo-overview-team-item').classList.toggle('selected', b.getAttribute('data-fo-overview-focus') === overviewSelectedId);
      });
      if (member && moveMap && overviewMap && validOverviewCoordinate((member.tracking||{}).last_lat, (member.tracking||{}).last_lng)) {
        overviewMap.panTo([parseFloat(member.tracking.last_lat), parseFloat(member.tracking.last_lng)]);
      }
    }

    function setOverviewMonitorStatus(state, label) {
      var shell = root.querySelector('[data-fo-overview-monitor-status]');
      var text = root.querySelector('[data-fo-overview-monitor-label]');
      if (shell) shell.setAttribute('data-state', state || 'idle');
      if (text) text.textContent = label || '';
      var mobileStatus = root.querySelector('[data-fo-mobile-map-monitor]');
      if (mobileStatus) {
        mobileStatus.textContent = label || '';
        mobileStatus.setAttribute('data-state', state || 'idle');
      }
    }

    function setOverviewMapStatus(state, html, visible) {
      var empty = root.querySelector('[data-fo-overview-map-empty]');
      if (!empty) return;
      empty.setAttribute('data-state', state || 'idle');
      if (html != null) empty.innerHTML = html;
      if (visible) {
        empty.hidden = false;
        empty.removeAttribute('hidden');
      } else {
        empty.hidden = true;
        empty.setAttribute('hidden', 'hidden');
      }
    }

    function renderOverviewFieldTeam(team) {
      team = Array.isArray(team) ? team : [];
      overviewTeamShown = team;
      var list = root.querySelector('[data-fo-overview-team]');
      var caption = root.querySelector('[data-fo-overview-map-caption]');
      var count = root.querySelector('[data-fo-overview-team-count]');
      if (count) count.textContent = String(team.length);
      var stageSource = overviewDemoMode ? overviewSampleTeam : overviewRealTeam;
      if (overviewAreaFilter) stageSource = stageSource.filter(overviewInArea);
      var stageCounts = {all: stageSource.length, active: 0, travelling: 0, attention: 0};
      stageSource.forEach(function (member) {
        var stageKey = overviewTeamState(member);
        if (stageCounts[stageKey] !== undefined) stageCounts[stageKey] += 1;
      });
      root.querySelectorAll('[data-fo-stage-count]').forEach(function (node) {
        var stageKey = node.getAttribute('data-fo-stage-count');
        node.textContent = String(stageCounts[stageKey] || 0);
      });
      if (list) {
        if (!team.length) {
          list.innerHTML = '<div class="fo-overview-empty fo-stage-empty"><span class="fo-stage-empty-icon" aria-hidden="true"><i data-lucide="users"></i></span><strong>No field staff in this view</strong><p>' +
            (overviewAreaFilter ? 'No authorized GPS positions fall inside the selected area.' : 'Try another filter, or open Layers for a sample map preview.') +
            '</p></div>';
          if (window.lucide && typeof window.lucide.createIcons === 'function') { try { window.lucide.createIcons(); } catch (e) {} }
        } else {
          list.innerHTML = team.map(function (emp) {
            var meta = overviewAvailabilityMeta(emp.availability);
            var tracking = emp.tracking || {};
            var freshness = tracking.freshness_label || tracking.last_seen_at || 'Location not currently available';
            var id = escapeHtml(emp.id == null ? '' : String(emp.id));
            return '<article class="fo-overview-team-item' + (String(emp.id) === overviewSelectedId ? ' selected' : '') + '">' +
              '<button type="button" class="fo-command-team-main" data-fo-overview-focus="' + id + '" aria-label="Inspect ' + escapeHtml(emp.display_name || 'field employee') + '">' +
              '<span class="fo-overview-avatar">' + escapeHtml(overviewInitials(emp.display_name)) + '</span>' +
              '<span class="fo-overview-team-copy"><strong>' + escapeHtml(textValue(emp.display_name,'Field employee')) + '</strong>' +
              '<span>' + escapeHtml(emp.role || 'Field employee') + '</span><small>Live · ' + escapeHtml(freshness) + '</small></span>' +
              '<em class="fo-command-pill ' + overviewTeamState(emp) + '">' + escapeHtml(meta.label) + '</em></button></article>';
          }).join('');
        }
      }
      var withLocation = team.filter(function (emp) { var t = emp.tracking || {}; return validOverviewCoordinate(t.last_lat, t.last_lng); });
      initOverviewMap(overviewDemoMode ? [17.4435,78.3904] : overviewMapInitialCenter(withLocation.length ? withLocation : team));
      if (!overviewMap) {
        setOverviewMapStatus('error', 'Map library unavailable. Open Assignment Location for recorded travel details.', true);
        setOverviewMonitorStatus('error', 'Map unavailable');
        return;
      }
      clearOverviewMapMarkers();
      overviewClearRoute();
      if (!withLocation.length) {
        drawOverviewAreaCircle();
        renderOverviewAreaSummary();
        if (overviewAreaFilter) {
          setOverviewMapStatus('empty', 'No authorized GPS in this area', true);
          setOverviewMonitorStatus('empty', 'No active field locations');
          if (caption) caption.textContent = 'No authorized GPS positions in the selected area.';
        } else if (overviewDemoMode) {
          setOverviewMapStatus('empty', 'Sample preview has no map pins yet', true);
          setOverviewMonitorStatus('demo', 'Sample preview');
          if (caption) caption.textContent = 'Sample preview is separate from live operational GPS.';
        } else {
          setOverviewMapStatus('empty', 'No active field locations', true);
          setOverviewMonitorStatus('empty', 'No active field locations');
          if (caption) caption.textContent = 'Authorized GPS appears when field staff share a recent position.';
        }
        if (!overviewSelectedId) renderOverviewSelection(null);
        else {
          var keepSelected = (overviewDemoMode ? overviewSampleTeam : overviewRealTeam).filter(function (emp) { return String(emp.id) === String(overviewSelectedId); })[0] || null;
          renderOverviewSelection(keepSelected);
        }
        window.setTimeout(function () { if (overviewMap) overviewMap.invalidateSize(); }, 80);
        return;
      }
      setOverviewMapStatus('ready', '', false);
      setOverviewMonitorStatus(
        overviewDemoMode ? 'demo' : 'live',
        overviewDemoMode
          ? 'Sample preview · ' + withLocation.length + ' location' + (withLocation.length === 1 ? '' : 's')
          : withLocation.length + ' active location' + (withLocation.length === 1 ? '' : 's')
      );
      if (caption) {
        caption.textContent = overviewDemoMode
          ? 'Sample preview markers are not live GPS.'
          : 'Showing ' + withLocation.length + ' authorized GPS location' + (withLocation.length === 1 ? '' : 's') + '.';
      }
      var bounds = [];
      withLocation.forEach(function (emp) {
        var tr = emp.tracking || {};
        var lat = parseFloat(tr.last_lat), lng = parseFloat(tr.last_lng);
        var state = overviewTeamState(emp);
        var inArea = overviewAreaFilter ? overviewInArea(emp) : false;
        var recent = overviewHasRecentGps(emp);
        var pinClass = 'fo-command-map-pin ' + state + (inArea ? ' is-area-match' : '') + (recent ? '' : ' is-stale');
        var marker = window.L.marker([lat,lng],{icon:window.L.divIcon({className:'fo-command-marker-wrap',html:'<span class="' + pinClass + '">' + escapeHtml(overviewInitials(emp.display_name)) + '</span>',iconSize:[39,44],iconAnchor:[20,42]})});
        var freshness = tr.freshness_label || tr.last_seen_at || 'Freshness unavailable';
        if (!recent) freshness = (freshness ? freshness + ' · ' : '') + 'Not recent GPS';
        marker.bindPopup('<strong>' + escapeHtml(textValue(emp.display_name,'Field employee')) + '</strong><br>' + escapeHtml((emp.current_assignment||{}).site_name || 'No assigned site') + '<br><small>' + escapeHtml(freshness) + '</small>');
        marker.on('click', function () { overviewSelectMember(emp.id, false); });
        marker.addTo(overviewMap); overviewMapMarkers.push(marker); bounds.push([lat,lng]);
      });
      drawOverviewAreaCircle();
      if (!overviewAreaFilter && window.L && window.L.polyline) {
        var accent = window.getComputedStyle(root).getPropertyValue('--fo-primary').trim() || '#5b4dff';
        var routePoints = [];
        if (overviewDemoMode) {
          routePoints = [[17.4488,78.3864],[17.4460,78.3914],[17.4378,78.4083],[17.4324,78.4209],[17.4260,78.4352]];
        } else {
          withLocation.forEach(function (emp) {
            var tr = emp.tracking || {};
            var assignment = emp.current_assignment || {};
            if (!validOverviewCoordinate(tr.last_lat, tr.last_lng) || !validOverviewCoordinate(assignment.destination_lat, assignment.destination_lng)) return;
            routePoints.push([parseFloat(tr.last_lat), parseFloat(tr.last_lng)]);
            routePoints.push([parseFloat(assignment.destination_lat), parseFloat(assignment.destination_lng)]);
          });
        }
        if (routePoints.length > 1) {
          overviewDemoRoute = window.L.polyline(routePoints,{color:accent,weight:5,opacity:.9}).addTo(overviewMap);
          routePoints.forEach(function (point) { bounds.push(point); });
        }
      }
      if (!overviewAreaFilter && !overviewManualRefresh && !(document.documentElement.classList.contains('hrms-phone-view') && overviewMobilePreserveMapView)) {
        if (bounds.length === 1) overviewMap.setView(bounds[0], 14);
        else if (bounds.length > 1) overviewMap.fitBounds(bounds,{padding:[52,52],maxZoom:13});
      }
      setOverviewMapStatus('ready', '', false);
      renderOverviewAreaSummary();
      var selected = team.filter(function (emp) { return String(emp.id) === String(overviewSelectedId); })[0];
      if (!selected && overviewSelectedId) {
        var sourceTeam = overviewDemoMode ? overviewSampleTeam : overviewRealTeam;
        selected = sourceTeam.filter(function (emp) { return String(emp.id) === String(overviewSelectedId); })[0] || null;
      }
      if (!selected) { overviewSelectedId = null; renderOverviewSelection(null); }
      else renderOverviewSelection(selected);
      window.setTimeout(function () { if (overviewMap) overviewMap.invalidateSize(); }, 80);
    }

    function overviewApplyFilters() { renderOverviewFieldTeam(overviewFilteredTeam()); }

    function overviewToggleDemo(forceValue) {
      var wasDemo = overviewDemoMode;
      overviewDemoMode = typeof forceValue === 'boolean' ? forceValue : !overviewDemoMode;
      overviewMobilePreserveMapView = false;
      overviewSelectedId = null;
      if (overviewDemoMode && !wasDemo) {
        overviewRealKpis = {};
        overviewRealQueueCounts = {};
        root.querySelectorAll('[data-fo-command-stat]').forEach(function (el) { overviewRealKpis[el.getAttribute('data-fo-command-stat')] = el.textContent; });
        root.querySelectorAll('[data-fo-command-count]').forEach(function (el) { overviewRealQueueCounts[el.getAttribute('data-fo-command-count')] = el.textContent; });
      }
      var sampleKpis = {today:'5',active:'3',attention:'2',completed:'1'};
      var sampleQueueCounts = {attention:'(2)',work:'(3)'};
      root.querySelectorAll('[data-fo-command-stat]').forEach(function (el) { var key=el.getAttribute('data-fo-command-stat'); el.textContent=overviewDemoMode ? sampleKpis[key] : (overviewRealKpis && overviewRealKpis[key] !== undefined ? overviewRealKpis[key] : el.textContent); });
      root.querySelectorAll('[data-fo-command-count]').forEach(function (el) { var key=el.getAttribute('data-fo-command-count'); el.textContent=overviewDemoMode ? sampleQueueCounts[key] : (overviewRealQueueCounts && overviewRealQueueCounts[key] !== undefined ? overviewRealQueueCounts[key] : el.textContent); });
      var toggle = root.querySelector('[data-fo-overview-demo-toggle]');
      if (toggle) { toggle.setAttribute('aria-pressed',overviewDemoMode?'true':'false'); var layerLabel = toggle.querySelector('span'); if (layerLabel) layerLabel.textContent = 'Layers'; toggle.title = overviewDemoMode ? 'Sample preview is on. Click Layers to return to authorized data.' : 'Show a sample map preview'; }
      var badge = root.querySelector('[data-fo-command-mode-label]');
      if (badge) { badge.textContent = overviewDemoMode ? 'Demo' : 'Live'; badge.classList.toggle('is-demo',overviewDemoMode); }
      var note = root.querySelector('[data-fo-roster-foot-note]');
      if (note) note.textContent = overviewDemoMode ? 'Fictional sample employees and simulated routes.' : 'Only staff in your authorized scope are listed.';
      ['attention','work'].forEach(function (key) {
        var realNode=root.querySelector('[data-fo-command-real-'+key+']');
        var demoNode=root.querySelector('[data-fo-command-demo-'+key+']');
        if (realNode) realNode.hidden=overviewDemoMode;
        if (demoNode) demoNode.hidden=!overviewDemoMode;
      });
      overviewFilter='all'; overviewQuery='';
      var input=root.querySelector('[data-fo-overview-search]'); if(input) input.value='';
      root.querySelectorAll('[data-fo-overview-filter]').forEach(function (b) { var active=b.getAttribute('data-fo-overview-filter')==='all'; b.classList.toggle('active',active); b.setAttribute('aria-pressed',active?'true':'false'); });
      overviewApplyFilters();
      if (overviewDemoMode) overviewSelectMember('demo-ravi',false);
    }

    var overviewTeamPending = null;
    function loadOverviewFieldTeam() {
      if (overviewTeamPending) return overviewTeamPending;
      var list=root.querySelector('[data-fo-overview-team]');
      if (!list) return;
      setOverviewMonitorStatus('loading', 'Checking field locations…');
      if (!endpoints.fieldTeam) {
        overviewRealTeam=[]; if(!overviewDemoMode) renderOverviewFieldTeam([]);
        return;
      }
      overviewTeamPending = fetch(endpoints.fieldTeam,{credentials:'same-origin',cache:'no-store'})
        .then(function (response) { if (!response.ok) throw new Error('Team request failed'); return response.json(); })
        .then(function (result) { if (!root.isConnected) return; if (!result || !result.success) throw new Error((result && result.message) || 'Unable to load field team.'); overviewRealTeam=(result.data && result.data.field_team)||[]; if(!overviewDemoMode) overviewApplyFilters(); })
        .catch(function () {
          if (!root.isConnected) return;
          if(overviewManualRefresh || overviewRealTeam.length){setOverviewMonitorStatus('error','Refresh failed · last locations retained');return;}
          overviewRealTeam=[];
          if (!overviewDemoMode) {
            list.innerHTML='<div class="fo-overview-empty">Unable to load authorized team. Select Sample preview to inspect the UI.</div>';
            setOverviewMonitorStatus('error', 'Team data unavailable');
            setOverviewMapStatus('error', 'Unable to load field locations', true);
            renderOverviewFieldTeam([]);
          }
        }).finally(function () { overviewTeamPending = null; });
      return overviewTeamPending;
    }

    function fieldWorkStatusGroup(status) {
      status = String(status || 'assigned');
      if (status === 'submitted' || status === 'manager_review') return 'review';
      if (status === 'approved' || status === 'completed') return 'completed';
      if (status === 'tracking_active' || status === 'reached' || status === 'work_completed') return 'active';
      return 'upcoming';
    }

    function fieldWorkLabel(value, fallback) {
      value = textValue(value, fallback || '—');
      return value.replace(/_/g, ' ');
    }

    function fieldWorkFact(label, value) {
      return '<div class="fo-work-fact"><span>' + escapeHtml(label) + '</span><strong>' + escapeHtml(textValue(value, '—')) + '</strong></div>';
    }

    function fieldWorkCopyBlock(title, value) {
      return '<article class="fo-work-copy-block"><h4>' + escapeHtml(title) + '</h4><p>' + escapeHtml(textValue(value, 'Not provided.')) + '</p></article>';
    }

    // One assignment, four dedicated sections. Inventory Codes & Labels tab pattern.
    function fieldWorkTabsHtml() {
      var tabs = [
        ['overview', 'Overview', 'layout-dashboard'],
        ['location', 'Location', 'map-pin'],
        ['proof', 'Proof & Notes', 'files'],
        ['review', 'Review & Approve', 'clipboard-check']
      ];
      return '<nav class="foaw-icl-tabs fo-work-detail-tabs foaw-tabs" role="tablist" aria-label="Assignment workspace sections">' + tabs.map(function (tab) {
        return '<button type="button" role="tab" aria-selected="' + (selectedFieldWorkTab === tab[0] ? 'true' : 'false') + '" class="fo-work-detail-tab' + (selectedFieldWorkTab === tab[0] ? ' is-active active' : '') + '" data-fo-work-detail-tab="' + tab[0] + '"><i data-lucide="' + tab[2] + '"></i> ' + tab[1] + '</button>';
      }).join('') + '</nav>';
    }

    function fieldWorkMetricCard(icon, tone, label, value, note) {
      var shown = textValue(value, '—');
      var tip = [label, shown, note || ''].filter(Boolean).join(' — ');
      return '<article class="foaw-icl-metric" title="' + escapeHtml(tip) + '"><span class="foaw-icl-metric-icon ' + tone + '"><i data-lucide="' + icon + '"></i></span><div><span>' + escapeHtml(label) + '</span><strong>' + escapeHtml(shown) + '</strong><small>' + escapeHtml(note || '') + '</small></div></article>';
    }

    function fieldWorkDestinationMetric(assignment, destination) {
      var label=String(destination||'Not set'), address=String(assignment.destination_address||label);
      if(label.length>48)label=label.split(',').slice(0,2).join(',').trim();
      return '<article class="foaw-icl-metric foaw-destination-metric"><span class="foaw-icl-metric-icon blue"><i data-lucide="map-pin"></i></span><div><span>Destination</span><strong class="foaw-destination-label">'+escapeHtml(label)+'</strong><details class="foaw-address-details"><summary>Full address</summary><p>'+escapeHtml(address)+'</p></details></div></article>';
    }
    function fieldWorkStatusTone(status) {
      var normalized = String(status || '').toLowerCase();
      if (normalized === 'completed' || normalized === 'approved') return 'good';
      if (normalized === 'tracking_active' || normalized === 'reached' || normalized === 'work_completed') return 'info';
      var tone = badgeClass(status);
      if (tone === 'success') return 'good';
      if (tone === 'warning') return 'amber';
      if (tone === 'danger') return 'danger';
      if (tone === 'info') return 'info';
      return 'slate';
    }

    function fieldWorkPanelTitle(tab) {
      if (tab === 'location') return ['Assignment Location', 'Recorded destination, GPS route and visit check-in evidence.'];
      if (tab === 'proof') return ['Proof & Notes', 'Evidence files and employee completion notes for this assignment.'];
      if (tab === 'review') return ['Review & Approve', 'Inspect the visit outcome and record the manager decision.'];
      return ['Assignment Overview', 'Progress, schedule, employee status and recent activity for this field visit.'];
    }

    function fieldWorkMilestones(assignment) {
      var lifecycle = assignment.lifecycle || {};
      var status = String(assignment.status || '').toLowerCase();
      var tracking = assignment.tracking || {};
      return [
        { label: 'Travel started', date: lifecycle.travel_started_at || assignment.tracking_started_at || tracking.started_at, done: !!(lifecycle.travel_started_at || assignment.tracking_started_at || tracking.started_at) },
        { label: 'Checked in', date: lifecycle.checked_in_at, done: !!lifecycle.checked_in_at },
        { label: 'Work started', date: lifecycle.work_started_at, done: !!(lifecycle.work_started_at || ['work_completed', 'submitted', 'manager_review', 'approved', 'completed'].indexOf(status) >= 0) },
        { label: 'Evidence attached', date: '', done: Number(assignment.proof_count || 0) > 0 },
        { label: 'Review completed', date: '', done: status === 'approved' || status === 'completed' }
      ];
    }

    function fieldWorkActivityHtml(assignment, route) {
      var records = Array.isArray((route || {}).timeline) ? route.timeline : [];
      if (!records.length && Array.isArray(assignment.events)) records = assignment.events;
      var html = records.slice(0, 6).map(function (e) {
        var title = e.title || e.event_type || e.action || 'Activity';
        var date = e.at || e.occurred_at || e.created_at || e.logged_at || '';
        return '<div class="foaw-activity-item"><span class="foaw-dot"></span><div><strong>' + escapeHtml(fieldWorkLabel(title)) + '</strong><small>' + escapeHtml(date || 'Time not recorded') + '</small></div></div>';
      }).join('');
      return html || '<p class="foaw-empty">No recorded work events are available yet.</p>';
    }

    function fieldWorkPanel(title, icon, inner, aside) {
      return '<section class="foaw-icl-card' + (aside ? ' foaw-card-aside' : '') + '"><header class="foaw-icl-card-head"><span class="foaw-icl-card-icon"><i data-lucide="' + icon + '"></i></span><h3>' + escapeHtml(title) + '</h3></header><div class="foaw-icl-card-body">' + inner + '</div></section>';
    }

    function fieldWorkActionHtml(assignment) {
      var assignmentId = parseInt(assignment.id || 0, 10);
      var status = String(assignment.status || 'assigned');
      var currentUserId = parseInt((config.context && config.context.hrms_user_id) || 0, 10);
      var isOwner = currentUserId > 0 && currentUserId === parseInt(assignment.employee_user_id || 0, 10);
      var actions = [];
      actions.push('<button type="button" class="fieldops-btn" data-fieldops-route="' + assignmentId + '"><i data-lucide="map"></i>View on Map</button>');
      if (assignment.destination_lat && assignment.destination_lng) {
        actions.push('<button type="button" class="fieldops-btn" data-fieldops-nav-lat="' + escapeHtml(assignment.destination_lat) + '" data-fieldops-nav-lng="' + escapeHtml(assignment.destination_lng) + '"><i data-lucide="navigation"></i>Navigate</button>');
      }
      if (isOwner && (status === 'assigned' || status === 'accepted')) {
        actions.push('<a class="fieldops-btn primary" href="#field-operations-my-work" data-route="field-operations-my-work"><i data-lucide="arrow-up-right"></i>Open My Field Work</a>');
      }
      if (isOwner && (status === 'tracking_active' || status === 'reached' || status === 'work_completed')) {
        actions.push('<a class="fieldops-btn primary" href="#field-operations-my-work" data-route="field-operations-my-work"><i data-lucide="arrow-up-right"></i>Continue My Visit</a>');
      }
      if (config.access && config.access.can_review && (status === 'submitted' || status === 'manager_review')) {
        actions.push('<button type="button" class="fieldops-btn primary" data-fieldops-review="' + assignmentId + '"><i data-lucide="clipboard-check"></i>Review</button>');
      }
      return actions.join('');
    }

    function fieldWorkSource(assignment) {
      var creator = parseInt(assignment.created_by_user_id || 0, 10);
      var employee = parseInt(assignment.employee_user_id || 0, 10);
      if (creator > 0 && employee > 0 && creator === employee) return 'Employee Created';
      if (creator > 0) return 'Manager Assigned';
      return '';
    }

    function fieldWorkOverviewHtml(assignment) {
      var stages = fieldWorkMilestones(assignment);
      var completed = stages.filter(function (s) { return s.done; }).length;
      var progress = Math.round(completed / stages.length * 100);
      var destination = assignment.site_name || assignment.client_name || assignment.destination_address || 'Not set';
      var status = fieldWorkLabel(assignment.status || 'assigned');
      var steps = stages.map(function (stage, index) {
        return '<div class="foaw-milestone' + (stage.done ? ' is-done' : '') + '"><span class="foaw-step-icon">' + (stage.done ? '<i data-lucide="check"></i>' : (index + 1)) + '</span><strong>' + escapeHtml(stage.label) + '</strong>' + (stage.date ? '<small>' + escapeHtml(String(stage.date)) + '</small>' : '') + '</div>';
      }).join('');
      var progressPanel = fieldWorkPanel('Assignment Progress', 'target',
        '<div class="foaw-progress-heading"><span>Recorded milestones</span><strong>' + completed + ' of ' + stages.length + '</strong></div>' +
        '<div class="foaw-progress-track" role="progressbar" aria-valuenow="' + completed + '" aria-valuemin="0" aria-valuemax="5"><span style="width:' + progress + '%"></span></div>' +
        '<div class="foaw-milestones">' + steps + '</div><p class="foaw-hint">These milestones reflect recorded events and proof, not an estimated percentage of work completed.</p>');
      var infoFields = [
        ['Work ID', assignment.assignment_no || assignment.id],
        ['Work type', assignment.work_type_name],
        ['Priority', assignment.priority || 'normal'],
        ['Status', status],
        ['Created', assignment.created_at],
        ['Source', fieldWorkSource(assignment) || 'Not recorded']
      ].map(function (item) {
        return '<div class="foaw-icl-field"><span>' + escapeHtml(item[0]) + '</span><strong>' + escapeHtml(textValue(item[1], 'Not provided')) + '</strong></div>';
      }).join('');
      var info = fieldWorkPanel('Assignment Details', 'clipboard-list', '<div class="foaw-icl-fields">' + infoFields + '</div>');
      var schedule = fieldWorkPanel('Schedule & Destination', 'calendar-days',
        '<div class="foaw-icl-fields">' +
        '<div class="foaw-icl-field"><span>Scheduled</span><strong>' + escapeHtml(textValue(assignment.assignment_date, 'Not scheduled')) + '</strong></div>' +
        '<div class="foaw-icl-field"><span>Planned start</span><strong>' + escapeHtml(textValue(assignment.expected_start_at, 'Not set')) + '</strong></div>' +
        '<div class="foaw-icl-field"><span>Planned end</span><strong>' + escapeHtml(textValue(assignment.expected_end_at, 'Not set')) + '</strong></div>' +
        '<div class="foaw-icl-field"><span>Destination</span><strong>' + escapeHtml(destination) + '</strong></div></div>' +
        '<button type="button" class="foaw-icl-btn foaw-inline-action" data-fo-work-detail-tab="location"><i data-lucide="map-pin"></i>View Location</button>');
      var proofCount = Number(assignment.proof_count || 0);
      var proof = fieldWorkPanel('Proof Readiness', 'images',
        '<div class="foaw-big-detail">' + proofCount + '<small>file' + (proofCount === 1 ? '' : 's') + ' recorded</small></div>' +
        '<p class="foaw-hint">' + (proofCount ? 'Open the evidence records and field notes to review what was submitted.' : 'No proof has been uploaded for this assignment.') + '</p>' +
        '<button type="button" class="foaw-icl-btn foaw-inline-action" data-fo-work-detail-tab="proof"><i data-lucide="files"></i>Open Proof & Notes</button>', true);
      var employee = fieldWorkPanel('Employee Status', 'user-round',
        '<div class="foaw-icl-fields">' +
        '<div class="foaw-icl-field"><span>Assigned employee</span><strong>' + escapeHtml(textValue(assignment.employee_name, 'Unassigned')) + '</strong></div>' +
        '<div class="foaw-icl-field"><span>Field status</span><strong>' + escapeHtml(fieldWorkLabel((assignment.tracking || {}).live_status || assignment.status, 'Unavailable')) + '</strong></div>' +
        '<div class="foaw-icl-field"><span>Last position</span><strong>' + escapeHtml(textValue((assignment.tracking || {}).last_seen_at, 'No recent location supplied')) + '</strong></div></div>', true);
      return '<div class="foaw-overview-grid"><div class="foaw-main-column">' + progressPanel +
        '<div class="foaw-info-grid">' + info + schedule + '</div>' +
        fieldWorkPanel('Work Instructions', 'notebook-pen', '<p class="foaw-prose">' + escapeHtml(textValue(assignment.instructions || assignment.description, 'No work instructions provided.')) + '</p>') +
        '</div><aside class="foaw-aside-column">' + employee + proof +
        fieldWorkPanel('Recent Activity', 'activity', '<div class="foaw-activity-list">' + fieldWorkActivityHtml(assignment, selectedFieldWorkRoute) + '</div>', true) + '</aside></div>';
    }

    function fieldWorkScheduleHtml(assignment) {
      var tracking = assignment.tracking || {};
      var facts = [
        fieldWorkFact('Scheduled date', assignment.assignment_date),
        fieldWorkFact('Planned start', assignment.expected_start_at),
        fieldWorkFact('Planned end', assignment.expected_end_at),
        fieldWorkFact('Actual start', assignment.tracking_started_at || tracking.started_at),
        fieldWorkFact('Actual end', assignment.tracking_stopped_at || tracking.stopped_at)
      ];
      if (assignment.expected_start_at && assignment.expected_end_at) facts.splice(3, 0, fieldWorkFact('Expected duration', 'Scheduled window available'));
      return '<div class="fo-work-detail-section"><div class="fo-work-facts">' + facts.join('') + '</div>' + renderAssignmentDayRecords(assignment) + '</div>';
    }

    function fieldWorkParseTime(value) {
      var raw = String(value || '').trim();
      if (!raw) return null;
      var parsed = new Date(raw.indexOf('T') >= 0 ? raw : raw.replace(' ', 'T'));
      return isNaN(parsed.getTime()) ? null : parsed;
    }

    function fieldWorkPointTime(point) {
      return fieldWorkParseTime(point && (point.time || point.captured_at_device || point.received_at_server));
    }

    function fieldWorkGapLabel(fromPoint, toPoint) {
      var from = fieldWorkPointTime(fromPoint);
      var to = fieldWorkPointTime(toPoint);
      if (!from || !to) return 'Time not recorded';
      var seconds = Math.max(0, Math.round((to.getTime() - from.getTime()) / 1000));
      if (seconds < 60) return 'Under 1 min';
      return formatDuration(seconds);
    }

    function fieldWorkHaversine(a, b) {
      if (!a || !b) return 0;
      var lat1 = a[0] * Math.PI / 180;
      var lat2 = b[0] * Math.PI / 180;
      var dLat = lat2 - lat1;
      var dLng = (b[1] - a[1]) * Math.PI / 180;
      var h = Math.sin(dLat / 2) * Math.sin(dLat / 2) + Math.cos(lat1) * Math.cos(lat2) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
      return 6371000 * 2 * Math.atan2(Math.sqrt(h), Math.sqrt(1 - h));
    }

    function fieldWorkGpsPoints(route) {
      var actual = route && route.actual_route;
      var points = actual && Array.isArray(actual.points) ? actual.points : [];
      return points.filter(function (point) { return !!normalizeRoutePoint(point); });
    }

    function fieldWorkTravelStops(points) {
      if (!points.length) return [];
      if (points.length <= 60) {
        return points.map(function (point, index) { return { point: point, index: index }; });
      }
      var kept = [0];
      var last = 0;
      var i;
      for (i = 1; i < points.length - 1; i++) {
        var gapMin = 0;
        var from = fieldWorkPointTime(points[last]);
        var curr = fieldWorkPointTime(points[i]);
        if (from && curr) gapMin = (curr.getTime() - from.getTime()) / 60000;
        var dist = fieldWorkHaversine(normalizeRoutePoint(points[last]), normalizeRoutePoint(points[i]));
        if (gapMin >= 3 || dist >= 400) {
          kept.push(i);
          last = i;
        }
      }
      if (kept[kept.length - 1] !== points.length - 1) kept.push(points.length - 1);
      if (kept.length > 40) {
        var thinned = [kept[0]];
        var step = Math.ceil((kept.length - 2) / 38);
        for (i = 1; i < kept.length - 1; i += step) thinned.push(kept[i]);
        thinned.push(kept[kept.length - 1]);
        kept = thinned;
      }
      return kept.map(function (index) { return { point: points[index], index: index }; });
    }

    function fieldWorkAlongMeters(points, index) {
      if (points[index] && points[index].route_cumulative_meters != null) return Number(points[index].route_cumulative_meters);
      var total = 0;
      for (var i = 1; i <= index && i < points.length; i++) {
        if (points[i].route_break_before) continue;
        total += fieldWorkHaversine(normalizeRoutePoint(points[i - 1]), normalizeRoutePoint(points[i]));
      }
      return total;
    }

    function fieldWorkPointCopy(points, index, previousIndex) {
      var point = points[index];
      if (!point) return '';
      var clock = formatRouteInspectorTime(point.time || point.captured_at_device || point.received_at_server || '');
      if (index <= 0) return clock + ' · Start of the traveled route';
      var prev = previousIndex == null ? index - 1 : previousIndex;
      var gap = fieldWorkGapLabel(points[prev], point);
      var sinceStart = fieldWorkGapLabel(points[0], point);
      var step = Math.max(0, fieldWorkAlongMeters(points,index)-fieldWorkAlongMeters(points,prev));
      var relation = prev === index - 1 ? 'from the previous point' : 'from the previous stop';
      var accuracy = point.accuracy_meters != null ? (' · ±' + Math.round(Number(point.accuracy_meters)) + ' m') : '';
      var validation = point.validation_status ? (' · ' + String(point.validation_status)) : '';
      return clock + ' · ' + gap + ' ' + relation + ' · ' + sinceStart + ' from the start · ' + formatMeters(step) + ' this stretch · ' + formatMeters(fieldWorkAlongMeters(points, index)) + ' along the route' + accuracy + validation;
    }

    function fieldWorkStopTitle(stop, total) {
      if (stop.index === 0) return 'Start';
      if (stop.index === total - 1) return 'Latest point';
      return 'Point ' + (stop.index + 1);
    }

    function fieldWorkTravelLogHtml(points, stops) {
      if (!points.length) return '';
      var note = stops.length === points.length
        ? (points.length + ' recorded point' + (points.length === 1 ? '' : 's'))
        : (stops.length + ' stops from ' + points.length + ' GPS points');
      var hint = stops.length === points.length ? '' : '<p class="fo-route-note">Quiet stretches stay on the line. This list keeps the start, the latest point, and places where the visit paused for 3 minutes or moved about 400 m. Hover the line for every GPS point.</p>';
      var rows = stops.map(function (stop, order) {
        var previous = order > 0 ? stops[order - 1].index : 0;
        var title = fieldWorkStopTitle(stop, points.length);
        var kind = stop.index === 0 ? ' is-start' : (stop.index === points.length - 1 ? ' is-end' : '');
        var clock = formatRouteInspectorTime(stop.point.time || stop.point.captured_at_device || stop.point.received_at_server || '');
        var meta = stop.index === 0 ? 'Start of the route' : (fieldWorkGapLabel(points[previous], stop.point) + (previous === stop.index - 1 ? ' from the previous point' : ' from the previous stop'));
        var dist = stop.index === 0 ? '0 m along the route' : (formatMeters(Math.max(0,fieldWorkAlongMeters(points,stop.index)-fieldWorkAlongMeters(points,previous))) + ' recorded this stretch · ' + formatMeters(fieldWorkAlongMeters(points, stop.index)) + ' from the start');
        return '<button type="button" class="fo-route-stop' + kind + '" data-fo-route-stop="' + stop.index + '"><span class="fo-route-stop-index">' + (order + 1) + '</span><span><strong>' + escapeHtml(title) + '</strong><small>' + escapeHtml(clock) + '</small></span><span><strong>' + escapeHtml(meta) + '</strong><em>' + escapeHtml(dist) + '</em></span></button>';
      }).join('');
      return '<div class="fo-route-log"><div class="fo-route-log-head"><h4>Time along the route</h4><span>' + escapeHtml(note) + '</span></div>' + hint + '<div class="fo-route-log-list">' + rows + '</div></div>';
    }

    function fieldWorkShowRouteReadout(title, copy, index) {
      var inspector = root.querySelector('[data-fo-route-inspector]');
      if (!inspector) return;
      var heading = inspector.querySelector('strong');
      var detail = inspector.querySelector('span');
      if (heading) heading.textContent = title;
      if (detail) detail.textContent = copy;
      root.querySelectorAll('[data-fo-route-stop]').forEach(function (button) {
        button.classList.toggle('is-active', parseInt(button.getAttribute('data-fo-route-stop'), 10) === index);
      });
    }

    // Assignment-scoped tracking session inspector. No direct Tracking DB access and
    // no session is shown unless the existing authorized feed links it to this assignment.
    function stopAssignmentSessions() {
      if (assignmentSessionsTimer) window.clearInterval(assignmentSessionsTimer);
      assignmentSessionsTimer = null;
      if (assignmentSessionMapMarker && fieldWorkMap) {
        try { fieldWorkMap.removeLayer(assignmentSessionMapMarker); } catch (e) {}
      }
      assignmentSessionMapMarker = null;
    }

    function assignmentSessionMatches(session, assignmentId) {
      if (!session || String(session.reference_type || '') !== 'hrms_field_assignment') return false;
      var refId = session.reference_id || (session.hrms_assignment && session.hrms_assignment.id) || '';
      return String(refId) === String(assignmentId);
    }

    function assignmentSessionGps(session) {
      if (!session) return null;
      var lat = Number(session.last_lat), lng = Number(session.last_lng);
      return isFinite(lat) && isFinite(lng) && Math.abs(lat) <= 90 && Math.abs(lng) <= 180 && (lat !== 0 || lng !== 0) ? [lat,lng] : null;
    }

    function assignmentSessionHtml(session, index) {
      var state = String(session.live_status || session.status || 'unknown').toLowerCase();
      var fieldStage = String(session.field_lifecycle_stage || '').trim();
      var eventState = liveSessionIsAlert(session);
      var coords = assignmentSessionGps(session);
      var lastSeen = textValue(session.last_seen_at, 'Not reported');
      var sessionId = String(session.id || '');
      var selected = selectedAssignmentSessionId === sessionId;
      var details = selected ? '<div class="foaw-session-detail">' +
        '<div><span>Started</span><strong>' + escapeHtml(textValue(session.started_at, 'Not reported')) + '</strong></div>' +
        '<div><span>Latest update</span><strong>' + escapeHtml(lastSeen) + '</strong></div>' +
        '<div><span>Last GPS</span><strong>' + escapeHtml(coords ? (coords[0].toFixed(5) + ', ' + coords[1].toFixed(5)) : 'Unavailable') + '</strong></div>' +
        (coords ? '<button type="button" class="fieldops-btn" data-fo-assignment-session-focus="' + escapeHtml(sessionId) + '"><i data-lucide="locate-fixed"></i>Show last recorded position</button>' : '') +
        '</div>' : '';
      return '<article class="foaw-session-item' + (eventState ? ' has-alert' : '') + '">' +
        '<button type="button" class="foaw-session-pick" data-fo-assignment-session-pick="' + escapeHtml(sessionId) + '" aria-expanded="' + (selected ? 'true' : 'false') + '">' +
        '<span class="foaw-session-icon"><i data-lucide="' + (eventState ? 'triangle-alert' : 'radio-tower') + '"></i></span>' +
        '<span class="foaw-session-copy"><strong>Session ' + escapeHtml(sessionId ? ('#' + sessionId) : (index + 1)) + ' · ' + escapeHtml(fieldWorkLabel(state)) + '</strong>' +
        (fieldStage ? '<small>Work stage: ' + escapeHtml(fieldWorkLabel(fieldStage)) + '</small>' : '') +
        '<small>Last reported: ' + escapeHtml(liveTimeLabel(session.last_seen_at || session.started_at || '')) + '</small>' +
        (eventState ? '<small class="foaw-session-warning">' + escapeHtml(liveSessionAlertLabel(session)) + '</small>' : '') +
        '</span><i data-lucide="' + (selected ? 'chevron-up' : 'chevron-down') + '"></i></button>' + details + '</article>';
    }

    function renderAssignmentSessions() {
      var body = root.querySelector('[data-fo-assignment-session-body]');
      if (!body) return;
      if (assignmentSessionsFetching && !assignmentSessionsLoaded) {
        body.innerHTML = '<p class="foaw-hint">Loading authorized tracking sessions…</p>';
      } else if (assignmentSessionsError && !assignmentSessions.length) {
        body.innerHTML = '<p class="foaw-session-warning">' + escapeHtml(assignmentSessionsError) + '</p>';
      } else if (!assignmentSessionsLoaded) {
        body.innerHTML = '<p class="foaw-hint">Tracking sessions have not been loaded.</p>';
      } else if (!assignmentSessions.length) {
        body.innerHTML = '<p class="foaw-hint">No current tracking sessions are reported for this assignment. Check the recorded GPS history on the map above.</p>';
      } else {
        body.innerHTML = (assignmentSessionsError ? '<p class="foaw-session-warning">Refresh failed: ' + escapeHtml(assignmentSessionsError) + '. Showing last received sessions.</p>' : '') +
          '<p class="foaw-session-count">' + assignmentSessions.length + ' linked session' + (assignmentSessions.length === 1 ? '' : 's') + ' in the authorized feed</p>' +
          assignmentSessions.map(assignmentSessionHtml).join('');
      }
      if (window.lucide && typeof window.lucide.createIcons === 'function') {
        try { window.lucide.createIcons({ nodes: [body] }); } catch (e) {}
      }
    }

    function refreshAssignmentSessions() {
      if (assignmentSessionsFetching || !selectedFieldWork || selectedFieldWorkTab !== 'location') return;
      var assignmentId = parseInt(selectedFieldWork.id || 0, 10);
      if (!assignmentId) return;
      if (!endpoints.trackingLive) {
        assignmentSessionsError = 'Tracking session feed is not configured.';
        assignmentSessionsLoaded = true;
        renderAssignmentSessions();
        return;
      }
      assignmentSessionsFetching = true;
      renderAssignmentSessions();
      var params = new URLSearchParams({ source_module: 'hrms', reference_type: 'hrms_field_assignment', reference_id: String(assignmentId) });
      var separator = endpoints.trackingLive.indexOf('?') === -1 ? '?' : '&';
      hrmsTrackingGrant({ reference_type: 'hrms_field_assignment', reference_id: String(assignmentId) }).then(function (token) {
      params.set('authorization_token', token);
      return fetch(endpoints.trackingLive + separator + params.toString(), {
        credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
      }).then(function (response) {
        return response.json().then(function (result) {
          if (!response.ok || !result || !result.success) throw new Error((result && result.message) || 'Session feed unavailable.');
          return result;
        });
      }).then(function (result) {
        if (!root.isConnected || selectedFieldWorkId !== assignmentId || selectedFieldWorkTab !== 'location') return;
        var sessions = result && result.data && Array.isArray(result.data.sessions) ? result.data.sessions : [];
        // Never show a different assignment's sessions, even if the feed ignores reference_id.
        assignmentSessions = sessions.filter(function (session) { return assignmentSessionMatches(session, assignmentId); });
        assignmentSessions.sort(function (a,b) {
          return String(b.last_seen_at || b.started_at || '').localeCompare(String(a.last_seen_at || a.started_at || ''));
        });
        assignmentSessionsLoaded = true;
        assignmentSessionsError = '';
        renderAssignmentSessions();
      }).catch(function (error) {
        if (!root.isConnected || selectedFieldWorkId !== assignmentId || selectedFieldWorkTab !== 'location') return;
        assignmentSessionsError = (error && error.message) || 'Unable to load tracking sessions.';
        assignmentSessionsLoaded = true;
        renderAssignmentSessions();
      }).then(function () { assignmentSessionsFetching = false; });
      }).catch(function (error) {
        assignmentSessionsError = (error && error.message) || 'Unable to load tracking sessions.';
        assignmentSessionsLoaded = true;
        assignmentSessionsFetching = false;
        renderAssignmentSessions();
      });
    }

    function beginAssignmentSessions(assignmentId) {
      if (!assignmentId || selectedFieldWorkTab !== 'location') return;
      if (assignmentSessionsOwner !== assignmentId) {
        assignmentSessionsOwner = assignmentId;
        assignmentSessions = [];
        assignmentSessionsLoaded = false;
        assignmentSessionsError = '';
        selectedAssignmentSessionId = '';
      }
      renderAssignmentSessions();
      if (!assignmentSessionsLoaded) refreshAssignmentSessions();
      if (!assignmentSessionsTimer) {
        assignmentSessionsTimer = window.setInterval(function () {
          if (!root.isConnected || selectedFieldWorkTab !== 'location' || !selectedFieldWork) {
            stopAssignmentSessions();
            return;
          }
          if (!(window.EFactorWebViewLifecycle ? window.EFactorWebViewLifecycle.isHidden() : document.hidden)) refreshAssignmentSessions();
        }, 20000);
      }
    }

    function focusAssignmentSession(sessionId) {
      var session = assignmentSessions.filter(function (item) { return String(item.id || '') === String(sessionId); })[0];
      var coords = assignmentSessionGps(session);
      if (!session || !coords || !fieldWorkMap || !window.L) return;
      if (assignmentSessionMapMarker) {
        try { fieldWorkMap.removeLayer(assignmentSessionMapMarker); } catch (e) {}
      }
      var lastLabel = liveSessionIsAlert(session) ? 'Last reported position (tracking alert)' : 'Last reported position';
      // Leaflet map paths require a resolved theme color rather than a CSS var expression.
      var accent = window.getComputedStyle(root).getPropertyValue('--aw-accent').trim() ||
        window.getComputedStyle(root).getPropertyValue('--ems-primary').trim();
      assignmentSessionMapMarker = window.L.circleMarker(coords, {
        radius: 9, color: accent || undefined, weight: 3, fillOpacity: .72
      });
      assignmentSessionMapMarker.addTo(fieldWorkMap).bindPopup(escapeHtml(lastLabel + ' · session #' + sessionId));
      try { fieldWorkMap.panTo(coords); assignmentSessionMapMarker.openPopup(); } catch (e) {}
    }

    // Location workspace: one map, a factual trip ledger, field visit check-in states,
    // and the movement record. All values are read from the existing authorized V1 data.
    function fieldWorkLocationHtml(assignment, route) {
      var destination = textValue(assignment.site_name || assignment.client_name, 'Destination not named');
      var address = textValue(assignment.destination_address, 'Address not recorded');
      var tracking = assignment.tracking || {};
      var lifecycle = assignment.lifecycle || {};
      var summary = (route && route.summary) || {};
      var points = fieldWorkGpsPoints(route);
      var stops = fieldWorkTravelStops(points);
      var status = String(assignment.status || '').toLowerCase();
      var complete = status === 'completed' || status === 'approved';
      var routeError = route && route._fo_route_unavailable === true;
      var loading = !route && !!endpoints.routeSummary;
      var pointCount = points.length;
      var lastPoint = pointCount ? points[pointCount - 1] : null;
      var lastSeen = (lastPoint && (lastPoint.time || lastPoint.captured_at_device || lastPoint.received_at_server)) || tracking.last_seen_at || '';
      var routeDistance = summary.distance_meters != null && Number(summary.distance_meters) > 0 ? Number(summary.distance_meters) : 0;
      var gpsDistance = pointCount > 1 ? fieldWorkAlongMeters(points, pointCount - 1) : 0;
      var distance = summary.distance_meters != null ? formatMeters(routeDistance) : (gpsDistance > 0 ? formatKm(gpsDistance) : 'Not recorded');
      var duration = pointCount > 1 ? fieldWorkGapLabel(points[0], points[pointCount - 1]) : 'Not recorded';
      var sourcePoint = (route && route.source) || {};
      var sourceLat = asRouteNumber(sourcePoint.lat != null ? sourcePoint.lat : sourcePoint.latitude);
      var sourceLng = asRouteNumber(sourcePoint.lng != null ? sourcePoint.lng : sourcePoint.longitude);
      var tripSource = 'Not recorded';
      if (sourceLat !== null && sourceLng !== null) {
        tripSource = textValue(sourcePoint.label || sourcePoint.name || sourcePoint.address || assignment.source_name, 'Recorded start') +
          ' · ' + sourceLat.toFixed(5) + ', ' + sourceLng.toFixed(5) +
          (sourcePoint.time ? (' · ' + String(sourcePoint.time)) : '');
      } else {
        tripSource = textValue(sourcePoint.label || sourcePoint.name || sourcePoint.address || assignment.source_name, 'Not recorded');
      }
      var checkIn = lifecycle.checked_in_at || assignment.field_checked_in_at || '';
      var checkOut = lifecycle.checked_out_at || assignment.field_checked_out_at || '';
      var travelStart = lifecycle.travel_started_at || assignment.tracking_started_at || tracking.started_at || '';
      var plannedIsRoad = String(summary.planned_route_type || ((route && route.planned_route) || {}).type || '') === 'road_route';
      var plannedDistance = plannedIsRoad ? Number(summary.planned_route_distance_meters || 0) : 0;
      var plannedDuration = plannedIsRoad ? Number(summary.planned_route_duration_seconds || 0) : 0;
      var firstGps = summary.first_gps_at || (points[0] && (points[0].time || points[0].captured_at_device)) || '';
      var lastGps = summary.last_gps_at || lastSeen || '';
      var gapWarn = !!summary.gps_gap_warning || Number(summary.max_gps_gap_minutes || 0) >= 10;
      var quality = ((route||{}).actual_route||{}).quality||{};
      var excludedCount = Array.isArray(quality.excluded)?quality.excluded.length:0;
      var sparseWarn = !!summary.gps_sparse || (pointCount > 0 && pointCount < 5);
      var mapMode = complete ? 'Completed assignment · recorded travel' : (pointCount > 1 ? 'Recorded movement to destination' : 'Destination & location');
      var mapNote = loading ? 'Loading recorded movement…' :
        routeError ? 'Travel data could not be retrieved. The destination is shown if available.' :
        pointCount > 1 ? (pointCount + ' accepted GPS positions · raw trace is not a predicted driving route') :
        pointCount === 1 ? 'One recorded GPS position · a traveled route is not available yet' :
        'No recorded GPS track for this assignment';
      if (sparseWarn) mapNote += ' · Recorded route is approximate because GPS updates were limited.';
      if (gapWarn) mapNote += ' · Unverified gaps excluded from recorded distance.';
      if (excludedCount) mapNote += ' · '+excludedCount+' observations excluded; review required.';
      var inspector = pointCount ? 'Select a recorded point or a route stop to inspect its timestamp, accuracy, and distance.' :
        'Recorded route details appear here after authorized GPS activity is available.';

      function tripRow(label, value) {
        return '<div class="foaw-trip-row"><span>' + escapeHtml(label) + '</span><strong>' + escapeHtml(textValue(value, 'Not recorded')) + '</strong></div>';
      }
      function checkRow(label, value, done) {
        return '<div class="foaw-check-row' + (done ? ' is-done' : '') + '"><span class="foaw-check-symbol"><i data-lucide="' + (done ? 'check' : 'circle') + '"></i></span><span><strong>' + escapeHtml(label) + '</strong><small>' + escapeHtml(value ? String(value) : 'Not recorded') + '</small></span></div>';
      }
      function metric(label, value, icon) {
        return '<div class="foaw-movement-metric"><i data-lucide="' + icon + '"></i><span><small>' + escapeHtml(label) + '</small><strong>' + escapeHtml(String(value)) + '</strong></span></div>';
      }
      var mapStatus = gapWarn ? 'GPS gaps detected' : (sparseWarn ? 'Limited GPS' : (pointCount ? 'GPS recorded' : 'No route yet'));
      var mapStage = '<div class="foaw-location-map-stage">' +
        '<div id="fieldopsFieldWorkLocationMap" class="fo-work-location-map foaw-map" data-fo-work-location-map></div>' +
        '</div>';
      var routeHistory = '<details class="foaw-route-history"><summary><i data-lucide="list-ordered"></i> GPS route checkpoints' +
        '<span>' + pointCount + ' recorded</span></summary>' + fieldWorkTravelLogHtml(points, stops) +
        (pointCount ? '' : '<p class="foaw-hint">No recorded checkpoints available.</p>') + '</details>';
      var mapControls = '<div class="foaw-map-controls" data-fo-map-controls>' +
        '<button type="button" class="foaw-icl-btn" data-fo-map-refresh><i data-lucide="refresh-cw"></i> Refresh map</button>' +
        '<button type="button" class="foaw-icl-btn" data-fo-map-fit-journey><i data-lucide="scan"></i> Fit Journey</button>' +
        '<button type="button" class="foaw-icl-btn" data-fo-map-show-destination><i data-lucide="flag"></i> Destination</button>' +
        '<button type="button" class="foaw-icl-btn" data-fo-map-show-latest><i data-lucide="locate-fixed"></i> Latest</button>' +
        '<div class="foaw-map-layer-toggles" role="group" aria-label="Route layers">' +
        '<button type="button" class="foaw-icl-chip slate" data-fo-map-layer="planned">Recommended</button>' +
        '<button type="button" class="foaw-icl-chip slate" data-fo-map-layer="actual">Recorded</button>' +
        '<button type="button" class="foaw-icl-chip good" data-fo-map-layer="both">Both</button>' +
        '</div></div>';
      var mapHtml = '<section class="foaw-location-map-card">' +
        '<header class="foaw-location-map-head"><div><h3>' + escapeHtml(complete ? 'Travel History' : 'Destination map') +
        '</h3><p>' + escapeHtml(mapMode) + '</p></div><span class="foaw-icl-chip ' + (gapWarn || sparseWarn ? 'amber' : (pointCount ? 'good' : 'slate')) + '"><i data-lucide="circle"></i> ' +
        escapeHtml(mapStatus) + '</span></header>' + mapStage + mapControls +
        '<p class="foaw-map-disclaimer"><i data-lucide="info"></i>' + escapeHtml(mapNote) + '</p>' +
        '<div class="fo-route-inspector foaw-location-inspector" data-fo-route-inspector><strong>' +
        escapeHtml(pointCount ? 'Latest recorded point' : 'Destination') + '</strong><span>' +
        escapeHtml(inspector) + '</span></div>' + routeHistory + '</section>';
      var tripHtml = '<section class="foaw-icl-card foaw-location-sidecard"><header class="foaw-icl-card-head"><span class="foaw-icl-card-icon"><i data-lucide="route"></i></span><h3>Trip Details</h3></header>' +
        '<div class="foaw-icl-card-body"><div class="foaw-trip-rows">' +
        tripRow('Assigned employee', assignment.employee_name || 'Unassigned') +
        tripRow('Destination', destination) + tripRow('Site address', address) +
        tripRow('Starting point', tripSource) +
        tripRow('First GPS timestamp', firstGps || 'Not recorded') +
        tripRow('Latest reported GPS', lastGps ? String(lastGps) : 'No position recorded') +
        tripRow('Recommended distance', plannedDistance > 0 ? formatKm(plannedDistance) : 'Unavailable') +
        tripRow('Recommended ETA', plannedDuration > 0 ? formatDurationSeconds(plannedDuration) : 'Unavailable') +
        tripRow('Recorded path', pointCount > 1 ? 'Available' : 'Not available') +
        tripRow('GPS accuracy note', sparseWarn ? 'Approximate — limited samples' : (gapWarn ? 'Gaps detected' : 'Accepted points only')) +
        '</div><p class="foaw-sidecard-footnote">Only authorized stored location data is displayed. Road-matched lines do not prove every displayed road was travelled.</p></div></section>';
      var checkHtml = '<section class="foaw-icl-card foaw-location-sidecard"><header class="foaw-icl-card-head"><span class="foaw-icl-card-icon"><i data-lucide="map-pin-check"></i></span><h3>Visit Check-in</h3></header>' +
        '<div class="foaw-icl-card-body"><div class="foaw-check-list">' +
        checkRow('Travel started', travelStart, !!travelStart) +
        checkRow('Checked in at destination', checkIn, !!checkIn) +
        checkRow('Checked out', checkOut, !!checkOut) +
        '</div><p class="foaw-sidecard-footnote">Field-visit check-in is distinct from HRMS daily attendance.</p></div></section>';
      var movement = '<section class="foaw-icl-card foaw-movement-summary"><header class="foaw-icl-card-head"><span class="foaw-icl-card-icon"><i data-lucide="activity"></i></span><h3>Movement Summary</h3></header>' +
        '<div class="foaw-icl-card-body"><p class="foaw-hint" style="margin:0 0 10px">Captured GPS evidence for this assignment</p><div class="foaw-movement-metrics">' +
        metric('Recorded distance', distance, 'route') +
        metric('GPS time span', duration, 'clock-3') +
        metric('Accepted GPS points', pointCount, 'map-pin') +
        metric('Latest recorded update', lastSeen || 'Unavailable', 'radio-tower') +
        '</div></div></section>';
      return '<div class="foaw-location-layout"><div class="foaw-location-main">' + mapHtml +
        '</div><aside class="foaw-location-side">' + tripHtml + checkHtml + '</aside>' + movement + '</div>';
    }

    function fieldWorkTrackingHtml(assignment, route) {
      var tracking = assignment.tracking || {};
      var summary = (route && route.summary) || {};
      var session = (route && route.session) || {};
      var actual = (route && (route.actual_route_matched || route.actual_route)) || {};
      var timeline = Array.isArray(route && route.timeline) ? route.timeline : [];
      var gpsSnapshot = Number(tracking.id||0)===Number(assignment.tracking_session_id||0)&&tracking.id ? tracking : (Number(session.id||0)===Number(assignment.tracking_session_id||0)?session:{});
      var gpsConfirmed = gpsSnapshot.gps_confirmed === true && String(gpsSnapshot.status||'')==='active';
      var diagnostic = gpsSnapshot.diagnostic_label ||
        (gpsConfirmed ? 'GPS received and synchronized' :
          (assignment.tracking_session_id ? 'Server session active — GPS not confirmed' : 'Tracking not linked'));
      var facts = [
        fieldWorkFact('GPS diagnostic', diagnostic),
        fieldWorkFact('GPS confirmed', gpsConfirmed ? 'Yes — recent valid location' : 'No — do not treat as live GPS'),
        fieldWorkFact('Tracking state', fieldWorkLabel(tracking.live_status || session.live_status || session.status, assignment.tracking_session_id ? 'linked' : 'not linked')),
        fieldWorkFact('Travel / work started', assignment.tracking_started_at || session.started_at),
        fieldWorkFact('Last GPS received', gpsSnapshot.last_point_received_at || 'No stored observation'),
        fieldWorkFact('Last provider', tracking.last_provider || session.last_provider || 'Not recorded'),
        fieldWorkFact('Location age (sec)', String(
          tracking.location_age_seconds != null ? tracking.location_age_seconds :
          (session.location_age_seconds != null ? session.location_age_seconds : '—')
        )),
        fieldWorkFact('Heartbeat age (sec)', String(
          tracking.heartbeat_age_seconds != null ? tracking.heartbeat_age_seconds :
          (session.heartbeat_age_seconds != null ? session.heartbeat_age_seconds : '—')
        )),
        fieldWorkFact('Tracked distance', actual.distance_meters ? formatKm(actual.distance_meters) : ''),
        fieldWorkFact('Route availability', route ? (actual.point_count ? 'Route available' : 'No route points') : 'Loading route evidence')
      ];
      var timelineHtml = timeline.length ? timeline.slice(0, 8).map(function (event) {
        return '<div class="fo-work-timeline-item"><i data-lucide="activity"></i><div><strong>' + escapeHtml(textValue(event.title, 'Tracking event')) + '</strong><span>' + escapeHtml(textValue(event.at, '')) + '</span></div></div>';
      }).join('') : '<div class="fo-work-copy-block"><h4>Tracking events</h4><p>' + (route ? 'No tracking events are available.' : 'Loading tracking events&hellip;') + '</p></div>';
      return '<div class="fo-work-detail-section"><div class="fo-work-facts">' + facts.join('') + '</div><div class="fo-work-timeline">' + timelineHtml + '</div></div>';
    }

    function fieldWorkProofGalleryHtml(assignment, route) {
      var proofs = Array.isArray(route && route.proofs) ? route.proofs : [];
      if (!route) return '<p class="foaw-empty">Loading authorized evidence records…</p>';
      if (!proofs.length) {
        var count = Number((route.summary && route.summary.proof_count) || assignment.proof_count || 0);
        return '<p class="foaw-empty">' + (count > 0 ? 'Proof is linked but the file list is unavailable.' : 'No evidence has been attached yet.') + '</p>';
      }
      return '<div class="foaw-proof-gallery">' + proofs.map(function (proof, index) {
        var title = proof.file_original_name || proof.original_name || proof.file_name || proof.proof_type || ('Evidence ' + (index + 1));
        var date = proof.uploaded_at_server || proof.created_at || '';
        var mime = proof.file_mime || '';
        var size = formatBytes(proof.file_size || 0);
        var previewUrl = proof.preview_url || '';
        var downloadUrl = proof.download_url || previewUrl;
        var isImage = !!proof.is_image || String(mime).indexOf('image/') === 0;
        var isPdf = !!proof.is_pdf || mime === 'application/pdf';
        var thumb = isImage && previewUrl
          ? '<img class="foaw-proof-thumb" src="' + escapeHtml(previewUrl) + '" alt="" loading="lazy" onerror="this.style.display=\'none\';if(this.nextElementSibling)this.nextElementSibling.hidden=false"><span class="foaw-proof-icon" hidden><i data-lucide="' + (isPdf ? 'file-text' : 'file-warning') + '"></i></span>'
          : '<span class="foaw-proof-icon"><i data-lucide="' + (isPdf ? 'file-text' : 'file') + '"></i></span>';
        var actions = '';
        if (previewUrl) actions += '<button type="button" class="foaw-icl-btn" data-fo-proof-preview="' + index + '"><i data-lucide="eye"></i> Preview</button>';
        if (downloadUrl) actions += '<a class="foaw-icl-btn" href="' + escapeHtml(downloadUrl + (downloadUrl.indexOf('?') >= 0 ? '&' : '?') + 'inline=0') + '" target="_blank" rel="noopener"><i data-lucide="download"></i> Download</a>';
        return '<article class="foaw-proof-card" data-fo-proof-card="' + index + '">' + thumb +
          '<div class="foaw-proof-meta"><strong>' + escapeHtml(title) + '</strong><small>' +
          escapeHtml([mime || 'file', size, date, proof.verification_status || 'uploaded'].filter(Boolean).join(' · ')) +
          '</small><div class="foaw-proof-actions">' + actions + '</div></div></article>';
      }).join('') + '</div>';
    }

    function fieldWorkProofHtml(assignment, route) {
      var proofs = Array.isArray(route && route.proofs) ? route.proofs : [];
      var proofCount = route && route.summary && route.summary.proof_count != null ? Number(route.summary.proof_count) : Number(assignment.proof_count || 0);
      var statement = fieldWorkEmployeeStatementText(assignment);
      if (!statement && assignment.employee_notes) statement = String(assignment.employee_notes);
      var notesState = String(assignment.employee_notes_state || '');
      var showNotesToManager = notesState === 'submitted' || ['submitted', 'manager_review', 'approved', 'completed', 'rejected'].indexOf(String(assignment.status || '')) >= 0;
      var observations = showNotesToManager ? String(assignment.site_observations || '') : '';
      var issues = showNotesToManager ? String(assignment.issue_notes || '') : '';
      var followUp = showNotesToManager ? String(assignment.follow_up_notes || '') : '';
      var noteHtml = '<div class="foaw-notes-list">' +
        '<div><span>Work summary</span><p>' + escapeHtml(showNotesToManager ? (statement || 'No completion notes submitted yet.') : 'Draft notes are not visible until the employee submits the visit.') + '</p></div>' +
        (observations ? '<div><span>Site observations</span><p>' + escapeHtml(observations) + '</p></div>' : '') +
        (issues ? '<div><span>Issues encountered</span><p>' + escapeHtml(issues) + '</p></div>' : '') +
        (followUp ? '<div><span>Follow-up</span><p>' + escapeHtml(followUp) + '</p></div>' : '') +
        '</div>';
      var lifecycle = assignment.lifecycle || {};
      var readiness = '<div class="foaw-data-rows">' +
        '<div><span>Proof required</span><strong>' + (Number(assignment.proof_required || 0) === 1 ? 'Yes' : 'As defined by policy') + '</strong></div>' +
        '<div><span>Proof received</span><strong>' + proofCount + '</strong></div>' +
        '<div><span>GPS / check-in</span><strong>' + (lifecycle.checked_in_at ? 'Available' : 'Not recorded') + '</strong></div>' +
        '<div><span>Completion notes</span><strong>' + (showNotesToManager && statement ? 'Received' : 'Pending') + '</strong></div>' +
        '<div><span>Review state</span><strong>' + escapeHtml(fieldWorkLabel(assignment.work_evidence_status || assignment.status)) + '</strong></div>' +
        '</div>';
      return '<div class="foaw-evidence-grid"><div>' + fieldWorkPanel('Evidence & Photos', 'images',
        '<p class="foaw-hint">' + proofCount + ' proof file' + (proofCount === 1 ? '' : 's') + ' recorded</p>' + fieldWorkProofGalleryHtml(assignment, route)) + '</div><aside>' +
        fieldWorkPanel('Employee Work Statement', 'notebook-pen', noteHtml, true) +
        fieldWorkPanel('Evidence Readiness', 'clipboard-check', readiness, true) + '</aside></div>' +
        '<div class="foaw-proof-preview-host" data-fo-proof-preview-host hidden></div>';
    }

    function fieldWorkReviewWorkspaceHtml(assignment, route, notes) {
      var status = fieldWorkLabel(assignment.status || 'assigned');
      var canReview = fieldWorkCanReview(assignment);
      var proofCount = Number(((route || {}).summary || {}).proof_count != null ? route.summary.proof_count : (assignment.proof_count || 0));
      var notesText = fieldWorkEmployeeStatementText(assignment) || assignment.employee_notes || '';
      var lifecycle = assignment.lifecycle || {};
      var tracking = assignment.tracking || {};
      var summary = (route && route.summary) || {};
      var pointCount = Number(summary.point_count || 0);
      var submitted = ['submitted', 'manager_review', 'approved', 'completed', 'rejected'].indexOf(String(assignment.status || '')) >= 0;
      var checklist = [
        { label: 'Assignment status', value: status, ok: true },
        { label: 'Visit progress', value: fieldWorkLabel((lifecycle.work_started_at && 'working') || (lifecycle.checked_in_at && 'at_site') || (lifecycle.travel_started_at && 'travelling') || 'assigned'), ok: !!lifecycle.travel_started_at },
        { label: 'Tracking', value: fieldWorkLabel(tracking.live_status || (assignment.tracking_session_id ? 'linked' : 'not_linked')), ok: !!assignment.tracking_session_id },
        { label: 'Check-in', value: lifecycle.checked_in_at || 'Not recorded', ok: !!lifecycle.checked_in_at },
        { label: 'GPS evidence', value: pointCount ? (pointCount + ' accepted points') : 'None yet', ok: pointCount > 0 },
        { label: 'Proof files', value: String(proofCount), ok: proofCount > 0 || Number(assignment.proof_required || 0) !== 1 },
        { label: 'Notes', value: notesText ? (submitted ? 'Submitted' : 'Draft / available') : 'Not provided', ok: !!notesText && submitted }
      ];
      var checklistHtml = '<div class="foaw-ready-list">' + checklist.map(function (item) {
        return '<div class="foaw-ready-row' + (item.ok ? ' is-done' : '') + '"><i data-lucide="' + (item.ok ? 'check-circle-2' : 'circle') + '"></i><span><strong>' + escapeHtml(item.label) + '</strong><small>' + escapeHtml(String(item.value)) + '</small></span></div>';
      }).join('') + '</div>';
      var whyBlocked = canReview ? '' : ('<p class="foaw-hint">' + escapeHtml(
        ['approved', 'completed'].indexOf(String(assignment.status)) >= 0 ? 'This assignment is already approved or closed.' :
        ['submitted', 'manager_review'].indexOf(String(assignment.status)) >= 0 ? 'Submission is waiting for an authorized manager review on your account.' :
        'Approval is unavailable until the employee completes and submits the visit.'
      ) + '</p>');
      var summaryPanel = fieldWorkPanel('Submission & Readiness', 'clipboard-check',
        '<div class="foaw-data-rows"><div><span>Employee</span><strong>' + escapeHtml(textValue(assignment.employee_name, 'Unassigned')) + '</strong></div>' +
        '<div><span>Assignment</span><strong>' + escapeHtml(textValue(assignment.assignment_no || assignment.title, '—')) + '</strong></div>' +
        '<div><span>Submitted at</span><strong>' + escapeHtml(textValue(assignment.submitted_at || assignment.tracking_stopped_at, 'Not submitted')) + '</strong></div></div>' +
        checklistHtml + whyBlocked +
        '<button type="button" class="fieldops-btn foaw-inline-action" data-fo-work-detail-tab="proof"><i data-lucide="files"></i>Open Proof & Notes</button>' +
        '<button type="button" class="fieldops-btn foaw-inline-action" data-fo-work-detail-tab="location"><i data-lucide="route"></i>Open Location</button>');
      var decision = canReview ? fieldWorkReviewHtml(assignment, route, notes) :
        fieldWorkPanel('Review Status', 'shield-check', '<p class="foaw-prose">' +
          escapeHtml(['approved','completed'].indexOf(String(assignment.status)) >= 0 ? 'This assignment is approved or closed. Its prior decision is retained in the assignment record.' :
            ['submitted','manager_review'].indexOf(String(assignment.status)) >= 0 ? 'This work is awaiting an authorized manager review. Your account may not have review permission.' :
              'A manager can approve or request changes after the employee submits the assignment for review.') + '</p>' +
          fieldWorkActivityHistoryHtml(assignment));
      var evidenceStrip = submitted ? fieldWorkPanel('Evidence Snapshot', 'images', fieldWorkProofGalleryHtml(assignment, route) +
        (notesText ? '<div class="foaw-notes-list" style="margin-top:12px"><div><span>Employee statement</span><p>' + escapeHtml(notesText) + '</p></div></div>' : '')) : '';
      return '<div class="foaw-review-grid"><div>' + summaryPanel + evidenceStrip + '</div><div>' + decision + '</div></div>' +
        '<div class="foaw-proof-preview-host" data-fo-proof-preview-host hidden></div>';
    }

    function fieldWorkActivityHistoryHtml(assignment) {
      var events = Array.isArray(assignment.events) ? assignment.events : [];
      if (!events.length) return '<p class="foaw-hint">No recorded activity events yet.</p>';
      return '<div class="foaw-activity-list">' + events.slice().reverse().map(function (event) {
        return '<div class="foaw-activity-row"><strong>' + escapeHtml(fieldWorkLabel(event.event_type || 'event')) + '</strong>' +
          '<span>' + escapeHtml(textValue(event.event_message || event.message, '')) + '</span>' +
          '<small>' + escapeHtml(textValue(event.created_at || event.event_at, '')) + '</small></div>';
      }).join('') + '</div>';
    }

    function fieldWorkAttendanceHtml(assignment) {
      var rows = [];
      if (assignment.attendance_status) rows.push(fieldWorkFact('Attendance status', fieldWorkLabel(assignment.attendance_status)));
      if (assignment.attendance_check_in_at) rows.push(fieldWorkFact('Attendance check-in', assignment.attendance_check_in_at));
      if (assignment.attendance_check_out_at) rows.push(fieldWorkFact('Attendance check-out', assignment.attendance_check_out_at));
      rows.push(fieldWorkFact('Field work check-in', assignment.tracking_started_at));
      rows.push(fieldWorkFact('Field work check-out', assignment.tracking_stopped_at));
      var note = assignment.attendance_status ? 'Attendance status is shown from the existing attendance relationship.' : 'Attendance remains an independent HRMS module. Field Work shows only its own session relationship and does not create a second attendance record.';
      return '<div class="fo-work-detail-section"><div class="fo-work-facts">' + rows.join('') + '</div><div class="fo-work-copy-block"><h4>Attendance relationship</h4><p>' + escapeHtml(note) + '</p></div></div>';
    }

    function applyFieldWorkMapLayers() {
      if (!fieldWorkMap) return;
      var mode = fieldWorkMapLayerMode || 'both';
      try {
        if (fieldWorkPlannedGroup) {
          if (mode === 'actual') fieldWorkMap.removeLayer(fieldWorkPlannedGroup);
          else if (!fieldWorkMap.hasLayer(fieldWorkPlannedGroup)) fieldWorkPlannedGroup.addTo(fieldWorkMap);
        }
        if (fieldWorkActualGroup) {
          if (mode === 'planned') fieldWorkMap.removeLayer(fieldWorkActualGroup);
          else if (!fieldWorkMap.hasLayer(fieldWorkActualGroup)) fieldWorkActualGroup.addTo(fieldWorkMap);
        }
      } catch (e) {}
      root.querySelectorAll('[data-fo-map-layer]').forEach(function (btn) {
        var active = btn.getAttribute('data-fo-map-layer') === mode;
        btn.classList.toggle('good', active);
        btn.classList.toggle('slate', !active);
      });
    }

    function bindFieldWorkMapControls() {
      var fit = root.querySelector('[data-fo-map-fit-journey]');
      if (fit) fit.onclick = function () {
        fieldWorkMapPreserveView = false;
        if (!fieldWorkMap) return;
        var pts = [];
        try {
          if (fieldWorkPlannedGroup && fieldWorkMap.hasLayer(fieldWorkPlannedGroup)) fieldWorkPlannedGroup.eachLayer(function (layer) {
            if (layer.getLatLngs) pts = pts.concat(layer.getLatLngs());
          });
          if (fieldWorkActualGroup && fieldWorkMap.hasLayer(fieldWorkActualGroup)) fieldWorkActualGroup.eachLayer(function (layer) {
            if (layer.getLatLngs) pts = pts.concat(layer.getLatLngs());
            if (layer.getLatLng) pts.push(layer.getLatLng());
          });
        } catch (e) {}
        if (fieldWorkDestinationLatLng) pts.push(fieldWorkDestinationLatLng);
        if (fieldWorkLatestLatLng) pts.push(fieldWorkLatestLatLng);
        if (pts.length >= 2) {
          try { fieldWorkMap.fitBounds(window.L.latLngBounds(pts), { padding: [34, 34], maxZoom: 15 }); } catch (e) {}
        }
      };
      var showDest = root.querySelector('[data-fo-map-show-destination]');
      if (showDest) showDest.onclick = function () {
        fieldWorkMapPreserveView = true;
        if (fieldWorkMap && fieldWorkDestinationLatLng) {
          try { fieldWorkMap.setView(fieldWorkDestinationLatLng, Math.max(fieldWorkMap.getZoom() || 14, 15)); } catch (e) {}
        }
      };
      var showLatest = root.querySelector('[data-fo-map-show-latest]');
      if (showLatest) showLatest.onclick = function () {
        fieldWorkMapPreserveView = true;
        if (fieldWorkMap && fieldWorkLatestLatLng) {
          try { fieldWorkMap.setView(fieldWorkLatestLatLng, Math.max(fieldWorkMap.getZoom() || 14, 15)); } catch (e) {}
        }
      };
      root.querySelectorAll('[data-fo-map-layer]').forEach(function (btn) {
        btn.onclick = function () {
          fieldWorkMapLayerMode = btn.getAttribute('data-fo-map-layer') || 'both';
          applyFieldWorkMapLayers();
        };
      });
      applyFieldWorkMapLayers();
    }

    function renderFieldWorkLocationMap(assignment, route) {
      var mapNode = root.querySelector('[data-fo-work-location-map]');
      if (!mapNode) return;
      if (fieldWorkMap && typeof fieldWorkMap.getCenter === 'function') {
        try {
          fieldWorkMapLastCenter = fieldWorkMap.getCenter();
          fieldWorkMapLastZoom = fieldWorkMap.getZoom();
        } catch (e) {}
      }
      if (fieldWorkMap && typeof fieldWorkMap.remove === 'function') { try { fieldWorkMap.remove(); } catch (e) {} }
      fieldWorkMap = null;
      fieldWorkMapLayers = [];
      fieldWorkPlannedGroup = null;
      fieldWorkActualGroup = null;
      fieldWorkStopMarkers = {};
      fieldWorkDestinationLatLng = null;
      fieldWorkLatestLatLng = null;
      var points = fieldWorkGpsPoints(route);
      var stops = fieldWorkTravelStops(points);
      var destinationPoint = normalizeRoutePoint((route && route.destination) || { lat: assignment.destination_lat, lng: assignment.destination_lng });
      var sourcePoint = normalizeRoutePoint((route && route.source) || {});
      if ((!destinationPoint && !points.length && !sourcePoint) || !window.L || !window.ERPTrackingMap) {
        mapNode.innerHTML = '<div class="fo-work-detail-empty">No mapped destination is available for this field work.</div>';
        return;
      }
      var center = destinationPoint || (points.length ? normalizeRoutePoint(points[0]) : sourcePoint);
      fieldWorkMap = window.ERPTrackingMap.createMap('fieldopsFieldWorkLocationMap', { center: center, zoom: 14 });
      if (fieldWorkMap && fieldWorkMap.attributionControl && typeof fieldWorkMap.attributionControl.setPrefix === 'function') fieldWorkMap.attributionControl.setPrefix('');
      if (!fieldWorkMap || !window.L) return;
      fieldWorkMap.on('dragstart zoomstart', function () { fieldWorkMapPreserveView = true; });

      function addLayer(layer, group) {
        if (!layer) return;
        try {
          if (group) group.addLayer(layer);
          else layer.addTo(fieldWorkMap);
          fieldWorkMapLayers.push(layer);
        } catch (e) {}
        try { if (typeof layer.bringToFront === 'function') layer.bringToFront(); } catch (e) {}
      }

      fieldWorkPlannedGroup = window.L.layerGroup();
      fieldWorkActualGroup = window.L.layerGroup();

      var boundsPoints = [];
      if (destinationPoint) {
        boundsPoints.push(destinationPoint);
        fieldWorkDestinationLatLng = destinationPoint;
      }
      if (sourcePoint) boundsPoints.push(sourcePoint);

      var plannedPoints = [];
      var plannedRoute = (route && route.planned_route) || {};
      if (Array.isArray(plannedRoute.points)) {
        plannedRoute.points.forEach(function (point) {
          var normalized = normalizeRoutePoint(point);
          if (normalized) {
            plannedPoints.push(normalized);
            boundsPoints.push(normalized);
          }
        });
      }
      // Draw only a real road route. A two-point fallback is a straight chord, not a road.
      if (plannedPoints.length >= 2 && String(plannedRoute.type || '') === 'road_route') {
        addLayer(window.L.polyline(plannedPoints, directRouteLayerOptions('shadow')), fieldWorkPlannedGroup);
        addLayer(window.L.polyline(plannedPoints, directRouteLayerOptions('road')), fieldWorkPlannedGroup);
      }

      var matchedActual = (route && route.actual_route_matched) || {};
      var rawActual = (route && route.actual_route) || {};
      // Prefer raw GPS evidence for the "recorded journey" line; keep road-match as optional overlay note only.
      var actualLine = (Array.isArray(rawActual.points) && rawActual.points.length >= 2) ? rawActual : matchedActual;
      var actualPoints = [];
      if (Array.isArray(actualLine.points)) {
        actualLine.points.forEach(function (point) {
          var normalized = normalizeRoutePoint(point);
          if (normalized) {
            actualPoints.push(normalized);
            boundsPoints.push(normalized);
          }
        });
      }
      var traveledLine = null;
      if (actualPoints.length >= 2) {
        traveledLine = window.L.polyline(trackingRouteSegments(actualLine.points, normalizeRoutePoint), directRouteLayerOptions('actual_raw'));
        addLayer(traveledLine, fieldWorkActualGroup);
      }
      if (sourcePoint) {
        addLayer(window.L.circleMarker(sourcePoint, {
          radius: 7, color: '#0f766e', weight: 2, fillColor: '#14b8a6', fillOpacity: 0.95
        }).bindPopup(escapeHtml(textValue((route.source && route.source.label) || 'Journey start', 'Journey start'))), fieldWorkActualGroup);
      }
      if (points.length) {
        var latest = normalizeRoutePoint(points[points.length - 1]);
        if (latest) {
          fieldWorkLatestLatLng = latest;
          addLayer(window.L.circleMarker(latest, {
            radius: 8, color: '#1d4ed8', weight: 2, fillColor: '#3b82f6', fillOpacity: 0.95
          }).bindPopup('Latest accepted GPS'), fieldWorkActualGroup);
        }
      }

      stops.forEach(function (stop, order) {
        var latlng = normalizeRoutePoint(stop.point);
        if (!latlng) return;
        var kind = stop.index === 0 ? 'is-start' : (stop.index === points.length - 1 ? 'is-end' : '');
        var previous = order > 0 ? stops[order - 1].index : 0;
        var title = fieldWorkStopTitle(stop, points.length);
        var marker = window.L.marker(latlng, {
          icon: window.L.divIcon({
            className: 'fo-route-pin ' + kind,
            html: '<span>' + (order + 1) + '</span>',
            iconSize: [26, 26],
            iconAnchor: [13, 13]
          }),
          zIndexOffset: stop.index === 0 || stop.index === points.length - 1 ? 500 : 200
        }).bindPopup('<div class="fo-route-popup"><strong>' + escapeHtml(title) + '</strong><span>' + escapeHtml(fieldWorkPointCopy(points, stop.index, previous)) + '</span></div>');
        marker.on('click', function () { fieldWorkShowRouteReadout(title, fieldWorkPointCopy(points, stop.index, previous), stop.index); });
        fieldWorkStopMarkers[stop.index] = marker;
        addLayer(marker, fieldWorkActualGroup);
        boundsPoints.push(latlng);
      });

      if (destinationPoint) {
        var destinationColor = 'rgb(217, 119, 6)';
        try {
          var colorProbe = document.createElement('span');
          colorProbe.style.color = 'var(--fo-orange)';
          root.appendChild(colorProbe);
          var resolvedColor = window.getComputedStyle(colorProbe).color;
          colorProbe.remove();
          if (resolvedColor) destinationColor = resolvedColor;
        } catch (e) {}
        addLayer(window.L.circleMarker(destinationPoint, {
          radius: 8,
          color: destinationColor,
          weight: 3,
          fillColor: destinationColor,
          fillOpacity: 0.95,
          pane: 'markerPane'
        }).bindPopup(escapeHtml(textValue(assignment.site_name || assignment.destination_address, 'Destination'))));
        var radius = asRouteNumber(assignment.destination_radius_meters || ((route && route.destination) || {}).radius_meters);
        if (radius !== null && radius > 0) {
          addLayer(window.L.circle(destinationPoint, {
            radius: radius,
            color: destinationColor,
            weight: 2,
            opacity: 0.85,
            fillColor: destinationColor,
            fillOpacity: 0.12,
            interactive: false
          }));
        }
      }
      applyFieldWorkMapLayers();

      if (traveledLine && points.length > 1) {
        var hoverAt = 0;
        traveledLine.on('mousemove click', function (event) {
          var now = Date.now();
          if (event.type === 'mousemove' && now - hoverAt < 40) return;
          hoverAt = now;
          var step = points.length > 240 ? Math.ceil(points.length / 240) : 1;
          var nearestIndex = -1;
          var nearestDistance = Infinity;
          function consider(index) {
            var latlng = normalizeRoutePoint(points[index]);
            if (!latlng || !fieldWorkMap) return;
            var distance = Infinity;
            try { distance = fieldWorkMap.distance(event.latlng, latlng); } catch (e) {}
            if (distance < nearestDistance) {
              nearestDistance = distance;
              nearestIndex = index;
            }
          }
          var scan;
          for (scan = 0; scan < points.length; scan += step) consider(scan);
          if (nearestIndex < 0) return;
          var refineStart = Math.max(0, nearestIndex - step);
          var refineEnd = Math.min(points.length - 1, nearestIndex + step);
          for (scan = refineStart; scan <= refineEnd; scan++) consider(scan);
          var title = nearestIndex === 0 ? 'Start' : (nearestIndex === points.length - 1 ? 'Latest point' : ('Point ' + (nearestIndex + 1) + ' of ' + points.length));
          fieldWorkShowRouteReadout(title, fieldWorkPointCopy(points, nearestIndex, nearestIndex > 0 ? nearestIndex - 1 : 0), nearestIndex);
        });
      }

      root.querySelectorAll('[data-fo-route-stop]').forEach(function (button) {
        button.addEventListener('click', function () {
          var index = parseInt(button.getAttribute('data-fo-route-stop'), 10);
          var marker = fieldWorkStopMarkers[index];
          var order = stops.reduce(function (found, stop, stopOrder) { return stop.index === index ? stopOrder : found; }, 0);
          var previous = order > 0 ? stops[order - 1].index : 0;
          var title = fieldWorkStopTitle({ index: index }, points.length);
          fieldWorkShowRouteReadout(title, fieldWorkPointCopy(points, index, previous), index);
          if (marker && fieldWorkMap) {
            try { fieldWorkMap.panTo(marker.getLatLng()); } catch (e) {}
            try { marker.openPopup(); } catch (e) {}
          }
        });
      });

      try {
        if (fieldWorkMapPreserveView && fieldWorkMapLastCenter) {
          fieldWorkMap.setView(fieldWorkMapLastCenter, fieldWorkMapLastZoom || 14);
        } else if (boundsPoints.length >= 2) {
          fieldWorkMap.fitBounds(window.L.latLngBounds(boundsPoints), { padding: [34, 34], maxZoom: 15 });
        } else if (boundsPoints.length === 1) {
          fieldWorkMap.setView(boundsPoints[0], 14);
        }
      } catch (e) {}
      bindFieldWorkMapControls();
      window.setTimeout(function () { if (fieldWorkMap) { try { fieldWorkMap.invalidateSize(); } catch (e) {} } }, 80);
    }

    function fieldWorkCanReview(assignment) {
      var status = String((assignment && assignment.status) || '');
      return !!(config.access && config.access.can_review && (status === 'submitted' || status === 'manager_review'));
    }

    function fieldWorkReviewFacts(assignment, route) {
      if (!route) return { message: 'Checking the route and proof for this visit.', clear: false };
      var summary = route.summary || {};
      var parts = [];
      var payload = latestEmployeeCompletionPayload(assignment);
      var proofCount = parseInt(summary.proof_count != null ? summary.proof_count : assignment.proof_count || 0, 10);
      var delay = parseInt(payload.delay_minutes || 0, 10);
      var reason = String(payload.issue_reason || 'none');
      if (!summary.destination_reached) parts.push('Destination was not reached');
      if (proofCount <= 0) parts.push('No proof uploaded');
      if (delay > 0) parts.push('Employee reported a ' + delay + ' min delay');
      else if (reason && reason !== 'none') parts.push('Employee reported ' + reason.replace(/_/g, ' '));
      if (!parts.length) return { message: 'Nothing is blocking this visit.', clear: true };
      return { message: parts.join('. ') + '.', clear: false };
    }

    function fieldWorkEmployeeStatementText(assignment) {
      var payload = latestEmployeeCompletionPayload(assignment);
      var notes = [];
      if (payload.employee_notes) notes.push(String(payload.employee_notes));
      if (payload.issue_notes) notes.push(String(payload.issue_notes));
      return notes.join('\n');
    }

    function fieldWorkReviewHtml(assignment, route, notes) {
      var warning = fieldWorkReviewFacts(assignment, route);
      var statement = fieldWorkEmployeeStatementText(assignment);
      var statementHtml = statement ? '<div class="fo-review-statement"><span>Employee note</span><p>' + escapeHtml(statement) + '</p></div>' : '';
      var summary = (route && route.summary) || {};
      var routeSummary = '<div class="foaw-data-rows">' +
        '<div><span>Recorded distance</span><strong>' + escapeHtml(summary.distance_meters ? formatKm(summary.distance_meters) : '—') + '</strong></div>' +
        '<div><span>Accepted GPS points</span><strong>' + escapeHtml(String(summary.point_count || 0)) + '</strong></div>' +
        '<div><span>Destination reached</span><strong>' + (summary.destination_reached ? 'Yes' : 'No / unverified') + '</strong></div>' +
        '<div><span>Proof count</span><strong>' + escapeHtml(String(summary.proof_count != null ? summary.proof_count : assignment.proof_count || 0)) + '</strong></div>' +
        '</div>';
      return '<section class="fo-review" data-fo-work-review><div class="fo-review-head"><h3>Review decision</h3><span>Review the submitted visit, examine evidence, and record your decision.</span></div>' +
        '<p class="fo-review-warning' + (warning.clear ? ' is-clear' : '') + '" data-fo-work-review-warning>' + escapeHtml(warning.message) + '</p>' +
        statementHtml + routeSummary +
        '<label class="fo-review-field"><span>Manager note</span><textarea data-fo-work-review-notes placeholder="Required when requesting clarification or rejecting.">' + escapeHtml(notes || '') + '</textarea></label>' +
        '<div class="fo-review-actions"><button type="button" class="fieldops-btn primary" data-fieldops-review-submit="approved"><i data-lucide="check-circle"></i>Approve</button><button type="button" class="fieldops-btn" data-fieldops-review-submit="manager_review"><i data-lucide="message-square-more"></i>Ask clarification</button><button type="button" class="fieldops-btn danger" data-fieldops-review-submit="rejected"><i data-lucide="x-circle"></i>Reject</button></div>' +
        '<div class="foaw-review-history"><h4>Activity history</h4>' + fieldWorkActivityHistoryHtml(assignment) + '</div></section>';
    }

    function bindFieldWorkProofPreview(assignment, route) {
      var proofs = Array.isArray(route && route.proofs) ? route.proofs : [];
      var host = root.querySelector('[data-fo-proof-preview-host]');
      if (!host) return;
      function closePreview() {
        host.hidden = true;
        host.innerHTML = '';
        document.removeEventListener('keydown', onKey);
      }
      function onKey(ev) {
        if (ev.key === 'Escape') closePreview();
        if (ev.key === 'ArrowRight') step(1);
        if (ev.key === 'ArrowLeft') step(-1);
      }
      var current = 0;
      function step(delta) {
        if (!proofs.length) return;
        current = (current + delta + proofs.length) % proofs.length;
        openPreview(current);
      }
      function openPreview(index) {
        current = index;
        var proof = proofs[index];
        if (!proof) return;
        var url = proof.preview_url || proof.download_url || '';
        var title = proof.file_original_name || proof.original_name || ('Proof ' + (index + 1));
        var isImage = !!proof.is_image || String(proof.file_mime || '').indexOf('image/') === 0;
        var isPdf = !!proof.is_pdf || proof.file_mime === 'application/pdf';
        var body = !url ? '<p class="foaw-hint">Preview is unavailable for this file.</p>' :
          (isImage ? '<img class="foaw-proof-preview-media" src="' + escapeHtml(url) + '" alt="' + escapeHtml(title) + '">' :
            (isPdf ? '<iframe class="foaw-proof-preview-frame" src="' + escapeHtml(url) + '" title="' + escapeHtml(title) + '"></iframe>' :
              '<p class="foaw-hint">This file type cannot be previewed inline.</p><a class="foaw-icl-btn primary" href="' + escapeHtml(url + (url.indexOf('?') >= 0 ? '&' : '?') + 'inline=0') + '" target="_blank" rel="noopener">Download</a>'));
        host.hidden = false;
        host.innerHTML = '<div class="foaw-proof-modal" role="dialog" aria-modal="true" aria-label="Proof preview">' +
          '<div class="foaw-proof-modal-card"><header><strong>' + escapeHtml(title) + '</strong>' +
          '<button type="button" class="foaw-icl-btn" aria-label="Close proof preview" data-fo-proof-close><i data-lucide="x"></i></button></header>' +
          '<div class="foaw-proof-modal-body">' + body + '</div>' +
          '<footer><button type="button" class="foaw-icl-btn" data-fo-proof-prev><i data-lucide="chevron-left"></i> Previous</button>' +
          '<span>' + (index + 1) + ' / ' + proofs.length + '</span>' +
          '<button type="button" class="foaw-icl-btn" data-fo-proof-next>Next <i data-lucide="chevron-right"></i></button></footer></div></div>';
        var closeBtn = host.querySelector('[data-fo-proof-close]');
        if (closeBtn) closeBtn.onclick = closePreview;
        var prev = host.querySelector('[data-fo-proof-prev]');
        if (prev) prev.onclick = function () { step(-1); };
        var next = host.querySelector('[data-fo-proof-next]');
        if (next) next.onclick = function () { step(1); };
        host.onclick = function (ev) { if (ev.target === host.querySelector('.foaw-proof-modal')) closePreview(); };
        document.addEventListener('keydown', onKey);
        if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons({ attrs: { 'stroke-width': 1.75 } });
      }
      root.querySelectorAll('[data-fo-proof-preview]').forEach(function (btn) {
        btn.onclick = function () {
          var idx = parseInt(btn.getAttribute('data-fo-proof-preview'), 10) || 0;
          openPreview(idx);
        };
      });
    }

    function refreshFieldWorkReviewWarning() {
      var node = root.querySelector('[data-fo-work-review-warning]');
      if (!node || !selectedFieldWork) return;
      var warning = fieldWorkReviewFacts(selectedFieldWork, selectedFieldWorkRoute);
      node.textContent = warning.message;
      node.classList.toggle('is-clear', !!warning.clear);
    }

    function focusFieldWorkReview() {
      var params;
      try { params = new URLSearchParams(window.location.search || ''); } catch (e) { return; }
      if (params.get('review') !== '1') return;
      var block = root.querySelector('[data-fo-work-review]');
      if (block) window.setTimeout(function () { try { block.scrollIntoView({ behavior: 'smooth', block: 'start' }); } catch (e) {} }, 60);
      params.delete('review');
      var cleaned = window.location.pathname + (params.toString() ? '?' + params.toString() : '') + window.location.hash;
      try { window.history.replaceState({}, '', cleaned); } catch (e) {}
    }

    function renderFieldWorkDetail() {
      var panel = root.querySelector('[data-fo-work-detail]');
      if (!panel || !selectedFieldWork) return;
      var assignment = selectedFieldWork;
      try {
        var params = new URLSearchParams(window.location.search || '');
        if (params.get('review') === '1') selectedFieldWorkTab = 'review';
      } catch (e) {}
      if (['overview','location','proof','review'].indexOf(selectedFieldWorkTab) < 0) selectedFieldWorkTab = 'overview';
      var status = fieldWorkLabel(assignment.status, 'assigned');
      var oldNotes = root.querySelector('[data-fo-work-review-notes]');
      var keptReviewNotes = oldNotes ? oldNotes.value : '';
      var body = '';
      if (selectedFieldWorkTab === 'location') body = fieldWorkLocationHtml(assignment, selectedFieldWorkRoute);
      else if (selectedFieldWorkTab === 'proof') body = fieldWorkProofHtml(assignment, selectedFieldWorkRoute);
      else if (selectedFieldWorkTab === 'review') body = fieldWorkReviewWorkspaceHtml(assignment, selectedFieldWorkRoute, keptReviewNotes);
      else body = fieldWorkOverviewHtml(assignment);
      var chipTone = fieldWorkStatusTone(assignment.status);
      var stages = fieldWorkMilestones(assignment);
      var completed = stages.filter(function (s) { return s.done; }).length;
      var proofCount = Number(assignment.proof_count || 0);
      var destination = assignment.site_name || assignment.client_name || assignment.destination_address || 'Not set';
      var panelTitle = fieldWorkPanelTitle(selectedFieldWorkTab);
      var actionLinks = '<button type="button" class="foaw-icl-btn" data-fo-work-back><i data-lucide="arrow-left"></i> Back to Field Work</button>';
      if (fieldWorkCanReview(assignment)) {
        actionLinks += '<button type="button" class="foaw-icl-btn primary" data-fo-work-detail-tab="review"><i data-lucide="clipboard-check"></i> Review Work</button>';
      }
      if (fieldWorkCanReassign(assignment)) {
        actionLinks += '<button type="button" class="foaw-icl-btn" data-fo-reassign="' + escapeHtml(assignment.id) + '"><i data-lucide="user-round-cog"></i> Reassign</button>';
      }
      var employeeUserId = parseInt((config.context && config.context.hrms_user_id) || 0, 10);
      if (employeeUserId && employeeUserId === parseInt(assignment.employee_user_id || 0, 10)) {
        actionLinks += '<a class="foaw-icl-btn primary" href="#field-operations-my-work" data-route="field-operations-my-work"><i data-lucide="play"></i> My Field Work</a>';
      }
      panel.innerHTML = '<article class="foaw-workspace fo-record foaw-icl">' +
        '<header class="foaw-icl-hero">' +
          '<div class="foaw-icl-hero-copy"><span class="foaw-icl-hero-icon"><i data-lucide="briefcase-business"></i></span><div>' +
            '<div class="foaw-icl-kicker">HRMS / Field Operations / Assignment</div>' +
            '<div class="foaw-icl-title-row"><h1>' + escapeHtml(textValue(assignment.title, 'Field Assignment')) + '</h1>' +
            '<span class="foaw-icl-chip ' + chipTone + '"><i data-lucide="circle"></i> ' + escapeHtml(status) + '</span></div>' +
            '<p>' + escapeHtml(textValue(assignment.assignment_no, 'Assignment')) + ' · ' + escapeHtml(textValue(assignment.work_type_name, 'Field Work')) + ' · ' + escapeHtml(textValue(assignment.employee_name, 'Unassigned')) + '</p>' +
          '</div></div><div class="foaw-icl-hero-actions">' + actionLinks + '</div></header>' +
        '<div class="foaw-icl-metrics" aria-label="Assignment summary">' +
          fieldWorkMetricCard('user-round', 'purple', 'Employee', assignment.employee_name || 'Unassigned', 'Assigned field member') +
          fieldWorkDestinationMetric(assignment, destination) +
          fieldWorkMetricCard('calendar-days', 'amber', 'Schedule', assignment.assignment_date || 'Not scheduled', 'Planned visit date') +
          fieldWorkMetricCard('target', 'green', 'Progress', completed + ' / ' + stages.length, proofCount + ' proof file' + (proofCount === 1 ? '' : 's')) +
        '</div>' +
        fieldWorkTabsHtml() +
        '<section class="foaw-icl-panel' + (selectedFieldWorkTab === 'location' ? ' is-location' : '') + '">' +
          '<div class="foaw-icl-panel-head"><div><h2>' + escapeHtml(panelTitle[0]) + '</h2><p>' + escapeHtml(panelTitle[1]) + '</p></div>' +
          '<span class="foaw-icl-chip ' + chipTone + '">' + escapeHtml(status) + '</span></div>' +
          '<div class="foaw-content fo-record-body foaw-icl-panel-body' + (selectedFieldWorkTab === 'location' ? ' foaw-location-content' : '') + '" role="tabpanel">' + body + '</div>' +
        '</section></article>';
      if (selectedFieldWorkTab === 'location') {
        window.setTimeout(function () { renderFieldWorkLocationMap(assignment, selectedFieldWorkRoute); }, 45);
        beginAssignmentSessions(parseInt(assignment.id || 0, 10));
      } else {
        stopAssignmentSessions();
      }
      if (selectedFieldWorkTab === 'proof' || selectedFieldWorkTab === 'review') {
        window.setTimeout(function () { bindFieldWorkProofPreview(assignment, selectedFieldWorkRoute); }, 40);
      }
      if (!selectedFieldWorkRoute && endpoints.routeSummary) loadFieldWorkRouteEvidence(assignment.id);
      if (selectedFieldWorkTab === 'review') focusFieldWorkReview();
      if (window.lucide && typeof window.lucide.createIcons === 'function') {
        try { window.lucide.createIcons({ root: panel }); } catch (iconError) {
          try { window.lucide.createIcons(); } catch (ignore) {}
        }
      }
    }

    var workRoutePending=null, workRouteOwner=0;
    function loadFieldWorkRouteEvidence(assignmentId, manual) {
      assignmentId=parseInt(assignmentId,10);
      if(!endpoints.routeSummary||!assignmentId)return Promise.resolve(false);
      if(workRoutePending&&workRouteOwner===assignmentId)return workRoutePending;
      workRouteOwner=assignmentId;
      var task=getJson(endpoints.routeSummary,{assignment_id:assignmentId}).then(function(result){
        if(!root.isConnected||selectedFieldWorkId!==assignmentId||workRoutePending!==task)return false;
        selectedFieldWorkRoute=result.data||{};
        if(!manual||selectedFieldWorkTab==='location')renderFieldWorkDetail();return true;
      }).catch(function(){
        if(!root.isConnected||selectedFieldWorkId!==assignmentId||workRoutePending!==task)return false;
        if(!selectedFieldWorkRoute){selectedFieldWorkRoute={summary:{},timeline:[],proofs:[],_fo_route_unavailable:true};if(!manual||selectedFieldWorkTab==='location')renderFieldWorkDetail();}return false;
      }).finally(function(){if(workRoutePending===task){workRoutePending=null;workRouteOwner=0}});
      workRoutePending=task;return task;
    }

    function openFieldWorkLocation(assignmentId) {
      assignmentId = parseInt(assignmentId, 10);
      if (!assignmentId) return;
      if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.navigate === 'function') {
        window.HRMS_ADMIN.navigate('field-operations-work', { assignment_id: assignmentId, assignment_tab: 'location' });
        return;
      }
      var nextUrl = new URL(window.location.href);
      nextUrl.searchParams.set('assignment_id', String(assignmentId));
      nextUrl.searchParams.set('assignment_tab', 'location');
      nextUrl.hash = 'field-operations-work';
      window.location.href = nextUrl.toString();
    }

    function openFieldWorkPage(assignmentId) {
      assignmentId = parseInt(assignmentId, 10);
      if (!assignmentId) return;
      if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.navigate === 'function') {
        window.HRMS_ADMIN.navigate('field-operations-work', { assignment_id: assignmentId, assignment_tab: null });
        return;
      }
      var nextUrl = new URL(window.location.href);
      nextUrl.searchParams.set('assignment_id', String(assignmentId));
      nextUrl.searchParams.delete('assignment_tab');
      nextUrl.hash = 'field-operations-work';
      window.location.href = nextUrl.toString();
    }

    function fieldWorkDetailLoadingHtml(label) {
      if (typeof window.hrmsLoadingHtml === 'function') {
        return window.hrmsLoadingHtml('panel', label || 'Loading selected field work');
      }
      return '<div class="fo-work-detail-empty">' + escapeHtml(label || 'Loading selected field work…') + '</div>';
    }

    function fieldWorkDetailErrorHtml(message) {
      return '<div class="fo-work-detail-empty"><strong>Unable to open assignment</strong><p>' +
        escapeHtml(message || 'Field work details are unavailable.') +
        '</p><button type="button" class="fieldops-btn" data-fo-work-back><i data-lucide="arrow-left"></i>Back to Field Work</button></div>';
    }

    function selectFieldWork(assignmentId) {
      assignmentId = parseInt(assignmentId, 10);
      var panel = root.querySelector('[data-fo-work-detail]');
      if (!assignmentId) {
        if (panel) panel.innerHTML = '<div class="fo-work-detail-empty">Choose a field work item from the list.</div>';
        return;
      }
      if (selectedFieldWorkId !== assignmentId) {
        stopAssignmentSessions();
        assignmentSessionsOwner = 0;
        assignmentSessions = [];
        assignmentSessionsLoaded = false;
        selectedFieldWorkTab = 'overview';fieldWorkMapPreserveView=false;fieldWorkMapLastCenter=null;fieldWorkMapLastZoom=null;
        try {
          var requestedTab = new URLSearchParams(window.location.search || '').get('assignment_tab');
          if (['overview','location','proof','review'].indexOf(requestedTab) >= 0) selectedFieldWorkTab = requestedTab;
        } catch (e) {}
      }
      selectedFieldWorkId = assignmentId;
      selectedFieldWorkRoute = null;
      root.querySelectorAll('[data-fo-work-item]').forEach(function (item) { item.classList.toggle('active', parseInt(item.getAttribute('data-fo-work-item'), 10) === assignmentId); });

      // Paint immediately from the page bootstrap so the spinner cannot stick
      // if the detail API is slow, blocked, or missing from config.
      var cached = assignmentById(config, assignmentId);
      if (!cached && Array.isArray(config.fieldWorkItems)) {
        for (var i = 0; i < config.fieldWorkItems.length; i += 1) {
          if (parseInt((config.fieldWorkItems[i] || {}).id, 10) === assignmentId) {
            cached = config.fieldWorkItems[i];
            break;
          }
        }
      }
      if (cached) {
        selectedFieldWork = cached;
        try { renderFieldWorkDetail(); } catch (renderError) {
          if (panel) panel.innerHTML = fieldWorkDetailErrorHtml(renderError.message || 'Unable to render assignment details.');
        }
      } else if (panel) {
        panel.innerHTML = fieldWorkDetailLoadingHtml('Loading selected field work');
      }

      if (!endpoints.assignmentDetail) {
        if (!selectedFieldWork && panel) {
          panel.innerHTML = fieldWorkDetailErrorHtml('Assignment detail API is not configured for this page.');
        }
        return;
      }

      var detailUrl = endpoints.assignmentDetail;
      var detailTimer = window.setTimeout(function () {
        if (selectedFieldWorkId !== assignmentId) return;
        if (selectedFieldWork) return;
        if (panel && panel.querySelector('.ems-route-loader')) {
          panel.innerHTML = fieldWorkDetailErrorHtml('Assignment details are taking too long to load. Go back and try again.');
        }
      }, 15000);

      getJson(detailUrl, { assignment_id: assignmentId }).then(function (result) {
        window.clearTimeout(detailTimer);
        if (selectedFieldWorkId !== assignmentId) return;
        selectedFieldWork = (result.data && result.data.assignment) ? result.data.assignment : null;
        if (!selectedFieldWork) throw new Error('Field work details are unavailable.');
        renderFieldWorkDetail();
      }).catch(function (error) {
        window.clearTimeout(detailTimer);
        if (selectedFieldWorkId !== assignmentId) return;
        if (selectedFieldWork) {
          try { toast(error.message || 'Could not refresh assignment details.'); } catch (ignore) {}
          return;
        }
        if (panel) panel.innerHTML = fieldWorkDetailErrorHtml(error.message || 'Unable to load selected field work.');
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
          try { window.lucide.createIcons({ nodes: [panel] }); } catch (iconError) {}
        }
      });
    }

    // Field Work register only: an anchored native dialog stays above the table's scroll clip.
    var fwrActionMenu = root.querySelector('[data-fwr-action-menu]');
    if (fwrActionMenu) {
      var fwrMenuTrigger = null;
      function closeFieldWorkActions(restoreFocus) {
        var trigger = fwrMenuTrigger;
        fwrMenuTrigger = null;
        if (fwrActionMenu.open) {
          if (typeof fwrActionMenu.close === 'function') fwrActionMenu.close();
          else fwrActionMenu.removeAttribute('open');
        }
        if (trigger) {
          trigger.setAttribute('aria-expanded', 'false');
          if (restoreFocus !== false && trigger.isConnected) trigger.focus();
        }
      }
      function openFieldWorkActions(trigger) {
        closeFieldWorkActions(false);
        fwrMenuTrigger = trigger;
        trigger.setAttribute('aria-expanded', 'true');
        fwrActionMenu.querySelector('[data-fwr-action-choice="reassign"]').hidden = trigger.getAttribute('data-fwr-can-reassign') !== '1';
        var rect = trigger.getBoundingClientRect();
        // Use native top layer on supported browsers; older WebViews get the existing actions in a fixed popup.
        if (typeof fwrActionMenu.showModal === 'function') fwrActionMenu.showModal();
        else fwrActionMenu.setAttribute('open', '');
        var w = fwrActionMenu.offsetWidth, h = fwrActionMenu.offsetHeight;
        var left = Math.max(8, Math.min(rect.right - w, window.innerWidth - w - 8));
        var top = rect.bottom + 6;
        if (top + h > window.innerHeight - 8) top = Math.max(8, rect.top - h - 6);
        fwrActionMenu.style.left = left + 'px';
        fwrActionMenu.style.top = top + 'px';
        fwrActionMenu.querySelector('[data-fwr-action-choice="open"]').focus();
      }
      root.addEventListener('click', function (event) {
        var trigger = event.target.closest('[data-fwr-actions]');
        if (trigger) {
          event.preventDefault(); event.stopImmediatePropagation();
          if (fwrMenuTrigger === trigger) closeFieldWorkActions();
          else openFieldWorkActions(trigger);
          return;
        }
        if (!fwrMenuTrigger) return;
        var choice = event.target.closest('[data-fwr-action-choice]');
        if (choice && fwrActionMenu.contains(choice)) {
          event.preventDefault(); event.stopImmediatePropagation();
          var current = fwrMenuTrigger;
          var id = current.getAttribute('data-fwr-actions');
          var action = choice.getAttribute('data-fwr-action-choice');
          closeFieldWorkActions();
          if (action === 'open') openFieldWorkPage(id);
          if (action === 'reassign' && current.getAttribute('data-fwr-can-reassign') === '1') openReassign(id, current);
          return;
        }
        if (event.target === fwrActionMenu || !fwrActionMenu.contains(event.target)) {
          event.preventDefault(); event.stopImmediatePropagation(); closeFieldWorkActions();
        }
      }, true);
      fwrActionMenu.addEventListener('cancel', function (event) { event.preventDefault(); closeFieldWorkActions(); });
      fwrActionMenu.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') { event.preventDefault(); event.stopPropagation(); closeFieldWorkActions(); }
      });
      fwrActionMenu.addEventListener('close', function () {
        if (!fwrActionMenu.open && fwrMenuTrigger) closeFieldWorkActions();
      });
    }

    // Assignment rows are keyboard-accessible navigation surfaces.
    root.addEventListener('keydown', function (event) {
      if (event.key !== 'Enter' && event.key !== ' ') return;
      var row = event.target.closest('tr.fwr-row[data-fo-work-item], .fwr-mobile-card[data-fo-work-item]');
      if (!row || event.target !== row) return;
      event.preventDefault();
      openFieldWorkPage(row.getAttribute('data-fo-work-item'));
    });

    var fieldWorkRegisterPage = 1;
    var fieldWorkRegisterPageSize = 25;

    function fieldWorkFilterValues() {
      return {
        query: String((root.querySelector('[data-fo-work-filter="q"]') || {}).value || '').toLowerCase().trim(),
        dateFrom: String((root.querySelector('[data-fo-work-filter="date_from"]') || {}).value || ''),
        dateTo: String((root.querySelector('[data-fo-work-filter="date_to"]') || {}).value || ''),
        employee: String((root.querySelector('[data-fo-work-filter="employee"]') || {}).value || ''),
        type: String((root.querySelector('[data-fo-work-filter="type"]') || {}).value || ''),
        status: String((root.querySelector('[data-fo-work-filter="status"]') || {}).value || ''),
        priority: String((root.querySelector('[data-fo-work-filter="priority"]') || {}).value || '')
      };
    }

    function fieldWorkItemMatchesFilters(item, filters) {
      var itemDate = String(item.getAttribute('data-fw-date') || '');
      var itemStatus = String(item.getAttribute('data-fw-status') || '');
      var itemPriority = String(item.getAttribute('data-fw-priority') || '');
      if (filters.query && String(item.getAttribute('data-fw-search') || '').indexOf(filters.query) === -1) return false;
      if (filters.dateFrom && (!itemDate || itemDate < filters.dateFrom)) return false;
      if (filters.dateTo && (!itemDate || itemDate > filters.dateTo)) return false;
      if (filters.employee && item.getAttribute('data-fw-employee') !== filters.employee) return false;
      if (filters.type && item.getAttribute('data-fw-type') !== filters.type) return false;
      if (filters.status && itemStatus !== filters.status) return false;
      if (filters.priority && itemPriority !== filters.priority) return false;
      return true;
    }

    function clearFieldWorkFilters() {
      root.querySelectorAll('[data-fo-work-filter]').forEach(function (el) {
        if (el.tagName === 'SELECT' || el.tagName === 'INPUT') el.value = '';
      });
      var statusSelect = root.querySelector('[data-fo-work-filter="status"]');
      if (statusSelect) statusSelect.value = '';
      fieldWorkRegisterPage = 1;
      filterFieldWorkList();
    }

    function filterFieldWorkList() {
      // Only canonical desktop rows are assignments. The action button and
      // mobile-card mirror must never be counted as additional assignments.
      var panel = root.querySelector('[data-fieldops-panel="fieldwork"]');
      if (!panel) return;
      var filters = fieldWorkFilterValues();
      root.querySelectorAll('[data-fwr-status-shortcut]').forEach(function (button) {
        button.setAttribute('aria-pressed', String((button.getAttribute('data-fwr-status-shortcut') || '') === filters.status));
      });
      var filterCount = panel.querySelector('[data-fwr-phone-filter-count]');
      if (filterCount) {
        var activeCount = [filters.dateFrom, filters.dateTo, filters.employee, filters.type, filters.status, filters.priority].filter(Boolean).length;
        filterCount.textContent = activeCount;
        filterCount.hidden = !activeCount;
      }
      var clearSearch = panel.querySelector('[data-fwr-clear-search]');
      if (clearSearch) clearSearch.hidden = !filters.query;
      var rows = Array.prototype.slice.call(panel.querySelectorAll('tr.fwr-row[data-fo-work-item]'));
      var cards = Array.prototype.slice.call(panel.querySelectorAll('.fwr-mobile-card[data-fo-work-item]'));
      var cardsById = {};
      cards.forEach(function (card) { cardsById[card.getAttribute('data-fo-work-item')] = card; });
      var matched = rows.filter(function (row) { return fieldWorkItemMatchesFilters(row, filters); });
      var totalPages = Math.max(1, Math.ceil(matched.length / fieldWorkRegisterPageSize));
      fieldWorkRegisterPage = Math.max(1, Math.min(fieldWorkRegisterPage, totalPages));
      var start = (fieldWorkRegisterPage - 1) * fieldWorkRegisterPageSize;
      var visibleIds = {};
      matched.slice(start, start + fieldWorkRegisterPageSize).forEach(function (row) {
        visibleIds[row.getAttribute('data-fo-work-item')] = true;
      });
      rows.forEach(function (row) {
        var id = row.getAttribute('data-fo-work-item');
        row.hidden = !visibleIds[id];
        row.setAttribute('data-fw-matched', matched.indexOf(row) !== -1 ? '1' : '0');
      });
      cards.forEach(function (card) {
        card.hidden = !visibleIds[card.getAttribute('data-fo-work-item')];
      });
      var shown = matched.length;
      var count = panel.querySelector('[data-fo-work-list-count]');
      if (count) {
        count.textContent = shown + ' assignment' + (shown === 1 ? '' : 's');
      }
      var emptyFiltered = panel.querySelector('[data-fwr-empty-filtered]');
      if (emptyFiltered) emptyFiltered.hidden = !(rows.length && !shown);
      var pageLabel = panel.querySelector('[data-fwr-page-label]');
      if (pageLabel) pageLabel.textContent = shown ? ('Page ' + fieldWorkRegisterPage + ' of ' + totalPages) : (rows.length ? 'No matches' : 'No assignments');
      var prevBtn = panel.querySelector('[data-fwr-page="prev"]');
      var nextBtn = panel.querySelector('[data-fwr-page="next"]');
      if (prevBtn) prevBtn.disabled = fieldWorkRegisterPage <= 1 || !shown;
      if (nextBtn) nextBtn.disabled = fieldWorkRegisterPage >= totalPages || !shown;
    }

    function clearLiveRouteLayers() {
      if (!liveMap) return;
      liveRouteLayers.forEach(function (layer) { try { liveMap.removeLayer(layer); } catch (e) {} });
      liveRouteLayers = [];
    }


    function asRouteNumber(value) {
      var number = parseFloat(value);
      return isFinite(number) ? number : null;
    }

    function normalizeRoutePoint(point) {
      point = point || {};
      var lat = asRouteNumber(point.lat || point.latitude);
      var lng = asRouteNumber(point.lng || point.longitude);
      if (lat === null || lng === null) return null;
      return [lat, lng];
    }

    function directRouteLayerOptions(type) {
      if (type === 'shadow') {
        return { color: '#ffffff', weight: 10, opacity: 0.95, interactive: false, lineCap: 'round', lineJoin: 'round' };
      }
      if (type === 'actual') {
        return { color: '#16a34a', weight: 5, opacity: 0.96, interactive: true, lineCap: 'round', lineJoin: 'round', bubblingMouseEvents: false };
      }
      if (type === 'actual_raw') {
        return { color: '#16a34a', weight: 4, opacity: 0.72, dashArray: '7 7', interactive: true, lineCap: 'round', lineJoin: 'round', bubblingMouseEvents: false };
      }
      if (type === 'road') {
        return { color: '#2563eb', weight: 5, opacity: 1, interactive: false, lineCap: 'round', lineJoin: 'round' };
      }
      return { color: '#2563eb', weight: 5, opacity: 1, dashArray: '10 8', interactive: false, lineCap: 'round', lineJoin: 'round' };
    }

    function addDirectRouteLayer(layer) {
      if (!layer) return;
      liveRouteLayers.push(layer);
      try { layer.addTo(liveMap); } catch (e) {}
      try { if (typeof layer.bringToFront === 'function') layer.bringToFront(); } catch (e) {}
    }

    function drawDirectRouteSummary(summary) {
      if (!liveMap || !window.L || !summary) return [];
      var layers = [];
      var sourcePoint = normalizeRoutePoint(summary.source || {});
      var destinationPoint = normalizeRoutePoint(summary.destination || {});
      var boundsPoints = [];

      function addLayer(layer) {
        if (!layer) return;
        layers.push(layer);
        liveRouteLayers.push(layer);
        try { layer.addTo(liveMap); } catch (e) {}
        try { if (typeof layer.bringToFront === 'function') layer.bringToFront(); } catch (e) {}
      }

      if (sourcePoint) boundsPoints.push(sourcePoint);
      if (destinationPoint) boundsPoints.push(destinationPoint);

      var plannedPoints = [];
      var plannedRoute = summary.planned_route || {};
      if (Array.isArray(plannedRoute.points)) {
        plannedRoute.points.forEach(function (point) {
          var normalized = normalizeRoutePoint(point);
          if (normalized) {
            plannedPoints.push(normalized);
            boundsPoints.push(normalized);
          }
        });
      }
      if (plannedPoints.length >= 2 && String(plannedRoute.type || '') === 'road_route') {
        addLayer(window.L.polyline(plannedPoints, directRouteLayerOptions('shadow')));
        addLayer(window.L.polyline(plannedPoints, directRouteLayerOptions('road')));
      }

      var actualPoints = [];
      var matchedActual = summary.actual_route_matched || {};
      var actual = (matchedActual.is_road_matched && Array.isArray(matchedActual.points) && matchedActual.points.length >= 2) ? matchedActual : (summary.actual_route || {});
      var actualLayerType = matchedActual.is_road_matched ? 'actual' : 'actual_raw';
      if (Array.isArray(actual.points)) {
        actual.points.forEach(function (point) {
          var normalized = normalizeRoutePoint(point);
          if (normalized) {
            actualPoints.push(normalized);
            boundsPoints.push(normalized);
          }
        });
      }
      if (actualPoints.length >= 2) {
        addLayer(window.L.polyline(trackingRouteSegments(actual.points, normalizeRoutePoint), directRouteLayerOptions(actualLayerType)));
      }

      if (sourcePoint) {
        addLayer(window.L.circleMarker(sourcePoint, {
          radius: 8,
          color: '#2563eb',
          weight: 3,
          fillColor: '#ffffff',
          fillOpacity: 1,
          pane: 'markerPane'
        }).bindPopup('Current / Start'));
      }

      if (destinationPoint) {
        addLayer(window.L.circleMarker(destinationPoint, {
          radius: 8,
          color: '#f59e0b',
          weight: 3,
          fillColor: '#f59e0b',
          fillOpacity: 0.95,
          pane: 'markerPane'
        }).bindPopup('Destination'));
        var destination = summary.destination || {};
        var radius = asRouteNumber(destination.radius_meters || destination.destination_radius_meters);
        if (radius !== null && radius > 0) {
          addLayer(window.L.circle(destinationPoint, {
            radius: radius,
            color: '#f59e0b',
            weight: 2,
            opacity: 0.85,
            fillColor: '#f59e0b',
            fillOpacity: 0.12,
            interactive: false
          }));
        }
      }

      if (boundsPoints.length >= 2) {
        try { liveMap.fitBounds(window.L.latLngBounds(boundsPoints), { padding: [58, 58], maxZoom: 15 }); } catch (e) {}
      } else if (boundsPoints.length === 1) {
        try { liveMap.setView(boundsPoints[0], 14); } catch (e) {}
      }

      try { window.setTimeout(function () { if (liveMap) liveMap.invalidateSize(); }, 80); } catch (e) {}
      return layers;
    }

    function openNavigationTo(lat, lng) {
      lat = parseFloat(lat);
      lng = parseFloat(lng);
      if (!isFinite(lat) || !isFinite(lng)) {
        toast('Destination coordinates are not available.');
        return;
      }
      window.open('https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(lat + ',' + lng), '_blank');
    }

    function assignmentForm() {
      return root.querySelector('[data-fieldops-form="assignment"]');
    }

    function destinationFormFromContext(fromEl) {
      if (fromEl) {
        var form = fromEl.closest ? fromEl.closest('form[data-fieldops-form]') : null;
        if (form && form.querySelector('[data-fieldops-location-picker]')) return form;
        var picker = fromEl.closest ? fromEl.closest('[data-fieldops-location-picker]') : null;
        if (picker) {
          form = picker.closest('form[data-fieldops-form]');
          if (form) return form;
        }
      }
      var openDrawerEl = root.querySelector('[data-fieldops-drawer].open');
      if (openDrawerEl) {
        var openForm = openDrawerEl.querySelector('form[data-fieldops-form]');
        if (openForm && openForm.querySelector('[data-fieldops-location-picker]')) return openForm;
      }
      return assignmentForm();
    }

    function pickerKeyForForm(form) {
      return form ? (form.getAttribute('data-fieldops-form') || 'assignment') : 'assignment';
    }

    function getDestinationPickerState(form) {
      form = form || destinationFormFromContext();
      if (!form) return null;
      var key = pickerKeyForForm(form);
      if (!destinationPickerState[key]) {
        destinationPickerState[key] = { map: null, marker: null };
      }
      destinationPickerState[key].form = form;
      return destinationPickerState[key];
    }

    function workTypeMeta(workTypeId) {
      var types = config.workTypes || [];
      workTypeId = parseInt(workTypeId, 10);
      for (var i = 0; i < types.length; i++) {
        if (parseInt(types[i].id, 10) === workTypeId) return types[i];
      }
      return null;
    }

    function destinationRequiredForForm(form) {
      if (!form) return true;
      var geofenceCb = form.querySelector('[name="geofence_required"]');
      if (geofenceCb && geofenceCb.type === 'checkbox') return geofenceCb.checked;
      if (geofenceCb && geofenceCb.type === 'hidden') return geofenceCb.value === '1';
      var workTypeId = parseInt((form.querySelector('[name="work_type_id"]') || {}).value || '0', 10);
      var meta = workTypeMeta(workTypeId);
      if (meta) return parseInt(meta.default_geofence_required, 10) === 1;
      return true;
    }

    function validateDestinationBeforeSubmit(form) {
      if (!form || !form.querySelector('[data-fieldops-location-picker]')) return true;
      if (!destinationRequiredForForm(form)) return true;
      var lat = parseFloat((form.querySelector('[name="destination_lat"]') || {}).value || '');
      var lng = parseFloat((form.querySelector('[name="destination_lng"]') || {}).value || '');
      if (!isFinite(lat) || !isFinite(lng)) {
        toast('Select the destination on the map before creating this field work.');
        return false;
      }
      return true;
    }

    function syncSelfAssignmentWorkTypeDefaults(form) {
      if (!form || form.getAttribute('data-fieldops-form') !== 'selfAssignment') return;
      var workTypeId = parseInt((form.querySelector('[name="work_type_id"]') || {}).value || '0', 10);
      var radiusInput = form.querySelector('[name="destination_radius_meters"]');
      var geofenceInput = form.querySelector('[name="geofence_required"]');
      var meta = workTypeMeta(workTypeId);
      if (radiusInput) {
        radiusInput.value = meta && meta.default_radius_meters ? meta.default_radius_meters : '100';
      }
      if (geofenceInput) {
        geofenceInput.value = meta ? (parseInt(meta.default_geofence_required, 10) === 1 ? '1' : '0') : '1';
      }
    }

    function destinationPickerIcon() {
      if (!window.L || !window.L.divIcon) return undefined;
      return window.L.divIcon({
        className: 'fieldops-destination-pin-wrap',
        html: '<span class="fieldops-destination-pin" title="Drag to exact destination"></span>',
        iconSize: [32, 32],
        iconAnchor: [16, 32],
        popupAnchor: [0, -30]
      });
    }

    function placeDestinationPickerMarker(lat, lng, shouldCenter, form) {
      form = form || destinationFormFromContext();
      var state = getDestinationPickerState(form);
      if (!state || !state.map || !window.L) return;
      lat = parseFloat(lat);
      lng = parseFloat(lng);
      if (!isFinite(lat) || !isFinite(lng)) return;
      var latlng = [lat, lng];
      if (!state.marker) {
        state.marker = window.L.marker(latlng, {
          draggable: true,
          icon: destinationPickerIcon(),
          zIndexOffset: 1000,
          keyboard: true,
          title: 'Selected destination - drag to adjust'
        }).addTo(state.map);
        state.marker.on('dragend', function () {
          var pos = state.marker.getLatLng();
          setDestinationLocation({ lat: pos.lat, lng: pos.lng, display_name: 'Pinned destination', name: 'Pinned destination' }, true, form);
        });
      } else {
        state.marker.setLatLng(latlng);
      }
      try {
        if (typeof state.marker.bindPopup === 'function') {
          state.marker.bindPopup('Selected destination<br><small>Drag pin to adjust exact point</small>');
        }
      } catch (ignore) {}
      if (shouldCenter) {
        try { state.map.setView(latlng, Math.max(state.map.getZoom(), 15)); } catch (e) {}
      }
      window.setTimeout(function () { try { state.map.invalidateSize(); } catch (e) {} }, 80);
    }

    function initDestinationPickerMap(form) {
      form = form || destinationFormFromContext();
      if (!form) return;
      var mapEl = form.querySelector('[data-fieldops-destination-map]');
      if (!mapEl || !window.L) return;
      var state = getDestinationPickerState(form);
      if (!state.map) {
        state.map = window.L.map(mapEl, { zoomControl: true }).setView([17.4312283, 78.5440936], 12);
        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
          maxZoom: 19,
          attribution: '&copy; OpenStreetMap'
        }).addTo(state.map);
        state.map.on('click', function (event) {
          if (!event || !event.latlng) return;
          setDestinationLocation({ lat: event.latlng.lat, lng: event.latlng.lng, display_name: 'Pinned destination', name: 'Pinned destination' }, true, form);
        });
      }
      var lat = parseFloat((form.querySelector('[name="destination_lat"]') || {}).value || '');
      var lng = parseFloat((form.querySelector('[name="destination_lng"]') || {}).value || '');
      if (isFinite(lat) && isFinite(lng)) {
        var addressField = form.querySelector('[name="destination_address"]');
        renderSelectedDestination({ lat: lat, lng: lng, display_name: addressField ? addressField.value : 'Selected destination', name: 'Selected destination' }, form);
        placeDestinationPickerMarker(lat, lng, false, form);
      }
      window.setTimeout(function () { try { state.map.invalidateSize(); } catch (e) {} }, 120);
    }

    function setDestinationLocation(location, reverseLookup, form) {
      location = location || {};
      var lat = parseFloat(location.lat || location.latitude);
      var lng = parseFloat(location.lng || location.longitude);
      if (!isFinite(lat) || !isFinite(lng)) {
        toast('Selected location does not have valid coordinates.');
        return;
      }
      form = form || destinationFormFromContext();
      if (form) {
        var latInput = form.querySelector('[name="destination_lat"]');
        var lngInput = form.querySelector('[name="destination_lng"]');
        var addressInput = form.querySelector('[name="destination_address"]');
        var siteInput = form.querySelector('[name="site_name"]');
        if (latInput) latInput.value = lat.toFixed(7).replace(/0+$/, '').replace(/\.$/, '');
        if (lngInput) lngInput.value = lng.toFixed(7).replace(/0+$/, '').replace(/\.$/, '');
        if (addressInput && location.display_name) addressInput.value = location.display_name;
        if (siteInput && !siteInput.value && (location.short_address || location.name)) siteInput.value = location.short_address || location.name;
      }
      renderSelectedDestination(location, form);
      initDestinationPickerMap(form);
      placeDestinationPickerMarker(lat, lng, true, form);
      if (reverseLookup) {
        reverseDestinationLocation(lat, lng, form);
      }
    }

    function renderSelectedDestination(location, form) {
      form = form || destinationFormFromContext();
      if (!form) return;
      var selected = form.querySelector('[data-fieldops-location-selected]');
      if (!selected) return;
      var lat = parseFloat(location.lat || location.latitude || 0);
      var lng = parseFloat(location.lng || location.longitude || 0);
      var title = textValue(location.short_address || location.name, 'Selected destination');
      var address = textValue(location.display_name, 'Pin selected on map. You can correct the address/label below.');
      var accuracyHtml = location.accuracy_meters ? '<span>GPS accuracy ~' + escapeHtml(String(Math.round(location.accuracy_meters))) + ' m</span>' : '';
      selected.innerHTML = '<div><strong>' + escapeHtml(title) + '</strong><span>' + escapeHtml(address) + '</span><span>' + escapeHtml(lat.toFixed(6) + ', ' + lng.toFixed(6)) + '</span>' + accuracyHtml + '</div><span class="fieldops-badge success">Mapped</span>';
    }

    function searchDestinationLocations(fromEl) {
      var picker = fromEl ? fromEl.closest('[data-fieldops-location-picker]') : null;
      var form = picker ? picker.closest('form[data-fieldops-form]') : destinationFormFromContext();
      if (!picker && form) picker = form.querySelector('[data-fieldops-location-picker]');
      var input = picker ? picker.querySelector('[data-fieldops-location-query]') : null;
      var results = picker ? picker.querySelector('[data-fieldops-location-results]') : null;
      var query = input ? String(input.value || '').trim() : '';
      if (!query || query.length < 3) {
        toast('Search at least 3 characters.');
        return;
      }
      if (!endpoints.locationSearch) {
        toast('Location search endpoint is not configured.');
        return;
      }
      if (results) results.innerHTML = '<div class="fieldops-empty">Searching destination...</div>';
      getJson(endpoints.locationSearch, { q: query }).then(function (result) {
        var locations = result && result.data && Array.isArray(result.data.results) ? result.data.results : [];
        renderLocationResults(locations, picker);
      }).catch(function (error) {
        if (results) results.innerHTML = '<div class="fieldops-empty">Unable to search destination.</div>';
        toast(error.message || 'Unable to search destination.');
      });
    }

    function renderLocationResults(locations, picker) {
      if (!picker) return;
      var results = picker.querySelector('[data-fieldops-location-results]');
      if (!results) return;
      if (!locations.length) {
        results.innerHTML = '<div class="fieldops-empty">No location results found. Try a broader landmark or area.</div>';
        return;
      }
      results.innerHTML = locations.map(function (location, index) {
        return '<button type="button" class="fieldops-location-result" data-fieldops-location-result="' + index + '"><strong>' + escapeHtml(textValue(location.short_address || location.name, 'Location')) + '</strong><span>' + escapeHtml(textValue(location.display_name, '')) + '</span><span>' + escapeHtml(String(location.lat).slice(0, 10) + ', ' + String(location.lng).slice(0, 10)) + '</span></button>';
      }).join('');
      results._locations = locations;
    }

    function chooseLocationResult(index, fromEl) {
      var picker = fromEl ? fromEl.closest('[data-fieldops-location-picker]') : null;
      var form = picker ? picker.closest('form[data-fieldops-form]') : destinationFormFromContext();
      if (!picker && form) picker = form.querySelector('[data-fieldops-location-picker]');
      var results = picker ? picker.querySelector('[data-fieldops-location-results]') : null;
      var locations = results && Array.isArray(results._locations) ? results._locations : [];
      var location = locations[parseInt(index, 10)] || null;
      if (!location) return;
      setDestinationLocation(location, false, form);
      toast('Destination selected. Drag the pin if you need exact gate/building location.');
    }

    function reverseDestinationLocation(lat, lng, form) {
      if (!endpoints.locationReverse) return;
      getJson(endpoints.locationReverse, { lat: lat, lng: lng }).then(function (result) {
        var location = result && result.data ? result.data.location : null;
        if (!location) return;
        form = form || destinationFormFromContext();
        if (form) {
          var addressInput = form.querySelector('[name="destination_address"]');
          if (addressInput && location.display_name) addressInput.value = location.display_name;
        }
        renderSelectedDestination(location, form);
      }).catch(function () {
        renderSelectedDestination({ lat: lat, lng: lng, display_name: 'Pinned destination', name: 'Pinned destination' }, form);
      });
    }

    function useCurrentLocationForDestination(fromEl) {
      var form = destinationFormFromContext(fromEl);
      if (!navigator.geolocation) {
        toast('Geolocation is not available in this browser.');
        return;
      }
      toast('Getting your current location...');
      navigator.geolocation.getCurrentPosition(function (pos) {
        var coords = pos.coords || {};
        initDestinationPickerMap(form);
        setDestinationLocation({
          lat: coords.latitude,
          lng: coords.longitude,
          display_name: 'Current location',
          name: 'Current location',
          accuracy_meters: coords.accuracy
        }, true, form);
      }, function (err) {
        var msg = 'Location permission denied or unavailable. Select destination manually on the map or search.';
        if (err && err.code === 1) msg = 'Location permission denied. Select destination manually on the map or search.';
        toast(msg);
      }, { enableHighAccuracy: true, timeout: 20000, maximumAge: 60000 });
    }

    function routeDiagnosticMessage(summary) {
      var diagnostics = summary && Array.isArray(summary.diagnostics) ? summary.diagnostics : [];
      if (!diagnostics.length) return 'Route summary loaded.';
      return diagnostics.map(function (item) { return item.message || item.code || ''; }).filter(Boolean).slice(0, 2).join(' ');
    }

    function viewAssignmentRoute(assignmentId) {
      openFieldWorkLocation(assignmentId);
    }

    function drawLiveActualRouteSummary(summary) {
      if (!liveMap || !window.L || !summary) return false;
      var points = liveActualRoutePoints(summary);
      if (points.length < 2) return false;
      try {
        var green = window.getComputedStyle(root).getPropertyValue('--fo-green').trim();
        var card = window.getComputedStyle(root).getPropertyValue('--fo-card').trim();
        var routeLayer = window.L.polyline(trackingRouteSegments((summary.actual_route||{}).points, normalizeRoutePoint), { color: green, weight: 5, opacity: .94, lineCap: 'round', lineJoin: 'round' }).addTo(liveMap);
        var start = window.L.circleMarker(points[0], { radius: 6, color: card, weight: 2, fillColor: green, fillOpacity: 1 }).addTo(liveMap).bindPopup('Route start');
        var latest = window.L.circleMarker(points[points.length - 1], { radius: 7, color: card, weight: 2, fillColor: green, fillOpacity: 1 }).addTo(liveMap).bindPopup('Latest recorded GPS point');
        liveRouteLayers.push(routeLayer, start, latest);
        liveMap.fitBounds(window.L.latLngBounds(points), { padding: [48, 48], maxZoom: 15 });
        return true;
      } catch (e) {
        return false;
      }
    }

    function liveActualRoutePoints(summary) {
      var matched = summary && summary.actual_route_matched ? summary.actual_route_matched : {};
      var actual = (matched.is_road_matched && Array.isArray(matched.points) && matched.points.length >= 2) ? matched : ((summary && summary.actual_route) || {});
      return (Array.isArray(actual.points) ? actual.points : []).map(function (point) {
        var lat = parseFloat(point.lat != null ? point.lat : point.latitude);
        var lng = parseFloat(point.lng != null ? point.lng : point.longitude);
        return isFinite(lat) && isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180 ? [lat, lng] : null;
      }).filter(Boolean);
    }

    function renderLiveRouteSummary(summary) {
      var body = root.querySelector('[data-fo-live-session-detail]');
      if (!body || !summary) return;
      var assignment = summary.assignment || {};
      var session = summary.session || {};
      var matched = summary.actual_route_matched || {};
      var actual = (matched.is_road_matched && Array.isArray(matched.points) && matched.points.length >= 2) ? matched : (summary.actual_route || {});
      var pointCount = liveActualRoutePoints(summary).length;
      var routeStatus = pointCount >= 2 ? 'Actual GPS route displayed on the map.' : 'Route unavailable: this session has fewer than two recorded GPS points.';
      body.innerHTML = '<div class="fo-live-detail"><div class="fo-live-detail-summary"><strong>' + escapeHtml(textValue(assignment.title || assignment.assignment_no, 'Field work route')) + '</strong><span>' + escapeHtml(routeStatus) + '</span></div><div class="fo-live-detail-grid"><div class="fo-live-detail-fact"><span>Employee</span><strong>' + escapeHtml(textValue(assignment.employee_name || session.display_name, '-')) + '</strong></div><div class="fo-live-detail-fact"><span>GPS points</span><strong>' + escapeHtml(pointCount) + '</strong></div><div class="fo-live-detail-fact"><span>Tracked distance</span><strong>' + escapeHtml(Math.round(parseFloat(actual.distance_meters || 0))) + ' m</strong></div><div class="fo-live-detail-fact"><span>Tracking state</span><strong>' + escapeHtml(liveSessionLabel(session)) + '</strong></div></div></div>';
      openDrawer('liveSessionDetail');
    }

    function refreshLiveSessions() {
      if (liveFetchPending) return;
      liveFetchPending = true;
      initLiveMap();
      var activity = root.querySelector('[data-fo-live-activity]');
      if (!endpoints.trackingLive) {
        liveFetchPending = false;
        if (activity) activity.innerHTML = '<div class="fo-live-empty">Tracking live endpoint is not configured.</div>';
        return;
      }
      if (activity) activity.innerHTML = '<div class="fo-live-empty">Loading current tracking activity&hellip;</div>';
      var params = new URLSearchParams();
      params.set('source_module', 'hrms');
      params.set('reference_type', 'hrms_field_assignment');
      var separator = endpoints.trackingLive.indexOf('?') === -1 ? '?' : '&';
      hrmsTrackingGrant({ reference_type: 'hrms_field_assignment' }).then(function (token) {
      params.set('authorization_token', token);
      return fetch(endpoints.trackingLive + separator + params.toString(), {
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
      })
        .then(function (response) {
          return response.json().then(function (result) {
            if (!response.ok || !result || !result.success) {
              throw new Error((result && result.message) || 'Unable to load live sessions.');
            }
            return result;
          });
        })
        .then(function (result) {
          var sessions = result && result.data && result.data.sessions ? result.data.sessions : [];
          liveSessions = Array.isArray(sessions) ? sessions : [];
          renderLiveSessions(sessions);
          loadLiveFieldTeam();
        })
        .catch(function (error) {
          if (activity) activity.innerHTML = '<div class="fo-live-empty">' + escapeHtml((error && error.message) || 'Unable to load live sessions.') + '</div>';
        })
        .then(function () { liveFetchPending = false; });
      }).catch(function (error) {
        liveFetchPending = false;
        if (activity) activity.innerHTML = '<div class="fo-live-empty">' + escapeHtml((error && error.message) || 'Unable to load live sessions.') + '</div>';
      });
    }

    function assignmentForSession(session) {
      if (!session) return null;
      var refType = textValue(session.reference_type, '');
      if (refType && refType !== 'hrms_field_assignment') return null;
      var refId = session.reference_id || (session.hrms_assignment && session.hrms_assignment.id) || '';
      if (!refId) return null;
      return assignmentById(config, refId) || (session.hrms_assignment || null);
    }

    function sessionDestination(session) {
      var assignment = assignmentForSession(session) || {};
      var lat = session.destination_lat || assignment.destination_lat || '';
      var lng = session.destination_lng || assignment.destination_lng || '';
      var radius = session.destination_radius_meters || assignment.destination_radius_meters || '';
      var label = session.destination_name || assignment.site_name || assignment.title || 'Destination';
      return { lat: lat, lng: lng, radius_meters: radius, label: label };
    }

    function renderLiveSessions(sessions) {
      renderLiveTrackingWorkspace(sessions);
    }

    function renderLiveTrackingWorkspace(sessions) {
      sessions = Array.isArray(sessions) ? sessions : [];
      var activity = root.querySelector('[data-fo-live-activity]');
      var alerts = root.querySelector('[data-fo-live-alerts]');
      var mapEmpty = root.querySelector('[data-fo-live-map-empty]');
      clearLiveMarkers();
      if (!activity || !alerts) return;
      if (!sessions.length) {
        activity.innerHTML = '<div class="fo-live-empty">No active HRMS tracking sessions found for your current scope.</div>';
        alerts.innerHTML = '<div class="fo-live-empty">No current tracking alerts.</div>';
        if (mapEmpty) { mapEmpty.textContent = 'No active HRMS tracking sessions found for your current scope.'; mapEmpty.hidden = false; }
        updateLiveKpis([], liveFieldTeam);
        populateLiveEmployeeFilter([]);
        return;
      }
      if (liveMap && typeof liveMap.invalidateSize === 'function') {
        try { liveMap.invalidateSize(); } catch (e) {}
      }
      var filter = root.querySelector('[data-fo-live-employee-filter]');
      var selectedEmployee = filter ? filter.value : '';
      populateLiveEmployeeFilter(sessions);
      if (filter && selectedEmployee) filter.value = selectedEmployee;
      var visibleSessions = sessions.filter(function (session) {
        return !selectedEmployee || String(session.hrms_user_id || session.user_id || session.main_user_id || '') === String(selectedEmployee);
      });
      var visibleMarkerCount = 0;
      visibleSessions.forEach(function (session) {
        if (!liveMap || !window.ERPTrackingMap) return;
        var marker = window.ERPTrackingMap.addSessionMarker(liveMap, session);
        if (!marker) return;
        liveMarkers.push(marker);
        visibleMarkerCount += 1;
        marker.on('click', (function (selected) {
          return function () { openLiveSessionDetail(selected); };
        }(session)));
      });
      if (mapEmpty) {
        mapEmpty.textContent = visibleMarkerCount ? '' : 'No current GPS location is available for the selected field employee.';
        mapEmpty.hidden = visibleMarkerCount > 0;
      }
      if (visibleMarkerCount > 0 && liveMap && window.L) {
        var markerBounds = liveMarkers.map(function (marker) { return marker && marker.getLatLng ? marker.getLatLng() : null; }).filter(Boolean);
        try { liveMap.fitBounds(window.L.latLngBounds(markerBounds), { padding: [48, 48], maxZoom: 15 }); } catch (e) {}
      }
      activity.innerHTML = visibleSessions.length ? visibleSessions.map(function (session) {
        var assignment = session.hrms_assignment || assignmentForSession(session) || {};
        var person = textValue(session.display_name || assignment.employee_name, 'Tracked employee');
        var subject = assignment.title || assignment.site_name || session.destination_name || 'Field work';
        return liveEventHtml(session, person + ' · ' + liveSessionLabel(session), subject, session.last_seen_at || session.started_at || '', 'activity');
      }).join('') : '<div class="fo-live-empty">No active sessions match the selected field employee.</div>';
      var alertSessions = visibleSessions.filter(function (session) { return liveSessionIsAlert(session); });
      alerts.innerHTML = alertSessions.length ? alertSessions.map(function (session) {
        var assignment = session.hrms_assignment || assignmentForSession(session) || {};
        var person = textValue(session.display_name || assignment.employee_name, 'Tracked employee');
        var subject = assignment.title || assignment.site_name || session.destination_name || 'Field work';
        return liveEventHtml(session, person + ' · ' + liveSessionAlertLabel(session), subject, session.last_seen_at || session.started_at || '', liveSessionSeverity(session));
      }).join('') : '<div class="fo-live-empty">No current tracking alerts for the selected field employee.</div>';
      updateLiveKpis(sessions, liveFieldTeam);
      if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
    }

    function liveSessionLabel(session) {
      return textValue(session.field_lifecycle_stage || session.live_status || session.status, 'unknown').replace(/_/g, ' ');
    }

    function liveSessionSeverity(session) {
      var state = String(session.live_status || session.status || '').toLowerCase();
      return state === 'unreachable' || state === 'offline' || state === 'location_unavailable' ? 'danger' : 'alert';
    }

    function liveSessionIsAlert(session) {
      var state = String(session.live_status || session.status || '').toLowerCase();
      return state === 'unreachable' || state === 'weak_signal' || state === 'offline' || state === 'location_unavailable';
    }

    function liveSessionAlertLabel(session) {
      var state = String(session.live_status || session.status || '').toLowerCase();
      if (state === 'unreachable' || state === 'offline') return 'Tracking stale';
      if (state === 'weak_signal') return 'Weak GPS signal';
      if (state === 'location_unavailable') return 'Location unavailable';
      return liveSessionLabel(session);
    }

    function liveEventHtml(session, title, subject, timestamp, severity) {
      var id = parseInt(session.id || 0, 10);
      var icon = severity === 'danger' ? 'triangle-alert' : (severity === 'alert' ? 'map-pin-off' : 'radio-tower');
      return '<button type="button" class="fo-live-event ' + escapeHtml(severity || '') + '" data-fo-live-session="' + escapeHtml(id) + '">' +
        '<span class="fo-live-event-mark"><i data-lucide="' + icon + '"></i></span>' +
        '<span class="fo-live-event-copy"><strong>' + escapeHtml(title) + '</strong><span>' + escapeHtml(textValue(subject, 'Field work')) + '</span></span>' +
        '<time>' + escapeHtml(liveTimeLabel(timestamp)) + '</time></button>';
    }

    function liveTimeLabel(value) {
      var raw = String(value || '').trim();
      if (!raw) return 'Not reported';
      var date = new Date(raw.replace(' ', 'T'));
      if (isNaN(date.getTime())) return raw;
      var seconds = Math.max(0, Math.round((Date.now() - date.getTime()) / 1000));
      if (seconds < 60) return 'Just now';
      if (seconds < 3600) return Math.floor(seconds / 60) + ' min ago';
      if (seconds < 86400) return Math.floor(seconds / 3600) + ' hr ago';
      return date.toLocaleDateString();
    }

    function populateLiveEmployeeFilter(sessions) {
      var filter = root.querySelector('[data-fo-live-employee-filter]');
      if (!filter) return;
      var selected = filter.value;
      var seen = {};
      var options = ['<option value="">All field employees</option>'];
      sessions.forEach(function (session) {
        var userId = String(session.hrms_user_id || session.user_id || session.main_user_id || '');
        if (!userId || seen[userId]) return;
        seen[userId] = true;
        options.push('<option value="' + escapeHtml(userId) + '">' + escapeHtml(textValue(session.display_name, 'Field employee')) + '</option>');
      });
      filter.innerHTML = options.join('');
      filter.value = selected && seen[selected] ? selected : '';
    }

    function loadLiveFieldTeam() {
      if (!endpoints.fieldTeam) { updateLiveKpis(liveSessions, liveFieldTeam); return; }
      getJson(endpoints.fieldTeam).then(function (result) {
        liveFieldTeam = (result.data && result.data.field_team) || [];
        liveFieldTeamLoaded = true;
        updateLiveKpis(liveSessions, liveFieldTeam);
      }).catch(function () {
        liveFieldTeamLoaded = false;
        updateLiveKpis(liveSessions, []);
      });
    }

    function updateLiveKpis(sessions, team) {
      sessions = Array.isArray(sessions) ? sessions : [];
      team = Array.isArray(team) ? team : [];
      var states = { working: 0, tracking: 0, paused: 0, offline: 0 };
      sessions.forEach(function (session) {
        var raw = String(session.status || '').toLowerCase();
        var live = String(session.live_status || raw || '').toLowerCase();
        if (raw === 'active') states.working += 1;
        if (live === 'live' || live === 'weak_signal') states.tracking += 1;
        if (raw === 'paused') states.paused += 1;
        if (live === 'unreachable' || live === 'offline' || live === 'location_unavailable') states.offline += 1;
      });
      if (team.length) {
        var knownOffline = {};
        team.forEach(function (employee) {
          var availability = String(employee.availability || '').toLowerCase();
          if ((availability === 'offline' || availability === 'location_unavailable') && employee.id) knownOffline[String(employee.id)] = true;
        });
        states.offline = Math.max(states.offline, Object.keys(knownOffline).length);
      }
      var values = { team: liveFieldTeamLoaded ? team.length : '—', working: states.working, tracking: states.tracking, paused: states.paused, offline: states.offline };
      Object.keys(values).forEach(function (key) {
        var target = root.querySelector('[data-fo-live-kpi="' + key + '"]');
        if (target) target.textContent = String(values[key]);
      });
    }

    function openLiveSessionDetail(session) {
      if (!session) return;
      liveSelectedSession = session;
      var body = root.querySelector('[data-fo-live-session-detail]');
      if (!body) return;
      var assignment = session.hrms_assignment || assignmentForSession(session) || {};
      var destination = sessionDestination(session);
      var assignmentId = parseInt(assignment.id || session.reference_id || 0, 10);
      var location = (session.last_lat && session.last_lng) ? (Number(session.last_lat).toFixed(5) + ', ' + Number(session.last_lng).toFixed(5)) : 'Location unavailable';
      var facts = [
        ['Current work', assignment.title || assignment.assignment_no || 'Not linked'],
        ['Status', liveSessionLabel(session)],
        ['Last known location', location],
        ['Last updated', liveTimeLabel(session.last_seen_at)],
        ['Tracking state', liveSessionLabel(session)],
        ['Started', session.started_at || 'Not reported']
      ];
      var actions = '';
      if (assignmentId) actions += '<button type="button" class="fieldops-btn" data-fieldops-detail="' + assignmentId + '"><i data-lucide="panel-right-open"></i>Open Assignment</button><button type="button" class="fieldops-btn" data-fieldops-route="' + assignmentId + '"><i data-lucide="route"></i>View Route</button>';
      if (destination.lat && destination.lng) actions += '<button type="button" class="fieldops-btn" data-fieldops-nav-lat="' + escapeHtml(destination.lat) + '" data-fieldops-nav-lng="' + escapeHtml(destination.lng) + '"><i data-lucide="navigation"></i>Navigate</button>';
      body.innerHTML = '<div class="fo-live-detail"><div class="fo-live-detail-summary"><strong>' + escapeHtml(textValue(session.display_name || assignment.employee_name, 'Tracked employee')) + '</strong><span>' + escapeHtml(textValue(assignment.site_name || destination.label, 'Current field work')) + '</span></div><div class="fo-live-detail-grid">' + facts.map(function (fact) { return '<div class="fo-live-detail-fact"><span>' + escapeHtml(fact[0]) + '</span><strong title="' + escapeHtml(textValue(fact[1])) + '">' + escapeHtml(textValue(fact[1])) + '</strong></div>'; }).join('') + '</div>' + (actions ? '<div class="fo-live-detail-actions">' + actions + '</div>' : '') + '</div>';
      openDrawer('liveSessionDetail');
    }

    function badgeClass(status) {
      status = String(status || '').toLowerCase();
      if (status.indexOf('live') !== -1 || status.indexOf('active') !== -1 || status.indexOf('approved') !== -1) return 'success';
      if (status.indexOf('weak') !== -1 || status.indexOf('review') !== -1 || status.indexOf('submitted') !== -1) return 'warning';
      if (status.indexOf('unreachable') !== -1 || status.indexOf('failed') !== -1 || status.indexOf('rejected') !== -1) return 'danger';
      return 'neutral';
    }

    /**
     * Build the tracking payload for a field assignment.
     *
     * Phase 1: Identity (user_id, main_user_id, hrms_user_id) is NO LONGER
     * sent by the client — the Tracking API now resolves identity from the
     * server-side ERP session. Only business reference fields are sent.
     */
    var hrmsTrackingGrantCache = { token: '', exp: 0, key: '' };
    function hrmsTrackingGrant(extra) {
      extra = extra || {};
      var key = JSON.stringify(extra);
      if (hrmsTrackingGrantCache.token && hrmsTrackingGrantCache.key === key && hrmsTrackingGrantCache.exp > Date.now() + 20000) {
        return Promise.resolve(hrmsTrackingGrantCache.token);
      }
      if (!endpoints.trackingAuthorize) return Promise.reject(new Error('Tracking authorization is not configured.'));
      return fetch(endpoints.trackingAuthorize, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify(Object.assign({ operation: 'live', source_module: 'hrms' }, extra))
      }).then(function (response) {
        return response.json().then(function (result) {
          if (!response.ok || !result || !result.success) throw new Error((result && result.message) || 'Tracking authorization was refused.');
          var data = result.data || {};
          var expires = Date.parse(String(data.expires_at || '').replace(' ', 'T'));
          hrmsTrackingGrantCache = { token: data.authorization_token || '', exp: expires || (Date.now() + 600000), key: key };
          if (!hrmsTrackingGrantCache.token) throw new Error('Tracking authorization was empty.');
          return hrmsTrackingGrantCache.token;
        });
      });
    }

    function workspaceScope() {
      var params = new URLSearchParams(window.location.search || '');
      var brand = params.get('brand_id') || params.get('hrms_brand_id') || '';
      var branch = params.get('branch_id') || '';
      var scope = {};
      if (brand) scope.brand_id = brand;
      if (branch) scope.branch_id = branch;
      return scope;
    }

    function trackingActor(assignment) {
      return Object.assign({
        source_module: 'hrms',
        purpose: 'field_work',
        reference_type: 'hrms_field_assignment',
        reference_id: String(assignment.id || ''),
        destination_name: assignment.site_name || assignment.title || '',
        destination_lat: assignment.destination_lat || '',
        destination_lng: assignment.destination_lng || '',
        destination_radius_meters: assignment.destination_radius_meters || 100,
        policy: {
          tracking_required: String(assignment.tracking_required) === '1',
          proof_required: String(assignment.proof_required) === '1',
          geofence_required: String(assignment.geofence_required) === '1',
          manager_review_required: String(assignment.manager_review_required) === '1'
        }
      }, workspaceScope());
    }

    function trackingPayload(assignment) {
      return Object.assign({}, trackingActor(assignment), {
        assignment_id: assignment.id,
        work_date: localDateOnly()
      });
    }

    // =====================================================================
    // Field work session: Start Work / End Work / recovery
    // =====================================================================

    function startWork(assignmentId) {
      assignmentId = parseInt(assignmentId, 10);
      if (!assignmentId) { toast('Invalid assignment.'); return; }
      if (!endpoints.startWork) { toast('Start Work endpoint is not configured.'); return; }

      var pausePresence = (window.HRMSWorkPresence && typeof window.HRMSWorkPresence.pauseForAssignment === 'function')
        ? window.HRMSWorkPresence.pauseForAssignment()
        : Promise.resolve();

      pausePresence.then(function () {
        return postJson(endpoints.startWork, { assignment_id: assignmentId, work_date: localDateOnly() });
      })
        .then(function (result) {
          var data = result && result.data ? result.data : result;
          if (data && data.recovered && data.session_id) {
            toast(data.message || 'Active field work recovered.');
            recoverActiveWork();
            return;
          }
          var assignment = assignmentById(config, assignmentId);
          if (!assignment) {
            toast('Assignment refreshed. Reloading Field Operations.');
            reload();
            return;
          }
          startTrackingSecure(assignmentId, assignment);
        })
        .catch(function (error) { toast(error.message || 'Unable to start field work.'); });
    }

    function stopTrackingSessionForAssignment(assignmentId) {
      assignmentId = parseInt(assignmentId, 10);
      if (!assignmentId) return Promise.resolve();

      if (activeClient && activeClient.state && activeClient.state.sessionId && activeAssignmentId === assignmentId) {
        var client = activeClient;
        activeClient = null;
        activeAssignmentId = 0;
        return client.stopSession({ assignment_id: assignmentId, stopped_at_device: mysqlNow() });
      }

      var assignment = assignmentById(config, assignmentId) || {};
      var sessionId = parseInt(assignment.tracking_session_id || 0, 10);
      if (!sessionId || !endpoints.trackingStop) return Promise.resolve();
      return postJson(endpoints.trackingStop, { session_id: sessionId, assignment_id: assignmentId }).then(function (result) {
        // Native app: tell the native collector this session is over (no-op outside the app).
        if (window.HRMSNativeFieldTracker && typeof window.HRMSNativeFieldTracker.stop === 'function') window.HRMSNativeFieldTracker.stop(sessionId);
        return result;
      });
    }

    function endWork(assignmentId, completionPayload) {
      assignmentId = parseInt(assignmentId, 10);
      completionPayload = completionPayload || {};
      if (!assignmentId) { toast('Invalid assignment.'); return; }
      if (!endpoints.endWork) { toast('End Work endpoint is not configured.'); return; }

      var payload = Object.assign({
        assignment_id: assignmentId,
        day_action: 'final_submit',
        stopped_at_device: mysqlNow(),
        work_date: localDateOnly(),
        completion_state: 'completed',
        issue_reason: 'none',
        manager_review_required: 'auto',
        employee_notes: '',
        issue_notes: '',
        delay_minutes: '0'
      }, completionPayload);
      var isFinal = String(payload.day_action || '') === 'final_submit';

      // HRMS must accept completion BEFORE stopping GPS; if validation fails,
      // the employee keeps the session and may correct the missing evidence.
      postJson(endpoints.endWork, payload)
        .then(function (result) {
          return stopTrackingSessionForAssignment(assignmentId)
            .then(function () { return { result: result, stopFailed: false }; })
            .catch(function () { return { result: result, stopFailed: true }; });
        })
        .then(function (saved) {
          toast(saved.stopFailed ? 'Field work saved; GPS stop could not be confirmed. Please check tracking.' : ((saved.result && saved.result.message) || (isFinal ? 'Field work completed and submitted.' : "Today's field work ended.")));
          clearActiveWorkBanner();
          closeDrawers();
          if (window.HRMSWorkPresence && typeof window.HRMSWorkPresence.resumeAfterAssignment === 'function') {
            window.HRMSWorkPresence.resumeAfterAssignment();
          }
          window.setTimeout(reload, 250);
        })
        .catch(function (error) { toast(error.message || 'Unable to end field work. Tracking is still active.'); });
    }

    /** Start a GPS tracking session and securely link it to this assignment. */
    function startTrackingSecure(assignmentId, assignment) {
      if (!window.ERPTrackingClient || typeof window.ERPTrackingClient.create !== 'function') {
        toast('Tracking client is not loaded.');
        return;
      }

      var createdSessionId = 0;
      var trackPayload = Object.assign({
        source_module: 'hrms',
        purpose: 'field_work',
        reference_type: 'hrms_field_assignment',
        reference_id: String(assignment.id || assignmentId)
      }, workspaceScope());

      activeAssignmentId = assignmentId;
      activeClient = window.ERPTrackingClient.create({
        independentCollection: true,
        foregroundRecovery: true,
        csrf: currentCsrf,
        externalCollection: !!(window.ERPTrackingClient.externalCollectorEnvironment && window.ERPTrackingClient.externalCollectorEnvironment()),
        authorizeEndpoint: endpoints.trackingAuthorize,
        startEndpoint: endpoints.trackingStart,
        stopEndpoint: endpoints.trackingStop,
        locationEndpoint: endpoints.trackingLocation,
        batchEndpoint: endpoints.trackingBatch,
        heartbeatEndpoint: endpoints.trackingHeartbeat,
        reference: trackPayload,
        onLog: function (message) { console.log('[FO Tracking]', message); },
        onStatus: function (status) { updateActiveWorkBanner(assignmentId, status); },
        onLocation: function () {}
      });

      activeClient.startSession(trackPayload,{startGps:false}).then(function (result) {
        var data = result.data || {};
        createdSessionId = parseInt(data.session_id || (data.session && data.session.id) || activeClient.state.sessionId || 0, 10);
        if (!createdSessionId) throw new Error('Tracking session was created without a session id.');

        return postJson(endpoints.linkTrackingSecure, {
          assignment_id: assignmentId,
          tracking_session_id: createdSessionId,
          tracking_session_no: data.session_no || '',
          tracking_started_at: data.started_at || mysqlNow(),
          work_date: localDateOnly()
        });
      }).then(function () {
        var external = !!(activeClient.browserBlocked && activeClient.browserBlocked());
        if (!external) activeClient.startGps();
        toast('Field work session started. GPS reception is confirmed from stored locations.');
        showActiveWorkBanner(assignmentId, { work_started_at: mysqlNow(), session_id: createdSessionId });
      }).catch(function (error) {
        var cleanup = createdSessionId && endpoints.trackingStop
          ? postJson(endpoints.trackingStop, { session_id: createdSessionId }).catch(function () {})
          : Promise.resolve();
        cleanup.then(function () {
          if (activeClient && typeof activeClient.releaseNative === 'function' && createdSessionId) activeClient.releaseNative(createdSessionId);
          activeClient = null;
          activeAssignmentId = 0;
          toast(error.message || 'Unable to start field work tracking.');
        });
      });
    }

    /** Recover server-authoritative active Field Operations work after refresh. */
    function recoverActiveWork() {
      if (!endpoints.activeWork) return;
      fetch(endpoints.activeWork, { credentials: 'same-origin' })
        .then(function (response) { return response.json(); })
        .then(function (result) {
          if (!result || !result.success || !result.data) return;
          var state = result.data;
          if (!state.has_active_session) return;
          var assignmentId = parseInt(state.assignment_id, 10);
          var sessionId = parseInt(state.session_id, 10);
          if (!assignmentId || !sessionId || !state.assignment || !state.assignment.tracking || state.assignment.tracking.status !== 'active') return;
          if(activeClient && activeClient.state && Number(activeClient.state.sessionId)===sessionId && activeClient.state.active)return;
          if(activeClient && activeClient.dispose)activeClient.dispose();

          showActiveWorkBanner(assignmentId, state);
          if (window.ERPTrackingClient && typeof window.ERPTrackingClient.create === 'function') {
            activeAssignmentId = assignmentId;
            activeClient = window.ERPTrackingClient.create({
              independentCollection: true,
        foregroundRecovery: true,
        csrf: currentCsrf,
              externalCollection: !!(window.ERPTrackingClient.externalCollectorEnvironment && window.ERPTrackingClient.externalCollectorEnvironment()),
              sessionId: sessionId,
              authorizeEndpoint: endpoints.trackingAuthorize,
        startEndpoint: endpoints.trackingStart,
              stopEndpoint: endpoints.trackingStop,
              locationEndpoint: endpoints.trackingLocation,
              batchEndpoint: endpoints.trackingBatch,
              heartbeatEndpoint: endpoints.trackingHeartbeat,
              reference: Object.assign({
                source_module: 'hrms',
                purpose: 'field_work',
                reference_type: 'hrms_field_assignment',
                reference_id: String(assignmentId)
              }, workspaceScope()),
              onLog: function () {},
              onStatus: function (status) { updateActiveWorkBanner(assignmentId, status); },
              onLocation: function () {}
            });
            if (typeof activeClient.attachSession === 'function') {
              activeClient.attachSession(sessionId, true);
            } else {
              activeClient.state.sessionId = sessionId;
              activeClient.state.active = true;
            }
            if (!(activeClient.browserBlocked && activeClient.browserBlocked()) && typeof activeClient.startGps === 'function') {
              activeClient.startGps();
            }
          }
        })
        .catch(function () {});
    }

    function showActiveWorkBanner(assignmentId, state) {
      var banner = document.getElementById('fo-active-work-banner');
      if (!banner) return;
      var startedAt = state.work_started_at || '';
      var startedLabel = '';
      if (startedAt) {
        var parsed = new Date(String(startedAt).replace(' ', 'T'));
        if (!isNaN(parsed.getTime())) startedLabel = parsed.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
      }
      banner.innerHTML =
        '<div class="fieldops-active-work-status">' +
          '<i data-lucide="navigation"></i>' +
          '<span><strong>Work session active</strong> · GPS status from stored data' + (startedLabel ? ' since ' + escapeHtml(startedLabel) : '') + '</span>' +
          '<button type="button" class="fieldops-btn danger" data-fieldops-end-work="' + assignmentId + '"><i data-lucide="square-check-big"></i>End Work</button>' +
        '</div>';
      banner.style.display = '';
      if (window.lucide && typeof window.lucide.createIcons === 'function') {
        window.lucide.createIcons({ nodes: [banner] });
      }
    }

    function updateActiveWorkBanner(assignmentId, status) {
      var banner=document.getElementById('fo-active-work-banner');if(!banner)return;
      var span=banner.querySelector('.fieldops-active-work-status span');if(!span)return;
      var labels={gps_synced:'Recent GPS synchronized',location_synced:'Location received; checking quality',location_permission_denied:'Location permission denied',location_insecure_context:'GPS requires HTTPS or localhost',location_upload_failed:'GPS upload rejected',location_timeout:'Waiting for GPS fix',location_unavailable:'GPS unavailable',location_storage_failed:'GPS queue unavailable',location_queued_offline:'GPS queued offline',location_network_failed_queued:'GPS queued — network unavailable',session_inactive:'Tracking session inactive'};
      if(labels[status])span.textContent='Work session · '+labels[status];
    }

    function clearActiveWorkBanner() {
      var banner = document.getElementById('fo-active-work-banner');
      if (banner) { banner.innerHTML = ''; banner.style.display = 'none'; }
    }

    // =====================================================================
    // Phase 1: Manager Field Team
    // =====================================================================

    var fieldTeamMap = null;
    var fieldTeamMapMarkers = [];

    function initFieldTeamMap() {
      var mapEl = document.getElementById('fo-fieldteam-map');
      if (!mapEl || !window.L) return;
      if (fieldTeamMap) return; // already initialised
      fieldTeamMap = window.L.map(mapEl, { zoomControl: true, attributionControl: false });
      window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; OpenStreetMap contributors'
      }).addTo(fieldTeamMap);
      fieldTeamMap.setView([20.5937, 78.9629], 5); // India centre default
    }

    function fieldTeamAvailabilityColor(av) {
      return {
        on_field_work: 'var(--fo-green)',
        at_site: 'var(--fo-green)',
        available: 'var(--fo-blue)',
        assigned: 'var(--fo-orange)',
        busy: 'var(--fo-red)',
        offline: 'var(--fo-muted)',
        location_unavailable: 'var(--fo-muted)',
        unavailable: 'var(--fo-muted)',
        unknown: 'var(--fo-border-control)'
      }[av] || 'var(--fo-muted)';
    }

    function plotFieldTeamOnMap(team) {
      if (!fieldTeamMap || !window.L) return;
      fieldTeamMapMarkers.forEach(function (m) { fieldTeamMap.removeLayer(m); });
      fieldTeamMapMarkers = [];
      var bounds = [];

      team.forEach(function (emp) {
        var lat = parseFloat((emp.tracking && emp.tracking.last_lat) || '');
        var lng = parseFloat((emp.tracking && emp.tracking.last_lng) || '');
        if (!Number.isFinite(lat) || !Number.isFinite(lng) || lat < -90 || lat > 90 || lng < -180 || lng > 180) return;

        var av = emp.availability || 'unknown';
        var color = fieldTeamAvailabilityColor(av);
        var avLabel = { available: 'Available', assigned: 'Assigned', on_field_work: 'On Field Work', at_site: 'At Site', busy: 'Busy', offline: 'Offline', location_unavailable: 'Location unavailable', unavailable: 'Unavailable', unknown: 'Unknown' }[av] || av;
        var icon = window.L.divIcon({
          html: '<div class="fieldops-map-agent-marker" style="--fieldops-marker:' + color + '"></div>',
          className: '',
          iconSize: [20, 20],
          iconAnchor: [10, 10]
        });

        var ageText = '';
        var freshness = (emp.tracking && emp.tracking.freshness_label) ? String(emp.tracking.freshness_label) : '';
        if (freshness) {
          ageText = freshness;
        } else if (emp.tracking && (emp.tracking.location_age_seconds || emp.tracking.location_age_seconds === 0)) {
          var ageSec = parseInt(emp.tracking.location_age_seconds, 10);
          if (!isFinite(ageSec) || ageSec < 0 || ageSec > 172800) {
            ageText = 'Unknown';
          } else if (ageSec <= 20) {
            ageText = 'Live';
          } else if (ageSec < 60) {
            ageText = 'updated ' + ageSec + ' sec ago';
          } else {
            ageText = 'updated ' + Math.floor(ageSec / 60) + ' min ago';
          }
        }

        var popup = document.createElement('div');
        popup.className = 'fieldops-map-popup';
        var name = document.createElement('strong');
        name.textContent = emp.display_name || '-';
        popup.appendChild(name);
        if (emp.employee_code) {
          var code = document.createElement('small');
          code.textContent = emp.employee_code;
          popup.appendChild(code);
        }
        var status = document.createElement('span');
        status.className = 'fieldops-map-popup-status';
        status.style.setProperty('--fieldops-marker', color);
        status.textContent = avLabel;
        popup.appendChild(status);
        var locLine = document.createElement('small');
        var presenceType = (emp.tracking && emp.tracking.presence_type) ? String(emp.tracking.presence_type).replace('_', ' ') : 'field presence';
        locLine.textContent = (ageText ? ageText + ' · ' : '') + presenceType;
        popup.appendChild(locLine);
        if (emp.current_assignment && emp.current_assignment.title) {
          var current = document.createElement('small');
          current.textContent = emp.current_assignment.title;
          popup.appendChild(current);
        } else {
          var none = document.createElement('small');
          none.textContent = 'No active assignment';
          popup.appendChild(none);
        }
        var assignButton = document.createElement('button');
        assignButton.type = 'button';
        assignButton.className = 'fieldops-btn primary fieldops-map-assign-btn';
        assignButton.textContent = 'Assign Work';
        assignButton.addEventListener('click', function () {
          openAssignFromTeam(parseInt(emp.id || 0, 10), emp.display_name || '');
        });
        popup.appendChild(assignButton);

        var marker = window.L.marker([lat, lng], { icon: icon }).bindPopup(popup).addTo(fieldTeamMap);
        fieldTeamMapMarkers.push(marker);
        bounds.push([lat, lng]);
      });

      if (bounds.length > 0) {
        fieldTeamMap.fitBounds(bounds, { padding: [40, 40], maxZoom: 14 });
      }
      window.setTimeout(function () { if (fieldTeamMap) fieldTeamMap.invalidateSize(); }, 100);
    }

    function loadFieldTeam() {
      var container = document.getElementById('fo-fieldteam-list');
      if (!container || !endpoints.fieldTeam) return;
      container.innerHTML = '<div class="fieldops-empty">Loading field team&hellip;</div>';
      initFieldTeamMap();
      fetch(endpoints.fieldTeam, { credentials: 'same-origin', cache: 'no-store' })
        .then(function (r) { return r.json(); })
        .then(function (result) {
          if (!result || !result.success) {
            container.innerHTML = '<div class="fieldops-empty">' + escapeHtml((result && result.message) || 'Unable to load field team.') + '</div>';
            return;
          }
          var team = (result.data && result.data.field_team) || [];
          if (!team.length) {
            container.innerHTML = '<div class="fieldops-empty">No field employees configured. Enable employees for Field Operations from Field Profiles.</div>';
            return;
          }
          container.innerHTML = team.map(renderFieldTeamCard).join('');
          if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons({ nodes: [container] });
          }
          plotFieldTeamOnMap(team);
        })
        .catch(function () {
          container.innerHTML = '<div class="fieldops-empty">Unable to load field team. Check your connection and try again.</div>';
        });
    }

    function renderFieldTeamCard(emp) {
      var av = emp.availability || 'available';
      var avLabel = { available: 'Available', assigned: 'Assigned', on_field_work: 'On Field Work', at_site: 'At Site', busy: 'Busy', offline: 'Offline', location_unavailable: 'Location unavailable', unavailable: 'Unavailable' }[av] || av;
      var avClass = { available: 'success', assigned: 'info', on_field_work: 'warning', at_site: 'success', busy: 'warning', offline: 'neutral', location_unavailable: 'danger', unavailable: 'danger' }[av] || 'neutral';
      var assignmentHtml = '';
      if (emp.current_assignment) {
        var ca = emp.current_assignment;
        assignmentHtml = '<div class="fieldops-work-meta-item"><span>Current</span><strong>' + escapeHtml(ca.title || 'Unnamed') + '</strong></div>';
        if (ca.site_name) {
          assignmentHtml += '<div class="fieldops-work-meta-item"><span>Site</span><strong>' + escapeHtml(ca.site_name) + '</strong></div>';
        }
        if (ca.work_started_at) {
          assignmentHtml += '<div class="fieldops-work-meta-item"><span>Work Started</span><strong>' + escapeHtml(ca.work_started_at) + '</strong></div>';
        }
      }
      var trackingHtml = '';
      if (emp.tracking) {
        var locLabel = emp.tracking.freshness_label || 'No location';
        var cardLat = parseFloat(emp.tracking.last_lat);
        var cardLng = parseFloat(emp.tracking.last_lng);
        var hasCardLocation = Number.isFinite(cardLat) && Number.isFinite(cardLng)
          && cardLat >= -90 && cardLat <= 90 && cardLng >= -180 && cardLng <= 180;
        var locStr = hasCardLocation
          ? locLabel + ' (' + cardLat.toFixed(4) + ',' + cardLng.toFixed(4) + ')'
          : locLabel;
        trackingHtml = '<div class="fieldops-work-meta-item"><span>Location</span><strong>' + escapeHtml(locStr) + '</strong></div>';
      }
      return '<article class="fieldops-work-card">' +
        '<div class="fieldops-work-card-head">' +
        '<div class="fieldops-work-card-title"><strong>' + escapeHtml(emp.display_name || '-') + '</strong><small>' + escapeHtml(emp.employee_code || '') + '</small></div>' +
        '<span class="fieldops-badge ' + avClass + '">' + escapeHtml(avLabel) + '</span>' +
        '</div>' +
        '<div class="fieldops-work-card-body">' +
        '<div class="fieldops-work-meta">' + assignmentHtml + trackingHtml + '</div>' +
        '</div>' +
        '<div class="fieldops-work-actions">' +
        '<button type="button" class="fieldops-btn primary" data-fo-assign-employee="' + (emp.id || 0) + '"><i data-lucide="plus"></i>Assign Work</button>' +
        '</div>' +
        '</article>';
    }

    function openAssignFromTeam(employeeId, empName) {
      employeeId = parseInt(employeeId, 10);
      openDrawer('assignment');
      // Pre-select employee in the assignment form.
      var form = root.querySelector('[data-fieldops-form="assignment"]');
      if (!form) return;
      var empSelect = form.querySelector('[name="employee_user_id"]');
      if (empSelect) {
        empSelect.value = employeeId;
        // Highlight the selected employee so manager sees who is pre-filled.
        var lbl = form.querySelector('[data-fieldops-preselect-label]');
        if (lbl && empName) lbl.textContent = 'Pre-selected: ' + empName;
      }
    }

    function openCompletionDrawer(assignmentId, desiredDayAction) {
      assignmentId = parseInt(assignmentId, 10);
      var assignment = assignmentById(config, assignmentId);
      if (!assignment) {
        toast('Assignment not found in current page data. Reload and try again.');
        return;
      }
      completionState = { assignmentId: assignmentId, assignment: assignment };
      var title = root.querySelector('[data-fieldops-completion-title]');
      var subtitle = root.querySelector('[data-fieldops-completion-subtitle]');
      var form = root.querySelector('[data-fieldops-completion-form]');
      if (title) title.textContent = assignment.title || 'Field assignment';
      if (subtitle) subtitle.textContent = (assignment.assignment_no || '') + ' · ' + (assignment.site_name || assignment.destination_address || 'Destination not set');
      if (form) form.reset();
      var dayAction = root.querySelector('[data-fieldops-day-action]');
      if (dayAction && desiredDayAction) dayAction.value = desiredDayAction;
      var workDate = root.querySelector('[data-fieldops-work-date]');
      if (workDate) workDate.value = localDateOnly();
      openDrawer('completion');
    }

    function submitCompletionForm() {
      if (!completionState.assignmentId) {
        toast('No assignment selected for completion.');
        return;
      }
      var form = root.querySelector('[data-fieldops-completion-form]');
      var payload = form ? formPayload(form) : {};
      payload.completion_state = payload.completion_state || 'completed';
      payload.issue_reason = payload.issue_reason || 'none';
      payload.manager_review_required = payload.manager_review_required || 'auto';
      payload.day_action = payload.day_action || 'continue_tomorrow';
      payload.work_date = payload.work_date || localDateOnly();
      payload.employee_notes = payload.employee_notes || '';
      payload.issue_notes = payload.issue_notes || '';
      payload.delay_minutes = payload.delay_minutes || '0';
      endWork(completionState.assignmentId, payload);
    }

    function uploadProof(assignmentId) {
      var assignment = assignmentById(config, assignmentId);
      var input = root.querySelector('[data-fieldops-proof-file]');
      if (!assignment || !input) return;
      input.value = '';
      input.onchange = function () {
        var file = input.files && input.files[0] ? input.files[0] : null;
        if (!file) return;
        if (!assignment.tracking_session_id && !(activeClient && activeClient.state && activeClient.state.sessionId)) {
          toast('Start tracking first, then upload proof.');
          return;
        }
        if (!endpoints.proofUpload) {
          toast('Proof uploader is not available.');
          return;
        }
        var csrf = currentCsrf();
        var body = new FormData();
        body.append('proof', file);
        body.append('assignment_id', String(assignment.id));
        body.append('proof_type', 'site_photo');
        body.append('captured_at_device', mysqlNow());
        if (csrf.tokenName && csrf.hash) body.append(csrf.tokenName, csrf.hash);
        var headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        if (csrf.hash) {
          headers[csrf.headerName || 'X-CSRF-TOKEN'] = csrf.hash;
          headers['X-CSRF-TOKEN'] = csrf.hash;
        }
        fetch(endpoints.proofUpload, { method: 'POST', credentials: 'same-origin', headers: headers, body: body }).then(parseJsonResponse).then(function (json) {
          return json.data !== undefined ? json.data : json;
        }).then(function (result) {
          var proofId = Number((result && result.proof_id) || (result && result.data && (result.data.proof_id || result.data.id)) || 0);
          if (!(proofId > 0)) throw new Error('Proof upload did not return a verified proof id.');
          return postJson(endpoints.proofUploaded, { assignment_id: assignment.id, proof_id: proofId });
        }).then(function () {
          toast('Proof uploaded and linked to assignment.');
        }).catch(function (error) {
          toast(error.message || 'Proof upload failed.');
        });
      };
      input.click();
    }


    function renderAssignmentDayRecords(assignment) {
      var days = Array.isArray(assignment.day_records) ? assignment.day_records : [];
      if (!days.length) {
        return '<div class="fieldops-detail-section"><h4><i data-lucide="calendar-days"></i> Day-wise Sessions</h4><p>No day-wise session records yet. They are created when the employee starts/stops each day.</p></div>';
      }
      var html = '<div class="fieldops-detail-section"><h4><i data-lucide="calendar-days"></i> Day-wise Sessions</h4><div class="fieldops-review-list">';
      days.forEach(function (day) {
        var input = day.employee_input || {};
        var tracking = day.tracking_summary || {};
        var status = textValue(day.day_status, 'planned').replace(/_/g, ' ');
        var action = textValue(day.day_action || input.day_action, 'continue tomorrow').replace(/_/g, ' ');
        var message = 'Session #' + textValue(day.tracking_session_id, '-') + ' · ' + textValue(day.work_review_status || day.evidence_status, 'work evidence pending').replace(/_/g, ' ') + ' · ' + action;
        if (tracking.point_count || tracking.work_minutes) {
          message += ' · GPS ' + textValue(tracking.point_count, '0') + ' point(s), ' + textValue(tracking.work_minutes, '0') + ' min';
        }
        html += '<div class="fieldops-review-item"><span class="fieldops-review-dot ' + badgeClass(status) + '"><i data-lucide="calendar-check"></i></span><div><strong>' + escapeHtml(textValue(day.assignment_date, 'Field day') + ' · ' + status) + '</strong><span>' + escapeHtml(message) + '</span></div></div>';
      });
      html += '</div></div>';
      return html;
    }

    function renderWorkEvidenceSummary(assignment) {
      var status = textValue(assignment.work_evidence_status, 'not reviewed').replace(/_/g, ' ');
      var reason = textValue(assignment.recommendation_reason, 'Field Operations evidence has not been evaluated yet.');
      var snapshot = policySnapshot(assignment);
      var issues = Array.isArray(snapshot.issues) ? snapshot.issues : [];
      var html = '<div class="fieldops-detail-section"><h4><i data-lucide="badge-check"></i> Work Evidence</h4>';
      html += '<p><strong>Status:</strong> ' + escapeHtml(status) + '<br>' + escapeHtml(reason) + '</p>';
      if (issues.length) {
        html += '<div class="fieldops-review-list">';
        issues.slice(0, 8).forEach(function (issue) {
          html += '<div class="fieldops-review-item"><span class="fieldops-review-dot warning"><i data-lucide="alert-triangle"></i></span><div><strong>' + escapeHtml(textValue(issue.code, 'work issue').replace(/_/g, ' ')) + '</strong><span>' + escapeHtml(textValue(issue.message, 'Review required.')) + '</span></div></div>';
        });
        html += '</div>';
      }
      html += '</div>';
      return html;
    }

    function archiveAssignment(assignmentId) {
      assignmentId = parseInt(assignmentId, 10);
      if (!assignmentId || !endpoints.archiveAssignment) {
        toast('Archive endpoint is not configured.');
        return;
      }
      var ok = window.confirm('Move this finished assignment to Archive? Route, proof, work review, and tracking evidence will be preserved.');
      if (!ok) return;
      postJson(endpoints.archiveAssignment, { assignment_id: assignmentId, reason: 'Archived from Field Operations history.' }).then(function (result) {
        toast((result && result.message) || 'Assignment archived.');
        reload();
      }).catch(function (error) {
        toast(error.message || 'Unable to archive assignment.');
      });
    }

    function restoreAssignment(assignmentId) {
      assignmentId = parseInt(assignmentId, 10);
      if (!assignmentId || !endpoints.restoreAssignment) {
        toast('Restore endpoint is not configured.');
        return;
      }
      postJson(endpoints.restoreAssignment, { assignment_id: assignmentId }).then(function (result) {
        toast((result && result.message) || 'Assignment restored.');
        reload();
      }).catch(function (error) {
        toast(error.message || 'Unable to restore assignment.');
      });
    }

    // ---- Reassign unstarted work to another employee (manager / HR) ----
    var reassignState = { id: 0, busy: false, candidates: [], selected: 0 };

    function fieldWorkCanReassign(assignment) {
      var access = config.access || {};
      if (!access.can_reassign || !assignment) return false;
      if (['draft', 'assigned', 'accepted'].indexOf(String(assignment.status || '')) < 0) return false;
      if (assignment.tracking_session_id || assignment.archived_at || assignment.check_in_at || Number(assignment.proof_count || 0) > 0) return false;
      var me = parseInt((config.context && config.context.hrms_user_id) || 0, 10);
      if (!access.can_manage && me && parseInt(assignment.employee_user_id || 0, 10) === me) return false;
      return true;
    }

    function closeReassign() {
      var modal = root.querySelector('[data-fo-reassign-modal]');
      if (modal && modal.parentNode) modal.parentNode.removeChild(modal);
      reassignState = { id: 0, busy: false, candidates: [], selected: 0, returnFocus: reassignState.returnFocus };
      document.removeEventListener('keydown', reassignKeydown, true);
      if (reassignState.returnFocus && reassignState.returnFocus.focus) {
        try { reassignState.returnFocus.focus(); } catch (e) {}
      }
    }

    function reassignKeydown(event) {
      if (event.key === 'Escape') {
        event.stopPropagation();
        closeReassign();
      }
    }

    function reassignAssignmentTitle(assignmentId) {
      var a = assignmentById(config, assignmentId) || (typeof selectedFieldWork !== 'undefined' && selectedFieldWork && parseInt(selectedFieldWork.id, 10) === assignmentId ? selectedFieldWork : null);
      if (!a && Array.isArray(config.fieldWorkItems)) {
        for (var i = 0; i < config.fieldWorkItems.length; i += 1) {
          if (parseInt((config.fieldWorkItems[i] || {}).id, 10) === assignmentId) { a = config.fieldWorkItems[i]; break; }
        }
      }
      return a || {};
    }

    function reassignCandidateHtml(c) {
      var load = c.open_count > 0 ? (c.open_count + ' open') : 'No open work';
      if (c.on_date_count > 0) load += ' · ' + c.on_date_count + ' on this date';
      var name = String(c.display_name || 'Employee');
      var initials = name.split(/\s+/).filter(Boolean).slice(0, 2).map(function (p) { return p.charAt(0).toUpperCase(); }).join('') || '?';
      return '<label class="fo2-pick" data-fo-reassign-option data-name="' + escapeHtml(name.toLowerCase() + ' ' + String(c.employee_code || '').toLowerCase()) + '">' +
        '<input type="radio" name="fo-reassign-target" value="' + escapeHtml(c.id) + '">' +
        '<span class="fo2-pick-avatar" aria-hidden="true">' + escapeHtml(initials) + '</span>' +
        '<span class="fo2-pick-copy"><strong>' + escapeHtml(name) + (c.is_self ? ' (you)' : '') + '</strong><small>' + escapeHtml((c.employee_code ? c.employee_code + ' · ' : '') + load) + '</small></span>' +
        '</label>';
    }

    function renderReassign(data) {
      var modal = root.querySelector('[data-fo-reassign-modal]');
      if (!modal) return;
      var a = reassignAssignmentTitle(reassignState.id);
      var body = modal.querySelector('[data-fo-reassign-body]');
      var foot = modal.querySelector('[data-fo-reassign-foot]');
      var summary = '<div class="fo2-modal-summary"><strong>' + escapeHtml(a.title || 'Field assignment') + '</strong><span>' +
        escapeHtml([a.assignment_no, a.employee_name ? 'Currently ' + a.employee_name : '', a.assignment_date].filter(Boolean).join(' · ')) + '</span></div>';
      if (!data.can_reassign) {
        body.innerHTML = summary + '<div class="fo2-note is-warning"><i data-lucide="info"></i><span>' + escapeHtml(data.block_reason || 'This work cannot be reassigned.') + '</span></div>';
        foot.innerHTML = '<button type="button" class="fieldops-btn" data-fo-reassign-close>Close</button>';
      } else if (!data.candidates || !data.candidates.length) {
        body.innerHTML = summary + '<div class="fo2-note is-warning"><i data-lucide="info"></i><span>There is nobody else you can hand this work to. Only active employees enabled for Field Operations are listed.</span></div>';
        foot.innerHTML = '<button type="button" class="fieldops-btn" data-fo-reassign-close>Close</button>';
      } else {
        reassignState.candidates = data.candidates;
        body.innerHTML = summary +
          '<div class="fo2-field"><span class="fo2-label">Hand this work to</span>' +
          (data.candidates.length > 6 ? '<input type="search" class="fo2-input" data-fo-reassign-search placeholder="Search employee" aria-label="Search employees">' : '') +
          '<div class="fo2-picklist" role="radiogroup" aria-label="Employees" data-fo-reassign-list>' + data.candidates.map(reassignCandidateHtml).join('') + '</div></div>' +
          '<label class="fo2-field"><span class="fo2-label">Reason <em>(optional)</em></span><textarea class="fo2-input" rows="2" maxlength="300" data-fo-reassign-reason placeholder="For example: agent on leave, closer to the site"></textarea></label>' +
          '<div class="fo2-note"><i data-lucide="info"></i><span>The new employee will see this under My Field Work. Work that has already started cannot be moved.</span></div>';
        foot.innerHTML = '<button type="button" class="fieldops-btn" data-fo-reassign-close>Cancel</button><button type="button" class="fieldops-btn primary" data-fo-reassign-submit disabled>Reassign</button>';
      }
      if (window.lucide && typeof window.lucide.createIcons === 'function') {
        try { window.lucide.createIcons({ root: modal }); } catch (e) { try { window.lucide.createIcons(); } catch (ignore) {} }
      }
      var first = modal.querySelector('input,textarea,button');
      if (first && first.focus) first.focus();
    }

    function openReassign(assignmentId, trigger) {
      assignmentId = parseInt(assignmentId, 10);
      if (!assignmentId || !endpoints.reassignCandidates || !endpoints.reassignAssignment) {
        toast('Reassigning work is not available on this page.');
        return;
      }
      closeReassign();
      reassignState = { id: assignmentId, busy: false, candidates: [], selected: 0, returnFocus: trigger || null };
      var modal = document.createElement('div');
      modal.className = 'fo2-modal';
      modal.setAttribute('data-fo-reassign-modal', '');
      modal.innerHTML = '<div class="fo2-modal-backdrop" data-fo-reassign-close></div>' +
        '<section class="fo2-modal-card" role="dialog" aria-modal="true" aria-labelledby="fo2ReassignTitle">' +
        '<header><div><span class="fo2-kicker">Field Work</span><h3 id="fo2ReassignTitle">Reassign work</h3></div><button type="button" class="fo2-icon-btn" data-fo-reassign-close aria-label="Close"><i data-lucide="x"></i></button></header>' +
        '<div class="fo2-modal-body" data-fo-reassign-body><div class="fo2-note"><i data-lucide="loader"></i><span>Loading employees…</span></div></div>' +
        '<footer data-fo-reassign-foot></footer></section>';
      root.appendChild(modal);
      document.addEventListener('keydown', reassignKeydown, true);
      if (window.lucide && typeof window.lucide.createIcons === 'function') {
        try { window.lucide.createIcons({ root: modal }); } catch (e) {}
      }
      getJson(endpoints.reassignCandidates, { assignment_id: assignmentId }).then(function (result) {
        if (reassignState.id !== assignmentId) return;
        renderReassign(result.data || {});
      }).catch(function (error) {
        if (reassignState.id !== assignmentId) return;
        var body = modal.querySelector('[data-fo-reassign-body]');
        if (body) body.innerHTML = '<div class="fo2-note is-warning"><i data-lucide="info"></i><span>' + escapeHtml(error.message || 'Unable to load reassignment options.') + '</span></div>';
        var foot = modal.querySelector('[data-fo-reassign-foot]');
        if (foot) foot.innerHTML = '<button type="button" class="fieldops-btn" data-fo-reassign-close>Close</button>';
      });
    }

    function submitReassign() {
      if (reassignState.busy || !reassignState.id || !reassignState.selected) return;
      var modal = root.querySelector('[data-fo-reassign-modal]');
      if (!modal) return;
      var reasonEl = modal.querySelector('[data-fo-reassign-reason]');
      var btn = modal.querySelector('[data-fo-reassign-submit]');
      reassignState.busy = true;
      if (btn) { btn.disabled = true; btn.textContent = 'Reassigning…'; }
      postJson(endpoints.reassignAssignment, {
        assignment_id: reassignState.id,
        employee_user_id: reassignState.selected,
        reason: reasonEl ? reasonEl.value : ''
      }).then(function (result) {
        toast((result && result.message) || 'Work reassigned.');
        reassignState.returnFocus = null;
        closeReassign();
        reload();
      }).catch(function (error) {
        reassignState.busy = false;
        if (btn) { btn.disabled = false; btn.textContent = 'Reassign'; }
        toast(error.message || 'Unable to reassign this work.');
      });
    }

    root.addEventListener('click', function (event) {
      var open = event.target.closest('[data-fo-reassign]');
      if (open && root.contains(open)) {
        event.preventDefault();
        event.stopPropagation();
        openReassign(open.getAttribute('data-fo-reassign'), open);
        return;
      }
      if (event.target.closest('[data-fo-reassign-close]')) {
        event.preventDefault();
        closeReassign();
        return;
      }
      if (event.target.closest('[data-fo-reassign-submit]')) {
        event.preventDefault();
        submitReassign();
      }
    }, true);

    root.addEventListener('change', function (event) {
      var radio = event.target.closest && event.target.closest('input[name="fo-reassign-target"]');
      if (!radio) return;
      reassignState.selected = parseInt(radio.value, 10) || 0;
      root.querySelectorAll('[data-fo-reassign-option]').forEach(function (opt) {
        opt.classList.toggle('is-selected', !!opt.querySelector('input:checked'));
      });
      var submit = root.querySelector('[data-fo-reassign-submit]');
      if (submit) submit.disabled = !reassignState.selected;
    });

    root.addEventListener('input', function (event) {
      var search = event.target.closest && event.target.closest('[data-fo-reassign-search]');
      if (!search) return;
      var term = String(search.value || '').toLowerCase().trim();
      root.querySelectorAll('[data-fo-reassign-option]').forEach(function (opt) {
        opt.hidden = term !== '' && String(opt.getAttribute('data-name') || '').indexOf(term) < 0;
      });
    });

    var reviewState = { assignmentId: 0, assignment: null, routeSummary: null };
    var completionState = { assignmentId: 0, assignment: null };

    function formatMeters(value) {
      var n = parseFloat(value || 0);
      if (!isFinite(n) || n <= 0) return '0 m';
      if (n >= 1000) return (n / 1000).toFixed(n >= 10000 ? 0 : 1).replace(/\.0$/, '') + ' km';
      return Math.round(n) + ' m';
    }

    function formatDuration(seconds) {
      var n = parseInt(seconds || 0, 10);
      if (!isFinite(n) || n <= 0) return '—';
      var minutes = Math.round(n / 60);
      if (minutes >= 60) {
        var h = Math.floor(minutes / 60);
        var m = minutes % 60;
        return h + 'h' + (m ? ' ' + m + 'm' : '');
      }
      return minutes + 'm';
    }

    function safeList(items, emptyText) {
      if (!Array.isArray(items) || !items.length) {
        return '<div class="fieldops-empty">' + escapeHtml(emptyText || 'No records found.') + '</div>';
      }
      return items.map(function (item) {
        var level = item.level === 'success' ? 'success' : (item.level === 'warning' ? 'warning' : '');
        var title = textValue(item.title || item.code || item.type, 'Evidence item').replace(/_/g, ' ');
        var msg = textValue(item.message, '');
        var at = textValue(item.at, '');
        return '<div class="fieldops-review-item"><span class="fieldops-review-dot ' + level + '"><i data-lucide="' + (level === 'warning' ? 'alert-triangle' : (level === 'success' ? 'check' : 'circle')) + '"></i></span><div><strong>' + escapeHtml(title) + '</strong><span>' + escapeHtml((at ? at + ' — ' : '') + msg) + '</span></div></div>';
      }).join('');
    }

    function parseJsonMaybe(value) {
      if (!value) return {};
      if (typeof value === 'object') return value;
      try { return JSON.parse(String(value)); } catch (ignore) { return {}; }
    }

    function assignmentEventsByType(assignment, type) {
      var events = Array.isArray(assignment.events) ? assignment.events : [];
      return events.filter(function (event) { return String(event.event_type || '') === type; });
    }

    function latestEmployeeCompletionPayload(assignment) {
      var events = assignmentEventsByType(assignment, 'tracking_stopped');
      if (!events.length) return {};
      var latest = events[events.length - 1] || {};
      var payload = parseJsonMaybe(latest.payload_json || latest.payload || {});
      payload._event_at = latest.created_at || latest.event_at || '';
      payload._message = latest.event_message || '';
      return payload;
    }

    function reviewStatusText(summary) {
      summary = summary || {};
      if (summary.review_status === 'clean') return 'Clean / auto-ready';
      if (summary.destination_reached) return 'Reached destination';
      return 'Needs manager review';
    }

    function employeeInputHtml(assignment) {
      var payload = latestEmployeeCompletionPayload(assignment);
      var reason = payload.issue_reason || 'none';
      var completion = payload.completion_state || 'not submitted';
      var delay = payload.delay_minutes || '0';
      var employeeNotes = payload.employee_notes || '';
      var issueNotes = payload.issue_notes || '';
      var rows = [
        {title: 'Completion state', message: completion, icon: 'square-check-big', level: completion === 'completed' ? 'success' : 'warning'},
        {title: 'Issue / delay reason', message: reason === 'none' ? 'No issue reported' : reason.replace(/_/g, ' '), icon: reason === 'none' ? 'check' : 'message-square-warning', level: reason === 'none' ? 'success' : 'warning'},
        {title: 'Delay minutes', message: String(delay || '0'), icon: 'timer', level: parseInt(delay || '0', 10) > 0 ? 'warning' : 'success'},
        {title: 'Employee notes', message: employeeNotes || 'No completion note entered by employee.', icon: 'file-text', level: employeeNotes ? '' : 'warning'},
        {title: 'Issue explanation', message: issueNotes || 'No issue explanation entered.', icon: 'message-square-more', level: issueNotes ? 'warning' : ''}
      ];
      return rows.map(function (row) {
        return '<div class="fieldops-review-item"><span class="fieldops-review-dot ' + (row.level || '') + '"><i data-lucide="' + row.icon + '"></i></span><div><strong>' + escapeHtml(row.title) + '</strong><span>' + escapeHtml(row.message) + '</span></div></div>';
      }).join('');
    }

    function policySnapshot(assignment) {
      var snapshot = assignment.work_policy_snapshot || parseJsonMaybe(assignment.work_policy_snapshot_json || {});
      return snapshot && typeof snapshot === 'object' ? snapshot : {};
    }

    function policySnapshotHtml(assignment, routeSummary) {
      var policy = policySnapshot(assignment);
      var policyBody = policy.policy || {};
      var tracking = policy.tracking_summary || (routeSummary && routeSummary.summary ? routeSummary.summary : {});
      var issues = Array.isArray(policy.issues) ? policy.issues : [];
      var autoResolved = !!policy.auto_resolved || String(assignment.work_evidence_status || '') === 'auto_resolved';
      var rows = [
        {title: 'Policy result', message: autoResolved ? 'Clean evidence auto-resolved' : 'Manager review required', icon: autoResolved ? 'badge-check' : 'shield-alert', level: autoResolved ? 'success' : 'warning'},
        {title: 'GPS gap', message: String(tracking.max_gps_gap_minutes || 0) + ' minutes max gap', icon: 'activity', level: parseInt(tracking.max_gps_gap_minutes || 0, 10) > parseInt(policyBody.gps_gap_grace_minutes || 30, 10) ? 'warning' : 'success'},
        {title: 'Work minutes', message: String(tracking.work_minutes || 0) + ' minutes tracked', icon: 'timer', level: 'success'},
        {title: 'Destination', message: tracking.destination_reached ? 'Reached destination radius' : 'Not confirmed / needs review', icon: 'crosshair', level: tracking.destination_reached ? 'success' : 'warning'},
        {title: 'Proof', message: String(tracking.proof_count || assignment.proof_count || 0) + ' proof item(s)', icon: 'image', level: parseInt(tracking.proof_count || assignment.proof_count || 0, 10) > 0 ? 'success' : 'warning'}
      ];
      var html = rows.map(function (row) {
        return '<div class="fieldops-review-item"><span class="fieldops-review-dot ' + (row.level || '') + '"><i data-lucide="' + row.icon + '"></i></span><div><strong>' + escapeHtml(row.title) + '</strong><span>' + escapeHtml(row.message) + '</span></div></div>';
      }).join('');
      if (issues.length) {
        html += '<div class="fieldops-review-list" style="margin-top:.75rem;">' + issues.map(function (issue) {
          return '<div class="fieldops-review-item"><span class="fieldops-review-dot warning"><i data-lucide="alert-triangle"></i></span><div><strong>' + escapeHtml(String(issue.code || 'exception').replace(/_/g, ' ')) + '</strong><span>' + escapeHtml(issue.message || '') + '</span></div></div>';
        }).join('') + '</div>';
      }
      return html;
    }


    function stopReviewPlayback() {
      if (reviewPlaybackTimer) {
        window.clearInterval(reviewPlaybackTimer);
        reviewPlaybackTimer = null;
      }
      var playBtn = root.querySelector('[data-fieldops-route-time-play]');
      if (playBtn) playBtn.textContent = 'Play';
    }

    function clearReviewMap() {
      stopReviewPlayback();
      if (reviewMap) {
        try { reviewMap.remove(); } catch (e) {}
      }
      reviewMap = null;
      reviewMapLayers = [];
      reviewPlaybackMarker = null;
      reviewRouteInspectorPoints = [];
    }

    function reviewPoint(point) {
      return normalizeRoutePoint(point || {});
    }

    function addReviewLayer(layer) {
      if (!reviewMap || !layer) return;
      try { layer.addTo(reviewMap); reviewMapLayers.push(layer); } catch (e) {}
      try { if (typeof layer.bringToFront === 'function') layer.bringToFront(); } catch (e) {}
    }

    function formatRouteInspectorTime(value) {
      var raw = String(value || '').trim();
      if (!raw) return 'Time not recorded';
      var normalized = raw.indexOf('T') >= 0 ? raw : raw.replace(' ', 'T');
      var parsed = new Date(normalized);
      if (!isNaN(parsed.getTime())) {
        return parsed.toLocaleString([], { year: 'numeric', month: 'short', day: '2-digit', hour: '2-digit', minute: '2-digit', second: '2-digit' });
      }
      return raw;
    }

    function formatRouteInspectorSpeed(value) {
      var speed = parseFloat(value);
      if (!isFinite(speed) || speed < 0) return 'Not captured';
      return Math.round(speed * 3.6) + ' km/h';
    }

    function routeInspectorDistanceLabel(index, points) {
      if (!points || !points.length || index <= 0) return '0 m';
      if (points[index] && points[index].routeCumulative != null) return formatMeters(Number(points[index].routeCumulative));
      var distance = 0;
      for (var i = 1; i <= index && i < points.length; i++) {
        if (points[i].routeBreak) continue;
        try { distance += reviewMap.distance(points[i - 1].latlng, points[i].latlng); } catch (e) {}
      }
      return formatMeters(distance);
    }

    function trackingRouteSegments(points, normalizer) {
      var segments=[], segment=[];
      (Array.isArray(points)?points:[]).forEach(function(p){
        if(p.route_break_before && segment.length){segments.push(segment);segment=[];}
        var coord=normalizer(p); if(coord) segment.push(coord);
      });
      if(segment.length)segments.push(segment);
      return segments.filter(function(seg){return seg.length>=2;});
    }
    function normalizeGpsCheckpoint(point, index) {
      point = point || {};
      var normalized = reviewPoint(point);
      if (!normalized) return null;
      return {
        index: index,
        latlng: normalized,
        id: point.id || point.point_id || '',
        label: point.label || ('GPS checkpoint #' + (index + 1)),
        time: point.time || point.captured_at_device || point.received_at_server || '',
        accuracy: point.accuracy_meters,
        routeCumulative: point.route_cumulative_meters,
        routeBreak: point.route_break_before,
        speed: point.speed_mps,
        heading: point.heading,
        appState: point.app_state || '',
        validationStatus: point.validation_status || '',
        provider: point.provider || point.source || 'browser_gps'
      };
    }

    function routeCheckpointHtml(point, title, estimated) {
      point = point || {};
      var accuracy = point.accuracy !== undefined && point.accuracy !== null && point.accuracy !== '' ? Math.round(parseFloat(point.accuracy)) + ' m' : 'Not captured';
      var rows = [
        '<strong>' + escapeHtml(title || point.label || 'Travel checkpoint') + '</strong>',
        (estimated ? 'Nearest GPS time: ' : 'Exact GPS time: ') + escapeHtml(formatRouteInspectorTime(point.time)),
        'Accuracy: ' + escapeHtml(accuracy),
        'Speed: ' + escapeHtml(formatRouteInspectorSpeed(point.speed))
      ];
      if (point.appState) rows.push('App state: ' + escapeHtml(String(point.appState).replace(/_/g, ' ')));
      if (point.provider) rows.push('Source: ' + escapeHtml(String(point.provider).replace(/_/g, ' ')));
      return '<div class="fieldops-route-checkpoint-tooltip">' + rows.join('<br>') + '</div>';
    }

    function updateRouteTimeInspector(point, mode) {
      var box = root.querySelector('[data-fieldops-route-time-inspector]');
      if (!box || !point) return;
      var fields = {
        time: box.querySelector('[data-fieldops-route-time-value="time"]'),
        checkpoint: box.querySelector('[data-fieldops-route-time-value="checkpoint"]'),
        accuracy: box.querySelector('[data-fieldops-route-time-value="accuracy"]'),
        speed: box.querySelector('[data-fieldops-route-time-value="speed"]'),
        distance: box.querySelector('[data-fieldops-route-time-value="distance"]'),
        status: box.querySelector('[data-fieldops-route-time-value="status"]')
      };
      if (fields.time) fields.time.textContent = formatRouteInspectorTime(point.time);
      if (fields.checkpoint) fields.checkpoint.textContent = 'Point ' + (point.index + 1) + (point.id ? ' · #' + point.id : '');
      if (fields.accuracy) fields.accuracy.textContent = point.accuracy !== undefined && point.accuracy !== null && point.accuracy !== '' ? Math.round(parseFloat(point.accuracy)) + ' m' : 'Not captured';
      if (fields.speed) fields.speed.textContent = formatRouteInspectorSpeed(point.speed);
      if (fields.distance) fields.distance.textContent = routeInspectorDistanceLabel(point.index, reviewRouteInspectorPoints);
      if (fields.status) fields.status.textContent = mode === 'estimated' ? 'Nearest GPS checkpoint' : 'Exact GPS checkpoint';
    }

    function nearestReviewGpsPoint(latlng) {
      if (!reviewMap || !latlng || !reviewRouteInspectorPoints.length) return null;
      var best = null;
      reviewRouteInspectorPoints.forEach(function (point) {
        var distance = Infinity;
        try { distance = reviewMap.distance(latlng, point.latlng); } catch (e) {}
        if (!best || distance < best.distance) best = { point: point, distance: distance };
      });
      return best;
    }

    function setReviewPlaybackIndex(index) {
      if (!reviewMap || !reviewRouteInspectorPoints.length) return;
      index = Math.max(0, Math.min(reviewRouteInspectorPoints.length - 1, parseInt(index || 0, 10)));
      var point = reviewRouteInspectorPoints[index];
      if (!point) return;
      if (!reviewPlaybackMarker) {
        reviewPlaybackMarker = window.L.circleMarker(point.latlng, {
          radius: 9,
          color: '#ffffff',
          weight: 3,
          fillColor: '#0f172a',
          fillOpacity: 1,
          interactive: true
        }).addTo(reviewMap).bindPopup(routeCheckpointHtml(point, 'Timeline playback', false));
        reviewMapLayers.push(reviewPlaybackMarker);
      } else {
        try { reviewPlaybackMarker.setLatLng(point.latlng); } catch (e) {}
        try { reviewPlaybackMarker.setPopupContent(routeCheckpointHtml(point, 'Timeline playback', false)); } catch (e) {}
      }
      try { if (reviewPlaybackMarker.bringToFront) reviewPlaybackMarker.bringToFront(); } catch (e) {}
      updateRouteTimeInspector(point, 'exact');
      var slider = root.querySelector('[data-fieldops-route-time-slider]');
      if (slider) slider.value = String(index);
    }

    function bindRouteTimeInspectorControls() {
      var slider = root.querySelector('[data-fieldops-route-time-slider]');
      var playBtn = root.querySelector('[data-fieldops-route-time-play]');
      if (!slider || !playBtn || !reviewRouteInspectorPoints.length) return;
      slider.max = String(Math.max(0, reviewRouteInspectorPoints.length - 1));
      slider.value = '0';
      slider.addEventListener('input', function () {
        stopReviewPlayback();
        setReviewPlaybackIndex(slider.value);
      });
      playBtn.addEventListener('click', function () {
        if (reviewPlaybackTimer) {
          stopReviewPlayback();
          return;
        }
        playBtn.textContent = 'Pause';
        reviewPlaybackTimer = window.setInterval(function () {
          var current = parseInt(slider.value || '0', 10);
          var next = current + 1;
          if (next >= reviewRouteInspectorPoints.length) {
            stopReviewPlayback();
            return;
          }
          setReviewPlaybackIndex(next);
        }, 850);
      });
      setReviewPlaybackIndex(0);
    }

    function bindActualRouteHover(line) {
      if (!line || !reviewRouteInspectorPoints.length) return;
      try {
        line.on('mousemove click', function (event) {
          var nearest = nearestReviewGpsPoint(event.latlng);
          if (!nearest || !nearest.point) return;
          updateRouteTimeInspector(nearest.point, nearest.distance <= 35 ? 'exact' : 'estimated');
          try {
            line.bindTooltip(routeCheckpointHtml(nearest.point, nearest.distance <= 35 ? 'Nearest exact GPS checkpoint' : 'Estimated from nearest GPS checkpoint', nearest.distance > 35), { sticky: true, direction: 'top' }).openTooltip(event.latlng);
          } catch (e) {}
        });
      } catch (e) {}
    }

    function addGpsCheckpointMarkers(points) {
      if (!reviewMap || !Array.isArray(points) || !points.length) return;
      var maxMarkers = 180;
      var step = points.length > maxMarkers ? Math.ceil(points.length / maxMarkers) : 1;
      points.forEach(function (point, index) {
        if (index !== 0 && index !== points.length - 1 && index % step !== 0) return;
        var marker = window.L.circleMarker(point.latlng, {
          radius: index === 0 || index === points.length - 1 ? 5 : 3.5,
          color: '#ffffff',
          weight: 2,
          fillColor: '#16a34a',
          fillOpacity: 0.92,
          interactive: true
        }).bindTooltip(routeCheckpointHtml(point, 'Exact GPS checkpoint', false), { direction: 'top', sticky: true }).bindPopup(routeCheckpointHtml(point, 'Exact GPS checkpoint', false));
        addReviewLayer(marker);
      });
    }

    function renderReviewEvidenceMap(routeSummary) {
      var mapEl = root.querySelector('[data-fieldops-review-map]');
      if (!mapEl) return;
      if (!window.L) {
        mapEl.classList.add('is-empty');
        mapEl.textContent = 'Map library is not loaded. Route metrics are still available above.';
        return;
      }

      clearReviewMap();
      routeSummary = routeSummary || {};
      var planned = routeSummary.planned_route || {};
      var matchedActual = routeSummary.actual_route_matched || {};
      var actual = (matchedActual.is_road_matched && Array.isArray(matchedActual.points) && matchedActual.points.length >= 2) ? matchedActual : (routeSummary.actual_route || {});
      var actualLayerType = matchedActual.is_road_matched ? 'actual' : 'actual_raw';
      var source = reviewPoint(routeSummary.source || {});
      var destination = reviewPoint(routeSummary.destination || {});
      var boundsPoints = [];
      var plannedPoints = [];
      var actualPoints = [];
      var rawActualPoints = [];

      mapEl.classList.remove('is-empty');
      mapEl.textContent = '';

      if (source) boundsPoints.push(source);
      if (destination) boundsPoints.push(destination);
      if (Array.isArray(planned.points)) {
        planned.points.forEach(function (point) {
          var normalized = reviewPoint(point);
          if (normalized) {
            plannedPoints.push(normalized);
            boundsPoints.push(normalized);
          }
        });
      }
      if (plannedPoints.length < 2 && source && destination) {
        plannedPoints = [source, destination];
      }
      if (Array.isArray(actual.points)) {
        actual.points.forEach(function (point) {
          var normalized = reviewPoint(point);
          if (normalized) {
            actualPoints.push(normalized);
            boundsPoints.push(normalized);
          }
        });
      }
      if (routeSummary.actual_route && Array.isArray(routeSummary.actual_route.points)) {
        routeSummary.actual_route.points.forEach(function (point, index) {
          var checkpoint = normalizeGpsCheckpoint(point, index);
          if (checkpoint) {
            rawActualPoints.push(checkpoint);
            boundsPoints.push(checkpoint.latlng);
          }
        });
      }
      reviewRouteInspectorPoints = rawActualPoints;

      if (!boundsPoints.length) {
        mapEl.classList.add('is-empty');
        mapEl.textContent = 'Route map will appear after the session has GPS source or destination coordinates.';
        return;
      }

      reviewMap = window.L.map(mapEl, { zoomControl: true, attributionControl: false });
      window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(reviewMap);

      if (plannedPoints.length >= 2 && String(planned.type || '') === 'road_route') {
        addReviewLayer(window.L.polyline(plannedPoints, directRouteLayerOptions('shadow')));
        addReviewLayer(window.L.polyline(plannedPoints, directRouteLayerOptions('road')));
      }
      if (actualPoints.length >= 2) {
        var actualLine = window.L.polyline(trackingRouteSegments(actual.points, reviewPoint), directRouteLayerOptions(actualLayerType));
        addReviewLayer(actualLine);
        bindActualRouteHover(actualLine);
      }
      addGpsCheckpointMarkers(rawActualPoints);
      if (source) {
        addReviewLayer(window.L.circleMarker(source, { radius: 7, color: '#2563eb', weight: 3, fillColor: '#ffffff', fillOpacity: 1 }).bindPopup('Start / source'));
      }
      if (destination) {
        addReviewLayer(window.L.circleMarker(destination, { radius: 7, color: '#f59e0b', weight: 3, fillColor: '#f59e0b', fillOpacity: .95 }).bindPopup('Destination'));
        var radius = asRouteNumber((routeSummary.destination || {}).radius_meters || (routeSummary.destination || {}).destination_radius_meters);
        if (radius !== null && radius > 0) {
          addReviewLayer(window.L.circle(destination, { radius: radius, color: '#f59e0b', weight: 2, opacity: .85, fillColor: '#f59e0b', fillOpacity: .12, interactive: false }));
        }
      }
      try {
        if (boundsPoints.length >= 2) reviewMap.fitBounds(window.L.latLngBounds(boundsPoints), { padding: [34, 34], maxZoom: 15 });
        else reviewMap.setView(boundsPoints[0], 14);
      } catch (e) {}
      bindRouteTimeInspectorControls();
      window.setTimeout(function () { try { if (reviewMap) reviewMap.invalidateSize(); } catch (e) {} }, 80);
    }

    function reviewSummaryCardsHtml(assignment, routeSummary) {
      routeSummary = routeSummary || {};
      var summary = routeSummary.summary || {};
      var policy = policySnapshot(assignment);
      var proofCount = parseInt((summary.proof_count != null ? summary.proof_count : assignment.proof_count) || 0, 10);
      var gpsPoints = parseInt(summary.point_count || 0, 10);
      var reached = !!summary.destination_reached;
      var issueCount = parseInt((policy.issues && policy.issues.length) || summary.exception_count || 0, 10);
      var autoResolved = !!policy.auto_resolved || String(assignment.work_evidence_status || '') === 'auto_resolved';
      var cards = [
        {label: 'Route', value: gpsPoints + ' GPS points', note: formatMeters(summary.distance_meters) + ' travelled', icon: 'route', level: gpsPoints > 0 ? 'success' : 'warning'},
        {label: 'Destination', value: reached ? 'Reached' : 'Not confirmed', note: reached ? 'Inside destination radius' : 'Needs manager judgement', icon: 'map-pin-check', level: reached ? 'success' : 'warning'},
        {label: 'Proof', value: proofCount + ' uploaded', note: proofCount > 0 ? 'Proof available' : 'Missing or not required', icon: 'image', level: proofCount > 0 ? 'success' : 'warning'},
        {label: 'Decision Guide', value: autoResolved ? 'Auto-ready' : 'Review needed', note: issueCount + ' issue(s) detected', icon: autoResolved ? 'badge-check' : 'shield-alert', level: autoResolved ? 'success' : (issueCount > 0 ? 'warning' : '')}
      ];
      return '<div class="fieldops-review-summary">' + cards.map(function (card) {
        return '<div class="fieldops-review-summary-card"><em class="' + (card.level || '') + '"><i data-lucide="' + card.icon + '"></i></em><div><span>' + escapeHtml(card.label) + '</span><strong>' + escapeHtml(card.value) + '</strong><small>' + escapeHtml(card.note) + '</small></div></div>';
      }).join('') + '</div>';
    }


    function reviewDecisionReasonHtml(assignment, routeSummary) {
      routeSummary = routeSummary || {};
      var summary = routeSummary.summary || {};
      var policy = policySnapshot(assignment);
      var issues = Array.isArray(policy.issues) ? policy.issues : [];
      var gpsPoints = parseInt(summary.point_count || 0, 10);
      var proofCount = parseInt((summary.proof_count != null ? summary.proof_count : assignment.proof_count) || 0, 10);
      var payload = latestEmployeeCompletionPayload(assignment);
      var reason = String(payload.issue_reason || 'none').replace(/_/g, ' ');
      var delay = parseInt(payload.delay_minutes || 0, 10);
      var parts = [];
      if (summary.destination_reached) parts.push('destination was reached');
      else parts.push('destination is not confirmed');
      if (proofCount > 0) parts.push(proofCount + ' proof item(s) are available');
      else parts.push('proof is missing or not uploaded');
      if (gpsPoints > 0 && gpsPoints < 10) parts.push('GPS route has only ' + gpsPoints + ' point(s), so route quality is sparse');
      if (delay > 0) parts.push('employee reported ' + delay + ' minute(s) delay');
      if (reason && reason !== 'none') parts.push('reason: ' + reason);
      if (issues.length) parts.push(issues.length + ' policy issue(s) need manager judgement');
      if (!parts.length) parts.push('field evidence is available for manager confirmation');
      var title = summary.review_status === 'clean' ? 'Approve-ready evidence' : 'Why review is needed';
      return '<div class="fieldops-review-focus"><i data-lucide="sparkles"></i><span><strong>' + escapeHtml(title) + ':</strong> ' + escapeHtml(parts.join('. ') + '.') + '</span></div>';
    }

    function reviewWarningsHtml(assignment, routeSummary) {
      routeSummary = routeSummary || {};
      var summary = routeSummary.summary || {};
      var policy = policySnapshot(assignment);
      var issues = Array.isArray(policy.issues) ? policy.issues : [];
      var diagnostics = Array.isArray(routeSummary.diagnostics) ? routeSummary.diagnostics : [];
      var gpsPoints = parseInt(summary.point_count || 0, 10);
      var proofCount = parseInt((summary.proof_count != null ? summary.proof_count : assignment.proof_count) || 0, 10);
      var rows = [];
      if (!summary.destination_reached) rows.push({title:'Destination not confirmed', message:'No GPS point has entered the configured destination radius.', level:'warning', icon:'map-pin-off'});
      if (proofCount <= 0) rows.push({title:'Proof missing', message:'No proof is available for this field work.', level:'warning', icon:'image-off'});
      if (gpsPoints > 0 && gpsPoints < 10) rows.push({title:'Sparse GPS route', message:'Only ' + gpsPoints + ' GPS point(s) captured. Route may be approximate.', level:'warning', icon:'route'});
      issues.forEach(function (issue) {
        rows.push({title:String(issue.code || 'policy issue').replace(/_/g, ' '), message:issue.message || 'Policy issue needs manager judgement.', level:issue.severity === 'critical' ? 'danger' : 'warning', icon:'alert-triangle'});
      });
      diagnostics.slice(0, 4).forEach(function (diag) {
        var level = diag.level === 'success' ? 'success' : (diag.level === 'warning' ? 'warning' : '');
        rows.push({title:String(diag.title || diag.code || 'route diagnostic').replace(/_/g, ' '), message:diag.message || '', level:level, icon:level === 'success' ? 'check-circle' : 'info'});
      });
      if (!rows.length) rows.push({title:'No blocking warning', message:'Route, proof, and policy evidence do not show a blocking issue.', level:'success', icon:'check-circle'});
      return rows.map(function (row) {
        return '<div class="fieldops-review-item"><span class="fieldops-review-dot ' + (row.level || '') + '"><i data-lucide="' + row.icon + '"></i></span><div><strong>' + escapeHtml(row.title) + '</strong><span>' + escapeHtml(row.message) + '</span></div></div>';
      }).join('');
    }

    function proofSummaryHtml(routeSummary, assignment) {
      routeSummary = routeSummary || {};
      var proofs = Array.isArray(routeSummary.proofs) ? routeSummary.proofs : [];
      var proofCount = parseInt(((routeSummary.summary || {}).proof_count != null ? (routeSummary.summary || {}).proof_count : assignment.proof_count) || 0, 10);
      if (!proofs.length && proofCount <= 0) {
        return '<div class="fieldops-empty">No proof files are attached to this route summary.</div>';
      }
      if (!proofs.length) {
        return '<div class="fieldops-review-item"><span class="fieldops-review-dot success"><i data-lucide="image"></i></span><div><strong>' + proofCount + ' proof item(s)</strong><span>Proof count is linked to the assignment. Open assignment details if file preview is not included in the route payload.</span></div></div>';
      }
      return proofs.slice(0, 6).map(function (proof, index) {
        var title = proof.original_name || proof.file_name || proof.proof_type || ('Proof #' + (index + 1));
        var at = proof.uploaded_at_server || proof.created_at || proof.captured_at_device || '';
        return '<div class="fieldops-review-item"><span class="fieldops-review-dot success"><i data-lucide="image"></i></span><div><strong>' + escapeHtml(title) + '</strong><span>' + escapeHtml((at ? 'Uploaded: ' + at + ' · ' : '') + textValue(proof.proof_type, 'site proof').replace(/_/g, ' ')) + '</span></div></div>';
      }).join('');
    }

    function compactRouteEvidenceHtml(sourceText, destText, summary, planned, actual) {
      var roadNote = actual && actual.is_road_matched ? 'Actual route is road-matched for display. Raw GPS is preserved for audit.' : 'Raw GPS fallback is being displayed.';
      return '' +
        '<div class="fieldops-review-item"><span class="fieldops-review-dot"><i data-lucide="map-pin"></i></span><div><strong>Source</strong><span>' + escapeHtml(sourceText) + '</span></div></div>' +
        '<div class="fieldops-review-item"><span class="fieldops-review-dot success"><i data-lucide="flag"></i></span><div><strong>Destination</strong><span>' + escapeHtml(destText) + '</span></div></div>' +
        '<div class="fieldops-review-item"><span class="fieldops-review-dot ' + (summary.destination_reached ? 'success' : 'warning') + '"><i data-lucide="crosshair"></i></span><div><strong>Geofence</strong><span>' + escapeHtml(summary.destination_reached ? 'At least one GPS point entered the destination radius.' : 'No GPS point has entered the destination radius yet.') + '</span></div></div>' +
        '<div class="fieldops-review-item"><span class="fieldops-review-dot"><i data-lucide="route"></i></span><div><strong>Route display</strong><span>' + escapeHtml(roadNote) + '</span></div></div>';
    }

    function renderReviewDrawer(assignment, routeSummary, refreshView) {
      var body = root.querySelector('[data-fieldops-review-body]');
      if (!body) return;
      routeSummary = routeSummary || {};
      var summary = routeSummary.summary || {};
      var session = routeSummary.session || {};
      var planned = routeSummary.planned_route || {};
      var matchedActual = routeSummary.actual_route_matched || {};
      var actual = (matchedActual.is_road_matched && Array.isArray(matchedActual.points) && matchedActual.points.length >= 2) ? matchedActual : (routeSummary.actual_route || {});
      var diagnostics = Array.isArray(routeSummary.diagnostics) ? routeSummary.diagnostics : [];
      var timeline = Array.isArray(routeSummary.timeline) ? routeSummary.timeline : [];
      var proofCount = parseInt((summary.proof_count != null ? summary.proof_count : assignment.proof_count) || 0, 10);
      var workEvidenceStatus = textValue(assignment.work_evidence_status, 'manager review').replace(/_/g, ' ');
      var recommendationReason = textValue(assignment.recommendation_reason, 'Field Operations evaluates route, proof and tracking evidence for work review.');
      var policy = policySnapshot(assignment);
      var assignmentTitle = textValue(assignment.title || assignment.site_name, 'Field assignment');
      var dest = routeSummary.destination || {};
      var source = routeSummary.source || {};
      var destText = dest.lat && dest.lng ? (dest.lat + ', ' + dest.lng) : textValue(assignment.destination_lat && assignment.destination_lng ? assignment.destination_lat + ', ' + assignment.destination_lng : '', 'Destination not mapped');
      var sourceText = source.lat && source.lng ? (source.lat + ', ' + source.lng) : 'Waiting for GPS source';
      var statusText = reviewStatusText(summary);
      var advancedRouteHtml = compactRouteEvidenceHtml(sourceText, destText, summary, planned, actual);
      body.innerHTML = '' +
        '<div class="fieldops-review-shell">' +
          '<div class="fieldops-review-hero">' +
            '<div class="fieldops-review-title"><div><strong>' + escapeHtml(assignmentTitle) + '</strong><span>' + escapeHtml(textValue(assignment.assignment_no, '')) + ' · ' + escapeHtml(textValue(assignment.employee_name, 'Employee')) + '</span></div><span class="fieldops-badge ' + (summary.review_status === 'clean' ? 'success' : 'warning') + '">' + escapeHtml(statusText) + '</span></div>' +
            reviewSummaryCardsHtml(assignment, routeSummary) +
            reviewDecisionReasonHtml(assignment, routeSummary) +
          '</div>' +
          '<div class="fieldops-review-main-grid">' +
            '<div class="fieldops-review-side-stack">' +
              '<div class="fieldops-review-map-card">' +
                '<div class="fieldops-review-map-head"><div><strong><i data-lucide="map"></i> Route evidence</strong><small>Blue = planned route, green = actual route, dots = exact GPS checkpoints. Hover/click route for time.</small></div><span class="fieldops-badge ' + (summary.destination_reached ? 'success' : 'warning') + '">' + escapeHtml(summary.destination_reached ? 'Destination reached' : 'Destination not confirmed') + '</span></div>' +
                '<div class="fieldops-review-map" data-fieldops-review-map></div><button type="button" class="fieldops-btn" data-fo-review-map-refresh><i data-lucide="refresh-cw"></i> Refresh map</button>' +
                '<details class="fieldops-route-time-details"><summary><span><i data-lucide="clock-3"></i> Route Time Inspector</span></summary>' +
                  '<div class="fieldops-route-time-inspector" data-fieldops-route-time-inspector>' +
                    '<div class="fieldops-route-time-head"><div><strong><i data-lucide="clock-3"></i> Time playback</strong><small>Use hover, GPS dots, or playback to inspect a specific travel moment.</small></div><span class="fieldops-badge info" data-fieldops-route-time-value="status">Waiting for route point</span></div>' +
                    '<div class="fieldops-route-time-grid">' +
                      '<div class="fieldops-route-time-box"><span>Time</span><strong data-fieldops-route-time-value="time">—</strong></div>' +
                      '<div class="fieldops-route-time-box"><span>Checkpoint</span><strong data-fieldops-route-time-value="checkpoint">—</strong></div>' +
                      '<div class="fieldops-route-time-box"><span>Distance</span><strong data-fieldops-route-time-value="distance">—</strong></div>' +
                      '<div class="fieldops-route-time-box"><span>Accuracy</span><strong data-fieldops-route-time-value="accuracy">—</strong></div>' +
                      '<div class="fieldops-route-time-box"><span>Speed</span><strong data-fieldops-route-time-value="speed">—</strong></div>' +
                    '</div>' +
                    '<div class="fieldops-route-time-controls"><button type="button" class="fieldops-btn" data-fieldops-route-time-play>Play</button><input type="range" min="0" max="0" value="0" class="fieldops-route-time-slider" data-fieldops-route-time-slider><span class="fieldops-route-time-note">Road-line time is estimated from nearest exact GPS checkpoints.</span></div>' +
                  '</div>' +
                '</details>' +
              '</div>' +
              '<div class="fieldops-detail-section"><h4><i data-lucide="message-square-warning"></i> Employee statement</h4><div class="fieldops-review-list">' + employeeInputHtml(assignment) + '</div></div>' +
              '<div class="fieldops-detail-section"><h4><i data-lucide="image"></i> Proofs</h4><div class="fieldops-review-list">' + proofSummaryHtml(routeSummary, assignment) + '</div></div>' +
            '</div>' +
            '<div class="fieldops-review-side-stack">' +
              '<div class="fieldops-review-decision">' +
                '<div class="fieldops-review-decision-head"><div><strong>Work Decision</strong><small>Approve the field work, request clarification, or reject it after checking evidence.</small></div><span class="fieldops-badge info">' + escapeHtml(workEvidenceStatus) + '</span></div>' +
                '<div class="fieldops-form-grid">' +
                  '<div class="fieldops-field"><label>Manager notes</label><textarea data-fieldops-review-notes placeholder="Write what you checked: route, proof, customer/site confirmation, exceptions...">Evidence checked. Route, proof, employee statement, and Field Operations policy reviewed.</textarea></div>' +
                '</div>' +
                '<div class="fieldops-review-actions"><button type="button" class="fieldops-btn primary" data-fieldops-review-submit="approved"><i data-lucide="check-circle"></i>Approve Work</button><button type="button" class="fieldops-btn" data-fieldops-review-submit="manager_review"><i data-lucide="message-square-more"></i>Ask Clarification</button><button type="button" class="fieldops-btn danger" data-fieldops-review-submit="rejected"><i data-lucide="x-circle"></i>Reject</button></div>' +
              '</div>' +
              '<div class="fieldops-detail-section"><h4><i data-lucide="alert-triangle"></i> Policy warnings</h4><div class="fieldops-review-list">' + reviewWarningsHtml(assignment, routeSummary) + '</div></div>' +
              '<details class="fieldops-advanced-audit"><summary><span><i data-lucide="database"></i> Advanced audit details</span></summary>' +
                '<div class="fieldops-review-list">' + advancedRouteHtml + '</div>' +
                '<div class="fieldops-detail-section"><h4><i data-lucide="shield-check"></i> Policy engine details</h4><div class="fieldops-review-list">' + policySnapshotHtml(assignment, routeSummary) + '</div></div>' +
                renderAssignmentDayRecords(assignment) +
                '<div class="fieldops-detail-section"><h4><i data-lucide="list-checks"></i> Timeline</h4><div class="fieldops-review-list">' + safeList(timeline, 'No route timeline found.') + '</div></div>' +
                '<div class="fieldops-detail-section"><h4><i data-lucide="activity"></i> Diagnostics</h4><div class="fieldops-review-list">' + safeList(diagnostics, 'No route diagnostics found.') + '</div></div>' +
              '</details>' +
            '</div>' +
          '</div>' +
          '<div class="fieldops-help-note"><strong>Multi-day trip rule:</strong> keep the assignment open for the whole journey, but create and end one tracking session per working day. Each day keeps independent route/proof evidence until final completion.</div>' +
        '</div>';
      if(refreshView){var notes=body.querySelector('[data-fieldops-review-notes]');if(notes)notes.value=refreshView.notes;}
      if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
      window.setTimeout(function () { if(!root.isConnected||!body.isConnected)return;renderReviewEvidenceMap(routeSummary);if(refreshView&&refreshView.center&&reviewMap)reviewMap.setView(refreshView.center,refreshView.zoom); }, 60);
    }

    function openReviewDrawer(assignmentId) {
      assignmentId = parseInt(assignmentId, 10);
      if (!assignmentId) {
        toast('Missing assignment id for review.');
        return;
      }
      reviewState = { assignmentId: assignmentId, assignment: null, routeSummary: null };
      var body = root.querySelector('[data-fieldops-review-body]');
      if (body) body.innerHTML = '<div class="fieldops-empty">Loading manager review evidence...</div>';
      openDrawer('reviewDetail');

      getJson(endpoints.assignmentDetail, { assignment_id: assignmentId }).then(function (detailResult) {
        var assignment = detailResult.data && detailResult.data.assignment ? detailResult.data.assignment : {};
        reviewState.assignment = assignment;
        if (!endpoints.routeSummary) {
          renderReviewDrawer(assignment, {});
          return null;
        }
        return getJson(endpoints.routeSummary, { assignment_id: assignmentId }).then(function (routeResult) {
          reviewState.routeSummary = routeResult.data || {};
          renderReviewDrawer(assignment, reviewState.routeSummary);
          return routeResult;
        }).catch(function () {
          renderReviewDrawer(assignment, {});
          toast('Route summary could not be loaded. Showing assignment evidence only.');
          return null;
        });
      }).catch(function (error) {
        if (body) body.innerHTML = '<div class="fieldops-empty">' + escapeHtml(error.message || 'Unable to load review details.') + '</div>';
      });
    }

    function submitReviewDecision(decision) {
      var assignmentId = selectedFieldWorkId || reviewState.assignmentId;
      if (!assignmentId) {
        toast('No visit is selected.');
        return;
      }
      var notesEl = root.querySelector('[data-fo-work-review-notes]') || root.querySelector('[data-fieldops-review-notes]');
      var notes = notesEl ? notesEl.value : '';
      if ((decision === 'rejected' || decision === 'manager_review') && notes.trim() === '') {
        toast(decision === 'rejected' ? 'Add a note before rejecting.' : 'Add a note so the employee knows what to clarify.');
        if (notesEl) notesEl.focus();
        return;
      }
      postJson(endpoints.review, {
        assignment_id: assignmentId,
        decision: decision,
        review_notes: notes
      }).then(function () {
        toast(decision === 'approved' ? 'Field work approved.' : (decision === 'rejected' ? 'Field work rejected.' : 'Clarification requested.'));
        closeDrawers();
        reload();
      }).catch(function (error) {
        toast(error.message || 'Review failed.');
      });
    }

    function reviewAssignment(assignmentId) {
      assignmentId = parseInt(assignmentId, 10);
      if (!assignmentId) {
        toast('Missing assignment id for review.');
        return;
      }
      if (String(config.pageMode || '') === 'workdetail' && selectedFieldWorkId === assignmentId) {
        selectedFieldWorkTab = 'review';
        renderFieldWorkDetail();
        return;
      }
      if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.navigate === 'function') {
        window.HRMS_ADMIN.navigate('field-operations-work', { assignment_id: assignmentId, review: '1' });
        return;
      }
      openFieldWorkPage(assignmentId);
    }

    function formatMoney(amount, currency) {
      currency = currency || 'INR';
      if (amount === null || amount === undefined || amount === '') return '—';
      var n = Number(amount);
      if (!isFinite(n)) return '—';
      var formatted = n.toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 });
      if (String(currency).toUpperCase() === 'INR') return '₹' + formatted;
      return currency + ' ' + formatted;
    }

    function formatKm(meters) {
      var m = parseFloat(meters);
      if (!isFinite(m) || m <= 0) return '—';
      return (m / 1000).toFixed(m >= 10000 ? 1 : 2) + ' km';
    }

    function formatDurationSeconds(seconds) {
      var s = parseFloat(seconds);
      if (!isFinite(s) || s <= 0) return '—';
      var mins = Math.round(s / 60);
      if (mins < 60) return mins + ' min';
      var hours = Math.floor(mins / 60);
      var rem = mins % 60;
      return hours + ' h' + (rem ? (' ' + rem + ' min') : '');
    }

    function formatBytes(bytes) {
      var n = Number(bytes);
      if (!isFinite(n) || n <= 0) return '';
      if (n < 1024) return n + ' B';
      if (n < 1048576) return (n / 1024).toFixed(1) + ' KB';
      return (n / 1048576).toFixed(1) + ' MB';
    }

    function travelBudgetStatusLabel(req) {
      if (!req || !req.status) return 'None';
      var st = String(req.status);
      var cur = req.snapshot_currency || 'INR';
      if (st === 'submitted') return 'Submitted';
      if (st === 'approved') return 'Approved · ' + formatMoney(req.approved_amount, cur);
      if (st === 'allocated') return 'Budget Allocated · ' + formatMoney(req.allocated_amount != null ? req.allocated_amount : req.approved_amount, cur);
      if (st === 'rejected') return 'Rejected';
      if (st === 'cancelled') return 'Cancelled';
      return st;
    }

    function travelStatusDisplay(status) {
      var st = String(status || '');
      if (st === 'submitted') return 'Submitted';
      if (st === 'approved') return 'Approved';
      if (st === 'allocated') return 'Budget Allocated';
      if (st === 'rejected') return 'Rejected';
      if (st === 'cancelled') return 'Cancelled';
      return st || '—';
    }

    function travelRequestBadgeClass(status) {
      var st = String(status || '');
      if (st === 'approved' || st === 'allocated') return 'success';
      if (st === 'submitted') return 'warning';
      if (st === 'rejected' || st === 'cancelled') return 'danger';
      return 'neutral';
    }

    function travelRequestDisplayAmount(req) {
      req = req || {};
      var status = String(req.status || '');
      if (status === 'allocated') {
        return req.allocated_amount != null ? req.allocated_amount : req.approved_amount;
      }
      if (status === 'approved') return req.approved_amount;
      return req.requested_amount;
    }

    function renderMyTravelBudgetRequests(rows) {
      rows = Array.isArray(rows) ? rows : [];
      lastMyTravelRequests = rows;
      var panel = root.querySelector('[data-fieldops-my-travel-budget]');
      if (!panel) return;

      var totals = root.querySelector('[data-fieldops-my-travel-totals]');
      var list = root.querySelector('[data-fieldops-my-travel-list]');
      var submittedCount = 0;
      var approvedCount = 0;
      var allocatedCount = 0;
      var latestByAssignment = {};

      rows.forEach(function (req) {
        var st = String(req.status || '');
        if (st === 'submitted') submittedCount += 1;
        if (st === 'approved') approvedCount += 1;
        if (st === 'allocated') allocatedCount += 1;
        var assignmentId = parseInt(req.assignment_id || 0, 10);
        if (assignmentId > 0 && !latestByAssignment[assignmentId]) latestByAssignment[assignmentId] = req;
      });

      if (totals) {
        totals.innerHTML = '' +
          '<span><strong>' + submittedCount + '</strong> pending</span>' +
          '<span><strong>' + approvedCount + '</strong> approved</span>' +
          '<span><strong>' + allocatedCount + '</strong> allocated</span>';
      }

      if (list) {
        if (!rows.length) {
          list.innerHTML = '<tr><td colspan="7"><div class="fieldops-empty">No travel budget requests yet. Click <strong>New Request</strong> to send one to your manager.</div></td></tr>';
        } else {
          list.innerHTML = rows.map(function (req) {
            var title = textValue(req.assignment_title, 'Assignment #' + (req.assignment_id || ''));
            var code = textValue(req.assignment_no, '');
            var basis = travelDistanceBasisLabel(req);
            var requested = formatMoney(req.requested_amount, req.snapshot_currency || 'INR');
            var finalAmount = '—';
            if (String(req.status || '') === 'allocated') {
              finalAmount = formatMoney(req.allocated_amount != null ? req.allocated_amount : req.approved_amount, req.snapshot_currency || 'INR');
            } else if (String(req.status || '') === 'approved') {
              finalAmount = formatMoney(req.approved_amount, req.snapshot_currency || 'INR');
            }
            var updated = String(req.allocated_at || req.approved_at || req.updated_at || req.created_at || '');
            updated = updated ? updated.slice(0, 16).replace('T', ' ') : '—';
            return '<tr>' +
              '<td><strong>' + escapeHtml(title) + '</strong><small>' + escapeHtml(code) + '</small></td>' +
              '<td>' + escapeHtml(basis) + '</td>' +
              '<td>' + escapeHtml(requested) + '</td>' +
              '<td>' + escapeHtml(finalAmount) + '</td>' +
              '<td><span class="fieldops-badge ' + travelRequestBadgeClass(req.status) + '">' + escapeHtml(travelStatusDisplay(req.status)) + '</span></td>' +
              '<td>' + escapeHtml(updated) + '</td>' +
              '<td><button type="button" class="fieldops-btn" data-fieldops-my-travel-view="' + escapeHtml(req.id) + '">View</button></td>' +
            '</tr>';
          }).join('');
        }
      }

      root.querySelectorAll('[data-fieldops-budget-slot]').forEach(function (slot) {
        var assignmentId = parseInt(slot.getAttribute('data-assignment-id') || slot.getAttribute('data-fieldops-budget-slot') || 0, 10);
        var req = latestByAssignment[assignmentId] || null;
        if (!req) {
          slot.innerHTML = '<button type="button" class="fieldops-btn" data-fieldops-request-travel-budget data-assignment-id="' + assignmentId + '"><i data-lucide="wallet"></i>Request Budget</button>';
          return;
        }
        var amount = travelRequestDisplayAmount(req);
        var amountText = amount != null ? formatMoney(amount, req.snapshot_currency || 'INR') : '';
        slot.innerHTML = '<button type="button" class="fieldops-btn" data-fieldops-my-travel-view="' + escapeHtml(req.id) + '"><span class="fieldops-badge ' + travelRequestBadgeClass(req.status) + '">' + escapeHtml(travelStatusDisplay(req.status)) + '</span>' +
          (amountText ? '<span class="fieldops-work-budget-copy">' + escapeHtml(amountText) + '</span>' : '') + '</button>';
      });

      if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
    }

    function findMyTravelRequestById(requestId) {
      var found = null;
      lastMyTravelRequests.forEach(function (row) {
        if (String(row.id) === String(requestId)) found = row;
      });
      return found;
    }

    function renderMyTravelRequestDetail(req) {
      req = req || {};
      currentMyTravelRequestDetail = req;
      var body = root.querySelector('[data-fieldops-my-travel-request-detail]');
      if (!body) return;
      var currency = req.snapshot_currency || 'INR';
      var status = String(req.status || 'submitted');
      var approved = req.approved_amount != null ? formatMoney(req.approved_amount, currency) : '—';
      var allocated = req.allocated_amount != null ? formatMoney(req.allocated_amount, currency) : '—';
      var assignment = textValue(req.assignment_title, 'Assignment #' + (req.assignment_id || ''));
      var code = textValue(req.assignment_no, '');
      var date = travelRequestDate(req);
      var managerNote = textValue(req.manager_note, 'No manager note.');
      var reason = textValue(req.reason, 'No reason provided.');
      var reference = textValue(req.allocation_reference, '—');
      var events = Array.isArray(req.events) ? req.events : [];
      var historyHtml = events.length ? '<div class="fieldops-detail-section"><h4>Status history</h4><div class="fieldops-my-request-history">' + events.map(function (ev) {
        var when = String(ev.created_at || '');
        return '<div class="fieldops-my-request-history-row"><strong>' + escapeHtml(textValue(ev.event_message, ev.event_key || 'Update')) + '</strong><span>' + escapeHtml(when || '—') + '</span></div>';
      }).join('') + '</div></div>' : '';
      body.innerHTML = '<div class="fieldops-my-request-detail">' +
        '<div class="fieldops-my-request-statusbar"><div><strong>' + escapeHtml(assignment) + '</strong><div class="fieldops-work-budget-copy">' + escapeHtml(code + (date ? ' · ' + date : '')) + '</div></div><span class="fieldops-badge ' + travelRequestBadgeClass(status) + '">' + escapeHtml(travelStatusDisplay(status)) + '</span></div>' +
        '<div class="fieldops-my-request-amounts">' +
          '<div><span>Requested</span><strong>' + escapeHtml(formatMoney(req.requested_amount, currency)) + '</strong></div>' +
          '<div><span>Approved</span><strong>' + escapeHtml(approved) + '</strong></div>' +
          '<div><span>Allocated</span><strong>' + escapeHtml(allocated) + '</strong></div>' +
        '</div>' +
        '<div class="fieldops-detail-section"><h4>Request basis</h4><p><strong>' + escapeHtml(travelDistanceBasisLabel(req)) + '</strong><br>' + escapeHtml(textValue(req.snapshot_policy_name, 'Travel policy snapshot')) + '</p></div>' +
        '<div class="fieldops-detail-section"><h4>Your reason</h4><p>' + escapeHtml(reason) + '</p></div>' +
        '<div class="fieldops-detail-section"><h4>Manager update</h4><p>' + escapeHtml(managerNote) + '</p></div>' +
        (status === 'allocated' ? '<div class="fieldops-detail-section"><h4>Allocation reference</h4><p>' + escapeHtml(reference) + '</p></div>' : '') +
        historyHtml +
      '</div>';
      var editBtn = root.querySelector('[data-fieldops-my-travel-edit]');
      var cancelBtn = root.querySelector('[data-fieldops-my-travel-cancel]');
      var editable = status === 'submitted';
      if (editBtn) { editBtn.style.display = editable ? '' : 'none'; editBtn.setAttribute('data-request-id', req.id || ''); }
      if (cancelBtn) { cancelBtn.style.display = editable ? '' : 'none'; cancelBtn.setAttribute('data-request-id', req.id || ''); }
      openDrawer('myTravelRequestDetail');
      if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
    }

    function openMyTravelRequestDetail(requestId) {
      requestId = parseInt(requestId || 0, 10);
      if (!requestId) { toast('Travel budget request details are unavailable.'); return; }
      if (endpoints.travelBudgetMyRequestDetail) {
        getJson(endpoints.travelBudgetMyRequestDetail, { request_id: requestId, _ts: Date.now() }).then(function (result) {
          var data = result.data || {};
          var req = data.request || null;
          if (!req) throw new Error('Travel budget request details are unavailable.');
          var found = false;
          lastMyTravelRequests = (Array.isArray(lastMyTravelRequests) ? lastMyTravelRequests : []).map(function (row) {
            if (String(row.id) === String(req.id)) { found = true; return Object.assign({}, row, req); }
            return row;
          });
          if (!found) lastMyTravelRequests.unshift(req);
          renderMyTravelBudgetRequests(lastMyTravelRequests);
          renderMyTravelRequestDetail(req);
        }).catch(function (error) { toast(error.message || 'Unable to load travel budget request.'); });
        return;
      }
      var req = findMyTravelRequestById(requestId);
      if (!req) { toast('Travel budget request details are unavailable.'); return; }
      renderMyTravelRequestDetail(req);
    }

    function openTravelBudgetRequestEdit(req) {
      if (!req || String(req.status || '') !== 'submitted') {
        toast('Only submitted requests can be edited before manager review.');
        return;
      }
      var form = resetTravelBudgetRequestForm();
      if (!form) return;
      var requestId = form.querySelector('[name="request_id"]');
      var assignmentId = form.querySelector('[name="assignment_id"]');
      var picker = form.querySelector('[data-travel-assignment-picker]');
      var amount = form.querySelector('[name="requested_amount"]');
      var reason = form.querySelector('[name="reason"]');
      if (requestId) requestId.value = req.id || '';
      if (assignmentId) assignmentId.value = req.assignment_id || '';
      if (picker) { picker.value = String(req.assignment_id || ''); picker.disabled = true; }
      if (amount) amount.value = req.requested_amount != null ? Number(req.requested_amount).toFixed(2) : '';
      if (reason) reason.value = req.reason || '';
      openDrawer('travelBudgetRequest');
      loadTravelBudgetRequestPreview(req.assignment_id || 0);
    }

    function loadMyTravelBudgetRequests() {
      if (!endpoints.travelBudgetMyRequests) return;
      getJson(endpoints.travelBudgetMyRequests, { _ts: Date.now() }).then(function (result) {
        var data = result.data || {};
        renderMyTravelBudgetRequests(Array.isArray(data.requests) ? data.requests : []);
      }).catch(function (error) {
        var list = root.querySelector('[data-fieldops-my-travel-list]');
        var totals = root.querySelector('[data-fieldops-my-travel-totals]');
        if (totals) totals.innerHTML = '<span>Unavailable</span>';
        if (list) list.innerHTML = '<tr><td colspan="7"><div class="fieldops-empty">Unable to load travel budget requests right now.</div></td></tr>';
      });
    }

    function eligibleQualityBadge(dist) {
      dist = dist || {};
      var q = String(dist.distance_quality || '');
      if (q === 'needs_review') return ' <span class="fieldops-badge warning">Needs Review</span>';
      if (dist.eligible_is_estimated) return ' <span class="fieldops-badge neutral">Estimated</span>';
      if (q === 'verified') return ' <span class="fieldops-badge success">Verified</span>';
      return '';
    }

    function travelRequestDate(req) {
      var raw = String(req && (req.created_at || req.requested_at) || '');
      if (!raw) return '—';
      return raw.length >= 10 ? raw.slice(0, 10) : raw;
    }

    function travelDistanceBasisLabel(req) {
      if (!req) return '—';
      var basis = parseFloat(req.approved_distance_meters || 0);
      var planned = parseFloat(req.planned_distance_meters || 0);
      var actual = parseFloat(req.actual_distance_meters || 0);
      if (basis > 0 && planned > 0 && Math.abs(basis - planned) < 1) {
        return formatKm(basis) + ' planned';
      }
      if (basis > 0 && actual > 0 && Math.abs(basis - actual) < 1) {
        return formatKm(basis) + ' actual';
      }
      if (actual > 0) {
        return formatKm(actual) + ' actual';
      }
      if (planned > 0) {
        return formatKm(planned) + ' planned';
      }
      if (req.approved_distance_meters) {
        return formatKm(req.approved_distance_meters);
      }
      return '—';
    }

    var travelDetailAssignmentId = 0;
    var lastTravelDashboard = null;
    var lastMyTravelRequests = [];
    var currentMyTravelRequestDetail = null;
    var canManageTravelBudget = !!(config.access && (config.access.can_manage || config.access.has_managed_work));

    function showDetail(assignmentId) {
      getJson(endpoints.assignmentDetail, { assignment_id: assignmentId }).then(function (result) {
        var assignment = result.data && result.data.assignment ? result.data.assignment : {};
        var body = root.querySelector('[data-fieldops-detail-body]');
        if (!body) {
          toast('Detail drawer is not available.');
          return;
        }
        travelDetailAssignmentId = parseInt(assignment.id || assignmentId, 10) || 0;
        var tracking = assignment.tracking || {};
        var status = textValue(assignment.status, 'assigned').replace(/_/g, ' ');
        var live = textValue(tracking.live_status || (assignment.tracking_session_id ? 'linked' : 'not linked'), 'not linked').replace(/_/g, ' ');
        var checklist = assignment.checklist_items || assignment.checklist || '';
        if (Array.isArray(checklist)) checklist = checklist.join('\n');
        var actionButtons = [];
        if (assignment.tracking_session_id) {
          actionButtons.push('<button type="button" class="fieldops-btn" data-fo-open-assignment-location="' + parseInt(assignment.id || 0, 10) + '"><i data-lucide="route"></i>Open Assignment Location</button>');
        }
        actionButtons.push('<button type="button" class="fieldops-btn" data-fieldops-route="' + escapeHtml(assignment.id || assignmentId) + '"><i data-lucide="route"></i>View Route Summary</button>');
        if (assignment.destination_lat && assignment.destination_lng) {
          actionButtons.push('<button type="button" class="fieldops-btn" data-fieldops-nav-lat="' + escapeHtml(assignment.destination_lat) + '" data-fieldops-nav-lng="' + escapeHtml(assignment.destination_lng) + '"><i data-lucide="navigation"></i>Open Navigation</button>');
        }
        var actionHtml = actionButtons.length ? '<div class="fieldops-actions">' + actionButtons.join('') + '</div>' : '';
        var coordHtml = '';
        if (assignment.destination_lat && assignment.destination_lng) {
          coordHtml = '<div class="fieldops-detail-section"><h4><i data-lucide="crosshair"></i> Coordinates</h4><p>' +
            escapeHtml(String(assignment.destination_lat) + ', ' + String(assignment.destination_lng)) + '</p></div>';
        }
        var tripHtml = '';
        if (assignment.trip_status || assignment.multi_day_enabled) {
          tripHtml = '<div class="fieldops-detail-section"><h4><i data-lucide="route"></i> Trip</h4><p>' +
            escapeHtml('Trip status: ' + textValue(assignment.trip_status, 'open').replace(/_/g, ' ') +
              (assignment.multi_day_enabled ? ' · Multi-day assignment' : '')) +
            '</p><p style="margin-top:0.35rem;color:var(--fo-muted);font-size:0.78rem;">Start one session per working day, end that day\'s work, then choose Continue Tomorrow or Final Submit.</p></div>';
        }
        body.innerHTML = '' +
          '<div class="fieldops-detail-grid">' +
            '<div class="fieldops-detail-card"><span>Assignment</span><strong>' + escapeHtml(textValue(assignment.title, 'Field assignment')) + '</strong></div>' +
            '<div class="fieldops-detail-card"><span>Status</span><strong>' + escapeHtml(status) + '</strong></div>' +
            '<div class="fieldops-detail-card"><span>Employee</span><strong>' + escapeHtml(textValue(assignment.employee_name, '-')) + '</strong></div>' +
            '<div class="fieldops-detail-card"><span>Tracking</span><strong>' + escapeHtml(live) + '</strong></div>' +
            '<div class="fieldops-detail-card"><span>Session</span><strong>' + escapeHtml(assignment.tracking_session_id ? ('#' + assignment.tracking_session_id) : 'Not linked') + '</strong></div>' +
            '<div class="fieldops-detail-card"><span>Proofs</span><strong>' + escapeHtml(assignment.proof_count || 0) + '</strong></div>' +
          '</div>' +
          '<div class="fieldops-detail-section"><h4><i data-lucide="map-pin"></i> Destination</h4><p>' + escapeHtml(textValue(assignment.site_name || assignment.destination_address, 'Destination not set')) + '</p></div>' +
          coordHtml +
          tripHtml +
          '<div class="fieldops-detail-section" data-fieldops-detail-travel><h4><i data-lucide="fuel"></i> Travel</h4><p>Loading…</p></div>' +
          renderAssignmentDayRecords(assignment) +
          '<div class="fieldops-detail-section"><h4><i data-lucide="list-checks"></i> Checklist</h4><p>' + escapeHtml(textValue(checklist, 'No checklist added.')).replace(/\n/g, '<br>') + '</p></div>' +
          renderWorkEvidenceSummary(assignment) +
          '<div class="fieldops-detail-section"><h4><i data-lucide="message-square-text"></i> Instructions</h4><p>' + escapeHtml(textValue(assignment.instructions, 'No special instructions added.')) + '</p></div>' +
          actionHtml;
        openDrawer('detail');
        var travelFoot = root.querySelector('[data-fieldops-detail-travel-actions]');
        if (travelFoot) travelFoot.style.display = 'none';
        if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
        if (endpoints.travelBudgetPreview) {
          getJson(endpoints.travelBudgetPreview, { assignment_id: travelDetailAssignmentId }).then(function (previewRes) {
            var preview = previewRes.data || {};
            var box = root.querySelector('[data-fieldops-detail-travel]');
            if (!box) return;
            var latestRaw = preview.latest_request || null;
            var openRaw = preview.open_request || null;
            var latest = (latestRaw && !Array.isArray(latestRaw) && parseInt(latestRaw.id || 0, 10) > 0) ? latestRaw : null;
            var openReq = (openRaw && !Array.isArray(openRaw) && parseInt(openRaw.id || 0, 10) > 0) ? openRaw : null;
            var dist = preview.distance || {};
            var calc = preview.calculation || {};
            var myId = parseInt((config.context && config.context.hrms_user_id) || 0, 10);
            var empId = parseInt((preview.assignment && preview.assignment.employee_user_id) || assignment.employee_user_id || 0, 10);
            var isOwnAssignment = myId > 0 && empId === myId;
            var lines = [];
            if (dist.planned_distance_meters) {
              lines.push('<p><strong>Planned:</strong> ' + escapeHtml(formatKm(dist.planned_distance_meters)) + '</p>');
            }
            if (dist.actual_distance_meters) {
              lines.push('<p><strong>Actual tracked:</strong> ' + escapeHtml(formatKm(dist.actual_distance_meters)) + '</p>');
            }
            lines.push('<p><strong>Eligible:</strong> ' + escapeHtml(formatKm(dist.eligible_distance_meters)) + eligibleQualityBadge(dist) + '</p>');
            lines.push('<p><strong>Policy:</strong> ' + escapeHtml(textValue(preview.policy_label, 'Travel policy not configured')) + '</p>');
            lines.push('<p><strong>Est. cost:</strong> ' + escapeHtml(calc.success ? formatMoney(calc.estimated_amount, calc.currency) : 'Travel policy not configured') + '</p>');
            lines.push('<p><strong>Request:</strong> ' + escapeHtml(latest ? travelBudgetStatusLabel(latest) : 'None') + '</p>');
            if (canManageTravelBudget) {
              lines.push('<div class="fieldops-actions" style="margin-top:0.5rem;"><button type="button" class="fieldops-btn" data-fieldops-tab-go="travelbudget"><i data-lucide="wallet"></i>View in Travel Budget</button></div>');
            }
            box.innerHTML = '<h4><i data-lucide="fuel"></i> Travel</h4>' + lines.join('');
            if (travelFoot) {
              travelFoot.style.display = (isOwnAssignment && !openReq) ? '' : 'none';
            }
            if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
          }).catch(function () {
            var box = root.querySelector('[data-fieldops-detail-travel]');
            if (box) box.innerHTML = '<h4><i data-lucide="fuel"></i> Travel</h4><p>Travel summary unavailable.</p>';
          });
        }
      }).catch(function (error) {
        toast(error.message || 'Unable to load details.');
      });
    }

    function resetTravelBudgetRequestForm() {
      var form = root.querySelector('[data-fieldops-form="travelBudgetRequest"]');
      if (!form) return null;
      form.reset();
      var requestId = form.querySelector('[name="request_id"]');
      if (requestId) requestId.value = '';
      var hiddenId = form.querySelector('[name="assignment_id"]');
      if (hiddenId) hiddenId.value = '';
      var picker = form.querySelector('[data-travel-assignment-picker]');
      if (picker) picker.disabled = false;
      var reqInput = form.querySelector('[name="requested_amount"]');
      if (reqInput) { reqInput.value = ''; reqInput.disabled = true; }
      var submit = form.querySelector('[data-travel-request-submit]');
      if (submit) { submit.disabled = true; submit.innerHTML = '<i data-lucide="send"></i>Submit Request'; }
      ['[data-travel-destination]','[data-travel-distance]','[data-travel-policy]','[data-travel-estimated]'].forEach(function (sel) {
        var el = form.querySelector(sel); if (el) el.textContent = '—';
      });
      var state = form.querySelector('[data-travel-request-state]');
      if (state) { state.classList.remove('is-warning'); state.textContent = 'Select an assignment to calculate the available travel budget.'; }
      var existingWrap = form.querySelector('[data-travel-existing-request-wrap]');
      var existingBtn = form.querySelector('[data-travel-existing-request]');
      if (existingWrap) existingWrap.style.display = 'none';
      if (existingBtn) existingBtn.removeAttribute('data-request-id');
      return form;
    }

    function loadTravelBudgetRequestPreview(assignmentId) {
      assignmentId = parseInt(assignmentId || 0, 10);
      var form = root.querySelector('[data-fieldops-form="travelBudgetRequest"]');
      if (!form || !assignmentId || !endpoints.travelBudgetPreview) return;
      var state = form.querySelector('[data-travel-request-state]');
      if (state) { state.classList.remove('is-warning'); state.textContent = 'Calculating distance and travel budget…'; }
      getJson(endpoints.travelBudgetPreview, { assignment_id: assignmentId }).then(function (result) {
        var preview = result.data || {};
        var assignment = preview.assignment || {};
        var dist = preview.distance || {};
        var calc = preview.calculation || {};
        var hiddenId = form.querySelector('[name="assignment_id"]');
        if (hiddenId) hiddenId.value = assignmentId;
        var setText = function (sel, val) { var el = form.querySelector(sel); if (el) el.textContent = val || '—'; };
        var requestBasis = preview.request_basis || {};
        var basis = '';
        if (requestBasis.distance_meters) {
          basis = formatKm(requestBasis.distance_meters) + ' · ' + textValue(requestBasis.label, 'Distance basis');
        } else if (dist.planned_distance_meters) {
          basis = formatKm(dist.planned_distance_meters) + ' · Planned Distance';
        } else if (dist.actual_distance_meters) {
          basis = formatKm(dist.actual_distance_meters) + ' · Actual Tracked Distance';
        } else {
          basis = 'Distance unavailable';
        }
        setText('[data-travel-destination]', textValue(assignment.site_name || assignment.destination_address, 'Not set'));
        setText('[data-travel-distance]', basis);
        setText('[data-travel-policy]', textValue(preview.policy_label, 'Travel policy not configured'));
        setText('[data-travel-estimated]', calc.success ? formatMoney(calc.estimated_amount, calc.currency) : 'Not available');
        var reqInput = form.querySelector('[name="requested_amount"]');
        var submit = form.querySelector('[data-travel-request-submit]');
        var openRequest = preview.open_request || null;
        var openRequestId = (openRequest && !Array.isArray(openRequest)) ? parseInt(openRequest.id || 0, 10) : 0;
        if (openRequestId > 0) {
          var existing = Object.assign({}, openRequest);
          var editRequestField = form.querySelector('[name="request_id"]');
          var editRequestId = parseInt((editRequestField && editRequestField.value) || 0, 10);
          if (!existing.status && preview.latest_request && preview.latest_request.status) existing.status = preview.latest_request.status;
          if (!existing.status) existing.status = 'submitted';
          existing.assignment_id = existing.assignment_id || assignment.id || assignmentId;
          existing.assignment_title = existing.assignment_title || assignment.title || '';
          existing.assignment_no = existing.assignment_no || assignment.assignment_no || '';
          existing.site_name = existing.site_name || assignment.site_name || '';
          existing.destination_address = existing.destination_address || assignment.destination_address || '';
          existing.assignment_date = existing.assignment_date || assignment.assignment_date || '';

          if (editRequestId > 0 && String(editRequestId) === String(existing.id || '')) {
            if (reqInput) {
              if (!reqInput.value && existing.requested_amount != null) reqInput.value = Number(existing.requested_amount).toFixed(2);
              reqInput.disabled = false;
            }
            if (submit) { submit.disabled = false; submit.innerHTML = '<i data-lucide="save"></i>Save Changes'; }
            var editWrap = form.querySelector('[data-travel-existing-request-wrap]');
            if (editWrap) editWrap.style.display = 'none';
            if (state) {
              state.classList.remove('is-warning');
              state.textContent = 'Editing your submitted request. You can change the amount or reason until your manager reviews it.';
            }
            if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
            return;
          }

          var foundExisting = false;
          lastMyTravelRequests = (Array.isArray(lastMyTravelRequests) ? lastMyTravelRequests : []).map(function (row) {
            if (String(row.id) === String(existing.id)) { foundExisting = true; return existing; }
            return row;
          });
          if (!foundExisting && existing.id) lastMyTravelRequests.unshift(existing);
          renderMyTravelBudgetRequests(lastMyTravelRequests);

          if (reqInput) { reqInput.value = ''; reqInput.disabled = true; }
          if (submit) submit.disabled = true;
          var existingWrap = form.querySelector('[data-travel-existing-request-wrap]');
          var existingBtn = form.querySelector('[data-travel-existing-request]');
          if (existingWrap) existingWrap.style.display = '';
          if (existingBtn && existing.id) existingBtn.setAttribute('data-request-id', existing.id);
          if (state) {
            state.classList.add('is-warning');
            state.textContent = 'This assignment already has an open ' + travelStatusDisplay(existing.status).toLowerCase() + ' travel budget request. Open the existing request instead of creating a duplicate.';
          }
          // Refresh the employee request list with a cache-busting request as well.
          window.setTimeout(function () { loadMyTravelBudgetRequests(); }, 0);
          if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
          return;
        }
        if (!calc.success) {
          if (reqInput) { reqInput.value = ''; reqInput.disabled = true; }
          if (submit) submit.disabled = true;
          if (state) { state.classList.add('is-warning'); state.textContent = 'A travel policy is not configured for this assignment. Ask your manager to configure one before requesting budget.'; }
          return;
        }
        if (reqInput) { reqInput.value = calc.estimated_amount != null ? Number(calc.estimated_amount).toFixed(2) : ''; reqInput.disabled = false; }
        if (submit) submit.disabled = false;
        if (state) {
          var basisType = String((requestBasis && requestBasis.type) || '');
          state.textContent = basisType === 'planned'
            ? 'Advance estimate uses the planned trip distance. Actual tracked distance will be shown after work ends.'
            : 'Ready to submit using the completed work travel distance.';
        }
      }).catch(function (error) {
        var reqInput = form.querySelector('[name="requested_amount"]');
        var submit = form.querySelector('[data-travel-request-submit]');
        if (reqInput) reqInput.disabled = true;
        if (submit) submit.disabled = true;
        if (state) { state.classList.add('is-warning'); state.textContent = error.message || 'Unable to calculate travel budget for this assignment.'; }
      });
    }

    function openTravelBudgetRequest(assignmentId, chooseAssignment) {
      var form = resetTravelBudgetRequestForm();
      if (!form) return;
      var picker = form.querySelector('[data-travel-assignment-picker]');
      assignmentId = parseInt(assignmentId || 0, 10);
      if (assignmentId > 0 && picker) picker.value = String(assignmentId);
      openDrawer('travelBudgetRequest');
      if (assignmentId > 0) {
        loadTravelBudgetRequestPreview(assignmentId);
      } else if (picker) {
        window.setTimeout(function () { picker.focus(); }, 80);
      }
    }

    function currentTravelFilters() {
      return {
        period: (root.querySelector('[data-fieldops-travel-period]') || {}).value || 'month',
        start_date: (root.querySelector('[data-fieldops-travel-start]') || {}).value || '',
        end_date: (root.querySelector('[data-fieldops-travel-end]') || {}).value || '',
        employee_user_id: (root.querySelector('[data-fieldops-travel-employee]') || {}).value || '',
        request_status: (root.querySelector('[data-fieldops-travel-status]') || {}).value || ''
      };
    }

    function findTravelRequestById(requestId) {
      var found = null;
      if (lastTravelDashboard && Array.isArray(lastTravelDashboard.requests)) {
        lastTravelDashboard.requests.forEach(function (r) {
          if (String(r.id) === String(requestId)) found = r;
        });
      }
      return found;
    }

    function openTravelApproveDrawer(requestId, mode) {
      var req = findTravelRequestById(requestId);
      var form = root.querySelector('[data-fieldops-form="travelApprove"]');
      if (!form) return;
      var fill = function (row) {
        form.querySelector('[name="request_id"]').value = requestId;
        form.querySelector('[name="decision"]').value = 'approved';
        var setA = function (sel, val) { var el = form.querySelector(sel); if (el) el.value = val || ''; };
        setA('[data-approve-employee]', row.employee_name || '');
        setA('[data-approve-assignment]', row.assignment_title || row.assignment_no || ('#' + (row.assignment_id || '')));
        setA('[data-approve-destination]', row.site_name || row.destination_address || '');
        setA('[data-approve-planned]', formatKm(row.planned_distance_meters));
        setA('[data-approve-actual]', formatKm(row.actual_distance_meters));
        var policyBits = [];
        if (row.snapshot_vehicle_type) policyBits.push(row.snapshot_vehicle_type);
        if (row.snapshot_fuel_energy_type) policyBits.push(String(row.snapshot_fuel_energy_type).charAt(0).toUpperCase() + String(row.snapshot_fuel_energy_type).slice(1));
        if (row.snapshot_rate_per_km != null && row.snapshot_rate_per_km !== '') {
          policyBits.push(formatMoney(row.snapshot_rate_per_km, row.snapshot_currency || 'INR') + '/km');
        }
        setA('[data-approve-policy]', policyBits.join(' — ') || '—');
        setA('[data-approve-estimated]', formatMoney(row.estimated_amount, row.snapshot_currency || 'INR'));
        setA('[data-approve-requested]', formatMoney(row.requested_amount, row.snapshot_currency || 'INR'));
        setA('[name="approved_amount"]', row.approved_amount != null ? row.approved_amount : (row.requested_amount || ''));
        var note = form.querySelector('[name="manager_note"]');
        if (note) note.value = row.manager_note || '';
        var amountInput = form.querySelector('[name="approved_amount"]');
        var noteInput = form.querySelector('[name="manager_note"]');
        var rejectBtn = form.querySelector('[data-fieldops-travel-approve-reject]');
        var submitBtn = form.querySelector('button[type="submit"]');
        var readOnly = mode === 'view';
        if (amountInput) amountInput.readOnly = readOnly;
        if (noteInput) noteInput.readOnly = readOnly;
        if (rejectBtn) rejectBtn.style.display = readOnly ? 'none' : '';
        if (submitBtn) submitBtn.style.display = readOnly ? 'none' : '';
        openDrawer('travelApprove');
      };
      if (req) {
        fill(req);
        if (endpoints.travelBudgetRequestDetail || endpoints.travelBudgetMyRequestDetail) {
          getJson(endpoints.travelBudgetRequestDetail || endpoints.travelBudgetMyRequestDetail, { request_id: requestId, _ts: Date.now() }).then(function (result) {
            var detail = (result.data || {}).request || result.request || null;
            if (!detail) return;
            var body = form.querySelector('[data-approve-budget-items]');
            if (!body) {
              var noteField = form.querySelector('[name="manager_note"]');
              if (noteField && noteField.parentNode) {
                var wrap = document.createElement('div');
                wrap.className = 'fieldops-field';
                wrap.innerHTML = '<label>Estimate breakdown</label><div data-approve-budget-items></div>';
                noteField.parentNode.parentNode.insertBefore(wrap, noteField.parentNode);
                body = wrap.querySelector('[data-approve-budget-items]');
              }
            }
            if (body) {
              var items = Array.isArray(detail.budget_items) ? detail.budget_items : [];
              body.innerHTML = items.length
                ? items.map(function (item) {
                    return '<div class="fo-claims-adjust"><div><strong>' + escapeHtml(item.category || 'Item') + '</strong><small>' + escapeHtml(item.description || '') + '</small></div><strong>' + escapeHtml(formatMoney(item.estimated_amount, detail.snapshot_currency || 'INR')) + '</strong></div>';
                  }).join('')
                : '<div class="fieldops-empty">No estimate lines on this request.</div>';
            }
            if (detail.travel_mode) {
              setA('[data-approve-travel-mode]', String(detail.travel_mode).replace(/_/g, ' '));
            }
          }).catch(function () {});
        }
        return;
      }
      getJson(endpoints.travelBudgetDashboard, currentTravelFilters()).then(function (res) {
        lastTravelDashboard = res.data || {};
        var found = findTravelRequestById(requestId) || {};
        fill(found);
      }).catch(function () {
        fill({});
      });
    }

    function openTravelEmployeeDetail(employeeUserId) {
      if (!endpoints.travelBudgetEmployeeDetail) {
        toast('Employee travel summary is not available.');
        return;
      }
      var filters = currentTravelFilters();
      filters.employee_user_id = employeeUserId;
      getJson(endpoints.travelBudgetEmployeeDetail, filters).then(function (result) {
        var data = result.data || {};
        var emp = data.employee || {};
        var body = root.querySelector('[data-travel-emp-detail-body]');
        var sub = root.querySelector('[data-travel-emp-detail-subtitle]');
        if (sub) {
          var period = data.period || {};
          sub.textContent = (emp.employee_name || 'Employee') + ' · ' + (period.start || '') + ' → ' + (period.end || '');
        }
        if (!body) return;
        var html = '';
        html += '<div class="fieldops-detail-grid">' +
          '<div class="fieldops-detail-card"><span>Eligible Distance</span><strong>' + escapeHtml(formatKm(emp.distance_meters)) + '</strong></div>' +
          '<div class="fieldops-detail-card"><span>Estimated Cost</span><strong>' + escapeHtml(formatMoney(emp.estimated_cost, emp.currency || 'INR')) + '</strong></div>' +
          '<div class="fieldops-detail-card"><span>Requested</span><strong>' + escapeHtml(formatMoney(emp.requested_amount, emp.currency || 'INR')) + '</strong></div>' +
          '<div class="fieldops-detail-card"><span>Approved</span><strong>' + escapeHtml(formatMoney(emp.approved_amount, emp.currency || 'INR')) + '</strong></div>' +
          '<div class="fieldops-detail-card"><span>Allocated</span><strong>' + escapeHtml(formatMoney(emp.allocated_amount, emp.currency || 'INR')) + '</strong></div>' +
          '<div class="fieldops-detail-card"><span>Pending</span><strong>' + escapeHtml(String(emp.pending_count || 0)) + '</strong></div>' +
          '</div>';
        var assignments = data.assignments || [];
        html += '<div class="fieldops-detail-section" style="margin-top:0.85rem;"><h4>Assignments contributing distance</h4>';
        if (!assignments.length) {
          html += '<div class="fieldops-empty">No eligible field travel in this period.</div>';
        } else {
          html += '<div class="fieldops-table-wrap"><table class="fieldops-table"><thead><tr><th>Assignment</th><th>Date</th><th>Planned</th><th>Actual</th><th>Eligible</th><th>Est. cost</th><th>Request</th></tr></thead><tbody>';
          html += assignments.map(function (a) {
            return '<tr><td><strong>' + escapeHtml(a.assignment_title || a.assignment_no || ('#' + a.assignment_id)) + '</strong></td>' +
              '<td>' + escapeHtml(a.assignment_date || '—') + '</td>' +
              '<td>' + escapeHtml(formatKm(a.planned_distance_meters)) + '</td>' +
              '<td>' + escapeHtml(formatKm(a.actual_distance_meters)) + '</td>' +
              '<td>' + escapeHtml(formatKm(a.eligible_distance_meters)) + eligibleQualityBadge(a) + '</td>' +
              '<td>' + escapeHtml(formatMoney(a.estimated_cost, a.currency || 'INR')) + '</td>' +
              '<td>' + escapeHtml(travelStatusDisplay(a.request_status) || 'None') + '</td></tr>';
          }).join('');
          html += '</tbody></table></div>';
        }
        html += '</div>';
        body.innerHTML = html;
        openDrawer('travelEmployeeDetail');
        if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
      }).catch(function (error) {
        toast(error.message || 'Unable to load employee travel summary.');
      });
    }

    function loadTravelBudgetDashboard() {
      if (!endpoints.travelBudgetDashboard) return;
      var payload = currentTravelFilters();
      getJson(endpoints.travelBudgetDashboard, payload).then(function (result) {
        var data = result.data || {};
        lastTravelDashboard = data;
        var kpis = data.kpis || {};
        var setK = function (key, val) {
          var el = root.querySelector('[data-fieldops-travel-kpis] [data-k="' + key + '"]');
          if (el) el.textContent = val;
        };
        setK('distance', formatKm(kpis.eligible_distance_meters));
        setK('estimated', formatMoney(kpis.estimated_travel_cost, 'INR'));
        setK('requested', formatMoney(kpis.requested_amount, 'INR'));
        setK('approved', formatMoney(kpis.approved_amount, 'INR'));
        setK('allocated', formatMoney(kpis.allocated_amount, 'INR'));
        var pendingN = parseInt(kpis.pending_requests || 0, 10) || 0;
        setK('pending', pendingN + (pendingN === 1 ? ' request' : ' requests'));

        var empBody = root.querySelector('[data-fieldops-travel-employees]');
        var employees = data.employees || [];
        if (empBody) {
          if (!employees.length) {
            empBody.innerHTML = '<tr><td colspan="8"><div class="fieldops-empty">No eligible field travel in this period.</div></td></tr>';
          } else {
            empBody.innerHTML = employees.map(function (row) {
              return '<tr><td><strong>' + escapeHtml(row.employee_name || '-') + '</strong><small>' + escapeHtml(row.employee_code || '') + '</small></td>' +
                '<td>' + escapeHtml(formatKm(row.distance_meters)) + '</td>' +
                '<td>' + escapeHtml(formatMoney(row.estimated_cost, row.currency || 'INR')) + '</td>' +
                '<td>' + escapeHtml(formatMoney(row.requested_amount, row.currency || 'INR')) + '</td>' +
                '<td>' + escapeHtml(formatMoney(row.approved_amount, row.currency || 'INR')) + '</td>' +
                '<td>' + escapeHtml(formatMoney(row.allocated_amount, row.currency || 'INR')) + '</td>' +
                '<td>' + escapeHtml(String(row.pending_count || 0)) + '</td>' +
                '<td><button type="button" class="fieldops-btn" data-fieldops-travel-emp-view="' + escapeHtml(row.employee_user_id) + '">View</button></td></tr>';
            }).join('');
          }
        }

        var reqBody = root.querySelector('[data-fieldops-travel-requests]');
        var requests = data.requests || [];
        var requestCount = root.querySelector('[data-fieldops-travel-request-count]');
        if (requestCount) requestCount.textContent = requests.length + (requests.length === 1 ? ' request' : ' requests');
        if (reqBody) {
          if (!requests.length) {
            reqBody.innerHTML = '<tr><td colspan="9"><div class="fieldops-empty">No travel budget requests in this period.</div></td></tr>';
          } else {
            reqBody.innerHTML = requests.map(function (req) {
              var actions = '';
              var st = String(req.status || '');
              if (st === 'submitted') {
                actions += '<button type="button" class="fieldops-btn primary" data-fieldops-travel-approve="' + escapeHtml(req.id) + '">Approve</button>';
                actions += '<button type="button" class="fieldops-btn" data-fieldops-travel-reject="' + escapeHtml(req.id) + '">Reject</button>';
              } else if (st === 'approved') {
                actions += '<button type="button" class="fieldops-btn primary" data-fieldops-travel-allocate="' + escapeHtml(req.id) + '">Mark Budget Allocated</button>';
              } else {
                actions = '<button type="button" class="fieldops-btn" data-fieldops-travel-view="' + escapeHtml(req.id) + '">View</button>';
              }
              return '<tr><td><strong>' + escapeHtml(req.employee_name || '-') + '</strong></td>' +
                '<td><strong>' + escapeHtml(req.assignment_title || req.assignment_no || ('#' + req.assignment_id)) + '</strong><small>' + escapeHtml(req.site_name || req.destination_address || '') + '</small></td>' +
                '<td>' + escapeHtml(travelRequestDate(req)) + '</td>' +
                '<td>' + escapeHtml(travelDistanceBasisLabel(req)) + '</td>' +
                '<td>' + escapeHtml(formatMoney(req.estimated_amount, req.snapshot_currency || 'INR')) + '</td>' +
                '<td>' + escapeHtml(formatMoney(req.requested_amount, req.snapshot_currency || 'INR')) + '</td>' +
                '<td>' + escapeHtml(formatMoney(req.approved_amount, req.snapshot_currency || 'INR')) + '</td>' +
                '<td><span class="fieldops-badge">' + escapeHtml(travelStatusDisplay(req.status)) + '</span></td>' +
                '<td><div class="fieldops-actions">' + actions + '</div></td></tr>';
            }).join('');
          }
        }
        if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
      }).catch(function (error) {
        toast(error.message || 'Unable to load travel budget.');
      });
    }

    function setOverviewTravelMetric(name, value) {
      var el = root.querySelector('[data-fo-overview-travel="' + name + '"]');
      if (el) el.textContent = value;
    }

    function renderOverviewTravelSummary(summary, note) {
      summary = summary || {};
      var pending = parseInt(summary.submitted_count || 0, 10) || 0;
      setOverviewTravelMetric('claims', String(parseInt(summary.total_claims || 0, 10) || 0));
      setOverviewTravelMetric('pending', String(pending));
      setOverviewTravelMetric('returned', String(parseInt(summary.returned_count || 0, 10) || 0));
      setOverviewTravelMetric('done', formatMoney(summary.done_amount || 0, 'INR'));
      var pendingKpi = root.querySelector('[data-fo-overview-pending-claims]');
      var caption = root.querySelector('[data-fo-overview-claims-caption]');
      var summaryNote = root.querySelector('[data-fo-overview-travel-note]');
      if (pendingKpi) pendingKpi.textContent = String(pending);
      if (caption) caption.textContent = pending === 1 ? 'Claim awaiting review' : 'Claims awaiting review';
      if (summaryNote) summaryNote.textContent = note || 'Simple employee expense claims with attached bills.';
    }

    var overviewTravelPending = null;
    function loadOverviewTravelSummary() {
      if (overviewTravelPending) return overviewTravelPending;
      if (!root.querySelector('[data-fo-overview-travel-summary]')) return;
      if (!endpoints.expenseClaimWorkspace) {
        renderOverviewTravelSummary({}, 'Expense claim data is not available for this account.');
        return;
      }
      overviewTravelPending = getJson(endpoints.expenseClaimWorkspace, {}).then(function (result) {
        if (!root.isConnected) return;
        var data = result.data || {};
        renderOverviewTravelSummary(data.summary || {}, 'Employee expenses and manager-review status. Finance integration is not enabled.');
      }).catch(function () {
        if (root.isConnected) renderOverviewTravelSummary({}, 'Expense claim data is unavailable right now.');
      }).finally(function () { overviewTravelPending = null; });
      return overviewTravelPending;
    }

    function syncTravelAssignEmptyState(policies) {
      policies = Array.isArray(policies) ? policies : [];
      var active = policies.filter(function (p) { return String(p.status) === 'active'; });
      var emptyEl = root.querySelector('[data-travel-assign-empty]');
      var fieldsEl = root.querySelector('[data-travel-assign-fields]');
      var footEl = root.querySelector('[data-travel-assign-foot]');
      var hasActive = active.length > 0;
      if (emptyEl) emptyEl.hidden = hasActive;
      if (fieldsEl) fieldsEl.hidden = !hasActive;
      if (footEl) footEl.hidden = !hasActive;
    }

    function loadTravelPoliciesIntoUi() {
      if (!endpoints.travelPolicies) return;
      getJson(endpoints.travelPolicies).then(function (result) {
        var policies = (result.data && result.data.policies) ? result.data.policies : [];
        var list = root.querySelector('[data-fieldops-travel-policy-list]');
        if (list) {
          if (!policies.length) {
            list.innerHTML = '<div class="fieldops-empty"><strong>No travel policies configured.</strong><p style="margin-top:0.35rem;">Create a policy to calculate travel budgets.</p></div>';
          } else {
            list.innerHTML = policies.map(function (p) {
              return '<button type="button" class="fieldops-location-result" data-fieldops-edit-travel-policy-id="' + escapeHtml(p.id) + '"><strong>' +
                escapeHtml(p.policy_name || 'Policy') + (p.is_default ? ' · Default' : '') + '</strong><span>' +
                escapeHtml(p.label || '') + ' · ' + escapeHtml(p.status || '') + '</span></button>';
            }).join('');
            list._policies = policies;
          }
        }
        var assignSelect = root.querySelector('[data-travel-assign-select]');
        if (assignSelect) {
          var html = '<option value="">Brand default / not configured</option>';
          policies.forEach(function (p) {
            if (String(p.status) !== 'active') return;
            html += '<option value="' + escapeHtml(p.id) + '">' + escapeHtml(p.policy_name || ('Policy #' + p.id)) + '</option>';
          });
          assignSelect.innerHTML = html;
        }
        syncTravelAssignEmptyState(policies);
      }).catch(function () {});
    }

    function syncTravelPolicyMethodFields() {
      var form = root.querySelector('[data-fieldops-form="travelPolicy"]');
      if (!form) return;
      var method = (form.querySelector('[data-travel-method]') || {}).value || 'per_km';
      form.querySelectorAll('[data-travel-perkm]').forEach(function (el) { el.hidden = method === 'fuel_formula'; });
      form.querySelectorAll('[data-travel-fuel]').forEach(function (el) { el.hidden = method !== 'fuel_formula'; });
    }

    // Existing profiles are edited from their saved values, not starter defaults.
    function fillProfileForm(form, userId) {
      var p = (config.profiles || []).find(function(row){return String(row.user_id) === String(userId);});
      form.elements.user_id.value = String(userId || '');
      ['profile_name','default_radius_meters','notes'].forEach(function(k){if(form.elements[k])form.elements[k].value=p&&p[k]!=null?p[k]:({profile_name:'Field Agent',default_radius_meters:100,notes:''}[k]);});
      ['tracking_required','proof_required','geofence_required','manager_review_required','field_work_enabled'].forEach(function(k){if(form.elements[k])form.elements[k].checked=p?(k==='field_work_enabled'?p.status==='active':String(p[k])==='1'):true;});
      var title=form.closest('[data-fieldops-drawer]').querySelector('h3'); if(title)title.textContent=p?'Edit Field Team Member':'Configure Field Team Member';
    }
    var pfForm=root.querySelector('[data-fieldops-drawer="fieldProfile"] form');
    if(pfForm)pfForm.elements.user_id.addEventListener('change',function(){fillProfileForm(pfForm,this.value);});
    var profileSearch=root.querySelector('[data-fo-profile-search]'), profileFilter=root.querySelector('[data-fo-profile-filter]');
    function filterProfiles(){var q=String(profileSearch.value||'').trim().toLowerCase(),st=profileFilter.value;var count=0;root.querySelectorAll('[data-fo-profile-row]').forEach(function(row){row.hidden=!!((q&&row.textContent.toLowerCase().indexOf(q)<0)||(st&&row.dataset.profileStatus!==st));if(!row.hidden)count++;});var empty=root.querySelector('[data-fo-profile-empty]');if(empty)empty.hidden=count!==0;}
    if(profileSearch&&profileFilter){profileSearch.addEventListener('input',filterProfiles);profileFilter.addEventListener('change',filterProfiles);}
    var profileMenu=null, profileTrigger=null;
    function closeProfileMenu(){if(profileMenu&&profileMenu.open)profileMenu.close();}
    root.addEventListener('click',function(event){
      var trigger=event.target.closest('[data-fo-profile-menu]'); if(!trigger)return;
      var p=(config.profiles||[]).find(function(row){return String(row.id)===trigger.dataset.foProfileMenu;}); if(!p)return;
      if(!profileMenu){profileMenu=document.createElement('dialog');profileMenu.className='fo-set-menu';profileMenu.setAttribute('aria-label','Field profile actions');root.appendChild(profileMenu);profileMenu.addEventListener('close',function(){if(profileTrigger)profileTrigger.setAttribute('aria-expanded','false');});profileMenu.addEventListener('click',function(e){if(e.target===profileMenu){var rect=profileMenu.getBoundingClientRect();if(e.clientX<rect.left||e.clientX>rect.right||e.clientY<rect.top||e.clientY>rect.bottom)closeProfileMenu();}});}
      closeProfileMenu();profileTrigger=trigger;profileMenu.innerHTML='';
      var edit=document.createElement('button');edit.type='button';edit.innerHTML='<i data-lucide="pencil"></i> Edit profile';edit.onclick=function(){closeProfileMenu();if(pfForm){pfForm.dataset.profileUser=p.user_id;openDrawer('fieldProfile');}};profileMenu.appendChild(edit);
      var toggle=document.createElement('button');toggle.type='button';toggle.innerHTML='<i data-lucide="power"></i> '+(p.status==='active'?'Disable':'Enable');toggle.onclick=function(){closeProfileMenu();if(trigger.disabled||!endpoints.profileStatusBase||!window.confirm((p.status==='active'?'Disable':'Enable')+' this field profile?'))return;trigger.disabled=true;postJson(endpoints.profileStatusBase+'/'+encodeURIComponent(p.id),{status:p.status==='active'?'inactive':'active'}).then(function(){toast('Profile status updated.');reload();}).catch(function(e){trigger.disabled=false;toast(e.message||'Unable to update profile status.');});};profileMenu.appendChild(toggle);
      profileMenu.showModal();trigger.setAttribute('aria-expanded','true');var rect=trigger.getBoundingClientRect(), m=profileMenu.getBoundingClientRect();profileMenu.style.left=Math.max(8,Math.min(rect.right-m.width,window.innerWidth-m.width-8))+'px';profileMenu.style.top=Math.max(8,rect.bottom+m.height+8>window.innerHeight?rect.top-m.height-4:rect.bottom+4)+'px';if(window.lucide)window.lucide.createIcons();
    });
    // Settings two-panel view: left list picks which detail shows on the right.
    function selectSetting(key, userAction) {
      var split = root.querySelector('[data-fo-settings-split]');
      if (!split || !split.querySelector('[data-fo-settings-detail="' + key + '"]')) return;
      split.querySelectorAll('.fo-set-record[data-fo-settings-pick]').forEach(function (record) {
        var on = record.getAttribute('data-fo-settings-pick') === key;
        record.classList.toggle('is-active', on);
        if (on) record.setAttribute('aria-current', 'true'); else record.removeAttribute('aria-current');
      });
      split.querySelectorAll('[data-fo-settings-detail]').forEach(function (section) {
        section.hidden = section.getAttribute('data-fo-settings-detail') !== key;
      });
      try { window.sessionStorage.setItem('fo-settings-selected', key); } catch (e) {}
      if (userAction && window.matchMedia && window.matchMedia('(max-width: 1000px)').matches) {
        var pane = split.querySelector('[data-fo-settings-detail-pane]');
        if (pane && pane.scrollIntoView) pane.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
      if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons();
    }
    root.addEventListener('click', function (event) {
      var pick = event.target.closest('[data-fo-settings-pick]');
      if (pick) selectSetting(pick.getAttribute('data-fo-settings-pick'), true);
    });
    (function () {
      var saved = '';
      try { saved = window.sessionStorage.getItem('fo-settings-selected') || ''; } catch (e) {}
      if (saved && saved !== 'fieldteam') selectSetting(saved, false);
    })();

    var settingsSearch = root.querySelector('[data-fo-settings-search]');
    if (settingsSearch) {
      settingsSearch.addEventListener('input', function () {
        var term = String(settingsSearch.value || '').toLowerCase().trim();
        var visible = 0;
        root.querySelectorAll('[data-fo-settings-card]').forEach(function (card) {
          var matches = !term || String(card.textContent || '').toLowerCase().indexOf(term) !== -1;
          card.hidden = !matches;
          if (matches) visible += 1;
        });
        var empty = root.querySelector('[data-fo-settings-empty]');
        if (empty) empty.hidden = visible !== 0;
      });
    }

    root.addEventListener('click', function (event) {
      var settingsInfo = event.target.closest('[data-fo-settings-info]');
      if (settingsInfo) {
        openSettingsInfo(settingsInfo.getAttribute('data-fo-settings-info'));
        return;
      }
      var relatedSetting = event.target.closest('[data-fo-settings-open-related]');
      if (relatedSetting && relatedSetting.getAttribute('data-fo-settings-open-related')) {
        openDrawer(relatedSetting.getAttribute('data-fo-settings-open-related'));
        return;
      }
      var editWorkType = event.target.closest('[data-fieldops-edit-work-type]');
      if (editWorkType) {
        var selectedWorkType = workTypeMeta(editWorkType.getAttribute('data-fieldops-edit-work-type'));
        var workTypeForm = root.querySelector('[data-fieldops-form="workType"]');
        if (!selectedWorkType || !workTypeForm) return;
        ['id', 'type_code', 'type_name', 'description', 'default_radius_meters', 'default_duration_minutes', 'status'].forEach(function (key) {
          var control = workTypeForm.querySelector('[name="' + key + '"]');
          if (control) control.value = selectedWorkType[key] == null ? '' : selectedWorkType[key];
        });
        ['default_tracking_required', 'default_proof_required', 'default_geofence_required', 'default_manager_review_required'].forEach(function (key) {
          var checkbox = workTypeForm.querySelector('[name="' + key + '"]');
          if (checkbox) checkbox.checked = String(selectedWorkType[key] || '0') === '1';
        });
        workTypeEditing = true;
        openDrawer('workType');
        return;
      }
      var liveSideTab = event.target.closest('[data-fo-live-side-tab]');
      if (liveSideTab) {
        var liveSide = liveSideTab.getAttribute('data-fo-live-side-tab') || 'activity';
        root.querySelectorAll('[data-fo-live-side-tab]').forEach(function (tabEl) {
          var active = tabEl.getAttribute('data-fo-live-side-tab') === liveSide;
          tabEl.classList.toggle('active', active);
          tabEl.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        var activityPanel = root.querySelector('[data-fo-live-activity]');
        var alertsPanel = root.querySelector('[data-fo-live-alerts]');
        if (activityPanel) activityPanel.hidden = liveSide !== 'activity';
        if (alertsPanel) alertsPanel.hidden = liveSide !== 'alerts';
        return;
      }
      var liveSession = event.target.closest('[data-fo-live-session]');
      if (liveSession) {
        var sessionId = String(liveSession.getAttribute('data-fo-live-session') || '');
        var selectedSession = liveSessions.filter(function (item) { return String(item.id || '') === sessionId; })[0];
        if (selectedSession) openLiveSessionDetail(selectedSession);
        return;
      }
      var sessionRefresh = event.target.closest('[data-fo-assignment-session-refresh]');
      if (sessionRefresh) { refreshAssignmentSessions(); return; }
      var sessionPick = event.target.closest('[data-fo-assignment-session-pick]');
      if (sessionPick) {
        var clickedSession = sessionPick.getAttribute('data-fo-assignment-session-pick') || '';
        selectedAssignmentSessionId = selectedAssignmentSessionId === clickedSession ? '' : clickedSession;
        renderAssignmentSessions();
        return;
      }
      var sessionFocus = event.target.closest('[data-fo-assignment-session-focus]');
      if (sessionFocus) {
        focusAssignmentSession(sessionFocus.getAttribute('data-fo-assignment-session-focus') || '');
        return;
      }
      var openLocation = event.target.closest('[data-fo-open-assignment-location]');
      if (openLocation) { openFieldWorkLocation(openLocation.getAttribute('data-fo-open-assignment-location')); return; }
      var workBack = event.target.closest('[data-fo-work-back]');
      if (workBack) {
        if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.navigate === 'function') {
          window.HRMS_ADMIN.navigate('field-operations-field-work', { assignment_id: null });
        } else {
          window.location.hash = 'field-operations-field-work';
        }
        return;
      }
      if (event.target.closest('[data-fwr-clear-filters]')) {
        clearFieldWorkFilters();
        return;
      }
      if (event.target.closest('[data-fwr-clear-search]')) {
        var searchInput = root.querySelector('[data-fo-work-filter="q"]');
        if (searchInput) searchInput.value = '';
        fieldWorkRegisterPage = 1;
        filterFieldWorkList();
        return;
      }
      var pageBtn = event.target.closest('[data-fwr-page]');
      if (pageBtn) {
        var pageAction = pageBtn.getAttribute('data-fwr-page');
        if (pageAction === 'prev' && fieldWorkRegisterPage > 1) fieldWorkRegisterPage -= 1;
        if (pageAction === 'next') fieldWorkRegisterPage += 1;
        filterFieldWorkList();
        return;
      }
      var workItem = event.target.closest('[data-fo-work-item]');
      if (workItem) {
        openFieldWorkPage(workItem.getAttribute('data-fo-work-item'));
        return;
      }
      var workDetailTab = event.target.closest('[data-fo-work-detail-tab]');
      if (workDetailTab && selectedFieldWork) {
        selectedFieldWorkTab = workDetailTab.getAttribute('data-fo-work-detail-tab') || 'overview';
        renderFieldWorkDetail();
        return;
      }
      var tab = event.target.closest('[data-fieldops-tab]');
      if (tab) {
        setTab(tab.getAttribute('data-fieldops-tab'));
        return;
      }
      var tabGo = event.target.closest('[data-fieldops-tab-go]');
      if (tabGo) {
        setTab(tabGo.getAttribute('data-fieldops-tab-go'));
        return;
      }
      var refresh=event.target.closest('[data-fo-map-refresh]');
      if(refresh){
        if(refresh.disabled||selectedFieldWorkTab!=='location')return;if(resumeDetailPending){toast('Map refresh already in progress.');return;}refresh.disabled=true;refresh.setAttribute('aria-busy','true');refresh.textContent='Refreshing…';
        var id=selectedFieldWorkId;fieldWorkMapPreserveView=!!fieldWorkMap;refreshAssignmentSessions();
        loadFieldWorkRouteEvidence(id,true).then(function(ok){if(root.isConnected&&selectedFieldWorkId===id&&selectedFieldWorkTab==='location')toast(ok?'Map data refreshed.':'Unable to refresh map. Existing route retained.');}).finally(function(){if(refresh.isConnected){refresh.disabled=false;refresh.removeAttribute('aria-busy');refresh.textContent='Refresh map'}});
        return;
      }
      var reviewRefresh=event.target.closest('[data-fo-review-map-refresh]');
      if(reviewRefresh){if(reviewRefresh.disabled||!reviewState.assignmentId||!reviewState.assignment||!endpoints.routeSummary)return;var rid=reviewState.assignmentId;reviewRefresh.disabled=true;reviewRefresh.textContent='Refreshing…';
        getJson(endpoints.routeSummary,{assignment_id:rid}).then(function(result){if(!root.isConnected||!reviewRefresh.isConnected||reviewState.assignmentId!==rid)return;var center=reviewMap&&reviewMap.getCenter(),zoom=reviewMap&&reviewMap.getZoom();var note=root.querySelector('[data-fieldops-review-notes]');reviewState.routeSummary=result.data||{};renderReviewDrawer(reviewState.assignment,reviewState.routeSummary,{notes:note?note.value:'',center:center,zoom:zoom});toast('Route evidence refreshed. Manager notes retained.');}).catch(function(){if(reviewRefresh.isConnected)toast('Unable to refresh route map.');}).finally(function(){if(reviewRefresh.isConnected){reviewRefresh.disabled=false;reviewRefresh.textContent='Refresh map'}});return;}
      var expandMap = event.target.closest('[data-fo-mobile-map-expand]');
      if (expandMap) { setOverviewMobileExpanded(!root.classList.contains('fo-mobile-map-full')); return; }
      var overviewRefresh=event.target.closest('[data-fo-overview-map-refresh]');
      if(overviewRefresh){if(overviewRefresh.disabled)return;overviewRefresh.disabled=true;overviewRefresh.setAttribute('aria-busy','true');overviewManualRefresh=!!overviewMap;
        Promise.resolve(loadOverviewFieldTeam()).finally(function(){overviewManualRefresh=false;if(overviewRefresh.isConnected){overviewRefresh.disabled=false;overviewRefresh.removeAttribute('aria-busy')}if(overviewMap)overviewMap.invalidateSize()});return;}
      var overviewToggle = event.target.closest('[data-fo-overview-demo-toggle]');
      if (overviewToggle) { overviewToggleDemo(); return; }
      var overviewToggleRoster = event.target.closest('[data-fo-overview-roster-toggle]');
      if (overviewToggleRoster) { setOverviewRosterVisible(!overviewRosterVisible); return; }
      var overviewHideRoster = event.target.closest('[data-fo-overview-roster-hide]');
      if (overviewHideRoster) { setOverviewRosterVisible(false); return; }
      var overviewShowRoster = event.target.closest('[data-fo-overview-roster-show]');
      if (overviewShowRoster) { setOverviewRosterVisible(true); return; }
      var overviewLocateClear = event.target.closest('[data-fo-overview-locate-clear]');
      if (overviewLocateClear) { clearOverviewLocationFilter(); return; }
      var overviewLocatePick = event.target.closest('[data-fo-overview-locate-pick]');
      if (overviewLocatePick) {
        var pickIndex = parseInt(overviewLocatePick.getAttribute('data-fo-overview-locate-pick'), 10);
        applyOverviewLocation(overviewLocateResults[pickIndex] || null);
        return;
      }
      var overviewFocus = event.target.closest('[data-fo-overview-focus]');
      if (overviewFocus) { overviewSelectMember(overviewFocus.getAttribute('data-fo-overview-focus'), true); return; }
      var overviewClose = event.target.closest('[data-fo-overview-close-selected]');
      if (overviewClose) { overviewSelectedId=null; renderOverviewSelection(null); root.querySelectorAll('.fo-overview-team-item.selected').forEach(function (row) { row.classList.remove('selected'); }); return; }
      var overviewFilterBtn = event.target.closest('[data-fo-overview-filter]');
      if (overviewFilterBtn) {
        overviewFilter = overviewFilterBtn.getAttribute('data-fo-overview-filter') || 'all';
        root.querySelectorAll('[data-fo-overview-filter]').forEach(function (btn) { var active=btn === overviewFilterBtn; btn.classList.toggle('active',active); btn.setAttribute('aria-pressed',active?'true':'false'); });
        overviewApplyFilters(); return;
      }
      var overviewAssign = event.target.closest('[data-fo-overview-assign]');
      if (overviewAssign) {
        openAssignFromTeam(overviewAssign.getAttribute('data-fo-overview-assign'), overviewAssign.getAttribute('data-fo-overview-assign-name') || '');
        return;
      }
      var routeBtn = event.target.closest('[data-fieldops-route]');
      if (routeBtn) {
        viewAssignmentRoute(routeBtn.getAttribute('data-fieldops-route'));
        return;
      }
      var navBtn = event.target.closest('[data-fieldops-nav-lat]');
      if (navBtn) {
        openNavigationTo(navBtn.getAttribute('data-fieldops-nav-lat'), navBtn.getAttribute('data-fieldops-nav-lng'));
        return;
      }
      var liveRefresh = event.target.closest('[data-fieldops-live-refresh]');
      if (liveRefresh) {
        refreshLiveSessions();
        return;
      }
      var pickerRefresh=event.target.closest('[data-fieldops-map-refresh]');
      if(pickerRefresh){var pickerForm=destinationFormFromContext(pickerRefresh);var pickerState=pickerForm&&getDestinationPickerState(pickerForm);if(pickerState&&pickerState.map&&window.L){pickerState.map.invalidateSize();pickerState.map.eachLayer(function(layer){if(layer instanceof window.L.TileLayer)layer.redraw()});}else toast('Map unavailable.');return;}
      var locationSearchBtn = event.target.closest('[data-fieldops-location-search]');
      if (locationSearchBtn) {
        searchDestinationLocations(locationSearchBtn);
        return;
      }
      var locationCurrentBtn = event.target.closest('[data-fieldops-location-current]');
      if (locationCurrentBtn) {
        useCurrentLocationForDestination(locationCurrentBtn);
        return;
      }
      var locationResultBtn = event.target.closest('[data-fieldops-location-result]');
      if (locationResultBtn) {
        chooseLocationResult(locationResultBtn.getAttribute('data-fieldops-location-result'), locationResultBtn);
        return;
      }
      var open = event.target.closest('[data-fieldops-open]');
      if (open) {
        openDrawer(open.getAttribute('data-fieldops-open'));
        return;
      }
      var travelRefresh = event.target.closest('[data-fieldops-travel-refresh]');
      if (travelRefresh) {
        loadTravelBudgetDashboard();
        return;
      }
      var newTravelRequest = event.target.closest('[data-fieldops-new-travel-request]');
      if (newTravelRequest) {
        openTravelBudgetRequest(0, true);
        return;
      }
      var myTravelView = event.target.closest('[data-fieldops-my-travel-view]');
      if (myTravelView) {
        openMyTravelRequestDetail(myTravelView.getAttribute('data-fieldops-my-travel-view'));
        return;
      }
      var existingTravelRequest = event.target.closest('[data-travel-existing-request]');
      if (existingTravelRequest) {
        var existingId = existingTravelRequest.getAttribute('data-request-id') || '';
        closeDrawers();
        if (existingId) {
          openMyTravelRequestDetail(existingId);
        } else {
          toast('Existing travel budget request details are unavailable.');
        }
        return;
      }
      var editMyTravelRequest = event.target.closest('[data-fieldops-my-travel-edit]');
      if (editMyTravelRequest) {
        var editId = editMyTravelRequest.getAttribute('data-request-id') || '';
        var editReq = currentMyTravelRequestDetail && String(currentMyTravelRequestDetail.id) === String(editId) ? currentMyTravelRequestDetail : findMyTravelRequestById(editId);
        closeDrawers();
        openTravelBudgetRequestEdit(editReq);
        return;
      }
      var cancelMyTravelRequest = event.target.closest('[data-fieldops-my-travel-cancel]');
      if (cancelMyTravelRequest) {
        var cancelId = cancelMyTravelRequest.getAttribute('data-request-id') || '';
        if (!cancelId || !endpoints.travelBudgetMyRequestCancel) { toast('Cancel request is unavailable.'); return; }
        if (!window.confirm('Cancel this submitted travel budget request?')) return;
        postJson(endpoints.travelBudgetMyRequestCancel, { request_id: cancelId }).then(function () {
          toast('Travel budget request cancelled.');
          closeDrawers();
          currentMyTravelRequestDetail = null;
          loadMyTravelBudgetRequests();
          if (root.querySelector('[data-fieldops-panel="travelbudget"].is-active')) loadTravelBudgetDashboard();
        }).catch(function (error) { toast(error.message || 'Unable to cancel request.'); });
        return;
      }

      var requestTravel = event.target.closest('[data-fieldops-request-travel-budget]');
      if (requestTravel) {
        openTravelBudgetRequest(requestTravel.getAttribute('data-assignment-id') || travelDetailAssignmentId);
        return;
      }
      var empViewBtn = event.target.closest('[data-fieldops-travel-emp-view]');
      if (empViewBtn) {
        openTravelEmployeeDetail(empViewBtn.getAttribute('data-fieldops-travel-emp-view'));
        return;
      }
      var viewTravel = event.target.closest('[data-fieldops-travel-view]');
      if (viewTravel) {
        openTravelApproveDrawer(viewTravel.getAttribute('data-fieldops-travel-view'), 'view');
        return;
      }
      var approveTravel = event.target.closest('[data-fieldops-travel-approve]');
      if (approveTravel) {
        openTravelApproveDrawer(approveTravel.getAttribute('data-fieldops-travel-approve'), 'approve');
        return;
      }
      var rejectTravel = event.target.closest('[data-fieldops-travel-reject]');
      if (rejectTravel) {
        var rejectNote = window.prompt('Rejection note (optional):', '') || '';
        postJson(endpoints.travelBudgetReview, {
          request_id: rejectTravel.getAttribute('data-fieldops-travel-reject'),
          decision: 'rejected',
          manager_note: rejectNote
        }).then(function () {
          toast('Travel budget rejected.');
          loadTravelBudgetDashboard();
        }).catch(function (error) { toast(error.message || 'Reject failed.'); });
        return;
      }
      var approveRejectBtn = event.target.closest('[data-fieldops-travel-approve-reject]');
      if (approveRejectBtn) {
        var rejectForm = root.querySelector('[data-fieldops-form="travelApprove"]');
        if (!rejectForm) return;
        var rejectPayload = {
          request_id: (rejectForm.querySelector('[name="request_id"]') || {}).value,
          decision: 'rejected',
          manager_note: (rejectForm.querySelector('[name="manager_note"]') || {}).value || ''
        };
        postJson(endpoints.travelBudgetReview, rejectPayload).then(function () {
          toast('Travel budget rejected.');
          closeDrawers();
          loadTravelBudgetDashboard();
        }).catch(function (error) { toast(error.message || 'Reject failed.'); });
        return;
      }
      var allocateTravel = event.target.closest('[data-fieldops-travel-allocate]');
      if (allocateTravel) {
        var allocId = allocateTravel.getAttribute('data-fieldops-travel-allocate');
        var allocForm = root.querySelector('[data-fieldops-form="travelAllocate"]');
        if (allocForm) {
          allocForm.querySelector('[name="request_id"]').value = allocId;
          var found = findTravelRequestById(allocId);
          var applyAlloc = function (row) {
            var setA = function (sel, val) { var el = allocForm.querySelector(sel); if (el) el.value = val || ''; };
            setA('[data-alloc-employee]', row.employee_name || '');
            setA('[data-alloc-assignment]', row.assignment_title || row.assignment_no || '');
            setA('[data-alloc-approved]', formatMoney(row.approved_amount, row.snapshot_currency || 'INR'));
            setA('[name="allocated_amount"]', row.approved_amount || '');
            openDrawer('travelAllocate');
          };
          if (found) {
            applyAlloc(found);
          } else {
            getJson(endpoints.travelBudgetDashboard, currentTravelFilters()).then(function (res) {
              lastTravelDashboard = res.data || {};
              applyAlloc(findTravelRequestById(allocId) || {});
            }).catch(function () { openDrawer('travelAllocate'); });
          }
        }
        return;
      }
      var editTravelPolicy = event.target.closest('[data-fieldops-edit-travel-policy-id]');
      if (editTravelPolicy) {
        var listEl = root.querySelector('[data-fieldops-travel-policy-list]');
        var policiesCache = listEl && Array.isArray(listEl._policies) ? listEl._policies : [];
        var policyId = parseInt(editTravelPolicy.getAttribute('data-fieldops-edit-travel-policy-id'), 10);
        var policy = null;
        policiesCache.forEach(function (p) { if (parseInt(p.id, 10) === policyId) policy = p; });
        var pForm = root.querySelector('[data-fieldops-form="travelPolicy"]');
        if (pForm && policy) {
          ['id', 'policy_name', 'calculation_method', 'fuel_energy_type', 'vehicle_type', 'currency', 'rate_per_km', 'mileage_km_per_liter', 'fuel_price_per_liter', 'notes'].forEach(function (key) {
            var input = pForm.querySelector('[name="' + key + '"]');
            if (!input) return;
            input.value = policy[key] == null ? '' : policy[key];
          });
          var isDefault = pForm.querySelector('[name="is_default"]');
          if (isDefault) isDefault.checked = !!policy.is_default;
          var statusActive = pForm.querySelector('[name="status_active"]');
          if (statusActive) statusActive.checked = String(policy.status || '') === 'active';
          syncTravelPolicyMethodFields();
        }
        return;
      }
      if (event.target.closest('[data-fieldops-close]')) {
        closeDrawers();
        return;
      }
      if (event.target.closest('[data-fieldops-action="reload"]')) {
        reload();
        return;
      }
      var startWorkBtn = event.target.closest('[data-fieldops-start-work]');
      if (startWorkBtn) {
        startWork(startWorkBtn.getAttribute('data-fieldops-start-work'));
        return;
      }
      var endWorkBtn = event.target.closest('[data-fieldops-end-work]');
      if (endWorkBtn) {
        openCompletionDrawer(endWorkBtn.getAttribute('data-fieldops-end-work'), 'final_submit');
        return;
      }
      var endWorkDayBtn = event.target.closest('[data-fieldops-end-work-day]');
      if (endWorkDayBtn) {
        openCompletionDrawer(endWorkDayBtn.getAttribute('data-fieldops-end-work-day'), 'continue_tomorrow');
        return;
      }
      // Phase 1: Field team reload
      if (event.target.closest('[data-fieldops-action="reloadFieldTeam"]')) {
        loadFieldTeam();
        return;
      }
      // Field Profiles: enable/disable field work for a specific employee profile
      var profileStatusBtn = event.target.closest('[data-fieldops-profile-status-id]');
      if (profileStatusBtn) {
        var profileId = profileStatusBtn.getAttribute('data-fieldops-profile-status-id');
        var nextStatus = profileStatusBtn.getAttribute('data-fieldops-profile-status-value') || 'inactive';
        if (!endpoints.profileStatusBase) {
          toast('Profile status endpoint not configured.');
          return;
        }
        postJson(endpoints.profileStatusBase + '/' + encodeURIComponent(profileId), { status: nextStatus })
          .then(function () {
            toast('Profile status updated.');
            reload();
          })
          .catch(function (error) {
            toast(error.message || 'Unable to update profile status.');
          });
        return;
      }
      // Phase 1: Assign from field team
      var assignFromTeamBtn = event.target.closest('[data-fo-assign-employee]');
      if (assignFromTeamBtn) {
        openAssignFromTeam(assignFromTeamBtn.getAttribute('data-fo-assign-employee'));
        return;
      }
      var proofBtn = event.target.closest('[data-fieldops-proof]');
      if (proofBtn) {
        uploadProof(proofBtn.getAttribute('data-fieldops-proof'));
        return;
      }
      var archiveBtn = event.target.closest('[data-fieldops-archive]');
      if (archiveBtn) {
        archiveAssignment(archiveBtn.getAttribute('data-fieldops-archive'));
        return;
      }
      var restoreBtn = event.target.closest('[data-fieldops-restore]');
      if (restoreBtn) {
        restoreAssignment(restoreBtn.getAttribute('data-fieldops-restore'));
        return;
      }
      var detailBtn = event.target.closest('[data-fieldops-detail]');
      if (detailBtn) {
        showDetail(detailBtn.getAttribute('data-fieldops-detail'));
        return;
      }
      var reviewSubmitBtn = event.target.closest('[data-fieldops-review-submit]');
      if (reviewSubmitBtn) {
        submitReviewDecision(reviewSubmitBtn.getAttribute('data-fieldops-review-submit'));
        return;
      }
      var reviewBtn = event.target.closest('[data-fieldops-review]');
      if (reviewBtn) {
        var reviewAssignmentId = reviewBtn.getAttribute('data-fieldops-review') || reviewBtn.getAttribute('data-assignment-id') || '';
        if (!reviewAssignmentId) {
          var reviewRow = reviewBtn.closest('[data-fieldops-review-row]');
          reviewAssignmentId = reviewRow ? reviewRow.getAttribute('data-fieldops-review-row') : '';
        }
        reviewAssignment(reviewAssignmentId);
        return;
      }
    });

    root.addEventListener('keydown', function (event) {
      var query = event.target.closest ? event.target.closest('[data-fieldops-location-query]') : null;
      if (query && event.key === 'Enter') {
        event.preventDefault();
        searchDestinationLocations(query);
      }
    });

    var travelAssignmentPicker = root.querySelector('[data-travel-assignment-picker]');
    if (travelAssignmentPicker) {
      travelAssignmentPicker.addEventListener('change', function () {
        var assignmentId = parseInt(travelAssignmentPicker.value || 0, 10);
        var form = root.querySelector('[data-fieldops-form="travelBudgetRequest"]');
        if (!assignmentId) {
          resetTravelBudgetRequestForm();
          travelAssignmentPicker = root.querySelector('[data-travel-assignment-picker]');
          return;
        }
        loadTravelBudgetRequestPreview(assignmentId);
      });
    }

    var completionForm = root.querySelector('[data-fieldops-completion-form]');
    if (completionForm) {
      completionForm.addEventListener('submit', function (event) {
        event.preventDefault();
        submitCompletionForm();
      });
    }

    root.querySelectorAll('[data-fieldops-form]').forEach(function (form) {
      form.addEventListener('submit', function (event) {
        event.preventDefault();
        var type = form.getAttribute('data-fieldops-form');
        if (type === 'travelBudgetRequest') {
          var requestPayload = formPayload(form);
          var requestId = parseInt(requestPayload.request_id || 0, 10);
          var endpoint = requestId > 0 ? endpoints.travelBudgetMyRequestUpdate : endpoints.travelBudgetSubmit;
          if (!endpoint) { toast(requestId > 0 ? 'Edit request is unavailable.' : 'Submit request is unavailable.'); return; }
          postJson(endpoint, requestPayload).then(function () {
            toast(requestId > 0 ? 'Travel budget request updated.' : 'Travel budget request submitted.');
            closeDrawers();
            loadMyTravelBudgetRequests();
            if (root.querySelector('[data-fieldops-panel="travelbudget"].is-active')) {
              loadTravelBudgetDashboard();
            }
          }).catch(function (error) { toast(error.message || (requestId > 0 ? 'Update failed.' : 'Submit failed.')); });
          return;
        }
        if (type === 'travelPolicy') {
          var policyPayload = formPayload(form);
          policyPayload.status = policyPayload.status_active === '1' ? 'active' : 'inactive';
          delete policyPayload.status_active;
          postJson(endpoints.travelPolicyStore, policyPayload).then(function () {
            toast('Travel policy saved.');
            form.reset();
            loadTravelPoliciesIntoUi();
            loadTravelBudgetDashboard();
          }).catch(function (error) { toast(error.message || 'Save failed.'); });
          return;
        }
        if (type === 'travelAssignPolicy') {
          postJson(endpoints.travelPolicyAssign, formPayload(form)).then(function () {
            toast('Travel policy assigned.');
            closeDrawers();
            reload();
          }).catch(function (error) { toast(error.message || 'Assign failed.'); });
          return;
        }
        if (type === 'travelApprove') {
          var approvePayload = formPayload(form);
          approvePayload.decision = 'approved';
          postJson(endpoints.travelBudgetReview, approvePayload).then(function () {
            toast('Travel budget approved.');
            closeDrawers();
            loadTravelBudgetDashboard();
          }).catch(function (error) { toast(error.message || 'Approve failed.'); });
          return;
        }
        if (type === 'travelAllocate') {
          var allocPayload = formPayload(form);
          if (allocPayload.allocated_at) {
            allocPayload.allocated_at = String(allocPayload.allocated_at).replace('T', ' ') + ':00';
          }
          postJson(endpoints.travelBudgetAllocate, allocPayload).then(function () {
            toast('Budget marked as allocated.');
            closeDrawers();
            loadTravelBudgetDashboard();
          }).catch(function (error) { toast(error.message || 'Allocate failed.'); });
          return;
        }
        var url;
        if (type === 'assignment') { url = endpoints.saveAssignment; }
        else if (type === 'selfAssignment') { url = endpoints.saveSelfAssignment; }
        else if (type === 'workType') { url = endpoints.saveWorkType; }
        else { url = endpoints.profileStore; }
        var payload = formPayload(form);
        if (type === 'profile') {
          // Field Profiles UI: Checkbox "Field Work Enabled" toggles profile status active/inactive.
          payload.status = payload.field_work_enabled === '1' ? 'active' : 'inactive';
          delete payload.field_work_enabled;
        }
        if (type === 'assignment') {
          payload.assignment_start_date = payload.assignment_date || payload.assignment_start_date || localDateOnly();
          payload.assignment_end_date = payload.assignment_end_date || payload.assignment_start_date;
        }
        if (type === 'selfAssignment') {
          // Handle time fields
          if (payload.expected_start_time) {
            payload.expected_start_at = (payload.assignment_date || localDateOnly()) + ' ' + payload.expected_start_time + ':00';
          }
          if (payload.expected_end_time) {
            payload.expected_end_at = (payload.assignment_date || localDateOnly()) + ' ' + payload.expected_end_time + ':00';
          }
          delete payload.expected_start_time;
          delete payload.expected_end_time;
        }
        if (type === 'assignment' || type === 'selfAssignment') {
          if (!validateDestinationBeforeSubmit(form)) return;
        }
        var settingsSave = type === 'profile' || type === 'workType';
        if(settingsSave && form.dataset.saving==='1')return;
        var saveButton=form.querySelector('[type="submit"]');
        if(settingsSave){form.dataset.saving='1';if(saveButton)saveButton.disabled=true;}
        postJson(url, payload).then(function () {
          toast(type === 'assignment' ? 'Assignment saved.' : (type === 'selfAssignment' ? 'Field work created. It will appear in My Field Work.' : (type === 'workType' ? 'Work type saved.' : 'Field employee profile saved.')));
          closeDrawers();
          if (type === 'assignment' && String(root.getAttribute('data-fieldops-page-mode') || '') === 'newassignment') {
            form.dispatchEvent(new CustomEvent('foa:assignment-saved'));
            if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.navigate === 'function') {
              window.HRMS_ADMIN.navigate('field-operations-field-work');
              return;
            }
            window.location.hash = 'field-operations-field-work';
            window.location.reload();
            return;
          }
          reload();
        }).catch(function (error) {
          if(settingsSave){delete form.dataset.saving;if(saveButton)saveButton.disabled=false;}
          toast(error.message || 'Save failed.');
        });
      });
    });

    function monthlyClaimsFilters() {
      return {
        claim_month: (root.querySelector('[data-fo-claims-month]') || {}).value || new Date().toISOString().slice(0, 7),
        employee_user_id: (root.querySelector('[data-fo-claims-employee]') || {}).value || '',
        claim_status: (root.querySelector('[data-fo-claims-status]') || {}).value || ''
      };
    }

    function monthlyClaimsStatus(value) { return String(value || 'not included').replace(/_/g, ' '); }
    function claimRow(title, subtitle, facts, status, attrs) {
      return '<button type="button" class="fo-claim-row" ' + attrs + '><div class="fo-claim-row-head"><strong>' + escapeHtml(title) + '</strong><span class="fieldops-badge">' + escapeHtml(monthlyClaimsStatus(status)) + '</span></div><small>' + escapeHtml(subtitle) + '</small><div class="fo-claim-row-meta">' + facts + '</div></button>';
    }
    function renderMonthlyClaimsList() {
      var list = root.querySelector('[data-fo-claims-list]'); if (!list || !monthlyClaimsData) return;
      var rows = monthlyClaimsListTab === 'claims' ? (monthlyClaimsData.claims || []) : (monthlyClaimsData.trips || []);
      if (!rows.length) { list.innerHTML = '<div class="fieldops-empty">' + (monthlyClaimsListTab === 'claims' ? 'No monthly claims match these filters.' : 'No field trips were recorded for this month.') + '</div>'; return; }
      list.innerHTML = rows.map(function (row) {
        if (monthlyClaimsListTab === 'claims') {
          return claimRow(row.employee_name || 'Employee', (row.claim_month || '').slice(0, 7) + ' · ' + String(row.line_count || row.total_trips || 0) + ' trips', escapeHtml(formatKm(row.tracked_distance_meters)) + ' GPS · ' + escapeHtml(formatMoney(row.claim_total_amount, row.snapshot_currency || 'INR')), row.status, 'data-fo-claim-id="' + escapeHtml(row.id) + '"');
        }
        return claimRow(row.assignment_title || row.assignment_no || 'Field work', (row.employee_name || 'Employee') + ' · ' + (row.assignment_date || ''), escapeHtml(formatKm(row.gps_distance_meters)) + ' GPS · ' + escapeHtml(formatKm(row.eligible_distance_meters)) + ' eligible', row.distance_status || row.claim_inclusion_state, 'data-fo-trip-day-id="' + escapeHtml(row.assignment_day_id) + '"');
      }).join('');
    }
    function setMonthlyClaimsSummary(summary) {
      summary = summary || {}; var values = { trips: summary.total_trips || 0, tracked: formatKm(summary.tracked_distance_meters), eligible: formatKm(summary.eligible_distance_meters), review: formatKm(summary.pending_review_distance_meters), claims: formatMoney(summary.claim_total_amount, 'INR') };
      Object.keys(values).forEach(function (key) { var el = root.querySelector('[data-fo-claims-summary] [data-k="' + key + '"]'); if (el) el.textContent = values[key]; });
    }
    function clearMonthlyClaimsMap() {
      monthlyClaimsLayers.forEach(function (layer) { if (monthlyClaimsMap) monthlyClaimsMap.removeLayer(layer); }); monthlyClaimsLayers = [];
    }
    function initMonthlyClaimsMap() {
      var el = root.querySelector('[data-fo-claims-map]'); if (!el || !window.L) return null;
      if (!monthlyClaimsMap) { monthlyClaimsMap = L.map(el, { zoomControl:true, attributionControl:true }); L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom:19, attribution:'© OpenStreetMap contributors' }).addTo(monthlyClaimsMap); monthlyClaimsMap.setView([20.5937, 78.9629], 5); }
      window.setTimeout(function () { if (monthlyClaimsMap) monthlyClaimsMap.invalidateSize(); }, 0); return monthlyClaimsMap;
    }
    var claimsRouteRequest=0;
    function renderMonthlyTripMap(trip, preserveView) {
      var map = initMonthlyClaimsMap(); var state = root.querySelector('[data-fo-claims-route-state]'); var facts = root.querySelector('[data-fo-claims-map-facts]');
      if (!map || !trip) return Promise.resolve(false); var token=++claimsRouteRequest; var oldCenter=preserveView?map.getCenter():null,oldZoom=preserveView?map.getZoom():null; if(!preserveView)clearMonthlyClaimsMap();
      if (state) state.textContent = 'Loading route'; if (facts && !preserveView) facts.innerHTML = '<span>GPS points: —</span><span>Tracked distance: —</span><span>Destination: —</span>';
      return getJson(endpoints.routeSummary, { assignment_id: trip.assignment_id }).then(function (result) {
        if(!root.isConnected||token!==claimsRouteRequest||monthlyClaimsSelectedTrip!==trip)return false;clearMonthlyClaimsMap();
        var route = result.data || {}; var actual = (route.actual_route || {}).points || []; var destination = route.destination || {}; var valid = actual.filter(function (p) { return p && isFinite(Number(p.lat != null ? p.lat : p.latitude)) && isFinite(Number(p.lng != null ? p.lng : p.longitude)); });
        var coordinates = valid.map(function (p) { return [Number(p.lat != null ? p.lat : p.latitude), Number(p.lng != null ? p.lng : p.longitude)]; });
        if (coordinates.length >= 2) { var line = L.polyline(trackingRouteSegments(actual, normalizeRoutePoint), { color:window.getComputedStyle(root).getPropertyValue('--fo-blue').trim(), weight:4, opacity:.85 }); line.addTo(map); monthlyClaimsLayers.push(line); var bounds = line.getBounds(); if (destination.latitude != null && destination.longitude != null) { var marker = L.marker([Number(destination.latitude), Number(destination.longitude)]).addTo(map); monthlyClaimsLayers.push(marker); bounds.extend(marker.getLatLng()); } map.fitBounds(bounds, { padding:[26,26], maxZoom:15 }); if (state) state.textContent = 'GPS trace'; }
        else { if (state) state.textContent = 'Route unavailable'; if (destination.latitude != null && destination.longitude != null) { var destinationMarker = L.marker([Number(destination.latitude), Number(destination.longitude)]).addTo(map); monthlyClaimsLayers.push(destinationMarker); map.setView(destinationMarker.getLatLng(), 13); } }
        if (facts) facts.innerHTML = '<span>GPS points: ' + escapeHtml(String(coordinates.length)) + '</span><span>Tracked distance: ' + escapeHtml(formatKm((route.summary || {}).distance_meters)) + '</span><span>Destination: ' + escapeHtml(destination.name || destination.address || trip.site_name || 'Not set') + '</span>';
        trip._route = route; if(!preserveView)renderMonthlyClaimsDetail();if(oldCenter)map.setView(oldCenter,oldZoom);return true;
      }).catch(function () { if(token===claimsRouteRequest&&state)state.textContent=preserveView?'Refresh failed':'Route unavailable';return false; });
    }
    function monthlyFact(label, value) { return '<div class="fo-claims-fact"><span>' + escapeHtml(label) + '</span><strong>' + escapeHtml(value || '—') + '</strong></div>'; }
    function renderMonthlyClaimsDetail() {
      var body = root.querySelector('[data-fo-claims-detail-body]'); if (!body) return;
      var title = root.querySelector('[data-fo-claims-detail-title]'); var subtitle = root.querySelector('[data-fo-claims-detail-subtitle]');
      var trip = monthlyClaimsSelectedTrip; var claim = monthlyClaimsSelectedClaim;
      if (title) title.textContent = trip ? (trip.assignment_title || trip.assignment_no || 'Field trip') : (claim ? 'Monthly claim' : 'Travel detail');
      if (subtitle) subtitle.textContent = trip ? ((trip.employee_name || 'Employee') + ' · ' + (trip.assignment_date || '')) : (claim ? ((claim.employee || {}).display_name || 'Employee') + ' · ' + (claim.claim_month || '') : 'Select a trip or claim.');
      if (!trip && !claim) { body.innerHTML = '<div class="fieldops-empty">Select a trip to view distance evidence, proof, and claim context.</div>'; return; }
      if (monthlyClaimsDetailTab === 'overview' && trip) { body.innerHTML = '<div class="fo-claims-facts">' + monthlyFact('Employee', trip.employee_name) + monthlyFact('Field work', trip.assignment_no || trip.assignment_title) + monthlyFact('Site', trip.site_name || trip.destination_address) + monthlyFact('Travel date', trip.assignment_date) + monthlyFact('Trip status', trip.assignment_status) + monthlyFact('Claim inclusion', trip.claim_inclusion_state) + '</div>'; return; }
      if (monthlyClaimsDetailTab === 'route' && trip) { var canAdjust = config.access && (config.access.can_manage || config.access.has_managed_work) && trip.claim_id && trip.claim_line_id; var canOdometer = config.access && config.access.is_field_agent && trip.claim_id && trip.claim_line_id; var adjust = canAdjust ? '<div class="fo-claims-adjust"><label>Manager-approved metres<input type="number" min="0" step="0.01" value="' + escapeHtml(trip.manager_approved_distance_meters != null ? trip.manager_approved_distance_meters : (trip.employee_claimed_distance_meters || trip.eligible_distance_meters || 0)) + '" data-fo-claim-distance-value></label><button type="button" class="fieldops-btn" data-fo-claim-distance-save data-fo-claim-id="' + escapeHtml(trip.claim_id) + '" data-fo-claim-line-id="' + escapeHtml(trip.claim_line_id) + '">Save review</button></div>' : ''; var odometer = canOdometer ? '<button type="button" class="fieldops-btn" data-fo-claim-odometer data-fo-claim-id="' + escapeHtml(trip.claim_id) + '" data-fo-claim-line-id="' + escapeHtml(trip.claim_line_id) + '"><i data-lucide="gauge"></i>Record odometer evidence</button>' : ''; body.innerHTML = '<div class="fo-claims-detail-section"><h4>Distance evidence</h4><div class="fo-claims-facts">' + monthlyFact('Planned / estimated', formatKm(trip.planned_distance_meters)) + monthlyFact('GPS tracked', formatKm(trip.gps_distance_meters)) + monthlyFact('Odometer', formatKm(trip.odometer_distance_meters)) + monthlyFact('Employee claimed', formatKm(trip.employee_claimed_distance_meters || trip.eligible_distance_meters)) + monthlyFact('Manager approved', formatKm(trip.manager_approved_distance_meters)) + monthlyFact('Evidence status', monthlyClaimsStatus(trip.distance_status)) + '</div>' + adjust + odometer + '<p>Raw GPS and route data remain in Tracking. Approved values are claim-review fields and never replace tracking evidence.</p></div>'; if (window.lucide) window.lucide.createIcons(); return; }
      if (monthlyClaimsDetailTab === 'proof' && trip) { var proofs = ((trip._route || {}).proofs || []); body.innerHTML = proofs.length ? '<div class="fo-claims-detail-section"><h4>Authenticated field proof</h4><p>' + proofs.map(function (proof) { return escapeHtml((proof.proof_type || 'Field proof') + ' · ' + (proof.uploaded_at_server || proof.created_at || 'Recorded') + ' · proof #' + (proof.id || '')) }).join('<br>') + '</p></div>' : '<div class="fieldops-empty">No stored field proof is linked to this trip. A receipt cannot be fabricated; use only authenticated proof from the assigned tracking session.</div>'; return; }
      if (monthlyClaimsDetailTab === 'expenses') { var expenses = claim ? (claim.expenses || []) : []; var canReviewExpenses = config.access && (config.access.can_manage || config.access.has_managed_work); var expenseHtml = expenses.length ? expenses.map(function (expense) { var review = canReviewExpenses && ['submitted','needs_clarification'].indexOf(String(claim.status || '')) !== -1 ? '<button type="button" class="fieldops-btn" data-fo-claim-expense-review="' + escapeHtml(expense.id) + '" data-fo-claim-id="' + escapeHtml(claim.id) + '">Review</button>' : '<span class="fieldops-badge">' + escapeHtml(monthlyClaimsStatus(expense.status)) + '</span>'; return '<div class="fo-claims-adjust"><div><strong>' + escapeHtml(expense.category) + '</strong><small>' + escapeHtml(expense.expense_date || '') + ' · ' + escapeHtml(formatMoney(expense.amount, expense.currency || 'INR')) + '</small></div>' + review + '</div>'; }).join('') : '<div class="fieldops-empty">No supported expenses have been added to this claim.</div>'; body.innerHTML = '<div class="fo-claims-detail-section"><h4>Expenses</h4>' + expenseHtml + (claim ? '<button type="button" class="fieldops-btn" data-fo-claim-add-expense="' + escapeHtml(claim.id) + '"><i data-lucide="plus"></i>Add expense</button>' : '<p>Select a monthly claim to record an expense against a verified trip.</p>') + '</div>'; if (window.lucide) window.lucide.createIcons(); return; }
      if (monthlyClaimsDetailTab === 'claim' && claim) { var lines = claim.lines || []; var settlement = claim.settlement || {}; var advance = settlement.advance_received != null ? settlement.advance_received : claim.advance_received_amount; var net = settlement.net_settlement != null ? settlement.net_settlement : claim.net_settlement_amount; var reviewControls = (config.access && (config.access.can_manage || config.access.has_managed_work)) && ['submitted','manager_review','needs_clarification'].indexOf(String(claim.status || '')) !== -1 ? '<div class="fieldops-actions"><button type="button" class="fieldops-btn primary" data-fo-claim-review="approved" data-fo-claim-review-id="' + escapeHtml(claim.id) + '">Approve claim</button><button type="button" class="fieldops-btn" data-fo-claim-review="needs_clarification" data-fo-claim-review-id="' + escapeHtml(claim.id) + '">Clarify</button><button type="button" class="fieldops-btn" data-fo-claim-review="rejected" data-fo-claim-review-id="' + escapeHtml(claim.id) + '">Reject</button><button type="button" class="fieldops-btn" data-fo-claim-review="sent_to_finance" data-fo-claim-review-id="' + escapeHtml(claim.id) + '">Send to Finance</button></div>' : ''; body.innerHTML = '<div class="fo-claims-detail-section"><h4>Monthly claim</h4><div class="fo-claims-facts">' + monthlyFact('Status', monthlyClaimsStatus(claim.status)) + monthlyFact('Trips', String(claim.total_trips || lines.length)) + monthlyFact('GPS tracked', formatKm(claim.tracked_distance_meters)) + monthlyFact('Eligible distance', formatKm(claim.eligible_distance_meters)) + monthlyFact('Mileage', formatMoney(claim.mileage_amount, claim.snapshot_currency || 'INR')) + monthlyFact('Actual expenses', formatMoney(claim.other_expense_amount, claim.snapshot_currency || 'INR')) + monthlyFact('Advance received', formatMoney(advance, claim.snapshot_currency || 'INR')) + monthlyFact('Settlement basis', formatMoney(net, claim.snapshot_currency || 'INR')) + monthlyFact('Approved total', formatMoney(claim.approved_total_amount, claim.snapshot_currency || 'INR')) + '</div><p>' + escapeHtml(claim.manager_note || 'Finance handoff records settlement basis only; this workspace does not create payments or ledger entries.') + '</p>' + reviewControls + '</div>'; return; }
      body.innerHTML = '<div class="fieldops-empty">Select a trip for this detail tab.</div>';
    }
    function openMonthlyClaim(claimId) { getJson(endpoints.monthlyClaimDetail, { claim_id: claimId }).then(function (result) { monthlyClaimsSelectedClaim = result.data ? result.data.claim : null; monthlyClaimsSelectedTrip = null; renderMonthlyClaimsDetail(); }).catch(function (error) { toast(error.message || 'Unable to load monthly claim.'); }); }
    function selectMonthlyTrip(dayId) { var trips = (monthlyClaimsData || {}).trips || []; monthlyClaimsSelectedTrip = trips.filter(function (trip) { return String(trip.assignment_day_id) === String(dayId); })[0] || null; monthlyClaimsSelectedClaim = null; renderMonthlyClaimsList(); renderMonthlyTripMap(monthlyClaimsSelectedTrip); renderMonthlyClaimsDetail(); }
    function loadMonthlyClaimsWorkspace() {
      if (!endpoints.monthlyClaimWorkspace || !root.querySelector('[data-fo-claims-workspace]')) return;
      getJson(endpoints.monthlyClaimWorkspace, monthlyClaimsFilters()).then(function (result) { monthlyClaimsData = result.data || {}; setMonthlyClaimsSummary(monthlyClaimsData.summary); renderMonthlyClaimsList(); if (!monthlyClaimsSelectedTrip && (monthlyClaimsData.trips || []).length) selectMonthlyTrip(monthlyClaimsData.trips[0].assignment_day_id); }).catch(function (error) { toast(error.message || 'Unable to load monthly travel claims.'); });
    }
    function submitMonthlyClaim() { var filters = monthlyClaimsFilters(); if (!window.confirm('Submit this monthly claim using the eligible GPS-backed trips?')) return; postJson(endpoints.monthlyClaimSubmit, { claim_month: filters.claim_month }).then(function (result) { toast('Monthly travel claim submitted.'); monthlyClaimsSelectedClaim = (result.data || {}).claim || null; monthlyClaimsSelectedTrip = null; monthlyClaimsDetailTab = 'claim'; loadMonthlyClaimsWorkspace(); renderMonthlyClaimsDetail(); }).catch(function (error) { toast(error.message || 'Unable to submit monthly claim.'); }); }
    function reviewMonthlyClaim(claimId, decision) { var note = window.prompt(decision === 'approved' ? 'Approval note (optional):' : 'Review note:', '') || ''; postJson(endpoints.monthlyClaimReview, { claim_id: claimId, decision: decision, manager_note: note }).then(function (result) { monthlyClaimsSelectedClaim = (result.data || {}).claim || monthlyClaimsSelectedClaim; toast('Monthly claim updated.'); loadMonthlyClaimsWorkspace(); renderMonthlyClaimsDetail(); }).catch(function (error) { toast(error.message || 'Unable to update monthly claim.'); }); }
    function saveMonthlyClaimDistance(button) { var input = root.querySelector('[data-fo-claim-distance-value]'); var metres = input ? input.value : ''; if (metres === '') return; var reason = window.prompt('Reason for this approved-distance decision:', '') || ''; var lineId = button.getAttribute('data-fo-claim-line-id'); var changes = {}; changes[lineId] = { approved_distance_meters: metres, reason: reason }; postJson(endpoints.monthlyClaimReview, { claim_id: button.getAttribute('data-fo-claim-id'), decision: 'manager_review', manager_note: reason, line_adjustments: changes }).then(function (result) { monthlyClaimsSelectedClaim = (result.data || {}).claim || monthlyClaimsSelectedClaim; toast('Approved distance saved without changing raw tracking evidence.'); openMonthlyClaim(button.getAttribute('data-fo-claim-id')); loadMonthlyClaimsWorkspace(); }).catch(function (error) { toast(error.message || 'Unable to save approved distance.'); }); }
    function saveMonthlyClaimOdometer(button) { var start = window.prompt('Start odometer reading (km):', ''); if (start === null) return; var end = window.prompt('End odometer reading (km):', ''); if (end === null) return; var startProof = window.prompt('Start-photo proof ID (optional; see Proof tab):', '') || ''; var endProof = window.prompt('End-photo proof ID (optional; see Proof tab):', '') || ''; postJson(endpoints.monthlyClaimOdometerStore, { claim_id: button.getAttribute('data-fo-claim-id'), claim_line_id: button.getAttribute('data-fo-claim-line-id'), odometer_start: start, odometer_end: end, odometer_start_proof_id: startProof, odometer_end_proof_id: endProof }).then(function () { toast('Odometer evidence saved for manager review.'); openMonthlyClaim(button.getAttribute('data-fo-claim-id')); loadMonthlyClaimsWorkspace(); }).catch(function (error) { toast(error.message || 'Unable to save odometer evidence.'); }); }
    function reviewMonthlyClaimExpense(button) { var amount = window.prompt('Approved expense amount:', ''); if (amount === null) return; var reason = window.prompt('Reason is required if changing the submitted amount:', '') || ''; var changes = {}; changes[button.getAttribute('data-fo-claim-expense-review')] = { approved_amount: amount, reason: reason }; postJson(endpoints.monthlyClaimReview, { claim_id: button.getAttribute('data-fo-claim-id'), decision: 'manager_review', manager_note: reason, expense_adjustments: changes }).then(function () { toast('Expense review saved.'); openMonthlyClaim(button.getAttribute('data-fo-claim-id')); loadMonthlyClaimsWorkspace(); }).catch(function (error) { toast(error.message || 'Unable to review expense.'); }); }
    function addMonthlyClaimExpense(claimId) { var category = window.prompt('Expense category:', ''); if (!category) return; var amount = window.prompt('Amount:', ''); if (!amount) return; postJson(endpoints.monthlyClaimExpenseStore, { claim_id: claimId, category: category, amount: amount, expense_date: (monthlyClaimsSelectedClaim || {}).claim_month || localDateOnly() }).then(function () { toast('Expense added to the monthly claim.'); openMonthlyClaim(claimId); loadMonthlyClaimsWorkspace(); }).catch(function (error) { toast(error.message || 'Unable to add expense.'); }); }

    root.addEventListener('click', function (event) {
      var listTab = event.target.closest('[data-fo-claims-list-tab]'); if (listTab) { monthlyClaimsListTab = listTab.getAttribute('data-fo-claims-list-tab'); root.querySelectorAll('[data-fo-claims-list-tab]').forEach(function (button) { button.classList.toggle('is-active', button === listTab); }); renderMonthlyClaimsList(); return; }
      var detailTab = event.target.closest('[data-fo-claims-detail-tab]'); if (detailTab) { monthlyClaimsDetailTab = detailTab.getAttribute('data-fo-claims-detail-tab'); root.querySelectorAll('[data-fo-claims-detail-tab]').forEach(function (button) { button.classList.toggle('is-active', button === detailTab); }); renderMonthlyClaimsDetail(); return; }
      var tripButton = event.target.closest('[data-fo-trip-day-id]'); if (tripButton) { selectMonthlyTrip(tripButton.getAttribute('data-fo-trip-day-id')); return; }
      var claimButton = event.target.closest('[data-fo-claim-id]'); if (claimButton) { openMonthlyClaim(claimButton.getAttribute('data-fo-claim-id')); return; }
      var claimsMapRefresh=event.target.closest('[data-fo-claims-map-refresh]');if(claimsMapRefresh){if(claimsMapRefresh.disabled)return;if(!monthlyClaimsSelectedTrip){toast('Select a trip first.');return;}claimsMapRefresh.disabled=true;claimsMapRefresh.textContent='Refreshing…';renderMonthlyTripMap(monthlyClaimsSelectedTrip,true).finally(function(){if(claimsMapRefresh.isConnected){claimsMapRefresh.disabled=false;claimsMapRefresh.textContent='Refresh map'}});return;}
      if (event.target.closest('[data-fo-claims-refresh]')) { loadMonthlyClaimsWorkspace(); return; }
      if (event.target.closest('[data-fo-claims-submit]')) { submitMonthlyClaim(); return; }
      var reviewButton = event.target.closest('[data-fo-claim-review-id]'); if (reviewButton) { reviewMonthlyClaim(reviewButton.getAttribute('data-fo-claim-review-id'), reviewButton.getAttribute('data-fo-claim-review')); return; }
      var distanceButton = event.target.closest('[data-fo-claim-distance-save]'); if (distanceButton) { saveMonthlyClaimDistance(distanceButton); return; }
      var odometerButton = event.target.closest('[data-fo-claim-odometer]'); if (odometerButton) { saveMonthlyClaimOdometer(odometerButton); return; }
      var expenseReviewButton = event.target.closest('[data-fo-claim-expense-review]'); if (expenseReviewButton) { reviewMonthlyClaimExpense(expenseReviewButton); return; }
      var expenseButton = event.target.closest('[data-fo-claim-add-expense]'); if (expenseButton) { addMonthlyClaimExpense(expenseButton.getAttribute('data-fo-claim-add-expense')); }
    });
    ['[data-fo-claims-month]', '[data-fo-claims-employee]', '[data-fo-claims-status]'].forEach(function (selector) { var control = root.querySelector(selector); if (control) control.addEventListener('change', loadMonthlyClaimsWorkspace); });

    var travelPeriod = root.querySelector('[data-fieldops-travel-period]');
    if (travelPeriod) {
      travelPeriod.addEventListener('change', function () {
        root.querySelectorAll('[data-fieldops-travel-custom]').forEach(function (el) {
          el.hidden = travelPeriod.value !== 'custom';
        });
        loadTravelBudgetDashboard();
      });
    }
    ['[data-fieldops-travel-employee]', '[data-fieldops-travel-status]', '[data-fieldops-travel-start]', '[data-fieldops-travel-end]'].forEach(function (sel) {
      var el = root.querySelector(sel);
      if (el) el.addEventListener('change', function () { loadTravelBudgetDashboard(); });
    });
    var travelMethod = root.querySelector('[data-travel-method]');
    if (travelMethod) {
      travelMethod.addEventListener('change', syncTravelPolicyMethodFields);
    }


    var filterForm = root.querySelector('[data-fieldops-filter-form]');
    if (filterForm) {
      filterForm.addEventListener('submit', function (event) { event.preventDefault(); });
    }

    var fieldWorkFilterForm = root.querySelector('[data-fo-work-filter-form]');
    if (fieldWorkFilterForm) {
      var workSearchInput = fieldWorkFilterForm.querySelector('[data-fo-work-filter="q"]');
      if (workSearchInput) {
        var desktopSearchPlaceholder = workSearchInput.placeholder;
        var syncWorkSearchPlaceholder = function () {
          workSearchInput.placeholder = document.documentElement.classList.contains('hrms-phone-view') ? 'Search assignments...' : desktopSearchPlaceholder;
        };
        syncWorkSearchPlaceholder();
        var workPhoneObserver = new MutationObserver(function () {
          if (!root.isConnected) { workPhoneObserver.disconnect(); return; }
          syncWorkSearchPlaceholder();
        });
        workPhoneObserver.observe(document.documentElement, {attributes:true, attributeFilter:['class']});
        if (root.parentNode) workPhoneObserver.observe(root.parentNode, {childList:true});
      }
      var phoneFilterButton = fieldWorkFilterForm.querySelector('[data-fwr-phone-filters]');
      if (phoneFilterButton) phoneFilterButton.addEventListener('click', function () {
        var open = phoneFilterButton.getAttribute('aria-expanded') !== 'true';
        phoneFilterButton.setAttribute('aria-expanded', String(open));
        fieldWorkFilterForm.classList.toggle('fwr-phone-filters-open', open);
      });
      fieldWorkFilterForm.addEventListener('submit', function (event) { event.preventDefault(); });
      fieldWorkFilterForm.querySelectorAll('[data-fo-work-filter]').forEach(function (input) {
        input.addEventListener(input.type === 'search' ? 'input' : 'change', function () {
          fieldWorkRegisterPage = 1;
          filterFieldWorkList();
        });
      });
    }
    root.querySelectorAll('[data-fwr-status-shortcut]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var statusSelect = root.querySelector('[data-fo-work-filter="status"]');
        if (!statusSelect) return;
        statusSelect.value = btn.getAttribute('data-fwr-status-shortcut') || '';
        fieldWorkRegisterPage = 1;
        filterFieldWorkList();
      });
    });

    var search = root.querySelector('[data-fieldops-filter="q"]');
    if (search) {
      search.addEventListener('input', function () {
        var q = String(search.value || '').toLowerCase();
        root.querySelectorAll('[data-assignment-row]').forEach(function (row) {
          row.classList.toggle('fieldops-row-hidden', row.textContent.toLowerCase().indexOf(q) === -1);
        });
      });
    }

    var overviewSearch = root.querySelector('[data-fo-overview-search]');
    if (overviewSearch) overviewSearch.addEventListener('input', function () { overviewQuery=String(overviewSearch.value||'').toLowerCase().trim(); overviewApplyFilters(); });

    var overviewLocateQuery = root.querySelector('[data-fo-overview-locate-query]');
    if (overviewLocateQuery) {
      overviewLocateQuery.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') {
          event.preventDefault();
          searchOverviewLocations();
        }
      });
      overviewLocateQuery.addEventListener('input', function () {
        window.clearTimeout(overviewLocateTimer);
        syncOverviewLocateClearButton();
        var value = String(overviewLocateQuery.value || '').trim();
        if (value.length < 3) {
          var panel = root.querySelector('[data-fo-overview-locate-results]');
          if (panel) { panel.hidden = true; panel.innerHTML = ''; }
          return;
        }
        overviewLocateTimer = window.setTimeout(function () { searchOverviewLocations(); }, 420);
      });
    }
    setOverviewRosterVisible(true);

    var overviewDate = root.querySelector('[data-fieldops-overview-date]');
    if (overviewDate) {
      overviewDate.addEventListener('change', function () {
        if (!overviewDate.value) return;
        var target = new URL(window.location.href);
        target.searchParams.set('date', overviewDate.value);
        window.location.assign(target.toString());
      });
    }

    var liveEmployeeFilter = root.querySelector('[data-fo-live-employee-filter]');
    if (liveEmployeeFilter) {
      liveEmployeeFilter.addEventListener('change', function () {
        renderLiveSessions(liveSessions);
      });
    }

    root.querySelectorAll('[data-fieldops-form="selfAssignment"] [name="work_type_id"]').forEach(function (selectEl) {
      selectEl.addEventListener('change', function () {
        syncSelfAssignmentWorkTypeDefaults(selectEl.closest('form'));
      });
    });

    var monthlyClaimsMonth = root.querySelector('[data-fo-claims-month]');
    if (monthlyClaimsMonth && !monthlyClaimsMonth.value) {
      monthlyClaimsMonth.value = new Date().toISOString().slice(0, 7);
    }
    var monthlyClaimsSubmitButton = root.querySelector('[data-fo-claims-submit]');
    if (monthlyClaimsSubmitButton && !(config.access && config.access.is_field_agent)) {
      monthlyClaimsSubmitButton.hidden = true;
    }

    // Initialize the existing Leaflet destination picker when the map-first composer is shown.
    root.addEventListener('foa:destination-visible', function () {
      var formEl = root.querySelector('[data-fieldops-panel="newassignment"] form[data-fieldops-form="assignment"]');
      if (formEl) initDestinationPickerMap(formEl);
    });

    if (root.querySelector('[data-fo-mobile-map-expand]')) {
      syncOverviewMobilePlaceholder();
      root.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && root.classList.contains('fo-mobile-map-full')) setOverviewMobileExpanded(false);
      });
      // The observer is disconnected when the SPA removes this page.
      var phoneObserver = new MutationObserver(function () {
        if (!root.isConnected) { phoneObserver.disconnect(); return; }
        syncOverviewMobilePlaceholder();
        if (!document.documentElement.classList.contains('hrms-phone-view')) {
          setOverviewMobileExpanded(false);
          overviewMobilePreserveMapView = false;
        }
      });
      phoneObserver.observe(document.documentElement, {attributes:true, attributeFilter:['class']});
      var pageParent = root.parentNode;
      if (pageParent) phoneObserver.observe(pageParent, {childList:true});
    }
    var resumeDetailPending = null;
    function resumeFieldWorkspace() {
      if (!root.isConnected) return;
      if (root.querySelector('[data-fieldops-panel="overview"].active')) {
        loadOverviewFieldTeam();
        loadOverviewTravelSummary();
        if (overviewMap) try { overviewMap.invalidateSize(); } catch (e) {}
      }
      if (!root.querySelector('[data-fieldops-panel="workdetail"].active') || !selectedFieldWorkId) return;
      if (selectedFieldWorkTab === 'location') refreshAssignmentSessions();
      // Do not replace an open proof viewer or an in-progress review form.
      if (root.querySelector('.foaw-proof-modal') || selectedFieldWorkTab === 'review' || resumeDetailPending || workRoutePending || !endpoints.assignmentDetail) return;
      var id = selectedFieldWorkId, tab = selectedFieldWorkTab;
      resumeDetailPending = Promise.all([
        getJson(endpoints.assignmentDetail, {assignment_id:id}),
        endpoints.routeSummary ? getJson(endpoints.routeSummary, {assignment_id:id}).catch(function () { return null; }) : Promise.resolve(null)
      ]).then(function (results) {
        if (!root.isConnected || selectedFieldWorkId !== id || selectedFieldWorkTab !== tab || root.querySelector('.foaw-proof-modal')) return;
        var assignment = results[0].data && results[0].data.assignment;
        if (!assignment) return;
        selectedFieldWork = assignment;
        if (results[1]) selectedFieldWorkRoute = results[1].data || {};
        renderFieldWorkDetail();
      }).catch(function (error) { console.warn('[HRMS field resume]', error); }).finally(function () { resumeDetailPending = null; });
      return resumeDetailPending;
    }
    var overviewGpsTimer=window.setInterval(function(){
      if(!root.isConnected){window.clearInterval(overviewGpsTimer);return;}
      if(document.hidden || overviewDemoMode || !root.querySelector('[data-fieldops-panel="overview"].active'))return;
      loadOverviewFieldTeam();
    },30000);
    if (window.EFactorWebViewLifecycle) window.EFactorWebViewLifecycle.register(root, {resume:resumeFieldWorkspace,dispose:function(){window.clearInterval(overviewGpsTimer);stopAssignmentSessions();if(activeClient&&activeClient.dispose)activeClient.dispose();}});
    var bootTab = config.defaultTab || root.getAttribute('data-fieldops-page-mode') || 'mywork';
    setTab(bootTab);

    // Employee travel budget requests are loaded once for the compact My Field Work view.
    if (endpoints.travelBudgetMyRequests && root.querySelector('[data-fieldops-my-travel-budget]')) {
      window.setTimeout(function () { loadMyTravelBudgetRequests(); }, 120);
    }

    // Recover active Field Operations work session after page refresh.
    if (endpoints.activeWork) {
      window.setTimeout(function () { recoverActiveWork(); }, 200);
    }

    // Field team is loaded via setTab hook below — no extra listener needed.
  }

  ready(function () {
    document.querySelectorAll('[data-field-ops-page]').forEach(start);
  });
})(window, document);
    </script>
</section>
<link rel="stylesheet" href="<?= htmlspecialchars(base_url('HRMS_Assets/css/field-operations-v2.css?v=' . ((defined('FCPATH') ? (int) @filemtime(FCPATH . 'HRMS_Assets/css/field-operations-v2.css') : 0) ?: 20261214)), ENT_QUOTES, 'UTF-8'); ?>">
<link rel="stylesheet" href="<?= htmlspecialchars(base_url('HRMS_Assets/css/field-operations-settings-v2.css?v=' . ((defined('FCPATH') ? (int) @filemtime(FCPATH . 'HRMS_Assets/css/field-operations-settings-v2.css') : 0) ?: 20261214)), ENT_QUOTES, 'UTF-8'); ?>">
