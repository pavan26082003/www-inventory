<style>
.dms-sharing-page { width: 100%; max-width: 100%; min-width: 0; overflow-x: hidden; }
.dms-sharing-page .dms-sharing-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 12px; }
.dms-sharing-page .dms-sharing-tabs { display: flex; gap: 4px; }
.dms-sharing-page .dms-sharing-tab { padding: 8px 14px; font-size: 13px; border: 1px solid var(--dms-border); background: var(--dms-surface); color: var(--dms-text-muted); border-radius: var(--dms-radius-md); cursor: pointer; }
.dms-sharing-page .dms-sharing-tab.is-active { background: var(--dms-primary-soft); border-color: var(--dms-primary); color: var(--dms-primary); font-weight: 600; }
.dms-sharing-page .dms-sharing-panel { display: none; }
.dms-sharing-page .dms-sharing-panel.is-active { display: block; }
.dms-sharing-page .dms-page-card { background: var(--dms-surface); border: 1px solid var(--dms-border); border-radius: var(--dms-radius-lg); box-shadow: var(--dms-shadow-sm); }
.dms-sharing-page .dms-request-item { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 12px; background: var(--dms-surface-soft); border: 1px solid var(--dms-border-soft); border-radius: var(--dms-radius-md); margin-bottom: 8px; }
.dms-sharing-page .dms-request-item strong { font-size: 13px; color: var(--dms-text); }
.dms-sharing-page .dms-request-actions { display: flex; gap: 6px; flex-shrink: 0; }
.dms-sharing-page .dms-empty-hint { padding: 24px; text-align: center; color: var(--dms-text-muted); font-size: 13px; }
.dms-sharing-page .dms-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.dms-sharing-page .dms-form-full { grid-column: 1 / -1; }
.dms-sharing-page .dms-security-hint { grid-column: 1 / -1; padding: 10px 12px; border: 1px solid var(--dms-border); border-radius: var(--dms-radius-md); background: var(--dms-warning-soft); color: var(--dms-text); font-size: 12px; }
.dms-sharing-page .dms-security-hint strong { font-weight: 650; }
.dms-sharing-page .dms-muted-line { display: block; color: var(--dms-text-muted); font-size: 11px; margin-top: 2px; }
@media (max-width: 768px) { .dms-sharing-page .dms-form-grid { grid-template-columns: 1fr; } }
</style>

<section class="dms-page dms-sharing-page" data-dms-page="sharing-access">
  <div class="dms-sharing-header">
    <div class="dms-sharing-tabs">
      <button type="button" class="dms-sharing-tab is-active" data-dms-sharing-tab="internal">Internal Shares</button>
      <button type="button" class="dms-sharing-tab" data-dms-sharing-tab="external">External Shares</button>
      <button type="button" class="dms-sharing-tab" data-dms-sharing-tab="requests">Access Requests</button>
      <button type="button" class="dms-sharing-tab" data-dms-sharing-tab="confidential">Confidential</button>
    </div>
    <button type="button" class="dms-btn dms-btn-primary" data-dms-open-share-modal>New Share</button>
  </div>

  <div class="dms-sharing-panel is-active" data-dms-sharing-panel="internal">
    <div class="dms-page-card">
      <div class="dms-card-header"><h3>Internal Shares</h3><span class="dms-badge dms-badge-info" data-dms-internal-count>—</span></div>
      <div class="dms-table-wrap">
        <table class="dms-table dms-table-stack" data-dms-internal-table>
          <thead><tr><th>Document</th><th>Shared With</th><th>Permission</th><th>Shared By</th><th>Expires</th><th>Actions</th></tr></thead>
          <tbody data-dms-internal-tbody><tr><td colspan="6" class="dms-empty-hint">Loading…</td></tr></tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="dms-sharing-panel" data-dms-sharing-panel="external">
    <div class="dms-page-card">
      <div class="dms-card-header"><h3>External Shares</h3><span class="dms-badge dms-badge-warning" data-dms-external-count>—</span></div>
      <div class="dms-table-wrap">
        <table class="dms-table dms-table-stack" data-dms-external-table>
          <thead><tr><th>Document</th><th>Recipient</th><th>Permission</th><th>Link</th><th>Expires</th><th>Actions</th></tr></thead>
          <tbody data-dms-external-tbody><tr><td colspan="6" class="dms-empty-hint">Loading…</td></tr></tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="dms-sharing-panel" data-dms-sharing-panel="requests">
    <div class="dms-page-card">
      <div class="dms-card-header"><h3>Pending Access Requests</h3><span class="dms-badge dms-badge-warning" data-dms-requests-count>—</span></div>
      <div class="dms-card-body" data-dms-requests-list><div class="dms-empty-hint">Loading…</div></div>
    </div>
  </div>

  <div class="dms-sharing-panel" data-dms-sharing-panel="confidential">
    <div class="dms-page-card">
      <div class="dms-card-header"><h3>Confidential Documents</h3><span class="dms-badge dms-badge-danger" data-dms-confidential-count>—</span></div>
      <div class="dms-table-wrap">
        <table class="dms-table dms-table-stack">
          <thead><tr><th>Document</th><th>Module</th><th>Classification / Policy</th><th>Owner</th><th>Access Rules</th></tr></thead>
          <tbody data-dms-confidential-tbody><tr><td colspan="5" class="dms-empty-hint">Loading…</td></tr></tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="dms-modal-backdrop" data-dms-share-modal>
    <div class="dms-modal" role="dialog" aria-label="Share document">
      <div class="dms-modal-header"><h3>Share Document</h3><button type="button" class="dms-btn dms-btn-icon dms-btn-ghost" data-dms-modal-close>&times;</button></div>
      <div class="dms-modal-body">
        <form data-dms-share-form>
          <div class="dms-form-grid">
            <div class="dms-form-full">
              <label class="dms-label">Document</label>
              <select class="dms-select" name="document_id" data-dms-share-field="document_id" required>
                <option value="">Select document…</option>
              </select>
            </div>
            <div class="dms-security-hint" data-dms-share-security-hint hidden></div>
            <div>
              <label class="dms-label">Share Type</label>
              <select class="dms-select" name="share_type" data-dms-share-field="share_type">
                <option value="internal">Internal</option>
                <option value="external">External</option>
              </select>
            </div>
            <div>
              <label class="dms-label">Permission</label>
              <select class="dms-select" name="permission" data-dms-share-field="permission"></select>
            </div>
            <div class="dms-form-full">
              <label class="dms-label">Shared With (user, email, or group)</label>
              <input type="text" class="dms-input" name="shared_with" data-dms-share-field="shared_with" placeholder="Name or email" required>
            </div>
            <div>
              <label class="dms-label">Expiry</label>
              <select class="dms-select" name="expiry" data-dms-share-field="expiry"></select>
            </div>
            <div>
              <label class="dms-label">Share Password</label>
              <input type="password" class="dms-input" name="password" data-dms-share-field="password" placeholder="Required for confidential/restricted">
            </div>
            <div>
              <label class="dms-label">OTP Required</label>
              <select class="dms-select" name="otp_required" data-dms-share-field="otp_required"><option value="0">Auto by policy</option><option value="1">Yes</option></select>
            </div>
            <div>
              <label class="dms-label">Allow Download</label>
              <select class="dms-select" name="allow_download" data-dms-share-field="allow_download"><option value="0">No</option><option value="1">Yes</option></select>
            </div>
            <div>
              <label class="dms-label">Max Views</label>
              <input type="number" min="1" class="dms-input" name="max_views" data-dms-share-field="max_views" placeholder="Policy default">
            </div>
            <div>
              <label class="dms-label">Max Downloads</label>
              <input type="number" min="0" class="dms-input" name="max_downloads" data-dms-share-field="max_downloads" placeholder="Policy default">
            </div>
            <div class="dms-form-full">
              <label class="dms-label">Access Reason / Message</label>
              <textarea class="dms-textarea" name="message" data-dms-share-field="message" rows="2" placeholder="Add reason for confidential/restricted access, or a normal share note…"></textarea>
            </div>
          </div>
        </form>
      </div>
      <div class="dms-modal-footer">
        <button type="button" class="dms-btn dms-btn-ghost" data-dms-modal-close>Cancel</button>
        <button type="button" class="dms-btn dms-btn-primary" data-dms-submit-share>Share</button>
      </div>
    </div>
  </div>
</section>

<script>
(function () {
  'use strict';
  var page = document.querySelector('.dms-sharing-page');
  if (!page) return;

  var state = { sharing: null };

  function esc(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function badgePerm(p) {
    var s = String(p || '').toLowerCase();
    if (s === 'admin' || s === 'approve') return 'dms-badge-warning';
    if (s === 'edit') return 'dms-badge-info';
    return 'dms-badge-muted';
  }

  function renderInternal(data) {
    var tbody = page.querySelector('[data-dms-internal-tbody]');
    var count = page.querySelector('[data-dms-internal-count]');
    var shares = (data && data.shares) ? data.shares : [];
    if (count) count.textContent = String(data.total || shares.length);
    if (!tbody) return;
    if (!shares.length) { tbody.innerHTML = '<tr><td colspan="6" class="dms-empty-hint">No internal shares</td></tr>'; return; }
    tbody.innerHTML = shares.map(function (s) {
      return '<tr data-share-id="' + esc(s.id) + '"><td data-label="Document">' + esc(s.document_title || s.title) + '</td><td data-label="Shared With">' + esc(s.shared_with_name) + '</td><td data-label="Permission"><span class="dms-badge ' + badgePerm(s.permission) + '">' + esc(s.permission) + '</span></td><td data-label="Shared By">' + esc(s.shared_by_name || '—') + '</td><td data-label="Expires">' + esc(s.expires_at || 'Never') + '</td><td data-label="Actions"><button type="button" class="dms-btn dms-btn-sm" data-dms-edit-permission data-share-id="' + esc(s.id) + '" data-permission="' + esc(s.permission) + '">Edit</button> <button type="button" class="dms-btn dms-btn-sm dms-btn-danger" data-dms-revoke-share data-share-id="' + esc(s.id) + '">Revoke</button></td></tr>';
    }).join('');
  }

  function renderExternal(data) {
    var tbody = page.querySelector('[data-dms-external-tbody]');
    var count = page.querySelector('[data-dms-external-count]');
    var shares = (data && data.shares) ? data.shares : [];
    if (count) count.textContent = String(data.total || shares.length);
    if (!tbody) return;
    if (!shares.length) { tbody.innerHTML = '<tr><td colspan="6" class="dms-empty-hint">No external shares</td></tr>'; return; }
    tbody.innerHTML = shares.map(function (s) {
      return '<tr data-share-id="' + esc(s.id) + '"><td data-label="Document">' + esc(s.document_title || s.title) + '</td><td data-label="Recipient">' + esc(s.shared_with_name || s.recipient_email) + '</td><td data-label="Permission"><span class="dms-badge ' + badgePerm(s.permission) + '">' + esc(s.permission) + '</span></td><td data-label="Link">' + esc(s.access_code || (s.share_link ? 'Active' : '—')) + '</td><td data-label="Expires">' + esc(s.expires_at || '—') + '</td><td data-label="Actions"><button type="button" class="dms-btn dms-btn-sm" data-dms-copy-link data-share-id="' + esc(s.id) + '" data-share-token="' + esc(s.access_code || '') + '">Copy Link</button> <button type="button" class="dms-btn dms-btn-sm dms-btn-danger" data-dms-revoke-share data-share-id="' + esc(s.id) + '">Revoke</button></td></tr>';
    }).join('');
  }

  function renderConfidential(data) {
    var tbody = page.querySelector('[data-dms-confidential-tbody]');
    var count = page.querySelector('[data-dms-confidential-count]');
    var docs = (data && data.documents) ? data.documents : [];
    if (count) count.textContent = String(data.total || docs.length);
    if (!tbody) return;
    if (!docs.length) { tbody.innerHTML = '<tr><td colspan="5" class="dms-empty-hint">No confidential documents</td></tr>'; return; }
    tbody.innerHTML = docs.map(function (d) {
      var security = String(d.security_level || d.confidentiality || '').toLowerCase();
      var badge = security === 'restricted' ? 'dms-badge-danger' : 'dms-badge-warning';
      var policy = d.policy ? '<span class="dms-muted-line">Policy: ' + esc(d.policy) + '</span>' : '';
      var rules = 'Download: ' + (Number(d.download_allowed) ? 'Allowed' : 'Blocked') + '<span class="dms-muted-line">External Share: ' + (Number(d.external_share_allowed) ? 'Allowed' : 'Blocked') + ' · Watermark: ' + (Number(d.watermark_required) ? 'Yes' : 'No') + '</span>';
      return '<tr><td data-label="Document">' + esc(d.title) + '</td><td data-label="Module">' + esc(d.module) + '</td><td data-label="Classification"><span class="dms-badge ' + badge + '">' + esc(d.confidentiality || d.security_level || 'Confidential') + '</span>' + policy + '</td><td data-label="Owner">' + esc(d.owner || '—') + '</td><td data-label="Access Rules">' + rules + '</td></tr>';
    }).join('');
  }

  function renderRequests(data) {
    var list = page.querySelector('[data-dms-requests-list]');
    var count = page.querySelector('[data-dms-requests-count]');
    var requests = (data && data.requests) ? data.requests : [];
    if (count) count.textContent = String(data.total || requests.length);
    if (!list) return;
    if (!requests.length) { list.innerHTML = '<div class="dms-empty-hint">No pending requests</div>'; return; }
    list.innerHTML = requests.map(function (r) {
      return '<div class="dms-request-item"><div><strong>' + esc(r.requester_name || r.requester) + '</strong><br><span class="dms-text-xs dms-text-muted">' + esc(r.document_title || r.title) + ' · ' + esc(r.requested_permission || r.permission) + '</span></div><div class="dms-request-actions"><button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-request-action="approve" data-request-id="' + esc(r.id) + '">Approve</button><button type="button" class="dms-btn dms-btn-sm dms-btn-danger" data-dms-request-action="deny" data-request-id="' + esc(r.id) + '">Deny</button></div></div>';
    }).join('');
  }

  function fillShareFormOptions(sharing) {
    var perm = page.querySelector('[data-dms-share-field="permission"]');
    var exp = page.querySelector('[data-dms-share-field="expiry"]');
    var docSelect = page.querySelector('[data-dms-share-field="document_id"]');
    var levels = (sharing && sharing.permission_levels) ? sharing.permission_levels : ['Viewer', 'Commenter', 'Editor', 'Manager'];
    var expiries = (sharing && sharing.expiry_options) ? sharing.expiry_options : ['7 days', '30 days', 'No expiry'];
    if (perm) {
      perm.innerHTML = levels.map(function (l) {
        var label = String(l).toLowerCase() === 'viewer' ? l + ' (view only — no download/edit)' : l;
        return '<option value="' + esc(l) + '">' + esc(label) + '</option>';
      }).join('');
      perm.addEventListener('change', syncViewerDownloadLock);
      syncViewerDownloadLock();
    }
    if (exp) exp.innerHTML = expiries.map(function (l) { return '<option value="' + esc(l) + '">' + esc(l) + '</option>'; }).join('');
  }

  // Viewer shares are strictly view-only, so download cannot be granted alongside them.
  function syncViewerDownloadLock() {
    var perm = page.querySelector('[data-dms-share-field="permission"]');
    var dl = page.querySelector('[data-dms-share-field="allow_download"]');
    if (!perm || !dl) return;
    var isViewer = String(perm.value || '').toLowerCase() === 'viewer' || String(perm.value || '').toLowerCase() === 'view';
    if (isViewer) {
      dl.value = '0';
      dl.disabled = true;
      dl.title = 'Viewer shares are view only';
    } else {
      dl.disabled = false;
      dl.title = '';
    }
  }

  function fillDocumentPicker(documents) {
    var docSelect = page.querySelector('[data-dms-share-field="document_id"]');
    if (!docSelect) return;
    var docs = (documents && documents.documents) ? documents.documents : (Array.isArray(documents) ? documents : []);
    var opts = '<option value="">Select document…</option>' + docs.map(function (d) {
      var security = String(d.security_level || d.confidentiality || '').toLowerCase();
      var sensitive = security === 'restricted' || security === 'confidential' || String(d.document_scope || '').toLowerCase() === 'confidential';
      var label = (sensitive ? '🔒 ' : '') + (d.document_no ? d.document_no + ' · ' : '') + (d.title || 'Document') + (d.module ? ' (' + d.module + ')' : '');
      return '<option value="' + esc(String(d.id)) + '" data-security="' + esc(security) + '" data-scope="' + esc(d.document_scope || '') + '" data-external="' + esc(String(d.is_external_share_allowed === undefined ? 1 : d.is_external_share_allowed)) + '" data-download="' + esc(String(d.is_download_allowed === undefined ? 1 : d.is_download_allowed)) + '" data-policy="' + esc(d.restricted_access_policy || '') + '">' + esc(label) + '</option>';
    }).join('');
    docSelect.innerHTML = opts;
    var preselect = sessionStorage.getItem('dms_share_doc_id');
    if (preselect) {
      docSelect.value = preselect;
      sessionStorage.removeItem('dms_share_doc_id');
    }
    updateShareSecurityHint();
  }

  function updateShareSecurityHint() {
    var docSelect = page.querySelector('[data-dms-share-field="document_id"]');
    var typeSelect = page.querySelector('[data-dms-share-field="share_type"]');
    var hint = page.querySelector('[data-dms-share-security-hint]');
    if (!docSelect || !hint) return;
    var option = docSelect.options[docSelect.selectedIndex];
    if (!option || !option.value) { hint.hidden = true; return; }
    var security = String(option.getAttribute('data-security') || '').toLowerCase();
    var scope = String(option.getAttribute('data-scope') || '').toLowerCase();
    var externalAllowed = String(option.getAttribute('data-external') || '1') === '1';
    var downloadAllowed = String(option.getAttribute('data-download') || '1') === '1';
    var policy = option.getAttribute('data-policy') || '';
    var sensitive = security === 'restricted' || security === 'confidential' || scope === 'confidential';
    if (!sensitive) { hint.hidden = true; return; }
    hint.hidden = false;
    hint.innerHTML = '<strong>Restricted sharing control active.</strong><span class="dms-muted-line">Policy: ' + esc(policy || security || 'confidential') + ' · External Share: ' + (externalAllowed ? 'Allowed' : 'Blocked') + ' · Download: ' + (downloadAllowed ? 'Allowed' : 'Blocked') + '</span><span class="dms-muted-line">Enter an access reason before sharing this document.</span>';
    if (typeSelect && !externalAllowed && typeSelect.value === 'external') typeSelect.value = 'internal';
  }

  function openShareModal() {
    var modal = page.querySelector('[data-dms-share-modal]');
    if (modal) { modal.classList.add('is-open'); document.body.style.overflow = 'hidden'; }
  }

  function loadData() {
    if (!window.DMS || !window.DMS.apiFetch) return;
    window.DMS.apiFetch('sharing-access/data')
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Failed to load sharing data');
        var d = res.data || {};
        state.sharing = d.sharing || d;
        renderInternal(d.internal);
        renderExternal(d.external);
        renderRequests(d.access_requests);
        renderConfidential(d.confidential);
        fillShareFormOptions(state.sharing);
        fillDocumentPicker(d.documents);
      })
      .catch(function (err) {
        if (window.DMS) window.DMS.showToast(err.message || 'Sharing data unavailable', 'warning');
      });
  }

  function submitShare() {
    if (!window.DMS || !window.DMS.apiFetch) return;
    var body = {};
    page.querySelectorAll('[data-dms-share-field]').forEach(function (el) {
      body[el.getAttribute('name') || el.getAttribute('data-dms-share-field')] = el.value;
    });
    if (!body.shared_with) body.shared_with_name = body.shared_with;
    else body.shared_with_name = body.shared_with;
    window.DMS.apiFetch('sharing-access/share', { method: 'POST', body: body })
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Share failed');
        if (window.DMS) {
          window.DMS.showToast((res.data && res.data.message) || 'Share created', 'success');
          window.DMS.closeModal(page.querySelector('[data-dms-share-modal]'));
        }
        loadData();
      })
      .catch(function (err) {
        if (window.DMS) window.DMS.showToast(err.message || 'Share failed', 'danger');
      });
  }

  function updatePermission(shareId, currentPerm) {
    if (!window.DMS || !window.DMS.apiFetch) return;
    var levels = (state.sharing && state.sharing.permission_levels) ? state.sharing.permission_levels : ['Viewer', 'Commenter', 'Editor', 'Manager'];
    var idx = levels.indexOf(currentPerm);
    var next = levels[(idx + 1) % levels.length];
    window.DMS.apiFetch('sharing-access/permission', { method: 'POST', body: { share_id: shareId, permission: next } })
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Update failed');
        if (window.DMS) window.DMS.showToast('Permission updated to ' + next, 'success');
        loadData();
      })
      .catch(function (err) {
        if (window.DMS) window.DMS.showToast(err.message || 'Permission update failed', 'danger');
      });
  }

  function handleRequest(action, requestId) {
    if (!window.DMS || !window.DMS.apiFetch) return;
    var path = action === 'approve' ? 'sharing-access/approve-access-request' : 'sharing-access/reject-access-request';
    window.DMS.apiFetch(path, { method: 'POST', body: { request_id: requestId } })
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Request action failed');
        if (window.DMS) window.DMS.showToast('Request ' + action + 'd', 'success');
        loadData();
      })
      .catch(function (err) {
        if (window.DMS) window.DMS.showToast(err.message || 'Request action failed', 'danger');
      });
  }

  function revokeShare(shareId) {
    if (!window.DMS || !window.DMS.apiFetch) return;
    window.DMS.apiFetch('sharing-access/revoke-share', { method: 'POST', body: { share_id: shareId } })
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Revoke failed');
        if (window.DMS) window.DMS.showToast('Share revoked', 'success');
        loadData();
      })
      .catch(function (err) {
        if (window.DMS) window.DMS.showToast(err.message || 'Revoke failed', 'danger');
      });
  }

  function copyShareLink(shareId, token) {
    if (!window.DMS || !window.DMS.apiFetch) return;
    window.DMS.apiFetch('sharing-access/copy-share-link', { method: 'POST', body: { share_id: shareId, share_token: token } })
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Copy failed');
        var link = (res.data && res.data.share_link) ? res.data.share_link : '';
        if (link && navigator.clipboard) navigator.clipboard.writeText(link);
        if (window.DMS) window.DMS.showToast('Share link copied', 'success');
      })
      .catch(function (err) {
        if (window.DMS) window.DMS.showToast(err.message || 'Copy failed', 'danger');
      });
  }

  var shareForm = page.querySelector('[data-dms-share-form]');
  if (shareForm) shareForm.addEventListener('submit', function (e) { e.preventDefault(); submitShare(); });

  page.addEventListener('change', function (e) {
    if (e.target && (e.target.matches('[data-dms-share-field="document_id"]') || e.target.matches('[data-dms-share-field="share_type"]'))) {
      updateShareSecurityHint();
    }
  });

  page.addEventListener('click', function (e) {
    var tab = e.target.closest('[data-dms-sharing-tab]');
    if (tab) {
      var name = tab.getAttribute('data-dms-sharing-tab');
      page.querySelectorAll('[data-dms-sharing-tab]').forEach(function (t) { t.classList.toggle('is-active', t === tab); });
      page.querySelectorAll('[data-dms-sharing-panel]').forEach(function (p) { p.classList.toggle('is-active', p.getAttribute('data-dms-sharing-panel') === name); });
      return;
    }
    if (e.target.closest('[data-dms-open-share-modal]')) { openShareModal(); return; }
    if (e.target.closest('[data-dms-submit-share]')) { submitShare(); return; }
    var editPerm = e.target.closest('[data-dms-edit-permission]');
    if (editPerm) { updatePermission(editPerm.getAttribute('data-share-id'), editPerm.getAttribute('data-permission')); return; }
    var revokeBtn = e.target.closest('[data-dms-revoke-share]');
    if (revokeBtn) { revokeShare(revokeBtn.getAttribute('data-share-id')); return; }
    var copyBtn = e.target.closest('[data-dms-copy-link]');
    if (copyBtn) { copyShareLink(copyBtn.getAttribute('data-share-id'), copyBtn.getAttribute('data-share-token')); return; }
    var reqAction = e.target.closest('[data-dms-request-action]');
    if (reqAction) { handleRequest(reqAction.getAttribute('data-dms-request-action') === 'deny' ? 'reject' : 'approve', reqAction.getAttribute('data-request-id')); }
  });

  function init() { loadData(); }
  document.addEventListener('dms:page-loaded', function (ev) {
    if (ev.detail && ev.detail.page === 'sharing-access') init();
  });
  init();
})();
</script>
