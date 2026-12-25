<?php
require_once __DIR__ . '/_helpers.php';
ams_page_header(
    'Procurement',
    'Procurement',
    'Asset requests routed to internal AMS procurement and linked procurement cases.',
    '<div class="ams-head-actions">'
        . '<button type="button" class="ams-btn ams-btn-primary" data-page="procurement-hub"><span data-icon="plus-circle"></span>Start Procurement</button>'
        . '</div>'
);
?>
<div class="ams-prc" data-ams-prc-page="requests">
    <?php $procurementActiveTab = 'procurement-requests'; require __DIR__ . '/_procurement-tabs.php'; ?>
<div class="ams-tracking-page" data-request-target="procurement">
    <div class="ams-ent-kpis" aria-label="Procurement request summary">
        <article class="ams-ent-kpi" data-tone="info"><small>Total routed</small><strong data-track-stat="total">0</strong></article>
        <article class="ams-ent-kpi" data-tone="pending"><small>Pending review</small><strong data-track-stat="pending">0</strong></article>
        <article class="ams-ent-kpi" data-tone="success"><small>Approved</small><strong data-track-stat="approved">0</strong></article>
        <article class="ams-ent-kpi" data-tone="info"><small>In progress</small><strong data-track-stat="in_progress">0</strong></article>
        <article class="ams-ent-kpi" data-tone="success"><small>Completed</small><strong data-track-stat="completed">0</strong></article>
    </div>
    <section class="ams-ent-workbench" aria-label="Procurement request queue">
        <div class="ams-ent-workbench-head">
            <div>
                <h2>Requests in AMS Procurement</h2>
                <p>Continue each case from the step pages: Vendors &amp; RFQ → Quotations → PO &amp; Delivery.</p>
            </div>
            <span class="ams-ent-workbench-badge"><span data-icon="truck"></span>Procurement</span>
        </div>
        <?php include __DIR__ . '/_request-tracking-table.php'; ?>
    </section>
    <?php include __DIR__ . '/_request-tracking-dialog.php'; ?>
</div>
</div>
