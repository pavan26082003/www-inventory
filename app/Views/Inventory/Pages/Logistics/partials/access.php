<?php
$ctx = isset($inventory_context) && is_array($inventory_context) ? $inventory_context : array();
$perms = isset($ctx['permissions']) && is_array($ctx['permissions']) ? $ctx['permissions'] : array();
$ilgPolicy = \App\Services\Inventory\InventoryLogisticsAccess::class;
$canManage = $ilgPolicy::allows($ctx, 'prepare');
$canApprove = $ilgPolicy::allows($ctx, 'approve');
$canRecordReturn = $ilgPolicy::allows($ctx, 'record_return');
$canExit = $ilgPolicy::allows($ctx, 'exit');
$gateOnly = $ilgPolicy::gateOnly($ctx);
$api = rtrim(site_url('api/v1/inventory/logistics/handovers'), '/');
$ilgGet = array();
try {
    $ilgGet = service('request')->getGet() ?: array();
} catch (\Throwable $e) {
    $ilgGet = array();
}
$ilgFilter = isset($ilgGet['filter']) ? (string) $ilgGet['filter'] : '';
$ilgPanel = isset($ilgGet['panel']) ? (string) $ilgGet['panel'] : '';
$ilgOutward = isset($ilgGet['outward']) ? (int) $ilgGet['outward'] : 0;
$ilgHandoverId = isset($ilgGet['handover_id']) ? (int) $ilgGet['handover_id'] : 0;
$ilgAsset = base_url('Inventory_Assets');
