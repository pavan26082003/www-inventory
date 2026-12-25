/* Control Center — shell, layout, navigation, theme */

html:has(body.cc-standalone),
html:has(body.cc-standalone) body,
html body.cc-standalone {
    height: 100% !important;
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 !important;
    padding: 0 !important;
    overflow: hidden !important;
    border: 0 !important;
}

/* Pin Control Center to the viewport — cancels Rise navbar / page-wrapper offsets */
body.cc-standalone {
    position: fixed !important;
    inset: 0 !important;
    top: 0 !important;
    right: 0 !important;
    bottom: 0 !important;
    left: 0 !important;
    height: 100vh !important;
    height: 100dvh !important;
    max-height: 100vh !important;
    max-height: 100dvh !important;
    width: 100vw !important;
    overflow: hidden !important;
    background: var(--cc-bg);
    color: var(--cc-text);
    font-family: var(--cc-font);
    -webkit-font-smoothing: antialiased;
}

/* Kill Rise global chrome offsets (navbar / page-container) on CC pages */
body.cc-standalone .navbar,
body.cc-standalone .navbar-fixed-top,
body.cc-standalone .navbar-nav,
body.cc-standalone .sidebar,
body.cc-standalone #sidebar,
body.cc-standalone .page-topbar,
body.cc-standalone .page-container,
body.cc-standalone .public-page-container {
    display: none !important;
    height: 0 !important;
    min-height: 0 !important;
    margin: 0 !important;
    padding: 0 !important;
    border: 0 !important;
}

body.cc-standalone .page-container,
body.cc-standalone .public-page-container {
    margin: 0 !important;
    margin-top: 0 !important;
    margin-left: 0 !important;
    padding: 0 !important;
    height: 100% !important;
    width: 100% !important;
}

body.cc-standalone.cc-nav-locked {
    overflow: hidden !important;
}

body.cc-standalone .cc-standalone-page {
    position: absolute !important;
    inset: 0 !important;
    top: 0 !important;
    left: 0 !important;
    right: 0 !important;
    bottom: 0 !important;
    height: 100% !important;
    width: 100% !important;
    max-height: none !important;
    margin: 0 !important;
    padding: 0 !important;
    overflow: hidden !important;
}

body.cc-standalone #page-content,
body.cc-standalone #page-content.page-wrapper,
body.cc-standalone .page-wrapper {
    position: absolute !important;
    inset: 0 !important;
    top: 0 !important;
    left: 0 !important;
    right: 0 !important;
    bottom: 0 !important;
    margin: 0 !important;
    padding: 0 !important;
    max-width: none !important;
    width: 100% !important;
    height: 100% !important;
    max-height: none !important;
    min-height: 0 !important;
    overflow: hidden !important;
}

body.cc-standalone .cc-page {
    display: flex;
    flex-direction: column;
    position: absolute !important;
    inset: 0 !important;
    top: 0 !important;
    left: 0 !important;
    right: 0 !important;
    bottom: 0 !important;
    height: 100% !important;
    max-height: none !important;
    min-height: 0;
    width: 100% !important;
    padding: 0 !important;
    margin: 0 !important;
    color: var(--cc-text);
    font-family: var(--cc-font);
    background: var(--cc-bg);
    border-radius: 0;
    overflow: hidden;
}

body.cc-standalone .cc-side-backdrop {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 1040;
    background: var(--cc-overlay);
    border: 0;
    padding: 0;
    margin: 0;
    cursor: pointer;
    transition: opacity var(--cc-ease);
}

body.cc-standalone .cc-side-backdrop:not([hidden]) {
    display: block;
}

body.cc-standalone .cc-shell {
    display: grid;
    grid-template-columns: var(--cc-sidebar-w) minmax(0, 1fr);
    gap: 0;
    align-items: stretch;
    flex: 1 1 auto;
    height: 100% !important;
    max-height: none !important;
    min-height: 0;
    width: 100% !important;
    margin: 0 !important;
    padding: 0 !important;
    background: var(--cc-bg);
    border: 0;
    position: absolute !important;
    inset: 0 !important;
    top: 0 !important;
    left: 0 !important;
    overflow: hidden;
    transition: grid-template-columns var(--cc-ease);
}

body.cc-standalone .cc-shell.cc-side-collapsed {
    grid-template-columns: var(--cc-sidebar-collapsed-w) minmax(0, 1fr);
}

body.cc-standalone .cc-side {
    align-self: stretch;
    height: 100%;
    max-height: none;
    width: var(--cc-sidebar-w);
    display: flex;
    flex-direction: column;
    background:
        radial-gradient(120% 70% at 0% 0%, var(--cc-sidebar-overlay-a), transparent 55%),
        radial-gradient(90% 60% at 100% 100%, var(--cc-sidebar-overlay-b), transparent 50%),
        var(--cc-sidebar);
    border-right: 1px solid var(--cc-sidebar-border);
    color: var(--cc-sidebar-text);
    padding: 10px 14px 12px;
    margin: 0;
    z-index: 1050;
    overflow: hidden;
    transition: width var(--cc-ease), padding var(--cc-ease), background var(--cc-ease), color var(--cc-ease);
    box-shadow: 4px 0 24px rgba(15, 31, 26, 0.04);
}

body.cc-standalone .cc-shell.cc-side-collapsed .cc-side {
    width: var(--cc-sidebar-collapsed-w);
    padding: 14px 10px 12px;
}

body.cc-standalone .cc-side-brand {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 2px 4px 10px;
    border-bottom: 1px solid var(--cc-sidebar-border);
    margin-bottom: 8px;
    flex-shrink: 0;
    min-width: 0;
}

body.cc-standalone .cc-side-profile {
    display: flex;
    align-items: center;
    gap: 10px;
    margin: 0 0 14px;
    padding: 8px 8px 12px;
    border: 0;
    border-bottom: 1px solid var(--cc-sidebar-border);
    border-radius: 0;
    background: transparent;
    flex-shrink: 0;
    min-width: 0;
}

body.cc-standalone .cc-side-profile-avatar {
    width: 34px;
    height: 34px;
    border-radius: 10px;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    font-size: 0.68rem;
    font-weight: 700;
    letter-spacing: 0.02em;
    color: #fff;
    background: linear-gradient(145deg, var(--cc-primary), var(--cc-accent));
    box-shadow: 0 0 0 3px var(--cc-primary-soft);
}

body.cc-standalone .cc-side-profile-copy {
    min-width: 0;
    flex: 1 1 auto;
}

body.cc-standalone .cc-side-profile-copy strong {
    display: block;
    font-size: 0.84rem;
    font-weight: 650;
    color: var(--cc-sidebar-ink);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

body.cc-standalone .cc-side-profile-copy span {
    display: block;
    margin-top: 1px;
    font-size: 0.7rem;
    color: var(--cc-sidebar-muted);
}

body.cc-standalone .cc-side-brand-copy {
    min-width: 0;
    flex: 1 1 auto;
    overflow: hidden;
}

body.cc-standalone .cc-side-collapse-btn,
body.cc-standalone .cc-side-rail-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    margin-left: auto;
    padding: 0;
    border: 1px solid var(--cc-sidebar-border);
    border-radius: 8px;
    background: var(--cc-sidebar-profile-bg);
    color: var(--cc-sidebar-muted);
    cursor: pointer;
    flex-shrink: 0;
    transition: background var(--cc-ease), color var(--cc-ease), border-color var(--cc-ease);
}

body.cc-standalone .cc-side-collapse-btn:hover,
body.cc-standalone .cc-side-rail-btn:hover,
body.cc-standalone .cc-side-collapse-btn[aria-pressed="true"],
body.cc-standalone .cc-side-rail-btn[aria-pressed="true"] {
    border-color: var(--cc-border-strong);
    background: var(--cc-sidebar-hover);
    color: var(--cc-sidebar-ink);
}

body.cc-standalone .cc-side-collapse-btn svg,
body.cc-standalone .cc-side-rail-btn svg,
body.cc-standalone .cc-side-collapse-btn .feather,
body.cc-standalone .cc-side-rail-btn .feather {
    width: 15px;
    height: 15px;
}

/* Theme toggle — top bar only */
body.cc-standalone .cc-theme-toggle {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    padding: 0;
    border: 1px solid var(--cc-border);
    border-radius: 8px;
    background: var(--cc-card);
    color: var(--cc-muted);
    cursor: pointer;
    flex-shrink: 0;
    transition: border-color var(--cc-ease), color var(--cc-ease), background var(--cc-ease);
}

body.cc-standalone .cc-theme-toggle:hover {
    border-color: var(--cc-border-strong);
    color: var(--cc-ink);
    background: var(--cc-elevated);
}

body.cc-standalone .cc-theme-toggle svg,
body.cc-standalone .cc-theme-toggle .feather {
    width: 16px;
    height: 16px;
}

body.cc-standalone .cc-side-mark {
    display: grid;
    place-items: center;
    width: 36px;
    height: 36px;
    border-radius: 12px;
    background: linear-gradient(145deg, #f97316 0%, #fb923c 55%, #fff7ed 140%);
    color: #fff;
    font-family: var(--cc-display);
    font-size: 1rem;
    font-weight: 800;
    letter-spacing: -0.02em;
    flex-shrink: 0;
    box-shadow: 0 8px 18px rgba(249, 115, 22, 0.28);
}

html[data-cc-theme="dark"] body.cc-standalone .cc-side-mark {
    background: linear-gradient(145deg, #f97316 0%, #fb923c 55%, #fff7ed 140%);
    color: #fff;
    border: 0;
}

body.cc-standalone .cc-side-brand strong {
    display: block;
    font-family: var(--cc-display);
    font-size: 0.78rem;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--cc-sidebar-ink);
    font-weight: 750;
}

body.cc-standalone .cc-side-brand div span {
    display: block;
    margin-top: 1px;
    font-family: var(--cc-display);
    font-size: 0.74rem;
    font-weight: 500;
    letter-spacing: 0;
    color: var(--cc-sidebar-muted);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Collapsed rail — icons only */
body.cc-standalone .cc-shell.cc-side-collapsed .cc-side-brand-copy,
body.cc-standalone .cc-shell.cc-side-collapsed .cc-side-profile-copy,
body.cc-standalone .cc-shell.cc-side-collapsed .cc-side-label,
body.cc-standalone .cc-shell.cc-side-collapsed .cc-side-link span.cc-side-link-text {
    display: none;
}

body.cc-standalone .cc-shell.cc-side-collapsed .cc-side-profile {
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 4px 0 14px;
    gap: 10px;
    border-bottom: 0;
}

body.cc-standalone .cc-shell.cc-side-collapsed .cc-side-collapse-btn {
    margin-left: 0;
}

body.cc-standalone .cc-shell.cc-side-collapsed .cc-side-mark {
    margin: 0;
}

body.cc-standalone .cc-shell.cc-side-collapsed .cc-side-link {
    justify-content: center;
    padding: 10px;
}

body.cc-standalone .cc-shell.cc-side-collapsed .cc-side-link.active::before {
    display: none;
}

body.cc-standalone .cc-shell.cc-side-collapsed .cc-side-group {
    align-items: stretch;
}

body.cc-standalone .cc-side-nav {
    display: flex;
    flex-direction: column;
    gap: 16px;
    flex: 1 1 auto;
    min-height: 0;
    overflow-x: hidden;
    overflow-y: auto;
    -webkit-overflow-scrolling: touch;
    overscroll-behavior: contain;
    padding-right: 2px;
}

body.cc-standalone .cc-side-group {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

body.cc-standalone .cc-side-label {
    padding: 0 12px 8px;
    font-size: 0.64rem;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: var(--cc-sidebar-muted);
}

body.cc-standalone .cc-side-link {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    border-radius: 12px;
    color: var(--cc-sidebar-text) !important;
    text-decoration: none !important;
    font-size: 0.88rem;
    font-weight: 500;
    transition: background var(--cc-ease), color var(--cc-ease), box-shadow var(--cc-ease), transform var(--cc-ease);
    position: relative;
}

body.cc-standalone .cc-side-link:hover {
    background: var(--cc-sidebar-hover);
    color: var(--cc-sidebar-ink) !important;
}

body.cc-standalone .cc-side-link.active {
    background: var(--cc-sidebar-active);
    color: #ffffff !important;
    font-weight: 650;
    box-shadow: 0 8px 18px var(--cc-sidebar-glow);
}

body.cc-standalone .cc-side-link.active::before {
    display: none;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-side-link.active {
    background: var(--cc-sidebar-active);
    color: #ffffff !important;
}

body.cc-standalone .cc-side-link svg,
body.cc-standalone .cc-side-link i,
body.cc-standalone .cc-side-link .feather {
    width: 16px !important;
    height: 16px !important;
    flex-shrink: 0;
    opacity: 0.85;
    stroke: currentColor !important;
}

body.cc-standalone .cc-main {
    min-width: 0;
    min-height: 0;
    height: 100%;
    max-height: 100vh;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

body.cc-standalone .cc-surface {
    flex: 1 1 auto;
    min-width: 0;
    min-height: 0;
    display: flex;
    flex-direction: column;
    background:
        radial-gradient(circle at 1px 1px, var(--cc-grid-dot) 1px, transparent 0) 0 0 / 22px 22px,
        var(--cc-mesh),
        var(--cc-bg);
    border: 0;
    border-radius: 0;
    box-shadow: none;
    overflow: hidden;
}

body.cc-standalone .cc-content-container {
    width: 100%;
    max-width: none;
    margin: 0;
    min-width: 0;
    min-height: 0;
    flex: 1 1 auto;
    display: flex;
    flex-direction: column;
    box-sizing: border-box;
    padding-left: 20px;
    padding-right: 20px;
}

body.cc-standalone .cc-surface-body > .cc-content-container {
    overflow: visible;
}

body.cc-standalone .cc-shell-top > .cc-content-container {
    flex: 0 0 auto;
}

body.cc-standalone .cc-shell-top {
    flex-shrink: 0;
    z-index: 20;
    width: 100%;
    background: rgba(255, 255, 255, 0.72);
    backdrop-filter: blur(12px);
    border-bottom: 1px solid var(--cc-border);
}

html[data-cc-theme="dark"] body.cc-standalone .cc-shell-top {
    background: rgba(15, 21, 34, 0.78);
}

/* Top bar — breadcrumb left, tools right (full-bleed) */
body.cc-standalone .cc-topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    width: 100%;
    max-width: none;
    margin: 0;
    padding: 8px 20px;
    box-sizing: border-box;
    min-height: 48px;
}

body.cc-standalone .cc-topbar-crumb {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    min-width: 0;
    color: var(--cc-muted);
    font-size: 0.8rem;
    font-weight: 500;
}

body.cc-standalone .cc-topbar-crumb-home {
    width: 14px;
    height: 14px;
    color: var(--cc-subtle);
}

body.cc-standalone .cc-topbar-crumb-sep {
    color: var(--cc-subtle);
}

body.cc-standalone .cc-topbar-crumb strong {
    color: var(--cc-ink);
    font-weight: 650;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

body.cc-standalone .cc-topbar-avatar {
    width: 34px;
    height: 34px;
    border-radius: 10px;
    display: inline-grid;
    place-items: center;
    font-size: 0.68rem;
    font-weight: 700;
    color: #fff;
    background: linear-gradient(145deg, var(--cc-primary), var(--cc-accent));
    box-shadow: var(--cc-shadow-sm);
}

body.cc-standalone .cc-page-hero {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
    margin: 0 0 14px;
    padding: 12px 16px;
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius-xl);
    background:
        var(--cc-hero-grad),
        linear-gradient(160deg, var(--cc-surface-glass), var(--cc-card));
    box-shadow: var(--cc-shadow-sm);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
}

body.cc-standalone .cc-page-title {
    margin: 0;
    font-family: var(--cc-display);
    font-size: clamp(1.25rem, 1.1rem + 0.55vw, 1.55rem);
    font-weight: 780;
    letter-spacing: -0.035em;
    line-height: 1.15;
    color: var(--cc-ink);
}

body.cc-standalone .cc-page-subtitle {
    margin: 4px 0 0;
    max-width: 64ch;
    font-size: 0.84rem;
    line-height: 1.45;
    color: var(--cc-muted);
}

body.cc-standalone .cc-page-actions {
    display: inline-flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
    justify-content: flex-end;
}

body.cc-standalone .cc-topbar-tools {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
    flex-wrap: wrap;
    margin-left: auto;
}

body.cc-standalone .cc-nav-toggle {
    display: none;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    margin: 0 auto 0 0;
    padding: 0;
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius-sm);
    background: var(--cc-elevated);
    color: var(--cc-ink);
    cursor: pointer;
    transition: border-color var(--cc-ease), background var(--cc-ease);
}

body.cc-standalone .cc-nav-toggle:hover {
    border-color: var(--cc-border-strong);
    background: var(--cc-primary-soft);
    color: var(--cc-primary);
}

body.cc-standalone .cc-nav-toggle svg,
body.cc-standalone .cc-nav-toggle .feather {
    width: 18px;
    height: 18px;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-theme-icon-moon,
body.cc-standalone .cc-page[data-cc-theme="dark"] .cc-theme-icon-moon {
    display: none;
}

html[data-cc-theme="dark"] body.cc-standalone .cc-theme-icon-sun,
body.cc-standalone .cc-page[data-cc-theme="dark"] .cc-theme-icon-sun {
    display: block;
}

html:not([data-cc-theme="dark"]) body.cc-standalone .cc-theme-icon-sun,
body.cc-standalone .cc-page:not([data-cc-theme="dark"]) .cc-theme-icon-sun {
    display: none;
}

html:not([data-cc-theme="dark"]) body.cc-standalone .cc-theme-icon-moon,
body.cc-standalone .cc-page:not([data-cc-theme="dark"]) .cc-theme-icon-moon {
    display: block;
}

body.cc-standalone .cc-surface-body {
    flex: 1 1 auto;
    min-width: 0;
    min-height: 0;
    padding: 10px 0 16px;
    background: transparent;
    overflow-x: hidden;
    overflow-y: auto;
    -webkit-overflow-scrolling: touch;
    overscroll-behavior: contain;
}

body.cc-standalone .cc-hero {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    padding: 18px 20px;
    background: var(--cc-hero-grad);
    border: 1px solid var(--cc-border);
    border-radius: var(--cc-radius-lg);
    box-shadow: var(--cc-shadow-sm);
}

body.cc-standalone .cc-hero-in-surface {
    margin: 0;
    border: 0;
    border-radius: 0;
    box-shadow: none;
    background: transparent;
    padding: 10px 0;
    min-height: 0;
    align-items: center;
    flex-wrap: nowrap;
    gap: 12px;
}

body.cc-standalone .cc-hero-toolbar {
    justify-content: flex-end;
}

body.cc-standalone .cc-hero-toolbar .cc-hero-tools {
    margin-left: auto;
}

body.cc-standalone .cc-hero-in-surface .cc-nav-toggle {
    margin: 0;
}

body.cc-standalone .cc-hero-copy {
    flex: 1 1 200px;
    min-width: 0;
}

body.cc-standalone .cc-hero-tools {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    flex-shrink: 0;
}

body.cc-standalone .cc-hero h1 {
    margin: 0 0 4px;
    font-family: var(--cc-display);
    font-size: 1.35rem;
    font-weight: 700;
    letter-spacing: -0.03em;
    color: var(--cc-ink);
}

body.cc-standalone .cc-hero-in-surface h1 {
    font-size: 1.2rem;
    margin: 0;
}

body.cc-standalone .cc-hero p {
    margin: 0;
    color: var(--cc-muted);
    font-size: 0.875rem;
    line-height: 1.45;
    max-width: 56ch;
}

body.cc-standalone .cc-hero-in-surface p {
    margin-top: 2px;
    font-size: 0.8rem;
}

body.cc-standalone .cc-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    align-items: center;
}

/* Ensure nested panels/tables never trap page scroll oddly */
body.cc-standalone .cc-surface-body .cc-panel,
body.cc-standalone .cc-surface-body .table-responsive {
    max-width: 100%;
}

body.cc-standalone .cc-side-nav {
    -webkit-overflow-scrolling: touch;
    overscroll-behavior: contain;
}
