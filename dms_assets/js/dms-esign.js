/* DMS Internal ERP E-Sign — signature profile, consent signing, pending queue */
(function (window, document) {
  'use strict';

  var profileCache = null;

  function apiFetch(path, opts) {
    if (window.DMS && window.DMS.apiFetch) return window.DMS.apiFetch(path, opts);
    return Promise.reject(new Error('DMS API unavailable'));
  }

  function toast(msg, type) {
    if (window.DMS && window.DMS.showToast) window.DMS.showToast(msg, type || 'info');
  }

  function esc(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function chipHtml(value) {
    var v = esc(value || '—');
    var cls = 'dms-chip';
    var lower = String(value || '').toLowerCase();
    if (lower.indexOf('signed') !== -1 || lower.indexOf('complete') !== -1) cls += ' dms-chip--approved';
    else if (lower.indexOf('pending') !== -1 || lower.indexOf('await') !== -1) cls += ' dms-chip--pending';
    else if (lower.indexOf('reject') !== -1) cls += ' dms-chip--rejected';
    return '<span class="' + cls + '">' + v + '</span>';
  }

  function openModal(title, bodyHtml, footerHtml) {
    if (window.DMSDemo && window.DMSDemo.openModal) {
      window.DMSDemo.openModal(title, bodyHtml, footerHtml);
      return;
    }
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
    if (window.DMSDemo && window.DMSDemo.closeModal) window.DMSDemo.closeModal();
    else {
      var modal = document.getElementById('dmsModal');
      var backdrop = document.querySelector('[data-dms-modal-backdrop]');
      if (modal) modal.hidden = true;
      if (backdrop) backdrop.hidden = true;
      document.body.style.overflow = '';
    }
  }

  function resolveDbId(id) {
    var n = parseInt(String(id || '').replace(/[^0-9]/g, ''), 10);
    if (n > 0) return n;
    var row = document.querySelector('[data-dms-doc-row][data-doc-id="' + id + '"]');
    if (row) {
      var dbId = parseInt(row.getAttribute('data-db-id') || '0', 10);
      if (dbId > 0) return dbId;
    }
    return 0;
  }

  /* ─── Signature canvas ─── */
  function initSignatureCanvas(canvas) {
    if (!canvas || canvas._dmsSigCanvasReady) return;
    canvas._dmsSigCanvasReady = true;
    var ctx = canvas.getContext('2d');
    var drawing = false;
    var lastX = 0;
    var lastY = 0;
    canvas._dmsHasInk = false;

    function pos(e) {
      var rect = canvas.getBoundingClientRect();
      var scaleX = canvas.width / rect.width;
      var scaleY = canvas.height / rect.height;
      var clientX = e.touches && e.touches[0] ? e.touches[0].clientX : e.clientX;
      var clientY = e.touches && e.touches[0] ? e.touches[0].clientY : e.clientY;
      return { x: (clientX - rect.left) * scaleX, y: (clientY - rect.top) * scaleY };
    }

    function start(e) {
      e.preventDefault();
      drawing = true;
      var p = pos(e);
      lastX = p.x;
      lastY = p.y;
    }

    function move(e) {
      if (!drawing) return;
      e.preventDefault();
      var p = pos(e);
      ctx.strokeStyle = '#111827';
      ctx.lineWidth = 2.4;
      ctx.lineCap = 'round';
      ctx.lineJoin = 'round';
      ctx.beginPath();
      ctx.moveTo(lastX, lastY);
      ctx.lineTo(p.x, p.y);
      ctx.stroke();
      lastX = p.x;
      lastY = p.y;
      canvas._dmsHasInk = true;
    }

    function end() { drawing = false; }

    canvas.addEventListener('mousedown', start);
    canvas.addEventListener('mousemove', move);
    canvas.addEventListener('mouseup', end);
    canvas.addEventListener('mouseleave', end);
    canvas.addEventListener('touchstart', start, { passive: false });
    canvas.addEventListener('touchmove', move, { passive: false });
    canvas.addEventListener('touchend', end);

    canvas._dmsClearCanvas = function () {
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      ctx.fillStyle = '#ffffff';
      ctx.fillRect(0, 0, canvas.width, canvas.height);
      canvas._dmsHasInk = false;
    };
    canvas._dmsClearCanvas();
  }

  function canvasHasInk(canvas) {
    return !!(canvas && canvas._dmsHasInk);
  }

  function fieldValue(root, name) {
    var el = root.querySelector('[data-dms-signature-field="' + name + '"]');
    return el ? String(el.value || '').trim() : '';
  }

  function renderProfilePreview(previewEl, profile) {
    if (!previewEl) return;
    if (!profile || (!profile.signature_url && !profile.signature_image_path)) {
      previewEl.innerHTML = '<span class="dms-text-muted-sm">No saved signature yet.</span>';
      return;
    }
    var url = profile.signature_url || '';
    if (!url && profile.signature_image_path && profile.signature_image_path.indexOf('db://') !== 0) {
      var base = (window.DMS_CONFIG && window.DMS_CONFIG.baseUrl) ? window.DMS_CONFIG.baseUrl.replace(/\/$/, '') : '';
      url = base + '/' + String(profile.signature_image_path).replace(/^\//, '');
    }
    if (url) {
      previewEl.innerHTML = '<img src="' + esc(url) + '" alt="Saved signature" style="max-height:56px;max-width:100%;object-fit:contain;">';
    } else if (profile.signature_text || profile.typed_signature) {
      previewEl.innerHTML = '<span style="font-family:Georgia,serif;font-size:28px;">' + esc(profile.signature_text || profile.typed_signature) + '</span>';
    } else {
      previewEl.innerHTML = '<span class="dms-text-muted-sm">Signature saved in database.</span>';
    }
  }

  function renderPendingTable(tbody, requests) {
    if (!tbody) return;
    requests = requests || [];
    if (!requests.length) {
      tbody.innerHTML = '<tr><td colspan="4" class="dms-empty-hint">No pending signatures for you.</td></tr>';
      return;
    }
    tbody.innerHTML = requests.map(function (r) {
      var docId = r.document_id || '';
      var title = r.document_title || r.title || r.file_name || ('Document #' + docId);
      var reqId = r.id || r.request_id || '';
      var status = r.esign_status || r.request_status || 'Pending';
      if (String(status).toLowerCase() === 'signed') return '';
      return '<tr data-dms-esign-pending-row data-document-id="' + esc(docId) + '" data-request-id="' + esc(reqId) + '">'
        + '<td data-label="Document"><strong>' + esc(title) + '</strong><br><span class="dms-text-muted-sm">' + esc(r.document_no || '') + '</span></td>'
        + '<td data-label="Signer">' + esc(r.signer_name || '—') + '</td>'
        + '<td data-label="Status">' + chipHtml(status) + '</td>'
        + '<td data-label="Action">'
        + '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-esign-sign data-document-id="' + esc(docId) + '" data-request-id="' + esc(reqId) + '">Sign</button> '
        + '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="preview" data-doc-id="' + esc(docId) + '">Open</button>'
        + '</td></tr>';
    }).filter(Boolean).join('') || '<tr><td colspan="4" class="dms-empty-hint">No pending signatures for you.</td></tr>';

    tbody.querySelectorAll('[data-dms-esign-sign]').forEach(function (btn) {
      if (btn._dmsEsignSignBound) return;
      btn._dmsEsignSignBound = true;
      btn.addEventListener('click', function () {
        openSignFlow({
          documentId: btn.getAttribute('data-document-id'),
          requestId: btn.getAttribute('data-request-id') || ''
        });
      });
    });
  }

  function loadSignatureCenter(root) {
    root = root || document.querySelector('[data-dms-page="settings"]');
    if (!root) return Promise.resolve();

    var statusEl = root.querySelector('[data-dms-signature-profile-status]');
    var pendingBody = root.querySelector('[data-dms-signature-pending]');
    var previewEl = root.querySelector('[data-dms-signature-preview]');

    return apiFetch('esign/signatures/data').then(function (res) {
      if (!res || !res.success) throw new Error((res && res.message) || 'Failed to load signature profile');
      var data = res.data || {};
      profileCache = data.profile || null;
      var stats = data.stats || {};

      if (statusEl) {
        if (profileCache && (profileCache.id || profileCache.signature_image_path)) {
          statusEl.className = 'dms-inline-alert dms-inline-alert--success';
          statusEl.textContent = 'Signature profile active for ' + (profileCache.user_name || profileCache.signer_name || 'you') + '.';
        } else {
          statusEl.className = 'dms-inline-alert dms-inline-alert--warning';
          statusEl.textContent = 'No signature profile yet. Draw, upload, or type your signature and click Save.';
        }
      }

      if (profileCache) {
        var nameEl = root.querySelector('[data-dms-signature-field="signer_name"]');
        var roleEl = root.querySelector('[data-dms-signature-field="signer_role"]');
        var emailEl = root.querySelector('[data-dms-signature-field="signer_email"]');
        var typedEl = root.querySelector('[data-dms-signature-field="typed_signature"]');
        if (nameEl && profileCache.user_name) nameEl.value = profileCache.user_name;
        if (roleEl && profileCache.user_role) roleEl.value = profileCache.user_role;
        if (emailEl && profileCache.user_email) emailEl.value = profileCache.user_email;
        if (typedEl && (profileCache.signature_text || profileCache.typed_signature)) {
          typedEl.value = profileCache.signature_text || profileCache.typed_signature;
        }
      }

      renderProfilePreview(previewEl, profileCache);
      renderPendingTable(pendingBody, data.pending_for_me || []);

      var summary = root.querySelector('[data-dms-esign-evidence-summary]');
      if (summary && stats.my_pending !== undefined) {
        var kpi = summary.querySelector('[data-dms-kpi-my-pending]');
        if (!kpi) {
          var extra = document.createElement('div');
          extra.className = 'dms-kpi-card';
          extra.style.minHeight = 'auto';
          extra.setAttribute('data-dms-kpi-my-pending', '1');
          extra.innerHTML = '<div class="dms-kpi-card-label">My pending</div><div class="dms-kpi-card-value" style="font-size:20px;">' + esc(stats.my_pending) + '</div><div class="dms-kpi-card-sub">Awaiting your signature</div>';
          summary.appendChild(extra);
        }
      }
    }).catch(function (err) {
      if (statusEl) {
        statusEl.className = 'dms-inline-alert dms-inline-alert--warning';
        statusEl.textContent = err.message || 'Could not load signature profile.';
      }
    });
  }

  function saveSignatureProfile(root) {
    root = root || document.querySelector('[data-dms-page="settings"]');
    if (!root) return Promise.reject(new Error('Settings page not found'));

    var canvas = root.querySelector('[data-dms-signature-canvas]');
    var fileInput = root.querySelector('[data-dms-signature-file]');
    var statusEl = root.querySelector('[data-dms-signature-profile-status]');
    var previewEl = root.querySelector('[data-dms-signature-preview]');
    var saveBtn = root.querySelector('[data-dms-signature-profile-save]');

    var signerName = fieldValue(root, 'signer_name');
    if (!signerName) {
      toast('Signer name is required', 'error');
      return Promise.reject(new Error('Signer name required'));
    }

    var fd = new FormData();
    fd.append('signer_name', signerName);
    fd.append('signer_role', fieldValue(root, 'signer_role') || 'Authorized Signer');
    fd.append('signer_email', fieldValue(root, 'signer_email'));
    fd.append('typed_signature', fieldValue(root, 'typed_signature') || signerName);
    fd.append('stamp_style', fieldValue(root, 'stamp_style') || 'name');
    fd.append('signature_style', fieldValue(root, 'stamp_style') || 'name');

    var pin = fieldValue(root, 'verification_pin');
    if (pin) fd.append('verification_pin', pin);

    if (fileInput && fileInput.files && fileInput.files[0]) {
      fd.append('signature_file', fileInput.files[0]);
    } else if (canvas && canvasHasInk(canvas)) {
      try { fd.append('signature_data_url', canvas.toDataURL('image/png')); } catch (e) { /* ignore */ }
    }

    if (saveBtn) { saveBtn.disabled = true; saveBtn.textContent = 'Saving…'; }
    if (statusEl) statusEl.textContent = 'Saving signature profile…';

    return apiFetch('esign/signatures/profile', { method: 'POST', body: fd }).then(function (res) {
      if (!res || !res.success) throw new Error((res && res.message) || 'Save failed');
      profileCache = (res.data && res.data.profile) ? res.data.profile : profileCache;
      toast('Signature profile saved', 'success');
      if (statusEl) {
        statusEl.className = 'dms-inline-alert dms-inline-alert--success';
        statusEl.textContent = 'Signature profile saved successfully.';
      }
      renderProfilePreview(previewEl, profileCache);
      if (fileInput) fileInput.value = '';
      return res;
    }).catch(function (err) {
      toast(err.message || 'Failed to save signature profile', 'error');
      if (statusEl) {
        statusEl.className = 'dms-inline-alert dms-inline-alert--warning';
        statusEl.textContent = err.message || 'Save failed.';
      }
      throw err;
    }).finally(function () {
      if (saveBtn) { saveBtn.disabled = false; saveBtn.textContent = 'Save Signature'; }
    });
  }

  function openSignFlow(options) {
    options = options || {};
    var documentId = resolveDbId(options.documentId);
    var requestId = parseInt(String(options.requestId || '0'), 10) || 0;
    var docTitle = options.title || '';

    if (documentId <= 0) {
      toast('This document is not in the database yet. Upload it first to enable e-sign.', 'warning');
      return;
    }

    function showConsentModal(hasProfile) {
      if (!hasProfile) {
        openModal('Signature profile required',
          '<p>Create your signature profile in <strong>Settings → E-Sign Evidence</strong> before signing documents.</p>',
          '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-modal-close>Cancel</button>'
            + '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-esign-goto-settings>Go to Settings</button>');
        var gotoBtn = document.querySelector('[data-dms-esign-goto-settings]');
        if (gotoBtn) {
          gotoBtn.onclick = function () {
            closeModal();
            if (window.DMS) window.DMS.loadPage('settings');
          };
        }
        return;
      }

      openModal('Sign document',
        '<p class="dms-text-muted-sm" style="margin-bottom:12px;">You are about to electronically sign <strong>' + esc(docTitle || ('Document #' + documentId)) + '</strong>. A stamped PDF will be saved as a new version with full audit evidence.</p>'
          + '<label class="dms-label" style="display:flex;gap:8px;align-items:flex-start;margin-bottom:12px;"><input type="checkbox" data-dms-esign-consent> <span>I agree to electronically sign this document and understand this creates a legally binding internal ERP signature record.</span></label>'
          + '<label class="dms-label">Signing password <span class="dms-text-muted-sm">(set in signature profile; min 4 chars)</span><input type="password" class="dms-input" data-dms-esign-password placeholder="Enter your signing password" autocomplete="current-password"></label>'
          + '<label class="dms-label" style="margin-top:8px;">OTP code <span class="dms-text-muted-sm">(optional)</span><input type="text" class="dms-input" data-dms-esign-otp placeholder="Optional verification code" maxlength="8"></label>',
        '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-modal-close>Cancel</button>'
          + '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-esign-confirm-sign>Sign document</button>');

      var confirmBtn = document.querySelector('[data-dms-esign-confirm-sign]');
      if (!confirmBtn) return;
      confirmBtn.onclick = function () {
        var consent = document.querySelector('[data-dms-esign-consent]');
        var pwdEl = document.querySelector('[data-dms-esign-password]');
        var otpEl = document.querySelector('[data-dms-esign-otp]');
        if (!consent || !consent.checked) { toast('Consent is required before signing', 'error'); return; }
        var pwd = pwdEl ? String(pwdEl.value || '') : '';
        if (pwd.length < 4) { toast('Enter your signing password (min 4 characters)', 'error'); return; }
        confirmBtn.disabled = true;
        confirmBtn.textContent = 'Signing…';
        submitSign({
          document_id: documentId,
          request_id: requestId,
          consent_confirmed: 1,
          consent_text: 'I agree to electronically sign this document.',
          sign_password: pwd,
          otp_code: otpEl ? String(otpEl.value || '').trim() : ''
        }).then(function () {
          closeModal();
        }).catch(function () {
          confirmBtn.disabled = false;
          confirmBtn.textContent = 'Sign document';
        });
      };
    }

    if (profileCache && (profileCache.id || profileCache.signature_image_path)) {
      showConsentModal(true);
      return;
    }

    apiFetch('esign/signatures/data').then(function (res) {
      profileCache = (res && res.data && res.data.profile) ? res.data.profile : null;
      var hasProfile = !!(profileCache && (profileCache.id || profileCache.signature_image_path || profileCache.signature_text));
      showConsentModal(hasProfile);
    }).catch(function () { showConsentModal(false); });
  }

  function submitSign(payload) {
    return apiFetch('esign/signatures/sign', { method: 'POST', body: payload }).then(function (res) {
      if (!res || !res.success) throw new Error((res && res.message) || 'Signing failed');
      toast((res.data && res.data.message) || res.message || 'Document signed successfully', 'success');
      if (window.DMSDemo && window.DMSDemo.refreshDocuments) window.DMSDemo.refreshDocuments();
      if (window.DMSDemo && window.DMSDemo.reloadDocumentLibrary) window.DMSDemo.reloadDocumentLibrary();
      document.dispatchEvent(new CustomEvent('dms:esign-completed', { detail: res.data || {} }));
      return res;
    }).catch(function (err) {
      toast(err.message || 'Signing failed', 'error');
      throw err;
    });
  }

  function requestSignature(documentId) {
    documentId = resolveDbId(documentId);
    if (documentId <= 0) {
      toast('Upload this document to the database before requesting a signature.', 'warning');
      return Promise.reject(new Error('Invalid document'));
    }

    var shellUser = (window.DMS_SHELL_CONTEXT && window.DMS_SHELL_CONTEXT.user) ? window.DMS_SHELL_CONTEXT.user : {};
    var signerName = shellUser.name || 'Admin User';

    openModal('Request signature',
      '<p class="dms-text-muted-sm">Send document <strong>#' + esc(documentId) + '</strong> for internal e-sign.</p>'
        + '<label class="dms-label">Signer name<input class="dms-input" data-dms-esign-request-signer value="' + esc(signerName) + '"></label>'
        + '<label class="dms-label" style="margin-top:8px;">Signer role<input class="dms-input" data-dms-esign-request-role value="Authorized Signer"></label>'
        + '<label class="dms-label" style="margin-top:8px;">Reason<textarea class="dms-input" rows="2" data-dms-esign-request-reason placeholder="Why is a signature needed?">Signature requested from Document Library</textarea></label>',
      '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-modal-close>Cancel</button>'
        + '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-esign-request-submit>Send request</button>');

    return new Promise(function (resolve, reject) {
      var submitBtn = document.querySelector('[data-dms-esign-request-submit]');
      if (!submitBtn) { reject(new Error('Modal failed')); return; }
      submitBtn.onclick = function () {
        var nameEl = document.querySelector('[data-dms-esign-request-signer]');
        var roleEl = document.querySelector('[data-dms-esign-request-role]');
        var reasonEl = document.querySelector('[data-dms-esign-request-reason]');
        var userId = parseInt(String((shellUser.id || shellUser.user_id || 0)), 10) || 0;
        if (userId <= 0) {
          reject(new Error('Actor not resolved. Sign in again before requesting a signature.'));
          return;
        }
        submitBtn.disabled = true;
        apiFetch('esign/signatures/request', {
          method: 'POST',
          body: {
            document_id: documentId,
            signer_user_id: userId,
            signer_name: nameEl ? nameEl.value.trim() : signerName,
            signer_role: roleEl ? roleEl.value.trim() : 'Authorized Signer',
            reason: reasonEl ? reasonEl.value.trim() : 'Signature requested'
          }
        }).then(function (res) {
          if (!res || !res.success) throw new Error((res && res.message) || 'Request failed');
          toast('Signature request sent', 'success');
          closeModal();
          resolve(res);
        }).catch(function (err) {
          toast(err.message || 'Request failed', 'error');
          submitBtn.disabled = false;
          reject(err);
        });
      };
    });
  }

  function initSettingsSignature(root) {
    root = root || document.querySelector('[data-dms-page="settings"]');
    if (!root || root._dmsSigSettingsReady) return;
    root._dmsSigSettingsReady = true;

    var canvas = root.querySelector('[data-dms-signature-canvas]');
    if (canvas) initSignatureCanvas(canvas);

    root.querySelectorAll('[data-dms-signature-clear]').forEach(function (btn) {
      if (btn._dmsSigClearBound) return;
      btn._dmsSigClearBound = true;
      btn.addEventListener('click', function () {
        if (canvas && canvas._dmsClearCanvas) canvas._dmsClearCanvas();
      });
    });

    root.querySelectorAll('[data-dms-signature-profile-save]').forEach(function (btn) {
      if (btn._dmsSigSaveBound) return;
      btn._dmsSigSaveBound = true;
      btn.addEventListener('click', function () { saveSignatureProfile(root); });
    });

    root.querySelectorAll('[data-dms-signature-refresh]').forEach(function (btn) {
      if (btn._dmsSigRefreshBound) return;
      btn._dmsSigRefreshBound = true;
      btn.addEventListener('click', function () { loadSignatureCenter(root); });
    });

    var tab = root.querySelector('[data-dms-tab="esign-evidence"]');
    if (tab && !tab._dmsSigTabBound) {
      tab._dmsSigTabBound = true;
      tab.addEventListener('click', function () { setTimeout(function () { loadSignatureCenter(root); }, 80); });
    }

    if (root.querySelector('[data-dms-tab-panel="esign-evidence"].is-active')) {
      loadSignatureCenter(root);
    }
  }

  function initApprovalsPending(page) {
    if (!page) return;
    var tbody = page.querySelector('[data-dms-esign-pending-body]');
    if (!tbody) return;

    apiFetch('esign/signatures/pending').then(function (res) {
      if (!res || !res.success) return;
      renderPendingTable(tbody, res.data.requests || res.data.pending_for_me || []);
      var countEl = page.querySelector('[data-dms-esign-pending-count]');
      var reqs = (res.data.requests || []);
      if (countEl) countEl.textContent = String(reqs.length);
    }).catch(function () { /* ignore */ });
  }

  function bindDocumentActions() {
    if (document._dmsEsignActionsBound) return;
    document._dmsEsignActionsBound = true;
    document.addEventListener('click', function (e) {
      var signBtn = e.target.closest('[data-dms-esign-action="sign"]');
      if (signBtn) {
        e.preventDefault();
        e.stopPropagation();
        openSignFlow({
          documentId: signBtn.getAttribute('data-doc-id') || signBtn.getAttribute('data-document-id'),
          requestId: signBtn.getAttribute('data-request-id') || '',
          title: signBtn.getAttribute('data-doc-title') || ''
        });
        return;
      }
    });
  }

  document.addEventListener('dms:esign-completed', function () {
    if (window.DMSEsign && window.DMSEsign.loadSignatureCenter) {
      var settingsRoot = document.querySelector('[data-dms-page="settings"]');
      if (settingsRoot) window.DMSEsign.loadSignatureCenter(settingsRoot);
    }
  });

  document.addEventListener('dms:page-loaded', function (e) {
    var page = e.detail && e.detail.page;
    if (page === 'settings') {
      setTimeout(function () { initSettingsSignature(); }, 50);
    }
    if (page === 'approvals') {
      setTimeout(function () {
        initApprovalsPending(document.querySelector('[data-dms-page="approvals"]'));
      }, 50);
    }
  });

  bindDocumentActions();

  window.DMSEsign = {
    initSettingsSignature: initSettingsSignature,
    loadSignatureCenter: loadSignatureCenter,
    saveSignatureProfile: saveSignatureProfile,
    openSignFlow: openSignFlow,
    requestSignature: requestSignature,
    submitSign: submitSign,
    initApprovalsPending: initApprovalsPending,
    renderPendingTable: renderPendingTable,
    resolveDbId: resolveDbId,
    getProfile: function () { return profileCache; }
  };
})(window, document);
