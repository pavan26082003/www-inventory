<?php include __DIR__ . '/partials/access.php'; ?>
<?php include __DIR__ . '/partials/assets.php'; ?>
<section id="inventoryLogisticsPage" data-api="<?= esc(rtrim(site_url('api/v1/inventory/logistics/documents'), '/')) ?>" data-page="passes" data-filter="<?= esc($ilgFilter ?: ($gateOnly ? 'approved' : '')) ?>" data-gate-only="<?= $gateOnly ? '1' : '0' ?>">
    <header class="ilg-hero">
        <div class="ilg-hero-copy">
            <span class="ilg-hero-icon"><i data-lucide="shield-check"></i></span>
            <div>
                <div class="ilg-kicker">Inventory / Logistics</div>
                <h1><?= $gateOnly ? 'Gate Verification' : 'Gate Passes' ?></h1>
                <p>A gate pass authorizes goods to leave the premises. Stock is posted only when the exit is confirmed.</p>
            </div>
        </div>
        <div class="ilg-actions"><button type="button" class="ilg-btn" data-reload><i data-lucide="refresh-cw"></i> Reload</button></div>
    </header>
    <div class="ilg-metrics" data-cards></div>
    <nav class="ilg-filters">
        <?php foreach (($gateOnly ? array('approved' => 'Awaiting exit', 'released' => 'Release history') : array('' => 'All', 'awaiting_approval' => 'Pending approval', 'approved' => 'Awaiting exit', 'released' => 'Goods released', 'cancelled' => 'Cancelled / expired')) as $key => $label): ?>
        <button type="button" data-filter-key="<?= esc($key) ?>" class="<?= ($ilgFilter ?: ($gateOnly ? 'approved' : '')) === $key ? 'is-active' : '' ?>"><?= esc($label) ?></button>
        <?php endforeach; ?>
    </nav>
    <p class="ilg-error" data-error hidden></p>
    <section class="ilg-panel is-active">
        <div class="ilg-panel-head"><div><h2>Gate pass register</h2><p>A pass authorizes the physical exit. Stock posts only when that exit is confirmed.</p></div><span class="ilg-count" data-count>0 passes</span></div>
        <div class="ilg-toolbar"><label class="ilg-search"><i data-lucide="search"></i><input type="search" data-search placeholder="Search pass, challan, carrier or vehicle" aria-label="Search gate passes"></label></div>
        <div class="ilg-table-wrap"><table><thead><tr><th>Gate pass</th><th>Challan</th><th>Type</th><th>Warehouse</th><th>Carrier</th><th>Vehicle</th><th>Status</th><th>Exit</th><th></th></tr></thead><tbody data-rows><tr><td colspan="9" class="ilg-empty">Loading gate passes…</td></tr></tbody></table></div>
        <footer class="ilg-table-footer"><span data-footer>Showing 0 passes</span></footer>
    </section>
</section>
<script src="<?= esc($ilgAsset . '/js/logistics-passes.js') ?>?v=20261126-roles"></script>
