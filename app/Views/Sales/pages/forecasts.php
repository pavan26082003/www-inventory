<?php
require_once __DIR__ . '/_helpers.php';
$owners = \App\Models\Sales\SalesDemoCatalog::owners();
$pipeline = \App\Models\Sales\SalesDemoCatalog::pipeline();
?>
<section class="crm-page" data-crm-module="forecasts">
  <div class="crm-head">
    <div>
      <div class="crm-kicker">Forecasts</div>
      <h1>Q3 revenue forecast</h1>
      <p>Commit, best case and pipeline coverage against quota — the Zoho Forecasts board, simplified.</p>
    </div>
    <div class="crm-head-actions">
      <button type="button" class="crm-btn-ghost" data-crm-toast="Forecast exported">Export</button>
      <button type="button" class="crm-btn" data-crm-toast="Forecast locked">Lock period</button>
    </div>
  </div>

  <div class="crm-kpis" style="grid-template-columns:repeat(4,minmax(0,1fr))">
    <article class="crm-card crm-kpi"><div class="crm-kpi-top"><span class="crm-kpi-icon"><i data-lucide="target"></i></span></div><b>₹6.40 Cr</b><em>Quota</em></article>
    <article class="crm-card crm-kpi"><div class="crm-kpi-top"><span class="crm-kpi-icon"><i data-lucide="check-circle-2"></i></span><span class="crm-delta">77%</span></div><b>₹4.90 Cr</b><em>Commit</em></article>
    <article class="crm-card crm-kpi"><div class="crm-kpi-top"><span class="crm-kpi-icon"><i data-lucide="sparkles"></i></span></div><b>₹7.20 Cr</b><em>Best case</em></article>
    <article class="crm-card crm-kpi"><div class="crm-kpi-top"><span class="crm-kpi-icon"><i data-lucide="layers"></i></span><span class="crm-delta">3.2x</span></div><b>₹18.4 Cr</b><em>Coverage</em></article>
  </div>

  <div class="crm-grid-2">
    <article class="crm-card">
      <div class="crm-card-h"><h3>Coverage by stage</h3><span>Open pipeline</span></div>
      <div class="crm-funnel">
        <?php foreach ($pipeline as $row): ?>
          <div class="crm-funnel-row">
            <small><?= sales_e($row['stage']); ?></small>
            <div class="crm-bar"><i style="width:<?= (int) $row['value']; ?>%"></i></div>
            <small><?= sales_e($row['amount']); ?></small>
          </div>
        <?php endforeach; ?>
      </div>
    </article>
    <article class="crm-card">
      <div class="crm-card-h"><h3>Rep forecast</h3><span>Commit / quota</span></div>
      <div class="crm-list">
        <?php
        $commits = array('₹1.80 Cr', '₹1.20 Cr', '₹0.72 Cr', '₹0.68 Cr', '₹0.50 Cr');
        $pcts = array(92, 81, 74, 70, 66);
        foreach ($owners as $i => $owner):
        ?>
          <div class="crm-list-item">
            <span class="crm-avatar t-<?= sales_e($owner['tone']); ?>"><?= sales_e($owner['initials']); ?></span>
            <div><strong><?= sales_e($owner['name']); ?></strong><span><?= sales_e($owner['role']); ?></span></div>
            <b><?= sales_e($commits[$i]); ?> · <?= (int) $pcts[$i]; ?>%</b>
          </div>
        <?php endforeach; ?>
      </div>
    </article>
  </div>
</section>
