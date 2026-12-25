/* DMS confidential vault — module gate, 6-digit PIN, library exclusivity */
(function (window, document) {
  'use strict';

  var pendingAfterUnlock = null;
  var vaultCache = { has_pin: false, unlocked: false };
  var addSearchTimer = null;
  var PIN_CREATE_RE = /^[0-9]{6}$/;
  var PIN_UNLOCK_RE = /^[0-9]{4,8}$/;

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

  function backdrop() { return document.getElementById('dmsVaultBackdrop'); }
  function pinInput() { return document.getElementById('dmsVaultPinInput'); }
  function hintEl() { return document.getElementById('dmsVaultHint'); }
  function listEl() { return document.getElementById('dmsVaultDocList'); }
  function pinSection() { return document.getElementById('dmsVaultPinSection'); }
  function unlockBtn() { return document.getElementById('dmsVaultUnlockBtn'); }
  function doneBtn() { return document.getElementById('dmsVaultDoneBtn'); }

  function setElHidden(el, hide) {
    if (!el) return;
    el.hidden = !!hide;
    if (hide) {
      el.setAttribute('hidden', 'hidden');
      el.style.display = 'none';
    } else {
      el.removeAttribute('hidden');
      el.style.display = '';
    }
  }

  function setVaultModalMode(mode) {
    var pinWrap = pinSection();
    var list = listEl();
    var unlock = unlockBtn();
    var done = doneBtn();
    if (mode === 'list') {
      setElHidden(pinWrap, true);
      setElHidden(unlock, true);
      setElHidden(done, false);
      setElHidden(list, false);
    } else {
      setElHidden(pinWrap, false);
      setElHidden(unlock, false);
      setElHidden(done, true);
      if (list) {
        setElHidden(list, true);
        list.innerHTML = '';
      }
      if (unlock) {
        unlock.textContent = vaultCache.has_pin ? 'Unlock' : 'Create & open';
      }
    }
  }

  function openVaultModal(opts) {
    opts = opts || {};
    var bd = backdrop();
    if (!bd) return;
    var hint = hintEl();
    if (hint) {
      if (opts.hint) {
        hint.textContent = opts.hint;
      } else if (vaultCache.has_pin) {
        hint.textContent = 'Enter your 6-digit vault password to continue.';
      } else {
        hint.textContent = 'No vault password yet. Create a 6-digit numeric password to open Confidential Vault.';
      }
    }
    setVaultModalMode(opts.mode === 'list' ? 'list' : 'pin');
    var input = pinInput();
    if (input) {
      input.value = '';
      input.maxLength = 6;
      input.disabled = false;
      input.placeholder = '••••••';
    }
    setElHidden(bd, false);
    bd.classList.add('is-open');
    document.body.style.overflow = 'hidden';
    setTimeout(function () {
      if (opts.mode !== 'list' && input && !input.disabled) input.focus();
    }, 40);
  }

  function closeVaultModal() {
    var bd = backdrop();
    if (!bd) return;
    setElHidden(bd, true);
    bd.classList.remove('is-open');
    document.body.style.overflow = '';
    pendingAfterUnlock = null;
    setVaultModalMode('pin');
  }

  function loadPageRaw(slug, opts) {
    opts = Object.assign({}, opts || {}, { vaultUnlocked: true, force: true });
    if (window.DMS && typeof window.DMS.loadPage === 'function') {
      return window.DMS.loadPage(slug, opts);
    }
  }

  function refreshStatus() {
    return apiFetch('vault/status').then(function (res) {
      if (res && res.success && res.data) {
        vaultCache = {
          has_pin: !!res.data.has_pin,
          unlocked: !!res.data.unlocked,
          unlock_expires_at: res.data.unlock_expires_at || '',
          unlock_remaining_seconds: res.data.unlock_remaining_seconds || 0
        };
      }
      updateSettingsStatus();
      return vaultCache;
    }).catch(function () {
      updateSettingsStatus();
      return vaultCache;
    });
  }

  function updateSettingsStatus() {
    var el = document.querySelector('[data-dms-vault-status-text]');
    var heading = document.querySelector('[data-dms-vault-pin-heading]');
    var help = document.querySelector('[data-dms-vault-pin-help]');
    var saveBtn = document.querySelector('[data-dms-vault-save-pin]');
    var currentWrap = document.querySelector('[data-dms-vault-current-wrap]');
    var moduleStatus = document.querySelector('[data-dms-vault-module-status]');

    if (el) {
      if (!vaultCache.has_pin) {
        el.textContent = 'No vault password yet. Create a 6-digit numeric password below.';
      } else if (vaultCache.unlocked) {
        var mins = Math.max(1, Math.ceil((vaultCache.unlock_remaining_seconds || 0) / 60));
        el.textContent = 'Password is set. Vault is currently unlocked for about ' + mins + ' more minute(s).';
      } else {
        el.textContent = 'Password is set. Use Confidential Vault in the sidebar to unlock and manage documents.';
      }
    }
    if (moduleStatus) {
      if (vaultCache.unlocked) {
        moduleStatus.textContent = 'Vault unlocked. Documents below are hidden from Document Library.';
      } else {
        moduleStatus.textContent = 'Vault locked.';
      }
    }
    if (heading) {
      heading.textContent = vaultCache.has_pin ? 'Change vault password' : 'Create vault password';
    }
    if (help) {
      help.textContent = vaultCache.has_pin
        ? 'Enter your current password and a new 6-digit code to update it.'
        : 'Choose a 6-digit numeric password. Vault documents stay locked until you unlock.';
    }
    if (saveBtn) {
      saveBtn.textContent = vaultCache.has_pin ? 'Update vault password' : 'Create vault password';
    }
    if (currentWrap) {
      setElHidden(currentWrap, !vaultCache.has_pin);
    }
  }

  function renderVaultTable(docs, host, withRemove) {
    docs = Array.isArray(docs) ? docs : [];
    if (!host) return;
    if (!docs.length) {
      host.innerHTML = '<div class="dms-empty-hint">No documents in the vault yet. Use + Add documents to move files from Document Library.</div>';
      return;
    }
    host.innerHTML = '<div class="dms-table-wrap"><table class="dms-table dms-table-stack"><thead><tr><th>Document</th><th>Department</th><th>Status</th><th></th></tr></thead><tbody>'
      + docs.map(function (doc) {
        return '<tr><td data-label="Document"><strong>' + esc(doc.title || 'Document') + '</strong><br><span class="dms-text-muted-sm">' + esc(doc.document_no || '') + '</span></td>'
          + '<td data-label="Department">' + esc(doc.department || '—') + '</td>'
          + '<td data-label="Status">' + esc(doc.status || '—') + '</td>'
          + '<td style="white-space:nowrap;">'
          + '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-vault-open-doc="' + esc(doc.id) + '">Open</button> '
          + (withRemove
            ? '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-vault-remove-doc="' + esc(doc.id) + '">Remove</button>'
            : '')
          + '</td></tr>';
      }).join('')
      + '</tbody></table></div>';
  }

  function renderConfidentialList(docs) {
    var list = listEl();
    if (!list) return;
    renderVaultTable(docs, list, false);
    setVaultModalMode('list');
  }

  function renderSettingsVaultList(docs) {
    /* Settings only manages password — document lists live in the Vault module. */
  }

  function renderModuleVaultList(docs) {
    var host = document.querySelector('[data-dms-vault-module-list]');
    if (!host) return;
    renderVaultTable(docs, host, true);
    updateSettingsStatus();
  }

  function loadConfidentialList() {
    return apiFetch('vault/confidential-documents').then(function (res) {
      if (res && res.success && res.data) {
        if (res.data.vault) {
          vaultCache.has_pin = !!res.data.vault.has_pin;
          vaultCache.unlocked = !!res.data.vault.unlocked;
        }
        var docs = res.data.documents || [];
        renderConfidentialList(docs);
        renderSettingsVaultList(docs);
        renderModuleVaultList(docs);
        updateSettingsStatus();
        return docs;
      }
      throw new Error((res && res.message) || 'Unable to load confidential documents');
    });
  }

  function refreshVaultDocumentLists() {
    if (!vaultCache.has_pin || !vaultCache.unlocked) {
      renderSettingsVaultList([]);
      var moduleList = document.querySelector('[data-dms-vault-module-list]');
      if (moduleList) moduleList.innerHTML = 'Vault is locked.';
      return Promise.resolve([]);
    }
    return apiFetch('vault/confidential-documents').then(function (res) {
      if (res && res.success && res.data) {
        if (res.data.vault) {
          vaultCache.has_pin = !!res.data.vault.has_pin;
          vaultCache.unlocked = !!res.data.vault.unlocked;
        }
        var docs = res.data.documents || [];
        renderSettingsVaultList(docs);
        renderModuleVaultList(docs);
        updateSettingsStatus();
        return docs;
      }
      return [];
    }).catch(function () {
      return [];
    });
  }

  function afterVaultUnlocked() {
    var after = pendingAfterUnlock;
    pendingAfterUnlock = null;
    if (after && typeof after === 'function') {
      after();
      return Promise.resolve();
    }
    return openVaultModuleAfterUnlock();
  }

  function openVaultModuleAfterUnlock() {
    closeVaultModal();
    return Promise.resolve().then(function () {
      loadPageRaw('confidential-vault', { vaultUnlocked: true, force: true });
    });
  }

  function createAndUnlock(pin) {
    return apiFetch('vault/set-pin', {
      method: 'POST',
      body: { pin: pin, current_pin: '' }
    }).then(function (res) {
      if (!(res && res.success)) {
        throw new Error((res && res.message) || 'Could not create vault password');
      }
      vaultCache.has_pin = true;
      vaultCache.unlocked = false;
      return apiFetch('vault/verify', { method: 'POST', body: { pin: pin } });
    }).then(function (res) {
      if (!(res && res.success)) {
        throw new Error((res && res.message) || 'Password created but unlock failed');
      }
      vaultCache.has_pin = true;
      vaultCache.unlocked = true;
      updateSettingsStatus();
      toast('Vault password created', 'success');
      return afterVaultUnlocked();
    });
  }

  function unlockWithPin() {
    var input = pinInput();
    var pin = input ? String(input.value || '').trim() : '';
    var btn = unlockBtn();

    if (!vaultCache.has_pin) {
      if (!PIN_CREATE_RE.test(pin)) {
        toast('Create a 6-digit numeric vault password', 'error');
        return;
      }
      if (btn) { btn.disabled = true; btn.textContent = 'Creating…'; }
      createAndUnlock(pin).catch(function (err) {
        toast((err && err.message) || 'Could not create vault password', 'error');
      }).finally(function () {
        if (btn) {
          btn.disabled = false;
          btn.textContent = vaultCache.has_pin ? 'Unlock' : 'Create & open';
        }
      });
      return;
    }

    if (!PIN_UNLOCK_RE.test(pin)) {
      toast('Enter your vault password (6 digits)', 'error');
      return;
    }
    if (btn) { btn.disabled = true; btn.textContent = 'Unlocking…'; }
    apiFetch('vault/verify', { method: 'POST', body: { pin: pin } }).then(function (res) {
      if (!(res && res.success)) {
        toast((res && res.message) || 'Incorrect vault password', 'error');
        return;
      }
      vaultCache.has_pin = true;
      vaultCache.unlocked = true;
      toast('Vault unlocked', 'success');
      updateSettingsStatus();
      return afterVaultUnlocked();
    }).catch(function (err) {
      toast((err && err.message) || 'Unlock failed', 'error');
    }).finally(function () {
      if (btn) { btn.disabled = false; btn.textContent = 'Unlock'; }
    });
  }

  function ensureUnlockedThen(nextFn, opts) {
    opts = opts || {};
    refreshStatus().then(function (status) {
      if (status.unlocked && !opts.forcePin) {
        if (typeof nextFn === 'function') nextFn();
        return;
      }
      pendingAfterUnlock = nextFn || null;
      openVaultModal(opts);
    });
  }

  function openVaultModule(opts) {
    opts = opts || {};
    ensureUnlockedThen(function () {
      openVaultModuleAfterUnlock();
    }, {
      forcePin: !!opts.forcePin,
      hint: opts.hint || (vaultCache.has_pin
        ? 'Enter your 6-digit vault password to open Confidential Vault.'
        : 'Create a 6-digit numeric password to set up Confidential Vault.')
    });
  }

  function openConfidentialKpi() {
    openVaultModule({
      forcePin: true,
      hint: vaultCache.has_pin
        ? 'Enter your vault password to open Confidential Vault.'
        : 'Create a 6-digit vault password, then open confidential documents.'
    });
  }

  function handleVaultRequiredError(errOrPayload, retryFn) {
    var payload = errOrPayload || {};
    if (payload.vault_required || (payload.errors && payload.errors.vault_required)) {
      ensureUnlockedThen(retryFn, {
        hint: payload.vault_setup_required || payload.has_vault_pin === false
          ? 'Create a 6-digit vault password to open this document.'
          : (payload.message || 'Enter your vault password to continue.')
      });
      return true;
    }
    return false;
  }

  function savePinFromSettings() {
    var page = document.querySelector('[data-dms-page="settings"]') || document;
    var current = page.querySelector('[data-dms-vault-current-pin]');
    var next = page.querySelector('[data-dms-vault-new-pin]');
    var pin = next ? String(next.value || '').trim() : '';
    var currentPin = current ? String(current.value || '').trim() : '';
    if (!PIN_CREATE_RE.test(pin)) {
      toast('Enter a new 6-digit vault password', 'error');
      return;
    }
    if (vaultCache.has_pin && !PIN_UNLOCK_RE.test(currentPin)) {
      toast('Enter your current vault password to change it', 'error');
      return;
    }
    var btn = page.querySelector('[data-dms-vault-save-pin]');
    if (btn) {
      btn.disabled = true;
      btn.textContent = 'Saving…';
    }
    apiFetch('vault/set-pin', {
      method: 'POST',
      body: { pin: pin, current_pin: currentPin }
    }).then(function (res) {
      if (!(res && res.success)) {
        toast((res && res.message) || 'Could not save vault password', 'error');
        return;
      }
      vaultCache.has_pin = true;
      vaultCache.unlocked = false;
      if (current) current.value = '';
      if (next) next.value = '';
      updateSettingsStatus();
      renderSettingsVaultList([]);
      toast((res.message) || 'Vault password saved', 'success');
      return refreshStatus();
    }).catch(function (err) {
      toast((err && err.message) || 'Could not save vault password', 'error');
    }).finally(function () {
      if (btn) {
        btn.disabled = false;
        updateSettingsStatus();
      }
    });
  }

  function setAddPanelOpen(open) {
    var panel = document.querySelector('[data-dms-vault-add-panel]');
    setElHidden(panel, !open);
    if (open) loadAddCandidates();
  }

  function loadAddCandidates() {
    var list = document.querySelector('[data-dms-vault-add-list]');
    var searchEl = document.querySelector('[data-dms-vault-add-search]');
    if (!list) return Promise.resolve([]);
    if (!vaultCache.has_pin) {
      list.innerHTML = 'Create a vault password first.';
      return Promise.resolve([]);
    }
    list.innerHTML = 'Loading documents from library…';
    var q = searchEl ? String(searchEl.value || '').trim() : '';
    var path = 'vault/add-candidates' + (q ? ('?q=' + encodeURIComponent(q)) : '');
    return apiFetch(path).then(function (res) {
      if (!(res && res.success && res.data)) {
        throw new Error((res && res.message) || 'Unable to load documents');
      }
      var docs = res.data.documents || [];
      if (!docs.length) {
        list.innerHTML = '<div class="dms-empty-hint">No matching Document Library items outside the vault.</div>';
        return docs;
      }
      list.innerHTML = '<div class="dms-table-wrap" style="max-height:320px;overflow:auto;"><table class="dms-table dms-table-stack"><thead><tr><th></th><th>Document</th><th>Security</th><th>File</th></tr></thead><tbody>'
        + docs.map(function (doc) {
          return '<tr><td data-label="Select"><input type="checkbox" data-dms-vault-add-id value="' + esc(doc.id) + '"></td>'
            + '<td data-label="Document"><strong>' + esc(doc.title || 'Document') + '</strong><br><span class="dms-text-muted-sm">' + esc(doc.document_no || '') + '</span></td>'
            + '<td data-label="Security">' + esc(doc.security_level || 'internal') + '</td>'
            + '<td data-label="File">' + (doc.has_file ? 'Attached' : 'Missing') + '</td></tr>';
        }).join('')
        + '</tbody></table></div>';
      return docs;
    }).catch(function (err) {
      list.innerHTML = '<div class="dms-empty-hint">' + esc((err && err.message) || 'Could not load documents') + '</div>';
      return [];
    });
  }

  function reloadLibraryIfVisible() {
    if (window.DMSDemo && typeof window.DMSDemo.reloadDocumentLibrary === 'function') {
      var page = document.querySelector('[data-dms-page="document-library"]');
      if (page) window.DMSDemo.reloadDocumentLibrary();
    }
  }

  function confirmAddDocuments() {
    var checks = document.querySelectorAll('[data-dms-vault-add-id]:checked');
    var ids = [];
    checks.forEach(function (el) {
      var id = parseInt(el.value, 10);
      if (id > 0) ids.push(id);
    });
    if (!ids.length) {
      toast('Select at least one document to add', 'error');
      return;
    }
    var btn = document.querySelector('[data-dms-vault-add-confirm]');
    if (btn) { btn.disabled = true; btn.textContent = 'Adding…'; }
    apiFetch('vault/add-documents', {
      method: 'POST',
      body: { document_ids: ids }
    }).then(function (res) {
      if (!(res && res.success)) {
        toast((res && res.message) || 'Could not add documents', 'error');
        return;
      }
      toast((res.message) || 'Documents moved into vault', 'success');
      setAddPanelOpen(false);
      reloadLibraryIfVisible();
      if (vaultCache.unlocked) {
        return refreshVaultDocumentLists();
      }
    }).catch(function (err) {
      toast((err && err.message) || 'Could not add documents', 'error');
    }).finally(function () {
      if (btn) { btn.disabled = false; btn.textContent = 'Add selected'; }
    });
  }

  function removeVaultDocument(id) {
    id = parseInt(id, 10);
    if (!(id > 0)) return;
    if (!window.confirm('Remove this document from the vault? It will return to Document Library as Internal.')) return;
    apiFetch('vault/remove-documents', {
      method: 'POST',
      body: { document_ids: [id] }
    }).then(function (res) {
      if (!(res && res.success)) {
        toast((res && res.message) || 'Could not remove document', 'error');
        return;
      }
      toast((res.message) || 'Document removed from vault', 'success');
      reloadLibraryIfVisible();
      if (res.data && res.data.documents) {
        renderSettingsVaultList(res.data.documents);
        renderModuleVaultList(res.data.documents);
      } else {
        return refreshVaultDocumentLists();
      }
    }).catch(function (err) {
      toast((err && err.message) || 'Could not remove document', 'error');
    });
  }

  function initConfidentialVaultPage() {
    var page = document.querySelector('[data-dms-page="confidential-vault"]');
    if (!page) return;
    refreshStatus().then(function (status) {
      if (!status.unlocked) {
        var host = document.querySelector('[data-dms-vault-module-list]');
        if (host) {
          host.innerHTML = '<div class="dms-empty-hint">Vault is locked. Enter your password to view documents.</div>';
        }
        openVaultModule({ forcePin: true });
        return;
      }
      return refreshVaultDocumentLists();
    });
  }

  function bindUi() {
    if (window.__DMS_VAULT_UI_BOUND__) return;
    window.__DMS_VAULT_UI_BOUND__ = true;

    document.addEventListener('click', function (e) {
      var kpi = e.target.closest('[data-dms-vault-kpi]');
      if (kpi) {
        e.preventDefault();
        e.stopPropagation();
        openConfidentialKpi();
        return;
      }
      if (e.target.closest('[data-dms-vault-close]')) {
        closeVaultModal();
        return;
      }
      if (e.target.id === 'dmsVaultBackdrop') {
        closeVaultModal();
        return;
      }
      if (e.target.closest('#dmsVaultUnlockBtn')) {
        e.preventDefault();
        unlockWithPin();
        return;
      }
      var openDoc = e.target.closest('[data-dms-vault-open-doc]');
      if (openDoc) {
        var id = openDoc.getAttribute('data-dms-vault-open-doc');
        closeVaultModal();
        if (window.DMSDemo && typeof window.DMSDemo.openDocumentById === 'function') {
          window.DMSDemo.openDocumentById(id);
          return;
        }
        return;
      }
      var removeDoc = e.target.closest('[data-dms-vault-remove-doc]');
      if (removeDoc) {
        e.preventDefault();
        removeVaultDocument(removeDoc.getAttribute('data-dms-vault-remove-doc'));
        return;
      }
      if (e.target.closest('[data-dms-vault-save-pin]')) {
        e.preventDefault();
        e.stopPropagation();
        savePinFromSettings();
        return;
      }
      if (e.target.closest('[data-dms-vault-lock]')) {
        e.preventDefault();
        apiFetch('vault/lock', { method: 'POST', body: {} }).then(function (res) {
          vaultCache.unlocked = false;
          if (res && res.data) vaultCache.has_pin = !!res.data.has_pin;
          updateSettingsStatus();
          renderSettingsVaultList([]);
          toast('Vault locked', 'success');
          var onVault = document.querySelector('[data-dms-page="confidential-vault"]');
          if (onVault) loadPageRaw('dashboard', { force: true });
        }).catch(function () { toast('Could not lock vault', 'error'); });
        return;
      }
      if (e.target.closest('[data-dms-vault-open-manage]')) {
        e.preventDefault();
        openVaultModule({ forcePin: true });
        return;
      }
      if (e.target.closest('[data-dms-vault-module-refresh]')) {
        e.preventDefault();
        refreshVaultDocumentLists();
        return;
      }
      if (e.target.closest('[data-dms-vault-add-open]')) {
        e.preventDefault();
        if (!vaultCache.has_pin) {
          toast('Create a vault password first', 'error');
          return;
        }
        if (!vaultCache.unlocked) {
          ensureUnlockedThen(function () { setAddPanelOpen(true); });
          return;
        }
        setAddPanelOpen(true);
        return;
      }
      if (e.target.closest('[data-dms-vault-add-close]')) {
        e.preventDefault();
        setAddPanelOpen(false);
        return;
      }
      if (e.target.closest('[data-dms-vault-add-refresh]')) {
        e.preventDefault();
        loadAddCandidates();
        return;
      }
      if (e.target.closest('[data-dms-vault-add-confirm]')) {
        e.preventDefault();
        confirmAddDocuments();
      }
    });

    document.addEventListener('input', function (e) {
      if (!e.target || !e.target.matches || !e.target.matches('[data-dms-vault-add-search]')) return;
      clearTimeout(addSearchTimer);
      addSearchTimer = setTimeout(function () { loadAddCandidates(); }, 280);
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && backdrop() && !backdrop().hidden) closeVaultModal();
      if (e.key === 'Enter' && document.activeElement === pinInput()) {
        e.preventDefault();
        unlockWithPin();
      }
    });
  }

  function patchApiFetchForVault() {
    if (!window.DMS || typeof window.DMS.apiFetch !== 'function' || window.DMS.__vaultFetchPatched) return;
    var original = window.DMS.apiFetch;
    window.DMS.apiFetch = function (path, opts) {
      return original(path, opts).then(function (res) {
        if (res && res.success === false && (res.vault_required || (res.errors && res.errors.vault_required))) {
          var err = new Error(res.message || 'Vault unlock required');
          err.vault_required = true;
          err.payload = res;
          throw err;
        }
        return res;
      });
    };
    window.DMS.__vaultFetchPatched = true;
  }

  function patchLoadPageForVault() {
    /* Gate lives in dms-global loadPage (vaultUnlocked option). */
  }

  function initSettingsVault() {
    var page = document.querySelector('[data-dms-page="settings"]');
    if (!page) return;
    refreshStatus();
  }

  document.addEventListener('dms:page-loaded', function (e) {
    var page = e && e.detail && e.detail.page;
    if (page === 'settings') initSettingsVault();
    if (page === 'confidential-vault') initConfidentialVaultPage();
  });

  function init() {
    bindUi();
    patchApiFetchForVault();
    patchLoadPageForVault();
    refreshStatus();
  }

  window.DMSVault = {
    refreshStatus: refreshStatus,
    ensureUnlockedThen: ensureUnlockedThen,
    openConfidentialKpi: openConfidentialKpi,
    openVaultModule: openVaultModule,
    handleVaultRequiredError: handleVaultRequiredError,
    savePin: savePinFromSettings,
    close: closeVaultModal
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})(window, document);
