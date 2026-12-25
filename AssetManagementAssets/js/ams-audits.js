(function () {
  'use strict';

  let api = null;
  let data = { logs: [], verification_audits: [], summary: {} };
  let selectedAudit = null;
  let selectedItem = null;
  let pendingAction = '';

  const esc = (v) => String(v ?? '').replace(/[&<>'"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[c]));
  const label = (v) => {
    const raw = String(v || '');
    if (raw === 'full_inventory') return 'All Assets';
    return raw.replace(/[_-]+/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
  };
  const fmt = (v) => {
    const raw = String(v || '');
    if (!raw) return '—';
    const d = new Date(raw.replace(' ', 'T'));
    return Number.isNaN(d.getTime()) ? raw : d.toLocaleString();
  };
  const statusClass = (status) => {
    const s = String(status || '').toLowerCase();
    if (['completed', 'approved', 'resolved', 'saved', 'verified'].includes(s)) return 'success';
    if (['cancelled', 'rejected', 'failed', 'missing', 'damaged'].includes(s)) return 'danger';
    if (['in_progress', 'findings_review', 'pending', 'scheduled', 'moved', 'untagged', 'exception'].includes(s)) return 'warning';
    return 'info';
  };

  function query() {
    const p = new URLSearchParams();
    const fields = {
      search: 'ams-audit-search',
      source: 'ams-audit-source',
      risk: 'ams-audit-risk',
      date_from: 'ams-audit-date-from',
      date_to: 'ams-audit-date-to',
      audit_search: 'ams-verification-search',
      audit_status: 'ams-verification-status',
    };
    Object.entries(fields).forEach(([key, id]) => {
      const v = document.getElementById(id)?.value?.trim();
      if (v) p.set(key, v);
    });
    p.set('limit', '150');
    return p.toString();
  }

  function renderSummary(summary) {
    document.querySelectorAll('[data-audit-stat]').forEach((el) => {
      el.textContent = String(summary?.[el.dataset.auditStat] ?? 0);
    });
  }

  function renderLogs(rows) {
    const body = document.getElementById('ams-audit-log-rows');
    if (!body) return;
    if (!rows.length) {
      body.innerHTML = '<tr><td colspan="8" class="ams-empty">No audit events match the selected filters.</td></tr>';
      return;
    }
    body.innerHTML = rows.map((row) => `<tr class="ams-audit-row">
      <td data-label="Date"><div class="ams-asset-cell"><strong>${esc(fmt(row.created_at))}</strong><small>#${esc(row.id)}</small></div></td>
      <td data-label="Action"><div class="ams-audit-action"><strong>${esc(row.event_label || label(row.event_type))}</strong><small>${esc(row.payload_preview || 'Immutable Asset Management event')}</small></div></td>
      <td data-label="Source"><span class="ams-source-chip">${esc(label(row.source))}</span></td>
      <td data-label="Asset"><div class="ams-asset-cell"><strong>${esc(row.asset_id || row.reference || 'System')}</strong><small>${esc(row.reference && row.reference !== row.asset_id ? row.reference : '')}</small></div></td>
      <td data-label="Status"><span class="ams-chip ${statusClass(row.status)}">${esc((window.AMSStatus && window.AMSStatus.label) ? window.AMSStatus.label(row.status || 'recorded') : label(row.status || 'recorded'))}</span></td>
      <td data-label="Actor">${esc(row.actor_name || 'System')}</td>
      <td data-label="Risk"><span class="ams-risk-chip ${esc(row.risk || 'normal')}">${esc(label(row.risk || 'normal'))}</span></td>
      <td data-label=""><button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-audit-log-open="${esc(row.id)}">View</button></td>
    </tr>`).join('');
    body.querySelectorAll('[data-audit-log-open]').forEach((button) => {
      button.addEventListener('click', () => openLog(Number(button.dataset.auditLogOpen)));
    });
  }

  function renderVerification(rows) {
    const body = document.getElementById('ams-verification-rows');
    if (!body) return;
    if (!rows.length) {
      body.innerHTML = '<tr><td colspan="8" class="ams-empty">No verification audits match the selected filters.</td></tr>';
      return;
    }
    body.innerHTML = rows.map((row) => `<tr class="ams-audit-row">
      <td data-label="Audit"><div class="ams-asset-cell"><strong>${esc(row.audit_title)}</strong><small>${esc(row.ticket_no)}</small></div></td>
      <td data-label="Scope">${esc(label(row.audit_scope))}</td>
      <td data-label="Scheduled">${esc(row.scheduled_date || '—')}</td>
      <td data-label="Owner">${esc(row.auditor_name || '—')}</td>
      <td class="ams-progress-cell" data-label="Progress"><span><em>${esc(row.details?.verified_count || 0)} verified</em><em>${esc(row.progress_percent || 0)}%</em></span><progress max="100" value="${Math.max(0, Math.min(100, Number(row.progress_percent || 0)))}"></progress></td>
      <td data-label="Status"><span class="ams-chip ${statusClass(row.status)}">${esc((window.AMSStatus && window.AMSStatus.label) ? window.AMSStatus.label(row.status) : label(row.status))}</span></td>
      <td data-label="Updated">${esc(fmt(row.updated_at))}</td>
      <td data-label=""><button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-verification-open="${esc(row.id)}">Open</button></td>
    </tr>`).join('');
    body.querySelectorAll('[data-verification-open]').forEach((button) => {
      button.addEventListener('click', () => openVerification(Number(button.dataset.verificationOpen)));
    });
  }

  function openDrawer(title, subtitle, eyebrow, bodyHtml, actionsHtml = '') {
    const drawer = document.getElementById('ams-audit-drawer');
    const scrim = document.getElementById('ams-audit-drawer-scrim');
    if (!drawer || !scrim) return;
    document.getElementById('ams-audit-drawer-title').textContent = title;
    document.getElementById('ams-audit-drawer-subtitle').textContent = subtitle || '';
    document.getElementById('ams-audit-drawer-eyebrow').textContent = eyebrow || 'Audit record';
    document.getElementById('ams-audit-drawer-body').innerHTML = bodyHtml;
    document.getElementById('ams-audit-drawer-actions').innerHTML = actionsHtml;
    scrim.hidden = false;
    drawer.classList.add('open');
    drawer.setAttribute('aria-hidden', 'false');
    document.documentElement.classList.add('ams-modal-open');
    document.body.classList.add('ams-modal-open');
    api.icons();
  }

  function closeDrawer() {
    const drawer = document.getElementById('ams-audit-drawer');
    const scrim = document.getElementById('ams-audit-drawer-scrim');
    drawer?.classList.remove('open');
    drawer?.setAttribute('aria-hidden', 'true');
    if (scrim) scrim.hidden = true;
    document.documentElement.classList.remove('ams-modal-open');
    document.body.classList.remove('ams-modal-open');
    selectedAudit = null;
    selectedItem = null;
  }

  function detailGrid(items) {
    return `<div class="ams-audit-detail-grid">${items.map(([k, v]) => `<div><span>${esc(k)}</span><strong>${esc(v == null || v === '' ? '—' : v)}</strong></div>`).join('')}</div>`;
  }

  function payloadRows(payload) {
    const entries = Object.entries(payload || {});
    if (!entries.length) return '<div class="ams-settings-note"><span data-icon="info"></span><span>No structured payload was stored for this event.</span></div>';
    return `<div class="ams-audit-payload">${entries.map(([key, val]) => {
      const text = val && typeof val === 'object' ? JSON.stringify(val, null, 2) : String(val ?? '');
      return `<div><span>${esc(label(key))}</span><code>${esc(text)}</code></div>`;
    }).join('')}</div>`;
  }

  async function openLog(id) {
    try {
      const row = await api.get(`audits/logs/${id}`);
      const body = `
        <section class="ams-audit-detail-section"><h3>Event information</h3>${detailGrid([
          ['Recorded at', fmt(row.created_at)], ['Risk', label(row.risk)], ['Source', label(row.source)], ['Status', label(row.status || 'recorded')],
          ['Actor', row.actor_name || 'System'], ['Actor ID', row.actor_user_id || '—'], ['Asset ID', row.asset_id || '—'], ['Reference', row.reference || '—'],
          ['Entity', row.entity_type ? `${label(row.entity_type)} #${row.entity_id || '—'}` : '—'], ['Immutable', row.immutable ? 'Yes' : 'No'],
        ])}</section>
        <section class="ams-audit-detail-section"><h3>Stored payload</h3>${payloadRows(row.payload || {})}</section>`;
      openDrawer(row.event_label || label(row.event_type), row.reference || row.asset_id || 'System event', 'Immutable audit event', body);
    } catch (e) {
      api.toast(e.message || 'Unable to load audit log details.', true);
    }
  }

  function timelineHtml(timeline) {
    if (!Array.isArray(timeline) || !timeline.length) return '<p class="ams-muted-note">No workflow timeline is available.</p>';
    return `<div class="ams-audit-timeline">${timeline.map((item) => `<div><strong>${esc(item.label || label(item.status))}</strong><small>${esc(item.actor_name || 'System')} · ${esc(fmt(item.at))}</small></div>`).join('')}</div>`;
  }

  function auditItemsHtml(row) {
    const items = Array.isArray(row.items) ? row.items : [];
    if (row.status === 'scheduled') {
      return '<div class="ams-settings-note"><span data-icon="scan-line"></span><span>The asset snapshot will be frozen from the selected scope when the audit starts.</span></div>';
    }
    if (!items.length) {
      return '<p class="ams-muted-note">No assets are attached to this verification audit.</p>';
    }
    const canVerify = row.status === 'in_progress';
    return `<div class="ams-audit-items-summary"><span><strong>${esc(items.length)}</strong> scoped assets</span><span><strong>${esc(row.details?.pending_count || 0)}</strong> pending</span></div>
      <div class="ams-audit-items-table-wrap"><table class="ams-audit-items-table">
        <thead><tr><th>Asset</th><th>Expected custody</th><th>Expected location</th><th>Result</th><th>Observed details</th><th></th></tr></thead>
        <tbody>${items.map((item) => `<tr>
          <td><div class="ams-asset-cell"><strong>${esc(item.asset_name || 'Asset')}</strong><small>${esc(item.asset_id || '—')} · ${esc(label(item.asset_nature || 'physical'))}${item.category_name ? ` · ${esc(item.category_name)}` : ''}</small></div></td>
          <td><div class="ams-asset-cell"><strong>${esc(item.expected_assignee_name || 'Unassigned')}</strong><small>${esc(item.expected_department || 'No department')}</small></div></td>
          <td>${esc(item.expected_location || '—')}</td>
          <td><span class="ams-chip ${statusClass(item.verification_status)}">${esc(label(item.verification_status))}</span>${item.verified_at ? `<small class="ams-audit-item-meta">${esc(item.verified_by_name || 'Auditor')} · ${esc(fmt(item.verified_at))}</small>` : ''}</td>
          <td><div class="ams-audit-observed"><strong>${esc(item.observed_condition || '—')}</strong><small>${esc([item.observed_assignee, item.observed_location].filter(Boolean).join(' · ') || item.remarks || 'Not recorded')}</small>${item.remarks && (item.observed_assignee || item.observed_location) ? `<small>${esc(item.remarks)}</small>` : ''}</div></td>
          <td>${canVerify ? `<button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" data-audit-item-verify="${esc(item.id)}">${item.verification_status === 'pending' ? 'Verify' : 'Update'}</button>` : ''}</td>
        </tr>`).join('')}</tbody>
      </table></div>`;
  }

  function auditActions(row) {
    const status = String(row.status || '');
    if (status === 'scheduled') return '<button type="button" class="ams-btn ams-btn-danger" data-audit-action="cancel">Cancel</button><button type="button" class="ams-btn ams-btn-primary" data-audit-action="start"><span data-icon="play"></span>Start audit</button>';
    if (status === 'in_progress') {
      const pending = Number(row.details?.pending_count || 0);
      const hint = pending > 0 ? `<span class="ams-audit-action-hint"><span data-icon="scan-search"></span>${esc(pending)} asset${pending === 1 ? '' : 's'} pending verification</span>` : '';
      return `<button type="button" class="ams-btn ams-btn-danger" data-audit-action="cancel">Cancel</button>${hint}<button type="button" class="ams-btn ams-btn-primary" data-audit-action="submit_findings" ${pending > 0 ? 'disabled' : ''}><span data-icon="clipboard-pen-line"></span>Submit findings</button>`;
    }
    if (status === 'findings_review') return '<button type="button" class="ams-btn ams-btn-primary" data-audit-action="complete"><span data-icon="circle-check-big"></span>Complete audit</button>';
    return '';
  }

  async function openVerification(id) {
    try {
      const row = await api.get(`audits/verification/${id}`);
      selectedAudit = row;
      const d = row.details || {};
      const body = `
        <section class="ams-audit-detail-section"><h3>Audit plan</h3>${detailGrid([
          ['Audit number', row.ticket_no], ['Status', label(row.status)], ['Scope', label(row.audit_scope)], ['Asset nature', label(d.asset_nature_scope || 'all')], ['Priority', label(row.priority)],
          ['Scheduled date', row.scheduled_date], ['Audit owner', row.auditor_name], ['Department', d.department_name || '—'], ['Location', d.location_name || '—'],
          ['Category', d.category_name || '—'], ['Sample size', d.sample_size || '—'],
        ])}</section>
        <section class="ams-audit-detail-section"><h3>Objective</h3><div class="ams-settings-note"><span data-icon="target"></span><span>${esc(row.objective || '—')}</span></div></section>
        <section class="ams-audit-detail-section"><h3>Verification counts</h3>${detailGrid([
          ['Expected', d.expected_count || 0], ['Verified', d.verified_count || 0], ['Pending', d.pending_count || 0], ['Matched', d.matched_count || 0],
          ['Missing', d.missing_count || 0], ['Damaged', d.damaged_count || 0], ['Untagged', d.untagged_count || 0], ['Other exceptions', d.exceptions_count || 0], ['Progress', `${row.progress_percent || 0}%`],
        ])}</section>
        <section class="ams-audit-detail-section"><div class="ams-audit-section-heading"><div><h3>Asset verification register</h3><p>Frozen custody and location expectations captured when the audit started.</p></div></div>${auditItemsHtml(row)}</section>
        ${d.findings ? `<section class="ams-audit-detail-section"><h3>Findings</h3><div class="ams-settings-note"><span data-icon="file-search"></span><span>${esc(d.findings)}</span></div></section>` : ''}
        ${d.recommendations ? `<section class="ams-audit-detail-section"><h3>Recommendations</h3><div class="ams-settings-note"><span data-icon="list-checks"></span><span>${esc(d.recommendations)}</span></div></section>` : ''}
        ${d.completion_notes ? `<section class="ams-audit-detail-section"><h3>Completion notes</h3><div class="ams-settings-note"><span data-icon="circle-check-big"></span><span>${esc(d.completion_notes)}</span></div></section>` : ''}
        <section class="ams-audit-detail-section"><h3>Approval timeline</h3>${timelineHtml(d.timeline)}</section>`;
      openDrawer(row.audit_title, row.ticket_no, 'Verification audit', body, auditActions(row));
      document.getElementById('ams-audit-drawer-actions')?.querySelectorAll('[data-audit-action]').forEach((button) => {
        button.addEventListener('click', () => openAction(button.dataset.auditAction));
      });
      document.getElementById('ams-audit-drawer-body')?.querySelectorAll('[data-audit-item-verify]').forEach((button) => {
        button.addEventListener('click', () => {
          const item = (row.items || []).find((entry) => Number(entry.id) === Number(button.dataset.auditItemVerify));
          if (item) openItemVerification(item);
        });
      });
    } catch (e) {
      api.toast(e.message || 'Unable to load verification audit.', true);
    }
  }

  function openDialog(dialog) {
    if (!dialog) return;
    if (typeof dialog.showModal === 'function') dialog.showModal();
    else dialog.setAttribute('open', 'open');
  }
  function closeDialog(dialog) {
    if (!dialog) return;
    if (typeof dialog.close === 'function') dialog.close();
    else dialog.removeAttribute('open');
  }

  function syncPlanScope() {
    const scope = document.getElementById('ams-plan-scope')?.value || '';
    document.querySelectorAll('[data-plan-scope-field]').forEach((field) => {
      field.hidden = field.dataset.planScopeField !== scope;
    });
  }

  function planPayload() {
    const scope = document.getElementById('ams-plan-scope')?.value || '';
    return {
      audit_title: document.getElementById('ams-plan-title')?.value?.trim() || '',
      audit_scope: scope,
      asset_nature_scope: document.getElementById('ams-plan-nature')?.value || 'all',
      scheduled_date: document.getElementById('ams-plan-date')?.value || '',
      auditor_name: document.getElementById('ams-plan-auditor')?.value?.trim() || '',
      priority: document.getElementById('ams-plan-priority')?.value || 'normal',
      department_name: scope === 'department' ? (document.getElementById('ams-plan-department')?.value?.trim() || '') : '',
      location_name: scope === 'location' ? (document.getElementById('ams-plan-location')?.value?.trim() || '') : '',
      category_name: scope === 'category' ? (document.getElementById('ams-plan-category')?.value?.trim() || '') : '',
      sample_size: scope === 'sample' ? Number(document.getElementById('ams-plan-sample-size')?.value || 0) : 0,
      objective: document.getElementById('ams-plan-objective')?.value?.trim() || '',
    };
  }

  function actionFields(action) {
    if (action === 'start') return '<div class="ams-settings-note"><span data-icon="play"></span><span>Starting the audit freezes the eligible asset list and expected custody/location snapshot. The scope cannot be changed afterward.</span></div>';
    if (action === 'submit_findings') {
      const d = selectedAudit?.details || {};
      return `<div class="ams-audit-auto-counts">${detailGrid([
        ['Expected', d.expected_count || 0], ['Verified', d.verified_count || 0], ['Matched', d.matched_count || 0], ['Missing', d.missing_count || 0],
        ['Damaged', d.damaged_count || 0], ['Untagged', d.untagged_count || 0], ['Other exceptions', d.exceptions_count || 0],
      ])}<div class="ams-settings-note"><span data-icon="shield-check"></span><span>Counts are calculated from the asset verification register and cannot be manually changed.</span></div></div><div class="ams-settings-fields"><label><span>Findings *</span><textarea id="ams-action-findings" required placeholder="Document variances, custody gaps, missing tags, condition issues, and control failures."></textarea></label><label><span>Recommendations</span><textarea id="ams-action-recommendations" placeholder="Corrective actions, owners, and expected follow-up."></textarea></label></div>`;
    }
    if (action === 'verify_item') return `<div class="ams-audit-item-context">${detailGrid([
      ['Asset', selectedItem?.asset_name || '—'], ['Asset ID', selectedItem?.asset_id || '—'], ['Expected custodian', selectedItem?.expected_assignee_name || 'Unassigned'],
      ['Expected department', selectedItem?.expected_department || '—'], ['Expected location', selectedItem?.expected_location || '—'],
    ])}</div><div class="ams-settings-fields two-column">
      <label><span>Verification result *</span><select id="ams-item-status" required><option value="">Select result</option><option value="verified">Verified as expected</option><option value="missing">Missing</option><option value="damaged">Damaged</option><option value="moved">Moved / custody mismatch</option><option value="untagged">Tag missing or unreadable</option><option value="exception">Other exception</option></select></label>
      <label><span>Observed condition</span><input id="ams-item-condition" maxlength="120" placeholder="Good, damaged, inaccessible, etc."></label>
      <label><span>Observed custodian</span><input id="ams-item-assignee" maxlength="180" placeholder="Person or department found"></label>
      <label><span>Observed location</span><input id="ams-item-location" maxlength="180" placeholder="Actual location found"></label>
      <label class="wide"><span>Remarks</span><textarea id="ams-item-remarks" placeholder="Required for missing, damaged, moved, untagged, or exception results."></textarea></label>
    </div>`;
    if (action === 'complete') return '<div class="ams-settings-fields"><label><span>Completion notes *</span><textarea id="ams-action-completion" required placeholder="Confirm findings review, corrective-action ownership, and audit closure."></textarea></label></div>';
    if (action === 'cancel') return '<div class="ams-settings-fields"><label><span>Cancellation reason *</span><textarea id="ams-action-reason" required placeholder="Explain why this verification audit is being cancelled."></textarea></label></div>';
    return '';
  }

  function openAction(action) {
    if (!selectedAudit) return;
    selectedItem = null;
    pendingAction = action;
    const titles = { start: 'Start verification audit', submit_findings: 'Submit audit findings', complete: 'Complete verification audit', cancel: 'Cancel verification audit' };
    const descriptions = { start: 'Freeze the scoped asset snapshot and begin verification.', submit_findings: 'Review system-calculated results and record the formal findings.', complete: 'Close the audit after findings review.', cancel: 'Cancel the audit with a mandatory reason.' };
    document.getElementById('ams-audit-action-title').textContent = titles[action] || 'Update audit';
    document.getElementById('ams-audit-action-description').textContent = descriptions[action] || '';
    document.getElementById('ams-audit-action-fields').innerHTML = actionFields(action);
    document.getElementById('ams-audit-action-submit').textContent = action === 'cancel' ? 'Cancel audit' : (action === 'submit_findings' ? 'Submit findings' : (action === 'complete' ? 'Complete audit' : 'Start audit'));
    openDialog(document.getElementById('ams-audit-action-dialog'));
    api.icons();
  }

  function openItemVerification(item) {
    if (!selectedAudit || selectedAudit.status !== 'in_progress') return;
    selectedItem = item;
    pendingAction = 'verify_item';
    document.getElementById('ams-audit-action-title').textContent = 'Verify asset';
    document.getElementById('ams-audit-action-description').textContent = 'Compare the asset found during the audit with the frozen custody and location snapshot.';
    document.getElementById('ams-audit-action-fields').innerHTML = actionFields('verify_item');
    document.getElementById('ams-audit-action-submit').textContent = 'Save verification';
    const status = document.getElementById('ams-item-status');
    if (status) status.value = item.verification_status === 'pending' ? '' : item.verification_status;
    const condition = document.getElementById('ams-item-condition'); if (condition) condition.value = item.observed_condition || '';
    const assignee = document.getElementById('ams-item-assignee'); if (assignee) assignee.value = item.observed_assignee || '';
    const location = document.getElementById('ams-item-location'); if (location) location.value = item.observed_location || '';
    const remarks = document.getElementById('ams-item-remarks'); if (remarks) remarks.value = item.remarks || '';
    openDialog(document.getElementById('ams-audit-action-dialog'));
    api.icons();
  }

  function actionPayload() {
    const payload = { action: pendingAction };
    if (pendingAction === 'submit_findings') {
      Object.assign(payload, {
        findings: document.getElementById('ams-action-findings')?.value?.trim() || '',
        recommendations: document.getElementById('ams-action-recommendations')?.value?.trim() || '',
      });
    } else if (pendingAction === 'verify_item') {
      return {
        verification_status: document.getElementById('ams-item-status')?.value || '',
        observed_condition: document.getElementById('ams-item-condition')?.value?.trim() || '',
        observed_assignee: document.getElementById('ams-item-assignee')?.value?.trim() || '',
        observed_location: document.getElementById('ams-item-location')?.value?.trim() || '',
        remarks: document.getElementById('ams-item-remarks')?.value?.trim() || '',
      };
    } else if (pendingAction === 'complete') payload.completion_notes = document.getElementById('ams-action-completion')?.value?.trim() || '';
    else if (pendingAction === 'cancel') payload.reason = document.getElementById('ams-action-reason')?.value?.trim() || '';
    return payload;
  }

  async function load(showError = true) {
    const logs = document.getElementById('ams-audit-log-rows');
    const audits = document.getElementById('ams-verification-rows');
    if (logs) logs.innerHTML = '<tr><td colspan="8" class="ams-empty">Loading audit activity…</td></tr>';
    if (audits) audits.innerHTML = '<tr><td colspan="8" class="ams-empty">Loading verification audits…</td></tr>';
    try {
      data = await api.get(`audits?${query()}`);
      renderSummary(data.summary || {});
      renderLogs(data.logs || []);
      renderVerification(data.verification_audits || []);
      api.icons();
    } catch (e) {
      if (logs) logs.innerHTML = `<tr><td colspan="8" class="ams-empty">${esc(e.message || 'Unable to load audit activity.')}</td></tr>`;
      if (audits) audits.innerHTML = `<tr><td colspan="8" class="ams-empty">${esc(e.message || 'Unable to load verification audits.')}</td></tr>`;
      if (showError) api.toast(e.message || 'Unable to load audits.', true);
    }
  }

  function wire() {
    const root = document.getElementById('ams-audits-root');
    if (!root || root.dataset.bound === '1') return;
    root.dataset.bound = '1';

    document.querySelectorAll('[data-audit-tab]').forEach((button) => {
      button.addEventListener('click', () => {
        const tab = button.dataset.auditTab;
        document.querySelectorAll('[data-audit-tab]').forEach((item) => {
          const active = item === button;
          item.classList.toggle('active', active);
          item.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        document.querySelectorAll('[data-audit-panel]').forEach((panel) => {
          const active = panel.dataset.auditPanel === tab;
          panel.hidden = !active;
          panel.classList.toggle('active', active);
        });
      });
    });

    let debounce;
    ['ams-audit-search', 'ams-verification-search'].forEach((id) => document.getElementById(id)?.addEventListener('input', () => {
      clearTimeout(debounce);
      debounce = setTimeout(() => load(false), 320);
    }));
    ['ams-audit-source', 'ams-audit-risk', 'ams-audit-date-from', 'ams-audit-date-to', 'ams-verification-status'].forEach((id) => document.getElementById(id)?.addEventListener('change', () => load(false)));
    document.getElementById('ams-verification-refresh')?.addEventListener('click', () => load());
    document.getElementById('ams-audit-filter-reset')?.addEventListener('click', () => {
      ['ams-audit-search', 'ams-audit-source', 'ams-audit-risk', 'ams-audit-date-from', 'ams-audit-date-to'].forEach((id) => {
        const el = document.getElementById(id); if (el) el.value = '';
      });
      load(false);
    });

    document.getElementById('ams-audit-plan-open')?.addEventListener('click', () => {
      const form = document.getElementById('ams-audit-plan-form');
      form?.reset();
      const date = document.getElementById('ams-plan-date');
      if (date) date.min = new Date().toISOString().slice(0, 10);
      syncPlanScope();
      openDialog(document.getElementById('ams-audit-plan-dialog'));
      api.icons();
    });
    document.getElementById('ams-plan-scope')?.addEventListener('change', syncPlanScope);
    document.querySelectorAll('[data-audit-dialog-close]').forEach((button) => button.addEventListener('click', () => closeDialog(document.getElementById('ams-audit-plan-dialog'))));
    document.querySelectorAll('[data-audit-action-close]').forEach((button) => button.addEventListener('click', () => closeDialog(document.getElementById('ams-audit-action-dialog'))));

    document.getElementById('ams-audit-plan-form')?.addEventListener('submit', async (event) => {
      event.preventDefault();
      const button = document.getElementById('ams-plan-submit');
      if (button) button.disabled = true;
      try {
        await api.post('audits/verification', planPayload());
        closeDialog(document.getElementById('ams-audit-plan-dialog'));
        api.toast('Verification audit scheduled.');
        await load(false);
      } catch (e) {
        api.toast(e.message || 'Unable to schedule verification audit.', true);
      } finally {
        if (button) button.disabled = false;
      }
    });

    document.getElementById('ams-audit-action-form')?.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (!selectedAudit) return;
      const button = document.getElementById('ams-audit-action-submit');
      if (button) button.disabled = true;
      try {
        const endpoint = pendingAction === 'verify_item'
          ? `audits/verification/${selectedAudit.id}/items/${selectedItem?.id || 0}`
          : `audits/verification/${selectedAudit.id}/action`;
        const updated = await api.post(endpoint, actionPayload());
        closeDialog(document.getElementById('ams-audit-action-dialog'));
        api.toast(pendingAction === 'verify_item' ? 'Asset verification saved.' : 'Audit workflow updated.');
        await load(false);
        await openVerification(updated.id);
      } catch (e) {
        api.toast(e.message || 'Unable to update audit.', true);
      } finally {
        if (button) button.disabled = false;
      }
    });

    document.getElementById('ams-audit-drawer-close')?.addEventListener('click', closeDrawer);
    document.getElementById('ams-audit-drawer-scrim')?.addEventListener('click', closeDrawer);
  }

  async function init(sharedApi) {
    api = sharedApi;
    if (!document.getElementById('ams-audits-root')) return;
    wire();
    await load();
  }

  window.AMSAudits = { init };
})();
