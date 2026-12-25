/**
 * Automatic Maintenance board — physical assets only.
 *
 * Flow:
 *   Start Maintenance (select In Warranty | Paid Service)
 *   → Mark Maintenance Completed
 *   Warranty: Close Maintenance
 *   Paid: Upload receipt & record evidence (or send to Finance) → Close
 */
(function () {
  'use strict';

  const esc = (v) => String(v == null ? '' : v).replace(/[&<>'"]/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;',
  }[c]));
  const label = (v) => String(v || '').replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
  const hasFinance = (row) => {
    if (row && typeof row.has_finance !== 'undefined') return !!row.has_finance;
    const root = document.getElementById('ams-maintenance-root');
    if (root && root.dataset.amsHasFinance === '0') return false;
    return !(window.AMS && window.AMS.hasFinance === false);
  };
  const finLabel = (withFin, withoutFin, row) => (hasFinance(row) ? withFin : withoutFin);
  const financeUnknown = (row) => !!(row?.finance_unknown || window.AMS?.financeUnknown);
  const financeStatusLabel = (row) => {
    if (financeUnknown(row)) return 'Integration status unavailable — retry';
    if (row?.finance_link_label) return row.finance_link_label;
    const s = String(row?.finance_status || '').toLowerCase();
    const map = {
      documents_pending: 'Add Receipt',
      ready_to_send: finLabel('Ready to Send', 'Ready to Record', row),
      sent: finLabel('Sent to Finance', 'Payment Recorded', row),
      pending: finLabel('Sent to Finance', 'Payment Recorded', row),
      not_required: 'Not Required',
      acknowledged: 'Acknowledged',
      confirmed: 'Payment Completed',
      rejected: 'Correction Required / Rejected',
      correction_required: 'Correction Required / Rejected',
    };
    return map[s] || label(s || 'not_required');
  };
  const actionLabel = (a, row) => {
    const code = String(a?.code || '');
    if (code === 'send_to_finance') return finLabel('Send Receipt to Finance', 'Record payment evidence', row);
    return a?.label || label(code);
  };
  const statusTone = (v) => {
    const s = String(v || '').toLowerCase();
    if (s === 'not_required') return 'is-neutral';
    if (['completed', 'closed', 'acknowledged', 'sent', 'payment_completed', 'confirmed'].includes(s)) return 'is-success';
    if (['overdue', 'rejected', 'cancelled', 'correction_required'].includes(s)) return 'is-danger';
    if (['in_maintenance', 'scheduled', 'work_completed', 'ready_to_send', 'paid', 'digital_renewal'].includes(s)) return 'is-info';
    return 'is-warning';
  };
  const serviceLabel = (v) => {
    const s = String(v || '').toLowerCase();
    if (s === 'warranty') return 'In Warranty';
    if (s === 'paid' || s === 'digital_renewal') return 'Paid Service';
    return '—';
  };

  let state = { api: null, tab: 'physical', rows: [] };

  function ensureDialog() {
    let dlg = document.getElementById('ams-mc-dialog');
    if (dlg) return dlg;
    dlg = document.createElement('dialog');
    dlg.id = 'ams-mc-dialog';
    dlg.className = 'ams-dialog ams-mc-dialog';
    dlg.innerHTML = `
      <form method="dialog" class="ams-dialog-card" id="ams-mc-form">
        <header class="ams-dialog-head">
          <div>
            <p class="ams-eyebrow">Maintenance</p>
            <h2 id="ams-mc-dialog-title">Action</h2>
            <p id="ams-mc-dialog-sub" class="ams-muted"></p>
          </div>
          <button type="button" class="ams-btn ams-btn-ghost" data-mc-close aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-dialog-body" id="ams-mc-dialog-body"></div>
        <footer class="ams-dialog-foot">
          <button type="button" class="ams-btn ams-btn-secondary" data-mc-close>Cancel</button>
          <button type="submit" class="ams-btn ams-btn-primary" id="ams-mc-dialog-submit">Save</button>
        </footer>
      </form>`;
    document.body.appendChild(dlg);
    dlg.querySelectorAll('[data-mc-close]').forEach((btn) => {
      btn.addEventListener('click', () => closeDialog(dlg));
    });
    dlg.addEventListener('cancel', (e) => {
      e.preventDefault();
      closeDialog(dlg);
    });
    return dlg;
  }

  function openDialog(dlg) {
    document.documentElement.classList.add('ams-modal-open');
    document.body.classList.add('ams-modal-open');
    if (typeof dlg.showModal === 'function') dlg.showModal();
    else dlg.setAttribute('open', 'open');
  }
  function closeDialog(dlg) {
    if (!dlg) return;
    if (typeof dlg.close === 'function' && dlg.open) dlg.close();
    else dlg.removeAttribute('open');
    if (!document.querySelector('dialog[open]')) {
      document.documentElement.classList.remove('ams-modal-open');
      document.body.classList.remove('ams-modal-open');
    }
  }

  function field(id, labelText, value, type = 'text', opts = {}) {
    const wide = opts.wide ? ' class="full"' : '';
    if (type === 'textarea') {
      return `<label${wide}><span>${esc(labelText)}</span><textarea id="${esc(id)}" rows="${opts.rows || 3}">${esc(value || '')}</textarea></label>`;
    }
    if (type === 'select') {
      const choices = opts.choices || [];
      return `<label${wide}><span>${esc(labelText)}</span><select id="${esc(id)}">${choices.map((c) =>
        `<option value="${esc(c.value)}" ${String(c.value) === String(value) ? 'selected' : ''}>${esc(c.label)}</option>`
      ).join('')}</select></label>`;
    }
    if (type === 'file') {
      return `<label${wide}><span>${esc(labelText)}</span><input type="file" id="${esc(id)}" accept="${esc(opts.accept || '.pdf,.png,.jpg,.jpeg,.webp')}"></label>`;
    }
    return `<label${wide}><span>${esc(labelText)}</span><input type="${esc(type)}" id="${esc(id)}" value="${esc(value || '')}" ${opts.required ? 'required' : ''} ${opts.min != null ? `min="${esc(opts.min)}"` : ''} step="${opts.step || 'any'}"></label>`;
  }

  function flowSteps(row, action) {
    const st = String(row.service_type || (row.details && row.details.service_type) || '').toLowerCase();
    const paid = st === 'paid';
    const steps = paid
      ? ['Start', 'Mark Completed', finLabel('Upload & Send to Finance', 'Upload & Record Evidence', row), 'Close']
      : ['Start', 'Mark Completed', 'Close'];
    let active = 0;
    if (action === 'start') active = 0;
    else if (action === 'complete') active = 1;
    else if (action === 'upload_documents' || action === 'send_to_finance') active = paid ? 2 : 1;
    else if (action === 'close') active = steps.length - 1;
    return `<ul class="ams-mc-flow" aria-label="Maintenance flow">${steps.map((s, i) =>
      `<li class="${i < active ? 'is-done' : (i === active ? 'is-active' : '')}">${esc(s)}</li>`
    ).join('')}</ul>`;
  }

  async function load() {
    const tbody = document.getElementById('ams-mc-rows');
    if (!tbody || !state.api) return;
    const search = (document.getElementById('ams-mc-search')?.value || '').trim();
    const q = new URLSearchParams({ queue: state.tab, search });
    const data = await state.api.get(`lifecycle/cycles?${q.toString()}`);
    state.rows = data.rows || [];
    const kpis = data.kpis || data.summary || {};
    document.querySelectorAll('[data-mc-kpi]').forEach((el) => {
      const key = el.getAttribute('data-mc-kpi');
      el.textContent = kpis[key] != null ? kpis[key] : '—';
    });
    if (!state.rows.length) {
      tbody.innerHTML = '<tr><td colspan="9" class="ams-empty">No maintenance tasks in this queue.</td></tr>';
      return;
    }
    const history = state.tab === 'history';
    tbody.innerHTML = state.rows.map((r) => {
      const actions = history
        ? `<button type="button" class="ams-btn ams-btn-sm ams-btn-secondary" data-mc-view="${esc(r.id)}">View</button>`
        : (r.available_actions || []).map((a) =>
          `<button type="button" class="ams-btn ams-btn-sm ams-btn-${a.tone === 'danger' ? 'danger' : (a.tone === 'secondary' ? 'secondary' : 'primary')}" data-mc-action="${esc(a.code)}" data-mc-id="${esc(r.id)}">${esc(actionLabel(a, r))}</button>`
        ).join(' ');
      const nature = String(r.asset_nature || 'physical');
      const freq = (r.details && r.details.frequency) || '—';
      const svc = r.service_type || (r.details && r.details.service_type) || '';
      return `<tr data-mc-row="${esc(r.id)}">
        <td><strong>${esc(r.cycle_no)}</strong><br><small class="ams-muted">${esc(label(nature))}</small></td>
        <td><div class="ams-mc-asset-cell"><strong>${esc(r.asset_name || r.display_asset_id)}</strong><code class="ams-mc-asset-id">${esc(r.display_asset_id)}</code></div></td>
        <td>${esc(r.due_date || '—')}<br><small class="ams-muted">${esc(label(freq))}</small></td>
        <td><span class="ams-status-text ${statusTone(svc === 'warranty' ? 'completed' : svc)}">${esc(serviceLabel(svc))}</span></td>
        <td>${esc(r.provider || '—')}</td>
        <td>${Number(r.actual_cost || r.estimated_cost || 0).toFixed(2)}</td>
        <td><span class="ams-status-text ${statusTone(r.status)}">${esc(r.lifecycle_label || label(r.status))}</span></td>
        <td><span class="ams-status-text ${statusTone(r.finance_status)}">${esc(financeStatusLabel(r))}</span>${r.erp_finance_request_no ? `<small class="ams-mc-finance-ref">${esc(r.erp_finance_request_no)}</small>` : ''}</td>
        <td class="ams-row-actions">${actions || '<span class="ams-muted">—</span>'}</td>
      </tr>`;
    }).join('');
    state.api.icons?.();
  }

  function bindServiceCards(root) {
    root.querySelectorAll('[data-mc-service-card]').forEach((card) => {
      const input = card.querySelector('input[type="radio"]');
      const sync = () => {
        root.querySelectorAll('[data-mc-service-card]').forEach((c) => {
          c.classList.toggle('is-selected', c.querySelector('input')?.checked);
        });
      };
      card.addEventListener('click', () => {
        if (input) input.checked = true;
        sync();
      });
      input?.addEventListener('change', sync);
      sync();
    });
  }

  function promptAction(row, action) {
    return new Promise((resolve) => {
      const dlg = ensureDialog();
      const body = document.getElementById('ams-mc-dialog-body');
      const title = document.getElementById('ams-mc-dialog-title');
      const sub = document.getElementById('ams-mc-dialog-sub');
      const submit = document.getElementById('ams-mc-dialog-submit');
      const form = document.getElementById('ams-mc-form');
      const isDigital = false;
      const svc = String(row.service_type || (row.details && row.details.service_type) || '').toLowerCase();
      const isWarranty = svc === 'warranty';
      sub.textContent = `${row.cycle_no || ''} · ${row.asset_name || row.display_asset_id || ''}`;
      submit.hidden = false;
      submit.disabled = false;

      let fieldsHtml = flowSteps(row, action);

      if (action === 'start') {
        title.textContent = 'Start Maintenance';
        submit.textContent = 'Start Maintenance';
        fieldsHtml += `<div class="ams-form-grid">
            <div class="full">
              <span class="ams-muted" style="display:block;margin-bottom:8px;font-size:12px;font-weight:600">Service type *</span>
              <div class="ams-mc-service-cards">
                <label data-mc-service-card class="is-selected">
                  <input type="radio" name="ams-mc-service-type" id="ams-mc-f-service-type-warranty" value="warranty" checked>
                  <strong>In Warranty</strong>
                  <small>Mark completed, then close. No Finance receipt required.</small>
                </label>
                <label data-mc-service-card>
                  <input type="radio" name="ams-mc-service-type" id="ams-mc-f-service-type-paid" value="paid">
                  <strong>Paid Service</strong>
                  <small class="ams-mc-paid-hint">Requires payment receipt and evidence recording before close.</small>
                </label>
              </div>
            </div>
            ${field('ams-mc-f-provider', 'Vendor / provider', row.provider || '')}
            ${field('ams-mc-f-technician-name', 'Technician name', row.technician_name || '')}
          </div>`;
      } else if (action === 'complete') {
        title.textContent = 'Mark Maintenance Completed';
        submit.textContent = 'Mark Completed';
        const needsServicePick = !isDigital && !['warranty', 'paid'].includes(svc);
        fieldsHtml += `<div class="ams-form-grid">
          ${needsServicePick ? `<div class="full">
              <span class="ams-muted" style="display:block;margin-bottom:8px;font-size:12px;font-weight:600">Service type *</span>
              <div class="ams-mc-service-cards">
                <label data-mc-service-card class="is-selected">
                  <input type="radio" name="ams-mc-service-type" value="warranty" checked>
                  <strong>In Warranty</strong>
                  <small>No Finance receipt required before close.</small>
                </label>
                <label data-mc-service-card>
                  <input type="radio" name="ams-mc-service-type" value="paid">
                  <strong>Paid Service</strong>
                  <small class="ams-mc-paid-hint">Requires payment receipt and evidence recording before close.</small>
                </label>
              </div>
            </div>` : ''}
          ${field('ams-mc-f-completion-date', 'Completion date', new Date().toISOString().slice(0, 10), 'date', { required: true })}
          ${field('ams-mc-f-work-performed', isDigital ? 'Subscription renewed / work performed *' : 'Work performed *', row.work_performed || '', 'textarea', { wide: true })}
          ${field('ams-mc-f-provider', isDigital ? 'Provider' : 'Vendor / service centre', row.provider || '')}
          ${field('ams-mc-f-checklist-result', 'Checklist / result', row.checklist_result || '')}
          ${isDigital
            ? field('ams-mc-f-new-plan', 'New plan / edition', (row.details && row.details.plan) || '')
            : field('ams-mc-f-parts-replaced', 'Parts replaced', row.parts_replaced || '')}
          ${isDigital
            ? field('ams-mc-f-new-expiry', 'New subscription expiry *', '', 'date', { required: true })
            : field('ams-mc-f-next-maintenance-date', 'Next maintenance date', '', 'date')}
          ${field('ams-mc-f-asset-condition', isDigital ? 'Access verification' : 'Asset condition', row.asset_condition || 'Good')}
          ${field('ams-mc-f-technician-contact', 'Technician contact', row.technician_contact || '')}
          ${isWarranty && !needsServicePick ? '' : field('ams-mc-f-actual-cost', 'Actual cost', String(row.estimated_cost || 0), 'number', { min: 0, step: '0.01' })}
          ${isWarranty && !needsServicePick ? '' : field('ams-mc-f-tax-amount', 'Tax', '0', 'number', { min: 0, step: '0.01' })}
          ${isWarranty && !needsServicePick ? '' : field('ams-mc-f-invoice-no', 'Bill / invoice no.', row.invoice_no || '')}
          ${field('ams-mc-f-completion-notes', 'Completion notes', '', 'textarea', { wide: true })}
          <p class="full ams-muted ams-form-help">${isWarranty && !needsServicePick
            ? 'In-warranty work can be closed after this step. No payment receipt is required.'
            : finLabel(
              'After marking completed, upload the payment receipt and send it to Finance. Close becomes available only after a successful Finance handoff.',
              'After marking completed, upload the payment receipt and record payment evidence. Close becomes available only after evidence is recorded.',
              row
            )}</p>
        </div>`;
      } else if (action === 'send_to_finance') {
        const docs = row.documents || {};
        const hasReceipt = !!(docs.payment_receipt_path);
        title.textContent = hasReceipt
          ? finLabel('Send Payment Receipt to Finance', 'Record Payment Evidence', row)
          : finLabel('Upload Receipt and Send to Finance', 'Upload Receipt and Record Evidence', row);
        submit.textContent = hasReceipt
          ? finLabel('Send to Finance', 'Record payment evidence', row)
          : finLabel('Upload & Send to Finance', 'Upload & Record Evidence', row);
        fieldsHtml += `<div class="ams-form-grid">
          <p class="full">Total charge: <strong>${Number(row.total_amount || row.actual_cost || 0).toFixed(2)}</strong>
            · Receipt: <strong>${esc(docs.payment_receipt_name || (hasReceipt ? 'Attached' : 'Required'))}</strong></p>
          ${field('ams-mc-f-invoice-no', 'Invoice / bill number', row.invoice_no || '')}
          ${!docs.bill_path ? field('ams-mc-f-bill', 'Bill / invoice file', '', 'file') : ''}
          ${field('ams-mc-f-payment-receipt', hasReceipt ? 'Replace payment receipt (optional)' : 'Payment receipt *', '', 'file')}
          ${field('ams-mc-f-finance-notes', finLabel('Notes to Finance', 'Payment notes', row), row.completion_notes || '', 'textarea', { wide: true })}
          <p class="full ams-muted ams-form-help">${finLabel(
            'Attach the receipt if needed, then send. Close Maintenance unlocks after Finance handoff succeeds.',
            'Attach the receipt if needed, then record evidence. Close Maintenance unlocks after evidence is recorded.',
            row
          )}</p>
        </div>`;
      } else if (action === 'close') {
        title.textContent = 'Close Maintenance';
        submit.textContent = 'Close Maintenance';
        const fin = String(row.finance_status || '').toLowerCase();
        if (!isWarranty && !['confirmed', 'acknowledged', 'approved', 'payment_completed'].includes(fin)) {
          state.api.toast(finLabel(
            'Paid-service records can only be closed after Finance completes the shared request.',
            'Paid-service records can only be closed after payment evidence is recorded.',
            row
          ), true);
          resolve(null);
          return;
        }
        fieldsHtml += `<div class="ams-form-grid">
          <p class="full">${isWarranty
            ? 'Close this in-warranty maintenance record and return the asset to service.'
            : `${finLabel('Finance receipt handoff is complete', 'Payment evidence is recorded', row)}${row.erp_finance_request_no ? ` (${esc(row.erp_finance_request_no)})` : ''}. Close this maintenance record.`}</p>
        </div>`;
      } else if (action === 'sync_finance') {
        resolve({ action: 'sync_finance' });
        return;
      } else {
        resolve({ action });
        return;
      }

      body.innerHTML = fieldsHtml;
      bindServiceCards(body);
      state.api.icons?.();

      const onSubmit = async (ev) => {
        ev.preventDefault();
        try {
          const payload = { action };
          if (action === 'start') {
            payload.provider = document.getElementById('ams-mc-f-provider')?.value || '';
            payload.technician_name = document.getElementById('ams-mc-f-technician-name')?.value || '';
            if (isDigital) {
              payload.service_type = 'paid';
            } else {
              const selected = document.querySelector('input[name="ams-mc-service-type"]:checked');
              payload.service_type = selected?.value || '';
              if (!['warranty', 'paid'].includes(payload.service_type)) {
                throw new Error('Select In Warranty or Paid Service.');
              }
            }
          } else if (action === 'complete') {
            payload.completion_date = document.getElementById('ams-mc-f-completion-date')?.value || '';
            payload.work_performed = document.getElementById('ams-mc-f-work-performed')?.value || '';
            payload.provider = document.getElementById('ams-mc-f-provider')?.value || '';
            payload.checklist_result = document.getElementById('ams-mc-f-checklist-result')?.value || '';
            payload.asset_condition = document.getElementById('ams-mc-f-asset-condition')?.value || '';
            payload.technician_contact = document.getElementById('ams-mc-f-technician-contact')?.value || '';
            payload.completion_notes = document.getElementById('ams-mc-f-completion-notes')?.value || '';
            let effectiveWarranty = isWarranty;
            if (!isDigital && !['warranty', 'paid'].includes(svc)) {
              const selected = document.querySelector('input[name="ams-mc-service-type"]:checked');
              payload.service_type = selected?.value || '';
              if (!['warranty', 'paid'].includes(payload.service_type)) {
                throw new Error('Select In Warranty or Paid Service.');
              }
              effectiveWarranty = payload.service_type === 'warranty';
            }
            if (isDigital) {
              payload.new_plan = document.getElementById('ams-mc-f-new-plan')?.value || '';
              payload.new_expiry = document.getElementById('ams-mc-f-new-expiry')?.value || '';
              payload.next_maintenance_date = payload.new_expiry;
              payload.actual_cost = document.getElementById('ams-mc-f-actual-cost')?.value || '0';
              payload.tax_amount = document.getElementById('ams-mc-f-tax-amount')?.value || '0';
              payload.invoice_no = document.getElementById('ams-mc-f-invoice-no')?.value || '';
              if (!payload.new_expiry) throw new Error('New subscription expiry is required.');
            } else if (effectiveWarranty) {
              payload.parts_replaced = document.getElementById('ams-mc-f-parts-replaced')?.value || '';
              payload.next_maintenance_date = document.getElementById('ams-mc-f-next-maintenance-date')?.value || '';
              payload.actual_cost = '0';
              payload.tax_amount = '0';
            } else {
              payload.parts_replaced = document.getElementById('ams-mc-f-parts-replaced')?.value || '';
              payload.next_maintenance_date = document.getElementById('ams-mc-f-next-maintenance-date')?.value || '';
              payload.actual_cost = document.getElementById('ams-mc-f-actual-cost')?.value || '0';
              payload.tax_amount = document.getElementById('ams-mc-f-tax-amount')?.value || '0';
              payload.invoice_no = document.getElementById('ams-mc-f-invoice-no')?.value || '';
              const total = Number(payload.actual_cost || 0) + Number(payload.tax_amount || 0);
              if (total <= 0) throw new Error('Enter the paid maintenance amount.');
            }
            if (!String(payload.work_performed || '').trim()) throw new Error('Work performed is required.');
          } else if (action === 'upload_documents' || action === 'send_to_finance') {
            payload.invoice_no = document.getElementById('ams-mc-f-invoice-no')?.value || '';
            payload.finance_notes = document.getElementById('ams-mc-f-finance-notes')?.value || '';
            payload._files = {
              bill: document.getElementById('ams-mc-f-bill')?.files?.[0] || null,
              payment_receipt: document.getElementById('ams-mc-f-payment-receipt')?.files?.[0] || null,
              supporting: document.getElementById('ams-mc-f-supporting')?.files?.[0] || null,
            };
            if (action === 'upload_documents' && !payload._files.payment_receipt && !(row.documents && row.documents.payment_receipt_path)) {
              throw new Error('Payment receipt is required.');
            }
            if (action === 'send_to_finance' && !payload._files.payment_receipt && !(row.documents && row.documents.payment_receipt_path)) {
              throw new Error(finLabel(
                'Attach the payment receipt before sending to Finance.',
                'Attach the payment receipt before recording payment evidence.',
                row
              ));
            }
          } else if (action === 'close') {
            // no extra fields
          }
          form.removeEventListener('submit', onSubmit);
          closeDialog(dlg);
          resolve(payload);
        } catch (err) {
          state.api.toast(err.message || 'Invalid form', true);
        }
      };
      form.onsubmit = onSubmit;
      openDialog(dlg);
    });
  }

  async function uploadFile(id, file, kind) {
    if (!file) return null;
    const fd = new FormData();
    fd.append('payment_receipt', file);
    fd.append('doc_kind', kind);
    return state.api.postForm(`lifecycle/cycles/${id}/attach-receipt`, fd);
  }

  function viewHistory(id) {
    const row = state.rows.find((r) => String(r.id) === String(id));
    if (!row) return;
    const dlg = ensureDialog();
    const body = document.getElementById('ams-mc-dialog-body');
    const title = document.getElementById('ams-mc-dialog-title');
    const sub = document.getElementById('ams-mc-dialog-sub');
    const submit = document.getElementById('ams-mc-dialog-submit');
    const form = document.getElementById('ams-mc-form');
    const isDigital = String(row.asset_nature || '').toLowerCase() === 'digital';
    const details = row.details || {};
    const docs = row.documents || {};
    const timeline = Array.isArray(row.history) ? row.history : [];
    const svc = row.service_type || details.service_type || '';
    title.textContent = 'Maintenance History';
    sub.textContent = `${row.cycle_no || ''} · ${row.asset_name || row.display_asset_id || ''}`;
    submit.hidden = true;
    body.innerHTML = `
      <div class="ams-form-grid">
        <p class="full"><strong>Status:</strong> ${esc(row.lifecycle_label || label(row.status))}
          · <strong>Service:</strong> ${esc(serviceLabel(svc))}
          · <strong>Finance:</strong> ${esc(label(row.finance_status))}
          · <strong>Ref:</strong> ${esc(row.erp_finance_request_no || '—')}</p>
        <p><strong>Due</strong><br>${esc(row.due_date || '—')}</p>
        <p><strong>Completed</strong><br>${esc(row.completed_at || details.completion_date || '—')}</p>
        <p><strong>Provider</strong><br>${esc(row.provider || '—')}</p>
        <p><strong>Actual cost</strong><br>${Number(row.actual_cost || 0).toFixed(2)}</p>
        <p class="full"><strong>Work performed</strong><br>${esc(row.work_performed || '—')}</p>
        <p class="full"><strong>${isDigital ? 'New plan / expiry' : 'Parts / next date'}</strong><br>
          ${isDigital
            ? esc(`${details.new_plan || '—'} · ${details.new_expiry || row.next_maintenance_date || '—'}`)
            : esc(`${row.parts_replaced || '—'} · Next ${row.next_maintenance_date || '—'}`)}</p>
        <p class="full"><strong>Notes</strong><br>${esc(row.completion_notes || '—')}</p>
        <p class="full"><strong>Documents</strong><br>
          Bill: ${esc(docs.bill_name || (docs.bill_path ? 'Attached' : '—'))} ·
          Receipt: ${esc(docs.payment_receipt_name || (docs.payment_receipt_path ? 'Attached' : '—'))}</p>
        <div class="full">
          <strong>Timeline</strong>
          <ul class="ams-mc-timeline">${timeline.length
            ? timeline.map((h) => `<li><time>${esc(h.at || '')}</time> <strong>${esc(label(h.event || ''))}</strong> — ${esc(h.by || '')}${h.note ? `: ${esc(h.note)}` : ''}</li>`).join('')
            : '<li class="ams-muted">No timeline events.</li>'}</ul>
        </div>
      </div>`;
    form.onsubmit = (ev) => { ev.preventDefault(); closeDialog(dlg); submit.hidden = false; };
    dlg.querySelectorAll('[data-mc-close]').forEach((btn) => {
      btn.onclick = () => { closeDialog(dlg); submit.hidden = false; };
    });
    openDialog(dlg);
    state.api.icons?.();
  }

  async function runAction(id, action) {
    const row = state.rows.find((r) => String(r.id) === String(id)) || {};
    const payload = await promptAction(row, action);
    if (!payload) return;

    if (payload._files) {
      const files = payload._files;
      delete payload._files;
      if (files.bill) await uploadFile(id, files.bill, 'bill');
      if (files.payment_receipt) await uploadFile(id, files.payment_receipt, 'payment_receipt');
      if (files.supporting) await uploadFile(id, files.supporting, 'supporting');
      if (action === 'upload_documents') {
        await state.api.post(`lifecycle/cycles/${id}/action`, {
          action: 'upload_documents',
          invoice_no: payload.invoice_no || '',
        });
        state.api.toast('Payment receipt uploaded.');
        await load();
        return;
      }
    }

    await state.api.post(`lifecycle/cycles/${id}/action`, payload);
    if (action === 'start') {
      state.api.toast(payload.service_type === 'warranty'
        ? 'Maintenance started (In Warranty).'
        : 'Maintenance started (Paid Service).');
    } else if (action === 'complete') {
      state.api.toast('Maintenance marked completed.');
    } else if (action === 'send_to_finance') {
      state.api.toast(finLabel(
        'Receipt sent to Finance. Refresh status after Finance completes the request.',
        'Payment evidence recorded. Close Maintenance is now available.',
        row
      ));
    } else if (action === 'sync_finance') {
      state.api.toast('Finance status refreshed.');
    } else if (action === 'close') {
      state.api.toast('Maintenance closed.');
    } else {
      state.api.toast('Maintenance cycle updated.');
    }
    await load();
  }

  function bind() {
    const root = document.getElementById('ams-maintenance-root');
    if (!root || root.dataset.amsRole === 'staff') return;
    document.getElementById('ams-mc-apply')?.addEventListener('click', () => load().catch((e) => state.api.toast(e.message, true)));
    document.getElementById('ams-mc-reset')?.addEventListener('click', () => {
      const search = document.getElementById('ams-mc-search');
      if (search) search.value = '';
      load().catch((e) => state.api.toast(e.message, true));
    });
    document.getElementById('ams-mc-generate')?.addEventListener('click', async () => {
      try {
        const res = await state.api.post('lifecycle/cycles/generate', {});
        state.api.toast(`Queue refreshed (${res.created || 0} new).`);
        await load();
      } catch (e) {
        state.api.toast(e.message, true);
      }
    });
    document.getElementById('ams-mc-search')?.addEventListener('keydown', (ev) => {
      if (ev.key === 'Enter') {
        ev.preventDefault();
        load().catch((e) => state.api.toast(e.message, true));
      }
    });
    document.getElementById('ams-mc-tabs')?.querySelectorAll('[data-mc-tab]').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.tab = btn.getAttribute('data-mc-tab');
        document.querySelectorAll('#ams-mc-tabs [data-mc-tab]').forEach((b) => b.classList.toggle('is-active', b === btn));
        load().catch((e) => state.api.toast(e.message, true));
      });
    });
    document.getElementById('ams-mc-rows')?.addEventListener('click', (ev) => {
      const viewBtn = ev.target.closest('[data-mc-view]');
      if (viewBtn) {
        viewHistory(viewBtn.getAttribute('data-mc-view'));
        return;
      }
      const btn = ev.target.closest('[data-mc-action]');
      if (!btn) return;
      runAction(btn.getAttribute('data-mc-id'), btn.getAttribute('data-mc-action'))
        .catch((e) => state.api.toast(e.message, true));
    });
  }

  window.AMSMaintCycles = {
    init(api) {
      state.api = api;
      bind();
      let pending = null;
      try {
        const raw = sessionStorage.getItem('ams_mc_open');
        if (raw) pending = JSON.parse(raw);
        sessionStorage.removeItem('ams_mc_open');
      } catch (e) {
        pending = null;
      }
      if (pending && pending.id) {
        return this.openCycle(pending.id, pending.nature);
      }
      return load();
    },
    refresh() {
      return load();
    },
    openCycle(cycleId, nature) {
      const tab = 'physical';
      state.tab = tab;
      document.querySelectorAll('#ams-mc-tabs [data-mc-tab]').forEach((b) => {
        b.classList.toggle('is-active', b.getAttribute('data-mc-tab') === tab);
      });
      return load().then(() => {
        const row = state.rows.find((r) => String(r.id) === String(cycleId));
        if (!row) {
          state.api?.toast?.('Maintenance cycle not found in this queue.', true);
          return;
        }
        const actions = row.available_actions || [];
        if (actions.length) {
          return runAction(cycleId, actions[0].code);
        }
        viewHistory(cycleId);
      });
    },
  };
})();
