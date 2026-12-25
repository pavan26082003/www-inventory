/* Control Center — premium charts & data visuals */

body.cc-standalone .cc-chart-stage {
    display: grid;
    grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr);
    gap: 14px;
    margin: 0 0 16px;
    width: 100%;
}

body.cc-standalone .cc-chart-panel {
    position: relative;
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius-xl);
    background:
        linear-gradient(165deg, var(--cc-surface-glass), var(--cc-card)),
        var(--cc-card);
    box-shadow: var(--cc-shadow-md);
    overflow: hidden;
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
}

body.cc-standalone .cc-chart-panel::before {
    content: "";
    position: absolute;
    inset: 0 0 auto 0;
    height: 3px;
    background: linear-gradient(90deg, var(--cc-primary), var(--cc-accent), var(--cc-teal));
    opacity: 0.9;
    pointer-events: none;
}

body.cc-standalone .cc-chart-panel .cc-panel-head {
    background: transparent !important;
    border-bottom: 1px solid var(--cc-border);
    padding: 14px 16px;
    min-height: 52px;
}

body.cc-standalone .cc-chart-panel .cc-panel-head h2 {
    font-size: 0.95rem;
    font-weight: 700;
    letter-spacing: -0.01em;
}

body.cc-standalone .cc-chart-panel .cc-panel-head .cc-muted-note {
    margin: 0 !important;
    font-size: 0.75rem;
}

body.cc-standalone .cc-chart-body {
    position: relative;
    padding: 12px 14px 16px;
    min-height: 260px;
}

body.cc-standalone .cc-chart-body.is-donut {
    min-height: 280px;
    display: flex;
    align-items: center;
    justify-content: center;
}

body.cc-standalone .cc-chart-canvas-wrap {
    position: relative;
    width: 100%;
    height: 240px;
}

body.cc-standalone .cc-chart-body.is-donut .cc-chart-canvas-wrap {
    width: min(100%, 280px);
    height: 240px;
}

body.cc-standalone .cc-chart-empty {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 220px;
    color: var(--cc-muted);
    font-size: 0.875rem;
}

body.cc-standalone .cc-kpi-card {
    position: relative;
    isolation: isolate;
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius-lg);
    background:
        linear-gradient(160deg, var(--cc-surface-glass) 0%, var(--cc-card) 70%),
        var(--cc-card);
    box-shadow: var(--cc-shadow-sm);
    overflow: hidden;
    transition: transform var(--cc-ease), box-shadow var(--cc-ease), border-color var(--cc-ease);
    text-decoration: none;
    color: inherit;
}

body.cc-standalone a.cc-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--cc-shadow-md);
    border-color: var(--cc-border-strong);
}

body.cc-standalone .cc-kpi-card::after {
    content: "";
    position: absolute;
    inset: auto -20% -40% auto;
    width: 120px;
    height: 120px;
    border-radius: 50%;
    background: radial-gradient(circle, var(--cc-primary-soft), transparent 70%);
    opacity: 0.7;
    pointer-events: none;
    z-index: 0;
}

body.cc-standalone .cc-kpi-card > * {
    position: relative;
    z-index: 1;
}

body.cc-standalone .cc-kpi-value {
    font-family: var(--cc-display);
    font-variant-numeric: tabular-nums;
    letter-spacing: -0.03em;
    color: var(--cc-ink);
}

body.cc-standalone .cc-kpi-spark {
    display: none;
}

body.cc-standalone .cc-kpi-card {
    padding-right: 68px;
}

body.cc-standalone .cc-kpi-card > .cc-kpi-card-top {
    position: static;
}

body.cc-standalone .cc-kpi-card .cc-kpi-icon {
    position: absolute;
    top: 50%;
    right: 14px;
    z-index: 2;
    width: 44px;
    height: 44px;
    margin: 0;
    border-radius: 14px;
    transform: translateY(-50%);
    background: color-mix(in srgb, currentColor 14%, var(--cc-card));
}

body.cc-standalone .cc-kpi-card .cc-kpi-icon svg,
body.cc-standalone .cc-kpi-card .cc-kpi-icon .feather {
    width: 20px !important;
    height: 20px !important;
}

body.cc-standalone .cc-kpi-card.tone-amber::after { background: radial-gradient(circle, var(--cc-brand-soft), transparent 70%); }
body.cc-standalone .cc-kpi-card.tone-sky::after { background: radial-gradient(circle, var(--cc-accent-soft), transparent 70%); }
body.cc-standalone .cc-kpi-card.tone-emerald::after { background: radial-gradient(circle, var(--cc-primary-soft), transparent 70%); }
body.cc-standalone .cc-kpi-card.tone-violet::after { background: radial-gradient(circle, var(--cc-primary-soft), transparent 70%); }

body.cc-standalone .cc-surface .cc-panel {
    background: var(--cc-surface-glass);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border-radius: var(--cc-radius-xl);
}

html[data-cc-theme="dark"] body.cc-standalone .cc-surface .cc-panel {
    background: var(--cc-surface-glass);
}

body.cc-standalone .cc-legend-row {
    display: flex;
    flex-wrap: wrap;
    gap: 10px 14px;
    padding: 0 16px 14px;
}

body.cc-standalone .cc-legend-item {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 0.75rem;
    color: var(--cc-muted);
}

body.cc-standalone .cc-legend-swatch {
    width: 8px;
    height: 8px;
    border-radius: 2px;
    flex: 0 0 auto;
}

@media (max-width: 1100px) {
    body.cc-standalone .cc-chart-stage {
        grid-template-columns: 1fr;
    }
}
