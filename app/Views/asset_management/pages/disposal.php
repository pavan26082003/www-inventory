<?php
/** Production Asset Disposal workspace for authorized department users and Asset Admin. */
require_once __DIR__ . '/_helpers.php';
$canApproveDisposal = in_array(strtolower((string) ($module_user['role'] ?? '')), array('owner', 'admin'), true);
$financeCapability = is_array($finance_capability ?? null) ? $finance_capability : array();
$hasFinance = !empty($financeCapability['available']);
$financeState = (string) ($financeCapability['state'] ?? 'unknown');
$finLabels = \App\Models\AssetManagement\AmsModuleCapabilities::labels($hasFinance);
ams_page_header(
    'Asset lifecycle',
    'Asset Disposal',
    $hasFinance
        ? 'Approve and execute physical or digital disposal, complete the required Finance accounting handoff, and preserve the full asset history.'
        : 'Approve and execute physical or digital disposal, confirm required accounting inside Asset Management, and preserve the full asset history.',
    '<div class="ams-head-actions"><button type="button" class="ams-btn ams-btn-primary" id="ams-disposal-create"><span data-icon="archive"></span>New disposal</button></div>'
);
?>
<section class="ams-disposal" id="ams-disposal-root"
    data-can-approve="<?= $canApproveDisposal ? '1' : '0' ?>"
    data-ams-has-finance="<?= $hasFinance ? '1' : '0' ?>"
    data-finance-state="<?= ams_safe($financeState) ?>">

    <div class="ams-dsp-flow" aria-label="Disposal workflow">
        <span><b>1</b><em>Request</em></span>
        <span><b>2</b><em>Review</em></span>
        <span><b>3</b><em>Approve</em></span>
        <span><b>4</b><em>Execute</em></span>
        <span><b>5</b><em><?= ams_safe($hasFinance ? 'Finance / Accounting' : 'Accounting if needed') ?></em></span>
        <span><b>6</b><em>Complete</em></span>
    </div>

    <div class="ams-dsp-kpis" aria-label="Disposal summary">
        <article><span>Awaiting review</span><strong id="ams-dsp-kpi-review">0</strong><small>Submitted / under review</small></article>
        <article><span>Approved</span><strong id="ams-dsp-kpi-approved">0</strong><small>Ready to execute</small></article>
        <article><span>In progress</span><strong id="ams-dsp-kpi-progress">0</strong><small>Execution recorded</small></article>
        <article><span><?= ams_safe($hasFinance ? 'Finance pending' : 'Accounting pending') ?></span><strong id="ams-dsp-kpi-finance">0</strong><small>Confirmation required</small></article>
        <article><span>Completed</span><strong id="ams-dsp-kpi-completed">0</strong><small>Disposed / discontinued</small></article>
    </div>

    <section class="ams-dsp-register">
        <header class="ams-dsp-register-head">
            <div>
                <h2>Disposal register</h2>
                <p>Operational disposal cases. Completed, rejected and cancelled requests are retained under History.</p>
            </div>
            <div class="ams-dsp-tabs" role="tablist" aria-label="Disposal register view">
                <button type="button" class="is-active" id="ams-dsp-tab-active" data-dsp-view="active" role="tab" aria-selected="true">Active <span id="ams-dsp-tab-active-count">0</span></button>
                <button type="button" id="ams-dsp-tab-history" data-dsp-view="history" role="tab" aria-selected="false">History <span id="ams-dsp-tab-history-count">0</span></button>
            </div>
        </header>

        <div class="ams-filter-bar ams-dsp-filters" id="ams-dsp-filters">
            <label class="ams-dsp-search ams-filter-search"><span data-icon="search"></span><input type="search" id="ams-dsp-search" placeholder="Search request, asset, assignee or reason"></label>
            <select id="ams-dsp-status" class="ams-filter-primary" aria-label="Filter by status"><option value="">All statuses</option></select>
            <select id="ams-dsp-nature" class="ams-filter-primary" aria-label="Filter by asset type"><option value="">Physical and digital</option><option value="physical">Physical</option><option value="digital">Digital</option></select>
            <button type="button" class="ams-btn ams-btn-secondary ams-btn-sm ams-filter-more-btn" id="ams-dsp-filters-more" aria-expanded="false" aria-controls="ams-dsp-filter-drawer">Filters</button>
            <button type="button" class="ams-btn ams-btn-secondary ams-btn-sm" id="ams-dsp-refresh"><span data-icon="refresh-cw"></span>Refresh</button>
            <div class="ams-filter-more-panel ams-filter-collapse-target" id="ams-dsp-filter-more-panel">
                <select id="ams-dsp-method" aria-label="Filter by disposal method"><option value="">All methods</option></select>
                <label><span>From</span><input type="date" id="ams-dsp-date-from"></label>
                <label><span>To</span><input type="date" id="ams-dsp-date-to"></label>
                <button type="button" class="ams-btn ams-btn-ghost ams-btn-sm" id="ams-dsp-reset">Reset</button>
            </div>
        </div>
        <button type="button" class="ams-filter-drawer-scrim" id="ams-dsp-filter-scrim" hidden aria-hidden="true"></button>
        <aside class="ams-filter-drawer" id="ams-dsp-filter-drawer" hidden aria-hidden="true">
            <header><h3>Filters</h3><button type="button" class="ams-icon-btn" id="ams-dsp-filter-drawer-close" aria-label="Close filters"><span data-icon="x"></span></button></header>
            <div class="ams-filter-fields" id="ams-dsp-filter-drawer-fields"></div>
            <div class="ams-dsp-filter-actions">
                <button type="button" class="ams-btn ams-btn-secondary" id="ams-dsp-filter-drawer-reset">Reset</button>
                <button type="button" class="ams-btn ams-btn-primary" id="ams-dsp-filter-drawer-apply">Apply</button>
            </div>
        </aside>

        <div class="ams-table-wrap ams-dsp-table-wrap">
            <table class="ams-dsp-table">
                <thead><tr><th>Request</th><th>Asset / Custody</th><th>Method</th><th>Status</th><th><?= ams_safe($hasFinance ? 'Finance' : 'Accounting') ?></th><th>Updated</th><th aria-label="Actions"></th></tr></thead>
                <tbody id="ams-dsp-rows"><tr><td colspan="7" class="ams-empty">Loading disposal records…</td></tr></tbody>
            </table>
        </div>
        <footer class="ams-dsp-register-foot"><span id="ams-dsp-count">0 records</span><span>Asset records and audit history are never deleted.</span></footer>
    </section>
</section>

<dialog class="ams-dsp-drawer" id="ams-dsp-detail">
    <div class="ams-dsp-drawer-shell">
        <header>
            <div><span class="ams-eyebrow">Disposal case</span><h2 id="ams-dsp-detail-title">Disposal details</h2><p id="ams-dsp-detail-subtitle"></p></div>
            <button type="button" class="ams-dsp-icon-btn" data-close-dialog="ams-dsp-detail" aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-dsp-drawer-body" id="ams-dsp-detail-body"></div>
        <footer class="ams-dsp-drawer-actions" id="ams-dsp-detail-actions"></footer>
    </div>
</dialog>

<dialog class="ams-dialog ams-dialog-wide ams-dsp-dialog" id="ams-dsp-request-dialog">
    <form id="ams-dsp-request-form">
        <header>
            <div><span class="ams-eyebrow">Disposal request</span><h2 id="ams-dsp-request-title">New disposal request</h2><p>Select the asset, reason and proposed disposal method.</p></div>
            <button type="button" class="ams-dsp-icon-btn" data-close-dialog="ams-dsp-request-dialog" aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-dsp-dialog-body">
            <input type="hidden" name="id" id="ams-dsp-request-id">
            <div class="ams-form-grid">
                <label class="ams-span-2">Asset<select name="asset_id" id="ams-dsp-asset" required><option value="">Select an asset</option></select></label>
                <div class="ams-dsp-context ams-span-2" id="ams-dsp-asset-context"><span data-icon="info"></span><p>Select an asset to view its current custody and valid disposal methods.</p></div>
                <label>Asset condition<select name="asset_condition" required id="ams-dsp-condition"><option value="">Select condition</option></select></label>
                <label>Proposed method<select name="disposal_method" required id="ams-dsp-request-method"><option value="">Select method</option></select></label>
                <label>Estimated / remaining value<input type="number" name="estimated_value" min="0" step="0.01" value="0"></label>
                <label>Supporting files / photos<input type="file" id="ams-dsp-request-files" multiple accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx"></label>
                <label class="ams-span-2">Disposal reason<textarea name="disposal_reason" required maxlength="2000" placeholder="Why should this asset be disposed?"></textarea></label>
                <label class="ams-span-2">Remarks<textarea name="remarks" maxlength="2000" placeholder="Optional operational context"></textarea></label>
            </div>
            <p class="ams-dsp-file-note">Allowed: PDF, PNG, JPG, WEBP, DOC, DOCX. Maximum 10 MB per file.</p>
        </div>
        <footer class="ams-dsp-form-actions">
            <button type="button" class="ams-btn ams-btn-secondary" data-close-dialog="ams-dsp-request-dialog">Cancel</button>
            <button type="submit" class="ams-btn ams-btn-secondary" name="intent" value="draft">Save draft</button>
            <button type="submit" class="ams-btn ams-btn-primary" name="intent" value="submit">Submit request</button>
        </footer>
    </form>
</dialog>

<dialog class="ams-dialog ams-dialog-wide ams-dsp-dialog" id="ams-dsp-execute-dialog">
    <form id="ams-dsp-execute-form">
        <header>
            <div><span class="ams-eyebrow">Approved disposal</span><h2>Execute Disposal</h2><p>Record what actually happened. Accounting is requested only when money, expense, write-off, or remaining value is involved.</p></div>
            <button type="button" class="ams-dsp-icon-btn" data-close-dialog="ams-dsp-execute-dialog" aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-dsp-dialog-body">
            <input type="hidden" name="id" id="ams-dsp-execute-id">
            <div class="ams-dsp-form-error" id="ams-dsp-execute-error" hidden></div>
            <div class="ams-dsp-form-section"><h3>Execution</h3><div class="ams-form-grid">
                <label>Disposal date<input type="date" name="disposal_date" id="ams-dsp-disposal-date" required></label>
                <label>Final disposal method<select name="final_disposal_method" id="ams-dsp-final-method" required></select></label>
                <label>Book / remaining value<input type="number" name="book_value" id="ams-dsp-book-value" min="0" step="0.01" value="0"></label>
                <label>Reference number<input type="text" name="reference_number" maxlength="160" required placeholder="Certificate / sale / vendor reference"></label>
            </div></div>

            <div class="ams-dsp-form-section"><h3>Party and value</h3><div class="ams-form-grid">
                <label>Party type<select name="party_type"><option value="">Not applicable</option><option value="buyer">Buyer</option><option value="vendor">Vendor</option><option value="recycler">Recycler</option><option value="recipient">Recipient</option><option value="service_provider">Service provider</option></select></label>
                <label>Buyer / vendor / recycler / recipient<input type="text" name="party_name" maxlength="180" placeholder="Required for sell, scrap, donate, recycle, return"></label>
                <label>Party contact<input type="text" name="party_contact" maxlength="180"></label>
                <label>Amount type<select name="amount_type" id="ams-dsp-amount-type"><option value="none">No cash amount</option><option value="sale">Sale proceeds</option><option value="scrap">Scrap value</option><option value="refund">Vendor refund</option><option value="expense">Disposal expense</option></select></label>
                <label>Proceeds / refund amount<input type="number" name="disposal_amount" min="0" step="0.01" value="0"></label>
                <label>Disposal expense<input type="number" name="disposal_expense" min="0" step="0.01" value="0"></label>
                <label>Currency<input type="text" name="currency" value="INR" maxlength="3"></label>
                <label class="ams-span-2">Party address<textarea name="party_address" maxlength="1500"></textarea></label>
            </div></div>

            <div class="ams-dsp-form-section"><h3>Confirmation and proof</h3><div class="ams-form-grid">
                <label class="ams-dsp-check" id="ams-dsp-physical-custody-wrap" hidden><input type="checkbox" name="physical_custody_confirmed" value="1"><span>Physical asset has been recovered into Asset Management custody</span></label>
                <label class="ams-dsp-check"><input type="checkbox" name="accounting_write_off" value="1"><span>Explicit write-off / derecognition is required</span></label>
                <label class="ams-dsp-check" id="ams-dsp-digital-confirm-wrap" hidden><input type="checkbox" name="digital_access_confirmed" value="1"><span>Digital subscription, licence, account or seat action is completed</span></label>
                <label class="ams-span-2">Disposal proof<input type="file" id="ams-dsp-execute-files" multiple accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx"></label>
                <label class="ams-span-2">Final remarks<textarea name="final_remarks" required maxlength="2000" placeholder="Record the final disposal outcome"></textarea></label>
            </div></div>
            <p class="ams-dsp-file-note">Proof is required before execution. A sale also needs the buyer and a sale amount greater than zero. Remaining book value, expense, or write-off creates an accounting step.</p>
        </div>
        <footer class="ams-dsp-form-actions">
            <button type="button" class="ams-btn ams-btn-secondary" data-close-dialog="ams-dsp-execute-dialog">Cancel</button>
            <button type="submit" class="ams-btn ams-btn-primary"><span data-icon="play"></span>Record execution</button>
        </footer>
    </form>
</dialog>

<dialog class="ams-dialog ams-dsp-action-dialog" id="ams-dsp-action-dialog">
    <form id="ams-dsp-action-form">
        <header>
            <div><span class="ams-eyebrow">Workflow action</span><h2 id="ams-dsp-action-title">Confirm action</h2><p id="ams-dsp-action-description"></p></div>
            <button type="button" class="ams-dsp-icon-btn" data-close-dialog="ams-dsp-action-dialog" aria-label="Close"><span data-icon="x"></span></button>
        </header>
        <div class="ams-dsp-dialog-body">
            <input type="hidden" id="ams-dsp-action-code">
            <input type="hidden" id="ams-dsp-action-id">
            <label class="ams-dsp-action-note">Remarks<textarea id="ams-dsp-action-note" maxlength="2000" placeholder="Add a clear audit note"></textarea></label>
        </div>
        <footer class="ams-dsp-form-actions"><button type="button" class="ams-btn ams-btn-secondary" data-close-dialog="ams-dsp-action-dialog">Cancel</button><button type="submit" class="ams-btn ams-btn-primary" id="ams-dsp-action-confirm">Confirm</button></footer>
    </form>
</dialog>

<dialog class="ams-dsp-preview" id="ams-dsp-preview-dialog">
    <header><div><span class="ams-eyebrow">Document preview</span><h2 id="ams-dsp-preview-title">Document</h2></div><button type="button" class="ams-dsp-icon-btn" data-close-dialog="ams-dsp-preview-dialog" aria-label="Close"><span data-icon="x"></span></button></header>
    <div id="ams-dsp-preview-body"></div>
</dialog>
