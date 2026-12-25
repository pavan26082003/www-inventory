/* Control Center ? #ajaxModal shell + form layouts */

body.cc-standalone .cc-mandatory-banner {
    margin: 0 0 14px;
    padding: 12px 14px;
    border-radius: var(--cc-radius-md);
    border: 1px solid color-mix(in srgb, var(--cc-primary) 35%, var(--cc-border));
    background: var(--cc-primary-soft);
    color: var(--cc-ink);
    font-size: 0.86rem;
    font-weight: 600;
    line-height: 1.4;
}

#ajaxModal[data-cc-mandatory-branch="1"] .btn-close,
#ajaxModal[data-cc-mandatory-branch="1"] .close {
    display: none !important;
}

body.cc-standalone .cc-table tr.is-selected td {
    background: var(--cc-primary-tint);
}

body.cc-standalone .cc-table tr.is-selected td:first-child {
    box-shadow: inset 3px 0 0 var(--cc-primary);
}

#ajaxModal {
    z-index: 20050 !important;
    color: var(--cc-text, #1c1917);
}

html[data-cc-theme="dark"] #ajaxModal .modal-content,
html[data-cc-theme="dark"] #ajaxModal .modal-header,
html[data-cc-theme="dark"] #ajaxModal .modal-footer,
html[data-cc-theme="dark"] #ajaxModal .modal-body {
    background: var(--cc-surface);
    color: var(--cc-text);
    border-color: var(--cc-border);
}

html[data-cc-theme="dark"] #ajaxModal .modal-header,
html[data-cc-theme="dark"] #ajaxModal .modal-footer {
    background: var(--cc-elevated);
}

html[data-cc-theme="dark"] #ajaxModal .form-control,
html[data-cc-theme="dark"] #ajaxModal select,
html[data-cc-theme="dark"] #ajaxModal textarea,
html[data-cc-theme="dark"] #ajaxModal input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):not([type="file"]) {
    background: var(--cc-input);
    color: var(--cc-text);
    border-color: var(--cc-border-strong);
}

html[data-cc-theme="dark"] #ajaxModal .btn-close {
    filter: invert(1) grayscale(1);
}

.modal-backdrop.show {
    z-index: 20040 !important;
}

#ajaxModal .modal-dialog.custom-modal-lg,
#ajaxModal .modal-dialog.cc-modal-wide {
    max-width: min(920px, 92vw) !important;
    width: 92vw !important;
    margin: 1.25rem auto;
}

#ajaxModal .modal-dialog.cc-modal-brand {
    max-width: min(800px, 94vw) !important;
    width: min(800px, 94vw) !important;
}

#ajaxModal .modal-dialog.cc-modal-brand-detail,
#ajaxModal .modal-dialog.cc-modal-access-detail,
#ajaxModal .modal-dialog.cc-modal-sub-detail,
#ajaxModal .modal-dialog.cc-modal-grant-detail {
    max-width: min(920px, 96vw) !important;
    width: min(920px, 96vw) !important;
}

#ajaxModal .modal-dialog.cc-modal-branch {
    max-width: min(720px, 94vw) !important;
    width: min(720px, 94vw) !important;
}

#ajaxModal .modal-dialog.cc-modal-grant {
    max-width: min(880px, 94vw) !important;
    width: min(880px, 94vw) !important;
}

#ajaxModal .modal-dialog.cc-modal-access {
    max-width: min(720px, 94vw) !important;
    width: min(720px, 94vw) !important;
}

#ajaxModal .modal-dialog.cc-modal-sub {
    max-width: min(640px, 94vw) !important;
    width: min(640px, 94vw) !important;
}

#ajaxModal .modal-content {
    display: flex;
    flex-direction: column;
    max-height: calc(100dvh - 2.5rem);
    min-height: 0;
    border-radius: 14px;
    border: 1px solid var(--cc-border, #e8eaef);
    box-shadow: 0 24px 48px rgba(15, 23, 42, 0.14);
    overflow: hidden;
    background: var(--cc-surface, #fff);
}

#ajaxModal .modal-header {
    position: sticky;
    top: 0;
    z-index: 3;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px 18px;
    border-bottom: 1px solid var(--cc-border, #e8eaef);
    background: var(--cc-surface, #fff);
}

#ajaxModal #ajaxModalTitle {
    margin: 0;
    font-family: var(--cc-display, "Outfit", sans-serif);
    font-size: 0.98rem;
    font-weight: 700;
    color: var(--cc-ink, #0f172a);
    letter-spacing: -0.015em;
    line-height: 1.25;
}

#ajaxModal .modal-header .btn-close {
    margin: 0 0 0 auto;
    padding: 0;
    width: 28px;
    height: 28px;
    border-radius: 8px;
    opacity: 0.55;
}

#ajaxModal .modal-header .btn-close:hover {
    opacity: 0.9;
    background: var(--cc-elevated);
}

#ajaxModal .modal-body {
    flex: 1 1 auto;
    min-height: 0;
    overflow-x: hidden;
    overflow-y: auto;
    overscroll-behavior: contain;
    padding: 16px 18px;
    -webkit-overflow-scrolling: touch;
    touch-action: pan-y;
    background: var(--cc-surface, #fff);
}

#ajaxModal .modal-footer {
    position: sticky;
    bottom: 0;
    z-index: 3;
    flex-shrink: 0;
    display: flex;
    flex-wrap: nowrap;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
    padding: 11px 18px 13px;
    border-top: 1px solid var(--cc-border, #e8eaef);
    background: var(--cc-elevated, #f8fafc);
}

#ajaxModal .modal-footer .cc-btn,
#ajaxModal .modal-footer .btn {
    min-height: 34px;
    padding: 0 14px;
    border-radius: 8px;
    font-size: 0.82rem;
    font-weight: 650;
}

#ajaxModal .modal-footer .cc-btn-primary,
#ajaxModal .modal-footer .btn-primary {
    background: linear-gradient(180deg, var(--cc-accent), var(--cc-primary));
    border-color: transparent;
    color: #fff !important;
}

html[data-cc-theme="dark"] #ajaxModal .modal-footer .cc-btn-primary,
html[data-cc-theme="dark"] #ajaxModal .modal-footer .btn-primary,
html[data-cc-theme="dark"] #ajaxModal .modal-footer .cc-btn-primary:hover,
html[data-cc-theme="dark"] #ajaxModal .modal-footer .btn-primary:hover {
    color: #04130c !important;
}

#ajaxModal .modal-footer .cc-btn-ghost,
#ajaxModal .modal-footer .btn-default,
#ajaxModal .modal-footer .btn-secondary {
    background: transparent;
    border: 1px solid var(--cc-border-strong);
    color: var(--cc-text) !important;
}

html[data-cc-theme="dark"] #ajaxModal .modal-footer .cc-btn-ghost,
html[data-cc-theme="dark"] #ajaxModal .modal-footer .btn-default,
html[data-cc-theme="dark"] #ajaxModal .modal-footer .btn-secondary {
    background: var(--cc-card);
    border-color: var(--cc-border-strong);
    color: var(--cc-ink) !important;
}

#ajaxModal .modal-body.cc-brand-sheet {
    padding: 16px 18px 12px !important;
}

#ajaxModal .modal-body.cc-brand-dossier {
    padding: 0 !important;
    background:
        radial-gradient(120% 80% at 0% 0%, var(--cc-primary-soft), transparent 55%),
        radial-gradient(90% 70% at 100% 0%, rgba(24, 128, 56, 0.05), transparent 50%),
        var(--cc-surface, #ffffff);
}

#ajaxModal .modal-footer.cc-brand-sheet-actions {
    background: var(--cc-elevated, #f8fafc) !important;
}

#ajaxModal .table-responsive {
    overflow-x: auto;
    max-width: 100%;
}

/* Access form */
#ajaxModal .cc-access-form .modal-body {
    padding: 14px 16px 12px !important;
}

#ajaxModal .modal-body > .container-fluid,
#ajaxModal .cc-access-form .container-fluid {
    padding: 0;
    width: 100%;
    max-width: none;
}

/* Subscription edit */
#ajaxModal .cc-sub-edit {
    padding: 0;
}

#ajaxModal .cc-sub-edit-lead {
    margin: 0 0 12px;
    font-size: 0.78rem;
    line-height: 1.4;
    color: var(--cc-muted, #64748b);
}

#ajaxModal .cc-sub-edit-section {
    margin-bottom: 12px;
    padding: 12px 14px;
    border: 1px solid var(--cc-border, #e8eaef);
    border-radius: 10px;
    background: var(--cc-elevated, #fafbfd);
}

#ajaxModal .cc-sub-edit-section:last-of-type {
    margin-bottom: 0;
}

#ajaxModal .cc-sub-edit-section-head {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 10px;
}

#ajaxModal .cc-sub-edit-section-head h3 {
    margin: 0;
    font-size: 0.68rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: var(--cc-ink, #0f172a);
}

#ajaxModal .cc-sub-edit-section-head span {
    font-size: 0.68rem;
    color: var(--cc-subtle, #94a3b8);
}

#ajaxModal .cc-sub-edit-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px 12px;
}

#ajaxModal .cc-sub-field {
    display: flex;
    flex-direction: column;
    gap: 5px;
    min-width: 0;
}

#ajaxModal .cc-sub-field label {
    display: block;
    margin: 0;
    font-size: 0.68rem;
    font-weight: 650;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--cc-muted, #64748b);
}

#ajaxModal .cc-sub-field label span {
    color: var(--cc-danger, #e11d48);
    text-transform: none;
}

#ajaxModal .cc-sub-field-full {
    grid-column: 1 / -1;
}

#ajaxModal .cc-sub-field small {
    display: block;
    margin: 0;
    font-size: 0.68rem;
    line-height: 1.35;
    color: var(--cc-subtle, #94a3b8);
}

#ajaxModal .cc-sub-edit-footer {
    display: flex;
    flex-wrap: nowrap;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
    padding: 11px 18px 13px;
    border-top: 1px solid var(--cc-border, #e8eaef);
    background: var(--cc-elevated, #f8fafc);
}

/* Detail / sheet helpers */
#ajaxModal .cc-modal-hero {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 14px;
}

#ajaxModal .cc-modal-hero h4 {
    margin: 0 0 4px;
    font-size: 1.02rem;
    font-weight: 700;
    color: var(--cc-ink, #0f172a);
}

#ajaxModal .cc-modal-hero-meta {
    color: var(--cc-muted, #64748b);
    font-size: 0.8rem;
}

#ajaxModal .cc-brand-sheet-id {
    margin-bottom: 12px;
}

#ajaxModal .cc-brand-sheet-id span {
    display: block;
    margin-top: 2px;
    color: var(--cc-muted, #64748b);
    font-size: 0.76rem;
    font-weight: 500;
}

#ajaxModal .cc-id {
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
    word-break: break-word;
}

#ajaxModal .cc-modal-section {
    margin-bottom: 14px;
}

#ajaxModal .cc-modal-section-spaced {
    margin-top: 14px;
}

#ajaxModal .cc-modal-section-head strong {
    display: block;
    font-size: 0.68rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--cc-muted, #64748b);
}

#ajaxModal .cc-modal-section-hint {
    color: var(--cc-subtle, #94a3b8);
    font-size: 0.72rem;
    margin: 2px 0 8px;
}

#ajaxModal .cc-modal-hero-note {
    margin: 8px 0 0;
    color: var(--cc-muted, #64748b);
    font-size: 0.76rem;
    line-height: 1.45;
}

#ajaxModal .cc-modal-subline {
    color: var(--cc-subtle, #94a3b8);
    font-size: 0.72rem;
}

#ajaxModal .cc-modal-subline-sm {
    color: var(--cc-subtle, #94a3b8);
    font-size: 0.7rem;
    margin-top: 3px;
}

#ajaxModal .cc-chip-list {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
}

#ajaxModal .cc-table-responsive-tight {
    margin-top: 6px;
}

#ajaxModal .cc-table.cc-table-flush,
#ajaxModal .table.table-sm {
    margin: 0;
}

#ajaxModal .cc-perm-summary {
    font-size: 0.76rem;
}

#ajaxModal .cc-muted {
    color: var(--cc-subtle, #94a3b8);
    font-size: 0.76rem;
}

/* Mini / brand / branch forms */
#ajaxModal .cc-mini-form .modal-body {
    padding: 16px 18px 12px !important;
}

#ajaxModal .cc-mini-form .cc-grid {
    display: grid;
    grid-template-columns: repeat(12, minmax(0, 1fr));
    column-gap: 12px;
    row-gap: 12px;
}

#ajaxModal .cc-mini-form .cc-span-12 { grid-column: span 12; }
#ajaxModal .cc-mini-form .cc-span-10 { grid-column: span 10; }
#ajaxModal .cc-mini-form .cc-span-8 { grid-column: span 8; }
#ajaxModal .cc-mini-form .cc-span-5 { grid-column: span 5; }
#ajaxModal .cc-mini-form .cc-span-4 { grid-column: span 4; }
#ajaxModal .cc-mini-form .cc-span-3 { grid-column: span 3; }
#ajaxModal .cc-mini-form .cc-span-2 { grid-column: span 2; }
#ajaxModal .cc-mini-form .cc-span-1 { grid-column: span 1; }

#ajaxModal .cc-mini-footer {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
}

#ajaxModal .cc-brand-form .modal-body {
    padding: 16px 18px 12px !important;
    background: var(--cc-surface, #fff);
}

#ajaxModal .cc-brand-stack {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    column-gap: 12px;
    row-gap: 12px;
}

#ajaxModal .cc-brand-full {
    grid-column: 1 / -1;
}

#ajaxModal .cc-logo-tile {
    width: 100%;
    aspect-ratio: 1;
    max-width: 88px;
    border-radius: 12px;
    border: 1.5px dashed color-mix(in srgb, var(--cc-primary, #4f46e5) 35%, var(--cc-border));
    background: var(--cc-elevated, #f8fafc);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    cursor: pointer;
    transition: border-color var(--cc-ease), background var(--cc-ease);
}

#ajaxModal .cc-logo-tile:hover {
    border-color: var(--cc-primary);
    background: var(--cc-primary-tint, #eef2ff);
}

#ajaxModal .cc-logo-tile img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

#ajaxModal .cc-brand-id-lock {
    display: flex;
    align-items: center;
    min-height: 36px;
    padding: 0 12px;
    border-radius: 8px;
    border: 1px solid var(--cc-border-strong, #dce3f0);
    background: var(--cc-elevated, #f8fafc);
}

#ajaxModal .cc-brand-id-value {
    font-family: var(--cc-font, "Outfit", sans-serif);
    font-size: 0.88rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    color: var(--cc-ink, #0f172a);
}

#ajaxModal .cc-doc-card {
    display: flex;
    flex-direction: column;
    gap: 4px;
    min-height: 72px;
    padding: 10px 12px;
    border: 1px dashed color-mix(in srgb, var(--cc-primary) 30%, var(--cc-border));
    border-radius: 8px;
    background: var(--cc-elevated, #fafbfd);
    cursor: pointer;
    position: relative;
    transition: border-color var(--cc-ease), background var(--cc-ease);
}

#ajaxModal .cc-doc-card:hover {
    border-color: var(--cc-primary);
    background: var(--cc-primary-tint, #eef2ff);
}

#ajaxModal .cc-doc-card input[type="file"] {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    opacity: 0;
    cursor: pointer;
}

#ajaxModal .cc-doc-card-label {
    font-size: 0.72rem;
    font-weight: 650;
    color: var(--cc-ink);
}

#ajaxModal .cc-doc-card-file {
    font-size: 0.7rem;
    color: var(--cc-muted);
}

#ajaxModal .cc-doc-link {
    display: inline-block;
    margin-top: 4px;
    font-size: 0.72rem;
    font-weight: 600;
    color: var(--cc-primary);
}

#ajaxModal .cc-branch-form .modal-body {
    padding: 16px 18px 12px !important;
}

#ajaxModal .cc-branch-section + .cc-branch-section {
    margin-top: 12px;
    padding-top: 12px;
    border-top: 1px solid var(--cc-border, #eef2f7);
}

#ajaxModal .cc-branch-section-label {
    display: block;
    margin: 0 0 8px;
    font-size: 0.68rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: var(--cc-subtle);
}

#ajaxModal .cc-branch-switch-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 8px 10px;
    border: 1px solid var(--cc-border);
    border-radius: 8px;
    background: var(--cc-elevated, #f8fafc);
}

#ajaxModal .cc-branch-switch {
    position: relative;
    display: inline-flex;
    cursor: pointer;
}

#ajaxModal .cc-branch-switch-ui {
    position: relative;
    display: block;
    width: 36px;
    height: 20px;
    border-radius: 999px;
    background: #cbd5e1;
    transition: background var(--cc-ease, 160ms ease);
}

#ajaxModal .cc-branch-switch-ui::after {
    content: "";
    position: absolute;
    top: 2px;
    left: 2px;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: #fff;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.18);
    transition: transform var(--cc-ease, 160ms ease);
}

#ajaxModal .cc-branch-switch input:checked + .cc-branch-switch-ui {
    background: var(--cc-primary, #4f46e5);
}

#ajaxModal .cc-branch-switch input:checked + .cc-branch-switch-ui::after {
    transform: translateX(16px);
}

#ajaxModal .cc-branch-switch input[type="checkbox"] {
    position: absolute;
    opacity: 0;
    width: 1px;
    height: 1px;
    pointer-events: none;
}

/* Brand pick menu styles live with .cc-brand-pick below. */

#cc-brand-form .cc-owner-menu {
    position: absolute;
    left: 0;
    right: 0;
    top: 62px;
    z-index: 8;
    max-height: 200px;
    overflow: auto;
    background: var(--cc-card, #fff);
    border: 1px solid var(--cc-border);
    border-radius: 8px;
    box-shadow: var(--cc-shadow-lg);
    padding: 4px;
}

#cc-brand-form .cc-brand-owner-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    width: 100%;
    min-height: 40px;
    padding: 7px 10px;
    border: 0;
    border-radius: 6px;
    background: transparent;
    text-align: left;
    cursor: pointer;
    color: var(--cc-text);
    font-size: 0.82rem;
}

#cc-brand-form .cc-brand-owner-item:hover {
    background: var(--cc-primary-soft, #eef0ff);
}

/* Grant / role form */
#cc-role-form.cc-role-form-add .cc-brand-stack,
#cc-role-form.cc-role-form-edit .cc-brand-stack {
    grid-template-columns: 1fr;
    row-gap: 14px;
}

#cc-role-form.cc-role-form-edit .cc-role-dossier,
#cc-role-form.cc-role-form-edit .cc-brand-full {
    grid-column: 1 / -1;
    width: 100%;
    min-width: 0;
}

#cc-role-form .modal-body {
    padding: 16px 20px 10px;
}

#cc-role-form .cc-grant-person {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr) auto;
    gap: 12px;
    align-items: center;
    padding: 12px 14px;
    border: 1px solid var(--cc-border, #e6ebf4);
    border-radius: 12px;
    background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
}

#ajaxModal .modal-body:has(.cc-sub-dossier),
#ajaxModal .modal-body:has(.cc-role-dossier) {
    padding: 0 !important;
    background:
        radial-gradient(120% 80% at 0% 0%, var(--cc-primary-soft), transparent 55%),
        radial-gradient(90% 70% at 100% 0%, rgba(24, 128, 56, 0.05), transparent 50%),
        var(--cc-surface, #ffffff);
}

#cc-role-form.cc-role-form-edit .modal-body {
    padding: 0 !important;
    background:
        radial-gradient(120% 80% at 0% 0%, var(--cc-primary-soft), transparent 55%),
        radial-gradient(90% 70% at 100% 0%, rgba(24, 128, 56, 0.05), transparent 50%),
        var(--cc-surface, #ffffff);
}

#cc-role-form .cc-role-dossier {
    display: flex;
    flex-direction: column;
    gap: 0;
}

#cc-role-form .cc-role-dossier-hero {
    margin: 0;
    border-radius: 0;
    border-left: 0;
    border-right: 0;
    border-top: 0;
}

#cc-role-form .cc-role-dossier-meta {
    display: flex;
    flex-direction: column;
    gap: 2px;
    margin: 0 0 8px;
}

#cc-role-form .cc-role-dossier-meta span {
    display: block;
    font-size: 0.78rem;
    color: var(--cc-muted, #5f6368);
    overflow-wrap: anywhere;
}

#cc-role-form .cc-role-dossier-metrics {
    padding: 14px 18px;
}

#cc-role-form .cc-role-dossier .cc-grant-apps,
#cc-role-form .cc-role-dossier .cc-grant-add-more {
    margin: 0 18px 14px;
}

#cc-role-form .cc-role-dossier-hero .cc-brand-avatar-xl {
    width: 64px;
    height: 64px;
    border-radius: 16px;
    font-size: 1.15rem;
}

#cc-role-form .cc-role-dossier-hero .cc-grant-user-status {
    min-width: 180px;
}

#cc-role-form .cc-role-dossier-hero .cc-grant-user-status select {
    width: 100%;
    min-height: 36px;
    margin-top: 4px;
}

@media (max-width: 760px) {
    #cc-role-form .cc-role-dossier-hero {
        grid-template-columns: 1fr;
    }
}

#cc-role-form .cc-role-dossier-hero .sr-only {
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

#cc-role-form .cc-role-add-hero {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    align-items: flex-start;
    flex-wrap: wrap;
    padding: 14px 16px;
    border: 1px solid var(--cc-border, #e6ebf4);
    border-radius: 14px;
    background:
        radial-gradient(120% 80% at 0% 0%, var(--cc-primary-soft), transparent 55%),
        var(--cc-elevated, #f8fafc);
}

#cc-role-form .cc-grant-row:not(.cc-grant-head) {
    padding: 12px 13px;
    border-radius: 12px;
    box-shadow: var(--cc-shadow-sm, 0 1px 2px rgba(60, 64, 67, 0.08));
    transition: border-color 160ms ease, box-shadow 160ms ease, transform 160ms ease;
}

#cc-role-form .cc-grant-row:not(.cc-grant-head):hover {
    border-color: var(--cc-border-strong, #dadce0);
    box-shadow: var(--cc-shadow-md, 0 4px 12px rgba(60, 64, 67, 0.08));
    transform: translateY(-1px);
}

#cc-role-form .cc-grant-person-add {
    grid-template-columns: auto minmax(0, 1fr);
}

#cc-role-form .cc-grant-avatar {
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    border-radius: 10px;
    background: var(--cc-primary-soft, #eef2ff);
    color: var(--cc-primary-hover, #4338ca);
    font-weight: 700;
    font-size: 0.88rem;
}

#cc-role-form .cc-grant-section {
    padding: 12px 14px;
    border: 1px solid var(--cc-border, #e6ebf4);
    border-radius: 12px;
    background: var(--cc-card, #fff);
}

#cc-role-form .cc-grant-section-head {
    margin-bottom: 10px;
}

#cc-role-form .cc-grant-section-title {
    margin: 0;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--cc-subtle, #94a3b8);
}

#cc-role-form .cc-grant-who-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 14px;
    align-items: start;
}

#cc-role-form .cc-grant-who-grid > .cc-field:has(> .cc-brand-pick) {
    position: relative;
    z-index: 40;
    overflow: visible;
}

#cc-role-form .cc-grant-defaults-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px 14px;
    align-items: start;
}

#cc-role-form .cc-grant-section .cc-field,
#cc-role-form .cc-grant-apps .cc-field {
    margin: 0;
}

#cc-role-form .cc-grant-section label,
#cc-role-form .cc-grant-apps-head label {
    display: block;
    margin-bottom: 5px;
    font-size: 0.78rem;
    font-weight: 650;
    color: var(--cc-ink, #0f172a);
}

#cc-role-form .cc-grant-section .form-control,
#cc-role-form .cc-grant-section select,
#cc-role-form .cc-grant-apps .cc-grant-search,
#cc-role-form .cc-grant-type-filter {
    width: 100%;
    min-height: 38px;
    border-radius: 9px;
}

#cc-role-form .cc-brand-id-hint {
    margin: 5px 0 0;
    line-height: 1.35;
}

#cc-role-form .cc-grant-row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 140px 140px;
    gap: 10px;
    align-items: center;
    padding: 7px 10px;
    border: 1px solid var(--cc-border);
    border-radius: 8px;
    background: var(--cc-card, #fff);
}

#cc-role-form .cc-status-list.cc-grant-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
    max-height: min(380px, 46vh);
    overflow: auto;
    padding: 2px;
}

#cc-role-form .cc-grant-row.cc-grant-card {
    display: flex;
    flex-direction: column;
    gap: 10px;
    align-items: stretch;
    min-width: 0;
    padding: 12px 13px;
    border-radius: 12px;
    background: linear-gradient(180deg, var(--cc-card) 0%, var(--cc-elevated) 100%);
    box-shadow: var(--cc-shadow-sm, 0 1px 2px rgba(60, 64, 67, 0.08));
}

#cc-role-form .cc-grant-card-top {
    display: flex;
    gap: 10px;
    align-items: flex-start;
    min-width: 0;
}

#cc-role-form .cc-grant-card-mark {
    width: 36px;
    height: 36px;
    flex: 0 0 auto;
    border-radius: 10px;
    display: grid;
    place-items: center;
    font-size: 0.82rem;
    font-weight: 750;
    color: var(--cc-primary, #1a73e8);
    background: var(--cc-primary-soft, #e8f0fe);
    border: 1px solid color-mix(in srgb, var(--cc-primary, #1a73e8) 18%, var(--cc-border));
}

#cc-role-form .cc-grant-card-copy {
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 2px;
}

#cc-role-form .cc-grant-card-copy strong {
    display: block;
    font-size: 0.88rem;
    font-weight: 700;
    color: var(--cc-ink, #202124);
    overflow-wrap: anywhere;
}

#cc-role-form .cc-grant-card-copy small {
    display: block;
    font-size: 0.72rem;
    color: var(--cc-muted, #5f6368);
    overflow-wrap: anywhere;
}

#cc-role-form .cc-grant-company-field {
    margin-top: 10px;
    max-width: 420px;
}

#cc-role-form .cc-grant-card-controls {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
}

#cc-role-form .cc-grant-card-field {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin: 0;
    min-width: 0;
}

#cc-role-form .cc-grant-card-field > span {
    font-size: 0.64rem;
    font-weight: 750;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--cc-subtle, #80868b);
}

#cc-role-form .cc-grant-card-field select {
    width: 100%;
    min-height: 34px;
    margin: 0;
}

#cc-role-form .cc-grant-add-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px 12px;
    margin-top: 10px;
}

#cc-role-form .cc-grant-apps {
    margin: 0;
    padding: 12px 14px;
    border: 1px solid var(--cc-border, #e6ebf4);
    border-radius: 12px;
    background: var(--cc-card, #fff);
}

#cc-role-form .cc-module-multi {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 8px;
    max-height: min(320px, 42vh);
    padding: 8px;
    overflow-y: auto;
    border: 1px solid var(--cc-border);
    border-radius: 10px;
    background: var(--cc-elevated, #f8fafc);
}

#cc-role-form .cc-module-multi-item {
    display: flex;
    flex-direction: row;
    align-items: center;
    gap: 10px;
    min-height: 58px;
    padding: 9px 11px;
    border: 1px solid var(--cc-border);
    border-radius: 10px;
    background: var(--cc-card, #fff);
    cursor: pointer;
    transition: border-color .15s ease, box-shadow .15s ease, background .15s ease;
}

#cc-role-form .cc-module-multi-item:hover {
    border-color: color-mix(in srgb, var(--cc-primary, #2563eb) 35%, var(--cc-border));
    box-shadow: 0 1px 0 rgba(15, 23, 42, 0.04);
}

#cc-role-form .cc-module-multi-item:has(input:checked),
#cc-role-form .cc-module-multi-item.is-existing {
    border-color: color-mix(in srgb, var(--cc-primary, #2563eb) 45%, var(--cc-border));
    background: color-mix(in srgb, var(--cc-primary-soft, #eef2ff) 70%, var(--cc-card));
}

#cc-role-form .cc-module-multi-item input[type="checkbox"] {
    width: 16px;
    height: 16px;
    margin: 0;
    flex-shrink: 0;
}

#cc-role-form .cc-grant-app-logo {
    width: 34px;
    height: 34px;
    flex-shrink: 0;
    border-radius: 8px;
    overflow: hidden;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: var(--cc-primary-soft);
    color: var(--cc-primary);
    font-size: 0.78rem;
    font-weight: 750;
    border: 1px solid var(--cc-border);
}

#cc-role-form .cc-grant-app-logo.tone-green {
    background: var(--cc-ok-soft);
    color: var(--cc-ok);
}

#cc-role-form .cc-grant-app-logo.tone-amber,
#cc-role-form .cc-grant-app-logo.tone-orange {
    background: var(--cc-brand-soft);
    color: var(--cc-brand);
}

#cc-role-form .cc-grant-app-logo.tone-rose,
#cc-role-form .cc-grant-app-logo.tone-red {
    background: var(--cc-danger-soft);
    color: var(--cc-danger);
}

#cc-role-form .cc-grant-app-logo.tone-slate,
#cc-role-form .cc-grant-app-logo.tone-gray {
    background: var(--cc-elevated);
    color: var(--cc-muted);
}

#cc-role-form .cc-grant-app-logo.tone-violet,
#cc-role-form .cc-grant-app-logo.tone-purple {
    background: color-mix(in srgb, #a855f7 16%, transparent);
    color: #a855f7;
}

#cc-role-form .cc-grant-app-logo.tone-teal,
#cc-role-form .cc-grant-app-logo.tone-cyan {
    background: var(--cc-teal-soft);
    color: var(--cc-teal);
}

html[data-cc-theme="dark"] #cc-role-form .cc-grant-app-logo.tone-violet,
html[data-cc-theme="dark"] #cc-role-form .cc-grant-app-logo.tone-purple {
    color: #d8b4fe;
}

#cc-role-form .cc-grant-app-logo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

#cc-role-form .cc-grant-app-copy {
    display: flex;
    flex-direction: column;
    gap: 1px;
    min-width: 0;
    flex: 1;
}

#cc-role-form .cc-grant-app-copy strong {
    font-size: 0.82rem;
    font-weight: 700;
    line-height: 1.25;
    color: var(--cc-ink, #0f172a);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

#cc-role-form .cc-grant-app-copy em {
    font-size: 0.68rem;
    font-style: normal;
    color: var(--cc-subtle, #94a3b8);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

#cc-role-form .cc-grant-app-meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 4px;
    margin-top: 3px;
}

#cc-role-form .cc-grant-existing-badge {
    display: inline-block;
    padding: 1px 6px;
    border-radius: 999px;
    font-size: 10px;
    font-style: normal;
    font-weight: 650;
    color: var(--cc-primary);
    background: var(--cc-primary-soft);
}

#cc-role-form .cc-status-list {
    display: flex;
    flex-direction: column;
    gap: 6px;
    max-height: 300px;
    overflow: auto;
}

#cc-role-form .cc-status-list.cc-grant-grid {
    display: grid;
}

#cc-role-form .cc-grant-search {
    width: 100%;
    min-height: 36px;
    padding: 0 11px;
    border: 1px solid var(--cc-border-strong, #e6ebf4);
    border-radius: 8px;
    background: var(--cc-input, #fff);
    font-size: 0.84rem;
}

#cc-role-form .cc-grant-apps-head {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 10px;
}

#cc-role-form .cc-grant-apps-head > div:first-child span {
    display: block;
    margin-top: 2px;
    font-size: 0.72rem;
    color: var(--cc-subtle, #94a3b8);
}

#cc-role-form .cc-grant-apps-head .cc-grant-search {
    width: 180px;
    margin: 0;
}

#cc-role-form .cc-grant-apps-filters {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    justify-content: flex-end;
}

#cc-role-form .cc-grant-type-filter {
    min-width: 148px;
    height: 36px;
    padding: 0 10px;
    border: 1px solid var(--cc-border, #e2e8f0);
    border-radius: 8px;
    background: var(--cc-input, #fff);
    font-size: 0.82rem;
}

#cc-role-form .cc-grant-prov-badge {
    display: inline-block;
    padding: 1px 6px;
    border-radius: 999px;
    font-size: 0.62rem;
    font-style: normal;
    font-weight: 600;
    letter-spacing: 0.01em;
}

#cc-role-form .cc-grant-prov-grant_only {
    background: var(--cc-primary-soft);
    color: var(--cc-primary);
}

#cc-role-form .cc-grant-prov-employee_directory {
    background: rgba(180, 83, 9, 0.12);
    color: #b45309;
}

#cc-role-form .cc-module-multi-item.is-employee-dir {
    border-color: color-mix(in srgb, #b45309 28%, var(--cc-border, #e2e8f0));
}

#cc-role-form .cc-grant-company {
    text-align: right;
    min-width: 0;
}

#cc-role-form .cc-grant-row[data-access="active"] {
    border-color: color-mix(in srgb, var(--cc-ok) 35%, var(--cc-border));
}

#cc-role-form .cc-grant-row[data-access="suspended"] {
    border-color: color-mix(in srgb, var(--cc-warn) 40%, var(--cc-border));
}

#cc-role-form .cc-grant-row[data-access="removed"] {
    border-color: color-mix(in srgb, var(--cc-danger) 35%, var(--cc-border));
}

#cc-role-form .cc-grant-head {
    min-height: 0;
    padding: 0 10px 2px;
    border: 0;
    background: transparent;
    color: var(--cc-subtle, #94a3b8);
    font-size: 0.64rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
}

#ajaxModal .cc-status-row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 150px;
    gap: 10px;
    align-items: center;
    padding: 7px 10px;
    border: 1px solid var(--cc-border);
    border-radius: 8px;
    background: var(--cc-card, #fff);
}

@keyframes cc-spin {
    to { transform: rotate(360deg); }
}

#ajaxModal .cc-branch-id-spinner {
    width: 14px;
    height: 14px;
    border: 2px solid color-mix(in srgb, var(--cc-primary) 40%, transparent);
    border-top-color: var(--cc-primary, #4f46e5);
    border-radius: 50%;
    animation: cc-spin 0.7s linear infinite;
}

#ajaxModal .cc-field-row {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
    margin: 0 0 12px;
}

#ajaxModal .cc-field-row.cols-3 {
    grid-template-columns: repeat(3, minmax(0, 1fr));
}

#ajaxModal .cc-field-row.cols-4 {
    grid-template-columns: repeat(4, minmax(0, 1fr));
}

#ajaxModal .cc-mini-hero {
    display: grid;
    grid-template-columns: 88px 1fr;
    gap: 12px;
    align-items: start;
    margin-bottom: 12px;
}

#ajaxModal .cc-mini-hint {
    margin: 6px 0 0;
    font-size: 0.7rem;
    color: var(--cc-subtle, #94a3b8);
}

#ajaxModal .cc-branch-brand-native {
    position: absolute !important;
    width: 1px !important;
    height: 1px !important;
    padding: 0 !important;
    margin: -1px !important;
    overflow: hidden !important;
    clip: rect(0, 0, 0, 0) !important;
    white-space: nowrap !important;
    border: 0 !important;
    opacity: 0 !important;
    pointer-events: none !important;
}

#ajaxModal .cc-brand-pick {
    position: relative;
    z-index: 20;
}

/* Keep absolute brand menu above following sections (Modules, etc.). */
#ajaxModal .cc-field:has(> .cc-brand-pick),
#ajaxModal .cc-grant-section:has(.cc-brand-pick),
#ajaxModal .cc-sub-field:has(.cc-brand-pick),
#ajaxModal .cc-branch-section:has(.cc-brand-pick) {
    position: relative;
    z-index: 30;
    overflow: visible;
}

#ajaxModal .cc-brand-pick-btn {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    min-height: 44px;
    padding: 7px 12px;
    border: 1px solid var(--cc-border-strong, #e2e8f0);
    border-radius: 10px;
    background: var(--cc-input, #fff);
    color: var(--cc-text);
    text-align: left;
    cursor: pointer;
    font-size: 0.86rem;
    box-shadow: 0 1px 0 rgba(15, 23, 42, 0.03);
}

#ajaxModal .cc-brand-pick-btn:hover:not(:disabled) {
    border-color: color-mix(in srgb, var(--cc-primary, #2563eb) 40%, var(--cc-border-strong, #e2e8f0));
}

#ajaxModal .cc-brand-pick-btn:disabled {
    cursor: default;
    opacity: 0.85;
}

#ajaxModal .cc-brand-pick-copy {
    display: flex;
    flex-direction: column;
    gap: 1px;
    min-width: 0;
    flex: 1;
}

#ajaxModal .cc-brand-pick-name {
    font-weight: 600;
    line-height: 1.25;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

#ajaxModal .cc-brand-pick-code {
    font-size: 0.68rem;
    letter-spacing: 0.02em;
    color: var(--cc-subtle, #94a3b8);
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
}

#ajaxModal .cc-brand-pick-caret {
    width: 8px;
    height: 8px;
    margin-left: auto;
    border-right: 1.5px solid var(--cc-muted, #64748b);
    border-bottom: 1.5px solid var(--cc-muted, #64748b);
    transform: rotate(45deg) translateY(-2px);
    flex-shrink: 0;
    opacity: 0.7;
}

/* Anchor under Brand control (absolute). Solid fill — --cc-surface is glass/transparent. */
#ajaxModal .cc-brand-pick-menu {
    position: absolute;
    top: calc(100% + 6px);
    left: 0;
    right: 0;
    width: 100%;
    min-width: 280px;
    z-index: 20080;
    flex-direction: column;
    max-height: min(340px, 55vh);
    padding: 8px;
    border: 1px solid var(--cc-border, #e2e8f0);
    border-radius: 12px;
    background: #ffffff;
    isolation: isolate;
    box-shadow: 0 18px 40px rgba(15, 23, 42, 0.18);
}

html[data-cc-theme="dark"] #ajaxModal .cc-brand-pick-menu {
    background: #141c2f;
}

#ajaxModal .cc-brand-pick-menu[hidden],
#ajaxModal .cc-brand-pick-empty[hidden],
#ajaxModal .cc-form-msg[hidden] {
    display: none !important;
}

#ajaxModal .cc-brand-pick-menu:not([hidden]) {
    display: flex;
}

#ajaxModal .cc-brand-pick-search-wrap {
    margin-bottom: 6px;
}

#ajaxModal .cc-brand-pick-search {
    width: 100%;
    height: 34px;
    padding: 0 10px;
    border: 1px solid var(--cc-border, #e2e8f0);
    border-radius: 8px;
    background: #ffffff;
    color: var(--cc-text);
    font-size: 0.82rem;
}

html[data-cc-theme="dark"] #ajaxModal .cc-brand-pick-search {
    background: #0f172a;
}

#ajaxModal .cc-brand-pick-list {
    overflow: auto;
    display: flex;
    flex-direction: column;
    gap: 2px;
    min-height: 0;
    flex: 1;
    background: #ffffff;
}

html[data-cc-theme="dark"] #ajaxModal .cc-brand-pick-list {
    background: #141c2f;
}

#ajaxModal .cc-brand-pick-opt {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    min-height: 42px;
    padding: 7px 10px;
    border: 0;
    border-radius: 8px;
    background: transparent;
    color: var(--cc-text);
    text-align: left;
    cursor: pointer;
    font-size: 0.84rem;
}

#ajaxModal .cc-brand-pick-opt:hover,
#ajaxModal .cc-brand-pick-opt.is-selected {
    background: var(--cc-primary-soft, #eef2ff);
}

#ajaxModal .cc-brand-pick-meta {
    display: flex;
    flex-direction: column;
    gap: 1px;
    min-width: 0;
}

#ajaxModal .cc-brand-pick-opt-name {
    font-weight: 600;
    line-height: 1.25;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

#ajaxModal .cc-brand-pick-opt-code {
    font-size: 0.66rem;
    letter-spacing: 0.02em;
    color: var(--cc-subtle, #94a3b8);
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
}

#ajaxModal .cc-brand-pick-empty {
    margin: 10px 4px;
    font-size: 0.78rem;
    color: var(--cc-subtle, #94a3b8);
    text-align: center;
}

#ajaxModal .cc-brand-pick-logo {
    width: 28px;
    height: 28px;
    flex-shrink: 0;
    border-radius: 7px;
    overflow: hidden;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(145deg, #e2e8f0, #f8fafc);
    color: #334155;
    font-size: 0.75rem;
    font-weight: 700;
}

#ajaxModal .cc-brand-pick-logo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

#ajaxModal .cc-brand-id-hint {
    margin: 4px 0 0;
    font-size: 0.68rem;
    line-height: 1.35;
    color: var(--cc-subtle, #94a3b8);
}

#ajaxModal .cc-brand-id-lock.is-ready {
    border-color: color-mix(in srgb, var(--cc-primary) 35%, var(--cc-border));
    background: var(--cc-primary-soft, #eef2ff);
}

#ajaxModal .cc-brand-id-lock.is-error {
    border-color: color-mix(in srgb, var(--cc-danger) 40%, var(--cc-border));
    background: rgba(220, 38, 38, 0.06);
}

#ajaxModal .cc-brand-logo-hint,
#ajaxModal .cc-brand-logo-wrap > p {
    margin: 6px 0 0;
    font-size: 0.7rem;
    color: var(--cc-subtle, #94a3b8);
}

#ajaxModal .cc-grant-identity strong {
    display: block;
    font-size: 0.9rem;
    font-weight: 700;
    color: var(--cc-ink, #0f172a);
}

#ajaxModal .cc-grant-identity span {
    display: block;
    margin-top: 2px;
    font-size: 0.76rem;
    color: var(--cc-muted, #64748b);
    line-height: 1.4;
}

#ajaxModal .cc-owner-field,
#ajaxModal .cc-grant-user-pick {
    position: relative;
    z-index: 45;
    overflow: visible;
}

#ajaxModal .cc-grant-section:has(.cc-grant-user-pick) {
    position: relative;
    z-index: 45;
    overflow: visible;
}

#ajaxModal .cc-module-config {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

#ajaxModal .cc-module-config-card {
    border: 1px solid var(--cc-border);
    border-radius: 8px;
    background: var(--cc-elevated);
    padding: 8px 10px;
}

#ajaxModal .cc-module-config-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 6px;
}

#ajaxModal .cc-module-perms,
#ajaxModal .cc-perm-box {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

#ajaxModal .cc-perm-item {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    min-height: 28px;
    padding: 3px 8px;
    border: 1px solid var(--cc-border);
    border-radius: 999px;
    background: var(--cc-card);
    font-size: 0.72rem;
    cursor: pointer;
}

html[data-cc-theme="dark"] #ajaxModal .cc-brand-form .modal-body,
html[data-cc-theme="dark"] #ajaxModal .cc-sub-edit-section {
    background: var(--cc-surface);
}

@media (max-width: 900px) {
    #cc-role-form .cc-module-multi {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 720px) {
    #ajaxModal .cc-sub-edit-grid,
    #ajaxModal .cc-brand-stack,
    #cc-role-form .cc-grant-add-grid,
    #cc-role-form .cc-module-multi,
    #cc-role-form .cc-status-list.cc-grant-grid,
    #cc-role-form .cc-grant-who-grid,
    #cc-role-form .cc-grant-defaults-grid {
        grid-template-columns: 1fr;
    }

    #cc-role-form .cc-grant-row {
        grid-template-columns: 1fr;
    }

    #cc-role-form .cc-grant-card-controls {
        grid-template-columns: 1fr;
    }

    #cc-role-form .cc-grant-apps-head {
        flex-direction: column;
        align-items: stretch;
    }

    #cc-role-form .cc-grant-apps-head .cc-grant-search,
    #cc-role-form .cc-grant-type-filter {
        width: 100%;
    }

    #cc-role-form .cc-grant-apps-filters {
        width: 100%;
        justify-content: stretch;
    }

    #cc-role-form .cc-grant-apps-filters > * {
        flex: 1 1 auto;
    }
}

@media (max-width: 900px) and (min-width: 721px) {
    #cc-role-form .cc-grant-who-grid {
        grid-template-columns: 1fr;
    }

    #cc-role-form .cc-grant-who-grid .cc-grant-user-pick {
        grid-column: 1 / -1;
    }
}

/* Minimal modal loader — Control Center only */
body.cc-standalone #ajaxModal .cc-loader {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 128px;
    padding: 36px 20px 28px;
}

body.cc-standalone #ajaxModal .cc-loader-track {
    position: relative;
    display: block;
    width: 88px;
    height: 2px;
    border-radius: 99px;
    overflow: hidden;
    background: color-mix(in srgb, var(--cc-primary) 18%, var(--cc-border));
}

body.cc-standalone #ajaxModal .cc-loader-glide {
    position: absolute;
    top: 0;
    left: 0;
    width: 38%;
    height: 100%;
    border-radius: inherit;
    background: var(--cc-primary);
    animation: ccLoaderGlide 1.05s cubic-bezier(0.4, 0, 0.2, 1) infinite;
}

@keyframes ccLoaderGlide {
    0% { transform: translateX(-130%); }
    100% { transform: translateX(290%); }
}
