(function () {
  'use strict';

  const esc = (v) => String(v == null ? '' : v).replace(/[&<>'"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[c]));
  const label = (v) => String(v || '').replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
  const chip = (v) => {
    const s = String(v || '').toLowerCase();
    if (['completed', 'approved', 'closed', 'acknowledged'].includes(s)) return 'success';
    if (['rejected', 'cancelled'].includes(s)) return 'danger';
    return 'warning';
  };

  const titles = {
    transfer: 'Transfer request',
    return: 'Return / recovery',
    maintenance: 'Physical repair',
    damage_loss: 'Damage & loss',
    warranty: 'Warranty claim',
    disposal: 'Disposal',
    audit: 'Asset audit',
    exit_clearance: 'Exit clearance',
  };

  let state = { api: null, type: '', role: 'staff', myAssets: [], repairOnly: false };

  function root() {
    return document.getElementById('ams-ops-root');
  }

  function isRepairWorkspace() {
    return state.type === 'maintenance' && state.repairOnly;
  }

  function isControlledOperationalType() {
    return ['damage_loss', 'disposal', 'exit_clearance'].includes(state.type);
  }

  function ticketTypeLabel(row) {
    if (isRepairWorkspace()) return 'Repair';
    return label(row.ticket_type);
  }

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
    document.documentElement.classList.remove('ams-modal-open');
    document.body.classList.remove('ams-modal-open');
  }

  function showTypeFields(type) {
    document.querySelectorAll('[data-ams-ops-fields]').forEach((block) => {
      const on = block.getAttribute('data-ams-ops-fields') === type;
      block.hidden = !on;
      block.style.display = on ? '' : 'none';
    });
    const generic = document.querySelector('[data-ams-ops-generic-asset]');
    if (generic) {
      const hideGeneric = type === 'transfer' || type === 'return' || type === 'maintenance' || type === 'exit_clearance';
      generic.hidden = hideGeneric;
      generic.style.display = hideGeneric ? 'none' : '';
      generic.querySelectorAll('input, select, textarea').forEach((el) => {
        el.disabled = hideGeneric;
      });
    }
    const subtitle = document.getElementById('ams-ops-dialog-subtitle');
    if (subtitle) {
      if (type === 'transfer') {
        subtitle.textContent = state.role === 'operator'
          ? 'Request transfer of a team asset, or review staff transfer requests awaiting Team Lead action.'
          : 'Choose physical or digital, pick your assigned asset, then enter the destination Grid ID / user ID. Your Team Lead reviews before admin.';
      } else if (type === 'return') {
        subtitle.textContent = state.role === 'admin'
          ? 'Raise a recovery request for an employee’s assigned asset.'
          : 'Select an assigned asset to return. Admin will mark it returned after submission.';
      } else if (type === 'maintenance') {
        subtitle.textContent = isRepairWorkspace()
          ? 'Select a physical asset and describe the fault. Digital renewals belong on the Renewals tab.'
          : 'Select an authorized asset, describe the fault, and submit for review.';
      } else {
        subtitle.textContent = 'Submit a request for review and tracking.';
      }
    }
    const reason = document.getElementById('ams-ops-reason');
    const reasonLabel = document.getElementById('ams-ops-reason-label');
    const star = ' <span class="ams-req" aria-hidden="true">*</span>';
    if (type === 'maintenance') {
      if (reasonLabel) reasonLabel.innerHTML = 'Issue description' + star;
      if (reason) reason.placeholder = 'What is wrong with this asset?';
    } else if (type === 'return') {
      if (reasonLabel) reasonLabel.innerHTML = 'Reason / details' + star;
      if (reason) reason.placeholder = 'Why is this asset being returned?';
    } else if (type === 'transfer') {
      if (reasonLabel) reasonLabel.innerHTML = 'Reason / details' + star;
      if (reason) reason.placeholder = 'Why is this transfer needed?';
    } else {
      if (reasonLabel) reasonLabel.innerHTML = 'Reason / details' + star;
      if (reason) reason.placeholder = 'Describe the request';
    }
    const lead = document.querySelector('[data-ams-return-lead]');
    if (lead) {
      lead.textContent = state.role === 'admin'
        ? 'Recovery: select the asset currently held by the employee you are recovering from.'
        : 'Return: only assets currently assigned to you are listed.';
    }
  }

  function setStats(summary) {
    const s = summary || {};
    document.querySelectorAll('[data-ams-ops-stat]').forEach((el) => {
      if (!el) return;
      const key = el.getAttribute('data-ams-ops-stat');
      el.textContent = String(s[key] != null ? s[key] : 0);
    });
  }

  function configureOperationalFilters() {
    const select = document.getElementById('ams-ops-status');
    if (!select || !isControlledOperationalType()) return;
    const options = {
      damage_loss: [
        ['', 'All stages'], ['submitted', 'Reported'], ['under_review', 'Under Investigation'],
        ['more_info_required', 'Information Required'], ['in_progress', 'Action In Progress'],
        ['resolved', 'Resolved'], ['completed', 'Closed'], ['rejected', 'Rejected'],
      ],
      disposal: [
        ['', 'All stages'], ['submitted', 'Requested'], ['under_review', 'Under Review'],
        ['approved', 'Approved'], ['in_progress', 'Disposal In Progress'],
        ['completed', 'Disposed'], ['rejected', 'Rejected'], ['cancelled', 'Cancelled'],
      ],
      exit_clearance: [
        ['', 'All stages'], ['submitted', 'Submitted'], ['in_progress', 'Clearance In Progress'],
        ['on_hold', 'On Hold'], ['completed', 'Exit Cleared'], ['rejected', 'Rejected'],
      ],
    };
    select.innerHTML = (options[state.type] || []).map(([value, text]) =>
      `<option value="${esc(value)}">${esc(text)}</option>`).join('');
  }

  function query() {
    const p = new URLSearchParams();
    p.set('type', state.type);
    const search = document.getElementById('ams-ops-search')?.value.trim();
    const status = document.getElementById('ams-ops-status')?.value;
    const dateFrom = document.getElementById('ams-ops-date-from')?.value;
    const dateTo = document.getElementById('ams-ops-date-to')?.value;
    if (search) p.set('search', search);
    if (status) p.set('status', status);
    if (dateFrom) p.set('date_from', dateFrom);
    if (dateTo) p.set('date_to', dateTo);
    if (isRepairWorkspace()) {
      p.set('repair_only', '1');
      p.set('asset_nature', 'physical');
      p.set('queue', 'active');
    }
    return p.toString();
  }

  function renderRows(rows) {
    const tbody = document.getElementById('ams-ops-rows');
    if (!tbody) return;
    if (!rows.length) {
      tbody.innerHTML = `<tr><td colspan="${state.type === 'exit_clearance' ? '6' : '7'}" class="ams-empty">${state.type === 'exit_clearance' ? 'No Asset Exit Clearances are waiting.' : 'No tickets yet.'}</td></tr>`;
      return;
    }
    const me = Number((state.api?.cfg?.userId) || 0);
    const isLead = state.role === 'operator';
    tbody.innerHTML = rows.map((r) => {
      const st = String(r.status || '').toLowerCase();
      const d = r.details || {};
      const isDest = state.type === 'transfer' && Number(d.to_employee_user_id || 0) === me;
      const isOwner = Number(r.employee_user_id || 0) === me;
      let actionLabel = '';
      if (!r.is_terminal && !r.read_only) {
        if (state.type === 'maintenance' && (state.role === 'admin' || (isLead && ['pending_lead', 'more_info_required'].includes(st)))) {
          actionLabel = 'Review';
        } else if (state.role === 'admin' && state.type === 'maintenance') {
          actionLabel = 'Review';
        } else if (state.role === 'admin' && isControlledOperationalType()) {
          actionLabel = 'Open';
        } else if (state.role === 'admin') {
          actionLabel = 'Update';
        } else if (isControlledOperationalType()) {
          actionLabel = 'View';
        } else if (state.type === 'transfer' && isLead && st === 'pending_lead' && !isOwner) {
          actionLabel = 'Team review';
        } else if (state.type === 'transfer' && isDest && st === 'approved') {
          actionLabel = 'Acknowledge';
        } else if (state.type === 'return' && isOwner && ['submitted', 'approved'].includes(st)) {
          actionLabel = 'Mark submitted';
        } else if (isOwner && ['submitted', 'pending_lead'].includes(st)) {
          actionLabel = 'Cancel';
        }
      } else if ((isRepairWorkspace() || isControlledOperationalType()) && (r.is_terminal || r.read_only)) {
        actionLabel = 'View';
      }
      const actions = actionLabel
        ? `<button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-ops-update="${esc(r.id)}">${esc(actionLabel)}</button>`
        : '—';
      const stLabel = (state.type === 'maintenance' || state.type === 'warranty')
        ? (r.staff_status || label(r.status))
        : label(r.status);
      if (state.type === 'exit_clearance') {
        const assets = Array.isArray(d.asset_snapshot) ? d.asset_snapshot : [];
        const physical = assets.filter((asset) => String(asset.asset_nature || asset.nature || '').toLowerCase() !== 'digital').length;
        const digital = assets.filter((asset) => String(asset.asset_nature || asset.nature || '').toLowerCase() === 'digital').length;
        const checklist = d.clearance_checklist || {};
        const physicalOutstanding = checklist.physical_assets_returned ? 0 : physical;
        const digitalOutstanding = checklist.digital_access_revoked ? 0 : digital;
        const hrmsRef = r.source_reference || d.erp_request_no || (r.erp_request_id ? `ERP #${r.erp_request_id}` : 'Local Asset Clearance');
        const syncState = String(r.integration_sync_status || (r.erp_request_id ? 'pending' : 'local')).toLowerCase();
        const syncClass = ['synced', 'success'].includes(syncState) ? 'success' : (syncState === 'retry_pending' || syncState === 'failed' ? 'danger' : 'warning');
        const syncText = syncState === 'retry_pending' ? 'HRMS Sync Retry Required' : (syncState === 'local' ? 'Local Case' : label(syncState));
        return `<tr>
          <td data-label="Employee / HRMS Exit"><div class="ams-asset-cell"><strong>${esc(r.employee_name || '—')}</strong><small>${esc(hrmsRef)} · ${esc(r.ticket_no || '')}</small></div></td>
          <td data-label="Last Working / Outstanding"><div class="ams-asset-cell"><strong>${esc(d.last_working_date || '—')}</strong><small>${physicalOutstanding} physical · ${digitalOutstanding} digital outstanding</small></div></td>
          <td data-label="Issue">${esc(r.resolution || r.reason || 'No issue recorded')}</td>
          <td data-label="Clearance / Sync"><span class="ams-chip ${chip(r.status)}">${esc(r.lifecycle_label || stLabel)}</span><br><span class="ams-chip ${syncClass}">${esc(syncText)}</span></td>
          <td data-label="Updated">${esc((r.updated_at || r.created_at || '').toString().slice(0, 16).replace('T', ' '))}</td>
          <td data-label="Actions">${actions}</td>
        </tr>`;
      }
      return `<tr>
        <td><div class="ams-asset-cell"><strong>${esc(r.ticket_no)}</strong><small>${esc(ticketTypeLabel(r))}</small></div></td>
        <td><div class="ams-asset-cell"><strong>${esc(r.asset_name || r.asset_id || '—')}</strong><small>${esc(r.asset_id || '')}</small></div></td>
        <td>${esc(r.employee_name || '—')}</td>
        <td>${esc(label(r.priority))}</td>
        <td><span class="ams-chip ${chip(r.status)}">${esc(stLabel)}</span></td>
        <td>${esc((r.created_at || '').toString().slice(0, 16).replace('T', ' '))}</td>
        <td>${actions}</td>
      </tr>`;
    }).join('');

    tbody.querySelectorAll('[data-ops-update]').forEach((btn) => {
      const id = Number(btn.getAttribute('data-ops-update'));
      btn.addEventListener('click', () => {
        const row = rows.find((r) => Number(r.id) === id);
        if (state.type === 'maintenance' && window.AMSRrWorkflow) {
          window.AMSRrWorkflow.openRepair(row, {
            onDone: () => load(),
            readOnly: !!(row.is_terminal || row.read_only),
          });
          return;
        }
        if (state.type === 'maintenance') {
          api.toast('Repair workflow is unavailable. Refresh the page.', true);
          return;
        }
        if (isControlledOperationalType()) {
          openOperationalWorkflow(row);
          return;
        }
        openStatus(id, rows);
      });
    });
  }

  function renderHrmsState(data) {
    if (state.type !== 'exit_clearance') return;
    const cap = data.hrms || {};
    const panel = document.getElementById('ams-exit-hrms-state');
    const title = document.getElementById('ams-exit-hrms-title');
    const message = document.getElementById('ams-exit-hrms-message');
    const stateLabel = document.getElementById('ams-exit-hrms-label');
    const sync = document.getElementById('ams-exit-hrms-sync');
    const create = document.getElementById('ams-ops-open');
    const admin = state.role === 'admin';
    if (!panel || !title || !message || !stateLabel) return;
    panel.classList.remove('is-available', 'is-unavailable', 'is-error');
    if (cap.available) {
      panel.classList.add('is-available');
      title.textContent = 'HRMS Connected';
      message.textContent = 'Exit cases arrive through ERP common requests. Asset Management updates the same HRMS-owned request.';
      stateLabel.textContent = 'Connected';
      if (sync) {
        sync.hidden = !admin;
        sync.dataset.mode = 'sync';
        sync.querySelector('span:last-child').textContent = 'Sync HRMS';
      }
    } else if (cap.unavailable) {
      panel.classList.add('is-unavailable');
      title.textContent = 'HRMS Not Subscribed';
      message.textContent = admin
        ? 'Authorized Asset Administrators may create a local Asset Exit Clearance. No fake HRMS request will be created.'
        : 'Your Asset Administrator manages local Asset Exit Clearance for this brand.';
      stateLabel.textContent = 'Local Clearance Available';
      if (sync) sync.hidden = true;
    } else {
      panel.classList.add('is-error');
      title.textContent = 'HRMS Status Unavailable';
      message.textContent = cap.message || 'HRMS integration status could not be verified. Retry; local fallback remains disabled.';
      stateLabel.textContent = 'Verification Error';
      if (sync) {
        sync.hidden = !admin;
        sync.dataset.mode = 'retry';
        sync.querySelector('span:last-child').textContent = 'Retry Status';
      }
    }
    if (create) {
      create.hidden = !(admin && data.can_create_local === true && cap.unavailable);
      if (!create.hidden) create.innerHTML = '<span data-icon="plus"></span>Start local clearance';
    }
    state.api.icons();
  }

  function openStatus(id, rows) {
    const row = (rows || []).find((r) => Number(r.id) === id);
    const dialog = document.getElementById('ams-ops-status-dialog');
    const idEl = document.getElementById('ams-ops-status-id');
    const titleEl = document.getElementById('ams-ops-status-title');
    const subtitleEl = document.getElementById('ams-ops-status-subtitle');
    const resolutionEl = document.getElementById('ams-ops-resolution');
    if (idEl) idEl.value = String(id);
    if (titleEl) titleEl.textContent = row ? row.ticket_no : 'Update status';
    if (subtitleEl) subtitleEl.textContent = row ? (row.asset_name || row.asset_id || '') : '';
    if (resolutionEl) resolutionEl.value = '';
    const select = document.getElementById('ams-ops-status-value');
    if (!dialog || !select) return;
    const st = String(row?.status || '').toLowerCase();
    const me = Number((state.api?.cfg?.userId) || 0);
    const d = row?.details || {};
    const isDest = state.type === 'transfer' && Number(d.to_employee_user_id || 0) === me;
    const isOwner = Number(row?.employee_user_id || 0) === me;

    if (state.role === 'staff' || state.role === 'operator') {
      if (state.type === 'transfer' && state.role === 'operator' && st === 'pending_lead' && !isOwner) {
        select.innerHTML = `
          <option value="submitted">Forward to admin</option>
          <option value="rejected">Reject request</option>`;
      } else if (state.type === 'transfer' && isDest && st === 'approved') {
        select.innerHTML = '<option value="acknowledged">Acknowledge receipt</option>';
      } else if (state.type === 'return' && isOwner && ['submitted', 'approved'].includes(st)) {
        select.innerHTML = '<option value="in_progress">Asset submitted to admin</option><option value="cancelled">Cancel ticket</option>';
      } else if (state.type === 'maintenance' && isOwner && ['returned_to_service', 'testing'].includes(st)) {
        select.innerHTML = `
          <option value="acknowledged">Works OK — close repair</option>
          <option value="under_repair">Still defective — reopen</option>`;
      } else {
        select.innerHTML = '<option value="cancelled">Cancel ticket</option>';
      }
    } else if (state.type === 'transfer') {
      select.innerHTML = `
        <option value="approved">Approve (await destination ack)</option>
        <option value="completed" ${st === 'acknowledged' ? '' : 'disabled'}>Mark transferred</option>
        <option value="rejected">Rejected</option>
        <option value="cancelled">Cancelled</option>`;
    } else if (state.type === 'return') {
      select.innerHTML = `
        <option value="approved">Approve return</option>
        <option value="completed">Mark returned (release custody)</option>
        <option value="rejected">Rejected</option>
        <option value="cancelled">Cancelled</option>`;
    } else {
      select.innerHTML = `
        <option value="in_progress">In progress</option>
        <option value="approved">Approved</option>
        <option value="rejected">Rejected</option>
        <option value="completed">Completed</option>
        <option value="cancelled">Cancelled</option>`;
    }
    openDialog(dialog);
    state.api.icons();
  }

  const hasFinance = () => !(window.AMS && window.AMS.hasFinance === false);
  const finLabel = (withFin, withoutFin) => (hasFinance() ? withFin : withoutFin);

  const operationalActionLabels = {
    start_investigation: 'Start Investigation',
    resume_investigation: 'Resume Investigation',
    request_information: 'Request Information',
    confirm_damage: 'Confirm Damage',
    confirm_lost: 'Confirm Lost / Stolen',
    send_loss_to_finance: finLabel('Send Loss to Finance', 'Record loss payment evidence'),
    create_repair: 'Create Linked Repair',
    recover_asset: 'Mark Asset Recovered',
    resolve_no_action: 'Resolve — No Further Action',
    close_incident: 'Close Incident',
    start_review: 'Start Review',
    approve_disposal: 'Approve Disposal',
    start_disposal: 'Start Disposal',
    complete_disposal: 'Complete Disposal',
    start_clearance: 'Start Clearance',
    update_clearance: 'Update Checklist',
    complete_clearance: 'Complete Clearance',
    place_on_hold: 'Place On Hold',
    reject: 'Reject',
    cancel: 'Cancel',
  };

  function operationalFields(action, details) {
    const reason = `<label class="full"><span>Reason / notes${['reject', 'cancel', 'request_information', 'place_on_hold'].includes(action) ? ' *' : ''}</span><textarea name="reason" rows="3" placeholder="Record the decision and evidence"></textarea></label>`;
    if (action === 'approve_disposal') {
      return `<label><span>Disposal method *</span><select name="disposal_method">
        <option value="scrap">Scrap</option><option value="sell">Sell</option><option value="donate">Donate</option>
        <option value="recycle">Recycle</option><option value="secure_destruction">Secure destruction</option>
      </select></label>${reason}`;
    }
    if (action === 'complete_disposal') {
      return `<label><span>Disposal method *</span><select name="disposal_method">
        <option value="${esc(details.disposal_method || 'recycle')}">${esc(label(details.disposal_method || 'recycle'))}</option>
        <option value="scrap">Scrap</option><option value="sell">Sell</option><option value="donate">Donate</option>
        <option value="recycle">Recycle</option><option value="secure_destruction">Secure destruction</option>
      </select></label>
      <label><span>Completion date *</span><input type="date" name="disposal_date" required></label>
      <label><span>Recycler / buyer</span><input type="text" name="service_provider"></label>
      <label><span>Certificate reference</span><input type="text" name="certificate_reference"></label>
      <label><span>Book value</span><input type="number" min="0" step="0.01" name="book_value" value="${esc(details.residual_value || details.book_value || 0)}"></label>
      <label><span>Proceeds</span><input type="number" min="0" step="0.01" name="proceeds"></label>
      <label><span>Fees</span><input type="number" min="0" step="0.01" name="fees"></label>
      <label class="ams-check full"><input type="checkbox" name="data_sanitized" value="1" required> Data has been securely sanitized *</label>${reason}`;
    }
    if (action === 'confirm_lost') {
      return `<label><span>Police / security reference</span><input type="text" name="police_reference"></label>${reason}`;
    }
    if (action === 'send_loss_to_finance') {
      return `<label><span>Remaining book value</span><input type="number" min="0" step="0.01" name="book_value" value="${esc(details.book_value || 0)}"></label>
      <label><span>Currency</span><input type="text" name="currency" value="INR" maxlength="3"></label>${reason}`;
    }
    if (action === 'update_clearance' || action === 'complete_clearance') {
      const c = details.clearance_checklist || {};
      return `<label class="ams-check full"><input type="checkbox" name="physical_assets_returned" value="1" ${c.physical_assets_returned ? 'checked' : ''}> All physical assets returned</label>
      <label class="ams-check full"><input type="checkbox" name="digital_access_revoked" value="1" ${c.digital_access_revoked ? 'checked' : ''}> Digital access and licences revoked</label>
      <label class="ams-check full"><input type="checkbox" name="finance_cleared" value="1" ${c.finance_cleared ? 'checked' : ''}> Finance / recovery obligations cleared</label>${reason}`;
    }
    return reason;
  }

  function openOperationalWorkflow(row) {
    const dialog = document.getElementById('ams-ops-workflow-dialog');
    const summary = document.getElementById('ams-ops-workflow-summary');
    const actions = document.getElementById('ams-ops-workflow-actions');
    const panel = document.getElementById('ams-ops-workflow-action-panel');
    const submit = document.getElementById('ams-ops-workflow-submit');
    if (!dialog || !summary || !actions || !panel || !submit) return;
    const details = row.details || {};
    state.workflowRow = row;
    state.workflowAction = '';
    document.getElementById('ams-ops-workflow-title').textContent = row.ticket_no || 'Operational case';
    document.getElementById('ams-ops-workflow-subtitle').textContent = `${row.asset_name || row.asset_id || 'Employee clearance'} · ${row.lifecycle_label || label(row.status)}`;
    summary.innerHTML = `<section class="ams-ops-transfer-block">
      <h3>Case summary</h3>
      <div class="ams-form-grid">
        <div><span class="ams-muted">Asset</span><strong>${esc(row.asset_name || row.asset_id || '—')}</strong></div>
        <div><span class="ams-muted">Employee</span><strong>${esc(row.employee_name || '—')}</strong></div>
        <div><span class="ams-muted">Status</span><strong>${esc(row.lifecycle_label || label(row.status))}</strong></div>
        <div><span class="ams-muted">Created</span><strong>${esc((row.created_at || '').slice(0, 16))}</strong></div>
        <div class="full"><span class="ams-muted">Report / reason</span><strong>${esc(row.reason || '—')}</strong></div>
        ${details.finance_request_no ? `<div class="full"><span class="ams-muted">Finance reference</span><strong>${esc(details.finance_request_no)}</strong></div>` : ''}
      </div>
    </section>`;
    const available = row.available_actions || [];
    actions.innerHTML = available.map((action) => {
      const danger = ['reject', 'cancel', 'confirm_lost'].includes(action) ? ' ams-btn-danger' : '';
      return `<button type="button" class="ams-btn ams-btn-secondary${danger}" data-operational-action="${esc(action)}">${esc(operationalActionLabels[action] || label(action))}</button>`;
    }).join('');
    panel.hidden = true;
    submit.hidden = true;
    actions.querySelectorAll('[data-operational-action]').forEach((button) => {
      button.addEventListener('click', () => {
        state.workflowAction = button.dataset.operationalAction || '';
        document.getElementById('ams-ops-workflow-action-title').textContent = operationalActionLabels[state.workflowAction] || label(state.workflowAction);
        document.getElementById('ams-ops-workflow-fields').innerHTML = operationalFields(state.workflowAction, details);
        panel.hidden = false;
        submit.hidden = false;
      });
    });
    openDialog(dialog);
    state.api.icons();
  }

  async function submitOperationalWorkflow(event) {
    event.preventDefault();
    const row = state.workflowRow;
    const action = state.workflowAction;
    if (!row || !action) return;
    const form = document.getElementById('ams-ops-workflow-form');
    const formData = new FormData(form);
    const payload = { action };
    formData.forEach((value, key) => {
      payload[key] = value;
    });
    if (action === 'update_clearance' || action === 'complete_clearance') {
      payload.checklist = {
        physical_assets_returned: formData.has('physical_assets_returned'),
        digital_access_revoked: formData.has('digital_access_revoked'),
        finance_cleared: formData.has('finance_cleared'),
      };
    }
    payload.data_sanitized = formData.has('data_sanitized');
    try {
      await state.api.post(`ops/${encodeURIComponent(row.id)}/status`, payload);
      state.api.toast('Workflow updated.');
      closeDialog(document.getElementById('ams-ops-workflow-dialog'));
      await load();
    } catch (e) {
      state.api.toast(e.message || 'Unable to update workflow.', true);
    }
  }

  async function load() {
    const data = await state.api.get(`ops?${query()}`);
    renderHrmsState(data);
    setStats(data.summary || {});
    renderRows(data.rows || []);
  }

  async function syncHrms() {
    const button = document.getElementById('ams-exit-hrms-sync');
    if (!button) return;
    try {
      state.api.setButtonBusy(button, true, button.dataset.mode === 'sync' ? 'Syncing…' : 'Checking…');
      if (button.dataset.mode === 'sync') {
        const result = await state.api.post('ops/exit-clearance/hrms/sync', {});
        state.api.toast(result.message || 'HRMS Exit Clearance sync complete.', Number(result.failed || 0) > 0);
      }
      await load();
    } catch (e) {
      state.api.toast(e.message || 'HRMS integration could not be refreshed.', true);
    } finally {
      state.api.setButtonBusy(button, false);
    }
  }

  function clearOpsFormErrors() {
    const form = document.getElementById('ams-ops-form');
    if (!form) return;
    form.querySelectorAll('.ams-field-error').forEach((n) => n.remove());
    form.querySelectorAll('.ams-field-invalid').forEach((n) => n.classList.remove('ams-field-invalid'));
  }

  function showOpsFormErrors(errors) {
    clearOpsFormErrors();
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

  function collectPayload() {
    const errors = [];
    const fail = (id, message) => { errors.push({ id, message }); };

    const payload = {
      type: state.type,
      asset_id: document.getElementById('ams-ops-asset-id')?.value.trim() || '',
      asset_name: document.getElementById('ams-ops-asset-name')?.value.trim() || '',
      asset_nature: document.getElementById('ams-ops-asset-nature')?.value || 'physical',
      priority: document.getElementById('ams-ops-priority')?.value || 'normal',
      reason: document.getElementById('ams-ops-reason')?.value.trim() || '',
      details: {},
    };

    const empId = document.getElementById('ams-ops-employee-user-id');
    const empName = document.getElementById('ams-ops-employee-name');
    if (empId && empId.value) payload.employee_user_id = Number(empId.value);
    if (empName && empName.value.trim()) payload.employee_name = empName.value.trim();

    const map = {
      transfer: ['to_employee', 'to_employee_grid_id', 'to_employee_name', 'to_employee_user_id', 'to_location', 'from_assignment_id'],
      return: ['return_condition'],
      maintenance: ['issue_type', 'preferred_date', 'problem_type', 'severity', 'issue_started_at', 'asset_usability', 'symptoms'],
      damage_loss: ['incident_type', 'incident_at', 'incident_location', 'police_reference', 'immediate_action'],
      warranty: ['claim_type', 'vendor'],
      disposal: ['disposal_method', 'residual_value'],
      audit: ['audit_scope', 'findings'],
    };
    (map[state.type] || []).forEach((key) => {
      const byId = document.getElementById('ams-ops-' + key.replace(/_/g, '-'));
      const node = byId || document.querySelector(`[name="${key}"]`);
      if (node && node.value !== undefined && String(node.value).trim() !== '') {
        payload.details[key] = node.value;
        payload[key] = node.value;
      }
    });

    if (state.type === 'transfer') {
      const nature = document.getElementById('ams-ops-transfer-nature')?.value || '';
      if (nature !== 'physical' && nature !== 'digital') {
        fail('ams-ops-transfer-nature', 'Select physical or digital asset type.');
      }
      const myAsset = document.getElementById('ams-ops-my-asset');
      if (!myAsset || !myAsset.value) {
        fail('ams-ops-my-asset', 'Select an asset to transfer.');
      } else {
        const opt = myAsset.options[myAsset.selectedIndex];
        payload.asset_id = myAsset.value;
        payload.asset_name = opt?.dataset?.name || '';
        payload.asset_nature = opt?.dataset?.nature || nature;
        payload.priority = document.getElementById('ams-ops-transfer-priority')?.value || 'normal';
        payload.details.from_assignment_id = Number(opt?.dataset?.assignment || 0);
        payload.from_assignment_id = payload.details.from_assignment_id;
      }
      payload.details.to_employee_grid_id = document.getElementById('ams-ops-to-grid')?.value.trim() || '';
      payload.details.to_employee_name = document.getElementById('ams-ops-to-employee-name')?.value.trim() || '';
      payload.details.to_employee_user_id = Number(document.getElementById('ams-ops-to-user-id')?.value || 0);
      if (!payload.details.to_employee_user_id && !payload.details.to_employee_grid_id) {
        fail('ams-ops-to-grid', 'Enter the destination Grid ID / user ID.');
      }
      payload.to_employee_grid_id = payload.details.to_employee_grid_id;
      payload.to_employee_name = payload.details.to_employee_name;
      payload.to_employee_user_id = payload.details.to_employee_user_id;
      payload.to_employee = payload.details.to_employee_name || payload.details.to_employee_grid_id;
      if (!payload.reason) {
        fail('ams-ops-reason', 'Reason / details is required.');
      }
    }

    if (state.type === 'return') {
      const nature = document.getElementById('ams-ops-return-nature')?.value || '';
      if (nature !== 'physical' && nature !== 'digital') {
        fail('ams-ops-return-nature', 'Select physical or digital asset type.');
      }
      const sel = document.getElementById('ams-ops-return-asset');
      if (!sel || !sel.value) {
        fail('ams-ops-return-asset', 'Select an asset to return.');
      } else {
        const opt = sel.options[sel.selectedIndex];
        payload.asset_id = sel.value;
        payload.asset_name = opt?.dataset?.name || '';
        payload.asset_nature = opt?.dataset?.nature || nature;
        payload.details.from_assignment_id = Number(opt?.dataset?.assignment || 0);
        payload.details.return_condition = document.getElementById('ams-ops-return-condition')?.value || 'good';
        payload.return_condition = payload.details.return_condition;
        if (state.role === 'admin') {
          payload.details.initiated_by = 'admin_recovery';
          payload.employee_user_id = Number(opt?.dataset?.holderId || 0);
          payload.employee_name = opt?.dataset?.holder || '';
          payload.details.employee_user_id = payload.employee_user_id;
          payload.details.employee_name = payload.employee_name;
        } else {
          payload.details.initiated_by = 'staff_return';
        }
      }
      if (!payload.reason) {
        fail('ams-ops-reason', 'Reason / details is required.');
      }
    }

    if (state.type === 'maintenance') {
      const nature = document.getElementById('ams-ops-repair-nature')?.value || 'physical';
      if (nature !== 'physical') {
        fail('ams-ops-repair-nature', isRepairWorkspace()
          ? 'Repair requests are for physical assets only. Use the Renewals tab for digital subscriptions.'
          : 'Select physical asset type.');
      }
      const sel = document.getElementById('ams-ops-repair-asset');
      if (!sel || !sel.value) {
        fail('ams-ops-repair-asset', 'Select the asset to repair.');
      } else {
        const opt = sel.options[sel.selectedIndex];
        payload.asset_id = sel.value;
        payload.asset_name = opt?.dataset?.name || '';
        payload.asset_nature = opt?.dataset?.nature || nature;
        payload.details.from_assignment_id = Number(opt?.dataset?.assignment || 0);
        payload.details.assignment_scope = opt?.dataset?.scope || 'employee';
        payload.details.department_name = opt?.dataset?.department || '';
        payload.details.location_name = opt?.dataset?.location || '';
        payload.details.registration_id = Number(opt?.dataset?.registration || 0);
        payload.details.symptoms = document.getElementById('ams-ops-symptoms')?.value.trim() || '';
        payload.details.severity = document.getElementById('ams-ops-severity')?.value || 'medium';
        payload.details.problem_type = document.getElementById('ams-ops-problem-type')?.value || '';
        payload.details.issue_started_at = document.getElementById('ams-ops-issue-started')?.value || '';
        payload.details.asset_usability = document.getElementById('ams-ops-usability')?.value || 'partially_usable';
        payload.details.issue_type = document.getElementById('ams-ops-issue-type')?.value || 'repair';
        payload.details.preferred_date = document.getElementById('ams-ops-preferred-date')?.value || '';
        const sevMap = { low: 'low', medium: 'normal', high: 'high', critical: 'urgent' };
        payload.priority = sevMap[payload.details.severity] || 'normal';
      }
      if (!payload.reason) {
        fail('ams-ops-reason', 'Issue description is required.');
      }
    }

    if (state.type === 'exit_clearance') {
      payload.details.last_working_date = document.getElementById('ams-ops-last-working-date')?.value || '';
      if (!payload.details.last_working_date) {
        fail('ams-ops-last-working-date', 'Last working date is required.');
      }
      if (!payload.reason) payload.reason = 'Exit clearance initiated';
    }

    if (errors.length) {
      const err = new Error(errors[0].message);
      err.opsFields = errors;
      throw err;
    }

    return payload;
  }

  function clearSelectedEmployee() {
    const selected = document.getElementById('ams-ops-emp-selected');
    if (selected) selected.hidden = true;
    const search = document.getElementById('ams-ops-emp-search');
    if (search) {
      search.value = '';
      search.hidden = false;
    }
    const grid = document.getElementById('ams-ops-to-grid');
    const name = document.getElementById('ams-ops-to-employee-name');
    const uid = document.getElementById('ams-ops-to-user-id');
    if (grid) {
      grid.value = '';
      grid.readOnly = false;
    }
    if (name) name.value = '';
    if (uid) uid.value = '';
    const box = document.getElementById('ams-ops-emp-results');
    if (box) box.hidden = true;
  }

  function setSelectedEmployee(emp) {
    document.getElementById('ams-ops-to-user-id').value = String(emp.id || '');
    const gridVal = emp.grid_id || emp.employee_code || String(emp.id || '');
    document.getElementById('ams-ops-to-grid').value = gridVal;
    document.getElementById('ams-ops-to-grid').readOnly = true;
    document.getElementById('ams-ops-to-employee-name').value = emp.name || '';
    const selected = document.getElementById('ams-ops-emp-selected');
    const nameEl = document.getElementById('ams-ops-emp-selected-name');
    const gridEl = document.getElementById('ams-ops-emp-selected-grid');
    const search = document.getElementById('ams-ops-emp-search');
    if (nameEl) nameEl.textContent = emp.name || 'Employee';
    if (gridEl) gridEl.textContent = 'Grid / user ID: ' + gridVal;
    if (selected) selected.hidden = false;
    if (search) search.hidden = true;
    const box = document.getElementById('ams-ops-emp-results');
    if (box) box.hidden = true;
  }

  function updateAssetPreview() {
    const preview = document.getElementById('ams-ops-asset-preview');
    const sel = document.getElementById('ams-ops-my-asset');
    if (!preview || !sel) return;
    const opt = sel.options[sel.selectedIndex];
    if (!sel.value || !opt) {
      preview.hidden = true;
      preview.innerHTML = '';
      return;
    }
    const holder = opt.dataset.holder || '';
    const cat = opt.dataset.category || '';
    const nature = label(opt.dataset.nature || '');
    const custody = opt.dataset.custody === '1' ? 'In your custody' : 'Requested for team';
    preview.hidden = false;
    preview.innerHTML = `
      <div><span>Asset ID</span><strong>${esc(sel.value)}</strong></div>
      <div><span>Name</span><strong>${esc(opt.dataset.name || '—')}</strong></div>
      <div><span>Type</span><strong>${esc(nature)}</strong></div>
      <div><span>Category</span><strong>${esc(cat || '—')}</strong></div>
      <div class="full"><span>Current holder</span><strong>${esc(holder || '—')} · ${esc(custody)}</strong></div>
    `;
  }

  function fillAssetDropdown(nature) {
    const sel = document.getElementById('ams-ops-my-asset');
    const preview = document.getElementById('ams-ops-asset-preview');
    if (!sel) return;
    if (preview) { preview.hidden = true; preview.innerHTML = ''; }

    const type = String(nature || '').toLowerCase();
    if (type !== 'physical' && type !== 'digital') {
      sel.disabled = true;
      sel.innerHTML = '<option value="">Select asset type first…</option>';
      return;
    }

    const rows = (state.myAssets || []).filter((r) => String(r.asset_nature || '').toLowerCase() === type);
    sel.disabled = false;
    if (!rows.length) {
      sel.innerHTML = `<option value="">No ${type} assets assigned to you</option>`;
      return;
    }
    const isOwn = (r) => r.in_my_custody !== false && r.in_my_custody !== 0 && r.in_my_custody !== '0';
    const option = (r) => {
      const title = r.asset_name || r.asset_id;
      const meta = [r.category_name, !isOwn(r) ? `Held by ${r.holder_name || 'teammate'}` : null]
        .filter(Boolean).join(' · ');
      return `<option value="${esc(r.asset_id)}"
        data-name="${esc(r.asset_name)}"
        data-nature="${esc(r.asset_nature)}"
        data-assignment="${esc(r.assignment_id)}"
        data-holder="${esc(r.holder_name || '')}"
        data-category="${esc(r.category_name || '')}"
        data-custody="${isOwn(r) ? '1' : '0'}">${esc(title)}${meta ? ' — ' + esc(meta) : ''}</option>`;
    };
    const mine = rows.filter(isOwn);
    const team = rows.filter((r) => !isOwn(r));
    if (team.length) {
      sel.innerHTML = `<option value="">Select a ${type} asset…</option>`
        + (mine.length ? `<optgroup label="Your assets (${mine.length})">${mine.map(option).join('')}</optgroup>` : '')
        + `<optgroup label="Team assets (${team.length})">${team.map(option).join('')}</optgroup>`;
    } else {
      sel.innerHTML = `<option value="">Select a ${type} asset…</option>` + rows.map(option).join('');
    }
  }

  function fillReturnAssetDropdown(nature) {
    const sel = document.getElementById('ams-ops-return-asset');
    if (!sel) return;
    const type = String(nature || '').toLowerCase();
    if (type !== 'physical' && type !== 'digital') {
      sel.disabled = true;
      sel.innerHTML = '<option value="">Select asset type first…</option>';
      return;
    }
    let rows = (state.myAssets || []).filter((r) => String(r.asset_nature || '').toLowerCase() === type);
    // Admin recovery: show assets currently held (any holder from my-assets of selected employee would be ideal;
    // for now admin uses the same list filtered by nature from transfers/my-assets of context user OR all via assets API).
    if (state.role === 'admin') {
      rows = (state.returnAssets || []).filter((r) => String(r.asset_nature || r.nature || '').toLowerCase() === type);
    }
    sel.disabled = false;
    if (!rows.length) {
      sel.innerHTML = `<option value="">No ${type} assets found</option>`;
      return;
    }
    sel.innerHTML = `<option value="">Select a ${type} asset…</option>` + rows.map((r) => {
      const id = r.asset_id || r.display_asset_id;
      const title = r.asset_name || id;
      const holder = r.holder_name || r.assigned_to || r.employee_name || '';
      const meta = [r.category_name || r.category, holder ? `Held by ${holder}` : null].filter(Boolean).join(' · ');
      return `<option value="${esc(id)}"
        data-name="${esc(r.asset_name || '')}"
        data-nature="${esc(r.asset_nature || r.nature || type)}"
        data-assignment="${esc(r.assignment_id || r.active_assignment_id || 0)}"
        data-registration="${esc(r.registration_id || 0)}"
        data-scope="${esc(r.assignment_scope || 'employee')}"
        data-department="${esc(r.department_name || '')}"
        data-location="${esc(r.location_name || '')}"
        data-warranty="${esc(r.warranty_status || r.warranty_label || '')}"
        data-holder="${esc(holder)}"
        data-holder-id="${esc(r.holder_user_id || r.employee_user_id || r.assigned_to_user_id || 0)}"
        data-category="${esc(r.category_name || r.category || '')}">${esc(title)}${meta ? ' — ' + esc(meta) : ''}</option>`;
    }).join('');
  }

  async function loadMyAssets() {
    if (state.type !== 'transfer' && state.type !== 'return' && state.type !== 'maintenance') return;
    try {
      if (state.type === 'maintenance') {
        const data = await state.api.get('lifecycle/reportable-assets');
        state.repairAssets = (data.rows || []).filter((r) => !isRepairWorkspace()
          || String(r.asset_nature || '').toLowerCase() === 'physical');
        fillRepairAssetDropdown(isRepairWorkspace()
          ? 'physical'
          : (document.getElementById('ams-ops-repair-nature')?.value || ''));
        return;
      }
      if (state.type === 'transfer' || state.role === 'staff') {
        const data = await state.api.get('transfers/my-assets');
        state.myAssets = data.rows || [];
        if (state.type === 'transfer') {
          fillAssetDropdown(document.getElementById('ams-ops-transfer-nature')?.value || '');
        } else {
          fillReturnAssetDropdown(document.getElementById('ams-ops-return-nature')?.value || '');
        }
      }
      if (state.type === 'return' && state.role === 'admin') {
        const data = await state.api.get('assets?assignment_status=assigned&limit=200');
        const rows = Array.isArray(data) ? data : (data.rows || data.assets || []);
        state.returnAssets = rows.map((r) => ({
          asset_id: r.asset_id,
          asset_name: r.asset_name,
          asset_nature: r.nature || r.asset_nature,
          category: r.category,
          assignment_id: r.active_assignment_id,
          holder_name: r.assigned_to,
          holder_user_id: r.assigned_to_user_id,
        }));
        fillReturnAssetDropdown(document.getElementById('ams-ops-return-nature')?.value || '');
      }
    } catch (e) {
      state.myAssets = [];
      state.returnAssets = [];
      state.repairAssets = [];
      state.api.toast(e.message || 'Unable to load transferable assets.', true);
    }
  }

  function fillRepairAssetDropdown(nature) {
    const sel = document.getElementById('ams-ops-repair-asset');
    const preview = document.getElementById('ams-ops-repair-preview');
    if (!sel) return;
    if (preview) { preview.hidden = true; preview.innerHTML = ''; }
    const type = String(isRepairWorkspace() ? 'physical' : (nature || '')).toLowerCase();
    if (type !== 'physical' && type !== 'digital') {
      sel.disabled = true;
      sel.innerHTML = '<option value="">Select asset type first…</option>';
      return;
    }
    const rows = (state.repairAssets || []).filter((r) => String(r.asset_nature || '').toLowerCase() === type);
    sel.disabled = false;
    if (!rows.length) {
      sel.innerHTML = `<option value="">No reportable ${type} assets</option>`;
      return;
    }
    sel.innerHTML = `<option value="">Select a ${type} asset…</option>` + rows.map((r) => {
      const title = r.asset_name || r.asset_id;
      const scope = r.assignment_scope || 'employee';
      const meta = [r.category || r.category_name, scope !== 'employee' ? scope : null].filter(Boolean).join(' · ');
      return `<option value="${esc(r.asset_id)}"
        data-name="${esc(r.asset_name || '')}"
        data-nature="${esc(r.asset_nature || type)}"
        data-assignment="${esc(r.assignment_id || 0)}"
        data-registration="${esc(r.registration_id || 0)}"
        data-scope="${esc(scope)}"
        data-department="${esc(r.department_name || '')}"
        data-location="${esc(r.location_name || '')}"
        data-category="${esc(r.category || r.category_name || '')}"
        data-warranty="${esc((r.warranty && r.warranty.status) || '')}">${esc(title)}${meta ? ' — ' + esc(meta) : ''}</option>`;
    }).join('');
  }

  function updateRepairPreview() {
    const preview = document.getElementById('ams-ops-repair-preview');
    const sel = document.getElementById('ams-ops-repair-asset');
    if (!preview || !sel) return;
    const opt = sel.options[sel.selectedIndex];
    if (!sel.value || !opt) {
      preview.hidden = true;
      preview.innerHTML = '';
      return;
    }
    preview.hidden = false;
    preview.innerHTML = `
      <div><span>Asset ID</span><strong>${esc(sel.value)}</strong></div>
      <div><span>Name</span><strong>${esc(opt.dataset.name || '—')}</strong></div>
      <div><span>Scope</span><strong>${esc(label(opt.dataset.scope || 'employee'))}</strong></div>
      <div><span>Department</span><strong>${esc(opt.dataset.department || '—')}</strong></div>
      <div><span>Location</span><strong>${esc(opt.dataset.location || '—')}</strong></div>
      <div><span>Warranty</span><strong>${esc(opt.dataset.warranty || '—')}</strong></div>
    `;
  }

  async function openCreate() {
    const dialog = document.getElementById('ams-ops-dialog');
    const title = document.getElementById('ams-ops-dialog-title');
    if (title) {
      if (state.type === 'return' && state.role === 'admin') title.textContent = 'Recovery request';
      else if (isRepairWorkspace()) title.textContent = 'New repair request';
      else title.textContent = 'New ' + (titles[state.type] || label(state.type));
    }
    document.getElementById('ams-ops-form')?.reset();
    clearOpsFormErrors();
    const adminResults = document.getElementById('ams-ops-admin-emp-results');
    if (adminResults) adminResults.hidden = true;
    clearSelectedEmployee();
    showTypeFields(state.type);
    if (state.type === 'transfer') {
      const tp = document.getElementById('ams-ops-transfer-priority');
      if (tp) tp.value = 'normal';
      const natureSel = document.getElementById('ams-ops-transfer-nature');
      if (natureSel) natureSel.value = '';
      fillAssetDropdown('');
      await loadMyAssets();
    }
    if (state.type === 'return') {
      const natureSel = document.getElementById('ams-ops-return-nature');
      if (natureSel) natureSel.value = '';
      fillReturnAssetDropdown('');
      await loadMyAssets();
    }
    if (state.type === 'maintenance') {
      const natureSel = document.getElementById('ams-ops-repair-nature');
      if (natureSel) natureSel.value = isRepairWorkspace() ? 'physical' : '';
      fillRepairAssetDropdown(isRepairWorkspace() ? 'physical' : '');
      await loadMyAssets();
    }
    openDialog(dialog);
    state.api.icons();
  }

  async function searchOpsEmployees(q) {
    const box = document.getElementById('ams-ops-emp-results');
    if (!box) return;
    if (!q || q.length < 2) { box.hidden = true; return; }
    try {
      const data = await state.api.get(`ops/employees?search=${encodeURIComponent(q)}`);
      const rows = data.employees || [];
      if (!rows.length) {
        box.innerHTML = '<div class="ams-transfer-emp-empty">No employees found</div>';
        box.hidden = false;
        return;
      }
      box.innerHTML = rows.slice(0, 8).map((e) => `<button type="button" class="ams-transfer-emp-item" data-ops-emp="${esc(e.id)}"><strong>${esc(e.name)}</strong><small>${esc(e.grid_id || e.employee_code || '')}</small></button>`).join('');
      box.hidden = false;
      box.querySelectorAll('[data-ops-emp]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const emp = rows.find((r) => String(r.id) === btn.dataset.opsEmp);
          if (!emp) return;
          setSelectedEmployee(emp);
        });
      });
    } catch (e) {
      box.hidden = true;
    }
  }

  async function searchAdminEmployees(q) {
    const box = document.getElementById('ams-ops-admin-emp-results');
    if (!box) return;
    if (!q || q.length < 2) { box.hidden = true; return; }
    try {
      const data = await state.api.get(`ops/employees?search=${encodeURIComponent(q)}`);
      const rows = data.employees || [];
      box.innerHTML = rows.length
        ? rows.slice(0, 10).map((employee) => `<button type="button" class="ams-transfer-emp-item" data-admin-employee="${esc(employee.id)}"><strong>${esc(employee.name)}</strong><small>${esc(employee.grid_id || employee.employee_code || employee.id)}</small></button>`).join('')
        : '<div class="ams-transfer-emp-empty">No employees found</div>';
      box.hidden = false;
      box.querySelectorAll('[data-admin-employee]').forEach((button) => {
        button.addEventListener('click', () => {
          const employee = rows.find((candidate) => String(candidate.id) === button.dataset.adminEmployee);
          if (!employee) return;
          const id = document.getElementById('ams-ops-employee-user-id');
          const name = document.getElementById('ams-ops-employee-name');
          const search = document.getElementById('ams-ops-admin-emp-search');
          if (id) id.value = String(employee.id || '');
          if (name) name.value = employee.name || '';
          if (search) search.value = `${employee.name || ''}${employee.grid_id ? ` · ${employee.grid_id}` : ''}`;
          box.hidden = true;
        });
      });
    } catch (e) {
      box.hidden = true;
      state.api.toast(e.message || 'Unable to search employees.', true);
    }
  }

  async function submitCreate(event) {
    event.preventDefault();
    event.stopPropagation();
    const submitBtn = document.getElementById('ams-ops-submit');
    if (submitBtn?.dataset?.busy === '1') return;
    clearOpsFormErrors();
    try {
      const payload = collectPayload();
      if (state.api?.setButtonBusy && submitBtn) state.api.setButtonBusy(submitBtn, true);
      else if (submitBtn) {
        submitBtn.dataset.busy = '1';
        submitBtn.disabled = true;
      }
      await state.api.post('ops', payload);
      let msg = 'Ticket submitted.';
      if (state.type === 'transfer') {
        msg = state.role === 'operator'
          ? 'Transfer request sent to admin for review.'
          : 'Transfer request sent to your Team Lead for review.';
      } else if (state.type === 'maintenance') {
        msg = state.role === 'operator'
          ? 'Repair request sent to Asset Admin for review.'
          : 'Repair request sent to your Team Lead for review.';
      }
      state.api.toast(msg);
      closeDialog(document.getElementById('ams-ops-dialog'));
      await load();
    } catch (e) {
      if (e && e.opsFields) {
        showOpsFormErrors(e.opsFields);
        return;
      }
      const msg = e.message || 'Unable to create ticket.';
      if (/issue description is required/i.test(msg)) {
        showOpsFormErrors([{ id: 'ams-ops-reason', message: msg }]);
        return;
      }
      state.api.toast(msg, true);
    } finally {
      if (state.api?.setButtonBusy && submitBtn) state.api.setButtonBusy(submitBtn, false);
      else if (submitBtn) {
        submitBtn.dataset.busy = '0';
        submitBtn.disabled = false;
      }
    }
  }

  async function submitStatus(event) {
    event.preventDefault();
    const id = document.getElementById('ams-ops-status-id')?.value;
    const status = document.getElementById('ams-ops-status-value')?.value;
    const resolution = document.getElementById('ams-ops-resolution')?.value.trim() || '';
    try {
      await state.api.post(`ops/${encodeURIComponent(id)}/status`, { status, resolution });
      state.api.toast('Ticket updated.');
      closeDialog(document.getElementById('ams-ops-status-dialog'));
      await load();
    } catch (e) {
      state.api.toast(e.message || 'Unable to update ticket.', true);
    }
  }

  function exitIsTerminal(row) {
    return ['completed', 'closed', 'cancelled', 'rejected'].includes(String(row?.status || '').toLowerCase());
  }

  function exitClearanceAssetsFromRow(row) {
    const d = row && row.details ? row.details : {};
    let source = [];
    if (Array.isArray(d.clearance_assets) && d.clearance_assets.length) source = d.clearance_assets;
    else if (Array.isArray(d.completed_assets) && d.completed_assets.length) source = d.completed_assets;
    else if (Array.isArray(d.asset_snapshot)) source = d.asset_snapshot;
    const legacySubmitted = !!d.employee_submitted_at;
    const completedIds = new Set((Array.isArray(d.completed_assets) ? d.completed_assets : []).map((a) => Number(a.assignment_id || 0)).filter(Boolean));
    return source.map((asset) => {
      const a = { ...asset };
      let handover = String(a.clearance_status || '').toLowerCase();
      if (!['requested', 'submitted', 'received'].includes(handover)) {
        if (a.received_at || completedIds.has(Number(a.assignment_id || 0))) handover = 'received';
        else if (a.submitted_at || legacySubmitted) handover = 'submitted';
        else handover = 'requested';
      }
      a.clearance_status = handover;
      return a;
    });
  }

  function exitMergeAssets(row, currentAssets) {
    const map = new Map();
    exitClearanceAssetsFromRow(row).forEach((a) => {
      const id = Number(a.assignment_id || 0);
      if (id) map.set(id, { ...a });
    });
    (Array.isArray(currentAssets) ? currentAssets : []).forEach((a) => {
      const id = Number(a.assignment_id || 0);
      if (!id) return;
      const existing = map.get(id);
      if (existing) map.set(id, { ...a, ...existing });
      else map.set(id, { ...a, clearance_status: 'requested' });
    });
    return Array.from(map.values()).sort((a, b) => Number(a.assignment_id || 0) - Number(b.assignment_id || 0));
  }

  function exitProgress(assets) {
    const out = { total: 0, pending: 0, submitted: 0, received: 0 };
    (Array.isArray(assets) ? assets : []).forEach((a) => {
      out.total += 1;
      const s = String(a.clearance_status || 'requested').toLowerCase();
      if (s === 'received') out.received += 1;
      else if (s === 'submitted') out.submitted += 1;
      else out.pending += 1;
    });
    return out;
  }

  function exitStatusMeta(row) {
    const status = String(row?.status || '').toLowerCase();
    if (status === 'completed' || status === 'closed') return { text: 'Completed', cls: 'done' };
    if (status === 'cancelled' || status === 'rejected') return { text: 'Cancelled', cls: 'cancelled' };
    const p = exitProgress(exitClearanceAssetsFromRow(row));
    if (p.total === 0 || (p.received === p.total && p.pending === 0 && p.submitted === 0)) {
      return { text: 'Ready to Close', cls: 'verify' };
    }
    if (p.received > 0 || p.submitted > 0 || status === 'in_progress') {
      return { text: 'Asset Handover In Progress', cls: 'verify' };
    }
    return { text: 'Awaiting Employee Submission', cls: 'awaiting' };
  }

  function exitAssetCounts(assets) {
    const list = Array.isArray(assets) ? assets : [];
    let physical = 0;
    let digital = 0;
    list.forEach((a) => {
      if (String(a.asset_nature || 'physical').toLowerCase() === 'digital') digital += 1;
      else physical += 1;
    });
    return { total: list.length, physical, digital };
  }

  function exitFormatDate(value, includeTime = false) {
    const raw = String(value || '').trim();
    if (!raw) return '—';
    const d = new Date(raw.replace(' ', 'T'));
    if (Number.isNaN(d.getTime())) return raw.slice(0, includeTime ? 16 : 10);
    return new Intl.DateTimeFormat(undefined, includeTime
      ? { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }
      : { day: '2-digit', month: 'short', year: 'numeric' }).format(d);
  }

  function exitAssetRowsHtml(assets, emptyText = 'No active assignments found.') {
    const list = Array.isArray(assets) ? assets : [];
    if (!list.length) {
      return `<div class="ams-exit-placeholder"><span data-icon="badge-check"></span><p>${esc(emptyText)}</p></div>`;
    }
    return list.map((a) => {
      const nature = String(a.asset_nature || 'physical').toLowerCase();
      const assetId = a.asset_id || a.display_asset_id || '—';
      const assetName = a.asset_name || a.category_name || (nature === 'digital' ? 'Digital asset' : 'Physical asset');
      return `<div class="ams-exit-asset-row">
        <span class="ams-exit-asset-icon"><span data-icon="${nature === 'digital' ? 'key-round' : 'laptop'}"></span></span>
        <div><strong>${esc(assetName)}</strong><small>${esc(assetId)}${a.category_name ? ` · ${esc(a.category_name)}` : ''}</small></div>
        <span class="ams-exit-asset-kind">${nature === 'digital' ? 'Digital' : 'Physical'}</span>
      </div>`;
    }).join('');
  }

  function exitHandoverRowsHtml(row, assets) {
    const list = Array.isArray(assets) ? assets : [];
    if (!list.length) {
      return `<div class="ams-exit-placeholder ams-exit-ready-empty"><span data-icon="badge-check"></span><p>No assets are assigned to this employee. Admin can close the clearance.</p></div>`;
    }
    const terminal = exitIsTerminal(row);
    return list.map((a) => {
      const nature = String(a.asset_nature || 'physical').toLowerCase();
      const assetId = a.asset_id || a.display_asset_id || '—';
      const assetName = a.asset_name || a.category_name || (nature === 'digital' ? 'Digital asset' : 'Physical asset');
      const handover = String(a.clearance_status || 'requested').toLowerCase();
      let stateHtml = '<span class="ams-exit-handover-state waiting"><span data-icon="clock-3"></span>Awaiting employee</span>';
      let action = '';
      if (handover === 'submitted') {
        stateHtml = '<span class="ams-exit-handover-state submitted"><span data-icon="package-check"></span>Submitted</span>';
      } else if (handover === 'received') {
        stateHtml = '<span class="ams-exit-handover-state received"><span data-icon="circle-check-big"></span>Received & unassigned</span>';
      }
      if (!terminal && state.role !== 'admin' && handover === 'requested') {
        action = `<button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-exit-submit-asset="${esc(a.assignment_id)}"><span data-icon="package-check"></span>Submit Asset</button>`;
      }
      if (!terminal && state.role === 'admin' && handover === 'submitted') {
        action = `<button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-exit-receive-asset="${esc(a.assignment_id)}"><span data-icon="archive-restore"></span>Received & Unassign</button>`;
      }
      const timestamp = handover === 'received' ? a.received_at : (handover === 'submitted' ? a.submitted_at : a.requested_at);
      return `<article class="ams-exit-handover-row">
        <span class="ams-exit-asset-icon"><span data-icon="${nature === 'digital' ? 'key-round' : 'laptop'}"></span></span>
        <div class="ams-exit-handover-copy"><strong>${esc(assetName)}</strong><small>${esc(assetId)}${a.category_name ? ` · ${esc(a.category_name)}` : ''}</small><div class="ams-exit-handover-mobile-state">${stateHtml}</div>${timestamp ? `<small class="ams-exit-handover-time">${esc(exitFormatDate(timestamp, true))}</small>` : ''}</div>
        <div class="ams-exit-handover-status">${stateHtml}</div>
        <div class="ams-exit-handover-action">${action}</div>
      </article>`;
    }).join('');
  }

  function exitSetKpis(rows) {
    const list = Array.isArray(rows) ? rows : [];
    let awaiting = 0;
    let handover = 0;
    let ready = 0;
    list.forEach((row) => {
      if (exitIsTerminal(row)) return;
      const p = exitProgress(exitClearanceAssetsFromRow(row));
      if (p.total === 0 || (p.received === p.total && p.pending === 0 && p.submitted === 0)) ready += 1;
      else if (p.submitted > 0 || p.received > 0) handover += 1;
      else awaiting += 1;
    });
    const map = {
      'ams-exit-kpi-active': list.filter((r) => !exitIsTerminal(r)).length,
      'ams-exit-kpi-submitted': awaiting,
      'ams-exit-kpi-verification': handover,
      'ams-exit-kpi-completed': ready,
    };
    Object.keys(map).forEach((id) => { const el = document.getElementById(id); if (el) el.textContent = String(map[id]); });
  }

  function exitRenderRows(rows) {
    const box = document.getElementById('ams-exit-list');
    if (!box) return;
    const list = Array.isArray(rows) ? rows : [];
    state.exitRows = list;
    if ((state.exitQueue || 'active') === 'active') exitSetKpis(list);
    if (!list.length) {
      const history = (state.exitQueue || 'active') === 'history';
      box.innerHTML = `<div class="ams-exit-empty"><div><span><span data-icon="${history ? 'history' : 'log-out'}"></span></span><strong>${history ? 'No clearance history' : 'No active exit clearances'}</strong><p>${history ? 'Completed and cancelled Asset Exit Clearance requests will appear here.' : (state.role === 'admin' ? 'Start a clearance when an employee needs to hand over company assets.' : 'You do not currently have an active Asset Exit Clearance request.')}</p></div></div>`;
      state.api.icons();
      return;
    }
    box.innerHTML = list.map((row) => {
      const assets = exitClearanceAssetsFromRow(row);
      const counts = exitAssetCounts(assets);
      const p = exitProgress(assets);
      const meta = exitStatusMeta(row);
      const code = row.employee_code || row.details?.employee_code || row.employee_user_id || '';
      const initials = String(row.employee_name || 'E').split(/\s+/).slice(0, 2).map((v) => v.charAt(0)).join('').toUpperCase();
      const lwd = row.details?.last_working_date || '';
      return `<article class="ams-exit-case" data-exit-case="${esc(row.id)}">
        <div class="ams-exit-person"><span class="ams-exit-avatar">${esc(initials || 'E')}</span><div class="ams-exit-person-copy"><strong>${esc(row.employee_name || 'Employee')}</strong><small>${esc(row.ticket_no || '')}${code ? ` · ${esc(code)}` : ''}</small></div></div>
        <div class="ams-exit-cell"><div class="ams-exit-asset-count"><span class="ams-exit-mini"><span data-icon="package"></span>${counts.total} assets</span><span class="ams-exit-mini"><span data-icon="package-check"></span>${p.submitted} submitted</span><span class="ams-exit-mini"><span data-icon="circle-check-big"></span>${p.received} received</span></div>${lwd ? `<small>Last working: ${esc(exitFormatDate(lwd))}</small>` : '<small>Last working date not set</small>'}</div>
        <div class="ams-exit-cell"><span class="ams-exit-status ${meta.cls}">${esc(meta.text)}</span><small>${row.erp_request_id ? `HRMS linked · ${esc(row.source_reference || row.details?.erp_request_no || '')}` : 'AMS managed'}</small></div>
        <div class="ams-exit-cell"><strong>${esc(exitFormatDate(row.updated_at || row.created_at, true))}</strong><small>${esc(row.lifecycle_label || meta.text)}</small></div>
        <button type="button" class="ams-btn ams-btn-secondary ams-btn-sm ams-exit-view" data-exit-view="${esc(row.id)}">View</button>
      </article>`;
    }).join('');
    box.querySelectorAll('[data-exit-view]').forEach((btn) => btn.addEventListener('click', () => {
      const row = state.exitRows.find((r) => String(r.id) === String(btn.dataset.exitView));
      if (row) exitOpenDetail(row).catch((e) => state.api.toast(e.message || 'Unable to open clearance.', true));
    }));
    state.api.icons();
  }

  function exitUpdateQueueUi() {
    document.querySelectorAll('[data-exit-queue]').forEach((btn) => {
      const active = String(btn.dataset.exitQueue) === String(state.exitQueue || 'active');
      btn.classList.toggle('active', active);
      btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    const status = document.getElementById('ams-exit-status');
    if (status) {
      status.innerHTML = (state.exitQueue || 'active') === 'history'
        ? '<option value="">All history</option><option value="completed">Completed</option><option value="cancelled">Cancelled</option>'
        : '<option value="">All active statuses</option><option value="submitted">Awaiting Employee Submission</option><option value="in_progress">Handover In Progress</option>';
    }
    const kpis = document.querySelector('.ams-exit-kpis');
    if (kpis) kpis.hidden = (state.exitQueue || 'active') === 'history';
  }

  async function exitSetQueue(queue) {
    state.exitQueue = queue === 'history' ? 'history' : 'active';
    const status = document.getElementById('ams-exit-status');
    if (status) status.value = '';
    exitUpdateQueueUi();
    await exitLoad();
  }

  async function exitLoad() {
    const q = new URLSearchParams({ type: 'exit_clearance', queue: state.exitQueue || 'active' });
    const search = document.getElementById('ams-exit-search')?.value.trim() || '';
    const status = document.getElementById('ams-exit-status')?.value || '';
    if (search) q.set('search', search);
    if (status) q.set('status', status);
    const data = await state.api.get(`ops?${q.toString()}`);
    exitRenderRows(data.rows || []);
  }

  function exitResetStartForm() {
    const form = document.getElementById('ams-exit-start-form');
    if (form && typeof form.reset === 'function') form.reset();
    ['ams-exit-employee-id', 'ams-exit-employee-name', 'ams-exit-employee-code'].forEach((id) => { const el = document.getElementById(id); if (el) el.value = ''; });
    const selected = document.getElementById('ams-exit-selected-employee');
    if (selected) { selected.hidden = true; selected.innerHTML = ''; }
    const results = document.getElementById('ams-exit-employee-results');
    if (results) { results.hidden = true; results.innerHTML = ''; }
    const preview = document.getElementById('ams-exit-asset-preview');
    if (preview) preview.innerHTML = '<div class="ams-exit-placeholder"><span data-icon="package-search"></span><p>Select an employee to load assigned assets.</p></div>';
    state.exitSelectedEmployee = null;
    state.exitSelectedAssets = [];
    state.api.icons();
  }

  function exitOpenStart() {
    exitResetStartForm();
    openDialog(document.getElementById('ams-exit-start-dialog'));
    setTimeout(() => document.getElementById('ams-exit-employee-search')?.focus(), 30);
  }

  async function exitSearchEmployees(query) {
    const box = document.getElementById('ams-exit-employee-results');
    if (!box) return;
    if (!query || query.length < 2) { box.hidden = true; box.innerHTML = ''; return; }
    try {
      const data = await state.api.get(`ops/employees?search=${encodeURIComponent(query)}`);
      const rows = data.employees || [];
      state.exitEmployeeResults = rows;
      box.innerHTML = rows.length ? rows.slice(0, 12).map((e) => `<button type="button" class="ams-exit-employee-option" data-exit-employee="${esc(e.id)}"><span><strong>${esc(e.name || 'Employee')}</strong><small>${esc(e.department_name || e.department || 'No department')}</small></span><small>${esc(e.grid_id || e.employee_code || e.id)}</small></button>`).join('') : '<div class="ams-exit-placeholder"><p>No employees found.</p></div>';
      box.hidden = false;
      box.querySelectorAll('[data-exit-employee]').forEach((btn) => btn.addEventListener('click', () => {
        const emp = rows.find((e) => String(e.id) === String(btn.dataset.exitEmployee));
        if (emp) exitSelectEmployee(emp).catch((err) => state.api.toast(err.message || 'Unable to load employee assets.', true));
      }));
    } catch (e) {
      box.hidden = true;
      state.api.toast(e.message || 'Unable to search employees.', true);
    }
  }

  async function exitSelectEmployee(employee) {
    state.exitSelectedEmployee = employee;
    const id = document.getElementById('ams-exit-employee-id');
    const name = document.getElementById('ams-exit-employee-name');
    const code = document.getElementById('ams-exit-employee-code');
    const search = document.getElementById('ams-exit-employee-search');
    if (id) id.value = String(employee.id || '');
    if (name) name.value = employee.name || '';
    if (code) code.value = employee.grid_id || employee.employee_code || '';
    if (search) search.value = employee.name || '';
    const results = document.getElementById('ams-exit-employee-results');
    if (results) results.hidden = true;
    const selected = document.getElementById('ams-exit-selected-employee');
    if (selected) {
      selected.innerHTML = `<span class="ams-exit-avatar">${esc(String(employee.name || 'E').charAt(0).toUpperCase())}</span><div><strong>${esc(employee.name || 'Employee')}</strong><small>${esc(employee.grid_id || employee.employee_code || employee.id)}${employee.department_name ? ` · ${esc(employee.department_name)}` : ''}</small></div>`;
      selected.hidden = false;
    }
    const preview = document.getElementById('ams-exit-asset-preview');
    if (preview) preview.innerHTML = '<div class="ams-exit-placeholder"><span data-icon="loader-circle"></span><p>Loading current assignments…</p></div>';
    state.api.icons();
    const data = await state.api.get(`ops/exit-clearance/employee-assets?employee_user_id=${encodeURIComponent(employee.id)}`);
    state.exitSelectedAssets = data.assets || [];
    const c = data.summary || exitAssetCounts(state.exitSelectedAssets);
    if (preview) preview.innerHTML = `<div class="ams-exit-summary-card"><div><strong>${esc(c.total || 0)} assigned asset${Number(c.total || 0) === 1 ? '' : 's'}</strong><p>${esc(c.physical || 0)} physical · ${esc(c.digital || 0)} digital</p></div><div class="ams-exit-summary-meta">Current custody</div></div><div class="ams-exit-assets">${exitAssetRowsHtml(state.exitSelectedAssets, 'This employee currently has no active AMS assignments. The clearance can be started and closed by Admin after verification.')}</div>`;
    state.api.icons();
  }

  async function exitSubmitStart(event) {
    event.preventDefault();
    const employeeId = Number(document.getElementById('ams-exit-employee-id')?.value || 0);
    const employeeName = document.getElementById('ams-exit-employee-name')?.value || '';
    const employeeCode = document.getElementById('ams-exit-employee-code')?.value || '';
    if (!employeeId || !employeeName) {
      state.api.toast('Select an employee before requesting asset submission.', true);
      document.getElementById('ams-exit-employee-search')?.focus();
      return;
    }
    const button = document.getElementById('ams-exit-start-submit');
    try {
      state.api.setButtonBusy?.(button, true, 'Requesting…');
      await state.api.post('ops', {
        type: 'exit_clearance',
        employee_user_id: employeeId,
        employee_name: employeeName,
        employee_code: employeeCode,
        reason: document.getElementById('ams-exit-reason')?.value.trim() || 'Submit all company assets for Asset Exit Clearance.',
        priority: 'normal',
        details: { last_working_date: document.getElementById('ams-exit-last-working-date')?.value || '' },
      });
      state.api.toast(`Asset submission requested from ${employeeName}.`);
      closeDialog(document.getElementById('ams-exit-start-dialog'));
      await exitSetQueue('active');
    } catch (e) {
      state.api.toast(e.message || 'Unable to start Asset Exit Clearance.', true);
    } finally {
      state.api.setButtonBusy?.(button, false);
    }
  }

  function exitProgressHtml(row, assets) {
    const p = exitProgress(assets);
    const terminal = exitIsTerminal(row);
    const cancelled = ['cancelled', 'rejected'].includes(String(row?.status || '').toLowerCase());
    const employeeDone = p.total === 0 || p.pending === 0;
    const adminDone = p.total === 0 || (p.received === p.total && p.pending === 0 && p.submitted === 0);
    return `<div class="ams-exit-flow ams-exit-flow-four">
      <div class="ams-exit-flow-step done"><i>✓</i><span>Requested</span></div>
      <div class="ams-exit-flow-step ${employeeDone ? 'done' : 'active'}"><i>${employeeDone ? '✓' : '2'}</i><span>Employee submits</span></div>
      <div class="ams-exit-flow-step ${adminDone ? 'done' : (p.submitted > 0 || p.received > 0 ? 'active' : '')}"><i>${adminDone ? '✓' : '3'}</i><span>Admin receives</span></div>
      <div class="ams-exit-flow-step ${terminal && !cancelled ? 'done' : (adminDone && !cancelled ? 'active' : '')}"><i>${terminal && !cancelled ? '✓' : '4'}</i><span>${cancelled ? 'Cancelled' : 'Closed'}</span></div>
    </div>`;
  }

  async function exitOpenDetail(row) {
    const dialog = document.getElementById('ams-exit-detail-dialog');
    const body = document.getElementById('ams-exit-detail-body');
    const foot = document.getElementById('ams-exit-detail-foot');
    if (!dialog || !body || !foot) return;
    state.exitCurrentRow = row;
    const meta = exitStatusMeta(row);
    document.getElementById('ams-exit-detail-title').textContent = row.ticket_no || 'Asset Exit Clearance';
    document.getElementById('ams-exit-detail-subtitle').textContent = state.role === 'admin'
      ? `${row.employee_name || 'Employee'} · ${meta.text}`
      : `Your asset handover · ${meta.text}`;
    body.innerHTML = '<div class="ams-exit-placeholder"><span data-icon="loader-circle"></span><p>Refreshing clearance assets…</p></div>';
    foot.innerHTML = '<button type="button" class="ams-btn ams-btn-secondary" data-ams-exit-close="detail">Close</button>';
    if (!dialog.open) openDialog(dialog);
    state.api.icons();

    let currentAssets = [];
    try {
      if (!exitIsTerminal(row)) {
        const live = await state.api.get(`ops/exit-clearance/employee-assets?employee_user_id=${encodeURIComponent(row.employee_user_id || 0)}`);
        currentAssets = live.assets || [];
      }
    } catch (e) {
      if (!exitIsTerminal(row)) throw e;
    }
    const assets = exitMergeAssets(row, currentAssets);
    const counts = exitAssetCounts(assets);
    const p = exitProgress(assets);
    const details = row.details || {};
    const readyToClose = !exitIsTerminal(row) && currentAssets.length === 0 && p.pending === 0 && p.submitted === 0;
    const roleMessage = state.role === 'admin'
      ? '<strong>Admin receiving</strong><p>Only assets submitted by the employee can be marked Received. Receiving an asset immediately ends that exact AMS assignment.</p>'
      : '<strong>Your asset submission</strong><p>Submit each asset separately after you have handed it over. Asset Admin will verify receipt and unassign it.</p>';

    body.innerHTML = `${exitProgressHtml(row, assets)}
      <section class="ams-exit-summary-card"><div><strong>${esc(row.employee_name || 'Employee')}</strong><p>${esc(row.employee_code || row.employee_user_id || '')}${details.last_working_date ? ` · Last working ${esc(exitFormatDate(details.last_working_date))}` : ''}</p></div><div class="ams-exit-summary-meta"><span class="ams-exit-status ${meta.cls}">${esc(meta.text)}</span></div></section>
      ${!exitIsTerminal(row) ? `<section class="ams-exit-role-note ${state.role === 'admin' ? 'admin' : 'staff'}">${roleMessage}</section>` : ''}
      <section><div class="ams-exit-section-title"><span><span data-icon="package"></span></span><div><strong>${exitIsTerminal(row) ? 'Clearance asset history' : (state.role === 'admin' ? 'Assets to receive' : 'Assets to submit')}</strong><small>${counts.total} total · ${p.pending} awaiting employee · ${p.submitted} submitted · ${p.received} received</small></div></div><div class="ams-exit-handover-list">${exitHandoverRowsHtml(row, assets)}</div></section>
      ${state.role === 'admin' && readyToClose ? '<section class="ams-exit-ready-banner"><span data-icon="badge-check"></span><div><strong>All assets received and unassigned</strong><p>This clearance is ready to close. Closing moves it to History.</p></div></section>' : ''}
      ${state.role === 'admin' && readyToClose ? '<label class="ams-exit-field"><span>Closure note</span><textarea id="ams-exit-close-note" rows="2" placeholder="Optional final clearance note"></textarea></label>' : ''}
      ${state.role === 'admin' && !exitIsTerminal(row) && p.submitted === 0 && p.received === 0 ? '<section class="ams-exit-cancel-box"><strong>Cancel clearance</strong><small>Use only if this request was created in error.</small><textarea class="ams-exit-note" id="ams-exit-cancel-reason" placeholder="Cancellation reason"></textarea></section>' : ''}`;

    const close = '<button type="button" class="ams-btn ams-btn-secondary" data-ams-exit-close="detail">Close</button>';
    if (state.role === 'admin' && readyToClose) {
      foot.innerHTML = `${close}<button type="button" class="ams-btn ams-btn-primary" id="ams-exit-admin-close"><span data-icon="circle-check-big"></span>Close Clearance</button>`;
      document.getElementById('ams-exit-admin-close')?.addEventListener('click', () => exitAdminClose(row));
    } else if (state.role === 'admin' && !exitIsTerminal(row) && p.submitted === 0 && p.received === 0) {
      foot.innerHTML = `<button type="button" class="ams-btn ams-btn-secondary ams-exit-danger-action" id="ams-exit-cancel"><span data-icon="x-circle"></span>Cancel Clearance</button>${close}`;
      document.getElementById('ams-exit-cancel')?.addEventListener('click', () => exitAdminCancel(row));
    } else {
      foot.innerHTML = close;
    }

    body.querySelectorAll('[data-exit-submit-asset]').forEach((btn) => btn.addEventListener('click', () => exitEmployeeSubmitAsset(row, Number(btn.dataset.exitSubmitAsset || 0), btn)));
    body.querySelectorAll('[data-exit-receive-asset]').forEach((btn) => btn.addEventListener('click', () => exitAdminReceiveAsset(row, Number(btn.dataset.exitReceiveAsset || 0), btn)));
    foot.querySelectorAll('[data-ams-exit-close="detail"]').forEach((b) => b.addEventListener('click', () => closeDialog(dialog)));
    state.api.icons();
  }

  async function exitRefreshOpenDetail(rowId) {
    await exitLoad();
    const updated = state.exitRows.find((r) => String(r.id) === String(rowId));
    if (updated) await exitOpenDetail(updated);
    else closeDialog(document.getElementById('ams-exit-detail-dialog'));
  }

  async function exitEmployeeSubmitAsset(row, assignmentId, button) {
    if (!assignmentId) return;
    try {
      state.api.setButtonBusy?.(button, true, 'Submitting…');
      await state.api.post(`ops/exit-clearance/${encodeURIComponent(row.id)}/assets/${encodeURIComponent(assignmentId)}/submit`, {});
      state.api.toast('Asset submitted. Awaiting Asset Admin receipt.');
      await exitRefreshOpenDetail(row.id);
    } catch (e) {
      state.api.toast(e.message || 'Unable to submit this asset.', true);
    } finally {
      state.api.setButtonBusy?.(button, false);
    }
  }

  async function exitAdminReceiveAsset(row, assignmentId, button) {
    if (!assignmentId) return;
    try {
      state.api.setButtonBusy?.(button, true, 'Receiving…');
      await state.api.post(`ops/exit-clearance/${encodeURIComponent(row.id)}/assets/${encodeURIComponent(assignmentId)}/receive`, {});
      state.api.toast('Asset received and unassigned.');
      await exitRefreshOpenDetail(row.id);
    } catch (e) {
      state.api.toast(e.message || 'Unable to receive/unassign this asset.', true);
    } finally {
      state.api.setButtonBusy?.(button, false);
    }
  }

  async function exitAdminClose(row) {
    const button = document.getElementById('ams-exit-admin-close');
    try {
      state.api.setButtonBusy?.(button, true, 'Closing…');
      await state.api.post(`ops/exit-clearance/${encodeURIComponent(row.id)}/close`, {
        note: document.getElementById('ams-exit-close-note')?.value.trim() || '',
      });
      state.api.toast('Asset Exit Clearance closed and moved to History.');
      closeDialog(document.getElementById('ams-exit-detail-dialog'));
      await exitSetQueue('history');
    } catch (e) {
      state.api.toast(e.message || 'Unable to close clearance.', true);
    } finally {
      state.api.setButtonBusy?.(button, false);
    }
  }

  async function exitAdminCancel(row) {
    const field = document.getElementById('ams-exit-cancel-reason');
    const reason = field?.value.trim() || '';
    if (!reason) {
      state.api.toast('Cancellation reason is required.', true);
      field?.focus();
      return;
    }
    const button = document.getElementById('ams-exit-cancel');
    try {
      state.api.setButtonBusy?.(button, true, 'Cancelling…');
      await state.api.post(`ops/exit-clearance/${encodeURIComponent(row.id)}/cancel`, { reason });
      state.api.toast('Asset Exit Clearance cancelled and moved to History.');
      closeDialog(document.getElementById('ams-exit-detail-dialog'));
      await exitSetQueue('history');
    } catch (e) {
      state.api.toast(e.message || 'Unable to cancel clearance.', true);
    } finally {
      state.api.setButtonBusy?.(button, false);
    }
  }

  async function initExitWorkspace(api) {
    state.exitQueue = 'active';
    exitUpdateQueueUi();
    document.querySelectorAll('[data-exit-queue]').forEach((btn) => btn.addEventListener('click', () => {
      exitSetQueue(btn.dataset.exitQueue || 'active').catch((e) => api.toast(e.message || 'Unable to switch clearance view.', true));
    }));
    document.getElementById('ams-exit-start')?.addEventListener('click', exitOpenStart);
    document.querySelectorAll('[data-ams-exit-close="start"]').forEach((b) => b.addEventListener('click', () => closeDialog(document.getElementById('ams-exit-start-dialog'))));
    document.querySelectorAll('[data-ams-exit-close="detail"]').forEach((b) => b.addEventListener('click', () => closeDialog(document.getElementById('ams-exit-detail-dialog'))));
    document.getElementById('ams-exit-start-form')?.addEventListener('submit', exitSubmitStart);
    document.getElementById('ams-exit-employee-search')?.addEventListener('input', (e) => {
      clearTimeout(state._exitEmployeeTimer);
      const q = e.target.value.trim();
      state._exitEmployeeTimer = setTimeout(() => exitSearchEmployees(q), 250);
    });
    document.getElementById('ams-exit-refresh')?.addEventListener('click', () => exitLoad().catch((e) => api.toast(e.message || 'Unable to refresh clearances.', true)));
    document.getElementById('ams-exit-status')?.addEventListener('change', () => exitLoad().catch((e) => api.toast(e.message || 'Unable to filter clearances.', true)));
    document.getElementById('ams-exit-search')?.addEventListener('input', () => {
      clearTimeout(state._exitSearchTimer);
      state._exitSearchTimer = setTimeout(() => exitLoad().catch((e) => api.toast(e.message || 'Unable to search clearances.', true)), 280);
    });
    await exitLoad();
    api.icons();
  }

  async function init(api) {
    const el = root();
    if (!el) return;
    if (el.dataset.amsOpsBound === '1') return;
    el.dataset.amsOpsBound = '1';
    state.api = api;
    state.type = el.getAttribute('data-ams-ops-type') || '';
    state.role = el.getAttribute('data-ams-ops-role') || (api.cfg.role === 'operator' ? 'operator' : (api.cfg.isStaff ? 'staff' : 'admin'));
    state.repairOnly = el.getAttribute('data-ams-repair-only') === '1';
    if (!state.type) return;
    if (state.type === 'exit_clearance' && document.getElementById('ams-exit-list')) {
      try {
        await initExitWorkspace(api);
      } catch (e) {
        api.toast(e.message || 'Unable to load Asset Exit Clearance.', true);
        exitRenderRows([]);
      }
      return;
    }
    if (window.AMSRrWorkflow) window.AMSRrWorkflow.init(api);

    showTypeFields(state.type);
    configureOperationalFilters();
    document.getElementById('ams-ops-open')?.addEventListener('click', () => {
      openCreate().catch((e) => api.toast(e.message || 'Unable to open the request form.', true));
    });
    document.getElementById('ams-exit-hrms-sync')?.addEventListener('click', syncHrms);
    document.getElementById('ams-ops-refresh')?.addEventListener('click', () => load().catch((e) => api.toast(e.message, true)));
    document.getElementById('ams-ops-status')?.addEventListener('change', () => load().catch((e) => api.toast(e.message, true)));
    document.getElementById('ams-ops-date-from')?.addEventListener('change', () => load().catch((e) => api.toast(e.message, true)));
    document.getElementById('ams-ops-date-to')?.addEventListener('change', () => load().catch((e) => api.toast(e.message, true)));
    document.getElementById('ams-ops-reset')?.addEventListener('click', () => {
      const s = document.getElementById('ams-ops-search');
      const st = document.getElementById('ams-ops-status');
      const df = document.getElementById('ams-ops-date-from');
      const dt = document.getElementById('ams-ops-date-to');
      if (s) s.value = '';
      if (st) st.value = '';
      if (df) df.value = '';
      if (dt) dt.value = '';
      load().catch((e) => api.toast(e.message, true));
    });
    document.getElementById('ams-ops-search')?.addEventListener('input', () => {
      clearTimeout(state._t);
      state._t = setTimeout(() => load().catch((e) => api.toast(e.message, true)), 300);
    });
    document.querySelectorAll('[data-ams-ops-close]').forEach((b) => b.addEventListener('click', () => closeDialog(document.getElementById('ams-ops-dialog'))));
    document.querySelectorAll('[data-ams-ops-status-close]').forEach((b) => b.addEventListener('click', () => closeDialog(document.getElementById('ams-ops-status-dialog'))));
    document.querySelectorAll('[data-ams-ops-workflow-close]').forEach((b) => b.addEventListener('click', () => closeDialog(document.getElementById('ams-ops-workflow-dialog'))));
    document.querySelectorAll('[data-ams-repair-admin-close]').forEach((b) => b.addEventListener('click', () => closeDialog(document.getElementById('ams-repair-admin-dialog'))));
    document.getElementById('ams-repair-admin-dialog')?.addEventListener('click', (e) => {
      if (e.target?.matches?.('[data-ams-repair-admin-close]')) {
        closeDialog(document.getElementById('ams-repair-admin-dialog'));
      }
    });
    document.getElementById('ams-ops-form')?.addEventListener('submit', submitCreate);
    document.getElementById('ams-ops-form')?.addEventListener('input', (e) => {
      const el = e.target;
      if (!el || !el.classList || !el.classList.contains('ams-field-invalid')) return;
      el.classList.remove('ams-field-invalid');
      el.closest('label')?.querySelector('.ams-field-error')?.remove();
    });
    document.getElementById('ams-ops-form')?.addEventListener('change', (e) => {
      const el = e.target;
      if (!el || !el.classList || !el.classList.contains('ams-field-invalid')) return;
      el.classList.remove('ams-field-invalid');
      el.closest('label')?.querySelector('.ams-field-error')?.remove();
    });
    document.getElementById('ams-ops-status-form')?.addEventListener('submit', submitStatus);
    document.getElementById('ams-ops-workflow-form')?.addEventListener('submit', submitOperationalWorkflow);
    document.getElementById('ams-ops-emp-search')?.addEventListener('input', (e) => {
      clearTimeout(state._empT);
      state._empT = setTimeout(() => searchOpsEmployees(e.target.value.trim()), 250);
    });
    document.getElementById('ams-ops-admin-emp-search')?.addEventListener('input', (e) => {
      const id = document.getElementById('ams-ops-employee-user-id');
      const name = document.getElementById('ams-ops-employee-name');
      if (id) id.value = '';
      if (name) name.value = '';
      clearTimeout(state._adminEmpT);
      state._adminEmpT = setTimeout(() => searchAdminEmployees(e.target.value.trim()), 250);
    });
    document.getElementById('ams-ops-my-asset')?.addEventListener('change', updateAssetPreview);
    document.getElementById('ams-ops-transfer-nature')?.addEventListener('change', (e) => {
      fillAssetDropdown(e.target.value);
    });
    document.getElementById('ams-ops-return-nature')?.addEventListener('change', (e) => {
      fillReturnAssetDropdown(e.target.value);
    });
    document.getElementById('ams-ops-repair-nature')?.addEventListener('change', (e) => {
      fillRepairAssetDropdown(e.target.value);
    });
    document.getElementById('ams-ops-repair-asset')?.addEventListener('change', updateRepairPreview);
    document.getElementById('ams-ops-emp-clear')?.addEventListener('click', clearSelectedEmployee);

    const disposalRoot = document.getElementById('ams-disposal-root');
    if (disposalRoot && state.type === 'disposal') {
      const statusSelect = document.getElementById('ams-ops-status');
      const tabStatusMap = {
        all: '',
        submitted: 'submitted',
        under_review: 'under_review',
        approved: 'approved',
        completed: 'completed',
        rejected: 'rejected',
      };
      disposalRoot.querySelectorAll('[data-disposal-tab]').forEach((btn) => {
        btn.addEventListener('click', () => {
          disposalRoot.querySelectorAll('[data-disposal-tab]').forEach((b) => b.classList.toggle('is-active', b === btn));
          const tab = btn.getAttribute('data-disposal-tab') || 'all';
          if (statusSelect) statusSelect.value = tabStatusMap[tab] || '';
          load();
        });
      });
    }

    try {
      await load();
    } catch (e) {
      api.toast(e.message || 'Unable to load tickets.', true);
      renderRows([]);
    }
    api.icons();
  }

  window.AMSOps = { init };
})();
