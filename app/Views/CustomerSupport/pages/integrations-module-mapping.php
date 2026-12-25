<?php
$modules = isset($integrationModules) && is_array($integrationModules) ? $integrationModules : array();
$products = isset($integrationProducts) && is_array($integrationProducts) ? $integrationProducts : array();
$mappings = isset($integrationMappings) && is_array($integrationMappings) ? $integrationMappings : array();
$moduleSummary = isset($integrationModuleSummary) && is_array($integrationModuleSummary) ? $integrationModuleSummary : array();
$csIgJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
$authorization = isset($authorization) && is_array($authorization) ? $authorization : array();
$authorizationPermissions = isset($authorization['permissions']) && is_array($authorization['permissions'])
    ? $authorization['permissions']
    : array('__all__' => true);
$authorizationAll = !empty($authorization['compatibility_mode']) || !empty($authorizationPermissions['__all__']);
$canManage = $csIgJson !== ''
    ? ($authorizationAll || !empty($authorizationPermissions['integration.manage']))
    : !empty($canManageIntegrations);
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
.cs-ig-sub-table{width:100%;border-collapse:collapse}
.cs-ig-sub-table th,.cs-ig-sub-table td{padding:10px 8px;border-bottom:1px solid #f1f5f9;text-align:left;font-size:.86rem;vertical-align:top}
.cs-ig-sub-table th{font-size:.72rem;text-transform:uppercase;letter-spacing:.04em;color:var(--cs-text-muted);font-weight:700}
.cs-ig-sub-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;align-items:end;margin-top:14px}
.cs-ig-sub-form label{display:block;font-size:.78rem;color:var(--cs-text-muted);margin-bottom:4px;font-weight:600}
.cs-ig-sub-form input,.cs-ig-sub-form select{width:100%;padding:9px 10px;border:1px solid #e2e8f0;border-radius:9px;background:var(--cs-surface);color:var(--cs-text);font:inherit}
.cs-ig-sub-btn{display:inline-flex;align-items:center;justify-content:center;padding:9px 14px;border-radius:10px;border:1px solid transparent;background:#3b82f6;color:#fff;font:inherit;font-size:.84rem;font-weight:600;cursor:pointer}
.cs-ig-sub-btn:hover{filter:brightness(.96)}
.cs-ig-sub-mini{padding:6px 10px;border-radius:8px;border:1px solid #e2e8f0;background:#fff;font:inherit;font-size:.76rem;font-weight:600;cursor:pointer;color:var(--cs-text)}
html.cs-theme-dark .cs-ig-sub-card,body.cs-theme-dark .cs-ig-sub-card{border-color:rgba(148,163,184,.22);box-shadow:none}
html.cs-theme-dark .cs-ig-sub-back,body.cs-theme-dark .cs-ig-sub-back{border-color:rgba(148,163,184,.28)}
html.cs-theme-dark .cs-ig-sub-back:hover,body.cs-theme-dark .cs-ig-sub-back:hover{background:rgba(148,163,184,.08)}
html.cs-theme-dark .cs-ig-sub-table th,html.cs-theme-dark .cs-ig-sub-table td,body.cs-theme-dark .cs-ig-sub-table th,body.cs-theme-dark .cs-ig-sub-table td{border-bottom-color:rgba(148,163,184,.14)}
</style>

<div class="cs-ig-sub" id="csIgMapPage"
     data-json="<?= esc($csIgJson) ?>"
     data-csrf-name="<?= esc(csrf_token()) ?>"
     data-csrf="<?= esc(csrf_hash()) ?>"
     data-disable-base="<?= esc(site_url('customer-support/integrations/product-mappings')) ?>">
  <div class="cs-ig-sub-head">
    <div>
      <h1>E-Factor Module Mapping</h1>
      <p>Map catalog modules (HRMS, Finance, CRM, and others) to Customer Support products for compatibility with legacy module API clients.</p>
    </div>
    <a class="cs-ig-sub-back" href="<?= esc($integrationsUrl) ?>">← Back to Integrations</a>
  </div>

  <div class="cs-ig-sub-card">
    <h2>Module / Credential / Product Mapping</h2>
    <p class="cs-ig-sub-muted">Credential status is separate from product mapping. Registered company applications bind products on the integration itself.</p>
    <div style="overflow:auto">
      <table class="cs-ig-sub-table">
        <thead>
          <tr>
            <th>Module</th>
            <th>Credential</th>
            <th>Product Mapping</th>
          </tr>
        </thead>
        <tbody id="csIgSummary">
          <?php if ($csIgJson !== ''): ?>
            <tr><td colspan="3">Loading…</td></tr>
          <?php elseif (empty($moduleSummary)): ?>
            <tr><td colspan="3">No catalog modules are registered.</td></tr>
          <?php else: foreach ($moduleSummary as $row): ?>
            <tr>
              <td><?= esc($row['module_code']) ?></td>
              <td><?= esc($row['credential']) ?></td>
              <td><?= esc($row['mapping']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

    <?php if ($canManage): ?>
    <form class="cs-ig-sub-form" method="post" action="<?= esc(site_url('customer-support/integrations/product-mappings')) ?>">
      <?= csrf_field() ?>
      <div>
        <label for="csMapModule">Module</label>
        <select id="csMapModule" name="module_code" required>
          <?php foreach ($modules as $code => $meta): ?>
            <option value="<?= esc($code) ?>"><?= esc($code) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="csMapRecord">Record Type</label>
        <input id="csMapRecord" name="record_type" placeholder="Blank for module default">
      </div>
      <div>
        <label for="csMapProduct">Product</label>
        <select id="csMapProduct" name="product_id" required>
          <option value="">Choose a product</option>
          <?php foreach ($products as $product): ?>
            <option value="<?= (int) $product['id'] ?>"><?= esc($product['product_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <button type="submit" class="cs-ig-sub-btn">Save Mapping</button>
      </div>
    </form>
    <?php endif; ?>

    <div style="overflow:auto;margin-top:16px">
      <table class="cs-ig-sub-table">
        <thead>
          <tr>
            <th>Module</th>
            <th>Record Type</th>
            <th>Mapped Product</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody id="csIgMappings">
          <?php if ($csIgJson !== ''): ?>
            <tr><td colspan="5">Loading…</td></tr>
          <?php elseif (empty($mappings)): ?>
            <tr><td colspan="5">No product mappings yet.</td></tr>
          <?php else: foreach ($mappings as $mapping): ?>
            <?php
            $recordLabel = isset($mapping['record_type']) && $mapping['record_type'] !== ''
                ? $mapping['record_type']
                : 'Module default';
            $active = isset($mapping['status']) && $mapping['status'] === 'Active' && empty($mapping['deleted_at']);
            ?>
            <tr>
              <td><?= esc(isset($mapping['module_code']) ? $mapping['module_code'] : '') ?></td>
              <td><?= esc($recordLabel) ?></td>
              <td><?= esc(isset($mapping['product_name']) && $mapping['product_name'] !== '' ? $mapping['product_name'] : 'Unavailable') ?></td>
              <td><?= esc($active ? 'Active' : 'Disabled') ?></td>
              <td>
                <?php if ($canManage && $active): ?>
                  <form method="post" action="<?= esc(site_url('customer-support/integrations/product-mappings/' . (int) $mapping['id'] . '/disable')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="cs-ig-sub-mini">Disable</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
(function () {
  var root = document.getElementById('csIgMapPage');
  if (!root) return;
  var endpoint = root.getAttribute('data-json');
  if (!endpoint) return;

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]);
    });
  }

  fetch(endpoint, {credentials:'same-origin', headers:{'Accept':'application/json'}})
    .then(function (r) { return r.json(); })
    .then(function (json) {
      if (!json || !json.success || !json.data) return;
      var data = json.data;
      var summary = data.module_summary || [];
      var mappings = data.mappings || [];
      var canManage = !!data.can_manage;
      var summaryHost = document.getElementById('csIgSummary');
      var mapHost = document.getElementById('csIgMappings');
      if (summaryHost) {
        summaryHost.innerHTML = summary.length
          ? summary.map(function (row) {
              return '<tr><td>' + esc(row.module_code) + '</td><td>' + esc(row.credential) + '</td><td>' + esc(row.mapping) + '</td></tr>';
            }).join('')
          : '<tr><td colspan="3">No catalog modules are registered.</td></tr>';
      }
      if (mapHost) {
        mapHost.innerHTML = mappings.length
          ? mappings.map(function (m) {
              var record = m.record_type ? m.record_type : 'Module default';
              var active = m.status === 'Active' && !m.deleted_at;
              var action = '';
              if (canManage && active) {
                action = '<form method="post" action="' + esc(root.getAttribute('data-disable-base')) + '/' + encodeURIComponent(m.id) + '/disable">' +
                  '<input type="hidden" name="' + esc(root.getAttribute('data-csrf-name')) + '" value="' + esc(root.getAttribute('data-csrf')) + '">' +
                  '<button type="submit" class="cs-ig-sub-mini">Disable</button></form>';
              }
              return '<tr><td>' + esc(m.module_code || '') + '</td><td>' + esc(record) + '</td><td>' +
                esc(m.product_name || 'Unavailable') + '</td><td>' + (active ? 'Active' : 'Disabled') +
                '</td><td>' + action + '</td></tr>';
            }).join('')
          : '<tr><td colspan="5">No product mappings yet.</td></tr>';
      }
      var moduleSel = document.getElementById('csMapModule');
      if (moduleSel && data.modules && typeof data.modules === 'object') {
        var currentModule = moduleSel.value;
        var moduleOpts = Object.keys(data.modules).map(function (code) {
          return '<option value="' + esc(code) + '">' + esc(code) + '</option>';
        }).join('');
        if (moduleOpts) {
          moduleSel.innerHTML = moduleOpts;
          if (currentModule) {
            moduleSel.value = currentModule;
          }
        }
      }
      var productSel = document.getElementById('csMapProduct');
      if (productSel && Array.isArray(data.products)) {
        var current = productSel.value;
        productSel.innerHTML = '<option value="">Choose a product</option>' + data.products.map(function (p) {
          return '<option value="' + esc(p.id) + '">' + esc(p.product_name) + '</option>';
        }).join('');
        productSel.value = current;
      }
    })
    .catch(function () {});
})();
</script>
