<?php include __DIR__ . '/partials/access.php'; ?>
<?php include __DIR__ . '/partials/assets.php'; ?>
<section id="inventoryLogisticsPage" data-api="<?= esc(rtrim(site_url('api/v1/inventory/logistics/documents'), '/')) ?>" data-page="returns" data-filter="<?= esc($ilgFilter) ?>">
    <header class="ilg-hero">
        <div class="ilg-hero-copy">
            <span class="ilg-hero-icon"><i data-lucide="undo-2"></i></span>
            <div>
                <div class="ilg-kicker">Inventory / Logistics</div>
                <h1>Returns</h1>
                <p>Returnable challans stay outstanding until the goods are accepted back. Recording a return does not make them available stock.</p>
            </div>
        </div>
        <div class="ilg-actions"><button type="button" class="ilg-btn" data-reload><i data-lucide="refresh-cw"></i> Reload</button></div>
    </header>
    <div class="ilg-metrics" data-cards></div>
    <nav class="ilg-filters">
        <?php foreach (array('' => 'All open', 'due_today' => 'Due today', 'overdue' => 'Overdue', 'partially_returned' => 'Partially returned', 'fully_returned' => 'Fully returned') as $key => $label): ?>
        <button type="button" data-filter-key="<?= esc($key) ?>" class="<?= $ilgFilter === $key ? 'is-active' : '' ?>"><?= esc($label) ?></button>
        <?php endforeach; ?>
    </nav>
    <p class="ilg-error" data-error hidden></p>
    <section class="ilg-panel is-active">
        <div class="ilg-panel-head"><div><h2>Return register</h2><p>Outstanding goods stay linked to the original challan. Mixed units are not added together.</p></div><span class="ilg-count" data-count>0 returns</span></div>
        <div class="ilg-toolbar"><label class="ilg-search"><i data-lucide="search"></i><input type="search" data-search placeholder="Search challan or receiver" aria-label="Search returns"></label></div>
        <div class="ilg-table-wrap"><table><thead><tr><th>Challan</th><th>Gate pass</th><th>Issued to</th><th>Purpose</th><th>Expected</th><th>Issued</th><th>Returned</th><th>Outstanding</th><th>Status</th><th></th></tr></thead><tbody data-rows><tr><td colspan="10" class="ilg-empty">Loading returns…</td></tr></tbody></table></div>
        <footer class="ilg-table-footer"><span data-footer>Showing 0 returns</span></footer>
    </section>
</section>
<script src="<?= esc($ilgAsset . '/js/logistics-returns.js') ?>?v=20261126-ui"></script>
