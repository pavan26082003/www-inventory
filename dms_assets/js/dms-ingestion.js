/* DMS Step 10 — Email / Scanner / API ingestion UI wiring */
(function (window, document) {
  'use strict';

  function toast(msg, type) {
    if (window.DMS && window.DMS.showToast) window.DMS.showToast(msg, type || 'info');
  }

  function apiFetch(path, opts) {
    if (!window.DMS || !window.DMS.apiFetch) return Promise.reject(new Error('DMS API unavailable'));
    return window.DMS.apiFetch(path, opts || {});
  }

  function esc(s) {
    return String(s == null ? '' : s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function chipClass(status) {
    status = String(status || '').toLowerCase();
    if (status.indexOf('created') !== -1 || status === 'completed' || status === 'active') return 'dms-chip--approved';
    if (status.indexOf('fail') !== -1 || status.indexOf('error') !== -1) return 'dms-chip--rejected';
    if (status.indexOf('review') !== -1 || status.indexOf('queued') !== -1 || status.indexOf('processing') !== -1) return 'dms-chip--pending';
    return 'dms-chip--muted';
  }

  function renderStats(root, stats) {
    stats = stats || {};
    root.querySelectorAll('[data-dms-ingestion-stat]').forEach(function (el) {
      var key = el.getAttribute('data-dms-ingestion-stat');
      el.textContent = String(stats[key] == null ? 0 : stats[key]);
    });
  }

  function renderChannels(root, channels) {
    var target = root.querySelector('[data-dms-ingestion-channels]');
    if (!target) return;
    if (!channels || !channels.length) {
      target.innerHTML = '<div class="dms-empty-state" style="padding:18px;"><div class="dms-empty-state-title">No channels configured</div><p class="dms-empty-state-text">Import the Step 10 SQL file into dms_db.</p></div>';
      return;
    }
    target.innerHTML = channels.map(function (ch) {
      var enabled = parseInt(ch.is_enabled || 0, 10) === 1;
      var status = enabled ? (ch.status || 'active') : 'disabled';
      var key = ch.channel_key || '';
      var last = ch.last_run_at || 'Not run yet';
      return '<div class="dms-section-card" style="margin-bottom:10px;border-radius:8px;">'
        + '<div class="dms-section-card-body" style="padding:12px;">'
        + '<div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;">'
        + '<div><strong style="font-size:13px;">' + esc(ch.channel_name || key) + '</strong>'
        + '<p class="dms-text-muted-sm" style="margin:3px 0 0;">' + esc(ch.description || ch.channel_type || '') + '</p>'
        + '<div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:8px;">'
        + '<span class="dms-chip">' + esc(ch.channel_type || 'api') + '</span>'
        + '<span class="dms-chip ' + chipClass(status) + '">' + esc(status) + '</span>'
        + '<span class="dms-chip dms-chip--muted">Last: ' + esc(last) + '</span>'
        + '</div></div>'
        + '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-dms-ingestion-run="' + esc(key) + '"' + (!enabled ? ' disabled' : '') + '>Run</button>'
        + '</div></div></div>';
    }).join('');
  }

  function renderItems(root, items) {
    var tbody = root.querySelector('[data-dms-ingestion-items]');
    if (!tbody) return;
    if (!items || !items.length) {
      tbody.innerHTML = '<tr><td colspan="6">No ingestion items yet.</td></tr>';
      return;
    }
    tbody.innerHTML = items.map(function (item) {
      var erp = [item.module_name, item.record_type, item.record_no].filter(Boolean).join(' · ') || '—';
      var title = item.document_title || item.original_file_name || item.source_subject || 'Incoming document';
      var status = item.item_status || 'pending_review';
      var canRetry = status === 'failed' || status === 'queued' || status === 'needs_mapping';
      return '<tr data-dms-ingestion-item-id="' + esc(item.id || '') + '">'
        + '<td data-label="Source"><strong>' + esc(item.channel_key || item.source_type || '—') + '</strong><br><span class="dms-text-muted-sm">' + esc(item.source_sender || item.source_reference || '') + '</span></td>'
        + '<td data-label="Document"><strong>' + esc(title) + '</strong><br><span class="dms-text-muted-sm">' + esc(item.original_file_name || '') + '</span></td>'
        + '<td data-label="ERP record">' + esc(erp) + '</td>'
        + '<td data-label="Status"><span class="dms-chip ' + chipClass(status) + '">' + esc(status) + '</span></td>'
        + '<td data-label="Confidence">' + esc(item.confidence_score || '—') + '</td>'
        + '<td data-label="Action">' + (canRetry ? '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-ingestion-retry="' + esc(item.id || '') + '">Review again</button>' : (item.document_id ? '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-action="preview" data-doc-id="' + esc(item.document_id) + '">Open</button>' : '—')) + '</td>'
        + '</tr>';
    }).join('');
  }

  function load(root) {
    apiFetch('ingestion/data').then(function (res) {
      if (!res || !res.success || !res.data) throw new Error((res && res.message) || 'Unable to load ingestion data');
      renderStats(root, res.data.stats || {});
      renderChannels(root, res.data.channels || []);
      renderItems(root, res.data.recent_items || []);
    }).catch(function (err) {
      toast(err.message || 'Unable to load ingestion data', 'error');
    });
  }

  function collectApiTesterPayload(root) {
    var payload = { channel_key: 'api_upload', source_system: 'DMS UI Tester' };
    root.querySelectorAll('[data-dms-api-ingest]').forEach(function (el) {
      var key = el.getAttribute('data-dms-api-ingest');
      if (!key) return;
      if (el.type === 'checkbox') payload[key] = el.checked ? '1' : '0';
      else payload[key] = el.value || '';
    });
    return payload;
  }

  function initIngestion(root) {
    if (!root) return;
    var hasIngestionUi = root.querySelector('[data-dms-ingestion-channels]') || root.querySelector('[data-dms-api-ingest-submit]');
    if (!hasIngestionUi) return;
    load(root);

    root.addEventListener('click', function (e) {
      var refresh = e.target.closest('[data-dms-ingestion-refresh]');
      if (refresh) {
        e.preventDefault();
        load(root);
        return;
      }

      var run = e.target.closest('[data-dms-ingestion-run]');
      if (run) {
        e.preventDefault();
        var channelKey = run.getAttribute('data-dms-ingestion-run');
        run.disabled = true;
        run.textContent = 'Running…';
        apiFetch('ingestion/run', { method: 'POST', body: { channel_key: channelKey } })
          .then(function (res) {
            if (!res || !res.success) throw new Error((res && res.message) || 'Channel run failed');
            toast((res.data && res.data.message) || 'Channel run completed', 'success');
            load(root);
          })
          .catch(function (err) { toast(err.message || 'Channel run failed', 'error'); })
          .finally(function () { run.disabled = false; run.textContent = 'Run'; });
        return;
      }

      var retry = e.target.closest('[data-dms-ingestion-retry]');
      if (retry) {
        e.preventDefault();
        apiFetch('ingestion/retry-item', { method: 'POST', body: { item_id: retry.getAttribute('data-dms-ingestion-retry') } })
          .then(function (res) {
            if (!res || !res.success) throw new Error((res && res.message) || 'Retry failed');
            toast((res.data && res.data.message) || 'Item returned to review queue', 'success');
            load(root);
          })
          .catch(function (err) { toast(err.message || 'Retry failed', 'error'); });
        return;
      }

      var tester = e.target.closest('[data-dms-api-ingest-submit]');
      if (tester) {
        e.preventDefault();
        var result = root.querySelector('[data-dms-api-ingest-result]');
        tester.disabled = true;
        tester.textContent = 'Sending…';
        apiFetch('ingestion/api/document', { method: 'POST', body: collectApiTesterPayload(root) })
          .then(function (res) {
            if (!res || !res.success) throw new Error((res && res.message) || 'API intake failed');
            if (result) {
              result.hidden = false;
              result.textContent = JSON.stringify(res.data || res, null, 2);
            }
            toast((res.data && res.data.message) || 'API document ingested', 'success');
            load(root);
          })
          .catch(function (err) {
            if (result) {
              result.hidden = false;
              result.textContent = err.message || 'API intake failed';
            }
            toast(err.message || 'API intake failed', 'error');
          })
          .finally(function () { tester.disabled = false; tester.textContent = 'Test API intake'; });
      }
    });
  }

  function initPage() {
    var root = document.getElementById('dmsPageContent') || document;
    initIngestion(root);
  }

  document.addEventListener('dms:page-loaded', initPage);
  if (document.readyState !== 'loading') initPage();
  else document.addEventListener('DOMContentLoaded', initPage);
})(window, document);
