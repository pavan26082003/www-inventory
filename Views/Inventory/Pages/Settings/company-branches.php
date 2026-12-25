<?php
/**
 * Inventory Settings — Company Access & Profile
 * UI-only refresh. Context-safe company switch page using existing APIs.
 * PHP 7.4.33 compatible.
 */
?>
<section class="inv-lv-page inv-company-page inv-company-access-v2" id="inventoryCompanyPage" data-company-page="1">
    <style>
        .inv-company-access-v2,
        .inv-company-access-v2 * { box-sizing: border-box; }
        .inv-company-access-v2 { width: 100%; max-width: 100%; min-width: 0; overflow-x: hidden; color: var(--inv-text); }
        .inv-company-access-v2 .company-shell { display: grid; gap: 16px; }
        .inv-company-access-v2 .company-hero-card,
        .inv-company-access-v2 .company-panel,
        .inv-company-access-v2 .company-context-card,
        .inv-company-access-v2 .company-branch-card,
        .inv-company-access-v2 .company-stat,
        .inv-company-access-v2 .company-info-card { background: var(--inv-surface); border: 1px solid var(--inv-border); border-radius: var(--inv-radius-md); box-shadow: var(--inv-shadow-sm); min-width: 0; }
        .inv-company-access-v2 .company-hero-card { overflow: hidden; }
        .inv-company-access-v2 .company-hero-inner { display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(320px, .85fr); gap: 16px; padding: 18px; }
        .inv-company-access-v2 .company-identity-row { display: grid; grid-template-columns: auto minmax(0, 1fr); gap: 14px; align-items: center; min-width: 0; }
        .inv-company-access-v2 .company-avatar { width: 64px; height: 64px; border-radius: var(--inv-radius-md); display: grid; place-items: center; background: var(--inv-primary); color: var(--inv-surface); font-size: 25px; font-weight: 600; letter-spacing: -0.04em; box-shadow: var(--inv-shadow-sm); overflow: hidden; }
        .inv-company-access-v2 .company-avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .inv-company-access-v2 .company-name { margin: 0; color: var(--inv-text); font-size: clamp(20px, 2vw, 25px); line-height: 1.12; font-weight: 600; letter-spacing: -0.025em; overflow-wrap: anywhere; }
        .inv-company-access-v2 .company-subline { margin: 7px 0 0; color: var(--inv-muted); font-size: 13px; line-height: 1.45; font-weight: 500; }
        .inv-company-access-v2 .company-quick-row { margin-top: 14px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .inv-company-access-v2 .company-chip { display: inline-flex; align-items: center; justify-content: center; gap: 6px; min-height: 26px; padding: 5px 9px; border-radius: var(--inv-radius-sm); font-size: 11.5px; font-weight: 600; background: var(--inv-slate-soft); color: var(--inv-slate); white-space: nowrap; }
        .inv-company-access-v2 .company-chip svg { width: 13px; height: 13px; }
        .inv-company-access-v2 .company-chip.emerald { background: var(--inv-emerald-soft); color: var(--inv-emerald); }
        .inv-company-access-v2 .company-chip.blue { background: var(--inv-blue-soft); color: var(--inv-blue); }
        .inv-company-access-v2 .company-chip.amber { background: var(--inv-amber-soft); color: var(--inv-amber); }
        .inv-company-access-v2 .company-chip.cyan { background: var(--inv-cyan-soft); color: var(--inv-cyan); }
        .inv-company-access-v2 .company-hero-actions { display: flex; justify-content: flex-end; align-items: flex-start; gap: 8px; flex-wrap: wrap; }
        .inv-company-access-v2 .company-hero-metrics { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 10px; align-self: stretch; }
        .inv-company-access-v2 .company-metric { min-height: 74px; border: 1px solid var(--inv-border); border-radius: var(--inv-radius-md); background: var(--inv-surface-soft); padding: 12px; min-width: 0; }
        .inv-company-access-v2 .company-metric span { display: flex; align-items: center; gap: 6px; color: var(--inv-muted); font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .045em; }
        .inv-company-access-v2 .company-metric span svg { width: 13px; height: 13px; color: var(--inv-blue); }
        .inv-company-access-v2 .company-metric strong { display: block; margin-top: 6px; color: var(--inv-text); font-size: 14px; line-height: 1.25; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .inv-company-access-v2 .company-content-grid { display: grid; grid-template-columns: minmax(320px, .78fr) minmax(0, 1.22fr); gap: 16px; align-items: start; }
        .inv-company-access-v2 .company-left-stack,
        .inv-company-access-v2 .company-right-stack { display: grid; gap: 16px; min-width: 0; }
        .inv-company-access-v2 .company-panel { overflow: hidden; }
        .inv-company-access-v2 .company-panel-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding: 15px 16px; border-bottom: 1px solid var(--inv-border); background: var(--inv-surface); }
        .inv-company-access-v2 .company-panel-title { margin: 0; display: inline-flex; align-items: center; gap: 8px; color: var(--inv-text); font-size: 15px; font-weight: 600; }
        .inv-company-access-v2 .company-panel-title svg { width: 17px; height: 17px; color: var(--inv-blue); }
        .inv-company-access-v2 .company-panel-desc { margin: 5px 0 0; color: var(--inv-muted); font-size: 12.5px; line-height: 1.45; font-weight: 500; }
        .inv-company-access-v2 .company-panel-body { padding: 16px; min-width: 0; }
        .inv-company-access-v2 .company-stat-grid { display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: 12px; }
        .inv-company-access-v2 .company-stat { padding: 14px; display: flex; gap: 12px; align-items: center; min-height: 76px; }
        .inv-company-access-v2 .company-stat-icon { width: 38px; height: 38px; flex: 0 0 auto; border-radius: var(--inv-radius-md); display: grid; place-items: center; background: var(--inv-slate-soft); color: var(--inv-slate); }
        .inv-company-access-v2 .company-stat-icon svg { width: 18px; height: 18px; }
        .inv-company-access-v2 .company-stat-icon.blue { background: var(--inv-blue-soft); color: var(--inv-blue); }
        .inv-company-access-v2 .company-stat-icon.emerald { background: var(--inv-emerald-soft); color: var(--inv-emerald); }
        .inv-company-access-v2 .company-stat-icon.amber { background: var(--inv-amber-soft); color: var(--inv-amber); }
        .inv-company-access-v2 .company-stat-icon.cyan { background: var(--inv-cyan-soft); color: var(--inv-cyan); }
        .inv-company-access-v2 .company-stat span { display: block; color: var(--inv-muted); font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .045em; }
        .inv-company-access-v2 .company-stat strong { display: block; margin-top: 5px; color: var(--inv-text); font-size: 15px; line-height: 1.2; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .inv-company-access-v2 .company-context-list,
        .inv-company-access-v2 .company-branch-list { display: grid; gap: 10px; max-height: 420px; overflow-y: auto; overflow-x: hidden; padding-right: 2px; }
        .inv-company-access-v2 .company-context-card { padding: 13px; display: grid; gap: 10px; background: var(--inv-surface); transition: border-color var(--inv-transition, .18s ease), box-shadow var(--inv-transition, .18s ease), transform var(--inv-transition, .18s ease); }
        .inv-company-access-v2 .company-context-card.is-current { border-color: var(--inv-blue); box-shadow: 0 0 0 3px var(--inv-blue-soft); }
        .inv-company-access-v2 .company-context-card:hover { border-color: var(--inv-border-strong); transform: translateY(-1px); }
        .inv-company-access-v2 .context-main { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; min-width: 0; }
        .inv-company-access-v2 .context-main strong { display: block; color: var(--inv-text); font-size: 13.5px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .inv-company-access-v2 .context-main span { display: block; margin-top: 4px; color: var(--inv-muted); font-size: 12px; line-height: 1.45; font-weight: 500; }
        .inv-company-access-v2 .context-meta { display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
        .inv-company-access-v2 .company-info-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
        .inv-company-access-v2 .company-info-card { padding: 12px; min-height: 78px; box-shadow: none; }
        .inv-company-access-v2 .company-info-card span { display: flex; align-items: center; gap: 6px; margin-bottom: 7px; color: var(--inv-muted); font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .045em; }
        .inv-company-access-v2 .company-info-card span svg { width: 13px; height: 13px; color: var(--inv-blue); }
        .inv-company-access-v2 .company-info-card strong { display: block; color: var(--inv-text); font-size: 13px; line-height: 1.35; font-weight: 600; overflow-wrap: anywhere; }
        .inv-company-access-v2 .company-info-card.full { grid-column: 1 / -1; }
        .inv-company-access-v2 .company-branch-card { padding: 12px; display: flex; align-items: center; justify-content: space-between; gap: 12px; box-shadow: none; }
        .inv-company-access-v2 .branch-title { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .inv-company-access-v2 .branch-icon { width: 34px; height: 34px; flex: 0 0 auto; border-radius: var(--inv-radius-sm); display: grid; place-items: center; background: var(--inv-cyan-soft); color: var(--inv-cyan); }
        .inv-company-access-v2 .branch-icon svg { width: 16px; height: 16px; }
        .inv-company-access-v2 .branch-title strong { display: block; color: var(--inv-text); font-size: 13.5px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .inv-company-access-v2 .branch-title span { display: block; margin-top: 3px; color: var(--inv-muted); font-size: 12px; line-height: 1.4; }
        .inv-company-access-v2 .company-empty { border: 1px dashed var(--inv-border-strong); border-radius: var(--inv-radius-md); padding: 18px; text-align: center; color: var(--inv-muted); background: var(--inv-surface-soft); font-size: 13px; font-weight: 500; }
        .inv-company-access-v2 .company-status { display: inline-flex; align-items: center; gap: 8px; min-height: 34px; color: var(--inv-muted); font-size: 12.5px; font-weight: 500; }
        .inv-company-access-v2 .company-status svg { width: 16px; height: 16px; }
        .inv-company-access-v2 .company-drawer-overlay { position: fixed; inset: 0; z-index: 1700; background: rgba(16, 24, 40, 0.45); display: none; }
        .inv-company-access-v2 .company-drawer-overlay.is-open { display: block; }
        .inv-company-access-v2 .company-drawer { position: fixed; top: 0; right: 0; bottom: 0; width: min(560px, 100vw); background: var(--inv-surface); border-left: 1px solid var(--inv-border); box-shadow: var(--inv-shadow-lg, var(--inv-shadow-md)); display: flex; flex-direction: column; transform: translateX(100%); transition: transform var(--inv-transition-slow, .28s ease); }
        .inv-company-access-v2 .company-drawer-overlay.is-open .company-drawer { transform: translateX(0); }
        .inv-company-access-v2 .company-drawer-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; padding: 16px; border-bottom: 1px solid var(--inv-border); }
        .inv-company-access-v2 .company-drawer-title { margin: 0; color: var(--inv-text); font-size: 17px; font-weight: 600; }
        .inv-company-access-v2 .company-drawer-subtitle { margin: 5px 0 0; color: var(--inv-muted); font-size: 12.5px; line-height: 1.45; font-weight: 500; }
        .inv-company-access-v2 .company-drawer-body { flex: 1; overflow-y: auto; overflow-x: hidden; padding: 16px; }
        .inv-company-access-v2 .company-drawer-footer { border-top: 1px solid var(--inv-border); padding: 14px 16px; display: flex; align-items: center; justify-content: flex-end; gap: 8px; }
        .inv-company-access-v2 .company-form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .inv-company-access-v2 .company-form-panel { display: none; }
        .inv-company-access-v2 .company-form-panel.is-active { display: block; }
        .inv-company-access-v2 .company-field { min-width: 0; }
        .inv-company-access-v2 .company-field.full { grid-column: 1 / -1; }
        .inv-company-access-v2 .company-field label { display: flex; align-items: center; gap: 6px; margin-bottom: 6px; color: var(--inv-text-soft); font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .035em; }
        .inv-company-access-v2 .company-field label svg { width: 13px; height: 13px; color: var(--inv-blue); }
        .inv-company-access-v2 .company-input,
        .inv-company-access-v2 .company-select { width: 100%; min-height: 38px; border: 1px solid var(--inv-control-border); border-radius: var(--inv-radius-sm); background: var(--inv-surface); color: var(--inv-text); outline: 0; padding: 8px 11px; font-size: 13px; font-weight: 500; }
        .inv-company-access-v2 .company-input:focus,
        .inv-company-access-v2 .company-select:focus { border-color: var(--inv-blue); box-shadow: 0 0 0 3px var(--inv-blue-soft); }
        .inv-company-access-v2 .company-input:disabled,
        .inv-company-access-v2 .company-select:disabled { background: var(--inv-surface-soft); color: var(--inv-muted); }
        .inv-company-access-v2 .company-close { width: 36px; height: 36px; border: 1px solid var(--inv-control-border); border-radius: var(--inv-radius-sm); background: var(--inv-surface); color: var(--inv-muted); display: inline-flex; align-items: center; justify-content: center; cursor: pointer; }
        .inv-company-access-v2 .company-close:hover { background: var(--inv-surface-soft); color: var(--inv-text); }

        .inv-company-access-v2 .company-logo-tool { grid-column: 1 / -1; display: grid; grid-template-columns: auto minmax(0, 1fr); gap: 12px; align-items: center; padding: 12px; border: 1px dashed var(--inv-border-strong); border-radius: var(--inv-radius-md); background: var(--inv-surface-soft); }
        .inv-company-access-v2 .company-logo-preview { width: 58px; height: 58px; border-radius: var(--inv-radius-md); display: grid; place-items: center; overflow: hidden; background: var(--inv-primary); color: var(--inv-surface); font-size: 22px; font-weight: 600; box-shadow: var(--inv-shadow-sm); }
        .inv-company-access-v2 .company-logo-preview img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .inv-company-access-v2 .company-logo-meta strong { display: block; color: var(--inv-text); font-size: 13px; font-weight: 600; }
        .inv-company-access-v2 .company-logo-meta span { display: block; margin-top: 4px; color: var(--inv-muted); font-size: 12px; line-height: 1.4; }
        .inv-company-access-v2 .company-logo-actions { margin-top: 9px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .inv-company-access-v2 .company-file-input { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
        .inv-company-access-v2 .company-action-btn svg,
        .inv-company-access-v2 .inv-btn svg { width: 16px; height: 16px; stroke-width: 2; flex: 0 0 auto; }
        @media (max-width: 1180px) { .inv-company-access-v2 .company-hero-inner, .inv-company-access-v2 .company-content-grid { grid-template-columns: 1fr; } }
        @media (max-width: 900px) { .inv-company-access-v2 .company-stat-grid, .inv-company-access-v2 .company-info-grid { grid-template-columns: repeat(2, minmax(0,1fr)); } }
        @media (max-width: 640px) { .inv-company-access-v2 .company-stat-grid, .inv-company-access-v2 .company-info-grid, .inv-company-access-v2 .company-hero-metrics, .inv-company-access-v2 .company-form { grid-template-columns: 1fr; } .inv-company-access-v2 .company-hero-inner, .inv-company-access-v2 .company-panel-body { padding: 14px; } .inv-company-access-v2 .company-branch-card { align-items: flex-start; flex-direction: column; } .inv-company-access-v2 .company-branch-card .inv-btn { width: 100%; } }
    </style>

    <div class="company-shell">
        <div class="inv-lv-header">
            <div>
                <div class="inv-lv-eyebrow"><i data-lucide="building-2"></i> Company context</div>
                <h1 class="inv-lv-title">Company Access & Profile</h1>
                <p class="inv-lv-subtitle">Switch only between company contexts assigned to your ERP user. Edit controls stay scoped to the currently active brand.</p>
            </div>
            <div class="inv-lv-actions">
                <button type="button" class="inv-btn inv-btn-soft" id="inventoryCompanyReload"><i data-lucide="refresh-cw"></i> Reload</button>
                <button type="button" class="inv-btn inv-btn-primary" id="inventoryCompanyEdit"><i data-lucide="file-pen-line"></i> Edit Company</button>
            </div>
        </div>

        <div class="company-stat-grid" id="inventoryCompanyKpis"></div>

        <article class="company-hero-card">
            <div class="company-hero-inner">
                <div>
                    <div class="company-identity-row">
                        <div class="company-avatar" id="inventoryCompanyAvatar">C</div>
                        <div>
                            <h2 class="company-name" id="inventoryCompanyName">Company</h2>
                            <p class="company-subline" id="inventoryCompanyMeta">Loading active company context...</p>
                        </div>
                    </div>
                    <div class="company-quick-row" id="inventoryCompanyQuickChips"></div>
                </div>
                <div class="company-hero-metrics" id="inventoryCompanyHeroMetrics"></div>
            </div>
        </article>

        <div class="company-content-grid">
            <div class="company-left-stack">
                <article class="company-panel">
                    <div class="company-panel-head">
                        <div>
                            <h3 class="company-panel-title"><i data-lucide="shuffle"></i> My company access</h3>
                            <p class="company-panel-desc">Only contexts assigned to this ERP user for Inventory appear here.</p>
                        </div>
                    </div>
                    <div class="company-panel-body">
                        <div class="company-context-list" id="inventoryContextList"></div>
                    </div>
                </article>

                <article class="company-panel">
                    <div class="company-panel-head">
                        <div>
                            <h3 class="company-panel-title"><i data-lucide="git-branch"></i> Current company branches</h3>
                            <p class="company-panel-desc">Branches are filtered to the active company only.</p>
                        </div>
                        <button type="button" class="inv-btn inv-btn-secondary" id="inventoryBranchNew"><i data-lucide="plus"></i> New Branch</button>
                    </div>
                    <div class="company-panel-body">
                        <div class="company-branch-list" id="inventoryBranchList"></div>
                    </div>
                </article>
            </div>

            <div class="company-right-stack">
                <article class="company-panel">
                    <div class="company-panel-head">
                        <div>
                            <h3 class="company-panel-title"><i data-lucide="building"></i> Current company profile</h3>
                            <p class="company-panel-desc">Profile details are stored in ERP DB and shared by all modules.</p>
                        </div>
                        <span class="company-chip" id="inventoryCurrentCompanyBadge">Current</span>
                    </div>
                    <div class="company-panel-body">
                        <div class="company-info-grid" id="inventoryCompanyInfo"></div>
                    </div>
                </article>

                <article class="company-panel">
                    <div class="company-panel-head">
                        <div>
                            <h3 class="company-panel-title"><i data-lucide="shield-check"></i> Access guard</h3>
                            <p class="company-panel-desc">Edits are allowed only for owner/admin or company-management permission in this current brand.</p>
                        </div>
                    </div>
                    <div class="company-panel-body">
                        <div class="company-info-grid" id="inventoryAccessGuardInfo"></div>
                        <div class="company-status" id="inventoryCompanyStatus"><i data-lucide="loader-2"></i> Loading company settings...</div>
                    </div>
                </article>
            </div>
        </div>
    </div>

    <div class="company-drawer-overlay" id="inventoryCompanyDrawer" aria-hidden="true">
        <div class="company-drawer" role="dialog" aria-modal="true" aria-labelledby="inventoryCompanyDrawerTitle">
            <div class="company-drawer-head">
                <div>
                    <h3 class="company-drawer-title" id="inventoryCompanyDrawerTitle">Edit company</h3>
                    <p class="company-drawer-subtitle" id="inventoryCompanyDrawerSubtitle">Changes apply only to the current company context.</p>
                </div>
                <button type="button" class="company-close" id="inventoryCompanyDrawerClose" aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="company-drawer-body">
                <div class="company-form-panel" id="inventoryCompanyBrandPanel">
                    <form id="inventoryBrandForm" class="company-form">
                        <input type="hidden" name="id">
                        <div class="company-logo-tool">
                            <div class="company-logo-preview" id="inventoryCompanyLogoPreview">C</div>
                            <div class="company-logo-meta">
                                <strong>Company logo</strong>
                                <span>Shown in this company page and in the Inventory sidebar when this company is active. JPG, PNG, WEBP, or SVG up to 3 MB.</span>
                                <div class="company-logo-actions">
                                    <input type="file" class="company-file-input" id="inventoryCompanyLogoInput" accept="image/png,image/jpeg,image/webp,image/svg+xml">
                                    <button type="button" class="inv-btn inv-btn-secondary" id="inventoryCompanyLogoChoose"><i data-lucide="image-plus"></i> Choose logo</button>
                                    <button type="button" class="inv-btn inv-btn-primary" id="inventoryCompanyLogoUpload" disabled><i data-lucide="upload-cloud"></i> Upload logo</button>
                                </div>
                            </div>
                        </div>
                        <div class="company-field"><label><i data-lucide="building"></i> Company name</label><input class="company-input" name="brand_name" required></div>
                        <div class="company-field"><label><i data-lucide="barcode"></i> Code</label><input class="company-input" name="brand_code"></div>
                        <div class="company-field"><label><i data-lucide="landmark"></i> Legal name</label><input class="company-input" name="legal_name"></div>
                        <div class="company-field"><label><i data-lucide="activity"></i> Status</label><select class="company-select" name="status"><option value="active">Active</option><option value="inactive">Inactive</option><option value="suspended">Suspended</option></select></div>
                        <div class="company-field"><label><i data-lucide="mail"></i> Email</label><input class="company-input" name="email"></div>
                        <div class="company-field"><label><i data-lucide="phone"></i> Phone</label><input class="company-input" name="phone"></div>
                        <div class="company-field"><label><i data-lucide="globe-2"></i> Website</label><input class="company-input" name="website"></div>
                        <div class="company-field"><label><i data-lucide="briefcase-business"></i> Industry</label><input class="company-input" name="industry"></div>
                        <div class="company-field"><label><i data-lucide="map"></i> City</label><input class="company-input" name="city"></div>
                        <div class="company-field"><label><i data-lucide="map-pin"></i> State</label><input class="company-input" name="state"></div>
                        <div class="company-field"><label><i data-lucide="flag"></i> Country</label><input class="company-input" name="country"></div>
                        <div class="company-field"><label><i data-lucide="mailbox"></i> Pincode</label><input class="company-input" name="pincode"></div>
                        <div class="company-field full"><label><i data-lucide="map-pinned"></i> Address line 1</label><input class="company-input" name="address_line1"></div>
                        <div class="company-field full"><label><i data-lucide="map-pinned"></i> Address line 2</label><input class="company-input" name="address_line2"></div>
                    </form>
                </div>

                <div class="company-form-panel" id="inventoryCompanyBranchPanel">
                    <form id="inventoryBranchForm" class="company-form">
                        <input type="hidden" name="id">
                        <input type="hidden" name="brand_id">
                        <div class="company-field"><label><i data-lucide="warehouse"></i> Branch name</label><input class="company-input" name="branch_name" required></div>
                        <div class="company-field"><label><i data-lucide="barcode"></i> Code</label><input class="company-input" name="branch_code"></div>
                        <div class="company-field"><label><i data-lucide="activity"></i> Status</label><select class="company-select" name="status"><option value="active">Active</option><option value="inactive">Inactive</option><option value="archived">Archived</option></select></div>
                        <div class="company-field"><label><i data-lucide="landmark"></i> Head office</label><select class="company-select" name="is_head_office"><option value="0">No</option><option value="1">Yes</option></select></div>
                        <div class="company-field"><label><i data-lucide="mail"></i> Email</label><input class="company-input" name="email"></div>
                        <div class="company-field"><label><i data-lucide="phone"></i> Phone</label><input class="company-input" name="phone"></div>
                        <div class="company-field"><label><i data-lucide="map"></i> City</label><input class="company-input" name="city"></div>
                        <div class="company-field"><label><i data-lucide="map-pin"></i> State</label><input class="company-input" name="state"></div>
                        <div class="company-field"><label><i data-lucide="flag"></i> Country</label><input class="company-input" name="country"></div>
                        <div class="company-field"><label><i data-lucide="mailbox"></i> Pincode</label><input class="company-input" name="pincode"></div>
                        <div class="company-field full"><label><i data-lucide="map-pinned"></i> Address</label><input class="company-input" name="address_line1"></div>
                    </form>
                </div>
            </div>
            <div class="company-drawer-footer">
                <button type="button" class="inv-btn inv-btn-secondary" id="inventoryCompanyDrawerCancel">Cancel</button>
                <button type="button" class="inv-btn inv-btn-primary" id="inventoryCompanyDrawerSave"><i data-lucide="save"></i> Save</button>
            </div>
        </div>
    </div>

    <script>
    (function () {
        var qs = window.location.search || '';
        var loadUrl = '<?= site_url('api/v1/inventory/access/company-branches') ?>' + qs;
        var brandSaveUrl = '<?= site_url('api/v1/inventory/access/company-branches/brand/save') ?>' + qs;
        var branchSaveUrl = '<?= site_url('api/v1/inventory/access/company-branches/branch/save') ?>' + qs;
        var logoUploadUrl = '<?= site_url('api/v1/inventory/access/company-branches/logo') ?>' + qs;
        var homeUrl = '<?= site_url('inventory') ?>';
        var brands = [];
        var branches = [];
        var contexts = [];
        var meta = {};
        var summary = {};
        var currentBrandRow = {};
        var canManageCompany = 0;
        var drawerMode = 'company';
        var statusEl = document.getElementById('inventoryCompanyStatus');
        var brandForm = document.getElementById('inventoryBrandForm');
        var branchForm = document.getElementById('inventoryBranchForm');
        var drawer = document.getElementById('inventoryCompanyDrawer');

        function esc(v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (m) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]; }); }
        function iconize() { if (window.lucide && typeof window.lucide.createIcons === 'function') { window.lucide.createIcons(); } }
        function setStatus(t, icon) { statusEl.innerHTML = '<i data-lucide="' + esc(icon || 'info') + '"></i> ' + esc(t || ''); iconize(); }
        function initialFromName(name) { return (String(name || 'Company').trim().charAt(0) || 'C').toUpperCase(); }

        function logoUrl(row) { return String((row && (row.logo_url || row.logo_path)) || ''); }
        function logoHtml(row) { var url = logoUrl(row); return url ? '<img src="' + esc(url) + '" alt="' + esc((row && row.brand_name) || 'Company') + ' logo">' : esc(initialFromName((row && row.brand_name) || 'Company')); }
        function setLogoPreview(row, dataUrl) {
            var preview = document.getElementById('inventoryCompanyLogoPreview');
            if (!preview) { return; }
            if (dataUrl) {
                preview.innerHTML = '<img src="' + esc(dataUrl) + '" alt="Company logo preview">';
                return;
            }
            preview.innerHTML = logoHtml(row || currentBrand());
        }
        function rowId(row) { return parseInt((row && row.id) || 0, 10); }
        function readForm(form) { var o = {}; Array.prototype.forEach.call(form.elements, function (el) { if (el.name) { o[el.name] = el.value; } }); return o; }
        function fillForm(form, row) { row = row || {}; Array.prototype.forEach.call(form.elements, function (el) { if (el.name) { el.value = row[el.name] != null ? row[el.name] : ''; } }); }
        function setDisabled(form, disabled) { Array.prototype.forEach.call(form.elements, function (el) { if (el.name) { el.disabled = !!disabled; } }); }
        function currentBrand() {
            var id = parseInt((currentBrandRow && currentBrandRow.id) || meta.brand_id || 0, 10);
            return currentBrandRow && currentBrandRow.id ? currentBrandRow : (brands.find(function (b) { return parseInt(b.id, 10) === id; }) || brands[0] || {});
        }
        function currentBranches() {
            var brand = currentBrand();
            var id = parseInt(brand.id || meta.brand_id || 0, 10);
            return branches.filter(function (b) { return parseInt(b.brand_id, 10) === id; });
        }
        function currentContext() {
            var brandId = parseInt((currentBrand().id || meta.brand_id || 0), 10);
            var branchId = parseInt(meta.branch_id || 0, 10);
            return contexts.find(function (c) { return parseInt(c.brand_id, 10) === brandId && parseInt(c.branch_id, 10) === branchId; }) || {};
        }
        function normalizePayload(raw) {
            raw = raw || {};
            meta = raw.meta || {};
            summary = raw.summary || {};
            currentBrandRow = raw.current_brand || {};
            brands = raw.brands || (currentBrandRow && currentBrandRow.id ? [currentBrandRow] : []);
            branches = raw.branches || [];
            contexts = raw.contexts || ((raw.context_options || {}).contexts) || [];
            canManageCompany = parseInt(raw.can_manage_company || meta.can_manage_company || 0, 10) === 1 ? 1 : 0;
            if (!currentBrandRow.id && brands.length) {
                currentBrandRow = currentBrand();
            }
        }
        function chip(icon, tone, text) { return '<span class="company-chip ' + esc(tone || '') + '"><i data-lucide="' + esc(icon) + '"></i>' + esc(text || '—') + '</span>'; }
        function stat(icon, tone, label, value) { return '<div class="company-stat"><div class="company-stat-icon ' + esc(tone || '') + '"><i data-lucide="' + esc(icon) + '"></i></div><div><span>' + esc(label) + '</span><strong>' + esc(value || '—') + '</strong></div></div>'; }
        function metric(icon, label, value) { return '<div class="company-metric"><span><i data-lucide="' + esc(icon) + '"></i>' + esc(label) + '</span><strong>' + esc(value || '—') + '</strong></div>'; }
        function info(icon, label, value, full) { return '<div class="company-info-card' + (full ? ' full' : '') + '"><span><i data-lucide="' + esc(icon) + '"></i>' + esc(label) + '</span><strong>' + esc(value || '—') + '</strong></div>'; }
        function switchTo(ctx) {
            var params = new URLSearchParams(window.location.search || '');
            params.set('brand_id', ctx.brand_id || '');
            params.set('branch_id', ctx.branch_id || '');
            params.set('page', 'company-branches');
            window.location.href = homeUrl + '?' + params.toString();
        }
        function openDrawer(mode, row) {
            drawerMode = mode;
            document.getElementById('inventoryCompanyBrandPanel').classList.toggle('is-active', mode === 'company');
            document.getElementById('inventoryCompanyBranchPanel').classList.toggle('is-active', mode === 'branch');
            document.getElementById('inventoryCompanyDrawerTitle').textContent = mode === 'branch' ? (row && row.id ? 'Edit branch' : 'New branch') : 'Edit current company';
            document.getElementById('inventoryCompanyDrawerSubtitle').textContent = mode === 'branch' ? 'Branch changes are saved only under the current active company.' : 'Company changes apply only to the active brand context.';
            if (mode === 'branch') {
                row = row || { brand_id: currentBrand().id || meta.brand_id || '', status: 'active', is_head_office: '0' };
                fillForm(branchForm, row);
                branchForm.elements.brand_id.value = currentBrand().id || meta.brand_id || '';
                setDisabled(branchForm, !canManageCompany);
            } else {
                fillForm(brandForm, currentBrand());
                setLogoPreview(currentBrand(), '');
                document.getElementById('inventoryCompanyLogoUpload').disabled = true;
                setDisabled(brandForm, !canManageCompany);
            }
            document.getElementById('inventoryCompanyDrawerSave').disabled = !canManageCompany;
            drawer.classList.add('is-open');
            drawer.setAttribute('aria-hidden', 'false');
            iconize();
        }
        function closeDrawer() {
            drawer.classList.remove('is-open');
            drawer.setAttribute('aria-hidden', 'true');
        }
        function renderHero() {
            var brand = currentBrand();
            var ctx = currentContext();
            var branch = branches.find(function (b) { return parseInt(b.id, 10) === parseInt(meta.branch_id || 0, 10); }) || {};
            document.getElementById('inventoryCompanyAvatar').innerHTML = logoHtml(brand);
            document.getElementById('inventoryCompanyName').textContent = brand.brand_name || 'Company';
            document.getElementById('inventoryCompanyMeta').textContent = (brand.legal_name || brand.brand_code || 'ERP company') + ' · ' + (brand.status || 'active');
            document.getElementById('inventoryCurrentCompanyBadge').className = 'company-chip ' + ((brand.status || 'active') === 'active' ? 'emerald' : 'amber');
            document.getElementById('inventoryCurrentCompanyBadge').innerHTML = '<i data-lucide="badge-check"></i>' + esc(brand.status || 'current');
            document.getElementById('inventoryCompanyQuickChips').innerHTML = chip('warehouse', 'cyan', branch.branch_name || ('Branch #' + (meta.branch_id || '—'))) + chip('shield-check', canManageCompany ? 'emerald' : 'amber', canManageCompany ? 'Can edit current company' : 'View-only company profile') + chip('key-round', 'blue', ctx.access_level || meta.access_level || 'active');
            document.getElementById('inventoryCompanyHeroMetrics').innerHTML = metric('building-2', 'Active company', brand.brand_name) + metric('map-pin', 'Active branch', branch.branch_name || ('Branch #' + (meta.branch_id || '—'))) + metric('users-round', 'Assigned users', summary.assigned_users || '—') + metric('git-branch', 'Branches', summary.branches || currentBranches().length || '0');
        }
        function renderKpis() {
            var uniqueBrands = {};
            contexts.forEach(function (ctx) { if (ctx.brand_id) { uniqueBrands[ctx.brand_id] = true; } });
            document.getElementById('inventoryCompanyKpis').innerHTML = stat('building-2', 'blue', 'Assigned companies', summary.assigned_companies || Object.keys(uniqueBrands).length || brands.length || '1') + stat('shuffle', 'cyan', 'Switchable contexts', summary.assigned_contexts || contexts.length || '1') + stat('warehouse', 'amber', 'Current branches', summary.branches || currentBranches().length || '0') + stat('shield-check', 'emerald', 'Edit access', canManageCompany ? 'Allowed' : 'View only');
        }
        function renderContextList() {
            var brandId = parseInt(currentBrand().id || meta.brand_id || 0, 10);
            var branchId = parseInt(meta.branch_id || 0, 10);
            var html = '';
            if (!contexts.length) {
                html = '<div class="company-empty">No assigned company contexts found for this user.</div>';
            } else {
                html = contexts.map(function (ctx) {
                    var isCurrent = parseInt(ctx.brand_id, 10) === brandId && parseInt(ctx.branch_id, 10) === branchId;
                    return '<div class="company-context-card ' + (isCurrent ? 'is-current' : '') + '"><div class="context-main"><div><strong>' + esc(ctx.brand_name || ('Brand #' + ctx.brand_id)) + '</strong><span>' + esc((ctx.branch_name || ('Branch #' + ctx.branch_id)) + ' · ' + (ctx.access_level || 'viewer')) + '</span></div><span class="company-chip ' + (isCurrent ? 'emerald' : 'blue') + '">' + (isCurrent ? 'Current' : 'Assigned') + '</span></div><div class="context-meta"><span class="company-chip">' + esc(ctx.role_name || ctx.role_key || 'Inventory access') + '</span><button class="inv-btn ' + (isCurrent ? 'inv-btn-soft' : 'inv-btn-secondary') + '" type="button" data-switch="' + esc(ctx.brand_id + ':' + ctx.branch_id) + '" ' + (isCurrent ? 'disabled' : '') + '><i data-lucide="repeat-2"></i>' + (isCurrent ? 'Active' : 'Switch here') + '</button></div></div>';
                }).join('');
            }
            document.getElementById('inventoryContextList').innerHTML = html;
            Array.prototype.forEach.call(document.querySelectorAll('[data-switch]'), function (btn) {
                if (btn.disabled) { return; }
                btn.onclick = function () {
                    var parts = String(btn.getAttribute('data-switch') || '').split(':');
                    var ctx = contexts.find(function (item) { return String(item.brand_id) === parts[0] && String(item.branch_id) === parts[1]; });
                    if (ctx) { switchTo(ctx); }
                };
            });
        }
        function renderCompanyInfo() {
            var b = currentBrand();
            var address = [b.address_line1, b.address_line2, b.city, b.state, b.country, b.pincode].filter(Boolean).join(', ');
            document.getElementById('inventoryCompanyInfo').innerHTML = info('landmark', 'Legal name', b.legal_name) + info('barcode', 'Brand code', b.brand_code) + info('mail', 'Email', b.email) + info('phone', 'Phone', b.phone) + info('globe-2', 'Website', b.website) + info('briefcase-business', 'Industry', b.industry) + info('clock', 'Timezone', b.timezone) + info('map-pinned', 'Address', address, true);
            document.getElementById('inventoryAccessGuardInfo').innerHTML = info('shield-check', 'Manage company', canManageCompany ? 'Allowed' : 'View only') + info('key-round', 'Access level', (currentContext().access_level || meta.access_level || '—')) + info('badge-check', 'Role', (currentContext().role_name || currentContext().role_key || '—'));
        }
        function renderBranches() {
            var list = currentBranches();
            var html;
            if (!list.length) {
                html = '<div class="company-empty">No branches found under this active company.</div>';
            } else {
                html = list.map(function (b) {
                    return '<div class="company-branch-card"><div class="branch-title"><div class="branch-icon"><i data-lucide="warehouse"></i></div><div><strong>' + esc(b.branch_name || ('Branch #' + b.id)) + '</strong><span>' + esc((b.branch_code || 'No code') + ' · ' + (b.city || 'No city') + ' · ' + (b.status || 'active')) + '</span></div></div><button class="inv-btn inv-btn-secondary" type="button" data-branch="' + esc(b.id) + '" ' + (!canManageCompany ? 'disabled' : '') + '><i data-lucide="file-pen-line"></i>Edit</button></div>';
                }).join('');
            }
            document.getElementById('inventoryBranchList').innerHTML = html;
            Array.prototype.forEach.call(document.querySelectorAll('[data-branch]'), function (btn) {
                btn.onclick = function () {
                    var id = parseInt(btn.getAttribute('data-branch'), 10);
                    var row = list.find(function (b) { return parseInt(b.id, 10) === id; });
                    openDrawer('branch', row);
                };
            });
        }
        function render() {
            renderKpis();
            renderHero();
            renderContextList();
            renderCompanyInfo();
            renderBranches();
            document.getElementById('inventoryCompanyEdit').disabled = !canManageCompany;
            document.getElementById('inventoryBranchNew').disabled = !canManageCompany;
            iconize();
        }
        function load() {
            setStatus('Loading company settings...', 'loader-2');
            fetch(loadUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (json) {
                    if (!json.success) { throw new Error(json.message || 'Unable to load company settings.'); }
                    normalizePayload(json.data || {});
                    render();
                    setStatus('Company context loaded.', 'check-circle');
                })
                .catch(function (e) { setStatus(e.message || 'Unable to load company settings.', 'alert-triangle'); });
        }
        function save(url, payload, message) {
            setStatus(message || 'Saving...', 'loader-2');
            fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', body: JSON.stringify(payload) })
                .then(function (r) { return r.json(); })
                .then(function (json) {
                    if (!json.success) { throw new Error(json.message || 'Unable to save.'); }
                    normalizePayload(json.data || {});
                    render();
                    closeDrawer();
                    setStatus(json.message || 'Saved.', 'check-circle');
                })
                .catch(function (e) { setStatus(e.message || 'Unable to save.', 'alert-triangle'); });
        }
        document.getElementById('inventoryCompanyReload').onclick = load;
        document.getElementById('inventoryCompanyEdit').onclick = function () { openDrawer('company', currentBrand()); };
        document.getElementById('inventoryBranchNew').onclick = function () { openDrawer('branch', { brand_id: currentBrand().id || meta.brand_id || '', status: 'active', is_head_office: '0' }); };
        document.getElementById('inventoryCompanyDrawerClose').onclick = closeDrawer;
        document.getElementById('inventoryCompanyDrawerCancel').onclick = closeDrawer;
        drawer.addEventListener('click', function (event) { if (event.target === drawer) { closeDrawer(); } });
        document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && drawer.classList.contains('is-open')) { closeDrawer(); } });
        document.getElementById('inventoryCompanyDrawerSave').onclick = function () {
            if (drawerMode === 'branch') {
                var bp = readForm(branchForm);
                bp.brand_id = currentBrand().id || meta.brand_id || bp.brand_id;
                save(branchSaveUrl, bp, 'Saving branch...');
                return;
            }
            var payload = readForm(brandForm);
            payload.id = currentBrand().id || payload.id;
            save(brandSaveUrl, payload, 'Saving current company...');
        };

        var logoInput = document.getElementById('inventoryCompanyLogoInput');
        document.getElementById('inventoryCompanyLogoChoose').onclick = function () { if (!canManageCompany) { return; } logoInput.click(); };
        logoInput.onchange = function () {
            var file = logoInput.files && logoInput.files[0] ? logoInput.files[0] : null;
            if (!file) { setLogoPreview(currentBrand(), ''); document.getElementById('inventoryCompanyLogoUpload').disabled = true; return; }
            if (file.size > 3 * 1024 * 1024) { setStatus('Company logo must be 3 MB or smaller.', 'alert-triangle'); logoInput.value = ''; return; }
            var reader = new FileReader();
            reader.onload = function (event) { setLogoPreview(currentBrand(), event.target.result || ''); };
            reader.readAsDataURL(file);
            document.getElementById('inventoryCompanyLogoUpload').disabled = false;
        };
        document.getElementById('inventoryCompanyLogoUpload').onclick = function () {
            var file = logoInput.files && logoInput.files[0] ? logoInput.files[0] : null;
            if (!file) { setStatus('Choose a logo first.', 'alert-triangle'); return; }
            var form = new FormData();
            form.append('company_logo', file);
            setStatus('Uploading company logo...', 'loader-2');
            fetch(logoUploadUrl, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', body: form })
                .then(function (r) { return r.json(); })
                .then(function (json) {
                    if (!json.success) { throw new Error(json.message || 'Unable to upload logo.'); }
                    normalizePayload(json.data || {});
                    render();
                    setLogoPreview(currentBrand(), '');
                    logoInput.value = '';
                    document.getElementById('inventoryCompanyLogoUpload').disabled = true;
                    setStatus(json.message || 'Company logo updated.', 'check-circle');
                })
                .catch(function (e) { setStatus(e.message || 'Unable to upload logo.', 'alert-triangle'); });
        };
        load();
        iconize();
    }());
    </script>
</section>
