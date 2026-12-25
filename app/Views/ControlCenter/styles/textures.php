/* Control Center — atmospheric gradients, textures, decorative graphics */

body.cc-standalone .cc-surface {
    position: relative;
    isolation: isolate;
}

body.cc-standalone .cc-ambient,
body.cc-standalone .cc-ambient-orb,
body.cc-standalone .cc-ambient-ring,
body.cc-standalone .cc-ambient-grid,
body.cc-standalone .cc-ambient-noise,
body.cc-standalone .cc-ambient-beam,
body.cc-standalone .cc-page-hero-art,
body.cc-standalone .cc-side > .cc-side-graphic {
    display: none !important;
}

body.cc-standalone .cc-surface > .cc-shell-top,
body.cc-standalone .cc-surface > .cc-surface-body {
    position: relative;
    z-index: 1;
}

body.cc-standalone .cc-page-hero {
    position: relative;
    overflow: hidden;
}

body.cc-standalone .cc-page-hero-art {
    position: absolute;
    inset: 0;
    pointer-events: none;
    z-index: 0;
}

body.cc-standalone .cc-page-hero-art svg {
    position: absolute;
    right: -8px;
    top: 50%;
    transform: translateY(-50%);
    width: min(28%, 220px);
    max-height: 72px;
    height: auto;
    opacity: 0.45;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-page-hero-art svg {
    opacity: 0.4;
}

body.cc-standalone .cc-page-hero-copy,
body.cc-standalone .cc-page-actions {
    position: relative;
    z-index: 1;
}

body.cc-standalone .cc-page-hero::after {
    content: none;
    display: none;
}

body.cc-standalone .cc-page-hero-art {
    color: var(--cc-muted);
}
body.cc-standalone .cc-page-hero-art .cc-hero-stop-a { stop-color: var(--cc-primary); }
body.cc-standalone .cc-page-hero-art .cc-hero-stop-b { stop-color: var(--cc-accent); }
body.cc-standalone .cc-page-hero-art .cc-hero-stop-c { stop-color: var(--cc-teal); }
body.cc-standalone .cc-page-hero-art .cc-hero-dot-a { fill: var(--cc-primary); }
body.cc-standalone .cc-page-hero-art .cc-hero-dot-b { fill: var(--cc-accent); }
body.cc-standalone .cc-page-hero-art .cc-hero-dot-c { fill: var(--cc-teal); }
body.cc-standalone .cc-page-hero-art .cc-hero-bar-a { fill: var(--cc-primary); }
body.cc-standalone .cc-page-hero-art .cc-hero-bar-b { fill: var(--cc-accent); }

body.cc-standalone .cc-side {
    position: relative;
    overflow: hidden;
}

body.cc-standalone .cc-side::before,
body.cc-standalone .cc-side::after,
html[data-cc-theme="dark"] body.cc-standalone .cc-side::before {
    content: none;
    display: none;
}

body.cc-standalone .cc-side > * {
    position: relative;
    z-index: 1;
}

body.cc-standalone .cc-chart-panel::after,
html[data-cc-theme="dark"] body.cc-standalone .cc-chart-panel::after {
    content: none;
    display: none;
}

body.cc-standalone .cc-chart-panel > * {
    position: relative;
    z-index: 1;
}

@keyframes ccOrbDrift {
    0% { transform: translate3d(0, 0, 0) scale(1); }
    50% { transform: translate3d(18px, -14px, 0) scale(1.05); }
    100% { transform: translate3d(-12px, 10px, 0) scale(0.98); }
}

@media (prefers-reduced-motion: reduce) {
    body.cc-standalone .cc-ambient-orb {
        animation: none !important;
    }
}

@media (max-width: 900px) {
    body.cc-standalone .cc-page-hero-art {
        display: none;
    }
    body.cc-standalone .cc-ambient-ring {
        display: none;
    }
}
