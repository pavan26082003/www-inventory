<?php /** Full-width Requests V2 detail page. Reuses existing Requests API. */ ?>
<div class="src-detail-shell" data-detail-shell="detail">
  <div class="src-detail-breadcrumb" aria-label="Breadcrumb">
    <button type="button" data-close>Requests</button>
    <span>/</span>
    <strong>Request Detail</strong>
  </div>

  <header class="src-detail-header src-operations-detail-header">
    <div class="src-detail-title-wrap">
      <span class="src-detail-hero-icon" aria-hidden="true"><i data-lucide="clipboard-list"></i></span>
      <div class="src-detail-title">
        <div class="src-detail-kicker">INVENTORY / REQUESTS</div>
        <h2 data-drawer-title>Request</h2>
        <p data-drawer-subtitle>Loading request…</p>
      </div>
    </div>

    <div class="src-detail-header-actions">
      <button type="button" class="src-btn src-detail-back" data-close><i data-lucide="arrow-left"></i> Back to Requests</button>
      <button type="button" class="src-btn src-detail-action" data-print-request><i data-lucide="printer"></i> Print</button>
      <button type="button" class="src-btn src-detail-action" data-export-request><i data-lucide="download"></i> Export</button>
      <div class="src-detail-more-wrap">
        <button type="button" class="src-btn src-detail-action src-icon-btn" data-detail-more-toggle aria-label="More request actions" aria-expanded="false"><i data-lucide="ellipsis"></i></button>
        <div class="src-detail-more-menu" data-detail-more-menu hidden>
          <button type="button" data-drawer-tab="items"><i data-lucide="boxes"></i> Item details</button>
          <button type="button" data-drawer-tab="fulfillment"><i data-lucide="truck"></i> Fulfillment</button>
          <button type="button" data-drawer-tab="bom_plans"><i data-lucide="layers"></i> BOM Plans</button>
          <button type="button" data-drawer-tab="activity"><i data-lucide="history"></i> Activity</button>
        </div>
      </div>
      <span class="src-chip" data-detail-status>Loading</span>
    </div>
  </header>

  <div class="src-detail-metrics src-operations-detail-metrics" data-detail-metrics aria-label="Request quantity summary"></div>

  <nav class="src-drawer-tabs src-detail-tabs" aria-label="Request details sections">
    <button type="button" class="active" data-drawer-tab="overview"><i data-lucide="layout-dashboard"></i> Overview</button>
    <button type="button" data-drawer-tab="items"><i data-lucide="boxes"></i> Items</button>
    <button type="button" data-drawer-tab="fulfillment"><i data-lucide="truck"></i> Fulfillment</button>
    <button type="button" data-drawer-tab="bom_plans"><i data-lucide="layers"></i> BOM Plans</button>
    <button type="button" data-drawer-tab="activity"><i data-lucide="history"></i> Activity</button>
  </nav>

  <section class="src-drawer-body src-detail-body" data-drawer-body aria-live="polite"></section>
  <footer class="src-drawer-actions src-detail-actions" data-drawer-actions></footer>
</div>
