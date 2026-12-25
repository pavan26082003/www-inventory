<style>
.dms-vault-page { width: 100%; max-width: 100%; min-width: 0; overflow-x: hidden; }
.dms-vault-page .dms-vault-toolbar { display: flex; flex-wrap: wrap; gap: 8px; align-items: flex-end; margin-bottom: 12px; padding: 12px; background: var(--dms-surface); border: 1px solid var(--dms-border); border-radius: var(--dms-radius-lg); }
.dms-vault-page .dms-vault-filter { flex: 1; min-width: 130px; }
.dms-vault-page .dms-vault-actions { display: flex; gap: 6px; flex-wrap: wrap; }
.dms-vault-page .dms-vault-detail-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid var(--dms-border-soft); font-size: 13px; }
.dms-vault-page .dms-vault-detail-row span { color: var(--dms-text-muted); }
.dms-vault-page .dms-vault-detail-row strong { color: var(--dms-text); text-align: right; max-width: 60%; word-break: break-word; }
.dms-vault-page tr.is-selected { background: var(--dms-primary-soft); }
.dms-vault-page .dms-vault-section-title { font-size: 12px; font-weight: 650; color: var(--dms-text-muted); text-transform: uppercase; letter-spacing: 0.04em; margin: 16px 0 8px; }
.dms-vault-page .dms-smart-action { padding: 12px; background: var(--dms-primary-soft); border: 1px solid var(--dms-border); border-radius: var(--dms-radius-md); margin-bottom: 12px; }
.dms-vault-page .dms-smart-action strong { display: block; color: var(--dms-text); font-size: 13px; margin-bottom: 4px; }
.dms-vault-page .dms-smart-action span { font-size: 12px; color: var(--dms-text-muted); }
.dms-vault-page .dms-version-item { padding: 8px 10px; border: 1px solid var(--dms-border-soft); border-radius: var(--dms-radius-md); margin-bottom: 6px; font-size: 12px; background: var(--dms-surface-soft); }
.dms-vault-page .dms-version-item.is-current { border-color: var(--dms-primary); background: var(--dms-primary-soft); }
.dms-vault-page .dms-missing-item { padding: 6px 10px; font-size: 12px; color: var(--dms-warning); background: var(--dms-warning-soft); border-radius: var(--dms-radius-sm); margin-bottom: 4px; }
.dms-vault-page .dms-drawer-tabs { display: flex; gap: 4px; margin-bottom: 12px; border-bottom: 1px solid var(--dms-border-soft); padding-bottom: 8px; }
.dms-vault-page .dms-drawer-tab { padding: 6px 12px; font-size: 12px; border: none; background: transparent; color: var(--dms-text-muted); cursor: pointer; border-radius: var(--dms-radius-sm); }
.dms-vault-page .dms-drawer-tab.is-active { background: var(--dms-primary-soft); color: var(--dms-primary); font-weight: 600; }
.dms-vault-page .dms-drawer-panel { display: none; }
.dms-vault-page .dms-drawer-panel.is-active { display: block; }
.dms-vault-page .dms-empty-hint { padding: 16px; text-align: center; color: var(--dms-text-muted); font-size: 13px; }
.dms-vault-page .dms-erp-chain { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin: 10px 0 14px; }
.dms-vault-page .dms-erp-chain-node { padding: 6px 10px; font-size: 11px; background: var(--dms-surface-soft); border: 1px solid var(--dms-border-soft); border-radius: var(--dms-radius-sm); color: var(--dms-text); }
.dms-vault-page .dms-erp-chain-node.is-current { background: var(--dms-primary-soft); border-color: var(--dms-primary); color: var(--dms-primary); font-weight: 600; }
.dms-vault-page .dms-erp-chain-arrow { color: var(--dms-text-muted); font-size: 12px; }
.dms-vault-page .dms-completeness-badge { display: inline-block; padding: 4px 10px; font-size: 12px; font-weight: 600; border-radius: var(--dms-radius-sm); background: var(--dms-success-soft); color: var(--dms-success); margin-bottom: 10px; }
.dms-vault-page .dms-passport-section { margin-bottom: 12px; }
.dms-vault-page .dms-ai-meta-row { display: flex; justify-content: space-between; padding: 6px 0; font-size: 12px; border-bottom: 1px solid var(--dms-border-soft); }
.dms-vault-page .dms-ai-meta-row span { color: var(--dms-text-muted); }
.dms-vault-page .dms-ai-meta-row strong { color: var(--dms-text); }
.dms-vault-page .dms-ai-badge { display: inline-block; padding: 2px 8px; font-size: 10px; border-radius: var(--dms-radius-sm); margin-left: 4px; }
.dms-vault-page .dms-ai-badge--suggested { background: var(--dms-info-soft); color: var(--dms-info); }
.dms-vault-page .dms-ai-badge--confirmed { background: var(--dms-success-soft); color: var(--dms-success); }
.dms-vault-page .dms-ai-badge--low { background: var(--dms-warning-soft); color: var(--dms-warning); }
.dms-vault-page .dms-ai-badge--review { background: var(--dms-warning-soft); color: var(--dms-warning); }
.dms-vault-page .dms-file-input-hidden { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); border: 0; }
.dms-vault-page .dms-doc-preview-wrap { margin-bottom: 12px; }
.dms-vault-page .dms-doc-preview-toolbar { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; margin-bottom: 8px; }
.dms-vault-page .dms-doc-preview-frame { width: 100%; min-height: 480px; border: 1px solid var(--dms-border); border-radius: var(--dms-radius-md); background: var(--dms-surface-soft); }
.dms-vault-page .dms-doc-preview-image { max-width: 100%; border: 1px solid var(--dms-border); border-radius: var(--dms-radius-md); }
.dms-vault-page .dms-doc-preview-text { white-space: pre-wrap; font-size: 12px; line-height: 1.5; padding: 12px; background: var(--dms-surface-soft); border: 1px solid var(--dms-border-soft); border-radius: var(--dms-radius-md); max-height: 480px; overflow: auto; }
.dms-vault-page .dms-doc-field-table { width: 100%; border-collapse: collapse; font-size: 12px; margin-top: 10px; }
.dms-vault-page .dms-doc-field-table th, .dms-vault-page .dms-doc-field-table td { border: 1px solid var(--dms-border-soft); padding: 8px 10px; text-align: left; }
.dms-vault-page .dms-doc-field-table th { background: var(--dms-surface-soft); color: var(--dms-text-muted); width: 38%; }
</style>

<section class="dms-page dms-vault-page" data-dms-page="document-vault">
  <div class="dms-vault-toolbar">
    <div class="dms-vault-filter"><label class="dms-label">Search</label><input type="search" class="dms-input" data-dms-filter="search" placeholder="Search documents…"></div>
    <div class="dms-vault-filter"><label class="dms-label">Type</label><select class="dms-select" data-dms-filter="type"><option value="">All Types</option></select></div>
    <div class="dms-vault-filter"><label class="dms-label">Module</label><select class="dms-select" data-dms-filter="module"><option value="">All Modules</option></select></div>
    <div class="dms-vault-filter"><label class="dms-label">Status</label><select class="dms-select" data-dms-filter="status"><option value="">All Statuses</option></select></div>
    <div class="dms-vault-filter"><label class="dms-label">Scope</label><select class="dms-select" data-dms-filter="document_scope"><option value="">All Scopes</option></select></div>
    <div class="dms-vault-filter"><label class="dms-label">Lifecycle</label><select class="dms-select" data-dms-filter="lifecycle_status"><option value="">All Lifecycle</option></select></div>
    <div class="dms-vault-filter"><label class="dms-label">Security</label><select class="dms-select" data-dms-filter="security_level"><option value="">All Security</option></select></div>
    <div class="dms-vault-filter"><label class="dms-label">Retention</label><select class="dms-select" data-dms-filter="retention_status"><option value="">All Retention</option></select></div>
    <div class="dms-vault-filter"><label class="dms-label">Owner</label><input type="search" class="dms-input" data-dms-filter="owner" placeholder="Owner name…"></div>
    <div class="dms-vault-filter"><label class="dms-label">Date From</label><input type="date" class="dms-input" data-dms-filter="date_from"></div>
    <div class="dms-vault-filter"><label class="dms-label">Date To</label><input type="date" class="dms-input" data-dms-filter="date_to"></div>
    <button type="button" class="dms-btn dms-btn-primary" data-dms-nav="upload-documents">Upload</button>
    <button type="button" class="dms-btn dms-btn-ghost" data-dms-refresh-vault>Refresh</button>
  </div>

  <div class="dms-table-wrap">
    <table class="dms-table dms-table-stack" data-dms-vault-table>
      <thead><tr><th>Document</th><th>Type</th><th>ERP Link</th><th>Module</th><th>Owner</th><th>Status / Lifecycle</th><th>Actions</th></tr></thead>
      <tbody data-dms-vault-tbody><tr><td colspan="7" class="dms-empty-hint">Loading documents…</td></tr></tbody>
    </table>
  </div>

  <div class="dms-drawer-backdrop" data-dms-vault-drawer-backdrop></div>
  <aside class="dms-drawer" data-dms-vault-drawer aria-label="Document passport">
    <div class="dms-drawer-header"><h3 data-dms-drawer-title>Document Passport</h3><button type="button" class="dms-btn dms-btn-icon dms-btn-ghost" data-dms-drawer-close>&times;</button></div>
    <div class="dms-drawer-body">
      <div class="dms-smart-action" data-dms-smart-action hidden>
        <strong data-dms-smart-label>—</strong>
        <span data-dms-smart-desc>—</span>
        <button type="button" class="dms-btn dms-btn-sm dms-btn-primary dms-mt-sm" data-dms-smart-btn>Take Action</button>
      </div>
      <div class="dms-drawer-tabs">
        <button type="button" class="dms-drawer-tab is-active" data-dms-drawer-tab="document">Document</button>
        <button type="button" class="dms-drawer-tab" data-dms-drawer-tab="passport">Passport</button>
        <button type="button" class="dms-drawer-tab" data-dms-drawer-tab="metadata">AI Metadata</button>
        <button type="button" class="dms-drawer-tab" data-dms-drawer-tab="versions">Versions</button>
        <button type="button" class="dms-drawer-tab" data-dms-drawer-tab="timeline">Timeline</button>
      </div>
      <div class="dms-drawer-panel is-active" data-dms-drawer-panel="document">
        <div class="dms-doc-preview-wrap" data-dms-doc-preview-wrap>
          <div class="dms-doc-preview-toolbar">
            <span class="dms-text-xs dms-text-muted" data-dms-doc-preview-name>—</span>
            <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-doc-expand-preview>Expand</button>
            <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-doc-refresh-preview>Refresh</button>
          </div>
          <div data-dms-doc-preview-body><div class="dms-empty-hint">Select a document to view its contents</div></div>
          <div class="dms-vault-section-title dms-mt-md">Document Data</div>
          <div data-dms-doc-preview-fields><div class="dms-empty-hint">No extracted fields</div></div>
        </div>
      </div>
      <div class="dms-drawer-panel" data-dms-drawer-panel="passport">
        <div class="dms-vault-section-title">Document Passport</div>
        <div data-dms-passport-fields><div class="dms-empty-hint">Select a document</div></div>
        <div data-dms-erp-chain-wrap hidden>
          <div class="dms-vault-section-title">ERP Document Chain</div>
          <div class="dms-erp-chain" data-dms-erp-chain></div>
        </div>
        <div data-dms-completeness-wrap hidden>
          <div class="dms-vault-section-title">Record Completeness</div>
          <div data-dms-completeness-badge></div>
        </div>
        <div class="dms-vault-section-title">Missing Related Documents</div>
        <div data-dms-missing-related></div>
        <div class="dms-vault-section-title">Recent Activity</div>
        <ul class="dms-timeline" data-dms-passport-activity><li class="dms-empty-hint">No activity</li></ul>
      </div>
      <div class="dms-drawer-panel" data-dms-drawer-panel="metadata">
        <div class="dms-vault-section-title">AI Metadata Summary</div>
        <div data-dms-ai-summary><div class="dms-empty-hint">No AI data</div></div>
        <div class="dms-vault-section-title">Extracted Metadata Fields</div>
        <div data-dms-extracted-fields><div class="dms-empty-hint">No extracted fields</div></div>
        <div class="dms-vault-section-title">Metadata Review Status</div>
        <div data-dms-review-status></div>
        <button type="button" class="dms-btn dms-btn-sm dms-mt-sm" data-dms-save-metadata hidden>Save Metadata Changes</button>
      </div>
      <div class="dms-drawer-panel" data-dms-drawer-panel="versions">
        <div data-dms-version-list><div class="dms-empty-hint">No versions</div></div>
      </div>
      <div class="dms-drawer-panel" data-dms-drawer-panel="timeline">
        <ul class="dms-timeline" data-dms-doc-timeline><li class="dms-empty-hint">No activity</li></ul>
      </div>
    </div>
    <div class="dms-drawer-footer dms-vault-actions">
      <button type="button" class="dms-btn dms-btn-sm" data-dms-vault-action="download">Download</button>
      <button type="button" class="dms-btn dms-btn-sm" data-dms-vault-action="share">Share</button>
      <button type="button" class="dms-btn dms-btn-sm" data-dms-vault-action="approval">Send for Approval</button>
      <button type="button" class="dms-btn dms-btn-sm" data-dms-vault-action="esign">Send for E-Sign</button>
      <button type="button" class="dms-btn dms-btn-sm" data-dms-vault-action="archive">Archive</button>
      <button type="button" class="dms-btn dms-btn-sm" data-dms-vault-upload-version>Upload Version</button>
      <input type="file" class="dms-file-input-hidden" data-dms-version-file accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg">
    </div>
  </aside>

  <div class="dms-modal-backdrop" data-dms-vault-share-modal>
    <div class="dms-modal" role="dialog" aria-label="Share document">
      <div class="dms-modal-header"><h3>Share Document</h3><button type="button" class="dms-btn dms-btn-icon dms-btn-ghost" data-dms-modal-close>&times;</button></div>
      <div class="dms-modal-body">
        <div class="dms-form-grid">
          <div class="dms-form-full"><label class="dms-label">Share With</label><input type="text" class="dms-input" data-dms-share-name placeholder="Name or email"></div>
          <div><label class="dms-label">Type</label><select class="dms-select" data-dms-share-type><option value="User">Employee</option><option value="Role">Role</option><option value="Vendor">Vendor</option><option value="Customer">Customer</option><option value="External">External</option></select></div>
          <div><label class="dms-label">Permission</label><select class="dms-select" data-dms-share-permission><option value="Viewer">Viewer (view only — no download/edit)</option><option value="Commenter">Commenter</option><option value="Editor">Editor</option><option value="Manager">Manager</option></select></div>
          <div class="dms-form-full"><label class="dms-label">Expiry Date</label><input type="date" class="dms-input" data-dms-share-expiry></div>
          <div class="dms-form-full"><label class="dms-toggle"><input type="checkbox" data-dms-share-external><span class="dms-toggle-slider"></span></label><span class="dms-text-sm dms-ml-sm">Enable external share link</span></div>
        </div>
      </div>
      <div class="dms-modal-footer">
        <button type="button" class="dms-btn" data-dms-modal-close>Cancel</button>
        <button type="button" class="dms-btn dms-btn-primary" data-dms-share-submit>Save Share</button>
      </div>
    </div>
  </div>

  <div class="dms-modal-backdrop" data-dms-doc-expand-modal>
    <div class="dms-modal" role="dialog" aria-label="Document preview" style="max-width:96vw;width:960px;">
      <div class="dms-modal-header">
        <h3 data-dms-expand-title>Document Preview</h3>
        <button type="button" class="dms-btn dms-btn-icon dms-btn-ghost" data-dms-expand-close>&times;</button>
      </div>
      <div class="dms-modal-body" style="padding:0;">
        <iframe class="dms-doc-preview-frame" style="min-height:72vh;border:0;border-radius:0 0 8px 8px;" data-dms-expand-iframe title="Expanded document preview"></iframe>
      </div>
    </div>
  </div>
</section>

<script>
(function () {
  'use strict';
  var page = document.querySelector('.dms-vault-page');
  if (!page) return;

  var state = { documents: [], selectedId: null, passport: null, lastDocPayload: null, lastPreview: null };

  function esc(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function badgeClass(status) {
    var s = String(status || '').toLowerCase();
    if (s.indexOf('approv') !== -1 || s.indexOf('sign') !== -1) return 'dms-badge-success';
    if (s.indexOf('pending') !== -1 || s.indexOf('review') !== -1) return 'dms-badge-warning';
    if (s.indexOf('reject') !== -1 || s.indexOf('expir') !== -1) return 'dms-badge-danger';
    if (s.indexOf('draft') !== -1) return 'dms-badge-muted';
    return 'dms-badge-info';
  }

  function getFilters() {
    return {
      search: (page.querySelector('[data-dms-filter="search"]') || {}).value || '',
      type: (page.querySelector('[data-dms-filter="type"]') || {}).value || '',
      module: (page.querySelector('[data-dms-filter="module"]') || {}).value || '',
      status: (page.querySelector('[data-dms-filter="status"]') || {}).value || '',
      document_scope: (page.querySelector('[data-dms-filter="document_scope"]') || {}).value || '',
      lifecycle_status: (page.querySelector('[data-dms-filter="lifecycle_status"]') || {}).value || '',
      security_level: (page.querySelector('[data-dms-filter="security_level"]') || {}).value || '',
      retention_status: (page.querySelector('[data-dms-filter="retention_status"]') || {}).value || '',
      owner: (page.querySelector('[data-dms-filter="owner"]') || {}).value || '',
      date_from: (page.querySelector('[data-dms-filter="date_from"]') || {}).value || '',
      date_to: (page.querySelector('[data-dms-filter="date_to"]') || {}).value || ''
    };
  }

  function buildQuery(f) {
    var parts = [];
    Object.keys(f).forEach(function (k) { if (f[k]) parts.push(encodeURIComponent(k) + '=' + encodeURIComponent(f[k])); });
    return parts.length ? '?' + parts.join('&') : '';
  }

  function renderTable(docs) {
    var tbody = page.querySelector('[data-dms-vault-tbody]');
    if (!tbody) return;
    state.documents = docs || [];
    if (!docs.length) { tbody.innerHTML = '<tr><td colspan="7" class="dms-empty-hint">No documents found</td></tr>'; return; }
    tbody.innerHTML = docs.map(function (d) {
      var erpLink = esc(d.erp_record_no || (d.erp_context && d.erp_context.related_record_no) || d.linked_record_id || '—');
      var lifecycle = d.lifecycle_status_label || String(d.lifecycle_status || '').replace(/_/g, ' ') || 'Uploaded';
      var scope = d.document_scope_label || String(d.document_scope || 'erp_record').replace(/_/g, ' ');
      var security = d.security_level_label || String(d.security_level || 'internal').replace(/_/g, ' ');
      var retention = d.retention_status_label || String(d.retention_status || 'active').replace(/_/g, ' ');
      var secBadge = String(d.security_level || '').toLowerCase() === 'restricted' ? ' 🔒' : (String(d.security_level || '').toLowerCase() === 'confidential' ? ' ◈' : '');
      return '<tr data-doc-id="' + esc(d.id) + '"><td data-label="Document">' + esc(d.title || d.file_name) + '<br><span class="dms-badge dms-badge-muted">' + esc(scope) + '</span></td><td data-label="Type">' + esc(d.document_type || d.type) + '</td><td data-label="ERP Link">' + erpLink + '</td><td data-label="Module">' + esc(d.module) + '</td><td data-label="Owner">' + esc(d.owner || '—') + '</td><td data-label="Status / Lifecycle"><span class="dms-badge ' + badgeClass(d.status) + '">' + esc(d.status) + '</span> <span class="dms-badge ' + badgeClass(lifecycle) + '">' + esc(lifecycle) + '</span><br><span class="dms-badge dms-badge-info">' + esc(security) + esc(secBadge) + '</span> <span class="dms-badge dms-badge-muted">' + esc(retention) + '</span></td><td data-label="Actions"><button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-view-doc>View</button></td></tr>';
    }).join('');
  }

  function populateFilterOptions(docs) {
    var types = {}, modules = {}, statuses = {}, scopes = {}, lifecycles = {}, securities = {}, retentions = {};
    (docs || []).forEach(function (d) {
      if (d.document_type || d.type) types[d.document_type || d.type] = 1;
      if (d.module) modules[d.module] = 1;
      if (d.status) statuses[d.status] = 1;
      if (d.document_scope) scopes[d.document_scope] = d.document_scope_label || String(d.document_scope).replace(/_/g, ' ');
      if (d.lifecycle_status) lifecycles[d.lifecycle_status] = d.lifecycle_status_label || String(d.lifecycle_status).replace(/_/g, ' ');
      if (d.security_level) securities[d.security_level] = d.security_level_label || String(d.security_level).replace(/_/g, ' ');
      if (d.retention_status) retentions[d.retention_status] = d.retention_status_label || String(d.retention_status).replace(/_/g, ' ');
    });
    function fill(sel, map, label) {
      var el = page.querySelector('[data-dms-filter="' + sel + '"]');
      if (!el) return;
      var cur = el.value;
      el.innerHTML = '<option value="">' + label + '</option>' + Object.keys(map).sort().map(function (k) {
        var text = map[k] === 1 ? k : map[k];
        return '<option value="' + esc(k) + '">' + esc(text) + '</option>';
      }).join('');
      if (cur) el.value = cur;
    }
    fill('type', types, 'All Types');
    fill('module', modules, 'All Modules');
    fill('status', statuses, 'All Statuses');
    fill('document_scope', scopes, 'All Scopes');
    fill('lifecycle_status', lifecycles, 'All Lifecycle');
    fill('security_level', securities, 'All Security');
    fill('retention_status', retentions, 'All Retention');
  }

  function openDrawer() {
    var drawer = page.querySelector('[data-dms-vault-drawer]');
    var backdrop = page.querySelector('[data-dms-vault-drawer-backdrop]');
    if (backdrop) backdrop.classList.add('is-open');
    if (drawer) drawer.classList.add('is-open');
    document.body.style.overflow = 'hidden';
  }

  function renderDocumentPreview(preview) {
    var body = page.querySelector('[data-dms-doc-preview-body]');
    var nameEl = page.querySelector('[data-dms-doc-preview-name]');
    var fieldsEl = page.querySelector('[data-dms-doc-preview-fields]');
    if (!body) return;

    preview = preview || {};
    state.lastPreview = preview;
    if (nameEl) {
      var label = preview.file_name || preview.title || 'Document';
      if (preview.office_preview_placeholder) {
        label += ' · Preview';
      } else if (preview.mime_type) {
        label += ' · ' + preview.mime_type;
      }
      nameEl.textContent = label;
    }

    var mode = String(preview.preview_mode || 'missing');
    if (!preview.has_file || mode === 'missing') {
      body.innerHTML = '<div class="dms-empty-hint">No file uploaded yet. Upload a document or generate from template to preview contents here before sending for approval.</div>';
    } else if (mode === 'pdf' && window.DMSSecurePdf) {
      var canDownload = preview.can_download === undefined ? false : !!Number(preview.can_download);
      body.innerHTML = '<div class="dms-doc-preview-secure" style="height:520px;" data-dms-secure-pdf'
        + ' data-src="' + esc((preview.view_url || '') + ((preview.view_url || '').indexOf('?') === -1 ? '?' : '&') + 'embed=1') + '"'
        + ' data-download-url="' + esc(canDownload ? (preview.download_url || '') : '') + '"'
        + ' data-file-name="' + esc(preview.file_name || 'document.pdf') + '"'
        + ' data-can-download="' + (canDownload ? '1' : '0') + '"'
        + ' data-watermark="' + esc(canDownload ? '' : 'VIEW ONLY') + '"></div>';
      window.DMSSecurePdf.hydrate(body);
    } else if (mode === 'iframe') {
      var note = preview.office_preview_placeholder
        ? '<p class="dms-text-xs dms-text-muted dms-mb-xs">' + esc(preview.office_preview_placeholder) + '</p>'
        : '';
      body.innerHTML = note + '<iframe class="dms-doc-preview-frame" title="Document preview" sandbox="allow-same-origin allow-scripts" src="' + esc(preview.view_url || '') + '"></iframe>';
    } else if (mode === 'image') {
      body.innerHTML = '<img class="dms-doc-preview-image" alt="Document preview" src="' + esc(preview.view_url || '') + '">';
    } else if (mode === 'text') {
      body.innerHTML = '<pre class="dms-doc-preview-text">' + esc(preview.content_text || '') + '</pre>';
    } else {
      body.innerHTML = '<div class="dms-empty-hint">' + esc(preview.office_preview_placeholder || 'This file type cannot be previewed inline. Use Download, or upload a PDF/HTML version.') + '</div>';
    }

    if (fieldsEl) {
      var fields = preview.content_fields || [];
      if (!fields.length) {
        fieldsEl.innerHTML = '<div class="dms-empty-hint">No extracted document data</div>';
      } else {
        fieldsEl.innerHTML = '<table class="dms-doc-field-table"><thead><tr><th>Field</th><th>Value</th></tr></thead><tbody>' +
          fields.map(function (f) {
            return '<tr><td>' + esc(f.label) + '</td><td>' + esc(f.value) + '</td></tr>';
          }).join('') + '</tbody></table>';
      }
    }
  }

  function openExpandPreview() {
    var preview = state.lastPreview || {};
    var modal = page.querySelector('[data-dms-doc-expand-modal]');
    var iframe = page.querySelector('[data-dms-expand-iframe]');
    var title = page.querySelector('[data-dms-expand-title]');
    if (!modal || !iframe) return;
    if (!preview.view_url) {
      if (window.DMS) window.DMS.showToast('No preview available for this document', 'warning');
      return;
    }
    if (title) title.textContent = preview.title || preview.file_name || 'Document Preview';
    iframe.src = preview.view_url;
    modal.classList.add('is-open');
  }

  function closeExpandPreview() {
    var modal = page.querySelector('[data-dms-doc-expand-modal]');
    var iframe = page.querySelector('[data-dms-expand-iframe]');
    if (modal) modal.classList.remove('is-open');
    if (iframe) iframe.src = 'about:blank';
  }

  function renderPassport(p, missing) {
    var fields = page.querySelector('[data-dms-passport-fields]');
    var title = page.querySelector('[data-dms-drawer-title]');
    if (title) title.textContent = p.title || p.file_name || 'Document Passport';
    if (!fields) return;

    var lr = p.linked_record || {};
    var erp = p.erp_context || {};
    var rows = [
      ['Document No', p.document_no || '—'],
      ['File Name', p.file_name || '—'],
      ['File Type', p.mime_type || p.file_type || '—'],
      ['File Size', p.file_size || '—'],
      ['Created', p.created_at || '—'],
      ['Updated', p.updated_at || '—'],
      ['Created By', p.created_by || p.owner || '—'],
      ['Tags', (p.tags && p.tags.length) ? p.tags.join(', ') : '—'],
      ['Document Type', p.document_type || p.type],
      ['Linked ERP Module', lr.module || erp.module_name || p.module],
      ['Linked ERP Record', lr.record_no || lr.record_label || erp.related_record_no || '—'],
      ['Record Type', lr.record_type || erp.related_record_type || '—'],
      ['Owner', p.owner || erp.owner_name || '—'],
      ['Department', p.department || erp.department || '—'],
      ['Branch', p.branch || erp.branch || '—'],
      ['Current Version', p.version || p.current_version || '1.0'],
      ['Approval Status', p.approval_status || '—'],
      ['E-Sign Status', p.esign_status || '—'],
      ['Confidentiality', p.classification || 'Internal'],
      ['AI Confidence', p.ai_confidence_score ? (Math.round(p.ai_confidence_score) + '%') : (p.ai_summary && p.ai_summary.summary ? Math.round(p.ai_summary.summary.confidence_score) + '%' : '—')],
      ['Metadata Review', p.metadata_review_status || (p.ai_summary && p.ai_summary.summary ? p.ai_summary.summary.review_status : '—')],
      ['Document Scope', p.document_scope_label || (p.lifecycle && p.lifecycle.document_scope_label) || 'ERP Record Document'],
      ['Source Type', p.source_type_label || (p.lifecycle && p.lifecycle.source_type_label) || 'Manual Upload'],
      ['Lifecycle Status', p.lifecycle_status_label || (p.lifecycle && p.lifecycle.lifecycle_status_label) || 'Uploaded'],
      ['Workflow Status', p.workflow_status_label || (p.lifecycle && p.lifecycle.workflow_status_label) || 'Not Started'],
      ['Version Status', p.version_status_label || (p.lifecycle && p.lifecycle.version_status_label) || 'Current'],
      ['Retention Status', p.retention_status_label || (p.lifecycle && p.lifecycle.retention_status_label) || 'Active'],
      ['Security Level', p.security_level_label || (p.lifecycle && p.lifecycle.security_level_label) || 'Internal'],
      ['Document Status', p.status]
    ];
    var company = p.company_document || {};
    if ((p.document_scope || (p.lifecycle && p.lifecycle.document_scope)) === 'company_general') {
      rows = rows.concat([
        ['Company Document Type', company.type_label || p.company_document_type_label || p.document_type || 'Company Document'],
        ['Company Category', company.category || p.company_document_category || 'Company Document'],
        ['Compliance Area', company.compliance_area || p.compliance_area || 'General Compliance'],
        ['Issuing Authority', company.issuing_authority || p.issuing_authority || '—'],
        ['Document / License No', company.document_no || p.external_document_no || p.registration_no || p.license_no || p.policy_no || '—'],
        ['Valid From', company.valid_from || p.valid_from || '—'],
        ['Valid To', company.valid_to || p.valid_to || p.expiry_date || '—'],
        ['Renewal Owner', company.renewal_owner || p.renewal_owner_name || '—'],
        ['Renewal Status', company.renewal_status_label || p.renewal_status_label || p.renewal_status || '—'],
        ['Criticality', company.criticality_label || p.criticality_label || p.criticality || '—']
      ]);
    }
    var sec = p.security_policy || {};
    var restricted = p.restricted_access || {};
    if (sec.is_confidential || (p.document_scope || '') === 'confidential' || ['confidential','restricted'].indexOf(String(p.security_level || '').toLowerCase()) !== -1) {
      rows = rows.concat([
        ['Access Policy', restricted.policy || sec.policy_key || p.restricted_access_policy || 'Confidential Standard'],
        ['Restriction Reason', restricted.reason || p.restricted_reason || '—'],
        ['Restricted Owner', restricted.owner || p.restricted_owner_name || p.owner || '—'],
        ['Download Allowed', (restricted.download_allowed || p.is_download_allowed) ? 'Yes' : 'No'],
        ['External Share Allowed', (restricted.external_share_allowed || p.is_external_share_allowed) ? 'Yes' : 'No'],
        ['Access Reason Required', (restricted.requires_reason || p.require_access_reason) ? 'Yes' : 'No'],
        ['Watermark Required', (restricted.watermark_required || p.watermark_required) ? 'Yes' : 'No']
      ]);
    }
    fields.innerHTML = rows.map(function (r) {
      return '<div class="dms-vault-detail-row"><span>' + esc(r[0]) + '</span><strong>' + esc(r[1]) + '</strong></div>';
    }).join('');

    var chainWrap = page.querySelector('[data-dms-erp-chain-wrap]');
    var chainEl = page.querySelector('[data-dms-erp-chain]');
    var chain = p.erp_chain || [];
    if (chainWrap && chainEl && chain.length) {
      chainWrap.hidden = false;
      chainEl.innerHTML = chain.map(function (node, i) {
        var arrow = i < chain.length - 1 ? '<span class="dms-erp-chain-arrow">→</span>' : '';
        return '<span class="dms-erp-chain-node' + (node.is_current ? ' is-current' : '') + '">' + esc(node.label) + (node.record_no ? ' · ' + esc(node.record_no) : '') + '</span>' + arrow;
      }).join('');
    } else if (chainWrap) chainWrap.hidden = true;

    var compWrap = page.querySelector('[data-dms-completeness-wrap]');
    var compBadge = page.querySelector('[data-dms-completeness-badge]');
    var comp = p.completeness || {};
    if (compWrap && compBadge && comp.score !== undefined) {
      compWrap.hidden = false;
      compBadge.innerHTML = '<span class="dms-completeness-badge">' + esc(comp.record_label || 'ERP File') + ': ' + esc(String(comp.score)) + '% complete</span>';
    } else if (compWrap) compWrap.hidden = true;

    var smart = page.querySelector('[data-dms-smart-action]');
    var action = (p.smart_next_action && p.smart_next_action.label) ? p.smart_next_action : deriveSmartAction(p, missing);
    if (smart && action) {
      smart.hidden = false;
      page.querySelector('[data-dms-smart-label]').textContent = action.label || action.description || 'Smart Next Action';
      page.querySelector('[data-dms-smart-desc]').textContent = action.description || '';
      page.querySelector('[data-dms-smart-btn]').textContent = action.button || 'Take Action';
      smart.setAttribute('data-dms-smart-action-type', action.action || 'review');
    } else if (smart) smart.hidden = true;

    var missEl = page.querySelector('[data-dms-missing-related]');
    if (missEl) {
      var checklist = p.required_checklist || {};
      var checklistItems = checklist.items || [];
      if (checklistItems.length) {
        missEl.innerHTML = checklistItems.map(function (it) {
          var st = String(it.status || 'missing');
          return '<div class="dms-missing-item"><span class="dms-checklist-status dms-checklist-status--' + esc(st) + '">' + esc(st.replace(/_/g, ' ')) + '</span> ' + esc(it.document_label || it.document_type) + '</div>';
        }).join('');
      } else {
        var miss = (missing && missing.missing) ? missing.missing : (p.completeness && p.completeness.missing) ? p.completeness.missing : [];
        if (typeof miss[0] === 'string') {
          missEl.innerHTML = miss.length ? miss.map(function (m) {
            return '<div class="dms-missing-item">' + esc(m) + '</div>';
          }).join('') : '<div class="dms-empty-hint">All related documents present</div>';
        } else {
          missEl.innerHTML = miss.length ? miss.map(function (m) {
            var label = typeof m === 'string' ? m : (m.document_type || m.label || m.type || m.reason || 'Missing');
            return '<div class="dms-missing-item">' + esc(label) + '</div>';
          }).join('') : '<div class="dms-empty-hint">All related documents present</div>';
        }
      }
    }

    var actEl = page.querySelector('[data-dms-passport-activity]');
    var activity = (p.recent_activity && p.recent_activity.timeline) ? p.recent_activity.timeline : [];
    if (actEl) {
      if (!activity.length) actEl.innerHTML = '<li class="dms-empty-hint">No recent activity</li>';
      else actEl.innerHTML = activity.slice(0, 6).map(function (t) {
        return '<li class="dms-timeline-item"><span class="dms-timeline-dot"></span><div class="dms-timeline-content"><strong>' + esc(t.action) + '</strong><span>' + esc(t.actor) + ' · ' + esc(t.created_at) + '</span></div></li>';
      }).join('');
    }
  }

  function renderAiMetadata(p, payload) {
    var summaryEl = page.querySelector('[data-dms-ai-summary]');
    var fieldsEl = page.querySelector('[data-dms-extracted-fields]');
    var reviewEl = page.querySelector('[data-dms-review-status]');
    var ai = (payload && payload.ai_summary) ? payload.ai_summary : (p.ai_summary || {});
    var meta = (payload && payload.metadata) ? payload.metadata : (p.metadata || {});
    var sum = ai.summary || ai;

    if (summaryEl && (sum.detected_document_type || p.ai_detected_type)) {
      var reviewBadge = (sum.review_status || p.metadata_review_status) === 'pending_review' ? '<span class="dms-ai-badge dms-ai-badge--review">Needs Review</span>' : '<span class="dms-ai-badge dms-ai-badge--confirmed">Reviewed</span>';
      summaryEl.innerHTML =
        '<div class="dms-ai-meta-row"><span>Detected Type</span><strong>' + esc(sum.detected_document_type || p.ai_detected_type || '—') + '</strong></div>' +
        '<div class="dms-ai-meta-row"><span>Module</span><strong>' + esc(sum.detected_module || p.module || '—') + '</strong></div>' +
        '<div class="dms-ai-meta-row"><span>Confidence</span><strong>' + esc(String(Math.round(sum.confidence_score || p.ai_confidence_score || 0))) + '%</strong></div>' +
        '<div class="dms-ai-meta-row"><span>Review</span><strong>' + reviewBadge + '</strong></div>';
    } else if (summaryEl) summaryEl.innerHTML = '<div class="dms-empty-hint">No AI extraction data</div>';

    var fields = meta.fields || [];
    if (fieldsEl) {
      if (!fields.length) fieldsEl.innerHTML = '<div class="dms-empty-hint">No extracted fields</div>';
      else fieldsEl.innerHTML = fields.map(function (f) {
        var badges = '';
        if (f.is_ai_suggested) badges += '<span class="dms-ai-badge dms-ai-badge--suggested">AI Suggested</span>';
        if (f.is_user_confirmed) badges += '<span class="dms-ai-badge dms-ai-badge--confirmed">User Confirmed</span>';
        if ((f.confidence_score || 0) < 75) badges += '<span class="dms-ai-badge dms-ai-badge--low">Low Confidence</span>';
        return '<div class="dms-ai-meta-row"><span>' + esc(f.field_label) + badges + '</span><input type="text" class="dms-input dms-mt-xs" data-dms-meta-field="' + esc(f.field_key) + '" data-dms-meta-label="' + esc(f.field_label) + '" value="' + esc(f.field_value || '') + '"></div>';
      }).join('');
      var saveBtn = page.querySelector('[data-dms-save-metadata]');
      if (saveBtn) saveBtn.hidden = !fields.length;
    }

    if (reviewEl) {
      var status = p.metadata_review_status || sum.review_status || 'not_required';
      reviewEl.innerHTML = '<span class="dms-badge ' + (status === 'pending_review' ? 'dms-badge-warning' : 'dms-badge-success') + '">' + esc(String(status).replace(/_/g, ' ')) + '</span>';
    }
  }

  function updateVaultActionButtons(passport, capabilities) {
    capabilities = capabilities || {};
    var canDownload = !!Number(capabilities.can_download);
    var canEdit = !!Number(capabilities.can_edit);
    var canShare = !!Number(capabilities.can_share);
    var canArchive = capabilities.can_archive === undefined ? canEdit : !!Number(capabilities.can_archive);
    var canApprove = capabilities.can_approve === undefined ? canEdit : !!Number(capabilities.can_approve);
    var canSign = capabilities.can_sign === undefined ? canEdit : !!Number(capabilities.can_sign);
    var isLocked = String((passport && passport.status) || '').toLowerCase() === 'locked' || String((passport && passport.lifecycle_status) || '').toLowerCase() === 'locked' || String((passport && passport.version_status) || '').toLowerCase() === 'locked';
    var allowedByRole = { download: canDownload, share: canShare, approval: canApprove, esign: canSign, archive: canArchive };
    page.querySelectorAll('[data-dms-vault-action]').forEach(function (btn) {
      var act = btn.getAttribute('data-dms-vault-action');
      var permitted = allowedByRole[act] === undefined ? false : allowedByRole[act];
      btn.hidden = !permitted;
      var restrict = isLocked && act !== 'download';
      btn.disabled = restrict;
      btn.title = restrict ? 'Document is locked' : '';
    });
    var uploadVersionBtn = page.querySelector('[data-dms-vault-upload-version]');
    if (uploadVersionBtn) {
      var canUpload = capabilities.can_upload_version === undefined ? canEdit : !!Number(capabilities.can_upload_version);
      uploadVersionBtn.hidden = !canUpload;
    }
    var saveMetadataBtn = page.querySelector('[data-dms-save-metadata]');
    if (saveMetadataBtn) saveMetadataBtn.hidden = !canEdit;
  }

  function deriveSmartAction(p, missing) {
    var status = String(p.status || '').toLowerCase();
    var miss = (missing && missing.missing) ? missing.missing : (p.completeness && p.completeness.missing) ? p.completeness.missing : [];
    if (miss.length) return { label: 'Request Missing Document', desc: miss.length + ' related document(s) missing for this ERP record', action: 'link_related', button: 'View Missing' };
    if (status.indexOf('pending') !== -1 || status.indexOf('review') !== -1) return { label: 'Review Approval', desc: 'Document awaiting approval in combined flow', action: 'review_approval', button: 'Open Approvals' };
    if (status === 'draft') return { label: 'Submit for Approval', desc: 'Document is in draft status', action: 'send_approval', button: 'Submit' };
    if (status.indexOf('sign') !== -1) return { label: 'Lock Final Version', desc: 'Approved and signed — lock the final copy', action: 'lock_version', button: 'Lock' };
    return null;
  }

  function renderVersions(versions) {
    var el = page.querySelector('[data-dms-version-list]');
    if (!el) return;
    var list = (versions && versions.versions) ? versions.versions : (Array.isArray(versions) ? versions : []);
    if (!list.length) { el.innerHTML = '<div class="dms-empty-hint">No version history</div>'; return; }
    el.innerHTML = list.map(function (v) {
      return '<div class="dms-version-item' + (v.is_current ? ' is-current' : '') + '"><strong>v' + esc(v.version) + '</strong> ' + esc(v.file_name) + '<br><span class="dms-text-xs dms-text-muted">' + esc(v.uploaded_by) + ' · ' + esc(v.created_at) + (v.change_notes ? ' · ' + esc(v.change_notes) : '') + '</span></div>';
    }).join('');
  }

  function renderTimeline(timeline) {
    var el = page.querySelector('[data-dms-doc-timeline]');
    if (!el) return;
    var list = (timeline && timeline.timeline) ? timeline.timeline : (Array.isArray(timeline) ? timeline : []);
    if (!list.length) { el.innerHTML = '<li class="dms-empty-hint">No activity</li>'; return; }
    el.innerHTML = list.map(function (t) {
      return '<li class="dms-timeline-item"><span class="dms-timeline-dot"></span><div class="dms-timeline-content"><strong>' + esc(t.action) + '</strong><span>' + esc(t.actor) + ' · ' + esc(t.created_at) + (t.details ? ' — ' + esc(t.details) : '') + '</span></div></li>';
    }).join('');
  }

  function loadDocument(id) {
    if (!window.DMS || !window.DMS.apiFetch) return;
    state.selectedId = id;
    window.DMS.apiFetch('document-vault/document/' + id)
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Document not found');
        var d = res.data || {};
        state.lastDocPayload = d;
        var passportWrap = d.passport || {};
        var passport = passportWrap.passport || passportWrap;
        state.passport = passport;
        renderDocumentPreview(d.preview || {});
        renderPassport(passport, d.missing_related);
        renderAiMetadata(passport, d);
        renderVersions(d.versions);
        renderTimeline(d.timeline);
        updateVaultActionButtons(passport, d.capabilities);
        openDrawer();
        switchTab('document');
        page.querySelectorAll('[data-dms-vault-table] tbody tr').forEach(function (r) {
          r.classList.toggle('is-selected', r.getAttribute('data-doc-id') === String(id));
        });
      })
      .catch(function (err) {
        if (window.DMS) window.DMS.showToast(err.message || 'Failed to load document', 'danger');
      });
  }

  function loadData() {
    if (!window.DMS || !window.DMS.apiFetch) return;
    var q = buildQuery(getFilters());
    window.DMS.apiFetch('document-vault/data' + q)
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Failed to load vault');
        var wrap = res.data && res.data.documents;
        var docs = (wrap && wrap.documents) ? wrap.documents : (Array.isArray(wrap) ? wrap : []);
        renderTable(docs);
        populateFilterOptions(docs);
      })
      .catch(function (err) {
        if (window.DMS) window.DMS.showToast(err.message || 'Vault data unavailable', 'warning');
        renderTable([]);
      });
  }

  function postAction(action, extra) {
    if (!window.DMS || !window.DMS.apiFetch || !state.selectedId) return;
    if (action === 'download') {
      window.DMS.apiFetch('document-vault/download/' + state.selectedId)
        .then(function (res) {
          if (!res || !res.success) throw new Error((res && res.message) || 'Download failed');
          var url = (res.data && res.data.download_url) ? res.data.download_url : '';
          if (url) window.open(url, '_blank');
          if (window.DMS) window.DMS.showToast((res.data && res.data.message) || 'Download started', 'success');
        })
        .catch(function (err) {
          if (window.DMS) window.DMS.showToast(err.message || 'Download failed', 'danger');
        });
      return;
    }
    if (action === 'share') {
      var modal = page.querySelector('[data-dms-vault-share-modal]');
      if (modal && window.DMS) { window.DMS.openModal(modal); }
      return;
    }
    var routeMap = {
      archive: 'document-vault/archive',
      share: 'document-vault/share',
      approval: 'document-vault/send-for-approval',
      esign: 'document-vault/send-for-esign',
      download: 'document-vault/download'
    };
    var actionMap = {
      archive: 'archive',
      share: 'share',
      approval: 'send_approval',
      esign: 'send_esign'
    };
    var path = routeMap[action] || 'document-vault/action';
    var body = Object.assign({ document_id: state.selectedId, action: actionMap[action] || action }, extra || {});
    window.DMS.apiFetch(path, { method: 'POST', body: body })
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Action failed');
        if (window.DMS) window.DMS.showToast((res.data && res.data.message) || 'Action completed', 'success');
        loadData();
        if (state.selectedId) loadDocument(state.selectedId);
      })
      .catch(function (err) {
        if (window.DMS) window.DMS.showToast(err.message || 'Action failed', 'danger');
      });
  }

  function switchTab(tab) {
    page.querySelectorAll('[data-dms-drawer-tab]').forEach(function (btn) {
      btn.classList.toggle('is-active', btn.getAttribute('data-dms-drawer-tab') === tab);
    });
    page.querySelectorAll('[data-dms-drawer-panel]').forEach(function (panel) {
      panel.classList.toggle('is-active', panel.getAttribute('data-dms-drawer-panel') === tab);
    });
  }

  page.addEventListener('click', function (e) {
    var viewBtn = e.target.closest('[data-dms-view-doc]');
    if (viewBtn) {
      var row = viewBtn.closest('tr');
      if (row) loadDocument(row.getAttribute('data-doc-id'));
      return;
    }
    var docRow = e.target.closest('tr[data-doc-id]');
    if (docRow && !e.target.closest('button')) {
      loadDocument(docRow.getAttribute('data-doc-id'));
      return;
    }
    if (e.target.closest('[data-dms-doc-expand-preview]')) { openExpandPreview(); return; }
    if (e.target.closest('[data-dms-expand-close]') || e.target.matches('[data-dms-doc-expand-modal]')) { closeExpandPreview(); return; }
    if (e.target.closest('[data-dms-doc-refresh-preview]') && state.selectedId) {
      window.DMS.apiFetch('document-vault/preview/' + state.selectedId)
        .then(function (res) {
          if (!res || !res.success) throw new Error((res && res.message) || 'Preview failed');
          renderDocumentPreview(res.data || {});
        })
        .catch(function (err) {
          if (window.DMS) window.DMS.showToast(err.message || 'Preview failed', 'warning');
        });
      return;
    }
    var tab = e.target.closest('[data-dms-drawer-tab]');
    if (tab) { switchTab(tab.getAttribute('data-dms-drawer-tab')); return; }
    var nav = e.target.closest('[data-dms-nav]');
    if (nav && window.DMS) { window.DMS.loadPage(nav.getAttribute('data-dms-nav')); return; }
    if (e.target.closest('[data-dms-refresh-vault]')) { loadData(); return; }
    if (e.target.closest('[data-dms-vault-upload-version]')) {
      var vf = page.querySelector('[data-dms-version-file]');
      if (vf) vf.click();
      return;
    }
    var vaultAction = e.target.closest('[data-dms-vault-action]');
    if (vaultAction) { postAction(vaultAction.getAttribute('data-dms-vault-action')); return; }
    if (e.target.closest('[data-dms-share-submit]')) {
      if (!window.DMS || !state.selectedId) return;
      var shareType = (page.querySelector('[data-dms-share-type]') || {}).value || 'User';
      var isExternal = shareType === 'External' || (page.querySelector('[data-dms-share-external]') || {}).checked;
      var body = {
        document_id: state.selectedId,
        shared_with_name: (page.querySelector('[data-dms-share-name]') || {}).value || '',
        shared_with_type: shareType,
        permission: (page.querySelector('[data-dms-share-permission]') || {}).value || 'View',
        expires_at: (page.querySelector('[data-dms-share-expiry]') || {}).value || '',
        share_type: isExternal ? 'external' : 'internal'
      };
      if (!body.shared_with_name) { window.DMS.showToast('Share target is required', 'warning'); return; }
      var path = isExternal ? 'sharing-access/create-share-link' : 'document-vault/share';
      window.DMS.apiFetch(path, { method: 'POST', body: body })
        .then(function (res) {
          if (!res || !res.success) throw new Error((res && res.message) || 'Share failed');
          var modal = page.querySelector('[data-dms-vault-share-modal]');
          if (modal && window.DMS) window.DMS.closeModal(modal);
          window.DMS.showToast((res.data && res.data.message) || 'Share saved', 'success');
        })
        .catch(function (err) { window.DMS.showToast(err.message || 'Share failed', 'danger'); });
      return;
    }
    if (e.target.closest('[data-dms-save-metadata]')) {
      if (!window.DMS || !state.selectedId) return;
      var fields = [];
      page.querySelectorAll('[data-dms-meta-field]').forEach(function (inp) {
        fields.push({
          field_key: inp.getAttribute('data-dms-meta-field'),
          field_label: inp.getAttribute('data-dms-meta-label'),
          field_value: inp.value,
          is_user_confirmed: 1,
          source: 'manual'
        });
      });
      window.DMS.apiFetch('document-vault/update-metadata', { method: 'POST', body: { document_id: state.selectedId, fields: fields } })
        .then(function (res) {
          if (!res || !res.success) throw new Error((res && res.message) || 'Metadata update failed');
          window.DMS.showToast('Metadata updated', 'success');
          loadDocument(state.selectedId);
        })
        .catch(function (err) { window.DMS.showToast(err.message || 'Metadata update failed', 'danger'); });
      return;
    }
    var smartBtn = e.target.closest('[data-dms-smart-btn]');
    if (smartBtn) {
      var wrap = page.querySelector('[data-dms-smart-action]');
      var act = wrap ? wrap.getAttribute('data-dms-smart-action-type') : 'review';
      if ((act === 'review_approval' || act === 'send_esign') && window.DMS) {
        sessionStorage.setItem('dms_open_approvals_doc', String(state.selectedId));
        window.DMS.loadPage('approvals-esign');
        return;
      }
      if (act === 'link_related') {
        switchTab('passport');
        var missEl = page.querySelector('[data-dms-missing-related]');
        if (missEl) missEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        return;
      }
      if (act === 'send_finance' || act === 'share_vendor' || act === 'notify_assets' || act === 'lock_version' || act === 'send_approval' || act === 'custom' || act === 'link_related') {
        var smartText = (state.passport && state.passport.smart_next_action && state.passport.smart_next_action.description) ? state.passport.smart_next_action.description : '';
        if (act === 'link_related' && window.DMS) {
          sessionStorage.setItem('dms_upload_context', JSON.stringify({
            module: (state.passport && state.passport.module) || '',
            record_no: (state.passport && (state.passport.erp_record_no || state.passport.linked_record_label)) || '',
            record_type: (state.passport && state.passport.document_type) || '',
            document_type: ''
          }));
          window.DMS.loadPage('upload-documents');
          return;
        }
        window.DMS.apiFetch('document-vault/apply-next-action', { method: 'POST', body: { document_id: state.selectedId, action_type: act === 'custom' ? 'custom' : act, smart_next_action: smartText } })
          .then(function (res) {
            if (!res || !res.success) throw new Error((res && res.message) || 'Action failed');
            if (window.DMS) window.DMS.showToast((res.data && res.data.message) || 'Action applied', 'success');
            loadDocument(state.selectedId);
          })
          .catch(function (err) { if (window.DMS) window.DMS.showToast(err.message || 'Action failed', 'danger'); });
        return;
      }
      postAction(act || 'review');
    }
  });

  var filterTimer;
  page.addEventListener('input', function (e) {
    if (!e.target.closest('[data-dms-filter]')) return;
    clearTimeout(filterTimer);
    filterTimer = setTimeout(loadData, 350);
  });
  page.addEventListener('change', function (e) {
    if (e.target.matches('[data-dms-version-file]') && state.selectedId && window.DMS) {
      var file = e.target.files && e.target.files[0];
      if (!file) return;
      var fd = new FormData();
      fd.set('document_id', state.selectedId);
      fd.set('file', file);
      fd.set('change_reason', 'New version uploaded from vault');
      window.DMS.apiFetch('document-vault/upload-new-version', { method: 'POST', body: fd })
        .then(function (res) {
          if (!res || !res.success) throw new Error((res && res.message) || 'Version upload failed');
          window.DMS.showToast((res.data && res.data.message) || 'New version uploaded', 'success');
          loadDocument(state.selectedId);
          loadData();
        })
        .catch(function (err) { window.DMS.showToast(err.message || 'Version upload failed', 'danger'); });
      e.target.value = '';
      return;
    }
    if (e.target.closest('[data-dms-filter]')) loadData();
  });

  function init() {
    var storedSearch = sessionStorage.getItem('dms_vault_search');
    if (storedSearch) {
      var searchInput = page.querySelector('[data-dms-filter="search"]');
      if (searchInput) searchInput.value = storedSearch;
      sessionStorage.removeItem('dms_vault_search');
    }
    loadData();
    var openId = sessionStorage.getItem('dms_open_doc');
    if (openId) {
      sessionStorage.removeItem('dms_open_doc');
      loadDocument(openId);
    }
  }
  document.addEventListener('dms:page-loaded', function (ev) {
    if (ev.detail && ev.detail.page === 'document-vault') init();
  });
  init();
})();
</script>
