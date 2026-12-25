<?php include __DIR__ . '/partials/access.php'; ?>
<?php include __DIR__ . '/partials/assets.php'; ?>
<section id="inventoryLogisticsPage" data-api="<?= esc($apiDocuments = rtrim(site_url('api/v1/inventory/logistics/documents'), '/')) ?>" data-page="overview">
    <header class="ilg-hero">
        <div class="ilg-hero-copy">
            <span class="ilg-hero-icon"><i data-lucide="layout-dashboard"></i></span>
            <div>
                <div class="ilg-kicker">Inventory / Logistics</div>
                <h1>Overview</h1>
                <p>Challans document the goods. Gate passes authorize them to leave. Stock moves only when the exit is confirmed.</p>
            </div>
        </div>
        <div class="ilg-actions">
            <button type="button" class="ilg-btn" data-reload><i data-lucide="refresh-cw"></i> Reload</button>
            <?php if ($canManage): ?><button type="button" class="ilg-btn primary" data-go-page="logistics-challan-new"><i data-lucide="plus"></i> New Challan</button><?php endif; ?>
        </div>
    </header>
    <div class="ilg-metrics" data-cards></div>
    <div class="ilg-shortcuts">
        <button type="button" data-go-page="logistics-challans"><span class="ilg-shortcut-icon blue"><i data-lucide="file-text"></i></span><span><strong>Challans</strong><small>What left, who received it, and why.</small></span><i data-lucide="arrow-up-right"></i></button>
        <button type="button" data-go-page="logistics-passes"><span class="ilg-shortcut-icon green"><i data-lucide="shield-check"></i></span><span><strong>Gate Passes</strong><small>Authorize the goods to leave the premises.</small></span><i data-lucide="arrow-up-right"></i></button>
        <button type="button" data-go-page="logistics-returns"><span class="ilg-shortcut-icon amber"><i data-lucide="undo-2"></i></span><span><strong>Returns</strong><small>Goods that still have to come back.</small></span><i data-lucide="arrow-up-right"></i></button>
        <?php if ($canManage): ?><button type="button" data-go-page="logistics-challan-new"><span class="ilg-shortcut-icon purple"><i data-lucide="file-plus"></i></span><span><strong>New Challan</strong><small>Start from an approved outward.</small></span><i data-lucide="arrow-up-right"></i></button><?php endif; ?>
    </div>
    <p class="ilg-error" data-error hidden></p>
    <div class="ilg-boards" data-lists></div>
</section>
<script src="<?= esc($ilgAsset . '/js/logistics-overview.js') ?>?v=20261126-ui"></script>
