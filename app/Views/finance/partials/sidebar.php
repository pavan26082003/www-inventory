<?php defined('SYSTEMPATH') || exit('No direct script access allowed');
$ctx = isset($finance_context) && is_array($finance_context) ? $finance_context : array();
$brand = (string) ($ctx['brand_name'] ?? '');
$logo = (string) ($ctx['brand_logo_url'] ?? '');
$initial = strtoupper(substr(trim($brand), 0, 1));
if ($initial === '') { $initial = 'F'; }
?>
<aside class="fn-side" id="fnSide">
  <div class="fn-side-head">
    <a class="fn-brand" href="#home/dashboard" data-tip="<?= esc($brand !== '' ? $brand : 'Company') ?>">
      <?php if ($logo !== '') : ?>
        <img id="fnBrandLogo" src="<?= esc($logo) ?>" alt="">
        <span id="fnBrandInitials" class="fn-brand-fallback" hidden><?= esc($initial) ?></span>
      <?php else : ?>
        <img id="fnBrandLogo" alt="" hidden>
        <span id="fnBrandInitials" class="fn-brand-fallback"><?= esc($initial) ?></span>
      <?php endif; ?>
      <span class="fn-brand-copy">
        <strong><?= esc($brand !== '' ? $brand : 'Company') ?></strong>
        <small id="fnWorkspaceLabel">Home</small>
      </span>
    </a>
    <button type="button" class="fn-side-toggle" id="fnSideToggle" aria-label="Collapse sidebar" aria-expanded="true">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 6l-6 6 6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </button>
  </div>
  <div class="fn-side-scroll">
    <nav id="fnSideNav" aria-label="Workspace"></nav>
  </div>
</aside>
<div class="fn-side-tip" id="fnSideTip" hidden></div>
<div class="fn-backdrop" id="fnBackdrop" hidden></div>
