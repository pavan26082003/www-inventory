<?php require_once __DIR__ . '/_helpers.php'; ?>

<style>
#ams-registration-root{--reg-accent:var(--ams-primary);--reg-accent-soft:var(--ams-primary-soft);display:grid!important;gap:16px!important;width:100%;max-width:100%;min-width:0;overflow-x:hidden}
#ams-registration-root [hidden]{display:none!important}
#ams-registration-root .ams-reg-page-head{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;min-width:0}
#ams-registration-root .ams-reg-page-head>div{min-width:0}
#ams-registration-root .ams-reg-eyebrow,#ams-registration-root .ams-reg-kicker{display:block;color:var(--reg-accent);font-size:10px;font-weight:700;letter-spacing:.105em;line-height:1.2;text-transform:uppercase}
#ams-registration-root .ams-reg-page-head h1{margin:5px 0 0;color:var(--ams-text);font-size:27px;font-weight:650;letter-spacing:-.025em;line-height:1.12}
#ams-registration-root .ams-reg-page-head p{max-width:760px;margin:6px 0 0;color:var(--ams-muted);font-size:13px;line-height:1.45}
#ams-registration-root .ams-reg-page-head>.ams-btn{min-height:36px;flex:0 0 auto}

#ams-registration-root .ams-reg-tabs{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr));gap:0!important;overflow:hidden;margin:0!important;padding:0 10px!important;border:1px solid var(--ams-border)!important;border-radius:8px!important;background:var(--ams-surface-2)!important;box-shadow:none!important}
#ams-registration-root .ams-reg-tabs>button{display:flex;min-width:0;min-height:44px;align-items:center;justify-content:center;gap:7px;padding:7px 10px;border:0!important;border-bottom:2px solid transparent!important;border-radius:0!important;background:transparent!important;color:var(--ams-muted)!important;box-shadow:none!important;font-size:11px;font-weight:600;line-height:1.25;white-space:normal}
#ams-registration-root .ams-reg-tabs>button:hover{background:var(--ams-surface)!important;color:var(--ams-text)!important}
#ams-registration-root .ams-reg-tabs>button.is-active{border-bottom-color:var(--reg-accent)!important;background:transparent!important;color:var(--reg-accent)!important;box-shadow:none!important}
#ams-registration-root .ams-reg-tabs svg{width:14px;height:14px}

#ams-registration-root>.ams-section{min-width:0;overflow:hidden;padding:0!important;border:1px solid var(--ams-border)!important;border-radius:8px!important;background:var(--ams-surface)!important;box-shadow:none!important}
#ams-registration-root>.ams-section>.ams-section-head{display:flex;align-items:center;gap:11px;min-height:70px;margin:0!important;padding:13px 16px!important;border-bottom:1px solid var(--ams-border);background:var(--ams-surface)}
#ams-registration-root>.ams-section>.ams-section-head .ams-dot{display:none}
#ams-registration-root>.ams-section>.ams-section-head:before{content:"";width:3px;height:34px;flex:0 0 auto;border-radius:2px;background:var(--reg-accent)}
#ams-registration-root>.ams-section>.ams-section-head h2{margin:0;color:var(--ams-text);font-size:15px;font-weight:650;letter-spacing:-.01em;line-height:1.25}
#ams-registration-root>.ams-section>.ams-section-head p{margin:3px 0 0;color:var(--ams-muted);font-size:11px;line-height:1.4}

#ams-registration-root .ams-reg-operation-layout{display:grid;grid-template-columns:minmax(230px,270px) minmax(0,1fr);min-width:0}
#ams-registration-root .ams-reg-source-panel{min-width:0;padding:14px;border-right:1px solid var(--ams-border);background:var(--ams-surface-2)}
#ams-registration-root .ams-reg-source-panel-head{margin-bottom:10px}
#ams-registration-root .ams-reg-source-panel-head h3{margin:4px 0 0;color:var(--ams-text);font-size:12.5px;font-weight:650}
#ams-registration-root .ams-reg-source-panel-head p{margin:3px 0 0;color:var(--ams-muted);font-size:10px;line-height:1.35}
#ams-registration-root .ams-reg-source-grid,#ams-registration-root .ams-reg-source-grid.two{display:grid;grid-template-columns:1fr;gap:0;overflow:hidden;border:1px solid var(--ams-border);border-radius:6px;background:var(--ams-surface)}
#ams-registration-root .ams-reg-source{position:relative;display:grid;grid-template-columns:30px minmax(0,1fr) 16px;align-items:start;gap:9px;min-width:0;min-height:68px;padding:10px 9px;border:0;border-bottom:1px solid var(--ams-border);border-radius:0;background:var(--ams-surface);color:var(--ams-text);box-shadow:none;text-align:left;cursor:pointer;transition:background-color var(--transition)}
#ams-registration-root .ams-reg-source:last-child{border-bottom:0}
#ams-registration-root .ams-reg-source:hover{background:var(--ams-surface-2)}
#ams-registration-root .ams-reg-source.is-active{background:var(--reg-accent-soft);box-shadow:inset 3px 0 0 var(--reg-accent)}
#ams-registration-root .ams-reg-source-icon{display:grid;width:30px;height:30px;place-items:center;border-radius:5px;background:var(--ams-surface-2);color:var(--ams-muted)}
#ams-registration-root .ams-reg-source.is-active .ams-reg-source-icon{background:var(--ams-surface);color:var(--reg-accent)}
#ams-registration-root .ams-reg-source-icon svg{width:15px;height:15px}
#ams-registration-root .ams-reg-source-copy{min-width:0}
#ams-registration-root .ams-reg-source strong,#ams-registration-root .ams-reg-source small{display:block}
#ams-registration-root .ams-reg-source strong{font-size:11.5px;font-weight:650;line-height:1.3}
#ams-registration-root .ams-reg-source small{margin-top:3px;color:var(--ams-muted);font-size:9.5px;line-height:1.35}
#ams-registration-root .ams-reg-source-check{display:grid;width:16px;height:16px;place-items:center;margin-top:7px;border:1px solid var(--ams-border-strong,var(--ams-border));border-radius:50%;background:var(--ams-surface);color:transparent}
#ams-registration-root .ams-reg-source.is-active .ams-reg-source-check{border-color:var(--reg-accent);background:var(--reg-accent);color:var(--ams-on-primary)}
#ams-registration-root .ams-reg-source-check svg{width:10px;height:10px}

#ams-registration-root .ams-reg-stage{display:grid;align-content:start;min-width:0;padding:16px 18px;background:var(--ams-surface)}
#ams-registration-root .ams-reg-workspace{min-width:0;padding:0;border:0;border-radius:0;background:transparent}
#ams-registration-root .ams-reg-stage-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;margin-bottom:13px;padding-bottom:11px;border-bottom:1px solid var(--ams-border)}
#ams-registration-root .ams-reg-stage-head h3{margin:0;color:var(--ams-text);font-size:13px;font-weight:650}
#ams-registration-root .ams-reg-stage-head p{margin:3px 0 0;color:var(--ams-muted);font-size:10.5px;line-height:1.4}
#ams-registration-root .ams-reg-toolbar{display:grid;grid-template-columns:minmax(220px,1fr) auto;align-items:end;gap:8px;min-width:0}
#ams-registration-root .ams-reg-toolbar label{display:grid;gap:5px;min-width:0;margin:0;color:var(--ams-muted);font-size:10px;font-weight:650}
#ams-registration-root .ams-reg-toolbar :is(input,select){width:100%;max-width:100%;height:38px;box-sizing:border-box}
#ams-registration-root .ams-reg-toolbar .ams-head-actions{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
#ams-registration-root .ams-reg-toolbar .ams-btn{min-height:38px}
#ams-registration-root .ams-muted-note{margin:10px 0 0;padding:8px 10px;border-left:3px solid var(--ams-border-strong,var(--ams-border));background:var(--ams-surface-2);color:var(--ams-muted);font-size:10.5px;line-height:1.4}

#ams-registration-root .ams-reg-summary{margin-top:13px;padding:0;overflow:hidden;border:1px solid var(--ams-border);border-radius:6px;background:var(--ams-surface)}
#ams-registration-root .ams-reg-summary-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin:0;padding:11px 12px;border-bottom:1px solid var(--ams-border);background:var(--ams-surface-2)}
#ams-registration-root .ams-reg-summary-head h3{margin:0;font-size:13px;font-weight:650}
#ams-registration-root .ams-reg-summary-head p{margin:3px 0 0;color:var(--ams-muted);font-size:10px}
#ams-registration-root .ams-reg-summary-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:0;padding:2px 12px}
#ams-registration-root .ams-reg-summary-grid .ams-meta{min-width:0;padding:10px 8px;border:0;border-bottom:1px solid var(--ams-border);border-radius:0;background:transparent}
#ams-registration-root .ams-reg-summary-grid .ams-meta span{font-size:9px;font-weight:700;letter-spacing:.04em;text-transform:uppercase}
#ams-registration-root .ams-reg-summary-grid .ams-meta strong{margin-top:3px;font-size:11px;font-weight:600;overflow-wrap:anywhere}
#ams-registration-root .ams-reg-methods{display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-top:12px;padding-top:12px;border-top:1px solid var(--ams-border)}

#ams-registration-root form.ams-reg-form-shell{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px 13px;min-width:0;margin:0;padding:0;border:0}
#ams-registration-root .ams-reg-form-title{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin:0 0 2px;padding:0 0 11px;border-bottom:1px solid var(--ams-border)}
#ams-registration-root .ams-reg-form-title h3{margin:0;font-size:13px;font-weight:650}
#ams-registration-root .ams-reg-form-title p{margin:3px 0 0;color:var(--ams-muted);font-size:10.5px;line-height:1.4}
#ams-registration-root form.ams-reg-form-shell>label,#ams-registration-root .ams-reg-life-block label,#ams-registration-root #ams-reg-tagged-life-form>label{display:grid;align-content:start;gap:5px;min-width:0;color:var(--ams-muted);font-size:10px;font-weight:650}
#ams-registration-root form.ams-reg-form-shell :is(input,select,textarea),#ams-registration-root #ams-reg-tagged-life-form :is(input,select,textarea){width:100%;max-width:100%;box-sizing:border-box}
#ams-registration-root form.ams-reg-form-shell :is(input,select),#ams-registration-root #ams-reg-tagged-life-form :is(input,select){height:38px}
#ams-registration-root .ams-reg-life-block{margin:3px 0 0;padding:14px 0 0;border:0;border-top:1px solid var(--ams-border);border-radius:0;background:transparent}
#ams-registration-root .ams-reg-life-block h3{margin:0 0 11px;font-size:12px;font-weight:650}
#ams-registration-root .ams-reg-life-block .ams-form-grid{gap:10px 12px}
#ams-registration-root .ams-reg-source-note{display:flex;align-items:flex-start;gap:9px;padding:10px 11px;border:1px solid var(--ams-border);border-left:3px solid var(--reg-accent);border-radius:6px;background:var(--ams-surface-2);color:var(--ams-text);font-size:10.5px;line-height:1.45}
#ams-registration-root .ams-reg-source-note svg{width:15px;color:var(--reg-accent);flex:0 0 auto}
#ams-registration-root .ams-reg-locked{background:var(--ams-surface-2)!important;color:var(--ams-muted)}
#ams-registration-root .ams-reg-actions{display:flex;align-items:center;justify-content:flex-end;gap:7px;padding-top:3px}

#ams-registration-root .ams-lookup-result{min-width:0;min-height:0;margin-top:14px;padding:14px!important;border:1px solid var(--ams-border)!important;border-radius:6px!important;background:var(--ams-surface-2)!important;box-shadow:none!important}
#ams-registration-root .ams-lookup-result>.ams-section-head{margin:0 0 11px;padding:0 0 10px;border-bottom:1px solid var(--ams-border)}
#ams-registration-root .ams-lookup-result>.ams-section-head .ams-dot{display:none}
#ams-registration-root .ams-detail-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:1px;overflow:hidden;border:1px solid var(--ams-border);border-radius:6px;background:var(--ams-border)}
#ams-registration-root .ams-detail-grid .ams-meta{min-width:0;padding:9px 10px;background:var(--ams-surface)}
#ams-registration-root #ams-reg-tagged-life-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 12px;margin-top:13px;padding-top:13px;border-top:1px solid var(--ams-border)}
#ams-registration-root .ams-availability-banner{border-radius:6px}

#ams-registration-root [data-reg-panel="recent"]>.ams-table-card{margin:0;border:0!important;border-radius:0!important;box-shadow:none!important}
#ams-registration-root [data-reg-panel="recent"] .ams-table-wrap{width:100%;max-width:100%;min-width:0;overflow-x:hidden!important}
#ams-registration-root [data-reg-panel="recent"] table{display:table!important;width:100%!important;max-width:100%!important;min-width:0!important;table-layout:fixed!important;border-collapse:collapse!important}
#ams-registration-root [data-reg-panel="recent"] :is(thead,tbody){width:auto!important}
#ams-registration-root [data-reg-panel="recent"] thead{display:table-header-group!important}
#ams-registration-root [data-reg-panel="recent"] tbody{display:table-row-group!important}
#ams-registration-root [data-reg-panel="recent"] tr{display:table-row!important;width:auto!important;margin:0!important;padding:0!important;border:0!important;border-radius:0!important;background:transparent!important}
html[data-ams-ui="production-v2"] #ams-registration-root [data-reg-panel="recent"] :is(th,td){display:table-cell!important;width:auto!important;min-width:0!important;padding:9px 8px!important;border-bottom:1px solid var(--ams-border)!important;font-size:10.5px!important;line-height:1.35;overflow-wrap:anywhere;vertical-align:middle;white-space:normal!important}
html[data-ams-ui="production-v2"] #ams-registration-root [data-reg-panel="recent"] th{height:36px!important;padding-block:0!important;background:var(--ams-surface-2)!important;color:var(--ams-muted)!important;font-size:9px!important;font-weight:700!important;letter-spacing:.055em!important;text-transform:uppercase}
#ams-registration-root [data-reg-panel="recent"] td:before{display:none!important;content:none!important}
#ams-registration-root [data-reg-panel="recent"] td.ams-empty{display:table-cell!important;height:78px!important;min-height:0!important;padding:18px!important;border:0!important;border-radius:0!important;background:var(--ams-surface)!important;text-align:center!important}

@media(max-width:980px){
  #ams-registration-root .ams-reg-operation-layout{grid-template-columns:1fr}
  #ams-registration-root .ams-reg-source-panel{border-right:0;border-bottom:1px solid var(--ams-border)}
  #ams-registration-root .ams-reg-source-grid,#ams-registration-root .ams-reg-source-grid.two{grid-template-columns:repeat(3,minmax(0,1fr))}
  #ams-registration-root .ams-reg-source-grid.two{grid-template-columns:repeat(2,minmax(0,1fr))}
  #ams-registration-root .ams-reg-source{border-right:1px solid var(--ams-border);border-bottom:0}
  #ams-registration-root .ams-reg-source:last-child{border-right:0}
}
@media(max-width:760px){
  #ams-registration-root .ams-reg-page-head{align-items:flex-start;flex-direction:column}
  #ams-registration-root .ams-reg-page-head>.ams-btn{width:100%}
  #ams-registration-root .ams-reg-source-grid,#ams-registration-root .ams-reg-source-grid.two{grid-template-columns:1fr}
  #ams-registration-root .ams-reg-source{border-right:0;border-bottom:1px solid var(--ams-border)}
  #ams-registration-root .ams-reg-source:last-child{border-bottom:0}
  #ams-registration-root form.ams-reg-form-shell,#ams-registration-root #ams-reg-tagged-life-form{grid-template-columns:1fr}
  #ams-registration-root form.ams-reg-form-shell .full,#ams-registration-root #ams-reg-tagged-life-form .full{grid-column:1}
  #ams-registration-root .ams-reg-summary-grid,#ams-registration-root .ams-detail-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
  #ams-registration-root [data-reg-panel="recent"] :is(th,td):nth-child(5),#ams-registration-root [data-reg-panel="recent"] :is(th,td):nth-child(6){display:none!important}
}
@media(max-width:560px){
  #ams-registration-root{gap:14px!important}
  #ams-registration-root .ams-reg-tabs{grid-template-columns:1fr;padding:0!important}
  #ams-registration-root .ams-reg-tabs>button{justify-content:flex-start;padding-inline:14px}
  #ams-registration-root .ams-reg-stage{padding:13px}
  #ams-registration-root .ams-reg-toolbar{grid-template-columns:1fr}
  #ams-registration-root .ams-reg-summary-grid,#ams-registration-root .ams-detail-grid{grid-template-columns:1fr}
  #ams-registration-root .ams-reg-actions{justify-content:stretch}
  #ams-registration-root .ams-reg-actions .ams-btn{width:100%}
  #ams-registration-root [data-reg-panel="recent"] :is(th,td):nth-child(4),#ams-registration-root [data-reg-panel="recent"] :is(th,td):nth-child(7){display:none!important}
  html[data-ams-ui="production-v2"] #ams-registration-root [data-reg-panel="recent"] :is(th,td){padding:7px 4px!important;font-size:9px!important}
}
</style>

<div class="ams-reg-flow" id="ams-registration-root">
    <header class="ams-reg-page-head">
        <div><span class="ams-reg-eyebrow">Asset control</span><h1>Asset registration</h1><p>Create the authoritative asset record before it becomes available for assignment and tracking.</p></div>
        <button type="button" class="ams-btn ams-btn-secondary" id="ams-reg-refresh"><span data-icon="refresh-cw"></span>Refresh sources</button>
    </header>
    <div class="ams-segmented ams-reg-tabs" role="tablist" aria-label="Registration type">
        <button type="button" class="is-active" data-reg-tab="physical" role="tab" aria-selected="true"><span data-icon="package-check"></span>Physical Assets</button>
        <button type="button" data-reg-tab="digital" role="tab" aria-selected="false"><span data-icon="cloud"></span>Digital Assets</button>
        <button type="button" data-reg-tab="recent" role="tab" aria-selected="false"><span data-icon="history"></span>Recently Registered</button>
    </div>

    <section class="ams-section" data-reg-panel="physical">
        <div class="ams-section-head">
            <span class="ams-dot green"></span>
            <div>
                <h2>Physical asset registration</h2>
                <p>Select where the asset information comes from. API lookup is available only for physical assets.</p>
            </div>
        </div>

        <div class="ams-reg-operation-layout">
        <aside class="ams-reg-source-panel">
            <div class="ams-reg-source-panel-head"><span class="ams-reg-kicker">Registration source</span><h3>Choose how to identify the asset</h3><p>The selected source controls the workspace.</p></div>
            <div class="ams-reg-source-grid" role="group" aria-label="Physical registration source">
                <button type="button" class="ams-reg-source is-active" data-physical-source="api">
                    <span class="ams-reg-source-icon" data-icon="scan-line"></span>
                    <span class="ams-reg-source-copy"><strong>Asset ID / Tag lookup</strong><small>Fetch an existing master record using its Asset ID, QR, or Tag ID.</small></span>
                    <span class="ams-reg-source-check"><span data-icon="check"></span></span>
                </button>
                <button type="button" class="ams-reg-source" data-physical-source="procurement">
                    <span class="ams-reg-source-icon" data-icon="shopping-cart"></span>
                    <span class="ams-reg-source-copy"><strong>From procurement</strong><small>Import a received purchase and register the individual physical unit.</small></span>
                    <span class="ams-reg-source-check"><span data-icon="check"></span></span>
                </button>
                <button type="button" class="ams-reg-source" data-physical-source="manual">
                    <span class="ams-reg-source-icon" data-icon="pencil"></span>
                    <span class="ams-reg-source-copy"><strong>Manual registration</strong><small>Create the record directly when no procurement or API identity exists.</small></span>
                    <span class="ams-reg-source-check"><span data-icon="check"></span></span>
                </button>
            </div>
        </aside>

        <div class="ams-reg-stage">

        <div class="ams-reg-workspace" data-physical-panel="api">
            <div class="ams-reg-stage-head"><div><h3>Find physical asset</h3><p>Scan or enter the existing identity to load the authoritative master record.</p></div></div>
            <div class="ams-reg-toolbar">
                <label><span>Asset ID / Tag Lookup *</span><input type="text" id="ams-reg-physical-identity" placeholder="Scan or enter the existing asset identity" autocomplete="off"></label>
                <div class="ams-head-actions">
                    <button type="button" class="ams-btn ams-btn-primary" id="ams-reg-physical-lookup"><span data-icon="search"></span>Fetch Asset</button>
                    <button type="button" class="ams-btn ams-btn-secondary" id="ams-reg-physical-clear">Clear</button>
                </div>
            </div>
            <p class="ams-muted-note">Registration creates an available AMS asset. It does not assign the asset to an employee.</p>
        </div>

        <div class="ams-reg-workspace" data-physical-panel="procurement" hidden>
            <div class="ams-reg-stage-head"><div><h3>Register a received procurement unit</h3><p>Select a completed receipt, then identify the exact unit being registered.</p></div></div>
            <div class="ams-reg-toolbar">
                <label><span>Received procurement case *</span>
                    <select id="ams-reg-physical-procurement"><option value="">Loading eligible cases…</option></select>
                </label>
                <button type="button" class="ams-btn ams-btn-primary" id="ams-reg-load-physical-procurement"><span data-icon="download"></span>Fetch Details</button>
            </div>
            <div id="ams-reg-physical-procurement-summary" class="ams-reg-summary" hidden></div>
            <div id="ams-reg-physical-procurement-methods" class="ams-reg-methods" hidden>
                <button type="button" class="ams-btn ams-btn-secondary" data-proc-physical-method="api"><span data-icon="scan-line"></span>Use API / Tag Identity</button>
                <button type="button" class="ams-btn ams-btn-secondary" data-proc-physical-method="manual"><span data-icon="square-pen"></span>Enter Unit Manually</button>
            </div>
            <div id="ams-reg-procurement-api" class="ams-reg-form-shell" hidden>
                <div class="ams-reg-toolbar">
                    <label><span>Asset ID / Tag Lookup *</span><input type="text" id="ams-reg-procurement-physical-identity" placeholder="Scan the received unit"></label>
                    <button type="button" class="ams-btn ams-btn-primary" id="ams-reg-procurement-physical-lookup"><span data-icon="search"></span>Fetch Unit</button>
                </div>
            </div>
        </div>

        <form id="ams-reg-physical-manual-form" class="ams-form-grid ams-reg-form-shell" hidden>
            <input type="hidden" name="procurement_id">
            <input type="hidden" name="source_module">
            <input type="hidden" name="source_reference">
            <input type="hidden" name="erp_request_id">
            <input type="hidden" name="erp_request_no">
            <div class="full ams-reg-form-title">
                <div><h3 id="ams-reg-physical-manual-title">Manual physical asset details</h3><p>Enter the identity and lifecycle information for one physical asset.</p></div>
            </div>
            <label><span>Asset Name *</span><input type="text" name="asset_name" required placeholder="e.g. 2 Ton Split AC" data-source-lock></label>
            <label><span>Category *</span>
                <select name="category" required data-source-lock>
                    <option value="">Select category</option>
                    <option>IT Hardware</option><option>Furniture</option><option>Facility Equipment</option>
                    <option>Office Equipment</option><option>Network / Infrastructure</option><option>Other Physical Asset</option>
                </select>
            </label>
            <label><span>Tag ID</span><input type="text" name="tag_id" maxlength="80" placeholder="Leave blank to generate AMS-TAG-…"></label>
            <label><span>Manufacturer</span><input type="text" name="manufacturer" data-source-lock></label>
            <label><span>Model</span><input type="text" name="model" data-source-lock></label>
            <label><span>Serial Number</span><input type="text" name="serial_number"></label>
            <label><span>Department</span><input type="text" name="department_name" data-source-lock></label>
            <label><span>Location</span><input type="text" name="location_name" placeholder="Building / Floor / Room"></label>
            <label class="full"><span>Notes</span><textarea name="notes" rows="2" placeholder="Condition, accessories and installation notes"></textarea></label>

            <div class="full ams-reg-life-block">
                <h3>Warranty</h3>
                <div class="ams-form-grid">
                    <label><span>Provider</span><input type="text" name="warranty_provider" data-source-lock></label>
                    <label><span>Status</span><input type="text" name="warranty_status" data-source-lock></label>
                    <label><span>Start Date</span><input type="date" name="warranty_start" data-source-lock></label>
                    <label><span>End Date</span><input type="date" name="warranty_end" data-source-lock></label>
                </div>
            </div>
            <div class="full ams-reg-life-block">
                <h3>Scheduled maintenance</h3>
                <div class="ams-form-grid">
                    <label><span>Maintenance required</span>
                        <select name="maintenance_required" id="ams-reg-maint-required">
                            <option value="0">No</option>
                            <option value="1">Yes</option>
                        </select>
                    </label>
                    <label><span>Frequency</span>
                        <select name="maintenance_frequency">
                            <option value="monthly">Monthly</option>
                            <option value="quarterly" selected>Quarterly</option>
                            <option value="half_yearly">Half-yearly</option>
                            <option value="annual">Annual</option>
                            <option value="custom">Custom</option>
                        </select>
                    </label>
                    <label><span>Custom interval (days)</span><input type="number" min="1" name="maintenance_interval_days" placeholder="e.g. 45"></label>
                    <label><span>Maintenance start date</span><input type="date" name="maintenance_start"></label>
                    <label><span>Last maintenance date</span><input type="date" name="last_maintenance"></label>
                    <label><span>Next maintenance date</span><input type="date" name="next_maintenance"></label>
                    <label><span>Reminder (days before)</span><input type="number" min="1" name="maintenance_reminder_days" value="7"></label>
                    <label><span>Preferred service provider</span><input type="text" name="maintenance_provider" placeholder="Optional"></label>
                    <label><span>Estimated cost</span><input type="number" step="0.01" name="maintenance_estimated_cost" placeholder="0.00"></label>
                    <label class="full"><span>Checklist / instructions</span><textarea name="maintenance_instructions" rows="2" placeholder="Optional service checklist"></textarea></label>
                </div>
            </div>
            <div class="full ams-reg-actions">
                <button type="submit" class="ams-btn ams-btn-primary" id="ams-reg-physical-manual-submit"><span data-icon="badge-plus"></span>Register Physical Asset</button>
            </div>
        </form>

        <div id="ams-reg-physical-result" class="ams-lookup-result" hidden>
            <div class="ams-section-head">
                <span class="ams-dot green"></span>
                <div><h2 id="ams-reg-physical-title">Asset preview</h2><p id="ams-reg-physical-subtitle"></p></div>
            </div>
            <div class="ams-detail-grid" id="ams-reg-physical-grid"></div>
            <form id="ams-reg-tagged-life-form" class="ams-form-grid">
                <label><span>Warranty Provider</span><input type="text" name="warranty_provider"></label>
                <label><span>Warranty Status</span><input type="text" name="warranty_status"></label>
                <label><span>Warranty Start</span><input type="date" name="warranty_start"></label>
                <label><span>Warranty End</span><input type="date" name="warranty_end"></label>
                <label><span>Maintenance required</span>
                    <select name="maintenance_required"><option value="0">No</option><option value="1">Yes</option></select>
                </label>
                <label><span>Frequency</span>
                    <select name="maintenance_frequency">
                        <option value="monthly">Monthly</option>
                        <option value="quarterly" selected>Quarterly</option>
                        <option value="half_yearly">Half-yearly</option>
                        <option value="annual">Annual</option>
                        <option value="custom">Custom</option>
                    </select>
                </label>
                <label><span>Custom interval (days)</span><input type="number" min="1" name="maintenance_interval_days" placeholder="e.g. 45"></label>
                <label><span>Maintenance start date</span><input type="date" name="maintenance_start"></label>
                <label><span>Last maintenance date</span><input type="date" name="last_maintenance"></label>
                <label><span>Next Maintenance</span><input type="date" name="next_maintenance"></label>
                <label><span>Reminder (days before)</span><input type="number" min="1" name="maintenance_reminder_days" value="7"></label>
                <label><span>Preferred provider</span><input type="text" name="maintenance_provider"></label>
                <label><span>Estimated cost</span><input type="number" step="0.01" name="maintenance_estimated_cost" placeholder="0.00"></label>
                <label class="full"><span>Checklist / instructions</span><textarea name="maintenance_instructions" rows="2" placeholder="Optional service checklist"></textarea></label>
            </form>
            <div class="ams-availability-banner" id="ams-reg-physical-banner" hidden></div>
            <div class="ams-admin-review-actions" id="ams-reg-physical-actions"></div>
        </div>
        </div>
        </div>
    </section>

    <section class="ams-section" data-reg-panel="digital" hidden>
        <div class="ams-section-head">
            <span class="ams-dot blue"></span>
            <div>
                <h2>Digital asset registration</h2>
                <p>Digital assets are registered from an activated procurement or entered manually. There is no API-based digital registration.</p>
            </div>
        </div>

        <div class="ams-reg-operation-layout">
        <aside class="ams-reg-source-panel">
            <div class="ams-reg-source-panel-head"><span class="ams-reg-kicker">Registration source</span><h3>Choose how to create the record</h3><p>Digital assets do not use the physical Asset ID API.</p></div>
            <div class="ams-reg-source-grid two" role="group" aria-label="Digital registration source">
                <button type="button" class="ams-reg-source is-active" data-digital-source="procurement">
                    <span class="ams-reg-source-icon" data-icon="shopping-cart"></span>
                    <span class="ams-reg-source-copy"><strong>From procurement</strong><small>Import a Finance-approved, paid, and activated subscription.</small></span>
                    <span class="ams-reg-source-check"><span data-icon="check"></span></span>
                </button>
                <button type="button" class="ams-reg-source" data-digital-source="manual">
                    <span class="ams-reg-source-icon" data-icon="pencil"></span>
                    <span class="ams-reg-source-copy"><strong>Manual registration</strong><small>Register an existing license, SaaS plan, cloud resource, or access record.</small></span>
                    <span class="ams-reg-source-check"><span data-icon="check"></span></span>
                </button>
            </div>
        </aside>

        <div class="ams-reg-stage">

        <div class="ams-reg-workspace" data-digital-panel="procurement">
            <div class="ams-reg-stage-head"><div><h3>Import activated digital asset</h3><p>Select a procurement case that has completed approval, payment, and activation.</p></div></div>
            <div class="ams-reg-toolbar">
                <label><span>Activated digital procurement *</span>
                    <select id="ams-reg-digital-procurement"><option value="">Loading eligible cases…</option></select>
                </label>
                <button type="button" class="ams-btn ams-btn-primary" id="ams-reg-load-digital-procurement"><span data-icon="download"></span>Fetch Details</button>
            </div>
            <div id="ams-reg-digital-procurement-summary" class="ams-reg-summary" hidden></div>
        </div>

        <div class="ams-reg-source-note" data-digital-panel="manual" hidden>
            <span data-icon="info"></span><span>Use manual registration only for an existing digital asset outside procurement. No external asset API is called.</span>
        </div>

        <form id="ams-reg-digital-form" class="ams-form-grid ams-reg-form-shell" hidden>
            <input type="hidden" name="procurement_id">
            <input type="hidden" name="source_module">
            <input type="hidden" name="source_reference">
            <input type="hidden" name="erp_request_id">
            <input type="hidden" name="erp_request_no">
            <div class="full ams-reg-form-title">
                <div><h3 id="ams-reg-digital-form-title">Digital asset details</h3><p>Registration creates an unassigned digital asset and its renewal schedule.</p></div>
            </div>
            <label><span>Asset Name *</span><input type="text" name="asset_name" required data-source-lock placeholder="e.g. Microsoft 365"></label>
            <label><span>Category *</span>
                <select name="category" required data-source-lock>
                    <option value="">Select category</option>
                    <option>Software License</option><option>SaaS Subscription</option><option>Cloud Resource</option>
                    <option>User Account / Application Access</option><option>Digital Certificate</option>
                    <option>Domain / Hosting</option><option>API / Developer Access</option>
                    <option>Security / VPN Access</option><option>Data / Database Access</option><option>Other Digital Asset</option>
                </select>
            </label>
            <label><span>Product / Service</span><input type="text" name="product_service" data-source-lock></label>
            <label><span>Plan / Edition *</span><input type="text" name="plan_edition" required data-source-lock></label>
            <label><span>Service Provider</span><input type="text" name="provider_vendor" placeholder="Microsoft, Adobe, AWS…"></label>
            <label><span>License / Subscription Reference *</span><input type="text" name="license_reference" required data-source-lock></label>
            <label><span>Admin / Billing Account</span><input type="text" name="account_reference" data-source-lock></label>
            <label><span>Number of Seats *</span><input type="number" name="number_of_seats" min="1" value="1" required data-source-lock></label>
            <label><span>Plan Start Date</span><input type="date" name="activation_date" data-source-lock></label>
            <label><span>Plan End / Renewal Date *</span><input type="date" name="renewal_date" required data-source-lock></label>
            <label><span>Billing Frequency</span>
                <select name="billing_frequency" data-source-lock>
                    <option value="">Select frequency</option><option>Monthly</option><option>Quarterly</option>
                    <option>Annual</option><option>One-time / Perpetual</option>
                </select>
            </label>
            <label><span>Renewal / purchase cost</span><input type="number" step="0.01" min="0" name="purchase_amount" data-source-lock placeholder="0.00"></label>
            <label><span>Renewal cost (override)</span><input type="number" step="0.01" min="0" name="renewal_cost" placeholder="Optional; defaults to purchase amount"></label>
            <label><span>Renewal reminder (days before)</span><input type="number" min="1" name="renewal_reminder_days" value="30"></label>
            <label><span>Currency</span><input type="text" name="currency" value="INR" data-source-lock></label>
            <label><span>Finance Reference</span><input type="text" name="finance_reference" data-source-lock></label>
            <label><span>Assigned Email (optional)</span><input type="email" name="assigned_email"></label>
            <label class="ams-check"><input type="checkbox" name="auto_renewal" value="1" data-source-lock><span>Auto renewal enabled</span></label>
            <label class="full"><span>Notes</span><textarea name="notes" rows="3"></textarea></label>
            <div class="full ams-reg-actions">
                <button type="submit" class="ams-btn ams-btn-primary"><span data-icon="badge-plus"></span>Register Digital Asset</button>
            </div>
        </form>
        </div>
        </div>
    </section>

    <section class="ams-section" data-reg-panel="recent" hidden>
        <div class="ams-section-head">
            <span class="ams-dot blue"></span>
            <div><h2>Recently registered</h2><p>Assets that passed the registration gate and are now available in Asset Tracking.</p></div>
        </div>
        <?php ams_table_shell('ams-reg-recent-rows', array('Registration ID', 'Asset ID', 'Name', 'Nature', 'Registered By', 'Registered Date', 'Assignment', 'Action')); ?>
    </section>
</div>
