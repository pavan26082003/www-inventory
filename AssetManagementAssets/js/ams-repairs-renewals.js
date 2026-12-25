/**
 * Requested physical repairs and requested digital renewals.
 * Automatic maintenance cycles are owned by the separate Maintenance page.
 */
(function () {
  'use strict';

  const esc = (v) => String(v == null ? '' : v).replace(/[&<>'"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[c]));
  const label = (v) => String(v || '').replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
  const chip = (v) => {
    const s = String(v || '').toLowerCase();
    if (['completed', 'approved', 'renewed', 'closed', 'resolved'].includes(s)) return 'success';
    if (['rejected', 'cancelled', 'beyond_repair', 'expired', 'payment_failed'].includes(s)) return 'danger';
    if (['returned_to_service', 'awaiting_access_confirm', 'testing'].includes(s)) return 'info';
    return 'warning';
  };

  let state = { api: null, role: 'staff', tab: 'physical' };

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

  function switchTab(tab) {
    const root = document.getElementById('ams-rr-root');
    if (!root) return;
    state.tab = tab;
    root.querySelectorAll('[data-rr-tab]').forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-rr-tab') === tab));
    root.querySelectorAll('[data-rr-panel]').forEach((p) => {
      p.hidden = p.getAttribute('data-rr-panel') !== tab;
    });
    document.querySelectorAll('#ams-rr-actions [data-rr-show]').forEach((btn) => {
      btn.hidden = btn.getAttribute('data-rr-show') !== tab;
    });
    // Reset filters that do not apply when switching tabs.
    if (tab !== 'history') resetHistoryFilters();
    if (tab !== 'digital') {
      ['ams-rnw-search', 'ams-rnw-date-from', 'ams-rnw-date-to'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.value = '';
      });
      const st = document.getElementById('ams-rnw-status');
      const due = document.getElementById('ams-rnw-due');
      if (st) st.value = '';
      if (due) due.value = '';
    }
    if (tab !== 'physical') {
      ['ams-ops-search', 'ams-ops-date-from', 'ams-ops-date-to'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.value = '';
      });
      const ost = document.getElementById('ams-ops-status');
      if (ost) ost.value = '';
    }
    if (tab === 'ack') loadAck().catch((e) => state.api.toast(e.message, true));
    if (tab === 'history') loadHistory().catch((e) => state.api.toast(e.message, true));
    if (tab === 'digital' && window.AMSLifecycle) {
      document.getElementById('ams-rnw-apply')?.click();
    }
    if (tab === 'physical' && window.AMSOps) {
      // Active queue refresh via ops load if exposed; otherwise refresh button exists.
      document.getElementById('ams-ops-refresh')?.click();
    }
    state.api.icons?.();
  }

  async function loadAck() {
    const tbody = document.getElementById('ams-rr-ack-rows');
    if (!tbody) return;
    const search = (document.getElementById('ams-rr-ack-search')?.value || '').trim().toLowerCase();
    const [ops, rnw] = await Promise.all([
      state.api.get('ops?type=maintenance&status=returned_to_service&repair_only=1'),
      state.api.get('lifecycle/renewals?tab=awaiting_ack'),
    ]);
    const rows = [];
    (ops.rows || []).forEach((r) => {
      rows.push({
        kind: 'repair',
        id: r.id,
        no: r.ticket_no,
        asset: r.asset_name || r.asset_id,
        assetId: r.asset_id,
        assignee: r.employee_name || '—',
        status: r.status,
        updated: r.updated_at || r.created_at,
        raw: r,
      });
    });
    (rnw.rows || []).forEach((r) => {
      rows.push({
        kind: 'renewal',
        id: r.id,
        no: r.renewal_no,
        asset: r.asset_name || r.display_asset_id,
        assetId: r.display_asset_id,
        assignee: r.assigned_user_name || '—',
        status: r.status,
        updated: r.updated_at || r.completed_at,
        raw: r,
      });
    });
    const filtered = search
      ? rows.filter((r) => `${r.no} ${r.asset} ${r.assetId} ${r.assignee}`.toLowerCase().includes(search))
      : rows;
    if (!filtered.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="ams-empty">Nothing awaiting acknowledgment.</td></tr>';
      return;
    }
    const isStaff = state.role === 'staff';
    tbody.innerHTML = filtered.map((r) => {
      let actions = '—';
      if (r.kind === 'repair' && isStaff) {
        actions = `<button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-rr-ack-ok="${esc(r.id)}">Works OK</button>
          <button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-rr-ack-reopen="${esc(r.id)}">Still defective</button>`;
      } else if (r.kind === 'renewal' && (isStaff || r.raw.can_confirm_access)) {
        actions = `<button type="button" class="ams-btn ams-btn-primary ams-btn-sm" data-rr-confirm-access="${esc(r.id)}">Confirm access</button>`;
      } else if (!isStaff) {
        actions = `<span class="ams-muted">Waiting on assignee</span>`;
      }
      return `<tr>
        <td><strong>${esc(r.no)}</strong></td>
        <td><div class="ams-asset-cell"><strong>${esc(r.asset)}</strong><small>${esc(r.assetId || '')}</small></div></td>
        <td>${esc(r.assignee)}</td>
        <td>${esc(r.kind === 'repair' ? 'Physical repair' : 'Digital renewal')}</td>
        <td><span class="ams-chip ${chip(r.status)}">${esc(label(r.status))}</span></td>
        <td>${esc(String(r.updated || '').slice(0, 16).replace('T', ' '))}</td>
        <td class="ams-rr-actions-cell">${actions}</td>
      </tr>`;
    }).join('');

    tbody.querySelectorAll('[data-rr-ack-ok]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        try {
          await state.api.post(`ops/${btn.getAttribute('data-rr-ack-ok')}/status`, {
            action: 'confirm_return',
            resolution: 'Asset works after repair.',
          });
          state.api.toast('Repair acknowledged and closed.');
          await loadAck();
        } catch (e) {
          state.api.toast(e.message || 'Unable to acknowledge.', true);
        }
      });
    });
    tbody.querySelectorAll('[data-rr-ack-reopen]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const reason = window.prompt('Describe what is still wrong:', 'Still defective after return.') || '';
        if (!reason.trim()) return;
        try {
          await state.api.post(`ops/${btn.getAttribute('data-rr-ack-reopen')}/status`, {
            action: 'reopen_repair',
            resolution: reason.trim(),
            reason: reason.trim(),
          });
          state.api.toast('Repair reopened.');
          await loadAck();
        } catch (e) {
          state.api.toast(e.message || 'Unable to reopen.', true);
        }
      });
    });
    tbody.querySelectorAll('[data-rr-confirm-access]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        try {
          await state.api.post(`lifecycle/renewals/${btn.getAttribute('data-rr-confirm-access')}/action`, {
            action: 'confirm_access',
            note: 'Access confirmed after renewal.',
          });
          state.api.toast('Access confirmed. Renewal closed.');
          await loadAck();
        } catch (e) {
          state.api.toast(e.message || 'Unable to confirm access.', true);
        }
      });
    });
  }

  async function loadHistory() {
    const tbody = document.getElementById('ams-rr-hist-rows');
    if (!tbody) return;
    const search = (document.getElementById('ams-rr-hist-search')?.value || '').trim();
    const workflow = document.getElementById('ams-rr-hist-workflow')?.value || 'all';
    const outcome = document.getElementById('ams-rr-hist-outcome')?.value || '';
    const dateFrom = document.getElementById('ams-rr-hist-date-from')?.value || '';
    const dateTo = document.getElementById('ams-rr-hist-date-to')?.value || '';
    const p = new URLSearchParams();
    p.set('workflow', workflow);
    if (search) p.set('search', search);
    if (outcome) p.set('outcome', outcome);
    if (dateFrom) p.set('date_from', dateFrom);
    if (dateTo) p.set('date_to', dateTo);
    const data = await state.api.get(`lifecycle/rr-history?${p.toString()}`);
    const rows = data.rows || [];
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="10" class="ams-empty">No closed cases yet.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map((r) => `<tr>
      <td><strong>${esc(r.reference)}</strong></td>
      <td>${esc(r.workflow_type)}</td>
      <td><div class="ams-asset-cell"><strong>${esc(r.asset_name || '—')}</strong><small>${esc(r.asset_id || '')}</small></div></td>
      <td><div class="ams-asset-cell"><strong>${esc(r.assigned_employee || '—')}</strong><small>${esc(r.requestor || '')}</small></div></td>
      <td>${esc(r.service_or_plan || '—')}</td>
      <td><span class="ams-chip ${chip(r.operational_status || r.final_outcome)}">${esc(r.final_outcome)}</span></td>
      <td>${esc(String(r.closed_at || '').slice(0, 16).replace('T', ' '))}</td>
      <td>${esc(r.finance_label || label(r.finance_status) || '—')}</td>
      <td>${Number(r.amount) > 0 ? esc(`${r.currency || 'INR'} ${Number(r.amount).toFixed(2)}`) : '—'}</td>
      <td><button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-rr-hist-view="${esc(r.kind)}:${esc(r.id)}">View</button></td>
    </tr>`).join('');

    tbody.querySelectorAll('[data-rr-hist-view]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const key = btn.getAttribute('data-rr-hist-view') || '';
        const [kind, id] = key.split(':');
        const row = rows.find((x) => String(x.kind) === kind && String(x.id) === String(id));
        if (!row || !row.raw || !window.AMSRrWorkflow) return;
        if (kind === 'repair') {
          window.AMSRrWorkflow.openRepair(row.raw, { readOnly: true });
        } else {
          window.AMSRrWorkflow.openRenewal(row.raw, { readOnly: true });
        }
      });
    });
  }

  function resetHistoryFilters() {
    ['ams-rr-hist-search', 'ams-rr-hist-date-from', 'ams-rr-hist-date-to'].forEach((id) => {
      const el = document.getElementById(id);
      if (el) el.value = '';
    });
    const wf = document.getElementById('ams-rr-hist-workflow');
    const oc = document.getElementById('ams-rr-hist-outcome');
    if (wf) wf.value = 'all';
    if (oc) oc.value = '';
  }

  async function openRenewRequest() {
    const dialog = document.getElementById('ams-rr-renew-dialog');
    const sel = document.getElementById('ams-rr-renew-asset');
    if (!dialog || !sel) {
      state.api?.toast?.('Renewal form is not available on this page.', true);
      return;
    }
    const isAdmin = state.role === 'admin';
    // Open immediately so SPA timing / slow API cannot leave the control looking dead.
    openDialog(dialog);
    sel.innerHTML = '<option value="">Loading digital assets…</option>';
    const hint = document.getElementById('ams-rr-renew-auto-hint');
    if (hint) hint.textContent = isAdmin ? 'Loading digital assets…' : 'Loading assigned digital assets…';
    try {
      const data = await state.api.get('lifecycle/reportable-assets?nature=digital');
      const all = (data.rows || []).slice();
      state.digitalAssets = all;
      const kindEl = document.getElementById('ams-rr-renew-kind');
      const fill = () => {
        const kind = kindEl?.value || 'renewal';
        const autoCount = all.filter((r) => Number(r.auto_renewal || 0) === 1).length;
        const manualCount = all.length - autoCount;
        sel.innerHTML = '<option value="">Select asset…</option>' + all.map((r) => {
          const auto = Number(r.auto_renewal || 0) === 1;
          const expiry = r.expiry_date || r.current_expiry
            || (r.digital_meta && (r.digital_meta.expiry_date || r.digital_meta.subscription_end)) || '';
          const plan = r.product_plan || r.plan
            || (r.digital_meta && (r.digital_meta.plan_edition || r.digital_meta.plan)) || '';
          // Staff: Renewal only for manual. Admin can renew auto-renew assets too.
          const blocked = !isAdmin && auto && kind === 'renewal';
          const tag = auto ? 'Auto-renew' : 'Manual renew';
          return `<option value="${esc(r.asset_id)}" data-auto="${auto ? '1' : '0'}" data-name="${esc(r.asset_name || '')}" data-expiry="${esc(expiry)}" data-plan="${esc(plan)}" ${blocked ? 'disabled' : ''}>${esc(r.asset_name || r.asset_id)} (${esc(r.asset_id)})${expiry ? ' · exp ' + esc(String(expiry).slice(0, 10)) : ''}${plan ? ' · ' + esc(plan) : ''} · ${tag}${blocked ? ' — select Upgrade to change plan' : ''}</option>`;
        }).join('');
        if (hint) {
          if (!all.length) {
            hint.textContent = isAdmin
              ? 'No digital assets are registered for this brand yet.'
              : 'No digital assets are assigned to you (or your team).';
          } else if (isAdmin) {
            hint.textContent = `${all.length} registered digital asset(s) · ${manualCount} manual · ${autoCount} auto-renew. Due/expired assets also appear automatically in Digital Renewals.`;
          } else if (kind === 'renewal') {
            hint.textContent = `${manualCount} manual · ${autoCount} auto-renew (shown but not selectable for Renewal — Admin monitors auto-renew). Choose Upgrade to change an auto-renew plan.`;
          } else {
            hint.textContent = `${all.length} digital asset(s). Upgrade can be requested for auto-renew or manual plans.`;
          }
        }
        // Clear selection if the current option became disabled (e.g. switch Upgrade → Renewal on auto asset).
        const cur = sel.selectedOptions?.[0];
        if (cur && cur.disabled) sel.value = '';
      };
      if (kindEl && kindEl.dataset.bound !== '1') {
        kindEl.dataset.bound = '1';
        kindEl.addEventListener('change', fill);
      }
      const prefer = window.__amsPreferRenew || {};
      window.__amsPreferRenew = null;
      const preferId = String(prefer.assetId || '');
      const preferAuto = preferId
        && all.some((r) => String(r.asset_id) === preferId && Number(r.auto_renewal || 0) === 1);
      if (kindEl) kindEl.value = prefer.kind || (!isAdmin && preferAuto ? 'upgrade' : 'renewal');
      fill();
      if (preferId) {
        const opt = Array.from(sel.options).find((o) => o.value === preferId && !o.disabled);
        if (opt) sel.value = preferId;
      }
      if (!all.length) {
        state.api.toast(isAdmin
          ? 'No registered digital assets found for this brand.'
          : 'No digital assets assigned to you or your team.', true);
      } else if (!isAdmin && !preferId && all.every((r) => Number(r.auto_renewal || 0) === 1)) {
        state.api.toast('Your digital assets are set to Auto-renew. Switch request type to Upgrade for a plan change, or ask Admin to turn off Auto-renew for a manual renewal.', true);
      }
    } catch (e) {
      if (e && e.amsNavAbort) return;
      state.api.toast(e.message || 'Unable to load assets.', true);
      sel.innerHTML = '<option value="">Unable to load assets</option>';
      return;
    }
    document.getElementById('ams-rr-renew-reason').value = '';
    document.getElementById('ams-rr-renew-amount').value = '';
    document.getElementById('ams-rr-renew-duration').value = '';
    if (!dialog.open) openDialog(dialog);
    state.api.icons?.();
  }

  function bindRenewRequest() {
    document.getElementById('ams-rr-renew-open')?.addEventListener('click', () => openRenewRequest());
    document.querySelectorAll('[data-ams-rr-renew-close]').forEach((b) => {
      b.addEventListener('click', () => closeDialog(document.getElementById('ams-rr-renew-dialog')));
    });
    document.getElementById('ams-rr-renew-form')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const assetId = document.getElementById('ams-rr-renew-asset')?.value;
      const reason = document.getElementById('ams-rr-renew-reason')?.value.trim();
      if (!assetId || !reason) {
        state.api.toast('Asset and reason are required.', true);
        return;
      }
      const opt = document.getElementById('ams-rr-renew-asset')?.selectedOptions?.[0];
      const reqKind = document.getElementById('ams-rr-renew-kind')?.value || 'renewal';
      if (state.role !== 'admin' && opt?.dataset?.auto === '1' && reqKind === 'renewal') {
        state.api.toast('This asset is Auto-renew. Choose Upgrade to change the plan, or ask Admin to disable Auto-renew.', true);
        return;
      }
      try {
        await state.api.post('lifecycle/renewals/request', {
          asset_id: assetId,
          reason,
          request_kind: reqKind,
          estimated_amount: document.getElementById('ams-rr-renew-amount')?.value || 0,
          renewal_duration: document.getElementById('ams-rr-renew-duration')?.value || '',
        });
        state.api.toast('Request submitted. Employee requests go to Team Lead first; Team Lead requests go to Admin.');
        closeDialog(document.getElementById('ams-rr-renew-dialog'));
        switchTab('digital');
        document.getElementById('ams-rnw-apply')?.click();
      } catch (err) {
        state.api.toast(err.message || 'Request failed.', true);
      }
    });
  }

  async function init(api) {
    const root = document.getElementById('ams-rr-root');
    if (!root) return;
    state.api = api;
    state.role = root.getAttribute('data-ams-role') === 'admin' ? 'admin' : 'staff';
    if (window.AMSRrWorkflow) window.AMSRrWorkflow.init(api);

    root.querySelectorAll('[data-rr-tab]').forEach((btn) => {
      btn.addEventListener('click', () => switchTab(btn.getAttribute('data-rr-tab')));
    });
    document.getElementById('ams-rr-ack-refresh')?.addEventListener('click', () => loadAck().catch((e) => api.toast(e.message, true)));
    document.getElementById('ams-rr-hist-refresh')?.addEventListener('click', () => loadHistory().catch((e) => api.toast(e.message, true)));
    document.getElementById('ams-rr-hist-reset')?.addEventListener('click', () => {
      resetHistoryFilters();
      loadHistory().catch((e) => api.toast(e.message, true));
    });
    ['ams-rr-hist-workflow', 'ams-rr-hist-outcome', 'ams-rr-hist-date-from', 'ams-rr-hist-date-to'].forEach((id) => {
      document.getElementById(id)?.addEventListener('change', () => loadHistory().catch((e) => api.toast(e.message, true)));
    });
    document.getElementById('ams-rr-hist-search')?.addEventListener('input', () => {
      clearTimeout(state._histT);
      state._histT = setTimeout(() => loadHistory().catch((e) => api.toast(e.message, true)), 300);
    });
    bindRenewRequest();

    const preferStored = (() => {
      try {
        const t = sessionStorage.getItem('ams_rr_prefer_tab');
        sessionStorage.removeItem('ams_rr_prefer_tab');
        return t;
      } catch (e) { return ''; }
    })();
    const prefer = preferStored === 'digital' || api.cfg?.page === 'renewals' ? 'digital' : 'physical';
    switchTab(prefer);
  }

  window.AMSRepairsRenewals = { init, switchTab, loadAck, loadHistory };
})();
