<?php
/**
 * Shared appraisal workspace shell — tabbed host that lazy-loads existing page partials.
 * PHP 7.4.33 compatible.
 */
if (!function_exists('hrms_ws_e')) {
    function hrms_ws_e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$ws = isset($appraisal_workspace) && is_array($appraisal_workspace) ? $appraisal_workspace : array();
$wsKey = (string) ($ws['key'] ?? 'appraisal-dashboard');
$wsTitle = (string) ($ws['title'] ?? 'Appraisals');
$wsEyebrow = (string) ($ws['eyebrow'] ?? 'Appraisals');
$wsDesc = (string) ($ws['description'] ?? '');
$wsIcon = (string) ($ws['icon'] ?? 'layout-dashboard');
$wsTabs = isset($ws['tabs']) && is_array($ws['tabs']) ? $ws['tabs'] : array();
$wsActive = (string) ($ws['active_tab'] ?? '');
$pageEndpoint = rtrim(site_url('hrms/admin/page'), '/');

if ($wsActive === '' && !empty($wsTabs[0]['id'])) {
    $wsActive = (string) $wsTabs[0]['id'];
}
?>
<section
    class="erp-page appraisal-workspace-page"
    data-appraisal-workspace
    data-ws-key="<?= hrms_ws_e($wsKey); ?>"
    data-ws-active="<?= hrms_ws_e($wsActive); ?>"
    data-ws-page-endpoint="<?= hrms_ws_e($pageEndpoint); ?>"
>
<style>
.appraisal-workspace-page{gap:1rem;overflow-x:clip;max-width:1440px;margin:0 auto}
.appraisal-workspace-page *{min-width:0;box-sizing:border-box}
.appraisal-workspace-page .ws-icon{width:2.25rem;height:2.25rem;border-radius:8px;display:grid;place-items:center;flex:0 0 auto;color:var(--ems-purple);background:var(--ems-purple-soft)}
.appraisal-workspace-page .erp-page-hero-copy{display:flex;align-items:flex-start;gap:.875rem}
.appraisal-workspace-page .ws-tabs{display:flex;flex-wrap:wrap;gap:6px;padding:6px;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);box-shadow:var(--ems-shadow-card)}
.appraisal-workspace-page .ws-tab{min-height:34px;padding:0 12px;border:0;border-radius:6px;background:transparent;color:var(--ems-muted);font-size:.8125rem;font-weight:500;cursor:pointer;display:inline-flex;align-items:center;gap:.4rem}
.appraisal-workspace-page .ws-tab:hover{background:var(--ems-control-hover-bg);color:var(--ems-primary)}
.appraisal-workspace-page .ws-tab.is-active{background:var(--ems-primary-gradient);color:var(--ems-surface)}
.appraisal-workspace-page .ws-tab:focus-visible{outline:2px solid var(--ems-border-focus);outline-offset:1px}
.appraisal-workspace-page .ws-panel{min-width:0}
.appraisal-workspace-page .ws-panel[hidden]{display:none!important}
.appraisal-workspace-page .ws-state{padding:2rem 1rem;border:1px dashed var(--ems-border-control);border-radius:8px;background:var(--ems-surface-soft);text-align:center;display:grid;gap:.4rem;place-items:center}
.appraisal-workspace-page .ws-state strong{color:var(--ems-text-deep);font-size:.9rem;font-weight:600}
.appraisal-workspace-page .ws-state p{margin:0;max-width:32rem;color:var(--ems-muted);font-size:.78rem;font-weight:500;line-height:1.5}
.appraisal-workspace-page .ws-busy{opacity:.72;pointer-events:none}
.appraisal-workspace-page .ws-panel .erp-page-hero{display:none}
@media(max-width:640px){.appraisal-workspace-page .ws-tabs{flex-direction:column}.appraisal-workspace-page .ws-tab{width:100%;justify-content:flex-start}}
</style>

<header class="erp-page-hero">
    <div class="erp-page-hero-copy">
        <span class="ws-icon"><i data-lucide="<?= hrms_ws_e($wsIcon); ?>"></i></span>
        <div>
            <span class="erp-page-eyebrow"><?= hrms_ws_e($wsEyebrow); ?></span>
            <h2 class="erp-page-title"><?= hrms_ws_e($wsTitle); ?></h2>
            <p class="erp-page-desc"><?= hrms_ws_e($wsDesc); ?></p>
        </div>
    </div>
</header>

<?php if (count($wsTabs) > 1): ?>
<nav class="ws-tabs" role="tablist" aria-label="<?= hrms_ws_e($wsTitle); ?> sections">
    <?php foreach ($wsTabs as $tab):
        $tid = (string) ($tab['id'] ?? '');
        if ($tid === '') { continue; }
        $active = $tid === $wsActive;
        ?>
        <button
            type="button"
            class="ws-tab<?= $active ? ' is-active' : ''; ?>"
            role="tab"
            id="ws-tab-<?= hrms_ws_e($wsKey . '-' . $tid); ?>"
            aria-selected="<?= $active ? 'true' : 'false'; ?>"
            aria-controls="ws-panel-<?= hrms_ws_e($wsKey . '-' . $tid); ?>"
            data-ws-tab="<?= hrms_ws_e($tid); ?>"
            data-ws-partial="<?= hrms_ws_e((string) ($tab['partial'] ?? '')); ?>"
        ><?php if (!empty($tab['icon'])): ?><i data-lucide="<?= hrms_ws_e((string) $tab['icon']); ?>"></i><?php endif; ?><?= hrms_ws_e((string) ($tab['label'] ?? $tid)); ?></button>
    <?php endforeach; ?>
</nav>
<?php endif; ?>

<?php foreach ($wsTabs as $tab):
    $tid = (string) ($tab['id'] ?? '');
    if ($tid === '') { continue; }
    $active = $tid === $wsActive;
    $partial = (string) ($tab['partial'] ?? '');
    ?>
    <div
        class="ws-panel"
        role="tabpanel"
        id="ws-panel-<?= hrms_ws_e($wsKey . '-' . $tid); ?>"
        aria-labelledby="ws-tab-<?= hrms_ws_e($wsKey . '-' . $tid); ?>"
        data-ws-panel="<?= hrms_ws_e($tid); ?>"
        data-ws-partial="<?= hrms_ws_e($partial); ?>"
        data-ws-loaded="0"
        <?= $active ? '' : 'hidden'; ?>
    >
        <div class="ws-state"><strong>Loading section</strong><p>Please wait while this appraisal workspace section loads.</p></div>
    </div>
<?php endforeach; ?>

<?php if (empty($wsTabs)): ?>
<div class="ws-state"><strong>No sections available</strong><p>You do not have permission to open any section in this workspace.</p></div>
<?php endif; ?>

<script>
(function () {
    'use strict';
    var root = document.querySelector('[data-appraisal-workspace][data-ws-key="<?= hrms_ws_e($wsKey); ?>"]');
    if (!root || root.getAttribute('data-ws-ready') === '1') return;
    root.setAttribute('data-ws-ready', '1');

    var endpoint = String(root.getAttribute('data-ws-page-endpoint') || '').replace(/\/+$/, '');
    var active = String(root.getAttribute('data-ws-active') || '');
    var loading = Object.create(null);

    function esc(v) {
        return String(v == null ? '' : v).replace(/[&<>"']/g, function (ch) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[ch];
        });
    }

    function authUrl(url) {
        var out = new URL(url || '', window.location.origin);
        var current = new URLSearchParams(window.location.search || '');
        var passthrough = ['user_id','appuser','brand_id','hrms_brand_id','cycle_id','assignment_id','calibration_id','result_id','workflow_stage','tab'];
        current.forEach(function (value, key) {
            if (passthrough.indexOf(key) >= 0 && !out.searchParams.has(key)) {
                out.searchParams.set(key, value);
            }
        });
        return out.toString();
    }

    function setHtml(container, html) {
        container.innerHTML = html;
        Array.from(container.querySelectorAll('script')).forEach(function (old) {
            var neo = document.createElement('script');
            Array.from(old.attributes).forEach(function (a) { neo.setAttribute(a.name, a.value); });
            if (!old.src) neo.textContent = old.textContent;
            old.replaceWith(neo);
        });
        if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();
    }

    function panelFor(tabId) {
        return root.querySelector('[data-ws-panel="' + tabId + '"]');
    }

    function activateTab(tabId, persist) {
        if (!tabId) return;
        active = tabId;
        root.setAttribute('data-ws-active', tabId);
        root.querySelectorAll('[data-ws-tab]').forEach(function (btn) {
            var on = btn.getAttribute('data-ws-tab') === tabId;
            btn.classList.toggle('is-active', on);
            btn.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        root.querySelectorAll('[data-ws-panel]').forEach(function (panel) {
            panel.hidden = panel.getAttribute('data-ws-panel') !== tabId;
        });
        if (persist) {
            try {
                sessionStorage.setItem('hrms_appraisal_ws_tab_' + root.getAttribute('data-ws-key'), tabId);
            } catch (e) {}
        }
        loadTab(tabId);
    }

    function loadTab(tabId) {
        var panel = panelFor(tabId);
        if (!panel || !endpoint) return;
        var partial = String(panel.getAttribute('data-ws-partial') || '');
        if (!partial) {
            setHtml(panel, '<div class="ws-state"><strong>Section unavailable</strong><p>This section has no linked appraisal page.</p></div>');
            return;
        }
        if (panel.getAttribute('data-ws-loaded') === '1' || loading[tabId]) return;
        loading[tabId] = true;
        panel.classList.add('ws-busy');
        var url = authUrl(endpoint + '/' + encodeURIComponent(partial) + '?workspace_embed=1');
        fetch(url, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }
        })
            .then(function (res) {
                return res.text().then(function (html) {
                    if (!res.ok) throw new Error('Unable to load this section (' + res.status + ').');
                    return html;
                });
            })
            .then(function (html) {
                setHtml(panel, html);
                panel.setAttribute('data-ws-loaded', '1');
            })
            .catch(function (err) {
                setHtml(panel, '<div class="ws-state"><strong>Unable to load section</strong><p>' + esc(err.message || 'Please try again.') + '</p></div>');
            })
            .finally(function () {
                loading[tabId] = false;
                panel.classList.remove('ws-busy');
            });
    }

    root.addEventListener('click', function (event) {
        var btn = event.target.closest('[data-ws-tab]');
        if (!btn || !root.contains(btn)) return;
        event.preventDefault();
        activateTab(btn.getAttribute('data-ws-tab'), true);
    });

    try {
        var stored = sessionStorage.getItem('hrms_appraisal_ws_tab_' + root.getAttribute('data-ws-key'));
        var pending = sessionStorage.getItem('hrms_appraisal_pending_tab');
        if (pending) {
            sessionStorage.removeItem('hrms_appraisal_pending_tab');
            if (panelFor(pending)) active = pending;
        } else if (stored && panelFor(stored)) {
            active = stored;
        }
    } catch (e) {}

    if (!active || !panelFor(active)) {
        var first = root.querySelector('[data-ws-tab]');
        active = first ? first.getAttribute('data-ws-tab') : '';
    }
    activateTab(active, false);
})();
</script>
</section>
