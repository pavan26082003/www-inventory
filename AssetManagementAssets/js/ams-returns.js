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
  const statusCopy = (status) => {
    const value = String(status || '').toLowerCase();
    return ({
      submitted: 'Awaiting Admin approval',
      pending: 'Awaiting Admin approval',
      approved: 'Approved — submit asset',
      in_progress: 'Submitted — awaiting Received',
      acknowledged: 'Awaiting Admin',
      completed: 'Returned',
      rejected: 'Rejected',
      cancelled: 'Cancelled',
    }[value] || label(status));
  };
  const statusTone = (status) => {
    const value = String(status || '').toLowerCase();
    if (value === 'completed') return 'success';
    if (['rejected', 'cancelled'].includes(value)) return 'danger';
    if (value === 'approved') return 'warning';
    if (value === 'in_progress') return 'info';
    if (['submitted', 'acknowledged', 'pending'].includes(value)) return 'info';
    return 'warning';
  };

  const state = {
    api: null,
    mode: 'staff',
    isLead: false,
    review: [],
    history: [],
    mine: [],
    myAssets: [],
    recoveryAssets: [],
    selectedAsset: null,
    currentRecord: null,
    activeTab: 'review',
    requestNature: '',
    searchTimer: null,
    recoveryTimer: null,
  };

  function root() {
    return document.getElementById('ams-return-root');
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
    document.querySelectorAll('[data-return-stat]').forEach((node) => {
      node.textContent = String(Number((summary || {})[node.dataset.returnStat] || 0));
    });
  }

  function setCount(name, value) {
    document.querySelectorAll(`[data-return-count="${name}"]`).forEach((node) => {
      node.textContent = String(Number(value || 0));
    });
  }

  function assetIcon(nature) {
    return String(nature || '').toLowerCase() === 'digital' ? 'cloud' : 'laptop';
  }

  function emptyRow(columns, title, copy, icon) {
    return `<tr><td colspan="${columns}" class="ams-transfer-empty"><span data-icon="${esc(icon || 'inbox')}"></span><strong>${esc(title)}</strong><small>${esc(copy)}</small></td></tr>`;
  }

  function assetCell(row) {
    const details = row.details || {};
    const nature = row.asset_nature || details.asset_nature || 'physical';
    return `<div class="ams-transfer-asset-cell">
      <span class="ams-transfer-row-icon ${nature === 'digital' ? 'is-digital' : ''}"><span data-icon="${assetIcon(nature)}"></span></span>
      <div><strong>${esc(row.asset_name || row.asset_id || 'Unnamed asset')}</strong><small>${esc(row.asset_id || 'AMS registered')} · ${esc(label(nature))}</small></div>
    </div>`;
  }

  function isAdminNotice(row) {
    const details = (row && row.details) || {};
    return String(details.initiated_by || '') === 'admin_recovery' || !!details.admin_requested_return;
  }

  function canStaffSubmit(row) {
    if (!row) return false;
    const status = String(row.status || '').toLowerCase();
    if (status !== 'approved') return false;
    const holderId = Number((row.details || {}).from_employee_user_id || row.employee_user_id || 0);
    const userId = Number((window.AMS && window.AMS.userId) || 0);
    // Only the current asset holder may submit after Admin approval.
    return holderId > 0 && holderId === userId;
  }

  function adminStage(row) {
    const status = String(row?.status || '').toLowerCase();
    if (status === 'submitted' || status === 'pending') return 'Awaiting Admin approval';
    if (status === 'approved') return 'Awaiting holder submit';
    if (status === 'in_progress') return 'Ready to mark Received';
    return statusCopy(status);
  }

  function routeLabel(row) {
    if (isAdminNotice(row)) return 'Admin return notice';
    const origin = String(row?.details?.initiated_by || '').toLowerCase();
    if (origin === 'team_lead_return') return 'Team Lead request';
    return 'Staff request';
  }

  function holderName(row) {
    const details = row.details || {};
    return details.from_employee_name || row.employee_name || '—';
  }

  function requesterName(row) {
    const details = row.details || {};
    return details.return_requested_by_name || row.employee_name || '—';
  }

  function filterRows(rows) {
    const query = String(document.getElementById('ams-return-search')?.value || '').trim().toLowerCase();
    const nature = document.getElementById('ams-return-nature-filter')?.value || '';
    const status = document.getElementById('ams-return-status-filter')?.value || '';
    return (rows || []).filter((row) => {
      const details = row.details || {};
      const haystack = [
        row.ticket_no, row.asset_id, row.asset_name, row.employee_name, row.reason,
        details.from_employee_name, details.return_requested_by_name, details.return_condition,
      ].join(' ').toLowerCase();
      if (query && !haystack.includes(query)) return false;
      if (nature && String(row.asset_nature || details.asset_nature || '').toLowerCase() !== nature) return false;
      if (status && String(row.status || '').toLowerCase() !== status) return false;
      return true;
    });
  }

  function reviewMeta(key, value, wide) {
    return `<div class="ams-transfer-review-item${wide ? ' is-wide' : ''}"><span>${esc(key)}</span><strong>${esc(value || '—')}</strong></div>`;
  }

  function renderAdmin() {
    const reviewRows = filterRows(state.review);
    const historyRows = filterRows(state.history);
    const reviewBody = document.getElementById('ams-return-review-rows');
    const historyBody = document.getElementById('ams-return-history-rows');

    if (reviewBody) {
      reviewBody.innerHTML = reviewRows.length ? reviewRows.map((row) => {
        const details = row.details || {};
        const stage = adminStage(row);
        return `<tr>
          <td><div class="ams-transfer-request-cell"><strong>${esc(row.ticket_no || '—')}</strong><small>${esc(routeLabel(row))}</small></div></td>
          <td>${assetCell(row)}</td>
          <td><div class="ams-transfer-destination"><strong>${esc(holderName(row))}</strong></div></td>
          <td><div class="ams-transfer-destination"><strong>${esc(requesterName(row))}</strong><small>${esc(stage)}</small></div></td>
          <td><span class="ams-transfer-stage">${esc(label(details.return_condition || 'good'))}</span></td>
          <td><span class="ams-chip ${statusTone(row.status)}">${esc(statusCopy(row.status))}</span></td>
          <td><span class="ams-transfer-date">${esc(dateTime(row.created_at))}</span></td>
          <td class="ams-transfer-action-col"><button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-admin-review="${esc(row.id)}"><span data-icon="clipboard-check"></span>Review</button></td>
        </tr>`;
      }).join('') : emptyRow(8, 'No returns awaiting review', 'Staff requests and Admin return notices will appear here.', 'package-minus');
    }

    if (historyBody) {
      historyBody.innerHTML = historyRows.length ? historyRows.map((row) => `<tr>
        <td><div class="ams-transfer-request-cell"><strong>${esc(row.ticket_no || '—')}</strong><small>${esc(requesterName(row))}</small></div></td>
        <td>${assetCell(row)}</td>
        <td><div class="ams-transfer-destination"><strong>${esc(holderName(row))}</strong></div></td>
        <td><span class="ams-transfer-route">${esc(routeLabel(row))}</span></td>
        <td><span class="ams-chip ${statusTone(row.status)}">${esc(statusCopy(row.status))}</span></td>
        <td><span class="ams-transfer-date">${esc(dateTime(row.updated_at || row.created_at))}</span></td>
        <td><span class="ams-transfer-resolution">${esc(row.resolution || '—')}</span></td>
      </tr>`).join('') : emptyRow(7, 'No return history', 'Completed, rejected and cancelled records will appear here.', 'history');
    }

    setCount('review', reviewRows.length);
    setCount('history', historyRows.length);
    const visible = state.activeTab === 'review' ? reviewRows.length : historyRows.length;
    const count = document.getElementById('ams-return-result-count');
    if (count) count.textContent = `${visible} record${visible === 1 ? '' : 's'}`;
    bindAdminRowActions();
    state.api.icons();
  }

  function renderStaff() {
    const rows = filterRows(state.mine);
    const notices = (state.mine || []).filter((row) => canStaffSubmit(row));
    const noticeSection = document.getElementById('ams-return-admin-notices');
    const noticeBody = document.getElementById('ams-return-notice-rows');
    if (noticeSection) noticeSection.hidden = notices.length === 0;
    if (noticeBody) {
      noticeBody.innerHTML = notices.length ? notices.map((row) => `<tr>
        <td><div class="ams-transfer-request-cell"><strong>${esc(row.ticket_no || '—')}</strong><small>${esc(routeLabel(row))} · ${esc(requesterName(row))}</small></div></td>
        <td>${assetCell(row)}</td>
        <td><span class="ams-transfer-reason-preview">${esc(row.reason || '—')}</span></td>
        <td><span class="ams-chip ${statusTone(row.status)}">${esc(statusCopy(row.status))}</span></td>
        <td><span class="ams-transfer-date">${esc(dateTime(row.created_at))}</span></td>
        <td class="ams-transfer-action-col">
          <button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-staff-submit="${esc(row.id)}"><span data-icon="package-check"></span>Submit</button>
          <button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-view-request="${esc(row.id)}"><span data-icon="eye"></span>View</button>
        </td>
      </tr>`).join('') : '';
    }
    setCount('notices', notices.length);

    const mineBody = document.getElementById('ams-return-my-rows');
    if (mineBody) {
      mineBody.innerHTML = rows.length ? rows.map((row) => {
        const details = row.details || {};
        const action = canStaffSubmit(row)
          ? `<button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-staff-submit="${esc(row.id)}"><span data-icon="package-check"></span>Submit</button>`
          : `<button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-view-request="${esc(row.id)}"><span data-icon="eye"></span>View</button>`;
        return `<tr>
          <td><div class="ams-transfer-request-cell"><strong>${esc(row.ticket_no || '—')}</strong><small>${esc(routeLabel(row))} · ${esc(dateTime(row.created_at))}</small></div></td>
          <td>${assetCell(row)}</td>
          <td><div class="ams-transfer-destination"><strong>${esc(holderName(row))}</strong></div></td>
          <td><span class="ams-transfer-stage">${esc(label(details.return_condition || 'good'))}</span></td>
          <td><span class="ams-chip ${statusTone(row.status)}">${esc(statusCopy(row.status))}</span></td>
          <td><span class="ams-transfer-date">${esc(dateTime(row.updated_at || row.created_at))}</span></td>
          <td class="ams-transfer-action-col">${action}</td>
        </tr>`;
      }).join('') : emptyRow(7, 'No return activity', 'Request a return, or wait for an Admin notice to appear here.', 'package-minus');
    }
    const count = document.getElementById('ams-return-result-count');
    if (count) count.textContent = `${rows.length} request${rows.length === 1 ? '' : 's'}`;
    bindStaffRowActions();
    state.api.icons();
  }

  async function load() {
    if (state.mode === 'staff') {
      const data = await state.api.get('returns/self-service');
      state.mine = data.my_requests || [];
      state.isLead = !!data.is_team_lead;
      setStats(data.summary || {});
      renderStaff();
      return;
    }
    const data = await state.api.get('returns');
    state.review = data.review_queue || [];
    state.history = data.history || [];
    setStats(data.summary || {});
    renderAdmin();
  }

  function bindAdminRowActions() {
    document.querySelectorAll('[data-admin-review]').forEach((button) => {
      button.addEventListener('click', () => openAdminReview(Number(button.dataset.adminReview)));
    });
  }

  function bindStaffRowActions() {
    document.querySelectorAll('[data-view-request]').forEach((button) => {
      button.addEventListener('click', () => openRequestDetail(Number(button.dataset.viewRequest)));
    });
    document.querySelectorAll('[data-staff-submit]').forEach((button) => {
      button.addEventListener('click', () => staffSubmit(Number(button.dataset.staffSubmit)));
    });
  }

  function openAdminReview(id) {
    const row = state.review.find((item) => Number(item.id) === Number(id));
    if (!row) return;
    state.currentRecord = row;
    const details = row.details || {};
    const status = String(row.status || '').toLowerCase();
    const canApprove = ['submitted', 'pending'].includes(status);
    const canReceive = status === 'in_progress';
    document.getElementById('ams-return-review-title').textContent = row.ticket_no || 'Return request';
    document.getElementById('ams-return-review-subtitle').textContent = `${row.asset_name || row.asset_id || 'Asset'} · ${statusCopy(row.status)}`;
    document.getElementById('ams-return-review-status').textContent = statusCopy(row.status);
    document.getElementById('ams-return-review-notes').value = '';
    document.getElementById('ams-return-review-details').innerHTML = [
      reviewMeta('Asset', row.asset_name || row.asset_id),
      reviewMeta('AMS asset ID', row.asset_id),
      reviewMeta('Asset type', label(row.asset_nature || details.asset_nature || 'physical')),
      reviewMeta('Current holder', holderName(row)),
      reviewMeta('Requested by', requesterName(row)),
      reviewMeta('Route', routeLabel(row)),
      reviewMeta('Stage', adminStage(row)),
      reviewMeta('Condition', label(details.return_condition || 'good')),
      reviewMeta('Reason', row.reason, true),
    ].join('');
    const approveBtn = document.getElementById('ams-return-admin-approve');
    const receiveBtn = document.getElementById('ams-return-admin-receive');
    const rejectBtn = document.getElementById('ams-return-admin-reject');
    const footerNote = document.getElementById('ams-return-review-footer-note');
    if (rejectBtn) rejectBtn.hidden = !['submitted', 'pending', 'approved', 'in_progress'].includes(status);
    if (footerNote) {
      footerNote.innerHTML = canReceive
        ? '<span data-icon="package-check"></span>Staff submitted the asset. Click Received and unassign to release custody.'
        : (canApprove
          ? '<span data-icon="shield-check"></span>Approve the return. Custody is not released yet.'
          : '<span data-icon="clock"></span>Waiting for the asset holder to Submit.');
    }
    if (approveBtn) {
      approveBtn.hidden = !canApprove;
      approveBtn.innerHTML = '<span data-icon="circle-check-big"></span>Approve';
    }
    if (receiveBtn) {
      receiveBtn.hidden = !canReceive;
      receiveBtn.innerHTML = '<span data-icon="package-check"></span>Received and unassign';
    }
    openDialog('ams-return-review-dialog');
    state.api.icons();
  }

  async function adminDecision(decision) {
    const id = Number(state.currentRecord?.id || 0);
    const notes = document.getElementById('ams-return-review-notes')?.value.trim() || '';
    if (!id) return;
    if (decision === 'reject' && !notes) {
      state.api.toast('Enter a rejection reason.', true);
      return;
    }
    const buttonId = decision === 'approve'
      ? 'ams-return-admin-approve'
      : (decision === 'receive' ? 'ams-return-admin-receive' : 'ams-return-admin-reject');
    const button = document.getElementById(buttonId);
    const original = button?.innerHTML || '';
    const busy = decision === 'approve' ? 'Approving…' : (decision === 'receive' ? 'Receiving…' : 'Rejecting…');
    const done = decision === 'approve'
      ? 'Return approved. Waiting for the asset holder to Submit.'
      : (decision === 'receive' ? 'Asset received. Custody released.' : 'Return request rejected.');
    try {
      if (button) { button.disabled = true; button.textContent = busy; }
      await state.api.post(`returns/${id}/admin-decision`, { decision, notes });
      state.api.toast(done);
      closeDialog('ams-return-review-dialog');
      await load();
    } catch (error) {
      state.api.toast(error.message || 'Unable to update return request.', true);
    } finally {
      if (button) { button.disabled = false; button.innerHTML = original; state.api.icons(); }
    }
  }

  function requestTrack(status) {
    const value = String(status || '').toLowerCase();
    const failed = ['rejected', 'cancelled'].includes(value);
    const approved = ['approved', 'in_progress', 'completed'].includes(value);
    const submitted = ['in_progress', 'completed'].includes(value);
    const received = value === 'completed';
    const step = (n, title, copy, stateClass, done) => `<div class="ams-transfer-track-step ${stateClass}"><span>${done ? '<i data-icon="check"></i>' : n}</span><div><strong>${title}</strong><small>${copy}</small></div></div>`;
    const s1 = step(1, 'Return request', failed && value === 'cancelled' ? 'Cancelled' : 'Raised', 'is-complete', true);
    const s2 = step(2, 'Admin approve', approved ? 'Approved' : (failed ? 'Closed' : 'Awaiting'), approved ? 'is-complete' : (failed ? 'is-stopped' : (value === 'submitted' || value === 'pending' ? 'is-current' : '')), approved);
    const s3 = step(3, 'Holder submit', submitted ? 'Submitted' : (value === 'approved' ? 'Action needed' : 'Not started'), submitted ? 'is-complete' : (failed ? 'is-stopped' : (value === 'approved' ? 'is-current' : '')), submitted);
    const s4 = step(4, 'Admin received', received ? 'Custody released' : (value === 'in_progress' ? 'Awaiting receipt' : 'Not started'), received ? 'is-complete' : (failed ? 'is-stopped' : (value === 'in_progress' ? 'is-current' : '')), received);
    return [s1, s2, s3, s4].join('<i aria-hidden="true"></i>');
  }

  function openRequestDetail(id) {
    const row = state.mine.find((item) => Number(item.id) === Number(id));
    if (!row) return;
    state.currentRecord = row;
    const details = row.details || {};
    document.getElementById('ams-return-detail-title').textContent = row.ticket_no || 'Return request';
    document.getElementById('ams-return-detail-subtitle').textContent = `${row.asset_name || row.asset_id || 'Asset'} · ${statusCopy(row.status)}`;
    const chip = document.getElementById('ams-return-detail-chip');
    if (chip) {
      chip.className = `ams-chip ${statusTone(row.status)}`;
      chip.textContent = statusCopy(row.status);
    }
    document.getElementById('ams-return-status-track').innerHTML = requestTrack(row.status);
    document.getElementById('ams-return-detail-grid').innerHTML = [
      reviewMeta('Asset', row.asset_name || row.asset_id),
      reviewMeta('AMS asset ID', row.asset_id),
      reviewMeta('Asset type', label(row.asset_nature || details.asset_nature || 'physical')),
      reviewMeta('Current holder', holderName(row)),
      reviewMeta('Requested by', requesterName(row)),
      reviewMeta('Route', routeLabel(row)),
      reviewMeta('Condition', label(details.return_condition || 'good')),
      reviewMeta('Status', statusCopy(row.status)),
      reviewMeta('Reason', row.reason, true),
      row.resolution ? reviewMeta('Decision / resolution', row.resolution, true) : '',
    ].join('');
    const cancel = document.getElementById('ams-return-cancel-request');
    const submit = document.getElementById('ams-return-staff-submit');
    const note = document.getElementById('ams-return-detail-note');
    if (cancel) cancel.hidden = isAdminNotice(row) || !['submitted', 'pending'].includes(String(row.status || '').toLowerCase());
    if (submit) submit.hidden = !canStaffSubmit(row);
    if (note) {
      note.innerHTML = canStaffSubmit(row)
        ? '<span data-icon="package-check"></span>Admin approved this return. Submit only if you hold the asset.'
        : '<span data-icon="shield-check"></span>Admin marks Received after you Submit the asset.';
    }
    openDialog('ams-return-detail-dialog');
    state.api.icons();
  }

  async function staffSubmit(id) {
    const ticketId = Number(id || state.currentRecord?.id || 0);
    if (!ticketId) return;
    try {
      await state.api.post(`returns/${ticketId}/staff-submit`, {
        notes: 'Staff submitted the asset for return.',
      });
      state.api.toast('Marked as submitted. Admin will release custody after receiving the asset.');
      closeDialog('ams-return-detail-dialog');
      await load();
    } catch (error) {
      state.api.toast(error.message || 'Unable to mark asset as submitted.', true);
    }
  }

  async function cancelRequest() {
    if (!state.currentRecord) return;
    try {
      await state.api.post(`ops/${state.currentRecord.id}/status`, { status: 'cancelled', resolution: 'Cancelled by requester.' });
      state.api.toast('Return request cancelled.');
      closeDialog('ams-return-detail-dialog');
      await load();
    } catch (error) {
      state.api.toast(error.message || 'Unable to cancel request.', true);
    }
  }

  async function loadMyAssets() {
    const data = await state.api.get('returns/my-assets');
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

  function bindAssetOptionClicks(box, afterSelect) {
    box.querySelectorAll('[data-select-request-asset]').forEach((button) => {
      button.addEventListener('click', () => {
        state.selectedAsset = state.myAssets.find((row) => Number(row.assignment_id) === Number(button.dataset.selectRequestAsset)) || null;
        afterSelect();
      });
    });
  }

  function renderRequestAssets() {
    const box = document.getElementById('ams-return-request-assets');
    if (!box) return;
    const rows = state.myAssets.filter((row) => !state.requestNature || String(row.asset_nature || '').toLowerCase() === state.requestNature);
    if (!rows.length) {
      box.innerHTML = `<div class="ams-transfer-inline-empty"><strong>No ${esc(state.requestNature || '')} assigned assets</strong><small>${state.isLead ? 'Assets assigned to you or your team appear here.' : 'Only assets in your custody appear here.'}</small></div>`;
      return;
    }
    const mine = rows.filter(isOwnCustody);
    const team = rows.filter((row) => !isOwnCustody(row));
    if (state.isLead || team.length) {
      box.innerHTML = `<div class="ams-transfer-asset-groups">${renderAssetGroup('Your assets', 'Assigned to you', mine)}${renderAssetGroup('Team assets', 'Held by your team members', team)}</div>`;
    } else {
      box.innerHTML = rows.map(assetOptionButton).join('');
    }
    bindAssetOptionClicks(box, () => {
      renderRequestAssets();
      const section = document.getElementById('ams-return-condition-section');
      if (section) section.hidden = !state.selectedAsset;
      if (state.selectedAsset && String(state.selectedAsset.asset_nature || '').toLowerCase() === 'digital') {
        const cond = document.getElementById('ams-return-condition');
        if (cond) cond.value = 'not_applicable';
      }
      state.api.icons();
    });
    state.api.icons();
  }

  async function openRequest() {
    state.selectedAsset = null;
    state.requestNature = '';
    document.getElementById('ams-return-request-form')?.reset();
    document.getElementById('ams-return-condition-section').hidden = true;
    document.querySelectorAll('[data-return-nature]').forEach((button) => button.classList.toggle('is-active', button.dataset.returnNature === ''));
    openDialog('ams-return-request-dialog');
    try {
      await loadMyAssets();
    } catch (error) {
      state.api.toast(error.message || 'Unable to load assigned assets.', true);
    }
  }

  async function submitRequest(event) {
    event.preventDefault();
    const reason = document.getElementById('ams-return-reason')?.value.trim() || '';
    const returnCondition = document.getElementById('ams-return-condition')?.value || 'good';
    if (!state.selectedAsset || !reason) {
      state.api.toast('Select an asset and enter a reason.', true);
      return;
    }
    const button = document.getElementById('ams-return-request-submit');
    const original = button?.innerHTML || '';
    try {
      if (button) { button.disabled = true; button.textContent = 'Sending…'; }
      await state.api.post('returns/request', {
        asset_id: state.selectedAsset.asset_id,
        asset_name: state.selectedAsset.asset_name,
        asset_nature: state.selectedAsset.asset_nature,
        from_assignment_id: Number(state.selectedAsset.assignment_id),
        return_condition: returnCondition,
        reason,
      });
      state.api.toast('Return request sent to Admin.');
      closeDialog('ams-return-request-dialog');
      await load();
    } catch (error) {
      state.api.toast(error.message || 'Unable to create return request.', true);
    } finally {
      if (button) { button.disabled = false; button.innerHTML = original; state.api.icons(); }
    }
  }

  async function loadRecoveryAssets() {
    const search = document.getElementById('ams-return-recovery-search')?.value.trim() || '';
    const data = await state.api.get(`returns/assigned-assets?search=${encodeURIComponent(search)}`);
    state.recoveryAssets = data.rows || [];
    renderRecoveryAssets();
  }

  function renderRecoveryAssets() {
    const box = document.getElementById('ams-return-recovery-assets');
    if (!box) return;
    if (!state.recoveryAssets.length) {
      box.innerHTML = '<div class="ams-transfer-inline-empty"><strong>No assigned assets found</strong><small>Try a different search term.</small></div>';
      return;
    }
    box.innerHTML = state.recoveryAssets.map((asset) => {
      const selected = state.selectedAsset && Number(state.selectedAsset.assignment_id) === Number(asset.assignment_id);
      return `<button type="button" class="ams-transfer-asset-option ${selected ? 'is-selected' : ''}" data-select-recovery-asset="${esc(asset.assignment_id)}">
        <span class="ams-transfer-row-icon ${asset.asset_nature === 'digital' ? 'is-digital' : ''}"><span data-icon="${assetIcon(asset.asset_nature)}"></span></span>
        <span class="ams-transfer-asset-option-copy"><strong>${esc(asset.asset_name || asset.asset_id)}</strong><small>${esc(asset.asset_id)} · Held by ${esc(asset.holder_name || 'Employee')}</small></span>
        <span class="ams-transfer-asset-option-meta"><em>${esc(label(asset.asset_nature))}</em></span>
        <span class="ams-transfer-select-mark"><span data-icon="${selected ? 'check' : 'chevron-right'}"></span></span>
      </button>`;
    }).join('');
    box.querySelectorAll('[data-select-recovery-asset]').forEach((button) => {
      button.addEventListener('click', () => {
        state.selectedAsset = state.recoveryAssets.find((row) => Number(row.assignment_id) === Number(button.dataset.selectRecoveryAsset)) || null;
        renderRecoveryAssets();
        const section = document.getElementById('ams-return-recovery-details');
        if (section) section.hidden = !state.selectedAsset;
        state.api.icons();
      });
    });
    state.api.icons();
  }

  function openRecovery() {
    state.selectedAsset = null;
    document.getElementById('ams-return-recovery-form')?.reset();
    document.getElementById('ams-return-recovery-details').hidden = true;
    document.getElementById('ams-return-recovery-search').value = '';
    document.getElementById('ams-return-recovery-assets').innerHTML = '<div class="ams-transfer-inline-empty">Search to find assigned assets.</div>';
    openDialog('ams-return-recovery-dialog');
  }

  async function submitRecovery(event) {
    event.preventDefault();
    const reason = document.getElementById('ams-return-recovery-reason')?.value.trim() || '';
    const returnCondition = document.getElementById('ams-return-recovery-condition')?.value || 'good';
    if (!state.selectedAsset || !reason) {
      state.api.toast('Select an asset and enter a reason.', true);
      return;
    }
    const button = document.getElementById('ams-return-recovery-submit');
    const original = button?.innerHTML || '';
    try {
      if (button) { button.disabled = true; button.textContent = 'Creating…'; }
      await state.api.post('returns/recovery', {
        asset_id: state.selectedAsset.asset_id,
        asset_name: state.selectedAsset.asset_name,
        asset_nature: state.selectedAsset.asset_nature,
        from_assignment_id: Number(state.selectedAsset.assignment_id),
        employee_user_id: Number(state.selectedAsset.holder_user_id || 0),
        return_condition: returnCondition,
        reason,
      });
      state.api.toast('Return notice sent to the staff holder.');
      closeDialog('ams-return-recovery-dialog');
      await load();
    } catch (error) {
      state.api.toast(error.message || 'Unable to create return notice.', true);
    } finally {
      if (button) { button.disabled = false; button.innerHTML = original; state.api.icons(); }
    }
  }

  function switchAdminTab(tab) {
    state.activeTab = tab;
    document.querySelectorAll('[data-return-tab]').forEach((button) => {
      const active = button.dataset.returnTab === tab;
      button.classList.toggle('is-active', active);
      button.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    document.querySelectorAll('[data-return-panel]').forEach((panel) => {
      panel.hidden = panel.dataset.returnPanel !== tab;
    });
    renderAdmin();
  }

  function clearFilters() {
    const search = document.getElementById('ams-return-search');
    const nature = document.getElementById('ams-return-nature-filter');
    const status = document.getElementById('ams-return-status-filter');
    if (search) search.value = '';
    if (nature) nature.value = '';
    if (status) status.value = '';
    state.mode === 'admin' ? renderAdmin() : renderStaff();
  }

  function bindCommon() {
    document.querySelectorAll('[data-return-close]').forEach((button) => {
      button.addEventListener('click', () => closeDialog(`ams-return-${button.dataset.returnClose}-dialog`));
    });
    document.getElementById('ams-return-refresh')?.addEventListener('click', () => load().catch((error) => state.api.toast(error.message, true)));
    document.getElementById('ams-return-clear-filters')?.addEventListener('click', clearFilters);
    document.getElementById('ams-return-search')?.addEventListener('input', () => {
      clearTimeout(state.searchTimer);
      state.searchTimer = setTimeout(() => (state.mode === 'admin' ? renderAdmin() : renderStaff()), 180);
    });
    document.getElementById('ams-return-nature-filter')?.addEventListener('change', () => (state.mode === 'admin' ? renderAdmin() : renderStaff()));
    document.getElementById('ams-return-status-filter')?.addEventListener('change', () => (state.mode === 'admin' ? renderAdmin() : renderStaff()));
  }

  function bindStaff() {
    document.getElementById('ams-return-open-request')?.addEventListener('click', openRequest);
    document.getElementById('ams-return-request-form')?.addEventListener('submit', submitRequest);
    document.querySelectorAll('[data-return-nature]').forEach((button) => {
      button.addEventListener('click', () => {
        state.requestNature = button.dataset.returnNature || '';
        document.querySelectorAll('[data-return-nature]').forEach((item) => item.classList.toggle('is-active', item === button));
        state.selectedAsset = null;
        document.getElementById('ams-return-condition-section').hidden = true;
        renderRequestAssets();
      });
    });
    document.getElementById('ams-return-cancel-request')?.addEventListener('click', cancelRequest);
    document.getElementById('ams-return-staff-submit')?.addEventListener('click', () => staffSubmit());
  }

  function bindAdmin() {
    document.querySelectorAll('[data-return-tab]').forEach((button) => button.addEventListener('click', () => switchAdminTab(button.dataset.returnTab)));
    document.getElementById('ams-return-open-recovery')?.addEventListener('click', openRecovery);
    document.getElementById('ams-return-recovery-form')?.addEventListener('submit', submitRecovery);
    document.getElementById('ams-return-recovery-search')?.addEventListener('input', () => {
      clearTimeout(state.recoveryTimer);
      state.recoveryTimer = setTimeout(() => loadRecoveryAssets().catch(() => {}), 250);
    });
    document.getElementById('ams-return-admin-approve')?.addEventListener('click', () => adminDecision('approve'));
    document.getElementById('ams-return-admin-receive')?.addEventListener('click', () => adminDecision('receive'));
    document.getElementById('ams-return-admin-reject')?.addEventListener('click', () => adminDecision('reject'));
  }

  async function init(api) {
    state.api = api;
    const pageRoot = root();
    if (!pageRoot) return;
    state.mode = pageRoot.dataset.returnMode === 'staff' ? 'staff' : 'admin';
    state.isLead = pageRoot.dataset.returnLead === '1';
    state.activeTab = 'review';
    bindCommon();
    if (state.mode === 'staff') bindStaff();
    else bindAdmin();
    try {
      await load();
    } catch (error) {
      api.toast(error.message || 'Unable to load returns.', true);
      if (state.mode === 'staff') renderStaff();
      else renderAdmin();
    }
    api.icons();
  }

  window.AMSReturns = { init };
})();
