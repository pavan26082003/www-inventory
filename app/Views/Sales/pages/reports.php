<?php require_once __DIR__ . '/_helpers.php'; ?>
<section class="crm-page" data-crm-module="reports">
  <div class="crm-head">
    <div>
      <div class="crm-kicker">Reports</div>
      <h1>Sales reports</h1>
      <p>Ready-made Zoho-style reports for pipeline, conversion, activities and billing.</p>
    </div>
    <button type="button" class="crm-btn" data-crm-create="Report"><i data-lucide="plus"></i> Custom report</button>
  </div>

  <div class="crm-report-grid">
    <?php
    $reports = array(
      array('Leads by source', 'Website, webinar, partner and outbound mix this quarter.', 'share-2'),
      array('Conversion funnel', 'Lead → MQL → SQL → Deal → Won with drop-off.', 'filter'),
      array('Pipeline by owner', 'Open value, weighted value and ageing per rep.', 'users'),
      array('Win / loss analysis', 'Closed deals with competitor and reason codes.', 'scale'),
      array('Activity completeness', 'Calls, meetings and follow-ups vs. SLA.', 'calendar-check'),
      array('Quote cycle time', 'Draft to accept, revisions, and stall points.', 'timer'),
      array('Order fulfilment', 'Confirmed vs shipped vs billed.', 'package-check'),
      array('Collections ageing', 'Invoice buckets: current, 1–30, 31–60, 60+.', 'wallet'),
      array('Campaign ROI', 'Spend, MQLs, pipeline created and CAC.', 'megaphone'),
    );
    foreach ($reports as $r):
    ?>
      <article class="crm-card crm-report" data-crm-toast="Opening <?= sales_e($r[0]); ?>">
        <span class="crm-kpi-icon"><i data-lucide="<?= sales_e($r[2]); ?>"></i></span>
        <h3><?= sales_e($r[0]); ?></h3>
        <p><?= sales_e($r[1]); ?></p>
      </article>
    <?php endforeach; ?>
  </div>
</section>
