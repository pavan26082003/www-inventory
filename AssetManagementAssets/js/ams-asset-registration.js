(function () {
  'use strict';

  const state = {
    api: null,
    lookup: null,
    physicalSource: 'api',
    digitalSource: 'procurement',
    procurement: { physical: null, digital: null },
  };

  const esc = (v) => String(v == null ? '' : v).replace(/[&<>'"]/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;',
  }[c]));
  const label = (v) => String(v || '').replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
  const dateVal = (v) => {
    const s = String(v || '').trim();
    return s ? s.slice(0, 10) : '';
  };
  const detail = (k, v) => `<div class="ams-meta"><span>${esc(k)}</span><strong>${esc(v == null || v === '' ? '—' : v)}</strong></div>`;
  const money = (value, currency) => `${esc(currency || 'INR')} ${Number(value || 0).toLocaleString(undefined, { maximumFractionDigits: 2 })}`;

  function setField(form, name, value) {
    const el = form?.querySelector(`[name="${name}"]`);
    if (!el) return;
    if (el.type === 'checkbox') {
      el.checked = Boolean(Number(value));
      return;
    }
    if (el.tagName === 'SELECT' && value && !Array.from(el.options).some((o) => o.value === String(value))) {
      el.add(new Option(String(value), String(value)));
    }
    el.value = value == null ? '' : String(value);
  }

  function setSourceLocks(form, locked) {
    form?.querySelectorAll('[data-source-lock]').forEach((el) => {
      el.classList.toggle('ams-reg-locked', locked);
      if (el.matches('select,input[type="checkbox"]')) el.disabled = locked;
      else el.readOnly = locked;
    });
  }

  function resetRegistrationForm(form) {
    if (!form) return;
    form.reset();
    ['procurement_id', 'source_module', 'source_reference', 'erp_request_id', 'erp_request_no']
      .forEach((name) => setField(form, name, ''));
    setSourceLocks(form, false);
  }

  function switchTab(tab) {
    document.querySelectorAll('[data-reg-tab]').forEach((button) => {
      const active = button.dataset.regTab === tab;
      button.classList.toggle('is-active', active);
      button.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    document.querySelectorAll('[data-reg-panel]').forEach((panel) => {
      panel.hidden = panel.dataset.regPanel !== tab;
    });
    if (tab === 'recent') loadRecent().catch((e) => state.api.toast(e.message, true));
    state.api.icons();
  }

  function selectPhysicalSource(source) {
    state.physicalSource = source;
    state.lookup = null;
    document.querySelectorAll('[data-physical-source]').forEach((button) => {
      button.classList.toggle('is-active', button.dataset.physicalSource === source);
    });
    document.querySelectorAll('[data-physical-panel]').forEach((panel) => {
      panel.hidden = panel.dataset.physicalPanel !== source;
    });
    document.getElementById('ams-reg-physical-result').hidden = true;
    document.getElementById('ams-reg-procurement-api').hidden = true;

    const form = document.getElementById('ams-reg-physical-manual-form');
    resetRegistrationForm(form);
    form.hidden = source !== 'manual';
    document.getElementById('ams-reg-physical-manual-title').textContent = 'Manual physical asset details';
    document.getElementById('ams-reg-physical-manual-submit').innerHTML = '<span data-icon="badge-plus"></span>Register Physical Asset';
    state.api.icons();
  }

  function selectDigitalSource(source) {
    state.digitalSource = source;
    document.querySelectorAll('[data-digital-source]').forEach((button) => {
      button.classList.toggle('is-active', button.dataset.digitalSource === source);
    });
    document.querySelectorAll('[data-digital-panel]').forEach((panel) => {
      panel.hidden = panel.dataset.digitalPanel !== source;
    });
    const form = document.getElementById('ams-reg-digital-form');
    resetRegistrationForm(form);
    form.hidden = source !== 'manual';
    document.getElementById('ams-reg-digital-form-title').textContent = source === 'manual'
      ? 'Manual digital asset details'
      : 'Digital asset details';
    state.api.icons();
  }

  async function loadProcurementOptions(nature) {
    const select = document.getElementById(`ams-reg-${nature}-procurement`);
    if (!select) return;
    select.innerHTML = '<option value="">Loading eligible cases…</option>';
    try {
      const data = await state.api.get(`registration/procurements?nature=${encodeURIComponent(nature)}`);
      const rows = data.rows || [];
      select.innerHTML = `<option value="">${rows.length ? 'Select a procurement case' : 'No cases ready for registration'}</option>`
        + rows.map((row) => {
          const qty = nature === 'physical' ? ` · ${row.remaining_quantity} unit(s) remaining` : '';
          return `<option value="${Number(row.procurement_id)}">${esc(row.procurement_no)} · ${esc(row.asset_name)}${esc(qty)}</option>`;
        }).join('');
    } catch (e) {
      select.innerHTML = '<option value="">Unable to load procurement cases</option>';
      state.api.toast(e.message || 'Unable to load procurement cases.', true);
    }
  }

  function procurementSummary(source) {
    const digital = source.digital || {};
    const fields = source.nature === 'digital'
      ? [
        ['Plan', digital.plan_name],
        ['Seats', digital.seat_count],
        ['Billing', digital.billing_cycle],
        ['Plan end', digital.plan_end_date],
        ['Finance', source.finance_reference],
        ['Amount', money(source.approved_amount, source.currency)],
      ]
      : [
        ['Category', source.category],
        ['Model', source.model],
        ['Received', source.eligible_quantity],
        ['Already registered', source.registered_quantity],
        ['Remaining', source.remaining_quantity],
        ['PO reference', source.po_reference],
      ];
    return `
      <div class="ams-reg-summary-head">
        <div><h3>${esc(source.asset_name)}</h3><p>${esc(source.procurement_no)} · ${esc(label(source.status))}</p></div>
        <span class="ams-chip success">Ready to register</span>
      </div>
      <div class="ams-reg-summary-grid">${fields.map(([k, v]) => detail(k, v)).join('')}</div>`;
  }

  async function loadProcurementSource(nature) {
    const select = document.getElementById(`ams-reg-${nature}-procurement`);
    const id = Number(select?.value || 0);
    if (!id) {
      state.api.toast('Select a procurement case.', true);
      return;
    }
    try {
      const source = await state.api.get(`registration/procurements/${id}?nature=${encodeURIComponent(nature)}`);
      state.procurement[nature] = source;
      const summary = document.getElementById(`ams-reg-${nature}-procurement-summary`);
      summary.innerHTML = procurementSummary(source);
      summary.hidden = false;

      if (nature === 'physical') {
        document.getElementById('ams-reg-physical-procurement-methods').hidden = false;
        document.getElementById('ams-reg-procurement-api').hidden = true;
        document.getElementById('ams-reg-physical-manual-form').hidden = true;
      } else {
        fillDigitalFromProcurement(source);
      }
      state.api.icons();
    } catch (e) {
      state.api.toast(e.message || 'Unable to fetch procurement details.', true);
    }
  }

  function fillProcurementLinks(form, source) {
    setField(form, 'procurement_id', source.procurement_id);
    setField(form, 'source_module', source.source_module);
    setField(form, 'source_reference', source.source_reference);
    setField(form, 'erp_request_id', source.request_id || '');
    setField(form, 'erp_request_no', source.request_no || '');
  }

  function showPhysicalProcurementManual() {
    const source = state.procurement.physical;
    if (!source) {
      state.api.toast('Fetch a procurement case first.', true);
      return;
    }
    const form = document.getElementById('ams-reg-physical-manual-form');
    resetRegistrationForm(form);
    fillProcurementLinks(form, source);
    setField(form, 'asset_name', source.asset_name);
    setField(form, 'category', source.category);
    setField(form, 'manufacturer', source.manufacturer);
    setField(form, 'model', source.model);
    setField(form, 'department_name', source.department_name);
    setField(form, 'notes', source.specifications);
    setField(form, 'warranty_provider', source.warranty?.provider);
    setField(form, 'warranty_status', source.warranty?.status);
    setField(form, 'warranty_start', dateVal(source.warranty?.start));
    setField(form, 'warranty_end', dateVal(source.warranty?.end));
    setSourceLocks(form, true);
    form.hidden = false;
    document.getElementById('ams-reg-procurement-api').hidden = true;
    document.getElementById('ams-reg-physical-manual-title').textContent = `Register received unit from ${source.procurement_no}`;
    document.getElementById('ams-reg-physical-manual-submit').innerHTML = '<span data-icon="badge-plus"></span>Register This Unit';
    state.api.icons();
  }

  function showPhysicalProcurementApi() {
    if (!state.procurement.physical) {
      state.api.toast('Fetch a procurement case first.', true);
      return;
    }
    document.getElementById('ams-reg-physical-manual-form').hidden = true;
    document.getElementById('ams-reg-procurement-api').hidden = false;
    document.getElementById('ams-reg-procurement-physical-identity').focus();
  }

  function fillDigitalFromProcurement(source) {
    const form = document.getElementById('ams-reg-digital-form');
    const digital = source.digital || {};
    resetRegistrationForm(form);
    fillProcurementLinks(form, source);
    setField(form, 'asset_name', source.asset_name);
    setField(form, 'category', source.category);
    setField(form, 'product_service', source.asset_name);
    setField(form, 'plan_edition', digital.plan_name);
    setField(form, 'license_reference', digital.subscription_reference);
    setField(form, 'account_reference', digital.admin_email);
    setField(form, 'number_of_seats', digital.seat_count);
    setField(form, 'activation_date', dateVal(digital.start_date));
    setField(form, 'renewal_date', dateVal(digital.plan_end_date));
    setField(form, 'billing_frequency', digital.billing_cycle);
    setField(form, 'purchase_amount', source.approved_amount);
    setField(form, 'currency', source.currency);
    setField(form, 'finance_reference', source.finance_reference);
    setField(form, 'assigned_email', digital.admin_email);
    setField(form, 'auto_renewal', digital.auto_renewal);
    setField(form, 'notes', source.specifications);
    setSourceLocks(form, true);
    form.hidden = false;
    document.getElementById('ams-reg-digital-form-title').textContent = `Register activated plan from ${source.procurement_no}`;
  }

  function fillLifecycleForm(form, data) {
    const war = data.warranty || {};
    const maintenance = data.maintenance || {};
    setField(form, 'warranty_provider', war.provider || '');
    setField(form, 'warranty_status', war.status || '');
    setField(form, 'warranty_start', dateVal(war.start));
    setField(form, 'warranty_end', dateVal(war.end));
    setField(form, 'maintenance_required', maintenance.required ? 1 : 0);
    setField(form, 'maintenance_frequency', maintenance.frequency || 'quarterly');
    setField(form, 'maintenance_interval_days', maintenance.interval_days || '');
    setField(form, 'maintenance_start', dateVal(maintenance.start_date));
    setField(form, 'last_maintenance', dateVal(maintenance.last_maintenance));
    setField(form, 'next_maintenance', dateVal(maintenance.next_scheduled));
    setField(form, 'maintenance_reminder_days', maintenance.reminder_days || 7);
    setField(form, 'maintenance_provider', maintenance.provider || maintenance.vendor || '');
    setField(form, 'maintenance_estimated_cost', maintenance.estimated_cost || '');
    setField(form, 'maintenance_instructions', maintenance.instructions || '');
  }

  function readLifecycleForm(form) {
    if (!form) return {};
    const data = Object.fromEntries(new FormData(form).entries());
    data.maintenance_required = Number(data.maintenance_required || 0);
    return data;
  }

  function renderPhysicalLookup(data) {
    state.lookup = data;
    const source = data.source || {};
    const box = document.getElementById('ams-reg-physical-result');
    const banner = document.getElementById('ams-reg-physical-banner');
    const actions = document.getElementById('ams-reg-physical-actions');
    const lifeForm = document.getElementById('ams-reg-tagged-life-form');
    box.hidden = false;
    document.getElementById('ams-reg-physical-title').textContent = source.asset_name || 'Asset preview';
    document.getElementById('ams-reg-physical-subtitle').textContent = `${source.asset_id || ''} · ${source.source_module || 'Asset API'}`;
    document.getElementById('ams-reg-physical-grid').innerHTML = [
      detail('Asset ID', source.asset_id),
      detail('Tag ID', source.asset_tag_id || source.tag_id || source.asset_id),
      detail('Name', source.asset_name),
      detail('Category', source.category),
      detail('Brand', source.brand),
      detail('Model', source.model),
      detail('Serial number', source.serial_number),
      detail('Branch', source.branch),
      detail('Location', source.location),
      detail('Purchase date', source.purchase_date),
      detail('Assignment', data.employee_assignment?.assigned ? 'Assigned' : 'Unassigned'),
      detail('Registration source', state.physicalSource === 'procurement' ? state.procurement.physical?.procurement_no : 'Asset ID / Tag Lookup'),
    ].join('');

    if (data.already_registered) {
      lifeForm.hidden = true;
      banner.hidden = false;
      banner.className = 'ams-availability-banner warning';
      const reg = data.registration || {};
      banner.innerHTML = `<strong>Already registered</strong><span>${esc(reg.registration_no || '')} · ${esc(reg.display_asset_id || source.asset_id || '')}</span>`;
      actions.innerHTML = '<button type="button" class="ams-btn ams-btn-primary" id="ams-reg-open-tracking">Open Asset Tracking</button>';
      document.getElementById('ams-reg-open-tracking')?.addEventListener('click', () => document.querySelector('[data-page="tracking"]')?.click());
    } else {
      lifeForm.hidden = false;
      fillLifecycleForm(lifeForm, data);
      const procurement = state.physicalSource === 'procurement' ? state.procurement.physical : null;
      if (procurement) {
        setField(lifeForm, 'warranty_provider', procurement.warranty?.provider || lifeForm.elements.warranty_provider?.value);
        setField(lifeForm, 'warranty_status', procurement.warranty?.status || lifeForm.elements.warranty_status?.value);
        setField(lifeForm, 'warranty_start', dateVal(procurement.warranty?.start) || lifeForm.elements.warranty_start?.value);
        setField(lifeForm, 'warranty_end', dateVal(procurement.warranty?.end) || lifeForm.elements.warranty_end?.value);
      }
      banner.hidden = false;
      banner.className = 'ams-availability-banner success';
      banner.innerHTML = `<strong>Ready to register</strong><span>The existing physical identity will be reused${procurement ? ` and linked to ${esc(procurement.procurement_no)}` : ''}.</span>`;
      actions.innerHTML = '<button type="button" class="ams-btn ams-btn-primary" id="ams-reg-physical-submit"><span data-icon="badge-plus"></span>Register Asset</button>';
      document.getElementById('ams-reg-physical-submit')?.addEventListener('click', registerPhysical);
    }
    state.api.icons();
  }

  async function lookupPhysical(identityInput) {
    const identity = document.getElementById(identityInput)?.value?.trim();
    if (!identity) {
      state.api.toast('Scan or enter an Asset ID / Tag Lookup value.', true);
      return;
    }
    try {
      const data = await state.api.get(`registration/lookup?identity=${encodeURIComponent(identity)}`);
      renderPhysicalLookup(data);
    } catch (e) {
      state.api.toast(e.message || 'Asset lookup failed.', true);
    }
  }

  async function registerPhysical() {
    const procurement = state.physicalSource === 'procurement' ? state.procurement.physical : null;
    const identityId = procurement ? 'ams-reg-procurement-physical-identity' : 'ams-reg-physical-identity';
    const identity = document.getElementById(identityId)?.value?.trim() || state.lookup?.source?.asset_id;
    if (!identity) return;
    const payload = { identity, ...readLifecycleForm(document.getElementById('ams-reg-tagged-life-form')) };
    if (procurement) {
      payload.procurement_id = procurement.procurement_id;
      payload.source_module = procurement.source_module;
      payload.source_reference = procurement.source_reference;
    }
    try {
      await state.api.post('registration/physical', payload);
      state.api.toast('Physical asset registered as Available and Unassigned.');
      document.getElementById('ams-reg-physical-result').hidden = true;
      if (procurement) {
        await loadProcurementOptions('physical');
        document.getElementById('ams-reg-physical-procurement-summary').hidden = true;
        document.getElementById('ams-reg-physical-procurement-methods').hidden = true;
      }
    } catch (e) {
      state.api.toast(e.message || 'Registration failed.', true);
    }
  }

  async function registerPhysicalManual(event) {
    event.preventDefault();
    const form = event.target;
    const data = Object.fromEntries(new FormData(form).entries());
    data.maintenance_required = Number(data.maintenance_required || 0);
    try {
      const row = await state.api.post('registration/physical-manual', data);
      state.api.toast(`Physical asset registered with ID ${row.tag_id || row.asset_id || row.display_asset_id || ''}.`);
      const fromProcurement = Number(data.procurement_id || 0) > 0;
      resetRegistrationForm(form);
      form.hidden = true;
      if (fromProcurement) {
        await loadProcurementOptions('physical');
        document.getElementById('ams-reg-physical-procurement-summary').hidden = true;
        document.getElementById('ams-reg-physical-procurement-methods').hidden = true;
      } else {
        selectPhysicalSource('manual');
      }
    } catch (e) {
      state.api.toast(e.message || 'Unable to register physical asset.', true);
    }
  }

  async function registerDigital(event) {
    event.preventDefault();
    const form = event.target;
    const payload = Object.fromEntries(new FormData(form).entries());
    payload.auto_renewal = form.querySelector('[name="auto_renewal"]')?.checked ? 1 : 0;
    payload.number_of_seats = Number(payload.number_of_seats || 1);
    payload.erp_request_id = Number(payload.erp_request_id || 0) || undefined;
    payload.procurement_id = Number(payload.procurement_id || 0) || undefined;
    payload.expiry_date = payload.renewal_date || '';
    try {
      await state.api.post('registration/digital', payload);
      state.api.toast('Digital asset registered as Available and Unassigned.');
      resetRegistrationForm(form);
      form.hidden = true;
      if (state.digitalSource === 'procurement') {
        document.getElementById('ams-reg-digital-procurement-summary').hidden = true;
        await loadProcurementOptions('digital');
      } else {
        selectDigitalSource('manual');
      }
    } catch (e) {
      state.api.toast(e.message || 'Digital registration failed.', true);
    }
  }

  async function loadRecent() {
    const data = await state.api.get('registration/recent?limit=50');
    const tbody = document.getElementById('ams-reg-recent-rows');
    const rows = data.rows || [];
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="8" class="ams-empty">No registered assets yet.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map((row) => `<tr>
      <td>${esc(row.registration_no || row.registration_id)}</td>
      <td><strong>${esc(row.asset_id)}</strong></td>
      <td>${esc(row.asset_name)}</td>
      <td>${esc(label(row.nature))}</td>
      <td>${esc(row.registered_by || '—')}</td>
      <td>${esc(row.registration_date || '')}</td>
      <td><span class="ams-chip ${row.assignment_status === 'assigned' ? 'success' : 'warning'}">${esc(label(row.assignment_status))}</span></td>
      <td><button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-open-reg="${esc(row.asset_id)}">View</button></td>
    </tr>`).join('');
    tbody.querySelectorAll('[data-open-reg]').forEach((button) => button.addEventListener('click', () => {
      document.querySelector('[data-page="tracking"]')?.click();
      setTimeout(() => window.AMSAssetTracking?.openAsset?.(state.api, button.dataset.openReg), 400);
    }));
    state.api.icons();
  }

  function clearPhysicalLookup() {
    state.lookup = null;
    document.getElementById('ams-reg-physical-identity').value = '';
    document.getElementById('ams-reg-physical-result').hidden = true;
    document.getElementById('ams-reg-tagged-life-form').reset();
  }

  async function init(api) {
    state.api = api;
    document.querySelectorAll('[data-reg-tab]').forEach((button) => button.addEventListener('click', () => switchTab(button.dataset.regTab)));
    document.querySelectorAll('[data-physical-source]').forEach((button) => button.addEventListener('click', () => selectPhysicalSource(button.dataset.physicalSource)));
    document.querySelectorAll('[data-digital-source]').forEach((button) => button.addEventListener('click', () => selectDigitalSource(button.dataset.digitalSource)));
    document.getElementById('ams-reg-physical-lookup')?.addEventListener('click', () => lookupPhysical('ams-reg-physical-identity'));
    document.getElementById('ams-reg-procurement-physical-lookup')?.addEventListener('click', () => lookupPhysical('ams-reg-procurement-physical-identity'));
    document.getElementById('ams-reg-physical-clear')?.addEventListener('click', clearPhysicalLookup);
    document.getElementById('ams-reg-physical-identity')?.addEventListener('keydown', (event) => {
      if (event.key === 'Enter') { event.preventDefault(); lookupPhysical('ams-reg-physical-identity'); }
    });
    document.getElementById('ams-reg-procurement-physical-identity')?.addEventListener('keydown', (event) => {
      if (event.key === 'Enter') { event.preventDefault(); lookupPhysical('ams-reg-procurement-physical-identity'); }
    });
    document.getElementById('ams-reg-load-physical-procurement')?.addEventListener('click', () => loadProcurementSource('physical'));
    document.getElementById('ams-reg-load-digital-procurement')?.addEventListener('click', () => loadProcurementSource('digital'));
    document.querySelector('[data-proc-physical-method="api"]')?.addEventListener('click', showPhysicalProcurementApi);
    document.querySelector('[data-proc-physical-method="manual"]')?.addEventListener('click', showPhysicalProcurementManual);
    document.getElementById('ams-reg-physical-manual-form')?.addEventListener('submit', registerPhysicalManual);
    document.getElementById('ams-reg-digital-form')?.addEventListener('submit', registerDigital);
    document.getElementById('ams-reg-refresh')?.addEventListener('click', async () => {
      await Promise.all([loadProcurementOptions('physical'), loadProcurementOptions('digital')]);
      const active = document.querySelector('[data-reg-tab].is-active')?.dataset.regTab;
      if (active === 'recent') await loadRecent();
      state.api.toast('Registration sources refreshed.');
    });

    await Promise.all([loadProcurementOptions('physical'), loadProcurementOptions('digital')]);
    api.icons();
  }

  window.AMSAssetRegistration = { init };
})();
