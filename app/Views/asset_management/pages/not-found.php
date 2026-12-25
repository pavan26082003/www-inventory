<?php require_once __DIR__ . '/_helpers.php'; ?>
<section class="ams-state ams-page-unavailable" role="status" aria-labelledby="ams-not-found-title">
  <div class="ams-unavailable-card">
    <span class="ams-eyebrow">Asset Management</span>
    <h2 id="ams-not-found-title">Page not found</h2>
    <p>This workspace page is unavailable or the address is not recognized. Return to the dashboard or choose another item from the navigation.</p>
    <?php if (!empty($active_page)): ?>
      <p class="ams-unavailable-meta">Requested: <code><?= ams_safe($active_page) ?></code></p>
    <?php endif; ?>
    <div class="ams-head-actions" style="justify-content:center;margin-top:16px">
      <button type="button" class="ams-btn ams-btn-primary" data-page="dashboard"><span data-icon="layout-dashboard"></span>Back to dashboard</button>
    </div>
  </div>
</section>
