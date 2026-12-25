<?php include __DIR__ . '/partials/access.php'; ?>
<?php include __DIR__ . '/partials/assets.php'; ?>
<section id="inventoryLogisticsPage" data-api="<?= esc($api) ?>" data-can-manage="<?= $canManage ? '1' : '0' ?>" data-prefill-outward="<?= (int) $ilgOutward ?>" data-page="handover-new">
    <header class="ilg-hero">
        <div class="ilg-hero-copy">
            <span class="ilg-hero-icon"><i data-lucide="package-plus"></i></span>
            <div>
                <div class="ilg-kicker">Inventory / Logistics</div>
                <h1>New Handover</h1>
                <p>Choose the approved outward, who receives it, and the quantity being handed over. Stock posts only when this handover is confirmed.</p>
            </div>
        </div>
        <div class="ilg-actions">
            <button type="button" class="ilg-btn" data-go-page="logistics-handovers"><i data-lucide="arrow-left"></i> Back to Handovers</button>
        </div>
    </header>
    <p class="ilg-error" data-error hidden></p>
    <section class="ilg-panel is-active">
        <?php if ($canManage): ?>
            <?php include __DIR__ . '/partials/editor.php'; ?>
        <?php else: ?>
            <div class="ilg-empty">You can view handovers. Creating one needs handover or outwards management permission.</div>
        <?php endif; ?>
    </section>
</section>
<script src="<?= esc($ilgAsset . '/js/logistics-handover-form.js') ?>?v=20261126-nav"></script>
