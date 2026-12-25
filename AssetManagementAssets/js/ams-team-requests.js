/**
 * Team Lead — team member request inbox (asset requests + physical repairs).
 */
(function () {
  'use strict';

  const state = { page: 1, timer: null, api: null, activeId: null, isLead: false, rows: [] };

  const esc = (v) => String(v == null ? '' : v).replace(/[&<>'"]/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;',
  }[c]));

  const dateText = (v) => {
    if (!v) return '—';
    const d = new Date(String(v).replace(' ', 'T'));
    return Number.isNaN(d.getTime()) ? esc(v) : d.toLocaleDateString();
  };

  const chip = (v) => {
    const k = String(v || '').toLowerCase();
    if (['approved', 'fulfilled', 'completed', 'assigned'].includes(k)) return 'success';
    if (['rejected', 'cancelled', 'beyond_repair'].includes(k)) return 'danger';
    if (['pending_lead', 'pending', 'submitted', 'under_review', 'processing', 'procuring', 'acquiring', 'more_info_required'].includes(k)) return 'warning';
    return 'info';
  };

  const label = (v) => {
    const key = String(v || '').toLowerCase();
    const map = {
      pending_lead: 'Awaiting Team Lead',
      pending: 'Awaiting Admin',
      not_started: 'Not started',
      asset_request: 'Asset request',
      digital_renewal: 'Digital renewal',
      renewal: 'Digital renewal',
      upgrade: 'Digital upgrade',
      repair: 'Physical repair',
      physical: 'Physical',
      digital: 'Digital',
    };
    if (map[key]) return map[key];
    return String(v || '—').replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
  };

  const detail = (k, v, full = false) =>
    `<div class="ams-meta${full ? ' full' : ''}"><span>${esc(k)}</span><strong>${esc(v || '—')}</strong></div>`;

  function isTeamLead() {
    const cfg = window.AMS || {};
    return !!cfg.isTeamLead || String(cfg.role || '').toLowerCase() === 'operator';
  }

  function inboxType(r) {
    return String(r.inbox_type || 'asset_request').toLowerCase();
  }

  function query() {
    const p = new URLSearchParams();
    p.set('page', String(state.page));
    p.set('limit', '25');
    const search = document.getElementById('ams-tl-search')?.value.trim();
    const status = document.getElementById('ams-tl-status')?.value;
    const type = document.getElementById('ams-tl-type')?.value;
    const requestType = document.getElementById('ams-tl-request-type')?.value;
    if (search) p.set('search', search);
    if (status) p.set('approval_status', status);
    if (type) p.set('asset_type', type);
    if (requestType) p.set('request_type', requestType);
    return p.toString();
  }

  function setSummary(s) {
    const set = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = Number(v || 0); };
    set('ams-tl-total', s.total);
    set('ams-tl-pending', s.pending_lead);
    set('ams-tl-forwarded', s.forwarded);
    set('ams-tl-progress', Number(s.in_progress || 0) + Number(s.completed || 0));
    set('ams-tl-closed', s.rejected);
  }

  function leadStage(r) {
    const a = String(r.approval_status || '').toLowerCase();
    if (a === 'pending_lead') return { text: 'Awaiting your review', tone: 'warning' };
    if (a === 'pending') return { text: 'Forwarded to Admin', tone: 'info' };
    if (a === 'approved') return { text: 'Admin approved', tone: 'success' };
    if (a === 'rejected') return { text: 'Rejected', tone: 'danger' };
    if (a === 'cancelled') return { text: 'Cancelled', tone: 'danger' };
    return { text: label(a), tone: chip(a) };
  }

  function timeline(events) {
    if (!events?.length) return '<div class="ams-empty-inline">No request events recorded yet.</div>';
    return events.map((e) => `<div class="ams-timeline-item"><span class="ams-timeline-dot"></span><div><strong>${esc(e.event_title || label(e.event_key || e.event_type || e.event || e.status))}</strong><p>${esc(e.event_note || e.note || e.reason || '')}</p><small>${esc(e.created_by_module || e.actor_name || e.by || 'system')} · ${esc(e.created_at || e.at || '')}</small></div></div>`).join('');
  }

  function renderRows(api, rows) {
    const tbody = document.getElementById('ams-tl-rows');
    if (!tbody) return;
    state.rows = rows || [];
    if (!rows?.length) {
      tbody.innerHTML = '<tr><td colspan="7" class="ams-empty">No team requests match the current filters.</td></tr>';
      return;
    }

    tbody.innerHTML = rows.map((r) => {
      const stage = leadStage(r);
      const canReview = !!r.can_lead_review;
      const kind = inboxType(r);
      const kindLabel = r.request_kind || label(kind);
      const typeChip = kind === 'repair' ? 'warning' : (kind === 'digital_renewal' ? 'info' : 'info');
      return `<tr class="ams-request-list-row" data-tl-row="${esc(r.id)}" data-tl-kind="${esc(kind)}" tabindex="0" aria-label="Open ${esc(r.request_no)} details">
        <td><div class="ams-asset-cell"><strong>${esc(r.request_no)}</strong><small>${dateText(r.submitted_at || r.created_at)}</small></div></td>
        <td><div class="ams-asset-cell"><strong>${esc(r.requester_name || 'Team member')}</strong><small>${esc(r.employee_code || r.department_name || '')}</small></div></td>
        <td><div class="ams-asset-cell"><strong>${esc(r.asset_name || '—')}</strong><small>${esc(r.asset_category || '')}${r.quantity != null ? ' · ' + esc(r.quantity) : ''}</small></div></td>
        <td><div class="ams-asset-cell"><span class="ams-chip ${typeChip}">${esc(kindLabel)}</span><small>${esc(label(r.priority))} priority</small></div></td>
        <td><span class="ams-chip ${stage.tone}">${esc(stage.text)}</span></td>
        <td><span class="ams-chip ${chip(r.fulfillment_status)}">${esc(label(r.fulfillment_status))}</span></td>
        <td><div class="ams-actions">
          <button type="button" class="ams-btn ${canReview ? 'ams-btn-primary' : 'ams-btn-secondary'} ams-btn-sm"
            data-tl-view="${esc(r.id)}" data-tl-kind="${esc(kind)}">${canReview ? 'Review' : 'View'}</button>
        </div></td>
      </tr>`;
    }).join('');

    const openRow = (id, kind) => {
      if (kind === 'repair') openRepairReview(api, id);
      else if (kind === 'digital_renewal') openRenewalReview(api, id);
      else openReview(api, id);
    };

    tbody.querySelectorAll('[data-tl-view]').forEach((btn) => {
      btn.addEventListener('click', () => openRow(
        Number(btn.dataset.tlView),
        btn.dataset.tlKind || 'asset_request'
      ));
    });

    tbody.querySelectorAll('[data-tl-row]').forEach((row) => {
      const open = () => openRow(Number(row.dataset.tlRow), row.dataset.tlKind || 'asset_request');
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
  }

  function renderPager(api, p) {
    const count = document.getElementById('ams-tl-count');
    const pager = document.getElementById('ams-tl-pager');
    const total = Number(p.total || 0);
    if (count) count.textContent = `${total} request${total === 1 ? '' : 's'}`;
    if (!pager) return;
    const page = Number(p.page || 1);
    const pages = Number(p.pages || 1);
    pager.innerHTML = `<button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-prev ${page <= 1 ? 'disabled' : ''}>Previous</button><span class="ams-chip">Page ${page} of ${pages}</span><button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-next ${page >= pages ? 'disabled' : ''}>Next</button>`;
    pager.querySelector('[data-prev]')?.addEventListener('click', () => {
      if (page > 1) { state.page = page - 1; load(api); }
    });
    pager.querySelector('[data-next]')?.addEventListener('click', () => {
      if (page < pages) { state.page = page + 1; load(api); }
    });
  }

  async function load(api) {
    const data = await api.get(`staff/team-requests?${query()}`);
    setSummary(data.summary || {});
    renderRows(api, data.rows || []);
    renderPager(api, data.pagination || {});
    api.icons();
  }

  function fillReview(r) {
    const title = document.getElementById('ams-tl-review-title');
    const subtitle = document.getElementById('ams-tl-review-subtitle');
    const details = document.getElementById('ams-tl-review-details');
    const banner = document.getElementById('ams-tl-route-banner');
    const box = document.getElementById('ams-tl-review-box');
    const actions = document.getElementById('ams-tl-review-actions');
    const comment = document.getElementById('ams-tl-review-comment');
    const timelineEl = document.getElementById('ams-tl-review-timeline');

    if (title) title.textContent = r.request_no || 'Asset request';
    if (subtitle) {
      subtitle.textContent = `${r.requester_name || 'Team member'} · ${label(r.asset_type)} · ${label(r.priority)} priority`;
    }

    const stage = leadStage(r);
    if (banner) {
      banner.innerHTML = `<strong>${esc(stage.text)}</strong><span>${r.can_lead_review
        ? 'Approve to forward to Asset Management Admin, or reject with a reason.'
        : 'This request is no longer awaiting Team Lead action.'}</span>`;
      banner.className = `ams-route-status-banner ${stage.tone === 'danger' ? 'danger' : (stage.tone === 'success' ? 'success' : 'warning')}`;
    }

    if (details) {
      details.innerHTML = [
        detail('Requester', r.requester_name),
        detail('Employee code', r.employee_code),
        detail('Department', r.department_name),
        detail('Email', r.requester_email),
        detail('Asset', r.asset_name),
        detail('Category', r.asset_category),
        detail('Type', label(r.asset_type)),
        detail('Quantity', r.quantity),
        detail('Priority', label(r.priority)),
        detail('Required by', dateText(r.required_by)),
        detail('Submitted', dateText(r.submitted_at || r.created_at)),
        detail('Usage location', r.usage_location),
        detail('Justification', r.business_justification, true),
        detail('Specifications', r.asset_details, true),
      ].join('');
    }

    if (comment) comment.value = '';
    if (box) box.hidden = !r.can_lead_review;
    if (actions) actions.hidden = !r.can_lead_review;
    if (timelineEl) timelineEl.innerHTML = timeline(r.events || r.timeline || []);
  }

  async function openReview(api, id) {
    const dialog = document.getElementById('ams-tl-review-dialog');
    if (!dialog) return;
    state.activeId = id;
    try {
      const r = await api.get(`staff/team-requests/${id}`);
      fillReview(r);
      api.icons();
      if (typeof dialog.showModal === 'function') dialog.showModal();
      else dialog.setAttribute('open', 'open');
    } catch (err) {
      api.toast(err.message || 'Unable to open request.', true);
    }
  }

  function openRepairReview(api, id) {
    const row = (state.rows || []).find((r) => Number(r.id) === id && inboxType(r) === 'repair');
    const ticket = row?.ops_ticket || null;
    if (!ticket || !ticket.id) {
      api.toast('Repair request details are missing. Refresh the page.', true);
      return;
    }
    if (!window.AMSRrWorkflow || typeof window.AMSRrWorkflow.openRepair !== 'function') {
      api.toast('Repair workflow failed to load. Refresh the page and try again.', true);
      return;
    }
    if (window.AMSRrWorkflow.init) window.AMSRrWorkflow.init(api);
    window.AMSRrWorkflow.openRepair(ticket, {
      onDone: async () => {
        await load(api).catch(() => {});
      },
    });
  }

  function openRenewalReview(api, id) {
    const row = (state.rows || []).find((r) => Number(r.id) === id && inboxType(r) === 'digital_renewal');
    const ticket = row?.renewal || null;
    if (!ticket || !ticket.id) {
      api.toast('Renewal request details are missing. Refresh the page.', true);
      return;
    }
    if (!window.AMSRrWorkflow || typeof window.AMSRrWorkflow.openRenewal !== 'function') {
      api.toast('Renewal workflow failed to load. Refresh the page and try again.', true);
      return;
    }
    if (window.AMSRrWorkflow.init) window.AMSRrWorkflow.init(api);
    window.AMSRrWorkflow.openRenewal(ticket, {
      onDone: async () => {
        await load(api).catch(() => {});
      },
    });
  }

  function closeReview() {
    const dialog = document.getElementById('ams-tl-review-dialog');
    if (!dialog) return;
    if (typeof dialog.close === 'function') dialog.close();
    else dialog.removeAttribute('open');
    state.activeId = null;
  }

  async function submitDecision(api, decision) {
    if (!state.activeId) return;
    const notes = String(document.getElementById('ams-tl-review-comment')?.value || '').trim();
    if (decision === 'reject' && !notes) {
      api.toast('A rejection reason is required.', true);
      return;
    }
    if (decision === 'approve' && !window.confirm('Approve this request and forward it to Asset Management Admin?')) {
      return;
    }
    try {
      await api.post(`staff/request-assets/${state.activeId}/lead-review`, {
        decision,
        notes,
      });
      api.toast(decision === 'approve'
        ? 'Request approved and forwarded to Admin.'
        : 'Asset request rejected.');
      closeReview();
      await load(api);
    } catch (err) {
      api.toast(err.message || 'Unable to submit review.', true);
    }
  }

  function bind(api) {
    const refresh = () => load(api).catch((err) => api.toast(err.message || 'Unable to refresh.', true));
    document.getElementById('ams-tl-refresh')?.addEventListener('click', refresh);
    document.getElementById('ams-tl-filter-refresh')?.addEventListener('click', refresh);

    const search = document.getElementById('ams-tl-search');
    if (search && search.dataset.bound !== '1') {
      search.dataset.bound = '1';
      search.addEventListener('input', () => {
        clearTimeout(state.timer);
        state.timer = setTimeout(() => { state.page = 1; refresh(); }, 320);
      });
    }

    ['ams-tl-status', 'ams-tl-type', 'ams-tl-request-type'].forEach((id) => {
      const el = document.getElementById(id);
      if (el && el.dataset.bound !== '1') {
        el.dataset.bound = '1';
        el.addEventListener('change', () => { state.page = 1; refresh(); });
      }
    });

    document.querySelectorAll('[data-tl-close]').forEach((btn) => {
      if (btn.dataset.bound === '1') return;
      btn.dataset.bound = '1';
      btn.addEventListener('click', closeReview);
    });

    const approve = document.getElementById('ams-tl-approve');
    if (approve && approve.dataset.bound !== '1') {
      approve.dataset.bound = '1';
      approve.addEventListener('click', () => submitDecision(api, 'approve'));
    }
    const reject = document.getElementById('ams-tl-reject');
    if (reject && reject.dataset.bound !== '1') {
      reject.dataset.bound = '1';
      reject.addEventListener('click', () => submitDecision(api, 'reject'));
    }
  }

  async function init(api) {
    state.api = api;
    state.isLead = isTeamLead();
    const denied = document.getElementById('ams-tl-denied');
    const workspace = document.getElementById('ams-tl-workspace');
    const stats = document.getElementById('ams-tl-stats');

    if (!state.isLead) {
      if (denied) denied.hidden = false;
      if (workspace) workspace.hidden = true;
      if (stats) stats.hidden = true;
      api.icons();
      return;
    }

    if (denied) denied.hidden = true;
    if (workspace) workspace.hidden = false;
    if (stats) stats.hidden = false;
    if (window.AMSRrWorkflow) window.AMSRrWorkflow.init(api);
    bind(api);
    await load(api);
  }

  window.AMSTeamRequests = { init };
})();
