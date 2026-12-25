/* Control Center — Phoenix + Google surfaces
   Light canvas, Material elevation, palette still drives the accent. */

/* Theme tokens live ONLY on <html> so data-cc-palette / data-cc-theme can override
   and inherit to sidebar, topbar, buttons, panels, modals — do not redeclare on body. */
html {
    --cc-bg: #f6f7fb;
    --cc-bg-deep: #eef1f6;
    --cc-sidebar: rgba(255, 255, 255, 0.84);
    --cc-sidebar-elevated: #f8f9fc;
    --cc-sidebar-text: #5e6e82;
    --cc-sidebar-ink: #141824;
    --cc-sidebar-muted: #8a94a6;
    --cc-sidebar-border: #e3e6ed;
    --cc-sidebar-hover: rgba(5, 150, 105, 0.08);
    --cc-sidebar-profile-bg: rgba(5, 150, 105, 0.05);
    --cc-sidebar-active: linear-gradient(135deg, #047857 0%, #10b981 55%, #34d399 120%);
    --cc-sidebar-glow: rgba(16, 185, 129, 0.22);
    --cc-sidebar-overlay-a: rgba(5, 150, 105, 0.1);
    --cc-sidebar-overlay-b: rgba(20, 184, 166, 0.08);
    --cc-surface: rgba(255, 255, 255, 0.78);
    --cc-surface-glass: rgba(255, 255, 255, 0.82);
    --cc-elevated: rgba(255, 255, 255, 0.7);
    --cc-input: rgba(255, 255, 255, 0.92);
    --cc-card: rgba(255, 255, 255, 0.86);
    --cc-glass-blur: 14px;
    --cc-text: #3e465b;
    --cc-ink: #141824;
    --cc-muted: #5e6e82;
    --cc-subtle: #8a94a6;
    --cc-border: #e3e6ed;
    --cc-border-strong: #cbd0dd;
    --cc-primary: #1a73e8;
    --cc-primary-hover: #174ea6;
    --cc-primary-soft: rgba(26, 115, 232, 0.12);
    --cc-primary-tint: rgba(26, 115, 232, 0.06);
    --cc-accent: #1a73e8;
    --cc-accent-soft: rgba(26, 115, 232, 0.1);
    --cc-brand: #ea580c;
    --cc-brand-soft: rgba(234, 88, 12, 0.12);
    --cc-teal: #14b8a6;
    --cc-teal-soft: rgba(20, 184, 166, 0.12);
    --cc-ring: rgba(5, 150, 105, 0.3);
    --cc-ok: #1e8e3e;
    --cc-ok-soft: #e6f4ea;
    --cc-warn: #f9ab00;
    --cc-warn-soft: #fef7e0;
    --cc-danger: #d93025;
    --cc-danger-soft: #fce8e6;
    --cc-info: #0f766e;
    --cc-info-soft: #f0fdfa;
    --cc-overlay: rgba(15, 31, 26, 0.42);
    --cc-hero-grad: linear-gradient(125deg, rgba(209, 250, 229, 0.75) 0%, rgba(204, 251, 241, 0.4) 35%, rgba(243, 245, 242, 0.12) 70%, transparent 100%);
    --cc-panel-head: rgba(255, 255, 255, 0.5);
    --cc-mesh:
        radial-gradient(100% 80% at -5% -10%, rgba(5, 150, 105, 0.14), transparent 55%),
        radial-gradient(90% 70% at 105% -5%, rgba(20, 184, 166, 0.12), transparent 52%),
        radial-gradient(80% 60% at 80% 110%, rgba(234, 88, 12, 0.06), transparent 55%),
        linear-gradient(165deg, #f3f5f2 0%, #eef3ef 42%, #f3f5f2 100%);
    --cc-grid-dot: rgba(15, 31, 26, 0.045);
    --cc-grid-line: rgba(5, 150, 105, 0.06);
    --cc-noise-opacity: 0.06;
    --cc-chart-1: #1a73e8;
    --cc-chart-2: #1e8e3e;
    --cc-chart-3: #f9ab00;
    --cc-chart-4: #d93025;
    --cc-chart-5: #9334e6;
    --cc-chart-grid: rgba(94, 110, 130, 0.16);
    --cc-radius-sm: 6px;
    --cc-radius-md: 8px;
    --cc-radius-lg: 12px;
    --cc-radius-xl: 16px;
    --cc-radius: var(--cc-radius-md);
    --cc-sidebar-w: 272px;
    --cc-sidebar-collapsed-w: 84px;
    --cc-content-max: none;
    --cc-control-h: 40px;
    --cc-shadow-sm: 0 1px 2px rgba(60, 64, 67, 0.08), 0 1px 3px rgba(60, 64, 67, 0.04);
    --cc-shadow-md: 0 1px 2px rgba(60, 64, 67, 0.12), 0 4px 16px rgba(60, 64, 67, 0.08);
    --cc-shadow-lg: 0 8px 28px rgba(60, 64, 67, 0.16);
    --cc-shadow: var(--cc-shadow-sm);
    --cc-ease: 220ms cubic-bezier(0.4, 0, 0.2, 1);
    --cc-font: "Roboto", "Segoe UI", system-ui, -apple-system, sans-serif;
    --cc-display: "Roboto", "Segoe UI", system-ui, -apple-system, sans-serif;
    --cc-mono: "JetBrains Mono", "SF Mono", ui-monospace, Menlo, Consolas, monospace;
    color-scheme: light;
}

html[data-cc-theme="dark"] {
    --cc-bg: #0b1220;
    --cc-bg-deep: #070d18;
    --cc-sidebar: rgba(15, 23, 42, 0.88);
    --cc-sidebar-elevated: #141c2f;
    --cc-sidebar-text: #9aa6bd;
    --cc-sidebar-ink: #f5f7fb;
    --cc-sidebar-muted: #7b879c;
    --cc-sidebar-border: rgba(255, 255, 255, 0.08);
    --cc-sidebar-hover: rgba(255, 255, 255, 0.05);
    --cc-sidebar-profile-bg: rgba(255, 255, 255, 0.04);
    --cc-sidebar-active: linear-gradient(135deg, #059669 0%, #34d399 100%);
    --cc-sidebar-glow: rgba(52, 211, 153, 0.28);
    --cc-sidebar-overlay-a: rgba(16, 185, 129, 0.22);
    --cc-sidebar-overlay-b: rgba(45, 212, 191, 0.14);
    --cc-surface: rgba(17, 24, 39, 0.82);
    --cc-surface-glass: rgba(17, 24, 39, 0.86);
    --cc-elevated: rgba(26, 35, 54, 0.78);
    --cc-input: rgba(15, 23, 42, 0.9);
    --cc-card: rgba(20, 28, 47, 0.86);
    --cc-glass-blur: 16px;
    --cc-text: #c9d2e3;
    --cc-ink: #f5f7fb;
    --cc-muted: #9aa6bd;
    --cc-subtle: #7b879c;
    --cc-border: rgba(255, 255, 255, 0.08);
    --cc-border-strong: rgba(255, 255, 255, 0.14);
    --cc-primary: #34d399;
    --cc-primary-hover: #6ee7b7;
    --cc-primary-soft: rgba(52, 211, 153, 0.16);
    --cc-primary-tint: rgba(52, 211, 153, 0.08);
    --cc-accent: #6ee7b7;
    --cc-accent-soft: rgba(110, 231, 183, 0.14);
    --cc-brand: #fb923c;
    --cc-brand-soft: rgba(251, 146, 60, 0.14);
    --cc-teal: #2dd4bf;
    --cc-teal-soft: rgba(45, 212, 191, 0.14);
    --cc-ring: rgba(52, 211, 153, 0.36);
    --cc-ok: #34d399;
    --cc-ok-soft: rgba(52, 211, 153, 0.14);
    --cc-warn: #fbbf24;
    --cc-warn-soft: rgba(251, 191, 36, 0.14);
    --cc-danger: #f87171;
    --cc-danger-soft: rgba(248, 113, 113, 0.14);
    --cc-info: #2dd4bf;
    --cc-info-soft: rgba(45, 212, 191, 0.14);
    --cc-overlay: rgba(0, 0, 0, 0.62);
    --cc-hero-grad: linear-gradient(125deg, rgba(5, 150, 105, 0.22) 0%, rgba(20, 184, 166, 0.1) 40%, rgba(7, 13, 11, 0) 75%);
    --cc-panel-head: rgba(20, 28, 47, 0.72);
    --cc-mesh:
        radial-gradient(100% 80% at -5% -10%, rgba(5, 150, 105, 0.24), transparent 55%),
        radial-gradient(90% 70% at 105% -5%, rgba(45, 212, 191, 0.14), transparent 52%),
        radial-gradient(80% 60% at 70% 110%, rgba(251, 146, 60, 0.08), transparent 55%),
        linear-gradient(165deg, #070d0b 0%, #0a1310 45%, #08110e 100%);
    --cc-grid-dot: rgba(242, 247, 244, 0.04);
    --cc-grid-line: rgba(52, 211, 153, 0.07);
    --cc-noise-opacity: 0.12;
    --cc-chart-1: #34d399;
    --cc-chart-2: #6ee7b7;
    --cc-chart-3: #2dd4bf;
    --cc-chart-4: #fb923c;
    --cc-chart-5: #94a3b8;
    --cc-chart-grid: rgba(143, 166, 155, 0.2);
    --cc-shadow-sm: 0 1px 2px rgba(0, 0, 0, 0.35);
    --cc-shadow-md: 0 10px 28px rgba(0, 0, 0, 0.38);
    --cc-shadow-lg: 0 24px 56px rgba(0, 0, 0, 0.5);
    color-scheme: dark;
}

@media (prefers-reduced-motion: reduce) {
    html,
    body.cc-standalone,
    body.cc-standalone .cc-page,
    body.cc-standalone *,
    body.cc-standalone *::before,
    body.cc-standalone *::after {
        animation: none !important;
        transition: none !important;
        scroll-behavior: auto !important;
    }
}
