<?php
/**
 * Optional deep-link hub. Day-to-day use is under Accounts Payable → Vendor returns & credits.
 */
$finance_auth_query = isset($finance_auth_query) ? (string) $finance_auth_query : '';
$vsEmbedded = !empty($vs_embedded);
$deferApiLoad = !empty($defer_api_load);
$childOpts = array(
    'finance_auth_query' => $finance_auth_query,
    'defer_api_load' => $deferApiLoad,
);
?>
<div class="finance-page" id="vendorSettlementHub" data-module="vendor-settlement">
  <style>
    .vs-hub{font-family:'Outfit',sans-serif;display:grid;gap:14px;color:var(--erp-text,#0f172a)}
    .vs-hub-head{background:var(--erp-surface,#fff);border:1px solid var(--erp-line,#e2e8f0);border-radius:12px;padding:18px 20px}
    .vs-hub-head h1{margin:0 0 4px;font-size:1.35rem;font-weight:650}
    .vs-hub-head p{margin:0;color:var(--erp-muted,#64748b);font-size:.9rem}
    .vs-tabs{display:flex;gap:8px;flex-wrap:wrap}
    .vs-tab{border:1px solid var(--erp-line,#e2e8f0);background:#fff;border-radius:999px;padding:8px 14px;font-size:.82rem;font-weight:650;cursor:pointer;color:#183153}
    .vs-tab.is-active{background:color-mix(in srgb,var(--brand,#5f27cd) 12%,#fff);border-color:color-mix(in srgb,var(--brand,#5f27cd) 35%,#fff);color:var(--brand,#5f27cd)}
    .vs-panel{display:none}
    .vs-panel.is-active{display:block}
  </style>

  <?php if (!$vsEmbedded): ?>
  <section class="vs-hub vs-hub-head">
    <h1>Vendor Settlement</h1>
    <p>Prefer <strong>Accounts Payable → Vendor returns &amp; credits</strong> for day-to-day use. This page remains available as a direct workspace.</p>
  </section>
  <?php endif; ?>

  <div class="vs-tabs" role="tablist">
    <button type="button" class="vs-tab is-active" data-vs-tab="settlements">Return settlements</button>
    <button type="button" class="vs-tab" data-vs-tab="credits">Vendor credits</button>
  </div>

  <div class="vs-panel is-active" data-vs-panel="settlements">
    <?= view('finance/pages/vendor-return-settlements', $childOpts); ?>
  </div>

  <div class="vs-panel" data-vs-panel="credits">
    <?= view('finance/pages/vendor-credits', $childOpts); ?>
  </div>
</div>

<script>
(function () {
  var root = document.getElementById('vendorSettlementHub');
  if (!root) return;
  var tabs = root.querySelectorAll('[data-vs-tab]');
  var panels = root.querySelectorAll('[data-vs-panel]');
  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      var key = tab.getAttribute('data-vs-tab');
      tabs.forEach(function (t) { t.classList.toggle('is-active', t === tab); });
      panels.forEach(function (p) {
        p.classList.toggle('is-active', p.getAttribute('data-vs-panel') === key);
      });
      if (key === 'settlements') {
        try { document.dispatchEvent(new CustomEvent('finance:reload-vendor-settlements')); } catch (e) {}
      }
      if (key === 'credits') {
        try { document.dispatchEvent(new CustomEvent('finance:reload-vendor-credits')); } catch (e) {}
      }
    });
  });
})();
</script>
