<?php include __DIR__ . '/partials/access.php'; ?>
<?php include __DIR__ . '/partials/assets.php'; ?>
<?php $challanId = isset($ilgGet['challan_id']) ? (int) $ilgGet['challan_id'] : 0; ?>
<section id="inventoryLogisticsPage" data-api="<?= esc(rtrim(site_url('api/v1/inventory/logistics/documents'), '/')) ?>" data-page="challan-detail" data-challan-id="<?= $challanId ?>" data-can-manage="<?= $canManage ? '1' : '0' ?>">
    <header class="ilg-hero">
        <div class="ilg-hero-copy">
            <span class="ilg-hero-icon"><i data-lucide="file-text"></i></span>
            <div>
                <div class="ilg-kicker">Inventory / Logistics</div>
                <h1>Challan Details</h1>
                <p>Review the movement, then approve it or generate the gate pass. Printing does not post stock.</p>
            </div>
        </div>
        <div class="ilg-actions"><button type="button" class="ilg-btn" data-go-page="logistics-challans"><i data-lucide="arrow-left"></i> Back to Challans</button></div>
    </header>
    <p class="ilg-error" data-error hidden></p>
    <section class="ilg-panel is-active" data-body><div class="ilg-empty">Loading challan…</div></section>
</section>
<script src="<?= esc($ilgAsset . '/js/logistics-challan-detail.js') ?>?v=20261126-roles"></script>
