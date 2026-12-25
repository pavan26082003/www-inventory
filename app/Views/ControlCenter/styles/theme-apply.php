/* Force selected palette across all Control Center chrome.
   Atmosphere (mesh / hero / grid) tracks --cc-primary / --cc-accent so every
   palette choice updates the whole shell dynamically. */

html[data-cc-palette] {
    /* Soft chrome always tracks the live primary/accent — even if a palette
       only overrides the core brand colors. */
    --cc-sidebar-hover: color-mix(in srgb, var(--cc-primary) 8%, transparent);
    --cc-sidebar-profile-bg: var(--cc-primary-tint);
    --cc-sidebar-glow: color-mix(in srgb, var(--cc-accent) 28%, transparent);
    --cc-sidebar-overlay-a: color-mix(in srgb, var(--cc-primary) 10%, transparent);
    --cc-sidebar-overlay-b: color-mix(in srgb, var(--cc-accent) 8%, transparent);
    --cc-ring: color-mix(in srgb, var(--cc-primary) 32%, transparent);
    --cc-mesh: linear-gradient(180deg, var(--cc-bg) 0%, var(--cc-bg-deep) 100%);
    --cc-hero-grad: linear-gradient(125deg, var(--cc-primary-soft) 0%, var(--cc-accent-soft) 40%, transparent 75%);
    --cc-grid-line: color-mix(in srgb, var(--cc-primary) 12%, transparent);
}

body.cc-standalone,
body.cc-standalone .cc-page,
body.cc-standalone .cc-side,
body.cc-standalone .cc-main,
body.cc-standalone .cc-surface,
body.cc-standalone .cc-shell-top,
body.cc-standalone .cc-topbar,
body.cc-standalone .cc-surface-body {
    /* inherit live palette tokens from <html> — never pin local color vars here */
    color: var(--cc-text);
}

body.cc-standalone ::selection {
    background: var(--cc-primary-soft);
    color: var(--cc-ink);
}

body.cc-standalone a:not(.cc-btn):not(.cc-side-link):not(.cc-tab):not(.cc-palette-card):not(.cc-mode-card):not(.cc-settings-card):not(.cc-kpi-card):hover {
    color: var(--cc-primary);
}

body.cc-standalone .cc-tab.active,
body.cc-standalone .cc-range-btn.active,
body.cc-standalone .cc-settings-tabs .cc-tab.active {
    color: var(--cc-primary) !important;
    border-color: color-mix(in srgb, var(--cc-primary) 45%, var(--cc-border)) !important;
    background: var(--cc-primary-soft) !important;
}

body.cc-standalone .cc-switch input:checked + span,
body.cc-standalone input[type="checkbox"]:checked,
body.cc-standalone input[type="radio"]:checked {
    accent-color: var(--cc-primary);
}

body.cc-standalone .cc-field input:focus,
body.cc-standalone .cc-field select:focus,
body.cc-standalone .cc-field textarea:focus,
body.cc-standalone .cc-select:focus,
body.cc-standalone input.cc-input:focus,
body.cc-standalone select.cc-select:focus,
body.cc-standalone textarea:focus {
    border-color: var(--cc-primary) !important;
    box-shadow: 0 0 0 3px var(--cc-ring) !important;
    outline: none;
}

body.cc-standalone .cc-progress > span,
body.cc-standalone .cc-bar-fill,
body.cc-standalone .cc-meter-fill {
    background: linear-gradient(90deg, var(--cc-primary), var(--cc-accent)) !important;
}

body.cc-standalone .cc-badge-primary,
body.cc-standalone .cc-pill-primary {
    background: var(--cc-primary-soft) !important;
    color: var(--cc-primary) !important;
}

body.cc-standalone .cc-table tbody tr:hover td {
    background: var(--cc-primary-tint);
}

body.cc-standalone .cc-side-mark {
    box-shadow: 0 8px 18px var(--cc-brand-soft);
}

body.cc-standalone .cc-chart-panel::before {
    background: linear-gradient(90deg, var(--cc-primary), var(--cc-accent), var(--cc-teal)) !important;
}

/* Modal / form accents that still used hardcoded blues */
body.cc-standalone .modal-body .cc-link,
body.cc-standalone #ajaxModal .cc-btn-primary,
body.cc-standalone .general-form .cc-btn-primary {
    color: inherit;
}

body.cc-standalone #ajaxModal .btn-primary,
body.cc-standalone .modal-footer .btn-primary {
    background: linear-gradient(180deg, var(--cc-accent), var(--cc-primary)) !important;
    border-color: transparent !important;
    box-shadow: 0 8px 18px var(--cc-sidebar-glow) !important;
}

/* ---------- Dark mode visibility pass (buttons, chips, forms, chrome) ---------- */
html[data-cc-theme="dark"] body.cc-standalone .cc-btn:not(.cc-btn-primary):not(.cc-btn-danger),
html[data-cc-theme="dark"] body.cc-standalone a.cc-btn:not(.cc-btn-primary):not(.cc-btn-danger),
html[data-cc-theme="dark"] body.cc-standalone button.cc-btn:not(.cc-btn-primary):not(.cc-btn-danger) {
    background: var(--cc-card);
    border-color: var(--cc-border-strong);
    color: var(--cc-ink) !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-btn:not(.cc-btn-primary):not(.cc-btn-danger):hover {
    background: var(--cc-primary-soft);
    border-color: color-mix(in srgb, var(--cc-primary) 45%, var(--cc-border));
    color: var(--cc-primary) !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-btn-primary,
html[data-cc-theme="dark"] body.cc-standalone a.cc-btn-primary,
html[data-cc-theme="dark"] body.cc-standalone button.cc-btn-primary,
html[data-cc-theme="dark"] body.cc-standalone .cc-btn-primary:hover,
html[data-cc-theme="dark"] body.cc-standalone #ajaxModal .cc-btn-primary,
html[data-cc-theme="dark"] body.cc-standalone #ajaxModal .btn-primary,
html[data-cc-theme="dark"] body.cc-standalone #ajaxModal .modal-footer .cc-btn-primary,
html[data-cc-theme="dark"] body.cc-standalone #ajaxModal .modal-footer .btn-primary,
html[data-cc-theme="dark"] body.cc-standalone .general-form .cc-btn-primary {
    background: linear-gradient(180deg, var(--cc-accent) 0%, var(--cc-primary) 100%) !important;
    border-color: transparent !important;
    color: #04130c !important;
    box-shadow: 0 8px 18px var(--cc-sidebar-glow);
}

html[data-cc-theme="dark"] body.cc-standalone .cc-btn-primary svg,
html[data-cc-theme="dark"] body.cc-standalone .cc-btn-primary .feather,
html[data-cc-theme="dark"] body.cc-standalone #ajaxModal .cc-btn-primary svg,
html[data-cc-theme="dark"] body.cc-standalone #ajaxModal .btn-primary svg {
    stroke: currentColor !important;
    color: inherit !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-btn-ghost {
    background: transparent;
    border-color: transparent;
    color: var(--cc-muted) !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-btn-ghost:hover {
    background: var(--cc-primary-soft);
    color: var(--cc-primary) !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-btn-danger {
    background: rgba(248, 113, 113, 0.16);
    border-color: rgba(248, 113, 113, 0.55);
    color: #fecaca !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-link,
html[data-cc-theme="dark"] #ajaxModal .cc-link {
    color: var(--cc-primary) !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-empty,
html[data-cc-theme="dark"] body.cc-standalone .cc-muted-note,
html[data-cc-theme="dark"] body.cc-standalone .cc-panel-head p,
html[data-cc-theme="dark"] body.cc-standalone .cc-kpi-meta,
html[data-cc-theme="dark"] body.cc-standalone .cc-kpi-label {
    color: var(--cc-muted) !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-panel-head h2,
html[data-cc-theme="dark"] body.cc-standalone .cc-kpi-value,
html[data-cc-theme="dark"] body.cc-standalone .cc-brand-cell strong,
html[data-cc-theme="dark"] body.cc-standalone .cc-table td,
html[data-cc-theme="dark"] body.cc-standalone .cc-table th {
    color: var(--cc-ink);
}

html[data-cc-theme="dark"] body.cc-standalone .cc-table thead th {
    color: var(--cc-subtle) !important;
    background: var(--cc-elevated);
    border-color: var(--cc-border);
}

html[data-cc-theme="dark"] body.cc-standalone .cc-table tbody tr td {
    border-color: var(--cc-border);
    background: transparent;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-table tbody tr:hover td {
    background: var(--cc-primary-tint) !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-panel,
html[data-cc-theme="dark"] body.cc-standalone .cc-chart-panel,
html[data-cc-theme="dark"] body.cc-standalone .cc-context-meter,
html[data-cc-theme="dark"] body.cc-standalone .cc-stepper {
    background: var(--cc-card);
    border-color: var(--cc-border-strong);
    color: var(--cc-text);
}

html[data-cc-theme="dark"] body.cc-standalone .cc-kpi-card .cc-kpi-label,
html[data-cc-theme="dark"] body.cc-standalone .cc-kpi-card .cc-kpi-meta,
html[data-cc-theme="dark"] body.cc-standalone .cc-kpi-card .cc-kpi-value {
    color: #ffffff !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-kpi-icon {
    background: rgba(255, 255, 255, 0.16) !important;
    border-color: transparent !important;
    color: #ffffff !important;
}

html[data-cc-theme="dark"] body.cc-standalone label,
html[data-cc-theme="dark"] body.cc-standalone .form-label,
html[data-cc-theme="dark"] body.cc-standalone .cc-field > span,
html[data-cc-theme="dark"] body.cc-standalone .cc-field > label,
html[data-cc-theme="dark"] #ajaxModal label,
html[data-cc-theme="dark"] #ajaxModal .form-label,
html[data-cc-theme="dark"] #ajaxModal .control-label {
    color: var(--cc-muted) !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-field input,
html[data-cc-theme="dark"] body.cc-standalone .cc-field select,
html[data-cc-theme="dark"] body.cc-standalone .cc-field textarea,
html[data-cc-theme="dark"] body.cc-standalone .cc-select,
html[data-cc-theme="dark"] body.cc-standalone input.cc-input,
html[data-cc-theme="dark"] body.cc-standalone select.cc-select,
html[data-cc-theme="dark"] body.cc-standalone textarea,
html[data-cc-theme="dark"] #ajaxModal .form-control,
html[data-cc-theme="dark"] #ajaxModal select,
html[data-cc-theme="dark"] #ajaxModal textarea,
html[data-cc-theme="dark"] #ajaxModal input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):not([type="file"]) {
    background: #0f172a !important;
    color: var(--cc-ink) !important;
    border-color: rgba(255, 255, 255, 0.18) !important;
    caret-color: var(--cc-ink);
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.04);
}

html[data-cc-theme="dark"] body.cc-standalone .cc-field input::placeholder,
html[data-cc-theme="dark"] body.cc-standalone .cc-field textarea::placeholder,
html[data-cc-theme="dark"] #ajaxModal .form-control::placeholder {
    color: var(--cc-subtle) !important;
    opacity: 1;
}

html[data-cc-theme="dark"] body.cc-standalone option,
html[data-cc-theme="dark"] #ajaxModal option {
    background: #141c2f;
    color: var(--cc-ink);
}

html[data-cc-theme="dark"] #ajaxModal .modal-content,
html[data-cc-theme="dark"] #ajaxModal .modal-header,
html[data-cc-theme="dark"] #ajaxModal .modal-body,
html[data-cc-theme="dark"] #ajaxModal .modal-footer {
    background: var(--cc-surface) !important;
    color: var(--cc-text) !important;
    border-color: var(--cc-border) !important;
}

html[data-cc-theme="dark"] #ajaxModal .modal-header,
html[data-cc-theme="dark"] #ajaxModal .modal-footer {
    background: var(--cc-elevated) !important;
}

html[data-cc-theme="dark"] #ajaxModal .modal-title {
    color: var(--cc-ink) !important;
}

html[data-cc-theme="dark"] #ajaxModal .btn,
html[data-cc-theme="dark"] #ajaxModal .btn-default,
html[data-cc-theme="dark"] #ajaxModal .btn-secondary,
html[data-cc-theme="dark"] #ajaxModal .btn-light {
    background: var(--cc-card) !important;
    border: 1px solid var(--cc-border-strong) !important;
    color: var(--cc-ink) !important;
}

html[data-cc-theme="dark"] #ajaxModal .btn-primary {
    background: linear-gradient(180deg, var(--cc-accent), var(--cc-primary)) !important;
    border-color: transparent !important;
    color: #04130c !important;
}

html[data-cc-theme="dark"] #ajaxModal .btn-danger,
html[data-cc-theme="dark"] #ajaxModal .cc-btn-danger {
    background: var(--cc-danger-soft) !important;
    border-color: color-mix(in srgb, var(--cc-danger) 40%, var(--cc-border)) !important;
    color: var(--cc-danger) !important;
}

html[data-cc-theme="dark"] #ajaxModal .cc-branch-switch-ui {
    background: #475569;
}

html[data-cc-theme="dark"] #ajaxModal .cc-branch-switch input:checked + .cc-branch-switch-ui {
    background: var(--cc-primary);
}

html[data-cc-theme="dark"] #ajaxModal .cc-branch-switch-ui::after {
    background: #f8fafc;
}

html[data-cc-theme="dark"] #ajaxModal .cc-branch-switch-row,
html[data-cc-theme="dark"] #ajaxModal .cc-grant-row,
html[data-cc-theme="dark"] #ajaxModal .cc-module-multi-item,
html[data-cc-theme="dark"] #cc-role-form .cc-grant-row.cc-grant-card {
    background: var(--cc-card) !important;
    border-color: var(--cc-border) !important;
    color: var(--cc-text);
}

html[data-cc-theme="dark"] #ajaxModal .cc-brand-dossier,
html[data-cc-theme="dark"] #ajaxModal .modal-body.cc-brand-dossier {
    background:
        radial-gradient(120% 80% at 0% 0%, var(--cc-primary-soft), transparent 55%),
        var(--cc-surface) !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-chip:not(.cc-chip-active):not(.cc-chip-muted):not(.cc-chip-warn):not(.cc-chip-suspended),
html[data-cc-theme="dark"] body.cc-standalone .cc-brand-id-chip,
html[data-cc-theme="dark"] body.cc-standalone .cc-status-chip {
    border-color: var(--cc-border);
    color: var(--cc-text);
    background: var(--cc-elevated);
}

html[data-cc-theme="dark"] body.cc-standalone .cc-chip-active {
    background: var(--cc-ok-soft) !important;
    border-color: color-mix(in srgb, var(--cc-ok) 40%, transparent) !important;
    color: var(--cc-ok) !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-chip-muted {
    background: rgba(148, 163, 184, 0.12) !important;
    border-color: var(--cc-border) !important;
    color: var(--cc-muted) !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-chip-warn {
    background: var(--cc-warn-soft) !important;
    border-color: color-mix(in srgb, var(--cc-warn) 40%, transparent) !important;
    color: var(--cc-warn) !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-chip-suspended {
    background: rgba(248, 113, 113, 0.16) !important;
    border-color: rgba(248, 113, 113, 0.45) !important;
    color: #fecaca !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-tab {
    color: var(--cc-muted) !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-tab:hover,
html[data-cc-theme="dark"] body.cc-standalone .cc-tab.active {
    color: var(--cc-primary) !important;
    background: var(--cc-primary-soft) !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-shell-top,
html[data-cc-theme="dark"] body.cc-standalone .cc-topbar {
    background: var(--cc-surface-glass);
    border-color: var(--cc-border);
    color: var(--cc-ink);
}

html[data-cc-theme="dark"] body.cc-standalone .cc-page-hero h1,
html[data-cc-theme="dark"] body.cc-standalone .cc-page-title,
html[data-cc-theme="dark"] body.cc-standalone .cc-title {
    color: var(--cc-ink) !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-page-hero p,
html[data-cc-theme="dark"] body.cc-standalone .cc-subtitle {
    color: var(--cc-muted) !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-toast,
html[data-cc-theme="dark"] .cc-toast {
    background: var(--cc-elevated);
    border-color: var(--cc-border);
    color: var(--cc-ink);
}

html[data-cc-theme="dark"] body.cc-standalone .cc-user-results,
html[data-cc-theme="dark"] #ajaxModal .cc-user-results,
html[data-cc-theme="dark"] #ajaxModal .cc-brand-pick-menu,
html[data-cc-theme="dark"] #ajaxModal .cc-brand-pick-list {
    background: #141c2f !important;
    border-color: var(--cc-border-strong) !important;
    color: var(--cc-ink) !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-user-results button,
html[data-cc-theme="dark"] #ajaxModal .cc-user-results button,
html[data-cc-theme="dark"] #ajaxModal .cc-brand-pick-item {
    color: var(--cc-ink) !important;
    background: transparent;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-user-results button:hover,
html[data-cc-theme="dark"] #ajaxModal .cc-user-results button:hover,
html[data-cc-theme="dark"] #ajaxModal .cc-brand-pick-item:hover,
html[data-cc-theme="dark"] #ajaxModal .cc-brand-pick-item.is-active {
    background: var(--cc-primary-soft) !important;
    color: var(--cc-primary) !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-stepper-copy strong,
html[data-cc-theme="dark"] body.cc-standalone .cc-context-head h3,
html[data-cc-theme="dark"] body.cc-standalone .cc-context-ring strong {
    color: var(--cc-ink) !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-stepper-copy span,
html[data-cc-theme="dark"] body.cc-standalone .cc-context-head p,
html[data-cc-theme="dark"] body.cc-standalone .cc-context-foot {
    color: var(--cc-subtle) !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-glide-list .cc-glide-cursor {
    background: color-mix(in srgb, var(--cc-primary) 16%, transparent);
    border-color: color-mix(in srgb, var(--cc-primary) 28%, transparent);
}

html[data-cc-theme="dark"] body.cc-standalone .cc-filter-bar,
html[data-cc-theme="dark"] body.cc-standalone .cc-toolbar,
html[data-cc-theme="dark"] body.cc-standalone .cc-actions {
    color: var(--cc-text);
}

html[data-cc-theme="dark"] body.cc-standalone .cc-actions .cc-btn svg,
html[data-cc-theme="dark"] body.cc-standalone .cc-btn svg,
html[data-cc-theme="dark"] body.cc-standalone .cc-btn .feather {
    stroke: currentColor !important;
}
