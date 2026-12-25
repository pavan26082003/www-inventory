(function () {
  'use strict';

  const state = { page: 1, timer: null, api: null, activeRequestId: null, forceFinanceForm: false };
  const esc = (v) => String(v == null ? '' : v).replace(/[&<>'"]/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]));
  const dateText = (v) => { if (!v) return '—'; const d = new Date(String(v).replace(' ', 'T')); return Number.isNaN(d.getTime()) ? esc(v) : d.toLocaleDateString(); };
  const chip = (v) => ['approved','fulfilled','completed','issued','provisioned','in_stock','received'].includes(String(v)) ? 'success' : ['rejected','cancelled','out_of_stock','not_available','finance_rejected'].includes(String(v)) ? 'danger' : ['submitted','processing','under_review','more_info_required','reserved','pending','pending_lead','procuring','sent','acquiring','payment_recorded','waiting_for_finance','preparing_purchase_plan'].includes(String(v)) ? 'warning' : 'info';
  const hasFinance = (row) => {
    if (row && typeof row.has_finance !== 'undefined') return !!row.has_finance;
    return !(window.AMS && window.AMS.hasFinance === false);
  };
  const finCopy = (financeText, localText, row) => (hasFinance(row) ? financeText : localText);

  const label = (v) => {
    const key = String(v || '').toLowerCase();
    const map = {
      pending_lead: 'Awaiting Team Lead',
      pending: 'Awaiting Admin',
    };
    if (map[key]) return map[key];
    return String(v || '').replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
  };

  function selOpt(value, current, text) {
    const v = String(value ?? '');
    return `<option value="${esc(v)}"${String(current ?? '') === v ? ' selected' : ''}>${esc(text ?? value)}</option>`;
  }

  function query() {
    const p = new URLSearchParams();
    p.set('page', state.page); p.set('limit', '25');
    const search = document.getElementById('ams-admin-request-search')?.value.trim();
    const status = document.getElementById('ams-admin-request-status')?.value;
    const type = document.getElementById('ams-admin-request-type')?.value;
    if (search) p.set('search', search);
    if (status) p.set('status', status);
    if (type) p.set('asset_type', type);
    return p.toString();
  }

  function setSummary(s) {
    const set = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = Number(v || 0); };
    set('ams-admin-total', s.total);
    set('ams-admin-pending', s.pending);
    set('ams-admin-approved', s.approved);
    set('ams-admin-progress', s.in_progress);
    set('ams-admin-closed', Number(s.rejected || 0) + Number(s.cancelled || 0));
  }

  function routeBadge(r) {
    const approval = String(r.asset_management_approval_status || r.approval_status || '').toLowerCase();
    const requestStatus = String(r.request_status || r.status || '').toLowerCase();
    const routeLabel = String(r.route_label || '').trim();

    if (approval === 'rejected' || requestStatus === 'rejected') {
      return '<span class="ams-route-chip danger"><span data-icon="circle-x"></span>' + esc(routeLabel || 'Rejected') + '</span>';
    }
    if (approval === 'pending_lead') {
      return '<span class="ams-route-chip review"><span data-icon="user-check"></span>' + esc(routeLabel || 'Awaiting Team Lead review') + '</span>';
    }
    if (approval !== 'approved') {
      return '<span class="ams-route-chip review"><span data-icon="shield-check"></span>' + esc(routeLabel || 'Awaiting AMS approval') + '</span>';
    }
    const target = (r.target_module || '').toLowerCase();
    if (target === 'finance' || r.digital_finance_request_no) {
      return '<span class="ams-route-chip finance"><span data-icon="landmark"></span>' + esc(r.digital_finance_request_no || 'Finance') + '</span>';
    }
    if (target === 'procurement' || target === 'inventory') return '<span class="ams-route-chip procurement"><span data-icon="truck"></span>Procurement</span>';
    if (r.asset_type === 'digital') return '<span class="ams-route-chip review"><span data-icon="file-text"></span>Digital fulfillment</span>';
    return '<span class="ams-route-chip success"><span data-icon="circle-check-big"></span>Approved</span>';
  }

  function canOpenAssignment(r) {
    if (r && r.can_open_assignment != null) return !!r.can_open_assignment;
    if (!r || r.asset_management_approval_status !== 'approved') return false;
    const rs = String(r.status || r.request_status || '').toLowerCase();
    const fs = String(r.fulfillment_internal_status || r.fulfillment_status || '').toLowerCase();
    if (['cancelled', 'rejected', 'completed', 'closed'].includes(rs)) return false;
    if (['fulfilled', 'completed', 'assigned'].includes(fs)) return false;
    return true;
  }

  function renderRows(api, rows) {
    const tbody = document.getElementById('ams-admin-request-rows');
    if (!tbody) return;
    if (!rows?.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="ams-empty">No submitted asset requests match the current filters.</td></tr>';
      return;
    }

    tbody.innerHTML = rows.map((r) => {
      const assignBtn = canOpenAssignment(r)
        ? '<button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-page="assignments">Assign</button>'
        : '';
      return `<tr class="ams-request-list-row" data-open-admin-request="${esc(r.id)}" tabindex="0" aria-label="Open details for request ${esc(r.request_no)}">
      <td><div class="ams-asset-cell"><strong>${esc(r.request_no)}</strong><small>${dateText(r.submitted_at || r.created_at)}</small></div></td>
      <td><div class="ams-asset-cell"><strong>${esc(r.requester_name || 'User')}</strong><small>${esc(r.employee_code || r.department_name || r.requester_email || '')}</small></div></td>
      <td><div class="ams-asset-cell"><strong>${esc(r.asset_name || 'Asset request')}</strong><small>${esc(r.asset_category || '')} · ${esc(r.quantity || 1)} ${esc(r.uom || '')}</small></div></td>
      <td><div class="ams-request-workflow-cell">${routeBadge(r)}<span class="ams-chip ${chip(r.asset_management_approval_status)}">${esc(label(r.asset_management_approval_status))}</span></div></td>
      <td>${esc(label(r.priority))}</td>
      <td><span class="ams-chip ${chip(r.fulfillment_internal_status || r.fulfillment_status)}">${esc(label(r.fulfillment_internal_status || r.fulfillment_status))}</span></td>
      <td><div class="ams-actions"><button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-view-request="${esc(r.id)}">${r.can_admin_review ? 'Review' : 'View status'}</button>${r.can_mark_received ? `<button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-receive-request="${esc(r.id)}">Received</button>` : ''}${assignBtn}</div></td>
    </tr>`;
    }).join('');

    tbody.querySelectorAll('[data-view-request]').forEach((b) => b.addEventListener('click', () => openStatus(api, Number(b.dataset.viewRequest))));
    tbody.querySelectorAll('[data-receive-request]').forEach((b) => b.addEventListener('click', () => confirmReceived(api, Number(b.dataset.receiveRequest))));
    tbody.querySelectorAll('[data-open-admin-request]').forEach((row) => {
      const open = () => openStatus(api, Number(row.dataset.openAdminRequest));
      row.addEventListener('click', (event) => {
        if (event.target.closest('button, a, input, select, textarea, label')) return;
        open();
      });
      row.addEventListener('keydown', (event) => {
        if (!['Enter', ' '].includes(event.key) || event.target.closest('button, a, input, select, textarea, label')) return;
        event.preventDefault();
        open();
      });
    });
  }

  function renderPager(api, p) {
    const count = document.getElementById('ams-admin-request-count');
    const pager = document.getElementById('ams-admin-request-pager');
    if (count) count.textContent = `${Number(p.total || 0)} request${Number(p.total || 0) === 1 ? '' : 's'}`;
    if (!pager) return;
    const page = Number(p.page || 1), pages = Number(p.pages || 1);
    pager.innerHTML = `<button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-prev ${page <= 1 ? 'disabled' : ''}>Previous</button><span class="ams-chip">Page ${page} of ${pages}</span><button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-next ${page >= pages ? 'disabled' : ''}>Next</button>`;
    pager.querySelector('[data-prev]')?.addEventListener('click', () => { if (page > 1) { state.page = page - 1; load(api); } });
    pager.querySelector('[data-next]')?.addEventListener('click', () => { if (page < pages) { state.page = page + 1; load(api); } });
  }

  async function load(api) {
    const data = await api.get(`admin/asset-requests?${query()}`);
    setSummary(data.summary || {});
    renderRows(api, data.rows || []);
    renderPager(api, data.pagination || {});
    api.icons();
  }

  const detail = (k, v, full = false) => `<div class="ams-meta${full ? ' full' : ''}"><span>${esc(k)}</span><strong>${esc(v || '—')}</strong></div>`;

  function timeline(events) {
    if (!events?.length) return '<div class="ams-empty-inline">No request events recorded yet.</div>';
    return events.map((e) => `<div class="ams-timeline-item"><span class="ams-timeline-dot"></span><div><strong>${esc(e.event_title || label(e.event_key))}</strong><p>${esc(e.event_note || '')}</p><small>${esc(e.created_by_module || 'system')} · ${esc(e.created_at || '')}</small></div></div>`).join('');
  }

  function flattenTransferOptions(transferable) {
    const opts = [];
    (transferable || []).forEach((m) => {
      (m.active_assignments || []).forEach((a) => {
        if (!a.assignment_id) return;
        opts.push({
          asset_id: m.asset_id,
          from_assignment_id: a.assignment_id,
          label: `${m.asset_name} (${m.asset_id}) · ${a.employee_name || a.employee_email || a.employee_grid_id || ('Seat ' + (a.seat_index || a.assignment_id))}`,
        });
      });
    });
    return opts;
  }

  function renderFinanceRequestForm(r, plan) {
    const billing = plan.billing_frequency || plan.subscription_type || 'Annual';
    const parts = [];
    parts.push('<div class="ams-availability-banner warning" id="ams-digital-plan-banner"><strong>Create Finance Request</strong><span>Fill product, seats, billing and cost details, then save the draft and send to Finance.</span></div>');
    parts.push('<div class="ams-detail-grid ams-review-detail-grid" id="ams-digital-plan-form">');
    parts.push('<label><span>Product name *</span><input id="ams-plan-product" required value="' + esc(plan.product_name || r.asset_name || '') + '"></label>');
    parts.push('<label><span>Digital category *</span><input id="ams-plan-category" required value="' + esc(plan.digital_category || plan.category || r.asset_category || '') + '"></label>');
    parts.push('<label><span>Plan / edition *</span><input id="ams-plan-edition" required value="' + esc(plan.plan_edition || '') + '"></label>');
    parts.push('<label><span>Seats *</span><input type="number" min="1" id="ams-plan-seats" required value="' + esc(plan.seats || r.quantity || 1) + '"></label>');
    parts.push('<label><span>Grid IDs</span><input id="ams-plan-grid-ids" value="' + esc(plan.grid_ids || '') + '" placeholder="EMP021, EMP025"></label>');
    parts.push('<label><span>Emails</span><input id="ams-plan-emails" value="' + esc(plan.emails || r.requester_email || '') + '"></label>');
    parts.push('<label><span>Billing frequency</span><select id="ams-plan-billing">'
      + selOpt('Monthly', billing, 'Monthly')
      + selOpt('Annual', billing, 'Annual')
      + selOpt('One Time', billing, 'One Time')
      + selOpt('Other', billing, 'Other')
      + '</select></label>');
    parts.push('<label><span>Duration</span><input id="ams-plan-duration" value="' + esc(plan.duration || r.digital_duration || '') + '"></label>');
    parts.push('<label><span>Subscription start requirement</span><input type="date" id="ams-plan-start-req" value="' + esc(plan.subscription_start_requirement || '') + '"></label>');
    parts.push('<label><span>Expected renewal</span><input type="date" id="ams-plan-renewal" value="' + esc(plan.expected_renewal || '') + '"></label>');
    parts.push('<label class="full"><span><input type="checkbox" id="ams-plan-auto-renewal"' + (plan.auto_renewal ? ' checked' : '') + '> Auto renewal</span></label>');
    parts.push('<label><span>Estimated amount</span><input type="number" step="0.01" id="ams-plan-amount" value="' + esc(plan.estimated_amount || 0) + '"></label>');
    parts.push('<label><span>Currency</span><input id="ams-plan-currency" value="' + esc(plan.currency || 'INR') + '"></label>');
    parts.push('<label><span>Tax amount</span><input type="number" step="0.01" id="ams-plan-tax" value="' + esc(plan.tax_amount || 0) + '"></label>');
    parts.push('<label><span>Vendor / provider</span><input id="ams-plan-vendor" value="' + esc(plan.vendor || plan.provider || '') + '"></label>');
    parts.push('<label class="full"><span>Business purpose</span><textarea id="ams-plan-purpose" rows="2">' + esc(plan.business_purpose || r.business_justification || '') + '</textarea></label>');
    parts.push('<label><span>Department</span><input id="ams-plan-department" value="' + esc(plan.department || r.department_name || '') + '"></label>');
    parts.push('<label><span>Cost center</span><input id="ams-plan-cost-center" value="' + esc(plan.cost_center || '') + '"></label>');
    parts.push('<label><span>Payment method requirement</span><input id="ams-plan-payment-method" value="' + esc(plan.payment_method_requirement || '') + '"></label>');
    parts.push('<label class="full"><span>Specifications</span><textarea id="ams-plan-specs" rows="2">' + esc(plan.specifications || r.asset_details || '') + '</textarea></label>');
    parts.push('<label class="full"><span>Notes</span><textarea id="ams-plan-notes" rows="2">' + esc(plan.notes || '') + '</textarea></label>');
    parts.push('</div>');
    parts.push('<div class="ams-admin-review-actions" style="justify-content:flex-start;gap:.5rem;flex-wrap:wrap">');
    parts.push('<button type="button" class="ams-btn ams-btn-secondary" id="ams-admin-save-plan"><span data-icon="save"></span>' + esc(finCopy('Save Finance Request Draft', 'Save Purchase Plan Draft', r)) + '</button>');
    if (r.can_request_finance) {
      parts.push('<button type="button" class="ams-btn ams-btn-primary" id="ams-admin-request-finance"><span data-icon="check"></span>' + esc(finCopy('Send to Finance', 'Confirm', r)) + '</button>');
    }
    parts.push('</div>');
    return parts.join('');
  }

  function renderFulfillmentActions(r) {
    const wrap = document.getElementById('ams-admin-fulfillment-actions');
    if (!wrap) return;
    const parts = [];
    const plan = r.digital_purchase_plan || {};
    const purchase = r.digital_purchase || {};
    const avail = r.availability || {};
    const isDigital = r.asset_type === 'digital';
    const transferable = avail.transferable_matches || [];
    const fs = String(r.fulfillment_status || r.fulfillment_internal_status || '');
    const hasTransferSeats = transferable.some((m) => (m.active_assignments || []).length > 0 || Number(m.assigned_seats || 0) > 0);
    const showFinanceForm = !!(r.can_save_purchase_plan
      || fs === 'preparing_purchase_plan'
      || (fs === 'transfer_available' && !hasTransferSeats));

    if (r.can_check_availability) {
      parts.push('<button type="button" class="ams-btn ams-btn-secondary" id="ams-admin-check-availability"><span data-icon="search"></span>Re-check Availability</button>');
    }

    // A) Available seats
    if (avail && avail.has_availability && (fs === 'available' || r.can_assign_available)) {
      const matches = avail.matches || [];
      parts.push(`<div class="ams-availability-banner success"><strong>${isDigital ? 'Unassigned digital seats available' : 'Matching registered assets available'}</strong><span>${esc(avail.message || '')}${matches.length ? ' · ' + matches.length + ' match(es)' : ''}</span></div>`);
      if (matches.length) {
        parts.push('<label><span>Select registered asset to assign</span><select id="ams-admin-assign-asset"><option value="">Select asset…</option>'
          + matches.map((m) => `<option value="${esc(m.asset_id)}">${esc(m.asset_name)} (${esc(m.asset_id)}${m.available_seats != null ? ' · ' + m.available_seats + ' seats' : ''})</option>`).join('')
          + '</select></label>');
        parts.push('<button type="button" class="ams-btn ams-btn-primary" id="ams-admin-assign-request"><span data-icon="badge-check"></span>Assign</button>');
      } else {
        parts.push('<button type="button" class="ams-btn ams-btn-primary" id="ams-admin-open-assignment" data-page="assignments"><span data-icon="badge-check"></span>Open Asset Assignment</button>');
      }
    }

    // B) Transferable seats
    if (r.can_transfer_digital || fs === 'transfer_available') {
      const transferOpts = flattenTransferOptions(transferable);
      parts.push(`<div class="ams-availability-banner warning"><strong>Transferable digital seats</strong><span>${esc(avail.message || 'Matching seats are assigned elsewhere. Transfer a seat to the requester, or create a Finance request.')}</span></div>`);
      if (transferOpts.length) {
        parts.push('<label><span>Select assignment to transfer</span><select id="ams-admin-transfer-assignment"><option value="">Select seat / assignment…</option>'
          + transferOpts.map((o) => `<option value="${esc(o.asset_id)}" data-from-assignment="${esc(o.from_assignment_id)}">${esc(o.label)}</option>`).join('')
          + '</select></label>');
        parts.push('<button type="button" class="ams-btn ams-btn-primary" id="ams-admin-transfer-assign"><span data-icon="arrow-left-right"></span>Transfer &amp; Assign to Requester</button>');
      }
      if (r.can_save_purchase_plan || showFinanceForm) {
        parts.push('<button type="button" class="ams-btn ams-btn-secondary" id="ams-admin-show-purchase-plan"><span data-icon="file-text"></span>Create Finance Request Instead</button>');
      }
    }

    if (r.can_start_procurement) {
      parts.push(`<div class="ams-availability-banner warning"><strong>No suitable registered asset</strong><span>${esc(avail.message || 'Register a new asset, or mark Procuring until the asset is available.')}</span></div>`);
      parts.push('<button type="button" class="ams-btn ams-btn-secondary" id="ams-admin-open-registration"><span data-icon="badge-plus"></span>Register New Asset</button>');
      parts.push('<button type="button" class="ams-btn ams-btn-primary" id="ams-admin-start-procurement"><span data-icon="truck"></span>Start Procurement</button>');
      parts.push('<button type="button" class="ams-btn ams-btn-secondary" id="ams-admin-open-tracking"><span data-icon="radar"></span>Open Asset Tracking</button>');
    }

    if (!isDigital && (fs === 'procuring' || r.target_module === 'procurement')) {
      parts.push(`<div class="ams-availability-banner warning"><strong>Procuring</strong><span>When the asset is ready, register it in AMS, then assign to fulfill this request.</span></div>`);
      parts.push('<button type="button" class="ams-btn ams-btn-primary" id="ams-admin-open-registration"><span data-icon="badge-plus"></span>Register Asset</button>');
      parts.push('<button type="button" class="ams-btn ams-btn-secondary" id="ams-admin-open-assignment" data-page="assignments"><span data-icon="badge-check"></span>Open Asset Assignment</button>');
    }

    if (!isDigital && (r.can_identify_asset || r.can_register_asset || (fs === 'received' || fs === 'awaiting_registration'))) {
      parts.push('<div class="ams-availability-banner success"><strong>Register exact received asset</strong><span>Fetch from source API, then register in AMS. Registration does not assign.</span></div>');
      parts.push('<label><span>Asset ID / Tag ID</span><input type="text" id="ams-admin-identify-identity" placeholder="Scan or type tag / asset ID" value="' + esc((r.identified_asset && r.identified_asset.asset_id) || r.identified_asset_id || '') + '"></label>');
      parts.push('<div class="ams-admin-review-actions" style="justify-content:flex-start">');
      parts.push('<button type="button" class="ams-btn ams-btn-secondary" id="ams-admin-identify-asset"><span data-icon="scan-line"></span>Fetch Asset</button>');
      parts.push('<button type="button" class="ams-btn ams-btn-primary" id="ams-admin-open-registration"><span data-icon="badge-plus"></span>Open Asset Registration</button>');
      parts.push('</div>');
    }

    if (r.can_assign_received && !(avail.matches && avail.matches.length) && !isDigital) {
      const prefill = esc((r.identified_asset && r.identified_asset.asset_id) || r.registered_asset_id || '');
      parts.push('<label><span>Assign asset ID</span><input type="text" id="ams-admin-assign-asset" placeholder="Asset ID from fetch" value="' + prefill + '"></label>');
      parts.push('<button type="button" class="ams-btn ams-btn-primary" id="ams-admin-assign-request"><span data-icon="badge-check"></span>Assign to Intended User</button>');
    }

    // C) Create Finance Request form (hidden on transfer_available until "Instead" is clicked)
    if (isDigital && (r.can_save_purchase_plan || r.can_request_finance)) {
      const hidePlan = fs === 'transfer_available' && !state.forceFinanceForm;
      parts.push('<div id="ams-digital-plan-wrap"' + (hidePlan ? ' hidden' : '') + '>');
      if (r.can_save_purchase_plan) {
        parts.push(renderFinanceRequestForm(r, plan));
      } else if (r.can_request_finance) {
        parts.push('<button type="button" class="ams-btn ams-btn-primary" id="ams-admin-request-finance"><span data-icon="check"></span>' + esc(finCopy('Send to Finance', 'Confirm', r)) + '</button>');
      }
      parts.push('</div>');
    }

    // D) waiting_for_finance
    if (r.can_sync_finance || r.can_confirm_finance || fs === 'waiting_for_finance') {
      const finNo = r.digital_finance_request_no || '';
      const local = !hasFinance(r) || !!r.digital_finance_local;
      parts.push(`<div class="ams-availability-banner warning"><strong>${local ? 'Confirm procurement' : 'Waiting for Finance'}${finNo ? ' — ' + esc(finNo) : ''}</strong><span>${local
        ? 'Finance is not connected. Confirm, then attach the bill and store it. Staff see <em>Acquiring</em>.'
        : 'Staff see <em>Acquiring</em>. Refresh Finance status after Finance signs off.'}</span></div>`);
      if (finNo) {
        parts.push('<div class="ams-meta"><span>' + esc(local ? 'Approval request' : 'Finance request') + '</span><strong>' + esc(finNo) + '</strong></div>');
      }
      if (r.can_sync_finance || !local) {
        parts.push('<button type="button" class="ams-btn ams-btn-secondary" id="ams-admin-sync-finance"><span data-icon="refresh-cw"></span>Refresh Finance Status</button>');
      }
      if (local && r.can_confirm_finance) {
        parts.push('<button type="button" class="ams-btn ams-btn-primary" id="ams-admin-confirm-finance"><span data-icon="check"></span>Confirm</button>');
      }
    }

    // E) finance_approved / can_record_purchase — payment form
    if (r.can_record_purchase || fs === 'finance_approved' || fs === 'purchase_pending') {
      parts.push('<div class="ams-availability-banner success"><strong>' + esc(finCopy('Finance approved — record payment', 'Confirmed — attach bill and store', r)) + '</strong><span>' + esc(finCopy('Purchase with Finance, then record payment details and attach the payment slip.', 'Attach the bill / invoice and store it on this request.', r)) + '</span></div>');
      parts.push('<div class="ams-detail-grid ams-review-detail-grid">');
      parts.push('<label><span>Provider / vendor</span><input id="ams-purchase-provider" value="' + esc(purchase.provider || plan.vendor || '') + '"></label>');
      parts.push('<label><span>Subscription reference</span><input id="ams-purchase-ref" value="' + esc(purchase.subscription_reference || '') + '"></label>');
      parts.push('<label><span>Order reference</span><input id="ams-purchase-order-ref" value="' + esc(purchase.order_reference || '') + '"></label>');
      parts.push('<label><span>Actual amount</span><input type="number" step="0.01" id="ams-purchase-amount" value="' + esc(purchase.actual_amount || plan.estimated_amount || '') + '"></label>');
      parts.push('<label><span>Currency</span><input id="ams-purchase-currency" value="' + esc(purchase.currency || plan.currency || 'INR') + '"></label>');
      parts.push('<label><span>Invoice number</span><input id="ams-purchase-invoice" value="' + esc(purchase.invoice_number || '') + '"></label>');
      parts.push('<label><span>Transaction ID</span><input id="ams-purchase-txn" value="' + esc(purchase.transaction_id || '') + '"></label>');
      parts.push('<label><span>Payment reference</span><input id="ams-purchase-pay-ref" value="' + esc(purchase.payment_reference || '') + '"></label>');
      parts.push('<label><span>Payment date</span><input type="date" id="ams-purchase-pay-date" value="' + esc(purchase.payment_date || '') + '"></label>');
      parts.push('<label><span>Purchase date</span><input type="date" id="ams-purchase-date" value="' + esc(purchase.purchase_date || '') + '"></label>');
      parts.push('<label><span>Activation date</span><input type="date" id="ams-purchase-activation" value="' + esc(purchase.activation_date || '') + '"></label>');
      parts.push('<label><span>Subscription start</span><input type="date" id="ams-purchase-start" value="' + esc(purchase.subscription_start || '') + '"></label>');
      parts.push('<label><span>Subscription end</span><input type="date" id="ams-purchase-end" value="' + esc(purchase.subscription_end || '') + '"></label>');
      parts.push('<label><span>Renewal date</span><input type="date" id="ams-purchase-renewal" value="' + esc(purchase.renewal_date || '') + '"></label>');
      parts.push('<label><span>Assigned emails</span><input id="ams-purchase-emails" value="' + esc(purchase.assigned_emails || plan.emails || r.requester_email || '') + '"></label>');
      parts.push('<label class="full"><span>Notes</span><textarea id="ams-purchase-notes" rows="2">' + esc(purchase.notes || '') + '</textarea></label>');
      parts.push('<label class="full"><span>' + esc(finCopy('Payment slip / receipt', 'Bill / invoice', r)) + '</span><input type="file" id="ams-purchase-slip" accept=".pdf,.png,.jpg,.jpeg,.webp"></label>');
      parts.push('</div>');
      parts.push('<button type="button" class="ams-btn ams-btn-primary" id="ams-admin-record-purchase"><span data-icon="receipt"></span>' + esc(finCopy('Record Payment', 'Attach bill and store', r)) + '</button>');
    }

    // F) payment_recorded / can_send_payment_to_finance
    if (fs === 'payment_recorded' || r.can_send_payment_to_finance) {
      const hasSlip = !!(purchase.payment_slip_path || purchase.payment_slip_name);
      parts.push('<div class="ams-availability-banner warning"><strong>' + esc(finCopy('Payment recorded', 'Bill attached', r)) + '</strong><span>' + (hasSlip
        ? (purchase.payment_slip_name ? esc(purchase.payment_slip_name) + '. ' : '') + esc(finCopy('Send payment details to Finance, then register.', 'Store the bill, then register the digital asset.', r))
        : esc(finCopy('Attach the payment slip, then send payment details to Finance.', 'Attach the bill file, then store it.', r))) + '</span></div>');
      if (!hasSlip) {
        parts.push('<label class="full"><span>' + esc(finCopy('Payment slip / receipt', 'Bill / invoice', r)) + '</span><input type="file" id="ams-attach-payment-slip" accept=".pdf,.png,.jpg,.jpeg,.webp"></label>');
        parts.push('<button type="button" class="ams-btn ams-btn-secondary" id="ams-admin-attach-slip"><span data-icon="paperclip"></span>' + esc(finCopy('Attach Payment Slip', 'Attach bill', r)) + '</button>');
      }
      if (r.can_send_payment_to_finance) {
        parts.push('<button type="button" class="ams-btn ams-btn-primary" id="ams-admin-send-payment-finance"><span data-icon="landmark"></span>' + esc(finCopy('Send Payment Details to Finance', 'Store bill', r)) + '</button>');
      }
    }

    // G) awaiting_registration
    if (isDigital && (r.can_register_asset || fs === 'awaiting_registration' || fs === 'purchased')) {
      parts.push('<div class="ams-availability-banner success"><strong>Register digital asset</strong><span>Register the license/subscription in AMS, then assign it to the intended user.</span></div>');
      parts.push('<button type="button" class="ams-btn ams-btn-primary" id="ams-admin-open-digital-registration"><span data-icon="badge-plus"></span>Register Digital Asset</button>');
      parts.push('<button type="button" class="ams-btn ams-btn-secondary" id="ams-admin-open-assignment" data-page="assignments"><span data-icon="badge-check"></span>Open Assignment</button>');
    }

    // H) awaiting_assignment
    if (isDigital && (r.can_assign_received || fs === 'awaiting_assignment')) {
      if (fs === 'awaiting_assignment' || r.registered_asset_id) {
        parts.push('<div class="ams-availability-banner success"><strong>Assign registered digital asset</strong><span>Assign the registered license/seat to the intended user to fulfill this request.</span></div>');
        const prefill = esc(r.registered_asset_id || '');
        parts.push('<label><span>Digital asset ID</span><input type="text" id="ams-admin-assign-asset" placeholder="Registered digital asset ID" value="' + prefill + '"></label>');
        parts.push('<button type="button" class="ams-btn ams-btn-primary" id="ams-admin-assign-request"><span data-icon="badge-check"></span>Assign to Intended User</button>');
      }
    }

    if (isDigital && (fs === 'not_available' || fs === 'finance_rejected')) {
      parts.push('<div class="ams-availability-banner danger"><strong>Not available</strong><span>Finance rejected or acquisition stopped. Staff see <em>Not Available Right Now</em>.</span></div>');
      if (r.can_save_purchase_plan && !showFinanceForm) {
        parts.push(renderFinanceRequestForm(r, plan));
      }
    }

    wrap.hidden = parts.length === 0;
    wrap.innerHTML = parts.join('');
  }

  function setReviewControls(r) {
    const box = document.getElementById('ams-admin-review-box');
    const actions = document.getElementById('ams-admin-review-actions');
    const postActions = document.getElementById('ams-admin-post-approval-actions');
    const comment = document.getElementById('ams-admin-review-comment');
    const help = document.getElementById('ams-admin-review-help');
    const footerHelp = document.getElementById('ams-admin-review-footer-help');
    const banner = document.getElementById('ams-admin-route-banner');
    const needProcurementBtn = document.getElementById('ams-admin-need-procurement');
    const gotoAssign = document.getElementById('ams-admin-goto-assignment');
    const isDigital = r.asset_type === 'digital';
    const fs = String(r.fulfillment_status || r.fulfillment_internal_status || '').toLowerCase();
    const approved = r.asset_management_approval_status === 'approved';
    const closedFs = ['fulfilled', 'completed', 'assigned', 'procuring'].includes(fs);

    if (comment) comment.value = '';
    const canReview = !!r.can_admin_review;
    const showAssign = !canReview && canOpenAssignment(r);
    const showNeedProcurement = !canReview && approved && !isDigital && !closedFs;
    if (box) box.hidden = !canReview;
    if (actions) actions.hidden = !canReview;
    if (needProcurementBtn) needProcurementBtn.hidden = !showNeedProcurement;
    if (gotoAssign) gotoAssign.hidden = !showAssign;
    if (postActions) postActions.hidden = !(showNeedProcurement || showAssign);

    const fulfillmentActions = document.getElementById('ams-admin-fulfillment-actions');
    // During review, only Reject / Approve — Need Procurement and Assign appear after approval.
    if (fulfillmentActions) fulfillmentActions.hidden = true;

    if (help) {
      help.textContent = isDigital
        ? 'Approve or Reject only. After approval, Assign appears. Approve checks unassigned / transferable seats; otherwise prepare a Finance request.'
        : 'Approve or Reject only. After approval, Need Procurement and Assign appear.';
    }

    if (banner) {
      if (r.asset_management_approval_status === 'approved') {
        banner.className = 'ams-route-status-banner success';
        const fs = String(r.fulfillment_status || r.fulfillment_internal_status || '');
        if (isDigital) {
          if (fs === 'available') {
            banner.innerHTML = '<strong>Approved — seats available</strong><span>Assign an unassigned digital seat. Staff see Acquiring.</span>';
          } else if (fs === 'transfer_available') {
            banner.innerHTML = '<strong>Approved — transferable seats</strong><span>Transfer a seat to the requester, or create a Finance request. Staff see Acquiring.</span>';
          } else if (fs === 'preparing_purchase_plan' || fs === 'purchase_plan_required') {
            banner.innerHTML = hasFinance(r)
              ? '<strong>Approved — create Finance request</strong><span>Complete the Finance request draft, then send to Finance. Staff see Acquiring.</span>'
              : '<strong>Create procurement</strong><span>Save the purchase details, then Confirm. Next: attach bill and store. Staff see Acquiring.</span>';
          } else if (fs === 'waiting_for_finance') {
            banner.className = 'ams-route-status-banner warning';
            banner.innerHTML = hasFinance(r)
              ? ('<strong>Waiting for Finance' + (r.digital_finance_request_no ? ' — ' + esc(r.digital_finance_request_no) : '') + '</strong><span>Staff see Acquiring. Refresh status or confirm when Finance approves.</span>')
              : '<strong>Confirm</strong><span>Finance is not connected. Confirm this procurement, then attach the bill and store it.</span>';
          } else if (fs === 'finance_approved' || fs === 'purchase_pending') {
            banner.innerHTML = hasFinance(r)
              ? '<strong>Finance approved</strong><span>Record payment details, attach slip, then send payment details to Finance.</span>'
              : '<strong>Confirmed</strong><span>Attach the bill and store it. Then register the digital asset.</span>';
          } else if (fs === 'payment_recorded') {
            banner.className = 'ams-route-status-banner warning';
            banner.innerHTML = hasFinance(r)
              ? '<strong>Payment recorded</strong><span>Attach slip if missing, then send payment details to Finance before registration.</span>'
              : '<strong>Attach bill and store</strong><span>Store the bill on this request, then register the digital asset.</span>';
          } else if (fs === 'awaiting_registration' || fs === 'purchased') {
            banner.innerHTML = '<strong>Register digital asset</strong><span>Register the license/subscription, then assign. Staff see Registering Asset.</span>';
          } else if (fs === 'awaiting_assignment') {
            banner.innerHTML = '<strong>Registered — assign</strong><span>Assign the digital asset to fulfill this request.</span>';
          } else if (fs === 'not_available' || fs === 'finance_rejected') {
            banner.className = 'ams-route-status-banner danger';
            banner.innerHTML = '<strong>Not available</strong><span>Finance rejected or acquisition stopped. Staff see Not Available Right Now.</span>';
          } else if (fs === 'fulfilled' || fs === 'completed' || fs === 'assigned') {
            banner.innerHTML = '<strong>Fulfilled</strong><span>Digital asset assigned to the requester.</span>';
          } else {
            banner.innerHTML = '<strong>Approved — Acquiring</strong><span>' + esc(r.route_label || 'Continue digital fulfillment from this request.') + '</span>';
          }
        } else if (fs === 'procuring') {
          banner.innerHTML = '<strong>Needs procurement</strong><span>Staff request marked Procuring. Create a separate case under <button type="button" class="ams-link-btn" data-page="procurement">Start Procurement</button> (admin-owned RFQ → Finance → PO), then register &amp; assign.</span>';
        } else if (fs === 'available' || r.can_assign_available) {
          banner.innerHTML = '<strong>Approved — asset available</strong><span>Assign from Asset Tracking / Asset Assignment.</span>';
        } else {
          banner.innerHTML = '<strong>Approved</strong><span>Continue assignment or registration from the request status.</span>';
        }
      } else if (String(r.request_status) === 'rejected') {
        banner.className = 'ams-route-status-banner danger';
        banner.innerHTML = '<strong>Rejected</strong><span>' + esc(r.rejection_reason || 'Requester can see the rejection reason.') + '</span>';
      } else {
        banner.className = 'ams-route-status-banner warning';
        banner.innerHTML = isDigital
          ? '<strong>Awaiting review</strong><span>Choose Approve or Reject only. After approval, Assign becomes available. Digital requests do not use Need Procurement.</span>'
          : '<strong>Awaiting review</strong><span>Choose Approve or Reject only. After approval, Need Procurement and Assign become available.</span>';
      }
    }

    if (footerHelp) {
      footerHelp.textContent = canReview
        ? 'Reject requires a reason. After you Approve, Need Procurement and Assign appear.'
        : (showNeedProcurement || showAssign
          ? (isDigital
            ? 'Approved. Use Assign to fulfill this request.'
            : 'Approved. Use Need Procurement if sourcing is required, or Assign from available stock.')
          : 'Review is closed for this request.');
    }

    const showFulfillment = !canReview && (
      r.fulfillment_status === 'available'
      || r.fulfillment_status === 'transfer_available'
      || r.fulfillment_status === 'procuring'
      || r.fulfillment_status === 'preparing_purchase_plan'
      || r.fulfillment_status === 'waiting_for_finance'
      || r.fulfillment_status === 'finance_approved'
      || r.fulfillment_status === 'purchase_pending'
      || r.fulfillment_status === 'payment_recorded'
      || r.fulfillment_status === 'awaiting_registration'
      || r.fulfillment_status === 'purchased'
      || r.fulfillment_status === 'awaiting_assignment'
      || r.fulfillment_status === 'not_available'
      || r.fulfillment_status === 'finance_rejected'
      || r.can_assign_available
      || r.can_transfer_digital
      || r.can_save_purchase_plan
      || r.can_request_finance
      || r.can_record_purchase
      || r.can_send_payment_to_finance
      || r.can_confirm_finance
      || r.can_sync_finance
      || r.can_register_asset
      || r.can_assign_received
    );

    if (showFulfillment) {
      if (fulfillmentActions) {
        fulfillmentActions.hidden = false;
        renderFulfillmentActions(r);
      }
    }
  }

  async function openStatus(api, id) {
    const panel = () => ({
      title: document.getElementById('ams-request-status-title'),
      subtitle: document.getElementById('ams-request-status-subtitle'),
      detailsEl: document.getElementById('ams-request-status-details'),
      timelineEl: document.getElementById('ams-request-status-timeline'),
      dialog: document.getElementById('ams-request-status-dialog'),
    });

    try {
      let nodes = panel();
      if (!nodes.title || !nodes.subtitle || !nodes.detailsEl || !nodes.timelineEl || !nodes.dialog) {
        // Not on the Asset Requests page — stash and navigate instead of writing null nodes.
        try { sessionStorage.setItem('ams_open_asset_request_id', String(id)); } catch (e) {}
        if (api.loadPage) {
          await api.loadPage('asset-requests');
          return;
        }
        document.querySelector('.ams-nav [data-page="asset-requests"]')?.click();
        return;
      }

      const r = await api.get(`admin/asset-requests/${id}`);

      // SPA may have navigated away while the request was in flight.
      nodes = panel();
      if (!nodes.title || !nodes.subtitle || !nodes.detailsEl || !nodes.timelineEl || !nodes.dialog) {
        return;
      }

      state.activeRequestId = Number(r.id || id);
      nodes.title.textContent = r.request_no || 'Asset request';
      nodes.subtitle.textContent = `${r.requester_name || 'User'} · ${r.route_label || ''}`;
      const fs = String(r.fulfillment_status || r.fulfillment_internal_status || '');
      const details = [
        detail('Requested by', r.requester_name),
        detail('Employee / department', [r.employee_code, r.department_name].filter(Boolean).join(' · ')),
        detail('Asset nature', label(r.asset_type)),
        detail('Category', r.asset_category),
        detail('Asset / product', r.asset_name),
        detail('Quantity / seats', r.quantity),
        detail('Request for', label(r.request_for || r.request_payload?.request_for || 'myself')),
        detail('Priority', label(r.priority)),
        detail('Request status', label(r.request_status)),
        detail('AMS approval', label(r.asset_management_approval_status)),
        detail('Fulfillment (internal)', label(r.fulfillment_internal_status || r.fulfillment_status)),
        detail('Staff fulfillment view', label(r.fulfillment_display_status || '')),
        detail('Routing', r.asset_management_approval_status === 'approved' ? label(r.target_module || 'ams') : 'Awaiting approval'),
      ];
      if (r.asset_type === 'digital') {
        details.push(detail('Finance status', label(r.finance_status)));
        if (r.digital_finance_request_no) {
          details.push(detail('Finance request no', r.digital_finance_request_no));
        }
      }
      if (String(r.request_status) === 'rejected' && r.rejection_reason) {
        details.push(detail('Rejection reason', r.rejection_reason, true));
      }
      if ((fs === 'not_available' || fs === 'finance_rejected' || r.fulfillment_display_status === 'not_available_right_now') && r.staff_fulfillment_message) {
        details.push(detail('Staff message', r.staff_fulfillment_message, true));
      }
      if (r.fulfillment_status === 'procuring' || r.target_reference_type === 'ams_physical_procurement') {
        details.push(detail('Procurement', 'AMS Procurement in progress'));
      }
      if (r.target_module === 'inventory') {
        details.push(detail('Fulfillment status', label(r.fulfillment_status || r.inventory_status)));
      }
      details.push(detail('Requirements / specifications', r.asset_details, true));
      details.push(detail('Business justification', r.business_justification, true));

      nodes.detailsEl.innerHTML = details.join('');
      nodes.timelineEl.innerHTML = timeline(r.events || []);
      setReviewControls(r);
      bindFulfillmentActions(api, r);
      document.documentElement.classList.add('ams-modal-open');
      document.body.classList.add('ams-modal-open');
      if (typeof nodes.dialog.showModal === 'function') nodes.dialog.showModal();
      else nodes.dialog.setAttribute('open', 'open');
      api.icons();
    } catch (e) {
      const msg = String(e && e.message || '');
      if (/Cannot set properties of null/i.test(msg)) {
        console.error('[AMS] openStatus DOM race', e);
        return;
      }
      api.toast(msg || 'Unable to load request.', true);
    }
  }

  async function review(api, action) {
    if (!state.activeRequestId) return;
    const comment = document.getElementById('ams-admin-review-comment')?.value.trim() || '';
    if (action === 'reject' && !comment) {
      api.toast('Enter a rejection reason before rejecting the request.', true);
      document.getElementById('ams-admin-review-comment')?.focus();
      return;
    }

    const targetButton = action === 'approve'
      ? document.getElementById('ams-admin-approve-request')
      : action === 'reject'
        ? document.getElementById('ams-admin-reject-request')
        : document.getElementById('ams-admin-need-procurement');
    const original = targetButton?.innerHTML || '';

    try {
      if (targetButton) { targetButton.disabled = true; targetButton.textContent = 'Updating…'; }
      const r = await api.post(`admin/asset-requests/${state.activeRequestId}/review`, { action, comment });
      if (action === 'approve') {
        const fs = String(r.fulfillment_status || '');
        const type = String(r.asset_type || '');
        if (type === 'digital') {
          if (fs === 'available') api.toast('Approved. Unassigned seats available — assign next. Staff see Approved + Acquiring.');
          else if (fs === 'transfer_available') api.toast('Approved. Transferable seats found — transfer or create a Finance request. Staff see Approved + Acquiring.');
          else api.toast('Approved. Create a Finance request if needed. Staff see Approved + Acquiring.');
        } else if (fs === 'available') {
          api.toast('Approved. Matching registered asset(s) available — assign next.');
        } else {
          api.toast('Approved.');
        }
      } else if (action === 'reject') {
        api.toast('Request rejected.');
      } else if (action === 'need_procurement') {
        api.toast('Marked for procurement. Create an admin procurement case under Start Procurement.');
      }
      await load(api);
      await openStatus(api, state.activeRequestId);
    } catch (e) {
      api.toast(e.message || 'Unable to update request.', true);
    } finally {
      if (targetButton) { targetButton.disabled = false; targetButton.innerHTML = original; api.icons(); }
    }
  }

  async function postAction(api, path, message) {
    try {
      await api.post(path, {});
      api.toast(message);
      await load(api);
      if (state.activeRequestId) await openStatus(api, state.activeRequestId);
    } catch (e) {
      api.toast(e.message || 'Action failed.', true);
    }
  }

  async function postFormData(api, path, formData) {
    if (api.cfg?.csrfName && api.cfg?.csrfHash) {
      formData.append(api.cfg.csrfName, api.cfg.csrfHash);
    }
    const url = api.authUrl(`${api.cfg.api}/${String(path || '').replace(/^\//, '')}`);
    const res = await fetch(url, {
      method: 'POST',
      body: formData,
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    });
    const text = await res.text();
    let j;
    try {
      j = JSON.parse(text);
    } catch (_) {
      j = { success: false, message: 'Invalid server response.' };
    }
    if (j.meta) {
      api.cfg.csrfName = j.meta.csrf_name || api.cfg.csrfName;
      api.cfg.csrfHash = j.meta.csrf_hash || api.cfg.csrfHash;
    }
    if (!res.ok || !j.success) {
      throw new Error(j.message || `Request failed (${res.status})`);
    }
    return j.data;
  }

  function bindFulfillmentActions(api, r) {
    document.getElementById('ams-admin-check-availability')?.addEventListener('click', () => {
      postAction(api, `admin/asset-requests/${state.activeRequestId}/check-availability`, 'Availability re-checked against registered AMS assets.');
    });
    document.getElementById('ams-admin-start-procurement')?.addEventListener('click', async () => {
      if (!window.confirm('Start internal procurement for this request? A procurement case will be created automatically.')) return;
      try {
        const data = await api.post(`admin/asset-requests/${state.activeRequestId}/start-procurement`, {});
        const procNo = data?.procurement?.procurement_no || '';
        api.toast(procNo ? `Procurement case ${procNo} created.` : (data?.message || 'Procurement started.'));
        if (data?.procurement?.id) {
          try { sessionStorage.setItem('ams_prc_case_id', String(data.procurement.id)); } catch (_) { /* ignore */ }
        }
        await load(api);
        if (state.activeRequestId) await openStatus(api, state.activeRequestId);
        if (data?.procurement?.id && window.confirm('Open Procurement workspace to continue RFQ and vendor steps?')) {
          api.loadPage('procurement');
        }
      } catch (e) {
        api.toast(e.message || 'Unable to start procurement.', true);
      }
    });
    document.getElementById('ams-admin-open-tracking')?.addEventListener('click', () => {
      document.querySelector('[data-page="tracking"]')?.click();
    });
    document.getElementById('ams-admin-request-finance')?.addEventListener('click', () => {
      if (!window.confirm(finCopy('Send this Finance request draft to Finance for approval?', 'Confirm this procurement? You can attach the bill and store it next.'))) return;
      postAction(api, `admin/asset-requests/${state.activeRequestId}/request-finance`, finCopy('Finance request created and sent to Finance.', 'Confirmed. Attach the bill and store it next.'));
    });
    document.getElementById('ams-admin-sync-finance')?.addEventListener('click', () => {
      postAction(api, `admin/asset-requests/${state.activeRequestId}/sync-finance`, 'Finance status refreshed.');
    });
    document.getElementById('ams-admin-confirm-finance')?.addEventListener('click', () => {
      if (!window.confirm(finCopy('Confirm that Finance has approved this digital purchase? You can then record payment.', 'Confirm this procurement? You can attach the bill and store it next.'))) return;
      postAction(api, `admin/asset-requests/${state.activeRequestId}/confirm-finance`, finCopy('Finance approval confirmed.', 'Confirmed. Attach the bill and store it next.'));
    });
    document.getElementById('ams-admin-show-purchase-plan')?.addEventListener('click', () => {
      state.forceFinanceForm = true;
      const wrap = document.getElementById('ams-digital-plan-wrap');
      if (wrap) {
        wrap.hidden = false;
        wrap.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        document.getElementById('ams-plan-product')?.focus();
        return;
      }
      openStatus(api, state.activeRequestId);
    });
    document.getElementById('ams-admin-save-plan')?.addEventListener('click', async () => {
      try {
        await api.post(`admin/asset-requests/${state.activeRequestId}/purchase-plan`, {
          product_name: document.getElementById('ams-plan-product')?.value,
          digital_category: document.getElementById('ams-plan-category')?.value,
          plan_edition: document.getElementById('ams-plan-edition')?.value,
          seats: document.getElementById('ams-plan-seats')?.value,
          grid_ids: document.getElementById('ams-plan-grid-ids')?.value,
          emails: document.getElementById('ams-plan-emails')?.value,
          billing_frequency: document.getElementById('ams-plan-billing')?.value,
          duration: document.getElementById('ams-plan-duration')?.value,
          subscription_start_requirement: document.getElementById('ams-plan-start-req')?.value,
          expected_renewal: document.getElementById('ams-plan-renewal')?.value,
          auto_renewal: document.getElementById('ams-plan-auto-renewal')?.checked ? 1 : 0,
          estimated_amount: document.getElementById('ams-plan-amount')?.value,
          currency: document.getElementById('ams-plan-currency')?.value,
          tax_amount: document.getElementById('ams-plan-tax')?.value,
          vendor: document.getElementById('ams-plan-vendor')?.value,
          business_purpose: document.getElementById('ams-plan-purpose')?.value,
          department: document.getElementById('ams-plan-department')?.value,
          cost_center: document.getElementById('ams-plan-cost-center')?.value,
          payment_method_requirement: document.getElementById('ams-plan-payment-method')?.value,
          specifications: document.getElementById('ams-plan-specs')?.value,
          notes: document.getElementById('ams-plan-notes')?.value,
        });
        api.toast('Finance request draft saved.');
        await load(api);
        await openStatus(api, state.activeRequestId);
      } catch (e) {
        api.toast(e.message || 'Unable to save Finance request draft.', true);
      }
    });
    document.getElementById('ams-admin-record-purchase')?.addEventListener('click', async () => {
      try {
        await api.post(`admin/asset-requests/${state.activeRequestId}/record-purchase`, {
          provider: document.getElementById('ams-purchase-provider')?.value,
          subscription_reference: document.getElementById('ams-purchase-ref')?.value,
          order_reference: document.getElementById('ams-purchase-order-ref')?.value,
          actual_amount: document.getElementById('ams-purchase-amount')?.value,
          currency: document.getElementById('ams-purchase-currency')?.value,
          invoice_number: document.getElementById('ams-purchase-invoice')?.value,
          transaction_id: document.getElementById('ams-purchase-txn')?.value,
          payment_reference: document.getElementById('ams-purchase-pay-ref')?.value,
          payment_date: document.getElementById('ams-purchase-pay-date')?.value,
          purchase_date: document.getElementById('ams-purchase-date')?.value,
          activation_date: document.getElementById('ams-purchase-activation')?.value,
          subscription_start: document.getElementById('ams-purchase-start')?.value,
          subscription_end: document.getElementById('ams-purchase-end')?.value,
          renewal_date: document.getElementById('ams-purchase-renewal')?.value,
          assigned_emails: document.getElementById('ams-purchase-emails')?.value,
          notes: document.getElementById('ams-purchase-notes')?.value,
          seats: r.quantity || 1,
          product_name: r.asset_name,
        });
        const slipInput = document.getElementById('ams-purchase-slip');
        const slipFile = slipInput?.files?.[0];
        if (slipFile) {
          const fd = new FormData();
          fd.append('payment_slip', slipFile);
          await postFormData(api, `admin/asset-requests/${state.activeRequestId}/attach-payment-slip`, fd);
          if (!hasFinance(r)) {
            await api.post(`admin/asset-requests/${state.activeRequestId}/send-payment-finance`, {});
            api.toast('Bill stored. Register the digital asset next.');
            await load(api);
            await openStatus(api, state.activeRequestId);
            return;
          }
        }
        api.toast(hasFinance(r) ? 'Payment recorded. Attach slip if needed, then send payment details to Finance.' : 'Bill details saved. Attach the bill file to store it.');
        await load(api);
        await openStatus(api, state.activeRequestId);
      } catch (e) {
        api.toast(e.message || 'Unable to record payment.', true);
      }
    });
    document.getElementById('ams-admin-attach-slip')?.addEventListener('click', async () => {
      const file = document.getElementById('ams-attach-payment-slip')?.files?.[0];
      if (!file) return api.toast('Choose a payment slip file first.', true);
      try {
        const fd = new FormData();
        fd.append('payment_slip', file);
        await postFormData(api, `admin/asset-requests/${state.activeRequestId}/attach-payment-slip`, fd);
        api.toast('Payment slip attached.');
        await load(api);
        await openStatus(api, state.activeRequestId);
      } catch (e) {
        api.toast(e.message || 'Unable to attach payment slip.', true);
      }
    });
    document.getElementById('ams-admin-send-payment-finance')?.addEventListener('click', () => {
      if (!window.confirm(finCopy('Send payment details and slip to Finance? You can register the digital asset after this.', 'Store this bill on the request? You can register the digital asset after this.'))) return;
      postAction(api, `admin/asset-requests/${state.activeRequestId}/send-payment-finance`, finCopy('Payment details sent to Finance. Register the digital asset next.', 'Bill stored. Register the digital asset next.'));
    });
    document.getElementById('ams-admin-identify-asset')?.addEventListener('click', async () => {
      const identity = document.getElementById('ams-admin-identify-identity')?.value?.trim();
      if (!identity) return api.toast('Enter or scan an Asset ID / Tag ID.', true);
      try {
        const row = await api.post(`admin/asset-requests/${state.activeRequestId}/identify`, { identity });
        api.toast(row?.lookup?.already_registered ? 'Asset already registered in AMS.' : 'Asset fetched from source API. Register it in AMS next.');
        const assignInput = document.getElementById('ams-admin-assign-asset');
        if (assignInput && row?.identified_asset?.asset_id) assignInput.value = row.identified_asset.asset_id;
        await load(api);
        await openStatus(api, state.activeRequestId);
      } catch (e) {
        api.toast(e.message || 'Unable to identify asset.', true);
      }
    });
    document.getElementById('ams-admin-open-digital-registration')?.addEventListener('click', () => {
      const reqId = state.activeRequestId || '';
      const reqNo = r.request_no || '';
      const plan = r.digital_purchase_plan || {};
      const purchase = r.digital_purchase || {};
      document.querySelector('[data-page="asset-registration"]')?.click();
      setTimeout(() => {
        if (reqId && window.history?.replaceState) {
          const u = new URL(location.href);
          u.searchParams.set('request_id', String(reqId));
          if (reqNo) u.searchParams.set('request_no', String(reqNo));
          window.history.replaceState({}, '', u.toString());
        }
        document.querySelector('[data-reg-tab="digital"]')?.click();
        const form = document.getElementById('ams-reg-digital-form');
        if (!form) return;
        const set = (name, value) => {
          const el = form.querySelector(`[name="${name}"]`);
          if (el && value != null && value !== '') el.value = value;
        };
        set('asset_name', r.asset_name || plan.product_name || '');
        set('category', r.asset_category || plan.digital_category || '');
        set('plan_edition', plan.plan_edition || purchase.plan || '');
        set('provider_vendor', purchase.provider || plan.vendor || '');
        set('license_reference', purchase.subscription_reference || '');
        set('number_of_seats', purchase.seats || plan.seats || r.quantity || 1);
        set('purchase_date', purchase.purchase_date || '');
        set('expiry_date', purchase.subscription_end || '');
        set('purchase_amount', purchase.actual_amount || plan.estimated_amount || '');
        set('currency', purchase.currency || plan.currency || 'INR');
        set('invoice_reference', purchase.invoice_number || '');
        set('erp_request_id', reqId);
        set('assigned_email', purchase.assigned_emails || plan.emails || r.requester_email || '');
      }, 350);
    });
    document.getElementById('ams-admin-open-registration')?.addEventListener('click', () => {
      const identity = document.getElementById('ams-admin-identify-identity')?.value?.trim() || '';
      const reqId = state.activeRequestId || '';
      document.querySelector('[data-page="asset-registration"]')?.click();
      setTimeout(() => {
        const input = document.getElementById('ams-reg-physical-identity');
        if (input && identity) {
          input.value = identity;
          document.getElementById('ams-reg-physical-lookup')?.click();
        }
        if (reqId && window.history?.replaceState) {
          const u = new URL(location.href);
          u.searchParams.set('request_id', String(reqId));
          window.history.replaceState({}, '', u.toString());
        }
      }, 350);
    });
    document.getElementById('ams-admin-transfer-assign')?.addEventListener('click', async () => {
      const select = document.getElementById('ams-admin-transfer-assignment');
      const option = select?.selectedOptions?.[0];
      const assetId = option?.value?.trim() || select?.value?.trim();
      const fromAssignmentId = option?.dataset?.fromAssignment || '';
      if (!assetId) return api.toast('Select an assignment to transfer.', true);
      if (!fromAssignmentId) return api.toast('Selected row has no assignment id. Re-check availability.', true);
      try {
        await api.post(`admin/asset-requests/${state.activeRequestId}/assign`, {
          asset_id: assetId,
          from_assignment_id: Number(fromAssignmentId),
        });
        api.toast('Seat transferred and assigned to the requester.');
        await load(api);
        await openStatus(api, state.activeRequestId);
      } catch (e) {
        api.toast(e.message || 'Transfer assignment failed.', true);
      }
    });
    document.getElementById('ams-admin-assign-request')?.addEventListener('click', async () => {
      const assetId = document.getElementById('ams-admin-assign-asset')?.value?.trim();
      if (!assetId) return api.toast('Enter the asset ID to assign.', true);
      try {
        await api.post(`admin/asset-requests/${state.activeRequestId}/assign`, { asset_id: assetId });
        api.toast('Asset assigned and request fulfilled.');
        await load(api);
        await openStatus(api, state.activeRequestId);
      } catch (e) {
        api.toast(e.message || 'Assignment failed.', true);
      }
    });
  }

  async function confirmReceived(api, id = state.activeRequestId) {
    const requestId = Number(id || 0);
    if (!requestId) return;
    if (!window.confirm('Confirm that the delivered asset has been physically received?')) return;

    const button = document.getElementById('ams-admin-received-request');
    const original = button?.innerHTML || '';
    try {
      if (button) { button.disabled = true; button.textContent = 'Confirming…'; }
      await api.post(`admin/asset-requests/${requestId}/receive`, {});
      api.toast('Asset marked as received.');
      await load(api);
      if (state.activeRequestId === requestId) await openStatus(api, requestId);
    } catch (e) {
      api.toast(e.message || 'Unable to confirm receipt.', true);
    } finally {
      if (button) { button.disabled = false; button.innerHTML = original; api.icons(); }
    }
  }

  function closeStatus() {
    const d = document.getElementById('ams-request-status-dialog');
    if (!d) return;
    if (typeof d.close === 'function' && d.open) d.close(); else d.removeAttribute('open');
    document.documentElement.classList.remove('ams-modal-open');
    document.body.classList.remove('ams-modal-open');
    state.activeRequestId = null;
    state.forceFinanceForm = false;
  }

  function openRequestDialog(api) {
    if (window.AMSRequestAssets?.openCreate) {
      window.AMSRequestAssets.bindDialog?.(api);
      return window.AMSRequestAssets.openCreate(api, () => load(api));
    }
    return Promise.reject(new Error('Asset request form module is unavailable.'));
  }

  async function init(api) {
    state.api = api;
    state.page = 1;

    const create = document.getElementById('ams-admin-request-asset');
    if (create && create.dataset.amsRequestBound !== '1') {
      create.dataset.amsRequestBound = '1';
      create.addEventListener('click', () => openRequestDialog(api).catch((e) => api.toast(e.message, true)));
    }

    window.AMSRequestAssets?.bindDialog?.(api);
    document.getElementById('ams-admin-request-refresh')?.addEventListener('click', () => load(api).catch((e) => api.toast(e.message, true)));
    document.getElementById('ams-admin-request-status')?.addEventListener('change', () => { state.page = 1; load(api).catch((e) => api.toast(e.message, true)); });
    document.getElementById('ams-admin-request-type')?.addEventListener('change', () => { state.page = 1; load(api).catch((e) => api.toast(e.message, true)); });
    document.getElementById('ams-admin-request-search')?.addEventListener('input', () => {
      clearTimeout(state.timer);
      state.timer = setTimeout(() => { state.page = 1; load(api).catch((e) => api.toast(e.message, true)); }, 300);
    });

    document.querySelectorAll('[data-status-close]').forEach((b) => b.addEventListener('click', closeStatus));
    document.getElementById('ams-admin-reject-request')?.addEventListener('click', () => review(api, 'reject'));
    document.getElementById('ams-admin-approve-request')?.addEventListener('click', () => review(api, 'approve'));
    document.getElementById('ams-admin-need-procurement')?.addEventListener('click', async () => {
      if (!state.activeRequestId) return;
      if (!window.confirm('Mark this approved request as needing procurement? A procurement case will be created.')) return;
      try {
        const data = await api.post(`admin/asset-requests/${state.activeRequestId}/start-procurement`, {});
        const procNo = data?.procurement?.procurement_no || '';
        api.toast(procNo ? `Procurement case ${procNo} created.` : (data?.message || 'Marked for procurement.'));
        if (data?.procurement?.id) {
          try { sessionStorage.setItem('ams_prc_case_id', String(data.procurement.id)); } catch (_) { /* ignore */ }
        }
        await load(api);
        if (state.activeRequestId) await openStatus(api, state.activeRequestId);
        if (data?.procurement?.id && window.confirm('Open Procurement workspace to continue RFQ and vendor steps?')) {
          api.loadPage('procurement');
        }
      } catch (e) {
        api.toast(e.message || 'Unable to start procurement.', true);
      }
    });

    const d = document.getElementById('ams-request-status-dialog');
    if (d && d.dataset.bound !== '1') {
      d.dataset.bound = '1';
      d.addEventListener('cancel', (e) => { e.preventDefault(); closeStatus(); });
    }

    try {
      await load(api);
      let openId = 0;
      try { openId = Number(sessionStorage.getItem('ams_open_asset_request_id') || 0); sessionStorage.removeItem('ams_open_asset_request_id'); } catch (e) {}
      if (!openId) {
        const params = new URLSearchParams(window.location.search || '');
        openId = Number(params.get('request_id') || 0);
      }
      if (openId > 0) {
        await openStatus(api, openId);
      }
    } catch (e) {
      api.toast(e.message || 'Unable to load ERP asset requests.', true);
      const tb = document.getElementById('ams-admin-request-rows');
        if (tb) tb.innerHTML = '<tr><td colspan="7" class="ams-empty">Unable to load requests from ERP. The Request Asset action remains available.</td></tr>';
    }
  }

  window.AMSAssetRequests = {
    init,
    openRequestDialog,
    openStatusById: (id) => {
      const api = state.api;
      if (!api || !id) return Promise.resolve();
      if (!document.getElementById('ams-request-status-dialog')) {
        try { sessionStorage.setItem('ams_open_asset_request_id', String(id)); } catch (e) {}
        if (api.loadPage) return api.loadPage('asset-requests');
        const nav = document.querySelector('.ams-nav [data-page="asset-requests"]');
        if (nav) { nav.click(); return Promise.resolve(); }
        return Promise.resolve();
      }
      return openStatus(api, Number(id));
    },
  };
})();
