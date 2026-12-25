<?php
/**
 * Simplified Inventory BOM master.
 * Keeps versioning / approval history in the backend while exposing only the
 * recipe fields normal inventory users need.
 * PHP 7.4.33 compatible.
 */
$apiBase = rtrim(site_url('api/v1/inventory/production/boms'), '/');
$ctx = isset($inventory_context) && is_array($inventory_context) ? $inventory_context : array();
$embeddedInItemMasters = (string) (service('request')->getGet('item_masters_embed') ?? '') === '1' || !empty($embedded_in_bom_masters);
$prefillOutputItemId = (int) (service('request')->getGet('output_item_id') ?? 0);
$xlsxSrc = base_url('Inventory_Assets/js/xlsx.full.min.js') . '?v=0.18.5';
$qs = http_build_query(array(
    'user_id' => (int) ($ctx['user_id'] ?? 0),
    'brand_id' => \App\Services\ERP\CanonicalBrandId::grantBrandKey($ctx['brand_id'] ?? ''),
    'branch_id' => \App\Services\ERP\FactorBranchId::normalize($ctx['branch_id'] ?? 0),
    'appuser' => (string) ($ctx['email'] ?? ''),
));
?>
<section class="sbom-page<?= $embeddedInItemMasters ? ' is-embedded' : '' ?>" id="inventoryBomPage" data-api-base="<?= esc($apiBase) ?>" data-api-query="<?= esc($qs) ?>" data-prefill-output-id="<?= (int) $prefillOutputItemId ?>" data-xlsx-src="<?= esc($xlsxSrc) ?>">
    <header class="sbom-hero inv-bom-hero">
        <div>
            <div class="sbom-kicker"><i data-lucide="list-tree"></i> Inventory Masters</div>
            <h1>Bill of Materials</h1>
            <p>Define what is required to make one finished item. Version history and approval records are maintained automatically in the background.</p>
        </div>
        <div class="sbom-actions">
            <button type="button" class="sbom-btn" data-reload><i data-lucide="refresh-cw"></i> Refresh</button>
            <button type="button" class="sbom-btn primary" data-new><i data-lucide="plus"></i> New BOM</button>
        </div>
    </header>

    <div class="sbom-stats sbom-premium-stats">
        <article class="blue"><span class="sbom-stat-icon"><i data-lucide="factory"></i></span><div><span>Manufactured Items</span><strong data-stat-items>0</strong></div><span class="sbom-mini-bars"><i></i><i></i><i></i><i></i><i></i><i></i></span></article>
        <article class="green"><span class="sbom-stat-icon"><i data-lucide="badge-check"></i></span><div><span>BOM Ready</span><strong data-stat-ready>0</strong></div><span class="sbom-mini-bars"><i></i><i></i><i></i><i></i><i></i><i></i></span></article>
        <article class="orange"><span class="sbom-stat-icon"><i data-lucide="triangle-alert"></i></span><div><span>Need BOM</span><strong data-stat-missing>0</strong></div><span class="sbom-mini-bars"><i></i><i></i><i></i><i></i><i></i><i></i></span></article>
        <article class="purple"><span class="sbom-stat-icon"><i data-lucide="gauge"></i></span><div><span>BOM Coverage</span><strong data-stat-coverage>0%</strong></div><span class="sbom-mini-bars"><i></i><i></i><i></i><i></i><i></i><i></i></span></article>
    </div>

    <div class="bom-shortcuts" aria-label="Production BOM workflow shortcuts">
        <button type="button" class="bom-shortcut orange" data-bom-shortcut="missing">
            <span class="bom-shortcut-icon"><i data-lucide="triangle-alert"></i></span>
            <span class="bom-shortcut-copy"><strong>Needs BOM</strong><span><b data-shortcut-missing>0</b> manufactured items need a recipe</span></span>
            <span class="bom-shortcut-arrow"><i data-lucide="arrow-up-right"></i></span>
        </button>
        <button type="button" class="bom-shortcut green" data-bom-shortcut="ready">
            <span class="bom-shortcut-icon"><i data-lucide="badge-check"></i></span>
            <span class="bom-shortcut-copy"><strong>BOM Ready</strong><span><b data-shortcut-ready>0</b> items have an approved recipe</span></span>
            <span class="bom-shortcut-arrow"><i data-lucide="arrow-up-right"></i></span>
        </button>
        <button type="button" class="bom-shortcut blue" data-bom-shortcut="all">
            <span class="bom-shortcut-icon"><i data-lucide="factory"></i></span>
            <span class="bom-shortcut-copy"><strong>Manufactured Items</strong><span><b data-shortcut-total>0</b> items in production scope</span></span>
            <span class="bom-shortcut-arrow"><i data-lucide="arrow-up-right"></i></span>
        </button>
        <button type="button" class="bom-shortcut purple" data-bom-shortcut="ready">
            <span class="bom-shortcut-icon"><i data-lucide="gauge"></i></span>
            <span class="bom-shortcut-copy"><strong>Coverage Health</strong><span><b data-shortcut-coverage>0%</b> of manufactured items are ready</span></span>
            <span class="bom-shortcut-arrow"><i data-lucide="arrow-up-right"></i></span>
        </button>
    </div>

    <nav class="ibm-tabs bom-inner-tabs" aria-label="BOM Masters sections">
        <button type="button" class="ibm-tab" data-bom-tab="production" aria-selected="false" role="tab"><i data-lucide="blocks"></i> Production BOM <span class="bom-tab-count" data-bom-tab-count="production">0</span></button>
        <button type="button" class="ibm-tab" data-bom-tab="packaging" aria-selected="false" role="tab"><i data-lucide="package"></i> Packaging BOM <span class="bom-tab-count" data-bom-tab-count="packaging">0</span></button>
    </nav>

    <section class="sbom-card">
        <div class="sbom-card-head-premium"><div><h2>Production BOM Catalogue</h2><p>Review manufactured items, recipe readiness and component coverage.</p></div><span class="sbom-total-pill" data-count>0 items</span></div>
        <div class="sbom-toolbar">
            <div class="sbom-search"><i data-lucide="search"></i><input type="search" placeholder="Search item, code, SKU or category" data-search></div>
            <select data-filter>
                <option value="">All manufactured items</option>
                <option value="ready">BOM ready</option>
                <option value="missing">Need BOM</option>
            </select>
            <button type="button" class="sbom-btn sbom-clear" data-clear-list><i data-lucide="rotate-ccw"></i> Clear</button>
        </div>
        <div class="sbom-table-wrap">
            <div class="bom-catalog-empty" data-bom-empty>Loading production BOMs...</div>
            <table class="sbom-table" data-bom-table hidden>
                <thead><tr><th>Finished item</th><th>BOM reference</th><th>Category</th><th>Unit</th><th>Components</th><th>Readiness</th><th>Actions</th></tr></thead>
                <tbody data-list></tbody>
            </table>
            <div class="bom-list-footer" data-bom-footer hidden></div>
        </div>
    </section>

    <section class="sbom-layer" data-layer hidden>
        <div class="sbom-optionf-editor" role="region" aria-label="Production BOM editor">
            <header class="sbom-f-head">
                <div class="sbom-f-breadcrumb"><button type="button" data-close aria-label="Back to BOM list"><i data-lucide="arrow-left"></i></button><span>BOM Masters / Production BOM / <strong data-editor-mode>Edit</strong></span></div>
                <div class="sbom-f-titlebar">
                    <div class="sbom-f-titlecopy">
                        <div class="sbom-f-titleline"><h2 data-title>New Production BOM</h2><span class="sbom-f-badge version" data-version-label>Draft</span><span class="sbom-f-badge status" data-status-label>Draft</span></div>
                        <p data-subtitle>Create the production recipe and component requirements.</p>
                    </div>
                    <div class="sbom-f-topactions">
                        <button type="button" class="sbom-btn" data-version-history><i data-lucide="history"></i> Version History</button>
                        <button type="button" class="sbom-btn" data-download hidden><i data-lucide="download"></i> Download</button>
                        <button type="button" class="sbom-btn danger-soft" data-toggle hidden>Deactivate</button>
                        <button type="button" class="sbom-btn icon-only" data-close aria-label="Close"><i data-lucide="x"></i></button>
                    </div>
                </div>

                <div class="sbom-f-meta" aria-label="BOM details">
                    <label class="sbom-f-meta-item finished"><span>Finished item *</span><select data-output><option value="">Select item</option></select></label>
                    <label class="sbom-f-meta-item qty"><span>Output qty *</span><input type="number" min="0.0001" step="0.0001" value="1" data-output-qty></label>
                    <label class="sbom-f-meta-item unit"><span>Unit</span><input type="text" readonly data-output-unit></label>
                    <label class="sbom-f-meta-item code"><span>BOM code</span><input type="text" placeholder="Auto-generated" data-bom-code></label>
                    <label class="sbom-f-meta-item name"><span>BOM name</span><input type="text" placeholder="Uses item name when blank" data-bom-name></label>
                </div>

                <nav class="sbom-f-tabs" aria-label="Production BOM editor sections">
                    <button type="button" class="is-active" data-editor-tab="components"><i data-lucide="boxes"></i> Components <span data-component-tab-count>0</span></button>
                    <button type="button" data-editor-tab="costing"><i data-lucide="calculator"></i> Costing <small>Optional</small></button>
                    <button type="button" data-editor-tab="notes"><i data-lucide="paperclip"></i> Notes &amp; Attachments</button>
                </nav>
            </header>

            <div class="sbom-f-history" data-version-panel hidden>
                <div class="sbom-f-history-head"><div><strong>Version History</strong><span>Previous BOM versions are retained automatically.</span></div><button type="button" class="sbom-icon" data-version-history-close><i data-lucide="x"></i></button></div>
                <div class="sbom-f-history-list" data-version-list><div class="sbom-empty">No saved versions yet.</div></div>
            </div>

            <div class="sbom-f-body">
                <section class="sbom-f-panel is-active" data-editor-panel="components">
                    <div class="sbom-f-components-card" data-components-section>
                        <div class="sbom-f-components-toolbar">
                            <div class="sbom-f-component-title"><div class="sbom-f-section-icon"><i data-lucide="boxes"></i></div><div><h3>Components <span class="muted" data-components-heading-count>(0)</span></h3><p>Manage raw materials and quantities for this BOM.</p></div></div>
                            <div class="sbom-f-component-actions">
                                <label class="sbom-f-line-search"><i data-lucide="search"></i><input type="search" data-line-search placeholder="Search component or item..."></label>
                                <button type="button" class="sbom-btn compact" data-add-component><i data-lucide="plus"></i> Blank row</button>
                                <button type="button" class="sbom-btn compact primary" data-open-component-picker><i data-lucide="plus"></i> Add Component</button>
                            </div>
                        </div>

                        <div class="sbom-picker" data-component-picker hidden>
                            <div class="sbom-picker-head"><div><strong>Select components</strong><small>Choose one or more existing Item Masters records.</small></div><button type="button" class="sbom-icon" data-close-component-picker><i data-lucide="x"></i></button></div>
                            <label class="sbom-picker-search"><i data-lucide="search"></i><input type="search" data-component-search placeholder="Search by item name, code or SKU"></label>
                            <div class="sbom-picker-items" data-component-options></div>
                            <div class="sbom-picker-foot"><span data-component-picker-count>0 selected</span><button type="button" class="sbom-btn" data-close-component-picker>Cancel</button><button type="button" class="sbom-btn primary" data-add-selected-components>Add selected</button></div>
                        </div>

                        <div class="sbom-components sbom-f-components" data-components></div>
                        <div class="sbom-f-recipe-summary"><span><strong data-sbom-total-lines>0</strong> components</span><span>Stock is not moved when a BOM is saved.</span></div>
                    </div>
                </section>

                <section class="sbom-f-panel" data-editor-panel="costing" hidden>
                    <div class="sbom-f-secondary-card"><div class="sbom-f-secondary-head"><div><h3>Costing <span class="muted">Optional</span></h3><p>Read-only estimate from the current BOM version when cost data is available.</p></div></div><div class="sbom-f-placeholder"><i data-lucide="calculator"></i><div><strong>Estimated material cost</strong><span data-cost-estimate>Not available for this draft</span></div></div></div>
                </section>

                <section class="sbom-f-panel" data-editor-panel="notes" hidden>
                    <div class="sbom-f-secondary-card"><div class="sbom-f-secondary-head"><div><h3>Notes &amp; Attachments</h3><p>No unsupported attachment data will be stored by this UI.</p></div></div><div class="sbom-f-placeholder"><i data-lucide="paperclip"></i><div><strong>No attachment workflow configured</strong><span>Existing recipe, versioning and approval behavior remains unchanged.</span></div></div></div>
                </section>
            </div>

            <footer class="sbom-f-footer">
                <div class="sbom-foot-note"><i data-lucide="shield-check"></i><span>Version history is retained automatically when required.</span></div>
                <div class="sbom-actions">
                    <button type="button" class="sbom-btn" data-close>Cancel</button>
                    <button type="button" class="sbom-btn" data-save-draft><i data-lucide="save"></i> Save as Draft</button>
                    <button type="button" class="sbom-btn primary" data-save><i data-lucide="check"></i> Save &amp; Activate</button>
                </div>
            </footer>
        </div>
    </section>

    <div class="sbom-toast" data-toast></div>
</section>

<style>
#inventoryBomPage,#inventoryBomPage *{box-sizing:border-box}
#inventoryBomPage{font-family:var(--inv-font);color:var(--inv-text);display:flex;flex-direction:column;gap:12px;min-width:0}
#inventoryBomPage.is-embedded{gap:10px}
#inventoryBomPage.is-embedded>.sbom-hero{display:none!important}
#inventoryBomPage .sbom-hero{display:flex;align-items:flex-start;justify-content:space-between;gap:18px;padding:18px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface);box-shadow:var(--inv-shadow-sm)}
#inventoryBomPage h1,#inventoryBomPage h2,#inventoryBomPage h3,#inventoryBomPage p{margin:0}
#inventoryBomPage h1{font-size:22px;font-weight:650;letter-spacing:-.02em}
#inventoryBomPage .sbom-hero p{margin-top:6px;max-width:760px;color:var(--inv-muted);font-size:13px;line-height:1.5}
#inventoryBomPage .sbom-kicker{display:inline-flex;align-items:center;gap:6px;margin-bottom:7px;color:var(--inv-primary);font-size:11px;font-weight:650;text-transform:uppercase;letter-spacing:.04em}
#inventoryBomPage .sbom-kicker svg{width:14px;height:14px}
#inventoryBomPage .sbom-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
#inventoryBomPage .sbom-btn{min-height:36px;padding:7px 11px;border:1px solid var(--inv-control-border);border-radius:var(--inv-radius-sm);background:var(--inv-surface);color:var(--inv-text);font:inherit;font-size:12px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:6px}
#inventoryBomPage .sbom-btn:hover{border-color:var(--inv-primary);background:var(--inv-primary-soft)}
#inventoryBomPage .sbom-btn.primary{background:var(--inv-primary);border-color:var(--inv-primary);color:#fff}
#inventoryBomPage .sbom-btn.danger{color:var(--inv-red);border-color:color-mix(in srgb,var(--inv-red) 32%,var(--inv-border))}
#inventoryBomPage .sbom-btn.compact{min-height:32px;padding:5px 9px}
#inventoryBomPage .sbom-btn:disabled{opacity:.5;cursor:not-allowed}
#inventoryBomPage .sbom-btn svg{width:14px;height:14px}
#inventoryBomPage .sbom-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
#inventoryBomPage .sbom-stats article{padding:12px 14px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface);box-shadow:var(--inv-shadow-sm)}
#inventoryBomPage .sbom-stats article>div>span{display:block;color:var(--inv-muted);font-size:11px;font-weight:600}
#inventoryBomPage .sbom-stats strong{display:block;margin-top:5px;font-size:20px;font-weight:650}
#inventoryBomPage .sbom-card{min-width:0;border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface);box-shadow:var(--inv-shadow-sm);overflow:hidden}
#inventoryBomPage .sbom-toolbar{display:grid;grid-template-columns:minmax(220px,1fr) minmax(170px,240px) auto;gap:8px;align-items:center;padding:10px 12px;border-bottom:1px solid var(--inv-border)}
#inventoryBomPage .sbom-toolbar input,#inventoryBomPage .sbom-toolbar select,#inventoryBomPage .sbom-grid input,#inventoryBomPage .sbom-grid select,#inventoryBomPage .sbom-component-row input,#inventoryBomPage .sbom-component-row select{width:100%;min-height:36px;padding:7px 9px;border:1px solid var(--inv-control-border);border-radius:var(--inv-radius-sm);background:var(--inv-bg-soft);color:var(--inv-text);font:inherit;font-size:12px}
#inventoryBomPage input:focus,#inventoryBomPage select:focus{outline:2px solid var(--inv-primary-soft);border-color:var(--inv-primary)}
#inventoryBomPage .sbom-search{position:relative}.sbom-search svg{position:absolute;left:10px;top:50%;transform:translateY(-50%);width:14px;height:14px;color:var(--inv-muted)}
#inventoryBomPage .sbom-search input{padding-left:32px}
#inventoryBomPage .sbom-count{justify-self:end;color:var(--inv-muted);font-size:11px;font-weight:600}
#inventoryBomPage .sbom-table-wrap{max-height:clamp(500px,calc(100dvh - 330px),760px);overflow:auto}
#inventoryBomPage .sbom-table{width:100%;border-collapse:collapse;min-width:760px}
#inventoryBomPage .sbom-table th{position:sticky;top:0;z-index:2;padding:10px 12px;border-bottom:1px solid var(--inv-border);background:var(--inv-bg-soft);color:var(--inv-muted);font-size:10.5px;text-align:left}
#inventoryBomPage .sbom-table td{padding:11px 12px;border-bottom:1px solid var(--inv-border);font-size:12px;vertical-align:middle}
#inventoryBomPage .sbom-table tbody tr{cursor:pointer}.sbom-table tbody tr:hover{background:var(--inv-surface-soft)}
#inventoryBomPage .sbom-item strong{display:block;font-size:12.5px}.sbom-item small{display:block;margin-top:3px;color:var(--inv-muted);font-size:10.5px}
#inventoryBomPage .sbom-status{display:inline-flex;min-height:22px;align-items:center;padding:3px 7px;border-radius:999px;font-size:10.5px;font-weight:650;background:var(--inv-emerald-soft);color:var(--inv-emerald)}
#inventoryBomPage .sbom-status.missing{background:var(--inv-amber-soft);color:var(--inv-amber)}
#inventoryBomPage .sbom-empty{padding:28px!important;text-align:center;color:var(--inv-muted)}
#inventoryBomPage .sbom-open{width:32px;height:32px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);background:var(--inv-surface);color:var(--inv-primary);display:grid;place-items:center;cursor:pointer}.sbom-open svg{width:14px;height:14px}
#inventoryBomPage .sbom-layer{position:fixed;inset:0;z-index:10050;display:none;width:100vw;height:100dvh;max-width:none;max-height:none;margin:0;padding:0;border:0;background:transparent;color:inherit;overflow:hidden}#inventoryBomPage .sbom-layer[open],#inventoryBomPage .sbom-layer.open{display:block}
#inventoryBomPage .sbom-backdrop{position:absolute;inset:0;width:100%;height:100%;border:0;background:rgba(15,23,42,.46);backdrop-filter:blur(2px)}
#inventoryBomPage .sbom-drawer{position:absolute;right:0;top:0;bottom:0;width:min(620px,calc(100vw - 18px));display:flex;flex-direction:column;background:var(--inv-surface);border-left:1px solid var(--inv-border);box-shadow:var(--inv-shadow-md)}
#inventoryBomPage .sbom-drawer-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:14px 16px;border-bottom:1px solid var(--inv-border)}
#inventoryBomPage .sbom-drawer-head h2{font-size:17px;font-weight:650}.sbom-drawer-head p{margin-top:4px!important;color:var(--inv-muted);font-size:11.5px}
#inventoryBomPage .sbom-icon{width:34px;height:34px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);background:var(--inv-surface);color:var(--inv-text-soft);display:grid;place-items:center;cursor:pointer}.sbom-icon svg{width:15px;height:15px}
#inventoryBomPage .sbom-drawer-body{flex:1 1 auto;min-height:0;overflow:auto;padding:14px;display:flex;flex-direction:column;gap:12px}
#inventoryBomPage .sbom-section,#inventoryBomPage .sbom-more{border:1px solid var(--inv-border);border-radius:var(--inv-radius-md);background:var(--inv-surface);overflow:hidden}
#inventoryBomPage .sbom-section>h3,#inventoryBomPage .sbom-section-head{padding:10px 12px;border-bottom:1px solid var(--inv-border);background:var(--inv-surface-soft)}
#inventoryBomPage .sbom-section>h3{font-size:12.5px;font-weight:650}
#inventoryBomPage .sbom-section-head{display:flex;align-items:flex-start;justify-content:space-between;gap:10px}.sbom-section-head h3{font-size:12.5px}.sbom-section-head p{margin-top:3px!important;color:var(--inv-muted);font-size:10.5px;line-height:1.4}
#inventoryBomPage .sbom-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;padding:12px}.sbom-grid label{display:flex;flex-direction:column;gap:5px}.sbom-grid label.full{grid-column:1/-1}.sbom-grid label>span,.sbom-component-row label>span{color:var(--inv-muted);font-size:10.5px;font-weight:600}
#inventoryBomPage .sbom-components{display:flex;flex-direction:column;gap:7px;padding:10px 12px}
#inventoryBomPage .sbom-component-head{display:grid;grid-template-columns:minmax(0,1fr) 64px 86px 82px 34px;gap:6px;align-items:center;padding:0 9px 2px;color:var(--inv-muted);font-size:10px;font-weight:600}
#inventoryBomPage .sbom-component-row{display:grid;grid-template-columns:minmax(0,1fr) 64px 86px 82px 34px;gap:6px;align-items:end;padding:9px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);background:var(--inv-bg-soft);min-width:0;box-sizing:border-box}
#inventoryBomPage .sbom-component-row>*{min-width:0}
#inventoryBomPage .sbom-component-row label{display:flex;flex-direction:column;gap:5px;min-width:0}#inventoryBomPage .sbom-component-row .unit-cell input{background:var(--inv-surface-soft);color:var(--inv-text-soft);text-align:center;padding-left:6px;padding-right:6px}
#inventoryBomPage .sbom-component-row select,#inventoryBomPage .sbom-component-row input{min-width:0;max-width:100%;box-sizing:border-box}
#inventoryBomPage .sbom-remove{width:32px;height:36px;box-sizing:border-box;border:1px solid var(--inv-border);border-radius:var(--inv-radius-sm);background:var(--inv-surface);color:var(--inv-red);display:grid;place-items:center;justify-self:end;align-self:end;cursor:pointer}.sbom-remove svg{width:14px;height:14px}
#inventoryBomPage .sbom-components-empty{padding:22px 12px;text-align:center;color:var(--inv-muted);font-size:11.5px;border:1px dashed var(--inv-border);border-radius:var(--inv-radius-sm)}
#inventoryBomPage .sbom-more summary{padding:10px 12px;cursor:pointer;color:var(--inv-text-soft);font-size:11.5px;font-weight:600;background:var(--inv-surface-soft)}
#inventoryBomPage .sbom-more .more-grid{border-top:1px solid var(--inv-border)}
#inventoryBomPage .sbom-drawer-foot{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 14px;border-top:1px solid var(--inv-border);background:var(--inv-surface)}
#inventoryBomPage .sbom-foot-note{display:flex;align-items:flex-start;gap:6px;max-width:290px;color:var(--inv-muted);font-size:10.5px;line-height:1.4}.sbom-foot-note svg{width:14px;height:14px;flex:0 0 auto;color:var(--inv-primary)}
#inventoryBomPage .sbom-toast{position:fixed;right:18px;bottom:18px;z-index:2500;min-width:220px;max-width:380px;padding:10px 12px;border:1px solid var(--inv-emerald);border-radius:var(--inv-radius-md);background:var(--inv-emerald-soft);box-shadow:var(--inv-shadow-md);font-size:12px;transform:translateY(140%);opacity:0;transition:.18s}.sbom-toast.show{transform:none!important;opacity:1!important}.sbom-toast.error{border-color:var(--inv-red)!important;background:var(--inv-red-soft)!important}
body.sbom-open{overflow:hidden!important}
@media(max-width:760px){#inventoryBomPage .sbom-stats{grid-template-columns:1fr 1fr}#inventoryBomPage .sbom-toolbar{grid-template-columns:1fr}.sbom-count{justify-self:start!important}#inventoryBomPage .sbom-component-head{display:none}#inventoryBomPage .sbom-component-row{grid-template-columns:1fr 88px}.sbom-component-row label.component{grid-column:1/-1}.sbom-component-row .unit-cell{grid-column:1/2}.sbom-remove{align-self:end}#inventoryBomPage .sbom-drawer-foot{align-items:stretch;flex-direction:column}.sbom-foot-note{max-width:none!important}.sbom-actions{width:100%}.sbom-actions .sbom-btn{flex:1}}

/* Refined full-page editor (keeps the approved Production BOM workflow). */
#inventoryBomPage.sbom-editing>.sbom-hero,#inventoryBomPage.sbom-editing>.sbom-stats,#inventoryBomPage.sbom-editing>.sbom-card{display:none!important}
#inventoryBomPage .sbom-layer{position:relative!important;inset:auto!important;display:none;width:100%;max-width:none;height:auto;max-height:none;margin:0;overflow:visible;background:transparent;z-index:auto}
#inventoryBomPage .sbom-layer.open:not([hidden]){display:block}
#inventoryBomPage .sbom-drawer{position:static!important;inset:auto;width:100%;max-width:100%;border:0;box-shadow:none;background:transparent;display:flex;gap:12px}
#inventoryBomPage .sbom-drawer-head{border:1px solid var(--inv-border);border-radius:var(--inv-radius-md,8px);background:var(--inv-surface);padding:16px 18px;align-items:center}
#inventoryBomPage .sbom-drawer-head h2{font-size:19px;letter-spacing:-.025em}
#inventoryBomPage .sbom-drawer-body{overflow:visible;display:flex;flex-direction:column;gap:12px;padding:0}
#inventoryBomPage .sbom-section,#inventoryBomPage .sbom-more{background:var(--inv-surface)}
#inventoryBomPage .sbom-section>h3,#inventoryBomPage .sbom-section-head{padding:13px 17px}
#inventoryBomPage .sbom-grid{grid-template-columns:minmax(0,2fr) minmax(135px,.7fr) minmax(130px,.7fr);padding:15px 17px}
#inventoryBomPage .sbom-grid label.full{grid-column:auto}
#inventoryBomPage .sbom-grid.more-grid{grid-template-columns:1fr 1fr}
#inventoryBomPage .sbom-component-actions{display:flex;flex-wrap:wrap;gap:8px}
#inventoryBomPage .sbom-components{gap:0;padding:0 15px 10px}
#inventoryBomPage .sbom-component-head{grid-template-columns:minmax(220px,1fr) 95px 125px 115px 38px;gap:12px;padding:12px 12px 8px;border-bottom:1px solid var(--inv-border)}
#inventoryBomPage .sbom-component-row{grid-template-columns:minmax(220px,1fr) 95px 125px 115px 38px;gap:12px;align-items:center;border:0;border-bottom:1px solid var(--inv-border);border-radius:0;background:var(--inv-surface);padding:9px 12px}
#inventoryBomPage .sbom-component-row label>span{display:none}
#inventoryBomPage .sbom-component-row label{gap:0}
#inventoryBomPage .sbom-remove{align-self:center}
#inventoryBomPage .sbom-drawer-foot{position:sticky;bottom:0;z-index:4;border:1px solid var(--inv-border);border-radius:var(--inv-radius-md,8px);padding:12px 16px;box-shadow:var(--inv-shadow-sm)}
#inventoryBomPage .sbom-foot-note{max-width:360px}
#inventoryBomPage .sbom-recipe-summary{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:10px 18px;border-top:1px solid var(--inv-border);font-size:11px;color:var(--inv-muted)}
#inventoryBomPage .sbom-recipe-summary strong{color:var(--inv-primary)}
#inventoryBomPage .sbom-picker{margin:12px 15px;border:1px solid var(--inv-primary);border-radius:var(--inv-radius-md,8px);overflow:hidden;background:var(--inv-surface);box-shadow:var(--inv-shadow-sm)}
#inventoryBomPage .sbom-picker[hidden]{display:none!important}
#inventoryBomPage .sbom-picker-head,#inventoryBomPage .sbom-picker-foot{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;background:var(--inv-surface-soft)}
#inventoryBomPage .sbom-picker-head strong{display:block;font-size:13px}
#inventoryBomPage .sbom-picker-head small{display:block;margin-top:4px;color:var(--inv-muted)}
#inventoryBomPage .sbom-picker-foot{border-top:1px solid var(--inv-border)}
#inventoryBomPage .sbom-picker-search{display:block;position:relative;margin:12px 14px}
#inventoryBomPage .sbom-picker-search svg{position:absolute;top:10px;left:10px;width:15px;height:15px;color:var(--inv-muted)}
#inventoryBomPage .sbom-picker-search input{width:100%;min-height:38px;padding:8px 10px 8px 35px;border:1px solid var(--inv-control-border,var(--inv-border));border-radius:6px;background:var(--inv-bg-soft);color:var(--inv-text);font:inherit;font-size:12px}
#inventoryBomPage .sbom-picker-items{overflow-y:auto;max-height:260px;padding:0 14px 12px;display:grid;gap:3px}
#inventoryBomPage .sbom-picker-item{display:flex;align-items:center;gap:10px;padding:9px;border-radius:6px;cursor:pointer;font-size:12px}
#inventoryBomPage .sbom-picker-item:hover{background:var(--inv-surface-soft)}
#inventoryBomPage .sbom-picker-item input{width:16px;height:16px;flex:0 0 auto;accent-color:var(--inv-primary)}
#inventoryBomPage .sbom-picker-item strong{display:block;font-size:12px}
#inventoryBomPage .sbom-picker-item small{display:block;color:var(--inv-muted);margin-top:2px}
#inventoryBomPage .sbom-picker-empty{padding:20px;text-align:center;color:var(--inv-muted);font-size:12px}
@media(max-width:920px){#inventoryBomPage .sbom-component-head{display:none}#inventoryBomPage .sbom-component-row{grid-template-columns:1fr 100px 100px 38px}#inventoryBomPage .sbom-component-row label.component{grid-column:1/-1}#inventoryBomPage .sbom-component-row label>span{display:block;margin-bottom:5px}}
@media(max-width:680px){#inventoryBomPage .sbom-grid{grid-template-columns:1fr 1fr}#inventoryBomPage .sbom-grid label.full{grid-column:1/-1}#inventoryBomPage .sbom-component-row{grid-template-columns:1fr 1fr 36px}#inventoryBomPage .sbom-component-row label.component{grid-column:1/-1}#inventoryBomPage .sbom-component-row .unit-cell{grid-column:1/2}#inventoryBomPage .sbom-drawer-head{flex-wrap:wrap}#inventoryBomPage .sbom-drawer-foot{position:static}#inventoryBomPage .sbom-foot-note{max-width:none}}

/* Option 4 — full-page production BOM editor */
#inventoryBomPage.sbom-editing>.sbom-hero,#inventoryBomPage.sbom-editing>.sbom-stats,#inventoryBomPage.sbom-editing>.sbom-card{display:none!important}
#inventoryBomPage .sbom-layer{position:static;inset:auto;background:transparent;z-index:auto}
#inventoryBomPage .sbom-option4-editor{display:flex;flex-direction:column;gap:12px;min-width:0}
#inventoryBomPage .sbom-o4-head{border:1px solid var(--inv-border);border-radius:var(--inv-radius-md,8px);background:var(--inv-surface);overflow:hidden}
#inventoryBomPage .sbom-o4-breadcrumb{display:flex;align-items:center;gap:8px;padding:11px 16px 0;color:var(--inv-muted);font-size:10.5px}
#inventoryBomPage .sbom-o4-breadcrumb button{width:28px;height:28px;border:0;background:transparent;color:var(--inv-text);display:grid;place-items:center;cursor:pointer;border-radius:5px}
#inventoryBomPage .sbom-o4-breadcrumb button:hover{background:var(--inv-surface-soft)}
#inventoryBomPage .sbom-o4-breadcrumb svg{width:14px;height:14px}
#inventoryBomPage .sbom-o4-titlebar{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;padding:8px 16px 14px}
#inventoryBomPage .sbom-o4-titlecopy{min-width:0;flex:1}.sbom-o4-titleline{display:flex;align-items:center;gap:7px;flex-wrap:wrap}
#inventoryBomPage .sbom-o4-titleline h2{font-size:21px;font-weight:700;letter-spacing:-.03em}
#inventoryBomPage .sbom-o4-titlecopy>p{margin-top:4px!important;color:var(--inv-muted);font-size:11.5px}
#inventoryBomPage .sbom-o4-badge{display:inline-flex;align-items:center;min-height:22px;padding:3px 7px;border-radius:5px;font-size:9.5px;font-weight:700;text-transform:capitalize;background:var(--inv-primary-soft);color:var(--inv-primary)}
#inventoryBomPage .sbom-o4-badge.status.active,#inventoryBomPage .sbom-o4-badge.status.approved{background:var(--inv-emerald-soft);color:var(--inv-emerald)}
#inventoryBomPage .sbom-o4-badge.status.inactive{background:var(--inv-slate-soft);color:var(--inv-slate)}
#inventoryBomPage .sbom-o4-badge.status.under_review{background:var(--inv-amber-soft);color:var(--inv-amber)}
#inventoryBomPage .sbom-o4-topactions{display:flex;align-items:center;justify-content:flex-end;gap:7px;flex-wrap:wrap}
#inventoryBomPage .sbom-o4-tabs{display:flex;gap:4px;padding:0 14px;border-top:1px solid var(--inv-border);overflow:auto}
#inventoryBomPage .sbom-o4-tabs button{position:relative;min-height:43px;padding:8px 13px;border:0;background:transparent;color:var(--inv-text-soft);font:inherit;font-size:11px;font-weight:650;display:inline-flex;align-items:center;gap:6px;white-space:nowrap;cursor:pointer}
#inventoryBomPage .sbom-o4-tabs button:after{content:"";position:absolute;left:10px;right:10px;bottom:0;height:2px;background:transparent;border-radius:2px}
#inventoryBomPage .sbom-o4-tabs button.is-active{color:var(--inv-primary)}#inventoryBomPage .sbom-o4-tabs button.is-active:after{background:var(--inv-primary)}
#inventoryBomPage .sbom-o4-tabs svg{width:14px;height:14px}#inventoryBomPage .sbom-o4-tabs small{font-size:9px;color:var(--inv-muted);font-weight:500}
#inventoryBomPage .sbom-o4-body{min-width:0}.sbom-o4-panel.is-active{display:grid!important;grid-template-columns:minmax(0,1fr) 230px;gap:12px;align-items:start}
#inventoryBomPage .sbom-o4-panel[data-editor-panel="components"].is-active,#inventoryBomPage .sbom-o4-panel[data-editor-panel="costing"].is-active,#inventoryBomPage .sbom-o4-panel[data-editor-panel="notes"].is-active{grid-template-columns:1fr}
#inventoryBomPage .sbom-o4-card,#inventoryBomPage .sbom-o4-summary{background:var(--inv-surface);border:1px solid var(--inv-border);border-radius:var(--inv-radius-md,8px);overflow:hidden}
#inventoryBomPage .sbom-o4-card-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:13px 15px;border-bottom:1px solid var(--inv-border)}
#inventoryBomPage .sbom-o4-card-head h3,#inventoryBomPage .sbom-o4-summary h3{font-size:14px;font-weight:700}#inventoryBomPage .sbom-o4-card-head p{margin-top:3px!important;color:var(--inv-muted);font-size:10.5px}
#inventoryBomPage .sbom-o4-card-head .muted{color:var(--inv-muted);font-weight:500}
#inventoryBomPage .sbom-o4-details-grid{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(150px,.7fr);gap:12px 14px;padding:15px}
#inventoryBomPage .sbom-o4-details-grid label{display:flex;flex-direction:column;gap:5px;font-size:10.5px;font-weight:650;color:var(--inv-text-soft)}#inventoryBomPage .sbom-o4-details-grid label.wide{min-width:0}
#inventoryBomPage .sbom-o4-summary h3{padding:13px 14px;border-bottom:1px solid var(--inv-border)}#inventoryBomPage .sbom-o4-summary dl{margin:0;padding:4px 14px 10px}#inventoryBomPage .sbom-o4-summary dl div{display:flex;justify-content:space-between;gap:10px;padding:9px 0;border-bottom:1px solid var(--inv-border)}#inventoryBomPage .sbom-o4-summary dl div:last-child{border-bottom:0}#inventoryBomPage .sbom-o4-summary dt{font-size:10.5px;color:var(--inv-muted)}#inventoryBomPage .sbom-o4-summary dd{margin:0;font-size:11px;font-weight:700;text-align:right}
#inventoryBomPage .sbom-o4-card.full{width:100%}
#inventoryBomPage .sbom-o4-card .sbom-components{padding:0 15px 10px}
#inventoryBomPage .sbom-o4-card .sbom-component-head{grid-template-columns:minmax(260px,1fr) 90px 125px 110px 36px;padding:10px 10px 8px}
#inventoryBomPage .sbom-o4-card .sbom-component-row{grid-template-columns:minmax(260px,1fr) 90px 125px 110px 36px;padding:8px 10px}
#inventoryBomPage .sbom-o4-placeholder{min-height:190px;display:flex;align-items:center;justify-content:center;gap:12px;padding:30px;color:var(--inv-muted);text-align:left}#inventoryBomPage .sbom-o4-placeholder svg{width:30px;height:30px;color:var(--inv-primary)}#inventoryBomPage .sbom-o4-placeholder strong,#inventoryBomPage .sbom-o4-placeholder span{display:block}#inventoryBomPage .sbom-o4-placeholder strong{color:var(--inv-text);font-size:13px}#inventoryBomPage .sbom-o4-placeholder span{margin-top:4px;font-size:11px}
#inventoryBomPage .sbom-o4-footer{position:sticky;bottom:0;z-index:5;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px 14px;background:var(--inv-surface);border:1px solid var(--inv-border);border-radius:var(--inv-radius-md,8px);box-shadow:var(--inv-shadow-sm)}
#inventoryBomPage .sbom-o4-history{background:var(--inv-surface);border:1px solid var(--inv-border);border-radius:var(--inv-radius-md,8px);overflow:hidden}.sbom-o4-history-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border-bottom:1px solid var(--inv-border)}.sbom-o4-history-head strong,.sbom-o4-history-head span{display:block}.sbom-o4-history-head strong{font-size:13px}.sbom-o4-history-head span{margin-top:3px;color:var(--inv-muted);font-size:10.5px}.sbom-o4-history-list{padding:4px 14px 10px}.sbom-o4-version-row{display:grid;grid-template-columns:80px 110px minmax(0,1fr) 150px;gap:10px;align-items:center;padding:9px 4px;border-bottom:1px solid var(--inv-border);font-size:10.5px}.sbom-o4-version-row:last-child{border-bottom:0}.sbom-o4-version-row strong{font-size:11px}.sbom-o4-version-row span{color:var(--inv-muted)}
@media(max-width:900px){#inventoryBomPage .sbom-o4-panel.is-active{grid-template-columns:1fr}#inventoryBomPage .sbom-o4-summary{order:-1}#inventoryBomPage .sbom-o4-titlebar{flex-direction:column}#inventoryBomPage .sbom-o4-topactions{justify-content:flex-start}#inventoryBomPage .sbom-o4-card .sbom-component-head{display:none}#inventoryBomPage .sbom-o4-card .sbom-component-row{grid-template-columns:1fr 100px 100px 36px}#inventoryBomPage .sbom-o4-card .sbom-component-row label.component{grid-column:1/-1}.sbom-o4-version-row{grid-template-columns:70px 90px 1fr}.sbom-o4-version-row span:last-child{display:none}}
@media(max-width:640px){#inventoryBomPage .sbom-o4-details-grid{grid-template-columns:1fr}#inventoryBomPage .sbom-o4-tabs{padding:0 6px}#inventoryBomPage .sbom-o4-footer{position:static;align-items:stretch;flex-direction:column}#inventoryBomPage .sbom-o4-footer .sbom-actions{width:100%}#inventoryBomPage .sbom-o4-footer .sbom-btn{flex:1}}


/* Compact side-by-side editor refinement */
#inventoryBomPage .sbom-option4-editor{gap:9px}
#inventoryBomPage .sbom-o4-breadcrumb{padding:8px 12px 0}
#inventoryBomPage .sbom-o4-titlebar{padding:6px 12px 10px;align-items:center}
#inventoryBomPage .sbom-o4-titleline h2{font-size:19px}
#inventoryBomPage .sbom-o4-tabs{padding:0 10px}
#inventoryBomPage .sbom-o4-tabs button{min-height:39px;padding:7px 11px}
#inventoryBomPage .sbom-o4-panel.is-active{display:block!important}
#inventoryBomPage .sbom-o4-main-grid{display:grid;grid-template-columns:minmax(280px,.86fr) minmax(500px,1.72fr) 205px;gap:10px;align-items:start;min-width:0}
#inventoryBomPage .sbom-o4-main-grid>*{min-width:0}
#inventoryBomPage .sbom-o4-card-head{padding:10px 12px}
#inventoryBomPage .sbom-o4-card-head h3,#inventoryBomPage .sbom-o4-summary h3{font-size:13px}
#inventoryBomPage .sbom-o4-card-head p{font-size:10px}
#inventoryBomPage .sbom-o4-details-grid{grid-template-columns:1fr 1fr;gap:9px 10px;padding:11px 12px}
#inventoryBomPage .sbom-o4-details-grid label.wide{grid-column:1/-1}
#inventoryBomPage .sbom-o4-details-grid input,#inventoryBomPage .sbom-o4-details-grid select{min-height:34px;padding:6px 8px;font-size:11px}
#inventoryBomPage .sbom-o4-components-card .sbom-components{padding:0 10px 6px}
#inventoryBomPage .sbom-o4-components-card .sbom-component-head{grid-template-columns:minmax(190px,1fr) 58px 78px 76px 30px;gap:6px;padding:8px 6px 6px;font-size:9.5px}
#inventoryBomPage .sbom-o4-components-card .sbom-component-row{grid-template-columns:minmax(190px,1fr) 58px 78px 76px 30px;gap:6px;padding:6px;border-bottom:1px solid var(--inv-border)}
#inventoryBomPage .sbom-o4-components-card .sbom-component-row input,#inventoryBomPage .sbom-o4-components-card .sbom-component-row select{min-height:32px;padding:5px 6px;font-size:10.5px}
#inventoryBomPage .sbom-o4-components-card .sbom-remove{width:30px;height:32px;min-height:32px}
#inventoryBomPage .sbom-recipe-summary{padding:7px 10px;font-size:10px}
#inventoryBomPage .sbom-o4-summary h3{padding:10px 11px}
#inventoryBomPage .sbom-o4-summary dl{padding:2px 11px 6px}
#inventoryBomPage .sbom-o4-summary dl div{padding:7px 0}
#inventoryBomPage .sbom-o4-summary dt{font-size:10px}
#inventoryBomPage .sbom-o4-summary dd{font-size:10.5px}
#inventoryBomPage .sbom-o4-footer{padding:8px 10px;min-height:52px}
#inventoryBomPage .sbom-o4-footer .sbom-btn{min-height:34px}
@media(max-width:1180px){
  #inventoryBomPage .sbom-o4-main-grid{grid-template-columns:minmax(270px,.9fr) minmax(430px,1.5fr)}
  #inventoryBomPage .sbom-o4-main-grid>.sbom-o4-summary{grid-column:1/-1;display:grid;grid-template-columns:160px 1fr;align-items:stretch}
  #inventoryBomPage .sbom-o4-main-grid>.sbom-o4-summary h3{border-bottom:0;border-right:1px solid var(--inv-border);display:flex;align-items:center}
  #inventoryBomPage .sbom-o4-main-grid>.sbom-o4-summary dl{display:grid;grid-template-columns:repeat(4,1fr);padding:0 10px}
  #inventoryBomPage .sbom-o4-main-grid>.sbom-o4-summary dl div{border-bottom:0;border-right:1px solid var(--inv-border);padding:10px}
  #inventoryBomPage .sbom-o4-main-grid>.sbom-o4-summary dl div:last-child{border-right:0}
}
@media(max-width:900px){
  #inventoryBomPage .sbom-o4-main-grid{grid-template-columns:1fr}
  #inventoryBomPage .sbom-o4-main-grid>.sbom-o4-summary{grid-column:auto;display:block;order:3}
  #inventoryBomPage .sbom-o4-main-grid>.sbom-o4-summary h3{border-right:0;border-bottom:1px solid var(--inv-border);display:block}
  #inventoryBomPage .sbom-o4-main-grid>.sbom-o4-summary dl{display:block;padding:2px 11px 6px}
  #inventoryBomPage .sbom-o4-main-grid>.sbom-o4-summary dl div{border-right:0;border-bottom:1px solid var(--inv-border);padding:7px 0}
  #inventoryBomPage .sbom-o4-components-card .sbom-component-head{display:none}
  #inventoryBomPage .sbom-o4-components-card .sbom-component-row{grid-template-columns:1fr 80px 80px 30px}
  #inventoryBomPage .sbom-o4-components-card .sbom-component-row label.component{grid-column:1/-1}
  #inventoryBomPage .sbom-o4-components-card .sbom-component-row label>span{display:block;margin-bottom:4px}
}



/* Option F — Compact Professional Production BOM editor */
#inventoryBomPage.sbom-editing>.sbom-hero,#inventoryBomPage.sbom-editing>.sbom-stats,#inventoryBomPage.sbom-editing>.sbom-card{display:none!important}
#inventoryBomPage .sbom-layer{position:static!important;inset:auto!important;background:transparent!important;z-index:auto!important;width:100%;max-width:none;height:auto;max-height:none;overflow:visible}
#inventoryBomPage .sbom-layer.open:not([hidden]){display:block}
#inventoryBomPage .sbom-optionf-editor{display:flex;flex-direction:column;gap:9px;min-width:0}
#inventoryBomPage .sbom-f-head{background:var(--inv-surface);border:1px solid var(--inv-border);border-radius:var(--inv-radius-md,8px);overflow:hidden}
#inventoryBomPage .sbom-f-breadcrumb{display:flex;align-items:center;gap:7px;padding:8px 12px 0;color:var(--inv-muted);font-size:10px}
#inventoryBomPage .sbom-f-breadcrumb button{width:26px;height:26px;display:grid;place-items:center;border:0;border-radius:5px;background:transparent;color:var(--inv-text);cursor:pointer}
#inventoryBomPage .sbom-f-breadcrumb button:hover{background:var(--inv-surface-soft)}
#inventoryBomPage .sbom-f-breadcrumb svg{width:13px;height:13px}
#inventoryBomPage .sbom-f-titlebar{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:5px 12px 9px}
#inventoryBomPage .sbom-f-titlecopy{min-width:0;flex:1}
#inventoryBomPage .sbom-f-titleline{display:flex;align-items:center;gap:7px;flex-wrap:wrap}
#inventoryBomPage .sbom-f-titleline h2{margin:0;font-size:18px;font-weight:750;letter-spacing:-.03em}
#inventoryBomPage .sbom-f-titlecopy>p{margin:3px 0 0!important;font-size:10.5px;color:var(--inv-muted)}
#inventoryBomPage .sbom-f-badge{display:inline-flex;align-items:center;min-height:21px;padding:3px 7px;border-radius:5px;background:var(--inv-primary-soft);color:var(--inv-primary);font-size:9px;font-weight:750;text-transform:capitalize}
#inventoryBomPage .sbom-f-badge.status.active,#inventoryBomPage .sbom-f-badge.status.approved{background:var(--inv-emerald-soft);color:var(--inv-emerald)}
#inventoryBomPage .sbom-f-badge.status.inactive{background:var(--inv-slate-soft);color:var(--inv-slate)}
#inventoryBomPage .sbom-f-badge.status.under_review{background:var(--inv-amber-soft);color:var(--inv-amber)}
#inventoryBomPage .sbom-f-topactions{display:flex;align-items:center;gap:6px;flex-wrap:wrap;justify-content:flex-end}
#inventoryBomPage .sbom-btn.danger-soft{color:var(--inv-red);border-color:color-mix(in srgb,var(--inv-red) 45%,var(--inv-border));background:var(--inv-red-soft)}
#inventoryBomPage .sbom-btn.icon-only{width:34px;padding:0;justify-content:center}
#inventoryBomPage .sbom-f-meta{display:grid;grid-template-columns:minmax(220px,1.7fr) 90px 90px 160px minmax(180px,1.2fr);gap:8px;padding:9px 12px;border-top:1px solid var(--inv-border);background:var(--inv-surface-soft)}
#inventoryBomPage .sbom-f-meta-item{display:flex;flex-direction:column;gap:3px;min-width:0}
#inventoryBomPage .sbom-f-meta-item>span{font-size:9px;font-weight:700;color:var(--inv-muted);white-space:nowrap}
#inventoryBomPage .sbom-f-meta input,#inventoryBomPage .sbom-f-meta select{width:100%;min-width:0;min-height:31px;padding:5px 7px;border:1px solid var(--inv-control-border,var(--inv-border));border-radius:5px;background:var(--inv-bg-soft);color:var(--inv-text);font:inherit;font-size:10.5px;outline:0}
#inventoryBomPage .sbom-f-meta input:focus,#inventoryBomPage .sbom-f-meta select:focus{border-color:var(--inv-primary);box-shadow:0 0 0 2px var(--inv-primary-soft)}
#inventoryBomPage .sbom-f-meta input[readonly]{color:var(--inv-muted);background:var(--inv-surface)}
#inventoryBomPage .sbom-f-tabs{display:flex;gap:2px;padding:0 10px;border-top:1px solid var(--inv-border);overflow:auto}
#inventoryBomPage .sbom-f-tabs button{position:relative;display:inline-flex;align-items:center;gap:6px;min-height:37px;padding:6px 11px;border:0;background:transparent;color:var(--inv-text-soft);font:inherit;font-size:10.5px;font-weight:700;white-space:nowrap;cursor:pointer}
#inventoryBomPage .sbom-f-tabs button:after{content:"";position:absolute;left:9px;right:9px;bottom:0;height:2px;border-radius:2px;background:transparent}
#inventoryBomPage .sbom-f-tabs button.is-active{color:var(--inv-primary)}
#inventoryBomPage .sbom-f-tabs button.is-active:after{background:var(--inv-primary)}
#inventoryBomPage .sbom-f-tabs svg{width:13px;height:13px}
#inventoryBomPage .sbom-f-tabs small{font-size:8.5px;color:var(--inv-muted);font-weight:500}
#inventoryBomPage .sbom-f-body{min-width:0}
#inventoryBomPage .sbom-f-panel.is-active{display:block!important}
#inventoryBomPage .sbom-f-components-card,#inventoryBomPage .sbom-f-secondary-card{overflow:hidden;background:var(--inv-surface);border:1px solid var(--inv-border);border-radius:var(--inv-radius-md,8px)}
#inventoryBomPage .sbom-f-components-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 11px;border-bottom:1px solid var(--inv-border)}
#inventoryBomPage .sbom-f-component-title{display:flex;align-items:center;gap:8px;min-width:190px}
#inventoryBomPage .sbom-f-section-icon{width:30px;height:30px;border-radius:7px;display:grid;place-items:center;background:var(--inv-primary-soft);color:var(--inv-primary);flex:0 0 auto}
#inventoryBomPage .sbom-f-section-icon svg{width:15px;height:15px}
#inventoryBomPage .sbom-f-component-title h3,#inventoryBomPage .sbom-f-secondary-head h3{margin:0;font-size:12.5px;font-weight:750}
#inventoryBomPage .sbom-f-component-title p,#inventoryBomPage .sbom-f-secondary-head p{margin:2px 0 0!important;font-size:9.5px;color:var(--inv-muted)}
#inventoryBomPage .sbom-f-component-actions{display:flex;align-items:center;justify-content:flex-end;gap:6px;flex:1;min-width:0}
#inventoryBomPage .sbom-f-line-search{position:relative;display:block;min-width:190px;max-width:300px;flex:1}
#inventoryBomPage .sbom-f-line-search svg{position:absolute;left:9px;top:8px;width:13px;height:13px;color:var(--inv-muted);pointer-events:none}
#inventoryBomPage .sbom-f-line-search input{width:100%;min-height:31px;padding:5px 8px 5px 29px;border:1px solid var(--inv-control-border,var(--inv-border));border-radius:5px;background:var(--inv-bg-soft);color:var(--inv-text);font:inherit;font-size:10px;outline:0}
#inventoryBomPage .sbom-f-line-search input:focus{border-color:var(--inv-primary);box-shadow:0 0 0 2px var(--inv-primary-soft)}
#inventoryBomPage .sbom-f-components{padding:0 9px 5px!important;gap:0!important}
#inventoryBomPage .sbom-f-components .sbom-component-head{display:grid!important;grid-template-columns:minmax(300px,1fr) 68px 105px 95px 34px!important;gap:7px!important;padding:8px 7px 6px!important;border-bottom:1px solid var(--inv-border);font-size:9px!important}
#inventoryBomPage .sbom-f-components .sbom-component-row{display:grid!important;grid-template-columns:minmax(300px,1fr) 68px 105px 95px 34px!important;gap:7px!important;align-items:center!important;padding:5px 7px!important;border:0!important;border-bottom:1px solid var(--inv-border)!important;border-radius:0!important;background:var(--inv-surface)!important}
#inventoryBomPage .sbom-f-components .sbom-component-row:last-child{border-bottom:0!important}
#inventoryBomPage .sbom-f-components .sbom-component-row label>span{display:none!important}
#inventoryBomPage .sbom-f-components .sbom-component-row input,#inventoryBomPage .sbom-f-components .sbom-component-row select{min-height:30px!important;padding:4px 6px!important;font-size:10px!important}
#inventoryBomPage .sbom-f-components .sbom-component-row .unit-cell input{text-align:center}
#inventoryBomPage .sbom-f-components .sbom-remove{width:29px!important;height:30px!important;min-height:30px!important;align-self:center!important}
#inventoryBomPage .sbom-f-recipe-summary{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:7px 11px;border-top:1px solid var(--inv-border);color:var(--inv-muted);font-size:9.5px;background:var(--inv-surface-soft)}
#inventoryBomPage .sbom-f-recipe-summary strong{color:var(--inv-primary)}
#inventoryBomPage .sbom-f-secondary-head{padding:11px 13px;border-bottom:1px solid var(--inv-border)}
#inventoryBomPage .sbom-f-placeholder{min-height:190px;display:flex;align-items:center;justify-content:center;gap:12px;padding:28px;color:var(--inv-muted)}
#inventoryBomPage .sbom-f-placeholder svg{width:28px;height:28px;color:var(--inv-primary)}
#inventoryBomPage .sbom-f-placeholder strong,#inventoryBomPage .sbom-f-placeholder span{display:block}
#inventoryBomPage .sbom-f-placeholder strong{font-size:12px;color:var(--inv-text)}
#inventoryBomPage .sbom-f-placeholder span{margin-top:3px;font-size:10px}
#inventoryBomPage .sbom-f-footer{position:sticky;bottom:0;z-index:6;display:flex;align-items:center;justify-content:space-between;gap:12px;min-height:48px;padding:7px 10px;border:1px solid var(--inv-border);border-radius:var(--inv-radius-md,8px);background:var(--inv-surface);box-shadow:var(--inv-shadow-sm)}
#inventoryBomPage .sbom-f-footer .sbom-btn{min-height:32px}
#inventoryBomPage .sbom-f-history{overflow:hidden;background:var(--inv-surface);border:1px solid var(--inv-border);border-radius:var(--inv-radius-md,8px)}
#inventoryBomPage .sbom-f-history-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 12px;border-bottom:1px solid var(--inv-border)}
#inventoryBomPage .sbom-f-history-head strong,#inventoryBomPage .sbom-f-history-head span{display:block}
#inventoryBomPage .sbom-f-history-head strong{font-size:12px}
#inventoryBomPage .sbom-f-history-head span{margin-top:2px;color:var(--inv-muted);font-size:9.5px}
#inventoryBomPage .sbom-f-history-list{padding:6px 12px}
#inventoryBomPage .sbom-o4-version-row{display:grid;grid-template-columns:60px 100px 130px 1fr;gap:10px;padding:7px 0;border-bottom:1px solid var(--inv-border);font-size:10px}
#inventoryBomPage .sbom-o4-version-row:last-child{border-bottom:0}
#inventoryBomPage .sbom-picker{margin:8px 9px!important}
@media(max-width:1180px){#inventoryBomPage .sbom-f-meta{grid-template-columns:minmax(210px,1.6fr) 90px 80px 150px;}.sbom-f-meta-item.name{grid-column:1/-1}.sbom-f-component-actions{flex-wrap:wrap}.sbom-f-line-search{min-width:170px}}
@media(max-width:900px){#inventoryBomPage .sbom-f-titlebar{align-items:flex-start;flex-direction:column}.sbom-f-topactions{justify-content:flex-start!important}.sbom-f-meta{grid-template-columns:1fr 1fr!important}.sbom-f-meta-item.finished,.sbom-f-meta-item.name{grid-column:1/-1!important}#inventoryBomPage .sbom-f-components .sbom-component-head{display:none!important}#inventoryBomPage .sbom-f-components .sbom-component-row{grid-template-columns:1fr 90px 90px 32px!important}#inventoryBomPage .sbom-f-components .sbom-component-row label.component{grid-column:1/-1}#inventoryBomPage .sbom-f-components .sbom-component-row label>span{display:block!important;margin-bottom:3px}.sbom-f-component-actions{width:100%;justify-content:flex-start!important}.sbom-f-line-search{max-width:none!important}}
@media(max-width:620px){#inventoryBomPage .sbom-f-meta{grid-template-columns:1fr!important}.sbom-f-meta-item.finished,.sbom-f-meta-item.name{grid-column:auto!important}.sbom-f-components-toolbar{align-items:flex-start!important;flex-direction:column}.sbom-f-component-actions{align-items:stretch!important;flex-direction:column}.sbom-f-line-search{width:100%}.sbom-f-component-actions .sbom-btn{width:100%}.sbom-f-footer{position:static;align-items:stretch;flex-direction:column}.sbom-f-footer .sbom-actions{width:100%;display:flex}.sbom-f-footer .sbom-actions .sbom-btn{flex:1}.sbom-foot-note{max-width:none!important}}

</style>

<script>
(function(){
    'use strict';
    var root=document.getElementById('inventoryBomPage');
    if(!root||root.dataset.ready==='1')return;
    root.dataset.ready='1';
    var state={workspace:null,boms:[],dropdowns:{},draft:null,details:null,selectedBomId:0,selectedVersionId:0};
    var layer=root.querySelector('[data-layer]');

    function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
    function num(v){var n=Number(v||0);return isFinite(n)?n:0;}
    function icons(){if(window.lucide&&window.lucide.createIcons)window.lucide.createIcons();}
    function apiUrl(path){var q=root.dataset.apiQuery||'';return root.dataset.apiBase+(path?'/'+path:'')+(q?'?'+q:'');}
    function api(path,options){options=options||{};options.credentials='same-origin';options.headers=Object.assign({'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},options.headers||{});return fetch(apiUrl(path),options).then(function(r){return r.json().catch(function(){return{success:false,message:'Unreadable server response.'};}).then(function(body){if(!r.ok||body.success===false)throw new Error(body.message||'Request failed.');return body.data!==undefined?body.data:body;});});}
    function toast(message,error){var el=root.querySelector('[data-toast]');el.textContent=message;el.className='sbom-toast show'+(error?' error':'');clearTimeout(el._t);el._t=setTimeout(function(){el.className='sbom-toast';},3600);}
    function option(value,label,selected){return '<option value="'+esc(value)+'"'+(String(value)===String(selected)?' selected':'')+'>'+esc(label)+'</option>';}
    function bomForItem(id){return state.boms.find(function(b){return num(b.output_item_id)===num(id);})||null;}
    function categoryName(id){var row=(state.dropdowns.categories||[]).find(function(c){return num(c.id)===num(id);});return row?row.category_name:'—';}
    function outputItem(id){return (state.dropdowns.output_items||[]).find(function(i){return num(i.id)===num(id);})||null;}
    function componentItem(id){return (state.dropdowns.component_items||[]).find(function(i){return num(i.id)===num(id);})||null;}
    function itemLabel(i){return (i.item_name||'Item')+(i.item_code?' · '+i.item_code:'')+(i.sku?' · '+i.sku:'');}
    function isReady(bom){return !!(bom&&num(bom.current_approved_version_id)>0&&String(bom.status||'active')==='active');}

    function renderStats(){var items=state.dropdowns.output_items||[];var ready=items.filter(function(i){return isReady(bomForItem(i.id));}).length,missing=Math.max(0,items.length-ready),coverage=items.length?Math.round((ready/items.length)*100):0;root.querySelector('[data-stat-items]').textContent=items.length;root.querySelector('[data-stat-ready]').textContent=ready;root.querySelector('[data-stat-missing]').textContent=missing;var c=root.querySelector('[data-stat-coverage]');if(c)c.textContent=coverage+'%';var a=root.querySelector('[data-shortcut-total]');if(a)a.textContent=items.length;var b=root.querySelector('[data-shortcut-ready]');if(b)b.textContent=ready;var m=root.querySelector('[data-shortcut-missing]');if(m)m.textContent=missing;var h=root.querySelector('[data-shortcut-coverage]');if(h)h.textContent=coverage+'%';var host=root.closest('#inventoryBomMastersWorkspace')||document;Array.prototype.forEach.call(host.querySelectorAll('[data-bom-tab-count="production"]'),function(n){n.textContent=String(items.length);});}
    function filteredItems(){var q=String(root.querySelector('[data-search]').value||'').toLowerCase().trim();var filter=root.querySelector('[data-filter]').value;return (state.dropdowns.output_items||[]).filter(function(i){var bom=bomForItem(i.id);var ready=isReady(bom);if(filter==='ready'&&!ready)return false;if(filter==='missing'&&ready)return false;if(q){var hay=[i.item_name,i.item_code,i.sku,categoryName(i.category_id)].join(' ').toLowerCase();if(hay.indexOf(q)===-1)return false;}return true;});}
    function initials(name){var words=String(name||'BOM').trim().split(/\s+/).filter(Boolean);if(!words.length)return 'BM';return (words.length===1?words[0].slice(0,2):words[0].charAt(0)+words[1].charAt(0)).toUpperCase();}
    function renderList(){var rows=filteredItems();root.querySelector('[data-count]').textContent=rows.length+' item'+(rows.length===1?'':'s');var body=root.querySelector('[data-list]');var table=root.querySelector('[data-bom-table]');var empty=root.querySelector('[data-bom-empty]');var foot=root.querySelector('[data-bom-footer]');if(!rows.length){body.innerHTML='';table.hidden=true;empty.hidden=false;empty.textContent='No manufactured items match the selected filters.';if(foot)foot.hidden=true;return;}table.hidden=false;empty.hidden=true;if(foot){foot.hidden=false;foot.textContent='Showing 1\u2013'+rows.length+' of '+rows.length+' items';}body.innerHTML=rows.map(function(i){var bom=bomForItem(i.id);var ready=isReady(bom);var version=bom?(bom.approved_version_no||bom.latest_version_no||''):'';var reference=bom?(bom.bom_code||bom.bom_name||'BOM'):'Not created';var referenceMeta=bom?(version?'Version '+esc(version):esc(String(bom.latest_version_status||bom.status||'Draft').replace(/_/g,' '))):'Create a production recipe';return '<tr data-item-id="'+num(i.id)+'"><td><div class="sbom-item premium"><span class="sbom-row-icon"><i data-lucide="layers-3"></i></span><div><strong>'+esc(i.item_name)+'</strong><small>'+esc(i.item_code||'')+(i.sku?' / '+esc(i.sku):'')+'</small></div></div></td><td><div class="sbom-reference"><strong>'+esc(reference)+'</strong><small>'+referenceMeta+'</small></div></td><td>'+esc(categoryName(i.category_id))+'</td><td><span class="sbom-soft-pill">'+esc(i.unit_short_name||i.unit_name||'-')+'</span></td><td><span class="sbom-component-count">'+(bom?num(bom.component_count):0)+'</span></td><td><span class="sbom-status '+(ready?'':'missing')+'">'+(ready?'Ready':'Needs BOM')+'</span></td><td><button type="button" class="sbom-open" data-open="'+num(i.id)+'" aria-label="Open '+esc(i.item_name)+' BOM"><i data-lucide="more-horizontal"></i></button></td></tr>';}).join('');icons();}

    function blank(outputId){var item=outputItem(outputId);return{bom_id:0,version_id:0,bom_code:'',bom_name:item?(item.item_name+' BOM'):'',output_item_id:num(outputId),output_quantity:1,status:'draft',lines:[]};}
    function draftFromDetails(data){var bom=data.bom||{},v=data.selected_version||{};return{bom_id:num(bom.id),version_id:num(v.id),bom_code:bom.bom_code||'',bom_name:bom.bom_name||'',output_item_id:num(bom.output_item_id),output_quantity:num(v.output_quantity)||1,status:v.status||'draft',lines:Array.isArray(v.lines)?v.lines.map(function(l){return{component_item_id:num(l.component_item_id),component_quantity:num(l.component_quantity)||1,scrap_percent:num(l.scrap_percent)};}):[]};}
    function fillOutputOptions(){var sel=root.querySelector('[data-output]');sel.innerHTML='<option value="">Select manufactured item</option>'+(state.dropdowns.output_items||[]).map(function(i){return option(i.id,itemLabel(i),state.draft&&state.draft.output_item_id);}).join('');sel.disabled=!!(state.draft&&state.draft.bom_id);}
    function componentOptions(selected){var out=num(state.draft&&state.draft.output_item_id);return '<option value="">Select component</option>'+(state.dropdowns.component_items||[]).filter(function(i){return num(i.id)!==out;}).map(function(i){return option(i.id,itemLabel(i),selected);}).join('');}
    function updateComponentCounts(count){Array.prototype.forEach.call(root.querySelectorAll('[data-component-tab-count],[data-summary-components]'),function(n){n.textContent=String(count);});var h=root.querySelector('[data-components-heading-count]');if(h)h.textContent='('+count+')';var total=root.querySelector('[data-sbom-total-lines]');if(total)total.textContent=String(count);}
    function renderComponents(){var wrap=root.querySelector('[data-components]');var lines=state.draft&&state.draft.lines||[];if(!lines.length){wrap.innerHTML='<div class="sbom-components-empty">No components yet. Use <strong>Add Component</strong> to choose materials from Item Masters.</div>';updateComponentCounts(0);return;}wrap.innerHTML='<div class="sbom-component-head"><span>Component</span><span>Unit</span><span>Quantity</span><span>Wastage %</span><span></span></div>'+lines.map(function(line,index){var item=componentItem(line.component_item_id),unit=item?(item.unit_short_name||item.unit_name||''):'—';return '<div class="sbom-component-row" data-line="'+index+'"><label class="component"><span>Component *</span><select data-line-field="component_item_id">'+componentOptions(line.component_item_id)+'</select></label><label class="unit-cell"><span>Unit</span><input type="text" value="'+esc(unit)+'" readonly tabindex="-1"></label><label><span>Quantity *</span><input type="number" min="0.0001" step="0.0001" value="'+esc(line.component_quantity||1)+'" data-line-field="component_quantity"></label><label><span>Wastage %</span><input type="number" min="0" max="100" step="0.01" value="'+esc(line.scrap_percent||0)+'" data-line-field="scrap_percent"></label><button type="button" class="sbom-remove" data-remove="'+index+'" aria-label="Remove component"><i data-lucide="trash-2"></i></button></div>';}).join('');updateComponentCounts(lines.length);filterComponentRows();icons();}
    function filterComponentRows(){var q=String((root.querySelector('[data-line-search]')||{}).value||'').trim().toLowerCase();Array.prototype.forEach.call(root.querySelectorAll('[data-components] .sbom-component-row'),function(row){var text=String(row.textContent||'').toLowerCase();row.style.display=!q||text.indexOf(q)>=0?'':'none';});}
    function syncHeader(){var item=outputItem(state.draft&&state.draft.output_item_id);root.querySelector('[data-output]').value=state.draft?String(state.draft.output_item_id||''):'';root.querySelector('[data-output-qty]').value=state.draft?state.draft.output_quantity||1:1;root.querySelector('[data-output-unit]').value=item?(item.unit_short_name||item.unit_name||''):'';root.querySelector('[data-bom-code]').value=state.draft?state.draft.bom_code||'':'';root.querySelector('[data-bom-name]').value=state.draft?state.draft.bom_name||'':'';root.querySelector('[data-title]').textContent=item?(item.item_name+' BOM'):'New Production BOM';root.querySelector('[data-subtitle]').textContent=state.draft&&state.draft.bom_id?'Edit the production recipe and component requirements.':'Create the production recipe and component requirements.';var version=(state.details&&state.details.selected_version)||{};var versionText=version.version_no?'v'+version.version_no:'Draft';var status=String((version.status||(state.draft&&state.draft.status)||'draft')).replace(/_/g,' ');var vb=root.querySelector('[data-version-label]');if(vb)vb.textContent=versionText;var sb=root.querySelector('[data-status-label]');if(sb){sb.textContent=status;sb.className='sbom-o4-badge status '+String(version.status||(state.draft&&state.draft.status)||'draft');}var mode=root.querySelector('[data-editor-mode]');if(mode)mode.textContent=state.draft&&state.draft.bom_id?'Edit':'New';var toggle=root.querySelector('[data-toggle]');toggle.hidden=!(state.draft&&state.draft.bom_id);var bom=bomForItem(state.draft&&state.draft.output_item_id);if(!toggle.hidden)toggle.textContent=bom&&String(bom.status)==='inactive'?'Activate':'Deactivate';var download=root.querySelector('[data-download]');if(download)download.hidden=!(state.draft&&state.draft.bom_id&&state.draft.lines&&state.draft.lines.length);var c=state.draft&&state.draft.lines?state.draft.lines.length:0;var nodes=root.querySelectorAll('[data-component-tab-count],[data-summary-components]');Array.prototype.forEach.call(nodes,function(n){n.textContent=String(c);});var ch=root.querySelector('[data-components-heading-count]');if(ch)ch.textContent='('+c+')';var so=root.querySelector('[data-summary-output]');if(so)so.textContent=String((state.draft&&state.draft.output_quantity)||1)+' '+(item?(item.unit_short_name||item.unit_name||''):'');var sv=root.querySelector('[data-summary-version]');if(sv)sv.textContent=versionText;var ss=root.querySelector('[data-summary-status]');if(ss)ss.textContent=status;var ce=root.querySelector('[data-cost-estimate]');if(ce){var cost=Number(version.estimated_material_cost||0);ce.textContent=cost>0?cost.toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}):'Not available for this draft';}renderVersionHistory(); }
    function renderVersionHistory(){var list=root.querySelector('[data-version-list]');if(!list)return;var versions=state.details&&Array.isArray(state.details.versions)?state.details.versions:[];if(!versions.length){list.innerHTML='<div class="sbom-empty">No saved versions yet.</div>';return;}list.innerHTML=versions.map(function(v){return '<div class="sbom-o4-version-row"><strong>v'+esc(v.version_no||'—')+'</strong><span>'+esc(String(v.status||'draft').replace(/_/g,' '))+'</span><span>'+num(v.component_count)+' components</span><span>'+esc(v.updated_at||v.created_at||'')+'</span></div>';}).join('');}
    function setEditorTab(name){name=['components','costing','notes'].indexOf(name)>=0?name:'components';Array.prototype.forEach.call(root.querySelectorAll('[data-editor-tab]'),function(btn){btn.classList.toggle('is-active',btn.dataset.editorTab===name);});Array.prototype.forEach.call(root.querySelectorAll('[data-editor-panel]'),function(panel){var on=panel.dataset.editorPanel===name;panel.hidden=!on;panel.classList.toggle('is-active',on);});icons();}
    function toggleVersionPanel(show){var panel=root.querySelector('[data-version-panel]');if(!panel)return;panel.hidden=typeof show==='boolean'?!show:!panel.hidden;if(!panel.hidden)renderVersionHistory();}
    function renderDrawer(){fillOutputOptions();syncHeader();renderComponents();setEditorTab('components');filterComponentRows();icons();}
    function openLayer(){layer.hidden=false;layer.classList.add('open');root.classList.add('sbom-editing');closePicker();renderDrawer();root.scrollIntoView({block:'start',behavior:'auto'});}
    function closeLayer(){layer.hidden=true;layer.classList.remove('open');root.classList.remove('sbom-editing');closePicker();root.scrollIntoView({block:'start',behavior:'auto'});}
    function openNew(id){state.details=null;state.selectedBomId=0;state.selectedVersionId=0;state.draft=blank(id||0);openLayer();}
    function openItem(id){var bom=bomForItem(id);if(!bom){openNew(id);return;}api('details/'+num(bom.id)).then(function(data){state.details=data;state.selectedBomId=num(bom.id);state.selectedVersionId=num(data.selected_version&&data.selected_version.id);state.draft=draftFromDetails(data);openLayer();}).catch(function(e){toast(e.message,true);});}

    var picker=root.querySelector('[data-component-picker]');
    var pickerSelected={};
    function closePicker(){picker.hidden=true;pickerSelected={};}
    function renderPicker(){
      var q=String(root.querySelector('[data-component-search]').value||'').toLowerCase().trim();
      var existing={};(state.draft&&state.draft.lines||[]).forEach(function(l){if(l.component_item_id)existing[l.component_item_id]=true;});
      var outputId=num(state.draft&&state.draft.output_item_id);
      var matched=(state.dropdowns.component_items||[]).filter(function(i){
        if(num(i.id)===outputId||existing[i.id])return false;
        return !q||[i.item_name,i.item_code,i.sku].join(' ').toLowerCase().indexOf(q)!==-1;
      });
      root.querySelector('[data-component-options]').innerHTML=matched.length?matched.slice(0,80).map(function(i){
        return '<label class="sbom-picker-item"><input type="checkbox" data-pick-component="'+num(i.id)+'"'+(pickerSelected[i.id]?' checked':'')+'><span><strong>'+esc(i.item_name||'Item')+'</strong><small>'+esc(i.item_code||'')+(i.unit_short_name?' · '+esc(i.unit_short_name):'')+'</small></span></label>';
      }).join(''):'<div class="sbom-picker-empty">No eligible components match your search.</div>';
      root.querySelector('[data-component-picker-count]').textContent=Object.keys(pickerSelected).filter(function(k){return pickerSelected[k];}).length+' selected';
    }
    function openPicker(){hydrate();pickerSelected={};root.querySelector('[data-component-search]').value='';picker.hidden=false;renderPicker();root.querySelector('[data-component-search]').focus();}
    root.querySelector('[data-open-component-picker]').addEventListener('click',openPicker);
    Array.prototype.forEach.call(root.querySelectorAll('[data-close-component-picker]'),function(b){b.addEventListener('click',closePicker);});
    root.querySelector('[data-component-search]').addEventListener('input',renderPicker);
    root.querySelector('[data-component-options]').addEventListener('change',function(e){if(e.target.matches('[data-pick-component]')){pickerSelected[e.target.dataset.pickComponent]=e.target.checked;renderPicker();}});
    root.querySelector('[data-add-selected-components]').addEventListener('click',function(){
      hydrate();var added=0;Object.keys(pickerSelected).forEach(function(k){if(!pickerSelected[k])return;var id=num(k);if(!state.draft.lines.some(function(l){return num(l.component_item_id)===id;})){state.draft.lines.push({component_item_id:id,component_quantity:1,scrap_percent:0});added++;}});
      if(added){renderComponents();closePicker();}else toast('Select at least one new component.',true);
    });

    function hydrate(){if(!state.draft)return;state.draft.output_item_id=num(root.querySelector('[data-output]').value);state.draft.output_quantity=num(root.querySelector('[data-output-qty]').value)||1;state.draft.bom_code=String(root.querySelector('[data-bom-code]').value||'').trim();state.draft.bom_name=String(root.querySelector('[data-bom-name]').value||'').trim();root.querySelectorAll('[data-line]').forEach(function(row){var idx=num(row.getAttribute('data-line'));if(!state.draft.lines[idx])return;row.querySelectorAll('[data-line-field]').forEach(function(el){var key=el.getAttribute('data-line-field');state.draft.lines[idx][key]=key==='component_item_id'?num(el.value):num(el.value);});});}
    function validDraft(){hydrate();if(!state.draft.output_item_id){toast('Select the manufactured item.',true);return false;}if(!state.draft.lines.length){toast('Add at least one component.',true);return false;}var seen={};for(var i=0;i<state.draft.lines.length;i++){var line=state.draft.lines[i];if(!line.component_item_id){toast('Select a component on every row.',true);return false;}if(num(line.component_quantity)<=0){toast('Component quantity must be greater than zero.',true);return false;}if(seen[line.component_item_id]){toast('The same component cannot be added twice.',true);return false;}seen[line.component_item_id]=1;}return true;}
    function setDraftFromDetails(data){state.details=data;state.selectedBomId=num(data.bom&&data.bom.id);state.selectedVersionId=num(data.selected_version&&data.selected_version.id);state.draft=draftFromDetails(data);}
    function prepareEditable(){if(!state.draft||!state.draft.bom_id)return Promise.resolve();var status=String(state.draft.status||'draft');if(status==='draft')return Promise.resolve();if(status==='under_review'){return api('return',{method:'POST',body:JSON.stringify({bom_id:state.draft.bom_id,version_id:state.draft.version_id})}).then(setDraftFromDetails);}return api('version/create',{method:'POST',body:JSON.stringify({bom_id:state.draft.bom_id,source_version_id:state.draft.version_id})}).then(setDraftFromDetails);}
    function payload(){hydrate();var out=outputItem(state.draft.output_item_id);var name=state.draft.bom_name||((out?out.item_name:'Item')+' BOM');return{id:num(state.draft.bom_id),version_id:num(state.draft.version_id),bom_code:state.draft.bom_code,bom_name:name,output_item_id:num(state.draft.output_item_id),version:{output_quantity:num(state.draft.output_quantity)||1,output_uom_id:out?num(out.unit_id):0,yield_percent:100,scrap_percent:0,effective_from:null,effective_to:null,notes:'',lines:state.draft.lines.map(function(line,index){var component=componentItem(line.component_item_id);return{component_item_id:num(line.component_item_id),component_quantity:num(line.component_quantity),component_uom_id:component?num(component.unit_id):0,scrap_percent:num(line.scrap_percent),line_type:'component',default_issue_warehouse_id:null,default_issue_location_id:null,sequence_no:(index+1)*10,notes:''};})}};}
    function loadXlsx(){if(window.XLSX&&window.XLSX.utils)return Promise.resolve(window.XLSX);return new Promise(function(resolve,reject){var existing=document.querySelector('script[data-inventory-bom-xlsx]');if(existing){existing.addEventListener('load',function(){resolve(window.XLSX)});existing.addEventListener('error',function(){reject(new Error('Unable to load Excel library.'))});return;}var script=document.createElement('script');script.src=root.dataset.xlsxSrc;script.async=true;script.dataset.inventoryBomXlsx='1';script.onload=function(){window.XLSX?resolve(window.XLSX):reject(new Error('Excel library did not initialise.'))};script.onerror=function(){reject(new Error('Unable to load Excel library.'))};document.head.appendChild(script);});}
    function downloadBom(){if(!state.draft||!state.draft.bom_id||!state.draft.lines.length){toast('Save the BOM before downloading it.',true);return;}hydrate();var out=outputItem(state.draft.output_item_id),outputQty=num(state.draft.output_quantity)||1;loadXlsx().then(function(XLSX){var rows=state.draft.lines.map(function(line){var component=componentItem(line.component_item_id),baseQty=num(line.component_quantity),wastage=num(line.scrap_percent);return {'BOM CODE':state.draft.bom_code||'','FINISHED ITEM':out?out.item_name:'','FINISHED ITEM CODE':out?out.item_code:'','OUTPUT QTY':outputQty,'OUTPUT UNIT':out?(out.unit_short_name||out.unit_name||''):'','COMPONENT CODE':component?component.item_code:'','COMPONENT':component?component.item_name:'','QTY PER OUTPUT':baseQty,'UNIT':component?(component.unit_short_name||component.unit_name||''):'','WASTAGE %':wastage,'QTY incl. WASTAGE':baseQty*(1+(wastage/100))};});var book=XLSX.utils.book_new(),sheet=XLSX.utils.json_to_sheet(rows);XLSX.utils.book_append_sheet(book,sheet,'BOM');var name=(state.draft.bom_code||((out&&out.item_code)||'BOM'))+'_BOM.xlsx';XLSX.writeFile(book,name);toast('BOM downloaded.');}).catch(function(e){toast(e.message||'Unable to download BOM.',true);});}

    function saveDraft(){if(!validDraft())return;var btn=root.querySelector('[data-save-draft]');if(btn)btn.disabled=true;var snapshot=JSON.parse(JSON.stringify(state.draft));prepareEditable().then(function(){state.draft.output_item_id=snapshot.output_item_id;state.draft.output_quantity=snapshot.output_quantity;state.draft.bom_code=snapshot.bom_code;state.draft.bom_name=snapshot.bom_name;state.draft.lines=snapshot.lines;return api('save',{method:'POST',body:JSON.stringify(payload())});}).then(function(data){setDraftFromDetails(data);return load(false);}).then(function(){renderDrawer();toast('BOM draft saved.');}).catch(function(e){toast(e.message,true);renderDrawer();}).finally(function(){if(btn)btn.disabled=false;});}

    function saveBom(){if(!validDraft())return;var btn=root.querySelector('[data-save]');btn.disabled=true;var snapshot=JSON.parse(JSON.stringify(state.draft));prepareEditable().then(function(){/* prepareEditable may replace state.draft; keep user's edits */state.draft.output_item_id=snapshot.output_item_id;state.draft.output_quantity=snapshot.output_quantity;state.draft.bom_code=snapshot.bom_code;state.draft.bom_name=snapshot.bom_name;state.draft.lines=snapshot.lines;return api('save',{method:'POST',body:JSON.stringify(payload())});}).then(function(data){setDraftFromDetails(data);if(String(state.draft.status)==='draft')return api('submit',{method:'POST',body:JSON.stringify({bom_id:state.selectedBomId,version_id:state.selectedVersionId})});return data;}).then(function(data){setDraftFromDetails(data);if(String(state.draft.status)==='under_review')return api('approve',{method:'POST',body:JSON.stringify({bom_id:state.selectedBomId,version_id:state.selectedVersionId})});return data;}).then(function(data){setDraftFromDetails(data);return load(false);}).then(function(){closeLayer();toast('BOM saved and ready for use.');}).catch(function(e){toast(e.message,true);renderDrawer();}).finally(function(){btn.disabled=false;});}
    function toggleBom(){if(!state.draft||!state.draft.bom_id)return;api('toggle',{method:'POST',body:JSON.stringify({bom_id:state.draft.bom_id})}).then(function(){return load(false);}).then(function(){closeLayer();toast('BOM status updated.');}).catch(function(e){toast(e.message,true);});}

    function handlePending(){var raw=String(root.dataset.prefillOutputId||'');try{var url=new URL(window.location.href),fromUrl=url.searchParams.get('output_item_id')||'';if(fromUrl)raw=fromUrl;var stored=sessionStorage.getItem('inventory_bom_output_item_id')||'';if(!raw&&stored)raw=stored;if(stored)sessionStorage.removeItem('inventory_bom_output_item_id');if(fromUrl){url.searchParams.delete('output_item_id');window.history.replaceState(window.history.state||{},'',url.toString());}}catch(e){}if(num(raw)>0)openItem(num(raw));}
    function load(showToast){return api('').then(function(data){state.workspace=data||{};state.boms=Array.isArray(data.boms)?data.boms:[];state.dropdowns=data.dropdowns||{};renderStats();renderList();if(showToast)toast('BOM list refreshed.');return data;});}

    root.addEventListener('click',function(e){var shortcut=e.target.closest('[data-bom-shortcut]');if(shortcut){var kind=shortcut.getAttribute('data-bom-shortcut')||'';root.querySelector('[data-search]').value='';root.querySelector('[data-filter]').value=kind==='all'?'':kind;renderList();return;}var open=e.target.closest('[data-open]');if(open){e.stopPropagation();openItem(num(open.getAttribute('data-open')));return;}var row=e.target.closest('tr[data-item-id]');if(row){openItem(num(row.getAttribute('data-item-id')));return;}var remove=e.target.closest('[data-remove]');if(remove){hydrate();state.draft.lines.splice(num(remove.getAttribute('data-remove')),1);renderComponents();}});
    root.addEventListener('input',function(e){if(e.target.matches('[data-output-qty]')){var item=outputItem(state.draft&&state.draft.output_item_id);var so=root.querySelector('[data-summary-output]');if(so)so.textContent=String(num(e.target.value)||1)+' '+(item?(item.unit_short_name||item.unit_name||''):'');}});
    root.querySelector('[data-search]').addEventListener('input',renderList);
    root.querySelector('[data-filter]').addEventListener('change',renderList);
    var clearList=root.querySelector('[data-clear-list]');if(clearList)clearList.addEventListener('click',function(){root.querySelector('[data-search]').value='';root.querySelector('[data-filter]').value='';renderList();});
    root.querySelector('[data-reload]').addEventListener('click',function(){load(true).catch(function(e){toast(e.message,true);});});
    root.querySelector('[data-new]').addEventListener('click',function(){openNew(0);});
    root.addEventListener('inventory:bom:new',function(){openNew(0);});

    Array.prototype.forEach.call(root.querySelectorAll('[data-close]'),function(b){b.addEventListener('click',closeLayer);});
    root.querySelector('[data-add-component]').addEventListener('click',function(){hydrate();state.draft.lines.push({component_item_id:0,component_quantity:1,scrap_percent:0});renderComponents();});
    var lineSearch=root.querySelector('[data-line-search]');if(lineSearch)lineSearch.addEventListener('input',filterComponentRows);
    root.querySelector('[data-output]').addEventListener('change',function(){hydrate();state.draft.output_item_id=num(this.value);var item=outputItem(state.draft.output_item_id);if(item&&!state.draft.bom_name)state.draft.bom_name=item.item_name+' BOM';renderDrawer();});
    root.querySelector('[data-components]').addEventListener('change',function(){hydrate();renderComponents();});
    root.querySelector('[data-save]').addEventListener('click',saveBom);
    root.querySelector('[data-save-draft]').addEventListener('click',saveDraft);
    root.querySelector('[data-download]').addEventListener('click',downloadBom);
    root.querySelector('[data-toggle]').addEventListener('click',toggleBom);
    Array.prototype.forEach.call(root.querySelectorAll('[data-editor-tab]'),function(btn){btn.addEventListener('click',function(){setEditorTab(btn.dataset.editorTab);});});
    var vh=root.querySelector('[data-version-history]');if(vh)vh.addEventListener('click',function(){toggleVersionPanel();});
    var vhc=root.querySelector('[data-version-history-close]');if(vhc)vhc.addEventListener('click',function(){toggleVersionPanel(false);});
    document.addEventListener('keydown',function(e){if(e.key==='Escape'&&layer.classList.contains('open'))closeLayer();});

    load(false).then(function(){handlePending();icons();}).catch(function(e){root.querySelector('[data-list]').innerHTML='<tr><td colspan="6" class="sbom-empty">'+esc(e.message||'Unable to load BOMs')+'</td></tr>';toast(e.message||'Unable to load BOMs',true);});
})();
</script>
