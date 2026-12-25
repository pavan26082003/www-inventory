<?php
/**
 * HRMS Attendance Settings — policy administration workspace.
 * PHP 7.4.33 compatible. Page-scoped CSS/JS only.
 */
if (!function_exists('hrms_attendance_settings_e')) {
    function hrms_attendance_settings_e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$attendanceSettingsRules = isset($rules) && is_array($rules) ? $rules : array();
$attendanceSettingsRuleSets = isset($rule_sets) && is_array($rule_sets) ? $rule_sets : array();
$attendanceSettingsProfiles = isset($profiles) && is_array($profiles) ? $profiles : array();
$attendanceSettingsEvents = isset($calendar_events) && is_array($calendar_events) ? $calendar_events : array();
$attendanceSettingsCanManage = !empty($can_manage_organization_rules);
$attendanceSettingsCanAudit = !empty($can_view_organization_rules_audit);

$attendanceSettingsActiveRules = count(array_filter($attendanceSettingsRules, static function ($row) {
    return strtolower((string) ($row['status'] ?? 'active')) === 'active';
}));
$attendanceSettingsActiveProfiles = count(array_filter($attendanceSettingsProfiles, static function ($row) {
    return strtolower((string) ($row['status'] ?? 'active')) === 'active';
}));
$attendanceSettingsActiveEvents = count(array_filter($attendanceSettingsEvents, static function ($row) {
    return strtolower((string) ($row['status'] ?? 'active')) === 'active';
}));

$attendanceSettingsViewData = get_defined_vars();
?>
<section class="erp-page ats-page"
    data-attendance-settings-page
    data-can-manage="<?= $attendanceSettingsCanManage ? '1' : '0' ?>"
    data-can-audit="<?= $attendanceSettingsCanAudit ? '1' : '0' ?>">

    <header class="erp-page-hero ats-header">
        <div class="erp-page-hero-copy ats-title-wrap">
            <span class="ats-title-icon" aria-hidden="true"><i data-lucide="calendar-cog"></i></span>
            <div>
                <span class="erp-page-eyebrow">Attendance</span>
                <h1 class="erp-page-title">Attendance Settings</h1>
                <p class="erp-page-desc">Configure attendance calculation, effective policy scope, employee attendance profiles, holidays, and weekly-off rules.</p>
            </div>
        </div>
        <div class="erp-page-actions ats-actions">
            <a href="#daily-attendance" data-route="daily-attendance" class="ats-btn"><i data-lucide="calendar-check-2"></i><span>Daily Attendance</span></a>
            <a href="#attendance-workbench" data-route="attendance-workbench" class="ats-btn ats-btn-primary"><i data-lucide="file-pen-line"></i><span>Corrections</span></a>
        </div>
    </header>

    <?php if (!$attendanceSettingsCanManage): ?>
        <div class="ats-readonly"><i data-lucide="lock-keyhole"></i><span>You have read-only access to Attendance Settings. Policy forms and administrative actions are hidden.</span></div>
    <?php endif; ?>

    <section class="erp-kpi-grid ats-kpis" aria-label="Attendance settings summary">
        <article class="erp-kpi ats-kpi">
            <div><span class="erp-kpi-label">Active Policies</span><strong class="erp-kpi-value"><?= (int) $attendanceSettingsActiveRules ?></strong><span class="erp-kpi-note">Rules currently available to attendance</span></div>
            <span class="ats-kpi-icon blue"><i data-lucide="list-checks"></i></span>
        </article>
        <article class="erp-kpi ats-kpi">
            <div><span class="erp-kpi-label">Policy Scopes</span><strong class="erp-kpi-value"><?= count($attendanceSettingsRuleSets) ?></strong><span class="erp-kpi-note">Company through employee scope</span></div>
            <span class="ats-kpi-icon purple"><i data-lucide="git-branch"></i></span>
        </article>
        <article class="erp-kpi ats-kpi">
            <div><span class="erp-kpi-label">Special Profiles</span><strong class="erp-kpi-value"><?= (int) $attendanceSettingsActiveProfiles ?></strong><span class="erp-kpi-note">Active employee attendance overrides</span></div>
            <span class="ats-kpi-icon success"><i data-lucide="route"></i></span>
        </article>
        <article class="erp-kpi ats-kpi">
            <div><span class="erp-kpi-label">Calendar Events</span><strong class="erp-kpi-value"><?= (int) $attendanceSettingsActiveEvents ?></strong><span class="erp-kpi-note">Active calendar and off-day records</span></div>
            <span class="ats-kpi-icon warning"><i data-lucide="calendar-days"></i></span>
        </article>
    </section>

    <section class="ats-workspace">
        <nav class="ats-tabs" aria-label="Attendance settings sections" role="tablist">
            <button type="button" class="ats-tab is-active" data-attendance-settings-tab="policies" role="tab" aria-selected="true"><i data-lucide="sliders-horizontal"></i><span>Policies &amp; Profiles</span></button>
            <button type="button" class="ats-tab" data-attendance-settings-tab="workday" role="tab" aria-selected="false"><i data-lucide="git-branch"></i><span>Workday &amp; Scope</span></button>
            <button type="button" class="ats-tab" data-attendance-settings-tab="calendar" role="tab" aria-selected="false"><i data-lucide="calendar-range"></i><span>Calendar &amp; Off Days</span></button>
        </nav>

        <div class="ats-panel is-active" data-attendance-settings-panel="policies" role="tabpanel">
            <header class="ats-section-head"><div><strong>Attendance Policies &amp; Profiles</strong><span>Late/half-day thresholds, shift policy, overtime evaluation, and employee-specific attendance profiles.</span></div></header>
            <?= view('Hrms/pages/organization/attendance-rules', $attendanceSettingsViewData) ?>
        </div>

        <div class="ats-panel" data-attendance-settings-panel="workday" role="tabpanel" hidden>
            <header class="ats-section-head"><div><strong>Workday &amp; Policy Scope</strong><span>Default working-day thresholds and effective scope precedence from company to employee.</span></div></header>
            <?= view('Hrms/pages/organization/company-rules', $attendanceSettingsViewData) ?>
        </div>

        <div class="ats-panel" data-attendance-settings-panel="calendar" role="tabpanel" hidden>
            <header class="ats-section-head"><div><strong>Calendar &amp; Off Days</strong><span>Working-day holidays, optional/reference holidays, weekly offs, and branch or department overrides.</span></div></header>
            <?= view('Hrms/pages/organization/calendar-off-days', $attendanceSettingsViewData) ?>
        </div>
    </section>
</section>

<style>
.ats-page{
    --ats-accent:var(--ems-blue);--ats-accent-soft:var(--ems-blue-soft);
    width:100%;max-width:1440px;min-width:0;margin:0 auto;display:grid;gap:1rem;color:var(--ems-text);overflow-x:hidden
}
.ats-page *,.ats-page *::before,.ats-page *::after{box-sizing:border-box}
.ats-page [hidden]{display:none!important}
.ats-page button,.ats-page input,.ats-page select,.ats-page textarea{font:inherit}
.ats-title-wrap{display:flex;align-items:center;gap:.875rem;min-width:0}
.ats-title-icon{width:2.5rem;height:2.5rem;flex:0 0 2.5rem;display:grid;place-items:center;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);color:var(--ats-accent)}
.ats-title-icon svg{width:1.05rem;height:1.05rem}
.ats-actions{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}
.ats-btn{min-height:2.5rem;padding:0 .875rem;border:1px solid var(--ems-border-control);border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text-deep);display:inline-flex;align-items:center;justify-content:center;gap:.45rem;font-size:.8125rem;font-weight:600;text-decoration:none}
.ats-btn:hover{background:var(--ems-control-hover-bg)}
.ats-btn svg{width:1rem;height:1rem}
.ats-btn-primary{border-color:var(--ems-primary);background:var(--ems-primary);color:var(--ems-on-primary)}
.ats-readonly{min-height:2.75rem;padding:.65rem .75rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface-soft);display:flex;align-items:center;gap:.45rem;color:var(--ems-muted);font-size:.72rem}
.ats-readonly svg{width:.95rem;height:.95rem;color:var(--ats-accent)}
.ats-kpis{grid-template-columns:repeat(4,minmax(0,1fr));gap:.65rem}
.ats-kpi{min-height:5.45rem;position:relative;padding:.8rem .85rem}
.ats-kpi>div{min-width:0;display:grid;gap:.1rem;padding-right:2.45rem}
.ats-kpi .erp-kpi-label{font-size:.65rem;font-weight:600;letter-spacing:.02em;text-transform:uppercase}
.ats-kpi .erp-kpi-value{font-size:1.28rem;font-weight:600;line-height:1.1}
.ats-kpi .erp-kpi-note{margin-top:.12rem;font-size:.67rem;line-height:1.3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ats-kpi-icon{position:absolute;top:.82rem;right:.82rem;width:2rem;height:2rem;display:grid;place-items:center;border-radius:8px}
.ats-kpi-icon svg{width:.92rem;height:.92rem}
.ats-kpi-icon.blue{background:var(--ems-blue-soft);color:var(--ems-blue)}
.ats-kpi-icon.purple{background:var(--ems-purple-soft);color:var(--ems-purple)}
.ats-kpi-icon.success{background:var(--ems-green-soft);color:var(--ems-green)}
.ats-kpi-icon.warning{background:var(--ems-orange-soft);color:var(--ems-orange)}
.ats-workspace{min-width:0;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);overflow:hidden}
.ats-tabs{min-height:3.2rem;padding:.38rem;display:flex;align-items:center;gap:.3rem;border-bottom:1px solid var(--ems-border-light);background:var(--ems-surface)}
.ats-tab{min-height:2.35rem;padding:0 .8rem;border:1px solid transparent;border-radius:6px;background:transparent;color:var(--ems-muted);display:inline-flex;align-items:center;gap:.42rem;font-size:.75rem;font-weight:500;cursor:pointer;white-space:nowrap}
.ats-tab svg{width:.92rem;height:.92rem}
.ats-tab:hover{background:var(--ems-control-hover-bg);color:var(--ems-text-deep)}
.ats-tab.is-active{border-color:var(--ems-primary);background:var(--ems-primary);color:var(--ems-on-primary)}
.ats-panel{display:none;min-width:0;padding:.75rem;background:var(--ems-surface-soft)}
.ats-panel.is-active{display:block}
.ats-section-head{min-height:3.15rem;margin-bottom:.65rem;padding:.55rem .7rem;border:1px solid var(--ems-border-light);border-radius:8px;background:var(--ems-surface);display:flex;align-items:center;justify-content:space-between;gap:.65rem}
.ats-section-head strong{display:block;color:var(--ems-text-deep);font-size:.8rem;font-weight:600}
.ats-section-head span{display:block;margin-top:.08rem;color:var(--ems-muted);font-size:.67rem}

/* Normalize the older organization-rule partials inside this workspace. */
.ats-page .org-page{width:100%;max-width:100%;min-width:0;gap:.65rem!important;overflow-x:hidden!important;background:transparent!important}
.ats-page .org-page>.org-head,.ats-page .org-page>.org-stats{display:none!important}
.ats-page .org-workspace{min-width:0;border:1px solid var(--ems-border-light)!important;border-radius:8px!important;background:var(--ems-surface)!important;box-shadow:none!important;overflow:hidden!important}
.ats-page .org-tabs,.ats-page .org-top-nav{min-height:3rem!important;padding:.35rem!important;gap:.25rem!important;border-bottom:1px solid var(--ems-border-light)!important;background:var(--ems-surface)!important;display:flex!important;align-items:center!important;flex-wrap:wrap!important}
.ats-page .org-tab{min-height:2.25rem!important;padding:0 .7rem!important;border:1px solid transparent!important;border-radius:6px!important;background:transparent!important;color:var(--ems-muted)!important;box-shadow:none!important;font-size:.72rem!important;font-weight:500!important;transform:none!important}
.ats-page .org-tab:hover{background:var(--ems-control-hover-bg)!important;color:var(--ems-text-deep)!important}
.ats-page .org-tab.is-active{border-color:var(--ems-primary)!important;background:var(--ems-primary)!important;color:var(--ems-on-primary)!important;box-shadow:none!important}
.ats-page .org-tab.is-active svg{color:var(--ems-on-primary)!important}
.ats-page .org-panel{padding:.65rem!important;background:var(--ems-surface-soft)!important}
.ats-page .org-grid{gap:.65rem!important;align-items:start!important}
.ats-page .org-card{border:1px solid var(--ems-border-light)!important;border-radius:8px!important;background:var(--ems-surface)!important;box-shadow:none!important;overflow:hidden!important}
.ats-page .org-card-head{min-height:2.75rem!important;padding:.55rem .65rem!important;border-bottom:1px solid var(--ems-border-light)!important;background:var(--ems-surface)!important}
.ats-page .org-card-head h3{font-size:.75rem!important;font-weight:600!important}
.ats-page .org-card-head span{font-size:.62rem!important}
.ats-page .org-card-body{padding:.65rem!important}
.ats-page .org-input,.ats-page .org-select{min-height:2.5rem!important;height:2.5rem!important;border-radius:6px!important;font-size:.75rem!important}
.ats-page .org-textarea{border-radius:6px!important;font-size:.75rem!important;min-height:4.5rem!important}
.ats-page .org-btn{min-height:2.5rem!important;border-radius:6px!important;font-size:.75rem!important;font-weight:600!important;transform:none!important}
.ats-page .org-btn-primary{border-color:var(--ems-primary)!important;background:var(--ems-primary)!important;background-image:none!important;color:var(--ems-on-primary)!important;box-shadow:none!important}
.ats-page .org-icon-btn{border-radius:6px!important;box-shadow:none!important;transform:none!important}
.ats-page .org-badge{border-radius:5px!important}
.ats-page .org-table-wrap{max-width:100%;overflow-x:auto!important;overflow-y:auto;scrollbar-width:thin}
.ats-page .org-table{font-size:.7rem!important}
.ats-page .org-table th{font-size:.62rem!important}
.ats-page .org-toast{z-index:1220!important}
.ats-page [data-attendance-settings-panel="policies"] [data-org-tab="cl"],
.ats-page [data-attendance-settings-panel="policies"] [data-org-tab-target="cl"],
.ats-page [data-attendance-settings-panel="policies"] [data-org-panel="cl"]{display:none!important}
.ats-page [data-attendance-settings-panel="workday"] [data-org-tab="payroll"],
.ats-page [data-attendance-settings-panel="workday"] [data-org-tab-target="payroll"],
.ats-page [data-attendance-settings-panel="workday"] [data-org-panel="payroll"]{display:none!important}
.ats-page[data-can-audit="0"] [data-org-tab="history"],
.ats-page[data-can-audit="0"] [data-org-tab="audit"],
.ats-page[data-can-audit="0"] [data-org-panel="history"],
.ats-page[data-can-audit="0"] [data-org-panel="audit"]{display:none!important}
.ats-page[data-can-manage="0"] .org-row-actions,.ats-page[data-can-manage="0"] .org-form-actions{display:none!important}

@media(max-width:1100px){.ats-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.ats-page .org-grid{grid-template-columns:1fr!important}}
@media(max-width:720px){.ats-actions,.ats-actions .ats-btn{width:100%}.ats-tabs{overflow:visible;flex-wrap:wrap}.ats-tab{flex:1 1 auto;justify-content:center}.ats-panel{padding:.55rem}}
@media(max-width:620px){.ats-kpis{grid-template-columns:1fr}.ats-section-head{align-items:flex-start}.ats-page .org-tabs,.ats-page .org-top-nav{align-items:stretch}.ats-page .org-tab{flex:1 1 100%;justify-content:flex-start}}
</style>

<script>
(function(){
    'use strict';
    var root=document.querySelector('[data-attendance-settings-page]');
    if(!root)return;
    var canManage=root.getAttribute('data-can-manage')==='1';
    var canAudit=root.getAttribute('data-can-audit')==='1';

    function selectTab(tab){
        var allowed=['policies','workday','calendar'];
        if(allowed.indexOf(tab)===-1)tab='policies';
        root.querySelectorAll('[data-attendance-settings-tab]').forEach(function(button){
            var active=button.getAttribute('data-attendance-settings-tab')===tab;
            button.classList.toggle('is-active',active);
            button.setAttribute('aria-selected',active?'true':'false');
        });
        root.querySelectorAll('[data-attendance-settings-panel]').forEach(function(panel){
            var active=panel.getAttribute('data-attendance-settings-panel')===tab;
            panel.classList.toggle('is-active',active);
            panel.hidden=!active;
        });
        try{sessionStorage.setItem('hrms_attendance_settings_tab',tab);}catch(e){}
        if(window.lucide)window.lucide.createIcons();
    }

    function enforcePermissions(){
        if(!canManage){
            root.querySelectorAll('.org-form').forEach(function(form){
                var card=form.closest('.org-card');
                if(card)card.hidden=true;
            });
            root.querySelectorAll('[data-org-action]').forEach(function(action){action.hidden=true;});
        }
        if(!canAudit){
            root.querySelectorAll('[data-org-tab="history"],[data-org-tab="audit"],[data-org-panel="history"],[data-org-panel="audit"]').forEach(function(el){el.hidden=true;});
        }
    }

    var initial='policies';
    try{
        initial=sessionStorage.getItem('hrms_attendance_settings_pending_tab')||sessionStorage.getItem('hrms_attendance_settings_tab')||'policies';
        sessionStorage.removeItem('hrms_attendance_settings_pending_tab');
    }catch(e){initial='policies';}
    root.querySelectorAll('[data-attendance-settings-tab]').forEach(function(button){button.addEventListener('click',function(){selectTab(button.getAttribute('data-attendance-settings-tab'));});});
    enforcePermissions();
    selectTab(initial);
})();
</script>
