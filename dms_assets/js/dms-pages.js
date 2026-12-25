/* DMS Navigator — per-page live data & interactions */
(function (window, document) {
  'use strict';

  window.DMSPages = window.DMSPages || {};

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
    if (lower.indexOf('approv') !== -1 || lower === 'published' || lower === 'active') cls += ' dms-chip--approved';
    else if (lower.indexOf('pending') !== -1 || lower.indexOf('review') !== -1) cls += ' dms-chip--pending';
    else if (lower.indexOf('reject') !== -1 || lower === 'expired') cls += ' dms-chip--rejected';
    return '<span class="' + cls + '">' + v + '</span>';
  }

  function docActionsHtml(id, doc) {
    var sid = esc(id);
    var canDownload = !!(doc && (Number(doc.can_download) || doc.can_download === true));
    var html = '<div class="dms-table-actions">'
      + '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="view" data-doc-id="' + sid + '">View</button>';
    if (canDownload) {
      html += '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="download" data-doc-id="' + sid + '">Download</button>';
    }
    html += '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="preview" data-doc-id="' + sid + '">Preview</button>'
      + '</div>';
    return html;
  }

  function pageRoot() {
    var c = document.getElementById('dmsPageContent');
    return c ? c.querySelector('[data-dms-page]') : null;
  }

  function setText(sel, text) {
    var el = pageRoot() && pageRoot().querySelector(sel);
    if (el) el.textContent = text;
  }

  function refreshDocsRegistry(docs) {
    if (docs) window.DMS_DEMO_DOCS = docs;
    if (window.DMSDemo && window.DMSDemo.refreshDocuments) {
      return window.DMSDemo.refreshDocuments();
    }
    return Promise.resolve();
  }

  function setKpi(key, value) {
    setText('[data-dms-kpi="' + key + '"] .dms-kpi-card-value', value);
  }

  function severityClass(severity) {
    var s = String(severity || '').toLowerCase();
    if (s === 'high' || s === 'danger') return 'dms-chip--rejected';
    if (s === 'medium' || s === 'warning') return 'dms-chip--pending';
    return '';
  }

  function initDashboard() {
    var root = pageRoot();
    if (!root) return;
    apiFetch('dashboard/data').then(function (res) {
      if (!res || !res.success || !res.data) return;
      var d = res.data;
      var stats = d.stats || d.kpis || d;
      if (stats.total_documents != null) setKpi('total-docs', String(stats.total_documents));
      if (stats.pending_approvals != null) setKpi('pending', String(stats.pending_approvals));
      if (stats.expiring_soon != null) setKpi('expiring', String(stats.expiring_soon));
      if (stats.published != null) setKpi('published', String(stats.published));
      if (stats.archived != null) setKpi('archived', String(stats.archived));
      if (stats.active_shares != null) setKpi('shares', String(stats.active_shares));
      // Confidential is refreshed from vault/status — workspace dashboard
      // payloads exclude vault docs and would incorrectly force this to 0.
    }).catch(function () { /* keep server-rendered values */ });

    // Vault-aware confidential count (workspace stats exclude vault docs).
    apiFetch('vault/status').then(function (res) {
      if (!res || !res.success) return;
      var payload = res.data || {};
      var total = payload.confidential_count;
      if (total == null && payload.vault) total = payload.vault.confidential_count;
      if (total == null) return;
      var confCard = root.querySelector('[data-dms-kpi-action="confidential"] .dms-kpi-card-value');
      if (confCard) confCard.textContent = String(total);
    }).catch(function () { /* ignore */ });

    apiFetch('dashboard/recent-documents').then(function (res) {
      if (!res || !res.success) return;
      var docs = (res.data && res.data.documents) ? res.data.documents : (res.data || []);
      if (!Array.isArray(docs) || !docs.length) return;
      var tbody = root.querySelector('[data-dms-table="documents"] tbody');
      if (!tbody) return;
      tbody.innerHTML = docs.slice(0, 6).map(function (doc) {
        return '<tr data-dms-doc-row data-doc-id="' + esc(doc.id) + '" data-department="' + esc(doc.department) + '" data-status="' + esc(doc.status) + '">'
          + '<td data-label="Document"><strong>' + esc(doc.title) + '</strong><br><span style="font-size:11px;color:var(--dms-text-muted);">' + esc(doc.document_no || doc.id) + '</span></td>'
          + '<td data-label="Department">' + esc(doc.department) + '</td>'
          + '<td data-label="Status">' + chipHtml(doc.status) + '</td>'
          + '<td data-label="Updated">' + esc(doc.updated_at || '—') + '</td>'
          + '<td data-label="Actions">' + docActionsHtml(doc.id, doc) + '</td></tr>';
      }).join('');
    }).catch(function () { /* ignore */ });

    root.querySelectorAll('.dms-bar-row').forEach(function (row) {
      if (row.getAttribute('data-dms-goto')) return;
      row.style.cursor = 'pointer';
      row.addEventListener('click', function () {
        var label = row.querySelector('span');
        if (!label || !window.DMS) return;
        var dept = label.textContent.trim();
        try {
          sessionStorage.setItem('dms_page_filters', JSON.stringify({ 'document-library': { department: dept } }));
        } catch (e) { /* ignore */ }
        window.DMS.loadPage('document-library');
      });
    });
  }

  function initDocumentLibrary() {
    if (window.DMSDemo && window.DMSDemo.reloadDocumentLibrary) {
      window.DMSDemo.reloadDocumentLibrary();
    }
  }

  function initMyDocuments() {
    refreshDocsRegistry();
  }

  function initFoldersCategories() {
    var root = pageRoot();
    if (!root) return;
    var docsBody = root.querySelector('[data-dms-folder-docs]');
    var titleEl = root.querySelector('[data-dms-folder-title]');
    var metaEl = root.querySelector('[data-dms-folder-meta]');
    var countEl = root.querySelector('[data-dms-folder-doc-count]');
    var sizeEl = root.querySelector('[data-dms-folder-size]');

    function folderDocsFor(btn) {
      var folderKey = btn.getAttribute('data-folder-key') || btn.getAttribute('data-folder-dept') || '';
      var folderName = btn.getAttribute('data-folder-name') || '';
      return (window.DMS_DEMO_DOCS || []).filter(function (d) {
        if (folderKey && (String(d.department || '') === String(folderKey) || String(d.folder_key || '') === String(folderKey))) {
          return true;
        }
        return folderName !== '' && String(d.folder || '') === String(folderName);
      });
    }

    function renderFolder(btn) {
      var docs = folderDocsFor(btn);
      var folderName = btn.getAttribute('data-folder-name') || 'Documents';
      var dept = btn.getAttribute('data-folder-dept') || '';
      var owner = btn.getAttribute('data-folder-owner') || 'Admin User';
      var visibility = btn.getAttribute('data-folder-visibility') || 'Department';
      var totalBytes = 0;
      docs.forEach(function (d) {
        totalBytes += parseInt(String(d.file_size || '0').replace(/[^0-9]/g, ''), 10) || 0;
      });
      if (titleEl) titleEl.textContent = folderName;
      if (metaEl) metaEl.textContent = dept + ' · ' + visibility + ' · Owner: ' + owner;
      if (countEl) countEl.textContent = String(docs.length);
      if (sizeEl) {
        if (btn.getAttribute('data-folder-size')) {
          sizeEl.textContent = btn.getAttribute('data-folder-size');
        } else if (totalBytes >= 1048576) {
          sizeEl.textContent = (totalBytes / 1048576).toFixed(1) + ' MB';
        } else if (totalBytes >= 1024) {
          sizeEl.textContent = (totalBytes / 1024).toFixed(1) + ' KB';
        } else if (totalBytes > 0) {
          sizeEl.textContent = totalBytes + ' B';
        } else {
          sizeEl.textContent = '—';
        }
      }
      if (!docsBody) return;
      if (!docs.length) {
        docsBody.innerHTML = '<tr><td colspan="5"><div class="dms-empty-state" style="padding:24px;"><p class="dms-empty-state-text">No documents in this folder.</p></div></td></tr>';
        return;
      }
      docsBody.innerHTML = docs.map(function (doc) {
        return '<tr data-dms-doc-row data-doc-id="' + esc(doc.id) + '">'
          + '<td data-label="Title"><strong>' + esc(doc.title) + '</strong><br><span class="dms-text-muted-sm">' + esc(doc.document_no || '') + '</span></td>'
          + '<td data-label="Type">' + esc(doc.type) + '</td>'
          + '<td data-label="Owner">' + esc(doc.owner) + '</td>'
          + '<td data-label="Status">' + chipHtml(doc.status) + '</td>'
          + '<td>' + docActionsHtml(doc.id, doc) + '</td></tr>';
      }).join('');
    }

    root.querySelectorAll('[data-dms-folder-select]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        root.querySelectorAll('[data-dms-folder-select]').forEach(function (b) {
          b.style.background = '';
          b.style.color = '';
        });
        btn.style.background = 'var(--dms-primary-soft)';
        btn.style.color = 'var(--dms-primary)';
        renderFolder(btn);
      });
    });

    var active = root.querySelector('[data-dms-folder-select]');
    if (active) {
      renderFolder(active);
    }
  }

  function initSharedDocuments() {
    var root = pageRoot();
    if (!root) return;
    apiFetch('shared-documents/page-data').then(function (res) {
      if (!res || !res.success || !res.data) return;
      var shares = res.data.shares || res.data.internal_shares || res.data.items || [];
      if (!Array.isArray(shares) || !shares.length) return;

      function shareDocId(s) {
        return s.document_id || s.doc_id || '';
      }
      function shareTitle(s) {
        var title = s.document_title || s.doc || s.title || '';
        if (!title || /^Document #0$/i.test(title)) {
          var id = shareDocId(s);
          title = id ? ('Document #' + id) : '—';
        }
        return title;
      }
      function expiryLabel(s) {
        var exp = s.expires_at || s.expiry || '';
        if (!exp || String(exp).toLowerCase() === 'no expiry') return 'No expiry';
        return exp;
      }
      function expiryDateValue(s) {
        var exp = String(s.expires_at || s.expiry || '').trim();
        if (!exp || exp.toLowerCase() === 'no expiry') return '';
        var m = exp.match(/^(\d{4}-\d{2}-\d{2})/);
        return m ? m[1] : '';
      }
      function isIncomingShare(s) {
        return !!(s.direction === 'in' || s.shared_with_me);
      }

      var incoming = shares.filter(isIncomingShare);
      var outgoing = shares.filter(function (s) { return !isIncomingShare(s); });

      function renderRows(list, isIncoming) {
        return list.map(function (s) {
          var docId = shareDocId(s);
          var shareWith = s.shared_with_email || s.with || s.shared_with_name || '';
          var editBtn = !isIncoming
            ? '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-modal-open="share"'
              + ' data-doc-id="' + esc(docId) + '"'
              + ' data-share-id="' + esc(s.id || '') + '"'
              + ' data-share-with="' + esc(shareWith) + '"'
              + ' data-share-expiry="' + esc(expiryDateValue(s)) + '"'
              + ' data-share-perm="' + esc(s.permission_level || s.access || 'Viewer') + '"'
              + ' data-share-download="' + esc(s.allow_download ? '1' : '0') + '"'
              + ' data-share-reshare="' + esc(s.allow_reshare ? '1' : '0') + '"'
              + '>Edit</button> '
            : '';
          return '<tr data-dms-share-row data-doc-id="' + esc(docId) + '" data-share-id="' + esc(s.id || '') + '">'
            + '<td data-label="Document"><strong>' + esc(shareTitle(s)) + '</strong></td>'
            + '<td data-label="' + (isIncoming ? 'Shared by' : 'Shared with') + '">' + esc(isIncoming ? (s.shared_by || s.by) : (s.shared_with_name || s.with)) + '</td>'
            + '<td data-label="Access">' + esc(s.permission_level || s.access || 'View') + '</td>'
            + '<td data-label="Expires">' + esc(expiryLabel(s)) + '</td>'
            + '<td data-label="Status">' + chipHtml(s.status || 'Active') + '</td>'
            + '<td data-label="Actions">'
            + (docId ? '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="preview" data-doc-id="' + esc(docId) + '">Open</button> ' : '')
            + editBtn
            + (!isIncoming ? '<button type="button" class="dms-btn dms-btn-sm dms-btn-danger" data-dms-revoke-share data-share-id="' + esc(s.id || '') + '">Revoke</button>' : '')
            + '</td></tr>';
        }).join('');
      }
      var inBody = root.querySelector('[data-dms-tab-panel="incoming"] tbody');
      var outBody = root.querySelector('[data-dms-tab-panel="outgoing"] tbody');
      if (inBody && incoming.length) inBody.innerHTML = renderRows(incoming, true);
      if (outBody && outgoing.length) outBody.innerHTML = renderRows(outgoing, false);
      setText('.dms-kpi-card--info .dms-kpi-card-value', String(incoming.length));
      setText('.dms-kpi-card--primary .dms-kpi-card-value', String(outgoing.length));
    }).catch(function () { /* keep server-rendered rows */ });

    root.addEventListener('click', function (e) {
      var revoke = e.target.closest('[data-dms-revoke-share], [data-dms-action="revoke-share"]');
      if (!revoke) return;
      e.preventDefault();
      var shareId = revoke.getAttribute('data-share-id');
      if (!shareId) {
        revoke.closest('tr').remove();
        toast('Share revoked', 'success');
        return;
      }
      apiFetch('sharing-access/revoke-share', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ share_id: parseInt(shareId, 10) })
      }).then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Revoke failed');
        revoke.closest('tr').remove();
        toast('Share revoked', 'success');
      }).catch(function (err) { toast(err.message || 'Revoke failed', 'error'); });
    });
  }

  function initAuditLogs() {
    var root = pageRoot();
    if (!root) return;

    function renderAuditPayload(res) {
      if (!res || !res.success) return;
      var data = res.data || {};
      var logs = Array.isArray(data.logs) ? data.logs : [];
      var stats = data.stats || {};
      var tbody = root.querySelector('[data-dms-audit-body]') || root.querySelector('[data-dms-table="audit"] tbody');
      if (!tbody) return;

      if (!logs.length) {
        tbody.innerHTML = '<tr><td colspan="9" class="dms-empty-hint">No audit events are visible for the current company and permissions.</td></tr>';
      } else {
        tbody.innerHTML = logs.slice(0, 250).map(function (log) {
          var documentLabel = log.document_no || log.document_title || (log.document_id ? ('Document #' + log.document_id) : '—');
          var reference = log.reference_no || log.document_id || log.id || '—';
          return '<tr data-action="' + esc(log.action || '') + '" data-user="' + esc(log.user_name || 'System') + '" data-module="' + esc(log.module_name || 'DMS') + '" data-severity="' + esc(log.severity || 'info') + '">'
            + '<td data-label="Time">' + esc(log.created_at || '—') + '</td>'
            + '<td data-label="User">' + esc(log.user_name || 'System') + '</td>'
            + '<td data-label="Action"><strong>' + esc(log.action || 'activity') + '</strong></td>'
            + '<td data-label="Document">' + esc(documentLabel) + '</td>'
            + '<td data-label="Module">' + esc(log.module_name || 'DMS') + '</td>'
            + '<td data-label="Reference">' + esc(String(reference)) + '</td>'
            + '<td data-label="Status">' + chipHtml(log.status || 'Success') + '</td>'
            + '<td data-label="Source" style="font-size:12px;color:var(--dms-text-muted);">' + esc(log.event_source || 'dms_audit_logs') + '</td>'
            + '<td data-label="Details" style="max-width:360px;color:var(--dms-text-muted);font-size:12px;">' + esc(log.description || log.action_reason || '') + '</td>'
            + '</tr>';
        }).join('');
      }

      var total = stats.total_events != null ? parseInt(stats.total_events, 10) : logs.length;
      var success = stats.success != null ? parseInt(stats.success, 10) : logs.filter(function (l) {
        return String(l.status || 'success').toLowerCase().indexOf('fail') === -1;
      }).length;
      var failed = stats.failed != null ? parseInt(stats.failed, 10) : Math.max(0, total - success);
      var users = {};
      logs.forEach(function (l) { users[String(l.user_name || 'System')] = true; });
      var successRate = total > 0 ? Math.round((success / total) * 100) : 0;
      var map = {
        'events': String(total || 0),
        'success-rate': String(successRate) + '%',
        'failed': String(failed || 0),
        'users': String(Object.keys(users).length)
      };
      Object.keys(map).forEach(function (key) {
        var el = root.querySelector('[data-dms-audit-kpi="' + key + '"]');
        if (el) el.textContent = map[key];
      });
      var count = root.querySelector('[data-dms-audit-count]');
      if (count) count.textContent = 'Showing ' + logs.length + ' most recent events';
      initAuditFilters(root);
    }

    function loadAudit() {
      return apiFetch('audit-logs/page-data').then(renderAuditPayload).catch(function () {
        initAuditFilters(root);
      });
    }

    var refresh = root.querySelector('[data-dms-audit-refresh]');
    if (refresh && !refresh._dmsAuditBound) {
      refresh._dmsAuditBound = true;
      refresh.addEventListener('click', function () {
        loadAudit();
      });
    }
    loadAudit();
  }

  function initAuditFilters(root) {
    var table = root.querySelector('[data-dms-table="audit"]');
    if (!table) return;
    var search = root.querySelector('[data-dms-filter="search"]');
    var filters = {};
    function apply() {
      var q = search ? search.value.toLowerCase() : '';
      table.querySelectorAll('tbody tr').forEach(function (row) {
        var show = true;
        if (q && row.textContent.toLowerCase().indexOf(q) === -1) show = false;
        Object.keys(filters).forEach(function (key) {
          if (filters[key] && row.getAttribute('data-' + key) !== filters[key]) show = false;
        });
        row.hidden = !show;
      });
    }
    root.querySelectorAll('[data-dms-filter]').forEach(function (sel) {
      var key = sel.getAttribute('data-dms-filter');
      if (key === 'search' || key === 'reset' || key === 'date-from' || key === 'date-to') return;
      sel.addEventListener('change', function () {
        filters[key] = sel.value;
        apply();
      });
    });
    if (search) search.addEventListener('input', apply);
    var reset = root.querySelector('[data-dms-filter="reset"]');
    if (reset) reset.addEventListener('click', function () {
      filters = {};
      if (search) search.value = '';
      root.querySelectorAll('[data-dms-filter]').forEach(function (s) {
        var k = s.getAttribute('data-dms-filter');
        if (k !== 'search' && k !== 'reset') s.value = '';
      });
      apply();
      toast('Filters reset', 'info');
    });
  }

  function initReports() {
    var root = pageRoot();
    if (!root) return;

    var reports = (window.DMS_REPORT_CATALOG && window.DMS_REPORT_CATALOG.length ? window.DMS_REPORT_CATALOG : ((window.DMS_DEMO_DATA && window.DMS_DEMO_DATA.reports) || []));
    var previewTitle = root.querySelector('[data-dms-report-preview-title]');
    var previewDesc = root.querySelector('[data-dms-report-preview-desc]');
    var chartEl = root.querySelector('[data-dms-report-chart]');
    var periodEl = root.querySelector('[data-dms-report-period]');
    var generatedEl = root.querySelector('[data-dms-report-generated]');
    var rowsEl = root.querySelector('[data-dms-report-rows]');
    var selectedId = root.getAttribute('data-dms-selected-report') || (reports[0] && (reports[0].id || reports[0].key)) || 'document_register';
    var currentReport = null;
    var running = false;

    function setSelectedId(id) {
      selectedId = String(id || selectedId || 'document_register');
      root.setAttribute('data-dms-selected-report', selectedId);
      root.querySelectorAll('[data-dms-report-select]').forEach(function (card) {
        card.style.borderColor = card.getAttribute('data-dms-report-select') === selectedId ? 'var(--dms-primary)' : '';
      });
    }

    function setBusy(isBusy, id) {
      root.querySelectorAll('[data-dms-report-run], [data-dms-report-apply-filters]').forEach(function (btn) {
        if (isBusy) {
          btn.setAttribute('disabled', 'disabled');
          btn.setAttribute('aria-busy', 'true');
        } else {
          btn.removeAttribute('disabled');
          btn.removeAttribute('aria-busy');
        }
      });
      if (id) {
        root.querySelectorAll('[data-dms-report-select]').forEach(function (card) {
          card.classList.toggle('is-loading', isBusy && card.getAttribute('data-dms-report-select') === id);
        });
      }
    }

    function collectReportFilters() {
      var filters = {};
      root.querySelectorAll('[data-dms-report-filter]').forEach(function (field) {
        var key = field.getAttribute('data-dms-report-filter');
        if (!key) return;
        var val = String(field.value || '').trim();
        if (val !== '') filters[key] = val;
      });
      return filters;
    }

    function queryString(extra) {
      var params = new URLSearchParams();
      var filters = collectReportFilters();
      Object.keys(filters).forEach(function (key) { params.set(key, filters[key]); });
      extra = extra || {};
      Object.keys(extra).forEach(function (key) {
        if (extra[key] !== undefined && extra[key] !== null && String(extra[key]) !== '') params.set(key, extra[key]);
      });
      var qs = params.toString();
      return qs ? ('?' + qs) : '';
    }

    function reportApiUrl(path) {
      path = String(path || '').replace(/^\/+/, '');
      return (window.DMS && window.DMS.buildApiUrl) ? window.DMS.buildApiUrl(path) : ('/index.php/dms/' + path);
    }

    function renderChart(chart) {
      if (!chartEl) return;
      chart = chart || [];
      if (!chart.length) {
        chartEl.innerHTML = '<p class="dms-empty-state-text" style="margin:0;">No chart data for this report.</p>';
        return;
      }
      var maxVal = 1;
      chart.forEach(function (item) { maxVal = Math.max(maxVal, parseInt(item.value, 10) || 0); });
      chartEl.innerHTML = chart.map(function (item) {
        var val = parseInt(item.value, 10) || 0;
        var pct = maxVal > 0 ? Math.round((val / maxVal) * 100) : 0;
        return '<div class="dms-bar-row"><span>' + esc(item.label) + '</span>'
          + '<div class="dms-bar-track"><div class="dms-bar-fill" style="width:' + pct + '%"></div></div>'
          + '<span>' + val + '</span></div>';
      }).join('');
    }

    function applyReportData(data) {
      if (!data) return;
      currentReport = data;
      setSelectedId(data.id || data.key || selectedId);
      if (previewTitle) previewTitle.textContent = data.name || 'Report';
      if (previewDesc) previewDesc.textContent = data.desc || '';
      if (periodEl) periodEl.textContent = data.period || 'All available records';
      if (generatedEl) generatedEl.textContent = data.generated_at || '—';
      if (rowsEl) rowsEl.textContent = String(data.row_count != null ? data.row_count : 0);
      renderChart(data.chart || []);
    }

    function renderStatsList(el, rows, labelKey, valueKey) {
      if (!el) return;
      rows = rows || [];
      if (!rows.length) {
        el.innerHTML = '<div class="dms-empty-state-text">No status data available yet.</div>';
        return;
      }
      el.innerHTML = rows.slice(0, 8).map(function (item) {
        var label = item.label || item[labelKey] || 'Status';
        var value = item.value != null ? item.value : (item[valueKey] != null ? item[valueKey] : 0);
        return '<div class="dms-report-status-chip"><span>' + esc(label) + '</span><strong>' + esc(String(value)) + '</strong></div>';
      }).join('');
    }

    function renderModuleSummary(el, rows) {
      if (!el) return;
      rows = rows || [];
      if (!rows.length) {
        el.innerHTML = '<span>No module data</span>';
        return;
      }
      el.innerHTML = rows.slice(0, 8).map(function (item) {
        var label = item.label || item.Module || item.module || 'Module';
        var value = item.value != null ? item.value : (item.Count != null ? item.Count : (item.count != null ? item.count : 0));
        return '<span>' + esc(label) + ': <strong>' + esc(String(value)) + '</strong></span>';
      }).join('');
    }

    function applyStats(stats) {
      if (!stats) return;
      root.querySelectorAll('[data-dms-report-stat]').forEach(function (el) {
        var key = el.getAttribute('data-dms-report-stat');
        if (key && stats[key] != null) el.textContent = String(stats[key]);
      });
      renderStatsList(root.querySelector('[data-dms-report-status-summary]'), stats.status_summary || [], 'Status', 'Count');
      renderModuleSummary(root.querySelector('[data-dms-report-module-summary]'), stats.module_summary || []);
    }

    function refreshStats() {
      return apiFetch('reports/stats' + queryString())
        .then(function (res) { if (res && res.success && res.data) applyStats(res.data); })
        .catch(function () { /* page still works if stats endpoint is unavailable */ });
    }

    function runReport(id, silent) {
      id = String(id || selectedId || 'document_register');
      if (running) return Promise.resolve(null);
      setSelectedId(id);
      running = true;
      setBusy(true, id);
      if (!silent) toast('Generating report…', 'info');
      return apiFetch('reports/run/' + encodeURIComponent(id) + queryString())
        .then(function (res) {
          if (!res || !res.success || !res.data) throw new Error((res && res.message) || 'Report run failed');
          applyReportData(res.data);
          refreshStats();
          if (!silent) toast('Report ready: ' + (res.data.name || 'Report'), 'success');
          return res.data;
        })
        .catch(function (e) {
          toast(e.message || 'Unable to run report. Check report routes and permissions.', 'error');
          return null;
        })
        .finally(function () { running = false; setBusy(false, id); });
    }

    function exportReport(id, format) {
      id = String(id || selectedId || 'document_register');
      format = String(format || 'csv').toLowerCase();
      if (format === 'pdf' || format === 'print') {
        return runReport(id, true).then(function (data) { if (data) printReportPdf(data); });
      }
      var url = reportApiUrl('reports/export/' + encodeURIComponent(id)) + queryString({ format: format });
      toast('Preparing ' + format.toUpperCase() + ' export…', 'info');
      window.open(url, '_blank');
    }

    function printReportPdf(data) {
      data = data || currentReport;
      if (!data || !data.rows || !data.rows.length) {
        toast('Run the report first', 'info');
        return;
      }
      var columns = data.columns || Object.keys(data.rows[0] || {});
      var thead = columns.map(function (col) { return '<th style="text-align:left;padding:8px;border-bottom:1px solid #d7deea;background:#f8fafc;">' + esc(col) + '</th>'; }).join('');
      var tbody = data.rows.map(function (row) {
        return '<tr>' + columns.map(function (col) { return '<td style="padding:8px;border-bottom:1px solid #eef2f7;">' + esc(row[col]) + '</td>'; }).join('') + '</tr>';
      }).join('');
      var html = '<h1 style="font:700 22px Arial,sans-serif;margin:0 0 6px;">' + esc(data.name || 'Report') + '</h1><p style="font:13px Arial,sans-serif;color:#526173;margin:0 0 14px;">' + esc(data.desc || '') + '</p>'
        + '<p style="font:12px Arial,sans-serif;color:#526173;margin:0 0 18px;"><strong>Generated:</strong> ' + esc(data.generated_at || '') + ' &nbsp; <strong>Rows:</strong> ' + esc(String(data.row_count || 0)) + ' &nbsp; <strong>Period:</strong> ' + esc(data.period || '') + '</p>'
        + '<table style="width:100%;border-collapse:collapse;font:11px Arial,sans-serif;"><thead><tr>' + thead + '</tr></thead><tbody>' + tbody + '</tbody></table>';
      var win = window.open('', '_blank');
      if (!win) { toast('Allow pop-ups to export Print/PDF', 'warning'); return; }
      win.document.write('<html><head><title>' + esc(data.name || 'Report') + '</title><style>@page{size:A4 landscape;margin:12mm;}body{padding:0;font-family:Arial,sans-serif;color:#111827;}</style></head><body>' + html + '</body></html>');
      win.document.close();
      win.focus();
      setTimeout(function () { win.print(); }, 250);
    }

    function openFullReportModal() {
      if (!currentReport || !currentReport.rows || !currentReport.rows.length) {
        toast('Run the report first to open full results', 'info');
        return;
      }
      var columns = currentReport.columns || Object.keys(currentReport.rows[0] || {});
      var thead = columns.map(function (col) { return '<th>' + esc(col) + '</th>'; }).join('');
      var tbody = currentReport.rows.slice(0, 300).map(function (row) {
        return '<tr>' + columns.map(function (col) { return '<td>' + esc(row[col]) + '</td>'; }).join('') + '</tr>';
      }).join('');
      var html = '<p class="dms-section-card-desc" style="margin-bottom:12px;">Showing first 300 rows. Use export for the complete report.</p><div class="dms-table-wrap"><table class="dms-table dms-table-stack"><thead><tr>' + thead + '</tr></thead><tbody>' + tbody + '</tbody></table></div>';
      if (window.DMSDemo && window.DMSDemo.openModal) {
        window.DMSDemo.openModal(
          currentReport.name || 'Report',
          html,
          '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-report-print>Print / PDF</button>'
            + '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-report-export-modal-json>JSON</button>'
            + '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-report-export-modal>CSV</button>'
            + '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-modal-close>Close</button>'
        );
        var printBtn = document.querySelector('[data-dms-report-print]');
        if (printBtn) printBtn.addEventListener('click', function () { printReportPdf(currentReport); }, { once: true });
        var exportModalBtn = document.querySelector('[data-dms-report-export-modal]');
        if (exportModalBtn) exportModalBtn.addEventListener('click', function () { exportReport(currentReport.id || selectedId, 'csv'); }, { once: true });
        var exportJsonBtn = document.querySelector('[data-dms-report-export-modal-json]');
        if (exportJsonBtn) exportJsonBtn.addEventListener('click', function () { exportReport(currentReport.id || selectedId, 'json'); }, { once: true });
      }
    }

    function openScheduleModal() {
      var options = reports.map(function (r) {
        var rid = r.id || r.key;
        var sel = String(rid) === String(selectedId) ? ' selected' : '';
        return '<option value="' + esc(rid) + '"' + sel + '>' + esc(r.name) + '</option>';
      }).join('');
      var body = '<div style="display:grid;gap:12px;">'
        + '<label>Report<select class="dms-select" data-dms-schedule-report-id style="width:100%;margin-top:6px;">' + options + '</select></label>'
        + '<label>Frequency<select class="dms-select" data-dms-schedule-frequency style="width:100%;margin-top:6px;"><option value="daily">Daily</option><option value="weekly" selected>Weekly</option><option value="monthly">Monthly</option></select></label>'
        + '<label>Format<select class="dms-select" data-dms-schedule-format style="width:100%;margin-top:6px;"><option value="csv">CSV</option><option value="json">JSON</option><option value="html">HTML</option></select></label>'
        + '<label>Email<input type="email" class="dms-input" data-dms-schedule-email placeholder="admin@company.com" style="width:100%;margin-top:6px;"></label>'
        + '</div>';
      if (window.DMSDemo && window.DMSDemo.openModal) {
        window.DMSDemo.openModal(
          'Schedule report',
          body,
          '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-modal-close>Cancel</button>'
            + '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-schedule-submit>Schedule</button>'
        );
        var submit = document.querySelector('[data-dms-schedule-submit]');
        if (submit) {
          submit.addEventListener('click', function () {
            var modal = document.querySelector('[data-dms-modal-body]');
            var reportId = modal && modal.querySelector('[data-dms-schedule-report-id]') ? modal.querySelector('[data-dms-schedule-report-id]').value : selectedId;
            var frequency = modal && modal.querySelector('[data-dms-schedule-frequency]') ? modal.querySelector('[data-dms-schedule-frequency]').value : 'weekly';
            var format = modal && modal.querySelector('[data-dms-schedule-format]') ? modal.querySelector('[data-dms-schedule-format]').value : 'csv';
            var email = modal && modal.querySelector('[data-dms-schedule-email]') ? modal.querySelector('[data-dms-schedule-email]').value : '';
            apiFetch('reports/schedule' + queryString(), {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ report_id: reportId, frequency: frequency, email: email, format: format, filters: collectReportFilters() })
            }).then(function (res) {
              if (!res || !res.success) throw new Error((res && res.message) || 'Schedule failed');
              if (window.DMSDemo.closeModal) window.DMSDemo.closeModal();
              toast(res.message || 'Report scheduled', 'success');
            }).catch(function (e) { toast(e.message || 'Unable to schedule report', 'error'); });
          }, { once: true });
        }
      }
    }

    if (root._dmsReportsBound) {
      refreshStats();
      return;
    }
    root._dmsReportsBound = true;

    root.addEventListener('click', function (e) {
      var btn;
      btn = e.target.closest('[data-dms-report-run]');
      if (btn && root.contains(btn)) { e.preventDefault(); e.stopPropagation(); return runReport(btn.getAttribute('data-dms-report-run')); }

      btn = e.target.closest('[data-dms-report-export-pdf]');
      if (btn && root.contains(btn)) { e.preventDefault(); e.stopPropagation(); return exportReport(btn.getAttribute('data-dms-report-export-pdf'), 'print'); }

      btn = e.target.closest('[data-dms-report-export-id]');
      if (btn && root.contains(btn)) { e.preventDefault(); e.stopPropagation(); return exportReport(btn.getAttribute('data-dms-report-export-id'), btn.getAttribute('data-dms-report-export-format') || 'csv'); }

      btn = e.target.closest('[data-dms-report-open]');
      if (btn && root.contains(btn)) { e.preventDefault(); return openFullReportModal(); }

      btn = e.target.closest('[data-dms-report-export]');
      if (btn && root.contains(btn)) { e.preventDefault(); return exportReport(selectedId, 'csv'); }

      btn = e.target.closest('[data-dms-report-export-json]');
      if (btn && root.contains(btn)) { e.preventDefault(); return exportReport(selectedId, 'json'); }

      btn = e.target.closest('[data-dms-report-export-html]');
      if (btn && root.contains(btn)) { e.preventDefault(); return exportReport(selectedId, 'html'); }

      btn = e.target.closest('[data-dms-report-apply-filters]');
      if (btn && root.contains(btn)) { e.preventDefault(); return runReport(selectedId); }

      btn = e.target.closest('[data-dms-report-reset-filters]');
      if (btn && root.contains(btn)) {
        e.preventDefault();
        root.querySelectorAll('[data-dms-report-filter]').forEach(function (field) { field.value = ''; });
        toast('Report filters reset', 'info');
        return runReport(selectedId);
      }

      btn = e.target.closest('[data-dms-schedule-report]');
      if (btn && root.contains(btn)) { e.preventDefault(); return openScheduleModal(); }

      var card = e.target.closest('[data-dms-report-select]');
      if (card && root.contains(card) && !e.target.closest('button,a')) {
        var id = card.getAttribute('data-dms-report-select');
        setSelectedId(id);
        return runReport(id, true);
      }
    });

    root.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter' && e.key !== ' ') return;
      var card = e.target.closest('[data-dms-report-select]');
      if (card && root.contains(card)) {
        e.preventDefault();
        setSelectedId(card.getAttribute('data-dms-report-select'));
        runReport(card.getAttribute('data-dms-report-select'), true);
      }
    });

    root.querySelectorAll('[data-dms-report-filter]').forEach(function (field) {
      field.addEventListener('keydown', function (e) { if (e.key === 'Enter') runReport(selectedId); });
    });

    runReport(selectedId, true);
  }


  function initTemplates() {
    var root = pageRoot();
    if (!root) return;

    function rowMeta(btn) {
      var row = btn.closest('tr');
      return {
        id: row ? row.getAttribute('data-template-id') : btn.getAttribute('data-dms-generate-template') || btn.getAttribute('data-dms-preview-template'),
        key: row ? row.getAttribute('data-template-key') : '',
        module: row ? row.getAttribute('data-template-module') : 'HRMS',
        name: row ? row.getAttribute('data-template-name') : 'Template'
      };
    }

    function needsErpRecord(meta) {
      var mod = String(meta.module || '').toUpperCase();
      return mod === 'HRMS' || String(meta.key || '').indexOf('offer') !== -1 || String(meta.key || '').indexOf('appointment') !== -1;
    }

    function searchErpRecords(module, query) {
      var url = 'erp/records/search?module=' + encodeURIComponent(module || 'HRMS') + '&limit=20';
      if (query) url += '&q=' + encodeURIComponent(query);
      return apiFetch(url).then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'ERP search failed');
        var data = res.data || {};
        return data.records || data.items || [];
      });
    }

    // Step 22: HR Ready Template Generator — no-code business flow.
    var selectedHrTemplate = null;

    function hrReadyFields() {
      var form = root.querySelector('[data-dms-hr-ready-form]');
      var data = {};
      if (!form) return data;
      form.querySelectorAll('[name]').forEach(function (field) {
        data[field.name] = field.value;
      });
      return data;
    }

    function setHrReadySelected(card) {
      if (!card) return;
      selectedHrTemplate = {
        id: card.getAttribute('data-template-id') || '',
        key: card.getAttribute('data-template-key') || '',
        name: card.getAttribute('data-template-name') || 'HR Template'
      };
      root.querySelectorAll('[data-dms-hr-template-card]').forEach(function (c) {
        c.style.borderColor = 'var(--dms-border)';
        c.style.boxShadow = '';
      });
      card.style.borderColor = 'var(--dms-primary)';
      card.style.boxShadow = '0 0 0 3px var(--dms-primary-soft)';
      var label = root.querySelector('[data-dms-hr-ready-selected-label]');
      if (label) label.textContent = 'Selected: ' + selectedHrTemplate.name;
      var previewBtn = root.querySelector('[data-dms-hr-ready-preview]');
      var generateBtn = root.querySelector('[data-dms-hr-ready-generate]');
      if (previewBtn) previewBtn.disabled = false;
      if (generateBtn) generateBtn.disabled = false;
      previewHrReadyTemplate();
    }

    function previewHrReadyTemplate() {
      var wrap = root.querySelector('[data-dms-hr-ready-preview-wrap]');
      if (!wrap) return;
      if (!selectedHrTemplate || !selectedHrTemplate.key) {
        wrap.innerHTML = 'Select a template to preview.';
        return;
      }
      var data = hrReadyFields();
      data.template_key = selectedHrTemplate.key;
      data.template_id = selectedHrTemplate.id;
      wrap.innerHTML = '<div class="dms-viewer-loading"><span class="dms-viewer-spinner"></span><span>Preparing HR preview…</span></div>';
      apiFetch('template-builder/hr-ready-preview', { method: 'POST', body: data }).then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Preview failed');
        var html = (res.data && res.data.html) || '';
        wrap.innerHTML = '<iframe title="HR template preview" style="width:100%;min-height:560px;border:1px solid var(--dms-border,#e5e7eb);border-radius:8px;background:#fff;"></iframe>';
        var frame = wrap.querySelector('iframe');
        if (frame) frame.srcdoc = html;
      }).catch(function (e) {
        wrap.innerHTML = '<p class="dms-text-muted">' + esc(e.message || 'Preview unavailable') + '</p>';
      });
    }

    function generateHrReadyTemplate() {
      if (!selectedHrTemplate || !selectedHrTemplate.key) {
        toast('Select a HR template first', 'warning');
        return;
      }
      var data = hrReadyFields();
      data.template_key = selectedHrTemplate.key;
      data.template_id = selectedHrTemplate.id;
      if (!data.employee_name || !data.designation) {
        toast('Employee name and designation are required', 'warning');
        return;
      }
      var btn = root.querySelector('[data-dms-hr-ready-generate]');
      if (btn) btn.disabled = true;
      toast('Generating HR document…', 'info');
      apiFetch('template-builder/hr-ready-generate', { method: 'POST', body: data }).then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Generation failed');
        toast((res.data && res.data.message) || 'HR document generated', 'success');
        if (res.data && res.data.document_id) sessionStorage.setItem('dms_highlight_doc', String(res.data.document_id));
        if (window.DMSDemo && window.DMSDemo.refreshDocuments) window.DMSDemo.refreshDocuments();
        if (window.DMS && window.DMS.loadPage) window.DMS.loadPage('document-library');
      }).catch(function (e) {
        if (btn) btn.disabled = false;
        toast(e.message || 'HR generation failed', 'error');
      });
    }

    function resetHrReadySample() {
      var form = root.querySelector('[data-dms-hr-ready-form]');
      if (!form) return;
      var samples = {
        company_name: 'Acme Corp',
        employee_name: 'Ravi Kumar',
        employee_code: 'EMP-0001',
        designation: 'Software Developer',
        department: 'Engineering',
        salary_ctc: '480000',
        work_location: 'HQ Mumbai',
        reporting_manager: 'Department Manager',
        hr_signatory_name: 'HR Manager'
      };
      Object.keys(samples).forEach(function (k) {
        var f = form.querySelector('[name="' + k + '"]');
        if (f) f.value = samples[k];
      });
      var join = form.querySelector('[name="joining_date"]');
      var valid = form.querySelector('[name="offer_valid_until"]');
      var d = new Date();
      d.setDate(d.getDate() + 15);
      if (join) join.value = d.toISOString().slice(0, 10);
      var v = new Date();
      v.setDate(v.getDate() + 7);
      if (valid) valid.value = v.toISOString().slice(0, 10);
      previewHrReadyTemplate();
    }

    root.querySelectorAll('[data-dms-hr-template-card]').forEach(function (card) {
      if (card._dmsHrReadyBound) return;
      card._dmsHrReadyBound = true;
      card.addEventListener('click', function () { setHrReadySelected(card); });
    });
    var hrPreviewBtn = root.querySelector('[data-dms-hr-ready-preview]');
    if (hrPreviewBtn && !hrPreviewBtn._dmsHrReadyBound) {
      hrPreviewBtn._dmsHrReadyBound = true;
      hrPreviewBtn.addEventListener('click', previewHrReadyTemplate);
    }
    var hrGenerateBtn = root.querySelector('[data-dms-hr-ready-generate]');
    if (hrGenerateBtn && !hrGenerateBtn._dmsHrReadyBound) {
      hrGenerateBtn._dmsHrReadyBound = true;
      hrGenerateBtn.addEventListener('click', generateHrReadyTemplate);
    }
    var hrResetBtn = root.querySelector('[data-dms-hr-ready-reset]');
    if (hrResetBtn && !hrResetBtn._dmsHrReadyBound) {
      hrResetBtn._dmsHrReadyBound = true;
      hrResetBtn.addEventListener('click', resetHrReadySample);
    }
    var hrRefreshBtn = root.querySelector('[data-dms-hr-ready-refresh]');
    if (hrRefreshBtn && !hrRefreshBtn._dmsHrReadyBound) {
      hrRefreshBtn._dmsHrReadyBound = true;
      hrRefreshBtn.addEventListener('click', function () { if (window.DMS && window.DMS.loadPage) window.DMS.loadPage('templates'); });
    }
    var hrReadyForm = root.querySelector('[data-dms-hr-ready-form]');
    var hrPreviewTimer = null;
    function scheduleHrPreview() {
      if (!selectedHrTemplate) return;
      if (hrPreviewTimer) clearTimeout(hrPreviewTimer);
      hrPreviewTimer = setTimeout(previewHrReadyTemplate, 350);
    }
    if (hrReadyForm && !hrReadyForm._dmsHrReadyBound) {
      hrReadyForm._dmsHrReadyBound = true;
      hrReadyForm.addEventListener('input', scheduleHrPreview);
      hrReadyForm.addEventListener('change', scheduleHrPreview);
    }
    var firstHrCard = root.querySelector('[data-dms-hr-template-card]');
    if (firstHrCard) setHrReadySelected(firstHrCard);

    function loadTemplatePreview(meta, recordId, targetEl) {
      if (!targetEl) return Promise.resolve();
      targetEl.innerHTML = '<div class="dms-viewer-loading"><span class="dms-viewer-spinner"></span><span>Loading preview…</span></div>';
      var url = 'upload-documents/template-preview?template_key=' + encodeURIComponent(meta.key || meta.id)
        + '&module=' + encodeURIComponent(meta.module || '')
        + (recordId ? '&record_id=' + encodeURIComponent(recordId) : '');
      return apiFetch(url).then(function (res) {
        if (!res || !res.success || !res.data) throw new Error((res && res.message) || 'Preview failed');
        var html = res.data.html || '';
        targetEl.innerHTML = '<iframe class="dms-template-preview-frame" title="Template preview" style="width:100%;min-height:420px;border:1px solid var(--dms-border,#e5e7eb);border-radius:8px;background:#fff;"></iframe>';
        var frame = targetEl.querySelector('iframe');
        if (frame) {
          frame.srcdoc = html;
        }
      }).catch(function (e) {
        targetEl.innerHTML = '<p class="dms-text-muted">' + esc(e.message || 'Preview unavailable') + '</p>';
      });
    }

    function openTemplateModal(meta, mode) {
      var isGenerate = mode === 'generate';
      var recordRequired = isGenerate && needsErpRecord(meta);
      var selectedRecord = '';
      var body = '<div style="display:grid;gap:14px;">'
        + '<p style="margin:0;color:var(--dms-text-muted,#64748b);">'
        + esc(meta.name) + ' · ' + esc(meta.module || 'ERP')
        + (recordRequired ? ' — select an employee/record from ERP to merge fields.' : '')
        + '</p>';

      if (needsErpRecord(meta)) {
        body += '<label style="display:block;">Search ERP record'
          + '<div style="display:flex;gap:8px;margin-top:6px;">'
          + '<input type="search" class="dms-input" data-dms-template-search placeholder="Search employee code or name…" style="flex:1;">'
          + '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-template-search-btn>Search</button>'
          + '</div></label>'
          + '<select class="dms-select" data-dms-template-record style="width:100%;"><option value="">Select record…</option></select>';
      }

      body += '<div data-dms-template-preview-wrap style="min-height:420px;"></div></div>';

      var footer = '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-modal-close>Close</button>';
      if (isGenerate) {
        footer = '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-modal-close>Cancel</button>'
          + '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-template-generate-submit>Generate document</button>';
      }

      if (window.DMSDemo && window.DMSDemo.openModal) {
        window.DMSDemo.openModal(isGenerate ? ('Generate — ' + meta.name) : ('Preview — ' + meta.name), body, footer);
      } else {
        toast('Modal unavailable', 'error');
        return;
      }

      var modalBody = document.querySelector('[data-dms-modal-body]');
      var previewWrap = modalBody ? modalBody.querySelector('[data-dms-template-preview-wrap]') : null;
      var recordSelect = modalBody ? modalBody.querySelector('[data-dms-template-record]') : null;
      var searchInput = modalBody ? modalBody.querySelector('[data-dms-template-search]') : null;

      function refreshPreview() {
        loadTemplatePreview(meta, selectedRecord, previewWrap);
      }

      function populateRecords(records) {
        if (!recordSelect) return;
        var opts = '<option value="">Select record…</option>';
        records.forEach(function (r) {
          var no = r.record_no || r.id || '';
          var label = r.display_label || r.title || no;
          opts += '<option value="' + esc(no) + '">' + esc(label) + (no ? ' (' + esc(no) + ')' : '') + '</option>';
        });
        recordSelect.innerHTML = opts;
      }

      function runSearch() {
        var q = searchInput ? searchInput.value.trim() : '';
        searchErpRecords(meta.module, q).then(function (records) {
          populateRecords(records);
          if (records.length === 1) {
            selectedRecord = records[0].record_no || records[0].id || '';
            if (recordSelect) recordSelect.value = selectedRecord;
            refreshPreview();
          } else if (!records.length) {
            toast('No ERP records found', 'info');
          }
        }).catch(function (e) {
          toast(e.message || 'ERP search failed', 'error');
        });
      }

      if (needsErpRecord(meta)) {
        runSearch();
        var searchBtn = modalBody ? modalBody.querySelector('[data-dms-template-search-btn]') : null;
        if (searchBtn) searchBtn.addEventListener('click', runSearch);
        if (searchInput) {
          searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); runSearch(); }
          });
        }
        if (recordSelect) {
          recordSelect.addEventListener('change', function () {
            selectedRecord = recordSelect.value || '';
            refreshPreview();
          });
        }
      } else {
        refreshPreview();
      }

      if (isGenerate) {
        var submit = document.querySelector('[data-dms-template-generate-submit]');
        if (submit) {
          submit.addEventListener('click', function () {
            if (recordRequired && !selectedRecord) {
              toast('Select an employee from HRMS first', 'warning');
              return;
            }
            submit.disabled = true;
            toast('Generating template…', 'info');
            apiFetch('upload-documents/generate-template', {
              method: 'POST',
              body: {
                template_key: meta.key,
                template_id: meta.id,
                module_name: meta.module,
                record_id: selectedRecord
              }
            }).then(function (res) {
              if (!res || !res.success) throw new Error((res && res.message) || 'Generation failed');
              if (window.DMSDemo && window.DMSDemo.closeModal) window.DMSDemo.closeModal();
              toast((res.data && res.data.message) || 'Template document created', 'success');
              if (res.data && res.data.document_id) sessionStorage.setItem('dms_highlight_doc', String(res.data.document_id));
              if (window.DMSDemo && window.DMSDemo.refreshDocuments) window.DMSDemo.refreshDocuments();
              if (window.DMS && window.DMS.loadPage) window.DMS.loadPage('document-library');
            }).catch(function (e) {
              submit.disabled = false;
              toast(e.message || 'Template generation failed', 'error');
            });
          }, { once: true });
        }
      }
    }

    root.querySelectorAll('[data-dms-generate-template]').forEach(function (btn) {
      if (btn._dmsTplBound) return;
      btn._dmsTplBound = true;
      btn.addEventListener('click', function () {
        openTemplateModal(rowMeta(btn), 'generate');
      });
    });

    root.querySelectorAll('[data-dms-preview-template]').forEach(function (btn) {
      if (btn._dmsTplBound) return;
      btn._dmsTplBound = true;
      btn.addEventListener('click', function () {
        openTemplateModal(rowMeta(btn), 'preview');
      });
    });

    // Step 17: Template Builder / Placeholder Mapping interactions.
    var builderForm = root.querySelector('[data-dms-template-builder-form]');
    var bodyField = root.querySelector('[data-dms-template-field="template_body"]');

    function builderFields() {
      var data = {};
      if (!builderForm) return data;
      builderForm.querySelectorAll('[name]').forEach(function (field) {
        if (field.type === 'checkbox') data[field.name] = field.checked ? 1 : 0;
        else data[field.name] = field.value;
      });
      return data;
    }

    function setBuilderField(name, value) {
      var field = root.querySelector('[data-dms-template-field="' + name + '"]');
      if (field) field.value = value == null ? '' : String(value);
    }

    function fillBuilder(tpl) {
      tpl = tpl || {};
      setBuilderField('id', tpl.id || '');
      setBuilderField('template_name', tpl.template_name || tpl.name || '');
      setBuilderField('template_key', tpl.template_key || tpl.key || '');
      setBuilderField('module_name', tpl.module_name || tpl.module || 'DMS');
      setBuilderField('document_type', tpl.document_type || tpl.type || 'General');
      setBuilderField('record_type', tpl.record_type || tpl.document_type || 'Record');
      setBuilderField('status', tpl.status || 'draft');
      setBuilderField('template_body', tpl.template_body || tpl.body || '');
      setBuilderField('preview_css', tpl.preview_css || '');
      var mapTpl = root.querySelector('[data-dms-mapping-field="template_key"]');
      if (mapTpl) mapTpl.value = tpl.template_key || tpl.key || '';
    }

    function clearBuilder() {
      fillBuilder({ module_name: 'DMS', status: 'draft', record_type: 'Record', template_body: '<p>Dear {{employee_name}},</p>\n<p>Your document is ready from {{company_name}} on {{current_date}}.</p>' });
    }

    function loadTemplateForEdit(idOrKey, rowFallback) {
      apiFetch('template-builder/template/' + encodeURIComponent(idOrKey)).then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Template load failed');
        fillBuilder(res.data && res.data.template ? res.data.template : {});
        toast('Template loaded in builder', 'success');
      }).catch(function () {
        fillBuilder(rowFallback || {});
        toast('Loaded available row data', 'info');
      });
    }

    function previewBuilder() {
      var data = builderFields();
      apiFetch('template-builder/preview', { method: 'POST', body: data }).then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Preview failed');
        var html = (res.data && res.data.html) || '';
        var validation = (res.data && res.data.validation) || {};
        var subtitle = validation.status === 'warning' ? '<p class="dms-text-muted">Validation warning: missing required mappings.</p>' : '<p class="dms-text-muted">Preview uses sample/ERP fallback values.</p>';
        var body = subtitle + '<iframe title="Template builder preview" style="width:100%;min-height:560px;border:1px solid var(--dms-border,#e5e7eb);border-radius:8px;background:#fff;"></iframe>';
        var footer = '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-modal-close>Close</button>';
        if (window.DMSDemo && window.DMSDemo.openModal) {
          window.DMSDemo.openModal('Template Preview', body, footer);
          var frame = document.querySelector('[data-dms-modal-body] iframe');
          if (frame) frame.srcdoc = html;
        }
      }).catch(function (e) { toast(e.message || 'Preview failed', 'error'); });
    }

    function saveBuilder() {
      var data = builderFields();
      if (!data.template_name || !data.template_body) {
        toast('Template name and body are required', 'warning');
        return;
      }
      apiFetch('template-builder/save-template', { method: 'POST', body: data }).then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Save failed');
        toast((res.data && res.data.message) || 'Template saved', 'success');
        if (window.DMS && window.DMS.loadPage) window.DMS.loadPage('templates');
      }).catch(function (e) { toast(e.message || 'Template save failed', 'error'); });
    }

    function simpleTemplateAction(path, idOrKey, successMsg) {
      apiFetch(path, { method: 'POST', body: { id: idOrKey, template_id: idOrKey, template_key: idOrKey } }).then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Action failed');
        toast((res.data && res.data.message) || successMsg, 'success');
        if (window.DMS && window.DMS.loadPage) window.DMS.loadPage('templates');
      }).catch(function (e) { toast(e.message || 'Template action failed', 'error'); });
    }

    function saveMapping() {
      var form = root.querySelector('[data-dms-template-mapping-form]');
      if (!form) return;
      var data = {};
      form.querySelectorAll('[name]').forEach(function (field) { data[field.name] = field.value; });
      if (!data.template_key || !data.placeholder_key) {
        toast('Template key and placeholder key are required', 'warning');
        return;
      }
      apiFetch('template-builder/save-mapping', { method: 'POST', body: data }).then(function (res) {
        if (!res || !res.success) throw new Error((res && res.message) || 'Mapping save failed');
        toast((res.data && res.data.message) || 'Mapping saved', 'success');
      }).catch(function (e) { toast(e.message || 'Mapping save failed', 'error'); });
    }

    var createBtn = root.querySelector('[data-dms-template-create]');
    if (createBtn && !createBtn._dmsTplBuilderBound) {
      createBtn._dmsTplBuilderBound = true;
      createBtn.addEventListener('click', function () { clearBuilder(); if (bodyField) bodyField.focus(); });
    }
    var clearBtn = root.querySelector('[data-dms-template-clear]');
    if (clearBtn && !clearBtn._dmsTplBuilderBound) {
      clearBtn._dmsTplBuilderBound = true;
      clearBtn.addEventListener('click', clearBuilder);
    }
    var previewBtn = root.querySelector('[data-dms-template-builder-preview]');
    if (previewBtn && !previewBtn._dmsTplBuilderBound) {
      previewBtn._dmsTplBuilderBound = true;
      previewBtn.addEventListener('click', previewBuilder);
    }
    var saveBtn = root.querySelector('[data-dms-template-save]');
    if (saveBtn && !saveBtn._dmsTplBuilderBound) {
      saveBtn._dmsTplBuilderBound = true;
      saveBtn.addEventListener('click', saveBuilder);
    }
    var refreshBtn = root.querySelector('[data-dms-template-refresh]');
    if (refreshBtn && !refreshBtn._dmsTplBuilderBound) {
      refreshBtn._dmsTplBuilderBound = true;
      refreshBtn.addEventListener('click', function () { if (window.DMS && window.DMS.loadPage) window.DMS.loadPage('templates'); });
    }

    root.querySelectorAll('[data-dms-template-edit]').forEach(function (btn) {
      if (btn._dmsTplBuilderBound) return;
      btn._dmsTplBuilderBound = true;
      btn.addEventListener('click', function () {
        var row = btn.closest('tr');
        var fallback = rowMeta(btn);
        fallback.template_body = row ? row.getAttribute('data-template-body') : '';
        loadTemplateForEdit(btn.getAttribute('data-dms-template-edit'), fallback);
      });
    });

    root.querySelectorAll('[data-dms-template-publish]').forEach(function (btn) {
      if (btn._dmsTplBuilderBound) return;
      btn._dmsTplBuilderBound = true;
      btn.addEventListener('click', function () { simpleTemplateAction('template-builder/publish', btn.getAttribute('data-dms-template-publish'), 'Template published'); });
    });

    root.querySelectorAll('[data-dms-insert-placeholder]').forEach(function (btn) {
      if (btn._dmsTplBuilderBound) return;
      btn._dmsTplBuilderBound = true;
      btn.addEventListener('click', function () {
        if (!bodyField) return;
        var token = '{{' + btn.getAttribute('data-dms-insert-placeholder') + '}}';
        var start = bodyField.selectionStart || 0;
        var end = bodyField.selectionEnd || start;
        bodyField.value = bodyField.value.slice(0, start) + token + bodyField.value.slice(end);
        bodyField.focus();
        bodyField.selectionStart = bodyField.selectionEnd = start + token.length;
      });
    });

    var mappingBtn = root.querySelector('[data-dms-template-mapping-save]');
    if (mappingBtn && !mappingBtn._dmsTplBuilderBound) {
      mappingBtn._dmsTplBuilderBound = true;
      mappingBtn.addEventListener('click', saveMapping);
    }
  }

  function initWorkflows() {
    var root = pageRoot();
    if (!root) return;

    function bindWorkflowButtons(workflows) {
      workflows = Array.isArray(workflows) ? workflows : [];
      window.DMS_DEMO_DATA = window.DMS_DEMO_DATA || {};
      window.DMS_DEMO_DATA.workflows = workflows;
      root.querySelectorAll('[data-dms-workflow-select]').forEach(function (btn) {
        if (btn._dmsWorkflowBound) return;
        btn._dmsWorkflowBound = true;
        btn.addEventListener('click', function () {
          var id = btn.getAttribute('data-dms-workflow-select');
          var wf = workflows.find(function (w) { return String(w.id) === String(id); });
          if (!wf) return;
          root.querySelectorAll('[data-dms-workflow-select]').forEach(function (b) { b.style.background = ''; });
          btn.style.background = 'var(--dms-primary-soft)';
          var nameEl = root.querySelector('[data-dms-workflow-name]');
          if (nameEl) nameEl.textContent = wf.name || wf.workflow_name || 'Workflow';
          var fieldName = root.querySelector('[data-dms-field="workflow-name"]');
          var fieldDept = root.querySelector('[data-dms-field="workflow-dept"]');
          var fieldApplies = root.querySelector('[data-dms-field="workflow-applies"]');
          var fieldStatus = root.querySelector('[data-dms-field="workflow-status"]');
          if (fieldName) fieldName.value = wf.name || wf.workflow_name || '';
          if (fieldDept) fieldDept.value = wf.dept || wf.module_name || '';
          if (fieldApplies) fieldApplies.value = wf.applies || wf.document_type || '';
          if (fieldStatus) fieldStatus.value = wf.status || 'Active';
        });
      });
    }

    bindWorkflowButtons((window.DMS_DEMO_DATA && window.DMS_DEMO_DATA.workflows) || []);
    apiFetch('workflows/page-data').then(function (res) {
      if (!res || !res.success || !res.data) return;
      bindWorkflowButtons(res.data.workflows || []);
    }).catch(function () { /* retain server-rendered data */ });

    root.querySelectorAll('[data-dms-workflow-save]').forEach(function (btn) {
      if (btn._dmsWorkflowSaveBound) return;
      btn._dmsWorkflowSaveBound = true;
      btn.addEventListener('click', function () { toast('Workflow saved', 'success'); });
    });
    root.querySelectorAll('[data-dms-workflow-duplicate]').forEach(function (btn) {
      if (btn._dmsWorkflowDupBound) return;
      btn._dmsWorkflowDupBound = true;
      btn.addEventListener('click', function () { toast('Workflow duplicated', 'success'); });
    });
  }

  function initVersions() {
    refreshDocsRegistry();
    apiFetch('versions/page-data').then(function (res) {
      if (!res || !res.success || !res.data) return;
      window.DMS_DEMO_DATA = window.DMS_DEMO_DATA || {};
      window.DMS_DEMO_DATA.versions = Array.isArray(res.data.versions) ? res.data.versions : [];
    }).catch(function () { /* retain server-rendered data */ });
  }

  function initArchiveTrash() {
    var root = pageRoot();
    if (!root) return;
    root.querySelectorAll('[data-dms-doc-action]').forEach(function (btn) {
      if (btn._dmsBound) return;
      btn._dmsBound = true;
    });
    var emptyTrash = root.querySelector('[data-dms-empty-trash]');
    if (emptyTrash) {
      emptyTrash.addEventListener('click', function () {
        if (window.DMSDemo && window.DMSDemo.confirm) {
          window.DMSDemo.confirm('Permanently delete all items in trash?', function () {
            root.querySelectorAll('[data-dms-doc-row]').forEach(function (r) { r.remove(); });
            toast('Trash emptied', 'success');
          });
        }
      });
    }
  }

  function initExpiryRetention() {
    var root = pageRoot();
    if (!root) return;
    refreshDocsRegistry();

    var table = root.querySelector('[data-dms-table="documents"]');
    if (!table) return;

    var search = root.querySelector('[data-dms-filter="search"]');
    var windowSel = root.querySelector('[data-dms-filter="window"]');
    var deptSel = root.querySelector('[data-dms-filter="department"]');
    var statusSel = root.querySelector('[data-dms-filter="status"]');
    var resetBtn = root.querySelector('[data-dms-filter="reset"]');

    function applyExpiryFilters() {
      var q = search ? String(search.value || '').toLowerCase() : '';
      var windowDays = windowSel ? parseInt(windowSel.value || '0', 10) : 0;
      var dept = deptSel ? String(deptSel.value || '') : '';
      var status = statusSel ? String(statusSel.value || '') : '';
      var rows = table.querySelectorAll('tbody tr[data-dms-doc-row]');
      var visible = 0;

      rows.forEach(function (row) {
        var show = true;
        if (q) {
          var hay = (row.getAttribute('data-title') || row.textContent || '').toLowerCase();
          if (hay.indexOf(q) === -1) show = false;
        }
        if (show && dept && row.getAttribute('data-department') !== dept) show = false;
        if (show && status && row.getAttribute('data-status') !== status) show = false;
        if (show && windowDays > 0) {
          var daysUntil = parseInt(row.getAttribute('data-expiry-days') || '', 10);
          if (isNaN(daysUntil) || daysUntil < 0 || daysUntil > windowDays) show = false;
        }
        row.hidden = !show;
        if (show) visible++;
      });

      var empty = table.querySelector('[data-dms-table-empty]');
      if (empty) empty.hidden = visible > 0 || rows.length > 0;
    }

    [search, windowSel, deptSel, statusSel].forEach(function (el) {
      if (!el) return;
      el.addEventListener(el.tagName === 'INPUT' ? 'input' : 'change', applyExpiryFilters);
    });
    if (resetBtn) {
      resetBtn.addEventListener('click', function () {
        if (search) search.value = '';
        if (windowSel) windowSel.value = '';
        if (deptSel) deptSel.value = '';
        if (statusSel) statusSel.value = '';
        applyExpiryFilters();
      });
    }
  }

  function initSettings() {
    var root = pageRoot();
    if (!root) return;
    root.querySelectorAll('[data-dms-settings-save]').forEach(function (btn) {
      if (btn._dmsSettingsBound) return;
      btn._dmsSettingsBound = true;
      btn.addEventListener('click', function () {
        syncPrefsFromForm();
        var vaultNew = root.querySelector('[data-dms-vault-new-pin]');
        var vaultPin = vaultNew ? String(vaultNew.value || '').trim() : '';
        if (vaultPin && window.DMSVault && typeof window.DMSVault.savePin === 'function') {
          window.DMSVault.savePin();
          return;
        }
        toast('Settings saved', 'success');
      });
    });

    if (window.DMSVault && typeof window.DMSVault.refreshStatus === 'function') {
      window.DMSVault.refreshStatus();
    }

    var ACCENT_LABELS = {
      'enterprise-blue': 'Enterprise Blue',
      'google-slate': 'Google Slate',
      'aws-indigo': 'AWS Indigo',
      'violet-premium': 'Violet Premium',
      'teal-modern': 'Teal Modern',
      'emerald-operations': 'Emerald Operations',
      'rose-compliance': 'Rose Compliance',
      'midnight-corporate': 'Midnight Corporate'
    };

    function getPrefs() {
      return (window.DMS && window.DMS.getUserPrefs) ? window.DMS.getUserPrefs() : {};
    }

    function savePrefs(partial) {
      if (window.DMS && window.DMS.setUserPrefs) return window.DMS.setUserPrefs(partial);
      return partial;
    }

    function markPrefsStatus(msg) {
      var el = root.querySelector('[data-dms-pref-status]');
      if (el) el.textContent = msg || 'Applied across DMS for this browser.';
    }

    function syncFormFromPrefs() {
      var prefs = getPrefs();
      root.querySelectorAll('[data-dms-pref]').forEach(function (el) {
        var key = el.getAttribute('data-dms-pref');
        if (!key || prefs[key] === undefined) return;
        if (el.type === 'checkbox') el.checked = !!prefs[key];
        else el.value = prefs[key] == null ? '' : String(prefs[key]);
      });

      var accent = prefs.accent || 'violet-premium';
      root.querySelectorAll('[data-dms-accent-swatch]').forEach(function (sw) {
        sw.classList.toggle('is-active', sw.getAttribute('data-accent') === accent);
      });
      var accentLabel = root.querySelector('[data-dms-accent-label]');
      if (accentLabel) accentLabel.textContent = ACCENT_LABELS[accent] || accent;

      var theme = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
      root.querySelectorAll('[data-dms-pref-theme]').forEach(function (btn) {
        var mode = btn.getAttribute('data-dms-pref-theme');
        btn.classList.toggle('dms-btn-ghost', mode !== theme);
        btn.classList.toggle('dms-btn-primary', mode === theme);
        btn.classList.toggle('is-active', mode === theme);
      });
    }

    function syncPrefsFromForm() {
      var patch = {};
      root.querySelectorAll('[data-dms-pref]').forEach(function (el) {
        var key = el.getAttribute('data-dms-pref');
        if (!key) return;
        if (el.type === 'checkbox') patch[key] = !!el.checked;
        else patch[key] = el.value;
      });
      savePrefs(patch);
      markPrefsStatus('Updated just now — changes apply across DMS.');
    }

    if (!root._dmsPrefsBound) {
      root._dmsPrefsBound = true;
      root.addEventListener('change', function (e) {
        var el = e.target.closest('[data-dms-pref]');
        if (!el || !root.contains(el)) return;
        var key = el.getAttribute('data-dms-pref');
        if (!key) return;
        var patch = {};
        patch[key] = el.type === 'checkbox' ? !!el.checked : el.value;
        savePrefs(patch);
        markPrefsStatus('Updated just now — changes apply across DMS.');
      });
      root.addEventListener('input', function (e) {
        var el = e.target.closest('input[type="text"][data-dms-pref]');
        if (!el || !root.contains(el)) return;
        var key = el.getAttribute('data-dms-pref');
        if (!key) return;
        var patch = {};
        patch[key] = el.value;
        savePrefs(patch);
        markPrefsStatus('Updated just now — changes apply across DMS.');
      });
      root.addEventListener('click', function (e) {
        var themeBtn = e.target.closest('[data-dms-pref-theme]');
        if (themeBtn && root.contains(themeBtn)) {
          var mode = themeBtn.getAttribute('data-dms-pref-theme') === 'dark' ? 'dark' : 'light';
          if (window.DMS && window.DMS.toggleTheme) window.DMS.toggleTheme(mode);
          syncFormFromPrefs();
          markPrefsStatus('Organization theme updated for all DMS users.');
          return;
        }
        var sw = e.target.closest('[data-dms-accent-swatch]');
        if (sw && root.contains(sw)) {
          var accent = sw.getAttribute('data-accent') || 'enterprise-blue';
          savePrefs({ accent: accent });
          syncFormFromPrefs();
          markPrefsStatus('Organization accent updated for all DMS users.');
        }
      });
    }

    syncFormFromPrefs();
    markPrefsStatus('Theme and accent are organization-wide. Admin changes apply for every DMS user.');

    var LOCAL_DOC_TYPES = 'dms_local_doc_types';
    var LOCAL_DOC_CATS = 'dms_local_doc_categories';
    var catalogState = { types: [], categories: [] };

    function readLocalJson(key) {
      try {
        var raw = localStorage.getItem(key);
        if (!raw) return null;
        var parsed = JSON.parse(raw);
        return Array.isArray(parsed) ? parsed : null;
      } catch (e) { return null; }
    }

    function writeLocalJson(key, value) {
      try { localStorage.setItem(key, JSON.stringify(value || [])); } catch (e) { /* ignore */ }
    }

    function chipStatus(status) {
      return chipHtml(status || 'Active');
    }

    function openCatalogModal(kind, item) {
      var backdrop = root.querySelector('[data-dms-catalog-modal]');
      var form = root.querySelector('[data-dms-catalog-form]');
      var title = root.querySelector('[data-dms-catalog-modal-title]');
      if (!backdrop || !form) return;
      item = item || {};
      form.elements.kind.value = kind;
      form.elements.id.value = item.id || '';
      form.elements.name.value = item.name || '';
      form.elements.code.value = item.code || '';
      form.elements.dept.value = item.dept || item.module || '';
      form.elements.retention.value = item.retention || (item.retention_years ? (item.retention_years + ' years') : '7 years');
      form.elements.status.value = item.status || 'Active';
      form.elements.approval.checked = !!(item.approval || item.requires_approval);
      if (title) title.textContent = (item.id ? 'Edit ' : 'Add ') + (kind === 'category' ? 'category' : 'document type');
      backdrop.hidden = false;
      backdrop.classList.add('is-open');
      document.body.style.overflow = 'hidden';
      setTimeout(function () { form.elements.name.focus(); }, 30);
    }

    function closeCatalogModal() {
      var backdrop = root.querySelector('[data-dms-catalog-modal]');
      if (!backdrop) return;
      backdrop.hidden = true;
      backdrop.classList.remove('is-open');
      document.body.style.overflow = '';
    }

    function renderDocTypes(rows) {
      catalogState.types = Array.isArray(rows) ? rows : [];
      writeLocalJson(LOCAL_DOC_TYPES, catalogState.types);
      var body = root.querySelector('[data-dms-doc-types-body]');
      if (!body) return;
      body.innerHTML = catalogState.types.length ? catalogState.types.map(function (dt) {
        return '<tr data-id="' + esc(dt.id || '') + '">'
          + '<td data-label="Name"><strong>' + esc(dt.name || '') + '</strong></td>'
          + '<td data-label="Code">' + esc(dt.code || '') + '</td>'
          + '<td data-label="Department">' + esc(dt.dept || dt.module || '') + '</td>'
          + '<td data-label="Approval">' + ((dt.approval || dt.requires_approval) ? 'Yes' : 'No') + '</td>'
          + '<td data-label="Retention">' + esc(dt.retention || ((dt.retention_years || '') + ' years')) + '</td>'
          + '<td data-label="Status">' + chipStatus(dt.status) + '</td>'
          + '<td><button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-doc-type-edit>Edit</button> '
          + '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-doc-type-delete>Delete</button></td></tr>';
      }).join('') : '<tr><td colspan="7" class="dms-empty-hint">No document types yet. Click Add type.</td></tr>';
    }

    function renderCategories(rows) {
      catalogState.categories = Array.isArray(rows) ? rows : [];
      writeLocalJson(LOCAL_DOC_CATS, catalogState.categories);
      var body = root.querySelector('[data-dms-categories-body]');
      if (!body) return;
      body.innerHTML = catalogState.categories.length ? catalogState.categories.map(function (cat) {
        return '<tr data-id="' + esc(cat.id || '') + '">'
          + '<td data-label="Name"><strong>' + esc(cat.name || '') + '</strong></td>'
          + '<td data-label="Code">' + esc(cat.code || '') + '</td>'
          + '<td data-label="Department">' + esc(cat.dept || cat.department || '') + '</td>'
          + '<td data-label="Approval">' + ((cat.approval || cat.requires_approval) ? 'Yes' : 'No') + '</td>'
          + '<td data-label="Retention">' + esc(cat.retention || '') + '</td>'
          + '<td data-label="Status">' + chipStatus(cat.status) + '</td>'
          + '<td><button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-category-edit>Edit</button> '
          + '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-category-delete>Delete</button></td></tr>';
      }).join('') : '<tr><td colspan="7" class="dms-empty-hint">No categories yet. Click Add category.</td></tr>';
    }

    function parseCatalogRowsFromDom(kind) {
      var selector = kind === 'category' ? '[data-dms-categories-body] tr[data-id]' : '[data-dms-doc-types-body] tr[data-id]';
      return Array.prototype.slice.call(root.querySelectorAll(selector)).map(function (tr, idx) {
        var cells = tr.querySelectorAll('td');
        return {
          id: parseInt(tr.getAttribute('data-id'), 10) || (idx + 1),
          name: (cells[0] && cells[0].textContent || '').trim(),
          code: (cells[1] && cells[1].textContent || '').trim(),
          dept: (cells[2] && cells[2].textContent || '').trim(),
          approval: /yes/i.test((cells[3] && cells[3].textContent || '').trim()),
          retention: (cells[4] && cells[4].textContent || '').trim(),
          status: (cells[5] && cells[5].textContent || 'Active').trim() || 'Active'
        };
      }).filter(function (row) { return row.name; });
    }

    function loadCatalogLists() {
      apiFetch('settings-logs/data').then(function (res) {
        var data = (res && res.data) || {};
        var typesWrap = data.document_types || {};
        var catsWrap = data.document_categories || {};
        var types = typesWrap.types || [];
        var cats = catsWrap.categories || [];
        if (typesWrap.source === 'database' && types.length) renderDocTypes(types);
        else renderDocTypes(readLocalJson(LOCAL_DOC_TYPES) || types || parseCatalogRowsFromDom('doc-type'));
        if (catsWrap.source === 'database' && cats.length) renderCategories(cats);
        else renderCategories(readLocalJson(LOCAL_DOC_CATS) || cats || parseCatalogRowsFromDom('category'));
      }).catch(function () {
        renderDocTypes(readLocalJson(LOCAL_DOC_TYPES) || parseCatalogRowsFromDom('doc-type'));
        renderCategories(readLocalJson(LOCAL_DOC_CATS) || parseCatalogRowsFromDom('category'));
      });
    }

    function findCatalogItem(kind, id) {
      var list = kind === 'category' ? catalogState.categories : catalogState.types;
      id = parseInt(id, 10) || 0;
      for (var i = 0; i < list.length; i++) {
        if ((parseInt(list[i].id, 10) || 0) === id) return list[i];
      }
      return null;
    }

    function saveCatalogForm() {
      var form = root.querySelector('[data-dms-catalog-form]');
      if (!form) return;
      var kind = form.elements.kind.value === 'category' ? 'category' : 'doc-type';
      var payload = {
        id: parseInt(form.elements.id.value, 10) || 0,
        name: String(form.elements.name.value || '').trim(),
        code: String(form.elements.code.value || '').trim(),
        dept: String(form.elements.dept.value || '').trim() || 'Administration',
        retention: String(form.elements.retention.value || '').trim() || '7 years',
        status: form.elements.status.value || 'Active',
        approval: form.elements.approval.checked ? 1 : 0,
        requires_approval: form.elements.approval.checked ? 1 : 0
      };
      if (!payload.name) {
        toast('Name is required', 'error');
        return;
      }

      var endpoint = kind === 'category' ? 'settings-logs/save-document-category' : 'settings-logs/save-document-type';
      apiFetch(endpoint, { method: 'POST', body: payload }).then(function (res) {
        if (!(res && res.success)) {
          toast((res && res.message) || 'Save failed', 'error');
          return;
        }
        if (kind === 'category') {
          renderCategories((res.data && res.data.categories) || mergeLocalCatalog('category', payload, res));
        } else {
          renderDocTypes((res.data && res.data.types) || mergeLocalCatalog('doc-type', payload, res));
        }
        closeCatalogModal();
        toast(kind === 'category' ? 'Category saved' : 'Document type saved', 'success');
      }).catch(function (err) {
        // Offline / demo fallback: keep working for non-engineers.
        var list = mergeLocalCatalog(kind, payload, {});
        if (kind === 'category') renderCategories(list); else renderDocTypes(list);
        closeCatalogModal();
        toast((err && err.message ? err.message + ' — ' : '') + 'Saved locally', 'success');
      });
    }

    function mergeLocalCatalog(kind, payload, res) {
      var list = (kind === 'category' ? catalogState.categories : catalogState.types).slice();
      var entry = Object.assign({}, payload);
      if (res && res.data && (res.data.type || res.data.category)) {
        entry = Object.assign(entry, res.data.type || res.data.category);
      } else if (res && (res.type || res.category)) {
        entry = Object.assign(entry, res.type || res.category);
      }
      if (!entry.id) {
        var maxId = 0;
        list.forEach(function (row) { maxId = Math.max(maxId, parseInt(row.id, 10) || 0); });
        entry.id = maxId + 1;
      }
      var found = false;
      list = list.map(function (row) {
        if ((parseInt(row.id, 10) || 0) === (parseInt(entry.id, 10) || 0)) {
          found = true;
          return entry;
        }
        return row;
      });
      if (!found) list.push(entry);
      return list;
    }

    function deleteCatalogItem(kind, id) {
      id = parseInt(id, 10) || 0;
      if (!id) return;
      if (!window.confirm('Delete this ' + (kind === 'category' ? 'category' : 'document type') + '?')) return;
      var endpoint = kind === 'category' ? 'settings-logs/delete-document-category' : 'settings-logs/delete-document-type';
      apiFetch(endpoint, { method: 'POST', body: { id: id } }).then(function (res) {
        if (!(res && res.success)) {
          toast((res && res.message) || 'Delete failed', 'error');
          return;
        }
        if (kind === 'category') {
          renderCategories((res.data && res.data.categories) || catalogState.categories.filter(function (c) { return (parseInt(c.id, 10) || 0) !== id; }));
        } else {
          renderDocTypes((res.data && res.data.types) || catalogState.types.filter(function (t) { return (parseInt(t.id, 10) || 0) !== id; }));
        }
        toast('Deleted', 'success');
      }).catch(function () {
        if (kind === 'category') {
          renderCategories(catalogState.categories.filter(function (c) { return (parseInt(c.id, 10) || 0) !== id; }));
        } else {
          renderDocTypes(catalogState.types.filter(function (t) { return (parseInt(t.id, 10) || 0) !== id; }));
        }
        toast('Deleted locally', 'success');
      });
    }

    if (!root._dmsCatalogBound) {
      root._dmsCatalogBound = true;
      root.addEventListener('click', function (e) {
        if (e.target.closest('[data-dms-doc-type-add]')) { openCatalogModal('doc-type'); return; }
        if (e.target.closest('[data-dms-category-add]')) { openCatalogModal('category'); return; }
        var editType = e.target.closest('[data-dms-doc-type-edit]');
        if (editType) {
          var typeRow = editType.closest('tr');
          openCatalogModal('doc-type', findCatalogItem('doc-type', typeRow && typeRow.getAttribute('data-id')));
          return;
        }
        var editCat = e.target.closest('[data-dms-category-edit]');
        if (editCat) {
          var catRow = editCat.closest('tr');
          openCatalogModal('category', findCatalogItem('category', catRow && catRow.getAttribute('data-id')));
          return;
        }
        var delType = e.target.closest('[data-dms-doc-type-delete]');
        if (delType) {
          var delTypeRow = delType.closest('tr');
          deleteCatalogItem('doc-type', delTypeRow && delTypeRow.getAttribute('data-id'));
          return;
        }
        var delCat = e.target.closest('[data-dms-category-delete]');
        if (delCat) {
          var delCatRow = delCat.closest('tr');
          deleteCatalogItem('category', delCatRow && delCatRow.getAttribute('data-id'));
          return;
        }
        if (e.target.closest('[data-dms-catalog-modal-close]')) { closeCatalogModal(); return; }
        if (e.target.matches('[data-dms-catalog-modal]')) { closeCatalogModal(); return; }
        if (e.target.closest('[data-dms-catalog-save]')) { saveCatalogForm(); }
      });
    }

    catalogState.types = parseCatalogRowsFromDom('doc-type');
    catalogState.categories = parseCatalogRowsFromDom('category');
    loadCatalogLists();

    function emailKpi(label, value, sub) {
      return '<div class="dms-kpi-card" style="min-height:auto;">'
        + '<div class="dms-kpi-card-label">' + esc(label) + '</div>'
        + '<div class="dms-kpi-card-value" style="font-size:20px;">' + esc(value) + '</div>'
        + '<div class="dms-kpi-card-sub">' + esc(sub || '') + '</div>'
        + '</div>';
    }

    function formPayload(form) {
      var payload = {};
      if (!form) return payload;
      Array.prototype.slice.call(form.elements).forEach(function (el) {
        if (!el.name) return;
        if (el.type === 'checkbox') payload[el.name] = el.checked ? 1 : 0;
        else payload[el.name] = el.value || '';
      });
      return payload;
    }

    function renderEmailDelivery(data) {
      data = data || {};
      var stats = data.stats || {};
      var settings = data.email_delivery || {};
      var enabled = Number(settings.enabled || stats.email_enabled || 0) === 1;
      var banner = root.querySelector('[data-dms-email-optional-banner]');
      if (banner) {
        banner.innerHTML = '<div class="dms-empty-state-title">Email delivery is ' + (enabled ? 'enabled' : 'optional and currently disabled') + '.</div>'
          + '<div class="dms-empty-state-text">' + (enabled
            ? 'SMTP/email is available for external alerts. In-app notifications and audit logs still remain the primary DMS control flow.'
            : 'DMS will continue using in-app notifications, topbar bell alerts, dashboard reminders, and audit logs. No document workflow is blocked by email being disabled.') + '</div>';
      }

      var summary = root.querySelector('[data-dms-email-summary]');
      if (summary) {
        summary.innerHTML = [
          emailKpi('Email delivery', enabled ? 'Enabled' : 'Disabled', enabled ? 'Optional SMTP is active' : 'DMS runs on in-app alerts'),
          emailKpi('In-app alerts', 'Active', 'Primary notification channel'),
          emailKpi('Queued email', stats.queued || 0, enabled ? 'Pending SMTP delivery' : 'Ignored while disabled'),
          emailKpi('Failed email', stats.failed || 0, enabled ? 'Retry required' : 'No SMTP processing')
        ].join('');
      }

      var profiles = data.smtp_profiles || [];
      var form = root.querySelector('[data-dms-smtp-form]');
      if (form && profiles.length) {
        var profile = profiles[0];
        ['profile_key','profile_name','smtp_host','smtp_port','smtp_encryption','smtp_username','from_email','from_name','reply_to_email'].forEach(function (name) {
          var el = form.elements[name];
          if (el && profile[name] !== undefined) el.value = profile[name] || '';
        });
        if (form.elements.email_delivery_enabled) form.elements.email_delivery_enabled.checked = Number(profile.email_delivery_enabled || settings.enabled || 0) === 1;
        if (form.elements.is_mock_mode) form.elements.is_mock_mode.checked = Number(profile.is_mock_mode || 0) === 1;
        if (form.elements.is_default) form.elements.is_default.checked = Number(profile.is_default || 0) === 1;
      } else if (form && form.elements.email_delivery_enabled) {
        form.elements.email_delivery_enabled.checked = enabled;
      }

      root.querySelectorAll('[data-dms-email-process],[data-dms-email-retry],[data-dms-smtp-test]').forEach(function (btn) {
        btn.disabled = !enabled;
        btn.title = enabled ? '' : 'Email delivery is optional and currently disabled.';
      });

      var policyBody = root.querySelector('[data-dms-email-share-policies]');
      var policies = data.share_policies || [];
      if (policyBody) {
        policyBody.innerHTML = policies.length ? policies.map(function (p) {
          var controls = [];
          if (Number(p.require_password || 0) === 1) controls.push('Password');
          if (Number(p.require_otp || 0) === 1) controls.push('OTP');
          if (Number(p.require_approval || 0) === 1) controls.push('Approval');
          if (Number(p.allow_download || 0) === 1) controls.push('Download');
          return '<tr><td data-label="Policy"><strong>' + esc(p.policy_name || p.policy_key) + '</strong><br><span class="dms-text-muted-sm">' + esc(p.policy_key || '') + '</span></td>'
            + '<td data-label="Security">' + chipHtml(p.applies_to_security_level || 'internal') + '</td>'
            + '<td data-label="Expiry">Default ' + esc(p.default_expiry_days || 0) + 'd · Max ' + esc(p.max_expiry_days || 0) + 'd</td>'
            + '<td data-label="Controls">' + esc(controls.join(', ') || 'Token only') + '</td></tr>';
        }).join('') : '<tr><td colspan="4" class="dms-empty-hint">External email sharing is optional. No policies are required for internal DMS use.</td></tr>';
      }

      var qBody = root.querySelector('[data-dms-email-queue]');
      var queue = data.queue || [];
      if (qBody) {
        qBody.innerHTML = enabled
          ? (queue.length ? queue.slice(0, 15).map(function (q) {
            return '<tr><td data-label="Recipient"><strong>' + esc(q.recipient_email || '—') + '</strong><br><span class="dms-text-muted-sm">' + esc(q.queue_no || '') + '</span></td>'
              + '<td data-label="Subject">' + esc(q.subject || '—') + '</td>'
              + '<td data-label="Status">' + chipHtml(q.status || 'queued') + '</td>'
              + '<td data-label="Attempts">' + esc(q.attempts || 0) + ' / ' + esc(q.max_attempts || 3) + '</td></tr>';
          }).join('') : '<tr><td colspan="4" class="dms-empty-hint">No queued emails.</td></tr>')
          : '<tr><td colspan="4" class="dms-empty-hint">Email delivery is optional and disabled. In-app DMS notifications remain active.</td></tr>';
      }

      var shareBody = root.querySelector('[data-dms-email-pending-shares]');
      var shares = data.pending_external_shares || [];
      if (shareBody) {
        shareBody.innerHTML = enabled && shares.length ? shares.slice(0, 12).map(function (sh) {
          return '<tr><td data-label="Document"><strong>' + esc(sh.document_title || sh.file_name || ('Document #' + sh.document_id)) + '</strong><br><span class="dms-text-muted-sm">' + esc(sh.security_level || sh.confidentiality || '') + '</span></td>'
            + '<td data-label="Recipient">' + esc(sh.shared_with_email || sh.shared_with_name || '—') + '</td>'
            + '<td data-label="Reason">' + esc(sh.share_reason || '—') + '</td>'
            + '<td data-label="Action"><button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-share-approve="' + esc(sh.id) + '">Approve</button> <button type="button" class="dms-btn dms-btn-sm dms-btn-danger" data-dms-share-reject="' + esc(sh.id) + '">Reject</button></td></tr>';
        }).join('') : '<tr><td colspan="4" class="dms-empty-hint">No pending restricted external email shares.</td></tr>';
        shareBody.querySelectorAll('[data-dms-share-approve]').forEach(function (btn) {
          btn.addEventListener('click', function () { decideExternalShare(btn.getAttribute('data-dms-share-approve'), true); });
        });
        shareBody.querySelectorAll('[data-dms-share-reject]').forEach(function (btn) {
          btn.addEventListener('click', function () { decideExternalShare(btn.getAttribute('data-dms-share-reject'), false); });
        });
      }

      var logsBody = root.querySelector('[data-dms-email-logs]');
      var mailLogs = data.delivery_logs || [];
      var accessLogs = data.share_access_logs || [];
      var logs = mailLogs.slice(0, 8).map(function (l) { return { type: 'Email', target: l.recipient_email || '', status: l.delivery_status || '', created_at: l.created_at || l.sent_at || l.failed_at || '' }; })
        .concat(accessLogs.slice(0, 8).map(function (l) { return { type: 'Share ' + (l.event_type || 'access'), target: l.access_email || ('Document #' + (l.document_id || '')), status: l.access_status || '', created_at: l.created_at || '' }; }));
      if (logsBody) {
        logsBody.innerHTML = logs.length ? logs.slice(0, 16).map(function (l) {
          return '<tr><td data-label="Type">' + esc(l.type) + '</td><td data-label="Target">' + esc(l.target || '—') + '</td><td data-label="Status">' + chipHtml(l.status || 'logged') + '</td><td data-label="Created">' + esc(l.created_at || '—') + '</td></tr>';
        }).join('') : '<tr><td colspan="4" class="dms-empty-hint">No optional email delivery logs yet.</td></tr>';
      }
    }

    function loadEmailDelivery() {
      apiFetch('email-delivery/data').then(function (res) {
        if (res && res.success) renderEmailDelivery(res.data || {});
      }).catch(function () { /* Step 15 SQL may not be imported yet. */ });
    }

    function decideExternalShare(shareId, approve) {
      apiFetch(approve ? 'email-delivery/share/approve' : 'email-delivery/share/reject', {
        method: 'POST', body: JSON.stringify({ share_id: shareId })
      }).then(function (res) {
        if (res && res.success) toast(approve ? 'External share approved' : 'External share rejected', 'success');
        else toast((res && res.message) || 'External share update failed', 'error');
        loadEmailDelivery();
      }).catch(function (err) { toast(err.message || 'External share update failed', 'error'); });
    }

    root.querySelectorAll('[data-dms-email-refresh]').forEach(function (btn) {
      if (btn._dmsEmailRefreshBound) return;
      btn._dmsEmailRefreshBound = true;
      btn.addEventListener('click', loadEmailDelivery);
    });
    root.querySelectorAll('[data-dms-email-process]').forEach(function (btn) {
      if (btn._dmsEmailProcessBound) return;
      btn._dmsEmailProcessBound = true;
      btn.addEventListener('click', function () {
        if (btn.disabled) { toast('Email delivery is optional and currently disabled.', 'info'); return; }
        btn.disabled = true; btn.textContent = 'Processing…';
        apiFetch('email-delivery/process-queue', { method: 'POST', body: JSON.stringify({ limit: 10 }) }).then(function (res) {
          if (res && res.success) toast(res.message || 'Email queue processed', 'success');
          else toast((res && res.message) || 'Email queue failed', 'error');
          loadEmailDelivery();
        }).catch(function (err) { toast(err.message || 'Email queue failed', 'error'); })
          .finally(function () { btn.textContent = 'Process email queue'; loadEmailDelivery(); });
      });
    });
    root.querySelectorAll('[data-dms-email-retry]').forEach(function (btn) {
      if (btn._dmsEmailRetryBound) return;
      btn._dmsEmailRetryBound = true;
      btn.addEventListener('click', function () {
        if (btn.disabled) { toast('Email delivery is optional and currently disabled.', 'info'); return; }
        apiFetch('email-delivery/retry-failed', { method: 'POST', body: JSON.stringify({}) }).then(function (res) {
          if (res && res.success) toast(res.message || 'Failed emails moved to retry', 'success');
          else toast((res && res.message) || 'Retry failed', 'error');
          loadEmailDelivery();
        }).catch(function (err) { toast(err.message || 'Retry failed', 'error'); });
      });
    });
    root.querySelectorAll('[data-dms-smtp-save]').forEach(function (btn) {
      if (btn._dmsSmtpSaveBound) return;
      btn._dmsSmtpSaveBound = true;
      btn.addEventListener('click', function () {
        var payload = formPayload(root.querySelector('[data-dms-smtp-form]'));
        payload.status = Number(payload.email_delivery_enabled || 0) === 1 ? 'active' : 'disabled';
        apiFetch('email-delivery/save-smtp-profile', { method: 'POST', body: JSON.stringify(payload) }).then(function (res) {
          if (res && res.success) toast(res.message || 'Optional email settings saved', 'success');
          else toast((res && res.message) || 'Email settings save failed', 'error');
          loadEmailDelivery();
        }).catch(function (err) { toast(err.message || 'Email settings save failed', 'error'); });
      });
    });
    root.querySelectorAll('[data-dms-smtp-test]').forEach(function (btn) {
      if (btn._dmsSmtpTestBound) return;
      btn._dmsSmtpTestBound = true;
      btn.addEventListener('click', function () {
        if (btn.disabled) { toast('Email delivery is optional and currently disabled.', 'info'); return; }
        var email = window.prompt('Send test email to:', 'admin@example.com');
        if (!email) return;
        apiFetch('email-delivery/test-smtp', { method: 'POST', body: JSON.stringify({ recipient_email: email, profile_key: 'default_smtp' }) }).then(function (res) {
          if (res && res.success) toast(res.message || 'SMTP test processed', 'success');
          else toast((res && res.message) || 'SMTP test failed', 'error');
          loadEmailDelivery();
        }).catch(function (err) { toast(err.message || 'SMTP test failed', 'error'); });
      });
    });
    loadEmailDelivery();

    function esignKpi(label, value, sub) {
      return '<div class="dms-kpi-card" style="min-height:auto;">'
        + '<div class="dms-kpi-card-label">' + esc(label) + '</div>'
        + '<div class="dms-kpi-card-value" style="font-size:20px;">' + esc(value) + '</div>'
        + '<div class="dms-kpi-card-sub">' + esc(sub || '') + '</div>'
        + '</div>';
    }

    function shortHash(value) {
      value = String(value || '');
      if (value.length <= 18) return value || '—';
      return value.slice(0, 10) + '…' + value.slice(-6);
    }

    function renderEsignEvidence(data) {
      data = data || {};
      var stats = data.stats || {};
      var summary = root.querySelector('[data-dms-esign-evidence-summary]');
      if (summary) {
        summary.innerHTML = [
          esignKpi('Signed', stats.signed_documents || 0, 'Completed signatures'),
          esignKpi('Evidence OK', stats.evidence_complete || 0, 'Captured evidence'),
          esignKpi('Valid certs', stats.certificates_valid || 0, 'Issued certificates'),
          esignKpi('Revoked', stats.certificates_revoked || 0, 'Revoked certificates'),
          esignKpi('Pending evidence', stats.pending_evidence || 0, 'Need review'),
          esignKpi('Verified today', stats.verifications_today || 0, 'Certificate checks')
        ].join('');
      }

      var policiesBody = root.querySelector('[data-dms-esign-policies]');
      var policies = data.policies || [];
      if (policiesBody) {
        policiesBody.innerHTML = policies.length ? policies.map(function (p) {
          return '<tr><td data-label="Policy"><strong>' + esc(p.policy_name || p.policy_key) + '</strong><br><span class="dms-text-muted-sm">' + esc(p.policy_key || '') + '</span></td>'
            + '<td data-label="Provider">' + esc(p.provider_key || 'internal_mock') + '</td>'
            + '<td data-label="Auth">' + esc(p.authentication_method || 'password_otp') + (Number(p.require_otp || 0) === 1 ? '<br><span class="dms-text-muted-sm">OTP required</span>' : '') + '</td>'
            + '<td data-label="Certificate">' + (Number(p.auto_generate_certificate || 0) === 1 ? 'Auto' : 'Manual') + '</td>'
            + '<td data-label="Status">' + chipHtml(p.status || 'active') + '</td></tr>';
        }).join('') : '<tr><td colspan="5" class="dms-empty-hint">No e-sign policies found. Import Step 16 SQL.</td></tr>';
      }

      var reqBody = root.querySelector('[data-dms-esign-requests]');
      var requests = data.pending_requests || [];
      if (reqBody) {
        reqBody.innerHTML = requests.length ? requests.slice(0, 18).map(function (r) {
          var docId = r.document_id || '';
          var evidence = r.evidence_status || r.signature_evidence_status || 'pending';
          var cert = r.certificate_no || r.signature_certificate_no || '';
          return '<tr><td data-label="Document"><strong>' + esc(r.document_title || r.file_name || ('Document #' + docId)) + '</strong><br><span class="dms-text-muted-sm">' + esc(r.module_name || 'DMS') + '</span></td>'
            + '<td data-label="Signer">' + esc(r.signer_name || '—') + '<br><span class="dms-text-muted-sm">' + esc(r.signer_email || '') + '</span></td>'
            + '<td data-label="Evidence">' + chipHtml(evidence) + '</td>'
            + '<td data-label="Certificate">' + (cert ? '<span class="dms-text-muted-sm">' + esc(cert) + '</span>' : chipHtml(r.certificate_status || 'not_generated')) + '</td>'
            + '<td data-label="Action"><button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-esign-cert-doc="' + esc(docId) + '" data-dms-esign-request-id="' + esc(r.id || '') + '">Cert</button> <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-esign-rebuild-doc="' + esc(docId) + '">Evidence</button></td></tr>';
        }).join('') : '<tr><td colspan="5" class="dms-empty-hint">No signed or pending e-sign requests found.</td></tr>';
      }

      var certBody = root.querySelector('[data-dms-esign-certificates]');
      var certs = data.certificates || [];
      if (certBody) {
        certBody.innerHTML = certs.length ? certs.slice(0, 25).map(function (c) {
          var certNo = c.certificate_no || '';
          var url = c.certificate_public_url || (window.DMS_CONFIG && window.DMS_CONFIG.baseUrl ? window.DMS_CONFIG.baseUrl.replace(/\/$/, '') + '/dms/esign-certificate/' + encodeURIComponent(certNo) : '');
          return '<tr><td data-label="Certificate"><strong>' + esc(certNo) + '</strong><br><span class="dms-text-muted-sm">' + esc(c.issued_at || c.created_at || '') + '</span></td>'
            + '<td data-label="Document">' + esc(c.document_title || c.file_name || ('Document #' + (c.document_id || ''))) + '</td>'
            + '<td data-label="Signer">' + esc(c.signer_name || '—') + '</td>'
            + '<td data-label="Hash"><code title="' + esc(c.certificate_hash || '') + '">' + esc(shortHash(c.certificate_hash)) + '</code></td>'
            + '<td data-label="Status">' + chipHtml(c.certificate_status || 'valid') + '</td>'
            + '<td data-label="Action">'
            + (url ? '<a class="dms-btn dms-btn-sm dms-btn-ghost" href="' + esc(url) + '" target="_blank" rel="noopener">Open</a> ' : '')
            + '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-esign-verify-cert="' + esc(certNo) + '" data-dms-esign-verify-hash="' + esc(c.certificate_hash || '') + '">Verify</button> '
            + (String(c.certificate_status || 'valid') !== 'revoked' ? '<button type="button" class="dms-btn dms-btn-sm dms-btn-danger" data-dms-esign-revoke-cert="' + esc(c.id || '') + '" data-dms-esign-revoke-doc="' + esc(c.document_id || '') + '">Revoke</button>' : '')
            + '</td></tr>';
        }).join('') : '<tr><td colspan="6" class="dms-empty-hint">No certificates generated yet.</td></tr>';
      }

      var eventBody = root.querySelector('[data-dms-esign-events]');
      var events = data.recent_events || [];
      if (eventBody) {
        eventBody.innerHTML = events.length ? events.slice(0, 16).map(function (e) {
          return '<tr><td data-label="Event"><strong>' + esc(e.event_title || e.action || 'Evidence event') + '</strong><br><span class="dms-text-muted-sm">' + esc(shortHash(e.event_hash)) + '</span></td>'
            + '<td data-label="Signer">' + esc(e.signer_name || '—') + '</td>'
            + '<td data-label="Auth">' + esc(e.auth_method || '—') + (Number(e.otp_verified || 0) === 1 ? '<br><span class="dms-text-muted-sm">OTP verified</span>' : '') + '</td>'
            + '<td data-label="Created">' + esc(e.created_at || '—') + '</td></tr>';
        }).join('') : '<tr><td colspan="4" class="dms-empty-hint">No evidence events yet.</td></tr>';
      }

      var verifyBody = root.querySelector('[data-dms-esign-verifications]');
      var verifications = data.verification_logs || [];
      if (verifyBody) {
        verifyBody.innerHTML = verifications.length ? verifications.slice(0, 16).map(function (v) {
          return '<tr><td data-label="Certificate">' + esc(v.certificate_no || '—') + '</td><td data-label="Status">' + chipHtml(v.verification_status || 'unknown') + '</td><td data-label="Result">' + esc(v.verification_result || '—') + '</td><td data-label="Created">' + esc(v.created_at || '—') + '</td></tr>';
        }).join('') : '<tr><td colspan="4" class="dms-empty-hint">No verification logs yet.</td></tr>';
      }

      root.querySelectorAll('[data-dms-esign-cert-doc]').forEach(function (btn) {
        if (btn._dmsEsignCertBound) return;
        btn._dmsEsignCertBound = true;
        btn.addEventListener('click', function () {
          var docId = btn.getAttribute('data-dms-esign-cert-doc');
          var reqId = btn.getAttribute('data-dms-esign-request-id') || '';
          generateEsignCertificate(docId, reqId);
        });
      });
      root.querySelectorAll('[data-dms-esign-rebuild-doc]').forEach(function (btn) {
        if (btn._dmsEsignRebuildBound) return;
        btn._dmsEsignRebuildBound = true;
        btn.addEventListener('click', function () { rebuildEsignEvidence(btn.getAttribute('data-dms-esign-rebuild-doc')); });
      });
      root.querySelectorAll('[data-dms-esign-verify-cert]').forEach(function (btn) {
        if (btn._dmsEsignVerifyBound) return;
        btn._dmsEsignVerifyBound = true;
        btn.addEventListener('click', function () { verifyEsignCertificate(btn.getAttribute('data-dms-esign-verify-cert'), btn.getAttribute('data-dms-esign-verify-hash')); });
      });
      root.querySelectorAll('[data-dms-esign-revoke-cert]').forEach(function (btn) {
        if (btn._dmsEsignRevokeBound) return;
        btn._dmsEsignRevokeBound = true;
        btn.addEventListener('click', function () { revokeEsignCertificate(btn.getAttribute('data-dms-esign-revoke-cert'), btn.getAttribute('data-dms-esign-revoke-doc')); });
      });
    }

    function loadEsignEvidence() {
      apiFetch('esign-evidence/data').then(function (res) {
        if (res && res.success) renderEsignEvidence(res.data || {});
      }).catch(function () { /* Step 16 SQL may not be imported yet. */ });
    }

    function generateEsignCertificate(docId, requestId) {
      docId = docId || window.prompt('Enter signed document ID for certificate generation:', '');
      if (!docId) return;
      apiFetch('esign-evidence/generate-certificate', { method: 'POST', body: JSON.stringify({ document_id: docId, esign_request_id: requestId || '' }) }).then(function (res) {
        if (res && res.success) toast('E-sign certificate generated', 'success');
        else toast((res && res.message) || 'Certificate generation failed', 'error');
        loadEsignEvidence();
      }).catch(function (err) { toast(err.message || 'Certificate generation failed', 'error'); });
    }

    function rebuildEsignEvidence(docId) {
      docId = docId || window.prompt('Enter signed document ID to rebuild evidence:', '');
      if (!docId) return;
      apiFetch('esign-evidence/rebuild-evidence', { method: 'POST', body: JSON.stringify({ document_id: docId }) }).then(function (res) {
        if (res && res.success) toast('E-sign evidence rebuilt', 'success');
        else toast((res && res.message) || 'Evidence rebuild failed', 'error');
        loadEsignEvidence();
      }).catch(function (err) { toast(err.message || 'Evidence rebuild failed', 'error'); });
    }

    function verifyEsignCertificate(certNo, certHash) {
      certNo = certNo || window.prompt('Certificate number:', '');
      if (!certNo && !certHash) return;
      if (!certHash) certHash = window.prompt('Certificate hash (optional):', '') || '';
      apiFetch('esign-evidence/verify-certificate', { method: 'POST', body: JSON.stringify({ certificate_no: certNo || '', certificate_hash: certHash || '' }) }).then(function (res) {
        if (res && res.success) toast((res.data && res.data.message) || 'Certificate verification completed', (res.data && res.data.status) === 'valid' ? 'success' : 'warning');
        else toast((res && res.message) || 'Verification failed', 'error');
        loadEsignEvidence();
      }).catch(function (err) { toast(err.message || 'Verification failed', 'error'); });
    }

    function revokeEsignCertificate(certificateId, documentId) {
      var reason = window.prompt('Reason for certificate revocation:', 'Incorrect signer / invalid evidence');
      if (!reason) return;
      apiFetch('esign-evidence/revoke-certificate', { method: 'POST', body: JSON.stringify({ certificate_id: certificateId || '', document_id: documentId || '', reason: reason }) }).then(function (res) {
        if (res && res.success) toast('Certificate revoked', 'success');
        else toast((res && res.message) || 'Revocation failed', 'error');
        loadEsignEvidence();
      }).catch(function (err) { toast(err.message || 'Revocation failed', 'error'); });
    }

    root.querySelectorAll('[data-dms-esign-evidence-refresh]').forEach(function (btn) {
      if (btn._dmsEsignRefreshBound) return;
      btn._dmsEsignRefreshBound = true;
      btn.addEventListener('click', loadEsignEvidence);
    });
    root.querySelectorAll('[data-dms-esign-generate-certificate]').forEach(function (btn) {
      if (btn._dmsEsignGenerateBound) return;
      btn._dmsEsignGenerateBound = true;
      btn.addEventListener('click', function () { generateEsignCertificate('', ''); });
    });
    root.querySelectorAll('[data-dms-esign-verify-open]').forEach(function (btn) {
      if (btn._dmsEsignVerifyOpenBound) return;
      btn._dmsEsignVerifyOpenBound = true;
      btn.addEventListener('click', function () { verifyEsignCertificate('', ''); });
    });
    loadEsignEvidence();

    function storageKpi(label, value, sub) {
      return '<div class="dms-kpi-card" style="min-height:auto;">'
        + '<div class="dms-kpi-card-label">' + esc(label) + '</div>'
        + '<div class="dms-kpi-card-value" style="font-size:20px;">' + esc(value) + '</div>'
        + '<div class="dms-kpi-card-sub">' + esc(sub || '') + '</div>'
        + '</div>';
    }

    function renderStorageCenter(data) {
      data = data || {};
      var stats = data.stats || {};
      var summary = root.querySelector('[data-dms-storage-summary]');
      if (summary) {
        summary.innerHTML = [
          storageKpi('Integrity OK', stats.integrity_ok || 0, 'Verified files'),
          storageKpi('Issues', stats.integrity_issues || stats.cleanup_issues || 0, 'Needs review'),
          storageKpi('Missing', stats.missing_files || 0, 'Not found on disk'),
          storageKpi('Backup runs', stats.backup_runs || 0, 'Manifest history'),
          storageKpi('Quarantine', stats.quarantined || 0, 'Isolated records')
        ].join('');
      }

      var locBody = root.querySelector('[data-dms-storage-locations]');
      var locations = data.locations || [];
      if (locBody) {
        locBody.innerHTML = locations.length ? locations.map(function (l) {
          return '<tr><td data-label="Location"><strong>' + esc(l.location_name || l.location_key) + '</strong><br><span class="dms-text-muted-sm">' + esc(l.location_key || '') + '</span></td>'
            + '<td data-label="Role">' + esc(l.storage_role || 'primary') + '<br><span class="dms-text-muted-sm">' + esc(l.storage_type || 'local') + '</span></td>'
            + '<td data-label="Path"><code>' + esc(l.base_path || '') + '</code></td>'
            + '<td data-label="Status">' + chipHtml(l.status || 'active') + '</td></tr>';
        }).join('') : '<tr><td colspan="4" class="dms-empty-hint">No storage locations found. Import Step 20 SQL.</td></tr>';
      }

      var capEl = root.querySelector('[data-dms-storage-capabilities]');
      var cap = data.capabilities || {};
      if (capEl) {
        capEl.innerHTML = [
          storageKpi('Hash file', Number(cap.hash_file_available || 0) === 1 ? 'Ready' : 'No', 'SHA-256 support'),
          storageKpi('Iterator', Number(cap.recursive_iterator_available || 0) === 1 ? 'Ready' : 'No', 'Folder scans'),
          storageKpi('File info', Number(cap.fileinfo_available || 0) === 1 ? 'Ready' : 'No', 'MIME detection'),
          storageKpi('AV mode', Number(cap.real_virus_scanner || 0) === 1 ? 'Real' : 'Mock', 'Placeholder scanner')
        ].join('');
      }

      var intBody = root.querySelector('[data-dms-storage-integrity-rows]');
      var snaps = data.integrity_snapshots || [];
      if (intBody) {
        intBody.innerHTML = snaps.length ? snaps.slice(0, 25).map(function (r) {
          return '<tr><td data-label="Document / File"><strong>' + esc(r.document_title || r.title || r.document_file_name || r.file_name || ('Document #' + (r.document_id || ''))) + '</strong><br><span class="dms-text-muted-sm">' + esc(r.file_path || '') + '</span></td>'
            + '<td data-label="Status">' + chipHtml(r.integrity_status || 'pending') + '<br><span class="dms-text-muted-sm">' + esc(r.exists_status || 'unknown') + ' · ' + esc(r.scan_status || 'not_scanned') + '</span></td>'
            + '<td data-label="Size">' + esc(r.file_size_bytes || 0) + ' bytes</td>'
            + '<td data-label="Hash"><code title="' + esc(r.sha256_hash || '') + '">' + esc(shortHash(r.sha256_hash)) + '</code></td>'
            + '<td data-label="Verified">' + esc(r.last_verified_at || '—') + '</td></tr>';
        }).join('') : '<tr><td colspan="5" class="dms-empty-hint">No integrity snapshots yet. Run integrity check.</td></tr>';
      }

      var jobBody = root.querySelector('[data-dms-storage-jobs]');
      var jobs = data.cleanup_jobs || [];
      if (jobBody) {
        jobBody.innerHTML = jobs.length ? jobs.slice(0, 15).map(function (j) {
          return '<tr><td data-label="Job"><strong>' + esc(j.job_no || '') + '</strong><br><span class="dms-text-muted-sm">' + esc(j.job_type || '') + (Number(j.dry_run || 0) === 1 ? ' · dry-run' : '') + '</span></td>'
            + '<td data-label="Status">' + chipHtml(j.job_status || 'queued') + '</td>'
            + '<td data-label="Checked">' + esc(j.total_checked || 0) + '</td>'
            + '<td data-label="Issues">' + esc(j.issue_count || 0) + '</td></tr>';
        }).join('') : '<tr><td colspan="4" class="dms-empty-hint">No cleanup jobs yet.</td></tr>';
      }

      var backupBody = root.querySelector('[data-dms-storage-backups]');
      var rules = data.backup_rules || [];
      var runs = data.backup_runs || [];
      if (backupBody) {
        var html = '';
        html += rules.slice(0, 5).map(function (r) {
          return '<tr><td data-label="Rule / Run"><strong>' + esc(r.rule_name || r.rule_key) + '</strong><br><span class="dms-text-muted-sm">Rule · ' + esc(r.rule_key || '') + '</span></td>'
            + '<td data-label="Frequency">' + esc(r.frequency || 'daily') + '</td>'
            + '<td data-label="Status">' + chipHtml(r.status || 'active') + '</td>'
            + '<td data-label="Files">Retention ' + esc(r.retention_days || 0) + ' days</td></tr>';
        }).join('');
        html += runs.slice(0, 5).map(function (r) {
          return '<tr><td data-label="Rule / Run"><strong>' + esc(r.run_no || '') + '</strong><br><span class="dms-text-muted-sm">Run · ' + esc(r.rule_key || '') + '</span></td>'
            + '<td data-label="Frequency">Manifest</td>'
            + '<td data-label="Status">' + chipHtml(r.run_status || 'queued') + '<br><code title="' + esc(r.manifest_hash || '') + '">' + esc(shortHash(r.manifest_hash)) + '</code></td>'
            + '<td data-label="Files">' + esc(r.total_files || 0) + '</td></tr>';
        }).join('');
        backupBody.innerHTML = html || '<tr><td colspan="4" class="dms-empty-hint">No backup rules/runs found. Import Step 20 SQL.</td></tr>';
      }

      var virusBody = root.querySelector('[data-dms-storage-virus]');
      var scans = data.virus_scan_jobs || [];
      if (virusBody) {
        virusBody.innerHTML = scans.length ? scans.slice(0, 20).map(function (v) {
          return '<tr><td data-label="Scan"><strong>' + esc(v.scan_no || '') + '</strong><br><span class="dms-text-muted-sm">' + esc(v.provider_key || 'mock_clean_scanner') + '</span></td>'
            + '<td data-label="Document">' + esc(v.document_title || v.title || v.document_file_name || ('Document #' + (v.document_id || ''))) + '</td>'
            + '<td data-label="Status">' + chipHtml(v.scan_status || 'queued') + '<br><span class="dms-text-muted-sm">' + esc(v.quarantine_status || 'not_required') + '</span></td>'
            + '<td data-label="Threat">' + (Number(v.threat_found || 0) === 1 ? esc(v.threat_name || 'Threat') : 'No') + '</td></tr>';
        }).join('') : '<tr><td colspan="4" class="dms-empty-hint">No virus scan jobs yet.</td></tr>';
      }

      var eventsBody = root.querySelector('[data-dms-storage-events]');
      var quarantined = data.quarantine || [];
      var events = data.events || [];
      if (eventsBody) {
        var rows = '';
        rows += quarantined.slice(0, 5).map(function (q) {
          return '<tr><td data-label="Event / Quarantine"><strong>' + esc(q.quarantine_no || '') + '</strong><br><span class="dms-text-muted-sm">' + esc(q.quarantine_reason || '') + '</span></td>'
            + '<td data-label="Document">' + esc(q.document_id || '—') + '</td>'
            + '<td data-label="Status">' + chipHtml(q.quarantine_status || 'quarantined') + '</td>'
            + '<td data-label="Created">' + esc(q.created_at || '—') + '</td></tr>';
        }).join('');
        rows += events.slice(0, 10).map(function (e) {
          return '<tr><td data-label="Event / Quarantine"><strong>' + esc(e.event_title || e.event_key) + '</strong><br><span class="dms-text-muted-sm">' + esc(e.event_key || '') + '</span></td>'
            + '<td data-label="Document">' + esc(e.document_id || '—') + '</td>'
            + '<td data-label="Status">' + chipHtml(e.severity || e.status || 'logged') + '</td>'
            + '<td data-label="Created">' + esc(e.created_at || '—') + '</td></tr>';
        }).join('');
        eventsBody.innerHTML = rows || '<tr><td colspan="4" class="dms-empty-hint">No storage events yet.</td></tr>';
      }
    }

    function loadStorageCenter() {
      var summary = root.querySelector('[data-dms-storage-summary]');
      if (summary && !summary.getAttribute('data-loaded')) {
        summary.innerHTML = '<div class="dms-empty-hint">Loading storage integrity center…</div>';
      }
      apiFetch('storage-center/data').then(function (res) {
        if (res && res.success) {
          if (summary) summary.setAttribute('data-loaded', '1');
          renderStorageCenter(res.data || {});
        } else {
          if (summary) summary.innerHTML = '<div class="dms-empty-hint" style="color:#b42318;">' + esc((res && res.message) || 'Unable to load Advanced Admin data.') + '</div>';
          toast((res && res.message) || 'Unable to load Advanced Admin', 'error');
        }
      }).catch(function (err) {
        if (summary) summary.innerHTML = '<div class="dms-empty-hint" style="color:#b42318;">' + esc((err && err.message) || 'Unable to load Advanced Admin data.') + '</div>';
        toast((err && err.message) || 'Unable to load Advanced Admin', 'error');
      });
    }

    function runStorageAction(path, payload, label, doneLabel, button) {
      if (button) { button.disabled = true; button.textContent = label; }
      apiFetch(path, { method: 'POST', body: JSON.stringify(payload || {}) }).then(function (res) {
        if (res && res.success) toast(doneLabel || (res.message || 'Storage action completed'), 'success');
        else toast((res && res.message) || 'Storage action failed', 'error');
        loadStorageCenter();
      }).catch(function (err) { toast(err.message || 'Storage action failed', 'error'); })
        .finally(function () { if (button) { button.disabled = false; button.textContent = button.getAttribute('data-dms-original-text') || 'Run'; } });
    }

    root.querySelectorAll('[data-dms-storage-refresh]').forEach(function (btn) {
      if (btn._dmsStorageRefreshBound) return;
      btn._dmsStorageRefreshBound = true;
      btn.addEventListener('click', loadStorageCenter);
    });
    root.querySelectorAll('[data-dms-storage-integrity]').forEach(function (btn) {
      if (btn._dmsStorageIntegrityBound) return;
      btn._dmsStorageIntegrityBound = true;
      btn.setAttribute('data-dms-original-text', btn.textContent);
      btn.addEventListener('click', function () { runStorageAction('storage-center/integrity-check', { limit: 50 }, 'Checking…', 'Integrity check completed', btn); });
    });
    root.querySelectorAll('[data-dms-storage-orphan-scan]').forEach(function (btn) {
      if (btn._dmsStorageOrphanBound) return;
      btn._dmsStorageOrphanBound = true;
      btn.setAttribute('data-dms-original-text', btn.textContent);
      btn.addEventListener('click', function () { runStorageAction('storage-center/orphan-scan', { limit: 200 }, 'Scanning…', 'Dry-run cleanup scan completed', btn); });
    });
    root.querySelectorAll('[data-dms-storage-virus-scan]').forEach(function (btn) {
      if (btn._dmsStorageVirusBound) return;
      btn._dmsStorageVirusBound = true;
      btn.setAttribute('data-dms-original-text', btn.textContent);
      btn.addEventListener('click', function () { runStorageAction('storage-center/virus-scan', { limit: 50 }, 'Scanning…', 'Mock virus scan completed', btn); });
    });
    root.querySelectorAll('[data-dms-storage-backup]').forEach(function (btn) {
      if (btn._dmsStorageBackupBound) return;
      btn._dmsStorageBackupBound = true;
      btn.setAttribute('data-dms-original-text', btn.textContent);
      btn.addEventListener('click', function () { runStorageAction('storage-center/backup-run', { rule_key: 'daily_manifest_all_documents' }, 'Creating…', 'Backup manifest created', btn); });
    });
    root.querySelectorAll('[data-dms-storage-quarantine]').forEach(function (btn) {
      if (btn._dmsStorageQuarantineBound) return;
      btn._dmsStorageQuarantineBound = true;
      btn.addEventListener('click', function () {
        var docId = window.prompt('Enter document ID to quarantine:', '');
        if (!docId) return;
        var reason = window.prompt('Quarantine reason:', 'Suspicious file / manual review') || 'Manual review';
        runStorageAction('storage-center/quarantine', { document_id: docId, reason: reason }, 'Quarantining…', 'Document quarantine record created', btn);
      });
    });
    loadStorageCenter();

    function productionKpi(label, value, sub) {
      return '<div class="dms-kpi-card" style="min-height:auto;">'
        + '<div class="dms-kpi-card-label">' + esc(label) + '</div>'
        + '<div class="dms-kpi-card-value" style="font-size:20px;">' + esc(value) + '</div>'
        + '<div class="dms-kpi-card-sub">' + esc(sub || '') + '</div>'
        + '</div>';
    }

    function renderProductionQa(data) {
      data = data || {};
      var stats = data.stats || {};
      var summary = root.querySelector('[data-dms-production-summary]');
      if (summary) {
        summary.innerHTML = [
          productionKpi('Documents', stats.documents || 0, 'Registered in DMS'),
          productionKpi('QA runs', stats.qa_runs || 0, 'Executed checks'),
          productionKpi('Open findings', stats.open_findings || 0, 'Needs action'),
          productionKpi('Blockers', stats.blocking_findings || 0, 'Must fix before UAT'),
          productionKpi('Integrations', stats.integration_modules || 0, 'Module targets')
        ].join('');
      }

      var smokeBody = root.querySelector('[data-dms-production-smoke-results]');
      var smoke = data.latest_smoke_results || [];
      if (smokeBody) {
        smokeBody.innerHTML = smoke.length ? smoke.slice(0, 25).map(function (r) {
          return '<tr><td data-label="Test"><strong>' + esc(r.result_label || r.label || r.result_key || '') + '</strong><br><span class="dms-text-muted-sm">' + esc(r.result_key || '') + '</span></td>'
            + '<td data-label="Status">' + chipHtml(r.result_status || r.status || 'warning') + '</td>'
            + '<td data-label="Details">' + esc(r.result_message || r.message || '') + '</td></tr>';
        }).join('') : '<tr><td colspan="3" class="dms-empty-hint">No smoke tests yet.</td></tr>';
      }

      var integrationBody = root.querySelector('[data-dms-production-integrations-results]');
      var integrations = data.latest_integration_results || data.integration_registry || [];
      if (integrationBody) {
        integrationBody.innerHTML = integrations.length ? integrations.slice(0, 25).map(function (r) {
          var name = r.result_label || r.module_name || r.module_key || r.result_key || '';
          var status = r.result_status || r.status || 'active';
          var msg = r.result_message || r.integration_notes || 'Ready for panel embed and end-to-end testing.';
          return '<tr><td data-label="Module"><strong>' + esc(name) + '</strong><br><span class="dms-text-muted-sm">' + esc(r.result_key || r.module_key || '') + '</span></td>'
            + '<td data-label="Status">' + chipHtml(status) + '</td>'
            + '<td data-label="Required work">' + esc(msg) + '</td></tr>';
        }).join('') : '<tr><td colspan="3" class="dms-empty-hint">No integration registry found. Import Step 21 SQL.</td></tr>';
      }

      var findingsBody = root.querySelector('[data-dms-production-findings]');
      var findings = data.findings || [];
      if (findingsBody) {
        findingsBody.innerHTML = findings.length ? findings.slice(0, 30).map(function (f) {
          return '<tr><td data-label="Area"><strong>' + esc(f.finding_area || 'DMS') + '</strong><br><span class="dms-text-muted-sm">' + esc(f.finding_key || '') + '</span></td>'
            + '<td data-label="Severity">' + chipHtml(f.severity || 'info') + '<br><span class="dms-text-muted-sm">' + esc(f.finding_status || 'open') + '</span></td>'
            + '<td data-label="Finding">' + esc(f.finding_message || f.finding_title || '') + '</td></tr>';
        }).join('') : '<tr><td colspan="3" class="dms-empty-hint">No open readiness findings.</td></tr>';
      }

      var checklistBody = root.querySelector('[data-dms-production-checklist]');
      var checklist = data.checklist || [];
      if (checklistBody) {
        checklistBody.innerHTML = checklist.length ? checklist.slice(0, 40).map(function (c) {
          return '<tr><td data-label="Checklist item"><strong>' + esc(c.checklist_item || c.checklist_key || '') + '</strong><br><span class="dms-text-muted-sm">' + esc(c.checklist_key || '') + '</span></td>'
            + '<td data-label="Owner">' + esc(c.owner_role || 'DMS Admin') + '<br><span class="dms-text-muted-sm">' + esc(c.criticality || '') + '</span></td>'
            + '<td data-label="Status">' + chipHtml(c.item_status || 'pending') + '</td></tr>';
        }).join('') : '<tr><td colspan="3" class="dms-empty-hint">No release checklist found. Import Step 21 SQL.</td></tr>';
      }

      var eventsBody = root.querySelector('[data-dms-production-events]');
      var events = data.events || [];
      if (eventsBody) {
        eventsBody.innerHTML = events.length ? events.slice(0, 25).map(function (e) {
          return '<tr><td data-label="Event"><strong>' + esc(e.event_title || e.event_key || 'QA event') + '</strong><br><span class="dms-text-muted-sm">' + esc(e.event_key || '') + '</span></td>'
            + '<td data-label="Status">' + chipHtml(e.event_status || 'logged') + '</td>'
            + '<td data-label="Created">' + esc(e.created_at || '—') + '</td></tr>';
        }).join('') : '<tr><td colspan="3" class="dms-empty-hint">No QA events yet.</td></tr>';
      }
    }

    function loadProductionQa() {
      var summary = root.querySelector('[data-dms-production-summary]');
      if (summary && !summary.getAttribute('data-loaded')) {
        summary.innerHTML = '<div class="dms-empty-hint">Loading production QA center…</div>';
      }
      apiFetch('production-hardening/data').then(function (res) {
        if (res && res.success) {
          if (summary) summary.setAttribute('data-loaded', '1');
          renderProductionQa(res.data || {});
        } else {
          if (summary) summary.innerHTML = '<div class="dms-empty-hint" style="color:#b42318;">' + esc((res && res.message) || 'Unable to load System QA data.') + '</div>';
          toast((res && res.message) || 'Unable to load System QA', 'error');
        }
      }).catch(function (err) {
        if (summary) summary.innerHTML = '<div class="dms-empty-hint" style="color:#b42318;">' + esc((err && err.message) || 'Unable to load System QA data.') + '</div>';
        toast((err && err.message) || 'Unable to load System QA', 'error');
      });
    }

    function runProductionAction(path, label, successLabel, button) {
      if (button) { button.disabled = true; button.textContent = label; }
      apiFetch(path, { method: 'POST', body: JSON.stringify({ requested_from: 'settings_production_qa' }) }).then(function (res) {
        if (res && res.success) {
          toast(successLabel || res.message || 'Production QA action completed', 'success');
          var data = res.data || {};
          if (data.results) {
            loadProductionQa();
          }
        } else {
          toast((res && res.message) || 'Production QA action failed', 'error');
        }
        loadProductionQa();
      }).catch(function (err) { toast(err.message || 'Production QA action failed', 'error'); })
        .finally(function () { if (button) { button.disabled = false; button.textContent = button.getAttribute('data-dms-original-text') || 'Run'; } });
    }

    root.querySelectorAll('[data-dms-production-refresh]').forEach(function (btn) {
      if (btn._dmsProductionRefreshBound) return;
      btn._dmsProductionRefreshBound = true;
      btn.addEventListener('click', loadProductionQa);
    });
    root.querySelectorAll('[data-dms-production-smoke]').forEach(function (btn) {
      if (btn._dmsProductionSmokeBound) return;
      btn._dmsProductionSmokeBound = true;
      btn.setAttribute('data-dms-original-text', btn.textContent);
      btn.addEventListener('click', function () { runProductionAction('production-hardening/smoke-tests', 'Testing…', 'Smoke tests completed', btn); });
    });
    root.querySelectorAll('[data-dms-production-schema]').forEach(function (btn) {
      if (btn._dmsProductionSchemaBound) return;
      btn._dmsProductionSchemaBound = true;
      btn.setAttribute('data-dms-original-text', btn.textContent);
      btn.addEventListener('click', function () { runProductionAction('production-hardening/schema-check', 'Checking…', 'Schema check completed', btn); });
    });
    root.querySelectorAll('[data-dms-production-integrations]').forEach(function (btn) {
      if (btn._dmsProductionIntegrationsBound) return;
      btn._dmsProductionIntegrationsBound = true;
      btn.setAttribute('data-dms-original-text', btn.textContent);
      btn.addEventListener('click', function () { runProductionAction('production-hardening/integration-checks', 'Checking…', 'Integration checks completed', btn); });
    });
    root.querySelectorAll('[data-dms-production-deployment]').forEach(function (btn) {
      if (btn._dmsProductionDeploymentBound) return;
      btn._dmsProductionDeploymentBound = true;
      btn.setAttribute('data-dms-original-text', btn.textContent);
      btn.addEventListener('click', function () { runProductionAction('production-hardening/deployment-checklist', 'Checking…', 'Deployment checklist completed', btn); });
    });
    root.querySelectorAll('[data-dms-production-snapshot]').forEach(function (btn) {
      if (btn._dmsProductionSnapshotBound) return;
      btn._dmsProductionSnapshotBound = true;
      btn.setAttribute('data-dms-original-text', btn.textContent);
      btn.addEventListener('click', function () { runProductionAction('production-hardening/release-snapshot', 'Creating…', 'Release snapshot created', btn); });
    });
    loadProductionQa();

    function renderOcrRuntime(runtime) {
      runtime = runtime || {};
      var chip = root.querySelector('[data-dms-ocr-status-chip]');
      var box = root.querySelector('[data-dms-ocr-runtime]');
      var hint = root.querySelector('[data-dms-ocr-hint]');
      var ready = !!runtime.ocr_ready;
      if (chip) {
        chip.textContent = ready ? 'OCR ready' : (runtime.ocr_enabled ? 'OCR enabled — install Tesseract' : 'OCR disabled');
        chip.className = 'dms-chip' + (ready ? '' : ' dms-chip--muted');
      }
      if (box) {
        box.innerHTML = [
          storageKpi('OCR enabled', runtime.ocr_enabled ? 'Yes' : 'No', 'DMS_OCR_ENABLED'),
          storageKpi('Tesseract', runtime.tesseract_available ? 'Found' : 'Missing', runtime.tesseract_binary || 'Not detected'),
          storageKpi('pdftotext', runtime.pdftotext_available ? 'Found' : 'Optional', runtime.pdftotext_binary || 'Built-in PDF probe used'),
          storageKpi('PDF→image', runtime.pdf_rasterizer_available ? 'Found' : 'Optional', runtime.pdf_rasterizer_binary || 'Needed for scanned PDF OCR')
        ].join('');
      }
      if (hint) {
        hint.textContent = runtime.install_hint || 'Install Tesseract OCR for image/scanned-PDF text. Queue worker: php spark dms:queue-work --once';
      }
    }

    function loadOcrRuntime() {
      var timedOut = false;
      var timer = setTimeout(function () {
        timedOut = true;
        renderOcrRuntime({
          ocr_enabled: false,
          ocr_ready: false,
          install_hint: 'OCR status request timed out. Click Refresh status, or hard-refresh the browser (Ctrl+F5).'
        });
      }, 8000);
      apiFetch('settings/ocr-runtime').then(function (res) {
        if (timedOut) return;
        clearTimeout(timer);
        if (res && res.success) renderOcrRuntime((res.data && res.data.runtime) || {});
        else renderOcrRuntime({
          ocr_enabled: false,
          install_hint: (res && res.message) || 'Unable to load OCR status.'
        });
      }).catch(function (err) {
        if (timedOut) return;
        clearTimeout(timer);
        renderOcrRuntime({
          ocr_enabled: false,
          install_hint: (err && err.message) || 'Unable to load OCR status. Hard-refresh (Ctrl+F5) if this persists.'
        });
      });
    }

    root.querySelectorAll('[data-dms-ocr-refresh]').forEach(function (btn) {
      if (btn._dmsOcrRefreshBound) return;
      btn._dmsOcrRefreshBound = true;
      btn.addEventListener('click', loadOcrRuntime);
    });
    root.querySelectorAll('[data-dms-nav="processing-monitor"]').forEach(function (btn) {
      if (btn._dmsNavProcBound) return;
      btn._dmsNavProcBound = true;
      btn.addEventListener('click', function () {
        if (window.DMS && typeof window.DMS.loadPage === 'function') window.DMS.loadPage('processing-monitor');
      });
    });
    loadOcrRuntime();


    function renderPermissionMatrix(data) {
      var head = root.querySelector('[data-dms-permission-head]');
      var body = root.querySelector('[data-dms-permission-matrix]');
      var summary = root.querySelector('[data-dms-permission-summary]');
      if (!head || !body) return;
      var roles = (data && data.roles) || [];
      var actions = (data && data.actions) || [];
      var matrix = (data && data.matrix) || {};
      var stats = (data && data.stats) || {};
      if (summary) {
        summary.innerHTML = [
          ['Roles', stats.roles || roles.length || 0],
          ['Actions', stats.actions || actions.length || 0],
          ['Rules', stats.role_permissions || 0],
          ['Overrides', stats.user_overrides || 0],
          ['Denied 24h', stats.denied_24h || 0]
        ].map(function (item) {
          return '<div class="dms-kpi-card" style="min-height:auto;"><div class="dms-kpi-card-label">' + esc(item[0]) + '</div><div class="dms-kpi-card-value" style="font-size:20px;">' + esc(item[1]) + '</div></div>';
        }).join('');
      }
      head.innerHTML = '<tr><th style="position:sticky;left:0;background:var(--dms-surface);z-index:2;min-width:230px;">Permission</th>'
        + roles.map(function (r) { return '<th style="text-align:center;min-width:115px;">' + esc(r.role_name || r.role_key) + '</th>'; }).join('') + '</tr>';
      body.innerHTML = actions.map(function (a) {
        var key = a.permission_key || '';
        return '<tr><td style="position:sticky;left:0;background:var(--dms-surface);font-weight:600;z-index:1;">'
          + esc(a.action_label || key) + '<br><span style="font-size:10px;color:var(--dms-text-muted);">' + esc(key) + '</span></td>'
          + roles.map(function (r) {
            var role = r.role_key || '';
            var checked = matrix[role] && Number(matrix[role][key]) === 1;
            return '<td style="text-align:center;"><input type="checkbox" data-dms-permission-toggle data-role-key="' + esc(role) + '" data-permission-key="' + esc(key) + '" ' + (checked ? 'checked' : '') + '></td>';
          }).join('') + '</tr>';
      }).join('') || '<tr><td>No permission actions found. Import Step 13 SQL.</td></tr>';
      body.querySelectorAll('[data-dms-permission-toggle]').forEach(function (cb) {
        cb.addEventListener('change', function () {
          var payload = {
            role_key: cb.getAttribute('data-role-key'),
            permission_key: cb.getAttribute('data-permission-key'),
            is_allowed: cb.checked ? 1 : 0
          };
          apiFetch('permissions/save', { method: 'POST', body: JSON.stringify(payload) }).then(function (res) {
            if (res && res.success) toast('Permission updated', 'success');
            else toast((res && res.message) || 'Permission update failed', 'error');
          }).catch(function (err) { toast(err.message || 'Permission update failed', 'error'); });
        });
      });
    }

    function loadPermissionMatrix() {
      apiFetch('permissions/matrix').then(function (res) {
        if (res && res.success) renderPermissionMatrix(res.data || {});
      }).catch(function () { /* SQL may not be imported yet; keep demo matrix */ });
    }

    root.querySelectorAll('[data-dms-permission-refresh]').forEach(function (btn) {
      if (btn._dmsPermBound) return;
      btn._dmsPermBound = true;
      btn.addEventListener('click', loadPermissionMatrix);
    });
    loadPermissionMatrix();
  }

  var PAGE_INIT = {
    'dashboard': initDashboard,
    'document-library': initDocumentLibrary,
    'confidential-vault': function () {
      if (window.DMSVault && typeof window.DMSVault.refreshStatus === 'function') {
        window.DMSVault.refreshStatus();
      }
    },
    'my-documents': initMyDocuments,
    'folders-categories': initFoldersCategories,
    'shared-documents': initSharedDocuments,
    'audit-logs': initAuditLogs,
    'reports': initReports,
    'templates': initTemplates,
    'workflows': initWorkflows,
    'versions': initVersions,
    'archive': initArchiveTrash,
    'trash': initArchiveTrash,
    'expiry-retention': initExpiryRetention,
    'settings': initSettings
  };

  function runPageInit(slug) {
    refreshDocsRegistry().finally(function () {
      if (PAGE_INIT[slug]) PAGE_INIT[slug]();
    });
  }

  window.DMSPages.refreshCurrentPage = function () {
    var root = pageRoot();
    if (!root) return;
    var slug = root.getAttribute('data-dms-page');
    if (slug && PAGE_INIT[slug]) PAGE_INIT[slug]();
  };

  document.addEventListener('dms:page-loaded', function (e) {
    var slug = e.detail && e.detail.page;
    if (slug) runPageInit(slug);
  });

  if (document.getElementById('dmsPageContent')) {
    var initial = document.querySelector('[data-dms-page]');
    if (initial) runPageInit(initial.getAttribute('data-dms-page'));
  }
})(window, document);
