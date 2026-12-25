<style>
.dms-upload-page { width: 100%; max-width: 100%; min-width: 0; overflow-x: hidden; }
.dms-upload-page .dms-upload-layout { display: grid; grid-template-columns: 1fr 1.2fr; gap: 16px; align-items: start; }
.dms-upload-page .dms-dropzone { border: 2px dashed var(--dms-border); border-radius: var(--dms-radius-lg); padding: 40px 24px; text-align: center; background: var(--dms-surface-soft); cursor: pointer; transition: border-color var(--dms-transition), background var(--dms-transition); }
.dms-upload-page .dms-dropzone.is-dragover { border-color: var(--dms-primary); background: var(--dms-primary-soft); }
.dms-upload-page .dms-dropzone.has-file { border-color: var(--dms-success); background: var(--dms-success-soft); }
.dms-upload-page .dms-dropzone-icon { font-size: 32px; color: var(--dms-text-muted); margin-bottom: 8px; }
.dms-upload-page .dms-dropzone-title { font-size: 14px; font-weight: 600; color: var(--dms-text); margin-bottom: 4px; }
.dms-upload-page .dms-dropzone-hint { font-size: 12px; color: var(--dms-text-muted); }
.dms-upload-page .dms-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.dms-upload-page .dms-form-grid .dms-form-full { grid-column: 1 / -1; }
.dms-upload-page .dms-suggestions { padding: 10px 12px; background: var(--dms-info-soft); border: 1px solid var(--dms-border); border-radius: var(--dms-radius-md); margin-bottom: 12px; font-size: 12px; }
.dms-upload-page .dms-suggestions strong { display: block; color: var(--dms-text); margin-bottom: 6px; }
.dms-upload-page .dms-suggestion-chip { display: inline-block; padding: 4px 10px; margin: 2px 4px 2px 0; background: var(--dms-surface); border: 1px solid var(--dms-border); border-radius: var(--dms-radius-sm); cursor: pointer; font-size: 11px; color: var(--dms-text); }
.dms-upload-page .dms-suggestion-chip:hover { background: var(--dms-hover-bg); }
.dms-upload-page .dms-linked-preview { padding: 12px; background: var(--dms-surface-soft); border: 1px solid var(--dms-border-soft); border-radius: var(--dms-radius-md); font-size: 12px; }
.dms-upload-page .dms-linked-preview strong { display: block; color: var(--dms-text); margin-bottom: 4px; }
.dms-upload-page .dms-toggle-row { display: flex; align-items: center; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid var(--dms-border-soft); }
.dms-upload-page .dms-toggle-row span { font-size: 13px; color: var(--dms-text); }
.dms-upload-page .dms-page-card { background: var(--dms-surface); border: 1px solid var(--dms-border); border-radius: var(--dms-radius-lg); padding: 16px; }
.dms-upload-page .dms-card-title { margin: 0 0 14px; font-size: 14px; font-weight: 650; color: var(--dms-text); }
.dms-upload-page .dms-file-list { margin-top: 10px; font-size: 12px; color: var(--dms-text-muted); }
.dms-upload-page .dms-upload-hero { padding: 14px 16px; margin-bottom: 12px; background: var(--dms-primary-soft); border: 1px solid var(--dms-border); border-radius: var(--dms-radius-lg); }
.dms-upload-page .dms-upload-hero strong { display: block; font-size: 14px; color: var(--dms-text); margin-bottom: 4px; }
.dms-upload-page .dms-upload-hero span { font-size: 12px; color: var(--dms-text-muted); }
.dms-upload-page .dms-template-card { padding: 10px 12px; border: 1px solid var(--dms-border-soft); border-radius: var(--dms-radius-md); margin-bottom: 8px; background: var(--dms-surface-soft); cursor: pointer; }
.dms-upload-page .dms-template-card:hover { background: var(--dms-hover-bg); }
.dms-upload-page .dms-template-card.is-selected { border-color: var(--dms-primary); background: var(--dms-primary-soft); }
.dms-upload-page .dms-template-card strong { display: block; font-size: 13px; color: var(--dms-text); }
.dms-upload-page .dms-template-card span { font-size: 11px; color: var(--dms-text-muted); }
.dms-upload-page .dms-quick-attach { padding: 10px 12px; background: var(--dms-info-soft); border: 1px solid var(--dms-border); border-radius: var(--dms-radius-md); font-size: 12px; margin-top: 10px; }
.dms-upload-page .dms-quick-attach strong { color: var(--dms-text); }
.dms-upload-page .dms-file-input-hidden { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); border: 0; }
.dms-upload-page .dms-ai-panel { background: var(--dms-surface-soft); border: 1px solid var(--dms-border); border-radius: var(--dms-radius-lg); padding: 14px; margin-bottom: 12px; }
.dms-upload-page .dms-ai-panel-title { margin: 0 0 8px; font-size: 14px; font-weight: 650; color: var(--dms-text); }
.dms-upload-page .dms-ai-note { font-size: 11px; color: var(--dms-text-muted); margin-bottom: 10px; padding: 8px 10px; background: var(--dms-warning-soft); border-radius: var(--dms-radius-sm); }
.dms-upload-page .dms-ai-item { display: flex; justify-content: space-between; align-items: center; padding: 6px 0; border-bottom: 1px solid var(--dms-border-soft); font-size: 12px; }
.dms-upload-page .dms-ai-item span { color: var(--dms-text-muted); }
.dms-upload-page .dms-ai-item strong { color: var(--dms-text); text-align: right; max-width: 55%; }
.dms-upload-page .dms-ai-confidence { font-size: 11px; color: var(--dms-primary); font-weight: 600; margin-left: 6px; }
.dms-upload-page .dms-ai-field-row { padding: 8px 0; border-bottom: 1px solid var(--dms-border-soft); font-size: 12px; }
.dms-upload-page .dms-ai-field-row input { margin-top: 4px; }
.dms-upload-page .dms-ai-badge { display: inline-block; padding: 2px 8px; font-size: 10px; border-radius: var(--dms-radius-sm); margin-left: 4px; }
.dms-upload-page .dms-ai-badge--suggested { background: var(--dms-info-soft); color: var(--dms-info); }
.dms-upload-page .dms-ai-badge--low { background: var(--dms-warning-soft); color: var(--dms-warning); }
.dms-upload-page .dms-ai-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
.dms-upload-page .dms-bulk-queue { margin-top: 12px; }
.dms-upload-page .dms-bulk-item { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 8px 10px; border: 1px solid var(--dms-border-soft); border-radius: var(--dms-radius-sm); margin-bottom: 6px; font-size: 12px; background: var(--dms-surface-soft); }
.dms-upload-page .dms-bulk-item.is-uploading { opacity: 0.7; }
.dms-upload-page .dms-bulk-item.is-done { border-color: var(--dms-success); background: var(--dms-success-soft); }
.dms-upload-page .dms-dynamic-metadata { margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--dms-border-soft); }
.dms-upload-page .dms-dynamic-metadata-title { margin: 0 0 10px; font-size: 12px; font-weight: 650; color: var(--dms-text-muted); text-transform: uppercase; letter-spacing: 0.03em; }
.dms-upload-page .dms-record-search-wrap { position: relative; }
.dms-upload-page .dms-record-suggest { position: absolute; left: 0; right: 0; top: calc(100% + 4px); z-index: 20; background: var(--dms-surface); border: 1px solid var(--dms-border); border-radius: var(--dms-radius-md); box-shadow: var(--dms-shadow-md); max-height: 220px; overflow-y: auto; }
.dms-upload-page .dms-record-suggest-item { display: block; width: 100%; text-align: left; padding: 8px 10px; border: none; background: transparent; cursor: pointer; font-size: 12px; color: var(--dms-text); }
.dms-upload-page .dms-record-suggest-item:hover { background: var(--dms-hover-bg); }
.dms-upload-page .dms-record-suggest-item span { display: block; color: var(--dms-text-muted); font-size: 11px; margin-top: 2px; }
.dms-upload-page .dms-confidential-panel { grid-column: 1 / -1; padding: 12px; border: 1px solid var(--dms-border); border-radius: var(--dms-radius-lg); background: var(--dms-warning-soft); }
.dms-upload-page .dms-confidential-panel-title { margin: 0 0 8px; font-size: 12px; font-weight: 650; color: var(--dms-text); text-transform: uppercase; letter-spacing: .03em; }
.dms-upload-page .dms-confidential-note { margin: 0 0 10px; font-size: 11px; color: var(--dms-text-muted); }
@media (max-width: 960px) { .dms-upload-page .dms-upload-layout, .dms-upload-page .dms-form-grid { grid-template-columns: 1fr; } }
</style>

<section class="dms-page dms-upload-page" data-dms-page="upload-documents">
  <div class="dms-setup-banner" data-dms-setup-banner hidden>
    <div>
      <strong>DMS database setup required</strong>
      <span data-dms-setup-message>Import <code>database/dms_tables.sql</code> to save documents.</span>
    </div>
  </div>
  <div class="dms-upload-hero">
    <strong>Smart ERP Document Center</strong>
    <span>Link every upload to a real ERP record. Generate letters and forms from ERP data — DMS never calculates business values.</span>
  </div>
  <div class="dms-upload-layout">
    <div>
      <div class="dms-page-card dms-mb-md">
        <h3 class="dms-card-title">Upload Files</h3>
        <div class="dms-dropzone" data-dms-dropzone tabindex="0" role="button" aria-label="Drop files to upload">
          <div class="dms-dropzone-icon">&#8682;</div>
          <div class="dms-dropzone-title">Drag &amp; drop files here</div>
          <div class="dms-dropzone-hint" data-dms-dropzone-hint>or click to browse · Max 25 MB</div>
          <input type="file" class="dms-file-input-hidden" data-dms-file-input multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg">
        </div>
        <div class="dms-file-list" data-dms-file-list></div>
        <div class="dms-bulk-queue" data-dms-bulk-queue hidden>
          <div class="dms-flex dms-items-center dms-justify-between dms-mb-sm">
            <strong class="dms-text-sm">Bulk Upload Queue</strong>
            <button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-bulk-submit>Upload Queue</button>
          </div>
          <div data-dms-bulk-list></div>
        </div>
      </div>
      <div class="dms-page-card dms-mb-md" data-dms-template-wrap hidden>
        <h3 class="dms-card-title">Generate from ERP Template</h3>
        <p class="dms-text-xs dms-text-muted dms-mb-sm">Select a template — DMS fills fields from the linked ERP module and stores a draft PDF.</p>
        <div data-dms-template-list></div>
        <button type="button" class="dms-btn dms-btn-primary dms-mt-sm" data-dms-generate-template hidden>Generate Draft Document</button>
        <div class="dms-quick-attach" data-dms-quick-attach hidden></div>
      </div>
      <div class="dms-page-card" data-dms-linked-preview-wrap hidden>
        <h3 class="dms-card-title">Linked Record Preview</h3>
        <div class="dms-linked-preview" data-dms-linked-preview><div class="dms-text-muted">No linked record</div></div>
      </div>
    </div>

    <div>
      <div class="dms-ai-panel" data-dms-ai-panel hidden>
        <h3 class="dms-ai-panel-title">Smart Metadata Suggestions</h3>
        <div class="dms-ai-note">AI suggestions require human review before saving.</div>
        <div data-dms-ai-detected></div>
        <div class="dms-vault-section-title" style="margin-top:10px;font-size:11px;font-weight:650;color:var(--dms-text-muted);text-transform:uppercase;">Suggested Fields</div>
        <div data-dms-ai-suggestions></div>
        <div class="dms-vault-section-title" style="margin-top:10px;font-size:11px;font-weight:650;color:var(--dms-text-muted);text-transform:uppercase;">Extracted Fields</div>
        <div data-dms-ai-extracted></div>
        <div data-dms-ai-next-action style="margin-top:10px;"></div>
        <div class="dms-ai-actions">
          <button type="button" class="dms-btn dms-btn-primary dms-btn-sm" data-dms-apply-ai>Apply Suggestions</button>
          <button type="button" class="dms-btn dms-btn-ghost dms-btn-sm" data-dms-edit-ai>Edit Before Applying</button>
          <button type="button" class="dms-btn dms-btn-ghost dms-btn-sm" data-dms-reject-ai>Reject Suggestions</button>
        </div>
      </div>
      <div class="dms-page-card">
      <h3 class="dms-card-title">Document Metadata</h3>
      <div class="dms-suggestions" data-dms-suggestions hidden>
        <strong>Smart Suggestions</strong>
        <div data-dms-suggestion-chips></div>
      </div>
      <form data-dms-upload-form>
        <div class="dms-form-grid">
          <div class="dms-form-full">
            <label class="dms-label">Title</label>
            <input type="text" class="dms-input" name="title" data-dms-field="title" placeholder="Document title" required>
          </div>
          <div>
            <label class="dms-label">Module</label>
            <select class="dms-select" name="module_name" data-dms-field="module"></select>
          </div>
          <div>
            <label class="dms-label">Document Type</label>
            <select class="dms-select" name="document_type" data-dms-field="document_type"></select>
          </div>
          <div>
            <label class="dms-label">Classification</label>
            <select class="dms-select" name="classification" data-dms-field="classification"></select>
          </div>
          <div>
            <label class="dms-label">Status</label>
            <select class="dms-select" name="status" data-dms-field="status"></select>
          </div>
          <div>
            <label class="dms-label">Document Scope</label>
            <select class="dms-select" name="document_scope" data-dms-field="document_scope"></select>
          </div>
          <div>
            <label class="dms-label">Source Type</label>
            <select class="dms-select" name="source_type" data-dms-field="source_type"></select>
          </div>
          <div>
            <label class="dms-label">Security Level</label>
            <select class="dms-select" name="security_level" data-dms-field="security_level"></select>
          </div>
          <div>
            <label class="dms-label">Retention Status</label>
            <select class="dms-select" name="retention_status" data-dms-field="retention_status"></select>
          </div>
          <div class="dms-confidential-panel" data-dms-confidential-panel hidden>
            <h4 class="dms-confidential-panel-title">Confidential / Restricted Access</h4>
            <p class="dms-confidential-note">Restricted documents require explicit access control. Preview, download, share, and denied attempts are logged in security audit.</p>
            <div class="dms-form-grid">
              <div>
                <label class="dms-label">Access Policy</label>
                <select class="dms-select" name="restricted_access_policy" data-dms-field="restricted_access_policy"></select>
              </div>
              <div>
                <label class="dms-label">Restricted Owner</label>
                <input type="text" class="dms-input" name="restricted_owner_name" data-dms-field="restricted_owner_name" placeholder="Owner / custodian">
              </div>
              <div class="dms-form-full">
                <label class="dms-label">Restriction Reason</label>
                <textarea class="dms-textarea" name="restricted_reason" data-dms-field="restricted_reason" rows="2" placeholder="Why is this document confidential or restricted?"></textarea>
              </div>
              <div>
                <label class="dms-label">Download Allowed</label>
                <select class="dms-select" name="is_download_allowed" data-dms-field="is_download_allowed"><option value="0">No</option><option value="1">Yes</option></select>
              </div>
              <div>
                <label class="dms-label">External Share Allowed</label>
                <select class="dms-select" name="is_external_share_allowed" data-dms-field="is_external_share_allowed"><option value="0">No</option><option value="1">Yes</option></select>
              </div>
              <input type="hidden" name="require_access_reason" data-dms-field="require_access_reason" value="1">
              <input type="hidden" name="watermark_required" data-dms-field="watermark_required" value="1">
            </div>
          </div>
          <div>
            <label class="dms-label">Record Type</label>
            <input type="text" class="dms-input" name="related_record_type" data-dms-field="related_record_type" placeholder="e.g. Purchase Order, Employee">
          </div>
          <div>
            <label class="dms-label">Record ID</label>
            <div class="dms-record-search-wrap">
              <input type="text" class="dms-input" name="linked_record_id" data-dms-field="linked_record_id" placeholder="e.g. PO-2025-1456" autocomplete="off">
              <div class="dms-record-suggest" data-dms-record-suggest hidden></div>
            </div>
          </div>
          <div>
            <label class="dms-label">Department</label>
            <input type="text" class="dms-input" name="department" data-dms-field="department" placeholder="e.g. Finance">
          </div>
          <div>
            <label class="dms-label">Branch</label>
            <input type="text" class="dms-input" name="branch" data-dms-field="branch" placeholder="e.g. Head Office">
          </div>
          <div>
            <label class="dms-label">Expiry Date</label>
            <input type="date" class="dms-input" name="expiry_date" data-dms-field="expiry_date">
          </div>
          <div>
            <label class="dms-label">Renewal Reminder Days</label>
            <input type="number" class="dms-input" name="renewal_reminder_days" data-dms-field="renewal_reminder_days" min="0" placeholder="e.g. 30">
          </div>
          <div class="dms-form-full">
            <label class="dms-label">Tags</label>
            <input type="text" class="dms-input" name="tags" data-dms-field="tags" placeholder="Comma-separated tags">
          </div>
          <div class="dms-form-full">
            <label class="dms-label">Description</label>
            <textarea class="dms-textarea" name="description" data-dms-field="description" rows="3" placeholder="Brief description of this document"></textarea>
          </div>
        </div>

        <div class="dms-dynamic-metadata" data-dms-dynamic-metadata-wrap hidden>
          <h4 class="dms-dynamic-metadata-title">Type-Specific Metadata Fields</h4>
          <div class="dms-form-grid" data-dms-dynamic-metadata></div>
        </div>

        <div class="dms-mt-md">
          <div class="dms-toggle-row">
            <span>Send for approval after upload</span>
            <label class="dms-toggle"><input type="checkbox" name="send_approval" data-dms-field="send_approval"><span class="dms-toggle-slider"></span></label>
          </div>
          <div class="dms-toggle-row">
            <span>Auto-detect signature need and route to Approvals</span>
            <label class="dms-toggle"><input type="checkbox" name="signature_routing_consent" checked data-dms-field="signature_routing_consent"><span class="dms-toggle-slider"></span></label>
          </div>
          <p class="dms-field-help">DMS reads metadata and, when rules match, creates the approval/signature request automatically after upload. Use manual e-signature when auto-detection does not detect a document that still needs signing.</p>
          <div class="dms-toggle-row">
            <span>Send for signature manually</span>
            <label class="dms-toggle"><input type="checkbox" name="request_esign" data-dms-field="request_esign"><span class="dms-toggle-slider"></span></label>
          </div>
        </div>

        <div class="dms-flex dms-gap-sm dms-mt-md">
          <button type="button" class="dms-btn dms-btn-ghost" data-dms-save-draft>Save Draft</button>
          <button type="submit" class="dms-btn dms-btn-primary" data-dms-save-upload>Submit Document</button>
          <button type="button" class="dms-btn dms-btn-ghost" data-dms-reset-form>Reset</button>
        </div>
      </form>
      </div>
    </div>
  </div>
</section>

<script>
(function () {
  'use strict';
  var page = document.querySelector('.dms-upload-page');
  if (!page) return;

  var state = { bootstrap: null, files: [], queue: [], selectedTemplate: null, aiSuggestions: null, aiEditMode: false };

  function renderTemplates(templates) {
    var wrap = page.querySelector('[data-dms-template-wrap]');
    var list = page.querySelector('[data-dms-template-list]');
    if (!wrap || !list) return;
    if (!templates || !templates.length) { wrap.hidden = true; return; }
    wrap.hidden = false;
    list.innerHTML = templates.map(function (t) {
      return '<div class="dms-template-card" data-dms-template-key="' + esc(t.key) + '" data-dms-template-module="' + esc(t.module || '') + '" data-dms-template-record-type="' + esc(t.record_type || '') + '"><strong>' + esc(t.name) + '</strong><span>' + esc(t.module) + ' · ' + esc(t.erp_source) + '</span></div>';
    }).join('');
  }

  function renderQuickAttach(qa) {
    var el = page.querySelector('[data-dms-quick-attach]');
    if (!el) return;
    if (!qa || !qa.success) { el.hidden = true; return; }
    el.hidden = false;
    var comp = qa.completeness || {};
    el.innerHTML = '<strong>Quick Attach — ' + esc(qa.module) + ' / ' + esc(qa.record_id) + '</strong><br>' +
      '<span class="dms-text-muted">Linked: ' + esc(String((qa.linked_documents || []).length)) +
      ' · Missing: ' + esc(String((qa.missing_documents || []).length)) +
      ' · Completeness: ' + esc(String(comp.score || 0)) + '% · Pending approval: ' + esc(String(qa.pending_approval || 0)) + '</span>';
  }

  function esc(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function fillSelect(sel, items, placeholder) {
    var el = page.querySelector('[data-dms-field="' + sel + '"]');
    if (!el) return;
    el.innerHTML = '<option value="">' + esc(placeholder || 'Select…') + '</option>' + (items || []).map(function (item) {
      var val = typeof item === 'object' ? (item.value || item.module || item.name || item.key || '') : item;
      var label = typeof item === 'object' ? (item.label || item.module || item.name || item.value || item.key || '') : item;
      return '<option value="' + esc(val) + '">' + esc(label) + '</option>';
    }).join('');
  }

  function applyBootstrap(data) {
    state.bootstrap = data;
    fillSelect('module', data.modules, 'Select module');
    fillSelect('document_type', data.document_types, 'Select type');
    fillSelect('classification', data.classification_levels, 'Select level');
    fillSelect('status', data.statuses, 'Select status');
    fillSelect('document_scope', data.document_scopes || [], 'ERP Record Document');
    fillSelect('source_type', data.source_types || [], 'Manual Upload');
    fillSelect('security_level', data.security_levels || [], 'Internal');
    fillSelect('retention_status', data.retention_statuses || [], 'Active');
    fillSelect('restricted_access_policy', data.confidential_policies || [], 'Select policy');
    var scopeField = page.querySelector('[data-dms-field="document_scope"]');
    var sourceField = page.querySelector('[data-dms-field="source_type"]');
    var securityField = page.querySelector('[data-dms-field="security_level"]');
    var retentionField = page.querySelector('[data-dms-field="retention_status"]');
    if (scopeField && !scopeField.value) scopeField.value = 'erp_record';
    if (sourceField && !sourceField.value) sourceField.value = 'manual_upload';
    if (securityField && !securityField.value) securityField.value = 'internal';
    if (retentionField && !retentionField.value) retentionField.value = 'active';
    renderTemplates(data.document_templates || []);
    var hint = page.querySelector('[data-dms-dropzone-hint]');
    if (hint && data.max_file_size_mb) hint.textContent = 'or click to browse · Max ' + data.max_file_size_mb + ' MB';
    showSetupBanner(data.health);
    applyUploadContext();
    syncConfidentialPanel();
    var docType = (page.querySelector('[data-dms-field="document_type"]') || {}).value || '';
    if (docType) loadMetadataFields(docType);
  }

  function syncConfidentialPanel() {
    var scopeField = page.querySelector('[data-dms-field="document_scope"]');
    var securityField = page.querySelector('[data-dms-field="security_level"]');
    var classField = page.querySelector('[data-dms-field="classification"]');
    var policyField = page.querySelector('[data-dms-field="restricted_access_policy"]');
    var downloadField = page.querySelector('[data-dms-field="is_download_allowed"]');
    var externalField = page.querySelector('[data-dms-field="is_external_share_allowed"]');
    var panel = page.querySelector('[data-dms-confidential-panel]');
    var scope = scopeField ? String(scopeField.value || '') : '';
    var security = securityField ? String(securityField.value || '') : '';
    var classification = classField ? String(classField.value || '') : '';
    var isSensitive = scope === 'confidential' || security === 'restricted' || security === 'confidential' || classification.toLowerCase() === 'restricted' || classification.toLowerCase() === 'confidential';
    if (panel) panel.hidden = !isSensitive;
    if (isSensitive) {
      if (scopeField && scopeField.value === 'erp_record') scopeField.value = 'confidential';
      if (securityField && !securityField.value) securityField.value = classification.toLowerCase() === 'restricted' ? 'restricted' : 'confidential';
      if (classField && (!classField.value || classField.value === 'Internal')) classField.value = (securityField && securityField.value === 'restricted') ? 'Restricted' : 'Confidential';
      if (policyField && !policyField.value) policyField.value = (securityField && securityField.value === 'restricted') ? 'restricted_explicit_only' : 'confidential_standard';
      if (downloadField && !downloadField.value) downloadField.value = (securityField && securityField.value === 'restricted') ? '0' : '1';
      if (externalField) externalField.value = '0';
    }
  }

  function showSetupBanner(health) {
    var banner = page.querySelector('[data-dms-setup-banner]');
    if (!banner) return;
    if (!health || health.ready) { banner.hidden = true; return; }
    banner.hidden = false;
    var msg = page.querySelector('[data-dms-setup-message]');
    if (msg) {
      msg.innerHTML = esc(health.message || 'Database tables missing.') + ' Import <code>' + esc(health.sql_file || 'database/dms_tables.sql') + '</code>';
    }
  }

  function renderDynamicMetadataFields(fields) {
    var wrap = page.querySelector('[data-dms-dynamic-metadata-wrap]');
    var container = page.querySelector('[data-dms-dynamic-metadata]');
    if (!wrap || !container) return;
    if (!fields || !fields.length) {
      wrap.hidden = true;
      container.innerHTML = '';
      return;
    }
    wrap.hidden = false;
    container.innerHTML = fields.map(function (f) {
      var key = f.field_key || f.key || '';
      var label = f.field_label || f.label || key;
      var type = String(f.field_type || 'text').toLowerCase();
      var req = f.is_required ? ' required' : '';
      var inputType = type === 'date' ? 'date' : (type === 'number' || type === 'currency' ? 'number' : 'text');
      var placeholder = type === 'currency' ? 'Amount (reference only)' : '';
      return '<div><label class="dms-label">' + esc(label) + (f.is_required ? ' *' : '') + '</label>' +
        '<input type="' + inputType + '" class="dms-input" name="meta_' + esc(key) + '" data-dms-meta-dynamic-field="' + esc(key) + '" data-dms-field-label="' + esc(label) + '" placeholder="' + esc(placeholder) + '"' + req + '></div>';
    }).join('');
  }

  function loadMetadataFields(documentType) {
    if (!window.DMS || !window.DMS.apiFetch || !documentType) {
      renderDynamicMetadataFields([]);
      return;
    }
    window.DMS.apiFetch('upload-documents/metadata-fields?document_type=' + encodeURIComponent(documentType))
      .then(function (res) {
        if (res && res.success && res.data) {
          renderDynamicMetadataFields(res.data.fields || []);
        } else {
          renderDynamicMetadataFields([]);
        }
      })
      .catch(function () { renderDynamicMetadataFields([]); });
  }

  function applyUploadContext() {
    var raw = sessionStorage.getItem('dms_upload_context');
    if (!raw) return;
    try {
      var ctx = JSON.parse(raw);
      sessionStorage.removeItem('dms_upload_context');
      var mod = page.querySelector('[data-dms-field="module"]');
      var rec = page.querySelector('[data-dms-field="linked_record_id"]');
      var type = page.querySelector('[data-dms-field="document_type"]');
      if (mod && ctx.module) mod.value = ctx.module;
      if (rec && ctx.record_no) rec.value = ctx.record_no;
      if (type && ctx.document_type) type.value = ctx.document_type;
      if (ctx.module && ctx.record_no && window.DMS) {
        window.DMS.apiFetch('upload-documents/linked-record-preview?module=' + encodeURIComponent(ctx.module) + '&record_id=' + encodeURIComponent(ctx.record_no))
          .then(function (res) {
            if (res && res.success) renderLinkedPreview(res.data || res);
          });
      }
    } catch (err) { /* ignore */ }
  }

  function renderSuggestions(suggestions) {
    var wrap = page.querySelector('[data-dms-suggestions]');
    var chips = page.querySelector('[data-dms-suggestion-chips]');
    if (!wrap || !chips) return;
    if (!suggestions || !Object.keys(suggestions).length) { wrap.hidden = true; return; }
    wrap.hidden = false;
    var html = '';
    Object.keys(suggestions).forEach(function (key) {
      var val = suggestions[key];
      if (!val) return;
      html += '<button type="button" class="dms-suggestion-chip" data-dms-apply-suggestion data-field="' + esc(key) + '" data-value="' + esc(val) + '">' + esc(key) + ': ' + esc(val) + '</button>';
    });
    chips.innerHTML = html || '<span class="dms-text-muted">No suggestions</span>';
  }

  function renderLinkedPreview(record) {
    var wrap = page.querySelector('[data-dms-linked-preview-wrap]');
    var el = page.querySelector('[data-dms-linked-preview]');
    if (!wrap || !el) return;
    if (!record || !record.record_id) { wrap.hidden = true; return; }
    wrap.hidden = false;
    var summary = record.record_summary || record.erp_summary || {};
    var fields = summary.fields || {};
    var fieldLines = Object.keys(fields).slice(0, 4).map(function (k) {
      return esc(k) + ': ' + esc(fields[k]);
    }).join(' · ');
    var source = record.source || summary.source || 'erp';
    var comp = record.completeness || {};
    var checklist = record.required_checklist || {};
    var items = checklist.items || [];
    var checklistHtml = '';
    if (items.length) {
      checklistHtml = '<div class="dms-mt-sm"><strong class="dms-text-sm">Required Documents</strong><ul class="dms-checklist-mini">' +
        items.map(function (it) {
          var st = String(it.status || 'missing');
          return '<li><span class="dms-checklist-status dms-checklist-status--' + esc(st) + '">' + esc(st.replace(/_/g, ' ')) + '</span> ' + esc(it.document_label || it.document_type) + '</li>';
        }).join('') + '</ul></div>';
    }
    el.innerHTML = '<strong>' + esc(record.record_label || record.record_id) + '</strong>' +
      '<span class="dms-text-muted">' + esc(record.module) + ' · ' + esc(record.record_type || '') + ' · Source: ' + esc(source) + '</span>' +
      (comp.score !== undefined ? '<div class="dms-mt-xs"><span class="dms-completeness-badge">' + esc(String(comp.score)) + '% complete</span></div>' : '') +
      (fieldLines ? '<br><span class="dms-text-xs dms-text-muted">' + fieldLines + '</span>' : '') +
      checklistHtml;
  }

  var recordSearchTimer = null;
  function searchErpRecords(query) {
    var suggest = page.querySelector('[data-dms-record-suggest]');
    if (!suggest || !window.DMS || !window.DMS.apiFetch) return;
    var module = (page.querySelector('[data-dms-field="module"]') || {}).value || '';
    if (!module || String(query || '').length < 2) {
      suggest.hidden = true;
      suggest.innerHTML = '';
      return;
    }
    window.DMS.apiFetch('erp/records/search?module=' + encodeURIComponent(module) + '&q=' + encodeURIComponent(query) + '&limit=8')
      .then(function (res) {
        if (!res || !res.success) throw new Error('search failed');
        var records = (res.data && res.data.records) ? res.data.records : [];
        if (!records.length) {
          suggest.hidden = true;
          suggest.innerHTML = '';
          return;
        }
        suggest.hidden = false;
        suggest.innerHTML = records.map(function (r) {
          return '<button type="button" class="dms-record-suggest-item" data-dms-pick-record data-record-no="' + esc(r.record_no) + '" data-record-type="' + esc(r.record_type || '') + '">' +
            esc(r.record_no) + '<span>' + esc(r.display_label || r.record_type || r.module) + ' · ' + esc(r.source || 'erp') + '</span></button>';
        }).join('');
      })
      .catch(function () {
        suggest.hidden = true;
      });
  }

  function setFilesFromList(fileList) {
    state.files = fileList ? Array.prototype.slice.call(fileList) : [];
    updateFileList();
  }

  function updateFileList() {
    var el = page.querySelector('[data-dms-file-list]');
    var zone = page.querySelector('[data-dms-dropzone]');
    var queueWrap = page.querySelector('[data-dms-bulk-queue]');
    var queueList = page.querySelector('[data-dms-bulk-list]');
    if (!el) return;
    if (!state.files.length) {
      el.textContent = '';
      if (zone) zone.classList.remove('has-file');
      if (queueWrap) queueWrap.hidden = true;
      state.queue = [];
      return;
    }
    if (zone) zone.classList.add('has-file');
    el.innerHTML = state.files.length + ' file(s) selected';
    state.queue = state.files.map(function (f, i) {
      return { index: i, file: f, name: f.name, size: f.size, status: 'pending' };
    });
    if (queueWrap && queueList) {
      queueWrap.hidden = state.queue.length < 2;
      queueList.innerHTML = state.queue.map(function (item) {
        return '<div class="dms-bulk-item" data-queue-index="' + item.index + '"><span>' + esc(item.name) + ' · ' + Math.round(item.size / 1024) + ' KB</span><button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-remove-queue data-queue-index="' + item.index + '">Remove</button></div>';
      }).join('');
    }
    var titleField = page.querySelector('[data-dms-field="title"]');
    if (titleField && !titleField.value && state.files[0]) {
      titleField.value = state.files[0].name.replace(/\.[^.]+$/, '');
      fetchSuggestions(state.files[0].name);
    }
  }

  function removeQueueItem(index) {
    state.files = state.files.filter(function (_, i) { return i !== index; });
    if (window.DMS && window.DMS.apiFetch) {
      window.DMS.apiFetch('upload-documents/remove-queue-item', { method: 'POST', body: { queue_index: index } }).catch(function () {});
    }
    updateFileList();
  }

  function submitBulkQueue() {
    if (!window.DMS || !window.DMS.apiFetch || !state.queue.length) return;
    var form = page.querySelector('[data-dms-upload-form]');
    var chain = Promise.resolve();
    var uploaded = 0;
    state.queue.forEach(function (item) {
      chain = chain.then(function () {
        var fd = form ? new FormData(form) : new FormData();
        fd.set('file', item.file);
        fd.set('file_name', item.name);
        fd.set('title', item.name.replace(/\.[^.]+$/, ''));
        fd.set('status', 'Draft');
        fd.set('send_approval', '0');
        fd.set('request_esign', '0');
        return window.DMS.apiFetch('upload-documents/upload', { method: 'POST', body: fd })
          .then(function (res) {
            if (res && res.success) uploaded++;
            return res;
          });
      });
    });
    chain
      .then(function () {
        if (window.DMS) window.DMS.showToast(uploaded + ' of ' + state.queue.length + ' files uploaded', uploaded > 0 ? 'success' : 'warning');
        if (uploaded > 0) resetForm();
      })
      .catch(function (err) {
        if (window.DMS) window.DMS.showToast(err.message || 'Bulk upload failed', 'danger');
      });
  }

  function renderAiPanel(data) {
    var panel = page.querySelector('[data-dms-ai-panel]');
    var detected = page.querySelector('[data-dms-ai-detected]');
    var suggestions = page.querySelector('[data-dms-ai-suggestions]');
    var extracted = page.querySelector('[data-dms-ai-extracted]');
    var nextAction = page.querySelector('[data-dms-ai-next-action]');
    if (!panel) return;

    if (!data || !data.detected_document_type) {
      panel.hidden = true;
      state.aiSuggestions = null;
      return;
    }

    state.aiSuggestions = data;
    panel.hidden = false;

    var confBadge = (data.overall_confidence || 0) < 75 ? 'dms-ai-badge dms-ai-badge--low' : 'dms-ai-badge dms-ai-badge--suggested';
    if (detected) {
      detected.innerHTML =
        '<div class="dms-ai-item"><span>Detected Type</span><strong>' + esc(data.detected_document_type) + ' <span class="' + confBadge + '">' + esc(String(Math.round(data.overall_confidence || 0))) + '%</span></strong></div>' +
        '<div class="dms-ai-item"><span>ERP Module</span><strong>' + esc(data.detected_module || '—') + '</strong></div>';
    }

    if (suggestions) {
      var items = data.suggestion_items || [];
      suggestions.innerHTML = items.map(function (item) {
        return '<div class="dms-ai-item"><span>' + esc(item.label) + '</span><strong>' + esc(item.value) + '<span class="dms-ai-confidence">' + esc(String(Math.round(item.confidence || 0))) + '%</span></strong></div>';
      }).join('');
    }

    if (extracted) {
      var fields = data.extracted_fields || [];
      if (!fields.length) {
        extracted.innerHTML = '<span class="dms-text-muted dms-text-xs">No extracted fields for this type</span>';
      } else if (state.aiEditMode) {
        extracted.innerHTML = fields.map(function (f, i) {
          var low = (f.confidence_score || 0) < 75 ? ' <span class="dms-ai-badge dms-ai-badge--low">Low Confidence</span>' : '';
          return '<div class="dms-ai-field-row"><label class="dms-label">' + esc(f.field_label) + low + '</label><input type="text" class="dms-input" data-dms-ai-field="' + esc(f.field_key) + '" data-dms-field-label="' + esc(f.field_label) + '" value="' + esc(f.suggested_value || '') + '"></div>';
        }).join('');
      } else {
        extracted.innerHTML = fields.map(function (f) {
          var badge = f.is_ai_suggested ? '<span class="dms-ai-badge dms-ai-badge--suggested">AI Suggested</span>' : '';
          var low = (f.confidence_score || 0) < 75 ? '<span class="dms-ai-badge dms-ai-badge--low">Low Confidence</span>' : '';
          return '<div class="dms-ai-item"><span>' + esc(f.field_label) + badge + low + '</span><strong>' + esc(f.suggested_value || '—') + '<span class="dms-ai-confidence">' + esc(String(Math.round(f.confidence_score || 0))) + '%</span></strong></div>';
        }).join('');
      }
    }

    if (nextAction && data.smart_next_action) {
      nextAction.innerHTML = '<div class="dms-ai-item"><span>Smart Next Action</span><strong>' + esc(data.smart_next_action.label || data.suggestions.smart_next_action || '—') + '<span class="dms-ai-confidence">' + esc(String(data.smart_next_action.confidence || 96)) + '%</span></strong></div>';
    }
  }

  function applySuggestionToField(fieldKey, value) {
    var map = {
      document_type: 'document_type',
      module_name: 'module',
      classification: 'classification',
      confidentiality: 'classification',
      linked_record_id: 'linked_record_id',
      linked_record_no: 'linked_record_id',
      title: 'title'
    };
    var target = map[fieldKey] || fieldKey;
    var field = page.querySelector('[data-dms-field="' + target + '"]');
    if (field) {
      field.value = value;
      return;
    }
    if (fieldKey === 'approval_required' || fieldKey === 'esign_required') {
      var toggle = page.querySelector('[data-dms-field="' + (fieldKey === 'approval_required' ? 'send_approval' : 'request_esign') + '"]');
      if (toggle) toggle.checked = String(value).toLowerCase() === 'yes' || value === true || value === '1';
    }
  }

  function applyAiToForm(core) {
    if (!core) return;
    var map = { document_type: 'document_type', module_name: 'module', classification: 'classification', linked_record_id: 'linked_record_id', title: 'title' };
    Object.keys(map).forEach(function (k) {
      if (!core[k]) return;
      var field = page.querySelector('[data-dms-field="' + map[k] + '"]');
      if (field) field.value = core[k];
    });
    if (core.linked_record_no && !core.linked_record_id) {
      var rec = page.querySelector('[data-dms-field="linked_record_id"]');
      if (rec) rec.value = core.linked_record_no;
    }
    if (core.confidentiality) {
      var cls = page.querySelector('[data-dms-field="classification"]');
      if (cls) cls.value = core.confidentiality;
    }
  }

  function fetchSuggestions(fileName) {
    if (!window.DMS || !window.DMS.apiFetch || !fileName) return;
    var module = (page.querySelector('[data-dms-field="module"]') || {}).value || '';
    var q = '?file_name=' + encodeURIComponent(fileName) + (module ? '&module_name=' + encodeURIComponent(module) : '');
    window.DMS.apiFetch('upload-documents/suggest-metadata' + q)
      .then(function (res) {
        if (res && res.success && res.data) {
          renderAiPanel(res.data);
          page.querySelector('[data-dms-suggestions]').hidden = true;
        }
      })
      .catch(function () { /* silent */ });
  }

  function fetchLinkedPreview() {
    if (!window.DMS || !window.DMS.apiFetch) return;
    var module = (page.querySelector('[data-dms-field="module"]') || {}).value || '';
    var recordId = (page.querySelector('[data-dms-field="linked_record_id"]') || {}).value || '';
    if (!module || !recordId) { renderLinkedPreview(null); return; }
    window.DMS.apiFetch('erp/record-summary?module=' + encodeURIComponent(module) + '&record_no=' + encodeURIComponent(recordId))
      .then(function (res) {
        if (!res || !res.success || !res.data) {
          renderLinkedPreview(null);
          return;
        }
        var summary = res.data.summary || {};
        renderLinkedPreview({
          module: module,
          record_id: recordId,
          record_type: summary.record_type || '',
          record_label: summary.display_label || recordId,
          record_summary: summary,
          source: summary.source || res.data.source || 'erp'
        });
      })
      .catch(function () { renderLinkedPreview(null); });

    window.DMS.apiFetch('upload-documents/data?module=' + encodeURIComponent(module) + '&record_id=' + encodeURIComponent(recordId))
      .then(function (res) {
        if (res && res.success && res.data && res.data.quick_attach) {
          renderQuickAttach(res.data.quick_attach);
        }
      })
      .catch(function () { /* silent */ });
  }

  function loadBootstrap() {
    if (!window.DMS || !window.DMS.apiFetch) return;
    window.DMS.apiFetch('upload-documents/data')
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Failed to load upload form');
        applyBootstrap(res.data || {});
      })
      .catch(function (err) {
        if (window.DMS) window.DMS.showToast(err.message || 'Upload form unavailable', 'warning');
        applyBootstrap({
          modules: ['Finance','HRMS','Procurement','Sales'],
          document_types: ['General'],
          classification_levels: ['Internal'],
          statuses: ['Draft'],
          document_scopes: [{value:'erp_record',label:'ERP Record Document'},{value:'company_general',label:'Company / General Document'},{value:'confidential',label:'Confidential Document'},{value:'template_generated',label:'Template Generated'}],
          source_types: [{value:'manual_upload',label:'Manual Upload'},{value:'generated_template',label:'Generated Template'},{value:'api',label:'API'},{value:'email',label:'Email'},{value:'scanner',label:'Scanner'},{value:'mobile',label:'Mobile'},{value:'erp',label:'ERP'}],
          security_levels: [{value:'internal',label:'Internal'},{value:'confidential',label:'Confidential'},{value:'restricted',label:'Restricted'}],
          retention_statuses: [{value:'active',label:'Active'},{value:'archived',label:'Archived'},{value:'legal_hold',label:'Legal Hold'}],
          confidential_policies: [{value:'confidential_standard',label:'Confidential Standard'},{value:'restricted_explicit_only',label:'Restricted — Explicit Permission Only'},{value:'board_legal_restricted',label:'Board / Legal Restricted'}],
          max_file_size_mb: 25
        });
      });
  }

  function collectMetadataFields() {
    var fields = [];
    page.querySelectorAll('[data-dms-ai-field], [data-dms-meta-dynamic-field]').forEach(function (inp) {
      if (!inp.value) return;
      var key = inp.getAttribute('data-dms-ai-field') || inp.getAttribute('data-dms-meta-dynamic-field');
      fields.push({
        field_key: key,
        field_label: inp.getAttribute('data-dms-field-label') || key,
        field_value: inp.value,
        is_user_confirmed: 1,
        source: inp.hasAttribute('data-dms-meta-dynamic-field') ? 'type_field' : 'manual'
      });
    });
    if (state.aiSuggestions && state.aiSuggestions.extracted_fields && !fields.length) {
      state.aiSuggestions.extracted_fields.forEach(function (f) {
        if (!f.field_key) return;
        fields.push({
          field_key: f.field_key,
          field_label: f.field_label || f.field_key,
          field_value: String(f.suggested_value || f.field_value || ''),
          confidence_score: f.confidence_score,
          is_ai_suggested: 1,
          is_user_confirmed: 1,
          source: 'ai_suggestion'
        });
      });
    }
    return fields;
  }

  function saveDocument(e, asDraft) {
    if (e) e.preventDefault();
    if (!window.DMS || !window.DMS.apiFetch) return;
    var form = page.querySelector('[data-dms-upload-form]');
    if (!form) return;
    var fd = new FormData(form);
    if (asDraft) fd.set('status', 'Draft');
    else if (!fd.get('status') || fd.get('status') === 'Draft') fd.set('status', 'In Review');
    if (state.files[0]) {
      fd.set('file_name', state.files[0].name);
      fd.set('file', state.files[0]);
    }
    var sendApprovalEl = page.querySelector('[data-dms-field="send_approval"]');
    var requestEsignEl = page.querySelector('[data-dms-field="request_esign"]');
    var signatureRouteEl = page.querySelector('[data-dms-field="signature_routing_consent"]');
    fd.set('send_approval', sendApprovalEl && sendApprovalEl.checked ? '1' : '0');
    fd.set('signature_auto_detect', '1');
    fd.set('signature_routing_consent', signatureRouteEl && signatureRouteEl.checked ? '1' : '0');
    fd.set('request_esign', requestEsignEl && requestEsignEl.checked ? '1' : '0');

    var metadataFields = collectMetadataFields();
    var endpoint = state.files[0] ? 'upload-documents/upload' : 'upload-documents/save';
    var payload;
    if (state.files[0]) {
      if (metadataFields.length) {
        fd.set('metadata_fields', JSON.stringify(metadataFields));
      }
      payload = fd;
    } else {
      payload = {};
      fd.forEach(function (val, key) { payload[key] = val; });
      if (metadataFields.length) {
        payload.metadata_fields = metadataFields;
      }
    }

    window.DMS.apiFetch(endpoint, { method: 'POST', body: payload })
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Save failed');
        var docId = (res.data && (res.data.document_id || res.data.id)) ? (res.data.document_id || res.data.id) : 0;
        var applyAi = state.aiSuggestions && docId > 0;
        var chain = applyAi
          ? window.DMS.apiFetch('upload-documents/apply-suggestions', { method: 'POST', body: { document_id: docId, suggestions: state.aiSuggestions } })
          : Promise.resolve({ success: true });
        return chain.then(function () {
          var routing = res.data && res.data.signature_routing ? res.data.signature_routing : null;
          if (window.DMS) window.DMS.showToast((res.data && res.data.message) || (asDraft ? 'Draft saved' : 'Document submitted'), 'success');
          resetForm();
          if (routing && routing.routed && window.DMS && window.DMS.loadPage) {
            setTimeout(function () { window.DMS.loadPage('approvals'); }, 500);
          } else if (routing && routing.requires_signature && docId > 0 && window.confirm((routing.reason || 'DMS detected that this document needs signature.') + '\n\nMove this document to Approvals for signature now?')) {
            window.DMS.apiFetch('signature-routing/confirm', { method: 'POST', body: JSON.stringify({ document_id: docId }) })
              .then(function (confirmRes) {
                if (!confirmRes || !confirmRes.success) throw new Error((confirmRes && confirmRes.message) || 'Signature routing failed');
                window.DMS.showToast('Document moved to Approvals for signature', 'success');
                if (window.DMS.loadPage) window.DMS.loadPage('approvals');
              })
              .catch(function (err) { window.DMS.showToast(err.message || 'Could not route signature request', 'danger'); });
          }
        });
      })
      .catch(function (err) {
        if (window.DMS) window.DMS.showToast(err.message || 'Save failed', 'danger');
      });
  }

  function resetForm() {
    var form = page.querySelector('[data-dms-upload-form]');
    if (form) form.reset();
    state.files = [];
    state.aiSuggestions = null;
    state.aiEditMode = false;
    updateFileList();
    page.querySelector('[data-dms-suggestions]').hidden = true;
    var aiPanel = page.querySelector('[data-dms-ai-panel]');
    if (aiPanel) aiPanel.hidden = true;
    page.querySelector('[data-dms-linked-preview-wrap]').hidden = true;
    renderDynamicMetadataFields([]);
    syncConfidentialPanel();
  }

  var docTypeSelect = page.querySelector('[data-dms-field="document_type"]');
  if (docTypeSelect) {
    docTypeSelect.addEventListener('change', function () {
      loadMetadataFields(docTypeSelect.value || '');
    });
  }

  var dropzone = page.querySelector('[data-dms-dropzone]');
  var fileInput = page.querySelector('[data-dms-file-input]');

  if (dropzone && fileInput) {
    dropzone.addEventListener('click', function () { fileInput.click(); });
    dropzone.addEventListener('dragover', function (e) { e.preventDefault(); dropzone.classList.add('is-dragover'); });
    dropzone.addEventListener('dragleave', function () { dropzone.classList.remove('is-dragover'); });
    dropzone.addEventListener('drop', function (e) {
      e.preventDefault();
      dropzone.classList.remove('is-dragover');
      if (e.dataTransfer && e.dataTransfer.files.length) {
        setFilesFromList(e.dataTransfer.files);
      }
    });
    fileInput.addEventListener('change', function () {
      setFilesFromList(fileInput.files);
    });
  }

  page.addEventListener('click', function (e) {
    var pick = e.target.closest('[data-dms-pick-record]');
    if (pick) {
      var rec = page.querySelector('[data-dms-field="linked_record_id"]');
      var type = page.querySelector('[data-dms-field="related_record_type"]');
      if (rec) rec.value = pick.getAttribute('data-record-no') || '';
      if (type && pick.getAttribute('data-record-type')) type.value = pick.getAttribute('data-record-type');
      var suggest = page.querySelector('[data-dms-record-suggest]');
      if (suggest) { suggest.hidden = true; suggest.innerHTML = ''; }
      fetchLinkedPreview();
      return;
    }
    var tpl = e.target.closest('[data-dms-template-key]');
    if (tpl) {
      state.selectedTemplate = tpl.getAttribute('data-dms-template-key');
      page.querySelectorAll('.dms-template-card').forEach(function (c) { c.classList.toggle('is-selected', c === tpl); });
      var genBtn = page.querySelector('[data-dms-generate-template]');
      if (genBtn) genBtn.hidden = false;
      var tplModule = tpl.getAttribute('data-dms-template-module');
      var tplRecordType = tpl.getAttribute('data-dms-template-record-type');
      var modField = page.querySelector('[data-dms-field="module"]');
      var typeField = page.querySelector('[data-dms-field="related_record_type"]');
      var docTypeField = page.querySelector('[data-dms-field="document_type"]');
      if (modField && tplModule) modField.value = tplModule;
      if (typeField && tplRecordType) typeField.value = tplRecordType;
      if (docTypeField && tplRecordType) {
        var opt = Array.prototype.slice.call(docTypeField.options || []).find(function (o) { return o.value === tplRecordType || o.text === tplRecordType; });
        if (opt) docTypeField.value = opt.value;
      }
      loadMetadataFields(tplRecordType || (docTypeField && docTypeField.value) || '');
      return;
    }
    if (e.target.closest('[data-dms-generate-template]')) {
      if (!window.DMS || !state.selectedTemplate) return;
      var mod = (page.querySelector('[data-dms-field="module"]') || {}).value || '';
      var rec = (page.querySelector('[data-dms-field="linked_record_id"]') || {}).value || '';
      if (!mod) {
        var selectedCard = page.querySelector('.dms-template-card.is-selected');
        if (selectedCard) mod = selectedCard.getAttribute('data-dms-template-module') || '';
      }
      window.DMS.apiFetch('upload-documents/generate-template', { method: 'POST', body: { template_key: state.selectedTemplate, module_name: mod, record_id: rec } })
        .then(function (res) {
          if (!res || !res.success) throw new Error((res && res.message) || 'Generation failed');
          if (window.DMS) window.DMS.showToast((res.data && res.data.message) || 'Draft generated from template', 'success');
          if (res.data && res.data.document_id) {
            sessionStorage.setItem('dms_open_doc', String(res.data.document_id));
          }
        })
        .catch(function (err) { if (window.DMS) window.DMS.showToast(err.message || 'Generation failed', 'danger'); });
      return;
    }
    if (e.target.closest('[data-dms-apply-ai]')) {
      if (!state.aiSuggestions) return;
      applyAiToForm(state.aiSuggestions.suggestions || {});
      if (state.aiEditMode && state.aiSuggestions.extracted_fields) {
        page.querySelectorAll('[data-dms-ai-field]').forEach(function (inp) {
          var key = inp.getAttribute('data-dms-ai-field');
          state.aiSuggestions.extracted_fields.forEach(function (f) {
            if (f.field_key === key) f.suggested_value = inp.value;
          });
        });
      }
      if (window.DMS) window.DMS.showToast('Suggestions applied to form — review and save document', 'success');
      return;
    }
    if (e.target.closest('[data-dms-edit-ai]')) {
      state.aiEditMode = true;
      renderAiPanel(state.aiSuggestions);
      return;
    }
    if (e.target.closest('[data-dms-reject-ai]')) {
      state.aiSuggestions = null;
      state.aiEditMode = false;
      var panel = page.querySelector('[data-dms-ai-panel]');
      if (panel) panel.hidden = true;
      if (window.DMS) window.DMS.showToast('AI suggestions rejected', 'info');
      return;
    }
    var chip = e.target.closest('[data-dms-apply-suggestion]');
    if (chip) {
      applySuggestionToField(chip.getAttribute('data-field'), chip.getAttribute('data-value'));
      return;
    }
    if (e.target.closest('[data-dms-reset-form]')) resetForm();
    if (e.target.closest('[data-dms-save-draft]')) saveDocument(null, true);
    if (e.target.closest('[data-dms-bulk-submit]')) submitBulkQueue();
    var removeBtn = e.target.closest('[data-dms-remove-queue]');
    if (removeBtn) { removeQueueItem(parseInt(removeBtn.getAttribute('data-queue-index'), 10)); return; }
  });

  page.addEventListener('change', function (e) {
    if (e.target.matches('[data-dms-field="module"], [data-dms-field="linked_record_id"]')) fetchLinkedPreview();
    if (e.target.matches('[data-dms-field="document_scope"], [data-dms-field="security_level"], [data-dms-field="classification"]')) syncConfidentialPanel();
    if (e.target.matches('[data-dms-field="module"]') && state.files[0]) fetchSuggestions(state.files[0].name);
  });

  page.addEventListener('input', function (e) {
    if (!e.target.matches('[data-dms-field="linked_record_id"]')) return;
    clearTimeout(recordSearchTimer);
    var value = e.target.value || '';
    recordSearchTimer = setTimeout(function () { searchErpRecords(value); }, 250);
  });

  var form = page.querySelector('[data-dms-upload-form]');
  if (form) form.addEventListener('submit', saveDocument);

  function init() { loadBootstrap(); }
  document.addEventListener('dms:page-loaded', function (ev) {
    if (ev.detail && ev.detail.page === 'upload-documents') init();
  });
  document.addEventListener('click', function (e) {
    if (!page || !page.isConnected) return;
    if (e.target.closest('[data-dms-record-suggest]')) return;
    var suggest = page.querySelector('[data-dms-record-suggest]');
    if (suggest) suggest.hidden = true;
  });
  init();
})();
</script>
