<link rel="stylesheet" href="<?= base_url('Inventory_Assets/css/warehouse-putaway.css') ?>?v=20260731-wms-v1">
<div class="wms-page" id="itemLocatorPage" data-wms-page="locator"
     data-workspace-url="<?= site_url('api/v1/inventory/warehouse-putaway/workspace') ?>"
     data-locator-url="<?= site_url('api/v1/inventory/warehouse-putaway/item-locator') ?>">
  <section class="wms-hero"><div class="wms-hero-copy"><span class="wms-eyebrow"><i data-lucide="map-pin"></i> Multi-location inventory search</span><h1 class="wms-title">Item Locator</h1><p class="wms-subtitle">Find every matching storage location by item, SKU, barcode, RFID, batch, serial, warehouse, hierarchy name, location type or location code.</p></div><div class="wms-actions"><button class="wms-btn" type="button" data-wms-refresh><i data-lucide="refresh-cw"></i> Refresh</button></div></section>
  <section class="wms-stats" data-wms-stats></section>
  <section class="wms-card"><div class="wms-card-head"><div><h2>Storage matches</h2><p>On hand, reserved and available quantities are shown per final location.</p></div></div><div class="wms-toolbar"><input class="wms-control wms-search" type="search" placeholder="Item, SKU, barcode, RFID, serial, batch or storage path" data-locator-search><select class="wms-select wms-filter" data-locator-warehouse><option value="">All warehouses</option></select><select class="wms-select wms-filter" data-locator-type><option value="">All location types</option></select><button class="wms-btn wms-btn-primary" type="button" data-locator-submit><i data-lucide="search"></i> Search</button></div><div data-locator-table><div class="wms-state"><div><i data-lucide="loader-circle"></i><br>Loading stock locations…</div></div></div></section>
  <div class="wms-toast" data-wms-toast></div>
</div>
<script src="<?= base_url('Inventory_Assets/js/warehouse-putaway.js') ?>?v=20260731-wms-v1"></script>
