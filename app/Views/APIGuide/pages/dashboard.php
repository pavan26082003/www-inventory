<?php
$dashboardDataUrl = trim((string) ($dashboardDataUrl ?? ''));

$isErpOwner = !empty($isErpOwner);
$dashboardRoleKey = $isErpOwner
    ? 'admin'
    : strtolower(trim((string) ($profileRealAccessType ?? 'customer')));
$showDashboardCatalogue = in_array($dashboardRoleKey, array('developer', 'admin'), true)
    && !empty($canManageAPIGuide);
?>

<style>
.ag-dashboard{max-width:1280px;margin:0 auto;padding-bottom:34px}
.ag-dashboard-hero{position:relative;overflow:hidden;display:flex;align-items:center;justify-content:space-between;gap:26px;padding:26px 28px;margin-bottom:18px;border:1px solid var(--theme-soft-border);border-radius:20px;background:linear-gradient(135deg,#fff 0%,var(--theme-soft-bg) 56%,#fff 100%)}
.ag-dashboard-hero:after{content:"";position:absolute;right:-72px;top:-96px;width:250px;height:250px;border-radius:50%;background:var(--theme-soft-bg);pointer-events:none}
.ag-dashboard-hero-copy{position:relative;z-index:1;min-width:0}.ag-dashboard-kicker{display:flex;align-items:center;gap:8px;margin:0 0 8px;color:var(--theme-soft-text);font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}.ag-dashboard-kicker:before{content:"";width:8px;height:8px;border-radius:50%;background:var(--theme-primary);box-shadow:0 0 0 4px var(--theme-focus-ring)}
.ag-dashboard-hero h1{margin:0 0 8px;color:#171127;font-size:30px;line-height:1.18;letter-spacing:-.02em}.ag-dashboard-hero p{max-width:690px;margin:0;color:#6b6477;font-size:13px;line-height:1.65}
.ag-dashboard-hero-actions{position:relative;z-index:1;display:flex;flex-wrap:wrap;justify-content:flex-end;align-items:center;gap:9px;max-width:560px}
.ag-dashboard-action{display:inline-flex;align-items:center;justify-content:center;min-height:36px;padding:8px 13px;border:1px solid #ded9e7;border-radius:10px;background:#fff;color:#372a4b;font-size:11px;font-weight:800;text-decoration:none;white-space:nowrap;cursor:pointer;font:inherit}.ag-dashboard-action:hover{border-color:var(--theme-soft-border);background:var(--theme-soft-bg)}.ag-dashboard-action.primary{border-color:var(--theme-primary);background:var(--theme-primary);color:var(--theme-on-primary);box-shadow:0 8px 18px var(--theme-focus-ring)}
.ag-dashboard-metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:18px}.ag-metric{position:relative;overflow:hidden;min-width:0;padding:18px;border:1px solid #e8e5ec;border-radius:16px;background:#fff}.ag-metric-top{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:13px}.ag-metric-label{color:#746c7d;font-size:10px;font-weight:800;letter-spacing:.055em;text-transform:uppercase}.ag-metric-icon{display:grid;place-items:center;width:31px;height:31px;border-radius:9px;background:var(--theme-soft-bg-2);color:var(--theme-soft-text);font-size:14px;font-weight:900}.ag-metric strong{display:block;color:#181320;font-size:30px;line-height:1;font-weight:800;letter-spacing:-.03em}.ag-metric small{display:block;margin-top:8px;color:#928a9b;font-size:10px;line-height:1.45}.ag-metric-foot{display:flex;align-items:center;gap:7px;margin-top:12px;color:#655e6d;font-size:10px;font-weight:700}.ag-dot{width:7px;height:7px;border-radius:50%;background:var(--theme-primary);flex:0 0 auto}.ag-dot.read{background:#2563eb}.ag-dot.write{background:#d97706}.ag-dot.empty{background:rgba(var(--theme-primary-rgb),0.45)}
.ag-dashboard-body{display:grid;grid-template-columns:minmax(0,1.45fr) minmax(300px,.75fr);gap:16px}.ag-panel{overflow:hidden;border:1px solid #e8e5ec;border-radius:16px;background:#fff}.ag-panel-head{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:16px 18px;border-bottom:1px solid #f0edf3}.ag-panel-head-copy h2{margin:0;color:#21192e;font-size:14px;line-height:1.2}.ag-panel-head-copy p{margin:4px 0 0;color:#91899a;font-size:10px}.ag-panel-link{flex:0 0 auto;color:var(--theme-soft-text);font-size:10px;font-weight:800;text-decoration:none}.ag-panel-link:hover{text-decoration:underline}
.ag-module-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;padding:14px}.ag-module-card{display:flex;align-items:center;gap:12px;min-width:0;padding:13px;border:1px solid #eeebf1;border-radius:12px;color:inherit;text-decoration:none;transition:border-color .15s ease,background .15s ease,transform .15s ease}.ag-module-card:hover{border-color:var(--theme-soft-border);background:var(--theme-soft-bg);transform:translateY(-1px)}.ag-module-mark{display:grid;place-items:center;flex:0 0 38px;width:38px;height:38px;border-radius:11px;background:var(--theme-soft-bg-2);color:var(--theme-soft-text);font-size:12px;font-weight:900}.ag-module-copy{min-width:0;flex:1}.ag-module-copy strong{display:block;overflow:hidden;color:#231a31;font-size:12px;text-overflow:ellipsis;white-space:nowrap}.ag-module-copy span{display:block;margin-top:4px;color:#91899a;font-size:9px;font-weight:700}.ag-module-count{flex:0 0 auto;min-width:44px;padding:5px 7px;border-radius:999px;background:var(--theme-soft-bg-2);color:var(--theme-soft-text);font-size:9px;font-weight:900;text-align:center}.ag-module-count.zero{background:#f7f7f8;color:#8c8792}.ag-panel-empty{padding:24px;color:#8c8494;font-size:11px;text-align:center}
.ag-overview{padding:18px}.ag-overview-summary{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 13px;margin-bottom:12px;border:1px solid #eeeaf3;border-radius:12px;background:#faf9fc}.ag-overview-summary strong{color:#251b32;font-size:18px}.ag-overview-summary span{color:#847b8d;font-size:10px;font-weight:700;text-align:right}.ag-overview-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px}.ag-overview-item{padding:11px;border:1px solid #eeeaf3;border-radius:10px;background:#fff}.ag-overview-item span{display:block;color:#8b8393;font-size:9px;font-weight:700}.ag-overview-item strong{display:block;margin-top:4px;color:#2c2337;font-size:15px}.ag-safety-note{margin-top:12px;padding:11px 12px;border:1px solid #fde7bf;border-radius:10px;background:#fffbeb;color:#8a5a11;font-size:10px;line-height:1.5}.ag-quick{display:grid;grid-template-columns:1fr 1fr;gap:8px;padding:0 18px 18px}.ag-quick a{display:flex;align-items:center;gap:8px;min-height:42px;padding:10px 11px;border:1px solid #ece8f0;border-radius:11px;color:#463a53;font-size:10px;font-weight:800;text-decoration:none}.ag-quick a:hover{border-color:var(--theme-soft-border);background:var(--theme-soft-bg)}.ag-quick b{display:grid;place-items:center;width:23px;height:23px;border-radius:7px;background:var(--theme-soft-bg-2);color:var(--theme-soft-text);font-size:11px}
body.ag-dark .ag-dashboard-hero{border-color:var(--theme-soft-border);background:linear-gradient(135deg,#15181d 0%,rgba(var(--theme-primary-rgb),0.18) 62%,#13161b 100%)}body.ag-dark .ag-dashboard-hero:after{background:rgba(var(--theme-primary-rgb),0.2)}body.ag-dark .ag-dashboard-hero h1,body.ag-dark .ag-metric strong,body.ag-dark .ag-panel-head-copy h2,body.ag-dark .ag-module-copy strong,body.ag-dark .ag-overview-summary strong,body.ag-dark .ag-overview-item strong{color:#f7f3fb}body.ag-dark .ag-dashboard-hero p,body.ag-dark .ag-panel-head-copy p,body.ag-dark .ag-module-copy span{color:#a9a1b2}body.ag-dark .ag-dashboard-action,body.ag-dark .ag-metric,body.ag-dark .ag-panel,body.ag-dark .ag-overview-item{border-color:#332b3d;background:#17131c;color:#ded6e6}body.ag-dark .ag-dashboard-action.primary{background:var(--theme-primary);border-color:var(--theme-primary);color:var(--theme-on-primary)}body.ag-dark .ag-metric-icon,body.ag-dark .ag-module-mark,body.ag-dark .ag-module-count,body.ag-dark .ag-quick b{background:var(--theme-soft-bg-2);color:var(--theme-soft-text)}body.ag-dark .ag-panel-head{border-color:#2d2634}body.ag-dark .ag-module-card,body.ag-dark .ag-quick a{border-color:#302838;color:#ddd5e4}body.ag-dark .ag-module-card:hover,body.ag-dark .ag-quick a:hover{background:#1e1825;border-color:var(--theme-soft-border)}body.ag-dark .ag-overview-summary{border-color:#30283a;background:#1d1824}body.ag-dark .ag-safety-note{border-color:#5b4421;background:#261e12;color:#e3bf7a}
@media(max-width:1120px){.ag-dashboard-metrics{grid-template-columns:repeat(2,minmax(0,1fr))}.ag-dashboard-body{grid-template-columns:1fr}}@media(max-width:760px){.ag-dashboard-hero{align-items:flex-start;flex-direction:column}.ag-dashboard-hero-actions{justify-content:flex-start}.ag-dashboard-metrics{grid-template-columns:1fr 1fr}.ag-module-grid{grid-template-columns:1fr}}@media(max-width:520px){.ag-dashboard-metrics{grid-template-columns:1fr}.ag-quick{grid-template-columns:1fr}.ag-dashboard-hero{padding:20px}.ag-dashboard-hero h1{font-size:26px}}
</style>

<section class="ag-dashboard" data-dashboard-url="<?= esc($dashboardDataUrl) ?>">
    <div class="ag-dashboard-hero">
        <div class="ag-dashboard-hero-copy">
            <p class="ag-dashboard-kicker">E-Factor API Guide</p>
            <h1>Welcome back</h1>
            <p>
                Explore documented APIs across E-Factor projects, review their
                request/response contracts and test supported endpoints safely.
            </p>
        </div>

        <div class="ag-dashboard-hero-actions">
            <?php if (!empty($canAddAPIGuideTeamUser)): ?>
                <a class="ag-dashboard-action" href="<?= esc(site_url('api-guide/team/employees/new')) ?>">+ Add Employee</a>
            <?php endif; ?>
            <?php if (!empty($canAddAPIGuideCustomer)): ?>
                <button
                    type="button"
                    class="ag-dashboard-action"
                    id="agAddCustomerOpen"
                    aria-haspopup="dialog"
                    aria-controls="agAddCustomerModal"
                >+ Add Customer</button>
            <?php endif; ?>
            <a class="ag-dashboard-action primary" href="<?= esc(site_url('api-guide/reference')) ?>">Browse APIs</a>
        </div>
    </div>

    <div class="ag-dashboard-metrics">
        <div class="ag-metric">
            <div class="ag-metric-top"><span class="ag-metric-label">Visible Modules</span><span class="ag-metric-icon">▦</span></div>
            <strong data-ag-stat="total_modules">0</strong>
            <small>API modules available in your current access context.</small>
            <div class="ag-metric-foot"><span class="ag-dot"></span><span data-ag-stat="catalogued_percent">0</span>% contain documented APIs</div>
        </div>
        <div class="ag-metric">
            <div class="ag-metric-top"><span class="ag-metric-label">Documented APIs</span><span class="ag-metric-icon">&lt;/&gt;</span></div>
            <strong data-ag-stat="total_apis">0</strong>
            <small>Catalogue entries for real APIs from E-Factor projects.</small>
            <div class="ag-metric-foot"><span class="ag-dot"></span><span data-ag-stat="modules_with_apis">0</span> modules currently catalogued</div>
        </div>
        <div class="ag-metric">
            <div class="ag-metric-top"><span class="ag-metric-label">Read APIs</span><span class="ag-metric-icon">GET</span></div>
            <strong data-ag-stat="read_apis">0</strong>
            <small>GET, HEAD and OPTIONS endpoints.</small>
        </div>
        <div class="ag-metric">
            <div class="ag-metric-top"><span class="ag-metric-label">Write APIs</span><span class="ag-metric-icon">↗</span></div>
            <strong data-ag-stat="write_apis">0</strong>
            <small>POST, PUT, PATCH and DELETE endpoints.</small>
        </div>
    </div>

    <div class="ag-dashboard-body">
        <section class="ag-panel">
            <div class="ag-panel-head">
                <div class="ag-panel-head-copy"><h2>API Modules</h2><p>Open a module to browse its documented endpoints.</p></div>
                <a class="ag-panel-link" href="<?= esc(site_url('api-guide/reference')) ?>">View full reference →</a>
            </div>
            <div class="ag-module-grid" data-ag-modules hidden></div>
            <div class="ag-panel-empty" data-ag-modules-state>Loading documented software…</div>
        </section>

        <aside class="ag-panel">
            <div class="ag-panel-head"><div class="ag-panel-head-copy"><h2>Catalogue Overview</h2><p>Catalogue coverage.</p></div></div>
            <div class="ag-overview">
                <div class="ag-overview-summary"><strong data-ag-stat="total_apis_overview">0</strong><span>Total visible<br>API entries</span></div>
                <div class="ag-overview-grid">
                    <div class="ag-overview-item"><span>Modules with APIs</span><strong data-ag-stat="modules_with_apis_overview">0</strong></div>
                    <div class="ag-overview-item"><span>Empty modules</span><strong data-ag-stat="modules_without_apis">0</strong></div>
                    <div class="ag-overview-item"><span>Read APIs</span><strong data-ag-stat="read_apis_overview">0</strong></div>
                    <div class="ag-overview-item"><span>Write APIs</span><strong data-ag-stat="write_apis_overview">0</strong></div>
                </div>
            </div>
            <div class="ag-quick">
                <a href="<?= esc(site_url('api-guide/docs/authentication')) ?>"><b>♢</b>Authentication</a>
                <?php if ($showDashboardCatalogue): ?>
                    <a href="<?= esc(site_url('api-guide/admin')) ?>"><b>✎</b>Manage Catalogue</a>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</section>
<script>
(function () {
    var root = document.querySelector('.ag-dashboard');
    if (!root) {
        return;
    }
    var state = root.querySelector('[data-ag-modules-state]');
    var grid = root.querySelector('[data-ag-modules]');
    var url = root.getAttribute('data-dashboard-url') || '';

    function setStat(name, value) {
        var nodes = root.querySelectorAll('[data-ag-stat="' + name + '"]');
        for (var i = 0; i < nodes.length; i++) {
            nodes[i].textContent = String(value);
        }
    }

    function showState(message) {
        if (!state) {
            return;
        }
        state.hidden = false;
        state.textContent = message;
        if (grid) {
            grid.hidden = true;
            grid.textContent = '';
        }
    }

    if (url === '') {
        showState('API Guide could not load dashboard data.');
        return;
    }

    fetch(url, {
        credentials: 'same-origin',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    }).then(function (response) {
        return response.json().then(function (body) {
            return { ok: response.ok, body: body };
        });
    }).then(function (result) {
        var body = result.body || {};
        if (!result.ok || !body.success || !body.data) {
            showState(body.message || 'API Guide could not load dashboard data.');
            return;
        }
        if (String(body.data.entitlement_state || '') === 'unavailable') {
            [
                'total_modules',
                'catalogued_percent',
                'total_apis',
                'total_apis_overview',
                'modules_with_apis',
                'modules_with_apis_overview',
                'modules_without_apis',
                'read_apis',
                'read_apis_overview',
                'write_apis',
                'write_apis_overview'
            ].forEach(function (key) {
                setStat(key, '—');
            });
            showState(body.data.empty_message || 'Software entitlements could not be loaded from Control Center.');
            return;
        }
        var stats = body.data.stats || {};
        var totalModules = parseInt(stats.total_modules, 10) || 0;
        var withApis = parseInt(stats.modules_with_apis, 10) || 0;
        var percent = totalModules > 0 ? Math.round((withApis / totalModules) * 100) : 0;
        setStat('total_modules', totalModules);
        setStat('catalogued_percent', percent);
        setStat('total_apis', parseInt(stats.total_apis, 10) || 0);
        setStat('total_apis_overview', parseInt(stats.total_apis, 10) || 0);
        setStat('modules_with_apis', withApis);
        setStat('modules_with_apis_overview', withApis);
        setStat('modules_without_apis', parseInt(stats.modules_without_apis, 10) || 0);
        setStat('read_apis', parseInt(stats.read_apis, 10) || 0);
        setStat('read_apis_overview', parseInt(stats.read_apis, 10) || 0);
        setStat('write_apis', parseInt(stats.write_apis, 10) || 0);
        setStat('write_apis_overview', parseInt(stats.write_apis, 10) || 0);

        var modules = body.data.modules || [];
        if (!grid || !modules.length) {
            var emptyMsg = String(body.data.empty_message || '').trim();
            if (!emptyMsg) {
                emptyMsg = String(body.data.empty_reason || '') === 'no_software_assigned'
                    ? 'No software assigned'
                    : 'No modules are available for this access context.';
            }
            showState(emptyMsg);
            return;
        }
        grid.textContent = '';
        modules.forEach(function (module) {
            var name = String(module.name || 'Module');
            var slug = String(module.slug || '');
            var count = parseInt(module.endpoint_count, 10) || 0;
            var href = String(module.href || '');
            var emptyDocs = String(module.documentation_state || '') === 'empty' || href === '';
            var card = document.createElement(emptyDocs ? 'div' : 'a');
            card.className = 'ag-module-card';
            if (!emptyDocs) {
                card.href = href;
            }
            var mark = document.createElement('span');
            mark.className = 'ag-module-mark';
            mark.textContent = name.slice(0, 2).toUpperCase();
            var copy = document.createElement('span');
            copy.className = 'ag-module-copy';
            var title = document.createElement('strong');
            title.textContent = name;
            var note = document.createElement('span');
            note.textContent = emptyDocs
                ? 'No documentation imported'
                : (count > 0 ? 'Documented API catalogue' : 'No APIs catalogued yet');
            copy.appendChild(title);
            copy.appendChild(note);
            var badge = document.createElement('span');
            badge.className = 'ag-module-count' + (count === 0 ? ' zero' : '');
            badge.textContent = count + ' API' + (count === 1 ? '' : 's');
            card.appendChild(mark);
            card.appendChild(copy);
            card.appendChild(badge);
            grid.appendChild(card);
        });
        grid.hidden = false;
        if (state) {
            state.hidden = true;
        }
    }).catch(function () {
        showState('API Guide could not load dashboard data.');
    });
})();
</script>
