<?php
require_once __DIR__ . '/_helpers.php';
$integ = isset($integ) && is_array($integ) ? $integ : array();
$title = (string) ($integ['title'] ?? 'Integration');
$kicker = (string) ($integ['kicker'] ?? 'Marketplace');
$blurb = (string) ($integ['blurb'] ?? '');
$cta = (string) ($integ['cta'] ?? 'Get Started');
$cards = isset($integ['cards']) && is_array($integ['cards']) ? $integ['cards'] : array();
?>
<section class="crm-page crm-leadchain" data-crm-module="<?= sales_e($integ['key'] ?? 'integ'); ?>">
  <button type="button" class="crm-leadchain-help" data-crm-toast="Help"><i data-lucide="circle-help"></i> Help</button>
  <div class="crm-leadchain-hero">
    <div class="crm-kicker"><?= sales_e($kicker); ?></div>
    <h1>Welcome to <?= sales_e($title); ?></h1>
    <p><?= sales_e($blurb); ?></p>
  </div>
  <div class="crm-leadchain-grid">
    <?php foreach ($cards as $card): ?>
      <article class="crm-card crm-leadchain-card">
        <span class="crm-leadchain-icon <?= sales_e($card['tone'] ?? 'is-green'); ?>"><i data-lucide="<?= sales_e($card['icon'] ?? 'plug'); ?>"></i></span>
        <h3><?= sales_e($card['title'] ?? ''); ?></h3>
        <p><?= sales_e($card['body'] ?? ''); ?></p>
      </article>
    <?php endforeach; ?>
  </div>
  <button type="button" class="crm-leadchain-cta" data-crm-toast="<?= sales_e($title); ?> connected"><?= sales_e($cta); ?></button>
</section>
