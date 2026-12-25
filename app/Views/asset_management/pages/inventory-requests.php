<?php
require_once __DIR__ . '/_helpers.php';
ams_page_header('Requests & Custody', 'Inventory Requests', 'Track physical requests after AMS approval. Inventory can report In Stock, Out of Stock, Procuring and Sent; once Sent, Asset Management can confirm Received.');
?>
<div class="ams-tracking-page" data-request-target="inventory">
    <div class="ams-ent-kpis" aria-label="Inventory request summary">
        <article class="ams-ent-kpi" data-tone="info"><small>Total routed</small><strong data-track-stat="total">0</strong></article>
        <article class="ams-ent-kpi" data-tone="pending"><small>Pending review</small><strong data-track-stat="pending">0</strong></article>
        <article class="ams-ent-kpi" data-tone="success"><small>Approved</small><strong data-track-stat="approved">0</strong></article>
        <article class="ams-ent-kpi" data-tone="info"><small>In progress</small><strong data-track-stat="in_progress">0</strong></article>
        <article class="ams-ent-kpi" data-tone="success"><small>Completed</small><strong data-track-stat="completed">0</strong></article>
    </div>

    <section class="ams-ent-workbench" aria-label="Inventory request queue">
        <div class="ams-ent-workbench-head">
            <div>
                <h2>Physical asset requests → Inventory</h2>
                <p>Live ERP status tracker. Inventory owns In Stock, Out of Stock, Procuring and Sent. The Received action appears only after Sent.</p>
            </div>
            <span class="ams-ent-workbench-badge"><span data-icon="warehouse"></span>Inventory</span>
        </div>
        <?php include __DIR__ . '/_request-tracking-table.php'; ?>
    </section>
    <?php include __DIR__ . '/_request-tracking-dialog.php'; ?>
</div>
