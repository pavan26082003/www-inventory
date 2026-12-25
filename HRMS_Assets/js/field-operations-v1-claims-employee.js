/* HRMS Field Operations V1 — employee My Claims (Logs & Monitoring erp-* shell). */
(function () {
  'use strict';
  var root = document.querySelector('[data-foece-root]');
  if (!root) return;
  var configEl = root.querySelector('[data-foece-config]');
  var cfg = {};
  try { cfg = JSON.parse(configEl ? configEl.textContent : '{}'); } catch (_) { cfg = {}; }
  var ep = cfg.endpoints || {};
  var state = {
    filters: { q: '', status: '', from: '', to: '', category: '' },
    claims: [], summary: {}, assignments: [],
    selected: 0, loading: false, requestVersion: 0,
    quickBusy: false, quickDraftId: 0, quickUploaded: false,
    expenseBusy: false, submitting: false
  };
  var listEl = root.querySelector('[data-foece-list]');
  var detailEl = root.querySelector('[data-foece-detail]');

  var phoneQuery = window.matchMedia('(max-width: 767px), (max-width: 980px) and (pointer: coarse)');
  function phone() { return document.documentElement.classList.contains('hrms-phone-view') || phoneQuery.matches; }
  function scrollToPage() { root.scrollIntoView({block:'start', behavior:'auto'}); }
  function detailMode(on) { root.classList.toggle('foece-mobile-detail', !!on); }
  function one(sel) { return root.querySelector(sel); }
  function icons() {
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons({ attrs: { 'stroke-width': 2.1 } });
    }
  }
  function esc(v) {
    return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function n(v) { var num = Number(v); return isFinite(num) ? num : 0; }
  function money(v) {
    var amount = n(v);
    try {
      return new Intl.NumberFormat('en-IN', {
        style: 'currency', currency: 'INR', minimumFractionDigits: 2, maximumFractionDigits: 2
      }).format(amount);
    } catch (_) { return '₹' + amount.toFixed(2); }
  }
  function dateText(v) {
    var s = String(v || '');
    var m = s.match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!m) return '—';
    var d = new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
    if (isNaN(d.getTime())) return '—';
    return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
  }
  function dateTimeText(v) {
    var s = String(v || ''); if (!s) return '—';
    var d = new Date(s.replace(' ', 'T'));
    if (isNaN(d.getTime())) return esc(s);
    return d.toLocaleString('en-IN', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
  }
  function humanCategory(value) {
    var names = { travel: 'Travel', fuel: 'Fuel', food: 'Meals', accommodation: 'Accommodation', parking_toll: 'Parking / Toll', client_expense: 'Client Expense', other: 'Other' };
    return names[String(value || '').toLowerCase()] || 'Expense';
  }
  function tabLabel(key) {
    return ({ '': 'All', draft: 'Draft', submitted: 'Submitted', returned: 'Returned', done: 'Done', rejected: 'Rejected' })[key] || 'Claims';
  }
  function statusChip(value) {
    var statuses = {
      submitted: 'Submitted', done: 'Done', returned: 'Returned', rejected: 'Rejected', draft: 'Draft'
    };
    var key = String(value || '').toLowerCase();
    return '<span class="foec-chip ' + esc(key) + '">' + esc(statuses[key] || key || 'Unknown') + '</span>';
  }
  function proofUrl(id) { return String(ep.expenseClaimProofDownload || '').replace(/\/$/, '') + '/' + encodeURIComponent(id); }
  function toast(message, isError) {
    var el = one('[data-foece-toast]'); if (!el) return;
    el.textContent = message;
    el.classList.toggle('error', !!isError);
    el.hidden = false;
    clearTimeout(toast.timer);
    toast.timer = setTimeout(function () { el.hidden = true; }, 4500);
  }
  function showError(message) {
    var el = one('[data-foece-error]'); if (!el) return;
    el.hidden = !message;
    var span = one('[data-foece-error-message]'); if (span) span.textContent = message || '';
  }
  function encode(q) {
    var params = [];
    Object.keys(q || {}).forEach(function (key) {
      if (q[key] !== '' && q[key] !== undefined && q[key] !== null) {
        params.push(encodeURIComponent(key) + '=' + encodeURIComponent(q[key]));
      }
    });
    return params.join('&');
  }
  function parseResponse(response) {
    return response.text().then(function (text) {
      var json;
      try { json = JSON.parse(text); }
      catch (_) {
        throw new Error(response.status === 401 ? 'Your session expired. Please sign in again.' :
          response.status === 403 || response.status === 419 ? 'Your session security token was rejected. Reload and try again.' :
          response.status === 413 ? 'The receipt exceeds the server upload limit. Use a smaller file.' :
          'The HRMS server returned an unexpected response (' + response.status + ').');
      }
      if (!response.ok || json.success === false) throw new Error(json.message || 'Request failed (' + response.status + ').');
      return json;
    });
  }
  function get(url, filters) {
    if (!url) return Promise.reject(new Error('The My Claims API is not configured.'));
    var suffix = encode(filters);
    return fetch(url + (suffix ? (url.indexOf('?') === -1 ? '?' : '&') + suffix : ''), {
      credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' }
    }).then(parseResponse).then(function (json) { return json.data || {}; });
  }
  function readCsrfCookie(name) {
    if (!name) return '';
    var pairs = String(document.cookie || '').split(';');
    for (var i = 0; i < pairs.length; i++) {
      var v = pairs[i].trim();
      if (v.indexOf(name + '=') === 0) {
        try { return decodeURIComponent(v.substring(name.length + 1)); }
        catch (_) { return v.substring(name.length + 1); }
      }
    }
    return '';
  }
  function csrf() {
    var c = cfg.csrf || {};
    return Object.assign({}, c, { hash: c.hash || readCsrfCookie(c.cookieName) || '' });
  }
  function refreshCsrf() {
    if (!ep.expenseClaimCsrf) return Promise.reject(new Error('Expense Claims security endpoint is missing.'));
    return fetch(ep.expenseClaimCsrf, {
      method: 'GET', credentials: 'same-origin', cache: 'no-store',
      headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' }
    }).then(parseResponse).then(function (json) {
      var d = json.data || {};
      if (!d.hash) throw new Error('Could not refresh the session security token. Reload the page.');
      var old = cfg.csrf || {};
      cfg.csrf = Object.assign({}, old, { hash: d.hash, tokenName: d.tokenName || old.tokenName, headerName: d.headerName || old.headerName });
      return csrf();
    });
  }
  function post(url, body) {
    if (!url) return Promise.reject(new Error('Expense Claims endpoint is not configured.'));
    return refreshCsrf().then(function (c) {
      var headers = { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' };
      var payload = Object.assign({}, body || {});
      if (c.hash) {
        headers[c.headerName || 'X-CSRF-TOKEN'] = c.hash;
        headers['X-CSRF-TOKEN'] = c.hash;
        if (c.tokenName) payload[c.tokenName] = c.hash;
      }
      return fetch(url, { method: 'POST', credentials: 'same-origin', headers: headers, body: JSON.stringify(payload) }).then(parseResponse);
    });
  }
  function postForm(url, fd) {
    if (!url) return Promise.reject(new Error('Expense Claims endpoint is not configured.'));
    return refreshCsrf().then(function (c) {
      var headers = { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' };
      if (c.hash) {
        headers[c.headerName || 'X-CSRF-TOKEN'] = c.hash;
        headers['X-CSRF-TOKEN'] = c.hash;
        if (c.tokenName) fd.set(c.tokenName, c.hash);
      }
      return fetch(url, { method: 'POST', credentials: 'same-origin', headers: headers, body: fd }).then(parseResponse);
    });
  }
  function proofSelectionCheck(fileList) {
    var files = Array.prototype.slice.call(fileList || []);
    return Promise.all(files.map(function (file) {
      return new Promise(function (resolve, reject) {
        var ext = String(file.name || '').split('.').pop().toLowerCase();
        if (['jpg', 'jpeg', 'png', 'webp', 'pdf'].indexOf(ext) < 0) {
          reject(new Error('"' + file.name + '": only PDF, JPG, PNG or WEBP receipts are supported.'));
          return;
        }
        var reader = new FileReader();
        reader.onerror = function () { reject(new Error('Could not read "' + file.name + '". Choose the file again.')); };
        reader.onload = function () {
          var b = new Uint8Array(reader.result || new ArrayBuffer(0));
          var pdf = ext === 'pdf' && b.length >= 5 && b[0] === 37 && b[1] === 80 && b[2] === 68 && b[3] === 70 && b[4] === 45;
          var jpg = (ext === 'jpg' || ext === 'jpeg') && b.length >= 3 && b[0] === 255 && b[1] === 216 && b[2] === 255;
          var png = ext === 'png' && b.length >= 8 && [137, 80, 78, 71, 13, 10, 26, 10].every(function (x, i) { return b[i] === x; });
          var webp = ext === 'webp' && b.length >= 12 && b[0] === 82 && b[1] === 73 && b[2] === 70 && b[3] === 70 && b[8] === 87 && b[9] === 69 && b[10] === 66 && b[11] === 80;
          if (!pdf && !jpg && !png && !webp) {
            reject(new Error('"' + file.name + '" has a .' + ext + ' filename but is not a genuine ' + (ext === 'pdf' ? 'PDF document' : 'image') + '.'));
            return;
          }
          resolve();
        };
        reader.readAsArrayBuffer(file.slice(0, 16));
      });
    }));
  }
  function setLoading(loading) {
    state.loading = loading;
    var refresh = one('[data-foece-refresh]');
    var apply = one('[data-foece-apply]');
    if (refresh) refresh.disabled = loading;
    if (apply) apply.disabled = loading;
  }
  function modal(name, on) {
    var el = one('[data-foece-modal="' + name + '"]');
    if (!el) return;
    el.classList.toggle('open', !!on);
    el.setAttribute('aria-hidden', on ? 'false' : 'true');
  }
  function assignmentOptions(selected) {
    return '<option value="">Not linked</option>' + state.assignments.map(function (a) {
      var label = (a.assignment_no || ('FW-' + a.id)) + ' · ' + (a.title || a.site_name || 'Field Work');
      return '<option value="' + esc(a.id) + '"' + (String(selected) === String(a.id) ? ' selected' : '') + '>' + esc(label) + '</option>';
    }).join('');
  }
  function syncStatusUi() {
    var status = state.filters.status;
    var statusEl = one('[data-foece-status]');
    if (statusEl) statusEl.value = status;
    Array.prototype.forEach.call(root.querySelectorAll('[data-foece-tab]'), function (tab) {
      tab.classList.toggle('active', (tab.getAttribute('data-foece-tab') || '') === status);
    });
    var title = one('[data-foece-list-title]');
    if (title) title.textContent = tabLabel(status);
  }
  function renderKpis() {
    var s = state.summary;
    var map = {
      draft: n(s.draft_count),
      submitted: n(s.submitted_count),
      returned: n(s.returned_count),
      done: n(s.done_count)
    };
    Object.keys(map).forEach(function (key) {
      var el = one('[data-foece-kpi-val="' + key + '"]');
      if (el) el.textContent = String(map[key]);
    });
    one('[data-foece-total]').textContent = String(state.claims.length);
    renderTabs();
    syncStatusUi();
  }
  function renderTabs() {
    Array.prototype.forEach.call(root.querySelectorAll('[data-foece-tab]'), function (tab) {
      var key = tab.getAttribute('data-foece-tab') || '';
      tab.classList.toggle('active', key === state.filters.status);
      var count = key === '' ? n(state.summary.total_claims) : n(state.summary[key + '_count']);
      var label = tab.getAttribute('data-foece-tab-label') || tab.textContent.replace(/\s*\d+\s*$/, '').trim();
      tab.setAttribute('data-foece-tab-label', label);
      tab.innerHTML = esc(label) + (count || count === 0 ? ' <b>' + count + '</b>' : '');
    });
  }
  function claimRow(c) {
    var id = n(c.id), claimNo = c.claim_no || ('CLM-' + id);
    var assignment = n(c.linked_assignment_count) > 1 ? 'Multiple assignments' : (c.latest_assignment_title || c.latest_assignment_no || 'Not linked');
    var date = c.latest_expense_date || c.submitted_at || c.updated_at;
    var action = (c.status === 'draft' || c.status === 'returned') ? 'Submit' : 'Open';
    return '<button type="button" class="foec-row' + (state.selected === id ? ' active' : '') + '" data-foece-open="' + id + '">' +
      '<span class="foec-avatar" aria-hidden="true"><i data-lucide="receipt"></i></span>' +
      '<span class="foec-row-copy">' +
      '<strong>' + esc(c.purpose || 'Expense claim') + '</strong>' +
      '<span class="foec-row-sub">' + esc(claimNo) + ' · ' + esc(assignment) + '</span>' +
      '<span class="foec-row-meta"><span><i data-lucide="paperclip"></i>' + n(c.proof_count) + '</span><span><i data-lucide="list"></i>' + n(c.expense_count) + '</span><span><i data-lucide="calendar"></i>' + esc(dateText(date)) + '</span></span>' +
      '</span>' +
      '<span class="foec-row-side">' + statusChip(c.status) +
      '<strong class="foec-amount">' + esc(money(c.total_amount)) + '</strong>' +
      '<em class="foec-row-cta">' + esc(action) + ' <i data-lucide="arrow-right"></i></em>' +
      '</span></button>';
  }
  function renderList() {
    if (!state.claims.length) {
      listEl.innerHTML = '<div class="foec-empty"><i data-lucide="inbox"></i><strong>No claims here</strong>' +
        (!state.filters.q && !state.filters.status && !state.filters.category && !state.filters.from && !state.filters.to
          ? 'Add your first expense with a receipt and submit it to your manager.<div style="margin-top:12px"><button type="button" class="erp-btn primary" data-foece-new><i data-lucide="plus"></i> Add Expense</button></div>'
          : 'Try another tab or clear your filters.') + '</div>';
    } else {
      listEl.innerHTML = state.claims.map(claimRow).join('');
    }
    icons();
  }
  function fileSize(bytes) {
    var count = n(bytes);
    return count >= 1048576 ? (count / 1048576).toFixed(1) + ' MB' : count >= 1024 ? Math.round(count / 1024) + ' KB' : count + ' B';
  }
  function expensesReady(ex) {
    return (ex || []).length > 0 && ex.every(function (row) {
      return ((row.proofs && row.proofs.length) || n(row.proof_count)) > 0;
    });
  }
  function detailHtml(data) {
    var c = data.claim || {}, ex = Array.isArray(data.expenses) ? data.expenses : [], proofs = [];
    ex.forEach(function (expense) { (expense.proofs || []).forEach(function (p) { proofs.push(p); }); });
    var id = n(c.id);
    var editable = c.status === 'draft' || c.status === 'returned';
    var ready = expensesReady(ex);
    var html = '<div class="foec-detail">' +
      '<div class="foec-detail-head">' +
      '<div class="foec-detail-id"><h3>' + esc(c.claim_no || ('Claim #' + id)) + '</h3>' +
      '<p>' + esc(c.purpose || 'Expense claim') + '</p></div>' +
      statusChip(c.status) + '</div>';

    if (c.status === 'returned') {
      html += '<div class="foec-banner warning"><strong>Correction needed:</strong> ' + esc(c.manager_note || 'Please update this claim and resubmit it.') + '</div>';
    } else if (c.status === 'rejected') {
      html += '<div class="foec-banner danger"><strong>Rejected:</strong> ' + esc(c.manager_note || 'No additional note was provided.') + '</div>';
    } else if (c.status === 'done') {
      html += '<div class="foec-banner success">Manager review completed. This closes the review workflow only; reimbursement is not recorded here.</div>';
    }

    html += '<div class="foec-detail-grid">' +
      '<div class="foec-mini"><span>Total</span><strong>' + esc(money(c.total_amount)) + '</strong></div>' +
      '<div class="foec-mini"><span>Submitted</span><strong>' + esc(dateTimeText(c.submitted_at)) + '</strong></div>' +
      '<div class="foec-mini"><span>Manager</span><strong>' + esc(c.manager_name || 'Not assigned') + '</strong></div>' +
      '<div class="foec-mini"><span>Updated</span><strong>' + esc(dateTimeText(c.updated_at)) + '</strong></div>' +
      '</div>' +
      '<div class="foec-section"><h4>Expense items (' + ex.length + ')</h4>' +
      (ex.length ? '<div class="foec-expense-list">' + ex.map(function (e) {
        return '<div class="foec-expense-item"><div><strong>' + esc(humanCategory(e.category)) + '</strong>' +
          '<p>' + esc(dateText(e.expense_date)) + ' · ' + esc(e.assignment_title || e.assignment_no || 'Not linked') + '</p>' +
          (e.description ? '<p>' + esc(e.description) + '</p>' : '') + '</div><span class="foec-amount">' + esc(money(e.amount)) + '</span></div>';
      }).join('') + '</div>' : '<p class="foec-note">No expense items recorded.</p>') + '</div>' +
      '<div class="foec-section"><h4>Receipts (' + proofs.length + ')</h4>' +
      (proofs.length ? '<div class="foec-proof-list">' + proofs.map(function (p) {
        return '<a class="foec-proof-link" href="' + esc(proofUrl(p.id)) + '" target="_blank" rel="noopener noreferrer"><span><strong>' +
          esc(p.file_original_name || 'Receipt') + '</strong><small>' + esc(fileSize(p.file_size)) + '</small></span><i data-lucide="external-link"></i></a>';
      }).join('') + '</div>' : '<p class="foec-note">No receipt files attached.</p>') + '</div>';

    if (editable) {
      html += '<div class="foec-section foec-pin"><h4>Next steps</h4>' +
        (ready ? '' : '<p class="foec-note">Add a bill to every expense before sending this claim.</p>') +
        '<div class="foec-employee-actions">' +
        '<button type="button" class="erp-btn" data-foece-add-expense><i data-lucide="plus"></i> Add Expense</button>' +
        '<button type="button" class="erp-btn primary" data-foece-submit ' + (ready ? '' : 'disabled') + '><i data-lucide="send"></i> ' +
        (c.status === 'returned' ? 'Resubmit' : 'Submit') + '</button></div></div>';
    }
    html += '</div>';
    return html;
  }
  function openClaim(id) {
    id = n(id); if (id <= 0) return;
    state.selected = id;
    renderList();
    var note = one('[data-foece-detail-note]');
    if (note) note.textContent = 'Loading…';
    detailEl.innerHTML = '<div class="foec-loading">Loading claim details…</div>';
    return get(ep.expenseClaimDetail, { claim_id: id }).then(function (data) {
      if (state.selected !== id) return;
      if (note) note.textContent = (data.claim && data.claim.claim_no) || ('Claim #' + id);
      detailEl.innerHTML = detailHtml(data);
      icons();
    }).catch(function (error) {
      if (state.selected !== id) return;
      detailEl.innerHTML = '<div class="foec-empty"><strong>Unable to load this claim</strong>' + esc(error.message || 'Please try again.') + '</div>';
    });
  }
  function syncFilterControls() {
    one('[data-foece-search]').value = state.filters.q;
    one('[data-foece-category]').value = state.filters.category;
    one('[data-foece-from-date]').value = state.filters.from;
    one('[data-foece-to-date]').value = state.filters.to;
    syncStatusUi();
  }
  function readFiltersFromControls() {
    state.filters.q = one('[data-foece-search]').value.trim();
    state.filters.category = one('[data-foece-category]').value;
    state.filters.from = one('[data-foece-from-date]').value;
    state.filters.to = one('[data-foece-to-date]').value;
    var statusEl = one('[data-foece-status]');
    state.filters.status = statusEl ? statusEl.value : state.filters.status;
  }
  function setStatusFilter(status) {
    state.filters.status = status || '';
    syncStatusUi();
  }
  function loadClaims() {
    var version = ++state.requestVersion;
    setLoading(true); showError('');
    var f = state.filters;
    return get(ep.expenseClaimWorkspace, {
      status: f.status, q: f.q, category: f.category, from_date: f.from, to_date: f.to, mine: 1
    }).then(function (data) {
      if (version !== state.requestVersion) return;
      state.claims = Array.isArray(data.claims) ? data.claims : [];
      state.summary = data.summary || {};
      if (Array.isArray(data.assignments)) state.assignments = data.assignments;
      renderKpis(); renderList();
      if (state.selected && state.claims.some(function (c) { return n(c.id) === state.selected; })) {
        openClaim(state.selected);
      } else if (state.claims.length && !phone()) {
        openClaim(state.claims[0].id);
      } else {
        state.selected = 0;
        detailMode(false);
        var note = one('[data-foece-detail-note]');
        if (note) note.textContent = 'Select a claim to view';
        detailEl.innerHTML = '<div class="foec-empty"><i data-lucide="mouse-pointer-click"></i><strong>No claim selected</strong>Choose a claim from the list, or add a new expense.</div>';
        icons();
      }
    }).catch(function (error) {
      if (version !== state.requestVersion) return;
      showError(error.message || 'Unable to load claims.');
    }).then(function () { if (version === state.requestVersion) setLoading(false); });
  }
  function quickMessage(message, error) {
    var el = one('[data-foece-quick-message]'); if (!el) return;
    el.textContent = message || '';
    el.classList.toggle('show', !!message);
    el.classList.toggle('error', !!error);
  }
  function prepareQuickModal() {
    var form = one('[data-foece-quick-form]'); if (!form) return;
    form.reset();
    state.quickDraftId = 0; state.quickUploaded = false; quickMessage('', false);
    var date = form.querySelector('[name="expense_date"]');
    if (date) date.value = cfg.today || '';
    var fileText = one('[data-foece-quick-files]');
    if (fileText) fileText.textContent = 'No receipt selected';
    var sel = one('[data-foece-quick-assignment]');
    if (sel) sel.innerHTML = assignmentOptions();
  }
  function prepareExpenseModal() {
    var form = one('[data-foece-expense-form]'); if (!form) return;
    form.reset();
    expenseMessage('');
    var claimId = one('[data-foece-expense-claim]');
    if (claimId) claimId.value = String(state.selected || '');
    var date = form.querySelector('[name="expense_date"]');
    if (date) date.value = cfg.today || '';
    var sel = one('[data-foece-assignment]');
    if (sel) sel.innerHTML = assignmentOptions();
  }
  function expenseMessage(message) {
    var el = one('[data-foece-expense-message]'); if (!el) return;
    el.textContent = message || '';
    el.classList.toggle('show', !!message);
  }
  function confirmDialog(title, message, okLabel) {
    return new Promise(function (resolve) {
      var dlg = document.createElement('dialog');
      dlg.className = 'foec-confirm';
      dlg.innerHTML = '<header><h3>' + esc(title) + '</h3></header><p>' + esc(message) + '</p>' +
        '<footer><button type="button" class="foec-icl-btn" data-c="0">Cancel</button>' +
        '<button type="button" class="foec-icl-btn primary" data-c="1">' + esc(okLabel || 'Confirm') + '</button></footer>';
      var done = false;
      function finish(v) { if (done) return; done = true; if (dlg.open) dlg.close(); if (dlg.parentNode) dlg.parentNode.removeChild(dlg); resolve(v); }
      dlg.addEventListener('click', function (e) { var b = e.target.closest('[data-c]'); if (b) finish(b.getAttribute('data-c') === '1'); });
      dlg.addEventListener('cancel', function (e) { e.preventDefault(); finish(false); });
      root.appendChild(dlg);
      if (typeof dlg.showModal === 'function') dlg.showModal(); else dlg.setAttribute('open', '');
      var ok = dlg.querySelector('[data-c="1"]'); if (ok) ok.focus();
    });
  }
  function submitClaim() {
    if (state.submitting || !state.selected) return;
    confirmDialog('Submit claim', 'Submit this claim to your manager? You can edit it again only if it is returned.', 'Submit').then(function (yes) {
    if (!yes) return;
    state.submitting = true;
    var btn = one('[data-foece-submit]'); if (btn) btn.disabled = true;
    return post(ep.expenseClaimSubmit, { claim_id: state.selected }).then(function () {
      toast('Claim submitted to your manager.');
      setStatusFilter('submitted');
      syncFilterControls();
      return loadClaims();
    }).catch(function (error) {
      toast(error.message || 'Could not submit claim.', true);
      if (btn) btn.disabled = false;
    }).then(function () { state.submitting = false; });
    });
  }

  root.addEventListener('click', function (event) {
    var el = event.target;
    if (el.closest('[data-foece-new]')) { prepareQuickModal(); modal('quick', true); icons(); return; }
    if (el.closest('[data-foece-close]')) {
      if (state.quickBusy || state.expenseBusy) return;
      modal('quick', false); modal('expense', false); return;
    }
    var open = el.closest('[data-foece-open]');
    if (open) { if (phone()) { detailMode(true); scrollToPage(); } openClaim(open.getAttribute('data-foece-open')); return; }
    if (el.closest('[data-foece-back]')) { detailMode(false); state.selected = 0; renderList(); scrollToPage(); return; }
    var toggle = el.closest('[data-foece-toggle-filters]');
    if (toggle) { var on = root.classList.toggle('foece-filters-open'); toggle.setAttribute('aria-expanded', String(on)); return; }
    if (el.closest('[data-foece-search-submit]')) { state.filters.q = one('[data-foece-search]').value.trim(); loadClaims(); return; }
    if (el.closest('[data-foece-refresh]') || el.closest('[data-foece-retry]')) { loadClaims(); return; }
    if (el.closest('[data-foece-apply]')) { readFiltersFromControls(); loadClaims(); return; }
    if (el.closest('[data-foece-clear]')) {
      state.filters = { q: '', status: state.filters.status, from: '', to: '', category: '' };
      syncFilterControls(); loadClaims(); return;
    }
    var kpi = el.closest('[data-foece-kpi]');
    if (kpi) {
      setStatusFilter(kpi.getAttribute('data-foece-kpi') || '');
      loadClaims(); return;
    }
    var tab = el.closest('[data-foece-tab]');
    if (tab) {
      setStatusFilter(tab.getAttribute('data-foece-tab') || '');
      loadClaims(); return;
    }
    if (el.closest('[data-foece-add-expense]')) {
      if (state.expenseBusy) return;
      prepareExpenseModal(); modal('expense', true); icons(); return;
    }
    if (el.closest('[data-foece-submit]')) { submitClaim(); }
  });
  root.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape' && !state.quickBusy && !state.expenseBusy) {
      modal('quick', false); modal('expense', false);
    }
  });

  one('[data-foece-search]').addEventListener('keydown', function(ev) { if(ev.key==='Enter') { ev.preventDefault(); state.filters.q=this.value.trim(); loadClaims(); } });
  var statusEl = one('[data-foece-status]');
  if (statusEl) {
    statusEl.addEventListener('change', function () {
      setStatusFilter(statusEl.value);
    });
  }

  var quickForm = one('[data-foece-quick-form]');
  if (quickForm) {
    var qfile = quickForm.querySelector('[name="proofs[]"]');
    if (qfile) {
      qfile.addEventListener('change', function () {
        var files = Array.prototype.slice.call(qfile.files || []);
        one('[data-foece-quick-files]').textContent = files.length ? files.map(function (f) { return f.name; }).join(' · ') : 'No receipt selected';
        quickMessage('', false);
      });
    }
    quickForm.addEventListener('submit', function (ev) {
      ev.preventDefault(); if (state.quickBusy) return;
      var files = quickForm.querySelector('[name="proofs[]"]');
      if (!files || !files.files.length) { quickMessage('Please attach a bill or receipt.', true); return; }
      if (files.files.length > 5) { quickMessage('You can attach up to five files.', true); return; }
      for (var i = 0; i < files.files.length; i++) {
        if (files.files[i].size > 10485760 || files.files[i].size === 0) {
          quickMessage('Every file must be smaller than 10 MB and not empty.', true); return;
        }
      }
      var amount = Number(quickForm.querySelector('[name="amount"]').value);
      if (!isFinite(amount) || amount <= 0) { quickMessage('Enter a valid amount.', true); return; }
      state.quickBusy = true;
      var btn = one('[data-foece-quick-submit]');
      if (btn) { btn.disabled = true; btn.setAttribute('aria-busy', 'true'); }
      var closers = Array.prototype.slice.call(root.querySelectorAll('[data-foece-modal="quick"] [data-foece-close]'));
      closers.forEach(function (x) { x.disabled = true; });
      var fd = new FormData(quickForm);
      var title = String(fd.get('description') || 'Expense').trim().substring(0, 255);
      quickMessage('Validating receipt...', false);
      proofSelectionCheck(files.files).then(function () {
        var claimPromise = state.quickDraftId ? Promise.resolve(state.quickDraftId) : post(ep.expenseClaimCreate, { purpose: title, employee_note: '' }).then(function (r) {
          var id = n(((r.data || {}).claim || {}).id);
          if (!id) throw new Error('Claim was not created correctly.');
          state.quickDraftId = id; return id;
        });
        quickMessage('Saving expense and receipt...', false);
        return claimPromise.then(function (id) {
          if (state.quickUploaded) return id;
          fd.set('claim_id', String(id));
          return postForm(ep.expenseClaimExpenseStore, fd).then(function () { state.quickUploaded = true; return id; });
        });
      }).then(function (id) {
        quickMessage('Sending claim to your manager...', false);
        return post(ep.expenseClaimSubmit, { claim_id: id });
      }).then(function () {
        state.selected = state.quickDraftId;
        if (phone()) detailMode(true);
        setStatusFilter('submitted');
        modal('quick', false); quickForm.reset();
        state.quickDraftId = 0; state.quickUploaded = false; quickMessage('', false);
        toast('Expense and receipt submitted for manager review.');
        syncFilterControls();
        loadClaims();
      }).catch(function (e) {
        var id = state.quickDraftId;
        quickMessage((e.message || 'Could not submit expense.') + (id ? (state.quickUploaded
          ? ' Your receipt is saved; retry Submit or finish later from Draft.'
          : ' Your draft is saved. You can retry here or finish later from Draft.') : ''), true);
        if (id) { setStatusFilter('draft'); state.selected = id; syncFilterControls(); loadClaims(); }
      }).finally(function () {
        state.quickBusy = false;
        if (btn) { btn.disabled = false; btn.removeAttribute('aria-busy'); }
        closers.forEach(function (x) { x.disabled = false; });
      });
    });
  }

  var expenseForm = one('[data-foece-expense-form]');
  if (expenseForm) {
    var proofInput = expenseForm.querySelector('input[type="file"]');
    if (proofInput) proofInput.addEventListener('change', function () { expenseMessage(''); });
    expenseForm.addEventListener('submit', function (ev) {
      ev.preventDefault(); if (state.expenseBusy) return; expenseMessage('');
      var fd = new FormData(expenseForm);
      var files = expenseForm.querySelector('input[type="file"]');
      var claimId = n(fd.get('claim_id'));
      if (!claimId) { expenseMessage('Select an editable draft or returned claim before adding an expense.'); return; }
      if (!files || !files.files || !files.files.length) { expenseMessage('Attach at least one bill or proof.'); return; }
      if (files.files.length > 5) { expenseMessage('A maximum of 5 receipts is allowed.'); return; }
      for (var j = 0; j < files.files.length; j++) {
        if (!files.files[j].size || files.files[j].size > 10485760) {
          expenseMessage('Each receipt must be between 1 byte and 10 MB.'); return;
        }
      }
      state.expenseBusy = true;
      var btn = one('[data-foece-expense-submit]');
      if (btn) { btn.disabled = true; btn.setAttribute('aria-busy', 'true'); btn.textContent = 'Checking receipt…'; }
      proofSelectionCheck(files.files).then(function () {
        if (btn) btn.textContent = 'Saving expense…';
        return postForm(ep.expenseClaimExpenseStore, fd);
      }).then(function () {
        modal('expense', false); expenseForm.reset();
        var h = one('[data-foece-expense-claim]'); if (h) h.value = String(claimId);
        toast('Expense and proof added. Submit the claim when ready.');
        state.selected = claimId;
        return loadClaims();
      }).catch(function (e) {
        expenseMessage(e.message || 'Unable to save expense. Nothing was submitted.');
      }).finally(function () {
        state.expenseBusy = false;
        if (btn) { btn.disabled = false; btn.removeAttribute('aria-busy'); btn.innerHTML = '<i data-lucide="plus"></i> Add Expense'; icons(); }
      });
    });
  }

  syncFilterControls(); icons();
  loadClaims();
})();