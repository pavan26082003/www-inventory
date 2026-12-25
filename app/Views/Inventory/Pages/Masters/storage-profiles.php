<?php
$permissions = isset($inventory_permissions) && is_array($inventory_permissions) ? $inventory_permissions : array();
$hasAll = in_array('inventory.*', $permissions, true);
$canProfileManage = $hasAll
    || in_array('inventory.storage_profile.manage', $permissions, true);
$canAssign = $hasAll
    || in_array('inventory.storage_profile.manage', $permissions, true)
    || in_array('inventory.storage_profile.assign', $permissions, true);
$canConfirm = $hasAll
    || in_array('inventory.storage_profile.manage', $permissions, true)
    || in_array('inventory.storage_profile.confirm', $permissions, true);
$canOverride = $hasAll
    || in_array('inventory.storage_profile.manage', $permissions, true)
    || in_array('inventory.storage_profile.override', $permissions, true);
?>
<style>
.isp-page,
.isp-page * {
    box-sizing: border-box;
}

.isp-page {
    width: 100%;
    max-width: 100%;
    min-width: 0;
    color: var(--inv-text);
    overflow-x: hidden;
}

.isp-hero {
    width: 100%;
    min-width: 0;
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 16px;
    align-items: start;
    padding: 16px;
    margin-bottom: 12px;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-md);
    background:
        radial-gradient(circle at 5% 0%, var(--inv-primary-soft), transparent 30%),
        radial-gradient(circle at 96% 8%, var(--inv-blue-soft), transparent 28%),
        var(--inv-surface);
    box-shadow: var(--inv-shadow-sm);
}

.isp-hero-copy {
    min-width: 0;
}

.isp-kicker {
    min-height: 27px;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 5px 9px;
    margin-bottom: 10px;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-sm);
    background: var(--inv-surface);
    color: var(--inv-text-soft);
    font-size: 12px;
    font-weight: 600;
}

.isp-kicker svg,
.isp-btn svg,
.isp-tab svg,
.isp-icon-btn svg,
.isp-search svg,
.isp-empty svg,
.isp-empty-inline svg,
.isp-warning-note svg,
.isp-toast svg {
    width: 16px;
    height: 16px;
    flex: 0 0 auto;
}

.isp-hero h1 {
    margin: 0;
    color: var(--inv-text);
    font-size: clamp(23px, 2vw, 30px);
    line-height: 1.12;
    letter-spacing: -0.025em;
    font-weight: 600;
}

.isp-hero p {
    max-width: 830px;
    margin: 7px 0 0;
    color: var(--inv-muted);
    font-size: 13px;
    line-height: 1.55;
    font-weight: 500;
}

.isp-resolution {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 5px;
    margin-top: 12px;
}

.isp-resolution span {
    min-height: 25px;
    display: inline-flex;
    align-items: center;
    padding: 4px 8px;
    border-radius: var(--inv-radius-xs);
    background: var(--inv-surface-soft);
    color: var(--inv-text-soft);
    font-size: 11px;
    font-weight: 600;
}

.isp-resolution svg {
    width: 13px;
    height: 13px;
    color: var(--inv-muted-2);
}

.isp-hero-actions,
.isp-modal-foot > div {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 8px;
}

.isp-btn,
.isp-icon-btn,
.isp-tab,
.isp-control {
    border-radius: var(--inv-radius-sm);
    font: inherit;
}

.isp-btn,
.isp-icon-btn {
    border: 1px solid var(--inv-border);
    background: var(--inv-surface);
    color: var(--inv-text);
    box-shadow: var(--inv-shadow-sm);
}

.isp-btn {
    min-height: 38px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 9px 12px;
    font-size: 13px;
    line-height: 1;
    font-weight: 600;
    white-space: nowrap;
}

.isp-icon-btn {
    width: 36px;
    height: 36px;
    display: grid;
    place-items: center;
    padding: 0;
}

.isp-btn:hover,
.isp-icon-btn:hover {
    border-color: var(--inv-border-strong);
    background: var(--inv-surface-soft);
}

.isp-btn:focus-visible,
.isp-icon-btn:focus-visible,
.isp-tab:focus-visible,
.isp-control:focus-visible,
.isp-search:focus-within {
    outline: 2px solid var(--inv-primary);
    outline-offset: 2px;
}

.isp-btn:disabled,
.isp-icon-btn:disabled,
.isp-control:disabled {
    cursor: not-allowed;
    opacity: .58;
}

.isp-btn-primary {
    border-color: var(--inv-primary);
    background: var(--inv-primary);
    color: var(--inv-on-primary);
}

.isp-btn-primary:hover {
    border-color: var(--inv-primary-hover);
    background: var(--inv-primary-hover);
}

.isp-btn-danger {
    border-color: var(--inv-red);
    color: var(--inv-red);
    background: var(--inv-red-soft);
}

.isp-alert {
    margin-bottom: 12px;
    padding: 11px 12px;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-md);
    font-size: 13px;
    font-weight: 600;
}

.isp-alert.is-error {
    border-color: var(--inv-red);
    background: var(--inv-red-soft);
    color: var(--inv-red);
}

.isp-alert.is-success {
    border-color: var(--inv-emerald);
    background: var(--inv-emerald-soft);
    color: var(--inv-emerald);
}

.isp-kpis {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 12px;
}

.isp-kpi {
    min-width: 0;
    padding: 12px;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-md);
    background: var(--inv-surface);
    box-shadow: var(--inv-shadow-sm);
}

.isp-kpi span {
    display: block;
    color: var(--inv-muted);
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .035em;
}

.isp-kpi strong {
    display: block;
    margin-top: 7px;
    color: var(--inv-text);
    font-size: 21px;
    line-height: 1;
    font-weight: 600;
}

.isp-kpi small {
    display: block;
    margin-top: 6px;
    color: var(--inv-muted);
    font-size: 11px;
    line-height: 1.35;
    font-weight: 500;
}

.isp-kpi.is-primary { border-top: 3px solid var(--inv-primary); }
.isp-kpi.is-success { border-top: 3px solid var(--inv-emerald); }
.isp-kpi.is-warning { border-top: 3px solid var(--inv-amber); }
.isp-kpi.is-info { border-top: 3px solid var(--inv-blue); }
.isp-kpi.is-neutral { border-top: 3px solid var(--inv-slate); }

.isp-workspace {
    width: 100%;
    min-width: 0;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-md);
    background: var(--inv-surface);
    box-shadow: var(--inv-shadow-sm);
    overflow: hidden;
}

.isp-tabs {
    min-width: 0;
    display: flex;
    gap: 4px;
    padding: 8px;
    border-bottom: 1px solid var(--inv-border);
    background: var(--inv-surface-soft);
    overflow-x: auto;
}

.isp-tabs::-webkit-scrollbar {
    height: 4px;
}

.isp-tab {
    min-height: 36px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    padding: 8px 11px;
    border: 1px solid transparent;
    background: transparent;
    color: var(--inv-muted);
    font-size: 13px;
    font-weight: 600;
    white-space: nowrap;
}

.isp-tab:hover {
    color: var(--inv-text);
    background: var(--inv-surface);
}

.isp-tab.is-active {
    border-color: var(--inv-border);
    background: var(--inv-surface);
    color: var(--inv-primary);
    box-shadow: var(--inv-shadow-sm);
}

.isp-panel {
    min-width: 0;
    min-height: 560px;
    padding: 14px;
}

.isp-panel[hidden] {
    display: none;
}

.isp-panel-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 12px;
}

.isp-panel-head h2,
.isp-modal-head h2,
.isp-section-title h3 {
    margin: 0;
    color: var(--inv-text);
    font-weight: 600;
}

.isp-panel-head h2,
.isp-modal-head h2 {
    font-size: 16px;
}

.isp-panel-head p,
.isp-modal-head p,
.isp-section-title p {
    margin: 4px 0 0;
    color: var(--inv-muted);
    font-size: 12px;
    line-height: 1.45;
    font-weight: 500;
}

.isp-toolbar {
    display: grid;
    gap: 9px;
    margin-bottom: 12px;
}

.isp-toolbar-two {
    grid-template-columns: minmax(240px, 1fr) minmax(160px, 220px);
}

.isp-toolbar-three {
    grid-template-columns: minmax(240px, 1fr) minmax(150px, 190px) minmax(150px, 190px);
}

.isp-search {
    min-width: 0;
    min-height: 38px;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0 11px;
    border: 1px solid var(--inv-control-border);
    border-radius: var(--inv-radius-sm);
    background: var(--inv-surface);
    color: var(--inv-muted);
}

.isp-search input {
    width: 100%;
    min-width: 0;
    height: 36px;
    border: 0;
    outline: 0;
    background: transparent;
    color: var(--inv-text);
    font: inherit;
    font-size: 13px;
}

.isp-search input::placeholder,
.isp-control::placeholder {
    color: var(--inv-muted-2);
}

.isp-control {
    width: 100%;
    min-width: 0;
    min-height: 38px;
    padding: 8px 10px;
    border: 1px solid var(--inv-control-border);
    background: var(--inv-surface);
    color: var(--inv-text);
    font-size: 13px;
    font-weight: 500;
}

textarea.isp-control {
    min-height: 80px;
    resize: vertical;
    line-height: 1.45;
}

.isp-multi {
    min-height: 132px;
    padding: 6px;
}

.isp-table-region {
    width: 100%;
    min-width: 0;
    min-height: 360px;
    max-height: 520px;
    overflow: auto;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-md);
    background: var(--inv-surface);
}

.isp-table-region::-webkit-scrollbar,
.isp-scroll-area::-webkit-scrollbar {
    width: 6px;
    height: 6px;
}

.isp-table-region::-webkit-scrollbar-track,
.isp-scroll-area::-webkit-scrollbar-track {
    background: transparent;
}

.isp-table-region::-webkit-scrollbar-thumb,
.isp-scroll-area::-webkit-scrollbar-thumb {
    background: var(--inv-border-strong);
    border-radius: var(--inv-radius-xs);
}

.isp-table {
    width: 100%;
    min-width: 900px;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 12px;
}

.isp-table th,
.isp-table td {
    padding: 11px 12px;
    border-bottom: 1px solid var(--inv-border);
    text-align: left;
    vertical-align: top;
}

.isp-table th {
    position: sticky;
    top: 0;
    z-index: 2;
    background: var(--inv-surface-soft);
    color: var(--inv-muted);
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .03em;
}

.isp-table tbody tr:hover {
    background: var(--inv-surface-soft);
}

.isp-table tbody tr:last-child td {
    border-bottom: 0;
}

.isp-table strong {
    color: var(--inv-text);
    font-size: 13px;
    font-weight: 600;
}

.isp-table small,
.isp-muted {
    color: var(--inv-muted);
    font-size: 11px;
    line-height: 1.4;
    font-weight: 500;
}

.isp-cell-stack {
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.isp-cell-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 6px;
    white-space: nowrap;
}

.isp-chip-row {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
}

.isp-chip {
    min-height: 23px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    padding: 4px 7px;
    border-radius: var(--inv-radius-xs);
    background: var(--inv-slate-soft);
    color: var(--inv-slate);
    font-size: 10px;
    line-height: 1;
    font-weight: 600;
    white-space: nowrap;
}

.isp-chip.is-active,
.isp-chip.is-confirmed,
.isp-chip.is-inherited {
    background: var(--inv-emerald-soft);
    color: var(--inv-emerald);
}

.isp-chip.is-draft,
.isp-chip.is-provisional,
.isp-chip.is-unassigned,
.isp-chip.is-warning {
    background: var(--inv-amber-soft);
    color: var(--inv-amber);
}

.isp-chip.is-inactive,
.isp-chip.is-archived {
    background: var(--inv-slate-soft);
    color: var(--inv-slate);
}

.isp-chip.is-item-override,
.isp-chip.is-primary {
    background: var(--inv-primary-soft);
    color: var(--inv-primary);
}

.isp-chip.is-danger {
    background: var(--inv-red-soft);
    color: var(--inv-red);
}

.isp-link-btn {
    min-height: 30px;
    padding: 6px 8px;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-sm);
    background: var(--inv-surface);
    color: var(--inv-text-soft);
    font-size: 11px;
    font-weight: 600;
}

.isp-link-btn:hover {
    border-color: var(--inv-primary);
    color: var(--inv-primary);
    background: var(--inv-primary-soft);
}

.isp-pagination {
    min-height: 38px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-top: 10px;
    color: var(--inv-muted);
    font-size: 12px;
    font-weight: 500;
}

.isp-pagination-actions {
    display: flex;
    gap: 7px;
}

.isp-state,
.isp-empty {
    min-height: 358px;
    display: grid;
    place-items: center;
    padding: 24px;
    color: var(--inv-muted);
    text-align: center;
}

.isp-state > div,
.isp-empty > div {
    max-width: 430px;
}

.isp-state svg,
.isp-empty svg {
    width: 30px;
    height: 30px;
    margin-bottom: 9px;
    color: var(--inv-muted-2);
}

.isp-state strong,
.isp-empty strong {
    display: block;
    color: var(--inv-text);
    font-size: 14px;
    font-weight: 600;
}

.isp-state span,
.isp-empty span {
    display: block;
    margin-top: 5px;
    font-size: 12px;
    line-height: 1.45;
}

.isp-backdrop {
    position: fixed;
    inset: 0;
    z-index: 1000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 18px;
    background: var(--inv-overlay);
}

.isp-backdrop.is-open {
    display: flex;
}

.isp-modal {
    width: min(920px, 100%);
    max-height: min(90vh, 900px);
    display: flex;
    flex-direction: column;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-md);
    background: var(--inv-surface);
    box-shadow: var(--inv-shadow-md);
    overflow: hidden;
}

.isp-modal-compact {
    width: min(760px, 100%);
}

.isp-modal-head,
.isp-modal-foot {
    flex: 0 0 auto;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 15px;
}

.isp-modal-head {
    border-bottom: 1px solid var(--inv-border);
}

.isp-modal-foot {
    align-items: center;
    border-top: 1px solid var(--inv-border);
    background: var(--inv-surface-soft);
}

.isp-modal-foot-split {
    justify-content: space-between;
}

.isp-modal-body {
    flex: 1 1 auto;
    min-height: 0;
    padding: 15px;
    overflow: auto;
}

.isp-form-section + .isp-form-section {
    margin-top: 16px;
    padding-top: 16px;
    border-top: 1px solid var(--inv-border);
}

.isp-section-title {
    margin-bottom: 11px;
}

.isp-section-title h3 {
    font-size: 14px;
}

.isp-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 11px;
}

.isp-form-grid-three {
    grid-template-columns: repeat(3, minmax(0, 1fr));
    margin-top: 11px;
}

.isp-field {
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.isp-field > span {
    color: var(--inv-text-soft);
    font-size: 12px;
    font-weight: 600;
}

.isp-field-wide {
    grid-column: 1 / -1;
}

.isp-check-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
}

.isp-check {
    min-width: 0;
    display: flex;
    align-items: flex-start;
    gap: 9px;
    padding: 10px;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-sm);
    background: var(--inv-surface-soft);
    color: var(--inv-text-soft);
    cursor: pointer;
}

.isp-check input {
    flex: 0 0 auto;
    margin: 2px 0 0;
    accent-color: var(--inv-primary);
}

.isp-check span {
    min-width: 0;
}

.isp-check strong,
.isp-check small {
    display: block;
}

.isp-check strong {
    color: var(--inv-text);
    font-size: 12px;
    font-weight: 600;
}

.isp-check small {
    margin-top: 3px;
    color: var(--inv-muted);
    font-size: 11px;
    line-height: 1.35;
    font-weight: 500;
}

.isp-preview {
    min-height: 120px;
    margin-top: 13px;
    padding: 12px;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-md);
    background: var(--inv-surface-soft);
}

.isp-empty-inline {
    min-height: 94px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    color: var(--inv-muted);
    font-size: 12px;
    font-weight: 500;
    text-align: center;
}

.isp-preview-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 8px;
}

.isp-preview-metric {
    padding: 9px;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-sm);
    background: var(--inv-surface);
}

.isp-preview-metric span,
.isp-preview-metric strong {
    display: block;
}

.isp-preview-metric span {
    color: var(--inv-muted);
    font-size: 10px;
    font-weight: 600;
    text-transform: uppercase;
}

.isp-preview-metric strong {
    margin-top: 5px;
    color: var(--inv-text);
    font-size: 17px;
    font-weight: 600;
}

.isp-preview-note,
.isp-warning-note {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    padding: 10px;
    border-radius: var(--inv-radius-sm);
    font-size: 12px;
    line-height: 1.45;
    font-weight: 500;
}

.isp-preview-note {
    margin-top: 9px;
    background: var(--inv-blue-soft);
    color: var(--inv-blue);
}

.isp-warning-note {
    margin-bottom: 12px;
    background: var(--inv-amber-soft);
    color: var(--inv-amber);
}

.isp-sample-list {
    max-height: 150px;
    margin-top: 9px;
    overflow: auto;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-sm);
    background: var(--inv-surface);
}

.isp-sample-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 8px 9px;
    border-bottom: 1px solid var(--inv-border);
    font-size: 11px;
}

.isp-sample-item:last-child {
    border-bottom: 0;
}

.isp-form-feedback {
    margin-top: 11px;
    padding: 9px 10px;
    border-radius: var(--inv-radius-sm);
    font-size: 12px;
    font-weight: 600;
}

.isp-form-feedback.is-error {
    background: var(--inv-red-soft);
    color: var(--inv-red);
}

.isp-form-feedback.is-success {
    background: var(--inv-emerald-soft);
    color: var(--inv-emerald);
}

.isp-toast {
    position: fixed;
    right: 20px;
    bottom: 20px;
    z-index: 1100;
    max-width: min(420px, calc(100vw - 40px));
    display: none;
    align-items: center;
    gap: 9px;
    padding: 11px 12px;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-md);
    background: var(--inv-surface);
    color: var(--inv-text);
    box-shadow: var(--inv-shadow-md);
    font-size: 13px;
    font-weight: 600;
}

.isp-toast.is-visible {
    display: flex;
}

.isp-toast.is-error {
    border-color: var(--inv-red);
    background: var(--inv-red-soft);
    color: var(--inv-red);
}

.isp-toast.is-success {
    border-color: var(--inv-emerald);
    background: var(--inv-emerald-soft);
    color: var(--inv-emerald);
}

@media (max-width: 1120px) {
    .isp-kpis {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .isp-preview-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 820px) {
    .isp-hero {
        grid-template-columns: 1fr;
    }

    .isp-hero-actions {
        justify-content: flex-start;
    }

    .isp-toolbar-two,
    .isp-toolbar-three,
    .isp-form-grid,
    .isp-form-grid-three,
    .isp-check-grid {
        grid-template-columns: 1fr;
    }

    .isp-field-wide {
        grid-column: auto;
    }

    .isp-panel {
        min-height: 520px;
        padding: 11px;
    }

    .isp-panel-head,
    .isp-modal-foot-split {
        align-items: stretch;
        flex-direction: column;
    }

    .isp-panel-head .isp-btn,
    .isp-modal-foot-split > .isp-btn {
        align-self: flex-start;
    }
}

@media (max-width: 560px) {
    .isp-kpis,
    .isp-preview-grid {
        grid-template-columns: 1fr;
    }

    .isp-hero-actions {
        align-items: stretch;
        flex-direction: column;
    }

    .isp-hero-actions .isp-btn {
        width: 100%;
    }

    .isp-hero,
    .isp-panel,
    .isp-modal-body,
    .isp-modal-head,
    .isp-modal-foot {
        padding: 12px;
    }

    .isp-resolution svg {
        display: none;
    }

    .isp-backdrop {
        align-items: flex-end;
        padding: 0;
    }

    .isp-modal,
    .isp-modal-compact {
        width: 100%;
        max-height: 94vh;
        border-radius: var(--inv-radius-md) var(--inv-radius-md) 0 0;
    }

}


/* Item Storage Rules compact workspace */
.isp-table-region{min-height:260px}.isp-table{min-width:980px}.isp-panel-head{align-items:center}.isp-confirm-copy{margin:0;color:var(--inv-muted);font-size:12px;line-height:1.55}

</style>

<section
    class="isp-page"
    id="inventoryStorageProfiles"
    data-can-profile-manage="<?= $canProfileManage ? '1' : '0' ?>"
    data-can-assign="<?= $canAssign ? '1' : '0' ?>"
    data-can-confirm="<?= $canConfirm ? '1' : '0' ?>"
    data-can-override="<?= $canOverride ? '1' : '0' ?>"
    data-workspace-url="<?= site_url('api/v1/inventory/storage-profiles/workspace') ?>"
    data-profiles-url="<?= site_url('api/v1/inventory/storage-profiles/profiles') ?>"
    data-profile-save-url="<?= site_url('api/v1/inventory/storage-profiles/profiles/save') ?>"
    data-profile-status-url="<?= site_url('api/v1/inventory/storage-profiles/profiles/status') ?>"
    data-recommended-url="<?= site_url('api/v1/inventory/storage-profiles/profiles/recommended') ?>"
    data-assignments-url="<?= site_url('api/v1/inventory/storage-profiles/assignments') ?>"
    data-assignment-preview-url="<?= site_url('api/v1/inventory/storage-profiles/assignments/preview') ?>"
    data-assignment-save-url="<?= site_url('api/v1/inventory/storage-profiles/assignments/save') ?>"
    data-assignment-status-url="<?= site_url('api/v1/inventory/storage-profiles/assignments/status') ?>"
    data-coverage-url="<?= site_url('api/v1/inventory/storage-profiles/coverage') ?>"
    data-override-save-url="<?= site_url('api/v1/inventory/storage-profiles/item-overrides/save') ?>"
    data-override-clear-url="<?= site_url('api/v1/inventory/storage-profiles/item-overrides/clear') ?>"
>
    <header class="isp-hero">
        <div class="isp-hero-copy">
            <span class="isp-kicker"><i data-lucide="package-check"></i> Item storage governance</span>
            <h1>Item Storage Rules</h1>
            <p>Create, assign, and confirm storage requirements used by putaway to select compatible warehouse locations.</p>
        </div>
        <div class="isp-hero-actions">
            <button class="isp-btn" type="button" data-action="refresh"><i data-lucide="refresh-cw"></i> Refresh</button>
            <?php if ($canProfileManage): ?>
                <button class="isp-btn isp-btn-primary" type="button" data-action="add-profile"><i data-lucide="plus"></i> Create rule</button>
            <?php endif; ?>
        </div>
    </header>



    <div class="isp-alert" data-alert hidden></div>
    <section class="isp-kpis" data-kpis aria-label="Item storage rule summary"></section>



    <section class="isp-workspace">
        <div class="isp-tabs" role="tablist" aria-label="Item Storage Rules workspace">
            <button class="isp-tab is-active" type="button" role="tab" aria-selected="true" data-tab="profiles"><i data-lucide="layers-3"></i> Rules</button>
            <button class="isp-tab" type="button" role="tab" aria-selected="false" data-tab="assignments"><i data-lucide="git-branch"></i> Assignments</button>
            <button class="isp-tab" type="button" role="tab" aria-selected="false" data-tab="coverage"><i data-lucide="scan-search"></i> Coverage &amp; confirmation</button>
        </div>

        <div class="isp-panel is-active" data-panel="profiles">
            <div class="isp-panel-head">
                <div>
                    <h2>Reusable item storage rules</h2>
                    <p>Draft rules do not affect operations. Activate a rule after reviewing its requirements, then assign it to an appropriate scope.</p>
                </div>
            </div>
            <div class="isp-toolbar isp-toolbar-two">
                <label class="isp-search"><i data-lucide="search"></i><input type="search" placeholder="Search rule code or name" data-profile-search></label>
                <select class="isp-control" data-profile-status-filter aria-label="Filter rules by status">
                    <option value="">Active and draft</option>
                    <option value="active">Active</option>
                    <option value="draft">Draft</option>
                    <option value="inactive">Inactive</option>
                    <option value="archived">Archived</option>
                </select>
            </div>
            <div class="isp-table-region" data-profile-list><div class="isp-loading"><i data-lucide="loader-circle"></i><span>Loading item storage rules…</span></div></div>
            <div class="isp-pagination" data-profile-pagination></div>
        </div>

        <div class="isp-panel" data-panel="assignments" hidden>
            <div class="isp-panel-head">
                <div>
                    <h2>Rule assignments</h2>
                    <p>Apply an active rule to the company, category, item template, product family or individual item. More-specific scopes take precedence.</p>
                </div>
                <?php if ($canAssign): ?>
                    <button class="isp-btn isp-btn-primary" type="button" data-action="add-assignment"><i data-lucide="plus"></i> Assign rule</button>
                <?php endif; ?>
            </div>
            <div class="isp-toolbar isp-toolbar-three">
                <label class="isp-search"><i data-lucide="search"></i><input type="search" placeholder="Search rule or scope" data-assignment-search></label>
                <select class="isp-control" data-assignment-scope-filter aria-label="Filter assignment scope">
                    <option value="">All scopes</option>
                    <option value="company">Company</option>
                    <option value="category">Category</option>
                    <option value="template">Template</option>
                    <option value="family">Family</option>
                    <option value="item">Item</option>
                </select>
                <select class="isp-control" data-assignment-state-filter aria-label="Filter assignment review state">
                    <option value="">All review states</option>
                    <option value="provisional">Provisional</option>
                    <option value="confirmed">Confirmed</option>
                </select>
            </div>
            <div class="isp-table-region" data-assignment-list></div>
        </div>

        <div class="isp-panel" data-panel="coverage" hidden>
            <div class="isp-panel-head">
                <div>
                    <h2>Coverage &amp; confirmation</h2>
                    <p>Review the effective operational rule for each stockable item. Items without a confirmed rule remain flexible and are not restricted during putaway.</p>
                </div>
            </div>
            <div class="isp-toolbar isp-toolbar-two">
                <label class="isp-search"><i data-lucide="search"></i><input type="search" placeholder="Search item code, SKU or name" data-coverage-search></label>
                <select class="isp-control" data-coverage-status-filter aria-label="Filter item rule status">
                    <option value="">All coverage states</option>
                    <option value="unassigned">No effective rule</option>
                    <option value="review_required">Needs confirmation</option>
                    <option value="inherited">Confirmed rule</option>
                    <option value="item_override">Item override</option>
                </select>
            </div>
            <div class="isp-table-region" data-coverage-list></div>
            <div class="isp-pagination" data-coverage-pagination></div>
        </div>
    </section>

    <div class="isp-backdrop" data-modal="profile" aria-hidden="true">
        <form class="isp-modal" data-profile-form>
            <div class="isp-modal-head">
                <div><h2 data-profile-modal-title>New item storage rule</h2><p>Define only verified handling requirements. Draft rules cannot be assigned.</p></div>
                <button class="isp-icon-btn" type="button" data-close-modal="profile" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="isp-modal-body isp-scroll-area">
                <input type="hidden" name="id">
                <div class="isp-form-section">
                    <div class="isp-section-title"><h3>Identity</h3><p>Reusable rule name and lifecycle.</p></div>
                    <div class="isp-form-grid">
                        <label class="isp-field"><span>Rule code</span><input class="isp-control" name="profile_code" maxlength="100" required placeholder="DRY-PACKAGING"></label>
                        <label class="isp-field"><span>Rule name</span><input class="isp-control" name="profile_name" maxlength="180" required placeholder="Dry Packaging Storage"></label>
                        <label class="isp-field"><span>Status</span><select class="isp-control" name="status"><option value="draft">Draft</option><option value="active">Active</option><option value="inactive">Inactive</option><option value="archived">Archived</option></select></label>
                        <label class="isp-field"><span>Storage mode</span><select class="isp-control" name="storage_mode"><option value="flexible">Flexible</option><option value="restricted">Restricted</option><option value="dedicated">Dedicated</option><option value="bulk">Bulk</option><option value="floor">Floor</option><option value="pallet">Pallet</option></select></label>
                        <label class="isp-field isp-field-wide"><span>Description</span><textarea class="isp-control" name="description" rows="3" maxlength="1000" placeholder="Describe the confirmed storage use case"></textarea></label>
                    </div>
                </div>

                <div class="isp-form-section">
                    <div class="isp-section-title"><h3>Location suitability</h3><p>Restrict destination types only where operationally required.</p></div>
                    <div class="isp-form-grid">
                        <label class="isp-field"><span>Preferred location type</span><select class="isp-control" name="preferred_location_type" data-profile-preferred><option value="">No preference</option></select></label>
                        <label class="isp-field isp-field-wide"><span>Allowed location types</span><select class="isp-control isp-multi" name="allowed_location_types" data-profile-location-types multiple size="6"></select></label>
                    </div>
                </div>

                <div class="isp-form-section">
                    <div class="isp-section-title"><h3>Requirements</h3><p>These flags are enforced during putaway suitability checks.</p></div>
                    <div class="isp-check-grid">
                        <label class="isp-check"><input type="checkbox" name="requires_secure_storage"><span><strong>Secure storage</strong><small>Destination must be marked secure.</small></span></label>
                        <label class="isp-check"><input type="checkbox" name="requires_cold_storage"><span><strong>Cold storage</strong><small>Destination must be temperature controlled.</small></span></label>
                        <label class="isp-check"><input type="checkbox" name="requires_hazardous_storage"><span><strong>Hazardous capable</strong><small>Destination must allow hazardous stock.</small></span></label>
                        <label class="isp-check"><input type="checkbox" name="requires_floor_space"><span><strong>Floor space</strong><small>Use floor or bulk positions.</small></span></label>
                        <label class="isp-check"><input type="checkbox" name="requires_pallet"><span><strong>Pallet position</strong><small>Destination must be a pallet position.</small></span></label>
                        <label class="isp-check"><input type="checkbox" name="stackable" checked><span><strong>Stackable</strong><small>Stock may be stacked when safe.</small></span></label>
                        <label class="isp-check"><input type="checkbox" name="lot_separation_required"><span><strong>Lot separation</strong><small>Do not mix lots in the destination.</small></span></label>
                        <label class="isp-check"><input type="checkbox" name="serial_separation_required"><span><strong>Serial separation</strong><small>Require serial-level destination allocation.</small></span></label>
                    </div>
                    <div class="isp-form-grid isp-form-grid-three">
                        <label class="isp-field"><span>Maximum stack height</span><input class="isp-control" type="number" min="0" step="0.0001" name="maximum_stack_height"></label>
                        <label class="isp-field"><span>Default unit weight (kg)</span><input class="isp-control" type="number" min="0" step="0.0001" name="default_unit_weight_kg"></label>
                        <label class="isp-field"><span>Default unit volume (m³)</span><input class="isp-control" type="number" min="0" step="0.000001" name="default_unit_volume_m3"></label>
                    </div>
                </div>
                <div class="isp-form-feedback" data-profile-feedback hidden></div>
            </div>
            <div class="isp-modal-foot">
                <button class="isp-btn" type="button" data-close-modal="profile">Cancel</button>
                <button class="isp-btn isp-btn-primary" type="submit"><i data-lucide="save"></i> Save rule</button>
            </div>
        </form>
    </div>

    <div class="isp-backdrop" data-modal="assignment" aria-hidden="true">
        <form class="isp-modal isp-modal-compact" data-assignment-form>
            <div class="isp-modal-head">
                <div><h2 data-assignment-modal-title>Assign item storage rule</h2><p>Preview affected items before saving or confirming the assignment.</p></div>
                <button class="isp-icon-btn" type="button" data-close-modal="assignment" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="isp-modal-body isp-scroll-area">
                <input type="hidden" name="id">
                <div class="isp-form-grid">
                    <label class="isp-field isp-field-wide"><span>Active rule</span><select class="isp-control" name="profile_id" data-assignment-profile required></select></label>
                    <label class="isp-field"><span>Scope</span><select class="isp-control" name="scope_type" data-assignment-scope required><option value="company">Company default</option><option value="category">Category</option><option value="template">Item template</option><option value="family">Product family</option><option value="item">Individual item</option></select></label>
                    <label class="isp-field"><span>Scope record</span><select class="isp-control" name="scope_id" data-assignment-scope-id></select></label>
                    <label class="isp-check isp-field-wide" data-descendants-field hidden><input type="checkbox" name="include_descendants"><span><strong>Include descendant categories</strong><small>Apply to items in this category and all child categories unless a more-specific rule exists.</small></span></label>
                    <label class="isp-field"><span>Review state</span><select class="isp-control" name="assignment_state"><option value="provisional">Provisional</option><option value="confirmed"<?= $canConfirm ? '' : ' disabled' ?>>Confirmed</option></select><small><?= $canConfirm ? 'Confirmed mappings are approved for operational use.' : 'Confirmation requires additional permission.' ?></small></label>
                    <label class="isp-field"><span>Priority within same scope</span><input class="isp-control" type="number" min="0" max="1000" name="priority" value="100"></label>
                    <label class="isp-field"><span>Effective from</span><input class="isp-control" type="date" name="effective_from"></label>
                    <label class="isp-field"><span>Effective to</span><input class="isp-control" type="date" name="effective_to"></label>
                    <label class="isp-field isp-field-wide"><span>Notes</span><textarea class="isp-control" name="notes" rows="3" maxlength="500" placeholder="Reason, owner or confirmation reference"></textarea></label>
                </div>
                <div class="isp-preview" data-assignment-preview>
                    <div class="isp-empty-inline"><i data-lucide="scan-search"></i><span>Preview the assignment to see affected items and existing overrides.</span></div>
                </div>
                <div class="isp-form-feedback" data-assignment-feedback hidden></div>
            </div>
            <div class="isp-modal-foot isp-modal-foot-split">
                <button class="isp-btn" type="button" data-action="preview-assignment"><i data-lucide="scan-search"></i> Preview impact</button>
                <div><button class="isp-btn" type="button" data-close-modal="assignment">Cancel</button><button class="isp-btn isp-btn-primary" type="submit"><i data-lucide="save"></i> Save assignment</button></div>
            </div>
        </form>
    </div>

    <div class="isp-backdrop" data-modal="override" aria-hidden="true">
        <form class="isp-modal isp-modal-compact" data-override-form>
            <div class="isp-modal-head">
                <div><h2>Item storage override</h2><p data-override-item>Selected item</p></div>
                <button class="isp-icon-btn" type="button" data-close-modal="override" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="isp-modal-body isp-scroll-area">
                <input type="hidden" name="item_id">
                <div class="isp-warning-note"><i data-lucide="triangle-alert"></i><span>This rule takes precedence over all reusable rule assignments. Use it only for a real item-specific exception.</span></div>
                <div class="isp-form-grid">
                    <label class="isp-field"><span>Storage mode</span><select class="isp-control" name="storage_mode"><option value="flexible">Flexible</option><option value="restricted">Restricted</option><option value="dedicated">Dedicated</option><option value="bulk">Bulk</option><option value="floor">Floor</option><option value="pallet">Pallet</option></select></label>
                    <label class="isp-field"><span>Preferred location type</span><select class="isp-control" name="preferred_location_type" data-override-preferred><option value="">No preference</option></select></label>
                    <label class="isp-field isp-field-wide"><span>Allowed location types</span><select class="isp-control isp-multi" name="allowed_location_types" data-override-location-types multiple size="6"></select></label>
                </div>
                <div class="isp-check-grid">
                    <label class="isp-check"><input type="checkbox" name="requires_secure_storage"><span><strong>Secure storage</strong></span></label>
                    <label class="isp-check"><input type="checkbox" name="requires_cold_storage"><span><strong>Cold storage</strong></span></label>
                    <label class="isp-check"><input type="checkbox" name="requires_hazardous_storage"><span><strong>Hazardous capable</strong></span></label>
                    <label class="isp-check"><input type="checkbox" name="requires_floor_space"><span><strong>Floor space</strong></span></label>
                    <label class="isp-check"><input type="checkbox" name="requires_pallet"><span><strong>Pallet position</strong></span></label>
                    <label class="isp-check"><input type="checkbox" name="stackable" checked><span><strong>Stackable</strong></span></label>
                    <label class="isp-check"><input type="checkbox" name="lot_separation_required"><span><strong>Lot separation</strong></span></label>
                    <label class="isp-check"><input type="checkbox" name="serial_separation_required"><span><strong>Serial separation</strong></span></label>
                </div>
                <div class="isp-form-grid isp-form-grid-three">
                    <label class="isp-field"><span>Maximum stack height</span><input class="isp-control" type="number" min="0" step="0.0001" name="maximum_stack_height"></label>
                    <label class="isp-field"><span>Unit weight (kg)</span><input class="isp-control" type="number" min="0" step="0.0001" name="unit_weight"></label>
                    <label class="isp-field"><span>Unit volume (m³)</span><input class="isp-control" type="number" min="0" step="0.000001" name="unit_volume"></label>
                </div>
                <div class="isp-form-feedback" data-override-feedback hidden></div>
            </div>
            <div class="isp-modal-foot isp-modal-foot-split">
                <button class="isp-btn isp-btn-danger" type="button" data-action="clear-override" hidden><i data-lucide="undo-2"></i> Clear override</button>
                <div><button class="isp-btn" type="button" data-close-modal="override">Cancel</button><button class="isp-btn isp-btn-primary" type="submit"><i data-lucide="save"></i> Save override</button></div>
            </div>
        </form>
    </div>

    <div class="isp-backdrop" data-modal="confirm" aria-hidden="true">
        <div class="isp-modal isp-modal-compact" role="alertdialog" aria-modal="true">
            <div class="isp-modal-head"><div><h2 data-confirm-title>Confirm action</h2><p>Review the impact before continuing.</p></div><button class="isp-icon-btn" type="button" data-close-modal="confirm" aria-label="Close"><i data-lucide="x"></i></button></div>
            <div class="isp-modal-body"><p class="isp-confirm-copy" data-confirm-copy></p></div>
            <div class="isp-modal-foot"><button class="isp-btn" type="button" data-close-modal="confirm">Cancel</button><button class="isp-btn isp-btn-primary" type="button" data-action="run-confirm">Confirm</button></div>
        </div>
    </div>

    <div class="isp-toast" data-toast role="status" aria-live="polite"></div>
</section>

<script>
(function () {
    'use strict';

    var root = document.getElementById('inventoryStorageProfiles');
    if (!root || root.dataset.initialized === '1') {
        return;
    }
    root.dataset.initialized = '1';

    var canProfileManage = root.dataset.canProfileManage === '1';
    var canAssign = root.dataset.canAssign === '1';
    var canConfirm = root.dataset.canConfirm === '1';
    var canOverride = root.dataset.canOverride === '1';
    var state = {
        workspace: null,
        profiles: [],
        assignments: [],
        coverage: [],
        profilePage: 1,
        coveragePage: 1,
        profilePagination: null,
        coveragePagination: null,
        activeTab: 'profiles',
        busy: false,
        toastTimer: null,
        confirmAction: null
    };

    function qs(selector, context) {
        return (context || root).querySelector(selector);
    }

    function qsa(selector, context) {
        return Array.prototype.slice.call((context || root).querySelectorAll(selector));
    }

    function icons() {
        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons();
        }
    }

    function esc(value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function nice(value) {
        return String(value || '')
            .replace(/_/g, ' ')
            .replace(/\b\w/g, function (letter) { return letter.toUpperCase(); });
    }

    function bool(value) {
        return value === true || value === 1 || value === '1' || value === 'true' || value === 'on';
    }

    function number(value) {
        var parsed = Number(value);
        return Number.isFinite(parsed) ? parsed : 0;
    }

    function queryUrl(url, params) {
        var query = new URLSearchParams();
        Object.keys(params || {}).forEach(function (key) {
            var value = params[key];
            if (value !== '' && value !== null && value !== undefined) {
                query.set(key, String(value));
            }
        });
        var separator = url.indexOf('?') >= 0 ? '&' : '?';
        return query.toString() ? url + separator + query.toString() : url;
    }

    function request(url, options) {
        options = options || {};
        var fetchOptions = {
            method: options.method || 'GET',
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        };
        if (options.body !== undefined) {
            fetchOptions.headers['Content-Type'] = 'application/json';
            fetchOptions.body = JSON.stringify(options.body);
        }
        return fetch(url, fetchOptions).then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (json) {
                if (!response.ok || json.success === false) {
                    throw new Error(json.message || ('Request failed with status ' + response.status));
                }
                return json.data !== undefined ? json.data : json;
            });
        });
    }

    function setBusy(value) {
        state.busy = value;
        qsa('button, input, select, textarea').forEach(function (control) {
            if (control.dataset.closeModal !== undefined) {
                return;
            }
            if (value) {
                control.dataset.disabledBeforeBusy = control.disabled ? '1' : '0';
                control.disabled = true;
                return;
            }
            control.disabled = control.dataset.disabledBeforeBusy === '1';
            delete control.dataset.disabledBeforeBusy;
        });
    }

    function showAlert(message, type) {
        var alert = qs('[data-alert]');
        if (!alert) return;
        alert.textContent = message || '';
        alert.className = 'isp-alert' + (type ? ' is-' + type : '');
        alert.hidden = !message;
    }

    function showFeedback(selector, message, type) {
        var element = qs(selector);
        if (!element) return;
        element.textContent = message || '';
        element.className = 'isp-form-feedback' + (type ? ' is-' + type : '');
        element.hidden = !message;
    }

    function toast(message, type) {
        var element = qs('[data-toast]');
        if (!element) return;
        window.clearTimeout(state.toastTimer);
        element.innerHTML = '<i data-lucide="' + (type === 'error' ? 'triangle-alert' : 'circle-check') + '"></i><span>' + esc(message) + '</span>';
        element.className = 'isp-toast is-visible' + (type ? ' is-' + type : '');
        icons();
        state.toastTimer = window.setTimeout(function () {
            element.className = 'isp-toast';
        }, 3600);
    }

    function loadingState(message) {
        return '<div class="isp-state"><div><i data-lucide="loader-circle"></i><strong>Loading</strong><span>' + esc(message || 'Preparing workspace…') + '</span></div></div>';
    }

    function emptyState(title, message, icon) {
        return '<div class="isp-empty"><div><i data-lucide="' + esc(icon || 'inbox') + '"></i><strong>' + esc(title) + '</strong><span>' + esc(message) + '</span></div></div>';
    }

    function chip(value, label) {
        var key = String(value || 'neutral').replace(/_/g, '-');
        return '<span class="isp-chip is-' + esc(key) + '">' + esc(label || nice(value)) + '</span>';
    }

    function setTab(tab) {
        state.activeTab = tab;
        qsa('[data-tab]').forEach(function (button) {
            var active = button.dataset.tab === tab;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        qsa('[data-panel]').forEach(function (panel) {
            var active = panel.dataset.panel === tab;
            panel.hidden = !active;
            panel.classList.toggle('is-active', active);
        });
        if (tab === 'assignments' && state.assignments.length === 0) {
            loadAssignments();
        }
        if (tab === 'coverage' && state.coverage.length === 0) {
            loadCoverage();
        }
        icons();
    }

    function renderKpis() {
        var host = qs('[data-kpis]');
        if (!host || !state.workspace) return;
        var summary = state.workspace.summary || {};
        var operational = number(summary.operational_item_count || (number(summary.inherited_item_count) + number(summary.override_item_count)));
        var percent = number(summary.coverage_percent);
        var attention = number(summary.review_required_item_count) + number(summary.unassigned_item_count);
        var cards = [
            ['Active rules', summary.active_profile_count, summary.draft_profile_count + ' draft', 'primary'],
            ['Confirmed assignments', summary.confirmed_assignment_count, summary.provisional_assignment_count + ' provisional', 'info'],
            ['Covered items', operational, percent + '% of stockable items', 'success'],
            ['Needs attention', attention, summary.unassigned_item_count + ' without an effective rule', 'warning']
        ];
        host.innerHTML = cards.map(function (card) {
            return '<article class="isp-kpi is-' + card[3] + '"><span>' + esc(card[0]) + '</span><strong>' + esc(card[1]) + '</strong><small>' + esc(card[2]) + '</small></article>';
        }).join('');
    }

    function populateLocationTypes() {
        var types = state.workspace && state.workspace.dropdowns ? state.workspace.dropdowns.location_types || [] : [];
        qsa('[data-profile-preferred], [data-override-preferred]').forEach(function (select) {
            var selected = select.value;
            select.innerHTML = '<option value="">No preference</option>' + types.map(function (type) {
                return '<option value="' + esc(type) + '">' + esc(nice(type)) + '</option>';
            }).join('');
            select.value = selected;
        });
        qsa('[data-profile-location-types], [data-override-location-types]').forEach(function (select) {
            var selected = Array.prototype.slice.call(select.selectedOptions || []).map(function (option) { return option.value; });
            select.innerHTML = types.map(function (type) {
                return '<option value="' + esc(type) + '">' + esc(nice(type)) + '</option>';
            }).join('');
            Array.prototype.slice.call(select.options).forEach(function (option) {
                option.selected = selected.indexOf(option.value) >= 0;
            });
        });
    }

    function loadWorkspace() {
        showAlert('', '');
        return request(root.dataset.workspaceUrl).then(function (data) {
            state.workspace = data;
            renderKpis();
            populateLocationTypes();
            return data;
        }).catch(function (error) {
            showAlert(error.message, 'error');
            throw error;
        });
    }

    function renderProfiles() {
        var host = qs('[data-profile-list]');
        var paginationHost = qs('[data-profile-pagination]');
        if (!host) return;
        if (!state.profiles.length) {
            host.innerHTML = emptyState('No item storage rules found', 'Create a rule to begin defining putaway requirements.', 'layers-3');
            if (paginationHost) paginationHost.innerHTML = '';
            icons();
            return;
        }
        var rows = state.profiles.map(function (row) {
            var requirements = [];
            if (bool(row.requires_secure_storage)) requirements.push('Secure');
            if (bool(row.requires_cold_storage)) requirements.push('Cold');
            if (bool(row.requires_hazardous_storage)) requirements.push('Hazardous');
            if (bool(row.requires_floor_space)) requirements.push('Floor');
            if (bool(row.requires_pallet)) requirements.push('Pallet');
            if (bool(row.lot_separation_required)) requirements.push('Lot separation');
            if (bool(row.serial_separation_required)) requirements.push('Serial separation');
            var allowed = (row.allowed_location_types || []).slice(0, 4).map(function (type) {
                return chip('neutral', nice(type));
            }).join('');
            if ((row.allowed_location_types || []).length > 4) {
                allowed += chip('neutral', '+' + ((row.allowed_location_types || []).length - 4));
            }
            var actions = '';
            if (canProfileManage) {
                actions = '<div class="isp-cell-actions">' +
                    '<button class="isp-link-btn" type="button" data-edit-profile="' + row.id + '">Edit</button>' +
                    (row.status === 'active'
                        ? '<button class="isp-link-btn" type="button" data-profile-status="inactive" data-profile-id="' + row.id + '">Deactivate</button>'
                        : row.status !== 'archived'
                            ? '<button class="isp-link-btn" type="button" data-profile-status="active" data-profile-id="' + row.id + '">Activate</button>'
                            : '') +
                    '</div>';
            }
            return '<tr>' +
                '<td><div class="isp-cell-stack"><strong>' + esc(row.profile_name) + '</strong><small>' + esc(row.profile_code) + '</small></div></td>' +
                '<td>' + chip(row.status) + '</td>' +
                '<td><div class="isp-cell-stack"><span>' + esc(nice(row.storage_mode)) + '</span><small>' + esc(row.preferred_location_type ? nice(row.preferred_location_type) : 'No preference') + '</small></div></td>' +
                '<td><div class="isp-chip-row">' + (allowed || '<span class="isp-muted">Any suitable type</span>') + '</div></td>' +
                '<td>' + esc(requirements.join(', ') || 'No restrictive flags') + '</td>' +
                '<td><div class="isp-cell-stack"><strong>' + esc(row.active_assignment_count) + '</strong><small>' + esc(row.confirmed_assignment_count) + ' confirmed · ' + esc(row.provisional_assignment_count) + ' provisional</small></div></td>' +
                '<td>' + actions + '</td>' +
                '</tr>';
        }).join('');
        host.innerHTML = '<table class="isp-table"><thead><tr><th>Rule</th><th>Status</th><th>Mode</th><th>Allowed locations</th><th>Requirements</th><th>Assignments</th><th></th></tr></thead><tbody>' + rows + '</tbody></table>';
        renderPagination(paginationHost, state.profilePagination, 'profile');
        icons();
    }

    function renderPagination(host, pagination, type) {
        if (!host || !pagination || pagination.total <= pagination.limit) {
            if (host) host.innerHTML = pagination ? '<span>' + esc(pagination.total) + ' records</span>' : '';
            return;
        }
        host.innerHTML = '<span>Page ' + esc(pagination.page) + ' of ' + esc(pagination.pages) + ' · ' + esc(pagination.total) + ' records</span>' +
            '<div class="isp-pagination-actions">' +
            '<button class="isp-btn" type="button" data-page-type="' + type + '" data-page-direction="prev"' + (pagination.page <= 1 ? ' disabled' : '') + '>Previous</button>' +
            '<button class="isp-btn" type="button" data-page-type="' + type + '" data-page-direction="next"' + (pagination.page >= pagination.pages ? ' disabled' : '') + '>Next</button>' +
            '</div>';
    }

    function loadProfiles() {
        var host = qs('[data-profile-list]');
        if (host) host.innerHTML = loadingState('Loading item storage rules…');
        icons();
        var params = {
            search: (qs('[data-profile-search]') || {}).value || '',
            status: (qs('[data-profile-status-filter]') || {}).value || '',
            page: state.profilePage,
            limit: 25
        };
        return request(queryUrl(root.dataset.profilesUrl, params)).then(function (data) {
            state.profiles = data.rows || [];
            state.profilePagination = data.pagination || null;
            renderProfiles();
        }).catch(function (error) {
            if (host) host.innerHTML = emptyState('Rules could not be loaded', error.message, 'triangle-alert');
            toast(error.message, 'error');
            icons();
        });
    }

    function openModal(name) {
        var modal = qs('[data-modal="' + name + '"]');
        if (!modal) return;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('inv-modal-open');
        icons();
    }

    function closeModal(name) {
        var modal = qs('[data-modal="' + name + '"]');
        if (!modal) return;
        if (name === 'confirm') state.confirmAction = null;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        if (!qs('.isp-backdrop.is-open')) {
            document.body.classList.remove('inv-modal-open');
        }
    }

    function setFormValue(form, name, value) {
        var field = form.elements[name];
        if (!field) return;
        if (field instanceof RadioNodeList) {
            Array.prototype.forEach.call(field, function (control) {
                control.checked = String(control.value) === String(value);
            });
            return;
        }
        if (field.type === 'checkbox') {
            field.checked = bool(value);
            return;
        }
        if (field.multiple) {
            var values = Array.isArray(value) ? value.map(String) : [];
            Array.prototype.slice.call(field.options).forEach(function (option) {
                option.selected = values.indexOf(String(option.value)) >= 0;
            });
            return;
        }
        field.value = value === null || value === undefined ? '' : String(value);
    }

    function serializeForm(form) {
        var payload = {};
        Array.prototype.slice.call(form.elements).forEach(function (field) {
            if (!field.name || field.disabled) return;
            if (field.type === 'checkbox') {
                payload[field.name] = field.checked ? 1 : 0;
            } else if (field.multiple) {
                payload[field.name] = Array.prototype.slice.call(field.selectedOptions).map(function (option) { return option.value; });
            } else {
                payload[field.name] = field.value;
            }
        });
        return payload;
    }

    function openProfile(row) {
        var form = qs('[data-profile-form]');
        if (!form) return;
        form.reset();
        setFormValue(form, 'stackable', 1);
        showFeedback('[data-profile-feedback]', '', '');
        qs('[data-profile-modal-title]').textContent = row ? 'Edit item storage rule' : 'New item storage rule';
        if (row) {
            Object.keys(row).forEach(function (key) {
                setFormValue(form, key, row[key]);
            });
        } else {
            setFormValue(form, 'status', 'draft');
            setFormValue(form, 'storage_mode', 'flexible');
        }
        openModal('profile');
    }

    function saveProfile(event) {
        event.preventDefault();
        if (!canProfileManage || state.busy) return;
        var form = event.currentTarget;
        var payload = serializeForm(form);
        setBusy(true);
        showFeedback('[data-profile-feedback]', 'Saving item storage rule…', '');
        request(root.dataset.profileSaveUrl, { method: 'POST', body: payload }).then(function () {
            closeModal('profile');
            toast('Item storage rule saved.', 'success');
            return Promise.all([loadWorkspace(), loadProfiles(), loadAssignments()]);
        }).catch(function (error) {
            showFeedback('[data-profile-feedback]', error.message, 'error');
        }).finally(function () {
            setBusy(false);
        });
    }

    function changeProfileStatus(id, status) {
        if (!canProfileManage || state.busy) return;
        setBusy(true);
        request(root.dataset.profileStatusUrl, { method: 'POST', body: { id: id, status: status } }).then(function () {
            toast('Item storage rule status updated.', 'success');
            return Promise.all([loadWorkspace(), loadProfiles(), loadAssignments(), loadCoverage()]);
        }).catch(function (error) {
            toast(error.message, 'error');
        }).finally(function () {
            setBusy(false);
        });
    }

    function askConfirm(title, copy, action) {
        state.confirmAction = action;
        var titleNode = qs('[data-confirm-title]');
        var copyNode = qs('[data-confirm-copy]');
        if (titleNode) titleNode.textContent = title;
        if (copyNode) copyNode.textContent = copy;
        openModal('confirm');
    }

    function createRecommended() {
        if (!canProfileManage || state.busy) return;
        askConfirm(
            'Create starter item rules',
            'This creates draft rules only. It does not assign them to items and does not change putaway enforcement until a rule is activated and its assignment is confirmed.',
            function () {
                setBusy(true);
                request(root.dataset.recommendedUrl, { method: 'POST', body: {} }).then(function (data) {
                    toast((data.created || 0) + ' draft starter rules created.', 'success');
                    return Promise.all([loadWorkspace(), loadProfiles()]);
                }).catch(function (error) {
                    toast(error.message, 'error');
                }).finally(function () {
                    setBusy(false);
                });
            }
        );
    }

    function scopeOptions(type, selectedId) {
        var dropdowns = state.workspace && state.workspace.dropdowns ? state.workspace.dropdowns : {};
        var rows = [];
        if (type === 'category') rows = dropdowns.categories || [];
        if (type === 'template') rows = dropdowns.templates || [];
        if (type === 'family') rows = dropdowns.families || [];
        if (type === 'item') rows = dropdowns.items || [];
        if (type === 'company') {
            return '<option value="0">Company default</option>';
        }
        var html = '<option value="">Select ' + esc(type) + '</option>';
        html += rows.map(function (row) {
            var count = row.item_count !== undefined ? row.item_count : row.direct_item_count;
            var suffix = row.sku ? row.sku : row.code;
            if (count !== undefined) suffix += ' · ' + count + ' items';
            return '<option value="' + esc(row.id) + '"' + (String(row.id) === String(selectedId || '') ? ' selected' : '') + '>' + esc(row.name) + (suffix ? ' · ' + esc(suffix) : '') + '</option>';
        }).join('');
        return html;
    }

    function updateAssignmentScope(selectedId) {
        var form = qs('[data-assignment-form]');
        if (!form) return;
        var type = form.elements.scope_type.value || 'company';
        var scopeSelect = qs('[data-assignment-scope-id]', form);
        scopeSelect.innerHTML = scopeOptions(type, selectedId);
        scopeSelect.disabled = type === 'company';
        var descendants = qs('[data-descendants-field]', form);
        descendants.hidden = type !== 'category';
        if (type !== 'category') {
            form.elements.include_descendants.checked = false;
        }
    }

    function activeProfileOptions(selectedId) {
        var profiles = state.workspace && state.workspace.dropdowns ? state.workspace.dropdowns.profiles || [] : [];
        var active = profiles.filter(function (profile) { return profile.status === 'active'; });
        return '<option value="">Select active rule</option>' + active.map(function (profile) {
            return '<option value="' + esc(profile.id) + '"' + (String(profile.id) === String(selectedId || '') ? ' selected' : '') + '>' + esc(profile.profile_name) + ' · ' + esc(profile.profile_code) + '</option>';
        }).join('');
    }

    function openAssignment(row, preset) {
        var form = qs('[data-assignment-form]');
        if (!form) return;
        form.reset();
        showFeedback('[data-assignment-feedback]', '', '');
        qs('[data-assignment-preview]').innerHTML = '<div class="isp-empty-inline"><i data-lucide="scan-search"></i><span>Preview the assignment to see affected items and existing overrides.</span></div>';
        qs('[data-assignment-modal-title]').textContent = row ? 'Edit rule assignment' : 'Assign item storage rule';
        qs('[data-assignment-profile]').innerHTML = activeProfileOptions(row ? row.profile_id : '');
        if (row) {
            setFormValue(form, 'id', row.id);
            setFormValue(form, 'profile_id', row.profile_id);
            setFormValue(form, 'scope_type', row.scope_type);
            updateAssignmentScope(row.scope_id);
            setFormValue(form, 'scope_id', row.scope_id);
            setFormValue(form, 'include_descendants', row.include_descendants);
            setFormValue(form, 'assignment_state', row.assignment_state);
            setFormValue(form, 'priority', row.priority);
            setFormValue(form, 'effective_from', row.effective_from);
            setFormValue(form, 'effective_to', row.effective_to);
            setFormValue(form, 'notes', row.notes);
        } else {
            preset = preset || {};
            setFormValue(form, 'profile_id', preset.profile_id || '');
            setFormValue(form, 'scope_type', preset.scope_type || 'company');
            setFormValue(form, 'assignment_state', preset.assignment_state || 'provisional');
            setFormValue(form, 'priority', preset.priority || 100);
            updateAssignmentScope(preset.scope_id || 0);
        }
        openModal('assignment');
        icons();
    }

    function renderAssignmentPreview(data) {
        var host = qs('[data-assignment-preview]');
        if (!host) return;
        var summary = data.summary || {};
        var sample = data.sample_items || [];
        var existing = data.existing_assignment || {};
        host.innerHTML = '<div class="isp-preview-grid">' +
            '<div class="isp-preview-metric"><span>Scope items</span><strong>' + esc(summary.total_items || 0) + '</strong></div>' +
            '<div class="isp-preview-metric"><span>Eligible</span><strong>' + esc(summary.eligible_without_item_override || 0) + '</strong></div>' +
            '<div class="isp-preview-metric"><span>Item overrides</span><strong>' + esc(summary.item_override_count || 0) + '</strong></div>' +
            '<div class="isp-preview-metric"><span>Currently unassigned</span><strong>' + esc(summary.currently_unassigned_count || 0) + '</strong></div>' +
            '</div>' +
            (existing.id ? '<div class="isp-preview-note">This replaces the current scope assignment: ' + esc(existing.profile_name || existing.profile_code || 'Existing rule') + '.</div>' : '') +
            '<div class="isp-preview-note">' + esc(data.notice || '') + '</div>' +
            (sample.length ? '<div class="isp-sample-list">' + sample.map(function (item) {
                return '<div class="isp-sample-item"><span><strong>' + esc(item.item_name) + '</strong><br><span class="isp-muted">' + esc(item.sku || item.item_code) + '</span></span>' + chip(item.storage_profile_status || 'unassigned') + '</div>';
            }).join('') + '</div>' : '');
        icons();
    }

    function previewAssignment() {
        if (!canAssign || state.busy) return Promise.resolve();
        var form = qs('[data-assignment-form]');
        var payload = serializeForm(form);
        showFeedback('[data-assignment-feedback]', 'Calculating affected items…', '');
        return request(root.dataset.assignmentPreviewUrl, { method: 'POST', body: payload }).then(function (data) {
            renderAssignmentPreview(data);
            showFeedback('[data-assignment-feedback]', '', '');
            return data;
        }).catch(function (error) {
            showFeedback('[data-assignment-feedback]', error.message, 'error');
            throw error;
        });
    }

    function saveAssignment(event) {
        event.preventDefault();
        if (!canAssign || state.busy) return;
        var form = event.currentTarget;
        var payload = serializeForm(form);
        if (payload.assignment_state === 'confirmed' && !canConfirm) {
            showFeedback('[data-assignment-feedback]', 'Confirmation permission is required.', 'error');
            return;
        }
        setBusy(true);
        showFeedback('[data-assignment-feedback]', 'Saving assignment…', '');
        request(root.dataset.assignmentSaveUrl, { method: 'POST', body: payload }).then(function () {
            closeModal('assignment');
            toast('Item storage rule assignment saved.', 'success');
            return Promise.all([loadWorkspace(), loadAssignments(), loadCoverage(), loadProfiles()]);
        }).catch(function (error) {
            showFeedback('[data-assignment-feedback]', error.message, 'error');
        }).finally(function () {
            setBusy(false);
        });
    }

    function renderAssignments() {
        var host = qs('[data-assignment-list]');
        if (!host) return;
        if (!state.assignments.length) {
            host.innerHTML = emptyState('No active assignments', 'Assign an active item storage rule to a company, category, template, family or item.', 'git-branch');
            icons();
            return;
        }
        var rows = state.assignments.map(function (row) {
            var actions = '';
            if (canAssign) {
                actions = '<div class="isp-cell-actions"><button class="isp-link-btn" type="button" data-edit-assignment="' + row.id + '">Edit</button><button class="isp-link-btn" type="button" data-assignment-status="inactive" data-assignment-id="' + row.id + '">Deactivate</button></div>';
            }
            return '<tr>' +
                '<td><div class="isp-cell-stack"><strong>' + esc(row.profile_name) + '</strong><small>' + esc(row.profile_code) + '</small></div></td>' +
                '<td>' + chip(row.scope_type) + '</td>' +
                '<td><div class="isp-cell-stack"><strong>' + esc(row.scope_label) + '</strong><small>' + (bool(row.include_descendants) ? 'Includes child categories' : 'Exact scope') + '</small></div></td>' +
                '<td>' + chip(row.assignment_state) + '</td>' +
                '<td><div class="isp-cell-stack"><strong>' + esc(row.affected_item_count) + '</strong><small>stockable items in scope</small></div></td>' +
                '<td><div class="isp-cell-stack"><span>' + esc(row.effective_from || 'Immediate') + '</span><small>' + esc(row.effective_to ? 'Until ' + row.effective_to : 'No end date') + '</small></div></td>' +
                '<td>' + actions + '</td>' +
                '</tr>';
        }).join('');
        host.innerHTML = '<table class="isp-table"><thead><tr><th>Rule</th><th>Scope</th><th>Assigned to</th><th>Enforcement</th><th>Scope size</th><th>Effective period</th><th></th></tr></thead><tbody>' + rows + '</tbody></table>';
        icons();
    }

    function loadAssignments() {
        var host = qs('[data-assignment-list]');
        if (host) host.innerHTML = loadingState('Loading scoped assignments…');
        icons();
        var params = {
            search: (qs('[data-assignment-search]') || {}).value || '',
            scope_type: (qs('[data-assignment-scope-filter]') || {}).value || '',
            assignment_state: (qs('[data-assignment-state-filter]') || {}).value || '',
            status: 'active'
        };
        return request(queryUrl(root.dataset.assignmentsUrl, params)).then(function (data) {
            state.assignments = data.rows || [];
            renderAssignments();
        }).catch(function (error) {
            if (host) host.innerHTML = emptyState('Assignments could not be loaded', error.message, 'triangle-alert');
            toast(error.message, 'error');
            icons();
        });
    }

    function changeAssignmentStatus(id, status) {
        if (!canAssign || state.busy) return;
        setBusy(true);
        request(root.dataset.assignmentStatusUrl, { method: 'POST', body: { id: id, status: status } }).then(function () {
            toast('Assignment status updated.', 'success');
            return Promise.all([loadWorkspace(), loadAssignments(), loadCoverage(), loadProfiles()]);
        }).catch(function (error) {
            toast(error.message, 'error');
        }).finally(function () {
            setBusy(false);
        });
    }

    function sourceLabel(row) {
        if (!row.effective_profile_source) return 'No effective rule';
        if (row.effective_profile_source === 'item_override') return 'Item override';
        return nice(row.effective_profile_source);
    }

    function renderCoverage() {
        var host = qs('[data-coverage-list]');
        var paginationHost = qs('[data-coverage-pagination]');
        if (!host) return;
        if (!state.coverage.length) {
            host.innerHTML = emptyState('No matching items', 'Adjust the search or coverage-state filter.', 'package-search');
            if (paginationHost) paginationHost.innerHTML = '';
            icons();
            return;
        }
        var rows = state.coverage.map(function (row) {
            var requirements = [];
            if (bool(row.requires_secure_storage)) requirements.push('Secure');
            if (bool(row.requires_cold_storage)) requirements.push('Cold');
            if (bool(row.requires_hazardous_storage)) requirements.push('Hazardous');
            if (bool(row.requires_floor_space)) requirements.push('Floor');
            if (bool(row.requires_pallet)) requirements.push('Pallet');
            if (bool(row.lot_separation_required)) requirements.push('Lot separation');
            if (bool(row.serial_separation_required)) requirements.push('Serial separation');
            var profileDetail = row.effective_profile_code || '';
            if (row.assignment_state === 'provisional') {
                profileDetail += (profileDetail ? ' · ' : '') + 'Pending confirmation';
                if (row.operational_profile_name) {
                    profileDetail += ' · Current fallback: ' + row.operational_profile_name;
                } else {
                    profileDetail += ' · No confirmed fallback';
                }
            }
            var profile = row.effective_profile_name
                ? '<div class="isp-cell-stack"><strong>' + esc(row.effective_profile_name) + '</strong><small>' + esc(profileDetail) + '</small></div>'
                : '<span class="isp-muted">Flexible · no confirmed rule</span>';
            var actions = canOverride
                ? '<div class="isp-cell-actions"><button class="isp-link-btn" type="button" data-item-override="' + row.item_id + '">' + (row.storage_profile_status === 'item_override' ? 'Edit override' : 'Add override') + '</button></div>'
                : '';
            return '<tr>' +
                '<td><div class="isp-cell-stack"><strong>' + esc(row.item_name) + '</strong><small>' + esc(row.sku || row.item_code) + '</small></div></td>' +
                '<td><div class="isp-cell-stack"><span>' + esc(row.category_name || 'No category') + '</span><small>' + esc(row.family_name || row.template_name || '') + '</small></div></td>' +
                '<td>' + profile + '</td>' +
                '<td>' + chip(row.storage_profile_status || 'unassigned') + '</td>' +
                '<td><div class="isp-cell-stack"><span>' + esc(sourceLabel(row)) + '</span><small>' + esc(row.assignment_state ? nice(row.assignment_state) : '') + '</small></div></td>' +
                '<td>' + esc(requirements.join(', ') || 'No restrictive flags') + '</td>' +
                '<td>' + actions + '</td>' +
                '</tr>';
        }).join('');
        host.innerHTML = '<table class="isp-table"><thead><tr><th>Item</th><th>Classification</th><th>Effective rule</th><th>Coverage state</th><th>Source</th><th>Requirements</th><th></th></tr></thead><tbody>' + rows + '</tbody></table>';
        renderPagination(paginationHost, state.coveragePagination, 'coverage');
        icons();
    }

    function loadCoverage() {
        var host = qs('[data-coverage-list]');
        if (host) host.innerHTML = loadingState('Resolving effective item storage rules…');
        icons();
        var params = {
            search: (qs('[data-coverage-search]') || {}).value || '',
            storage_profile_status: (qs('[data-coverage-status-filter]') || {}).value || '',
            page: state.coveragePage,
            limit: 25
        };
        return request(queryUrl(root.dataset.coverageUrl, params)).then(function (data) {
            state.coverage = data.rows || [];
            state.coveragePagination = data.pagination || null;
            renderCoverage();
        }).catch(function (error) {
            if (host) host.innerHTML = emptyState('Coverage could not be loaded', error.message, 'triangle-alert');
            toast(error.message, 'error');
            icons();
        });
    }

    function openOverride(row) {
        var form = qs('[data-override-form]');
        if (!form) return;
        form.reset();
        setFormValue(form, 'stackable', 1);
        showFeedback('[data-override-feedback]', '', '');
        setFormValue(form, 'item_id', row.item_id);
        setFormValue(form, 'storage_mode', row.storage_mode || 'flexible');
        setFormValue(form, 'preferred_location_type', row.preferred_location_type || '');
        setFormValue(form, 'allowed_location_types', row.allowed_location_types || []);
        setFormValue(form, 'requires_secure_storage', row.requires_secure_storage);
        setFormValue(form, 'requires_cold_storage', row.requires_cold_storage);
        setFormValue(form, 'requires_hazardous_storage', row.requires_hazardous_storage);
        setFormValue(form, 'requires_floor_space', row.requires_floor_space);
        setFormValue(form, 'requires_pallet', row.requires_pallet);
        setFormValue(form, 'stackable', row.stackable);
        setFormValue(form, 'lot_separation_required', row.lot_separation_required);
        setFormValue(form, 'serial_separation_required', row.serial_separation_required);
        setFormValue(form, 'maximum_stack_height', row.maximum_stack_height);
        setFormValue(form, 'unit_weight', row.unit_weight);
        setFormValue(form, 'unit_volume', row.unit_volume);
        qs('[data-override-item]').textContent = row.item_name + ' · ' + (row.sku || row.item_code);
        var clearButton = qs('[data-action="clear-override"]');
        clearButton.hidden = row.storage_profile_status !== 'item_override';
        clearButton.dataset.itemId = row.item_id;
        openModal('override');
    }

    function saveOverride(event) {
        event.preventDefault();
        if (!canOverride || state.busy) return;
        var form = event.currentTarget;
        var payload = serializeForm(form);
        setBusy(true);
        showFeedback('[data-override-feedback]', 'Saving item override…', '');
        request(root.dataset.overrideSaveUrl, { method: 'POST', body: payload }).then(function () {
            closeModal('override');
            toast('Item storage override saved.', 'success');
            return Promise.all([loadWorkspace(), loadCoverage()]);
        }).catch(function (error) {
            showFeedback('[data-override-feedback]', error.message, 'error');
        }).finally(function () {
            setBusy(false);
        });
    }

    function clearOverride(itemId) {
        if (!canOverride || state.busy || !itemId) return;
        askConfirm(
            'Clear item-specific override',
            'The item will return to the normal rule resolution order. A confirmed inherited rule will apply when available; otherwise the item remains flexible.',
            function () {
                setBusy(true);
                request(root.dataset.overrideClearUrl, { method: 'POST', body: { item_id: itemId } }).then(function () {
                    closeModal('override');
                    toast('Item override cleared.', 'success');
                    return Promise.all([loadWorkspace(), loadCoverage()]);
                }).catch(function (error) {
                    showFeedback('[data-override-feedback]', error.message, 'error');
                }).finally(function () {
                    setBusy(false);
                });
            }
        );
    }

    function debounce(callback, delay) {
        var timer = null;
        return function () {
            var args = arguments;
            window.clearTimeout(timer);
            timer = window.setTimeout(function () { callback.apply(null, args); }, delay || 280);
        };
    }

    root.addEventListener('click', function (event) {
        var button = event.target.closest('button');
        if (!button || !root.contains(button)) return;

        if (button.dataset.tab) {
            setTab(button.dataset.tab);
            return;
        }
        if (button.dataset.goTab) {
            setTab(button.dataset.goTab);
            var panel = qs('[data-panel="' + button.dataset.goTab + '"]');
            if (panel) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            return;
        }
        if (button.dataset.closeModal !== undefined) {
            if (button.dataset.closeModal === 'confirm') state.confirmAction = null;
            closeModal(button.dataset.closeModal);
            return;
        }
        if (button.dataset.action === 'refresh') {
            Promise.all([loadWorkspace(), loadProfiles(), loadAssignments(), loadCoverage()]).then(function () {
                toast('Item Storage Rules workspace refreshed.', 'success');
            });
            return;
        }
        if (button.dataset.action === 'company-default') {
            setTab('assignments');
            openAssignment(null, { scope_type: 'company', scope_id: 0, assignment_state: canConfirm ? 'confirmed' : 'provisional', priority: 100 });
            return;
        }
        if (button.dataset.action === 'run-confirm') {
            var action = state.confirmAction;
            state.confirmAction = null;
            closeModal('confirm');
            if (typeof action === 'function') action();
            return;
        }
        if (button.dataset.action === 'recommended') {
            createRecommended();
            return;
        }
        if (button.dataset.action === 'add-profile') {
            openProfile(null);
            return;
        }
        if (button.dataset.editProfile) {
            var profile = state.profiles.find(function (row) { return String(row.id) === String(button.dataset.editProfile); });
            if (profile) openProfile(profile);
            return;
        }
        if (button.dataset.profileStatus) {
            changeProfileStatus(button.dataset.profileId, button.dataset.profileStatus);
            return;
        }
        if (button.dataset.action === 'add-assignment') {
            openAssignment(null);
            return;
        }
        if (button.dataset.editAssignment) {
            var assignment = state.assignments.find(function (row) { return String(row.id) === String(button.dataset.editAssignment); });
            if (assignment) openAssignment(assignment);
            return;
        }
        if (button.dataset.assignmentStatus) {
            changeAssignmentStatus(button.dataset.assignmentId, button.dataset.assignmentStatus);
            return;
        }
        if (button.dataset.action === 'preview-assignment') {
            previewAssignment();
            return;
        }
        if (button.dataset.itemOverride) {
            var item = state.coverage.find(function (row) { return String(row.item_id) === String(button.dataset.itemOverride); });
            if (item) openOverride(item);
            return;
        }
        if (button.dataset.action === 'clear-override') {
            clearOverride(button.dataset.itemId);
            return;
        }
        if (button.dataset.pageType) {
            var direction = button.dataset.pageDirection === 'next' ? 1 : -1;
            if (button.dataset.pageType === 'profile') {
                state.profilePage = Math.max(1, state.profilePage + direction);
                loadProfiles();
            } else {
                state.coveragePage = Math.max(1, state.coveragePage + direction);
                loadCoverage();
            }
        }
    });

    qsa('.isp-backdrop').forEach(function (backdrop) {
        backdrop.addEventListener('click', function (event) {
            if (event.target === backdrop) {
                closeModal(backdrop.dataset.modal);
            }
        });
    });

    var profileForm = qs('[data-profile-form]');
    if (profileForm) profileForm.addEventListener('submit', saveProfile);
    var assignmentForm = qs('[data-assignment-form]');
    if (assignmentForm) assignmentForm.addEventListener('submit', saveAssignment);
    var overrideForm = qs('[data-override-form]');
    if (overrideForm) overrideForm.addEventListener('submit', saveOverride);

    var assignmentScope = qs('[data-assignment-scope]');
    if (assignmentScope) assignmentScope.addEventListener('change', function () { updateAssignmentScope(''); });

    var profileSearch = qs('[data-profile-search]');
    if (profileSearch) profileSearch.addEventListener('input', debounce(function () { state.profilePage = 1; loadProfiles(); }, 300));
    var profileStatus = qs('[data-profile-status-filter]');
    if (profileStatus) profileStatus.addEventListener('change', function () { state.profilePage = 1; loadProfiles(); });
    var assignmentSearch = qs('[data-assignment-search]');
    if (assignmentSearch) assignmentSearch.addEventListener('input', debounce(loadAssignments, 300));
    var assignmentScopeFilter = qs('[data-assignment-scope-filter]');
    if (assignmentScopeFilter) assignmentScopeFilter.addEventListener('change', loadAssignments);
    var assignmentStateFilter = qs('[data-assignment-state-filter]');
    if (assignmentStateFilter) assignmentStateFilter.addEventListener('change', loadAssignments);
    var coverageSearch = qs('[data-coverage-search]');
    if (coverageSearch) coverageSearch.addEventListener('input', debounce(function () { state.coveragePage = 1; loadCoverage(); }, 300));
    var coverageStatus = qs('[data-coverage-status-filter]');
    if (coverageStatus) coverageStatus.addEventListener('change', function () { state.coveragePage = 1; loadCoverage(); });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            qsa('.isp-backdrop.is-open').forEach(function (modal) {
                closeModal(modal.dataset.modal);
            });
        }
    });

    Promise.resolve()
        .then(loadWorkspace)
        .then(loadProfiles)
        .catch(function () {})
        .finally(function () { icons(); });
}());

</script>
