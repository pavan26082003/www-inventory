<?php
/** Enterprise Clean / Outwards V2: one Inventory shell page, modular role-aware partial views. */
$ctx = isset($inventory_context) && is_array($inventory_context) ? $inventory_context : array();
$perms = isset($inventory_permissions) && is_array($inventory_permissions) ? $inventory_permissions : array();
$manager = in_array('inventory.*',$perms,true) || in_array('inventory.outwards.manage',$perms,true);
$canView = in_array('inventory.*',$perms,true) || in_array('inventory.outwards.view',$perms,true);
$canExecute = in_array('inventory.*',$perms,true) || in_array('inventory.outwards.execute',$perms,true);
$canHandover = in_array('inventory.*',$perms,true) || in_array('inventory.outwards.handover',$perms,true);
$query = http_build_query(array('brand_id'=>\App\Services\ERP\CanonicalBrandId::grantBrandKey($ctx['brand_id'] ?? ''), 'branch_id'=>(string)($ctx['branch_id']??'')));
?>
<link rel="stylesheet" href="<?= esc(base_url('Inventory_Assets/css/outwards-v2.css')) ?>?v=20261127-drawer-ui">
<section id="invOutwardsV2" class="outv2" data-api="<?= esc(site_url('api/v1/inventory/outwards')) ?>" data-stock-api="<?= esc(site_url('api/v1/inventory/stock-control/dropdowns')) ?>" data-query="<?= esc($query) ?>" data-manager="<?= $manager?'1':'0' ?>" data-can-execute="<?= (!$manager && $canExecute)?'1':'0' ?>" data-can-handover="<?= ($manager && $canHandover)?'1':'0' ?>" data-logistics-page="logistics-challan-new" data-csrf-name="<?= esc(function_exists('csrf_token') ? csrf_token() : 'rise_csrf_token') ?>" data-csrf-hash="<?= esc(function_exists('csrf_hash') ? csrf_hash() : '') ?>" data-csrf-header="<?= esc(function_exists('csrf_header') ? csrf_header() : 'X-CSRF-TOKEN') ?>">
<?php if (!$canView): ?>
    <div class="outv2-card outv2-padding">You do not have the Outwards workspace permission. Contact your Inventory administrator.</div>
<?php else: ?>
    <header class="outv2-head">
      <div class="outv2-head-title"><div class="outv2-head-icon"><i data-lucide="package-minus"></i></div>
        <div><span class="outv2-kicker">INVENTORY / OUTWARDS</span><h1>Outwards Management</h1><p><?= $manager?'Assign picking, review submitted work, and confirm the stock issue.':'Claim a picking task, reserve the quantities, and submit them for review.' ?></p></div>
      </div>
      <div class="outv2-head-actions"><button type="button" class="outv2-btn" data-action="refresh"><i data-lucide="refresh-cw"></i> Refresh</button>
        <?php if ($manager): ?><button type="button" class="outv2-btn primary" data-action="manual"><i data-lucide="plus"></i> New Manual Outward</button><?php endif; ?>
      </div>
    </header>
    <div id="outv2Alert" class="outv2-alert" role="status" aria-live="polite" hidden></div>
    <div id="outv2ListArea">
      <div class="outv2-metrics" id="outv2Metrics">
        <div class="outv2-metric"><span class="outv2-metric-icon blue"><i data-lucide="clipboard-list"></i></span><div><strong id="outv2CountReady">—</strong><small><?= $manager ? 'Approved Requests' : 'Available Tasks' ?></small></div></div>
        <div class="outv2-metric"><span class="outv2-metric-icon violet"><i data-lucide="package-search"></i></span><div><strong id="outv2CountPicking">—</strong><small>Active Picking</small></div></div>
        <div class="outv2-metric"><span class="outv2-metric-icon green"><i data-lucide="package-check"></i></span><div><strong id="outv2CountPosted">—</strong><small>Issued</small></div></div>
        <div class="outv2-metric"><span class="outv2-metric-icon orange"><i data-lucide="layers"></i></span><div><strong id="outv2CountPartial">—</strong><small><?= $manager ? 'Pending Reviews' : 'Needs Correction' ?></small></div></div>
        <?php if ($manager): ?><div class="outv2-metric"><span class="outv2-metric-icon red"><i data-lucide="alert-circle"></i></span><div><strong id="outv2CountExceptions">—</strong><small>Exceptions</small></div></div><?php endif; ?>
      </div>
      <?php if ($manager): ?><?= view('Inventory/Pages/Outwards/partials/manager') ?><?php else: ?><?= view('Inventory/Pages/Outwards/partials/employee') ?><?php endif; ?>
      <div class="outv2-card outv2-worklist">
        <div class="outv2-toolbar"><label class="outv2-search"><i data-lucide="search"></i><input id="outv2Search" placeholder="Search request, outward, department..." autocomplete="off"></label>
        <select id="outv2Warehouse" class="outv2-select"><option value="">All Warehouses</option></select>
        <select id="outv2Status" class="outv2-select"><option value="">All Statuses</option><option value="available">Available</option><option value="in_progress">Picking</option><option value="submitted">Pending Review</option><option value="ready_to_post">Approved to Issue</option><option value="needs_correction">Correction Needed</option><option value="posted">Issued</option><option value="cancelled">Cancelled</option></select>
        <button type="button" class="outv2-btn" data-action="clear">Clear</button></div>
        <div class="outv2-table-area" id="outv2TableArea"><div class="outv2-empty">Loading Outwards...</div></div>
        <div class="outv2-footer"><small id="outv2TableCount">—</small><small>Factor branch-scoped · Stock deducted at confirmed handover only</small></div>
      </div>
    </div>
    <div id="outv2DetailArea" hidden><?= view('Inventory/Pages/Outwards/partials/execution', array('manager'=>$manager, 'canExecute'=>$canExecute, 'canHandover'=>$canHandover)) ?></div>
    <?php if ($manager): ?>
    <div id="outv2ManualLayer" class="outv2-drawer-layer" hidden>
      <div class="outv2-drawer-backdrop" data-action="manual-close"></div>
      <aside class="outv2-drawer" role="dialog" aria-modal="true" aria-label="New manual outward">
        <div class="outv2-drawer-head"><div><h3>New Manual Outward</h3><p>Add every item on this issue. Stock is not deducted until the issue is confirmed.</p></div><button class="outv2-icon-btn" data-action="manual-close" type="button" aria-label="Close"><i data-lucide="x"></i></button></div>
        <form id="outv2ManualForm" class="outv2-drawer-form">
          <div class="outv2-drawer-body">
            <section class="outv2-form-section"><div class="outv2-section-title"><span>1</span> Issue</div><label>Warehouse <select name="warehouse_id" id="outv2ManualWarehouse" required></select></label><label>Reference / reason <input name="reference" id="outv2ManualReference" maxlength="120" required placeholder="e.g. Maintenance supplies"></label></section>
            <section class="outv2-form-section"><div class="outv2-inline-head"><div class="outv2-section-title"><span>2</span> Items</div><button class="outv2-btn" type="button" data-action="manual-add"><i data-lucide="plus"></i> Add item</button></div><div id="outv2ManualLines" class="outv2-line-list"></div><p class="outv2-line-note">One line per item. Repeated items should be combined. This creates a draft only.</p></section>
          </div>
          <div class="outv2-drawer-foot"><button class="outv2-btn" data-action="manual-close" type="button">Cancel</button><button class="outv2-btn primary" type="submit">Create Draft</button></div>
        </form>
      </aside>
    </div>
    <?php endif; ?>
<?php endif; ?>
</section>
<script src="<?= esc(base_url('Inventory_Assets/js/outwards-v2.js')) ?>?v=20261127-drawer-ui"></script>
