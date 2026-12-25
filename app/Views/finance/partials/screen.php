<?php
$workspace = (string) ($workspace ?? '');
$page = (string) ($page ?? '');
$title = (string) ($title ?? '');
$tone = $workspace === 'accounting' ? 'is-tally' : ($workspace === 'finance' ? 'is-zoho' : 'is-home');
?>
<section class="fn-screen <?= esc($tone) ?>" data-workspace="<?= esc($workspace) ?>" data-page="<?= esc($page) ?>">
  <header class="fn-screen-head">
    <div>
      <p class="fn-kicker"><?= esc(ucfirst($workspace)) ?></p>
      <h1><?= esc($title) ?></h1>
    </div>
    <div class="fn-screen-actions" id="fnScreenActions"></div>
  </header>
  <div id="fnScreenBody" class="fn-screen-body"></div>
</section>
