<?php require_once __DIR__ . '/_helpers.php';
$title = isset($page_title) ? $page_title : ucwords(str_replace('-', ' ', (string) $active_page));
ams_page_header(
    $is_staff ? 'Staff view' : 'Admin / Manager',
    $title,
    'This module is ready for implementation. Controllers, models, and UI will be added next.'
);
?>
<section class="ams-section">
  <header class="ams-section-head"><span class="ams-dot orange"></span><h2>Coming soon</h2></header>
  <div class="ams-empty">No feature logic is wired for <strong><?= ams_safe($active_page) ?></strong> yet.</div>
</section>
