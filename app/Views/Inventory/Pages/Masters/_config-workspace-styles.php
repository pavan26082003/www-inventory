<?php
/**
 * Internal page CSS shared by the configurable Item Master views.
 * Rendered inside each AJAX-loaded page so it cannot be missed by a stale global CSS cache.
 */
?>
<style>
/* --------------------------------------------------------------------------
   Configurable Item Masters workspace
   Shared by Items, Attributes, Templates and Product Families.
   -------------------------------------------------------------------------- */
.inv-config-page,
.inv-config-page * {
    box-sizing: border-box;
}

.inv-config-page {
    width: 100%;
    max-width: 100%;
    overflow-x: hidden;
    font-family: var(--inv-font);
    min-width: 0;
    color: var(--inv-text);
}

.inv-config-hero {
    width: 100%;
    min-width: 0;
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 16px;
    align-items: start;
    padding: 16px;
    margin-bottom: 14px;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-md);
    background:
        radial-gradient(circle at 4% 0%, var(--inv-violet-soft), transparent 30%),
        radial-gradient(circle at 96% 12%, var(--inv-emerald-soft), transparent 28%),
        var(--inv-surface);
    box-shadow: var(--inv-shadow-sm);
}

.inv-config-kicker,
.inv-config-chip,
.inv-config-badge {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    border-radius: var(--inv-radius-xs);
    font-size: 12px;
    font-weight: 600;
}

.inv-config-kicker {
    min-height: 26px;
    padding: 5px 9px;
    margin-bottom: 10px;
    border: 1px solid var(--inv-border);
    background: var(--inv-surface);
    color: var(--inv-text-soft);
}

.inv-config-hero h1 {
    margin: 0;
    color: var(--inv-text);
    font-size: 20px;
    line-height: 1.12;
    letter-spacing: -0.03em;
    font-weight: 600;
}

.inv-config-hero p {
    max-width: 820px;
    margin: 7px 0 0;
    color: var(--inv-muted);
    font-size: 13px;
    line-height: 1.55;
    font-weight: 500;
}

.inv-config-actions,
.inv-config-row-actions,
.inv-config-inline,
.inv-config-chip-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
}

.inv-config-actions {
    justify-content: flex-end;
}

.inv-config-btn,
.inv-config-icon-btn {
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-sm);
    background: var(--inv-surface);
    color: var(--inv-text);
    box-shadow: var(--inv-shadow-sm);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    font-size: 13px;
    font-weight: 600;
    line-height: 1;
}

.inv-config-btn {
    min-height: 38px;
    padding: 9px 12px;
}

.inv-config-icon-btn {
    width: 34px;
    height: 34px;
    padding: 0;
}

.inv-config-btn:hover,
.inv-config-icon-btn:hover {
    border-color: var(--inv-border-strong);
    background: var(--inv-surface-soft);
}

.inv-config-btn.primary {
    border-color: var(--inv-primary);
    background: var(--inv-primary);
    color: var(--inv-surface);
}

html[data-theme="dark"] .inv-config-btn.primary {
    color: var(--inv-bg);
}

.inv-config-btn.danger {
    color: var(--inv-red);
}

.inv-config-btn:disabled,
.inv-config-icon-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.inv-config-summary {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 14px;
}

.inv-config-stat {
    min-width: 0;
    padding: 12px 14px;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-md);
    background: var(--inv-surface);
    box-shadow: var(--inv-shadow-sm);
}

.inv-config-stat span {
    display: block;
    color: var(--inv-muted);
    font-size: 12px;
    font-weight: 600;
}

.inv-config-stat strong {
    display: block;
    margin-top: 5px;
    color: var(--inv-text);
    font-size: 20px;
    line-height: 1;
    font-weight: 600;
}

.inv-config-workbench {
    --inv-master-panel-height: clamp(620px, calc(100dvh - 180px), 860px);
    display: grid;
    grid-template-columns: minmax(330px, 0.82fr) minmax(0, 1.38fr);
    gap: 12px;
    align-items: stretch;
    min-width: 0;
}

.inv-config-panel {
    min-width: 0;
    height: var(--inv-master-panel-height);
    min-height: 620px;
    max-height: 860px;
    display: flex;
    flex-direction: column;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-md);
    background: var(--inv-surface);
    box-shadow: var(--inv-shadow-sm);
    overflow: hidden;
}

.inv-config-panel-head {
    min-height: 54px;
    padding: 11px 14px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    border-bottom: 1px solid var(--inv-border);
}

.inv-config-panel-title {
    min-width: 0;
}

.inv-config-panel-title h2,
.inv-config-section-title h3 {
    margin: 0;
    color: var(--inv-text);
    font-size: 14px;
    font-weight: 600;
}

.inv-config-panel-title p,
.inv-config-section-title p {
    margin: 3px 0 0;
    color: var(--inv-muted);
    font-size: 12px;
    line-height: 1.45;
}

.inv-config-toolbar {
    padding: 10px 14px;
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
    border-bottom: 1px solid var(--inv-border);
    background: var(--inv-surface-soft);
}

/* Search always owns the complete first row. Remaining filters share the
   second row so narrow master panels never clip the last select. */
.inv-config-toolbar.filter-toolbar [data-search],
.inv-config-toolbar.filter-toolbar .filter-search {
    grid-column: 1 / -1;
}

.inv-config-toolbar.filter-toolbar .filter-wide {
    grid-column: 1 / -1;
}

.inv-config-toolbar.filter-toolbar > * {
    min-width: 0;
}

.inv-config-input,
.inv-config-select,
.inv-config-textarea {
    width: 100%;
    min-width: 0;
    border: 1px solid var(--inv-control-border);
    border-radius: var(--inv-radius-sm);
    background: var(--inv-surface);
    color: var(--inv-text);
    font: inherit;
    font-size: 13px;
}

.inv-config-input,
.inv-config-select {
    min-height: 36px;
    padding: 7px 10px;
}

.inv-config-textarea {
    min-height: 88px;
    padding: 9px 10px;
    resize: vertical;
}

.inv-config-input:focus,
.inv-config-select:focus,
.inv-config-textarea:focus {
    outline: 2px solid var(--inv-blue-soft);
    border-color: var(--inv-blue);
}

.inv-config-list {
    flex: 1 1 auto;
    min-height: 0;
    max-height: none;
    overflow: auto;
}

.inv-config-list-row {
    width: 100%;
    cursor: pointer;
    min-width: 0;
    padding: 11px 14px;
    display: grid;
    grid-template-columns: 36px minmax(0, 1fr) auto;
    gap: 10px;
    align-items: center;
    border: 0;
    border-bottom: 1px solid var(--inv-border);
    background: transparent;
    color: inherit;
    text-align: left;
}

.inv-config-list-row:hover,
.inv-config-list-row.is-active {
    background: var(--inv-primary-soft);
}

.inv-config-list-icon {
    width: 36px;
    height: 36px;
    border-radius: var(--inv-radius-md);
    display: grid;
    place-items: center;
    background: var(--inv-violet-soft);
    color: var(--inv-violet);
}

.inv-config-list-icon.green { background: var(--inv-emerald-soft); color: var(--inv-emerald); }
.inv-config-list-icon.blue { background: var(--inv-blue-soft); color: var(--inv-blue); }
.inv-config-list-icon.amber { background: var(--inv-amber-soft); color: var(--inv-amber); }

.inv-config-list-copy {
    min-width: 0;
}

.inv-config-list-copy strong {
    display: block;
    overflow: hidden;
    color: var(--inv-text);
    font-size: 13px;
    font-weight: 600;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.inv-config-list-copy small {
    display: block;
    margin-top: 3px;
    overflow: hidden;
    color: var(--inv-muted);
    font-size: 12px;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.inv-config-badge,
.inv-config-chip {
    min-height: 23px;
    padding: 3px 7px;
    border: 1px solid transparent;
    background: var(--inv-slate-soft);
    color: var(--inv-slate);
}

.inv-config-badge.active,
.inv-config-chip.green { background: var(--inv-emerald-soft); color: var(--inv-emerald); }
.inv-config-badge.inactive { background: var(--inv-slate-soft); color: var(--inv-slate); }
.inv-config-chip.blue { background: var(--inv-blue-soft); color: var(--inv-blue); }
.inv-config-chip.violet { background: var(--inv-violet-soft); color: var(--inv-violet); }
.inv-config-chip.amber { background: var(--inv-amber-soft); color: var(--inv-amber); }
.inv-config-chip.red { background: var(--inv-red-soft); color: var(--inv-red); }

.inv-config-editor {
    flex: 1 1 auto;
    min-height: 0;
    max-height: none;
    overflow: auto;
    padding: 14px;
}

.inv-config-section {
    margin-bottom: 12px;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-md);
    background: var(--inv-surface);
    overflow: hidden;
}

.inv-config-section:last-child {
    margin-bottom: 0;
}

.inv-config-section-title {
    padding: 10px 12px;
    border-bottom: 1px solid var(--inv-border);
    background: var(--inv-surface-soft);
}

.inv-config-section-body {
    padding: 12px;
}

.inv-config-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}

.inv-config-grid.cols-3 {
    grid-template-columns: repeat(3, minmax(0, 1fr));
}

.inv-config-field {
    min-width: 0;
}

.inv-config-field.full {
    grid-column: 1 / -1;
}

.inv-config-field label {
    display: block;
    margin-bottom: 5px;
    color: var(--inv-text-soft);
    font-size: 12px;
    font-weight: 600;
}

.inv-config-field .hint {
    display: block;
    margin-top: 5px;
    color: var(--inv-muted);
    font-size: 11px;
    line-height: 1.4;
}

.inv-config-check-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 8px;
}

.inv-config-check {
    min-height: 40px;
    padding: 8px 9px;
    display: flex;
    align-items: center;
    gap: 8px;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-sm);
    background: var(--inv-surface-soft);
    color: var(--inv-text-soft);
    font-size: 12px;
    font-weight: 600;
}

.inv-config-check input {
    width: 16px;
    height: 16px;
    margin: 0;
}

.inv-config-table-wrap {
    width: 100%;
    overflow-x: auto;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-md);
}

.inv-config-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 720px;
}

.inv-config-table th,
.inv-config-table td {
    padding: 9px 10px;
    border-bottom: 1px solid var(--inv-border);
    color: var(--inv-text-soft);
    font-size: 12px;
    text-align: left;
    vertical-align: middle;
}

.inv-config-table th {
    background: var(--inv-surface-soft);
    color: var(--inv-muted);
    font-weight: 600;
}

.inv-config-table tr:last-child td {
    border-bottom: 0;
}

.inv-config-option-row,
.inv-config-mapping-row,
.inv-config-uom-row {
    display: grid;
    gap: 8px;
    align-items: end;
    margin-bottom: 8px;
}

.inv-config-option-row {
    grid-template-columns: minmax(100px, 0.7fr) minmax(150px, 1fr) minmax(150px, 1fr) 70px 34px;
}

.inv-config-mapping-row {
    grid-template-columns: minmax(170px, 1.2fr) repeat(4, minmax(82px, 0.5fr)) minmax(130px, 0.8fr) 34px;
}

.inv-config-uom-row {
    grid-template-columns: minmax(120px, 1fr) minmax(100px, 0.75fr) minmax(90px, 0.6fr) minmax(140px, 1fr) 34px;
}

.inv-config-empty {
    padding: 32px 18px;
    color: var(--inv-muted);
    font-size: 13px;
    text-align: center;
}

.inv-config-empty > div {
    max-width: 290px;
}
.inv-config-empty svg {
    width: 38px;
    height: 38px;
    margin: 0 auto 10px;
    color: var(--inv-primary);
}
.inv-config-empty strong {
    display: block;
    color: var(--inv-text);
    font-size: 13px;
    font-weight: 600;
}
.inv-config-empty span {
    display: block;
    margin-top: 5px;
    color: var(--inv-muted);
    font-size: 11.5px;
    line-height: 1.45;
}

.inv-config-callout {
    padding: 10px 11px;
    margin-bottom: 10px;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-sm);
    background: var(--inv-blue-soft);
    color: var(--inv-text-soft);
    font-size: 12px;
    line-height: 1.5;
}


.inv-config-upload-zone {
    display: grid;
    grid-template-columns: 42px minmax(0, 1fr) auto;
    gap: 12px;
    align-items: center;
    min-height: 84px;
    padding: 14px;
    border: 1px dashed var(--inv-border-strong);
    border-radius: var(--inv-radius-md);
    background: var(--inv-surface-soft);
}
.inv-config-upload-icon {
    width: 42px;
    height: 42px;
    display: grid;
    place-items: center;
    border-radius: var(--inv-radius-md);
    background: var(--inv-primary-soft);
    color: var(--inv-primary);
}
.inv-config-upload-icon svg { width: 20px; height: 20px; }
.inv-config-upload-copy strong { display:block; color:var(--inv-text); font-size:13px; font-weight:600; }
.inv-config-upload-copy span { display:block; margin-top:4px; color:var(--inv-muted); font-size:11.5px; line-height:1.45; }
.inv-config-file-input {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    white-space: nowrap;
    border: 0;
    opacity: 0;
}
.inv-config-upload-file { display:block; margin-top:8px; color:var(--inv-muted); font-size:11.5px; word-break:break-word; }

.inv-config-mini-stats {
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:8px;
    margin-bottom:12px;
}
.inv-config-mini-stat {
    padding:10px 11px;
    border:1px solid var(--inv-border);
    border-radius:var(--inv-radius-md);
    background:var(--inv-surface-soft);
}
.inv-config-mini-stat span { display:block; color:var(--inv-muted); font-size:11.5px; font-weight:600; }
.inv-config-mini-stat strong { display:block; margin-top:5px; color:var(--inv-text); font-size:18px; font-weight:600; }

.inv-config-step-note {
    display:flex;
    gap:9px;
    align-items:flex-start;
    padding:10px 11px;
    border:1px solid var(--inv-border);
    border-radius:var(--inv-radius-sm);
    background:var(--inv-surface-soft);
    color:var(--inv-text-soft);
    font-size:12px;
    line-height:1.45;
}
.inv-config-step-note svg { width:16px; height:16px; flex:0 0 auto; margin-top:1px; color:var(--inv-primary); }
.inv-config-step-note.warning { background:var(--inv-amber-soft); color:var(--inv-amber); border-color:transparent; }

.inv-config-unit-meta {
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:8px;
    margin-top:10px;
}
.inv-config-unit-meta div {
    padding:9px;
    border:1px solid var(--inv-border);
    border-radius:var(--inv-radius-sm);
    background:var(--inv-surface-soft);
}
.inv-config-unit-meta span { display:block; color:var(--inv-muted); font-size:10.5px; font-weight:600; text-transform:uppercase; letter-spacing:.03em; }
.inv-config-unit-meta strong { display:block; margin-top:4px; color:var(--inv-text); font-size:12px; font-weight:600; }

.inv-config-import-map-row {
    display:grid;
    grid-template-columns:minmax(0, .9fr) minmax(0, 1.1fr);
    gap:8px;
    align-items:end;
    padding:9px;
    margin-bottom:8px;
    border:1px solid var(--inv-border);
    border-radius:var(--inv-radius-sm);
    background:var(--inv-surface-soft);
}
.inv-config-import-map-row:last-child { margin-bottom:0; }
.inv-config-import-map-row .inv-config-field label { font-size:10.5px; text-transform:uppercase; letter-spacing:.03em; }
.inv-config-preview-area { min-height:100%; }
.inv-config-preview-area > .inv-config-empty { min-height:360px; display:grid; place-items:center; }
.inv-config-file-meta { display:flex; flex-wrap:wrap; gap:7px; margin-top:9px; }

.inv-config-toast {
    position: fixed;
    right: 20px;
    bottom: 20px;
    z-index: 90;
    display: none;
    min-width: 240px;
    max-width: 420px;
    padding: 11px 12px;
    border: 1px solid var(--inv-border);
    border-radius: var(--inv-radius-md);
    background: var(--inv-surface);
    color: var(--inv-text);
    box-shadow: var(--inv-shadow-md);
    font-size: 13px;
    font-weight: 600;
}

.inv-config-toast.show {
    display: block;
}

.inv-config-toast.error {
    border-color: var(--inv-red);
    color: var(--inv-red);
}


.inv-config-chip-row.is-spaced { margin-top: 10px; }
.inv-config-toolbar.items-toolbar { grid-template-columns: repeat(3, minmax(0, 1fr)); }
.inv-config-toolbar.items-toolbar [data-search] { grid-column: 1 / -1; }
.inv-config-toolbar.items-toolbar .inv-config-select { min-width: 0; }
.inv-config-toolbar.items-toolbar select { text-overflow: ellipsis; }
.inv-config-list-copy .inv-config-subline { display: block; margin-top: 3px; color: var(--inv-muted); font-size: 12px; }
.inv-config-list-copy .inv-config-variant-line { color: var(--inv-violet); }
.inv-config-list-side { text-align: right; }
.inv-config-list-side small { display: block; margin-top: 5px; color: var(--inv-muted); font-size: 11px; }
.inv-config-check small { display: block; margin-top: 2px; color: var(--inv-muted); font-weight: 500; }
.inv-config-section-body > .inv-config-check-grid { margin-top: 10px; }
.inv-config-variant-preview { margin-top: 10px; }
.inv-config-pack-barcode { margin-top: 6px; }
.inv-config-panel-head { background: var(--inv-surface); }
.inv-config-list-row.is-active {
    background: var(--inv-primary-soft);
    box-shadow: none;
}
.inv-config-list-row:focus-visible { outline: 2px solid var(--inv-primary); outline-offset: -2px; }
.inv-config-btn svg, .inv-config-kicker svg, .inv-config-chip svg, .inv-config-list-icon svg { width: 16px; height: 16px; display: block; }


.inv-config-list > .inv-config-empty,
.inv-config-editor > .inv-config-empty {
    min-height: 100%;
    display: grid;
    place-items: center;
}

.inv-config-panel-head {
    flex: 0 0 auto;
}

.inv-config-toolbar {
    flex: 0 0 auto;
}

/* Slim, theme-aware internal scrollbars for every configurable master page. */
.inv-config-list,
.inv-config-editor,
.inv-config-table-wrap,
.inv-config-toolbar,
.inv-config-page {
    scrollbar-width: thin;
    scrollbar-color: color-mix(in srgb, var(--inv-muted) 48%, transparent) transparent;
}
.inv-config-list::-webkit-scrollbar,
.inv-config-editor::-webkit-scrollbar,
.inv-config-table-wrap::-webkit-scrollbar,
.inv-config-toolbar::-webkit-scrollbar,
.inv-config-page::-webkit-scrollbar {
    width: 6px;
    height: 6px;
}
.inv-config-list::-webkit-scrollbar-track,
.inv-config-editor::-webkit-scrollbar-track,
.inv-config-table-wrap::-webkit-scrollbar-track,
.inv-config-toolbar::-webkit-scrollbar-track,
.inv-config-page::-webkit-scrollbar-track {
    background: transparent;
}
.inv-config-list::-webkit-scrollbar-thumb,
.inv-config-editor::-webkit-scrollbar-thumb,
.inv-config-table-wrap::-webkit-scrollbar-thumb,
.inv-config-toolbar::-webkit-scrollbar-thumb,
.inv-config-page::-webkit-scrollbar-thumb {
    min-height: 34px;
    border: 1px solid transparent;
    border-radius: 8px;
    background: color-mix(in srgb, var(--inv-muted) 48%, transparent);
    background-clip: padding-box;
}
.inv-config-list::-webkit-scrollbar-thumb:hover,
.inv-config-editor::-webkit-scrollbar-thumb:hover,
.inv-config-table-wrap::-webkit-scrollbar-thumb:hover,
.inv-config-toolbar::-webkit-scrollbar-thumb:hover,
.inv-config-page::-webkit-scrollbar-thumb:hover {
    background: color-mix(in srgb, var(--inv-primary) 62%, var(--inv-muted));
    background-clip: padding-box;
}

@media (max-width: 1180px) {
   .inv-config-workbench {
        grid-template-columns: minmax(0, 1fr);
    }
    .inv-config-panel {
        height: clamp(580px, calc(100dvh - 150px), 780px);
        min-height: 580px;
        max-height: 780px;
    }
    .inv-config-list,
    .inv-config-editor {
        max-height: none;
    }
}

@media (max-width: 920px) {
    .inv-config-toolbar.items-toolbar { grid-template-columns: 1fr 1fr; }
    .inv-config-toolbar.items-toolbar [data-search] { grid-column: 1 / -1; }
    .inv-config-toolbar.items-toolbar [data-status-filter] { grid-column: 1 / -1; }
}

@media (max-width: 760px) {
    .inv-config-hero {
        grid-template-columns: minmax(0, 1fr);
    }
    .inv-config-actions {
        justify-content: flex-start;
    }
    .inv-config-summary {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .inv-config-toolbar,
    .inv-config-grid,
    .inv-config-grid.cols-3,
    .inv-config-check-grid {
        grid-template-columns: minmax(0, 1fr);
    }
    .inv-config-upload-zone {
        grid-template-columns: 42px minmax(0, 1fr);
    }
    .inv-config-upload-zone .inv-config-btn {
        grid-column: 1 / -1;
        width: 100%;
    }
    .inv-config-mini-stats,
    .inv-config-unit-meta {
        grid-template-columns: minmax(0, 1fr);
    }
    .inv-config-import-map-row { grid-template-columns:minmax(0,1fr); }
    .inv-config-option-row,
    .inv-config-mapping-row,
    .inv-config-uom-row {
        grid-template-columns: minmax(0, 1fr);
        padding: 10px;
        border: 1px solid var(--inv-border);
        border-radius: var(--inv-radius-sm);
    }
}

/* HRMS directory pattern: flat header, icon tile, summary cards, quiet controls. */
.inv-config-page {
    display: grid;
    gap: 16px;
}

.inv-config-hero {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    margin: 0;
    padding: 2px 2px 0;
    border: 0;
    border-radius: 0;
    background: transparent;
    box-shadow: none;
}

.inv-config-hero > div:first-child {
    display: grid;
    grid-template-columns: 38px minmax(0, 1fr);
    column-gap: 12px;
    row-gap: 2px;
    align-items: start;
    min-width: 0;
}

.inv-config-hero .inv-config-kicker {
    display: contents;
    min-height: 0;
    margin: 0;
    padding: 0;
    border: 0;
    background: transparent;
    color: var(--inv-muted);
    font-size: 11px;
    font-weight: 600;
    letter-spacing: .08em;
    text-transform: uppercase;
}

.inv-config-hero .inv-config-kicker svg {
    grid-column: 1;
    grid-row: 1 / span 3;
    width: 38px;
    height: 38px;
    padding: 10px;
    border: 1px solid var(--inv-border);
    border-radius: 8px;
    background: var(--inv-primary-soft);
    color: var(--inv-primary);
}

.inv-config-hero h1 {
    grid-column: 2;
    grid-row: 2;
    margin: 0;
    font-size: 21px;
    line-height: 1.2;
    font-weight: 600;
    letter-spacing: -0.02em;
}

.inv-config-hero p {
    grid-column: 2;
    grid-row: 3;
    margin: 4px 0 0;
    font-size: 13px;
}

.inv-config-actions {
    padding-top: 4px;
}

.inv-config-btn {
    min-height: 36px;
    padding: 0 12px;
    border-color: var(--inv-control-border);
    box-shadow: none;
    font-size: 13px;
    font-weight: 600;
}

.inv-config-btn:hover,
.inv-config-icon-btn:hover {
    background: var(--inv-surface-soft);
    transform: none;
}

.inv-config-btn.primary {
    color: var(--inv-on-primary);
}

.inv-config-summary {
    gap: 12px;
    margin: 0;
}

.inv-config-stat {
    padding: 14px 16px;
}

.inv-config-stat span {
    font-size: 11px;
    font-weight: 600;
    letter-spacing: .06em;
    text-transform: uppercase;
}

.inv-config-stat strong {
    margin-top: 8px;
    font-size: 22px;
    letter-spacing: -0.03em;
}

.inv-config-panel,
.inv-config-workbench {
    box-shadow: var(--inv-shadow-sm);
}

@media (max-width: 760px) {
    .inv-config-hero > div:first-child {
        grid-template-columns: 38px minmax(0, 1fr);
    }
}
</style>
