<?php
$csAutoJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
$tab = isset($automationTab) ? (string) $automationTab : 'rules';
if ($csAutoJson !== '') {
    $csAutoQuery = parse_url($csAutoJson, PHP_URL_QUERY);
    $csAutoParams = array();
    if (is_string($csAutoQuery)) {
        parse_str($csAutoQuery, $csAutoParams);
    }
    if (isset($csAutoParams['tab']) && in_array($csAutoParams['tab'], array('rules', 'macros', 'history', 'views'), true)) {
        $tab = $csAutoParams['tab'];
    }
}
$rules = isset($automationRules) && is_array($automationRules) ? $automationRules : array();
$runs = isset($automationRuns) && is_array($automationRuns) ? $automationRuns : array();
$events = isset($automationEvents) && is_array($automationEvents) ? $automationEvents : array();
$fields = isset($automationFields) && is_array($automationFields) ? $automationFields : array();
$operators = isset($automationOperators) && is_array($automationOperators) ? $automationOperators : array();
$actionTypes = isset($automationActionTypes) && is_array($automationActionTypes) ? $automationActionTypes : array();
$macros = isset($macros) && is_array($macros) ? $macros : array();
$savedViews = isset($savedViews) && is_array($savedViews) ? $savedViews : array();
$auth = isset($authorization['permissions']) && is_array($authorization['permissions']) ? $authorization['permissions'] : array();
$canAll = !empty($authorization['permissions']['__all__']);
$can = function ($key) use ($auth, $canAll) {
    return $canAll || !empty($auth[$key]);
};
$success = isset($customer_support_success) ? $customer_support_success : session()->getFlashdata('customer_support_success');
$error = isset($customer_support_error) ? $customer_support_error : session()->getFlashdata('customer_support_error');
$catalog = isset($automationCatalog) && is_array($automationCatalog) ? $automationCatalog : array();
$ruleDetails = isset($automationRuleDetails) && is_array($automationRuleDetails) ? $automationRuleDetails : array();
$detailById = array();
foreach ($ruleDetails as $detailRow) {
    if (!empty($detailRow['id'])) {
        $detailById[(int) $detailRow['id']] = $detailRow;
    }
}
$eventLabels = array(
    'ticket.created' => 'Ticket Created',
    'ticket.status_changed' => 'Ticket Status Changed',
    'ticket.priority_changed' => 'Ticket Priority Changed',
    'ticket.assigned' => 'Ticket Assigned',
    'ticket.reassigned' => 'Ticket Reassigned',
    'ticket.unassigned' => 'Ticket Unassigned',
    'ticket.customer_replied' => 'Customer Replied',
    'ticket.agent_replied' => 'Agent Replied',
    'time.unresolved_hours' => 'Unresolved For Hours',
    'time.pending_customer_hours' => 'Pending Customer For Hours',
    'time.no_agent_reply_hours' => 'No Agent Reply For Hours',
    'time.sla_breached' => 'Resolution Time Passed',
    'sla.at_risk' => 'SLA At Risk',
    'sla.breached' => 'SLA Breached',
    'sla.paused' => 'SLA Paused',
    'sla.resumed' => 'SLA Resumed',
    'sla.completed' => 'SLA Completed',
    'sla.first_response_breached' => 'First Response Breached',
    'sla.next_response_breached' => 'Next Response Breached',
    'sla.resolution_breached' => 'Resolution Breached',
    'csat.survey_created' => 'CSAT Survey Created',
    'csat.survey_submitted' => 'CSAT Survey Submitted',
    'csat.low_rating' => 'CSAT Low Rating',
    'csat.positive_rating' => 'CSAT Positive Rating',
    'csat.expired' => 'CSAT Expired'
);
$fieldLabels = array(
    'status' => 'Status', 'priority' => 'Priority', 'source' => 'Source', 'product_id' => 'Product',
    'team_id' => 'Team', 'assigned_person_id' => 'Assigned Agent', 'customer_id' => 'Customer',
    'customer_company_id' => 'Customer Company', 'category' => 'Category', 'subcategory' => 'Subcategory',
    'created_age_hours' => 'Ticket Age (hours)', 'updated_age_hours' => 'Updated Age (hours)',
    'sla_state' => 'SLA Status', 'rating' => 'CSAT Rating', 'csat_classification' => 'CSAT Classification',
    'source_module' => 'Source Module', 'record_type' => 'Record Type'
);
$operatorLabels = array(
    'equals' => 'Equals', 'not_equals' => 'Not Equals', 'in' => 'In', 'not_in' => 'Not In',
    'contains' => 'Contains', 'not_contains' => 'Not Contains', 'is_empty' => 'Is Empty',
    'is_not_empty' => 'Is Not Empty', 'greater_than' => 'Greater Than', 'less_than' => 'Less Than'
);
$actionLabels = array(
    'assign_team' => 'Assign Team', 'assign_agent' => 'Assign Agent', 'auto_assign' => 'Auto-assign Agent', 'escalate_to_team' => 'Escalate to Team',
    'change_status' => 'Change Status', 'change_priority' => 'Change Priority',
    'add_internal_note' => 'Add Internal Note', 'add_kb_suggestion_note' => 'Add Knowledge Base Suggestion',
    'send_notification' => 'Send Notification'
);
$lookupName = function ($list, $id) {
    foreach ($list as $item) {
        if ((string) (isset($item['id']) ? $item['id'] : '') === (string) $id) {
            return isset($item['name']) ? (string) $item['name'] : (isset($item['title']) ? (string) $item['title'] : (string) $id);
        }
    }
    return (string) $id;
};
?>
<style>
.cs-auto-wrap{max-width:100%}
.cs-auto-head{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;margin-bottom:14px}
.cs-auto-title{margin:0;font-size:1.45rem;color:var(--cs-text)}
.cs-auto-sub{color:var(--cs-text-muted);font-size:.92rem;margin-top:4px}
.cs-auto-tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}
.cs-auto-tab{display:inline-block;padding:8px 12px;border-radius:999px;background:#dfe5ee;color:#334155;text-decoration:none;font-size:.86rem;font-weight:600}
.cs-auto-tab.active{background:var(--cs-brand);color:#fff}
.cs-auto-card{background:var(--cs-surface);border:1px solid #dfe5ee;border-radius:16px;padding:16px;margin-bottom:14px}
.cs-auto-grid{display:grid;grid-template-columns:1.2fr .8fr;gap:14px}
@media (max-width:980px){.cs-auto-grid{grid-template-columns:1fr}}
.cs-auto-table{width:100%;border-collapse:collapse;font-size:.9rem}
.cs-auto-table-wrap{overflow-x:auto;max-width:100%}
.cs-auto-table th,.cs-auto-table td{padding:10px 8px;border-bottom:1px solid #dfe5ee;text-align:left;vertical-align:top}
.cs-auto-table th{color:var(--cs-text-muted);font-size:.78rem;text-transform:uppercase;letter-spacing:.04em}
.cs-auto-field{margin-bottom:10px}
.cs-auto-field label{display:block;font-size:.82rem;color:var(--cs-text-muted);margin-bottom:4px}
.cs-auto-field input,.cs-auto-field select,.cs-auto-field textarea{width:100%;padding:9px 10px;border:1px solid #cbd5e1;border-radius:12px;font:inherit}
.cs-auto-btn{display:inline-block;border:0;border-radius:12px;padding:9px 12px;background:var(--cs-brand);color:#fff;font-weight:600;cursor:pointer;text-decoration:none}
.cs-auto-btn.secondary{background:#dfe5ee;color:var(--cs-text)}
.cs-auto-btn.danger{background:#dc2626}
.cs-auto-alert{padding:10px 12px;border-radius:12px;margin-bottom:12px}
.cs-auto-alert.ok{background:#ecfdf5;color:#065f46}
.cs-auto-alert.err{background:#fef2f2;color:#991b1b}
.cs-auto-help{font-size:.82rem;color:var(--cs-text-muted);line-height:1.5}
.cs-badge{display:inline-block;padding:2px 8px;border-radius:999px;background:#dfe5ee;font-size:.75rem}
.cs-badge.on{background:#dcfce7;color:#166534}
.cs-badge.off{background:#fee2e2;color:#991b1b}
.cs-arb{display:grid;grid-template-columns:minmax(0,1fr) 420px;gap:16px;align-items:start}
.cs-arb-panel{display:flex;flex-direction:column;border:1px solid var(--cs-border);border-radius:8px;background:var(--cs-surface);box-shadow:var(--cs-shadow-sm);overflow:hidden}
.cs-arb-panel.editor{position:sticky;top:12px;max-height:calc(100vh - 24px)}
.cs-arb-panel.editor .cs-arb-scroll{flex:1}
.cs-arb-head{display:flex;justify-content:space-between;gap:12px;align-items:center;padding:16px 16px 12px}
.cs-arb-foot{display:flex;justify-content:flex-end;gap:8px;align-items:center;padding:12px 16px;border-top:1px solid var(--cs-border);background:var(--cs-surface)}
.cs-arb-scroll{overflow:auto;min-height:0}
.cs-arb-title{display:flex;align-items:flex-start;gap:12px;min-width:0}
.cs-arb-title h2{margin:0;font-size:15px;line-height:1.2;color:var(--cs-text)}
.cs-arb-icon{width:36px;height:36px;flex:0 0 36px;display:grid;place-items:center;border-radius:10px;background:color-mix(in srgb,var(--cs-brand) 16%,var(--cs-surface));color:var(--cs-brand)}
.cs-arb-icon svg,.cs-arb-mini-icon svg{display:block;width:18px;height:18px}
.cs-arb-mini-icon{width:32px;height:32px;flex:0 0 32px;display:grid;place-items:center;border-radius:8px;background:color-mix(in srgb,#2563eb 12%,var(--cs-surface));color:#2563eb}
.cs-arb-mini-icon.green{background:color-mix(in srgb,var(--cs-success) 14%,var(--cs-surface));color:var(--cs-success)}
.cs-arb-mini-icon.amber{background:color-mix(in srgb,var(--cs-warning) 16%,var(--cs-surface));color:var(--cs-warning)}
.cs-arb-mini-icon.purple{background:color-mix(in srgb,#7c3aed 14%,var(--cs-surface));color:#7c3aed}
.cs-arb-tools{display:flex;gap:12px;align-items:center;flex:0 1 auto;flex-wrap:wrap;justify-content:flex-end}
.cs-arb-search{position:relative;display:block;height:36px}
.cs-arb-search svg{position:absolute;left:10px;top:0;bottom:0;margin:auto 0;width:16px;height:16px;color:var(--cs-text-muted);pointer-events:none}
.cs-arb-search input{display:block;width:220px;height:36px;margin:0;padding:0 12px 0 34px;line-height:20px}
.cs-arb-search input::-webkit-search-decoration,.cs-arb-search input::-webkit-search-cancel-button,.cs-arb-search input::-webkit-search-results-button{appearance:none}
.cs-arb-tools select{width:148px;height:36px}
.cs-arb-tools .cs-auto-btn{height:36px;display:inline-flex;align-items:center;justify-content:center;border-radius:6px;padding:0 14px;line-height:1;white-space:nowrap}
.cs-arb-tools input,.cs-arb-tools select,.cs-arb-field input,.cs-arb-field select,.cs-arb-field textarea,.cs-arb-row select,.cs-arb-row input,.cs-arb-action-control select,.cs-arb-action-control input,.cs-arb-action-control textarea{height:36px;box-sizing:border-box;border:1px solid var(--cs-border);border-radius:6px;background:var(--cs-surface);color:var(--cs-text);padding:0 10px;font:13px/34px inherit}
.cs-arb-field textarea,.cs-arb-action-control textarea{height:auto;min-height:72px;padding:8px 10px;line-height:1.45}
.cs-arb-table-wrap{overflow:auto}
.cs-arb-table{width:100%;border-collapse:collapse;font-size:13px}
.cs-arb-table th{padding:10px 12px;background:color-mix(in srgb,var(--cs-text) 4%,var(--cs-surface));border-top:1px solid var(--cs-border);border-bottom:1px solid var(--cs-border);color:var(--cs-text-muted);font-size:11px;font-weight:700;letter-spacing:.04em;text-align:left}
.cs-arb-table td{padding:14px 12px;border-bottom:1px solid var(--cs-border);vertical-align:top;color:var(--cs-text)}
.cs-arb-table td strong{display:block;font-size:13.5px}
.cs-arb-event{display:inline-block;max-width:88px;line-height:1.35}
.cs-arb-chip{display:inline-flex;align-items:center;margin:0 4px 4px 0;padding:3px 8px;border:1px solid var(--cs-border);border-radius:999px;background:color-mix(in srgb,var(--cs-text) 4%,var(--cs-surface));font-size:11.5px;line-height:1.3}
.cs-arb-stack{display:block;line-height:1.45}
.cs-arb-block{margin:0 16px 12px;padding:14px;border:1px solid var(--cs-border);border-radius:8px}
.cs-arb-block-title{display:flex;align-items:center;gap:8px;margin:0 0 12px;font-size:13.5px;font-weight:750}
.cs-arb-num{width:22px;height:22px;flex:0 0 22px;display:grid;place-items:center;border-radius:999px;font-size:12px;font-weight:750;color:#fff}
.cs-arb-num.n1{background:#3b82f6}
.cs-arb-num.n2{background:#7c3aed}
.cs-arb-num.n3{background:#0f766e}
.cs-arb-num.n4{background:#2563eb}
.cs-arb-field input,.cs-arb-field select,.cs-arb-field textarea,.cs-arb-row select,.cs-arb-row input,.cs-arb-action-control select,.cs-arb-action-control input,.cs-arb-action-control textarea{width:100%}
.cs-arb-field{display:flex;flex-direction:column;gap:6px;margin-bottom:12px}
.cs-arb-field label{font-size:12.5px;font-weight:650;color:var(--cs-text)}
.cs-req{color:var(--cs-danger,#dc2626)}
.cs-arb-row{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(0,1fr) minmax(0,1.15fr) 36px;gap:10px;align-items:center;margin-bottom:10px}
.cs-arb-links{display:flex;flex-wrap:wrap;gap:14px;align-items:center;margin-top:6px}
.cs-arb-links .cs-arb-link{margin:0;height:32px}
.cs-arb-action{display:grid;grid-template-columns:36px minmax(0,1fr) minmax(150px,200px) auto;gap:12px;align-items:center;margin-bottom:10px;padding:12px;border:1px solid var(--cs-border);border-radius:8px}
.cs-arb-action-copy{min-width:0}
.cs-arb-action-copy strong{display:block;font-size:13.5px;line-height:1.3}
.cs-arb-action-copy .cs-arb-note{display:block;margin:2px 0 0}
.cs-arb-action-control{display:flex;flex-direction:column;gap:6px;min-width:0}
.cs-arb-action-side{display:flex;align-items:center;gap:6px}
.cs-arb-reorder{display:flex;flex-direction:column;gap:4px}
.cs-arb-iconbtn,.cs-arb-edit,.cs-arb-more summary{height:36px;border:1px solid var(--cs-border);border-radius:6px;background:var(--cs-surface);color:var(--cs-text);cursor:pointer}
.cs-arb-iconbtn{width:36px;display:grid;place-items:center;padding:0}
.cs-arb-reorder .cs-arb-iconbtn{width:28px;height:28px}
.cs-arb-iconbtn svg{width:15px;height:15px;display:block}
.cs-arb-edit{padding:0 12px;font:600 12.5px inherit}
.cs-arb-row-actions{display:flex;gap:6px;align-items:center;justify-content:flex-end}
.cs-arb-link{display:inline-flex;align-items:center;gap:6px;margin:0;padding:0;border:0;background:transparent;color:var(--cs-brand);font:650 13px inherit;cursor:pointer}
.cs-arb-more{position:relative}
.cs-arb-more summary{list-style:none;width:32px;padding:0;display:grid;place-items:center}
.cs-arb-add summary{display:inline-flex;align-items:center;gap:6px;width:auto;height:auto;border:0;background:transparent;color:var(--cs-brand);font:650 13px inherit}
.cs-arb-more summary::-webkit-details-marker{display:none}
.cs-arb-menu{position:absolute;right:0;z-index:8;min-width:190px;padding:6px;background:var(--cs-surface);border:1px solid var(--cs-border);border-radius:8px;box-shadow:var(--cs-shadow-sm)}
.cs-arb-menu button{display:block;width:100%;margin:2px 0;text-align:left}
.cs-arb-note{display:block;margin:4px 0 0;color:var(--cs-text-muted);font-size:12px;line-height:1.45}
.cs-arb-or{margin:2px 0 10px;font-size:11px;font-weight:750;letter-spacing:.04em;color:var(--cs-text-muted)}
.cs-arb-enable{display:flex;gap:10px;align-items:flex-start;margin:4px 16px 14px;padding:12px 14px;border:1px solid var(--cs-border);border-radius:8px}
.cs-arb-enable input{width:16px;height:16px;margin:2px 0 0;flex:0 0 16px}
.cs-arb-enable>span{display:flex;flex-direction:column;gap:2px;min-width:0}
.cs-arb-enable .cs-arb-note{margin:0}
details.cs-arb-block>summary{font-weight:750;cursor:pointer}
.cs-arb-json{margin:8px 0;white-space:pre-wrap;font-size:11px;line-height:1.45;background:color-mix(in srgb,var(--cs-text) 4%,var(--cs-surface));border:1px solid var(--cs-border);border-radius:6px;padding:10px}
.cs-arb-mini{display:block;width:100%;height:32px;margin:2px 0;padding:0 8px;border:0;border-radius:6px;background:transparent;color:var(--cs-text);text-align:left;cursor:pointer}
.cs-arb-mini:hover{background:color-mix(in srgb,var(--cs-text) 6%,var(--cs-surface))}
.cs-arb-add .cs-auto-btn,.cs-arb-foot .cs-auto-btn{height:36px;border-radius:6px;padding:0 14px}
.cs-arb-foot .cs-auto-btn.secondary{border:1px solid var(--cs-border);background:var(--cs-surface);color:var(--cs-text)}
@media(max-width:1100px){.cs-arb{grid-template-columns:1fr}.cs-arb-panel.editor{position:static;max-height:none}.cs-arb-head{flex-wrap:wrap;align-items:flex-start}.cs-arb-tools{width:100%;justify-content:flex-start}.cs-arb-search input{width:100%;max-width:280px}}
@media(max-width:720px){.cs-arb-tools,.cs-arb-search,.cs-arb-search input,.cs-arb-tools select,.cs-arb-tools .cs-auto-btn{width:100%;max-width:none}.cs-arb-row,.cs-arb-action{display:flex;flex-direction:column;align-items:stretch}.cs-arb-action-side{justify-content:flex-end}}
</style>

<div class="cs-auto-wrap">
    <div class="cs-auto-head">
        <div>
            <h1 class="cs-auto-title">Automation</h1>
            <div class="cs-auto-sub"><?= $tab === 'rules' ? 'Automatically perform actions when specific events occur in Customer Support.' : 'Rules, macros, execution history and saved ticket views for the central support workspace.' ?></div>
        </div>
        <?php if ($can('automation.run')): ?>
            <form method="post" action="<?= site_url('customer-support/automation/worker/run') ?>">
                <?= csrf_field() ?>
                <button class="cs-auto-btn secondary" type="submit">Run Time Worker</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if ($success): ?><div class="cs-auto-alert ok"><?= esc($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="cs-auto-alert err"><?= esc($error) ?></div><?php endif; ?>

    <div class="cs-auto-tabs">
        <?php if ($can('automation.view')): ?><a class="cs-auto-tab <?= $tab==='rules'?'active':'' ?>" href="<?= site_url('customer-support/automation?tab=rules') ?>">Rules</a><?php endif; ?>
        <?php if ($can('macro.view')): ?><a class="cs-auto-tab <?= $tab==='macros'?'active':'' ?>" href="<?= site_url('customer-support/automation?tab=macros') ?>">Macros</a><?php endif; ?>
        <?php if ($can('automation.view')): ?><a class="cs-auto-tab <?= $tab==='history'?'active':'' ?>" href="<?= site_url('customer-support/automation?tab=history') ?>">Execution History</a><?php endif; ?>
        <?php if ($can('saved_view.view')): ?><a class="cs-auto-tab <?= $tab==='views'?'active':'' ?>" href="<?= site_url('customer-support/automation?tab=views') ?>">Saved Views</a><?php endif; ?>
    </div>

    <?php if ($tab === 'rules' && $can('automation.view')): ?>
        <?php
        $workflowIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="6" r="2"/><circle cx="18" cy="12" r="2"/><circle cx="6" cy="18" r="2"/><path d="M8 6h4a4 4 0 0 1 4 4v0M8 18h4a4 4 0 0 0 4-4"/></svg>';
        ?>
        <div class="cs-arb">
            <section class="cs-arb-panel">
                <div class="cs-arb-head">
                    <div class="cs-arb-title">
                        <span class="cs-arb-icon"><?= $workflowIcon ?></span>
                        <div>
                            <h2>Active Rules</h2>
                            <p class="cs-arb-note">Manage automation rules for ticket routing, assignments and notifications.</p>
                        </div>
                    </div>
                    <div class="cs-arb-tools">
                        <label class="cs-arb-search">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                            <input id="csArbSearch" type="search" placeholder="Search rules..." aria-label="Search rules">
                        </label>
                        <select id="csArbStatusFilter" aria-label="Filter by status">
                            <option value="">All statuses</option>
                            <option value="enabled">Enabled</option>
                            <option value="disabled">Disabled</option>
                        </select>
                        <?php if ($can('automation.manage')): ?>
                            <button class="cs-auto-btn" type="button" id="csArbAdd">+ Add Rule</button>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="cs-arb-table-wrap">
                    <table class="cs-arb-table" data-cs-module="automation">
                        <thead><tr><th>Name</th><th>Event</th><th>Conditions</th><th>Actions</th><th title="Lower numbers run first.">Priority</th><th>Status</th><th></th></tr></thead>
                        <tbody id="csArbRows">
                        <?php if ($csAutoJson !== ''): ?>
                            <tr><td colspan="7">Loading rules...</td></tr>
                        <?php elseif (empty($rules)): ?>
                            <tr><td colspan="7">No automation rules yet.</td></tr>
                        <?php else: foreach ($rules as $rule): ?>
                            <?php
                            $rid = (int) $rule['id'];
                            $detail = isset($detailById[$rid]) ? $detailById[$rid] : array('conditions' => array(), 'actions' => array());
                            $condBits = array();
                            foreach ((isset($detail['conditions']) ? $detail['conditions'] : array()) as $condition) {
                                $fieldKey = isset($condition['field_name']) ? (string) $condition['field_name'] : '';
                                $value = isset($condition['comparison_value']) ? (string) $condition['comparison_value'] : '';
                                if ($fieldKey === 'product_id') {
                                    $value = $lookupName(isset($catalog['products']) ? $catalog['products'] : array(), $value);
                                } elseif ($fieldKey === 'team_id') {
                                    $value = $lookupName(isset($catalog['teams']) ? $catalog['teams'] : array(), $value);
                                }
                                $opKey = isset($condition['operator']) ? (string) $condition['operator'] : '';
                                $opShort = $opKey === 'equals' ? '=' : ($opKey === 'not_equals' ? '!=' : (isset($operatorLabels[$opKey]) ? $operatorLabels[$opKey] : $opKey));
                                $condBits[] = (isset($fieldLabels[$fieldKey]) ? $fieldLabels[$fieldKey] : $fieldKey)
                                    . ' ' . $opShort
                                    . ($value !== '' ? ' ' . $value : '');
                            }
                            $actionBits = array();
                            foreach ((isset($detail['actions']) ? $detail['actions'] : array()) as $action) {
                                $typeKey = isset($action['action_type']) ? (string) $action['action_type'] : '';
                                $decoded = json_decode(isset($action['action_value']) ? (string) $action['action_value'] : '', true);
                                $label = isset($actionLabels[$typeKey]) ? $actionLabels[$typeKey] : $typeKey;
                                if (is_array($decoded) && !empty($decoded['team_id'])) {
                                    $label .= ' · ' . $lookupName(isset($catalog['teams']) ? $catalog['teams'] : array(), $decoded['team_id']);
                                }
                                $actionBits[] = $label;
                            }
                            $eventKey = isset($rule['event']) ? (string) $rule['event'] : '';
                            ?>
                            <tr data-rule-id="<?= $rid ?>" data-enabled="<?= !empty($rule['enabled']) ? 'enabled' : 'disabled' ?>" data-search="<?= esc(strtolower((isset($rule['name']) ? $rule['name'] : '') . ' ' . $eventKey . ' ' . implode(' ', $condBits) . ' ' . implode(' ', $actionBits)), 'attr') ?>">
                                <td><strong><?= esc($rule['name']) ?></strong><div class="cs-arb-note"><?= esc(isset($rule['description']) ? $rule['description'] : '') ?></div></td>
                                <td><span class="cs-arb-event"><?php
                                    $eventLabel = isset($eventLabels[$eventKey]) ? $eventLabels[$eventKey] : $eventKey;
                                    $eventParts = explode(' ', $eventLabel, 2);
                                    echo esc($eventParts[0]);
                                    if (isset($eventParts[1])) {
                                        echo '<br>' . esc($eventParts[1]);
                                    }
                                ?></span></td>
                                <td>
                                    <?php if (empty($condBits)): ?>
                                        <span class="cs-arb-chip">Any ticket</span>
                                    <?php else: foreach (array_slice($condBits, 0, 3) as $chip): ?>
                                        <span class="cs-arb-chip"><?= esc($chip) ?></span>
                                    <?php endforeach; endif; ?>
                                    <div class="cs-arb-note"><?= count($condBits) === 1 ? '1 condition' : count($condBits) . ' conditions' ?></div>
                                </td>
                                <td>
                                    <?php if (empty($actionBits)): ?>
                                        <span class="cs-arb-note">None</span>
                                    <?php else: foreach ($actionBits as $actionBit): ?>
                                        <span class="cs-arb-stack"><?= esc($actionBit) ?></span>
                                    <?php endforeach; endif; ?>
                                    <div class="cs-arb-note"><?= count($actionBits) === 1 ? '1 action' : count($actionBits) . ' actions' ?></div>
                                </td>
                                <td title="Lower numbers run first."><?= (int) $rule['priority'] ?></td>
                                <td><span class="cs-badge <?= !empty($rule['enabled']) ? 'on' : 'off' ?>"><?= !empty($rule['enabled']) ? 'Enabled' : 'Disabled' ?></span></td>
                                <td>
                                    <?php if ($can('automation.manage')): ?>
                                        <div class="cs-arb-row-actions">
                                        <button class="cs-arb-edit" type="button" data-edit="<?= $rid ?>">Edit</button>
                                        <details class="cs-arb-more">
                                            <summary aria-label="More rule actions"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="6" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="18" cy="12" r="1"/></svg></summary>
                                            <div class="cs-arb-menu">
                                                <form method="post" action="<?= site_url('customer-support/automation/rules/' . $rid . '/duplicate') ?>"><?= csrf_field() ?><button class="cs-arb-mini" type="submit">Duplicate</button></form>
                                                <form method="post" action="<?= site_url('customer-support/automation/rules/' . $rid . '/toggle') ?>"><?= csrf_field() ?><input type="hidden" name="enabled" value="<?= !empty($rule['enabled']) ? '0' : '1' ?>"><button class="cs-arb-mini" type="submit"><?= !empty($rule['enabled']) ? 'Disable' : 'Enable' ?></button></form>
                                                <button class="cs-arb-mini" type="button" data-edit="<?= $rid ?>">View Details</button>
                                                <form method="post" action="<?= site_url('customer-support/automation/rules/' . $rid . '/preview') ?>" class="cs-arb-preview"><?= csrf_field() ?><input name="ticket_number" placeholder="Ticket number" required><button class="cs-arb-mini" type="submit">Test Rule</button></form>
                                                <form method="post" action="<?= site_url('customer-support/automation/rules/' . $rid . '/delete') ?>" onsubmit="return confirm('Delete this automation rule? Ticket history is kept.');"><?= csrf_field() ?><button class="cs-arb-mini" type="submit">Delete</button></form>
                                            </div>
                                        </details>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                    <p class="cs-arb-note" id="csArbPreviewResult" style="padding:0 16px 12px"></p>
                </div>
            </section>
            <section class="cs-arb-panel editor">
                <div class="cs-arb-head">
                    <div class="cs-arb-title">
                        <span class="cs-arb-icon"><?= $workflowIcon ?></span>
                        <div>
                            <h2 id="csArbEditorTitle">Create Automation Rule</h2>
                            <p class="cs-arb-note" id="csArbEditorSub">Define when a rule should run and what actions to perform.</p>
                        </div>
                    </div>
                </div>
                <form method="post" action="<?= site_url('customer-support/automation/rules/save') ?>" id="csArbForm" class="cs-arb-scroll">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" id="csArbId" value="0">
                    <input type="hidden" name="conditions_json" id="csArbConditions">
                    <input type="hidden" name="actions_json" id="csArbActions">
                    <div class="cs-arb-block">
                        <div class="cs-arb-block-title"><span class="cs-arb-num n1">1</span> Basic Automation</div>
                        <div class="cs-arb-field"><label for="csArbName">Rule Name <span class="cs-req">*</span></label><input id="csArbName" name="name" required placeholder="High priority to Support team" <?= $can('automation.manage') ? '' : 'disabled' ?>></div>
                        <div class="cs-arb-field"><label for="csArbDescription">Description</label><textarea id="csArbDescription" name="description" rows="2" placeholder="Route high priority tickets to the support team and add an internal note." <?= $can('automation.manage') ? '' : 'disabled' ?>></textarea></div>
                        <div class="cs-arb-field"><label for="csArbPriority">Priority</label><input id="csArbPriority" name="priority" type="number" min="0" max="9999" value="100" required <?= $can('automation.manage') ? '' : 'disabled' ?>><span class="cs-arb-note">Rules with lower numbers run first.</span></div>
                    </div>
                    <div class="cs-arb-block">
                        <div class="cs-arb-block-title"><span class="cs-arb-num n2">2</span> When should this rule run?</div>
                        <div class="cs-arb-field">
                            <label for="csArbEvent">Event <span class="cs-req">*</span></label>
                            <select id="csArbEvent" name="event" required <?= $can('automation.manage') ? '' : 'disabled' ?>>
                                <?php foreach ($events as $event): ?>
                                    <option value="<?= esc($event, 'attr') ?>"><?= esc(isset($eventLabels[$event]) ? $eventLabels[$event] : $event) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <span class="cs-arb-note" id="csArbEventHelp"></span>
                        </div>
                    </div>
                    <div class="cs-arb-block">
                        <div class="cs-arb-block-title"><span class="cs-arb-num n3">3</span> Conditions (All must match)</div>
                        <div id="csArbConditionList"></div>
                        <?php if ($can('automation.manage')): ?>
                            <div class="cs-arb-links">
                                <button class="cs-arb-link" type="button" id="csArbAddCondition"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg> Add Condition</button>
                                <button class="cs-arb-link" type="button" id="csArbAddGroup">OR group</button>
                            </div>
                        <?php endif; ?>
                        <p class="cs-arb-note" id="csArbUnsupported" hidden>This rule has a condition or action the visual builder cannot edit safely. Save is blocked so the stored rule is not rewritten.</p>
                    </div>
                    <div class="cs-arb-block">
                        <div class="cs-arb-block-title"><span class="cs-arb-num n4">4</span> Actions (Perform these tasks)</div>
                        <div id="csArbActionList"></div>
                        <?php if ($can('automation.manage')): ?>
                            <details class="cs-arb-more cs-arb-add">
                                <summary class="cs-arb-link" style="width:auto;height:auto;border:0">+ Add Action</summary>
                                <div class="cs-arb-menu">
                                    <?php foreach ($actionTypes as $actionType): ?>
                                        <button class="cs-arb-mini" type="button" data-add-action="<?= esc($actionType, 'attr') ?>"><?= esc(isset($actionLabels[$actionType]) ? $actionLabels[$actionType] : $actionType) ?></button>
                                    <?php endforeach; ?>
                                </div>
                            </details>
                        <?php endif; ?>
                    </div>
                    <label class="cs-arb-enable"><input type="checkbox" name="enabled" id="csArbEnabled" value="1" checked <?= $can('automation.manage') ? '' : 'disabled' ?>><span><strong>Enable this rule</strong><span class="cs-arb-note">Disabled rules will not be executed.</span></span></label>
                    <details class="cs-arb-block">
                        <summary>Advanced — View JSON</summary>
                        <p class="cs-arb-note">Read-only copy of the structures that will be saved.</p>
                        <pre class="cs-arb-json" id="csArbJsonConditions"></pre>
                        <pre class="cs-arb-json" id="csArbJsonActions"></pre>
                        <button class="cs-arb-link" type="button" id="csArbCopy">Copy</button>
                    </details>
                </form>
                <div class="cs-arb-foot">
                    <button class="cs-auto-btn secondary" type="button" id="csArbCancel">Cancel</button>
                    <?php if ($can('automation.manage')): ?>
                        <button class="cs-auto-btn" type="button" id="csArbSave">Save Rule</button>
                    <?php endif; ?>
                </div>
            </section>
        </div>
        <script type="application/json" id="csArbData"><?= json_encode(array(
            'rules' => array_values($detailById),
            'fields' => $fields,
            'operators' => $operators,
            'actions' => $actionTypes,
            'fieldLabels' => $fieldLabels,
            'operatorLabels' => $operatorLabels,
            'actionLabels' => $actionLabels,
            'eventHelp' => array(
                'ticket.created' => 'The rule will run when a new ticket is created.',
                'ticket.status_changed' => 'This rule runs when a ticket status changes.',
                'ticket.priority_changed' => 'This rule runs when a ticket priority changes.',
                'ticket.assigned' => 'This rule runs when a ticket is assigned.',
                'ticket.reassigned' => 'This rule runs when a ticket is reassigned.',
                'ticket.unassigned' => 'This rule runs when a ticket is unassigned.',
                'ticket.customer_replied' => 'This rule runs when a customer replies.',
                'ticket.agent_replied' => 'This rule runs when an agent replies.',
                'time.unresolved_hours' => 'This rule is checked by the automation worker for unresolved tickets.',
                'time.pending_customer_hours' => 'This rule is checked by the automation worker for tickets pending the customer.',
                'time.no_agent_reply_hours' => 'This rule is checked by the automation worker when no agent has replied.',
                'time.sla_breached' => 'This rule is checked by the automation worker after the resolution time has passed.'
            ),
            'eventLabels' => $eventLabels,
            'catalog' => $catalog,
            'canManage' => $can('automation.manage')
        ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <?php endif; ?>

    <?php if ($tab === 'macros' && $can('macro.view')): ?>
        <div class="cs-auto-grid">
            <div class="cs-auto-card">
                <h2 style="margin:0 0 12px;font-size:1.05rem">Macros</h2>
                <table class="cs-auto-table">
                    <thead><tr><th>Name</th><th>Visibility</th><th>Status</th><th></th></tr></thead>
                    <tbody id="csMacroRows">
                    <?php if ($csAutoJson !== ''): ?>
                        <tr><td colspan="4">Loading macros...</td></tr>
                    <?php elseif (empty($macros)): ?>
                        <tr><td colspan="4">No macros yet.</td></tr>
                    <?php else: foreach ($macros as $macro): ?>
                        <tr>
                            <td><strong><?= esc($macro['name']) ?></strong><div class="cs-auto-help"><?= esc(isset($macro['description'])?$macro['description']:'') ?></div></td>
                            <td><?= esc($macro['visibility']) ?></td>
                            <td><?= esc($macro['status']) ?></td>
                            <td>
                                <?php if ($can('macro.manage')): ?>
                                <form method="post" action="<?= site_url('customer-support/automation/macros/' . (int)$macro['id'] . '/delete') ?>" onsubmit="return confirm('Delete this macro?')">
                                    <?= csrf_field() ?>
                                    <button class="cs-auto-btn danger" type="submit">Delete</button>
                                </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($can('macro.manage')): ?>
            <div class="cs-auto-card">
                <h2 style="margin:0 0 12px;font-size:1.05rem">Create Macro</h2>
                <form method="post" action="<?= site_url('customer-support/automation/macros/save') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="0">
                    <div class="cs-auto-field"><label>Name</label><input name="name" required placeholder="Waiting for Customer"></div>
                    <div class="cs-auto-field"><label>Description</label><textarea name="description" rows="2"></textarea></div>
                    <div class="cs-auto-field"><label>Visibility</label>
                        <select name="visibility"><option>SHARED</option><option>TEAM</option><option>PRIVATE</option></select>
                    </div>
                    <div class="cs-auto-field"><label>Status</label>
                        <select name="status"><option>Active</option><option>Inactive</option></select>
                    </div>
                    <div class="cs-auto-field"><label>Actions JSON</label>
                        <textarea name="actions_json" rows="7">[
  {"action_type":"change_status","action_value":"{\"status\":\"Pending Customer\",\"reason\":\"Waiting on customer\"}","sort_order":0},
  {"action_type":"add_internal_note","action_value":"{\"message\":\"Macro: waiting for customer.\"}","sort_order":1},
  {"action_type":"insert_kb_article","action_value":"{\"article_id\":0}","sort_order":2}
]</textarea>
                    </div>
                    <button class="cs-auto-btn" type="submit">Save Macro</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($tab === 'history' && $can('automation.view')): ?>
        <div class="cs-auto-card">
            <h2 style="margin:0 0 12px;font-size:1.05rem">Execution History</h2>
            <table class="cs-auto-table">
                <thead><tr><th>When</th><th>Rule</th><th>Ticket</th><th>Event</th><th>Status</th><th>Result</th></tr></thead>
                <tbody id="csRunRows">
                <?php if ($csAutoJson !== ''): ?>
                    <tr><td colspan="6">Loading execution history...</td></tr>
                <?php elseif (empty($runs)): ?>
                    <tr><td colspan="6">No automation runs yet.</td></tr>
                <?php else: foreach ($runs as $run): ?>
                    <tr>
                        <td><?= esc(isset($run['created_at'])?$run['created_at']:'') ?></td>
                        <td><?= esc(isset($run['rule_name'])?$run['rule_name']:'#'.(int)$run['rule_id']) ?></td>
                        <td><?php if (!empty($run['ticket_number'])): ?><a href="<?= site_url('customer-support/tickets/' . rawurlencode($run['ticket_number'])) ?>"><?= esc($run['ticket_number']) ?></a><?php else: ?>—<?php endif; ?></td>
                        <td><code><?= esc(isset($run['event_key'])?$run['event_key']:'') ?></code></td>
                        <td><span class="cs-badge"><?= esc($run['status']) ?></span></td>
                        <td class="cs-auto-help"><?= esc(!empty($run['error_message']) ? $run['error_message'] : (isset($run['result_json']) ? substr((string)$run['result_json'],0,120) : '')) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($tab === 'views' && $can('saved_view.view')): ?>
        <div class="cs-auto-card">
            <h2 style="margin:0 0 8px;font-size:1.05rem">Saved Ticket Views</h2>
            <div class="cs-auto-help" style="margin-bottom:12px">Views are applied from the Tickets page. They never bypass RBAC/data scope.</div>
            <table class="cs-auto-table">
                <thead><tr><th>Name</th><th>Visibility</th><th>Filters</th><th></th></tr></thead>
                <tbody id="csViewRows">
                <?php if ($csAutoJson !== ''): ?>
                    <tr><td colspan="4">Loading saved views...</td></tr>
                <?php elseif (empty($savedViews)): ?>
                    <tr><td colspan="4">No saved views yet. Create them from Tickets.</td></tr>
                <?php else: foreach ($savedViews as $view): ?>
                    <tr>
                        <td><strong><?= esc($view['view_name']) ?></strong></td>
                        <td><?= esc($view['visibility']) ?></td>
                        <td class="cs-auto-help"><code><?= esc(json_encode(isset($view['filters'])?$view['filters']:array())) ?></code></td>
                        <td>
                            <?php if ($can('saved_view.manage')): ?>
                            <form method="post" action="<?= site_url('customer-support/tickets/views/' . (int)$view['id'] . '/delete') ?>" onsubmit="return confirm('Delete this view?')">
                                <?= csrf_field() ?>
                                <button class="cs-auto-btn danger" type="submit">Delete</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
            <div style="margin-top:12px"><a class="cs-auto-btn secondary" href="<?= site_url('customer-support/tickets') ?>">Open Tickets</a></div>
        </div>
    <?php endif; ?>
<script>
(function(){
    var dataNode = document.getElementById('csArbData');
    if (!dataNode) return;
    window.bootAutomation = function (cfg) {
    var catalog = cfg.catalog || {};
    var dirty = false;
    var state = blank();

    function blank(){
        return {
            id: 0,
            groups: [{group: 1, rows: [emptyCondition()]}],
            actions: [emptyAction()]
        };
    }
    function emptyCondition(){
        return {field: (cfg.fields && cfg.fields[0]) || 'priority', operator: 'equals', value: '', locked: false};
    }
    function emptyAction(){
        return {type: 'assign_team', data: {}, locked: false};
    }
    var trashSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M9 7V5h6v2M8 7l1 12h6l1-12"/></svg>';
    var actionMeta = {
        assign_team: {title:'Assign to Team', text:'Assign the ticket to a support team.', tone:''},
        escalate_to_team: {title:'Escalate to Team', text:'Transfer the ticket using the shared escalation handoff (history + notifications).', tone:''},
        assign_agent: {title:'Assign Agent', text:'Assign a specific agent on that team.', tone:'green'},
        auto_assign: {title:'Auto-assign Agent', text:'Automatically assign an eligible agent from the team.', tone:'green'},
        change_status: {title:'Change Status', text:'Set the ticket status.', tone:''},
        change_priority: {title:'Change Priority', text:'Set the ticket priority.', tone:'amber'},
        add_internal_note: {title:'Add Internal Note', text:'Add a note only agents can see.', tone:'purple'},
        add_kb_suggestion_note: {title:'Knowledge Base Suggestion', text:'Suggest a published article in an internal note.', tone:'purple'},
        send_notification: {title:'Send Notification', text:'Notify a supported recipient.', tone:'amber'}
    };
    function $(id){ return document.getElementById(id); }
    function esc(value){
        return String(value == null ? '' : value).replace(/[&<>"']/g, function(ch){
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch];
        });
    }
    function options(list, value, idKey, labelKey){
        var html = '';
        (list || []).forEach(function(item){
            var id = typeof item === 'string' ? item : item[idKey || 'id'];
            var label = typeof item === 'string' ? item : item[labelKey || 'name'];
            html += '<option value="'+esc(id)+'"'+(String(id)===String(value)?' selected':'')+'>'+esc(label)+'</option>';
        });
        return html;
    }
    function markDirty(){ dirty = true; syncJson(); }
    function valueControl(row){
        if (row.operator === 'is_empty' || row.operator === 'is_not_empty') return '';
        var common = ' data-key="value"';
        if (row.field === 'status') return '<select'+common+'>'+options(catalog.statuses, row.value)+'</select>';
        if (row.field === 'priority') return '<select'+common+'>'+options(catalog.priorities, row.value)+'</select>';
        if (row.field === 'source') return '<select'+common+'>'+options(catalog.sources, row.value)+'</select>';
        if (row.field === 'product_id') return '<select'+common+'>'+options(catalog.products, row.value)+'</select>';
        if (row.field === 'team_id') return '<select'+common+'>'+options(catalog.teams, row.value)+'</select>';
        if (row.field === 'assigned_person_id') return '<select'+common+'>'+options(catalog.agents, row.value)+'</select>';
        if (row.field === 'sla_state') return '<select'+common+'>'+options(catalog.sla_states, row.value)+'</select>';
        if (row.field === 'created_age_hours' || row.field === 'updated_age_hours' || row.field === 'rating' || row.field === 'customer_id' || row.field === 'customer_company_id') {
            return '<input type="number"'+common+' value="'+esc(row.value)+'">';
        }
        return '<input type="text"'+common+' value="'+esc(row.value)+'" placeholder="'+(row.operator==='in'||row.operator==='not_in'?'Comma-separated values':'Value')+'">';
    }
    function iconFor(type){
        var paths = {
            assign_team: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="3"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
            escalate_to_team: '<path d="M12 19V5"/><path d="m5 12 7-7 7 7"/><path d="M5 19h14"/>',
            assign_agent: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="3"/><path d="m16 11 2 2 4-4"/>',
            auto_assign: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
            change_status: '<path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/>',
            change_priority: '<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><path d="M4 22v-7"/>',
            add_internal_note: '<path d="M15 3h6v6"/><path d="M21 3 10 14"/><path d="M16 14H8a2 2 0 0 0-2 2v4h12v-6"/>',
            add_kb_suggestion_note: '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/>',
            send_notification: '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 7 3 9H3c0-2 3-2 3-9"/><path d="M10 21a2 2 0 0 0 4 0"/>'
        };
        return '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'+(paths[type] || paths.assign_team)+'</svg>';
    }
    function actionFields(action){
        var d = action.data || {};
        if (action.type === 'assign_team' || action.type === 'auto_assign' || action.type === 'assign_agent' || action.type === 'escalate_to_team') {
            var html = '<select data-data="team_id" aria-label="Team">'+options(catalog.teams, d.team_id)+'</select>';
            if (action.type === 'assign_agent') {
                var agents = (catalog.agents || []).filter(function(agent){ return String(agent.team_id) === String(d.team_id); });
                html += '<select data-data="member_id" aria-label="Agent">'+options(agents, d.member_id)+'</select>';
            }
            if (action.type === 'auto_assign') {
                html += '<select data-data="assignment_rule" aria-label="Assignment method">'+options(catalog.assignment_rules, d.assignment_rule || 'least_open', 'id', 'label')+'</select>';
            }
            if (action.type === 'escalate_to_team') {
                html += '<input data-data="reason" placeholder="Escalation reason (optional)" value="'+esc(d.reason || '')+'">';
                html += '<p class="cs-arb-note">Uses the same escalation handoff as Ticket Details. Leave team blank only when the source team has a default destination.</p>';
            }
            return html;
        }
        if (action.type === 'change_status') return '<select data-data="status">'+options(catalog.statuses, d.status)+'</select>';
        if (action.type === 'change_priority') return '<select data-data="priority">'+options(catalog.priorities, d.priority)+'</select>';
        if (action.type === 'add_internal_note') return '<textarea data-data="message" rows="3">'+esc(d.message || '')+'</textarea>';
        if (action.type === 'add_kb_suggestion_note') return '<select data-data="article_id">'+options(catalog.articles, d.article_id, 'id', 'title')+'</select>';
        if (action.type === 'send_notification') {
            return '<select data-data="recipient">'+options(catalog.recipients, d.recipient || 'assigned_agent', 'id', 'label')+'</select>'
                + '<input data-data="title" placeholder="Title" value="'+esc(d.title || '')+'">'
                + '<textarea data-data="message" rows="2">'+esc(d.message || '')+'</textarea>'
                + (d.recipient === 'specific' ? '<input data-data="person_id" type="number" placeholder="Person id" value="'+esc(d.person_id || '')+'">' : '');
        }
        return '<p class="cs-arb-note">This action is stored as-is and cannot be edited here.</p>';
    }
    function render(){
        var condHtml = '';
        var unsupported = false;
        state.groups.forEach(function(group, groupIndex){
            if (groupIndex) condHtml += '<div class="cs-arb-or">OR</div>';
            group.rows.forEach(function(row, rowIndex){
                var known = (cfg.fields || []).indexOf(row.field) !== -1 && (cfg.operators || []).indexOf(row.operator) !== -1;
                if (!known) unsupported = true;
                condHtml += '<div class="cs-arb-row" data-group="'+groupIndex+'" data-row="'+rowIndex+'">';
                if (!known) {
                    condHtml += '<span>'+esc(row.field)+'</span><span>'+esc(row.operator)+'</span><span>'+esc(row.value)+'</span>';
                } else {
                    condHtml += '<select data-key="field">'+options(cfg.fields.map(function(field){return {id:field,name:cfg.fieldLabels[field]||field};}), row.field)+'</select>';
                    condHtml += '<select data-key="operator">'+options(cfg.operators.map(function(op){return {id:op,name:cfg.operatorLabels[op]||op};}), row.operator)+'</select>';
                    condHtml += valueControl(row) || '<span></span>';
                }
                if (cfg.canManage) condHtml += '<button class="cs-arb-iconbtn" type="button" aria-label="Remove condition" data-remove-condition="'+groupIndex+':'+rowIndex+'">'+trashSvg+'</button>';
                condHtml += '</div>';
            });
        });
        $('csArbConditionList').innerHTML = condHtml || '<p class="cs-arb-note">No conditions. This rule matches every ticket for the event.</p>';
        var actionHtml = '';
        state.actions.forEach(function(action, index){
            var known = (cfg.actions || []).indexOf(action.type) !== -1;
            if (!known) unsupported = true;
            var meta = actionMeta[action.type] || {title: action.type, text: 'Stored action', tone: ''};
            actionHtml += '<div class="cs-arb-action" data-action="'+index+'">';
            actionHtml += '<span class="cs-arb-mini-icon '+esc(meta.tone)+'">'+iconFor(action.type)+'</span>';
            actionHtml += '<div class="cs-arb-action-copy"><strong>'+esc(meta.title)+'</strong><span class="cs-arb-note">'+esc(meta.text)+'</span></div>';
            actionHtml += '<div class="cs-arb-action-control">'+(known ? actionFields(action) : '<span class="cs-arb-note">Cannot edit this action here.</span>')+'</div>';
            if (cfg.canManage) {
                actionHtml += '<div class="cs-arb-action-side">';
                if (known) {
                    actionHtml += '<div class="cs-arb-reorder">';
                    actionHtml += '<button class="cs-arb-iconbtn" type="button" aria-label="Move up" data-move="-1" data-index="'+index+'"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m6 14 6-6 6 6"/></svg></button>';
                    actionHtml += '<button class="cs-arb-iconbtn" type="button" aria-label="Move down" data-move="1" data-index="'+index+'"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m6 10 6 6 6-6"/></svg></button>';
                    actionHtml += '</div>';
                }
                actionHtml += '<button class="cs-arb-iconbtn" type="button" aria-label="Remove action" data-remove-action="'+index+'">'+trashSvg+'</button></div>';
            }
            actionHtml += '</div>';
        });
        $('csArbActionList').innerHTML = actionHtml;
        $('csArbUnsupported').hidden = !unsupported;
        var save = $('csArbSave');
        if (save) save.disabled = unsupported;
        var help = (cfg.eventHelp && cfg.eventHelp[$('csArbEvent').value]) || 'The rule will run for the selected event.';
        $('csArbEventHelp').textContent = help;
        syncJson();
    }
    function syncJson(){
        var conditions = [];
        var sort = 0;
        state.groups.forEach(function(group){
            group.rows.forEach(function(row){
                conditions.push({
                    field_name: row.field,
                    operator: row.operator,
                    comparison_value: (row.operator === 'is_empty' || row.operator === 'is_not_empty') ? '' : String(row.value == null ? '' : row.value),
                    condition_group: group.group,
                    sort_order: sort++
                });
            });
        });
        var actions = state.actions.map(function(action, index){
            return {action_type: action.type, action_value: JSON.stringify(action.data || {}), sort_order: index};
        });
        $('csArbConditions').value = JSON.stringify(conditions);
        $('csArbActions').value = JSON.stringify(actions);
        $('csArbJsonConditions').textContent = JSON.stringify(conditions, null, 2);
        $('csArbJsonActions').textContent = JSON.stringify(actions, null, 2);
    }
    function loadRule(rule){
        state = blank();
        $('csArbId').value = rule.id;
        $('csArbName').value = rule.name || '';
        $('csArbDescription').value = rule.description || '';
        $('csArbPriority').value = rule.priority;
        $('csArbEvent').value = rule.event;
        $('csArbEnabled').checked = String(rule.enabled) === '1' || rule.enabled === true;
        var groups = {};
        (rule.conditions || []).forEach(function(condition){
            var groupNo = parseInt(condition.condition_group, 10) || 1;
            if (!groups[groupNo]) groups[groupNo] = [];
            groups[groupNo].push({
                field: condition.field_name,
                operator: condition.operator,
                value: condition.comparison_value || '',
                locked: false
            });
        });
        var keys = Object.keys(groups).sort(function(a,b){return a-b;});
        state.groups = keys.length ? keys.map(function(key){return {group: parseInt(key,10), rows: groups[key]};}) : [{group:1, rows:[emptyCondition()]}];
        state.actions = (rule.actions || []).map(function(action){
            var parsed = {};
            try { parsed = JSON.parse(action.action_value || '{}') || {}; } catch (e) { parsed = {value: action.action_value || ''}; }
            if (parsed === null || typeof parsed !== 'object') parsed = {value: String(action.action_value || '')};
            return {type: action.action_type, data: parsed, locked: false};
        });
        if (!state.actions.length) state.actions = [emptyAction()];
        $('csArbEditorTitle').textContent = 'Edit Automation Rule';
        $('csArbEditorSub').textContent = rule.name || '';
        var save = $('csArbSave');
        if (save) save.textContent = 'Update Rule';
        dirty = false;
        render();
    }
    function resetRule(){
        state = blank();
        $('csArbId').value = '0';
        $('csArbName').value = '';
        $('csArbDescription').value = '';
        $('csArbPriority').value = '100';
        if ($('csArbEvent').options.length) $('csArbEvent').selectedIndex = 0;
        $('csArbEnabled').checked = true;
        $('csArbEditorTitle').textContent = 'Create Automation Rule';
        $('csArbEditorSub').textContent = 'Define when a rule should run and what actions to perform.';
        var save = $('csArbSave');
        if (save) save.textContent = 'Save Rule';
        dirty = false;
        render();
    }
    document.addEventListener('click', function(event){
        var edit = event.target.closest ? event.target.closest('[data-edit]') : null;
        if (edit) {
            var id = edit.getAttribute('data-edit');
            var rule = (cfg.rules || []).filter(function(item){return String(item.id)===String(id);})[0];
            if (rule && (!dirty || confirm('Discard unsaved changes?'))) loadRule(rule);
        }
        var addType = event.target.getAttribute && event.target.getAttribute('data-add-action');
        if (addType) {
            var seed = addType === 'auto_assign' ? {assignment_rule:'least_open'} : (addType === 'add_internal_note' || addType === 'send_notification' ? {message:''} : {});
            if (addType === 'send_notification') seed.recipient = 'assigned_agent';
            state.actions.push({type: addType, data: seed, locked: false});
            markDirty(); render();
        }
        var removeCondition = event.target.closest ? event.target.closest('[data-remove-condition]') : null;
        removeCondition = removeCondition ? removeCondition.getAttribute('data-remove-condition') : (event.target.getAttribute && event.target.getAttribute('data-remove-condition'));
        if (removeCondition) {
            var parts = removeCondition.split(':');
            state.groups[parts[0]].rows.splice(parts[1], 1);
            if (!state.groups[parts[0]].rows.length) state.groups.splice(parts[0], 1);
            markDirty(); render();
        }
        var removeActionEl = event.target.closest ? event.target.closest('[data-remove-action]') : null;
        var removeAction = removeActionEl ? removeActionEl.getAttribute('data-remove-action') : (event.target.getAttribute && event.target.getAttribute('data-remove-action'));
        if (removeAction) {
            state.actions.splice(parseInt(removeAction,10), 1);
            if (!state.actions.length) state.actions = [emptyAction()];
            markDirty(); render();
        }
        var moveEl = event.target.closest ? event.target.closest('[data-move]') : null;
        var move = moveEl ? moveEl.getAttribute('data-move') : null;
        if (move) {
            var index = parseInt(moveEl.getAttribute('data-index'), 10);
            var next = index + parseInt(move, 10);
            if (next >= 0 && next < state.actions.length) {
                var swap = state.actions[index];
                state.actions[index] = state.actions[next];
                state.actions[next] = swap;
                markDirty(); render();
            }
        }
    });
    document.addEventListener('change', function(event){
        var row = event.target.closest ? event.target.closest('.cs-arb-row') : null;
        if (row && event.target.getAttribute('data-key')) {
            var item = state.groups[row.getAttribute('data-group')].rows[row.getAttribute('data-row')];
            item[event.target.getAttribute('data-key')] = event.target.value;
            markDirty();
            if (event.target.getAttribute('data-key') !== 'value') render();
        }
        var action = event.target.closest ? event.target.closest('.cs-arb-action') : null;
        if (action && event.target.getAttribute('data-action-type')) {
            var current = state.actions[action.getAttribute('data-action')];
            current.type = event.target.value;
            current.data = current.type === 'add_internal_note' ? {message:''} : (current.type === 'auto_assign' ? {assignment_rule:'least_open'} : {});
            markDirty(); render();
        }
        if (action && event.target.getAttribute('data-data')) {
            state.actions[action.getAttribute('data-action')].data[event.target.getAttribute('data-data')] = event.target.value;
            markDirty();
            if (event.target.getAttribute('data-data') === 'team_id' || event.target.getAttribute('data-data') === 'recipient') render();
        }
    });
    document.addEventListener('input', function(event){
        if (event.target.id === 'csArbName' || event.target.id === 'csArbDescription' || event.target.id === 'csArbPriority') dirty = true;
        var action = event.target.closest ? event.target.closest('.cs-arb-action') : null;
        if (action && event.target.getAttribute('data-data')) {
            state.actions[action.getAttribute('data-action')].data[event.target.getAttribute('data-data')] = event.target.value;
            markDirty();
        }
        var row = event.target.closest ? event.target.closest('.cs-arb-row') : null;
        if (row && event.target.getAttribute('data-key') === 'value') {
            state.groups[row.getAttribute('data-group')].rows[row.getAttribute('data-row')].value = event.target.value;
            markDirty();
        }
    });
    if ($('csArbAddCondition')) $('csArbAddCondition').addEventListener('click', function(){
        if (!state.groups.length) state.groups.push({group:1, rows:[]});
        state.groups[state.groups.length-1].rows.push(emptyCondition());
        markDirty(); render();
    });
    if ($('csArbAddGroup')) $('csArbAddGroup').addEventListener('click', function(){
        var maxGroup = 0;
        state.groups.forEach(function(group){ if (group.group > maxGroup) maxGroup = group.group; });
        state.groups.push({group: maxGroup+1, rows:[emptyCondition()]});
        markDirty(); render();
    });
    if ($('csArbAddAction')) $('csArbAddAction').addEventListener('click', function(){
        state.actions.push(emptyAction());
        markDirty(); render();
    });
    if ($('csArbAdd')) $('csArbAdd').addEventListener('click', function(){ if (!dirty || confirm('Discard unsaved changes?')) resetRule(); });
    if ($('csArbCancel')) $('csArbCancel').addEventListener('click', function(){ if (!dirty || confirm('Discard unsaved changes?')) resetRule(); });
    if ($('csArbEvent')) $('csArbEvent').addEventListener('change', function(){ dirty = true; render(); });
    if ($('csArbEnabled')) $('csArbEnabled').addEventListener('change', function(){ dirty = true; });
    if ($('csArbSave')) $('csArbSave').addEventListener('click', function(){
        if ($('csArbSave').disabled) return;
        if (!$('csArbName').value.trim()) { $('csArbName').focus(); return; }
        syncJson();
        dirty = false;
        $('csArbForm').submit();
    });
    if ($('csArbCopy')) $('csArbCopy').addEventListener('click', function(){
        var text = $('csArbJsonConditions').textContent + '\n' + $('csArbJsonActions').textContent;
        if (navigator.clipboard) navigator.clipboard.writeText(text);
    });
    if ($('csArbSearch')) $('csArbSearch').addEventListener('input', filterRules);
    if ($('csArbStatusFilter')) $('csArbStatusFilter').addEventListener('change', filterRules);
    function filterRules(){
        var query = ($('csArbSearch').value || '').toLowerCase();
        var status = $('csArbStatusFilter').value;
        document.querySelectorAll('.cs-arb-table tbody tr[data-search]').forEach(function(row){
            var matchesQuery = row.getAttribute('data-search').indexOf(query) !== -1;
            var matchesStatus = !status || row.getAttribute('data-enabled') === status;
            row.hidden = !(matchesQuery && matchesStatus);
        });
    }
    document.querySelectorAll('.cs-arb-preview').forEach(function(form){
        form.addEventListener('submit', function(event){
            event.preventDefault();
            fetch(form.action, {method:'POST', body:new FormData(form), headers:{'X-Requested-With':'XMLHttpRequest'}})
                .then(function(response){ return response.json(); })
                .then(function(result){
                    var target = $('csArbPreviewResult');
                    if (!result.success) { target.textContent = result.message || 'Preview failed.'; return; }
                    target.textContent = (result.matched ? 'Conditions match ' : 'Conditions do not match ')
                        + result.ticket_number
                        + '. No actions were run.'
                        + (result.planned_actions && result.planned_actions.length ? ' Would run: ' + result.planned_actions.join(', ') + '.' : '')
                        + (result.enabled ? '' : ' This rule is disabled.');
                })
                .catch(function(){ $('csArbPreviewResult').textContent = 'Preview failed.'; });
        });
    });
    resetRule();
    };
    var autoEndpoint = <?= json_encode($csAutoJson) ?>;
    if (!autoEndpoint) {
        window.bootAutomation(JSON.parse(dataNode.textContent));
    }
})();
</script>
<?php if ($csAutoJson !== ''): ?>
<div id="csAutoCsrf" hidden><?= csrf_field() ?></div>
<script>
(function () {
    var endpoint = <?= json_encode($csAutoJson) ?>;
    var csrf = document.getElementById('csAutoCsrf') ? document.getElementById('csAutoCsrf').innerHTML : '';
    var base = <?= json_encode(site_url('customer-support')) ?>;
    var canRule = <?= $can('automation.manage') ? 'true' : 'false' ?>;
    var canMacro = <?= $can('macro.manage') ? 'true' : 'false' ?>;
    var canView = <?= $can('saved_view.manage') ? 'true' : 'false' ?>;
    function text(value) {
        var node = document.createElement('span');
        node.textContent = value == null ? '' : String(value);
        return node.innerHTML;
    }
    function lookup(list, id) {
        var found = String(id);
        (list || []).forEach(function (item) {
            if (String(item.id) === String(id)) found = item.name || item.title || found;
        });
        return found;
    }
    function fail(message) {
        ['csArbRows', 'csMacroRows', 'csRunRows', 'csViewRows'].forEach(function (id) {
            var body = document.getElementById(id);
            if (body) {
                var cols = body.parentNode.querySelectorAll('th').length || 1;
                body.innerHTML = '<tr><td colspan="' + cols + '">' + text(message) + '</td></tr>';
            }
        });
    }
    fetch(endpoint, {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, credentials: 'same-origin'})
        .then(function (response) { return response.json().then(function (body) { return {ok: response.ok, body: body}; }); })
        .then(function (result) {
            if (!result.ok || !result.body || !result.body.success || !result.body.data) {
                fail((result.body && result.body.message) || 'Unable to load automation.');
                return;
            }
            var data = result.body.data;
            var dataNode = document.getElementById('csArbData');
            var cfg = dataNode ? JSON.parse(dataNode.textContent || '{}') : {};
            cfg.rules = data.automationRuleDetails || [];
            cfg.fields = data.automationFields || cfg.fields || [];
            cfg.operators = data.automationOperators || cfg.operators || [];
            cfg.actions = data.automationActionTypes || cfg.actions || [];
            cfg.catalog = data.automationCatalog || {};
            var labels = cfg.eventLabels || {};
            var fieldLabels = cfg.fieldLabels || {};
            var operatorLabels = cfg.operatorLabels || {};
            var actionLabels = cfg.actionLabels || {};
            var addMenu = document.querySelector('details.cs-arb-add .cs-arb-menu');
            if (addMenu && cfg.actions && cfg.actions.length) {
                addMenu.innerHTML = cfg.actions.map(function (actionType) {
                    var label = actionLabels[actionType] || actionType;
                    return '<button class="cs-arb-mini" type="button" data-add-action="' + String(actionType).replace(/"/g, '&quot;') + '">' + String(label).replace(/</g, '&lt;') + '</button>';
                }).join('');
            }
            var details = {};
            cfg.rules.forEach(function (detail) { if (detail && detail.id) details[String(detail.id)] = detail; });
            var rows = document.getElementById('csArbRows');
            if (rows) {
                var rules = data.automationRules || [];
                if (!rules.length) rows.innerHTML = '<tr><td colspan="7">No automation rules yet.</td></tr>';
                else rows.innerHTML = rules.map(function (rule) {
                    var id = parseInt(rule.id, 10) || 0;
                    var detail = details[String(id)] || {conditions: [], actions: []};
                    var condBits = (detail.conditions || []).map(function (condition) {
                        var field = condition.field_name || '';
                        var value = condition.comparison_value || '';
                        if (field === 'product_id') value = lookup(cfg.catalog.products, value);
                        if (field === 'team_id') value = lookup(cfg.catalog.teams, value);
                        var op = condition.operator || '';
                        var opShort = op === 'equals' ? '=' : (op === 'not_equals' ? '!=' : (operatorLabels[op] || op));
                        return (fieldLabels[field] || field) + ' ' + opShort + (value !== '' ? ' ' + value : '');
                    });
                    var actionBits = (detail.actions || []).map(function (action) {
                        var type = action.action_type || '';
                        var label = actionLabels[type] || type;
                        var decoded = null;
                        try { decoded = JSON.parse(action.action_value || ''); } catch (e) { decoded = null; }
                        if (decoded && decoded.team_id) label += ' · ' + lookup(cfg.catalog.teams, decoded.team_id);
                        return label;
                    });
                    var eventKey = rule.event || '';
                    var eventLabel = labels[eventKey] || eventKey;
                    var chips = condBits.length ? condBits.slice(0, 3).map(function (chip) { return '<span class="cs-arb-chip">' + text(chip) + '</span>'; }).join('') : '<span class="cs-arb-chip">Any ticket</span>';
                    var actions = actionBits.length ? actionBits.map(function (bit) { return '<span class="cs-arb-stack">' + text(bit) + '</span>'; }).join('') : '<span class="cs-arb-note">None</span>';
                    var manage = '';
                    if (canRule && id > 0) {
                        manage = '<div class="cs-arb-row-actions"><button class="cs-arb-edit" type="button" data-edit="' + id + '">Edit</button><details class="cs-arb-more"><summary aria-label="More rule actions"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="6" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="18" cy="12" r="1"/></svg></summary><div class="cs-arb-menu">'
                            + '<form method="post" action="' + base + '/automation/rules/' + id + '/duplicate">' + csrf + '<button class="cs-arb-mini" type="submit">Duplicate</button></form>'
                            + '<form method="post" action="' + base + '/automation/rules/' + id + '/toggle">' + csrf + '<input type="hidden" name="enabled" value="' + (rule.enabled ? '0' : '1') + '"><button class="cs-arb-mini" type="submit">' + (rule.enabled ? 'Disable' : 'Enable') + '</button></form>'
                            + '<button class="cs-arb-mini" type="button" data-edit="' + id + '">View Details</button>'
                            + '<form method="post" action="' + base + '/automation/rules/' + id + '/preview" class="cs-arb-preview">' + csrf + '<input name="ticket_number" placeholder="Ticket number" required><button class="cs-arb-mini" type="submit">Test Rule</button></form>'
                            + '<form method="post" action="' + base + '/automation/rules/' + id + '/delete" onsubmit="return confirm(\'Delete this automation rule? Ticket history is kept.\');">' + csrf + '<button class="cs-arb-mini" type="submit">Delete</button></form>'
                            + '</div></details></div>';
                    }
                    var search = ((rule.name || '') + ' ' + eventKey + ' ' + condBits.join(' ') + ' ' + actionBits.join(' ')).toLowerCase();
                    return '<tr data-rule-id="' + id + '" data-enabled="' + (rule.enabled ? 'enabled' : 'disabled') + '" data-search="' + text(search) + '"><td><strong>' + text(rule.name || '') + '</strong><div class="cs-arb-note">' + text(rule.description || '') + '</div></td><td><span class="cs-arb-event">' + text(eventLabel) + '</span></td><td>' + chips + '<div class="cs-arb-note">' + condBits.length + ' condition' + (condBits.length === 1 ? '' : 's') + '</div></td><td>' + actions + '<div class="cs-arb-note">' + actionBits.length + ' action' + (actionBits.length === 1 ? '' : 's') + '</div></td><td>' + (parseInt(rule.priority, 10) || 0) + '</td><td><span class="cs-badge ' + (rule.enabled ? 'on' : 'off') + '">' + (rule.enabled ? 'Enabled' : 'Disabled') + '</span></td><td>' + manage + '</td></tr>';
                }).join('');
            }
            var macros = document.getElementById('csMacroRows');
            if (macros) {
                var list = data.macros || [];
                macros.innerHTML = list.length ? list.map(function (macro) {
                    var id = parseInt(macro.id, 10) || 0;
                    var remove = canMacro && id > 0 ? '<form method="post" action="' + base + '/automation/macros/' + id + '/delete" onsubmit="return confirm(\'Delete this macro?\')">' + csrf + '<button class="cs-auto-btn danger" type="submit">Delete</button></form>' : '';
                    return '<tr><td><strong>' + text(macro.name || '') + '</strong><div class="cs-auto-help">' + text(macro.description || '') + '</div></td><td>' + text(macro.visibility || '') + '</td><td>' + text(macro.status || '') + '</td><td>' + remove + '</td></tr>';
                }).join('') : '<tr><td colspan="4">No macros yet.</td></tr>';
            }
            var runs = document.getElementById('csRunRows');
            if (runs) {
                var history = data.automationRuns || [];
                runs.innerHTML = history.length ? history.map(function (run) {
                    var ticket = run.ticket_number ? '<a href="' + base + '/tickets/' + encodeURIComponent(run.ticket_number) + '">' + text(run.ticket_number) + '</a>' : '\u2014';
                    var resultText = run.error_message || (run.result_json ? String(run.result_json).slice(0, 120) : '');
                    return '<tr><td>' + text(run.created_at || '') + '</td><td>' + text(run.rule_name || ('#' + (run.rule_id || ''))) + '</td><td>' + ticket + '</td><td><code>' + text(run.event_key || '') + '</code></td><td><span class="cs-badge">' + text(run.status || '') + '</span></td><td class="cs-auto-help">' + text(resultText) + '</td></tr>';
                }).join('') : '<tr><td colspan="6">No automation runs yet.</td></tr>';
            }
            var views = document.getElementById('csViewRows');
            if (views) {
                var saved = data.savedViews || [];
                views.innerHTML = saved.length ? saved.map(function (view) {
                    var id = parseInt(view.id, 10) || 0;
                    var filters = '';
                    try { filters = JSON.stringify(view.filters || []); } catch (e) { filters = ''; }
                    var remove = canView && id > 0 ? '<form method="post" action="' + base + '/tickets/views/' + id + '/delete" onsubmit="return confirm(\'Delete this view?\')">' + csrf + '<button class="cs-auto-btn danger" type="submit">Delete</button></form>' : '';
                    return '<tr><td><strong>' + text(view.view_name || '') + '</strong></td><td>' + text(view.visibility || '') + '</td><td class="cs-auto-help"><code>' + text(filters) + '</code></td><td>' + remove + '</td></tr>';
                }).join('') : '<tr><td colspan="4">No saved views yet. Create them from Tickets.</td></tr>';
            }
            var eventSelect = document.getElementById('csArbEvent');
            if (eventSelect && data.automationEvents) {
                var current = eventSelect.value;
                eventSelect.innerHTML = '';
                data.automationEvents.forEach(function (eventKey) {
                    var option = document.createElement('option');
                    option.value = eventKey;
                    option.textContent = labels[eventKey] || eventKey;
                    eventSelect.appendChild(option);
                });
                if (current) eventSelect.value = current;
            }
            if (dataNode && window.bootAutomation) window.bootAutomation(cfg);
        })
        .catch(function () { fail('Unable to load automation.'); });
})();
</script>
<?php endif; ?>
</div>
