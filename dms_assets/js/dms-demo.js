/* DMS Navigator UI — interactions (demo + database hybrid) */
(function (window, document) {
  'use strict';

  window.DMSDemo = window.DMSDemo || {};

  var STORAGE_ACCENT = 'dms_accent_preset';
  var STORAGE_FILTERS = 'dms_page_filters';
  var docRegistry = {};

  function esc(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function toast(msg, type) {
    if (window.DMS && window.DMS.showToast) window.DMS.showToast(msg, type || 'info');
  }

  function apiFetch(path, opts) {
    if (window.DMS && window.DMS.apiFetch) return window.DMS.apiFetch(path, opts);
    return Promise.reject(new Error('DMS API unavailable'));
  }

  function buildApiUrl(path) {
    if (window.DMS && window.DMS.buildApiUrl) return window.DMS.buildApiUrl(path);
    return '/index.php/dms/' + String(path || '').replace(/^\/+/, '');
  }

  function syncRegistry(docs) {
    docRegistry = {};
    (docs || window.DMS_DEMO_DOCS || []).forEach(function (d) {
      var id = String(d.id || '');
      var no = String(d.document_no || '');
      if (id) docRegistry[id] = d;
      if (no && no !== id) docRegistry[no] = d;
      if (d.db_id) docRegistry[String(d.db_id)] = d;
    });
  }

  function findDoc(id) {
    if (!id) return null;
    id = String(id);
    if (docRegistry[id]) return docRegistry[id];
    var docs = window.DMS_DEMO_DOCS || [];
    for (var i = 0; i < docs.length; i++) {
      if (String(docs[i].id) === id || String(docs[i].document_no) === id || String(docs[i].db_id) === id) {
        return docs[i];
      }
    }
    return null;
  }

  function resolveDocId(el) {
    if (!el) return '';
    return el.getAttribute('data-doc-id')
      || (el.closest('[data-dms-doc-row]') && el.closest('[data-dms-doc-row]').getAttribute('data-doc-id'))
      || (el.closest('[data-dms-share-row]') && el.closest('[data-dms-share-row]').getAttribute('data-doc-id'))
      || '';
  }

  function chipHtml(value) {
    var v = esc(value || '—');
    var cls = 'dms-chip';
    var lower = String(value || '').toLowerCase();
    if (lower.indexOf('approv') !== -1 || lower === 'published' || lower === 'active') cls += ' dms-chip--approved';
    else if (lower.indexOf('pending') !== -1 || lower.indexOf('review') !== -1 || lower.indexOf('expiring') !== -1) cls += ' dms-chip--pending';
    else if (lower.indexOf('reject') !== -1 || lower === 'expired') cls += ' dms-chip--rejected';
    else if (lower === 'draft') cls += ' dms-chip--draft';
    return '<span class="' + cls + '">' + v + '</span>';
  }

  function resolveDbDocumentId(doc) {
    if (!doc) return 0;
    var dbId = parseInt(doc.db_id, 10);
    if (dbId > 0) return dbId;
    if ((doc.source === 'database' || doc.is_demo === false) && /^\d+$/.test(String(doc.id || ''))) {
      return parseInt(doc.id, 10);
    }
    return 0;
  }

  // Per-document capability flags from the server. Explicit 0/false always denies.
  // Missing flags stay allowed only for demo/legacy payloads that never send caps.
  function docAllows(doc, key) {
    if (!doc) return false;
    if (doc[key] === undefined || doc[key] === null || doc[key] === '') {
      return !(doc.source === 'database' || doc.db_id || doc.capabilities_loaded);
    }
    return !!Number(doc[key]) || doc[key] === true;
  }

  function documentViewUrl(doc) {
    var dbId = resolveDbDocumentId(doc);
    if (dbId > 0 && doc.has_file !== false) {
      return buildApiUrl('document-vault/view/' + dbId);
    }
    return '';
  }

  function docHasPreviewFile(doc, previewData) {
    previewData = previewData || {};
    var mode = String(previewData.preview_mode || '').toLowerCase();
    if (mode === 'text' && previewData.content_text) return true;
    if (previewData.has_file === false || mode === 'missing') {
      return false;
    }
    if (previewData.has_file === true) {
      return true;
    }
    return doc && doc.has_file === true;
  }

  function mergePreviewPayload(doc, apiPreview) {
    apiPreview = apiPreview || {};
    doc = doc || {};
    var hasFile = docHasPreviewFile(doc, apiPreview);
    var hasTextOnlyPreview = String(apiPreview.preview_mode || '').toLowerCase() === 'text' && !!apiPreview.content_text;
    var url = hasFile && !hasTextOnlyPreview ? (apiPreview.preview_url || apiPreview.view_url || documentViewUrl(doc)) : '';
    var mergedCaps = Object.assign({}, doc, apiPreview);
    var canDownload = docAllows(mergedCaps, 'can_download');
    var canEdit = docAllows(mergedCaps, 'can_edit');
    var canShare = docAllows(mergedCaps, 'can_share');
    var canUploadVersion = docAllows(mergedCaps, 'can_upload_version') || canEdit;
    var canDelete = docAllows(mergedCaps, 'can_delete');
    var canArchive = docAllows(mergedCaps, 'can_archive');
    return {
      can_download: canDownload,
      can_edit: canEdit,
      can_share: canShare,
      can_upload_version: canUploadVersion,
      can_delete: canDelete,
      can_archive: canArchive,
      capabilities_loaded: true,
      view_only: !canDownload,
      view_url: apiPreview.view_url || url,
      preview_url: url || apiPreview.preview_url || '',
      download_url: canDownload ? (apiPreview.download_url || doc.download_url || '') : '',
      mime_type: apiPreview.mime_type || doc.preview_mime_type || doc.mime_type || doc.file_type || '',
      file_name: apiPreview.file_name || doc.file_name || doc.title || 'Document',
      content_text: apiPreview.content_text || doc.text_preview_excerpt || doc.ocr_text_excerpt || '',
      content_fields: apiPreview.content_fields || [],
      has_file: hasFile,
      preview_mode: hasFile ? (apiPreview.preview_mode || doc.preview_mode || '') : (hasTextOnlyPreview ? 'text' : 'missing'),
      preview_status: apiPreview.preview_status || doc.preview_status || '',
      fallback_message: apiPreview.fallback_message || doc.preview_error_message || '',
      office_preview_placeholder: apiPreview.office_preview_placeholder || '',
      is_generated: apiPreview.is_generated || doc.is_generated || 0,
      template_key: apiPreview.template_key || doc.template_key || '',
      generated_preview_status: apiPreview.generated_preview_status || doc.generated_preview_status || '',
      preview_label: apiPreview.preview_label || (doc.is_generated ? 'Generated HTML Preview' : 'Document Preview'),
      watermark_required: apiPreview.watermark_required || doc.watermark_required || 0,
      restricted_notice: apiPreview.restricted_notice || '',
      file_size_bytes: apiPreview.file_size_bytes || doc.preview_file_size_bytes || 0,
      hash_sha256: apiPreview.hash_sha256 || doc.preview_hash_sha256 || ''
    };
  }

  function pdfViewerSrc(url, viewOnly) {
    if (!url) return '';
    // View-only documents hide the browser PDF toolbar (download/print/annotate).
    var hash = viewOnly
      ? 'toolbar=0&navpanes=0&scrollbar=1&statusbar=0&view=FitH'
      : 'toolbar=1&navpanes=1&scrollbar=1&view=FitH';
    var src = url + (url.indexOf('?') === -1 ? '?' : '&') + 'embed=1';
    return src.indexOf('#') === -1 ? src + '#' + hash : src + '&' + hash;
  }

  function isPdfPreview(mime, fileName, previewMode) {
    if (String(previewMode || '').toLowerCase() === 'pdf') return true;
    mime = String(mime || '').toLowerCase();
    fileName = String(fileName || '').toLowerCase();
    return mime.indexOf('pdf') !== -1 || /\.pdf(\?|#|$)/i.test(fileName);
  }

  function previewInfoRows(previewData) {
    var rows = [];
    if (previewData.preview_status) rows.push(['Preview Status', previewData.preview_status]);
    if (previewData.mime_type) rows.push(['MIME', previewData.mime_type]);
    if (previewData.file_size_bytes) rows.push(['Size', Math.round(Number(previewData.file_size_bytes) / 1024) + ' KB']);
    if (previewData.hash_sha256) rows.push(['SHA-256', String(previewData.hash_sha256).slice(0, 18) + '…']);
    return rows.length ? '<dl class="dms-preview-facts">' + rows.map(function (r) { return '<div><dt>' + esc(r[0]) + '</dt><dd>' + esc(r[1]) + '</dd></div>'; }).join('') + '</dl>' : '';
  }

  function previewUnsupportedCard(title, message, previewData) {
    var openUrl = previewData.view_url || previewData.preview_url || '';
    var downloadUrl = previewData.view_only ? '' : (previewData.download_url || '');
    return '<div class="dms-viewer-empty dms-viewer-empty--rich">'
      + '<strong>' + esc(title || 'Preview unavailable') + '</strong>'
      + '<span>' + esc(message || 'This file cannot be previewed inline. The document is still stored in DMS.') + '</span>'
      + previewInfoRows(previewData)
      + '<div class="dms-preview-actions">'
      + (openUrl ? '<a class="dms-btn dms-btn-sm dms-btn-primary" target="_blank" rel="noopener" href="' + esc(openUrl) + '">Open original</a>' : '')
      + (downloadUrl ? '<a class="dms-btn dms-btn-sm dms-btn-ghost" target="_blank" rel="noopener" href="' + esc(downloadUrl) + '">Download</a>' : '')
      + '</div></div>';
  }

  function contentFieldsHtml(fields) {
    fields = fields || [];
    if (!fields.length) return '';
    return '<div class="dms-preview-fields"><h4>Detected fields</h4><div>'
      + fields.slice(0, 20).map(function (f) {
        return '<p><strong>' + esc(f.label || 'Field') + '</strong><span>' + esc(f.value || '—') + '</span></p>';
      }).join('') + '</div></div>';
  }

  // Watermark identifies who opened a restricted copy, so leaked screenshots
  // remain traceable. Confidential docs stay marked even when download is allowed.
  function secureWatermarkText(previewData) {
    if (docAllows(previewData, 'can_download') && !previewData.watermark_required) return '';
    var ctx = ((window.DMS_SHELL_CONTEXT || {}).user) || {};
    var who = ctx.email || ctx.display_name || ctx.name || '';
    return who ? ('VIEW ONLY \u00b7 ' + who) : 'VIEW ONLY';
  }

  function previewStageHtml(doc, previewData) {
    previewData = mergePreviewPayload(doc, previewData || {});
    var url = previewData.preview_url || previewData.view_url || '';
    var mime = String(previewData.mime_type || doc.mime_type || doc.file_type || '').toLowerCase();
    if (mime === 'txt' || mime === 'text') mime = 'text/plain';
    var fileName = previewData.file_name || doc.file_name || doc.title || 'Document';
    var mode = String(previewData.preview_mode || '').toLowerCase();

    var generatedBanner = previewData.is_generated
      ? '<div class="dms-preview-banner"><strong>' + esc(previewData.preview_label || 'Generated HTML Preview') + '</strong><span class="dms-chip">' + esc(previewData.template_key || 'Template') + '</span></div>'
      : '';
    var secureBanner = previewData.restricted_notice
      ? '<div class="dms-preview-secure-banner">' + esc(previewData.restricted_notice) + '</div>'
      : '';
    var watermark = previewData.watermark_required ? '<div class="dms-preview-watermark">CONFIDENTIAL</div>' : '';

    if (mode === 'text' && previewData.content_text) {
      return generatedBanner + secureBanner + '<div class="dms-viewer-text-wrap"><pre class="dms-viewer-text">' + esc(previewData.content_text) + '</pre>' + contentFieldsHtml(previewData.content_fields) + '</div>' + watermark;
    }

    if (!previewData.has_file || !url) {
      return previewUnsupportedCard('No file attached', previewData.fallback_message || 'Upload a PDF, image, text file, or generated HTML document to preview it here.', previewData);
    }

    if (mode === 'office') {
      return previewUnsupportedCard('Office preview needs conversion', previewData.office_preview_placeholder || previewData.fallback_message || 'DOCX/XLSX/PPTX files need a converter before inline preview.', previewData);
    }

    if (mode === 'unsupported') {
      return previewUnsupportedCard('Unsupported preview format', previewData.fallback_message || 'This file type cannot be displayed inline.', previewData);
    }

    if (mime.indexOf('image/') === 0 || mode === 'image') {
      return generatedBanner + secureBanner + '<div class="dms-viewer-media"><img src="' + esc(url) + '" alt="' + esc(doc.title) + '" class="dms-viewer-image"></div>' + watermark;
    }
    if (mime.indexOf('video/') === 0 || mode === 'video') {
      return generatedBanner + secureBanner + '<div class="dms-viewer-media"><video class="dms-viewer-video" controls preload="metadata" playsinline src="' + esc(url) + '"></video></div>' + watermark;
    }
    if (mime.indexOf('audio/') === 0 || mode === 'audio') {
      return generatedBanner + secureBanner + '<div class="dms-viewer-media" style="padding:24px;"><audio class="dms-viewer-audio" controls preload="metadata" src="' + esc(url) + '"></audio></div>' + watermark;
    }
    if (mime.indexOf('text/') === 0 && previewData.content_text) {
      return generatedBanner + secureBanner + '<div class="dms-viewer-text-wrap"><pre class="dms-viewer-text">' + esc(previewData.content_text) + '</pre>' + contentFieldsHtml(previewData.content_fields) + '</div>' + watermark;
    }

    var isPdf = isPdfPreview(mime, fileName, previewData.preview_mode);
    if (isPdf && window.DMSSecurePdf) {
      // DMS-owned PDF renderer: the browser's native toolbar (download, print,
      // annotate) is never exposed, so restrictions stay under our control.
      var pdfCanDownload = docAllows(previewData, 'can_download');
      var esignStatus = String(doc.esign_status || previewData.esign_status || doc.version_status || '').toLowerCase();
      var isSigned = esignStatus === 'signed'
        || /_signed_/i.test(fileName)
        || !!doc.signed_at
        || !!previewData.signed_at;
      var signerName = doc.signer_name || previewData.signer_name || doc.owner || '';
      var signedAt = doc.signed_at || previewData.signed_at || '';
      return generatedBanner + secureBanner
        + '<div class="dms-preview-frame-wrap dms-preview-frame-wrap--secure">'
        + '<div data-dms-secure-pdf'
        + ' data-src="' + esc(url + (url.indexOf('?') === -1 ? '?' : '&') + 'embed=1') + '"'
        + ' data-download-url="' + esc(pdfCanDownload ? (previewData.download_url || '') : '') + '"'
        + ' data-file-name="' + esc(fileName) + '"'
        + ' data-can-download="' + (pdfCanDownload ? '1' : '0') + '"'
        + ' data-signed="' + (isSigned ? '1' : '0') + '"'
        + ' data-signer="' + esc(signerName) + '"'
        + ' data-signed-at="' + esc(signedAt) + '"'
        + ' data-watermark="' + esc(secureWatermarkText(previewData)) + '"></div>'
        + '</div>';
    }

    var iframeSrc = isPdf ? pdfViewerSrc(url, previewData.view_only) : url;
    var iframeClass = 'dms-viewer-iframe' + (isPdf ? ' dms-viewer-iframe--pdf' : '');
    var pdfFallback = isPdf ? '<div class="dms-preview-pdf-hint">PDF preview uses your browser viewer. If it stays blank, use Open in new tab.</div>' : '';
    return generatedBanner + secureBanner + '<div class="dms-preview-frame-wrap"><iframe src="' + esc(iframeSrc) + '" class="' + iframeClass + '" title="' + esc(fileName) + ' preview"></iframe>' + pdfFallback + watermark + '</div>';
  }

  var viewerState = { docId: '', doc: null, preview: null };

  function getViewerEl() {
    return document.getElementById('dmsFileViewer');
  }

  function fileTypeLabel(mime, fileName, previewMode) {
    if (isPdfPreview(mime, fileName, previewMode)) return 'PDF';
    mime = String(mime || '').toLowerCase();
    fileName = String(fileName || '').toLowerCase();
    var mode = String(previewMode || '').toLowerCase();
    if (mime.indexOf('html') !== -1 || /\.html?(\?|#|$)/i.test(fileName)) return 'HTML';
    if (mime.indexOf('image/') === 0 || mode === 'image') return 'IMG';
    if (mime.indexOf('video/') === 0 || mode === 'video') return 'VID';
    if (mime.indexOf('audio/') === 0 || mode === 'audio') return 'AUD';
    if (mime.indexOf('text/') === 0) return 'TXT';
    return 'DOC';
  }

  function collectViewerDocs() {
    var docs = [];
    var seen = {};
    document.querySelectorAll('[data-dms-doc-row]').forEach(function (row) {
      if (row.hidden || row.offsetParent === null) return;
      var id = row.getAttribute('data-doc-id');
      if (!id || seen[id]) return;
      var doc = findDoc(id);
      if (doc) {
        seen[id] = true;
        docs.push(doc);
      }
    });
    if (docs.length) return docs;
    return (window.DMS_DEMO_DOCS || []).filter(function (d) {
      return d && d.has_file !== false;
    });
  }

  function renderViewerList(docs, activeId) {
    var viewer = getViewerEl();
    if (!viewer) return;
    var list = viewer.querySelector('[data-dms-viewer-list]');
    var count = viewer.querySelector('[data-dms-viewer-count]');
    if (count) count.textContent = docs.length ? '(' + docs.length + ')' : '';
    if (!list) return;
    if (!docs.length) {
      list.innerHTML = '<div class="dms-viewer-list-empty">No documents in this list.</div>';
      return;
    }
    list.innerHTML = docs.map(function (doc) {
      var id = String(doc.id || '');
      var active = id === String(activeId || '') ? ' is-active' : '';
      var mime = doc.mime_type || doc.file_type || '';
      var label = fileTypeLabel(mime, doc.file_name || doc.title, doc.preview_mode);
      return '<button type="button" class="dms-viewer-list-item' + active + '" data-dms-viewer-doc-id="' + esc(id) + '" role="listitem">'
        + '<span class="dms-viewer-list-icon">' + esc(label) + '</span>'
        + '<span class="dms-viewer-list-body">'
        + '<span class="dms-viewer-list-title">' + esc(doc.title || 'Untitled') + '</span>'
        + '<span class="dms-viewer-list-meta">' + esc(doc.document_no || doc.id) + ' · ' + esc(doc.updated_at || doc.created_at || '—') + '</span>'
        + '</span></button>';
    }).join('');
  }

  function setViewerLoading() {
    var viewer = getViewerEl();
    var stage = viewer && viewer.querySelector('[data-dms-viewer-stage]');
    if (stage) {
      stage.innerHTML = '<div class="dms-viewer-loading"><span class="dms-viewer-spinner"></span><span>Loading preview…</span></div>';
    }
  }

  function updateViewerToolbar(doc, preview) {
    var viewer = getViewerEl();
    if (!viewer || !doc) return;
    preview = preview || mergePreviewPayload(doc, {});
    var title = viewer.querySelector('[data-dms-viewer-title]');
    var subtitle = viewer.querySelector('[data-dms-viewer-subtitle]');
    var typeIcon = viewer.querySelector('[data-dms-viewer-type-icon]');
    var toolbar = viewer.querySelector('[data-dms-viewer-toolbar]');
    var mime = preview.mime_type || doc.mime_type || doc.file_type || '';
    var fileName = preview.file_name || doc.file_name || doc.title || 'Document';
    var isPdf = preview.has_file && isPdfPreview(mime, fileName, preview.preview_mode);

    if (title) title.textContent = doc.title || fileName || 'Document';
    if (subtitle) {
      subtitle.textContent = [
        doc.document_no || doc.id,
        doc.version || 'v1.0',
        doc.owner || '',
        preview.has_file ? fileName : 'No attachment'
      ].filter(Boolean).join(' · ');
    }
    if (typeIcon) typeIcon.textContent = fileTypeLabel(mime, fileName, preview.preview_mode);
    viewer.classList.toggle('is-pdf', !!isPdf);
    viewer.classList.toggle('has-file', !!preview.has_file);
    if (toolbar) toolbar.classList.toggle('is-pdf', !!isPdf);

    var downloadBtn = viewer.querySelector('[data-dms-viewer-download]');
    if (downloadBtn) downloadBtn.hidden = !docAllows(preview, 'can_download');
  }

  function renderViewerStage(doc, preview) {
    var viewer = getViewerEl();
    var stage = viewer && viewer.querySelector('[data-dms-viewer-stage]');
    if (!stage || !doc) return;
    stage.innerHTML = previewStageHtml(doc, preview || {});
    if (window.DMSSecurePdf) window.DMSSecurePdf.hydrate(stage);
  }

  function loadViewerPreview(doc) {
    if (!doc) return;
    var activeId = String(doc.id || '');
    setViewerLoading();
    updateViewerToolbar(doc, mergePreviewPayload(doc, { has_file: false, preview_mode: 'missing' }));

    var dbId = resolveDbDocumentId(doc);
    if (dbId <= 0) {
      var emptyPreview = mergePreviewPayload(doc, { has_file: false, preview_mode: 'missing' });
      viewerState.preview = emptyPreview;
      if (String(viewerState.docId) === activeId) {
        updateViewerToolbar(doc, emptyPreview);
        renderViewerStage(doc, emptyPreview);
      }
      return;
    }

    apiFetch('document-vault/preview/' + dbId)
      .then(function (res) {
        if (String(viewerState.docId) !== activeId) return;
        var preview = res && res.success && res.data
          ? mergePreviewPayload(doc, res.data)
          : mergePreviewPayload(doc, { has_file: false, preview_mode: 'missing' });
        viewerState.preview = preview;
        updateViewerToolbar(doc, preview);
        renderViewerStage(doc, preview);
      })
      .catch(function (err) {
        if (err && (err.vault_required || (err.payload && err.payload.vault_required)) && window.DMSVault) {
          closeFileViewer();
          window.DMSVault.handleVaultRequiredError(err.payload || err, function () {
            openFileViewer(doc);
          });
          return;
        }
        if (String(viewerState.docId) !== activeId) return;
        var fallback = mergePreviewPayload(doc, { has_file: false, preview_mode: 'missing' });
        viewerState.preview = fallback;
        updateViewerToolbar(doc, fallback);
        renderViewerStage(doc, fallback);
      });

    apiFetch('ui/document/' + encodeURIComponent(String(dbId)))
      .then(function (res) {
        if (String(viewerState.docId) !== activeId) return;
        if (!res || !res.success || !res.data || !res.data.document) return;
        syncRegistry([res.data.document]);
        doc = res.data.document;
        viewerState.doc = doc;
        var previewPayload = res.data.preview || {};
        if (previewPayload && previewPayload.success === false) previewPayload = {};
        var mergedPreview = mergePreviewPayload(doc, previewPayload);
        if (viewerState.preview && viewerState.preview.has_file) {
          mergedPreview = viewerState.preview;
        }
        viewerState.preview = mergedPreview;
        updateViewerToolbar(doc, mergedPreview);
        renderViewerStage(doc, mergedPreview);
        renderViewerList(collectViewerDocs(), doc.id);
      })
      .catch(function () { /* ignore */ });
  }

  function documentLooksConfidential(doc) {
    if (!doc) return false;
    var security = String(doc.security_level || '').toLowerCase();
    var scope = String(doc.document_scope || '').toLowerCase();
    return security === 'confidential'
      || security === 'restricted'
      || scope === 'confidential';
  }

  function openFileViewer(doc) {
    if (!doc) {
      toast('Document not found', 'error');
      return;
    }

    function proceed() {
      var viewer = getViewerEl();
      if (!viewer) {
        toast('Preview unavailable', 'error');
        return;
      }

      viewerState.doc = doc;
      viewerState.docId = String(doc.id || '');
      viewerState.preview = null;

      var docs = collectViewerDocs();
      if (!docs.some(function (d) { return String(d.id) === viewerState.docId; })) {
        docs.unshift(doc);
      }
      renderViewerList(docs, doc.id);
      updateViewerToolbar(doc, null);
      setViewerLoading();

      viewer.hidden = false;
      document.body.classList.add('dms-viewer-open');
      loadViewerPreview(doc);
    }

    if (documentLooksConfidential(doc) && window.DMSVault && window.DMSVault.ensureUnlockedThen) {
      window.DMSVault.ensureUnlockedThen(proceed, {
        hint: 'This is a confidential document. Enter your vault code to open it.'
      });
      return;
    }
    proceed();
  }

  function closeFileViewer() {
    var viewer = getViewerEl();
    if (viewer) viewer.hidden = true;
    document.body.classList.remove('dms-viewer-open');
    viewerState.docId = '';
    viewerState.doc = null;
    viewerState.preview = null;
  }

  function viewerDownload() {
    if (!docAllows(viewerState.preview || viewerState.doc || {}, 'can_download')) {
      toast('You do not have permission to download this document.', 'error');
      return;
    }
    if (viewerState.docId) downloadDocument(viewerState.docId);
  }

  function viewerOpenNewTab() {
    var doc = viewerState.doc;
    var preview = viewerState.preview || {};
    var url = preview.view_url || preview.preview_url || (doc ? documentViewUrl(doc) : '');
    if (url) {
      window.open(url, '_blank', 'noopener');
      return;
    }
    toast('No file to open', 'error');
  }

  function viewerRefreshPreview() {
    var doc = viewerState.doc;
    var dbId = resolveDbDocumentId(doc);
    if (dbId <= 0) {
      toast('Preview refresh is available for saved database documents only.', 'error');
      return;
    }
    toast('Refreshing preview status…', 'info');
    apiFetch('document-vault/preview-refresh/' + dbId, { method: 'POST', body: JSON.stringify({ document_id: dbId }) })
      .then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Refresh failed');
        loadViewerPreview(doc);
        toast('Preview status refreshed', 'success');
      })
      .catch(function (e) { toast(e.message || 'Preview refresh failed', 'error'); });
  }

  function downloadDocument(id) {
    var doc = findDoc(id) || { id: id, db_id: id };
    if (doc && (doc.can_download !== undefined && doc.can_download !== null && doc.can_download !== '')
      && !docAllows(doc, 'can_download')) {
      toast('You do not have permission to download this document.', 'error');
      return;
    }
    function proceed() {
      toast('Preparing download…', 'info');
      var lookupId = doc.db_id || doc.document_no || doc.id || id;
      apiFetch('ui/download/' + encodeURIComponent(String(lookupId)))
        .then(function (res) {
          if (!res || !res.success || !res.data) throw new Error((res && res.message) || 'Download failed');
          var url = res.data.download_url;
          if (!url) throw new Error('No download URL');
          var a = document.createElement('a');
          a.href = url;
          a.target = '_blank';
          a.rel = 'noopener';
          if (res.data.file_name) a.download = res.data.file_name;
          document.body.appendChild(a);
          a.click();
          a.remove();
          toast('Download started: ' + (res.data.file_name || doc.title || 'file'), 'success');
        })
        .catch(function (e) {
          if (e && (e.vault_required || (e.payload && e.payload.vault_required)) && window.DMSVault) {
            window.DMSVault.handleVaultRequiredError(e.payload || e, function () {
              downloadDocument(id);
            });
            return;
          }
          toast(e.message || 'Download failed', 'error');
        });
    }
    if (documentLooksConfidential(doc) && window.DMSVault && window.DMSVault.ensureUnlockedThen) {
      window.DMSVault.ensureUnlockedThen(proceed, {
        hint: 'Enter your vault code to download this confidential document.'
      });
      return;
    }
    proceed();
  }

  function openDocumentById(id) {
    var doc = findDoc(id);
    if (doc) {
      openFileViewer(doc);
      return;
    }
    var dbId = parseInt(id, 10);
    if (!(dbId > 0)) {
      toast('Document not found', 'error');
      return;
    }
    apiFetch('ui/document/' + encodeURIComponent(String(dbId)))
      .then(function (res) {
        if (res && res.success && res.data && res.data.document) {
          syncRegistry([res.data.document]);
          openFileViewer(res.data.document);
          return;
        }
        openFileViewer({
          id: String(dbId),
          db_id: dbId,
          title: 'Document #' + dbId,
          security_level: 'confidential',
          source: 'database',
          is_demo: false
        });
      })
      .catch(function (err) {
        if (err && (err.vault_required || (err.payload && err.payload.vault_required)) && window.DMSVault) {
          window.DMSVault.handleVaultRequiredError(err.payload || err, function () {
            openDocumentById(id);
          });
          return;
        }
        openFileViewer({
          id: String(dbId),
          db_id: dbId,
          title: 'Document #' + dbId,
          security_level: 'confidential',
          source: 'database',
          is_demo: false
        });
      });
  }

  function viewDocument(id) {
    openDocumentById(id);
  }

  function previewDocument(id) {
    openDocumentById(id);
  }

  function openModal(title, bodyHtml, footerHtml) {
    var modal = document.getElementById('dmsModal');
    var backdrop = document.querySelector('[data-dms-modal-backdrop]');
    if (!modal || !backdrop) return;
    var t = modal.querySelector('[data-dms-modal-title]');
    var b = modal.querySelector('[data-dms-modal-body]');
    var f = modal.querySelector('[data-dms-modal-footer]');
    if (t) t.textContent = title || 'Dialog';
    if (b) b.innerHTML = bodyHtml || '';
    if (f) f.innerHTML = footerHtml || '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-modal-close>OK</button>';
    modal.hidden = false;
    backdrop.hidden = false;
    document.body.style.overflow = 'hidden';
  }

  function closeModal() {
    var modal = document.getElementById('dmsModal');
    var backdrop = document.querySelector('[data-dms-modal-backdrop]');
    if (modal) modal.hidden = true;
    if (backdrop) backdrop.hidden = true;
    document.body.style.overflow = '';
  }

  function confirmDialog(message, onOk) {
    openModal('Confirm', '<p>' + esc(message) + '</p>',
      '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-modal-close>Cancel</button>' +
      '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-modal-confirm>Confirm</button>');
    var btn = document.querySelector('[data-dms-modal-confirm]');
    if (btn) btn.onclick = function () { closeModal(); if (onOk) onOk(); };
  }

  function storePageFilters(page, filters) {
    try {
      var all = JSON.parse(sessionStorage.getItem(STORAGE_FILTERS) || '{}');
      all[page] = filters;
      sessionStorage.setItem(STORAGE_FILTERS, JSON.stringify(all));
    } catch (e) { /* ignore */ }
  }

  function applyPageFilters(root) {
    root = root || document.getElementById('dmsPageContent');
    if (!root) return;
    var page = root.querySelector('[data-dms-page]');
    if (!page) return;
    var pageName = page.getAttribute('data-dms-page');
    try {
      var all = JSON.parse(sessionStorage.getItem(STORAGE_FILTERS) || '{}');
      var filters = all[pageName];
      if (!filters) return;
      delete all[pageName];
      sessionStorage.setItem(STORAGE_FILTERS, JSON.stringify(all));

      if (filters.tab) {
        var tabBtn = page.querySelector('[data-dms-tab="' + filters.tab + '"]');
        if (tabBtn) tabBtn.click();
      }
      Object.keys(filters).forEach(function (key) {
        if (key === 'tab') return;
        var sel = page.querySelector('[data-dms-filter="' + key + '"]');
        if (sel) {
          sel.value = filters[key];
          sel.dispatchEvent(new Event('change'));
        }
      });
    } catch (e) { /* ignore */ }
  }

  function initDropdowns() {
    document.addEventListener('click', function (e) {
      var trigger = e.target.closest('[data-dms-dropdown-trigger]');
      if (trigger) {
        e.stopPropagation();
        var wrap = trigger.closest('[data-dms-dropdown]');
        if (!wrap) return;
        var panel = wrap.querySelector('[data-dms-dropdown-panel]');
        var open = panel && !panel.hidden;
        document.querySelectorAll('[data-dms-dropdown-panel]').forEach(function (p) { p.hidden = true; });
        if (panel && !open) { panel.hidden = false; trigger.setAttribute('aria-expanded', 'true'); }
        return;
      }
      if (!e.target.closest('[data-dms-dropdown]')) {
        document.querySelectorAll('[data-dms-dropdown-panel]').forEach(function (p) { p.hidden = true; });
      }
    });
  }

  function filterTable(table, q, filters) {
    if (!table) return;
    var rows = table.querySelectorAll('tbody tr[data-dms-doc-row]');
    rows.forEach(function (row) {
      var show = true;
      if (q) {
        var hay = (row.getAttribute('data-title') || row.textContent).toLowerCase();
        if (hay.indexOf(q.toLowerCase()) === -1) show = false;
      }
      Object.keys(filters || {}).forEach(function (key) {
        var val = filters[key];
        if (!val) return;
        if (key === 'window') {
          var days = parseInt(row.getAttribute('data-expiry-days') || '', 10);
          var maxDays = parseInt(val, 10);
          if (isNaN(days) || days < 0 || isNaN(maxDays) || days > maxDays) show = false;
          return;
        }
        var attr = row.getAttribute('data-' + key) || '';
        if (attr !== val) show = false;
      });
      row.hidden = !show;
    });
    var empty = table.querySelector('[data-dms-table-empty]');
    var visible = Array.prototype.filter.call(rows, function (r) { return !r.hidden; }).length;
    if (empty) empty.hidden = visible > 0;
  }

  function initBulkSelect(root) {
    var table = root.querySelector('[data-dms-table="documents"]');
    if (!table) return;
    var all = root.querySelector('#dmsBulkAll') || root.querySelector('[data-dms-bulk-all]');
    var countEl = root.querySelector('[data-dms-bulk-count]');
    var actions = root.querySelectorAll('[data-dms-bulk-action]');

    function sync() {
      var checks = table.querySelectorAll('[data-dms-bulk-check]:checked');
      var n = checks.length;
      if (countEl) countEl.textContent = n + ' selected';
      actions.forEach(function (btn) { btn.disabled = n === 0; });
    }

    table.addEventListener('change', function (e) {
      if (e.target.matches('[data-dms-bulk-check]')) sync();
    });
    if (all) {
      all.addEventListener('change', function () {
        table.querySelectorAll('[data-dms-bulk-check]').forEach(function (c) {
          if (!c.closest('tr').hidden) c.checked = all.checked;
        });
        sync();
      });
    }
  }


  function serializeSearchForm(form) {
    var params = new URLSearchParams();
    if (!form) return params;
    Array.prototype.forEach.call(form.elements || [], function (el) {
      if (!el.name || el.disabled) return;
      if ((el.type === 'checkbox' || el.type === 'radio') && !el.checked) return;
      if (String(el.value || '') !== '') params.append(el.name, el.value);
    });
    var page = form.closest('[data-dms-page]') || document;
    page.querySelectorAll('[data-dms-filter]').forEach(function (filter) {
      var key = filter.getAttribute('data-dms-filter');
      if (!key || key === 'search' || key === 'reset' || !filter.value) return;
      if (!params.has(key)) params.append(key, filter.value);
    });
    return params;
  }

  function renderFullSearchResults(root, payload) {
    var box = root.querySelector('[data-dms-search-results]');
    var source = root.querySelector('[data-dms-search-source]');
    if (!box) return;
    var data = payload && payload.data ? payload.data : payload || {};
    var results = data.results || [];
    if (source) source.textContent = (data.source || 'search') + ' · ' + (data.elapsed_ms || 0) + 'ms';
    if (!results.length) {
      box.hidden = false;
      box.innerHTML = '<div class="dms-empty-hint">No indexed results found. Try a wider term or run Rebuild Index.</div>';
      return;
    }
    box.hidden = false;
    box.innerHTML = '<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin:10px 0;">'
      + '<strong>' + esc(results.length) + ' indexed result(s)</strong>'
      + '<span class="dms-chip">' + esc(data.query || 'All documents') + '</span></div>'
      + '<div style="display:grid;gap:8px;">'
      + results.slice(0, 12).map(function (item) {
        var matches = (item.matches || []).length ? ' · ' + esc((item.matches || []).join(', ')) : '';
        return '<button type="button" class="dms-search-result-item" data-dms-search-open="' + esc(item.document_id || item.id) + '" style="text-align:left;border:1px solid var(--dms-border-soft);background:var(--dms-surface);border-radius:8px;padding:10px 12px;cursor:pointer;">'
          + '<span style="display:flex;justify-content:space-between;gap:12px;"><strong>' + esc(item.title || 'Untitled') + '</strong><span class="dms-chip">' + esc(item.score_label || 'Matched') + '</span></span>'
          + '<span style="display:block;font-size:12px;color:var(--dms-text-muted);margin-top:3px;">' + esc(item.document_no || ('DMS-' + item.id)) + ' · ' + esc(item.module_name || 'DMS') + ' · ' + esc(item.document_type || 'Document') + matches + '</span>'
          + '<span style="display:block;font-size:12px;color:var(--dms-text-muted);margin-top:5px;">' + esc(item.snippet || '') + '</span>'
          + '</button>';
      }).join('') + '</div>';

    var ids = {};
    results.forEach(function (item) { ids[String(item.document_id || item.id)] = true; });
    var table = root.querySelector('[data-dms-table="documents"]');
    if (table) {
      table.querySelectorAll('tbody tr[data-dms-doc-row]').forEach(function (row) {
        var rowId = String(row.getAttribute('data-db-id') || row.getAttribute('data-doc-id') || '');
        row.hidden = !ids[rowId];
      });
    }
  }

  function initFullSearch(root) {
    var form = root.querySelector('[data-dms-full-search-form]');
    if (!form || form.getAttribute('data-dms-search-bound') === '1') return;
    form.setAttribute('data-dms-search-bound', '1');
    var input = form.querySelector('[data-dms-full-search-input]');
    var suggestions = root.querySelector('[data-dms-search-suggestions]');
    var clearBtn = root.querySelector('[data-dms-search-clear]');
    var rebuildBtn = root.querySelector('[data-dms-search-rebuild]');

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var params = serializeSearchForm(form);
      if (!params.has('limit')) params.append('limit', '50');
      apiFetch('search/data?' + params.toString())
        .then(function (res) { renderFullSearchResults(root, res); toast('Indexed search completed', 'success'); })
        .catch(function (err) { toast(err && err.message ? err.message : 'Search failed', 'error'); });
    });

    if (input) {
      var timer = null;
      input.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () {
          var q = String(input.value || '').trim();
          if (q.length < 2 || !suggestions) return;
          apiFetch('search/suggestions?q=' + encodeURIComponent(q))
            .then(function (res) {
              var list = res && res.data && res.data.suggestions ? res.data.suggestions : [];
              suggestions.innerHTML = list.map(function (v) { return '<option value="' + esc(v) + '"></option>'; }).join('');
            })
            .catch(function () { /* ignore suggestions */ });
        }, 250);
      });
    }

    if (clearBtn) {
      clearBtn.addEventListener('click', function () {
        form.reset();
        var box = root.querySelector('[data-dms-search-results]');
        if (box) { box.hidden = true; box.innerHTML = ''; }
        var table = root.querySelector('[data-dms-table="documents"]');
        if (table) table.querySelectorAll('tbody tr[data-dms-doc-row]').forEach(function (row) { row.hidden = false; });
      });
    }

    if (rebuildBtn && rebuildBtn.getAttribute('data-dms-search-rebuild-bound') !== '1') {
      rebuildBtn.setAttribute('data-dms-search-rebuild-bound', '1');
      rebuildBtn.addEventListener('click', function () {
        rebuildBtn.disabled = true;
        apiFetch('search/rebuild-index', { method: 'POST', body: {} })
          .then(function (res) {
            var indexed = res && res.data && res.data.indexed ? res.data.indexed : 0;
            toast('Search index rebuilt for ' + indexed + ' document(s)', 'success');
          })
          .catch(function (err) { toast(err && err.message ? err.message : 'Index rebuild failed', 'error'); })
          .then(function () { rebuildBtn.disabled = false; });
      });
    }

    root.addEventListener('click', function (e) {
      var item = e.target.closest('[data-dms-search-open]');
      if (!item) return;
      var id = item.getAttribute('data-dms-search-open');
      if (id) previewDocument(id);
    });
  }

  function initPageInteractions(root) {
    root = root || document;

    initFullSearch(root);

    root.querySelectorAll('[data-dms-tab]').forEach(function (tab) {
      tab.addEventListener('click', function () {
        var scope = tab.closest('[data-dms-page]') || tab.closest('.dms-page') || root;
        var name = tab.getAttribute('data-dms-tab');
        scope.querySelectorAll('[data-dms-tab]').forEach(function (t) {
          t.classList.toggle('is-active', t === tab);
          t.setAttribute('aria-selected', t === tab ? 'true' : 'false');
        });
        scope.querySelectorAll('[data-dms-tab-panel]').forEach(function (p) {
          p.classList.toggle('is-active', p.getAttribute('data-dms-tab-panel') === name);
        });
      });
    });

    applyPageFilters(root);

    var table = root.querySelector('[data-dms-table="documents"]');
    if (table) {
      var search = root.querySelector('[data-dms-filter-search]') || root.querySelector('[data-dms-filter="search"]');
      var filters = {};
      root.querySelectorAll('[data-dms-filter]').forEach(function (sel) {
        var key = sel.getAttribute('data-dms-filter');
        if (key === 'search' || key === 'reset') return;
        sel.addEventListener('change', function () {
          filters[key] = sel.value;
          filterTable(table, search ? search.value : '', filters);
        });
      });
      if (search) {
        search.addEventListener('input', function () {
          filterTable(table, search.value, filters);
        });
      }
      var reset = root.querySelector('[data-dms-filter-reset]') || root.querySelector('[data-dms-filter="reset"]');
      if (reset) reset.addEventListener('click', function () {
        filters = {};
        if (search) search.value = '';
        root.querySelectorAll('[data-dms-filter]').forEach(function (s) {
          var k = s.getAttribute('data-dms-filter');
          if (k !== 'search' && k !== 'reset') s.value = '';
        });
        filterTable(table, '', {});
        toast('Filters reset', 'info');
      });
      initBulkSelect(root);
    }

    root.querySelectorAll('[data-dms-doc-row]').forEach(function (row) {
      row.addEventListener('click', function (e) {
        if (e.target.closest('button, a, input, label')) return;
        previewDocument(row.getAttribute('data-doc-id'));
      });
    });

    var dropzone = root.querySelector('[data-dms-dropzone]');
    var isUploadPage = !!(root.querySelector('[data-dms-page="upload-center"]') || root.querySelector('[data-dms-page="upload-documents"]'));
    if (dropzone && !isUploadPage) {
      ['dragenter', 'dragover'].forEach(function (ev) {
        dropzone.addEventListener(ev, function (e) { e.preventDefault(); dropzone.classList.add('is-dragover'); });
      });
      ['dragleave', 'drop'].forEach(function (ev) {
        dropzone.addEventListener(ev, function (e) { e.preventDefault(); dropzone.classList.remove('is-dragover'); });
      });
      dropzone.addEventListener('drop', function () { toast('File added to queue', 'success'); });
      dropzone.addEventListener('click', function () {
        var input = root.querySelector('[data-dms-file-input]');
        if (input) input.click();
      });
    }

    if (!isUploadPage) {
      var fileInput = root.querySelector('[data-dms-file-input]');
      if (fileInput) {
        fileInput.addEventListener('change', function () {
          if (fileInput.files && fileInput.files.length) toast(fileInput.files.length + ' file(s) selected', 'success');
        });
      }

      root.querySelectorAll('[data-dms-upload-submit]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var bar = root.querySelector('[data-dms-progress-bar]');
          if (bar) {
            bar.classList.remove('is-complete');
            void bar.offsetWidth;
            bar.classList.add('is-complete');
          }
          toast('Document submitted successfully', 'success');
        });
      });
    }

    root.querySelectorAll('[data-dms-accent-swatch]').forEach(function (sw) {
      if (root.getAttribute('data-dms-page') === 'settings') return;
      sw.addEventListener('click', function () {
        var accent = sw.getAttribute('data-accent');
        if (window.DMS && window.DMS.setUserPrefs) {
          window.DMS.setUserPrefs({ accent: accent });
        } else {
          document.documentElement.setAttribute('data-accent', accent);
          try { localStorage.setItem(STORAGE_ACCENT, accent); } catch (e) { /* ignore */ }
        }
        root.querySelectorAll('[data-dms-accent-swatch]').forEach(function (s) { s.classList.toggle('is-active', s === sw); });
        toast('Theme accent updated', 'success');
      });
    });

  }

  function resolveDbId(id) {
    var doc = findDoc(id);
    if (!doc) return id;
    return doc.db_id || doc.id;
  }

  function vaultDocAction(action, id, extra, onSuccess) {
    extra = extra || {};
    var doc = findDoc(id);
    var dbId = doc ? (doc.db_id || doc.id) : id;
    var isDemoOnly = doc && !doc.db_id && String(doc.id || '').indexOf('DOC-') === 0;

    if (isDemoOnly || !dbId) {
      if (onSuccess) onSuccess();
      toast('Action completed', 'success');
      return Promise.resolve({ success: true });
    }

    return apiFetch('document-vault/action', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(Object.assign({ action: action, document_id: parseInt(dbId, 10) || dbId }, extra))
    }).then(function (res) {
      if (!res || !res.success) throw new Error((res && res.message) || 'Action failed');
      toast(res.message || 'Action completed', 'success');
      if (onSuccess) onSuccess();
      if (window.DMSPages && window.DMSPages.refreshCurrentPage) window.DMSPages.refreshCurrentPage();
      return res;
    }).catch(function (e) {
      toast(e.message || 'Action failed', 'error');
      throw e;
    });
  }

  function openShareModal(id, shareMeta) {
    shareMeta = shareMeta || {};
    var doc = findDoc(id);
    var docs = window.DMS_DEMO_DOCS || [];
    var selectedId = String((doc && (doc.db_id || doc.id)) || id || shareMeta.docId || '');
    var options = docs.slice(0, 50).map(function (d) {
      var optId = String(d.db_id || d.id || '');
      var sel = selectedId && optId === selectedId ? ' selected' : '';
      return '<option value="' + esc(optId) + '"' + sel + '>' + esc(d.title) + '</option>';
    }).join('');
    if (selectedId && options.indexOf('value="' + esc(selectedId) + '"') === -1) {
      options = '<option value="' + esc(selectedId) + '" selected>' + esc(shareMeta.docTitle || ('Document #' + selectedId)) + '</option>' + options;
    }
    var isEdit = !!(shareMeta.shareId);
    openModal(isEdit ? 'Edit Share' : 'Share Document',
      '<div class="dms-form-grid">'
      + '<p class="dms-text-muted-sm" style="margin:0 0 8px;">Employees may share with HR, a manager, or an owner — not with other employees.</p>'
      + '<input type="hidden" data-dms-share-id value="' + esc(shareMeta.shareId || '') + '">'
      + '<label>Document<select class="dms-select" data-dms-share-doc>' + options + '</select></label>'
      + '<label>Share with type<select class="dms-select" data-dms-share-target-type><option value="User">User</option><option value="Role">Role</option><option value="Department">Department</option><option value="module">Module</option></select></label>'
      + '<label>Share with<input class="dms-input" data-dms-share-with placeholder="HR / manager / owner email or name" value="' + esc(shareMeta.with || '') + '"></label>'
      + '<label>Permission<select class="dms-select" data-dms-share-perm>'
      + '<option value="Viewer">Viewer (view only — no download/edit)</option><option value="Commenter">Commenter</option><option value="Editor">Editor</option><option value="Manager">Manager</option>'
      + '</select></label>'
      + '<label>Link expiry<input type="date" class="dms-input" data-dms-share-expiry value="' + esc(shareMeta.expiry || '') + '"></label>'
      + '<label style="display:flex;align-items:center;gap:8px;"><input type="checkbox" data-dms-share-download' + (shareMeta.download === true || shareMeta.download === '1' || shareMeta.download === 1 ? ' checked' : '') + '> Allow download <span class="dms-text-muted-sm">(disabled for Viewer)</span></label>'
      + '<label style="display:flex;align-items:center;gap:8px;"><input type="checkbox" data-dms-share-reshare' + (shareMeta.reshare === true || shareMeta.reshare === '1' ? ' checked' : '') + '> Allow reshare</label>'
      + '<label style="display:flex;align-items:center;gap:8px;"><input type="checkbox" data-dms-share-external> External / company share link</label>'
      + '<label>Message<textarea class="dms-input" rows="2" data-dms-share-message placeholder="Optional note to recipient"></textarea></label>'
      + '<div class="dms-text-muted-sm" data-dms-share-people>Loading people with access…</div>'
      + '<p class="dms-text-muted-sm" data-dms-share-terms style="margin:8px 0 0;">Restricted terms: Viewer = Open/preview only. Download and Edit stay blocked unless you choose Editor/Manager or check Allow download on Commenter+.</p>'
      + '</div>',
      '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-modal-close>Cancel</button>'
      + '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-share-request>Request Access</button>'
      + '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-share-submit>' + (isEdit ? 'Save' : 'Share') + '</button>');

    var permEl = document.querySelector('[data-dms-share-perm]');
    var downloadEl = document.querySelector('[data-dms-share-download]');
    function syncViewerDownloadLock() {
      if (!permEl || !downloadEl) return;
      var isViewer = String(permEl.value || '').toLowerCase() === 'viewer';
      if (isViewer) {
        downloadEl.checked = false;
        downloadEl.disabled = true;
      } else {
        downloadEl.disabled = false;
      }
    }
    if (permEl && shareMeta.perm) {
      var wanted = String(shareMeta.perm);
      Array.prototype.forEach.call(permEl.options, function (opt) {
        if (opt.value.toLowerCase() === wanted.toLowerCase() || opt.text.toLowerCase() === wanted.toLowerCase()) {
          permEl.value = opt.value;
        }
      });
    }
    if (permEl) {
      permEl.addEventListener('change', syncViewerDownloadLock);
      syncViewerDownloadLock();
    }

    var docIdForAccess = (doc && (doc.db_id || doc.id)) || id || shareMeta.docId;
    if (window.DMS && window.DMS.apiFetch && docIdForAccess) {
      window.DMS.apiFetch('sharing-access/document-access/' + encodeURIComponent(String(docIdForAccess))).then(function (res) {
        var el = document.querySelector('[data-dms-share-people]');
        if (!el) return;
        var people = (res && res.data && res.data.people_with_access) ? res.data.people_with_access : [];
        if (!people.length) {
          el.textContent = 'No active shares yet for this document.';
          return;
        }
        el.innerHTML = '<strong>People with access</strong><ul style="margin:8px 0 0;padding-left:18px;">'
          + people.slice(0, 12).map(function (p) {
            return '<li>' + esc(p.target_name || '—') + ' · ' + esc(p.permission_level || 'Viewer')
              + (p.download_allowed ? ' · Download' : '')
              + (p.expires_at ? (' · Exp ' + esc(p.expires_at)) : '')
              + '</li>';
          }).join('') + '</ul>';
      }).catch(function () {
        var el = document.querySelector('[data-dms-share-people]');
        if (el) el.textContent = '';
      });
    }

    var submit = document.querySelector('[data-dms-share-submit]');
    if (submit) {
      submit.onclick = function () {
        var modal = document.getElementById('dmsModal');
        var existingShareId = modal && modal.querySelector('[data-dms-share-id]') ? modal.querySelector('[data-dms-share-id]').value : (shareMeta.shareId || '');
        var shareDocId = (modal && modal.querySelector('[data-dms-share-doc]') && modal.querySelector('[data-dms-share-doc]').value) || id;
        var withName = modal && modal.querySelector('[data-dms-share-with]') ? modal.querySelector('[data-dms-share-with]').value : '';
        var targetType = modal && modal.querySelector('[data-dms-share-target-type]') ? modal.querySelector('[data-dms-share-target-type]').value : 'User';
        var perm = modal && modal.querySelector('[data-dms-share-perm]') ? modal.querySelector('[data-dms-share-perm]').value : 'Viewer';
        var expiry = modal && modal.querySelector('[data-dms-share-expiry]') ? modal.querySelector('[data-dms-share-expiry]').value : '';
        var external = modal && modal.querySelector('[data-dms-share-external]') ? modal.querySelector('[data-dms-share-external]').checked : false;
        var allowDownload = modal && modal.querySelector('[data-dms-share-download]') ? modal.querySelector('[data-dms-share-download]').checked : false;
        if (String(perm || '').toLowerCase() === 'viewer') { allowDownload = false; }
        var allowReshare = modal && modal.querySelector('[data-dms-share-reshare]') ? modal.querySelector('[data-dms-share-reshare]').checked : false;
        var message = modal && modal.querySelector('[data-dms-share-message]') ? modal.querySelector('[data-dms-share-message]').value : '';
        if (!withName.trim()) {
          toast('Enter who to share with', 'error');
          return;
        }

        if (existingShareId && window.DMS && window.DMS.apiFetch) {
          window.DMS.apiFetch('sharing-access/permission', {
            method: 'POST',
            body: {
              share_id: parseInt(existingShareId, 10),
              permission: perm,
              expires_at: expiry || '',
              shared_with_name: withName.trim(),
              shared_with_email: withName.indexOf('@') !== -1 ? withName.trim() : '',
              shared_with_type: targetType,
              allow_download: allowDownload ? 1 : 0,
              allow_reshare: allowReshare ? 1 : 0
            }
          }).then(function (res) {
            if (res && res.success) {
              toast(res.message || 'Share updated', 'success');
              closeModal();
              if (window.DMSPages && window.DMSPages.refreshCurrentPage) window.DMSPages.refreshCurrentPage();
            } else {
              toast((res && res.message) || 'Update failed', 'error');
            }
          }).catch(function (err) {
            toast((err && err.message) || 'Update failed', 'error');
          });
          return;
        }

        closeModal();
        vaultDocAction('share', shareDocId, {
          shared_with_name: withName.trim(),
          shared_with_type: targetType,
          shared_with_email: external && withName.indexOf('@') !== -1 ? withName.trim() : (withName.indexOf('@') !== -1 ? withName.trim() : ''),
          permission: perm,
          expires_at: expiry || null,
          external_link: external,
          allow_download: allowDownload ? 1 : 0,
          allow_reshare: allowReshare ? 1 : 0,
          message: message
        });
      };
    }

    var reqBtn = document.querySelector('[data-dms-share-request]');
    if (reqBtn) {
      reqBtn.onclick = function () {
        var modal = document.getElementById('dmsModal');
        var shareId = (modal && modal.querySelector('[data-dms-share-doc]') && modal.querySelector('[data-dms-share-doc]').value) || id;
        var perm = modal && modal.querySelector('[data-dms-share-perm]') ? modal.querySelector('[data-dms-share-perm]').value : 'Viewer';
        var reason = modal && modal.querySelector('[data-dms-share-message]') ? modal.querySelector('[data-dms-share-message]').value : '';
        if (!window.DMS || !window.DMS.apiFetch) {
          toast('API unavailable', 'error');
          return;
        }
        window.DMS.apiFetch('sharing-access/request-access', {
          method: 'POST',
          body: { document_id: shareId, requested_permission: perm, purpose: reason || 'Business need' }
        }).then(function (res) {
          if (res && res.success) {
            toast(res.message || 'Access requested', 'success');
            closeModal();
          } else {
            toast((res && res.message) || 'Request failed', 'error');
          }
        }).catch(function (err) {
          toast((err && err.message) || 'Request failed', 'error');
        });
      };
    }
  }


  function openCheckoutModal(id) {
    openModal('Check Out Document',
      '<div class="dms-form-grid">'
      + '<label>Reason<textarea class="dms-input" rows="3" data-dms-checkout-reason placeholder="Reason for editing"></textarea></label>'
      + '<label>Expected check-in date<input type="datetime-local" class="dms-input" data-dms-checkout-due></label>'
      + '</div>',
      '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-modal-close>Cancel</button>'
      + '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-checkout-submit>Check Out</button>');
    var submit = document.querySelector('[data-dms-checkout-submit]');
    if (submit) {
      submit.onclick = function () {
        var modal = document.getElementById('dmsModal');
        var reason = modal && modal.querySelector('[data-dms-checkout-reason]') ? modal.querySelector('[data-dms-checkout-reason]').value : '';
        var due = modal && modal.querySelector('[data-dms-checkout-due]') ? modal.querySelector('[data-dms-checkout-due]').value : '';
        closeModal();
        var dbId = resolveDbId(id);
        apiFetch('document-vault/check-out', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ document_id: parseInt(dbId, 10) || dbId, reason: reason, expected_checkin_at: due })
        }).then(function (res) {
          if (!res || !res.success) throw new Error((res && res.message) || 'Checkout failed');
          toast(res.message || 'Document checked out', 'success');
          if (window.DMSPages && window.DMSPages.refreshCurrentPage) window.DMSPages.refreshCurrentPage();
        }).catch(function (err) { toast(err.message || 'Checkout failed', 'error'); });
      };
    }
  }

  function openCheckinModal(id) {
    openModal('Check In New Version',
      '<div class="dms-form-grid">'
      + '<label>Version file<input type="file" class="dms-input" data-dms-checkin-file></label>'
      + '<label>Version type<select class="dms-select" data-dms-checkin-type><option value="minor">Minor</option><option value="major">Major</option><option value="patch">Patch</option></select></label>'
      + '<label>Change notes<textarea class="dms-input" rows="3" data-dms-checkin-notes placeholder="What changed in this version?"></textarea></label>'
      + '<label style="display:flex;align-items:center;gap:8px;"><input type="checkbox" data-dms-checkin-approval> Send new version for approval</label>'
      + '</div>',
      '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-modal-close>Cancel</button>'
      + '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-checkin-submit>Check In</button>');
    var submit = document.querySelector('[data-dms-checkin-submit]');
    if (submit) {
      submit.onclick = function () {
        var modal = document.getElementById('dmsModal');
        var fileInput = modal && modal.querySelector('[data-dms-checkin-file]');
        var notes = modal && modal.querySelector('[data-dms-checkin-notes]') ? modal.querySelector('[data-dms-checkin-notes]').value : '';
        var type = modal && modal.querySelector('[data-dms-checkin-type]') ? modal.querySelector('[data-dms-checkin-type]').value : 'minor';
        var approval = modal && modal.querySelector('[data-dms-checkin-approval]') ? modal.querySelector('[data-dms-checkin-approval]').checked : false;
        var dbId = resolveDbId(id);
        var fd = new FormData();
        fd.append('document_id', parseInt(dbId, 10) || dbId);
        fd.append('change_reason', notes || 'Checked in new version');
        fd.append('version_type', type);
        if (approval) fd.append('requires_approval', '1');
        if (fileInput && fileInput.files && fileInput.files[0]) fd.append('file', fileInput.files[0]);
        closeModal();
        apiFetch('document-vault/check-in', { method: 'POST', body: fd }).then(function (res) {
          if (!res || !res.success) throw new Error((res && res.message) || 'Check-in failed');
          toast(res.message || 'Document checked in', 'success');
          if (window.DMSPages && window.DMSPages.refreshCurrentPage) window.DMSPages.refreshCurrentPage();
        }).catch(function (err) { toast(err.message || 'Check-in failed', 'error'); });
      };
    }
  }

  function cancelCheckout(id) {
    confirmDialog('Cancel this checkout? Unsaved edits will not be recorded as a new version.', function () {
      var dbId = resolveDbId(id);
      apiFetch('document-vault/cancel-checkout', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ document_id: parseInt(dbId, 10) || dbId, reason: 'Cancelled from Document Library' })
      }).then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Cancel checkout failed');
        toast(res.message || 'Checkout cancelled', 'success');
        if (window.DMSPages && window.DMSPages.refreshCurrentPage) window.DMSPages.refreshCurrentPage();
      }).catch(function (err) { toast(err.message || 'Cancel checkout failed', 'error'); });
    });
  }

  function runOcrForDocument(id) {
    var dbId = resolveDbId(id);
    toast('Running OCR metadata extraction…', 'info');
    return apiFetch('ocr/process', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ document_id: parseInt(dbId, 10) || dbId, provider_key: 'mock_ocr', source: 'document_library' })
    }).then(function (res) {
      if (!res || !res.success) throw new Error((res && res.message) || 'OCR failed');
      var data = res.data || {};
      toast(data.message || 'OCR completed', 'success');
      if (window.DMSPages && window.DMSPages.refreshCurrentPage) window.DMSPages.refreshCurrentPage();
      return res;
    }).catch(function (err) {
      toast(err.message || 'OCR failed', 'error');
    });
  }


  function generatePdfForDocument(id) {
    // Document Library should open the original stored file, not create a wrapper/generated PDF.
    // Kept for backward compatibility with older buttons that used data-dms-action="pdf".
    return previewDocument(id);
  }

  function openVersionsModal(id) {
    var dbId = resolveDbId(id);
    apiFetch('document-vault/versions/' + encodeURIComponent(String(dbId))).then(function (res) {
      if (!res || !res.success) throw new Error((res && res.message) || 'Version history unavailable');
      var versions = (res.data && res.data.versions) || [];
      var rows = versions.map(function (v) {
        return '<tr>'
          + '<td><strong>' + esc(v.version_no || v.version || '1.0') + '</strong>' + (v.is_current ? ' <span class="dms-chip dms-chip--approved">Current</span>' : '') + '</td>'
          + '<td>' + esc(v.file_name || '—') + '</td>'
          + '<td>' + esc(v.uploaded_by || '—') + '</td>'
          + '<td>' + esc(v.created_at || v.uploaded_at || '—') + '</td>'
          + '<td>' + esc(v.change_notes || v.change_reason || '') + '</td>'
          + '<td>' + (!v.is_current && v.version_id ? '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-version-restore data-doc-id="' + esc(dbId) + '" data-version-id="' + esc(v.version_id) + '">Restore</button>' : '') + '</td>'
          + '</tr>';
      }).join('');
      if (!rows) rows = '<tr><td colspan="6" class="dms-empty-state-text">No versions available.</td></tr>';
      openModal('Version History',
        '<div class="dms-table-wrap"><table class="dms-table"><thead><tr><th>Version</th><th>File</th><th>By</th><th>Date</th><th>Notes</th><th>Actions</th></tr></thead><tbody>' + rows + '</tbody></table></div>',
        '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-modal-close>Close</button>'
        + '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-action="checkin" data-doc-id="' + esc(dbId) + '">Check In New Version</button>');
    }).catch(function (err) { toast(err.message || 'Version history unavailable', 'error'); });
  }

  function restoreVersion(docId, versionId) {
    confirmDialog('Restore this version as the current version?', function () {
      apiFetch('document-vault/restore-version', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ document_id: parseInt(docId, 10) || docId, version_id: parseInt(versionId, 10) || versionId, reason: 'Restored from UI' })
      }).then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Restore failed');
        closeModal();
        toast(res.message || 'Version restored', 'success');
        if (window.DMSPages && window.DMSPages.refreshCurrentPage) window.DMSPages.refreshCurrentPage();
      }).catch(function (err) { toast(err.message || 'Restore failed', 'error'); });
    });
  }

  function exportTableCsv(table, filename) {
    if (!table) {
      toast('No data to export', 'error');
      return;
    }
    var rows = table.querySelectorAll('tr');
    var lines = [];
    rows.forEach(function (row) {
      if (row.hidden) return;
      var cells = row.querySelectorAll('th, td');
      var parts = [];
      cells.forEach(function (cell) {
        if (cell.querySelector('input[type="checkbox"]')) return;
        var text = (cell.getAttribute('data-export') || cell.textContent || '').replace(/\s+/g, ' ').trim();
        text = '"' + text.replace(/"/g, '""') + '"';
        parts.push(text);
      });
      if (parts.length) lines.push(parts.join(','));
    });
    var blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = filename || 'dms-export.csv';
    document.body.appendChild(a);
    a.click();
    a.remove();
    toast('Export downloaded', 'success');
  }



  function normalizeModuleDocPayload(doc) {
    doc = doc || {};
    return {
      id: doc.id || doc.db_id || '',
      document_title: doc.document_title || doc.title || doc.file_name || '',
      module_name: doc.module_name || doc.source_module || doc.module || doc.business_module || 'Company',
      target_module: doc.target_module || '',
      related_record_type: doc.related_record_type || doc.record_type || '',
      related_record_no: doc.related_record_no || doc.record_no || '',
      document_type: doc.document_type || doc.type || 'Document',
      department: doc.department_name || doc.department || '',
      confidentiality: doc.confidentiality || doc.confidentiality_level || doc.security_level || 'Internal',
      status: doc.status || 'Approved',
      document_scope: doc.document_scope || 'erp_record',
      expiry_date: doc.expiry_date || doc.valid_to || '',
      description: doc.description || ''
    };
  }

  function loadModuleDocument(id) {
    return apiFetch('module-documents/document/' + encodeURIComponent(id)).then(function (res) {
      if (!res || !res.success) throw new Error((res && res.message) || 'Document not found');
      var doc = res.data && res.data.document ? res.data.document : null;
      if (!doc) throw new Error('Document details missing');
      return normalizeModuleDocPayload(doc);
    }).catch(function () {
      return normalizeModuleDocPayload(findDoc(id) || { id: id });
    });
  }

  function openEditMetadataModal(id) {
    loadModuleDocument(id).then(function (doc) {
      var modules = ['HRMS', 'Finance', 'Procurement', 'Inventory', 'AMSERP', 'Admin', 'Legal', 'Company'];
      var conf = ['Public Internal', 'Internal', 'Confidential', 'Restricted'];
      var moduleOptions = modules.map(function (m) { return '<option value="' + esc(m) + '"' + (String(doc.module_name).toLowerCase() === String(m).toLowerCase() ? ' selected' : '') + '>' + esc(m) + '</option>'; }).join('');
      var targetOptions = '<option value="">No target module</option>' + modules.map(function (m) { return '<option value="' + esc(m) + '"' + (String(doc.target_module).toLowerCase() === String(m).toLowerCase() ? ' selected' : '') + '>' + esc(m) + '</option>'; }).join('');
      var confOptions = conf.map(function (m) { return '<option value="' + esc(m) + '"' + (String(doc.confidentiality).toLowerCase() === String(m).toLowerCase() ? ' selected' : '') + '>' + esc(m) + '</option>'; }).join('');
      openModal('Edit Document Metadata',
        '<div class="dms-form-grid">'
        + '<label>Document title<input class="dms-input" data-dms-edit-field="document_title" value="' + esc(doc.document_title) + '"></label>'
        + '<label>Source module<select class="dms-select" data-dms-edit-field="module_name">' + moduleOptions + '</select></label>'
        + '<label>Target module<select class="dms-select" data-dms-edit-field="target_module">' + targetOptions + '</select></label>'
        + '<label>Document type<input class="dms-input" data-dms-edit-field="document_type" value="' + esc(doc.document_type) + '"></label>'
        + '<label>Record type<input class="dms-input" data-dms-edit-field="related_record_type" value="' + esc(doc.related_record_type) + '"></label>'
        + '<label>Record no<input class="dms-input" data-dms-edit-field="related_record_no" value="' + esc(doc.related_record_no) + '"></label>'
        + '<label>Department<input class="dms-input" data-dms-edit-field="department" value="' + esc(doc.department) + '"></label>'
        + '<label>Confidentiality<select class="dms-select" data-dms-edit-field="confidentiality">' + confOptions + '</select></label>'
        + '<label>Status<input class="dms-input" data-dms-edit-field="status" value="' + esc(doc.status) + '"></label>'
        + '<label>Expiry date<input type="date" class="dms-input" data-dms-edit-field="expiry_date" value="' + esc(doc.expiry_date) + '"></label>'
        + '<label style="grid-column:1/-1;">Description<textarea class="dms-input" rows="3" data-dms-edit-field="description">' + esc(doc.description) + '</textarea></label>'
        + '</div>',
        '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-modal-close>Cancel</button>'
        + '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-metadata-save>Save Changes</button>');
      var saveBtn = document.querySelector('[data-dms-metadata-save]');
      if (saveBtn) {
        saveBtn.onclick = function () {
          var modal = document.getElementById('dmsModal');
          var payload = { document_id: parseInt(id, 10) || id };
          modal.querySelectorAll('[data-dms-edit-field]').forEach(function (field) {
            payload[field.getAttribute('data-dms-edit-field')] = field.value;
          });
          if (!String(payload.document_title || '').trim()) { toast('Document title is required', 'error'); return; }
          apiFetch('module-documents/update-metadata', { method: 'POST', body: payload }).then(function (res) {
            if (!res || !res.success) throw new Error((res && res.message) || 'Metadata update failed');
            closeModal();
            toast(res.message || 'Document metadata updated', 'success');
            if (window.DMS && window.DMS.loadPage) window.DMS.loadPage('document-library', { force: true });
          }).catch(function (err) { toast(err.message || 'Metadata update failed', 'error'); });
        };
      }
    }).catch(function (err) { toast(err.message || 'Unable to open edit form', 'error'); });
  }

  function openUploadNewVersionModal(id) {
    loadModuleDocument(id).then(function (doc) {
      openModal('Upload New Version',
        '<div class="dms-form-grid">'
        + '<div style="grid-column:1/-1;padding:10px;border:1px solid var(--dms-border-soft);border-radius:8px;background:var(--dms-soft-bg,#f8fafc);"><strong>' + esc(doc.document_title || 'Document') + '</strong><br><span class="dms-text-muted-sm">The previous file will remain in version history. The new file becomes the current version.</span></div>'
        + '<label style="grid-column:1/-1;">Corrected file<input type="file" class="dms-input" data-dms-version-file accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.txt,.html"></label>'
        + '<label style="grid-column:1/-1;">Change reason<textarea class="dms-input" rows="3" data-dms-version-reason placeholder="Example: Corrected wrong employee details / uploaded signed copy"></textarea></label>'
        + '</div>',
        '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-modal-close>Cancel</button>'
        + '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-version-upload>Upload Version</button>');
      var uploadBtn = document.querySelector('[data-dms-version-upload]');
      if (uploadBtn) {
        uploadBtn.onclick = function () {
          var modal = document.getElementById('dmsModal');
          var input = modal.querySelector('[data-dms-version-file]');
          var reason = modal.querySelector('[data-dms-version-reason]');
          if (!input || !input.files || !input.files.length) { toast('Select a corrected file', 'error'); return; }
          var fd = new FormData();
          fd.append('document_id', id);
          fd.append('file', input.files[0]);
          fd.append('version_reason', reason && reason.value ? reason.value : 'Corrected file uploaded from Document Library');
          apiFetch('module-documents/new-version', { method: 'POST', body: fd }).then(function (res) {
            if (!res || !res.success) throw new Error((res && res.message) || 'Version upload failed');
            closeModal();
            toast((res.message || 'New version uploaded') + (res.data && res.data.version_no ? ' · v' + res.data.version_no : ''), 'success');
            if (window.DMS && window.DMS.loadPage) window.DMS.loadPage('document-library', { force: true });
          }).catch(function (err) { toast(err.message || 'Version upload failed', 'error'); });
        };
      }
    });
  }

  function openMoveToTrashModal(id) {
    openModal('Move Document to Trash',
      '<p>This is a soft delete. The physical file remains protected in DMS storage and can be restored from Trash.</p>'
      + '<label>Reason<textarea class="dms-input" rows="3" data-dms-trash-reason placeholder="Example: Wrong metadata / duplicate upload / uploaded by mistake"></textarea></label>',
      '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-modal-close>Cancel</button>'
      + '<button type="button" class="dms-btn dms-btn-sm dms-btn-danger" data-dms-trash-confirm>Move to Trash</button>');
    var btn = document.querySelector('[data-dms-trash-confirm]');
    if (btn) {
      btn.onclick = function () {
        var modal = document.getElementById('dmsModal');
        var reasonEl = modal.querySelector('[data-dms-trash-reason]');
        var reason = reasonEl ? reasonEl.value : '';
        apiFetch('module-documents/trash', { method: 'POST', body: { document_id: parseInt(id, 10) || id, reason: reason || 'Moved to trash from Document Library' } }).then(function (res) {
          if (!res || !res.success) throw new Error((res && res.message) || 'Move to trash failed');
          closeModal();
          toast(res.message || 'Document moved to trash', 'success');
          var row = document.querySelector('[data-dms-doc-row][data-doc-id="' + id + '"]');
          if (row) row.remove();
          if (window.DMS && window.DMS.loadPage) {
            window.DMS.loadPage('document-library', { force: true });
          }
        }).catch(function (err) { toast(err.message || 'Move to trash failed', 'error'); });
      };
    }
  }

  function restoreModuleDocument(id) {
    confirmDialog('Restore this document back to the library?', function () {
      apiFetch('module-documents/restore', { method: 'POST', body: { document_id: parseInt(id, 10) || id, reason: 'Restored from Trash' } }).then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Restore failed');
        toast(res.message || 'Document restored', 'success');
        var row = document.querySelector('[data-dms-doc-row][data-doc-id="' + id + '"]');
        if (row) row.remove();
        if (window.DMS && window.DMS.loadPage) {
          window.DMS.loadPage('trash', { force: true });
        }
      }).catch(function (err) { toast(err.message || 'Restore failed', 'error'); });
    });
  }

  function permanentDeleteModuleDocument(id) {
    openModal('Permanent Delete',
      '<p><strong>This cannot be undone.</strong> The document row, version rows, exchange links, and physical files will be removed where allowed.</p>'
      + '<label>Admin reason<textarea class="dms-input" rows="3" data-dms-purge-reason placeholder="Reason for permanent deletion"></textarea></label>',
      '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-modal-close>Cancel</button>'
      + '<button type="button" class="dms-btn dms-btn-sm dms-btn-danger" data-dms-purge-confirm>Permanent Delete</button>');
    var btn = document.querySelector('[data-dms-purge-confirm]');
    if (btn) {
      btn.onclick = function () {
        var modal = document.getElementById('dmsModal');
        var reasonEl = modal.querySelector('[data-dms-purge-reason]');
        var reason = reasonEl ? reasonEl.value : '';
        if (!String(reason || '').trim()) { toast('Enter admin reason for permanent delete', 'error'); return; }
        apiFetch('module-documents/permanent-delete', { method: 'POST', body: { document_id: parseInt(id, 10) || id, reason: reason } }).then(function (res) {
          if (!res || !res.success) throw new Error((res && res.message) || 'Permanent delete failed');
          closeModal();
          toast(res.message || 'Document permanently deleted', 'success');
          var row = document.querySelector('[data-dms-doc-row][data-doc-id="' + id + '"]');
          if (row) row.remove();
        }).catch(function (err) { toast(err.message || 'Permanent delete failed', 'error'); });
      };
    }
  }


  function openManualSignatureRequestModal(id) {
    openModal('Send Document for Signature',
      '<p>Use this when automatic signature detection did not route the document, but the uploader or document owner knows it must be signed.</p>'
      + '<div class="dms-form-grid">'
      + '<label>Signer User ID<input class="dms-input" data-dms-manual-sign-user-id value="" placeholder="Enter signer user ID" required></label>'
      + '<label>Signer Name<input class="dms-input" data-dms-manual-sign-name value="" placeholder="Signer full name"></label>'
      + '<label>Signer Role<input class="dms-input" data-dms-manual-sign-role value="" placeholder="Manager / Admin / Finance Head"></label>'
      + '<label>Placement<select class="dms-input" data-dms-manual-sign-placement>'
      + '<option value="bottom_right_last_page">Bottom-right of last page</option>'
      + '<option value="bottom_left_last_page">Bottom-left of last page</option>'
      + '<option value="signature_block">Signature block if available</option>'
      + '</select></label>'
      + '</div>'
      + '<label>Reason<textarea class="dms-input" rows="3" data-dms-manual-sign-reason placeholder="Why does this document need signature?">Manual signature request from Document Library.</textarea></label>',
      '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-modal-close>Cancel</button>'
      + '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-manual-sign-confirm>Send to Approvals</button>');

    var btn = document.querySelector('[data-dms-manual-sign-confirm]');
    if (!btn) return;
    btn.onclick = function () {
      var modal = document.getElementById('dmsModal');
      var payload = {
        document_id: parseInt(id, 10) || id,
        signer_user_id: modal.querySelector('[data-dms-manual-sign-user-id]') ? modal.querySelector('[data-dms-manual-sign-user-id]').value : '',
        signer_name: modal.querySelector('[data-dms-manual-sign-name]') ? modal.querySelector('[data-dms-manual-sign-name]').value : '',
        signer_role: modal.querySelector('[data-dms-manual-sign-role]') ? modal.querySelector('[data-dms-manual-sign-role]').value : '',
        signature_placement: modal.querySelector('[data-dms-manual-sign-placement]') ? modal.querySelector('[data-dms-manual-sign-placement]').value : 'bottom_right_last_page',
        reason: modal.querySelector('[data-dms-manual-sign-reason]') ? modal.querySelector('[data-dms-manual-sign-reason]').value : 'Manual signature request from Document Library.',
        manual_signature_request: '1',
        signature_routing_consent: '1'
      };
      if (!String(payload.signer_user_id || '').trim() || parseInt(payload.signer_user_id, 10) <= 0) {
        toast('Enter a valid signer user ID. Hardcoded user 177 is disabled.', 'error');
        return;
      }
      if (!String(payload.reason || '').trim()) { toast('Enter reason for signature request', 'error'); return; }
      btn.disabled = true;
      apiFetch('signature-routing/manual-request', { method: 'POST', body: payload })
        .then(function (res) {
          if (!res || !res.success) throw new Error((res && res.message) || 'Could not send document for signature');
          closeModal();
          toast(res.message || 'Document moved to Approvals for signature', 'success');
          var row = document.querySelector('[data-dms-doc-row][data-doc-id="' + id + '"]');
          if (row) {
            row.setAttribute('data-status', 'In Review');
            var statusCell = row.querySelector('[data-label="Status"]');
            if (statusCell && statusCell.innerHTML.indexOf('Pending Signature') === -1) {
              statusCell.innerHTML += '<div style="margin-top:4px;"><span class="dms-chip">Pending Signature</span></div>';
            }
          }
          if (window.DMS && window.DMS.loadPage) {
            setTimeout(function () { window.DMS.loadPage('approvals'); }, 600);
          }
        })
        .catch(function (err) {
          btn.disabled = false;
          toast(err.message || 'Could not send document for signature', 'error');
        });
    };
  }

  function handleDocumentAction(action, id) {
    if (!id && action !== 'share') return;
    var target = findDoc(id);
    if (target && !docAllows(target, 'can_download') && action === 'download') {
      toast('You do not have permission to download this document.', 'error');
      return;
    }
    if (target && !docAllows(target, 'can_edit')
      && ['edit-metadata', 'edit_metadata', 'edit', 'new-version', 'new_version', 'upload-version', 'checkout', 'checkin', 'cancel-checkout', 'cancel_checkout'].indexOf(action) !== -1) {
      toast('You do not have permission to edit this document.', 'error');
      return;
    }
    if (target && !docAllows(target, 'can_share') && action === 'share') {
      toast('You do not have permission to share this document.', 'error');
      return;
    }
    if (target && !(docAllows(target, 'can_delete') || docAllows(target, 'can_edit'))
      && ['trash', 'move-to-trash', 'move_to_trash', 'permanent-delete', 'permanent_delete', 'purge'].indexOf(action) !== -1) {
      toast('You do not have permission to delete this document.', 'error');
      return;
    }
    if (target && !docAllows(target, 'can_archive') && action === 'archive') {
      toast('You do not have permission to archive this document.', 'error');
      return;
    }
    if (action === 'download') downloadDocument(id);
    else if (action === 'view') viewDocument(id);
    else if (action === 'preview') previewDocument(id);
    else if (action === 'edit-metadata' || action === 'edit_metadata' || action === 'edit') openEditMetadataModal(id);
    else if (action === 'new-version' || action === 'new_version' || action === 'upload-version') openUploadNewVersionModal(id);
    else if (action === 'trash' || action === 'move-to-trash' || action === 'move_to_trash') openMoveToTrashModal(id);
    else if (action === 'restore') {
      var actionRow = document.querySelector('[data-dms-doc-row][data-doc-id="' + id + '"]');
      var actionPage = actionRow ? actionRow.closest('[data-dms-page]') : document.querySelector('[data-dms-page]');
      var actionPageName = actionPage ? String(actionPage.getAttribute('data-dms-page') || '') : '';
      if (actionPageName === 'archive') {
        confirmDialog('Restore this archived document to the active library?', function () {
          vaultDocAction('restore', id, { reason: 'Restored from Archive' }, function () {
            if (actionRow) actionRow.remove();
          });
        });
      } else {
        restoreModuleDocument(id);
      }
    }
    else if (action === 'permanent-delete' || action === 'permanent_delete' || action === 'purge') permanentDeleteModuleDocument(id);
    else if (action === 'share') openShareModal(id);
    else if (action === 'checkout' || action === 'check-out') openCheckoutModal(id);
    else if (action === 'checkin' || action === 'check-in') openCheckinModal(id);
    else if (action === 'cancel-checkout' || action === 'cancel_checkout') cancelCheckout(id);
    else if (action === 'versions' || action === 'version-history') openVersionsModal(id);
    else if (action === 'request-sign' || action === 'request_signature' || action === 'send-for-sign' || action === 'send_for_sign') openManualSignatureRequestModal(id);
    else if (action === 'run-ocr' || action === 'ocr' || action === 'process_ocr') runOcrForDocument(id);
    else if (action === 'generate-pdf' || action === 'pdf' || action === 'generate_pdf') generatePdfForDocument(id);
    else if (action === 'archive') {
      confirmDialog('Archive this document for retention?', function () {
        vaultDocAction('archive', id, { reason: 'Archived from governance page' }, function () {
          var row = document.querySelector('[data-dms-doc-row][data-doc-id="' + id + '"]');
          if (row && !row.closest('[data-dms-page="archive"]')) row.remove();
        });
      });
    } else if (action === 'apply_retention_rule' || action === 'apply-retention-rule') {
      vaultDocAction('apply_retention_rule', id, { reason: 'Retention rule applied from UI' }, function () {
        if (window.DMSPages && window.DMSPages.refreshCurrentPage) window.DMSPages.refreshCurrentPage();
      });
    } else if (action === 'legal_hold' || action === 'place_legal_hold' || action === 'place-legal-hold') {
      var holdReason = window.prompt('Reason for legal hold:', 'Legal/compliance hold');
      if (holdReason === null) return;
      vaultDocAction('legal_hold', id, { reason: holdReason || 'Legal/compliance hold' }, function () {
        if (window.DMSPages && window.DMSPages.refreshCurrentPage) window.DMSPages.refreshCurrentPage();
      });
    } else if (action === 'release_legal_hold' || action === 'release-legal-hold') {
      var releaseReason = window.prompt('Reason for releasing legal hold:', 'Hold released after review');
      if (releaseReason === null) return;
      vaultDocAction('release_legal_hold', id, { reason: releaseReason || 'Hold released after review' }, function () {
        if (window.DMSPages && window.DMSPages.refreshCurrentPage) window.DMSPages.refreshCurrentPage();
      });
    } else if (action === 'request_disposal' || action === 'request-disposal') {
      var disposalReason = window.prompt('Reason for disposal request:', 'Retention period completed');
      if (disposalReason === null) return;
      vaultDocAction('request_disposal', id, { reason: disposalReason || 'Retention period completed', disposal_method: 'secure_delete' }, function () {
        if (window.DMSPages && window.DMSPages.refreshCurrentPage) window.DMSPages.refreshCurrentPage();
      });
    } else if (action === 'approve_disposal' || action === 'approve-disposal') {
      confirmDialog('Approve disposal for this document?', function () {
        vaultDocAction('approve_disposal', id, { comments: 'Approved from governance page' }, function () {
          if (window.DMSPages && window.DMSPages.refreshCurrentPage) window.DMSPages.refreshCurrentPage();
        });
      });
    } else if (action === 'reject_disposal' || action === 'reject-disposal') {
      var rejectReason = window.prompt('Reason for rejecting disposal:', 'Rejected after review');
      if (rejectReason === null) return;
      vaultDocAction('reject_disposal', id, { comments: rejectReason || 'Rejected after review' }, function () {
        if (window.DMSPages && window.DMSPages.refreshCurrentPage) window.DMSPages.refreshCurrentPage();
      });
    } else if (action === 'dispose' || action === 'complete_disposal' || action === 'complete-disposal') {
      confirmDialog('Complete final disposal? This requires prior approval and will create a disposal certificate.', function () {
        vaultDocAction('dispose', id, { reason: 'Final disposal completed from governance page', disposal_method: 'secure_delete' }, function () {
          var row = document.querySelector('[data-dms-doc-row][data-doc-id="' + id + '"]');
          if (row) row.remove();
        });
      });
    } else if (action === 'trash') {
      confirmDialog('Move this document to trash? Final disposal will still require approval.', function () {
        vaultDocAction('trash', id, {}, function () {
          var row = document.querySelector('[data-dms-doc-row][data-doc-id="' + id + '"]');
          if (row) row.remove();
        });
      });
    } else if (action === 'delete') {
      confirmDialog('Request final disposal for this document?', function () {
        vaultDocAction('delete', id, { reason: 'Delete forever requested' }, function () {
          if (window.DMSPages && window.DMSPages.refreshCurrentPage) window.DMSPages.refreshCurrentPage();
        });
      });
    } else if (action === 'renew_expiry' || action === 'renew') {
      vaultDocAction('renew_expiry', id, {}, function () {
        if (window.DMSPages && window.DMSPages.refreshCurrentPage) window.DMSPages.refreshCurrentPage();
      });
    } else if (action === 'approve' || action === 'send-approval' || action === 'send_approval' || action === 'send-for-approval') {
      confirmDialog('Send this document for approval?', function () {
        vaultDocAction('send_approval', id, { comments: 'Submitted for approval from Document Library' }, function () {
          if (window.DMSPages && window.DMSPages.refreshCurrentPage) window.DMSPages.refreshCurrentPage();
        });
      });
    } else if (action === 'add-to-vault' || action === 'add_to_vault') {
      confirmDialog('Move this document into the Confidential Vault?', function () {
        var dbId = resolveDbId(id);
        apiFetch('vault/add-documents', {
          method: 'POST',
          body: { document_ids: [parseInt(dbId, 10) || dbId] }
        }).then(function (res) {
          if (!res || !res.success) throw new Error((res && res.message) || 'Could not add to vault');
          toast(res.message || 'Document moved into vault', 'success');
          if (window.DMSPages && window.DMSPages.refreshCurrentPage) window.DMSPages.refreshCurrentPage();
        }).catch(function (err) {
          toast(err.message || 'Could not add to vault', 'error');
        });
      });
    } else if (action === 'new-version') {
      if (window.DMS) window.DMS.loadPage('upload-center');
      else toast('Open upload to add a version', 'info');
    }
  }

  function bindGlobalActions() {
    document.addEventListener('click', function (e) {
      var restoreBtn = e.target.closest('[data-dms-version-restore]');
      if (restoreBtn) {
        e.preventDefault();
        e.stopPropagation();
        restoreVersion(restoreBtn.getAttribute('data-doc-id'), restoreBtn.getAttribute('data-version-id'));
        return;
      }

      var actionBtn = e.target.closest('[data-dms-action]');
      if (actionBtn) {
        e.preventDefault();
        e.stopPropagation();
        handleDocumentAction(actionBtn.getAttribute('data-dms-action'), resolveDocId(actionBtn));
        return;
      }

      var legacyPreview = e.target.closest('[data-dms-open-drawer]');
      if (legacyPreview) {
        e.preventDefault();
        e.stopPropagation();
        previewDocument(resolveDocId(legacyPreview));
        return;
      }

      var bulkBtn = e.target.closest('[data-dms-bulk-action]');
      if (bulkBtn && !bulkBtn.disabled) {
        e.preventDefault();
        var table = bulkBtn.closest('[data-dms-page]') || document;
        var checks = table.querySelectorAll('[data-dms-bulk-check]:checked');
        if (!checks.length) {
          toast('Select documents first', 'info');
          return;
        }
        var action = bulkBtn.textContent.trim().toLowerCase();
        if (action.indexOf('download') !== -1) {
          checks.forEach(function (c) { downloadDocument(c.value); });
        } else if (action.indexOf('archive') !== -1) {
          confirmDialog('Archive ' + checks.length + ' selected document(s)?', function () {
            var done = 0;
            checks.forEach(function (c) {
              vaultDocAction('archive', c.value, {}, function () {
                var row = c.closest('tr');
                if (row) row.remove();
                done++;
                if (done === checks.length) toast('Selected documents archived', 'success');
              });
            });
          });
        }
        return;
      }

      var docActionBtn = e.target.closest('[data-dms-doc-action]');
      if (docActionBtn) {
        e.preventDefault();
        e.stopPropagation();
        handleDocumentAction(docActionBtn.getAttribute('data-dms-doc-action'), resolveDocId(docActionBtn));
        return;
      }

      var exportBtn = e.target.closest('[data-dms-export]');
      if (exportBtn) {
        e.preventDefault();
        var page = exportBtn.closest('[data-dms-page]');
        var tbl = page && (page.querySelector('[data-dms-table="documents"]') || page.querySelector('[data-dms-table="audit"]') || page.querySelector('.dms-table'));
        exportTableCsv(tbl, exportBtn.getAttribute('data-dms-export-filename') || 'dms-export.csv');
        return;
      }

      var goto = e.target.closest('[data-dms-goto]');
      if (goto && window.DMS) {
        e.preventDefault();
        var page = goto.getAttribute('data-dms-goto');
        var preset = goto.getAttribute('data-dms-preset-filter');
        if (preset) {
          try {
            var filters = JSON.parse(preset);
            storePageFilters(page, filters);
          } catch (err) { /* ignore */ }
        }
        document.querySelectorAll('[data-dms-dropdown-panel]').forEach(function (p) { p.hidden = true; });
        window.DMS.loadPage(page);
        return;
      }

      var toastBtn = e.target.closest('[data-dms-toast]');
      if (toastBtn && !toastBtn.hasAttribute('data-dms-action')) {
        toast(toastBtn.getAttribute('data-dms-toast') || 'Done', 'success');
        return;
      }

      if (e.target.closest('[data-dms-viewer-close]')) {
        closeFileViewer();
        return;
      }

      var viewerDocBtn = e.target.closest('[data-dms-viewer-doc-id]');
      if (viewerDocBtn) {
        e.preventDefault();
        var nextDoc = findDoc(viewerDocBtn.getAttribute('data-dms-viewer-doc-id'));
        if (nextDoc) openFileViewer(nextDoc);
        return;
      }

      if (e.target.closest('[data-dms-viewer-download]')) {
        e.preventDefault();
        viewerDownload();
        return;
      }

      if (e.target.closest('[data-dms-viewer-open-tab]')) {
        e.preventDefault();
        viewerOpenNewTab();
        return;
      }

      if (e.target.closest('[data-dms-viewer-refresh]')) {
        e.preventDefault();
        viewerRefreshPreview();
        return;
      }

      if (e.target.closest('[data-dms-modal-close]') || e.target.matches('[data-dms-modal-backdrop]')) {
        closeModal();
        return;
      }

      var modalOpen = e.target.closest('[data-dms-modal-open]');
      if (modalOpen) {
        var modalKind = modalOpen.getAttribute('data-dms-modal-open') || '';
        if (modalKind === 'share') {
          openShareModal(resolveDocId(modalOpen) || modalOpen.getAttribute('data-doc-id') || '', {
            shareId: modalOpen.getAttribute('data-share-id') || '',
            docId: modalOpen.getAttribute('data-doc-id') || '',
            with: modalOpen.getAttribute('data-share-with') || '',
            expiry: modalOpen.getAttribute('data-share-expiry') || '',
            perm: modalOpen.getAttribute('data-share-perm') || '',
            download: modalOpen.getAttribute('data-share-download'),
            reshare: modalOpen.getAttribute('data-share-reshare'),
            docTitle: (modalOpen.closest('tr') && modalOpen.closest('tr').querySelector('td strong'))
              ? modalOpen.closest('tr').querySelector('td strong').textContent
              : ''
          });
        } else {
          handleDocumentAction(modalKind || 'share', resolveDocId(modalOpen));
        }
        return;
      }

      var confirmBtn = e.target.closest('[data-dms-confirm]');
      if (confirmBtn) {
        confirmDialog(confirmBtn.getAttribute('data-dms-confirm') || 'Are you sure?', function () {
          var row = confirmBtn.closest('tr');
          if (row) row.remove();
          toast('Action completed', 'success');
        });
      }
    });
  }

  function libraryDocActionsHtml(doc) {
    var id = esc(doc.id || doc.db_id || '');
    var status = String(doc.status || '').toLowerCase();
    var security = String(doc.security_level || doc.confidentiality || '').toLowerCase();
    var scope = String(doc.document_scope || '').toLowerCase();
    var inVault = !!doc.in_confidential_vault
      || security === 'confidential'
      || security === 'restricted'
      || scope === 'confidential';
    var alreadyApproved = status === 'approved' || status === 'published' || status === 'active';
    var canManageRow = docAllows(doc, 'can_edit') || docAllows(doc, 'can_delete') || docAllows(doc, 'can_manage_access');
    var html = '<div class="dms-table-actions">'
      + '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-action="preview" data-doc-id="' + id + '">Open</button>'
      + (docAllows(doc, 'can_download') ? '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="download" data-doc-id="' + id + '">Download</button>' : '')
      + (docAllows(doc, 'can_edit') ? '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="edit-metadata" data-doc-id="' + id + '">Edit</button>' : '')
      + (docAllows(doc, 'can_share') ? '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="share" data-doc-id="' + id + '">Share</button>' : '')
      + ((docAllows(doc, 'can_approve') || canManageRow) && !alreadyApproved
        ? '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="send-approval" data-doc-id="' + id + '">Approve</button>' : '')
      + (canManageRow && !inVault
        ? '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="add-to-vault" data-doc-id="' + id + '">Add to Vault</button>' : '')
      + (docAllows(doc, 'can_upload_version') || docAllows(doc, 'can_edit')
        ? '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="new-version" data-doc-id="' + id + '">New Version</button>' : '')
      + '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="versions" data-doc-id="' + id + '">History</button>'
      + (docAllows(doc, 'can_edit')
        ? '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="request-sign" data-doc-id="' + id + '">Send for Sign</button>' : '')
      + (docAllows(doc, 'can_archive') || canManageRow
        ? '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="archive" data-doc-id="' + id + '">Archive</button>' : '')
      + (!docAllows(doc, 'can_edit') ? ''
        : (doc.is_checked_out
          ? '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-action="checkin" data-doc-id="' + id + '">Check In</button>'
            + '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="cancel-checkout" data-doc-id="' + id + '">Cancel Checkout</button>'
          : '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="checkout" data-doc-id="' + id + '">Check Out</button>'))
      + (docAllows(doc, 'can_delete') || canManageRow
        ? '<button type="button" class="dms-btn dms-btn-sm dms-btn-danger" data-dms-action="trash" data-doc-id="' + id + '">Delete</button>' : '')
      + '</div>';
    return html;
  }

  function reloadDocumentLibrary(highlightId) {
    var root = document.getElementById('dmsPageContent');
    if (!root) return Promise.resolve();
    var page = root.querySelector('[data-dms-page="document-library"]');
    if (!page) return Promise.resolve();
    return apiFetch('ui/documents').then(function (res) {
      if (!res || !res.success || !res.data || !res.data.documents) return;
      var libraryDocs = (res.data.documents || []).filter(function (doc) {
        return !documentLooksConfidential(doc);
      });
      window.DMS_DEMO_DOCS = libraryDocs;
      syncRegistry(libraryDocs);
      var tbody = page.querySelector('[data-dms-table="documents"] tbody');
      if (!tbody) return;
      var docs = libraryDocs.slice(0, 100);
      if (!docs.length) {
        tbody.innerHTML = '<tr><td colspan="11" class="dms-empty-hint">No documents with attached files yet. Upload a PDF or document to see it here.</td></tr>';
        return;
      }
      tbody.innerHTML = docs.map(function (doc) {
        var id = esc(doc.id);
        var hl = highlightId && String(doc.id) === String(highlightId) ? ' class="is-highlight"' : '';
        var scope = doc.document_scope || 'erp_record';
        var scopeLabel = doc.document_scope_label || String(scope).replace(/_/g, ' ');
        var securityLabel = doc.security_level_label || doc.confidentiality || 'Internal';
        var versionLabel = doc.is_checked_out
          ? ('Checked out' + (doc.checked_out_by_name ? ' by ' + esc(doc.checked_out_by_name) : ''))
          : esc(doc.version_status_label || doc.version_status || 'Current');
        return '<tr data-dms-doc-row data-doc-id="' + id + '" data-db-id="' + esc(doc.db_id || doc.id) + '"'
          + ' data-department="' + esc(doc.department) + '" data-status="' + esc(doc.status) + '"'
          + ' data-type="' + esc(doc.type) + '" data-folder="' + esc(doc.folder || '') + '"'
          + ' data-title="' + esc(String(doc.title || '').toLowerCase()) + '"' + hl + '>'
          + '<td data-label="Select"><input type="checkbox" data-dms-select-row data-dms-bulk-check value="' + id + '"></td>'
          + '<td data-label="Document No."><span class="dms-doc-title">' + esc(doc.document_no || doc.id) + '</span></td>'
          + '<td data-label="Title"><span class="dms-doc-title">' + esc(doc.title) + '</span>'
          + '<span class="dms-doc-sub">' + esc(scopeLabel) + '</span></td>'
          + '<td data-label="Type / Category">' + esc(doc.type || 'Document')
          + '<span class="dms-doc-sub">' + esc(doc.category || '—') + '</span></td>'
          + '<td data-label="Department">' + esc(doc.department || '—') + '</td>'
          + '<td data-label="Owner">' + esc(doc.owner || '—') + '</td>'
          + '<td data-label="Status"><span class="dms-chip">' + esc(doc.status || 'Uploaded') + '</span>'
          + '<span class="dms-doc-sub">' + esc(securityLabel) + '</span></td>'
          + '<td data-label="Version"><strong>' + esc(doc.version || '1.0') + '</strong>'
          + '<span class="dms-doc-sub">' + versionLabel + '</span></td>'
          + '<td data-label="Updated"><span class="dms-doc-sub" style="margin:0;">' + esc(doc.updated_at || '—') + '</span></td>'
          + '<td class="dms-col-actions" data-label="Actions">' + libraryDocActionsHtml(doc) + '</td></tr>';
      }).join('');
    });
  }

  function refreshDocumentsFromApi() {
    return apiFetch('ui/documents')
      .then(function (res) {
        if (res && res.success && res.data && res.data.documents) {
          window.DMS_DEMO_DOCS = res.data.documents;
          syncRegistry(res.data.documents);
        }
      })
      .catch(function () { syncRegistry(window.DMS_DEMO_DOCS); });
  }

  function initAccent() {
    try {
      var saved = localStorage.getItem(STORAGE_ACCENT);
      if (saved) document.documentElement.setAttribute('data-accent', saved);
    } catch (e) { /* ignore */ }
  }

  function initNotifyDemo() {
    var markAll = document.querySelector('[data-dms-notify-mark-all]');
    if (markAll) markAll.addEventListener('click', function () {
      document.querySelectorAll('.dms-notify-item.is-unread').forEach(function (n) { n.classList.remove('is-unread'); });
      var dot = document.querySelector('[data-dms-notify-count]');
      if (dot) dot.hidden = true;
      toast('All notifications marked read', 'success');
    });
  }

  document.addEventListener('dms:page-loaded', function (e) {
    var c = document.getElementById('dmsPageContent');
    if (c) initPageInteractions(c);
    var q = sessionStorage.getItem('dms_vault_search');
    if (q) {
      var search = c && (c.querySelector('[data-dms-filter-search]') || c.querySelector('[data-dms-filter="search"]'));
      if (search) { search.value = q; search.dispatchEvent(new Event('input')); }
      sessionStorage.removeItem('dms_vault_search');
    }
    var highlightId = sessionStorage.getItem('dms_highlight_doc');
    if (highlightId && e.detail && (e.detail.page === 'document-vault' || e.detail.page === 'document-library')) {
      sessionStorage.removeItem('dms_highlight_doc');
      if (e.detail.page === 'document-library') reloadDocumentLibrary(highlightId);
    }
  });

  function init() {
    syncRegistry(window.DMS_DEMO_DOCS);
    refreshDocumentsFromApi();
    initAccent();
    initDropdowns();
    bindGlobalActions();
    initNotifyDemo();
    initPageInteractions(document.getElementById('dmsPageContent'));
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && getViewerEl() && !getViewerEl().hidden) {
        closeFileViewer();
      }
    });
  }

  window.DMSDemo.openFileViewer = openFileViewer;
  window.DMSDemo.closeFileViewer = closeFileViewer;
  window.DMSDemo.openDrawer = openFileViewer;
  window.DMSDemo.closeDrawer = closeFileViewer;
  window.DMSDemo.openModal = openModal;
  window.DMSDemo.closeModal = closeModal;
  window.DMSDemo.confirm = confirmDialog;
  window.DMSDemo.download = downloadDocument;
  window.DMSDemo.view = viewDocument;
  window.DMSDemo.preview = previewDocument;
  window.DMSDemo.findDoc = findDoc;
  window.DMSDemo.refreshDocuments = refreshDocumentsFromApi;
  window.DMSDemo.reloadDocumentLibrary = reloadDocumentLibrary;
  window.DMSDemo.applyPageFilters = applyPageFilters;
  window.DMSDemo.openFileViewer = openFileViewer;
  window.DMSDemo.openDocumentById = openDocumentById;
  window.DMSDemo.findDoc = findDoc;
  window.DMSDemo.vaultAction = vaultDocAction;
  window.DMSDemo.exportCsv = exportTableCsv;
  window.DMSDemo.resolveDbId = resolveDbDocumentId;
  window.DMSDemo.documentViewUrl = documentViewUrl;

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})(window, document);
