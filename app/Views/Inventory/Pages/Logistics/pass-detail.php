<?php include __DIR__ . '/partials/access.php'; ?>
<?php include __DIR__ . '/partials/assets.php'; ?>
<?php $passId = isset($ilgGet['pass_id']) ? (int) $ilgGet['pass_id'] : 0; ?>
<section id="inventoryLogisticsPage" data-api="<?= esc(rtrim(site_url('api/v1/inventory/logistics/documents'), '/')) ?>" data-page="pass-detail" data-pass-id="<?= $passId ?>">
    <header class="ilg-hero">
        <div class="ilg-hero-copy">
            <span class="ilg-hero-icon"><i data-lucide="shield-check"></i></span>
            <div>
                <div class="ilg-kicker">Inventory / Logistics</div>
                <h1>Gate Exit</h1>
                <p>Confirm the person, the vehicle when there is one, and the quantities. This confirmation posts the stock movement once.</p>
            </div>
        </div>
        <div class="ilg-actions"><button type="button" class="ilg-btn" data-go-page="logistics-passes"><i data-lucide="arrow-left"></i> Back to Gate Passes</button></div>
    </header>
    <p class="ilg-error" data-error hidden></p>
    <section class="ilg-panel is-active" data-body><div class="ilg-empty">Loading gate pass…</div></section>
</section>
<script src="<?= esc($ilgAsset . '/js/logistics-pass-detail.js') ?>?v=20261126-roles"></script>
