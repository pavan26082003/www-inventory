<?php
/**
 * Shared repair / renewal workflow drawer + confirm dialog.
 * Required on pages that call AMSRrWorkflow.openRepair / openRenewal.
 */
?>
<dialog class="ams-dialog ams-wf-drawer" id="ams-wf-drawer" aria-labelledby="ams-wf-title">
    <form method="dialog" id="ams-wf-form" class="ams-wf-form">
        <header class="ams-wf-header">
            <div class="ams-wf-header-main">
                <div class="ams-wf-badges" id="ams-wf-badges"></div>
                <h2 id="ams-wf-title">Request</h2>
                <p id="ams-wf-sub"></p>
            </div>
            <button type="button" class="ams-icon-btn" id="ams-wf-close" aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-wf-body" id="ams-wf-body"></div>
        <footer class="ams-wf-footer" id="ams-wf-footer"></footer>
    </form>
</dialog>

<dialog class="ams-dialog ams-wf-confirm" id="ams-wf-confirm-dialog">
    <form method="dialog" id="ams-wf-confirm-form">
        <header class="ams-review-dialog-header">
            <div>
                <span class="ams-eyebrow">Confirm</span>
                <h2 id="ams-wf-confirm-title">Confirm action</h2>
                <p id="ams-wf-confirm-sub"></p>
            </div>
            <button type="button" class="ams-icon-btn" data-ams-wf-confirm-close aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-review-dialog-body">
            <label class="full" id="ams-wf-confirm-reason-wrap">
                <span id="ams-wf-confirm-reason-label">Reason *</span>
                <textarea id="ams-wf-confirm-reason" rows="3" placeholder="Required for this action"></textarea>
            </label>
        </div>
        <footer class="ams-review-dialog-actions">
            <button type="button" class="ams-btn ams-btn-secondary" data-ams-wf-confirm-close>Cancel</button>
            <button type="button" class="ams-btn ams-btn-primary" id="ams-wf-confirm-ok">Confirm</button>
        </footer>
    </form>
</dialog>
