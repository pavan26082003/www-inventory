<?php
require_once __DIR__ . '/_helpers.php';
$trend = \App\Models\Sales\SalesDemoCatalog::revenueTrend();
$pipeline = \App\Models\Sales\SalesDemoCatalog::pipeline();
?>
<section class="crm-page" data-crm-module="analytics">
  <div class="crm-head">
    <div>
      <div class="crm-kicker">Analytics</div>
      <h1>Revenue analytics</h1>
      <p>A calm, Google-like analytics canvas for conversion, velocity and coverage.</p>
    </div>
    <div class="crm-seg">
      <button type="button" class="is-active">MTD</button>
      <button type="button">QTD</button>
      <button type="button">YTD</button>
    </div>
  </div>

  <div class="crm-kpis" style="grid-template-columns:repeat(4,minmax(0,1fr))">
    <article class="crm-card crm-kpi"><b>31.4%</b><em>Win rate</em></article>
    <article class="crm-card crm-kpi"><b>28 days</b><em>Average cycle</em></article>
    <article class="crm-card crm-kpi"><b>₹24.6 L</b><em>Average deal</em></article>
    <article class="crm-card crm-kpi"><b>19%</b><em>Lead → deal</em></article>
  </div>

  <div class="crm-grid-2">
    <article class="crm-card">
      <div class="crm-card-h"><h3>Won revenue trend</h3><span>Index</span></div>
      <div class="crm-trend">
        <?php foreach ($trend as $col): ?>
          <div class="crm-trend-col"><i style="height:<?= (int) $col['value']; ?>%"></i><span><?= sales_e($col['label']); ?></span></div>
        <?php endforeach; ?>
      </div>
    </article>
    <article class="crm-card">
      <div class="crm-card-h"><h3>Stage conversion</h3><span>This quarter</span></div>
      <div class="crm-funnel">
        <?php foreach ($pipeline as $row): ?>
          <div class="crm-funnel-row">
            <small><?= sales_e($row['stage']); ?></small>
            <div class="crm-bar"><i style="width:<?= (int) $row['value']; ?>%"></i></div>
            <small><?= (int) $row['count']; ?></small>
          </div>
        <?php endforeach; ?>
      </div>
    </article>
  </div>
</section>
