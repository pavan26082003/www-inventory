<?php include __DIR__ . '/partials/access.php'; ?>
<?php include __DIR__ . '/partials/assets.php'; ?>
<?php $challanId = isset($ilgGet['challan_id']) ? (int) $ilgGet['challan_id'] : 0; ?>
<section id="inventoryLogisticsPage" data-api="<?= esc(rtrim(site_url('api/v1/inventory/logistics/documents'), '/')) ?>" data-page="return-detail" data-challan-id="<?= $challanId ?>" data-can-manage="<?= $canRecordReturn ? '1' : '0' ?>">
    <header class="ilg-hero">
        <div class="ilg-hero-copy">
            <span class="ilg-hero-icon"><i data-lucide="undo-2"></i></span>
            <div>
                <div class="ilg-kicker">Inventory / Logistics</div>
                <h1>Record Return</h1>
                <p>Enter what came back. Acceptance moves good quantity from custody into the warehouse location.</p>
            </div>
        </div>
        <div class="ilg-actions"><button type="button" class="ilg-btn" data-go-page="logistics-returns"><i data-lucide="arrow-left"></i> Back to Returns</button></div>
    </header>
    <p class="ilg-error" data-error hidden></p>
    <section class="ilg-panel is-active" data-body><div class="ilg-empty">Loading return…</div></section>
</section>
<script src="<?= esc($ilgAsset . '/js/logistics-return-detail.js') ?>?v=20261126-roles"></script>
