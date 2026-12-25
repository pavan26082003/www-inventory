<style>
.dms-approvals-page { width: 100%; max-width: 100%; min-width: 0; overflow-x: hidden; }
.dms-approvals-page .dms-approvals-layout { display: grid; grid-template-columns: 1.3fr 1fr; gap: 16px; margin-top: 12px; }
.dms-approvals-page .dms-page-card { background: var(--dms-surface); border: 1px solid var(--dms-border); border-radius: var(--dms-radius-lg); box-shadow: var(--dms-shadow-sm); }
.dms-approvals-page .dms-queue-tabs { display: flex; gap: 4px; padding: 0 14px; border-bottom: 1px solid var(--dms-border-soft); }
.dms-approvals-page .dms-queue-tab { padding: 10px 14px; font-size: 13px; border: none; background: transparent; color: var(--dms-text-muted); cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -1px; }
.dms-approvals-page .dms-queue-tab.is-active { color: var(--dms-primary); border-bottom-color: var(--dms-primary); font-weight: 600; }
.dms-approvals-page .dms-queue-panel { display: none; }
.dms-approvals-page .dms-queue-panel.is-active { display: block; }
.dms-approvals-page tr.is-selected { background: var(--dms-primary-soft); }
.dms-approvals-page .dms-detail-header { padding: 14px 16px; border-bottom: 1px solid var(--dms-border-soft); }
.dms-approvals-page .dms-detail-header h3 { margin: 0 0 4px; font-size: 15px; color: var(--dms-text); }
.dms-approvals-page .dms-detail-body { padding: 14px 16px; }
.dms-approvals-page .dms-detail-row { display: flex; justify-content: space-between; padding: 6px 0; font-size: 13px; border-bottom: 1px solid var(--dms-border-soft); }
.dms-approvals-page .dms-detail-row span { color: var(--dms-text-muted); }
.dms-approvals-page .dms-detail-row strong { color: var(--dms-text); }
.dms-approvals-page .dms-workflow { display: flex; align-items: center; gap: 0; margin: 16px 0; overflow-x: auto; padding-bottom: 4px; }
.dms-approvals-page .dms-workflow-step { flex: 1; min-width: 70px; text-align: center; position: relative; }
.dms-approvals-page .dms-workflow-step:not(:last-child)::after { content: ''; position: absolute; top: 14px; right: -50%; width: 100%; height: 2px; background: var(--dms-border); z-index: 0; }
.dms-approvals-page .dms-workflow-dot { width: 28px; height: 28px; border-radius: 50%; background: var(--dms-border-soft); border: 2px solid var(--dms-border); margin: 0 auto 6px; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 600; color: var(--dms-text-muted); position: relative; z-index: 1; }
.dms-approvals-page .dms-workflow-step.is-done .dms-workflow-dot { background: var(--dms-success-soft); border-color: var(--dms-success); color: var(--dms-success); }
.dms-approvals-page .dms-workflow-step.is-current .dms-workflow-dot { background: var(--dms-primary-soft); border-color: var(--dms-primary); color: var(--dms-primary); }
.dms-approvals-page .dms-workflow-step.is-done:not(:last-child)::after { background: var(--dms-success); }
.dms-approvals-page .dms-workflow-label { font-size: 10px; color: var(--dms-text-muted); }
.dms-approvals-page .dms-detail-actions { display: flex; flex-wrap: wrap; gap: 6px; padding: 12px 16px; border-top: 1px solid var(--dms-border-soft); }
.dms-approvals-page .dms-stat-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
.dms-approvals-page .dms-stat-card { text-align: center; padding: 12px; background: var(--dms-surface-soft); border: 1px solid var(--dms-border-soft); border-radius: var(--dms-radius-md); }
.dms-approvals-page .dms-stat-card strong { display: block; font-size: 22px; color: var(--dms-text); }
.dms-approvals-page .dms-stat-card span { font-size: 11px; color: var(--dms-text-muted); }
.dms-approvals-page .dms-stat-card--warning strong { color: var(--dms-warning); }
.dms-approvals-page .dms-stat-card--success strong { color: var(--dms-success); }
.dms-approvals-page .dms-stat-card--danger strong { color: var(--dms-danger); }
.dms-approvals-page .dms-empty-hint { padding: 24px; text-align: center; color: var(--dms-text-muted); font-size: 13px; }
.dms-approvals-page .dms-doc-preview-wrap { margin: 12px 0; border: 1px solid var(--dms-border-soft); border-radius: var(--dms-radius-md); overflow: hidden; }
.dms-approvals-page .dms-doc-preview-toolbar { display: flex; justify-content: space-between; align-items: center; gap: 8px; padding: 8px 10px; background: var(--dms-surface-soft); border-bottom: 1px solid var(--dms-border-soft); }
.dms-approvals-page .dms-doc-preview-frame { width: 100%; min-height: 320px; border: 0; background: var(--dms-surface); }
.dms-approvals-page .dms-doc-field-table { width: 100%; border-collapse: collapse; font-size: 12px; margin-top: 8px; }
.dms-approvals-page .dms-doc-field-table th, .dms-approvals-page .dms-doc-field-table td { border: 1px solid var(--dms-border-soft); padding: 6px 8px; text-align: left; }
.dms-approvals-page .dms-doc-field-table th { background: var(--dms-surface-soft); width: 40%; }
@media (max-width: 1024px) { .dms-approvals-page .dms-approvals-layout { grid-template-columns: 1fr; } .dms-approvals-page .dms-stat-grid { grid-template-columns: repeat(2, 1fr); } }
</style>

<section class="dms-page dms-approvals-page" data-dms-page="approvals-esign">
  <div class="dms-stat-grid dms-mb-md" data-dms-approval-kpis>
    <div class="dms-stat-card dms-stat-card--warning"><strong>—</strong><span>Pending</span></div>
    <div class="dms-stat-card"><strong>—</strong><span>In Review</span></div>
    <div class="dms-stat-card dms-stat-card--success"><strong>—</strong><span>Approved</span></div>
    <div class="dms-stat-card dms-stat-card--danger"><strong>—</strong><span>Rejected</span></div>
    <div class="dms-stat-card dms-stat-card--success"><strong>—</strong><span>Signed</span></div>
    <div class="dms-stat-card dms-stat-card--warning"><strong>—</strong><span>Overdue SLA</span></div>
  </div>

  <div class="dms-approvals-layout">
    <div class="dms-page-card">
      <div class="dms-card-header"><h3>Approvals &amp; E-Sign</h3><div class="dms-flex dms-items-center dms-gap-sm"><span class="dms-text-xs dms-text-muted">Uploaded → Under Review → Approved → E-Sign → Signed → Locked</span><button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-refresh-queue>Refresh</button></div></div>
      <div class="dms-queue-tabs">
        <button type="button" class="dms-queue-tab is-active" data-dms-queue-tab="approval">Pending Approvals</button>
        <button type="button" class="dms-queue-tab" data-dms-queue-tab="esign">Pending Signatures</button>
        <button type="button" class="dms-queue-tab" data-dms-queue-tab="approved">Approved</button>
        <button type="button" class="dms-queue-tab" data-dms-queue-tab="signed">Signed</button>
        <button type="button" class="dms-queue-tab" data-dms-queue-tab="locked">Locked</button>
        <button type="button" class="dms-queue-tab" data-dms-queue-tab="rejected">Rejected</button>
      </div>
      <div class="dms-queue-panel is-active" data-dms-queue-panel="approval">
        <div class="dms-table-wrap">
          <table class="dms-table dms-table-stack" data-dms-approval-table>
            <thead><tr><th>Document</th><th>Module</th><th>Approver</th><th>Status</th><th>SLA</th></tr></thead>
            <tbody data-dms-approval-tbody><tr><td colspan="5" class="dms-empty-hint">Loading…</td></tr></tbody>
          </table>
        </div>
      </div>
      <div class="dms-queue-panel" data-dms-queue-panel="esign">
        <div class="dms-table-wrap">
          <table class="dms-table dms-table-stack" data-dms-esign-table>
            <thead><tr><th>Document</th><th>Signer</th><th>Status</th><th>Requested</th></tr></thead>
            <tbody data-dms-esign-tbody><tr><td colspan="4" class="dms-empty-hint">Loading…</td></tr></tbody>
          </table>
        </div>
      </div>
      <div class="dms-queue-panel" data-dms-queue-panel="approved">
        <div class="dms-table-wrap">
          <table class="dms-table dms-table-stack" data-dms-approved-table>
            <thead><tr><th>Document</th><th>Module</th><th>Approver</th><th>Status</th></tr></thead>
            <tbody data-dms-approved-tbody><tr><td colspan="4" class="dms-empty-hint">Loading…</td></tr></tbody>
          </table>
        </div>
      </div>
      <div class="dms-queue-panel" data-dms-queue-panel="signed">
        <div class="dms-table-wrap">
          <table class="dms-table dms-table-stack" data-dms-signed-table>
            <thead><tr><th>Document</th><th>Signer</th><th>Status</th><th>Signed At</th></tr></thead>
            <tbody data-dms-signed-tbody><tr><td colspan="4" class="dms-empty-hint">Loading…</td></tr></tbody>
          </table>
        </div>
      </div>
      <div class="dms-queue-panel" data-dms-queue-panel="locked">
        <div class="dms-table-wrap">
          <table class="dms-table dms-table-stack" data-dms-locked-table>
            <thead><tr><th>Document</th><th>Module</th><th>Status</th><th>Locked At</th></tr></thead>
            <tbody data-dms-locked-tbody><tr><td colspan="4" class="dms-empty-hint">Loading…</td></tr></tbody>
          </table>
        </div>
      </div>
      <div class="dms-queue-panel" data-dms-queue-panel="rejected">
        <div class="dms-table-wrap">
          <table class="dms-table dms-table-stack" data-dms-rejected-table>
            <thead><tr><th>Document</th><th>Module</th><th>Approver</th><th>Status</th></tr></thead>
            <tbody data-dms-rejected-tbody><tr><td colspan="4" class="dms-empty-hint">Loading…</td></tr></tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="dms-page-card" data-dms-detail-panel>
      <div class="dms-detail-header">
        <h3 data-dms-detail-title>Select a queue item</h3>
        <span class="dms-text-xs dms-text-muted" data-dms-detail-sub>Click a row to view details</span>
      </div>
      <div class="dms-detail-body">
        <div class="dms-doc-preview-wrap" data-dms-approval-preview-wrap hidden>
          <div class="dms-doc-preview-toolbar">
            <strong class="dms-text-sm">Document Content</strong>
            <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-approval-expand-preview hidden>Expand</button>
          </div>
          <div data-dms-approval-preview-body><div class="dms-empty-hint">Select a document to preview</div></div>
          <div class="dms-p-md" data-dms-approval-preview-fields hidden></div>
        </div>
        <div class="dms-workflow" data-dms-workflow>
          <div class="dms-workflow-step" data-step="uploaded"><div class="dms-workflow-dot">1</div><div class="dms-workflow-label">Uploaded</div></div>
          <div class="dms-workflow-step" data-step="review"><div class="dms-workflow-dot">2</div><div class="dms-workflow-label">Under Review</div></div>
          <div class="dms-workflow-step" data-step="approved"><div class="dms-workflow-dot">3</div><div class="dms-workflow-label">Approved</div></div>
          <div class="dms-workflow-step" data-step="esign"><div class="dms-workflow-dot">4</div><div class="dms-workflow-label">E-Sign</div></div>
          <div class="dms-workflow-step" data-step="signed"><div class="dms-workflow-dot">5</div><div class="dms-workflow-label">Signed</div></div>
          <div class="dms-workflow-step" data-step="locked"><div class="dms-workflow-dot">6</div><div class="dms-workflow-label">Locked</div></div>
        </div>
        <div data-dms-detail-fields><div class="dms-empty-hint">No item selected</div></div>
        <ul class="dms-timeline dms-mt-md" data-dms-detail-timeline></ul>
      </div>
      <div class="dms-detail-actions" data-dms-detail-actions hidden>
        <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-approval-action="approve">Approve</button>
        <button type="button" class="dms-btn dms-btn-sm dms-btn-danger" data-dms-approval-action="reject">Reject</button>
        <button type="button" class="dms-btn dms-btn-sm" data-dms-approval-action="request_changes">Request Changes</button>
        <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-approval-action="sign">Sign</button>
        <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-approval-action="lock" hidden>Lock Document</button>
        <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-approval-action="send_reminder">Send Reminder</button>
      </div>
    </div>
  </div>
</section>

<script>
(function () {
  'use strict';
  var page = document.querySelector('.dms-approvals-page');
  if (!page) return;

  var state = { selected: null, queueType: 'approval', lastPreview: null };

  var WORKFLOW_STEPS = ['uploaded', 'review', 'approved', 'esign', 'signed', 'locked'];

  function esc(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function badgeClass(status) {
    var s = String(status || '').toLowerCase();
    if (s.indexOf('approv') !== -1 || s.indexOf('sign') !== -1) return 'dms-badge-success';
    if (s.indexOf('pending') !== -1 || s.indexOf('review') !== -1) return 'dms-badge-warning';
    if (s.indexOf('reject') !== -1) return 'dms-badge-danger';
    return 'dms-badge-info';
  }

  function renderKpis(statsWrap) {
    var el = page.querySelector('[data-dms-approval-kpis]');
    if (!el) return;
    var s = (statsWrap && statsWrap.stats) ? statsWrap.stats : (statsWrap || {});
    el.innerHTML =
      '<div class="dms-stat-card dms-stat-card--warning"><strong>' + esc(String(s.pending || 0)) + '</strong><span>Pending</span></div>' +
      '<div class="dms-stat-card"><strong>' + esc(String(s.in_review || 0)) + '</strong><span>In Review</span></div>' +
      '<div class="dms-stat-card dms-stat-card--success"><strong>' + esc(String(s.approved || 0)) + '</strong><span>Approved</span></div>' +
      '<div class="dms-stat-card dms-stat-card--danger"><strong>' + esc(String(s.rejected || 0)) + '</strong><span>Rejected</span></div>' +
      '<div class="dms-stat-card dms-stat-card--success"><strong>' + esc(String(s.signed || 0)) + '</strong><span>Signed</span></div>' +
      '<div class="dms-stat-card dms-stat-card--warning"><strong>' + esc(String(s.overdue_sla || 0)) + '</strong><span>Overdue SLA</span></div>';
  }

  function renderGenericQueue(tbody, items, cols, queueType) {
    if (!tbody) return;
    queueType = queueType || 'approval';
    if (!items.length) { tbody.innerHTML = '<tr><td colspan="' + cols + '" class="dms-empty-hint">Queue empty</td></tr>'; return; }
    tbody.innerHTML = items.map(function (item) {
      return '<tr data-queue-item data-queue-type="' + esc(queueType) + '" data-item-id="' + esc(item.id) + '" data-document-id="' + esc(item.document_id) + '"><td data-label="Document">' + esc(item.title) + '</td><td data-label="Module">' + esc(item.module || item.signer_name || '—') + '</td><td data-label="Col3">' + esc(item.approver_name || item.signer_name || '—') + '</td><td data-label="Status"><span class="dms-badge ' + badgeClass(item.status) + '">' + esc(item.status) + '</span></td></tr>';
    }).join('');
  }

  function renderSignedQueue(queue) {
    var tbody = page.querySelector('[data-dms-signed-tbody]');
    if (!tbody) return;
    var items = (queue && queue.queue) ? queue.queue : [];
    if (!items.length) { tbody.innerHTML = '<tr><td colspan="4" class="dms-empty-hint">No signed documents</td></tr>'; return; }
    tbody.innerHTML = items.map(function (item) {
      return '<tr data-queue-item data-queue-type="signed" data-item-id="' + esc(item.id) + '" data-document-id="' + esc(item.document_id) + '"><td data-label="Document">' + esc(item.title) + '</td><td data-label="Signer">' + esc(item.signer_name || '—') + '</td><td data-label="Status"><span class="dms-badge dms-badge-success">' + esc(item.status) + '</span></td><td data-label="Signed">' + esc(item.signed_at || '—') + '</td></tr>';
    }).join('');
  }

  function renderLockedQueue(queue) {
    var tbody = page.querySelector('[data-dms-locked-tbody]');
    if (!tbody) return;
    var items = (queue && queue.queue) ? queue.queue : [];
    if (!items.length) { tbody.innerHTML = '<tr><td colspan="4" class="dms-empty-hint">No locked documents</td></tr>'; return; }
    tbody.innerHTML = items.map(function (item) {
      return '<tr data-queue-item data-queue-type="locked" data-item-id="' + esc(item.id) + '" data-document-id="' + esc(item.document_id) + '"><td data-label="Document">' + esc(item.title) + '</td><td data-label="Module">' + esc(item.module || '—') + '</td><td data-label="Status"><span class="dms-badge dms-badge-info">' + esc(item.status) + '</span></td><td data-label="Locked">' + esc(item.locked_at || '—') + '</td></tr>';
    }).join('');
  }

  function renderDocumentPreview(preview, documentId) {
    var wrap = page.querySelector('[data-dms-approval-preview-wrap]');
    var body = page.querySelector('[data-dms-approval-preview-body]');
    var fieldsEl = page.querySelector('[data-dms-approval-preview-fields]');
    var openBtn = page.querySelector('[data-dms-approval-expand-preview]');
    if (!wrap || !body) return;

    preview = preview || {};
    state.lastPreview = preview;
    wrap.hidden = false;

    if (openBtn) {
      openBtn.hidden = !preview.view_url;
    }

    var mode = String(preview.preview_mode || 'missing');
    if (!preview.has_file || mode === 'missing') {
      body.innerHTML = '<div class="dms-empty-hint">No file to preview. Open Document Vault to upload or generate the document first.</div>';
    } else if (mode === 'iframe') {
      body.innerHTML = '<iframe class="dms-doc-preview-frame" title="Document preview" src="' + esc(preview.view_url || '') + '"></iframe>';
    } else if (mode === 'image') {
      body.innerHTML = '<img style="max-width:100%;display:block;margin:0 auto;" alt="Document preview" src="' + esc(preview.view_url || '') + '">';
    } else if (mode === 'text') {
      body.innerHTML = '<pre style="white-space:pre-wrap;padding:12px;font-size:12px;max-height:280px;overflow:auto;">' + esc(preview.content_text || '') + '</pre>';
    } else {
      body.innerHTML = '<div class="dms-empty-hint">Preview not available for this file type. Review Document Data below.</div>';
    }

    if (fieldsEl) {
      var fields = preview.content_fields || [];
      if (!fields.length) {
        fieldsEl.hidden = true;
        fieldsEl.innerHTML = '';
      } else {
        fieldsEl.hidden = false;
        fieldsEl.innerHTML = '<div class="dms-text-xs dms-text-muted dms-mb-xs">Data inside document</div><table class="dms-doc-field-table"><tbody>' +
          fields.map(function (f) {
            return '<tr><th>' + esc(f.label) + '</th><td>' + esc(f.value) + '</td></tr>';
          }).join('') + '</tbody></table>';
      }
    }
  }

  function loadDocumentPreview(documentId) {
    if (!window.DMS || !window.DMS.apiFetch || !documentId) return;
    window.DMS.apiFetch('document-vault/preview/' + documentId)
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Preview unavailable');
        renderDocumentPreview(res.data || {}, documentId);
      })
      .catch(function () {
        renderDocumentPreview({ preview_mode: 'missing', has_file: false }, documentId);
      });
  }

  function loadDetails(documentId, fallbackItem, type) {
    if (!window.DMS || !window.DMS.apiFetch) {
      renderDetail(fallbackItem, type);
      return;
    }
    window.DMS.apiFetch('approvals-esign/details/' + documentId)
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Details unavailable');
        var d = res.data || {};
        var doc = d.document || {};
        var workflow = d.workflow || {};
        var evidence = d.esign_evidence || {};
        var cert = evidence.certificates && evidence.certificates.length ? evidence.certificates[0] : {};
        var merged = Object.assign({}, fallbackItem, doc, {
          status: workflow.display || doc.status || fallbackItem.status,
          workflow_stage: workflow.stage || doc.workflow_stage || '',
          queue_tab: workflow.queue_tab || doc.queue_tab || type,
          signature_certificate_no: cert.certificate_no || doc.signature_certificate_no || '',
          signature_certificate_hash: cert.certificate_hash || doc.signature_certificate_hash || '',
          signature_evidence_status: cert.certificate_status ? 'complete' : (doc.signature_evidence_status || ''),
          certificate_status: cert.certificate_status || '',
          evidence_events_count: evidence.events ? evidence.events.length : 0
        });
        var detailType = merged.queue_tab || type;
        renderDetail(merged, detailType);
        loadDocumentPreview(documentId);
        if (d.timeline && d.timeline.length) {
          var timeline = page.querySelector('[data-dms-detail-timeline]');
          if (timeline) {
            timeline.innerHTML = d.timeline.map(function (step) {
              return '<li class="dms-timeline-item"><span class="dms-timeline-dot"></span><div class="dms-timeline-content"><strong>' + esc(step.step) + '</strong><span>' + esc(step.status) + '</span></div></li>';
            }).join('');
          }
        }
      })
      .catch(function () { renderDetail(fallbackItem, type); });
  }

  function renderApprovalQueue(queue) {
    var tbody = page.querySelector('[data-dms-approval-tbody]');
    if (!tbody) return;
    var items = (queue && queue.queue) ? queue.queue : [];
    if (!items.length) { tbody.innerHTML = '<tr><td colspan="5" class="dms-empty-hint">Queue empty</td></tr>'; return; }
    tbody.innerHTML = items.map(function (item) {
      return '<tr data-queue-item data-queue-type="approval" data-item-id="' + esc(item.id) + '" data-document-id="' + esc(item.document_id) + '" data-workflow-task-id="' + esc(item.workflow_task_id || '') + '" data-workflow-instance-id="' + esc(item.workflow_instance_id || '') + '"><td data-label="Document">' + esc(item.title) + '</td><td data-label="Module">' + esc(item.module) + '</td><td data-label="Approver">' + esc(item.approver_name || '—') + '</td><td data-label="Status"><span class="dms-badge ' + badgeClass(item.status) + '">' + esc(item.status) + '</span></td><td data-label="SLA">' + esc(item.sla_due_at || '—') + '</td></tr>';
    }).join('');
  }

  function renderEsignQueue(queue) {
    var tbody = page.querySelector('[data-dms-esign-tbody]');
    if (!tbody) return;
    var items = (queue && queue.queue) ? queue.queue : [];
    if (!items.length) { tbody.innerHTML = '<tr><td colspan="4" class="dms-empty-hint">No signature requests</td></tr>'; return; }
    tbody.innerHTML = items.map(function (item) {
      return '<tr data-queue-item data-queue-type="esign" data-item-id="' + esc(item.id) + '" data-document-id="' + esc(item.document_id) + '"><td data-label="Document">' + esc(item.title) + '</td><td data-label="Signer">' + esc(item.signer_name || '—') + '</td><td data-label="Status"><span class="dms-badge ' + badgeClass(item.status) + '">' + esc(item.status) + '</span></td><td data-label="Requested">' + esc(item.requested_at || '—') + '</td></tr>';
    }).join('');
  }

  function setWorkflow(status) {
    var current = 'review';
    var s = String(status || '').toLowerCase();
    if (s === 'locked' || s.indexOf('lock') !== -1) current = 'locked';
    else if (s === 'signed' || (s.indexOf('sign') !== -1 && s.indexOf('pending') === -1)) current = 'signed';
    else if (s.indexOf('awaiting') !== -1 || s.indexOf('esign') !== -1 || s === 'pending signature') current = 'esign';
    else if (s.indexOf('approv') !== -1) current = 'approved';
    else if (s.indexOf('reject') !== -1) current = 'review';
    else if (s.indexOf('pending') !== -1 || s.indexOf('review') !== -1) current = 'review';
    else current = 'uploaded';

    var idx = WORKFLOW_STEPS.indexOf(current);
    page.querySelectorAll('[data-dms-workflow] .dms-workflow-step').forEach(function (step, i) {
      var name = step.getAttribute('data-step');
      var si = WORKFLOW_STEPS.indexOf(name);
      step.classList.remove('is-done', 'is-current');
      if (si < idx) step.classList.add('is-done');
      if (si === idx) step.classList.add('is-current');
      if (si < idx) step.classList.add('is-done');
    });
  }

  function updateActionButtons(type, status) {
    var actions = page.querySelector('[data-dms-detail-actions]');
    if (!actions) return;
    var s = String(status || '').toLowerCase();
    var stage = String((state.selected && state.selected.item && state.selected.item.workflow_stage) || '').toLowerCase();
    actions.querySelectorAll('[data-dms-approval-action]').forEach(function (btn) {
      var act = btn.getAttribute('data-dms-approval-action');
      var show = false;
      if (type === 'locked') {
        show = false;
      } else if (type === 'signed' || stage === 'signed' || (s.indexOf('sign') !== -1 && s.indexOf('pending') === -1)) {
        show = act === 'lock';
      } else if (type === 'esign') {
        show = act === 'sign' || act === 'send_reminder';
        if (act === 'sign' && s.indexOf('sign') !== -1 && s.indexOf('pending') === -1) show = false;
      } else if (type === 'approved') {
        show = act === 'send_reminder';
      } else if (type === 'rejected') {
        show = false;
      } else {
        show = act === 'approve' || act === 'reject' || act === 'request_changes';
      }
      btn.hidden = !show;
    });
  }

  function renderDetail(item, type) {
    state.selected = { item: item, type: type };
    page.querySelector('[data-dms-detail-title]').textContent = item.title || 'Document';
    page.querySelector('[data-dms-detail-sub]').textContent = (item.module || '') + ' · ' + (item.document_type || item.status || '');
    setWorkflow(item.workflow_stage || item.status);

    var fields = page.querySelector('[data-dms-detail-fields]');
    var rows = [
      ['Document ID', item.document_id],
      ['Status', item.status],
      ['Module', item.module],
      ['Type', item.document_type || '—']
    ];
    if (type === 'approval' || type === 'approved' || type === 'rejected') rows.push(['Approver', item.approver_name || '—'], ['SLA Due', item.sla_due_at || '—']);
    else if (type === 'locked') rows.push(['Locked At', item.locked_at || '—']);
    else rows.push(['Signer', item.signer_name || '—'], ['Email', item.signer_email || '—']);
    if (item.signature_evidence_status) rows.push(['Evidence', item.signature_evidence_status]);
    if (item.signature_certificate_no) rows.push(['Certificate No', item.signature_certificate_no]);
    if (item.certificate_status) rows.push(['Certificate Status', item.certificate_status]);
    if (item.evidence_events_count) rows.push(['Evidence Events', item.evidence_events_count]);
    fields.innerHTML = rows.map(function (r) {
      return '<div class="dms-detail-row"><span>' + esc(r[0]) + '</span><strong>' + esc(r[1]) + '</strong></div>';
    }).join('');

    page.querySelector('[data-dms-detail-actions]').hidden = type === 'rejected' || type === 'locked';
    updateActionButtons(type, item.status);
    page.querySelectorAll('[data-dms-approval-table] tbody tr, [data-dms-esign-table] tbody tr, [data-dms-approved-table] tbody tr, [data-dms-signed-table] tbody tr, [data-dms-locked-table] tbody tr, [data-dms-rejected-table] tbody tr').forEach(function (r) {
      r.classList.toggle('is-selected', r.getAttribute('data-item-id') === String(item.id));
    });
  }

  function loadData() {
    if (!window.DMS || !window.DMS.apiFetch) return;
    window.DMS.apiFetch('approvals-esign/data')
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Failed to load queue');
        var d = res.data || {};
        renderKpis(d.stats);
        renderApprovalQueue(d.approval_queue);
        renderEsignQueue(d.signature_queue);
        renderGenericQueue(page.querySelector('[data-dms-approved-tbody]'), (d.approved && d.approved.queue) ? d.approved.queue : [], 4, 'approved');
        renderSignedQueue(d.signed);
        renderLockedQueue(d.locked);
        renderGenericQueue(page.querySelector('[data-dms-rejected-tbody]'), (d.rejected && d.rejected.queue) ? d.rejected.queue : [], 4, 'rejected');
      })
      .catch(function (err) {
        if (window.DMS) window.DMS.showToast(err.message || 'Queue unavailable', 'warning');
      });
  }

  function postAction(actionType) {
    if (!window.DMS || !window.DMS.apiFetch || !state.selected) {
      if (window.DMS) window.DMS.showToast('Select a queue item first', 'warning');
      return;
    }
    var routeMap = {
      approve: 'approvals-esign/approve',
      reject: 'approvals-esign/reject',
      request_changes: 'approvals-esign/request-changes',
      sign: 'approvals-esign/sign',
      lock: 'approvals-esign/lock',
      send_reminder: 'approvals-esign/send-reminder'
    };
    var path = routeMap[actionType] || 'approvals-esign/action';
    var body = {
      action_type: actionType,
      action: actionType,
      approval_id: state.selected.item.id,
      workflow_task_id: state.selected.item.workflow_task_id || '',
      workflow_instance_id: state.selected.item.workflow_instance_id || '',
      esign_id: state.selected.item.id,
      document_id: state.selected.item.document_id,
      queue_type: state.selected.type
    };
    window.DMS.apiFetch(path, { method: 'POST', body: body })
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Action failed');
        if (window.DMS) window.DMS.showToast((res.data && res.data.message) || 'Action completed', 'success');
        loadData();
      })
      .catch(function (err) {
        if (window.DMS) window.DMS.showToast(err.message || 'Action failed', 'danger');
      });
  }

  page.addEventListener('click', function (e) {
    var tab = e.target.closest('[data-dms-queue-tab]');
    if (tab) {
      var name = tab.getAttribute('data-dms-queue-tab');
      page.querySelectorAll('[data-dms-queue-tab]').forEach(function (t) { t.classList.toggle('is-active', t === tab); });
      page.querySelectorAll('[data-dms-queue-panel]').forEach(function (p) { p.classList.toggle('is-active', p.getAttribute('data-dms-queue-panel') === name); });
      return;
    }
    var row = e.target.closest('[data-queue-item]');
    if (row) {
      var type = row.getAttribute('data-queue-type');
      var id = row.getAttribute('data-item-id');
      var docId = row.getAttribute('data-document-id');
      var item = {
        id: id, document_id: docId,
        workflow_task_id: row.getAttribute('data-workflow-task-id') || '',
        workflow_instance_id: row.getAttribute('data-workflow-instance-id') || '',
        title: row.cells[0] ? row.cells[0].textContent : '',
        module: row.cells[1] ? row.cells[1].textContent : '',
        status: row.querySelector('.dms-badge') ? row.querySelector('.dms-badge').textContent : '',
        approver_name: type === 'approval' && row.cells[2] ? row.cells[2].textContent : '',
        signer_name: (type === 'esign' || type === 'signed') && row.cells[1] ? row.cells[1].textContent : '',
        sla_due_at: type === 'approval' && row.cells[4] ? row.cells[4].textContent : ''
      };
      renderDetail(item, type);
      loadDetails(docId, item, type);
      return;
    }
    var action = e.target.closest('[data-dms-approval-action]');
    if (action) { postAction(action.getAttribute('data-dms-approval-action')); return; }
    if (e.target.closest('[data-dms-approval-expand-preview]')) {
      var iframe = page.querySelector('[data-dms-approval-preview-body] iframe');
      var wrap = page.querySelector('[data-dms-approval-preview-wrap]');
      if (iframe) iframe.style.minHeight = '560px';
      if (wrap) wrap.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      return;
    }
    if (e.target.closest('[data-dms-refresh-queue]')) loadData();
  });

  function init() {
    loadData();
    var openDocId = sessionStorage.getItem('dms_open_approvals_doc');
    if (openDocId) {
      sessionStorage.removeItem('dms_open_approvals_doc');
      loadDetails(openDocId, { document_id: openDocId, title: 'Document #' + openDocId, status: 'Pending Approval' }, 'approval');
    }
  }
  document.addEventListener('dms:page-loaded', function (ev) {
    if (ev.detail && ev.detail.page === 'approvals-esign') init();
  });
  init();
})();
</script>
