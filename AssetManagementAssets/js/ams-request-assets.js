(function () {
  'use strict';

  const FALLBACK_META = {
    options: {
      department_id: 0,
      department_name: 'IT',
      role: 'viewer',
      request_for_options: ['myself'],
      physical_categories: [
        'Laptop / Notebook', 'Desktop / Workstation', 'Monitor / Display', 'Mobile / Tablet',
        'Server / Rack Equipment', 'Network Device', 'Storage Device', 'Printer / Scanner',
        'Accessory / Peripheral', 'UPS / Power', 'Other'
      ],
      digital_categories: [
        'Software License', 'SaaS Subscription', 'Cloud Resource', 'Developer Tool / IDE',
        'API / Developer Access', 'Security / VPN Access', 'User Account / Application Access',
        'Domain / Hosting', 'Digital Certificate', 'Other'
      ],
      digital_durations: [
        'Permanent', '30 Days', '90 Days', '6 Months', '1 Year', 'Project Duration', 'Custom'
      ]
    },
    requester: {
      department: 'IT',
      department_id: 0,
      role: 'viewer'
    }
  };

  const state = {
    api: null,
    meta: null,
    onCreated: null
  };

  const esc = (v) => String(v == null ? '' : v).replace(/[&<>'"]/g, (c) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    "'": '&#39;',
    '"': '&quot;'
  }[c]));

  const label = (v) => String(v || '')
    .replace(/_/g, ' ')
    .replace(/\b\w/g, (c) => c.toUpperCase());

  const friendlyLabel = (status) => {
    const map = {
      acquiring: 'Acquiring',
      not_available_right_now: 'Not Available Right Now',
      registering_asset: 'Registering Asset',
      fulfilled: 'Fulfilled',
      not_started: 'Not Started',
      pending_lead: 'Awaiting Team Lead',
      pending: 'Awaiting Admin',
    };
    const key = String(status || '').toLowerCase();
    return map[key] || label(status);
  };

  const approvalHint = (row) => {
    const status = String(row.status || row.request_status || '').toLowerCase();
    const approval = String(row.asset_management_approval_status || row.approval_status || '').toLowerCase();
    if (status === 'draft') return 'Private draft';
    if (approval === 'approved') return 'Approved by AMS';
    if (approval === 'pending_lead') return 'Awaiting Team Lead review';
    if (approval === 'rejected') return 'Rejected';
    return 'Awaiting AMS review';
  };

  const chipClass = (status) => {
    const s = String(status || '').toLowerCase();
    if (['approved','fulfilled','completed','issued','provisioned','in_stock','received'].includes(s)) return 'success';
    if (['rejected','cancelled','out_of_stock','not_available_right_now','not_available','finance_rejected'].includes(s)) return 'danger';
    if (['submitted','under_review','processing','reserved','pending','pending_lead','pending_payment','awaiting_provisioning','procuring','sent','acquiring','registering_asset'].includes(s)) return 'warning';
    return 'info';
  };

  const dateText = (v) => {
    if (!v) return '—';
    const d = new Date(String(v).replace(' ', 'T'));
    return Number.isNaN(d.getTime()) ? esc(v) : d.toLocaleDateString();
  };

  function normalizeMeta(meta) {
    const incoming = meta && meta.options ? meta.options : {};
    return {
      ...FALLBACK_META,
      ...(meta || {}),
      options: {
        ...FALLBACK_META.options,
        ...incoming
      }
    };
  }

  async function loadMeta(api, silent = false) {
    try {
      state.meta = normalizeMeta(await api.get('staff/request-assets/meta'));
    } catch (err) {
      if (!state.meta) state.meta = normalizeMeta(FALLBACK_META);

      if (!silent && api && typeof api.toast === 'function') {
        api.toast(
          'Request options loaded locally. The server metadata endpoint is currently unavailable.',
          true
        );
      }
    }

    return state.meta;
  }

  function fillOptions(select, values, placeholder, preserveValue = true) {
    if (!select) return;

    const previous = preserveValue ? select.value : '';
    select.innerHTML =
      `<option value="">${esc(placeholder)}</option>` +
      (values || [])
        .map((v) => `<option value="${esc(v)}">${esc(v)}</option>`)
        .join('');

    if (previous && Array.from(select.options).some((o) => o.value === previous)) {
      select.value = previous;
    }
  }


  function getAssetType(form) {
    if (!form) return 'physical';
    const select = form.querySelector('select[name="asset_type"]');
    if (select) return select.value || 'physical';
    return form.querySelector('input[name="asset_type"]:checked')?.value || 'physical';
  }

  function setAssetType(form, value) {
    if (!form) return;
    const type = value === 'digital' ? 'digital' : 'physical';
    const select = form.querySelector('select[name="asset_type"]');
    if (select) {
      select.value = type;
      return;
    }
    const radio = form.querySelector(`input[name="asset_type"][value="${type}"]`);
    if (radio) radio.checked = true;
  }

  function syncNatureHint(form, type) {
    const hint = form?.querySelector('#ams-request-nature-hint');
    if (!hint) return;
    hint.textContent = type === 'digital'
      ? 'Software, licenses, subscriptions, accounts, cloud resources or application access.'
      : 'Hardware, devices, equipment, tools, furniture or accessories.';
  }

  function syncOtherCategory() {
    const category = String(document.getElementById('ams-request-category')?.value || '').trim().toLowerCase();
    const wrap = document.getElementById('ams-other-category-wrap');
    const other = document.getElementById('ams-request-category-other');
    const isOther = category === 'other';
    if (wrap) {
      wrap.hidden = !isOther;
      wrap.style.display = isOther ? '' : 'none';
    }
    if (other) {
      other.required = false;
      other.disabled = !isOther;
      if (!isOther) other.value = '';
    }
  }

  function applyRequester(meta) {
    const requester = (meta && meta.requester) || {};
    const options = normalizeMeta(meta).options || {};
    const deptName = requester.department || options.department_name || '';
    const deptId = requester.department_id || options.department_id || '';

    const deptInput = document.getElementById('ams-request-department');
    const deptIdInput = document.getElementById('ams-request-department-id');
    const sharedDept = document.getElementById('ams-shared-department');
    const hint = document.getElementById('ams-request-category-hint');

    if (deptInput) deptInput.value = deptName || '—';
    if (deptIdInput) deptIdInput.value = deptId ? String(deptId) : '';
    if (sharedDept) sharedDept.value = deptName || '';
    if (hint) {
      hint.textContent = deptName
        ? `Categories for ${deptName}. Select Other only if needed.`
        : 'Categories match your department.';
    }
  }

  function syncRequestForOptions(meta) {
    const select = document.getElementById('ams-request-for');
    if (!select) return;
    const options = normalizeMeta(meta).options || {};
    const allowed = options.request_for_options || ['myself'];
    const labels = {
      myself: 'Myself',
      another_employee: 'Another employee',
      team: 'Multiple team members',
      department: 'Department / Shared use',
      location: 'Location / Shared use'
    };
    const current = select.value || 'myself';
    select.innerHTML = allowed.map((v) => `<option value="${esc(v)}">${esc(labels[v] || label(v))}</option>`).join('');
    select.value = allowed.includes(current) ? current : (allowed[0] || 'myself');
  }

  function syncRequestFor() {
    const mode = document.getElementById('ams-request-for')?.value || 'myself';
    const usersWrap = document.getElementById('ams-intended-users-wrap');
    const assignees = document.getElementById('ams-intended-assignees');
    const sharedWrap = document.getElementById('ams-shared-location-wrap');
    // Grid ID only when requesting for someone else (or a team) — not for Myself.
    const showAssignees = mode === 'another_employee' || mode === 'team';
    const showShared = mode === 'department' || mode === 'location';

    if (usersWrap) {
      usersWrap.hidden = !showAssignees;
      usersWrap.style.display = showAssignees ? '' : 'none';
    }
    if (assignees) {
      assignees.required = showAssignees;
      assignees.disabled = !showAssignees;
      if (!showAssignees) {
        assignees.value = '';
      }
      if (mode === 'another_employee') {
        assignees.placeholder = 'Enter Grid ID / employee code, e.g. EMP021';
      } else if (mode === 'team') {
        assignees.placeholder = 'Comma-separated Grid IDs, e.g. EMP021, EMP025';
      }
    }
    if (sharedWrap) {
      sharedWrap.hidden = !showShared;
      sharedWrap.style.display = showShared ? '' : 'none';
    }
    if (showShared) {
      const dept = document.getElementById('ams-request-department')?.value || '';
      const sharedDept = document.getElementById('ams-shared-department');
      if (sharedDept && dept && dept !== '—') sharedDept.value = dept;
    }
  }

  function syncAssetType(form, meta) {
    if (!form) return;

    const options = normalizeMeta(meta).options;
    const type = getAssetType(form);

    const category = document.getElementById('ams-request-category');
    const previousCategory = category ? category.value : '';

    fillOptions(
      category,
      type === 'digital'
        ? options.digital_categories
        : options.physical_categories,
      'Select category',
      false
    );

    if (
      category &&
      previousCategory &&
      Array.from(category.options).some((o) => o.value === previousCategory)
    ) {
      category.value = previousCategory;
    }

    form.querySelectorAll('[data-digital-field]').forEach((el) => {
      el.hidden = type !== 'digital';
    });

    form.querySelectorAll('[data-physical-field]').forEach((el) => {
      el.hidden = type !== 'physical';
    });

    syncNatureHint(form, type);
    syncOtherCategory();
  }

  function configureForm(meta) {
    const form = document.getElementById('ams-request-form');
    if (!form) return;

    const normalized = normalizeMeta(meta);
    const options = normalized.options;

    applyRequester(normalized);
    syncRequestForOptions(normalized);

    fillOptions(
      document.getElementById('ams-digital-duration'),
      options.digital_durations,
      'Select duration'
    );

    syncAssetType(form, normalized);
    syncRequestFor();

    if (form.dataset.typeBound !== '1') {
      form.dataset.typeBound = '1';

      const natureSelect = form.querySelector('select[name="asset_type"]');
      if (natureSelect) {
        natureSelect.addEventListener('change', () => {
          syncAssetType(form, state.meta || normalized);
        });
      }

      form.querySelectorAll('input[name="asset_type"]').forEach((radio) => {
        radio.addEventListener('change', () => {
          syncAssetType(form, state.meta || normalized);
        });
      });

      document.getElementById('ams-request-for')?.addEventListener('change', syncRequestFor);
      document.getElementById('ams-request-category')?.addEventListener('change', syncOtherCategory);
    }

    const minDate = document.getElementById('ams-required-by');
    if (minDate) {
      const now = new Date();
      const localDate = new Date(
        now.getTime() - now.getTimezoneOffset() * 60000
      ).toISOString().slice(0, 10);

      minDate.min = localDate;
    }
  }

  function payloadFromForm(form) {
    const data = new FormData(form);
    const out = {};

    data.forEach((value, key) => {
      out[key] = typeof value === 'string' ? value.trim() : value;
    });

    out.quantity = Number(out.quantity || 1);

    if (String(out.asset_category || '').toLowerCase() === 'other') {
      const other = String(out.asset_category_other || '').trim();
      if (other) out.asset_category = other;
    }

    if (!out.shared_department && out.department_name) {
      out.shared_department = out.department_name;
    }

    return out;
  }

  function resetDialog() {
    const form = document.getElementById('ams-request-form');
    if (!form) return;

    form.reset();

    const requestId = form.querySelector('[name="request_id"]');
    if (requestId) requestId.value = '';

    setAssetType(form, 'physical');
    configureForm(state.meta || FALLBACK_META);
  }

  function populateForm(row) {
    const form = document.getElementById('ams-request-form');
    if (!form || !row) return;

    const type = row.asset_type === 'digital' ? 'digital' : 'physical';
    setAssetType(form, type);

    configureForm(state.meta || FALLBACK_META);
    syncAssetType(form, state.meta || FALLBACK_META);

    const values = {
      request_id: row.id || '',
      asset_category: row.asset_category || '',
      asset_name: row.asset_name || '',
      quantity: row.quantity || 1,
      priority: row.priority || 'normal',
      required_by: row.required_by || '',
      usage_location: row.usage_location || '',
      digital_duration: row.digital_duration || '',
      asset_details: row.asset_details || '',
      business_justification: row.business_justification || ''
    };

    Object.keys(values).forEach((name) => {
      const el = form.querySelector(`[name="${name}"]`);
      if (el) el.value = values[name];
    });
  }

  function showDialog() {
    const dialog = document.getElementById('ams-request-dialog');

    if (!dialog) {
      throw new Error('Asset request form is not available on this page.');
    }

    if (dialog.open) return;

    document.documentElement.classList.add('ams-modal-open');
    document.body.classList.add('ams-modal-open');

    if (typeof dialog.showModal === 'function') {
      dialog.showModal();
    } else {
      dialog.setAttribute('open', 'open');
    }

    requestAnimationFrame(() => {
      const first = dialog.querySelector('select[name="asset_type"]');
      if (first) first.focus({ preventScroll: true });
    });
  }

  function unlockPageScroll() {
    document.documentElement.classList.remove('ams-modal-open');
    document.body.classList.remove('ams-modal-open');
  }

  function closeDialog() {
    const dialog = document.getElementById('ams-request-dialog');
    if (!dialog) return;

    if (typeof dialog.close === 'function' && dialog.open) {
      dialog.close();
    } else {
      dialog.removeAttribute('open');
      unlockPageScroll();
    }
  }

  async function openCreate(api, onCreated) {
    state.api = api;
    state.onCreated = typeof onCreated === 'function' ? onCreated : null;

    // Open immediately. Never wait for the API before making the button work.
    resetDialog();
    configureForm(state.meta || FALLBACK_META);
    showDialog();

    if (api && typeof api.icons === 'function') {
      api.icons();
    }

    // Refresh form metadata in the background.
    const meta = await loadMeta(api, true);
    configureForm(meta);
  }

  async function openEdit(api, id, onCreated) {
    state.api = api;
    state.onCreated = typeof onCreated === 'function' ? onCreated : null;

    await loadMeta(api, true);

    const row = await api.get(`staff/request-assets/${id}`);
    if (row.status !== 'draft') {
      throw new Error('Only draft requests can be edited.');
    }

    resetDialog();
    populateForm(row);
    showDialog();

    if (api && typeof api.icons === 'function') {
      api.icons();
    }
  }

  function bindDialog(api) {
    const dialog = document.getElementById('ams-request-dialog');
    const form = document.getElementById('ams-request-form');

    if (!dialog || !form || form.dataset.bound === '1') return;

    form.dataset.bound = '1';

    dialog.querySelectorAll('[data-request-close]').forEach((button) => {
      button.addEventListener('click', closeDialog);
    });

    dialog.addEventListener('cancel', (event) => {
      event.preventDefault();
      closeDialog();
    });


    dialog.addEventListener('close', unlockPageScroll);

    form.addEventListener('submit', async (event) => {
      event.preventDefault();

      if (!form.reportValidity()) {
        return;
      }

      const button = document.getElementById('ams-submit-request');
      const original = button ? button.innerHTML : '';

      try {
        if (button) {
          button.disabled = true;
          button.textContent = 'Submitting…';
        }

        const row = await api.post(
          'staff/request-assets',
          payloadFromForm(form)
        );

        api.toast(
          String(row.approval_status || row.asset_management_approval_status || '') === 'pending_lead'
            ? `Request ${row.request_no || ''} submitted for Team Lead review.`
            : `Request ${row.request_no || ''} submitted successfully.`
        );

        closeDialog();

        if (state.onCreated) {
          await state.onCreated(row);
        }
      } catch (err) {
        api.toast(
          err.message || 'Unable to submit request.',
          true
        );
      } finally {
        if (button) {
          button.disabled = false;
          button.innerHTML = original;
          api.icons();
        }
      }
    });

    const draft = document.getElementById('ams-save-request-draft');

    if (draft) {
      draft.addEventListener('click', async () => {
        const original = draft.innerHTML;

        try {
          draft.disabled = true;
          draft.textContent = 'Saving…';

          const row = await api.post(
            'staff/request-assets/draft',
            payloadFromForm(form)
          );

          const requestId = form.querySelector('[name="request_id"]');
          if (requestId) {
            requestId.value = row.id || '';
          }

          api.toast(`Draft ${row.request_no || ''} saved.`);

          if (state.onCreated) {
            await state.onCreated(row);
          }
        } catch (err) {
          api.toast(
            err.message || 'Unable to save draft.',
            true
          );
        } finally {
          draft.disabled = false;
          draft.innerHTML = original;
          api.icons();
        }
      });
    }
  }

  function renderSummary(summary) {
    const set = (id, value) => {
      const el = document.getElementById(id);
      if (el) el.textContent = Number(value || 0);
    };

    set('ams-self-total', summary.total);
    set('ams-self-pending', summary.pending);
    set(
      'ams-self-approved',
      Number(summary.approved || 0)
    );
    set(
      'ams-self-closed',
      Number(summary.rejected || 0) + Number(summary.cancelled || 0)
    );
  }

  const detailItem = (key, value, full = false) =>
    `<div class="ams-meta${full ? ' full' : ''}"><span>${esc(key)}</span><strong>${esc(value || '—')}</strong></div>`;

  function detailTimeline(events) {
    if (!events || !events.length) {
      return '<div class="ams-empty-inline">No request events recorded yet.</div>';
    }

    return events.map((event) => `<div class="ams-timeline-item">
      <span class="ams-timeline-dot"></span>
      <div>
        <strong>${esc(event.event_title || label(event.event_key))}</strong>
        <p>${esc(event.event_note || '')}</p>
        <small>${esc(event.created_by_module || 'system')} · ${esc(event.created_at || '')}</small>
      </div>
    </div>`).join('');
  }

  function closeStaffDetail() {
    const dialog = document.getElementById('ams-staff-request-detail-dialog');
    if (!dialog) return;
    if (typeof dialog.close === 'function' && dialog.open) dialog.close();
    else {
      dialog.removeAttribute('open');
      unlockPageScroll();
    }
  }

  function bindStaffDetailDialog() {
    const dialog = document.getElementById('ams-staff-request-detail-dialog');
    if (!dialog || dialog.dataset.bound === '1') return;
    dialog.dataset.bound = '1';
    dialog.querySelectorAll('[data-staff-detail-close]').forEach((button) => {
      button.addEventListener('click', closeStaffDetail);
    });
    dialog.addEventListener('cancel', (event) => {
      event.preventDefault();
      closeStaffDetail();
    });
    dialog.addEventListener('close', unlockPageScroll);
  }

  async function openStaffDetail(api, id, teamRequest = false) {
    const dialog = document.getElementById('ams-staff-request-detail-dialog');
    const title = document.getElementById('ams-staff-request-detail-title');
    const subtitle = document.getElementById('ams-staff-request-detail-subtitle');
    const eyebrow = document.getElementById('ams-staff-request-detail-eyebrow');
    const banner = document.getElementById('ams-staff-request-detail-banner');
    const fields = document.getElementById('ams-staff-request-detail-fields');
    const timeline = document.getElementById('ams-staff-request-detail-timeline');
    if (!dialog || !title || !subtitle || !banner || !fields || !timeline) return;

    try {
      const row = await api.get(teamRequest
        ? `staff/team-requests/${id}`
        : `staff/request-assets/${id}`);
      const payload = row.request_payload || {};
      const approval = row.asset_management_approval_status || row.approval_status || 'pending';
      const fulfillment = row.fulfillment_display_status || row.fulfillment_status || row.display_status || 'not_started';

      if (eyebrow) eyebrow.textContent = teamRequest ? 'Team asset request' : 'My asset request';
      title.textContent = row.request_no || 'Asset request';
      subtitle.textContent = teamRequest
        ? `${row.requester_name || 'Team member'} · ${row.department_name || 'Team request'}`
        : `${row.asset_name || 'Asset request'} · ${dateText(row.submitted_at || row.created_at)}`;
      banner.className = `ams-route-status-banner ${chipClass(approval)}`;
      banner.innerHTML = `<strong>${esc(friendlyLabel(approval))}</strong><span>${esc(row.route_label || approvalHint(row))} · ${esc(friendlyLabel(fulfillment))}</span>`;

      const items = [];
      if (teamRequest) {
        items.push(detailItem('Requested by', row.requester_name));
        items.push(detailItem('Employee / department', [row.employee_code, row.department_name].filter(Boolean).join(' · ')));
      }
      items.push(detailItem('Asset / product', row.asset_name));
      items.push(detailItem('Category', row.asset_category));
      items.push(detailItem('Asset type', label(row.asset_type)));
      items.push(detailItem('Quantity / seats', row.quantity));
      items.push(detailItem('Priority', label(row.priority)));
      items.push(detailItem('Request for', label(row.request_for || payload.request_for || 'myself')));
      items.push(detailItem('Requested', dateText(row.submitted_at || row.created_at)));
      items.push(detailItem('Required by', dateText(row.required_by)));
      items.push(detailItem('Approval', friendlyLabel(approval)));
      items.push(detailItem('Fulfillment', friendlyLabel(fulfillment)));
      if (row.usage_location) items.push(detailItem('Usage location', row.usage_location));
      if (row.digital_duration) items.push(detailItem('Digital duration', row.digital_duration));
      if (payload.intended_assignees) items.push(detailItem('Intended users', payload.intended_assignees, true));
      if (row.rejection_reason) items.push(detailItem('Rejection reason', row.rejection_reason, true));
      if (row.staff_fulfillment_message) items.push(detailItem('Fulfillment message', row.staff_fulfillment_message, true));
      items.push(detailItem('Requirements / specifications', row.asset_details, true));
      items.push(detailItem('Business justification', row.business_justification, true));

      fields.innerHTML = items.join('');
      timeline.innerHTML = detailTimeline(row.events || []);
      document.documentElement.classList.add('ams-modal-open');
      document.body.classList.add('ams-modal-open');
      if (typeof dialog.showModal === 'function') dialog.showModal();
      else dialog.setAttribute('open', 'open');
      api.icons();
    } catch (error) {
      api.toast(error.message || 'Unable to load request details.', true);
    }
  }

  function bindListRowOpeners(tbody, dataName, teamRequest, api) {
    if (!tbody) return;
    const interactive = 'button, a, input, select, textarea, label';
    const dataAttribute = dataName.replace(/[A-Z]/g, (letter) => `-${letter.toLowerCase()}`);
    tbody.querySelectorAll(`[data-${dataAttribute}]`).forEach((row) => {
      const open = () => openStaffDetail(api, Number(row.dataset[dataName]), teamRequest);
      row.addEventListener('click', (event) => {
        if (event.target.closest(interactive)) return;
        open();
      });
      row.addEventListener('keydown', (event) => {
        if (!['Enter', ' '].includes(event.key) || event.target.closest(interactive)) return;
        event.preventDefault();
        open();
      });
    });
  }

  function renderRows(api, rows) {
    const tbody = document.getElementById('ams-my-request-rows');
    if (!tbody) return;

    if (!rows || !rows.length) {
      tbody.innerHTML =
        '<tr><td colspan="7" class="ams-empty">' +
        'No asset requests yet. Use “Request Asset” to create your first request.' +
        '</td></tr>';
      return;
    }

    tbody.innerHTML = rows.map((row) => {
      const canCancel = row.can_cancel !== undefined ? !!row.can_cancel : (row.approval_status !== 'approved' && !['cancelled','rejected','completed','closed'].includes(row.status));

      const canEdit = row.status === 'draft';

      const actions =
        `${canEdit
          ? `<button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-edit-request="${esc(row.id)}">Edit</button>`
          : ''}` +
        `${canCancel
          ? `<button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-cancel-request="${esc(row.id)}">Cancel</button>`
          : ''}`;

      return `<tr class="ams-request-list-row" data-self-request="${esc(row.id)}" tabindex="0" aria-label="Open details for request ${esc(row.request_no)}">
        <td>
          <div class="ams-asset-cell">
            <strong>${esc(row.request_no)}</strong>
            <small>#${esc(row.id)}</small>
          </div>
        </td>
        <td>
          <div class="ams-asset-cell">
            <strong>${esc(row.asset_name || 'Draft request')}</strong>
            <small>${esc(row.asset_category || 'Category not selected')}</small>
          </div>
        </td>
        <td><div class="ams-asset-cell"><span class="ams-chip info">${esc(label(row.asset_type))}</span><small>Priority: ${esc(label(row.priority))}</small></div></td>
        <td><div class="ams-asset-cell"><strong>${dateText(row.submitted_at || row.created_at)}</strong><small>Required by: ${dateText(row.required_by)}</small></div></td>
        <td><div class="ams-asset-cell"><span class="ams-chip ${chipClass(row.asset_management_approval_status || row.approval_status)}">${esc(friendlyLabel(row.asset_management_approval_status || row.approval_status || 'pending'))}</span><small>${esc(approvalHint(row))}</small></div></td>
        <td><div class="ams-asset-cell"><span class="ams-chip ${chipClass(row.fulfillment_display_status || row.fulfillment_status || row.display_status)}">${esc(friendlyLabel(row.fulfillment_display_status || row.fulfillment_status || row.display_status || 'not_started'))}</span><small>${row.status === 'draft' ? 'Not submitted' : esc(
          (String(row.request_status || row.status || '') === 'rejected' && row.rejection_reason)
            ? row.rejection_reason
            : ((String(row.fulfillment_display_status || '') === 'not_available_right_now' && row.staff_fulfillment_message)
              ? row.staff_fulfillment_message
              : (row.route_label || ''))
        )}</small></div></td>
        <td><div class="ams-actions">${actions || '—'}</div></td>
      </tr>`;
    }).join('');

    tbody.querySelectorAll('[data-edit-request]').forEach((button) => {
      button.addEventListener('click', () => {
        openEdit(
          api,
          Number(button.dataset.editRequest),
          () => loadSelf(api)
        ).catch((err) => api.toast(err.message, true));
      });
    });

    tbody.querySelectorAll('[data-cancel-request]').forEach((button) => {
      button.addEventListener('click', async () => {
        if (!window.confirm('Cancel this asset request?')) return;

        try {
          await api.post(
            `staff/request-assets/${button.dataset.cancelRequest}/cancel`,
            {}
          );

          api.toast('Asset request cancelled.');
          await loadSelf(api);
        } catch (err) {
          api.toast(err.message, true);
        }
      });
    });

    bindListRowOpeners(tbody, 'selfRequest', false, api);
  }

  async function loadSelf(api) {
    const data = await api.get('staff/request-assets?limit=25');
    renderSummary(data.summary || {});
    renderRows(api, data.rows || []);
    api.icons();
  }

  function renderLeadRows(api, rows) {
    const tbody = document.getElementById('ams-lead-request-rows');
    if (!tbody) return;

    if (!rows || !rows.length) {
      tbody.innerHTML =
        '<tr><td colspan="6" class="ams-empty">' +
        'No team asset requests awaiting your review.' +
        '</td></tr>';
      return;
    }

    tbody.innerHTML = rows.map((row) => `<tr class="ams-request-list-row" data-team-request="${esc(row.id)}" tabindex="0" aria-label="Open details for request ${esc(row.request_no)}">
      <td>
        <div class="ams-asset-cell">
          <strong>${esc(row.request_no)}</strong>
          <small>#${esc(row.id)}</small>
        </div>
      </td>
      <td>
        <div class="ams-asset-cell">
          <strong>${esc(row.requester_name || 'Team member')}</strong>
          <small>${esc(row.department_name || '')}</small>
        </div>
      </td>
      <td>
        <div class="ams-asset-cell">
          <strong>${esc(row.asset_name || 'Asset request')}</strong>
          <small>${esc(row.asset_category || '')}</small>
        </div>
      </td>
      <td><div class="ams-asset-cell"><span class="ams-chip info">${esc(label(row.asset_type))}</span><small>${esc(label(row.priority))} priority</small></div></td>
      <td>${dateText(row.submitted_at || row.created_at)}</td>
      <td>
        <div class="ams-actions">
          <button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-lead-approve="${esc(row.id)}">Approve</button>
          <button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-lead-reject="${esc(row.id)}">Reject</button>
        </div>
      </td>
    </tr>`).join('');

    tbody.querySelectorAll('[data-lead-approve]').forEach((button) => {
      button.addEventListener('click', async () => {
        if (!window.confirm('Approve this request and forward it to Admin?')) return;
        try {
          await api.post(`staff/request-assets/${button.dataset.leadApprove}/lead-review`, {
            decision: 'approve',
            notes: ''
          });
          api.toast('Request approved and forwarded to Admin.');
          await Promise.all([loadLeadInbox(api), loadSelf(api)]);
        } catch (err) {
          api.toast(err.message || 'Unable to approve request.', true);
        }
      });
    });

    tbody.querySelectorAll('[data-lead-reject]').forEach((button) => {
      button.addEventListener('click', async () => {
        const notes = window.prompt('Rejection reason (required):', '');
        if (notes === null) return;
        if (!String(notes).trim()) {
          api.toast('A rejection reason is required.', true);
          return;
        }
        try {
          await api.post(`staff/request-assets/${button.dataset.leadReject}/lead-review`, {
            decision: 'reject',
            notes: String(notes).trim()
          });
          api.toast('Asset request rejected.');
          await Promise.all([loadLeadInbox(api), loadSelf(api)]);
        } catch (err) {
          api.toast(err.message || 'Unable to reject request.', true);
        }
      });
    });

    bindListRowOpeners(tbody, 'teamRequest', true, api);
  }

  async function loadLeadInbox(api) {
    const section = document.getElementById('ams-lead-request-section');
    const isLead = !!(state.meta && state.meta.requester && state.meta.requester.is_team_lead)
      || String((state.meta && state.meta.requester && state.meta.requester.role) || '').toLowerCase() === 'operator';

    if (!section || !isLead) {
      if (section) section.hidden = true;
      return;
    }

    section.hidden = false;
    const data = await api.get('staff/request-assets/lead-inbox?limit=50');
    renderLeadRows(api, data.rows || []);
    api.icons();
  }

  function bindOpenButton(api) {
    const open = document.getElementById('ams-open-request');
    if (!open || open.dataset.requestBound === '1') return;

    open.dataset.requestBound = '1';

    open.addEventListener('click', () => {
      openCreate(api, () => loadSelf(api))
        .catch((err) => api.toast(
          err.message || 'Unable to open asset request form.',
          true
        ));
    });
  }

  async function init(api) {
    state.api = api;
    state.onCreated = async () => {
      await loadSelf(api);
      await loadLeadInbox(api).catch(() => {});
    };

    // Bind UI first, before ANY API request.
    bindDialog(api);
    bindStaffDetailDialog();
    bindOpenButton(api);
    configureForm(state.meta || FALLBACK_META);

    const refresh = document.getElementById('ams-refresh-my-requests');
    if (refresh && refresh.dataset.requestBound !== '1') {
      refresh.dataset.requestBound = '1';
      refresh.addEventListener('click', () => {
        loadSelf(api).catch((err) => api.toast(
          err.message || 'Unable to refresh requests.',
          true
        ));
      });
    }

    const refreshLead = document.getElementById('ams-refresh-lead-requests');
    if (refreshLead && refreshLead.dataset.requestBound !== '1') {
      refreshLead.dataset.requestBound = '1';
      refreshLead.addEventListener('click', () => {
        loadLeadInbox(api).catch((err) => api.toast(
          err.message || 'Unable to refresh team requests.',
          true
        ));
      });
    }

    try {
      const meta = await loadMeta(api, true);
      configureForm(meta);
    } catch (_) {
      // Fallback options are already available.
    }

    try {
      await loadSelf(api);
      await loadLeadInbox(api);
    } catch (err) {
      api.toast(
        err.message || 'Unable to load recent asset requests.',
        true
      );

      const tbody = document.getElementById('ams-my-request-rows');
      if (tbody) {
        tbody.innerHTML =
          '<tr><td colspan="7" class="ams-empty">' +
          'The request form is available, but recent requests could not be loaded from the server.' +
          '</td></tr>';
      }
    }
  }

  window.AMSRequestAssets = {
    init,
    openCreate,
    openEdit,
    bindDialog
  };
})();
