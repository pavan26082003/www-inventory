/* HRMS Field Operations V1 — manager Expense Claims (Logs & Monitoring erp-* shell). */
(function () {
  'use strict';
  var root = document.querySelector('[data-foecr-root]');
  if (!root) return;
  var configEl = root.querySelector('[data-foecr-config]');
  var cfg = {};
  try { cfg = JSON.parse(configEl ? configEl.textContent : '{}'); } catch (_) { cfg = {}; }
  var ep = cfg.endpoints || {};
  var state = {
    filters: { q: '', status: 'submitted', employee: '', from: '', to: '', category: '' },
    claims: [], summary: {}, employees: [],
    selected: 0, loading: false, reviewing: false, requestVersion: 0
  };
  var listEl = root.querySelector('[data-foecr-list]');
  var detailEl = root.querySelector('[data-foecr-detail]');

  var phone = window.matchMedia('(max-width: 767px), (max-width: 980px) and (pointer: coarse)');
  var inboxScroll = 0, detailVersion = 0;
  function scrollHost() { return root.closest('.content') || document.scrollingElement; }
  function toggleFilters(open) {
    root.classList.toggle('foec-filters-open', open);
    var button = one('[data-foecr-toggle-filters]');
    if (button) button.setAttribute('aria-expanded', String(open));
  }
  function backToClaims(restore) {
    root.classList.remove('foec-mobile-detail');
    if (restore) {
      scrollHost().scrollTop = inboxScroll;
      var row = one('[data-foecr-open="' + state.selected + '"]');
      if (row) row.focus({ preventScroll: true });
    }
  }
  function showMobileDetail() {
    if (!phone.matches) return;
    if (!root.classList.contains('foec-mobile-detail')) inboxScroll = scrollHost().scrollTop;
    root.classList.add('foec-mobile-detail');
    root.scrollIntoView({ block: 'start', behavior: 'instant' });
    var heading = one('[data-foecr-detail-heading]');
    if (heading) heading.focus({ preventScroll: true });
  }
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
        style: 'currency', currency: 'INR', minimumFractionDigits: amount % 1 ? 2 : 0, maximumFractionDigits: 2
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
    return ({ '': 'All', submitted: 'Pending', done: 'Done', returned: 'Returned', rejected: 'Rejected', draft: 'Draft' })[key] || 'Claims';
  }
  function initials(name) {
    var parts = String(name || 'Employee').trim().split(/\s+/).filter(Boolean);
    if (!parts.length) return 'E';
    return (parts[0].charAt(0) + (parts.length > 1 ? parts[parts.length - 1].charAt(0) : '')).toUpperCase();
  }
  function statusChip(value) {
    var statuses = {
      submitted: 'Pending review', done: 'Done', returned: 'Returned', rejected: 'Rejected', draft: 'Draft'
    };
    var key = String(value || '').toLowerCase();
    return '<span class="foec-chip ' + esc(key) + '">' + esc(statuses[key] || key || 'Unknown') + '</span>';
  }
  function proofUrl(id) { return String(ep.expenseClaimProofDownload || '').replace(/\/$/, '') + '/' + encodeURIComponent(id); }
  function toast(message, isError) {
    var el = one('[data-foecr-toast]'); if (!el) return;
    el.textContent = message;
    el.classList.toggle('error', !!isError);
    el.hidden = false;
    clearTimeout(toast.timer);
    toast.timer = setTimeout(function () { el.hidden = true; }, 4500);
  }
  function showError(message) {
    var el = one('[data-foecr-error]'); if (!el) return;
    el.hidden = !message;
    var span = one('[data-foecr-error-message]'); if (span) span.textContent = message || '';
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
          response.status === 403 ? 'You do not have access to these claims.' :
          'The HRMS server returned an unexpected response (' + response.status + ').');
      }
      if (!response.ok || json.success === false) throw new Error(json.message || 'Request failed (' + response.status + ').');
      return json.data || {};
    });
  }
  function get(url, filters) {
    if (!url) return Promise.reject(new Error('The Expense Claims API is not configured.'));
    var suffix = encode(filters);
    return fetch(url + (suffix ? (url.indexOf('?') === -1 ? '?' : '&') + suffix : ''), {
      credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' }
    }).then(parseResponse);
  }
  function fetchCsrf() {
    if (!ep.expenseClaimCsrf) return Promise.reject(new Error('The claims security endpoint is unavailable.'));
    return get(ep.expenseClaimCsrf).then(function (data) {
      if (!data.hash) throw new Error('Could not refresh the security token. Reload the page.');
      return data;
    });
  }
  function postReview(body) {
    if (!ep.expenseClaimReview) return Promise.reject(new Error('The claims review endpoint is not configured.'));
    return fetchCsrf().then(function (security) {
      var csrfName = security.tokenName || (cfg.csrf || {}).tokenName;
      var csrfHeader = security.headerName || (cfg.csrf || {}).headerName || 'X-CSRF-TOKEN';
      var headers = { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' };
      headers[csrfHeader] = security.hash;
      headers['X-CSRF-TOKEN'] = security.hash;
      if (csrfName) body[csrfName] = security.hash;
      return fetch(ep.expenseClaimReview, { method: 'POST', credentials: 'same-origin', headers: headers, body: JSON.stringify(body) }).then(parseResponse);
    });
  }
  function setLoading(loading) {
    state.loading = loading;
    var refresh = one('[data-foecr-refresh]');
    var apply = one('[data-foecr-apply]');
    if (refresh) refresh.disabled = loading;
    if (apply) apply.disabled = loading;
  }
  function syncStatusUi() {
    var status = state.filters.status;
    var statusEl = one('[data-foecr-status]');
    if (statusEl) statusEl.value = status;
    Array.prototype.forEach.call(root.querySelectorAll('[data-foecr-tab]'), function (tab) {
      var active = (tab.getAttribute('data-foecr-tab') || '') === status;
      tab.classList.toggle('active', active);
      tab.setAttribute('aria-selected', String(active));
    });
    var title = one('[data-foecr-list-title]');
    if (title) title.textContent = tabLabel(status);
  }
  function renderKpis() {
    var s = state.summary;
    var map = {
      submitted: n(s.submitted_count),
      done: n(s.done_count),
      returned: n(s.returned_count),
      total: n(s.total_claims)
    };
    Object.keys(map).forEach(function (key) {
      var el = one('[data-foecr-kpi-val="' + key + '"]');
      if (el) el.textContent = String(map[key]);
    });
    one('[data-foecr-total]').textContent = String(state.claims.length);
    renderTabs();
    syncStatusUi();
  }
  function renderTabs() {
    Array.prototype.forEach.call(root.querySelectorAll('[data-foecr-tab]'), function (tab) {
      var key = tab.getAttribute('data-foecr-tab') || '';
      var count = key === '' ? n(state.summary.total_claims) : n(state.summary[key + '_count']);
      var label = tab.getAttribute('data-foecr-tab-label') || tab.textContent.replace(/\s*\d+\s*$/, '').trim();
      tab.setAttribute('data-foecr-tab-label', label);
      tab.innerHTML = esc(label) + (count || count === 0 ? ' <b>' + count + '</b>' : '');
    });
  }
  function renderEmployees() {
    var select = one('[data-foecr-employee]'); if (!select) return;
    select.innerHTML = '<option value="">All employees</option>' + state.employees.map(function (emp) {
      return '<option value="' + esc(emp.id) + '">' + esc(emp.display_name || 'Employee') + (emp.employee_code ? ' · ' + esc(emp.employee_code) : '') + '</option>';
    }).join('');
    select.value = state.filters.employee;
  }
  function claimRow(c) {
    var id = n(c.id);
    var name = c.employee_name || 'Employee';
    var claimNo = c.claim_no || ('CLM-' + id);
    var assignment = n(c.linked_assignment_count) > 1 ? 'Multiple assignments' : (c.latest_assignment_title || c.latest_assignment_no || 'Not linked');
    var date = c.latest_expense_date || c.submitted_at || c.updated_at;
    var action = c.status === 'submitted' ? 'Review' : 'Open';
    return '<button type="button" class="foec-row' + (state.selected === id ? ' active' : '') + '" data-foecr-open="' + id + '">' +
      '<span class="foec-avatar" aria-hidden="true">' + esc(initials(name)) + '</span>' +
      '<span class="foec-row-copy">' +
      '<strong>' + esc(c.purpose || 'Expense claim') + '</strong>' +
      '<span class="foec-row-sub">' + esc(claimNo) + ' · ' + esc(name) + (c.employee_code ? ' · ' + esc(c.employee_code) : '') + '</span>' +
      '<span class="foec-row-meta"><span><i data-lucide="briefcase"></i>' + esc(assignment) + '</span><span><i data-lucide="paperclip"></i>' + n(c.proof_count) + '</span><span><i data-lucide="calendar"></i>' + esc(dateText(date)) + '</span></span>' +
      '</span>' +
      '<span class="foec-row-side">' + statusChip(c.status) +
      '<strong class="foec-amount">' + esc(money(c.total_amount)) + '</strong>' +
      '<em class="foec-row-cta">' + esc(action) + ' <i data-lucide="arrow-right"></i></em>' +
      '</span></button>';
  }
  function renderList() {
    if (!state.claims.length) {
      listEl.innerHTML = '<div class="foec-empty"><i data-lucide="inbox"></i><strong>No claims here</strong>' +
        (state.filters.status === 'submitted' ? 'No submitted claims are awaiting review.' : 'Try another tab or clear your filters.') + '</div>';
    } else {
      listEl.innerHTML = state.claims.map(claimRow).join('');
    }
    icons();
  }
  function fileSize(bytes) {
    var count = n(bytes);
    return count >= 1048576 ? (count / 1048576).toFixed(1) + ' MB' : count >= 1024 ? Math.round(count / 1024) + ' KB' : count + ' B';
  }
  function detailHtml(data) {
    var c = data.claim || {}, ex = Array.isArray(data.expenses) ? data.expenses : [], proofs = [];
    ex.forEach(function (expense) { (expense.proofs || []).forEach(function (p) { proofs.push(p); }); });
    var id = n(c.id);
    var html = '<div class="foec-detail">' +
      '<div class="foec-detail-head">' +
      '<div class="foec-detail-id"><h3>' + esc(c.claim_no || ('Claim #' + id)) + '</h3>' +
      '<p>' + esc(c.employee_name || 'Employee') + (c.employee_code ? ' · ' + esc(c.employee_code) : '') + '</p></div>' +
      statusChip(c.status) + '</div>' +
      '<div class="foec-detail-grid">' +
      '<div class="foec-mini"><span>Purpose</span><strong>' + esc(c.purpose || 'Expense claim') + '</strong></div>' +
      '<div class="foec-mini"><span>Total</span><strong>' + esc(money(c.total_amount)) + '</strong></div>' +
      '<div class="foec-mini"><span>Submitted</span><strong>' + esc(dateTimeText(c.submitted_at)) + '</strong></div>' +
      '<div class="foec-mini"><span>Manager</span><strong>' + esc(c.manager_name || 'Not assigned') + '</strong></div>' +
      '</div>' +
      '<div class="foec-section"><h4>Expense items (' + ex.length + ')</h4>' +
      (ex.length ? '<div class="foec-expense-list">' + ex.map(function (e) {
        return '<div class="foec-expense-item"><div><strong>' + esc(humanCategory(e.category)) + '</strong>' +
          '<p>' + esc(dateText(e.expense_date)) + ' · ' + esc(e.assignment_title || e.assignment_no || 'Not linked') + '</p>' +
          (e.description ? '<p>' + esc(e.description) + '</p>' : '') + '</div><span class="foec-amount">' + esc(money(e.amount)) + '</span></div>';
      }).join('') + '</div>' : '<p class="foec-note">No expense items recorded.</p>') + '</div>' +
      '<div class="foec-section"><h4>Receipts (' + proofs.length + ')</h4>' +
      (proofs.length ? '<div class="foec-proof-list">' + proofs.map(function (p) {
        return '<a class="foec-proof-link" ' + (/^image\/(jpeg|png|webp|gif)$/i.test(String(p.file_mime || '')) ? 'data-foecr-image-preview ' : '') + 'href="' + esc(proofUrl(p.id)) + '" target="_blank" rel="noopener noreferrer"><span><strong>' +
          esc(p.file_original_name || 'Receipt') + '</strong><small>' + esc(fileSize(p.file_size)) + '</small></span><i data-lucide="external-link"></i></a>';
      }).join('') + '</div>' : '<p class="foec-note">No receipt files attached.</p>') + '</div>';

    if (c.status === 'submitted') {
      html += '<div class="foec-section foec-pin"><h4>Review & decision</h4>' +
        '<label class="erp-field full"><span>Review comments (required to Return or Reject)</span>' +
        '<textarea class="erp-textarea" data-foecr-review-note maxlength="2000" placeholder="Explain the review decision..."></textarea></label>' +
        '<div class="foec-review-actions">' +
        '<button type="button" class="erp-btn foec-btn-success" data-foecr-review="done"><i data-lucide="check"></i> Mark Done</button>' +
        '<button type="button" class="erp-btn foec-btn-warning" data-foecr-review="returned"><i data-lucide="rotate-ccw"></i> Return</button>' +
        '<button type="button" class="erp-btn foec-btn-danger" data-foecr-review="rejected"><i data-lucide="x-circle"></i> Reject</button>' +
        '</div>' +
        '<p class="foec-note" style="margin-top:8px">Done closes review only; it is not a payment confirmation.</p></div>';
    } else if (c.manager_note) {
      html += '<div class="foec-banner ' + (c.status === 'done' ? 'success' : 'danger') + '"><strong>Manager note:</strong> ' + esc(c.manager_note) + '</div>';
    }
  html += '</div>';
    return html;
  }
  function openClaim(id) {
    id = n(id); if (id <= 0) return;
    state.selected = id;
    var version = ++detailVersion;
    renderList();
    var note = one('[data-foecr-detail-note]');
    if (note) note.textContent = 'Loading…';
    detailEl.innerHTML = '<div class="foec-loading">Loading claim details…</div>';
    return get(ep.expenseClaimDetail, { claim_id: id }).then(function (data) {
      if (state.selected !== id || version !== detailVersion) return;
      if (note) note.textContent = (data.claim && data.claim.claim_no) || ('Claim #' + id);
      detailEl.innerHTML = detailHtml(data);
      icons();
    }).catch(function (error) {
      if (state.selected !== id || version !== detailVersion) return;
      detailEl.innerHTML = '<div class="foec-empty"><strong>Unable to load this claim</strong>' + esc(error.message || 'Please try again.') + '</div>';
    });
  }
  function syncFilterControls() {
    one('[data-foecr-search]').value = state.filters.q;
    one('[data-foecr-category]').value = state.filters.category;
    one('[data-foecr-from-date]').value = state.filters.from;
    one('[data-foecr-to-date]').value = state.filters.to;
    var emp = one('[data-foecr-employee]'); if (emp) emp.value = state.filters.employee;
    syncStatusUi();
  }
  function readFiltersFromControls() {
    state.filters.q = one('[data-foecr-search]').value.trim();
    state.filters.category = one('[data-foecr-category]').value;
    state.filters.from = one('[data-foecr-from-date]').value;
    state.filters.to = one('[data-foecr-to-date]').value;
    var emp = one('[data-foecr-employee]');
    state.filters.employee = emp ? emp.value : '';
    var statusEl = one('[data-foecr-status]');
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
      status: f.status, q: f.q, employee_user_id: f.employee, from_date: f.from, to_date: f.to, category: f.category
    }).then(function (data) {
      if (version !== state.requestVersion) return;
      state.claims = Array.isArray(data.claims) ? data.claims : [];
      state.summary = data.summary || {};
      state.employees = Array.isArray(data.employees) ? data.employees : [];
      renderKpis(); renderEmployees(); renderList();
      if (phone.matches && !root.classList.contains('foec-mobile-detail')) {
        // Inbox is the initial phone screen; never auto-open a claim.
        if (!state.claims.some(function (c) { return n(c.id) === state.selected; })) state.selected = 0;
        renderList();
      } else if (state.selected && state.claims.some(function (c) { return n(c.id) === state.selected; })) {
        openClaim(state.selected);
      } else if (state.claims.length && !phone.matches) {
        openClaim(state.claims[0].id);
      } else {
        state.selected = 0;
        ++detailVersion;
        backToClaims(false);
        var note = one('[data-foecr-detail-note]');
        if (note) note.textContent = 'Select a claim to review';
        detailEl.innerHTML = '<div class="foec-empty"><i data-lucide="mouse-pointer-click"></i><strong>No claim selected</strong>Choose a claim from the list to review expenses and receipts.</div>';
        icons();
      }
    }).catch(function (error) {
      if (version !== state.requestVersion) return;
      showError(error.message || 'Unable to load claims.');
    }).then(function () { if (version === state.requestVersion) setLoading(false); });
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
  function submitReview(decision) {
    if (state.reviewing || !state.selected) return;
    var textArea = one('[data-foecr-review-note]');
    var note = textArea ? textArea.value.trim() : '';
    if (decision !== 'done' && !note) { toast('Enter a review note before returning or rejecting this claim.', true); if (textArea) textArea.focus(); return; }
    var message = decision === 'done' ? 'Mark this claim Done? This is not a payment confirmation.' :
      decision === 'returned' ? 'Return this claim to the employee for corrections?' : 'Reject this expense claim?';
    var okLabel = decision === 'done' ? 'Mark Done' : decision === 'returned' ? 'Return' : 'Reject';
    confirmDialog(okLabel + ' claim', message, okLabel).then(function (yes) {
      if (!yes) return;
      state.reviewing = true;
      var buttons = root.querySelectorAll('[data-foecr-review]');
      Array.prototype.forEach.call(buttons, function (button) { button.disabled = true; });
      return postReview({ claim_id: state.selected, decision: decision, manager_note: note }).then(function () {
      toast(decision === 'done' ? 'Claim marked Done.' : decision === 'returned' ? 'Claim returned to the employee.' : 'Claim rejected.');
      if (phone.matches) backToClaims(false);
      return loadClaims();
    }).catch(function (error) {
      toast(error.message || 'Review could not be saved.', true);
      Array.prototype.forEach.call(buttons, function (button) { button.disabled = false; });
    }).then(function () { state.reviewing = false; });
    });
  }

  root.addEventListener('click', function (event) {
    var el = event.target;
    var receipt = el.closest('[data-foecr-image-preview]');
    var dialog = one('[data-foecr-receipt-dialog]');
    if (receipt && dialog && typeof dialog.showModal === 'function') {
      event.preventDefault();
      var img = one('[data-foecr-receipt-image]');
      var err = one('[data-foecr-receipt-error]');
      err.hidden = true; img.hidden = false;
      img.onerror = function () { img.hidden = true; err.hidden = false; };
      one('[data-foecr-receipt-original]').href = receipt.href;
      img.src = receipt.href;
      dialog.showModal(); return;
    }
    if (el.closest('[data-foecr-close-receipt]')) { if (dialog && dialog.open) dialog.close(); return; }
    var open = el.closest('[data-foecr-open]');
    if (open) { if (!state.reviewing) { openClaim(open.getAttribute('data-foecr-open')); showMobileDetail(); } return; }
    if (el.closest('[data-foecr-back]')) { if (!state.reviewing) backToClaims(true); return; }
    if (el.closest('[data-foecr-toggle-filters]')) { toggleFilters(!root.classList.contains('foec-filters-open')); return; }
    if (el.closest('[data-foecr-search-submit]')) { readFiltersFromControls(); loadClaims(); return; }
    if (el.closest('[data-foecr-refresh]') || el.closest('[data-foecr-retry]')) { loadClaims(); return; }
    if (el.closest('[data-foecr-apply]')) { readFiltersFromControls(); toggleFilters(false); loadClaims(); return; }
    if (el.closest('[data-foecr-clear]')) {
      state.filters = { q: '', status: state.filters.status, employee: '', from: '', to: '', category: '' };
      syncFilterControls(); loadClaims(); return;
    }
    var kpi = el.closest('[data-foecr-kpi]');
    if (kpi) {
      state.filters.q = one('[data-foecr-search]').value.trim();
      setStatusFilter(kpi.getAttribute('data-foecr-kpi') || '');
      loadClaims(); return;
    }
    var tab = el.closest('[data-foecr-tab]');
    if (tab) {
      state.filters.q = one('[data-foecr-search]').value.trim();
      setStatusFilter(tab.getAttribute('data-foecr-tab') || '');
      loadClaims(); return;
    }
    var decision = el.closest('[data-foecr-review]');
    if (decision) { submitReview(decision.getAttribute('data-foecr-review')); }
  });

  var statusEl = one('[data-foecr-status]');
  if (statusEl) {
    statusEl.addEventListener('change', function () {
      setStatusFilter(statusEl.value);
    });
  }

  var receiptDialog = one('[data-foecr-receipt-dialog]');
  if (receiptDialog) receiptDialog.addEventListener('close', function () { one('[data-foecr-receipt-image]').removeAttribute('src'); });
  one('[data-foecr-search]').addEventListener('keydown', function (event) {
    if (event.key === 'Enter') { event.preventDefault(); readFiltersFromControls(); loadClaims(); }
  });
  function viewportChanged() {
    if (!phone.matches) {
      backToClaims(false);
      if (state.claims.length && !state.reviewing) openClaim(state.selected || state.claims[0].id);
    }
  }
  if (phone.addEventListener) phone.addEventListener('change', viewportChanged);
  else phone.addListener(viewportChanged);
  syncFilterControls(); icons();
  loadClaims();
})();