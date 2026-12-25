<?php if (!function_exists('tm_exit_e')) { function tm_exit_e($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); } } ?>
<section class="talent-page talent-exit-page"
  data-endpoint="<?= site_url('hrms/admin/talent/exits') ?>"
  data-lookups-endpoint="<?= site_url('hrms/admin/talent/lookups') ?>"
  data-create-endpoint="<?= site_url('hrms/admin/talent/exits/create') ?>"
  data-approve-endpoint="<?= site_url('hrms/admin/talent/exits/approve') ?>"
  data-reject-endpoint="<?= site_url('hrms/admin/talent/exits/reject') ?>"
  data-clearance-endpoint="<?= site_url('hrms/admin/talent/exits/start-clearance') ?>"
  data-checklist-endpoint="<?= site_url('hrms/admin/talent/exits/checklist/update') ?>"
  data-checklist-requirements-endpoint="<?= site_url('hrms/admin/talent/exits/checklist-requirements') ?>"
  data-checklist-requirements-save-endpoint="<?= site_url('hrms/admin/talent/exits/checklist-requirements/save') ?>"
  data-checklist-requirements-delete-endpoint="<?= site_url('hrms/admin/talent/exits/checklist-requirements/delete') ?>"
  data-settlement-endpoint="<?= site_url('hrms/admin/talent/exits/final-settlement') ?>"
  data-complete-endpoint="<?= site_url('hrms/admin/talent/exits/complete') ?>">

<style>
.talent-exit-page{--tx-bg:var(--ems-surface);--tx-soft:var(--ems-surface-soft);--tx-control:var(--ems-control-bg);--tx-hover:var(--ems-control-hover-bg);--tx-text:var(--ems-text);--tx-deep:var(--ems-text-deep);--tx-muted:var(--ems-muted);--tx-border:var(--ems-border-card);--tx-border-soft:var(--ems-border-soft);--tx-primary:var(--ems-primary);--tx-primary-soft:var(--ems-primary-soft);--tx-shadow:var(--ems-shadow-card);--tx-focus:var(--ems-shadow-focus);--tx-radius:8px;--tx-radius-lg:8px;display:grid;gap:14px;color:var(--tx-text)}
.talent-exit-page *{box-sizing:border-box}.tx-subnav{display:flex;align-items:center;gap:5px;padding:5px;border:1px solid var(--tx-border);border-radius:var(--tx-radius-lg);background:var(--tx-soft);overflow:auto;scrollbar-width:none}.tx-subnav::-webkit-scrollbar{display:none}.tx-subnav a{height:34px;display:inline-flex;align-items:center;gap:6px;padding:0 11px;border-radius:11px;color:var(--tx-muted);font-size:12px;font-weight:600;white-space:nowrap;text-decoration:none;flex:0 0 auto}.tx-subnav a.active{background:var(--tx-bg);color:var(--tx-primary);box-shadow:var(--tx-shadow)}.tx-subnav svg{width:15px;height:15px}
.tx-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}.tx-title{display:flex;align-items:center;gap:10px}.tx-title-icon{width:38px;height:38px;display:grid;place-items:center;border-radius:12px;background:var(--tx-primary-soft);color:var(--tx-primary)}.tx-title-icon svg{width:18px;height:18px}.tx-title h1{margin:0;color:var(--tx-deep);font-size:clamp(22px,2.4vw,30px);line-height:1.08;font-weight:600;letter-spacing:-.035em}.tx-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.tx-btn{min-height:38px;border:1px solid var(--ems-border-control);border-radius:12px;background:var(--tx-bg);color:var(--tx-deep);display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:0 13px;font-size:12.5px;font-weight:600;cursor:pointer;text-decoration:none;transition:background .18s ease,border-color .18s ease,transform .18s ease}.tx-btn:hover{background:var(--tx-hover);border-color:var(--ems-border-control-hover);transform:translateY(-1px)}.tx-btn.primary{border-color:transparent;background:var(--ems-primary-gradient);color:#fff}.tx-btn.danger{border-color:rgba(239,68,68,.24);background:rgba(239,68,68,.08);color:var(--ems-red)}.tx-btn svg{width:15px;height:15px}
.tx-summary{display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:10px}.tx-summary-card{position:relative;display:grid;grid-template-columns:42px minmax(0,1fr);gap:11px;align-items:center;min-height:86px;padding:14px;border:1px solid var(--accent-border, var(--tx-border));border-radius:var(--tx-radius-lg);background:var(--accent-bg, var(--tx-bg));box-shadow:var(--tx-shadow);cursor:pointer;text-align:left;transition:transform .18s ease,border-color .18s ease,box-shadow .18s ease}.tx-summary-card:hover{transform:translateY(-1px);box-shadow:var(--ems-shadow-card-hover)}.tx-summary-card.active{border-color:var(--accent, var(--tx-primary));box-shadow:0 0 0 3px color-mix(in srgb,var(--accent,var(--tx-primary)) 14%,transparent),var(--tx-shadow)}.tx-num{width:42px;height:42px;border-radius:13px;display:grid;place-items:center;background:rgba(255,255,255,.68);border:1px solid rgba(15,35,29,.06);color:var(--accent,var(--tx-primary));font-size:18px;font-weight:700}.tx-summary-card strong{display:block;color:var(--tx-deep);font-size:13.5px;font-weight:650;line-height:1.2}.tx-summary-card small{display:block;margin-top:4px;color:var(--tx-muted);font-size:11.5px;font-weight:500;line-height:1.3}.tx-summary-card.all{--accent:var(--ems-primary);--accent-bg:color-mix(in srgb,var(--ems-primary) 8%,var(--tx-bg));--accent-border:color-mix(in srgb,var(--ems-primary) 18%,var(--tx-border))}.tx-summary-card.pending{--accent:var(--ems-orange);--accent-bg:rgba(245,158,11,.08);--accent-border:rgba(245,158,11,.20)}.tx-summary-card.notice{--accent:var(--ems-blue);--accent-bg:rgba(14,165,216,.08);--accent-border:rgba(14,165,216,.20)}.tx-summary-card.clearance{--accent:var(--ems-purple);--accent-bg:rgba(124,111,246,.08);--accent-border:rgba(124,111,246,.20)}.tx-summary-card.settlement{--accent:var(--ems-cyan);--accent-bg:rgba(6,182,212,.08);--accent-border:rgba(6,182,212,.20)}.tx-summary-card.completed{--accent:var(--ems-green);--accent-bg:rgba(0,150,108,.08);--accent-border:rgba(0,150,108,.20)}
.tx-panel{background:var(--tx-bg);border:1px solid var(--tx-border);border-radius:var(--tx-radius-lg);box-shadow:var(--tx-shadow);padding:15px;min-width:0;overflow:hidden}.tx-panel-head{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px}.tx-panel-head h2{margin:0;color:var(--tx-deep);font-size:15px;font-weight:600;letter-spacing:-.02em}.tx-filters{display:grid;grid-template-columns:minmax(200px,1fr) 170px 170px auto;gap:9px;align-items:center}.tx-input,.tx-select,.tx-textarea{width:100%;min-height:39px;border:1px solid var(--ems-border-control);border-radius:12px;background:var(--tx-control);color:var(--tx-deep);padding:0 11px;font-size:12.5px;font-weight:500;outline:none}.tx-textarea{min-height:88px;padding:11px;resize:vertical;line-height:1.45}.tx-input:focus,.tx-select:focus,.tx-textarea:focus{border-color:var(--ems-border-focus);box-shadow:var(--tx-focus);background:var(--tx-bg)}.tx-list{display:grid;gap:10px}.tx-row{display:grid;grid-template-columns:minmax(220px,1fr) 150px 150px 160px 112px;gap:12px;align-items:center;padding:13px;border:1px solid var(--tx-border);border-radius:var(--tx-radius);background:var(--tx-bg);transition:background .18s ease,border-color .18s ease,transform .18s ease}.tx-row:hover{background:var(--tx-soft);border-color:var(--ems-border-control-hover);transform:translateY(-1px)}.tx-main strong{display:block;color:var(--tx-deep);font-size:13.5px;font-weight:650;line-height:1.25}.tx-main small,.tx-cell small{display:block;margin-top:4px;color:var(--tx-muted);font-size:11.5px;font-weight:500;line-height:1.35}.tx-cell strong{display:block;color:var(--tx-deep);font-size:12.5px;font-weight:600}.tx-chip{min-height:24px;padding:4px 8px;border-radius:999px;background:color-mix(in srgb,var(--c,var(--tx-primary)) 11%,var(--tx-bg));color:var(--c,var(--tx-primary));display:inline-flex;align-items:center;gap:5px;font-size:11px;font-weight:650;text-transform:capitalize;line-height:1}.tx-chip.green{--c:var(--ems-green)}.tx-chip.orange{--c:var(--ems-orange)}.tx-chip.red{--c:var(--ems-red)}.tx-chip.blue{--c:var(--ems-blue)}.tx-chip.purple{--c:var(--ems-purple)}.tx-chip.cyan{--c:var(--ems-cyan)}.tx-chip.muted{--c:var(--tx-muted)}.tx-progress{height:8px;border-radius:999px;overflow:hidden;background:var(--tx-soft);border:1px solid var(--tx-border-soft);margin-top:8px}.tx-progress span{height:100%;display:block;border-radius:999px;background:var(--c,var(--tx-primary));width:0%}.tx-mini{height:31px;border:1px solid var(--ems-border-control);border-radius:10px;background:var(--tx-control);color:var(--tx-deep);display:inline-flex;align-items:center;justify-content:center;padding:0 10px;font-size:11.5px;font-weight:600;cursor:pointer}.tx-mini:hover{background:var(--tx-hover)}.tx-empty{padding:20px;border:1px dashed var(--tx-border);border-radius:var(--tx-radius);color:var(--tx-muted);background:var(--tx-soft);font-size:13px;font-weight:500;text-align:center}.tx-state{min-height:120px;display:grid;place-items:center}
.tx-drawer{position:fixed;inset:0;z-index:1800;display:none}.tx-drawer.open{display:block}.tx-backdrop{position:absolute;inset:0;background:var(--ems-backdrop-bg);backdrop-filter:blur(3px)}.tx-drawer-panel{position:absolute;top:0;right:0;width:min(560px,100%);height:100%;background:var(--tx-bg);border-left:1px solid var(--tx-border);box-shadow:-20px 0 45px rgba(0,0,0,.16);padding:18px;overflow:auto}.tx-drawer-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;border-bottom:1px solid var(--tx-border);padding-bottom:14px;margin-bottom:14px}.tx-drawer-head h3{margin:0;color:var(--tx-deep);font-size:18px;font-weight:650}.tx-drawer-head small{display:block;margin-top:4px;color:var(--tx-muted);font-size:12px}.tx-icon-btn{width:36px;height:36px;display:grid;place-items:center;border-radius:12px;background:var(--tx-control);border:1px solid var(--ems-border-control);color:var(--tx-deep);cursor:pointer}.tx-icon-btn svg{width:16px;height:16px}.tx-detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin-bottom:14px}.tx-detail{padding:12px;border:1px solid var(--tx-border);border-radius:13px;background:var(--tx-soft)}.tx-detail span{display:block;color:var(--tx-muted);font-size:11px;font-weight:650;text-transform:uppercase;letter-spacing:.04em}.tx-detail strong{display:block;margin-top:5px;color:var(--tx-deep);font-size:13px;font-weight:600}.tx-checklist{display:grid;gap:8px}.tx-task{display:grid;grid-template-columns:1fr auto;gap:10px;align-items:center;padding:11px;border:1px solid var(--tx-border);border-radius:13px;background:var(--tx-bg)}.tx-task strong{display:block;color:var(--tx-deep);font-size:12.5px;font-weight:650}.tx-task small{display:block;margin-top:3px;color:var(--tx-muted);font-size:11.5px}.tx-drawer-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px}.tx-modal{position:fixed;inset:0;z-index:1900;display:none}.tx-modal.open{display:block}.tx-modal-card{position:relative;z-index:2;width:min(780px,calc(100% - 28px));max-height:calc(100vh - 42px);overflow:auto;margin:21px auto;background:var(--tx-bg);border:1px solid var(--tx-border);border-radius:18px;box-shadow:0 24px 70px rgba(0,0,0,.22);padding:18px}.tx-modal-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:14px}.tx-modal-head h3{margin:0;color:var(--tx-deep);font-size:18px;font-weight:650}.tx-form{display:grid;gap:12px}.tx-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.tx-field{display:grid;gap:5px;color:var(--tx-muted);font-size:11.5px;font-weight:650}.tx-field.full{grid-column:1/-1}.tx-modal-actions{display:flex;justify-content:flex-end;gap:8px;flex-wrap:wrap;border-top:1px solid var(--tx-border);padding-top:13px;margin-top:4px}
@media(max-width:1080px){.tx-filters{grid-template-columns:1fr 1fr}.tx-row{grid-template-columns:1fr 1fr}.tx-row-actions{grid-column:1/-1}.tx-detail-grid{grid-template-columns:1fr}}@media(max-width:720px){.tx-head{align-items:flex-start;flex-direction:column}.tx-actions,.tx-btn{width:100%}.tx-summary{grid-template-columns:1fr}.tx-filters,.tx-form-grid{grid-template-columns:1fr}.tx-row{grid-template-columns:1fr}.tx-panel,.tx-modal-card,.tx-drawer-panel{padding:14px}.tx-subnav a{height:33px;padding:0 10px}.tx-title h1{font-size:22px}}

.tx-modal-note{margin:4px 0 0;color:var(--tx-muted);font-size:12px;font-weight:500;line-height:1.45}.tx-config-row{align-items:center;border-radius:var(--tx-radius)!important}.tx-config-row.is-locked{background:color-mix(in srgb,var(--tx-primary) 7%,var(--tx-bg));border-color:color-mix(in srgb,var(--tx-primary) 18%,var(--tx-border))}.tx-config-row small{display:flex;align-items:center;gap:6px;flex-wrap:wrap}.tx-mini-chip,.tx-lock-note{min-height:22px;display:inline-flex;align-items:center;gap:5px;padding:0 7px;border-radius:5px;background:var(--tx-primary-soft);color:var(--tx-primary);font-size:11px;font-weight:600;white-space:nowrap}.tx-lock-note svg{width:13px;height:13px}.tx-btn,.tx-mini,.tx-input,.tx-select,.tx-icon-btn{border-radius:6px!important}.tx-panel,.tx-row,.tx-modal-card,.tx-drawer-card,.tx-summary-card{border-radius:8px!important}.tx-chip{border-radius:5px!important}

</style>

<nav class="tx-subnav" aria-label="Talent Management navigation">
  <a href="#talent-overview"><i data-lucide="layout-dashboard"></i><span>Overview</span></a>
  <a href="#talent-hiring-requests"><i data-lucide="send"></i><span>Hiring</span></a>
  <a href="#talent-job-openings"><i data-lucide="briefcase-business"></i><span>Jobs</span></a>
  <a href="#talent-candidates"><i data-lucide="users"></i><span>Candidates</span></a>
  <a href="#talent-interviews"><i data-lucide="calendar-days"></i><span>Interviews</span></a>
  <a href="#talent-offers"><i data-lucide="file-check-2"></i><span>Offers</span></a>
  <a href="#talent-onboarding"><i data-lucide="user-plus"></i><span>Onboarding</span></a>
  <a href="#talent-public-forms"><i data-lucide="link"></i><span>Public Forms</span></a>
  <a href="#talent-exit-management" class="active"><i data-lucide="log-out"></i><span>Exit</span></a>
</nav>

<header class="tx-head">
  <div class="tx-title">
    <span class="tx-title-icon"><i data-lucide="log-out"></i></span>
    <h1>Exit Management</h1>
  </div>
  <div class="tx-actions">
    <button type="button" class="tx-btn" data-open-checklist-config><i data-lucide="list-checks"></i> Checklist Setup</button>
    <button type="button" class="tx-btn" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
    <button type="button" class="tx-btn primary" data-open-create><i data-lucide="plus"></i> Create Exit</button>
  </div>
</header>

<div class="tx-summary" data-summary></div>

<section class="tx-panel">
  <div class="tx-panel-head">
    <h2>Exit Records</h2>
    <div class="tx-filters">
      <input class="tx-input" type="search" placeholder="Search employee, code, email..." data-search>
      <select class="tx-select" data-status-filter>
        <option value="">All statuses</option>
        <option value="submitted">Pending Review</option>
        <option value="notice_period">Notice Period</option>
        <option value="clearance_pending">Clearance Pending</option>
        <option value="final_settlement_pending">Final Settlement</option>
        <option value="completed">Completed</option>
        <option value="rejected">Rejected</option>
      </select>
      <select class="tx-select" data-rehire-filter>
        <option value="">All rehire status</option>
        <option value="eligible">Rehire eligible</option>
        <option value="review_required">Review required</option>
        <option value="not_eligible">Not eligible</option>
      </select>
      <button type="button" class="tx-btn" data-clear-filters>Clear</button>
    </div>
  </div>
  <div class="tx-list" data-list>
    <div class="tx-state"><span class="tx-chip muted">Loading exits...</span></div>
  </div>
</section>

<div class="tx-drawer" data-drawer aria-hidden="true">
  <div class="tx-backdrop" data-close-drawer></div>
  <aside class="tx-drawer-panel" role="dialog" aria-modal="true">
    <div data-drawer-content></div>
  </aside>
</div>

<div class="tx-modal" data-create-modal aria-hidden="true">
  <div class="tx-backdrop" data-close-create></div>
  <div class="tx-modal-card" role="dialog" aria-modal="true">
    <div class="tx-modal-head">
      <div><h3>Create Exit Record</h3></div>
      <button type="button" class="tx-icon-btn" data-close-create><i data-lucide="x"></i></button>
    </div>
    <div class="tx-form" data-create-form>
      <div class="tx-form-grid">
        <label class="tx-field"><span>Employee</span><select class="tx-select" name="user_id" data-employee-select></select></label>
        <label class="tx-field"><span>Exit Type</span><select class="tx-select" name="exit_type"><option value="resignation">Resignation</option><option value="termination">Termination</option><option value="contract_end">Contract End</option><option value="internship_end">Internship End</option><option value="retirement">Retirement</option><option value="absconding">Absconding</option><option value="mutual_separation">Mutual Separation</option><option value="other">Other</option></select></label>
        <label class="tx-field"><span>Requested Last Working Date</span><input class="tx-input" type="date" name="requested_last_working_date"></label>
        <label class="tx-field"><span>Rehire Eligibility</span><select class="tx-select" name="rehire_eligibility"><option value="review_required">Review Required</option><option value="eligible">Eligible</option><option value="not_eligible">Not Eligible</option></select></label>
        <label class="tx-field full"><span>Reason</span><textarea class="tx-textarea" name="reason" placeholder="Short reason or note for the exit record"></textarea></label>
        <label class="tx-field full"><span>Rehire Note</span><textarea class="tx-textarea" name="rehire_note" placeholder="Optional note for future rehire decisions"></textarea></label>
        <label class="tx-field full" style="display:flex;gap:9px;align-items:center"><input type="checkbox" name="replacement_required" value="1"> <span>Replacement hiring may be required</span></label>
      </div>
      <div class="tx-modal-actions">
        <button type="button" class="tx-btn" data-close-create>Cancel</button>
        <button type="button" class="tx-btn primary" data-create-submit>Create Exit</button>
      </div>
    </div>
  </div>
</div>

<div class="tx-modal" data-action-modal aria-hidden="true">
  <div class="tx-backdrop" data-close-action></div>
  <div class="tx-modal-card" role="dialog" aria-modal="true">
    <div class="tx-modal-head">
      <div><h3 data-action-title>Confirm Action</h3></div>
      <button type="button" class="tx-icon-btn" data-close-action><i data-lucide="x"></i></button>
    </div>
    <div class="tx-form" data-action-form>
      <div data-action-fields></div>
      <div class="tx-modal-actions">
        <button type="button" class="tx-btn" data-close-action>Cancel</button>
        <button type="button" class="tx-btn primary" data-action-submit>Confirm</button>
      </div>
    </div>
  </div>
</div>

<div class="tx-modal" data-checklist-req-modal aria-hidden="true">
  <div class="tx-backdrop" data-close-checklist-config></div>
  <div class="tx-modal-card" role="dialog" aria-modal="true">
    <div class="tx-modal-head">
      <div><h3>Exit Checklist Setup</h3><p class="tx-modal-note">Create custom clearance items. eFactor / ERP deactivation and final closure stay locked.</p></div>
      <button type="button" class="tx-icon-btn" data-close-checklist-config><i data-lucide="x"></i></button>
    </div>
    <div class="tx-form" data-checklist-req-form>
      <div class="tx-form-grid">
        <label class="tx-field full"><span>Item title</span><input class="tx-input" type="text" name="item_title" required placeholder="Custom exit checklist item"></label>
        <label class="tx-field"><span>Item type</span><select class="tx-select" name="item_type"><option value="handover">Handover</option><option value="asset_return">Asset return</option><option value="document">Document</option><option value="attendance">Attendance</option><option value="payroll">Payroll</option><option value="system_access">System access</option><option value="other">Other</option></select></label>
        <label class="tx-field"><span>Required</span><select class="tx-select" name="is_required"><option value="1">Required</option><option value="0">Optional</option></select></label>
        <label class="tx-field"><span>Sort order</span><input class="tx-input" type="number" name="sort_order" value="0" min="0"></label>
      </div>
      <div class="tx-modal-actions" style="border-top:0;padding-top:0;margin-top:0">
        <button type="button" class="tx-btn primary" data-save-checklist-req>Save item</button>
      </div>
    </div>
    <div class="tx-list" data-checklist-req-list style="margin-top:12px"></div>
  </div>
</div>

<script>
(function(){
  "use strict";
  var root = document.currentScript.closest('.talent-exit-page');
  if (!root) return;

  var endpoints = {
    list: root.getAttribute('data-endpoint') || '',
    lookups: root.getAttribute('data-lookups-endpoint') || '',
    create: root.getAttribute('data-create-endpoint') || '',
    approve: root.getAttribute('data-approve-endpoint') || '',
    reject: root.getAttribute('data-reject-endpoint') || '',
    clearance: root.getAttribute('data-clearance-endpoint') || '',
    checklist: root.getAttribute('data-checklist-endpoint') || '',
    checklistRequirements: root.getAttribute('data-checklist-requirements-endpoint') || '',
    checklistRequirementsSave: root.getAttribute('data-checklist-requirements-save-endpoint') || '',
    checklistRequirementsDelete: root.getAttribute('data-checklist-requirements-delete-endpoint') || '',
    settlement: root.getAttribute('data-settlement-endpoint') || '',
    complete: root.getAttribute('data-complete-endpoint') || ''
  };

  var state = { rows: [], lookups: { employees: [] }, status: '', search: '', rehire: '' };
  var els = {
    summary: root.querySelector('[data-summary]'), list: root.querySelector('[data-list]'), search: root.querySelector('[data-search]'), status: root.querySelector('[data-status-filter]'), rehire: root.querySelector('[data-rehire-filter]'), drawer: root.querySelector('[data-drawer]'), drawerContent: root.querySelector('[data-drawer-content]'), createModal: root.querySelector('[data-create-modal]'), actionModal: root.querySelector('[data-action-modal]'), actionFields: root.querySelector('[data-action-fields]'), checklistReqModal: root.querySelector('[data-checklist-req-modal]'), checklistReqForm: root.querySelector('[data-checklist-req-form]'), checklistReqList: root.querySelector('[data-checklist-req-list]')
  };

  function esc(v){ return String(v == null ? '' : v).replace(/[&<>'"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#039;','"':'&quot;'}[c];}); }
  function n(v){ var x=parseInt(v,10); return isNaN(x)?0:x; }
  function toast(message,type){
    if(window.HRMSApp&&typeof window.HRMSApp.toast==='function'){window.HRMSApp.toast(message,type||'info');return;}
    if(window.HRMS_ADMIN&&typeof window.HRMS_ADMIN.showToast==='function'){window.HRMS_ADMIN.showToast(message,type||'info');return;}
    var host=document.getElementById('hrmsSoftToastHost');
    if(!host){host=document.createElement('div');host.id='hrmsSoftToastHost';host.style.cssText='position:fixed;top:18px;right:18px;z-index:99999;display:grid;gap:8px;width:min(360px,calc(100vw - 28px));pointer-events:none;';document.body.appendChild(host);}
    var el=document.createElement('div');
    var bg=(type==='error'||type==='danger')?'#b91c1c':(type==='success'?'#047857':'#0f172a');
    el.style.cssText='background:'+bg+';color:#fff;border-radius:10px;padding:10px 12px;font:600 12.5px/1.4 Outfit,system-ui,sans-serif;box-shadow:0 10px 30px rgba(15,23,42,.18);';
    el.textContent=String(message||'');host.appendChild(el);setTimeout(function(){if(el.parentNode)el.parentNode.removeChild(el);},3200);
  }
  function icon(){ if(window.lucide&&typeof window.lucide.createIcons==='function'){window.lucide.createIcons();} }
  function statusLabel(s){ return String(s||'').replace(/_/g,' ').replace(/\b\w/g,function(m){return m.toUpperCase();}); }
  function statusClass(s){ if(s==='completed')return 'green'; if(s==='rejected'||s==='cancelled')return 'red'; if(s==='notice_period'||s==='approved')return 'blue'; if(s==='clearance_pending'||s==='ready_to_exit')return 'purple'; if(s==='final_settlement_pending')return 'cyan'; if(s==='submitted'||s==='under_review')return 'orange'; return 'muted'; }
  function moneyDate(d){ return d ? esc(d) : 'Not set'; }

  function getJson(url){ return fetch(url,{headers:{'X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'}).then(parse); }
  function postJson(url,payload){ return fetch(url,{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},credentials:'same-origin',body:JSON.stringify(payload||{})}).then(parse); }
  function parse(res){ return res.json().then(function(json){ if(!res.ok||json.success===false){throw new Error(json.message||'Request failed');} return json; }); }

  function query(){ var params = new URLSearchParams(); if(state.status) params.set('status',state.status); if(state.search) params.set('q',state.search); return endpoints.list + (params.toString() ? '?' + params.toString() : ''); }
  function load(){ els.list.innerHTML='<div class="tx-state"><span class="tx-chip muted">Loading exits...</span></div>'; return Promise.all([getJson(query()), getJson(endpoints.lookups)]).then(function(res){ state.rows = (res[0].data && res[0].data.rows) || []; state.lookups = res[1].data || {employees:[]}; render(); }).catch(function(err){ els.list.innerHTML='<div class="tx-empty">'+esc(err.message)+'</div>'; toast(err.message,'error'); }); }

  function filtered(){ var rows = state.rows.slice(); if(state.rehire){ rows = rows.filter(function(r){ return String(r.rehire_eligibility||'')===state.rehire; }); } return rows; }
  function countFor(fn){ return state.rows.filter(fn).length; }
  function renderSummary(){ var cards=[
    ['','all','All Exits',state.rows.length,'Complete exit workload'],
    ['submitted','pending','Pending Review',countFor(function(r){return ['submitted','under_review'].indexOf(r.status)>=0;}),'Needs decision'],
    ['notice_period','notice','Notice Period',countFor(function(r){return r.status==='notice_period';}),'Approved exits'],
    ['clearance_pending','clearance','Clearance',countFor(function(r){return ['clearance_pending','ready_to_exit'].indexOf(r.status)>=0;}),'Checklist in progress'],
    ['final_settlement_pending','settlement','Final Settlement',countFor(function(r){return r.status==='final_settlement_pending';}),'Payroll handoff'],
    ['completed','completed','Completed',countFor(function(r){return r.status==='completed';}),'Closed exits']
  ];
  els.summary.innerHTML = cards.map(function(c){return '<button type="button" class="tx-summary-card '+c[1]+' '+(state.status===c[0]?'active':'')+'" data-summary-status="'+esc(c[0])+'"><span class="tx-num">'+c[3]+'</span><span><strong>'+esc(c[2])+'</strong><small>'+esc(c[4])+'</small></span></button>';}).join(''); }

  function rowHtml(r){ var progress=n(r.progress_percent); var status=r.status||''; var name=r.employee_name||'Unknown employee'; return '<article class="tx-row" data-row-id="'+esc(r.id)+'">'
    +'<div class="tx-main"><strong>'+esc(name)+'</strong><small>'+esc(r.employee_code||'No code')+' · '+esc(r.department_name||'No department')+' · '+esc(r.designation_name||'No designation')+'</small></div>'
    +'<div class="tx-cell"><strong>'+esc(statusLabel(r.exit_type))+'</strong><small>Exit type</small></div>'
    +'<div class="tx-cell"><strong>'+moneyDate(r.approved_last_working_date||r.requested_last_working_date)+'</strong><small>Last working date</small></div>'
    +'<div class="tx-cell"><span class="tx-chip '+statusClass(status)+'">'+esc(statusLabel(status))+'</span><div class="tx-progress" style="--c:var(--ems-primary)"><span style="width:'+progress+'%"></span></div><small>'+progress+'% clearance</small></div>'
    +'<div class="tx-row-actions"><button type="button" class="tx-mini" data-view="'+esc(r.id)+'">Open</button></div>'
    +'</article>'; }
  function renderList(){ var rows=filtered(); if(!rows.length){ els.list.innerHTML='<div class="tx-empty">No exit records found for this view.</div>'; return; } els.list.innerHTML=rows.map(rowHtml).join(''); }
  function render(){ renderSummary(); renderList(); icon(); }

  function populateEmployees(){ var select=root.querySelector('[data-employee-select]'); if(!select)return; var opts=['<option value="">Select employee</option>']; (state.lookups.employees||[]).forEach(function(e){ opts.push('<option value="'+esc(e.id)+'">'+esc((e.employee_code?e.employee_code+' · ':'')+(e.name||'Employee'))+'</option>'); }); select.innerHTML=opts.join(''); }
  function openCreate(){ populateEmployees(); els.createModal.classList.add('open'); els.createModal.setAttribute('aria-hidden','false'); icon(); }
  function closeCreate(){ if(document.activeElement&&els.createModal.contains(document.activeElement)){document.activeElement.blur();} els.createModal.classList.remove('open'); els.createModal.setAttribute('aria-hidden','true'); }
  function val(name,scope){ var el=(scope||root).querySelector('[name="'+name+'"]'); if(!el)return ''; if(el.type==='checkbox')return el.checked?'1':''; return el.value; }
  function createExit(){ var scope=els.createModal; var payload={user_id:val('user_id',scope),exit_type:val('exit_type',scope),requested_last_working_date:val('requested_last_working_date',scope),reason:val('reason',scope),rehire_eligibility:val('rehire_eligibility',scope),rehire_note:val('rehire_note',scope),replacement_required:val('replacement_required',scope)}; postJson(endpoints.create,payload).then(function(){ closeCreate(); toast('Exit record created.','success'); return load(); }).catch(function(err){ toast(err.message,'error'); }); }

  function findRow(id){ id=n(id); return state.rows.find(function(r){return n(r.id)===id;}) || null; }
  function openDrawer(id){ var r=findRow(id); if(!r)return; var tasks=r.checklist||[]; var progress=n(r.progress_percent); els.drawerContent.innerHTML='<div class="tx-drawer-head"><div><h3>'+esc(r.employee_name||'Employee')+'</h3><small>'+esc(r.employee_code||'No code')+' · '+esc(r.work_email||'No email')+'</small></div><button class="tx-icon-btn" data-close-drawer type="button"><i data-lucide="x"></i></button></div>'
    +'<div class="tx-detail-grid"><div class="tx-detail"><span>Status</span><strong>'+esc(statusLabel(r.status))+'</strong></div><div class="tx-detail"><span>Last Working Date</span><strong>'+moneyDate(r.approved_last_working_date||r.requested_last_working_date)+'</strong></div><div class="tx-detail"><span>Exit Type</span><strong>'+esc(statusLabel(r.exit_type))+'</strong></div><div class="tx-detail"><span>Rehire</span><strong>'+esc(statusLabel(r.rehire_eligibility||'review_required'))+'</strong></div></div>'
    +'<section class="tx-panel" style="box-shadow:none;margin-bottom:14px"><div class="tx-panel-head"><h2>Clearance Checklist</h2><span class="tx-chip '+(progress>=100?'green':'purple')+'">'+progress+'%</span></div><div class="tx-progress"><span style="width:'+progress+'%"></span></div><div class="tx-checklist" style="margin-top:12px">'+(tasks.length?tasks.map(function(t){var done=t.status==='completed';return '<div class="tx-task"><div><strong>'+esc(t.item_title)+'</strong><small>'+esc(statusLabel(t.item_type))+' · '+esc(statusLabel(t.status))+'</small></div><button type="button" class="tx-mini" data-task-id="'+esc(t.id)+'" data-task-status="'+(done?'pending':'completed')+'">'+(done?'Mark Pending':'Complete')+'</button></div>';}).join(''):'<div class="tx-empty">Checklist will be created when clearance starts.</div>')+'</div></section>'
    +'<section class="tx-panel" style="box-shadow:none"><div class="tx-panel-head"><h2>Actions</h2></div><div class="tx-drawer-actions">'+actionButtons(r)+'</div></section>';
    els.drawer.dataset.currentId=String(r.id); els.drawer.classList.add('open'); els.drawer.setAttribute('aria-hidden','false'); icon(); }
  function closeDrawer(){ if(document.activeElement&&els.drawer.contains(document.activeElement)){document.activeElement.blur();} els.drawer.classList.remove('open'); els.drawer.setAttribute('aria-hidden','true'); }
  function actionButtons(r){ var id=esc(r.id), s=r.status||''; var out=[]; if(['submitted','under_review'].indexOf(s)>=0){out.push('<button class="tx-btn primary" data-action="approve" data-id="'+id+'">Approve</button>'); out.push('<button class="tx-btn danger" data-action="reject" data-id="'+id+'">Reject</button>');} if(['approved','notice_period'].indexOf(s)>=0){out.push('<button class="tx-btn primary" data-action="clearance" data-id="'+id+'">Start Clearance</button>');} if(s==='clearance_pending'||s==='ready_to_exit'){out.push('<button class="tx-btn primary" data-action="settlement" data-id="'+id+'">Send to Settlement</button>');} if(s==='final_settlement_pending'||s==='ready_to_exit'){out.push('<button class="tx-btn primary" data-action="complete" data-id="'+id+'">Complete Exit</button>');} if(!out.length){out.push('<span class="tx-chip muted">No action needed</span>');} return out.join(''); }

  function openAction(action,id){ var r=findRow(id); if(!r)return; els.actionModal.dataset.pendingId=String(r.id); els.actionModal.dataset.pendingAction=action; var title='Confirm Action', fields=''; if(action==='approve'){ title='Approve Exit'; fields='<div class="tx-form-grid"><label class="tx-field"><span>Approved Last Working Date</span><input class="tx-input" type="date" name="approved_last_working_date" value="'+esc(r.approved_last_working_date||r.requested_last_working_date||'')+'"></label><label class="tx-field"><span>Rehire Eligibility</span><select class="tx-select" name="rehire_eligibility"><option value="review_required">Review Required</option><option value="eligible">Eligible</option><option value="not_eligible">Not Eligible</option></select></label><label class="tx-field full"><span>Rehire Note</span><textarea class="tx-textarea" name="rehire_note">'+esc(r.rehire_note||'')+'</textarea></label></div>'; }
    else if(action==='reject'){ title='Reject Exit'; fields='<label class="tx-field"><span>Reason / Review Note</span><textarea class="tx-textarea" name="reason" placeholder="Why is this exit rejected?"></textarea></label>'; }
    else if(action==='complete'){ title='Complete Exit'; fields='<div class="tx-form-grid"><label class="tx-field"><span>Final Last Working Date</span><input class="tx-input" type="date" name="approved_last_working_date" value="'+esc(r.approved_last_working_date||r.requested_last_working_date||'')+'"></label><label class="tx-field"><span>Rehire Eligibility</span><select class="tx-select" name="rehire_eligibility"><option value="review_required">Review Required</option><option value="eligible">Eligible</option><option value="not_eligible">Not Eligible</option></select></label><label class="tx-field full"><span>Final Note</span><textarea class="tx-textarea" name="rehire_note">'+esc(r.rehire_note||'')+'</textarea></label></div>'; }
    else if(action==='settlement'){ title='Move to Final Settlement'; fields='<div class="tx-empty">This moves the exit record to payroll/final settlement pending.</div>'; }
    else { title='Start Clearance'; fields='<div class="tx-empty">This creates default checklist items if missing and starts clearance tracking.</div>'; }
    els.actionModal.querySelector('[data-action-title]').textContent=title; els.actionFields.innerHTML=fields; els.actionModal.classList.add('open'); els.actionModal.setAttribute('aria-hidden','false'); icon(); }
  function closeAction(){ if(document.activeElement&&els.actionModal.contains(document.activeElement)){document.activeElement.blur();} els.actionModal.classList.remove('open'); els.actionModal.setAttribute('aria-hidden','true'); }
  function submitAction(){ var action=els.actionModal.dataset.pendingAction||'', id=els.actionModal.dataset.pendingId||''; var scope=els.actionModal; var payload={id:id,exit_id:id}; if(action==='approve'||action==='complete'){ payload.approved_last_working_date=val('approved_last_working_date',scope); payload.rehire_eligibility=val('rehire_eligibility',scope); payload.rehire_note=val('rehire_note',scope); } if(action==='reject'){ payload.reason=val('reason',scope); } var map={approve:endpoints.approve,reject:endpoints.reject,clearance:endpoints.clearance,settlement:endpoints.settlement,complete:endpoints.complete}; if(!map[action]){toast('Action endpoint missing.','error');return;} postJson(map[action],payload).then(function(){ closeAction(); closeDrawer(); toast('Exit action completed.','success'); return load(); }).catch(function(err){ toast(err.message,'error'); }); }
  function updateTask(itemId,status){ var exitId=els.drawer.dataset.currentId||''; postJson(endpoints.checklist,{id:itemId,item_id:itemId,exit_id:exitId,status:status}).then(function(){ toast('Checklist updated.','success'); return load(); }).then(function(){ openDrawer(exitId); }).catch(function(err){ toast(err.message,'error'); }); }

  function openChecklistConfig(){ if(!els.checklistReqModal)return; els.checklistReqModal.classList.add('open'); els.checklistReqModal.setAttribute('aria-hidden','false'); loadChecklistRequirements(); icon(); }
  function closeChecklistConfig(){ if(document.activeElement&&els.checklistReqModal&&els.checklistReqModal.contains(document.activeElement)){document.activeElement.blur();} if(els.checklistReqModal){els.checklistReqModal.classList.remove('open'); els.checklistReqModal.setAttribute('aria-hidden','true');} }
  function loadChecklistRequirements(){ if(!els.checklistReqList)return; els.checklistReqList.innerHTML='<div class="tx-state"><span class="tx-chip muted">Loading template...</span></div>'; getJson(endpoints.checklistRequirements+'?is_active=1').then(function(res){ var rows=(res.data&&res.data.rows)||[]; if(!rows.length){ els.checklistReqList.innerHTML='<div class="tx-empty">No custom checklist items configured yet. Locked eFactor exit workflow items will still be created automatically.</div>'; return; } els.checklistReqList.innerHTML=rows.map(function(row){ var locked=['efactor_access_deactivation','exit_closure_confirmation'].indexOf(String(row.item_key||''))>=0; var badge=locked?'Locked workflow':'Custom'; var del=(!locked&&num(row.id)>0)?'<button type="button" class="tx-mini" data-delete-checklist-req="'+esc(row.id)+'">Delete</button>':''; return '<article class="tx-task tx-config-row '+(locked?'is-locked':'')+'"><div><strong>'+esc(row.item_title)+'</strong><small><span class="tx-mini-chip">'+esc(badge)+'</span><span>'+esc(statusLabel(row.item_type))+'</span><span>'+(num(row.is_required)?'Required':'Optional')+'</span><span>Sort '+num(row.sort_order)+'</span></small></div>'+(locked?'<span class="tx-lock-note"><i data-lucide="lock-keyhole"></i> Locked</span>':del)+'</article>'; }).join(''); icon(); }).catch(function(err){ els.checklistReqList.innerHTML='<div class="tx-empty">'+esc(err.message)+'</div>'; toast(err.message,'error'); }); }
  function saveChecklistRequirement(){ if(!els.checklistReqForm)return; var payload={ item_title:val('item_title',els.checklistReqForm), item_type:val('item_type',els.checklistReqForm), is_required:val('is_required',els.checklistReqForm), sort_order:val('sort_order',els.checklistReqForm) }; postJson(endpoints.checklistRequirementsSave,payload).then(function(){ toast('Checklist item saved.','success'); els.checklistReqForm.reset(); loadChecklistRequirements(); }).catch(function(err){ toast(err.message,'error'); }); }
  function deleteChecklistRequirement(id){ if(!id||!confirm('Delete this custom checklist item?'))return; postJson(endpoints.checklistRequirementsDelete,{id:id}).then(function(){ toast('Checklist item deleted.','success'); loadChecklistRequirements(); }).catch(function(err){ toast(err.message,'error'); }); }

  root.addEventListener('click',function(e){ var t=e.target.closest('button,a'); if(!t)return; if(t.matches('[data-refresh]')){load();} if(t.matches('[data-open-create]')){openCreate();} if(t.matches('[data-close-create]')){closeCreate();} if(t.matches('[data-create-submit]')){createExit();} if(t.matches('[data-open-checklist-config]')){openChecklistConfig();} if(t.matches('[data-close-checklist-config]')){closeChecklistConfig();} if(t.matches('[data-save-checklist-req]')){saveChecklistRequirement();} if(t.matches('[data-delete-checklist-req]')){deleteChecklistRequirement(t.getAttribute('data-delete-checklist-req'));} if(t.matches('[data-summary-status]')){state.status=t.getAttribute('data-summary-status')||''; els.status.value=state.status; load();} if(t.matches('[data-clear-filters]')){state.status='';state.search='';state.rehire='';els.status.value='';els.search.value='';els.rehire.value='';load();} if(t.matches('[data-view]')){openDrawer(t.getAttribute('data-view'));} if(t.matches('[data-close-drawer]')){closeDrawer();} if(t.matches('[data-action]')){openAction(t.getAttribute('data-action'),t.getAttribute('data-id'));} if(t.matches('[data-close-action]')){closeAction();} if(t.matches('[data-action-submit]')){submitAction();} if(t.matches('[data-task-id]')){updateTask(t.getAttribute('data-task-id'),t.getAttribute('data-task-status'));} });
  els.status.addEventListener('change',function(){state.status=this.value;load();}); els.rehire.addEventListener('change',function(){state.rehire=this.value;renderList();}); els.search.addEventListener('input',function(){state.search=this.value.trim(); clearTimeout(els.search._t); els.search._t=setTimeout(load,350);});
  load();
})();
</script>
</section>
