<section class="inv-stock-transfer-page" id="stockTransferPage" data-mode="stock-transfer">
  <style>
    .inv-stock-transfer-page,
    .inv-stock-transfer-page * {
      box-sizing: border-box;
    }

    .inv-stock-transfer-page {
      width: 100%;
      max-width: 100%;
      overflow-x: hidden;
      display: flex;
      flex-direction: column;
      gap: 14px;
      color: var(--inv-text);
    }

    .st-page-head {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 14px;
      flex-wrap: wrap;
    }

    .st-head-main {
      min-width: 0;
      flex: 1 1 520px;
    }

    .st-title {
      margin: 0;
      font-size: 24px;
      line-height: 1.12;
      font-weight: 650;
      letter-spacing: -.022em;
      color: var(--inv-text);
    }

    .st-subtitle {
      margin: 6px 0 0;
      color: var(--inv-muted);
      font-size: 13px;
      line-height: 1.45;
      font-weight: 500;
    }

    .st-meta {
      display: flex;
      align-items: center;
      gap: 7px;
      margin-top: 11px;
      flex-wrap: wrap;
    }

    .st-actions {
      display: flex;
      align-items: center;
      justify-content: flex-end;
      gap: 8px;
      flex-wrap: wrap;
    }

    .st-btn {
      appearance: none;
      border: 1px solid var(--inv-border);
      background: var(--inv-surface);
      color: var(--inv-text);
      border-radius: var(--inv-radius-sm);
      min-height: 34px;
      padding: 7px 10px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 7px;
      font-size: 12px;
      font-weight: 650;
      cursor: pointer;
      box-shadow: var(--inv-shadow-sm);
      transition: transform .16s ease, border-color .16s ease, background .16s ease;
      white-space: nowrap;
    }

    .st-btn:hover {
      transform: translateY(-1px);
      border-color: var(--inv-border-strong);
    }

    .st-btn i,
    .st-btn svg {
      width: 14px;
      height: 14px;
    }

    .st-btn.primary {
      background: var(--inv-primary);
      border-color: var(--inv-primary);
      color: var(--inv-primary-contrast, #fff);
    }

    .st-btn.danger {
      background: var(--inv-red);
      border-color: var(--inv-red);
      color: #fff;
    }

    .st-btn.soft {
      background: var(--inv-bg);
    }

    .st-btn:disabled {
      opacity: .55;
      cursor: not-allowed;
      transform: none;
    }

    .st-pill {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 5px;
      min-height: 22px;
      max-width: 180px;
      padding: 3px 8px;
      border-radius: var(--inv-radius-xs);
      background: var(--inv-bg);
      color: var(--inv-muted);
      border: 1px solid var(--inv-border);
      font-size: 11px;
      line-height: 1;
      font-weight: 650;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .st-pill i,
    .st-pill svg {
      width: 12px;
      height: 12px;
    }

    .st-pill.orange {
      background: var(--inv-amber-soft);
      color: var(--inv-amber);
      border-color: color-mix(in srgb, var(--inv-amber) 38%, transparent);
    }

    .st-pill.cyan {
      background: var(--inv-blue-soft);
      color: var(--inv-blue);
      border-color: color-mix(in srgb, var(--inv-blue) 36%, transparent);
    }

    .st-pill.ok {
      background: var(--inv-emerald-soft);
      color: var(--inv-emerald);
      border-color: color-mix(in srgb, var(--inv-emerald) 38%, transparent);
    }

    .st-pill.warn {
      background: var(--inv-amber-soft);
      color: var(--inv-amber);
      border-color: color-mix(in srgb, var(--inv-amber) 38%, transparent);
    }

    .st-pill.bad {
      background: var(--inv-red-soft);
      color: var(--inv-red);
      border-color: color-mix(in srgb, var(--inv-red) 36%, transparent);
    }

    .st-kpis {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 12px;
    }

    .st-kpi {
      min-width: 0;
      display: grid;
      grid-template-columns: minmax(0, 1fr) 34px;
      gap: 10px;
      align-items: center;
      padding: 15px;
      border: 1px solid var(--inv-border);
      border-radius: var(--inv-radius-md);
      background: var(--inv-surface);
      box-shadow: var(--inv-shadow-sm);
    }

    .st-kpi-label {
      display: block;
      color: var(--inv-muted);
      font-size: 11px;
      font-weight: 650;
      text-transform: uppercase;
      letter-spacing: .035em;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .st-kpi-value {
      display: block;
      margin-top: 7px;
      color: var(--inv-text);
      font-size: 22px;
      line-height: 1;
      font-weight: 650;
      font-variant-numeric: tabular-nums;
    }

    .st-icon {
      width: 34px;
      height: 34px;
      border-radius: var(--inv-radius-sm);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border: 1px solid var(--inv-border);
      background: var(--inv-bg);
      color: var(--inv-muted);
    }

    .st-icon i,
    .st-icon svg {
      width: 16px;
      height: 16px;
    }

    .st-icon.orange {
      background: var(--inv-amber-soft);
      color: var(--inv-amber);
      border-color: color-mix(in srgb, var(--inv-amber) 35%, transparent);
    }

    .st-icon.cyan {
      background: var(--inv-blue-soft);
      color: var(--inv-blue);
      border-color: color-mix(in srgb, var(--inv-blue) 35%, transparent);
    }

    .st-icon.amber {
      background: var(--inv-amber-soft);
      color: var(--inv-amber);
      border-color: color-mix(in srgb, var(--inv-amber) 35%, transparent);
    }

    .st-icon.emerald {
      background: var(--inv-emerald-soft);
      color: var(--inv-emerald);
      border-color: color-mix(in srgb, var(--inv-emerald) 35%, transparent);
    }

    .st-route-grid {
      display: grid;
      grid-template-columns: minmax(0, 1fr) 38px minmax(0, 1fr);
      gap: 14px;
      align-items: center;
    }

    .st-route-arrow {
      width: 38px;
      height: 38px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      color: var(--inv-muted);
    }

    .st-route-arrow i,
    .st-route-arrow svg {
      width: 24px;
      height: 24px;
    }

    .st-card {
      min-width: 0;
      border: 1px solid var(--inv-border);
      border-radius: var(--inv-radius-md);
      background: var(--inv-surface);
      box-shadow: var(--inv-shadow-sm);
      overflow: hidden;
    }

    .st-card-head {
      min-height: 54px;
      padding: 13px 15px;
      border-bottom: 1px solid var(--inv-border);
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 12px;
    }

    .st-card-title {
      margin: 0;
      color: var(--inv-text);
      font-size: 15px;
      line-height: 1.25;
      font-weight: 650;
      letter-spacing: -.01em;
    }

    .st-card-subtitle {
      margin: 4px 0 0;
      color: var(--inv-muted);
      font-size: 12px;
      line-height: 1.4;
      font-weight: 500;
    }

    .st-card-body {
      padding: 13px 15px;
    }

    .st-lines-card {
  margin-top: 24px;
}


    .st-form-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 12px;
    }

    .st-field {
      min-width: 0;
    }

    .st-label {
      display: block;
      margin: 0 0 6px;
      color: var(--inv-muted);
      font-size: 11px;
      font-weight: 650;
      letter-spacing: .035em;
      text-transform: uppercase;
    }

    .st-input,
    .st-select {
      width: 100%;
      min-height: 38px;
      border: 1px solid var(--inv-border);
      border-radius: var(--inv-radius-sm);
      background: var(--inv-surface);
      color: var(--inv-text);
      padding: 8px 10px;
      font-size: 13px;
      font-weight: 500;
      outline: none;
      box-shadow: none;
    }

    .st-input:focus,
    .st-select:focus {
      border-color: var(--inv-primary);
      box-shadow: 0 0 0 3px var(--inv-primary-soft);
    }

    .st-table-wrap {
      width: 100%;
      overflow-x: auto;
    }

    .st-line-table {
      width: 100%;
      min-width: 980px;
      border-collapse: collapse;
      table-layout: fixed;
    }

    .st-line-table th,
    .st-line-table td {
      border-top: 1px solid var(--inv-border);
      padding: 9px 10px;
      vertical-align: middle;
      text-align: left;
    }

    .st-line-table th {
      background: var(--inv-bg);
      color: var(--inv-muted);
      font-size: 11px;
      font-weight: 650;
      text-transform: uppercase;
      letter-spacing: .03em;
    }

    .st-line-table .st-input,
    .st-line-table .st-select {
      min-height: 35px;
      font-size: 12px;
      padding: 7px 8px;
    }

    .st-number {
      text-align: right;
      font-variant-numeric: tabular-nums;
    }

    .st-line-footer {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      flex-wrap: wrap;
      padding: 12px 14px;
      border-top: 1px solid var(--inv-border);
      background: var(--inv-bg);
    }

    .st-total {
      color: var(--inv-muted);
      font-size: 12px;
      font-weight: 600;
    }

    .st-total strong {
      color: var(--inv-text);
      font-weight: 650;
    }

    .st-footer-actions {
      display: flex;
      align-items: center;
      justify-content: flex-end;
      gap: 8px;
      flex-wrap: wrap;
    }

    .st-list-table {
      width: 100%;
      min-width: 980px;
      border-collapse: collapse;
      table-layout: fixed;
    }

    .st-list-table th,
    .st-list-table td {
      border-top: 1px solid var(--inv-border);
      padding: 10px;
      font-size: 12px;
      vertical-align: middle;
      text-align: left;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .st-list-table th {
      background: var(--inv-bg);
      color: var(--inv-muted);
      font-size: 11px;
      font-weight: 650;
      text-transform: uppercase;
      letter-spacing: .03em;
    }

    .st-main {
      color: var(--inv-text);
      font-size: 13px;
      font-weight: 650;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .st-sub {
      margin-top: 3px;
      color: var(--inv-muted);
      font-size: 11px;
      font-weight: 500;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .st-empty {
      color: var(--inv-muted);
      text-align: center !important;
      padding: 18px 10px !important;
      font-weight: 600;
    }

    .st-remove {
      width: 28px;
      height: 28px;
      padding: 0;
      border-radius: var(--inv-radius-sm);
    }

    .st-notice {
      display: none;
      align-items: center;
      gap: 10px;
      padding: 10px 12px;
      border: 1px solid color-mix(in srgb, var(--inv-amber) 38%, transparent);
      border-radius: var(--inv-radius-md);
      background: var(--inv-amber-soft);
      color: var(--inv-text);
      font-size: 13px;
      font-weight: 600;
    }

    .st-notice.show {
      display: flex;
    }

    .st-notice i,
    .st-notice svg {
      width: 16px;
      height: 16px;
      color: var(--inv-amber);
      flex: 0 0 auto;
    }

    .st-toast {
      position: fixed;
      right: 18px;
      bottom: 18px;
      z-index: 2800;
      min-width: 240px;
      max-width: min(380px, calc(100vw - 36px));
      padding: 10px 12px;
      border: 1px solid var(--inv-border);
      border-radius: var(--inv-radius-sm);
      background: var(--inv-surface);
      color: var(--inv-text);
      box-shadow: var(--inv-shadow-md);
      font-size: 13px;
      font-weight: 650;
      transform: translateY(12px);
      opacity: 0;
      pointer-events: none;
      transition: .2s ease;
    }

    .st-toast.show {
      transform: translateY(0);
      opacity: 1;
    }

    .st-toast.ok {
      border-color: var(--inv-emerald);
    }

    .st-toast.bad {
      border-color: var(--inv-red);
    }

    .st-toast.warn {
      border-color: var(--inv-amber);
    }

    @media (max-width: 1180px) {
      .st-kpis {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }

      .st-route-grid {
        grid-template-columns: 1fr;
      }

      .st-route-arrow {
        display: none;
      }
    }

    @media (max-width: 720px) {
      .st-title {
        font-size: 20px;
      }

      .st-kpis,
      .st-form-grid {
        grid-template-columns: 1fr;
      }

      .st-actions,
      .st-footer-actions {
        width: 100%;
        justify-content: stretch;
      }

      .st-actions .st-btn,
      .st-footer-actions .st-btn {
        flex: 1 1 auto;
      }
    }
  </style>

  <div class="st-page-head">
    <div class="st-head-main">
      <h1 class="st-title">Stock Transfer</h1>
      <p class="st-subtitle">Move stock between warehouses, zones or bins.</p>
      <div class="st-meta">
        <span class="st-pill orange"><i data-lucide="repeat-2"></i> Transfer</span>
        <span class="st-pill" data-doc-status>Draft</span>
      </div>
    </div>
    <div class="st-actions">
      <button type="button" class="st-btn" data-save-draft><i data-lucide="save"></i>Save Draft</button>
      <button type="button" class="st-btn primary" data-submit-approval>Submit for Approval</button>
    </div>
  </div>

  <div class="st-kpis">
    <div class="st-kpi">
      <div><span class="st-kpi-label">Open Transfers</span><strong class="st-kpi-value" data-kpi="open">0</strong></div><span class="st-icon orange"><i data-lucide="repeat-2"></i></span>
    </div>
    <div class="st-kpi">
      <div><span class="st-kpi-label">In Transit</span><strong class="st-kpi-value" data-kpi="transit">0</strong></div><span class="st-icon cyan"><i data-lucide="truck"></i></span>
    </div>
    <div class="st-kpi">
      <div><span class="st-kpi-label">Pending Approval</span><strong class="st-kpi-value" data-kpi="pending">0</strong></div><span class="st-icon amber"><i data-lucide="clock"></i></span>
    </div>
    <div class="st-kpi">
      <div><span class="st-kpi-label">Completed (30d)</span><strong class="st-kpi-value" data-kpi="completed">0</strong></div><span class="st-icon emerald"><i data-lucide="check-circle-2"></i></span>
    </div>
  </div>

  <div class="st-notice" data-approval-notice><i data-lucide="shield-check"></i><span>Awaiting Warehouse Manager approval for this draft.</span></div>

  <form data-transfer-form>
    <div class="st-route-grid">
      <section class="st-card">
        <div class="st-card-head">
          <div>
            <h2 class="st-card-title">Source</h2>
            <p class="st-card-subtitle">Where the stock leaves from</p>
          </div>
        </div>
        <div class="st-card-body st-form-grid">
          <div class="st-field"><label class="st-label">Warehouse</label><select class="st-select" data-source-warehouse required>
              <option value="">Select source warehouse</option>
            </select></div>
          <div class="st-field"><label class="st-label">Default Bin</label><select class="st-select" data-source-bin>
              <option value="">auto</option>
            </select></div>
        </div>
      </section>
      <div class="st-route-arrow"><i data-lucide="arrow-right"></i></div>
      <section class="st-card">
        <div class="st-card-head">
          <div>
            <h2 class="st-card-title">Destination</h2>
            <p class="st-card-subtitle">Where the stock arrives</p>
          </div>
        </div>
        <div class="st-card-body st-form-grid">
          <div class="st-field"><label class="st-label">Warehouse</label><select class="st-select" data-destination-warehouse required>
              <option value="">Select destination warehouse</option>
            </select></div>
          <div class="st-field"><label class="st-label">Default Bin</label><select class="st-select" data-destination-bin>
              <option value="">auto</option>
            </select></div>
        </div>
      </section>
    </div>

    <section class="st-card st-lines-card">
      <div class="st-card-head">
        <div>
          <h2 class="st-card-title">Item lines</h2>
          <p class="st-card-subtitle"><span data-line-count>1</span> lines · <span data-route-label>Source → Destination</span></p>
        </div>
        <button type="button" class="st-btn" data-add-line><i data-lucide="plus"></i>Add line</button>
      </div>
      <div class="st-table-wrap">
        <table class="st-line-table">
          <colgroup>
            <col style="width:28%">
            <col style="width:10%">
            <col style="width:13%">
            <col style="width:16%">
            <col style="width:16%">
            <col style="width:11%">
            <col style="width:6%">
          </colgroup>
          <thead>
            <tr>
              <th>Item</th>
              <th>Available</th>
              <th>Transfer Qty</th>
              <th>Source Bin</th>
              <th>Destination Bin</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody data-lines></tbody>
        </table>
      </div>
      <div class="st-line-footer">
        <div class="st-total">Total qty <strong data-total-qty>0</strong></div>
        <div class="st-footer-actions">
          <button type="button" class="st-btn" data-cancel-draft>Cancel Draft</button>
          <button type="submit" class="st-btn primary" data-post-transfer><i data-lucide="check-circle-2"></i>Post Transfer</button>
        </div>
      </div>
    </section>
  </form>

  <section class="st-card">
    <div class="st-card-head">
      <div>
        <h2 class="st-card-title">Recent transfer vouchers</h2>
        <p class="st-card-subtitle">Posted transfers update source and destination balances.</p>
      </div>
      <span class="st-pill" data-record-count>0 records</span>
    </div>
    <div class="st-table-wrap">
      <table class="st-list-table">
        <colgroup>
          <col style="width:16%">
          <col style="width:22%">
          <col style="width:20%">
          <col style="width:20%">
          <col style="width:10%">
          <col style="width:12%">
        </colgroup>
        <thead>
          <tr>
            <th>Voucher</th>
            <th>Item</th>
            <th>Source</th>
            <th>Destination</th>
            <th>Qty</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody data-recent-rows>
          <tr>
            <td colspan="6" class="st-empty">Loading transfers...</td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>

  <div class="st-toast" data-toast>Done</div>

  <script>
    (function() {
      var root = document.getElementById('stockTransferPage');
      if (!root || root.dataset.ready === '1') return;
      root.dataset.ready = '1';

      var listUrl = <?= json_encode(site_url('api/v1/inventory/stock-control/stock-transfer')); ?>;
      var saveUrl = <?= json_encode(site_url('api/v1/inventory/stock-control/stock-transfer/save')); ?>;
      var dropdownUrl = <?= json_encode(site_url('api/v1/inventory/stock-control/dropdowns')); ?>;
      var balanceUrl = <?= json_encode(site_url('api/v1/inventory/stock-control/warehouse-stock')); ?>;
      var today = <?= json_encode(date('Y-m-d')); ?>;

      var state = {
        dropdowns: {
          items: [],
          warehouses: [],
          locations: []
        },
        balances: [],
        transfers: [],
        docStatus: 'Draft',
        lines: [newLine()]
      };

      function qs(selector) {
        return root.querySelector(selector);
      }

      function qsa(selector) {
        return Array.prototype.slice.call(root.querySelectorAll(selector));
      }

      function uid() {
        return 'ln_' + Math.random().toString(36).slice(2, 10);
      }

      function newLine() {
        return {
          uid: uid(),
          item_id: '',
          quantity: 1,
          from_location_id: '',
          to_location_id: '',
          available: 0,
          status: 'Select item'
        };
      }

      function esc(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function(ch) {
          return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
          } [ch];
        });
      }

      function n(value, digits) {
        var x = Number(value || 0);
        return x.toLocaleString(undefined, {
          maximumFractionDigits: digits == null ? 4 : digits
        });
      }

      function option(label, value, selected) {
        return '<option value="' + esc(value) + '"' + (selected ? ' selected' : '') + '>' + esc(label) + '</option>';
      }

      function selectedText(select) {
        return select && select.selectedOptions && select.selectedOptions[0] ? select.selectedOptions[0].textContent.trim() : '';
      }

      function withContext(url, extra) {
        var params = new URLSearchParams(window.location.search || '');
        params.set('page', 'stock-transfer');
        if (extra) {
          Object.keys(extra).forEach(function(key) {
            if (extra[key] !== undefined && extra[key] !== null && extra[key] !== '') params.set(key, extra[key]);
          });
        }
        return url + '?' + params.toString();
      }

      function requestJson(url, options) {
        return fetch(url, Object.assign({
            headers: {
              'X-Requested-With': 'XMLHttpRequest'
            }
          }, options || {}))
          .then(function(res) {
            return res.json().catch(function() {
              return {};
            }).then(function(json) {
              if (!res.ok || json.success === false) throw new Error(json.message || 'Request failed');
              return json;
            });
          });
      }

      function showToast(message, tone) {
        var toast = qs('[data-toast]');
        if (!toast) return;
        toast.className = 'st-toast show ' + (tone || 'ok');
        toast.textContent = message;
        window.clearTimeout(showToast.timer);
        showToast.timer = window.setTimeout(function() {
          toast.className = 'st-toast';
        }, 4200);
      }

      function setDocStatus(status) {
        state.docStatus = status;
        var badge = qs('[data-doc-status]');
        if (!badge) return;
        badge.textContent = status;
        badge.className = 'st-pill ' + (status === 'Posted' ? 'ok' : status === 'Submitted' ? 'warn' : '');
        var notice = qs('[data-approval-notice]');
        if (notice) notice.classList.toggle('show', status === 'Submitted');
      }

      function warehouseLabel(w) {
        return (w.warehouse_code ? w.warehouse_code + ' · ' : '') + (w.warehouse_name || 'Warehouse');
      }

      function itemLabel(i) {
        return (i.item_code || i.sku || ('#' + i.id)) + ' · ' + (i.item_name || 'Item');
      }

      function locationLabel(l) {
        return (l.location_code ? l.location_code + ' · ' : '') + (l.location_name || l.bin_name || 'Bin');
      }

      function locationsForWarehouse(warehouseId) {
        return state.dropdowns.locations.filter(function(l) {
          return String(l.warehouse_id || '') === String(warehouseId || '');
        });
      }

      function fillWarehouseSelects() {
        var html = '<option value="">Select warehouse</option>' + state.dropdowns.warehouses.map(function(w) {
          return option(warehouseLabel(w), w.id, false);
        }).join('');
        qs('[data-source-warehouse]').innerHTML = html;
        qs('[data-destination-warehouse]').innerHTML = html;
        if (state.dropdowns.warehouses[0]) qs('[data-source-warehouse]').value = state.dropdowns.warehouses[0].id;
        if (state.dropdowns.warehouses[1]) qs('[data-destination-warehouse]').value = state.dropdowns.warehouses[1].id;
        if (!qs('[data-destination-warehouse]').value && state.dropdowns.warehouses[0]) qs('[data-destination-warehouse]').value = state.dropdowns.warehouses[0].id;
        fillLocationSelects();
      }

      function fillLocationSelects() {
        var fromWarehouse = qs('[data-source-warehouse]').value;
        var toWarehouse = qs('[data-destination-warehouse]').value;
        var fromLocations = locationsForWarehouse(fromWarehouse);
        var toLocations = locationsForWarehouse(toWarehouse);
        qs('[data-source-bin]').innerHTML = '<option value="">auto</option>' + fromLocations.map(function(l) {
          return option(locationLabel(l), l.id, false);
        }).join('');
        qs('[data-destination-bin]').innerHTML = '<option value="">auto</option>' + toLocations.map(function(l) {
          return option(locationLabel(l), l.id, false);
        }).join('');
        /* Keep bin dropdowns on auto by default.
           If we force the first bin, transfer fails whenever the selected item has stock
           in another bin. Auto lets the backend pick the correct source balance. */
        qs('[data-source-bin]').value = '';
        qs('[data-destination-bin]').value = '';
        state.lines.forEach(function(line) {
          if (!fromLocations.some(function(l) {
              return String(l.id) === String(line.from_location_id);
            })) line.from_location_id = '';
          if (!toLocations.some(function(l) {
              return String(l.id) === String(line.to_location_id);
            })) line.to_location_id = '';
        });
        renderLines();
        updateRouteLabel();
      }

      function findBalance(line) {
        var fromWarehouse = qs('[data-source-warehouse]') ? qs('[data-source-warehouse]').value : '';
        var exact = state.balances.find(function(b) {
          return String(b.item_id || '') === String(line.item_id || '') && String(b.warehouse_id || '') === String(fromWarehouse || '') && String(b.location_id || '') === String(line.from_location_id || '');
        });
        if (exact) return exact;
        var total = 0;
        state.balances.forEach(function(b) {
          if (String(b.item_id || '') === String(line.item_id || '') && String(b.warehouse_id || '') === String(fromWarehouse || '')) total += Number(b.available_quantity || 0);
        });
        return {
          available_quantity: total,
          average_cost: 0
        };
      }

      function refreshLine(line) {
        if (!line.item_id) {
          line.available = 0;
          line.status = 'Select item';
          return;
        }
        var balance = findBalance(line);
        line.available = Number(balance.available_quantity || 0);
        var qty = Number(line.quantity || 0);
        if (qty <= 0) line.status = 'Invalid qty';
        else if (line.available >= qty) line.status = 'Ready';
        else line.status = 'Shortage';
      }

      function statusClass(status) {
        return status === 'Ready' ? 'ok' : status === 'Shortage' || status === 'Invalid qty' ? 'bad' : 'warn';
      }

      function renderLines() {
        var body = qs('[data-lines]');
        if (!body) return;
        var fromWarehouse = qs('[data-source-warehouse]') ? qs('[data-source-warehouse]').value : '';
        var toWarehouse = qs('[data-destination-warehouse]') ? qs('[data-destination-warehouse]').value : '';
        var fromLocations = locationsForWarehouse(fromWarehouse);
        var toLocations = locationsForWarehouse(toWarehouse);
        state.lines.forEach(refreshLine);
        body.innerHTML = state.lines.map(function(line) {
          var itemOptions = '<option value="">Select item</option>';

          if (Array.isArray(state.dropdowns.items) && state.dropdowns.items.length) {
            itemOptions += state.dropdowns.items.map(function(i) {
              var itemId = i.id || '';
              var label = (i.item_code || i.sku || ('#' + itemId)) + ' - ' + (i.item_name || 'Item');
              return option(label, itemId, String(itemId) === String(line.item_id));
            }).join('');
          } else {
            itemOptions += '<option value="" disabled>No active items found</option>';
          }
          var fromOptions = '<option value="">auto</option>' + fromLocations.map(function(l) {
            return option(locationLabel(l), l.id, String(l.id) === String(line.from_location_id));
          }).join('');
          var toOptions = '<option value="">auto</option>' + toLocations.map(function(l) {
            return option(locationLabel(l), l.id, String(l.id) === String(line.to_location_id));
          }).join('');
          return '<tr data-line="' + esc(line.uid) + '">' +
            '<td><select class="st-select" data-line-item>' + itemOptions + '</select></td>' +
            '<td class="st-number" data-line-available>' + n(line.available, 4) + '</td>' +
            '<td><input class="st-input st-number" data-line-qty type="number" min="0.0001" step="0.0001" value="' + esc(line.quantity) + '"></td>' +
            '<td><select class="st-select" data-line-from-bin>' + fromOptions + '</select></td>' +
            '<td><select class="st-select" data-line-to-bin>' + toOptions + '</select></td>' +
            '<td><span class="st-pill ' + statusClass(line.status) + '">' + esc(line.status) + '</span></td>' +
            '<td class="st-number"><button type="button" class="st-btn st-remove" data-remove-line title="Remove line"><i data-lucide="trash-2"></i></button></td>' +
            '</tr>';
        }).join('');
        updateTotals();
        if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
      }

      function updateTotals() {
        var total = state.lines.reduce(function(sum, line) {
          return sum + Number(line.quantity || 0);
        }, 0);
        var lineCount = qs('[data-line-count]');
        var totalQty = qs('[data-total-qty]');
        if (lineCount) lineCount.textContent = state.lines.length;
        if (totalQty) totalQty.textContent = n(total, 4);
      }

      function updateRouteLabel() {
        var label = qs('[data-route-label]');
        if (!label) return;
        var from = selectedText(qs('[data-source-warehouse]')) || 'Source';
        var to = selectedText(qs('[data-destination-warehouse]')) || 'Destination';
        label.textContent = from.split('·')[0].trim() + ' → ' + to.split('·')[0].trim();
      }

      function renderRecent() {
        var body = qs('[data-recent-rows]');
        var count = qs('[data-record-count]');
        var rows = state.transfers || [];
        if (count) count.textContent = rows.length + ' records';
        if (!body) return;
        if (!rows.length) {
          body.innerHTML = '<tr><td colspan="6" class="st-empty">No transfer vouchers found.</td></tr>';
          return;
        }
        body.innerHTML = rows.slice(0, 8).map(function(row) {
          var source = (row.from_warehouse_name || 'Source') + (row.from_location_name ? ' / ' + row.from_location_name : '');
          var dest = (row.to_warehouse_name || 'Destination') + (row.to_location_name ? ' / ' + row.to_location_name : '');
          return '<tr>' +
            '<td><div class="st-main">' + esc(row.voucher_no || '-') + '</div><div class="st-sub">' + esc(row.voucher_date || '') + '</div></td>' +
            '<td><div class="st-main">' + esc(row.item_name || '-') + '</div><div class="st-sub">' + esc(row.item_code || row.sku || '') + '</div></td>' +
            '<td>' + esc(source) + '</td>' +
            '<td>' + esc(dest) + '</td>' +
            '<td class="st-number">' + n(row.quantity || 0, 4) + '</td>' +
            '<td><span class="st-pill ok">Posted</span></td>' +
            '</tr>';
        }).join('');
      }

      function updateKpis(data) {
        var rows = state.transfers || [];
        var summary = data && data.summary ? data.summary : {};
        var totalRows = rows.length || Number(summary.movement_count || 0);
        qs('[data-kpi="open"]').textContent = totalRows;
        qs('[data-kpi="transit"]').textContent = 0;
        qs('[data-kpi="pending"]').textContent = state.docStatus === 'Submitted' ? 1 : 0;
        qs('[data-kpi="completed"]').textContent = totalRows;
      }

      function loadDropdowns() {
        return requestJson(withContext(dropdownUrl)).then(function(json) {
          var data = json.data || {};

          state.dropdowns.items = Array.isArray(data.items) ? data.items : [];
          state.dropdowns.warehouses = Array.isArray(data.warehouses) ? data.warehouses : [];
          state.dropdowns.locations = Array.isArray(data.locations) ? data.locations : [];

          console.log('TRANSFER DROPDOWNS LOADED:', {
            items: state.dropdowns.items.length,
            warehouses: state.dropdowns.warehouses.length,
            locations: state.dropdowns.locations.length
          });

          fillWarehouseSelects();
          renderLines();

          if (!state.dropdowns.items.length) {
            showToast('Items not found in dropdown API response.', 'bad');
          }

          return state.dropdowns;
        }).catch(function(err) {
          console.error('TRANSFER DROPDOWNS FAILED:', err);
          showToast(err.message || 'Unable to load transfer dropdowns.', 'bad');

          state.dropdowns.items = [];
          state.dropdowns.warehouses = [];
          state.dropdowns.locations = [];

          renderLines();
        });
      }

      function loadBalances() {
        return requestJson(withContext(balanceUrl)).then(function(json) {
          state.balances = (json.data && json.data.rows) ? json.data.rows : [];
          renderLines();
        });
      }

      function loadTransfers() {
        return requestJson(withContext(listUrl)).then(function(json) {
          state.transfers = (json.data && json.data.rows) ? json.data.rows : [];
          renderRecent();
          updateKpis(json.data || {});
        });
      }

      function findLine(uidValue) {
        return state.lines.find(function(line) {
          return line.uid === uidValue;
        });
      }

      root.addEventListener('change', function(event) {
        var target = event.target;
        if (target.matches('[data-source-warehouse], [data-destination-warehouse]')) {
          fillLocationSelects();
          return;
        }
        if (target.matches('[data-source-bin]')) {
          state.lines.forEach(function(line) {
            line.from_location_id = target.value;
          });
          renderLines();
          return;
        }
        if (target.matches('[data-destination-bin]')) {
          state.lines.forEach(function(line) {
            line.to_location_id = target.value;
          });
          renderLines();
          return;
        }
        var row = target.closest('[data-line]');
        if (!row) return;
        var line = findLine(row.getAttribute('data-line'));
        if (!line) return;
        if (target.matches('[data-line-item]')) {
          line.item_id = target.value;
          refreshLine(line);
          renderLines();
          return;
        }

        if (target.matches('[data-line-from-bin]')) {
          line.from_location_id = target.value;
          refreshLine(line);
          renderLines();
          return;
        }

        if (target.matches('[data-line-to-bin]')) {
          line.to_location_id = target.value;
          refreshLine(line);
          renderLines();
          return;
        }
        renderLines();
      });

      root.addEventListener('input', function(event) {
        var target = event.target;

        // Important: only quantity input should re-render on input.
        // Select dropdowns can also trigger input in some browsers,
        // and that was resetting the item selection.
        if (!target.matches('[data-line-qty]')) {
          return;
        }

        var row = target.closest('[data-line]');
        if (!row) return;

        var line = findLine(row.getAttribute('data-line'));
        if (!line) return;

        line.quantity = target.value;
        refreshLine(line);
        renderLines();
      });

      root.addEventListener('click', function(event) {
        var add = event.target.closest('[data-add-line]');
        if (add) {
          event.preventDefault();
          var line = newLine();
          line.from_location_id = qs('[data-source-bin]').value || '';
          line.to_location_id = qs('[data-destination-bin]').value || '';
          state.lines.push(line);
          renderLines();
          return;
        }
        var remove = event.target.closest('[data-remove-line]');
        if (remove) {
          event.preventDefault();
          var row = remove.closest('[data-line]');
          if (row && state.lines.length > 1) state.lines = state.lines.filter(function(line) {
            return line.uid !== row.getAttribute('data-line');
          });
          renderLines();
          return;
        }
        if (event.target.closest('[data-save-draft]')) {
          event.preventDefault();
          setDocStatus('Draft');
          showToast('Draft saved locally.', 'ok');
          updateKpis({});
          return;
        }
        if (event.target.closest('[data-submit-approval]')) {
          event.preventDefault();
          setDocStatus('Submitted');
          showToast('Submitted for approval.', 'warn');
          updateKpis({});
          return;
        }
        if (event.target.closest('[data-cancel-draft]')) {
          event.preventDefault();
          state.lines = [newLine()];
          setDocStatus('Draft');
          fillLocationSelects();
          showToast('Draft cleared.', 'warn');
        }
      });

      qs('[data-transfer-form]').addEventListener('submit', function(event) {
        event.preventDefault();
        var fromWarehouse = qs('[data-source-warehouse]').value;
        var toWarehouse = qs('[data-destination-warehouse]').value;
        if (!fromWarehouse || !toWarehouse) {
          showToast('Select source and destination warehouse.', 'bad');
          return;
        }
        if (fromWarehouse === toWarehouse && qs('[data-source-bin]').value === qs('[data-destination-bin]').value) {
          showToast('Source and destination cannot be the same.', 'bad');
          return;
        }
        state.lines.forEach(refreshLine);
        var valid = state.lines.filter(function(line) {
          return line.item_id && Number(line.quantity || 0) > 0;
        });
        if (!valid.length) {
          showToast('Add at least one valid item line.', 'bad');
          renderLines();
          return;
        }
        var shortage = valid.find(function(line) {
          return line.status !== 'Ready';
        });
        if (shortage) {
          showToast('Resolve shortage or invalid quantity before posting.', 'bad');
          renderLines();
          return;
        }
        var submit = qs('[data-post-transfer]');
        submit.disabled = true;
        submit.innerHTML = '<i data-lucide="loader-2"></i> Posting...';
        if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
        var chain = Promise.resolve();
        valid.forEach(function(line) {
          chain = chain.then(function() {
            var balance = findBalance(line);
            var payload = {
              item_id: line.item_id,
              from_warehouse_id: fromWarehouse,
              from_location_id: line.from_location_id || qs('[data-source-bin]').value || '',
              to_warehouse_id: toWarehouse,
              to_location_id: line.to_location_id || qs('[data-destination-bin]').value || '',
              quantity: line.quantity,
              unit_cost: balance.average_cost || 0,
              voucher_date: today,
              reference_type: 'manual_transfer',
              remarks: 'Stock transfer posted from Inventory module'
            };
            return requestJson(withContext(saveUrl), {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
              },
              body: JSON.stringify(payload)
            });
          });
        });
        chain.then(function() {
          setDocStatus('Posted');
          showToast('Transfer posted successfully.', 'ok');
          state.lines = [newLine()];
          return Promise.all([loadBalances(), loadTransfers()]);
        }).catch(function(err) {
          showToast(err.message || 'Unable to post transfer.', 'bad');
        }).then(function() {
          submit.disabled = false;
          submit.innerHTML = '<i data-lucide="check-circle-2"></i>Post Transfer';
          if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
          fillLocationSelects();
        });
      });

      loadDropdowns()
        .then(function() {
          return loadBalances().catch(function(err) {
            console.error('Transfer balance load failed:', err);
            state.balances = [];
            renderLines();
          });
        })
        .then(function() {
          return loadTransfers().catch(function(err) {
            console.error('Transfer list load failed:', err);
            state.transfers = [];
            renderRecent();
          });
        })
        .then(function() {
          setDocStatus('Draft');
          renderLines();

          if (window.lucide && window.lucide.createIcons) {
            window.lucide.createIcons();
          }
        })
        .catch(function(err) {
          console.error('Stock transfer initial load failed:', err);
          showToast(err.message || 'Unable to load stock transfer.', 'bad');
          renderLines();
        });

    })();
  </script>
</section>