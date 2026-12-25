<?php
/** Existing Field Operations V1 Overview. Loads the approved Command Center skin. */
$field_operations_page_mode = 'overview';
?>
<?php require __DIR__ . '/field-operations.php'; ?>
<?php /* Load AFTER field-operations.php inline <style> so Overview stack rules win the cascade. */ ?>
<link rel="stylesheet" href="<?= htmlspecialchars(base_url('HRMS_Assets/css/field-operations-v1-command-center.css?v=20261117mapfirst1'), ENT_QUOTES, 'UTF-8'); ?>">
<style id="fo-overview-map-first-lock">
/* Map-first lock: soft page canvas, compact hero, elevated map workspace. No white page card. */
.fieldops-page[data-fieldops-page-mode="overview"] {
  gap: 0 !important;
  background: var(--fo-soft) !important;
  border: 0 !important;
  border-radius: 0 !important;
  box-shadow: none !important;
}
.fieldops-page[data-fieldops-page-mode="overview"] > .fieldops-head,
.fieldops-page[data-fieldops-page-mode="overview"] > .fieldops-stats {
  display: none !important;
}
.fieldops-page[data-fieldops-page-mode="overview"] .fo-overview.fo-command.fieldops-panel,
.fieldops-page[data-fieldops-page-mode="overview"] .fo-overview.fo-command.fieldops-panel.active {
  display: flex !important;
  flex-direction: column !important;
  gap: 12px !important;
  position: absolute !important;
  top: var(--fom-page-pad, 10px) !important;
  right: var(--fom-page-pad, 10px) !important;
  bottom: var(--fom-page-pad, 10px) !important;
  left: var(--fom-page-pad, 10px) !important;
  width: auto !important;
  height: auto !important;
  min-height: 0 !important;
  margin: 0 !important;
  padding: 0 !important;
  overflow: hidden !important;
  border: 0 !important;
  border-radius: 0 !important;
  background: transparent !important;
  box-shadow: none !important;
}
.fieldops-page[data-fieldops-page-mode="overview"] .fo-command-hero {
  position: relative !important;
  z-index: 3 !important;
  flex: 0 0 auto !important;
  align-self: stretch !important;
  overflow: hidden !important;
  background: var(--foc-surface, var(--fo-card)) !important;
  isolation: isolate !important;
}
.fieldops-page[data-fieldops-page-mode="overview"] .fo-command-workspace {
  position: relative !important;
  top: auto !important;
  right: auto !important;
  bottom: auto !important;
  left: auto !important;
  inset: auto !important;
  z-index: 1 !important;
  flex: 1 1 0 !important;
  align-self: stretch !important;
  width: 100% !important;
  min-width: 0 !important;
  min-height: 0 !important;
  height: 0 !important;
  margin: 0 !important;
  overflow: hidden !important;
  display: block !important;
  grid-template-columns: none !important;
  border: 1px solid var(--foc-line, var(--fo-border-card)) !important;
  border-radius: 8px !important;
  background: var(--fo-soft) !important;
  box-shadow: var(--fom-frame-shadow, var(--foc-shadow, var(--fo-shadow))) !important;
}
</style>

<link rel="stylesheet" href="<?= htmlspecialchars(base_url('HRMS_Assets/css/field-operations-mobile-overview.css?v=20261203webview1'), ENT_QUOTES, 'UTF-8'); ?>">
