<?php

/*
|--------------------------------------------------------------------------
| Customer Support - Tickets
|--------------------------------------------------------------------------
|
| Database-backed Ticket Queue
| CodeIgniter 4
| PHP 7.4.33 compatible
|
*/

$tickets =
    isset($tickets)
    && is_array($tickets)
        ? $tickets
        : array();

$ticketFilters =
    isset($ticketFilters)
    && is_array($ticketFilters)
        ? $ticketFilters
        : array();

$ticketCreateOptions =
    isset($ticketCreateOptions)
    && is_array(
        $ticketCreateOptions
    )
        ? $ticketCreateOptions
        : array();

$ticketSetupReady =
    isset($ticketSetupReady)
        ? (bool) $ticketSetupReady
        : false;

$customerSupportSuccess =
    isset(
        $customer_support_success
    )
        ? $customer_support_success
        : null;

$customerSupportError =
    isset(
        $customer_support_error
    )
        ? $customer_support_error
        : null;

$authorization =
    isset($authorization)
    && is_array($authorization)
        ? $authorization
        : array();

$authorizationPermissions =
    isset($authorization['permissions'])
    && is_array($authorization['permissions'])
        ? $authorization['permissions']
        : array('__all__' => true);

$authorizationAll =
    !empty($authorization['compatibility_mode'])
    || !empty($authorizationPermissions['__all__']);

$canCreateTicket =
    $authorizationAll
    || !empty($authorizationPermissions['ticket.create']);

$products =
    isset(
        $ticketFilters['products']
    )
    && is_array(
        $ticketFilters['products']
    )
        ? $ticketFilters['products']
        : array();

$teams =
    isset(
        $ticketFilters['teams']
    )
    && is_array(
        $ticketFilters['teams']
    )
        ? $ticketFilters['teams']
        : array();

$agents =
    isset(
        $ticketFilters['agents']
    )
    && is_array(
        $ticketFilters['agents']
    )
        ? $ticketFilters['agents']
        : array();

$priorities =
    isset(
        $ticketFilters['priorities']
    )
    && is_array(
        $ticketFilters['priorities']
    )
        ? $ticketFilters['priorities']
        : array(
            'Critical',
            'High',
            'Medium',
            'Low'
        );

$branchFilterOptions =
    isset($ticketFilters['branches'])
    && is_array($ticketFilters['branches'])
        ? $ticketFilters['branches']
        : array();

$currentBranchScopeId = null;
try {
    $currentBranchScopeId = \App\Services\CustomerSupport\BranchScopeContext::current()->getBranchId();
} catch (\Throwable $e) {
    $currentBranchScopeId = null;
}

$createCustomers =
    isset(
        $ticketCreateOptions[
            'customers'
        ]
    )
    && is_array(
        $ticketCreateOptions[
            'customers'
        ]
    )
        ? $ticketCreateOptions[
            'customers'
        ]
        : array();

$createProducts =
    isset(
        $ticketCreateOptions[
            'products'
        ]
    )
    && is_array(
        $ticketCreateOptions[
            'products'
        ]
    )
        ? $ticketCreateOptions[
            'products'
        ]
        : array();

$createPriorities =
    isset(
        $ticketCreateOptions[
            'priorities'
        ]
    )
    && is_array(
        $ticketCreateOptions[
            'priorities'
        ]
    )
        ? $ticketCreateOptions[
            'priorities'
        ]
        : array(
            'Critical',
            'High',
            'Medium',
            'Low'
        );

$createDefaultPriority =
    isset($ticketCreateOptions['default_priority'])
        ? (string) $ticketCreateOptions['default_priority']
        : 'Medium';
if (!in_array($createDefaultPriority, $createPriorities, true)) {
    $createDefaultPriority = 'Medium';
}

$createSources =
    isset(
        $ticketCreateOptions[
            'sources'
        ]
    )
    && is_array(
        $ticketCreateOptions[
            'sources'
        ]
    )
        ? $ticketCreateOptions[
            'sources'
        ]
        : array(
            'Internal',
            'Portal',
            'Email',
            'Phone',
            'Chat'
        );

$sourceModules = array();
foreach ($tickets as $ticketRow) {
    if (!empty($ticketRow['source_module'])) {
        $moduleName = trim((string) $ticketRow['source_module']);
        if ($moduleName !== '' && !in_array($moduleName, $sourceModules, true)) {
            $sourceModules[] = $moduleName;
        }
    }
}
sort($sourceModules);


/*
|--------------------------------------------------------------------------
| Status Counts
|--------------------------------------------------------------------------
*/

$statusCounts =
    array(
        'All' => 0,
        'New' => 0,
        'Open' => 0,
        'In Progress' => 0,
        'Pending Customer' => 0,
        'Resolved' => 0,
        'Closed' => 0
    );

$ticketListQuery = isset($ticketListQuery) && is_array($ticketListQuery) ? $ticketListQuery : array();
$ticketListMeta = isset($ticketListMeta) && is_array($ticketListMeta) ? $ticketListMeta : array();
$activeTicketStatusName = isset($ticketListQuery['status']) && trim((string) $ticketListQuery['status']) !== ''
    ? (string) $ticketListQuery['status']
    : 'All';

if (isset($ticketStatusCounts) && is_array($ticketStatusCounts) && $ticketStatusCounts !== array()) {
    foreach ($statusCounts as $statusName => $ignoredCount) {
        if (isset($ticketStatusCounts[$statusName])) {
            $statusCounts[$statusName] = (int) $ticketStatusCounts[$statusName];
        }
    }
} else {
foreach ($tickets as $ticket) {

    $statusCounts['All']++;

    $ticketStatus =
        isset($ticket['status'])
            ? trim(
                (string) $ticket['status']
            )
            : '';

    if (
        isset(
            $statusCounts[
                $ticketStatus
            ]
        )
    ) {

        $statusCounts[
            $ticketStatus
        ]++;
    }
}
}


/*
|--------------------------------------------------------------------------
| View Helpers
|--------------------------------------------------------------------------
*/

$statusClassFor =
    static function ($status) {

        switch ((string) $status) {

            case 'New':

                return 'cs-status-new';

            case 'Open':

                return 'cs-status-open';

            case 'In Progress':

                return 'cs-status-progress';

            case 'Pending Customer':

                return 'cs-status-pending';

            case 'Resolved':

                return 'cs-status-resolved';

            case 'Closed':

                return 'cs-status-closed';

            default:

                return 'cs-status-open';
        }
    };


$priorityClassFor =
    static function ($priority) {

        switch ((string) $priority) {

            case 'Critical':

                return 'cs-priority-critical';

            case 'High':

                return 'cs-priority-high';

            case 'Medium':

                return 'cs-priority-medium';

            default:

                return 'cs-priority-low';
        }
    };


$agentInitialsFor =
    static function ($agent) {

        $agent =
            trim(
                (string) $agent
            );

        if (
            $agent === ''
            ||
            strcasecmp(
                $agent,
                'Unassigned'
            ) === 0
        ) {

            return 'UN';
        }

        $parts =
            preg_split(
                '/\s+/',
                $agent
            );

        $initials =
            '';

        if (
            !empty(
                $parts[0]
            )
        ) {

            $initials .=
                substr(
                    $parts[0],
                    0,
                    1
                );
        }

        if (
            !empty(
                $parts[1]
            )
        ) {

            $initials .=
                substr(
                    $parts[1],
                    0,
                    1
                );
        }

        if ($initials === '') {

            $initials =
                substr(
                    $agent,
                    0,
                    2
                );
        }

        return strtoupper(
            $initials
        );
    };


if (empty($csJsonEndpoint)) {
    $canCreateTicket =
        $ticketSetupReady
        &&
        !empty(
            $createCustomers
        )
        &&
        !empty(
            $createProducts
        );
}

?>


<style>

/* =========================================================
   PAGE
   ========================================================= */

.cs-ticket-page {
    width: 100%;
}


/* =========================================================
   HEADER
   ========================================================= */

.cs-ticket-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 20px;
}


.cs-ticket-title {
    margin: 0;
    color: var(--cs-text);
    font-size: 26px;
    line-height: 1.2;
    font-weight: 700;
}


.cs-ticket-description {
    margin: 6px 0 0;
    color: var(--cs-text-muted);
    font-size: 14px;
    line-height: 1.5;
}


.cs-ticket-actions {
    display: flex;
    align-items: center;
    gap: 9px;
}


.cs-ticket-btn {
    min-height: 38px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0 14px;
    border: 1px solid #d3dbe8;
    border-radius: 12px;
    background: var(--cs-surface);
    color: #475569;
    font-family: inherit;
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
    transition:
        background .15s ease,
        border-color .15s ease,
        color .15s ease;
}


.cs-ticket-btn:hover {
    border-color: #cbd5e1;
    background: #f8fafc;
}


.cs-ticket-btn-primary {
    border-color: var(--cs-brand);
    background: var(--cs-brand);
    color: #ffffff;
}


.cs-ticket-btn-primary:hover {
    border-color: var(--cs-brand-strong);
    background: var(--cs-brand-strong);
}


/* =========================================================
   NOTICES
   ========================================================= */

.cs-ticket-notice {
    margin-bottom: 16px;
    padding: 12px 14px;
    border: 1px solid #dbe4ef;
    border-radius: 12px;
    background: var(--cs-surface);
    color: #334155;
    font-size: 13.5px;
    line-height: 1.5;
}


.cs-ticket-notice-success {
    border-color: #bbf7d0;
    background: #f0fdf4;
    color: #166534;
}


.cs-ticket-notice-error {
    border-color: #fecaca;
    background: #fef2f2;
    color: #991b1b;
}


.cs-ticket-notice-warning {
    border-color: #fde68a;
    background: #fffbeb;
    color: #92400e;
}


/* =========================================================
   STATUS TABS
   ========================================================= */

.cs-ticket-tabs {
    display: flex;
    align-items: center;
    gap: 4px;
    padding: 5px;
    margin-bottom: 14px;
    overflow-x: auto;
    border: 1px solid #e4e9f2;
    border-radius: 12px;
    background: var(--cs-surface);
}


.cs-ticket-tab {
    min-height: 34px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 0 12px;
    border: 0;
    border-radius: 10px;
    background: transparent;
    color: var(--cs-text-muted);
    font-family: inherit;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
}


.cs-ticket-tab:hover {
    background: #f8fafc;
    color: #334155;
}


.cs-ticket-tab.active {
    background: var(--cs-brand-soft);
    color: var(--cs-brand-strong);
}


.cs-ticket-tab-count {
    min-width: 18px;
    padding: 2px 5px;
    border-radius: 999px;
    background: #f1f5f9;
    color: #94a3b8;
    font-size: 12px;
    text-align: center;
}


.cs-ticket-tab.active
.cs-ticket-tab-count {
    background: var(--cs-brand-soft-2);
    color: var(--cs-brand);
}


/* =========================================================
   FILTER PANEL
   ========================================================= */

.cs-ticket-filter-panel {
    padding: 14px;
    margin-bottom: 14px;
    border: 1px solid #e4e9f2;
    border-radius: 12px;
    background: var(--cs-surface);
}


.cs-ticket-filter-grid {
    display: grid;
    grid-template-columns:
        minmax(230px, 1.8fr)
        repeat(
            4,
            minmax(130px, 1fr)
        )
        auto;
    gap: 9px;
}


.cs-ticket-search-wrap {
    position: relative;
}


.cs-ticket-search-icon {
    position: absolute;
    top: 50%;
    left: 14px;
    z-index: 1;
    width: 18px;
    height: 18px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transform: translateY(-50%);
    color: #94a3b8;
    pointer-events: none;
}


.cs-ticket-search,
.cs-ticket-select {
    width: 100%;
    height: 38px;
    box-sizing: border-box;
    border: 1px solid #d3dbe8;
    border-radius: 10px;
    outline: none;
    background: var(--cs-surface);
    color: #475569;
    font-family: inherit;
    font-size: 13px;
}


.cs-ticket-search {
    padding: 0 12px 0 44px;
    background: #f8fafc;
}


.cs-ticket-search::-webkit-search-decoration,
.cs-ticket-search::-webkit-search-cancel-button,
.cs-ticket-search::-webkit-search-results-button,
.cs-ticket-search::-webkit-search-results-decoration {
    -webkit-appearance: none;
    appearance: none;
    display: none;
}


.cs-ticket-select {
    padding: 0 10px;
    cursor: pointer;
}


.cs-ticket-search:focus,
.cs-ticket-select:focus {
    border-color: var(--cs-brand-soft-2);
    box-shadow:
        0 0 0 3px
        rgba(
            37,
            99,
            235,
            .08
        );
}


.cs-ticket-reset {
    height: 38px;
    padding: 0 13px;
    border: 1px solid #d3dbe8;
    border-radius: 10px;
    background: var(--cs-surface);
    color: var(--cs-text-muted);
    font-family: inherit;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}


.cs-ticket-reset:hover {
    background: #f8fafc;
    color: #334155;
}


/* =========================================================
   QUEUE INFORMATION
   ========================================================= */

.cs-ticket-queue-info {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 9px;
}


.cs-ticket-result-count {
    color: var(--cs-text-muted);
    font-size: 13px;
}


.cs-ticket-result-count strong {
    color: var(--cs-text);
}


.cs-ticket-view-info {
    color: #94a3b8;
    font-size: 12.5px;
}


/* =========================================================
   TABLE
   ========================================================= */

.cs-ticket-table-card {
    overflow: hidden;
    border: 1px solid #e4e9f2;
    border-radius: 14px;
    background: var(--cs-surface);
}


.cs-ticket-table-wrapper {
    width: 100%;
    overflow-x: auto;
}


.cs-ticket-table {
    width: 100%;
    min-width: 1180px;
    border-collapse: collapse;
}


.cs-ticket-table th {
    height: 42px;
    padding: 0 13px;
    border-bottom:
        1px solid #e4e9f2;
    background: #f8fafc;
    color: #94a3b8;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: .045em;
    text-align: left;
    text-transform: uppercase;
    white-space: nowrap;
}


.cs-ticket-table td {
    padding: 12px 13px;
    border-bottom:
        1px solid #f1f5f9;
    color: #475569;
    font-size: 12.5px;
    vertical-align: middle;
    white-space: nowrap;
}


.cs-ticket-table tbody tr {
    cursor: pointer;
    transition:
        background .12s ease;
}


.cs-ticket-table tbody tr:hover {
    background: #f8fbff;
}


.cs-ticket-table
tbody
tr:last-child
td {
    border-bottom: 0;
}


.cs-ticket-checkbox {
    width: 14px;
    height: 14px;
    margin: 0;
    accent-color: var(--cs-brand);
    cursor: pointer;
}


.cs-ticket-id {
    color: var(--cs-brand);
    font-size: 12px;
    font-weight: 700;
}


.cs-ticket-subject {
    display: block;
    width: 245px;
    max-width: 245px;
    overflow: hidden;
    color: #1e293b;
    font-size: 12.5px;
    font-weight: 700;
    text-overflow: ellipsis;
}


.cs-ticket-customer {
    color: #475569;
    font-size: 12.5px;
    font-weight: 600;
}


.cs-ticket-secondary {
    color: var(--cs-text-muted);
    font-size: 12px;
}


/* =========================================================
   AGENT
   ========================================================= */

.cs-ticket-agent {
    display: flex;
    align-items: center;
    gap: 7px;
}


.cs-ticket-agent-avatar {
    width: 25px;
    height: 25px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    border-radius: 50%;
    background: var(--cs-brand-soft);
    color: var(--cs-brand);
    font-size: 11px;
    font-weight: 700;
}


.cs-ticket-agent-name {
    color: #475569;
    font-size: 12px;
}


.cs-ticket-unassigned {
    color: #94a3b8;
    font-size: 12px;
    font-style: italic;
}


/* =========================================================
   STATUS
   ========================================================= */

.cs-ticket-status {
    display: inline-flex;
    align-items: center;
    min-height: 22px;
    padding: 0 8px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
}


.cs-status-new {
    background: var(--cs-brand-soft);
    color: var(--cs-brand-strong);
}


.cs-status-open {
    background: #eef6ff;
    color: var(--cs-brand);
}


.cs-status-progress {
    background: var(--cs-brand-soft);
    color: var(--cs-brand);
}


.cs-status-pending {
    background: #fff7ed;
    color: #c2410c;
}


.cs-status-resolved {
    background: #ecfdf5;
    color: #047857;
}


.cs-status-closed {
    background: #f1f5f9;
    color: var(--cs-text-muted);
}


/* =========================================================
   SLA
   ========================================================= */

.cs-ticket-sla {
    display: inline-flex;
    align-items: center;
    min-height: 22px;
    padding: 0 8px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
    white-space: nowrap;
}

.cs-sla-on-track,
.cs-sla-met {
    background: #ecfdf5;
    color: #047857;
}

.cs-sla-due-soon {
    background: #fffbeb;
    color: #b45309;
}

.cs-sla-breached {
    background: #fef2f2;
    color: #b91c1c;
}

.cs-sla-paused {
    background: var(--cs-brand-soft);
    color: var(--cs-brand-strong);
}

.cs-sla-not-configured,
.cs-sla-unavailable {
    background: #f1f5f9;
    color: var(--cs-text-muted);
}


/* =========================================================
   PRIORITY
   ========================================================= */

.cs-ticket-priority {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 12px;
    font-weight: 700;
}


.cs-ticket-priority-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
}


.cs-priority-critical {
    color: #b91c1c;
}


.cs-priority-critical
.cs-ticket-priority-dot {
    background: #dc2626;
}


.cs-priority-high {
    color: #c2410c;
}


.cs-priority-high
.cs-ticket-priority-dot {
    background: #f97316;
}


.cs-priority-medium {
    color: #a16207;
}


.cs-priority-medium
.cs-ticket-priority-dot {
    background: #eab308;
}


.cs-priority-low {
    color: var(--cs-text-muted);
}


.cs-priority-low
.cs-ticket-priority-dot {
    background: #94a3b8;
}


.cs-ticket-source,
.cs-ticket-updated {
    color: var(--cs-text-muted);
    font-size: 12px;
}


/* =========================================================
   EMPTY
   ========================================================= */

.cs-ticket-empty {
    padding: 64px 20px;
    text-align: center;
}


.cs-ticket-empty-icon {
    width: 44px;
    height: 44px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 12px;
    border-radius: 12px;
    background: #f1f5f9;
    color: var(--cs-text-muted);
    font-size: 19px;
}


.cs-ticket-empty-title {
    color: #334155;
    font-size: 14px;
    font-weight: 700;
}


.cs-ticket-empty-description {
    max-width: 420px;
    margin: 6px auto 0;
    color: #94a3b8;
    font-size: 12.5px;
    line-height: 1.55;
}


/* =========================================================
   CREATE TICKET MODAL
   ========================================================= */

.cs-ticket-modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 1300;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 22px;
    background:
        rgba(
            15,
            23,
            42,
            .48
        );
}


.cs-ticket-modal-backdrop.is-open {
    display: flex;
}


.cs-ticket-modal {
    width: min(
        690px,
        100%
    );
    max-height:
        calc(
            100vh - 44px
        );
    overflow: auto;
    border:
        1px solid #dfe5ee;
    border-radius: 16px;
    background: var(--cs-surface);
    box-shadow:
        0 24px 70px
        rgba(
            15,
            23,
            42,
            .24
        );
}


.cs-ticket-modal-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    padding: 20px 22px;
    border-bottom:
        1px solid #dfe5ee;
}


.cs-ticket-modal-title {
    margin: 0;
    color: var(--cs-text);
    font-size: 19px;
    font-weight: 700;
}


.cs-ticket-modal-subtitle {
    margin: 5px 0 0;
    color: var(--cs-text-muted);
    font-size: 13px;
    line-height: 1.5;
}


.cs-ticket-modal-close {
    width: 34px;
    height: 34px;
    border: 0;
    border-radius: 10px;
    background: transparent;
    color: var(--cs-text-muted);
    cursor: pointer;
    font-size: 22px;
}


.cs-ticket-modal-close:hover {
    background: #f1f5f9;
    color: var(--cs-text);
}


.cs-ticket-modal-body {
    padding: 22px;
}


.cs-ticket-form-grid {
    display: grid;
    grid-template-columns:
        repeat(
            2,
            minmax(0, 1fr)
        );
    gap: 16px;
}


.cs-ticket-form-field-full {
    grid-column: 1 / -1;
}


.cs-ticket-form-field label {
    display: block;
    margin-bottom: 7px;
    color: #334155;
    font-size: 13px;
    font-weight: 700;
}


.cs-ticket-required {
    color: #dc2626;
}


.cs-ticket-form-control {
    width: 100%;
    min-height: 42px;
    padding: 9px 11px;
    border:
        1px solid #cbd5e1;
    border-radius: 12px;
    background: var(--cs-surface);
    color: var(--cs-text);
    font-family: inherit;
    font-size: 13.5px;
    outline: none;
}


.cs-ticket-form-control:focus {
    border-color: var(--cs-brand);
    box-shadow:
        0 0 0 3px
        rgba(
            37,
            99,
            235,
            .10
        );
}


textarea.cs-ticket-form-control {
    min-height: 120px;
    resize: vertical;
    line-height: 1.5;
}


.cs-ticket-create-help {
    margin-top: 8px;
    color: #94a3b8;
    font-size: 12.5px;
    line-height: 1.5;
}


.cs-ticket-create-help.is-error {
    color: #b45309;
}


.cs-ticket-modal-footer {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
    padding: 16px 22px 20px;
    border-top:
        1px solid #dfe5ee;
}


.cs-ticket-modal-cancel,
.cs-ticket-modal-submit {
    min-height: 40px;
    padding: 0 16px;
    border-radius: 12px;
    font-family: inherit;
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
}


.cs-ticket-modal-cancel {
    border:
        1px solid #cbd5e1;
    background: var(--cs-surface);
    color: #334155;
}


.cs-ticket-modal-submit {
    border:
        1px solid var(--cs-brand);
    background: var(--cs-brand);
    color: #ffffff;
}


.cs-ticket-modal-submit:disabled {
    border-color: #94a3b8;
    background: #94a3b8;
    cursor: not-allowed;
}


/* =========================================================
   RESPONSIVE
   ========================================================= */

@media (max-width: 1100px) {

    .cs-ticket-filter-grid {
        grid-template-columns:
            minmax(220px, 1fr)
            repeat(
                2,
                minmax(130px, 1fr)
            );
    }
}


@media (max-width: 720px) {

    .cs-ticket-header {
        flex-direction: column;
    }


    .cs-ticket-actions {
        width: 100%;
    }


    .cs-ticket-btn {
        flex: 1;
    }


    .cs-ticket-filter-grid,
    .cs-ticket-form-grid {
        grid-template-columns:
            1fr;
    }


    .cs-ticket-form-field-full {
        grid-column: auto;
    }


    .cs-ticket-queue-info {
        align-items: flex-start;
        flex-direction: column;
    }
}

</style>


<div class="cs-ticket-page">

    <!-- HEADER -->

    <div class="cs-ticket-header">

        <div>

            <h1 class="cs-ticket-title">
                Tickets
            </h1>

            <p class="cs-ticket-description">
                Manage customer requests,
                assignments, priorities and
                support status.
            </p>

        </div>


        <div class="cs-ticket-actions">

            <button
                type="button"
                class="cs-ticket-btn"
                onclick="refreshCustomerSupportTickets()"
            >
                Refresh
            </button>


            <?php if ($canCreateTicket): ?>
                <button
                    type="button"
                    class="
                        cs-ticket-btn
                        cs-ticket-btn-primary
                    "
                    onclick="createCustomerSupportTicket()"
                >
                    + New Ticket
                </button>
            <?php endif; ?>

        </div>

    </div>


    <!-- FLASH -->

    <?php if (
        !empty(
            $customerSupportSuccess
        )
    ): ?>

        <div
            class="
                cs-ticket-notice
                cs-ticket-notice-success
            "
        >
            <?= esc(
                $customerSupportSuccess
            ) ?>
        </div>

    <?php endif; ?>


    <?php if (
        !empty(
            $customerSupportError
        )
    ): ?>

        <div
            class="
                cs-ticket-notice
                cs-ticket-notice-error
            "
        >
            <?= esc(
                $customerSupportError
            ) ?>
        </div>

    <?php endif; ?>


    <?php if (!empty($csJsonEndpoint)): ?>

        <div
            id="csTicketPersistenceWarning"
            hidden
            class="
                cs-ticket-notice
                cs-ticket-notice-warning
            "
        >

            Ticket persistence is not ready.

            Verify the Customer Support database connection and

            <strong>
                cs_tickets
            </strong>

            table.

        </div>

    <?php elseif (
        !$ticketSetupReady
    ): ?>

        <div
            class="
                cs-ticket-notice
                cs-ticket-notice-warning
            "
        >

            Ticket persistence is not ready.

            Verify the Customer Support tenant,
            database connection and

            <strong>
                cs_tickets
            </strong>

            table.

        </div>

    <?php endif; ?>


    <!-- STATUS -->

    <div
        class="cs-ticket-tabs"
        id="csTicketTabs"
    >

        <?php foreach (
            $statusCounts
            as $statusName => $count
        ): ?>

            <button
                type="button"
                class="
                    cs-ticket-tab
                    <?=
                        $statusName === $activeTicketStatusName
                            ? ' active'
                            : ''
                    ?>
                "
                data-status="<?=
                    esc(
                        $statusName,
                        'attr'
                    )
                ?>"
                onclick='setCustomerSupportTicketStatus(
                    <?= json_encode(
                        $statusName
                    ) ?>,
                    this
                )'
            >

                <?= esc(
                    $statusName
                ) ?>

                <span
                    class="
                        cs-ticket-tab-count
                    "
                >
                    <?= (int) $count ?>
                </span>

            </button>

        <?php endforeach; ?>

    </div>


    <?php
        $savedViews = isset($savedViews) && is_array($savedViews) ? $savedViews : array();
    ?>
    <?php if (!empty($savedViews) || !empty($authorization['permissions']['saved_view.manage']) || !empty($authorization['permissions']['__all__'])): ?>
    <div class="cs-ticket-filter-panel" style="margin-bottom:10px">
        <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center">
            <strong style="font-size:.85rem;color:var(--cs-text-muted)">Views</strong>
            <?php foreach ($savedViews as $view): ?>
                <button
                    type="button"
                    class="cs-ticket-btn"
                    data-cs-view-id="<?= (int) (isset($view['id']) ? $view['id'] : 0) ?>"
                    data-cs-view-filters="<?= esc(json_encode(isset($view['filters']) ? $view['filters'] : array()), 'attr') ?>"
                    onclick="applyCustomerSupportSavedView(this)"
                >
                    <?= esc($view['view_name']) ?>
                </button>
            <?php endforeach; ?>
            <?php if (!empty($authorization['permissions']['saved_view.manage']) || !empty($authorization['permissions']['__all__'])): ?>
                <button type="button" class="cs-ticket-btn cs-ticket-btn-primary" onclick="document.getElementById('csSavedViewFormWrap').style.display='block'">+ New View</button>
            <?php endif; ?>
        </div>
        <?php if (!empty($authorization['permissions']['saved_view.manage']) || !empty($authorization['permissions']['__all__'])): ?>
        <div id="csSavedViewFormWrap" style="display:none;margin-top:12px">
            <form method="post" action="<?= site_url('customer-support/tickets/views/save') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="0">
                <div class="cs-ticket-filter-grid">
                    <input class="cs-ticket-search" name="view_name" required placeholder="View name">
                    <select class="cs-ticket-select" name="visibility">
                        <option value="PRIVATE">Private</option>
                        <option value="TEAM">Team</option>
                        <option value="SHARED">Shared</option>
                    </select>
                    <input class="cs-ticket-search" id="csSavedViewFiltersJson" name="filters_json" placeholder='{"status":"Open","priority":"High"}' value="">
                    <button class="cs-ticket-btn cs-ticket-btn-primary" type="submit">Save View</button>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>


    <!-- FILTERS -->

    <div
        class="
            cs-ticket-filter-panel
        "
        data-cs-filters="tickets"
    >

        <div
            class="
                cs-ticket-filter-grid
            "
        >

            <div
                class="
                    cs-ticket-search-wrap
                "
            >

                <span
                    class="
                        cs-ticket-search-icon
                    "
                >
                    <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="6.6"/><path d="m16 16 4.6 4.6"/></svg>
                </span>

                <input
                    type="search"
                    id="csTicketSearch"
                    class="cs-ticket-search"
                    placeholder="Search ticket, subject, customer..."
                    autocomplete="off"
                    value="<?= esc(isset($ticketListQuery['q']) ? $ticketListQuery['q'] : '', 'attr') ?>"
                    oninput="filterCustomerSupportTickets()"
                >

            </div>


            <select
                id="csTicketProduct"
                class="cs-ticket-select"
                onchange="filterCustomerSupportTickets()"
            >

                <option value="">
                    All Products
                </option>

                <?php foreach (
                    $products
                    as $product
                ): ?>

                    <option
                        value="<?=
                            esc(
                                $product,
                                'attr'
                            )
                        ?>"
                        <?= (isset($ticketListQuery['product']) && (string) $ticketListQuery['product'] === (string) $product) ? 'selected' : '' ?>
                    >
                        <?= esc(
                            $product
                        ) ?>
                    </option>

                <?php endforeach; ?>

            </select>


            <select
                id="csTicketTeam"
                class="cs-ticket-select"
                onchange="filterCustomerSupportTickets()"
            >

                <option value="">
                    All Teams
                </option>

                <?php foreach (
                    $teams
                    as $team
                ): ?>

                    <option
                        value="<?=
                            esc(
                                $team,
                                'attr'
                            )
                        ?>"
                        <?= (isset($ticketListQuery['team']) && (string) $ticketListQuery['team'] === (string) $team) ? 'selected' : '' ?>
                    >
                        <?= esc(
                            $team
                        ) ?>
                    </option>

                <?php endforeach; ?>

            </select>


            <select
                id="csTicketAgent"
                class="cs-ticket-select"
                onchange="filterCustomerSupportTickets()"
            >

                <option value="">
                    All Agents
                </option>

                <?php foreach (
                    $agents
                    as $agent
                ): ?>

                    <option
                        value="<?=
                            esc(
                                $agent,
                                'attr'
                            )
                        ?>"
                        <?= (isset($ticketListQuery['agent']) && (string) $ticketListQuery['agent'] === (string) $agent) ? 'selected' : '' ?>
                    >
                        <?= esc(
                            $agent
                        ) ?>
                    </option>

                <?php endforeach; ?>

            </select>


            <select
                id="csTicketPriority"
                class="cs-ticket-select"
                onchange="filterCustomerSupportTickets()"
            >

                <option value="">
                    All Priorities
                </option>

                <?php foreach (
                    $priorities
                    as $priority
                ): ?>

                    <option
                        value="<?=
                            esc(
                                $priority,
                                'attr'
                            )
                        ?>"
                        <?= (isset($ticketListQuery['priority']) && (string) $ticketListQuery['priority'] === (string) $priority) ? 'selected' : '' ?>
                    >
                        <?= esc(
                            $priority
                        ) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <select
                id="csTicketBranchScope"
                class="cs-ticket-select"
                onchange="(function(el){var u=new URL(window.location.href); if(el.value){u.searchParams.set('branch_id', el.value);}else{u.searchParams.delete('branch_id');} window.location=u.toString();})(this)"
            >
                <option value=""<?= $currentBranchScopeId === null ? ' selected' : '' ?>>
                    All authorized branches
                </option>
                <?php foreach ($branchFilterOptions as $branchOption): ?>
                    <?php
                        $optId = isset($branchOption['id']) ? (int) $branchOption['id'] : 0;
                        $optName = isset($branchOption['name']) ? (string) $branchOption['name'] : '';
                        if ($optId <= 0) {
                            continue;
                        }
                    ?>
                    <option
                        value="<?= esc((string) $optId, 'attr') ?>"
                        <?= ($currentBranchScopeId !== null && (int) $currentBranchScopeId === $optId) ? 'selected' : '' ?>
                    >
                        <?= esc($optName) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select
                id="csTicketSourceModule"
                class="cs-ticket-select"
                onchange="filterCustomerSupportTickets()"
            >
                <option value="">All Modules</option>
                <?php foreach ($sourceModules as $sourceModule): ?>
                    <option value="<?= esc($sourceModule, 'attr') ?>"><?= esc($sourceModule) ?></option>
                <?php endforeach; ?>
            </select>

            <input type="hidden" id="csTicketSourceFilter" value="">


            <button
                type="button"
                class="cs-ticket-reset"
                onclick="resetCustomerSupportTicketFilters()"
            >
                Reset
            </button>

        </div>

    </div>


    <!-- RESULT COUNT -->

    <div
        class="
            cs-ticket-queue-info
        "
    >

        <div
            class="
                cs-ticket-result-count
            "
            id="csTicketResultCount"
        >

            <?php
                $queueTotal = isset($ticketListMeta['total']) ? (int) $ticketListMeta['total'] : count($tickets);
                $queuePage = isset($ticketListMeta['page']) ? (int) $ticketListMeta['page'] : 1;
                $queuePerPage = isset($ticketListMeta['per_page']) ? (int) $ticketListMeta['per_page'] : max(1, count($tickets));
                $queueFrom = $queueTotal > 0 ? (($queuePage - 1) * $queuePerPage) + 1 : 0;
                $queueTo = $queueTotal > 0 ? min($queueTotal, $queuePage * $queuePerPage) : 0;
            ?>
            Showing

            <strong id="csTicketResultRange">
                <?= !empty($csJsonEndpoint) ? '…' : ($queueTotal > 0 ? ((int) $queueFrom . '–' . (int) $queueTo . ' of ' . (int) $queueTotal) : '0') ?>
            </strong>

            tickets

        </div>


        <div
            class="
                cs-ticket-view-info
            "
        >
            Support Queue
        </div>

    </div>


    <!-- TABLE -->

    <section
        class="
            cs-ticket-table-card
        "
    >

        <div
            class="
                cs-ticket-table-wrapper
            "
            id="csTicketTableWrapper"
        >

            <table
                class="
                    cs-ticket-table
                "
                data-cs-module="tickets"
                data-cs-server-page="1"
            >

                <thead>

                    <tr>

                        <th
                            data-cs-lock="1"
                            style="
                                width:40px;
                            "
                        >

                            <input
                                type="checkbox"
                                class="
                                    cs-ticket-checkbox
                                "
                                id="csSelectAllTickets"
                                onclick="toggleAllCustomerSupportTickets(this)"
                            >

                        </th>

                        <th data-cs-col="ticket_id">
                            Ticket
                        </th>

                        <th data-cs-col="subject">
                            Subject
                        </th>

                        <th data-cs-col="customer">
                            Customer
                        </th>

                        <th data-cs-col="product">
                            Product
                        </th>

                        <th data-cs-col="team">
                            Team
                        </th>

                        <th data-cs-col="agent">
                            Agent
                        </th>

                        <th data-cs-col="priority">
                            Priority
                        </th>

                        <th data-cs-col="status">
                            Status
                        </th>

                        <th data-cs-col="sla">
                            SLA
                        </th>

                        <th data-cs-col="source">
                            Source
                        </th>

                        <th data-cs-col="updated">
                            Updated
                        </th>

                    </tr>

                </thead>


                <tbody id="csTicketTableBody">

                    <?php if (!empty($csJsonEndpoint)): ?>
                    <tr data-placeholder="1">
                        <td colspan="12">Loading tickets…</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach (
                        $tickets
                        as $ticket
                    ): ?>


                        <?php

                        $ticketId =
                            isset(
                                $ticket['id']
                            )
                                ? (string)
                                    $ticket['id']
                                : '';

                        $subject =
                            isset(
                                $ticket['subject']
                            )
                                ? (string)
                                    $ticket['subject']
                                : '';

                        $customer =
                            isset(
                                $ticket['customer']
                            )
                                ? (string)
                                    $ticket['customer']
                                : 'Unknown Customer';

                        $product =
                            isset(
                                $ticket['product']
                            )
                                ? (string)
                                    $ticket['product']
                                : 'Unmapped';

                        $team =
                            isset(
                                $ticket['team']
                            )
                                ? (string)
                                    $ticket['team']
                                : 'Unassigned';

                        $agent =
                            isset(
                                $ticket['agent']
                            )
                                ? (string)
                                    $ticket['agent']
                                : 'Unassigned';

                        $priority =
                            isset(
                                $ticket['priority']
                            )
                                ? (string)
                                    $ticket['priority']
                                : 'Medium';

                        $status =
                            isset(
                                $ticket['status']
                            )
                                ? (string)
                                    $ticket['status']
                                : 'New';

                        $source =
                            isset(
                                $ticket['source']
                            )
                                ? (string)
                                    $ticket['source']
                                : 'Internal';

                        $ticketSla =
                            isset($ticket['sla'])
                            && is_array($ticket['sla'])
                                ? $ticket['sla']
                                : array();

                        $slaStatus =
                            isset($ticketSla['status'])
                                ? (string) $ticketSla['status']
                                : 'Not configured';

                        $slaClass =
                            'cs-sla-'
                            . strtolower(
                                str_replace(
                                    array(' ', '_'),
                                    '-',
                                    $slaStatus
                                )
                            );

                        $slaTitle =
                            isset($ticketSla['remaining'])
                                ? (string) $ticketSla['remaining']
                                : '';

                        $updated =
                            isset(
                                $ticket['updated']
                            )
                                ? (string)
                                    $ticket['updated']
                                : '';

                        $ticketUrl =
                            site_url(
                                'customer-support/tickets/'
                                . rawurlencode(
                                    $ticketId
                                )
                            );

                        ?>


                        <tr
                            class="
                                cs-ticket-row
                            "
                            data-id="<?=
                                esc(
                                    $ticketId,
                                    'attr'
                                )
                            ?>"
                            data-subject="<?=
                                esc(
                                    $subject,
                                    'attr'
                                )
                            ?>"
                            data-customer="<?=
                                esc(
                                    $customer,
                                    'attr'
                                )
                            ?>"
                            data-product="<?=
                                esc(
                                    $product,
                                    'attr'
                                )
                            ?>"
                            data-team="<?=
                                esc(
                                    $team,
                                    'attr'
                                )
                            ?>"
                            data-agent="<?=
                                esc(
                                    $agent,
                                    'attr'
                                )
                            ?>"
                            data-priority="<?=
                                esc(
                                    $priority,
                                    'attr'
                                )
                            ?>"
                            data-status="<?=
                                esc(
                                    $status,
                                    'attr'
                                )
                            ?>"
                            data-source="<?=
                                esc(
                                    $source,
                                    'attr'
                                )
                            ?>"
                            data-source-module="<?=
                                esc(
                                    isset($ticket['source_module']) ? $ticket['source_module'] : '',
                                    'attr'
                                )
                            ?>"
                            data-record-type="<?=
                                esc(
                                    isset($ticket['record_type']) ? $ticket['record_type'] : '',
                                    'attr'
                                )
                            ?>"
                            data-url="<?=
                                esc(
                                    $ticketUrl,
                                    'attr'
                                )
                            ?>"
                            onclick="openCustomerSupportTicket(
                                event,
                                this
                            )"
                        >

                            <td>

                                <input
                                    type="checkbox"
                                    class="
                                        cs-ticket-checkbox
                                        cs-ticket-row-checkbox
                                    "
                                    onclick="customerSupportTicketCheckboxClick(event)"
                                >

                            </td>


                            <td>

                                <span
                                    class="
                                        cs-ticket-id
                                    "
                                >
                                    <?= esc(
                                        $ticketId
                                    ) ?>
                                </span>

                            </td>


                            <td>

                                <span
                                    class="
                                        cs-ticket-subject
                                    "
                                    title="<?=
                                        esc(
                                            $subject,
                                            'attr'
                                        )
                                    ?>"
                                >
                                    <?= esc(
                                        $subject
                                    ) ?>
                                </span>

                            </td>


                            <td>

                                <span
                                    class="
                                        cs-ticket-customer
                                    "
                                >
                                    <?php if (!empty($ticket['requester_kind']) && $ticket['requester_kind'] === 'internal'): ?>
                                        <?= esc($customer) ?>
                                        <div class="meta">Internal E-Factor User</div>
                                    <?php else: ?>
                                    <?= esc(
                                        $customer
                                    ) ?>
                                    <?php endif; ?>
                                </span>

                            </td>


                            <td>

                                <span
                                    class="
                                        cs-ticket-secondary
                                    "
                                >
                                    <?= esc(
                                        $product
                                    ) ?>
                                </span>

                            </td>


                            <td>

                                <span
                                    class="
                                        cs-ticket-secondary
                                    "
                                >
                                    <?= esc(
                                        $team
                                    ) ?>
                                </span>

                            </td>


                            <td>

                                <?php if (
                                    strcasecmp(
                                        $agent,
                                        'Unassigned'
                                    ) === 0
                                ): ?>

                                    <span
                                        class="
                                            cs-ticket-unassigned
                                        "
                                    >
                                        Unassigned
                                    </span>

                                <?php else: ?>

                                    <div
                                        class="
                                            cs-ticket-agent
                                        "
                                    >

                                        <span
                                            class="
                                                cs-ticket-agent-avatar
                                            "
                                        >
                                            <?= esc(
                                                $agentInitialsFor(
                                                    $agent
                                                )
                                            ) ?>
                                        </span>

                                        <span
                                            class="
                                                cs-ticket-agent-name
                                            "
                                        >
                                            <?= esc(
                                                $agent
                                            ) ?>
                                        </span>

                                    </div>

                                <?php endif; ?>

                            </td>


                            <td>

                                <span
                                    class="
                                        cs-ticket-priority
                                        <?=
                                            esc(
                                                $priorityClassFor(
                                                    $priority
                                                ),
                                                'attr'
                                            )
                                        ?>
                                    "
                                >

                                    <span
                                        class="
                                            cs-ticket-priority-dot
                                        "
                                    ></span>

                                    <?= esc(
                                        $priority
                                    ) ?>

                                </span>

                            </td>


                            <td>

                                <span
                                    class="
                                        cs-ticket-status
                                        <?=
                                            esc(
                                                $statusClassFor(
                                                    $status
                                                ),
                                                'attr'
                                            )
                                        ?>
                                    "
                                >
                                    <?= esc(
                                        $status
                                    ) ?>
                                </span>

                            </td>


                            <td>

                                <span
                                    class="
                                        cs-ticket-sla
                                        <?= esc(
                                            $slaClass,
                                            'attr'
                                        ) ?>
                                    "
                                    title="<?= esc(
                                        $slaTitle,
                                        'attr'
                                    ) ?>"
                                >
                                    <?= esc(
                                        $slaStatus
                                    ) ?>
                                </span>

                            </td>


                            <td>

                                <span
                                    class="
                                        cs-ticket-source
                                    "
                                >
                                    <?= esc(
                                        $source
                                    ) ?>
                                </span>

                            </td>


                            <td>

                                <span
                                    class="
                                        cs-ticket-updated
                                    "
                                >
                                    <?= esc(
                                        $updated
                                    ) ?>
                                </span>

                            </td>

                        </tr>

                    <?php endforeach; ?>
                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <?php if (!empty($ticketListMeta['pages']) && (int) $ticketListMeta['pages'] > 1): ?>
            <?php
                $pageNow = (int) $ticketListMeta['page'];
                $pageLast = (int) $ticketListMeta['pages'];
                $pageQuery = isset($ticketListQuery) && is_array($ticketListQuery) ? $ticketListQuery : array();
                $pageLink = function ($pageNumber) use ($pageQuery) {
                    $params = array();
                    foreach (array('q', 'status', 'priority', 'product', 'team', 'agent', 'source', 'source_module', 'sort', 'dir', 'per_page') as $key) {
                        if (!isset($pageQuery[$key]) || trim((string) $pageQuery[$key]) === '' || (string) $pageQuery[$key] === '0' && $key === 'per_page') {
                            continue;
                        }
                        if ($key === 'status' && strcasecmp((string) $pageQuery[$key], 'All') === 0) {
                            continue;
                        }
                        $params[$key] = $pageQuery[$key];
                    }
                    if (isset($_GET['branch_id']) && (string) $_GET['branch_id'] !== '') {
                        $params['branch_id'] = (string) $_GET['branch_id'];
                    }
                    $params['page'] = (int) $pageNumber;
                    return site_url('customer-support/tickets') . '?' . http_build_query($params);
                };
            ?>
            <div class="cs-ticket-queue-info" style="display:flex;justify-content:flex-end;gap:8px;align-items:center">
                <?php if ($pageNow > 1): ?>
                    <a class="cs-ticket-btn" href="<?= esc($pageLink($pageNow - 1), 'attr') ?>">Previous</a>
                <?php endif; ?>
                <span class="cs-ticket-result-count">Page <?= (int) $pageNow ?> of <?= (int) $pageLast ?></span>
                <?php if ($pageNow < $pageLast): ?>
                    <a class="cs-ticket-btn" href="<?= esc($pageLink($pageNow + 1), 'attr') ?>">Next</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($csJsonEndpoint)): ?>
            <div id="csTicketPager" class="cs-ticket-queue-info" style="display:flex;justify-content:flex-end;gap:8px;align-items:center"></div>
        <?php endif; ?>


        <!-- EMPTY STATE -->

        <div
            class="
                cs-ticket-empty
            "
            id="csTicketEmptyState"
            style="<?=
                (!empty($csJsonEndpoint) || !empty($tickets))
                    ? 'display:none;'
                    : ''
            ?>"
        >

            <div
                class="
                    cs-ticket-empty-icon
                "
            >
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.5 13h4l1.2 2.2h6.6L16.5 13h4"/><path d="M6.4 4.5h11.2l2.9 8.5v4.5a2 2 0 0 1-2 2H5.5a2 2 0 0 1-2-2V13l2.9-8.5Z"/></svg>
            </div>


            <div
                class="
                    cs-ticket-empty-title
                "
                id="
                    csTicketEmptyTitle
                "
            >

                <?=
                    empty($tickets)
                        ? 'No tickets yet'
                        : 'No tickets found'
                ?>

            </div>


            <div
                class="
                    cs-ticket-empty-description
                "
                id="
                    csTicketEmptyDescription
                "
            >

                <?php if (
                    empty($tickets)
                ): ?>

                    Create the first support
                    ticket or wait for an
                    incoming customer request.

                <?php else: ?>

                    Change the current filters
                    to see more tickets.

                <?php endif; ?>

            </div>

        </div>

    </section>

</div>


<!-- =========================================================
     CREATE TICKET MODAL
     ========================================================= -->

<?php if ($canCreateTicket): ?>
<div
    id="csNewTicketModal"
    class="
        cs-ticket-modal-backdrop
    "
    aria-hidden="true"
    onclick="
        closeNewTicketModalFromBackdrop(
            event
        )
    "
>

    <div
        class="
            cs-ticket-modal
        "
        role="dialog"
        aria-modal="true"
        aria-labelledby="
            csNewTicketModalTitle
        "
    >

        <div
            class="
                cs-ticket-modal-header
            "
        >

            <div>

                <h2
                    id="
                        csNewTicketModalTitle
                    "
                    class="
                        cs-ticket-modal-title
                    "
                >
                    Create Ticket
                </h2>

                <p
                    class="
                        cs-ticket-modal-subtitle
                    "
                >
                    Create a support request
                    for the current Customer
                    Support tenant.
                </p>

            </div>


            <button
                type="button"
                class="
                    cs-ticket-modal-close
                "
                aria-label="Close"
                onclick="
                    closeNewTicketModal()
                "
            >
                ×
            </button>

        </div>


        <form
            method="post"
            action="<?=
                site_url(
                    'customer-support/tickets/create'
                )
            ?>"
            id="csNewTicketForm"
        >

            <?= csrf_field() ?>


            <div
                class="
                    cs-ticket-modal-body
                "
            >

                <div
                    class="
                        cs-ticket-form-grid
                    "
                >

                    <!-- CUSTOMER -->

                    <div
                        class="
                            cs-ticket-form-field
                        "
                    >

                        <label
                            for="
                                csNewTicketCustomer
                            "
                        >

                            Customer

                            <span
                                class="
                                    cs-ticket-required
                                "
                            >
                                *
                            </span>

                        </label>


                        <select
                            id="
                                csNewTicketCustomer
                            "
                            name="customer_id"
                            class="
                                cs-ticket-form-control
                            "
                            required
                        >

                            <option value="">
                                Select customer
                            </option>


                            <?php foreach (
                                $createCustomers
                                as $customerItem
                            ): ?>


                                <?php

                                $customerItemId =
                                    isset(
                                        $customerItem[
                                            'id'
                                        ]
                                    )
                                        ? (int)
                                            $customerItem[
                                                'id'
                                            ]
                                        : 0;

                                $customerItemName =
                                    isset(
                                        $customerItem[
                                            'name'
                                        ]
                                    )
                                        ? (string)
                                            $customerItem[
                                                'name'
                                            ]
                                        : '';

                                $customerItemCode =
                                    isset(
                                        $customerItem[
                                            'customer_code'
                                        ]
                                    )
                                        ? trim(
                                            (string)
                                            $customerItem[
                                                'customer_code'
                                            ]
                                        )
                                        : '';

                                ?>


                                <?php if (
                                    $customerItemId > 0
                                    &&
                                    $customerItemName !== ''
                                ): ?>

                                    <option
                                        value="<?=
                                            $customerItemId
                                        ?>"
                                    >

                                        <?= esc(
                                            $customerItemName
                                        ) ?>

                                        <?php if (
                                            $customerItemCode
                                                !== ''
                                        ): ?>

                                            (<?= esc(
                                                $customerItemCode
                                            ) ?>)

                                        <?php endif; ?>

                                    </option>

                                <?php endif; ?>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- PRODUCT -->

                    <div
                        class="
                            cs-ticket-form-field
                        "
                    >

                        <label
                            for="
                                csNewTicketProduct
                            "
                        >

                            Product

                            <span
                                class="
                                    cs-ticket-required
                                "
                            >
                                *
                            </span>

                        </label>


                        <select
                            id="
                                csNewTicketProduct
                            "
                            name="product_id"
                            class="
                                cs-ticket-form-control
                            "
                            required
                        >

                            <option value="">
                                Select product
                            </option>


                            <?php foreach (
                                $createProducts
                                as $productItem
                            ): ?>


                                <?php

                                $productItemId =
                                    isset(
                                        $productItem[
                                            'id'
                                        ]
                                    )
                                        ? (int)
                                            $productItem[
                                                'id'
                                            ]
                                        : 0;

                                $productItemName =
                                    isset(
                                        $productItem[
                                            'product_name'
                                        ]
                                    )
                                        ? (string)
                                            $productItem[
                                                'product_name'
                                            ]
                                        : '';

                                $productItemCode =
                                    isset(
                                        $productItem[
                                            'product_code'
                                        ]
                                    )
                                        ? trim(
                                            (string)
                                            $productItem[
                                                'product_code'
                                            ]
                                        )
                                        : '';

                                ?>


                                <?php if (
                                    $productItemId > 0
                                    &&
                                    $productItemName !== ''
                                ): ?>

                                    <option
                                        value="<?=
                                            $productItemId
                                        ?>"
                                    >

                                        <?= esc(
                                            $productItemName
                                        ) ?>

                                        <?php if (
                                            $productItemCode
                                                !== ''
                                        ): ?>

                                            (<?= esc(
                                                $productItemCode
                                            ) ?>)

                                        <?php endif; ?>

                                    </option>

                                <?php endif; ?>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- SUBJECT -->

                    <div
                        class="
                            cs-ticket-form-field
                            cs-ticket-form-field-full
                        "
                    >

                        <label
                            for="
                                csNewTicketSubject
                            "
                        >

                            Subject

                            <span
                                class="
                                    cs-ticket-required
                                "
                            >
                                *
                            </span>

                        </label>


                        <input
                            type="text"
                            id="
                                csNewTicketSubject
                            "
                            name="subject"
                            class="
                                cs-ticket-form-control
                            "
                            maxlength="255"
                            placeholder="
                                Briefly describe the issue
                            "
                            required
                        >

                    </div>


                    <!-- PRIORITY -->

                    <div
                        class="
                            cs-ticket-form-field
                        "
                    >

                        <label
                            for="
                                csNewTicketPriority
                            "
                        >
                            Priority
                        </label>


                        <select
                            id="
                                csNewTicketPriority
                            "
                            name="priority"
                            class="
                                cs-ticket-form-control
                            "
                        >

                            <?php foreach (
                                $createPriorities
                                as $createPriority
                            ): ?>

                                <option
                                    value="<?=
                                        esc(
                                            $createPriority,
                                            'attr'
                                        )
                                    ?>"
                                    <?=
                                        (string)
                                        $createPriority
                                            === $createDefaultPriority
                                            ? 'selected'
                                            : ''
                                    ?>
                                >

                                    <?= esc(
                                        $createPriority
                                    ) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- SOURCE -->

                    <div
                        class="
                            cs-ticket-form-field
                        "
                    >

                        <label
                            for="
                                csNewTicketSource
                            "
                        >
                            Source
                        </label>


                        <select
                            id="
                                csNewTicketSource
                            "
                            name="source"
                            class="
                                cs-ticket-form-control
                            "
                        >

                            <?php foreach (
                                $createSources
                                as $createSource
                            ): ?>

                                <option
                                    value="<?=
                                        esc(
                                            $createSource,
                                            'attr'
                                        )
                                    ?>"
                                    <?=
                                        (string)
                                        $createSource
                                            === 'Internal'
                                            ? 'selected'
                                            : ''
                                    ?>
                                >

                                    <?= esc(
                                        $createSource
                                    ) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <!-- DESCRIPTION -->

                    <div
                        class="
                            cs-ticket-form-field
                            cs-ticket-form-field-full
                        "
                    >

                        <label
                            for="
                                csNewTicketDescription
                            "
                        >

                            Issue / Request

                            <span
                                class="
                                    cs-ticket-required
                                "
                            >
                                *
                            </span>

                        </label>


                        <textarea
                            id="
                                csNewTicketDescription
                            "
                            name="description"
                            class="
                                cs-ticket-form-control
                            "
                            placeholder="
                                Enter the customer's
                                issue, request or question...
                            "
                            required
                        ></textarea>


                        <?php if (!empty($csJsonEndpoint)): ?>

                            <div
                                id="csTicketCreateSetupWarning"
                                hidden
                                class="
                                    cs-ticket-create-help
                                    is-error
                                "
                            >
                                Ticket database setup
                                is not ready. Verify the
                                cs_tickets table first.
                            </div>
                            <div
                                id="csTicketCreateHelp"
                                class="
                                    cs-ticket-create-help
                                "
                            >
                                New tickets start with
                                status

                                <strong>
                                    New
                                </strong>

                                and can be assigned after
                                creation.
                            </div>

                        <?php elseif (
                            !$ticketSetupReady
                        ): ?>

                            <div
                                class="
                                    cs-ticket-create-help
                                    is-error
                                "
                            >
                                Ticket database setup
                                is not ready. Verify the
                                cs_tickets table first.
                            </div>


                        <?php elseif (
                            empty(
                                $createCustomers
                            )
                        ): ?>

                            <div
                                class="
                                    cs-ticket-create-help
                                    is-error
                                "
                            >
                                Add at least one active
                                customer before creating
                                a ticket.
                            </div>


                        <?php elseif (
                            empty(
                                $createProducts
                            )
                        ): ?>

                            <div
                                class="
                                    cs-ticket-create-help
                                    is-error
                                "
                            >
                                Add at least one active
                                product for the current
                                brand before creating
                                a ticket.
                            </div>


                        <?php else: ?>

                            <div
                                class="
                                    cs-ticket-create-help
                                "
                            >
                                New tickets start with
                                status

                                <strong>
                                    New
                                </strong>

                                and can be assigned after
                                creation.
                            </div>

                        <?php endif; ?>

                    </div>

                </div>

            </div>


            <div
                class="
                    cs-ticket-modal-footer
                "
            >

                <button
                    type="button"
                    class="
                        cs-ticket-modal-cancel
                    "
                    onclick="
                        closeNewTicketModal()
                    "
                >
                    Cancel
                </button>


                <button
                    type="submit"
                    class="
                        cs-ticket-modal-submit
                    "
                    <?=
                        $canCreateTicket
                            ? ''
                            : 'disabled'
                    ?>
                >
                    Create Ticket
                </button>

            </div>

        </form>

    </div>

</div>


<?php endif; ?>

<script>

(function () {

    'use strict';


    var activeTicketStatus =
        'All';


    function normalized(value)
    {
        return String(
            value || ''
        )
        .trim()
        .toLowerCase();
    }


    function getTicketRows()
    {
        return Array.prototype.slice.call(
            document.querySelectorAll(
                '.cs-ticket-row'
            )
        );
    }


    window.filterCustomerSupportTickets =
        function ()
        {
            if (document.querySelector('table[data-cs-server-page="1"]')) {
                if (!window.csTicketFilterNavigate) {
                    return;
                }
                clearTimeout(window.csTicketFilterTimer);
                window.csTicketFilterTimer = setTimeout(function () {
                    var params = new URLSearchParams(window.location.search);
                    function put(name, value) {
                        value = String(value || '').trim();
                        if (value !== '' && value.toLowerCase() !== 'all') {
                            params.set(name, value);
                        } else {
                            params.delete(name);
                        }
                    }
                    put('q', document.getElementById('csTicketSearch').value);
                    put('product', document.getElementById('csTicketProduct').value);
                    put('team', document.getElementById('csTicketTeam').value);
                    put('agent', document.getElementById('csTicketAgent').value);
                    put('priority', document.getElementById('csTicketPriority').value);
                    var sourceFilter = document.getElementById('csTicketSourceFilter');
                    var sourceModule = document.getElementById('csTicketSourceModule');
                    put('source', sourceFilter ? sourceFilter.value : '');
                    put('source_module', sourceModule ? sourceModule.value : '');
                    put('status', typeof activeTicketStatus !== 'undefined' ? activeTicketStatus : '');
                    params.delete('page');
                    window.location = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
                }, 280);
                return;
            }

            var search =
                normalized(
                    document.getElementById(
                        'csTicketSearch'
                    ).value
                );


            var product =
                normalized(
                    document.getElementById(
                        'csTicketProduct'
                    ).value
                );


            var team =
                normalized(
                    document.getElementById(
                        'csTicketTeam'
                    ).value
                );


            var agent =
                normalized(
                    document.getElementById(
                        'csTicketAgent'
                    ).value
                );


            var priority =
                normalized(
                    document.getElementById(
                        'csTicketPriority'
                    ).value
                );


            var sourceFilter =
                normalized(
                    (
                        document.getElementById('csTicketSourceFilter')
                        && document.getElementById('csTicketSourceFilter').value
                    ) || ''
                );

            var sourceModuleFilter =
                normalized(
                    (
                        document.getElementById('csTicketSourceModule')
                        && document.getElementById('csTicketSourceModule').value
                    ) || ''
                );


            var status =
                normalized(
                    activeTicketStatus
                );


            var visibleCount =
                0;


            var rows =
                getTicketRows();


            rows.forEach(
                function (row)
                {
                    var searchable =
                        normalized(
                            row.getAttribute(
                                'data-id'
                            )
                            + ' '
                            + row.getAttribute(
                                'data-subject'
                            )
                            + ' '
                            + row.getAttribute(
                                'data-customer'
                            )
                            + ' '
                            + row.getAttribute(
                                'data-product'
                            )
                            + ' '
                            + row.getAttribute(
                                'data-team'
                            )
                            + ' '
                            + row.getAttribute(
                                'data-agent'
                            )
                        );


                    var matchesSearch =
                        !search
                        ||
                        searchable.indexOf(
                            search
                        ) !== -1;


                    var matchesProduct =
                        !product
                        ||
                        normalized(
                            row.getAttribute(
                                'data-product'
                            )
                        ) === product;


                    var matchesTeam =
                        !team
                        ||
                        normalized(
                            row.getAttribute(
                                'data-team'
                            )
                        ) === team;


                    var matchesAgent =
                        !agent
                        ||
                        normalized(
                            row.getAttribute(
                                'data-agent'
                            )
                        ) === agent;


                    var matchesPriority =
                        !priority
                        ||
                        normalized(
                            row.getAttribute(
                                'data-priority'
                            )
                        ) === priority;


                    var matchesSource =
                        !sourceFilter
                        ||
                        normalized(
                            row.getAttribute(
                                'data-source'
                            )
                        ) === sourceFilter;

                    var matchesSourceModule =
                        !sourceModuleFilter
                        ||
                        normalized(
                            row.getAttribute(
                                'data-source-module'
                            )
                        ) === sourceModuleFilter;


                    var matchesStatus =
                        status === 'all'
                        ||
                        normalized(
                            row.getAttribute(
                                'data-status'
                            )
                        ) === status;


                    var visible =
                        matchesSearch
                        &&
                        matchesProduct
                        &&
                        matchesTeam
                        &&
                        matchesAgent
                        &&
                        matchesPriority
                        &&
                        matchesSource
                        &&
                        matchesSourceModule
                        &&
                        matchesStatus;


                    row.style.display =
                        visible
                            ? ''
                            : 'none';


                    if (visible) {

                        visibleCount++;
                    }
                }
            );


            var resultCount =
                document.getElementById(
                    'csTicketResultCount'
                );


            if (resultCount) {

                resultCount.innerHTML =
                    'Showing <strong>'
                    + visibleCount
                    + '</strong> ticket'
                    + (
                        visibleCount === 1
                            ? ''
                            : 's'
                    );
            }


            var emptyState =
                document.getElementById(
                    'csTicketEmptyState'
                );


            var tableWrapper =
                document.getElementById(
                    'csTicketTableWrapper'
                );


            var emptyTitle =
                document.getElementById(
                    'csTicketEmptyTitle'
                );


            var emptyDescription =
                document.getElementById(
                    'csTicketEmptyDescription'
                );


            if (
                emptyState
                &&
                tableWrapper
            ) {

                if (
                    visibleCount === 0
                ) {

                    emptyState.style.display =
                        '';


                    tableWrapper.style.display =
                        rows.length === 0
                            ? 'none'
                            : '';


                    if (
                        emptyTitle
                        &&
                        rows.length > 0
                    ) {

                        emptyTitle.textContent =
                            'No tickets found';
                    }


                    if (
                        emptyDescription
                        &&
                        rows.length > 0
                    ) {

                        emptyDescription.textContent =
                            'Change the current filters to see more tickets.';
                    }

                } else {

                    emptyState.style.display =
                        'none';

                    tableWrapper.style.display =
                        '';
                }
            }


            var selectAll =
                document.getElementById(
                    'csSelectAllTickets'
                );


            if (selectAll) {

                selectAll.checked =
                    false;
            }
        };


    window.applyCustomerSupportSavedView =
        function (button)
        {
            var raw = button.getAttribute('data-cs-view-filters') || '{}';
            var filters = {};
            try { filters = JSON.parse(raw) || {}; } catch (e) { filters = {}; }

            var search = document.getElementById('csTicketSearch');
            var product = document.getElementById('csTicketProduct');
            var team = document.getElementById('csTicketTeam');
            var agent = document.getElementById('csTicketAgent');
            var priority = document.getElementById('csTicketPriority');
            var sourceFilter = document.getElementById('csTicketSourceFilter');
            var sourceModule = document.getElementById('csTicketSourceModule');

            if (search) { search.value = filters.search || ''; }
            if (product) { product.value = filters.product || ''; }
            if (team) { team.value = filters.team || ''; }
            if (agent) {
                if (filters.agent === 'unassigned') { agent.value = 'Unassigned'; }
                else { agent.value = filters.agent || ''; }
            }
            if (priority) { priority.value = filters.priority || ''; }
            if (sourceFilter) { sourceFilter.value = filters.source || ''; }
            if (sourceModule) { sourceModule.value = filters.source_module || ''; }

            if (filters.status) {
                activeTicketStatus = filters.status;
                document.querySelectorAll('.cs-ticket-tab').forEach(function (tab) {
                    tab.classList.toggle('active', normalized(tab.getAttribute('data-status') || tab.textContent) === normalized(filters.status) || (filters.status === 'All' && normalized(tab.textContent).indexOf('all') === 0));
                });
            }

            var filtersJson = document.getElementById('csSavedViewFiltersJson');
            if (filtersJson) {
                filtersJson.value = JSON.stringify({
                    search: search ? search.value : '',
                    product: product ? product.value : '',
                    team: team ? team.value : '',
                    agent: filters.agent || (agent ? agent.value : ''),
                    priority: priority ? priority.value : '',
                    source_module: sourceModule ? sourceModule.value : '',
                    status: activeTicketStatus || 'All'
                });
            }

            if (typeof window.filterCustomerSupportTickets === 'function') {
                window.filterCustomerSupportTickets();
            }

            if (filters.agent === 'unassigned') {
                getTicketRows().forEach(function (row) {
                    var agentVal = normalized(row.getAttribute('data-agent'));
                    if (agentVal && agentVal !== 'unassigned' && agentVal !== '-' && agentVal !== '—') {
                        row.style.display = 'none';
                    }
                });
            }
        };


    window.setCustomerSupportTicketStatus =
        function (
            status,
            button
        )
        {
            activeTicketStatus =
                status || 'All';


            document
                .querySelectorAll(
                    '.cs-ticket-tab'
                )
                .forEach(
                    function (tab)
                    {
                        tab.classList.remove(
                            'active'
                        );
                    }
                );


            if (button) {

                button.classList.add(
                    'active'
                );
            }


            window
                .filterCustomerSupportTickets();
        };


    window.resetCustomerSupportTicketFilters =
        function ()
        {
            document.getElementById(
                'csTicketSearch'
            ).value = '';


            document.getElementById(
                'csTicketProduct'
            ).value = '';


            document.getElementById(
                'csTicketTeam'
            ).value = '';


            document.getElementById(
                'csTicketAgent'
            ).value = '';


            document.getElementById(
                'csTicketPriority'
            ).value = '';

            var sourceFilter = document.getElementById('csTicketSourceFilter');
            if (sourceFilter) {
                sourceFilter.value = '';
            }
            var sourceModule = document.getElementById('csTicketSourceModule');
            if (sourceModule) {
                sourceModule.value = '';
            }


            activeTicketStatus =
                'All';


            document
                .querySelectorAll(
                    '.cs-ticket-tab'
                )
                .forEach(
                    function (tab)
                    {
                        tab.classList.toggle(
                            'active',
                            tab.getAttribute(
                                'data-status'
                            ) === 'All'
                        );
                    }
                );


            window
                .filterCustomerSupportTickets();
        };


    window.refreshCustomerSupportTickets =
        function ()
        {
            window.location.reload();
        };


    window.openCustomerSupportTicket =
        function (
            event,
            row
        )
        {
            if (!row) {
                return;
            }


            if (
                event
                &&
                event.target
                &&
                event.target.closest
                &&
                event.target.closest(
                    'input, button, select, a'
                )
            ) {

                return;
            }


            var url =
                row.getAttribute(
                    'data-url'
                );


            if (url) {

                window.location.href =
                    url;
            }
        };


    window.customerSupportTicketCheckboxClick =
        function (event)
        {
            if (event) {

                event.stopPropagation();
            }
        };


    window.toggleAllCustomerSupportTickets =
        function (checkbox)
        {
            var checked =
                checkbox
                    ? checkbox.checked
                    : false;


            document
                .querySelectorAll(
                    '.cs-ticket-row'
                )
                .forEach(
                    function (row)
                    {
                        if (
                            row.style.display
                                === 'none'
                        ) {

                            return;
                        }


                        var rowCheckbox =
                            row.querySelector(
                                '.cs-ticket-row-checkbox'
                            );


                        if (rowCheckbox) {

                            rowCheckbox.checked =
                                checked;
                        }
                    }
                );
        };


    window.createCustomerSupportTicket =
        function ()
        {
            var modal =
                document.getElementById(
                    'csNewTicketModal'
                );


            if (!modal) {

                return;
            }


            modal.classList.add(
                'is-open'
            );


            modal.setAttribute(
                'aria-hidden',
                'false'
            );


            document.body.style.overflow =
                'hidden';


            var customer =
                document.getElementById(
                    'csNewTicketCustomer'
                );


            if (customer) {

                window.setTimeout(
                    function ()
                    {
                        customer.focus();
                    },
                    20
                );
            }
        };


    window.closeNewTicketModal =
        function ()
        {
            var modal =
                document.getElementById(
                    'csNewTicketModal'
                );


            if (!modal) {

                return;
            }


            modal.classList.remove(
                'is-open'
            );


            modal.setAttribute(
                'aria-hidden',
                'true'
            );


            document.body.style.overflow =
                '';
        };


    window.closeNewTicketModalFromBackdrop =
        function (event)
        {
            if (
                event
                &&
                event.target
                &&
                event.target.id
                    === 'csNewTicketModal'
            ) {

                window
                    .closeNewTicketModal();
            }
        };


    document.addEventListener(
        'keydown',
        function (event)
        {
            if (
                event.key === 'Escape'
            ) {

                window
                    .closeNewTicketModal();
            }
        }
    );


    /*
     * Analytics drill-down: apply URL filters through the existing client-side
     * ticket list instead of introducing a second ticket page.
     */
    (function applyAnalyticsDrilldown() {
        var params = new URLSearchParams(window.location.search || '');
        if (!params.get('status') && !params.get('priority') && !params.get('product')
            && !params.get('team') && !params.get('agent') && !params.get('source')
        ) {
            return;
        }
        var fake = document.createElement('button');
        fake.setAttribute('data-cs-view-filters', JSON.stringify({
            status: params.get('status') || '',
            priority: params.get('priority') || '',
            product: params.get('product') || '',
            team: params.get('team') || '',
            agent: params.get('agent') || '',
            source: params.get('source') || ''
        }));
        if (typeof window.applyCustomerSupportSavedView === 'function') {
            window.applyCustomerSupportSavedView(fake);
        }
    })();

    /*
     * Initialize result count / empty state.
     */
    window.csTicketFilterNavigate = false;
    window
        .filterCustomerSupportTickets();
    window.csTicketFilterNavigate = true;

}());

</script>
<?php if (!empty($csJsonEndpoint)): ?>
<div id="csTicketLoadError" hidden style="margin:12px 0;">
    <strong>Tickets could not be loaded.</strong>
    <p id="csTicketLoadErrorText">The ticket list is unavailable. Search, filters, and page navigation remain available.</p>
    <button type="button" class="dashboard-button" id="csTicketRetry">Retry</button>
</div>
<script>
(function () {
    var endpoint = <?= json_encode($csJsonEndpoint) ?>;
    var body = document.getElementById('csTicketTableBody')
        || document.querySelector('table[data-cs-module="tickets"] tbody');
    var persistenceWarning = document.getElementById('csTicketPersistenceWarning');
    var createSetupWarning = document.getElementById('csTicketCreateSetupWarning');
    var createHelp = document.getElementById('csTicketCreateHelp');
    var errorBox = document.getElementById('csTicketLoadError');
    var errorText = document.getElementById('csTicketLoadErrorText');
    var base = <?= json_encode(site_url('customer-support/tickets')) ?>;
    function text(value) {
        var node = document.createElement('span');
        node.textContent = value == null ? '' : String(value);
        return node.innerHTML;
    }
    function fillSelect(id, values, selected, keepFirst) {
        var select = document.getElementById(id);
        if (!select || !values) {
            return;
        }
        var first = keepFirst !== false && select.options.length ? select.options[0].cloneNode(true) : null;
        select.innerHTML = '';
        if (first) {
            select.appendChild(first);
        }
        values.forEach(function (value) {
            var option = document.createElement('option');
            if (value && typeof value === 'object') {
                option.value = String(value.id || '');
                option.textContent = String(value.name || value.product_name || value.label || value.id || '');
            } else {
                option.value = String(value);
                option.textContent = String(value);
            }
            if (selected && option.value === String(selected)) {
                option.selected = true;
            }
            select.appendChild(option);
        });
    }
    function statusClass(status) {
        switch (String(status || '')) {
            case 'New': return 'cs-status-new';
            case 'Open': return 'cs-status-open';
            case 'In Progress': return 'cs-status-progress';
            case 'Pending Customer': return 'cs-status-pending';
            case 'Resolved': return 'cs-status-resolved';
            case 'Closed': return 'cs-status-closed';
            default: return 'cs-status-open';
        }
    }
    function priorityClass(priority) {
        switch (String(priority || '')) {
            case 'Critical': return 'cs-priority-critical';
            case 'High': return 'cs-priority-high';
            case 'Medium': return 'cs-priority-medium';
            default: return 'cs-priority-low';
        }
    }
    function initials(agent) {
        agent = String(agent || '').trim();
        if (agent === '' || agent.toLowerCase() === 'unassigned') {
            return 'UN';
        }
        var parts = agent.split(/\s+/);
        var value = (parts[0] ? parts[0].charAt(0) : '') + (parts[1] ? parts[1].charAt(0) : '');
        return value === '' ? 'UN' : value;
    }
    function pageHref(query, page) {
        var params = new URLSearchParams();
        ['q', 'status', 'priority', 'product', 'team', 'agent', 'source', 'source_module', 'sort', 'dir', 'per_page'].forEach(function (key) {
            var value = query[key] == null ? '' : String(query[key]).trim();
            if (value === '' || (key === 'status' && value.toLowerCase() === 'all') || (key === 'per_page' && value === '0')) {
                return;
            }
            params.set(key, value);
        });
        var current = new URLSearchParams(window.location.search);
        if (current.get('branch_id')) {
            params.set('branch_id', current.get('branch_id'));
        }
        params.set('page', String(page));
        return base + '?' + params.toString();
    }
    function render(data) {
        var filters = data.filters || {};
        var query = data.query || {};
        var branchId = new URLSearchParams(window.location.search).get('branch_id') || '';
        fillSelect('csTicketProduct', filters.products || [], query.product);
        fillSelect('csTicketTeam', filters.teams || [], query.team);
        fillSelect('csTicketAgent', filters.agents || [], query.agent);
        fillSelect('csTicketPriority', filters.priorities || [], query.priority);
        fillSelect('csTicketBranchScope', filters.branches || [], branchId);
        var modules = {};
        (data.items || []).forEach(function (ticket) {
            if (ticket.source_module) {
                modules[ticket.source_module] = true;
            }
        });
        if (query.source_module) {
            modules[query.source_module] = true;
        }
        fillSelect('csTicketSourceModule', Object.keys(modules).sort(), query.source_module);
        var create = data.create_options || {};
        fillSelect('csNewTicketCustomer', (create.customers || []).map(function (row) {
            return { id: row.id, name: row.name || row.customer_name || '' };
        }), '', false);
        fillSelect('csNewTicketProduct', (create.products || []).map(function (row) {
            return { id: row.id, name: row.product_name || row.name || '' };
        }), '', false);
        fillSelect('csNewTicketPriority', create.priorities || [], '', false);
        fillSelect('csNewTicketSource', create.sources || [], '', false);
        var counts = data.status_counts || {};
        Array.prototype.forEach.call(document.querySelectorAll('#csTicketTabs .cs-ticket-tab'), function (tab) {
            var name = tab.getAttribute('data-status');
            var count = tab.querySelector('.cs-ticket-tab-count');
            if (count && Object.prototype.hasOwnProperty.call(counts, name)) {
                count.textContent = String(parseInt(counts[name], 10) || 0);
            }
            var active = query.status && String(query.status).toLowerCase() !== 'all' ? query.status : 'All';
            tab.classList.toggle('active', name === active);
        });
        var page = data.pagination || {};
        var total = parseInt(page.total, 10) || 0;
        var pageNow = parseInt(page.page, 10) || 1;
        var perPage = parseInt(page.per_page, 10) || 25;
        var from = total > 0 ? ((pageNow - 1) * perPage) + 1 : 0;
        var to = total > 0 ? Math.min(total, pageNow * perPage) : 0;
        var range = document.getElementById('csTicketResultRange');
        if (range) {
            range.textContent = total > 0 ? (from + '–' + to + ' of ' + total) : '0';
        }
        var pager = document.getElementById('csTicketPager');
        if (pager) {
            var pages = parseInt(page.pages, 10) || 0;
            pager.innerHTML = '';
            if (pages > 1) {
                if (pageNow > 1) {
                    pager.innerHTML += '<a class="cs-ticket-btn" href="' + text(pageHref(query, pageNow - 1)) + '">Previous</a>';
                }
                pager.innerHTML += '<span class="cs-ticket-result-count">Page ' + pageNow + ' of ' + pages + '</span>';
                if (pageNow < pages) {
                    pager.innerHTML += '<a class="cs-ticket-btn" href="' + text(pageHref(query, pageNow + 1)) + '">Next</a>';
                }
            }
        }
        var empty = document.getElementById('csTicketEmptyState');
        var emptyTitle = document.getElementById('csTicketEmptyTitle');
        var items = data.items || [];
        var ready = data.persistence_ready !== false;
        if (persistenceWarning) {
            persistenceWarning.hidden = ready;
        }
        if (createSetupWarning) {
            createSetupWarning.hidden = ready;
        }
        if (createHelp) {
            createHelp.hidden = !ready;
        }
        if (!body) {
            return;
        }
        if (!ready) {
            body.innerHTML = '';
            if (empty) {
                empty.style.display = 'none';
            }
            return;
        }
        if (!items.length) {
            body.innerHTML = '';
            if (empty) {
                empty.style.display = '';
            }
            if (emptyTitle) {
                emptyTitle.textContent = 'No tickets found';
            }
            return;
        }
        if (empty) {
            empty.style.display = 'none';
        }
        body.innerHTML = items.map(function (ticket) {
            var number = ticket.id || '';
            var subject = ticket.subject || '';
            var customer = ticket.customer || 'Unknown Customer';
            var product = ticket.product || 'Unmapped';
            var team = ticket.team || 'Unassigned';
            var agent = ticket.agent || 'Unassigned';
            var priority = ticket.priority || 'Medium';
            var status = ticket.status || 'New';
            var source = ticket.source || 'Internal';
            var sla = ticket.sla || {};
            var slaStatus = sla.status || 'Not configured';
            var slaClass = 'cs-sla-' + String(slaStatus).toLowerCase().replace(/[ _]/g, '-');
            var url = base + '/' + encodeURIComponent(number);
            var customerHtml = ticket.requester_kind === 'internal'
                ? text(customer) + '<div class="meta">Internal E-Factor User</div>'
                : text(customer);
            var agentHtml = String(agent).toLowerCase() === 'unassigned'
                ? '<span class="cs-ticket-unassigned">Unassigned</span>'
                : '<div class="cs-ticket-agent"><span class="cs-ticket-agent-avatar">' + text(initials(agent)) + '</span><span class="cs-ticket-agent-name">' + text(agent) + '</span></div>';
            return '<tr class="cs-ticket-row" data-id="' + text(number) + '" data-subject="' + text(subject) + '" data-customer="' + text(customer) + '" data-product="' + text(product) + '" data-team="' + text(team) + '" data-agent="' + text(agent) + '" data-priority="' + text(priority) + '" data-status="' + text(status) + '" data-source="' + text(source) + '" data-source-module="' + text(ticket.source_module || '') + '" data-record-type="' + text(ticket.record_type || '') + '" data-url="' + text(url) + '" onclick="openCustomerSupportTicket(event, this)">'
                + '<td><input type="checkbox" class="cs-ticket-checkbox cs-ticket-row-checkbox" onclick="customerSupportTicketCheckboxClick(event)"></td>'
                + '<td><span class="cs-ticket-id">' + text(number) + '</span></td>'
                + '<td><span class="cs-ticket-subject" title="' + text(subject) + '">' + text(subject) + '</span></td>'
                + '<td><span class="cs-ticket-customer">' + customerHtml + '</span></td>'
                + '<td><span class="cs-ticket-secondary">' + text(product) + '</span></td>'
                + '<td><span class="cs-ticket-secondary">' + text(team) + '</span></td>'
                + '<td>' + agentHtml + '</td>'
                + '<td><span class="cs-ticket-priority ' + priorityClass(priority) + '"><span class="cs-ticket-priority-dot"></span>' + text(priority) + '</span></td>'
                + '<td><span class="cs-ticket-status ' + statusClass(status) + '">' + text(status) + '</span></td>'
                + '<td><span class="cs-ticket-sla ' + slaClass + '" title="' + text(sla.remaining || '') + '">' + text(slaStatus) + '</span></td>'
                + '<td><span class="cs-ticket-source">' + text(source) + '</span></td>'
                + '<td><span class="cs-ticket-updated">' + text(ticket.updated || '') + '</span></td>'
                + '</tr>';
        }).join('');
    }
    function fail(message) {
        if (persistenceWarning) {
            persistenceWarning.hidden = true;
        }
        if (body) {
            body.innerHTML = '';
        }
        var emptyState = document.getElementById('csTicketEmptyState');
        if (emptyState) {
            emptyState.style.display = 'none';
        }
        if (errorText) {
            errorText.textContent = message;
        }
        if (errorBox) {
            errorBox.hidden = false;
        }
    }
    function load() {
        if (errorBox) {
            errorBox.hidden = true;
        }
        fetch(endpoint, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (response) {
                if (response.status === 401) {
                    fail('Sign in again to load tickets.');
                    return null;
                }
                return response.json().then(function (payload) {
                    return { payload: payload };
                });
            })
            .then(function (result) {
                if (!result) {
                    return;
                }
                if (!result.payload || result.payload.success !== true || !result.payload.data) {
                    fail((result.payload && result.payload.message) || 'Tickets are unavailable.');
                    return;
                }
                render(result.payload.data);
            })
            .catch(function () {
                fail('Tickets are unavailable. Search, filters, and navigation remain available.');
            });
    }
    var retry = document.getElementById('csTicketRetry');
    if (retry) {
        retry.addEventListener('click', load);
    }
    load();
})();
</script>
<?php endif; ?>