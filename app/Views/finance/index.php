<?php defined('SYSTEMPATH') || exit('No direct script access allowed');
$ctx = isset($finance_context) && is_array($finance_context) ? $finance_context : array();
$boot = array(
    'api' => (string) ($api_base ?? ''),
    'pageBase' => rtrim(site_url('finance/page'), '/') . '/',
    'defaultHash' => (string) ($default_hash ?? 'home/dashboard'),
    'navigation' => isset($navigation) ? $navigation : array(),
    'context' => array(
        'brand_name' => (string) ($ctx['brand_name'] ?? ''),
        'brand_logo_url' => (string) ($ctx['brand_logo_url'] ?? ''),
        'profile_photo_url' => (string) ($ctx['profile_photo_url'] ?? ''),
        'role_name' => (string) ($ctx['role_name'] ?? ''),
        'display_name' => (string) ($ctx['display_name'] ?? ''),
        'branch_scope' => (string) ($ctx['branch_scope'] ?? ''),
        'active_branch_id' => (string) ($ctx['active_branch_id'] ?? ''),
        'authorized_branches' => isset($ctx['authorized_branches']) ? $ctx['authorized_branches'] : array(),
        'financial_year_id' => (int) ($ctx['financial_year_id'] ?? 0),
        'modules' => isset($ctx['modules']) ? $ctx['modules'] : array(),
    ),
);
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= esc($page_title ?? 'E-Factor Finance') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600&display=swap" rel="stylesheet">
  <?php $assetVersion = max(
      (int) @filemtime(FCPATH . 'finance_assets/js/finance.js'),
      (int) @filemtime(FCPATH . 'finance_assets/js/settings.js'),
      (int) @filemtime(FCPATH . 'finance_assets/js/voucher.js'),
      (int) @filemtime(FCPATH . 'finance_assets/js/setup.js'),
      (int) @filemtime(FCPATH . 'finance_assets/css/finance.css'),
      (int) @filemtime(FCPATH . 'finance_assets/css/settings.css')
  ); ?>
  <link rel="stylesheet" href="<?= esc($asset_base ?? '') ?>css/finance.css?v=<?= $assetVersion ?>">
  <link rel="stylesheet" href="<?= esc($asset_base ?? '') ?>css/settings.css?v=<?= $assetVersion ?>">
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js"></script>
</head>
<body>
  <div class="fn-app" id="fnApp">
    <script>try{if(localStorage.getItem('finance.sidebar.collapsed')==='1'){document.getElementById('fnApp').classList.add('is-side-collapsed');}}catch(e){}</script>
    <?php echo view('Finance/partials/sidebar', get_defined_vars()); ?>
    <section class="fn-maincol">
      <?php echo view('Finance/partials/header', get_defined_vars()); ?>
      <main class="fn-main" id="fnMain"></main>
    </section>
  </div>
  <?php echo view('Finance/partials/footer'); ?>
  <div class="fn-modal" id="fnModal" hidden>
    <div class="fn-dialog" role="dialog" aria-modal="true">
      <header><strong id="fnModalTitle">Create</strong><button type="button" id="fnModalClose">Close</button></header>
      <div id="fnModalBody"></div>
    </div>
  </div>
  <script>window.FN = <?= json_encode($boot) ?>;</script>
  <script src="<?= esc($asset_base ?? '') ?>js/settings.js?v=<?= $assetVersion ?>"></script>
  <script src="<?= esc($asset_base ?? '') ?>js/setup.js?v=<?= $assetVersion ?>"></script>
  <script src="<?= esc($asset_base ?? '') ?>js/voucher.js?v=<?= $assetVersion ?>"></script>
  <script src="<?= esc($asset_base ?? '') ?>js/finance.js?v=<?= $assetVersion ?>"></script>
</body>
</html>
