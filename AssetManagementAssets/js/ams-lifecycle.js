(function () {
  'use strict';

  const esc = (v) => String(v == null ? '' : v).replace(/[&<>'"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[c]));
  const label = (v) => String(v || '').replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
  const chip = (v) => {
    const s = String(v || '').toLowerCase();
    if (['completed', 'approved', 'renewed', 'closed', 'active', 'resolved'].includes(s)) return 'success';
    if (['rejected', 'cancelled', 'beyond_repair', 'expired', 'payment_failed'].includes(s)) return 'danger';
    if (['auto_renew', 'available'].includes(s)) return 'info';
    return 'warning';
  };

  let state = { api: null, mode: '', role: 'admin', tab: 'inbox', repairs: [], rnwTab: 'upcoming' };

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
  function setKpis(obj, attr) {
    document.querySelectorAll(`[${attr}]`).forEach((el) => {
      const key = el.getAttribute(attr);
      el.textContent = String(obj && obj[key] != null ? obj[key] : 0);
    });
  }

  /* ===================== ADMIN REPAIRS ===================== */

  async function loadAdminRepairs() {
    const search = document.getElementById('ams-ar-search')?.value.trim() || '';
    let q = 'ops?type=maintenance';
    if (search) q += `&search=${encodeURIComponent(search)}`;
    const [overview, data] = await Promise.all([
      state.api.get('lifecycle/overview'),
      state.api.get(q),
    ]);
    setKpis(overview, 'data-ar-kpi');
    state.repairs = data.rows || [];
    renderAdminRepairRows();
  }

  function filterRepairRows() {
    const open = new Set(['submitted', 'under_review', 'more_info_required', 'approved', 'waiting_finance', 'waiting_procurement', 'finance_rejected', 'on_hold', 'in_progress']);
    const active = new Set(['waiting_handover', 'received_for_repair', 'under_diagnosis', 'waiting_warranty', 'waiting_parts', 'under_repair', 'vendor_service', 'testing']);
    const finance = new Set(['waiting_finance', 'finance_rejected', 'on_hold', 'waiting_procurement']);
    const closed = new Set(['completed', 'closed', 'resolved', 'returned_to_service', 'beyond_repair', 'rejected', 'cancelled']);
    const rows = state.repairs || [];
    if (state.tab === 'active') return rows.filter((r) => active.has(String(r.status || '').toLowerCase()));
    if (state.tab === 'finance') return rows.filter((r) => finance.has(String(r.status || '').toLowerCase()));
    if (state.tab === 'closed') return rows.filter((r) => closed.has(String(r.status || '').toLowerCase()));
    return rows.filter((r) => open.has(String(r.status || '').toLowerCase()) || active.has(String(r.status || '').toLowerCase()) || finance.has(String(r.status || '').toLowerCase()));
  }

  function renderAdminRepairRows() {
    const tbody = document.getElementById('ams-ar-rows');
    if (!tbody) return;
    const list = filterRepairRows();
    if (!list.length) {
      tbody.innerHTML = '<tr><td colspan="8" class="ams-empty">No repair requests in this queue.</td></tr>';
      return;
    }
    tbody.innerHTML = list.map((r) => {
      const d = r.details || {};
      const w = (d.warranty_snapshot && d.warranty_snapshot.status) || d.warranty_status || '—';
      return `<tr>
        <td><div class="ams-asset-cell"><strong>${esc(r.ticket_no)}</strong><small>${esc(d.problem_type || d.issue_type || '')}</small></div></td>
        <td><div class="ams-asset-cell"><strong>${esc(r.asset_name || '—')}</strong><small>${esc(r.asset_id || '')}</small></div></td>
        <td>${esc(r.employee_name || '—')}</td>
        <td>${esc(label(d.severity || r.priority))}</td>
        <td><small>Warranty: ${esc(w)}</small></td>
        <td><span class="ams-chip ${chip(r.status)}">${esc(label(r.status))}</span></td>
        <td>${esc((r.created_at || '').toString().slice(0, 16).replace('T', ' '))}</td>
        <td><button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-ar-open="${esc(r.id)}">Review</button></td>
      </tr>`;
    }).join('');
    tbody.querySelectorAll('[data-ar-open]').forEach((btn) => {
      btn.addEventListener('click', () => openAdminRepair(Number(btn.getAttribute('data-ar-open'))));
    });
  }

  function openAdminRepair(id) {
    const row = (state.repairs || []).find((r) => Number(r.id) === id);
    if (!row) return;
    const d = row.details || {};
    document.getElementById('ams-ar-detail-title').textContent = row.ticket_no || 'Repair';
    document.getElementById('ams-ar-detail-sub').textContent = `${row.asset_name || ''} · ${label(row.status)}`;
    const body = document.getElementById('ams-ar-detail-body');
    body.innerHTML = `
      <section class="ams-ops-transfer-block">
        <h3>Overview</h3>
        <div class="ams-form-grid">
          <div><span class="ams-muted">Asset</span><strong>${esc(row.asset_name || '—')} (${esc(row.asset_id || '')})</strong></div>
          <div><span class="ams-muted">Reporter</span><strong>${esc(row.employee_name || '—')}</strong></div>
          <div><span class="ams-muted">Severity</span><strong>${esc(label(d.severity || row.priority))}</strong></div>
          <div><span class="ams-muted">Usability</span><strong>${esc(label(d.asset_usability || '—'))}</strong></div>
          <div><span class="ams-muted">Department</span><strong>${esc(d.department_name || '—')}</strong></div>
          <div><span class="ams-muted">Location</span><strong>${esc(d.location_name || '—')}</strong></div>
        </div>
        <p style="margin-top:10px">${esc(row.reason || '')}</p>
        ${d.symptoms ? `<p><small>Symptoms: ${esc(d.symptoms)}</small></p>` : ''}
        ${d.rejection_reason ? `<p class="ams-text-danger"><strong>Rejected:</strong> ${esc(d.rejection_reason)}</p>` : ''}
      </section>
      <section class="ams-ops-transfer-block">
        <h3>Warranty check</h3>
        <div class="ams-form-grid">
          <div><span class="ams-muted">Warranty</span><strong>${esc((d.warranty_snapshot && (d.warranty_snapshot.status || d.warranty_snapshot.provider)) || d.warranty_status || '—')}</strong></div>
          <div><span class="ams-muted">Warranty end</span><strong>${esc((d.warranty_snapshot && d.warranty_snapshot.end) || '—')}</strong></div>
        </div>
        <div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap">
          <button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-ar-goto-track="${esc(row.asset_id || '')}">Edit asset in Tracking</button>
        </div>
      </section>
      <section class="ams-ops-transfer-block">
        <h3>Tag files to this asset</h3>
        <div class="ams-form-grid">
          <label><span>Type</span>
            <select id="ams-ar-doc-type">
              <option value="warranty">Warranty</option>
              <option value="service_report">Service report</option>
              <option value="quotation">Quotation</option>
              <option value="invoice">Invoice</option>
              <option value="receipt">Receipt</option>
              <option value="claim">Claim</option>
              <option value="other">Other</option>
            </select>
          </label>
          <label><span>File</span><input type="file" id="ams-ar-doc-file" accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx"></label>
          <label class="full"><span>Notes</span><input type="text" id="ams-ar-doc-notes"></label>
        </div>
        <div style="margin-top:8px"><button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" id="ams-ar-doc-upload">Upload</button></div>
        <div id="ams-ar-docs-list" style="margin-top:10px"></div>
      </section>
      <section class="ams-ops-transfer-block">
        <h3>Admin actions</h3>
        <div class="ams-form-grid">
          <label><span>Status</span>
            <select id="ams-ar-status">
              <option value="under_review">Under review</option>
              <option value="approved">Approve</option>
              <option value="rejected">Reject</option>
              <option value="waiting_handover">Waiting for handover</option>
              <option value="under_repair">Under repair</option>
              <option value="testing">Testing</option>
              <option value="completed">Complete / close</option>
              <option value="beyond_repair">Beyond economic repair</option>
              <option value="waiting_finance">Waiting finance</option>
              <option value="finance_rejected">Finance rejected</option>
            </select>
          </label>
          <label><span>Service route</span>
            <select id="ams-ar-route">
              <option value="">— choose after approve —</option>
              <option value="warranty">Warranty covered</option>
              <option value="paid">Paid service</option>
            </select>
          </label>
          <label><span>Estimated / paid amount</span><input type="number" step="0.01" id="ams-ar-cost" placeholder="Send to Finance if paid"></label>
          <label><span>Outcome</span>
            <select id="ams-ar-outcome">
              <option value="repaired">Repaired</option>
              <option value="partially_repaired">Partially repaired</option>
              <option value="returned_to_service">Returned to service</option>
              <option value="beyond_economic_repair">Beyond economic repair</option>
            </select>
          </label>
          <label class="full"><span>Resolution / rejection reason</span><textarea id="ams-ar-note" rows="2"></textarea></label>
          <label class="ams-check full"><input type="checkbox" id="ams-ar-finance"> Payment involved — create Finance child request</label>
        </div>
      </section>
    `;

    const assetId = row.asset_id || '';
    if (assetId) {
      state.api.get(`lifecycle/assets/${encodeURIComponent(assetId)}/documents`).then((res) => {
        const docs = res.rows || [];
        const box = document.getElementById('ams-ar-docs-list');
        if (!box) return;
        box.innerHTML = docs.length
          ? docs.map((x) => `<div><a href="${esc(x.download_url || '#')}" target="_blank">${esc(x.file_name)}</a> <small>(${esc(x.doc_type)})</small></div>`).join('')
          : '<small class="ams-muted">No files tagged yet.</small>';
      }).catch(() => {});
    }

    body.querySelector('[data-ar-goto-track]')?.addEventListener('click', () => {
      closeDialog(document.getElementById('ams-ar-detail-dialog'));
      if (state.api.loadPage) state.api.loadPage('tracking');
    });
    document.getElementById('ams-ar-doc-upload')?.addEventListener('click', async () => {
      if (!assetId) return;
      const fileInput = document.getElementById('ams-ar-doc-file');
      if (!fileInput?.files?.length) {
        state.api.toast('Choose a file first.', true);
        return;
      }
      try {
        const fd = new FormData();
        fd.append('file', fileInput.files[0]);
        fd.append('doc_type', document.getElementById('ams-ar-doc-type')?.value || 'other');
        fd.append('notes', document.getElementById('ams-ar-doc-notes')?.value || '');
        fd.append('ops_ticket_id', String(row.id));
        await state.api.postForm(`lifecycle/assets/${encodeURIComponent(assetId)}/documents`, fd);
        state.api.toast('File tagged to asset.');
        openAdminRepair(id);
      } catch (e) {
        state.api.toast(e.message || 'Upload failed.', true);
      }
    });

    const actions = document.getElementById('ams-ar-detail-actions');
    actions.innerHTML = `
      <button type="button" class="ams-btn ams-btn-secondary" data-ams-ar-close>Close</button>
      <button type="button" class="ams-btn ams-btn-primary" id="ams-ar-save">Save</button>
    `;
    actions.querySelector('[data-ams-ar-close]')?.addEventListener('click', () => closeDialog(document.getElementById('ams-ar-detail-dialog')));
    document.getElementById('ams-ar-save')?.addEventListener('click', async () => {
      try {
        const status = document.getElementById('ams-ar-status')?.value;
        const payload = {
          status,
          resolution: document.getElementById('ams-ar-note')?.value.trim() || '',
          rejection_reason: document.getElementById('ams-ar-note')?.value.trim() || '',
          service_route: document.getElementById('ams-ar-route')?.value || '',
          estimated_cost: document.getElementById('ams-ar-cost')?.value || '',
          outcome: document.getElementById('ams-ar-outcome')?.value || '',
          request_finance: !!document.getElementById('ams-ar-finance')?.checked,
        };
        if (status === 'finance_rejected') payload.finance_decision = 'rejected';
        await state.api.post(`ops/${row.id}/status`, payload);
        state.api.toast('Repair updated.');
        closeDialog(document.getElementById('ams-ar-detail-dialog'));
        await loadAdminRepairs();
      } catch (e) {
        state.api.toast(e.message || 'Update failed.', true);
      }
    });
    openDialog(document.getElementById('ams-ar-detail-dialog'));
    state.api.icons();
  }

  async function initAdminRepairs() {
    state.tab = 'inbox';
    document.querySelectorAll('#ams-ar-tabs [data-ar-tab]').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.tab = btn.getAttribute('data-ar-tab');
        document.querySelectorAll('#ams-ar-tabs [data-ar-tab]').forEach((b) => b.classList.toggle('is-active', b === btn));
        renderAdminRepairRows();
      });
    });
    document.getElementById('ams-ar-refresh')?.addEventListener('click', () => loadAdminRepairs().catch((e) => state.api.toast(e.message, true)));
    document.getElementById('ams-ar-apply')?.addEventListener('click', () => loadAdminRepairs().catch((e) => state.api.toast(e.message, true)));
    document.querySelectorAll('[data-ams-ar-close]').forEach((b) => b.addEventListener('click', () => closeDialog(document.getElementById('ams-ar-detail-dialog'))));
    await loadAdminRepairs();
  }

  /* ===================== ADMIN MAINTENANCE ===================== */

  async function loadMaintenanceDue() {
    const data = await state.api.get('lifecycle/due-board');
    setKpis(data.kpis || {}, 'data-mn-kpi');
    const search = (document.getElementById('ams-mn-due-search')?.value.trim() || '').toLowerCase();
    let rows = (data.rows || []).filter((r) => r.needs_maintenance && !r.needs_renewal && !r.maintenance_in_progress);
    if (search) {
      rows = rows.filter((r) => `${r.asset_id} ${r.asset_name} ${r.department}`.toLowerCase().includes(search));
    }
    const tbody = document.getElementById('ams-mn-due-rows');
    if (!tbody) return;
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="ams-empty">No assets currently need scheduled maintenance.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map((r) => `<tr>
      <td><div class="ams-asset-cell"><strong>${esc(r.asset_name)}</strong><small>${esc(r.asset_id)}</small></div></td>
      <td>${esc(label(r.maintenance_frequency || 'scheduled'))}</td>
      <td><span class="ams-chip ${chip(r.service_signal)}">${esc(r.service_signal)}</span></td>
      <td>${esc(r.service_signal_date || '—')}</td>
      <td>${r.service_signal_days == null ? '—' : esc(r.service_signal_days)}</td>
      <td>${esc(r.department || '—')}</td>
      <td>
        ${r.maintenance_schedule_id ? `<button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-mn-start="${esc(r.maintenance_schedule_id)}">Start maintenance</button>` : ''}
        <button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-ams-goto="tracking">Tracking</button>
      </td>
    </tr>`).join('');
    tbody.querySelectorAll('[data-ams-goto]').forEach((btn) => {
      btn.addEventListener('click', () => state.api.loadPage?.(btn.getAttribute('data-ams-goto')));
    });
    tbody.querySelectorAll('[data-mn-start]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        try {
          await state.api.post(`lifecycle/schedules/${btn.getAttribute('data-mn-start')}/start`, {});
          state.api.toast('Maintenance started.');
          switchMnTab(state.tab || 'due');
        } catch (e) {
          state.api.toast(e.message || 'Unable to start maintenance.', true);
        }
      });
    });
  }

  async function loadMnInProgress() {
    const data = await state.api.get('lifecycle/schedules?status=in_progress');
    const rows = data.rows || [];
    const tbody = document.getElementById('ams-mn-progress-rows');
    if (!tbody) return;
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="ams-empty">No maintenance in progress.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map((r) => `<tr>
      <td><div class="ams-asset-cell"><strong>${esc(r.asset_name || '—')}</strong><small>${esc(r.display_asset_id || '')}</small></div></td>
      <td>${esc(label(r.frequency))}</td>
      <td>${esc(r.updated_at || '—')}</td>
      <td>${esc(r.next_scheduled_at || '—')}</td>
      <td>${esc(r.provider || '—')}</td>
      <td><button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-mn-complete="${esc(r.id)}" data-mn-name="${esc(r.asset_name || r.display_asset_id)}">Complete</button></td>
    </tr>`).join('');
    tbody.querySelectorAll('[data-mn-complete]').forEach((btn) => {
      btn.addEventListener('click', () => {
        document.getElementById('ams-mn-complete-id').value = btn.getAttribute('data-mn-complete');
        document.getElementById('ams-mn-complete-title').textContent = btn.getAttribute('data-mn-name') || 'Update asset';
        document.getElementById('ams-mn-complete-on').value = new Date().toISOString().slice(0, 10);
        document.getElementById('ams-mn-complete-provider').value = '';
        document.getElementById('ams-mn-complete-work').value = '';
        openDialog(document.getElementById('ams-mn-complete-dialog'));
        state.api.icons();
      });
    });
  }

  async function loadMnSchedules() {
    const search = document.getElementById('ams-mn-plan-search')?.value.trim() || '';
    const status = document.getElementById('ams-mn-plan-status')?.value || '';
    const p = new URLSearchParams();
    if (search) p.set('search', search);
    if (status) p.set('status', status);
    const q = 'lifecycle/schedules' + (p.toString() ? `?${p}` : '');
    const data = await state.api.get(q);
    const rows = data.rows || [];
    const tbody = document.getElementById('ams-mn-plan-rows');
    if (!tbody) return;
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="ams-empty">No schedules. Create a plan for maintainable assets.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map((r) => `<tr>
      <td><div class="ams-asset-cell"><strong>${esc(r.asset_name || '—')}</strong><small>${esc(r.display_asset_id || '')}</small></div></td>
      <td>${esc(label(r.frequency))}</td>
      <td>${esc(r.last_maintenance_at || '—')}</td>
      <td>${esc(r.next_scheduled_at || '—')}</td>
      <td><span class="ams-chip ${chip(r.due_status)}">${esc(label(r.due_status))}</span></td>
      <td>${esc(r.provider || '—')}</td>
      <td>
        ${String(r.status) === 'in_progress'
          ? `<button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-mn-complete="${esc(r.id)}" data-mn-name="${esc(r.asset_name || r.display_asset_id)}">Complete</button>`
          : `<button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-mn-start-plan="${esc(r.id)}">Start</button>
             <button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-mn-complete="${esc(r.id)}" data-mn-name="${esc(r.asset_name || r.display_asset_id)}">Complete</button>`}
      </td>
    </tr>`).join('');
    tbody.querySelectorAll('[data-mn-start-plan]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        try {
          await state.api.post(`lifecycle/schedules/${btn.getAttribute('data-mn-start-plan')}/start`, {});
          state.api.toast('Maintenance started.');
          switchMnTab(state.tab || 'plans');
        } catch (e) {
          state.api.toast(e.message || 'Unable to start maintenance.', true);
        }
      });
    });
    tbody.querySelectorAll('[data-mn-complete]').forEach((btn) => {
      btn.addEventListener('click', () => {
        document.getElementById('ams-mn-complete-id').value = btn.getAttribute('data-mn-complete');
        document.getElementById('ams-mn-complete-title').textContent = btn.getAttribute('data-mn-name') || 'Update asset';
        document.getElementById('ams-mn-complete-on').value = new Date().toISOString().slice(0, 10);
        document.getElementById('ams-mn-complete-provider').value = '';
        document.getElementById('ams-mn-complete-work').value = '';
        openDialog(document.getElementById('ams-mn-complete-dialog'));
        state.api.icons();
      });
    });
  }

  async function loadMnRenewals() {
    const data = await state.api.get('lifecycle/renewals?tab=upcoming');
    const rows = data.rows || [];
    const tbody = document.getElementById('ams-mn-rnw-rows');
    if (!tbody) return;
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="ams-empty">No upcoming digital renewals. Scan expiries or open Renewals.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map((r) => `<tr>
      <td><div class="ams-asset-cell"><strong>${esc(r.asset_name)}</strong><small>${esc(r.display_asset_id)}</small></div></td>
      <td>${esc(r.product_plan || '—')}</td>
      <td>${esc(r.current_expiry || '—')}</td>
      <td>${r.days_remaining == null ? '—' : esc(r.days_remaining)}</td>
      <td><span class="ams-chip ${chip(r.status)}">${esc(label(r.status))}</span></td>
      <td><button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-ams-goto="renewal-and-repairs">Open</button></td>
    </tr>`).join('');
    tbody.querySelectorAll('[data-ams-goto]').forEach((btn) => {
      btn.addEventListener('click', () => state.api.loadPage?.(btn.getAttribute('data-ams-goto')));
    });
  }

  async function loadMnCoverage() {
    const filter = document.getElementById('ams-mn-cov-filter')?.value || '';
    const q = filter ? `lifecycle/coverage?filter=${encodeURIComponent(filter)}` : 'lifecycle/coverage';
    const data = await state.api.get(q);
    const rows = data.rows || [];
    const tbody = document.getElementById('ams-mn-cov-rows');
    if (!tbody) return;
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="5" class="ams-empty">No coverage rows.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map((r) => `<tr>
      <td><div class="ams-asset-cell"><strong>${esc(r.asset_name)}</strong><small>${esc(r.asset_id)}</small></div></td>
      <td><span class="ams-chip ${chip(r.warranty_status)}">${esc(r.warranty_status)}</span></td>
      <td>${esc(r.warranty_end || '—')}</td>
      <td>${esc(r.next_maintenance || '—')}</td>
      <td><button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-ams-goto="tracking">Tracking</button></td>
    </tr>`).join('');
    tbody.querySelectorAll('[data-ams-goto]').forEach((btn) => {
      btn.addEventListener('click', () => state.api.loadPage?.(btn.getAttribute('data-ams-goto')));
    });
  }

  function switchMnTab(tab) {
    state.tab = tab;
    document.querySelectorAll('#ams-mn-tabs [data-mn-tab]').forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-mn-tab') === tab));
    document.querySelectorAll('#ams-lifecycle-root [data-mn-panel]').forEach((p) => {
      p.hidden = p.getAttribute('data-mn-panel') !== tab;
    });
    if (tab === 'due') loadMaintenanceDue().catch((e) => state.api.toast(e.message, true));
    if (tab === 'progress') loadMnInProgress().catch((e) => state.api.toast(e.message, true));
    if (tab === 'plans') loadMnSchedules().catch((e) => state.api.toast(e.message, true));
    if (tab === 'coverage') loadMnCoverage().catch((e) => state.api.toast(e.message, true));
  }

  async function initMaintenance() {
    document.querySelectorAll('#ams-mn-tabs [data-mn-tab]').forEach((btn) => {
      btn.addEventListener('click', () => switchMnTab(btn.getAttribute('data-mn-tab')));
    });
    document.getElementById('ams-mn-refresh')?.addEventListener('click', () => switchMnTab(state.tab || 'due'));
    document.getElementById('ams-mn-due-apply')?.addEventListener('click', () => loadMaintenanceDue().catch((e) => state.api.toast(e.message, true)));
    document.getElementById('ams-mn-plan-apply')?.addEventListener('click', () => loadMnSchedules().catch((e) => state.api.toast(e.message, true)));
    document.getElementById('ams-mn-cov-apply')?.addEventListener('click', () => loadMnCoverage().catch((e) => state.api.toast(e.message, true)));
    document.getElementById('ams-mn-sched-new')?.addEventListener('click', () => {
      document.getElementById('ams-mn-sched-form')?.reset();
      openDialog(document.getElementById('ams-mn-sched-dialog'));
      state.api.icons();
    });
    document.getElementById('ams-mn-open-auto-queue')?.addEventListener('click', () => {
      try {
        sessionStorage.setItem('ams_mc_prefer_tab', 'maintenance');
      } catch (e) { /* ignore */ }
      if (typeof state.api?.loadPage === 'function') state.api.loadPage('renewal-and-repairs');
      else document.querySelector('[data-page="renewal-and-repairs"]')?.click();
    });
    document.querySelectorAll('[data-ams-mn-sched-close]').forEach((b) => b.addEventListener('click', () => closeDialog(document.getElementById('ams-mn-sched-dialog'))));
    document.querySelectorAll('[data-ams-mn-complete-close]').forEach((b) => b.addEventListener('click', () => closeDialog(document.getElementById('ams-mn-complete-dialog'))));
    document.getElementById('ams-mn-sched-form')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const payload = Object.fromEntries(new FormData(e.target).entries());
      try {
        await state.api.post('lifecycle/schedules', payload);
        state.api.toast('Schedule created.');
        closeDialog(document.getElementById('ams-mn-sched-dialog'));
        switchMnTab('plans');
      } catch (err) {
        state.api.toast(err.message || 'Unable to create schedule.', true);
      }
    });
    document.getElementById('ams-mn-complete-form')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const id = document.getElementById('ams-mn-complete-id')?.value;
      try {
        await state.api.post(`lifecycle/schedules/${id}/complete`, {
          completed_on: document.getElementById('ams-mn-complete-on')?.value,
          provider: document.getElementById('ams-mn-complete-provider')?.value,
          work_performed: document.getElementById('ams-mn-complete-work')?.value,
        });
        state.api.toast('Maintenance completed. Asset updated.');
        closeDialog(document.getElementById('ams-mn-complete-dialog'));
        await loadMnSchedules();
        await loadMaintenanceDue();
        await loadMnInProgress();
      } catch (err) {
        state.api.toast(err.message || 'Unable to complete.', true);
      }
    });
    await switchMnTab('due');
  }

  /* ===================== RENEWALS (shared staff + admin) ===================== */

  function staffRenewalLabel(r) {
    return r.staff_status || label(r.status);
  }

  async function loadRenewals() {
    const isStaff = state.role === 'staff';
    const search = document.getElementById('ams-rnw-search')?.value.trim() || '';
    const status = document.getElementById('ams-rnw-status')?.value || '';
    const duePeriod = document.getElementById('ams-rnw-due')?.value || '';
    const dateFrom = document.getElementById('ams-rnw-date-from')?.value || '';
    const dateTo = document.getElementById('ams-rnw-date-to')?.value || '';
    const tab = isStaff ? 'mine' : (state.rnwTab || 'upcoming');
    let q = `lifecycle/renewals?tab=${encodeURIComponent(tab)}&queue=active`;
    if (search) q += `&search=${encodeURIComponent(search)}`;
    if (status) q += `&status=${encodeURIComponent(status)}`;
    if (duePeriod) q += `&due_period=${encodeURIComponent(duePeriod)}`;
    if (dateFrom) q += `&date_from=${encodeURIComponent(dateFrom)}`;
    if (dateTo) q += `&date_to=${encodeURIComponent(dateTo)}`;
    const data = await state.api.get(q);
    setKpis(data.kpis || {}, 'data-rnw-kpi');
    let rows = data.rows || [];
    const tbody = document.getElementById('ams-rnw-rows');
    if (!tbody) return;
    const colSpan = isStaff ? 7 : 9;

    // Staff: also show assigned digital assets so Auto/Manual status is visible
    // even before a renewal request exists.
    if (isStaff) {
      try {
        const assets = await state.api.get('lifecycle/reportable-assets?nature=digital');
        const openByAsset = new Set(rows.map((r) => String(r.display_asset_id || '').toLowerCase()));
        const catalogue = (assets.rows || []).filter((a) => {
          if (Number(a.auto_renewal || 0) === 1) return false;
          const days = a.days_remaining;
          const reminder = Number(a.renewal_reminder_days || 30);
          if (days == null || days === '') return false;
          return Number(days) <= reminder;
        }).map((a) => {
          const auto = Number(a.auto_renewal || 0) === 1;
          const expiry = a.expiry_date || a.current_expiry || '';
          return {
            id: 0,
            catalogue: true,
            display_asset_id: a.asset_id,
            asset_name: a.asset_name,
            asset_nature: a.asset_nature || 'digital',
            renewal_type: 'digital',
            product_plan: a.product_plan || '',
            current_expiry: expiry,
            days_remaining: a.days_remaining,
            auto_renewal: auto ? 1 : 0,
            status: auto ? 'auto_renew' : 'available',
            staff_status: auto ? 'Auto-renew (Admin monitors)' : 'Manual — request when needed',
            available_actions: [],
            can_confirm_access: false,
            asset_id: a.asset_id,
          };
        }).filter((a) => !openByAsset.has(String(a.display_asset_id || '').toLowerCase()));
        rows = rows.concat(catalogue);
        if (search) {
          const s = search.toLowerCase();
          rows = rows.filter((r) =>
            `${r.asset_name || ''} ${r.display_asset_id || ''} ${r.product_plan || ''} ${r.renewal_no || ''}`.toLowerCase().includes(s)
          );
        }
      } catch (e) {
        // keep renewal rows only
      }
    }

    if (!rows.length) {
      tbody.innerHTML = `<tr><td colspan="${colSpan}" class="ams-empty">${isStaff ? 'No digital assets assigned to you yet.' : 'No renewals in this tab.'}</td></tr>`;
      return;
    }
    if (isStaff) {
      tbody.innerHTML = rows.map((r) => {
        const auto = Number(r.auto_renewal || 0) === 1;
        const actions = (r.available_actions || []);
        const canLead = actions.some((a) => ['lead_approve', 'lead_reject', 'request_info'].includes(a.code));
        let actionHtml = '—';
        if (r.can_confirm_access) {
          actionHtml = `<button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-rnw-confirm="${esc(r.id)}">Confirm access</button>`;
        } else if (canLead && window.AMSRrWorkflow) {
          actionHtml = `<button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-rnw-open="${esc(r.id)}">Review</button>`;
        } else if (r.catalogue) {
          actionHtml = auto
            ? '<small class="ams-muted">Auto-renew — use Upgrade if plan change needed</small>'
            : `<button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-rnw-request="${esc(r.asset_id || r.display_asset_id)}">Request renewal</button>`;
        } else if (auto) {
          actionHtml = '<small class="ams-muted">Auto-renew — Admin monitors</small>';
        }
        return `<tr>
        <td><div class="ams-asset-cell"><strong>${esc(r.asset_name || '—')}</strong><small>${esc(r.display_asset_id)}</small></div></td>
        <td>${esc(label(r.asset_nature))} / ${esc(label(r.renewal_type))}</td>
        <td>${esc(r.product_plan || '—')}<br><small class="ams-muted">${auto ? 'Auto-renew: Yes' : 'Auto-renew: No — request if needed'}</small></td>
        <td>${esc(r.current_expiry || '—')}</td>
        <td>${r.days_remaining == null ? '—' : esc(r.days_remaining)}</td>
        <td><span class="ams-chip ${chip(r.status)}">${esc(staffRenewalLabel(r))}</span></td>
        <td>${actionHtml}</td>
      </tr>`;
      }).join('');
      tbody.querySelectorAll('[data-rnw-confirm]').forEach((btn) => {
        btn.addEventListener('click', async () => {
          try {
            await state.api.post(`lifecycle/renewals/${btn.getAttribute('data-rnw-confirm')}/action`, {
              action: 'confirm_access',
              note: 'Access confirmed.',
            });
            state.api.toast('Access confirmed.');
            await loadRenewals();
          } catch (e) {
            state.api.toast(e.message || 'Failed.', true);
          }
        });
      });
      tbody.querySelectorAll('[data-rnw-open]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const row = rows.find((r) => Number(r.id) === Number(btn.getAttribute('data-rnw-open')));
          if (window.AMSRrWorkflow) {
            window.AMSRrWorkflow.openRenewal(row, {
              onDone: () => loadRenewals(),
              readOnly: !!(row.is_terminal || row.read_only),
            });
          }
        });
      });
      tbody.querySelectorAll('[data-rnw-request]').forEach((btn) => {
        btn.addEventListener('click', () => {
          window.__amsPreferRenew = {
            assetId: btn.getAttribute('data-rnw-request') || '',
            kind: 'renewal',
          };
          document.getElementById('ams-rr-renew-open')?.click();
        });
      });
      return;
    }
    tbody.innerHTML = rows.map((r) => {
      const auto = Number(r.auto_renewal || 0) === 1;
      const manualOverride = Number(r.manual_renewal_override || 0) === 1;
      const renewTag = auto ? '<br><small>Auto-renew</small>' : (manualOverride ? '<br><small>Manual renewal</small>' : '');
      const expiry = r.display_expiry || r.current_expiry || '—';
      const amount = (r.display_amount != null ? r.display_amount : r.estimated_amount) || 0;
      const amountNote = Number(r.amount_is_actual || 0) === 1 ? '<br><small>Actual</small>' : '';
      return `<tr>
      <td><div class="ams-asset-cell"><strong>${esc(r.asset_name || '—')}</strong><small>${esc(r.display_asset_id)} · ${esc(r.renewal_no)}</small></div></td>
      <td>${esc(label(r.asset_nature))} / ${esc(label(r.renewal_type))}${renewTag}</td>
      <td>${esc(r.product_plan || '—')}</td>
      <td>${esc(expiry)}</td>
      <td>${r.days_remaining == null ? '—' : esc(r.days_remaining)}</td>
      <td>${esc(r.currency || 'INR')} ${esc(amount)}${amountNote}</td>
      <td>${esc(r.finance_link_label || label(r.finance_status))}</td>
      <td><span class="ams-chip ${chip(r.status)}">${esc(r.lifecycle_label || label(r.status))}</span></td>
      <td><button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-rnw-open="${esc(r.id)}">Review</button></td>
    </tr>`;
    }).join('');
    tbody.querySelectorAll('[data-rnw-open]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const row = rows.find((r) => Number(r.id) === Number(btn.getAttribute('data-rnw-open')));
        if (window.AMSRrWorkflow) {
          window.AMSRrWorkflow.openRenewal(row, {
            onDone: () => loadRenewals(),
            readOnly: !!(row.is_terminal || row.read_only),
          });
        } else {
          openRenewal(row);
        }
      });
    });
  }

  function openRenewal(row) {
    if (!row) return;
    if (window.AMSRrWorkflow) {
      window.AMSRrWorkflow.openRenewal(row, {
        onDone: () => loadRenewals(),
        readOnly: !!(row.is_terminal || row.read_only),
      });
      return;
    }
    if (state.role === 'staff') return;
    const dialog = document.getElementById('ams-rnw-dialog');
    if (!dialog) return;
    document.getElementById('ams-rnw-title').textContent = row.renewal_no || 'Renewal';
    document.getElementById('ams-rnw-sub').textContent = `${row.display_asset_id} · expires ${row.current_expiry || '—'}`;
    const pay = (row.details && row.details.payment) || {};
    document.getElementById('ams-rnw-body').innerHTML = `
      <p>Updates the <strong>same</strong> asset <code>${esc(row.display_asset_id)}</code> — no vendor / RFQ / PO / GRN path.</p>
      <div class="ams-form-grid">
        <label><span>Action</span>
          <select id="ams-rnw-action">
            <option value="renew">Send to Finance / renew</option>
            <option value="change_plan">Change plan</option>
            <option value="do_not_renew">Do not renew</option>
            <option value="finance_approve">Finance approve</option>
            <option value="finance_reject">Finance reject</option>
            <option value="record_payment">Record payment details</option>
            <option value="send_payment_to_finance">Upload complete → update dates &amp; await access</option>
            <option value="payment_failed">Payment failed</option>
            <option value="retry_payment">Retry payment</option>
          </select>
        </label>
        <label><span>New expiry / plan end *</span><input type="date" id="ams-rnw-expiry" value="${esc(row.requested_expiry || '')}"></label>
        <label><span>Estimated amount</span><input type="number" step="0.01" id="ams-rnw-amount" value="${esc(row.estimated_amount || 0)}"></label>
        <label><span>Actual amount</span><input type="number" step="0.01" id="ams-rnw-actual" value="${esc(pay.actual_amount || '')}"></label>
        <label><span>Invoice / bill no</span><input type="text" id="ams-rnw-invoice" value="${esc(pay.invoice || '')}"></label>
        <label><span>Payment ref</span><input type="text" id="ams-rnw-payref" value="${esc(pay.payment_reference || '')}"></label>
        <label class="full"><span>Bill / payment receipt (Finance Request)</span>
          <input type="file" id="ams-rnw-receipt" accept=".pdf,.png,.jpg,.jpeg,.webp">
          ${pay.payment_slip_name ? `<small>Attached: ${esc(pay.payment_slip_name)}</small>` : '<small>Required before final handoff to Finance.</small>'}
        </label>
        <label class="full"><span>Reason / notes</span><textarea id="ams-rnw-reason" rows="2"></textarea></label>
      </div>`;
    const actions = document.getElementById('ams-rnw-actions');
    actions.innerHTML = `<button type="button" class="ams-btn ams-btn-secondary" data-ams-rnw-close>Close</button>
      <button type="button" class="ams-btn ams-btn-primary" id="ams-rnw-save">Submit</button>`;
    actions.querySelector('[data-ams-rnw-close]')?.addEventListener('click', () => closeDialog(dialog));
    document.getElementById('ams-rnw-save')?.addEventListener('click', async () => {
      try {
        const action = document.getElementById('ams-rnw-action')?.value;
        const fileInput = document.getElementById('ams-rnw-receipt');
        if (fileInput?.files?.length) {
          const fd = new FormData();
          fd.append('payment_receipt', fileInput.files[0]);
          await state.api.postForm(`lifecycle/renewals/${row.id}/attach-receipt`, fd);
        }
        await state.api.post(`lifecycle/renewals/${row.id}/action`, {
          action,
          requested_expiry: document.getElementById('ams-rnw-expiry')?.value || '',
          new_expiry: document.getElementById('ams-rnw-expiry')?.value || '',
          estimated_amount: document.getElementById('ams-rnw-amount')?.value || 0,
          actual_amount: document.getElementById('ams-rnw-actual')?.value || '',
          invoice: document.getElementById('ams-rnw-invoice')?.value || '',
          payment_reference: document.getElementById('ams-rnw-payref')?.value || '',
          reason: document.getElementById('ams-rnw-reason')?.value || '',
          justification: document.getElementById('ams-rnw-reason')?.value || '',
          rejection_reason: document.getElementById('ams-rnw-reason')?.value || '',
        });
        state.api.toast('Renewal updated.');
        closeDialog(dialog);
        await loadRenewals();
      } catch (e) {
        state.api.toast(e.message || 'Failed.', true);
      }
    });
    openDialog(dialog);
    state.api.icons();
  }

  async function initRenewals() {
    state.rnwTab = state.rnwTab || 'upcoming';
    document.querySelectorAll('#ams-rnw-tabs [data-rnw-tab]').forEach((btn) => {
      btn.addEventListener('click', () => {
        state.rnwTab = btn.getAttribute('data-rnw-tab');
        document.querySelectorAll('#ams-rnw-tabs [data-rnw-tab]').forEach((b) => b.classList.toggle('is-active', b === btn));
        loadRenewals().catch((e) => state.api.toast(e.message, true));
      });
    });
    document.getElementById('ams-rnw-refresh')?.addEventListener('click', async () => {
      try {
        const res = await state.api.post('lifecycle/renewals/discover', {});
        const n = Number(res?.renewals_created ?? res?.created ?? 0);
        state.api.toast(n > 0 ? `${n} due digital renewal(s) added.` : 'Due digital renewals refreshed.');
        await loadRenewals();
      } catch (e) {
        state.api.toast(e.message || 'Unable to refresh due renewals.', true);
        loadRenewals().catch(() => {});
      }
    });
    document.getElementById('ams-rnw-apply')?.addEventListener('click', () => loadRenewals().catch((e) => state.api.toast(e.message, true)));
    document.getElementById('ams-rnw-reset')?.addEventListener('click', () => {
      ['ams-rnw-search', 'ams-rnw-date-from', 'ams-rnw-date-to'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.value = '';
      });
      const st = document.getElementById('ams-rnw-status');
      const due = document.getElementById('ams-rnw-due');
      if (st) st.value = '';
      if (due) due.value = '';
      loadRenewals().catch((e) => state.api.toast(e.message, true));
    });
    ['ams-rnw-status', 'ams-rnw-due', 'ams-rnw-date-from', 'ams-rnw-date-to'].forEach((id) => {
      document.getElementById(id)?.addEventListener('change', () => loadRenewals().catch((e) => state.api.toast(e.message, true)));
    });
    document.querySelectorAll('[data-ams-rnw-close]').forEach((b) => {
      b.addEventListener('click', () => closeDialog(document.getElementById('ams-rnw-dialog')));
    });
    await loadRenewals();
  }

  /* ===================== STAFF WARRANTY ===================== */

  async function initStaffWarranty() {
    const tbody = document.getElementById('ams-sw-rows');
    try {
      const data = await state.api.get('lifecycle/staff-warranty');
      const rows = data.rows || [];
      tbody.innerHTML = rows.length
        ? rows.map((r) => {
          const w = r.warranty || {};
          return `<tr>
            <td><div class="ams-asset-cell"><strong>${esc(r.asset_name)}</strong><small>${esc(r.asset_id)}</small></div></td>
            <td><span class="ams-chip ${chip(w.status || 'n/a')}">${esc(w.status || 'Not Available')}</span></td>
            <td>${esc(w.provider || '—')}</td>
            <td>${esc(w.end || '—')}</td>
            <td><button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-sw-svc>Request service</button></td>
          </tr>`;
        }).join('')
        : '<tr><td colspan="5" class="ams-empty">No assigned assets.</td></tr>';
    } catch (e) {
      if (tbody) tbody.innerHTML = `<tr><td colspan="5" class="ams-empty">${esc(e.message || 'Error')}</td></tr>`;
    }
    if (!document.getElementById('ams-ops-root')) {
      const hidden = document.createElement('div');
      hidden.id = 'ams-ops-root';
      hidden.hidden = true;
      hidden.setAttribute('data-ams-ops-type', 'warranty');
      hidden.setAttribute('data-ams-ops-role', 'staff');
      const openBtn = document.createElement('button');
      openBtn.type = 'button';
      openBtn.id = 'ams-ops-open';
      openBtn.hidden = true;
      hidden.appendChild(openBtn);
      document.getElementById('ams-lifecycle-root')?.appendChild(hidden);
    }
    if (window.AMSOps) {
      try { await window.AMSOps.init(state.api); } catch (e) { /* ignore */ }
    }
    document.getElementById('ams-sw-request')?.addEventListener('click', () => document.getElementById('ams-ops-open')?.click());
    document.querySelectorAll('[data-sw-svc]').forEach((btn) => btn.addEventListener('click', () => document.getElementById('ams-ops-open')?.click()));
  }

  async function init(api) {
    const root = document.getElementById('ams-lifecycle-root');
    if (!root) return;
    state.api = api;
    state.mode = root.getAttribute('data-ams-lifecycle') || '';
    state.role = root.getAttribute('data-ams-role') || (api.cfg?.isStaff ? 'staff' : 'admin');

    // Admin-only workspaces (scheduled maintenance board) stay blocked for staff.
    if (api.cfg?.isStaff && ['admin-repairs', 'maintenance', 'maintenance-repair'].includes(state.mode)) {
      root.innerHTML = '<div class="ams-state"><h2>Admin only</h2><p>This workspace is not available for staff.</p></div>';
      return;
    }

    if (state.mode === 'admin-repairs' || state.mode === 'maintenance-repair') {
      // Legacy bookmarks — prefer shared Repairs page via AMSOps; keep soft redirect message.
      if (window.AMSOps && document.getElementById('ams-ops-root')) {
        await window.AMSOps.init(api);
      } else {
        await initAdminRepairs();
      }
    } else if (state.mode === 'maintenance') {
      await initMaintenance();
    } else if (state.mode === 'renewals') {
      await initRenewals();
    } else if (state.mode === 'staff-warranty') {
      // Orphan warranty page is no longer in the AMS nav/module map.
      root.innerHTML = '<div class="ams-state"><h2>Page unavailable</h2><p>Warranty coverage is managed from Procurement and asset records.</p></div>';
    }
    api.icons();
  }

  window.AMSLifecycle = { init };
})();
