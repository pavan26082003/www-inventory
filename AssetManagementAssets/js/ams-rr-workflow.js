/**
 * State-driven Repairs & Renewals workflow drawer.
 * No status dropdown — only stage-specific action buttons.
 */
(function () {
  'use strict';

  const esc = (v) => String(v == null ? '' : v).replace(/[&<>'"]/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;',
  }[c]));
  const label = (v) => String(v || '').replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
  const hasFinance = () => !!(window.AMS && window.AMS.hasFinance === true);
  const finLabel = (withFin, withoutFin) => (hasFinance() ? withFin : withoutFin);
  const finVerb = () => finLabel('Send to Finance', 'Record payment evidence');
  const finStepCopy = () => finLabel(
    'Add Receipt, then Send to Finance',
    'Add Receipt, then Record payment evidence'
  );
  const chipClass = (v) => {
    const s = String(v || '').toLowerCase();
    if (['completed', 'approved', 'renewed', 'closed'].includes(s)) return 'success';
    if (['rejected', 'cancelled', 'beyond_repair'].includes(s)) return 'danger';
    if (['returned_to_service', 'repair_work_completed', 'awaiting_access_confirm', 'more_info_required'].includes(s)) return 'info';
    return 'warning';
  };
  const maskEmail = (email) => {
    const e = String(email || '').trim();
    if (!e || !e.includes('@')) return e || '—';
    const [u, d] = e.split('@');
    if (u.length <= 2) return `${u[0] || '*'}***@${d}`;
    return `${u.slice(0, 2)}***@${d}`;
  };

  const CURRENCY_OPTIONS = ['INR', 'USD', 'EUR', 'GBP', 'AED', 'SGD', 'AUD', 'CAD', 'JPY'];
  function currencySelect(id, value) {
    const cur = String(value || 'INR').toUpperCase();
    const opts = CURRENCY_OPTIONS.includes(cur) ? CURRENCY_OPTIONS : [cur, ...CURRENCY_OPTIONS];
    return `<select id="${esc(id)}" aria-label="Currency">
      ${opts.map((c) => `<option value="${esc(c)}" ${c === cur ? 'selected' : ''}>${esc(c)}</option>`).join('')}
    </select>`;
  }

  let api = null;
  let ctx = { kind: null, row: null, panel: null, onDone: null };

  function openDialog(el) {
    if (!el) return;
    document.documentElement.classList.add('ams-modal-open');
    document.body.classList.add('ams-modal-open');
    if (typeof el.showModal === 'function') el.showModal();
    else el.setAttribute('open', 'open');
  }
  function closeDialog(el) {
    if (!el) return;
    if (typeof el.close === 'function' && el.open) el.close();
    else el.removeAttribute('open');
    if (!document.querySelector('dialog[open]')) {
      document.documentElement.classList.remove('ams-modal-open');
      document.body.classList.remove('ams-modal-open');
    }
  }

  function reqStar() {
    return ' <span class="ams-req" aria-hidden="true">*</span>';
  }

  function defGrid(items) {
    return `<dl class="ams-wf-defs">${items.map((item) => {
      const k = item[0];
      const v = item[1];
      const opts = item[2] || {};
      const idAttr = opts.id ? ` id="${esc(opts.id)}"` : '';
      const cls = opts.error ? ' class="ams-wf-def-invalid"' : '';
      const star = opts.required ? reqStar() : '';
      const err = opts.error ? `<small class="ams-field-error">${esc(opts.error)}</small>` : '';
      return `<div${cls}${idAttr}><dt>${esc(k)}${star}</dt><dd>${v}${err}</dd></div>`;
    }).join('')}</dl>`;
  }

  function clearWfFormErrors() {
    const root = document.getElementById('ams-wf-body');
    if (!root) return;
    root.querySelectorAll('.ams-field-error').forEach((n) => n.remove());
    root.querySelectorAll('.ams-field-invalid').forEach((n) => n.classList.remove('ams-field-invalid'));
    root.querySelectorAll('.ams-wf-def-invalid').forEach((n) => n.classList.remove('ams-wf-def-invalid'));
    root.querySelectorAll('.ams-wf-inline-alert').forEach((n) => n.remove());
  }

  function showWfFormErrors(errors) {
    clearWfFormErrors();
    const list = Array.isArray(errors) ? errors.filter((e) => e && e.id && e.message) : [];
    list.forEach(({ id, message }) => {
      const el = document.getElementById(id);
      if (!el) return;
      el.classList.add('ams-field-invalid');
      const host = el.closest('label') || el.parentElement;
      if (!host) return;
      const hint = document.createElement('small');
      hint.className = 'ams-field-error';
      hint.setAttribute('role', 'alert');
      hint.textContent = message;
      host.appendChild(hint);
    });
    const first = list[0] && document.getElementById(list[0].id);
    if (first) {
      first.focus();
      first.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }
  }

  function bindWfFormErrorClear() {
    const root = document.getElementById('ams-wf-body');
    if (!root || root.dataset.wfErrBound === '1') return;
    root.dataset.wfErrBound = '1';
    const clearOne = (el) => {
      if (!el || !el.classList || !el.classList.contains('ams-field-invalid')) return;
      el.classList.remove('ams-field-invalid');
      el.closest('label')?.querySelector('.ams-field-error')?.remove();
    };
    root.addEventListener('input', (e) => clearOne(e.target));
    root.addEventListener('change', (e) => clearOne(e.target));
  }

  function timelineHtml(events) {
    if (!events || !events.length) return '<p class="ams-muted">No timeline yet.</p>';
    return `<ul class="ams-wf-timeline">${events.slice().reverse().slice(0, 12).map((t) =>
      `<li><strong>${esc(label(t.event || t.status || 'update'))}</strong>
        <small>${esc(String(t.at || '').slice(0, 16).replace('T', ' '))} · ${esc(t.by || '')}</small>
        ${t.note || t.reason ? `<p>${esc(t.note || t.reason)}</p>` : ''}</li>`).join('')}</ul>`;
  }

  function serviceTypeOf(row) {
    const d = row.details || {};
    const t = String(d.service_type || d.service_route || '').toLowerCase();
    if (['warranty', 'warranty_service'].includes(t)) return 'warranty';
    if (['paid', 'paid_service', 'external', 'paid_vendor', 'vendor'].includes(t)) return 'paid';
    return '';
  }

  function financeHandoffPanel(row) {
    const d = row.details || {};
    const st = String(row.status || '').toLowerCase();
    const svc = serviceTypeOf(row);
    if (svc !== 'paid' || !['repair_work_completed', 'returned_to_service'].includes(st)) {
      return '';
    }
    const fin = String(row.finance_link_status || d.finance_status || 'documents_pending');
    const receiptName = row.payment_receipt_name || d.payment_receipt_name || '';
    return `<section class="ams-wf-card ams-wf-finance-handoff">
      <h3>${finLabel('Finance Handoff', 'Payment Evidence')}</h3>
      <p class="ams-muted">Paid Service — upload the vendor bill/payment receipt and ${finLabel('send to Finance', 'record payment evidence')}. The repair stays open until ${finLabel('Finance handoff', 'evidence recording')} succeeds.</p>
      ${defGrid([
        ['Repair request', esc(row.ticket_no || '—')],
        ['Asset', `${esc(row.asset_name || '—')} <small>${esc(row.asset_id || '')}</small>`],
        ['Assigned employee', esc(d.raised_for_name || row.employee_name || '—')],
        ['Department', esc(d.department_name || '—')],
        ['Reported issue', esc(row.reason || '—')],
        ['Work performed', esc(d.work_performed || d.work_done || '—')],
        ['Vendor / service centre', esc(d.vendor || '—')],
        ['Completion date', esc(d.completion_date || '—')],
        ['Actual amount', esc(d.actual_cost != null ? d.actual_cost : '—')],
        [finLabel('Finance status', 'Payment status'), `<span class="ams-chip ${chipClass(fin)}">${esc(row.finance_link_label || label(fin))}</span>`],
        [finLabel('Finance request', 'Evidence request'), esc(d.finance_request_no || '—')],
        ['Last error', esc(d.finance_handoff_error || '—')],
      ])}
      <div class="ams-form-grid" style="margin-top:10px">
        <label><span>Actual repair amount *</span><input type="number" step="0.01" id="wf-finance-amount" value="${esc(d.actual_cost || d.estimated_cost || '')}"></label>
        <label><span>Vendor bill / invoice no</span><input type="text" id="wf-finance-invoice" value="${esc(d.invoice_no || '')}"></label>
        <label class="full"><span>Payment receipt *</span>
          <input type="file" id="wf-repair-receipt" accept=".pdf,.png,.jpg,.jpeg,.webp">
          ${receiptName ? `<small>Attached: ${esc(receiptName)}</small>` : '<small>PDF or image required.</small>'}
        </label>
        <label class="full"><span>${finLabel('Notes to Finance', 'Payment notes')}</span><textarea id="wf-finance-notes" rows="2">${esc(d.finance_notes || d.completion_notes || '')}</textarea></label>
        <div class="full" style="display:flex;gap:8px;flex-wrap:wrap">
          <button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" id="wf-upload-receipt">Upload receipt</button>
          <button type="button" class="ams-btn ams-btn-primary ams-btn-sm" id="wf-send-receipt">${finLabel('Upload Receipt and Send to Finance', 'Upload Receipt and Record Evidence')}</button>
        </div>
      </div>
    </section>`;
  }

  function formPanel(html) {
    if (!html) return '';
    return `<section class="ams-wf-card ams-wf-form-panel" id="ams-wf-stage-form"><h3>Stage action</h3>${html}</section>`;
  }

  function repairStageForm(row, actions) {
    const codes = (actions || []).map((a) => a.code);
    const d = row.details || {};
    const svc = serviceTypeOf(row);
    if (codes.includes('approve_repair')) {
      return `<div class="ams-form-grid">
        <label><span>Expected repair date *</span><input type="date" id="wf-expected-repair-date" value="${esc(d.expected_repair_date || d.expected_completion || '')}" required></label>
        <label class="full"><span>Admin notes</span><textarea id="wf-admin-notes" rows="2" placeholder="Optional notes">${esc(d.admin_assessment || '')}</textarea></label>
        <p class="full ams-muted" style="margin:0">Service type and cost are entered only after approval, when you Start Repair.</p>
      </div>`;
    }
    if (codes.includes('start_repair')) {
      return `<div class="ams-form-grid">
        <label class="full"><span>Service type *</span>
          <select id="wf-service-type">
            <option value="">Select…</option>
            <option value="warranty">Warranty Service</option>
            <option value="paid">Paid Service</option>
          </select>
        </label>
        <label><span>Vendor / service centre</span><input type="text" id="wf-vendor" value="${esc(d.vendor || '')}"></label>
        <label><span>Expected completion date</span><input type="date" id="wf-expected" value="${esc(d.expected_completion || d.expected_repair_date || '')}"></label>
        <label class="full"><span>Repair notes</span><textarea id="wf-repair-notes" rows="2">${esc(d.repair_notes || '')}</textarea></label>
        <div class="full ams-form-grid" id="wf-warranty-start-block" hidden>
          <label><span>Warranty claim number</span><input type="text" id="wf-warranty-claim" value="${esc((d.warranty_claim && d.warranty_claim.claim_no) || '')}"></label>
          <label class="full"><span>Warranty claim notes / documents ref</span><input type="text" id="wf-warranty-notes" value="${esc((d.warranty_claim && d.warranty_claim.notes) || '')}"></label>
        </div>
        <div class="full ams-form-grid" id="wf-paid-start-block" hidden>
          <label><span>Estimated cost *</span><input type="number" step="0.01" id="wf-est-cost" value="${esc(d.estimated_cost || '')}"></label>
          <p class="full ams-muted" style="margin:0">Finance handoff happens only after you mark repair work completed.</p>
        </div>
      </div>`;
    }
    if (codes.includes('update_repair') && !codes.includes('complete_repair')) {
      return `<div class="ams-form-grid">
        <label class="full"><span>Progress notes</span><textarea id="wf-progress" rows="2">${esc(d.progress_notes || '')}</textarea></label>
        <label><span>Expected completion</span><input type="date" id="wf-expected" value="${esc(d.expected_completion || '')}"></label>
        <label class="full"><span>Supporting documents / notes</span><textarea id="wf-vendor-docs" rows="2">${esc(d.vendor_documents_note || '')}</textarea></label>
      </div>`;
    }
    if (codes.includes('update_repair') || codes.includes('complete_repair')) {
      const update = `<div class="ams-form-grid" data-wf-update-fields>
        <label class="full"><span>Progress notes</span><textarea id="wf-progress" rows="2">${esc(d.progress_notes || '')}</textarea></label>
        <label><span>Expected completion</span><input type="date" id="wf-expected" value="${esc(d.expected_completion || '')}"></label>
        <label class="full"><span>Supporting documents / notes</span><textarea id="wf-vendor-docs" rows="2">${esc(d.vendor_documents_note || '')}</textarea></label>
      </div>`;
      const complete = codes.includes('complete_repair') ? `<div class="ams-form-grid" data-wf-complete-fields hidden>
        <label class="full"><span>Diagnosis</span><textarea id="wf-diagnosis" rows="2">${esc(d.diagnosis || '')}</textarea></label>
        <label class="full"><span>Work performed *</span><textarea id="wf-work-done" rows="2">${esc(d.work_performed || d.work_done || '')}</textarea></label>
        <label><span>Completion date *</span><input type="date" id="wf-completion-date" value="${esc(d.completion_date || '')}"></label>
        <label><span>Testing result</span><input type="text" id="wf-testing" value="${esc(d.testing_result || '')}"></label>
        <label><span>Asset condition</span><input type="text" id="wf-asset-condition" value="${esc(d.asset_condition || '')}"></label>
        <label class="full"><span>Completion notes</span><textarea id="wf-completion-notes" rows="2">${esc(d.completion_notes || '')}</textarea></label>
        ${svc === 'paid' || !svc ? `
        <label data-wf-paid-only><span>Actual cost *</span><input type="number" step="0.01" id="wf-actual-cost" value="${esc(d.actual_cost || d.estimated_cost || '')}"></label>
        <label data-wf-paid-only><span>Invoice no</span><input type="text" id="wf-invoice" value="${esc(d.invoice_no || '')}"></label>` : ''}
        ${svc === 'warranty' || !svc ? `
        <label data-wf-warranty-only><span>Warranty claim result</span><input type="text" id="wf-claim-result" value="${esc((d.warranty_claim && d.warranty_claim.result) || '')}"></label>
        <label data-wf-warranty-only><span>Warranty provider (if updated)</span><input type="text" id="wf-w-provider" value="${esc((d.replacement_warranty && d.replacement_warranty.provider) || '')}"></label>
        <label data-wf-warranty-only><span>Warranty start</span><input type="date" id="wf-w-start" value="${esc((d.replacement_warranty && d.replacement_warranty.start) || '')}"></label>
        <label data-wf-warranty-only><span>Warranty end</span><input type="date" id="wf-w-end" value="${esc((d.replacement_warranty && d.replacement_warranty.end) || '')}"></label>` : ''}
        <p class="full ams-muted" style="margin:0">${svc === 'paid'
          ? 'Paid Service: after this step the request moves to Finance Handoff Pending — it will not close until Finance succeeds.'
          : 'Warranty Service: completing work closes the repair. No Finance handoff.'}</p>
      </div>` : '';
      return update + complete;
    }
    return '';
  }

  function repairBody(row) {
    const d = row.details || {};
    const w = d.warranty_snapshot || {};
    const actions = row.available_actions || [];
    const codes = actions.map((a) => a.code);
    const status = String(row.status || '').toLowerCase();
    const pendingLead = status === 'pending_lead' || (status === 'more_info_required' && (d.info_request_stage || '') === 'lead');
    const pendingAdmin = ['submitted', 'under_review'].includes(status);
    const approved = status === 'approved';
    const svc = serviceTypeOf(row);
    const showService = !pendingAdmin && !pendingLead && (approved || !!svc || codes.includes('start_repair') || codes.includes('update_repair') || codes.includes('complete_repair') || codes.includes('send_receipt_to_finance'));
    const leadBanner = pendingLead && codes.includes('forward_to_admin')
      ? `<div class="ams-route-status-banner warning" style="margin-bottom:12px"><strong>Team Lead review</strong><span>Approve &amp; forward sends this repair to Asset Management Admin. Reject closes it. Request information sends it back for more detail.</span></div>`
      : '';

    const summaryItems = [
      ['Asset', `${esc(row.asset_name || '—')} <small>${esc(row.asset_id || '')}</small>`],
      ...(d.linked_incident_no ? [['Origin incident', `${esc(d.linked_incident_no)} · ${esc(label(d.incident_type || 'damage'))}`]] : []),
      ['Assigned employee', esc(d.raised_for_name || row.employee_name || '—')],
      ['Department', esc(d.department_name || '—')],
      ['Reported issue', esc(row.reason || '—')],
      ['Description / symptoms', esc(d.symptoms || d.description || '—')],
      ['Requestor', esc(d.raised_by_name || row.employee_name || '—')],
      ['Lead review', esc(d.lead_reviewed_by_name ? `${d.lead_reviewed_by_name} · ${String(d.lead_reviewed_at || '').slice(0, 16)}` : '—')],
      ['Request date', esc(String(row.created_at || '').slice(0, 16).replace('T', ' '))],
    ];
    if (!pendingAdmin) {
      summaryItems.push(['Expected repair date', esc(d.expected_repair_date || d.expected_completion || '—')]);
    }
    if (showService && svc) {
      summaryItems.push(['Service type', esc(svc === 'paid' ? 'Paid Service' : 'Warranty Service')]);
      summaryItems.push(['Vendor', esc(d.vendor || '—')]);
    }

    const attachments = [].concat(d.attachments || d.supporting_documents || d.documents || [])
      .filter(Boolean)
      .map((a) => (typeof a === 'string' ? a : (a.name || a.file_name || a.path || '')))
      .filter(Boolean);

    return `
      ${leadBanner}
      <section class="ams-wf-card">
        <h3>Request preview</h3>
        ${defGrid(summaryItems)}
      </section>
      ${attachments.length ? `<section class="ams-wf-card">
        <h3>Attachments</h3>
        <ul class="ams-wf-attach">${attachments.map((n) => `<li>${esc(n)}</li>`).join('')}</ul>
      </section>` : ''}
      ${showService && (w.end || d.warranty_status) ? `<section class="ams-wf-card">
        <h3>Asset warranty</h3>
        ${defGrid([
          ['Warranty status', esc(w.status || d.warranty_status || '—')],
          ['Warranty end', esc(w.end || '—')],
        ])}
      </section>` : ''}
      <section class="ams-wf-card">
        <h3>Timeline</h3>
        ${timelineHtml(d.timeline || [])}
      </section>
      ${formPanel(repairStageForm(row, actions))}
      ${financeHandoffPanel(row)}
    `;
  }

  function renewalStageForm(row, actions) {
    const codes = (actions || []).map((a) => a.code);
    const acct = row.account_details || (row.details && row.details.account_details) || {};
    const pay = (row.details && row.details.payment) || row.payment || {};
    const accountBlock = `<div class="ams-wf-account">${defGrid([
      ['Product / plan', esc(acct.product_service_name || row.product_plan || '—')],
      ['Account / workspace', esc(acct.workspace_name || '—')],
      ['Login email', esc(maskEmail(acct.login_email))],
      ['Licence / seat', esc(acct.license_seat_identifier || '—')],
      ['Account administrator', esc(acct.account_owner || '—')],
      ['Current expiry', esc(acct.subscription_expiry_date || row.current_expiry || '—')],
      ['Billing cycle', esc(acct.billing_cycle || '—')],
      ['Auto-renewal', esc(acct.auto_renewal ? 'Yes' : 'No')],
      ['Credential reference', esc(acct.secure_credential_reference || '—')],
    ])}</div>`;

    if (codes.includes('admin_approve')) {
      return `${accountBlock}<div class="ams-form-grid">
        <label class="full"><span>Admin notes</span><textarea id="wf-admin-notes" rows="2"></textarea></label>
      </div>`;
    }
    if (codes.includes('start_renewal')) {
      return `${accountBlock}<div class="ams-form-grid">
        <label><span>Estimated amount</span><input type="number" step="0.01" id="wf-rnw-amount" value="${esc(row.estimated_amount || 0)}"></label>
        <label><span>Currency</span>${currencySelect('wf-rnw-currency', row.currency || 'INR')}</label>
        <label><span>Preferred new expiry</span><input type="date" id="wf-rnw-expiry" value="${esc(row.requested_expiry || '')}"></label>
        <label class="full"><span>Notes</span><textarea id="wf-rnw-notes" rows="2"></textarea></label>
      </div>`;
    }
    if (codes.includes('verify_auto_renew')) {
      return `${accountBlock}<div class="ams-form-grid">
        <p class="full ams-muted" style="margin:0">Auto-renew never completes by date alone. Verify the vendor renewed the plan, then enter the new expiry.</p>
        <label><span>Auto-renew succeeded *</span>
          <select id="wf-auto-ok">
            <option value="yes">Yes — renewed</option>
            <option value="no">No — needs manual renewal</option>
          </select>
        </label>
        <label><span>Verified new expiry</span><input type="date" id="wf-expiry" value="${esc(row.requested_expiry || '')}"></label>
        <label><span>Amount (if known)</span><input type="number" step="0.01" id="wf-actual" value="${esc(row.estimated_amount || '')}"></label>
        <label class="full"><span>Verification notes</span><textarea id="wf-rnw-notes" rows="2"></textarea></label>
      </div>`;
    }
    if (codes.includes('update_renewal') || codes.includes('mark_renewed') || codes.includes('send_payment_to_finance')
      || ['renewal_in_progress', 'payment_pending', 'payment_recorded', 'finance_pending', 'on_hold'].includes(String(row.status || '').toLowerCase())) {
      return accountBlock;
    }
    return accountBlock;
  }

  function renewalPayment(row) {
    return (row.details && row.details.payment) || row.payment || {};
  }

  function isRenewalSimpleReview(row, actions) {
    const codes = (actions || row.available_actions || []).map((a) => a.code);
    if (codes.some((c) => ['admin_approve', 'start_renewal', 'lead_approve', 'verify_auto_renew'].includes(c))) {
      return false;
    }
    const st = String(row.status || '').toLowerCase();
    return codes.includes('update_renewal') || codes.includes('mark_renewed')
      || ['renewal_in_progress', 'payment_pending', 'payment_recorded', 'finance_pending', 'payment_failed', 'on_hold'].includes(st);
  }

  function renewalReviewDetails(row) {
    const d = row.details || {};
    const acct = row.account_details || d.account_details || {};
    const pay = renewalPayment(row);
    const hasReceipt = !!(row.has_payment_receipt || pay.payment_slip_path || pay.payment_slip_name);
    const receiptName = pay.payment_slip_name || row.payment_slip_name || '';
    const amount = Number(pay.actual_amount != null && pay.actual_amount !== '' ? pay.actual_amount : (row.actual_amount || row.estimated_amount || 0));
    const receiptRequired = amount > 0;
    const receiptError = !!(ctx && ctx.receiptError) && receiptRequired && !hasReceipt;
    const alert = receiptError
      ? `<p class="ams-wf-inline-alert" role="alert">Payment receipt is required to close this request. Click <strong>Update</strong> to upload it.</p>`
      : '';
    return `
      <section class="ams-wf-card">
        <h3>Current details</h3>
        ${alert}
        ${defGrid([
          ['Renewal request', esc(row.renewal_no || '—')],
          ['Asset', `${esc(row.asset_name || '—')} <small>${esc(row.display_asset_id || '')}</small>`],
          ['Requestor', esc(d.requested_by_name || '—')],
          ['Assigned employee', esc(d.raised_for_name || row.assigned_user_name || '—')],
          ['Current expiry', esc(row.current_expiry || '—')],
          ['Product / plan', esc(acct.product_service_name || row.product_plan || '—')],
          ['Login email', esc(maskEmail(acct.login_email || pay.account_emails))],
          ['New plan', esc(pay.new_plan || row.product_plan || '—')],
          ['New expiry', esc(pay.new_expiry || row.requested_expiry || '—')],
          ['Amount', esc(pay.actual_amount != null && pay.actual_amount !== '' ? pay.actual_amount : (row.actual_amount || row.estimated_amount || '—'))],
          ['Currency', esc(pay.currency || row.currency || '—')],
          ['Receipt', hasReceipt ? esc(receiptName || 'Attached') : 'Not attached', {
            id: 'wf-rnw-receipt-view',
            required: receiptRequired,
            error: receiptError ? 'Attach a payment receipt before closing this request.' : '',
          }],
          ['Reason', esc(d.request_reason || '—')],
        ])}
      </section>`;
  }

  function renewalEditForm(row) {
    const acct = row.account_details || (row.details && row.details.account_details) || {};
    const pay = renewalPayment(row);
    const today = new Date().toISOString().slice(0, 10);
    const startVal = pay.subscription_start || today;
    const badExpiry = Number(row.needs_expiry_correction || 0) === 1;
    const expiryVal = badExpiry ? '' : (pay.new_expiry || row.requested_expiry || '');
    const amountVal = pay.actual_amount != null && pay.actual_amount !== ''
      ? pay.actual_amount
      : (row.display_amount || row.estimated_amount || '');
    const currencyVal = pay.currency || row.currency || 'INR';
    const emailVal = pay.account_emails || acct.login_email || acct.recovery_contact_email || '';
    const hasReceipt = !!(row.has_payment_receipt || pay.payment_slip_path || pay.payment_slip_name);
    const receiptName = pay.payment_slip_name || row.payment_slip_name || '';
    const receiptErr = (ctx && ctx.receiptError && !hasReceipt)
      ? `<small class="ams-field-error" role="alert">Payment receipt is required to close this request.</small>`
      : '';
    return `
      <section class="ams-wf-card">
        <h3>Update renewal</h3>
        <p class="ams-muted">Fields marked ${reqStar()} are required. Attach a receipt, then click <strong>Save</strong>.</p>
        ${badExpiry ? `<p class="ams-wf-inline-alert" role="alert">Current “new expiry” is still the old/past date. Enter a future plan end before saving.</p>` : ''}
        ${ctx && ctx.receiptError && !hasReceipt ? `<p class="ams-wf-inline-alert" role="alert">Payment receipt is required to close this request.</p>` : ''}
        <div class="ams-form-grid">
          <label><span>New plan${reqStar()}</span><input type="text" id="wf-new-plan" value="${esc(pay.new_plan || row.product_plan || '')}" required></label>
          <label><span>Billing cycle</span><input type="text" id="wf-billing" value="${esc(pay.billing_cycle || acct.billing_cycle || '')}"></label>
          <label><span>Renewal start${reqStar()}</span><input type="date" id="wf-start" value="${esc(startVal)}" required></label>
          <label><span>New expiry${reqStar()}</span><input type="date" id="wf-expiry" value="${esc(expiryVal)}" min="${esc(today)}" required></label>
          <label><span>Actual amount${reqStar()}</span><input type="number" step="0.01" min="0" id="wf-actual" value="${esc(amountVal)}" required></label>
          <label><span>Currency${reqStar()}</span>${currencySelect('wf-currency', currencyVal)}</label>
          <label class="full"><span>Account / login email${reqStar()}</span><input type="email" id="wf-account-email" value="${esc(emailVal)}" required></label>
          <label><span>Invoice / bill no</span><input type="text" id="wf-invoice" value="${esc(pay.invoice || '')}"></label>
          <label class="full"><span>Notes</span><textarea id="wf-progress" rows="2"></textarea></label>
          <label class="full"><span>Payment receipt${reqStar()}</span>
            <input type="file" id="wf-rnw-receipt" accept=".pdf,.png,.jpg,.jpeg,.webp" class="${ctx && ctx.receiptError && !hasReceipt ? 'ams-field-invalid' : ''}">
            <small>${hasReceipt ? `Current file: ${esc(receiptName || 'Attached')}. Choose a file only to replace it.` : 'PDF or image. Required before you can close the request.'}</small>
            ${receiptErr}
          </label>
        </div>
      </section>`;
  }

  function closeRenewalDrawer() {
    closeDialog(document.getElementById('ams-wf-drawer'));
  }

  function unwrapRow(res) {
    if (!res) return null;
    if (res.id) return res;
    return res.data || res.row || null;
  }

  function canCloseRenewalRequest(row) {
    if (!row || ctx.readOnly || renewalIsClosed(row)) return false;
    const codes = (row.available_actions || []).map((a) => a.code);
    if (codes.includes('mark_renewed')) return true;
    return !!ctx.renewalSaved;
  }

  function renderRenewalFooter() {
    const footer = document.getElementById('ams-wf-footer');
    if (!footer) return;
    const row = ctx.row || {};
    const readOnly = !!ctx.readOnly || renewalIsClosed(row);
    const editing = ctx.renewalMode === 'edit';
    const canUpdate = !readOnly && isRenewalSimpleReview(row, row.available_actions || []);
    const canCloseReq = !editing && canCloseRenewalRequest(row);
    let extra = '';
    if (canUpdate && !editing) {
      extra = `<button type="button" class="ams-btn ams-btn-secondary" id="ams-wf-renewal-update">Update</button>`;
      if (canCloseReq) {
        extra += `<button type="button" class="ams-btn ams-btn-primary" id="ams-wf-renewal-close-req">Close request</button>`;
      }
    } else if (canUpdate && editing) {
      extra = `<button type="button" class="ams-btn ams-btn-primary" id="ams-wf-renewal-save">Save</button>`;
    }
    footer.innerHTML = `<button type="button" class="ams-btn ams-btn-secondary" id="ams-wf-close-foot">Close</button>
      <div class="ams-wf-action-group">${extra}</div>`;
    footer.querySelector('#ams-wf-close-foot')?.addEventListener('click', closeRenewalDrawer);
    footer.querySelector('#ams-wf-renewal-update')?.addEventListener('click', () => {
      openRenewal(row, {
        onDone: ctx.onDone,
        renewalMode: 'edit',
        renewalSaved: ctx.renewalSaved,
        receiptError: ctx.receiptError,
      });
    });
    footer.querySelector('#ams-wf-renewal-save')?.addEventListener('click', () => saveRenewalReview());
    footer.querySelector('#ams-wf-renewal-close-req')?.addEventListener('click', () => closeRenewalRequest());
  }

  function footerActions(actions) {
    const footer = document.getElementById('ams-wf-footer');
    if (!footer) return;
    if (ctx && ctx.kind === 'renewal' && isRenewalSimpleReview(ctx.row || {}, actions)) {
      renderRenewalFooter();
      return;
    }
    const list = actions || [];
    const btns = list.map((a) => {
      const tone = a.tone === 'danger' ? 'ams-btn-danger' : (a.tone === 'secondary' ? 'ams-btn-secondary' : 'ams-btn-primary');
      return `<button type="button" class="ams-btn ${tone}" data-wf-action="${esc(a.code)}">${esc(a.label)}</button>`;
    }).join('');
    footer.innerHTML = `<button type="button" class="ams-btn ams-btn-secondary" id="ams-wf-close-foot">Close</button>
      <div class="ams-wf-action-group">${btns || '<span class="ams-muted">No actions available in this stage.</span>'}</div>`;
    footer.querySelector('#ams-wf-close-foot')?.addEventListener('click', () => closeDialog(document.getElementById('ams-wf-drawer')));
    footer.querySelectorAll('[data-wf-action]').forEach((btn) => {
      btn.addEventListener('click', () => handleAction(btn.getAttribute('data-wf-action')));
    });
  }

  async function saveRenewalReview() {
    const plan = (document.getElementById('wf-new-plan')?.value || '').trim();
    const start = (document.getElementById('wf-start')?.value || '').trim();
    const expiry = (document.getElementById('wf-expiry')?.value || '').trim();
    const amount = Number(document.getElementById('wf-actual')?.value || 0);
    const email = (document.getElementById('wf-account-email')?.value || '').trim();
    const errors = [];
    if (!plan) errors.push({ id: 'wf-new-plan', message: 'Enter the new / renewed plan name.' });
    if (!start) errors.push({ id: 'wf-start', message: 'Enter the renewal start date.' });
    if (!expiry) errors.push({ id: 'wf-expiry', message: 'Enter the new expiry date.' });
    if (!(amount > 0)) errors.push({ id: 'wf-actual', message: 'Enter the actual amount (greater than 0).' });
    if (!email || !email.includes('@')) errors.push({ id: 'wf-account-email', message: 'Enter the subscription account / login email.' });
    if (errors.length) {
      showWfFormErrors(errors);
      return;
    }
    try {
      const payload = collectRenewalPayload('update_renewal');
      let updated = unwrapRow(await api.post(`lifecycle/renewals/${ctx.row.id}/action`, payload));
      const file = document.getElementById('wf-rnw-receipt')?.files?.[0];
      if (file && api.postForm) {
        const fd = new FormData();
        fd.append('payment_receipt', file);
        updated = unwrapRow(await api.postForm(`lifecycle/renewals/${ctx.row.id}/attach-receipt`, fd)) || updated;
      }
      const fresh = updated && updated.id ? updated : Object.assign({}, ctx.row, payload);
      api.toast('Details saved. Use Close request to complete this renewal.');
      if (typeof ctx.onDone === 'function') await ctx.onDone();
      openRenewal(fresh, { onDone: ctx.onDone, renewalMode: 'view', renewalSaved: true });
    } catch (e) {
      const msg = e.message || 'Could not save renewal.';
      if (/receipt/i.test(msg)) {
        showWfFormErrors([{ id: 'wf-rnw-receipt', message: msg }]);
        return;
      }
      api.toast(msg, true);
    }
  }

  async function closeRenewalRequest() {
    const row = ctx.row || {};
    const pay = renewalPayment(row);
    const amount = Number(pay.actual_amount != null && pay.actual_amount !== '' ? pay.actual_amount : (row.actual_amount || 0));
    const hasReceipt = !!(row.has_payment_receipt || pay.payment_slip_path || pay.payment_slip_name);
    const pendingFile = document.getElementById('wf-rnw-receipt')?.files?.[0];
    if (amount > 0 && !hasReceipt && !pendingFile) {
      if (ctx.renewalMode === 'edit') {
        showWfFormErrors([{ id: 'wf-rnw-receipt', message: 'Payment receipt is required to close this request.' }]);
        return;
      }
      openRenewal(row, {
        onDone: ctx.onDone,
        renewalMode: 'view',
        renewalSaved: ctx.renewalSaved,
        receiptError: true,
      });
      document.getElementById('wf-rnw-receipt-view')?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
      return;
    }
    await handleAction('mark_renewed');
  }

  function renewalIsClosed(row) {
    return ['awaiting_access_confirm', 'renewed', 'completed', 'rejected', 'cancelled', 'do_not_renew']
      .includes(String(row && row.status || '').toLowerCase());
  }

  function collectRepairPayload(action) {
    const payload = { action };

    const val = (id) => document.getElementById(id)?.value;

    if (action === 'approve_repair') {

      payload.expected_repair_date = val('wf-expected-repair-date') || '';

      payload.expected_completion = payload.expected_repair_date;

      payload.admin_notes = val('wf-admin-notes') || '';

      payload.notes = payload.admin_notes;

      payload.resolution = payload.admin_notes || 'Repair approved.';

      payload.admin_assessment = payload.admin_notes;

    } else if (action === 'start_repair') {
      payload.service_type = val('wf-service-type') || '';

      payload.service_route = payload.service_type === 'paid' ? 'external' : payload.service_type;
      payload.vendor = val('wf-vendor') || '';
      payload.expected_completion = val('wf-expected') || '';
      payload.estimated_cost = val('wf-est-cost') || '';
      payload.repair_notes = val('wf-repair-notes') || '';
      payload.warranty_claim_no = val('wf-warranty-claim') || '';
      payload.warranty_claim_notes = val('wf-warranty-notes') || '';
    } else if (action === 'update_repair') {
      payload.progress_notes = val('wf-progress') || '';
      payload.expected_completion = val('wf-expected') || '';
      payload.vendor_documents_note = val('wf-vendor-docs') || '';
      payload.notes = payload.progress_notes;
    } else if (action === 'complete_repair') {
      payload.outcome = 'repaired';
      payload.diagnosis = val('wf-diagnosis') || '';
      payload.work_performed = val('wf-work-done') || '';
      payload.work_done = payload.work_performed;
      payload.completion_date = val('wf-completion-date') || '';
      payload.testing_result = val('wf-testing') || '';
      payload.asset_condition = val('wf-asset-condition') || '';
      payload.completion_notes = val('wf-completion-notes') || '';
      payload.actual_cost = val('wf-actual-cost') || '';
      payload.invoice = val('wf-invoice') || '';
      payload.warranty_claim_result = val('wf-claim-result') || '';
      payload.warranty_provider = val('wf-w-provider') || '';
      payload.warranty_start = val('wf-w-start') || '';
      payload.warranty_end = val('wf-w-end') || '';
    } else if (action === 'send_receipt_to_finance') {
      payload.actual_cost = val('wf-finance-amount') || '';
      payload.invoice = val('wf-finance-invoice') || '';
      payload.finance_notes = val('wf-finance-notes') || '';
    }
    return payload;
  }

  function collectRenewalPayload(action) {
    const payload = { action };
    const val = (id) => document.getElementById(id)?.value;
    if (action === 'admin_approve') {
      payload.notes = val('wf-admin-notes') || '';
    } else if (action === 'start_renewal') {
      payload.estimated_amount = val('wf-rnw-amount') || 0;
      payload.currency = val('wf-rnw-currency') || 'INR';
      payload.requested_expiry = val('wf-rnw-expiry') || '';
      payload.justification = val('wf-rnw-notes') || '';
    } else if (action === 'update_renewal') {
      payload.progress_notes = val('wf-progress') || '';
      payload.new_plan = val('wf-new-plan') || '';
      payload.product_plan = payload.new_plan || val('wf-rnw-plan') || '';
      payload.billing_cycle = val('wf-billing') || '';
      payload.renewal_start = val('wf-start') || '';
      payload.new_expiry = val('wf-expiry') || '';
      payload.requested_expiry = payload.new_expiry;
      payload.actual_amount = val('wf-actual') || val('wf-rnw-amount') || 0;
      payload.estimated_amount = payload.actual_amount;
      payload.amount = payload.actual_amount;
      payload.currency = val('wf-currency') || val('wf-rnw-currency') || 'INR';
      payload.account_emails = val('wf-account-email') || '';
      payload.emails = payload.account_emails;
      payload.login_email = payload.account_emails;
      payload.invoice = val('wf-invoice') || '';
    } else if (action === 'mark_renewed') {
      const pay = renewalPayment(ctx.row || {});
      payload.new_plan = val('wf-new-plan') || pay.new_plan || ctx.row.product_plan || '';
      payload.product_plan = payload.new_plan;
      payload.billing_cycle = val('wf-billing') || pay.billing_cycle || '';
      payload.renewal_start = val('wf-start') || pay.subscription_start || pay.renewal_start || '';
      payload.new_expiry = val('wf-expiry') || pay.new_expiry || ctx.row.requested_expiry || '';
      payload.requested_expiry = payload.new_expiry;
      payload.actual_amount = val('wf-actual') || pay.actual_amount || ctx.row.actual_amount || '';
      payload.amount = payload.actual_amount;
      payload.currency = val('wf-currency') || pay.currency || ctx.row.currency || 'INR';
      payload.account_emails = val('wf-account-email') || pay.account_emails || '';
      payload.emails = payload.account_emails;
      payload.login_email = payload.account_emails;
      payload.invoice = val('wf-invoice') || pay.invoice || '';
      payload.access_verification_result = val('wf-access-result') || pay.access_verification || '';
    } else if (action === 'verify_auto_renew') {
      payload.renewed = val('wf-auto-ok') === 'yes' ? 1 : 0;
      payload.confirmed = payload.renewed;
      payload.new_expiry = val('wf-expiry') || '';
      payload.actual_amount = val('wf-actual') || '';
      payload.currency = val('wf-currency') || 'INR';
      payload.notes = val('wf-rnw-notes') || '';
    } else if (action === 'send_payment_to_finance') {
      payload.actual_amount = val('wf-rnw-finance-amount') || val('wf-actual') || '';
      payload.currency = val('wf-rnw-finance-currency') || val('wf-currency') || 'INR';
      payload.invoice = val('wf-rnw-finance-invoice') || val('wf-invoice') || '';
      payload.notes = val('wf-rnw-finance-notes') || '';
      payload.new_expiry = val('wf-expiry') || '';
      payload.account_emails = val('wf-rnw-finance-email') || val('wf-account-email') || '';
      payload.emails = payload.account_emails;
      payload.login_email = payload.account_emails;
    }
    return payload;
  }

  function confirmPrompt({ title, sub, requireReason, confirmLabel, danger }) {
    return new Promise((resolve) => {
      const dialog = document.getElementById('ams-wf-confirm-dialog');
      const titleEl = document.getElementById('ams-wf-confirm-title');
      const subEl = document.getElementById('ams-wf-confirm-sub');
      const reason = document.getElementById('ams-wf-confirm-reason');
      const wrap = document.getElementById('ams-wf-confirm-reason-wrap');
      const ok = document.getElementById('ams-wf-confirm-ok');
      if (titleEl) titleEl.textContent = title || 'Confirm';
      if (subEl) subEl.textContent = sub || '';
      if (wrap) wrap.hidden = !requireReason;
      if (reason) reason.value = '';
      if (ok) {
        ok.textContent = confirmLabel || 'Confirm';
        ok.type = 'button';
        ok.className = `ams-btn ${danger ? 'ams-btn-danger' : 'ams-btn-primary'}`;
      }
      const onClose = () => {
        cleanup();
        resolve(null);
      };
      const onOk = (e) => {
        e.preventDefault();
        e.stopPropagation();
        const text = (reason?.value || '').trim();
        if (requireReason && !text) {
          api.toast('A reason is required.', true);
          return;
        }
        cleanup();
        closeDialog(dialog);
        resolve({ reason: text });
      };
      const onSubmit = (e) => {
        e.preventDefault();
        onOk(e);
      };
      function cleanup() {
        document.getElementById('ams-wf-confirm-form')?.removeEventListener('submit', onSubmit);
        ok?.removeEventListener('click', onOk);
        document.querySelectorAll('[data-ams-wf-confirm-close]').forEach((b) => b.removeEventListener('click', onClose));
      }
      document.getElementById('ams-wf-confirm-form')?.addEventListener('submit', onSubmit);
      ok?.addEventListener('click', onOk);
      document.querySelectorAll('[data-ams-wf-confirm-close]').forEach((b) => b.addEventListener('click', onClose));
      openDialog(dialog);
      api.icons?.();
    });
  }

  async function handleAction(action) {
    if (!ctx.row || !action) return;

    if (ctx.kind === 'repair' && action === 'approve_repair') {
      const date = (document.getElementById('wf-expected-repair-date')?.value || '').trim();
      if (!date) {
        api.toast('Enter the expected repair date to approve.', true);
        document.getElementById('wf-expected-repair-date')?.focus();
        return;
      }
    }
    if (ctx.kind === 'repair' && action === 'start_repair') {
      const type = (document.getElementById('wf-service-type')?.value || '').trim();
      if (!type) {
        api.toast('Select Warranty Service or Paid Service.', true);
        document.getElementById('wf-service-type')?.focus();
        return;
      }
      if (type === 'paid') {
        const cost = Number(document.getElementById('wf-est-cost')?.value || 0);
        if (!(cost > 0)) {
          api.toast('Enter estimated cost for Paid Service.', true);
          document.getElementById('wf-est-cost')?.focus();
          return;
        }
      }
    }
    if (ctx.kind === 'repair' && action === 'complete_repair') {
      document.querySelectorAll('[data-wf-complete-fields]').forEach((el) => { el.hidden = false; });
      const work = (document.getElementById('wf-work-done')?.value || '').trim();
      if (!work) {
        api.toast('Enter work performed before marking repair work completed.', true);
        document.getElementById('wf-work-done')?.focus();
        return;
      }
      if (serviceTypeOf(ctx.row) === 'paid') {
        const cost = Number(document.getElementById('wf-actual-cost')?.value || 0);
        if (!(cost > 0)) {
          api.toast('Enter actual cost for Paid Service completion.', true);
          document.getElementById('wf-actual-cost')?.focus();
          return;
        }
      }
    }

    const needsReason = ['reject', 'lead_reject', 'admin_reject', 'request_info', 'lead_request_info'].includes(action);
    const needsConfirm = ['forward_to_admin', 'approve_repair', 'admin_approve', 'complete_repair',
      'start_renewal', 'mark_renewed', 'lead_approve', 'send_receipt_to_finance', 'send_payment_to_finance'].includes(action) || needsReason;

    let confirmed = { reason: '' };
    if (needsConfirm) {
      const labels = {
        reject: 'Reject request',
        lead_reject: 'Reject renewal',
        admin_reject: 'Reject renewal',
        request_info: 'Request information',
        forward_to_admin: 'Approve & forward',
        approve_repair: 'Approve repair',
        admin_approve: 'Approve renewal',
        complete_repair: 'Mark repair work completed',
        start_renewal: 'Start renewal',
        mark_renewed: 'Close request',
        lead_approve: 'Approve & forward',
        send_receipt_to_finance: finLabel('Send to Finance', 'Record payment evidence'),
        send_payment_to_finance: finLabel('Send to Finance', 'Record payment evidence'),
      };
      confirmed = await confirmPrompt({
        title: labels[action] || 'Confirm action',
        sub: needsReason
          ? 'Provide a clear rejection reason. The request will be closed as Rejected.'
          : (action === 'send_receipt_to_finance' || action === 'send_payment_to_finance'
            ? 'Creates a Finance request, updates asset dates, and marks this renewal Completed (same as physical repairs).'
            : (action === 'mark_renewed'
              ? 'This closes the renewal request, updates the asset dates, and moves it to access verification.'
              : (action === 'complete_repair' && serviceTypeOf(ctx.row) === 'paid'
                ? 'Paid Service will move to Finance Handoff Pending (not Completed yet).'
                : (action === 'forward_to_admin' || action === 'lead_approve'
                  ? 'This approves the request and forwards it to Asset Management Admin.'
                  : 'This advances the workflow. Continue?')))),
        requireReason: needsReason,
        confirmLabel: labels[action] || 'Confirm',
        danger: action.includes('reject'),
      });
      if (!confirmed) return;
    }

    try {
      if (ctx.kind === 'repair') {
        const payload = collectRepairPayload(action);
        if (needsReason) {
          payload.reason = confirmed.reason;
          payload.rejection_reason = confirmed.reason;
          payload.resolution = confirmed.reason;
          payload.notes = confirmed.reason;
        }
        if (action === 'start_repair' && !payload.service_type) {
          api.toast('Select Warranty Service or Paid Service.', true);
          return;
        }
        if (action === 'complete_repair' && !payload.work_performed) {
          api.toast('Work performed is required.', true);
          return;
        }

        if (action === 'send_receipt_to_finance') {
          const fileInput = document.getElementById('wf-repair-receipt');
          if (fileInput?.files?.length && api.postForm) {
            const fd = new FormData();
            fd.append('payment_receipt', fileInput.files[0]);
            await api.postForm(`ops/${ctx.row.id}/attach-receipt`, fd);
          } else if (!ctx.row.has_payment_receipt && !(ctx.row.details && ctx.row.details.payment_receipt_path)) {
            api.toast('Choose a payment receipt file first.', true);
            document.getElementById('wf-repair-receipt')?.focus();
            return;
          }
        }

        const updated = unwrapRow(await api.post(`ops/${ctx.row.id}/status`, payload)) || {};
        const msg = action === 'forward_to_admin'
          ? 'Approved and forwarded to Asset Management Admin.'
          : (action === 'reject'
            ? 'Repair request rejected.'
            : (action === 'request_info'
              ? 'Information requested from the requester.'
          : (action === 'send_receipt_to_finance'
          ? finLabel(
            'Receipt sent to Finance — refresh status after Finance completes the request.',
            'Payment evidence recorded — repair completed.'
          )
          : (action === 'sync_finance'
            ? 'Finance status refreshed.'
          : (action === 'complete_repair' && serviceTypeOf(Object.assign({}, ctx.row, updated || {})) === 'paid'
            ? 'Repair work completed — Finance handoff pending.'
            : 'Repair updated.')))));
        api.toast(msg);

        if (action === 'send_receipt_to_finance' && String(updated?.status || '').toLowerCase() === 'completed') {
          closeDialog(document.getElementById('ams-wf-drawer'));
          if (typeof ctx.onDone === 'function') await ctx.onDone();
          return;
        }
        if (['approve_repair', 'start_repair', 'complete_repair', 'update_repair', 'send_receipt_to_finance'].includes(action) && updated?.id) {
          openRepair(updated, { onDone: ctx.onDone });
          if (typeof ctx.onDone === 'function') await ctx.onDone();
          return;
        }
        closeDialog(document.getElementById('ams-wf-drawer'));
        if (typeof ctx.onDone === 'function') await ctx.onDone();
        return;
      }

      const payload = collectRenewalPayload(action);
      if (needsReason) {
        payload.reason = confirmed.reason;
        payload.rejection_reason = confirmed.reason;
        payload.notes = confirmed.reason;
      }
      if (action === 'mark_renewed') {
        if (!payload.new_expiry || !payload.renewal_start) {
          api.toast('Renewal start and expiry dates are required.', true);
          return;
        }
      }
      if (action === 'send_payment_to_finance') {
        const hasReceipt = !!(ctx.row.has_payment_receipt
          || (ctx.row.details && ctx.row.details.payment && ctx.row.details.payment.payment_slip_path)
          || (ctx.row.payment && ctx.row.payment.payment_slip_path));
        const fileInput = document.getElementById('wf-rnw-receipt') || document.getElementById('wf-receipt-file');
        if (!hasReceipt && !(fileInput?.files?.length)) {
          api.toast(`Add the payment receipt first. ${finVerb()} unlocks after the receipt is saved.`, true);
          document.getElementById('wf-rnw-receipt')?.focus();
          return;
        }
        if (fileInput?.files?.length && api.postForm) {
          const fd = new FormData();
          fd.append('payment_receipt', fileInput.files[0]);
          await api.postForm(`lifecycle/renewals/${ctx.row.id}/attach-receipt`, fd);
        }
      }
      if (action === 'forward_to_admin') payload.action = 'lead_approve';
      const updated = await api.post(`lifecycle/renewals/${ctx.row.id}/action`, payload);
      const msg = action === 'send_payment_to_finance'
        ? (hasFinance()
          ? 'Sent to Finance — renewal completed and assigned user updated (see History).'
          : 'Payment recorded. Assigned user can confirm access.')
        : (action === 'mark_renewed'
          ? (hasFinance() && Number(payload.actual_amount || 0) > 0
            ? `Renewal work saved. ${finVerb()} when ready.`
            : 'Renewal marked complete. Assigned user can confirm access.')
          : 'Renewal updated.');
      api.toast(msg);
      if (['admin_approve', 'start_renewal', 'mark_renewed', 'update_renewal', 'lead_approve', 'send_payment_to_finance'].includes(action)
        && (updated?.id || ctx.row.id)) {
        const fresh = updated?.id ? updated : ctx.row;
        if ((action === 'send_payment_to_finance' || action === 'mark_renewed')
          && ['awaiting_access_confirm', 'renewed', 'completed'].includes(String(fresh.status || '').toLowerCase())) {
          closeDialog(document.getElementById('ams-wf-drawer'));
          if (typeof ctx.onDone === 'function') await ctx.onDone();
          return;
        }
        openRenewal(fresh, { onDone: ctx.onDone });
        if (typeof ctx.onDone === 'function') await ctx.onDone();
        return;
      }
      closeDialog(document.getElementById('ams-wf-drawer'));
      if (typeof ctx.onDone === 'function') await ctx.onDone();
    } catch (e) {
      const msg = e.message || 'Action failed.';
      if (ctx.kind === 'renewal' && /receipt/i.test(msg)) {
        if (ctx.renewalMode === 'edit') {
          showWfFormErrors([{ id: 'wf-rnw-receipt', message: msg }]);
        } else {
          openRenewal(ctx.row || {}, {
            onDone: ctx.onDone,
            renewalMode: 'view',
            renewalSaved: ctx.renewalSaved,
            receiptError: true,
          });
        }
        return;
      }
      api.toast(msg, true);
    }
  }

  function openRepair(row, opts) {
    const readOnly = !!(opts && (opts.readOnly || row.is_terminal || row.read_only));
    ctx = { kind: 'repair', row, onDone: opts && opts.onDone, readOnly };
    const drawer = document.getElementById('ams-wf-drawer');
    const title = document.getElementById('ams-wf-title');
    const sub = document.getElementById('ams-wf-sub');
    const badges = document.getElementById('ams-wf-badges');
    const body = document.getElementById('ams-wf-body');
    if (!drawer || !body) {
      api.toast('Workflow drawer is not available on this page.', true);
      return;
    }
    const statusLabel = row.lifecycle_label || row.staff_status || label(row.status);
    if (title) title.textContent = `${row.ticket_no || 'Repair'} · ${row.asset_name || ''}`;
    if (sub) sub.textContent = row.asset_id || '';
    if (badges) {
      const d = row.details || {};
      badges.innerHTML = `<span class="ams-chip">${esc('Physical repair')}</span>
        ${d.linked_incident_no ? `<span class="ams-chip">From ${esc(d.linked_incident_no)}</span>` : ''}
        <span class="ams-chip ${chipClass(row.status)}">${esc(statusLabel)}</span>
        ${readOnly ? '<span class="ams-chip">History · Read only</span>' : ''}`;
    }
    body.innerHTML = repairBody(row);
    footerActions(readOnly ? [] : (row.available_actions || []));
    if (!readOnly) {
      bindRepairFinanceControls(row);
      bindStartRouteToggle();
    }
    openDialog(drawer);
    api.icons?.();
  }

  function bindStartRouteToggle() {
    const sel = document.getElementById('wf-service-type');
    const paid = document.getElementById('wf-paid-start-block');
    const war = document.getElementById('wf-warranty-start-block');
    if (!sel) return;
    const sync = () => {
      const v = sel.value;
      if (paid) paid.hidden = v !== 'paid';
      if (war) war.hidden = v !== 'warranty';
    };
    sel.addEventListener('change', sync);
    sync();
  }

  function bindRepairFinanceControls(row) {
    document.getElementById('wf-upload-receipt')?.addEventListener('click', async () => {
      const input = document.getElementById('wf-repair-receipt');
      if (!input?.files?.length) {
        api.toast('Choose a payment receipt file first.', true);
        return;
      }
      try {
        const fd = new FormData();
        fd.append('payment_receipt', input.files[0]);
        const res = await api.postForm(`ops/${row.id}/attach-receipt`, fd);
        api.toast('Payment receipt attached.');
        const updated = res?.data || res?.row || res;
        if (updated && updated.id) openRepair(updated, { onDone: ctx.onDone });
        else if (typeof ctx.onDone === 'function') await ctx.onDone();
      } catch (e) {
        api.toast(e.message || 'Upload failed.', true);
      }
    });
    document.getElementById('wf-send-receipt')?.addEventListener('click', () => {
      handleAction('send_receipt_to_finance');
    });
  }

  function openRenewal(row, opts) {
    const readOnly = !!(opts && (opts.readOnly || row.is_terminal || row.read_only || renewalIsClosed(row)));
    const actions = readOnly ? [] : (row.available_actions || []);
    const simple = isRenewalSimpleReview(row, actions);
    ctx = {
      kind: 'renewal',
      row,
      onDone: opts && opts.onDone,
      readOnly,
      renewalMode: simple ? ((opts && opts.renewalMode) || 'view') : 'view',
      renewalSaved: !!(opts && opts.renewalSaved),
      receiptError: !!(opts && opts.receiptError),
    };
    const drawer = document.getElementById('ams-wf-drawer');
    const title = document.getElementById('ams-wf-title');
    const sub = document.getElementById('ams-wf-sub');
    const badges = document.getElementById('ams-wf-badges');
    const body = document.getElementById('ams-wf-body');
    if (!drawer || !body) {
      api.toast('Workflow drawer is not available on this page.', true);
      return;
    }
    const statusLabel = row.lifecycle_label || row.staff_status || label(row.status);
    if (title) title.textContent = `${row.renewal_no || 'Renewal'} · ${row.asset_name || ''}`;
    if (sub) sub.textContent = row.display_asset_id || '';
    if (badges) {
      badges.innerHTML = `<span class="ams-chip">${esc('Digital renewal')}</span>
        <span class="ams-chip ${chipClass(row.status)}">${esc(statusLabel)}</span>
        ${readOnly ? '<span class="ams-chip">Read only</span>' : ''}`;
    }
    if (simple) {
      body.innerHTML = ctx.renewalMode === 'edit' ? renewalEditForm(row) : renewalReviewDetails(row);
    } else {
      const d = row.details || {};
      body.innerHTML = `
        <section class="ams-wf-card">
          <h3>Current details</h3>
          ${defGrid([
            ['Requestor', esc(d.requested_by_name || '—')],
            ['Assigned employee', esc(d.raised_for_name || row.assigned_user_name || '—')],
            ['Asset', `${esc(row.asset_name || '—')} <small>${esc(row.display_asset_id || '')}</small>`],
            ['Current expiry', esc(row.current_expiry || '—')],
            ['Reason', esc(d.request_reason || '—')],
          ])}
        </section>
        <section class="ams-wf-card">
          <h3>Subscription &amp; account</h3>
          ${renewalStageForm(row, actions)}
        </section>`;
    }
    footerActions(actions);
    bindWfFormErrorClear();
    openDialog(drawer);
    api.icons?.();
  }

  function init(a) {
    api = a;
    document.getElementById('ams-wf-close')?.addEventListener('click', () => closeDialog(document.getElementById('ams-wf-drawer')));
    document.getElementById('ams-wf-form')?.addEventListener('submit', (e) => e.preventDefault());
  }

  window.AMSRrWorkflow = { init, openRepair, openRenewal };
})();
