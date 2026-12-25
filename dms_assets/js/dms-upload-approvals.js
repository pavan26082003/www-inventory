/* DMS Upload Center + Approvals — backend API wiring */
(function (window, document) {
  'use strict';

  var DEPT_MODULE = {
    'HR': 'HRMS'
  };

  function toast(msg, type) {
    if (window.DMS && window.DMS.showToast) window.DMS.showToast(msg, type || 'info');
  }

  function apiFetch(path, opts) {
    if (!window.DMS || !window.DMS.apiFetch) return Promise.reject(new Error('DMS API unavailable'));
    return window.DMS.apiFetch(path, opts);
  }

  function esc(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function setField(page, name, value) {
    var el = page.querySelector('[name="' + name + '"]') || page.querySelector('[data-dms-field="' + name + '"]');
    if (el && value !== undefined && value !== null && value !== '') el.value = value;
  }


  function readUploadContextFromUrl() {
    var params = new URLSearchParams(window.location.search || '');
    var hash = String(window.location.hash || '');
    var qIndex = hash.indexOf('?');
    if (qIndex !== -1) {
      var hashParams = new URLSearchParams(hash.slice(qIndex + 1));
      hashParams.forEach(function (value, key) { if (!params.has(key)) params.set(key, value); });
    }
    var stored = null;
    try {
      var raw = window.sessionStorage ? window.sessionStorage.getItem('dms_upload_context') : '';
      stored = raw ? JSON.parse(raw) : null;
      if (stored && stored.module_name && stored.record_no && !params.get('module') && !params.get('module_name')) {
        params.set('module_name', stored.module_name);
        params.set('record_type', stored.record_type || 'ERP Record');
        params.set('record_id', stored.record_id || stored.record_no);
        params.set('record_no', stored.record_no);
        params.set('record_title', stored.record_title || stored.record_no);
        params.set('document_type', stored.document_type || '');
      }
    } catch (e) { stored = null; }
    var moduleName = params.get('module_name') || params.get('module') || '';
    var recordNo = params.get('record_no') || params.get('related_record_no') || params.get('linked_record_id') || '';
    var recordId = params.get('record_id') || params.get('related_record_id') || recordNo;
    if (!moduleName || !recordNo) return null;
    return {
      module_name: moduleName,
      record_type: params.get('record_type') || params.get('related_record_type') || 'ERP Record',
      record_id: recordId,
      record_no: recordNo,
      record_title: params.get('record_title') || params.get('linked_record_label') || recordNo,
      document_type: params.get('document_type') || '',
      source_type: params.get('source_type') || 'erp'
    };
  }

  function applyUploadErpContext(page, ctx) {
    if (!page || !ctx) return;
    setField(page, 'module_name', ctx.module_name);
    setField(page, 'related_record_type', ctx.record_type);
    setField(page, 'related_record_id', ctx.record_id);
    setField(page, 'related_record_no', ctx.record_no);
    setField(page, 'record_title', ctx.record_title);
    setField(page, 'linked_record_id', ctx.record_no);
    setField(page, 'document_scope', 'erp_record');
    setField(page, 'source_type', ctx.source_type || 'erp');
    if (ctx.document_type) setField(page, 'document_type', ctx.document_type);
    var deptMap = { HRMS: 'HR' };
    if (deptMap[ctx.module_name]) setField(page, 'department', deptMap[ctx.module_name]);
    var banner = page.querySelector('[data-dms-erp-context-banner]');
    var text = page.querySelector('[data-dms-erp-context-text]');
    if (banner) banner.hidden = false;
    if (text) text.textContent = ctx.module_name + ' · ' + ctx.record_type + ' · ' + ctx.record_no + ' — document will be attached automatically.';
  }

  function fillLifecycleSelect(page, name, items, fallbackValue) {
    var el = page.querySelector('[name="' + name + '"]') || page.querySelector('[data-dms-field="' + name + '"]');
    if (!el || !items || !items.length) return;
    el.innerHTML = items.map(function (item) {
      var value = typeof item === 'object' ? (item.value || '') : item;
      var label = typeof item === 'object' ? (item.label || item.value || '') : item;
      return '<option value="' + esc(value) + '">' + esc(label) + '</option>';
    }).join('');
    if (fallbackValue && !el.value) el.value = fallbackValue;
  }

  function buildCompanyTypeMap(items) {
    var map = {};
    (items || []).forEach(function (item) {
      var key = item.value || item.type_key || '';
      if (key) map[key] = item;
    });
    return map;
  }

  function fillCompanyDocumentTypes(page, items) {
    var el = page.querySelector('[name="company_document_type"]');
    if (!el || !items || !items.length) return;
    el.innerHTML = '<option value="">Select company document</option>' + items.map(function (item) {
      var value = item.value || item.type_key || '';
      var label = item.label || item.type_label || value;
      return '<option value="' + esc(value) + '"'
        + ' data-category="' + esc(item.category || 'Company Document') + '"'
        + ' data-compliance-area="' + esc(item.compliance_area || 'General Compliance') + '"'
        + ' data-department="' + esc(item.default_department || 'Administration') + '"'
        + ' data-security="' + esc(item.default_security_level || 'internal') + '"'
        + ' data-reminder="' + esc(item.renewal_reminder_days || 30) + '"'
        + ' data-criticality="' + esc(item.criticality || 'medium') + '">'
        + esc(label) + '</option>';
    }).join('');
  }

  function resolveDbId(el) {
    if (!el) return 0;
    var row = el.closest('[data-dms-doc-row]');
    var raw = el.getAttribute('data-db-id')
      || (row && row.getAttribute('data-db-id'))
      || el.getAttribute('data-doc-id')
      || (row && row.getAttribute('data-doc-id'))
      || '0';
    if (/^\d+$/.test(String(raw))) return parseInt(raw, 10);
    if (window.DMSDemo && window.DMSDemo.findDoc) {
      var doc = window.DMSDemo.findDoc(raw);
      if (doc && doc.db_id) return parseInt(doc.db_id, 10);
    }
    return 0;
  }

  function resolveApprovalId(el) {
    var id = el.getAttribute('data-approval-id') || (el.closest('[data-dms-doc-row]') && el.closest('[data-dms-doc-row]').getAttribute('data-approval-id'));
    return id ? parseInt(id, 10) : 0;
  }

  /* ─── Upload Center ─── */
  function initUploadCenter(page) {
    if (!page || page.getAttribute('data-dms-page') !== 'upload-center') return;

    var state = { files: [], bulkFiles: [], aiSuggestions: null, bootstrap: null, companyTypeMap: {}, erpContext: readUploadContextFromUrl() };
    var fileInput = page.querySelector('[data-dms-file-input]');
    var bulkInput = page.querySelector('[data-dms-file-input-bulk]');
    var queueEl = page.querySelector('[data-dms-upload-queue]');
    var bulkQueueEl = page.querySelector('[data-dms-bulk-queue]');
    var progressWrap = page.querySelector('[data-dms-upload-progress]');
    var progressBar = page.querySelector('[data-dms-progress-bar]');
    var statusEl = page.querySelector('[data-dms-upload-status]');
    var dropzone = page.querySelector('[data-dms-dropzone]');
    var dropzoneBulk = page.querySelector('[data-dms-dropzone-bulk]');
    var aiPanel = page.querySelector('[data-dms-ai-panel]');

    applyUploadErpContext(page, state.erpContext);
    var uploadDataPath = 'upload-documents/data';
    if (state.erpContext) {
      uploadDataPath += '?' + new URLSearchParams({ module: state.erpContext.module_name, record_type: state.erpContext.record_type, record_id: state.erpContext.record_no, record_no: state.erpContext.record_no }).toString();
    }
    apiFetch(uploadDataPath).then(function (res) {
      if (!res || !res.success || !res.data) return;
      state.bootstrap = res.data;
      var banner = page.querySelector('[data-dms-setup-banner]');
      if (banner) banner.hidden = !!(res.data.health && res.data.health.ready);
      var typeSelect = page.querySelector('[name="document_type"]');
      if (typeSelect && res.data.document_types && res.data.document_types.length) {
        typeSelect.innerHTML = '<option value="">Select type</option>' + res.data.document_types.map(function (t) {
          return '<option value="' + esc(t) + '">' + esc(t) + '</option>';
        }).join('');
      }
      fillLifecycleSelect(page, 'document_scope', res.data.document_scopes || [], 'erp_record');
      fillLifecycleSelect(page, 'source_type', res.data.source_types || [], 'manual_upload');
      fillLifecycleSelect(page, 'security_level', res.data.security_levels || [], 'internal');
      fillLifecycleSelect(page, 'retention_status', res.data.retention_statuses || [], 'active');
      var companyTypes = res.data.company_document_types || (res.data.company_documents && res.data.company_documents.types) || [];
      state.companyTypeMap = buildCompanyTypeMap(companyTypes);
      fillCompanyDocumentTypes(page, companyTypes);
      toggleCompanyDocumentMode();
      applyUploadErpContext(page, state.erpContext);
    }).catch(function () {
      var banner = page.querySelector('[data-dms-setup-banner]');
      if (banner) banner.hidden = false;
    });

    function setStatus(msg) {
      if (statusEl) statusEl.textContent = msg;
    }

    function currentCompanyTypeDefaults() {
      var typeEl = page.querySelector('[name="company_document_type"]');
      var value = typeEl ? typeEl.value : '';
      var fromMap = value && state.companyTypeMap ? state.companyTypeMap[value] : null;
      if (fromMap) return fromMap;
      var selected = typeEl && typeEl.options ? typeEl.options[typeEl.selectedIndex] : null;
      if (!selected) return null;
      return {
        value: value,
        label: selected.textContent || value,
        category: selected.getAttribute('data-category') || 'Company Document',
        compliance_area: selected.getAttribute('data-compliance-area') || 'General Compliance',
        default_department: selected.getAttribute('data-department') || 'Administration',
        default_security_level: selected.getAttribute('data-security') || 'internal',
        renewal_reminder_days: selected.getAttribute('data-reminder') || 30,
        criticality: selected.getAttribute('data-criticality') || 'medium'
      };
    }

    function applyCompanyTypeDefaults() {
      var scopeEl = page.querySelector('[name="document_scope"]');
      if (!scopeEl || scopeEl.value !== 'company_general') return;
      var d = currentCompanyTypeDefaults();
      if (!d) return;
      if (d.label && d.label !== 'Select company document') setField(page, 'document_type', d.label || d.type_label);
      setField(page, 'company_document_category', d.category);
      setField(page, 'compliance_area', d.compliance_area);
      setField(page, 'department', d.default_department);
      setField(page, 'security_level', d.default_security_level);
      setField(page, 'renewal_reminder_days', d.renewal_reminder_days);
      setField(page, 'criticality', d.criticality);
      var vis = page.querySelector('[name="visibility"]');
      if (vis) {
        if (String(d.default_security_level).toLowerCase() === 'restricted') vis.value = 'Restricted';
        else if (String(d.default_security_level).toLowerCase() === 'confidential') vis.value = 'Confidential';
        else vis.value = 'Department';
      }
    }

    function toggleCompanyDocumentMode() {
      var scopeEl = page.querySelector('[name="document_scope"]');
      var panel = page.querySelector('[data-dms-company-doc-panel]');
      var isCompany = scopeEl && scopeEl.value === 'company_general';
      if (panel) panel.hidden = !isCompany;
      if (isCompany) {
        setField(page, 'source_type', 'manual_upload');
        applyCompanyTypeDefaults();
      }
    }

    function renderAiPanel(data) {
      if (!aiPanel) return;
      if (!data || data.disabled || !data.detected_document_type) {
        aiPanel.hidden = true;
        state.aiSuggestions = null;
        return;
      }
      state.aiSuggestions = data;
      aiPanel.hidden = false;
      var detected = page.querySelector('[data-dms-ai-detected]');
      var suggestions = page.querySelector('[data-dms-ai-suggestions]');
      var extracted = page.querySelector('[data-dms-ai-extracted]');
      var conf = Math.round(data.overall_confidence || 0);
      if (detected) {
        detected.innerHTML = '<div class="dms-ai-row"><span>Detected type</span><strong>' + esc(data.detected_document_type) + ' <span class="dms-ai-conf">' + conf + '%</span></strong></div>'
          + '<div class="dms-ai-row"><span>Module</span><strong>' + esc(data.detected_module || '—') + '</strong></div>';
      }
      if (suggestions) {
        suggestions.innerHTML = (data.suggestion_items || []).map(function (item) {
          return '<div class="dms-ai-row"><span>' + esc(item.label) + '</span><strong>' + esc(item.value) + '</strong></div>';
        }).join('');
      }
      if (extracted) {
        var fields = data.extracted_fields || [];
        extracted.innerHTML = fields.length
          ? fields.map(function (f) {
            return '<div class="dms-ai-row"><span>' + esc(f.field_label || f.field_key) + '</span><strong>' + esc(f.suggested_value || '—') + '</strong></div>';
          }).join('')
          : '<p class="dms-text-muted-sm">No extracted fields for this file type.</p>';
      }
    }

    function applyAiSuggestions(data) {
      if (!data) return;
      var s = data.suggestions || {};
      if (s.title) setField(page, 'title', s.title);
      if (s.document_type) setField(page, 'document_type', s.document_type);
      if (s.module_name) {
        var dept = Object.keys(DEPT_MODULE).find(function (k) { return DEPT_MODULE[k] === s.module_name; });
        if (dept) setField(page, 'department', dept);
      }
      if (s.classification || s.confidentiality) setField(page, 'visibility', s.classification || s.confidentiality);
      if (s.linked_record_no) setField(page, 'linked_record_id', s.linked_record_no);
      var approvalOpt = page.querySelector('[data-dms-upload-option="approval"]');
      if (approvalOpt && s.approval_required === 'Yes') approvalOpt.checked = true;
      toast('AI suggestions applied — please review before upload', 'info');
    }

    function fetchAiSuggestions(fileName) {
      var dept = (page.querySelector('[name="department"]') || {}).value || '';
      var moduleName = 'HRMS';
      setStatus('Analyzing file metadata…');
      apiFetch('upload-documents/suggest-metadata?file_name=' + encodeURIComponent(fileName) + '&module_name=' + encodeURIComponent(moduleName))
        .then(function (res) {
          if (!res || !res.success) throw new Error((res && res.message) || 'AI analysis failed');
          renderAiPanel(res.data);
          applyAiSuggestions(res.data);
          setStatus('AI metadata ready — review and upload');
        })
        .catch(function (err) {
          renderAiPanel(null);
          setStatus('File selected — AI unavailable: ' + (err.message || 'unknown'));
        });
    }

    function renderQueue() {
      if (!queueEl) return;
      if (!state.files.length) { queueEl.innerHTML = ''; return; }
      queueEl.innerHTML = state.files.map(function (f, i) {
        return '<div class="dms-bulk-item"><span>' + esc(f.name) + ' · ' + Math.round(f.size / 1024) + ' KB</span>'
          + '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-remove-file="' + i + '">Remove</button></div>';
      }).join('');
    }

    function renderBulkQueue() {
      if (!bulkQueueEl) return;
      if (!state.bulkFiles.length) { bulkQueueEl.innerHTML = ''; return; }
      bulkQueueEl.innerHTML = state.bulkFiles.map(function (f) {
        return '<div class="dms-bulk-item"><span>' + esc(f.name) + '</span></div>';
      }).join('');
    }

    function pickFiles(files, isBulk) {
      var list = Array.prototype.slice.call(files || []);
      if (!list.length) return;
      if (isBulk) {
        state.bulkFiles = state.bulkFiles.concat(list).slice(0, 50);
        renderBulkQueue();
        toast(list.length + ' file(s) added to bulk queue', 'success');
        return;
      }
      state.files = [list[0]];
      renderQueue();
      setField(page, 'title', list[0].name.replace(/\.[^.]+$/, ''));
      if (dropzone) dropzone.classList.add('has-file');
      fetchAiSuggestions(list[0].name);
    }

    function bindDropzone(el, input, isBulk) {
      if (!el) return;
      ['dragenter', 'dragover'].forEach(function (ev) {
        el.addEventListener(ev, function (e) { e.preventDefault(); e.stopPropagation(); el.classList.add('is-dragover'); });
      });
      ['dragleave', 'drop'].forEach(function (ev) {
        el.addEventListener(ev, function (e) { e.preventDefault(); e.stopPropagation(); el.classList.remove('is-dragover'); });
      });
      el.addEventListener('drop', function (e) {
        e.stopPropagation();
        pickFiles(e.dataTransfer.files, isBulk);
      });
      el.addEventListener('click', function (e) {
        e.stopPropagation();
        if (input) input.click();
      });
    }

    bindDropzone(dropzone, fileInput, false);
    bindDropzone(dropzoneBulk, bulkInput, true);

    if (fileInput) {
      fileInput.addEventListener('change', function (e) {
        e.stopPropagation();
        pickFiles(fileInput.files, false);
      });
    }
    if (bulkInput) {
      bulkInput.addEventListener('change', function () { pickFiles(bulkInput.files, true); });
    }

    page.addEventListener('click', function (e) {
      var rm = e.target.closest('[data-dms-remove-file]');
      if (rm) {
        e.stopPropagation();
        state.files.splice(parseInt(rm.getAttribute('data-dms-remove-file'), 10), 1);
        renderQueue();
        renderAiPanel(null);
        if (!state.files.length && dropzone) dropzone.classList.remove('has-file');
        setStatus('Ready to upload');
      }
      if (e.target.closest('[data-dms-apply-ai]')) {
        e.preventDefault();
        applyAiSuggestions(state.aiSuggestions);
      }
      if (e.target.closest('[data-dms-reject-ai]')) {
        e.preventDefault();
        renderAiPanel(null);
        toast('AI suggestions dismissed', 'info');
      }
    });

    function buildFormData(asDraft) {
      var form = page.querySelector('[data-dms-upload-form]');
      var fd = form ? new FormData(form) : new FormData();
      var dept = fd.get('department') || '';
      var scope = fd.get('document_scope') || 'erp_record';
      if (scope === 'company_general') {
        var defaults = currentCompanyTypeDefaults() || {};
        fd.set('module_name', 'Company');
        fd.set('department', fd.get('department') || defaults.default_department || 'Administration');
        if (!fd.get('document_type') && defaults.label) fd.set('document_type', defaults.label);
        if (!fd.get('company_document_category') && defaults.category) fd.set('company_document_category', defaults.category);
        if (!fd.get('compliance_area') && defaults.compliance_area) fd.set('compliance_area', defaults.compliance_area);
        if (!fd.get('security_level') && defaults.default_security_level) fd.set('security_level', defaults.default_security_level);
        if (!fd.get('renewal_reminder_days') && defaults.renewal_reminder_days) fd.set('renewal_reminder_days', defaults.renewal_reminder_days);
        if (!fd.get('criticality') && defaults.criticality) fd.set('criticality', defaults.criticality);
        if (!fd.get('expiry_date') && fd.get('valid_to')) fd.set('expiry_date', fd.get('valid_to'));
        var companyNo = fd.get('company_document_no') || fd.get('registration_no') || fd.get('license_no') || fd.get('policy_no') || fd.get('external_document_no') || '';
        if (companyNo) fd.set('linked_record_id', companyNo);
        fd.set('related_record_type', fd.get('document_type') || defaults.label || 'Company Document');
      } else {
        var explicitModule = fd.get('module_name') || (state.erpContext && state.erpContext.module_name) || '';
        fd.set('module_name', 'HRMS');
        if (state.erpContext) {
          fd.set('related_record_type', fd.get('related_record_type') || state.erpContext.record_type || 'ERP Record');
          fd.set('related_record_id', fd.get('related_record_id') || state.erpContext.record_id || state.erpContext.record_no);
          fd.set('related_record_no', fd.get('related_record_no') || state.erpContext.record_no);
          fd.set('linked_record_id', fd.get('linked_record_id') || state.erpContext.record_no);
          fd.set('record_title', fd.get('record_title') || state.erpContext.record_title || state.erpContext.record_no);
          fd.set('source_type', fd.get('source_type') || 'erp');
        }
      }
      if (!fd.get('document_type') && fd.get('type')) {
        fd.set('document_type', fd.get('type'));
      }
      if (fd.get('category') && !fd.get('company_document_category')) {
        fd.set('company_document_category', fd.get('category'));
      }
      fd.delete('type');
      fd.delete('category');
      fd.delete('folder');
      var vis = fd.get('visibility') || 'Internal';
      fd.set('classification', vis);
      fd.delete('visibility');
      fd.set('document_scope', scope);
      fd.set('source_type', fd.get('source_type') || 'manual_upload');
      fd.set('security_level', fd.get('security_level') || (String(vis).toLowerCase() === 'restricted' ? 'restricted' : 'internal'));
      fd.set('retention_status', fd.get('retention_status') || 'active');
      fd.set('status', asDraft ? 'Draft' : 'In Review');
      var approvalOpt = page.querySelector('[data-dms-upload-option="approval"]');
      var signatureRouteOpt = page.querySelector('[data-dms-upload-option="signature-routing"]');
      var manualSignatureOpt = page.querySelector('[data-dms-upload-option="manual-signature"]');
      fd.set('send_approval', approvalOpt && approvalOpt.checked ? '1' : '0');
      fd.set('signature_auto_detect', '1');
      fd.set('signature_routing_consent', signatureRouteOpt && signatureRouteOpt.checked ? '1' : '0');
      fd.set('request_esign', manualSignatureOpt && manualSignatureOpt.checked ? '1' : '0');
      fd.set('manual_signature_request', manualSignatureOpt && manualSignatureOpt.checked ? '1' : '0');
      var ocrOpt = page.querySelector('[data-dms-upload-option="ocr"]');
      fd.set('request_ocr', ocrOpt && ocrOpt.checked ? '1' : '0');
      var ocrProvider = page.querySelector('[data-dms-ocr-provider]');
      fd.set('ocr_provider', ocrProvider && ocrProvider.value ? ocrProvider.value : 'mock_ocr');
      if (state.files[0]) {
        fd.set('file', state.files[0], state.files[0].name);
        fd.set('file_name', state.files[0].name);
      }
      return fd;
    }

    function validateUpload(fd) {
      if (!state.files.length) {
        toast('Please select a file to upload', 'error');
        return false;
      }
      var ext = state.files[0].name.split('.').pop().toLowerCase();
      var allowed = state.bootstrap && state.bootstrap.allowed_extensions
        ? state.bootstrap.allowed_extensions
        : ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg', 'txt'];
      if (allowed.indexOf(ext) === -1) {
        toast('File type .' + ext + ' is not allowed. Use: ' + allowed.join(', '), 'error');
        return false;
      }
      if (!String(fd.get('title') || '').trim()) {
        toast('Title is required', 'error');
        return false;
      }
      if (!String(fd.get('document_type') || '').trim()) {
        toast('Document type is required', 'error');
        return false;
      }
      if (String(fd.get('document_scope') || '') === 'company_general' && !String(fd.get('company_document_type') || '').trim()) {
        toast('Company document type is required', 'error');
        return false;
      }
      return true;
    }

    function runProgress() {
      if (progressWrap) progressWrap.hidden = false;
      if (progressBar) {
        progressBar.classList.remove('is-complete');
        void progressBar.offsetWidth;
        progressBar.classList.add('is-complete');
      }
    }

    function resetUpload() {
      state.files = [];
      state.aiSuggestions = null;
      renderQueue();
      renderAiPanel(null);
      if (dropzone) dropzone.classList.remove('has-file');
      if (progressWrap) progressWrap.hidden = true;
      if (progressBar) progressBar.classList.remove('is-complete');
      var form = page.querySelector('[data-dms-upload-form]');
      if (form) form.reset();
      toggleCompanyDocumentMode();
      applyUploadErpContext(page, state.erpContext);
      setStatus(state.erpContext ? 'Ready to upload against ERP record' : 'Ready to upload');
    }

    function afterUploadSuccess(docId, message, signatureRouting) {
      var routed = signatureRouting && signatureRouting.routed;
      var needsSignature = signatureRouting && signatureRouting.requires_signature;
      toast(message || 'Document uploaded successfully', routed ? 'success' : 'success');
      setStatus(routed ? 'Upload complete — moved to Approvals for signature' : 'Upload complete');
      if (window.DMSDemo && window.DMSDemo.refreshDocuments) {
        window.DMSDemo.refreshDocuments();
      }
      if (docId) {
        sessionStorage.setItem('dms_highlight_doc', String(docId));
      }

      function finishTo(pageSlug, info) {
        resetUpload();
        if (window.DMS) {
          setTimeout(function () {
            window.DMS.loadPage(pageSlug);
            toast(info, 'info');
          }, 800);
        }
      }

      if (routed) {
        finishTo('approvals', 'Opening Approvals — document is waiting for signature processing');
        return;
      }

      if (needsSignature && docId) {
        var reason = signatureRouting.reason || 'DMS detected that this document needs a signature.';
        var ok = window.confirm(reason + '\n\nMove this document to Approvals for signature now?');
        if (ok) {
          apiFetch('signature-routing/confirm', { method: 'POST', body: JSON.stringify({ document_id: docId }) })
            .then(function (res) {
              if (!res || !res.success) throw new Error((res && res.message) || 'Signature routing failed');
              toast('Document moved to Approvals for signature', 'success');
              finishTo('approvals', 'Opening Approvals — document is waiting for signature processing');
            })
            .catch(function (err) {
              toast(err.message || 'Could not route signature request', 'error');
              finishTo('document-library', 'Opening Document Library to view your upload');
            });
          return;
        }
      }

      finishTo('document-library', 'Opening Document Library to view your upload');
    }

    function submitUpload(asDraft) {
      var fd = buildFormData(asDraft);
      if (!validateUpload(fd)) return;
      setStatus('Uploading to server…');
      runProgress();
      apiFetch('upload-documents/upload', { method: 'POST', body: fd })
        .then(function (res) {
          if (!res || !res.success) throw new Error((res && res.message) || 'Upload failed');
          var inner = res.data || {};
          if (inner.success === false) throw new Error(inner.message || 'Upload failed');
          var docId = inner.document_id || inner.id || '';
          var msg = inner.message || (asDraft ? 'Draft saved' : 'Document uploaded successfully');
          if (inner.ocr && inner.ocr.success) msg += ' OCR: ' + (inner.ocr.ocr_status || 'processed') + '.';
          afterUploadSuccess(docId, msg, inner.signature_routing || null);
        })
        .catch(function (err) {
          toast(err.message || 'Upload failed — check file type and database connection', 'error');
          setStatus('Upload failed: ' + (err.message || 'unknown error'));
          if (progressBar) progressBar.classList.remove('is-complete');
        });
    }

    function submitBulk() {
      if (!state.bulkFiles.length) {
        toast('Add files to the bulk queue first', 'error');
        return;
      }
      var dept = (page.querySelector('[data-dms-field="bulk-department"]') || {}).value || '';
      var moduleName = 'HRMS';
      var bulkBar = page.querySelector('[data-dms-bulk-progress-bar]');
      var bulkProgress = page.querySelector('[data-dms-bulk-progress]');
      if (bulkProgress) bulkProgress.hidden = false;
      var uploaded = 0;
      var chain = Promise.resolve();
      state.bulkFiles.forEach(function (file) {
        chain = chain.then(function () {
          var fd = new FormData();
          fd.set('file', file, file.name);
          fd.set('file_name', file.name);
          fd.set('title', file.name.replace(/\.[^.]+$/, ''));
          fd.set('document_type', 'General');
          fd.set('module_name', moduleName);
          fd.set('department', dept);
          fd.set('status', 'Draft');
          fd.set('send_approval', '0');
          fd.set('signature_auto_detect', '1');
          fd.set('signature_routing_consent', '0');
          fd.set('request_esign', '0');
          fd.set('manual_signature_request', '0');
          fd.set('document_scope', 'erp_record');
          fd.set('source_type', 'manual_upload');
          fd.set('security_level', 'internal');
          fd.set('retention_status', 'active');
          return apiFetch('upload-documents/upload', { method: 'POST', body: fd }).then(function (res) {
            if (res && res.success && res.data && res.data.success !== false) uploaded++;
          });
        });
      });
      chain.then(function () {
        if (bulkBar) bulkBar.classList.add('is-complete');
        toast(uploaded + ' of ' + state.bulkFiles.length + ' files uploaded', uploaded > 0 ? 'success' : 'error');
        state.bulkFiles = [];
        renderBulkQueue();
        if (uploaded > 0 && window.DMS) window.DMS.loadPage('document-library');
      }).catch(function (err) {
        toast(err.message || 'Bulk upload failed', 'error');
      });
    }

    var scopeSelect = page.querySelector('[name="document_scope"]');
    if (scopeSelect) scopeSelect.addEventListener('change', toggleCompanyDocumentMode);
    var companyTypeSelect = page.querySelector('[name="company_document_type"]');
    if (companyTypeSelect) companyTypeSelect.addEventListener('change', applyCompanyTypeDefaults);
    toggleCompanyDocumentMode();

    var submitBtn = page.querySelector('[data-dms-upload-submit]');
    if (submitBtn) {
      submitBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopImmediatePropagation();
        submitUpload(false);
      });
    }
    var draftBtn = page.querySelector('[data-dms-upload-save-draft]');
    if (draftBtn) {
      draftBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopImmediatePropagation();
        submitUpload(true);
      });
    }
    var bulkBtn = page.querySelector('[data-dms-upload-submit-bulk]');
    if (bulkBtn) {
      bulkBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopImmediatePropagation();
        submitBulk();
      });
    }
    var resetBtn = page.querySelector('[data-dms-upload-reset]');
    if (resetBtn) resetBtn.addEventListener('click', resetUpload);
  }

  /* ─── Approvals (unchanged core) ─── */
  function initApprovals(page) {
    if (!page || page.getAttribute('data-dms-page') !== 'approvals') return;

    function updateRowAfterAction(row, status) {
      if (!row) return;
      var chip = row.querySelector('.dms-chip');
      if (chip) {
        chip.textContent = status;
        chip.className = 'dms-chip dms-chip--' + (status === 'Approved' ? 'approved' : (status === 'Rejected' ? 'rejected' : 'pending'));
      }
      if (status === 'Approved' || status === 'Rejected') {
        setTimeout(function () { row.remove(); }, 600);
      }
    }

    function postApproval(action, el) {
      var documentId = resolveDbId(el);
      var approvalId = resolveApprovalId(el);
      var needsComment = action === 'reject' || action === 'request_changes';
      var comments = '';

      function send() {
        if (documentId <= 0 && approvalId <= 0) {
          var status = action === 'approve' ? 'Approved' : (action === 'reject' ? 'Rejected' : 'Changes Requested');
          toast('Approval recorded for demo document (not in database)', 'success');
          updateRowAfterAction(el.closest('tr'), status);
          return;
        }
        var body = { action: action, document_id: documentId, comments: comments };
        if (approvalId > 0) body.approval_id = approvalId;
        var endpoint = action === 'approve' ? 'approvals-esign/approve'
          : (action === 'reject' ? 'approvals-esign/reject' : 'approvals-esign/request-changes');
        apiFetch(endpoint, { method: 'POST', body: body })
          .then(function (res) {
            if (!res || !res.success) throw new Error((res && res.message) || 'Action failed');
            var status = action === 'approve' ? 'Approved' : (action === 'reject' ? 'Rejected' : 'Changes Requested');
            toast((res.data && res.data.message) || ('Document ' + status.toLowerCase()), 'success');
            updateRowAfterAction(el.closest('tr'), status);
            if (window.DMSDemo && window.DMSDemo.refreshDocuments) window.DMSDemo.refreshDocuments();
          })
          .catch(function (err) { toast(err.message || 'Approval action failed', 'error'); });
      }

      if (needsComment && window.DMSDemo && window.DMSDemo.openModal) {
        window.DMSDemo.openModal(
          action === 'reject' ? 'Reject document' : 'Request changes',
          '<label class="dms-label">Comment (required)<textarea class="dms-input" rows="3" data-dms-approval-comment placeholder="Explain your decision…"></textarea></label>',
          '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-modal-close>Cancel</button>'
            + '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-approval-comment-submit>Submit</button>'
        );
        var submitBtn = document.querySelector('[data-dms-approval-comment-submit]');
        if (submitBtn) {
          submitBtn.onclick = function () {
            var ta = document.querySelector('[data-dms-approval-comment]');
            comments = ta ? String(ta.value || '').trim() : '';
            if (!comments) { toast('Comment is required', 'error'); return; }
            if (window.DMSDemo.closeModal) window.DMSDemo.closeModal();
            send();
          };
        }
      } else {
        send();
      }
    }

    page.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-dms-approval-action]');
      if (!btn) return;
      e.preventDefault();
      e.stopPropagation();
      postApproval(btn.getAttribute('data-dms-approval-action'), btn);
    });

    apiFetch('approvals-esign/data').then(function (res) {
      if (!res || !res.success || !res.data) return;
      var stats = res.data.stats || {};
      var kpis = page.querySelectorAll('.dms-kpi-card-value');
      if (kpis.length >= 4 && stats.pending !== undefined) {
        kpis[0].textContent = String(stats.pending);
        if (stats.approved !== undefined) kpis[1].textContent = String(stats.approved);
        if (stats.rejected !== undefined) kpis[2].textContent = String(stats.rejected);
        if (stats.overdue !== undefined) kpis[3].textContent = String(stats.overdue);
        else if (stats.overdue_sla !== undefined) kpis[3].textContent = String(stats.overdue_sla);
      }
      var queue = (res.data.approval_queue && res.data.approval_queue.queue) ? res.data.approval_queue.queue : [];
      if (queue.length && res.data.approval_queue.source === 'database') {
        var tbody = page.querySelector('[data-dms-approval-pending-body]');
        if (tbody) {
          tbody.innerHTML = queue.map(function (item) {
            return '<tr data-dms-doc-row data-doc-id="' + esc(String(item.document_id)) + '" data-db-id="' + esc(String(item.document_id)) + '" data-approval-id="' + esc(String(item.id)) + '">'
              + '<td data-label="Document"><strong>' + esc(item.title) + '</strong></td>'
              + '<td data-label="Department">' + esc(item.module || '—') + '</td>'
              + '<td data-label="Owner">' + esc(item.approver_name || '—') + '</td>'
              + '<td data-label="Submitted">' + esc(item.requested_at || item.created_at || '—') + '</td>'
              + '<td data-label="Status"><span class="dms-chip dms-chip--pending">' + esc(item.status) + '</span></td>'
              + '<td data-label="Priority"><span class="dms-chip">Normal</span></td>'
              + '<td data-label="Actions"><div class="dms-table-actions">'
              + '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-action="preview" data-doc-id="' + esc(String(item.document_id)) + '">Review</button>'
              + '<button type="button" class="dms-btn dms-btn-sm dms-btn-success" data-dms-approval-action="approve" data-db-id="' + esc(String(item.document_id)) + '" data-approval-id="' + esc(String(item.id)) + '">Approve</button>'
              + '<button type="button" class="dms-btn dms-btn-sm dms-btn-danger" data-dms-approval-action="reject" data-db-id="' + esc(String(item.document_id)) + '" data-approval-id="' + esc(String(item.id)) + '">Reject</button>'
              + '</div></td></tr>';
          }).join('');
        }
      }
    }).catch(function () {});
  }

  function initPage(root) {
    root = root || document.getElementById('dmsPageContent');
    if (!root) return;
    var page = root.querySelector('[data-dms-page]');
    if (!page) return;
    initUploadCenter(page);
    initApprovals(page);
  }

  document.addEventListener('dms:page-loaded', function () {
    initPage(document.getElementById('dmsPageContent'));
  });

  if (document.readyState !== 'loading') {
    initPage(document.getElementById('dmsPageContent'));
  } else {
    document.addEventListener('DOMContentLoaded', function () {
      initPage(document.getElementById('dmsPageContent'));
    });
  }
})(window, document);
