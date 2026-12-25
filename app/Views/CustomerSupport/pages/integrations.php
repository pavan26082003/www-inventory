<?php
$clients = isset($integrationClients) && is_array($integrationClients) ? $integrationClients : array();
$modules = isset($integrationModules) && is_array($integrationModules) ? $integrationModules : array();
$scopes = isset($integrationScopes) && is_array($integrationScopes) ? $integrationScopes : array();
$scopeLabels = isset($integrationScopeLabels) && is_array($integrationScopeLabels) ? $integrationScopeLabels : array();
$integrationTypes = isset($integrationTypes) && is_array($integrationTypes) ? $integrationTypes : array(
    'web_backend' => 'Web Application Backend',
    'mobile_backend' => 'Mobile Application Backend',
    'software_module' => 'Software Module',
    'external_other' => 'External System / Other Backend'
);
$apiBase = isset($integrationApiBase) ? (string) $integrationApiBase : site_url('api/v1/customer-support');
$products = isset($integrationProducts) && is_array($integrationProducts) ? $integrationProducts : array();
$issuedSecret = isset($issuedSecret) ? (string) $issuedSecret : '';
$issuedClientKey = isset($issuedClientKey) ? (string) $issuedClientKey : '';
$csIgJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
$authorization = isset($authorization) && is_array($authorization) ? $authorization : array();
$authorizationPermissions = isset($authorization['permissions']) && is_array($authorization['permissions'])
    ? $authorization['permissions']
    : array('__all__' => true);
$authorizationAll = !empty($authorization['compatibility_mode']) || !empty($authorizationPermissions['__all__']);
$canManage = $csIgJson !== ''
    ? ($authorizationAll || !empty($authorizationPermissions['integration.manage']))
    : !empty($canManageIntegrations);
$companyProducts = array();
foreach ($products as $product) {
    if (!isset($product['brand_id']) || (int) $product['brand_id'] <= 0) {
        continue;
    }
    $companyProducts[] = $product;
}
$moduleMappingUrl = site_url('customer-support/integrations/module-mapping');
$recentRequestsUrl = site_url('customer-support/integrations/recent-requests');
$detailApiBase = site_url('customer-support/api/integrations');
$csrfName = csrf_token();
$csrfHash = csrf_hash();
?>
<style>
.cs-ig2{font-family:Outfit,Inter,Segoe UI,sans-serif;color:var(--cs-text);--ig-blue:#3b82f6;--ig-green:#16a34a;--ig-orange:#ea580c;--ig-red:#dc2626;--ig-panel:420px}
.cs-ig2 *{box-sizing:border-box}
.cs-ig2-shell{display:grid;grid-template-columns:minmax(0,1fr) var(--ig-panel);gap:16px;align-items:start}
.cs-ig2-shell.is-collapsed{grid-template-columns:minmax(0,1fr)}
.cs-ig2-shell.is-collapsed .cs-ig2-panel{display:none}
.cs-ig2-head{display:flex;justify-content:space-between;gap:16px;align-items:flex-start;margin-bottom:16px;flex-wrap:wrap}
.cs-ig2-head h1{margin:0;font-size:1.55rem;font-weight:700;letter-spacing:-.02em}
.cs-ig2-head p{margin:6px 0 0;color:var(--cs-text-muted);font-size:.9rem;max-width:42rem;line-height:1.45}
.cs-ig2-head-actions{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.cs-ig2-nav-row{display:flex;flex-wrap:wrap;gap:10px;margin:0 0 14px}
.cs-ig2-nav-btn{display:inline-flex;align-items:center;gap:8px;padding:9px 14px;border-radius:10px;border:1px solid #dbe3ef;background:var(--cs-surface);color:var(--cs-text);text-decoration:none;font-size:.84rem;font-weight:600;box-shadow:0 1px 2px rgba(15,23,42,.04);transition:background .15s ease,border-color .15s ease,transform .15s ease}
.cs-ig2-nav-btn:hover{background:#f8fafc;border-color:#93c5fd;color:#1d4ed8;transform:translateY(-1px)}
.cs-ig2-nav-btn svg{width:16px;height:16px;flex:0 0 auto;color:#3b82f6}
html.cs-theme-dark .cs-ig2-nav-btn,body.cs-theme-dark .cs-ig2-nav-btn{border-color:rgba(148,163,184,.28)}
html.cs-theme-dark .cs-ig2-nav-btn:hover,body.cs-theme-dark .cs-ig2-nav-btn:hover{background:rgba(59,130,246,.12);border-color:rgba(96,165,250,.55);color:#93c5fd}
.cs-ig2-search{min-width:220px;padding:10px 12px 10px 36px;border:1px solid #e2e8f0;border-radius:10px;background:var(--cs-surface) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='none' stroke='%2394a3b8' stroke-width='2' viewBox='0 0 24 24'%3E%3Ccircle cx='11' cy='11' r='7'/%3E%3Cpath d='M20 20l-3-3'/%3E%3C/svg%3E") 12px center no-repeat;color:var(--cs-text);font:inherit}
.cs-ig2-btn{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border-radius:10px;border:1px solid transparent;background:var(--ig-blue);color:#fff;font:inherit;font-weight:600;font-size:.86rem;cursor:pointer;text-decoration:none}
.cs-ig2-btn:hover{filter:brightness(.96)}
.cs-ig2-btn.ghost{background:var(--cs-surface);color:var(--cs-text);border-color:#e2e8f0}
.cs-ig2-btn.danger{background:#fff;color:var(--ig-red);border-color:#fecaca}
.cs-ig2-btn.outline{background:#fff;color:var(--ig-blue);border-color:#bfdbfe}
.cs-ig2-drop{position:relative}
.cs-ig2-drop-menu{display:none;position:absolute;right:0;top:calc(100% + 6px);min-width:220px;background:var(--cs-surface);border:1px solid #e2e8f0;border-radius:12px;box-shadow:0 12px 30px rgba(15,23,42,.12);padding:6px;z-index:30}
.cs-ig2-drop.open .cs-ig2-drop-menu{display:block}
.cs-ig2-drop-menu button,.cs-ig2-drop-menu a{display:block;width:100%;text-align:left;padding:10px 12px;border:0;background:transparent;border-radius:8px;font:inherit;color:var(--cs-text);cursor:pointer;text-decoration:none}
.cs-ig2-drop-menu button:hover,.cs-ig2-drop-menu a:hover{background:#f1f5f9}
.cs-ig2-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:14px}
.cs-ig2-kpi{background:var(--cs-surface);border:1px solid #e8edf5;border-radius:14px;padding:14px 16px;display:flex;gap:12px;align-items:flex-start;box-shadow:0 1px 2px rgba(15,23,42,.04)}
.cs-ig2-kpi-icon{width:40px;height:40px;border-radius:12px;display:inline-flex;align-items:center;justify-content:center;flex:0 0 auto}
.cs-ig2-kpi-icon svg{width:20px;height:20px}
.cs-ig2-kpi.blue .cs-ig2-kpi-icon{background:#dbeafe;color:#2563eb}
.cs-ig2-kpi.green .cs-ig2-kpi-icon{background:#dcfce7;color:#16a34a}
.cs-ig2-kpi.orange .cs-ig2-kpi-icon{background:#ffedd5;color:#ea580c}
.cs-ig2-kpi.red .cs-ig2-kpi-icon{background:#fee2e2;color:#dc2626}
.cs-ig2-kpi-label{font-size:.78rem;color:var(--cs-text-muted);font-weight:600}
.cs-ig2-kpi-value{font-size:1.55rem;font-weight:700;line-height:1.1;margin-top:2px}
.cs-ig2-kpi-sub{font-size:.75rem;color:var(--cs-text-muted);margin-top:4px}
.cs-ig2-card{background:var(--cs-surface);border:1px solid #e8edf5;border-radius:14px;padding:14px;margin-bottom:14px;box-shadow:0 1px 2px rgba(15,23,42,.04)}
.cs-ig2-filters{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:12px}
.cs-ig2-tabs{display:inline-flex;gap:4px;background:#f1f5f9;padding:4px;border-radius:10px}
.cs-ig2-tabs button{border:0;background:transparent;padding:7px 12px;border-radius:8px;font:inherit;font-size:.8rem;font-weight:600;color:var(--cs-text-muted);cursor:pointer}
.cs-ig2-tabs button.active{background:#fff;color:var(--cs-text);box-shadow:0 1px 2px rgba(15,23,42,.08)}
.cs-ig2-filters select,.cs-ig2-filters .cs-ig2-table-search{padding:8px 10px;border:1px solid #e2e8f0;border-radius:9px;background:var(--cs-surface);font:inherit;font-size:.82rem;color:var(--cs-text)}
.cs-ig2-filters .cs-ig2-table-search{min-width:220px;flex:1}
.cs-ig2-table-wrap{overflow:auto}
.cs-ig2-table{width:100%;border-collapse:collapse;min-width:720px}
.cs-ig2-table th{font-size:.72rem;text-transform:uppercase;letter-spacing:.04em;color:var(--cs-text-muted);padding:10px 8px;border-bottom:1px solid #eef2f7;text-align:left;font-weight:700}
.cs-ig2-table td{padding:12px 8px;border-bottom:1px solid #f1f5f9;vertical-align:middle;font-size:.86rem}
.cs-ig2-table tr{cursor:pointer;transition:background .15s ease}
.cs-ig2-table tr:hover{background:#f8fafc}
.cs-ig2-table tr.is-selected{background:#eff6ff}
.cs-ig2-table td:first-child{width:40px;color:var(--cs-text-muted);font-variant-numeric:tabular-nums}
.cs-ig2-name,.cs-ig2-identity{display:flex;align-items:center;gap:10px;min-width:0}
.cs-ig2-avatar,.cs-ig2-identity__icon{width:32px;height:32px;min-width:32px;min-height:32px;border-radius:10px;background:#eef2ff;color:#4338ca;display:inline-flex;align-items:center;justify-content:center;font-weight:700;font-size:.78rem;line-height:1;flex:0 0 auto;box-sizing:border-box}
html.cs-theme-dark .cs-ig2-avatar,html.cs-theme-dark .cs-ig2-identity__icon,body.cs-theme-dark .cs-ig2-avatar,body.cs-theme-dark .cs-ig2-identity__icon{background:rgba(99,102,241,.22);color:#c7d2fe}
.cs-ig2-identity__content{display:flex;flex-direction:column;align-items:flex-start;justify-content:center;gap:3px;min-width:0}
.cs-ig2-identity__name,.cs-ig2-name .cs-ig2-identity__name{display:block;margin:0;font-size:.9rem;font-weight:600;line-height:1.35;text-align:left;color:var(--cs-text);overflow-wrap:anywhere;word-break:break-word}
.cs-ig2-identity__source,.cs-ig2-name .cs-ig2-identity__source{display:block;margin:0;font-size:.72rem;font-weight:500;line-height:1.3;text-align:left;color:var(--cs-text-muted)}
.cs-ig2-badges{display:flex;flex-wrap:wrap;gap:4px;align-items:center}
.cs-ig2-chip{display:inline-flex;align-items:center;padding:3px 8px;border-radius:999px;font-size:.7rem;font-weight:700;line-height:1.2}
.cs-ig2-chip.c0{background:#ede9fe;color:#6d28d9}
.cs-ig2-chip.c1{background:#dcfce7;color:#166534}
.cs-ig2-chip.c2{background:#ffedd5;color:#9a3412}
.cs-ig2-chip.c3{background:#fee2e2;color:#991b1b}
.cs-ig2-chip.c4{background:#e0f2fe;color:#075985}
.cs-ig2-status{display:inline-flex;align-items:center;gap:6px;font-size:.8rem;font-weight:600;line-height:1.2;white-space:nowrap}
.cs-ig2-dot{width:8px;height:8px;min-width:8px;border-radius:50%;flex:0 0 auto}
.cs-ig2-status.active .cs-ig2-dot{background:var(--ig-green)}
.cs-ig2-status.pending_setup .cs-ig2-dot{background:var(--ig-orange)}
.cs-ig2-status.disabled .cs-ig2-dot{background:var(--ig-red)}
.cs-ig2-row-actions{display:flex;gap:6px;align-items:center;justify-content:flex-start}
.cs-ig2-mini{padding:6px 10px;border-radius:8px;border:1px solid #e2e8f0;background:#fff;font:inherit;font-size:.76rem;font-weight:600;cursor:pointer;color:var(--cs-text);line-height:1.2}
.cs-ig2-charts{display:grid;grid-template-columns:1.4fr .9fr;gap:12px}
.cs-ig2-chart-title{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px}
.cs-ig2-chart-title h3{margin:0;font-size:.95rem}
.cs-ig2-bars{display:flex;align-items:flex-end;gap:3px;height:160px;padding-top:8px}
.cs-ig2-bar{flex:1;min-width:4px;background:linear-gradient(180deg,#60a5fa,#3b82f6);border-radius:4px 4px 2px 2px;opacity:.85}
.cs-ig2-donut-wrap{display:flex;gap:16px;align-items:center;justify-content:center;min-height:180px}
.cs-ig2-donut{width:150px;height:150px;border-radius:50%;position:relative;background:#e2e8f0}
.cs-ig2-donut-hole{position:absolute;inset:28px;border-radius:50%;background:var(--cs-surface);display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center}
.cs-ig2-donut-hole strong{font-size:1.2rem}
.cs-ig2-donut-hole span{font-size:.68rem;color:var(--cs-text-muted)}
.cs-ig2-legend{list-style:none;margin:0;padding:0;font-size:.78rem}
.cs-ig2-legend li{display:flex;justify-content:space-between;gap:12px;padding:4px 0}
.cs-ig2-legend i{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:6px}
.cs-ig2-panel{position:sticky;top:12px;background:var(--cs-surface);border:1px solid #e8edf5;border-radius:14px;box-shadow:0 8px 24px rgba(15,23,42,.06);max-height:calc(100vh - 40px);overflow:auto}
.cs-ig2-panel-head{display:flex;justify-content:space-between;align-items:center;padding:14px 16px;border-bottom:1px solid #eef2f7}
.cs-ig2-panel-head h2{margin:0;font-size:1rem}
.cs-ig2-panel-sum{padding:14px 16px;display:flex;gap:12px;align-items:flex-start;border-bottom:1px solid #eef2f7}
.cs-ig2-panel-tabs{display:flex;gap:0;padding:0 8px;border-bottom:1px solid #eef2f7;overflow:auto}
.cs-ig2-panel-tabs button{border:0;background:transparent;padding:12px 12px;font:inherit;font-size:.8rem;font-weight:600;color:var(--cs-text-muted);cursor:pointer;border-bottom:2px solid transparent;white-space:nowrap}
.cs-ig2-panel-tabs button.active{color:var(--ig-blue);border-bottom-color:var(--ig-blue)}
.cs-ig2-panel-body{padding:14px 16px}
.cs-ig2-section{margin-bottom:16px}
.cs-ig2-section h4{margin:0 0 10px;font-size:.82rem;text-transform:uppercase;letter-spacing:.04em;color:var(--cs-text-muted)}
.cs-ig2-dl{display:grid;grid-template-columns:120px 1fr;gap:8px 12px;font-size:.84rem}
.cs-ig2-dl dt{color:var(--cs-text-muted)}
.cs-ig2-dl dd{margin:0;font-weight:600}
.cs-ig2-url{display:flex;gap:8px;align-items:center;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:10px 12px;font-family:Consolas,monospace;font-size:.78rem;word-break:break-all}
.cs-ig2-steps{display:flex;justify-content:space-between;gap:6px;position:relative;margin:8px 0 4px}
.cs-ig2-steps::before{content:'';position:absolute;left:12px;right:12px;top:12px;height:2px;background:#e2e8f0;z-index:0}
.cs-ig2-step{position:relative;z-index:1;flex:1;text-align:center;font-size:.68rem;color:var(--cs-text-muted)}
.cs-ig2-step .mark{width:24px;height:24px;border-radius:50%;margin:0 auto 6px;background:#e2e8f0;color:#64748b;display:flex;align-items:center;justify-content:center;font-weight:700}
.cs-ig2-step.done .mark{background:#16a34a;color:#fff}
.cs-ig2-qa{display:grid;gap:8px}
.cs-ig2-secret{background:#0f172a;color:#f8fafc;padding:10px 12px;border-radius:10px;font-family:Consolas,monospace;word-break:break-all;font-size:.82rem}
.cs-ig2-modal{position:fixed;inset:0;background:rgba(15,23,42,.45);display:none;align-items:center;justify-content:center;z-index:90;padding:18px}
.cs-ig2-modal.open{display:flex}
.cs-ig2-modal-card{width:min(720px,100%);max-height:90vh;overflow:auto;background:var(--cs-surface);border-radius:16px;padding:18px;border:1px solid #e2e8f0}
.cs-ig2-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px}
.cs-ig2-form label{display:block;font-size:.78rem;color:var(--cs-text-muted);font-weight:600;margin-bottom:4px}
.cs-ig2-form input,.cs-ig2-form select,.cs-ig2-form textarea{width:100%;padding:9px 10px;border:1px solid #e2e8f0;border-radius:9px;background:var(--cs-surface);color:var(--cs-text);font:inherit}
.cs-ig2-form .span2{grid-column:1/-1}
.cs-ig2-check{display:flex;flex-direction:column;gap:6px}
.cs-ig2-check label{color:var(--cs-text);font-weight:500;display:flex;gap:8px;align-items:center}
.cs-ig2-empty{padding:28px;text-align:center;color:var(--cs-text-muted)}
.cs-ig2-perm{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid #f1f5f9;font-size:.84rem}
.cs-ig2-switch{position:relative;width:40px;height:22px}
.cs-ig2-switch input{opacity:0;width:0;height:0}
.cs-ig2-switch span{position:absolute;inset:0;background:#cbd5e1;border-radius:999px;cursor:pointer;transition:.2s}
.cs-ig2-switch span::before{content:'';position:absolute;width:16px;height:16px;left:3px;top:3px;background:#fff;border-radius:50%;transition:.2s}
.cs-ig2-switch input:checked + span{background:#3b82f6}
.cs-ig2-switch input:checked + span::before{transform:translateX(18px)}
.cs-ig2-switch input:disabled + span{opacity:.55;cursor:not-allowed}
html.cs-theme-dark .cs-ig2-kpi,html.cs-theme-dark .cs-ig2-card,html.cs-theme-dark .cs-ig2-panel,html.cs-theme-dark .cs-ig2-modal-card,body.cs-theme-dark .cs-ig2-kpi,body.cs-theme-dark .cs-ig2-card,body.cs-theme-dark .cs-ig2-panel,body.cs-theme-dark .cs-ig2-modal-card{border-color:rgba(148,163,184,.22);box-shadow:none}
html.cs-theme-dark .cs-ig2-tabs,body.cs-theme-dark .cs-ig2-tabs{background:rgba(148,163,184,.12)}
html.cs-theme-dark .cs-ig2-tabs button.active,body.cs-theme-dark .cs-ig2-tabs button.active{background:#1e293b}
html.cs-theme-dark .cs-ig2-table tr.is-selected,body.cs-theme-dark .cs-ig2-table tr.is-selected{background:rgba(59,130,246,.16)}
html.cs-theme-dark .cs-ig2-donut-hole,body.cs-theme-dark .cs-ig2-donut-hole{background:var(--cs-surface)}
@media (max-width:1100px){
  .cs-ig2-shell{grid-template-columns:1fr}
  .cs-ig2-panel{position:fixed;inset:auto 0 0 0;max-height:85vh;border-radius:16px 16px 0 0;z-index:80;display:none}
  .cs-ig2-shell.has-panel .cs-ig2-panel{display:block}
  .cs-ig2-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}
  .cs-ig2-charts{grid-template-columns:1fr}
}
@media (max-width:640px){
  .cs-ig2-kpis{grid-template-columns:1fr}
  .cs-ig2-head-actions{width:100%}
  .cs-ig2-search{width:100%}
}
</style>

<div class="cs-ig2" id="csIg2Root"
     data-json="<?= esc($csIgJson) ?>"
     data-detail-base="<?= esc($detailApiBase) ?>"
     data-can-manage="<?= $canManage ? '1' : '0' ?>"
     data-csrf-name="<?= esc($csrfName) ?>"
     data-csrf="<?= esc($csrfHash) ?>">

  <div class="cs-ig2-modal" id="csIg2SecretModal" aria-hidden="true" role="dialog" aria-labelledby="csIg2SecretTitle">
    <div class="cs-ig2-modal-card" style="width:min(560px,100%)">
      <div style="display:flex;justify-content:space-between;gap:12px;align-items:flex-start;margin-bottom:10px">
        <div>
          <h2 id="csIg2SecretTitle" style="margin:0;font-size:1.15rem">Copy credentials now</h2>
          <p style="margin:6px 0 0;color:var(--cs-text-muted);font-size:.84rem">This Integration Secret is shown only once. After you close this dialog it cannot be recovered from Customer Support.</p>
        </div>
      </div>
      <div id="csIg2SecretClientKeyWrap" hidden>
        <p style="margin:8px 0 4px;color:var(--cs-text-muted);font-size:.82rem">Client key</p>
        <div class="cs-ig2-secret" id="csIg2SecretClientKey"></div>
      </div>
      <p style="margin:12px 0 4px;color:var(--cs-text-muted);font-size:.82rem">Integration Secret (shown once)</p>
      <div class="cs-ig2-secret" id="csIg2SecretValue"></div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px">
        <button type="button" class="cs-ig2-btn" id="csIg2CopySecret">Copy Secret</button>
        <span id="csIg2CopySecretNote" style="align-self:center;font-size:.8rem;color:var(--cs-text-muted)"></span>
      </div>
      <p style="margin:14px 0 0;color:var(--cs-text-muted);font-size:.8rem">Use <code>Authorization: Bearer …</code> or <code>X-CS-Integration-Key</code> from a trusted application backend only. Never embed this value in public apps or firmware.</p>
      <label style="display:flex;gap:8px;align-items:flex-start;margin:16px 0 12px;font-size:.86rem">
        <input type="checkbox" id="csIg2SecretAck" style="margin-top:3px">
        <span>I have copied and securely stored this secret. I understand it will not be shown again.</span>
      </label>
      <div style="display:flex;justify-content:flex-end;gap:8px">
        <button type="button" class="cs-ig2-btn" id="csIg2SecretDismiss" disabled>Close</button>
      </div>
    </div>
  </div>
  <script type="application/json" id="csIg2IssuedSecretBoot"><?= json_encode(array(
      'secret' => $issuedSecret,
      'client_key' => $issuedClientKey
  ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

  <div class="cs-ig2-shell is-collapsed" id="csIg2Shell">
    <div class="cs-ig2-main">
      <div class="cs-ig2-head">
        <div>
          <h1>Integrations</h1>
          <p>Manage software API connections, credentials, permissions and activity logs.</p>
        </div>
        <div class="cs-ig2-head-actions">
          <input type="search" class="cs-ig2-search" id="csIg2GlobalSearch" placeholder="Search integrations..." aria-label="Search integrations">
          <?php if ($canManage): ?>
          <div class="cs-ig2-drop" id="csIg2AddDrop">
            <button type="button" class="cs-ig2-btn" id="csIg2AddBtn">+ Add Integration ▾</button>
            <div class="cs-ig2-drop-menu" role="menu">
              <button type="button" id="csIg2OpenCreate">Manual integration</button>
              <a href="<?= esc(site_url('customer-support/products')) ?>">Create product (auto-provisions)</a>
            </div>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="cs-ig2-nav-row" aria-label="Integration compatibility pages">
        <a class="cs-ig2-nav-btn" href="<?= esc($moduleMappingUrl) ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M6 3v12"></path><circle cx="18" cy="6" r="3"></circle><circle cx="6" cy="18" r="3"></circle>
            <path d="M18 9a9 9 0 01-9 9"></path>
          </svg>
          E-Factor Module Mapping
        </a>
        <a class="cs-ig2-nav-btn" href="<?= esc($recentRequestsUrl) ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M3 12a9 9 0 109-9"></path><path d="M3 3v6h6"></path>
            <path d="M12 7v5l3 2"></path>
          </svg>
          Recent API Requests
        </a>
      </div>

      <div class="cs-ig2-kpis" id="csIg2Kpis">
        <div class="cs-ig2-kpi blue"><div class="cs-ig2-kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 007.07 0l1.41-1.41a5 5 0 00-7.07-7.07L10 6"/><path d="M14 11a5 5 0 00-7.07 0L5.5 12.4a5 5 0 007.07 7.07L14 18"/></svg></div><div><div class="cs-ig2-kpi-label">Total Integrations</div><div class="cs-ig2-kpi-value" data-k="total">—</div><div class="cs-ig2-kpi-sub">All software connections</div></div></div>
        <div class="cs-ig2-kpi green"><div class="cs-ig2-kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg></div><div><div class="cs-ig2-kpi-label">Active</div><div class="cs-ig2-kpi-value" data-k="active">—</div><div class="cs-ig2-kpi-sub">Sending requests</div></div></div>
        <div class="cs-ig2-kpi orange"><div class="cs-ig2-kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></div><div><div class="cs-ig2-kpi-label">Pending Setup</div><div class="cs-ig2-kpi-value" data-k="pending_setup">—</div><div class="cs-ig2-kpi-sub">Awaiting first request</div></div></div>
        <div class="cs-ig2-kpi red"><div class="cs-ig2-kpi-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg></div><div><div class="cs-ig2-kpi-label">Disabled</div><div class="cs-ig2-kpi-value" data-k="disabled">—</div><div class="cs-ig2-kpi-sub">Inactive connections</div></div></div>
      </div>

      <div class="cs-ig2-card">
        <div class="cs-ig2-filters">
          <div class="cs-ig2-tabs" id="csIg2StatusTabs">
            <button type="button" class="active" data-status="">All (0)</button>
            <button type="button" data-status="active">Active (0)</button>
            <button type="button" data-status="pending_setup">Pending (0)</button>
            <button type="button" data-status="disabled">Disabled (0)</button>
          </div>
          <select id="csIg2ProductFilter" aria-label="Filter by product"><option value="">All Products</option></select>
          <input type="search" class="cs-ig2-table-search" id="csIg2TableSearch" placeholder="Search by name, product or company...">
        </div>
        <div class="cs-ig2-table-wrap">
          <table class="cs-ig2-table">
            <thead>
              <tr>
                <th>#</th>
                <th>Integration Name</th>
                <th>Product(s)</th>
                <th>Company</th>
                <th>Status</th>
                <th>Last Request</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="csIg2Rows"><tr><td colspan="7" class="cs-ig2-empty">Loading integrations…</td></tr></tbody>
          </table>
        </div>
      </div>

      <div class="cs-ig2-charts">
        <div class="cs-ig2-card">
          <div class="cs-ig2-chart-title"><h3>API Request Activity</h3><span style="font-size:.78rem;color:var(--cs-text-muted)">Last 30 days</span></div>
          <div class="cs-ig2-bars" id="csIg2Bars"></div>
        </div>
        <div class="cs-ig2-card">
          <div class="cs-ig2-chart-title"><h3>Requests by Product</h3></div>
          <div class="cs-ig2-donut-wrap">
            <div class="cs-ig2-donut" id="csIg2Donut"><div class="cs-ig2-donut-hole"><strong id="csIg2DonutTotal">0</strong><span>Total Requests</span></div></div>
            <ul class="cs-ig2-legend" id="csIg2Legend"></ul>
          </div>
        </div>
      </div>
    </div>

    <aside class="cs-ig2-panel" id="csIg2Panel" aria-label="Integration details">
      <div class="cs-ig2-panel-head">
        <h2>Integration Details</h2>
        <button type="button" class="cs-ig2-mini" id="csIg2ClosePanel" aria-label="Close">✕</button>
      </div>
      <div class="cs-ig2-panel-sum" id="csIg2PanelSum"></div>
      <div class="cs-ig2-panel-tabs" id="csIg2PanelTabs">
        <button type="button" class="active" data-tab="overview">Overview</button>
        <button type="button" data-tab="credentials">Credentials</button>
        <button type="button" data-tab="products">Products</button>
        <button type="button" data-tab="permissions">Permissions</button>
        <button type="button" data-tab="logs">Logs</button>
      </div>
      <div class="cs-ig2-panel-body" id="csIg2PanelBody"><div class="cs-ig2-empty">Select an integration to view details.</div></div>
    </aside>
  </div>
</div>

<?php if ($canManage): ?>
<div class="cs-ig2-modal" id="csIg2CreateModal" aria-hidden="true">
  <div class="cs-ig2-modal-card">
    <div style="display:flex;justify-content:space-between;gap:12px;align-items:flex-start;margin-bottom:12px">
      <div>
        <h2 style="margin:0;font-size:1.15rem" id="csIg2FormTitle">Add Integration</h2>
        <p style="margin:6px 0 0;color:var(--cs-text-muted);font-size:.84rem">Create a manual API integration for this workspace.</p>
      </div>
      <button type="button" class="cs-ig2-btn ghost" id="csIg2CloseCreate">Close</button>
    </div>
    <form class="cs-ig2-form" method="post" id="csIg2CreateForm" action="<?= esc(site_url('customer-support/integrations/create')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="edit_id" id="csIg2EditId" value="">
      <div class="span2">
        <label for="csIg2Name">Integration Name</label>
        <input id="csIg2Name" name="name" required placeholder="Inventory Backend">
      </div>
      <div class="span2">
        <label for="csIg2Desc">Description</label>
        <textarea id="csIg2Desc" name="description" rows="2" placeholder="API integration for …"></textarea>
      </div>
      <div>
        <label for="csIg2Type">Integration Type</label>
        <select id="csIg2Type" name="integration_type" required>
          <?php foreach ($integrationTypes as $typeKey => $typeName): ?>
            <option value="<?= esc($typeKey) ?>"><?= esc($typeName) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label for="csIg2Module">Optional catalog module</label>
        <select id="csIg2Module" name="module_code">
          <option value="">Registered application</option>
          <?php foreach ($modules as $code => $meta): ?>
            <option value="<?= esc($code) ?>"><?= esc(isset($meta['name']) ? $meta['name'] : $code) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="span2">
        <label>Connected Products</label>
        <div class="cs-ig2-check" id="csIg2ProductChecks">
          <?php if (empty($companyProducts)): ?>
            <span style="color:var(--cs-text-muted)">No company-owned products yet.</span>
          <?php else: foreach ($companyProducts as $product): ?>
            <label><input type="checkbox" name="product_ids[]" value="<?= (int) $product['id'] ?>"> <?= esc($product['product_name']) ?></label>
          <?php endforeach; endif; ?>
        </div>
      </div>
      <div class="span2">
        <label>API Permissions</label>
        <div class="cs-ig2-check">
          <?php foreach ($scopes as $scope): ?>
            <label><input type="checkbox" name="scopes[]" value="<?= esc($scope) ?>" checked> <?= esc(isset($scopeLabels[$scope]) ? $scopeLabels[$scope] : $scope) ?></label>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="span2" style="display:flex;gap:8px;justify-content:flex-end">
        <button type="button" class="cs-ig2-btn ghost" id="csIg2CancelCreate">Cancel</button>
        <button type="submit" class="cs-ig2-btn">Create Integration</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script>
(function () {
  var root = document.getElementById('csIg2Root');
  if (!root) return;
  var state = {
    clients: <?= json_encode($clients) ?>,
    summary: {total:0,active:0,pending_setup:0,disabled:0},
    activity: [],
    byProduct: {total:0,items:[]},
    apiBase: <?= json_encode($apiBase) ?>,
    filterStatus: '',
    filterProduct: '',
    search: '',
    selectedId: 0,
    detail: null,
    tab: 'overview',
    canManage: root.getAttribute('data-can-manage') === '1'
  };
  var colors = ['#8b5cf6','#16a34a','#ea580c','#dc2626','#0284c8','#0f766e','#a855f7','#64748b'];

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]);
    });
  }
  function fmtDate(v) {
    if (!v) return '—';
    var d = new Date(String(v).replace(' ', 'T'));
    if (isNaN(d.getTime())) return esc(String(v).slice(0, 16));
    return d.toLocaleDateString(undefined, {day:'2-digit', month:'short', year:'numeric'});
  }
  function initials(name) {
    var parts = String(name || 'IG').trim().split(/\s+/);
    return ((parts[0] || 'I').charAt(0) + (parts[1] ? parts[1].charAt(0) : (parts[0] || 'G').charAt(1) || 'G')).toUpperCase();
  }
  function chipClass(i) { return 'c' + (Math.abs(i) % 5); }
  function statusClass(s) {
    s = String(s || 'disabled');
    if (s === 'active' || s === 'pending_setup') return s;
    return 'disabled';
  }
  function statusLabel(s) {
    if (s === 'pending_setup') return 'Pending';
    if (s === 'active') return 'Active';
    return 'Disabled';
  }
  function productNames(client) {
    var out = [];
    (client.allowed_products || []).forEach(function (p) {
      if (p && p.product_name) out.push(String(p.product_name));
    });
    return out;
  }
  function matches(client) {
    if (state.filterStatus && String(client.status) !== state.filterStatus) return false;
    if (state.filterProduct) {
      var pid = parseInt(state.filterProduct, 10);
      var ok = false;
      (client.allowed_products || []).forEach(function (p) {
        if (parseInt(p.product_id, 10) === pid) ok = true;
      });
      if (!ok && parseInt(client.origin_product_id || 0, 10) !== pid) return false;
    }
    var q = (state.search || '').toLowerCase().trim();
    if (!q) return true;
    var hay = [client.name, client.company_name, client.module_code, client.client_key].concat(productNames(client)).join(' ').toLowerCase();
    return hay.indexOf(q) !== -1;
  }
  function filtered() {
    return (state.clients || []).filter(matches);
  }
  function renderKpis() {
    var s = state.summary || {};
    root.querySelectorAll('[data-k]').forEach(function (el) {
      var k = el.getAttribute('data-k');
      el.textContent = s[k] != null ? s[k] : 0;
    });
    var tabs = document.getElementById('csIg2StatusTabs');
    if (!tabs) return;
    tabs.querySelector('[data-status=""]').textContent = 'All (' + (s.total || 0) + ')';
    tabs.querySelector('[data-status="active"]').textContent = 'Active (' + (s.active || 0) + ')';
    tabs.querySelector('[data-status="pending_setup"]').textContent = 'Pending (' + (s.pending_setup || 0) + ')';
    tabs.querySelector('[data-status="disabled"]').textContent = 'Disabled (' + (s.disabled || 0) + ')';
  }
  function renderProductFilter() {
    var sel = document.getElementById('csIg2ProductFilter');
    if (!sel) return;
    var map = {};
    (state.clients || []).forEach(function (c) {
      (c.allowed_products || []).forEach(function (p) {
        if (p.product_id) map[p.product_id] = p.product_name || ('Product ' + p.product_id);
      });
    });
    var current = sel.value;
    sel.innerHTML = '<option value="">All Products</option>' + Object.keys(map).map(function (id) {
      return '<option value="' + esc(id) + '">' + esc(map[id]) + '</option>';
    }).join('');
    sel.value = current;
  }
  function renderRows() {
    var body = document.getElementById('csIg2Rows');
    var rows = filtered();
    if (!rows.length) {
      body.innerHTML = '<tr><td colspan="7" class="cs-ig2-empty">No integrations match the current filters.</td></tr>';
      return;
    }
    body.innerHTML = rows.map(function (c, idx) {
      var products = productNames(c);
      var badges = products.length
        ? products.map(function (n, i) { return '<span class="cs-ig2-chip ' + chipClass(i + (c.id||0)) + '">' + esc(n) + '</span>'; }).join('')
        : '<span class="cs-ig2-chip c4">Legacy mapping</span>';
      var source = c.is_auto_created ? 'Auto-created' : (c.creation_source_label || 'Manual');
      return '<tr data-id="' + esc(c.id) + '" class="' + (state.selectedId === parseInt(c.id,10) ? 'is-selected' : '') + '">' +
        '<td>' + (idx + 1) + '</td>' +
        '<td><div class="cs-ig2-name cs-ig2-identity"><span class="cs-ig2-avatar cs-ig2-identity__icon" aria-hidden="true">' + esc(initials(c.name)) + '</span><div class="cs-ig2-identity__content"><span class="cs-ig2-identity__name">' + esc(c.name) + '</span><span class="cs-ig2-identity__source">' + esc(source) + '</span></div></div></td>' +
        '<td><div class="cs-ig2-badges">' + badges + '</div></td>' +
        '<td>' + esc(c.company_name || '—') + '</td>' +
        '<td><span class="cs-ig2-status ' + statusClass(c.status) + '"><i class="cs-ig2-dot"></i>' + esc(statusLabel(c.status)) + '</span></td>' +
        '<td>' + fmtDate(c.last_request_at) + '</td>' +
        '<td><div class="cs-ig2-row-actions"><button type="button" class="cs-ig2-mini cs-ig2-view" data-id="' + esc(c.id) + '">View</button></div></td>' +
        '</tr>';
    }).join('');
  }
  function renderCharts() {
    var bars = document.getElementById('csIg2Bars');
    var activity = state.activity || [];
    var max = 1;
    activity.forEach(function (d) { if ((d.count || 0) > max) max = d.count; });
    bars.innerHTML = activity.map(function (d) {
      var h = Math.max(4, Math.round(((d.count || 0) / max) * 150));
      return '<div class="cs-ig2-bar" title="' + esc(d.label || d.date) + ': ' + (d.count || 0) + '" style="height:' + h + 'px"></div>';
    }).join('');

    var by = state.byProduct || {total:0, items:[]};
    document.getElementById('csIg2DonutTotal').textContent = by.total || 0;
    var legend = document.getElementById('csIg2Legend');
    var items = by.items || [];
    legend.innerHTML = items.map(function (it, i) {
      return '<li><span><i style="background:' + colors[i % colors.length] + '"></i>' + esc(it.label) + '</span><strong>' + (it.percent || 0) + '%</strong></li>';
    }).join('') || '<li style="color:var(--cs-text-muted)">No request data yet</li>';

    var donut = document.getElementById('csIg2Donut');
    if (!items.length || !(by.total > 0)) {
      donut.style.background = '#e2e8f0';
      return;
    }
    var parts = [];
    var acc = 0;
    items.forEach(function (it, i) {
      var pct = (it.count / by.total) * 100;
      var next = acc + pct;
      parts.push(colors[i % colors.length] + ' ' + acc + '% ' + next + '%');
      acc = next;
    });
    if (acc < 100) parts.push('#e2e8f0 ' + acc + '% 100%');
    donut.style.background = 'conic-gradient(' + parts.join(',') + ')';
  }
  function openPanel(id) {
    state.selectedId = parseInt(id, 10) || 0;
    state.tab = 'overview';
    var shell = document.getElementById('csIg2Shell');
    shell.classList.remove('is-collapsed');
    shell.classList.add('has-panel');
    renderRows();
    loadDetail(state.selectedId);
  }
  function closePanel() {
    state.selectedId = 0;
    state.detail = null;
    var shell = document.getElementById('csIg2Shell');
    shell.classList.add('is-collapsed');
    shell.classList.remove('has-panel');
    renderRows();
  }
  function loadDetail(id) {
    var body = document.getElementById('csIg2PanelBody');
    var sum = document.getElementById('csIg2PanelSum');
    body.innerHTML = '<div class="cs-ig2-empty">Loading…</div>';
    sum.innerHTML = '';
    var url = root.getAttribute('data-detail-base') + '/' + encodeURIComponent(id);
    fetch(url, {credentials:'same-origin', headers:{'Accept':'application/json'}})
      .then(function (r) { return r.json(); })
      .then(function (json) {
        if (!json || !json.success || !json.data) throw new Error((json && json.message) || 'Failed');
        state.detail = json.data;
        renderDetail();
      })
      .catch(function (e) {
        body.innerHTML = '<div class="cs-ig2-empty">' + esc(e.message || 'Unable to load details') + '</div>';
      });
  }
  function renderDetail() {
    var d = state.detail || {};
    var c = d.client || {};
    var sum = document.getElementById('csIg2PanelSum');
    sum.innerHTML = '<span class="cs-ig2-avatar">' + esc(initials(c.name)) + '</span><div style="flex:1"><strong style="font-size:1rem">' + esc(c.name || '') + '</strong>' +
      '<div style="margin-top:4px;display:flex;gap:6px;flex-wrap:wrap"><span class="cs-ig2-chip c4">' + esc(c.creation_source_label || '') + '</span>' +
      '<span class="cs-ig2-status ' + statusClass(c.status) + '"><i class="cs-ig2-dot"></i>' + esc(statusLabel(c.status)) + '</span></div></div>';

    document.querySelectorAll('#csIg2PanelTabs button').forEach(function (b) {
      b.classList.toggle('active', b.getAttribute('data-tab') === state.tab);
    });
    var body = document.getElementById('csIg2PanelBody');
    if (state.tab === 'overview') body.innerHTML = renderOverview(d);
    else if (state.tab === 'credentials') body.innerHTML = renderCredentials(d);
    else if (state.tab === 'products') body.innerHTML = renderProducts(d);
    else if (state.tab === 'permissions') body.innerHTML = renderPermissions(d);
    else body.innerHTML = renderLogs(d);
    bindDetailActions();
  }
  function renderOverview(d) {
    var c = d.client || {};
    var lastStatus = c.last_http_status != null ? ('HTTP ' + c.last_http_status) : '—';
    var steps = (c.lifecycle || []).map(function (s) {
      return '<div class="cs-ig2-step ' + (s.completed ? 'done' : '') + '"><div class="mark">' + (s.completed ? '✓' : '•') + '</div>' +
        esc(s.label) + '<div>' + fmtDate(s.at) + '</div></div>';
    }).join('');
    var id = c.id;
    var actions = state.canManage
      ? ('<button type="button" class="cs-ig2-btn outline" style="width:100%" data-rotate="' + esc(id) + '">Regenerate Credentials</button>' +
         (c.status === 'disabled'
           ? '<form method="post" action="' + esc(siteUrl('customer-support/integrations/' + id + '/enable')) + '">' + csrfField() + '<button type="submit" class="cs-ig2-btn outline" style="width:100%">Enable Integration</button></form>'
           : '<form method="post" action="' + esc(siteUrl('customer-support/integrations/' + id + '/disable')) + '" onsubmit="return confirm(\'Disable this integration?\');">' + csrfField() + '<button type="submit" class="cs-ig2-btn danger" style="width:100%">Disable Integration</button></form>'))
      : '';
    return '<div class="cs-ig2-section"><div style="display:flex;justify-content:space-between;align-items:center"><h4>Basic Information</h4></div>' +
      '<dl class="cs-ig2-dl"><dt>Integration Name</dt><dd>' + esc(c.name) + '</dd><dt>Company</dt><dd>' + esc(c.company_name) + '</dd>' +
      '<dt>Description</dt><dd>' + esc(c.description || '—') + '</dd><dt>Created On</dt><dd>' + fmtDate(c.created_at) + ' · ' + esc(c.creation_source_label || '') + '</dd>' +
      '<dt>Last Request</dt><dd>' + fmtDate(c.last_request_at) + '</dd><dt>Last Status</dt><dd>' + esc(lastStatus) + '</dd></dl></div>' +
      '<div class="cs-ig2-section"><h4>Connection Details</h4><div class="cs-ig2-url"><span style="flex:1" id="csIg2ApiUrl">' + esc(d.api_base_url || state.apiBase) + '</span>' +
      '<button type="button" class="cs-ig2-mini" data-copy="#csIg2ApiUrl">Copy</button></div>' +
      '<p style="margin:8px 0 0;font-size:.78rem;color:var(--cs-text-muted)">Client key: <code>' + esc(c.client_key || '') + '</code></p></div>' +
      '<div class="cs-ig2-section"><h4>Connection Status</h4><div class="cs-ig2-steps">' + steps + '</div></div>' +
      '<div class="cs-ig2-section"><h4>Quick Actions</h4><div class="cs-ig2-qa">' + actions +
      '<button type="button" class="cs-ig2-btn ghost" data-goto-logs="1">View API Logs</button>' +
      '<button type="button" class="cs-ig2-btn ghost" data-test="' + esc(id) + '">Test Connection</button></div><div id="csIg2TestOut" style="margin-top:8px;font-size:.82rem;color:var(--cs-text-muted)"></div></div>';
  }
  function renderCredentials(d) {
    var c = d.client || {};
    var rotate = state.canManage
      ? ('<button type="button" class="cs-ig2-btn outline" style="margin-top:12px" data-rotate="' + esc(c.id) + '">Regenerate Credentials</button>')
      : '';
    return '<div class="cs-ig2-section"><h4>Credentials</h4><dl class="cs-ig2-dl">' +
      '<dt>Client Key</dt><dd><code>' + esc(c.client_key || '') + '</code></dd>' +
      '<dt>Secret Hint</dt><dd>••••' + esc(c.secret_hint || '') + '</dd>' +
      '<dt>Status</dt><dd>' + esc(statusLabel(c.status)) + '</dd>' +
      '<dt>Generated</dt><dd>' + fmtDate(c.credentials_generated_at || c.created_at) + '</dd>' +
      '<dt>Last Rotation</dt><dd>' + fmtDate(c.credentials_rotated_at) + '</dd>' +
      '<dt>Last Used</dt><dd>' + fmtDate(c.last_used_at || c.last_request_at) + '</dd></dl>' +
      '<p style="font-size:.8rem;color:var(--cs-text-muted)">Stored secrets are hashed. The full secret is shown only once at create or rotate.</p>' +
      rotate + '</div>';
  }
  function renderProducts(d) {
    var c = d.client || {};
    var rows = (c.allowed_products || []).map(function (p) {
      return '<tr><td>' + esc(p.product_name) + '</td><td>' + esc(p.product_code) + '</td><td>' + esc(p.status || 'Active') + '</td><td>Linked</td></tr>';
    }).join('');
    return '<div class="cs-ig2-section"><h4>Linked Products</h4>' +
      (rows ? ('<table class="cs-ig2-table"><thead><tr><th>Product</th><th>Code</th><th>Status</th><th>Link</th></tr></thead><tbody>' + rows + '</tbody></table>')
        : '<div class="cs-ig2-empty">No products linked. Catalog modules may rely on legacy mappings.</div>') + '</div>';
  }
  function renderPermissions(d) {
    var c = d.client || {};
    var disabled = state.canManage ? '' : ' disabled';
    var rows = (d.permissions || []).map(function (p) {
      return '<div class="cs-ig2-perm"><span>' + esc(p.label || p.key) + '</span><label class="cs-ig2-switch"><input type="checkbox" name="scope" value="' + esc(p.key) + '"' + disabled + (p.enabled ? ' checked' : '') + '><span></span></label></div>';
    }).join('');
    var save = state.canManage
      ? ('<button type="button" class="cs-ig2-btn" style="margin-top:12px" data-save-perms="' + esc(c.id) + '">Save Permissions</button>')
      : '';
    return '<div class="cs-ig2-section"><h4>API Permissions</h4>' + rows + save +
      '<p style="margin-top:10px;font-size:.78rem;color:var(--cs-text-muted)">Permissions are enforced on every API call and never bypass workspace isolation.</p></div>';
  }
  function renderLogs(d) {
    var logs = d.logs || [];
    if (!logs.length) return '<div class="cs-ig2-empty">No API requests have been logged for this integration yet.</div>';
    var rows = logs.map(function (r) {
      var ok = parseInt(r.http_status, 10) >= 200 && parseInt(r.http_status, 10) < 400;
      return '<tr><td>' + esc(r.created_at) + '</td><td>' + esc(r.method) + '</td><td>' + esc(r.action || r.endpoint) + '</td>' +
        '<td>' + esc(r.http_status) + '</td><td>' + (ok ? 'Success' : 'Failed') + '</td><td>' + esc(r.ticket_number || '—') + '</td><td>' + esc(r.duration_ms != null ? (r.duration_ms + ' ms') : '—') + '</td></tr>';
    }).join('');
    return '<div class="cs-ig2-table-wrap"><table class="cs-ig2-table"><thead><tr><th>Date/Time</th><th>Method</th><th>Action</th><th>Status</th><th>Result</th><th>Ticket</th><th>Duration</th></tr></thead><tbody>' + rows + '</tbody></table></div>';
  }
  function siteUrl(path) {
    var base = <?= json_encode(rtrim(site_url(), '/')) ?>;
    return base + '/' + String(path || '').replace(/^\//, '');
  }
  function csrfField() {
    return '<input type="hidden" name="' + esc(root.getAttribute('data-csrf-name')) + '" value="' + esc(root.getAttribute('data-csrf')) + '">';
  }
  var oneTimeSecret = '';
  var secretModal = document.getElementById('csIg2SecretModal');
  var secretAck = document.getElementById('csIg2SecretAck');
  var secretDismiss = document.getElementById('csIg2SecretDismiss');
  var secretValueEl = document.getElementById('csIg2SecretValue');
  var secretKeyEl = document.getElementById('csIg2SecretClientKey');
  var secretKeyWrap = document.getElementById('csIg2SecretClientKeyWrap');
  var copySecretBtn = document.getElementById('csIg2CopySecret');
  var copySecretNote = document.getElementById('csIg2CopySecretNote');

  function clearOneTimeSecret() {
    oneTimeSecret = '';
    if (secretValueEl) secretValueEl.textContent = '';
    if (secretKeyEl) secretKeyEl.textContent = '';
    if (secretKeyWrap) secretKeyWrap.hidden = true;
    if (secretAck) secretAck.checked = false;
    if (secretDismiss) secretDismiss.disabled = true;
    if (copySecretNote) copySecretNote.textContent = '';
  }

  function openSecretModal(payload) {
    var secret = payload && payload.plain_secret ? String(payload.plain_secret) : '';
    var clientKey = payload && payload.client_key ? String(payload.client_key) : '';
    if (!secret) return;
    oneTimeSecret = secret;
    if (secretValueEl) secretValueEl.textContent = secret;
    if (clientKey && secretKeyEl && secretKeyWrap) {
      secretKeyEl.textContent = clientKey;
      secretKeyWrap.hidden = false;
    } else if (secretKeyWrap) {
      secretKeyWrap.hidden = true;
    }
    if (secretAck) secretAck.checked = false;
    if (secretDismiss) secretDismiss.disabled = true;
    if (copySecretNote) copySecretNote.textContent = '';
    if (secretModal) {
      secretModal.classList.add('open');
      secretModal.setAttribute('aria-hidden', 'false');
    }
  }

  function closeSecretModal() {
    if (secretModal) {
      secretModal.classList.remove('open');
      secretModal.setAttribute('aria-hidden', 'true');
    }
    clearOneTimeSecret();
  }

  if (secretAck && secretDismiss) {
    secretAck.addEventListener('change', function () {
      secretDismiss.disabled = !secretAck.checked;
    });
  }
  if (secretDismiss) {
    secretDismiss.addEventListener('click', function () {
      if (!secretAck || !secretAck.checked) return;
      closeSecretModal();
    });
  }
  if (copySecretBtn) {
    copySecretBtn.addEventListener('click', function () {
      if (!oneTimeSecret) return;
      var done = function () {
        if (copySecretNote) copySecretNote.textContent = 'Copied';
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(oneTimeSecret).then(done).catch(function () {
          if (copySecretNote) copySecretNote.textContent = 'Copy failed — select the secret manually.';
        });
      } else if (secretValueEl) {
        var range = document.createRange();
        range.selectNodeContents(secretValueEl);
        var sel = window.getSelection();
        sel.removeAllRanges();
        sel.addRange(range);
        try {
          document.execCommand('copy');
          done();
        } catch (e) {
          if (copySecretNote) copySecretNote.textContent = 'Copy failed — select the secret manually.';
        }
      }
    });
  }

  function rotateCredentials(id) {
    if (!id) return;
    if (!window.confirm('Regenerate credentials? External software must be updated with the new secret. The current secret will stop working.')) {
      return;
    }
    var body = new FormData();
    body.append(root.getAttribute('data-csrf-name'), root.getAttribute('data-csrf'));
    fetch(siteUrl('customer-support/integrations/' + id + '/rotate'), {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: body,
      cache: 'no-store'
    }).then(function (response) {
      return response.json().catch(function () {
        return { success: false, message: 'Unexpected rotate response.' };
      }).then(function (json) {
        if (json && json.csrfHash) {
          root.setAttribute('data-csrf', json.csrfHash);
        }
        if (!response.ok || !json || !json.success || !json.data || !json.data.plain_secret) {
          window.alert((json && json.message) ? json.message : 'Credential rotation failed.');
          return;
        }
        openSecretModal(json.data);
        if (state.selectedId === parseInt(id, 10)) {
          openPanel(id);
        } else {
          hydrate();
        }
      });
    }).catch(function () {
      window.alert('Credential rotation failed. Check your connection and try again.');
    });
  }

  function bindDetailActions() {
    var body = document.getElementById('csIg2PanelBody');
    var copyBtn = body.querySelector('[data-copy]');
    if (copyBtn) copyBtn.addEventListener('click', function () {
      var el = body.querySelector(copyBtn.getAttribute('data-copy'));
      if (!el) return;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(el.textContent || '');
      }
    });
    var logsBtn = body.querySelector('[data-goto-logs]');
    if (logsBtn) logsBtn.addEventListener('click', function () {
      state.tab = 'logs';
      renderDetail();
    });
    var testBtn = body.querySelector('[data-test]');
    if (testBtn) testBtn.addEventListener('click', function () {
      var out = document.getElementById('csIg2TestOut');
      out.textContent = 'Testing…';
      fetch(siteUrl('customer-support/integrations/' + testBtn.getAttribute('data-test') + '/test-connection'), {credentials:'same-origin'})
        .then(function (r) { return r.json(); })
        .then(function (json) {
          out.textContent = (json && json.message) ? json.message : ((json && json.success) ? 'Connection OK' : 'Connection failed');
        })
        .catch(function () { out.textContent = 'Test request failed.'; });
    });
    body.querySelectorAll('[data-rotate]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        rotateCredentials(btn.getAttribute('data-rotate'));
      });
    });
    var savePerms = body.querySelector('[data-save-perms]');
    if (savePerms) savePerms.addEventListener('click', function () {
      var id = savePerms.getAttribute('data-save-perms');
      var form = document.createElement('form');
      form.method = 'post';
      form.action = siteUrl('customer-support/integrations/' + id + '/update');
      form.innerHTML = csrfField() +
        '<input type="hidden" name="name" value="' + esc((state.detail.client && state.detail.client.name) || '') + '">' +
        '<input type="hidden" name="integration_type" value="' + esc((state.detail.client && state.detail.client.integration_type) || 'software_module') + '">';
      body.querySelectorAll('input[name="scope"]:checked').forEach(function (cb) {
        var i = document.createElement('input');
        i.type = 'hidden';
        i.name = 'scopes[]';
        i.value = cb.value;
        form.appendChild(i);
      });
      (state.detail.client.allowed_products || []).forEach(function (p) {
        var i = document.createElement('input');
        i.type = 'hidden';
        i.name = 'product_ids[]';
        i.value = String(p.product_id || '');
        form.appendChild(i);
      });
      document.body.appendChild(form);
      form.submit();
    });
  }
  function applyPayload(data) {
    state.clients = data.clients || [];
    state.summary = data.summary || state.summary;
    state.activity = data.activity || [];
    state.byProduct = data.requests_by_product || {total:0,items:[]};
    state.apiBase = data.api_base_url || state.apiBase;
    renderKpis();
    renderProductFilter();
    renderRows();
    renderCharts();
  }
  function hydrate() {
    var endpoint = root.getAttribute('data-json');
    if (!endpoint) {
      applyPayload({clients: state.clients, summary: {total: state.clients.length, active:0, pending_setup:0, disabled:0}, activity:[], requests_by_product:{total:0,items:[]}});
      return;
    }
    fetch(endpoint, {credentials:'same-origin', headers:{'Accept':'application/json'}})
      .then(function (r) { return r.json(); })
      .then(function (json) {
        if (!json || !json.success || !json.data) throw new Error('bad');
        applyPayload(json.data);
      })
      .catch(function () {
        document.getElementById('csIg2Rows').innerHTML = '<tr><td colspan="7" class="cs-ig2-empty">Unable to load integrations.</td></tr>';
      });
  }

  document.getElementById('csIg2StatusTabs').addEventListener('click', function (e) {
    var btn = e.target.closest('button[data-status]');
    if (!btn) return;
    state.filterStatus = btn.getAttribute('data-status') || '';
    Array.prototype.forEach.call(this.querySelectorAll('button'), function (b) { b.classList.toggle('active', b === btn); });
    renderRows();
  });
  document.getElementById('csIg2ProductFilter').addEventListener('change', function () {
    state.filterProduct = this.value;
    renderRows();
  });
  function syncSearch(val) {
    state.search = val || '';
    document.getElementById('csIg2GlobalSearch').value = state.search;
    document.getElementById('csIg2TableSearch').value = state.search;
    renderRows();
  }
  document.getElementById('csIg2GlobalSearch').addEventListener('input', function () { syncSearch(this.value); });
  document.getElementById('csIg2TableSearch').addEventListener('input', function () { syncSearch(this.value); });
  document.getElementById('csIg2Rows').addEventListener('click', function (e) {
    var view = e.target.closest('.cs-ig2-view');
    var tr = e.target.closest('tr[data-id]');
    var id = view ? view.getAttribute('data-id') : (tr ? tr.getAttribute('data-id') : null);
    if (id) openPanel(id);
  });
  document.getElementById('csIg2ClosePanel').addEventListener('click', closePanel);
  document.getElementById('csIg2PanelTabs').addEventListener('click', function (e) {
    var btn = e.target.closest('button[data-tab]');
    if (!btn || !state.detail) return;
    state.tab = btn.getAttribute('data-tab');
    renderDetail();
  });

  var addDrop = document.getElementById('csIg2AddDrop');
  if (addDrop) {
    document.getElementById('csIg2AddBtn').addEventListener('click', function () {
      addDrop.classList.toggle('open');
    });
    document.addEventListener('click', function (e) {
      if (!addDrop.contains(e.target)) addDrop.classList.remove('open');
    });
  }
  var modal = document.getElementById('csIg2CreateModal');
  function openCreate() { if (modal) { modal.classList.add('open'); modal.setAttribute('aria-hidden','false'); } }
  function closeCreate() { if (modal) { modal.classList.remove('open'); modal.setAttribute('aria-hidden','true'); } }
  var openBtn = document.getElementById('csIg2OpenCreate');
  if (openBtn) openBtn.addEventListener('click', function () { if (addDrop) addDrop.classList.remove('open'); openCreate(); });
  var closeBtn = document.getElementById('csIg2CloseCreate');
  if (closeBtn) closeBtn.addEventListener('click', closeCreate);
  var cancelBtn = document.getElementById('csIg2CancelCreate');
  if (cancelBtn) cancelBtn.addEventListener('click', closeCreate);

  // Edit form posts to update route when edit_id set
  var form = document.getElementById('csIg2CreateForm');
  if (form) {
    form.addEventListener('submit', function () {
      var editId = document.getElementById('csIg2EditId').value;
      if (editId) form.action = siteUrl('customer-support/integrations/' + editId + '/update');
    });
  }

  hydrate();

  // One-time secret from create/rotate flash redirect (never stored beyond this boot).
  (function bootIssuedSecret() {
    var bootEl = document.getElementById('csIg2IssuedSecretBoot');
    if (!bootEl) return;
    var boot = null;
    try {
      boot = JSON.parse(bootEl.textContent || '{}');
    } catch (e) {
      boot = null;
    }
    bootEl.parentNode.removeChild(bootEl);
    if (boot && boot.secret) {
      openSecretModal({
        plain_secret: boot.secret,
        client_key: boot.client_key || ''
      });
    }
  })();
})();
</script>
