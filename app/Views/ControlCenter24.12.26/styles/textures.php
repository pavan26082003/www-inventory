/* Control Center — atmospheric gradients, textures, decorative graphics */

body.cc-standalone .cc-surface {
    position: relative;
    isolation: isolate;
}

body.cc-standalone .cc-ambient {
    position: absolute;
    inset: 0;
    pointer-events: none;
    z-index: 0;
    overflow: hidden;
}

body.cc-standalone .cc-ambient-orb {
    position: absolute;
    border-radius: 50%;
    filter: blur(48px);
    opacity: 0.28;
    will-change: transform;
    animation: ccOrbDrift 22s ease-in-out infinite alternate;
}

body.cc-standalone .cc-ambient-orb.is-a {
    width: min(48vw, 520px);
    height: min(48vw, 520px);
    top: -12%;
    right: -8%;
    background: radial-gradient(circle at 35% 35%, var(--cc-accent-soft), var(--cc-primary-soft) 45%, transparent 70%);
}

body.cc-standalone .cc-ambient-orb.is-b {
    width: min(42vw, 460px);
    height: min(42vw, 460px);
    left: -10%;
    bottom: 8%;
    background: radial-gradient(circle at 40% 40%, var(--cc-teal-soft), var(--cc-primary-tint) 50%, transparent 72%);
    animation-delay: -7s;
    animation-duration: 28s;
}

body.cc-standalone .cc-ambient-orb.is-c {
    width: min(36vw, 380px);
    height: min(36vw, 380px);
    right: 18%;
    bottom: -12%;
    background: radial-gradient(circle at 50% 50%, var(--cc-brand-soft), transparent 68%);
    animation-delay: -12s;
    animation-duration: 26s;
    opacity: 0.4;
}

body.cc-standalone .cc-ambient-ring {
    position: absolute;
    border: 1px solid color-mix(in srgb, var(--cc-primary) 18%, transparent);
    border-radius: 50%;
    opacity: 0.7;
}

body.cc-standalone .cc-ambient-ring.is-a {
    width: 280px;
    height: 280px;
    top: 12%;
    right: 6%;
    border-color: color-mix(in srgb, var(--cc-accent) 22%, transparent);
    box-shadow: inset 0 0 40px var(--cc-accent-soft);
}

body.cc-standalone .cc-ambient-ring.is-b {
    width: 160px;
    height: 160px;
    top: 18%;
    right: 12%;
    border-color: color-mix(in srgb, var(--cc-teal) 20%, transparent);
}

body.cc-standalone .cc-ambient-grid {
    position: absolute;
    inset: 0;
    opacity: 0.55;
    background-image:
        linear-gradient(var(--cc-grid-line) 1px, transparent 1px),
        linear-gradient(90deg, var(--cc-grid-line) 1px, transparent 1px);
    background-size: 48px 48px;
    mask-image: radial-gradient(ellipse 80% 70% at 50% 20%, #000 20%, transparent 75%);
    -webkit-mask-image: radial-gradient(ellipse 80% 70% at 50% 20%, #000 20%, transparent 75%);
}

body.cc-standalone .cc-ambient-noise {
    position: absolute;
    inset: 0;
    opacity: var(--cc-noise-opacity);
    background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.55'/%3E%3C/svg%3E");
    background-size: 180px 180px;
    mix-blend-mode: soft-light;
}

body.cc-standalone .cc-ambient-beam {
    position: absolute;
    top: -20%;
    left: 35%;
    width: 42%;
    height: 70%;
    background: linear-gradient(180deg, var(--cc-primary-soft), var(--cc-accent-soft), transparent 80%);
    transform: rotate(18deg);
    filter: blur(28px);
    opacity: 0.7;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-ambient-orb.is-a {
    opacity: 0.7;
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
    content: "";
    position: absolute;
    inset: 0;
    background:
        linear-gradient(115deg, transparent 55%, var(--cc-accent-soft) 78%, transparent 100%),
        radial-gradient(120px 80px at 88% 30%, var(--cc-primary-soft), transparent 70%);
    pointer-events: none;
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

body.cc-standalone .cc-side::before {
    content: "";
    position: absolute;
    inset: 0;
    background:
        radial-gradient(120% 80% at 0% 0%, var(--cc-sidebar-overlay-a), transparent 55%),
        radial-gradient(90% 70% at 100% 100%, var(--cc-sidebar-overlay-b), transparent 50%),
        linear-gradient(165deg, rgba(255, 255, 255, 0.35), transparent 42%);
    pointer-events: none;
    z-index: 0;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-side::before {
    background:
        radial-gradient(120% 80% at 0% 0%, var(--cc-sidebar-overlay-a), transparent 55%),
        radial-gradient(90% 70% at 100% 100%, var(--cc-sidebar-overlay-b), transparent 50%),
        linear-gradient(165deg, rgba(255, 255, 255, 0.04), transparent 40%);
}

body.cc-standalone .cc-side::after {
    content: "";
    position: absolute;
    inset: 0;
    opacity: 0.18;
    background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 160 160' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='2' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
    background-size: 140px 140px;
    mix-blend-mode: overlay;
    pointer-events: none;
    z-index: 0;
}

body.cc-standalone .cc-side > * {
    position: relative;
    z-index: 1;
}

body.cc-standalone .cc-chart-panel::after,
body.cc-standalone .cc-kpi-card::before {
    content: "";
    position: absolute;
    inset: 0;
    pointer-events: none;
    background:
        linear-gradient(135deg, rgba(255, 255, 255, 0.18), transparent 42%),
        radial-gradient(80px 60px at 100% 0%, rgba(14, 165, 233, 0.1), transparent 70%);
    opacity: 0.9;
    z-index: 0;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-chart-panel::after,
html[data-cc-theme="dark"] body.cc-standalone .cc-kpi-card::before {
    background:
        linear-gradient(135deg, rgba(255, 255, 255, 0.04), transparent 42%),
        radial-gradient(80px 60px at 100% 0%, rgba(56, 189, 248, 0.1), transparent 70%);
}

body.cc-standalone .cc-chart-panel > *,
body.cc-standalone .cc-kpi-card > * {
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
