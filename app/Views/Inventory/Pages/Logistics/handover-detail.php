<?php include __DIR__ . '/partials/access.php'; ?>
<?php include __DIR__ . '/partials/assets.php'; ?>
<section id="inventoryLogisticsPage" data-api="<?= esc($api) ?>" data-can-manage="<?= $canManage ? '1' : '0' ?>" data-handover-id="<?= (int) $ilgHandoverId ?>" data-page="handover-detail">
    <header class="ilg-hero">
        <div class="ilg-hero-copy">
            <span class="ilg-hero-icon"><i data-lucide="file-text"></i></span>
            <div>
                <div class="ilg-kicker">Inventory / Logistics</div>
                <h1>Handover Details</h1>
                <p>Confirm, acknowledge, cancel a draft, or recover a posting for this handover.</p>
            </div>
        </div>
        <div class="ilg-actions">
            <button type="button" class="ilg-btn" data-go-page="logistics-handovers"><i data-lucide="arrow-left"></i> Back to Handovers</button>
        </div>
    </header>
    <p class="ilg-error" data-error hidden></p>
    <section class="ilg-panel is-active">
        <div data-detail><div class="ilg-empty">Loading handover…</div></div>
    </section>
</section>
<script src="<?= esc($ilgAsset . '/js/logistics-handover-detail.js') ?>?v=20261126-nav"></script>
