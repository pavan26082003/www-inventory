<style>
.dms-settings-page { width: 100%; max-width: 100%; min-width: 0; overflow-x: hidden; }
.dms-settings-page .dms-settings-layout { display: grid; grid-template-columns: 200px 1fr; gap: 16px; align-items: start; }
.dms-settings-page .dms-settings-nav { background: var(--dms-surface); border: 1px solid var(--dms-border); border-radius: var(--dms-radius-lg); padding: 8px; }
.dms-settings-page .dms-settings-nav-btn { display: block; width: 100%; text-align: left; padding: 10px 12px; font-size: 13px; border: none; background: transparent; color: var(--dms-text-muted); border-radius: var(--dms-radius-md); cursor: pointer; }
.dms-settings-page .dms-settings-nav-btn.is-active { background: var(--dms-primary-soft); color: var(--dms-primary); font-weight: 600; }
.dms-settings-page .dms-settings-nav-btn:hover { background: var(--dms-hover-bg); }
.dms-settings-page .dms-settings-panel { display: none; }
.dms-settings-page .dms-settings-panel.is-active { display: block; }
.dms-settings-page .dms-page-card { background: var(--dms-surface); border: 1px solid var(--dms-border); border-radius: var(--dms-radius-lg); padding: 16px; margin-bottom: 12px; }
.dms-settings-page .dms-panel-title { margin: 0 0 14px; font-size: 15px; font-weight: 650; color: var(--dms-text); }
.dms-settings-page .dms-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.dms-settings-page .dms-form-full { grid-column: 1 / -1; }
.dms-settings-page .dms-toggle-row { display: flex; align-items: center; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid var(--dms-border-soft); }
.dms-settings-page .dms-toggle-row span { font-size: 13px; color: var(--dms-text); }
.dms-settings-page .dms-audit-filters { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; align-items: flex-end; }
.dms-settings-page .dms-audit-filter { flex: 1; min-width: 120px; }
.dms-settings-page .dms-empty-hint { padding: 20px; text-align: center; color: var(--dms-text-muted); font-size: 13px; }
@media (max-width: 900px) { .dms-settings-page .dms-settings-layout { grid-template-columns: 1fr; } .dms-settings-page .dms-settings-nav { display: flex; flex-wrap: wrap; gap: 4px; } .dms-settings-page .dms-settings-nav-btn { width: auto; } }
</style>

<section class="dms-page dms-settings-page" data-dms-page="settings-logs">
  <div class="dms-settings-layout">
    <nav class="dms-settings-nav" aria-label="Settings sections">
      <button type="button" class="dms-settings-nav-btn is-active" data-dms-settings-tab="document-types">Document Types</button>
      <button type="button" class="dms-settings-nav-btn" data-dms-settings-tab="file-rules">File Rules</button>
      <button type="button" class="dms-settings-nav-btn" data-dms-settings-tab="numbering-series">Numbering Series</button>
      <button type="button" class="dms-settings-nav-btn" data-dms-settings-tab="approval-rules">Approval Rules</button>
      <button type="button" class="dms-settings-nav-btn" data-dms-settings-tab="esign">E-Sign</button>
      <button type="button" class="dms-settings-nav-btn" data-dms-settings-tab="archive">Archive</button>
      <button type="button" class="dms-settings-nav-btn" data-dms-settings-tab="metadata-fields">Metadata Fields</button>
      <button type="button" class="dms-settings-nav-btn" data-dms-settings-tab="ai-rules">AI Rules</button>
      <button type="button" class="dms-settings-nav-btn" data-dms-settings-tab="ai-settings">AI Settings</button>
      <button type="button" class="dms-settings-nav-btn" data-dms-settings-tab="audit-logs">Audit Logs</button>
      <button type="button" class="dms-settings-nav-btn" data-dms-settings-tab="required-documents">Required Documents</button>
      <button type="button" class="dms-settings-nav-btn" data-dms-settings-tab="permission-rules">Permission Rules</button>
      <button type="button" class="dms-settings-nav-btn" data-dms-settings-tab="email-queue">Email Queue</button>
      <button type="button" class="dms-settings-nav-btn" data-dms-settings-tab="storage-summary">Storage</button>
      <button type="button" class="dms-settings-nav-btn" data-dms-settings-tab="general">General</button>
    </nav>

    <div class="dms-settings-content">
      <div class="dms-settings-panel is-active" data-dms-settings-panel="document-types">
        <div class="dms-page-card">
          <h3 class="dms-panel-title">Document Types</h3>
          <div class="dms-table-wrap">
            <table class="dms-table dms-table-stack">
              <thead><tr><th>Type</th><th>Module</th><th>Retention</th><th>Approval</th><th>Status</th><th>Actions</th></tr></thead>
              <tbody data-dms-doc-types-tbody><tr><td colspan="6" class="dms-empty-hint">Loading…</td></tr></tbody>
            </table>
          </div>
          <form data-dms-doc-type-form class="dms-mt-md">
            <div class="dms-form-grid">
              <div><label class="dms-label">Type Name</label><input type="text" class="dms-input" name="name" required></div>
              <div><label class="dms-label">Module</label><input type="text" class="dms-input" name="module" value="Finance"></div>
              <div><label class="dms-label">Retention (years)</label><input type="number" class="dms-input" name="retention_years" value="7"></div>
              <div class="dms-flex dms-items-end"><label class="dms-toggle"><input type="checkbox" name="requires_approval" checked><span class="dms-toggle-slider"></span></label><span class="dms-text-sm dms-ml-sm">Requires approval</span></div>
            </div>
            <button type="submit" class="dms-btn dms-btn-primary dms-mt-sm">Add Document Type</button>
          </form>
        </div>
      </div>

      <div class="dms-settings-panel" data-dms-settings-panel="file-rules">
        <div class="dms-page-card">
          <h3 class="dms-panel-title">File Upload Rules</h3>
          <form data-dms-file-rules-form>
            <div class="dms-form-grid" data-dms-file-rules-fields><div class="dms-empty-hint">Loading…</div></div>
            <button type="button" class="dms-btn dms-btn-primary dms-mt-md" data-dms-save-setting data-setting-key="file_rules">Save File Rules</button>
          </form>
        </div>
      </div>

      <div class="dms-settings-panel" data-dms-settings-panel="numbering-series">
        <div class="dms-page-card">
          <h3 class="dms-panel-title">Document Numbering Series</h3>
          <p class="dms-text-xs dms-text-muted dms-mb-sm">Define how document numbers are generated when new documents are submitted.</p>
          <div data-dms-numbering-series><div class="dms-empty-hint">Loading…</div></div>
          <button type="button" class="dms-btn dms-btn-primary dms-mt-md" data-dms-save-numbering>Save Numbering Series</button>
        </div>
      </div>

      <div class="dms-settings-panel" data-dms-settings-panel="approval-rules">
        <div class="dms-page-card">
          <h3 class="dms-panel-title">Approval Rules</h3>
          <div class="dms-table-wrap">
            <table class="dms-table dms-table-stack">
              <thead><tr><th>Module</th><th>Document Type</th><th>Approver Role</th><th>SLA (hours)</th><th>Status</th></tr></thead>
              <tbody data-dms-approval-rules-tbody><tr><td colspan="5" class="dms-empty-hint">Loading…</td></tr></tbody>
            </table>
          </div>
          <form data-dms-approval-rule-form class="dms-mt-md">
            <div class="dms-form-grid">
              <div><label class="dms-label">Module</label><input type="text" class="dms-input" name="module" required></div>
              <div><label class="dms-label">Document Type</label><input type="text" class="dms-input" name="document_type" required></div>
              <div><label class="dms-label">Approver Role</label><input type="text" class="dms-input" name="approver_role"></div>
              <div><label class="dms-label">SLA Hours</label><input type="number" class="dms-input" name="sla_hours" value="48"></div>
              <div><label class="dms-label">Min Amount</label><input type="number" class="dms-input" name="min_amount" value="0"></div>
              <div class="dms-flex dms-items-end"><label class="dms-toggle"><input type="checkbox" name="requires_esign"><span class="dms-toggle-slider"></span></label><span class="dms-text-sm dms-ml-sm">Requires e-sign</span></div>
            </div>
            <button type="submit" class="dms-btn dms-btn-primary dms-mt-sm">Add Approval Rule</button>
          </form>
        </div>
      </div>

      <div class="dms-settings-panel" data-dms-settings-panel="esign">
        <div class="dms-page-card">
          <h3 class="dms-panel-title">E-Sign Settings</h3>
          <div data-dms-esign-settings><div class="dms-empty-hint">Loading…</div></div>
          <button type="button" class="dms-btn dms-btn-primary dms-mt-md" data-dms-save-setting data-setting-key="esign_settings">Save E-Sign Settings</button>
        </div>
      </div>

      <div class="dms-settings-panel" data-dms-settings-panel="archive">
        <div class="dms-page-card">
          <h3 class="dms-panel-title">Archive &amp; Retention</h3>
          <div data-dms-archive-settings><div class="dms-empty-hint">Loading…</div></div>
          <button type="button" class="dms-btn dms-btn-primary dms-mt-md" data-dms-save-setting data-setting-key="archive_settings">Save Archive Settings</button>
        </div>
      </div>

      <div class="dms-settings-panel" data-dms-settings-panel="metadata-fields">
        <div class="dms-page-card">
          <h3 class="dms-panel-title">Metadata Field Rules</h3>
          <p class="dms-text-xs dms-text-muted dms-mb-sm">Define metadata fields per document type for AI extraction and human review.</p>
          <form data-dms-metadata-field-form class="dms-mb-md">
            <div class="dms-form-grid">
              <div><label class="dms-label">Document Type</label><input type="text" class="dms-input" name="document_type" data-dms-meta-field="document_type" required></div>
              <div><label class="dms-label">Field Key</label><input type="text" class="dms-input" name="field_key" data-dms-meta-field="field_key" required></div>
              <div><label class="dms-label">Field Label</label><input type="text" class="dms-input" name="field_label" data-dms-meta-field="field_label"></div>
              <div><label class="dms-label">Field Type</label><select class="dms-select" name="field_type" data-dms-meta-field="field_type"><option value="text">Text</option><option value="date">Date</option><option value="currency">Currency</option><option value="number">Number</option></select></div>
              <div><label class="dms-label">Module</label><input type="text" class="dms-input" name="module_name" data-dms-meta-field="module_name"></div>
              <div class="dms-flex dms-items-end"><label class="dms-toggle"><input type="checkbox" data-dms-meta-field="is_required"><span class="dms-toggle-slider"></span></label><span class="dms-text-sm dms-ml-sm">Required</span></div>
            </div>
            <button type="submit" class="dms-btn dms-btn-primary dms-mt-sm">Add Metadata Field</button>
          </form>
          <div class="dms-table-wrap">
            <table class="dms-table dms-table-stack">
              <thead><tr><th>Document Type</th><th>Field</th><th>Label</th><th>Type</th><th>Required</th><th>Module</th><th>Actions</th></tr></thead>
              <tbody data-dms-metadata-fields-tbody><tr><td colspan="7" class="dms-empty-hint">Loading…</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="dms-settings-panel" data-dms-settings-panel="ai-rules">
        <div class="dms-page-card">
          <h3 class="dms-panel-title">AI Suggestion Rules</h3>
          <p class="dms-text-xs dms-text-muted dms-mb-sm">Rule-based fallback logic when external AI providers are not connected.</p>
          <form data-dms-ai-rule-form class="dms-mb-md">
            <div class="dms-form-grid">
              <div><label class="dms-label">Rule Name</label><input type="text" class="dms-input" name="rule_name" data-dms-ai-rule-field="rule_name" required></div>
              <div><label class="dms-label">Document Type</label><input type="text" class="dms-input" name="document_type" data-dms-ai-rule-field="document_type"></div>
              <div><label class="dms-label">Module</label><input type="text" class="dms-input" name="module_name" data-dms-ai-rule-field="module_name"></div>
              <div><label class="dms-label">Match Keywords</label><input type="text" class="dms-input" name="match_keywords" data-dms-ai-rule-field="match_keywords" placeholder="invoice,po-"></div>
              <div><label class="dms-label">Suggested Next Action</label><input type="text" class="dms-input" name="suggested_next_action" data-dms-ai-rule-field="suggested_next_action"></div>
              <div><label class="dms-label">Confidence %</label><input type="number" class="dms-input" name="confidence_score" data-dms-ai-rule-field="confidence_score" value="85" min="50" max="99"></div>
            </div>
            <button type="submit" class="dms-btn dms-btn-primary dms-mt-sm">Add AI Rule</button>
          </form>
          <div class="dms-table-wrap">
            <table class="dms-table dms-table-stack">
              <thead><tr><th>Rule</th><th>Document Type</th><th>Keywords</th><th>Next Action</th><th>Confidence</th><th>Actions</th></tr></thead>
              <tbody data-dms-ai-rules-tbody><tr><td colspan="6" class="dms-empty-hint">Loading…</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="dms-settings-panel" data-dms-settings-panel="ai-settings">
        <div class="dms-page-card">
          <h3 class="dms-panel-title">AI Settings</h3>
          <p class="dms-text-xs dms-text-muted dms-mb-sm">Configure smart metadata — provider placeholders only (no external API calls in v1).</p>
          <div data-dms-ai-settings-form><div class="dms-empty-hint">Loading…</div></div>
          <button type="button" class="dms-btn dms-btn-primary dms-mt-md" data-dms-save-ai-settings>Save AI Settings</button>
        </div>
      </div>

      <div class="dms-settings-panel" data-dms-settings-panel="audit-logs">
        <div class="dms-page-card">
          <h3 class="dms-panel-title">Audit Logs</h3>
          <div class="dms-audit-filters">
            <div class="dms-audit-filter"><label class="dms-label">Search</label><input type="search" class="dms-input" data-dms-audit-filter="search" placeholder="Search logs…"></div>
            <div class="dms-audit-filter"><label class="dms-label">Module</label><select class="dms-select" data-dms-audit-filter="module"><option value="">All</option></select></div>
            <div class="dms-audit-filter"><label class="dms-label">Action</label><input type="text" class="dms-input" data-dms-audit-filter="action" placeholder="Action type"></div>
            <div class="dms-audit-filter"><label class="dms-label">Severity</label><select class="dms-select" data-dms-audit-filter="severity"><option value="">All</option><option value="info">Info</option><option value="warning">Warning</option><option value="danger">Danger</option></select></div>
            <div class="dms-audit-filter"><label class="dms-label">From</label><input type="date" class="dms-input" data-dms-audit-filter="date_from"></div>
            <div class="dms-audit-filter"><label class="dms-label">To</label><input type="date" class="dms-input" data-dms-audit-filter="date_to"></div>
            <button type="button" class="dms-btn dms-btn-primary" data-dms-load-audit>Search</button>
          </div>
          <div class="dms-table-wrap">
            <table class="dms-table dms-table-stack">
              <thead><tr><th>Time</th><th>Action</th><th>Actor</th><th>Module</th><th>Details</th></tr></thead>
              <tbody data-dms-audit-tbody><tr><td colspan="5" class="dms-empty-hint">Load audit logs</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="dms-settings-panel" data-dms-settings-panel="required-documents">
        <div class="dms-page-card">
          <h3 class="dms-panel-title">Required Document Rules</h3>
          <div class="dms-table-wrap">
            <table class="dms-table dms-table-stack">
              <thead><tr><th>Module</th><th>Record Type</th><th>Document</th><th>Required</th><th>Priority</th></tr></thead>
              <tbody data-dms-required-rules-tbody><tr><td colspan="5" class="dms-empty-hint">Load required document rules</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="dms-settings-panel" data-dms-settings-panel="permission-rules">
        <div class="dms-page-card">
          <h3 class="dms-panel-title">Permission Rules</h3>
          <div class="dms-table-wrap">
            <table class="dms-table dms-table-stack">
              <thead><tr><th>Rule</th><th>Role</th><th>Module</th><th>View</th><th>Download</th><th>Share</th><th>Approve</th></tr></thead>
              <tbody data-dms-perm-rules-tbody><tr><td colspan="7" class="dms-empty-hint">Load permission rules</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="dms-settings-panel" data-dms-settings-panel="email-queue">
        <div class="dms-page-card">
          <h3 class="dms-panel-title">Email Queue <span class="dms-badge" data-dms-email-pending>—</span></h3>
          <div class="dms-table-wrap">
            <table class="dms-table dms-table-stack">
              <thead><tr><th>To</th><th>Type</th><th>Subject</th><th>Status</th><th>Actions</th></tr></thead>
              <tbody data-dms-email-queue-tbody><tr><td colspan="5" class="dms-empty-hint">Load email queue</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="dms-settings-panel" data-dms-settings-panel="storage-summary">
        <div class="dms-page-card">
          <h3 class="dms-panel-title">Storage Summary</h3>
          <div data-dms-storage-summary><div class="dms-empty-hint">Load storage summary</div></div>
        </div>
      </div>

      <div class="dms-settings-panel" data-dms-settings-panel="general">
        <div class="dms-page-card">
          <h3 class="dms-panel-title">General Settings</h3>
          <div data-dms-general-settings>
            <div class="dms-empty-hint">Loading general settings…</div>
          </div>
          <button type="button" class="dms-btn dms-btn-primary dms-mt-md" data-dms-save-setting data-setting-key="general_settings">Save General Settings</button>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
(function () {
  'use strict';
  var page = document.querySelector('.dms-settings-page');
  if (!page) return;

  var state = { data: null };

  function esc(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function renderMetadataFields(data) {
    var tbody = page.querySelector('[data-dms-metadata-fields-tbody]');
    if (!tbody) return;
    var fields = (data && data.fields) ? data.fields : [];
    if (!fields.length) { tbody.innerHTML = '<tr><td colspan="7" class="dms-empty-hint">No metadata fields</td></tr>'; return; }
    tbody.innerHTML = fields.map(function (f) {
      return '<tr><td data-label="Type">' + esc(f.document_type) + '</td><td data-label="Field">' + esc(f.field_key) + '</td><td data-label="Label">' + esc(f.field_label) + '</td><td data-label="Type">' + esc(f.field_type) + '</td><td data-label="Required">' + (f.is_required ? 'Yes' : 'No') + '</td><td data-label="Module">' + esc(f.module_name || '—') + '</td><td data-label="Actions"><button type="button" class="dms-btn dms-btn-sm dms-btn-danger" data-dms-delete-metadata-field data-field-id="' + esc(f.id) + '">Delete</button></td></tr>';
    }).join('');
  }

  function renderAiRules(data) {
    var tbody = page.querySelector('[data-dms-ai-rules-tbody]');
    if (!tbody) return;
    var rules = (data && data.rules) ? data.rules : [];
    if (!rules.length) { tbody.innerHTML = '<tr><td colspan="6" class="dms-empty-hint">No AI rules</td></tr>'; return; }
    tbody.innerHTML = rules.map(function (r) {
      return '<tr><td data-label="Rule">' + esc(r.rule_name) + '</td><td data-label="Type">' + esc(r.document_type) + '</td><td data-label="Keywords">' + esc(r.match_keywords) + '</td><td data-label="Action">' + esc(r.suggested_next_action) + '</td><td data-label="Confidence">' + esc(String(r.confidence_score || '—')) + '%</td><td data-label="Actions"><button type="button" class="dms-btn dms-btn-sm dms-btn-danger" data-dms-delete-ai-rule data-rule-id="' + esc(r.id) + '">Delete</button></td></tr>';
    }).join('');
  }

  function renderGeneralSettings(data) {
    var el = page.querySelector('[data-dms-general-settings]');
    if (!el) return;
    var s = (data && data.settings) ? data.settings : {
      versioning_enabled: true,
      require_classification: true,
      auto_link_erp: false,
      sla_notifications: true
    };
    var rows = [
      ['versioning_enabled', 'Enable document versioning'],
      ['require_classification', 'Require classification on upload'],
      ['auto_link_erp', 'Auto-link ERP records'],
      ['sla_notifications', 'Notify on approval SLA breach']
    ];
    el.innerHTML = rows.map(function (row) {
      return '<div class="dms-toggle-row"><span>' + esc(row[1]) + '</span><label class="dms-toggle"><input type="checkbox" data-dms-general="' + esc(row[0]) + '"' + (s[row[0]] ? ' checked' : '') + '><span class="dms-toggle-slider"></span></label></div>';
    }).join('');
  }

  function renderNumberingSeries(data) {
    var el = page.querySelector('[data-dms-numbering-series]');
    if (!el) return;
    var ns = data || { format: 'DOC-{YEAR}-{SEQ}', example: 'DOC-2026-0042', tokens: [] };
    var tokens = (ns.tokens || []).map(function (t) { return '<code>' + esc(t) + '</code>'; }).join(' ');
    el.innerHTML =
      '<div class="dms-form-grid">' +
      '<div class="dms-form-full"><label class="dms-label">Numbering Format</label>' +
      '<input type="text" class="dms-input" data-dms-numbering-format value="' + esc(ns.format || '') + '" placeholder="DOC-{YEAR}-{SEQ}"></div>' +
      '<div class="dms-form-full"><span class="dms-text-xs dms-text-muted">Available tokens: ' + tokens + '</span></div>' +
      '<div class="dms-form-full"><label class="dms-label">Preview</label>' +
      '<div class="dms-text-sm" data-dms-numbering-preview>' + esc(ns.example || '') + '</div></div>' +
      '</div>';
    var formatInput = el.querySelector('[data-dms-numbering-format]');
    var preview = el.querySelector('[data-dms-numbering-preview]');
    if (formatInput && preview) {
      formatInput.addEventListener('input', function () {
        var fmt = formatInput.value || 'DOC-{YEAR}-{SEQ}';
        preview.textContent = fmt
          .replace('{MODULE}', 'FIN').replace('{TYPE}', 'INV').replace('{YEAR}', String(new Date().getFullYear()))
          .replace('{MONTH}', String(new Date().getMonth() + 1).padStart(2, '0'))
          .replace('{DATE}', new Date().toISOString().slice(0, 10).replace(/-/g, ''))
          .replace('{SEQ}', '0042').replace('{BRANCH}', 'HO');
      });
    }
  }

  function saveNumberingSeries() {
    if (!window.DMS || !window.DMS.apiFetch) return;
    var input = page.querySelector('[data-dms-numbering-format]');
    if (!input || !input.value.trim()) {
      window.DMS.showToast('Numbering format is required', 'warning');
      return;
    }
    window.DMS.apiFetch('settings-logs/save', {
      method: 'POST',
      body: { setting_key: 'document_numbering_format', value: input.value.trim() }
    })
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Save failed');
        window.DMS.showToast('Numbering series saved', 'success');
        loadData();
      })
      .catch(function (err) { window.DMS.showToast(err.message || 'Save failed', 'danger'); });
  }

  function saveMetadataField(e) {
    if (e) e.preventDefault();
    if (!window.DMS || !window.DMS.apiFetch) return;
    var body = {};
    page.querySelectorAll('[data-dms-meta-field]').forEach(function (el) {
      var key = el.getAttribute('data-dms-meta-field');
      body[key] = el.type === 'checkbox' ? el.checked : el.value;
    });
    window.DMS.apiFetch('settings-logs/save-metadata-field', { method: 'POST', body: body })
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Save failed');
        if (window.DMS) window.DMS.showToast('Metadata field saved', 'success');
        page.querySelector('[data-dms-metadata-field-form]').reset();
        loadData();
      })
      .catch(function (err) { if (window.DMS) window.DMS.showToast(err.message || 'Save failed', 'danger'); });
  }

  function saveAiRule(e) {
    if (e) e.preventDefault();
    if (!window.DMS || !window.DMS.apiFetch) return;
    var body = {};
    page.querySelectorAll('[data-dms-ai-rule-field]').forEach(function (el) {
      var key = el.getAttribute('data-dms-ai-rule-field');
      body[key] = el.type === 'number' ? parseFloat(el.value) : el.value;
    });
    window.DMS.apiFetch('settings-logs/save-ai-rule', { method: 'POST', body: body })
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Save failed');
        if (window.DMS) window.DMS.showToast('AI rule saved', 'success');
        page.querySelector('[data-dms-ai-rule-form]').reset();
        loadData();
      })
      .catch(function (err) { if (window.DMS) window.DMS.showToast(err.message || 'Save failed', 'danger'); });
  }

  function deleteMetadataField(id) {
    if (!window.DMS || !window.DMS.apiFetch || !id) return;
    window.DMS.apiFetch('settings-logs/delete-metadata-field', { method: 'POST', body: { id: id } })
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Delete failed');
        if (window.DMS) window.DMS.showToast('Metadata field deleted', 'success');
        loadData();
      })
      .catch(function (err) { if (window.DMS) window.DMS.showToast(err.message || 'Delete failed', 'danger'); });
  }

  function deleteAiRule(id) {
    if (!window.DMS || !window.DMS.apiFetch || !id) return;
    window.DMS.apiFetch('settings-logs/delete-ai-rule', { method: 'POST', body: { id: id } })
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Delete failed');
        if (window.DMS) window.DMS.showToast('AI rule deleted', 'success');
        loadData();
      })
      .catch(function (err) { if (window.DMS) window.DMS.showToast(err.message || 'Delete failed', 'danger'); });
  }

  function renderAiSettings(data) {
    var el = page.querySelector('[data-dms-ai-settings-form]');
    if (!el) return;
    var s = (data && data.settings) ? data.settings : {};
    var providers = ['Internal Rule Engine', 'OpenAI Placeholder', 'Google Document AI Placeholder', 'Azure Form Recognizer Placeholder', 'AWS Textract Placeholder'];
    el.innerHTML =
      '<div class="dms-toggle-row"><span>Enable Smart Metadata</span><label class="dms-toggle"><input type="checkbox" data-dms-ai-setting="enable_smart_metadata"' + (s.enable_smart_metadata !== false ? ' checked' : '') + '><span class="dms-toggle-slider"></span></label></div>' +
      '<div class="dms-toggle-row"><span>Enable OCR Placeholder</span><label class="dms-toggle"><input type="checkbox" data-dms-ai-setting="enable_ocr_placeholder"' + (s.enable_ocr_placeholder ? ' checked' : '') + '><span class="dms-toggle-slider"></span></label></div>' +
      '<div class="dms-toggle-row"><span>Require Human Review</span><label class="dms-toggle"><input type="checkbox" data-dms-ai-setting="require_human_review"' + (s.require_human_review !== false ? ' checked' : '') + '><span class="dms-toggle-slider"></span></label></div>' +
      '<div class="dms-toggle-row"><span>Auto Apply High Confidence Suggestions</span><label class="dms-toggle"><input type="checkbox" data-dms-ai-setting="auto_apply_high_confidence"' + (s.auto_apply_high_confidence ? ' checked' : '') + '><span class="dms-toggle-slider"></span></label></div>' +
      '<div class="dms-form-grid dms-mt-md"><div><label class="dms-label">Confidence Threshold (%)</label><input type="number" class="dms-input" data-dms-ai-setting-num="confidence_threshold" value="' + esc(String(s.confidence_threshold || 75)) + '" min="50" max="99"></div>' +
      '<div><label class="dms-label">AI Provider</label><select class="dms-select" data-dms-ai-setting="ai_provider">' +
      providers.map(function (p) { return '<option value="' + esc(p) + '"' + ((s.ai_provider || 'Internal Rule Engine') === p ? ' selected' : '') + '>' + esc(p) + '</option>'; }).join('') +
      '</select></div></div>';
  }

  function saveAiSettings() {
    if (!window.DMS || !window.DMS.apiFetch) return;
    var settings = {};
    page.querySelectorAll('[data-dms-ai-setting]').forEach(function (el) {
      settings[el.getAttribute('data-dms-ai-setting')] = el.type === 'checkbox' ? el.checked : el.value;
    });
    page.querySelectorAll('[data-dms-ai-setting-num]').forEach(function (el) {
      settings[el.getAttribute('data-dms-ai-setting-num')] = parseInt(el.value, 10);
    });
    window.DMS.apiFetch('settings-logs/save-ai-settings', { method: 'POST', body: { settings: settings } })
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Save failed');
        if (window.DMS) window.DMS.showToast('AI settings saved', 'success');
      })
      .catch(function (err) { if (window.DMS) window.DMS.showToast(err.message || 'Save failed', 'danger'); });
  }

  function renderDocTypes(docTypes) {
    var tbody = page.querySelector('[data-dms-doc-types-tbody]');
    if (!tbody) return;
    var types = (docTypes && docTypes.types) ? docTypes.types : [];
    if (!types.length) { tbody.innerHTML = '<tr><td colspan="6" class="dms-empty-hint">No document types</td></tr>'; return; }
    tbody.innerHTML = types.map(function (t) {
      return '<tr><td data-label="Type">' + esc(t.name) + '</td><td data-label="Module">' + esc(t.module) + '</td><td data-label="Retention">' + esc(String(t.retention_years)) + ' yrs</td><td data-label="Approval">' + (t.requires_approval ? 'Yes' : 'No') + '</td><td data-label="Status"><span class="dms-badge dms-badge-success">' + esc(t.status || 'Active') + '</span></td><td data-label="Actions"><button type="button" class="dms-btn dms-btn-sm" data-dms-delete-doc-type="' + esc(String(t.id)) + '">Delete</button></td></tr>';
    }).join('');
  }

  function renderFileRules(fileRules) {
    var el = page.querySelector('[data-dms-file-rules-fields]');
    if (!el) return;
    var rules = (fileRules && fileRules.rules) ? fileRules.rules : (fileRules || {});
    el.innerHTML =
      '<div><label class="dms-label">Max File Size (MB)</label><input type="number" class="dms-input" data-dms-file-rule="max_file_size_mb" value="' + esc(String(rules.max_file_size_mb || 25)) + '"></div>' +
      '<div><label class="dms-label">Naming Convention</label><input type="text" class="dms-input" data-dms-file-rule="naming_convention" value="' + esc(rules.naming_convention || '') + '"></div>' +
      '<div class="dms-form-full"><label class="dms-label">Allowed Extensions</label><input type="text" class="dms-input" data-dms-file-rule="allowed_extensions" value="' + esc((rules.allowed_extensions || []).join(', ')) + '"></div>' +
      '<div class="dms-form-full"><div class="dms-toggle-row"><span>Virus scan enabled</span><label class="dms-toggle"><input type="checkbox" data-dms-file-rule-bool="virus_scan_enabled"' + (rules.virus_scan_enabled ? ' checked' : '') + '><span class="dms-toggle-slider"></span></label></div></div>' +
      '<div class="dms-form-full"><div class="dms-toggle-row"><span>Duplicate detection</span><label class="dms-toggle"><input type="checkbox" data-dms-file-rule-bool="duplicate_detection"' + (rules.duplicate_detection ? ' checked' : '') + '><span class="dms-toggle-slider"></span></label></div></div>';
  }

  function renderApprovalRules(rules) {
    var tbody = page.querySelector('[data-dms-approval-rules-tbody]');
    if (!tbody) return;
    var list = (rules && rules.rules) ? rules.rules : [];
    if (!list.length) { tbody.innerHTML = '<tr><td colspan="5" class="dms-empty-hint">No approval rules</td></tr>'; return; }
    tbody.innerHTML = list.map(function (r) {
      return '<tr><td data-label="Module">' + esc(r.module || r.module_name) + '</td><td data-label="Document Type">' + esc(r.document_type || r.type_name) + '</td><td data-label="Approver Role">' + esc(r.approver_role || r.role) + '</td><td data-label="SLA">' + esc(String(r.sla_hours || '—')) + '</td><td data-label="Status"><span class="dms-badge dms-badge-success">' + esc(r.status || 'Active') + '</span></td></tr>';
    }).join('');
  }

  function renderToggleSettings(el, settings, prefix) {
    if (!el) return;
    var s = (settings && settings.settings) ? settings.settings : (settings || {});
    el.innerHTML = Object.keys(s).map(function (key) {
      var label = key.replace(/_/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); });
      return '<div class="dms-toggle-row"><span>' + esc(label) + '</span><label class="dms-toggle"><input type="checkbox" data-dms-' + prefix + '="' + esc(key) + '"' + (s[key] ? ' checked' : '') + '><span class="dms-toggle-slider"></span></label></div>';
    }).join('');
  }

  function renderEsignSettings(esign) {
    var el = page.querySelector('[data-dms-esign-settings]');
    var s = (esign && esign.settings) ? esign.settings : {
      provider: 'Internal', require_otp: true, sequential_signing: true, reminder_days: 3, legal_disclaimer: true
    };
    if (!el) return;
    el.innerHTML =
      '<div class="dms-form-grid"><div><label class="dms-label">Provider</label><input type="text" class="dms-input" data-dms-esign="provider" value="' + esc(s.provider || 'Internal') + '"></div>' +
      '<div><label class="dms-label">Reminder (days)</label><input type="number" class="dms-input" data-dms-esign="reminder_days" value="' + esc(String(s.reminder_days || 3)) + '"></div></div>' +
      '<div class="dms-toggle-row"><span>Require OTP verification</span><label class="dms-toggle"><input type="checkbox" data-dms-esign-bool="require_otp"' + (s.require_otp ? ' checked' : '') + '><span class="dms-toggle-slider"></span></label></div>' +
      '<div class="dms-toggle-row"><span>Sequential signing</span><label class="dms-toggle"><input type="checkbox" data-dms-esign-bool="sequential_signing"' + (s.sequential_signing ? ' checked' : '') + '><span class="dms-toggle-slider"></span></label></div>';
  }

  function renderArchiveSettings(archive) {
    var el = page.querySelector('[data-dms-archive-settings]');
    var s = (archive && archive.settings) ? archive.settings : {
      auto_archive_days: 365, retention_default_years: 7, purge_after_archive: false, notify_before_archive: true
    };
    if (!el) return;
    el.innerHTML =
      '<div class="dms-form-grid"><div><label class="dms-label">Auto-archive after (days)</label><input type="number" class="dms-input" data-dms-archive="auto_archive_days" value="' + esc(String(s.auto_archive_days || 365)) + '"></div>' +
      '<div><label class="dms-label">Default retention (years)</label><input type="number" class="dms-input" data-dms-archive="retention_default_years" value="' + esc(String(s.retention_default_years || 7)) + '"></div></div>' +
      '<div class="dms-toggle-row"><span>Notify before archive</span><label class="dms-toggle"><input type="checkbox" data-dms-archive-bool="notify_before_archive"' + (s.notify_before_archive ? ' checked' : '') + '><span class="dms-toggle-slider"></span></label></div>';
  }

  function populateAuditModules(modules) {
    var sel = page.querySelector('[data-dms-audit-filter="module"]');
    if (!sel) return;
    var list = modules || (state.data && state.data.settings && state.data.settings.modules) || [];
    sel.innerHTML = '<option value="">All</option>' + list.map(function (m) { return '<option value="' + esc(m) + '">' + esc(m) + '</option>'; }).join('');
  }

  function loadRequiredDocumentRules() {
    if (!window.DMS || !window.DMS.apiFetch) return;
    window.DMS.apiFetch('settings-logs/required-document-rules')
      .then(function (res) {
        var tbody = page.querySelector('[data-dms-required-rules-tbody]');
        if (!tbody) return;
        var rules = (res.data && res.data.rules) ? res.data.rules : [];
        if (!rules.length) { tbody.innerHTML = '<tr><td colspan="5" class="dms-empty-hint">No required document rules</td></tr>'; return; }
        tbody.innerHTML = rules.map(function (r) {
          return '<tr><td>' + esc(r.module_name) + '</td><td>' + esc(r.record_type) + '</td><td>' + esc(r.document_label || r.document_type) + '</td><td>' + (r.is_required ? 'Yes' : 'No') + '</td><td>' + esc(String(r.priority || '')) + '</td></tr>';
        }).join('');
      });
  }

  function loadPermissionRules() {
    if (!window.DMS || !window.DMS.apiFetch) return;
    window.DMS.apiFetch('settings-logs/permission-rules')
      .then(function (res) {
        var tbody = page.querySelector('[data-dms-perm-rules-tbody]');
        if (!tbody) return;
        var rules = (res.data && res.data.rules) ? res.data.rules : [];
        if (!rules.length) { tbody.innerHTML = '<tr><td colspan="7" class="dms-empty-hint">No permission rules</td></tr>'; return; }
        tbody.innerHTML = rules.map(function (r) {
          return '<tr><td>' + esc(r.rule_name) + '</td><td>' + esc(r.role_key || '*') + '</td><td>' + esc(r.module_name || '*') + '</td><td>' + (r.can_view ? '✓' : '—') + '</td><td>' + (r.can_download ? '✓' : '—') + '</td><td>' + (r.can_share ? '✓' : '—') + '</td><td>' + (r.can_approve ? '✓' : '—') + '</td></tr>';
        }).join('');
      });
  }

  function loadEmailQueue() {
    if (!window.DMS || !window.DMS.apiFetch) return;
    window.DMS.apiFetch('settings-logs/email-queue')
      .then(function (res) {
        var tbody = page.querySelector('[data-dms-email-queue-tbody]');
        var badge = page.querySelector('[data-dms-email-pending]');
        var items = (res.data && res.data.items) ? res.data.items : [];
        var counts = (res.data && res.data.counts) ? res.data.counts : {};
        if (badge) badge.textContent = String(counts.pending || 0) + ' pending';
        if (!tbody) return;
        if (!items.length) { tbody.innerHTML = '<tr><td colspan="5" class="dms-empty-hint">No queued emails</td></tr>'; return; }
        tbody.innerHTML = items.map(function (e) {
          return '<tr><td>' + esc(e.recipient_email) + '</td><td>' + esc(e.email_type) + '</td><td>' + esc(e.subject) + '</td><td>' + esc(e.status) + '</td><td><button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-email-action="resend" data-email-id="' + esc(String(e.id)) + '">Resend</button> <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-email-action="cancel" data-email-id="' + esc(String(e.id)) + '">Cancel</button></td></tr>';
        }).join('');
      });
  }

  function loadStorageSummary() {
    if (!window.DMS || !window.DMS.apiFetch) return;
    window.DMS.apiFetch('settings-logs/storage-summary')
      .then(function (res) {
        var el = page.querySelector('[data-dms-storage-summary]');
        if (!el) return;
        var s = (res.data && res.data.summary) ? res.data.summary : {};
        var byMod = (res.data && res.data.by_module) ? res.data.by_module : [];
        el.innerHTML = '<div class="dms-form-grid"><div><strong>Total files</strong><div>' + esc(String(s.total_files || 0)) + '</div></div><div><strong>Storage used</strong><div>' + esc(String(s.total_storage_mb || 0)) + ' MB</div></div><div><strong>Archived</strong><div>' + esc(String(s.archived_files || 0)) + '</div></div><div><strong>Missing files</strong><div>' + esc(String(s.missing_physical_files || 0)) + '</div></div></div>' +
          (byMod.length ? '<div class="dms-mt-md"><strong>By module</strong><ul>' + byMod.map(function (m) { return '<li>' + esc(m.module) + ': ' + esc(String(m.file_count)) + ' files · ' + esc(String(m.total_mb)) + ' MB</li>'; }).join('') + '</ul></div>' : '');
      });
  }

  function loadAuditLogs() {
    if (!window.DMS || !window.DMS.apiFetch) return;
    var q = [];
    page.querySelectorAll('[data-dms-audit-filter]').forEach(function (el) {
      var key = el.getAttribute('data-dms-audit-filter');
      if (el.value) q.push(encodeURIComponent(key) + '=' + encodeURIComponent(el.value));
    });
    var path = 'settings-logs/audit-logs' + (q.length ? '?' + q.join('&') : '');
    window.DMS.apiFetch(path)
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Failed to load logs');
        renderAuditLogs((res.data && res.data.logs) ? res.data.logs : res.data);
      })
      .catch(function (err) {
        if (window.DMS) window.DMS.showToast(err.message || 'Audit logs unavailable', 'warning');
      });
  }

  function renderAuditLogs(logs) {
    var tbody = page.querySelector('[data-dms-audit-tbody]');
    if (!tbody) return;
    var list = (logs && logs.logs) ? logs.logs : (Array.isArray(logs) ? logs : []);
    if (!list.length) { tbody.innerHTML = '<tr><td colspan="5" class="dms-empty-hint">No audit logs found</td></tr>'; return; }
    tbody.innerHTML = list.map(function (l) {
      return '<tr><td data-label="Time">' + esc(l.created_at) + '</td><td data-label="Action">' + esc(l.action) + '</td><td data-label="Actor">' + esc(l.actor_name || l.actor) + '</td><td data-label="Module">' + esc(l.module_name || l.module || '—') + '</td><td data-label="Details">' + esc(l.details || l.document_title || '—') + '</td></tr>';
    }).join('');
  }

  function collectSettingPayload(key) {
    var payload = { setting_key: key, value: {} };
    if (key === 'file_rules') {
      page.querySelectorAll('[data-dms-file-rule]').forEach(function (el) {
        var k = el.getAttribute('data-dms-file-rule');
        payload.value[k] = el.type === 'number' ? parseInt(el.value, 10) : el.value;
      });
      page.querySelectorAll('[data-dms-file-rule-bool]').forEach(function (el) {
        payload.value[el.getAttribute('data-dms-file-rule-bool')] = el.checked;
      });
      var ext = payload.value.allowed_extensions;
      if (typeof ext === 'string') payload.value.allowed_extensions = ext.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
    } else if (key === 'esign_settings') {
      page.querySelectorAll('[data-dms-esign]').forEach(function (el) {
        payload.value[el.getAttribute('data-dms-esign')] = el.type === 'number' ? parseInt(el.value, 10) : el.value;
      });
      page.querySelectorAll('[data-dms-esign-bool]').forEach(function (el) {
        payload.value[el.getAttribute('data-dms-esign-bool')] = el.checked;
      });
    } else if (key === 'archive_settings') {
      page.querySelectorAll('[data-dms-archive]').forEach(function (el) {
        payload.value[el.getAttribute('data-dms-archive')] = parseInt(el.value, 10);
      });
      page.querySelectorAll('[data-dms-archive-bool]').forEach(function (el) {
        payload.value[el.getAttribute('data-dms-archive-bool')] = el.checked;
      });
    } else if (key === 'general_settings') {
      page.querySelectorAll('[data-dms-general]').forEach(function (el) {
        payload.value[el.getAttribute('data-dms-general')] = el.checked;
      });
    }
    return payload;
  }

  function saveSetting(key) {
    if (!window.DMS || !window.DMS.apiFetch) return;
    var body = collectSettingPayload(key);
    window.DMS.apiFetch('settings-logs/save', { method: 'POST', body: body })
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Save failed');
        if (window.DMS) window.DMS.showToast((res.data && res.data.message) || 'Settings saved', 'success');
      })
      .catch(function (err) {
        if (window.DMS) window.DMS.showToast(err.message || 'Save failed', 'danger');
      });
  }

  function loadData() {
    if (!window.DMS || !window.DMS.apiFetch) return;
    window.DMS.apiFetch('settings-logs/data')
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Failed to load settings');
        var d = res.data || {};
        state.data = d;
        renderDocTypes(d.document_types);
        renderFileRules(d.file_rules);
        renderApprovalRules(d.approval_rules);
        renderEsignSettings(d.esign_settings);
        renderArchiveSettings(d.archive_settings);
        renderMetadataFields(d.metadata_fields);
        renderAiRules(d.ai_rules);
        renderAiSettings(d.ai_settings);
        renderGeneralSettings(d.general_settings);
        renderNumberingSeries(d.numbering_series);
        populateAuditModules((d.settings && d.settings.modules) ? d.settings.modules : null);
      })
      .catch(function (err) {
        if (window.DMS) window.DMS.showToast(err.message || 'Settings unavailable', 'warning');
      });
  }

  page.addEventListener('click', function (e) {
    var tab = e.target.closest('[data-dms-settings-tab]');
    if (tab) {
      var name = tab.getAttribute('data-dms-settings-tab');
      page.querySelectorAll('[data-dms-settings-nav-btn], .dms-settings-nav-btn').forEach(function (btn) {
        if (btn.hasAttribute('data-dms-settings-tab')) btn.classList.toggle('is-active', btn === tab);
      });
      page.querySelectorAll('[data-dms-settings-panel]').forEach(function (p) {
        p.classList.toggle('is-active', p.getAttribute('data-dms-settings-panel') === name);
      });
      if (name === 'audit-logs') loadAuditLogs();
      if (name === 'required-documents') loadRequiredDocumentRules();
      if (name === 'permission-rules') loadPermissionRules();
      if (name === 'email-queue') loadEmailQueue();
      if (name === 'storage-summary') loadStorageSummary();
      return;
    }
    var emailAction = e.target.closest('[data-dms-email-action]');
    if (emailAction && window.DMS && window.DMS.apiFetch) {
      window.DMS.apiFetch('settings-logs/email-queue/action', { method: 'POST', body: { id: parseInt(emailAction.getAttribute('data-email-id'), 10), action: emailAction.getAttribute('data-dms-email-action') } })
        .then(function (res) {
          if (window.DMS) window.DMS.showToast((res.data && res.data.message) || 'Email queue updated', res.success ? 'success' : 'warning');
          loadEmailQueue();
        });
      return;
    }
    var saveBtn = e.target.closest('[data-dms-save-setting]');
    if (saveBtn) { saveSetting(saveBtn.getAttribute('data-setting-key')); return; }
    if (e.target.closest('[data-dms-save-numbering]')) { saveNumberingSeries(); return; }
    if (e.target.closest('[data-dms-save-ai-settings]')) { saveAiSettings(); return; }
    if (e.target.closest('[data-dms-load-audit]')) loadAuditLogs();
    var delMeta = e.target.closest('[data-dms-delete-metadata-field]');
    if (delMeta) { deleteMetadataField(parseInt(delMeta.getAttribute('data-field-id'), 10)); return; }
    var delAi = e.target.closest('[data-dms-delete-ai-rule]');
    if (delAi) { deleteAiRule(parseInt(delAi.getAttribute('data-rule-id'), 10)); return; }
    var delDocType = e.target.closest('[data-dms-delete-doc-type]');
    if (delDocType) {
      if (!window.DMS) return;
      window.DMS.apiFetch('settings-logs/delete-document-type', { method: 'POST', body: { id: parseInt(delDocType.getAttribute('data-dms-delete-doc-type'), 10) } })
        .then(function (res) {
          if (!res || !res.success) throw new Error((res && res.message) || 'Delete failed');
          window.DMS.showToast('Document type deleted', 'success');
          loadData();
        })
        .catch(function (err) { window.DMS.showToast(err.message || 'Delete failed', 'danger'); });
      return;
    }
  });

  function saveDocumentType(e) {
    e.preventDefault();
    if (!window.DMS) return;
    var form = page.querySelector('[data-dms-doc-type-form]');
    if (!form) return;
    var body = {};
    new FormData(form).forEach(function (val, key) { body[key] = val; });
    body.requires_approval = form.querySelector('[name="requires_approval"]').checked;
    window.DMS.apiFetch('settings-logs/save-document-type', { method: 'POST', body: body })
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Save failed');
        window.DMS.showToast('Document type saved', 'success');
        form.reset();
        loadData();
      })
      .catch(function (err) { window.DMS.showToast(err.message || 'Save failed', 'danger'); });
  }

  function saveApprovalRuleForm(e) {
    e.preventDefault();
    if (!window.DMS) return;
    var form = page.querySelector('[data-dms-approval-rule-form]');
    if (!form) return;
    var body = {};
    new FormData(form).forEach(function (val, key) { body[key] = val; });
    body.requires_esign = form.querySelector('[name="requires_esign"]').checked;
    window.DMS.apiFetch('settings-logs/upsert-approval-rule', { method: 'POST', body: body })
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Save failed');
        window.DMS.showToast('Approval rule saved', 'success');
        form.reset();
        loadData();
      })
      .catch(function (err) { window.DMS.showToast(err.message || 'Save failed', 'danger'); });
  }

  var metaForm = page.querySelector('[data-dms-metadata-field-form]');
  if (metaForm) metaForm.addEventListener('submit', saveMetadataField);
  var aiForm = page.querySelector('[data-dms-ai-rule-form]');
  if (aiForm) aiForm.addEventListener('submit', saveAiRule);
  var docTypeForm = page.querySelector('[data-dms-doc-type-form]');
  if (docTypeForm) docTypeForm.addEventListener('submit', saveDocumentType);
  var approvalRuleForm = page.querySelector('[data-dms-approval-rule-form]');
  if (approvalRuleForm) approvalRuleForm.addEventListener('submit', saveApprovalRuleForm);

  var auditTimer;
  page.addEventListener('input', function (e) {
    if (!e.target.closest('[data-dms-audit-filter]')) return;
    clearTimeout(auditTimer);
    auditTimer = setTimeout(loadAuditLogs, 400);
  });
  page.addEventListener('change', function (e) {
    if (e.target.closest('[data-dms-audit-filter]')) loadAuditLogs();
  });

  function init() { loadData(); }
  document.addEventListener('dms:page-loaded', function (ev) {
    if (ev.detail && ev.detail.page === 'settings-logs') init();
  });
  init();
})();
</script>
