<?php

/**
 * Build 13 - Advanced SLA & Escalation Management.
 *
 * Rendered inside the existing Customer Support shell
 * (app/Views/CustomerSupport/index.php). No new UI framework is introduced.
 *
 * PHP 7.4.33 compatible.
 */

$tab = isset($slaTab) ? (string) $slaTab : 'overview';
$ready = !empty($slaReady);

$policies = isset($slaPolicies) && is_array($slaPolicies) ? $slaPolicies : array();
$scopeLabels = isset($slaPolicyScopeLabels) && is_array($slaPolicyScopeLabels)
    ? $slaPolicyScopeLabels
    : array();
$calendars = isset($slaCalendars) && is_array($slaCalendars) ? $slaCalendars : array();
$calendarDetails = isset($slaCalendarDetails) && is_array($slaCalendarDetails)
    ? $slaCalendarDetails
    : array();
$pauseRules = isset($slaPauseRules) && is_array($slaPauseRules) ? $slaPauseRules : array();
$escalationRules = isset($slaEscalationRules) && is_array($slaEscalationRules)
    ? $slaEscalationRules
    : array();
$overview = isset($slaOverview) && is_array($slaOverview) ? $slaOverview : array();
$reports = isset($slaReports) && is_array($slaReports) ? $slaReports : array();

$metrics = isset($slaMetrics) && is_array($slaMetrics) ? $slaMetrics : array();
$scopeTypes = isset($slaScopeTypes) && is_array($slaScopeTypes) ? $slaScopeTypes : array();
$states = isset($slaStates) && is_array($slaStates) ? $slaStates : array();
$triggerStates = isset($slaTriggerStates) && is_array($slaTriggerStates)
    ? $slaTriggerStates
    : array();
$actionTypes = isset($slaActionTypes) && is_array($slaActionTypes) ? $slaActionTypes : array();
$ticketStatuses = isset($slaTicketStatuses) && is_array($slaTicketStatuses)
    ? $slaTicketStatuses
    : array();
$timeZones = isset($slaTimeZones) && is_array($slaTimeZones) ? $slaTimeZones : array();
$products = isset($slaProducts) && is_array($slaProducts) ? $slaProducts : array();
$teams = isset($slaTeams) && is_array($slaTeams) ? $slaTeams : array();
$customers = isset($slaCustomers) && is_array($slaCustomers) ? $slaCustomers : array();
$companies = isset($slaCompanies) && is_array($slaCompanies) ? $slaCompanies : array();

$canManage = !empty($slaCanManage);
$canManageEscalation = !empty($slaCanManageEscalation);
$canReport = !empty($slaCanReport);
$csSlaJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
if ($csSlaJson !== '') {
    $csSlaAuth = isset($authorization) && is_array($authorization) ? $authorization : array();
    $csSlaPerms = isset($csSlaAuth['permissions']) && is_array($csSlaAuth['permissions']) ? $csSlaAuth['permissions'] : array();
    $csSlaAll = !empty($csSlaAuth['compatibility_mode']) || !empty($csSlaPerms['__all__']);
    $canManage = $csSlaAll || !empty($csSlaPerms['sla.manage']);
    $canManageEscalation = $csSlaAll || !empty($csSlaPerms['sla.escalation_manage']);
    $canReport = $csSlaAll || !empty($csSlaPerms['sla.report']);
    $csSlaQuery = parse_url($csSlaJson, PHP_URL_QUERY);
    $csSlaParams = array();
    if (is_string($csSlaQuery)) {
        parse_str($csSlaQuery, $csSlaParams);
    }
    if (isset($csSlaParams['tab']) && in_array($csSlaParams['tab'], array('overview', 'policies', 'business-hours', 'holidays', 'pause-rules', 'escalations', 'reports'), true)) {
        $tab = $csSlaParams['tab'];
    }
}

$success = isset($customer_support_success)
    ? $customer_support_success
    : session()->getFlashdata('customer_support_success');
$error = isset($customer_support_error)
    ? $customer_support_error
    : session()->getFlashdata('customer_support_error');

$dayNames = array(
    0 => 'Sunday',
    1 => 'Monday',
    2 => 'Tuesday',
    3 => 'Wednesday',
    4 => 'Thursday',
    5 => 'Friday',
    6 => 'Saturday'
);

$tabs = array(
    'overview' => 'Overview',
    'policies' => 'Policies',
    'business-hours' => 'Business Hours',
    'holidays' => 'Holidays & Closures',
    'pause-rules' => 'Pause Rules',
    'escalations' => 'Escalations',
    'reports' => 'Reports'
);

$formatMinutes = function ($minutes) {
    if ($minutes === null || $minutes === '') {
        return '-';
    }

    $minutes = (int) $minutes;

    if ($minutes === 0) {
        return 'Not set';
    }

    $negative = $minutes < 0;
    $minutes = abs($minutes);

    if ($minutes < 60) {
        $text = $minutes . 'm';
    } else {
        $hours = (int) floor($minutes / 60);
        $rest = $minutes % 60;

        if ($hours < 24) {
            $text = $hours . 'h' . ($rest > 0 ? ' ' . $rest . 'm' : '');
        } else {
            $days = (int) floor($hours / 24);
            $restHours = $hours % 24;
            $text = $days . 'd' . ($restHours > 0 ? ' ' . $restHours . 'h' : '');
        }
    }

    return $negative ? '-' . $text : $text;
};

$stateClass = function ($state) {
    switch ((string) $state) {
        case 'ON_TRACK':
            return 'ok';
        case 'AT_RISK':
            return 'warn';
        case 'BREACHED':
            return 'bad';
        case 'PAUSED':
            return 'muted';
        case 'COMPLETED':
            return 'done';
        default:
            return 'muted';
    }
};

$targetOf = function ($policy, $metric) {
    return isset($policy['targets'][$metric]['target_minutes'])
        ? (int) $policy['targets'][$metric]['target_minutes']
        : 0;
};

$calendarName = function ($calendarId) use ($calendars) {
    $calendarId = (int) $calendarId;

    if ($calendarId <= 0) {
        return '24x7';
    }

    foreach ($calendars as $calendar) {
        if ((int) $calendar['id'] === $calendarId) {
            return (string) $calendar['name'];
        }
    }

    return '#' . $calendarId;
};

$policyName = function ($policyId) use ($policies) {
    $policyId = (int) $policyId;

    if ($policyId <= 0) {
        return 'All policies';
    }

    foreach ($policies as $policy) {
        if ((int) $policy['id'] === $policyId) {
            return (string) $policy['name'];
        }
    }

    return '#' . $policyId;
};

$reportQuery = isset($reports['filters']) && is_array($reports['filters'])
    ? $reports['filters']
    : array();
?>
<style>
.cs-sla-wrap{max-width:1220px}
.cs-sla-head{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;margin-bottom:14px;flex-wrap:wrap}
.cs-sla-title{margin:0;font-size:1.45rem;color:var(--cs-text)}
.cs-sla-sub{color:var(--cs-text-muted);font-size:.92rem;margin-top:4px;max-width:720px;line-height:1.5}
.cs-sla-tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}
.cs-sla-tab{display:inline-block;padding:8px 12px;border-radius:999px;background:#dfe5ee;color:#334155;text-decoration:none;font-size:.86rem;font-weight:600}
.cs-sla-tab.active{background:var(--cs-brand);color:#fff}
.cs-sla-card{background:var(--cs-surface);border:1px solid #dfe5ee;border-radius:16px;padding:16px;margin-bottom:14px}
.cs-sla-card h2{margin:0 0 12px;font-size:1.05rem;color:var(--cs-text)}
.cs-sla-grid{display:grid;grid-template-columns:1.35fr .85fr;gap:14px}
@media (max-width:1040px){.cs-sla-grid{grid-template-columns:1fr}}
.cs-sla-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px}
.cs-sla-kpi{border:1px solid #dfe5ee;border-radius:14px;padding:12px 14px;background:#f8fafc}
.cs-sla-kpi span{display:block;font-size:.76rem;text-transform:uppercase;letter-spacing:.05em;color:var(--cs-text-muted)}
.cs-sla-kpi strong{display:block;font-size:1.5rem;color:var(--cs-text);margin-top:4px}
.cs-sla-table{width:100%;border-collapse:collapse;font-size:.88rem}
.cs-sla-table-wrap{overflow-x:auto;max-width:100%}
.cs-sla-table th,.cs-sla-table td{padding:10px 8px;border-bottom:1px solid #dfe5ee;text-align:left;vertical-align:top}
.cs-sla-table th{color:var(--cs-text-muted);font-size:.76rem;text-transform:uppercase;letter-spacing:.04em}
.cs-sla-field{margin-bottom:10px}
.cs-sla-field label{display:block;font-size:.82rem;color:var(--cs-text-muted);margin-bottom:4px}
.cs-sla-field input,.cs-sla-field select,.cs-sla-field textarea{width:100%;padding:9px 10px;border:1px solid #cbd5e1;border-radius:12px;font:inherit}
.cs-sla-field select[multiple]{min-height:96px}
.cs-sla-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px}
.cs-sla-btn{display:inline-block;border:0;border-radius:12px;padding:9px 12px;background:var(--cs-brand);color:#fff;font-weight:600;cursor:pointer;text-decoration:none;font:inherit;font-weight:600}
.cs-sla-btn.secondary{background:#dfe5ee;color:var(--cs-text)}
.cs-sla-btn.danger{background:#dc2626;color:#fff}
.cs-sla-alert{padding:10px 12px;border-radius:12px;margin-bottom:12px;font-size:.9rem}
.cs-sla-alert.ok{background:#ecfdf5;color:#065f46}
.cs-sla-alert.err{background:#fef2f2;color:#991b1b}
.cs-sla-alert.info{background:var(--cs-brand-soft);color:var(--cs-brand-deep)}
.cs-sla-help{font-size:.82rem;color:var(--cs-text-muted);line-height:1.55}
.cs-sla-chip{display:inline-block;padding:2px 8px;border-radius:999px;background:#dfe5ee;font-size:.74rem;color:#334155}
.cs-sla-chip.ok{background:#dcfce7;color:#166534}
.cs-sla-chip.warn{background:#fef3c7;color:#92400e}
.cs-sla-chip.bad{background:#fee2e2;color:#991b1b}
.cs-sla-chip.done{background:var(--cs-brand-soft-2);color:var(--cs-brand-deep)}
.cs-sla-chip.muted{background:#dfe5ee;color:#475569}
.cs-sla-day{display:grid;grid-template-columns:110px 90px repeat(4,1fr);gap:8px;align-items:center;margin-bottom:8px}
.cs-sla-day span{font-size:.85rem;color:#334155}
.cs-sla-day input[type=time]{padding:7px 8px;border:1px solid #cbd5e1;border-radius:10px;font:inherit}
@media (max-width:860px){.cs-sla-day{grid-template-columns:1fr 1fr}}
.cs-sla-inline{display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end}
.cs-sla-filters{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;align-items:end}
</style>

<div class="cs-sla-wrap">

    <div class="cs-sla-head">
        <div>
            <h1 class="cs-sla-title">SLA Management</h1>
            <div class="cs-sla-sub">
                Advanced SLA policies, business calendars, pause rules, escalations and
                compliance reporting for the central support workspace. SLA state is
                tracked separately from the ticket lifecycle status.
            </div>
        </div>
        <?php if ($canManage && $ready): ?>
            <form method="post" action="<?= site_url('customer-support/sla/worker/run') ?>">
                <?= csrf_field() ?>
                <button class="cs-sla-btn secondary" type="submit">Run SLA Worker</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if ($success): ?>
        <div class="cs-sla-alert ok"><?= esc($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="cs-sla-alert err"><?= esc($error) ?></div>
    <?php endif; ?>

    <?php if (!$ready): ?>
        <div class="cs-sla-alert info">
            Advanced SLA tables are not installed yet. Run
            <code>app/Database/Migrations/build_13_advanced_sla.sql</code>
            against the <code>customer_support</code> database. Existing SLA behaviour
            continues to work until then.
        </div>
    <?php endif; ?>

    <div class="cs-sla-tabs">
        <?php foreach ($tabs as $key => $label): ?>
            <?php if ($key === 'reports' && !$canReport) { continue; } ?>
            <a
                class="cs-sla-tab <?= $tab === $key ? 'active' : '' ?>"
                href="<?= site_url('customer-support/sla?tab=' . $key) ?>"
            ><?= esc($label) ?></a>
        <?php endforeach; ?>
    </div>

    <?php if ($tab === 'overview'): ?>

        <div class="cs-sla-card">
            <h2>Current SLA Position</h2>
            <?php
            $compliance = isset($overview['compliance']) && is_array($overview['compliance'])
                ? $overview['compliance']
                : array();
            $distribution = isset($overview['stateDistribution']) && is_array($overview['stateDistribution'])
                ? $overview['stateDistribution']
                : array();
            ?>
            <div class="cs-sla-kpis">
                <div class="cs-sla-kpi">
                    <span>Tracked Tickets</span>
                    <strong id="csSlaTracked"><?= $csSlaJson !== '' ? '...' : (int) (isset($compliance['total']) ? $compliance['total'] : 0) ?></strong>
                </div>
                <div class="cs-sla-kpi">
                    <span>Met</span>
                    <strong id="csSlaMet"><?= $csSlaJson !== '' ? '...' : (int) (isset($compliance['met']) ? $compliance['met'] : 0) ?></strong>
                </div>
                <div class="cs-sla-kpi">
                    <span>Breached</span>
                    <strong id="csSlaBreached"><?= $csSlaJson !== '' ? '...' : (int) (isset($compliance['breached']) ? $compliance['breached'] : 0) ?></strong>
                </div>
                <div class="cs-sla-kpi">
                    <span>Compliance</span>
                    <strong id="csSlaCompliance"><?= $csSlaJson !== '' ? '...' : esc((string) (isset($compliance['compliance_percent']) ? $compliance['compliance_percent'] : 0)) . '%' ?></strong>
                </div>
            </div>

            <div id="csSlaStates" style="margin-top:14px">
                <?php if ($csSlaJson !== ''): ?>
                    <span class="cs-sla-help">Loading SLA states...</span>
                <?php endif; ?>
                <?php foreach ($states as $state): ?>
                    <span class="cs-sla-chip <?= esc($stateClass($state)) ?>">
                        <?= esc(str_replace('_', ' ', $state)) ?>:
                        <?= (int) (isset($distribution[$state]) ? $distribution[$state] : 0) ?>
                    </span>
                <?php endforeach; ?>
            </div>

            <div class="cs-sla-help" style="margin-top:14px">
                Compliance counts a ticket as met when its resolution completed and no
                metric ever breached. Percentages are calculated over tickets with a
                concluded SLA outcome, and every figure respects your ticket data scope.
            </div>
        </div>

        <div class="cs-sla-card">
            <h2>How Build 13 Behaves With Existing Tickets</h2>
            <div class="cs-sla-help">
                <p style="margin:0 0 8px">
                    Tickets that already had an SLA record keep their current deadlines.
                    They are adopted as <strong>LEGACY_ADOPTED</strong> and are never
                    silently rebased. Recalculating a ticket against the current policy is
                    an explicit action on the ticket detail page.
                </p>
                <p style="margin:0 0 8px">
                    Newly created tickets use the matched policy, its business calendar and
                    its warning threshold from the start.
                </p>
                <p style="margin:0">
                    Policies stay on 24x7 timing until a business calendar is selected, so
                    installing Build 13 alone does not change any existing deadline.
                </p>
            </div>
        </div>

    <?php endif; ?>

    <?php if ($tab === 'policies'): ?>

        <div class="cs-sla-card">
            <h2>SLA Policies</h2>
            <table class="cs-sla-table" data-cs-module="sla">
                <thead>
                    <tr>
                        <th data-cs-col="policy">Policy</th>
                        <th data-cs-col="status">Status</th>
                        <th data-cs-col="calendar">Calendar</th>
                        <th data-cs-col="scopes">Scopes</th>
                        <th data-cs-col="first_response">First Response</th>
                        <th data-cs-col="next_response">Next Response</th>
                        <th data-cs-col="resolution">Resolution</th>
                        <th data-cs-col="sort_order">Order</th>
                        <th data-cs-lock="1">Actions</th>
                    </tr>
                </thead>
                <tbody id="csSlaPolicyRows">
                <?php if ($csSlaJson !== ''): ?>
                    <tr><td colspan="9">Loading policies...</td></tr>
                <?php elseif (empty($policies)): ?>
                    <tr><td colspan="9">No SLA policies are configured yet.</td></tr>
                <?php else: foreach ($policies as $policy): ?>
                    <?php
                    $policyId = (int) $policy['id'];
                    $settings = isset($policy['settings']) && is_array($policy['settings'])
                        ? $policy['settings']
                        : array();
                    $timingMode = isset($settings['timing_mode'])
                        ? (string) $settings['timing_mode']
                        : '24X7';
                    ?>
                    <tr>
                        <td>
                            <strong><?= esc($policy['name']) ?></strong>
                            <div class="cs-sla-help">
                                <?= esc(isset($settings['notes']) ? (string) $settings['notes'] : '') ?>
                            </div>
                        </td>
                        <td>
                            <span class="cs-sla-chip <?= (string) $policy['status'] === 'Active' ? 'ok' : 'muted' ?>">
                                <?= esc($policy['status']) ?>
                            </span>
                        </td>
                        <td>
                            <?= $timingMode === 'BUSINESS_HOURS'
                                ? esc($calendarName(isset($settings['business_calendar_id']) ? $settings['business_calendar_id'] : 0))
                                : '24x7' ?>
                        </td>
                        <td class="cs-sla-help">
                            <?= esc(isset($scopeLabels[$policyId]) ? $scopeLabels[$policyId] : '-') ?>
                        </td>
                        <td><?= esc($formatMinutes($targetOf($policy, 'FIRST_RESPONSE'))) ?></td>
                        <td><?= esc($formatMinutes($targetOf($policy, 'NEXT_RESPONSE'))) ?></td>
                        <td><?= esc($formatMinutes($targetOf($policy, 'RESOLUTION'))) ?></td>
                        <td><?= (int) (isset($settings['priority_order']) ? $settings['priority_order'] : 100) ?></td>
                        <td>
                            <?php if ($canManage): ?>
                                <form
                                    method="post"
                                    action="<?= site_url('customer-support/sla/policies/' . $policyId . '/delete') ?>"
                                    onsubmit="return confirm('Deactivate this SLA policy? Existing ticket SLA records are preserved.')"
                                >
                                    <?= csrf_field() ?>
                                    <button class="cs-sla-btn danger" type="submit">Deactivate</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>

            <div class="cs-sla-help" style="margin-top:12px">
                <strong>Matching:</strong> a ticket uses the policy whose configured
                dimensions all match and whose specificity is highest
                (customer 16, company 8, product 4, team 2, priority 1). Ties use the
                administrator order below, then a brand policy before a global one, then
                the lowest policy id. Matching never depends on database return order.
            </div>
        </div>

        <?php if ($canManage): ?>
        <div class="cs-sla-card">
            <h2>Create or Update Policy</h2>
            <form method="post" action="<?= site_url('customer-support/sla/policies/save') ?>">
                <?= csrf_field() ?>

                <div class="cs-sla-row">
                    <div class="cs-sla-field">
                        <label>Existing policy (leave empty to create)</label>
                        <select name="id">
                            <option value="0">Create new policy</option>
                            <?php foreach ($policies as $policy): ?>
                                <option value="<?= (int) $policy['id'] ?>">
                                    <?= esc($policy['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-sla-field">
                        <label>Name</label>
                        <input name="name" required placeholder="Enterprise Critical Support">
                    </div>
                    <div class="cs-sla-field">
                        <label>Status</label>
                        <select name="status">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>

                <div class="cs-sla-field">
                    <label>Description</label>
                    <textarea name="description" rows="2"></textarea>
                </div>

                <div class="cs-sla-row">
                    <div class="cs-sla-field">
                        <label>Business calendar</label>
                        <select name="business_calendar_id">
                            <option value="0">24x7 (no calendar)</option>
                            <?php foreach ($calendars as $calendar): ?>
                                <option value="<?= (int) $calendar['id'] ?>">
                                    <?= esc($calendar['name']) ?> (<?= esc($calendar['time_zone']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-sla-field">
                        <label>At Risk threshold (working minutes before breach)</label>
                        <input type="number" name="warning_minutes" value="30" min="0">
                    </div>
                    <div class="cs-sla-field">
                        <label>Priority order (lower wins ties)</label>
                        <input type="number" name="priority_order" value="100">
                    </div>
                </div>

                <div class="cs-sla-row">
                    <div class="cs-sla-field">
                        <label>First response target (minutes)</label>
                        <input type="number" name="first_response_minutes" min="0" value="15">
                    </div>
                    <div class="cs-sla-field">
                        <label>Next response target (minutes)</label>
                        <input type="number" name="next_response_minutes" min="0" value="30">
                    </div>
                    <div class="cs-sla-field">
                        <label>Resolution target (minutes)</label>
                        <input type="number" name="resolution_minutes" min="0" value="240">
                    </div>
                </div>

                <div class="cs-sla-row">
                    <div class="cs-sla-field">
                        <label>First response warning override</label>
                        <input type="number" name="first_response_warning_minutes" min="0" placeholder="Policy default">
                    </div>
                    <div class="cs-sla-field">
                        <label>Next response warning override</label>
                        <input type="number" name="next_response_warning_minutes" min="0" placeholder="Policy default">
                    </div>
                    <div class="cs-sla-field">
                        <label>Resolution warning override</label>
                        <input type="number" name="resolution_warning_minutes" min="0" placeholder="Policy default">
                    </div>
                </div>

                <h3 style="font-size:.95rem;color:var(--cs-text);margin:14px 0 8px">Scopes (optional)</h3>
                <div class="cs-sla-help" style="margin-bottom:10px">
                    Leave every scope empty for a catch-all default policy. Selecting more
                    dimensions makes the policy more specific.
                </div>

                <div class="cs-sla-row">
                    <div class="cs-sla-field">
                        <label>Priority</label>
                        <select name="scope_priority[]" multiple>
                            <?php foreach (array('Critical', 'High', 'Medium', 'Low') as $priority): ?>
                                <option value="<?= esc($priority) ?>"><?= esc($priority) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-sla-field">
                        <label>Product</label>
                        <select name="scope_product[]" multiple>
                            <?php foreach ($products as $product): ?>
                                <option value="<?= (int) $product['id'] ?>">
                                    <?= esc(isset($product['product_name']) ? $product['product_name'] : ('#' . $product['id'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-sla-field">
                        <label>Team</label>
                        <select name="scope_team[]" multiple>
                            <?php foreach ($teams as $team): ?>
                                <option value="<?= (int) $team['id'] ?>">
                                    <?= esc(isset($team['name']) ? $team['name'] : ('#' . $team['id'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="cs-sla-row">
                    <div class="cs-sla-field">
                        <label>Customer company</label>
                        <select name="scope_customer_company[]" multiple>
                            <?php foreach ($companies as $company): ?>
                                <option value="<?= (int) $company['id'] ?>">
                                    <?= esc(isset($company['name']) ? $company['name'] : ('#' . $company['id'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-sla-field">
                        <label>Customer</label>
                        <select name="scope_customer[]" multiple>
                            <?php foreach ($customers as $customer): ?>
                                <option value="<?= (int) $customer['id'] ?>">
                                    <?= esc(isset($customer['name']) ? $customer['name'] : ('#' . $customer['id'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div style="margin-top:12px">
                    <button class="cs-sla-btn" type="submit">Save Policy</button>
                </div>
            </form>
        </div>
        <?php endif; ?>

    <?php endif; ?>

    <?php if ($tab === 'business-hours'): ?>

        <div class="cs-sla-card">
            <h2>Business Calendars</h2>
            <table class="cs-sla-table">
                <thead>
                    <tr>
                        <th>Calendar</th>
                        <th>Time Zone</th>
                        <th>Status</th>
                        <th>Weekly Schedule</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="csSlaCalendarRows">
                <?php if ($csSlaJson !== ''): ?>
                    <tr><td colspan="5">Loading calendars...</td></tr>
                <?php elseif (empty($calendars)): ?>
                    <tr><td colspan="5">No business calendars yet.</td></tr>
                <?php else: foreach ($calendars as $calendar): ?>
                    <?php
                    $calendarId = (int) $calendar['id'];
                    $hours = isset($calendarDetails[$calendarId]['hours'])
                        ? $calendarDetails[$calendarId]['hours']
                        : array();
                    $byDay = array();

                    foreach ($hours as $hour) {
                        $day = (int) $hour['day_of_week'];

                        if (!isset($byDay[$day])) {
                            $byDay[$day] = array();
                        }

                        if (!empty($hour['is_working'])) {
                            $byDay[$day][] = substr((string) $hour['start_time'], 0, 5)
                                . '-' . substr((string) $hour['end_time'], 0, 5);
                        }
                    }
                    ?>
                    <tr>
                        <td>
                            <strong><?= esc($calendar['name']) ?></strong>
                            <?php if (!empty($calendar['is_default'])): ?>
                                <span class="cs-sla-chip done">Default</span>
                            <?php endif; ?>
                            <div class="cs-sla-help"><?= esc(isset($calendar['description']) ? $calendar['description'] : '') ?></div>
                        </td>
                        <td><?= esc($calendar['time_zone']) ?></td>
                        <td>
                            <span class="cs-sla-chip <?= (string) $calendar['status'] === 'Active' ? 'ok' : 'muted' ?>">
                                <?= esc($calendar['status']) ?>
                            </span>
                        </td>
                        <td class="cs-sla-help">
                            <?php for ($day = 0; $day <= 6; $day++): ?>
                                <div>
                                    <?= esc($dayNames[$day]) ?>:
                                    <?= empty($byDay[$day]) ? 'Closed' : esc(implode(', ', $byDay[$day])) ?>
                                </div>
                            <?php endfor; ?>
                        </td>
                        <td>
                            <?php if ($canManage): ?>
                                <form
                                    method="post"
                                    action="<?= site_url('customer-support/sla/calendars/' . $calendarId . '/delete') ?>"
                                    onsubmit="return confirm('Remove this calendar? Policies using it fall back to 24x7 timing.')"
                                >
                                    <?= csrf_field() ?>
                                    <button class="cs-sla-btn danger" type="submit">Remove</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($canManage): ?>
        <div class="cs-sla-card">
            <h2>Create or Update Calendar</h2>
            <form method="post" action="<?= site_url('customer-support/sla/calendars/save') ?>">
                <?= csrf_field() ?>

                <div class="cs-sla-row">
                    <div class="cs-sla-field">
                        <label>Existing calendar (leave empty to create)</label>
                        <select name="id">
                            <option value="0">Create new calendar</option>
                            <?php foreach ($calendars as $calendar): ?>
                                <option value="<?= (int) $calendar['id'] ?>"><?= esc($calendar['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-sla-field">
                        <label>Name</label>
                        <input name="name" required placeholder="E-Factor India Support">
                    </div>
                    <div class="cs-sla-field">
                        <label>Time zone</label>
                        <select name="time_zone" required>
                            <?php foreach ($timeZones as $zone): ?>
                                <option value="<?= esc($zone) ?>" <?= $zone === 'Asia/Kolkata' ? 'selected' : '' ?>>
                                    <?= esc($zone) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="cs-sla-row">
                    <div class="cs-sla-field">
                        <label>Status</label>
                        <select name="status">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="cs-sla-field">
                        <label>&nbsp;</label>
                        <label style="font-size:.88rem;color:#334155">
                            <input type="checkbox" name="is_default" value="1" style="width:auto">
                            Use as the default calendar
                        </label>
                    </div>
                </div>

                <div class="cs-sla-field">
                    <label>Description</label>
                    <textarea name="description" rows="2"></textarea>
                </div>

                <h3 style="font-size:.95rem;color:var(--cs-text);margin:14px 0 8px">Weekly Schedule</h3>
                <div class="cs-sla-help" style="margin-bottom:10px">
                    A second window is optional and lets you model a break, for example
                    09:00-13:00 and 14:00-18:00. Times are interpreted in the calendar
                    time zone, and daylight saving is handled by PHP DateTimeZone.
                </div>

                <?php for ($day = 0; $day <= 6; $day++): ?>
                    <?php $working = ($day >= 1 && $day <= 5); ?>
                    <div class="cs-sla-day">
                        <span><strong><?= esc($dayNames[$day]) ?></strong></span>
                        <span>
                            <label style="font-size:.82rem">
                                <input
                                    type="checkbox"
                                    name="day_<?= $day ?>_working"
                                    value="1"
                                    style="width:auto"
                                    <?= $working ? 'checked' : '' ?>
                                >
                                Working
                            </label>
                        </span>
                        <input type="time" name="day_<?= $day ?>_start" value="09:00">
                        <input type="time" name="day_<?= $day ?>_end" value="18:00">
                        <input type="time" name="day_<?= $day ?>_start_2" placeholder="Optional">
                        <input type="time" name="day_<?= $day ?>_end_2" placeholder="Optional">
                    </div>
                <?php endfor; ?>

                <div style="margin-top:12px">
                    <button class="cs-sla-btn" type="submit">Save Calendar</button>
                </div>
            </form>
        </div>
        <?php endif; ?>

    <?php endif; ?>

    <?php if ($tab === 'holidays'): ?>

        <div class="cs-sla-grid">
            <div class="cs-sla-card">
                <h2>Holidays</h2>
                <table class="cs-sla-table">
                    <thead>
                        <tr>
                            <th>Calendar</th>
                            <th>Date</th>
                            <th>Name</th>
                            <th>Type</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="csSlaHolidayRows">
                    <?php
                    $holidayCount = 0;

                    foreach ($calendars as $calendar):
                        $calendarId = (int) $calendar['id'];
                        $holidays = isset($calendarDetails[$calendarId]['holidays'])
                            ? $calendarDetails[$calendarId]['holidays']
                            : array();

                        foreach ($holidays as $holiday):
                            $holidayCount++;
                    ?>
                        <tr>
                            <td><?= esc($calendar['name']) ?></td>
                            <td><?= esc($holiday['holiday_date']) ?></td>
                            <td><?= esc($holiday['name']) ?></td>
                            <td>
                                <?php if (!empty($holiday['is_full_day'])): ?>
                                    <span class="cs-sla-chip muted">Full day</span>
                                <?php else: ?>
                                    <span class="cs-sla-chip warn">
                                        <?= esc(substr((string) $holiday['start_time'], 0, 5)) ?>
                                        -
                                        <?= esc(substr((string) $holiday['end_time'], 0, 5)) ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($canManage): ?>
                                    <form
                                        method="post"
                                        action="<?= site_url('customer-support/sla/holidays/' . (int) $holiday['id'] . '/delete') ?>"
                                        onsubmit="return confirm('Remove this holiday?')"
                                    >
                                        <?= csrf_field() ?>
                                        <button class="cs-sla-btn danger" type="submit">Remove</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endforeach; ?>
                    <?php if ($csSlaJson !== ''): ?>
                        <tr><td colspan="5">Loading holidays...</td></tr>
                    <?php elseif ($holidayCount === 0): ?>
                        <tr><td colspan="5">No holidays configured.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>

                <h2 style="margin-top:18px">Non-Working Periods</h2>
                <table class="cs-sla-table">
                    <thead>
                        <tr>
                            <th>Calendar</th>
                            <th>Name</th>
                            <th>From</th>
                            <th>To</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="csSlaClosureRows">
                    <?php
                    $closureCount = 0;

                    foreach ($calendars as $calendar):
                        $calendarId = (int) $calendar['id'];
                        $closures = isset($calendarDetails[$calendarId]['closures'])
                            ? $calendarDetails[$calendarId]['closures']
                            : array();

                        foreach ($closures as $closure):
                            $closureCount++;
                    ?>
                        <tr>
                            <td><?= esc($calendar['name']) ?></td>
                            <td><?= esc($closure['name']) ?></td>
                            <td><?= esc($closure['starts_at']) ?></td>
                            <td><?= esc($closure['ends_at']) ?></td>
                            <td>
                                <span class="cs-sla-chip <?= (string) $closure['status'] === 'Active' ? 'ok' : 'muted' ?>">
                                    <?= esc($closure['status']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($canManage): ?>
                                    <form
                                        method="post"
                                        action="<?= site_url('customer-support/sla/closures/' . (int) $closure['id'] . '/delete') ?>"
                                        onsubmit="return confirm('Remove this non-working period?')"
                                    >
                                        <?= csrf_field() ?>
                                        <button class="cs-sla-btn danger" type="submit">Remove</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endforeach; ?>
                    <?php if ($csSlaJson !== ''): ?>
                        <tr><td colspan="6">Loading non-working periods...</td></tr>
                    <?php elseif ($closureCount === 0): ?>
                        <tr><td colspan="6">No exceptional closures configured.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($canManage): ?>
            <div>
                <div class="cs-sla-card">
                    <h2>Add Holiday</h2>
                    <form method="post" action="<?= site_url('customer-support/sla/holidays/save') ?>">
                        <?= csrf_field() ?>
                        <div class="cs-sla-field">
                            <label>Calendar</label>
                            <select name="calendar_id" required>
                                <?php foreach ($calendars as $calendar): ?>
                                    <option value="<?= (int) $calendar['id'] ?>"><?= esc($calendar['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="cs-sla-field">
                            <label>Date</label>
                            <input type="date" name="holiday_date" required>
                        </div>
                        <div class="cs-sla-field">
                            <label>Name</label>
                            <input name="name" required placeholder="Gandhi Jayanti">
                        </div>
                        <div class="cs-sla-field">
                            <label style="font-size:.88rem;color:#334155">
                                <input type="checkbox" name="is_full_day" value="1" checked style="width:auto">
                                Closed all day
                            </label>
                        </div>
                        <div class="cs-sla-row">
                            <div class="cs-sla-field">
                                <label>Partial closure from</label>
                                <input type="time" name="start_time">
                            </div>
                            <div class="cs-sla-field">
                                <label>Partial closure to</label>
                                <input type="time" name="end_time">
                            </div>
                        </div>
                        <button class="cs-sla-btn" type="submit">Save Holiday</button>
                    </form>
                </div>

                <div class="cs-sla-card">
                    <h2>Add Non-Working Period</h2>
                    <div class="cs-sla-help" style="margin-bottom:10px">
                        Start and end are read in the selected calendar's time zone, the
                        same as its working hours and holidays.
                    </div>
                    <form method="post" action="<?= site_url('customer-support/sla/closures/save') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="0">
                        <div class="cs-sla-field">
                            <label>Calendar</label>
                            <select name="calendar_id" required>
                                <?php foreach ($calendars as $calendar): ?>
                                    <option value="<?= (int) $calendar['id'] ?>"><?= esc($calendar['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="cs-sla-field">
                            <label>Name</label>
                            <input name="name" required placeholder="Company shutdown">
                        </div>
                        <div class="cs-sla-field">
                            <label>Starts at</label>
                            <input type="datetime-local" name="starts_at" required>
                        </div>
                        <div class="cs-sla-field">
                            <label>Ends at</label>
                            <input type="datetime-local" name="ends_at" required>
                        </div>
                        <div class="cs-sla-field">
                            <label>Status</label>
                            <select name="status">
                                <option value="Active">Active</option>
                                <option value="Inactive">Inactive</option>
                            </select>
                        </div>
                        <button class="cs-sla-btn" type="submit">Save Period</button>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>

    <?php endif; ?>

    <?php if ($tab === 'pause-rules'): ?>

        <div class="cs-sla-grid">
            <div class="cs-sla-card">
                <h2>Pause Rules</h2>
                <table class="cs-sla-table">
                    <thead>
                        <tr>
                            <th>Ticket Status</th>
                            <th>Policy</th>
                            <th>Pauses</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="csSlaPauseRows">
                    <?php if ($csSlaJson !== ''): ?>
                        <tr><td colspan="5">Loading pause rules...</td></tr>
                    <?php elseif (empty($pauseRules)): ?>
                        <tr><td colspan="5">No pause rules configured.</td></tr>
                    <?php else: foreach ($pauseRules as $rule): ?>
                        <tr>
                            <td>
                                <strong><?= esc($rule['ticket_status']) ?></strong>
                                <div class="cs-sla-help"><?= esc(isset($rule['label']) ? $rule['label'] : '') ?></div>
                            </td>
                            <td><?= esc($policyName(isset($rule['sla_policy_id']) ? $rule['sla_policy_id'] : 0)) ?></td>
                            <td class="cs-sla-help">
                                <?php
                                $paused = array();

                                if (!empty($rule['pause_first_response'])) {
                                    $paused[] = 'First response';
                                }

                                if (!empty($rule['pause_next_response'])) {
                                    $paused[] = 'Next response';
                                }

                                if (!empty($rule['pause_resolution'])) {
                                    $paused[] = 'Resolution';
                                }
                                ?>
                                <?= empty($paused) ? 'Nothing' : esc(implode(', ', $paused)) ?>
                            </td>
                            <td>
                                <span class="cs-sla-chip <?= (string) $rule['status'] === 'Active' ? 'ok' : 'muted' ?>">
                                    <?= esc($rule['status']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($canManageEscalation): ?>
                                    <form
                                        method="post"
                                        action="<?= site_url('customer-support/sla/pause-rules/' . (int) $rule['id'] . '/delete') ?>"
                                        onsubmit="return confirm('Remove this pause rule?')"
                                    >
                                        <?= csrf_field() ?>
                                        <button class="cs-sla-btn danger" type="submit">Remove</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>

                <div class="cs-sla-help" style="margin-top:12px">
                    Pause rules can only target a status that already exists in the ticket
                    lifecycle. Build 13 never adds a new ticket status. First response is
                    only extended while it is still pending; a completed first response is
                    never re-opened by a pause.
                </div>
            </div>

            <?php if ($canManageEscalation): ?>
            <div class="cs-sla-card">
                <h2>Add or Update Pause Rule</h2>
                <form method="post" action="<?= site_url('customer-support/sla/pause-rules/save') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="0">

                    <div class="cs-sla-field">
                        <label>Ticket status</label>
                        <select name="ticket_status" required>
                            <?php foreach ($ticketStatuses as $status): ?>
                                <option value="<?= esc($status) ?>"><?= esc($status) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="cs-sla-field">
                        <label>Policy</label>
                        <select name="sla_policy_id">
                            <option value="0">All policies</option>
                            <?php foreach ($policies as $policy): ?>
                                <option value="<?= (int) $policy['id'] ?>"><?= esc($policy['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="cs-sla-field">
                        <label>Label</label>
                        <input name="label" placeholder="Waiting for customer">
                    </div>

                    <div class="cs-sla-field">
                        <label>Timers to pause</label>
                        <label style="font-size:.88rem;color:#334155;display:block">
                            <input type="checkbox" name="pause_first_response" value="1" checked style="width:auto">
                            First response
                        </label>
                        <label style="font-size:.88rem;color:#334155;display:block">
                            <input type="checkbox" name="pause_next_response" value="1" checked style="width:auto">
                            Next response
                        </label>
                        <label style="font-size:.88rem;color:#334155;display:block">
                            <input type="checkbox" name="pause_resolution" value="1" checked style="width:auto">
                            Resolution
                        </label>
                    </div>

                    <div class="cs-sla-field">
                        <label>Status</label>
                        <select name="status">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>

                    <button class="cs-sla-btn" type="submit">Save Pause Rule</button>
                </form>
            </div>
            <?php endif; ?>
        </div>

    <?php endif; ?>

    <?php if ($tab === 'escalations'): ?>

        <div class="cs-sla-card">
            <h2>Escalation Rules</h2>
            <table class="cs-sla-table">
                <thead>
                    <tr>
                        <th>Rule</th>
                        <th>Trigger</th>
                        <th>Metric</th>
                        <th>Policy</th>
                        <th>Actions Configured</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="csSlaEscalationRows">
                <?php if ($csSlaJson !== ''): ?>
                    <tr><td colspan="8">Loading escalation rules...</td></tr>
                <?php elseif (empty($escalationRules)): ?>
                    <tr><td colspan="8">No escalation rules configured.</td></tr>
                <?php else: foreach ($escalationRules as $rule): ?>
                    <tr>
                        <td>
                            <strong><?= esc($rule['name']) ?></strong>
                            <div class="cs-sla-help"><?= esc(isset($rule['description']) ? $rule['description'] : '') ?></div>
                        </td>
                        <td>
                            <span class="cs-sla-chip <?= (string) $rule['trigger_state'] === 'BREACHED' ? 'bad' : 'warn' ?>">
                                <?= esc(str_replace('_', ' ', $rule['trigger_state'])) ?>
                            </span>
                        </td>
                        <td><?= esc(str_replace('_', ' ', $rule['metric'])) ?></td>
                        <td><?= esc($policyName(isset($rule['sla_policy_id']) ? $rule['sla_policy_id'] : 0)) ?></td>
                        <td class="cs-sla-help">
                            <?php
                            $actionLabels = array();

                            foreach ((isset($rule['actions']) && is_array($rule['actions']) ? $rule['actions'] : array()) as $action) {
                                $actionLabels[] = str_replace('_', ' ', (string) $action['action_type']);
                            }
                            ?>
                            <?= empty($actionLabels) ? 'None' : esc(implode(', ', $actionLabels)) ?>
                        </td>
                        <td><?= (int) $rule['priority_order'] ?></td>
                        <td>
                            <span class="cs-sla-chip <?= (string) $rule['status'] === 'Active' ? 'ok' : 'muted' ?>">
                                <?= esc($rule['status']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($canManageEscalation): ?>
                                <form
                                    method="post"
                                    action="<?= site_url('customer-support/sla/escalations/' . (int) $rule['id'] . '/delete') ?>"
                                    onsubmit="return confirm('Remove this escalation rule?')"
                                >
                                    <?= csrf_field() ?>
                                    <button class="cs-sla-btn danger" type="submit">Remove</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>

            <div class="cs-sla-help" style="margin-top:12px">
                Escalation actions reuse the existing services: assignment goes through
                AssignmentService with its eligibility and capacity rules, priority changes
                go through TicketService, and TRIGGER_AUTOMATION hands the event to the
                Build 12 automation engine. A failed action is logged in SLA history and
                never changes the SLA state that was already recorded.
                NOTIFY_MANAGER now uses NotificationService for the team lead / manager.
                service yet.
            </div>
        </div>

        <?php if ($canManageEscalation): ?>
        <div class="cs-sla-card">
            <h2>Add or Update Escalation Rule</h2>
            <form method="post" action="<?= site_url('customer-support/sla/escalations/save') ?>">
                <?= csrf_field() ?>

                <div class="cs-sla-row">
                    <div class="cs-sla-field">
                        <label>Existing rule (leave empty to create)</label>
                        <select name="id">
                            <option value="0">Create new rule</option>
                            <?php foreach ($escalationRules as $rule): ?>
                                <option value="<?= (int) $rule['id'] ?>"><?= esc($rule['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-sla-field">
                        <label>Name</label>
                        <input name="name" required placeholder="Critical breach to escalation team">
                    </div>
                    <div class="cs-sla-field">
                        <label>Priority order</label>
                        <input type="number" name="priority_order" value="100">
                    </div>
                </div>

                <div class="cs-sla-row">
                    <div class="cs-sla-field">
                        <label>Trigger</label>
                        <select name="trigger_state">
                            <?php foreach ($triggerStates as $state): ?>
                                <option value="<?= esc($state) ?>"><?= esc(str_replace('_', ' ', $state)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-sla-field">
                        <label>Metric</label>
                        <select name="metric">
                            <option value="ANY">Any metric</option>
                            <?php foreach ($metrics as $metric): ?>
                                <option value="<?= esc($metric) ?>"><?= esc(str_replace('_', ' ', $metric)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-sla-field">
                        <label>Policy</label>
                        <select name="sla_policy_id">
                            <option value="0">All policies</option>
                            <?php foreach ($policies as $policy): ?>
                                <option value="<?= (int) $policy['id'] ?>"><?= esc($policy['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-sla-field">
                        <label>Status</label>
                        <select name="status">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>

                <div class="cs-sla-field">
                    <label>Description</label>
                    <textarea name="description" rows="2"></textarea>
                </div>

                <div class="cs-sla-field">
                    <label>Actions JSON</label>
                    <textarea name="actions_json" rows="6">[{"action_type":"INCREASE_PRIORITY","action_value":{"priority":"Critical"}},{"action_type":"TRIGGER_AUTOMATION","action_value":{"event":"sla.breached"}}]</textarea>
                </div>

                <div class="cs-sla-help">
                    Supported action types: <?= esc(implode(', ', $actionTypes)) ?>.<br>
                    ESCALATE_TEAM accepts <code>team_id</code> plus optional
                    <code>member_id</code> or <code>assignment_rule</code>.
                    INCREASE_PRIORITY accepts <code>priority</code>, or steps one level up
                    when omitted. ADD_INTERNAL_NOTE accepts <code>message</code>.
                    TRIGGER_AUTOMATION accepts <code>event</code>.
                </div>

                <div style="margin-top:12px">
                    <button class="cs-sla-btn" type="submit">Save Escalation Rule</button>
                </div>
            </form>
        </div>
        <?php endif; ?>

    <?php endif; ?>

    <?php if ($tab === 'reports' && $canReport): ?>

        <?php
        $compliance = isset($reports['compliance']) && is_array($reports['compliance'])
            ? $reports['compliance']
            : array();
        $firstResponse = isset($reports['firstResponse']) && is_array($reports['firstResponse'])
            ? $reports['firstResponse']
            : array();
        $resolution = isset($reports['resolution']) && is_array($reports['resolution'])
            ? $reports['resolution']
            : array();
        $breached = isset($reports['breached']) && is_array($reports['breached'])
            ? $reports['breached']
            : array('rows' => array(), 'total' => 0);
        $page = isset($reports['page']) ? (int) $reports['page'] : 1;
        $pageSize = isset($reports['pageSize']) ? (int) $reports['pageSize'] : 25;
        $breachTotal = isset($breached['total']) ? (int) $breached['total'] : 0;
        $totalPages = $pageSize > 0 ? (int) ceil($breachTotal / $pageSize) : 1;

        $filterValue = function ($key) use ($reportQuery) {
            return isset($reportQuery[$key]) ? (string) $reportQuery[$key] : '';
        };

        $pageLink = function ($targetPage) use ($reportQuery) {
            $query = array_merge($reportQuery, array('tab' => 'reports', 'page' => (int) $targetPage));

            return site_url('customer-support/sla?' . http_build_query($query));
        };
        ?>

        <div class="cs-sla-card">
            <h2>Filters</h2>
            <form method="get" action="<?= site_url('customer-support/sla') ?>">
                <input type="hidden" name="tab" value="reports">
                <div class="cs-sla-filters">
                    <div class="cs-sla-field">
                        <label>From</label>
                        <input type="date" name="date_from" value="<?= esc($filterValue('date_from')) ?>">
                    </div>
                    <div class="cs-sla-field">
                        <label>To</label>
                        <input type="date" name="date_to" value="<?= esc($filterValue('date_to')) ?>">
                    </div>
                    <div class="cs-sla-field">
                        <label>Product</label>
                        <select name="product_id">
                            <option value="">All</option>
                            <?php foreach ($products as $product): ?>
                                <option
                                    value="<?= (int) $product['id'] ?>"
                                    <?= $filterValue('product_id') === (string) $product['id'] ? 'selected' : '' ?>
                                >
                                    <?= esc(isset($product['product_name']) ? $product['product_name'] : ('#' . $product['id'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-sla-field">
                        <label>Team</label>
                        <select name="team_id">
                            <option value="">All</option>
                            <?php foreach ($teams as $team): ?>
                                <option
                                    value="<?= (int) $team['id'] ?>"
                                    <?= $filterValue('team_id') === (string) $team['id'] ? 'selected' : '' ?>
                                >
                                    <?= esc(isset($team['name']) ? $team['name'] : ('#' . $team['id'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-sla-field">
                        <label>Priority</label>
                        <select name="priority">
                            <option value="">All</option>
                            <?php foreach (array('Critical', 'High', 'Medium', 'Low') as $priority): ?>
                                <option
                                    value="<?= esc($priority) ?>"
                                    <?= $filterValue('priority') === $priority ? 'selected' : '' ?>
                                ><?= esc($priority) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-sla-field">
                        <label>Company</label>
                        <select name="customer_company_id">
                            <option value="">All</option>
                            <?php foreach ($companies as $company): ?>
                                <option
                                    value="<?= (int) $company['id'] ?>"
                                    <?= $filterValue('customer_company_id') === (string) $company['id'] ? 'selected' : '' ?>
                                >
                                    <?= esc(isset($company['name']) ? $company['name'] : ('#' . $company['id'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-sla-field">
                        <label>SLA policy</label>
                        <select name="sla_policy_id">
                            <option value="">All</option>
                            <?php foreach ($policies as $policy): ?>
                                <option
                                    value="<?= (int) $policy['id'] ?>"
                                    <?= $filterValue('sla_policy_id') === (string) $policy['id'] ? 'selected' : '' ?>
                                ><?= esc($policy['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-sla-field">
                        <label>SLA state</label>
                        <select name="sla_state">
                            <option value="">All</option>
                            <?php foreach ($states as $state): ?>
                                <option
                                    value="<?= esc($state) ?>"
                                    <?= $filterValue('sla_state') === $state ? 'selected' : '' ?>
                                ><?= esc(str_replace('_', ' ', $state)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cs-sla-field">
                        <label>&nbsp;</label>
                        <button class="cs-sla-btn" type="submit">Apply</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="cs-sla-card">
            <h2>SLA Compliance</h2>
            <div class="cs-sla-kpis">
                <div class="cs-sla-kpi">
                    <span>SLA Tickets</span>
                    <strong id="csSlaReportTickets"><?= $csSlaJson !== '' ? '...' : (int) (isset($compliance['total']) ? $compliance['total'] : 0) ?></strong>
                </div>
                <div class="cs-sla-kpi">
                    <span>Met</span>
                    <strong id="csSlaReportMet"><?= $csSlaJson !== '' ? '...' : (int) (isset($compliance['met']) ? $compliance['met'] : 0) ?></strong>
                </div>
                <div class="cs-sla-kpi">
                    <span>Breached</span>
                    <strong id="csSlaReportBreached"><?= $csSlaJson !== '' ? '...' : (int) (isset($compliance['breached']) ? $compliance['breached'] : 0) ?></strong>
                </div>
                <div class="cs-sla-kpi">
                    <span>In Progress</span>
                    <strong id="csSlaReportProgress"><?= $csSlaJson !== '' ? '...' : (int) (isset($compliance['in_progress']) ? $compliance['in_progress'] : 0) ?></strong>
                </div>
                <div class="cs-sla-kpi">
                    <span>Compliance</span>
                    <strong id="csSlaReportCompliance"><?= $csSlaJson !== '' ? '...' : esc((string) (isset($compliance['compliance_percent']) ? $compliance['compliance_percent'] : 0)) . '%' ?></strong>
                </div>
            </div>
        </div>

        <div class="cs-sla-grid">
            <div class="cs-sla-card">
                <h2>First Response Performance</h2>
                <table class="cs-sla-table">
                    <tbody id="csSlaFirstResponse">
                        <?php if ($csSlaJson !== ''): ?>
                        <tr><th>Tickets</th><td>...</td></tr>
                        <?php else: ?>
                        <tr><th>Tickets</th><td><?= (int) (isset($firstResponse['count']) ? $firstResponse['count'] : 0) ?></td></tr>
                        <tr><th>Average working time</th><td><?= esc($formatMinutes(isset($firstResponse['average_minutes']) ? (int) round((float) $firstResponse['average_minutes']) : 0)) ?></td></tr>
                        <tr><th>Median working time</th><td><?= isset($firstResponse['median_minutes']) && $firstResponse['median_minutes'] !== null ? esc($formatMinutes((int) round((float) $firstResponse['median_minutes']))) : '-' ?></td></tr>
                        <tr><th>Met</th><td><?= (int) (isset($firstResponse['met']) ? $firstResponse['met'] : 0) ?> (<?= esc((string) (isset($firstResponse['met_percent']) ? $firstResponse['met_percent'] : 0)) ?>%)</td></tr>
                        <tr><th>Breached</th><td><?= (int) (isset($firstResponse['breached']) ? $firstResponse['breached'] : 0) ?> (<?= esc((string) (isset($firstResponse['breached_percent']) ? $firstResponse['breached_percent'] : 0)) ?>%)</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="cs-sla-card">
                <h2>Resolution Performance</h2>
                <table class="cs-sla-table">
                    <tbody id="csSlaResolution">
                        <?php if ($csSlaJson !== ''): ?>
                        <tr><th>Tickets</th><td>...</td></tr>
                        <?php else: ?>
                        <tr><th>Tickets</th><td><?= (int) (isset($resolution['count']) ? $resolution['count'] : 0) ?></td></tr>
                        <tr><th>Average working time</th><td><?= esc($formatMinutes(isset($resolution['average_minutes']) ? (int) round((float) $resolution['average_minutes']) : 0)) ?></td></tr>
                        <tr><th>Median working time</th><td><?= isset($resolution['median_minutes']) && $resolution['median_minutes'] !== null ? esc($formatMinutes((int) round((float) $resolution['median_minutes']))) : '-' ?></td></tr>
                        <tr><th>Met</th><td><?= (int) (isset($resolution['met']) ? $resolution['met'] : 0) ?> (<?= esc((string) (isset($resolution['met_percent']) ? $resolution['met_percent'] : 0)) ?>%)</td></tr>
                        <tr><th>Breached</th><td><?= (int) (isset($resolution['breached']) ? $resolution['breached'] : 0) ?> (<?= esc((string) (isset($resolution['breached_percent']) ? $resolution['breached_percent'] : 0)) ?>%)</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="cs-sla-card">
            <h2 id="csSlaBreachTitle">Breached Tickets<?= $csSlaJson !== '' ? '' : ' (' . (int) $breachTotal . ')' ?></h2>
            <table class="cs-sla-table">
                <thead>
                    <tr>
                        <th>Ticket</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>SLA State</th>
                        <th>Metric Breached</th>
                        <th>Breach Time</th>
                    </tr>
                </thead>
                <tbody id="csSlaBreachRows">
                <?php $breachRows = isset($breached['rows']) && is_array($breached['rows']) ? $breached['rows'] : array(); ?>
                <?php if ($csSlaJson !== ''): ?>
                    <tr><td colspan="6">Loading breached tickets...</td></tr>
                <?php elseif (empty($breachRows)): ?>
                    <tr><td colspan="6">No breached tickets for the current filters.</td></tr>
                <?php else: foreach ($breachRows as $row): ?>
                    <?php
                    $breachedMetrics = array();
                    $breachTimes = array();

                    if (!empty($row['first_response_breached_at'])) {
                        $breachedMetrics[] = 'First response';
                        $breachTimes[] = (string) $row['first_response_breached_at'];
                    }

                    if (!empty($row['next_response_breach_count'])) {
                        $breachedMetrics[] = 'Next response ('
                            . (int) $row['next_response_breach_count'] . ')';

                        if (!empty($row['next_response_breached_at'])) {
                            $breachTimes[] = (string) $row['next_response_breached_at'];
                        }
                    }

                    if (!empty($row['resolution_breached_at'])) {
                        $breachedMetrics[] = 'Resolution';
                        $breachTimes[] = (string) $row['resolution_breached_at'];
                    }
                    ?>
                    <tr>
                        <td>
                            <a href="<?= site_url('customer-support/tickets/' . rawurlencode((string) $row['ticket_number'])) ?>">
                                <?= esc($row['ticket_number']) ?>
                            </a>
                            <div class="cs-sla-help"><?= esc($row['subject']) ?></div>
                        </td>
                        <td><?= esc($row['priority']) ?></td>
                        <td><?= esc($row['status']) ?></td>
                        <td>
                            <span class="cs-sla-chip <?= esc($stateClass($row['sla_state'])) ?>">
                                <?= esc(str_replace('_', ' ', (string) $row['sla_state'])) ?>
                            </span>
                        </td>
                        <td class="cs-sla-help"><?= esc(implode(', ', $breachedMetrics)) ?></td>
                        <td class="cs-sla-help"><?= esc(implode(' / ', $breachTimes)) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>

            <div id="csSlaBreachPager" class="cs-sla-inline" style="margin-top:12px"></div>
            <?php if ($totalPages > 1): ?>
                <div class="cs-sla-inline" style="margin-top:12px">
                    <?php if ($page > 1): ?>
                        <a class="cs-sla-btn secondary" href="<?= $pageLink($page - 1) ?>">Previous</a>
                    <?php endif; ?>
                    <span class="cs-sla-help">Page <?= $page ?> of <?= $totalPages ?></span>
                    <?php if ($page < $totalPages): ?>
                        <a class="cs-sla-btn secondary" href="<?= $pageLink($page + 1) ?>">Next</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="cs-sla-help" style="margin-top:12px">
                Every figure on this page is aggregated in SQL and restricted to the
                tickets your role and data scope already allow you to see.
            </div>
        </div>

    <?php endif; ?>

</div>
<?php if ($csSlaJson !== ''): ?>
<div id="csSlaCsrf" hidden><?= csrf_field() ?></div>
<script>
(function () {
    function text(value) {
        var node = document.createElement('span');
        node.textContent = value == null ? '' : String(value);
        return node.innerHTML;
    }
    function setText(id, value) {
        var node = document.getElementById(id);
        if (node) node.textContent = value;
    }
    function fail(message) {
        ['csSlaTracked', 'csSlaMet', 'csSlaBreached', 'csSlaCompliance'].forEach(function (id) { setText(id, '\u2014'); });
        var rows = document.getElementById('csSlaPolicyRows');
        if (rows) rows.innerHTML = '<tr><td colspan="9">' + text(message) + '</td></tr>';
    }
    var dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    var stateClass = {ON_TRACK: 'ok', AT_RISK: 'warn', BREACHED: 'bad', PAUSED: 'muted', COMPLETED: 'done'};
    function formatMinutes(minutes) {
        if (minutes == null || minutes === '') return '-';
        minutes = parseInt(minutes, 10) || 0;
        if (minutes === 0) return 'Not set';
        var negative = minutes < 0;
        minutes = Math.abs(minutes);
        var label;
        if (minutes < 60) label = minutes + 'm';
        else {
            var hours = Math.floor(minutes / 60);
            var rest = minutes % 60;
            if (hours < 24) label = hours + 'h' + (rest > 0 ? ' ' + rest + 'm' : '');
            else {
                var days = Math.floor(hours / 24);
                var restHours = hours % 24;
                label = days + 'd' + (restHours > 0 ? ' ' + restHours + 'h' : '');
            }
        }
        return negative ? '-' + label : label;
    }
    function chip(kind, label) {
        return '<span class="cs-sla-chip ' + kind + '">' + text(label) + '</span>';
    }
    function policyName(policies, id) {
        id = parseInt(id, 10) || 0;
        if (id <= 0) return 'All policies';
        for (var i = 0; i < policies.length; i++) {
            if (parseInt(policies[i].id, 10) === id) return policies[i].name || ('Policy ' + id);
        }
        return 'Policy ' + id;
    }
    function detailFor(details, id) {
        if (!details) return {};
        return details[id] || details[String(id)] || {};
    }
    function removeForm(url, message) {
        var csrf = document.getElementById('csSlaCsrf') ? document.getElementById('csSlaCsrf').innerHTML : '';
        return '<form method="post" action="' + url + '" onsubmit="return confirm(\'' + message + '\')">' + csrf + '<button class="cs-sla-btn danger" type="submit">Remove</button></form>';
    }
    function metricRows(block) {
        block = block || {};
        var median = block.median_minutes == null ? '-' : formatMinutes(Math.round(Number(block.median_minutes)));
        return '<tr><th>Tickets</th><td>' + (block.count == null ? 0 : block.count) + '</td></tr>'
            + '<tr><th>Average working time</th><td>' + text(formatMinutes(block.average_minutes == null ? 0 : Math.round(Number(block.average_minutes)))) + '</td></tr>'
            + '<tr><th>Median working time</th><td>' + text(median) + '</td></tr>'
            + '<tr><th>Met</th><td>' + (block.met == null ? 0 : block.met) + ' (' + (block.met_percent == null ? 0 : block.met_percent) + '%)</td></tr>'
            + '<tr><th>Breached</th><td>' + (block.breached == null ? 0 : block.breached) + ' (' + (block.breached_percent == null ? 0 : block.breached_percent) + '%)</td></tr>';
    }
    function bindSlaRest(data, policies, csrf) {
        var states = data.slaStates || [];
        var distribution = (data.slaOverview && data.slaOverview.stateDistribution) || {};
        var stateHost = document.getElementById('csSlaStates');
        if (stateHost) {
            stateHost.innerHTML = states.map(function (state) {
                var count = distribution[state] == null ? 0 : distribution[state];
                return chip(stateClass[state] || 'muted', String(state).replace(/_/g, ' ') + ': ' + count);
            }).join(' ');
        }
        var calendars = data.slaCalendars || [];
        var details = data.slaCalendarDetails || {};
        var canManage = !!data.slaCanManage;
        var canEsc = !!data.slaCanManageEscalation;
        var calendarBody = document.getElementById('csSlaCalendarRows');
        if (calendarBody) {
            calendarBody.innerHTML = calendars.length ? calendars.map(function (calendar) {
                var id = parseInt(calendar.id, 10) || 0;
                var hours = detailFor(details, id).hours || [];
                var byDay = {};
                hours.forEach(function (hour) {
                    var day = parseInt(hour.day_of_week, 10);
                    if (!byDay[day]) byDay[day] = [];
                    if (parseInt(hour.is_working, 10)) {
                        byDay[day].push(String(hour.start_time || '').substr(0, 5) + '-' + String(hour.end_time || '').substr(0, 5));
                    }
                });
                var schedule = '';
                for (var day = 0; day <= 6; day++) {
                    schedule += '<div>' + text(dayNames[day]) + ': ' + text(byDay[day] && byDay[day].length ? byDay[day].join(', ') : 'Closed') + '</div>';
                }
                var action = canManage && id > 0 ? removeForm('<?= site_url('customer-support/sla/calendars') ?>/' + id + '/delete', 'Remove this calendar? Policies using it fall back to 24x7 timing.') : '';
                return '<tr><td><strong>' + text(calendar.name || '') + '</strong>' + (parseInt(calendar.is_default, 10) ? ' ' + chip('done', 'Default') : '') + '<div class="cs-sla-help">' + text(calendar.description || '') + '</div></td><td>' + text(calendar.time_zone || '') + '</td><td>' + chip(calendar.status === 'Active' ? 'ok' : 'muted', calendar.status || '') + '</td><td class="cs-sla-help">' + schedule + '</td><td>' + action + '</td></tr>';
            }).join('') : '<tr><td colspan="5">No business calendars yet.</td></tr>';
        }
        var holidayBody = document.getElementById('csSlaHolidayRows');
        if (holidayBody) {
            var holidayHtml = '';
            calendars.forEach(function (calendar) {
                var holidays = detailFor(details, calendar.id).holidays || [];
                holidays.forEach(function (holiday) {
                    var type = parseInt(holiday.is_full_day, 10)
                        ? chip('muted', 'Full day')
                        : chip('warn', String(holiday.start_time || '').substr(0, 5) + ' - ' + String(holiday.end_time || '').substr(0, 5));
                    var action = canManage ? removeForm('<?= site_url('customer-support/sla/holidays') ?>/' + (parseInt(holiday.id, 10) || 0) + '/delete', 'Remove this holiday?') : '';
                    holidayHtml += '<tr><td>' + text(calendar.name || '') + '</td><td>' + text(holiday.holiday_date || '') + '</td><td>' + text(holiday.name || '') + '</td><td>' + type + '</td><td>' + action + '</td></tr>';
                });
            });
            holidayBody.innerHTML = holidayHtml || '<tr><td colspan="5">No holidays configured.</td></tr>';
        }
        var closureBody = document.getElementById('csSlaClosureRows');
        if (closureBody) {
            var closureHtml = '';
            calendars.forEach(function (calendar) {
                (detailFor(details, calendar.id).closures || []).forEach(function (closure) {
                    var action = canManage ? removeForm('<?= site_url('customer-support/sla/closures') ?>/' + (parseInt(closure.id, 10) || 0) + '/delete', 'Remove this non-working period?') : '';
                    closureHtml += '<tr><td>' + text(calendar.name || '') + '</td><td>' + text(closure.name || '') + '</td><td>' + text(closure.starts_at || '') + '</td><td>' + text(closure.ends_at || '') + '</td><td>' + chip(closure.status === 'Active' ? 'ok' : 'muted', closure.status || '') + '</td><td>' + action + '</td></tr>';
                });
            });
            closureBody.innerHTML = closureHtml || '<tr><td colspan="6">No exceptional closures configured.</td></tr>';
        }
        var pauseBody = document.getElementById('csSlaPauseRows');
        if (pauseBody) {
            var pauses = data.slaPauseRules || [];
            pauseBody.innerHTML = pauses.length ? pauses.map(function (rule) {
                var paused = [];
                if (parseInt(rule.pause_first_response, 10)) paused.push('First response');
                if (parseInt(rule.pause_next_response, 10)) paused.push('Next response');
                if (parseInt(rule.pause_resolution, 10)) paused.push('Resolution');
                var action = canEsc ? removeForm('<?= site_url('customer-support/sla/pause-rules') ?>/' + (parseInt(rule.id, 10) || 0) + '/delete', 'Remove this pause rule?') : '';
                return '<tr><td><strong>' + text(rule.ticket_status || '') + '</strong><div class="cs-sla-help">' + text(rule.label || '') + '</div></td><td>' + text(policyName(policies, rule.sla_policy_id)) + '</td><td class="cs-sla-help">' + text(paused.length ? paused.join(', ') : 'Nothing') + '</td><td>' + chip(rule.status === 'Active' ? 'ok' : 'muted', rule.status || '') + '</td><td>' + action + '</td></tr>';
            }).join('') : '<tr><td colspan="5">No pause rules configured.</td></tr>';
        }
        var escalationBody = document.getElementById('csSlaEscalationRows');
        if (escalationBody) {
            var rules = data.slaEscalationRules || [];
            escalationBody.innerHTML = rules.length ? rules.map(function (rule) {
                var actions = ((rule.actions || []).map(function (action) { return String(action.action_type || '').replace(/_/g, ' '); }));
                var remove = canEsc ? removeForm('<?= site_url('customer-support/sla/escalations') ?>/' + (parseInt(rule.id, 10) || 0) + '/delete', 'Remove this escalation rule?') : '';
                return '<tr><td><strong>' + text(rule.name || '') + '</strong><div class="cs-sla-help">' + text(rule.description || '') + '</div></td><td>' + chip(rule.trigger_state === 'BREACHED' ? 'bad' : 'warn', String(rule.trigger_state || '').replace(/_/g, ' ')) + '</td><td>' + text(String(rule.metric || '').replace(/_/g, ' ')) + '</td><td>' + text(policyName(policies, rule.sla_policy_id)) + '</td><td class="cs-sla-help">' + text(actions.length ? actions.join(', ') : 'None') + '</td><td>' + (parseInt(rule.priority_order, 10) || 0) + '</td><td>' + chip(rule.status === 'Active' ? 'ok' : 'muted', rule.status || '') + '</td><td>' + remove + '</td></tr>';
            }).join('') : '<tr><td colspan="8">No escalation rules configured.</td></tr>';
        }
        var reports = data.slaReports || {};
        var compliance = reports.compliance || {};
        if (document.getElementById('csSlaReportTickets')) {
            setText('csSlaReportTickets', compliance.total == null ? '0' : String(compliance.total));
            setText('csSlaReportMet', compliance.met == null ? '0' : String(compliance.met));
            setText('csSlaReportBreached', compliance.breached == null ? '0' : String(compliance.breached));
            setText('csSlaReportProgress', compliance.in_progress == null ? '0' : String(compliance.in_progress));
            setText('csSlaReportCompliance', (compliance.compliance_percent == null ? '0' : compliance.compliance_percent) + '%');
            var first = document.getElementById('csSlaFirstResponse');
            if (first) first.innerHTML = metricRows(reports.firstResponse);
            var resolution = document.getElementById('csSlaResolution');
            if (resolution) resolution.innerHTML = metricRows(reports.resolution);
            var breached = reports.breached || {rows: [], total: 0};
            var title = document.getElementById('csSlaBreachTitle');
            if (title) title.textContent = 'Breached Tickets (' + (breached.total == null ? 0 : breached.total) + ')';
            var breachBody = document.getElementById('csSlaBreachRows');
            if (breachBody) {
                var rows = breached.rows || [];
                breachBody.innerHTML = rows.length ? rows.map(function (row) {
                    var metrics = [];
                    var times = [];
                    if (row.first_response_breached_at) { metrics.push('First response'); times.push(row.first_response_breached_at); }
                    if (parseInt(row.next_response_breach_count, 10)) {
                        metrics.push('Next response (' + parseInt(row.next_response_breach_count, 10) + ')');
                        if (row.next_response_breached_at) times.push(row.next_response_breached_at);
                    }
                    if (row.resolution_breached_at) { metrics.push('Resolution'); times.push(row.resolution_breached_at); }
                    return '<tr><td><a href="<?= site_url('customer-support/tickets') ?>/' + encodeURIComponent(row.ticket_number || '') + '">' + text(row.ticket_number || '') + '</a><div class="cs-sla-help">' + text(row.subject || '') + '</div></td><td>' + text(row.priority || '') + '</td><td>' + text(row.status || '') + '</td><td>' + chip(stateClass[row.sla_state] || 'muted', String(row.sla_state || '').replace(/_/g, ' ')) + '</td><td class="cs-sla-help">' + text(metrics.join(', ')) + '</td><td class="cs-sla-help">' + text(times.join(' / ')) + '</td></tr>';
                }).join('') : '<tr><td colspan="6">No breached tickets for the current filters.</td></tr>';
            }
            var pager = document.getElementById('csSlaBreachPager');
            if (pager) {
                var page = parseInt(reports.page, 10) || 1;
                var pageSize = parseInt(reports.pageSize, 10) || 25;
                var total = parseInt(breached.total, 10) || 0;
                var pages = pageSize > 0 ? Math.ceil(total / pageSize) : 1;
                var params = new URLSearchParams(window.location.search);
                function link(target) {
                    params.set('tab', 'reports');
                    params.set('page', String(target));
                    return '<?= site_url('customer-support/sla') ?>?' + params.toString();
                }
                pager.innerHTML = pages > 1
                    ? (page > 1 ? '<a class="cs-sla-btn secondary" href="' + link(page - 1) + '">Previous</a> ' : '')
                        + '<span class="cs-sla-help">Page ' + page + ' of ' + pages + '</span> '
                        + (page < pages ? '<a class="cs-sla-btn secondary" href="' + link(page + 1) + '">Next</a>' : '')
                    : '';
            }
        }
        var query = new URLSearchParams(window.location.search);
        ['date_from', 'date_to', 'priority', 'sla_state'].forEach(function (name) {
            var field = document.querySelector('form[action*="customer-support/sla"] [name="' + name + '"]');
            if (field && query.get(name)) field.value = query.get(name);
        });
    }
    function fillSelect(name, rows, label) {
        document.querySelectorAll('select[name="' + name + '"]').forEach(function (select) {
            var first = select.querySelector('option');
            var keep = first && (first.value === '0' || first.value === '') ? first.outerHTML : '';
            select.innerHTML = keep;
            (rows || []).forEach(function (row) {
                var option = document.createElement('option');
                option.value = row.id;
                option.textContent = label(row);
                select.appendChild(option);
            });
        });
    }
    fetch(<?= json_encode($csSlaJson) ?>, {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, credentials: 'same-origin'})
        .then(function (response) { return response.json().then(function (body) { return {ok: response.ok, body: body}; }); })
        .then(function (result) {
            if (!result.ok || !result.body || !result.body.success || !result.body.data) {
                fail((result.body && result.body.message) || 'Unable to load SLA.');
                return;
            }
            var data = result.body.data;
            var compliance = (data.slaOverview && data.slaOverview.compliance) || {};
            setText('csSlaTracked', compliance.total == null ? '0' : String(compliance.total));
            setText('csSlaMet', compliance.met == null ? '0' : String(compliance.met));
            setText('csSlaBreached', compliance.breached == null ? '0' : String(compliance.breached));
            setText('csSlaCompliance', (compliance.compliance_percent == null ? '0' : compliance.compliance_percent) + '%');
            var policies = data.slaPolicies || [];
            var labels = data.slaPolicyScopeLabels || {};
            var rows = document.getElementById('csSlaPolicyRows');
            var csrf = document.getElementById('csSlaCsrf') ? document.getElementById('csSlaCsrf').innerHTML : '';
            if (rows) {
                rows.innerHTML = policies.length ? policies.map(function (policy) {
                    var id = parseInt(policy.id, 10) || 0;
                    var settings = policy.settings || {};
                    var targets = policy.targets || {};
                    function minutes(metric) {
                        var row = targets[metric] || {};
                        return formatMinutes(row.target_minutes);
                    }
                    var timing = settings.timing_mode === 'BUSINESS_HOURS' ? 'Business hours' : '24x7';
                    var action = data.slaCanManage && id > 0
                        ? '<form method="post" action="<?= site_url('customer-support/sla/policies') ?>/' + id + '/delete" onsubmit="return confirm(\'Deactivate this SLA policy? Existing ticket SLA records are preserved.\');">' + csrf + '<button class="cs-sla-btn danger" type="submit">Deactivate</button></form>'
                        : '';
                    return '<tr><td><strong>' + text(policy.name || '') + '</strong></td><td><span class="cs-sla-chip ' + (policy.status === 'Active' ? 'ok' : 'muted') + '">' + text(policy.status || '') + '</span></td><td>' + text(timing) + '</td><td class="cs-sla-help">' + text(labels[id] || labels[String(id)] || '-') + '</td><td>' + text(minutes('FIRST_RESPONSE')) + '</td><td>' + text(minutes('NEXT_RESPONSE')) + '</td><td>' + text(minutes('RESOLUTION')) + '</td><td>' + text(settings.priority_order == null ? 100 : settings.priority_order) + '</td><td>' + action + '</td></tr>';
                }).join('') : '<tr><td colspan="9">No SLA policies are configured yet.</td></tr>';
            }
            var policySelect = document.querySelector('form[action*="policies/save"] select[name="id"]');
            if (policySelect) {
                policySelect.innerHTML = '<option value="0">Create new policy</option>';
                policies.forEach(function (policy) {
                    var option = document.createElement('option');
                    option.value = policy.id;
                    option.textContent = policy.name || ('Policy ' + policy.id);
                    policySelect.appendChild(option);
                });
            }
            fillSelect('business_calendar_id', data.slaCalendars || [], function (row) { return (row.name || 'Calendar') + ' (' + (row.time_zone || '') + ')'; });
            fillSelect('calendar_id', data.slaCalendars || [], function (row) { return row.name || ('Calendar ' + row.id); });
            fillSelect('scope_product[]', data.slaProducts || [], function (row) { return row.product_name || row.name || ('#' + row.id); });
            fillSelect('scope_team[]', data.slaTeams || [], function (row) { return row.name || ('#' + row.id); });
            fillSelect('scope_customer_company[]', data.slaCompanies || [], function (row) { return row.name || ('#' + row.id); });
            fillSelect('scope_customer[]', data.slaCustomers || [], function (row) { return row.name || ('#' + row.id); });
            fillSelect('product_id', data.slaProducts || [], function (row) { return row.product_name || row.name || ('#' + row.id); });
            fillSelect('team_id', data.slaTeams || [], function (row) { return row.name || ('#' + row.id); });
            fillSelect('customer_company_id', data.slaCompanies || [], function (row) { return row.name || ('#' + row.id); });
            fillSelect('sla_policy_id', policies, function (row) { return row.name || ('Policy ' + row.id); });
            document.querySelectorAll('form[action*="calendars/save"] select[name="id"]').forEach(function (select) {
                select.innerHTML = '<option value="0">Create new calendar</option>';
                (data.slaCalendars || []).forEach(function (row) {
                    var option = document.createElement('option');
                    option.value = row.id;
                    option.textContent = row.name || ('Calendar ' + row.id);
                    select.appendChild(option);
                });
            });
            bindSlaRest(data, policies, csrf);
        })
        .catch(function () { fail('Unable to load SLA.'); });
})();
</script>
<?php endif; ?>
