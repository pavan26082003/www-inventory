/**
 * Asset Management Procurement V2
 * Physical purchase/PRN and initial Digital acquisition workspace.
 */
(function () {
  'use strict';

  const state = {
    api: null,
    meta: null,
    items: [],
    current: null,
    selectedId: 0,
    filters: { asset_type: 'physical', flow: 'purchase', status: '', search: '' },
    flow: 'purchase',
    tab: 'overview',
    initializedRoot: null,
  };

  const esc = (v) => String(v ?? '').replace(/[&<>'"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[c]));
  const money = (v, c = 'INR') => `${esc(c)} ${Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  const date = (v) => v ? new Date(`${String(v).slice(0, 10)}T00:00:00`).toLocaleDateString() : '—';
  const dateTime = (v) => v ? new Date(String(v).replace(' ', 'T')).toLocaleString() : '—';
  const val = (v) => (v === null || v === undefined || v === '') ? '—' : String(v);
  const title = (v) => String(v || '').replace(/[_.-]+/g, ' ').replace(/\b\w/g, (m) => m.toUpperCase());
  const hasFinance = (row) => {
    if (row && typeof row.has_finance !== 'undefined') return !!row.has_finance;
    if (state.meta && typeof state.meta.has_finance !== 'undefined') return !!state.meta.has_finance;
    return !(window.AMS && window.AMS.hasFinance === false);
  };
  const amsFallbackOk = (row) => {
    if (row && typeof row.ams_fallback_ok !== 'undefined') return !!row.ams_fallback_ok;
    if (row && row.actions && typeof row.actions.can_approve_finance_fallback !== 'undefined') {
      return !!row.actions.can_approve_finance_fallback || !!row.actions.can_complete_refund_fallback;
    }
    if (state.meta && typeof state.meta.ams_fallback_ok !== 'undefined') return !!state.meta.ams_fallback_ok;
    return !hasFinance(row) && !(row && row.finance_unknown) && !(state.meta && state.meta.finance_unknown);
  };
  const financeUnknown = (row) => {
    if (row && typeof row.finance_unknown !== 'undefined') return !!row.finance_unknown;
    if (row && row.actions && row.actions.finance_capability_error) return true;
    if (state.meta && typeof state.meta.finance_unknown !== 'undefined') return !!state.meta.finance_unknown;
    return false;
  };
  const copy = (financeText, localText, row) => (hasFinance(row) ? financeText : localText);

  function tone(status) {
    const s = String(status || '').toLowerCase();
    if (/(approved|accepted|paid|completed|active|resolved|received)/.test(s)) return 'success';
    if (/(rejected|cancelled|failed|closed)/.test(s)) return 'danger';
    if (/(pending|review|open|waiting|partial|draft)/.test(s)) return 'warning';
    return 'info';
  }

  function chip(text, cls = '') {
    return `<span class="ams-prc-status ${cls || tone(text)}">${esc(title(text))}</span>`;
  }

  function typeBadge(type) {
    const physical = type === 'physical';
    return `<span class="ams-prc-type-badge ${physical ? 'physical' : 'digital'}"><span data-icon="${physical ? 'package' : 'cloud'}"></span>${physical ? 'Physical' : 'Digital'}</span>`;
  }

  async function init(api) {
    const root = document.getElementById('ams-prc-app');
    if (!root) return;
    if (state.initializedRoot === root) return;
    state.api = api;
    state.initializedRoot = root;
    bind(root);
    try {
      const [meta] = await Promise.all([api.get('admin/procurement/meta')]);
      state.meta = meta;
      syncFlowUi();
      await loadList();
    } catch (e) {
      api.toast(e.message || 'Unable to load procurement.', true);
      const picker = document.getElementById('ams-prc-case-picker');
      if (picker) picker.innerHTML = `<option value="">${esc(e.message || 'Unable to load procurement.')}</option>`;
    }
    api.icons();
  }

  function bind(root) {
    const newBtn = document.getElementById('ams-prc-new');
    if (newBtn) newBtn.onclick = () => action('new');
    document.getElementById('ams-prc-refresh').onclick = () => loadList(true);
    document.getElementById('ams-prc-status-filter').onchange = (e) => { state.filters.status = e.target.value; loadList(); };
    document.getElementById('ams-prc-case-picker').onchange = (e) => {
      const id = Number(e.target.value || 0);
      if (id) selectCase(id);
    };
    let timer;
    document.getElementById('ams-prc-search').oninput = (e) => {
      clearTimeout(timer); state.filters.search = e.target.value.trim(); timer = setTimeout(() => loadList(), 280);
    };
    root.querySelectorAll('[data-prc-type]').forEach((btn) => {
      btn.onclick = () => {
        root.querySelectorAll('[data-prc-type]').forEach((b) => b.classList.toggle('active', b === btn));
        state.filters.asset_type = btn.dataset.prcType || '';
        setFlow('purchase');
      };
    });
    root.querySelectorAll('[data-prc-flow]').forEach((btn) => {
      btn.onclick = () => setFlow(btn.dataset.prcFlow || 'purchase');
    });
    root.addEventListener('click', (e) => {
      const caseBtn = e.target.closest('[data-prc-case]');
      if (caseBtn) { selectCase(Number(caseBtn.dataset.prcCase || 0)); return; }
      const tab = e.target.closest('[data-prc-tab]');
      if (tab) { switchTab(tab.dataset.prcTab); return; }
      const btn = e.target.closest('[data-prc-action]');
      if (btn) { e.preventDefault(); action(btn.dataset.prcAction, btn.dataset); }
    });
    const dialog = document.getElementById('ams-prc-dialog');
    dialog.querySelectorAll('[data-prc-dialog-close]').forEach((b) => b.onclick = () => dialog.close());
    syncFlowUi();
  }

  function setFlow(flow) {
    const digital = state.filters.asset_type === 'digital';
    state.flow = !digital && flow === 'return' ? 'return' : 'purchase';
    state.filters.flow = state.flow;
    state.filters.status = '';
    state.selectedId = 0;
    state.current = null;
    const status = document.getElementById('ams-prc-status-filter');
    if (status) status.value = '';
    syncFlowUi();
    loadList();
  }

  function syncFlowUi() {
    const digital = state.filters.asset_type === 'digital';
    const isReturn = state.flow === 'return';
    document.querySelectorAll('[data-prc-flow]').forEach((btn) => btn.classList.toggle('active', btn.dataset.prcFlow === state.flow));
    const secondary = document.getElementById('ams-prc-secondary-flow');
    if (secondary) secondary.hidden = digital;
    const setText = (id, text) => { const el = document.getElementById(id); if (el) el.textContent = text; };
    setText('ams-prc-secondary-flow-label', 'Purchase Return (PRN)');
    setText('ams-prc-new-label', isReturn ? 'Create physical PRN' : `New ${digital ? 'digital' : 'physical'} procurement`);
    setText('ams-prc-empty-action-label', isReturn ? 'Create PRN for selected order' : `New ${digital ? 'digital' : 'physical'} procurement`);
    setText('ams-prc-list-title', isReturn ? 'Return-eligible orders' : 'Procurements');
    setText('ams-prc-empty-title', isReturn ? 'Select a physical purchase' : 'Select a procurement case');
    setText('ams-prc-empty-copy', isReturn
      ? 'Choose a physical purchase with an original GRN to create or manage its Purchase Return Notes.'
      : `Open an existing case or create a ${digital ? 'digital subscription or license' : 'physical asset'} procurement.`);
    setText('ams-prc-flow-context-title', isReturn ? 'Physical Purchase Return workflow' : (digital ? 'Digital Asset acquisition workflow' : 'Physical procurement workflow'));
    const fin = hasFinance();
    setText('ams-prc-flow-context-copy', isReturn
      ? (fin
        ? 'Create PRN from GRN → vendor accept → record return → receive replacement, or send refund to Finance.'
        : 'Create PRN from GRN → vendor accept → record return → receive replacement, or record refund completed.')
      : (digital
        ? (fin
          ? 'Plan details → Finance approval → subscription/payment → receipt → activation and registration. No vendor, RFQ, quotation, PO, GRN or PRN.'
          : '1. Create procurement  2. Confirm  3. Attach bill and store.')
        : (fin
          ? 'Requirement → vendors and RFQ → quotation comparison → Finance approval → PO → delivery and GRN.'
          : '1. Create procurement  2. Confirm  3. Attach bill and store.')));
    const search = document.getElementById('ams-prc-search');
    if (search) search.placeholder = isReturn ? 'Search PO, product, category or procurement no.…' : 'Search procurement no., product, category…';
    const filter = document.getElementById('ams-prc-status-filter');
    if (filter) {
      filter.innerHTML = isReturn
        ? '<option value="">All PRN states</option><option value="eligible">Eligible, no PRN</option><option value="open">Open PRNs</option><option value="replacement_pending">Replacement pending</option><option value="overdue">Replacement overdue</option><option value="resolved">Resolved PRNs</option>'
        : (digital
            ? (hasFinance()
              ? '<option value="">All statuses</option><option value="draft">Draft</option><option value="finance_review">Finance review</option><option value="finance_rejected">Finance rejected</option><option value="activation_pending">Approved · payment pending</option><option value="digital_active">Active</option><option value="completed">Completed</option><option value="cancelled">Cancelled</option>'
              : '<option value="">All statuses</option><option value="draft">Draft</option><option value="activation_pending">Confirmed · attach bill</option><option value="digital_active">Active</option><option value="completed">Completed</option><option value="cancelled">Cancelled</option>')
            : (hasFinance()
              ? '<option value="">All statuses</option><option value="draft">Draft</option><option value="rfq_open">RFQ open</option><option value="quotation_review">Quotation review</option><option value="finance_review">Finance review</option><option value="finance_rejected">Finance rejected</option><option value="po_sent">PO sent</option><option value="po_accepted">Vendor accepted</option><option value="delivery_pending">Awaiting delivery</option><option value="partially_received">Partially received</option><option value="completed">Completed</option><option value="cancelled">Cancelled</option>'
              : '<option value="">All statuses</option><option value="draft">Draft</option><option value="rfq_open">RFQ open</option><option value="quotation_review">Quotation review</option><option value="finance_approved">Confirmed</option><option value="po_sent">PO sent</option><option value="po_accepted">Vendor accepted</option><option value="delivery_pending">Awaiting delivery</option><option value="partially_received">Partially received</option><option value="completed">Completed</option><option value="cancelled">Cancelled</option>'));
      filter.value = state.filters.status;
    }
  }

  async function loadList(keepSelection = false) {
    const q = new URLSearchParams();
    Object.entries(state.filters).forEach(([k, v]) => { if (v) q.set(k, v); });
    const data = await state.api.get(`admin/procurement${q.toString() ? `?${q}` : ''}`);
    state.items = data.items || [];
    renderSummary(data.summary || {});
    renderList();
    if (keepSelection && state.selectedId) {
      await selectCase(state.selectedId, false);
    } else if (state.selectedId && state.items.some((x) => Number(x.id) === Number(state.selectedId))) {
      await selectCase(state.selectedId, false);
    } else if (state.items.length) {
      await selectCase(Number(state.items[0].id), false);
    } else {
      clearDetail();
    }
  }

  function renderSummary(s) {
    const set = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = Number(v || 0); };
    const label = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
    if (state.flow === 'return') {
      set('ams-prc-kpi-total', s.prn_total); set('ams-prc-kpi-sourcing', s.open_prns); set('ams-prc-kpi-finance', s.replacement_pending); set('ams-prc-kpi-orders', s.overdue); set('ams-prc-kpi-receiving', s.resolved);
      label('ams-prc-kpi-total-label','Total PRNs'); label('ams-prc-kpi-total-copy','Across listed physical orders');
      label('ams-prc-kpi-sourcing-label','Open PRNs'); label('ams-prc-kpi-sourcing-copy','Awaiting vendor or dispatch');
      label('ams-prc-kpi-finance-label','Replacement pending'); label('ams-prc-kpi-finance-copy','Promised replacement not complete');
      label('ams-prc-kpi-orders-label','Overdue'); label('ams-prc-kpi-orders-copy','Replacement date has passed');
      label('ams-prc-kpi-receiving-label','Resolved'); label('ams-prc-kpi-receiving-copy','Replacement or refund complete');
    } else if (state.filters.asset_type === 'digital') {
      set('ams-prc-kpi-total', s.total); set('ams-prc-kpi-sourcing', s.draft); set('ams-prc-kpi-finance', s.finance); set('ams-prc-kpi-orders', s.approved); set('ams-prc-kpi-receiving', s.active);
      label('ams-prc-kpi-total-label','Digital cases'); label('ams-prc-kpi-total-copy','Initial acquisitions');
      label('ams-prc-kpi-sourcing-label','Preparing'); label('ams-prc-kpi-sourcing-copy', hasFinance() ? 'Ready to send to Finance' : 'Ready to confirm');
      label('ams-prc-kpi-finance-label', hasFinance() ? 'Finance review' : 'Confirm'); label('ams-prc-kpi-finance-copy', hasFinance() ? 'Awaiting approval or rejection' : 'Confirm, then attach bill');
      label('ams-prc-kpi-orders-label','Approved'); label('ams-prc-kpi-orders-copy','Payment and receipt pending');
      label('ams-prc-kpi-receiving-label','Active'); label('ams-prc-kpi-receiving-copy','Subscription activated');
    } else {
      set('ams-prc-kpi-total', s.total); set('ams-prc-kpi-sourcing', s.sourcing); set('ams-prc-kpi-finance', s.finance); set('ams-prc-kpi-orders', s.orders); set('ams-prc-kpi-receiving', s.receiving);
      label('ams-prc-kpi-total-label','Open cases'); label('ams-prc-kpi-total-copy',state.filters.asset_type === 'digital' ? 'Digital procurement' : 'Physical procurement');
      label('ams-prc-kpi-sourcing-label','Sourcing'); label('ams-prc-kpi-sourcing-copy','RFQ / quotation review');
      label('ams-prc-kpi-finance-label', hasFinance() ? 'Finance' : 'Confirm'); label('ams-prc-kpi-finance-copy', hasFinance() ? 'Quotation approval only' : 'Confirm, then attach bill');
      label('ams-prc-kpi-orders-label','Orders'); label('ams-prc-kpi-orders-copy','PO / vendor response');
      label('ams-prc-kpi-receiving-label','Receiving'); label('ams-prc-kpi-receiving-copy','GRN / replacement receipt');
    }
  }

  function nextActionHint(r) {
    if (!r) return '';
    const a = r.actions || {};
    const status = String(r.status || '').toLowerCase();
    if (a.can_add_vendors) return 'Next: add vendors';
    if (a.can_send_rfq) return 'Next: send RFQ';
    if (a.can_add_offer) return 'Next: record quotation';
    if (a.can_request_quote_finance || a.can_request_digital_finance) return copy('Next: send to Finance', 'Next: confirm', r);
    if (a.can_activate) return copy('Next: activate digital asset', 'Next: attach bill and store', r);
    if (a.can_edit_po || status === 'finance_approved') return 'Next: create / edit PO';
    if (a.can_send_po) return 'Next: send PO to vendor';
    if (a.can_record_payment) return copy('Next: record payment', 'Next: attach bill and store', r);
    if (a.can_receive) return 'Next: record GRN';
    if (a.can_create_prn) return 'Next: open PRN if returning';
    if (status === 'completed') return 'Completed';
    if (status === 'cancelled') return 'Cancelled';
    return title(status || 'In progress');
  }

  function renderList() {
    const el = document.getElementById('ams-prc-case-picker');
    if (!el) return;
    if (!state.items.length) {
      el.innerHTML = `<option value="">${state.flow === 'return' ? 'No return-eligible physical purchases' : 'No procurement cases match'}</option>`;
      el.disabled = true;
      return;
    }
    el.disabled = false;
    el.innerHTML = state.items.map((r) => {
      const status = state.flow === 'return'
          ? (Number(r.return_metrics?.overdue || 0) ? 'overdue' : (Number(r.return_metrics?.open_prns || 0) ? 'PRN open' : 'eligible'))
          : (r.status || 'draft');
      const next = state.flow === 'procurement' || !state.flow ? nextActionHint(r) : '';
      const nextBit = next && next !== title(status) ? ` · ${next}` : '';
      return `<option value="${Number(r.id)}" ${Number(r.id) === Number(state.selectedId) ? 'selected' : ''}>${esc(r.procurement_no)} — ${esc(r.product_name)} — ${esc(title(status))}${esc(nextBit)}</option>`;
    }).join('');
  }

  async function selectCase(id, rerenderList = true) {
    if (!id) return;
    try {
      state.selectedId = id;
      state.current = await state.api.get(`admin/procurement/${id}`);
      if (rerenderList) renderList();
      renderDetail();
    } catch (e) {
      state.api.toast(e.message || 'Unable to load procurement case.', true);
    }
  }

  function clearDetail() {
    state.current = null; state.selectedId = 0;
    const emptyState = document.getElementById('ams-prc-empty');
    const detailState = document.getElementById('ams-prc-detail');
    if (emptyState) emptyState.hidden = false;
    if (detailState) detailState.hidden = true;
  }

  function renderDetail() {
    const r = state.current;
    if (!r) return clearDetail();
    const returnMode = state.flow === 'return';
    const emptyState = document.getElementById('ams-prc-empty');
    const detailState = document.getElementById('ams-prc-detail');
    if (emptyState) emptyState.hidden = true;
    if (detailState) detailState.hidden = false;
    document.getElementById('ams-prc-title').textContent = r.product_name || 'Procurement';
    document.getElementById('ams-prc-subtitle').textContent = r.asset_type === 'digital'
      ? `${r.procurement_no} · ${r.digital_plan_name || 'Plan not set'} · ${r.category || 'Uncategorised'} · ${r.quantity_display} · ${nextActionHint(r)}`
      : `${r.procurement_no} · ${r.purchase_order?.po_no || 'PO not created'} · ${r.category || 'Uncategorised'} · ${r.quantity_display} · ${nextActionHint(r)}`;
    document.getElementById('ams-prc-detail-badges').innerHTML = returnMode
      ? `${typeBadge(r.asset_type)}${chip('Purchase Return','warning')}${Number(r.return_metrics?.overdue || 0) ? chip('Replacement overdue','danger') : chip(r.status)}`
      : `${typeBadge(r.asset_type)}${chip(r.status)}<span class="ams-prc-status info">${esc(r.asset_type === 'digital' ? 'Direct acquisition' : 'Competitive RFQ')}</span>`;
    configureDetailUi(r);
    toggleWorkspaceMode(returnMode);
    if (returnMode) {
      renderPrnWorkspace(r);
    } else {
      renderOverview(r);
      if (r.asset_type === 'digital') {
        renderFinance(r); renderFulfillment(r); renderActivity(r);
      } else {
        renderSourcing(r); renderFinance(r); renderOrder(r); renderFulfillment(r); renderReturns(r); renderActivity(r);
      }
      switchTab(state.tab);
    }
    renderActionVisibility(r);
    state.api.icons();
  }

  function configureDetailUi(r) {
    const digital = r.asset_type === 'digital';
    const fin = hasFinance(r);
    document.querySelectorAll('[data-prc-scope="physical"]').forEach((el) => { el.hidden = digital; });
    document.querySelectorAll('[data-prc-scope="digital"]').forEach((el) => { el.hidden = !digital; });
    const setText = (id, text) => { const el = document.getElementById(id); if (el) el.textContent = text; };
    setText('ams-prc-finance-tab', digital
      ? (fin ? 'Finance Approval' : 'Confirm')
      : (fin ? 'Quotation Approval' : 'Confirm'));
    setText('ams-prc-fulfillment-tab', digital ? (fin ? 'Subscription & Receipt' : 'Attach bill') : 'Delivery & GRN');
    setText('ams-prc-finance-title', digital
      ? (fin ? 'Digital Asset Finance approval' : 'Confirm procurement')
      : (fin ? 'Quotation approval' : 'Confirm procurement'));
    setText('ams-prc-finance-copy', digital
      ? (fin
        ? 'Finance reviews the requested product, plan, seats, billing cycle, plan end date, auto-renew setting, justification and expected amount.'
        : 'No Finance module. Confirm this procurement, then attach the bill and store it.')
      : (fin
        ? 'Only the selected quotation and its vendor attachments are sent through the shared ERP request.'
        : 'No Finance module. Confirm the selected quotation, then attach the bill and store it.'));
    setText('ams-prc-finance-action-label', digital
      ? (fin ? 'Send request to Finance' : 'Confirm')
      : (fin ? 'Send quotation for approval' : 'Confirm'));
    const activateBtn = document.querySelector('[data-prc-action="activate"] span:last-child');
    if (activateBtn && digital) activateBtn.textContent = fin ? 'Upload receipt & activate' : 'Attach bill and store';
    setText('ams-prc-commercial-title', digital ? 'Plan and payment snapshot' : 'Commercial snapshot');
    setText('ams-prc-commercial-copy', digital
      ? (fin
        ? 'Requested amount, approved amount and the payment receipt returned to Finance.'
        : 'Requested amount, approved amount and the payment receipt stored in Asset Management.')
      : 'Selected vendor, approved amount, payments and outstanding value.');
    if (digital && ['sourcing','order','returns'].includes(state.tab)) state.tab = 'overview';
  }

  function toggleWorkspaceMode(returnMode) {
    const purchase = document.getElementById('ams-prc-purchase-workspace');
    if (purchase) purchase.hidden = returnMode;
    const prn = document.getElementById('ams-prc-prn-workspace');
    if (prn) prn.hidden = !returnMode;
  }

  function renderOverview(r) {
    const defs = [
      ['Procurement no.', r.procurement_no], ['Source', r.source_request_no || 'Admin initiated'],
      ['Product / service', r.product_name], ['Category', r.category],
      ['Manufacturer / model', [r.manufacturer, r.model_name].filter(Boolean).join(' · ') || '—'], ['Required by', date(r.required_by)],
      [r.asset_type === 'digital' ? 'Seats' : 'Quantity', r.asset_type === 'digital' ? r.seat_count : r.quantity], ['Department', r.department_name || '—'],
      ['Delivery / activation', r.asset_type === 'physical' ? (r.delivery_address || '—') : (r.digital_plan_name || 'Plan not set')], ['Business reason', r.business_reason || '—'],
    ];
    document.getElementById('ams-prc-overview').innerHTML = defs.map(([k, v]) => `<div><dt>${esc(k)}</dt><dd>${esc(val(v))}</dd></div>`).join('');
    if (r.asset_type === 'digital') {
      const receipt = (r.documents || []).find((d) => d.doc_type === 'payment_receipt');
      document.getElementById('ams-prc-commercial').innerHTML = [
        ['Requested amount', money(r.budget_amount, r.currency)],
        [hasFinance(r) ? 'Finance approved' : 'Confirmed amount', money(r.approved_amount, r.currency)],
        ['Paid', money(r.total_paid, r.currency)],
        [hasFinance(r) ? 'Receipt to Finance' : 'Bill stored', receipt ? 'Attached' : 'Pending'],
      ].map(([k, v]) => `<div><span>${esc(k)}</span><strong>${v}</strong></div>`).join('');
    } else {
      const selected = (r.quotations || []).find((q) => Number(q.is_selected) === 1);
      const vendor = selected ? selected.vendor_name : 'Not selected';
      document.getElementById('ams-prc-commercial').innerHTML = [
        ['Selected vendor', vendor], [hasFinance(r) ? 'Approved value' : 'Confirmed value', money(r.approved_amount, r.currency)], ['Paid', money(r.total_paid, r.currency)], ['Outstanding', money(r.outstanding_amount, r.currency)],
      ].map(([k, v]) => `<div><span>${esc(k)}</span><strong>${v}</strong></div>`).join('');
    }
  }

  function renderSourcing(r) {
    const vendors = r.vendors || [];
    const gate = r.quotation_gate || {};
    document.getElementById('ams-prc-vendors').innerHTML = vendors.length
      ? `<div class="ams-prc-stack">${vendors.map((v) => `<div class="ams-prc-item"><div class="ams-prc-item-head"><div class="ams-prc-vendor-identity"><strong>${esc(v.name)}</strong><small>${esc(v.email || 'No email')}</small>${v.contact_person ? `<small>${esc(v.contact_person)}</small>` : ''}</div>${chip(v.response_status || v.rfq_status)}</div>${v.rfq_no ? `<p>${esc(v.rfq_no)} · Sent ${esc(dateTime(v.rfq_sent_at))}</p>` : ''}${v.rfq_error ? `<p class="ams-prc-inline-error">${esc(v.rfq_error)}</p>` : ''}</div>`).join('')}</div>`
      : empty('No vendors attached yet.');

    if (r.sourcing_method === 'direct_vendor') {
      document.getElementById('ams-prc-rfq-summary').innerHTML = `<div class="ams-prc-note"><strong>Direct vendor sourcing</strong><br>RFQ is optional. Add one or more vendors, record commercial offers, select the preferred offer, then send it to Finance.</div>`;
    } else {
      const deadlineState = gate.deadline_passed ? 'Deadline passed' : (r.rfq_response_deadline ? `Deadline ${date(r.rfq_response_deadline)}` : 'Deadline not set');
      document.getElementById('ams-prc-rfq-summary').innerHTML = `
        <div class="ams-prc-rfq-card">
          <div class="ams-prc-rfq-head"><div><strong>${esc(val(r.rfq_no))}</strong><small>Competitive RFQ response control</small></div>${chip(gate.allowed ? 'ready for comparison' : 'collecting responses', gate.allowed ? 'success' : 'warning')}</div>
          <div class="ams-prc-rfq-metrics">
            <div><span>Invited</span><strong>${Number(gate.invited_count || vendors.length || 0)}</strong></div>
            <div><span>Received</span><strong>${Number(gate.submitted_count || 0)}</strong></div>
            <div><span>Waiting</span><strong>${Number(gate.waiting_count || 0)}</strong></div>
            <div><span>Response window</span><strong>${esc(deadlineState)}</strong></div>
          </div>
          <div class="ams-prc-rfq-meta"><span><strong>Delivery:</strong> ${esc(val(r.delivery_address))}</span><span><strong>Terms:</strong> ${esc(val(r.rfq_terms))}</span></div>
        </div>`;
    }

    const quotes = r.quotations || [];
    if (!quotes.length) {
      document.getElementById('ams-prc-quotes').innerHTML = empty('No vendor quotation has been received or recorded.');
      return;
    }

    const gateBanner = r.sourcing_method === 'competitive_rfq'
      ? `<div class="ams-prc-selection-gate ${gate.allowed ? 'ready' : 'locked'}"><div><strong>${gate.allowed ? 'Quotation selection is open' : 'Quotation selection is locked'}</strong><p>${esc(gate.message || '')}</p></div>${chip(`${Number(gate.submitted_count || 0)} of ${Number(gate.invited_count || 0)} received`, gate.allowed ? 'success' : 'warning')}</div>`
      : '';

    document.getElementById('ams-prc-quotes').innerHTML = `${gateBanner}<div class="ams-prc-quote-grid">${quotes.map((q) => {
      const docs = q.documents || [];
      const selected = Number(q.is_selected) === 1;
      const canSelect = selected || r.sourcing_method !== 'competitive_rfq' || gate.allowed === true;
      const files = docs.length
        ? `<div class="ams-prc-quote-files">${docs.map((d, i) => `<a class="ams-btn ams-btn-secondary ams-btn-sm" target="_blank" rel="noopener" href="${esc(state.api.authUrl(d.download_url))}" title="${esc(d.file_name || 'Vendor file')}"><span data-icon="paperclip"></span><span>${esc(d.file_name || `Vendor file ${i + 1}`)}</span></a>`).join('')}</div>`
        : '<small>No vendor file attached</small>';
      return `<article class="ams-prc-quote-card ${selected ? 'selected' : ''}">
        <header class="ams-prc-quote-head">
          <div class="ams-prc-quote-identity">
            <div class="ams-prc-quote-title"><strong>${esc(q.vendor_name || 'Vendor')}</strong>${selected ? chip('selected','success') : ''}</div>
            <small>${esc(q.vendor_quotation_ref || q.quotation_no || 'Quotation')}</small>
          </div>
          <div class="ams-prc-quote-total">
            <span>Total quotation value</span>
            <strong>${money(q.total_amount, q.currency)}</strong>
          </div>
        </header>

        <div class="ams-prc-quote-breakdown">
          <div><span>Subtotal</span><strong>${money(q.subtotal_amount, q.currency)}</strong></div>
          <div><span>Discount</span><strong>${money(q.discount_amount, q.currency)}</strong></div>
          <div><span>Tax</span><strong>${money(q.tax_amount, q.currency)}</strong></div>
          <div><span>Freight</span><strong>${money(q.freight_amount, q.currency)}</strong></div>
          <div><span>Advance</span><strong>${money(q.advance_amount, q.currency)}</strong></div>
        </div>

        <div class="ams-prc-quote-terms">
          <div><span>Delivery lead time</span><strong>${q.delivery_days ? `${Number(q.delivery_days)} days` : '—'}</strong></div>
          <div><span>Payment terms</span><strong>${esc(val(q.payment_terms))}</strong></div>
          <div><span>Warranty</span><strong>${Number(q.warranty_months || 0)} months</strong><small>${esc(val(q.warranty_terms))}</small></div>
          <div><span>Return policy</span><strong>${esc(val(q.return_policy))}</strong></div>
          <div><span>Replacement policy</span><strong>${esc(val(q.replacement_policy))}</strong></div>
        </div>

        <div class="ams-prc-quote-footer">
          <div class="ams-prc-quote-files-block">
            <span class="ams-prc-field-label">Vendor quotation files</span>
            ${files}
          </div>
          <div class="ams-prc-quote-action">${selected
            ? `<div>${chip('Preferred quotation','success')}<small>${docs.length} file${docs.length === 1 ? '' : 's'} will accompany Finance approval.</small></div>`
            : `<button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-prc-action="select-quote" data-quotation-id="${Number(q.id)}" ${canSelect ? '' : 'disabled'} title="${canSelect ? 'Select this quotation' : esc(gate.message || 'Waiting for remaining vendor responses')}">Select quotation</button>${canSelect ? '' : '<small>Waiting for remaining RFQ responses.</small>'}`}</div>
        </div>
      </article>`;
    }).join('')}</div>`;
  }

  function renderFinance(r) {
    const purpose = r.asset_type === 'digital' ? 'digital_purchase' : 'quote_approval';
    const rows = (r.finance || []).filter((x) => x.purpose === purpose);
    const fin = hasFinance(r);
    const fallbackOk = amsFallbackOk(r);
    const unknown = financeUnknown(r);
    const emptyCopy = r.asset_type === 'digital'
      ? (fin
        ? 'No Finance handoff yet. Review the plan and requested amount, then send this Digital Asset request directly to Finance.'
        : 'No confirmation yet. Create the procurement, then Confirm. After that, attach the bill and store it.')
      : (fin
        ? 'No Finance handoff yet. Select a quotation and create a Finance approval request.'
        : 'No confirmation yet. Select a quotation, then Confirm. After that, attach the bill and store it.');
    const capabilityBanner = unknown
      ? `<div class="ams-prc-item ams-prc-finance-card"><p class="ams-prc-temp-note">${esc((r.actions && r.actions.finance_capability_message) || r.finance_capability_message || 'Could not verify Finance subscription. Retry shortly before approving in Asset Management.')}</p><div class="ams-prc-item-actions"><button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-prc-action="retry-finance-capability"><span data-icon="refresh-cw"></span>Retry</button></div></div>`
      : '';
    document.getElementById('ams-prc-finance-list').innerHTML = (capabilityBanner || '') + (rows.length ? `<div class="ams-prc-stack">${rows.map((x) => {
      const receipt = Number(x.receipt_document_id || 0) > 0;
      const local = !!x.is_local || Number(x.erp_request_id || 0) <= 0 || fallbackOk;
      const noteLabel = local ? 'Approval note' : 'Finance note';
      const receiptLabel = local
        ? (receipt ? 'Stored in Asset Management' : (r.asset_type === 'digital' ? 'Pending after approval' : 'Pending after PO payment'))
        : (receipt ? 'Returned to Finance' : (r.asset_type === 'digital' ? 'Pending after approval' : 'Pending after PO payment'));
      const showApprove = x.status === 'pending' && fallbackOk && !unknown;
      const showRefresh = fin || fallbackOk;
      const approveBtn = showApprove
        ? `<button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-prc-action="approve-finance-fallback" data-finance-link-id="${Number(x.id)}"><span data-icon="check"></span>Confirm</button>`
        : '';
      const approveNote = showApprove
        ? `<p class="ams-prc-temp-note">Confirm this procurement, then attach the bill and store it.</p>`
        : (fin && x.status === 'pending' ? `<p class="ams-prc-temp-note">Finance owns this approval. Status updates when Finance decides, when you open this page, or when you use Refresh.</p>` : '');
      return `<div class="ams-prc-item ams-prc-finance-card"><div class="ams-prc-item-head"><div><strong>${esc(r.asset_type === 'digital' ? 'Digital Asset approval' : 'Quotation approval')} · ${esc(x.erp_request_no)}</strong><small>${money(x.amount, x.currency)} · Requested ${esc(dateTime(x.requested_at))}</small></div>${chip(x.status)}</div>${x.finance_note ? `<p><strong>${esc(noteLabel)}:</strong> ${esc(x.finance_note)}</p>` : ''}<div class="ams-prc-finance-evidence"><span>Approval</span><strong>${esc(title(x.status))}</strong><span>Payment receipt</span><strong>${esc(receiptLabel)}</strong></div><div class="ams-prc-item-actions">${showRefresh ? `<button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-prc-action="sync-finance" data-finance-link-id="${Number(x.id)}"><span data-icon="refresh-cw"></span>Refresh</button>` : ''}${approveBtn}</div>${approveNote}</div>`;
    }).join('')}</div>` : (capabilityBanner ? '' : empty(emptyCopy)));
  }

  function renderOrder(r) {
    const po = r.purchase_order;
    document.getElementById('ams-prc-po').innerHTML = po ? `<dl class="ams-prc-definition"><div><dt>PO</dt><dd>${esc(po.po_no)} ${chip(po.status)}</dd></div><div><dt>Vendor</dt><dd>${esc(po.vendor_name || '—')}</dd></div><div><dt>Amount</dt><dd>${money(po.amount, po.currency)}</dd></div><div><dt>Vendor response</dt><dd>${chip(po.vendor_accept_status)}</dd></div><div><dt>Advance</dt><dd>${money(po.advance_amount, po.currency)}</dd></div><div><dt>Balance</dt><dd>${money(po.balance_amount, po.currency)}</dd></div><div><dt>Payment bank</dt><dd>${esc([po.company_bank_name, po.company_account_masked].filter(Boolean).join(' · ') || '—')}</dd></div><div><dt>Expected delivery</dt><dd>${esc(date(po.expected_delivery_date))}</dd></div><div><dt>Return terms</dt><dd>${esc(val(po.return_terms))}</dd></div><div><dt>Replacement terms</dt><dd>${esc(val(po.replacement_terms))}</dd></div></dl><div class="ams-prc-item-actions">${po.admin_print_url ? `<a class="ams-btn ams-btn-secondary ams-btn-sm" target="_blank" rel="noopener" href="${esc(state.api.authUrl(po.admin_print_url))}"><span data-icon="printer"></span>Print PO</a>` : ''}</div>` : empty(copy('Purchase order will be created after Finance approves the selected quotation.', 'Purchase order will be created after the quotation is approved.', r));
    const payments = r.payments || [];
    const receiptChip = copy('receipt sent to Finance', 'receipt stored', r);
    const paymentEmpty = copy('No payment recorded yet. After vendor acceptance, record each payment with a receipt — the receipt is returned to Finance automatically.', 'No payment recorded yet. After vendor acceptance, record each payment with a receipt — files stay in Asset Management.', r);
    const rows = payments.length ? `<div class="ams-prc-stack">${payments.map((p) => `<div class="ams-prc-item"><div class="ams-prc-item-head"><div><strong>${esc(p.payment_no)} · ${money(p.amount,p.currency)}</strong><small>${esc(title(p.payment_type))} · ${esc(date(p.payment_date))}${p.payment_reference ? ` · ${esc(p.payment_reference)}` : ''}</small></div>${chip(receiptChip,'success')}</div>${p.notes?`<p>${esc(p.notes)}</p>`:''}${p.receipt_download_url?`<div class="ams-prc-item-actions"><a class="ams-btn ams-btn-secondary ams-btn-sm" target="_blank" rel="noopener" href="${esc(state.api.authUrl(p.receipt_download_url))}"><span data-icon="eye"></span>View receipt</a></div>`:''}</div>`).join('')}</div>` : empty(paymentEmpty);
    document.getElementById('ams-prc-payment-plan').innerHTML = `<div class="ams-prc-commercial"><div><span>PO value</span><strong>${money(r.approved_amount, r.currency)}</strong></div><div><span>Return adjustment</span><strong>${money(r.return_adjustment_amount, r.currency)}</strong></div><div><span>Net payable</span><strong>${money(r.net_payable_amount, r.currency)}</strong></div><div><span>Paid</span><strong>${money(r.total_paid, r.currency)}</strong></div><div><span>Outstanding</span><strong>${money(r.outstanding_amount, r.currency)}</strong></div><div><span>Receipts</span><strong>${payments.length}</strong></div></div>${rows}<div class="ams-prc-item-actions"><button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-prc-action="record-payment" ${r.actions?.can_record_payment ? '' : 'disabled'}><span data-icon="receipt"></span>Record completed payment</button></div>`;
  }

  function renderFulfillment(r) {
    const physical = r.asset_type === 'physical';
    document.getElementById('ams-prc-fulfillment-title').textContent = physical ? 'Receiving & GRN' : 'Subscription & payment receipt';
    document.getElementById('ams-prc-fulfillment-copy').textContent = physical
      ? 'Record partial or full deliveries, accepted/rejected quantities, invoice and delivery challan.'
      : (hasFinance(r)
        ? 'Keep the active plan details and the payment receipt returned to Finance. Digital Assets do not use GRNs, vendor invoices or PO payments.'
        : 'Attach the bill and store it on this procurement. Digital Assets do not use GRNs, vendor invoices or PO payments.');
    const grnAction = document.querySelector('[data-prc-action="grn"]');
    const activateAction = document.querySelector('[data-prc-action="activate"]');
    if (grnAction) grnAction.hidden = !physical;
    if (activateAction) activateAction.hidden = physical;
    if (physical) {
      const grns = r.grns || [];
      const showComplete = !!(r.actions && r.actions.show_complete);
      const canComplete = !!(r.actions && r.actions.can_complete);
      const completeNote = (!canComplete && (r.actions && r.actions.complete_blocker))
        ? `<p class="ams-prc-temp-note">${esc(r.actions.complete_blocker)}</p>`
        : '';
      const completeActions = showComplete
        ? `<div class="ams-prc-item-actions"><button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-prc-action="complete" ${canComplete ? '' : 'disabled'} title="${esc((r.actions && r.actions.complete_blocker) || 'Mark this procurement completed')}"><span data-icon="flag"></span>Mark completed</button></div>${completeNote}`
        : '';
      document.getElementById('ams-prc-fulfillment').innerHTML = grns.length
        ? `<div class="ams-prc-table-wrap"><table class="ams-prc-table"><thead><tr><th>GRN</th><th>Type</th><th>Delivery</th><th>Received</th><th>Accepted</th><th>Rejected</th><th>Invoice / PRN</th><th>Status</th></tr></thead><tbody>${grns.map((g) => `<tr><td><strong>${esc(g.grn_no)}</strong></td><td>${chip(g.grn_type === 'replacement' ? 'Replacement' : 'Original',g.grn_type === 'replacement' ? 'info' : '')}</td><td>${esc(date(g.delivery_date))}</td><td>${Number(g.received_qty)}</td><td>${Number(g.accepted_qty)}</td><td>${Number(g.rejected_qty)}</td><td>${esc(val(g.invoice_no))}${g.return_id ? `<br><small>PRN link #${Number(g.return_id)}</small>` : ''}<br><small>${money(g.invoice_amount, r.currency)}</small></td><td>${chip(g.status)}</td></tr>`).join('')}</tbody></table></div>${completeActions}`
        : empty('No GRN yet. After vendor acceptance and delivery, create a GRN and tag the invoice/challan.');
    } else {
      const receipt = (r.documents || []).find((d) => d.doc_type === 'payment_receipt');
      const showComplete = !!(r.actions && r.actions.show_complete);
      const canComplete = !!(r.actions && r.actions.can_complete);
      const completeBtn = showComplete
        ? `<button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-prc-action="complete-digital" ${canComplete ? '' : 'disabled'}><span data-icon="flag"></span>Mark completed</button>`
        : '';
      document.getElementById('ams-prc-fulfillment').innerHTML = `<dl class="ams-prc-definition"><div><dt>Plan</dt><dd>${esc(val(r.digital_plan_name))}</dd></div><div><dt>Subscription / license ref</dt><dd>${esc(val(r.digital_subscription_ref))}</dd></div><div><dt>Seats</dt><dd>${esc(val(r.seat_count))}</dd></div><div><dt>Admin account</dt><dd>${esc(val(r.digital_admin_email))}</dd></div><div><dt>Start</dt><dd>${esc(date(r.digital_start_date))}</dd></div><div><dt>Plan end / renewal due</dt><dd>${esc(date(r.digital_renewal_date))}</dd></div><div><dt>Billing</dt><dd>${esc(val(r.digital_billing_cycle))}</dd></div><div><dt>Auto renew</dt><dd>${Number(r.auto_renew) ? 'Enabled' : 'Disabled'}</dd></div><div><dt>${esc(hasFinance(r) ? 'Payment receipt returned to Finance' : 'Bill stored')}</dt><dd>${receipt ? chip('Attached','success') : chip('Pending','warning')}</dd></div></dl><div class="ams-prc-item-actions">${receipt ? `<a class="ams-btn ams-btn-secondary ams-btn-sm" target="_blank" rel="noopener" href="${esc(state.api.authUrl(receipt.download_url))}"><span data-icon="receipt"></span>View ${esc(hasFinance(r) ? 'payment receipt' : 'bill')}</a>` : ''}${completeBtn}</div>`;
    }
  }

  function renderPrnWorkspace(r) {
    const metric = r.return_metrics || {};
    const fin = hasFinance(r);
    const summary = [
      ['Eligible GRNs', Number(metric.grn_count || 0)],
      ['Open PRNs', Number(metric.open_prns || 0)],
      ['Replacement due', Number(metric.replacement_pending || 0)],
      ['Overdue', Number(metric.overdue || 0)],
      ['Closed', Number(metric.resolved || 0)],
    ];
    document.getElementById('ams-prc-prn-case-summary').innerHTML = summary.map(([k,v]) => `<div><span>${esc(k)}</span><strong>${Number(v)}</strong></div>`).join('');

    const flowEl = document.getElementById('ams-prc-prn-flow');
    if (flowEl) {
      flowEl.innerHTML = `
        <div><strong>1</strong><span>Create PRN</span><small>GRN, qty, reason</small></div>
        <div><strong>2</strong><span>Vendor decision</span><small>Accept or reject</small></div>
        <div><strong>3</strong><span>Goods returned</span><small>Pickup / dispatch proof</small></div>
        <div><strong>4</strong><span>${fin ? 'Resolve' : 'Resolve'}</span><small>${fin ? 'Replacement or Finance refund' : 'Replacement or record refund'}</small></div>`;
    }

    const originalGrns = (r.grns || []).filter((g) => (g.grn_type || 'purchase') === 'purchase');
    document.getElementById('ams-prc-prn-grns').innerHTML = originalGrns.length
      ? `<div class="ams-prc-table-wrap"><table class="ams-prc-table"><thead><tr><th>GRN</th><th>Invoice</th><th>Accepted</th><th>Rejected</th><th>Returnable</th><th></th></tr></thead><tbody>${originalGrns.map((g) => `<tr><td data-label="GRN"><strong>${esc(g.grn_no)}</strong><br><small>${esc(date(g.delivery_date))}</small></td><td data-label="Invoice">${esc(val(g.invoice_no))}</td><td data-label="Accepted">${Number(g.accepted_qty || 0)}</td><td data-label="Rejected">${Number(g.rejected_qty || 0)}</td><td data-label="Returnable"><strong>${Number(g.returnable_qty || 0)}</strong></td><td data-label=""><button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-prc-action="new-prn" data-grn-id="${Number(g.id)}" ${(Number(g.returnable_qty || 0) > 0) ? '' : 'disabled'}>Create PRN</button></td></tr>`).join('')}</tbody></table></div>`
      : empty('No original purchase GRN is available. Switch to Purchase, create the GRN, then return here.');
    document.getElementById('ams-prc-prn-register').innerHTML = prnCardsHtml(r.returns || [], r);
  }

  function prnStatusLabel(status, resolution) {
    const s = String(status || '');
    const map = {
      vendor_review: 'Awaiting vendor',
      vendor_accepted: 'Vendor accepted',
      vendor_rejected: 'Vendor rejected',
      goods_returned: 'Goods returned',
      replacement_pending: 'Replacement pending',
      refund_pending: hasFinance() ? 'Finance refund pending' : 'Refund pending',
      refund_completed: 'Refund completed',
      refund_rejected: 'Refund rejected',
      resolved: 'Completed',
      closed: 'Closed',
      cancelled: 'Cancelled',
      void: 'Void',
    };
    return map[s] || title(s);
  }

  function prnCardsHtml(rows, r) {
    if (!rows.length) return empty('No Purchase Return Note yet. Create one from an eligible GRN.');
    const fin = hasFinance(r);
    return `<div class="ams-prc-prn-register">${rows.map((x) => {
      const docs = x.documents || [];
      const status = String(x.status || '');
      const open = !['resolved','closed','vendor_rejected','refund_rejected','cancelled','void'].includes(status);
      const canClosePrn = ['resolved', 'vendor_rejected', 'refund_rejected'].includes(status);
      const isClosed = ['closed', 'cancelled', 'void'].includes(status);
      const isRejected = status === 'vendor_rejected';
      const isReplacement = x.resolution === 'replacement';
      const finance = x.refund_finance_link || null;
      const emailFailed = x.vendor_email_status === 'failed';
      const emailPending = !x.vendor_email_sent_at || emailFailed;
      const vendorAccepted = x.vendor_status === 'accepted' || ['vendor_accepted','goods_returned','replacement_pending','refund_pending','refund_completed','resolved','closed'].includes(status);
      const goodsReturned = !!x.dispatch_date || ['goods_returned','replacement_pending','refund_pending','refund_completed','resolved','closed'].includes(status);
      const dueTone = x.is_overdue ? 'overdue' : (open && isReplacement ? 'due' : '');
      const outcomeText = isReplacement
        ? (x.is_overdue ? `Overdue · due ${date(x.replacement_due_date)}` : `Replace by ${date(x.replacement_due_date)}`)
        : money(x.refund_amount, r.currency);
      const stepVendor = vendorAccepted || isRejected;
      const stepReturn = goodsReturned;
      const stepResolve = status === 'resolved' || status === 'closed';
      const stepResolveCurrent = !stepResolve && stepReturn && open;
      const grnId = Number(x.grn_id || x.source_grn?.id || 0);
      const documentButtons = docs.length
        ? docs.slice(0, 4).map((doc) => `<a class="ams-btn ams-btn-secondary ams-btn-sm" target="_blank" rel="noopener" href="${esc(state.api.authUrl(doc.download_url))}"><span data-icon="paperclip"></span>${esc(title(doc.doc_type))}</a>`).join('')
        : '';

      let primaryActions = '';
      if (open && emailPending) {
        primaryActions += `<button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-prc-action="send-prn" data-return-id="${Number(x.id)}"><span data-icon="mail"></span>${emailFailed ? 'Retry email' : 'Email vendor'}</button>`;
      }
      if (open && status === 'vendor_accepted') {
        primaryActions += `<button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-prc-action="returned-goods" data-return-id="${Number(x.id)}"><span data-icon="truck"></span>Record goods returned</button>`;
      }
      if (open && goodsReturned && isReplacement) {
        primaryActions += `<button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-prc-action="replacement-grn" data-return-id="${Number(x.id)}"><span data-icon="package-check"></span>Receive replacement</button>`;
      }
      if (open && !isReplacement && goodsReturned) {
        if (fin) {
          if (!finance) {
            primaryActions += `<button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-prc-action="request-refund-finance" data-return-id="${Number(x.id)}"><span data-icon="landmark"></span>Send refund to Finance</button>`;
          } else if (finance.status !== 'paid') {
            primaryActions += `<button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-prc-action="sync-refund-finance" data-finance-link-id="${Number(finance.id)}"><span data-icon="refresh-cw"></span>Refresh Finance</button>`;
          }
        } else if (amsFallbackOk(r) && !financeUnknown(r)) {
          primaryActions += `<button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-prc-action="settle-refund" data-return-id="${Number(x.id)}"><span data-icon="check-circle"></span>Record refund completed</button>`;
        } else if (financeUnknown(r)) {
          primaryActions += `<button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-prc-action="retry-finance-capability"><span data-icon="refresh-cw"></span>Retry Finance check</button>`;
        }
      }
      if (canClosePrn) {
        primaryActions += `<button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-prc-action="close-prn" data-return-id="${Number(x.id)}"><span data-icon="flag"></span>${isRejected ? 'Close rejected PRN' : 'Close PRN'}</button>`;
      }
      if (isRejected && !isClosed) {
        primaryActions += `<button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-prc-action="new-prn" data-grn-id="${grnId}"><span data-icon="file-plus-2"></span>Create new PRN</button>`;
      }

      const rejectBanner = isRejected
        ? `<div class="ams-prc-inline-alert danger"><strong>Vendor rejected this PRN.</strong> ${esc(x.vendor_rejection_reason || 'No reason provided.')} Quantity remains returnable on the GRN — close this PRN, then create a new one if needed, or leave the goods as accepted.</div>`
        : '';
      const doneBanner = status === 'resolved'
        ? `<div class="ams-prc-inline-alert success"><strong>${isReplacement ? 'Replacement complete.' : 'Refund complete.'}</strong> Close the PRN to archive it on this purchase.</div>`
        : '';
      const refundRejectBanner = status === 'refund_rejected'
        ? `<div class="ams-prc-inline-alert danger"><strong>Refund was rejected.</strong> Close this PRN, then create a new return if required.</div>`
        : '';

      return `<article class="ams-prc-prn-card ${x.is_overdue ? 'overdue' : ''} ${isRejected ? 'rejected' : ''} ${isClosed ? 'is-closed' : ''}">
        <header class="ams-prc-prn-head">
          <div>
            <h4>${esc(x.return_no)} · ${isReplacement ? 'Replacement' : 'Return & refund'}</h4>
            <small>${esc(x.source_grn?.grn_no || 'GRN')} · ${Number(x.quantity || 0)} unit(s) · ${esc(date(x.prn_date || x.requested_at))}</small>
          </div>
          ${chip(prnStatusLabel(status, x.resolution), isRejected || status === 'refund_rejected' ? 'danger' : (stepResolve || isClosed ? 'success' : 'warning'))}
        </header>
        <div class="ams-prc-prn-body">
          <div class="ams-prc-prn-facts">
            <div><span>Reason</span><strong>${esc(title(x.reason_code))}</strong></div>
            <div><span>Condition</span><strong>${esc(title(x.condition_status || '—'))}</strong></div>
            <div><span>${isReplacement ? 'Replacement due' : 'Refund amount'}</span><strong class="${dueTone === 'overdue' ? 'ams-prc-overdue-text' : (dueTone === 'due' ? 'ams-prc-due-text' : '')}">${esc(outcomeText)}</strong></div>
            <div><span>Vendor</span><strong>${esc(vendorAccepted ? (x.vendor_acknowledgement_no || 'Accepted') : (isRejected ? 'Rejected' : 'Awaiting'))}</strong></div>
          </div>
          <p class="ams-prc-prn-reason">${esc(x.reason || '')}</p>
          ${rejectBanner}${doneBanner}${refundRejectBanner}
          ${emailFailed ? `<div class="ams-prc-inline-alert danger"><strong>Email failed:</strong> ${esc(x.vendor_email_error || 'Unable to send PRN email.')}</div>` : ''}
          <div class="ams-prc-prn-timeline ams-prc-prn-timeline-4">
            <div class="done"><span>Created</span><strong>${esc(date(x.prn_date || x.requested_at))}</strong></div>
            <div class="${stepVendor ? 'done' : ''} ${isRejected ? 'overdue' : ''}"><span>Vendor</span><strong>${isRejected ? 'Rejected' : esc(x.vendor_acknowledged_at ? dateTime(x.vendor_acknowledged_at) : (x.vendor_email_sent_at ? 'Emailed' : 'Pending'))}</strong></div>
            <div class="${stepReturn ? 'done' : ''}"><span>Returned</span><strong>${esc(x.dispatch_date ? date(x.dispatch_date) : (isRejected ? 'N/A' : '—'))}${x.dispatch_reference ? ` · ${esc(x.dispatch_reference)}` : ''}</strong></div>
            <div class="${stepResolve || isClosed ? 'done' : (stepResolveCurrent ? 'current' : (x.is_overdue ? 'overdue' : ''))}"><span>${isRejected ? 'Close-out' : (isReplacement ? 'Replacement' : 'Refund')}</span><strong>${isRejected
              ? (isClosed ? 'Closed' : 'Awaiting close')
              : (isReplacement
                ? `${Number(x.replacement_accepted_qty || 0)}/${Number(x.quantity || 0)}${x.replacement_received_date ? ` · ${esc(date(x.replacement_received_date))}` : ''}`
                : (finance ? esc(title(finance.status)) : (stepResolve || isClosed ? 'Settled' : 'Not started')))}</strong></div>
          </div>
          ${documentButtons ? `<div class="ams-prc-prn-docs">${documentButtons}</div>` : ''}
          <div class="ams-prc-item-actions">
            <a class="ams-btn ams-btn-secondary ams-btn-sm" target="_blank" rel="noopener" href="${esc(state.api.authUrl(x.print_url))}"><span data-icon="printer"></span>Print</a>
            ${primaryActions}
          </div>
        </div>
      </article>`;
    }).join('')}</div>`;
  }

  function renderReturns(r) {
    const warranties = r.warranties || [];
    document.getElementById('ams-prc-warranties').innerHTML = warranties.length ? `<div class="ams-prc-stack">${warranties.map((w) => `<div class="ams-prc-item"><div class="ams-prc-item-head"><div><strong>${esc(w.warranty_type || title(w.record_type))}</strong><small>${esc(w.provider || 'Provider not set')} · ${esc(date(w.start_date))} → ${esc(date(w.end_date))}</small></div>${w.claim_status ? chip(w.claim_status) : chip(w.record_type,'info')}</div>${w.claim_reference ? `<p>Claim: <strong>${esc(w.claim_reference)}</strong></p>` : ''}${w.coverage ? `<p>${esc(w.coverage)}</p>` : ''}</div>`).join('')}</div>` : empty('No warranty coverage or claim record has been tagged.');
  }

  function renderActivity(r) {
    const docs = r.documents || [];
    document.getElementById('ams-prc-documents').innerHTML = docs.length ? `<div class="ams-prc-docs">${docs.map((d) => `<div class="ams-prc-doc"><div class="ams-prc-doc-main"><span class="ams-prc-doc-icon"><span data-icon="file-text"></span></span><div><strong>${esc(d.file_name)}</strong><small>${esc(title(d.doc_type))} · ${esc(d.source || 'admin')} · ${esc(dateTime(d.created_at))}</small></div></div><a class="ams-btn ams-btn-secondary ams-btn-sm" href="${esc(state.api.authUrl(d.download_url))}">Open</a></div>`).join('')}</div>` : empty('No documents uploaded yet.');
    const events = r.events || [];
    document.getElementById('ams-prc-events').innerHTML = events.length ? `<div class="ams-prc-events">${events.map((ev) => `<div class="ams-prc-event"><strong>${esc(title(ev.event_type))}</strong><small>${esc(ev.actor_name || 'System')} · ${esc(dateTime(ev.created_at))} · ${esc(title(ev.status || ''))}</small></div>`).join('')}</div>` : empty('No activity recorded.');
  }

  function renderActionVisibility(r) {
    const set = (actionName, hidden) => document.querySelectorAll(`[data-prc-action="${actionName}"]`).forEach((el) => { el.hidden = !!hidden; });
    if (state.flow === 'return') {
      ['edit','close','rfq','quotation','create-po','edit-po','send-po','finance','record-payment','grn','activate','complete','complete-digital'].forEach((name) => set(name,true));
      set('new-prn', !r.actions?.can_create_prn);
      return;
    }
    if (r.asset_type === 'digital') {
      ['vendor','rfq','quotation','create-po','edit-po','send-po','record-payment','grn','return','new-prn','warranty','complete'].forEach((name) => set(name,true));
      set('edit', !r.actions?.can_edit);
      set('finance', !r.actions?.can_request_digital_finance);
      set('activate', !r.actions?.can_activate);
      set('complete-digital', !r.actions?.show_complete);
      set('close', ['completed','cancelled'].includes(r.status));
      return;
    }
    set('edit', !r.actions?.can_edit); set('vendor', !r.actions?.can_add_vendors); set('rfq', !r.actions?.can_send_rfq); set('quotation', !r.actions?.can_add_offer);
    set('create-po', !(r.finance_status === 'approved' && !r.purchase_order)); set('edit-po', !r.actions?.can_edit_po); set('send-po', !r.actions?.can_send_po);
    set('finance', !r.actions?.can_request_quote_finance); set('record-payment', !r.actions?.can_record_payment);
    set('grn', !r.actions?.can_receive); set('activate', true); set('complete-digital', true);
    set('complete', !r.actions?.show_complete);
    set('return', !r.actions?.can_create_prn);
    set('warranty', false);
    set('close', ['completed','cancelled'].includes(r.status));
    document.querySelectorAll('[data-prc-action="complete"]').forEach((el) => {
      if (el.closest('#ams-prc-fulfillment')) return;
      el.disabled = !r.actions?.can_complete;
      el.title = (r.actions && r.actions.complete_blocker) || 'Mark this procurement completed';
    });
  }

  function empty(text) { return `<div class="ams-prc-empty-block">${esc(text)}</div>`; }

  function switchTab(tab) {
    state.tab = tab || 'overview';
    document.querySelectorAll('[data-prc-tab]').forEach((b) => b.classList.toggle('active', b.dataset.prcTab === state.tab));
    document.querySelectorAll('[data-prc-panel]').forEach((p) => p.classList.toggle('active', p.dataset.prcPanel === state.tab));
  }

  async function action(name, data = {}) {
    const r = state.current;
    try {
      if (name === 'new') return state.flow === 'return' ? openPrn() : openRequirement();
      if (name === 'overview') return switchTab('overview');
      if (name === 'finance-tab') return switchTab('finance');
      if (name === 'fulfillment-tab') return switchTab('fulfillment');
      if (name === 'sourcing-tab') return switchTab('sourcing');
      if (name === 'order-tab') return switchTab('order');
      if (name === 'returns-tab') return switchTab('returns');
      if (!r) return;
      if (name === 'edit') return openRequirement(r);
      if (name === 'vendor') return openVendor();
      if (name === 'rfq') return openRfq();
      if (name === 'quotation') return openQuotation();
      if (name === 'select-quote') {
        if (r.sourcing_method === 'competitive_rfq' && r.quotation_gate?.allowed === false) {
          state.api.toast(r.quotation_gate.message || 'Wait for all invited vendors to respond or for the RFQ deadline to pass.', true);
          return;
        }
        await state.api.post(`admin/procurement/${r.id}/quotations/select`, { quotation_id: Number(data.quotationId) });
        state.api.toast('Preferred quotation selected.');
        return refreshCurrent();
      }
      if (name === 'finance') return openFinance();
      if (name === 'record-payment') return openPayment();
      if (name === 'sync-finance') { await state.api.post(`admin/procurement/${r.id}/finance/${Number(data.financeLinkId)}/sync`, {}); state.api.toast(copy('Finance status refreshed.', 'Approval status refreshed.', r)); return refreshCurrent(true); }
      if (name === 'approve-finance-fallback') {
        if (!amsFallbackOk(r) || financeUnknown(r)) {
          state.api.toast(financeUnknown(r)
            ? ((r.actions && r.actions.finance_capability_message) || 'Could not verify Finance subscription. Retry shortly.')
            : 'Finance owns this approval. Status updates when Finance decides, when you open this page, or when you use Refresh.', true);
          return;
        }
        if (!confirm(copy('Approve this purchase / quotation in Asset Management? This updates the shared ERP Finance request.', 'Confirm this procurement? You can attach the bill and store it next.', r))) return;
        await state.api.post(`admin/procurement/${r.id}/finance/${Number(data.financeLinkId)}/approve-fallback`, {});
        state.api.toast(copy('Approved in Asset Management (ERP request updated).', 'Confirmed. Attach the bill and store it next.', r));
        return refreshCurrent(true);
      }
      if (name === 'retry-finance-capability') {
        return refreshCurrent(true);
      }
      if (name === 'create-po') { await state.api.post(`admin/procurement/${r.id}/po/create`, {}); state.api.toast('Draft PO created.'); return refreshCurrent(true); }
      if (name === 'edit-po') return openPo();
      if (name === 'send-po') { if (!confirm('Email this PO to the selected vendor for Accept / Reject?')) return; await state.api.post(`admin/procurement/${r.id}/po/send`, {}); state.api.toast('PO emailed to vendor.'); return refreshCurrent(true); }
      if (name === 'grn') return openGrn();
      if (name === 'complete' || name === 'complete-digital') {
        if (!r.actions?.can_complete) {
          state.api.toast((r.actions && r.actions.complete_blocker) || 'Procurement cannot be completed yet.', true);
          return;
        }
        if (!confirm('Mark this procurement as completed?')) return;
        await state.api.post(`admin/procurement/${r.id}/complete`, {});
        state.api.toast('Procurement marked completed.');
        return refreshCurrent(true);
      }
      if (name === 'activate') return openActivation();
      if (name === 'document') return openDocument();
      if (name === 'receipt') return openDocument({ doc_type: 'payment_receipt', finance_link_id: Number(data.financeLinkId), po_id: Number(r.purchase_order?.id || 0) });
      if (name === 'warranty') return openWarranty();
      if (name === 'return' || name === 'new-prn') return openPrn(Number(data.grnId || 0));
      if (name === 'send-prn') {
        await state.api.post(`admin/procurement/${r.id}/returns/${Number(data.returnId)}/send`, {});
        state.api.toast('PRN emailed to the vendor.');
        return refreshCurrent(true);
      }
      if (name === 'returned-goods') return openReturnedGoods(Number(data.returnId));
      if (name === 'replacement-grn') return openReplacementGrn(Number(data.returnId));
      if (name === 'request-refund-finance') {
        if (!confirm('Send this refund to Finance? The PRN will close automatically when Finance marks it paid.')) return;
        await state.api.post(`admin/procurement/${r.id}/finance`, { purpose: 'refund', return_id: Number(data.returnId) });
        state.api.toast('Refund sent to Finance.');
        return refreshCurrent(true);
      }
      if (name === 'sync-refund-finance') {
        await state.api.post(`admin/procurement/${r.id}/finance/${Number(data.financeLinkId)}/sync`, {});
        state.api.toast('Finance refund status refreshed.');
        return refreshCurrent(true);
      }
      if (name === 'settle-refund') {
        if (!amsFallbackOk(r) || financeUnknown(r) || hasFinance(r)) {
          state.api.toast(financeUnknown(r)
            ? ((r.actions && r.actions.finance_capability_message) || 'Could not verify Finance subscription. Retry shortly.')
            : (hasFinance(r)
              ? 'Finance owns this refund. Send to Finance, then use Refresh.'
              : 'Refund settlement is not available.'), true);
          return;
        }
        if (!confirm('Record this refund as completed? You can close the PRN afterwards.')) return;
        await state.api.post(`admin/procurement/${r.id}/returns/${Number(data.returnId)}/settle-refund`, {});
        state.api.toast('Refund completed. Close the PRN to archive it.');
        return refreshCurrent(true);
      }
      if (name === 'close-prn') {
        if (!confirm('Close this PRN and archive it on the purchase?')) return;
        await state.api.post(`admin/procurement/${r.id}/returns/${Number(data.returnId)}/close`, {});
        state.api.toast('PRN closed.');
        return refreshCurrent(true);
      }
      if (name === 'complete-refund-fallback') {
        if (!amsFallbackOk(r) || financeUnknown(r)) {
          state.api.toast(financeUnknown(r)
            ? ((r.actions && r.actions.finance_capability_message) || 'Could not verify Finance subscription. Retry shortly.')
            : 'Finance owns this refund. Use Refresh to sync status.', true);
          return;
        }
        if (!confirm('Mark this refund as completed and close the PRN?')) return;
        await state.api.post(`admin/procurement/${r.id}/returns/${Number(data.returnId)}/refund-finance/${Number(data.financeLinkId)}/complete-fallback`, {});
        state.api.toast('Refund completed.');
        return refreshCurrent(true);
      }
      if (name === 'complete-refund-prn') {
        if (!confirm('Close this PRN after refund completion?')) return;
        await state.api.post(`admin/procurement/${r.id}/returns/${Number(data.returnId)}/complete-refund`, {});
        state.api.toast('PRN closed.');
        return refreshCurrent(true);
      }
      if (name === 'close') return openClose();
    } catch (e) { state.api.toast(e.message || 'Action failed.', true); }
  }

  async function refreshCurrent(refreshList = false) {
    if (refreshList) await loadList(true); else await selectCase(state.selectedId, false);
  }

  function paymentTermsRequireAdvance(terms) {
    const t = String(terms || '').toLowerCase().replace(/\s+/g, ' ');
    if (/100%\s*after\s*(delivery|activation)/.test(t) || /\bnet\s*\d+/.test(t)) return false;
    return /advance/.test(t);
  }

  function bindAdvanceToPaymentTerms(root = document) {
    const terms = root.querySelector('[name="payment_terms"]');
    const advance = root.querySelector('[name="advance_percent"], [name="advance_amount"]');
    if (!terms || !advance) return;
    const wrap = advance.closest('label');
    const sync = () => {
      const need = paymentTermsRequireAdvance(terms.value);
      if (wrap) wrap.hidden = !need;
      if (!need) advance.value = '0';
    };
    terms.addEventListener('change', sync);
    terms.addEventListener('input', sync);
    sync();
  }

  function field(name, label, value = '', opts = {}) {
    const classes = [opts.full ? 'full' : '', opts.className || ''].filter(Boolean).join(' ');
    const full = classes ? ` class="${esc(classes)}"` : '';
    const req = opts.required ? ' required' : '';
    const placeholder = opts.placeholder ? ` placeholder="${esc(opts.placeholder)}"` : '';
    const wrapperAttrs = opts.wrapperAttrs ? ` ${opts.wrapperAttrs}` : '';
    const readonly = opts.readonly ? ' readonly' : '';
    const max = opts.max !== undefined ? ` max="${esc(opts.max)}"` : '';
    if (opts.type === 'textarea') return `<label${full}${wrapperAttrs}>${esc(label)}${opts.help ? `<small>${esc(opts.help)}</small>` : ''}<textarea name="${esc(name)}"${req}${readonly}${placeholder}>${esc(value || '')}</textarea></label>`;
    if (opts.type === 'select') return `<label${full}${wrapperAttrs}>${esc(label)}${opts.help ? `<small>${esc(opts.help)}</small>` : ''}<select name="${esc(name)}"${req}>${(opts.options || []).map((o) => { const x = typeof o === 'string' ? { value: o, label: o } : o; return `<option value="${esc(x.value)}" ${String(x.value) === String(value) ? 'selected' : ''}>${esc(x.label)}</option>`; }).join('')}</select></label>`;
    return `<label${full}${wrapperAttrs}>${esc(label)}${opts.help ? `<small>${esc(opts.help)}</small>` : ''}<input type="${esc(opts.type || 'text')}" name="${esc(name)}" value="${esc(value || '')}"${req}${readonly}${placeholder}${opts.step ? ` step="${esc(opts.step)}"` : ''}${opts.min !== undefined ? ` min="${esc(opts.min)}"` : ''}${max}></label>`;
  }

  function openDialog({ eyebrow = 'Procurement', title: dialogTitle, copy = '', html, submit = 'Save', onSubmit, wide = false }) {
    const d = document.getElementById('ams-prc-dialog');
    document.getElementById('ams-prc-dialog-eyebrow').textContent = eyebrow;
    document.getElementById('ams-prc-dialog-title').textContent = dialogTitle;
    document.getElementById('ams-prc-dialog-copy').textContent = copy;
    document.getElementById('ams-prc-dialog-body').innerHTML = html;
    document.getElementById('ams-prc-dialog-submit').textContent = submit;
    d.classList.toggle('wide', !!wide);
    const shell = document.getElementById('ams-prc-dialog-shell');
    shell.onsubmit = async (e) => {
      e.preventDefault();
      const btn = document.getElementById('ams-prc-dialog-submit');
      btn.disabled = true;
      try { await onSubmit(new FormData(shell)); d.close(); } catch (err) { state.api.toast(err.message || 'Unable to save.', true); } finally { btn.disabled = false; }
    };
    if (typeof d.showModal === 'function') d.showModal(); else d.setAttribute('open', 'open');
    state.api.icons();
    bindAdvanceToPaymentTerms(d);
    return d;
  }

  function optionsFor(type = 'physical') {
    return type === 'digital'
      ? (state.meta?.digital_categories || [])
      : (state.meta?.physical_categories || []);
  }

  function requirementTypeFields(type, existing = null) {
    const physical = type === 'physical';
    if (physical) {
      return `<div class="ams-prc-form ams-prc-type-fields-inner">
        <div class="full ams-prc-form-section-head"><div><strong>Physical asset details</strong><small>Define exactly what must be sourced and delivered.</small></div><span class="ams-prc-status info">Physical</span></div>
        ${field('subcategory','Subcategory',existing?.subcategory || '',{placeholder:'e.g. Business laptop, Access point, Office chair'})}
        ${field('manufacturer','Brand / manufacturer',existing?.manufacturer || '',{placeholder:'e.g. Dell, Cisco, Godrej'})}
        ${field('model_name','Model / part number',existing?.model_name || '',{placeholder:'Model, SKU or part number'})}
        ${field('quantity','Quantity',existing?.quantity || 1,{type:'number',min:1,required:true})}
        ${field('sourcing_method','Sourcing method','competitive_rfq',{type:'select',required:true,options:[{value:'competitive_rfq',label:'Competitive RFQ'}]})}
        ${field('billing_entity','Billing entity / company name',existing?.billing_entity || '',{placeholder:'Entity shown on RFQ / PO'})}
        ${field('delivery_contact','Delivery contact',existing?.delivery_contact || '',{placeholder:'Name / phone or receiving desk'})}
        ${field('delivery_address','Delivery address',existing?.delivery_address || '',{type:'textarea',full:true,required:true,help:'Required for the RFQ and copied to the purchase order.'})}
        ${field('specifications','Technical specifications / scope',existing?.specifications || '',{type:'textarea',full:true,required:true,placeholder:'Processor, RAM, dimensions, standards, included accessories, installation requirements, acceptable equivalents…'})}
      </div>`;
    }

    const licenseModels = [
      { value: '', label: 'Select license model…' },
      'Named user', 'Concurrent user', 'Per device', 'Per site / enterprise',
      'Usage / consumption based', 'Perpetual license', 'Other'
    ];
    return `<div class="ams-prc-form ams-prc-type-fields-inner">
      <div class="full ams-prc-form-section-head"><div><strong>Digital asset details</strong><small>Define the subscription, license or service to purchase and activate.</small></div><span class="ams-prc-status info">Digital</span></div>
      ${field('manufacturer','Publisher / provider',existing?.manufacturer || '',{placeholder:'e.g. Microsoft, Adobe, OpenAI, AWS'})}
      ${field('digital_plan_name','Plan / tier',existing?.digital_plan_name || '',{required:true,placeholder:'e.g. Business, Enterprise, Pro'})}
      ${field('digital_admin_email','Admin / billing mailbox',existing?.digital_admin_email || '',{type:'email',required:true,placeholder:'subscriptions@company.com'})}
      ${field('subcategory','License model',existing?.subcategory || '',{type:'select',options:licenseModels})}
      ${field('model_name','Edition / version',existing?.model_name || '',{placeholder:'Optional edition or version'})}
      ${field('seat_count','Seats / licenses',existing?.seat_count || 1,{type:'number',min:1,required:true})}
      ${field('digital_billing_cycle','Billing cycle',existing?.digital_billing_cycle || '',{type:'select',required:true,options:[{value:'',label:'Select billing cycle…'},'Monthly','Quarterly','Annual','Multi-year','One-time / perpetual']})}
      ${field('digital_renewal_date','Expected plan end date',existing?.digital_renewal_date || '',{type:'date',help:'Required for renewable plans so Finance can review the intended subscription term. Leave blank only for one-time / perpetual licenses.'})}
      ${field('billing_entity','Billing entity / company name',existing?.billing_entity || '',{placeholder:'Entity used for subscription billing'})}
      ${field('specifications','License / service requirements',existing?.specifications || '',{type:'textarea',full:true,required:true,placeholder:'Required features, data region, support level, integrations, security/compliance needs, seat type, storage or usage requirements…'})}
      <label class="full ams-prc-checkbox"><input type="checkbox" name="auto_renew" value="1" ${Number(existing?.auto_renew || 0) ? 'checked' : ''}><span>Auto-renew this subscription when the term ends</span></label>
      <div class="full ams-prc-help">This request goes directly to Finance. Digital Assets never use vendors, RFQs, quotations, purchase orders, GRNs or PRNs. For one-time/perpetual licenses, auto-renew is ignored.</div>
    </div>`;
  }

  function openRequirement(existing = null) {
    const isEdit = !!existing;
    const initialType = existing?.asset_type || state.filters.asset_type || 'physical';
    const categoryOptions = optionsFor(initialType);
    const html = `<div class="ams-prc-form" id="ams-prc-requirement-form">
      <input type="hidden" name="asset_type" value="${esc(initialType)}">
      <div class="full ams-prc-help"><strong>${initialType === 'digital' ? 'Digital asset procurement' : 'Physical asset procurement'}</strong><br>${initialType === 'digital' ? 'Capture the subscription, plan, seats, billing cycle, renewal behavior and business requirement before Finance review.' : 'Capture only the physical asset, delivery and technical requirements.'}</div>

      <div class="full ams-prc-form-section-head"><div><strong>Requirement</strong><small>Core information shared by the procurement case.</small></div></div>
      ${field('product_name', initialType === 'digital' ? 'Product / service name' : 'Asset / product name', existing?.product_name || '', {required:true})}
      ${field('category','Category',existing?.category || categoryOptions[0] || '',{type:'select',required:true,options:categoryOptions})}
      ${field('currency','Currency',existing?.currency || 'INR',{type:'select',required:true,options:state.meta?.currencies || ['INR']})}
      ${field('budget_amount',initialType === 'digital' ? 'Expected plan amount' : 'Budget estimate',existing?.budget_amount || '',{type:'number',step:'0.01',min:initialType === 'digital' ? 0.01 : 0,required:initialType === 'digital',placeholder:initialType === 'digital' ? 'Amount Finance should approve' : 'Optional estimated budget'})}
      ${field('required_by',initialType === 'digital' ? 'Required / activation by' : 'Required by',existing?.required_by || '',{type:'date'})}
      ${field('business_reason','Business justification',existing?.business_reason || '',{type:'textarea',full:true,placeholder:'Why this asset is required, intended use, urgency and business impact.'})}

      <div class="full ams-prc-divider"></div>
      <div class="full" id="ams-prc-type-fields">${requirementTypeFields(initialType, existing)}</div>
    </div>`;

    const d = openDialog({
      title: isEdit ? `Edit ${initialType} procurement` : `New ${initialType} procurement`,
      copy: initialType === 'digital' ? 'Define the software, subscription plan, licenses and commercial requirements.' : 'Define the physical asset, delivery requirements and technical specifications.',
      html,
      submit: isEdit ? 'Save changes' : 'Create procurement',
      wide: true,
      onSubmit: async (fd) => {
        const obj = Object.fromEntries(fd.entries());
        obj.asset_type = initialType;
        if (initialType === 'physical') {
          obj.seat_count = 0;
          obj.digital_plan_name = '';
          obj.digital_billing_cycle = '';
          obj.digital_renewal_date = '';
          obj.auto_renew = 0;
        } else {
          obj.quantity = 1;
          obj.auto_renew = fd.has('auto_renew') ? 1 : 0;
        }
        const res = isEdit
          ? await state.api.post(`admin/procurement/${existing.id}`, obj)
          : await state.api.post('admin/procurement', obj);
        state.api.toast(isEdit ? 'Requirement updated.' : 'Procurement created.');
        state.selectedId = Number(res.id);
        await loadList(true);
      }
    });

    const form = d.querySelector('#ams-prc-requirement-form');
    if (!form) return;

    const syncType = (type) => {
      const t = type === 'digital' ? 'digital' : 'physical';
      const category = form.querySelector('[name="category"]');
      const previousCategory = category?.value || '';
      if (category) {
        const options = optionsFor(t);
        category.innerHTML = options.map((x) => `<option value="${esc(x)}">${esc(x)}</option>`).join('');
        if (options.includes(previousCategory)) category.value = previousCategory;
      }
      const productLabel = form.querySelector('[name="product_name"]')?.closest('label');
      if (productLabel) productLabel.childNodes[0].nodeValue = t === 'digital' ? 'Product / service name' : 'Asset / product name';
      const requiredLabel = form.querySelector('[name="required_by"]')?.closest('label');
      if (requiredLabel) requiredLabel.childNodes[0].nodeValue = t === 'digital' ? 'Required / activation by' : 'Required by';
      const target = form.querySelector('#ams-prc-type-fields');
      if (target) target.innerHTML = requirementTypeFields(t, isEdit ? existing : null);
      state.api.icons();
    };

    syncType(initialType);

    const dialogBody = d.querySelector('.ams-prc-dialog-body');
    if (dialogBody) dialogBody.scrollTop = 0;
  }

  function openVendor() {
    if (!state.current) return;
    openDialog({ title: 'Add vendor to this procurement', copy: 'This vendor is created and attached only to the active procurement. It is not offered for reuse in another case.', html: `<div class="ams-prc-form"><div class="full ams-prc-help">Procurement: <strong>${esc(state.current.procurement_no)}</strong> · ${esc(state.current.product_name)}</div>${field('name','Vendor / company name','',{required:true})}${field('email','RFQ email','',{type:'email',required:true})}${field('contact_person','Contact person')}${field('phone','Phone')}${field('tax_id','GST / Tax ID')}${field('bank_reference','Vendor bank / payment details','',{help:'Payment details supplied by this vendor for this procurement.'})}${field('address','Vendor address','',{type:'textarea',full:true})}</div>`, submit: 'Add vendor to case', onSubmit: async (fd) => { await state.api.post(`admin/procurement/${state.current.id}/vendors/create`, Object.fromEntries(fd.entries())); state.api.toast('Vendor added to this procurement only.'); await refreshCurrent(true); } });
  }

  function openRfq() {
    openDialog({ title: 'Send RFQ to vendors', copy: 'Each vendor receives a professional email with delivery details and a secure quotation form.', html: `<div class="ams-prc-form">${field('response_deadline','Quotation deadline','',{type:'date',required:true})}${field('rfq_terms','RFQ terms / special instructions','',{type:'textarea',full:true,placeholder:'Quotation validity, delivery expectations, taxes, warranty and return requirements…'})}<div class="full ams-prc-help">Delivery address: <strong>${esc(state.current.delivery_address || 'Not set')}</strong></div></div>`, submit: 'Send RFQ', onSubmit: async (fd) => { await state.api.post(`admin/procurement/${state.current.id}/rfq/send`, Object.fromEntries(fd.entries())); state.api.toast('RFQ emails sent.'); await refreshCurrent(true); } });
  }

  function openQuotation() {
    const vendors = state.current.vendors || [];
    if (!vendors.length) { state.api.toast('Add vendors before recording a quotation.', true); return; }
    const html = `<div class="ams-prc-form">
      ${field('vendor_id','Vendor',vendors[0]?.vendor_id || '',{type:'select',required:true,options:vendors.map((v)=>({value:v.vendor_id,label:`${v.name} · ${v.email}`}))})}
      ${field('vendor_quotation_ref','Vendor quotation reference')}
      ${field('quantity_quoted',state.current.asset_type==='digital'?'Seats quoted':'Quantity quoted',state.current.asset_type==='digital'?state.current.seat_count:state.current.quantity,{type:'number',min:1,required:true})}
      ${field('unit_price','Unit / seat price','',{type:'number',step:'0.01',min:0,required:true})}
      ${field('discount_amount','Discount','0',{type:'number',step:'0.01',min:0})}${field('tax_amount','Tax / GST','0',{type:'number',step:'0.01',min:0})}
      ${field('freight_amount','Freight / delivery','0',{type:'number',step:'0.01',min:0})}${field('delivery_days','Delivery / activation days','',{type:'number',min:0})}
      ${field('payment_terms','Payment terms','',{type:'select',options:[{value:'',label:'Select…'},...(state.meta?.payment_terms || [])]})}${field('advance_percent','Advance %','0',{type:'number',step:'0.01',min:0})}
      ${field('warranty_months','Warranty / support months','12',{type:'number',min:0})}${field('valid_until','Valid until','',{type:'date'})}
      ${field('warranty_terms','Warranty / support terms','',{type:'textarea',full:true})}${field('return_policy','Return / cancellation / refund policy','',{type:'textarea',full:true})}${field('replacement_policy','Replacement / service policy','',{type:'textarea',full:true})}
      <label class="full">Quotation document<input type="file" name="quotation_file" accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx"></label>
      ${field('notes','Notes','',{type:'textarea',full:true})}
    </div>`;
    openDialog({ title: 'Record vendor quotation / offer', copy: state.current.sourcing_method === 'direct_vendor' ? 'For direct digital or direct vendor purchases, capture the commercial offer here.' : 'Use this for quotations received outside the secure vendor form.', html, submit: 'Save quotation', onSubmit: async (fd) => { await state.api.postForm(`admin/procurement/${state.current.id}/quotations`, fd); state.api.toast('Quotation saved.'); await refreshCurrent(true); } });
  }

  function openFinance() {
    const r = state.current;
    const fin = hasFinance(r);
    if (r.asset_type === 'digital') {
      const amount = Number(r.budget_amount || 0);
      const html = `<div class="ams-prc-form">
        <input type="hidden" name="purpose" value="digital_purchase">
        <div class="full ams-prc-review-card">
          <div class="ams-prc-item-head"><div><strong>${esc(r.product_name)}</strong><small>${esc(r.category)} · ${Number(r.seat_count || 1)} seat(s)</small></div>${typeBadge('digital')}</div>
          <dl class="ams-prc-definition compact">
            <div><dt>Plan / tier</dt><dd>${esc(val(r.digital_plan_name))}</dd></div>
            <div><dt>Billing cycle</dt><dd>${esc(val(r.digital_billing_cycle))}</dd></div>
            <div><dt>Plan end date</dt><dd>${esc(date(r.digital_renewal_date))}</dd></div>
            <div><dt>Auto-renew</dt><dd>${Number(r.auto_renew) ? 'Enabled' : 'Disabled'}</dd></div>
          </dl>
        </div>
        ${field('amount','Expected plan amount',amount,{type:'number',step:'0.01',min:0.01,required:true,readonly:true})}
        ${field('note', fin ? 'Note to Finance' : 'Confirmation note','',{type:'textarea',full:true,placeholder: fin ? 'Approval context, urgency, budget owner or other information Finance should review…' : 'Optional note for this confirmation…'})}
        <div class="full ams-prc-help">${fin
          ? 'Finance receives the Digital Asset details and amount only. No vendor, RFQ, quotation, PO, GRN or PRN is created. After approval, the payment receipt will be returned to this same Finance request.'
          : 'Finance is not connected. Confirm this procurement, then attach the bill and store it. No vendor, RFQ, quotation, PO, GRN or PRN is created.'}</div>
      </div>`;
      openDialog({
        eyebrow: fin ? 'Digital Asset · Finance approval' : 'Digital Asset · Confirm',
        title: fin ? 'Send Digital Asset request to Finance' : 'Confirm procurement',
        copy: fin ? 'Review the complete plan request before submitting it for approval.' : 'Step 2 of 3: Confirm. Next you will attach the bill and store it.',
        html,
        submit: fin ? 'Send request to Finance' : 'Confirm',
        onSubmit: async (fd) => {
          await state.api.post(`admin/procurement/${r.id}/finance`, Object.fromEntries(fd.entries()));
          state.api.toast(fin ? 'Digital Asset request sent to Finance.' : 'Confirmed. Attach the bill and store it next.');
          await refreshCurrent(true);
        },
        wide: true,
      });
      return;
    }
    const purpose = 'quote_approval';
    const amount = r.approved_amount;
    const selected = (r.quotations || []).find((q) => Number(q.is_selected) === 1);
    const selectedDocs = selected?.documents || [];
    const quotePreview = selected ? `<div class="full ams-prc-review-card"><div class="ams-prc-item-head"><div><strong>Selected quotation · ${esc(selected.vendor_name || 'Vendor')}</strong><small>${esc(selected.vendor_quotation_ref || selected.quotation_no || '')} · ${money(selected.total_amount, selected.currency)}</small></div>${chip('selected', 'success')}</div><dl class="ams-prc-definition compact"><div><dt>Payment</dt><dd>${esc(val(selected.payment_terms))}</dd></div><div><dt>Advance</dt><dd>${money(selected.advance_amount, selected.currency)}</dd></div><div><dt>Delivery</dt><dd>${selected.delivery_days ? `${Number(selected.delivery_days)} days` : '—'}</dd></div><div><dt>Warranty</dt><dd>${Number(selected.warranty_months || 0)} months</dd></div></dl><div class="ams-prc-item-actions">${selectedDocs.length ? selectedDocs.map((doc, i) => `<a class="ams-btn ams-btn-secondary ams-btn-sm" target="_blank" rel="noopener" href="${esc(state.api.authUrl(doc.download_url))}"><span data-icon="paperclip"></span>${esc(doc.file_name || `Vendor file ${i + 1}`)}</a>`).join('') : '<small>No vendor attachment was submitted with this quotation.</small>'}</div><div class="ams-prc-help"><strong>${selectedDocs.length} vendor file${selectedDocs.length === 1 ? '' : 's'}</strong> ${fin ? 'will be attached to the ERP Finance request together with the full selected quotation snapshot.' : 'will stay on this Asset Management case with the selected quotation.'}</div></div>` : '';
    const html = `<div class="ams-prc-form">${quotePreview}<input type="hidden" name="purpose" value="${purpose}">${field('amount', 'Quotation amount', amount, { type: 'number', step: '0.01', min: 0, required: true, readonly: true })}${field('note', fin ? 'Selection justification / note to Finance' : 'Confirmation note', '', { type: 'textarea', full: true, placeholder: 'Why this quotation was selected…' })}<div class="full ams-prc-help">${fin ? 'Finance approves this quotation first. After PO acceptance and payment, each payment receipt is returned to this same Finance request.' : 'Finance is not connected. Confirm this quotation, then attach the bill and store it.'}</div></div>`;
    openDialog({
      title: fin ? 'Send quotation for approval' : 'Confirm procurement',
      copy: fin
        ? 'Finance receives the selected quotation, full commercial snapshot and its vendor files.'
        : 'Step 2 of 3: Confirm. Next you will attach the bill and store it.',
      html,
      submit: fin ? 'Send for approval' : 'Confirm',
      onSubmit: async (fd) => {
        const obj = Object.fromEntries(fd.entries());
        await state.api.post(`admin/procurement/${r.id}/finance`, obj);
        state.api.toast(fin ? 'Quotation approval request created.' : 'Confirmed. Attach the bill and store it next.');
        await refreshCurrent(true);
      },
    });
  }

  function openPayment() {
    const r=state.current, po=r.purchase_order;
    if(!po || po.vendor_accept_status!=='accepted'){state.api.toast('Vendor acceptance is required before recording payment.',true);return;}
    const advance=paymentTermsRequireAdvance(po.payment_terms)&&Math.min(Number(po.advance_amount||0),Number(r.outstanding_amount||0));
    openDialog({title:'Record completed PO payment',copy:copy('Upload the payment receipt after the payment is completed. The receipt is tagged to the PO and returned to the same Finance quotation-approval request.','Upload the payment receipt after the payment is completed. The receipt is tagged to the PO and stored in Asset Management.',r),html:`<div class="ams-prc-form">${field('payment_type','Payment type',advance>0&&!(r.payments||[]).length?'advance':'final',{type:'select',required:true,options:[{value:'advance',label:'Advance payment'},{value:'partial',label:'Partial payment'},{value:'final',label:'Final / balance payment'}]})}${field('amount','Amount',advance>0&&!(r.payments||[]).length?advance:r.outstanding_amount,{type:'number',step:'0.01',min:0.01,required:true})}${field('payment_date','Payment date',new Date().toISOString().slice(0,10),{type:'date',required:true})}${field('payment_method','Payment method','',{placeholder:'Bank transfer / UPI / cheque'})}${field('payment_reference','Transaction / payment reference','',{required:true})}${field('notes','Communication / payment notes','',{type:'textarea',full:true})}<label class="full">Payment receipt <small>${esc(copy('Mandatory — returned to Finance with this payment','Mandatory — stored in Asset Management',r))}</small><input type="file" name="receipt_file" required accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx"></label><div class="full ams-prc-help">${esc(copy('Updates the PO payment register and sends the receipt to the approved quotation Finance request (same pattern as Digital Asset activation).','Updates the PO payment register and stores the receipt on this procurement case.',r))}</div></div>`,submit:copy('Record payment & send receipt to Finance','Record payment & store receipt',r),onSubmit:async(fd)=>{await state.api.postForm(`admin/procurement/${r.id}/payments`,fd);state.api.toast(copy('Payment recorded and receipt returned to Finance.','Payment recorded and receipt stored.',r));await refreshCurrent(true);}});
  }

  function openPo() {
    const p = state.current.purchase_order; if (!p) { state.api.toast('Create the PO first.', true); return; }
    openDialog({ title: 'Prepare purchase order', copy: 'Review commercial, return and replacement terms and enter only the company bank reference appropriate to disclose on this PO.', html: `<div class="ams-prc-form">${field('billing_entity','Billing entity',p.billing_entity||state.current.billing_entity||'',{required:true})}${field('payment_terms','Payment terms',p.payment_terms||'',{required:true})}${field('advance_amount','Advance amount',p.advance_amount||0,{type:'number',step:'0.01',min:0})}${field('company_bank_name','Payment bank name',p.company_bank_name||'')}${field('company_account_masked','Masked account / payment reference',p.company_account_masked||'',{placeholder:'e.g. **** 4821'})}${field('delivery_address','Delivery address',p.delivery_address||state.current.delivery_address||'',{type:'textarea',full:true})}${field('return_terms','Return terms shown on PO',p.return_terms||'',{type:'textarea',full:true})}${field('replacement_terms','Replacement commitment shown on PO',p.replacement_terms||'',{type:'textarea',full:true,help:'This wording becomes an available commercial basis when a PRN is raised.'})}${field('payment_instructions','Payment instructions shown on PO',p.payment_instructions||'',{type:'textarea',full:true})}<div class="full ams-prc-help">Do not expose internal online-banking credentials, full secret account credentials or unnecessary sensitive Finance information.</div></div>`, submit: 'Save PO', onSubmit: async (fd) => { await state.api.post(`admin/procurement/${state.current.id}/po`,Object.fromEntries(fd.entries())); state.api.toast('PO updated.'); await refreshCurrent(true); } });
  }

  function openGrn() {
    const r=state.current; openDialog({ title:'Create Goods Receipt Note (GRN)', copy:'Record what physically arrived. Partial delivery and rejected/damaged quantities are supported.', html:`<div class="ams-prc-form">${field('delivery_date','Delivery date',new Date().toISOString().slice(0,10),{type:'date',required:true})}${field('delivery_challan_no','Delivery challan no.')}${field('received_qty','Received quantity',Math.max(1,Number(r.quantity||1)-Number(r.received_qty||0)),{type:'number',min:1,required:true})}${field('accepted_qty','Accepted quantity',Math.max(1,Number(r.quantity||1)-Number(r.received_qty||0)),{type:'number',min:0,required:true})}${field('rejected_qty','Rejected / damaged quantity','0',{type:'number',min:0})}${field('received_by','Received by',state.api.cfg?.userName||'')}${field('invoice_no','Invoice number')}${field('invoice_amount','Invoice amount','',{type:'number',step:'0.01',min:0})}<label>Invoice file<input type="file" name="invoice_file" accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx"></label><label>Delivery challan<input type="file" name="challan_file" accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx"></label>${field('replacement_terms','Replacement / DOA terms stated on invoice','',{type:'textarea',full:true,help:'Optional. Record the exact invoice wording so it can be selected as the commercial basis of a PRN.'})}${field('condition_notes','Inspection / condition notes','',{type:'textarea',full:true})}</div>`, submit:'Create GRN', onSubmit:async(fd)=>{await state.api.postForm(`admin/procurement/${r.id}/grn`,fd);state.api.toast('GRN created.');await refreshCurrent(true);}});
  }

  function openActivation() {
    const r=state.current; openDialog({ title: copy('Upload receipt & activate digital asset','Attach bill and store',r), copy:copy('After Finance approval, complete the subscription, attach only its payment receipt, and record the active plan dates.','Step 3 of 3: Attach the bill and store it, then record the active plan dates.',r), html:`<div class="ams-prc-form">${field('plan_name','Plan / tier',r.digital_plan_name||'',{required:true})}${field('seat_count','Seats / licenses',r.seat_count||1,{type:'number',min:1,required:true})}${field('subscription_ref','Subscription / license reference','',{required:true})}${field('admin_email','Admin / billing account email','',{type:'email',required:true})}${field('billing_cycle','Billing cycle',r.digital_billing_cycle||'',{type:'select',required:true,options:['Monthly','Quarterly','Annual','Multi-year','One-time / perpetual']})}${field('start_date','Plan start date',new Date().toISOString().slice(0,10),{type:'date',required:true})}${field('renewal_date','Plan end / renewal due date','',{type:'date',help:'Required unless the license is one-time / perpetual.'})}${field('payment_amount','Receipt amount',r.approved_amount||0,{type:'number',step:'0.01',min:0,required:true})}<label class="full">${esc(copy('Payment receipt','Bill / invoice',r))} <small>${esc(copy('Mandatory evidence sent back to Finance','Mandatory — stored in Asset Management',r))}</small><input type="file" name="receipt_file" accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx" required></label><label class="ams-prc-checkbox"><input type="checkbox" name="auto_renew" value="1" ${Number(r.auto_renew||0)?'checked':''}><span>Auto-renew enabled</span></label></div>`, submit:copy('Upload receipt & activate','Attach bill and store',r), onSubmit:async(fd)=>{await state.api.postForm(`admin/procurement/${r.id}/digital/activate`,fd);state.api.toast(copy('Payment receipt saved and digital asset activated.','Bill stored and digital asset activated.',r));await refreshCurrent(true);}});
  }

  function openDocument(preset={}) {
    const r=state.current; const types=r.asset_type==='digital'
      ? ['payment_receipt']
      : ['invoice','advance_invoice','payment_receipt','purchase_order','vendor_acknowledgement','delivery_challan','grn','quotation','credit_note','refund_receipt','prn_evidence','return_dispatch_proof','replacement_invoice','replacement_challan','replacement_inspection','warranty_document','return_document','other'];
    openDialog({ title:r.asset_type==='digital'?'Upload payment receipt':'Upload procurement document', copy:r.asset_type==='digital'?'The payment receipt is the only document used in Digital procurement. License and subscription records belong to Digital Asset registration or tracking.':'Documents remain tagged to the procurement and can be linked to its PO, GRN or return.', html:`<div class="ams-prc-form">${field('doc_type','Document type',preset.doc_type||(r.asset_type==='digital'?'payment_receipt':'other'),{type:'select',options:types})}<input type="hidden" name="po_id" value="${Number(preset.po_id||r.purchase_order?.id||0)}"><input type="hidden" name="return_id" value="${Number(preset.return_id||0)}"><label class="full">File<input type="file" name="file" required accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx"></label></div>`, submit:'Upload document', onSubmit:async(fd)=>{await state.api.postForm(`admin/procurement/${r.id}/documents`,fd);state.api.toast('Document uploaded.');await refreshCurrent();}});
  }

  function openWarranty() {
    const r=state.current; openDialog({ title:'Add warranty coverage / claim', copy:'Store structured coverage or claim details and tag supporting documents.', html:`<div class="ams-prc-form">${field('record_type','Record type','coverage',{type:'select',options:[{value:'coverage',label:'Warranty coverage'},{value:'claim',label:'Warranty claim'}]})}${field('warranty_type','Warranty type',(state.meta?.warranty_types||[])[0]||'',{type:'select',options:state.meta?.warranty_types||[]})}${field('provider','Provider / service centre')}${field('claim_reference','Claim reference')}${field('start_date','Start date','',{type:'date'})}${field('end_date','End date','',{type:'date'})}${field('claim_status','Claim status','',{type:'select',options:[{value:'',label:'Not applicable'},'Open','Approved','Repairing','Replaced','Rejected','Closed']})}${field('coverage','Coverage details','',{type:'textarea',full:true})}${field('notes','Notes','',{type:'textarea',full:true})}<label class="full">Warranty / claim document<input type="file" name="file" accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx"></label></div>`, submit:'Save warranty record', onSubmit:async(fd)=>{await state.api.postForm(`admin/procurement/${r.id}/warranty`,fd);state.api.toast('Warranty record saved.');await refreshCurrent();}});
  }

  function openPrn(preferredGrnId = 0) {
    const r = state.current;
    if (!r) { state.api.toast('Select a physical purchase with an original GRN first.', true); return; }
    if (r.asset_type !== 'physical') { state.api.toast('Purchase Return Notes apply only to physical assets.', true); return; }
    if (!r.purchase_order || r.purchase_order.vendor_accept_status !== 'accepted') { state.api.toast('An accepted PO is required before a PRN can be created.', true); return; }
    const grns = (r.grns || []).filter((g) => (g.grn_type || 'purchase') === 'purchase' && Number(g.returnable_qty || 0) > 0);
    if (!grns.length) { state.api.toast('No original GRN has remaining returnable quantity.', true); return; }
    const initialGrn = grns.find((g) => Number(g.id) === Number(preferredGrnId)) || grns[0];
    const po = r.purchase_order;
    const defaultDue = (() => {
      const d = new Date();
      d.setDate(d.getDate() + 14);
      return d.toISOString().slice(0, 10);
    })();
    const html = `<div class="ams-prc-form" id="ams-prc-prn-form">
      <div class="full ams-prc-help"><strong>${esc(r.procurement_no)} · ${esc(po.po_no)}</strong><br>Return against an accepted PO and original GRN. The vendor is emailed immediately after create.</div>
      ${field('grn_id','Original GRN',initialGrn.id,{type:'select',required:true,options:grns.map((g)=>({value:g.id,label:`${g.grn_no} · ${Number(g.returnable_qty || 0)} returnable${g.invoice_no ? ` · Inv ${g.invoice_no}` : ''}`}))})}
      ${field('quantity','Quantity to return',1,{type:'number',min:1,max:Math.max(1,Number(initialGrn.returnable_qty || 1)),required:true,help:`Max on selected GRN: ${Number(initialGrn.returnable_qty || 0)}`})}
      ${field('resolution','Resolution','replacement',{type:'select',required:true,options:state.meta?.return_resolutions || []})}
      ${field('reason_code','Reason',(state.meta?.prn_reason_codes||[])[0]?.value||'damaged_in_transit',{type:'select',required:true,options:state.meta?.prn_reason_codes || []})}
      ${field('condition_status','Condition',(state.meta?.prn_condition_statuses||[])[0]?.value||'damaged',{type:'select',required:true,options:state.meta?.prn_condition_statuses || []})}
      ${field('prn_date','PRN date',new Date().toISOString().slice(0,10),{type:'date',required:true})}
      ${field('replacement_due_date','Replace by',defaultDue,{type:'date',required:true,className:'ams-prc-conditional',wrapperAttrs:'data-prn-replacement'})}
      ${field('refund_amount','Refund amount',Number(r.approved_amount||po.amount||0)>0?Number(r.approved_amount||po.amount||0):'',{type:'number',step:'0.01',min:0.01,className:'ams-prc-conditional',wrapperAttrs:'data-prn-refund'})}
      ${field('reason','Details','',{type:'textarea',full:true,required:true,placeholder:'Short description of defect, damage, wrong item, or other reason.'})}
      <label class="full">Evidence <small>Optional photos or inspection report</small><input type="file" name="evidence_file" accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx"></label>
      <input type="hidden" name="commercial_reference_type" value="purchase_order">
    </div>`;
    const d = openDialog({
      eyebrow: 'Purchase return',
      title: 'Create Purchase Return Note',
      copy: 'Only the fields needed to start a professional return. PO terms are applied automatically.',
      html,
      submit: 'Create & email vendor',
      wide: true,
      onSubmit: async (fd) => {
        await state.api.postForm(`admin/procurement/${r.id}/returns`, fd);
        state.api.toast('PRN created and sent to vendor.');
        await refreshCurrent(true);
      },
    });
    const form = d.querySelector('#ams-prc-prn-form');
    const grnEl = form?.querySelector('[name="grn_id"]');
    const qtyEl = form?.querySelector('[name="quantity"]');
    const resolutionEl = form?.querySelector('[name="resolution"]');
    const dueEl = form?.querySelector('[name="replacement_due_date"]');
    const refundEl = form?.querySelector('[name="refund_amount"]');
    const selectedGrn = () => grns.find((g) => Number(g.id) === Number(grnEl?.value)) || initialGrn;
    const syncQuantity = () => {
      const g = selectedGrn();
      const available = Number(g.returnable_qty || 0);
      if (qtyEl) {
        qtyEl.max = String(Math.max(0, available));
        qtyEl.value = String(Math.max(1, Math.min(Number(qtyEl.value || 1), available || 1)));
      }
      const help = qtyEl?.parentElement?.querySelector('small');
      if (help) help.textContent = `Max on selected GRN: ${available}`;
    };
    const syncResolution = () => {
      const resolution = resolutionEl?.value || 'replacement';
      form?.querySelectorAll('[data-prn-replacement]').forEach((el) => { el.hidden = resolution !== 'replacement'; });
      form?.querySelectorAll('[data-prn-refund]').forEach((el) => { el.hidden = resolution !== 'refund'; });
      if (dueEl) dueEl.required = resolution === 'replacement';
      if (refundEl) refundEl.required = resolution === 'refund';
    };
    grnEl?.addEventListener('change', syncQuantity);
    resolutionEl?.addEventListener('change', syncResolution);
    syncQuantity();
    syncResolution();
  }

  function openReturnedGoods(id) {
    const r = state.current;
    const row = (r?.returns || []).find((x) => Number(x.id) === Number(id));
    if (!row) {
      state.api.toast('Purchase Return Note not found.', true);
      return;
    }
    if (String(row.status || '') !== 'vendor_accepted') {
      state.api.toast('Vendor must accept the PRN before goods can be recorded as returned.', true);
      return;
    }

    openDialog({
      eyebrow: 'Purchase return',
      title: `Record goods returned · ${row.return_no}`,
      copy: `Confirm ${Number(row.quantity || 0)} unit(s) were collected by or returned to the vendor.`,
      html: `<div class="ams-prc-form">
        ${field('dispatch_date','Return / pickup date',new Date().toISOString().slice(0,10),{type:'date',required:true})}
        ${field('dispatch_reference','Challan / tracking / pickup ref','',{required:true})}
        ${field('dispatch_method','Method','Vendor pickup',{placeholder:'Vendor pickup / courier / drop-off'})}
        <label class="full">Return proof <small>Required — challan, courier receipt, or pickup acknowledgement</small>
          <input type="file" name="return_proof" accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx" required>
        </label>
        ${field('notes','Notes','',{type:'textarea',full:true})}
      </div>`,
      submit: 'Confirm goods returned',
      onSubmit: async (fd) => {
        await state.api.postForm(`admin/procurement/${r.id}/returns/${id}/returned-goods`, fd);
        state.api.toast('Goods returned recorded.');
        await refreshCurrent(true);
      },
    });
  }

  function openReplacementGrn(id) {
    const r = state.current;
    const row = (r.returns || []).find((x) => Number(x.id) === Number(id));
    if (!row) return;
    const remaining = Number(row.replacement_outstanding_qty || 0);
    if (remaining <= 0) {
      state.api.toast('Full replacement quantity already accepted.', true);
      return;
    }
    openDialog({
      eyebrow: 'Replacement receipt',
      title: `Receive replacement · ${row.return_no}`,
      copy: `Outstanding replacement quantity: ${remaining}.`,
      html: `<div class="ams-prc-form">
        ${field('delivery_date','Delivery date',new Date().toISOString().slice(0,10),{type:'date',required:true})}
        ${field('received_qty','Received',remaining,{type:'number',min:1,max:remaining,required:true})}
        ${field('accepted_qty','Accepted',remaining,{type:'number',min:0,max:remaining,required:true})}
        ${field('rejected_qty','Rejected','0',{type:'number',min:0,max:remaining})}
        ${field('received_by','Received by',state.api.cfg?.userName||'')}
        ${field('delivery_challan_no','Challan no.')}
        <label>Challan / packing slip<input type="file" name="challan_file" accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx"></label>
        ${field('condition_notes','Inspection notes','',{type:'textarea',full:true,required:true})}
      </div>`,
      submit: 'Record replacement GRN',
      onSubmit: async (fd) => {
        await state.api.postForm(`admin/procurement/${r.id}/returns/${id}/replacement-grn`, fd);
        state.api.toast('Replacement received.');
        await refreshCurrent(true);
      },
    });
  }

  function openClose() {
    openDialog({ title:'Close procurement', copy:'Use this for cancelled procurement, Finance rejection that will not be resubmitted, or vendor rejection where no alternate source is chosen.', html:`<div class="ams-prc-form">${field('reason','Closure reason','',{type:'textarea',full:true,required:true})}</div>`, submit:'Close procurement', onSubmit:async(fd)=>{await state.api.post(`admin/procurement/${state.current.id}/close`,Object.fromEntries(fd.entries()));state.api.toast('Procurement closed.');await refreshCurrent(true);}});
  }

  window.AMSProcurement = { init };
})();
