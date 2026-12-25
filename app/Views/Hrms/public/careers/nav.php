<?php
/**
 * Top navigation. Expects $cp (company profile) and:
 *   $cp_nav = array(array('label'=>..,'href'=>..,'key'=>..), ...), $cp_active = key, $cp_cta = array('label'=>..,'href'=>..) | null
 */
$cp = cp_company($cp ?? array());
$cp_nav = is_array($cp_nav ?? null) ? $cp_nav : array();
$cp_active = (string) ($cp_active ?? '');
$cp_cta = is_array($cp_cta ?? null) ? $cp_cta : null;
$brandHref = $cp['careers_url'] !== '' ? $cp['careers_url'] : '#';
?>
<header class="cp-nav" data-cp-nav>
  <div class="cp-wrap cp-nav-in">
    <a class="cp-brand" href="<?= cp_e($brandHref) ?>" aria-label="<?= cp_e($cp['company_name']) ?> careers home">
      <?= cp_brandmark($cp, 'is-sm') ?>
      <span class="cp-brand-copy"><strong><?= cp_e($cp['company_name']) ?></strong><span>Careers</span></span>
    </a>
    <nav class="cp-links" id="cpLinks" aria-label="Careers navigation">
      <?php foreach ($cp_nav as $item): if (empty($item['href'])) { continue; } $on = (($item['key'] ?? '') === $cp_active); ?>
        <a class="cp-link<?= $on ? ' is-active' : '' ?>" href="<?= cp_e($item['href']) ?>"<?= $on ? ' aria-current="page"' : '' ?>><?= cp_e($item['label'] ?? '') ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="cp-nav-actions">
      <?php if ($cp_cta): ?><a class="cp-btn is-primary" href="<?= cp_e($cp_cta['href']) ?>"><?= cp_e($cp_cta['label']) ?></a><?php endif; ?>
      <button class="cp-icon-btn" type="button" data-cp-theme aria-label="Switch to dark theme" title="Toggle light or dark theme"><i data-lucide="moon" data-cp-theme-icon></i></button>
      <button class="cp-icon-btn cp-menu-btn" type="button" data-cp-menu aria-expanded="false" aria-controls="cpLinks" aria-label="Open menu"><i data-lucide="menu"></i></button>
    </div>
  </div>
</header>
