<?php
$api = site_url('api/v1/inventory/damage-recovery');
$page = (string) ($active_page ?? 'damage-overview');
$isDetail = $page === 'damage-detail';
$perms = (array) ($inventory_permissions ?? array());
$ctx = (array) ($inventory_context ?? array());
$all = in_array('inventory.*', $perms, true);
$drManager = $all || in_array('inventory.stock.approve_adjustment', $perms, true);
$drRepair = $all || in_array('inventory.recovery.repair', $perms, true);
$drQc = $all || in_array('inventory.qc.inspect', $perms, true);
$query = http_build_query(array('brand_id'=>\App\Services\ERP\CanonicalBrandId::grantBrandKey($ctx['brand_id'] ?? ''), 'branch_id'=>(string)($ctx['branch_id'] ?? '')));
$requestedTab = (string) service('request')->getGet('damage_tab');
$title = $isDetail ? 'Damage Details' : 'Damage & Recovery';
$key = $isDetail ? trim((string)service('request')->getGet('damage_key')) : '';
?>
<link rel="stylesheet" href="<?= base_url('Inventory_Assets/css/damage-recovery.css') ?>?v=20261128-simple-tasks">
<section id="invDamageRecovery" data-api="<?= esc($api) ?>" data-workspace-page="<?= esc($page) ?>" data-query="<?= esc($query) ?>" data-requested-tab="<?= esc($requestedTab) ?>" data-manager="<?= $drManager ? '1' : '0' ?>" data-case-key="<?= esc($key) ?>" data-csrf-header="<?= esc(function_exists('csrf_header') ? csrf_header() : 'X-CSRF-TOKEN') ?>" data-csrf-name="<?= esc(function_exists('csrf_token') ? csrf_token() : 'rise_csrf_token') ?>">
<header class="dr-hero">
    <div class="dr-hero-copy"><span class="dr-hero-icon"><i data-lucide="<?= $isDetail ? 'package-x' : 'wrench' ?>"></i></span><div>
        <div class="dr-kicker">Inventory / Damage &amp; Recovery</div><h1 id="drTitle"><?= esc($title) ?></h1>
        <p id="drSubtitle"><?= $isDetail ? 'Review and resolve the selected damage case.' : ($drManager ? 'Review incoming damaged goods, authorize recovery and approve usable stock.' : 'Claim authorized tasks, submit recovery results and view your completed work.') ?></p>
    </div></div>
    <div class="dr-actions"><?php if ($isDetail): ?><button class="dr-btn" type="button" data-dr-register><i data-lucide="arrow-left"></i> Back to Workspace</button><?php endif; ?><button type="button" class="dr-btn" data-dr-refresh><i data-lucide="refresh-cw"></i> Refresh</button></div>
</header>
<div class="dr-banner" id="drMessage" role="status" hidden></div>
<?php if (!$isDetail): ?>
<div class="dr-metrics" id="drMetrics" aria-label="Damage summary"></div>
<?= $drManager ? view('Inventory/Pages/DamageRecovery/partials/manager') : view('Inventory/Pages/DamageRecovery/partials/operator', array('drRepair'=>$drRepair,'drQc'=>$drQc)) ?>
<section class="dr-panel">
    <div class="dr-panel-head"><div><h2 id="drQueueTitle">Damage cases</h2><p id="drQueueHint">Loading authorized work…</p></div><span class="dr-count" id="drCaseCount">Loading…</span></div>
    <div class="dr-toolbar dr-filters">
        <label class="dr-search"><i data-lucide="search"></i><input type="search" id="drSearch" placeholder="Search item, case, source" aria-label="Search damage register"></label>
        <select id="drStatus" aria-label="Filter status"><option value="all">All statuses</option><option value="pending">Pending / on hold</option><option value="progress">In progress</option><option value="completed">Completed</option></select>
        <select id="drSource" aria-label="Filter source"><option value="all">All sources</option><option value="inward_reject">Inwards</option><option value="outwards">Outwards</option><option value="stock_audit">Stock Audit</option></select>
        <select id="drWarehouse" aria-label="Filter warehouse"><option value="all">All warehouses</option></select>
    </div>
    <div class="dr-table-wrap"><table class="dr-table"><thead><tr><th>Case / source</th><th>Item / location</th><th>Reported</th><th>Remaining</th><th>Recovered</th><th>Status</th><th>Action</th></tr></thead><tbody id="drCases"><tr><td colspan="7" class="dr-empty">Loading…</td></tr></tbody></table></div>
    <footer class="dr-table-footer"><span id="drCaseFoot"></span><span>Branch-scoped · Stock posted only through authorized recovery</span></footer>
</section>
<?php else: ?>
<section class="dr-panel" id="drDetails" hidden>
    <div class="dr-panel-head"><div><h2 id="drItem"></h2><p id="drSourceRef"></p></div><span id="drCaseStatus" class="dr-chip"></span></div>
    <div id="drCaseQuantities" class="dr-quantity-grid"></div>
    <div id="drCaseInfo" class="dr-case-info"></div>
    <div class="dr-stepper" id="drSteps"></div>
    <div class="dr-detail-block"><h3>Current action</h3><p id="drNextHint" class="dr-sub"></p><div id="drAvailableActions" class="dr-actions"></div></div>
    <form class="dr-form" id="drForm" hidden>
        <h3 id="drActionTitle">Update record</h3><p id="drActionHint" class="dr-sub"></p>
        <label>Reason / findings<textarea name="note" maxlength="500" required rows="3"></textarea></label>
        <label id="drRecoveryQty" hidden>Quantity authorized for recovery<input type="number" name="recovery_qty" min="0.0001" step="0.0001"></label>
        <label id="drRepaired" hidden>Successfully repaired quantity<input type="number" name="repaired_qty" min="0" step="0.0001"></label>
        <label id="drPassed" hidden>Final QC accepted quantity<input type="number" name="passed_qty" min="0" step="0.0001"></label>
        <label id="drDestination" hidden>Usable putaway location<select name="destination_id"></select></label>
        <div class="dr-sub" id="drQtyPreview" hidden></div>
        <label class="dr-check" id="drPlacement" hidden><input type="checkbox" name="placement_confirmed" value="1"> <span>Confirm physical placement of selected goods and all remaining or failed goods in their designated areas.</span></label>
        <label class="dr-check" id="drAcceptance" hidden><input type="checkbox" name="acceptance_confirmed" value="1"> <span>Confirm formal acceptance, supplier authorization and stock-cost basis. Accepted goods become company stock.</span></label>
        <label class="dr-check" id="drDisposal" hidden><input type="checkbox" name="disposal_confirmed" value="1"> <span>Confirm authorized physical disposal completed on premises.</span></label>
        <div class="dr-form-actions"><button type="button" class="dr-btn" data-dr-cancel>Cancel</button><button type="submit" class="dr-btn primary">Confirm</button></div>
    </form>
    <div class="dr-detail-block"><h3>Activity &amp; Stock Ledger History</h3><p class="dr-sub">Physical-only supplier movements do not create stock vouchers.</p></div>
    <div class="dr-table-wrap"><table class="dr-table"><thead><tr><th>Action</th><th>Quantity</th><th>Voucher</th><th>Findings</th><th>Time / actor</th></tr></thead><tbody id="drHistory"></tbody></table></div>
</section>
<?php endif; ?>
</section>
<script src="<?= base_url('Inventory_Assets/js/damage-recovery.js') ?>?v=20261128-simple-tasks"></script>
