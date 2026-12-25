(function () {
  'use strict';

  const state = {
    api: null,
    activeAsset: null,
    activeAssetId: '',
    activeTab: 'overview',
    editMode: false,
    loading: false,
    searchTimer: null,
    documentFormOpen: false,
    documentFilters: { doc_type: '', date_from: '', date_to: '', search: '' },
    filteredDocuments: null,
  };

  const esc = (value) => String(value == null ? '' : value).replace(/[&<>'"]/g, (char) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;',
  }[char]));
  const label = (value) => String(value || '').replace(/_/g, ' ').replace(/\b\w/g, (char) => char.toUpperCase());
  const valueOrDash = (value) => value == null || value === '' ? '—' : value;
  const dateText = (value) => {
    if (!value) return '—';
    const parsed = new Date(String(value).replace(' ', 'T'));
    if (Number.isNaN(parsed.getTime())) return String(value);
    return parsed.toLocaleDateString(undefined, { day: '2-digit', month: 'short', year: 'numeric' });
  };
  const chipTone = (value) => {
    const status = String(value || '').toLowerCase();
    if (['available', 'active', 'assigned', 'fulfilled', 'registered', 'returned', 'completed'].includes(status)) return 'success';
    if (['unavailable', 'retired', 'disposed', 'lost', 'expired', 'beyond_repair', 'overdue', 'maintenance overdue'].includes(status)) return 'danger';
    if (['maintenance', 'pending', 'in_progress', 'due', 'needs maintenance', 'renewal due', 'in maintenance', 'scheduled'].includes(status)) return 'warning';
    return 'neutral';
  };
  const iconForNature = (nature) => nature === 'digital' ? 'cloud' : 'laptop';

  function serviceBadgeTone(signal) {
    const s = String(signal || '').toLowerCase();
    if (s.includes('overdue')) return 'danger';
    if (s.includes('in maintenance') || s.includes('in progress')) return 'info';
    if (s.includes('renewal') || s.includes('needs')) return 'warning';
    return 'warning';
  }

  function renderServiceStrip(asset) {
    const strip = document.getElementById('ams-asset-detail-service-strip');
    if (!strip) return;
    const signal = String(asset.service_signal || '').trim();
    if (!signal) {
      strip.hidden = true;
      strip.innerHTML = '';
      return;
    }
    const freqOrExpiry = asset.nature === 'digital'
      ? (asset.expiry_date || asset.service_signal_date
        ? `Expiry ${dateText(asset.expiry_date || asset.service_signal_date)}`
        : 'Subscription')
      : (asset.maintenance_frequency_label || label(asset.maintenance_frequency) || 'Scheduled');
    const stage = asset.maintenance_stage || '—';
    const due = asset.service_signal_date ? dateText(asset.service_signal_date) : '—';
    strip.hidden = false;
    strip.innerHTML = `
      <span class="ams-chip ams-chip-${serviceBadgeTone(signal)} ams-tracking-service-badge">${esc(signal)}</span>
      <span class="ams-tracking-service-meta"><strong>Due</strong> ${esc(due)}</span>
      <span class="ams-tracking-service-meta"><strong>${asset.nature === 'digital' ? 'Subscription' : 'Frequency'}</strong> ${esc(freqOrExpiry)}</span>
      <span class="ams-tracking-service-meta"><strong>Stage</strong> ${esc(stage)}</span>`;
  }

  function setText(id, value) {
    const element = document.getElementById(id);
    if (element) element.textContent = String(value == null ? '' : value);
  }

  function setSummary(summary) {
    setText('ams-tracking-total', Number(summary.total || 0));
    setText('ams-tracking-physical', Number(summary.physical || 0));
    setText('ams-tracking-digital', Number(summary.digital || 0));
    setText('ams-tracking-assigned', Number(summary.assigned || 0));
    setText('ams-tracking-maintenance', Number(summary.needs_maintenance || 0));
  }

  function buildQuery() {
    const params = new URLSearchParams();
    const values = {
      search: document.getElementById('ams-tracking-search')?.value.trim(),
      nature: document.getElementById('ams-tracking-nature')?.value,
      availability: document.getElementById('ams-tracking-availability')?.value,
      assignment_status: document.getElementById('ams-tracking-assignment')?.value,
    };
    Object.entries(values).forEach(([key, value]) => {
      if (value) params.set(key, value);
    });
    if (document.getElementById('ams-tracking-service')?.value === 'maintenance') {
      params.set('needs_maintenance', '1');
    }
    return params.toString();
  }

  function assetIdentityCell(asset) {
    const secondary = asset.tag_secondary
      || (asset.tag_id && asset.tag_id !== asset.asset_id ? asset.tag_id : '')
      || (asset.external_asset_id && asset.external_asset_id !== asset.asset_id ? asset.external_asset_id : '');
    return `
      <div class="ams-tracking-asset-cell">
        <span class="ams-tracking-row-icon is-${esc(asset.nature)}"><span data-icon="${iconForNature(asset.nature)}"></span></span>
        <div>
          <strong>${esc(asset.asset_name || 'Unnamed asset')}</strong>
          <span>${esc(asset.asset_id || asset.tag_id || '—')}${secondary ? ` · ${esc(secondary)}` : ''}</span>
        </div>
      </div>`;
  }

  function renderRows(rows) {
    const body = document.getElementById('ams-tracking-rows');
    if (!body) return;
    setText('ams-tracking-result-count', `${rows.length} asset${rows.length === 1 ? '' : 's'}`);
    if (!rows.length) {
      body.innerHTML = `
        <tr><td colspan="7">
          <div class="ams-tracking-empty">
            <span data-icon="search-x"></span>
            <strong>No matching assets</strong>
            <p>Adjust the search or filters to see registered assets.</p>
          </div>
        </td></tr>`;
      state.api?.icons();
      return;
    }

    const canEdit = !state.api?.cfg?.isStaff;
    body.innerHTML = rows.map((asset) => {
      const assignment = asset.assignment_status === 'assigned'
        ? (asset.assigned_to || label(asset.assignment_scope) || 'Assigned')
        : 'Not assigned';
      const service = asset.service_signal
        ? `<span class="ams-tracking-service-flag"><span data-icon="triangle-alert"></span>${esc(asset.service_signal)}</span>`
        : '';
      return `<tr data-asset-row="${esc(asset.asset_id)}">
        <td>${assetIdentityCell(asset)}</td>
        <td>
          <div class="ams-tracking-stack">
            <span class="ams-chip ${asset.nature === 'digital' ? 'neutral' : 'success'}">${esc(label(asset.nature))}</span>
            <strong>${esc(asset.category || 'Uncategorised')}</strong>
            <small>${esc(asset.type || (asset.nature === 'digital' ? `${asset.available_seats || 0} seats available` : asset.serial_number || 'No model'))}</small>
          </div>
        </td>
        <td>
          <div class="ams-tracking-stack">
            <strong>${esc(assignment)}</strong>
            <small>${esc(asset.assignment_status === 'assigned' ? label(asset.assignment_scope || 'employee') : 'Available for assignment')}</small>
          </div>
        </td>
        <td><span class="ams-chip ${chipTone(asset.availability)}">${esc(label(asset.availability))}</span></td>
        <td>
          <div class="ams-tracking-stack">
            <span class="ams-chip ${chipTone(asset.lifecycle_status)}">${esc(label(asset.lifecycle_status))}</span>
            ${service}
          </div>
        </td>
        <td><span class="ams-tracking-date">${esc(dateText(asset.last_updated || asset.registration_date))}</span></td>
        <td>
          <div class="ams-tracking-row-actions">
            <button type="button" class="ams-icon-btn" data-view-asset="${esc(asset.asset_id)}" aria-label="View ${esc(asset.asset_name)}" title="View details">
              <span data-icon="eye"></span>
            </button>
            ${canEdit ? `<button type="button" class="ams-icon-btn" data-edit-asset="${esc(asset.asset_id)}" aria-label="Edit ${esc(asset.asset_name)}" title="Edit asset">
              <span data-icon="pencil"></span>
            </button>` : ''}
          </div>
        </td>
      </tr>`;
    }).join('');

    body.querySelectorAll('[data-view-asset]').forEach((button) => {
      button.addEventListener('click', () => openAsset(state.api, button.dataset.viewAsset));
    });
    body.querySelectorAll('[data-edit-asset]').forEach((button) => {
      button.addEventListener('click', () => openAsset(state.api, button.dataset.editAsset, { edit: true }));
    });
    body.querySelectorAll('[data-asset-row]').forEach((row) => {
      row.addEventListener('dblclick', (event) => {
        if (!event.target.closest('button')) openAsset(state.api, row.dataset.assetRow);
      });
    });
  }

  function readItem(name, value, options = {}) {
    const className = options.wide ? 'ams-tracking-read-item is-wide' : 'ams-tracking-read-item';
    return `<div class="${className}"><span>${esc(name)}</span><strong>${esc(valueOrDash(value))}</strong></div>`;
  }

  function infoCard(title, icon, content, description = '') {
    return `<article class="ams-tracking-info-card">
      <header>
        <span class="ams-tracking-card-icon"><span data-icon="${esc(icon)}"></span></span>
        <div><h3>${esc(title)}</h3>${description ? `<p>${esc(description)}</p>` : ''}</div>
      </header>
      <div class="ams-tracking-read-grid">${content}</div>
    </article>`;
  }

  function inputField(id, name, value, type = 'text', options = {}) {
    const className = options.wide ? 'ams-tracking-field is-wide' : 'ams-tracking-field';
    if (type === 'textarea') {
      return `<label class="${className}"><span>${esc(name)}</span><textarea id="${esc(id)}" rows="3">${esc(value || '')}</textarea></label>`;
    }
    if (type === 'select') {
      const choices = options.choices || [];
      return `<label class="${className}"><span>${esc(name)}</span><select id="${esc(id)}">${choices.map((choice) => {
        const choiceValue = typeof choice === 'string' ? choice : choice.value;
        const choiceLabel = typeof choice === 'string' ? label(choice) : choice.label;
        return `<option value="${esc(choiceValue)}" ${String(choiceValue) === String(value) ? 'selected' : ''}>${esc(choiceLabel)}</option>`;
      }).join('')}</select></label>`;
    }
    return `<label class="${className}"><span>${esc(name)}</span><input id="${esc(id)}" type="${esc(type)}" value="${esc(value || '')}" ${options.min != null ? `min="${esc(options.min)}"` : ''}></label>`;
  }

  function editCard(title, icon, content, description = '') {
    return `<article class="ams-tracking-info-card is-editing">
      <header>
        <span class="ams-tracking-card-icon"><span data-icon="${esc(icon)}"></span></span>
        <div><h3>${esc(title)}</h3>${description ? `<p>${esc(description)}</p>` : ''}</div>
      </header>
      <div class="ams-tracking-form-grid">${content}</div>
    </article>`;
  }

  function renderOverview(asset) {
    const registration = asset.registration || {};
    const source = asset.source || {};
    const digital = asset.digital_details || {};
    // Service badges live in the detail header strip — keep overview clean.

    if (state.editMode) {
      const profile = editCard('Asset information', 'package-open', [
        inputField('ams-edit-name', 'Asset name', asset.asset_name),
        inputField('ams-edit-category', 'Category', asset.category),
        inputField('ams-edit-type', 'Type / model / plan', asset.type),
        inputField('ams-edit-brand', asset.nature === 'digital' ? 'Provider' : 'Brand', asset.brand),
        inputField('ams-edit-branch', 'Branch', asset.branch),
        inputField('ams-edit-location', 'Location', asset.location),
        inputField('ams-edit-serial', asset.nature === 'digital' ? 'Licence reference' : 'Serial number', asset.serial_number),
        inputField('ams-edit-notes', 'Internal notes', asset.notes, 'textarea', { wide: true }),
      ].join(''), 'Update AMS tracking information. The asset ID and registration identity remain locked.');

      const digitalCard = asset.nature === 'digital' ? editCard('Subscription details', 'cloud', [
        inputField('ams-edit-plan', 'Plan / edition', digital.plan_edition || asset.type),
        inputField('ams-edit-provider', 'Provider', digital.provider_vendor || asset.brand),
        inputField('ams-edit-account', 'Account / mailbox', digital.account_reference),
        inputField('ams-edit-seats', 'Total seats', digital.total_seats || asset.total_seats || 1, 'number', { min: digital.assigned_seats || 0 }),
        inputField('ams-edit-activation', 'Activation date', digital.activation_date, 'date'),
        inputField('ams-edit-expiry', 'Plan end / renewal date', digital.expiry_date || asset.expiry_date, 'date'),
        inputField('ams-edit-renewal', 'Renewal date', digital.renewal_date || digital.expiry_date, 'date'),
        inputField('ams-edit-billing', 'Billing frequency', digital.billing_frequency),
        inputField('ams-edit-duration', 'Subscription duration', digital.subscription_duration),
        inputField('ams-edit-renewal-cost', 'Renewal cost', digital.renewal_cost ?? digital.purchase_amount ?? '', 'number', { min: 0 }),
        inputField('ams-edit-renewal-reminder', 'Renewal reminder (days)', digital.renewal_reminder_days != null ? digital.renewal_reminder_days : 30, 'number', { min: 1 }),
        inputField('ams-edit-finance-ref', 'Finance reference', digital.finance_reference),
        `<label class="ams-tracking-check is-wide"><input type="checkbox" id="ams-edit-auto-renew" ${digital.auto_renewal ? 'checked' : ''}><span>Auto renewal enabled</span></label>`,
      ].join(''), 'Edit subscription metadata only. Procurement and Finance records are not changed.') : '';

      return `<div class="ams-tracking-card-grid">${profile}${digitalCard}</div>`;
    }

    const general = [
      readItem('Asset ID', asset.asset_id),
      readItem('Tag ID', asset.tag_id || source.tag_id || source.asset_tag_id),
      readItem('Asset name', asset.asset_name),
      readItem('Nature', label(asset.nature)),
      readItem('Category', asset.category),
      readItem('Type / model', asset.type || source.model),
      readItem(asset.nature === 'digital' ? 'Provider' : 'Brand', asset.brand || source.brand),
      readItem(asset.nature === 'digital' ? 'Licence reference' : 'Serial number', asset.serial_number || source.serial_number),
      readItem('Branch', asset.branch || source.branch),
      readItem('Location', asset.location || source.location),
      readItem('Source', registration.source_module || asset.source),
      readItem('Last updated', dateText(asset.last_updated)),
      readItem('Internal notes', asset.notes, { wide: true }),
    ].join('');

    const registered = [
      readItem('Registration number', registration.registration_no),
      readItem('Registered date', dateText(registration.registered_at || asset.registration_date)),
      readItem('Registered by', registration.registered_by || asset.registered_by),
      readItem('Procurement / PO reference', registration.source_reference),
      readItem('Original request', registration.erp_request_no || asset.erp_request_no),
      readItem('Procurement / PO reference', registration.inventory_reference),
    ].join('');

    const digitalCard = asset.nature === 'digital' ? infoCard('Subscription', 'cloud', [
      readItem('Plan / edition', digital.plan_edition || asset.type),
      readItem('Provider', digital.provider_vendor || asset.brand),
      readItem('Account / mailbox', digital.account_reference),
      readItem('Activation date', dateText(digital.activation_date)),
      readItem('Plan end / renewal date', dateText(digital.expiry_date || asset.expiry_date)),
      readItem('Renewal date', dateText(digital.renewal_date)),
      readItem('Billing frequency', digital.billing_frequency),
      readItem('Auto renewal', digital.auto_renewal ? 'Enabled' : 'Disabled'),
      readItem('Renewal cost', digital.renewal_cost ?? digital.purchase_amount),
      readItem('Renewal reminder (days)', digital.renewal_reminder_days != null ? digital.renewal_reminder_days : 30),
      readItem('Total seats', digital.total_seats || asset.total_seats),
      readItem('Assigned seats', digital.assigned_seats || asset.assigned_seats),
      readItem('Available seats', digital.available_seats ?? asset.available_seats),
      readItem('Finance reference', digital.finance_reference),
    ].join('')) : '';

    return `<div class="ams-tracking-card-grid">
      ${infoCard('Asset information', 'package-open', general)}
      ${infoCard('Registration', 'badge-check', registered)}
      ${digitalCard}
    </div>`;
  }

  function renderAssignment(asset) {
    const assignment = asset.employee_assignment || {};
    if (!assignment.assigned) {
      return `<div class="ams-tracking-empty-state">
        <span class="ams-tracking-empty-icon"><span data-icon="user-plus"></span></span>
        <h3>This asset is not assigned</h3>
        <p>It remains in the available pool and can be assigned to an employee, department or location.</p>
        ${asset.can_assign && !state.api?.cfg?.isStaff ? '<button type="button" class="ams-btn ams-btn-primary" id="ams-panel-assign"><span data-icon="user-plus"></span>Assign asset</button>' : ''}
      </div>`;
    }
    return `<div class="ams-tracking-card-grid">
      ${infoCard('Current custody', 'user-check', [
        readItem('Employee / custodian', assignment.employee_name),
        readItem('Employee ID', assignment.grid_id),
        readItem('Email', assignment.email),
        readItem('Department', assignment.department),
        readItem('Designation', assignment.designation),
        readItem('Branch', assignment.branch),
        readItem('Location', assignment.location),
        readItem('Custodian', assignment.custodian),
      ].join(''))}
      ${infoCard('Assignment terms', 'calendar-clock', [
        readItem('Assigned date', dateText(assignment.assigned_at)),
        readItem('Assigned by', assignment.assigned_by),
        readItem('Assignment type', label(assignment.assignment_type)),
        readItem('Duration', assignment.duration_days ? `${assignment.duration_days} days` : 'Ongoing'),
        readItem('Expected return', dateText(assignment.expected_return_date)),
        readItem('Custody status', label(assignment.custody_status)),
        readItem('Original request', assignment.erp_request_no),
      ].join(''))}
    </div>`;
  }

  function renderCoverage(asset) {
    const warranty = asset.warranty || {};
    const maintenance = asset.maintenance || {};
    const freqChoices = [
      { value: 'monthly', label: 'Monthly' },
      { value: 'quarterly', label: 'Quarterly' },
      { value: 'half_yearly', label: 'Half-yearly' },
      { value: 'annual', label: 'Annual' },
      { value: 'custom', label: 'Custom' },
    ];
    if (state.editMode) {
      return `<div class="ams-tracking-card-grid">
        ${editCard('Warranty', 'shield-check', [
          inputField('ams-edit-warranty-provider', 'Provider', warranty.provider),
          inputField('ams-edit-warranty-start', 'Start date', warranty.start, 'date'),
          inputField('ams-edit-warranty-end', 'End date', warranty.end, 'date'),
          inputField('ams-edit-warranty-status', 'Status', warranty.status),
        ].join(''))}
        ${asset.nature === 'digital' ? '' : editCard('Scheduled maintenance', 'wrench', [
          inputField('ams-edit-maint-required', 'Maintenance required', maintenance.required ? '1' : '0', 'select', {
            choices: [{ value: '0', label: 'No' }, { value: '1', label: 'Yes' }],
          }),
          inputField('ams-edit-maint-frequency', 'Frequency', maintenance.frequency || 'quarterly', 'select', { choices: freqChoices }),
          inputField('ams-edit-maint-interval', 'Custom interval (days)', maintenance.interval_days || '', 'number', { min: 1 }),
          inputField('ams-edit-maint-start', 'Start date', maintenance.start_date, 'date'),
          inputField('ams-edit-maint-last', 'Last maintenance', maintenance.last_maintenance, 'date'),
          inputField('ams-edit-maint-next', 'Next scheduled', maintenance.next_scheduled, 'date'),
          inputField('ams-edit-maint-reminder', 'Reminder (days before)', maintenance.reminder_days || 7, 'number', { min: 1 }),
          inputField('ams-edit-maint-vendor', 'Preferred vendor', maintenance.provider || maintenance.vendor),
          inputField('ams-edit-maint-cost', 'Estimated cost', maintenance.estimated_cost || '', 'number', { min: 0 }),
          inputField('ams-edit-maint-instructions', 'Instructions / checklist', maintenance.instructions, 'textarea', { wide: true }),
        ].join(''), 'Automatic maintenance uses these dates. Assignment status is not changed when due.')}
      </div>`;
    }
    return `<div class="ams-tracking-card-grid">
      ${infoCard('Warranty', 'shield-check', [
        readItem('Provider', warranty.provider),
        readItem('Start date', dateText(warranty.start)),
        readItem('End date', dateText(warranty.end)),
        readItem('Status', warranty.status),
      ].join(''))}
      ${asset.nature === 'digital' ? infoCard('Renewal schedule', 'refresh-cw', [
        readItem('Plan end / renewal', dateText(asset.expiry_date || (asset.digital_details || {}).expiry_date)),
        readItem('Billing frequency', (asset.digital_details || {}).billing_frequency),
        readItem('Auto renewal', (asset.digital_details || {}).auto_renewal ? 'Enabled' : 'Disabled'),
        readItem('Renewal cost', (asset.digital_details || {}).renewal_cost ?? (asset.digital_details || {}).purchase_amount),
        readItem('Reminder (days)', (asset.digital_details || {}).renewal_reminder_days || 30),
        readItem('Current stage', asset.maintenance_stage || '—'),
      ].join('')) : infoCard('Scheduled maintenance', 'wrench', [
        readItem('Required', maintenance.required ? 'Yes' : 'No'),
        readItem('Frequency', label(maintenance.frequency) || asset.maintenance_frequency_label),
        readItem('Start date', dateText(maintenance.start_date)),
        readItem('Last maintenance', dateText(maintenance.last_maintenance)),
        readItem('Next scheduled', dateText(maintenance.next_scheduled)),
        readItem('Reminder (days)', maintenance.reminder_days || 7),
        readItem('Preferred vendor', maintenance.provider || maintenance.vendor),
        readItem('Estimated cost', maintenance.estimated_cost),
        readItem('Current stage', asset.maintenance_stage || maintenance.current_status),
        readItem('Instructions', maintenance.instructions, { wide: true }),
      ].join(''))}
    </div>`;
  }

  function renderDocuments(asset) {
    const filters = state.documentFilters || { doc_type: '', date_from: '', date_to: '', search: '' };
    const documents = Array.isArray(state.filteredDocuments)
      ? state.filteredDocuments
      : (Array.isArray(asset.documents) ? asset.documents : []);
    const canUpload = !state.api?.cfg?.isStaff;
    const documentTypes = ['invoice', 'receipt', 'bill', 'warranty', 'service_report', 'quotation', 'claim', 'other'];
    const typeChoices = [['', 'All types'], ...documentTypes.map((t) => [t, label(t)])];
    const list = documents.length ? `<div class="ams-tracking-document-list">${documents.map((document) => `
      <a class="ams-tracking-document" href="${esc(document.download_url || '#')}" target="_blank" rel="noopener">
        <span class="ams-tracking-document-icon"><span data-icon="file-text"></span></span>
        <span>
          <strong>${esc(document.file_name || 'Document')}</strong>
          <small>${esc(label(document.doc_type))}${document.source && document.source !== 'manual' ? ` · ${esc(label(document.source))}` : ''} · ${esc(dateText(document.created_at))}</small>
          ${document.notes ? `<small class="ams-muted">${esc(document.notes)}</small>` : ''}
        </span>
        <span data-icon="download"></span>
      </a>`).join('')}</div>` : `
      <div class="ams-tracking-empty-state is-compact">
        <span class="ams-tracking-empty-icon"><span data-icon="file-x"></span></span>
        <h3>No documents match</h3>
        <p>Maintenance bills, invoices, receipts and other asset files appear here. Adjust filters or upload a PDF.</p>
      </div>`;
    const filterBar = `
      <div class="ams-tracking-document-filters" id="ams-document-filters">
        <label class="ams-tracking-field"><span>Document type</span>
          <select id="ams-doc-filter-type">${typeChoices.map(([v, t]) =>
            `<option value="${esc(v)}" ${String(filters.doc_type) === String(v) ? 'selected' : ''}>${esc(t)}</option>`
          ).join('')}</select>
        </label>
        <label class="ams-tracking-field"><span>From date</span><input type="date" id="ams-doc-filter-from" value="${esc(filters.date_from || '')}"></label>
        <label class="ams-tracking-field"><span>To date</span><input type="date" id="ams-doc-filter-to" value="${esc(filters.date_to || '')}"></label>
        <label class="ams-tracking-field"><span>Search</span><input type="search" id="ams-doc-filter-search" value="${esc(filters.search || '')}" placeholder="File, notes, source…"></label>
        <div class="ams-tracking-upload-actions">
          <button type="button" class="ams-btn ams-btn-secondary" id="ams-document-filter-reset">Reset</button>
          <button type="button" class="ams-btn ams-btn-primary" id="ams-document-filter-apply"><span data-icon="filter"></span>Apply</button>
        </div>
      </div>`;
    const uploader = canUpload ? `
      <div class="ams-tracking-document-toolbar">
        <div><h3>Asset documents</h3><p>Receipts, bills and invoices are stored as PDF and stay with this asset.</p></div>
        <button type="button" class="ams-btn ams-btn-secondary" id="ams-document-add"><span data-icon="paperclip"></span>Add document</button>
      </div>
      ${state.documentFormOpen ? `<div class="ams-tracking-upload-form">
        ${inputField('ams-doc-type', 'Document type', 'receipt', 'select', { choices: documentTypes })}
        <label class="ams-tracking-field"><span>File (PDF preferred; images convert to PDF)</span><input type="file" id="ams-doc-file" accept=".pdf,.png,.jpg,.jpeg,.webp"></label>
        ${inputField('ams-doc-notes', 'Notes', '', 'text', { wide: true })}
        <div class="ams-tracking-upload-actions">
          <button type="button" class="ams-btn ams-btn-secondary" id="ams-document-cancel">Cancel</button>
          <button type="button" class="ams-btn ams-btn-primary" id="ams-document-upload"><span data-icon="upload"></span>Upload PDF</button>
        </div>
      </div>` : ''}` : `<div class="ams-tracking-document-toolbar"><div><h3>Asset documents</h3><p>Filter by type and date.</p></div></div>`;
    return `${uploader}${filterBar}${list}`;
  }

  function renderHistory(asset) {
    const events = Array.isArray(asset.timeline) ? [...asset.timeline].reverse() : [];
    if (!events.length) {
      return `<div class="ams-tracking-empty-state"><span class="ams-tracking-empty-icon"><span data-icon="history"></span></span><h3>No history recorded</h3><p>Future asset events will appear here.</p></div>`;
    }
    return `<div class="ams-tracking-timeline">${events.map((event, index) => `
      <div class="ams-tracking-timeline-item">
        <span class="ams-tracking-timeline-dot ${index === 0 ? 'is-current' : ''}"></span>
        <div>
          <div><strong>${esc(label(event.event_type || event.status || 'Asset updated'))}</strong><time>${esc(dateText(event.created_at || event.at))}</time></div>
          <p>${esc(event.actor_name || event.actor || 'System')}${event.status ? ` · ${esc(label(event.status))}` : ''}</p>
        </div>
      </div>`).join('')}</div>`;
  }

  function renderOperationalActions(asset) {
    const container = document.getElementById('ams-asset-detail-actions');
    if (!container) return;
    const assignment = asset.employee_assignment || {};
    const life = String(asset.lifecycle_status || asset.availability || '').toLowerCase();
    const actions = [];
    if (asset.can_assign) actions.push('<button type="button" class="ams-btn ams-btn-primary" id="ams-detail-assign"><span data-icon="user-plus"></span>Assign</button>');
    if (asset.can_transfer) actions.push('<button type="button" class="ams-btn ams-btn-secondary" id="ams-detail-transfer"><span data-icon="arrow-left-right"></span>Transfer</button>');
    if (!state.api?.cfg?.isStaff && asset.nature !== 'digital' && Number(asset.open_maintenance_cycle_id || 0) > 0) {
      actions.push(`<button type="button" class="ams-btn ams-btn-primary" id="ams-detail-open-maintenance" data-cycle-id="${esc(asset.open_maintenance_cycle_id)}"><span data-icon="calendar"></span>Open Maintenance</button>`);
    }
    if (!state.api?.cfg?.isStaff && asset.nature === 'digital' && (asset.needs_renewal || asset.service_signal)) {
      actions.push('<button type="button" class="ams-btn ams-btn-primary" id="ams-detail-open-renewal"><span data-icon="refresh-cw"></span>Open Renewal</button>');
    }
    if ((assignment.assigned || asset.assignment_status === 'assigned') && !state.api?.cfg?.isStaff) {
      actions.push('<button type="button" class="ams-btn ams-btn-secondary" data-jump-ops="returns-recovery"><span data-icon="package-minus"></span>Return</button>');
    }
    if (!state.api?.cfg?.isStaff && /damaged|loss|unusable|beyond_repair/.test(life)) {
      actions.push('<button type="button" class="ams-btn ams-btn-secondary" data-jump-ops="incidents"><span data-icon="triangle-alert"></span>Open Incidents</button>');
      actions.push('<button type="button" class="ams-btn ams-btn-secondary" data-jump-ops="renewal-and-repairs"><span data-icon="wrench"></span>Repairs</button>');
      actions.push('<button type="button" class="ams-btn ams-btn-secondary" data-jump-ops="disposal"><span data-icon="archive"></span>Disposal</button>');
    }
    container.innerHTML = actions.join('');

    document.getElementById('ams-detail-assign')?.addEventListener('click', assignActiveAsset);
    document.getElementById('ams-detail-transfer')?.addEventListener('click', () => {
      closeAsset();
      window.AMSTransfers?.openWithAsset?.(state.api, { asset_id: asset.asset_id, from_location: asset.location });
    });
    document.getElementById('ams-detail-open-maintenance')?.addEventListener('click', (event) => {
      const cycleId = event.currentTarget.dataset.cycleId;
      try {
        sessionStorage.setItem('ams_mc_open', JSON.stringify({ id: cycleId, nature: 'physical' }));
      } catch (e) { /* ignore */ }
      closeAsset();
      if (typeof state.api?.loadPage === 'function') state.api.loadPage('maintenance');
      else document.querySelector('[data-page="maintenance"]')?.click();
    });
    document.getElementById('ams-detail-open-renewal')?.addEventListener('click', () => {
      try { sessionStorage.setItem('ams_rr_prefer_tab', 'digital'); } catch (e) { /* ignore */ }
      closeAsset();
      if (typeof state.api?.loadPage === 'function') state.api.loadPage('renewal-and-repairs');
      else document.querySelector('[data-page="renewal-and-repairs"]')?.click();
    });
    container.querySelectorAll('[data-jump-ops]').forEach((button) => {
      button.addEventListener('click', () => {
        closeAsset();
        const page = button.dataset.jumpOps;
        if (typeof state.api?.loadPage === 'function') state.api.loadPage(page);
        else document.querySelector(`[data-page="${page}"]`)?.click();
      });
    });
  }

  function assignActiveAsset() {
    const asset = state.activeAsset;
    if (!asset) return;
    closeAsset();
    const preset = { asset_id: asset.asset_id };
    if (asset.intended_assignee?.user_id) preset.employee_user_id = asset.intended_assignee.user_id;
    window.AMSAssignments?.openManual?.(state.api, preset);
  }

  function bindPanelActions() {
    document.getElementById('ams-panel-assign')?.addEventListener('click', assignActiveAsset);
    document.getElementById('ams-document-add')?.addEventListener('click', () => {
      state.documentFormOpen = true;
      renderActiveAsset();
    });
    document.getElementById('ams-document-cancel')?.addEventListener('click', () => {
      state.documentFormOpen = false;
      renderActiveAsset();
    });
    document.getElementById('ams-document-upload')?.addEventListener('click', uploadDocument);
    document.getElementById('ams-document-filter-apply')?.addEventListener('click', () => {
      loadDocuments().catch((e) => state.api.toast(e.message || 'Unable to filter documents.', true));
    });
    document.getElementById('ams-document-filter-reset')?.addEventListener('click', () => {
      state.documentFilters = { doc_type: '', date_from: '', date_to: '', search: '' };
      loadDocuments().catch((e) => state.api.toast(e.message || 'Unable to load documents.', true));
    });
    document.getElementById('ams-doc-filter-search')?.addEventListener('keydown', (ev) => {
      if (ev.key === 'Enter') {
        ev.preventDefault();
        loadDocuments().catch((e) => state.api.toast(e.message || 'Unable to filter documents.', true));
      }
    });
  }

  async function loadDocuments() {
    if (!state.activeAssetId || !state.api) return;
    state.documentFilters = {
      doc_type: fieldValue('ams-doc-filter-type') || '',
      date_from: fieldValue('ams-doc-filter-from') || '',
      date_to: fieldValue('ams-doc-filter-to') || '',
      search: fieldValue('ams-doc-filter-search') || '',
    };
    const q = new URLSearchParams();
    Object.entries(state.documentFilters).forEach(([key, value]) => {
      if (value) q.set(key, value);
    });
    const data = await state.api.get(`lifecycle/assets/${encodeURIComponent(state.activeAssetId)}/documents?${q.toString()}`);
    state.filteredDocuments = data.rows || [];
    if (state.activeAsset) state.activeAsset.documents = state.filteredDocuments;
    renderActiveAsset();
  }

  function renderActiveAsset() {
    const asset = state.activeAsset;
    if (!asset) return;
    const status = document.getElementById('ams-asset-detail-status');
    setText('ams-asset-detail-title', asset.asset_name || 'Asset');
    setText('ams-asset-detail-subtitle', `${asset.asset_id || '—'} · ${asset.category || 'Uncategorised'} · ${asset.branch || 'No branch'}`);
    setText('ams-asset-detail-eyebrow', `${label(asset.nature)} asset`);
    setText('ams-document-count', Array.isArray(state.filteredDocuments)
      ? state.filteredDocuments.length
      : (Array.isArray(asset.documents) ? asset.documents.length : 0));
    if (status) {
      status.textContent = label(asset.lifecycle_status || asset.availability);
      status.className = `ams-chip ${chipTone(asset.lifecycle_status || asset.availability)}`;
    }
    const icon = document.getElementById('ams-asset-detail-icon');
    if (icon) {
      icon.className = `ams-tracking-nature-icon is-${asset.nature}`;
      icon.innerHTML = `<span data-icon="${iconForNature(asset.nature)}"></span>`;
    }
    renderServiceStrip(asset);

    document.getElementById('ams-tracking-overview').innerHTML = renderOverview(asset);
    document.getElementById('ams-tracking-assignment-panel').innerHTML = renderAssignment(asset);
    document.getElementById('ams-tracking-coverage-panel').innerHTML = renderCoverage(asset);
    document.getElementById('ams-tracking-documents-panel').innerHTML = renderDocuments(asset);
    document.getElementById('ams-tracking-history-panel').innerHTML = renderHistory(asset);

    const editButton = document.getElementById('ams-asset-edit');
    const editActions = document.getElementById('ams-tracking-edit-actions');
    const operational = document.getElementById('ams-asset-detail-actions');
    const closeButton = document.getElementById('ams-tracking-close');
    if (editButton) {
      editButton.hidden = !!state.api?.cfg?.isStaff || state.editMode;
    }
    if (editActions) editActions.hidden = !state.editMode;
    if (operational) operational.hidden = state.editMode;
    if (closeButton) closeButton.hidden = state.editMode;

    renderOperationalActions(asset);
    activateTab(state.activeTab);
    bindPanelActions();
    state.api?.icons();
  }

  function activateTab(tab) {
    state.activeTab = tab || 'overview';
    document.querySelectorAll('[data-tracking-tab]').forEach((button) => {
      const active = button.dataset.trackingTab === state.activeTab;
      button.classList.toggle('active', active);
      button.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    document.querySelectorAll('[data-tracking-panel]').forEach((panel) => {
      panel.classList.toggle('active', panel.dataset.trackingPanel === state.activeTab);
    });
  }

  async function openAsset(api, id, options = {}) {
    if (!id || state.loading) return;
    state.loading = true;
    try {
      const asset = await api.get(`assets/${encodeURIComponent(id)}`);
      state.activeAsset = asset;
      state.activeAssetId = asset.asset_id || id;
      state.editMode = !!options.edit && !api.cfg?.isStaff;
      state.activeTab = 'overview';
      state.documentFormOpen = false;
      state.documentFilters = { doc_type: '', date_from: '', date_to: '', search: '' };
      state.filteredDocuments = Array.isArray(asset.documents) ? asset.documents : [];
      renderActiveAsset();
      const dialog = document.getElementById('ams-asset-detail-dialog');
      document.documentElement.classList.add('ams-modal-open');
      document.body.classList.add('ams-modal-open');
      if (typeof dialog.showModal === 'function' && !dialog.open) dialog.showModal();
      else dialog.setAttribute('open', 'open');
      api.icons();
    } catch (error) {
      api.toast(error.message || 'Unable to load asset.', true);
    } finally {
      state.loading = false;
    }
  }

  function fieldValue(id) {
    return document.getElementById(id)?.value?.trim() || '';
  }

  function editPayload() {
    const asset = state.activeAsset;
    const payload = {
      profile: {
        asset_name: fieldValue('ams-edit-name'),
        category: fieldValue('ams-edit-category'),
        asset_type: fieldValue('ams-edit-type'),
        brand: fieldValue('ams-edit-brand'),
        branch: fieldValue('ams-edit-branch'),
        location: fieldValue('ams-edit-location'),
        serial_or_license: fieldValue('ams-edit-serial'),
        notes: fieldValue('ams-edit-notes'),
      },
      coverage: {
        warranty: {
          provider: fieldValue('ams-edit-warranty-provider'),
          start: fieldValue('ams-edit-warranty-start'),
          end: fieldValue('ams-edit-warranty-end'),
          status: fieldValue('ams-edit-warranty-status'),
        },
        maintenance: {
          required: fieldValue('ams-edit-maint-required') || '0',
          frequency: fieldValue('ams-edit-maint-frequency') || 'quarterly',
          interval_days: fieldValue('ams-edit-maint-interval'),
          start_date: fieldValue('ams-edit-maint-start'),
          last_maintenance: fieldValue('ams-edit-maint-last'),
          next_scheduled: fieldValue('ams-edit-maint-next'),
          reminder_days: fieldValue('ams-edit-maint-reminder') || '7',
          provider: fieldValue('ams-edit-maint-vendor'),
          vendor: fieldValue('ams-edit-maint-vendor'),
          estimated_cost: fieldValue('ams-edit-maint-cost') || '0',
          instructions: fieldValue('ams-edit-maint-instructions'),
        },
      },
    };
    if (asset.nature === 'digital') {
      payload.coverage.maintenance = { required: '0' };
      payload.digital = {
        plan_edition: fieldValue('ams-edit-plan'),
        provider_vendor: fieldValue('ams-edit-provider'),
        license_reference: fieldValue('ams-edit-serial'),
        account_reference: fieldValue('ams-edit-account'),
        total_seats: Number(document.getElementById('ams-edit-seats')?.value || 0),
        activation_date: fieldValue('ams-edit-activation'),
        expiry_date: fieldValue('ams-edit-expiry'),
        renewal_date: fieldValue('ams-edit-renewal') || fieldValue('ams-edit-expiry'),
        billing_frequency: fieldValue('ams-edit-billing'),
        subscription_duration: fieldValue('ams-edit-duration'),
        renewal_cost: fieldValue('ams-edit-renewal-cost') || '0',
        renewal_reminder_days: fieldValue('ams-edit-renewal-reminder') || '30',
        auto_renewal: !!document.getElementById('ams-edit-auto-renew')?.checked,
        finance_reference: fieldValue('ams-edit-finance-ref'),
      };
    }
    return payload;
  }

  async function saveEdit() {
    const assetId = state.activeAssetId;
    if (!assetId) return;
    const saveButton = document.getElementById('ams-asset-edit-save');
    try {
      if (saveButton) saveButton.disabled = true;
      const updated = await state.api.post(`assets/${encodeURIComponent(assetId)}/update`, editPayload());
      state.activeAsset = updated;
      state.editMode = false;
      state.api.toast('Asset details updated.');
      renderActiveAsset();
      await load(state.api);
    } catch (error) {
      state.api.toast(error.message || 'Unable to update asset.', true);
    } finally {
      if (saveButton) saveButton.disabled = false;
    }
  }

  async function uploadDocument() {
    const fileInput = document.getElementById('ams-doc-file');
    if (!fileInput?.files?.length) {
      state.api.toast('Choose a file first.', true);
      return;
    }
    try {
      const data = new FormData();
      data.append('file', fileInput.files[0]);
      data.append('doc_type', fieldValue('ams-doc-type') || 'other');
      data.append('notes', fieldValue('ams-doc-notes'));
      if (typeof state.api.postForm === 'function') {
        await state.api.postForm(`lifecycle/assets/${encodeURIComponent(state.activeAssetId)}/documents`, data);
      } else {
        const cfg = state.api.cfg || window.AMS || {};
        const base = (cfg.apiBase || cfg.api || '').replace(/\/$/, '');
        const response = await fetch(`${base}/lifecycle/assets/${encodeURIComponent(state.activeAssetId)}/documents`, {
          method: 'POST', body: data, credentials: 'same-origin',
        });
        const json = await response.json();
        if (!response.ok || !json.success) throw new Error(json.message || 'Upload failed.');
      }
      state.api.toast('Document attached as PDF.');
      state.documentFormOpen = false;
      await loadDocuments();
    } catch (error) {
      state.api.toast(error.message || 'Upload failed.', true);
    }
  }

  function closeAsset() {
    const dialog = document.getElementById('ams-asset-detail-dialog');
    if (!dialog) return;
    if (typeof dialog.close === 'function' && dialog.open) dialog.close();
    else dialog.removeAttribute('open');
    resetDialogState();
  }

  function resetDialogState() {
    document.documentElement.classList.remove('ams-modal-open');
    document.body.classList.remove('ams-modal-open');
    state.activeAsset = null;
    state.activeAssetId = '';
    state.editMode = false;
    state.documentFormOpen = false;
    state.documentFilters = { doc_type: '', date_from: '', date_to: '', search: '' };
    state.filteredDocuments = null;
  }

  async function load(api) {
    const body = document.getElementById('ams-tracking-rows');
    if (body) body.classList.add('is-loading');
    try {
      const query = buildQuery();
      const data = await api.get(`assets${query ? `?${query}` : ''}`);
      setSummary(data.summary || {});
      renderRows(data.rows || []);
      api.icons();
    } finally {
      if (body) body.classList.remove('is-loading');
    }
  }

  function resetFilters() {
    ['ams-tracking-search', 'ams-tracking-nature', 'ams-tracking-assignment', 'ams-tracking-availability', 'ams-tracking-service'].forEach((id) => {
      const element = document.getElementById(id);
      if (element) element.value = '';
    });
    load(state.api).catch((error) => state.api.toast(error.message || 'Unable to load assets.', true));
  }

  async function init(api) {
    state.api = api;
    document.getElementById('ams-tracking-refresh')?.addEventListener('click', () => {
      load(api).catch((error) => api.toast(error.message || 'Unable to refresh.', true));
    });
    document.getElementById('ams-tracking-reset')?.addEventListener('click', resetFilters);
    document.getElementById('ams-tracking-search')?.addEventListener('input', () => {
      clearTimeout(state.searchTimer);
      state.searchTimer = setTimeout(() => load(api).catch((error) => api.toast(error.message, true)), 280);
    });
    ['ams-tracking-nature', 'ams-tracking-assignment', 'ams-tracking-availability', 'ams-tracking-service'].forEach((id) => {
      document.getElementById(id)?.addEventListener('change', () => load(api).catch((error) => api.toast(error.message, true)));
    });
    document.querySelectorAll('[data-asset-close]').forEach((button) => button.addEventListener('click', closeAsset));
    document.getElementById('ams-asset-detail-dialog')?.addEventListener('close', resetDialogState);
    document.querySelectorAll('[data-tracking-tab]').forEach((button) => {
      button.addEventListener('click', () => activateTab(button.dataset.trackingTab));
    });
    document.getElementById('ams-asset-edit')?.addEventListener('click', () => {
      state.editMode = true;
      state.activeTab = 'overview';
      renderActiveAsset();
    });
    document.getElementById('ams-asset-edit-cancel')?.addEventListener('click', () => {
      state.editMode = false;
      renderActiveAsset();
    });
    document.getElementById('ams-asset-edit-save')?.addEventListener('click', saveEdit);
    await load(api);
  }

  window.AMSAssetTracking = { init, openAsset };
})();
