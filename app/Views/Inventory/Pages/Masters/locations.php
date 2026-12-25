<?php
$permissions = isset($inventory_permissions) && is_array($inventory_permissions) ? $inventory_permissions : array();
$canManage = in_array('inventory.*', $permissions, true) || in_array('inventory.warehouse_location.manage', $permissions, true);
?>
<link rel="stylesheet" href="<?= base_url('Inventory_Assets/css/warehouse-putaway.css') ?>?v=20260731-wms-v1">
<div class="wms-page" id="warehouseLocationsPage" data-wms-page="locations" data-can-manage="<?= $canManage ? '1' : '0' ?>"
     data-workspace-url="<?= site_url('api/v1/inventory/warehouse-putaway/workspace') ?>"
     data-save-url="<?= site_url('api/v1/inventory/warehouse-putaway/locations/save') ?>"
     data-toggle-url="<?= site_url('api/v1/inventory/warehouse-putaway/locations/toggle') ?>"
     data-barcode-url="<?= site_url('api/v1/inventory/warehouse-putaway/locations/barcode') ?>">
  <section class="wms-hero">
    <div class="wms-hero-copy"><span class="wms-eyebrow"><i data-lucide="warehouse"></i> Warehouse foundation v1</span><h1 class="wms-title">Warehouse Locations</h1><p class="wms-subtitle">Build flexible storage hierarchies for receiving, zones, racks, shelves, bins, pallet positions, floor positions, bulk areas, secure cages, cold storage, QC Hold and Quarantine.</p></div>
    <div class="wms-actions"><button class="wms-btn" type="button" data-wms-refresh><i data-lucide="refresh-cw"></i> Refresh</button><?php if ($canManage): ?><button class="wms-btn wms-btn-primary" type="button" data-location-new><i data-lucide="plus"></i> New location</button><?php endif; ?></div>
  </section>
  <section class="wms-stats" data-wms-stats></section>
  <section class="wms-card">
    <div class="wms-card-head"><div><h2>Storage hierarchy</h2><p>A zone may be structural or explicitly configured to hold bulk stock.</p></div></div>
    <div class="wms-toolbar"><input class="wms-control wms-search" type="search" placeholder="Search code, name or complete storage path" data-location-search><select class="wms-select wms-filter" data-location-warehouse><option value="">All warehouses</option></select><select class="wms-select wms-filter" data-location-type><option value="">All location types</option></select><select class="wms-select wms-filter" data-location-status><option value="all">All statuses</option><option value="active">Active</option><option value="inactive">Inactive</option><option value="blocked">Blocked</option></select></div>
    <div data-location-table><div class="wms-state"><div><i data-lucide="loader-circle"></i><br>Loading warehouse locations…</div></div></div>
  </section>
  <div class="wms-backdrop" data-location-modal aria-hidden="true">
    <form class="wms-modal" data-location-form>
      <div class="wms-modal-head"><div><h2 data-location-modal-title>New storage location</h2><p>Keep exactly one active receiving-staging location per receiving warehouse. Putaway destinations remain separate.</p></div><button class="wms-btn" type="button" data-location-close aria-label="Close"><i data-lucide="x"></i></button></div>
      <div class="wms-modal-body"><div class="wms-form-grid">
        <input type="hidden" name="id">
        <label class="wms-field"><span>Warehouse</span><select class="wms-select" name="warehouse_id" required></select></label>
        <label class="wms-field"><span>Parent location</span><select class="wms-select" name="parent_id"><option value="">Root location</option></select></label>
        <label class="wms-field"><span>Location code</span><input class="wms-control" name="location_code" maxlength="100" placeholder="Auto-generated when blank"></label>
        <label class="wms-field"><span>Location name</span><input class="wms-control" name="location_name" maxlength="180" required></label>
        <label class="wms-field"><span>Location type</span><select class="wms-select" name="location_type" required></select></label>
        <label class="wms-field"><span>Status</span><select class="wms-select" name="status"><option value="active">Active</option><option value="inactive">Inactive</option><option value="blocked">Blocked</option><option value="archived">Archived</option></select></label>
        <label class="wms-field"><span>Capacity type</span><select class="wms-select" name="capacity_type"><option value="">Not limited</option><option value="quantity">Quantity</option><option value="weight">Weight</option><option value="volume">Volume</option><option value="area">Area</option><option value="pallets">Pallets</option></select></label>
        <label class="wms-field"><span>Quantity capacity</span><input class="wms-control" type="number" min="0" step="0.0001" name="capacity_quantity"></label>
        <label class="wms-field"><span>Weight capacity</span><input class="wms-control" type="number" min="0" step="0.0001" name="capacity_weight"></label>
        <label class="wms-field"><span>Volume capacity</span><input class="wms-control" type="number" min="0" step="0.0001" name="capacity_volume"></label>
        <label class="wms-field"><span>Area capacity</span><input class="wms-control" type="number" min="0" step="0.0001" name="capacity_area"></label>
        <label class="wms-field"><span>Pallet capacity</span><input class="wms-control" type="number" min="0" step="1" name="capacity_pallets"></label>
        <div class="wms-field wms-field-wide"><span>Location capabilities</span><div class="wms-checks">
          <label class="wms-check"><input type="checkbox" name="is_stock_holding"> Stock holding</label><label class="wms-check"><input type="checkbox" name="is_receiving_staging"> Default receiving staging</label><label class="wms-check"><input type="checkbox" name="is_qc_hold"> QC Hold</label><label class="wms-check"><input type="checkbox" name="is_quarantine"> Quarantine</label><label class="wms-check"><input type="checkbox" name="is_pickable"> Pickable</label><label class="wms-check"><input type="checkbox" name="is_putaway_enabled"> Putaway enabled</label><label class="wms-check"><input type="checkbox" name="secure_storage"> Secure storage</label><label class="wms-check"><input type="checkbox" name="cold_storage"> Cold storage</label><label class="wms-check"><input type="checkbox" name="hazardous_storage"> Hazardous storage</label>
        </div></div>
      </div><div class="wms-feedback" data-location-feedback hidden></div></div>
      <div class="wms-modal-foot"><button class="wms-btn" type="button" data-location-close>Cancel</button><button class="wms-btn wms-btn-primary" type="submit"><i data-lucide="save"></i> Save location</button></div>
    </form>
  </div>
  <div class="wms-toast" data-wms-toast></div>
</div>
<script src="<?= base_url('Inventory_Assets/js/warehouse-putaway.js') ?>?v=20260731-wms-v1"></script>
