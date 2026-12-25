<?php
require_once __DIR__ . '/_helpers.php';
$flow = \App\Models\Sales\SalesWorkflowConfig::flowLabels();
?>
<section class="crm-page" data-crm-module="workflow">
  <div class="crm-head">
    <div>
      <div class="crm-kicker">Automation</div>
      <h1>Workflow & blueprints</h1>
      <p>Stage rules that keep CRM data clean — lead to cash, without noisy admin.</p>
    </div>
    <button type="button" class="crm-btn" data-crm-create="Blueprint"><i data-lucide="plus"></i> New blueprint</button>
  </div>

  <?php foreach ($flow as $entity => $steps): ?>
    <article class="crm-card">
      <div class="crm-card-h">
        <h3><?= sales_e(ucfirst($entity)); ?> blueprint</h3>
        <span><?= count($steps); ?> stages</span>
      </div>
      <div class="crm-flow">
        <?php foreach ($steps as $i => $step): ?>
          <div class="crm-flow-step"><?= ($i + 1); ?>. <?= sales_e($step); ?><em><?= $i === 0 ? 'Entry' : ($i === count($steps) - 1 ? 'Exit' : 'Transition'); ?></em></div>
          <?php if ($i < count($steps) - 1): ?><i data-lucide="chevron-right"></i><?php endif; ?>
        <?php endforeach; ?>
      </div>
    </article>
  <?php endforeach; ?>
</section>
