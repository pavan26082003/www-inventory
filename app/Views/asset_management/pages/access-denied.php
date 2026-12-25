<?php require_once __DIR__ . '/_helpers.php'; ?>
<section class="ams-state ams-page-unavailable" role="alert" aria-labelledby="ams-access-denied-title">
  <div class="ams-unavailable-card">
    <span class="ams-eyebrow">Asset Management</span>
    <h2 id="ams-access-denied-title">Permission denied</h2>
    <p>You do not have access to open this page with your current Asset Management role. Contact an administrator if you need additional rights.</p>
    <?php if (!empty($active_page)): ?>
      <p class="ams-unavailable-meta">Requested: <code><?= ams_safe($active_page) ?></code></p>
    <?php endif; ?>
    <div class="ams-head-actions" style="justify-content:center;margin-top:16px">
      <button type="button" class="ams-btn ams-btn-secondary" data-page="dashboard"><span data-icon="layout-dashboard"></span>Back to dashboard</button>
    </div>
  </div>
</section>
