<?php
$workItemId = isset($workItemId) && is_numeric($workItemId) ? (int) $workItemId : 0;
?>
<div class="pm-page pm-work-item-page" data-pm-page-root="work-item-detail" data-pm-work-item-page data-work-item-id="<?= esc((string) $workItemId) ?>">
    <div class="pm-work-item-page-loading" data-pm-work-item-page-loading>
        <div class="pm-skeleton pm-skeleton-title"></div>
        <div class="pm-skeleton pm-skeleton-line"></div>
        <div class="pm-work-item-page-loading-grid">
            <div class="pm-skeleton pm-skeleton-panel"></div>
            <div class="pm-skeleton pm-skeleton-panel"></div>
        </div>
    </div>

    <div class="pm-work-item-page-error" data-pm-work-item-page-error hidden>
        <div class="pm-empty-state">
            <i data-lucide="triangle-alert"></i>
            <h2>Unable to open this Work Item</h2>
            <p data-pm-work-item-page-error-message>The Work Item could not be loaded.</p>
            <div class="pm-actions">
                <button class="pm-btn pm-btn-primary" type="button" onclick="window.ProjectManagement && window.ProjectManagement.loadWorkItemPage(<?= esc((string) $workItemId) ?>, true)"><i data-lucide="refresh-cw"></i> Retry</button>
                <button class="pm-btn pm-btn-soft" type="button" onclick="history.back()"><i data-lucide="arrow-left"></i> Go back</button>
            </div>
        </div>
    </div>

    <div class="pm-work-item-page-content" data-pm-work-item-page-content hidden></div>
</div>

<style>
/* Dedicated Work Item page: focused entity workspace, no nested/sticky navigation. */
.pm-main.pm-work-item-main {
    padding: 12px 22px 30px;
}
.pm-page-host.pm-work-item-host {
    max-width: 1480px;
}
.pm-work-item-page {
    width: 100%;
    max-width: 1480px;
    min-width: 0;
    margin: 0 auto;
    padding: 0;
}
.pm-work-item-page-content,
.pm-work-item-page .pm-work-detail-focus { min-width: 0; }
.pm-work-item-page .pm-work-detail-topbar {
    position: static;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    min-height: 32px;
    margin: 0 0 8px;
    padding: 0 2px;
    border: 0;
    background: transparent;
    backdrop-filter: none;
}
.pm-work-item-page .pm-work-detail-breadcrumb {
    display: flex;
    align-items: center;
    gap: 7px;
    min-width: 0;
}
.pm-work-item-page .pm-work-detail-breadcrumb > svg {
    width: 14px;
    height: 14px;
    flex: 0 0 auto;
    color: var(--pm-text-soft);
}
.pm-work-item-page .pm-work-back-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    min-height: 30px;
    padding: 0 8px;
    border: 1px solid transparent;
    border-radius: var(--pm-radius-control);
    background: transparent;
    color: var(--pm-text-muted);
    font: inherit;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}
.pm-work-item-page .pm-work-back-link:hover {
    border-color: var(--pm-border);
    background: var(--pm-surface-soft);
    color: var(--pm-text);
}
.pm-work-item-page .pm-work-back-link svg { width: 14px; height: 14px; }
.pm-work-item-page .pm-work-breadcrumb-separator {
    width: 1px;
    height: 18px;
    margin: 0 2px;
    background: var(--pm-border);
}
.pm-work-item-page .pm-work-copy-link { min-height: 30px; }
.pm-work-item-page .pm-work-detail-layout {
    grid-template-columns: minmax(0, 1fr) minmax(296px, 320px);
    gap: 12px;
    padding-top: 0;
}
.pm-work-item-page .pm-work-detail-main {
    gap: 10px;
    min-width: 0;
    padding: 0 0 16px;
}
.pm-work-item-page .pm-work-detail-rail {
    position: static;
    top: auto;
    max-height: none;
    overflow: visible;
}
.pm-work-item-page .pm-work-hero-card {
    padding: 12px 14px;
    gap: 6px;
}
.pm-work-item-page .pm-work-hero-kicker { gap: 7px; }
.pm-work-item-page .pm-work-hero-title-row {
    align-items: center;
    gap: 10px;
}
.pm-work-item-page .pm-work-title-input {
    min-height: 36px;
    font-size: clamp(23px, 1.7vw, 28px);
    line-height: 1.15;
}
.pm-work-item-page .pm-work-hero-summary {
    margin: -1px 0 0;
    line-height: 1.35;
}
.pm-work-item-page .pm-work-primary-actions {
    gap: 6px;
    padding-top: 1px;
}
.pm-work-item-page .pm-work-section-nav {
    min-height: 38px;
    padding: 0 4px;
}
.pm-work-item-page .pm-work-section-nav-item {
    min-height: 38px;
    padding: 0 9px;
}
.pm-work-item-page .pm-work-subpage.pm-is-active { gap: 10px; }
.pm-work-item-page .pm-work-surface-section { padding: 12px 14px; }
.pm-work-item-page .pm-work-rail-section { padding: 11px 13px; }
.pm-work-item-page .pm-work-rail-heading { margin-bottom: 7px; }
.pm-work-item-page .pm-work-detail-rail .pm-field,
.pm-work-item-page .pm-work-readonly-field { min-height: 36px; }
.pm-work-item-page-loading {
    display: grid;
    gap: 12px;
    padding-top: 4px;
}
.pm-work-item-page-loading-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 310px;
    gap: 14px;
}
.pm-work-item-page .pm-skeleton-title { width: min(520px, 70%); height: 34px; }
.pm-work-item-page .pm-skeleton-line { width: min(760px, 92%); height: 16px; }
.pm-work-item-page .pm-skeleton-panel { min-height: 420px; }
.pm-work-item-page-error { padding: 64px 20px; }

@media (max-width: 980px) {
    .pm-main.pm-work-item-main { padding: 10px 14px 24px; }
    .pm-work-item-page .pm-work-detail-layout,
    .pm-work-item-page-loading-grid { grid-template-columns: 1fr; gap: 12px; }
    .pm-work-item-page .pm-work-detail-rail { position: static; max-height: none; order: 0; }
}
@media (max-width: 640px) {
    .pm-main.pm-work-item-main { padding: 8px 10px 20px; }
    .pm-work-item-page .pm-work-detail-topbar {
        align-items: flex-start;
        gap: 6px;
        margin-bottom: 6px;
    }
    .pm-work-item-page .pm-work-detail-breadcrumb { flex-wrap: wrap; }
    .pm-work-item-page .pm-work-copy-link span { display: none; }
    .pm-work-item-page .pm-work-copy-link { width: 32px; padding: 0; }
    .pm-work-item-page .pm-work-hero-card { padding: 11px 12px; }
}

/* Work module visual system: full-width entity header + tabbed content/metadata split. */
.pm-work-item-page .pm-work-detail-layout {
    grid-template-columns: minmax(0, 1fr) minmax(300px, 330px);
    gap: 14px;
    align-items: start;
}
.pm-work-item-page .pm-work-detail-main { display: contents; }
.pm-work-item-page .pm-work-hero-card {
    grid-column: 1 / -1;
    grid-row: 1;
    padding: 4px 2px 10px;
    border: 0;
    border-radius: 0;
    background: transparent;
    box-shadow: none;
}
.pm-work-item-page .pm-work-section-nav {
    grid-column: 1 / -1;
    grid-row: 2;
    min-height: 42px;
    padding: 0;
    border-width: 0 0 1px;
    border-radius: 0;
    background: transparent;
}
.pm-work-item-page .pm-work-section-nav-item {
    min-height: 42px;
    padding: 0 12px;
    border-radius: 0;
}
.pm-work-item-page .pm-work-subpage-host {
    grid-column: 1;
    grid-row: 3;
    min-width: 0;
}
.pm-work-item-page .pm-work-detail-rail {
    grid-column: 2;
    grid-row: 3;
    border: 1px solid var(--pm-border);
    border-radius: var(--pm-radius-card);
    background: var(--pm-surface);
    overflow: hidden;
    box-shadow: var(--pm-shadow-sm);
}
.pm-work-item-page .pm-work-rail-section {
    margin: 0;
    padding: 12px 14px;
    border: 0;
    border-bottom: 1px solid var(--pm-border-soft);
    border-radius: 0;
    background: transparent;
    box-shadow: none;
}
.pm-work-item-page .pm-work-rail-section:last-of-type { border-bottom: 0; }
.pm-work-item-page .pm-work-rail-save { padding: 12px 14px; border-top: 1px solid var(--pm-border-soft); }
.pm-work-item-page .pm-work-rail-save .pm-btn { width: 100%; justify-content: center; }
.pm-work-item-page .pm-work-surface-section {
    border: 1px solid var(--pm-border);
    border-radius: var(--pm-radius-card);
    background: var(--pm-surface);
    box-shadow: var(--pm-shadow-sm);
}
.pm-work-item-page .pm-work-title-input { font-size: clamp(24px, 1.85vw, 30px); }
.pm-work-item-page .pm-work-primary-actions .pm-btn { min-height: 36px; }
@media (max-width: 980px) {
    .pm-work-item-page .pm-work-detail-layout { grid-template-columns: 1fr; }
    .pm-work-item-page .pm-work-hero-card,
    .pm-work-item-page .pm-work-section-nav,
    .pm-work-item-page .pm-work-subpage-host,
    .pm-work-item-page .pm-work-detail-rail { grid-column: 1; grid-row: auto; }
    .pm-work-item-page .pm-work-detail-rail { order: 0; }
}

</style>

<style>
/* Dedicated Work Item adaptive density and proportional rail scaling. */
.pm-work-item-page{container-type:inline-size;--pm-work-gap:clamp(9px,.85cqi,14px);--pm-work-pad:clamp(10px,.88cqi,14px);min-width:0;max-width:100%}
.pm-work-item-page .pm-work-detail-topbar{gap:var(--pm-work-gap);margin-bottom:clamp(8px,.7cqi,12px)}
.pm-work-item-page .pm-work-detail-layout{grid-template-columns:minmax(0,1fr) clamp(288px,24cqi,340px);gap:clamp(10px,.9cqi,16px)}
.pm-work-item-page .pm-work-hero-card{padding:clamp(11px,1cqi,16px)}
.pm-work-item-page .pm-work-title-input{font-size:clamp(23px,2.15cqi,30px);line-height:1.12}
.pm-work-item-page .pm-work-hero-summary{font-size:clamp(11px,.9cqi,13px);line-height:1.4}
.pm-work-item-page .pm-work-primary-actions{gap:clamp(6px,.6cqi,9px);flex-wrap:wrap}
.pm-work-item-page .pm-work-primary-actions .pm-btn{min-height:clamp(34px,3cqi,38px);font-size:clamp(11px,.88cqi,13px);padding-inline:clamp(9px,.85cqi,13px)}
.pm-work-item-page .pm-work-section-nav{gap:clamp(2px,.25cqi,5px);padding-inline:clamp(6px,.52cqi,10px);overflow-x:auto;overscroll-behavior-inline:contain;scrollbar-width:thin}
.pm-work-item-page .pm-work-section-nav-item{min-height:clamp(36px,3.25cqi,42px);padding-inline:clamp(8px,.85cqi,13px);font-size:clamp(10px,.82cqi,12px);white-space:nowrap}
.pm-work-item-page .pm-work-subpage.pm-is-active{gap:var(--pm-work-gap)}
.pm-work-item-page .pm-work-surface-section{padding:clamp(11px,.95cqi,14px)}
.pm-work-item-page .pm-work-rail-section{padding:clamp(10px,.88cqi,13px)}
.pm-work-item-page .pm-work-detail-rail .pm-field,.pm-work-item-page .pm-work-readonly-field{min-height:clamp(34px,3cqi,38px)}
.pm-work-item-page .pm-work-detail-rail{min-width:0;max-width:100%}
@container (max-width:1080px){.pm-work-item-page .pm-work-detail-layout{grid-template-columns:minmax(0,1fr) minmax(270px,31cqi)}.pm-work-item-page .pm-work-primary-actions{row-gap:7px}}
@container (max-width:900px){.pm-work-item-page .pm-work-detail-layout{grid-template-columns:1fr}.pm-work-item-page .pm-work-detail-rail{grid-column:1;grid-row:auto}.pm-work-item-page .pm-work-section-nav{width:100%}}
@container (max-width:620px){.pm-work-item-page .pm-work-detail-topbar{align-items:flex-start;flex-wrap:wrap}.pm-work-item-page .pm-work-detail-breadcrumb{min-width:0;flex:1 1 100%}.pm-work-item-page .pm-work-primary-actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}.pm-work-item-page .pm-work-primary-actions .pm-btn{justify-content:center}.pm-work-item-page .pm-work-section-nav{margin-inline:-2px}}
@container (max-width:420px){.pm-work-item-page .pm-work-primary-actions{grid-template-columns:1fr}.pm-work-item-page .pm-work-section-nav-item{padding-inline:8px}}
</style>
<style>
/* Selected Work design lock — Work Item */
.pm-page-host.pm-work-item-host{max-width:1440px}
.pm-work-item-page{max-width:1440px;container-type:inline-size}
.pm-work-item-page .pm-work-detail-topbar{min-height:34px;margin-bottom:7px;padding:0}
.pm-work-item-page .pm-work-detail-layout{grid-template-columns:minmax(0,1fr) 330px;gap:16px}
.pm-work-item-page .pm-work-hero-card{padding:4px 0 12px;gap:6px}
.pm-work-item-page .pm-work-title-input{font-size:27px;line-height:1.12;letter-spacing:-.02em}
.pm-work-item-page .pm-work-hero-summary{max-width:880px;font-size:12px;line-height:1.45}
.pm-work-item-page .pm-work-primary-actions{gap:8px;padding-top:3px}
.pm-work-item-page .pm-work-primary-actions .pm-btn{min-height:38px;padding-inline:14px}
.pm-work-item-page .pm-work-section-nav{min-height:46px;border-bottom:1px solid var(--pm-border);overflow-x:auto;scrollbar-width:none}
.pm-work-item-page .pm-work-section-nav::-webkit-scrollbar{display:none}
.pm-work-item-page .pm-work-section-nav-item{min-height:46px;padding-inline:13px;font-size:11px}
.pm-work-item-page .pm-work-subpage-host{min-width:0}
.pm-work-item-page .pm-work-surface-section{padding:16px;border-radius:8px;box-shadow:none}
.pm-work-item-page .pm-work-detail-rail{border-radius:8px;box-shadow:none}
.pm-work-item-page .pm-work-rail-section{padding:13px 15px}
.pm-work-item-page .pm-work-detail-rail .pm-field,.pm-work-item-page .pm-work-readonly-field{min-height:38px}
.pm-work-item-page .pm-work-rail-save{padding:12px 15px}
@container (max-width:1040px){.pm-work-item-page .pm-work-detail-layout{grid-template-columns:minmax(0,1fr) 300px;gap:12px}}
@container (max-width:860px){.pm-work-item-page .pm-work-detail-layout{grid-template-columns:1fr}.pm-work-item-page .pm-work-detail-rail{grid-column:1;grid-row:auto}.pm-work-item-page .pm-work-title-input{font-size:25px}}
@container (max-width:560px){.pm-work-item-page .pm-work-primary-actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}.pm-work-item-page .pm-work-primary-actions .pm-btn{justify-content:center}.pm-work-item-page .pm-work-title-input{font-size:23px}}
@container (max-width:400px){.pm-work-item-page .pm-work-primary-actions{grid-template-columns:1fr}}
</style>
