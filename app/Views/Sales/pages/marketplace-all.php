<?php
require_once __DIR__ . '/_helpers.php';
$apps = array(
    array('name' => 'Facebook Lead Chain', 'route' => 'integ-facebook', 'status' => 'Available', 'blurb' => 'Sync Lead Ads into CRM.'),
    array('name' => 'Google Workspace', 'route' => 'integ-google', 'status' => 'Installed', 'blurb' => 'Gmail, Calendar, Contacts.'),
    array('name' => 'Microsoft 365', 'route' => 'integ-microsoft', 'status' => 'Available', 'blurb' => 'Outlook, Teams, OneDrive.'),
    array('name' => 'LinkedIn', 'route' => 'integ-linkedin', 'status' => 'Available', 'blurb' => 'Lead Gen Forms and audiences.'),
    array('name' => 'TikTok', 'route' => 'integ-tiktok', 'status' => 'Update', 'blurb' => 'Instant Form leads and events.'),
    array('name' => 'Extension Builder', 'route' => 'integ-extension', 'status' => 'Installed', 'blurb' => 'Private widgets and functions.'),
);
$filter = isset($market_filter) ? $market_filter : 'all';
?>
<section class="crm-page" data-crm-module="marketplace">
  <div class="crm-head">
    <div>
      <div class="crm-kicker">Marketplace</div>
      <h1><?= sales_e($filter === 'installed' ? 'Installed' : ($filter === 'updates' ? 'Updates' : 'All extensions')); ?></h1>
      <p>Apps that sit under Marketplace — not mixed into CRM modules.</p>
    </div>
  </div>
  <div class="crm-report-grid">
    <?php foreach ($apps as $app):
      $status = strtolower($app['status']);
      if ($filter === 'installed' && $status !== 'installed') continue;
      if ($filter === 'updates' && $status !== 'update') continue;
    ?>
      <a class="crm-card crm-report" href="#<?= sales_e($app['route']); ?>">
        <span class="crm-badge" data-s="<?= sales_e($status); ?>"><?= sales_e($app['status']); ?></span>
        <h3><?= sales_e($app['name']); ?></h3>
        <p><?= sales_e($app['blurb']); ?></p>
      </a>
    <?php endforeach; ?>
  </div>
</section>
