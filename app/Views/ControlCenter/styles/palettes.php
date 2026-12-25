/* Control Center — selectable color palettes (Settings)
   Default: emerald. Options: sapphire | teal | indigo | emerald | amber | slate | ocean
   All accent vars are set on <html> so they inherit to every UI surface. */

/* ——— Sapphire Navy (optional) ——— */
html[data-cc-palette="sapphire"] {
    --cc-primary: #1a73e8;
    --cc-primary-hover: #174ea6;
    --cc-primary-soft: rgba(26, 115, 232, 0.12);
    --cc-primary-tint: rgba(26, 115, 232, 0.06);
    --cc-accent: #1a73e8;
    --cc-accent-soft: rgba(26, 115, 232, 0.1);
    --cc-teal: #1e8e3e;
    --cc-teal-soft: rgba(30, 142, 62, 0.12);
    --cc-ring: rgba(26, 115, 232, 0.28);
    --cc-sidebar-active: #e8f0fe;
    --cc-sidebar-glow: rgba(26, 115, 232, 0.18);
    --cc-sidebar-hover: rgba(26, 115, 232, 0.08);
    --cc-sidebar-overlay-a: rgba(26, 115, 232, 0.08);
    --cc-sidebar-overlay-b: rgba(26, 115, 232, 0.04);
    --cc-chart-1: #1a73e8;
    --cc-chart-2: #1e8e3e;
    --cc-chart-3: #f9ab00;
    --cc-chart-4: #d93025;
    --cc-chart-5: #9334e6;
    --cc-info: #0284c7;
    --cc-info-soft: #e0f2fe;
}

html[data-cc-theme="dark"][data-cc-palette="sapphire"] {
    --cc-primary: #60a5fa;
    --cc-primary-hover: #93c5fd;
    --cc-primary-soft: rgba(96, 165, 250, 0.14);
    --cc-primary-tint: rgba(96, 165, 250, 0.08);
    --cc-accent: #38bdf8;
    --cc-accent-soft: rgba(56, 189, 248, 0.12);
    --cc-teal: #2dd4bf;
    --cc-teal-soft: rgba(45, 212, 191, 0.14);
    --cc-ring: rgba(96, 165, 250, 0.36);
    --cc-sidebar-active: linear-gradient(135deg, #2563eb 0%, #38bdf8 100%);
    --cc-sidebar-glow: rgba(56, 189, 248, 0.28);
    --cc-sidebar-hover: rgba(255, 255, 255, 0.05);
    --cc-sidebar-overlay-a: rgba(37, 99, 235, 0.22);
    --cc-sidebar-overlay-b: rgba(56, 189, 248, 0.14);
    --cc-chart-1: #60a5fa;
    --cc-chart-2: #38bdf8;
    --cc-chart-3: #2dd4bf;
    --cc-chart-4: #fb923c;
    --cc-chart-5: #a5b4fc;
    --cc-info: #38bdf8;
    --cc-info-soft: rgba(56, 189, 248, 0.14);
}

/* ——— Teal Ops ——— */
html[data-cc-palette="teal"] {
    --cc-primary: #0d9488;
    --cc-primary-hover: #0f766e;
    --cc-primary-soft: rgba(13, 148, 136, 0.12);
    --cc-primary-tint: rgba(13, 148, 136, 0.06);
    --cc-accent: #06b6d4;
    --cc-accent-soft: rgba(6, 182, 212, 0.12);
    --cc-teal: #14b8a6;
    --cc-teal-soft: rgba(20, 184, 166, 0.12);
    --cc-ring: rgba(13, 148, 136, 0.32);
    --cc-sidebar-active: linear-gradient(135deg, #0f766e 0%, #14b8a6 55%, #06b6d4 120%);
    --cc-sidebar-glow: rgba(20, 184, 166, 0.36);
    --cc-sidebar-hover: rgba(13, 148, 136, 0.08);
    --cc-sidebar-overlay-a: rgba(13, 148, 136, 0.1);
    --cc-sidebar-overlay-b: rgba(6, 182, 212, 0.08);
    --cc-chart-1: #0d9488;
    --cc-chart-2: #06b6d4;
    --cc-chart-3: #0891b2;
    --cc-chart-4: #ea580c;
    --cc-chart-5: #64748b;
    --cc-info: #0891b2;
    --cc-info-soft: #ecfeff;
}

html[data-cc-theme="dark"][data-cc-palette="teal"] {
    --cc-primary: #2dd4bf;
    --cc-primary-hover: #5eead4;
    --cc-primary-soft: rgba(45, 212, 191, 0.16);
    --cc-primary-tint: rgba(45, 212, 191, 0.08);
    --cc-accent: #22d3ee;
    --cc-accent-soft: rgba(34, 211, 238, 0.14);
    --cc-teal: #5eead4;
    --cc-teal-soft: rgba(94, 234, 212, 0.14);
    --cc-ring: rgba(45, 212, 191, 0.36);
    --cc-sidebar-active: linear-gradient(135deg, #0d9488 0%, #22d3ee 100%);
    --cc-sidebar-glow: rgba(34, 211, 238, 0.28);
    --cc-chart-1: #2dd4bf;
    --cc-chart-2: #22d3ee;
    --cc-chart-3: #67e8f9;
    --cc-chart-4: #fb923c;
    --cc-chart-5: #94a3b8;
    --cc-info: #22d3ee;
    --cc-info-soft: rgba(34, 211, 238, 0.14);
}

/* ——— Indigo Console ——— */
html[data-cc-palette="indigo"] {
    --cc-primary: #4338ca;
    --cc-primary-hover: #3730a3;
    --cc-primary-soft: rgba(67, 56, 202, 0.12);
    --cc-primary-tint: rgba(67, 56, 202, 0.06);
    --cc-accent: #6366f1;
    --cc-accent-soft: rgba(99, 102, 241, 0.12);
    --cc-teal: #0ea5e9;
    --cc-teal-soft: rgba(14, 165, 233, 0.12);
    --cc-ring: rgba(67, 56, 202, 0.32);
    --cc-sidebar-active: linear-gradient(135deg, #3730a3 0%, #4f46e5 55%, #818cf8 120%);
    --cc-sidebar-glow: rgba(99, 102, 241, 0.36);
    --cc-sidebar-hover: rgba(67, 56, 202, 0.08);
    --cc-sidebar-overlay-a: rgba(67, 56, 202, 0.1);
    --cc-sidebar-overlay-b: rgba(99, 102, 241, 0.08);
    --cc-chart-1: #4338ca;
    --cc-chart-2: #6366f1;
    --cc-chart-3: #0ea5e9;
    --cc-chart-4: #ea580c;
    --cc-chart-5: #a855f7;
    --cc-info: #4f46e5;
    --cc-info-soft: #eef2ff;
}

html[data-cc-theme="dark"][data-cc-palette="indigo"] {
    --cc-primary: #818cf8;
    --cc-primary-hover: #a5b4fc;
    --cc-primary-soft: rgba(129, 140, 248, 0.16);
    --cc-primary-tint: rgba(129, 140, 248, 0.08);
    --cc-accent: #a5b4fc;
    --cc-accent-soft: rgba(165, 180, 252, 0.14);
    --cc-teal: #38bdf8;
    --cc-teal-soft: rgba(56, 189, 248, 0.14);
    --cc-ring: rgba(129, 140, 248, 0.36);
    --cc-sidebar-active: linear-gradient(135deg, #4f46e5 0%, #818cf8 100%);
    --cc-sidebar-glow: rgba(129, 140, 248, 0.3);
    --cc-chart-1: #818cf8;
    --cc-chart-2: #a5b4fc;
    --cc-chart-3: #38bdf8;
    --cc-chart-4: #fb923c;
    --cc-chart-5: #c084fc;
    --cc-info: #818cf8;
    --cc-info-soft: rgba(129, 140, 248, 0.14);
}

/* ——— Emerald Pro (default) ——— */
html[data-cc-palette="emerald"],
html:not([data-cc-palette]) {
    --cc-primary: #059669;
    --cc-primary-hover: #047857;
    --cc-primary-soft: rgba(5, 150, 105, 0.12);
    --cc-primary-tint: rgba(5, 150, 105, 0.06);
    --cc-accent: #10b981;
    --cc-accent-soft: rgba(16, 185, 129, 0.12);
    --cc-teal: #14b8a6;
    --cc-teal-soft: rgba(20, 184, 166, 0.12);
    --cc-ring: rgba(5, 150, 105, 0.32);
    --cc-sidebar-active: linear-gradient(135deg, #047857 0%, #10b981 55%, #34d399 120%);
    --cc-sidebar-glow: rgba(16, 185, 129, 0.36);
    --cc-sidebar-hover: rgba(5, 150, 105, 0.08);
    --cc-sidebar-overlay-a: rgba(5, 150, 105, 0.1);
    --cc-sidebar-overlay-b: rgba(20, 184, 166, 0.08);
    --cc-chart-1: #059669;
    --cc-chart-2: #10b981;
    --cc-chart-3: #0ea5e9;
    --cc-chart-4: #d97706;
    --cc-chart-5: #64748b;
    --cc-info: #059669;
    --cc-info-soft: #ecfdf5;
}

html[data-cc-theme="dark"][data-cc-palette="emerald"],
html[data-cc-theme="dark"]:not([data-cc-palette]) {
    --cc-primary: #34d399;
    --cc-primary-hover: #6ee7b7;
    --cc-primary-soft: rgba(52, 211, 153, 0.16);
    --cc-primary-tint: rgba(52, 211, 153, 0.08);
    --cc-accent: #6ee7b7;
    --cc-accent-soft: rgba(110, 231, 183, 0.14);
    --cc-teal: #2dd4bf;
    --cc-teal-soft: rgba(45, 212, 191, 0.14);
    --cc-ring: rgba(52, 211, 153, 0.36);
    --cc-sidebar-active: linear-gradient(135deg, #059669 0%, #34d399 100%);
    --cc-sidebar-glow: rgba(52, 211, 153, 0.28);
    --cc-chart-1: #34d399;
    --cc-chart-2: #6ee7b7;
    --cc-chart-3: #38bdf8;
    --cc-chart-4: #fbbf24;
    --cc-chart-5: #94a3b8;
    --cc-info: #34d399;
    --cc-info-soft: rgba(52, 211, 153, 0.14);
}

/* ——— Amber Signal ——— */
html[data-cc-palette="amber"] {
    --cc-primary: #d97706;
    --cc-primary-hover: #b45309;
    --cc-primary-soft: rgba(217, 119, 6, 0.12);
    --cc-primary-tint: rgba(217, 119, 6, 0.06);
    --cc-accent: #f59e0b;
    --cc-accent-soft: rgba(245, 158, 11, 0.12);
    --cc-teal: #0d9488;
    --cc-teal-soft: rgba(13, 148, 136, 0.12);
    --cc-ring: rgba(217, 119, 6, 0.32);
    --cc-sidebar-active: linear-gradient(135deg, #b45309 0%, #f59e0b 55%, #fbbf24 120%);
    --cc-sidebar-glow: rgba(245, 158, 11, 0.36);
    --cc-sidebar-hover: rgba(217, 119, 6, 0.08);
    --cc-sidebar-overlay-a: rgba(217, 119, 6, 0.1);
    --cc-sidebar-overlay-b: rgba(245, 158, 11, 0.08);
    --cc-chart-1: #d97706;
    --cc-chart-2: #f59e0b;
    --cc-chart-3: #0ea5e9;
    --cc-chart-4: #dc2626;
    --cc-chart-5: #64748b;
    --cc-info: #d97706;
    --cc-info-soft: #fffbeb;
}

html[data-cc-theme="dark"][data-cc-palette="amber"] {
    --cc-primary: #fbbf24;
    --cc-primary-hover: #fcd34d;
    --cc-primary-soft: rgba(251, 191, 36, 0.16);
    --cc-primary-tint: rgba(251, 191, 36, 0.08);
    --cc-accent: #f59e0b;
    --cc-accent-soft: rgba(245, 158, 11, 0.14);
    --cc-teal: #2dd4bf;
    --cc-teal-soft: rgba(45, 212, 191, 0.14);
    --cc-ring: rgba(251, 191, 36, 0.36);
    --cc-sidebar-active: linear-gradient(135deg, #d97706 0%, #fbbf24 100%);
    --cc-sidebar-glow: rgba(251, 191, 36, 0.28);
    --cc-chart-1: #fbbf24;
    --cc-chart-2: #f59e0b;
    --cc-chart-3: #38bdf8;
    --cc-chart-4: #f87171;
    --cc-chart-5: #94a3b8;
    --cc-info: #fbbf24;
    --cc-info-soft: rgba(251, 191, 36, 0.14);
}

/* ——— Slate Graphite ——— */
html[data-cc-palette="slate"] {
    --cc-primary: #334155;
    --cc-primary-hover: #1e293b;
    --cc-primary-soft: rgba(51, 65, 85, 0.12);
    --cc-primary-tint: rgba(51, 65, 85, 0.06);
    --cc-accent: #64748b;
    --cc-accent-soft: rgba(100, 116, 139, 0.12);
    --cc-teal: #0ea5e9;
    --cc-teal-soft: rgba(14, 165, 233, 0.12);
    --cc-ring: rgba(51, 65, 85, 0.28);
    --cc-sidebar-active: linear-gradient(135deg, #1e293b 0%, #475569 55%, #64748b 120%);
    --cc-sidebar-glow: rgba(100, 116, 139, 0.32);
    --cc-sidebar-hover: rgba(51, 65, 85, 0.08);
    --cc-sidebar-overlay-a: rgba(51, 65, 85, 0.08);
    --cc-sidebar-overlay-b: rgba(100, 116, 139, 0.06);
    --cc-chart-1: #334155;
    --cc-chart-2: #64748b;
    --cc-chart-3: #0ea5e9;
    --cc-chart-4: #d97706;
    --cc-chart-5: #94a3b8;
    --cc-info: #475569;
    --cc-info-soft: #f1f5f9;
}

html[data-cc-theme="dark"][data-cc-palette="slate"] {
    --cc-primary: #94a3b8;
    --cc-primary-hover: #cbd5e1;
    --cc-primary-soft: rgba(148, 163, 184, 0.16);
    --cc-primary-tint: rgba(148, 163, 184, 0.08);
    --cc-accent: #cbd5e1;
    --cc-accent-soft: rgba(203, 213, 225, 0.14);
    --cc-teal: #38bdf8;
    --cc-teal-soft: rgba(56, 189, 248, 0.14);
    --cc-ring: rgba(148, 163, 184, 0.36);
    --cc-sidebar-active: linear-gradient(135deg, #475569 0%, #94a3b8 100%);
    --cc-sidebar-glow: rgba(148, 163, 184, 0.28);
    --cc-chart-1: #94a3b8;
    --cc-chart-2: #cbd5e1;
    --cc-chart-3: #38bdf8;
    --cc-chart-4: #fbbf24;
    --cc-chart-5: #64748b;
    --cc-info: #94a3b8;
    --cc-info-soft: rgba(148, 163, 184, 0.14);
}

/* ——— Ocean Dual ——— */
html[data-cc-palette="ocean"] {
    --cc-primary: #0f766e;
    --cc-primary-hover: #115e59;
    --cc-primary-soft: rgba(15, 118, 110, 0.12);
    --cc-primary-tint: rgba(15, 118, 110, 0.06);
    --cc-accent: #0284c7;
    --cc-accent-soft: rgba(2, 132, 199, 0.12);
    --cc-teal: #14b8a6;
    --cc-teal-soft: rgba(20, 184, 166, 0.12);
    --cc-ring: rgba(15, 118, 110, 0.32);
    --cc-sidebar-active: linear-gradient(135deg, #0f766e 0%, #0284c7 55%, #38bdf8 120%);
    --cc-sidebar-glow: rgba(2, 132, 199, 0.34);
    --cc-sidebar-hover: rgba(15, 118, 110, 0.08);
    --cc-sidebar-overlay-a: rgba(15, 118, 110, 0.1);
    --cc-sidebar-overlay-b: rgba(2, 132, 199, 0.08);
    --cc-chart-1: #0f766e;
    --cc-chart-2: #0284c7;
    --cc-chart-3: #0ea5e9;
    --cc-chart-4: #ea580c;
    --cc-chart-5: #6366f1;
    --cc-info: #0284c7;
    --cc-info-soft: #e0f2fe;
}

html[data-cc-theme="dark"][data-cc-palette="ocean"] {
    --cc-primary: #2dd4bf;
    --cc-primary-hover: #5eead4;
    --cc-primary-soft: rgba(45, 212, 191, 0.16);
    --cc-primary-tint: rgba(45, 212, 191, 0.08);
    --cc-accent: #38bdf8;
    --cc-accent-soft: rgba(56, 189, 248, 0.14);
    --cc-teal: #5eead4;
    --cc-teal-soft: rgba(94, 234, 212, 0.14);
    --cc-ring: rgba(45, 212, 191, 0.36);
    --cc-sidebar-active: linear-gradient(135deg, #0d9488 0%, #0284c7 50%, #38bdf8 100%);
    --cc-sidebar-glow: rgba(56, 189, 248, 0.28);
    --cc-chart-1: #2dd4bf;
    --cc-chart-2: #38bdf8;
    --cc-chart-3: #67e8f9;
    --cc-chart-4: #fb923c;
    --cc-chart-5: #a5b4fc;
    --cc-info: #38bdf8;
    --cc-info-soft: rgba(56, 189, 248, 0.14);
}

/* Settings picker UI */
body.cc-standalone .cc-palette-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 12px;
    margin: 0 0 8px;
}

body.cc-standalone .cc-palette-card {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 12px;
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius-lg);
    background: var(--cc-surface-glass);
    cursor: pointer;
    text-align: left;
    transition: border-color var(--cc-ease), box-shadow var(--cc-ease), transform var(--cc-ease);
    color: inherit;
    font: inherit;
}

body.cc-standalone .cc-palette-card:hover {
    border-color: var(--cc-border-strong);
    box-shadow: var(--cc-shadow-sm);
    transform: translateY(-1px);
}

body.cc-standalone .cc-palette-card.is-active {
    border-color: var(--cc-primary);
    box-shadow: 0 0 0 2px var(--cc-primary-soft);
}

body.cc-standalone .cc-palette-swatches {
    display: flex;
    height: 28px;
    border-radius: 8px;
    overflow: hidden;
    border: 1px solid var(--cc-border);
}

body.cc-standalone .cc-palette-swatches span {
    flex: 1 1 0;
}

body.cc-standalone .cc-palette-card strong {
    display: block;
    font-size: 0.875rem;
    color: var(--cc-ink);
}

body.cc-standalone .cc-palette-card small {
    display: block;
    margin-top: 2px;
    font-size: 0.75rem;
    color: var(--cc-muted);
    line-height: 1.35;
}

body.cc-standalone .cc-appearance-row {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin: 0 0 18px;
}

body.cc-standalone .cc-mode-card {
    min-width: 140px;
    padding: 12px 14px;
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius-md);
    background: var(--cc-elevated);
    cursor: pointer;
    font: inherit;
    color: inherit;
    text-align: left;
}

body.cc-standalone .cc-mode-card.is-active {
    border-color: var(--cc-primary);
    background: var(--cc-primary-soft);
    color: var(--cc-ink);
}

body.cc-standalone .cc-mode-card strong {
    display: block;
    font-size: 0.875rem;
}

body.cc-standalone .cc-mode-card small {
    color: var(--cc-muted);
    font-size: 0.75rem;
}
