<?php
if (!function_exists('hpc_e')) {
    function hpc_e($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
}

$plans = is_array($plans ?? null) ? $plans : array();
$coverage = is_array($coverage ?? null) ? $coverage : array('summary' => array(), 'rows' => array());
$lookups = is_array($lookups ?? null) ? $lookups : array();
$headcountDataUrl = $headcountDataUrl ?? site_url('hrms/admin/headcount-plan/data');
$headcountSaveUrl = $headcountSaveUrl ?? site_url('hrms/admin/headcount-plan/save');
$headcountStatusUrl = $headcountStatusUrl ?? site_url('hrms/admin/headcount-plan/status');
?>
<section class="erp-page hpc-page"
    data-hpc-root
    data-data-endpoint="<?= hpc_e($headcountDataUrl) ?>"
    data-save-endpoint="<?= hpc_e($headcountSaveUrl) ?>"
    data-status-endpoint="<?= hpc_e($headcountStatusUrl) ?>"
    data-initial='<?= hpc_e(json_encode(array('plans' => $plans, 'coverage' => $coverage, 'lookups' => $lookups), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)) ?>'>
<style>
.hpc-page {
    --hpc-bg: var(--ems-surface);
    --hpc-soft: var(--ems-surface-soft);
    --hpc-control: var(--ems-control-bg);
    --hpc-hover: var(--ems-control-hover-bg);
    --hpc-text: var(--ems-text);
    --hpc-deep: var(--ems-text-deep);
    --hpc-muted: var(--ems-muted);
    --hpc-border: var(--ems-border-card);
    --hpc-border-soft: var(--ems-border-soft);
    --hpc-border-control: var(--ems-border-control);
    --hpc-primary: var(--ems-primary);
    --hpc-primary-soft: var(--ems-primary-soft);
    --hpc-action: var(--ems-primary);
    --hpc-on-solid: var(--ems-on-primary, var(--ems-surface));
    --hpc-shadow: var(--ems-shadow-card);
    --hpc-shadow-hover: var(--ems-shadow-card-hover);
    --hpc-focus: var(--ems-shadow-focus);
    --hpc-radius-xs: 5px;
    --hpc-radius-sm: 6px;
    --hpc-radius: 8px;
    display: grid;
    gap: 14px;
    width: 100%;
    min-width: 0;
    overflow-x: hidden;
    color: var(--hpc-text);
    font-family: var(--ems-font-family, Outfit, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif);
}
.hpc-page * { box-sizing: border-box; }
.hpc-page [hidden] { display: none !important; }
.hpc-page svg, .hpc-page i[data-lucide] { width: 16px; height: 16px; stroke-width: 2.1; flex: 0 0 auto; }
.hpc-head { display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; }
.hpc-title { display: flex; align-items: center; gap: 11px; min-width: 0; }
.hpc-title-icon { width: 38px; height: 38px; display: grid; place-items: center; border-radius: var(--hpc-radius); color: var(--hpc-primary); background: var(--hpc-primary-soft); border: 1px solid var(--hpc-border-soft); }
.hpc-title h1 { margin: 0; color: var(--hpc-deep); font-size: clamp(22px, 2.3vw, 30px); line-height: 1.05; font-weight: 600; letter-spacing: -.035em; }
.hpc-title p { margin: 4px 0 0; color: var(--hpc-muted); font-size: 12.5px; line-height: 1.45; font-weight: 450; }
.hpc-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.hpc-btn { min-height: 38px; border: 1px solid var(--hpc-border-control); border-radius: var(--hpc-radius-sm); background: var(--hpc-bg); color: var(--hpc-deep); display: inline-flex; align-items: center; justify-content: center; gap: 7px; padding: 0 12px; font-size: 12.5px; font-weight: 550; cursor: pointer; white-space: nowrap; transition: background .18s ease, border-color .18s ease, transform .18s ease, box-shadow .18s ease; }
.hpc-btn:hover { background: var(--hpc-hover); border-color: var(--ems-border-control-hover); transform: translateY(-1px); }
.hpc-btn.primary { border-color: transparent; background: var(--hpc-action); color: var(--hpc-on-solid); box-shadow: var(--ems-shadow-active); }
.hpc-btn.primary svg, .hpc-btn.primary i { color: var(--hpc-on-solid); stroke: currentColor; }
.hpc-btn:disabled { opacity: .66; cursor: not-allowed; transform: none; }
.hpc-btn.primary:disabled { color: var(--hpc-on-solid); background: var(--hpc-action); }
.hpc-btn.danger { color: var(--ems-red); background: var(--ems-red-soft); }
.hpc-kpis { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px; }
.hpc-kpi { --tone: var(--hpc-primary); min-height: 88px; padding: 13px; border: 1px solid var(--hpc-border); border-radius: var(--hpc-radius); background: var(--hpc-bg); box-shadow: inset 0 2px 0 var(--tone), var(--hpc-shadow); display: grid; grid-template-columns: minmax(0,1fr) 34px; gap: 8px; align-items: start; min-width: 0; }
.hpc-kpi-icon { width: 34px; height: 34px; display: grid; place-items: center; border-radius: var(--hpc-radius-sm); color: var(--tone); background: color-mix(in srgb, var(--tone) 13%, var(--hpc-bg)); }
.hpc-kpi-label { color: var(--hpc-muted); font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; }
.hpc-kpi-value { display: block; color: var(--hpc-deep); font-size: 23px; font-weight: 600; letter-spacing: -.035em; line-height: 1; margin-top: 7px; }
.hpc-kpi-note { grid-column: 1 / -1; color: var(--hpc-muted); font-size: 12px; font-weight: 450; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.hpc-tone-blue { --tone: var(--ems-blue); } .hpc-tone-green { --tone: var(--ems-green); } .hpc-tone-orange { --tone: var(--ems-orange); } .hpc-tone-red { --tone: var(--ems-red); } .hpc-tone-purple { --tone: var(--ems-purple); }
.hpc-panel { border: 1px solid var(--hpc-border); border-radius: var(--hpc-radius); background: var(--hpc-bg); box-shadow: var(--hpc-shadow); overflow: hidden; min-width: 0; }
.hpc-panel-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding: 13px; border-bottom: 1px solid var(--hpc-border-soft); flex-wrap: wrap; }
.hpc-panel-head h2 { margin: 0; color: var(--hpc-deep); font-size: 14px; font-weight: 600; letter-spacing: -.02em; display: inline-flex; align-items: center; gap: 7px; }
.hpc-panel-head p { margin: 3px 0 0; color: var(--hpc-muted); font-size: 12px; line-height: 1.4; font-weight: 450; }
.hpc-toolbar { display: grid; grid-template-columns: minmax(220px, 1fr) minmax(150px, 190px) minmax(150px, 190px); gap: 9px; padding: 12px; border-bottom: 1px solid var(--hpc-border-soft); background: var(--hpc-soft); }
.hpc-input, .hpc-select, .hpc-textarea { width: 100%; min-width: 0; border: 1px solid var(--hpc-border-control); border-radius: var(--hpc-radius-sm); background: var(--hpc-control); color: var(--hpc-deep); outline: none; font-size: 12.5px; font-weight: 500; }
.hpc-input, .hpc-select { min-height: 38px; padding: 0 10px; }
.hpc-textarea { min-height: 78px; padding: 10px; resize: vertical; line-height: 1.45; }
.hpc-input:focus, .hpc-select:focus, .hpc-textarea:focus { background: var(--hpc-bg); border-color: var(--ems-border-focus); box-shadow: var(--hpc-focus); }
.hpc-table-wrap { max-height: 430px; overflow: auto; min-width: 0; }
.hpc-table { width: 100%; border-collapse: separate; border-spacing: 0; min-width: 900px; }
.hpc-table th { position: sticky; top: 0; z-index: 1; background: var(--hpc-bg); color: var(--hpc-muted); font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; padding: 11px 12px; text-align: left; border-bottom: 1px solid var(--hpc-border-soft); }
.hpc-table td { padding: 12px; border-bottom: 1px solid var(--hpc-border-soft); color: var(--hpc-text); font-size: 12.5px; font-weight: 500; vertical-align: middle; }
.hpc-role { display: grid; gap: 3px; min-width: 0; }
.hpc-role strong { color: var(--hpc-deep); font-size: 13px; font-weight: 600; }
.hpc-role span { color: var(--hpc-muted); font-size: 11.5px; font-weight: 450; }
.hpc-num { color: var(--hpc-deep); font-weight: 600; }
.hpc-chip { --tone: var(--hpc-primary); min-height: 24px; padding: 4px 8px; border-radius: var(--hpc-radius-xs); display: inline-flex; align-items: center; gap: 5px; color: var(--tone); background: color-mix(in srgb, var(--tone) 10%, var(--hpc-bg)); font-size: 11px; font-weight: 600; text-transform: capitalize; white-space: nowrap; }
.hpc-chip.ok { --tone: var(--ems-green); } .hpc-chip.warn { --tone: var(--ems-orange); } .hpc-chip.bad { --tone: var(--ems-red); } .hpc-chip.info { --tone: var(--ems-blue); } .hpc-chip.muted { --tone: var(--hpc-muted); }
.hpc-row-actions { display: flex; justify-content: flex-end; gap: 6px; flex-wrap: wrap; }
.hpc-mini { min-height: 30px; padding: 0 9px; border: 1px solid var(--hpc-border-control); border-radius: var(--hpc-radius-sm); background: var(--hpc-bg); color: var(--hpc-deep); font-size: 11.5px; font-weight: 550; cursor: pointer; display: inline-flex; align-items: center; gap: 5px; }
.hpc-mini:hover { background: var(--hpc-hover); }
.hpc-empty { margin: 12px; padding: 24px; border: 1px dashed var(--hpc-border-control); border-radius: var(--hpc-radius); background: var(--hpc-soft); color: var(--hpc-muted); text-align: center; font-size: 13px; font-weight: 500; }
.hpc-modal { position: fixed; inset: 0; z-index: 2600; display: grid; place-items: center; padding: 18px; background: var(--ems-backdrop-bg); }
.hpc-modal[hidden] { display: none !important; }
.hpc-modal-card { width: min(680px, 100%); max-height: calc(100vh - 36px); overflow: auto; border: 1px solid var(--hpc-border); border-radius: var(--hpc-radius); background: var(--hpc-bg); box-shadow: var(--ems-shadow-card-hover); }
.hpc-modal-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px; border-bottom: 1px solid var(--hpc-border-soft); }
.hpc-modal-head h3 { margin: 0; color: var(--hpc-deep); font-size: 16px; font-weight: 600; }
.hpc-close { width: 32px; height: 32px; border-radius: var(--hpc-radius-sm); border: 1px solid var(--hpc-border-control); background: var(--hpc-bg); color: var(--hpc-deep); display: grid; place-items: center; cursor: pointer; }
.hpc-form { padding: 14px; display: grid; gap: 12px; }
.hpc-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
.hpc-field { display: grid; gap: 6px; min-width: 0; }
.hpc-field.full { grid-column: 1 / -1; }
.hpc-field label { color: var(--hpc-muted); font-size: 12px; font-weight: 550; }
.hpc-form-actions { display: flex; justify-content: flex-end; gap: 8px; flex-wrap: wrap; padding-top: 2px; }
.hpc-toast { position: fixed; right: 18px; bottom: 18px; z-index: 2700; min-width: 240px; max-width: min(380px, calc(100vw - 36px)); padding: 12px 14px; border-radius: var(--hpc-radius); border: 1px solid var(--hpc-border); background: var(--hpc-bg); box-shadow: var(--ems-shadow-card-hover); color: var(--hpc-deep); font-size: 12.5px; font-weight: 550; }
@media (max-width: 1100px) { .hpc-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } .hpc-toolbar { grid-template-columns: 1fr; } }
@media (max-width: 720px) { .hpc-kpis { grid-template-columns: 1fr; } .hpc-form-grid { grid-template-columns: 1fr; } .hpc-head, .hpc-actions { align-items: stretch; } .hpc-actions .hpc-btn { width: 100%; } }
@media (prefers-reduced-motion: reduce) { .hpc-page * { scroll-behavior: auto !important; transition-duration: .01ms !important; animation-duration: .01ms !important; } }

/* Planning ledger: connected capacity metrics and a quieter data surface. */
.hpc-title-icon{width:36px;height:36px;border:0}.hpc-title h1{font-size:clamp(21px,2vw,27px)}
.hpc-kpis{gap:0;border:1px solid var(--hpc-border);border-radius:var(--hpc-radius);background:var(--hpc-bg);box-shadow:var(--hpc-shadow);overflow:hidden}
.hpc-kpi{min-height:86px;border:0;border-right:1px solid var(--hpc-border-soft);border-radius:0;background:transparent;box-shadow:none}.hpc-kpi:last-child{border-right:0}.hpc-kpi-icon{width:30px;height:30px}
.hpc-panel{box-shadow:none}.hpc-panel-head{background:var(--hpc-soft)}.hpc-toolbar{background:var(--hpc-bg)}
.hpc-table th{background:var(--hpc-soft)}.hpc-table tr:hover td{background:var(--hpc-soft)}
@media(max-width:1100px){.hpc-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.hpc-kpi{border-bottom:1px solid var(--hpc-border-soft)}.hpc-kpi:nth-child(2n){border-right:0}.hpc-kpi:last-child{grid-column:1/-1;border-bottom:0}}
@media(max-width:560px){.hpc-kpis{grid-template-columns:1fr}.hpc-kpi,.hpc-kpi:nth-child(2n){border-right:0}.hpc-kpi:last-child{grid-column:auto}.hpc-title-icon{display:none}}
</style>

<div class="hpc-head">
    <div class="hpc-title">
        <span class="hpc-title-icon"><i data-lucide="target"></i></span>
        <div>
            <h1>Workforce Plan</h1>
            <p>Define planned workforce capacity by branch, department, designation and employment type.</p>
        </div>
    </div>
    <div class="hpc-actions">
        <button type="button" class="hpc-btn" data-hpc-reload><i data-lucide="refresh-cw"></i>Reload</button>
        <button type="button" class="hpc-btn primary" data-hpc-add><i data-lucide="plus"></i>Set Plan</button>
    </div>
</div>

<div class="hpc-kpis" data-hpc-kpis></div>

<section class="hpc-panel">
    <div class="hpc-panel-head">
        <div>
            <h2><i data-lucide="users-round"></i>Workforce coverage</h2>
            <p>Planned headcount compared with active employees, open hiring, accepted joiners, and pending requests.</p>
        </div>
    </div>
    <div class="hpc-toolbar">
        <input class="hpc-input" type="search" placeholder="Search department, designation or branch" data-hpc-search>
        <select class="hpc-select" data-hpc-department-filter><option value="">All departments</option></select>
        <select class="hpc-select" data-hpc-status-filter>
            <option value="">All statuses</option>
            <option value="gap">Gap</option>
            <option value="covered">Covered</option>
            <option value="overstaffed">Overstaffed</option>
            <option value="unplanned">Unplanned</option>
        </select>
    </div>
    <div class="hpc-table-wrap">
        <table class="hpc-table">
            <thead>
                <tr>
                    <th>Role</th>
                    <th>Planned</th>
                    <th>Active</th>
                    <th>Jobs</th>
                    <th>Joining</th>
                    <th>Pending Req.</th>
                    <th>Gap</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody data-hpc-rows></tbody>
        </table>
    </div>
    <div class="hpc-empty" data-hpc-empty hidden>No workforce plan data found. Click Set Plan to define the first planned position requirement.</div>
</section>

<div class="hpc-modal" data-hpc-modal hidden role="dialog" aria-modal="true" aria-labelledby="hpcModalTitle">
    <div class="hpc-modal-card">
        <div class="hpc-modal-head">
<h3 id="hpcModalTitle" data-hpc-modal-title>Set Workforce Plan</h3>
            <button type="button" class="hpc-close" data-hpc-close aria-label="Close"><i data-lucide="x"></i></button>
        </div>
        <form class="hpc-form" data-hpc-form>
            <input type="hidden" name="id" data-hpc-id>
            <div class="hpc-form-grid">
                <div class="hpc-field">
                    <label>Branch</label>
                    <select class="hpc-select" name="branch_id" data-hpc-branch><option value="">Company-wide</option></select>
                </div>
                <div class="hpc-field">
                    <label>Department *</label>
                    <select class="hpc-select" name="department_id" data-hpc-department required></select>
                </div>
                <div class="hpc-field">
                    <label>Designation *</label>
                    <select class="hpc-select" name="designation_id" data-hpc-designation required></select>
                </div>
                <div class="hpc-field">
                    <label>Employment Type</label>
                    <select class="hpc-select" name="employment_type" data-hpc-employment></select>
                </div>
                <div class="hpc-field">
                    <label>Approved Plan *</label>
                    <input class="hpc-input" type="number" min="0" name="required_headcount" data-hpc-required required>
                </div>
                <div class="hpc-field">
                    <label>Minimum Safe Headcount</label>
                    <input class="hpc-input" type="number" min="0" name="minimum_headcount" data-hpc-minimum>
                </div>
                <div class="hpc-field">
                    <label>Effective From</label>
                    <input class="hpc-input" type="date" name="effective_from" data-hpc-effective-from>
                </div>
                <div class="hpc-field">
                    <label>Status</label>
                    <select class="hpc-select" name="status" data-hpc-status>
                        <option value="active">Active</option>
                        <option value="draft">Draft</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="hpc-field full">
                    <label>Reason / Notes</label>
                    <textarea class="hpc-textarea" name="reason" data-hpc-reason placeholder="Example: New production line requires additional machine operators."></textarea>
                </div>
            </div>
            <div class="hpc-form-actions">
                <button type="button" class="hpc-btn" data-hpc-close>Cancel</button>
                <button type="submit" class="hpc-btn primary"><i data-lucide="save"></i>Save Plan</button>
            </div>
        </form>
    </div>
</div>

<div class="hpc-toast" data-hpc-toast hidden></div>

<script>
(function(){
    var root = document.querySelector('[data-hpc-root]');
    if (!root || root.dataset.ready === '1') return;
    root.dataset.ready = '1';

    var state = { plans: [], coverage: {summary:{}, rows:[]}, lookups: {}, q: '', department: '', status: '' };
    var endpoints = {
        data: root.getAttribute('data-data-endpoint'),
        save: root.getAttribute('data-save-endpoint'),
        status: root.getAttribute('data-status-endpoint')
    };

    function parseInitial(){
        try { return JSON.parse(root.getAttribute('data-initial') || '{}'); } catch(e) { return {}; }
    }
    function escapeHtml(value){
        return String(value == null ? '' : value).replace(/[&<>"]/g, function(ch){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[ch]; });
    }
    function number(value){ value = parseInt(value, 10); return isNaN(value) ? 0 : value; }
    function pickValue(row, keys){
        row = row || {};
        for (var i = 0; i < keys.length; i++) {
            var value = row[keys[i]];
            if (value !== undefined && value !== null && String(value) !== '' && String(value) !== 'undefined' && String(value) !== 'null') {
                return value;
            }
        }
        return '';
    }
    function pickId(row, keys){
        var value = pickValue(row, keys);
        var id = parseInt(value, 10);
        return isNaN(id) || id <= 0 ? '' : String(id);
    }
    function pickBranchId(row, keys){
        var value = String(pickValue(row, keys) || '').trim();
        if (!value || value === '0' || /^[0-9]+$/.test(value)) return '';
        if (!/^[A-Za-z][A-Za-z0-9_-]{3,59}$/.test(value)) return '';
        return value;
    }
    function toast(message){
        var el = root.querySelector('[data-hpc-toast]');
        if (!el) return;
        el.textContent = message || '';
        el.hidden = false;
        window.clearTimeout(toast._t);
        toast._t = window.setTimeout(function(){ el.hidden = true; }, 2600);
    }
    function iconRefresh(){ if (window.lucide && typeof window.lucide.createIcons === 'function') window.lucide.createIcons(); }
    function option(label, value, selected){ return '<option value="'+escapeHtml(value)+'" '+(String(value)===String(selected)?'selected':'')+'>'+escapeHtml(label)+'</option>'; }
    function loadState(payload){
        payload = payload || {};
        state.plans = Array.isArray(payload.plans) ? payload.plans : [];
        state.coverage = payload.coverage && typeof payload.coverage === 'object' ? payload.coverage : {summary:{}, rows:[]};
        state.lookups = payload.lookups && typeof payload.lookups === 'object' ? payload.lookups : {};
        fillLookups();
        render();
    }
    function fillLookups(){
        var branches = Array.isArray(state.lookups.branches) ? state.lookups.branches : [];
        var departments = Array.isArray(state.lookups.departments) ? state.lookups.departments : [];
        var designations = Array.isArray(state.lookups.designations) ? state.lookups.designations : [];
        var types = Array.isArray(state.lookups.employment_types) ? state.lookups.employment_types : [];
        var branchSel = root.querySelector('[data-hpc-branch]');
        var deptSel = root.querySelector('[data-hpc-department]');
        var desigSel = root.querySelector('[data-hpc-designation]');
        var empSel = root.querySelector('[data-hpc-employment]');
        var deptFilter = root.querySelector('[data-hpc-department-filter]');
        if (branchSel) branchSel.innerHTML = option('Company-wide', '', '') + branches.map(function(b){
            var id = pickBranchId(b, ['id','branch_id','db_id','erp_branch_id']);
            if (!id) return '';
            return option(pickValue(b, ['branch_name','name','title']) || ('Branch ' + id), id, '');
        }).join('');
        if (deptSel) deptSel.innerHTML = option('Select department', '', '') + departments.map(function(d){
            var id = pickId(d, ['id','department_id','db_id','erp_department_id']);
            if (!id) return '';
            return option(pickValue(d, ['department_name','name','title']) || ('Department #' + id), id, '');
        }).join('');
        if (deptFilter) deptFilter.innerHTML = option('All departments', '', '') + departments.map(function(d){
            var id = pickId(d, ['id','department_id','db_id','erp_department_id']);
            if (!id) return '';
            return option(pickValue(d, ['department_name','name','title']) || ('Department #' + id), id, state.department);
        }).join('');
        if (desigSel) desigSel.innerHTML = option('Select designation', '', '') + designations.map(function(d){
            var id = pickId(d, ['id','designation_id','db_id','erp_designation_id']);
            if (!id) return '';
            return option(pickValue(d, ['designation_name','name','title']) || ('Designation #' + id), id, '');
        }).join('');
        if (empSel) empSel.innerHTML = types.map(function(t){ return option(pickValue(t, ['label','name','title','value']) || 'Full Time', pickValue(t, ['value','key','id']) || 'full_time', 'full_time'); }).join('');
    }
    function render(){
        renderKpis();
        renderRows();
        iconRefresh();
    }
    function renderKpis(){
        var summary = state.coverage.summary || {};
        var el = root.querySelector('[data-hpc-kpis]');
        if (!el) return;
        var approvedPlan = summary.planned_headcount != null ? summary.planned_headcount : summary.approved_headcount;
        var remainingRecruiting = summary.remaining_recruiting != null ? summary.remaining_recruiting : summary.open_jobs;
        var unallocatedNeed = summary.unallocated_hiring_need != null ? summary.unallocated_hiring_need : summary.remaining_gap;
        var cards = [
            ['Approved Plan', number(approvedPlan), 'Roles with active Workforce Plan', 'target', ''],
            ['Active', number(summary.active_employees), 'Current HRMS active staff', 'users', 'hpc-tone-green'],
            ['Joining Soon', number(summary.joining_soon), 'Accepted offers not yet joined', 'user-plus', 'hpc-tone-blue'],
            ['Remaining Recruiting', number(remainingRecruiting), 'Open/paused job seats still hiring', 'briefcase-business', 'hpc-tone-purple'],
            ['Unallocated Need', number(unallocatedNeed), 'Planned headcount not yet covered', 'alert-triangle', 'hpc-tone-orange']
        ];
        el.innerHTML = cards.map(function(c){
            return '<article class="hpc-kpi '+c[4]+'"><div><span class="hpc-kpi-label">'+escapeHtml(c[0])+'</span><strong class="hpc-kpi-value">'+c[1]+'</strong></div><span class="hpc-kpi-icon"><i data-lucide="'+c[3]+'"></i></span><span class="hpc-kpi-note">'+escapeHtml(c[2])+'</span></article>';
        }).join('');
    }
    function filteredRows(){
        var rows = Array.isArray(state.coverage.rows) ? state.coverage.rows : [];
        var q = String(state.q || '').toLowerCase();
        return rows.filter(function(row){
            var search = [row.branch_name,row.department_name,row.designation_name,row.employment_type_label,row.status].join(' ').toLowerCase();
            if (q && search.indexOf(q) === -1) return false;
            if (state.department && String(row.department_id || '') !== String(state.department)) return false;
            if (state.status && String(row.status || '') !== String(state.status)) return false;
            return true;
        });
    }
    function renderRows(){
        var tbody = root.querySelector('[data-hpc-rows]');
        var empty = root.querySelector('[data-hpc-empty]');
        if (!tbody) return;
        var rows = filteredRows();
        empty.hidden = rows.length > 0;
        tbody.innerHTML = rows.map(function(row){
            var gap = number(row.gap_after_pipeline);
            var statusClass = row.status === 'gap' ? 'warn' : (row.status === 'overstaffed' ? 'bad' : (row.status === 'covered' ? 'ok' : 'info'));
            return '<tr data-row-id="'+escapeHtml(row.plan_id || '')+'">'
                + '<td><div class="hpc-role"><strong>'+escapeHtml(row.designation_name || 'Not assigned')+'</strong><span>'+escapeHtml(row.department_name || 'Not assigned')+' · '+escapeHtml(row.branch_name || 'Company-wide')+' · '+escapeHtml(row.employment_type_label || '')+'</span></div></td>'
                + '<td><span class="hpc-num">'+number(row.required_headcount)+'</span></td>'
                + '<td><span class="hpc-num">'+number(row.active_employees)+'</span></td>'
                + '<td><span class="hpc-num">'+number(row.open_jobs)+'</span></td>'
                + '<td><span class="hpc-num">'+number(row.joining_soon)+'</span></td>'
                + '<td><span class="hpc-num">'+number(row.pending_requests)+'</span></td>'
                + '<td><span class="hpc-chip '+(gap > 0 ? 'warn' : 'ok')+'">'+gap+'</span></td>'
                + '<td><span class="hpc-chip '+statusClass+'">'+escapeHtml(row.status || 'covered')+'</span></td>'
                + '<td><div class="hpc-row-actions"><button type="button" class="hpc-mini" data-hpc-edit-row="'+escapeHtml(JSON.stringify(row))+'"><i data-lucide="pencil"></i>'+(row.has_plan ? 'Edit' : 'Set')+'</button></div></td>'
                + '</tr>';
        }).join('');
    }
    var modalReturnFocus = null;
    function openModal(row){
        var modal = root.querySelector('[data-hpc-modal]');
        var form = root.querySelector('[data-hpc-form]');
        if (!modal || !form) return;
        row = row || {};
        form.reset();
        root.querySelector('[data-hpc-id]').value = pickId(row, ['plan_id','id']);
        root.querySelector('[data-hpc-branch]').value = pickBranchId(row, ['branch_id','erp_branch_id']);
        root.querySelector('[data-hpc-department]').value = pickId(row, ['department_id','erp_department_id']);
        root.querySelector('[data-hpc-designation]').value = pickId(row, ['designation_id','erp_designation_id']);
        root.querySelector('[data-hpc-employment]').value = pickValue(row, ['employment_type']) || 'full_time';
        root.querySelector('[data-hpc-required]').value = row.required_headcount || '';
        root.querySelector('[data-hpc-minimum]').value = row.minimum_headcount || '';
        root.querySelector('[data-hpc-effective-from]').value = row.effective_from || new Date().toISOString().slice(0,10);
        root.querySelector('[data-hpc-status]').value = row.status && row.status !== 'gap' && row.status !== 'covered' && row.status !== 'unplanned' && row.status !== 'overstaffed' ? row.status : 'active';
        root.querySelector('[data-hpc-reason]').value = row.reason || row.notes || '';
        var title = root.querySelector('[data-hpc-modal-title]');
        if (title) title.textContent = row.plan_id ? 'Edit Workforce Plan' : 'Set Workforce Plan';
        modalReturnFocus = document.activeElement;
        modal.hidden = false;
        iconRefresh();
        var firstControl = form.querySelector('select:not([disabled]), input:not([type="hidden"]):not([disabled]), textarea:not([disabled])');
        if (firstControl) firstControl.focus();
    }
    function closeModal(){ var m = root.querySelector('[data-hpc-modal]'); if (m) m.hidden = true; if (modalReturnFocus && typeof modalReturnFocus.focus === 'function') modalReturnFocus.focus(); modalReturnFocus = null; }
    function submitForm(event){
        event.preventDefault();
        var form = event.currentTarget;
        var formData = new FormData(form);
        var departmentId = String(root.querySelector('[data-hpc-department]').value || '');
        var designationId = String(root.querySelector('[data-hpc-designation]').value || '');
        if (!departmentId || departmentId === 'undefined' || departmentId === 'null' || parseInt(departmentId, 10) <= 0) {
            toast('Please select a valid department.');
            return;
        }
        if (!designationId || designationId === 'undefined' || designationId === 'null' || parseInt(designationId, 10) <= 0) {
            toast('Please select a valid designation.');
            return;
        }
        formData.set('branch_id', String(root.querySelector('[data-hpc-branch]').value || ''));
        formData.set('department_id', departmentId);
        formData.set('designation_id', designationId);
        formData.set('employment_type', String(root.querySelector('[data-hpc-employment]').value || 'full_time'));
        var approvedPlanValue = String(root.querySelector('[data-hpc-required]').value || '0');
        formData.set('required_headcount', approvedPlanValue);
        formData.set('planned_headcount', approvedPlanValue);
        fetch(endpoints.save, {method:'POST', credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}, body: formData})
            .then(function(res){ return res.json().then(function(json){ json._status = res.status; return json; }); })
            .then(function(json){ if (!json.success) throw new Error(json.message || 'Unable to save workforce plan.'); closeModal(); toast(json.message || 'Workforce plan saved.'); reload(); })
            .catch(function(err){ toast(err.message || 'Unable to save workforce plan.'); });
    }
    function reload(){
        fetch(endpoints.data, {credentials:'same-origin', headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'}})
            .then(function(res){ return res.json(); })
            .then(function(json){ loadState(json.data || json); })
            .catch(function(){ toast('Unable to reload headcount plan.'); });
    }

    root.addEventListener('click', function(event){
        var add = event.target.closest('[data-hpc-add]');
        var reloadBtn = event.target.closest('[data-hpc-reload]');
        var close = event.target.closest('[data-hpc-close]');
        var edit = event.target.closest('[data-hpc-edit-row]');
        if (add) { openModal({}); }
        if (reloadBtn) { reload(); }
        if (close) { closeModal(); }
        if (edit) { try { openModal(JSON.parse(edit.getAttribute('data-hpc-edit-row'))); } catch(e) { openModal({}); } }
    });
    var search = root.querySelector('[data-hpc-search]');
    var deptFilter = root.querySelector('[data-hpc-department-filter]');
    var statusFilter = root.querySelector('[data-hpc-status-filter]');
    if (search) search.addEventListener('input', function(){ state.q = this.value || ''; renderRows(); iconRefresh(); });
    if (deptFilter) deptFilter.addEventListener('change', function(){ state.department = this.value || ''; renderRows(); iconRefresh(); });
    if (statusFilter) statusFilter.addEventListener('change', function(){ state.status = this.value || ''; renderRows(); iconRefresh(); });
    var form = root.querySelector('[data-hpc-form]');
    if (form) form.addEventListener('submit', submitForm);
    function containModalFocus(container, event){ var items = Array.prototype.slice.call(container.querySelectorAll('button:not([disabled]),a[href],input:not([type="hidden"]):not([disabled]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])')).filter(function(item){ return item.offsetParent !== null; }); if (!items.length) { event.preventDefault(); return; } var first = items[0], last = items[items.length-1]; if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); } else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); } }
    document.addEventListener('keydown', function(event){ var modal = root.querySelector('[data-hpc-modal]'); if (!modal || modal.hidden) return; if (event.key === 'Escape') { closeModal(); return; } if (event.key === 'Tab') containModalFocus(modal, event); });

    loadState(parseInitial());
    try {
        var prefill = sessionStorage.getItem('hrms_headcount_prefill');
        if (prefill) { sessionStorage.removeItem('hrms_headcount_prefill'); openModal(JSON.parse(prefill)); }
    } catch(e) {}
})();
</script>
</section>
