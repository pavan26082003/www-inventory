<?php
/** Simplified Inventory Request Center. PHP 7.4.33 compatible. */
$ctx = isset($inventory_context) && is_array($inventory_context) ? $inventory_context : array();
$apiBase = rtrim(site_url('api/v1/inventory/requests'), '/');
$qs = http_build_query(array('user_id'=>(int)($ctx['user_id']??0),'brand_id'=>\App\Services\ERP\CanonicalBrandId::grantBrandKey($ctx['brand_id'] ?? ''),'branch_id'=>\App\Services\ERP\FactorBranchId::normalize($ctx['branch_id']??0),'appuser'=>(string)($ctx['email']??'')));
$csrfName = function_exists('csrf_token') ? (string) csrf_token() : 'rise_csrf_token';
$csrfHash = function_exists('csrf_hash') ? (string) csrf_hash() : '';
$csrfHeader = function_exists('csrf_header') ? (string) csrf_header() : 'X-CSRF-TOKEN';
?>
<section class="src" id="simplifiedRequestCenter" data-api-base="<?= esc($apiBase) ?>" data-api-query="<?= esc($qs) ?>" data-user-id="<?= (int)($ctx['user_id']??0) ?>" data-inventory-url="<?= esc(site_url('inventory')) ?>" data-xlsx-src="<?= esc(base_url('Inventory_Assets/js/xlsx.full.min.js') . '?v=0.18.5') ?>" data-csrf-name="<?= esc($csrfName) ?>" data-csrf-hash="<?= esc($csrfHash) ?>" data-csrf-header="<?= esc($csrfHeader) ?>">
<link rel="stylesheet" href="<?= esc(base_url('Inventory_Assets/css/requests-v2.css')) ?>?v=20261101-design-a-3">
<link rel="stylesheet" href="<?= esc(base_url('Inventory_Assets/css/requests-new.css')) ?>?v=20261101-design-a-3">
<link rel="stylesheet" href="<?= esc(base_url('Inventory_Assets/css/requests-operations.css')) ?>?v=20261125-codes-pages">
<header class="src-head src-operations-hero" aria-label="Inventory request workspace">
  <div class="src-hero-copy">
    <span class="src-hero-mark" aria-hidden="true"><i data-lucide="clipboard-list"></i></span>
    <div class="src-hero-body">
      <span class="src-hero-eyebrow">INVENTORY / REQUESTS</span>
      <h1>Inventory Requests</h1>
      <p>Manage stock requests, approvals and fulfillment in one place.</p>
    </div>
  </div>
  <div class="src-hero-actions">
    <button type="button" class="src-btn src-refresh-btn" data-refresh aria-label="Refresh requests"><i data-lucide="refresh-cw"></i><span>Refresh</span></button>
    <button type="button" class="src-btn src-new-shortcut" data-go-new><i data-lucide="plus"></i><span>New Stock Request</span></button>
  </div>
</header>
<section class="src-workspace-kpis" aria-label="Request workspace summary">
  <article class="src-kpi"><span class="src-kpi-icon"><i data-lucide="files" aria-hidden="true"></i></span><div><span>Loaded Requests</span><strong data-hero-metric="loaded">—</strong><small>Records in this workspace</small></div><span class="src-mini-bars" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span></article>
  <article class="src-kpi"><span class="src-kpi-icon"><i data-lucide="clock-3" aria-hidden="true"></i></span><div><span>Awaiting Review</span><strong data-hero-metric="pending">—</strong><small>Submitted and pending</small></div><span class="src-mini-bars" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span></article>
  <article class="src-kpi"><span class="src-kpi-icon"><i data-lucide="check-circle-2" aria-hidden="true"></i></span><div><span>Approved</span><strong data-hero-metric="approved">—</strong><small>Ready for fulfillment</small></div><span class="src-mini-bars" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span></article>
  <article class="src-kpi"><span class="src-kpi-icon"><i data-lucide="layers" aria-hidden="true"></i></span><div><span>Partial Issues</span><strong data-hero-metric="partial">—</strong><small>Partly issued</small></div><span class="src-mini-bars" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span></article>
  <article class="src-kpi"><span class="src-kpi-icon"><i data-lucide="alert-triangle" aria-hidden="true"></i></span><div><span>Shortage Risk</span><strong data-hero-metric="shortage">—</strong><small>Stock still short</small></div><span class="src-mini-bars" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span></article>
</section>
<nav class="src-tabs" aria-label="Request Center sections">
  <button type="button" class="src-tab active" data-page-tab="new"><i data-lucide="shopping-cart"></i><span>New Request</span></button>
  <button type="button" class="src-tab" data-page-tab="incoming"><i data-lucide="inbox"></i><span>Incoming Requests</span><b class="src-tab-count" data-tab-count="incoming" hidden>0</b></button>
  <button type="button" class="src-tab" data-page-tab="mine"><i data-lucide="clipboard-list"></i><span>My Requests</span><b class="src-tab-count" data-tab-count="mine" hidden>0</b></button>
  <button type="button" class="src-tab" data-page-tab="fulfillment"><i data-lucide="package-check"></i><span>Fulfillment</span><b class="src-tab-count" data-tab-count="fulfillment" hidden>0</b></button>
  <button type="button" class="src-tab" data-page-tab="completed"><i data-lucide="check-circle-2"></i><span>Completed</span><b class="src-tab-count" data-tab-count="completed" hidden>0</b></button>
</nav>
<main data-view><div class="src-empty">Loading Request Center...</div></main>
<section class="src-full-detail" data-detail-page hidden aria-label="Request details"></section>
<div class="src-toast" data-toast role="status" aria-live="polite"></div>
<template data-requests-template="detail">
<?= view('Inventory/Pages/Requests/pages/request_detail') ?>
</template>
<template data-requests-template="bom">
<?= view('Inventory/Pages/Requests/pages/bom_planner') ?>
</template>
<template data-requests-template="new">
<?= view('Inventory/Pages/Requests/pages/new_request') ?>
</template>
<template data-requests-template="incoming">
<?= view('Inventory/Pages/Requests/pages/incoming_requests') ?>
</template>
<template data-requests-template="mine">
<?= view('Inventory/Pages/Requests/pages/my_requests') ?>
</template>
<template data-requests-template="fulfillment">
<?= view('Inventory/Pages/Requests/pages/fulfillment') ?>
</template>
<template data-requests-template="completed">
<?= view('Inventory/Pages/Requests/pages/completed') ?>
</template>
</section>
<script src="<?= esc(base_url('Inventory_Assets/js/requests-v2/main.js')) ?>?v=20261125-codes-pages"></script>
