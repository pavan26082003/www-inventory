(function () {
  'use strict';

  const esc = (v) => String(v == null ? '' : v).replace(/[&<>'"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[c]));
  const label = (v) => String(v || '').replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
  const chip = (v) => ['available', 'active', 'assigned'].includes(String(v)) ? 'success' : ['unavailable', 'retired', 'disposed', 'lost'].includes(String(v)) ? 'danger' : 'warning';
  const dateText = (v) => {
    if (!v) return '—';
    const d = new Date(String(v).replace(' ', 'T'));
    return Number.isNaN(d.getTime()) ? String(v) : d.toLocaleDateString();
  };

  let state = { api: null, assigned: [], accountable: [] };

  function currentUserId() {
    return Number((window.AMS && window.AMS.userId) || (state.api && state.api.cfg && state.api.cfg.userId) || 0);
  }

  function queryParams() {
    const p = new URLSearchParams();
    p.set('assignment_status', 'assigned');
    p.set('limit', '200');
    const uid = currentUserId();
    if (uid > 0) p.set('assigned_to_user_id', String(uid));
    const search = document.getElementById('ams-my-assets-search')?.value.trim();
    const nature = document.getElementById('ams-my-assets-nature')?.value;
    if (search) p.set('search', search);
    if (nature) p.set('nature', nature);
    return p.toString();
  }

  function isShared(row) {
    const scope = String(row.assignment_scope || '').toLowerCase();
    return scope === 'department' || scope === 'location';
  }

  function splitRows(rows) {
    const uid = currentUserId();
    const assigned = [];
    const accountable = [];
    (rows || []).forEach((row) => {
      const empId = Number(row.assigned_to_user_id || row.employee_user_id || 0);
      const headId = Number(row.responsible_head_user_id || 0);
      if (isShared(row) && (headId === uid || empId === uid)) {
        accountable.push(row);
        return;
      }
      if (empId === uid || (headId === uid && !isShared(row))) {
        assigned.push(row);
      }
    });
    return { assigned, accountable };
  }

  function visibleRows() {
    const filter = document.getElementById('ams-my-assets-custody')?.value || '';
    if (filter === 'assigned') return state.assigned;
    if (filter === 'accountability') return state.accountable;
    return state.assigned.concat(state.accountable);
  }

  function assetIdCell(row) {
    const secondary = row.tag_secondary || (row.tag_id && row.tag_id !== row.asset_id ? row.tag_id : (row.external_asset_id && row.external_asset_id !== row.asset_id ? row.external_asset_id : ''));
    return `<div class="ams-asset-cell"><strong>${esc(row.asset_id || row.tag_id)}</strong>${secondary ? `<small>${esc(secondary)}</small>` : ''}</div>`;
  }

  function actionButtons(row) {
    const id = esc(row.asset_id || '');
    return `<div class="ams-actions ams-my-assets-actions">
      <button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-jump="transfer-request" data-asset="${id}"><span data-icon="arrow-left-right"></span>Transfer</button>
      <button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-jump="return-request" data-asset="${id}"><span data-icon="package-minus"></span>Return</button>
      <button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-jump="renewal-and-repairs" data-asset="${id}"><span data-icon="wrench"></span>Repair</button>
    </div>`;
  }

  function bindJumps(root) {
    root.querySelectorAll('[data-jump]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const page = btn.getAttribute('data-jump');
        const asset = btn.getAttribute('data-asset') || '';
        if (asset) {
          try { sessionStorage.setItem('ams_preselect_asset_id', asset); } catch (e) { /* ignore */ }
        }
        if (page && state.api.loadPage) state.api.loadPage(page);
      });
    });
  }

  function custodyMeta(row) {
    if (isShared(row)) {
      return {
        kind: 'Accountability',
        chip: 'warning',
        place: [row.department_name || row.department, row.location_name || row.location, label(row.assignment_scope)].filter(Boolean).join(' · ') || '—',
      };
    }
    return {
      kind: 'Assigned to me',
      chip: 'success',
      place: [row.branch, row.location].filter(Boolean).join(' · ') || '—',
    };
  }

  function emptyMessage() {
    const filter = document.getElementById('ams-my-assets-custody')?.value || '';
    if (filter === 'accountability') return 'No department or location assets list you as the accountability person.';
    if (filter === 'assigned') return 'No assets are assigned to you personally.';
    return 'No assigned assets found.';
  }

  function setSummary() {
    const all = state.assigned.concat(state.accountable);
    const set = (id, value) => {
      const el = document.getElementById(id);
      if (el) el.textContent = Number(value || 0);
    };
    set('ams-my-assets-total', all.length);
    set('ams-my-assets-assigned', state.assigned.length);
    set('ams-my-assets-accountable', state.accountable.length);
    set('ams-my-assets-physical', all.filter((row) => String(row.nature || row.asset_nature).toLowerCase() === 'physical').length);
    set('ams-my-assets-digital', all.filter((row) => String(row.nature || row.asset_nature).toLowerCase() === 'digital').length);
  }

  const detailItem = (key, value, full = false) =>
    `<div class="ams-my-asset-detail${full ? ' full' : ''}"><span>${esc(key)}</span><strong>${esc(value || '—')}</strong></div>`;

  function timeline(events) {
    if (!events || !events.length) return '<div class="ams-empty-inline">No asset history recorded yet.</div>';
    return events.map((event) => `<div class="ams-timeline-item"><span class="ams-timeline-dot"></span><div><strong>${esc(label(event.event_type || event.event_title || event.status || 'Asset event'))}</strong><p>${esc(event.notes || event.event_note || event.description || '')}</p><small>${esc(event.actor_name || event.created_by_name || 'system')} · ${esc(event.created_at || '')}</small></div></div>`).join('');
  }

  function closeDetail() {
    const dialog = document.getElementById('ams-my-asset-dialog');
    if (!dialog) return;
    if (typeof dialog.close === 'function' && dialog.open) dialog.close();
    else dialog.removeAttribute('open');
    document.documentElement.classList.remove('ams-modal-open');
    document.body.classList.remove('ams-modal-open');
  }

  async function openDetail(assetId) {
    const dialog = document.getElementById('ams-my-asset-dialog');
    if (!dialog || !assetId) return;
    try {
      const asset = await state.api.get(`assets/${encodeURIComponent(assetId)}`);
      const registration = asset.registration || {};
      const source = asset.source || {};
      const assignment = asset.employee_assignment || {};
      const digital = asset.digital_details || {};
      const warranty = asset.warranty || {};
      const maintenance = asset.maintenance || {};
      const status = asset.lifecycle_status || asset.assignment_status || 'active';
      const title = document.getElementById('ams-my-asset-detail-title');
      const subtitle = document.getElementById('ams-my-asset-detail-subtitle');
      const eyebrow = document.getElementById('ams-my-asset-detail-eyebrow');
      const statusEl = document.getElementById('ams-my-asset-detail-status');
      const fields = document.getElementById('ams-my-asset-detail-fields');
      const timelineEl = document.getElementById('ams-my-asset-detail-timeline');
      const actions = document.getElementById('ams-my-asset-detail-actions');

      if (title) title.textContent = asset.asset_name || registration.asset_name || 'Asset';
      if (subtitle) subtitle.textContent = `${asset.asset_id || registration.asset_id || assetId} · ${asset.category || registration.category || 'Uncategorised'}`;
      if (eyebrow) eyebrow.textContent = `${label(asset.nature || asset.asset_nature)} asset`;
      if (statusEl) {
        statusEl.className = `ams-my-asset-status ${chip(status)}`;
        statusEl.innerHTML = `<strong>${esc(label(status))}</strong><span>${esc(asset.availability_label || asset.assignment_status || 'Assigned asset')}</span>`;
      }

      const details = [
        detailItem('Asset ID / tag', asset.asset_id || registration.asset_id || assetId),
        detailItem('Asset name', asset.asset_name || registration.asset_name),
        detailItem('Nature', label(asset.nature || asset.asset_nature)),
        detailItem('Category', asset.category || registration.category),
        detailItem('Serial / licence', asset.serial_or_license || registration.serial_or_license || source.serial_number || digital.license_reference),
        detailItem('Custody', label(asset.assignment_scope || assignment.assignment_scope || asset.assignment_status)),
        detailItem('Assigned to', assignment.employee_name || asset.employee_name || asset.assigned_to_name),
        detailItem('Employee code', assignment.employee_code || asset.employee_code),
        detailItem('Department', assignment.department_name || asset.department_name || asset.department),
        detailItem('Branch / location', [asset.branch, asset.location || asset.location_name].filter(Boolean).join(' · ')),
        detailItem('Assigned on', dateText(assignment.assigned_at || asset.assigned_at)),
        detailItem('Lifecycle', label(asset.lifecycle_status)),
      ];
      if (String(asset.nature || asset.asset_nature).toLowerCase() === 'digital') {
        details.push(detailItem('Plan / edition', digital.plan_edition));
        details.push(detailItem('Provider', digital.provider_vendor));
        details.push(detailItem('Expiry', dateText(digital.expiry_date)));
        details.push(detailItem('Renewal', dateText(digital.renewal_date)));
        details.push(detailItem('Seats', digital.total_seats ? `${digital.assigned_seats || 0} assigned of ${digital.total_seats}` : '—'));
      } else {
        details.push(detailItem('Warranty end', dateText(warranty.end || warranty.end_date || warranty.expiry_date)));
        details.push(detailItem('Next maintenance', dateText(maintenance.next_due || maintenance.next_due_date)));
      }
      details.push(detailItem('Notes', asset.notes || registration.notes, true));
      if (fields) fields.innerHTML = details.join('');
      if (timelineEl) timelineEl.innerHTML = timeline(asset.timeline || []);
      if (actions) {
        actions.innerHTML = actionButtons(asset);
        bindJumps(actions);
      }

      document.documentElement.classList.add('ams-modal-open');
      document.body.classList.add('ams-modal-open');
      if (typeof dialog.showModal === 'function') dialog.showModal();
      else dialog.setAttribute('open', 'open');
      state.api.icons();
    } catch (error) {
      state.api.toast(error.message || 'Unable to load asset details.', true);
    }
  }

  function render() {
    const tbody = document.getElementById('ams-my-assets-rows');
    if (!tbody) return;
    const rows = visibleRows();
    const count = document.getElementById('ams-my-assets-count');
    if (count) count.textContent = `${rows.length} asset${rows.length === 1 ? '' : 's'}`;
    if (!rows.length) {
      tbody.innerHTML = `<tr><td colspan="6" class="ams-empty">${esc(emptyMessage())}</td></tr>`;
      return;
    }
    tbody.innerHTML = rows.map((r) => {
      const meta = custodyMeta(r);
      return `<tr class="ams-my-assets-list-row" data-my-asset-row="${esc(r.asset_id || r.tag_id)}" tabindex="0" aria-label="Open details for ${esc(r.asset_name || r.asset_id)}">
        <td data-label="Asset"><div class="ams-asset-cell"><strong>${esc(r.asset_name || '—')}</strong><small>${esc(r.asset_id || r.tag_id)}${r.tag_secondary ? ' · ' + esc(r.tag_secondary) : ''}</small></div></td>
        <td data-label="Type & category"><div class="ams-asset-cell"><strong>${esc(label(r.nature || r.asset_nature))}</strong><small>${esc(r.category || r.category_name || '—')}</small></div></td>
        <td data-label="Custody"><span class="ams-chip ${meta.chip}">${esc(meta.kind)}</span></td>
        <td data-label="Location">${esc(meta.place)}</td>
        <td data-label="Status"><span class="ams-chip ${chip(r.lifecycle_status || r.assignment_status)}">${esc(label(r.lifecycle_status || r.assignment_status))}</span></td>
        <td data-label="Actions" class="ams-my-assets-actions-cell">${actionButtons(r)}</td>
      </tr>`;
    }).join('');
    bindJumps(tbody);
    tbody.querySelectorAll('[data-my-asset-row]').forEach((row) => {
      const open = () => openDetail(row.dataset.myAssetRow);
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
    if (state.api && state.api.icons) state.api.icons();
  }

  async function load() {
    const data = await state.api.get(`assets?${queryParams()}`);
    const rows = Array.isArray(data) ? data : (data.rows || data.assets || []);
    const split = splitRows(rows);
    state.assigned = split.assigned;
    state.accountable = split.accountable;
    setSummary();
    render();
  }

  async function init(api) {
    if (!document.getElementById('ams-my-assets-root')) return;
    state.api = api;
    document.getElementById('ams-my-assets-refresh')?.addEventListener('click', () => load().catch((e) => api.toast(e.message, true)));
    document.getElementById('ams-my-assets-filter-refresh')?.addEventListener('click', () => load().catch((e) => api.toast(e.message, true)));
    document.getElementById('ams-my-assets-search')?.addEventListener('input', () => {
      clearTimeout(state._t);
      state._t = setTimeout(() => load().catch((e) => api.toast(e.message, true)), 300);
    });
    document.getElementById('ams-my-assets-nature')?.addEventListener('change', () => load().catch((e) => api.toast(e.message, true)));
    document.getElementById('ams-my-assets-custody')?.addEventListener('change', () => render());
    const dialog = document.getElementById('ams-my-asset-dialog');
    if (dialog && dialog.dataset.bound !== '1') {
      dialog.dataset.bound = '1';
      dialog.querySelectorAll('[data-my-asset-close]').forEach((button) => button.addEventListener('click', closeDetail));
      dialog.addEventListener('cancel', (event) => { event.preventDefault(); closeDetail(); });
      dialog.addEventListener('close', () => {
        document.documentElement.classList.remove('ams-modal-open');
        document.body.classList.remove('ams-modal-open');
      });
    }
    try {
      await load();
    } catch (e) {
      api.toast(e.message || 'Unable to load assigned assets.', true);
      state.assigned = [];
      state.accountable = [];
      render();
    }
    api.icons();
  }

  window.AMSMyAssets = { init };
})();
