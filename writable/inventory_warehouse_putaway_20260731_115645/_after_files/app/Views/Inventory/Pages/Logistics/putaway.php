<?php
$permissions = isset($inventory_permissions) && is_array($inventory_permissions) ? $inventory_permissions : array();
$canAssign = in_array('inventory.*', $permissions, true) || in_array('inventory.putaway.assign', $permissions, true);
$canConfirm = in_array('inventory.*', $permissions, true) || in_array('inventory.putaway.confirm', $permissions, true);
?>
<link rel="stylesheet" href="<?= base_url('Inventory_Assets/css/warehouse-putaway.css') ?>?v=20260731-wms-v1">
<div class="wms-page" id="putawayPage" data-wms-page="putaway" data-can-assign="<?= $canAssign ? '1' : '0' ?>" data-can-confirm="<?= $canConfirm ? '1' : '0' ?>"
     data-workspace-url="<?= site_url('api/v1/inventory/warehouse-putaway/workspace') ?>"
     data-list-url="<?= site_url('api/v1/inventory/warehouse-putaway/tasks') ?>"
     data-create-url="<?= site_url('api/v1/inventory/warehouse-putaway/tasks/create') ?>"
     data-assign-url="<?= site_url('api/v1/inventory/warehouse-putaway/tasks/assign') ?>"
     data-confirm-url="<?= site_url('api/v1/inventory/warehouse-putaway/tasks/confirm') ?>">
  <section class="wms-hero"><div class="wms-hero-copy"><span class="wms-eyebrow"><i data-lucide="route"></i> Inbound storage control</span><h1 class="wms-title">Inbound Putaway</h1><p class="wms-subtitle">Accepted stock remains unavailable in receiving staging until every confirmed allocation posts through the official Inventory stock-in service.</p></div><div class="wms-actions"><button class="wms-btn" type="button" data-wms-refresh><i data-lucide="refresh-cw"></i> Refresh</button><?php if ($canAssign): ?><input class="wms-control" type="number" min="1" placeholder="Inbound ID" data-putaway-inbound><button class="wms-btn wms-btn-primary" type="button" data-putaway-create><i data-lucide="plus"></i> Create task</button><?php endif; ?></div></section>
  <section class="wms-stats" data-wms-stats></section>
  <section class="wms-card"><div class="wms-card-head"><div><h2>Putaway queue</h2><p>Split accepted quantities across one or more valid storage destinations.</p></div></div><div class="wms-toolbar"><input class="wms-control wms-search" type="search" placeholder="Search task, inbound, item or destination" data-putaway-search><select class="wms-select wms-filter" data-putaway-status><option value="all">All statuses</option><option value="pending">Pending</option><option value="assigned">Assigned</option><option value="in_progress">In progress</option><option value="partially_putaway">Partially putaway</option><option value="completed">Completed</option><option value="blocked">Blocked</option><option value="exception">Exception</option></select></div><div data-putaway-list><div class="wms-state"><div><i data-lucide="loader-circle"></i><br>Loading putaway tasks…</div></div></div></section>
  <div class="wms-toast" data-wms-toast></div>
</div>
<script src="<?= base_url('Inventory_Assets/js/warehouse-putaway.js') ?>?v=20260731-wms-v1"></script>
