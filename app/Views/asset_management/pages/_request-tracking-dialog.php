<dialog class="ams-dialog ams-review-dialog ams-tracking-dialog" data-track-dialog>
    <form method="dialog">
        <header class="ams-review-dialog-header">
            <div><span class="ams-eyebrow" data-track-dialog-eyebrow>Request tracking</span><h2 data-track-dialog-title>Asset request</h2><p data-track-dialog-subtitle>Live ERP request status</p></div>
            <button type="button" class="ams-icon-btn" data-track-close aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-review-dialog-body">
            <div class="ams-route-status-banner" data-track-route-banner></div>
            <div class="ams-detail-grid ams-review-detail-grid" data-track-details></div>
            <div class="ams-tracking-timeline-wrap"><h3>Status timeline</h3><div class="ams-tracking-timeline" data-track-timeline></div></div>
            <div class="ams-tracking-links-wrap"><h3>Module references</h3><div class="ams-tracking-links" data-track-links></div></div>
        </div>
        <footer class="ams-review-dialog-actions">
            <span class="ams-review-help" data-track-footer-help>Downstream status is read from the shared ERP request.</span>
            <button type="button" class="ams-btn ams-btn-primary" data-track-received hidden><span data-icon="package-check"></span>Received</button>
            <button type="button" class="ams-btn ams-btn-secondary" data-track-close>Close</button>
        </footer>
    </form>
</dialog>
