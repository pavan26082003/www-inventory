<?php
$ilgIcon = isset($ilgIcon) ? $ilgIcon : 'truck';
$ilgTitle = isset($ilgTitle) ? $ilgTitle : 'Logistics';
$ilgText = isset($ilgText) ? $ilgText : '';
$ilgFilters = isset($ilgFilters) && is_array($ilgFilters) ? $ilgFilters : array();
$ilgActive = isset($ilgActive) ? $ilgActive : '';
$ilgPageKey = isset($ilgPageKey) ? $ilgPageKey : '';
$ilgMessage = isset($ilgMessage) ? $ilgMessage : 'This register is not available yet.';
$ilgShowSearch = !empty($ilgShowSearch);
?>
<?php include __DIR__ . '/access.php'; ?>
<?php include __DIR__ . '/assets.php'; ?>
<section id="inventoryLogisticsPage" data-page="<?= esc($ilgPageKey) ?>">
    <header class="ilg-hero">
        <div class="ilg-hero-copy">
            <span class="ilg-hero-icon"><i data-lucide="<?= esc($ilgIcon) ?>"></i></span>
            <div>
                <div class="ilg-kicker">Inventory / Logistics</div>
                <h1><?= esc($ilgTitle) ?></h1>
                <p><?= esc($ilgText) ?></p>
            </div>
        </div>
        <?php if (!empty($ilgActionPage)): ?>
        <div class="ilg-actions">
            <button type="button" class="ilg-btn primary" data-go-page="<?= esc($ilgActionPage) ?>"><?= esc($ilgActionLabel) ?></button>
        </div>
        <?php endif; ?>
    </header>
    <div class="ilg-metrics" aria-label="<?= esc($ilgTitle) ?> summary">
        <article class="ilg-metric is-unavailable"><span class="ilg-metric-icon purple"><i data-lucide="clipboard-list"></i></span><div><span>Register</span><strong>Not available</strong></div></article>
        <article class="ilg-metric is-unavailable"><span class="ilg-metric-icon amber"><i data-lucide="hourglass"></i></span><div><span>Open work</span><strong>Not available</strong></div></article>
        <article class="ilg-metric is-unavailable"><span class="ilg-metric-icon green"><i data-lucide="badge-check"></i></span><div><span>Completed</span><strong>Not available</strong></div></article>
        <article class="ilg-metric is-unavailable"><span class="ilg-metric-icon blue"><i data-lucide="history"></i></span><div><span>History</span><strong>Not available</strong></div></article>
    </div>
    <?php if ($ilgFilters): ?>
    <nav class="ilg-filters" aria-label="<?= esc($ilgTitle) ?>">
        <?php foreach ($ilgFilters as $key => $label): ?>
        <button type="button" data-go-page="<?= esc($ilgPageKey) ?>" data-go-panel="<?= esc($key) ?>" class="<?= $ilgActive === $key ? 'is-active' : '' ?>"><?= esc($label) ?></button>
        <?php endforeach; ?>
    </nav>
    <?php endif; ?>
    <section class="ilg-panel is-active">
        <?php if ($ilgShowSearch): ?>
        <div class="ilg-toolbar">
            <input type="search" disabled placeholder="Search is not available until this register is implemented" aria-label="Search">
            <select disabled aria-label="Filter"><option>All</option></select>
        </div>
        <?php endif; ?>
        <div class="ilg-empty"><?= esc($ilgMessage) ?></div>
    </section>
</section>
<script src="<?= esc($ilgAsset . '/js/logistics-pending.js') ?>?v=20261126-nav"></script>
