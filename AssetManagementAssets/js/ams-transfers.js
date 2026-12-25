(function () {
  'use strict';

  const esc = (value) => String(value == null ? '' : value).replace(/[&<>'"]/g, (char) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;',
  }[char]));
  const label = (value) => String(value || '').replace(/_/g, ' ').replace(/\b\w/g, (char) => char.toUpperCase());
  const dateTime = (value) => {
    const raw = String(value || '');
    if (!raw) return '—';
    const parsed = new Date(raw.replace(' ', 'T'));
    if (Number.isNaN(parsed.getTime())) return raw.slice(0, 16);
    return parsed.toLocaleString([], { year: 'numeric', month: 'short', day: '2-digit', hour: '2-digit', minute: '2-digit' });
  };
  const initials = (name) => String(name || 'E').split(/\s+/).filter(Boolean).slice(0, 2).map((part) => part[0]).join('').toUpperCase();
  const statusCopy = (status) => ({
    pending_lead: 'Awaiting Team Lead',
    submitted: 'Awaiting Admin',
    approved: 'Awaiting Admin',
    acknowledged: 'Awaiting Admin',
    in_progress: 'Awaiting Admin',
    pending: 'Awaiting Admin',
    completed: 'Transferred',
    rejected: 'Rejected',
    cancelled: 'Cancelled',
  }[String(status || '').toLowerCase()] || label(status));
  const statusTone = (status) => {
    const value = String(status || '').toLowerCase();
    if (value === 'completed') return 'success';
    if (['rejected', 'cancelled'].includes(value)) return 'danger';
    if (['submitted', 'approved', 'acknowledged', 'in_progress', 'pending'].includes(value)) return 'info';
    return 'warning';
  };

  const state = {
    api: null,
    mode: 'admin',
    transferMode: 'direct',
    isLead: false,
    review: [],
    history: [],
    mine: [],
    leadQueue: [],
    adminAssets: [],
    openRequests: [],
    selectedRequest: null,
    selectedTicket: null,
    myAssets: [],
    selectedAsset: null,
    selectedAssignment: null,
    selectedEmployee: null,
    currentRecord: null,
    activeTab: 'review',
    employeeTimer: null,
    searchTimer: null,
    assetTimer: null,
    requestNature: '',
  };

  function root() {
    return document.getElementById('ams-transfer-root');
  }

  function openDialog(id) {
    const dialog = document.getElementById(id);
    if (!dialog) return;
    document.documentElement.classList.add('ams-modal-open');
    document.body.classList.add('ams-modal-open');
    if (typeof dialog.showModal === 'function') dialog.showModal();
    else dialog.setAttribute('open', 'open');
  }

  function closeDialog(id) {
    const dialog = document.getElementById(id);
    if (!dialog) return;
    if (typeof dialog.close === 'function' && dialog.open) dialog.close();
    else dialog.removeAttribute('open');
    document.documentElement.classList.remove('ams-modal-open');
    document.body.classList.remove('ams-modal-open');
  }

  function setStats(summary) {
    document.querySelectorAll('[data-transfer-stat]').forEach((node) => {
      node.textContent = String(Number((summary || {})[node.dataset.transferStat] || 0));
    });
  }

  function setCount(name, value) {
    document.querySelectorAll(`[data-transfer-count="${name}"]`).forEach((node) => {
      node.textContent = String(Number(value || 0));
    });
  }

  function assetIcon(nature) {
    return String(nature || '').toLowerCase() === 'digital' ? 'cloud' : 'laptop';
  }

  function assetIdentity(row) {
    const nature = String(row.asset_nature || row.nature || '').toLowerCase();
    const source = String(row.source || '').toLowerCase();
    if (nature === 'digital') return 'Digital registration';
    if (source.includes('manual')) return 'Manual AMS registration';
    return 'Registered physical asset';
  }

  function routeLabel(row) {
    const origin = String(row?.details?.request_origin || row?.details?.transfer_mode || '').toLowerCase();
    if (origin === 'against_asset_request' || origin === 'against_request') return 'Against asset request';
    if (row && row.details && row.details.admin_direct) return 'Admin direct';
    return 'Staff → Lead → Admin';
  }

  function emptyRow(columns, title, copy, icon) {
    return `<tr><td colspan="${columns}" class="ams-transfer-empty"><span data-icon="${esc(icon || 'inbox')}"></span><strong>${esc(title)}</strong><small>${esc(copy)}</small></td></tr>`;
  }

  function transferMovement(row) {
    const details = row.details || {};
    return `<div class="ams-transfer-movement">
      <span><i class="ams-transfer-person-dot"></i><strong>${esc(details.from_employee_name || row.employee_name || '—')}</strong></span>
      <span data-icon="arrow-right"></span>
      <span><i class="ams-transfer-person-dot is-destination"></i><strong>${esc(details.to_employee_name || details.to_employee || '—')}</strong></span>
    </div>`;
  }

  function assetCell(row) {
    const details = row.details || {};
    const nature = row.asset_nature || details.asset_nature || 'physical';
    return `<div class="ams-transfer-asset-cell">
      <span class="ams-transfer-row-icon ${nature === 'digital' ? 'is-digital' : ''}"><span data-icon="${assetIcon(nature)}"></span></span>
      <div><strong>${esc(row.asset_name || row.asset_id || 'Unnamed asset')}</strong><small>${esc(row.asset_id || 'AMS registered')} · ${esc(label(nature))}</small></div>
    </div>`;
  }

  function filterRows(rows) {
    const query = String(document.getElementById('ams-transfer-search')?.value || '').trim().toLowerCase();
    const nature = document.getElementById('ams-transfer-nature-filter')?.value || '';
    const status = document.getElementById('ams-transfer-status-filter')?.value || '';
    return (rows || []).filter((row) => {
      const details = row.details || {};
      const haystack = [
        row.ticket_no, row.asset_id, row.asset_name, row.employee_name, row.reason,
        details.from_employee_name, details.to_employee_name, details.to_employee_grid_id,
        details.lead_requested_by_name, row.involvement,
      ].join(' ').toLowerCase();
      if (query && !haystack.includes(query)) return false;
      if (nature && String(row.asset_nature || details.asset_nature || '').toLowerCase() !== nature) return false;
      if (status && String(row.status || '').toLowerCase() !== status) return false;
      return true;
    });
  }

  function renderAdmin() {
    const reviewRows = filterRows(state.review);
    const historyRows = filterRows(state.history);
    const reviewBody = document.getElementById('ams-transfer-review-rows');
    const historyBody = document.getElementById('ams-transfer-history-rows');

    if (reviewBody) {
      reviewBody.innerHTML = reviewRows.length ? reviewRows.map((row) => {
        const details = row.details || {};
        return `<tr>
          <td><div class="ams-transfer-request-cell"><strong>${esc(row.ticket_no || '—')}</strong><small>${esc(row.employee_name || 'Unknown requester')}</small></div></td>
          <td>${assetCell(row)}</td>
          <td>${transferMovement(row)}</td>
          <td><div class="ams-transfer-lead-cell"><strong>${esc(details.lead_reviewed_by_name || 'Team Lead')}</strong><small>${esc(dateTime(details.lead_reviewed_at))}</small></div></td>
          <td><span class="ams-chip ${statusTone(row.status)}">${esc(statusCopy(row.status))}</span></td>
          <td><span class="ams-transfer-date">${esc(dateTime(row.created_at))}</span></td>
          <td class="ams-transfer-action-col"><button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-admin-review="${esc(row.id)}"><span data-icon="clipboard-check"></span>Review</button></td>
        </tr>`;
      }).join('') : emptyRow(7, 'No requests awaiting Admin', 'Lead-approved staff transfer requests will appear here.', 'badge-check');
    }

    if (historyBody) {
      historyBody.innerHTML = historyRows.length ? historyRows.map((row) => `<tr>
        <td><div class="ams-transfer-request-cell"><strong>${esc(row.ticket_no || '—')}</strong><small>${esc(row.employee_name || 'Admin')}</small></div></td>
        <td>${assetCell(row)}</td>
        <td>${transferMovement(row)}</td>
        <td><span class="ams-transfer-route">${esc(routeLabel(row))}</span></td>
        <td><span class="ams-chip ${statusTone(row.status)}">${esc(statusCopy(row.status))}</span></td>
        <td><span class="ams-transfer-date">${esc(dateTime(row.updated_at || row.created_at))}</span></td>
        <td><span class="ams-transfer-resolution">${esc(row.resolution || '—')}</span></td>
      </tr>`).join('') : emptyRow(7, 'No transfer history', 'Completed, rejected and cancelled records will appear here.', 'history');
    }

    setCount('review', reviewRows.length);
    setCount('history', historyRows.length);
    const visible = state.activeTab === 'review' ? reviewRows.length : historyRows.length;
    const count = document.getElementById('ams-transfer-result-count');
    if (count) count.textContent = `${visible} record${visible === 1 ? '' : 's'}`;
    bindAdminRowActions();
    state.api.icons();
  }

  function involvementLabel(row) {
    const code = String(row.involvement || '').toLowerCase();
    if (code === 'incoming') return 'Coming to you';
    if (code === 'your_asset') return 'Your asset';
    if (code === 'requested') return 'You requested';
    return '';
  }

  function renderStaff() {
    const rows = filterRows(state.mine);
    const mineBody = document.getElementById('ams-transfer-my-rows');
    if (mineBody) {
      mineBody.innerHTML = rows.length ? rows.map((row) => {
        const details = row.details || {};
        const status = String(row.status || '').toLowerCase();
        const stage = status === 'pending_lead' ? 'Team Lead review'
          : (['submitted', 'approved', 'acknowledged', 'in_progress', 'pending'].includes(status) ? 'Admin review'
            : (status === 'completed' ? 'Custody updated' : 'Closed'));
        const raisedBy = details.lead_requested_by_name || row.employee_name || 'Team Lead';
        const role = involvementLabel(row);
        return `<tr>
          <td><div class="ams-transfer-request-cell"><strong>${esc(row.ticket_no || '—')}</strong><small>${esc(raisedBy)}${role ? ' · ' + esc(role) : ''} · ${esc(dateTime(row.created_at))}</small></div></td>
          <td>${assetCell(row)}</td>
          <td>${state.isLead
            ? `<div class="ams-transfer-destination"><strong>${esc(details.to_employee_name || details.to_employee || '—')}</strong><small>${esc(details.to_employee_grid_id || '')}</small></div>`
            : transferMovement(row)}</td>
          <td><span class="ams-transfer-stage">${esc(stage)}</span></td>
          <td><span class="ams-chip ${statusTone(row.status)}">${esc(statusCopy(row.status))}</span></td>
          <td><span class="ams-transfer-date">${esc(dateTime(row.updated_at || row.created_at))}</span></td>
          <td class="ams-transfer-action-col"><button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-view-request="${esc(row.id)}"><span data-icon="eye"></span>View</button></td>
        </tr>`;
      }).join('') : emptyRow(7, 'No transfer activity', state.isLead
        ? 'Request Admin to transfer an asset assigned to you or your team.'
        : 'When your Team Lead or Admin transfers an asset you hold or receive, it will appear here.', 'arrow-left-right');
    }

    const leadBody = document.getElementById('ams-transfer-lead-rows');
    if (leadBody) {
      leadBody.innerHTML = state.leadQueue.length ? state.leadQueue.map((row) => {
        const details = row.details || {};
        return `<tr>
          <td><div class="ams-transfer-request-cell"><strong>${esc(row.ticket_no || '—')}</strong><small>${esc(details.requester_department_name || '')}</small></div></td>
          <td>${assetCell(row)}</td>
          <td><div class="ams-transfer-destination"><strong>${esc(details.from_employee_name || row.employee_name || '—')}</strong><small>${esc(row.employee_name || '')}</small></div></td>
          <td><div class="ams-transfer-destination"><strong>${esc(details.to_employee_name || '—')}</strong><small>${esc(details.to_employee_grid_id || '')}</small></div></td>
          <td><span class="ams-transfer-reason-preview">${esc(row.reason || '—')}</span></td>
          <td><span class="ams-transfer-date">${esc(dateTime(row.created_at))}</span></td>
          <td class="ams-transfer-action-col"><button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-lead-review="${esc(row.id)}"><span data-icon="user-check"></span>Review</button></td>
        </tr>`;
      }).join('') : emptyRow(7, 'Lead queue is clear', 'Legacy member requests awaiting lead review appear here.', 'badge-check');
    }

    setCount('lead', state.leadQueue.length);
    const count = document.getElementById('ams-transfer-result-count');
    if (count) count.textContent = `${rows.length} request${rows.length === 1 ? '' : 's'}`;
    bindStaffRowActions();
    state.api.icons();
  }

  async function load() {
    if (state.mode === 'staff') {
      const data = await state.api.get('transfers/self-service');
      state.mine = data.my_requests || [];
      state.leadQueue = data.lead_queue || [];
      state.isLead = !!data.is_team_lead;
      setStats(data.summary || {});
      renderStaff();
      return;
    }

    const data = await state.api.get('transfers');
    state.review = data.review_queue || [];
    state.history = data.history || [];
    setStats(data.summary || {});
    renderAdmin();
  }

  function reviewMeta(key, value, wide) {
    return `<div class="ams-transfer-review-item${wide ? ' is-wide' : ''}"><span>${esc(key)}</span><strong>${esc(value || '—')}</strong></div>`;
  }

  function bindAdminRowActions() {
    document.querySelectorAll('[data-admin-review]').forEach((button) => {
      button.addEventListener('click', () => openAdminReview(Number(button.dataset.adminReview)));
    });
  }

  function openAdminReview(id) {
    const row = state.review.find((item) => Number(item.id) === Number(id));
    if (!row) return;
    state.currentRecord = row;
    const details = row.details || {};
    document.getElementById('ams-transfer-review-id').value = String(row.id);
    document.getElementById('ams-transfer-review-title').textContent = row.ticket_no || 'Transfer request';
    document.getElementById('ams-transfer-review-subtitle').textContent = `${row.asset_name || row.asset_id || 'Asset'} · ${statusCopy(row.status)}`;
    document.getElementById('ams-transfer-review-status').textContent = statusCopy(row.status);
    document.getElementById('ams-transfer-review-notes').value = '';
    document.getElementById('ams-transfer-review-details').innerHTML = [
      reviewMeta('Asset', row.asset_name || row.asset_id),
      reviewMeta('AMS asset ID', row.asset_id),
      reviewMeta('Asset type', label(row.asset_nature || details.asset_nature || 'physical')),
      reviewMeta('Requested by', row.employee_name),
      reviewMeta('Current holder', details.from_employee_name),
      reviewMeta('Destination', `${details.to_employee_name || '—'}${details.to_employee_grid_id ? ' · ' + details.to_employee_grid_id : ''}`),
      reviewMeta(
        details.lead_initiated || details.request_origin === 'team_lead_request' ? 'Requested by Team Lead' : 'Team Lead',
        details.lead_reviewed_by_name || row.employee_name || '—'
      ),
      details.lead_reviewed_at ? reviewMeta('Lead submitted', dateTime(details.lead_reviewed_at)) : '',
      reviewMeta('Reason', row.reason, true),
    ].join('');
    openDialog('ams-transfer-review-dialog');
    state.api.icons();
  }

  async function adminDecision(decision) {
    const id = Number(document.getElementById('ams-transfer-review-id')?.value || 0);
    const notes = document.getElementById('ams-transfer-review-notes')?.value.trim() || '';
    if (!id) return;
    if (decision === 'reject' && !notes) {
      state.api.toast('Enter a rejection reason.', true);
      return;
    }
    const button = document.getElementById(decision === 'transfer' ? 'ams-transfer-admin-complete' : 'ams-transfer-admin-reject');
    const original = button?.innerHTML || '';
    try {
      if (button) { button.disabled = true; button.textContent = decision === 'transfer' ? 'Transferring…' : 'Rejecting…'; }
      await state.api.post(`transfers/${id}/admin-decision`, { decision, notes });
      state.api.toast(decision === 'transfer' ? 'Custody transferred successfully.' : 'Transfer request rejected.');
      closeDialog('ams-transfer-review-dialog');
      await load();
    } catch (error) {
      state.api.toast(error.message || 'Unable to update transfer request.', true);
    } finally {
      if (button) { button.disabled = false; button.innerHTML = original; state.api.icons(); }
    }
  }

  function bindStaffRowActions() {
    document.querySelectorAll('[data-view-request]').forEach((button) => {
      button.addEventListener('click', () => openRequestDetail(Number(button.dataset.viewRequest)));
    });
    document.querySelectorAll('[data-lead-review]').forEach((button) => {
      button.addEventListener('click', () => openLeadReview(Number(button.dataset.leadReview)));
    });
  }

  function openLeadReview(id) {
    const row = state.leadQueue.find((item) => Number(item.id) === Number(id));
    if (!row) return;
    state.currentRecord = row;
    const details = row.details || {};
    document.getElementById('ams-transfer-lead-id').value = String(row.id);
    document.getElementById('ams-transfer-lead-title').textContent = row.ticket_no || 'Transfer request';
    document.getElementById('ams-transfer-lead-subtitle').textContent = `${row.employee_name || 'Staff'} · ${details.requester_department_name || 'Your department'}`;
    document.getElementById('ams-transfer-lead-notes').value = '';
    document.getElementById('ams-transfer-lead-details').innerHTML = [
      reviewMeta('Requested by', row.employee_name),
      reviewMeta('Department', details.requester_department_name),
      reviewMeta('Asset', row.asset_name || row.asset_id),
      reviewMeta('Asset ID', row.asset_id),
      reviewMeta('Current holder', details.from_employee_name),
      reviewMeta('Destination', `${details.to_employee_name || '—'}${details.to_employee_grid_id ? ' · ' + details.to_employee_grid_id : ''}`),
      reviewMeta('Asset type', label(row.asset_nature || details.asset_nature || 'physical')),
      reviewMeta('Submitted', dateTime(row.created_at)),
      reviewMeta('Reason', row.reason, true),
    ].join('');
    openDialog('ams-transfer-lead-dialog');
    state.api.icons();
  }

  async function leadDecision(decision) {
    const id = Number(document.getElementById('ams-transfer-lead-id')?.value || 0);
    const notes = document.getElementById('ams-transfer-lead-notes')?.value.trim() || '';
    if (!id) return;
    if (decision === 'reject' && !notes) {
      state.api.toast('Enter a rejection reason.', true);
      return;
    }
    const button = document.getElementById(decision === 'approve' ? 'ams-transfer-lead-approve' : 'ams-transfer-lead-reject');
    const original = button?.innerHTML || '';
    try {
      if (button) { button.disabled = true; button.textContent = decision === 'approve' ? 'Forwarding…' : 'Rejecting…'; }
      await state.api.post(`transfers/${id}/lead-decision`, { decision, notes });
      state.api.toast(decision === 'approve' ? 'Request forwarded to Admin.' : 'Transfer request rejected.');
      closeDialog('ams-transfer-lead-dialog');
      await load();
    } catch (error) {
      state.api.toast(error.message || 'Unable to review request.', true);
    } finally {
      if (button) { button.disabled = false; button.innerHTML = original; state.api.icons(); }
    }
  }

  function requestTrack(status, details) {
    const value = String(status || '').toLowerCase();
    const leadInitiated = !!(details && (details.lead_initiated || details.request_origin === 'team_lead_request'));
    const adminDone = value === 'completed';
    const failed = ['rejected', 'cancelled'].includes(value);
    if (leadInitiated || value !== 'pending_lead') {
      const withAdmin = ['submitted', 'approved', 'acknowledged', 'in_progress', 'pending', 'completed'].includes(value) || leadInitiated;
      return `<div class="ams-transfer-track-step ${withAdmin || failed ? 'is-complete' : 'is-current'}"><span>${withAdmin || failed ? '<i data-icon="check"></i>' : '1'}</span><div><strong>Team Lead request</strong><small>${failed && value === 'cancelled' ? 'Cancelled' : 'Sent to Admin'}</small></div></div>
      <i></i>
      <div class="ams-transfer-track-step ${adminDone ? 'is-complete' : (failed ? 'is-stopped' : 'is-current')}"><span>${adminDone ? '<i data-icon="check"></i>' : '2'}</span><div><strong>Admin transfer</strong><small>${adminDone ? 'Custody updated' : (failed ? 'Closed' : 'Awaiting decision')}</small></div></div>`;
    }
    const leadDone = ['submitted', 'approved', 'acknowledged', 'in_progress', 'pending', 'completed'].includes(value);
    return `<div class="ams-transfer-track-step ${leadDone ? 'is-complete' : (failed ? 'is-stopped' : 'is-current')}"><span>${leadDone ? '<i data-icon="check"></i>' : '1'}</span><div><strong>Team Lead review</strong><small>${leadDone ? 'Approved' : (failed ? 'Closed' : 'Awaiting decision')}</small></div></div>
      <i></i>
      <div class="ams-transfer-track-step ${adminDone ? 'is-complete' : (leadDone && !failed ? 'is-current' : (failed ? 'is-stopped' : ''))}"><span>${adminDone ? '<i data-icon="check"></i>' : '2'}</span><div><strong>Admin transfer</strong><small>${adminDone ? 'Custody updated' : (leadDone && !failed ? 'Awaiting decision' : 'Not started')}</small></div></div>`;
  }

  function openRequestDetail(id) {
    const row = state.mine.find((item) => Number(item.id) === Number(id));
    if (!row) return;
    state.currentRecord = row;
    const details = row.details || {};
    document.getElementById('ams-transfer-detail-title').textContent = row.ticket_no || 'Transfer request';
    document.getElementById('ams-transfer-detail-subtitle').textContent = `${row.asset_name || row.asset_id || 'Asset'} · ${statusCopy(row.status)}`;
    document.getElementById('ams-transfer-status-track').innerHTML = requestTrack(row.status, details);
    document.getElementById('ams-transfer-detail-grid').innerHTML = [
      reviewMeta('Asset', row.asset_name || row.asset_id),
      reviewMeta('AMS asset ID', row.asset_id),
      reviewMeta('Asset type', label(row.asset_nature || details.asset_nature || 'physical')),
      reviewMeta('Current holder', details.from_employee_name || row.employee_name),
      reviewMeta('Destination', `${details.to_employee_name || '—'}${details.to_employee_grid_id ? ' · ' + details.to_employee_grid_id : ''}`),
      reviewMeta('Your role', involvementLabel(row) || 'Related transfer'),
      reviewMeta('Status', statusCopy(row.status)),
      details.lead_requested_by_name
        ? reviewMeta('Requested by Team Lead', details.lead_requested_by_name)
        : (details.lead_reviewed_by_name
          ? reviewMeta(details.lead_initiated || details.request_origin === 'team_lead_request' ? 'Requested by' : 'Team Lead', details.lead_reviewed_by_name)
          : reviewMeta('Requested by', row.employee_name)),
      details.lead_reviewed_at ? reviewMeta('Submitted', dateTime(details.lead_reviewed_at)) : '',
      reviewMeta('Reason', row.reason, true),
      row.resolution ? reviewMeta('Decision / resolution', row.resolution, true) : '',
    ].join('');
    const cancel = document.getElementById('ams-transfer-cancel-request');
    if (cancel) {
      const open = ['pending_lead', 'submitted'].includes(String(row.status || '').toLowerCase());
      cancel.hidden = !open || row.can_cancel === false || Number(row.employee_user_id) !== Number((window.AMS || {}).userId || 0);
    }
    openDialog('ams-transfer-detail-dialog');
    state.api.icons();
  }

  async function cancelRequest() {
    if (!state.currentRecord) return;
    try {
      await state.api.post(`ops/${state.currentRecord.id}/status`, { status: 'cancelled', resolution: 'Cancelled by requester.' });
      state.api.toast('Transfer request cancelled.');
      closeDialog('ams-transfer-detail-dialog');
      await load();
    } catch (error) {
      state.api.toast(error.message || 'Unable to cancel request.', true);
    }
  }

  async function searchEmployees(query, target) {
    const resultsId = target === 'request' ? 'ams-transfer-request-employee-results' : 'ams-transfer-employee-results';
    const box = document.getElementById(resultsId);
    if (!box) return;
    if (!query || query.length < 2) {
      box.hidden = true;
      return;
    }
    try {
      const data = await state.api.get(`ops/employees?search=${encodeURIComponent(query)}`);
      let rows = data.employees || [];
      const currentHolderId = Number(state.selectedAssignment?.employee_user_id || state.selectedAsset?.holder_user_id || 0);
      rows = rows.filter((row) => Number(row.id || 0) !== currentHolderId);
      if (!rows.length) {
        box.innerHTML = '<div class="ams-transfer-employee-empty"><strong>No eligible employees found</strong><small>Try a different name, email or employee ID.</small></div>';
        box.hidden = false;
        return;
      }
      box.innerHTML = rows.slice(0, 10).map((employee) => `<button type="button" class="ams-transfer-employee-option" data-employee-id="${esc(employee.id)}">
        <span class="ams-transfer-avatar">${esc(initials(employee.name))}</span>
        <span><strong>${esc(employee.name || 'Employee')}</strong><small>${esc(employee.grid_id || employee.employee_code || '')}${employee.email ? ' · ' + esc(employee.email) : ''}</small></span>
        <span data-icon="chevron-right"></span>
      </button>`).join('');
      box.hidden = false;
      box.querySelectorAll('[data-employee-id]').forEach((button) => {
        button.addEventListener('click', () => {
          const employee = rows.find((row) => String(row.id) === button.dataset.employeeId);
          if (employee) selectEmployee(employee, target);
        });
      });
      state.api.icons();
    } catch (error) {
      box.hidden = true;
    }
  }

  function selectEmployee(employee, target) {
    state.selectedEmployee = employee;
    const request = target === 'request';
    const prefix = request ? 'ams-transfer-request-' : 'ams-transfer-';
    document.getElementById(`${prefix}to-user-id`).value = String(employee.id || '');
    const search = document.getElementById(`${prefix}employee-search`);
    if (search) {
      search.value = '';
      const picker = search.closest('.ams-transfer-employee-picker');
      if (picker) picker.hidden = true;
    }
    const pickerWrap = document.getElementById(request ? null : 'ams-transfer-employee-picker-wrap');
    if (pickerWrap) pickerWrap.hidden = true;
    const results = document.getElementById(`${prefix}employee-results`);
    if (results) results.hidden = true;
    const card = document.getElementById(`${prefix}selected-employee`);
    if (card) card.hidden = false;
    document.getElementById(`${prefix}selected-avatar`).textContent = initials(employee.name);
    document.getElementById(`${prefix}selected-name`).textContent = employee.name || 'Employee';
    document.getElementById(`${prefix}selected-meta`).textContent = [employee.grid_id || employee.employee_code, employee.email].filter(Boolean).join(' · ');
    const changeBtn = document.getElementById(request ? 'ams-transfer-request-change-employee' : 'ams-transfer-change-employee');
    if (changeBtn) changeBtn.hidden = false;
    const next = document.getElementById(request ? 'ams-transfer-request-reason-section' : 'ams-transfer-justification-section');
    if (next) next.hidden = false;
  }

  function clearEmployee(target) {
    state.selectedEmployee = null;
    const request = target === 'request';
    const prefix = request ? 'ams-transfer-request-' : 'ams-transfer-';
    const toUser = document.getElementById(`${prefix}to-user-id`);
    if (toUser) toUser.value = '';
    const search = document.getElementById(`${prefix}employee-search`);
    if (search) {
      search.value = '';
      const picker = search.closest('.ams-transfer-employee-picker');
      if (picker) picker.hidden = false;
    }
    const pickerWrap = document.getElementById(request ? null : 'ams-transfer-employee-picker-wrap');
    if (pickerWrap) pickerWrap.hidden = false;
    const card = document.getElementById(`${prefix}selected-employee`);
    if (card) card.hidden = true;
    const results = document.getElementById(`${prefix}employee-results`);
    if (results) results.hidden = true;
    const changeBtn = document.getElementById(request ? 'ams-transfer-request-change-employee' : 'ams-transfer-change-employee');
    if (changeBtn) changeBtn.hidden = false;
    if (search && !search.closest('[hidden]')) {
      try { search.focus(); } catch (e) {}
    }
  }

  async function loadAdminAssets() {
    const query = document.getElementById('ams-transfer-asset-search')?.value.trim() || '';
    const nature = document.getElementById('ams-transfer-asset-nature')?.value || '';
    const params = new URLSearchParams();
    if (query) params.set('search', query);
    if (nature) params.set('nature', nature);
    const data = await state.api.get(`transfers/context${params.toString() ? '?' + params.toString() : ''}`);
    state.adminAssets = data.assets || [];
    renderAdminAssets();
  }

  function renderAdminAssets() {
    const box = document.getElementById('ams-transfer-asset-options');
    if (!box) return;
    if (!state.adminAssets.length) {
      box.innerHTML = '<div class="ams-transfer-inline-empty"><strong>No assigned assets found</strong><small>Only active employee assignments can be transferred.</small></div>';
      return;
    }
    box.innerHTML = state.adminAssets.map((asset) => {
      const selected = state.selectedAsset && state.selectedAsset.asset_id === asset.asset_id;
      return `<button type="button" class="ams-transfer-asset-option ${selected ? 'is-selected' : ''}" data-select-admin-asset="${esc(asset.asset_id)}">
        <span class="ams-transfer-row-icon ${asset.nature === 'digital' ? 'is-digital' : ''}"><span data-icon="${assetIcon(asset.nature)}"></span></span>
        <span class="ams-transfer-asset-option-copy"><strong>${esc(asset.asset_name || asset.asset_id)}</strong><small>${esc(asset.asset_id)} · ${esc(asset.category || 'Uncategorised')}</small></span>
        <span class="ams-transfer-asset-option-meta"><em>${esc(asset.assigned_to || (asset.nature === 'digital' ? `${asset.assigned_seats || 0} assigned seat(s)` : 'Assigned'))}</em><small>${esc(assetIdentity(asset))}</small></span>
        <span class="ams-transfer-select-mark"><span data-icon="${selected ? 'check' : 'chevron-right'}"></span></span>
      </button>`;
    }).join('');
    box.querySelectorAll('[data-select-admin-asset]').forEach((button) => {
      button.addEventListener('click', () => selectAdminAsset(button.dataset.selectAdminAsset));
    });
    state.api.icons();
  }

  function lockedAssigneeFromRequest() {
    const row = state.selectedRequest;
    if (!row) return null;
    const intended = row.intended_assignee || {};
    const id = Number(intended.user_id || row.requested_by_user_id || 0);
    if (id <= 0 && !(intended.name || row.requester_name)) return null;
    return {
      id,
      name: intended.name || row.requester_name || 'Assignee',
      grid_id: intended.grid_id || intended.employee_code || '',
      email: intended.email || row.requester_email || '',
    };
  }

  function paintSelectedEmployee(employee, locked) {
    if (!employee) return;
    state.selectedEmployee = employee;
    document.getElementById('ams-transfer-to-user-id').value = String(employee.id || '');
    const card = document.getElementById('ams-transfer-selected-employee');
    if (card) card.hidden = false;
    const avatar = document.getElementById('ams-transfer-selected-avatar');
    const name = document.getElementById('ams-transfer-selected-name');
    const meta = document.getElementById('ams-transfer-selected-meta');
    if (avatar) avatar.textContent = initials(employee.name);
    if (name) name.textContent = employee.name || 'Employee';
    if (meta) meta.textContent = [employee.grid_id || employee.employee_code, employee.email].filter(Boolean).join(' · ');
    const pickerWrap = document.getElementById('ams-transfer-employee-picker-wrap');
    const changeBtn = document.getElementById('ams-transfer-change-employee');
    if (pickerWrap) pickerWrap.hidden = !!locked;
    if (changeBtn) changeBtn.hidden = !!locked;
    const results = document.getElementById('ams-transfer-employee-results');
    if (results) results.hidden = true;
  }

  function syncDestinationSection() {
    const dest = document.getElementById('ams-transfer-destination-section');
    const justification = document.getElementById('ams-transfer-justification-section');
    const hasHolder = !!state.selectedAssignment;
    if (!dest) return;

    if (!hasHolder || state.transferMode === 'for_transfer_request') {
      dest.hidden = true;
      if (justification) justification.hidden = state.transferMode !== 'for_transfer_request' || !state.selectedTicket;
      return;
    }

    dest.hidden = false;
    if (state.transferMode === 'against_request') {
      const locked = lockedAssigneeFromRequest() || state.selectedEmployee;
      if (!locked || !Number(locked.id || 0)) {
        dest.hidden = false;
        document.getElementById('ams-transfer-selected-employee').hidden = true;
        document.getElementById('ams-transfer-employee-picker-wrap').hidden = true;
        if (justification) justification.hidden = true;
        state.api?.toast('This asset request has no destination assignee. Choose Direct transfer instead.', true);
        return;
      }
      paintSelectedEmployee(locked, true);
      if (justification) justification.hidden = false;
      return;
    }

    // Direct transfer: admin picks any destination employee.
    const pickerWrap = document.getElementById('ams-transfer-employee-picker-wrap');
    const changeBtn = document.getElementById('ams-transfer-change-employee');
    if (pickerWrap) pickerWrap.hidden = !!state.selectedEmployee;
    if (changeBtn) changeBtn.hidden = !state.selectedEmployee;
    document.getElementById('ams-transfer-selected-employee').hidden = !state.selectedEmployee;
    if (justification) justification.hidden = !state.selectedEmployee;
  }

  function renumberAdminTransferSteps() {
    const mode = state.transferMode || 'direct';
    const against = mode === 'against_request';
    const ticketMode = mode === 'for_transfer_request';
    let n = 2;
    const setStep = (id, value) => {
      const el = document.getElementById(id);
      if (el) el.textContent = String(value);
    };
    if (against) {
      setStep('ams-transfer-request-step', n++);
      setStep('ams-transfer-asset-step', n++);
      setStep('ams-transfer-holder-step', n++);
      setStep('ams-transfer-destination-step', n++);
      setStep('ams-transfer-justification-step', n);
    } else if (ticketMode) {
      setStep('ams-transfer-ticket-step', 2);
      setStep('ams-transfer-justification-step', 3);
    } else {
      setStep('ams-transfer-asset-step', 2);
      setStep('ams-transfer-holder-step', 3);
      setStep('ams-transfer-destination-step', 4);
      setStep('ams-transfer-justification-step', 5);
    }
  }

  async function selectAdminAsset(assetId) {
    const fallback = state.adminAssets.find((row) => row.asset_id === assetId) || null;
    const keepLocked = state.transferMode === 'against_request';
    const lockedEmployee = keepLocked ? (state.selectedEmployee || lockedAssigneeFromRequest()) : null;
    try {
      const data = await state.api.get(`transfers/context?asset_id=${encodeURIComponent(assetId)}`);
      state.selectedAsset = Object.assign({}, fallback || {}, data.asset || {});
      state.selectedAssignment = null;
      state.selectedEmployee = lockedEmployee;
      renderAdminAssets();
      const assignments = data.assignments || [];
      const select = document.getElementById('ams-transfer-from-assignment');
      select.innerHTML = '<option value="">Select current holder…</option>' + assignments.map((assignment) => `<option value="${esc(assignment.assignment_id)}" data-user-id="${esc(assignment.employee_user_id)}">${esc(assignment.employee_name || 'Employee')} · ${esc(assignment.employee_grid_id || assignment.employee_email || ('Assignment #' + assignment.assignment_id))}</option>`).join('');
      select.dataset.assignments = JSON.stringify(assignments);
      if (assignments.length === 1) {
        select.value = String(assignments[0].assignment_id);
        state.selectedAssignment = assignments[0];
      }
      document.getElementById('ams-transfer-holder-section').hidden = false;
      syncDestinationSection();
      renumberAdminTransferSteps();
      state.api.icons();
    } catch (error) {
      state.api.toast(error.message || 'Unable to load asset assignment.', true);
    }
  }

  function assignmentChanged() {
    const select = document.getElementById('ams-transfer-from-assignment');
    const id = Number(select?.value || 0);
    let assignments = [];
    try { assignments = JSON.parse(select.dataset.assignments || '[]'); } catch (error) {}
    state.selectedAssignment = assignments.find((row) => Number(row.assignment_id) === id) || null;
    if (state.transferMode === 'direct') {
      // Changing holder resets a previously picked destination so admin can re-choose.
      if (state.selectedEmployee
        && Number(state.selectedEmployee.id || 0) === Number(state.selectedAssignment?.employee_user_id || 0)
      ) {
        clearEmployee('direct');
      } else if (!state.selectedEmployee) {
        document.getElementById('ams-transfer-justification-section').hidden = true;
      }
    }
    syncDestinationSection();
    renumberAdminTransferSteps();
    state.api?.icons();
  }

  function resetDirect() {
    state.selectedAsset = null;
    state.selectedAssignment = null;
    state.selectedEmployee = null;
    state.selectedRequest = null;
    state.selectedTicket = null;
    state.transferMode = 'direct';
    document.getElementById('ams-transfer-direct-form')?.reset();
    document.querySelectorAll('input[name="ams-transfer-mode"]').forEach((input) => {
      input.checked = input.value === 'direct';
      input.closest('.ams-transfer-mode-card')?.classList.toggle('is-active', input.value === 'direct');
    });
    document.getElementById('ams-transfer-holder-section').hidden = true;
    document.getElementById('ams-transfer-destination-section').hidden = true;
    document.getElementById('ams-transfer-justification-section').hidden = true;
    document.getElementById('ams-transfer-selected-employee').hidden = true;
    document.getElementById('ams-transfer-linked-request').hidden = true;
    const pickerWrap = document.getElementById('ams-transfer-employee-picker-wrap');
    if (pickerWrap) pickerWrap.hidden = false;
    const changeBtn = document.getElementById('ams-transfer-change-employee');
    if (changeBtn) changeBtn.hidden = false;
    applyTransferModeUi();
  }

  function applyTransferModeUi() {
    const mode = state.transferMode || 'direct';
    const hints = {
      against_request: ['Against asset request', 'After transfer, the linked asset request is marked fulfilled automatically.'],
      direct: ['Direct transfer', 'Moves custody with justification. Does not close an asset request.'],
      for_transfer_request: ['For transfer request', 'Executes a Team Lead-approved staff transfer ticket from the Admin queue.'],
    };
    const hint = hints[mode] || hints.direct;
    const hintBox = document.getElementById('ams-transfer-mode-hint');
    if (hintBox) {
      hintBox.innerHTML = `<span data-icon="shield-check"></span><div><strong>${esc(hint[0])}</strong><p>${esc(hint[1])}</p></div>`;
    }

    const against = mode === 'against_request';
    const ticketMode = mode === 'for_transfer_request';
    const requestPick = document.getElementById('ams-transfer-request-pick-section');
    const ticketPick = document.getElementById('ams-transfer-ticket-pick-section');
    const assetSection = document.getElementById('ams-transfer-asset-section');
    if (requestPick) requestPick.hidden = !against || !!state.selectedRequest;
    if (ticketPick) ticketPick.hidden = !ticketMode;
    if (assetSection) assetSection.hidden = ticketMode || (against && !state.selectedRequest);

    const destHelp = document.getElementById('ams-transfer-destination-help');
    if (against) {
      if (destHelp) destHelp.textContent = 'Locked to the asset request assignee.';
    } else {
      if (destHelp) destHelp.textContent = 'Select an active employee in this company.';
    }

    if (ticketMode) {
      document.getElementById('ams-transfer-holder-section').hidden = true;
      document.getElementById('ams-transfer-destination-section').hidden = true;
      document.getElementById('ams-transfer-justification-section').hidden = !state.selectedTicket;
      renderPendingTickets();
    } else {
      syncDestinationSection();
    }

    renumberAdminTransferSteps();
    state.api?.icons();
  }

  async function loadOpenRequests() {
    const box = document.getElementById('ams-transfer-open-request-options');
    if (box) box.innerHTML = '<div class="ams-transfer-inline-empty">Loading open asset requests…</div>';
    const data = await state.api.get('transfers/open-requests');
    state.openRequests = data.rows || [];
    renderOpenRequests();
  }

  function renderOpenRequests() {
    const box = document.getElementById('ams-transfer-open-request-options');
    if (!box) return;
    if (!state.openRequests.length) {
      box.innerHTML = '<div class="ams-transfer-inline-empty"><strong>No open asset requests</strong><small>Approved requests that still need fulfillment will appear here.</small></div>';
      return;
    }
    box.innerHTML = state.openRequests.map((row) => {
      const intended = row.intended_assignee || {};
      const selected = state.selectedRequest && Number(state.selectedRequest.id) === Number(row.id);
      return `<button type="button" class="ams-transfer-asset-option ${selected ? 'is-selected' : ''}" data-select-open-request="${esc(row.id)}">
        <span class="ams-transfer-row-icon ${row.asset_type === 'digital' ? 'is-digital' : ''}"><span data-icon="${assetIcon(row.asset_type)}"></span></span>
        <span class="ams-transfer-asset-option-copy"><strong>${esc(row.request_no || ('#' + row.id))}</strong><small>${esc(row.asset_name || 'Asset request')} · ${esc(label(row.asset_type))}</small></span>
        <span class="ams-transfer-asset-option-meta"><em>${esc(intended.name || row.requester_name || 'Assignee')}</em><small>${esc(label(row.fulfillment_status || 'open'))}</small></span>
        <span class="ams-transfer-select-mark"><span data-icon="${selected ? 'check' : 'chevron-right'}"></span></span>
      </button>`;
    }).join('');
    box.querySelectorAll('[data-select-open-request]').forEach((button) => {
      button.addEventListener('click', () => selectOpenRequest(Number(button.dataset.selectOpenRequest)));
    });
    state.api.icons();
  }

  function selectOpenRequest(id) {
    const row = state.openRequests.find((item) => Number(item.id) === Number(id));
    if (!row) return;
    state.selectedRequest = row;
    state.selectedEmployee = lockedAssigneeFromRequest();
    document.getElementById('ams-transfer-request-pick-section').hidden = true;
    const linked = document.getElementById('ams-transfer-linked-request');
    linked.hidden = false;
    document.getElementById('ams-transfer-linked-avatar').textContent = initials(row.request_no || 'R');
    document.getElementById('ams-transfer-linked-title').textContent = row.request_no || `Request #${row.id}`;
    const intended = row.intended_assignee || {};
    document.getElementById('ams-transfer-linked-meta').textContent = [
      row.asset_name || 'Asset request',
      intended.name || row.requester_name,
      label(row.asset_type),
    ].filter(Boolean).join(' · ');

    if (row.asset_type === 'physical' || row.asset_type === 'digital') {
      const nature = document.getElementById('ams-transfer-asset-nature');
      if (nature) nature.value = row.asset_type;
    }
    document.getElementById('ams-transfer-asset-section').hidden = false;
    document.getElementById('ams-transfer-holder-section').hidden = true;
    document.getElementById('ams-transfer-destination-section').hidden = true;
    document.getElementById('ams-transfer-justification-section').hidden = true;
    applyTransferModeUi();
    loadAdminAssets().catch(() => {});
    state.api.icons();
  }

  function clearLinkedRequest() {
    state.selectedRequest = null;
    state.selectedEmployee = null;
    document.getElementById('ams-transfer-linked-request').hidden = true;
    document.getElementById('ams-transfer-request-pick-section').hidden = false;
    document.getElementById('ams-transfer-holder-section').hidden = true;
    document.getElementById('ams-transfer-destination-section').hidden = true;
    document.getElementById('ams-transfer-justification-section').hidden = true;
    clearEmployee('direct');
    renderOpenRequests();
    applyTransferModeUi();
  }

  function renderPendingTickets() {
    const box = document.getElementById('ams-transfer-ticket-options');
    if (!box) return;
    const rows = state.review || [];
    if (!rows.length) {
      box.innerHTML = '<div class="ams-transfer-inline-empty"><strong>No pending transfer requests</strong><small>Team Lead-approved requests appear here for Admin execution.</small></div>';
      return;
    }
    box.innerHTML = rows.map((row) => {
      const details = row.details || {};
      const selected = state.selectedTicket && Number(state.selectedTicket.id) === Number(row.id);
      return `<button type="button" class="ams-transfer-asset-option ${selected ? 'is-selected' : ''}" data-select-transfer-ticket="${esc(row.id)}">
        <span class="ams-transfer-row-icon"><span data-icon="clipboard-check"></span></span>
        <span class="ams-transfer-asset-option-copy"><strong>${esc(row.ticket_no || ('#' + row.id))}</strong><small>${esc(row.asset_name || row.asset_id || 'Asset')}</small></span>
        <span class="ams-transfer-asset-option-meta"><em>${esc(details.from_employee_name || row.employee_name || '—')} → ${esc(details.to_employee_name || details.to_employee || '—')}</em><small>${esc(statusCopy(row.status))}</small></span>
        <span class="ams-transfer-select-mark"><span data-icon="${selected ? 'check' : 'chevron-right'}"></span></span>
      </button>`;
    }).join('');
    box.querySelectorAll('[data-select-transfer-ticket]').forEach((button) => {
      button.addEventListener('click', () => {
        state.selectedTicket = rows.find((row) => Number(row.id) === Number(button.dataset.selectTransferTicket)) || null;
        document.getElementById('ams-transfer-justification-section').hidden = !state.selectedTicket;
        const reason = document.getElementById('ams-transfer-direct-reason');
        if (reason && state.selectedTicket && !reason.value) {
          reason.value = `Execute transfer request ${state.selectedTicket.ticket_no || state.selectedTicket.id}`;
        }
        renderPendingTickets();
        state.api.icons();
      });
    });
    state.api.icons();
  }

  async function openDirect() {
    resetDirect();
    openDialog('ams-transfer-direct-dialog');
    try {
      await Promise.all([loadAdminAssets(), loadOpenRequests()]);
      state.api.icons();
    } catch (error) {
      state.api.toast(error.message || 'Unable to load transfer options.', true);
    }
  }

  async function submitDirect(event) {
    event.preventDefault();
    const mode = state.transferMode || 'direct';
    const reason = document.getElementById('ams-transfer-direct-reason')?.value.trim() || '';
    const button = document.getElementById('ams-transfer-direct-submit');
    const original = button?.innerHTML || '';

    try {
      if (button) { button.disabled = true; button.textContent = 'Transferring…'; }

      if (mode === 'for_transfer_request') {
        if (!state.selectedTicket) {
          state.api.toast('Select a pending transfer request to execute.', true);
          return;
        }
        if (reason.length < 10) {
          state.api.toast('Enter a clear justification of at least 10 characters.', true);
          return;
        }
        await state.api.post('transfers', {
          transfer_mode: 'for_transfer_request',
          transfer_ticket_id: Number(state.selectedTicket.id),
          reason,
        });
        state.api.toast('Transfer request executed and custody updated.');
        closeDialog('ams-transfer-direct-dialog');
        await load();
        return;
      }

      if (!state.selectedAsset || !state.selectedAssignment || !state.selectedEmployee) {
        state.api.toast('Select the asset, current assignment, and destination employee.', true);
        return;
      }
      if (mode === 'against_request' && !state.selectedRequest) {
        state.api.toast('Select the asset request this transfer fulfills.', true);
        return;
      }
      if (reason.length < 10) {
        state.api.toast('Enter a clear justification of at least 10 characters.', true);
        return;
      }

      const payload = {
        transfer_mode: mode,
        asset_id: state.selectedAsset.asset_id,
        asset_name: state.selectedAsset.asset_name,
        asset_nature: state.selectedAsset.asset_nature || state.selectedAsset.nature,
        from_assignment_id: Number(state.selectedAssignment.assignment_id),
        from_employee_user_id: Number(state.selectedAssignment.employee_user_id || 0),
        to_employee_user_id: Number(state.selectedEmployee.id),
        reason,
      };
      if (mode === 'against_request') {
        payload.asset_request_id = Number(state.selectedRequest.id);
      }

      const result = await state.api.post('transfers', payload);
      const closed = !!(result && (result.asset_request_fulfilled || result.ticket?.details?.executed_transfer?.asset_request_fulfilled));
      state.api.toast(
        closed
          ? `Asset transferred to ${state.selectedEmployee.name || 'the requester'} and the asset request was closed.`
          : `Asset transferred to ${state.selectedEmployee.name || 'the selected employee'}.`
      );
      closeDialog('ams-transfer-direct-dialog');
      await load();
    } catch (error) {
      state.api.toast(error.message || 'Unable to transfer asset.', true);
    } finally {
      if (button) { button.disabled = false; button.innerHTML = original; state.api.icons(); }
    }
  }

  async function loadMyAssets() {
    const data = await state.api.get('transfers/my-assets');
    state.myAssets = data.rows || [];
    renderRequestAssets();
  }

  function isOwnCustody(asset) {
    return asset.in_my_custody === true || asset.in_my_custody === 1 || String(asset.in_my_custody) === '1';
  }

  function assetOptionButton(asset) {
    const selected = state.selectedAsset && Number(state.selectedAsset.assignment_id) === Number(asset.assignment_id);
    const holder = isOwnCustody(asset) ? 'You' : (asset.holder_name || 'Team member');
    return `<button type="button" class="ams-transfer-asset-option ${selected ? 'is-selected' : ''}" data-select-request-asset="${esc(asset.assignment_id)}">
      <span class="ams-transfer-row-icon ${asset.asset_nature === 'digital' ? 'is-digital' : ''}"><span data-icon="${assetIcon(asset.asset_nature)}"></span></span>
      <span class="ams-transfer-asset-option-copy"><strong>${esc(asset.asset_name || asset.asset_id)}</strong><small>${esc(asset.asset_id)} · ${esc(asset.category_name || 'Uncategorised')}</small><small>Held by ${esc(holder)}</small></span>
      <span class="ams-transfer-asset-option-meta"><em>${esc(label(asset.asset_nature))}</em><small>Assigned ${esc(dateTime(asset.assigned_at))}</small></span>
      <span class="ams-transfer-select-mark"><span data-icon="${selected ? 'check' : 'chevron-right'}"></span></span>
    </button>`;
  }

  function renderAssetGroup(title, hint, rows) {
    const body = rows.length
      ? rows.map(assetOptionButton).join('')
      : `<div class="ams-transfer-asset-group-empty">No assets in this group.</div>`;
    return `<section class="ams-transfer-asset-group">
      <header class="ams-transfer-asset-group-head">
        <div><strong>${esc(title)}</strong><small>${esc(hint)}</small></div>
        <em>${rows.length}</em>
      </header>
      ${body}
    </section>`;
  }

  function renderRequestAssets() {
    const box = document.getElementById('ams-transfer-request-assets');
    if (!box) return;
    const rows = state.myAssets.filter((row) => !state.requestNature || String(row.asset_nature || '').toLowerCase() === state.requestNature);
    if (!rows.length) {
      box.innerHTML = `<div class="ams-transfer-inline-empty"><strong>No ${esc(state.requestNature || '')} team assets found</strong><small>Assets assigned to you or your department team members appear here.</small></div>`;
      return;
    }
    const mine = rows.filter(isOwnCustody);
    const team = rows.filter((row) => !isOwnCustody(row));
    box.innerHTML = `<div class="ams-transfer-asset-groups">${renderAssetGroup('Your assets', 'Assigned to you', mine)}${renderAssetGroup('Team assets', 'Held by your team members', team)}</div>`;
    box.querySelectorAll('[data-select-request-asset]').forEach((button) => {
      button.addEventListener('click', () => {
        state.selectedAsset = state.myAssets.find((row) => Number(row.assignment_id) === Number(button.dataset.selectRequestAsset)) || null;
        state.selectedAssignment = state.selectedAsset;
        state.selectedEmployee = null;
        renderRequestAssets();
        document.getElementById('ams-transfer-request-destination').hidden = !state.selectedAsset;
        document.getElementById('ams-transfer-request-reason-section').hidden = true;
        clearEmployee('request');
        state.api.icons();
      });
    });
    state.api.icons();
  }

  async function openRequest() {
    if (!state.isLead) {
      state.api.toast('Only a Team Lead can request asset transfers.', true);
      return;
    }
    state.selectedAsset = null;
    state.selectedAssignment = null;
    state.selectedEmployee = null;
    state.requestNature = '';
    document.getElementById('ams-transfer-request-form')?.reset();
    document.getElementById('ams-transfer-request-destination').hidden = true;
    document.getElementById('ams-transfer-request-reason-section').hidden = true;
    document.querySelectorAll('[data-request-nature]').forEach((button) => button.classList.toggle('is-active', button.dataset.requestNature === ''));
    clearEmployee('request');
    openDialog('ams-transfer-request-dialog');
    try {
      await loadMyAssets();
    } catch (error) {
      state.api.toast(error.message || 'Unable to load team assigned assets.', true);
    }
  }

  async function submitRequest(event) {
    event.preventDefault();
    const reason = document.getElementById('ams-transfer-request-reason')?.value.trim() || '';
    if (!state.selectedAsset || !state.selectedEmployee || !reason) {
      state.api.toast('Select an asset, destination employee, and enter a reason.', true);
      return;
    }
    const button = document.getElementById('ams-transfer-request-submit');
    const original = button?.innerHTML || '';
    try {
      if (button) { button.disabled = true; button.textContent = 'Sending…'; }
      await state.api.post('transfers/request', {
        asset_id: state.selectedAsset.asset_id,
        asset_name: state.selectedAsset.asset_name,
        asset_nature: state.selectedAsset.asset_nature,
        from_assignment_id: Number(state.selectedAsset.assignment_id),
        to_employee_user_id: Number(state.selectedEmployee.id),
        reason,
      });
      state.api.toast('Transfer request sent to Admin.');
      closeDialog('ams-transfer-request-dialog');
      await load();
    } catch (error) {
      state.api.toast(error.message || 'Unable to create transfer request.', true);
    } finally {
      if (button) { button.disabled = false; button.innerHTML = original; state.api.icons(); }
    }
  }

  function switchAdminTab(tab) {
    state.activeTab = tab;
    document.querySelectorAll('[data-transfer-tab]').forEach((button) => {
      const active = button.dataset.transferTab === tab;
      button.classList.toggle('is-active', active);
      button.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    document.querySelectorAll('[data-transfer-panel]').forEach((panel) => {
      panel.hidden = panel.dataset.transferPanel !== tab;
    });
    renderAdmin();
  }

  function clearFilters() {
    const search = document.getElementById('ams-transfer-search');
    const nature = document.getElementById('ams-transfer-nature-filter');
    const status = document.getElementById('ams-transfer-status-filter');
    if (search) search.value = '';
    if (nature) nature.value = '';
    if (status) status.value = '';
    state.mode === 'admin' ? renderAdmin() : renderStaff();
  }

  function bindCommon() {
    document.querySelectorAll('[data-transfer-close]').forEach((button) => {
      button.addEventListener('click', () => closeDialog(`ams-transfer-${button.dataset.transferClose}-dialog`));
    });
    document.getElementById('ams-transfer-refresh')?.addEventListener('click', () => load().catch((error) => state.api.toast(error.message, true)));
    document.getElementById('ams-transfer-clear-filters')?.addEventListener('click', clearFilters);
    document.getElementById('ams-transfer-search')?.addEventListener('input', () => {
      clearTimeout(state.searchTimer);
      state.searchTimer = setTimeout(() => state.mode === 'admin' ? renderAdmin() : renderStaff(), 180);
    });
    document.getElementById('ams-transfer-nature-filter')?.addEventListener('change', () => state.mode === 'admin' ? renderAdmin() : renderStaff());
    document.getElementById('ams-transfer-status-filter')?.addEventListener('change', () => state.mode === 'admin' ? renderAdmin() : renderStaff());
  }

  function bindAdmin() {
    document.querySelectorAll('[data-transfer-tab]').forEach((button) => button.addEventListener('click', () => switchAdminTab(button.dataset.transferTab)));
    document.getElementById('ams-transfer-open-direct')?.addEventListener('click', openDirect);
    document.getElementById('ams-transfer-direct-form')?.addEventListener('submit', submitDirect);
    document.getElementById('ams-transfer-from-assignment')?.addEventListener('change', assignmentChanged);
    document.getElementById('ams-transfer-clear-request')?.addEventListener('click', clearLinkedRequest);
    document.querySelectorAll('input[name="ams-transfer-mode"]').forEach((input) => {
      input.addEventListener('change', () => {
        state.transferMode = input.value;
        document.querySelectorAll('.ams-transfer-mode-card').forEach((card) => {
          card.classList.toggle('is-active', card.querySelector('input')?.value === state.transferMode);
        });
        state.selectedAsset = null;
        state.selectedAssignment = null;
        state.selectedTicket = null;
        if (state.transferMode !== 'against_request') {
          state.selectedRequest = null;
          document.getElementById('ams-transfer-linked-request').hidden = true;
          clearEmployee('direct');
        }
        document.getElementById('ams-transfer-holder-section').hidden = true;
        document.getElementById('ams-transfer-destination-section').hidden = true;
        document.getElementById('ams-transfer-justification-section').hidden = true;
        applyTransferModeUi();
        if (state.transferMode === 'against_request') {
          loadOpenRequests().catch((error) => state.api.toast(error.message, true));
        } else if (state.transferMode === 'direct') {
          loadAdminAssets().catch((error) => state.api.toast(error.message, true));
        }
      });
    });
    document.getElementById('ams-transfer-asset-search')?.addEventListener('input', () => {
      clearTimeout(state.assetTimer);
      state.assetTimer = setTimeout(() => loadAdminAssets().catch(() => {}), 250);
    });
    document.getElementById('ams-transfer-asset-nature')?.addEventListener('change', () => loadAdminAssets().catch(() => {}));
    document.getElementById('ams-transfer-employee-search')?.addEventListener('input', (event) => {
      clearTimeout(state.employeeTimer);
      state.employeeTimer = setTimeout(() => searchEmployees(event.target.value.trim(), 'direct'), 230);
    });
    document.getElementById('ams-transfer-change-employee')?.addEventListener('click', () => clearEmployee('direct'));
    document.getElementById('ams-transfer-admin-complete')?.addEventListener('click', () => adminDecision('transfer'));
    document.getElementById('ams-transfer-admin-reject')?.addEventListener('click', () => adminDecision('reject'));
  }

  function bindStaff() {
    document.getElementById('ams-transfer-open-request')?.addEventListener('click', openRequest);
    document.getElementById('ams-transfer-request-form')?.addEventListener('submit', submitRequest);
    document.querySelectorAll('[data-request-nature]').forEach((button) => {
      button.addEventListener('click', () => {
        state.requestNature = button.dataset.requestNature || '';
        document.querySelectorAll('[data-request-nature]').forEach((item) => item.classList.toggle('is-active', item === button));
        state.selectedAsset = null;
        state.selectedAssignment = null;
        document.getElementById('ams-transfer-request-destination').hidden = true;
        document.getElementById('ams-transfer-request-reason-section').hidden = true;
        renderRequestAssets();
      });
    });
    document.getElementById('ams-transfer-request-employee-search')?.addEventListener('input', (event) => {
      clearTimeout(state.employeeTimer);
      state.employeeTimer = setTimeout(() => searchEmployees(event.target.value.trim(), 'request'), 230);
    });
    document.getElementById('ams-transfer-request-change-employee')?.addEventListener('click', () => clearEmployee('request'));
    document.getElementById('ams-transfer-lead-approve')?.addEventListener('click', () => leadDecision('approve'));
    document.getElementById('ams-transfer-lead-reject')?.addEventListener('click', () => leadDecision('reject'));
    document.getElementById('ams-transfer-cancel-request')?.addEventListener('click', cancelRequest);
  }

  async function init(api) {
    state.api = api;
    const pageRoot = root();
    if (!pageRoot) return;
    state.mode = pageRoot.dataset.transferMode === 'staff' ? 'staff' : 'admin';
    state.isLead = pageRoot.dataset.transferLead === '1';
    state.activeTab = 'review';
    bindCommon();
    if (state.mode === 'staff') bindStaff();
    else bindAdmin();
    try {
      await load();
    } catch (error) {
      api.toast(error.message || 'Unable to load asset transfers.', true);
      if (state.mode === 'staff') renderStaff();
      else renderAdmin();
    }
    api.icons();
  }

  window.AMSTransfers = { init };
})();
