<?php
$dropdownUrl = site_url('api/v1/inventory/stock-control/dropdowns');
$listUrl = site_url('api/v1/inventory/stock-control/stock-adjustment');
$saveUrl = site_url('api/v1/inventory/stock-control/stock-adjustment/save');
$balanceUrl = site_url('api/v1/inventory/stock-control/warehouse-stock');
?>
<section class="sa-page stock-adjustment-page" id="stockAdjustmentPage" data-page="stock-adjustment">
  <style>
    .sa-page {
      display: flex;
      flex-direction: column;
      gap: 16px;
      color: var(--inv-text, #0f172a)
    }

    .sa-page * {
      box-sizing: border-box
    }

    .sa-head {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 14px
    }

    .sa-title-wrap {
      display: flex;
      flex-direction: column;
      gap: 6px;
      min-width: 0
    }

    .sa-kicker {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      width: max-content;
      padding: 5px 9px;
      border: 1px solid var(--inv-border, #d8e0ea);
      border-radius: 7px;
      background: var(--inv-card, #fff);
      font-size: 12px;
      font-weight: 650;
      color: var(--inv-muted, #64748b)
    }

    .sa-title {
      margin: 0;
      font-size: 24px;
      line-height: 1.1;
      font-weight: 750;
      letter-spacing: -.04em;
      color: var(--inv-text, #0f172a)
    }

    .sa-subtitle {
      margin: 0;
      font-size: 13px;
      line-height: 1.45;
      color: var(--inv-muted, #64748b);
      font-weight: 500
    }

    .sa-actions {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
      justify-content: flex-end
    }

    .sa-btn {
      height: 38px;
      border: 1px solid var(--inv-border, #d8e0ea);
      border-radius: 7px;
      background: var(--inv-card, #fff);
      color: var(--inv-text, #0f172a);
      font-size: 13px;
      font-weight: 650;
      padding: 0 12px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      cursor: pointer;
      transition: all .16s ease;
      white-space: nowrap
    }

    .sa-btn:hover {
      background: var(--inv-surface, #f8fafc);
      border-color: var(--inv-border-strong, #bfcbda)
    }

    .sa-btn-primary {
      background: var(--inv-primary, #334155);
      border-color: var(--inv-primary, #334155);
      color: #fff;
      box-shadow: 0 8px 20px rgba(15, 23, 42, .12)
    }

    .sa-btn-primary:hover {
      background: var(--inv-primary-strong, #1f2937);
      border-color: var(--inv-primary-strong, #1f2937)
    }

    .sa-btn-danger {
      background: #dc2626;
      border-color: #dc2626;
      color: #fff
    }

    .sa-btn-danger:hover {
      background: #b91c1c;
      border-color: #b91c1c
    }

    .sa-btn:disabled {
      opacity: .55;
      cursor: not-allowed;
      box-shadow: none
    }

    .sa-btn-icon {
      width: 36px;
      padding: 0
    }

    .sa-pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      border: 1px solid var(--inv-border, #d8e0ea);
      border-radius: 7px;
      padding: 4px 8px;
      background: var(--inv-card, #fff);
      font-size: 12px;
      font-weight: 650;
      color: var(--inv-muted, #64748b)
    }

    .sa-pill-amber {
      border-color: rgba(245, 158, 11, .32);
      background: rgba(245, 158, 11, .10);
      color: #b45309
    }

    .sa-pill-green {
      border-color: rgba(16, 185, 129, .32);
      background: rgba(16, 185, 129, .10);
      color: #047857
    }

    .sa-pill-red {
      border-color: rgba(239, 68, 68, .32);
      background: rgba(239, 68, 68, .10);
      color: #b91c1c
    }

    .sa-pill-blue {
      border-color: rgba(59, 130, 246, .32);
      background: rgba(59, 130, 246, .10);
      color: #1d4ed8
    }

    .sa-kpis {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 12px
    }

    .sa-kpi {
      border: 1px solid var(--inv-border, #d8e0ea);
      background: var(--inv-card, #fff);
      border-radius: 8px;
      padding: 14px 16px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      min-width: 0;
      box-shadow: 0 8px 22px rgba(15, 23, 42, .04)
    }

    .sa-kpi small {
      display: block;
      text-transform: uppercase;
      font-size: 11px;
      line-height: 1.2;
      letter-spacing: .02em;
      font-weight: 750;
      color: var(--inv-muted, #64748b);
      margin-bottom: 8px
    }

    .sa-kpi strong {
      display: block;
      font-size: 24px;
      line-height: 1;
      font-weight: 750;
      letter-spacing: -.04em;
      color: var(--inv-text, #0f172a)
    }

    .sa-iconbox {
      width: 42px;
      height: 42px;
      border-radius: 8px;
      display: grid;
      place-items: center;
      flex: 0 0 auto
    }

    .sa-icon-amber {
      background: rgba(245, 158, 11, .12);
      color: #b45309;
      border: 1px solid rgba(245, 158, 11, .28)
    }

    .sa-icon-green {
      background: rgba(16, 185, 129, .12);
      color: #047857;
      border: 1px solid rgba(16, 185, 129, .28)
    }

    .sa-icon-red {
      background: rgba(239, 68, 68, .12);
      color: #b91c1c;
      border: 1px solid rgba(239, 68, 68, .28)
    }

    .sa-icon-violet {
      background: rgba(124, 58, 237, .12);
      color: #6d28d9;
      border: 1px solid rgba(124, 58, 237, .28)
    }

    .sa-card {
      border: 1px solid var(--inv-border, #d8e0ea);
      background: var(--inv-card, #fff);
      border-radius: 8px;
      box-shadow: 0 8px 22px rgba(15, 23, 42, .04);
      overflow: hidden
    }

    .sa-card-head {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 12px;
      padding: 16px 18px;
      border-bottom: 1px solid var(--inv-border, #d8e0ea)
    }

    .sa-card-title {
      margin: 0;
      font-size: 16px;
      font-weight: 750;
      letter-spacing: -.02em;
      color: var(--inv-text, #0f172a)
    }

    .sa-card-desc {
      margin: 5px 0 0;
      font-size: 12px;
      line-height: 1.4;
      color: var(--inv-muted, #64748b);
      font-weight: 500
    }

    .sa-card-body {
      padding: 16px 18px
    }

    .sa-card-body-zero {
      padding: 0
    }

    .sa-form-grid {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 12px
    }

    .sa-field {
      display: flex;
      flex-direction: column;
      gap: 7px;
      min-width: 0
    }

    .sa-label {
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: .03em;
      font-weight: 750;
      color: var(--inv-muted, #64748b)
    }

    .sa-input,
    .sa-select,
    .sa-textarea {
      width: 100%;
      border: 1px solid var(--inv-border, #d8e0ea);
      border-radius: 7px;
      background: var(--inv-card, #fff);
      color: var(--inv-text, #0f172a);
      font-size: 13px;
      font-weight: 550;
      outline: none
    }

    .sa-input,
    .sa-select {
      height: 40px;
      padding: 0 11px
    }

    .sa-textarea {
      min-height: 76px;
      resize: vertical;
      padding: 10px 11px;
      line-height: 1.45
    }

    .sa-input:focus,
    .sa-select:focus,
    .sa-textarea:focus {
      border-color: var(--inv-primary, #334155);
      box-shadow: 0 0 0 3px rgba(51, 65, 85, .10)
    }

    .sa-span-2 {
      grid-column: span 2
    }

    .sa-line-gap {
      margin-top: 8px
    }

    .sa-table-wrap {
      width: 100%;
      overflow-x: auto
    }

    .sa-table {
      width: 100%;
      min-width: 1050px;
      border-collapse: collapse;
      table-layout: fixed
    }

    .sa-table th {
      background: var(--inv-surface, #f8fafc);
      padding: 10px 12px;
      border-bottom: 1px solid var(--inv-border, #d8e0ea);
      font-size: 11px;
      text-align: left;
      text-transform: uppercase;
      letter-spacing: .03em;
      font-weight: 750;
      color: var(--inv-muted, #64748b)
    }

    .sa-table td {
      padding: 12px;
      border-bottom: 1px solid var(--inv-border, #d8e0ea);
      font-size: 13px;
      vertical-align: middle
    }

    .sa-table tr:last-child td {
      border-bottom: 0
    }

    .sa-num {
      text-align: right;
      font-variant-numeric: tabular-nums
    }

    .sa-item-main {
      font-weight: 750;
      color: var(--inv-text, #0f172a);
      line-height: 1.2
    }

    .sa-item-sub {
      font-size: 12px;
      color: var(--inv-muted, #64748b);
      font-weight: 550;
      margin-top: 3px
    }

    .sa-footer {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      padding: 13px 18px;
      border-top: 1px solid var(--inv-border, #d8e0ea);
      background: var(--inv-surface, #f8fafc)
    }

    .sa-muted {
      font-size: 12px;
      color: var(--inv-muted, #64748b);
      font-weight: 600
    }

    .sa-net-pos {
      color: #047857
    }

    .sa-net-neg {
      color: #b91c1c
    }

    .sa-empty {
      padding: 24px;
      text-align: center;
      color: var(--inv-muted, #64748b);
      font-size: 13px;
      font-weight: 550
    }

    .sa-toast {
      position: fixed;
      right: 18px;
      bottom: 18px;
      z-index: 9999;
      min-width: 260px;
      max-width: 420px;
      border-radius: 9px;
      padding: 12px 14px;
      font-size: 13px;
      font-weight: 650;
      border: 1px solid var(--inv-border, #d8e0ea);
      background: var(--inv-card, #fff);
      box-shadow: 0 18px 50px rgba(15, 23, 42, .18);
      color: var(--inv-text, #0f172a)
    }

    .sa-toast.good {
      border-color: rgba(16, 185, 129, .35);
      color: #047857
    }

    .sa-toast.bad {
      border-color: rgba(239, 68, 68, .35);
      color: #b91c1c
    }

    .sa-toast.warn {
      border-color: rgba(245, 158, 11, .35);
      color: #b45309
    }

    @media (max-width:1200px) {
      .sa-kpis {
        grid-template-columns: repeat(2, minmax(0, 1fr))
      }

      .sa-form-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr))
      }

      .sa-span-2 {
        grid-column: span 2
      }
    }

    @media (max-width:760px) {
      .sa-head {
        flex-direction: column
      }

      .sa-actions {
        width: 100%;
        justify-content: flex-start
      }

      .sa-kpis {
        grid-template-columns: 1fr
      }

      .sa-form-grid {
        grid-template-columns: 1fr
      }

      .sa-span-2 {
        grid-column: auto
      }

      .sa-card-head,
      .sa-card-body,
      .sa-footer {
        padding-left: 14px;
        padding-right: 14px
      }

      .sa-title {
        font-size: 22px
      }
    }
  </style>

  <div class="sa-head">
    <div class="sa-title-wrap">
      <span class="sa-kicker"><i data-lucide="sliders-horizontal" style="width:14px;height:14px"></i> Authorised correction</span>
      <h1 class="sa-title">Stock Adjustment</h1>
      <p class="sa-subtitle">Correct stock for damage, shortage, excess count, obsolete stock, or manual audit corrections.</p>
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:4px"><span class="sa-pill sa-pill-amber">Adjustment</span><span class="sa-pill" data-doc-status>Draft</span></div>
    </div>
    <div class="sa-actions">
      <button class="sa-btn" type="button" data-save-draft><i data-lucide="save" style="width:15px;height:15px"></i> Save Draft</button>
      <button class="sa-btn sa-btn-primary" type="button" data-submit><i data-lucide="send" style="width:15px;height:15px"></i> Submit</button>
    </div>
  </div>

  <div class="sa-kpis">
    <div class="sa-kpi">
      <div><small>Adjustments</small><strong data-kpi-count>0</strong></div><span class="sa-iconbox sa-icon-amber"><i data-lucide="shield-check"></i></span>
    </div>
    <div class="sa-kpi">
      <div><small>Positive value</small><strong data-kpi-positive>0.00</strong></div><span class="sa-iconbox sa-icon-green"><i data-lucide="trending-up"></i></span>
    </div>
    <div class="sa-kpi">
      <div><small>Negative value</small><strong data-kpi-negative>0.00</strong></div><span class="sa-iconbox sa-icon-red"><i data-lucide="trending-down"></i></span>
    </div>
    <div class="sa-kpi">
      <div><small>Net value</small><strong data-kpi-net>0.00</strong></div><span class="sa-iconbox sa-icon-violet"><i data-lucide="sliders-horizontal"></i></span>
    </div>
  </div>

  <section class="sa-card">
    <div class="sa-card-head">
      <div>
        <h2 class="sa-card-title">Voucher header</h2>
        <p class="sa-card-desc">ADJ draft · posts directly to stock balance and ledger.</p>
      </div>
      <span class="sa-pill sa-pill-amber" data-type-pill>Decrease</span>
    </div>
    <div class="sa-card-body">
      <div class="sa-form-grid">
        <label class="sa-field"><span class="sa-label">Adjustment Type</span><select class="sa-select" data-adjustment-type>
            <option value="decrease">Decrease</option>
            <option value="increase">Increase</option>
          </select></label>
        <label class="sa-field"><span class="sa-label">Reason</span><select class="sa-select" data-reason>
            <option value="Damage">Damage</option>
            <option value="Shortage">Shortage</option>
            <option value="Excess found">Excess found</option>
            <option value="Re-count gain">Re-count gain</option>
            <option value="Theft / Lost">Theft / Lost</option>
            <option value="Obsolete">Obsolete</option>
            <option value="QC Rejection">QC Rejection</option>
            <option value="Other">Other</option>
          </select></label>
        <label class="sa-field"><span class="sa-label">Voucher Date</span><input class="sa-input" type="date" data-voucher-date></label>
        <label class="sa-field"><span class="sa-label">Warehouse</span><select class="sa-select" data-warehouse>
            <option value="">Select warehouse</option>
          </select></label>
        <label class="sa-field"><span class="sa-label">Location / Bin</span><select class="sa-select" data-location>
            <option value="">auto</option>
          </select></label>
        <label class="sa-field"><span class="sa-label">Reference</span><input class="sa-input" type="text" data-reference placeholder="ADJ note / audit ref"></label>
        <label class="sa-field sa-span-2"><span class="sa-label">Remarks</span><textarea class="sa-textarea" data-remarks placeholder="Why this adjustment is needed"></textarea></label>
        <label class="sa-field"><span class="sa-label">Evidence</span>
          <div class="sa-input" style="display:flex;align-items:center;color:var(--inv-muted,#64748b)">Drop file later / attach document</div>
        </label>
      </div>
    </div>
  </section>

  <section class="sa-card sa-line-gap">
    <div class="sa-card-head">
      <div>
        <h2 class="sa-card-title">Adjustment line</h2>
        <p class="sa-card-desc">Single-line adjustment for now. Multi-line voucher can be added later.</p>
      </div>
      <button class="sa-btn" type="button" data-clear-line><i data-lucide="eraser" style="width:14px;height:14px"></i> Clear line</button>
    </div>
    <div class="sa-card-body-zero">
      <div class="sa-table-wrap">
        <table class="sa-table">
          <colgroup>
            <col style="width:28%">
            <col style="width:12%">
            <col style="width:12%">
            <col style="width:12%">
            <col style="width:13%">
            <col style="width:13%">
            <col style="width:10%">
          </colgroup>
          <thead>
            <tr>
              <th>Item</th>
              <th class="sa-num">System Qty</th>
              <th class="sa-num">Adj Qty</th>
              <th class="sa-num">New Qty</th>
              <th class="sa-num">Unit Cost</th>
              <th class="sa-num">Value Impact</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td><select class="sa-select" data-item>
                  <option value="">Select item</option>
                </select></td>
              <td class="sa-num" data-system-qty>0</td>
              <td><input class="sa-input sa-num" type="number" min="0" step="0.0001" value="1" data-quantity></td>
              <td class="sa-num" data-new-qty>0</td>
              <td><input class="sa-input sa-num" type="number" min="0" step="0.0001" placeholder="Auto" data-unit-cost></td>
              <td class="sa-num" data-value-impact>0.00</td>
              <td><span class="sa-pill sa-pill-amber" data-line-status>Select item</span></td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="sa-footer">
        <div class="sa-muted">System qty <strong data-footer-system>0</strong> · New qty <strong data-footer-new>0</strong> · Net <strong data-footer-impact>0.00</strong></div>
        <div class="sa-actions"><button class="sa-btn" type="button" data-validate><i data-lucide="shield-check" style="width:14px;height:14px"></i> Validate</button><button class="sa-btn sa-btn-primary" type="button" data-post><i data-lucide="check-circle-2" style="width:14px;height:14px"></i> Post Adjustment</button></div>
      </div>
    </div>
  </section>

  <section class="sa-card">
    <div class="sa-card-head">
      <div>
        <h2 class="sa-card-title">Recent adjustment vouchers</h2>
        <p class="sa-card-desc">Posted adjustments update balance and appear in Stock Ledger.</p>
      </div>
      <span class="sa-pill" data-record-count>0 records</span>
    </div>
    <div class="sa-card-body" style="padding-bottom:10px">
      <div class="sa-form-grid" style="grid-template-columns:minmax(240px,1fr) minmax(160px,220px) minmax(160px,220px) auto">
        <input class="sa-input" type="search" data-search placeholder="Search voucher, item, warehouse or reason">
        <select class="sa-select" data-filter-type>
          <option value="all">All types</option>
          <option value="adjustment_in">Increase</option>
          <option value="adjustment_out">Decrease</option>
        </select>
        <select class="sa-select" data-filter-warehouse>
          <option value="0">All warehouses</option>
        </select>
        <button class="sa-btn" type="button" data-clear-filter><i data-lucide="rotate-ccw" style="width:14px;height:14px"></i> Clear</button>
      </div>
    </div>
    <div class="sa-table-wrap">
      <table class="sa-table">
        <colgroup>
          <col style="width:16%">
          <col style="width:22%">
          <col style="width:16%">
          <col style="width:12%">
          <col style="width:10%">
          <col style="width:12%">
          <col style="width:12%">
        </colgroup>
        <thead>
          <tr>
            <th>Voucher</th>
            <th>Item</th>
            <th>Warehouse</th>
            <th>Type</th>
            <th class="sa-num">Qty</th>
            <th class="sa-num">Value</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody data-recent-body>
          <tr>
            <td colspan="7" class="sa-empty">Loading adjustments...</td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>

  <script>
    (function() {
      var root = document.getElementById('stockAdjustmentPage');
      if (!root || root.dataset.ready === '1') return;
      root.dataset.ready = '1';

      var dropdownUrl = <?= json_encode($dropdownUrl); ?>;
      var listUrl = <?= json_encode($listUrl); ?>;
      var saveUrl = <?= json_encode($saveUrl); ?>;
      var balanceUrl = <?= json_encode($balanceUrl); ?>;

      var state = {
        dropdowns: {
          items: [],
          warehouses: [],
          locations: []
        },
        balances: [],
        rows: [],
        summary: {},
        filters: {
          search: '',
          movement_type: 'all',
          warehouse_id: '0'
        }
      };

      function ctx(url) {
        var params = new URLSearchParams(window.location.search || '');
        params.set('page', 'stock-adjustment');
        return url + (url.indexOf('?') === -1 ? '?' : '&') + params.toString();
      }

      function requestJson(url, options) {
        return fetch(url, Object.assign({
          headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          }
        }, options || {})).then(function(response) {
          return response.text().then(function(text) {
            var json = {};
            try {
              json = text ? JSON.parse(text) : {};
            } catch (err) {
              throw new Error(text || 'Invalid JSON response.');
            }
            if (!response.ok || json.success === false) {
              throw new Error(json.message || 'Request failed.');
            }
            return json;
          });
        });
      }

      function postJson(url, payload) {
        return requestJson(ctx(url), {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: JSON.stringify(payload)
        });
      }

      function money(value) {
        var n = Number(value || 0);
        return n.toLocaleString('en-IN', {
          minimumFractionDigits: 2,
          maximumFractionDigits: 2
        });
      }

      function qty(value) {
        var n = Number(value || 0);
        return n.toLocaleString('en-IN', {
          maximumFractionDigits: 4
        });
      }

      function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function(c) {
          return ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
          })[c];
        });
      }

      function toast(message, type) {
        var old = document.querySelector('.sa-toast');
        if (old) old.remove();

        var el = document.createElement('div');
        el.className = 'sa-toast ' + (type || '');
        el.textContent = message;
        document.body.appendChild(el);

        setTimeout(function() {
          if (el && el.parentNode) {
            el.parentNode.removeChild(el);
          }
        }, 3200);
      }

      function today() {
        var d = new Date();
        var m = String(d.getMonth() + 1).padStart(2, '0');
        var day = String(d.getDate()).padStart(2, '0');
        return d.getFullYear() + '-' + m + '-' + day;
      }

      function itemLabel(item) {
        return (item.item_code || item.sku || ('#' + item.id)) + ' · ' + (item.item_name || 'Item');
      }

      function whLabel(warehouse) {
        return (warehouse.warehouse_code || ('WH-' + warehouse.id)) + ' · ' + (warehouse.warehouse_name || 'Warehouse');
      }

      function locLabel(location) {
        return (location.location_code || ('LOC-' + location.id)) + ' · ' + (location.location_name || 'Location');
      }

      function setText(selector, value) {
        var el = root.querySelector(selector);
        if (el) {
          el.textContent = value;
        }
      }

      function resetSelect(select, placeholderText, placeholderValue) {
        if (!select) return;

        while (select.firstChild) {
          select.removeChild(select.firstChild);
        }

        var option = document.createElement('option');
        option.value = placeholderValue === undefined ? '' : String(placeholderValue);
        option.textContent = placeholderText || 'Select';
        select.appendChild(option);
      }

      function addSelectOption(select, value, label, selectedValue) {
        if (!select) return;

        var option = document.createElement('option');
        option.value = String(value);
        option.textContent = label;

        if (selectedValue !== undefined && String(selectedValue) === String(value)) {
          option.selected = true;
        }

        select.appendChild(option);
      }

      function getSelectedItem() {
        var itemSelect = root.querySelector('[data-item]');
        var id = itemSelect ? String(itemSelect.value || '') : '';

        return state.dropdowns.items.find(function(item) {
          return String(item.id) === id;
        }) || null;
      }

      function selectedType() {
        var typeSelect = root.querySelector('[data-adjustment-type]');
        return typeSelect && typeSelect.value === 'increase' ? 'increase' : 'decrease';
      }

      function getBalance() {
        var itemSelect = root.querySelector('[data-item]');
        var warehouseSelect = root.querySelector('[data-warehouse]');
        var locationSelect = root.querySelector('[data-location]');

        var itemId = itemSelect ? String(itemSelect.value || '') : '';
        var warehouseId = warehouseSelect ? String(warehouseSelect.value || '') : '';
        var locationId = locationSelect ? String(locationSelect.value || '') : '';

        if (!itemId || !warehouseId) {
          return null;
        }

        var rows = state.balances.filter(function(balance) {
          return String(balance.item_id) === itemId && String(balance.warehouse_id) === warehouseId;
        });

        if (locationId) {
          rows = rows.filter(function(balance) {
            return String(balance.location_id || '') === locationId;
          });
        }

        rows.sort(function(a, b) {
          return Number(b.available_quantity || b.quantity_on_hand || 0) - Number(a.available_quantity || a.quantity_on_hand || 0);
        });

        return rows[0] || null;
      }

      function fillDropdowns() {
        var itemSelect = root.querySelector('[data-item]');
        var warehouseSelect = root.querySelector('[data-warehouse]');
        var filterWarehouseSelect = root.querySelector('[data-filter-warehouse]');

        var selectedItem = itemSelect ? itemSelect.value : '';
        var selectedWarehouse = warehouseSelect ? warehouseSelect.value : '';
        var selectedFilterWarehouse = filterWarehouseSelect ? filterWarehouseSelect.value : '0';

        resetSelect(itemSelect, 'Select item');
        state.dropdowns.items.forEach(function(item) {
          addSelectOption(itemSelect, item.id, itemLabel(item), selectedItem);
        });

        resetSelect(warehouseSelect, 'Select warehouse');
        state.dropdowns.warehouses.forEach(function(warehouse) {
          addSelectOption(warehouseSelect, warehouse.id, whLabel(warehouse), selectedWarehouse);
        });

        resetSelect(filterWarehouseSelect, 'All warehouses', '0');
        state.dropdowns.warehouses.forEach(function(warehouse) {
          addSelectOption(filterWarehouseSelect, warehouse.id, whLabel(warehouse), selectedFilterWarehouse);
        });

        console.log('ADJUSTMENT SELECT OPTIONS:', {
          itemOptions: itemSelect ? itemSelect.options.length : 0,
          warehouseOptions: warehouseSelect ? warehouseSelect.options.length : 0,
          filterWarehouseOptions: filterWarehouseSelect ? filterWarehouseSelect.options.length : 0
        });
      }

      function fillLocations() {
        var warehouseSelect = root.querySelector('[data-warehouse]');
        var locationSelect = root.querySelector('[data-location]');

        if (!locationSelect) return;

        var warehouseId = warehouseSelect ? String(warehouseSelect.value || '') : '';
        var selectedLocation = locationSelect.value || '';

        var locations = state.dropdowns.locations.filter(function(location) {
          return !warehouseId || String(location.warehouse_id) === warehouseId;
        });

        resetSelect(locationSelect, 'auto');
        locations.forEach(function(location) {
          addSelectOption(locationSelect, location.id, locLabel(location), selectedLocation);
        });

        console.log('ADJUSTMENT LOCATION OPTIONS:', {
          warehouseId: warehouseId,
          locationOptions: locationSelect.options.length
        });
      }

      function recalc() {
        var type = selectedType();
        var quantityInput = root.querySelector('[data-quantity]');
        var unitCostInput = root.querySelector('[data-unit-cost]');
        var warehouseSelect = root.querySelector('[data-warehouse]');

        var quantity = quantityInput ? Number(quantityInput.value || 0) : 0;
        var item = getSelectedItem();
        var balance = getBalance();
        var systemQty = Number(balance ? balance.quantity_on_hand : 0);

        var unitCost = unitCostInput ? Number(unitCostInput.value || 0) : 0;
        if (!unitCost) {
          unitCost = Number(balance ? balance.average_cost : (item ? item.standard_cost : 0)) || 0;
        }

        var signedQty = type === 'increase' ? quantity : -quantity;
        var newQty = systemQty + signedQty;
        var impact = signedQty * unitCost;
        var warehouseId = warehouseSelect ? warehouseSelect.value : '';
        var ok = item && warehouseId && quantity > 0 && (type === 'increase' || newQty >= 0);

        setText('[data-system-qty]', qty(systemQty));
        setText('[data-new-qty]', qty(newQty));
        setText('[data-footer-system]', qty(systemQty));
        setText('[data-footer-new]', qty(newQty));

        var impactEl = root.querySelector('[data-value-impact]');
        if (impactEl) {
          impactEl.textContent = (impact >= 0 ? '+' : '-') + money(Math.abs(impact));
          impactEl.className = 'sa-num ' + (impact < 0 ? 'sa-net-neg' : 'sa-net-pos');
        }

        var footerImpactEl = root.querySelector('[data-footer-impact]');
        if (footerImpactEl) {
          footerImpactEl.textContent = (impact >= 0 ? '+' : '-') + money(Math.abs(impact));
          footerImpactEl.className = impact < 0 ? 'sa-net-neg' : 'sa-net-pos';
        }

        var typePillEl = root.querySelector('[data-type-pill]');
        if (typePillEl) {
          typePillEl.textContent = type === 'increase' ? 'Increase' : 'Decrease';
          typePillEl.className = 'sa-pill ' + (type === 'increase' ? 'sa-pill-green' : 'sa-pill-red');
        }

        var statusEl = root.querySelector('[data-line-status]');
        if (statusEl) {
          if (!item) {
            statusEl.textContent = 'Select item';
            statusEl.className = 'sa-pill sa-pill-amber';
          } else if (!warehouseId) {
            statusEl.textContent = 'Select warehouse';
            statusEl.className = 'sa-pill sa-pill-amber';
          } else if (quantity <= 0) {
            statusEl.textContent = 'Invalid qty';
            statusEl.className = 'sa-pill sa-pill-red';
          } else if (type === 'decrease' && newQty < 0) {
            statusEl.textContent = 'Shortage';
            statusEl.className = 'sa-pill sa-pill-red';
          } else {
            statusEl.textContent = 'Ready';
            statusEl.className = 'sa-pill sa-pill-green';
          }
        }

        return {
          item: item,
          balance: balance,
          systemQty: systemQty,
          quantity: quantity,
          unitCost: unitCost,
          newQty: newQty,
          impact: impact,
          ok: !!ok
        };
      }

      function renderRecent() {
        var tbody = root.querySelector('[data-recent-body]');
        if (!tbody) return;

        var recordCount = root.querySelector('[data-record-count]');
        if (recordCount) {
          recordCount.textContent = state.rows.length + ' records';
        }

        if (!state.rows.length) {
          tbody.innerHTML = '<tr><td colspan="7" class="sa-empty">No adjustment vouchers found.</td></tr>';
          return;
        }

        tbody.innerHTML = state.rows.map(function(row) {
          var isOut = row.movement_type === 'adjustment_out';
          var value = Number(row.total_value || row.value_impact || row.movement_value || 0);

          return '<tr>' +
            '<td><div class="sa-item-title">' + escapeHtml(row.voucher_no || row.reference_no || 'ADJ') + '</div><div class="sa-item-sub">' + escapeHtml(row.voucher_date || row.movement_date || '') + '</div></td>' +
            '<td><div class="sa-item-title">' + escapeHtml(row.item_name || 'Item') + '</div><div class="sa-item-sub">' + escapeHtml(row.item_code || row.sku || '') + '</div></td>' +
            '<td><div class="sa-item-title">' + escapeHtml(row.warehouse_name || 'Warehouse') + '</div><div class="sa-item-sub">' + escapeHtml(row.location_name || '') + '</div></td>' +
            '<td><span class="sa-pill ' + (isOut ? 'sa-pill-red' : 'sa-pill-green') + '">' + (isOut ? 'Decrease' : 'Increase') + '</span></td>' +
            '<td class="sa-num">' + (isOut ? '-' : '+') + qty(row.quantity || 0) + '</td>' +
            '<td class="sa-num ' + (value < 0 ? 'sa-net-neg' : 'sa-net-pos') + '">' + (value >= 0 ? '+' : '-') + money(Math.abs(value)) + '</td>' +
            '<td><span class="sa-pill sa-pill-blue">Posted</span></td>' +
          '</tr>';
        }).join('');
      }

      function renderSummary(summary) {
        summary = summary || {};
        setText('[data-kpi-count]', Number(summary.movement_count || summary.adjustment_count || 0));
        setText('[data-kpi-positive]', money(summary.positive_value || 0));
        setText('[data-kpi-negative]', money(summary.negative_value || 0));
        setText('[data-kpi-net]', money(summary.net_value || 0));
      }

      function loadDropdowns() {
        return requestJson(ctx(dropdownUrl)).then(function(json) {
          var data = json.data || {};
          var dropdowns = data.dropdowns || data;

          state.dropdowns.items = Array.isArray(dropdowns.items) ? dropdowns.items : [];
          state.dropdowns.warehouses = Array.isArray(dropdowns.warehouses) ? dropdowns.warehouses : [];
          state.dropdowns.locations = Array.isArray(dropdowns.locations) ? dropdowns.locations : [];

          console.log('ADJUSTMENT DROPDOWNS:', {
            items: state.dropdowns.items.length,
            warehouses: state.dropdowns.warehouses.length,
            locations: state.dropdowns.locations.length
          });

          fillDropdowns();
          fillLocations();

          try {
            recalc();
          } catch (err) {
            console.error('Adjustment recalc failed after dropdown load:', err);
          }

          return dropdowns;
        }).catch(function(err) {
          console.error('Adjustment dropdown API failed:', err);
          toast(err.message || 'Unable to load adjustment dropdowns.', 'bad');
        });
      }

      function loadBalances() {
        return requestJson(ctx(balanceUrl)).then(function(json) {
          var data = json.data || {};
          state.balances = Array.isArray(data.rows) ? data.rows : [];
          recalc();
          return data;
        }).catch(function(err) {
          console.error('Adjustment balance load failed:', err);
          state.balances = [];
          recalc();
        });
      }

      function loadRows() {
        var url = new URL(ctx(listUrl), window.location.origin);

        if (state.filters.search) {
          url.searchParams.set('search', state.filters.search);
        }
        if (state.filters.movement_type && state.filters.movement_type !== 'all') {
          url.searchParams.set('movement_type', state.filters.movement_type);
        }
        if (state.filters.warehouse_id && state.filters.warehouse_id !== '0') {
          url.searchParams.set('warehouse_id', state.filters.warehouse_id);
        }

        return requestJson(url.toString()).then(function(json) {
          var data = json.data || {};
          state.rows = Array.isArray(data.rows) ? data.rows : [];
          state.summary = data.summary || {};
          renderSummary(state.summary);
          renderRecent();
          return data;
        }).catch(function(err) {
          console.error('Adjustment list load failed:', err);
          state.rows = [];
          renderRecent();
        });
      }

      function validateLine(showMessage) {
        var result = recalc();
        var warehouseSelect = root.querySelector('[data-warehouse]');
        var warehouseId = warehouseSelect ? warehouseSelect.value : '';

        if (!result.item) {
          if (showMessage) toast('Please select an item.', 'bad');
          return false;
        }
        if (!warehouseId) {
          if (showMessage) toast('Please select a warehouse.', 'bad');
          return false;
        }
        if (result.quantity <= 0) {
          if (showMessage) toast('Quantity must be greater than zero.', 'bad');
          return false;
        }
        if (selectedType() === 'decrease' && result.newQty < 0) {
          if (showMessage) toast('Decrease quantity is more than available stock.', 'bad');
          return false;
        }

        if (showMessage) toast('Adjustment line is valid.', 'good');
        return true;
      }

      function postAdjustment() {
        if (!validateLine(true)) return;

        var calc = recalc();
        var btn = root.querySelector('[data-post]');

        var reasonInput = root.querySelector('[data-reason]');
        var dateInput = root.querySelector('[data-voucher-date]');
        var referenceInput = root.querySelector('[data-reference]');
        var remarksInput = root.querySelector('[data-remarks]');
        var itemInput = root.querySelector('[data-item]');
        var warehouseInput = root.querySelector('[data-warehouse]');
        var locationInput = root.querySelector('[data-location]');

        var payload = {
          adjustment_type: selectedType(),
          reason: reasonInput ? reasonInput.value : 'Manual adjustment',
          voucher_date: dateInput && dateInput.value ? dateInput.value : today(),
          reference_type: referenceInput && referenceInput.value ? referenceInput.value : 'manual_adjustment',
          remarks: remarksInput ? remarksInput.value : '',
          item_id: itemInput ? itemInput.value : '',
          warehouse_id: warehouseInput ? warehouseInput.value : '',
          location_id: locationInput ? locationInput.value : '',
          quantity: calc.quantity,
          unit_cost: calc.unitCost
        };

        if (btn) btn.disabled = true;

        postJson(saveUrl, payload).then(function(json) {
          toast((json.data && json.data.message) || json.message || 'Stock adjustment posted.', 'good');
          setText('[data-doc-status]', 'Posted');
          return Promise.all([loadBalances(), loadRows()]);
        }).catch(function(err) {
          toast(err.message || 'Unable to post adjustment.', 'bad');
        }).then(function() {
          if (btn) btn.disabled = false;
        });
      }

      root.addEventListener('change', function(event) {
        var target = event.target;

        if (target.matches('[data-item]')) {
          console.log('ADJUSTMENT ITEM SELECTED:', target.value);
          recalc();
          return;
        }

        if (target.matches('[data-warehouse]')) {
          console.log('ADJUSTMENT WAREHOUSE SELECTED:', target.value);
          fillLocations();
          recalc();
          return;
        }

        if (target.matches('[data-location]')) {
          console.log('ADJUSTMENT LOCATION SELECTED:', target.value);
          recalc();
          return;
        }

        if (target.matches('[data-adjustment-type], [data-reason]')) {
          recalc();
          return;
        }

        if (target.matches('[data-filter-type]')) {
          state.filters.movement_type = target.value;
          loadRows();
          return;
        }

        if (target.matches('[data-filter-warehouse]')) {
          state.filters.warehouse_id = target.value;
          loadRows();
          return;
        }
      });

      root.addEventListener('input', function(event) {
        var target = event.target;

        if (target.matches('[data-quantity], [data-unit-cost]')) {
          recalc();
          return;
        }

        if (target.matches('[data-search]')) {
          state.filters.search = target.value;
          clearTimeout(root._saSearchTimer);
          root._saSearchTimer = setTimeout(loadRows, 240);
        }
      });

      root.addEventListener('click', function(event) {
        var btn = event.target.closest('button');
        if (!btn) return;

        if (btn.matches('[data-clear-line]')) {
          var itemInput = root.querySelector('[data-item]');
          var quantityInput = root.querySelector('[data-quantity]');
          var unitCostInput = root.querySelector('[data-unit-cost]');

          if (itemInput) itemInput.value = '';
          if (quantityInput) quantityInput.value = '1';
          if (unitCostInput) unitCostInput.value = '';
          recalc();
          return;
        }

        if (btn.matches('[data-validate]')) {
          validateLine(true);
          return;
        }

        if (btn.matches('[data-post]')) {
          postAdjustment();
          return;
        }

        if (btn.matches('[data-save-draft]')) {
          setText('[data-doc-status]', 'Draft saved');
          toast('Draft kept on screen.', 'good');
          return;
        }

        if (btn.matches('[data-submit]')) {
          setText('[data-doc-status]', 'Pending Approval');
          toast('Submitted for approval.', 'good');
          return;
        }

        if (btn.matches('[data-clear-filter]')) {
          var searchInput = root.querySelector('[data-search]');
          var filterType = root.querySelector('[data-filter-type]');
          var filterWarehouse = root.querySelector('[data-filter-warehouse]');

          if (searchInput) searchInput.value = '';
          if (filterType) filterType.value = 'all';
          if (filterWarehouse) filterWarehouse.value = '0';

          state.filters = {
            search: '',
            movement_type: 'all',
            warehouse_id: '0'
          };
          loadRows();
        }
      });

      var voucherDateInput = root.querySelector('[data-voucher-date]');
      if (voucherDateInput) {
        voucherDateInput.value = today();
      }

      loadDropdowns()
        .then(function() {
          return loadBalances();
        })
        .then(function() {
          return loadRows();
        })
        .then(function() {
          if (window.lucide && window.lucide.createIcons) {
            window.lucide.createIcons();
          }
        })
        .catch(function(err) {
          console.error('Stock adjustment initial load failed:', err);
          toast(err.message || 'Unable to load stock adjustment.', 'bad');
        });
    })();
  </script>
</section>