<?php
$dmsUi = isset($dms_ui) && $dms_ui instanceof \App\Services\Dms\DmsUiDataService
    ? $dms_ui
    : new \App\Services\Dms\DmsUiDataService();
$demo = isset($demo) && is_array($demo) ? $demo : $dmsUi->emptyPageData();
?>
<?php

?>
<section class="dms-page" data-dms-page="processing-monitor">
<?= $dmsUi->pageHeader('Governance', 'Processing Monitor', 'Background validation, malware scanning, OCR, metadata review, and search indexing for stored documents.', ''); ?>

<div class="dms-kpi-grid" data-dms-processing-stats>
  <div class="dms-kpi-card"><div class="dms-kpi-card-label">Pending</div><div class="dms-kpi-card-value" data-stat="pending">—</div></div>
  <div class="dms-kpi-card"><div class="dms-kpi-card-label">Running</div><div class="dms-kpi-card-value" data-stat="running">—</div></div>
  <div class="dms-kpi-card"><div class="dms-kpi-card-label">Failed</div><div class="dms-kpi-card-value" data-stat="failed">—</div></div>
  <div class="dms-kpi-card"><div class="dms-kpi-card-label">Quarantine</div><div class="dms-kpi-card-value" data-stat="quarantined">—</div></div>
  <div class="dms-kpi-card"><div class="dms-kpi-card-label">OCR Review</div><div class="dms-kpi-card-value" data-stat="ocr_review">—</div></div>
  <div class="dms-kpi-card"><div class="dms-kpi-card-label">Duplicates</div><div class="dms-kpi-card-value" data-stat="duplicate_pending">—</div></div>
</div>

<div class="dms-section-card">
  <div class="dms-section-card-head">
    <div>
      <h3 class="dms-section-card-title">Jobs &amp; reviews</h3>
      <p class="dms-section-card-desc">Safe status only — no paths, stack traces, or command output.</p>
    </div>
    <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-processing-refresh>Refresh</button>
  </div>
  <div class="dms-section-card-body">
    <div class="dms-drawer-tabs" data-dms-processing-tabs style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:12px;">
      <?php
      $tabs = array(
        'queue' => 'Queue',
        'running' => 'Running',
        'review_required' => 'Review Required',
        'completed' => 'Completed',
        'failed' => 'Failed',
        'retrying' => 'Retrying',
        'quarantine' => 'Quarantine',
        'duplicate_review' => 'Duplicate Review',
        'ocr_review' => 'OCR Review',
        'metadata_review' => 'Metadata Review',
      );
      foreach ($tabs as $key => $label): ?>
        <button type="button" class="dms-btn dms-btn-sm dms-btn-ghost<?= $key === 'queue' ? ' is-active' : ''; ?>" data-dms-processing-tab="<?= $dmsUi->escape($key); ?>"><?= $dmsUi->escape($label); ?></button>
      <?php endforeach; ?>
    </div>
    <div class="dms-grid-2" style="margin-bottom:12px;gap:8px;">
      <div>
        <label class="dms-label">Job type</label>
        <input type="text" class="dms-input" data-dms-processing-filter="job_type" placeholder="malware_scan, ocr, …">
      </div>
      <div>
        <label class="dms-label">Document ID</label>
        <input type="number" class="dms-input" data-dms-processing-filter="document_id" placeholder="Optional">
      </div>
      <div>
        <label class="dms-label">From</label>
        <input type="date" class="dms-input" data-dms-processing-filter="date_from">
      </div>
      <div>
        <label class="dms-label">To</label>
        <input type="date" class="dms-input" data-dms-processing-filter="date_to">
      </div>
    </div>
    <div class="dms-table-wrap">
      <table class="dms-table dms-table-stack">
        <thead>
          <tr>
            <th>ID</th>
            <th>Type / Field</th>
            <th>Document</th>
            <th>Status</th>
            <th>Safe message</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody data-dms-processing-tbody>
          <tr><td colspan="6" class="dms-empty-hint">Loading…</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>
</section>
<script>
(function () {
  function api(path, opts) {
    return (window.DMS && window.DMS.apiFetch) ? window.DMS.apiFetch(path, opts) : Promise.reject(new Error('API unavailable'));
  }
  function toast(m, t) {
    if (window.DMS && window.DMS.showToast) window.DMS.showToast(m, t || 'info');
  }
  function esc(s) {
    return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
  }
  var state = { tab: 'queue' };

  function filters() {
    var out = { tab: state.tab };
    document.querySelectorAll('[data-dms-processing-filter]').forEach(function (el) {
      var k = el.getAttribute('data-dms-processing-filter');
      var v = String(el.value || '').trim();
      if (v) out[k] = v;
    });
    return out;
  }

  function query(obj) {
    return Object.keys(obj).map(function (k) {
      return encodeURIComponent(k) + '=' + encodeURIComponent(obj[k]);
    }).join('&');
  }

  function renderStats(stats) {
    stats = stats || {};
    document.querySelectorAll('[data-stat]').forEach(function (el) {
      var k = el.getAttribute('data-stat');
      el.textContent = (stats[k] != null) ? String(stats[k]) : '0';
    });
  }

  function rowActions(item, tab) {
    var html = '';
    var id = item.id || item.document_id || '';
    if (tab === 'failed' || tab === 'retrying' || tab === 'queue') {
      if (item.id) {
        html += '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-act="retry" data-id="' + esc(item.id) + '">Retry</button> ';
        html += '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-act="cancel" data-id="' + esc(item.id) + '">Cancel</button> ';
      }
    }
    if (tab === 'quarantine' && item.id) {
      html += '<button type="button" class="dms-btn dms-btn-sm dms-btn-primary" data-act="release" data-doc="' + esc(item.id) + '">Rescan / Release</button> ';
    }
    if (item.document_id) {
      html += '<button type="button" class="dms-btn dms-btn-sm dms-btn-ghost" data-dms-goto="document-library" data-doc-id="' + esc(item.document_id) + '">Open</button>';
    }
    return html || '—';
  }

  function renderRows(items, tab) {
    var body = document.querySelector('[data-dms-processing-tbody]');
    if (!body) return;
    items = Array.isArray(items) ? items : [];
    if (!items.length) {
      body.innerHTML = '<tr><td colspan="6" class="dms-empty-hint">No items for this tab.</td></tr>';
      return;
    }
    body.innerHTML = items.map(function (item) {
      var type = item.job_type || item.field_key || item.provider_name || item.scan_status || '—';
      var doc = item.document_id || item.id || '—';
      var status = item.status || item.decision_status || item.quarantine_status || item.processing_status || '—';
      var msg = item.safe_error_message || item.safe_message || item.notes || item.suggested_value || '';
      var rid = item.id || '';
      return '<tr>'
        + '<td data-label="ID">' + esc(rid) + '</td>'
        + '<td data-label="Type">' + esc(type) + '</td>'
        + '<td data-label="Document">' + esc(doc) + '</td>'
        + '<td data-label="Status">' + esc(status) + '</td>'
        + '<td data-label="Message">' + esc(msg) + '</td>'
        + '<td data-label="Actions">' + rowActions(item, tab) + '</td>'
        + '</tr>';
    }).join('');
  }

  function load() {
    var q = filters();
    api('processing-monitor/data?' + query(q)).then(function (res) {
      if (!(res && res.success && res.data)) throw new Error((res && res.message) || 'Load failed');
      renderStats(res.data.stats || {});
      renderRows(res.data.items || [], state.tab);
    }).catch(function (err) {
      toast((err && err.message) || 'Unable to load processing monitor', 'error');
    });
  }

  document.addEventListener('click', function (e) {
    var tabBtn = e.target.closest('[data-dms-processing-tab]');
    if (tabBtn) {
      state.tab = tabBtn.getAttribute('data-dms-processing-tab') || 'queue';
      document.querySelectorAll('[data-dms-processing-tab]').forEach(function (b) {
        b.classList.toggle('is-active', b === tabBtn);
      });
      load();
      return;
    }
    if (e.target.closest('[data-dms-processing-refresh]')) {
      load();
      return;
    }
    var act = e.target.closest('[data-act]');
    if (!act) return;
    var action = act.getAttribute('data-act');
    if (action === 'retry') {
      api('processing-monitor/retry', { method: 'POST', body: { job_id: act.getAttribute('data-id') } })
        .then(function (r) { toast((r && r.message) || 'Retried', r && r.success ? 'success' : 'error'); load(); });
    } else if (action === 'cancel') {
      api('processing-monitor/cancel', { method: 'POST', body: { job_id: act.getAttribute('data-id') } })
        .then(function (r) { toast((r && r.message) || 'Cancelled', r && r.success ? 'success' : 'error'); load(); });
    } else if (action === 'release') {
      api('processing-monitor/release-quarantine', { method: 'POST', body: { document_id: act.getAttribute('data-doc') } })
        .then(function (r) { toast((r && r.message) || 'Queued', r && r.success ? 'success' : 'error'); load(); });
    }
  });

  if (document.querySelector('[data-dms-page="processing-monitor"]')) load();
  document.addEventListener('dms:page-loaded', function (ev) {
    if (ev && ev.detail && ev.detail.page === 'processing-monitor') load();
  });
})();
</script>
