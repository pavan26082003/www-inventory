/* ——— Full-bleed content frame + table / filter fit ——— */
body.cc-standalone .cc-content-container {
    width: 100% !important;
    max-width: none !important;
    margin: 0 !important;
    padding: 0 20px 16px;
    box-sizing: border-box;
}

body.cc-standalone .cc-surface-body > .cc-content-container,
body.cc-standalone .cc-panel,
body.cc-standalone .cc-panel .table-responsive,
body.cc-standalone .cc-panel .cc-table {
    width: 100% !important;
    max-width: 100% !important;
}

body.cc-standalone .cc-topbar {
    width: 100%;
    max-width: none;
    margin: 0;
    padding: 8px 20px;
    box-sizing: border-box;
    display: flex;
    align-items: center;
    justify-content: space-between;
    min-height: 48px;
}

body.cc-standalone .cc-topbar-tools {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
    flex-wrap: wrap;
    margin-left: auto;
}

body.cc-standalone .cc-surface-body {
    width: 100%;
    max-width: 100%;
    overflow-x: clip;
}

body.cc-standalone .cc-panel,
body.cc-standalone .cc-panel-body,
body.cc-standalone .table-responsive,
body.cc-standalone .cc-filter-bar,
body.cc-standalone .cc-kpi-strip,
body.cc-standalone .cc-grid-2 {
    max-width: 100%;
    min-width: 0;
}

body.cc-standalone .table-responsive {
    width: 100%;
    overflow-x: auto;
    overflow-y: visible;
    -webkit-overflow-scrolling: touch;
}

body.cc-standalone .cc-table {
    width: 100% !important;
    max-width: 100%;
    table-layout: auto !important;
    border-collapse: collapse;
}

body.cc-standalone .cc-table th,
body.cc-standalone .cc-table td {
    vertical-align: middle !important;
    box-sizing: border-box;
    line-height: 1.25;
    padding: 8px 10px !important;
}

/* Desktop only: Access rows must stay real table rows — never flex/grid cards */
@media (min-width: 769px) {
    body.cc-standalone .cc-table tbody tr,
    body.cc-standalone .cc-table tbody tr.cc-row-open,
    body.cc-standalone .cc-table tbody tr.cc-brand-open-row,
    body.cc-standalone .cc-table tbody tr.cc-access-row {
        display: table-row !important;
        width: auto !important;
        max-width: none !important;
        margin: 0 !important;
        padding: 0 !important;
        border: 0 !important;
        border-radius: 0 !important;
        background: transparent !important;
        box-shadow: none !important;
    }

    body.cc-standalone .cc-table thead tr {
        display: table-row !important;
    }

    body.cc-standalone .cc-table th,
    body.cc-standalone .cc-table td {
        display: table-cell !important;
    }
}

body.cc-standalone .cc-table tbody tr:last-child td {
    border-bottom: 0;
}

body.cc-standalone .cc-brand-avatar {
    width: 28px !important;
    height: 28px !important;
    border-radius: 7px;
}

body.cc-standalone .cc-surface .cc-kpi-strip {
    gap: 10px;
    padding-bottom: 12px;
}

body.cc-standalone .cc-panel-head {
    padding: 14px 16px !important;
    min-height: 0 !important;
}

body.cc-standalone .cc-filter-bar {
    padding: 12px 16px !important;
}

body.cc-standalone .cc-table .cc-col-actions,
body.cc-standalone .cc-table th.cc-col-actions,
body.cc-standalone .cc-table td.cc-col-actions {
    width: 1%;
    white-space: nowrap !important;
    text-align: right;
    padding-right: 12px !important;
}

body.cc-standalone .cc-table td.cc-col-actions .cc-action-row {
    display: inline-flex;
    justify-content: flex-end;
    width: 100%;
}

body.cc-standalone .cc-table td.cc-col-actions .cc-btn,
body.cc-standalone .cc-table td.cc-col-actions a.cc-btn {
    min-height: 28px;
    height: 28px;
    padding: 0 10px;
    font-size: 0.75rem;
    box-shadow: none;
}

body.cc-standalone .cc-table .cc-col-logo,
body.cc-standalone .cc-table th.cc-col-logo,
body.cc-standalone .cc-table td.cc-col-logo {
    width: 44px;
    text-align: center;
}

body.cc-standalone .cc-table .cc-col-num,
body.cc-standalone .cc-table th.cc-col-num,
body.cc-standalone .cc-table td.cc-col-num {
    width: 4.25rem;
    text-align: right;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
}

body.cc-standalone .cc-table .cc-col-status {
    width: 6.5rem;
    white-space: nowrap;
}

body.cc-standalone .cc-table .cc-col-date {
    width: 7.5rem;
    white-space: nowrap;
    color: var(--cc-muted);
}

body.cc-standalone .cc-table .cc-brand-cell {
    display: flex;
    flex-direction: column;
    gap: 1px;
    min-width: 0;
    max-width: 100%;
}

body.cc-standalone .cc-table .cc-brand-cell strong,
body.cc-standalone .cc-table .cc-brand-cell span {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    max-width: 18rem;
}

body.cc-standalone .cc-table .cc-chip-row {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    align-items: center;
    max-width: 100%;
}

body.cc-standalone .cc-action-row {
    display: inline-flex !important;
    flex-direction: row !important;
    flex-wrap: nowrap !important;
    gap: 6px;
    align-items: center;
    justify-content: flex-end;
    white-space: nowrap;
}

body.cc-standalone .cc-filter-row {
    display: flex !important;
    flex-wrap: wrap;
    max-width: 100%;
    align-items: center;
    gap: 10px 12px;
}

body.cc-standalone .cc-filter-grid {
    display: flex !important;
    flex-wrap: wrap;
    max-width: 100%;
    align-items: flex-end;
    gap: 10px 12px;
}

body.cc-standalone .cc-filter-grid > .cc-field {
    flex: 0 1 148px;
}

body.cc-standalone .cc-filter-grid > .cc-field-grow {
    flex: 1 1 200px;
    max-width: 360px;
}

body.cc-standalone .cc-filter-actions {
    display: inline-flex !important;
    flex-direction: row !important;
    flex-wrap: nowrap !important;
    align-items: center;
    gap: 8px;
    margin-left: auto;
    padding-bottom: 0;
    align-self: flex-end;
}

body.cc-standalone .cc-filter-actions .cc-btn {
    height: var(--cc-control-h);
    min-height: var(--cc-control-h);
    padding-left: 14px;
    padding-right: 14px;
}

body.cc-standalone .cc-filter-row > .cc-btn,
body.cc-standalone .cc-filter-row > a.cc-btn {
    height: var(--cc-control-h);
    min-height: var(--cc-control-h);
}


body.cc-standalone .cc-kpi-strip {
    width: 100%;
    margin: 0 0 16px;
}

body.cc-standalone .cc-panel > .cc-muted-note,
body.cc-standalone p.cc-muted-note {
    margin: 0 14px 12px !important;
}

body.cc-standalone .cc-table .cc-muted-note {
    margin: 0 !important;
    display: inline;
    color: var(--cc-muted);
    font-size: 0.8rem;
}

body.cc-standalone .cc-panel-filters {
    border-top: 1px solid var(--cc-border);
    border-bottom: 1px solid var(--cc-border);
}

body.cc-standalone .cc-grid-2 {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
    width: 100%;
}

@media (min-width: 1200px) {
    body.cc-standalone .cc-content-container,
    body.cc-standalone .cc-topbar {
        padding-left: 24px;
        padding-right: 24px;
    }
}

@media (max-width: 1100px) {
    body.cc-standalone .cc-grid-2 {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 991px) {
    body.cc-standalone .cc-content-container {
        padding-left: 14px;
        padding-right: 14px;
    }

    body.cc-standalone .cc-topbar {
        padding-left: 14px;
        padding-right: 14px;
    }

    body.cc-standalone .cc-side-collapse-btn {
        display: none !important;
    }

    body.cc-standalone .cc-topbar-crumb {
        display: none;
    }

    body.cc-standalone .cc-page-hero {
        flex-direction: column;
        align-items: stretch;
    }

    body.cc-standalone .cc-page-actions {
        justify-content: flex-start;
    }
}

@media (max-width: 768px) {
    body.cc-standalone .table-responsive {
        overflow-x: visible !important;
    }

    body.cc-standalone .cc-topbar {
        padding: 10px 14px;
        justify-content: space-between;
    }

    body.cc-standalone .cc-topbar-tools {
        margin-left: 0;
        justify-content: flex-end;
        flex: 1 1 auto;
    }

    body.cc-standalone .cc-filter-actions {
        margin-left: 0;
        width: 100%;
        justify-content: flex-start;
    }
}

/* Delete labels stay on the danger color, including ghost buttons in table rows. */
body.cc-standalone .cc-link-danger,
body.cc-standalone button.cc-link-danger,
body.cc-standalone a.cc-link-danger,
body.cc-standalone .cc-btn.cc-link-danger,
body.cc-standalone .cc-btn.cc-btn-ghost.cc-link-danger,
body.cc-standalone .cc-btn.cc-btn-danger,
body.cc-standalone .cc-table td.cc-col-actions .cc-btn.cc-link-danger,
body.cc-standalone .cc-table td.cc-col-actions .cc-btn.cc-btn-danger,
body.cc-standalone .cc-plan-delete,
body.cc-standalone .cc-sub-delete,
body.cc-standalone .cc-module-delete,
#ajaxModal .cc-link-danger,
#ajaxModal .cc-btn-danger,
body.cc-standalone .cc-link-danger:hover,
body.cc-standalone .cc-link-danger:focus,
body.cc-standalone .cc-btn.cc-btn-ghost.cc-link-danger:hover,
body.cc-standalone .cc-btn.cc-btn-ghost.cc-link-danger:focus,
body.cc-standalone .cc-btn.cc-btn-danger:hover,
body.cc-standalone .cc-btn.cc-btn-danger:focus,
body.cc-standalone .cc-plan-delete:hover,
body.cc-standalone .cc-sub-delete:hover,
body.cc-standalone .cc-module-delete:hover {
    color: var(--cc-danger) !important;
    -webkit-text-fill-color: var(--cc-danger);
}

/* Phoenix showcase + Google surfaces. Palette accents stay on --cc-primary. */
@keyframes ccPageLoad {
    0% { transform: scaleX(0); opacity: 1; }
    62% { transform: scaleX(1); opacity: 1; }
    100% { transform: scaleX(1); opacity: 0; }
}

@keyframes ccRise {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: none; }
}

body.cc-standalone::after {
    content: "";
    position: fixed;
    top: 0;
    left: 0;
    z-index: 100000;
    width: 100%;
    height: 3px;
    pointer-events: none;
    transform-origin: left center;
    background: linear-gradient(90deg, var(--cc-primary), var(--cc-accent), var(--cc-ok));
    animation: ccPageLoad 880ms cubic-bezier(0.4, 0, 0.2, 1) forwards;
}

body.cc-standalone .cc-side {
    position: relative;
    background: var(--cc-sidebar);
    border-right: 1px solid var(--cc-sidebar-border);
    box-shadow: none;
    backdrop-filter: blur(var(--cc-glass-blur));
    -webkit-backdrop-filter: blur(var(--cc-glass-blur));
}

body.cc-standalone .cc-side > .cc-side-graphic {
    position: absolute;
    inset: 0;
    z-index: 0;
    pointer-events: none;
    background-image:
        linear-gradient(var(--cc-grid-line) 1px, transparent 1px),
        linear-gradient(90deg, var(--cc-grid-line) 1px, transparent 1px),
        radial-gradient(circle at 1px 1px, var(--cc-grid-dot) 1px, transparent 0);
    background-size: 28px 28px, 28px 28px, 18px 18px;
    opacity: 0.9;
    mask-image: linear-gradient(180deg, #000 0%, rgba(0, 0, 0, 0.62) 72%, transparent 100%);
    -webkit-mask-image: linear-gradient(180deg, #000 0%, rgba(0, 0, 0, 0.62) 72%, transparent 100%);
}

body.cc-standalone .cc-side > .cc-side-graphic::before,
body.cc-standalone .cc-side > .cc-side-graphic::after {
    content: "";
    position: absolute;
    border-radius: 50%;
    pointer-events: none;
}

body.cc-standalone .cc-side > .cc-side-graphic::before {
    width: 210px;
    height: 210px;
    top: -72px;
    left: -84px;
    background: radial-gradient(circle, var(--cc-sidebar-overlay-a), transparent 68%);
}

body.cc-standalone .cc-side > .cc-side-graphic::after {
    width: 180px;
    height: 180px;
    right: -72px;
    bottom: -24px;
    background: radial-gradient(circle, var(--cc-sidebar-overlay-b), transparent 68%);
}

body.cc-standalone .cc-side-link {
    border-radius: 8px;
    min-height: 36px;
    padding: 8px 12px;
    font-weight: 500;
}

body.cc-standalone .cc-side-link.active,
html[data-cc-theme="dark"] body.cc-standalone .cc-side-link.active {
    background: var(--cc-primary-soft) !important;
    color: var(--cc-primary) !important;
    box-shadow: none;
}

body.cc-standalone .cc-shell-top,
html[data-cc-theme="dark"] body.cc-standalone .cc-shell-top {
    background: var(--cc-surface-glass);
    backdrop-filter: blur(var(--cc-glass-blur));
    -webkit-backdrop-filter: blur(var(--cc-glass-blur));
    border-bottom: 1px solid var(--cc-border);
}

body.cc-standalone .cc-surface {
    background:
        radial-gradient(880px 420px at -8% -12%, var(--cc-primary-soft), transparent 58%),
        radial-gradient(720px 380px at 108% -6%, var(--cc-accent-soft), transparent 52%),
        var(--cc-bg);
}

body.cc-standalone .cc-page-hero {
    background: transparent;
    border: 0;
    box-shadow: none;
    backdrop-filter: none;
    padding: 4px 0 8px;
    margin: 0 0 12px;
}

body.cc-standalone .cc-page-title {
    font-weight: 500;
    letter-spacing: -0.02em;
}

body.cc-standalone .cc-surface .cc-panel,
body.cc-standalone .cc-chart-panel,
body.cc-standalone .cc-kpi-card {
    background: var(--cc-card);
    border: 1px solid var(--cc-border);
    border-radius: 12px;
    box-shadow: var(--cc-shadow-sm);
    backdrop-filter: blur(var(--cc-glass-blur));
    -webkit-backdrop-filter: blur(var(--cc-glass-blur));
}

body.cc-standalone .cc-chart-panel::before {
    height: 0;
}

body.cc-standalone .cc-kpi-card::after {
    opacity: 0.35;
}

body.cc-standalone a.cc-kpi-card,
body.cc-standalone .cc-surface .cc-panel,
body.cc-standalone .cc-chart-panel {
    animation: ccRise 460ms cubic-bezier(0.2, 0, 0, 1) both;
    transition: transform var(--cc-ease), box-shadow var(--cc-ease), border-color var(--cc-ease);
}

body.cc-standalone .cc-kpi-strip .cc-kpi-card:nth-child(2) { animation-delay: 40ms; }
body.cc-standalone .cc-kpi-strip .cc-kpi-card:nth-child(3) { animation-delay: 80ms; }
body.cc-standalone .cc-kpi-strip .cc-kpi-card:nth-child(4) { animation-delay: 120ms; }
body.cc-standalone .cc-kpi-strip .cc-kpi-card:nth-child(5) { animation-delay: 160ms; }

body.cc-standalone a.cc-kpi-card:hover,
body.cc-standalone .cc-surface .cc-panel:hover,
body.cc-standalone .cc-chart-panel:hover {
    transform: translateY(-2px);
    box-shadow: var(--cc-shadow-md);
    border-color: color-mix(in srgb, var(--cc-primary) 28%, var(--cc-border));
}

body.cc-standalone .cc-btn,
body.cc-standalone a.cc-btn,
body.cc-standalone button.cc-btn {
    border-radius: 8px;
    min-height: 36px;
    font-weight: 500;
    box-shadow: none;
    transition: background var(--cc-ease), color var(--cc-ease), box-shadow var(--cc-ease), transform var(--cc-ease);
}

body.cc-standalone .cc-btn-primary {
    background: var(--cc-primary);
    box-shadow: none;
}

body.cc-standalone .cc-btn-primary:hover {
    background: var(--cc-primary-hover);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px color-mix(in srgb, var(--cc-primary) 28%, transparent);
}

body.cc-standalone .cc-btn:active,
body.cc-standalone a.cc-btn:active {
    transform: translateY(0) scale(0.98);
}

body.cc-standalone .cc-table {
    border-collapse: separate;
    border-spacing: 0;
}

body.cc-standalone .cc-table thead th {
    font-size: 0.68rem;
    font-weight: 500;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--cc-muted);
    background: var(--cc-elevated);
}

body.cc-standalone .cc-table tbody tr {
    transition: background var(--cc-ease);
}

body.cc-standalone .cc-chip,
body.cc-standalone .cc-status-chip,
body.cc-standalone [class*="cc-chip"] {
    border-radius: 999px;
}

body.cc-standalone .cc-field input,
body.cc-standalone .cc-field select,
body.cc-standalone .cc-field textarea,
body.cc-standalone .cc-select,
body.cc-standalone input.cc-input,
body.cc-standalone select.cc-select {
    border-radius: 8px;
    transition: border-color var(--cc-ease), box-shadow var(--cc-ease);
}

#ajaxModal .modal-content {
    border-radius: 16px;
    background: var(--cc-surface-glass);
    border: 1px solid var(--cc-border);
    box-shadow: var(--cc-shadow-lg);
    backdrop-filter: blur(var(--cc-glass-blur));
    -webkit-backdrop-filter: blur(var(--cc-glass-blur));
    animation: ccRise 280ms cubic-bezier(0.2, 0, 0, 1);
}

body.cc-standalone .cc-field input,
body.cc-standalone .cc-field select,
body.cc-standalone .cc-select,
body.cc-standalone input.cc-input,
body.cc-standalone select.cc-select {
    background: var(--cc-input);
}

body.cc-standalone .cc-topbar-avatar {
    border-radius: 50%;
}

/* Keep type, fields, tables, and buttons readable on glass in both themes. */
body.cc-standalone .cc-page,
body.cc-standalone .cc-side,
body.cc-standalone .cc-shell-top,
body.cc-standalone .cc-panel,
body.cc-standalone .cc-kpi-card,
body.cc-standalone .cc-chart-panel {
    color: var(--cc-text);
}

body.cc-standalone .cc-page-title,
body.cc-standalone .cc-panel-head h2,
body.cc-standalone .cc-panel-head h3,
body.cc-standalone .cc-kpi-value,
body.cc-standalone .cc-side-profile-copy strong,
body.cc-standalone .cc-table td strong {
    color: var(--cc-ink);
}

body.cc-standalone .cc-table td,
body.cc-standalone .cc-table th {
    color: var(--cc-text);
}

body.cc-standalone .cc-table thead th {
    color: var(--cc-muted);
    background: var(--cc-elevated);
}

body.cc-standalone .cc-field input,
body.cc-standalone .cc-field select,
body.cc-standalone .cc-field textarea,
body.cc-standalone .cc-select,
body.cc-standalone input.cc-input,
body.cc-standalone select.cc-select,
body.cc-standalone textarea {
    color: var(--cc-ink);
    background: var(--cc-input);
    border-color: var(--cc-border-strong);
}

body.cc-standalone .cc-field input::placeholder,
body.cc-standalone .cc-field textarea::placeholder,
body.cc-standalone input.cc-input::placeholder {
    color: var(--cc-subtle);
}

html[data-cc-theme="dark"] body.cc-standalone .cc-btn-primary,
html[data-cc-theme="dark"] body.cc-standalone .cc-btn-primary:hover {
    color: #04130c !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-plan-chip.plan-pro { color: #6ee7b7; }
html[data-cc-theme="dark"] body.cc-standalone .cc-plan-chip.plan-pro_plus { color: #fdba74; }
html[data-cc-theme="dark"] body.cc-standalone .cc-plan-chip.plan-ultra { color: #d8b4fe; }

#ajaxModal .modal-content,
#ajaxModal .modal-header,
#ajaxModal .modal-body,
#ajaxModal .modal-footer {
    color: var(--cc-text);
}

#ajaxModal .modal-title,
#ajaxModal .modal-header .modal-title {
    color: var(--cc-ink);
}

.cc-toast-host {
    position: fixed;
    top: 16px;
    right: 16px;
    z-index: 40000;
    display: flex;
    flex-direction: column;
    gap: 10px;
    width: min(380px, calc(100vw - 32px));
    pointer-events: none;
}

.cc-toast {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 12px 12px 12px 14px;
    border-radius: 14px;
    border: 1px solid var(--cc-border);
    background: var(--cc-surface-glass);
    color: var(--cc-ink);
    box-shadow: var(--cc-shadow-lg);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    pointer-events: auto;
    transform: translateY(-8px);
    opacity: 0;
    transition: transform 220ms cubic-bezier(0.2, 0, 0, 1), opacity 220ms ease;
}

.cc-toast.is-in {
    transform: none;
    opacity: 1;
}

.cc-toast-icon {
    width: 28px;
    height: 28px;
    flex: 0 0 28px;
    color: var(--cc-ok);
}

.cc-toast.is-error .cc-toast-icon { color: var(--cc-danger); }
.cc-toast.is-info .cc-toast-icon { color: var(--cc-primary); }

.cc-toast-icon svg {
    width: 28px;
    height: 28px;
    fill: none;
    stroke: currentColor;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}

.cc-toast-check {
    stroke-dasharray: 16;
    stroke-dashoffset: 16;
    animation: ccToastCheck 420ms 80ms cubic-bezier(0.2, 0, 0, 1) forwards;
}

@keyframes ccToastCheck {
    to { stroke-dashoffset: 0; }
}

.cc-toast-copy {
    flex: 1 1 auto;
    padding-top: 4px;
    font-size: 0.86rem;
    line-height: 1.4;
    font-weight: 500;
}

.cc-toast-close {
    border: 0;
    background: transparent;
    color: var(--cc-muted);
    font-size: 1.1rem;
    line-height: 1;
    cursor: pointer;
    padding: 0 2px;
}

.cc-confirm {
    position: fixed;
    inset: 0;
    z-index: 41000;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px;
    background: rgba(15, 23, 42, 0.28);
    backdrop-filter: blur(6px);
    -webkit-backdrop-filter: blur(6px);
    opacity: 0;
    transition: opacity 180ms ease;
}

.cc-confirm.is-in { opacity: 1; }

.cc-confirm-card {
    width: min(440px, 100%);
    padding: 22px 22px 18px;
    border-radius: 16px;
    border: 1px solid var(--cc-border);
    background: var(--cc-card);
    box-shadow: var(--cc-shadow-lg);
    transform: translateY(8px) scale(0.98);
    transition: transform 180ms cubic-bezier(0.2, 0, 0, 1);
}

.cc-confirm.is-in .cc-confirm-card {
    transform: none;
}

.cc-confirm-title {
    margin: 0 0 8px;
    font-size: 1.05rem;
    font-weight: 600;
    color: var(--cc-ink);
}

.cc-confirm-copy {
    margin: 0;
    color: var(--cc-text);
    font-size: 0.9rem;
    line-height: 1.45;
}

.cc-confirm-actions {
    display: flex;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 18px;
}

/* Modals: one scroll only — .modal-body. Never scroll the overlay or the page behind. */
body.cc-standalone.modal-open,
body.cc-standalone.modal-open .cc-shell,
body.cc-standalone.modal-open .cc-main,
body.cc-standalone.modal-open .cc-surface,
body.cc-standalone.modal-open .cc-surface-body {
    overflow: hidden !important;
}

#ajaxModal.modal {
    overflow: hidden !important;
    padding-left: 0 !important;
    padding-right: 0 !important;
}

#ajaxModal.modal.show {
    display: flex !important;
    align-items: center;
    justify-content: center;
}

#ajaxModal .modal-dialog {
    --cc-modal-max-h: calc(100dvh - 1.5rem - env(safe-area-inset-top, 0px) - env(safe-area-inset-bottom, 0px));
    display: flex;
    flex-direction: column;
    width: min(920px, calc(100vw - 1.5rem));
    max-width: calc(100vw - 1.5rem) !important;
    max-height: var(--cc-modal-max-h);
    height: auto;
    margin: 0.75rem auto;
}

#ajaxModal .modal-content {
    display: flex !important;
    flex-direction: column !important;
    flex: 1 1 auto;
    width: 100%;
    height: auto;
    max-height: var(--cc-modal-max-h, calc(100dvh - 1.5rem));
    min-height: 0;
    overflow: hidden !important;
}

#ajaxModal .modal-content > .modal-header {
    flex: 0 0 auto !important;
}

#ajaxModal #ajaxModalContent {
    display: flex !important;
    flex-direction: column !important;
    flex: 1 1 auto !important;
    min-height: 0 !important;
    max-height: 100%;
    overflow: hidden !important;
}

#ajaxModal #ajaxModalContent > form,
#ajaxModal #ajaxModalContent > .cc-mini-form,
#ajaxModal #ajaxModalContent > .cc-brand-form {
    display: flex !important;
    flex-direction: column !important;
    flex: 1 1 auto !important;
    min-height: 0 !important;
    max-height: 100%;
    margin: 0;
    overflow: hidden !important;
}

#ajaxModal .modal-header,
#ajaxModal .modal-footer,
#ajaxModal .cc-mini-footer,
#ajaxModal .cc-brand-sheet-actions,
#ajaxModal #ajaxModalContent > .modal-footer {
    flex: 0 0 auto !important;
}

/* Single scroll surface for every CC modal */
#ajaxModal .modal-body,
#ajaxModal #ajaxModalContent > .modal-body,
#ajaxModal #ajaxModalContent > form > .modal-body,
#ajaxModal .cc-mini-form .modal-body,
#ajaxModal .cc-brand-form .modal-body {
    flex: 1 1 auto !important;
    height: auto !important;
    min-height: 0 !important;
    max-height: none !important;
    position: relative !important;
    overflow-x: hidden !important;
    overflow-y: auto !important;
    overscroll-behavior: contain;
    -webkit-overflow-scrolling: touch;
    touch-action: pan-y;
    scroll-behavior: smooth;
    scrollbar-gutter: stable;
    scrollbar-width: thin;
    scrollbar-color: color-mix(in srgb, var(--cc-primary) 40%, var(--cc-border)) transparent;
}

/* Nested lists must not create a second scrollbar inside the modal body */
#ajaxModal .modal-body .cc-module-multi,
#ajaxModal .modal-body .cc-status-list,
#ajaxModal .modal-body .cc-status-list.cc-grant-grid,
#ajaxModal .modal-body .cc-grant-mod-grid,
#ajaxModal .modal-body .cc-access-dossier-list,
#ajaxModal .modal-body .cc-perm-box,
#ajaxModal .modal-body .table-responsive {
    max-height: none !important;
    overflow: visible !important;
}

/* Dropdown suggestion menus keep their own short scroll */
#ajaxModal .modal-body .cc-owner-menu,
#ajaxModal .modal-body .cc-user-results,
#ajaxModal .modal-body [id$="-results"] {
    max-height: 220px;
    overflow: auto;
}

@media (max-width: 768px) {
    body.cc-standalone .cc-hero-in-surface,
    body.cc-standalone .cc-page-hero {
        flex-wrap: wrap;
        align-items: flex-start;
    }

    body.cc-standalone .cc-hero-tools,
    body.cc-standalone .cc-page-actions,
    body.cc-standalone .cc-filter-actions {
        width: 100%;
        margin-left: 0;
        justify-content: flex-start;
        flex-wrap: wrap !important;
    }

    body.cc-standalone .cc-filter-grid > .cc-field,
    body.cc-standalone .cc-filter-grid > .cc-field-grow,
    body.cc-standalone .cc-filter-row > .cc-search,
    body.cc-standalone .cc-filter-row > .cc-search-wide,
    body.cc-standalone .cc-filter-row > .cc-select {
        flex: 1 1 100%;
        max-width: none;
    }

    body.cc-standalone .cc-chart-canvas-wrap,
    body.cc-standalone .cc-chart-body.is-donut .cc-chart-canvas-wrap {
        height: 210px;
    }

    #ajaxModal .modal-dialog,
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
        --cc-modal-max-h: calc(100dvh - 0.75rem - env(safe-area-inset-top, 0px) - env(safe-area-inset-bottom, 0px));
        width: calc(100vw - 0.75rem) !important;
        max-width: calc(100vw - 0.75rem) !important;
        max-height: var(--cc-modal-max-h);
        margin: max(0.375rem, env(safe-area-inset-top, 0px)) auto max(0.375rem, env(safe-area-inset-bottom, 0px));
    }

    #ajaxModal .modal-content {
        max-height: var(--cc-modal-max-h, calc(100dvh - 0.75rem));
        border-radius: 12px;
    }

    #ajaxModal .modal-header,
    #ajaxModal .modal-body,
    #ajaxModal .cc-mini-form .modal-body,
    #ajaxModal .cc-brand-form .modal-body {
        padding-left: 14px !important;
        padding-right: 14px !important;
    }

    #ajaxModal .modal-footer,
    #ajaxModal .cc-mini-footer {
        flex-wrap: wrap;
        justify-content: stretch;
    }

    #ajaxModal .modal-footer .cc-btn,
    #ajaxModal .modal-footer .btn {
        flex: 1 1 calc(50% - 8px);
        justify-content: center;
    }

    #ajaxModal .modal-body input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):not([type="file"]),
    #ajaxModal .modal-body select,
    #ajaxModal .modal-body textarea {
        font-size: 16px;
    }

    #ajaxModal .cc-brand-stack,
    #ajaxModal .cc-sub-edit-grid,
    #ajaxModal .cc-access-scope,
    #ajaxModal .cc-access-defaults,
    #ajaxModal .cc-access-grid,
    #ajaxModal .cc-access-split,
    #ajaxModal .cc-branch-scope-options,
    #ajaxModal .cc-grant-mod-grid,
    #cc-role-form .cc-grant-card-controls,
    #cc-role-form .cc-grant-add-grid,
    #cc-role-form .cc-module-multi,
    #cc-role-form .cc-grant-who-grid,
    #cc-role-form .cc-grant-defaults-grid {
        grid-template-columns: 1fr;
    }

    #ajaxModal .cc-mini-form .cc-span-2,
    #ajaxModal .cc-mini-form .cc-span-3,
    #ajaxModal .cc-mini-form .cc-span-4,
    #ajaxModal .cc-mini-form .cc-span-5,
    #ajaxModal .cc-mini-form .cc-span-8,
    #ajaxModal .cc-mini-form .cc-span-10 {
        grid-column: span 12;
    }
}

/* Compact records: one line per field, actions stay in a single row. */
@media (max-width: 768px) {
    body.cc-standalone .cc-table tr {
        margin-bottom: 8px;
    }

    body.cc-standalone .cc-table td,
    body.cc-standalone .cc-table td:not([data-label]) {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        width: 100%;
        padding: 5px 12px !important;
        text-align: right;
        white-space: nowrap;
    }

    body.cc-standalone .cc-table td[data-label]::before {
        display: inline;
        margin: 0;
        flex: 0 0 auto;
        text-align: left;
    }

    body.cc-standalone .cc-table td.cc-col-logo,
    body.cc-standalone .cc-table td:has(.cc-brand-avatar) {
        display: none;
    }

    body.cc-standalone .cc-table td.cc-col-actions {
        justify-content: flex-start;
        overflow-x: auto;
        white-space: nowrap;
    }

    body.cc-standalone .cc-table td.cc-col-actions .cc-action-row {
        flex-wrap: nowrap !important;
        justify-content: flex-start;
        width: max-content;
        max-width: none;
    }
}
