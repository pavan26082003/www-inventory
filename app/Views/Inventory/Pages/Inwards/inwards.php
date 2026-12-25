<?php
/** Inwards V2: one sidebar entry, modular role-aware partials; separate from direct Stock In. */
$ctx = isset($inventory_context) && is_array($inventory_context) ? $inventory_context : array();
$perms = isset($inventory_permissions) && is_array($inventory_permissions) ? $inventory_permissions : array();
$manager = in_array('inventory.*',$perms,true) || in_array('inventory.inwards.manage',$perms,true);
$canView = in_array('inventory.*',$perms,true) || in_array('inventory.inwards.view',$perms,true);
$canExecute = in_array('inventory.*',$perms,true) || in_array('inventory.inwards.execute',$perms,true);
$canConfirm = in_array('inventory.*',$perms,true) || in_array('inventory.inwards.confirm',$perms,true);
$query = http_build_query(array('brand_id'=>\App\Services\ERP\CanonicalBrandId::grantBrandKey($ctx['brand_id'] ?? ''), 'branch_id'=>(string)($ctx['branch_id']??'')));
?>
<link rel="stylesheet" href="<?= esc(base_url('Inventory_Assets/css/inwards-v2.css')) ?>?v=20261127-damage-unified">
<section id="invInwardsV2" class="inwv2" data-api="<?= esc(site_url('api/v1/inventory/inwards')) ?>" data-stock-api="<?= esc(site_url('api/v1/inventory/stock-control/dropdowns')) ?>" data-query="<?= esc($query) ?>" data-user-id="<?= (int)($ctx['user_id']??0) ?>" data-manager="<?= $manager?'1':'0' ?>" data-can-execute="<?= (!$manager && $canExecute)?'1':'0' ?>" data-can-confirm="<?= ($manager && $canConfirm)?'1':'0' ?>" data-csrf-name="<?= esc(function_exists('csrf_token') ? csrf_token() : 'rise_csrf_token') ?>" data-csrf-hash="<?= esc(function_exists('csrf_hash') ? csrf_hash() : '') ?>" data-csrf-header="<?= esc(function_exists('csrf_header') ? csrf_header() : 'X-CSRF-TOKEN') ?>">
<?php if (!$canView): ?>
  <div class="inwv2-card inwv2-padding">You do not have permission to view Inwards. Contact your Inventory administrator.</div>
<?php else: ?>
  <header class="inwv2-head">
    <div class="inwv2-head-title"><div class="inwv2-head-icon"><i data-lucide="package-plus"></i></div><div><span class="inwv2-kicker">INVENTORY / INWARDS</span><h1>Inwards Management</h1><p><?= $manager ? 'Supervise the shared receiving queue, resolve exceptions and approve stock posting.' : 'Claim available receiving tasks, scan and record goods, then submit for review.' ?></p></div></div>
    <div class="inwv2-head-actions"><button type="button" class="inwv2-btn" data-action="refresh"><i data-lucide="refresh-cw"></i> Refresh</button><?php if($manager):?><button type="button" class="inwv2-btn primary" data-action="create-open"><i data-lucide="plus"></i> New Expected Receipt</button><?php endif; ?></div>
  </header>
  <div id="inwv2Alert" role="status" aria-live="polite" class="inwv2-alert" hidden></div>
  <div id="inwv2ListArea">
    <div class="inwv2-metrics">
      <article class="inwv2-metric"><span class="inwv2-metric-icon blue"><i data-lucide="clipboard-list"></i></span><div><span>Expected</span><strong id="inwv2CountDraft">—</strong><small>Waiting to be claimed</small></div><span class="inwv2-mini-bars blue" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span></article>
      <article class="inwv2-metric"><span class="inwv2-metric-icon violet"><i data-lucide="package-search"></i></span><div><span>Receiving</span><strong id="inwv2CountReceiving">—</strong><small>Open receipts</small></div><span class="inwv2-mini-bars violet" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span></article>
      <article class="inwv2-metric"><span class="inwv2-metric-icon green"><i data-lucide="package-check"></i></span><div><span>Posted</span><strong id="inwv2CountPosted">—</strong><small>Accepted stock posted</small></div><span class="inwv2-mini-bars green" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span></article>
      <?php if ($manager): ?><article class="inwv2-metric"><span class="inwv2-metric-icon orange"><i data-lucide="alert-circle"></i></span><div><span>Discrepancies</span><strong id="inwv2CountExceptions">—</strong><small>Needs attention</small></div><span class="inwv2-mini-bars orange" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span></article><?php endif; ?>
    </div>
    <?= view($manager ? 'Inventory/Pages/Inwards/partials/manager' : 'Inventory/Pages/Inwards/partials/employee') ?>
    <div class="inwv2-card inwv2-worklist">
      <div class="inwv2-toolbar"><label class="inwv2-search"><i data-lucide="search"></i><input id="inwv2Search" placeholder="Search inward, warehouse or reference..." autocomplete="off"></label><select id="inwv2Warehouse" class="inwv2-select"><option value="">All Warehouses</option></select><select id="inwv2Status" class="inwv2-select"><option value="">All Statuses</option><option value="draft">Draft</option><option value="receiving">Receiving</option><option value="posted">Posted</option><option value="cancelled">Cancelled</option></select><button class="inwv2-btn" data-action="clear" type="button">Clear</button></div>
      <div id="inwv2TableArea" class="inwv2-table-area"><div class="inwv2-empty">Loading receipts...</div></div>
      <div class="inwv2-footer"><small id="inwv2TableCount">—</small><small>Factor branch-scoped · Stock added only on confirmed receipt</small></div>
    </div>
  </div>
  <div id="inwv2DetailArea" hidden><?= view('Inventory/Pages/Inwards/partials/execution', array('inwards_manager' => $manager)) ?></div>
  <?php if($manager): ?>
  <div id="inwv2CreateLayer" class="inwv2-drawer-layer" hidden>
    <div class="inwv2-drawer-backdrop" data-action="create-close"></div>
    <aside class="inwv2-drawer" role="dialog" aria-modal="true" aria-label="New expected inward">
      <div class="inwv2-drawer-head"><div><h3>New Expected Receipt</h3><p>Record every item expected. This does not increase stock.</p></div><button type="button" class="inwv2-icon-btn" data-action="create-close" aria-label="Close"><i data-lucide="x"></i></button></div>
      <form id="inwv2CreateForm" class="inwv2-drawer-form">
        <div class="inwv2-drawer-body">
          <section class="inwv2-form-section"><div class="inwv2-section-title"><span>1</span> Receipt</div><label>Warehouse <select id="inwv2CreateWarehouse" required></select></label><label>Reference / supplier / reason <input id="inwv2Reference" maxlength="150" required placeholder="E.g. Goods expected from supplier" /></label></section>
          <section class="inwv2-form-section"><div class="inwv2-inline-head"><div class="inwv2-section-title"><span>2</span> Expected items</div><button class="inwv2-btn" type="button" data-action="add-line"><i data-lucide="plus"></i> Add item</button></div><div id="inwv2CreateLines" class="inwv2-line-list"></div><p class="inwv2-line-note">Add one line per item. Repeated items should be combined. Stock is posted only after receiving and manager approval.</p></section>
        </div>
        <div class="inwv2-drawer-foot"><button type="button" class="inwv2-btn" data-action="create-close">Cancel</button><button type="submit" class="inwv2-btn primary">Create Receipt</button></div>
      </form>
    </aside>
  </div>
  <?php endif; ?>
<?php endif; ?>
</section>
<script src="<?= esc(base_url('Inventory_Assets/js/inwards-labels.js')) ?>?v=20261119-inwv2-labels-v1"></script>
<script src="<?= esc(base_url('Inventory_Assets/js/inwards-v2.js')) ?>?v=20261127-damage-unified"></script>
