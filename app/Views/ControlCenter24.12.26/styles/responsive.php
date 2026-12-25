/* Control Center — responsive layout and stacked tables */

@media (max-width: 1200px) {
    body.cc-standalone .cc-filter-actions {
        margin-left: 0;
        width: 100%;
        justify-content: flex-end;
    }

    body.cc-standalone .cc-brand-sheet-metrics {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 991px) {
    body.cc-standalone .cc-shell {
        grid-template-columns: 1fr;
        height: 100%;
        max-height: 100vh;
        overflow: hidden;
    }

    body.cc-standalone .cc-nav-toggle {
        display: inline-flex;
    }

    body.cc-standalone .cc-side {
        position: fixed;
        top: 0;
        left: 0;
        bottom: 0;
        width: min(var(--cc-sidebar-w), 88vw);
        max-width: 88vw;
        height: 100vh;
        max-height: 100vh;
        transform: translateX(-105%);
        transition: transform var(--cc-ease);
        box-shadow: var(--cc-shadow-lg);
        overflow: hidden;
    }

    body.cc-standalone .cc-shell.cc-nav-open .cc-side {
        transform: translateX(0);
    }

    body.cc-standalone .cc-main,
    body.cc-standalone .cc-surface,
    body.cc-standalone .cc-content-container {
        min-height: 0;
        height: 100%;
        max-height: 100vh;
        overflow: hidden;
    }

    body.cc-standalone .cc-surface-body {
        padding: 14px 16px 24px;
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
    }

    body.cc-standalone .cc-hero-in-surface {
        padding: 12px 16px;
    }

    body.cc-standalone .cc-surface .cc-grid-2,
    body.cc-standalone .cc-overview-cols {
        grid-template-columns: 1fr;
    }

    body.cc-standalone .cc-grid-2,
    body.cc-standalone .cc-split-2,
    body.cc-standalone .cc-settings-grid,
    body.cc-standalone .cc-mon-boards,
    body.cc-standalone .cc-mon-hstrip,
    body.cc-standalone .cc-mon-diff {
        grid-template-columns: 1fr;
    }

    body.cc-standalone .cc-kpi-strip .cc-kpi-card,
    body.cc-standalone .cc-kpi-strip > a.cc-kpi-card {
        flex: 1 1 calc(50% - 12px);
        min-width: calc(50% - 12px);
    }

    body.cc-standalone .cc-shell.cc-side-collapsed {
        grid-template-columns: 1fr;
    }

    body.cc-standalone .cc-access-grid,
    body.cc-standalone .cc-access-split {
        grid-template-columns: 1fr;
    }

    #cc-role-form .cc-grant-add-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 1100px) and (min-width: 769px) {
    body.cc-standalone .cc-table {
        font-size: 0.74rem;
    }

    body.cc-standalone .cc-table th,
    body.cc-standalone .cc-table td {
        padding: 8px 10px;
    }
}

@media (max-width: 768px) {
    body.cc-standalone .cc-page,
    body.cc-standalone .cc-surface-body,
    body.cc-standalone .cc-panel-body,
    body.cc-standalone .cc-content-container {
        max-width: 100%;
        overflow-x: hidden;
    }

    body.cc-standalone .table-responsive {
        overflow-x: visible !important;
        max-width: 100%;
    }

    body.cc-standalone .cc-table {
        display: block;
        width: 100%;
        border: 0;
        table-layout: auto !important;
    }

    body.cc-standalone .cc-table thead {
        display: none;
    }

    body.cc-standalone .cc-table tbody {
        display: block;
    }

    body.cc-standalone .cc-table tr {
        display: block;
        margin-bottom: 12px;
        border: 1px solid var(--cc-border);
        border-radius: var(--cc-radius-md);
        background: var(--cc-card);
        box-shadow: var(--cc-shadow-sm);
        overflow: hidden;
    }

    body.cc-standalone .cc-table tr:last-child {
        margin-bottom: 0;
    }

    body.cc-standalone .cc-table td {
        display: block;
        width: 100%;
        padding: 10px 14px;
        border-bottom: 1px solid var(--cc-border);
        text-align: left;
        white-space: normal;
        word-break: break-word;
    }

    body.cc-standalone .cc-table td:last-child {
        border-bottom: 0;
    }

    body.cc-standalone .cc-table td[data-label]::before {
        content: attr(data-label);
        display: block;
        margin-bottom: 4px;
        font-size: 0.65rem;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-transform: uppercase;
        color: var(--cc-subtle);
    }

    body.cc-standalone .cc-table td:not([data-label]) {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        align-items: flex-start;
    }

    body.cc-standalone .cc-table .cc-col-actions {
        width: 100%;
        text-align: left;
    }

    body.cc-standalone .cc-table .cc-col-actions .cc-action-row {
        flex-wrap: wrap;
        white-space: normal;
    }

    body.cc-standalone .cc-topbar {
        padding-left: 14px;
        padding-right: 14px;
    }

    body.cc-standalone .cc-topbar-tools {
        justify-content: flex-end;
    }

    #ajaxModal .cc-sub-edit-grid,
    #ajaxModal .cc-brand-stack {
        grid-template-columns: 1fr;
    }

    #cc-role-form .cc-grant-row,
    #cc-role-form .cc-grant-person,
    #cc-role-form .cc-grant-user-status {
        grid-template-columns: 1fr;
    }

    #cc-role-form .cc-module-multi {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 575px) {
    body.cc-standalone .cc-kpi-grid,
    body.cc-standalone .cc-kpi-grid-6 {
        grid-template-columns: 1fr;
    }

    body.cc-standalone .cc-kpi-strip .cc-kpi-card,
    body.cc-standalone .cc-kpi-strip > a.cc-kpi-card {
        flex: 1 1 100%;
        min-width: 100%;
    }

    body.cc-standalone .cc-filter-row > .cc-select,
    body.cc-standalone .cc-filter-row > .cc-search,
    body.cc-standalone .cc-filter-grid .cc-field,
    body.cc-standalone .cc-filter-grid .cc-field-grow {
        flex: 1 1 100%;
        max-width: none;
        grid-column: 1 / -1;
    }

    body.cc-standalone .cc-field-grow {
        grid-column: 1 / -1;
    }

    #ajaxModal .modal-dialog.custom-modal-lg,
    #ajaxModal .modal-dialog.cc-modal-wide,
    #ajaxModal .modal-dialog.cc-modal-brand,
    #ajaxModal .modal-dialog.cc-modal-brand-detail,
    #ajaxModal .modal-dialog.cc-modal-access-detail,
    #ajaxModal .modal-dialog.cc-modal-sub-detail,
    #ajaxModal .modal-dialog.cc-modal-grant-detail,
    #ajaxModal .modal-dialog.cc-modal-branch,
    #ajaxModal .modal-dialog.cc-modal-grant,
    #ajaxModal .modal-dialog.cc-modal-access,
    #ajaxModal .modal-dialog.cc-modal-sub {
        width: 96vw !important;
        max-width: 96vw !important;
        margin: 0.75rem auto;
    }

    #ajaxModal .modal-content {
        max-height: calc(100vh - 1.5rem);
    }

    #ajaxModal .cc-mini-form .cc-span-2,
    #ajaxModal .cc-mini-form .cc-span-3,
    #ajaxModal .cc-mini-form .cc-span-4,
    #ajaxModal .cc-mini-form .cc-span-8,
    #ajaxModal .cc-mini-form .cc-span-10 {
        grid-column: span 12;
    }

    body.cc-standalone .cc-module-multi,
    body.cc-standalone .cc-perm-box {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 900px) {
    body.cc-standalone .cc-access-form .cc-perm-box {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 640px) {
    body.cc-standalone .cc-access-scope,
    body.cc-standalone .cc-access-defaults,
    body.cc-standalone .cc-access-grid,
    body.cc-standalone .cc-access-split,
    body.cc-standalone .cc-branch-scope-options,
    #ajaxModal .cc-branch-scope-options {
        grid-template-columns: 1fr;
    }
}
