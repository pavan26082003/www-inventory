<?php require_once __DIR__ . '/_helpers.php'; ?>

<style>
#ams-assignment-root{--asg-accent:var(--ams-primary);--asg-accent-soft:var(--ams-primary-soft);display:grid!important;gap:18px!important;width:100%;max-width:100%;min-width:0;overflow-x:hidden}
#ams-assignment-root .ams-assignment-page-head{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;min-width:0}
#ams-assignment-root .ams-assignment-page-head>div{min-width:0}
#ams-assignment-root .ams-assignment-eyebrow,#ams-assignment-root .ams-assignment-kicker{display:block;color:var(--asg-accent);font-size:10px;font-weight:700;letter-spacing:.105em;line-height:1.2;text-transform:uppercase}
#ams-assignment-root .ams-assignment-page-head h1{margin:5px 0 0;color:var(--ams-text);font-size:27px;font-weight:650;letter-spacing:-.025em;line-height:1.12}
#ams-assignment-root .ams-assignment-page-head p{max-width:780px;margin:6px 0 0;color:var(--ams-muted);font-size:13px;line-height:1.45}
#ams-assignment-root .ams-assignment-page-head>.ams-btn{min-height:36px;flex:0 0 auto}

#ams-assignment-root .ams-assignment-panel{min-width:0;overflow:hidden;border:1px solid var(--ams-border);border-radius:8px;background:var(--ams-surface);box-shadow:none}
#ams-assignment-root .ams-assignment-panel-head{display:flex;align-items:center;justify-content:space-between;gap:16px;min-height:76px;padding:14px 16px;border-bottom:1px solid var(--ams-border)}
#ams-assignment-root .ams-assignment-panel-title{display:flex;align-items:center;gap:11px;min-width:0}
#ams-assignment-root .ams-assignment-panel-icon{display:grid;width:34px;height:34px;flex:0 0 auto;place-items:center;border-radius:6px;background:var(--asg-accent-soft);color:var(--asg-accent)}
#ams-assignment-root .ams-assignment-panel-icon svg{width:16px;height:16px}
#ams-assignment-root .ams-assignment-panel-head h2{margin:4px 0 0;color:var(--ams-text);font-size:15px;font-weight:650;line-height:1.25}
#ams-assignment-root .ams-assignment-panel-head p{margin:3px 0 0;color:var(--ams-muted);font-size:11.5px;line-height:1.35}
#ams-assignment-root .ams-assignment-count{display:inline-flex;min-height:26px;align-items:center;padding:3px 8px;border:1px solid var(--ams-border);border-radius:5px;background:var(--ams-surface-2);color:var(--ams-muted);font-size:10.5px;font-weight:600;white-space:nowrap}

#ams-assignment-root .ams-assignment-mode-list{display:grid;grid-template-columns:1fr;min-width:0}
#ams-assignment-root .ams-assignment-mode{display:grid;grid-template-columns:36px minmax(0,1fr) auto;align-items:center;gap:12px;width:100%;min-width:0;min-height:78px;padding:12px 16px;border:0;border-bottom:1px solid var(--ams-border);border-radius:0;background:var(--ams-surface);color:var(--ams-text);box-shadow:none;text-align:left;cursor:pointer;transition:background-color var(--transition)}
#ams-assignment-root .ams-assignment-mode:last-child{border-bottom:0}
#ams-assignment-root .ams-assignment-mode:hover{background:var(--ams-surface-2)}
#ams-assignment-root .ams-assignment-mode:focus-visible{outline:2px solid var(--asg-accent);outline-offset:-2px}
#ams-assignment-root .ams-assignment-mode-icon{display:grid;width:36px;height:36px;place-items:center;border-radius:6px;background:var(--ams-surface-2);color:var(--ams-muted)}
#ams-assignment-root .ams-assignment-mode:hover .ams-assignment-mode-icon{background:var(--asg-accent-soft);color:var(--asg-accent)}
#ams-assignment-root .ams-assignment-mode-icon svg{width:17px;height:17px}
#ams-assignment-root .ams-assignment-mode-copy{min-width:0}
#ams-assignment-root .ams-assignment-mode-copy small{display:block;color:var(--asg-accent);font-size:9px;font-weight:700;letter-spacing:.075em;line-height:1.2;text-transform:uppercase}
#ams-assignment-root .ams-assignment-mode-copy strong{display:block;margin-top:4px;font-size:12.5px;font-weight:650;line-height:1.3}
#ams-assignment-root .ams-assignment-mode-copy span{display:block;margin-top:3px;color:var(--ams-muted);font-size:10.5px;line-height:1.4}
#ams-assignment-root .ams-assignment-mode-action{display:inline-flex;align-items:center;gap:5px;color:var(--asg-accent);font-size:10.5px;font-weight:650;white-space:nowrap}
#ams-assignment-root .ams-assignment-mode-action svg{width:14px;height:14px}
#ams-assignment-root .ams-assignment-panel-note{display:flex;align-items:flex-start;gap:8px;padding:10px 16px;border-top:1px solid var(--ams-border);background:var(--ams-surface-2);color:var(--ams-muted);font-size:10px;line-height:1.4}
#ams-assignment-root .ams-assignment-panel-note svg{width:14px;height:14px;flex:0 0 auto;margin-top:1px;color:var(--asg-accent)}

#ams-assignment-dialog{--asg-accent:var(--ams-primary);--asg-accent-soft:var(--ams-primary-soft);width:min(820px,calc(100vw - 32px))!important;max-width:820px!important;max-height:min(820px,calc(100dvh - 32px))!important;overflow:hidden!important;border-radius:8px!important}
#ams-assignment-dialog>form{display:grid;grid-template-rows:auto minmax(0,1fr) auto;width:100%;max-height:min(820px,calc(100dvh - 32px));overflow:hidden}
#ams-assignment-dialog [hidden]{display:none!important}
#ams-assignment-dialog .ams-review-dialog-header{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;min-height:78px;padding:15px 18px;border-bottom:1px solid var(--ams-border);background:var(--ams-surface)}
#ams-assignment-dialog .ams-review-dialog-header h2{margin:4px 0 0;color:var(--ams-text);font-size:18px;font-weight:650;letter-spacing:-.015em;line-height:1.25}
#ams-assignment-dialog .ams-review-dialog-header p{margin:4px 0 0;color:var(--ams-muted);font-size:11px;line-height:1.4}
#ams-assignment-dialog .ams-review-dialog-body{display:grid;align-content:start;min-width:0;padding:0!important;overflow-y:auto!important;overflow-x:hidden!important;background:var(--ams-surface-2)}
#ams-assignment-dialog .ams-assignment-form-section{min-width:0;border-bottom:1px solid var(--ams-border);background:var(--ams-surface)}
#ams-assignment-dialog .ams-assignment-form-section:last-child{border-bottom:0}
#ams-assignment-dialog .ams-assignment-form-section-head{display:flex;align-items:flex-start;gap:10px;padding:12px 18px;border-bottom:1px solid var(--ams-border);background:var(--ams-surface-2)}
#ams-assignment-dialog .ams-assignment-form-section-icon{display:grid;width:28px;height:28px;flex:0 0 auto;place-items:center;border-radius:5px;background:var(--asg-accent-soft);color:var(--asg-accent)}
#ams-assignment-dialog .ams-assignment-form-section-icon svg{width:14px;height:14px}
#ams-assignment-dialog .ams-assignment-form-section-head h3{margin:0;color:var(--ams-text);font-size:12px;font-weight:650;line-height:1.3}
#ams-assignment-dialog .ams-assignment-form-section-head p{margin:3px 0 0;color:var(--ams-muted);font-size:9.5px;line-height:1.35}
#ams-assignment-dialog .ams-assignment-form-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px 13px;min-width:0;padding:14px 18px}
#ams-assignment-dialog .ams-assignment-form-fields>.full,#ams-assignment-dialog .ams-assignment-form-fields>.ams-availability-banner,#ams-assignment-dialog #ams-assignment-dept-wrap{grid-column:1/-1}
#ams-assignment-dialog #ams-assignment-request-wrap[hidden]~#ams-assignment-scope-wrap{grid-column:1/-1}
#ams-assignment-dialog .ams-assignment-form-fields>label,#ams-assignment-dialog #ams-assignment-dept-wrap label{display:grid;align-content:start;gap:5px;min-width:0;color:var(--ams-muted);font-size:10px;font-weight:650}
#ams-assignment-dialog .ams-assignment-form-fields :is(input,select){width:100%;max-width:100%;height:38px;box-sizing:border-box}
#ams-assignment-dialog #ams-assignment-dept-wrap{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:11px 13px;min-width:0;margin:0;padding:0}
#ams-assignment-dialog #ams-assignment-dept-wrap .full{grid-column:1/-1}
#ams-assignment-dialog label small{display:block;margin-top:1px;color:var(--ams-muted);font-size:9.5px;font-weight:400;line-height:1.4}
#ams-assignment-dialog .ams-availability-banner{display:grid;gap:3px;min-width:0;margin:0;padding:10px 11px;border:1px solid var(--ams-border);border-left:3px solid var(--asg-accent);border-radius:6px;background:var(--ams-surface-2);color:var(--ams-text)}
#ams-assignment-dialog .ams-availability-banner strong{font-size:10.5px;font-weight:650}
#ams-assignment-dialog .ams-availability-banner span{font-size:9.5px;line-height:1.35;overflow-wrap:anywhere}
#ams-assignment-dialog .ams-assignment-asset-field{grid-column:1/-1}
#ams-assignment-dialog .ams-review-dialog-actions{display:flex;align-items:center;justify-content:flex-end;gap:7px;min-height:60px;padding:10px 18px;border-top:1px solid var(--ams-border);background:var(--ams-surface)}

@media(max-width:700px){
  #ams-assignment-root .ams-assignment-page-head{align-items:flex-start;flex-direction:column}
  #ams-assignment-root .ams-assignment-page-head>.ams-btn{width:100%}
  #ams-assignment-dialog .ams-assignment-form-fields,#ams-assignment-dialog #ams-assignment-dept-wrap{grid-template-columns:1fr}
  #ams-assignment-dialog .ams-assignment-form-fields>*,#ams-assignment-dialog #ams-assignment-dept-wrap .full{grid-column:1}
}
@media(max-width:520px){
  #ams-assignment-root{gap:14px!important}
  #ams-assignment-root .ams-assignment-panel-head{align-items:flex-start}
  #ams-assignment-root .ams-assignment-count{display:none}
  #ams-assignment-root .ams-assignment-mode{grid-template-columns:34px minmax(0,1fr);padding:11px 13px}
  #ams-assignment-root .ams-assignment-mode-action{display:none}
  #ams-assignment-dialog{width:100vw!important;max-width:none!important;height:100dvh!important;max-height:100dvh!important;margin:0;border-radius:0!important}
  #ams-assignment-dialog>form{height:100dvh;max-height:100dvh}
  #ams-assignment-dialog .ams-assignment-form-section-head,#ams-assignment-dialog .ams-assignment-form-fields{padding-inline:13px}
  #ams-assignment-dialog .ams-review-dialog-actions{align-items:stretch;flex-direction:column-reverse;padding:10px 13px}
  #ams-assignment-dialog .ams-review-dialog-actions .ams-btn{width:100%}
}
@media(prefers-reduced-motion:reduce){#ams-assignment-root *,#ams-assignment-dialog *{transition-duration:.01ms!important;animation-duration:.01ms!important;animation-iteration-count:1!important}}
</style>

<div id="ams-assignment-root">
    <header class="ams-assignment-page-head">
        <div><span class="ams-assignment-eyebrow">Requests &amp; custody</span><h1>Asset assignment</h1><p>Assign registered assets against approved requests or directly to an employee, department, or location.</p></div>
        <button type="button" class="ams-btn ams-btn-primary" id="ams-assignment-open"><span data-icon="user-check"></span>New assignment</button>
    </header>

    <section class="ams-assignment-panel" aria-labelledby="ams-assignment-method-title">
        <header class="ams-assignment-panel-head">
            <div class="ams-assignment-panel-title">
                <span class="ams-assignment-panel-icon"><span data-icon="route"></span></span>
                <div><span class="ams-assignment-kicker">Assignment method</span><h2 id="ams-assignment-method-title">Choose how to start</h2><p>Both methods use only available, registered assets.</p></div>
            </div>
            <span class="ams-assignment-count">2 methods</span>
        </header>

        <div class="ams-assignment-mode-list" id="ams-assignment-modes">
            <button type="button" class="ams-assignment-mode" data-assignment-mode="request">
                <span class="ams-assignment-mode-icon"><span data-icon="clipboard-check"></span></span>
                <span class="ams-assignment-mode-copy"><small>Request-linked</small><strong>Assign against an approved request</strong><span>Select an incomplete physical or digital request and fulfil it with a registered asset.</span></span>
                <span class="ams-assignment-mode-action">Continue<span data-icon="chevron-right"></span></span>
            </button>
            <button type="button" class="ams-assignment-mode" data-assignment-mode="manual">
                <span class="ams-assignment-mode-icon"><span data-icon="user-plus"></span></span>
                <span class="ams-assignment-mode-copy"><small>Direct assignment</small><strong>Assign without a request</strong><span>Choose an employee, department, or location and assign an available registered asset.</span></span>
                <span class="ams-assignment-mode-action">Continue<span data-icon="chevron-right"></span></span>
            </button>
        </div>

        <div class="ams-assignment-panel-note"><span data-icon="info"></span><span>Employee assignments write back to the Asset ID API where applicable. Department and location assignments require an accountability person.</span></div>
    </section>
</div>

<dialog class="ams-dialog ams-review-dialog" id="ams-assignment-dialog">
    <form method="dialog" id="ams-assignment-form">
        <header class="ams-review-dialog-header">
            <div><span class="ams-eyebrow">Asset assignment</span><h2 id="ams-assignment-title">Assign asset</h2><p id="ams-assignment-subtitle">Only AMS-registered available assets can be assigned.</p></div>
            <button type="button" class="ams-icon-btn" data-assignment-close aria-label="Close"><span data-icon="x"></span></button>
        </header>

        <div class="ams-review-dialog-body">
            <section class="ams-assignment-form-section">
                <header class="ams-assignment-form-section-head"><span class="ams-assignment-form-section-icon"><span data-icon="route"></span></span><div><h3>Assignment basis</h3><p>Select the request and custody scope that control this assignment.</p></div></header>
                <div class="ams-assignment-form-fields">
                    <label id="ams-assignment-request-wrap" hidden>
                        <span>Incomplete request</span>
                        <select name="request_id" id="ams-assignment-request-id"><option value="">Select request…</option></select>
                    </label>
                    <label id="ams-assignment-scope-wrap">
                        <span>Assignment scope</span>
                        <select name="assignment_scope" id="ams-assignment-scope">
                            <option value="employee">Employee</option>
                            <option value="department">Department</option>
                            <option value="location">Location</option>
                        </select>
                    </label>
                    <div id="ams-assignment-request-meta" class="ams-availability-banner" hidden></div>
                </div>
            </section>

            <section class="ams-assignment-form-section">
                <header class="ams-assignment-form-section-head"><span class="ams-assignment-form-section-icon"><span data-icon="map-pin"></span></span><div><h3>Custody and placement</h3><p>Identify the employee or shared location responsible for the asset.</p></div></header>
                <div class="ams-assignment-form-fields">
                    <label id="ams-assignment-employee-wrap" class="full" hidden>
                        <span>Employee</span>
                        <select name="employee_user_id" id="ams-assignment-employee"></select>
                    </label>

                    <div class="ams-form-grid" id="ams-assignment-dept-wrap" hidden>
                        <label><span>Department *</span><select id="ams-assignment-department" aria-label="Department"><option value="">Select department…</option></select></label>
                        <label><span>Branch</span><input type="text" id="ams-assignment-branch" maxlength="160" placeholder="Branch / site"></label>
                        <label><span>Location name</span><input type="text" id="ams-assignment-location" maxlength="180" placeholder="Lab / Meeting room"></label>
                        <label><span>Building</span><input type="text" id="ams-assignment-building" maxlength="160" placeholder="Main Building"></label>
                        <label><span>Floor</span><input type="text" id="ams-assignment-floor" maxlength="80" placeholder="3rd Floor"></label>
                        <label><span>Room / Area</span><input type="text" id="ams-assignment-room" maxlength="160" placeholder="302"></label>
                        <label class="full"><span>Full address</span><input type="text" id="ams-assignment-address" maxlength="500" placeholder="Complete site / postal address"></label>
                        <label class="full"><span>Accountability person (Head / Lead) *</span><select id="ams-assignment-head" aria-label="Accountability person"><option value="">Select department first…</option></select><small>Required for department or location assignment. Employee accountability is automatic.</small></label>
                    </div>
                </div>
            </section>

            <section class="ams-assignment-form-section">
                <header class="ams-assignment-form-section-head"><span class="ams-assignment-form-section-icon"><span data-icon="package-check"></span></span><div><h3>Asset selection</h3><p>Choose the registered asset that will enter active custody.</p></div></header>
                <div class="ams-assignment-form-fields">
                    <label class="ams-assignment-asset-field">
                        <span>Available registered asset</span>
                        <select name="asset_id" id="ams-assignment-asset" required></select>
                        <small id="ams-assignment-asset-hint">Only assets that can be assigned appear as selectable options.</small>
                    </label>
                </div>
            </section>
        </div>

        <footer class="ams-review-dialog-actions">
            <button type="button" class="ams-btn ams-btn-secondary" data-assignment-close>Cancel</button>
            <button type="submit" class="ams-btn ams-btn-primary"><span data-icon="user-check"></span>Assign asset</button>
        </footer>
    </form>
</dialog>
