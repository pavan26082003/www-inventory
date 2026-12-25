<?php
$audit = isset($integrationAudit) && is_array($integrationAudit) ? $integrationAudit : array();
$csIgJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
$integrationsUrl = site_url('customer-support/integrations');
?>
<style>
.cs-ig-sub{font-family:Outfit,Inter,Segoe UI,sans-serif;color:var(--cs-text)}
.cs-ig-sub-head{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;margin-bottom:14px;flex-wrap:wrap}
.cs-ig-sub-head h1{margin:0;font-size:1.4rem;font-weight:700;letter-spacing:-.02em}
.cs-ig-sub-head p{margin:6px 0 0;color:var(--cs-text-muted);font-size:.9rem;line-height:1.45;max-width:40rem}
.cs-ig-sub-back{display:inline-flex;align-items:center;gap:8px;padding:9px 14px;border-radius:10px;border:1px solid #e2e8f0;background:var(--cs-surface);color:var(--cs-text);text-decoration:none;font-size:.84rem;font-weight:600}
.cs-ig-sub-back:hover{background:#f8fafc;border-color:#cbd5e1}
.cs-ig-sub-card{background:var(--cs-surface);border:1px solid #e8edf5;border-radius:14px;padding:16px;margin-bottom:14px;box-shadow:0 1px 2px rgba(15,23,42,.04)}
.cs-ig-sub-card h2{margin:0 0 6px;font-size:1.05rem}
.cs-ig-sub-muted{color:var(--cs-text-muted);font-size:.86rem;line-height:1.45;margin:0 0 14px}
.cs-ig-sub-filters{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:14px;align-items:center}
.cs-ig-sub-filters input,.cs-ig-sub-filters select{padding:8px 10px;border:1px solid #e2e8f0;border-radius:9px;background:var(--cs-surface);color:var(--cs-text);font:inherit;font-size:.84rem}
.cs-ig-sub-filters input[type="search"]{min-width:220px;flex:1}
.cs-ig-sub-table{width:100%;border-collapse:collapse;min-width:640px}
.cs-ig-sub-table th,.cs-ig-sub-table td{padding:10px 8px;border-bottom:1px solid #f1f5f9;text-align:left;font-size:.86rem;vertical-align:top}
.cs-ig-sub-table th{font-size:.72rem;text-transform:uppercase;letter-spacing:.04em;color:var(--cs-text-muted);font-weight:700}
.cs-ig-sub-empty{padding:24px;text-align:center;color:var(--cs-text-muted)}
.cs-ig-sub-pager{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:12px;flex-wrap:wrap;font-size:.82rem;color:var(--cs-text-muted)}
.cs-ig-sub-pager button{padding:7px 12px;border-radius:8px;border:1px solid #e2e8f0;background:var(--cs-surface);font:inherit;font-size:.8rem;font-weight:600;cursor:pointer;color:var(--cs-text)}
.cs-ig-sub-pager button:disabled{opacity:.45;cursor:not-allowed}
.cs-ig-status-ok{color:#166534;font-weight:600}
.cs-ig-status-bad{color:#991b1b;font-weight:600}
html.cs-theme-dark .cs-ig-sub-card,body.cs-theme-dark .cs-ig-sub-card{border-color:rgba(148,163,184,.22);box-shadow:none}
html.cs-theme-dark .cs-ig-sub-back,body.cs-theme-dark .cs-ig-sub-back{border-color:rgba(148,163,184,.28)}
html.cs-theme-dark .cs-ig-sub-back:hover,body.cs-theme-dark .cs-ig-sub-back:hover{background:rgba(148,163,184,.08)}
html.cs-theme-dark .cs-ig-sub-table th,html.cs-theme-dark .cs-ig-sub-table td,body.cs-theme-dark .cs-ig-sub-table th,body.cs-theme-dark .cs-ig-sub-table td{border-bottom-color:rgba(148,163,184,.14)}
</style>

<div class="cs-ig-sub" id="csIgReqPage" data-json="<?= esc($csIgJson) ?>">
  <div class="cs-ig-sub-head">
    <div>
      <h1>Recent API Requests</h1>
      <p>Historical Customer Support integration API activity for this workspace, including success and failure outcomes.</p>
    </div>
    <a class="cs-ig-sub-back" href="<?= esc($integrationsUrl) ?>">← Back to Integrations</a>
  </div>

  <div class="cs-ig-sub-card" id="csIgAuditCard">
    <h2>Request History</h2>
    <p class="cs-ig-sub-muted">Module-level and integration request logs from the existing audit trail. Integration-specific logs are also available from each integration’s Details → Logs tab.</p>

    <div class="cs-ig-sub-filters">
      <input type="search" id="csIgReqSearch" placeholder="Search module, actor, action, ticket…" aria-label="Search requests">
      <select id="csIgReqStatus" aria-label="Filter by status">
        <option value="">All statuses</option>
        <option value="2xx">Success (2xx)</option>
        <option value="4xx">Client error (4xx)</option>
        <option value="5xx">Server error (5xx)</option>
        <option value="401">401</option>
        <option value="403">403</option>
        <option value="404">404</option>
        <option value="other">Other</option>
      </select>
      <input type="date" id="csIgReqFrom" aria-label="From date">
      <input type="date" id="csIgReqTo" aria-label="To date">
    </div>

    <div style="overflow:auto">
      <table class="cs-ig-sub-table">
        <thead>
          <tr>
            <th>When</th>
            <th>Module</th>
            <th>Actor</th>
            <th>Action</th>
            <th>Status</th>
            <th>Ticket</th>
          </tr>
        </thead>
        <tbody id="csIgAudit">
          <?php if ($csIgJson !== ''): ?>
            <tr><td colspan="6">Loading…</td></tr>
          <?php elseif (empty($audit)): ?>
            <tr><td colspan="6" class="cs-ig-sub-empty">No API requests have been recorded yet.</td></tr>
          <?php else: foreach ($audit as $row): ?>
            <tr>
              <td><?= esc(isset($row['created_at']) ? $row['created_at'] : '') ?></td>
              <td><?= esc(isset($row['module_code']) ? $row['module_code'] : '') ?></td>
              <td><?= esc(isset($row['actor_type']) ? $row['actor_type'] : '') ?> <?= esc(isset($row['actor_factor_user_id']) ? $row['actor_factor_user_id'] : '') ?></td>
              <td><?= esc(isset($row['action']) ? $row['action'] : '') ?></td>
              <td><?= esc(isset($row['http_status']) ? $row['http_status'] : '') ?></td>
              <td><?= esc(isset($row['ticket_number']) ? $row['ticket_number'] : '') ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <div class="cs-ig-sub-pager">
      <span id="csIgReqMeta">—</span>
      <div>
        <button type="button" id="csIgReqPrev" disabled>Previous</button>
        <button type="button" id="csIgReqNext" disabled>Next</button>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  var root = document.getElementById('csIgReqPage');
  if (!root) return;

  var state = {
    rows: <?= json_encode(array_values($audit)) ?>,
    page: 1,
    pageSize: 25
  };

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]);
    });
  }

  function statusClass(code) {
    var n = parseInt(code, 10);
    if (n >= 200 && n < 400) return 'cs-ig-status-ok';
    if (n >= 400) return 'cs-ig-status-bad';
    return '';
  }

  function matches(row) {
    var q = (document.getElementById('csIgReqSearch').value || '').toLowerCase().trim();
    var status = document.getElementById('csIgReqStatus').value || '';
    var from = document.getElementById('csIgReqFrom').value || '';
    var to = document.getElementById('csIgReqTo').value || '';
    var http = parseInt(row.http_status, 10) || 0;
    var when = String(row.created_at || '');

    if (q) {
      var hay = [row.module_code, row.actor_type, row.actor_factor_user_id, row.action, row.ticket_number, row.endpoint, row.http_status]
        .join(' ').toLowerCase();
      if (hay.indexOf(q) === -1) return false;
    }
    if (status === '2xx' && !(http >= 200 && http < 300)) return false;
    if (status === '4xx' && !(http >= 400 && http < 500)) return false;
    if (status === '5xx' && !(http >= 500 && http < 600)) return false;
    if (status === '401' && http !== 401) return false;
    if (status === '403' && http !== 403) return false;
    if (status === '404' && http !== 404) return false;
    if (status === 'other' && http >= 200 && http < 600) return false;
    if (from && when.slice(0, 10) < from) return false;
    if (to && when.slice(0, 10) > to) return false;
    return true;
  }

  function filtered() {
    return (state.rows || []).filter(matches);
  }

  function render() {
    var all = filtered();
    var pages = Math.max(1, Math.ceil(all.length / state.pageSize));
    if (state.page > pages) state.page = pages;
    if (state.page < 1) state.page = 1;
    var start = (state.page - 1) * state.pageSize;
    var slice = all.slice(start, start + state.pageSize);
    var host = document.getElementById('csIgAudit');
    if (!host) return;

    if (!slice.length) {
      host.innerHTML = '<tr><td colspan="6" class="cs-ig-sub-empty">No API requests match the current filters.</td></tr>';
    } else {
      host.innerHTML = slice.map(function (row) {
        return '<tr><td>' + esc(row.created_at || '') + '</td><td>' + esc(row.module_code || '') +
          '</td><td>' + esc(row.actor_type || '') + ' ' + esc(row.actor_factor_user_id || '') +
          '</td><td>' + esc(row.action || '') + '</td><td class="' + statusClass(row.http_status) + '">' +
          esc(row.http_status || '') + '</td><td>' + esc(row.ticket_number || '') + '</td></tr>';
      }).join('');
    }

    var meta = document.getElementById('csIgReqMeta');
    if (meta) {
      meta.textContent = all.length
        ? ('Showing ' + (start + 1) + '–' + Math.min(start + state.pageSize, all.length) + ' of ' + all.length)
        : 'No records';
    }
    document.getElementById('csIgReqPrev').disabled = state.page <= 1;
    document.getElementById('csIgReqNext').disabled = state.page >= pages;
  }

  ['csIgReqSearch', 'csIgReqStatus', 'csIgReqFrom', 'csIgReqTo'].forEach(function (id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.addEventListener('input', function () { state.page = 1; render(); });
    el.addEventListener('change', function () { state.page = 1; render(); });
  });
  document.getElementById('csIgReqPrev').addEventListener('click', function () {
    state.page -= 1;
    render();
  });
  document.getElementById('csIgReqNext').addEventListener('click', function () {
    state.page += 1;
    render();
  });

  var endpoint = root.getAttribute('data-json');
  if (endpoint) {
    fetch(endpoint, {credentials:'same-origin', headers:{'Accept':'application/json'}})
      .then(function (r) { return r.json(); })
      .then(function (json) {
        if (!json || !json.success || !json.data) return;
        state.rows = json.data.audit || [];
        state.page = 1;
        render();
      })
      .catch(function () { render(); });
  } else {
    render();
  }
})();
</script>
