<?php
$ctx = isset($inventory_context) && is_array($inventory_context) ? $inventory_context : array();
$api = rtrim(site_url('api/v1/inventory/packaging/boms'), '/');
$query = http_build_query(array(
    'user_id' => (int) ($ctx['user_id'] ?? 0),
    'brand_id' => (string) ($ctx['brand_id'] ?? ''),
    'branch_id' => \App\Services\ERP\FactorBranchId::normalize($ctx['branch_id'] ?? 0),
    'appuser' => (string) ($ctx['email'] ?? ''),
));
?>
<section class="ipb-workspace" id="inventoryPackagingBomWorkspace" data-api="<?= esc($api) ?>" data-query="<?= esc($query) ?>">
    <div data-pbom-list>
        <div class="ipb-stats ipb-premium-stats">
            <article class="blue"><span class="ipb-stat-icon"><i data-lucide="package-open"></i></span><div><span>Packaging BOMs</span><strong data-pbom-stat="total">—</strong></div><span class="ipb-mini-bars"><i></i><i></i><i></i><i></i><i></i><i></i></span></article>
            <article class="green"><span class="ipb-stat-icon"><i data-lucide="badge-check"></i></span><div><span>Active</span><strong data-pbom-stat="active">—</strong></div><span class="ipb-mini-bars"><i></i><i></i><i></i><i></i><i></i><i></i></span></article>
            <article class="orange"><span class="ipb-stat-icon"><i data-lucide="file-pen-line"></i></span><div><span>Draft</span><strong data-pbom-stat="draft">—</strong></div><span class="ipb-mini-bars"><i></i><i></i><i></i><i></i><i></i><i></i></span></article>
            <article class="purple"><span class="ipb-stat-icon"><i data-lucide="archive"></i></span><div><span>Inactive</span><strong data-pbom-stat="inactive">—</strong></div><span class="ipb-mini-bars"><i></i><i></i><i></i><i></i><i></i><i></i></span></article>
        </div>
        <div class="bom-shortcuts" aria-label="Packaging BOM workflow shortcuts">
            <button type="button" class="bom-shortcut blue" data-pbom-shortcut="all">
                <span class="bom-shortcut-icon"><i data-lucide="package-open"></i></span>
                <span class="bom-shortcut-copy"><strong>All Packaging BOMs</strong><span><b data-pbom-shortcut-count="total">0</b> recipes in the catalogue</span></span>
                <span class="bom-shortcut-arrow"><i data-lucide="arrow-up-right"></i></span>
            </button>
            <button type="button" class="bom-shortcut green" data-pbom-shortcut="active">
                <span class="bom-shortcut-icon"><i data-lucide="badge-check"></i></span>
                <span class="bom-shortcut-copy"><strong>Active BOMs</strong><span><b data-pbom-shortcut-count="active">0</b> recipes currently active</span></span>
                <span class="bom-shortcut-arrow"><i data-lucide="arrow-up-right"></i></span>
            </button>
            <button type="button" class="bom-shortcut orange" data-pbom-shortcut="draft">
                <span class="bom-shortcut-icon"><i data-lucide="file-pen-line"></i></span>
                <span class="bom-shortcut-copy"><strong>Draft BOMs</strong><span><b data-pbom-shortcut-count="draft">0</b> recipes still being prepared</span></span>
                <span class="bom-shortcut-arrow"><i data-lucide="arrow-up-right"></i></span>
            </button>
            <button type="button" class="bom-shortcut purple" data-pbom-shortcut="inactive">
                <span class="bom-shortcut-icon"><i data-lucide="archive"></i></span>
                <span class="bom-shortcut-copy"><strong>Inactive BOMs</strong><span><b data-pbom-shortcut-count="inactive">0</b> recipes are inactive</span></span>
                <span class="bom-shortcut-arrow"><i data-lucide="arrow-up-right"></i></span>
            </button>
        </div>
        <nav class="ibm-tabs bom-inner-tabs" aria-label="BOM Masters sections">
            <button type="button" class="ibm-tab" data-bom-tab="production" aria-selected="false" role="tab"><i data-lucide="blocks"></i> Production BOM <span class="bom-tab-count" data-bom-tab-count="production">0</span></button>
            <button type="button" class="ibm-tab" data-bom-tab="packaging" aria-selected="false" role="tab"><i data-lucide="package"></i> Packaging BOM <span class="bom-tab-count" data-bom-tab-count="packaging">0</span></button>
        </nav>
        <div class="ipb-card">
            <header class="ipb-card-head">
                <div><h2>Packaging BOM Catalogue</h2><p>Review finished-product packaging recipes and material requirements.</p></div><span class="ipb-total-pill" data-pbom-count>0 BOMs</span>
            </header>
            <div class="ipb-filters">
                <label class="ipb-search"><i data-lucide="search"></i><input aria-label="Search packaging BOMs" placeholder="Search product, pack name or BOM code" data-pbom-search type="search"></label>
                <select aria-label="Packaging BOM status" data-pbom-status><option value="">All statuses</option><option value="active">Active</option><option value="draft">Draft</option><option value="inactive">Inactive</option></select>
                <button type="button" class="ibm-button ipb-clear" data-pbom-clear><i data-lucide="rotate-ccw"></i> Clear</button>
            </div>
            <div class="ipb-table-wrap"><div class="bom-catalog-empty" data-pbom-empty>Loading packaging BOMs...</div><table class="ipb-table" data-pbom-table hidden><thead><tr><th>Packaging BOM</th><th>Product</th><th>Version</th><th>Materials</th><th>Status</th><th>Actions</th></tr></thead><tbody data-pbom-rows></tbody></table><div class="bom-list-footer" data-pbom-footer hidden></div></div>
        </div>
    </div>

    <div data-pbom-detail hidden class="ipb-f-editor">
        <header class="ipb-f-head">
            <div class="ipb-f-breadcrumb"><button type="button" data-pbom-back aria-label="Back"><i data-lucide="arrow-left"></i></button><span>BOM Masters / Packaging BOM / <strong data-pbom-mode>New</strong></span></div>
            <div class="ipb-f-titlebar">
                <div class="ipb-f-titlecopy">
                    <div class="ipb-f-titleline"><h2 data-pbom-title>New Packaging BOM</h2><span data-pbom-version class="ipb-f-badge">Draft</span></div>
                    <p>Define packaging materials for the selected finished product.</p>
                </div>
                <div class="ipb-f-topactions">
                    <button type="button" class="ibm-button" data-pbom-history><i data-lucide="history"></i> Version History</button>
                    <button type="button" class="ibm-button danger-soft" data-pbom-toggle hidden>Deactivate</button>
                    <button type="button" class="ibm-button icon-only" data-pbom-back aria-label="Close"><i data-lucide="x"></i></button>
                </div>
            </div>

            <div class="ipb-f-meta" aria-label="Packaging BOM details">
                <label class="ipb-f-meta-item product"><span>Finished product *</span><select data-pbom-product required><option value="">Select product</option></select></label>
                <label class="ipb-f-meta-item qty"><span>Pack qty *</span><input data-pbom-output type="number" min="0.0001" step="0.0001" value="1" required></label>
                <label class="ipb-f-meta-item unit"><span>Unit</span><input data-pbom-unit type="text" readonly value="—"></label>
                <label class="ipb-f-meta-item code"><span>BOM code</span><input data-pbom-code disabled placeholder="Generated on save"></label>
                <label class="ipb-f-meta-item name"><span>Pack name *</span><input data-pbom-name maxlength="120" placeholder="e.g. Retail Pack" required></label>
            </div>

            <nav class="ipb-f-tabs" aria-label="Packaging BOM editor sections">
                <button type="button" class="is-active" data-pbom-tab="materials"><i data-lucide="package-open"></i> Materials <span data-pbom-tab-count>0</span></button>
                <button type="button" data-pbom-tab="versions"><i data-lucide="history"></i> Versions</button>
            </nav>
        </header>

        <div class="ipb-f-history" data-pbom-history-panel hidden>
            <div class="ipb-f-history-head"><div><strong>Version History</strong><span>Saved Packaging BOM versions are retained automatically.</span></div><button type="button" class="ipb-picker-close" data-pbom-history-close aria-label="Close version history"><i data-lucide="x"></i></button></div>
            <div class="ipb-o4-version-list" data-pbom-version-list><div class="ipb-empty-materials">No saved versions yet.</div></div>
        </div>

        <div class="ipb-f-body">
            <section class="ipb-f-panel is-active" data-pbom-panel="materials">
                <div class="ipb-f-materials-card" data-pbom-materials-section>
                    <div class="ipb-f-materials-toolbar">
                        <div class="ipb-f-material-title"><div class="ipb-f-section-icon"><i data-lucide="package-open"></i></div><div><h3>Packaging Materials <span class="ipb-muted" data-pbom-heading-count>(0)</span></h3><p>Manage packaging items and quantities for this pack.</p></div></div>
                        <div class="ipb-f-material-actions">
                            <label class="ipb-f-line-search"><i data-lucide="search"></i><input type="search" data-pbom-line-search placeholder="Search material or item..."></label>
                            <button type="button" class="ibm-button primary compact" data-pbom-add><i data-lucide="plus"></i> Add Material</button>
                        </div>
                    </div>

                    <div class="ipb-material-picker" data-pbom-picker hidden>
                        <div class="ipb-picker-top"><div><strong>Select packaging materials</strong><p>Choose one or more existing items from Item Masters.</p></div><button type="button" class="ipb-picker-close" data-pbom-picker-close><i data-lucide="x"></i></button></div>
                        <label class="ipb-picker-search"><i data-lucide="search"></i><input type="search" data-pbom-picker-search placeholder="Search material name or item code"></label>
                        <div class="ipb-picker-list" data-pbom-picker-list></div>
                        <div class="ipb-picker-bottom"><span data-pbom-picker-count>0 selected</span><button type="button" class="ibm-button" data-pbom-picker-close>Cancel</button><button type="button" class="ibm-button primary" data-pbom-picker-confirm>Add selected materials</button></div>
                    </div>

                    <div class="ipb-f-line-head"><span>Packaging material</span><span>Unit</span><span>Quantity</span><span></span></div>
                    <div data-pbom-lines class="ipb-lines ipb-f-lines"></div>
                    <div class="ipb-f-recipe-summary"><span><strong data-pbom-material-count>0 materials</strong></span><span>Saving a Packaging BOM does not deduct stock.</span></div>
                </div>
            </section>

            <section class="ipb-f-panel" data-pbom-panel="versions" hidden>
                <div class="ipb-card ipb-card-padded full"><div class="ipb-section-bar"><div><h3>Versions</h3><p>Saved and published Packaging BOM versions.</p></div></div><div class="ipb-o4-version-list" data-pbom-version-list-secondary><div class="ipb-empty-materials">No saved versions yet.</div></div></div>
            </section>
        </div>

        <footer class="ipb-f-footer">
            <div data-pbom-feedback aria-live="polite" class="ipb-f-feedback"></div>
            <div class="ipb-f-actions">
                <button type="button" class="ibm-button" data-pbom-back>Cancel</button>
                <button type="button" class="ibm-button" data-pbom-save><i data-lucide="save"></i> Save as Draft</button>
                <button type="button" class="ibm-button primary" data-pbom-publish><i data-lucide="check-circle-2"></i> Save &amp; Activate</button>
            </div>
        </footer>
    </div>
    <div class="ipb-toast" data-pbom-toast aria-live="polite"></div>
</section>

<style>
/* Option F — Compact Professional Packaging BOM editor */
#inventoryPackagingBomWorkspace .ipb-f-editor{display:flex;flex-direction:column;gap:9px;min-width:0}
#inventoryPackagingBomWorkspace .ipb-f-head{background:var(--inv-surface);border:1px solid var(--inv-border);border-radius:var(--inv-radius-md,8px);overflow:hidden}
#inventoryPackagingBomWorkspace .ipb-f-breadcrumb{display:flex;align-items:center;gap:7px;padding:8px 12px 0;color:var(--inv-muted);font-size:10px}
#inventoryPackagingBomWorkspace .ipb-f-breadcrumb button{width:26px;height:26px;display:grid;place-items:center;border:0;border-radius:5px;background:transparent;color:var(--inv-text);cursor:pointer}
#inventoryPackagingBomWorkspace .ipb-f-breadcrumb button:hover{background:var(--inv-surface-soft)}
#inventoryPackagingBomWorkspace .ipb-f-breadcrumb svg{width:13px;height:13px}
#inventoryPackagingBomWorkspace .ipb-f-titlebar{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:5px 12px 9px}
#inventoryPackagingBomWorkspace .ipb-f-titlecopy{min-width:0;flex:1}
#inventoryPackagingBomWorkspace .ipb-f-titleline{display:flex;align-items:center;gap:7px;flex-wrap:wrap}
#inventoryPackagingBomWorkspace .ipb-f-titleline h2{margin:0;font-size:18px;font-weight:750;letter-spacing:-.03em}
#inventoryPackagingBomWorkspace .ipb-f-titlecopy>p{margin:3px 0 0!important;font-size:10.5px;color:var(--inv-muted)}
#inventoryPackagingBomWorkspace .ipb-f-badge{display:inline-flex;align-items:center;min-height:21px;padding:3px 7px;border-radius:5px;background:var(--inv-primary-soft);color:var(--inv-primary);font-size:9px;font-weight:750;text-transform:capitalize}
#inventoryPackagingBomWorkspace .ipb-f-topactions{display:flex;align-items:center;gap:6px;flex-wrap:wrap;justify-content:flex-end}
#inventoryPackagingBomWorkspace .ibm-button.danger-soft{color:var(--inv-red);border-color:var(--inv-red);background:var(--inv-red-soft)}
#inventoryPackagingBomWorkspace .ibm-button.icon-only{width:34px;padding:0;justify-content:center}
#inventoryPackagingBomWorkspace .ibm-button.compact{min-height:31px;padding:5px 9px}
#inventoryPackagingBomWorkspace .ipb-f-meta{display:grid;grid-template-columns:minmax(240px,1.7fr) 90px 80px 150px minmax(180px,1.1fr);gap:8px;padding:9px 12px;border-top:1px solid var(--inv-border);background:var(--inv-surface-soft)}
#inventoryPackagingBomWorkspace .ipb-f-meta-item{display:flex;flex-direction:column;gap:3px;min-width:0}
#inventoryPackagingBomWorkspace .ipb-f-meta-item>span{font-size:9px;font-weight:700;color:var(--inv-muted);white-space:nowrap}
#inventoryPackagingBomWorkspace .ipb-f-meta input,#inventoryPackagingBomWorkspace .ipb-f-meta select{width:100%;min-width:0;min-height:31px;padding:5px 7px;border:1px solid var(--inv-control-border,var(--inv-border));border-radius:5px;background:var(--inv-bg-soft);color:var(--inv-text);font:inherit;font-size:10.5px;outline:0}
#inventoryPackagingBomWorkspace .ipb-f-meta input:focus,#inventoryPackagingBomWorkspace .ipb-f-meta select:focus{border-color:var(--inv-primary);box-shadow:0 0 0 2px var(--inv-primary-soft)}
#inventoryPackagingBomWorkspace .ipb-f-meta input[readonly],#inventoryPackagingBomWorkspace .ipb-f-meta input[disabled]{color:var(--inv-muted);background:var(--inv-surface)}
#inventoryPackagingBomWorkspace .ipb-f-tabs{display:flex;gap:2px;padding:0 10px;border-top:1px solid var(--inv-border);overflow:auto}
#inventoryPackagingBomWorkspace .ipb-f-tabs button{position:relative;display:inline-flex;align-items:center;gap:6px;min-height:37px;padding:6px 11px;border:0;background:transparent;color:var(--inv-text-soft);font:inherit;font-size:10.5px;font-weight:700;white-space:nowrap;cursor:pointer}
#inventoryPackagingBomWorkspace .ipb-f-tabs button:after{content:"";position:absolute;left:9px;right:9px;bottom:0;height:2px;border-radius:2px;background:transparent}
#inventoryPackagingBomWorkspace .ipb-f-tabs button.is-active{color:var(--inv-primary)}
#inventoryPackagingBomWorkspace .ipb-f-tabs button.is-active:after{background:var(--inv-primary)}
#inventoryPackagingBomWorkspace .ipb-f-tabs svg{width:13px;height:13px}
#inventoryPackagingBomWorkspace .ipb-f-body{min-width:0}
#inventoryPackagingBomWorkspace .ipb-f-panel.is-active{display:block!important}
#inventoryPackagingBomWorkspace .ipb-f-materials-card{overflow:hidden;background:var(--inv-surface);border:1px solid var(--inv-border);border-radius:var(--inv-radius-md,8px)}
#inventoryPackagingBomWorkspace .ipb-f-materials-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 11px;border-bottom:1px solid var(--inv-border)}
#inventoryPackagingBomWorkspace .ipb-f-material-title{display:flex;align-items:center;gap:8px;min-width:190px}
#inventoryPackagingBomWorkspace .ipb-f-section-icon{width:30px;height:30px;border-radius:7px;display:grid;place-items:center;background:var(--inv-primary-soft);color:var(--inv-primary);flex:0 0 auto}
#inventoryPackagingBomWorkspace .ipb-f-section-icon svg{width:15px;height:15px}
#inventoryPackagingBomWorkspace .ipb-f-material-title h3{margin:0;font-size:12.5px;font-weight:750}
#inventoryPackagingBomWorkspace .ipb-f-material-title p{margin:2px 0 0!important;font-size:9.5px;color:var(--inv-muted)}
#inventoryPackagingBomWorkspace .ipb-f-material-actions{display:flex;align-items:center;justify-content:flex-end;gap:6px;flex:1;min-width:0}
#inventoryPackagingBomWorkspace .ipb-f-line-search{position:relative;display:block;min-width:190px;max-width:300px;flex:1}
#inventoryPackagingBomWorkspace .ipb-f-line-search svg{position:absolute;left:9px;top:8px;width:13px;height:13px;color:var(--inv-muted);pointer-events:none}
#inventoryPackagingBomWorkspace .ipb-f-line-search input{width:100%;min-height:31px;padding:5px 8px 5px 29px;border:1px solid var(--inv-control-border,var(--inv-border));border-radius:5px;background:var(--inv-bg-soft);color:var(--inv-text);font:inherit;font-size:10px;outline:0}
#inventoryPackagingBomWorkspace .ipb-f-line-search input:focus{border-color:var(--inv-primary);box-shadow:0 0 0 2px var(--inv-primary-soft)}
#inventoryPackagingBomWorkspace .ipb-f-line-head{display:grid;grid-template-columns:minmax(300px,1fr) 70px 110px 34px;gap:7px;padding:8px 16px 6px;border-bottom:1px solid var(--inv-border);color:var(--inv-muted);font-size:9px;font-weight:700}
#inventoryPackagingBomWorkspace .ipb-f-lines{padding:0 9px 5px!important;gap:0!important}
#inventoryPackagingBomWorkspace .ipb-f-lines .ipb-line{display:grid!important;grid-template-columns:minmax(300px,1fr) 70px 110px 34px!important;gap:7px!important;align-items:center!important;padding:5px 7px!important;border:0!important;border-bottom:1px solid var(--inv-border)!important;border-radius:0!important;background:var(--inv-surface)!important}
#inventoryPackagingBomWorkspace .ipb-f-lines .ipb-line:last-child{border-bottom:0!important}
#inventoryPackagingBomWorkspace .ipb-f-lines .ipb-material-ident strong,#inventoryPackagingBomWorkspace .ipb-f-lines .ipb-material-ident small{display:block}
#inventoryPackagingBomWorkspace .ipb-f-lines .ipb-material-ident strong{font-size:10.5px}
#inventoryPackagingBomWorkspace .ipb-f-lines .ipb-material-ident small{margin-top:2px;color:var(--inv-muted);font-size:9px}
#inventoryPackagingBomWorkspace .ipb-f-lines .ipb-material-uom{text-align:center;font-size:10px}
#inventoryPackagingBomWorkspace .ipb-f-lines .ipb-quantity-label>span{display:none}
#inventoryPackagingBomWorkspace .ipb-f-lines .ipb-quantity-label input{width:100%;min-height:30px;padding:4px 6px;font-size:10px}
#inventoryPackagingBomWorkspace .ipb-f-lines .ipb-remove{width:29px!important;height:30px!important;min-height:30px!important}
#inventoryPackagingBomWorkspace .ipb-f-recipe-summary{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:7px 11px;border-top:1px solid var(--inv-border);color:var(--inv-muted);font-size:9.5px;background:var(--inv-surface-soft)}
#inventoryPackagingBomWorkspace .ipb-f-recipe-summary strong{color:var(--inv-primary)}
#inventoryPackagingBomWorkspace .ipb-f-footer{position:sticky;bottom:0;z-index:6;display:flex;align-items:center;justify-content:space-between;gap:12px;min-height:48px;padding:7px 10px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-md,8px);background:var(--inv-surface);box-shadow:var(--inv-shadow-sm)}
#inventoryPackagingBomWorkspace .ipb-f-actions{display:flex;gap:6px;justify-content:flex-end}
#inventoryPackagingBomWorkspace .ipb-f-feedback{min-width:0;color:var(--inv-muted);font-size:9.5px}
#inventoryPackagingBomWorkspace .ipb-f-history{overflow:hidden;background:var(--inv-surface);border:1px solid var(--inv-border);border-radius:var(--inv-radius-md,8px)}
#inventoryPackagingBomWorkspace .ipb-f-history-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 12px;border-bottom:1px solid var(--inv-border)}
#inventoryPackagingBomWorkspace .ipb-f-history-head strong,#inventoryPackagingBomWorkspace .ipb-f-history-head span{display:block}
#inventoryPackagingBomWorkspace .ipb-f-history-head strong{font-size:12px}
#inventoryPackagingBomWorkspace .ipb-f-history-head span{margin-top:2px;color:var(--inv-muted);font-size:9.5px}
#inventoryPackagingBomWorkspace .ipb-material-picker{margin:8px 9px}
@media(max-width:1180px){#inventoryPackagingBomWorkspace .ipb-f-meta{grid-template-columns:minmax(210px,1.6fr) 90px 80px 150px}.ipb-f-meta-item.name{grid-column:1/-1}.ipb-f-material-actions{flex-wrap:wrap}.ipb-f-line-search{min-width:170px}}
@media(max-width:900px){#inventoryPackagingBomWorkspace .ipb-f-titlebar{align-items:flex-start;flex-direction:column}#inventoryPackagingBomWorkspace .ipb-f-topactions{justify-content:flex-start}.ipb-f-meta{grid-template-columns:1fr 1fr!important}.ipb-f-meta-item.product,.ipb-f-meta-item.name{grid-column:1/-1!important}#inventoryPackagingBomWorkspace .ipb-f-line-head{display:none}#inventoryPackagingBomWorkspace .ipb-f-lines .ipb-line{grid-template-columns:1fr 90px 32px!important}#inventoryPackagingBomWorkspace .ipb-f-lines .ipb-material-ident{grid-column:1/-1}#inventoryPackagingBomWorkspace .ipb-f-lines .ipb-quantity-label>span{display:block!important;margin-bottom:3px}.ipb-f-material-actions{width:100%;justify-content:flex-start!important}.ipb-f-line-search{max-width:none!important}}
@media(max-width:620px){#inventoryPackagingBomWorkspace .ipb-f-meta{grid-template-columns:1fr!important}.ipb-f-meta-item.product,.ipb-f-meta-item.name{grid-column:auto!important}#inventoryPackagingBomWorkspace .ipb-f-materials-toolbar{align-items:flex-start;flex-direction:column}.ipb-f-material-actions{align-items:stretch!important;flex-direction:column}.ipb-f-line-search{width:100%}.ipb-f-material-actions .ibm-button{width:100%}.ipb-f-footer{position:static;align-items:stretch;flex-direction:column}.ipb-f-actions{width:100%;display:flex}.ipb-f-actions .ibm-button{flex:1}}
</style>

<script src="<?= esc(base_url('Inventory_Assets/js/packaging-bom-v1.js') . '?v=20261125-bom-codes') ?>"></script>
