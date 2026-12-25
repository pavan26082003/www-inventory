<?php
require_once __DIR__ . '/_helpers.php';
$groups = \App\Models\Sales\SalesDemoCatalog::setupGroups();
$linked = array(
    'Blueprint' => '#workflow',
    'Social' => '#social',
    'Webforms' => '#leads',
    'Pipelines' => '#deals',
    'Customize Home page' => '#dashboard',
    'Import' => '#leads',
    'Workflow Rules' => '#workflow',
);
?>
<section class="crm-page" data-crm-module="settings">
  <div class="crm-setup-top">
    <div>
      <div class="crm-kicker">CRM</div>
      <h1>Setup</h1>
    </div>
    <label class="crm-setup-search">
      <i data-lucide="search"></i>
      <input type="search" placeholder="Search setup" data-setup-search>
    </label>
    <button type="button" class="crm-btn-ghost" data-crm-toast="Setup layout saved">Customize Setup</button>
  </div>

  <div class="crm-setup-banner">
    <div style="display:flex;align-items:center;gap:12px">
      <span class="crm-kpi-icon"><i data-lucide="rocket"></i></span>
      <div>
        <strong>Set up your CRM</strong>
        <span>Users, security, channels, automation and Zia — same map as Zoho Setup.</span>
      </div>
    </div>
    <button type="button" class="crm-btn" data-crm-toast="Guided setup started">Continue</button>
  </div>

  <div class="crm-setup-grid">
    <?php foreach ($groups as $group):
      $search = strtolower($group['title'] . ' ' . implode(' ', $group['items']));
    ?>
      <article class="crm-card crm-setup-card" data-setup-card data-search="<?= sales_e($search); ?>">
        <h3><?= sales_e($group['title']); ?></h3>
        <?php foreach ($group['items'] as $item):
          $href = isset($linked[$item]) ? $linked[$item] : '';
        ?>
          <?php if ($href !== ''): ?>
            <a href="<?= sales_e($href); ?>" data-setup-item><?= sales_e($item); ?></a>
          <?php else: ?>
            <button type="button" data-setup-item data-crm-toast="Opening <?= sales_e($item); ?>"><?= sales_e($item); ?></button>
          <?php endif; ?>
        <?php endforeach; ?>
      </article>
    <?php endforeach; ?>
  </div>
</section>
