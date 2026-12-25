<?php
/**
 * Admin-only automatic maintenance workspace.
 *
 * Physical assets only. Digital subscriptions renew on Repairs & Renewals.
 */
require_once __DIR__ . '/_helpers.php';
$financeCapability = is_array($finance_capability ?? null) ? $finance_capability : array();
$hasFinance = !empty($financeCapability['available']);
$finLabels = \App\Models\AssetManagement\AmsModuleCapabilities::labels($hasFinance);
ams_page_header(
    'Operations',
    'Maintenance',
    'Physical assets only. They appear from their maintenance reminder date (including overdue). Digital subscriptions are renewed on Repairs & Renewals — not here.',
    '<div class="ams-head-actions">'
        . '<button type="button" class="ams-btn ams-btn-secondary" id="ams-mc-generate"><span data-icon="refresh-cw"></span>Refresh due assets</button>'
        . '</div>'
);
?>
<div class="ams-page ams-maintenance-workspace" id="ams-maintenance-root" data-ams-role="admin" data-ams-has-finance="<?= $hasFinance ? '1' : '0' ?>" data-finance-state="<?= ams_safe((string) ($financeCapability['state'] ?? 'unknown')) ?>">
    <div class="ams-mc-summary" id="ams-mc-kpis" aria-label="Maintenance summary">
        <div class="ams-mc-summary-card">
            <span class="ams-mc-summary-label">Active</span>
            <strong data-mc-kpi="physical_active">—</strong>
        </div>
        <div class="ams-mc-summary-card">
            <span class="ams-mc-summary-label">Due</span>
            <strong data-mc-kpi="due">—</strong>
        </div>
        <div class="ams-mc-summary-card is-warn">
            <span class="ams-mc-summary-label">Overdue</span>
            <strong data-mc-kpi="overdue">—</strong>
        </div>
        <div class="ams-mc-summary-card is-info">
            <span class="ams-mc-summary-label">In maintenance</span>
            <strong data-mc-kpi="in_maintenance">—</strong>
        </div>
        <div class="ams-mc-summary-card">
            <span class="ams-mc-summary-label">History</span>
            <strong data-mc-kpi="history">—</strong>
        </div>
    </div>

    <div class="ams-mc-toolbar">
        <nav class="ams-subnav ams-mc-tabs" id="ams-mc-tabs" aria-label="Maintenance queues">
            <button type="button" class="is-active" data-mc-tab="physical"><span data-icon="wrench"></span>Active</button>
            <button type="button" data-mc-tab="history"><span data-icon="history"></span>History</button>
        </nav>
        <div class="ams-filter-bar ams-maintenance-filters">
            <label class="ams-search"><span data-icon="search"></span><input type="search" id="ams-mc-search" placeholder="Search cycle, asset, or provider"></label>
            <button type="button" class="ams-btn ams-btn-secondary" id="ams-mc-reset">Reset</button>
            <button type="button" class="ams-btn ams-btn-primary" id="ams-mc-apply">Apply</button>
        </div>
    </div>

    <aside class="ams-inline-notice ams-mc-notice" role="note" aria-labelledby="ams-mc-direct-queue-title">
        <div>
            <strong class="ams-mc-notice-title" id="ams-mc-direct-queue-title">DIRECT QUEUE</strong>
            <p>No request is required. Start maintenance and select <strong>In Warranty</strong> or <strong>Paid Service</strong>.</p>
            <ul>
                <li><strong>In Warranty:</strong> Mark completed, then close.</li>
                <li><strong>Paid Service:</strong> Mark completed, <?= ams_safe($hasFinance ? 'upload the receipt and send it to Finance' : 'upload the receipt and record payment evidence') ?>, then close.</li>
            </ul>
        </div>
    </aside>

    <div class="ams-mc-panel">
        <div class="ams-table-wrap ams-mc-table-wrap">
            <table class="ams-table ams-mc-table">
                <thead>
                    <tr>
                        <th>Cycle</th>
                        <th>Asset</th>
                        <th>Due date</th>
                        <th>Service type</th>
                        <th>Provider</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th><?= ams_safe($finLabels['column']) ?></th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="ams-mc-rows">
                    <tr><td colspan="9" class="ams-empty">Loading maintenance queue…</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
