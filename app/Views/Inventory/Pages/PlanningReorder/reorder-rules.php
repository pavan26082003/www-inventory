<?php
$listUrl = site_url('api/v1/inventory/planning/reorder-rules');
$saveUrl = site_url('api/v1/inventory/planning/reorder-rules/save');
$toggleUrl = site_url('api/v1/inventory/planning/reorder-rules/toggle');
?>
<section class="inv-plan-page inv-plan-rules" id="inventoryReorderRulesPage" data-plan-page="reorder-rules">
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
      color: var(--inv-text, #0f172a);
    }
    .inv-plan-head {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 16px;
      min-width: 0;
    }
    .inv-plan-title { min-width: 0; }
    .inv-plan-title .eyebrow {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      min-height: 24px;
      padding: 3px 8px;
      border-radius: var(--inv-radius-xs, 6px);
      background: var(--inv-violet-soft, rgba(124, 58, 237, .10));
      color: var(--inv-violet, #7c3aed);
      font-size: 12px;
      font-weight: 650;
      margin-bottom: 8px;
      width: max-content;
    }
    .inv-plan-title h2 {
      margin: 0;
      font-size: 22px;
      line-height: 1.18;
      font-weight: 650;
      color: var(--inv-text, #0f172a);
      letter-spacing: -0.015em;
    }
    .inv-plan-title p {
      margin: 6px 0 0;
      color: var(--inv-muted, #64748b);
      font-size: 13px;
      font-weight: 500;
      line-height: 1.45;
    }
    .inv-plan-actions {
      display: flex;
      align-items: center;
      justify-content: flex-end;
      gap: 8px;
      flex-wrap: wrap;
      flex: 0 0 auto;
    }
    .inv-plan-btn,
    .inv-plan-icon-btn {
      border: 1px solid var(--inv-control-border, #d8e0ea);
      background: var(--inv-surface, #fff);
      color: var(--inv-text-soft, #334155);
      border-radius: var(--inv-radius-sm, 7px);
      min-height: 36px;
      padding: 8px 11px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 7px;
      font-size: 13px;
      font-weight: 650;
      line-height: 1;
      text-decoration: none;
      transition: background .18s ease, border-color .18s ease, color .18s ease, opacity .18s ease;
      white-space: nowrap;
      cursor: pointer;
    }
    .inv-plan-btn:hover,
    .inv-plan-icon-btn:hover { background: var(--inv-primary-soft, rgba(51,65,85,.09)); border-color: var(--inv-border-strong, #bdc7d4); color: var(--inv-text, #0f172a); }
    .inv-plan-btn.primary { background: var(--inv-primary, #334155); color: var(--inv-surface, #fff); border-color: var(--inv-primary, #334155); }
    .inv-plan-btn.primary:hover { background: var(--inv-primary-hover, #1f2937); color: var(--inv-surface, #fff); }
    .inv-plan-btn.danger { background: var(--inv-red-soft, rgba(239,68,68,.10)); color: var(--inv-red, #dc2626); border-color: transparent; }
    .inv-plan-btn:disabled { opacity: .56; cursor: not-allowed; }
    .inv-plan-btn svg,
    .inv-plan-icon-btn svg { width: 16px; height: 16px; flex: 0 0 auto; }
    .inv-plan-icon-btn { width: 34px; height: 34px; padding: 0; }
    .inv-plan-kpis {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 12px;
    }
    .inv-plan-kpi {
      min-width: 0;
      min-height: 92px;
      border: 1px solid var(--inv-border, #d8e0ea);
      border-radius: var(--inv-radius-md, 8px);
      background: var(--inv-surface, #fff);
      box-shadow: var(--inv-shadow-sm, 0 8px 22px rgba(15,23,42,.04));
      padding: 14px;
      display: flex;
      gap: 12px;
      align-items: flex-start;
      justify-content: space-between;
    }
    .inv-plan-kpi .ico {
      width: 38px;
      height: 38px;
      border-radius: var(--inv-radius-sm, 7px);
      display: grid;
      place-items: center;
      flex: 0 0 auto;
    }
    .inv-plan-kpi .ico svg { width: 18px; height: 18px; }
    .inv-plan-kpi .meta { min-width: 0; }
    .inv-plan-kpi span {
      display: block;
      color: var(--inv-muted, #64748b);
      font-size: 11px;
      font-weight: 700;
      letter-spacing: .02em;
      text-transform: uppercase;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .inv-plan-kpi strong {
      display: block;
      margin-top: 8px;
      color: var(--inv-text, #0f172a);
      font-size: 24px;
      line-height: 1;
      font-weight: 650;
      letter-spacing: -.02em;
    }
    .inv-plan-kpi small {
      display: block;
      margin-top: 8px;
      color: var(--inv-muted, #64748b);
      font-size: 12px;
      font-weight: 500;
      line-height: 1.35;
    }
    .tone-blue { background: var(--inv-blue-soft, rgba(59,130,246,.12)); color: var(--inv-blue, #2563eb); }
    .tone-emerald { background: var(--inv-emerald-soft, rgba(16,185,129,.12)); color: var(--inv-emerald, #059669); }
    .tone-amber { background: var(--inv-amber-soft, rgba(245,158,11,.12)); color: var(--inv-amber, #d97706); }
    .tone-red { background: var(--inv-red-soft, rgba(239,68,68,.12)); color: var(--inv-red, #dc2626); }
    .inv-plan-card {
      border: 1px solid var(--inv-border, #d8e0ea);
      border-radius: var(--inv-radius-md, 8px);
      background: var(--inv-surface, #fff);
      box-shadow: var(--inv-shadow-sm, 0 8px 22px rgba(15,23,42,.04));
      min-width: 0;
      overflow: hidden;
    }
    .inv-plan-card-head {
      min-height: 58px;
      padding: 14px 16px;
      border-bottom: 1px solid var(--inv-border, #d8e0ea);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
    }
    .inv-plan-card-head h3 { margin: 0; font-size: 15px; font-weight: 650; color: var(--inv-text, #0f172a); }
    .inv-plan-card-head p { margin: 3px 0 0; font-size: 12px; font-weight: 500; color: var(--inv-muted, #64748b); }
    .inv-plan-editor {
      padding: 14px 16px;
      display: grid;
      grid-template-columns: 1.2fr .9fr .6fr .6fr .6fr .6fr .55fr .55fr auto;
      gap: 10px;
      align-items: end;
      background: var(--inv-surface, #fff);
    }
    .inv-plan-field { min-width: 0; position: relative; display: flex; flex-direction: column; gap: 6px; }
    .inv-plan-label { font-size: 11px; text-transform: uppercase; letter-spacing: .03em; font-weight: 750; color: var(--inv-muted, #64748b); }
    .inv-plan-field svg {
      width: 16px;
      height: 16px;
      position: absolute;
      left: 11px;
      bottom: 10px;
      color: var(--inv-muted, #64748b);
      pointer-events: none;
    }
    .inv-plan-input,
    .inv-plan-select {
      width: 100%;
      min-width: 0;
      min-height: 38px;
      border: 1px solid var(--inv-control-border, #d8e0ea);
      background: var(--inv-surface, #fff);
      color: var(--inv-text, #0f172a);
      border-radius: var(--inv-radius-sm, 7px);
      padding: 8px 10px;
      font-size: 13px;
      font-weight: 550;
      outline: none;
    }
    .inv-plan-field.has-icon .inv-plan-input { padding-left: 34px; }
    .inv-plan-input:focus,
    .inv-plan-select:focus { border-color: var(--inv-primary, #334155); box-shadow: 0 0 0 3px var(--inv-primary-soft, rgba(51,65,85,.12)); }
    .inv-plan-toolbar {
      padding: 12px;
      border-bottom: 1px solid var(--inv-border, #d8e0ea);
      display: grid;
      grid-template-columns: minmax(240px, 1fr) minmax(150px, 180px) minmax(150px, 180px) auto;
      gap: 10px;
      align-items: center;
      background: var(--inv-surface, #fff);
    }
    .inv-plan-toolbar .inv-plan-field svg { top: 50%; bottom: auto; transform: translateY(-50%); }
    .inv-plan-table-wrap { width: 100%; max-width: 100%; overflow-x: auto; }
    .inv-plan-table { width: 100%; min-width: 1080px; border-collapse: collapse; table-layout: fixed; }
    .inv-plan-table th,
    .inv-plan-table td { padding: 11px 12px; border-bottom: 1px solid var(--inv-border, #d8e0ea); text-align: left; vertical-align: middle; }
    .inv-plan-table th { background: var(--inv-subtle, #f8fafc); color: var(--inv-muted, #64748b); font-size: 11px; line-height: 1.2; text-transform: uppercase; letter-spacing: .03em; font-weight: 750; }
    .inv-plan-item { min-width: 0; }
    .inv-plan-item strong { display: block; font-size: 13px; font-weight: 700; color: var(--inv-text, #0f172a); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .inv-plan-item span { display: block; margin-top: 3px; font-size: 11px; color: var(--inv-muted, #64748b); font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .inv-plan-num { text-align: right !important; font-variant-numeric: tabular-nums; }
    .inv-plan-pill { display: inline-flex; align-items: center; gap: 5px; min-height: 24px; border-radius: var(--inv-radius-xs, 6px); padding: 3px 8px; font-size: 12px; font-weight: 700; white-space: nowrap; border: 1px solid transparent; }
    .pill-healthy, .pill-active { background: var(--inv-emerald-soft, rgba(16,185,129,.12)); color: var(--inv-emerald, #059669); border-color: rgba(16,185,129,.2); }
    .pill-low { background: var(--inv-amber-soft, rgba(245,158,11,.12)); color: var(--inv-amber, #d97706); border-color: rgba(245,158,11,.22); }
    .pill-critical { background: var(--inv-red-soft, rgba(239,68,68,.12)); color: var(--inv-red, #dc2626); border-color: rgba(239,68,68,.22); }
    .pill-inactive { background: var(--inv-slate-soft, #eef2f7); color: var(--inv-muted, #64748b); border-color: var(--inv-border, #d8e0ea); }
    .inv-plan-actions-cell { text-align: right !important; white-space: nowrap; }
    .inv-plan-row-actions { display: inline-flex; justify-content: flex-end; gap: 6px; }
    .inv-plan-empty { padding: 28px; text-align: center; color: var(--inv-muted, #64748b); font-size: 13px; font-weight: 550; }
    .inv-plan-toast { position: fixed; right: 20px; bottom: 20px; z-index: 9999; min-width: 260px; max-width: 420px; border-radius: var(--inv-radius-md, 8px); padding: 12px 14px; border: 1px solid var(--inv-border, #d8e0ea); background: var(--inv-surface, #fff); color: var(--inv-text, #0f172a); box-shadow: 0 18px 40px rgba(15,23,42,.16); font-size: 13px; font-weight: 650; opacity: 0; transform: translateY(8px); pointer-events: none; transition: all .18s ease; }
    .inv-plan-toast.show { opacity: 1; transform: translateY(0); }
    .inv-plan-toast.ok { border-color: rgba(16,185,129,.35); }
    .inv-plan-toast.bad { border-color: rgba(239,68,68,.35); }
    .inv-plan-toast.warn { border-color: rgba(245,158,11,.35); }
    @media (max-width: 1280px) { .inv-plan-editor { grid-template-columns: repeat(4, minmax(0, 1fr)); } .inv-plan-editor .editor-actions { grid-column: span 4; justify-content: flex-end; } }
    @media (max-width: 1100px) { .inv-plan-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } .inv-plan-toolbar { grid-template-columns: 1fr 1fr; } }
    @media (max-width: 720px) { .inv-plan-head { flex-direction: column; } .inv-plan-actions { justify-content: flex-start; width: 100%; } .inv-plan-kpis, .inv-plan-toolbar, .inv-plan-editor { grid-template-columns: 1fr; } .inv-plan-editor .editor-actions { grid-column: auto; justify-content: flex-start; } }
  </style>

  <header class="inv-plan-head">
    <div class="inv-plan-title">
      <span class="eyebrow"><i data-lucide="sliders-horizontal"></i> Planning / Reorder</span>
      <h2>Reorder Rules</h2>
      <p>Define item and warehouse reorder levels before low-stock alerts and purchase suggestions are generated.</p>
    </div>
    <div class="inv-plan-actions">
      <button class="inv-plan-btn" type="button" data-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
      <button class="inv-plan-btn primary" type="button" data-focus-editor><i data-lucide="plus"></i> New Rule</button>
    </div>
  </header>

  <section class="inv-plan-kpis">
    <article class="inv-plan-kpi"><div class="meta"><span>Total rules</span><strong data-kpi-total>0</strong><small>Configured item × warehouse rules</small></div><div class="ico tone-blue"><i data-lucide="list-checks"></i></div></article>
    <article class="inv-plan-kpi"><div class="meta"><span>Active rules</span><strong data-kpi-active>0</strong><small>Used for low-stock calculations</small></div><div class="ico tone-emerald"><i data-lucide="check-circle-2"></i></div></article>
    <article class="inv-plan-kpi"><div class="meta"><span>Low / critical</span><strong data-kpi-alerts>0</strong><small>Current stock needs attention</small></div><div class="ico tone-amber"><i data-lucide="triangle-alert"></i></div></article>
    <article class="inv-plan-kpi"><div class="meta"><span>Avg lead days</span><strong data-kpi-lead>0</strong><small>Planning procurement lead time</small></div><div class="ico tone-red"><i data-lucide="clock-3"></i></div></article>
  </section>

  <article class="inv-plan-card">
    <div class="inv-plan-card-head">
      <div>
        <h3 data-editor-title>Create reorder rule</h3>
        <p>Set minimum, reorder and maximum quantities for a specific warehouse.</p>
      </div>
      <span class="inv-plan-pill pill-active" data-editor-state>Ready</span>
    </div>
    <form class="inv-plan-editor" data-rule-form>
      <input type="hidden" data-rule-id value="">
      <label class="inv-plan-field"><span class="inv-plan-label">Item</span><select class="inv-plan-select" data-item required><option value="">Select item</option></select></label>
      <label class="inv-plan-field"><span class="inv-plan-label">Warehouse</span><select class="inv-plan-select" data-warehouse required><option value="">Select warehouse</option></select></label>
      <label class="inv-plan-field"><span class="inv-plan-label">Minimum</span><input class="inv-plan-input" type="number" min="0" step="0.0001" data-minimum placeholder="0"></label>
      <label class="inv-plan-field"><span class="inv-plan-label">Reorder</span><input class="inv-plan-input" type="number" min="0" step="0.0001" data-reorder placeholder="0"></label>
      <label class="inv-plan-field"><span class="inv-plan-label">Maximum</span><input class="inv-plan-input" type="number" min="0" step="0.0001" data-maximum placeholder="0"></label>
      <label class="inv-plan-field"><span class="inv-plan-label">MOQ</span><input class="inv-plan-input" type="number" min="0" step="0.0001" data-minimum-order placeholder="0"></label>
      <label class="inv-plan-field"><span class="inv-plan-label">Lead days</span><input class="inv-plan-input" type="number" min="0" step="1" data-lead-days placeholder="0"></label>
      <label class="inv-plan-field"><span class="inv-plan-label">Status</span><select class="inv-plan-select" data-status><option value="active">Active</option><option value="inactive">Inactive</option></select></label>
      <div class="inv-plan-actions editor-actions">
        <button class="inv-plan-btn" type="button" data-clear-form>Clear</button>
        <button class="inv-plan-btn primary" type="submit"><i data-lucide="save"></i> Save Rule</button>
      </div>
    </form>
  </article>

  <article class="inv-plan-card">
    <div class="inv-plan-card-head">
      <div>
        <h3>Rule list</h3>
        <p>Rules are the source for low-stock alerts and suggested purchase quantities.</p>
      </div>
      <span class="inv-plan-pill" data-table-count>0 records</span>
    </div>
    <div class="inv-plan-toolbar">
      <div class="inv-plan-field has-icon"><i data-lucide="search"></i><input class="inv-plan-input" data-search placeholder="Search item, SKU, warehouse..."></div>
      <select class="inv-plan-select" data-filter-warehouse><option value="0">All warehouses</option></select>
      <select class="inv-plan-select" data-filter-status><option value="">All statuses</option><option value="active">Active</option><option value="inactive">Inactive</option></select>
      <button class="inv-plan-btn" type="button" data-clear-filters><i data-lucide="rotate-ccw"></i> Clear</button>
    </div>
    <div class="inv-plan-table-wrap">
      <table class="inv-plan-table">
        <colgroup><col style="width:22%"><col style="width:14%"><col style="width:8%"><col style="width:8%"><col style="width:8%"><col style="width:8%"><col style="width:8%"><col style="width:9%"><col style="width:7%"><col style="width:8%"></colgroup>
        <thead>
          <tr>
            <th>Item</th>
            <th>Warehouse</th>
            <th class="inv-plan-num">Available</th>
            <th class="inv-plan-num">Minimum</th>
            <th class="inv-plan-num">Reorder</th>
            <th class="inv-plan-num">Maximum</th>
            <th class="inv-plan-num">Suggested</th>
            <th>Status</th>
            <th>Rule</th>
            <th class="inv-plan-actions-cell">Actions</th>
          </tr>
        </thead>
        <tbody data-rules-body><tr><td colspan="10" class="inv-plan-empty">Loading reorder rules...</td></tr></tbody>
      </table>
    </div>
  </article>

  <div class="inv-plan-toast" data-toast></div>

  <script>
    (function () {
      var root = document.getElementById('inventoryReorderRulesPage');
      if (!root || root.dataset.ready === '1') return;
      root.dataset.ready = '1';

      var listUrl = <?= json_encode($listUrl); ?>;
      var saveUrl = <?= json_encode($saveUrl); ?>;
      var toggleUrl = <?= json_encode($toggleUrl); ?>;
      var state = {
        rows: [],
        dropdowns: { items: [], warehouses: [] },
        filters: { search: '', warehouse_id: '0', status: '' }
      };

      function qs(sel) { return root.querySelector(sel); }
      function esc(value) { return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]; }); }
      function qty(value) { return Number(value || 0).toLocaleString(undefined, { maximumFractionDigits: 4 }); }
      function withContext(url, extra) {
        var params = new URLSearchParams(window.location.search || '');
        params.set('page', 'reorder-rules');
        if (extra) {
          Object.keys(extra).forEach(function (key) {
            if (extra[key] !== undefined && extra[key] !== null && extra[key] !== '') params.set(key, extra[key]);
          });
        }
        return url + '?' + params.toString();
      }
      function requestJson(url, options) {
        return fetch(url, Object.assign({ headers: { 'X-Requested-With': 'XMLHttpRequest' } }, options || {}))
          .then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (json) {
              if (!res.ok || json.success === false) throw new Error(json.message || 'Request failed');
              return json;
            });
          });
      }
      function toast(message, tone) {
        var el = qs('[data-toast]');
        if (!el) return;
        el.className = 'inv-plan-toast show ' + (tone || 'ok');
        el.textContent = message;
        clearTimeout(toast.t);
        toast.t = setTimeout(function () { el.className = 'inv-plan-toast'; }, 3800);
      }
      function resetSelect(select, placeholder) {
        if (!select) return;
        while (select.firstChild) select.removeChild(select.firstChild);
        var opt = document.createElement('option');
        opt.value = '';
        opt.textContent = placeholder || 'Select';
        select.appendChild(opt);
      }
      function addOption(select, value, label, selected) {
        if (!select) return;
        var opt = document.createElement('option');
        opt.value = String(value);
        opt.textContent = label;
        if (String(selected) === String(value)) opt.selected = true;
        select.appendChild(opt);
      }
      function itemLabel(item) { return (item.item_code || item.sku || ('#' + item.id)) + ' - ' + (item.item_name || 'Item'); }
      function whLabel(warehouse) { return (warehouse.warehouse_code ? warehouse.warehouse_code + ' · ' : '') + (warehouse.warehouse_name || 'Warehouse'); }
      function statusLabel(value) { return value === 'critical' ? 'Critical' : (value === 'low' ? 'Low' : 'Healthy'); }

      function fillDropdowns() {
        var itemSelect = qs('[data-item]');
        var warehouseSelect = qs('[data-warehouse]');
        var filterWarehouse = qs('[data-filter-warehouse]');
        var oldItem = itemSelect ? itemSelect.value : '';
        var oldWarehouse = warehouseSelect ? warehouseSelect.value : '';
        var oldFilterWarehouse = filterWarehouse ? filterWarehouse.value : '0';

        resetSelect(itemSelect, 'Select item');
        state.dropdowns.items.forEach(function (item) { addOption(itemSelect, item.id, itemLabel(item), oldItem); });

        resetSelect(warehouseSelect, 'Select warehouse');
        state.dropdowns.warehouses.forEach(function (warehouse) { addOption(warehouseSelect, warehouse.id, whLabel(warehouse), oldWarehouse); });

        if (filterWarehouse) {
          while (filterWarehouse.firstChild) filterWarehouse.removeChild(filterWarehouse.firstChild);
          addOption(filterWarehouse, '0', 'All warehouses', oldFilterWarehouse);
          state.dropdowns.warehouses.forEach(function (warehouse) { addOption(filterWarehouse, warehouse.id, whLabel(warehouse), oldFilterWarehouse); });
        }
      }

      function updateKpis(summary) {
        summary = summary || {};
        qs('[data-kpi-total]').textContent = qty(summary.rule_count || state.rows.length);
        qs('[data-kpi-active]').textContent = qty(summary.active_count || 0);
        qs('[data-kpi-alerts]').textContent = qty((summary.low_count || 0) + (summary.critical_count || 0));
        qs('[data-kpi-lead]').textContent = qty(summary.avg_lead_days || 0);
      }

      function renderRows() {
        var body = qs('[data-rules-body]');
        if (!body) return;
        qs('[data-table-count]').textContent = state.rows.length + ' records';

        if (!state.rows.length) {
          body.innerHTML = '<tr><td colspan="10" class="inv-plan-empty">No reorder rules found. Create the first rule above.</td></tr>';
          return;
        }

        body.innerHTML = state.rows.map(function (row) {
          var planningClass = row.planning_status === 'critical' ? 'pill-critical' : (row.planning_status === 'low' ? 'pill-low' : 'pill-healthy');
          var ruleClass = row.status === 'active' ? 'pill-active' : 'pill-inactive';
          return '<tr data-rule-id="' + esc(row.id) + '">'
            + '<td><div class="inv-plan-item"><strong>' + esc(row.item_name || 'Item') + '</strong><span>' + esc(row.item_code || row.sku || ('#' + row.item_id)) + '</span></div></td>'
            + '<td><div class="inv-plan-item"><strong>' + esc(row.warehouse_name || 'Warehouse') + '</strong><span>' + esc(row.warehouse_code || '') + '</span></div></td>'
            + '<td class="inv-plan-num">' + qty(row.available_quantity) + '</td>'
            + '<td class="inv-plan-num">' + qty(row.minimum_qty) + '</td>'
            + '<td class="inv-plan-num">' + qty(row.reorder_level) + '</td>'
            + '<td class="inv-plan-num">' + qty(row.maximum_qty) + '</td>'
            + '<td class="inv-plan-num">' + qty(row.suggested_qty) + '</td>'
            + '<td><span class="inv-plan-pill ' + planningClass + '">' + esc(statusLabel(row.planning_status)) + '</span></td>'
            + '<td><span class="inv-plan-pill ' + ruleClass + '">' + esc(row.status === 'active' ? 'Active' : 'Inactive') + '</span></td>'
            + '<td class="inv-plan-actions-cell"><div class="inv-plan-row-actions">'
            + '<button class="inv-plan-icon-btn" type="button" data-edit-rule title="Edit"><i data-lucide="pencil"></i></button>'
            + '<button class="inv-plan-icon-btn" type="button" data-toggle-rule title="Toggle"><i data-lucide="power"></i></button>'
            + '</div></td>'
            + '</tr>';
        }).join('');

        if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
      }

      function formPayload() {
        return {
          id: qs('[data-rule-id]').value || '',
          item_id: qs('[data-item]').value || '',
          warehouse_id: qs('[data-warehouse]').value || '',
          minimum_qty: qs('[data-minimum]').value || 0,
          reorder_level: qs('[data-reorder]').value || 0,
          maximum_qty: qs('[data-maximum]').value || 0,
          minimum_order_qty: qs('[data-minimum-order]').value || 0,
          lead_time_days: qs('[data-lead-days]').value || 0,
          status: qs('[data-status]').value || 'active'
        };
      }

      function clearForm() {
        qs('[data-rule-id]').value = '';
        qs('[data-item]').value = '';
        qs('[data-warehouse]').value = '';
        qs('[data-minimum]').value = '';
        qs('[data-reorder]').value = '';
        qs('[data-maximum]').value = '';
        qs('[data-minimum-order]').value = '';
        qs('[data-lead-days]').value = '';
        qs('[data-status]').value = 'active';
        qs('[data-editor-title]').textContent = 'Create reorder rule';
        qs('[data-editor-state]').textContent = 'Ready';
        qs('[data-editor-state]').className = 'inv-plan-pill pill-active';
      }

      function editRule(row) {
        qs('[data-rule-id]').value = row.id || '';
        qs('[data-item]').value = row.item_id || '';
        qs('[data-warehouse]').value = row.warehouse_id || '';
        qs('[data-minimum]').value = row.minimum_qty || 0;
        qs('[data-reorder]').value = row.reorder_level || 0;
        qs('[data-maximum]').value = row.maximum_qty || 0;
        qs('[data-minimum-order]').value = row.minimum_order_qty || 0;
        qs('[data-lead-days]').value = row.lead_time_days || 0;
        qs('[data-status]').value = row.status || 'active';
        qs('[data-editor-title]').textContent = 'Edit reorder rule';
        qs('[data-editor-state]').textContent = 'Editing';
        qs('[data-editor-state]').className = 'inv-plan-pill pill-low';
        root.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }

      function loadRules() {
        var extra = {
          search: state.filters.search,
          warehouse_id: state.filters.warehouse_id !== '0' ? state.filters.warehouse_id : '',
          status: state.filters.status
        };

        return requestJson(withContext(listUrl, extra)).then(function (json) {
          var data = json.data || {};
          state.rows = Array.isArray(data.rows) ? data.rows : [];
          state.dropdowns.items = data.dropdowns && Array.isArray(data.dropdowns.items) ? data.dropdowns.items : state.dropdowns.items;
          state.dropdowns.warehouses = data.dropdowns && Array.isArray(data.dropdowns.warehouses) ? data.dropdowns.warehouses : state.dropdowns.warehouses;
          fillDropdowns();
          updateKpis(data.summary || {});
          renderRows();
          return data;
        }).catch(function (err) {
          console.error('Reorder rule load failed:', err);
          toast(err.message || 'Unable to load reorder rules.', 'bad');
          renderRows();
        });
      }

      root.addEventListener('submit', function (event) {
        if (!event.target.matches('[data-rule-form]')) return;
        event.preventDefault();
        var payload = formPayload();
        requestJson(withContext(saveUrl), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          body: JSON.stringify(payload)
        }).then(function (json) {
          toast(json.message || 'Reorder rule saved.', 'ok');
          clearForm();
          return loadRules();
        }).catch(function (err) {
          toast(err.message || 'Unable to save reorder rule.', 'bad');
        });
      });

      root.addEventListener('click', function (event) {
        var btn = event.target.closest('button');
        if (!btn) return;

        if (btn.matches('[data-refresh]')) { loadRules(); return; }
        if (btn.matches('[data-focus-editor]')) { clearForm(); qs('[data-item]').focus(); return; }
        if (btn.matches('[data-clear-form]')) { clearForm(); return; }
        if (btn.matches('[data-clear-filters]')) {
          state.filters.search = '';
          state.filters.warehouse_id = '0';
          state.filters.status = '';
          qs('[data-search]').value = '';
          qs('[data-filter-warehouse]').value = '0';
          qs('[data-filter-status]').value = '';
          loadRules();
          return;
        }

        var tr = btn.closest('[data-rule-id]');
        if (!tr) return;
        var id = tr.getAttribute('data-rule-id');
        var row = state.rows.find(function (item) { return String(item.id) === String(id); });
        if (!row) return;

        if (btn.matches('[data-edit-rule]')) {
          editRule(row);
          return;
        }

        if (btn.matches('[data-toggle-rule]')) {
          var nextStatus = row.status === 'active' ? 'inactive' : 'active';
          requestJson(withContext(toggleUrl), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ id: row.id, status: nextStatus })
          }).then(function (json) {
            toast(json.message || 'Reorder rule updated.', 'ok');
            return loadRules();
          }).catch(function (err) {
            toast(err.message || 'Unable to update reorder rule.', 'bad');
          });
        }
      });

      root.addEventListener('input', function (event) {
        var target = event.target;
        if (target.matches('[data-search]')) {
          state.filters.search = target.value || '';
          clearTimeout(root._planSearchTimer);
          root._planSearchTimer = setTimeout(loadRules, 260);
        }
      });

      root.addEventListener('change', function (event) {
        var target = event.target;
        if (target.matches('[data-filter-warehouse]')) {
          state.filters.warehouse_id = target.value || '0';
          loadRules();
        }
        if (target.matches('[data-filter-status]')) {
          state.filters.status = target.value || '';
          loadRules();
        }
      });

      loadRules();
    })();
  </script>
</section>
