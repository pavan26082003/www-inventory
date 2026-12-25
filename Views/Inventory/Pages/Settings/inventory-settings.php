<?php
$settingsUrl = site_url('api/v1/inventory/settings/inventory-settings');
$saveUrl = site_url('api/v1/inventory/settings/inventory-settings/save');
$resetUrl = site_url('api/v1/inventory/settings/inventory-settings/reset');
?>
<div class="inv-settings-page inv-settings-home" data-page="inventory-settings" data-settings-url="<?= esc($settingsUrl) ?>" data-save-url="<?= esc($saveUrl) ?>" data-reset-url="<?= esc($resetUrl) ?>">
    <style>
        .inv-settings-page,
        .inv-settings-page * { box-sizing: border-box; }
        .inv-settings-page { width: 100%; max-width: 100%; overflow-x: hidden; color: var(--inv-text); }
        .inv-set-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; margin-bottom: 16px; }
        .inv-set-title h2 { margin: 0; font-size: 20px; line-height: 1.2; font-weight: 600; color: var(--inv-text); }
        .inv-set-title p { margin: 5px 0 0; font-size: 13px; font-weight: 500; color: var(--inv-muted); max-width: 760px; }
        .inv-set-actions { display: flex; gap: 10px; flex-wrap: wrap; justify-content: flex-end; }
        .inv-set-btn { border: 1px solid var(--inv-control-border); background: var(--inv-surface); color: var(--inv-text-soft); border-radius: var(--inv-radius-sm); min-height: 36px; padding: 8px 12px; display: inline-flex; align-items: center; gap: 7px; font-size: 13px; font-weight: 500; white-space: nowrap; }
        .inv-set-btn svg { width: 16px; height: 16px; }
        .inv-set-btn.primary { background: var(--inv-primary); border-color: var(--inv-primary); color: var(--inv-surface); }
        .inv-set-btn:hover { background: var(--inv-primary-soft); border-color: var(--inv-border-strong); }
        .inv-set-btn.primary:hover { background: var(--inv-primary-hover); border-color: var(--inv-primary-hover); }
        .inv-set-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 14px; }
        .inv-set-kpi { min-width: 0; border: 1px solid var(--inv-border); background: var(--inv-surface); border-radius: var(--inv-radius-md); box-shadow: var(--inv-shadow-sm); padding: 14px; display: flex; align-items: center; gap: 12px; }
        .inv-set-kpi-icon { width: 38px; height: 38px; border-radius: var(--inv-radius-sm); display: grid; place-items: center; flex: 0 0 auto; }
        .inv-set-kpi-icon svg { width: 18px; height: 18px; }
        .inv-set-kpi span { display: block; font-size: 12px; font-weight: 500; color: var(--inv-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .inv-set-kpi strong { display: block; margin-top: 3px; font-size: 22px; line-height: 1; font-weight: 600; color: var(--inv-text); }
        .tone-blue { background: var(--inv-blue-soft); color: var(--inv-blue); }
        .tone-emerald { background: var(--inv-emerald-soft); color: var(--inv-emerald); }
        .tone-amber { background: var(--inv-amber-soft); color: var(--inv-amber); }
        .tone-red { background: var(--inv-red-soft); color: var(--inv-red); }
        .tone-cyan { background: var(--inv-cyan-soft); color: var(--inv-cyan); }
        .tone-violet { background: var(--inv-violet-soft); color: var(--inv-violet); }
        .tone-orange { background: var(--inv-orange-soft, var(--inv-amber-soft)); color: var(--inv-orange, var(--inv-amber)); }
        .tone-slate { background: var(--inv-slate-soft); color: var(--inv-slate); }
        .inv-set-layout { display: grid; grid-template-columns: minmax(0, 1fr) 330px; gap: 14px; align-items: start; }
        .inv-set-grid { min-width: 0; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .inv-set-card { min-width: 0; border: 1px solid var(--inv-border); background: var(--inv-surface); border-radius: var(--inv-radius-md); box-shadow: var(--inv-shadow-sm); overflow: hidden; }
        .inv-set-card-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 14px 12px; border-bottom: 1px solid var(--inv-border); }
        .inv-set-card-head h3 { margin: 0; display: flex; align-items: center; gap: 9px; font-size: 15px; font-weight: 600; color: var(--inv-text); }
        .inv-set-card-head h3 svg { width: 18px; height: 18px; color: var(--inv-muted); }
        .inv-set-card-head p { margin: 4px 0 0; font-size: 12px; color: var(--inv-muted); font-weight: 500; }
        .inv-set-card-body { padding: 12px 14px 14px; display: grid; gap: 10px; }
        .inv-setting-row { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 10px; border: 1px solid var(--inv-border); background: var(--inv-surface-soft); border-radius: var(--inv-radius-sm); min-width: 0; }
        .inv-setting-row .copy { min-width: 0; }
        .inv-setting-row strong { display: block; font-size: 13px; font-weight: 600; color: var(--inv-text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .inv-setting-row small { display: block; margin-top: 3px; color: var(--inv-muted); font-size: 12px; line-height: 1.35; }
        .inv-switch { position: relative; width: 42px; height: 24px; border: 0; border-radius: 999px; background: var(--inv-border-strong); flex: 0 0 auto; transition: background 0.18s ease; }
        .inv-switch::after { content: ""; position: absolute; width: 18px; height: 18px; border-radius: 50%; top: 3px; left: 3px; background: var(--inv-surface); box-shadow: var(--inv-shadow-sm); transition: transform 0.18s ease; }
        .inv-switch.is-on { background: var(--inv-emerald); }
        .inv-switch.is-on::after { transform: translateX(18px); }
        .inv-select, .inv-input { width: 100%; min-width: 0; height: 36px; border: 1px solid var(--inv-control-border); background: var(--inv-surface); color: var(--inv-text); border-radius: var(--inv-radius-sm); padding: 0 10px; font-size: 13px; outline: 0; }
        .inv-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .inv-field label { display: block; font-size: 12px; font-weight: 500; color: var(--inv-muted); margin-bottom: 5px; }
        .inv-policy-panel { position: sticky; top: 0; border: 1px solid var(--inv-border); background: var(--inv-surface); border-radius: var(--inv-radius-md); box-shadow: var(--inv-shadow-sm); padding: 14px; min-width: 0; }
        .inv-policy-panel h3 { margin: 0 0 5px; font-size: 15px; font-weight: 600; color: var(--inv-text); }
        .inv-policy-panel p { margin: 0 0 12px; color: var(--inv-muted); font-size: 12px; line-height: 1.45; }
        .inv-policy-list { display: grid; gap: 9px; }
        .inv-policy-item { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 9px; border: 1px solid var(--inv-border); border-radius: var(--inv-radius-sm); background: var(--inv-surface-soft); }
        .inv-policy-item span { min-width: 0; font-size: 12px; color: var(--inv-muted); font-weight: 500; }
        .inv-chip { display: inline-flex; align-items: center; gap: 4px; max-width: 100%; min-height: 24px; padding: 4px 8px; border-radius: var(--inv-radius-xs); font-size: 11px; font-weight: 600; white-space: nowrap; }
        .chip-emerald { background: var(--inv-emerald-soft); color: var(--inv-emerald); }
        .chip-amber { background: var(--inv-amber-soft); color: var(--inv-amber); }
        .chip-blue { background: var(--inv-blue-soft); color: var(--inv-blue); }
        .chip-red { background: var(--inv-red-soft); color: var(--inv-red); }
        .chip-slate { background: var(--inv-slate-soft); color: var(--inv-slate); }
        .inv-toast { position: fixed; right: 18px; bottom: 18px; z-index: 9999; transform: translateY(12px); opacity: 0; pointer-events: none; transition: all .2s ease; display: flex; align-items: center; gap: 8px; max-width: min(360px, calc(100vw - 32px)); padding: 10px 12px; border: 1px solid var(--inv-border); border-radius: var(--inv-radius-sm); background: var(--inv-surface); box-shadow: var(--inv-shadow-md); color: var(--inv-text); font-size: 13px; font-weight: 500; }
        .inv-toast.show { transform: translateY(0); opacity: 1; }
        .inv-toast svg { width: 16px; height: 16px; color: var(--inv-emerald); }
        @media (max-width: 1180px) { .inv-set-layout { grid-template-columns: 1fr; } .inv-policy-panel { position: static; } }
        @media (max-width: 980px) { .inv-set-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } .inv-set-grid { grid-template-columns: 1fr; } }
        @media (max-width: 640px) { .inv-set-head { flex-direction: column; } .inv-set-actions { width: 100%; justify-content: flex-start; } .inv-set-kpis { grid-template-columns: 1fr; } .inv-form-grid { grid-template-columns: 1fr; } .inv-setting-row { align-items: flex-start; } }
    </style>

    <div class="inv-set-head">
        <div class="inv-set-title">
            <h2>Inventory Settings</h2>
            <p>Control stock policies, reservation rules, tracking defaults, finance handoff, and operational safeguards for the Inventory module.</p>
        </div>
        <div class="inv-set-actions">
            <button class="inv-set-btn" type="button" data-settings-reset><i data-lucide="rotate-ccw"></i> Reset defaults</button>
            <button class="inv-set-btn primary" type="button" data-settings-save><i data-lucide="save"></i> Save settings</button>
        </div>
    </div>

    <div class="inv-set-kpis">
        <div class="inv-set-kpi"><div class="inv-set-kpi-icon tone-blue"><i data-lucide="shield-check"></i></div><div><span>Active policies</span><strong data-kpi="active_policies">--</strong></div></div>
        <div class="inv-set-kpi"><div class="inv-set-kpi-icon tone-emerald"><i data-lucide="lock-keyhole"></i></div><div><span>Protected actions</span><strong data-kpi="protected_actions">--</strong></div></div>
        <div class="inv-set-kpi"><div class="inv-set-kpi-icon tone-amber"><i data-lucide="clock"></i></div><div><span>Pending review</span><strong data-kpi="pending_review">--</strong></div></div>
        <div class="inv-set-kpi"><div class="inv-set-kpi-icon tone-cyan"><i data-lucide="link"></i></div><div><span>Finance sync</span><strong data-kpi="finance_sync">--</strong></div></div>
    </div>

    <div class="inv-set-layout">
        <div class="inv-set-grid">
            <section class="inv-set-card">
                <div class="inv-set-card-head"><div><h3><i data-lucide="package-check"></i> Stock Policy</h3><p>Controls quantity movement restrictions.</p></div><span class="inv-chip chip-emerald">Active</span></div>
                <div class="inv-set-card-body">
                    <div class="inv-setting-row"><div class="copy"><strong>Allow negative stock</strong><small>Prevent posting if available quantity is insufficient.</small></div><button class="inv-switch" type="button" aria-label="Allow negative stock" data-setting-bool="stock_policy.allow_negative_stock"></button></div>
                    <div class="inv-setting-row"><div class="copy"><strong>Require warehouse location</strong><small>Every stock voucher line must include zone/rack/bin.</small></div><button class="inv-switch is-on" type="button" aria-label="Require location" data-setting-bool="stock_policy.require_warehouse_location"></button></div>
                    <div class="inv-form-grid">
                        <div class="inv-field"><label>Default stock issue method</label><select class="inv-select" data-setting-select="stock_policy.default_stock_issue_method"><option value="fefo_expiry">FEFO for expiry items</option><option value="fifo">FIFO</option><option value="manual_picker">Manual picker</option></select></div>
                        <div class="inv-field"><label>Low stock severity</label><select class="inv-select" data-setting-select="stock_policy.low_stock_severity"><option value="below_reorder_point">Below reorder point</option><option value="below_minimum_level">Below minimum level</option><option value="zero_available">Zero available</option></select></div>
                    </div>
                </div>
            </section>

            <section class="inv-set-card">
                <div class="inv-set-card-head"><div><h3><i data-lucide="scan-line"></i> Tracking Defaults</h3><p>Batch, serial, expiry and warranty capture rules.</p></div><span class="inv-chip chip-blue">Controlled</span></div>
                <div class="inv-set-card-body">
                    <div class="inv-setting-row"><div class="copy"><strong>Batch required when enabled on item</strong><small>Tracked items cannot post without batch number.</small></div><button class="inv-switch is-on" type="button" data-setting-bool="tracking_defaults.batch_required_when_enabled"></button></div>
                    <div class="inv-setting-row"><div class="copy"><strong>Serial unique validation</strong><small>Prevents duplicate serial assignment during stock movement.</small></div><button class="inv-switch is-on" type="button" data-setting-bool="tracking_defaults.serial_unique_validation"></button></div>
                    <div class="inv-setting-row"><div class="copy"><strong>Expiry alert notifications</strong><small>Show warning before defined expiry window.</small></div><button class="inv-switch is-on" type="button" data-setting-bool="tracking_defaults.expiry_alert_notifications"></button></div>
                    <div class="inv-field"><label>Expiry alert window</label><select class="inv-select" data-setting-select="tracking_defaults.expiry_alert_window_days"><option value="30">30 days before expiry</option><option value="45">45 days before expiry</option><option value="60">60 days before expiry</option></select></div>
                </div>
            </section>

            <section class="inv-set-card">
                <div class="inv-set-card-head"><div><h3><i data-lucide="timer-reset"></i> Reservation Policy</h3><p>Rules for stock reservation and release.</p></div><span class="inv-chip chip-amber">Review</span></div>
                <div class="inv-set-card-body">
                    <div class="inv-setting-row"><div class="copy"><strong>Auto reserve after approval</strong><small>Approved requests reserve available stock automatically.</small></div><button class="inv-switch is-on" type="button" data-setting-bool="reservation_policy.auto_reserve_after_approval"></button></div>
                    <div class="inv-setting-row"><div class="copy"><strong>Release expired reservations</strong><small>Reservation unlocks after configured hold time.</small></div><button class="inv-switch is-on" type="button" data-setting-bool="reservation_policy.release_expired_reservations"></button></div>
                    <div class="inv-form-grid">
                        <div class="inv-field"><label>Default hold time</label><select class="inv-select" data-setting-select="reservation_policy.default_hold_time_hours"><option value="48">48 hours</option><option value="24">24 hours</option><option value="72">72 hours</option></select></div>
                        <div class="inv-field"><label>Shortage behavior</label><select class="inv-select" data-setting-select="reservation_policy.shortage_behavior"><option value="send_to_procurement">Send to procurement</option><option value="hold_pending">Hold as pending</option><option value="auto_reject">Auto reject</option></select></div>
                    </div>
                </div>
            </section>

            <section class="inv-set-card">
                <div class="inv-set-card-head"><div><h3><i data-lucide="badge-indian-rupee"></i> Finance Handoff</h3><p>Value postings sent to Finance module later.</p></div><span class="inv-chip chip-emerald">Sync on</span></div>
                <div class="inv-set-card-body">
                    <div class="inv-setting-row"><div class="copy"><strong>Send GRN value to Finance</strong><small>Stock In value handoff after voucher posting.</small></div><button class="inv-switch is-on" type="button" data-setting-bool="finance_handoff.send_grn_value_to_finance"></button></div>
                    <div class="inv-setting-row"><div class="copy"><strong>Send adjustment value</strong><small>Adjustment gain/loss value goes to Finance.</small></div><button class="inv-switch is-on" type="button" data-setting-bool="finance_handoff.send_adjustment_value"></button></div>
                    <div class="inv-setting-row"><div class="copy"><strong>Send COGS on dispatch</strong><small>Stock Out issue value later becomes finance entry.</small></div><button class="inv-switch" type="button" data-setting-bool="finance_handoff.send_cogs_on_dispatch"></button></div>
                </div>
            </section>
        </div>

        <aside class="inv-policy-panel">
            <h3>Policy health</h3>
            <p>These saved policies are loaded from Inventory settings and can be enforced before stock voucher posting.</p>
            <div class="inv-policy-list" data-policy-health>
                <div class="inv-policy-item"><span>Loading policies</span><b class="inv-chip chip-slate">--</b></div>
            </div>
        </aside>
    </div>
    <div class="inv-toast" data-toast><i data-lucide="check-circle"></i><span>Settings saved.</span></div>
    <script>
        (function(){
            var root = document.currentScript.closest('.inv-settings-page');
            if(!root || root.dataset.ready === '1') return; root.dataset.ready = '1';

            var urls = {
                get: root.getAttribute('data-settings-url') || '',
                save: root.getAttribute('data-save-url') || '',
                reset: root.getAttribute('data-reset-url') || ''
            };

            function icons(){ if(window.lucide && window.lucide.createIcons){ window.lucide.createIcons(); } }
            function qs(sel){ return root.querySelector(sel); }
            function qsa(sel){ return Array.prototype.slice.call(root.querySelectorAll(sel)); }
            function getPath(obj, path){
                return String(path || '').split('.').reduce(function(acc, key){ return acc && Object.prototype.hasOwnProperty.call(acc, key) ? acc[key] : undefined; }, obj || {});
            }
            function setPath(obj, path, value){
                var keys = String(path || '').split('.');
                var cur = obj;
                keys.forEach(function(key, idx){
                    if(idx === keys.length - 1){ cur[key] = value; return; }
                    if(!cur[key] || typeof cur[key] !== 'object'){ cur[key] = {}; }
                    cur = cur[key];
                });
            }
            function withContext(url){ var p = new URLSearchParams(window.location.search || ''); p.set('page','inventory-settings'); return url + '?' + p.toString(); }
            function requestJson(url, options){
                return fetch(url, Object.assign({headers:{'X-Requested-With':'XMLHttpRequest'}}, options || {}))
                    .then(function(res){
                        return res.json().catch(function(){ return {}; }).then(function(json){
                            if(!res.ok || json.success === false){ throw new Error(json.message || 'Request failed'); }
                            return json;
                        });
                    });
            }
            function postJson(url, payload){
                return requestJson(withContext(url), {
                    method: 'POST',
                    headers: {'X-Requested-With':'XMLHttpRequest','Content-Type':'application/json'},
                    body: JSON.stringify(payload || {})
                });
            }
            function toast(msg, tone){
                var t=qs('[data-toast]'); if(!t) return;
                var icon=t.querySelector('i');
                t.querySelector('span').textContent=msg;
                if(icon){ icon.setAttribute('data-lucide', tone === 'bad' ? 'alert-circle' : 'check-circle'); }
                t.classList.add('show');
                clearTimeout(toast.t);
                toast.t=setTimeout(function(){t.classList.remove('show');},2600);
                icons();
            }
            function setBusy(isBusy){
                qsa('[data-settings-save], [data-settings-reset]').forEach(function(btn){ btn.disabled = !!isBusy; btn.style.opacity = isBusy ? '0.72' : ''; });
            }
            function badgeClass(tone){ return 'inv-chip chip-' + (tone || 'slate'); }
            function collectSettings(){
                var payload = {};
                qsa('[data-setting-bool]').forEach(function(btn){ setPath(payload, btn.getAttribute('data-setting-bool'), btn.classList.contains('is-on')); });
                qsa('[data-setting-select]').forEach(function(el){
                    var val = el.value;
                    if(/_days$|_hours$/.test(el.getAttribute('data-setting-select') || '')){ val = Number(val || 0); }
                    setPath(payload, el.getAttribute('data-setting-select'), val);
                });
                return payload;
            }
            function applySettings(settings){
                settings = settings || {};
                qsa('[data-setting-bool]').forEach(function(btn){
                    var value = getPath(settings, btn.getAttribute('data-setting-bool'));
                    btn.classList.toggle('is-on', !!value);
                });
                qsa('[data-setting-select]').forEach(function(el){
                    var value = getPath(settings, el.getAttribute('data-setting-select'));
                    if(value !== undefined && value !== null){ el.value = String(value); }
                });
            }
            function applySummary(summary){
                summary = summary || {};
                ['active_policies','protected_actions','pending_review','finance_sync'].forEach(function(key){
                    var el = qs('[data-kpi="'+key+'"]');
                    if(el){ el.textContent = summary[key] !== undefined && summary[key] !== null ? summary[key] : '--'; }
                });
            }
            function renderPolicyHealth(rows){
                var box = qs('[data-policy-health]');
                if(!box) return;
                rows = Array.isArray(rows) ? rows : [];
                if(!rows.length){ box.innerHTML = '<div class="inv-policy-item"><span>No policy health data</span><b class="inv-chip chip-slate">--</b></div>'; return; }
                box.innerHTML = rows.map(function(row){
                    return '<div class="inv-policy-item"><span>'+String(row.label || 'Policy')+'</span><b class="'+badgeClass(row.tone)+'">'+String(row.value || '--')+'</b></div>';
                }).join('');
            }
            function applyResponse(data){
                data = data || {};
                applySettings(data.settings || {});
                applySummary(data.summary || {});
                renderPolicyHealth(data.policy_health || []);
                icons();
            }
            function loadSettings(){
                if(!urls.get) return;
                setBusy(true);
                requestJson(withContext(urls.get)).then(function(json){
                    applyResponse(json.data || {});
                }).catch(function(err){
                    console.error('Inventory settings load failed:', err);
                    toast(err.message || 'Unable to load Inventory settings.', 'bad');
                }).finally(function(){ setBusy(false); });
            }

            qsa('.inv-switch').forEach(function(btn){ btn.addEventListener('click', function(){ btn.classList.toggle('is-on'); }); });

            var save=qs('[data-settings-save]');
            if(save){
                save.addEventListener('click', function(){
                    setBusy(true);
                    postJson(urls.save, collectSettings()).then(function(json){
                        applyResponse(json.data || {});
                        toast(json.message || 'Inventory settings saved.');
                    }).catch(function(err){
                        console.error('Inventory settings save failed:', err);
                        toast(err.message || 'Unable to save Inventory settings.', 'bad');
                    }).finally(function(){ setBusy(false); });
                });
            }

            var reset=qs('[data-settings-reset]');
            if(reset){
                reset.addEventListener('click', function(){
                    setBusy(true);
                    postJson(urls.reset, {}).then(function(json){
                        applyResponse(json.data || {});
                        toast(json.message || 'Inventory settings reset to defaults.');
                    }).catch(function(err){
                        console.error('Inventory settings reset failed:', err);
                        toast(err.message || 'Unable to reset Inventory settings.', 'bad');
                    }).finally(function(){ setBusy(false); });
                });
            }

            loadSettings();
            icons();
        }());
    </script>
</div>
