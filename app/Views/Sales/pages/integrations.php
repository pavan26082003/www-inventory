<?php
require_once __DIR__ . '/_helpers.php';
$items = \App\Models\Sales\Connectors\IntegrationRegistry::status(array(
    'integrations' => array(
        'hrms' => true,
        'inventory' => true,
        'finance' => true,
        'procurement' => true,
        'dms' => true,
    ),
));
?>
<section class="crm-page" data-crm-module="integrations">
  <div class="crm-head">
    <div>
      <div class="crm-kicker">Connected ERP</div>
      <h1>Integrations</h1>
      <p>Optional connectors. Failures retry quietly and never block a CRM save.</p>
    </div>
  </div>
  <div class="crm-integ">
    <?php foreach ($items as $item): ?>
      <article class="crm-card crm-integ-card">
        <span class="crm-kpi-icon"><i data-lucide="plug"></i></span>
        <div style="flex:1">
          <strong><?= sales_e($item['label']); ?></strong>
          <div><span class="crm-badge" data-s="<?= !empty($item['connected']) ? 'active' : 'draft'; ?>"><?= sales_e($item['status']); ?></span></div>
        </div>
        <button type="button" class="crm-switch<?= !empty($item['connected']) ? ' is-on' : ''; ?>" data-crm-switch aria-label="Toggle"><i></i></button>
      </article>
    <?php endforeach; ?>
  </div>
</section>
