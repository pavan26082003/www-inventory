(function () {
  'use strict';

  let api;
  let meta = {};
  let rows = [];
  let current = null;
  let searchTimer = null;

  const $ = (id) => document.getElementById(id);
  const esc = (value) => String(value ?? '').replace(/[&<>'"]/g, (char) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;'
  }[char]));
  const label = (value) => (window.AMSStatus && typeof window.AMSStatus.label === 'function')
    ? window.AMSStatus.label(value)
    : String(value || '—').replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
  const icon = (name) => `<span data-icon="${esc(name)}"></span>`;
  const isAdmin = () => $('ams-inc-root')?.dataset.admin === '1';

  function openDialog(dialog) {
    if (!dialog) return;
    if (typeof dialog.showModal === 'function') dialog.showModal();
    else dialog.setAttribute('open', 'open');
    document.documentElement.classList.add('ams-modal-open');
    api.icons();
  }

  function closeDialog(dialog) {
    if (!dialog) return;
    if (typeof dialog.close === 'function') dialog.close();
    else dialog.removeAttribute('open');
    if (!document.querySelector('dialog[open]')) document.documentElement.classList.remove('ams-modal-open');
  }

  function statusBadge(status, text) {
    return `<span class="ams-inc-status is-${esc(status)}">${esc(text || label(status))}</span>`;
  }

  function severityBadge(severity) {
    return `<span class="ams-inc-severity is-${esc(severity)}">${esc(label(severity))}</span>`;
  }

  function optionList(values, selected = '') {
    return (values || []).map((value) =>
      `<option value="${esc(value)}" ${String(value) === String(selected) ? 'selected' : ''}>${esc(label(value))}</option>`
    ).join('');
  }

  function penaltyState(row) {
    const d = row.details || {};
    if (row.incident_type === 'absconding') {
      if (d.fir_required) {
        return `<span class="ams-inc-status is-action_required">${icon('badge-alert')} FIR required</span>`;
      }
      const due = d.response_due_at ? String(d.response_due_at).slice(0, 16) : '';
      if (row.is_overdue) {
        return `<span class="ams-inc-status is-more_info_required">Response overdue</span><small class="ams-inc-subvalue">${esc(due)}</small>`;
      }
      return `<span class="ams-inc-linked">Waiting for response</span><small class="ams-inc-subvalue">${esc(due || '—')}</small>`;
    }

    if (!d.penalty_required) {
      return '<span class="ams-inc-linked">No penalty</span>';
    }
    const state = d.penalty_status || 'pending';
    const amount = Number(d.penalty_amount || 0);
    return `<span class="ams-inc-status is-${state === 'collected' || state === 'waived' ? 'resolved' : 'action_required'}">${esc(label(state))}</span>
      <small class="ams-inc-subvalue">INR ${esc(amount.toFixed(2))}</small>`;
  }

  function populateFilters() {
    if ($('ams-inc-status')) $('ams-inc-status').innerHTML = '<option value="">All statuses</option>' + optionList(meta.statuses);
    if ($('ams-inc-type')) $('ams-inc-type').innerHTML = '<option value="">All types</option><option value="damage">Damage</option><option value="loss">Loss</option><option value="absconding">Absconding / Non-return</option>';
  }

  function query() {
    const params = new URLSearchParams();
    const values = {
      search: $('ams-inc-search')?.value || '',
      status: $('ams-inc-status')?.value || '',
      incident_type: $('ams-inc-type')?.value || '',
      severity: $('ams-inc-severity')?.value || '',
    };
    Object.entries(values).forEach(([key, value]) => { if (value) params.set(key, value); });
    if ($('ams-inc-overdue')?.checked) params.set('overdue', '1');
    return params.toString();
  }

  function setKpis(summary) {
    document.querySelectorAll('[data-inc-kpi]').forEach((node) => {
      node.textContent = String(summary?.[node.dataset.incKpi] || 0);
    });
  }

  function renderRows() {
    const body = $('ams-inc-rows');
    if (!body) return;
    $('ams-inc-count').textContent = `${rows.length} incident${rows.length === 1 ? '' : 's'}`;

    if (!rows.length) {
      body.innerHTML = '<tr><td colspan="6" class="ams-empty">No incidents match the selected filters.</td></tr>';
      return;
    }

    body.innerHTML = rows.map((row) => {
      const d = row.details || {};
      const absconding = row.incident_type === 'absconding';
      const assetPrimary = absconding
        ? `${(d.absconding_assets || []).length} physical asset(s) pending`
        : (row.asset_name || '—');
      const assetSecondary = absconding
        ? (row.employee_name || d.employee_name || 'Employee')
        : `${row.asset_id || ''} · ${row.employee_name || 'Unassigned'}`;

      let linked = 'Investigation';
      if (row.incident_type === 'damage') {
        linked = d.linked_repair_no ? `Repair ${d.linked_repair_no}` : (d.resolution_action === 'repair' ? 'Repair required' : 'Awaiting decision');
      } else if (row.incident_type === 'loss') {
        linked = d.loss_unregistered_at ? 'Asset unregistered · Lost' : (d.resolution_action === 'unregister_loss' ? 'Loss confirmation required' : 'Awaiting decision');
      } else if (absconding) {
        linked = d.fir_required ? 'FIR required' : 'Response window active';
      }

      return `<tr tabindex="0" data-inc-row="${row.id}">
        <td data-label="Incident / Type">
          <div class="ams-inc-ref"><strong>${esc(row.ticket_no)}</strong><small>${esc(row.incident_type_label || label(row.incident_type))}</small></div>
        </td>
        <td data-label="Asset / Employee">
          <div class="ams-inc-asset"><strong>${esc(assetPrimary)}</strong><small>${esc(assetSecondary)}</small></div>
        </td>
        <td data-label="Severity">${severityBadge(row.severity)}</td>
        <td data-label="Status">${statusBadge(row.status, row.status_label)}</td>
        <td data-label="Penalty / FIR">${penaltyState(row)}</td>
        <td data-label="Updated / Actions">
          <div class="ams-inc-updated-cell">
            <div class="ams-inc-updated-copy">
              <span class="ams-inc-linked">${esc(linked)}</span>
              <small class="ams-inc-subvalue">${esc((row.updated_at || row.created_at || '').slice(0, 16))}</small>
            </div>
            <button type="button" class="ams-inc-icon-btn" data-inc-open="${row.id}" aria-label="Open incident">${icon('panel-right-open')}</button>
          </div>
        </td>
      </tr>`;
    }).join('');

    body.querySelectorAll('[data-inc-row]').forEach((node) => {
      const open = () => openDetail(Number(node.dataset.incRow));
      node.addEventListener('click', (event) => { if (!event.target.closest('button,a,input,select')) open(); });
      node.addEventListener('keydown', (event) => { if (event.key === 'Enter') open(); });
    });
    body.querySelectorAll('[data-inc-open]').forEach((button) => button.addEventListener('click', () => openDetail(Number(button.dataset.incOpen))));
    api.icons();
  }

  async function loadRows() {
    const result = await api.get(`incidents?${query()}`);
    rows = result.rows || [];
    setKpis(result.summary || {});
    renderRows();
  }

  function populateAssetOptions(selected = '') {
    const assets = (meta.assets || []).filter((asset) => asset.asset_nature === 'physical');
    const select = $('ams-inc-asset');
    if (!select) return;

    if (!assets.length) {
      select.innerHTML = '<option value="">No active physical assets are available</option>';
      select.disabled = true;
      return;
    }

    select.disabled = false;
    select.innerHTML = '<option value="">Select a physical asset</option>' + assets.map((asset) => {
      const blocked = asset.has_active_incident && asset.asset_id !== selected;
      const suffix = blocked ? ` — active incident ${asset.active_incident_no}` : '';
      return `<option value="${esc(asset.asset_id)}" ${blocked ? 'disabled' : ''} ${asset.asset_id === selected ? 'selected' : ''}>${esc(asset.asset_name)} · ${esc(asset.asset_id)}${esc(suffix)}</option>`;
    }).join('');
  }

  function selectedAsset() {
    return (meta.assets || []).find((asset) => asset.asset_id === $('ams-inc-asset')?.value) || null;
  }

  function updateAssetContext() {
    const asset = selectedAsset();
    const context = $('ams-inc-asset-context');
    if (!context) return;
    if (!asset) {
      context.innerHTML = '<span>Select a physical asset to view its current custody.</span>';
      return;
    }
    const assignee = asset.current_assignee?.display_name || asset.department_name || 'Unassigned';
    context.innerHTML = `
      <div><small>Asset</small><strong>${esc(asset.asset_name)}</strong></div>
      <div><small>Custody</small><strong>${esc(assignee)}</strong></div>
      <div><small>Department</small><strong>${esc(asset.department_name || '—')}</strong></div>
      <div><small>Lifecycle</small><strong>${esc(label(asset.lifecycle_status))}</strong></div>`;
  }

  function toggleLossFields() {
    const loss = $('ams-inc-incident-type')?.value === 'loss';
    const box = $('ams-inc-loss-fields');
    if (box) box.hidden = !loss;
  }

  function formPayload(form) {
    const output = {};
    new FormData(form).forEach((value, key) => {
      if (key === 'intent' || key === 'id') return;
      output[key] = value;
    });
    form.querySelectorAll('input[type="checkbox"][name]').forEach((box) => { output[box.name] = box.checked ? 1 : 0; });
    return output;
  }

  function setFormValue(form, name, value) {
    const field = form.elements[name];
    if (!field) return;
    if (field.type === 'checkbox') field.checked = !!value;
    else field.value = value ?? '';
  }

  function openRequest(row) {
    const form = $('ams-inc-request-form');
    if (!form) return;
    form.reset();
    $('ams-inc-request-id').value = row ? String(row.id) : '';
    $('ams-inc-request-title').textContent = row ? `Update ${row.ticket_no}` : 'Report damage / loss';
    populateAssetOptions(row?.asset_id || '');

    if (!row && !(meta.assets || []).filter((asset) => asset.asset_nature === 'physical').length) {
      api.toast(isAdmin()
        ? 'No active physical assets are available for incident reporting.'
        : 'No active physical asset is currently assigned to you.', true);
    }

    if (row) {
      const d = row.details || {};
      $('ams-inc-asset').value = row.asset_id || '';
      $('ams-inc-asset').disabled = true;
      Object.entries(d).forEach(([key, value]) => setFormValue(form, key, value));
      setFormValue(form, 'description', d.description || row.reason || '');
    } else {
      const now = new Date();
      now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
      form.elements.incident_at.value = now.toISOString().slice(0, 16);
      $('ams-inc-asset').disabled = !(meta.assets || []).length;
    }

    updateAssetContext();
    toggleLossFields();
    openDialog($('ams-inc-request-dialog'));
  }

  function populateAbscondingEmployees() {
    const select = $('ams-inc-absconding-employee');
    if (!select) return;
    const employees = meta.absconding_employees || [];
    select.innerHTML = employees.length
      ? '<option value="">Select employee</option>' + employees.map((emp) =>
          `<option value="${emp.employee_user_id}">${esc(emp.employee_name || `Employee ${emp.employee_user_id}`)} · ${esc(emp.employee_code || '')} · ${emp.asset_count} asset(s)</option>`
        ).join('')
      : '<option value="">No employees with active physical assets</option>';
    select.disabled = !employees.length;
  }

  function updateAbscondingContext() {
    const employeeId = Number($('ams-inc-absconding-employee')?.value || 0);
    const emp = (meta.absconding_employees || []).find((item) => Number(item.employee_user_id) === employeeId);
    const box = $('ams-inc-absconding-context');
    if (!box) return;
    if (!emp) {
      box.innerHTML = '<span>Select an employee to see the physical asset count.</span>';
      return;
    }
    box.innerHTML = `
      <div><small>Employee</small><strong>${esc(emp.employee_name || '—')}</strong></div>
      <div><small>Employee code</small><strong>${esc(emp.employee_code || '—')}</strong></div>
      <div><small>Department</small><strong>${esc(emp.department_name || '—')}</strong></div>
      <div><small>Unreturned physical assets</small><strong>${esc(emp.asset_count || 0)}</strong></div>`;
    const form = $('ams-inc-absconding-form');
    if (form?.elements.employee_email && !form.elements.employee_email.value) {
      form.elements.employee_email.value = emp.employee_email || '';
    }
  }

  function openAbsconding() {
    const form = $('ams-inc-absconding-form');
    if (!form) return;
    form.reset();
    populateAbscondingEmployees();
    updateAbscondingContext();
    openDialog($('ams-inc-absconding-dialog'));
  }

  async function uploadFiles(id, fileList, docType = 'evidence', notes = '') {
    for (const file of Array.from(fileList || [])) {
      const form = new FormData();
      form.append('file', file);
      form.append('doc_type', docType);
      form.append('notes', notes);
      await api.postForm(`incidents/${id}/documents`, form);
    }
  }

  function defs(items) {
    return `<dl class="ams-inc-defs">${items.map(([term, value]) =>
      `<div><dt>${esc(term)}</dt><dd>${esc(value === '' || value == null ? '—' : value)}</dd></div>`
    ).join('')}</dl>`;
  }

  function documentsHtml(row) {
    const docs = row.documents || [];
    const list = docs.length ? docs.map((doc) => `
      <div class="ams-inc-doc">
        <span class="ams-inc-doc-icon">${icon('file-text')}</span>
        <div><strong>${esc(doc.file_name)}</strong><small>${esc(label(doc.doc_type))} · ${esc(doc.uploaded_by_name || '')}</small></div>
        <div>
          <button type="button" class="ams-inc-icon-btn" data-inc-preview="${esc(doc.download_url)}" data-inc-preview-name="${esc(doc.file_name)}">${icon('eye')}</button>
          <a class="ams-inc-icon-btn" href="${esc(doc.download_url)}" target="_blank" rel="noopener">${icon('download')}</a>
        </div>
      </div>`).join('') : '<p class="ams-inc-note">No supporting documents uploaded.</p>';

    if (!(row.available_actions || []).includes('upload_document')) return list;
    return `${list}<div class="ams-inc-upload">
      <label><span>Document type</span><select id="ams-inc-detail-doc-type"><option value="evidence">Evidence</option><option value="photo">Photo</option><option value="police_report">Police / FIR</option><option value="acknowledgement">Acknowledgement</option></select></label>
      <label><span>Select file</span><input type="file" id="ams-inc-detail-files" multiple></label>
      <button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" id="ams-inc-detail-upload">${icon('upload')}Upload</button>
    </div>`;
  }

  function timelineHtml(row) {
    const timeline = row.details?.timeline || [];
    if (!timeline.length) return '<p class="ams-inc-note">No activity recorded yet.</p>';
    return `<ol class="ams-inc-timeline">${timeline.slice().reverse().map((item) =>
      `<li><strong>${esc(label(item.event))}</strong><small>${esc(item.at || '')} · ${esc(item.by || '')}</small><p>${esc(item.note || '')}</p></li>`
    ).join('')}</ol>`;
  }

  function linkedHtml(row) {
    const d = row.details || {};
    if (row.incident_type !== 'damage') {
      if (row.incident_type === 'loss') {
        return `<div class="ams-inc-linked-card"><div><strong>${d.loss_unregistered_at ? 'Lost asset unregistered' : 'Loss action pending'}</strong><small>${esc(d.loss_unregistered_at || 'Admin must confirm loss after investigation.')}</small></div></div>`;
      }
      return '<p class="ams-inc-note">No linked operational workflow is required for this case.</p>';
    }

    const repair = row.linked?.repair;
    if (!repair) {
      return '<p class="ams-inc-note">After the investigation decision, Admin sends this Damage case to Repairs & Renewals.</p>';
    }
    return `<div class="ams-inc-linked-card">
      <div><strong>${esc(repair.reference || d.linked_repair_no || 'Linked repair')}</strong><small>${esc(label(repair.status || 'pending'))}</small></div>
      <button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-inc-open-workflow="renewal-and-repairs">${icon('external-link')}Open Repairs & Renewals</button>
    </div>`;
  }

  function penaltyHtml(row) {
    const d = row.details || {};
    if (row.incident_type === 'absconding') {
      return `<div class="ams-inc-finance-card is-${d.fir_required ? 'rejected' : 'pending'}">
        <strong>${d.fir_required ? 'FIR Required' : 'Response period active'}</strong>
        <p>${esc(d.fir_required
          ? `${d.fir_reason || 'No response received.'}${d.fir_reference ? ` · FIR ref: ${d.fir_reference}` : ''}`
          : `Response due: ${d.response_due_at || '—'}`)}</p>
      </div>`;
    }

    if (!d.penalty_required) {
      return '<div class="ams-inc-finance-card"><strong>No employee penalty</strong><p>No penalty was imposed in the investigation decision.</p></div>';
    }
    return `<div class="ams-inc-finance-card is-${d.penalty_status === 'collected' ? 'confirmed' : d.penalty_status === 'waived' ? 'confirmed' : 'pending'}">
      <strong>INR ${esc(Number(d.penalty_amount || 0).toFixed(2))} · ${esc(label(d.penalty_status || 'pending'))}</strong>
      <p>${esc(d.penalty_reference ? `Reference: ${d.penalty_reference}` : (d.penalty_note || 'Penalty must be collected or waived before incident resolution.'))}</p>
    </div>`;
  }

  function renderAbscondingAssets(d) {
    const assets = d.absconding_assets || [];
    if (!assets.length) return '<p class="ams-inc-note">No asset snapshot is available.</p>';
    return assets.map((asset) => `<div class="ams-inc-linked-card">
      <div><strong>${esc(asset.asset_name || asset.asset_id)}</strong><small>${esc(asset.asset_id || '')} · ${esc(label(asset.lifecycle_status || 'assigned'))}</small></div>
      <span class="ams-inc-status is-action_required">Not returned</span>
    </div>`).join('');
  }

  function renderDetail(row) {
    current = row;
    const d = row.details || {};
    const absconding = row.incident_type === 'absconding';
    $('ams-inc-detail-title').textContent = `${row.ticket_no} · ${row.incident_type_label}`;
    $('ams-inc-detail-subtitle').textContent = absconding
      ? `${row.employee_name || d.employee_name || 'Employee'} · ${row.status_label}`
      : `${row.asset_name || row.asset_id} · ${row.status_label}`;

    if (absconding) {
      $('ams-inc-detail-body').innerHTML = `<div class="ams-inc-detail-grid">
        <section class="ams-inc-panel">
          <header><h3>Absconding case</h3>${statusBadge(row.status, row.status_label)}</header>
          ${defs([
            ['Employee', row.employee_name || d.employee_name],
            ['Employee code', row.employee_code || d.employee_code],
            ['Department', d.department_name],
            ['Physical assets pending', (d.absconding_assets || []).length],
            ['Response period', `${d.response_duration_days || '—'} days`],
            ['Response due', d.response_due_at || '—'],
            ['Created by', d.reported_by_name],
            ['FIR status', d.fir_required ? 'FIR Required' : 'Not yet required'],
          ])}
          <p class="ams-inc-note">${esc(d.description || row.reason || '')}</p>
        </section>
        <section class="ams-inc-panel"><header><h3>Escalation</h3></header>${penaltyHtml(row)}</section>
        <section class="ams-inc-panel is-wide"><header><h3>Unreturned physical assets</h3></header>${renderAbscondingAssets(d)}</section>
        <section class="ams-inc-panel is-wide"><header><h3>Documents & evidence</h3></header>${documentsHtml(row)}</section>
        <section class="ams-inc-panel is-wide"><header><h3>Activity timeline</h3></header>${timelineHtml(row)}</section>
      </div>`;
    } else {
      $('ams-inc-detail-body').innerHTML = `<div class="ams-inc-detail-grid">
        <section class="ams-inc-panel">
          <header><h3>Incident summary</h3>${statusBadge(row.status, row.status_label)}</header>
          ${defs([
            ['Asset', `${row.asset_name || '—'} (${row.asset_id || '—'})`],
            ['Type', row.incident_type_label],
            ['Severity', label(row.severity)],
            ['Incident date', (d.incident_at || '—').replace('T', ' ')],
            ['Location', d.incident_location],
            ['Reported by', d.reported_by_name],
            ['Employee', row.employee_name || d.current_assignment?.display_name],
            ['Department', d.department_name],
          ])}
          <p class="ams-inc-note">${esc(d.description || row.reason || '')}</p>
        </section>

        <section class="ams-inc-panel">
          <header><h3>Investigation decision</h3></header>
          ${defs([
            ['Findings', d.investigation_findings],
            ['Employee negligence', d.employee_negligence ? 'Yes' : 'No'],
            ['Decision', d.resolution_label || label(d.resolution_action)],
            ['Decision reason', d.decision_reason],
          ])}
        </section>

        <section class="ams-inc-panel"><header><h3>Employee penalty</h3></header>${penaltyHtml(row)}</section>
        <section class="ams-inc-panel"><header><h3>${row.incident_type === 'damage' ? 'Repair workflow' : 'Loss action'}</h3></header>${linkedHtml(row)}</section>
        <section class="ams-inc-panel is-wide"><header><h3>Documents & evidence</h3></header>${documentsHtml(row)}</section>
        <section class="ams-inc-panel is-wide"><header><h3>Activity timeline</h3></header>${timelineHtml(row)}</section>
      </div>`;
    }

    renderActions(row);
    bindDetail(row);
    api.icons();
  }

  async function openDetail(id) {
    try {
      const row = await api.get(`incidents/${id}`);
      renderDetail(row);
      openDialog($('ams-inc-detail-dialog'));
    } catch (error) {
      api.toast(error.message || 'Unable to load incident.', true);
    }
  }

  const linkedRepairDone = (row) => {
    const status = String(row?.linked?.repair?.status || '').toLowerCase();
    return ['completed', 'closed', 'repair_completed', 'finance_completed'].includes(status);
  };

  function resolutionReady(row) {
    const d = row.details || {};
    const penaltyReady = !d.penalty_required || ['collected', 'waived'].includes(String(d.penalty_status || '').toLowerCase());
    if (!penaltyReady) return false;
    if (row.incident_type === 'damage') return linkedRepairDone(row);
    if (row.incident_type === 'loss') return !!d.loss_unregistered_at;
    if (row.incident_type === 'absconding') return !!d.fir_required;
    return false;
  }

  function waitNote(row) {
    const d = row.details || {};
    if (d.penalty_required && !['collected', 'waived'].includes(String(d.penalty_status || '').toLowerCase())) {
      return 'Record the employee penalty as Collected or Waived before resolving.';
    }
    if (row.incident_type === 'damage' && !linkedRepairDone(row)) {
      return d.linked_repair_no
        ? `Complete ${d.linked_repair_no} in Repairs & Renewals before resolving.`
        : 'Send the Damage case to Repairs & Renewals and complete the repair.';
    }
    if (row.incident_type === 'loss' && !d.loss_unregistered_at) {
      return 'Confirm the Loss and unregister the physical asset before resolving.';
    }
    if (row.incident_type === 'absconding' && !d.fir_required) {
      return row.is_overdue
        ? 'The response period has expired. Mark FIR Required to continue.'
        : `Wait until the response deadline (${d.response_due_at || '—'}) before FIR escalation.`;
    }
    return '';
  }

  const actionLabels = {
    edit: ['Edit report', 'pencil'],
    report: ['Send to Admin', 'send'],
    start_review: ['Start review', 'clipboard-check'],
    start_investigation: ['Start investigation', 'search'],
    resume_investigation: ['Resume investigation', 'search'],
    request_information: ['Request information', 'message-square-more'],
    submit_information: ['Submit information', 'send'],
    record_decision: ['Record investigation decision', 'gavel'],
    create_repair: ['Send to Repairs & Renewals', 'wrench'],
    confirm_loss: ['Confirm loss & unregister', 'badge-x'],
    record_penalty: ['Record penalty', 'indian-rupee'],
    mark_fir_required: ['Mark FIR Required', 'shield-alert'],
    resolve: ['Mark resolved', 'circle-check-big'],
    close: ['Close incident', 'lock'],
    reopen: ['Reopen', 'rotate-ccw'],
    reject: ['Reject', 'circle-x'],
    cancel: ['Cancel', 'ban'],
  };

  function renderActions(row) {
    const container = $('ams-inc-detail-actions');
    let actions = (row.available_actions || []).filter((action) => action !== 'upload_document');
    if (actions.includes('resolve') && !resolutionReady(row)) {
      actions = actions.filter((action) => action !== 'resolve');
    }

    const note = waitNote(row);
    container.innerHTML = (actions.length ? actions.map((action) => {
      const config = actionLabels[action] || [label(action), 'arrow-right'];
      const cls = ['reject', 'cancel'].includes(action)
        ? 'ams-btn-danger'
        : ['record_decision', 'confirm_loss', 'record_penalty', 'mark_fir_required', 'resolve', 'close'].includes(action)
          ? 'ams-btn-primary'
          : 'ams-btn-secondary';
      return `<button type="button" class="ams-btn ${cls}" data-inc-action="${esc(action)}">${icon(config[1])}${esc(config[0])}</button>`;
    }).join('') : '<span class="ams-inc-note">No workflow actions are available at this stage.</span>')
      + (note ? `<span class="ams-inc-note">${esc(note)}</span>` : '');

    container.querySelectorAll('[data-inc-action]').forEach((button) =>
      button.addEventListener('click', () => handleAction(button.dataset.incAction, row))
    );
  }

  function bindDetail(row) {
    document.querySelectorAll('[data-inc-open-workflow]').forEach((button) => button.addEventListener('click', () => {
      const page = button.dataset.incOpenWorkflow;
      if (!page) return;
      if (page === 'renewal-and-repairs') {
        try { sessionStorage.setItem('ams_rr_prefer_tab', 'physical'); } catch (e) {}
      }
      closeDialog($('ams-inc-detail-dialog'));
      if (typeof api.loadPage === 'function') api.loadPage(page);
      else document.querySelector(`[data-page="${page}"]`)?.click();
    }));

    $('ams-inc-detail-upload')?.addEventListener('click', async () => {
      const input = $('ams-inc-detail-files');
      if (!input?.files.length) return api.toast('Select at least one file.', true);
      try {
        await uploadFiles(row.id, input.files, $('ams-inc-detail-doc-type')?.value || 'evidence', 'Incident evidence');
        api.toast('Evidence uploaded.');
        renderDetail(await api.get(`incidents/${row.id}`));
        await loadRows();
      } catch (error) {
        api.toast(error.message || 'Upload failed.', true, { long: true });
      }
    });

    document.querySelectorAll('[data-inc-preview]').forEach((button) =>
      button.addEventListener('click', () => previewDocument(button.dataset.incPreview, button.dataset.incPreviewName))
    );
  }

  function decisionFields(row) {
    const d = row.details || {};
    if (row.incident_type === 'damage') {
      return `<div class="full ams-inc-note"><strong>Damage:</strong> after this decision, send the asset to the existing Repairs & Renewals workflow. If employee negligence is confirmed, enter the penalty amount.</div>
        <input type="hidden" name="resolution_action" value="repair">
        <label class="ams-check full"><input type="checkbox" name="employee_negligence" value="1" ${d.employee_negligence ? 'checked' : ''}>Damage caused by employee negligence</label>
        <label><span>Penalty amount (INR)</span><input type="number" min="0" step="0.01" name="penalty_amount" value="${esc(d.penalty_amount || 0)}"></label>
        <label><span>Action</span><input type="text" value="Send to Repairs & Renewals" disabled></label>
        <label class="full"><span>Investigation findings *</span><textarea name="investigation_findings" rows="3" required>${esc(d.investigation_findings || '')}</textarea></label>
        <label class="full"><span>Decision reason *</span><textarea name="decision_reason" rows="3" required>${esc(d.decision_reason || '')}</textarea></label>`;
    }

    return `<div class="full ams-inc-note"><strong>Loss:</strong> confirm the loss after investigation. The physical asset will be logically unregistered, its active assignment will end as Lost, and it cannot be assigned again.</div>
      <input type="hidden" name="resolution_action" value="unregister_loss">
      <label class="ams-check full"><input type="checkbox" name="employee_negligence" value="1" checked>Employee penalty applicable</label>
      <label><span>Penalty amount (INR) *</span><input type="number" min="0.01" step="0.01" name="penalty_amount" required value="${esc(d.penalty_amount || '')}"></label>
      <label><span>Action</span><input type="text" value="Confirm Loss & Unregister Asset" disabled></label>
      <label class="full"><span>Investigation findings *</span><textarea name="investigation_findings" rows="3" required>${esc(d.investigation_findings || '')}</textarea></label>
      <label class="full"><span>Decision reason *</span><textarea name="decision_reason" rows="3" required>${esc(d.decision_reason || '')}</textarea></label>`;
  }

  function actionFields(action, row) {
    const note = (title, required = false, name = 'note') =>
      `<label class="full"><span>${esc(title)}${required ? ' *' : ''}</span><textarea name="${name}" rows="3" ${required ? 'required' : ''}></textarea></label>`;

    if (action === 'record_decision') return decisionFields(row);
    if (action === 'request_information') return note('Information required', true);
    if (action === 'submit_information') return note('Additional information', true, 'additional_information');
    if (action === 'reject') return note('Rejection reason', true);
    if (action === 'cancel') return note('Cancellation reason', true);
    if (action === 'reopen') return note('Reason for reopening', true);
    if (action === 'create_repair') {
      return `<div class="full ams-inc-note">This creates a normal Physical Repair in <strong>Repairs & Renewals</strong>. Warranty/Paid Service, vendor, receipt, payment and completion remain there.</div>${note('Repair problem / work required', true, 'repair_reason')}`;
    }
    if (action === 'confirm_loss') {
      return `<div class="full ams-inc-note">This ends the active assignment as <strong>Lost</strong>, sets registration status to <strong>Unregistered</strong>, lifecycle to <strong>Lost</strong>, and updates AssetsTag through the existing outbox.</div>${note('Loss confirmation note', true)}`;
    }
    if (action === 'record_penalty') {
      const d = row.details || {};
      return `<label><span>Penalty amount (INR) *</span><input type="number" min="0.01" step="0.01" name="penalty_amount" required value="${esc(d.penalty_amount || '')}"></label>
        <label><span>Status *</span><select name="penalty_status" required><option value="collected">Collected</option><option value="waived">Waived</option></select></label>
        <label><span>Receipt / reference</span><input type="text" name="penalty_reference" maxlength="180" value="${esc(d.penalty_reference || '')}"></label>
        ${note('Penalty note / waiver reason', false, 'penalty_note')}`;
    }
    if (action === 'mark_fir_required') {
      return `${note('Why FIR is required', true, 'fir_reason')}
        <label><span>Police station</span><input type="text" name="police_station" maxlength="180"></label>
        <label><span>FIR / complaint reference</span><input type="text" name="fir_reference" maxlength="180"></label>`;
    }
    if (action === 'resolve') return note('Resolution summary', true, 'resolution_summary');
    if (action === 'close') return note('Final closure remarks', true, 'final_remarks');
    if (['start_review', 'start_investigation', 'resume_investigation'].includes(action)) return note('Audit note');
    return '<p class="ams-inc-note full">Confirm this workflow action.</p>';
  }

  function actionDescription(action) {
    const descriptions = {
      start_review: 'Admin validates the submitted report and current asset custody.',
      start_investigation: 'Begin investigation. Keep the incident open while facts and responsibility are checked.',
      record_decision: 'Record investigation findings, employee negligence and any penalty.',
      create_repair: 'Create the linked Repair. The existing Repairs & Renewals workflow handles the repair from here.',
      confirm_loss: 'Confirm the physical asset as lost and remove it from active registration/custody without deleting audit history.',
      record_penalty: 'Record whether the employee penalty was collected or waived.',
      mark_fir_required: 'The response period has expired. Record that FIR / police escalation is required.',
      resolve: 'Mark the operational incident resolved after all required actions are complete.',
      close: 'Close and lock the incident history.',
    };
    return descriptions[action] || 'This action will be recorded in the incident timeline.';
  }

  function handleAction(action, row) {
    if (action === 'edit' || action === 'report') return openRequest(row);
    $('ams-inc-action-code').value = action;
    $('ams-inc-action-id').value = String(row.id);
    $('ams-inc-action-title').textContent = actionLabels[action]?.[0] || label(action);
    $('ams-inc-action-description').textContent = actionDescription(action);
    $('ams-inc-action-fields').innerHTML = actionFields(action, row);
    openDialog($('ams-inc-action-dialog'));
  }

  async function performAction(action, row, payload) {
    try {
      const updated = await api.post(`incidents/${row.id}/action`, { action, ...payload });
      api.toast('Incident workflow updated.');
      closeDialog($('ams-inc-action-dialog'));
      renderDetail(updated);
      await loadRows();
    } catch (error) {
      api.toast(error.message || 'Unable to update incident.', true, { long: true });
    }
  }

  async function previewDocument(url, name) {
    $('ams-inc-preview-title').textContent = name || 'Document';
    const ext = String(name || '').split('.').pop().toLowerCase();
    const body = $('ams-inc-preview-body');
    if (['png', 'jpg', 'jpeg', 'webp'].includes(ext)) {
      body.innerHTML = `<img src="${esc(url)}" alt="${esc(name || 'Incident evidence')}">`;
    } else if (ext === 'pdf') {
      body.innerHTML = `<iframe src="${esc(url)}" title="${esc(name || 'Incident document')}"></iframe>`;
    } else {
      body.innerHTML = `<div class="ams-inc-preview-fallback">${icon('file-text')}<p>This file opens in a separate tab.</p><a class="ams-btn ams-btn-primary" href="${esc(url)}" target="_blank" rel="noopener">Open document</a></div>`;
    }
    openDialog($('ams-inc-preview-dialog'));
  }

  function resetFilters() {
    ['ams-inc-search', 'ams-inc-status', 'ams-inc-type', 'ams-inc-severity'].forEach((id) => { if ($(id)) $(id).value = ''; });
    if ($('ams-inc-overdue')) $('ams-inc-overdue').checked = false;
    loadRows().catch((error) => api.toast(error.message, true));
  }

  function bind() {
    $('ams-inc-create')?.addEventListener('click', () => openRequest(null));
    $('ams-inc-create-absconding')?.addEventListener('click', openAbsconding);
    $('ams-inc-refresh')?.addEventListener('click', () => loadRows().catch((error) => api.toast(error.message, true)));
    $('ams-inc-reset')?.addEventListener('click', resetFilters);
    $('ams-inc-asset')?.addEventListener('change', updateAssetContext);
    $('ams-inc-incident-type')?.addEventListener('change', toggleLossFields);
    $('ams-inc-absconding-employee')?.addEventListener('change', updateAbscondingContext);

    ['ams-inc-status', 'ams-inc-type', 'ams-inc-severity', 'ams-inc-overdue'].forEach((id) =>
      $(id)?.addEventListener('change', () => loadRows().catch((error) => api.toast(error.message, true)))
    );
    $('ams-inc-search')?.addEventListener('input', () => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => loadRows().catch((error) => api.toast(error.message, true)), 250);
    });

    document.querySelectorAll('[data-inc-close]').forEach((button) =>
      button.addEventListener('click', () => closeDialog(button.closest('dialog')))
    );

    $('ams-inc-request-form')?.addEventListener('submit', async (event) => {
      event.preventDefault();
      const form = event.currentTarget;
      const payload = formPayload(form);
      const id = Number($('ams-inc-request-id').value || 0);
      // Disabled fields are omitted from FormData. Preserve the immutable asset
      // id when staff/admin is replying to an information request or editing a draft.
      if (id && !payload.asset_id && $('ams-inc-asset')?.value) payload.asset_id = $('ams-inc-asset').value;
      try {
        const saved = await api.post(id ? `incidents/${id}/report` : 'incidents/report', payload);
        const files = $('ams-inc-request-files')?.files;
        if (files?.length) await uploadFiles(saved.id, files, 'evidence', 'Initial incident evidence');
        api.toast('Incident sent to Asset Admin.');
        closeDialog($('ams-inc-request-dialog'));
        await loadRows();
        await openDetail(saved.id);
      } catch (error) {
        api.toast(error.message || 'Unable to report incident.', true, { long: true });
      }
    });

    $('ams-inc-absconding-form')?.addEventListener('submit', async (event) => {
      event.preventDefault();
      const form = event.currentTarget;
      try {
        const saved = await api.post('incidents/report', formPayload(form));
        const files = $('ams-inc-absconding-files')?.files;
        if (files?.length) await uploadFiles(saved.id, files, 'evidence', 'Absconding case evidence');
        api.toast('Absconding case created.');
        closeDialog($('ams-inc-absconding-dialog'));
        await loadRows();
        await openDetail(saved.id);
      } catch (error) {
        api.toast(error.message || 'Unable to create absconding case.', true, { long: true });
      }
    });

    $('ams-inc-action-form')?.addEventListener('submit', (event) => {
      event.preventDefault();
      const action = $('ams-inc-action-code').value;
      const payload = {};
      new FormData(event.currentTarget).forEach((value, key) => { payload[key] = value; });
      event.currentTarget.querySelectorAll('input[type="checkbox"][name]').forEach((box) => { payload[box.name] = box.checked ? 1 : 0; });
      performAction(action, current, payload);
    });
  }

  async function init(sharedApi) {
    api = sharedApi;
    const root = $('ams-inc-root');
    if (!root || root.dataset.bound === '1') return;
    root.dataset.bound = '1';

    try {
      meta = await api.get('incidents/meta');

      // The entry point remains visible for employees even if the asset list is
      // currently empty. Server-side assignment scope remains authoritative.
      // Anyone who can open the Damage & Loss workspace gets the report entry
      // point. Asset ownership/scope is enforced by the server when submitted.
      const reportButton = $('ams-inc-create');
      if (reportButton) reportButton.hidden = false;

      const absButton = $('ams-inc-create-absconding');
      if (absButton) absButton.hidden = !(meta?.permissions?.can_create_absconding === true || meta?.permissions?.can_create_absconding === 1);

      populateFilters();
      populateAbscondingEmployees();
      bind();
      await loadRows();
      api.icons();
    } catch (error) {
      api.toast(error.message || 'Unable to initialize incidents.', true, { long: true });
      if ($('ams-inc-rows')) $('ams-inc-rows').innerHTML = `<tr><td colspan="6" class="ams-empty">${esc(error.message || 'Unable to load incidents.')}</td></tr>`;
    }
  }

  window.AMSIncidents = { init };
})();