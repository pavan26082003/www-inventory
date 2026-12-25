/* Control Center — components */

body.cc-standalone .cc-surface .cc-kpi-strip {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    padding: 0 0 16px;
    background: transparent;
    border: 0;
}

body.cc-standalone .cc-surface .cc-kpi-strip .cc-kpi-card {
    flex: 1 1 148px;
    min-width: 148px;
}

body.cc-standalone .cc-surface .cc-panel {
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius-xl);
    box-shadow: var(--cc-shadow-md);
    margin: 0;
    background: var(--cc-surface-glass);
    overflow: hidden;
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
}

html[data-cc-theme="dark"] body.cc-standalone .cc-surface .cc-panel {
    background: var(--cc-surface-glass);
}

body.cc-standalone .cc-surface .cc-panel:hover {
    border-color: var(--cc-border);
    box-shadow: var(--cc-shadow-md);
}

body.cc-standalone .cc-panel-head {
    background: var(--cc-panel-head) !important;
}

body.cc-standalone .cc-panel-head h2,
body.cc-standalone .cc-panel-head h3 {
    color: var(--cc-ink);
}

body.cc-standalone .cc-overview-cols {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
    align-items: start;
}

body.cc-standalone .cc-overview-col {
    display: flex;
    flex-direction: column;
    gap: 14px;
    min-width: 0;
}

body.cc-standalone .cc-surface .cc-panel + .cc-panel,
body.cc-standalone .cc-surface .cc-live-bar + .cc-panel,
body.cc-standalone .cc-surface .cc-kpi-strip + .cc-panel,
body.cc-standalone .cc-surface .cc-kpi-grid + .cc-panel {
    margin-top: 10px;
}

body.cc-standalone .cc-surface .cc-panel.cc-panel-compact + .cc-panel.cc-panel-compact {
    margin-top: 8px;
}

body.cc-standalone .cc-surface .cc-grid-2 > .cc-panel + .cc-panel {
    margin-top: 0;
}

body.cc-standalone .cc-surface .cc-panel-head {
    background: var(--cc-card);
    border-bottom: 1px solid var(--cc-border);
    min-height: 48px;
}

body.cc-standalone .cc-surface .cc-live-bar {
    margin: 0;
    border: 0;
    border-bottom: 1px solid var(--cc-border);
    border-radius: 0;
    box-shadow: none;
    background: var(--cc-elevated);
}

body.cc-standalone .cc-surface .cc-grid-2 {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
    margin: 0 0 14px;
}

body.cc-standalone .cc-surface .cc-settings-tabs {
    margin: 0 0 14px;
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius-md);
    background: var(--cc-elevated);
}

body.cc-standalone .cc-surface .cc-kpi-grid {
    margin: 0;
    padding: 14px 16px;
    background: var(--cc-elevated);
    border-bottom: 1px solid var(--cc-border);
    gap: 10px;
}

body.cc-standalone .cc-surface .cc-breadcrumb {
    margin: 0 0 12px;
    padding: 0;
}

body.cc-standalone .cc-surface .cc-tabs {
    margin: 0 0 14px;
}

body.cc-standalone .cc-surface .cc-panel-filters {
    border: 0;
    border-radius: 0;
    box-shadow: none;
    background: linear-gradient(180deg, var(--cc-elevated) 0%, var(--cc-primary-tint) 100%);
    border-bottom: 1px solid var(--cc-border);
}

body.cc-standalone .cc-range-switch {
    display: inline-flex;
    align-items: center;
    gap: 2px;
    padding: 3px;
    background: var(--cc-elevated);
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius-sm);
}

body.cc-standalone .cc-range-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 42px;
    padding: 7px 10px;
    border-radius: 6px;
    font-size: 0.76rem;
    font-weight: 700;
    color: var(--cc-muted) !important;
    text-decoration: none !important;
    transition: background var(--cc-ease), color var(--cc-ease), box-shadow var(--cc-ease);
}

body.cc-standalone .cc-range-btn:hover {
    background: var(--cc-card);
    color: var(--cc-primary) !important;
}

body.cc-standalone .cc-range-btn.active {
    background: var(--cc-card);
    color: var(--cc-primary) !important;
    box-shadow: var(--cc-shadow-sm);
}

body.cc-standalone .cc-kpi-strip {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    padding: 0 0 16px;
    width: 100%;
    align-items: stretch;
}

body.cc-standalone .cc-kpi-strip .cc-kpi-card,
body.cc-standalone .cc-kpi-strip > a.cc-kpi-card {
    flex: 1 1 148px;
    min-width: 148px;
}

body.cc-standalone .cc-kpi-card {
    --cc-spot-x: 50%;
    --cc-spot-y: 40%;
    --cc-spot-o: 0;
    position: relative;
    isolation: isolate;
    display: flex;
    flex-direction: column;
    gap: 6px;
    background: var(--cc-card);
    border: 1px solid var(--cc-border-strong);
    border-radius: var(--cc-radius-xl);
    padding: 14px 14px 14px;
    overflow: hidden;
    box-shadow: var(--cc-shadow-sm);
    min-width: 0;
    transition: border-color var(--cc-ease), box-shadow var(--cc-ease), transform var(--cc-ease);
}

body.cc-standalone .cc-kpi-card:hover {
    border-color: color-mix(in srgb, var(--cc-primary) 35%, var(--cc-border));
    box-shadow: var(--cc-shadow-md);
    transform: translateY(-1px);
}

html[data-cc-theme="dark"] body.cc-standalone .cc-kpi-card {
    background: var(--cc-card);
    border-color: var(--cc-border-strong);
}

/* React Bits Spotlight Card: pointer light on the surface */
body.cc-standalone .cc-kpi-card::before {
    content: "";
    position: absolute;
    inset: 0;
    border-radius: inherit;
    background: radial-gradient(
        220px circle at var(--cc-spot-x) var(--cc-spot-y),
        color-mix(in srgb, currentColor 22%, transparent) 0%,
        color-mix(in srgb, currentColor 8%, transparent) 38%,
        transparent 70%
    );
    opacity: var(--cc-spot-o);
    pointer-events: none;
    z-index: 0;
    transition: opacity 180ms ease;
}

/* React Bits border glow: the edge catches the same light */
body.cc-standalone .cc-kpi-card::after {
    content: "";
    position: absolute;
    inset: 0;
    border-radius: inherit;
    padding: 1px;
    background: radial-gradient(
        180px circle at var(--cc-spot-x) var(--cc-spot-y),
        color-mix(in srgb, currentColor 78%, transparent) 0%,
        transparent 62%
    );
    -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0);
    -webkit-mask-composite: xor;
    mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0);
    mask-composite: exclude;
    opacity: var(--cc-spot-o);
    pointer-events: none;
    z-index: 2;
}

body.cc-standalone .cc-kpi-card-top {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
    margin: 0;
}

body.cc-standalone .cc-kpi-icon {
    position: static !important;
    top: auto !important;
    right: auto !important;
    left: auto !important;
    transform: none !important;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border-radius: 10px;
    flex: 0 0 32px;
    background: color-mix(in srgb, currentColor 14%, var(--cc-elevated));
    border: 1px solid color-mix(in srgb, currentColor 18%, var(--cc-border));
    color: inherit;
}

body.cc-standalone .cc-kpi-icon svg,
body.cc-standalone .cc-kpi-icon .feather {
    width: 15px !important;
    height: 15px !important;
    stroke: currentColor !important;
}

body.cc-standalone .cc-kpi-card .cc-kpi-label {
    position: relative;
    z-index: 1;
    flex: 1 1 auto;
    min-width: 0;
    font-size: 0.68rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: var(--cc-muted);
    margin: 0;
    line-height: 1.25;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

body.cc-standalone .cc-kpi-card .cc-kpi-value {
    position: relative;
    z-index: 1;
    font-family: var(--cc-display);
    font-size: 1.55rem;
    font-weight: 750;
    letter-spacing: -0.03em;
    color: var(--cc-ink);
    line-height: 1.05;
}

body.cc-standalone .cc-kpi-card .cc-kpi-meta {
    position: relative;
    z-index: 1;
    margin-top: 0;
    font-size: 0.72rem;
    color: var(--cc-subtle);
    font-weight: 500;
}

body.cc-standalone .cc-kpi-card.tone-indigo .cc-kpi-icon,
body.cc-standalone .cc-kpi-card.tone-violet .cc-kpi-icon,
body.cc-standalone .cc-kpi-card.tone-emerald .cc-kpi-icon,
body.cc-standalone .cc-kpi-card.tone-sky .cc-kpi-icon,
body.cc-standalone .cc-kpi-card.tone-amber .cc-kpi-icon,
body.cc-standalone .cc-kpi-card.tone-rose .cc-kpi-icon {
    background: color-mix(in srgb, currentColor 14%, var(--cc-elevated));
}

body.cc-standalone .cc-kpi-card.tone-indigo { color: var(--cc-chart-5); }
body.cc-standalone .cc-kpi-card.tone-violet { color: var(--cc-primary); }
body.cc-standalone .cc-kpi-card.tone-emerald { color: var(--cc-primary); }
body.cc-standalone .cc-kpi-card.tone-sky { color: var(--cc-accent); }
body.cc-standalone .cc-kpi-card.tone-amber { color: var(--cc-brand); }
body.cc-standalone .cc-kpi-card.tone-rose { color: var(--cc-danger); }

body.cc-standalone .cc-kpi-card.tone-indigo .cc-kpi-icon { color: var(--cc-chart-5); }
body.cc-standalone .cc-kpi-card.tone-violet .cc-kpi-icon { color: var(--cc-primary); }
body.cc-standalone .cc-kpi-card.tone-emerald .cc-kpi-icon { color: var(--cc-primary); }
body.cc-standalone .cc-kpi-card.tone-sky .cc-kpi-icon { color: var(--cc-accent); }
body.cc-standalone .cc-kpi-card.tone-amber .cc-kpi-icon { color: var(--cc-brand); }
body.cc-standalone .cc-kpi-card.tone-rose .cc-kpi-icon { color: var(--cc-danger); }

html[data-cc-theme="dark"] body.cc-standalone .cc-kpi-card::before {
    background: radial-gradient(
        240px circle at var(--cc-spot-x) var(--cc-spot-y),
        color-mix(in srgb, currentColor 28%, transparent) 0%,
        color-mix(in srgb, #fff 8%, transparent) 34%,
        transparent 72%
    );
}

body.cc-standalone a.cc-kpi-card {
    text-decoration: none !important;
    color: inherit !important;
    cursor: pointer;
}

body.cc-standalone .cc-kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
    gap: 10px;
}

body.cc-standalone .cc-kpi-grid-6 { grid-template-columns: repeat(auto-fit, minmax(112px, 1fr)); }
body.cc-standalone .cc-kpi-grid:empty { display: none; }

body.cc-standalone .cc-kpi {
    position: relative;
    padding: 12px 14px;
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius-md);
    background: var(--cc-card);
    overflow: hidden;
}

body.cc-standalone .cc-kpi-label {
    font-size: 0.65rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: var(--cc-muted);
}

body.cc-standalone .cc-kpi-value {
    font-family: var(--cc-display);
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--cc-ink);
}

body.cc-standalone .cc-kpi-meta {
    font-size: 0.72rem;
    color: var(--cc-subtle);
}

body.cc-standalone .cc-btn,
body.cc-standalone a.cc-btn,
body.cc-standalone button.cc-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    padding: 9px 14px;
    min-height: var(--cc-control-h);
    border-radius: var(--cc-radius-sm);
    border: 1px solid var(--cc-border-strong);
    background: var(--cc-card);
    color: var(--cc-text) !important;
    font-family: var(--cc-font);
    font-weight: 600;
    font-size: 0.8125rem;
    line-height: 1.2;
    text-decoration: none !important;
    box-shadow: var(--cc-shadow-sm);
    transition: background var(--cc-ease), border-color var(--cc-ease), box-shadow var(--cc-ease), color var(--cc-ease), transform var(--cc-ease);
    cursor: pointer;
    white-space: nowrap;
}

body.cc-standalone .cc-btn:hover {
    background: var(--cc-primary-soft);
    border-color: color-mix(in srgb, var(--cc-primary) 40%, var(--cc-border));
    color: var(--cc-primary) !important;
}

body.cc-standalone .cc-btn-primary {
    background: linear-gradient(180deg, var(--cc-accent) 0%, var(--cc-primary) 100%);
    border-color: transparent;
    color: #fff !important;
    box-shadow: 0 8px 18px var(--cc-sidebar-glow);
}

body.cc-standalone .cc-btn-primary:hover {
    background: linear-gradient(180deg, var(--cc-primary) 0%, var(--cc-primary-hover) 100%);
    border-color: transparent;
    color: #fff !important;
    box-shadow: 0 10px 22px var(--cc-sidebar-glow);
    transform: translateY(-1px);
}

html[data-cc-theme="dark"] body.cc-standalone .cc-btn-primary,
html[data-cc-theme="dark"] body.cc-standalone .cc-btn-primary:hover {
    color: #04130c !important;
}

body.cc-standalone .cc-btn-ghost {
    background: transparent;
    border-color: transparent;
    box-shadow: none;
    color: var(--cc-muted) !important;
}

body.cc-standalone .cc-btn-ghost:hover {
    background: var(--cc-primary-soft);
    color: var(--cc-primary) !important;
}

body.cc-standalone .cc-btn-danger {
    background: var(--cc-danger-soft);
    border-color: color-mix(in srgb, var(--cc-danger) 35%, var(--cc-border));
    color: var(--cc-danger) !important;
}

body.cc-standalone .cc-btn-sm {
    min-height: 32px;
    padding: 0 11px;
    font-size: 0.78rem;
}

body.cc-standalone .cc-btn svg,
body.cc-standalone .cc-btn .feather,
body.cc-standalone .cc-btn .icon-14,
body.cc-standalone .cc-btn .icon-16 {
    width: 14px;
    height: 14px;
    flex-shrink: 0;
}

body.cc-standalone .cc-filter-bar {
    padding: 12px 14px;
    background: var(--cc-elevated);
}

body.cc-standalone .cc-panel-filters .cc-filter-bar {
    padding: 12px 14px;
}

body.cc-standalone .cc-filter-bar-top {
    margin-bottom: 10px;
}

body.cc-standalone .cc-filter-bar-top strong {
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--cc-subtle);
}

body.cc-standalone .cc-filter-row {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
}

body.cc-standalone .cc-filter-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 10px 12px;
    align-items: flex-end;
    width: 100%;
}

body.cc-standalone .cc-filter-actions {
    display: inline-flex;
    flex-direction: row;
    flex-wrap: nowrap;
    gap: 8px;
    align-items: center;
    margin-left: auto;
    flex: 0 0 auto;
}

body.cc-standalone .cc-field {
    display: flex;
    flex-direction: column;
    gap: 5px;
    min-width: 0;
    flex: 0 1 160px;
}

body.cc-standalone .cc-field label,
body.cc-standalone .cc-field-label {
    font-size: 0.68rem;
    font-weight: 600;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--cc-muted);
}

body.cc-standalone .cc-field-grow {
    flex: 1 1 240px;
    max-width: 420px;
    grid-column: auto;
}

body.cc-standalone .cc-search,
body.cc-standalone .cc-select,
body.cc-standalone .cc-input {
    width: 100%;
    min-height: var(--cc-control-h);
    height: var(--cc-control-h);
    padding: 0 11px;
    border: 1px solid var(--cc-border-strong);
    border-radius: var(--cc-radius-sm);
    background: var(--cc-input);
    color: var(--cc-text);
    font-family: var(--cc-font);
    font-size: 0.84rem;
    line-height: 1.3;
    box-shadow: none;
    transition: border-color var(--cc-ease), box-shadow var(--cc-ease), background var(--cc-ease);
}

body.cc-standalone .cc-select {
    appearance: auto;
    cursor: pointer;
}

body.cc-standalone .cc-search:focus,
body.cc-standalone .cc-select:focus,
body.cc-standalone .cc-input:focus {
    outline: none;
    border-color: var(--cc-primary);
    box-shadow: 0 0 0 3px var(--cc-ring);
}

body.cc-standalone .cc-select-sm {
    min-height: 32px;
    font-size: 0.78rem;
}

body.cc-standalone .cc-filter-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 10px;
}

body.cc-standalone .cc-filter-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 999px;
    border: 1px solid var(--cc-border);
    background: var(--cc-elevated);
    font-size: 0.75rem;
    color: var(--cc-text);
}

body.cc-standalone .cc-panel {
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius-md);
    background: var(--cc-card);
    box-shadow: var(--cc-shadow-sm);
    overflow: hidden;
}

body.cc-standalone .cc-panel-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 14px;
    border-bottom: 1px solid var(--cc-border);
}

body.cc-standalone .cc-panel-head h2 {
    margin: 0;
    font-family: var(--cc-display);
    font-size: 0.95rem;
    font-weight: 700;
    color: var(--cc-ink);
}

body.cc-standalone .cc-panel-body {
    padding: 12px 14px;
}

body.cc-standalone .cc-table {
    width: 100%;
    max-width: 100%;
    border-collapse: collapse;
    table-layout: auto;
}

body.cc-standalone .cc-table th,
body.cc-standalone .cc-table td {
    padding: 12px 14px;
    border-bottom: 1px solid var(--cc-border);
    text-align: left;
    vertical-align: middle;
    font-size: 0.84rem;
    line-height: 1.35;
    color: var(--cc-text);
}

body.cc-standalone .cc-table th {
    padding: 12px 14px;
    font-size: 0.68rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--cc-subtle);
    background: var(--cc-elevated);
    border-bottom: 1px solid var(--cc-border);
}

html[data-cc-theme="dark"] body.cc-standalone .cc-table th {
    color: var(--cc-muted);
    background: linear-gradient(180deg, var(--cc-elevated) 0%, var(--cc-card) 100%);
}

body.cc-standalone .cc-table tbody tr:hover > td {
    background: var(--cc-primary-soft);
}

body.cc-standalone .cc-table .cc-col-actions {
    width: 1%;
    white-space: nowrap;
    text-align: right;
    vertical-align: middle;
}

body.cc-standalone .cc-table td.cc-col-actions .cc-action-row {
    justify-content: flex-end;
    gap: 6px;
}

body.cc-standalone .cc-table td.cc-toolbar {
    display: table-cell !important;
}

body.cc-standalone .cc-action-row {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

body.cc-standalone .cc-table tbody tr.cc-brand-open-row {
    cursor: pointer;
}

body.cc-standalone .cc-brand-cell {
    display: flex;
    flex-direction: column;
    gap: 0;
    min-width: 0;
}

body.cc-standalone .cc-brand-cell strong {
    color: var(--cc-ink);
    font-size: 0.8rem;
    font-weight: 650;
    line-height: 1.25;
}

body.cc-standalone .cc-brand-cell span {
    color: var(--cc-muted);
    font-size: 0.68rem;
    line-height: 1.25;
}

body.cc-standalone .cc-brand-row {
    display: flex;
    align-items: center;
    gap: 10px;
}

body.cc-standalone .cc-brand-avatar {
    display: grid;
    place-items: center;
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: var(--cc-primary-soft);
    color: var(--cc-primary);
    font-size: 0.72rem;
    font-weight: 700;
    overflow: hidden;
    flex-shrink: 0;
}

body.cc-standalone .cc-brand-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

body.cc-standalone .cc-brand-id-chip,
body.cc-standalone .cc-plan-chip {
    display: inline-flex;
    align-items: center;
    padding: 2px 8px;
    border-radius: 999px;
    border: 1px solid var(--cc-border);
    font-size: 0.72rem;
    font-weight: 600;
}

body.cc-standalone .cc-plan-chip.plan-free { background: var(--cc-elevated); color: var(--cc-muted); }
body.cc-standalone .cc-plan-chip.plan-basic { background: var(--cc-primary-soft); color: var(--cc-primary-hover); }
body.cc-standalone .cc-plan-chip.plan-pro { background: var(--cc-ok-soft); color: var(--cc-ok); }
body.cc-standalone .cc-plan-chip.plan-pro_plus { background: var(--cc-brand-soft); color: var(--cc-brand); }
body.cc-standalone .cc-plan-chip.plan-ultra { background: color-mix(in srgb, #a855f7 16%, transparent); color: #a855f7; }

html[data-cc-theme="dark"] body.cc-standalone .cc-plan-chip.plan-basic {
    color: var(--cc-primary);
}
html[data-cc-theme="dark"] body.cc-standalone .cc-plan-chip.plan-ultra {
    color: #d8b4fe;
    background: rgba(168, 85, 247, 0.16);
}

body.cc-standalone .cc-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 3px 10px;
    min-height: 24px;
    border-radius: 999px;
    border: 1px solid transparent;
    font-size: 0.72rem;
    font-weight: 650;
    line-height: 1.2;
    background: var(--cc-elevated);
    color: var(--cc-text);
}

body.cc-standalone .cc-chip-active {
    background: var(--cc-ok-soft);
    border-color: transparent;
    color: var(--cc-ok);
}

body.cc-standalone .cc-chip-active::before {
    content: "";
    width: 6px;
    height: 6px;
    border-radius: 999px;
    background: currentColor;
    flex-shrink: 0;
}

body.cc-standalone .cc-chip-muted {
    background: var(--cc-elevated);
    border-color: var(--cc-border);
    color: var(--cc-muted);
}

body.cc-standalone .cc-chip-warn {
    background: var(--cc-warn-soft);
    border-color: color-mix(in srgb, var(--cc-warn) 35%, var(--cc-border));
    color: var(--cc-warn);
}

body.cc-standalone .cc-chip-suspended {
    background: var(--cc-danger-soft);
    border-color: color-mix(in srgb, var(--cc-danger) 35%, var(--cc-border));
    color: var(--cc-danger);
}

html[data-cc-theme="dark"] body.cc-standalone .cc-chip-active {
    background: var(--cc-ok-soft);
    border-color: rgba(52, 211, 153, 0.35);
    color: var(--cc-ok);
}
html[data-cc-theme="dark"] body.cc-standalone .cc-chip-muted {
    background: rgba(148, 163, 184, 0.12);
    border-color: var(--cc-border);
    color: var(--cc-muted);
}
html[data-cc-theme="dark"] body.cc-standalone .cc-chip-warn {
    background: var(--cc-warn-soft);
    border-color: rgba(251, 191, 36, 0.35);
    color: var(--cc-warn);
}
html[data-cc-theme="dark"] body.cc-standalone .cc-chip-suspended {
    background: var(--cc-danger-soft);
    border-color: rgba(248, 113, 113, 0.35);
    color: var(--cc-danger);
}

body.cc-standalone .cc-link {
    display: inline;
    padding: 0;
    border: 0;
    background: transparent;
    color: var(--cc-primary) !important;
    font-weight: 650;
    font-size: inherit;
    text-decoration: none !important;
    cursor: pointer;
}

body.cc-standalone .cc-link:hover {
    color: var(--cc-primary-hover) !important;
    text-decoration: underline !important;
}

body.cc-standalone .cc-link-danger,
body.cc-standalone button.cc-link-danger,
body.cc-standalone a.cc-link-danger,
body.cc-standalone .cc-btn.cc-link-danger,
body.cc-standalone .cc-btn.cc-btn-ghost.cc-link-danger,
body.cc-standalone .cc-btn.cc-link-danger:hover,
body.cc-standalone .cc-btn.cc-link-danger:focus,
body.cc-standalone .cc-btn.cc-btn-ghost.cc-link-danger:hover,
body.cc-standalone .cc-btn.cc-btn-ghost.cc-link-danger:focus {
    color: var(--cc-danger) !important;
}

body.cc-standalone .cc-btn-revoke {
    color: var(--cc-danger) !important;
    font-weight: 650;
}

body.cc-standalone .cc-breadcrumb {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    color: var(--cc-muted);
    font-size: 0.78rem;
}

body.cc-standalone .cc-breadcrumb a {
    color: var(--cc-primary);
    text-decoration: none !important;
    font-weight: 650;
}

body.cc-standalone .cc-tabs,
body.cc-standalone .cc-settings-tabs {
    display: flex;
    gap: 4px;
    flex-wrap: wrap;
    padding: 4px;
    background: var(--cc-elevated);
    border-radius: var(--cc-radius-md);
    border: 1px solid var(--cc-border);
}

body.cc-standalone .cc-tab {
    padding: 8px 13px;
    border-radius: 8px;
    color: var(--cc-muted);
    text-decoration: none !important;
    font-weight: 650;
    font-size: 0.8rem;
    border: 1px solid transparent;
    transition: background var(--cc-ease), color var(--cc-ease);
}

body.cc-standalone .cc-tab:hover {
    color: var(--cc-primary);
    background: var(--cc-card);
}

body.cc-standalone .cc-tab.active {
    color: var(--cc-primary);
    background: var(--cc-card);
    border-color: color-mix(in srgb, var(--cc-primary) 15%, transparent);
    box-shadow: var(--cc-shadow-sm);
}

body.cc-standalone .cc-grid-2 {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
}

body.cc-standalone .cc-empty {
    padding: 28px 20px;
    text-align: center;
    color: var(--cc-muted);
    font-size: 0.875rem;
    line-height: 1.5;
}

body.cc-standalone .cc-muted-note {
    color: var(--cc-muted);
    font-size: 0.82rem;
    margin: 0 0 12px;
    line-height: 1.45;
}

body.cc-standalone .cc-muted {
    color: var(--cc-subtle);
    font-size: 0.78rem;
}

body.cc-standalone .cc-settings-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}

body.cc-standalone .cc-settings-card {
    display: block;
    padding: 14px 16px;
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius-md);
    text-decoration: none !important;
    color: inherit;
    background: var(--cc-card);
    transition: border-color var(--cc-ease), box-shadow var(--cc-ease);
}

body.cc-standalone .cc-settings-card:hover {
    border-color: color-mix(in srgb, var(--cc-primary) 35%, var(--cc-border));
    box-shadow: var(--cc-shadow-md);
}

body.cc-standalone .cc-settings-card strong {
    display: block;
    color: var(--cc-ink);
    margin-bottom: 4px;
}

body.cc-standalone .cc-settings-card span {
    color: var(--cc-muted);
    font-size: 0.8rem;
}

body.cc-standalone .cc-switch-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 12px 14px;
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius-sm);
    background: var(--cc-card);
    margin-bottom: 8px;
}

body.cc-standalone .cc-switch {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--cc-ink);
}

body.cc-standalone .cc-switch input {
    width: 16px;
    height: 16px;
    accent-color: var(--cc-primary);
}

body.cc-standalone .cc-pref-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 0;
    border-bottom: 1px solid var(--cc-border);
}

body.cc-standalone .cc-drop {
    position: relative;
    display: inline-block;
}

body.cc-standalone .cc-more {
    position: relative;
    display: inline-block;
}

body.cc-standalone .cc-more > summary {
    list-style: none;
    cursor: pointer;
}

body.cc-standalone .cc-more > summary::-webkit-details-marker {
    display: none;
}

body.cc-standalone .cc-drop-menu,
body.cc-standalone .cc-more-menu {
    position: absolute;
    right: 0;
    top: calc(100% + 6px);
    min-width: 210px;
    max-height: min(70vh, 360px);
    overflow-y: auto;
    background: var(--cc-card);
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius-md);
    box-shadow: var(--cc-shadow-lg);
    z-index: 20060;
    padding: 6px;
}

body.cc-standalone .cc-drop-menu.open,
body.cc-standalone .cc-more[open] .cc-more-menu {
    display: block;
}

body.cc-standalone .cc-drop-menu:not(.open):not(.cc-drop-fixed) {
    display: none;
}

body.cc-standalone .cc-drop-menu.cc-drop-fixed {
    position: fixed !important;
    right: auto !important;
    z-index: 20060 !important;
    display: block !important;
}

body.cc-standalone .cc-drop-item,
body.cc-standalone a.cc-drop-item {
    display: block;
    width: 100%;
    text-align: left;
    border: 0;
    background: transparent;
    padding: 8px 10px;
    border-radius: 8px;
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--cc-text) !important;
    text-decoration: none !important;
    cursor: pointer;
}

body.cc-standalone .cc-drop-item:hover {
    background: var(--cc-primary-soft);
}

body.cc-standalone .cc-drop-sep {
    height: 1px;
    margin: 4px 6px;
    background: var(--cc-border);
}

body.cc-standalone .cc-panel.cc-panel-has-drop,
body.cc-standalone .cc-panel.cc-panel-has-drop .table-responsive {
    overflow: visible !important;
}

body.cc-standalone .cc-icon-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    padding: 0;
    border: 1px solid var(--cc-border);
    border-radius: 8px;
    background: var(--cc-card);
    color: var(--cc-ink);
    cursor: pointer;
}

body.cc-standalone .cc-live-bar {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 14px;
    padding: 10px 14px;
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius-md);
    background: var(--cc-card);
    font-size: 0.8rem;
    color: var(--cc-muted);
}

body.cc-standalone .cc-live-dot.pulse {
    background: var(--cc-primary);
}

body.cc-standalone .cc-brand-sheet-tabs {
    display: flex;
    gap: 4px;
    flex-wrap: wrap;
    margin-bottom: 14px;
}

body.cc-standalone .cc-brand-sheet-tab {
    padding: 8px 12px;
    border-radius: 8px;
    border: 1px solid var(--cc-border);
    background: var(--cc-elevated);
    font-size: 0.78rem;
    font-weight: 650;
    color: var(--cc-muted);
    cursor: pointer;
    transition: background var(--cc-ease), border-color var(--cc-ease), color var(--cc-ease), transform var(--cc-ease);
}

body.cc-standalone .cc-brand-sheet-tab:hover {
    border-color: var(--cc-border-strong);
    color: var(--cc-ink);
}

body.cc-standalone .cc-brand-sheet-tab.is-active {
    background: var(--cc-primary-soft);
    border-color: color-mix(in srgb, var(--cc-primary) 30%, var(--cc-border));
    color: var(--cc-primary);
}

body.cc-standalone .cc-brand-sheet-facts.is-active {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}

body.cc-standalone .cc-brand-sheet-facts {
    display: none;
}

body.cc-standalone .cc-brand-sheet-head {
    display: flex;
    gap: 14px;
    align-items: flex-start;
    margin-bottom: 16px;
}

body.cc-standalone .cc-brand-sheet .cc-brand-avatar-lg {
    width: 56px;
    height: 56px;
    border-radius: 14px;
}

body.cc-standalone .cc-brand-sheet-metrics {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px;
    margin-bottom: 16px;
}

body.cc-standalone .cc-brand-sheet-metrics div {
    padding: 10px 12px;
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius-sm);
    background: var(--cc-elevated);
}

body.cc-standalone .cc-brand-sheet-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    justify-content: flex-end;
}

/* Premium brand dossier (detail modal) */
body.cc-standalone .cc-brand-dossier,
#ajaxModal .cc-brand-dossier {
    display: flex;
    flex-direction: column;
    gap: 0;
}

body.cc-standalone .cc-brand-dossier-hero,
#ajaxModal .cc-brand-dossier-hero {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(180px, 220px);
    gap: 16px;
    align-items: stretch;
    padding: 18px 18px 14px;
    border-bottom: 1px solid var(--cc-border);
}

body.cc-standalone .cc-brand-dossier-hero-main,
#ajaxModal .cc-brand-dossier-hero-main {
    display: flex;
    gap: 16px;
    align-items: flex-start;
    min-width: 0;
}

body.cc-standalone .cc-brand-avatar-xl,
#ajaxModal .cc-brand-avatar-xl {
    width: 76px;
    height: 76px;
    border-radius: 18px;
    flex: 0 0 auto;
    box-shadow: var(--cc-shadow-sm);
    border: 1px solid var(--cc-border);
    overflow: hidden;
    display: grid;
    place-items: center;
    background: linear-gradient(145deg, var(--cc-primary-soft), var(--cc-elevated));
    color: var(--cc-primary);
    font-size: 1.55rem;
    font-weight: 750;
}

body.cc-standalone .cc-brand-avatar-xl img,
#ajaxModal .cc-brand-avatar-xl img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

body.cc-standalone .cc-brand-dossier-copy,
#ajaxModal .cc-brand-dossier-copy {
    min-width: 0;
    flex: 1;
}

body.cc-standalone .cc-brand-dossier-title-row,
#ajaxModal .cc-brand-dossier-title-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px 10px;
    margin-bottom: 6px;
}

body.cc-standalone .cc-brand-dossier-name,
#ajaxModal .cc-brand-dossier-name {
    margin: 0;
    font-size: 1.28rem;
    line-height: 1.2;
    font-weight: 750;
    letter-spacing: -0.02em;
    color: var(--cc-ink);
}

body.cc-standalone .cc-brand-dossier-id-row,
#ajaxModal .cc-brand-dossier-id-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
}

body.cc-standalone .cc-brand-dossier-soft-id,
#ajaxModal .cc-brand-dossier-soft-id,
body.cc-standalone .cc-brand-dossier-fill,
#ajaxModal .cc-brand-dossier-fill {
    font-size: 0.72rem;
    color: var(--cc-subtle);
    font-weight: 600;
}

body.cc-standalone .cc-brand-dossier-chips,
#ajaxModal .cc-brand-dossier-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-bottom: 8px;
}

body.cc-standalone .cc-brand-dossier-chip,
#ajaxModal .cc-brand-dossier-chip {
    display: inline-flex;
    align-items: center;
    padding: 4px 9px;
    border-radius: 999px;
    border: 1px solid var(--cc-border);
    background: rgba(255, 255, 255, 0.72);
    color: var(--cc-muted);
    font-size: 0.7rem;
    font-weight: 650;
}

body.cc-standalone .cc-brand-dossier-lead,
#ajaxModal .cc-brand-dossier-lead {
    margin: 0;
    max-width: 52ch;
    font-size: 0.82rem;
    line-height: 1.45;
    color: var(--cc-muted);
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

body.cc-standalone .cc-brand-dossier-owner,
#ajaxModal .cc-brand-dossier-owner {
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 4px;
    padding: 14px 14px;
    border-radius: 14px;
    border: 1px solid var(--cc-border);
    background: rgba(255, 255, 255, 0.78);
    box-shadow: var(--cc-shadow-sm);
    min-width: 0;
}

body.cc-standalone .cc-brand-dossier-owner.is-empty,
#ajaxModal .cc-brand-dossier-owner.is-empty {
    background: var(--cc-elevated);
}

body.cc-standalone .cc-brand-dossier-owner-label,
#ajaxModal .cc-brand-dossier-owner-label {
    font-size: 0.64rem;
    font-weight: 750;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--cc-subtle);
}

body.cc-standalone .cc-brand-dossier-owner strong,
#ajaxModal .cc-brand-dossier-owner strong {
    font-size: 0.92rem;
    color: var(--cc-ink);
    overflow-wrap: anywhere;
}

body.cc-standalone .cc-brand-dossier-owner span,
#ajaxModal .cc-brand-dossier-owner span {
    font-size: 0.74rem;
    color: var(--cc-muted);
    overflow-wrap: anywhere;
}

body.cc-standalone .cc-brand-dossier-owner-id,
#ajaxModal .cc-brand-dossier-owner-id {
    font-variant-numeric: tabular-nums;
    font-weight: 650;
}

body.cc-standalone .cc-brand-dossier-metrics,
#ajaxModal .cc-brand-dossier-metrics {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px;
    padding: 14px 18px;
}

body.cc-standalone .cc-brand-dossier-metric,
#ajaxModal .cc-brand-dossier-metric {
    padding: 12px 14px;
    border-radius: 12px;
    border: 1px solid var(--cc-border);
    background: rgba(255, 255, 255, 0.86);
    box-shadow: var(--cc-shadow-sm);
    transition: transform var(--cc-ease), box-shadow var(--cc-ease);
}

body.cc-standalone .cc-brand-dossier-metric:hover,
#ajaxModal .cc-brand-dossier-metric:hover {
    transform: translateY(-1px);
    box-shadow: var(--cc-shadow-md);
}

body.cc-standalone .cc-brand-dossier-metric.is-accent,
#ajaxModal .cc-brand-dossier-metric.is-accent {
    background: linear-gradient(160deg, var(--cc-primary-tint), rgba(255, 255, 255, 0.9));
    border-color: color-mix(in srgb, var(--cc-primary) 22%, var(--cc-border));
}

body.cc-standalone .cc-brand-dossier-metric strong,
#ajaxModal .cc-brand-dossier-metric strong {
    display: block;
    font-size: 1.18rem;
    line-height: 1.1;
    font-weight: 780;
    letter-spacing: -0.02em;
    color: var(--cc-ink);
}

body.cc-standalone .cc-brand-dossier-metric span,
#ajaxModal .cc-brand-dossier-metric span {
    display: block;
    margin-top: 4px;
    font-size: 0.7rem;
    font-weight: 650;
    color: var(--cc-muted);
}

body.cc-standalone .cc-brand-dossier-tabs,
#ajaxModal .cc-brand-dossier-tabs {
    margin: 0 18px 0;
    padding: 4px;
    border-radius: 12px;
    background: var(--cc-elevated);
    border: 1px solid var(--cc-border);
}

body.cc-standalone .cc-brand-dossier-tabs .cc-brand-sheet-tab,
#ajaxModal .cc-brand-dossier-tabs .cc-brand-sheet-tab {
    border: 0;
    background: transparent;
    border-radius: 9px;
    padding: 8px 12px;
}

body.cc-standalone .cc-brand-dossier-tabs .cc-brand-sheet-tab.is-active,
#ajaxModal .cc-brand-dossier-tabs .cc-brand-sheet-tab.is-active {
    background: var(--cc-surface);
    color: var(--cc-ink);
    box-shadow: var(--cc-shadow-sm);
}

body.cc-standalone .cc-brand-dossier-panel,
#ajaxModal .cc-brand-dossier-panel {
    display: none;
    padding: 14px 18px 18px;
}

body.cc-standalone .cc-brand-dossier-panel.is-active,
#ajaxModal .cc-brand-dossier-panel.is-active {
    display: block;
    animation: ccBrandPanelIn 220ms var(--cc-ease);
}

@keyframes ccBrandPanelIn {
    from { opacity: 0; transform: translateY(4px); }
    to { opacity: 1; transform: translateY(0); }
}

body.cc-standalone .cc-brand-dossier-panel-head,
#ajaxModal .cc-brand-dossier-panel-head {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 12px;
}

body.cc-standalone .cc-brand-dossier-panel-head strong,
#ajaxModal .cc-brand-dossier-panel-head strong {
    font-size: 0.84rem;
    font-weight: 750;
    color: var(--cc-ink);
}

body.cc-standalone .cc-brand-dossier-panel-head span,
#ajaxModal .cc-brand-dossier-panel-head span {
    font-size: 0.72rem;
    color: var(--cc-subtle);
}

body.cc-standalone .cc-brand-dossier-grid,
#ajaxModal .cc-brand-dossier-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}

body.cc-standalone .cc-brand-dossier-fact,
#ajaxModal .cc-brand-dossier-fact {
    min-width: 0;
    padding: 12px 13px;
    border-radius: 12px;
    border: 1px solid var(--cc-border);
    background: rgba(255, 255, 255, 0.88);
    transition: border-color var(--cc-ease), box-shadow var(--cc-ease);
}

body.cc-standalone .cc-brand-dossier-fact:hover,
#ajaxModal .cc-brand-dossier-fact:hover {
    border-color: var(--cc-border-strong);
    box-shadow: var(--cc-shadow-sm);
}

body.cc-standalone .cc-brand-dossier-fact.is-wide,
#ajaxModal .cc-brand-dossier-fact.is-wide {
    grid-column: 1 / -1;
}

body.cc-standalone .cc-brand-dossier-fact.is-empty,
#ajaxModal .cc-brand-dossier-fact.is-empty {
    background: color-mix(in srgb, var(--cc-elevated) 70%, transparent);
}

body.cc-standalone .cc-brand-dossier-fact-label,
#ajaxModal .cc-brand-dossier-fact-label {
    display: block;
    margin-bottom: 5px;
    font-size: 0.64rem;
    font-weight: 750;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: var(--cc-subtle);
}

body.cc-standalone .cc-brand-dossier-fact-value,
#ajaxModal .cc-brand-dossier-fact-value {
    font-size: 0.88rem;
    line-height: 1.4;
    color: var(--cc-ink);
    overflow-wrap: anywhere;
}

body.cc-standalone .cc-brand-dossier-fact-value.is-mono,
#ajaxModal .cc-brand-dossier-fact-value.is-mono {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 0.82rem;
    letter-spacing: 0.01em;
}

body.cc-standalone .cc-brand-dossier-fact-value em,
#ajaxModal .cc-brand-dossier-fact-value em {
    font-style: normal;
    color: var(--cc-subtle);
}

body.cc-standalone .cc-brand-dossier-fact-value a,
#ajaxModal .cc-brand-dossier-fact-value a {
    color: var(--cc-primary);
    text-decoration: none;
    font-weight: 650;
}

body.cc-standalone .cc-brand-dossier-fact-value a:hover,
#ajaxModal .cc-brand-dossier-fact-value a:hover {
    text-decoration: underline;
}

body.cc-standalone .cc-brand-dossier-multiline,
#ajaxModal .cc-brand-dossier-multiline {
    white-space: pre-line;
}

@media (max-width: 760px) {
    body.cc-standalone .cc-brand-dossier-hero,
    #ajaxModal .cc-brand-dossier-hero {
        grid-template-columns: 1fr;
    }

    body.cc-standalone .cc-brand-dossier-metrics,
    #ajaxModal .cc-brand-dossier-metrics,
    body.cc-standalone .cc-brand-dossier-grid,
    #ajaxModal .cc-brand-dossier-grid {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 520px) {
    body.cc-standalone .cc-brand-dossier-metrics,
    #ajaxModal .cc-brand-dossier-metrics,
    body.cc-standalone .cc-brand-dossier-grid,
    #ajaxModal .cc-brand-dossier-grid {
        grid-template-columns: 1fr;
    }

    body.cc-standalone .cc-brand-dossier-hero-main,
    #ajaxModal .cc-brand-dossier-hero-main {
        flex-direction: column;
    }
}

/* Access detail dossier rows */
body.cc-standalone .cc-access-dossier-list,
#ajaxModal .cc-access-dossier-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

body.cc-standalone .cc-access-dossier-row,
#ajaxModal .cc-access-dossier-row {
    display: grid;
    grid-template-columns: 40px minmax(0, 1fr) auto auto;
    gap: 12px;
    align-items: center;
    padding: 12px 13px;
    border: 1px solid var(--cc-border);
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.9);
    transition: border-color var(--cc-ease), box-shadow var(--cc-ease), transform var(--cc-ease);
}

body.cc-standalone .cc-access-dossier-row:hover,
#ajaxModal .cc-access-dossier-row:hover {
    border-color: var(--cc-border-strong);
    box-shadow: var(--cc-shadow-sm);
    transform: translateY(-1px);
}

body.cc-standalone .cc-access-dossier-modmark,
#ajaxModal .cc-access-dossier-modmark {
    width: 40px;
    height: 40px;
    border-radius: 11px;
    display: grid;
    place-items: center;
    font-size: 0.86rem;
    font-weight: 750;
    color: var(--cc-primary);
    background: var(--cc-primary-soft);
    border: 1px solid color-mix(in srgb, var(--cc-primary) 18%, var(--cc-border));
}

body.cc-standalone .cc-access-dossier-modmark.is-user,
#ajaxModal .cc-access-dossier-modmark.is-user {
    color: var(--cc-ok);
    background: var(--cc-ok-soft);
    border-color: color-mix(in srgb, var(--cc-ok) 22%, var(--cc-border));
}

body.cc-standalone .cc-access-dossier-modcopy,
#ajaxModal .cc-access-dossier-modcopy {
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 2px;
}

body.cc-standalone .cc-access-dossier-modcopy strong,
#ajaxModal .cc-access-dossier-modcopy strong {
    font-size: 0.9rem;
    font-weight: 700;
    color: var(--cc-ink);
    overflow-wrap: anywhere;
}

body.cc-standalone .cc-access-dossier-modcopy span,
#ajaxModal .cc-access-dossier-modcopy span {
    font-size: 0.74rem;
    color: var(--cc-muted);
    overflow-wrap: anywhere;
}

body.cc-standalone .cc-access-dossier-actions,
#ajaxModal .cc-access-dossier-actions {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 6px;
    flex-wrap: wrap;
}

@media (max-width: 640px) {
    body.cc-standalone .cc-access-dossier-row,
    #ajaxModal .cc-access-dossier-row {
        grid-template-columns: 40px minmax(0, 1fr);
    }

    body.cc-standalone .cc-access-dossier-row > .cc-chip,
    body.cc-standalone .cc-access-dossier-row > [class*="cc-status"],
    #ajaxModal .cc-access-dossier-row > .cc-chip,
    #ajaxModal .cc-access-dossier-row > [class*="cc-status"],
    body.cc-standalone .cc-access-dossier-actions,
    #ajaxModal .cc-access-dossier-actions {
        grid-column: 2;
        justify-self: start;
    }
}

body.cc-standalone .cc-surface-section {
    padding: 14px 16px;
    border-bottom: 1px solid var(--cc-border);
}

body.cc-standalone .cc-split-2 {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}

body.cc-standalone .cc-section-block {
    background: var(--cc-elevated);
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius-md);
    padding: 12px 13px;
}

body.cc-standalone .cc-spark,
body.cc-standalone .cc-bar-list,
body.cc-standalone .cc-feed,
body.cc-standalone .cc-app-grid {
    min-width: 0;
}

body.cc-standalone .cc-app-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 12px;
}

body.cc-standalone .cc-app-card {
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius-md);
    background: var(--cc-card);
    padding: 14px;
}

body.cc-standalone .cc-toolbar {
    display: flex;
    gap: 6px;
    flex-wrap: wrap;
    align-items: center;
}

body.cc-standalone .cc-mon-rail,
body.cc-standalone .cc-mon-hstrip,
body.cc-standalone .cc-mon-boards,
body.cc-standalone .cc-mon-hero,
body.cc-standalone .cc-mon-hblocks,
body.cc-standalone .cc-mon-diff,
body.cc-standalone .cc-mon-stream {
    min-width: 0;
}

body.cc-standalone .cc-mon-rail {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: 10px;
    margin-bottom: 14px;
}

body.cc-standalone .cc-mon-rail-card {
    position: relative;
    padding: 12px 14px 12px 16px;
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius-md);
    background: var(--cc-card);
    overflow: hidden;
}

body.cc-standalone .cc-mon-rail-card::before {
    content: "";
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 3px;
    background: var(--cc-primary);
}

body.cc-standalone .cc-mon-rail-card.tone-indigo::before { background: var(--cc-chart-5); }
body.cc-standalone .cc-mon-rail-card.tone-violet::before { background: var(--cc-primary); }
body.cc-standalone .cc-mon-rail-card.tone-emerald::before { background: var(--cc-ok); }
body.cc-standalone .cc-mon-rail-card.tone-amber::before { background: var(--cc-brand); }
body.cc-standalone .cc-mon-rail-card.tone-sky::before { background: var(--cc-accent); }
body.cc-standalone .cc-mon-rail-card.tone-rose::before { background: var(--cc-danger); }

body.cc-standalone .cc-mon-hstrip {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius-md);
    overflow: hidden;
}

body.cc-standalone .cc-mon-boards {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius-md);
}

body.cc-standalone .cc-mon-stream {
    max-height: 520px;
    overflow: auto;
}

body.cc-standalone a.cc-mon-stream-item {
    display: flex;
    gap: 10px;
    padding: 10px 8px;
    border-bottom: 1px solid var(--cc-border);
    color: inherit !important;
    text-decoration: none !important;
}

body.cc-standalone a.cc-mon-stream-item:hover {
    background: var(--cc-primary-soft);
}

body.cc-standalone .cc-mon-diff-col pre {
    margin: 0;
    padding: 10px;
    max-height: 220px;
    overflow: auto;
    font-size: 0.72rem;
    background: #0b1220;
    color: #e2e8f0;
}

body.cc-standalone .cc-btn:focus-visible,
body.cc-standalone .cc-side-link:focus-visible,
body.cc-standalone .cc-link:focus-visible,
body.cc-standalone .cc-brand-sheet-tab:focus-visible {
    outline: 2px solid var(--cc-primary);
    outline-offset: 2px;
}

body.cc-standalone .cc-cell-clip {
    max-width: 200px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

body.cc-standalone .cc-user-stack {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

body.cc-standalone .cc-access-chips span {
    display: inline-flex;
    align-items: center;
    min-height: 24px;
    padding: 2px 8px;
    border-radius: 999px;
    background: var(--cc-elevated);
    border: 1px solid var(--cc-border);
    font-size: 0.75rem;
}

body.cc-standalone .cc-row-actions {
    display: inline-flex;
    gap: 6px;
    align-items: center;
}

body.cc-standalone .cc-filter-row > .cc-filter-search,
body.cc-standalone .cc-filter-row > .cc-search {
    flex: 1 1 180px;
    min-width: 120px;
}

body.cc-standalone .cc-filter-row > .cc-search-wide {
    flex: 2 1 280px;
    min-width: 160px;
}

body.cc-standalone .cc-filter-row > .cc-select,
body.cc-standalone .cc-filter-row > .cc-input {
    flex: 0 1 148px;
    min-width: 120px;
    max-width: 180px;
    height: var(--cc-control-h);
}

body.cc-standalone .cc-actions-wrap {
    position: relative;
}

body.cc-standalone .cc-section-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 10px;
}

body.cc-standalone .cc-section-head h2 {
    margin: 0;
    font-family: var(--cc-display);
    font-size: 0.88rem;
    font-weight: 700;
    color: var(--cc-ink);
}

body.cc-standalone .cc-surface-section-last {
    border-bottom: 0;
}

body.cc-standalone .cc-stat-row {
    display: flex;
    gap: 14px;
    flex-wrap: wrap;
    font-size: 0.82rem;
    color: var(--cc-muted);
}

body.cc-standalone .cc-stat-row strong {
    color: var(--cc-ink);
}

body.cc-standalone .cc-bullet-list {
    margin: 0 0 14px;
    padding-left: 18px;
    color: var(--cc-muted);
    font-size: 0.84rem;
    line-height: 1.55;
}

body.cc-standalone .cc-access-block h3 {
    margin: 0 0 8px;
    font-size: 0.88rem;
    color: var(--cc-ink);
}

body.cc-standalone .cc-bar-row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(0, 2fr);
    gap: 10px;
    align-items: center;
}

body.cc-standalone .cc-bar-track {
    height: 8px;
    border-radius: 999px;
    background: var(--cc-elevated);
    overflow: hidden;
}

body.cc-standalone .cc-bar-fill {
    height: 100%;
    border-radius: inherit;
    background: var(--cc-primary);
}

body.cc-standalone .cc-feed-item {
    display: flex;
    gap: 10px;
    padding: 10px 0;
    border-bottom: 1px solid var(--cc-border);
}

body.cc-standalone .cc-feed-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    margin-top: 6px;
    background: var(--cc-primary);
    flex-shrink: 0;
}

body.cc-standalone .cc-spark {
    display: flex;
    align-items: flex-end;
    gap: 3px;
    height: 36px;
}

body.cc-standalone .cc-spark span {
    flex: 1;
    min-width: 4px;
    border-radius: 3px 3px 0 0;
    background: color-mix(in srgb, var(--cc-primary) 55%, var(--cc-border));
}

body.cc-standalone .cc-settings-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

body.cc-standalone .cc-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
}

body.cc-standalone .cc-live-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: var(--cc-subtle);
}

body.cc-standalone .cc-live-toggle {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-left: auto;
}

/* Hidden modal trigger — row click opens detail without a visible Open button */
body.cc-standalone .cc-brand-open-trigger,
body.cc-standalone .cc-row-open-trigger {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    white-space: nowrap;
    border: 0;
}

body.cc-standalone tr.cc-row-open,
body.cc-standalone tr.cc-brand-open-row {
    cursor: pointer;
    position: relative;
}

body.cc-standalone tr.cc-row-open:hover > td,
body.cc-standalone tr.cc-brand-open-row:hover > td {
    background: var(--cc-primary-soft);
}

body.cc-standalone .cc-action-row {
    display: inline-flex !important;
    flex-direction: row !important;
    flex-wrap: nowrap !important;
    align-items: center;
    justify-content: flex-end;
    gap: 6px;
}

body.cc-standalone .cc-panel.cc-panel-compact .cc-panel-head {
    padding: 8px 12px;
    min-height: 0;
}

body.cc-standalone .cc-panel.cc-panel-compact .cc-table th,
body.cc-standalone .cc-panel.cc-panel-compact .cc-table td {
    padding: 5px 10px;
}

body.cc-standalone .cc-filter-bar.cc-filter-bar-compact {
    padding: 8px 12px;
}

body.cc-standalone .cc-filter-bar.cc-filter-bar-compact .cc-filter-bar-top {
    display: none;
}

body.cc-standalone .cc-filter-bar.cc-filter-bar-compact .cc-filter-row {
    align-items: center;
    gap: 8px;
}

body.cc-standalone .cc-filter-bar.cc-filter-bar-compact .cc-select,
body.cc-standalone .cc-filter-bar.cc-filter-bar-compact .cc-search {
    min-height: 34px;
    height: 34px;
}

body.cc-standalone a.cc-kpi-card {
    text-decoration: none !important;
    color: inherit;
    cursor: pointer;
}

body.cc-standalone a.cc-kpi-card:hover {
    border-color: var(--cc-primary);
    box-shadow: var(--cc-shadow-md);
}

body.cc-standalone a.cc-kpi-card.is-active {
    border-color: var(--cc-primary);
    box-shadow: var(--cc-shadow-md);
    outline: 2px solid color-mix(in srgb, var(--cc-primary) 35%, transparent);
    outline-offset: 1px;
}

body.cc-standalone .cc-brand-sheet-id strong {
    font-size: 1.05rem;
    font-weight: 680;
    color: var(--cc-ink);
}

body.cc-standalone .cc-brand-sheet-facts dt {
    font-size: 0.65rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: var(--cc-subtle);
}

body.cc-standalone .cc-brand-sheet-facts dd {
    margin: 2px 0 10px;
    font-size: 0.84rem;
    color: var(--cc-text);
}

body.cc-standalone .cc-brand-sheet-empty {
    color: var(--cc-muted);
    font-style: italic;
}

body.cc-standalone .cc-brand-sheet-owner {
    font-size: 0.78rem;
    color: var(--cc-muted);
}

body.cc-standalone .cc-brand-sheet-owner.is-empty {
    color: var(--cc-subtle);
}

body.cc-standalone .cc-brand-sheet-metrics strong {
    display: block;
    font-size: 1rem;
    font-weight: 700;
    color: var(--cc-ink);
}

body.cc-standalone .cc-brand-sheet-metrics span {
    font-size: 0.72rem;
    color: var(--cc-muted);
}

body.cc-standalone .cc-id,
body.cc-standalone .cc-mono-id {
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
    word-break: break-word;
}

body.cc-standalone .cc-brand-id-chip.cc-id,
body.cc-standalone code.cc-brand-id-chip {
    max-width: 100%;
}

body.cc-standalone .cc-brand-profile {
    display: flex;
    gap: 16px;
    align-items: flex-start;
    flex-wrap: wrap;
    margin-bottom: 14px;
}

body.cc-standalone .cc-brand-logo-box {
    width: 72px;
    height: 72px;
    border-radius: 12px;
    border: 1px solid var(--cc-border);
    background: var(--cc-elevated);
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

body.cc-standalone .cc-brand-logo-box img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

body.cc-standalone .cc-brand-logo-empty {
    font-size: 0.72rem;
    color: var(--cc-subtle);
}

body.cc-standalone .cc-brand-profile-name {
    font-weight: 700;
    font-size: 1.05rem;
    color: var(--cc-ink);
}

body.cc-standalone .cc-brand-profile-meta {
    color: var(--cc-muted);
    font-size: 0.86rem;
}

body.cc-standalone .cc-detail-fields {
    row-gap: 10px;
}

body.cc-standalone .cc-detail-fields > [class*="col-"] > strong {
    display: block;
    font-size: 0.68rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: var(--cc-subtle);
    margin-bottom: 2px;
}

body.cc-standalone .cc-panel-spaced {
    margin-bottom: 16px;
}

body.cc-standalone .cc-kpi-value.is-text {
    font-size: 1.1rem;
}

body.cc-standalone .cc-empty.is-compact {
    padding: 12px;
}

body.cc-standalone .cc-empty.is-loose {
    padding: 18px;
}

body.cc-standalone .cc-panel-note {
    margin: 0 12px 12px;
}

body.cc-standalone .cc-muted-note.is-flush {
    margin: 0 0 14px;
}

body.cc-standalone .cc-muted-note.is-tight {
    margin: 0 0 10px;
}

body.cc-standalone .cc-section-head.is-loose {
    margin-bottom: 12px;
}

body.cc-standalone .cc-select-inline {
    width: auto;
    min-width: 150px;
}

body.cc-standalone .cc-chip-hidden {
    display: none;
}

body.cc-standalone .cc-label-inline {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin: 0;
}

body.cc-standalone .cc-chip-list {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
    margin-bottom: 4px;
}

body.cc-standalone .cc-meta-line {
    color: var(--cc-muted);
    font-size: 0.72rem;
}

body.cc-standalone .cc-app-card-head {
    display: flex;
    justify-content: space-between;
    gap: 8px;
    align-items: flex-start;
}

body.cc-standalone .cc-app-card h3 {
    margin: 0;
    font-family: var(--cc-display);
    font-size: 0.92rem;
    font-weight: 700;
    color: var(--cc-ink);
}

body.cc-standalone .cc-app-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 12px;
    margin: 8px 0 10px;
    font-size: 0.78rem;
    color: var(--cc-muted);
}

body.cc-standalone .cc-section-title {
    margin: 0 0 6px;
    font-family: var(--cc-display);
    font-size: 0.95rem;
    font-weight: 700;
    color: var(--cc-ink);
}

body.cc-standalone .cc-section-lead {
    margin: 0;
    color: var(--cc-muted);
    font-size: 0.86rem;
    line-height: 1.45;
}

body.cc-standalone .cc-table .cc-col-logo {
    width: 40px;
}

body.cc-standalone .cc-feed-title {
    font-weight: 650;
    font-size: 0.84rem;
    color: var(--cc-ink);
}

body.cc-standalone .cc-feed-meta {
    font-size: 0.75rem;
    color: var(--cc-muted);
}

body.cc-standalone .cc-feed-time {
    margin-left: auto;
    flex-shrink: 0;
    font-size: 0.72rem;
    color: var(--cc-subtle);
    white-space: nowrap;
}

body.cc-standalone .cc-feed-item {
    align-items: flex-start;
}

body.cc-standalone .cc-toolbar-row {
    margin-top: 14px;
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
}

body.cc-standalone .cc-module-multi {
    display: flex;
    flex-direction: column;
    gap: 8px;
    max-width: 520px;
}

body.cc-standalone .cc-module-multi-item {
    display: flex;
    gap: 8px;
    align-items: flex-start;
}

/* Application access toggles — NEVER apply to <tr>/<td> */
body.cc-standalone .cc-branch-toggle {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 12px;
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius-sm);
    background: var(--cc-elevated);
}

body.cc-standalone .cc-branch-toggle + .cc-branch-toggle {
    margin-top: 8px;
}

body.cc-standalone .cc-branch-switch-note {
    font-size: 0.78rem;
    color: var(--cc-muted);
}

body.cc-standalone .cc-ios-stack {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

body.cc-standalone .cc-ios-stack .cc-kpi-strip {
    padding-bottom: 0;
}

body.cc-standalone .cc-surface .cc-ios-stack .cc-panel + .cc-panel,
body.cc-standalone .cc-surface .cc-ios-stack .cc-kpi-strip + .cc-panel {
    margin-top: 0;
}

body.cc-standalone .cc-kpi-strip.cols-4 > .cc-kpi-card,
body.cc-standalone .cc-kpi-strip.cols-4 > a.cc-kpi-card {
    flex: 1 1 calc(25% - 12px);
    min-width: 168px;
}

body.cc-standalone .cc-ios-stack .cc-panel-filters {
    border-bottom: 0;
}

body.cc-standalone .cc-overview-cols.is-single {
    grid-template-columns: 1fr;
}

@media (max-width: 768px) {
    body.cc-standalone .cc-kpi-strip.cols-4 > .cc-kpi-card,
    body.cc-standalone .cc-kpi-strip.cols-4 > a.cc-kpi-card {
        flex: 1 1 calc(50% - 12px);
        min-width: calc(50% - 12px);
    }
}

/* Colorful KPI tiles — label, number, icon on the right */
body.cc-standalone .cc-kpi-card.cc-kpi-vivid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    align-items: center;
    gap: 8px;
    box-sizing: border-box;
    min-height: 0;
    padding: 7px 10px 7px 11px;
    border: 0;
    color: #fff;
    box-shadow: 0 1px 2px rgba(28, 42, 74, 0.08);
    overflow: hidden;
}

body.cc-standalone .cc-kpi-card.cc-kpi-vivid::before,
body.cc-standalone .cc-kpi-card.cc-kpi-vivid::after {
    display: none;
}

body.cc-standalone .cc-kpi-card.cc-kpi-vivid .cc-kpi-copy {
    position: relative;
    z-index: 1;
    display: flex;
    flex-direction: column;
    gap: 1px;
    min-width: 0;
}

body.cc-standalone .cc-kpi-card.cc-kpi-vivid .cc-kpi-label,
body.cc-standalone .cc-kpi-card.cc-kpi-vivid .cc-kpi-value,
body.cc-standalone .cc-kpi-card.cc-kpi-vivid .cc-kpi-meta {
    color: #fff;
}

body.cc-standalone .cc-kpi-card.cc-kpi-vivid .cc-kpi-label {
    font-size: 0.78rem;
    font-weight: 600;
    letter-spacing: 0.01em;
    text-transform: none;
    opacity: 0.92;
}

body.cc-standalone .cc-kpi-card.cc-kpi-vivid .cc-kpi-value {
    font-size: 1.2rem;
    font-weight: 700;
    letter-spacing: -0.04em;
    line-height: 1;
}

body.cc-standalone .cc-kpi-card.cc-kpi-vivid .cc-kpi-meta {
    font-size: 0.72rem;
    font-weight: 500;
    opacity: 0.84;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

body.cc-standalone .cc-kpi-card.cc-kpi-vivid .cc-kpi-icon {
    position: relative;
    z-index: 1;
    width: 28px;
    height: 28px;
    flex: 0 0 28px;
    border: 0;
    border-radius: 8px;
    background: rgba(255, 255, 255, 0.18);
    color: #fff;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.28);
}

body.cc-standalone .cc-kpi-card.cc-kpi-vivid .cc-kpi-icon svg,
body.cc-standalone .cc-kpi-card.cc-kpi-vivid .cc-kpi-icon .feather {
    width: 14px !important;
    height: 14px !important;
    stroke: #fff !important;
}

body.cc-standalone .cc-kpi-card.cc-kpi-vivid.tone-blue {
    background: linear-gradient(135deg, #4d8dff 0%, #2f62e8 100%);
}
body.cc-standalone .cc-kpi-card.cc-kpi-vivid.tone-teal {
    background: linear-gradient(135deg, #2ec4b6 0%, #149e96 100%);
}
body.cc-standalone .cc-kpi-card.cc-kpi-vivid.tone-amber {
    background: linear-gradient(135deg, #f0a04b 0%, #d97828 100%);
}
body.cc-standalone .cc-kpi-card.cc-kpi-vivid.tone-rose {
    background: linear-gradient(135deg, #ff7d8a 0%, #e25568 100%);
}
body.cc-standalone .cc-kpi-card.cc-kpi-vivid.tone-sky {
    background: linear-gradient(135deg, #5aa7ff 0%, #3b78f0 100%);
}
body.cc-standalone .cc-kpi-card.cc-kpi-vivid.tone-coral {
    background: linear-gradient(135deg, #f08d52 0%, #dc6430 100%);
}
body.cc-standalone .cc-kpi-card.cc-kpi-vivid.tone-indigo {
    background: linear-gradient(135deg, #7b86ff 0%, #5560e6 100%);
}
body.cc-standalone .cc-kpi-card.cc-kpi-vivid.tone-violet {
    background: linear-gradient(135deg, #a78bfa 0%, #7c5ce0 100%);
}

body.cc-standalone a.cc-kpi-card.cc-kpi-vivid,
body.cc-standalone a.cc-kpi-card.cc-kpi-vivid:hover {
    color: #fff !important;
    text-decoration: none !important;
}

body.cc-standalone .cc-kpi-card.cc-kpi-vivid:hover,
body.cc-standalone .cc-kpi-strip.cc-bento .cc-kpi-card.cc-kpi-vivid:hover {
    border-color: transparent;
    box-shadow: 0 2px 6px rgba(28, 42, 74, 0.1);
}

body.cc-standalone .cc-kpi-card.cc-kpi-vivid.is-active {
    outline: 2px solid rgba(255, 255, 255, 0.7);
    outline-offset: 2px;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-kpi-card.cc-kpi-vivid,
html[data-cc-theme="dark"] body.cc-standalone .cc-kpi-card.cc-kpi-vivid .cc-kpi-label,
html[data-cc-theme="dark"] body.cc-standalone .cc-kpi-card.cc-kpi-vivid .cc-kpi-value,
html[data-cc-theme="dark"] body.cc-standalone .cc-kpi-card.cc-kpi-vivid .cc-kpi-meta {
    color: #fff !important;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-kpi-card.cc-kpi-vivid .cc-kpi-icon {
    background: rgba(255, 255, 255, 0.18) !important;
    border-color: transparent !important;
    color: #fff !important;
}
