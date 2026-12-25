<section class="inv-stock-post-page stock-post--stock-in" id="stockInPostPage" data-mode="stock-in">
<style>
  .inv-stock-post-page, .inv-stock-post-page * { box-sizing: border-box; }
  .inv-stock-post-page {
    width: 100%;
    max-width: 100%;
    overflow-x: hidden;
    display: flex;
    flex-direction: column;
    gap: 14px;
    color: var(--inv-text);
  }

  .sp-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
  }

  .sp-head-copy { min-width: 0; flex: 1 1 520px; }

  .sp-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    min-height: 26px;
    padding: 4px 9px;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-sm);
    background: var(--inv-surface);
    color: var(--inv-muted);
    font-size: 11px;
    font-weight: 650;
    letter-spacing: .025em;
    text-transform: uppercase;
    box-shadow: var(--inv-shadow-sm);
  }

  .sp-eyebrow i, .sp-eyebrow svg { width: 14px; height: 14px; }
  .sp-title { margin: 9px 0 4px; font-size: 22px; line-height: 1.14; font-weight: 650; letter-spacing: -.018em; color: var(--inv-text); }
  .sp-subtitle { margin: 0; max-width: 820px; color: var(--inv-muted); font-size: 13px; font-weight: 500; line-height: 1.5; }

  .sp-actions { display: flex; align-items: center; justify-content: flex-end; gap: 8px; flex-wrap: wrap; }

  .sp-btn {
    appearance: none;
    border: 1px solid var(--inv-border);
    background: var(--inv-surface);
    color: var(--inv-text);
    border-radius: var(--inv-radius-sm);
    min-height: 36px;
    padding: 8px 11px;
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

  .sp-btn:hover { transform: translateY(-1px); border-color: var(--inv-border-strong); }
  .sp-btn i, .sp-btn svg { width: 15px; height: 15px; }
  .sp-btn.primary { background: var(--inv-primary); border-color: var(--inv-primary); color: var(--inv-primary-contrast, #fff); }
  .sp-btn.danger { background: var(--inv-red); border-color: var(--inv-red); color: #fff; }
  .sp-btn.soft { background: var(--inv-bg); }
  .sp-btn:disabled { opacity: .55; cursor: not-allowed; transform: none; }

  .sp-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
  .sp-kpi {
    min-width: 0;
    display: grid;
    grid-template-columns: 40px minmax(0, 1fr);
    gap: 10px;
    align-items: center;
    padding: 13px;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-md);
    background: var(--inv-surface);
    box-shadow: var(--inv-shadow-sm);
  }

  .sp-icon {
    width: 40px;
    height: 40px;
    border-radius: var(--inv-radius-sm);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--inv-border);
    background: var(--inv-bg);
    color: var(--inv-muted);
  }

  .stock-post--stock-in .sp-icon.main { background: var(--inv-emerald-soft); color: var(--inv-emerald); border-color: var(--inv-emerald); }
  .stock-post--stock-out .sp-icon.main { background: var(--inv-red-soft); color: var(--inv-red); border-color: var(--inv-red); }
  .sp-icon.amber { background: var(--inv-amber-soft); color: var(--inv-amber); border-color: var(--inv-amber); }
  .sp-icon.violet { background: var(--inv-violet-soft); color: var(--inv-violet); border-color: var(--inv-violet); }
  .sp-icon.blue { background: var(--inv-blue-soft); color: var(--inv-blue); border-color: var(--inv-blue); }
  .sp-icon i, .sp-icon svg { width: 18px; height: 18px; }

  .sp-kpi-label {
    display: block;
    font-size: 11px;
    font-weight: 650;
    color: var(--inv-muted);
    letter-spacing: .03em;
    text-transform: uppercase;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  .sp-kpi-value {
    display: block;
    margin-top: 5px;
    font-size: 20px;
    line-height: 1;
    font-weight: 650;
    color: var(--inv-text);
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  .sp-grid-main { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 14px; align-items: start; }
  .sp-card {
    min-width: 0;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-md);
    background: var(--inv-surface);
    box-shadow: var(--inv-shadow-sm);
    overflow: hidden;
  }

  .sp-card-head {
    padding: 14px 16px;
    border-bottom: 1px solid var(--inv-border);
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
  }

  .sp-card-title { margin: 0; font-size: 15px; font-weight: 650; color: var(--inv-text); letter-spacing: -.01em; }
  .sp-card-subtitle { margin: 4px 0 0; font-size: 12px; font-weight: 500; color: var(--inv-muted); line-height: 1.45; }
  .sp-card-body { padding: 14px 16px; }

  .sp-form-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
  .sp-field { min-width: 0; }
  .sp-field.wide { grid-column: span 3; }
  .sp-label { display: block; margin: 0 0 6px; color: var(--inv-muted); font-size: 11px; font-weight: 650; letter-spacing: .035em; text-transform: uppercase; }
  .sp-input, .sp-select, .sp-textarea {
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

  .sp-textarea { min-height: 78px; resize: vertical; }
  .sp-input:focus, .sp-select:focus, .sp-textarea:focus { border-color: var(--inv-primary); box-shadow: 0 0 0 3px var(--inv-primary-soft); }
  .sp-input[readonly] { background: var(--inv-bg); color: var(--inv-muted); }

  .sp-validation { display: flex; flex-direction: column; gap: 9px; }
  .sp-check {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    min-height: 40px;
    padding: 10px;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-sm);
    background: var(--inv-bg);
    color: var(--inv-text);
    font-size: 12px;
    font-weight: 600;
    line-height: 1.35;
  }

  .sp-check i, .sp-check svg { width: 15px; height: 15px; margin-top: 1px; flex: 0 0 auto; color: var(--inv-amber); }
  .sp-check.ok i, .sp-check.ok svg { color: var(--inv-emerald); }
  .sp-check.bad i, .sp-check.bad svg { color: var(--inv-red); }
  .sp-check small { display: block; color: var(--inv-muted); margin-top: 3px; font-size: 11px; font-weight: 500; }

  .sp-line-card { overflow: visible; }
  .sp-table-wrap { width: 100%; overflow-x: auto; }
  .sp-line-table { width: 100%; min-width: 1030px; border-collapse: collapse; table-layout: fixed; }
  .sp-line-table th, .sp-line-table td { border-top: 1px solid var(--inv-border); padding: 10px 10px; vertical-align: top; text-align: left; }
  .sp-line-table th { background: var(--inv-bg); color: var(--inv-muted); font-size: 11px; font-weight: 650; text-transform: uppercase; letter-spacing: .03em; }
  .sp-line-table .sp-input, .sp-line-table .sp-select { min-height: 36px; font-size: 12px; }
  .sp-number { text-align: right; font-variant-numeric: tabular-nums; }

  .sp-line-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    flex-wrap: wrap;
    padding: 12px 14px;
    border-top: 1px solid var(--inv-border);
    background: var(--inv-bg);
  }

  .sp-total { color: var(--inv-muted); font-size: 12px; font-weight: 600; }
  .sp-total strong { color: var(--inv-text); font-weight: 650; }
  .sp-footer-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

  .sp-pill {
    min-height: 24px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 3px 8px;
    border-radius: 999px;
    border: 1px solid var(--inv-border);
    background: var(--inv-bg);
    color: var(--inv-muted);
    font-size: 11px;
    font-weight: 650;
    white-space: nowrap;
  }
  .sp-pill.ok { border-color: var(--inv-emerald); background: var(--inv-emerald-soft); color: var(--inv-emerald); }
  .sp-pill.bad { border-color: var(--inv-red); background: var(--inv-red-soft); color: var(--inv-red); }
  .sp-pill.warn { border-color: var(--inv-amber); background: var(--inv-amber-soft); color: var(--inv-amber); }

  .sp-toolbar {
    display: grid;
    grid-template-columns: minmax(220px, 1.4fr) minmax(150px, .8fr) minmax(150px, .8fr) auto;
    gap: 10px;
    padding: 14px;
    border-bottom: 1px solid var(--inv-border);
    background: var(--inv-surface);
  }

  .sp-list-table { width: 100%; min-width: 1050px; border-collapse: collapse; table-layout: fixed; }
  .sp-list-table th, .sp-list-table td { border-top: 1px solid var(--inv-border); padding: 10px 12px; vertical-align: middle; text-align: left; font-size: 12px; }
  .sp-list-table th { background: var(--inv-bg); color: var(--inv-muted); font-size: 11px; font-weight: 650; text-transform: uppercase; letter-spacing: .03em; }
  .sp-main { color: var(--inv-text); font-size: 13px; font-weight: 650; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .sp-sub { margin-top: 3px; color: var(--inv-muted); font-size: 11px; font-weight: 500; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .sp-empty { padding: 34px 14px; text-align: center; color: var(--inv-muted); font-size: 13px; font-weight: 500; }

  .sp-toast {
    display: none;
    margin-bottom: 12px;
    padding: 10px 12px;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-sm);
    background: var(--inv-bg);
    color: var(--inv-text);
    font-size: 12px;
    font-weight: 650;
    line-height: 1.35;
  }
  .sp-toast.show { display: block; }
  .sp-toast.ok { background: var(--inv-emerald-soft); color: var(--inv-emerald); border-color: var(--inv-emerald); }
  .sp-toast.bad { background: var(--inv-red-soft); color: var(--inv-red); border-color: var(--inv-red); }
  .sp-toast.warn { background: var(--inv-amber-soft); color: var(--inv-amber); border-color: var(--inv-amber); }

  @media (max-width: 1240px) {
    .sp-grid-main { grid-template-columns: 1fr; }
    .sp-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  }

  @media (max-width: 760px) {
    .sp-kpis, .sp-form-grid, .sp-toolbar { grid-template-columns: 1fr; }
    .sp-field.wide { grid-column: auto; }
    .sp-title { font-size: 20px; }
  }
</style>

  <div class="sp-head">
    <div class="sp-head-copy">
      <span class="sp-eyebrow"><i data-lucide="arrow-down-to-line"></i>Increase stock</span>
      <h1 class="sp-title">Stock In</h1>
      <p class="sp-subtitle">Increase inventory through a controlled inward voucher. Every post updates stock balance and ledger immediately.</p>
    </div>
    <div class="sp-actions">
      <button type="button" class="sp-btn" data-export><i data-lucide="download"></i>Export</button>
      <button type="button" class="sp-btn" data-refresh><i data-lucide="refresh-cw"></i>Refresh</button>
      <button type="button" class="sp-btn primary" data-focus-form><i data-lucide="plus"></i>New Stock In</button>
    </div>
  </div>

  <div class="sp-kpis">
    <div class="sp-kpi"><span class="sp-icon main"><i data-lucide="arrow-down-to-line"></i></span><span><span class="sp-kpi-label">Today Stock In</span><span class="sp-kpi-value" data-kpi="total_qty">0</span></span></div>
    <div class="sp-kpi"><span class="sp-icon amber"><i data-lucide="clock"></i></span><span><span class="sp-kpi-label">Movements</span><span class="sp-kpi-value" data-kpi="movement_count">0</span></span></div>
    <div class="sp-kpi"><span class="sp-icon violet"><i data-lucide="package-check"></i></span><span><span class="sp-kpi-label">Distinct Items</span><span class="sp-kpi-value" data-kpi="item_count">0</span></span></div>
    <div class="sp-kpi"><span class="sp-icon blue"><i data-lucide="indian-rupee"></i></span><span><span class="sp-kpi-label">Stock Value</span><span class="sp-kpi-value" data-kpi="total_value">0.00</span></span></div>
  </div>

  <div class="sp-grid-main">
    <form class="sp-card" data-post-form>
      <div class="sp-card-head">
        <div>
          <h2 class="sp-card-title">Voucher header</h2>
          <p class="sp-card-subtitle">SIN draft · posts directly to stock balance and ledger.</p>
        </div>
        <span class="sp-pill ok">Inward voucher</span>
      </div>
      <div class="sp-card-body">
        <div class="sp-toast" data-toast></div>
        <div class="sp-form-grid">
          <div class="sp-field">
            <label class="sp-label">Source Type</label>
            <select class="sp-select" name="reference_type" data-source-type>
              <option value="GRN">GRN</option><option value="Return">Return</option><option value="Production Receipt">Production Receipt</option><option value="Manual">Manual</option><option value="Opening Correction">Opening Correction</option>
            </select>
          </div>
          <div class="sp-field">
            <label class="sp-label">Reference</label>
            <input class="sp-input" name="reference_id_text" data-reference-text placeholder="GRN-9981 / PO / supplier note">
          </div>
          <div class="sp-field">
            <label class="sp-label">Voucher Date</label>
            <input class="sp-input" name="voucher_date" type="date" required>
          </div>
          <div class="sp-field wide">
            <label class="sp-label">Remarks</label>
            <textarea class="sp-textarea" name="remarks" placeholder="Notes for audit trail, QC, request, supplier, department or store keeper"></textarea>
          </div>
        </div>
      </div>
    </form>

    <div class="sp-card">
      <div class="sp-card-head">
        <div>
          <h2 class="sp-card-title">Validation panel</h2>
          <p class="sp-card-subtitle">Quick checks before posting the voucher.</p>
        </div>
      </div>
      <div class="sp-card-body">
        <div class="sp-validation">
          <div class="sp-check" data-check="item"><i data-lucide="alert-triangle"></i><span>Item selected<small>Choose a valid active item.</small></span></div>
          <div class="sp-check" data-check="warehouse"><i data-lucide="alert-triangle"></i><span>Warehouse selected<small>Posting needs a warehouse.</small></span></div>
          <div class="sp-check" data-check="qty"><i data-lucide="alert-triangle"></i><span>Quantity is valid<small>Quantity must be greater than zero.</small></span></div>
          <div class="sp-check" data-check="availability"><i data-lucide="shield-check"></i><span>Stock increase allowed<small data-availability-note>Stock in increases on-hand and available quantity.</small></span></div>
        </div>
      </div>
    </div>
  </div>

  <div class="sp-card sp-line-card">
    <div class="sp-card-head">
      <div>
        <h2 class="sp-card-title">Item line</h2>
        <p class="sp-card-subtitle">Current engine posts one controlled item line per voucher. Batch multi-line vouchers can be added after transfer/adjustment.</p>
      </div>
      <button type="button" class="sp-btn soft" data-clear-line><i data-lucide="eraser"></i>Clear line</button>
    </div>
    <div class="sp-table-wrap">
      <table class="sp-line-table">
        <colgroup>
          <col style="width:24%"><col style="width:16%"><col style="width:16%"><col style="width:11%"><col style="width:11%"><col style="width:12%"><col style="width:10%">
        </colgroup>
        <thead>
          <tr><th>Item</th><th>Warehouse</th><th>Location / Bin</th><th>Qty</th><th>Unit Cost</th><th>Total</th><th>Status</th></tr>
        </thead>
        <tbody>
          <tr>
            <td><select class="sp-select" name="item_id" data-item-select required><option value="">Select item</option></select></td>
            <td><select class="sp-select" name="warehouse_id" data-warehouse-select required><option value="">Select warehouse</option></select></td>
            <td><select class="sp-select" name="location_id" data-location-select><option value="">Default location</option></select></td>
            <td><input class="sp-input sp-number" name="quantity" type="number" min="0.0001" step="0.0001" required placeholder="0.0000"></td>
            <td><input class="sp-input sp-number" name="unit_cost" type="number" min="0" step="0.0001" placeholder="Auto"></td>
            <td><input class="sp-input sp-number" data-line-total readonly value="0.00"></td>
            <td><span class="sp-pill warn" data-line-status>Draft</span></td>
          </tr>
        </tbody>
      </table>
    </div>
    <div class="sp-line-footer">
      <div class="sp-total">Total qty <strong data-total-qty>0</strong> · Total value <strong data-total-value>0.00</strong></div>
      <div class="sp-footer-actions">
        <button type="button" class="sp-btn" data-validate><i data-lucide="shield-check"></i>Validate</button>
        <button type="button" class="sp-btn" data-save-draft><i data-lucide="save"></i>Save Draft</button>
        <button type="submit" form="" class="sp-btn primary" data-submit><i data-lucide="check-circle-2"></i>Post Voucher</button>
      </div>
    </div>
  </div>

  <div class="sp-card">
    <div class="sp-card-head">
      <div>
        <h2 class="sp-card-title">Recent Stock In vouchers</h2>
        <p class="sp-card-subtitle">Posted vouchers update balance and appear in Stock Ledger.</p>
      </div>
      <span class="sp-pill" data-record-count>0 records</span>
    </div>
    <div class="sp-toolbar">
      <input class="sp-input" data-search placeholder="Search voucher, item, warehouse or reference">
      <select class="sp-select" data-filter-warehouse><option value="">All warehouses</option></select>
      <select class="sp-select" data-filter-item><option value="">All items</option></select>
      <button type="button" class="sp-btn" data-clear-filters><i data-lucide="rotate-ccw"></i>Clear</button>
    </div>
    <div class="sp-table-wrap">
      <table class="sp-list-table">
        <colgroup><col style="width:14%"><col style="width:24%"><col style="width:14%"><col style="width:14%"><col style="width:10%"><col style="width:11%"><col style="width:13%"></colgroup>
        <thead><tr><th>Voucher</th><th>Item</th><th>Warehouse</th><th>Location</th><th>Qty</th><th>Value</th><th>Status</th></tr></thead>
        <tbody data-rows><tr><td colspan="7" class="sp-empty">Loading vouchers...</td></tr></tbody>
      </table>
    </div>
  </div>

<script>
(function () {
  var root = document.getElementById('stockInPostPage');
  if (!root || root.dataset.ready === '1') return;
  root.dataset.ready = '1';

  var mode = root.dataset.mode || 'stock-in';
  var listUrl = <?= json_encode(site_url('api/v1/inventory/stock-control/stock-in')); ?>;
  var saveUrl = <?= json_encode(site_url('api/v1/inventory/stock-control/stock-in/save')); ?>;
  var dropdownUrl = <?= json_encode(site_url('api/v1/inventory/stock-control/dropdowns')); ?>;
  var balanceUrl = <?= json_encode(site_url('api/v1/inventory/stock-control/warehouse-stock')); ?>;

  var state = {
    rows: [],
    dropdowns: { items: [], warehouses: [], locations: [] },
    filters: { search: '', warehouse_id: '', item_id: '' },
    availability: null
  };

  function qs(selector) { return root.querySelector(selector); }
  function qsa(selector) { return Array.prototype.slice.call(root.querySelectorAll(selector)); }

  function withContext(url, extra) {
    var params = new URLSearchParams(window.location.search || '');
    params.set('page', mode);
    if (extra) {
      Object.keys(extra).forEach(function (key) {
        if (extra[key] !== undefined && extra[key] !== null && extra[key] !== '') params.set(key, extra[key]);
      });
    }
    return url + '?' + params.toString();
  }

  function esc(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[ch];
    });
  }

  function num(value, max) {
    var n = Number(value || 0);
    return n.toLocaleString(undefined, { maximumFractionDigits: max == null ? 4 : max });
  }

  function money(value) {
    var n = Number(value || 0);
    return n.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function option(label, value) {
    return '<option value="' + esc(value) + '">' + esc(label) + '</option>';
  }

  function showToast(message, tone) {
    var toast = qs('[data-toast]');
    if (!toast) return;
    toast.className = 'sp-toast show ' + (tone || 'ok');
    toast.textContent = message;
    window.clearTimeout(showToast.timer);
    showToast.timer = window.setTimeout(function () { toast.className = 'sp-toast'; }, 4500);
  }

  function requestJson(url, options) {
    return fetch(url, Object.assign({ headers: { 'X-Requested-With': 'XMLHttpRequest' } }, options || {}))
      .then(function (res) { return res.json().catch(function () { return {}; }).then(function (json) { if (!res.ok || json.success === false) throw new Error(json.message || 'Request failed'); return json; }); });
  }

  function payloadData() {
    var source = qs('[data-source-type]');
    var refText = qs('[data-reference-text]');
    return {
      item_id: qs('[data-item-select]').value,
      warehouse_id: qs('[data-warehouse-select]').value,
      location_id: qs('[data-location-select]').value,
      quantity: qs('[name="quantity"]').value,
      unit_cost: qs('[name="unit_cost"]').value,
      voucher_date: qs('[name="voucher_date"]').value,
      reference_type: source ? source.value : '',
      remarks: qs('[name="remarks"]').value + (refText && refText.value ? '\nReference: ' + refText.value : '')
    };
  }

  function renderDropdowns() {
    var itemOptions = '<option value="">Select item</option>';
    var filterItemOptions = '<option value="">All items</option>';
    state.dropdowns.items.forEach(function (item) {
      var label = (item.item_code || item.sku ? (item.item_code || item.sku) + ' · ' : '') + item.item_name;
      itemOptions += option(label, item.id);
      filterItemOptions += option(label, item.id);
    });

    var warehouseOptions = '<option value="">Select warehouse</option>';
    var filterWarehouseOptions = '<option value="">All warehouses</option>';
    state.dropdowns.warehouses.forEach(function (warehouse) {
      var label = (warehouse.warehouse_code ? warehouse.warehouse_code + ' · ' : '') + warehouse.warehouse_name;
      warehouseOptions += option(label, warehouse.id);
      filterWarehouseOptions += option(label, warehouse.id);
    });

    qs('[data-item-select]').innerHTML = itemOptions;
    qs('[data-filter-item]').innerHTML = filterItemOptions;
    qs('[data-warehouse-select]').innerHTML = warehouseOptions;
    qs('[data-filter-warehouse]').innerHTML = filterWarehouseOptions;
    renderLocationOptions('');
  }

  function renderLocationOptions(warehouseId) {
    var html = '<option value="">Default location</option>';
    state.dropdowns.locations.forEach(function (location) {
      if (warehouseId && String(location.warehouse_id) !== String(warehouseId)) return;
      var label = (location.location_code ? location.location_code + ' · ' : '') + location.location_name;
      html += option(label, location.id);
    });
    qs('[data-location-select]').innerHTML = html;
  }

  function selectedItem() {
    var id = qs('[data-item-select]').value;
    return state.dropdowns.items.find(function (item) { return String(item.id) === String(id); }) || null;
  }

  function updatePreview() {
    var qty = Number(qs('[name="quantity"]').value || 0);
    var item = selectedItem();
    var costInput = qs('[name="unit_cost"]');
    var cost = Number(costInput.value || 0);
    if (cost <= 0 && item && Number(item.standard_cost || 0) > 0) {
      cost = Number(item.standard_cost || 0);
    }
    var total = qty * cost;
    qs('[data-line-total]').value = money(total);
    qs('[data-total-qty]').textContent = num(qty);
    qs('[data-total-value]').textContent = money(total);

    var status = qs('[data-line-status]');
    if (!item) {
      status.className = 'sp-pill warn';
      status.textContent = 'Select item';
    } else if (qty <= 0) {
      status.className = 'sp-pill warn';
      status.textContent = 'Qty needed';
    } else if (mode === 'stock-out' && state.availability && Number(state.availability.available || 0) < qty) {
      status.className = 'sp-pill bad';
      status.textContent = 'Shortage';
    } else {
      status.className = 'sp-pill ok';
      status.textContent = 'Ready';
    }

    updateChecks();
  }

  function setCheck(name, ok, note, bad) {
    var el = qs('[data-check="' + name + '"]');
    if (!el) return;
    el.classList.toggle('ok', !!ok);
    el.classList.toggle('bad', !!bad);
    var icon = el.querySelector('i');
    if (icon) icon.setAttribute('data-lucide', ok ? 'check-circle-2' : (bad ? 'x-circle' : 'alert-triangle'));
    if (note) {
      var small = el.querySelector('small');
      if (small) small.textContent = note;
    }
  }

  function updateChecks() {
    var data = payloadData();
    var qty = Number(data.quantity || 0);
    setCheck('item', !!data.item_id, data.item_id ? 'Active item selected.' : 'Choose a valid active item.');
    setCheck('warehouse', !!data.warehouse_id, data.warehouse_id ? 'Warehouse selected for posting.' : 'Posting needs a warehouse.');
    setCheck('qty', qty > 0, qty > 0 ? 'Quantity is greater than zero.' : 'Quantity must be greater than zero.');

    if (mode === 'stock-out') {
      if (!state.availability) {
        setCheck('availability', false, 'Use Check Availability before posting. Backend also blocks shortages.', false);
      } else {
        var available = Number(state.availability.available || 0);
        setCheck('availability', available >= qty, 'Available: ' + num(available) + ' · Requested: ' + num(qty), available < qty);
      }
    } else {
      setCheck('availability', true, 'Stock in increases on-hand and available quantity.');
    }

    if (window.lucide) window.lucide.createIcons();
  }

  function renderRows() {
    var tbody = qs('[data-rows]');
    if (!state.rows.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="sp-empty">No Stock In vouchers found.</td></tr>';
      qs('[data-record-count]').textContent = '0 records';
      return;
    }

    qs('[data-record-count]').textContent = state.rows.length + ' records';
    tbody.innerHTML = state.rows.map(function (row) {
      var itemCode = row.item_code || row.sku || 'Item';
      var warehouse = (row.warehouse_code ? row.warehouse_code + ' · ' : '') + (row.warehouse_name || 'Warehouse');
      var location = row.location_name || row.location_code || 'Default';
      var statusClass = row.voucher_status === 'posted' ? 'ok' : 'warn';
      return '<tr>' +
        '<td><div class="sp-main">' + esc(row.voucher_no || '-') + '</div><div class="sp-sub">' + esc(row.voucher_date || '') + '</div></td>' +
        '<td><div class="sp-main">' + esc(row.item_name || '-') + '</div><div class="sp-sub">' + esc(itemCode) + '</div></td>' +
        '<td><div class="sp-main">' + esc(warehouse) + '</div><div class="sp-sub">' + esc(row.warehouse_type || '') + '</div></td>' +
        '<td><div class="sp-main">' + esc(location) + '</div><div class="sp-sub">' + esc(row.location_code || '') + '</div></td>' +
        '<td class="sp-number">' + esc(num(row.quantity)) + '</td>' +
        '<td class="sp-number">' + esc(money(row.total_value)) + '</td>' +
        '<td><span class="sp-pill ' + statusClass + '">' + esc(row.voucher_status || 'posted') + '</span></td>' +
      '</tr>';
    }).join('');
  }

  function updateSummary(summary) {
    summary = summary || {};
    qsa('[data-kpi]').forEach(function (el) {
      var key = el.getAttribute('data-kpi');
      var value = summary[key] == null ? 0 : summary[key];
      el.textContent = key === 'total_value' ? money(value) : num(value);
    });
  }

  function loadDropdowns() {
    return requestJson(withContext(dropdownUrl)).then(function (json) {
      state.dropdowns = json.data || state.dropdowns;
      renderDropdowns();
    });
  }

  function loadRows() {
    var extra = {
      search: state.filters.search,
      warehouse_id: state.filters.warehouse_id,
      item_id: state.filters.item_id
    };
    return requestJson(withContext(listUrl, extra)).then(function (json) {
      var data = json.data || {};
      state.rows = data.rows || [];
      if (data.dropdowns) state.dropdowns = data.dropdowns;
      updateSummary(data.summary || {});
      renderRows();
    }).catch(function (err) {
      qs('[data-rows]').innerHTML = '<tr><td colspan="7" class="sp-empty">' + esc(err.message || 'Unable to load vouchers') + '</td></tr>';
    });
  }

  function loadAll() {
    return loadDropdowns().then(loadRows).then(function () { updatePreview(); if (window.lucide) window.lucide.createIcons(); });
  }

  function postVoucher() {
    var data = payloadData();
    if (!data.item_id || !data.warehouse_id || Number(data.quantity || 0) <= 0) {
      updatePreview();
      showToast('Please select item, warehouse and valid quantity.', 'bad');
      return;
    }

    var submit = qs('[data-submit]');
    submit.disabled = true;
    requestJson(saveUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify(data)
    }).then(function (json) {
      showToast(json.message || 'Stock in posted successfully.', 'ok');
      clearLine(false);
      return loadRows();
    }).catch(function (err) {
      showToast(err.message || 'Unable to post voucher.', 'bad');
    }).finally(function () {
      submit.disabled = false;
    });
  }

  function clearLine(clearHeader) {
    qs('[data-item-select]').value = '';
    qs('[data-warehouse-select]').value = '';
    renderLocationOptions('');
    qs('[name="quantity"]').value = '';
    qs('[name="unit_cost"]').value = '';
    state.availability = null;
    if (clearHeader) {
      qs('[data-reference-text]').value = '';
      qs('[name="remarks"]').value = '';
    }
    updatePreview();
  }

  function checkAvailability() {
    if (mode !== 'stock-out') return;
    var data = payloadData();
    if (!data.item_id || !data.warehouse_id) {
      showToast('Select item and warehouse before checking availability.', 'warn');
      return;
    }
    var extra = { item_id: data.item_id, warehouse_id: data.warehouse_id };
    requestJson(withContext(balanceUrl, extra)).then(function (json) {
      var rows = (json.data && json.data.rows) ? json.data.rows : [];
      if (data.location_id) {
        rows = rows.filter(function (row) { return String(row.location_id || '') === String(data.location_id); });
      }
      var available = rows.reduce(function (sum, row) { return sum + Number(row.available_quantity || row.available_qty || row.available || 0); }, 0);
      state.availability = { available: available };
      showToast('Availability checked. Available quantity: ' + num(available), available > 0 ? 'ok' : 'bad');
      updatePreview();
    }).catch(function (err) {
      showToast(err.message || 'Unable to check availability.', 'bad');
    });
  }

  function exportCsv() {
    var rows = state.rows || [];
    if (!rows.length) { showToast('No vouchers to export.', 'warn'); return; }
    var header = ['voucher_no','voucher_date','item_code','item_name','warehouse','location','quantity','total_value','status'];
    var csv = [header.join(',')].concat(rows.map(function (row) {
      var values = [
        row.voucher_no || '', row.voucher_date || '', row.item_code || row.sku || '', row.item_name || '',
        row.warehouse_name || '', row.location_name || '', row.quantity || 0, row.total_value || 0, row.voucher_status || ''
      ];
      return values.map(function (value) { return '"' + String(value).replace(/"/g, '""') + '"'; }).join(',');
    })).join('\n');
    var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url;
    a.download = mode + '-vouchers.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
  }

  qs('[data-post-form]').addEventListener('submit', function (event) { event.preventDefault(); postVoucher(); });
  qs('[data-submit]').addEventListener('click', function (event) { event.preventDefault(); postVoucher(); });
  qs('[data-save-draft]').addEventListener('click', function () { showToast('Draft is UI-only for now. Posting creates approved voucher directly.', 'warn'); });
  qs('[data-refresh]').addEventListener('click', loadAll);
  qs('[data-export]').addEventListener('click', exportCsv);
  qs('[data-focus-form]').addEventListener('click', function () { qs('[data-item-select]').focus(); });
  qs('[data-clear-line]').addEventListener('click', function () { clearLine(true); });

  var checkBtn = qs('[data-check-availability]');
  if (checkBtn) checkBtn.addEventListener('click', checkAvailability);

  var validateBtn = qs('[data-validate]');
  if (validateBtn) validateBtn.addEventListener('click', function () { updatePreview(); showToast('Validation completed. Ready status is shown on the item line.', 'ok'); });

  qs('[data-warehouse-select]').addEventListener('change', function () {
    state.availability = null;
    renderLocationOptions(this.value);
    updatePreview();
  });
  qs('[data-location-select]').addEventListener('change', function () { state.availability = null; updatePreview(); });
  qs('[data-item-select]').addEventListener('change', function () {
    state.availability = null;
    var item = selectedItem();
    if (item && !qs('[name="unit_cost"]').value && Number(item.standard_cost || 0) > 0) {
      qs('[name="unit_cost"]').value = Number(item.standard_cost || 0).toFixed(2);
    }
    updatePreview();
  });
  qs('[name="quantity"]').addEventListener('input', updatePreview);
  qs('[name="unit_cost"]').addEventListener('input', updatePreview);

  qs('[data-search]').addEventListener('input', function () { state.filters.search = this.value; window.clearTimeout(loadRows.timer); loadRows.timer = window.setTimeout(loadRows, 250); });
  qs('[data-filter-warehouse]').addEventListener('change', function () { state.filters.warehouse_id = this.value; loadRows(); });
  qs('[data-filter-item]').addEventListener('change', function () { state.filters.item_id = this.value; loadRows(); });
  qs('[data-clear-filters]').addEventListener('click', function () {
    state.filters = { search: '', warehouse_id: '', item_id: '' };
    qs('[data-search]').value = '';
    qs('[data-filter-warehouse]').value = '';
    qs('[data-filter-item]').value = '';
    loadRows();
  });

  var today = new Date().toISOString().slice(0, 10);
  qs('[name="voucher_date"]').value = today;
  loadAll();
})();
</script>
</section>
