/* Control Center — iOS-smooth motion (light + dark via tokens)
   Animated lists, magic bento, counters, steppers, context meter, fold-save, paper. */

html {
    --cc-ease-ios: cubic-bezier(0.22, 1, 0.36, 1);
    --cc-ease-spring: cubic-bezier(0.34, 1.3, 0.64, 1);
    --cc-ease-soft: cubic-bezier(0.4, 0, 0.2, 1);
    --cc-motion-fast: 180ms;
    --cc-motion: 320ms;
    --cc-motion-slow: 560ms;
    --cc-paper-shadow: 0 1px 0 rgba(255, 255, 255, 0.55) inset, var(--cc-shadow-md);
}

html[data-cc-theme="dark"] {
    --cc-paper-shadow: 0 1px 0 rgba(255, 255, 255, 0.04) inset, var(--cc-shadow-md);
}

/* ---------- Paper / page transitions ---------- */
body.cc-standalone .cc-page {
    animation: ccPaperIn var(--cc-motion-slow) var(--cc-ease-ios) both;
}

body.cc-standalone .cc-page-hero {
    animation: ccFadeUp var(--cc-motion-slow) var(--cc-ease-ios) both;
}

body.cc-standalone .cc-panel,
body.cc-standalone .cc-chart-panel {
    transform-origin: 50% 0%;
    transition:
        transform var(--cc-motion) var(--cc-ease-ios),
        box-shadow var(--cc-motion) var(--cc-ease-soft),
        border-color var(--cc-motion) var(--cc-ease-soft),
        background var(--cc-motion) var(--cc-ease-soft);
}

body.cc-standalone .cc-panel:hover,
body.cc-standalone .cc-chart-panel:hover {
    transform: translateY(-2px);
    box-shadow: var(--cc-paper-shadow);
}

body.cc-standalone .cc-motion-step {
    opacity: 0;
    transform: translateY(14px) scale(0.985);
    animation: ccFadeUp var(--cc-motion-slow) var(--cc-ease-ios) forwards;
}

body.cc-standalone .cc-motion-step[data-step="1"] { animation-delay: 40ms; }
body.cc-standalone .cc-motion-step[data-step="2"] { animation-delay: 100ms; }
body.cc-standalone .cc-motion-step[data-step="3"] { animation-delay: 160ms; }
body.cc-standalone .cc-motion-step[data-step="4"] { animation-delay: 220ms; }
body.cc-standalone .cc-motion-step[data-step="5"] { animation-delay: 280ms; }
body.cc-standalone .cc-motion-step[data-step="6"] { animation-delay: 340ms; }

@keyframes ccPaperIn {
    from {
        opacity: 0;
        transform: translateY(10px) scale(0.992);
        filter: blur(2px);
    }
    to {
        opacity: 1;
        transform: none;
        filter: none;
    }
}

@keyframes ccFadeUp {
    from {
        opacity: 0;
        transform: translateY(16px);
    }
    to {
        opacity: 1;
        transform: none;
    }
}

/* ---------- Magic bento (KPI strip) ---------- */
body.cc-standalone .cc-kpi-strip.cc-bento {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 8px;
    align-items: stretch;
}

@media (max-width: 900px) {
    body.cc-standalone .cc-kpi-strip.cc-bento {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

body.cc-standalone .cc-kpi-strip.cc-bento .cc-kpi-card {
    position: relative;
    overflow: hidden;
    isolation: isolate;
    min-width: 0;
    border-radius: 10px;
    transition:
        transform var(--cc-motion) var(--cc-ease-spring),
        box-shadow var(--cc-motion) var(--cc-ease-ios),
        border-color var(--cc-motion) var(--cc-ease-soft);
}

body.cc-standalone .cc-kpi-strip.cc-bento .cc-kpi-card:hover {
    transform: translateY(-1px);
    box-shadow: var(--cc-shadow-sm);
}

body.cc-standalone .cc-kpi-strip.cc-bento .cc-kpi-card .cc-kpi-icon {
    transition: transform var(--cc-motion) var(--cc-ease-spring);
}

body.cc-standalone .cc-kpi-strip.cc-bento .cc-kpi-card:hover .cc-kpi-icon {
    transform: scale(1.08);
}

body.cc-standalone .cc-ios-stack .cc-kpi-card,
body.cc-standalone .cc-ios-stack .cc-panel,
body.cc-standalone .cc-ios-stack .cc-tabs,
body.cc-standalone .cc-ios-stack .cc-overview-cols {
    opacity: 0;
    animation: ccCardIn var(--cc-motion-slow) var(--cc-ease-ios) forwards;
}

body.cc-standalone .cc-ios-stack .cc-kpi-strip:nth-child(1) .cc-kpi-card:nth-child(1) { animation-delay: 40ms; }
body.cc-standalone .cc-ios-stack .cc-kpi-strip:nth-child(1) .cc-kpi-card:nth-child(2) { animation-delay: 90ms; }
body.cc-standalone .cc-ios-stack .cc-kpi-strip:nth-child(1) .cc-kpi-card:nth-child(3) { animation-delay: 140ms; }
body.cc-standalone .cc-ios-stack .cc-kpi-strip:nth-child(1) .cc-kpi-card:nth-child(4) { animation-delay: 190ms; }
body.cc-standalone .cc-ios-stack .cc-kpi-strip:nth-child(2) .cc-kpi-card:nth-child(1) { animation-delay: 160ms; }
body.cc-standalone .cc-ios-stack .cc-kpi-strip:nth-child(2) .cc-kpi-card:nth-child(2) { animation-delay: 210ms; }
body.cc-standalone .cc-ios-stack .cc-kpi-strip:nth-child(2) .cc-kpi-card:nth-child(3) { animation-delay: 260ms; }
body.cc-standalone .cc-ios-stack .cc-kpi-strip:nth-child(2) .cc-kpi-card:nth-child(4) { animation-delay: 310ms; }
body.cc-standalone .cc-ios-stack > .cc-panel { animation-delay: 280ms; }
body.cc-standalone .cc-ios-stack > .cc-tabs { animation-delay: 340ms; }
body.cc-standalone .cc-ios-stack > .cc-panel:nth-of-type(n+2),
body.cc-standalone .cc-ios-stack > .cc-overview-cols { animation-delay: 400ms; }

@keyframes ccCardIn {
    from {
        opacity: 0;
        filter: blur(3px);
    }
    to {
        opacity: 1;
        filter: none;
    }
}

@media (prefers-reduced-motion: reduce) {
    body.cc-standalone .cc-ios-stack .cc-kpi-card,
    body.cc-standalone .cc-ios-stack .cc-panel,
    body.cc-standalone .cc-ios-stack .cc-tabs,
    body.cc-standalone .cc-ios-stack .cc-overview-cols {
        opacity: 1;
        animation: none;
        filter: none;
        transform: none;
    }
    body.cc-standalone .cc-kpi-strip.cc-bento .cc-kpi-card:hover {
        transform: none;
    }
}

/* ---------- Counter animation ---------- */
body.cc-standalone .cc-count {
    display: inline-block;
    font-variant-numeric: tabular-nums;
    letter-spacing: -0.02em;
}

body.cc-standalone .cc-count.is-ticking {
    animation: ccCountPop var(--cc-motion) var(--cc-ease-spring);
}

@keyframes ccCountPop {
    0% { transform: scale(0.92); opacity: 0.55; filter: blur(1px); }
    60% { transform: scale(1.04); opacity: 1; filter: none; }
    100% { transform: scale(1); }
}

/* ---------- Animated list UI ---------- */
body.cc-standalone .cc-anim-list tbody tr,
body.cc-standalone .cc-anim-list > .cc-anim-item {
    opacity: 0;
    transform: translateY(10px);
    animation: ccListIn var(--cc-motion-slow) var(--cc-ease-ios) forwards;
}

body.cc-standalone .cc-anim-list tbody tr:nth-child(1),
body.cc-standalone .cc-anim-list > .cc-anim-item:nth-child(1) { animation-delay: 30ms; }
body.cc-standalone .cc-anim-list tbody tr:nth-child(2),
body.cc-standalone .cc-anim-list > .cc-anim-item:nth-child(2) { animation-delay: 60ms; }
body.cc-standalone .cc-anim-list tbody tr:nth-child(3),
body.cc-standalone .cc-anim-list > .cc-anim-item:nth-child(3) { animation-delay: 90ms; }
body.cc-standalone .cc-anim-list tbody tr:nth-child(4),
body.cc-standalone .cc-anim-list > .cc-anim-item:nth-child(4) { animation-delay: 120ms; }
body.cc-standalone .cc-anim-list tbody tr:nth-child(5),
body.cc-standalone .cc-anim-list > .cc-anim-item:nth-child(5) { animation-delay: 150ms; }
body.cc-standalone .cc-anim-list tbody tr:nth-child(6),
body.cc-standalone .cc-anim-list > .cc-anim-item:nth-child(6) { animation-delay: 180ms; }
body.cc-standalone .cc-anim-list tbody tr:nth-child(7),
body.cc-standalone .cc-anim-list > .cc-anim-item:nth-child(7) { animation-delay: 210ms; }
body.cc-standalone .cc-anim-list tbody tr:nth-child(8),
body.cc-standalone .cc-anim-list > .cc-anim-item:nth-child(8) { animation-delay: 240ms; }
body.cc-standalone .cc-anim-list tbody tr:nth-child(n + 9),
body.cc-standalone .cc-anim-list > .cc-anim-item:nth-child(n + 9) { animation-delay: 270ms; }

body.cc-standalone .cc-anim-list tbody tr,
body.cc-standalone .cc-table tbody tr.cc-row-open {
    transition:
        background var(--cc-motion-fast) var(--cc-ease-soft),
        transform var(--cc-motion-fast) var(--cc-ease-ios),
        box-shadow var(--cc-motion-fast) var(--cc-ease-soft);
}

body.cc-standalone .cc-anim-list tbody tr:hover,
body.cc-standalone .cc-table.cc-anim-list tbody tr:hover {
    transform: translateX(3px);
    background: color-mix(in srgb, var(--cc-primary-tint) 80%, transparent);
}

@keyframes ccListIn {
    to {
        opacity: 1;
        transform: none;
    }
}

/* Glide highlight for list/select rows */
body.cc-standalone .cc-glide-list {
    position: relative;
}

body.cc-standalone .cc-glide-list .cc-glide-cursor {
    position: absolute;
    left: 6px;
    right: 6px;
    height: 0;
    border-radius: 10px;
    background: color-mix(in srgb, var(--cc-primary) 12%, transparent);
    border: 1px solid color-mix(in srgb, var(--cc-primary) 22%, transparent);
    pointer-events: none;
    opacity: 0;
    transition:
        top var(--cc-motion) var(--cc-ease-ios),
        height var(--cc-motion) var(--cc-ease-ios),
        opacity var(--cc-motion-fast) var(--cc-ease-soft);
    z-index: 0;
}

body.cc-standalone .cc-glide-list.is-active .cc-glide-cursor {
    opacity: 1;
}

body.cc-standalone .cc-glide-list .cc-anim-item,
body.cc-standalone .cc-glide-list tbody tr {
    position: relative;
    z-index: 1;
}

/* ---------- Stepper animation ---------- */
body.cc-standalone .cc-stepper {
    display: flex;
    align-items: center;
    gap: 0;
    margin: 0 0 16px;
    padding: 10px 12px;
    border: 1px solid var(--cc-border);
    border-radius: 14px;
    background: var(--cc-elevated);
}

body.cc-standalone .cc-stepper-item {
    flex: 1;
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
    position: relative;
    padding: 4px 8px;
}

body.cc-standalone .cc-stepper-dot {
    width: 28px;
    height: 28px;
    border-radius: 999px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 0.72rem;
    font-weight: 700;
    color: var(--cc-muted);
    background: var(--cc-card);
    border: 1.5px solid var(--cc-border-strong);
    transition:
        background var(--cc-motion) var(--cc-ease-ios),
        color var(--cc-motion) var(--cc-ease-ios),
        border-color var(--cc-motion) var(--cc-ease-ios),
        transform var(--cc-motion) var(--cc-ease-spring),
        box-shadow var(--cc-motion) var(--cc-ease-ios);
}

body.cc-standalone .cc-stepper-item.is-done .cc-stepper-dot,
body.cc-standalone .cc-stepper-item.is-active .cc-stepper-dot {
    color: #fff;
    background: var(--cc-primary);
    border-color: transparent;
    box-shadow: 0 0 0 4px var(--cc-primary-soft);
}

body.cc-standalone .cc-stepper-item.is-active .cc-stepper-dot {
    transform: scale(1.08);
    animation: ccStepPulse 1.6s var(--cc-ease-soft) infinite;
}

body.cc-standalone .cc-stepper-copy {
    min-width: 0;
}

body.cc-standalone .cc-stepper-copy strong {
    display: block;
    font-size: 0.78rem;
    color: var(--cc-ink);
    line-height: 1.2;
}

body.cc-standalone .cc-stepper-copy span {
    display: block;
    font-size: 0.66rem;
    color: var(--cc-subtle);
}

body.cc-standalone .cc-stepper-item:not(:last-child)::after {
    content: "";
    position: absolute;
    right: -2%;
    top: 50%;
    width: 12%;
    height: 2px;
    background: var(--cc-border-strong);
    transform: translateY(-50%);
    border-radius: 2px;
    overflow: hidden;
}

body.cc-standalone .cc-stepper-item.is-done:not(:last-child)::after {
    background: linear-gradient(90deg, var(--cc-primary), color-mix(in srgb, var(--cc-primary) 40%, var(--cc-border)));
}

@keyframes ccStepPulse {
    0%, 100% { box-shadow: 0 0 0 4px var(--cc-primary-soft); }
    50% { box-shadow: 0 0 0 8px color-mix(in srgb, var(--cc-primary) 8%, transparent); }
}

/* ---------- Context meter ---------- */
body.cc-standalone .cc-context-meter {
    display: grid;
    grid-template-columns: auto 1fr;
    gap: 16px 18px;
    align-items: center;
    margin: 0 0 16px;
    padding: 14px 16px;
    border: 1px solid var(--cc-border);
    border-radius: 16px;
    background:
        linear-gradient(160deg, color-mix(in srgb, var(--cc-primary) 6%, var(--cc-card)), var(--cc-card));
    box-shadow: var(--cc-shadow-sm);
}

body.cc-standalone .cc-context-ring {
    --cc-meter-pct: 0;
    width: 76px;
    height: 76px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    background:
        radial-gradient(circle at center, var(--cc-card) 58%, transparent 59%),
        conic-gradient(
            var(--cc-primary) calc(var(--cc-meter-pct) * 1%),
            color-mix(in srgb, var(--cc-border-strong) 70%, transparent) 0
        );
    box-shadow: inset 0 0 0 1px var(--cc-border);
    transition: background var(--cc-motion-slow) var(--cc-ease-ios);
}

body.cc-standalone .cc-context-ring strong {
    font-size: 0.95rem;
    font-weight: 700;
    color: var(--cc-ink);
    font-variant-numeric: tabular-nums;
}

body.cc-standalone .cc-context-head {
    min-width: 0;
}

body.cc-standalone .cc-context-head h3 {
    margin: 0;
    font-size: 0.92rem;
    color: var(--cc-ink);
}

body.cc-standalone .cc-context-head p {
    margin: 4px 0 0;
    font-size: 0.72rem;
    color: var(--cc-muted);
}

body.cc-standalone .cc-context-bars {
    grid-column: 1 / -1;
    display: grid;
    gap: 8px;
}

body.cc-standalone .cc-context-row {
    display: grid;
    grid-template-columns: 14px 88px 1fr 48px;
    gap: 8px;
    align-items: center;
    font-size: 0.72rem;
    color: var(--cc-text);
}

body.cc-standalone .cc-context-swatch {
    width: 10px;
    height: 10px;
    border-radius: 3px;
}

body.cc-standalone .cc-context-track {
    height: 7px;
    border-radius: 999px;
    background: color-mix(in srgb, var(--cc-border) 80%, transparent);
    overflow: hidden;
}

body.cc-standalone .cc-context-fill {
    height: 100%;
    width: 0;
    border-radius: inherit;
    background: var(--cc-primary);
    transition: width var(--cc-motion-slow) var(--cc-ease-ios);
}

body.cc-standalone .cc-context-row[data-tone="teal"] .cc-context-swatch,
body.cc-standalone .cc-context-row[data-tone="teal"] .cc-context-fill { background: var(--cc-teal); }
body.cc-standalone .cc-context-row[data-tone="amber"] .cc-context-swatch,
body.cc-standalone .cc-context-row[data-tone="amber"] .cc-context-fill { background: var(--cc-brand); }
body.cc-standalone .cc-context-row[data-tone="violet"] .cc-context-swatch,
body.cc-standalone .cc-context-row[data-tone="violet"] .cc-context-fill { background: var(--cc-chart-5); }
body.cc-standalone .cc-context-row[data-tone="ok"] .cc-context-swatch,
body.cc-standalone .cc-context-row[data-tone="ok"] .cc-context-fill { background: var(--cc-ok); }

body.cc-standalone .cc-context-foot {
    grid-column: 1 / -1;
    display: flex;
    justify-content: space-between;
    font-size: 0.68rem;
    color: var(--cc-subtle);
    padding-top: 2px;
}

/* ---------- Activity ribbon (scrub feel) ---------- */
body.cc-standalone .cc-activity-ribbon {
    position: relative;
    padding: 12px 14px 10px;
    border: 1px solid var(--cc-border);
    border-radius: 14px;
    background: var(--cc-card);
    overflow: hidden;
}

body.cc-standalone .cc-activity-ribbon-value {
    font-size: 1.35rem;
    font-weight: 700;
    color: var(--cc-ink);
    letter-spacing: -0.03em;
}

body.cc-standalone .cc-activity-ribbon-delta {
    display: inline-flex;
    margin-left: 8px;
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 0.68rem;
    font-weight: 650;
    background: var(--cc-ok-soft);
    color: var(--cc-ok);
    vertical-align: middle;
}

body.cc-standalone .cc-activity-ribbon-svg {
    display: block;
    width: 100%;
    height: 64px;
    margin-top: 8px;
}

body.cc-standalone .cc-activity-ribbon-svg path {
    fill: none;
    stroke: var(--cc-primary);
    stroke-width: 2.5;
    stroke-linecap: round;
    stroke-linejoin: round;
    filter: drop-shadow(0 0 8px color-mix(in srgb, var(--cc-primary) 35%, transparent));
    stroke-dasharray: 420;
    stroke-dashoffset: 420;
    animation: ccRibbonDraw 1.1s var(--cc-ease-ios) forwards;
}

@keyframes ccRibbonDraw {
    to { stroke-dashoffset: 0; }
}

/* ---------- Fold save animation ---------- */
body.cc-standalone .cc-fold-save,
#ajaxModal .cc-fold-save {
    position: relative;
    overflow: hidden;
}

body.cc-standalone .cc-fold-save.is-folding,
#ajaxModal .cc-fold-save.is-folding {
    pointer-events: none;
    animation: ccFoldSave var(--cc-motion-slow) var(--cc-ease-ios) forwards;
}

body.cc-standalone .cc-fold-save.is-folding::after,
#ajaxModal .cc-fold-save.is-folding::after {
    content: "";
    position: absolute;
    inset: 0;
    background:
        linear-gradient(105deg, transparent 35%, rgba(255, 255, 255, 0.35) 48%, transparent 62%);
    transform: translateX(-120%);
    animation: ccFoldShine 0.7s var(--cc-ease-ios) forwards;
    pointer-events: none;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-fold-save.is-folding::after,
html[data-cc-theme="dark"] #ajaxModal .cc-fold-save.is-folding::after {
    background:
        linear-gradient(105deg, transparent 35%, rgba(255, 255, 255, 0.12) 48%, transparent 62%);
}

@keyframes ccFoldSave {
    0% { transform: perspective(600px) rotateX(0deg) scale(1); opacity: 1; }
    45% { transform: perspective(600px) rotateX(8deg) scale(0.985); opacity: 0.92; }
    100% { transform: perspective(600px) rotateX(0deg) scale(1); opacity: 1; }
}

@keyframes ccFoldShine {
    to { transform: translateX(120%); }
}

/* Modal paper open */
#ajaxModal .modal-content {
    animation: ccModalPaper var(--cc-motion-slow) var(--cc-ease-ios) both;
}

@keyframes ccModalPaper {
    from {
        opacity: 0;
        transform: translateY(18px) scale(0.97);
        filter: blur(3px);
    }
    to {
        opacity: 1;
        transform: none;
        filter: none;
    }
}

/* Side nav glide */
body.cc-standalone .cc-side-link {
    transition:
        background var(--cc-motion-fast) var(--cc-ease-soft),
        color var(--cc-motion-fast) var(--cc-ease-soft),
        transform var(--cc-motion-fast) var(--cc-ease-ios),
        box-shadow var(--cc-motion-fast) var(--cc-ease-soft);
}

body.cc-standalone .cc-side-link:hover {
    transform: translateX(3px);
}

body.cc-standalone .cc-side-link.is-active {
    transform: translateX(2px);
}

@media (max-width: 720px) {
    body.cc-standalone .cc-context-meter {
        grid-template-columns: 1fr;
    }
    body.cc-standalone .cc-stepper {
        flex-direction: column;
        align-items: stretch;
    }
    body.cc-standalone .cc-stepper-item:not(:last-child)::after {
        display: none;
    }
}
