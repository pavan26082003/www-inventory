<?php defined('SYSTEMPATH') || exit('No direct script access allowed');
$catalog = (new \App\Services\Finance\Setup\FinanceSetupService())->catalog();
$icons = array(
    'organization' => 'building-2',
    'items' => 'package',
    'contacts' => 'users',
    'sales' => 'receipt',
    'purchases' => 'shopping-cart',
    'expenses' => 'wallet',
    'payments' => 'credit-card',
    'customization' => 'sliders-horizontal',
    'templates' => 'file-text',
    'automation' => 'workflow',
    'integrations' => 'plug',
);
?>
<section class="fn-screen is-zoho zs-screen" data-workspace="<?= esc($workspace ?? 'finance') ?>" data-page="<?= esc($page ?? 'settings') ?>">
  <div id="fnScreenBody" class="fn-screen-body">
    <div class="zs" data-setup-root="finance">
      <header class="zs-top">
        <div class="zs-brand">
          <i data-lucide="settings"></i>
          <div>
            <strong>All Settings</strong>
            <span>Finance</span>
          </div>
        </div>
        <label class="zs-search">
          <i data-lucide="search"></i>
          <input type="search" data-setup-search placeholder="Search settings">
        </label>
        <a class="zs-close" href="#finance/dashboard"><i data-lucide="x"></i><span>Close Settings</span></a>
      </header>
      <div class="zs-body">
        <nav class="zs-nav" aria-label="Finance settings">
          <?php foreach ($catalog as $section) : ?>
            <div class="zs-nav-group" data-setup-card="<?= esc($section['title']) ?>">
              <p><i data-lucide="<?= esc($icons[$section['id']] ?? 'circle') ?>"></i><?= esc($section['title']) ?></p>
              <?php foreach ($section['items'] as $item) : ?>
                <button type="button" data-setup-open="<?= esc($item['id']) ?>">
                  <span><?= esc($item['label']) ?></span>
                </button>
              <?php endforeach; ?>
            </div>
          <?php endforeach; ?>
        </nav>
        <div class="zs-content">
          <div data-setup-home>
            <h1>Finance settings</h1>
            <p class="fn-note">Choose a setting. Each page saves on its own and does not change posted accounts.</p>
            <div class="zs-grid">
              <?php foreach ($catalog as $section) : ?>
                <section class="zs-card">
                  <h2><i data-lucide="<?= esc($icons[$section['id']] ?? 'circle') ?>"></i><?= esc($section['title']) ?></h2>
                  <?php foreach ($section['items'] as $item) : ?>
                    <button type="button" data-setup-open="<?= esc($item['id']) ?>"><?= esc($item['label']) ?><i data-lucide="chevron-right"></i></button>
                  <?php endforeach; ?>
                </section>
              <?php endforeach; ?>
            </div>
          </div>
          <div data-setup-detail hidden></div>
        </div>
      </div>
    </div>
  </div>
</section>
