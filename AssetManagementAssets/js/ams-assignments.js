(function () {
  'use strict';

  const state = { api: null, mode: 'manual', context: null };
  const esc = (v) => String(v == null ? '' : v).replace(/[&<>'"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[c]));
  const label = (v) => String(v || '').replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());

  function closeDialog() {
    const d = document.getElementById('ams-assignment-dialog');
    if (!d) return;
    if (typeof d.close === 'function' && d.open) d.close(); else d.removeAttribute('open');
    document.documentElement.classList.remove('ams-modal-open');
    document.body.classList.remove('ams-modal-open');
  }

  function assetRowsFromContext(ctx) {
    const a = ctx?.available_assets;
    if (Array.isArray(a)) return a;
    if (a && Array.isArray(a.rows)) return a.rows;
    return [];
  }

  function requestRowsFromContext(ctx) {
    const r = ctx?.assignable_requests;
    if (Array.isArray(r)) return r;
    if (r && Array.isArray(r.rows)) return r.rows;
    return [];
  }

  function fillAssets(assets, preferredId = '') {
    const assetSelect = document.getElementById('ams-assignment-asset');
    const hint = document.getElementById('ams-assignment-asset-hint');
    if (!assetSelect) return;
    const rows = (assets || []).filter((a) => a && (a.can_assign === undefined || a.can_assign));
    const blocked = (assets || []).filter((a) => a && a.can_assign === false);
    assetSelect.innerHTML = '<option value="">Select available registered asset</option>' + rows.map((a) => {
      const seats = a.nature === 'digital' ? ` · ${a.available_seats || 0} seats` : '';
      const id = a.asset_id || '';
      return `<option value="${esc(id)}">${esc(a.asset_name)} (${esc(label(a.nature))} · ${esc(id)}${esc(seats)})</option>`;
    }).join('') + blocked.map((a) => {
      const id = a.asset_id || '';
      const why = a.availability || a.lifecycle_status || a.assignment_status || 'not assignable';
      return `<option value="" disabled>${esc(a.asset_name || id)} — ${esc(label(why))}</option>`;
    }).join('');
    if (preferredId) assetSelect.value = preferredId;
    if (hint) {
      const meta = state.context?.available_assets_meta;
      if (meta && meta.hint) hint.textContent = meta.hint;
      else if (!rows.length) hint.textContent = 'No assignable registered assets match this filter. Dashboard “available” counts may include assets that cannot be assigned yet.';
      else hint.textContent = `${rows.length} assignable asset(s)` + (blocked.length ? ` · ${blocked.length} shown as unavailable` : '');
    }
  }

  function fillEmployees(employees, preferredId = 0) {
    const employeeSelect = document.getElementById('ams-assignment-employee');
    if (!employeeSelect) return;
    employeeSelect.innerHTML = '<option value="">Select employee</option>' + (employees || []).map((e) => {
      const grid = e.tag_uid || e.grid_id || e.external_user_id || '';
      const dept = e.department_name ? ` · ${e.department_name}` : '';
      return `<option value="${esc(e.id)}">${esc(e.name)}${grid ? ` (${esc(grid)})` : ''}${esc(dept)}</option>`;
    }).join('');
    if (preferredId) employeeSelect.value = String(preferredId);
  }

  function fillDepartments(departments, preferredId = 0, preferredName = '') {
    const sel = document.getElementById('ams-assignment-department');
    if (!sel) return;
    const rows = departments || [];
    sel.innerHTML = '<option value="">Select department…</option>' + rows.map((d) =>
      `<option value="${esc(d.id)}" data-name="${esc(d.name)}">${esc(d.name)}${d.code ? ` (${esc(d.code)})` : ''}</option>`
    ).join('');
    if (preferredId) {
      sel.value = String(preferredId);
    } else if (preferredName) {
      const match = rows.find((d) => String(d.name || '').toLowerCase() === String(preferredName).toLowerCase());
      if (match) sel.value = String(match.id);
    }
  }

  function fillAccountabilityPeople(preferredId = 0, preferredName = '') {
    const sel = document.getElementById('ams-assignment-head');
    if (!sel) return;
    const deptId = Number(document.getElementById('ams-assignment-department')?.value || 0);
    const all = state.context?.employees || [];
    const rows = deptId > 0
      ? all.filter((e) => Number(e.department_id || 0) === deptId)
      : [];
    if (!deptId) {
      sel.innerHTML = '<option value="">Select department first…</option>';
      return;
    }
    if (!rows.length) {
      sel.innerHTML = '<option value="">No people in this department</option>';
      return;
    }
    sel.innerHTML = '<option value="">Select accountability person…</option>' + rows.map((e) => {
      const grid = e.tag_uid || e.grid_id || e.external_user_id || '';
      return `<option value="${esc(e.id)}" data-name="${esc(e.name)}">${esc(e.name)}${grid ? ` (${esc(grid)})` : ''}</option>`;
    }).join('');
    if (preferredId && rows.some((e) => Number(e.id) === Number(preferredId))) {
      sel.value = String(preferredId);
    } else if (preferredName) {
      const match = rows.find((e) => String(e.name || '').toLowerCase() === String(preferredName).toLowerCase());
      if (match) sel.value = String(match.id);
    }
  }

  function fillRequests(requests, selectedId = 0, selectedRow = null) {
    const requestSelect = document.getElementById('ams-assignment-request-id');
    if (!requestSelect) return;
    const rows = Array.isArray(requests) ? requests.slice() : [];
    const sid = Number(selectedId || 0);
    if (sid > 0 && selectedRow && !rows.some((r) => Number(r.id) === sid)) {
      rows.unshift(selectedRow);
    }
    requestSelect.innerHTML = '<option value="">Select incomplete request…</option>' + rows.map((r) => {
      const scope = r.request_for || r.intended_assignee?.assignment_scope || 'employee';
      const who = (scope === 'department' || scope === 'location')
        ? `${label(scope)} · ${r.intended_assignee?.department || r.intended_assignee?.location || 'Shared'}`
        : (r.intended_assignee?.name || r.requester_name || 'Requester');
      return `<option value="${esc(r.id)}" data-scope="${esc(scope)}" data-nature="${esc(r.asset_type || '')}" data-registered="${esc(r.registered_asset_id || '')}">${esc(r.request_no || ('#' + r.id))} · ${esc(label(r.asset_type))} · ${esc(r.asset_name || 'Asset')} → ${esc(who)} (${esc(label(r.fulfillment_display_status || r.fulfillment_status))})</option>`;
    }).join('');
    if (sid > 0) requestSelect.value = String(sid);
  }

  function syncScopeUi(scope, mode) {
    const s = scope || 'employee';
    const scopeEl = document.getElementById('ams-assignment-scope');
    if (scopeEl) scopeEl.value = s;
    const empWrap = document.getElementById('ams-assignment-employee-wrap');
    const deptWrap = document.getElementById('ams-assignment-dept-wrap');
    const showEmp = s === 'employee' && mode === 'manual';
    const showShared = s === 'department' || s === 'location';
    if (empWrap) empWrap.hidden = !showEmp;
    if (deptWrap) deptWrap.hidden = !showShared;
    if (showShared) fillAccountabilityPeople();
  }

  function setField(id, value) {
    const el = document.getElementById(id);
    if (el) el.value = value == null ? '' : String(value);
  }

  function fillPlacementFromRequest(request) {
    if (!request) {
      fillDepartments(state.context?.departments || []);
      fillAccountabilityPeople();
      ['ams-assignment-branch', 'ams-assignment-location',
        'ams-assignment-building', 'ams-assignment-floor', 'ams-assignment-room',
        'ams-assignment-address'].forEach((id) => setField(id, ''));
      return;
    }
    const intended = request.intended_assignee || {};
    const place = request.assignment_placement || {};
    const pick = (...vals) => {
      for (const v of vals) {
        if (v != null && String(v).trim() !== '') return String(v).trim();
      }
      return '';
    };
    const deptName = pick(place.department, intended.department, request.department_name);
    const deptId = Number(place.department_id || intended.department_id || 0);
    fillDepartments(state.context?.departments || [], deptId, deptName);
    setField('ams-assignment-branch', pick(place.branch, intended.branch, request.branch_name));
    setField('ams-assignment-location', pick(place.location, intended.location, request.usage_location));
    setField('ams-assignment-building', pick(place.building, intended.building));
    setField('ams-assignment-floor', pick(place.floor, intended.floor));
    setField('ams-assignment-room', pick(place.room, intended.room));
    setField('ams-assignment-address', pick(place.full_address, intended.full_address));
    const scope = String(request.request_for || intended.assignment_scope || 'employee');
    if (scope === 'department' || scope === 'location') {
      fillAccountabilityPeople(
        Number(place.responsible_head_user_id || intended.responsible_head_user_id || 0),
        pick(place.responsible_head_name, intended.responsible_head_name)
      );
    }
  }

  function showRequestMeta(request) {
    const box = document.getElementById('ams-assignment-request-meta');
    if (!box) return;
    if (!request) {
      box.hidden = true;
      box.innerHTML = '';
      fillPlacementFromRequest(null);
      return;
    }
    const intended = request.intended_assignee || {};
    const place = request.assignment_placement || {};
    const scope = request.request_for || intended.assignment_scope || 'employee';
    const assignScope = (scope === 'department' || scope === 'location') ? scope : 'employee';
    box.hidden = false;
    box.className = 'ams-availability-banner success';
    let assignLine = '';
    if (assignScope === 'department' || assignScope === 'location') {
      assignLine = `Scope: ${esc(label(assignScope))} · Dept: ${esc(place.department || intended.department || '—')} · Location: ${esc(place.location || intended.location || '—')} · Select an accountability person`;
    } else {
      assignLine = `Assign to: ${esc([intended.grid_id, intended.name].filter(Boolean).join(' — ') || request.requester_name || 'Requester')}${intended.email ? ` · ${esc(intended.email)}` : ''} · Accountability is that person`;
    }
    box.innerHTML = `<strong>${esc(request.request_no || ('Request #' + request.id))} · ${esc(label(request.asset_type))}</strong>`
      + `<span>Asset: ${esc(request.asset_name || '—')} · Status: ${esc(label(request.fulfillment_display_status || request.fulfillment_status))}</span>`
      + `<span>${assignLine}</span>`
      + (request.registered_asset_id ? `<span>Linked registered asset: ${esc(request.registered_asset_id)}</span>` : '<span>Tip: register the asset first if it is not yet in Asset Tracking.</span>');

    fillPlacementFromRequest(request);
    syncScopeUi(assignScope, state.mode);
  }

  async function loadContext(api, requestId = 0) {
    const q = requestId > 0 ? `?request_id=${requestId}` : '';
    state.context = await api.get(`assignments/context${q}`);
    const requests = requestRowsFromContext(state.context);
    const selected = state.context?.request || null;
    fillRequests(requests, requestId || Number(selected?.id || 0), selected);
    fillEmployees(state.context?.employees || []);
    fillDepartments(state.context?.departments || []);
    fillAssets(assetRowsFromContext(state.context), selected?.registered_asset_id || '');
    showRequestMeta(selected);

    if (selected?.registered_asset_id) {
      fillAssets(assetRowsFromContext(state.context), selected.registered_asset_id);
    }
    if (selected?.intended_assignee?.user_id) {
      fillEmployees(state.context?.employees || [], selected.intended_assignee.user_id);
    }
  }

  async function onRequestChange(api) {
    const requestId = Number(document.getElementById('ams-assignment-request-id')?.value || 0);
    if (!requestId) {
      showRequestMeta(null);
      return;
    }
    try {
      await loadContext(api, requestId);
    } catch (e) {
      api.toast(e.message || 'Unable to load request.', true);
    }
  }

  function openDialog(api, mode, preset = {}) {
    state.api = api;
    state.mode = mode;
    const requestWrap = document.getElementById('ams-assignment-request-wrap');
    const title = document.getElementById('ams-assignment-title');
    const subtitle = document.getElementById('ams-assignment-subtitle');
    const d = document.getElementById('ams-assignment-dialog');
    if (!title || !subtitle || !d) {
      api.toast('Assignment panel is not available on this page.', true);
      return;
    }
    const requestId = Number(preset.request_id || 0);
    if (requestWrap) requestWrap.hidden = mode !== 'request';
    title.textContent = mode === 'request' ? 'Assign against request' : 'Manual assignment';
    subtitle.textContent = mode === 'request'
      ? 'Select an incomplete approved request, then assign a registered asset to the intended scope.'
      : 'Choose assignment scope, then pick an available AMS-registered asset.';
    syncScopeUi(preset.assignment_scope || 'employee', mode);
    loadContext(api, requestId).then(() => {
      if (preset.asset_id) document.getElementById('ams-assignment-asset').value = preset.asset_id;
      if (preset.employee_user_id) document.getElementById('ams-assignment-employee').value = String(preset.employee_user_id);
      if (preset.assignment_scope) syncScopeUi(preset.assignment_scope, mode);
      if (preset.department_id) {
        fillDepartments(state.context?.departments || [], preset.department_id, preset.department_name || '');
        fillAccountabilityPeople(preset.responsible_head_user_id || 0, preset.responsible_head_name || '');
      }
      document.documentElement.classList.add('ams-modal-open');
      document.body.classList.add('ams-modal-open');
      if (typeof d.showModal === 'function') d.showModal(); else d.setAttribute('open', 'open');
      api.icons();
    }).catch((e) => api.toast(e.message || 'Unable to open assignment.', true));
  }

  async function submit(api, event) {
    event.preventDefault();
    const requestId = Number(document.getElementById('ams-assignment-request-id')?.value || 0);
    const assetId = document.getElementById('ams-assignment-asset')?.value;
    const employeeId = Number(document.getElementById('ams-assignment-employee')?.value || 0);
    const scope = document.getElementById('ams-assignment-scope')?.value || 'employee';
    if (!assetId) return api.toast('Select a registered asset.', true);

    const deptSel = document.getElementById('ams-assignment-department');
    const deptOpt = deptSel?.options?.[deptSel.selectedIndex];
    const headSel = document.getElementById('ams-assignment-head');
    const headOpt = headSel?.options?.[headSel.selectedIndex];
    const departmentId = Number(deptSel?.value || 0);
    const headUserId = Number(headSel?.value || 0);

    const payload = {
      asset_id: assetId,
      assignment_scope: scope,
      department_id: departmentId || undefined,
      department_name: (deptOpt?.dataset?.name || deptOpt?.textContent || '').trim(),
      branch: document.getElementById('ams-assignment-branch')?.value || '',
      location_name: document.getElementById('ams-assignment-location')?.value || '',
      building: document.getElementById('ams-assignment-building')?.value || '',
      floor: document.getElementById('ams-assignment-floor')?.value || '',
      room: document.getElementById('ams-assignment-room')?.value || '',
      full_address: document.getElementById('ams-assignment-address')?.value || '',
    };
    if (scope === 'department' || scope === 'location') {
      payload.responsible_head_user_id = headUserId || undefined;
      payload.responsible_head_name = (headOpt?.dataset?.name || headOpt?.textContent || '').trim();
    }

    if (state.mode === 'request') {
      if (!requestId) return api.toast('Select an incomplete request.', true);
      payload.request_id = requestId;
    }
    if (state.mode === 'manual' && scope === 'employee') {
      if (!employeeId) return api.toast('Select an employee.', true);
      payload.employee_user_id = employeeId;
    }
    if (scope === 'department' || scope === 'location') {
      if (!departmentId) return api.toast('Select a department.', true);
      if (!headUserId) return api.toast('Select the accountability person for this department.', true);
    }
    if (scope === 'location' && !payload.location_name) {
      return api.toast('Location name is required for location assignment.', true);
    }

    try {
      await api.post('assignments', payload);
      api.toast(state.mode === 'request'
        ? 'Asset assigned against the request (' + label(scope) + ').'
        : 'Asset assigned successfully (' + label(scope) + ').');
      closeDialog();
    } catch (e) {
      api.toast(e.message || 'Assignment failed.', true);
    }
  }

  async function init(api) {
    state.api = api;
    document.getElementById('ams-assignment-open')?.addEventListener('click', () => openDialog(api, 'manual'));
    document.querySelectorAll('[data-assignment-mode]').forEach((b) => b.addEventListener('click', () => openDialog(api, b.dataset.assignmentMode)));
    document.querySelectorAll('[data-assignment-close]').forEach((b) => b.addEventListener('click', closeDialog));
    document.getElementById('ams-assignment-form')?.addEventListener('submit', (e) => submit(api, e));
    document.getElementById('ams-assignment-request-id')?.addEventListener('change', () => onRequestChange(api));
    document.getElementById('ams-assignment-scope')?.addEventListener('change', (e) => syncScopeUi(e.target.value, state.mode));
    document.getElementById('ams-assignment-department')?.addEventListener('change', () => fillAccountabilityPeople());
  }

  window.AMSAssignments = {
    init,
    openManual: (api, preset) => openDialog(api, 'manual', preset || {}),
    openForRequest: (api, requestId, preset = {}) => openDialog(api, 'request', { ...preset, request_id: requestId }),
  };
})();
