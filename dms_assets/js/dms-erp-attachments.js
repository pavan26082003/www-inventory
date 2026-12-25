/* DMS ERP Attachment Panel — embeddable in HRMS/Finance/Procurement/Inventory/AMSERP */
(function (window, document) {
  'use strict';

  function esc(value) {
    return String(value || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function normalizeBase(base) {
    base = String(base || '/dms/');
    return base.charAt(base.length - 1) === '/' ? base : base + '/';
  }

  function requestJson(base, path, opts) {
    opts = opts || {};
    var url = normalizeBase(base) + path.replace(/^\//, '');
    var headers = opts.headers || {};
    if (opts.method && opts.method.toUpperCase() !== 'GET' && !(opts.body instanceof FormData)) {
      headers['Content-Type'] = 'application/json';
      opts.body = typeof opts.body === 'string' ? opts.body : JSON.stringify(opts.body || {});
    }
    opts.headers = headers;
    return fetch(url, opts).then(function (res) {
      return res.json().catch(function () { return {}; }).then(function (json) {
        if (!res.ok || json.success === false) {
          throw new Error(json.message || ('DMS request failed: HTTP ' + res.status));
        }
        return json.data || json;
      });
    });
  }

  function chip(value, type) {
    return '<span class="dms-erp-chip dms-erp-chip--' + esc(type || 'default') + '">' + esc(value || '—') + '</span>';
  }

  function buildContext(el) {
    return {
      module_name: el.getAttribute('data-module-name') || el.getAttribute('data-module') || '',
      record_type: el.getAttribute('data-record-type') || 'ERP Record',
      record_id: el.getAttribute('data-record-id') || el.getAttribute('data-record-no') || '',
      record_no: el.getAttribute('data-record-no') || el.getAttribute('data-record-id') || '',
      record_title: el.getAttribute('data-record-title') || ''
    };
  }

  function panelPath(context) {
    return 'erp/attachments/panel-data?' + new URLSearchParams({
      module: context.module_name,
      record_type: context.record_type,
      record_id: context.record_id,
      record_no: context.record_no,
      record_title: context.record_title || context.record_no
    }).toString();
  }

  function renderLoading(el) {
    el.innerHTML = '<section class="dms-erp-panel"><div class="dms-erp-loading"><span class="dms-erp-spinner"></span><span>Loading DMS attachments…</span></div></section>';
  }

  function renderError(el, message) {
    el.innerHTML = '<section class="dms-erp-panel dms-erp-panel--error"><strong>DMS unavailable</strong><p>' + esc(message || 'Unable to load attachments.') + '</p></section>';
  }

  function renderChecklist(items) {
    if (!items || !items.length) return '<div class="dms-erp-empty">No required document rules configured.</div>';
    return items.map(function (item) {
      var status = item.status || 'optional';
      return '<div class="dms-erp-check-item">'
        + '<span class="dms-erp-check-dot is-' + esc(status) + '"></span>'
        + '<span class="dms-erp-check-body"><strong>' + esc(item.document_label || item.document_type) + '</strong><small>' + (item.is_required ? 'Required' : 'Optional') + '</small></span>'
        + chip(status, status)
        + '</div>';
    }).join('');
  }

  function renderDocuments(items, base) {
    if (!items || !items.length) return '<div class="dms-erp-empty">No documents attached yet.</div>';
    return items.map(function (doc) {
      var preview = doc.preview_url ? normalizeBase(base) + doc.preview_url : '';
      var download = doc.download_url ? normalizeBase(base) + doc.download_url : '';
      return '<article class="dms-erp-doc">'
        + '<div class="dms-erp-doc-main">'
        + '<strong>' + esc(doc.title || doc.file_name || 'Document') + '</strong>'
        + '<span>' + esc(doc.document_type || 'Document') + ' · ' + esc(doc.document_no || ('#' + doc.document_id)) + '</span>'
        + '<div class="dms-erp-doc-tags">' + chip(doc.lifecycle_status || doc.status || 'active', 'status') + chip(doc.security_level || 'internal', 'security') + '</div>'
        + '</div>'
        + '<div class="dms-erp-doc-actions">'
        + (preview ? '<a class="dms-erp-btn dms-erp-btn--ghost" target="_blank" rel="noopener" href="' + esc(preview) + '">View</a>' : '')
        + (download ? '<a class="dms-erp-btn dms-erp-btn--ghost" href="' + esc(download) + '">Download</a>' : '')
        + '</div>'
        + '</article>';
    }).join('');
  }

  function renderPanel(el, data) {
    data = data || {};
    var base = normalizeBase(el.getAttribute('data-dms-api-base') || '/dms/');
    var ctx = data.context || buildContext(el);
    var comp = data.completeness || {};
    var linked = data.linked_documents || [];
    var required = data.required_documents || [];

    el.innerHTML = '<section class="dms-erp-panel">'
      + '<header class="dms-erp-head">'
      + '<div><h3>DMS Attachments</h3><p>' + esc(ctx.module_name) + ' · ' + esc(ctx.record_type) + ' · ' + esc(ctx.record_no) + '</p></div>'
      + '<div class="dms-erp-score"><strong>' + esc(comp.score || 0) + '%</strong><span>Complete</span></div>'
      + '</header>'
      + '<div class="dms-erp-metrics">'
      + '<div><strong>' + esc(data.linked_count || linked.length || 0) + '</strong><span>Attached</span></div>'
      + '<div><strong>' + esc(comp.missing || 0) + '</strong><span>Missing</span></div>'
      + '<div><strong>' + esc(data.pending_approval || 0) + '</strong><span>Approval</span></div>'
      + '<div><strong>' + esc(data.pending_signature || 0) + '</strong><span>E-Sign</span></div>'
      + '</div>'
      + '<div class="dms-erp-actions">'
      + '<button type="button" class="dms-erp-btn dms-erp-btn--primary" data-dms-erp-action="upload">Attach Document</button>'
      + '<button type="button" class="dms-erp-btn dms-erp-btn--ghost" data-dms-erp-action="refresh">Refresh</button>'
      + '</div>'
      + '<div class="dms-erp-grid">'
      + '<div><h4>Required checklist</h4>' + renderChecklist(required) + '</div>'
      + '<div><h4>Attached documents</h4>' + renderDocuments(linked, base) + '</div>'
      + '</div>'
      + '</section>';

    el.__dmsPanelData = data;
  }

  function openUpload(el) {
    var data = el.__dmsPanelData || {};
    var ctx = data.context || buildContext(el);
    var defaults = data.upload_defaults || {};
    var shellUrl = el.getAttribute('data-dms-shell-url') || normalizeBase(el.getAttribute('data-dms-api-base') || '/dms/');
    var uploadContext = {
      module_name: ctx.module_name,
      record_type: ctx.record_type,
      record_id: ctx.record_id || ctx.record_no,
      record_no: ctx.record_no,
      record_title: ctx.record_title || ctx.record_no,
      document_type: defaults.document_type || '',
      source_type: 'erp'
    };
    try {
      window.sessionStorage.setItem('dms_upload_context', JSON.stringify(uploadContext));
    } catch (e) {}
    window.open(normalizeBase(shellUrl) + '#upload-center', '_blank', 'noopener');
  }

  function loadPanel(el) {
    var base = normalizeBase(el.getAttribute('data-dms-api-base') || '/dms/');
    var ctx = buildContext(el);
    renderLoading(el);
    requestJson(base, panelPath(ctx)).then(function (data) {
      if (data && data.data) data = data.data;
      renderPanel(el, data);
    }).catch(function (err) {
      renderError(el, err.message);
    });
  }

  function bindPanel(el) {
    if (!el || el.__dmsErpPanelBound) return;
    el.__dmsErpPanelBound = true;
    el.addEventListener('click', function (event) {
      var actionEl = event.target.closest('[data-dms-erp-action]');
      if (!actionEl) return;
      var action = actionEl.getAttribute('data-dms-erp-action');
      if (action === 'refresh') loadPanel(el);
      if (action === 'upload') openUpload(el);
    });
    loadPanel(el);
  }

  function init() {
    document.querySelectorAll('[data-dms-erp-attachments]').forEach(bindPanel);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();

  window.DmsErpAttachments = { init: init, reload: loadPanel };
})(window, document);
