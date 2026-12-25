<?php
/** Shared footer. Expects $cp and optional $cp_footer_note. */
$cp = cp_company($cp ?? array());
?>
<footer class="cp-footer">
  <div class="cp-wrap cp-footer-in">
    <div><strong><?= cp_e($cp['company_name']) ?> Careers</strong> · Powered by eFactor HRMS<?php if (!empty($cp_footer_note)): ?> · <?= cp_e($cp_footer_note) ?><?php endif; ?></div>
    <div class="cp-footer-links">
      <?php if ($cp['careers_url'] !== ''): ?><a href="<?= cp_e($cp['careers_url']) ?>">All open roles</a><?php endif; ?>
      <?php if ($cp['website_url'] !== ''): ?><a href="<?= cp_e($cp['website_url']) ?>" target="_blank" rel="noopener">Company website</a><?php endif; ?>
      <?php if ($cp['contact_email'] !== ''): ?><a href="mailto:<?= cp_e($cp['contact_email']) ?>">Contact HR</a><?php endif; ?>
    </div>
  </div>
</footer>
<script src="<?= base_url('HRMS_Assets/js/careers-public.js') ?>?v=20261211"></script>