<?php /** Full-width read-only BOM preview (editable BOM planner is a later workflow). */ ?>
<div class="src-detail-shell src-bom-shell" data-detail-shell="bom">
  <header class="src-detail-header src-operations-detail-header">
    <div class="src-detail-title-wrap">
      <button type="button" class="src-btn src-detail-back" data-back-request-items><i data-lucide="arrow-left"></i> Back to Request Items</button>
      <div class="src-detail-title">
        <span class="src-hero-eyebrow">REQUESTS / MATERIAL PLANNING</span>
        <h2 data-drawer-title>BOM Preview</h2>
        <p data-drawer-subtitle>Read-only material requirements from the selected BOM</p>
      </div>
    </div>
    <button type="button" class="src-btn" data-close><i data-lucide="x"></i> Close</button>
  </header>
  <nav class="src-drawer-tabs" hidden></nav>
  <section class="src-drawer-body src-detail-body" data-drawer-body aria-live="polite"></section>
  <footer class="src-drawer-actions src-detail-actions" data-drawer-actions></footer>
</div>
