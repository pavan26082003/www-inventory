<?php include __DIR__ . '/partials/access.php'; ?>
<?php include __DIR__ . '/partials/assets.php'; ?>
<?php
$filters = array(
    'all' => 'All Handovers',
    'ready' => 'Ready for Handover',
    'awaiting' => 'Awaiting Acknowledgement',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled',
);
$activeFilter = isset($filters[$ilgFilter]) ? $ilgFilter : 'all';
?>
<section id="inventoryLogisticsPage" data-api="<?= esc($api) ?>" data-can-manage="<?= $canManage ? '1' : '0' ?>" data-filter="<?= esc($activeFilter) ?>" data-page="handovers">
    <header class="ilg-hero">
        <div class="ilg-hero-copy">
            <span class="ilg-hero-icon"><i data-lucide="hand-helping"></i></span>
            <div>
                <div class="ilg-kicker">Inventory / Logistics</div>
                <h1>Handovers</h1>
                <p>One register for approved outwards, the receiver, and the quantity actually handed over. The views below are status filters of this register.</p>
            </div>
        </div>
        <div class="ilg-actions">
            <button type="button" class="ilg-btn" data-reload><i data-lucide="refresh-cw"></i> Reload</button>
            <?php if ($canManage): ?>
            <button type="button" class="ilg-btn primary" data-go-page="logistics-handover-new"><i data-lucide="plus"></i> New Handover</button>
            <?php endif; ?>
        </div>
    </header>
    <div class="ilg-metrics" aria-label="Handover summary">
        <article class="ilg-metric"><span class="ilg-metric-icon purple"><i data-lucide="clipboard-list"></i></span><div><span>Open handovers</span><strong data-count="open">0</strong></div></article>
        <article class="ilg-metric"><span class="ilg-metric-icon amber"><i data-lucide="hourglass"></i></span><div><span>Awaiting acknowledgement</span><strong data-count="awaiting_acknowledgement">0</strong></div></article>
        <article class="ilg-metric"><span class="ilg-metric-icon green"><i data-lucide="badge-check"></i></span><div><span>Acknowledged</span><strong data-count="acknowledged">0</strong></div></article>
        <article class="ilg-metric"><span class="ilg-metric-icon blue"><i data-lucide="briefcase"></i></span><div><span>Custody transfers</span><strong data-count="custody_transfers">0</strong></div></article>
    </div>
    <nav class="ilg-filters" aria-label="Handover status">
        <?php foreach ($filters as $key => $label): ?>
        <button type="button" data-go-page="logistics-handovers" data-go-filter="<?= esc($key) ?>" class="<?= $activeFilter === $key ? 'is-active' : '' ?>"><?= esc($label) ?></button>
        <?php endforeach; ?>
    </nav>
    <p class="ilg-error" data-error hidden></p>
    <section class="ilg-panel is-active">
        <?php include __DIR__ . '/partials/register.php'; ?>
    </section>
</section>
<script src="<?= esc($ilgAsset . '/js/logistics-handovers.js') ?>?v=20261126-nav"></script>
