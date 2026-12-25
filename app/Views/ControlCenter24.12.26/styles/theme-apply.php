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
    --cc-mesh:
        radial-gradient(100% 80% at -5% -10%, var(--cc-primary-soft), transparent 55%),
        radial-gradient(90% 70% at 105% -5%, var(--cc-accent-soft), transparent 52%),
        radial-gradient(80% 60% at 80% 110%, var(--cc-brand-soft), transparent 55%),
        linear-gradient(165deg, var(--cc-bg) 0%, var(--cc-bg-deep) 45%, var(--cc-bg) 100%);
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
