<?php
$listUrl = site_url('api/v1/inventory/planning/low-stock');
$createUrl = site_url('api/v1/inventory/planning/low-stock/create-suggestions');
?>
<div class="inv-plan-page inv-plan-low-stock" id="inventoryLowStockPage" data-plan-page="low-stock">
<style>
.inv-plan-page,
.inv-plan-page * { box-sizing: border-box; }
.inv-plan-page {
    width: 100%;
    max-width: 100%;
    overflow-x: hidden;
    display: flex;
    flex-direction: column;
    gap: 14px;
    color: var(--inv-text);
}
.inv-plan-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; min-width: 0; }
.inv-plan-title { min-width: 0; }
.inv-plan-title .eyebrow { display: inline-flex; align-items: center; gap: 6px; min-height: 24px; padding: 3px 8px; border-radius: var(--inv-radius-xs); background: var(--inv-violet-soft); color: var(--inv-violet); font-size: 12px; font-weight: 600; margin-bottom: 8px; }
.inv-plan-title h2 { margin: 0; font-size: 22px; line-height: 1.18; font-weight: 600; color: var(--inv-text); letter-spacing: -0.015em; }
.inv-plan-title p { margin: 6px 0 0; color: var(--inv-muted); font-size: 13px; font-weight: 500; line-height: 1.45; }
.inv-plan-actions { display: flex; align-items: center; justify-content: flex-end; gap: 8px; flex-wrap: wrap; flex: 0 0 auto; }
.inv-plan-btn,
.inv-plan-icon-btn { border: 1px solid var(--inv-control-border); background: var(--inv-surface); color: var(--inv-text-soft); border-radius: var(--inv-radius-sm); min-height: 36px; padding: 8px 11px; display: inline-flex; align-items: center; justify-content: center; gap: 7px; font-size: 13px; font-weight: 600; line-height: 1; text-decoration: none; transition: background .18s ease, border-color .18s ease, color .18s ease, opacity .18s ease; white-space: nowrap; cursor: pointer; }
.inv-plan-btn:hover,
.inv-plan-icon-btn:hover { background: var(--inv-primary-soft); border-color: var(--inv-border-strong); color: var(--inv-text); }
.inv-plan-btn.primary { background: var(--inv-primary); color: var(--inv-surface); border-color: var(--inv-primary); }
.inv-plan-btn.primary:hover { background: var(--inv-primary-hover); color: var(--inv-surface); }
.inv-plan-btn:disabled { opacity: .55; cursor: not-allowed; }
.inv-plan-btn svg,
.inv-plan-icon-btn svg { width: 16px; height: 16px; flex: 0 0 auto; }
.inv-plan-icon-btn { width: 34px; height: 34px; padding: 0; }
.inv-plan-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
.inv-plan-kpi { min-width: 0; min-height: 96px; border: 1px solid var(--inv-border); border-radius: var(--inv-radius-md); background: var(--inv-surface); box-shadow: var(--inv-shadow-sm); padding: 14px; display: flex; gap: 12px; align-items: flex-start; }
.inv-plan-kpi .ico { width: 38px; height: 38px; border-radius: var(--inv-radius-sm); display: grid; place-items: center; flex: 0 0 auto; }
.inv-plan-kpi .ico svg { width: 18px; height: 18px; }
.inv-plan-kpi .meta { min-width: 0; }
.inv-plan-kpi span { display: block; color: var(--inv-muted); font-size: 12px; font-weight: 600; letter-spacing: .02em; text-transform: uppercase; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.inv-plan-kpi strong { display: block; margin-top: 8px; color: var(--inv-text); font-size: 24px; line-height: 1; font-weight: 600; letter-spacing: -.02em; }
.inv-plan-kpi small { display: block; margin-top: 8px; color: var(--inv-muted); font-size: 12px; font-weight: 500; line-height: 1.35; }
.tone-blue { background: var(--inv-blue-soft); color: var(--inv-blue); }
.tone-emerald { background: var(--inv-emerald-soft); color: var(--inv-emerald); }
.tone-amber { background: var(--inv-amber-soft); color: var(--inv-amber); }
.tone-red { background: var(--inv-red-soft); color: var(--inv-red); }
.tone-violet { background: var(--inv-violet-soft); color: var(--inv-violet); }
.tone-cyan { background: var(--inv-cyan-soft); color: var(--inv-cyan); }
.tone-slate { background: var(--inv-slate-soft); color: var(--inv-slate); }
.inv-plan-card { border: 1px solid var(--inv-border); border-radius: var(--inv-radius-md); background: var(--inv-surface); box-shadow: var(--inv-shadow-sm); min-width: 0; overflow: hidden; }
.inv-plan-card-head { min-height: 58px; padding: 14px 16px; border-bottom: 1px solid var(--inv-border); display: flex; align-items: center; justify-content: space-between; gap: 12px; }
.inv-plan-card-head h3 { margin: 0; font-size: 15px; font-weight: 600; color: var(--inv-text); }
.inv-plan-card-head p { margin: 3px 0 0; font-size: 12px; font-weight: 500; color: var(--inv-muted); }
.inv-plan-toolbar { padding: 12px; border-bottom: 1px solid var(--inv-border); display: grid; grid-template-columns: minmax(260px, 1fr) 180px 180px auto; gap: 10px; align-items: center; }
.inv-plan-field { min-width: 0; position: relative; }
.inv-plan-field svg { width: 16px; height: 16px; position: absolute; left: 11px; top: 50%; transform: translateY(-50%); color: var(--inv-muted); pointer-events: none; }
.inv-plan-input,
.inv-plan-select { width: 100%; min-height: 36px; border: 1px solid var(--inv-control-border); border-radius: var(--inv-radius-sm); background: var(--inv-surface); color: var(--inv-text); padding: 8px 10px; outline: none; font-size: 13px; font-weight: 500; transition: border-color .18s ease, box-shadow .18s ease; }
.inv-plan-field .inv-plan-input { padding-left: 34px; }
.inv-plan-input:focus,
.inv-plan-select:focus { border-color: var(--inv-blue); box-shadow: 0 0 0 3px rgba(37,99,235,.12); }
.inv-plan-table-wrap { width: 100%; max-width: 100%; overflow-x: auto; overflow-y: visible; }
.inv-plan-table { width: 100%; min-width: 980px; border-collapse: collapse; table-layout: fixed; }
.inv-plan-table th,
.inv-plan-table td { padding: 11px 12px; border-bottom: 1px solid var(--inv-border); text-align: left; vertical-align: middle; min-width: 0; }
.inv-plan-table th { background: var(--inv-surface-soft); color: var(--inv-muted); font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; white-space: nowrap; }
.inv-plan-table td { color: var(--inv-text-soft); font-size: 13px; font-weight: 500; }
.inv-plan-table tbody tr:hover { background: var(--inv-surface-soft); }
.inv-plan-table tbody tr:last-child td { border-bottom: 0; }
.inv-text-right { text-align: right !important; }
.inv-row-main { min-width: 0; display: flex; flex-direction: column; gap: 3px; }
.inv-row-main strong { color: var(--inv-text); font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.inv-row-main span { color: var(--inv-muted); font-size: 11px; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.inv-plan-chip { display: inline-flex; align-items: center; justify-content: center; max-width: 100%; min-height: 23px; padding: 3px 8px; border-radius: var(--inv-radius-xs); font-size: 11px; font-weight: 600; line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.inv-chip-emerald { background: var(--inv-emerald-soft); color: var(--inv-emerald); }
.inv-chip-amber { background: var(--inv-amber-soft); color: var(--inv-amber); }
.inv-chip-red { background: var(--inv-red-soft); color: var(--inv-red); }
.inv-chip-blue { background: var(--inv-blue-soft); color: var(--inv-blue); }
.inv-chip-violet { background: var(--inv-violet-soft); color: var(--inv-violet); }
.inv-chip-cyan { background: var(--inv-cyan-soft); color: var(--inv-cyan); }
.inv-chip-slate { background: var(--inv-slate-soft); color: var(--inv-slate); }
.inv-plan-row-actions { display: flex; justify-content: flex-end; align-items: center; gap: 6px; white-space: nowrap; }
.inv-plan-empty { display: none; min-height: 220px; padding: 32px 20px; text-align: center; place-items: center; color: var(--inv-muted); }
.inv-plan-empty svg { width: 38px; height: 38px; opacity: .65; margin-bottom: 10px; }
.inv-plan-empty strong { display: block; color: var(--inv-text-soft); font-size: 14px; font-weight: 600; }
.inv-plan-empty span { display: block; margin-top: 5px; font-size: 12px; font-weight: 500; }
.inv-plan-pagination { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 12px 14px; border-top: 1px solid var(--inv-border); color: var(--inv-muted); font-size: 12px; font-weight: 500; }
.inv-plan-pager-actions { display: flex; gap: 8px; }
.inv-plan-drawer-overlay { position: fixed; inset: 0; z-index: 2400; background: rgba(16, 24, 40, .46); opacity: 0; pointer-events: none; transition: opacity .2s ease; }
.inv-plan-drawer-overlay.open { opacity: 1; pointer-events: auto; }
.inv-plan-drawer { position: fixed; top: 0; right: 0; bottom: 0; z-index: 2401; width: min(480px, 100vw); background: var(--inv-surface); border-left: 1px solid var(--inv-border); box-shadow: var(--inv-shadow-lg); display: flex; flex-direction: column; transform: translateX(104%); transition: transform .24s ease; }
.inv-plan-drawer-overlay.open .inv-plan-drawer { transform: translateX(0); }
.inv-plan-drawer-head { padding: 16px; border-bottom: 1px solid var(--inv-border); display: flex; align-items: center; justify-content: space-between; gap: 12px; flex: 0 0 auto; }
.inv-plan-drawer-head h3 { margin: 0; font-size: 16px; font-weight: 600; color: var(--inv-text); }
.inv-plan-drawer-head p { margin: 4px 0 0; font-size: 12px; font-weight: 500; color: var(--inv-muted); }
.inv-plan-drawer-body { padding: 16px; overflow-y: auto; min-height: 0; flex: 1 1 auto; }
.inv-plan-drawer-foot { padding: 12px 16px; border-top: 1px solid var(--inv-border); display: flex; justify-content: flex-end; gap: 8px; flex: 0 0 auto; }
.inv-plan-kv { display: grid; grid-template-columns: 140px minmax(0, 1fr); gap: 10px; padding: 10px 0; border-bottom: 1px solid var(--inv-border); }
.inv-plan-kv span { color: var(--inv-muted); font-size: 12px; font-weight: 600; }
.inv-plan-kv strong { color: var(--inv-text); font-size: 13px; font-weight: 600; min-width: 0; overflow-wrap: anywhere; }
.inv-plan-timeline { display: grid; gap: 10px; margin-top: 14px; }
.inv-plan-event { display: grid; grid-template-columns: auto minmax(0,1fr); gap: 10px; }
.inv-plan-event i { width: 9px; height: 9px; border-radius: 99px; margin-top: 5px; background: var(--inv-blue); }
.inv-plan-event strong { display: block; font-size: 12px; font-weight: 600; color: var(--inv-text); }
.inv-plan-event span { display: block; margin-top: 3px; font-size: 11px; color: var(--inv-muted); font-weight: 500; }
.inv-plan-toast { position: fixed; right: 20px; bottom: 20px; z-index: 3000; display: none; align-items: center; gap: 8px; max-width: min(360px, calc(100vw - 40px)); background: var(--inv-surface); color: var(--inv-text); border: 1px solid var(--inv-border); border-radius: var(--inv-radius-md); box-shadow: var(--inv-shadow-md); padding: 10px 12px; font-size: 13px; font-weight: 600; }
.inv-plan-toast.show { display: flex; animation: invPlanToast .2s ease; }
.inv-plan-toast svg { width: 16px; height: 16px; color: var(--inv-emerald); }
@keyframes invPlanToast { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
@media (max-width: 1180px) { .inv-plan-kpis { grid-template-columns: repeat(2, minmax(0,1fr)); } .inv-plan-toolbar { grid-template-columns: minmax(220px, 1fr) 160px 160px auto; } }
@media (max-width: 820px) { .inv-plan-head { flex-direction: column; } .inv-plan-actions { width: 100%; justify-content: flex-start; } .inv-plan-toolbar { grid-template-columns: 1fr 1fr; } .inv-plan-toolbar .inv-plan-field:first-child { grid-column: 1 / -1; } .inv-plan-kpis { grid-template-columns: 1fr; } }
@media (max-width: 540px) { .inv-plan-title h2 { font-size: 19px; } .inv-plan-toolbar { grid-template-columns: 1fr; } .inv-plan-actions .inv-plan-btn { width: 100%; } .inv-plan-pagination { flex-direction: column; align-items: stretch; } .inv-plan-pager-actions .inv-plan-btn { flex: 1; } .inv-plan-kv { grid-template-columns: 1fr; gap: 4px; } }
</style>

    <div class="inv-plan-head">
        <div class="inv-plan-title">
            <span class="eyebrow"><i data-lucide="alert-triangle"></i> Planning / Reorder</span>
            <h2>Low Stock</h2>
            <p>Monitor items below reorder point and convert shortages into purchase suggestions.</p>
        </div>
        <div class="inv-plan-actions">
            <button type="button" class="inv-plan-btn" data-plan-clear><i data-lucide="rotate-ccw"></i> Clear</button>
            <button type="button" class="inv-plan-btn" data-plan-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
            <button type="button" class="inv-plan-btn primary" data-create-suggestions><i data-lucide="shopping-cart"></i> Create Suggestions</button>
        </div>
    </div>

    <div class="inv-plan-kpis">
        <div class="inv-plan-kpi"><div class="ico tone-amber"><i data-lucide="alert-triangle"></i></div><div class="meta"><span>Low Stock Items</span><strong data-kpi-alerts>0</strong><small>Across active warehouses</small></div></div>
        <div class="inv-plan-kpi"><div class="ico tone-red"><i data-lucide="alert-circle"></i></div><div class="meta"><span>Critical / Out</span><strong data-kpi-critical>0</strong><small>Needs immediate action</small></div></div>
        <div class="inv-plan-kpi"><div class="ico tone-red"><i data-lucide="x-circle"></i></div><div class="meta"><span>Shortage Qty</span><strong data-kpi-shortage>0</strong><small>Total shortage units</small></div></div>
        <div class="inv-plan-kpi"><div class="ico tone-cyan"><i data-lucide="shopping-cart"></i></div><div class="meta"><span>Reorder Value</span><strong data-kpi-value>₹0</strong><small>Estimated suggestion value</small></div></div>
    </div>

    <section class="inv-plan-card">
        <div class="inv-plan-card-head">
            <div><h3>Low stock review</h3><p>Rule-based shortage list with purchase suggestion actions.</p></div>
            <span class="inv-plan-chip inv-chip-violet">Planning View</span>
        </div>
        <div class="inv-plan-toolbar">
            <div class="inv-plan-field"><i data-lucide="search"></i><input class="inv-plan-input" data-plan-search placeholder="Search item, SKU or warehouse"></div>
            <select class="inv-plan-select" data-filter-warehouse><option value="0">All warehouses</option></select>
            <select class="inv-plan-select" data-filter-status><option value="alerts">All alerts</option><option value="out_of_stock">Out of Stock</option><option value="critical">Critical</option><option value="low">Low</option><option value="rule_missing">Rule Missing</option><option value="all">All rows</option></select>
            <button type="button" class="inv-plan-btn" data-plan-export><i data-lucide="download"></i> Export</button>
        </div>
        <div class="inv-plan-table-wrap">
            <table class="inv-plan-table" data-plan-table>
                <thead><tr><th style="width:220px">Item</th><th style="width:120px">Category</th><th style="width:140px">Warehouse</th><th class="inv-text-right" style="width:95px">Available</th><th class="inv-text-right" style="width:100px">Reorder Pt</th><th class="inv-text-right" style="width:95px">Shortage</th><th class="inv-text-right" style="width:105px">Suggested</th><th style="width:110px">Status</th><th style="width:150px">Action</th></tr></thead>
                <tbody data-low-stock-body><tr><td colspan="9" class="inv-plan-empty-cell">Loading low-stock alerts...</td></tr></tbody>
            </table>
        </div>
        <div class="inv-plan-empty" data-plan-empty><div><i data-lucide="inbox"></i><strong>No low-stock items found</strong><span>Try changing search or filter values.</span></div></div>
        <div class="inv-plan-pagination"><span data-plan-count>Loading records...</span><div class="inv-plan-pager-actions"><button class="inv-plan-btn" data-plan-prev>Previous</button><button class="inv-plan-btn" data-plan-next>Next</button></div></div>
    </section>

    <div class="inv-plan-drawer-overlay" data-plan-drawer>
        <aside class="inv-plan-drawer">
            <div class="inv-plan-drawer-head"><div><h3 data-drawer-title>Item detail</h3><p data-drawer-subtitle>Low stock context</p></div><button class="inv-plan-icon-btn" data-close-drawer><i data-lucide="x"></i></button></div>
            <div class="inv-plan-drawer-body" data-drawer-body></div>
            <div class="inv-plan-drawer-foot"><button class="inv-plan-btn" data-close-drawer>Close</button><button class="inv-plan-btn primary" data-drawer-send><i data-lucide="send"></i> Create Suggestion</button></div>
        </aside>
    </div>
    <div class="inv-plan-toast" data-plan-toast><i data-lucide="check-circle"></i><span></span></div>

<script>
(function(){
    var root = document.getElementById('inventoryLowStockPage');
    if(!root || root.dataset.ready === '1'){ return; }
    root.dataset.ready = '1';

    var listUrl = <?= json_encode($listUrl); ?>;
    var createUrl = <?= json_encode($createUrl); ?>;
    var state = { rows: [], dropdowns: { warehouses: [] }, filters: { search: '', warehouse_id: '0', status: 'alerts' }, page: 1, perPage: 10, visible: [], activeRow: null };

    function qs(sel){ return root.querySelector(sel); }
    function esc(v){ return String(v == null ? '' : v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];}); }
    function qty(v){ return Number(v || 0).toLocaleString(undefined,{maximumFractionDigits:2}); }
    function money(v){ return '₹' + Number(v || 0).toLocaleString(undefined,{maximumFractionDigits:0}); }
    function withContext(url, extra){ var p=new URLSearchParams(window.location.search||''); p.set('page','low-stock'); if(extra){Object.keys(extra).forEach(function(k){ if(extra[k] !== undefined && extra[k] !== null && extra[k] !== '') p.set(k, extra[k]); });} return url + '?' + p.toString(); }
    function requestJson(url, options){ return fetch(url, Object.assign({headers:{'X-Requested-With':'XMLHttpRequest'}}, options || {})).then(function(res){ return res.json().catch(function(){return {};}).then(function(json){ if(!res.ok || json.success === false) throw new Error(json.message || 'Request failed'); return json; }); }); }
    function icon(){ if(window.lucide && window.lucide.createIcons){ window.lucide.createIcons(); } }
    function showToast(msg){ var toast=qs('[data-plan-toast]'); if(!toast) return; toast.querySelector('span').textContent=msg; toast.classList.add('show'); icon(); clearTimeout(showToast.t); showToast.t=setTimeout(function(){toast.classList.remove('show');},2600); }
    function statusClass(row){ return row.planning_status_class || (row.planning_status === 'low' ? 'inv-chip-amber' : (row.planning_status === 'critical' || row.planning_status === 'out_of_stock' ? 'inv-chip-red' : 'inv-chip-slate')); }
    function rowKey(row){ return String(row.item_id || '') + ':' + String(row.warehouse_id || ''); }
    function findRowByKey(key){ return state.rows.find(function(row){ return rowKey(row) === key; }) || null; }

    function fillWarehouseFilter(){
        var select = qs('[data-filter-warehouse]');
        if(!select) return;
        var current = select.value || '0';
        select.innerHTML = '<option value="0">All warehouses</option>' + state.dropdowns.warehouses.map(function(w){
            var label = (w.warehouse_code ? w.warehouse_code + ' · ' : '') + (w.warehouse_name || 'Warehouse');
            return '<option value="'+esc(w.id)+'">'+esc(label)+'</option>';
        }).join('');
        select.value = current;
    }

    function updateKpis(summary){
        summary = summary || {};
        qs('[data-kpi-alerts]').textContent = qty(summary.alert_count || state.rows.length);
        qs('[data-kpi-critical]').textContent = qty((summary.critical_count || 0) + (summary.out_count || 0));
        qs('[data-kpi-shortage]').textContent = qty(summary.shortage_qty || 0);
        qs('[data-kpi-value]').textContent = money(summary.estimated_value || 0);
    }

    function renderRows(){
        var body = qs('[data-low-stock-body]');
        var empty = qs('[data-plan-empty]');
        var count = qs('[data-plan-count]');
        if(!body) return;

        state.visible = state.rows.slice();
        var pages = Math.max(1, Math.ceil(state.visible.length / state.perPage));
        if(state.page > pages) state.page = pages;
        var start = (state.page - 1) * state.perPage;
        var rows = state.visible.slice(start, start + state.perPage);

        if(!rows.length){
            body.innerHTML = '';
            if(empty) empty.style.display = 'grid';
            if(count) count.textContent = 'No records to show';
            icon();
            return;
        }

        if(empty) empty.style.display = 'none';
        if(count) count.textContent = 'Showing ' + (start + 1) + '-' + Math.min(start + state.perPage, state.visible.length) + ' of ' + state.visible.length + ' records';

        body.innerHTML = rows.map(function(row){
            var code = row.item_code || row.sku || ('#' + row.item_id);
            var warehouse = (row.warehouse_code ? row.warehouse_code + ' · ' : '') + (row.warehouse_name || 'Warehouse');
            return '<tr data-row-key="'+esc(rowKey(row))+'">'
                + '<td><div class="inv-row-main"><strong>'+esc(row.item_name || 'Item')+'</strong><span>'+esc(code)+'</span></div></td>'
                + '<td>'+esc(row.category_name || '—')+'</td>'
                + '<td><span class="inv-plan-chip inv-chip-slate">'+esc(warehouse)+'</span></td>'
                + '<td class="inv-text-right">'+qty(row.available_quantity)+'</td>'
                + '<td class="inv-text-right">'+qty(row.reorder_level)+'</td>'
                + '<td class="inv-text-right"><strong style="color:var(--inv-red)">'+qty(row.shortage_qty)+'</strong></td>'
                + '<td class="inv-text-right"><strong style="color:var(--inv-blue)">'+qty(row.suggested_qty)+'</strong></td>'
                + '<td><span class="inv-plan-chip '+esc(statusClass(row))+'">'+esc(row.planning_status_label || row.planning_status || 'Status')+'</span></td>'
                + '<td><div class="inv-plan-row-actions"><button type="button" class="inv-plan-btn" data-plan-view>View</button><button type="button" class="inv-plan-btn primary" data-send-one '+(Number(row.suggested_qty || 0) <= 0 ? 'disabled' : '')+'>Send</button></div></td>'
                + '</tr>';
        }).join('');
        icon();
    }

    function loadData(){
        var params = { search: state.filters.search, warehouse_id: state.filters.warehouse_id, status: state.filters.status };
        return requestJson(withContext(listUrl, params)).then(function(json){
            var data = json.data || {};
            state.rows = Array.isArray(data.rows) ? data.rows : [];
            state.dropdowns = data.dropdowns || { warehouses: [] };
            state.dropdowns.warehouses = Array.isArray(state.dropdowns.warehouses) ? state.dropdowns.warehouses : [];
            fillWarehouseFilter();
            updateKpis(data.summary || {});
            renderRows();
            return data;
        }).catch(function(err){
            console.error('Low stock load failed:', err);
            showToast(err.message || 'Unable to load low-stock alerts.');
            state.rows = [];
            renderRows();
        });
    }

    function openDrawer(row){
        var drawer = qs('[data-plan-drawer]');
        if(!drawer || !row) return;
        state.activeRow = row;
        qs('[data-drawer-title]').textContent = row.item_name || 'Item detail';
        qs('[data-drawer-subtitle]').textContent = (row.item_code || row.sku || ('#'+row.item_id)) + ' · ' + (row.warehouse_name || 'Warehouse');
        qs('[data-drawer-body]').innerHTML = ''
            + '<div class="inv-plan-kv"><span>Category</span><strong>'+esc(row.category_name || '—')+'</strong></div>'
            + '<div class="inv-plan-kv"><span>Available</span><strong>'+qty(row.available_quantity)+' '+esc(row.unit_name || '')+'</strong></div>'
            + '<div class="inv-plan-kv"><span>Reserved</span><strong>'+qty(row.reserved_quantity)+'</strong></div>'
            + '<div class="inv-plan-kv"><span>Reorder point</span><strong>'+qty(row.reorder_level)+'</strong></div>'
            + '<div class="inv-plan-kv"><span>Minimum</span><strong>'+qty(row.minimum_qty)+'</strong></div>'
            + '<div class="inv-plan-kv"><span>Maximum</span><strong>'+qty(row.maximum_qty)+'</strong></div>'
            + '<div class="inv-plan-kv"><span>Shortage</span><strong>'+qty(row.shortage_qty)+'</strong></div>'
            + '<div class="inv-plan-kv"><span>Suggested qty</span><strong>'+qty(row.suggested_qty)+'</strong></div>'
            + '<div class="inv-plan-kv"><span>Estimated value</span><strong>'+money(row.estimated_value)+'</strong></div>'
            + '<div class="inv-plan-kv"><span>Rule source</span><strong>'+esc(row.rule_source || '—')+'</strong></div>'
            + '<div class="inv-plan-timeline"><div class="inv-plan-event"><i></i><div><strong>Stock evaluated against reorder rule</strong><span>Available stock is compared with minimum, reorder and maximum levels.</span></div></div><div class="inv-plan-event"><i style="background:var(--inv-amber)"></i><div><strong>Purchase suggestion pending</strong><span>Create suggestion after quantity review.</span></div></div></div>';
        drawer.classList.add('open');
        icon();
    }

    function createSuggestions(rows){
        rows = rows || [];
        if(!rows.length){ showToast('No shortage rows selected.'); return; }
        return requestJson(withContext(createUrl), {
            method: 'POST',
            headers: {'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},
            body: JSON.stringify({ rows: rows.map(function(row){ return { item_id: row.item_id, warehouse_id: row.warehouse_id }; }), filters: state.filters })
        }).then(function(json){
            var data = json.data || {};
            showToast('Suggestions created: ' + (data.created_count || 0) + ', updated: ' + (data.updated_count || 0));
            return loadData();
        }).catch(function(err){
            console.error('Create suggestions failed:', err);
            showToast(err.message || 'Unable to create purchase suggestions.');
        });
    }

    function exportCsv(){
        var lines = [['Item','Code','Warehouse','Available','Reorder Level','Shortage','Suggested Qty','Status','Estimated Value']];
        state.rows.forEach(function(row){ lines.push([row.item_name,row.item_code || row.sku,row.warehouse_name,row.available_quantity,row.reorder_level,row.shortage_qty,row.suggested_qty,row.planning_status_label,row.estimated_value]); });
        var csv = lines.map(function(r){ return r.map(function(c){ return '"' + String(c == null ? '' : c).replace(/"/g,'""') + '"'; }).join(','); }).join('\n');
        var a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob([csv], {type:'text/csv'}));
        a.download = 'low-stock-alerts.csv';
        a.click();
        URL.revokeObjectURL(a.href);
    }

    root.addEventListener('input', function(e){
        if(e.target.matches('[data-plan-search]')){
            state.filters.search = e.target.value || '';
            state.page = 1;
            clearTimeout(root._lowStockSearchTimer);
            root._lowStockSearchTimer = setTimeout(loadData, 240);
        }
    });

    root.addEventListener('change', function(e){
        if(e.target.matches('[data-filter-warehouse]')){ state.filters.warehouse_id = e.target.value || '0'; state.page = 1; loadData(); return; }
        if(e.target.matches('[data-filter-status]')){ state.filters.status = e.target.value || 'alerts'; state.page = 1; loadData(); return; }
    });

    root.addEventListener('click', function(e){
        var btn = e.target.closest('button');
        if(!btn) return;
        if(btn.matches('[data-plan-prev]')){ state.page = Math.max(1, state.page - 1); renderRows(); return; }
        if(btn.matches('[data-plan-next]')){ state.page = Math.min(Math.ceil(state.visible.length / state.perPage) || 1, state.page + 1); renderRows(); return; }
        if(btn.matches('[data-plan-clear]')){ state.filters = { search: '', warehouse_id: '0', status: 'alerts' }; qs('[data-plan-search]').value=''; qs('[data-filter-status]').value='alerts'; qs('[data-filter-warehouse]').value='0'; state.page=1; loadData(); return; }
        if(btn.matches('[data-plan-refresh]')){ loadData(); return; }
        if(btn.matches('[data-plan-export]')){ exportCsv(); return; }
        if(btn.matches('[data-create-suggestions]')){ createSuggestions(state.visible.filter(function(row){ return Number(row.suggested_qty || 0) > 0; })); return; }
        if(btn.matches('[data-plan-view]')){ var tr = btn.closest('[data-row-key]'); openDrawer(findRowByKey(tr ? tr.getAttribute('data-row-key') : '')); return; }
        if(btn.matches('[data-send-one]')){ var rowEl = btn.closest('[data-row-key]'); var row = findRowByKey(rowEl ? rowEl.getAttribute('data-row-key') : ''); if(row){ createSuggestions([row]); } return; }
        if(btn.matches('[data-close-drawer]')){ qs('[data-plan-drawer]').classList.remove('open'); return; }
        if(btn.matches('[data-drawer-send]')){ if(state.activeRow){ createSuggestions([state.activeRow]); } qs('[data-plan-drawer]').classList.remove('open'); return; }
    });

    var drawer = qs('[data-plan-drawer]');
    if(drawer){ drawer.addEventListener('click', function(e){ if(e.target === drawer){ drawer.classList.remove('open'); } }); }
    loadData();
    icon();
})();
</script>
</div>
