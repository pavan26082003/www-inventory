/** Asset Disposal workspace — physical and digital production workflow. */
(function () {
  'use strict';

  let api = null;
  let root = null;
  let meta = { assets: [], statuses: [], physical_methods: [], digital_methods: [], conditions: [] };
  let rows = [];
  let current = null;
  let searchTimer = null;
  let listMode = 'active';
  const terminalStatuses = new Set(['completed', 'rejected', 'cancelled', 'closed']);

  const $ = (id) => document.getElementById(id);
  const esc = (value) => String(value == null ? '' : value).replace(/[&<>'"]/g, (char) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;',
  }[char]));
  const hasFinance = () => {
    const rootEl = document.getElementById('ams-disposal-root');
    if (rootEl && rootEl.dataset.amsHasFinance != null) return rootEl.dataset.amsHasFinance !== '0';
    return !(window.AMS && window.AMS.hasFinance === false);
  };
  const finLabel = (withFin, withoutFin) => (hasFinance() ? withFin : withoutFin);
  const financeUnknown = () => root?.dataset.financeState === 'unknown' || !!window.AMS?.financeUnknown;
  const label = (value) => (window.AMSStatus && typeof window.AMSStatus.label === 'function')
    ? window.AMSStatus.label(value)
    : String(value || '—').replace(/_/g, ' ').replace(/\b\w/g, (char) => char.toUpperCase());
  const money = (value, currency) => {
    const amount = Number(value || 0);
    try { return new Intl.NumberFormat('en-IN', { style: 'currency', currency: currency || 'INR', maximumFractionDigits: 2 }).format(amount); }
    catch (e) { return `${currency || 'INR'} ${amount.toFixed(2)}`; }
  };
  const dateTime = (value) => {
    if (!value) return '—';
    const normalized = String(value).replace(' ', 'T');
    const date = new Date(normalized);
    return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleString('en-IN', { dateStyle: 'medium', timeStyle: 'short' });
  };
  const localToday = () => {
    const date = new Date();
    date.setMinutes(date.getMinutes() - date.getTimezoneOffset());
    return date.toISOString().slice(0, 10);
  };
  const showDialog = (dialog) => {
    if (!dialog) return;
    const openIt = () => {
      if (dialog.open) return;
      if (typeof dialog.showModal === 'function') dialog.showModal();
      else dialog.setAttribute('open', 'open');
    };
    try {
      openIt();
    } catch (err) {
      // Older engines throw InvalidStateError when a second modal is opened.
      document.querySelectorAll('dialog[open]').forEach((open) => {
        if (open !== dialog) closeDialog(open);
      });
      try { openIt(); }
      catch (retryErr) { dialog.setAttribute('open', 'open'); }
    }
  };
  const closeDialog = (dialog) => {
    if (!dialog) return;
    if (typeof dialog.close === 'function') {
      if (dialog.open) dialog.close();
    } else dialog.removeAttribute('open');
  };
  const displayText = (value) => {
    const text = String(value == null ? '' : value).trim();
    if (!text || /^select department/i.test(text)) return '';
    return text;
  };
  const assignedCustody = (row) => {
    const assignment = row && row.details ? row.details.current_assignment : null;
    return !!(assignment && Number(assignment.assignment_id || 0) > 0);
  };
  const partyRequired = (method) => ['sell', 'donate', 'return_to_vendor', 'recycle', 'scrap'].includes(String(method || ''));
  const showExecuteError = (messages) => {
    const box = $('ams-dsp-execute-error');
    if (!box) return;
    const list = (Array.isArray(messages) ? messages : [messages]).filter(Boolean);
    if (!list.length) {
      box.hidden = true;
      box.textContent = '';
      return;
    }
    box.hidden = false;
    box.textContent = list.join(' ');
  };

  function icon(name) {
    return `<span data-icon="${esc(name)}"></span>`;
  }

  function statusBadge(status, text) {
    return `<span class="ams-dsp-status is-${esc(status)}">${esc(text || label(status))}</span>`;
  }

  function financeBadge(row) {
    const status = String(row.finance_status || (row.finance_required ? 'not_sent' : 'not_required'));
    const text = row.finance_required
      ? ((window.AMSStatus && typeof window.AMSStatus.financeLabel === 'function')
        ? window.AMSStatus.financeLabel(status, hasFinance())
        : label(status))
      : 'Not Required';
    const name = status === 'confirmed' ? 'circle-check' : status === 'rejected' || status === 'error' ? 'circle-x' : status === 'not_required' ? 'minus-circle' : 'landmark';
    return `<span class="ams-dsp-finance is-${esc(status)}">${icon(name)}${esc(text)}</span>`;
  }

  function queryString() {
    const params = new URLSearchParams();
    const values = {
      search: $('ams-dsp-search') && $('ams-dsp-search').value.trim(),
      status: $('ams-dsp-status') && $('ams-dsp-status').value,
      asset_nature: $('ams-dsp-nature') && $('ams-dsp-nature').value,
      method: $('ams-dsp-method') && $('ams-dsp-method').value,
      date_from: $('ams-dsp-date-from') && $('ams-dsp-date-from').value,
      date_to: $('ams-dsp-date-to') && $('ams-dsp-date-to').value,
    };
    Object.keys(values).forEach((key) => { if (values[key]) params.set(key, values[key]); });
    const query = params.toString();
    return query ? `?${query}` : '';
  }

  function populateMeta() {
    const status = $('ams-dsp-status');
    if (status) {
      const selectedStatus = status.value;
      status.innerHTML = '<option value="">All statuses</option>' + (meta.statuses || []).map((value) => `<option value="${esc(value)}">${esc(label(value))}</option>`).join('');
      if ((meta.statuses || []).includes(selectedStatus)) status.value = selectedStatus;
    }
    const method = $('ams-dsp-method');
    const methods = Array.from(new Set([].concat(meta.physical_methods || [], meta.digital_methods || [])));
    if (method) {
      const selectedMethod = method.value;
      method.innerHTML = '<option value="">All methods</option>' + methods.map((value) => `<option value="${esc(value)}">${esc(label(value))}</option>`).join('');
      if (methods.includes(selectedMethod)) method.value = selectedMethod;
    }
    const condition = $('ams-dsp-condition');
    if (condition) condition.innerHTML = '<option value="">Select condition</option>' + (meta.conditions || []).map((value) => `<option value="${esc(value)}">${esc(label(value))}</option>`).join('');
    populateAssetOptions();
  }

  function populateAssetOptions(selected) {
    const select = $('ams-dsp-asset');
    if (!select) return;
    const options = (meta.assets || []).map((asset) => {
      const disabled = asset.has_active_disposal && asset.asset_id !== selected;
      const suffix = disabled ? ` — Active ${asset.active_disposal_no || 'disposal'}` : '';
      return `<option value="${esc(asset.asset_id)}" ${asset.asset_id === selected ? 'selected' : ''} ${disabled ? 'disabled' : ''}>${esc(asset.asset_id)} · ${esc(asset.asset_name)} (${esc(label(asset.asset_nature))})${esc(suffix)}</option>`;
    });
    select.innerHTML = '<option value="">Select an asset</option>' + options.join('');
  }

  function selectedAsset() {
    const value = $('ams-dsp-asset') ? $('ams-dsp-asset').value : '';
    return (meta.assets || []).find((asset) => String(asset.asset_id) === String(value)) || null;
  }

  function updateAssetContext() {
    const asset = selectedAsset();
    const context = $('ams-dsp-asset-context');
    const methodSelect = $('ams-dsp-request-method');
    if (!context || !methodSelect) return;
    if (!asset) {
      context.innerHTML = `${icon('info')}<p>Select an asset to view its current assignee or department and valid disposal methods.</p>`;
      methodSelect.innerHTML = '<option value="">Select method</option>';
      api.icons();
      return;
    }
    const custody = asset.current_assignee || {};
    const holder = custody.display_name || custody.department_name || 'Available asset pool';
    const location = custody.location_name || asset.department_name || 'No location recorded';
    context.innerHTML = `${icon(asset.asset_nature === 'digital' ? 'key-round' : 'package')}<p><strong>${esc(asset.asset_name)} · ${esc(asset.asset_id)}</strong><br>${esc(label(asset.asset_nature))} · Current custody: ${esc(holder)} · ${esc(location)}</p>`;
    const methods = asset.asset_nature === 'digital' ? meta.digital_methods : meta.physical_methods;
    const previous = methodSelect.value;
    methodSelect.innerHTML = '<option value="">Select method</option>' + (methods || []).map((value) => `<option value="${esc(value)}">${esc(label(value))}</option>`).join('');
    if ((methods || []).includes(previous)) methodSelect.value = previous;
    api.icons();
  }

  async function loadMeta() {
    meta = await api.get('disposals/meta');
    populateMeta();
  }

  async function loadRows() {
    const body = $('ams-dsp-rows');
    if (body) body.innerHTML = '<tr><td colspan="7"><div class="ams-dsp-loading">Loading disposal records…</div></td></tr>';
    const data = await api.get(`disposals${queryString()}`);
    rows = data.rows || [];
    renderSummary(data.summary || {});
    renderRows();
  }

  function renderSummary(summary) {
    const set = (id, value) => { const node = $(id); if (node) node.textContent = String(value || 0); };
    set('ams-dsp-kpi-review', Number(summary.submitted || 0) + Number(summary.under_review || 0));
    set('ams-dsp-kpi-approved', summary.approved);
    set('ams-dsp-kpi-progress', summary.disposal_in_progress);
    set('ams-dsp-kpi-finance', summary.finance_pending);
    set('ams-dsp-kpi-completed', summary.completed);
    set('ams-dsp-tab-active-count', rows.filter((row) => !terminalStatuses.has(String(row.status || ''))).length);
    set('ams-dsp-tab-history-count', rows.filter((row) => terminalStatuses.has(String(row.status || ''))).length);
  }

  function setListMode(mode) {
    listMode = mode === 'history' ? 'history' : 'active';
    document.querySelectorAll('[data-dsp-view]').forEach((button) => {
      const active = button.dataset.dspView === listMode;
      button.classList.toggle('is-active', active);
      button.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    renderRows();
  }

  function custodyText(row) {
    const assignment = row.details && row.details.current_assignment ? row.details.current_assignment : {};
    return {
      primary: assignment.display_name || assignment.department_name || row.employee_name || row.department_name || 'Available asset pool',
      secondary: assignment.employee_code || assignment.location_name || row.department_name || '—',
    };
  }

  function renderRows() {
    const body = $('ams-dsp-rows');
    const count = $('ams-dsp-count');
    const visibleRows = rows.filter((row) => {
      const terminal = terminalStatuses.has(String(row.status || ''));
      return listMode === 'history' ? terminal : !terminal;
    });
    if (count) count.textContent = `${visibleRows.length} ${listMode === 'history' ? 'history' : 'active'} record${visibleRows.length === 1 ? '' : 's'}`;
    if (!body) return;
    if (!visibleRows.length) {
      body.innerHTML = `<tr><td colspan="7" class="ams-empty">${listMode === 'history' ? 'No completed, rejected or cancelled disposal records match the selected filters.' : 'No active disposal records match the selected filters.'}</td></tr>`;
      return;
    }
    body.innerHTML = visibleRows.map((row) => {
      const custody = custodyText(row);
      const method = row.method_label || label(row.details && row.details.disposal_method);
      return `<tr class="ams-dsp-record-row" data-disposal-id="${Number(row.id)}" tabindex="0">
        <td class="ams-dsp-request-cell" data-label="Request"><strong>${esc(row.ticket_no)}</strong><small>${esc(dateTime(row.created_at))}</small></td>
        <td class="ams-dsp-asset-cell" data-label="Asset / Custody"><strong title="${esc(row.asset_name)}">${esc(row.asset_name)}</strong><small title="${esc(row.asset_id)}">${esc(row.asset_id)} · ${esc(label(row.asset_nature))}</small><small class="ams-dsp-custody-line">${esc(custody.primary)}${custody.secondary && custody.secondary !== '—' ? ` · ${esc(custody.secondary)}` : ''}</small></td>
        <td class="ams-dsp-method" data-label="Method"><strong>${esc(method)}</strong><small>${esc(label(row.asset_condition))}</small></td>
        <td data-label="Status">${statusBadge(row.status, row.status_label)}</td>
        <td data-label="${hasFinance() ? 'Finance' : 'Accounting'}">${financeBadge(row)}</td>
        <td class="ams-dsp-updated-cell" data-label="Updated">${esc(dateTime(row.updated_at))}</td>
        <td data-label=""><div class="ams-dsp-row-actions"><button type="button" class="ams-dsp-icon-btn" data-open-disposal="${Number(row.id)}" aria-label="Open disposal"><span data-icon="chevron-right"></span></button></div></td>
      </tr>`;
    }).join('');
    body.querySelectorAll('tr[data-disposal-id]').forEach((row) => {
      row.addEventListener('click', (event) => {
        if (event.target.closest('button, a')) return;
        openDetail(Number(row.dataset.disposalId));
      });
      row.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); openDetail(Number(row.dataset.disposalId)); }
      });
    });
    body.querySelectorAll('[data-open-disposal]').forEach((button) => button.addEventListener('click', () => openDetail(Number(button.dataset.openDisposal))));
    api.icons();
  }

  async function openDetail(id) {
    const dialog = $('ams-dsp-detail');
    const body = $('ams-dsp-detail-body');
    if (!dialog || !body) return;
    body.innerHTML = '<div class="ams-dsp-loading">Loading disposal details…</div>';
    showDialog(dialog);
    try {
      current = await api.get(`disposals/${id}`);
      renderDetail(current);
    } catch (error) {
      body.innerHTML = `<div class="ams-state"><h2>Unable to load disposal</h2><p>${esc(error.message)}</p></div>`;
      api.toast(error.message, true);
    }
  }

  function defs(items) {
    return `<dl class="ams-dsp-defs">${items.map((item) => `<div><dt>${esc(item[0])}</dt><dd>${item[1] == null || item[1] === '' ? '—' : esc(item[1])}</dd></div>`).join('')}</dl>`;
  }

  function renderEligibility(row) {
    const eligibility = row.eligibility || { eligible_for_approval: false, blockers: [] };
    if (eligibility.eligible_for_approval) return `<div class="ams-dsp-eligibility"><div class="ams-dsp-eligibility-ok">${icon('shield-check')}All approval eligibility checks passed.</div></div>`;
    const blockers = eligibility.blockers || [];
    if (!blockers.length) return '<p class="ams-dsp-note">Eligibility is evaluated when the request enters review.</p>';
    return `<div class="ams-dsp-eligibility">${blockers.map((message) => `<div class="ams-dsp-blocker">${icon('circle-alert')}<span>${esc(message)}</span></div>`).join('')}</div>`;
  }

  function renderDocuments(row) {
    const docs = row.documents || [];
    const list = docs.length ? docs.map((doc) => {
      const url = api.authUrl(doc.download_url || '');
      return `<article class="ams-dsp-doc">
        <span class="ams-dsp-doc-icon">${icon('file-text')}</span>
        <div><strong title="${esc(doc.file_name)}">${esc(doc.file_name)}</strong><small>${esc(label(doc.doc_type))} · ${esc(doc.uploaded_by_name || 'User')} · ${esc(dateTime(doc.created_at))}</small></div>
        <div class="ams-dsp-doc-actions"><button type="button" class="ams-dsp-icon-btn" data-preview-url="${esc(url)}" data-preview-name="${esc(doc.file_name)}" aria-label="Preview document">${icon('eye')}</button><a class="ams-dsp-icon-btn" href="${esc(url)}" target="_blank" rel="noopener" aria-label="Download document">${icon('download')}</a></div>
      </article>`;
    }).join('') : '<p class="ams-dsp-note">No supporting documents uploaded.</p>';
    const canUpload = !row.is_terminal;
    return `<div class="ams-dsp-docs">${list}</div>${canUpload ? `<div class="ams-dsp-upload"><label>Document type<select id="ams-dsp-detail-doc-type"><option value="other">Supporting proof</option><option value="receipt">Receipt</option><option value="invoice">Invoice</option></select></label><label>Files<input type="file" id="ams-dsp-detail-files" multiple accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx"></label><button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" id="ams-dsp-detail-upload">${icon('upload')}Upload</button></div>` : ''}`;
  }

  function renderTimeline(row) {
    const timeline = row.details && Array.isArray(row.details.timeline) ? row.details.timeline.slice().reverse() : [];
    if (!timeline.length) return '<p class="ams-dsp-note">No workflow history recorded.</p>';
    return `<ol class="ams-dsp-timeline">${timeline.map((entry) => `<li><strong>${esc(label(entry.status || entry.event))}</strong><small>${esc(entry.by || 'System')} · ${esc(dateTime(entry.at))}</small>${entry.note ? `<p>${esc(entry.note)}</p>` : ''}</li>`).join('')}</ol>`;
  }

  function renderFinance(row) {
    const details = row.details || {};
    const execution = details.execution || {};
    const required = !!row.finance_required;
    const status = row.finance_status || (required ? 'not_sent' : 'not_required');
    const className = status === 'confirmed' ? 'is-confirmed' : required ? 'is-required' : '';
    const reference = details.finance_request_no || 'Not created';
    let description = 'No accounting confirmation is required for this disposal.';
    if (!required && String(row.status) === 'approved') {
      const requested = String((row.details && row.details.disposal_method) || '');
      description = requested === 'sell'
        ? 'Accounting is decided when execution is recorded. A sale with proceeds will create an accounting step.'
        : 'Accounting is decided when execution is recorded. Proceeds, remaining book value, expense, or a write-off will create an accounting step.';
    }
    if (required && status === 'confirmed') {
      description = hasFinance()
        ? `Finance confirmed ${reference}. Disposal can now be completed.`
        : `Accounting was confirmed in Asset Management on the shared ERP record${reference !== 'Not created' ? ` ${reference}` : ''}. Disposal can now be completed.`;
    } else if (required) {
      description = hasFinance()
        ? `Finance confirmation is required. Request: ${reference}.`
        : `Accounting confirmation is required in Asset Management. Shared ERP request: ${reference}.`;
    }
    const amountBasis = Number(execution.disposal_expense || 0) > 0 && execution.amount_type === 'expense'
      ? execution.disposal_expense
      : Number(execution.disposal_amount || 0) > 0
        ? execution.disposal_amount
        : execution.book_value || 0;
    return `<div class="ams-dsp-finance-card ${className}"><strong>${required ? (hasFinance() ? 'Finance / accounting required' : 'Accounting confirmation required') : 'No accounting action required'}</strong><p>${esc(description)}</p>${required ? `<p>Accounting basis: ${esc(money(amountBasis, execution.currency || 'INR'))}${Number(execution.book_value || 0) > 0 ? ` · Book value ${esc(money(execution.book_value, execution.currency || 'INR'))}` : ''}</p>` : ''}</div>`;
  }

  function renderDetail(row) {
    const title = $('ams-dsp-detail-title');
    const subtitle = $('ams-dsp-detail-subtitle');
    if (title) title.textContent = `${row.ticket_no} · ${row.asset_name}`;
    if (subtitle) subtitle.textContent = `${row.asset_id} · ${label(row.asset_nature)} · ${row.status_label}`;
    const details = row.details || {};
    const assignment = details.current_assignment || {};
    const execution = details.execution || null;
    const requestInfo = defs([
      ['Asset condition', label(row.asset_condition)],
      ['Requested method', row.method_label || label(details.disposal_method)],
      ['Estimated value', money(row.estimated_value, 'INR')],
      ['Department', displayText(row.department_name) || displayText(assignment.department_name)],
      ['Current custody', assignment.display_name || displayText(assignment.department_name) || 'Available asset pool'],
      ['Location', assignment.location_name || '—'],
    ]);
    const executionInfo = execution ? defs([
      ['Disposal date', execution.disposal_date],
      ['Final method', label(execution.final_disposal_method)],
      ['Party', execution.party_name || 'Not applicable'],
      ['Party type', label(execution.party_type)],
      ['Reference', execution.reference_number],
      ['Amount type', label(execution.amount_type)],
      ['Book / remaining value', money(execution.book_value, execution.currency)],
      ['Disposal proceeds / refund', money(execution.disposal_amount, execution.currency)],
      ['Disposal expense', money(execution.disposal_expense, execution.currency)],
      ['Write-off', execution.accounting_write_off ? 'Required' : 'No'],
      ['Physical custody confirmed', execution.physical_custody_confirmed ? 'Yes' : 'Not applicable'],
      ['Digital action confirmed', execution.digital_access_confirmed ? 'Yes' : 'Not applicable'],
    ]) + `<p class="ams-dsp-note">${esc(execution.final_remarks || '')}</p>` : (String(row.status) === 'approved'
      ? '<p class="ams-dsp-note">This case is approved. Use Execute disposal to record the date, method, party, amounts, custody confirmation, and proof.</p>'
      : '<p class="ams-dsp-note">Execution details will be captured after approval.</p>');

    $('ams-dsp-detail-body').innerHTML = `<div class="ams-dsp-detail-grid">
      <section class="ams-dsp-panel is-wide"><header><h3>Case overview</h3>${statusBadge(row.status, row.status_label)}</header>${requestInfo}<p class="ams-dsp-note"><strong>Reason:</strong> ${esc(details.disposal_reason || row.reason || '—')}\n<strong>Remarks:</strong> ${esc(details.remarks || '—')}</p></section>
      <section class="ams-dsp-panel"><header><h3>Approval eligibility</h3><small>Validated server-side</small></header>${renderEligibility(row)}</section>
      <section class="ams-dsp-panel"><header><h3>${hasFinance() ? 'Finance / Accounting' : 'Accounting'}</h3><small>${esc(label(row.finance_status))}</small></header>${renderFinance(row)}</section>
      <section class="ams-dsp-panel is-wide"><header><h3>Disposal execution</h3><small>${execution ? 'Recorded' : 'Not started'}</small></header>${executionInfo}</section>
      <section class="ams-dsp-panel is-wide"><header><h3>Documents and evidence</h3><small>${(row.documents || []).length} file(s)</small></header>${renderDocuments(row)}</section>
      <section class="ams-dsp-panel is-wide"><header><h3>Approval timeline</h3><small>Immutable workflow history</small></header>${renderTimeline(row)}</section>
    </div>`;
    renderActions(row);
    bindDetailControls(row);
    api.icons();
  }

  const actionLabels = {
    edit: ['Edit draft', 'pencil'], submit: ['Submit', 'send'], start_review: ['Start review', 'search'], approve: ['Approve', 'check'],
    reject: ['Reject', 'x'], cancel: ['Cancel request', 'ban'], execute: ['Execute disposal', 'play'], send_finance: [finLabel('Send to Finance', 'Create accounting record'), 'landmark'],
    sync_finance: [finLabel('Refresh Finance', 'Refresh accounting'), 'refresh-cw'], confirm_finance: [finLabel('Confirm Finance', 'Confirm in Asset Management'), 'circle-check'], complete: ['Complete disposal', 'circle-check'], upload_document: ['Upload evidence', 'upload'],
  };

  function renderActions(row) {
    const container = $('ams-dsp-detail-actions');
    if (!container) return;
    const actions = (row.available_actions || []).filter((action) => action !== 'upload_document'
      && !(financeUnknown() && ['send_finance', 'sync_finance', 'confirm_finance'].includes(action)));
    if (!actions.length) {
      container.innerHTML = '<span class="ams-dsp-note">No actions are available in the current stage.</span>';
      return;
    }
    container.innerHTML = actions.map((action) => {
      const config = actionLabels[action] || [label(action), 'arrow-right'];
      const className = action === 'reject' || action === 'cancel' ? 'ams-btn-danger' : action === 'approve' || action === 'execute' || action === 'complete' ? 'ams-btn-primary' : 'ams-btn-secondary';
      return `<button type="button" class="ams-btn ${className}" data-disposal-action="${esc(action)}">${icon(config[1])}${esc(config[0])}</button>`;
    }).join('');
    container.querySelectorAll('[data-disposal-action]').forEach((button) => button.addEventListener('click', () => handleAction(button.dataset.disposalAction, row)));
  }

  function bindDetailControls(row) {
    const upload = $('ams-dsp-detail-upload');
    if (upload) upload.addEventListener('click', async () => {
      const input = $('ams-dsp-detail-files');
      const type = $('ams-dsp-detail-doc-type');
      if (!input || !input.files.length) return api.toast('Select at least one file.', true);
      await runBusy(upload, async () => {
        await uploadFiles(row.id, input.files, type ? type.value : 'other', 'Disposal supporting evidence');
        api.toast('Document uploaded.');
        current = await api.get(`disposals/${row.id}`);
        renderDetail(current);
        await loadRows();
      });
    });
    document.querySelectorAll('[data-preview-url]').forEach((button) => button.addEventListener('click', () => previewDocument(button.dataset.previewUrl, button.dataset.previewName)));
  }

  async function handleAction(action, row) {
    try {
      if (financeUnknown() && ['send_finance', 'sync_finance', 'confirm_finance'].includes(action)) {
        api.toast('Finance integration status could not be verified. Retry before continuing.', true);
        return;
      }
      if (action === 'edit') return openRequest(row);
      if (action === 'execute') return openExecute(row);
      if (action === 'upload_document') {
        const input = $('ams-dsp-detail-files');
        if (input) input.click();
        return;
      }
      openActionDialog(action, row);
    } catch (error) {
      api.toast(error.message || 'The action could not be started.', true);
    }
  }

  function actionConfig(action) {
    const configs = {
      submit: { title: 'Submit disposal request', description: 'The draft will move to Submitted and can no longer be edited.', required: false },
      start_review: { title: 'Start disposal review', description: 'Move this request to Under Review.', required: false },
      approve: { title: 'Approve disposal', description: 'Eligibility will be revalidated before approval.', required: false },
      reject: { title: 'Reject disposal', description: 'A rejection reason is required and will be retained in the audit history.', required: true },
      cancel: { title: 'Cancel disposal', description: 'A cancellation reason is required.', required: true },
      send_finance: { title: finLabel('Send to Finance', 'Create accounting record'), description: finLabel('Create an idempotent Finance handoff with the recorded disposal evidence.', 'Create the shared ERP accounting record so Asset Management can confirm it locally.'), required: false },
      sync_finance: { title: finLabel('Refresh Finance status', 'Refresh accounting status'), description: finLabel('Read the latest confirmation from the linked Finance request.', 'Read the latest state of the shared ERP accounting record.'), required: false, hideNote: true },
      confirm_finance: { title: finLabel('Confirm Finance handoff', 'Confirm in Asset Management'), description: finLabel('Finance must confirm the linked disposal accounting handoff before completion.', 'Confirm the disposal accounting inside Asset Management and update the same shared ERP request.'), required: false },
      complete: { title: 'Complete asset disposal', description: 'This permanently sets the asset to Disposed and blocks future lifecycle actions.', required: false },
    };
    return configs[action] || { title: label(action), description: 'Confirm this workflow action.', required: false };
  }

  function stackOverDetail(dialog, row) {
    if (!dialog) return;
    const detail = $('ams-dsp-detail');
    if (detail && detail.open && row && row.id) {
      dialog.dataset.reopenDetail = String(row.id);
      closeDialog(detail);
    } else {
      dialog.dataset.reopenDetail = '';
    }
  }

  function reopenDetailFrom(dialog) {
    const id = Number((dialog && dialog.dataset.reopenDetail) || 0);
    if (dialog) dialog.dataset.reopenDetail = '';
    if (id) openDetail(id).catch((error) => api.toast(error.message, true));
  }

  function openActionDialog(action, row) {
    const config = actionConfig(action);
    $('ams-dsp-action-code').value = action;
    $('ams-dsp-action-id').value = String(row.id);
    $('ams-dsp-action-title').textContent = config.title;
    $('ams-dsp-action-description').textContent = config.description;
    const note = $('ams-dsp-action-note');
    const noteLabel = note.closest('label');
    note.value = '';
    note.required = !!config.required;
    note.placeholder = config.required ? 'Required reason' : 'Optional audit note';
    noteLabel.hidden = !!config.hideNote;
    const confirm = $('ams-dsp-action-confirm');
    confirm.textContent = action === 'reject' ? 'Reject' : action === 'cancel' ? 'Cancel request' : action === 'complete' ? 'Complete disposal' : 'Confirm';
    confirm.className = `ams-btn ${action === 'reject' || action === 'cancel' ? 'ams-btn-danger' : 'ams-btn-primary'}`;
    stackOverDetail($('ams-dsp-action-dialog'), row);
    showDialog($('ams-dsp-action-dialog'));
  }

  async function performAction(action, id, note) {
    const paths = {
      submit: `disposals/${id}/submit`, start_review: `disposals/${id}/review`, approve: `disposals/${id}/approve`, reject: `disposals/${id}/reject`,
      cancel: `disposals/${id}/cancel`, send_finance: `disposals/${id}/finance/send`, sync_finance: `disposals/${id}/finance/sync`, confirm_finance: `disposals/${id}/finance/confirm`, complete: `disposals/${id}/complete`,
    };
    if (!paths[action]) throw new Error('Unknown disposal action.');
    const payload = action === 'reject' || action === 'cancel' ? { reason: note } : { remarks: note };
    return api.post(paths[action], payload);
  }

  function openRequest(row) {
    const form = $('ams-dsp-request-form');
    form.reset();
    const isEdit = !!row;
    $('ams-dsp-request-id').value = isEdit ? String(row.id) : '';
    $('ams-dsp-request-title').textContent = isEdit ? `Edit ${row.ticket_no}` : 'New disposal request';
    populateAssetOptions(isEdit ? row.asset_id : '');
    $('ams-dsp-asset').disabled = isEdit;
    if (isEdit) {
      const details = row.details || {};
      $('ams-dsp-asset').value = row.asset_id;
      form.elements.asset_condition.value = details.asset_condition || '';
      updateAssetContext();
      form.elements.disposal_method.value = details.disposal_method || '';
      form.elements.estimated_value.value = details.estimated_value || 0;
      form.elements.disposal_reason.value = details.disposal_reason || row.reason || '';
      form.elements.remarks.value = details.remarks || '';
    } else {
      updateAssetContext();
    }
    stackOverDetail($('ams-dsp-request-dialog'), row);
    showDialog($('ams-dsp-request-dialog'));
    api.icons();
  }

  function formPayload(form) {
    const output = {};
    Array.from(form.elements).forEach((element) => {
      if (!element.name || element.type === 'file' || element.name === 'intent' || element.name === 'id') return;
      if (element.type === 'checkbox') output[element.name] = element.checked ? 1 : 0;
      else output[element.name] = element.value;
    });
    return output;
  }

  async function uploadFiles(id, fileList, docType, notes) {
    const files = Array.from(fileList || []);
    for (const file of files) {
      const form = new FormData();
      form.append('file', file);
      form.append('doc_type', docType || 'other');
      form.append('notes', notes || '');
      await api.postForm(`disposals/${id}/documents`, form);
    }
  }

  function syncExecuteRequirements(row) {
    const form = $('ams-dsp-execute-form');
    if (!form || !row) return;
    const method = $('ams-dsp-final-method') ? $('ams-dsp-final-method').value : '';
    if (form.elements.party_name) form.elements.party_name.required = partyRequired(method);
    if (form.elements.disposal_amount) {
      form.elements.disposal_amount.required = method === 'sell';
      form.elements.disposal_amount.min = method === 'sell' ? '0.01' : '0';
    }
    if (form.elements.amount_type && method === 'sell' && (form.elements.amount_type.value === 'none' || form.elements.amount_type.value === '')) {
      form.elements.amount_type.value = 'sale';
    }
    const files = $('ams-dsp-execute-files');
    if (files) files.required = !(row.documents && row.documents.length);
    const physicalCheck = form.elements.physical_custody_confirmed;
    if (physicalCheck) physicalCheck.required = row.asset_nature === 'physical' && assignedCustody(row);
    if (form.elements.digital_access_confirmed) form.elements.digital_access_confirmed.required = row.asset_nature === 'digital';
  }

  function executeValidationErrors(row, payload, files) {
    const errors = [];
    const method = String(payload.final_disposal_method || '');
    if (!payload.disposal_date) errors.push('A valid disposal date is required.');
    if (!method) errors.push('Select the final disposal method.');
    if (partyRequired(method) && !String(payload.party_name || '').trim()) {
      errors.push('Buyer, vendor, recycler, or recipient details are required for this disposal method.');
    }
    if (method === 'sell' && Number(payload.disposal_amount || 0) <= 0) {
      errors.push('Sale amount must be greater than zero for a sold asset.');
    }
    if (!String(payload.reference_number || '').trim()) errors.push('Reference number is required.');
    if (!String(payload.final_remarks || '').trim()) errors.push('Final remarks are required.');
    if (row.asset_nature === 'physical' && assignedCustody(row) && !Number(payload.physical_custody_confirmed || 0)) {
      errors.push('Confirm that the physical asset has been recovered into Asset Management custody.');
    }
    if (row.asset_nature === 'digital' && !Number(payload.digital_access_confirmed || 0)) {
      errors.push('Confirm that the digital subscription, licence, or account action has been completed.');
    }
    const hasDocs = (row.documents && row.documents.length) || (files && files.length);
    if (!hasDocs) errors.push('Upload a receipt, certificate, invoice, acknowledgement, photo, or cancellation proof before executing disposal.');
    return errors;
  }

  function openExecute(row) {
    current = row;
    const form = $('ams-dsp-execute-form');
    if (!form) throw new Error('Execute Disposal form is not available.');
    form.reset();
    showExecuteError([]);
    $('ams-dsp-execute-id').value = String(row.id);
    $('ams-dsp-disposal-date').value = localToday();
    $('ams-dsp-book-value').value = String(Number(row.estimated_value || 0));
    const methods = row.asset_nature === 'digital' ? meta.digital_methods : meta.physical_methods;
    $('ams-dsp-final-method').innerHTML = (methods || []).map((value) => `<option value="${esc(value)}">${esc(label(value))}</option>`).join('');
    const requested = row.details && row.details.disposal_method ? row.details.disposal_method : '';
    if ((methods || []).includes(requested)) $('ams-dsp-final-method').value = requested;
    const physicalWrap = $('ams-dsp-physical-custody-wrap');
    if (physicalWrap) physicalWrap.hidden = row.asset_nature !== 'physical';
    const digitalWrap = $('ams-dsp-digital-confirm-wrap');
    if (digitalWrap) digitalWrap.hidden = row.asset_nature !== 'digital';
    if (form.elements.currency) form.elements.currency.value = 'INR';
    syncExecuteRequirements(row);
    stackOverDetail($('ams-dsp-execute-dialog'), row);
    showDialog($('ams-dsp-execute-dialog'));
    api.icons();
  }

  async function previewDocument(url, name) {
    const dialog = $('ams-dsp-preview-dialog');
    const body = $('ams-dsp-preview-body');
    $('ams-dsp-preview-title').textContent = name || 'Document';
    const extension = String(name || '').split('.').pop().toLowerCase();
    if (['png', 'jpg', 'jpeg', 'webp'].includes(extension)) body.innerHTML = `<img src="${esc(url)}" alt="${esc(name || 'Disposal document')}">`;
    else if (extension === 'pdf') body.innerHTML = `<iframe src="${esc(url)}" title="${esc(name || 'Disposal document')}"></iframe>`;
    else body.innerHTML = `<div class="ams-dsp-preview-fallback"><div>${icon('file-text')}<p>This file type opens in a separate tab.</p><a class="ams-btn ams-btn-primary" href="${esc(url)}" target="_blank" rel="noopener">Open document</a></div></div>`;
    showDialog(dialog);
    api.icons();
  }

  async function runBusy(button, task) {
    const original = button ? button.innerHTML : '';
    if (button) {
      button.disabled = true;
      button.textContent = 'Working…';
    }
    try { return await task(); }
    catch (error) {
      const message = error.message || 'The action could not be completed.';
      if ($('ams-dsp-execute-dialog') && $('ams-dsp-execute-dialog').open) showExecuteError([message]);
      api.toast(message, true);
      return null;
    } finally {
      if (button) {
        button.disabled = false;
        button.innerHTML = original;
      }
      api.icons();
    }
  }

  function closeDspFilterDrawer() {
    const drawer = $('ams-dsp-filter-drawer');
    const scrim = $('ams-dsp-filter-scrim');
    const more = $('ams-dsp-filters-more');
    const panel = $('ams-dsp-filter-more-panel');
    const fields = $('ams-dsp-filter-drawer-fields');
    if (panel && fields && panel.parentElement === fields) {
      const bar = $('ams-dsp-filters');
      if (bar) bar.appendChild(panel);
    }
    if (drawer) { drawer.classList.remove('is-open'); drawer.hidden = true; drawer.setAttribute('aria-hidden', 'true'); }
    if (scrim) { scrim.classList.remove('is-open'); scrim.hidden = true; scrim.setAttribute('aria-hidden', 'true'); }
    if (more) more.setAttribute('aria-expanded', 'false');
    document.documentElement.classList.remove('ams-nav-open');
    document.body.classList.remove('ams-nav-open');
  }

  function openDspFilterDrawer() {
    const drawer = $('ams-dsp-filter-drawer');
    const scrim = $('ams-dsp-filter-scrim');
    const more = $('ams-dsp-filters-more');
    const panel = $('ams-dsp-filter-more-panel');
    const fields = $('ams-dsp-filter-drawer-fields');
    if (!drawer || !fields || !panel) return;
    fields.appendChild(panel);
    drawer.hidden = false;
    drawer.classList.add('is-open');
    drawer.setAttribute('aria-hidden', 'false');
    if (scrim) { scrim.hidden = false; scrim.classList.add('is-open'); scrim.setAttribute('aria-hidden', 'false'); }
    if (more) more.setAttribute('aria-expanded', 'true');
    document.documentElement.classList.add('ams-nav-open');
    document.body.classList.add('ams-nav-open');
    api.icons();
  }

  function bind() {
    $('ams-disposal-create')?.addEventListener('click', () => { setListMode('active'); openRequest(null); });
    $('ams-dsp-refresh')?.addEventListener('click', () => loadRows().catch((error) => api.toast(error.message, true)));
    $('ams-dsp-asset')?.addEventListener('change', updateAssetContext);
    document.querySelectorAll('[data-dsp-view]').forEach((button) => button.addEventListener('click', () => setListMode(button.dataset.dspView)));

    const filters = ['ams-dsp-status', 'ams-dsp-nature', 'ams-dsp-method', 'ams-dsp-date-from', 'ams-dsp-date-to'];
    filters.forEach((id) => $(id)?.addEventListener('change', () => loadRows().catch((error) => api.toast(error.message, true))));
    $('ams-dsp-search')?.addEventListener('input', () => {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(() => loadRows().catch((error) => api.toast(error.message, true)), 280);
    });
    const resetFilters = () => {
      ['ams-dsp-search', 'ams-dsp-status', 'ams-dsp-nature', 'ams-dsp-method', 'ams-dsp-date-from', 'ams-dsp-date-to'].forEach((id) => { if ($(id)) $(id).value = ''; });
      loadRows().catch((error) => api.toast(error.message, true));
    };
    $('ams-dsp-reset')?.addEventListener('click', resetFilters);
    $('ams-dsp-filter-drawer-reset')?.addEventListener('click', resetFilters);
    $('ams-dsp-filters-more')?.addEventListener('click', () => {
      if (window.matchMedia('(max-width:768px)').matches) openDspFilterDrawer();
      else {
        const bar = $('ams-dsp-filters');
        const expanded = bar?.classList.toggle('is-expanded');
        $('ams-dsp-filters-more')?.setAttribute('aria-expanded', expanded ? 'true' : 'false');
      }
    });
    $('ams-dsp-filter-drawer-close')?.addEventListener('click', closeDspFilterDrawer);
    $('ams-dsp-filter-scrim')?.addEventListener('click', closeDspFilterDrawer);
    $('ams-dsp-filter-drawer-apply')?.addEventListener('click', () => {
      closeDspFilterDrawer();
      loadRows().catch((error) => api.toast(error.message, true));
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') closeDspFilterDrawer();
    });

    document.querySelectorAll('[data-close-dialog]').forEach((button) => button.addEventListener('click', () => closeDialog($(button.dataset.closeDialog))));
    $('ams-dsp-final-method')?.addEventListener('change', () => syncExecuteRequirements(current || {}));
    ['ams-dsp-execute-dialog', 'ams-dsp-action-dialog', 'ams-dsp-request-dialog'].forEach((id) => {
      $(id)?.addEventListener('close', () => reopenDetailFrom($(id)));
    });

    $('ams-dsp-request-form')?.addEventListener('submit', async (event) => {
      event.preventDefault();
      const submitter = event.submitter || document.activeElement;
      const intent = submitter && submitter.value === 'draft' ? 'draft' : 'submit';
      const button = submitter;
      await runBusy(button, async () => {
        const form = event.currentTarget;
        const id = Number($('ams-dsp-request-id').value || 0);
        const payload = formPayload(form);
        payload.asset_id = $('ams-dsp-asset').value;
        let row = await api.post(id ? `disposals/${id}/draft` : 'disposals/draft', payload);
        const files = $('ams-dsp-request-files').files;
        if (files.length) await uploadFiles(row.id, files, 'other', 'Disposal request supporting file');
        if (intent === 'submit') row = await api.post(`disposals/${row.id}/submit`, payload);
        const requestDialog = $('ams-dsp-request-dialog');
        if (requestDialog) requestDialog.dataset.reopenDetail = '';
        closeDialog(requestDialog);
        api.toast(intent === 'submit' ? 'Disposal request submitted.' : 'Disposal draft saved.');
        await Promise.all([loadMeta(), loadRows()]);
        await openDetail(row.id);
      });
    });

    $('ams-dsp-execute-form')?.addEventListener('submit', async (event) => {
      event.preventDefault();
      const button = event.submitter;
      await runBusy(button, async () => {
        const form = event.currentTarget;
        const id = Number($('ams-dsp-execute-id').value);
        const files = $('ams-dsp-execute-files').files;
        const payload = formPayload(form);
        const errors = executeValidationErrors(current || {}, payload, files);
        if (errors.length) {
          showExecuteError(errors);
          throw new Error(errors[0]);
        }
        showExecuteError([]);
        if (files.length) await uploadFiles(id, files, 'other', 'Final disposal proof');
        const row = await api.post(`disposals/${id}/execute`, payload);
        const executeDialog = $('ams-dsp-execute-dialog');
        if (executeDialog) executeDialog.dataset.reopenDetail = '';
        closeDialog(executeDialog);
        if (row.finance_handoff_error) {
          api.toast('Execution recorded. Accounting handoff needs retry: ' + row.finance_handoff_error, true);
        } else {
          api.toast(row.finance_required
            ? finLabel('Execution recorded and sent to Finance.', 'Execution recorded. Accounting confirmation is required in Asset Management.')
            : 'Disposal execution recorded. Ready to complete.');
        }
        await loadRows();
        await openDetail(id);
      });
    });

    $('ams-dsp-action-form')?.addEventListener('submit', async (event) => {
      event.preventDefault();
      const button = event.submitter;
      await runBusy(button, async () => {
        const action = $('ams-dsp-action-code').value;
        const id = Number($('ams-dsp-action-id').value);
        const note = $('ams-dsp-action-note').value.trim();
        const config = actionConfig(action);
        if (config.required && !note) throw new Error('A reason is required.');
        await performAction(action, id, note);
        const actionDialog = $('ams-dsp-action-dialog');
        if (actionDialog) actionDialog.dataset.reopenDetail = '';
        closeDialog(actionDialog);
        if (['complete', 'reject', 'cancel'].includes(action)) {
          const message = action === 'complete'
            ? 'Asset disposal completed and moved to History.'
            : `${config.title} completed. The request is now in History.`;
          api.toast(message);
          closeDialog($('ams-dsp-detail'));
          listMode = 'history';
          await Promise.all([loadMeta(), loadRows()]);
          setListMode('history');
          return;
        }
        api.toast(`${config.title} completed.`);
        await Promise.all([loadMeta(), loadRows()]);
        await openDetail(id);
      });
    });
  }

  window.AMSDisposal = {
    async init(sharedApi) {
      api = sharedApi;
      root = $('ams-disposal-root');
      if (!root || root.dataset.bound === '1') return;
      root.dataset.bound = '1';
      try {
        bind();
        await loadMeta();
        await loadRows();
        api.icons();
      } catch (error) {
        const body = $('ams-dsp-rows');
        if (body) body.innerHTML = `<tr><td colspan="7" class="ams-empty">${esc(error.message || 'Unable to load Asset Disposal.')}</td></tr>`;
        api.toast(error.message || 'Unable to load Asset Disposal.', true);
      }
    },
  };
})();
